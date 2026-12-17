<?php #recaptcha v2, v2inv and v3 verification
//error_log('recaptcha verify called');
## 4-16-24 CSC - REMOVED REMOTE_ADDR FROM VALIDATION STRING BECAUSE THIS WILL FAIL IF USER IS ON A VPN ##
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
require_once(accessData('composer').'vendor/google/recaptcha'.(phpSubVersion()<7?'-1.1':'').'/src/autoload.php');
$recapError=''; $recapRoute=alphanumonly($recapRt?$recapRt:($_GET['rcprt']?$_GET['rcprt']:'init')); #error_log('recapRoute: '.$recapRoute);
switch($recapRoute){
   case 'post': //double check recaptcha values supplied after form submission - relies on form_hash and form_ckst (sent as ghash above) values being submitted, showing completion of data sent and received for intial validation
      $recapValid=$_SESSION['recaptchaValidated']; $recapHash=$_SESSION['recaptchaValHash']; 
      $reqHash=$reqVars['form_hash']; $ckHash=hashValue($recapValid./*$_SERVER['REMOTE_ADDR'].*/$reqVars['form_ckst']); 
      if(accessData('recaptchaLog')){
         error_log('recapValid: '.$recapValid.', recapHash: '.$recapHash.', ckHash: '.$ckHash.', reqHash: '.$reqHash);
      }
      if(!$recapValid || !$recapHash || $recapHash!=$ckHash || $recapHash!=$reqHash){$recapError='Sorry, there was an error validating your submission.  Please try again.';}
      unset($_SESSION['recaptchaValidated']); unset($_SESSION['recaptchaValHash']); //clear recaptchaValidated value after one use
   break;
   case 'init':  //validate response
   default:
      unset($_SESSION['recaptchaValidated']); unset($_SESSION['recaptchaValHash']);
      $recapResponse=isset($_POST["gresponse"])?$_POST["gresponse"]:"";
      if(accessData('recaptchaLog')){
         error_log($_SERVER['HTTP_HOST'].' recap init, verify start: '.($_POST["gresponse"]?substr($_POST["gresponse"],0,20):'').', referrer: '.$_SERVER['HTTP_REFERER'].', requestURI: '.$_SERVER['REQUEST_URI'].', tStamp: '.time()); 
      }
      if(!empty($recapResponse)){
         $recapArg=accessData('recaptchaForceVersion')?accessData('recaptchaForceVersion'):(alphanumonly($_GET['rcv']?$_GET['rcv']:($_GET['v2inv']?'v2inv':($_GET['v3']?'v3':(accessData('recaptchaVersion')?accessData('recaptchaVersion'):'')))));
         $recaptcha = new \ReCaptcha\ReCaptcha(accessData('recaptchaPrivKey',$recapArg));
         // If file_get_contents() is locked down on your PHP installation to disallow its use with URLs, then you can use the alternative request method instead.
         // This makes use of fsockopen() instead.
         // $recaptcha = new \ReCaptcha\ReCaptcha($secret, new \ReCaptcha\RequestMethod\SocketPost());
         // Make the call to verify the response and also pass the user's IP address
         #$resp = $recaptcha->verify($recapResponse, $_SERVER['REMOTE_ADDR']); 
         if($recapArg=='v3'){
            $reqScore=accessData('recaptchaScore')??.6;
            $resp = $recaptcha->setExpectedHostname($_SERVER['HTTP_HOST'])
               #->setExpectedAction('prcgift')
               ->setScoreThreshold($reqScore)
               ->verify($recapResponse, $_SERVER['REMOTE_ADDR']);
         }else{
            $resp = $recaptcha->verify($recapResponse, $_SERVER['REMOTE_ADDR']);
         }
         if(accessData('recaptchaLog')){
            error_log($_SERVER['HTTP_HOST'].' recapArg: '.$recapArg.', success: '.($resp->isSuccess()).($recapArg=='v3'?', reqScore: '.$reqScore.', retScore: '.$resp->getScore():'')); 
            #errorLogArray($resp);
         }

         if($resp->isSuccess()){
            $_SESSION['recaptchaValidated']=time(); //5-8-23 CSC give.php - set a recaptcha validated timestamp for comparison during submission
            $_SESSION['recaptchaValHash']=hashValue($_SESSION['recaptchaValidated']./*$_SERVER['REMOTE_ADDR'].*/($_POST["ghash"]??"")); //10-6-23 CMDI - ghash is form_validate value sent by _form.php - OTHER scripts may use a different value not verified below
            #error_log('recaptcha verified: '.$_SESSION['recaptchaValidated'].',recapHash pre: '.$_SESSION['recaptchaValidated'].$_SERVER['REMOTE_ADDR'].$_POST["ghash"].' hash post: '.$_SESSION['recaptchaValHash']);
            print 'valid'.($_POST["hashret"]?'|'.$_SESSION['recaptchaValHash']:''); exit; 
         }else{
            $recapError=($recapArg=='v2inv'||$recapArg=='v3'?"":"Please complete the visual confirmation\n")."Error: ";
            foreach($resp->getErrorCodes() as $code){
               $recapError.=($code=='score-threshold-not-met'?'Sorry, your submission could not be validated. Please try again.':$code)."\n";
            }
            print $recapError; exit;
         }
      }else{
         print $recapArg=='v2'?'Please complete the visual confirmation':'Unable to validate your submission. Please try again.'; exit;
      }
      print 'Invalid response, please try again'; exit;
   break;
}

?>