<?php #SMEI API and Webhook integration with Cypher LMS
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
#https://masgutovamethod.neolms.com/api/v3/users?api_key=<cypherID>

//unpack any provided request variables if script is called directly
if(strpos($_SERVER['PHP_SELF'],'cypher.php')!==false){
   $reqVars=array();
   foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key) && $val){
      $reqVars[$key]=checkSlashes($val,0,0,0,0,1,0); #error_log($key.'='.$reqVars[$key]);
      //checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
   }}
   cpProcess($reqVars);
}

function cpActions($reqVars=array()){ #error_log('cpActions, reqVars: '); errorLogArray($reqVars);
   $cpRt=$reqVars['cpRt']??'';
   switch($cpRt){
      case 'acctSetup': //first see if a Cypher UID is already available for this user - DONT USE SESSION since this could be called for a non-session account
      case 'acctUpdate':
         if(empty($reqVars['acctID'])){return 0;}
         $uRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`=".intval($reqVars['acctID']));
         //if this is an account setup step but a cypherUID is already available, simply return the UID
         if($cpRt=='acctSetup' && !empty($uRow['cypherUID'])){return $uRow['cypherUID'];}
         //either update or create cypher student account - using password either provided in reqvars, existing in account, or newly generated
         $cpPswd=!empty($reqVars['cpPswd'])?$reqVars['cpPswd']:(empty($uRow['cypherPswd'])?createID(18,0):decryptData(accessData('encstr'),$uRow['cypherPswd'])); 
         $cpPswdEnc=encryptData(accessData('encstr'),$cpPswd,1);
         $cpArgs=array(
            'cpAk'=>accessData('cypherAK'),
            'cpRt'=>'users',
            'cpAct'=>($cpRt=='acctSetup'?'POST':'PATCH'),
            'cpUID'=>$uRow['cypherUID']??0, //only used for PATCH processes
            'cpVals'=>array(
               'about'=>'API Account',
               'first_name'=>$uRow['firstName'],
               'last_name'=>$uRow['lastName'],
               'userid'=>$uRow['id'],
               'email'=>decryptData(accessData('encstr'),$uRow['eAdd']),
               'email_sync'=>'None',
               'password'=>$cpPswd
            ),
         );
         if(!$cpUID=cpProcess($cpArgs)){return 0;}
         //if a cypher user ID was returned or a new password was provided in reqvars (for an update), update this user account with the UID and password
         if($cpRt=='acctSetup'||!empty($reqVars['cpPswd'])){
            if(!$uRes=processDB('query',"UPDATE `_usracts` SET `cypherUID`='".escapeString($cpUID)."', `cypherPswd`='".escapeString($cpPswdEnc)."' WHERE `id`=".intval($uRow['id']))){
               cpSendAlert($cpRt,'POST',array('Cypher UID available but unable to update user account ID: '.$uRow['id'].", cpUID: ".$cpUID.", cpPswd: ".$cpPswd),$reqVars); return 0;
            }
         }
         //both setup and update processes - if the currently logged in user is also the cypher student, update the user SESSION data
         if(!empty($_SESSION['usract']['id']) && $uRow['id']==$_SESSION['usract']['id']){ 
            #sessionAcctSetup('reload');
            $_SESSION['usract']['cypherUID']=$cpUID;
            $_SESSION['usract']['cypherPswd']=$cpPswdEnc;
         }
         return $cpUID; //if still here, return the cypher UID
      break;
      case 'enroll':
         if(empty($reqVars['regID'])){return 0;}
         //first check to see if this user is already enrolled against this particular registration
         $eQ="SELECT r.eventID, r.acctID, r.asyncEnrolledID, e.eventSetupID, es.course_async_lmsID AS cpCID 
         FROM registrations r JOIN events e ON e.id=r.eventID JOIN events_setup es ON es.id=e.eventSetupID WHERE r.id=".intval($reqVars['regID'])." LIMIT 1";
         $ckRow=processDB("queryAssoc",$eQ);
         //return if the user is already enrolled on the current registration
         if(empty($ckRow['acctID'])||!empty($ckRow['asyncEnrolledID'])){return 1;}
         //if not yet enrolled, check that this user exists in the Cypher system
         if(!$cpUID=cpActions(array('cpRt'=>'acctSetup','acctID'=>$ckRow['acctID']))){return 0;} 
         //if a cypher user account was found or created, enroll the student
         $cpArgs=array(
            'cpAk'=>accessData('cypherAK'),
            'cpRt'=>'classes_students',
            'cpAct'=>'POST',
            'cpUID'=>$cpUID,
            'cpCID'=>$ckRow['cpCID']
         );
         $cpData=cpProcess($cpArgs);
         if(empty($cpData)||empty($cpData['id'])){return 0;}
         //if a cypher student record ID was returned, update this user account with the UID and password
         if(!$uRes=processDB('query',"UPDATE `registrations` SET `asyncEnrolledID`='".escapeString($cpData['id'])."' WHERE `id`=".intval($reqVars['regID']))){
            cpSendAlert($cpRt,'POST',array('Cypher Student record created but unable to registration ID: '.$reqVars['regID']),$reqVars); return 0;
         }
         return $cpData['id']; //if still here, return the cypher class ID
      break;
      case 'reenroll': /*CODE*/ break;
      case 'unenroll': /*CODE*/ break;
      case 'courseData': //get student data for specified course and student, for updating registration asyncStart value
      case 'courseStartCk': //check and update course start date if needed
      case 'courseCompleteCk': //check and update course complete date if needed
         if(empty($reqVars['cpCID']) || empty($reqVars['cpUID'])){return 0;}
         $cpArgs=array(
            'cpAk'=>accessData('cypherAK'),
            'cpRt'=>'classes_students',
            'cpAct'=>'GET',
            'cpUID'=>$reqVars['cpUID'],
            'cpCID'=>$reqVars['cpCID']
         );
         $cpData=cpProcess($cpArgs);
         if(empty($cpData)||empty($cpData['id'])){return 0;}
         if($cpRt=='courseStartCk'){ //if just checking course start date, return only the start date or zero if not started
            $started=!empty($cpData['started'])&&!empty($cpData['started_at'])?strtotime($cpData['started_at']):0;
            if(!empty($started) && !empty($reqVars['regID'])){
               processDB("query","UPDATE `registrations` SET `asyncStart`=".$started." WHERE `id`=".intval($reqVars['regID'])." LIMIT 1");
            }
            return $started;
         }
         if($cpRt=='courseCompleteCk'){ //if just checking course completion date, return only the completion date or zero if not started
            $completed=!empty($cpData['completed'])&&!empty($cpData['completed_at'])?strtotime($cpData['completed_at']):0;
            if(!empty($completed) && !empty($reqVars['regID'])){
               processDB("query","UPDATE `registrations` SET `asyncComplete`=".$completed." WHERE `id`=".intval($reqVars['regID'])." LIMIT 1");
            }
            return $completed;
         }
         //if not checking a specific parameter, return entire course data array
         return $cpData;
      break;
   }
}

function cpProcess($reqVars=array()){ #error_log('cpProcess, reqVars: '); errorLogArray($reqVars);
   //reset variables
   $admAlerts=array(); $cpRt=""; $cpAct=""; $cpOpts=""; $cpData=array();
   //check for routing, action and webhook or API keys
   if(!empty($reqVars['cpWk']) && $reqVars['cpWk']!=accessData('cypherWK')){cpSendAlert('Webook key missing or incorrect',$cpRt,$cpAct,$reqVars);return 0;}
   if(empty($reqVars['cpWk']) && (empty($reqVars['cpAk']) || $reqVars['cpAk']!=accessData('cypherAK'))){cpSendAlert('API key missing or incorrect',$cpRt,$cpAct,$reqVars);return 0;}
   if(!empty($reqVars['cpRt'])){$cpRt=$reqVars['cpRt'];}else{cpSendAlert('No Webhook or API routing specified',$cpRt,$cpAct,$reqVars);return 0;}
   if(!empty($reqVars['cpAct'])){$cpAct=strtoupper($reqVars['cpAct']);}elseif(!empty($reqVars['cpAk'])){cpSendAlert('No API action specified',$cpRt,$cpAct,$reqVars);return 0;}
   //prep cpVals and cpData arrays
   $cpVals=empty($reqVars['cpVals'])?array():(is_array($reqVars['cpVals'])?$reqVars['cpVals']:json_decode($reqVars['cpVals']));
   foreach($cpVals as $k => $v){$cpData[$k]=$v;}
   //process according to route - incoming webhook or outgoing API call
   switch($cpRt){
      case 'users':
         if($cpAct!='POST' && empty($reqVars['cpUID'])){cpSendAlert('No user ID specified',$cpRt,$cpAct,$reqVars);return 0;}
         if($cpAct=='POST'||$cpAct=='PATCH'){$cpData['roles']=array('Student');} //always set the role for the user as a student
         $rsp=cpCurl($cpRt.($cpAct!='POST'?'/'.intval($reqVars['cpUID']):''),$cpAct,$cpData);
         if(!empty($rsp['error'])){cpSendAlert($rsp['error'],$cpRt,$cpAct,$reqVars);}
         return empty($rsp['error']) && !empty($rsp['id'])?$rsp['id']:0;
      break;
      case 'classes_students':
         if(empty($reqVars['cpCID'])){cpSendAlert('No class ID specified',$cpRt,$cpAct,$reqVars);return 0;}
         if($cpAct!='POST' && empty($reqVars['cpUID'])){cpSendAlert('No user ID specified',$cpRt,$cpAct,$reqVars);return 0;}
         if($cpAct=='POST'){$cpData=array('user_id'=>intval($reqVars['cpUID']));}
         if($cpAct=='POST'||$cpAct=='PATCH'){$cpOpts='{"send_notification":false,"reenroll":"always"}';} #reenroll options: never, only_complete, always
         $rsp=cpCurl(str_replace('_','/'.intval($reqVars['cpCID']).'/',$cpRt).($cpAct!='POST'?'/'.intval($reqVars['cpUID']):''),$cpAct,$cpData,$cpOpts);
         if(!empty($rsp['error'])){cpSendAlert($rsp['error'],$cpRt,$cpAct,$reqVars);}
         return empty($rsp['error']) && !empty($rsp)?$rsp:0;
      break;
      //https://masgutovamethod.com/content/includes/_plugins/cypher.php?cpWk=x14_FsM_eGn3&cpRt=wh_complete&cpCID=5018433&cpLID=23390
      case 'wh_complete': //cpCID=@class_id&cpLID=@userid (@userid is SMEI local user ID)
         if(empty($reqVars['cpCID'])){cpSendAlert('No class ID specified',$cpRt,$cpAct,$reqVars);return 0;}
         if(empty($reqVars['cpLID'])){cpSendAlert('No local user ID specified',$cpRt,$cpAct,$reqVars);return 0;}
         $cQ="SELECT es.id AS eventSetupID, es.course_async_lmsID, e.id AS eventID, r.id AS regID 
         FROM events_setup es 
         JOIN events e ON e.async=1 AND e.eventSetupID=es.id 
         JOIN registrations r ON r.async=1 AND r.asyncComplete=0 AND r.eventID=e.id AND r.acctID=".intval($reqVars['cpLID'])."
         WHERE es.course_async_lmsID=".intval($reqVars['cpCID'])." GROUP BY r.id ORDER BY r.regDate DESC LIMIT 1";
         if($cRow=processDB("queryAssoc",$cQ)){
            processDB('query',"UPDATE `registrations` SET `asyncComplete`=".time()." WHERE `id`=".intval($cRow['regID']));
            recordEventAttendance($cRow['regID'],$cRow['eventID'],'submit');
         }
      break;
      case 'wh_started': //record course start date/time - HANDLED ABOVE IN API, NOT SURE THERE IS A WEBHOOK FOR THIS EVENT
         #if($reqVars['']){processDB('query',"UPDATE `registrations` SET `asyncStart`=".intval()." WHERE `id`=".intval($reqVars['']));}
      break;
      case 'wh_access_alerts': //alerts when approaching the end of access - NOT SURE THERE IS A WEBHOOK FOR THIS EVENT
      break;
   }
}

function cpSendAlert($admAlert="",$cpRt="",$cpAct="",$reqVars=array()){#error_log('cpSendAlert!');
   $GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' : Cypher '.($reqVars['cpWk']?'webook':($reqVars['cpAk']?'API':'general')).' failure : '.date("n/j/y g:ia");
   $GLOBALS['Recipient']=clientData("mailTo_error");
   $GLOBALS['Message']="Route: ".$cpRt."\n\nAction: ".$cpAct."\n\nError: ".$admAlert/*.implode("\n\n",$admAlerts)*/."\n\n---- reqVars ----\n\n";
   foreach($reqVars as $k => $v){$GLOBALS['Message'].=$k.": ".(is_array($v)?"\n".implodeWithKeysVals($v,"\n"):$v)."\n\n";} #error_log('message: '.$GLOBALS['Message']);
   if(!empty($_SESSION['usract']['id'])){$GLOBALS['Message'].="Logged In Account ID: ".$_SESSION['usract']['id'];}
   $mailRes=sendEmail("generalForm",accessData('liveServer')?0:1);
}

function cpCurl($cpRt,$cpAct="",$cpData=array(),$cpOpts=""){
   if(!$cpAct=strtoupper($cpAct)){return;}
   $ch = curl_init(); 
   curl_setopt($ch, CURLOPT_URL, accessData('cypherURL').$cpRt.'/'.($cpOpts?'?$options='.$cpOpts:''));
   curl_setopt($ch, CURLOPT_HEADER, 0); //Set to true to include the headers in the output sent to the callback
   curl_setopt($ch, CURLOPT_HTTPHEADER, array('x-api-key: '.accessData('cypherID'),'Content-Type: application/json')); #,'X-HTTP-Method-Override: '.strtoupper($cpAct));
   if(!empty($cpData)){
      curl_setopt($ch, CURLOPT_POST, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cpData));
   }
   if($cpAct!='POST'){curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $cpAct);} //PATCH DELETE GET
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); //call data will be returned as a string rather than direct output
   #if($noWait){curl_setopt($ch, CURLOPT_TIMEOUT_MS, 10);} //this is intended to make this call asyncronous by timing out instead of waiting for a response - 1/13/23 TLCHR
   $response = curl_exec($ch);
   $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
   #curl_close($ch); 
   $respArr=!empty($response)?json_decode($response,1):array("No Response Object"); //delete functions will not return anything, so nothing here might be OK
   if(empty($statusCode) || intval($statusCode)>=300){
      $respArr=array("error"=>"Response Code: ".($statusCode??"NO CODE RETURNED").", Message: ".($respArr['message']??"No message returned, unable to process"));
   }
   #error_log('statusCode: '.$statusCode.', intval statusCode: '.intval($statusCode)); error_log('response: '.$response); error_log('respArr:'); errorLogArray($respArr);
   return $respArr;
}

?>