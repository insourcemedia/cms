<?php //6-3-22 - twilio.com integration, setup for Moore Outdoor sites 
## https://www.twilio.com/docs/libraries/php
## NOTE - messages must be delivered between 8am and 9pm! -> https://www.twilio.com/learn/call-and-text-marketing/best-practices-text-sms-marketing
## https://www.twilio.com/learn/call-and-text-marketing/guide-to-us-sms-compliance
#https://console.twilio.com/us1/develop/phone-numbers/manage/incoming/ <- config area for setting webhook callback URL for messages coming back to Twilio that should be routed to this script for processing

$twInclude=strpos($_SERVER['PHP_SELF'],'twilio.php')===false?1:0;
if(!$twInclude){
   require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
   #$ckVars=array('rt','addOptOut','noCallback','Body','From','twMsg','twRecip','MessageStatus','ErrorCode');
   foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key) && $val){$reqVars[$key]=$val;/*checkSlashes($val,0,0,0,0,1,0);*//*error_log('twilio '.$key.': '.$reqVars[$key]);*/}}
   if(!$rt=alphaNumOnly($reqVars['rt'])){die('no route specified');}
}

require_once(accessData('composer').'vendor/twilio/sdk/src/Twilio/autoload.php');
//require_once(accessData('composer')."vendor/autoload.php");

$twSID = accessData('twilioSID');
$twToken = accessData('twilioToken');
$twNum = textMsgNumPrep($_SESSION['masterPrefs']['txtMsgSendNum'],'addPlus'); #accessData('twilioNum');
$twCallBackURL=$reqVars['noCallback']||!accessData('liveServer')?'':siteHostURL().accessData('txtMsgScript').'?rt=status';
$twOptOut=$reqVars['addOptOut']?"\n\nReply STOP to opt out":"";
$twDefMsg=$_SESSION['masterPrefs']['txtMsgDefault']?$_SESSION['masterPrefs']['txtMsgDefault']:'Please contact us at '.$_SESSION['masterPrefs']['orgPhone'].' with any questions, thanks!';
$twSubMsg=$_SESSION['masterPrefs']['txtMsgSubscribe']?$_SESSION['masterPrefs']['txtMsgSubscribe']:'Thank you for subscribing! Keep an eye out for future promo and discount messages.';
$twNoValidate=0;

use Twilio\Security\RequestValidator;
use Twilio\Rest\Client;
$twilio = new Client($twSID, $twToken);

if(!$twInclude){twilioProcess($rt);} //if this script was called independently, immediately call the processing function

function twilioCatchError($e,$num){ error_log('Twilio error - code: '.$e->getCode().', num: '.$num.', msg: '.$e->getMessage());
   $exCode=$e->getCode();
   if($num && (strpos($e->getMessage(),'Unable to create record')!==false||$exCode=='21610'||$exCode=='30006'||$exCode=='21211'||$exCode=='60205')){ //number blocked, not valid or land line error codes
      twilioSubToggle('rmv',$num); #error_log('opt out for: '.$num);
   }
}

function twilioValidate($send=0){#error_log('twilioValidate, send: '.$send);
   global $twToken, $reqVars; 
   $fMsg=""; $twQryURL=$_SERVER['SCRIPT_URI'].($_SERVER['QUERY_STRING']?'?'.$_SERVER['QUERY_STRING']:'');
   if($send){
      $ckHash=hashValue($reqVars['twMsg'],1); #error_log('ckHash: '.$ckHash.', sntHash: '.$_REQUEST["X_INS_SEND"]);
      if(!$_REQUEST["X_INS_SEND"] || $_REQUEST["X_INS_SEND"]!=$ckHash){$fMsg="Twilio send validation failed";}
   }else{
      $validator = new RequestValidator($twToken);
      if(!$validator->validate($_SERVER["HTTP_X_TWILIO_SIGNATURE"], $twQryURL, $_POST)){
         $fMsg="Twilio receive validation failed";
      }
   }
   if($fMsg){
      $GLOBALS['Subject']="Twilio Message Validation Failed";
      $GLOBALS['Message']=$fMsg."\n\nURL: ".$twQryURL."\n\nREQUEST values:\n";
      foreach($_REQUEST as $pk => $pv){$GLOBALS['Message'].=$pk.': '.$pv."\n";}
      #$GLOBALS['Message'].="\n\n-- SERVER VARIABLES --\n\n";
      #foreach($_SERVER as $pk => $pv){$GLOBALS['Message'].=$pk.': '.$pv."\n";}
      $mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
      error_log($fMsg.', url: '.$twQryURL); die('unauthorized TWL request');
   }
}

