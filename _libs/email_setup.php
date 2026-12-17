<?php
### NOTE THAT WE NO-LONGER USE THIS FILE FOR CUSTOMIZATION - CREATE email_setup_xx.php FILES FOR ADDING CUSTOM EMAIL PROCESSING ###
### NO LONGER ALLOWING THIS SCRIPT TO BE CALLED INDEPENDENTLY - THIS FUNCTION MUST BE CALLED AS PART OF A SCRIPT INCLUDE ###

function sendEmail($route,$remoteSend=0,$remoteSendArgs="",$preserveMailGlobals=0){
	//reset variables
	$sender=''; $recipients=''; $subject=''; $message=''; $attachments=array(); $htmlMsg=''; $bccList=''; $ccList=''; $mSendSgls=0; $mPostStats=0;
   if($remoteSend==0&&!accessData('liveServer')){$remoteSend=1;} //5-21-25 - always use remote send if not on live server
	//make sure sitePanel definitions are available
	#if(!$_SESSION['sitePanels']){sitePanelSetup();} - done in _setup.php now
	//declare any common globals
	global $orderID, $curPanel, $orderType;
	//create the appropriate email content here
	switch($route){
		
		## GENERAL MESSAGES ##
		case 'requestID':
			$sender=checkSlashes(strip_tags($GLOBALS['email']),0,0);
			$recipients=clientData("mailTo_reqID");
			$subject=$_SERVER['HTTP_HOST']." - Request for User Login";
			$message.=checkSlashes(strip_tags($GLOBALS['comments']),0,0);
			$message.="\n\nRequest from: ".checkSlashes(strip_tags($GLOBALS['name']),0,0)." - ".$sender;
		break;
		
		case 'pswdReminder':
			$sender=clientData("mailFrom_def");
			$recipients=$GLOBALS['sendEmail'];
			$subject=$_SERVER['HTTP_HOST']." - Password Reminder";
			$message.="Your password is: ".$GLOBALS['sendPswd'];
		break;
		
		case 'errorForm':
		case 'errorFormPmt':
		case 'generalForm':
		case 'htmlForm':
		case 'htmlTextForm':
	      if(function_exists('customEmailSetup')){customEmailSetup();} //5-30-24 SMEI - custom function to update global values
			//this send option will use globally available options or defaults
			#$sender=$GLOBALS['bccList']&&clientData("mailTo_bcc")?clientData("mailTo_bcc"):($GLOBALS['Sender']?$GLOBALS['Sender']:clientData("mailFrom_def"));
			$sender=$GLOBALS['Sender']?$GLOBALS['Sender']:($GLOBALS['bccList']&&clientData("mailTo_bcc")?clientData("mailTo_bcc"):clientData("mailFrom_def"));
			#$senderName=$GLOBALS['NoSenderName']?"":(convertFromHTML($GLOBALS['SenderName']?$GLOBALS['SenderName']:$_SESSION['masterPrefs']['adminEmailName']));
			$senderName=$GLOBALS['NoSenderName']?"":($GLOBALS['SenderName']?$GLOBALS['SenderName']:$_SESSION['masterPrefs']['adminEmailName']);
			$bounce=$GLOBALS['Bounce']?$GLOBALS['Bounce']:accessData("mailerBounceAddress");
			if(stripos($route,'error')!==false){ //updated for HODAG 9-13-21 - separating error form types so only certain errors are cc'd to site prefs controlled recipient
				$recipients=clientData("mailTo_".str_replace('Form','',$route)); if(!$recipients){$recipients=clientData("mailTo_error");}
				$route='errorForm';//reset to standard errorForm route for use below
			}else{
				#$recipients=$GLOBALS['bccList']&&clientData("mailTo_bcc")?clientData("mailTo_bcc"):($GLOBALS['Recipient']?$GLOBALS['Recipient']:clientData("mailTo_def"));
				$recipients=$GLOBALS['Recipient']?$GLOBALS['Recipient']:clientData("mailTo_def");
			}
			#error_log('recipients: '.$recipients);
			#$recipients=$route=='errorForm'?clientData("mailTo_error"):($GLOBALS['bccList']&&clientData("mailTo_bcc")?clientData("mailTo_bcc"):($GLOBALS['Recipient']?$GLOBALS['Recipient']:clientData("mailTo_def")));
			$bccList=$GLOBALS['bccList']??"";
			if($bccList&&clientData("mailTo_bcc")){$bccList=clientData("mailTo_bcc").','.$bccList;}
			//if the sender is the default system sender and the recipient is NOT the system admin recipient, then use the admin system recipient as the reply to, as the system sender may NOT be a monitored inbox (setup only to allow sending from this server for this site)
			$replyTo=$GLOBALS['ReplyTo']?$GLOBALS['ReplyTo']:$sender;
			if($replyTo==clientData("mailFrom_def") && $sender==clientData("mailFrom_def") && $recipients!=clientData("mailTo_def")){
				$replyTo=explode(',',clientData("mailTo_def")); $replyTo=trim($replyTo[0]);
			}
			$subject=$GLOBALS['Subject'];
			$mSendSgls=$GLOBALS['mSendSgls'];
			$mID=intval($GLOBALS['mTrackID']);
			$mTrackMsg=$mID?1:0;
			$mPostStats=$mTrackMsg&&$GLOBALS['mPostStats']?1:0;
			//default to sending either as plain text or html, or both
			switch($route){
				case 'errorForm': $message=$GLOBALS['Message']?$GLOBALS['Message']:""; break; #print '<br /><br />send errorForm email<br />subject: '.$subject.'<br />recipients: '.$recipients.'<br />message: '.$message.'<br />';
				case 'generalForm': 
				case 'htmlTextForm': $message=$GLOBALS['Message']?$GLOBALS['Message']:""; $htmlMsg=$GLOBALS['htmlMsg']?$GLOBALS['htmlMsg']:""; break;
				case 'htmlForm': $htmlMsg=$GLOBALS['htmlMsg']?$GLOBALS['htmlMsg']:$GLOBALS['Message']; break;
			}
			//add attachements if available
			if($GLOBALS['Attachments']){$attachments=$GLOBALS['Attachments'];}
		break;
		
		default:
			//include custom email setups if any exist
			$ckDir=$_SERVER['DOCUMENT_ROOT']."/_libs/";
			$dirFiles=fileArray($_SERVER['DOCUMENT_ROOT']."/_libs/");
			foreach($dirFiles as $file){
				if(strpos($file,"email_setup_")===0){include($ckDir.$file);}
			}
		break;
	}
	
	//clear all email global values if requested
	if(!$preserveMailGlobals){
		$sndVars=array('Sender','ReplyTo','NoSenderName','SenderName','Bounce','Recipient','bccList','Subject','Message','htmlMsg','mSendSgls','mTrackID','mPostStats');
		foreach($sndVars as $sv){unset($GLOBALS[$sv]);}
	}
	
	//if all email should ONLY go to master admin account, switch up the recipient values here
	if(accessData('emailToMasterAdminOnly')&&!accessData('mailerLogOnly')){ 
      if(accessData('mailerLog')){error_log('admin only, real recipients: '.$recipients);}
		$recipients=accessData('masterEmail');
		$bccList=""; $ccList="";
	}
	//make sure sender is just one address
	$sender=explode(',',$sender);$sender=trim($sender[0]);
   if(empty($replyTo)){$replyTo=$sender;}
	//make sure text content does NOT include HTML entities
   $mDecoding=accessData('mailerDecoding')??'UTF-8';
   $mEncoding='UTF-8';
	if($senderName){$senderName=convertFromHTML($senderName,$mDecoding,0,0);}
	if($subject){$subject=convertFromHTML($subject,$mDecoding,0,0,0,0,1);} //convertFromHTML($text="",$encoding="",$convertAll=0,$conformLineBreaks=0,$removeLineBreaks=0,$escapeSpecialChars=0,nobullets=0)
	if($message){$message=convertFromHTML($message,$mDecoding,0,0);}
	
	//check recipient lists
	if($recipients && !$bccList){
		$recipCt=explode(',',$recipients);
		//if there are 10 or fewer recipients, make sure to send the message to each independently and not as a BCC email
		if(count($recipCt)<10){$mSendSgls=1;}
		//if this is not insource hosted, default local mail send program will be used, so hide multiple recipients as BCC and use sender as main recipient
		if(!accessData('insourceHosted') && count($recipCt)>1){
			#$bccList=$recipients; $recipients=$sender; //ONLY use specified recipients since the sender email may NOT be one setup to expect to receive email - issue with TSHM 11/6/19
			$recipients=array_shift($recipCt);
			$bccList=implode(',',$recipCt);
		}
	}
	
	//add a date to the message
	#if($message){$message.="\n\n\n-- message sent on ".date("n/j/y \\a\\t g:ia",getCentralTime(1,0))." --";}
	
	//record email content to a temp file if requested
	if(accessData('mailerRecordToFile')){
		$emTxt="-- NEW EMAIL at ".date("n/j/y g:ia",time())." --\n\nrecipients: ".$recipients."\n\nccList: ".$ccList."\n\nbccList: ".$bccList."\n\nsubject: ".$subject."\n\nmessage: ".$message."\n\nhtmlMsg: ".$htmlMsg."\n\nattachments: ".
      (is_array($attachments)?implode(", ",$attachments):$attachments)."\n\n";
		file_put_contents($_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/email_send_track_'.time().'.txt',$emTxt,FILE_APPEND); 
	}

   //11-10-22 - setup data string here, even if sending locally, to accommodate potential alt send process below
   $data="&mEncoding=".$mEncoding;
   $data.="&mHost=".$_SERVER['HTTP_HOST'];
   $data.="&adminCC=0"; #.accessData('newsletterAdminCC')
   $data.="&mDevMode=".(accessData('mailerDevMode')?1:0);
   $data.="&mLib=".accessData('mailerLibrary');
   $data.="&mTsp=".accessData('mailerTransport');
   $data.="&mKey=".accessData('mailerKey');
   $data.="&retStatus=1";
   $data.="&sender=".urlencode($sender);
   $data.="&senderName=".urlencode($senderName);
   $data.="&replyTo=".urlencode($replyTo);
   $data.="&bounce=".urlencode($bounce);
   $data.="&subject=".urlencode($subject);
   $data.="&mSendSgls=".urlencode($mSendSgls);
   $data.="&mTrackMsg=".$mTrackMsg;
   $data.="&mPostStats=".$mPostStats;
   $data.="&mID=".$mID;
   #error_log('Mail tracking send - '.$data);
   if($remoteSendArgs){$data.=$remoteSendArgs;} //include extra arguments if provided
   if(!empty($message)){$data.="&message=".urlencode($message);}
   if(!empty($htmlMsg)){$data.="&htmlMsg=".urlencode($htmlMsg);}

   //2-6-25 - unless explicitly instructed to ignore, check to see if recipients are using a domain rejecting email from this server and reroute message to alterative sending server - ONLY USE this process for relatively small recipient lists
   if(accessData('insourceHosted') && empty(accessData('mailerIgnoreAltSend')) && count(explode(',',$recipients))+count(explode(',',$bccList))<40){
      $altCt=0;
      include(accessData('mailsetup').'alt_mailer_domains.php'); //2-6-25 - include contains $altSendDomains array and $altSendURL string
      if(!empty($altSendDomains)){ 
         $recipLists=array('recipients'=>array('orig'=>$recipients?explode(',',$recipients):array(),'alt'=>array()),'bccList'=>array('orig'=>$bccList?explode(',',$bccList):array(),'alt'=>array())); 
         foreach($recipLists as $k => $lst){
            foreach($lst['orig'] as $em){
               $emCk=explode("@",$em);
               if(in_array($emCk[1],$altSendDomains)){$recipLists[$k]['alt'][]=$em;$altCt++;}
            }
         } #errorLogArray($recipLists); 
      }
      if($altCt>0){ #error_log('altCt: '.$altCt); //if alt send recipients were found, create an updated data string with only those recipients
         $altData="recipients=".urlencode(implode(",",$recipLists['recipients']['alt']))."&bccList=".urlencode(implode(",",$recipLists['bccList']['alt']))."&ccList=".urlencode($ccList).$data;
         $altPostURL=$altSendURL;#str_replace('http://','https://',accessData('mailerScript','altsend')); //2-22-24 - make sure sending to a SECURE mail relay #error_log('alt remote script: '.$altPostURL); error_log('altData: '.$altData);
         if(accessData('mailerLogOnly')){error_log('alt send url: '.$altPostURL.', data: '.$altData);$result=1;}
         else{$result=do_post_request($altPostURL,$altData);}
         if(intval($result)!=1){$result=0;}
         //remove the alt sent addresses from the standard send data string
         $recipients=implode(",",array_diff($recipLists['recipients']['orig'],$recipLists['recipients']['alt']));
         $bccList=implode(",",array_diff($recipLists['bccList']['orig'],$recipLists['bccList']['alt']));
         if(!$recipients&&!$bccList){return $result;} //if no recipients or BCC remain after pulling the alt recipients, exit here
      }
   }
   //99-12-25 - add recipients to data string here even though it is not used in local sending scripts - this gives us a complete data string for the error log if needed below
   $data="recipients=".urlencode($recipients)."&bccList=".urlencode($bccList)."&ccList=".urlencode($ccList).$data;
	
	//send the message via include or remote mailing script
	#error_log('remoteSend: '.$remoteSend.', mailerLogOnly: '.accessData('mailerLogOnly').', liveServer: '.accessData('liveServer').', mailerDevMode: '.accessData('mailerDevMode').', mailerAutoRemote: '.accessData('mailerAutoRemote'));
	if(!$remoteSend && !accessData('mailerLogOnly') && (accessData('liveServer')||accessData('mailerDevMode')||!accessData('mailerAutoRemote'))){ #error_log('use local send for recipients: '.$recipients);
		$mInclude=1; $isRemote=0; if(!accessData('liveServer')){$mDevMode=1;} //DONT actually attempt to send a message if on the local dev server
		if(accessData('insourceHosted')){
			require(accessData('mailerScript','include')); //the $result variable will be set by the email processing script
		}else{ //if not hosted on insourcemedia server, use the local email send script
         #$htmlMsg="<h3>HTML Message:</h3><p>".str_replace("\n","</p><p>",$message)."</p>";
			require_once($_SERVER['DOCUMENT_ROOT']."/_libs/email_process.php"); 
			$result=$mDevMode==1?1:sendMIME($sender,$senderName,$replyTo,$recipients,$ccList,$bccList,$subject,$message,$htmlMsg,$attachments,$mEncoding);
		}
	}else{ #error_log('use remote send');
      $postURL=str_replace('http://','https://',accessData('mailerScript')); //2-22-24 - make sure sending to a SECURE mail relay
      if(accessData('mailerLogOnly')){error_log('remote send url: '.$postURL.', data: '.$data);$result=1;}
      else{$result=do_post_request($postURL,$data);}
      if(intval($result)!=1){$result=0;}
   }

   if(!accessData('mailerLogOnly')){
      if(accessData('mailerLogAll')){error_log('mailsend data: '.$data);} //NFI
      elseif(accessData('mailerLog')){error_log("mailsend subject: ".$subject.", sender: ".$sender.", senderName: ".$senderName.", replyTo: ".$replyTo.', recipients: '.$recipients.", bounce: ".$bounce);} //NFI
      if(accessData('mailerLogAll')||accessData('mailerLog')){error_log('mailsend result: '.$result);} //NFI
   }

	#error_log("result=".$result);
	return $result;
}

## DON'T ALLOW THIS SCRIPT TO BE CALLED INDEPENDENTLY - SHOULD HELP PREVENT POSSIBLE SPAM ABUSE ##
/*//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set.
#error_log($_SERVER['PHP_SELF']);
if(strpos($_SERVER['PHP_SELF'],'email_setup.php')!==false){
	//grab the needed lib files
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	extract($_REQUEST);
	//clean every variable that was sent
	foreach($_REQUEST as $key => $val){if($key!='PHPSESSID'){$$key=checkSlashes(strip_tags($val),0,0);}}
	sendEmail($route);
}*/

?>