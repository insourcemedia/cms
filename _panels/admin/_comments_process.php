<?php require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); ?>
<?php
//clean received variables (but DONT escape)
$varList=array('tbl','rID','cID','cDo','cmt','ttl','nm','em','uc','ref','noalrt','capHash','capStck');
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
if($rID && $cDo){
	switch($cDo){
		case 'yes': $cRes=processDB('query',"UPDATE `_comments` SET `approved`='1',`tStamp`='".time()."' WHERE `id`='".intval($cID)."'"); break;
		case 'no': $cRes=processDB('query',"UPDATE `_comments` SET `approved`='0',`tStamp`='".time()."' WHERE `id`='".intval($cID)."'"); break;
		case 'rm': $cRes=processDB('query',"DELETE FROM `_comments` WHERE `id`='".intval($cID)."' OR `replyto`='".intval($cID)."'"); break;
		case 'edit': $cRes=processDB('query',"UPDATE `_comments` SET `comments`='".escapeString($cmt)."' WHERE `id`='".intval($cID)."'"); break;
		case 'post': 
         //post captcha check added 9-19-25 adapted from _form.php
         //double check recaptcha if in use - checking the form HTML content for the "captcha" keyword, so NOT relying on anything sent back from the client during submission to trigger this additional check
         if(!empty($capHash)&&!empty($capStck)){
            $reqVars['form_hash']=$capHash;
            $reqVars['form_ckst']=$capStck;
            $recapRt='post'; require_once($_SERVER['DOCUMENT_ROOT']."/_libs/recaptcha_verify.php");
            if($recapError){print $recapError; exit;} //if the extra testing failed, alert user and exit submission process
         }
			$eAdd=encryptData(accessData('encstr'),($em?$em:clientData("mailFrom_blog")),1);
			$q="INSERT INTO `_comments` (`id`,`IP`,`admin`,`replyto`,`link`,`name`,`eAdd`,`date`,`comments`,`approved`,`tStamp`) ".
			"VALUES('0','".escapeString($_SERVER['REMOTE_ADDR'])."','".($uc?0:1)."','".intval($ref)."','".$tbl.'|'.$rID."','".escapeString($nm)."','".escapeString($eAdd)."','".time()."','".escapeString($cmt)."','".($uc&&$_SESSION['masterPrefs']['commentAutoApprove']!='yes'?0:1)."','".time()."')"; #error_log($q);
			$cRes=processDB('query',$q); 
		break;
	}
}

//if these were user posted comments, return success or failure
if($uc){print $cRes?($_SESSION['masterPrefs']['commentAutoApprove']=='yes'?2:1):0;}

//also send an admin OR user alert
if($cDo=='post' && $cRes && ($uc || ($ref && !$noalrt))){
	$pRow=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `id`='".intval($rID)."' LIMIT 1");
	$GLOBALS['Sender']=clientData('mailFrom_def');
	$GLOBALS['ReplyTo']=$uc?$em:clientData("mailFrom_blog");
	$GLOBALS['SenderName']=$uc?$nm:$_SESSION['masterPrefs']['orgTitle'];
	$GLOBALS['Subject']=$uc?ucfirst($tbl)." Comment Submission - ".date("n/j/y"):$_SESSION['masterPrefs']['orgTitle'].' - '.ucfirst($tbl)." Comment Response";
	if($uc){
		$ccAuthor=$_SESSION['sitePanels'][($_SESSION['forcePrefs']['blogTable']?$_SESSION['forcePrefs']['blogTable']:'blog')]['commentsToPostAuthor']?1:0;
		//send the admin alert email to the current blog post author if an email is available, also send to general blog admin recipient
		$GLOBALS['Recipient']=clientData("mailTo_blog").($ccAuthor && $pRow['userEmail']?', '.decryptData(accessData('encstr'),$pRow['userEmail']):'');#error_log($GLOBALS['Recipient']);
		$GLOBALS['Message']="Post Title: ".convertFromHTML($ttl/*,'UTF-8'*/)."\n\nUser Name: ".$nm."\n\nUser Email: ".$em."\n\nComments: ".$cmt."\n\n".
		($_SESSION['masterPrefs']['commentAutoApprove']=='yes'?"\n### THIS COMMENT WAS AUTOMATICALLY APPROVED AND IS LIVE ON THE SITE ###\nyou can change this setting in your admin control panel\n\n":"").
		"\nLogin to the https://".$_SERVER['HTTP_HOST']." admin to review, publish or delete this comment.";
	}elseif($rRow=processDB('queryAssoc',"SELECT _comments.* FROM `_comments` WHERE `id`='".intval($ref)."' LIMIT 1")){
		$GLOBALS['Recipient']=decryptData(accessData('encstr'),$rRow['eAdd']);
		$GLOBALS['Message']="Hi ".$rRow['name'].",\n\n".$nm." has responded to your comments on the following ".$_SESSION['masterPrefs']['orgTitle']." ".ucfirst($tbl)." post: ".
		"\n\n".$pRow['title']."\n".siteHostURL().'/'.$pRow['lookupURL']."\n\nYour comments:\n".$rRow['comments']."\n\nResponse:\n".$cmt;
		#"\n\n---------------------\n".$pRow['title']."\n---------------------\n\nYour comments:\n".$rRow['comments']."\n\nResponse:\n".$cmt;
	}
	#error_log('Message: '.$GLOBALS['Message']);
	#error_log('Recipient: '.$GLOBALS['Recipient']);
	if($GLOBALS['Message']){$mRes=sendEmail('generalForm',accessData('liveServer')?0:1);}
}
?>