function twilioSubToggle($dir="",$num="",$msg=""){#error_log('twilioSubToggle, dir: '.$dir.', num: '.$num);
   global $mID;
   if(!$num){return;}
   $numCk=array();
   $numCk[]=textMsgNumPrep($num);
   $numCk[]=textMsgNumPrep($num,"rmvPfx");
   $oNumCkStr="";$aNumCkStr="";
   foreach($numCk as $n){
      $oNumCkStr.=($oNumCkStr?" OR ":"")."`orderPrefs` LIKE '%textNum\";s:".strlen($n).':"'.$n."%'";
      $aNumCkStr.=($aNumCkStr?" OR ":"")."`txtMsgNum`='".$n."'";
   }
   if($_SESSION['masterPrefs']['txtMsgConfirmations']){ //update store orders
      @$oRes=processDB("query","SELECT `id`,`orderPrefs` FROM `_estore_transactions` WHERE (".$oNumCkStr.")"); #error_log("SELECT `id`,`orderPrefs` FROM `_estore_transactions` WHERE (".$oNumCkStr.")");
      while(@$oRow=processDB("assoc",$oRes)){#error_log($oRow['orderPrefs']);
         $prefs=unserialize($oRow['orderPrefs'],['allowed_classes'=>false]);#errorLogArray($prefs);
         $prefs['textAlerts']=$dir=='add'?'yes':'no';
         $oRes2=processDB("query","UPDATE `_estore_transactions` SET `orderPrefs`='".escapeString(serialize($prefs))."' WHERE `id`='".$oRow['id']."'");
      }
   }
   if($_SESSION['sitePanels']['_usracts']['txtMsgMarketing']){ //update marketing
      if($msg && in_array($msg,array('MORE','SUBSCRIBE'))){ //if this is a subscription request, make sure a subscriber account exists and add one if needed
         if(!$oRowCt=processDB("queryRowCt","SELECT `id` FROM `_usracts` WHERE (".$aNumCkStr.")")){
            $oRes2=processDB("query","INSERT INTO `_usracts` (`id`,`txtMsgNum`,`userIP`,`approved`,`joined`,`confirmed`,`tStamp`) VALUES('0','".$numCk[count($numCk)-1]."','".$_SERVER['REMOTE_ADDR']."','1','".time()."','".time()."','".time()."')"); 
         }
      }
      $oRes2=processDB("query","UPDATE `_usracts` SET `txtMsgOptIn`='".($dir=='add'?time():'0')."',`txtMsgOptOut`='".($dir=='add'?'0':time())."' WHERE (".$aNumCkStr.")"); 
      #error_log("UPDATE `_usracts` SET `txtMsgOptIn`='".($dir=='add'?time():'0')."',`txtMsgOptOut`='".($dir=='add'?'0':time())."' WHERE (".$aNumCkStr.")");
   }
   if($mID){//if in the midst of sending marketing messages, update the current text_messages record with this failure
      $mRow=processDB('queryAssoc',"SELECT * FROM `text_messages` WHERE id='".$mID."' LIMIT 1");
      $failed=explode(',',$mRow['failed']); $failed[]=$numCk[0];
      $sent=explode(',',$mRow['sent']); #unset($sent[$numCk[0]]);
      if(in_array($numCk[0],$sent)){
         array_splice($sent,array_search($numCk[0],$sent),1);
      };
      $mRes2=processDB('query',"UPDATE `text_messages` SET `failed`='".escapeString(implode(',',$failed))."', `sent`='".escapeString(implode(',',$sent))."' WHERE id='".$mID."' LIMIT 1");
   }
}

function twilioSend($toNum,$msg,$img=""){ 
   global $twilio, $twNum, $twCallBackURL, $twOptOut, $twCurRecip, $twSubMsg;
   if(!$_SESSION['masterPrefs']['txtMsgActive']=='yes'||!$twNum||!$toNum||!$msg){return;} //only proceed if the text messaging system is explicitly set to active in admin prefs OR if there is no number or message value
   if($msg=='subscribe'){$msg=$twSubMsg;} //use standard subsription message if requested
   if(!$toNumPrep=textMsgNumPrep($toNum,'ckPfxAddPlus')){return;} //make sure the $toNum is formatted correctly - dont continue if this number does not have a supported country prefix
   try{ #error_log('send to '.$toNumPrep.', msg: '.$msg.$twOptOut.' callback: '.$twCallBackURL);
      $msgArgs=['from' => $twNum, 
      'body' => $msg.$twOptOut,
      'statusCallback' => $twCallBackURL];
      if($img){
         $sendImg=imageOutput(array('src'=>$img,'output'=>'returnURL','outputFolder'=>'msg_send','maxW'=>500,'maxH'=>500,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0));
         $msgArgs['mediaUrl']=[$sendImg];
      }
      $twilio->messages->create($toNumPrep,$msgArgs);
      return 1; //if no immediate error, return number used for sent message - used in marketing message send count
   }
   catch(Exception $e){twilioCatchError($e,$toNum);} //use original toNum for error handling since that's the number that was provided to the script and would more likely reflect what's stored in the system
}

