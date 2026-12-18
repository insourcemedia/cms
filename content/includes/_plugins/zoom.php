<?php ## ZOOM cloud recording and account API connections - setup for SMEI 2-2-24
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

#$curlURL="https://api.zoom.us/v2/users/";
#$curlURL="https://api.zoom.us/v2/users/jessica@mnriglobal.com";
#$curlURL="https://api.zoom.us/v2/users/AqCS8_tVSbKTIjqT63pSLA"; //same as candice@ but with user account ID
#$curlURL="https://api.zoom.us/v2/accounts/";#4211433447
#$curlURL="https://api.zoom.us/v2/videosdk/recordings"; - NOT AVAILABLE WITH OAUTH (video SDK)
#$curlURL="/meetings/{meetingId}/recordings";

# setup API credentials here -> https://marketplace.zoom.us/
   
#exec("curl -X POST ".$curlURL." -d 'grant_type=account_credentials' -d 'account_id=".$acctID."' -H 'Host: zoom.us' -H 'Authorization: Basic ".$authVal."'",$output);
#if(!$jsonData=json_decode($output[0],1)){die('unable to get oauth credentials');} print '<pre>'; print_r(json_decode($output[0])); print '</pre>'; exit;
#exec("curl -X GET ".$curlURL." -H 'Host: zoom.us' -H 'Authorization: Bearer ".$jsonData['access_token']."'",$output2);
#if(!$jsonData=json_decode($output[0],1)){die('unable to get user access');} print '<pre>'; print_r(json_decode($output2[0])); print '</pre>'; exit;

function zoomCurlCall($curlURL="",$headers=array(),$postVars=array(),$altReqType=''){
   $ch = curl_init();
   curl_setopt($ch, CURLOPT_URL, $curlURL);
   curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
   curl_setopt($ch,CURLOPT_TIMEOUT, 30); 
   curl_setopt($ch,CURLOPT_MAXREDIRS, 10);
   #curl_setopt($ch,CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
   if($altReqType){curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $altReqType);} //GET POST DELETE
   if($postVars){
      curl_setopt($ch, CURLOPT_POST, 1);
      curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postVars));
   }
   $response = curl_exec($ch);
   if($response===false){die('Zoom cURL error: '.curl_error($ch));}
   $jsonData = json_decode($response,1); #errorLogArray($jsonData); #print '<pre>'; print_r($jsonData); print '</pre>';
   return $jsonData;
}

function zoomGetToken($args=array()){
   $zmAcct=$args['zoomAcct']??'';
   //begin by establishing a token to use
   $curlURL="https://zoom.us/oauth/token";
   $clientID=accessData("zoomClientID",$zmAcct);
   $clientSecret=accessData("zoomClientSecret",$zmAcct);
   $acctID=accessData("zoomAcctID",$zmAcct);
   #error_log('creds, clientID: '.$clientID.', clientSecret: '.$clientSecret.', acctID: '.$acctID); exit;
   $authVal=base64_encode($clientID.':'.$clientSecret);
   $headers = array();
   $headers[] = "Content-Type: application/x-www-form-urlencoded";
   $headers[] = "Host: zoom.us";
   $headers[] = "Authorization: Basic ".$authVal;
   $postVars=array("grant_type"=>"account_credentials","account_id"=>$acctID);
   return zoomCurlCall($curlURL,$headers,$postVars,'');
}

function zoomProcess($rt="",$args=array()){
   //route according to $rt value
   switch($rt){
      case 'fetchvid':
         $fetchVids=array(); $fetchAltVids=array(); $retVids=array();
         if(!$args['mtID']){return 'Error: No meeting ID provided';}
         $creds=zoomGetToken($args);
         //fetch the videos for the specified meeting ID
         $curlURL="https://api.zoom.us/v2/meetings/".trim(str_replace(' ','',$args['mtID']))."/recordings";
         #"https://api.zoom.us/v2/users/{sub_account_user_id}/recordings"
         $headers = array();
         $headers[] = "Content-Type: application/x-www-form-urlencoded";
         $headers[] = "Authorization: Bearer ".$creds['access_token'];
         $vidData=zoomCurlCall($curlURL,$headers,array(),''); #errorLogArray($vidData);
         $recFiles=!empty($vidData['recording_files'])?$vidData['recording_files']:$vidData;
         if(empty($recFiles)){return 'Error: No videos found for meeting ID: '.$args['mtID'];}
         foreach($recFiles as $files){ //COULD BE MORE THAN ONE FILE (multi-day courses)
            #if($files['file_type']=='MP4' && ($files['recording_type']=='shared_screen_with_speaker_view'||$files['recording_type']=='shared_screen_with_speaker_view(CC)')){
            if(!empty($files['file_type']) && $files['file_type']=='MP4'){
               if(strpos($files['recording_type'],'shared_screen_with_speaker_view')!==false){$fetchVids[]=$files['download_url'];}
               if(strpos($files['recording_type'],'active_speaker')!==false){$fetchAltVids[]=$files['download_url'];}
            }
            if(!empty($args['vidLimit'])&&(count($fetchVids)>=$args['vidLimit']||count($fetchAltVids)>=$args['vidLimit'])){break;}
         }
         if(!$fetchVids&&!$fetchAltVids){return 'Error: No videos available for meeting ID: '.$args['mtID'];}
         $getVids=!empty($fetchVids)?$fetchVids:$fetchAltVids;
         foreach($getVids as $srcURL){
            #set_time_limit(0);
            $relDir='/_uploads/'.($args['saveDir']??'zoom');
            if(!is_dir($_SERVER['DOCUMENT_ROOT'].$relDir)){mkdir($_SERVER['DOCUMENT_ROOT'].$relDir,accessData('uploadPerms'));}
            if(!is_dir($_SERVER['DOCUMENT_ROOT'].$relDir.'/_source')){mkdir($_SERVER['DOCUMENT_ROOT'].$relDir.'/_source',accessData('uploadPerms'));}
            $relPath=$relDir.'/_source/zm_'.createID(12).'.mp4';
            $svPath=$_SERVER['DOCUMENT_ROOT'].$relPath;
            if(file_exists($svPath)){unlink($svPath);}
            #error_log('srcURL: '.$srcURL.', svPath: '.$svPath);
            $fp = fopen($svPath,'w+');
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_HTTPHEADER, array("Authorization: Bearer ".$creds['access_token'])); //download access token requirement added 3-17-25
            curl_setopt($ch, CURLOPT_URL, $srcURL);
            curl_setopt($ch, CURLOPT_TIMEOUT, 600);
            curl_setopt($ch, CURLOPT_FILE, $fp); // write curl response to file
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_exec($ch); 
            #curl_close($ch);
            fclose($fp);
            $retVids[]=$relPath;
            //if S3 storage is requested, the video should be moved to the specified AWS location and the local video deleted
            if(!empty($args['curPanel'])&&$_SESSION['sitePanels'][$args['curPanel']]['useS3']){#error_log('move to s3');
               processS3FileAction("putFile",$relPath,array('rmvSrc'=>1));
            }
         }
         return implode(',',$retVids);
      break;
   }
}

#print zoomProcess('fetchvid',array('mtID'=>' 861 9542 3182 ','saveDir'=>'_zoomtest'));




?>