<?php 
#error_log($_SERVER['PHP_SELF'].','.$_SERVER['REQUEST_URI']);

//grab includes and unpack variables if this script is being called directly (or by its psuedo URL of /emtrk)
if(strpos($_SERVER['PHP_SELF'],'_enewsletters_track.php')!==false||strpos($_SERVER['REQUEST_URI'],'emtrk')!==false){
	#require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	//make sure sent variables are clean
	$varList=array('trk','mID','eRecip','mSent','mFail','retStatus');
	foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
}

//if $mID and $trk are not set, attempt to set them via the base64 decoded GET string
if(!$mID||!$trk){ 
	$getBase64=explode('|',base64_decode(urldecode($_SERVER['QUERY_STRING'])));
	$mID=$getBase64[0];
	$trk=$getBase64[1];
	$eRecip=$getBase64[2];
}

function updateMsgTrackTables($mID,$col,$eRecip,&$trkCols){ #error_log('Mail tracking - updateMsgTrackTables, mID='.$mID.', col='.$col.',eRecip='.$eRecip);
	$autoUnsub=$col=='fails'?1:0; //auto unsubscribe this user if we're updating the fails column
	$autoSub=$col=='opens'?1:0; //2-16-21 - if this is an opening track, make sure this user is subscribed - may have been unsubscribed during initial send, but should be re-subscribed if opening messages again
	//check for existing user record
	$eRecipEnc=encryptData(accessData('encstr'),$eRecip,1);
	$uCol=$col=='forwards'?'sends':$col; //substitute sends for forwards when working with user accounts
	#$uRes=processDB('query',"SELECT `id`,`".$uCol."` FROM `_usracts` WHERE `eAdd`='".$eRecipEnc."' LIMIT 1");
 	#error_log("Mail tracking - SELECT * FROM `_usracts` WHERE `eAdd`='".$eRecipEnc."' LIMIT 1");
	$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `eAdd`='".$eRecipEnc."' LIMIT 1");
	if(processDB('rowCt',$uRes)>0){ //update existing user row if needed
		$uRow=processDB('assoc',$uRes); $uID=$uRow['id']; #error_log('user row found');
		$uVals=$uRow[$uCol]?explode(',',$uRow[$uCol]):array();
		//add the current message ID if not already present in the indicated column
		if(!in_array($mID,$uVals)){ #error_log('add '.$uCol);
			//NOTE we will auto-unsubscribe the user if exceeded the unopened message auto-unsubscribe threshold
			@$openThresh=intval($_SESSION['masterPrefs']['nlUnsubThreshold']?$_SESSION['masterPrefs']['nlUnsubThreshold']:5); #error_log('openThresh '.$openThresh);
			if($openThresh>0){
				@$uSendsCt=!$uRow['sends']?0:count(explode(',',$uRow['sends'])); #error_log('Mail tracking - usends='.$uRow['sends'].', usendsct='.$uSendsCt);
				@$uOpensCt=!$uRow['opens']?0:count(explode(',',$uRow['opens'])); #error_log('Mail tracking - uopens='.$uRow['opens'].', uopensct='.$uOpensCt);
				@$uUnopenedSends=$uSendsCt-$uOpensCt; #error_log('uUnopenedSends='.$uUnopenedSends);
				if($uUnopenedSends>$openThresh){$autoUnsub=1;} #error_log('Mail tracking - autoUnsub: '.$autoUnsub);
			}
			//12-10-20 MAS - add custom unsubscribe columns if requested
			$subCols=$_SESSION['sitePanels']['_usracts']['autoUnsubCols']?$_SESSION['sitePanels']['_usracts']['autoUnsubCols']:array('newsletter');
			$q="UPDATE `_usracts` SET ".($autoUnsub||$autoSub?"`".implode("`='".($autoSub?1:0)."',`",$subCols)."`='".($autoSub?1:0)."',":"")."`".$uCol."`='".escapeString($uRow[$uCol].($uRow[$uCol]?',':'').intval($mID))."' WHERE `id`='".intval($uID)."' LIMIT 1";
			#error_log('user acct update: '.$q);
			$mRes2=processDB('query',$q);
			//2-16-21 MAS - if BOTH autoUnsub and autoSub are set, then the user is at the unsub threshold but has now opened a newsletter, so RESET the delivery countdown if allowed, including the current open and a corresponding send
			if($autoSub && $autoUnsub && $_SESSION['sitePanels']['_usracts']['allowDeliveryHistoryReset']){
				$mRes3=processDB('query',"UPDATE `_usracts` SET `sends`='1',`opens`='1',`fails`='' WHERE `id`='".intval($uID)."' LIMIT 1");
				#error_log('emtrk - reset fail, send and open history for '.intval($uID));
			}
		}
	}elseif(!@$_SESSION['sitePanels']['_usracts']['noAutoSub']){ //12-10-20 update - add user row if needed - do NOT automatically setup any subscriptions however
		#error_log('Mail tracking - auto add user');
		$uRes=processDB('query',"INSERT INTO `_usracts` (`id`,`eAdd`,`".$uCol."`,`joined`,`confirmed`,`userIP`,`approved`) ".
		"VALUES('0','".escapeString($eRecipEnc)."','".$mID."','".time()."','".time()."','".$_SERVER['REMOTE_ADDR']."','".(accessData('accountApprovalReq')||$autoUnsub?0:1)."')"); 
		$uID=processDB('insertID');
	}
	//add the current user ID to the current newsletter tracking column if it doesnt already exist there
	if($trkCols && $uID>0 && !in_array($uID,$trkCols[$col])){$trkCols[$col][]=$uID;}

}
#$eRecip='chris@insourcemedia.com';
if($mID&&$trk){ #error_log('Mail tracking called - mID='.$mID.', trk='.$trk.',eRecip='.$eRecip);
	$trkCols=array();
	$nlUpdateDB=table_exists('enewsletters')?1:0;
	if($nlUpdateDB){
		//fetch the current newsletter record and setup tracking data arrays for updating
		$mRow=processDB('queryAssoc',("SELECT * FROM `enewsletters` WHERE `id`='".$mID."' LIMIT 1"));
		$ckCols=array('sends','opens','forwards','fails'); 
		foreach($ckCols as $ckName){$trkCols[$ckName]=$mRow[$ckName]?explode(',',$mRow[$ckName]):array();}
	}
	
	//process according to requested tracking task
	switch($trk){ 
		case 'op': #open - single address
			updateMsgTrackTables($mID,'opens',$eRecip,$trkCols);
		break;
		case 'fw': #forward - single address - NOTE: this could eventually include tracking the initial forwarder's email address as well
			updateMsgTrackTables($mID,'forwards',$eRecip,$trkCols);
		break;
		case 'sd':
		case 'fl': #send and/or fail - will use provided address list variables
			$ckEmLists=array('sends'=>$mSent,'fails'=>$mFail);
			foreach($ckEmLists as $ckEmType => $ckEmList){
				$ckEmList=$ckEmList?explode(',',$ckEmList):array();
				foreach($ckEmList as $eRecip){
					updateMsgTrackTables($mID,$ckEmType,$eRecip,$trkCols);
				}
			}
		break;
	}

	//finally, update the current newsletter record with whatever stat updates were performed	
	if($nlUpdateDB){
		$qStr=""; foreach($ckCols as $ckName){$qStr.=($qStr?', ':'')."`".$ckName."`='".escapeString(implode(',',$trkCols[$ckName]))."'";}
		#error_log("UPDATE `enewsletters` SET ".$qStr." WHERE `id`='".$mID."' LIMIT 1");
		$mRes2=processDB('query',"UPDATE `enewsletters` SET ".$qStr." WHERE `id`='".$mID."' LIMIT 1");
	}
}

//now return a graphic image if requested - mainly for message open tracking
if(strpos($_SERVER['REQUEST_URI'],'.gif')!==false){
	header("Location: ".siteHostURL()."/_images/shared/spacer.gif"); exit;
}elseif($retStatus){ //return status if requested - mainly for remote mailing script
	print @$mRes2?1:0;
}
?>