function twilioProcess($rt,$noValidate=0){ #error_log('twilioProcess, rt: '.$rt);
   global $twilio, $twDefMsg, $twSubMsg, $reqVars;
   switch($rt){
      case 'incoming': //https://support.twilio.com/hc/en-us/articles/223134027-Twilio-support-for-opt-out-keywords-SMS-STOP-filtering-
         if(!$reqVars['Body']){return;}//nothing more to do if no body content was provided
         if(accessData('liveServer')){twilioValidate(0);}
         $msg=strtoupper(trim($reqVars['Body']));
         if(in_array($msg,array('STOP','STOPALL','UNSUBSCRIBE','CANCEL','END','QUIT'))!==false){ #error_log('Twilio user has unsubscribed, dont send a message');
            twilioSubToggle('rmv',$reqVars['From'],$msg);
         }elseif(in_array($msg,array('START','YES','UNSTOP','MORE','SUBSCRIBE'))!==false){ #error_log('Twilio user has resubscribed after opting out, dont send a message');
            twilioSubToggle('add',$reqVars['From'],$msg); 
            if(in_array($msg,array('MORE','SUBSCRIBE'))!==false){ //user is a first time subscriber to the marketing list
               twilioSend($reqVars['From'],$twSubMsg);
            }
         }else{ //send default response message if landing here
            twilioSend($reqVars['From'],$twDefMsg); 
         }
      break;
      case 'status': //https://www.twilio.com/docs/sms/tutorials/how-to-confirm-delivery-php
         if(accessData('liveServer')){twilioValidate(0);}
         switch($reqVars['MessageStatus']){
            case 'failed': 
            case 'undelivered': //https://www.twilio.com/docs/sms/api/message-resource#delivery-related-errors
               if($reqVars['ErrorCode']=='30001'){error_log('Twilio error 30001, queue overflow - should resend this message later');return;} //this should only ever happen with HUGE text blasts
               if($reqVars['ErrorCode']=='20003'){error_log('Twilio error 20003, authentication failure');return;} //authentication failure - this is Twilio and should not kill subscribers
               if($reqVars['ErrorCode']=='30007'){error_log('Twilio error 30007, failed per carrier policies');return;} //carriers were unable/unwilling to send the message
               if($reqVars['ErrorCode']=='30006'){error_log('Twilio error 30006, number is a landline');}
               if($reqVars['ErrorCode']=='21610'){error_log('Twilio error 21610, number has previously opted out');}
               twilioSubToggle('rmv',$reqVars['From']); 
            break;
            case 'sent':
            case 'delivered':
               ## MESSAGE HAS BEEN SENT BEYOND TWILIO - UPDATE SUCCESS TRACKING IF NEEDED ##
            break;
            case 'accepted':
            break;
            case 'queued':
            break;
            case 'sending':
            break;
            case 'receiving':
            break;
            case 'received': 
            break;
         }
      break;
      case 'send':
         if(!$twInclude){twilioValidate(1);} //dont attemp validation if using this script as an include
         twilioSend($reqVars['twRecip'],$reqVars['twMsg']); //send message if message and number values are available
      break;
      case 'demo':
         twilioSend('+16512481822','Demo message.');
      break;
      case 'lookup':
         if(!$reqVars['twRecip']){return;}
         $toNumPrep=textMsgNumPrep($reqVars['twRecip'],'addPfxPlus');#error_log($toNumPrep); //make sure the $toNum is formatted correctly
         #try{$phone_number = $twilio->lookups->v1->phoneNumbers($toNumPrep)->fetch();}
         try{$phone_number = $twilio->lookups->v1->phoneNumbers($toNumPrep)->fetch(["type" => ["carrier"]]);}
         catch(Exception $e){twilioCatchError($e,$toNumPrep);}
         print '<pre>'; print_r($phone_number); print '</pre>';
      break;
   }
}

?>