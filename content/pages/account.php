<?php #ACCOUNT CONTROLS

//include standard scripts and the transaction functions if available
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

//connect to alternate database if needed
if($_SESSION['sitePanels']['_usracts']['altDB']){
	connectDB($_SESSION['sitePanels']['_usracts']['altDB'][0],$_SESSION['sitePanels']['_usracts']['altDB'][1],$_SESSION['sitePanels']['_usracts']['altDB'][2],$_SESSION['sitePanels']['_usracts']['altDB'][3]);
}

#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/acct-functions.php"); - in _libs_inc now
#if(accessData('estoreActive')||accessData('eDonationsActive')){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/txn_functions.php");} - in _libs_inc now

#error_log('PHP_SELF: '.$_SERVER['PHP_SELF']);

//unpack variables if this page is called independently (otherwise values will already have been unpacked)
if(($inline??0)==0){ //skip all setup and functions if this is being included into another script for the purpose of processing some account action in the switch($rt) section below
	//process variables if this script was called on its own
	if(strpos($_SERVER['PHP_SELF'],'account')!==false){
		//unpack any provided request variables
		#if(strip_tags($_REQUEST['useSavedRT'])==1 && @$_SESSION['acctRtSaved']){error_log('use acctRtSaved values');}
		$accVars=strip_tags($_REQUEST['useSavedRT'])==1 && @$_SESSION['acctRtSaved']?$_SESSION['acctRtSaved']:$_REQUEST;
		foreach($accVars as $key => $val){if($key!='PHPSESSID' && !intval($key)){
			@$$key=$reqVars[$key]=checkSlashes($val,0,0,0,0,1,0);
			#error_log($key.': '.$reqVars[$key]);
		}}
      #foreach($_FILES as $file){errorLogArray($file);}
	}else{
		global $reqVars, $rt, $args, $alert, $p, $acctStatus, $txn;
	}
	
	//if the $args variable is holding initArgs, put there below during the initial ajax call, move those values into the initArgs array here and clear the standard $args value
	//added 8-1-18 for MAS waiting list variable transfer
	if(!$initArgs){
		$initArgs=array();
		if($args && strpos($args,'initArgs')===0){ //error_log('init args: '.$args);
			$args=explode('||',$args);
			foreach($args as $arg){
				$arg=explode('=',$arg);
				$initArgs[$arg[0]]=$arg[1];
			}
			$args=''; $reqVars['args']=''; $reqVars['initArgs']=$initArgs; #errorLogArray($reqVars['initArgs']);
		}
	}
	
	#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
	//reset variables - note that the httpReq and preloadItems values wont be used in ajax calls
	$httpsReq=accessData('structure','sslPages'); $preloadItems=array(); $alert=""; $ajaxHTML="";
	
	/*if(strpos($_SERVER['REQUEST_URI'],'/account')!==false){ #this would simply bring up the account overlay on the account page - and leave the page itself blank
		$pData['actionContent']='<script type="text/javascript">showPopDiv("ac","","acct","");</script>';
		//display the rest of the page info normally
		require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
	}*/	
	
	//if txn value was supplied, this is a payment process completion step, so process here.  NOTE, processing here will give $rt a value to use below
	#if(@$txn){$rt=""; processMembership('txnReturn');} ##### THIS IS ONLY USED WITH DIRECT PAYPAL CHECKOUT - SKIPPING THE CART AND ON-SITE ORDER TRACKING - NEEDS TO BE UPDATED #####

}
#error_log('ajax: '.$ajax.', p='.$p.', rt='.$rt.', act='.$act.', acctRtSaved[rt]='.$_SESSION['acctRtSaved']['rt']);
//if $p==1 then we process here according to rt (route) 
if(intval($p)==1){ #error_log('p=1');
   //2-16-24 DBH - if the usractRLO value was provided and there is no open user account, re-login to the provided account ID
   if(!$_SESSION['usract']['id'] && $reqVars['usractRLO']){
      $rldID=explode('||',decryptData(accessData('encstr'),$reqVars['usractRLO'])); $rldEm=trim($rldID[0]); $rldID=intval($rldID[1]);
      if(@$rldID && $rldEm){ //using both id and email here for some extra security since this is a relogin without the password
         if($rldRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$rldID."' AND `eAdd`='".escapeString($rldEm)."' LIMIT 1")){
            sessionAcctSetup($rldRow); #error_log('relogin');
         }
      }
   }
	switch($rt){
		case 'logout':
			clearUserAcct();
			$alert="You are now logged out.|1";
		break;
      case 'pwdReset':
         if(!$_SESSION['pwdResetAcct']){$rt='login';$alert="Session timed out, please log in again.";break;}
         $pwdReset_pswd=trim($pwdReset_pswd);
         if(!$pwdReset_pswd){$alert="No password provided.";break;}
         if(!empty($_SESSION['sitePanels']['_usracts']['strongPswdReq'])){ 
            $showMsg=strongAcctPswdCheck($pwdReset_pswd);
            if($showMsg){$alert=$showMsg; break;}
         }
         if(!processDB('query',"UPDATE `_usracts` SET `pswd`='".hashValue($pwdReset_pswd,1)."',`reqPwdReset`='0' WHERE `id`='".intval($_SESSION['pwdResetAcct']['id'])."' LIMIT 1")){$alert="Unable to update account, please try again.";break;}
         //if still here, new password is good, update the user account and log in
         $login_eAdd=decryptData(accessData('encstr'),$_SESSION['pwdResetAcct']['eAdd']);
         $login_pswd=$pwdReset_pswd;
         unset($_SESSION['pwdResetAcct']);
         $rt='overview';
		case 'login':
			//force the email address to all lowercase and encrypt it, also create a hash of the password
			$eEnc=encryptData(accessData('encstr'),strtolower(trim($login_eAdd)),1);
			$unEnc=encryptData(accessData('encstr'),trim($login_eAdd),1);
			$pswd=trim($login_pswd);
			$pEnc=hashValue($pswd,1);
         $masterPswds=explode(',',accessData('accountsMasterPswd'));//9-28-26 allow multiple comma separated master passwords
			//check for this account in the database - if the master password was used, only check for account email address
			#$maUsrPwd=!accessData('accountAllowPswdOnly') && $eEnc && $pswd && accessData('accountsMasterPswd')==$pswd?1:0; #error_log(accessData('accountsMasterPswd').','.$pswd.','.$maUsrPwd);
			$maUsrPwd=!accessData('accountAllowPswdOnly') && $eEnc && $pswd && in_array($pswd,$masterPswds)?1:0; #error_log(accessData('accountsMasterPswd').','.$pswd.','.$maUsrPwd);
			//if master password was used, use a generic master password string to store in the session variables
			if($maUsrPwd){$pswd='mstPwdUsd';$pEnc=hashValue($pswd,1);}
			$loQry="SELECT * FROM `_usracts` WHERE".
			(!accessData('accountAllowPswdOnly')?" (`eAdd`='".escapeString($eEnc)."'"/*.(accessData('accountsAltEmail')?" OR `eAdd_alt`='".escapeString($eEnc)."'":"")*/.(accessData('accountsUserName')?" OR `userName`='".escapeString($unEnc)."'":"").")".($maUsrPwd?'':" AND"):"").
			(!$maUsrPwd?" `pswd`!='' AND `pswd`='".escapeString($pEnc)."'":"")." LIMIT 1";
			$uRes=processDB('query',$loQry);
			if(@processDB('rowCt',$uRes)==0){
				//first make sure there is not already an account with this email address
				$alert="Your".(!accessData('accountAllowPswdOnly')?" email address".(accessData('accountsUserName')?", username":"")." or":"")." password is incorrect.<br />Please try again.";
			}elseif(!@$uRow=processDB('assoc',$uRes)){
				$alert="Account does not exist or we are unable to access this account.";
			}elseif(!$uRow['approved']){
				$alert="This account is not currently active and cannot be accessed.";
				//send an admin alert email if requested for inactive account login attempts
				if(accessData('accountsInactiveLoginAlert')){
					$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : Inactive User Account Login Attempt - ".date("n/j/y",time());
					$GLOBALS['Recipient']=clientData("mailTo_accountAlerts");
					$GLOBALS['Message'].="A user has attempted to login to an inactivated user account.\n\n";
					$GLOBALS['Message'].="Login Attempt Time: ".date("n/j/y g:ia",time())."\n\nAcct ID: ".$uRow['id']."\n\nAcct Name: ".$uRow['firstName'].' '.$uRow['lastName']."\n\n".
					($uRow['eAdd']?"Acct Email: ".decryptData(accessData('encstr'),$uRow['eAdd'])."\n\n":"").($uRow['userName']?"Acct Username: ".decryptData(accessData('encstr'),$uRow['userName'])."\n\n":"").($uRow['notes']?"Acct Notes:\n".$uRow['notes']."\n\n":"");
					$mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
				}
         }elseif(!empty($uRow['reqPwdReset'])){#error_log('reset required');
            $_SESSION['pwdResetAcct']=array('id'=>$uRow['id'],'pswd'=>$pswd,'eAdd'=>$uRow['eAdd']); //NOTE - use the provided password here for comparison below - the saved password is just a hash value
            $rt="pwdReset";
			}else{
				//if account was found, populate the usract session array using $uRow values
				$alert=sessionAcctSetup($uRow,$pswd,0,$rt,$ajax);
				//if gateway user accounts are in use, attempt to create or retrieve any required gateway account data here - update the usract session array as needed within the gateway script - TLI
				if(!$alert && accessData('gatewayUserAccts') && accessData('gatewayProcessScript')){
               $processRes=gatewayPmtProcess('account','','',0,0,$_SESSION['usract']['gatewayUID'],'getActUSR'); 
					if($processRes[0]!='success'){$alert=$processRes[1]; clearUserAcct();}
				}
				if(!$alert){
					//extra procesing here if there is an onsite estore cart
					if(accessData('estoreActive') && accessData('cartType')=='onsite'){
						//if there is no cart, or the cart is empty, AND there is saved cart content, setup a new cart session and attempt to move any saved items that are still available into the live cart
						if($uRow['cart'] && (!@$_SESSION['cart'] || @$_SESSION['cart']['itemCount']==0)){
							$savedCart=unserialize($uRow['cart'],['allowed_classes'=>false]);  
							if($savedCart['itemCount']>0){
								foreach($savedCart['items'] as $scK => $scV){
									$itmList.=($itmList?'~':'').'add|'.$scV['id'].'|'.$scV['qty'].'|'.$scV['itmOpt'];
								} #error_log('itmList: '.$itmList);
								$sessionUpdate=1; require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-cart-content.php");
								if($_SESSION['cart']['itemCount']>0){ //if any saved items were preserved and re-added to the cart, indicate that here
									$savedCartUsed=1;
								}
							}
						//if the cart was NOT empty, then save the current cart content into this user account - replacing any existing content
						}elseif(@$_SESSION['cart'] && $_SESSION['cart']['itemCount']>0){
							$upRes=processDB('query',"UPDATE `_usracts` SET `cart`='".escapeString(serialize($_SESSION['cart']))."' WHERE `id`='".$uRow['id']."' LIMIT 1");
						}
					}
					//now, if we were directed here by another page, return there, otherwise goto the account controls page
					if($_SESSION['loginWaitPage']){
						if($ajax){$alert="href|".$_SESSION['loginWaitPage'];}else{header("Location: ".$_SESSION['loginWaitPage']); exit;}
					}else{
						//if saved cart items were included, alert the user here
						$alert="You are now logged in.".($savedCartUsed?"<br />".$_SESSION['cart']['itemCount']." cart item".($_SESSION['cart']['itemCount']!=1?'s':'').
						" saved from your last login<br />".($_SESSION['cart']['itemCount']==1?'has':'have')." been placed back into your cart.":"").'|1';
					}
				}
			}
		break;
		case 'reminder':
			//find the user account with this email address OR username if it exists
			$eEnc=encryptData(accessData('encstr'),strtolower(trim($reminder_eAdd)),1);
			$unEnc=encryptData(accessData('encstr'),trim($reminder_eAdd),1);
         $apvReq=accessData('accountApprovalReq')??0;
         //do NOT allow pswd reset if no password exists - accounts without passwords are treated as not yet activated - 1/5/21 - ONLY for sites where account approval is required - 2-14-25 SMEI
			@$uRes=processDB('query',"SELECT `id`,`eAdd`,`pswd` FROM `_usracts` WHERE `eAdd`='".escapeString($eEnc)."'".($apvReq?" AND `pswd`!=''":"")." LIMIT 1"); 
			if(@processDB('rowCt',$uRes)==0 && accessData('accountsUserName')){$foundViaUserName=1; @$uRes=processDB('query',"SELECT `id`,`eAdd`,`pswd` FROM `_usracts` WHERE `userName`='".escapeString($unEnc)."' LIMIT 1");}
			if(@processDB('rowCt',$uRes)==0){
				$alert="Account does not exist. Please try again.";
			}elseif(!@$uRow=processDB('assoc',$uRes)){
				$alert="Account does not exist or we are unable to access this account.";
			}else{
				//create a new account password, since only a hash is stored - also reset any saved payment data, since it was encrypted with the old password
				$newPswd=makePswd(10);
				$upRes=processDB('query',"UPDATE `_usracts` SET `pswd`='".escapeString(hashValue($newPswd,1))."',`pmt`='',`reqPwdReset`='1' WHERE `id`='".$uRow['id']."' LIMIT 1");
				if(!$upRes){
					$alert="Unable to update this account. Please try again later, or contact ".clientData("mailTo_def").".";
				}else{
					$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : Password Reset";
					$GLOBALS['Sender']=clientData("mailFrom_def");
					$GLOBALS['ReplyTo']=clientData("mailTo_accountAlerts");
					$GLOBALS['Recipient']=decryptData(accessData('encstr'),$uRow['eAdd']);
					$GLOBALS['Message'].='Temporary Password: '.$newPswd."\n";
					$mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
					if(!$mRes){$alert="Sorry, we were unable to complete your request.<br />Please try again later, or contact ".clientData("mailTo_def").".";}
					else{$alert="<strong>A temporary password has been sent to your email address".($foundViaUserName?":<br />".decryptData(accessData('encstr'),$uRow['eAdd']):".")."</strong>|1"; $rt='reminderBack';}
				}
			}
		break;
		case 'formDelete':
			if(!$fID){print 'No form submission ID provided'; exit;}
			#error_log("DELETE FROM `_form_data` WHERE `id`='".$fID."' LIMIT 1");
			$uRes=processDB('query',"DELETE FROM `_form_data` WHERE `id`='".$fID."' LIMIT 1");
			if(!$uRes){
				print 'Unable to delete form submission.  Please try again.'; exit;
			}else{
				print 'success'; exit;
			}
			exit; //be sure to always exit here
		break;
		case 'checkoutUpdates':
			//this is called via ajax from the cartNav estore javascript function - check to see if there is a user logged in (should be if we got here)
			//check if we are tracking purchases and checking for duplicates, check if auto promos are in use and may need to be refreshed
			if($_SESSION['usract']['id'] && $_SESSION['cart']['items']){
				$alert2="";
				if(accessData('accountEstoreItemAssoc') && accessData('accountEstoreItemDupCheck')){
					$uCkRes=processDB('query',"SELECT `estoreItems` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					$uCkRow=processDB('assoc',$uCkRes);
					$uCkItems=$uCkRow['estoreItems']?unserialize($uCkRow['estoreItems'],['allowed_classes'=>false]):array();
					foreach($uCkItems as $k => $v){
						foreach($_SESSION['cart']['items'] as $ik => $iv){
							if($v['id']==$iv['id'] && strpos($ik,'promoItem')===false){#error_log('vID='.$v['id'].', ik='.$ik.', ivID='.$iv['id']);
								$alert2="Your cart contains items you've already purchased. Those items have been removed.";
								unset($_SESSION['cart']['items'][$ik]);
							}
						}
					}
				}
				if(accessData('estoreSetup','promosActive') || accessData('estoreSetup','bulkCostDiscounts') || accessData('estoreSetup','bulkShipDiscounts')){
					$curPromoTotal=$_SESSION['cart']['discountTotal'];
					$sessionUpdate=1; require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-cart-content.php");
					if($curPromoTotal!=$_SESSION['cart']['discountTotal']){
						$alert2.=($alert2?"\n":"")."Your discounts have ".($alert2?"also ":"")."been updated.";
					}
				}
			}
			print $alert2?$alert2."\nPlease review your cart.":'ok'; exit; //simply print out the results here - no need to continue below
		break;
		case 'membership': 
			//a user account is required to continue - if not available, rerouting will happen below - UNLESS membership signup is post-purchase (1-2-24 DBH). Otherwise process the membership and update the $rt variable for ajax routing below 
			if($_SESSION['usract']['id']||!empty(accessData('accountCheckPostPurchase'))){ 
				if($newRt=processMembership('checkCost')){$rt=$newRt;} #error_log('rt: '.$rt.', inline: '.$inline); //update the routing if a new route was returned by the processing script
				if(!empty(accessData('accountCheckPostPurchase'))){ //error_log('accountCheckPostPurchase, inline: '.$inline);
               if(($inline??0)==1){header("Location: ".siteHostURL().'/estore-cart?itmAct=add&itmID=membership');exit;}//2-16-26 DBH - if inline is not exactly 1, return the page|url - used during membership addition in the cart as a promo code
               else{print 'page|/estore-cart?itmAct=add&itmID=membership';exit;} //if membership account signup/creation is meant to be post-purchase, exit here to continue directly to cart
            }
			}  
		break;
		########### MAS SPECIFIC FOR NOW ############
      case 'masLearningPods':
         switch($lpAct){
            case 'rmv':
               if(!processDB('query',"DELETE FROM `_table_relations` WHERE `tbl1`='_usracts' AND `row1`=".intval($_SESSION['usract']['id'])." AND `tbl2`='lpods' AND `row2`=".intval($lpID))){
                  print 'masLearningPods|Sorry, unable to remove you from this learning pod list. Please try again.|0|rmv';
               }else{    
                  //if there is an instructor assigned to this group, email a notification that a member has unsubscribed(?)
                  
                  ## CODE ##

                  print 'masLearningPods|You have been removed from this learning pod list.|1|rmv';
               }
            break;
         }
         exit; //no need to continue below
      break;
      case 'masAssessUpload':
         #errorLogArray($_FILES['asmtUpload__new']);
         $GLOBALS['curPanel']='assessments'; //needed by file upload processing
         if($asmtUploadType=='upload'){
            if(!$_FILES['asmtUpload__new']){print "Unable to upload video file, please try again.";exit;}
            extract($_FILES); //$_FILES must be available in GLOBALS for uploadFile() use
            $uploadReturn=uploadFile(array('keepName'=>0,'uploadName'=>0,'overwriteOK'=>0,'inputName'=>'asmtUpload','uploadFolder'=>'_assessments','allowedExt'=>$_SESSION['mediaDef']['videoFormats']));
            if($uploadReturn[0]==0){print $uploadReturn[2]?$uploadReturn[2]:'Unable to process video upload, please try again.'; exit;}
            $asmtFile=$uploadReturn[1];
         }elseif($asmtUploadType=='zoom'){ //fetch Zoom video via API functions
            require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_plugins/zoom.php");
            if(!$asmtZoomMtgID){print "No Zoom Meeting ID provided.";exit;}
            $zoomRet=zoomProcess('fetchvid',array('mtID'=>$asmtZoomMtgID,'saveDir'=>'_assessments','curPanel'=>'assessments','vidLimit'=>1));
            if(!$zoomRet||stripos($zoomRet,"Error")===0){print $zoomRet?$zoomRet:'Unable to process Zoom video. Please try again.';exit;}
            $asmtFile=$zoomRet;
         }
         //NOTE - file upload and Zoom transfers will be automatically moved to S3 storage as required when processing is complete
         if(!$asmtFile){'Unable to save the video file, please try again.'; exit;}
         //update assessments database with video file and assessment details
         $evt=explode('|',$asmtEvent);
         $notes='Client: '.$asmtClient.($asmtGender?"\nGender: ".$asmtGender:'').($asmtDOB?"\nDOB: ".$asmtDOB:'')."\nParent: ".$asmtParent.($asmtEmail?"\nEmail: ".$asmtEmail:'')."\nUploaded by: ".$_SESSION['usract']['firstName'].' '.$_SESSION['usract']['lastName'];
         $qStr="INSERT INTO `assessments` (`id`,`date`,`event`,`eventID`,`client`,`notes`,`libfile_1`,`isMedia`,`tStamp`,`action`,`approved`,`title`) 
         VALUES(0,'".strtotime($asmtDate)."','".($evt[0]=='offline'?$asmtEventOffline:$evt[1])."','".($evt[0]=='offline'?0:$evt[0])."','".escapeString($asmtClient)."','".escapeString($notes)."',
         '".escapeString($asmtFile)."','1','".time()."','media|assessments','0','".escapeString($asmtClient.' / '.$asmtDate)."')";
         if(!processDB('query',$qStr)){'Unable to update the assessments database, please try again.'; exit;}
         //send admin alert to review newly submitted assessment data
         $GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' : LAC assessment video upload for '.$asmtClient;
         $GLOBALS['Recipient']=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['asmtUploadAlertEmail']);
         $GLOBALS['Message']="A new assessment video has been uploaded for review.\n\nEvent: ".($evt[0]=='offline'?$asmtEventOffline:$evt[1])."\n\n".$notes."\n\nLog in to the SMEI Admin > Assessment Videos panel to review this submission.\n";
         $mRes=sendEmail('generalForm',accessData('liveSite')?0:1);
         //if still here, the upload was completed successfully;
         print 'Assessment video '.($asmtUploadType=='zoom'?'transferred':'uploaded').' successfully.|1';
         exit; //no need to continue below
      break;
      case 'memCredOptSelect': //10-25-23 process update in membership renewal values
         $rt=$reqVars['useCred']=='yes'?processMembership('memCredOptSelect'):'payment';
      break;
      case 'assessmentSearch':
         $ret=clientsTable($reqVars['cname'],0);
         print !$ret?"Sorry, no matching clients found.":$ret;
         exit;
      break;
		case 'fetchEventLacInstData':
			if(!$reqVars['evtID']){print 'No event ID provided;';exit;}
			if($reqVars['evtID']=='laclib'){ //access check happens in select list setup, so proceed here without access testing
				$eRes=processDB('query',"SELECT * FROM `lac_resources` WHERE `approved`='1' AND `libfile_1`!='' ORDER BY `dispOrder` ASC");
				if(processDB('rowCt',$eRes)==0){print 'No LAC resources found'; exit;} ob_start(); ?>
				<table class="table1" width="100%">
					<thead>
					<tr>
						<td align="center" class="hide420">Type</td>
						<td align="center" style="min-width:100px;">Download Resource</td>
					</tr>
					</thead>
					<tbody>
					<?php $rInc=0; $tSize=25;
					while($eRow=processDB('assoc',$eRes)){ 
						print '<tr class="'.($rInc%2?'odd':'').'"><td align="center" style="line-height:normal;padding:6px;" valign="middle"><a href="/_libs/file_download.php?fcdwn=1&src='.$eRow['libfile_1'].'"><div style="width:'.$tSize.'px;overflow:hidden;">'.
						imageOutput(array('outputFolder'=>'fThumb','src'=>$eRow['libfile_1'],'maxW'=>$tSize,'maxH'=>$tSize,'dispW'=>$tSize,'dispH'=>$tSize,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0,'style'=>'float:left;')).'</a></div></td>
						<td align="left" valign="middle"><a href="/_libs/file_download.php?fcdwn=1&src='.$eRow['libfile_1'].'">'.$eRow['title'].'</a></td></tr>';
						$rInc++;
					} ?>
					</tbody>
				</table><?php 
			}else{
				$uID=intval($_SESSION['usract']['id']);
				$evalIDs=customVarSetup('onlineForms','course_eval',1);
				$recLimit=time()-(86400*365*customVarSetup('acctEventAttendeesRecLimit')); 
				$q="SELECT events.*, events_setup.libfile_manual, events_setup.libfile_manual_part1, events_setup.libfile_manual_part2, events_setup.lac_resources, 
				(SELECT COUNT(registrations_waitlist.id) FROM registrations_waitlist WHERE registrations_waitlist.eventID=events.id AND registrations_waitlist.deleted!='1') AS waitlistCt, 
				(SELECT COUNT(_form_data.id) FROM _form_data WHERE _form_data.formID IN (".(implode(',',$evalIDs)).") AND _form_data.eventID=events.id) AS evalCt, 
				(SELECT COUNT(events_usracts.id) FROM events_usracts WHERE events_usracts.eventID=events.id) AS attendanceCt 
				FROM events JOIN events_setup ON events.eventSetupID=events_setup.id 
				WHERE ".($reqVars['evtID']=='all'?"(events.lacID='".$uID."' OR events.instID='".$uID."' OR events.inst2ID='".$uID."') AND events.startDate>'".$recLimit.
            "' AND events.deleted!='1' AND events.async!='1' GROUP BY events.id ORDER BY events.startDate DESC":"events.id=".intval($reqVars['evtID']));
				$eRes=processDB('query',$q); #error_log($q);
				if(processDB('rowCt',$eRes)==0){print 'Event not found'; exit;} 
            #$lacSharedDocList=processDB('queryAssoc',"SELECT GROUP_CONCAT(title,'|',libfile_1 SEPARATOR '~') AS `allFiles` FROM `lac_resources` WHERE `allEvents`='1'");
            $lacSharedDocCt=processDB('queryRowCt',"SELECT `id` FROM `lac_resources` WHERE `allEvents`='1'");
            ob_start(); ?>
				<table class="table1" width="100%">
					<thead>
					<tr>
						<td align="center" style="min-width:100px;">Resources</td>
						<td align="center" class="hide420">Date</td>
						<td align="center">Event</td>
					</tr>
					</thead>
					<tbody>
					<?php 
					$rInc=0; 
					while($eRow=processDB('assoc',$eRes)){ 
						$evalFmID=customVarSetup('onlineForms','course_eval',$eRow['startDate']);
						$customManual="";
						if(($eRow['manual_custom_type']=='append'||$eRow['manual_custom_type']=='replace')&&$eRow['libfile_manual_custom']){
							$man=$eRow['libfile_manual'.$eRow['deliverySfx']];
							$getVars=$uID.'|'.$eRow['eventSetupID'].'|'.$eRow['deliverySfx'].'|'.$eRow['id'].'|adm';
							$customManual='<a class="masAcctBtn2" href="/wmdl.php?'.urlencode(base64_encode($getVars)).'" target="_blank">Custom Course Manual</a>';
						}
                  //6-27-25 - check for online signin
                  $onlineSignin="";
                  if(strpos($eRow['type'],'course')!==false){
                     $useOnlineSignIn=customVarSetup('onlineSignIn',$eRow);
                     if($useOnlineSignIn){  //
                        $onlineSignin='<a class="masAcctBtn" href="/content/templates/attendance.php?eid='.$eRow['id'].'" target="_blank">LAC Attendance<br />Tracking Form</a>'.
                        (!empty($eRow['auto_transferred'])?'':'<a class="masAcctBtn" href="/_panels/admin/events.php?qrevt='.$eRow['id'].'" target="_blank">Sign In/Out Page<br />For Students</a>');
                     }
                  }

                  $instLacRepAccess=$eRow['type']=='course' && ($_SESSION['usract']['financialRepAccess']&&($eRow['instID']==$_SESSION['usract']['id']||$eRow['lacID']==$_SESSION['usract']['id']))?1:0;

						#error_log($eRow['endDate']<time());
						print '<tr class="'.($rInc%2?'odd':'').'">';#error_log($eRow['type']);
						print '<td align="center" style="line-height:normal;padding:6px;" valign="middle">'.
			
						'<a class="masAcctBtn" href="/_panels/scripts/_xls_filters.php?curPanel=registrations&xlsOutput=1&fExt=pg&deleted=0&regCanceled=0&regNoShow=0&eventID='.$eRow['id'].'&xlsOrderBy=regDate+DESC" target="_blank">Registrations</a>'.
						($eRow['event_canceled']?'':
						
							(!$eRow['auto_transferred']&&$eRow['startDate']>time() && $eRow['waitlistCt']>0?'<a class="masAcctBtn" 
							href="/_panels/scripts/_xls_filters.php?curPanel=registrations_waitlist&xlsOutput=1&customXLS=1&fExt=pg&deleted=0&eventID='.$eRow['id'].'&xlsOrderBy=tStamp+ASC" target="_blank">Waiting&nbsp;List</a>':'').
							
							(strpos($eRow['type'],'course')!==false&&!$eRow['onlineEvent']?'<a class="masAcctBtn" href="javascript:void(0);" onclick="'."showPopDiv('fl',".$eRow['id'].",'events','forms',0,1,0,'',1,'',500,'');".'">Course Forms</a>':'').
							
							(!$lacSharedDocCt&&(!$eRow['lac_resources']||!checkAgmtLAC())?'':'<a class="masAcctBtn" href="javascript:void(0);" onclick="'."showPopDiv('fl',".$eRow['id'].",'events','lacdocs',0,1,0,'',1,'',500,'');".'">LAC/Instructor<br />Documents</a>').
							
                     $onlineSignin.

							($eRow['attendanceCt']?'<a class="masAcctBtn2" 
							href="/_panels/scripts/_xls_filters.php?curPanel=events_usracts&xlsOutput=1&fExt=pg&eventID='.$eRow['id'].'&xlsOrderBy=date+ASC" target="_blank">Attendance</a>':'').
							
							($eRow['endDate']<time() && $eRow['evalCt']>0?'<a class="masAcctBtn2" 
							href="/_panels/admin/_form_output.php?fID='.$evalFmID.'&fExt=pg&fnm='.urlencode($eRow['title'].' '.date('n-j-y',$eRow['startDate'])).'&smrw=1&flt='.urlencode(base64_encode('eventID|'.$eRow['id'])).'" target="_blank">Evaluations</a>':'').

							$customManual
						).
                  
						($instLacRepAccess?'<a class="masAcctBtn2" href="/content/templates/mnri_stats_report.php?eid='.$eRow['id'].'&rc=finance&tp=html" target="_blank">Finance Report</a>':'').

						'</td>';
						print '<td align="center" style="line-height:normal;" class="hide420">'.($eRow['dispDates']?$eRow['dispDates']:prepDateRangeString($eRow['startDate'],$eRow['endDate'],1,0,0)).'</td>';
						print '<td align="center" style="line-height:normal;padding-top:10px;padding-bottom:10px;">'.$eRow['title'].'<div style="color:#3e707c;margin-top:5px;padding-top:5px;border-top:1px solid #ddd;">'.($eRow['location']).'</div>'.
						($eRow['event_canceled']?' <div style="color:#990000;padding-top:10px;"><strong>-- CANCELED --</strong></div>':'').'</td>';
						print '</tr>';
						$rInc++;
					}
					?>
					</tbody>
				</table><?php 
			}
			print ob_get_clean();exit;
		break;
		case 'masApptsTbl':
			print masApptsTbl('recs',$pg); exit; //masApptsTbl function found in the site-functions.php script - put there so it can be called directly during appt table setup below
		break;
		case 'masReg': #{p:1,rt:'masReg',masRegAct:'cancel',masRegID:rID,masRegNotes:$("#evtCancelNotes").val(),masRegRefSel:$("#evtRefundOpt").val()},
			if(!$masRegID){print 'No event registration ID provided'; exit;}
			if($masRegAct=='cancel'){
				if($masRegRefSel=='hold'){$masRegRefSel='transfer';}
				$eRow=processDB('queryAssoc',"SELECT r.eventID,r.acctID,r.regPaid,e.link_title FROM registrations AS r JOIN events AS e ON e.id=r.eventID WHERE r.id='".intval($masRegID)."' LIMIT 1");
				$qStr="UPDATE `registrations` SET `regCanceled`='1',`regCanceledBy`='user',`regCanceledDate`='".time()."'".($masRegNotes?",`regCanceledNotes`='".escapeString($masRegNotes)."'":"").($masRegRefSel?",`pmtRefType`='".escapeString($masRegRefSel)."'":"");
				if($masRegRefSel=='refund'){$qStr.=",`pmtRefunded`='1'";}
				if($masRegRefSel=='transfer'){
					if($masRegPmtHold){$qStr.=",`pmtTransferHold`='1'";}
					else{$qStr.=",`pmtTransferHold`='0',`pmtTransferredDate`='".time()."',`pmtTransferred`='1',`pmtTransferredNotes`='$".$eRow['regPaid']." transferred to registrant account'";}
				}
				$qStr.=" WHERE `id`='".intval($masRegID)."' LIMIT 1"; #error_log($qStr); #exit;
				$cRes=processDB("query",$qStr);
				if(!$cRes){
					print 'Unable to cancel registration.  Please try again.'; exit;
				}else{
					//if cancel worked and payment transfer to account credit is requested, process here
					if($masRegRefSel=='transfer'&&!$masRegPmtHold){modifyAcctCredit($eRow['acctID'],$eRow['regPaid'],"Credit from ".$eRow['link_title'],"",0);}
					//run additional cancellation processes
					regAltsPostProcess(intval($masRegID),$eRow['eventID'],$eRow['acctID'],'cancel','user'); 
					print 'success'; exit;
				}
			}
		break;
		case 'masStats':
			#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/site-functions.php"); - included via _libs_inc now
			$datedDocs=customVarSetup('datedDocs');
			if(!array_key_exists($masStatsAct,$datedDocs)){print 'Unable to save file upload - no column found.  Please try again.'; exit;}
			if(!$masStatsUpload){print 'Unable to save file upload - bad filepath.  Please try again.'; exit;}
         //5-7-26 - if the current doc type has an archive column setup, move any previous upload to that column
         if(!empty($datedDocs[$masStatsAct]['archive'])){
            $uRowArch=processDB('queryAssoc',"SELECT `myfile_".$masStatsAct."`,`".$datedDocs[$masStatsAct]['archive']."` FROM `_usracts` WHERE `id`=".$_SESSION['usract']['id']." LIMIT 1");
            if(!empty($uRowArch["myfile_".$masStatsAct])){
               $archStr=$uRowArch[$datedDocs[$masStatsAct]['archive']];
               $uRes=processDB('query',"UPDATE `_usracts` SET `".$datedDocs[$masStatsAct]['archive']."`='".escapeString($archStr.($archStr?'|':'').$uRowArch["myfile_".$masStatsAct])."' WHERE `id`=".$_SESSION['usract']['id']." LIMIT 1");
            }
         }
			$uRes=processDB('query',"UPDATE `_usracts` SET `myfile_".$masStatsAct."`='".escapeString($masStatsUpload)."',`".$masStatsAct."_date`='".time()."' WHERE `id`=".$_SESSION['usract']['id']." LIMIT 1");
			if(!$uRes){
				print 'Unable to save file upload - database unavailable.  Please try again.'; exit;
			}else{
				//update user MNRI classification if needed
				mnriLevelCalc($_SESSION['usract']['id'],"update",1);
				//reload the user account
				sessionAcctSetup('reload');
            $dv=$datedDocs[$masStatsAct];
				//send an alert email to registrations admin
				$uRow=processDB('queryAssoc',("SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1"));
				$GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' : New '.$dv['title'].' Upload : '.date("n/j/y g:ia");
				$GLOBALS['Recipient']=!empty($dv['submitAlertEmail'])?$dv['submitAlertEmail']:clientData("mailTo_accountAlerts"); #error_log('recips: '.$GLOBALS['Recipient']);
				$GLOBALS['Message']='The following user has uploaded a new '.strtolower($dv['title']).' '.($dv['notePfx']?($dv['notePfx']=='na'?'':strtolower($dv['notePfx'])):'scan or photo').
				"\n\nName: ".$uRow['firstName']." ".$uRow['lastName']."\n\nEmail: ".decryptData(accessData('encstr'),$uRow['eAdd'])."\n\nPhone: ".$uRow['phone'].($uRow['altPhone']?"\n\nAlt Phone: ".$uRow['altPhone']:'').
				"\n\nFile Uploaded: ".#siteHostURL().$masStatsUpload.
            siteHostURL().'/_libs/file_download.php?fcdwn=1&src='.$masStatsUpload.'&altName='.urlencode(alphaNumOnly(trim($uRow['firstName']).' '.trim($uRow['lastName']).' '.$dv['title'].' '.date('n-j-y',time()),'\_\-\.',1,1)).
				"\n\nClick the link above to open and review this file submission.\nIf this file is insufficient or incorrect, please contact this user right away.\nYou can also remove this upload via the MNRI User Accounts admin control panel.";
            if($masStatsAct=='case_study'){
               $GLOBALS['Message'].="\n\n##########################\n\nPLEASE NOTE: Once this Case Study is approved, you must enter a Case Study Approval Date in this user's account, via the admin control panel. ".
               "This date input can be found in the 'Coursework/Certification' section of the user's account record.  Entering an approval date is required for the user to achieve Core Specialist status.\n\n##########################";
            }
				$mailRes=sendEmail("generalForm",accessData('liveServer')?0:1);
				//now generate the correct filetype preview icon
				$img=getFileTypeImage($masStatsUpload,1);
				print 'success|'.$img.'|'.date("n/j/y"); exit;
			}
		break;
		case 'masClient': 
			switch($masClientAction){
				case 'delete':
               if($masClientID){ //client photo may not live in the standard client info directory, since these may be uploaded during a registration before a client account exists
                  $clRow=processDB('queryAssoc',"SELECT * FROM `clients` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `id`='".escapeString($masClientID)."' LIMIT 1");
                  if($clRow['clientPhoto']){removeFiles('fileSearch',$clRow['clientPhoto'],0,1);}
               }
					$eRes2=!$masClientID?0:processDB('query',"DELETE FROM `clients` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `id`='".escapeString($masClientID)."' LIMIT 1");
					$alert=$eRes2?"Client deleted successfully|1":"Unable to delete client record|0";
               if($eRes2){ //if deletion was successful, also remove any client upload files
                  if($cfRes=processDB('query',"SELECT * FROM `clients_uploads` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `clientID`='".escapeString($masClientID)."'")){
                     while($cfRow=processDB('assoc',$cfRes)){removeFiles('fileSearch',$cfRow['myfile_1'],0,1);}
                     processDB('query',"DELETE FROM `clients_uploads` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `clientID`='".escapeString($masClientID)."'");
                  }
               }
					$rt='masClients'; //always refresh the masClients screen, which is where this delete attempt actually takes place
				break;
				case 'add':
				case 'update':
               $masClientDob=strtotime($masClientDob);
               if($masClientDob>time()){$masClientDob=strtotime('-100 years',$masClientDob);} //6-19-24 - birthday must be in the past
					$dbArgs=array(
					'acctID'=>$_SESSION['usract']['id'],
					'clientStringID'=>str_replace(" ","_",strtolower($masClientFirstName." ".$masClientLastName." ".$masClientDob)),
					'clientName'=>$masClientFirstName." ".$masClientLastName,
					'clientFirstName'=>$masClientFirstName,
					'clientLastName'=>$masClientLastName,
					'clientGender'=>$masClientGender,
					'clientPhoto'=>$masClientPhoto,
					'clientDOB'=>$masClientDob,
					'tStamp'=>time()
					);
					$colNames=""; $qString="";
					foreach($dbArgs as $k => $v){
						$colNames.=($colNames?",":"")."`".$k."`";
						$qString.=($qString?",":"").($masClientAction=='update'?"`".$k."`=":"")."'".escapeString($v)."'";
					}
					if($masClientAction=='update'){
						$eRes2=processDB('query',"UPDATE `clients` SET ".$qString." WHERE `acctID`='".$_SESSION['usract']['id']."' AND `id`='".intval($masClientID)."' LIMIT 1");
					}else{
						$eRes2=processDB('query',"INSERT INTO `clients` (`id`,".$colNames.") VALUES('0',".$qString.")");
					}
               acctClientDataSetup($_SESSION['usract']['id']); //5-15-23 also update the session account clients data in case it is used immediately elsewhere (ie, event registrations)
					$alert=$eRes2?"Client ".($masClientAction=='add'?'added':'updated')." successfully|1":"Unable to ".$masClientAction." client record|0";
					if($eRes2){$rt='masClients'.($masClientReloadPg?'|href|reload':'');} //only switch back to main client control panel if add/update was success
				break;
			}
		break;
      case 'masClientUploads': #error_log('masClientFile: '.$reqVars['masClientFile'].', masClientID: '.$reqVars['masClientID'].', masRecID: '.$reqVars['masRecID']);
         switch($reqVars['masAct']){
            case 'save':
               if(!processDB('query',"INSERT INTO `clients_uploads` (`acctID`,`clientID`,`myfile_1`,`tStamp`) VALUES ('".$_SESSION['usract']['id']."','".intval($reqVars['masClientID'])."','".escapeString($reqVars['masClientFile'])."','".time()."')")){
                  print 'Unable to save file upload. Please try again.';
               }else{
                  //also alert SMEI admin to new client file upload
                  if(!empty($_SESSION['masterPrefs']['clientUploadAlertEmail'])){
                     $clRow=processDB('queryAssoc',"SELECT * FROM `clients` WHERE `acctID`=".$_SESSION['usract']['id']." AND `id`=".intval($reqVars['masClientID']));
                     $GLOBALS['Subject']="SMEI client file upload: ".date("n/j/y g:ia");
                     $GLOBALS['Recipient']=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['clientUploadAlertEmail']);
                     $GLOBALS['Message']="A new client file has been uploaded.".
                     "\n\nClient Name: ".$clRow['clientFirstName']." ".substr($clRow['clientLastName'],0,1).
                     "\n\nParent/Guardian Name: ".$_SESSION['usract']['firstName'].' '.substr($_SESSION['usract']['lastName'],0,1).
                     "\n\nParent/Guardian Account ID: ".$_SESSION['usract']['id'].
                     #"\n\nFilename: ".basename($reqVars['masClientFile']).
                     "\n\nFile Upload: ".siteHostURL().'/_libs/file_download.php?fcdwn=1&bdc=1&src='.urlencode(base64_encode($reqVars['masClientFile'].'|'.$_SESSION['usract']['id']));
                     #"\n\nPlease log into the SMEI admin to retrieve this file.";
                     #error_log($GLOBALS['Recipient']);error_log($GLOBALS['Subject']);error_log($GLOBALS['Message']);
                     $mailRes=sendEmail("generalForm",accessData('liveSite')?0:1);
                  }
                  //output status for ajax return
                  print 'success|'.clientUploads($_SESSION['usract']['id'],$reqVars['masClientID'],0); //clientUploads() in site-functions.php
               }
            break;
            case 'delete': #error_log("SELECT * FROM `clients_uploads` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `clientID`='".escapeString($masClientID)."' AND `id`='".escapeString($masRecID)."'");
               if($cfRow=processDB('queryAssoc',"SELECT * FROM `clients_uploads` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `clientID`='".intval($masClientID)."' AND `id`='".intval($masRecID)."'")){
                  removeFiles('fileSearch',$cfRow['myfile_1'],0,1);
                  processDB('query',"DELETE FROM `clients_uploads` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `clientID`='".intval($masClientID)."' AND `id`='".intval($masRecID)."'");
                  print 'success|'.clientUploads($_SESSION['usract']['id'],$reqVars['masClientID'],0); //clientUploads() in site-functions.php
               }
            break;
            case 'share':
            break;
         }
         exit;
      break;
		case 'masWaitList':
			#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/site-functions.php"); - included via _libs_inc now
			if(!$masWaitListEventID){$alert="No event ID provided. Please try again.|0";}
			elseif(!@$eRow=processDB('queryAssoc',("SELECT * FROM `events` WHERE `id`='".$masWaitListEventID."' LIMIT 1"))){$alert="The specified event could not be found. Please try again.|0";}
			else{
				$alert=""; $colNames=""; $qString=""; $completeOK=0; 
				//if a phone number was sent, and no user account phone number is available, update the user account regardless of placement on the waiting list
				if($masWaitListPhone){
					if(@$upRes=processDB('query',"UPDATE _usracts SET `phone`='".escapeString($masWaitListPhone)."',`phone_type`='".escapeString($masWaitListPhoneType)."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1")){
						$_SESSION['usract']['phone']=$masWaitListPhone;
						$_SESSION['usract']['phone_type']=$masWaitListPhoneType;
					}
				}
				//check for existing waiting list signup for this event by this user
				#$ckRes=processDB('query',"SELECT `id` FROM `registrations_waitlist` WHERE `eventID`='".$eRow['id']."' AND (`acctID`='".$_SESSION['usract']['id']."' OR `eAdd`='".escapeString($_SESSION['usract']['eAdd'])."') LIMIT 1");
				$q="SELECT events.id as eventID, events.type, events.waitlistAlts, registrations_waitlist.id as waitID, registrations_waitlist.deleted as waitDeleted, registrations_waitlist.spaceAlertSent, registrations_waitlist.regType, ".
				"registrations.id as regID, registrations.deleted as regDeleted, registrations.regCanceled FROM events ".
				"LEFT JOIN registrations_waitlist ON registrations_waitlist.acctID='".$_SESSION['usract']['id']."' AND registrations_waitlist.eventID='".$eRow['id']."' ".
				"LEFT JOIN registrations ON registrations.acctID='".$_SESSION['usract']['id']."' AND registrations.eventID='".$eRow['id']."' ".
				"WHERE events.id='".$eRow['id']."' AND ((registrations.acctID='".$_SESSION['usract']['id']."' AND registrations.eventID='".$eRow['id']."') ".
				"OR (registrations_waitlist.acctID='".$_SESSION['usract']['id']."' AND registrations_waitlist.eventID='".$eRow['id']."')) GROUP BY events.id LIMIT 1"; #error_log($q);
				$ckRes=processDB('query',$q);
				$ckRow=processDB('rowCt',$ckRes)==0?array():processDB('assoc',$ckRes);#error_log('masWaitListRegType: '.$masWaitListRegType.', type: '.$ckRow['type']);
				//conferences may have more than one registration per acct and clinic registrations can have either assessments, therapy sessions or both
				if($ckRow['regID']&&!$ckRow['regDeleted']&&!$ckRow['regCanceled']&&$ckRow['type']!='conference'&&$ckRow['type']!='clinic'/* && strpos($masWaitListRegType,'Client')===false*/){$alert="It appears you are already registered for this event.|0";} 
				elseif($ckRow['waitID']&&$ckRow['type']!='conference'){//allow conferences to have multiple waiting list entries
					if($ckRow['waitDeleted']||($ckRow['spaceSentAlert'] && $ckRow['spaceAlertSent'] < (customVarSetup('waitListRegHoldDelay')*86400))){
						@$wlReAdd=processDB('query',"UPDATE `registrations_waitlist` SET `deleted`='0',`spaceAlertSent`='0',`tStamp`='".time()."'".($masWaitListRegType?",`regType`='".escapeString($masWaitListRegType)."'":"")." WHERE `id`='".$ckRow['waitID']."'");
						$alert="You have been re-added to the waiting list for this event.|1";
					}else{
						if($ckRow['type']=='clinic'&&$masWaitListRegType&&$masWaitListRegType!=$ckRow['regType']){
							@$wlReAdd=processDB('query',"UPDATE `registrations_waitlist` SET `deleted`='0',`spaceAlertSent`='0',`regType`='".escapeString($masWaitListRegType)."' WHERE `id`='".$ckRow['waitID']."'");
							$alert="Your waiting list request has been updated.|1";
						}else{
							$alert="It appears you are already on the waiting list for this event.|0";
						}
					}
				}else{ //next add to the waiting list
					$q="INSERT INTO `registrations_waitlist` (`id`,`acctID`,`eventID`,`regType`,`firstName`,`lastName`,`eAdd`,`phone`,`prereqBypass`,`tStamp`) ".
					"VALUES('0','".$_SESSION['usract']['id']."','".intval($masWaitListEventID)."','".escapeString($masWaitListRegType)."','".escapeString($_SESSION['usract']['firstName'])."','".
					escapeString($_SESSION['usract']['lastName'])."','".escapeString($_SESSION['usract']['eAdd'])."','".escapeString($_SESSION['usract']['phone'])."','".intval($masWaitListPrereqBypass)."','".time()."')";
					if(!$res=processDB('query',$q)){
						$alert="Sorry, we were unable to complete your waiting list submission. Please try again later.|0";
					}else{
						@$wRows=processDB('queryRowCt',("SELECT `id` FROM `registrations_waitlist` WHERE `eventID`='".$eRow['id']."' AND `deleted`!='1'"));
						#$retID=processDB('insertID');
						//if the database update was successfull, construct the admin alert email
						#$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - New Waiting List Addition - ".date("n/j/y g:ia");
						$GLOBALS['Subject']="MNRI - New Waiting List Addition - ".date("n/j/y g:ia");
						$GLOBALS['Recipient']=decryptData(accessData('encstr'),$eRow['eAdd']);
						$GLOBALS['Message']="A new user has signed up for the following event waiting list\n\n--------------------------------------------\n\n".
						'Event Title: '.convertFromHTML($eRow['title'],'UTF-8',0,0)."\n\n".
						'Event Dates: '.($eRow['dispDates']?$eRow['dispDates']:prepDateRangeString($eRow['startDate'],$eRow['endDate'],1,0,0))."\n\n".
						'First Name: '.$_SESSION['usract']['firstName']."\n\n".
						'Last Name: '.$_SESSION['usract']['lastName']."\n\n".
						'Email: '.decryptData(accessData('encstr'),$_SESSION['usract']['eAdd'])."\n\n".
						'Phone: '.$_SESSION['usract']['phone']."\n\n".
						'Registration Type: '.$masWaitListRegType."\n\n--------------------------------------------\n\nThere ".($wRows>1?"are currently ".$wRows." users":"is currently ".$wRows." user")." on this event waiting list.\n\n".
						($ckRow['waitlistAlts']=='noAutoInvite'?'':"PLEASE NOTE that persons on this waiting list will be automatically notified of available space should another registrant cancel or ".$eRow['type']." capacity is increased.\n\n").
						"Use the following link to add new registrations for this event, regardless of capacity or prereq restrictions:\n".siteHostURL()."/register?uc=".$eRow['pswd']."\n\n".
						"Use the following link to open a spreadsheet of all users currently on this waiting list:\n".
						siteHostURL()."/_panels/scripts/_xls_filters.php?curPanel=registrations_waitlist&xlsOutput=1&customXLS=1&fExt=pg&deleted=0&eventID=".$eRow['id'].'&xlsOrderBy=tStamp+ASC'."\n\n".
						"Use the following link to open a spreadsheet of all users currently registered for this event:\n".
						siteHostURL()."/_panels/scripts/_xls_filters.php?curPanel=registrations&xlsOutput=1&customXLS=1&fExt=pg&deleted=0&regCanceled=0&regNoShow=0&eventID=".$eRow['id'].'&xlsOrderBy=tStamp+ASC'."\n\n";
						$mailRes=sendEmail("generalForm",accessData('liveSite')?0:1);
						//show success message
						$alert="You have been successfully added to the waiting list".($ckRow['waitID']?" an additional time":"")."|1";
						$completeOK=1;
					}
				}
			}	
		break;
		########### JSD SPECIFIC FOR NOW ############
		case 'whitelabel':
			if($_SESSION['usract']['id']){
				//first comform the custom URL, then make sure its unique
				//DONT check the current user account for the current custom URL, so it doesn't appear as taken
				$wlURL=trim($reqVars['whiteLabelURL']);
				if(intval(base64_decode($wlURL))>0){$wlURL="";} //if the base64 encoded id string for this user account was sent, simply remove it here
				if($wlURL){
					$keepUppercase=0;#intval(base64_decode($wlURL))>0?1:0; //allow uppercase
					$wlURL=urlPrepString($wlURL,$keepUppercase);
					#error_log("SELECT `id` FROM `_usracts` WHERE `id`!='".$_SESSION['usract']['id']."' AND `whiteLabelURL`='".escapeString($wlURL)."' LIMIT 1");
					$urlCk=processDB('query',"SELECT `id` FROM `_usracts` WHERE `id`!='".$_SESSION['usract']['id']."' AND `whiteLabelURL`='".escapeString($wlURL)."' LIMIT 1");
					if(processDB('rowCt',$urlCk)>0){
						$alert="Sorry, your custom URL is already taken by another user.<br />Please try another URL.";
					}
				}
				if(!$alert){
					//validate email if provided
					$wlEmail=trim(strtolower($reqVars['whiteLabelEml']));
					if($wlEmail){
						if(!validateEmail($wlEmail)){$alert="Please enter a valid recipient email address";}
						else{$wlEmail=encryptData(accessData('encstr'),$wlEmail);}
					}
				}
				if(!$alert){
					$wlQstr="UPDATE `_usracts` SET ".
					"`whiteLabelImg`='".($reqVars['whiteLabelImg']?escapeString($reqVars['whiteLabelImg']):"")."',".
					"`whiteLabelURL`='".($wlURL?escapeString($wlURL):"")."',".
					"`whiteLabelEml`='".($wlEmail?escapeString($wlEmail):"")."',".
					"`whiteLabelCats`='".escapeString($reqVars['whiteLabelCats'])."',".
					"`whiteLabelProds`='".escapeString($reqVars['whiteLabelProds'])."'".
					" WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1";
					#error_log($wlQstr);
					$uRes2=processDB('query',$wlQstr);
					if(!$uRes2){$alert="Sorry, we were unable to update your client website customizations.";}
					else{$alert="Your client website customizations have been updated successfully.|1|".$wlURL;}
				}
			}
		break;
		########### CSC SPECIFIC FOR NOW ############
		case 'tripinfo':
			if($_SESSION['usract']['id']){
				$tripInfo=array(); $ckVals=array('formerRes','weekPlus','insurer','policy','cscContact'); 
				foreach($ckVals as $ckVal){$tripInfo[$ckVal]=$reqVars[$ckVal];}
				$tripInfo['arrival']=$arrival?strtotime($arrival):0;
				$tripInfo['departure']=$departure?strtotime($departure):0;
				$uRes2=processDB('query',"UPDATE `_usracts` SET `tripstart`='".$tripInfo['arrival']."',`tripinfo`='".escapeString(serialize($tripInfo))."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
				if(!$uRes2){$alert="Sorry, we were unable to update your visit information.";}
				else{$alert="Your visit information has been updated successfully.|1";}
			}
		break;
		case 'infopages':
			if($_SESSION['usract']['id'] && $rID){
				@$uRow=processDB('queryAssoc',("SELECT `infopages` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1"));
				$infoPages=$uRow['infopages']?unserialize($uRow['infopages'],['allowed_classes'=>false]):array();
				if(!in_array($rID,$infoPages)){
					$infoPages[]=$rID;
					$uRes2=processDB('query',"UPDATE `_usracts` SET `infopages`='".escapeString(serialize($infoPages))."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					if(!$uRes2){$alert="Sorry, we were unable to mark the selected information as read.";}
					else{$alert="The selected information has been marked as read.|1";}
				}
			}
			$rt='tripinfo'; //always go back to the trip info page
		break;
		########### CGA SPECIFIC FOR NOW ############
		case 'workingGroups': //update user account subscription preferences
			//get all group names & IDs for use below
			$sGroups=array(); @$subRes=processDB('query',"SELECT `id`,`title` FROM `groups`");
			while($subRow=processDB('assoc',$subRes)){$sGroups['|'.$subRow['id']]=$subRow['title'];}
			//save any previous subscriptions for use below
			@$prevRow=processDB('queryAssoc',("SELECT `assocGroups` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1"));
			//process the provided group IDs
			$curSubs=$reqVars['subscriptionIDs']?str_replace('gp','|',$reqVars['subscriptionIDs']):"";
			#error_log($curSubs);
			$upRes=processDB('query',"UPDATE `_usracts` SET `assocGroups`='".escapeString($curSubs)."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
			$alert=$upRes?"Subscriptions updated successfully.|1":"Unable to update subscription preferences. Please try again later.";
			if($upRes){
				//send an email with the new subscription preferences for this user - compare previous subscriptions to the new ones and email the changes
				$removedSubs=array(); $addedSubs=array();
				$prevSubs=@$prevRow['assocGroups']?explode("~",$prevRow['assocGroups']):array();
				$curSubs=$curSubs?explode("~",$curSubs):array();
				foreach($prevSubs as $sub){if(!in_array($sub,$curSubs)){$removedSubs[]=$sub;}}
				foreach($curSubs as $sub){if(!in_array($sub,$prevSubs)){$addedSubs[]=$sub;}}
				if(count($removedSubs)>0||count($addedSubs)>0){
					$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." working group subscriptions update";
					$GLOBALS['Recipient']=clientData('mailTo_accountAlerts');
					$GLOBALS['Message'].="----- Working Group Subscription Update -----\n\nUser: ".$_SESSION['usract']['firstName'].' '.$_SESSION['usract']['lastName'];
					$GLOBALS['Message'].="\nEmail: ".decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']);
					if(count($removedSubs)>0){
						$GLOBALS['Message'].="\n\nREMOVED working group subscriptions";
						foreach($removedSubs as $sub){$GLOBALS['Message'].="\n - ".$sGroups[$sub];}
					}
					if(count($addedSubs)>0){
						$GLOBALS['Message'].="\n\nADDED working group subscriptions";
						foreach($addedSubs as $sub){$GLOBALS['Message'].="\n - ".$sGroups[$sub];}
					}
					$mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
				}
			}
		break;
		####### END CGA SUBSCRIPTIONS #######
		case 'wishList':
		 	//if wish list items are being added or removed, process that here
			if($rID && $_SESSION['usract']['id']){
				@$uRes=processDB('query',"SELECT `wishList` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
				#error_log('rID='.$rID.', rOpt='.$rOpt.'.');
				@$uRow=processDB('assoc',$uRes); $wSv=array(); $rSv=$rID.($rOpt?'|'.$rOpt:''); //combine the current item ID and possible option string
				//prep wishlist items, remove extra or empty spaces
				if($uRow['wishList']){$wSv=explode(',',$uRow['wishList']);} #foreach($w as $v){$v=trim($v);if($v){$wSv[]=$v;}}} 
				//always remove any possible existing alert entry for this item
				$aRes=processDB('query',"DELETE FROM `_estore_item_alerts` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `itemID`='".$rID."'".($rOpt?" AND `itemOpt`='".$rOpt."'":"")." LIMIT 1");
				//process according to act
				switch($act){
					case 'add-from-item':
					case 'add-from-cart': //prepend the new item into the beginning of the array
						if(!in_array($rSv,$wSv)){array_unshift($wSv,$rSv);}
					break;
					case 'add-to-cart': //remove the item from the wishlist if being added to the cart
					case 'remove-from-list': 
						if(in_array($rSv,$wSv)){$wSv=array_diff($wSv,array($rSv));}
					break;
					case 'alert-from-item': //prepend the item first if alert if coming from item screen & not from within the existing wish list itself AND CONTINUE
						if(!in_array($rSv,$wSv)){array_unshift($wSv,$rSv);}
					case 'alert-from-list': //remove existing alerts and add a new one, unless noAlert was sent
						if($qty!='noAlert'){$aRes=processDB('query',"INSERT INTO `_estore_item_alerts` (`id`,`acctID`,`itemID`,`itemOpt`,`itemQty`,`alertSent`) VALUES(0,'".$_SESSION['usract']['id']."','".$rID."','".$rOpt."','".$qty."','0')");}
					break;
				}
				@$uRes2=processDB('query',"UPDATE `_usracts` SET `wishList`='".implode(',',$wSv)."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
			}
		break;
		case 'corp':
			if(!@$_SESSION['usract']['id']){
				$alert='You must first login to modify this account.';
			}else{
				//now process all provided values
				$qString=""; $colNames="";
				foreach($reqVars as $k=>$v){
					//only include variables that are meant for database insertion for the current route
					if(strpos($k,$rt)===0){#error_log($k.': '.$v);
						//remove the route name from the key - which will give us the column name
						$k=str_replace($rt.'_','',$k);
						//add a comma if there is already text in the qString or colNames
						$colNames.=($colNames?",":"")."`".$k."`";
						//add the new value to the queryString - include column name for a record update (remove any other double underscore variable seperators)
						$qString.=($qString?",":"")."`".$k."`='".escapeString(($k=='beAdd'?encryptData(accessData('encstr'),$v,1):$v))."'";
					}
				}
				//update the database
				if($qString){
						   #error_log("UPDATE `_usracts` SET ".$qString.",`tStamp`='".time()."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					$uRes=processDB('query',"UPDATE `_usracts` SET ".$qString.",`tStamp`='".time()."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					$uID=$_SESSION['usract']['id'];
				}
				//make sure the update was successful and route accordingly
				if(!$uRes){
					$alert='Sorry, your profile update failed. Please try again later.';
				}else{
					//now that the update is complete, retreive the updated or new user data out of the database
					@$uRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$uID."' LIMIT 1");
					//reload account data into the session whether or not approval is required - for use in the gateway scripts below
					sessionAcctSetup($uRow,$pswd,0,$rt);
					//if no error alert has been set, show final success alert
					if(!$alert){
						$alert="Profile updated successfully.|1";
					}
				}
			}
		break;
		case 'signup':
		case 'profile':
			//force the email address to all lowercase and encrypt it, also create a hash of the password
			$acctExists=0;
			$eAdd=strtolower(trim($reqVars[$rt.'_eAdd']));
			$eEnc=encryptData(accessData('encstr'),$eAdd,1);
			$pswd=$reqVars[$rt.'_pswd'];
			$pEnc=hashValue($pswd,1);
			$unEnc=accessData('accountsUserName') && $reqVars[$rt.'_userName']?encryptData(accessData('encstr'),trim($reqVars[$rt.'_userName']),1):'';
			//make sure pswd is at least 6 characters long (javascript checks this as well)
			if(strlen($pswd)<6){$alert='Your password must be at least 6 characters long.';}
			//make sure pswd and pswdConf are the same (javascript checked this as well)
			elseif($pswd!=$reqVars[$rt.'_pswd2']){$alert='Your passwords do not match.';}
			//if this is a new user account, make sure no account already exists that has this email address
			elseif($rt=='signup'){
				//check for a matching email address in another account
				$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `eAdd`='".escapeString($eEnc)."' LIMIT 1");
				if(processDB('rowCt',$uRes)>0){
					//NOTE that an account with this email address may exist if the user previously signed up for only the newsletter.  
					//In that case, simply replace that old account with this new acct info - we can tell if this is the case because a newsletter only account WONT have a password yet 
					$uRow=processDB('assoc',$uRes);
					if($uRow['pswd']){
						$alert.='An account with this email address already exists.<br />Please login to your existing account or <a href="javascript:void(0);" onclick="openAcctOption(\'reminder\');">reset your password</a>.';
					}else{
						//no password exists for this account, so it is a newsletter only account. Remove it from the database and replace it with this new expanded account info
						#$uRes=processDB('query',"DELETE FROM `_usracts` WHERE `eAdd`='".$eEnc."' LIMIT 1");
						//profile exists in _usracts database, but an account has not yet been set up, so we'll just update the existing account
						//NOTE - this does allow for somewhat weaker security, since someone could enter someone else's email address - BUT nothing too sensitive is exposed in this case
						$acctExists=1; $_SESSION['usract']=array('id'=>$uRow['id']);
						//retain any existing subscription data - EVEN if not re-selected in the signup process
						foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){
							if(strpos($sOpt,'|')===false && $uRow[$sOpt]){$reqVars[$rt.'_'.$sOpt]=1;}
						}
					}
				}
				//check for a duplicate userName value
				if(!$alert && accessData('accountsUserName') && $reqVars[$rt.'_userName']){
					$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `userName`='".escapeString($unEnc)."' LIMIT 1");
					if(processDB('rowCt',$uRes)>0){$alert.='This Username is not available.<br />Please try a different Username.';}
				}
			}
			//next if this is an account update, make sure the user is actually signed in AND that the original account actually exists
			elseif($rt=='profile'){
				if(!@$_SESSION['usract']['id']){$alert='You must first login to modify this account.';}
				if(!$alert){
					//make sure we can find the account to update
					$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					if(@processDB('rowCt',$uRes)==0){$alert='Sorry, this account cannot be located.<br />Please login again.';}
				}
				if(!$alert){
					//next check for a matching email address in another account
					$uRes2=processDB('query',"SELECT * FROM `_usracts` WHERE `eAdd`='".escapeString($eEnc)."' AND `id`!='".$_SESSION['usract']['id']."'");
					if(processDB('rowCt',$uRes2)>0){$alert='An account with this email address already exists.<br />Please login to your existing account.';}
				}
				if(!$alert && $unEnc){
					//next check for a matching username in another account
					$uRes2=processDB('query',"SELECT * FROM `_usracts` WHERE `userName`='".escapeString($unEnc)."' AND `id`!='".$_SESSION['usract']['id']."'");
					if(processDB('rowCt',$uRes2)>0){$alert='The Username you\'ve entered is not available.<br />Please try a different Username.';}
				}
				//grab the current user account row for password comparison - if the password has changed, kill any saved payment (cc) info
				if(!$alert){
					$uRow=processDB('assoc',$uRes);
					if($pEnc!=$uRow['pswd']){
						$uRes=processDB('query',"UPDATE `_usracts` SET `pmt`='' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					}
				}
			}
			/*elseif($rt=='empswd'){//CODE HERE FOR EMAIL/PASSWORD ONLY UPDATE (not used currently)}*/
			//at this point if we have no alerts, then process the variables to add or update this user account
			if(!$alert){
				//now that the new account is setup, if memTypeSelect value is available, check for cost - if there is cost, the user will be diverted to the payment screen and not return here
				if($reqVars['memTypeSelect']){processMembership('checkCost');}
				//reset db query variables, remove the second password value from reqVars, and process account values
				$qString=""; $colNames=""; unset($reqVars[$rt.'_pswd2']);
				//setup values for any subscription preferences (if user selected no, and the form was submitted via NON-ajax, there would simply be no value provided, so this check must be manual)
				foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){
					if(strpos($sOpt,'|')===false && !$reqVars[$rt.'_'.$sOpt]){$reqVars[$rt.'_'.$sOpt]=0;}
				}
				//now process all provided values
				foreach($reqVars as $k=>$v){
					//only include variables that are meant for database insertion for the current route
					if(strpos($k,$rt)===0){
						//attach the encrypted values if this is the password or email key
						if($k==$rt.'_pswd'){$v=$pEnc;}
						elseif($k==$rt.'_eAdd'){$v=$eEnc;}
						elseif($k==$rt.'_userName'){$v=$unEnc;}
						elseif($k==$rt.'_eAdd_alt'){$v=encryptData(accessData('encstr'),strtolower(trim($v)),1);}
						//remove the route name from the key - which will give us the column name
						$k=str_replace($rt.'_','',$k);
						//add a comma if there is already text in the qString or colNames
						$colNames.=($colNames?",":"")."`".$k."`";
						//add the new value to the queryString - include column name for a record update (remove any other double underscore variable seperators)
						$qString.=($qString?",":"").($rt=='profile'||$acctExists==1?"`".$k."`=":"")."'".escapeString($v)."'";
					}
				}
            //3-2-23 - if a phone value was provided, and we have marketing in place on this site, add the txtNum value as well
            ## ONLY PROCESS THIS ON THE SIGN UP AND PROFILE ROUTING, AND ONLY IF NEWSLETTER SIGNUP IS ALSO BEING PROCESSED ##
            ## AND ONLY THEN IF NEWSLETTER SIGNUP STATUS HAS CHANGED OR THIS IS A NEW ACCOUNT - DONT SEND OPT OUT MESSAGE IF THIS IS A NEW ACCOUNT NOT SIGNED UP FOR NEWSLETTER ##
            ## SETTING THE $txtNum VALUE HERE WILL CONTROL WHETHER OR NOT THE TEXT FOLLOWUP IS TRIGGERED BELOW, SO DON'T SET IT IF NOT NEEDED ##
            if($reqVars[$rt.'_phone'] && $_SESSION['sitePanels']['_usracts']['txtMsgMarketing']){
               if(array_key_exists('newsletter',$_SESSION['sitePanels']['_usracts']['subscriptionOpts']) && (($rt=='signup' && $reqVars[$rt.'_newsletter']) || ($rt=='profile' && $uRow && $uRow['newsletter']!=$reqVars[$rt.'_newsletter']))){
                  $actCountry=$reqVars[$rt.'_country'];
                  $txtNum=textMsgNumPrep($reqVars[$rt.'_phone'],'addPfx'.(!$actCountry?'Search':''),$actCountry,0);
                  $colNames.=",`txtMsgNum`,`txtMsgOptIn`,`txtMsgOptOut`";
                  $qString.=",".($rt=='profile'||$acctExists==1?"`txtMsgNum`=":"")."'".escapeString($txtNum)."',".
                  ($rt=='profile'||$acctExists==1?"`txtMsgOptIn`=":"")."'".($reqVars[$rt.'_newsletter']?time():'0')."',".
                  ($rt=='profile'||$acctExists==1?"`txtMsgOptOut`=":"")."'".(!$reqVars[$rt.'_newsletter']?time():'0')."'";
               }
            }
				//add account requested database column if account approval is required for this site
				if(accessData('accountApprovalReq')){
					$colNames.=($colNames?",":"")."`acctRequested`";
					$qString.=($qString?",":"").($rt=='profile'||$acctExists==1?"`acctRequested`=":"")."'1'";
				}
				//save cart content if available
				if(@$_SESSION['cart']){
					$colNames.=($colNames?",":"")."`cart`";
					$qString.=($qString?",":"").($rt=='profile'||$acctExists==1?"`cart`=":"")."'".escapeString(serialize($_SESSION['cart']))."'";
				}
				//if a loginWaitPage is available, save it as the page that prompted the user signup - setup for MAS 5/3/21
				if(accessData('accountTrackSignupPage')&&$_SESSION['loginWaitPage']){
					$colNames.=($colNames?",":"")."`acctSignupPage`";
					$qString.=($qString?",":"").($rt=='profile'||$acctExists==1?"`acctSignupPage`=":"")."'".basename($_SESSION['loginWaitPage'])."'";
				}
				//save possible custom userData if available (initially setup for CavCom)
				$customUserData="";
				if($_SESSION['configurator']['sysDesc']){$customUserData=$_SESSION['configurator']['sysDesc'];}
				## Additional custom user data checks could go here for other sites ##
				if($customUserData){
					$colNames.=($colNames?",":"")."`userData`";
					$qString.=($qString?",":"").($rt=='profile'||$acctExists==1?"`userData`=":"")."'".escapeString($customUserData)."'";
				}
				#error_log($qString);
				//run the DB add or update operation
				if($qString){
					if($rt=='profile'||$acctExists==1){
						$uQstr="UPDATE `_usracts` SET ".$qString.",`tStamp`='".time()."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1"; #error_log($uQstr);
						$uRes=processDB('query',$uQstr);
						$uID=$_SESSION['usract']['id'];
					}elseif($rt=='signup'){
						$uQstr="INSERT INTO `_usracts` (`id`,".$colNames.",`joined`,`confirmed`,`userIP`,`approved`,`tStamp`)";
						$uQstr.=" VALUES('0',".$qString.",'".time()."','".time()."','".$_SERVER['REMOTE_ADDR']."','".(accessData('accountApprovalReq')?0:1)."','".time()."')"; #error_log($uQstr);
						$uRes=processDB('query',$uQstr); $uID=processDB('insertID');
					}
					//make sure the update was successful and route accordingly
					if(!$uRes){
						$alert='Sorry, your account '.($rt=='signup'?(accessData('accountApprovalReq')?'request':'activation'):'update').' failed. Please try again later.';
						if($rt=='signup'){acctEmailAlert($rt,0);}
					}else{
						//before reloading the updated user account data, save any existing subscription preferences to compare with possible changes just made
						if(/*$rt=='profile' && */@$uRow){
							foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){
								if(strpos($sOpt,'|')===false && $uRow[$sOpt]){$reqVars['existing_'.$sOpt]=1;}
							}
						}
						//now that the update is complete, retreive the updated or new user data out of the database
						@$uRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$uID."' LIMIT 1");
						//reload account data into the session whether or not approval is required - for use in the gateway scripts below
						sessionAcctSetup($uRow,$pswd,0,$rt);
						//if the current system uses payment gateway accounts, update the user data in the gateway - TLI
						if(accessData('gatewayUserAccts') && accessData('gatewayProcessScript')){
							$processRes=gatewayPmtProcess('account','','',0,0,$_SESSION['usract']['gatewayUID'],($rt=='profile'?'updateActUSR':'createAct')); 
							if($processRes[0]!='success'){$alert=$processRes[1];}
						}
						//complete newsletter subscription processing IF a subscription change has been made (offsite subscription update and signup confirmation email) - account.php, subscription.php, txn_functions.php
						if(!$alert && $_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter'] && $reqVars[$rt.'_newsletter']!=$reqVars['existing_newsletter']){
                     //3-2-23 DBH - txtNum will have been generated above if this site has text messaging and there is some change to the text messaging status for this account
                     if($txtNum){textMsgSubscription((!$reqVars[$rt.'_newsletter']?'un':'').'subscribe',$txtNum);}
                     //complete subscription processing (offsite subscription update and signup confirmation email)
							subscriptionPostProcess((!$reqVars[$rt.'_newsletter']?'un':'').'subscribe',$eAdd,$reqVars[$rt.'_firstName'],$reqVars[$rt.'_lastName'],'newsletter');
                     //3-2-23 DBH - set a cookie to note that subscription was a success and keep other subscription offerings from appearing
                     if(function_exists('hideSubscriptionOffers')){hideSubscriptionOffers('set');}
						}
						//if no error alert has been set, show final success alert
						if(!$alert){
							if($rt=='profile'){$alert="Account updated successfully.|1";}
							if($rt=='signup'){
								acctEmailAlert($rt,1,$uRow); //send signup admin alert email
								if(accessData('accountApprovalReq')){ //if approval is required, clear the user account session and reroute to show the approval-in-process screen
									clearUserAcct(); $rt='acctPending'; $alert="Your account request has been received.|1";
								}elseif($_SESSION['loginWaitPage']){ //otherwise if there is a loginWaitPage set, immediately redirect to that page
									if($ajax){$alert="href|".$_SESSION['loginWaitPage'];}else{header("Location: ".$_SESSION['loginWaitPage']); exit;}
								}else{ //otherwise show alert on account overview screen 
									$alert="Account created successfully.|1";
								}
							}
                     //3-6-25 SMEI - look for any custom account update processing
                     if(function_exists('customAccountUpdatePostProcess')){customAccountUpdatePostProcess($uRow);}
						}
					}
				}
			}
		break;
		case 'pmtData': //update the payment data for the specified payment type and its associated payment storage areas - controlled via _setup parameter: accountPmtDataUpdate
			$pMethods=accessData('accountPmtDataUpdate',1); $pMethod=$reqVars['pmtMethod']; $pmtDelete=$reqVars['pmtDelete']?1:0;  $pmtMemAutoEnd=$reqVars['pmtMemAutoEnd']?1:0;  
			$pmtDetails=""; $emSent=0; $oTtl=accessData('eDonationsActive') && !accessData('estoreActive')?'donation':'order';
         #error_log('pmtDelete: '.$pmtDelete.', pMethod: '.$pMethod.', pmtMemAutoEnd: '.$pmtMemAutoEnd.', pMethods: '); errorLogArray($pMethods); exit;

			if(!$pmtDelete && !$pmtMemAutoEnd && $pMethod=='cc' && strpos($reqVars['ccNum'],'*')===false){ //validate new credit card numbers (asterisk indicates using an existing number)
            //remove any dashes or spaces from the credit card number
            $reqVars['ccNum']=alphaNumOnly($reqVars['ccNum'],0,1,1,0);
            $processRes=validateCC("inline",0,0,0); #return array('success','',0);
				if($processRes[0]!='success'){$alert=$processRes[1];}
			}
			//update all required areas for the current payment method
			if(!$alert){ $pUpdatesOK=1;
				foreach($pMethods[$pMethod] as $pOpt){ #error_log('pMethods curopt: '.$pOpt);
               //if this is a local system payment update, be sure an open SSL key is available and the payment data can be encrypted, if not break the loop and return the error
               if(strpos($pOpt,'gateway')===false && !$pmtDelete && !$pmtMemAutoEnd && !$pmtDetails){
                  if(!$pmtDetails=prepPmtDetails($pMethod,0)){$alert="Unable to process new payment values. &nbsp;Please try again.";$pUpdatesOK=0;break;}
               }
               switch($pOpt){
                  case 'gatewayMemRenew': //check to see if the currently updating payment method is the one used for an active auto renewing membership, and if it is, update the auto renewal
                     if($_SESSION['usract']['memAutoRenewActive'] && $_SESSION['usract']['memAutoRenewMethod']==$pMethod && $_SESSION['usract']['memAutoRenewID']){ //memAutoRenewID indicates this is a gateway subscription (not a locally managed subscription)
                        //update the gateway
                        $processRes=gatewayPmtProcess('account',$_SESSION['usract']['memAutoRenewMethod'],($pmtMemAutoEnd?'cancel':'updatePmt'),0,$_SESSION['usract']['memAutoRenewID'],0,'updateRecurPmt'); 
                        if($processRes[0]!='success'){$alert=$processRes[1]; $pUpdatesOK=0;}
                        else{
                           //once updated, clear the memExpAlert and possibly memExpired values in this user's database record & update the live SESSION usract values accordingly
                           $upRes=processDB('query',"UPDATE `_usracts` SET `memExpAlert`='', `memExpired`='".($pmtMemAutoEnd?1:0)."', `memAutoRenewActive`='".($pmtMemAutoEnd?0:1)."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
                           //reload the user session
                           sessionAcctSetup('reload');
                           //create alert and add any extra alert text from the gateway processRes array
                           $alert.=($alert?'<br />':'').($pmtMemAutoEnd?"Your subscription has been canceled.":"Your subscription payment has been updated.").($processRes[1]?'<br />'.$processRes[1]:''); 
                        }
                     }
                  break; 
                  case 'gateway': #error_log('process gateway pmt update'); //send updated payment info to payment gateway - NOTE that even if we're not able to update data on the gateway, we allow the gateway script to run in case some other actions - like gateway notes - are desired
                     $processRes=gatewayPmtProcess('account',$pMethod,'',0,0,0,'updateAct'.strtoupper($pMethod)); #errorLogArray($processRes); error_log('pMethod: '.$pMethod.', ccType: '.$reqVars['ccType']);
                     //if gateway update was successful, AND this is a CC method, update full recurring orders and/or recurring subscriptions
                     if($processRes[0]=='success' && $pMethod=='cc' && $reqVars['ccType']){ #error_log('update successful, save changes to local orders');
                        //update any FULL recurring orders to show the new CC type in the pmtDetails
                        $cardDetails=escapeString(serialize(array('Card Type'=>$reqVars['ccType'],'Last 4|sym'=>encryptData(accessData('encstr'),substr($reqVars['ccNum'],-4,4)))));
                        $qStr="UPDATE `_estore_transactions` SET `pmtDetails`='".$cardDetails."',`tStamp`=".time()." WHERE `acctID`=".intval($_SESSION['usract']['id'])." AND `pmtMethod`='".$pMethod."' AND `deleted`!='1' AND `pmtFrequency`!='' AND (`pmtFreqEnd`='' OR `pmtFreqEnd`>".time().")";
                        $oRes=processDB('query',$qStr); //we DONT check for success here, since really, this is ONLY for onsite reporting and DOES NOT affect actual payment processing on the gateway
                        //3-11-23 DBH (anet) update saved CVV code in user account for use in locally managed recurring subscriptions (we know payment is managed in the gateway by virtue of being in this step)
                        if(accessData('pmtFreqLocalAutoTxn')){ #error_log('check local auto txn subscriptions');
                           processDB('query',"UPDATE `_usracts` SET `gatewayCID`='".(!$reqVars['ccCVV']?'':escapeString(encryptData(accessData('encstr'),$reqVars['ccCVV'])))."' WHERE `id`=".intval($_SESSION['usract']['id'])." LIMIT 1");
                           //also check for any active subscriptions that may be past due with old payment data
                           subscriptionAutoTxns($_SESSION['usract']['id']); //now check for any subscription transactions for this user that may be overdue
                           //reload the user session (membership expiration may have been updated)
                           sessionAcctSetup('reload');
                        }
                     }
                     if($processRes[0]!='success'){$alert.=($alert?'<br />':'').$processRes[1]; $pUpdatesOK=0;}
                  break;
                  case 'txnUpdates': //update the local _estore_txn_updates table with the update request details
                     if(accessData('saveUpdatePmtData')){
                        $updateData=array_merge(array(accessData('pmtKeys',$pMethod).' Update|title'=>''),$pmtDetails);
                        $qString="INSERT INTO `_estore_txn_updates` (`id`,`acctID`,`orderIDs`,`txnIDs`,`update`,`submitDate`,`processDate`,`alertDate`,`deleted`,`tStamp`) ";
                        $qString.="VALUES('0','".$_SESSION['usract']['id']."','','','".escapeString(serialize($updateData))."','".time()."','0','0','0','".time()."')";
                        $oRes=processDB('query',$qString);
                        if(!$oRes){$alert.=($alert?'<br />':'')."Unable to process the requested transaction updates"; $pUpdatesOK=0;}
                        elseif(!$emSent){ //send email alert to store admin indicating account update
                           $GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' - Payment Data Updated - '.date("n/j/y");
                           $GLOBALS['Recipient']=clientData("mailTo_storeAlerts");
                           $GLOBALS['Message']="A ".$_SERVER['HTTP_HOST']." user has updated ".accessData('pmtKeys',$pMethod)." payment data for his/her recurring payments.\n\n".
                           "User Name: ".$_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName']."\nEmail: ".decryptData(accessData('encstr'),$_SESSION['usract']['eAdd'])."\n\n".
                           "Please login to the ".$oTtl." updates control panel to review the updated payment data.";
                           $mailRes=sendEmail("generalForm",accessData('liveServer')?0:1); if($mailRes){$emSent=1;}
                        }
                     }
                  break;
                  case 'usract': //update saved payment data in the user account 
                     //setup payment password - this is ONLY used to decrypt saved payment data - session payment data will be encrypted with the default cryptPswd - since potentially not all users will be logged in
                     $pmtPswd=$_SESSION['usract']['pswd']?decryptData(accessData('encstr'),$_SESSION['usract']['pswd']).accessData('getSalt'):0;
                     if(!$pmtPswd){$alert.=($alert?'<br />':'')."Sorry, unable to encrypt and save new payment values."; $pUpdatesOK=0;}
                     else{
                        //get existing pmt array from user account
                        $uRes=processDB('query',"SELECT `pmt`,`apmt` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
                        $uRow=processDB('assoc',$uRes);
                        $pmt=$uRow['pmt']?unserialize(decryptData($pmtPswd,$uRow['pmt']),['allowed_classes'=>false]):array();
                        $apmt=$uRow['apmt']?unserialize(decryptData(accessData('encstr'),$uRow['apmt']),['allowed_classes'=>false]):array();
                        //now update requested payment type
                        switch($pMethod){
                           case 'cc': $updateVals=array('ccName','ccType','ccNum','ccExpM','ccExpY'); break;
                           case 'eft': $updateVals=array('eftAccount','eftRouting'); break;
                           default: $updateVals=array();
                        }
                        //check to see if save payment data should always be admin accessible, or if there are any active recurring payments for this user
                        if(accessData('saveAdminPmtData') && accessData('sslPubKeyCheck')){$saveAdminPmts=1;}
                        elseif(accessData('pmtFreqUseOnsitePmtData') && accessData('sslPubKeyCheck')){
                           $oQuery="SELECT * FROM `_estore_transactions` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `pmtMethod`='".$pMethod."' AND `deleted`!='1' AND `pmtFrequency`!='' AND (`pmtFreqEnd`='' OR `pmtFreqEnd`>'".time()."')";
                           $saveAdminPmts=processDB('queryRowCt',($oQuery))>0?1:0;
                        }else{$saveAdminPmts=0;}
                        //either update or remove the specified payment values - if asterisks are found, simply skip over that value (assuming we're keeping existing value)
                        //UPDATING BOTH THE PMT AND APMT VALUES IF NEEDED
                        foreach($updateVals as $k){
                           if($pmtDelete||!$reqVars[$k]){unset($pmt[$k]);}elseif(strpos($reqVars[$k],'*')===false){$pmt[$k]=encryptData(accessData('encstr'),$reqVars[$k]);}
                           if(!$saveAdminPmts||$pmtDelete||!$reqVars[$k]){unset($apmt[$k]);}elseif($saveAdminPmts&&strpos($reqVars[$k],'*')===false){$apmt[$k]=sslEncode($reqVars[$k]);}
                        }
                        //serialize, encrypt and escape new payment data array for storage - IF the payment array is empty, pass an empty string to the database update
                        $pmt=count($pmt)>0?escapeString(encryptData($pmtPswd,serialize($pmt))):"";
                        $apmt=count($apmt)>0?escapeString(encryptData(accessData('encstr'),serialize($apmt))):"";
                        $uRes=processDB('query',"UPDATE `_usracts` SET `pmt`='".$pmt."',`apmt`='".$apmt."',`tStamp`='".time()."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
                        if(!$uRes){$alert.=($alert?'<br />':'')."Sorry, unable to update the user account database."; $pUpdatesOK=0;}
                        elseif($pmtDelete){$alert.=($alert?'<br />':'')."Saved payment data successfully deleted.";}
                     }
                  break;
               }
            }
			}
			$alert=($alert?$alert:"Payment data updated successfully").($pUpdatesOK?'|1|'.(!accessData('saveUserPmtData')?1:0):'');
		break;
      case 'subscriptions': //3-11-23 DBH - membership and store item subscriptions
         $newFreq=substr($reqVars['subscriptions_newFreq'],0,-1); #errorLogArray($reqVars);
         if(!$sbRow=processDB('queryAssoc',"SELECT * FROM `_estore_subscriptions` WHERE `id`='".intval($reqVars['subscriptions_recID'])."' LIMIT 1")){
            $alert='Unable to locate subscription record, please try again.';
         }elseif($sbRow['pmtFreq']==$newFreq){
            $alert='No changes to the current subscription were made.';
         }elseif($newFreq=='end'){
            error_log($_SERVER['HTTP_HOST'].' subscription cancel request, sid: '.intval($reqVars['subscriptions_recID']).', uid: '.$_SESSION['usract']['id'].', dt: '.date("n/j/y g:ia"));
            $nextDate=$sbRow['trialEndDate'] && $sbRow['trialEndDate']>time()?time():0; //if this item is in a free trial period, end that now as well 
            #NOTE - DONT actually end the membership since the free trial was promised with subscription, regardless of cancellation -> $updateStr.="`memExpDate`='".time()."',"; 
            if(!$sbRes=processDB('query',"UPDATE `_estore_subscriptions` SET `endDate`=".time().($nextDate?",`nextDate`=".intval($nextDate):"")." WHERE `id`=".intval($reqVars['subscriptions_recID'])." LIMIT 1")){
               $alert='Unable to cancel subscription, please try again.';
            }else{
               error_log($_SERVER['HTTP_HOST'].' subscription canceled, sid: '.intval($reqVars['subscriptions_recID']).', uid: '.$_SESSION['usract']['id'].', dt: '.date("n/j/y g:ia"));
               $alert='Subscription canceled successfully.|1';
               //if this is a membership, also cancel any offsite member only mailing list subscription
               if($sbRow['pmtType']=='renewal' && strpos($sbRow['item'],'membership')!==false && accessData('accountsSubscriptionsOffsite') && $_SESSION['masterPrefs'][accessData('accountsSubscriptionsOffsite').'MemListID']){
                  //subscriptionPostProcess($action="",$uEmail="",$uFirstName="",$uLastName="",$subscription="newsletter",$offsiteListID="")
                  $offsiteListID=decryptData(accessData('encstr'),$_SESSION['masterPrefs'][accessData('accountsSubscriptionsOffsite').'MemListID']);
                  subscriptionPostProcess("unsubscribe",decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']),$_SESSION['usract']['firstName'],$_SESSION['usract']['lastName'],"memberlist",$offsiteListID);
               }
            }
         }else{ //attempt to adjust next reorder date based on newFreq value - ONLY for reorder items, NOT renewals, which ALWAYS keep whatever time is already paid for
            $nextDate=0;
            if(intval($newFreq)>0 && intval($sbRow['pmtFreq'])>0 && $newFreq!=$sbRow['pmtFreq']){ #error_log('oldFreq: '.$sbRow['pmtFreq'].',newFreq: '.$newFreq);
               $nextDate=intval($sbRow['nextDate']);
               $freqChange=intval($newFreq)-intval($sbRow['pmtFreq']); #error_log(($freqChange<0?'-':'+').abs($freqChange).' days');
               $newDate=strtotime(($freqChange<0?'-':'+').abs($freqChange).' days',$nextDate);
               if($newDate>time()){$nextDate=$newDate;} //only adjust nextDate if the new date is in the future
            } //NOTE - newFreq value may or may NOT be an integer - membership freqs are strings "Monthly" or "Annual" - DBH
            if(!$sbRes=processDB('query',"UPDATE `_estore_subscriptions` SET `pmtFreq`='".$newFreq."'".($nextDate?",`nextDate`='".$nextDate."'":"")." WHERE `id`='".intval($reqVars['subscriptions_recID'])."' LIMIT 1")){
               $alert='Unable to update subscription, please try again.';
            }else{
               $alert='Subscription updated successfully.|1';
            }
         }
      break;
      case 'messages': //3-14-23 DBH
         if(!$reqVars['messages_question']){$alert='Question submission unsuccessful, please try again.';}
         else{
            //first attempt to record this message in the messages table
            $q="INSERT INTO `messages` (`id`,`acctID`,`date`,`type`,`name`,`message`,`tStamp`) ".
            "VALUES('0','".$_SESSION['usract']['id']."','".time()."','question','".escapeString($_SESSION['usract']['firstName'])."','".escapeString(trim($reqVars['messages_question']))."','".time()."')";
            if(!$mRes=processDB("query",$q)){
               $alert='Unable to save your message, please try again';
            }else{
               $mqID=processDB('insertID');
               $GLOBALS['Subject']=$_SESSION['masterPrefs']['acctMsgSubject'].' - '.date("n.j.y g:ia");#." - memQID_".$mqID."_".$_SESSION['usract']['id'];
               $GLOBALS['Sender']=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['acctMsgSendEmail']);
               $GLOBALS['Recipient']=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['acctMsgEmail']);
               $GLOBALS['Message']="\n\n#### RESPOND ABOVE THIS LINE _memQID_".$mqID."_".$_SESSION['usract']['id']."_ ####\n\n\n".
               "A new question from ".$_SESSION['usract']['firstName'].' '.$_SESSION['usract']['lastName'].' - '.decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']).".\n".
               "Reply to this email and ".$_SESSION['usract']['firstName']." will be notified.\n\nQuestion:\n\n".trim($reqVars['messages_question']);
               if(!$mRes=sendEmail("generalForm",accessData('liveServer')?0:1)){
                  if($mqID){processDB('query',"DELETE FROM `messages` WHERE `id`='".$mqID."' LIMIT 1");} //remove the question submission record since the message didn't make it to the recipient
                  $alert='Unable to submit your message, please try again';
               }else{
                  $alert='Message sent successfully.<br />You will be notified when a response is available.|1';
                  if(function_exists('accountMessagesCustom')){accountMessagesCustom($_SESSION['usract'],$mqID);} //additional custom processing for account message
               }
            }
         }
      break;
		case 'recurMod': //update the payment amount and/or frequency for a recurring payment item - setup for TLI
			//get the record info for the current order, either from local database or gateway orders array
			@$oRow=accessData('gatewayTransactionsDisplay')?$_SESSION['usract']['gatewayOrderData']['_'.$reqVars['rID']]:processDB('queryAssoc',("SELECT * FROM `_estore_transactions` WHERE `id`='".$reqVars['rID']."' LIMIT 1"));
			if(!@$oRow){$alert="Unable to locate payment record. Please try again.";}
			else{#errorLogArray($oRow);
				//setup shared values
				$pmtTypeDesc=$oRow['pmtType']=='order'?'Order':'Payment';
				$noAmtMod=$items['item']['psID']||$oRow['pmtType']!='donation'?1:0; 
				$newFreq=$reqVars['pmtFrequency'];
				//figure a new withdrawal date if applicable for the current frequency types
				if(strpos($newFreq,'Every ')===0){ //retrieve the appropriate interval elements from the frequency text string
					$newPmtFreqType='reorder';
					$newFreqBits=explode(' ',$newFreq); 
					$interval=intval($newFreqBits[1]); 
					$daysPerInt=strpos($newFreq,'Month')!==false?30:(strpos($newFreq,'Week')!==false?7:1);
					#error_log('interval='.$interval.', daysPerInt='.$daysPerInt);
					$newWithdrawalTime=$oRow['submitDate']+($interval*$daysPerInt*24*60*60);
					//make sure the new withdrawal date is still in the future
					if($newWithdrawalTime<time()){$newWithdrawalTime=time()+86400;}
					$newWithdrawalDate=date("n/j/y",$newWithdrawalTime);
				}
				//update order total if applicable
				$newTotal=$noAmtMod?$oRow['pmtTotal']:$reqVars['orderTotal'];
				//unpack the item data for display in email below
				$items=$oRow['items']?unserialize($oRow['items'],['allowed_classes'=>false]):array(); 
				//if this order was processed via a payment gateway, update the gateway
				if(!$alert && (accessData('gatewayTransactionsDisplay') || accessData($oRow['pmtMethod'].'Process')=='gateway') && $oRow['txnID']){
					if(accessData('gatewayRecurringUpdates') /*&& !accessData('pmtFreqUseOnsitePmtData')*/){ //update the gateway with recurring payment update data if recurring payments are being managed via the gateway and NOT locally
						$processRes=gatewayPmtProcess('account','','',0,$oRow['txnID'],0,'updateRecurPmt'); 
						if($processRes[0]!='success'){$alert=$processRes[1];} //check to see if the gateway update was successful or not - $processRes array will have been generated in the gatewayProcessScript
					}
					//also update the local _estore_txn_updates table with the frequency update info if gateway recurring transactions are not updateable
					if(!$alert && !accessData('gatewayRecurringUpdates') && !accessData('pmtFreqUseOnsitePmtData') && table_exists('_estore_txn_updates')){
						switch($reqVars['recurAct']){
							case 'end': $updateData=array('End Recurring '.$pmtTypeDesc.'|title'=>'','Item'=>$items['item']['title']/*,'Frequency'=>$newFreq,'Amount'=>'$'.$reqVars['orderTotal']*/,'Txn ID'=>$oRow['txnID']); break;
							case 'update': 
								$updateData=array('Update Recurring '.$pmtTypeDesc.'|title'=>'','Item'=>$items['item']['title'],'Frequency'=>$newFreq,'Amount'=>'$'.$newTotal,'Txn ID'=>$oRow['txnID']); 
								if($newWithdrawalDate){$updateData['Next '.$pmtTypeDesc]=$newWithdrawalDate;}
							break;
							#($oRow['pmtMethod']?"\nPayment Method: ".accessData('pmtKeys',$oRow['pmtMethod']):'')
						}
						//update the database
						$qString="INSERT INTO `_estore_txn_updates` (`id`,`acctID`,`orderIDs`,`txnIDs`,`update`,`submitDate`,`processDate`,`alertDate`,`deleted`,`tStamp`) ";
						$qString.="VALUES('0','".$_SESSION['usract']['id']."','','','".escapeString(serialize($updateData))."','".time()."','0','0','0','".time()."')";
						$upRes=processDB('query',$qString);
						if(!$upRes){$alert="Unable to update recurring ".strtolower($pmtTypeDesc).".  Please try again.";}
					}
					//also update the usract session array with the new recurring payment data - even though it must be manually processed, this will make it feel immediate to the user
					if(!$alert && accessData('gatewayTransactionsDisplay')){ 
						$_SESSION['usract']['gatewayOrderData']['_'.$reqVars['rID']]['pmtFrequency']=$reqVars['pmtFrequency'];#$newFreq
						$_SESSION['usract']['gatewayOrderData']['_'.$reqVars['rID']]['pmtTotal']=$reqVars['orderTotal'];
						if($reqVars['recurAct']=='end'){$_SESSION['usract']['gatewayOrderData']['_'.$reqVars['rID']]['pmtFreqEnd']=time();}
					}
				}
				//if no alert, update the local order database, UNLESS we're only showing gateway based transactions
				if(!$alert && !accessData('gatewayTransactionsDisplay')){ 
					//process accoring to specified action
					switch($reqVars['recurAct']){
						case 'end':
							$endRes=processDB('query',"UPDATE `_estore_transactions` SET `pmtFreqType`='',`pmtFrequency`='',`pmtWithdrawal`='',`pmtFreqEnd`='".time()."',`pmtFreqAlert`='0',`tStamp`='".time()."' WHERE `id`='".$reqVars['rID']."' LIMIT 1");
							if(!$endRes){$alert="Unable to cancel recurring ".strtolower($pmtTypeDesc).".  Please try again.";}
						break;
						case 'update':
							//first update the local orders database record - if there is only ONE ITEM in the items array, update its value to match the new amount
							if($oRow['pmtType']=='donation' && !$noAmtMod && $newTotal!=$oRow['pmtTotal'] && count($items)==1){foreach($items as $k => $v){$items[$k]['itemTotal']=$newTotal;}}
							$costs=unserialize($oRow['costs'],['allowed_classes'=>false]); $costs['orderTotal']=$newTotal;
							$upRes=processDB('query',"UPDATE `_estore_transactions` SET `items`='".escapeString(serialize($items))."',`costs`='".escapeString(serialize($costs))."'".($newPmtFreqType?",`pmtFreqType`='".$newPmtFreqType."'":'').
							($newWithdrawalDate?",`pmtWithdrawal`='".$newWithdrawalDate."'":'').",`pmtFrequency`='".$newFreq."',`pmtFreqAlert`='0',`pmtTotal`='".$newTotal."',`tStamp`='".time()."' WHERE `id`='".$reqVars['rID']."' LIMIT 1");
							if(!$upRes){$alert="Unable to update recurring ".strtolower($pmtTypeDesc).".  Please try again.";}
						break;
					}
				}
				//if no alert, send estore admin alert and set the final alert value
				if(!$alert){
               $adminUpdateReq=accessData($oRow['pmtMethod'].'Process')=='offline' || ((accessData('gatewayTransactionsDisplay') || accessData($oRow['pmtMethod'].'Process')=='gateway') && !accessData('gatewayRecurringUpdates') && !accessData('pmtFreqUseOnsitePmtData'))?1:0;
               $modAct=$reqVars['recurAct']=='end'?'canceled':'updated';
               $modActAdm=$reqVars['recurAct']=='end'?'cancel'.($adminUpdateReq?'lation REQUEST':'ed'):'update'.($adminUpdateReq?' REQUEST':'d');
					//send admin email
					$GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' - Recurring '.$pmtTypeDesc.' '.ucfirst($modActAdm).' - '.date("n/j/y");
					//setup update details shared by admin and user emails
					#$updateDetails=ucfirst($oRow['pmtType']).' ID: '.$oRow['orderID'].($oRow['txnID']?"\nGateway Txn ID: ".$oRow['txnID']:'').
					$updateDetails=ucfirst($oRow['pmtType']).' ID: '.$oRow['orderID'].
					"\nName: ".$_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName']."\nEmail: ".decryptData(accessData('encstr'),$_SESSION['usract']['eAdd'])."\n\n";
					foreach($items as $item){$updateDetails.="Item: "/*.'$'.$item['itemTotal'].' - '*/.$item['title'].(count($items)>1?' - qty. '.$item['qty']:'')."\n";}
					$updateDetails.=($reqVars['recurAct']=='update'?("\n".$pmtTypeDesc." Amount: $".$reqVars['orderTotal']."\n".$pmtTypeDesc." Frequency: ".$newFreq.
					($newWithdrawalDate?"\nNext ".$pmtTypeDesc.": ".$newWithdrawalDate:'').($oRow['pmtMethod']?"\nPayment Method: ".accessData('pmtKeys',$oRow['pmtMethod']):'')):'');
					//send admin alert
					$GLOBALS['Recipient']=clientData("mailTo_storeAlerts");
					#$GLOBALS['Message']="A ".$_SERVER['HTTP_HOST']." user has ".$modAct." recurring ".strtolower($pmtTypeDesc)." on the following ".$oRow['pmtType'].":\n\n".$updateDetails;
					$GLOBALS['Message']="A ".$_SERVER['HTTP_HOST']." user has ".$modAct." the following recurring ".strtolower($pmtTypeDesc).":\n\n".$updateDetails;
					//include instructions for additional processing if needed
					if($adminUpdateReq){
						#$GLOBALS['Message'].="\n\n** This recurring ".strtolower($pmtTypeDesc)." update is NOT automatically processed - you must manually process this change. **";
						$GLOBALS['Message'].="\n\n** This ".$modActAdm." is NOT automatically processed - you must manually process this change. **";
					}elseif(accessData($oRow['pmtMethod'].'Process')=='gateway' && accessData('gatewayRecurringUpdates')){
						$GLOBALS['Message'].="\n\n** This recurring ".strtolower($pmtTypeDesc)." update is processed automatically via your payment gateway - no further action is required. **";
					}
					$mailRes=sendEmail("generalForm",accessData('liveServer')?0:1);
					//send user alert
					if($oRow['eAdd']){
						$GLOBALS['Recipient']=decryptData(accessData('encstr'),$oRow['eAdd']);
						#$GLOBALS['Message']="A ".$_SERVER['HTTP_HOST']." user has ".$modAct." recurring ".strtolower($pmtTypeDesc)." on the following ".$oRow['pmtType'].":\n\n".
						$GLOBALS['Message']="You have ".$modAct." the following ".$_SERVER['HTTP_HOST']." recurring ".strtolower($pmtTypeDesc).":\n\n".$updateDetails;
						$uMailRes=sendEmail("generalForm",accessData('liveServer')?0:1);
					}
					//set final alert value
					$alert="Recurring ".strtolower($pmtTypeDesc)." ".$modAct." successfully".($modAct=='updated'?" to $".($reqVars['orderTotal'])." ".strtolower($reqVars['pmtFreqTitle']):"").(!$uMailRes?'':'<br />A confirmation email has also has been sent').'|1';
					#### ADDITIONAL TLI MOD - if this was a pastoral sponsorship and it was cancelled, then update the pastor to show needing sponsorship again - 10-19-24 UNUSED ####
					#if($reqVars['recurAct']=='end' && $items['item']['psID']){#error_log('remove sponsorship');
					#	$psRes=processDB('query',"UPDATE `pastors` SET `sponsored`='0' WHERE `id`='".$items['item']['psID']."' LIMIT 1");
					#}
				}
			}
		break;
		case 'orderStatus':
			#error_log($reqVars['orderStatus_num']);
			$oStatID=0;
			if($reqVars['orderStatus_num']){
				$oIDRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE `orderID`='".escapeString($reqVars['orderStatus_num'])."' LIMIT 1");
				if(processDB('rowCt',$oIDRes)>0){$oIDRow=processDB('assoc',$oIDRes);$oStatID=$oIDRow['id'];}
			}
			if($oStatID){
				$alert="|1|".$oStatID;
			}else{
				$alert="Sorry, your order number could not be found. Please try again.";
			}
		break;
		/*case 'req':
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Restricted Access Requested - ".date("n/j/y g:ia");
			$GLOBALS['Sender']=$userEmail;
			$GLOBALS['Message']="Restricted Access Requested:\n";
			$GLOBALS['Message'].='Name: '.$req_name."\n".'Email: '.$req_eAdd."\n".($req_comments?"Comments: ".$req_comments."\n":'');
			$mRes=sendEmail("generalForm",0);
			if(!$mRes){
				$alert="Sorry, we were unable to submit your request.<br />Please try again later, or contact ".clientData("mailTo_def").".";
			}else{
				$alert="Your access request has been sent.<br />We will respond as soon as possible.";
			}
		break;*/
	}
}

#error_log($rt.', '.$_SESSION['usract']['id'].', '.$_SESSION['acctRtSaved']);

//if a payment transaction was completed, complete the process here
if(!empty($txn) || !empty($inline)){ //nothing more needed - the $alert message generated above will be picked up by the on-site estore-process enclosing script, and inline processing requires nothing further
	/*	$_SESSION['acctAlert']=$alert; //save any alert message for display on overlay reload
		header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].prepActionLink(150,'page','href').'#ac..acct.'.$rt); exit;
	}elseif(intval($p)==1){
		unset($_SESSION['acctAlert']); //clear any saved alert data if we just completed new processes
	} */
}else{ //if not a transaction, continue below 

	if(!$rt){$rt='login';} //setup default for $rt if needed
	
	//reroute to login if no account is open and user is aiming for account controlled screens (rt's listed in the IF statement below do NOT requre the user to be logged in)
	//NOTE that rt==cart MAY requre login, but will be rerouted to login at the bottom of the script if needed AFTER cart specific login page setup is completed below
	if($rt!='login' && $rt!='logout' && $rt!='signup' && $rt!='pwdReset' && $rt!='reminder' && $rt!='reminderBack' && $rt!='acctPending' && $rt!='orderStatus' && $rt!='cart' && !$_SESSION['usract']['id']){
		//save the original reqVars if we are being rerouted to login or signup - if upr (use previous routing) has been sent and a previous acctRtSaved array is available, then DO NOT save the current routing data
		//this is used in cases where some ajax action is requested of the account.php script before bringing up the account interface - for ex, adding wishlist items when logged out, or signing up for membership without an account
      if($reqVars['act']!='upr'||!$_SESSION['acctRtSaved']){$_SESSION['acctRtSaved']=$reqVars;/*error_log('rt: '.$rt);errorLogArray($_SESSION['acctRtSaved']);*/} $rt='login'; //repoint to login for access to requested routing
	}
	
	//if we are not processing a login, signup or reminder, then clear any saved routing data - move the data to a local variable first in case it is needed by the initial intended routing area below - modified for MAS waiting list 8-1-18
	if($rt!='login' && $rt!='signup' && $rt!='pwdReset' && $rt!='reminder' && $rt!='reminderBack' && @$_SESSION['acctRtSaved']){$acctRtSaved=$_SESSION['acctRtSaved'];unset($_SESSION['acctRtSaved']);/*error_log('clear saved setup');*/}
	
	//if an account is currently open, dont allow new signup or login screens to show until user has logged out - but do use any routing data saved while waiting for login or signup
	if(($rt=='login' || $rt=='signup' || $rt=='cart') && $_SESSION['usract']['id']){
		//if there is saved routing AND it is routing meant to be processed ($p==1) then reload account script with acctRtSaved values so processing will be executed
		if(@$_SESSION['acctRtSaved']['p']==1){/*error_log('reload & process with saved rt');*/ header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/content/pages/account.php?useSavedRT=1');exit;}
		//otherwise simply reroute to display saved account page - if no saved routing is available, default to the account overview screen
		$rt=$_SESSION['acctRtSaved']['rt']?$_SESSION['acctRtSaved']['rt']:'overview'; #error_log('new rt='.$rt);
	}
	
	#if($rt=='cart' && @$_SESSION['usract']['id'] && strpos($_SERVER['REQUEST_URI'],'/account')!==false && !$ajax){header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-shipping'); exit;}
	#error_log($rt.'|'.$alert); 
	
	if($p && $ajax){/*error_log('ajax call');*/print $rt.'|'.$alert; exit;} //if an ajax processing call was made, print out the alert results here
	
	$acctPrefs=$_SESSION['masterPrefs']; //put masterPrefs in a local variable so it can be manipulated if needed
	$masSite=$GLOBALS['masSite'];#strpos($_SERVER['HTTP_HOST'],'masgutova')!==false||strpos($_SERVER['HTTP_HOST'],'masfound')!==false?1:0; //setup shorthand var for MAS sites since this check is reused in multiple places below
	if($masSite){$acctPrefs=$GLOBALS['methodMasterPrefs'];} //for MAS foundation site, link to the method master prefs for in account setup
	if(!empty($initAcctLoad)){$initRt=$rt;$rt="";} //$initAcctLoad is set in the overlay.php script - stops any of the account content containers from loading since they will be loaded again via the openAcctOption() function below
	$pNavTitle=$_SESSION['loginWaitPage']?"Account Required":"Account Access";  //setup default page title
	ob_start(); //start the output buffer ?>
	<div align="center">
		<div id="acctAlertMsg"><?php if($alert){print $alert;} ?></div>
		<div style="text-align:center;margin:0px auto 0px auto;">
			<form action="/estore-cart" method="post" style="margin:0px;padding:0px;" name="acctCartForm" id="acctCartForm">
			   <input type="hidden" name="itmAct" id="itmAct" value="add" />
			   <input type="hidden" name="itmID" id="itmID" value="" />
			   <input type="hidden" name="itmOpt" id="itmOpt" value="" />
			</form>
			<!-- setup account form -->
			<form action="#" name="acctForm" id="acctForm" method="post" style="margin:0px;padding:0px;">
				<input type="hidden" name="p" id="p" value="" /><!--determines whether or not the current account area (rt) will be processed on form submission-->
				<input type="hidden" name="rt" id="rt" value="" /><!--determines what set of controls to show and potentially what account area to update-->
				<input type="hidden" name="initRt" id="initRt" value="<?php print $initRt?$initRt:$rt; ?>" /><!--save the initial routing value provided to the account script-->
				<input style="position:absolute;top:-3000px;" type="submit" value="submit" /><!--hidden submit button - allows return key to process form submission-->
				<input type="hidden" name="pswdOnly" id="pswdOnly" value="<?php print accessData('accountAllowPswdOnly')?1:0; ?>" />
            <input type="hidden" name="usractRLO" id="usractRLO" value="<?php //user re-login data added below if available during each ajax setup call ?>" />
                
            <div id="fileDownloadGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='fileDownload'){ob_start(); ?>
					<input type="hidden" name="fileDownloadTitle" id="fileDownloadTitle" value="File Download" />
					<div class="acctStatusBar">Account File Download</div>
                    <p><a id="fileDownload_fileLink" href="#">Click here to download your file</a></p>
                    <div id="acctErrorBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
						<a href="javascript:void(0);" onclick="hidePopDiv('ac');" class="cssBtn1">Close Window</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='fileDownload'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
            <div id="pdfFormOutputGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='pdfFormOutput'){ob_start(); ?>
					<input type="hidden" name="fileDownloadTitle" id="fileDownloadTitle" value="File Download" />
					<div class="acctStatusBar">Account PDF Output</div>
                    <p><a id="pdfFormOutput_fileLink" href="#">Click here to download your PDF file</a></p>
                    <div id="acctErrorBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
						<a href="javascript:void(0);" onclick="hidePopDiv('ac');" class="cssBtn1">Close Window</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='pdfFormOutput'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
            <div id="acctErrorGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='acctError'){ob_start(); ?>
					<input type="hidden" name="acctErrorTitle" id="acctErrorTitle" value="Error" />
					<div class="acctStatusBarAlert"><?php print $_SESSION['acctErrorMsg']?$_SESSION['acctErrorMsg']:' Sorry, an unknown account error occured.'; if($ajax==1){unset($_SESSION['acctErrorMsg']);/*error_log('rm msg');*/} ?></div>
               <div id="acctErrorBtn" class="acctBtnDiv2">
                  <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                  <a href="javascript:void(0);" onclick="hidePopDiv('ac');" class="cssBtn1">Close Window</a>
               </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='acctError'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
            <div id="memCredOptGroup" class="acctGroup" style="display:none;">
               <?php if(/*!$ajax || */$rt=='memCredOpt'){ob_start(); ?>
               <input type="hidden" name="memCredOptTitle" id="memCredOptTitle" value="Membership Renewal" />
               <div class="acctStatusBar">Would you like to apply your account credit toward your membership renewal?</div>
               <div id="memCredOptBtn" class="acctBtnDiv2">
                  <a href="javascript:void(0);" onclick="processAcctOption('memCredOptSelect','no');" class="cssBtn2 cssBtnBack">No</a>
                  <a href="javascript:void(0);" onclick="processAcctOption('memCredOptSelect','yes');" class="cssBtn1">Yes</a>
               </div>
               <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='memCredOpt'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
            </div>
				
				<div id="paymentGroup" class="acctGroup" style="display:none;">
					<?php if($rt=='payment'){ob_start(); #NOTE - payment data is ONLY setup when $rt==payment ?>
					<input type="hidden" name="paymentTitle" id="paymentTitle" value="Payment" />
					<?php #ob_start(); ?>
					<div id="paymentStatusBar" class="acctStatusBarTall">Preparing payment data.<br /><a href="javascript:void(0);" 
					onclick="acctSubmitItem();">Click here</a> if you are not redirected momentarily.</div>
					<table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;">
						<td align="center">
						<img src="/_images/shared/_loading/bar.gif" style="margin:40px 0px 30px 0px;" alt="loading" />
						<!--<div id="paymentBtn">
							<a href="javascript:void(0);" onclick="processAcctOption('signup');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Sign-Up</a> 
						</div>-->
						</td>
						</tr>
					</table>
					<script type="text/javascript">
						function acctSubmitItem(){
							<?php /* ### IF WANTING TO ALLOW DIRECT PAYPAL CHECKOUT FOR MEMBERSHIP PURCHASES, UPDATE THIS CODE ACCORDINGLY - NOTE THAT THIS WOULD BYPASS THE ESTORE PROCESSING FOR ONSITE ORDER TRACKING ###
							$("#custom").val("<?php #print $_SESSION['acctReqVars']['acctTmpID']; ?>");
							$("#amount").val("<?php #print $_SESSION['acctReqVars']['memCost']; ?>");
							$("#item_name").val("<?php #print $_SESSION['acctReqVars']['memDescription']; ?>");
							$("#ppForm").trigger("submit"); */ 
                     #error_log('acctReqVars:'); errorLogArray($_SESSION['acctReqVars']); ?>
							$("#acctCartForm #itmID").val('<?php print $_SESSION['acctReqVars']['itemID']; #the particular item to be added to the cart ?>'); 
							$("#acctCartForm #itmOpt").val('<?php print $_SESSION['acctReqVars']['itemOpt']; #the particular item option to be added to the cart ?>'); 
							//alert($("#acctCartForm #itmID").val());
							if($("#acctCartForm #itmID").val()==""){alert('Sorry, there was a problem generating item information.  Please try again.');}
							else{$("#acctCartForm").trigger("submit");}
						}
						setTimeout(function(){acctSubmitItem();},300);
					</script>
					<?php #$tmpHTML=ob_get_clean(); if($ajax && $rt=='payment'){$ajaxHTML=$tmpHTML;} ?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='payment'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
				
				<div id="logoutGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='logout'){ob_start(); ?>
					<input type="hidden" name="logoutTitle" id="logoutTitle" value="Log Out" />
					<!--<div class="acctStatusBar"></div>-->
					<a href="javascript:void(0);" onclick="processAcctOption('logout');" class="cssBtn1">Log Out Now</a>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='logout'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
				
				<div id="acctPendingGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='acctPending'){ob_start(); ?>
					<input type="hidden" name="acctPendingTitle" id="acctPendingTitle" value="Approval Pending" />
					<div class="acctStatusBar" style="margin-top:10px;text-align:center;font-weight:normal;">
                    	<?php print $acctPrefs['acctPendingMessage']?nl2br($acctPrefs['acctPendingMessage']):' We will review your account request and reply as soon as possible.'; ?>
                    </div>
                    <?php if(strpos($_SERVER['REQUEST_URI'],'/account')===false){ #dont show this close button if we're on the account page itself ?>
                        <a href="javascript:void(0);" onclick="hidePopDiv('<?php print $tp; ?>');" class="cssBtn1">Close Window</a>
                    <?php } ?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='acctPending'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
				<div id="loginGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */($rt=='login' || $rt=='cart')){ob_start(); ?>
					<input type="hidden" name="loginTitle" id="loginTitle" value="Log In / Sign Up<?php #if($rt=='cart'){print ' / Sign Up';} ?>" />
                    <?php //loginAct is used mainly by custom processes when some non-standard behavior is needed at or after login - used first for CavCom Configurator acct signin ?>
					<input type="hidden" name="loginAct" id="loginAct" value="<?php print $reqVars['act']; ?>" />
					<div id="loginStatusBar" class="acctStatusBar">Enter your account email and password<?php if($rt=='cart'){
                  if($acctPrefs['reqUserAccts']||$_SESSION['cart']['reorderItems']){ ?><br /><span class="acctStatusBarSub">Click <em>Sign Up</em> to open an account<!-- (required for checkout)--></span><?php 
                  }else{ ?> &nbsp;--&nbsp; or checkout as a guest<?php }}else{ ?><br /><span class="acctStatusBarSub">Click <em>Sign Up</em> to <?php print accessData('accountApprovalReq')?'request':'open'; ?> an account</span><?php }
                  //show custom home screen message if one is available
					   if($acctPrefs['acctLoginMsg']){print '<div class="acctStatusBarSub acctLoginMsg">'.nl2br($acctPrefs['acctLoginMsg']).'</div>';} ?>
               </div>
					<table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
						<?php if(!@accessData('accountAllowPswdOnly')){ ?><tr>
						<td width="30%" align="right">Email<span class="hide420"> Address</span><?php if(accessData('accountsUserName')){ ?><br />or User<span class="hide320">name</span><?php } ?>:</td>
						<td width="70%" align="left"><input type="<?php print accessData('accountsUserName')?'text':'email'; ?>" name="login_eAdd" id="login_eAdd" value="" class="acInput" /></td>
						</tr><?php } ?><tr>
						<td align="right">Password:</td>
						<td align="left"><input type="password" name="login_pswd" id="login_pswd" value="" class="acInput" autocomplete="off" />
						<?php if(accessData('accountAllowPswdOnly')){ #include a dummy email input if password only login ?><input type="hidden" name="login_eAdd" id="login_eAdd" value="na" /><?php } ?></td>
						</tr><tr>
                        <td align="left" colspan="2">
							<div id="loginBtn" class="acctBtnDiv">
								<a href="javascript:void(0);" onclick="processAcctOption('login');" class="cssBtn1">Log In <span class="cssBtnArrow">&#x203a;</span></a> 
								<?php if(accessData('accountAllowSignup')){ ?><span id="acctLoginOR">- or -</span><a 
								href="javascript:void(0);" onclick="openAcctOption('signup');" class="cssBtn1">Sign Up <span class="cssBtnArrow">&#x203a;</span></a><?php } ?>
							</div>
						</td>
						</tr><?php if(accessData('accountAllowPswdReset')){ ?><tr>
                  <td align="left" colspan="2">
							<div id="acctForgotDiv" class="acctBtnDiv">
								<a href="javascript:void(0);" onclick="openAcctOption('reminder');">Forgot Password<?php if(accessData('accountsUserName')){ ?> or Email<?php } ?>?</a> 
                     </div>
						</td>
						</tr><?php } ?>
						<?php if(($rt=='cart'||$args=='cart') && !$acctPrefs['reqUserAccts'] && (!$_SESSION['cart']['reorderItems']||accessData('accountCheckPostPurchase'))){ ?><tr>
						<td align="left" class="acctCheckoutBtnTD" colspan="2">
							<div id="acctCheckoutBtnDiv">
                        <a href="javascript:cartNav('','guest-checkout');" class="cssBtn2">Checkout As A Guest <span class="cssBtnArrow">&#x203a;</span></a>
                     </div>
						</td>
						</tr>
						<?php } ?>
					</table>
                    <?php $tmpHTML=ob_get_clean(); if($ajax&&($rt=='login' || $rt=='cart')){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>

            <div id="pwdResetGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='pwdReset'){ob_start(); ?>
					<input type="hidden" name="pwdResetTitle" id="pwdResetTitle" value="Password Reset" />
               <?php //loginAct is used mainly by custom processes when some non-standard behavior is needed at or after login - used first for CavCom Configurator acct signin ?>
					<input type="hidden" name="loginAct" id="loginAct" value="<?php print $reqVars['act']; ?>" />
					<div id="loginStatusBar" class="acctStatusBar">Please enter a new password and click continue</div>
               <input type="hidden" name="pwdReset_saved" id="pwdReset_saved" value="<?php print $_SESSION['pwdResetAcct']['pswd']; ?>" />
					<table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
                  <tr>
                     <td align="right">New&nbsp;<br class="show479" />Password:</td>
                     <td align="left"><input type="password" name="pwdReset_pswd" id="pwdReset_pswd" value="" class="acInput" autocomplete="off" /></td>
						</tr><tr>
                     <td align="right">Confirm&nbsp;<br class="show479" />Password:</td>
                     <td align="left"><input type="password" name="pwdReset_pswd2" id="pwdReset_pswd2" value="" class="acInput" autocomplete="off" /></td>
						</tr>
                  <?php if(!empty($_SESSION['sitePanels']['_usracts']['strongPswdReq'])){ ?>
                  <tr>
                     <td align="right">&nbsp;</td>
                     <td align="left" style="padding-top:10px;">
                        <div style="background:#fefefe;border:1px solid #bbb;border-radius:6px;padding:10px 15px;text-align:left;box-sizing:border-box;color:#446633;font-style:italic;font-size:.9em;line-height:1.2em;display:inline-block;width:100%;max-width:250px;">
                           <strong>Password Requirements:</strong><br />
                           &bull; <?php $minChars=!empty(accessData('adminConfig','pswdMinChars'))?accessData('adminConfig','pswdMinChars'):10; print $minChars; ?> characters minimum<br />
                           &bull; 1 lowercase character<br />
                           &bull; 1 uppercase character<br />
                           &bull; 1 number<br />
                           &bull; 1 symbol<br />
                           </ul>
                        </div>
                     </td>
                  </tr><?php } ?><tr>
                     <td align="right">&nbsp;</td>
                     <td align="left" style="padding-top:10px;">
                        <div id="pwdResetBtn">
                           <a href="javascript:void(0);" onclick="openAcctOption('login');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
                           <a href="javascript:void(0);" onclick="processAcctOption('pwdReset');" class="cssBtn1">Continue <span class="cssBtnArrow">&#x203a;</span></a>
                        </div>
                     </td>
						</tr>
					</table>
               <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='pwdReset'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
			
				<div id="reminderGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='reminder'){ob_start(); ?>
					<input type="hidden" name="reminderTitle" id="reminderTitle" value="Forgot Password" />
					<div id="reminderStatusBar" class="acctStatusBarAlert">Enter your account email<?php if(accessData('accountsUserName')){ ?> or username<?php } ?> and we will send you a new password</div>
					<table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
						<tr>
						<td width="30%" align="right" style="color:#990000;">Acct&nbsp;Email<span class="hide479">&nbsp;Address</span><?php if(accessData('accountsUserName')){ ?><br />or User<span class="hide320">name</span><?php } ?>:</td>
						<td width="70%" align="left"><input type="text" name="reminder_eAdd" id="reminder_eAdd" value="" class="acInput" /></td>
						</tr><tr>
						<td align="left" colspan="2">
							 <div id="reminderBtn" class="acctBtnDiv">
								 <a href="javascript:void(0);" onclick="openAcctOption('login');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
								 <a href="javascript:void(0);" onclick="processAcctOption('reminder');" class="cssBtn1">Send Password <span class="cssBtnArrow">&#x203a;</span></a>
							 </div>
						</td>
						</tr>
					</table>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='reminder'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
				
				<div id="signupGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='signup'){
					$bizTitle=!accessData('accountSignupHideOrgTitle')&&$acctPrefs['orgTitle']?$acctPrefs['orgTitle']:'';
					ob_start(); ?>
					<input type="hidden" name="signupTitle" id="signupTitle" value="Sign Up" />
					<div class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>Please complete the following information to <?php print accessData('accountApprovalReq')?'request':'open'; ?> an account<?php
                    //show custom home screen message if one is available
					if($acctPrefs['acctSignupMsg']){print '<div class="acctStatusBarSub acctSignupMsg">'.nl2br($acctPrefs['acctSignupMsg']).'</div>';}
					?></div>
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
						<tr>
						<td width="30%" align="right">First Name:</td>
						<td width="70%" align="left"><input type="text" name="signup_firstName" id="signup_firstName" value="" class="acInput" /></td>
						</tr><tr>
						<td align="right">Last Name:</td>
						<td align="left"><input type="text" name="signup_lastName" id="signup_lastName" value="" class="acInput" /></td>
						</tr><?php if(accessData('accountsCorpReq')){ ?><tr>
						<td align="right">Company:</td>
						<td align="left"><input type="text" name="signup_company" id="signup_company" value="" class="acInput" /></td>
						</tr><?php if(!accessData('accountsCorpSkipPos')){ ?><tr>
						<td align="right"><?php print accessData('accountsPosition')&&is_string(accessData('accountsPosition'))?accessData('accountsPosition'):'<span class="hide479">Title/</span>Position'; ?></td>
						<td align="left"><input type="text" name="signup_position" id="signup_position" value="" class="acInput" /></td>
						</tr><?php } } ?><tr>
						<td align="right">Email:</td>
						<td align="left"><input type="text" name="signup_eAdd" id="signup_eAdd" value="" class="acInput" /></td>
						</tr><?php 
						if(accessData('accountsUserName')){ ?><tr>
						<td align="right">Username:</td>
						<td align="left"><input type="text" name="signup_userName" id="signup_userName" value="" class="acInput" /></td>
						</tr><?php } 
						if(!accessData('accountsBasic')/* || accessData('gatewayUserDataDisplay')*/){ 
							if(accessData('accountsPhoneReq')|| ($_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] && $_SESSION['masterPrefs']['txtMsgActive']=='yes')){ ?><tr>
								<td align="right">Phone:</td>
								<td align="left"><input type="text" name="signup_phone" id="signup_phone" value="" class="acInput<?php if(accessData('accountsPhoneType')){print 'SM acPhoneWithType';} ?>" /><?php 
								if(accessData('accountsPhoneType')){print phoneTypeSelect('signup_phone_type','phone_type',$uRow);} ?></td>
								</tr>
								<?php 
							} if(accessData('accountsAddressReq')){ ?><tr>
                            <td align="right">Address:</td>
                            <td align="left"><input type="text" name="signup_address" id="signup_address" value="" class="acInput" /></td>
                            </tr>
									<?php if(accessData('accountsAddress2Line')){ ?><tr>
										<td align="right"><?php print is_string(accessData('accountsAddress2Line'))?accessData('accountsAddress2Line'):'Apt/Suite'.($acctPrefs['noShipPOboxes']?'':'/PO') ?>:</td>
										<td align="left">
										<input type="text" name="signup_address2" id="signup_address2" value="" class="acInput" />
										</td>
                           </tr><?php } 
							} if(accessData('accountsCityStateReq') || accessData('accountsAddressReq')){ 
								$intlInputs=accessData('accountsIntl')||$acctPrefs['globalShipping']||$acctPrefs['canadaShipping']?1:0;
								?><tr>
								<td align="right">City:</td>
								<td align="left"><input type="text" name="signup_city" id="signup_city" value="" class="acInput" /></td>
								</tr>
								<tr>
								<td align="right" id="signup_state_td">State<?php if($intlInputs){ ?>/Prov<span class="mobileHide">ince</span><?php } ?>:</td>
								<td align="left"><?php 
								//setup correct states list depending on global shipping area
								if(accessData('accountsIntl')||$acctPrefs['globalShipping']){$stateSelect='statesprovincesInt';}
								elseif($acctPrefs['canadaShipping']){$stateSelect='statesprovinces';}
								else{$stateSelect='states';}
								print selectLists('signup_state',$stateSelect,'','',0,/*(!$intlInputs?'width:'.($stateSelect=='states'?120:100).'px;':'')*/'','',1); //7-29-21 input.css CSS controlled select sizes means can't set width
								#if($intlInputs){ ?></td></tr><tr><td align="right">Zip<?php if($intlInputs){ ?><span class="mobileHide">/Postal</span><?php } ?>:</td><td align="left"><?php /*}else{ ?><span style="margin:0px 5px 0px 10px;">Zip:</span><?php }*/ ?>
								<input type="text" name="signup_zip" id="signup_zip" value="" class="acInput<?php /*print !$intlInputs?'SM':'';*/ ?>"<?php /*if(!$intlInputs){ ?> style="width:<?php print $stateSelect=='states'?80:63; ?>px;"<?php }*/ ?> /></td>
								</tr><?php 
								if(accessData('accountsCountryReq')||$intlInputs){ #only show country select if international shipping is available ?><tr>
									<td align="right">Country:</td>
									<td align="left"><?php 
									$selName=(accessData('accountsIntl')||$acctPrefs['globalShipping']?(accessData('accountsCountryCodes')?'countryCodes':'countries'):'usCanada');
									$selDef=(@$uRow['country']?$uRow['country']:(accessData('accountsCountryCodes')?'US':'United States'));
									print selectLists('signup_country',$selName,$selDef,'',0,'','',1); 
									#print selectLists('signup_country',(accessData('accountsIntl')||$acctPrefs['globalShipping']?'countries':'usCanada'),(@$uRow['country']?$uRow['country']:'United States'),'',0,'','acInput',1); ?></td>
									</tr><?php 
								} 
							}
                  } //close acct basic ?>
                  <?php if(accessData('accountCustomFields')){ //6-6-23 DBH optional extra custom fields
                  foreach(accessData('accountCustomFields') as $ak => $av){ ?><tr>
                     <td align="right"><?php print $av; ?>:</td>
                     <td align="left"><input type="text" name="signup_<?php print $ak; ?>" id="signup_<?php print $ak; ?>" value="" class="acInput signup_custom" /></td>
                     </tr>
                  <?php }} ?><tr>
						<td align="right">Account Password:</td>
						<td align="left"><input type="password" name="signup_pswd" id="signup_pswd" value="" class="acInput" autocomplete="off" /></td>
						</tr><tr>
						<td align="right">Confirm Password:</td>
						<td align="left"><input type="password" name="signup_pswd2" id="signup_pswd2" value="" class="acInput" autocomplete="off" /></td>
						</tr><tr>
						<td colspan="2" style="padding:0px;"><hr style="background-color:#ddd;" /></td>
						</tr>
                  <?php if(accessData('accountSignupExistingCustomer')){ 
							$custTitle=is_string(accessData('accountSignupExistingCustomer'))?accessData('accountSignupExistingCustomer'):''; ?><tr class="acctSignupExtras">
							<td align="right">Are you a current <?php print ($custTitle||$bizTitle?'<br class="mobileHide" />':'').($custTitle?$custTitle:($bizTitle.' customer')).'?'; ?></td>
							<td align="left">
							<input type="radio" name="signup_existingCustomer" id="signup_existingCustomer_yes" value="yes" style="margin-left:5px;" /><label for="signup_existingCustomer_yes" style="margin:0 15px 0 5px;">Yes</label>
							<input type="radio" name="signup_existingCustomer" id="signup_existingCustomer_no" value="no" style="margin-left:15px;" /><label for="signup_existingCustomer_no" style="margin-left:5px;">No</label>
							</td>
						</tr><?php } if(accessData('accountSignupHowFoundUs')){ ?><tr class="acctSignupExtras">
                            <td align="right">How did you hear<?php print $bizTitle?'<br class="mobileHide" />':''; ?> about <?php print $bizTitle?$bizTitle:'us'; ?>?</td>
                            <td align="left"><input type="text" name="signup_howFoundUs" id="signup_howFoundUs" value="" class="acInput" /></td>
						</tr><?php } 
						if(!accessData('accountSignupSkipSubscriptions') && !$_COOKIE['usrsub']){ //dont show if disallowed by setup OR if the subscription hide cookie is set
                     $txtMsgs=$_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] && $_SESSION['masterPrefs']['txtMsgActive']=='yes'?1:0; //MOORE sites
							$subscriptionCols=array();
							foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $subscCol => $subscTitle){ if(strpos($subscCol,'|')===false){ $subscriptionCols[]=$subscCol; ?>
								<tr class="acctSignupExtras">
								<td align="right" style="padding-top:12px;" valign="top"><input type="checkbox" name="signup_<?php print $subscCol; ?>" id="signup_<?php print $subscCol; ?>" value="1" <?php 
								print $uRow[$subscCol]||accessData('accountsSubscriptionsOptOut')?' checked':''; ?> /></td>
								<td align="left" style="padding-top:12px;" valign="top"><div class="acctCheckboxOpts">
								<label for="signup_<?php print $subscCol; ?>"><?php print 
								$acctPrefs[$subscCol.'CheckboxMsg']?$acctPrefs[$subscCol.'CheckboxMsg']:($subscCol=='newsletter'&&$acctPrefs['acctSignupCheckboxMsg']?$acctPrefs['acctSignupCheckboxMsg']:
								"I would like to receive occasional email ".strtolower($subscTitle)." ".
                        ($subscCol=='newsletter'&&($txtMsgs||accessData('estoreActive'))?' and'.($txtMsgs?' text message':'').' special offers':'').
                        ($bizTitle?' from '.$bizTitle:'')).($txtMsgs?'<br /><span style="font-size:.85em;font-style:italic;">(msg &amp; data rates may apply)</span>':'');
								 ?><!--<br />(you can unsubscribe at any time)--></label>
								</div></td>
								</tr><?php 
							}}
							//create a javascript array of all subscription options for use in processing 
							if(count($subscriptionCols)>0){print '<script type="text/javascript">var subscriptionOpts=new Array(\''.implode("','",$subscriptionCols).'\');</script>';}
						} ?><tr>
						<td align="left" colspan="2">
							<div id="signupBtn" class="acctBtnDiv">
								<!--<a href="javascript:void(0);" onclick="processAcctOption('signup');" class="cssBtn1"><?php #print $memID&&$mRow['cost']==0?'Setup':'Purchase'; ?> Membership Account <span class="cssBtnArrow">&#x203a;</span></a>-->
								<a href="javascript:void(0);" onclick="openAcctOption('login');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
								<a href="javascript:void(0);" onclick="processAcctOption('signup');" class="cssBtn1"><?php print accessData('accountApprovalReq')?'Request Account':'Create Account'; ?> <span class="cssBtnArrow">&#x203a;</span></a>
							</div>
						</td>
						</tr>
					</table>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='signup'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
			
				<div id="overviewGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='overview'){ob_start(); 
					$viewPfx=accessData('accountNoViewPrefix')?0:1; ?>
					<input type="hidden" name="overviewTitle" id="overviewTitle" value="Overview" />
					<?php if(!accessData('accountLoginPagesOnly')){ ?>
					<div id="overviewStatusBar" class="acctStatusBar">Select from the following options</div>
               <?php 
					//check to see if a separate corporate setup control panel should be included - possibly for all accounts, or for member directory or member coporate accounts only
					$acctCorpPanel=accessData('accountsCorpSeparate')&&(!accessData('accountsCorpMemReq') || (accessData('accountsCorpDirectory') && $_SESSION['usract']['memDirectory']) || (!accessData('accountsCorpDirectory') && $_SESSION['usract']['memCorp']))?1:0; 

               //if the membership system is in use, show the membership status and renewal button if needed - setup here and hold for display below so that any membership status variables are set for possible use below (MAS 10-25-23)
               if(accessData('accountMemberships')){
                  $inAcctWin=1; ob_start(); 
                  require_once($_SERVER['DOCUMENT_ROOT'].'/content/includes/acct-membership-status.php'); 
                  $memStatus=ob_get_clean();
               }

					//run MAS setup query here before the overview options list
					$masSite=$GLOBALS['masSite']??0; //setup convenience var for MAS sites since this check is reused in multiple places below
					if($masSite){
                  usractLoginCustomSetup($_SESSION['usract']['id']); //reload MAS specific account data because some controlling values in here could change at any time while user is logged in - function found in site-functions()
                  $ckRow=$_SESSION['usract']['acctStats']; //set $ckRow variable shortcut
						$acctCorpPanel=$acctCorpPanel||$ckRow['lacOrInstructor']||$ckRow['MNRI_instructor']?1:0; //also show corporate inputs for event LACs and instructors
                  $expSysAvailable=customVarSetup('expenseActive') && !customVarSetup('expenseDevMode') && ($ckRow['MNRI_employee'] || $ckRow['lacOrInstructor'] || $ckRow['MNRI_instructor'] || $ckRow['MNRI_LAC'] || $ckRow['MNRI_practitioner'] || $ckRow['eventWorker'])?1:0; 
                  #($_SESSION['usract']['expense_submit_limit'] || || ($ckRow['MNRI_class']!="" && $ckRow['MNRI_class']!="Student")  
						$lacResources=$ckRow['lacOrInstructor'] || $ckRow['MNRI_LAC'] || $ckRow['MNRI_employee']?1:0;
                  $aptPractitioner=customVarSetup('aptcalLive')&&$_SESSION['usract']['MNRI_practitioner']?1:0;
                  $aptInstructor=customVarSetup('aptcalLive')&&customVarSetup('aptcalCoreConsultLive')&&$_SESSION['usract']['MNRI_instructor']&&!$_SESSION['usract']['no_instructor_appts']?1:0;

						$acctGroups=customVarSetup('userTypes',1);

						//4-12-22 - check for HIPAA training requirement
						if($_SESSION['usract']['MNRI_employee']||$_SESSION['usract']['MNRI_LAC']||$acctGroups['Core Specialists'][1]||$acctGroups['Core Trainees'][1]){
							$hipaaAcctCk=$_SESSION['usract']['id']; ob_start();
							require_once($_SERVER['DOCUMENT_ROOT']."/content/templates/hipaa_training_report.php");
							$hReq=ob_get_clean(); #error_log($hReq);
							if($hReq=='yes'){ ?>
								<div style="text-align:left;border:1px solid #e3c3c2;background:#ffe9e9;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;" class="masAcctUpdates">
									<h5>Yearly HIPAA Training Required</h5>
									All employees, LACs, Core Specialists and Cores In Training who participate in MNRI clinics and conferences <strong>must complete a yearly HIPAA training</strong> and policy agreement.  
									Please <a href="<?php print prepActionLink(customVarSetup('onlineForms','hipaa'),"form|_form_setup","href","HIPAA"); ?>" style="text-decoration:underline;"><strong>click here</strong></a> to complete this important training.
								</div> <?php
							}
						}

						//5-5-22 - MNRI employees are shown the weekly team update form link
						if(customVarSetup('teamUpdatesLive') && $_SESSION['usract']['MNRI_team_update']){
							$tuAccess=customVarSetup('teamUpdateAcctAccess');
							if($tuAccess){ //if a user is ONLY setup for submissions and not report access, and submission is not currently available, we don't need to show this div ?>
								<div style="text-align:left;border:1px solid #d7c1b9;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;background:#faf4f4;">
									<h5 style="color:#6f3732;">Weekly Team Update</h5>
									<ul class="acctOverviewList">
										<?php print '<li>'.($tuAccess['sub']?'<a href="'.prepActionLink(customVarSetup('onlineForms','team_update'),"form|_form_setup","href","Team Update").'">Submit your weekly update</a>':'').
										($tuAccess['sub']&&$tuAccess['rep']?' &nbsp;|&nbsp; ':'').
										($tuAccess['rep']?'<a href="'.(!$tuAccess['all']?'/content/templates/team_updates.php?rt=download':'javascript:void(0);" onclick="showPopDiv('."'fl',0,'team_updates','','',1,0,'',1,'',400".');').
										'">Download current team report'.($tuAccess['all']?'s':'').'</a>':'').'</li>'; ?>
									</ul>
								</div> <?php
							}
						}

                  //5-13-26 - Financial reports waiting for review - setup for ERC (Wil) and International coordinator 
                  if($_SESSION['usract']['id']==customVarSetup('acctERC')||$_SESSION['usract']['id']==customVarSetup('acctInt')){
                     $revLinks=[];$intType=[];
                     if($_SESSION['usract']['id']==customVarSetup('acctERC')){$intType[]='`lacContractEuro`=1';}
                     if($_SESSION['usract']['id']==customVarSetup('acctInt')){$intType[]='`lacContractIntl`=1';}
                     $evRes=processDB('query',"SELECT * FROM `events` WHERE (".implode(" OR ",$intType).") AND `course_noreg`=3 AND `lacExpReviewReq`=1 AND `lacExpReviewed`=0 AND `lacRemittancePaid`=0");
                     while($evRow=processDB('assoc',$evRes)){
                        $revLinks[]='<li><a href="/content/templates/mnri_stats_report.php?eid='.$evRow['id'].'&rc=finance&tp=html&rvu=1" target="_blank">'.$evRow['link_title'].'</a></li>';
                     }
							if(!empty($revLinks)){
								?><div style="text-align:left;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;background:#e8edf6;border:1px solid #023f79;color:#023f79;">
								<h5 style="color:#023f79;">Course Financials Waiting For Review</h5><ul><?php print implode(" ",$revLinks); ?></ul>
								</div><?php
							}
                  }

                  //4-4-23 - Global client assessment search tool (setup for Dr M specifically)
                  if($_SESSION['usract']['assess_search']){
                     ?>
                     <div style="text-align:left;border:1px solid #d7c1b9;background:#fff;border-radius:3px;padding:7px 16px 10px 16px;margin-bottom:4px;background:#faf4f4;">
                        <h5 style="color:#6f3732;">Client Assessments &amp; Resources</h5>
                        <div id="clientAssessSearchContainer">
                           <span>Client&nbsp;Name:</span><input type="text" id="clientSearchName" onkeypress="clientSearchCharCk(event);" /><a id="clientAssessBtn" href="javascript:void(0);" onclick="clientAssessSearch();" class="cssBtn2 cssBtnInline">Search &rsaquo;</a>
                           <a href="javascript:void(0);" onclick="clientSearchReset();" id="clientSearchResetBtn" style="display:none;">Reset</a>
                           <div id="clientAssessSearchRes"><!--ajax--></div>
                        </div>
                     </div> 
                     <script>
                        function clientSearchCharCk(e){
                           if(e.keyCode === 13){
                              e.preventDefault(); // Ensure it is only this code that runs
                              clientAssessSearch();
                           }
                        }
                        function clientAssessSearch(){
                           if($("#clientSearchName").val()==''){alert("Please enter a client name");$("#clientSearchName").focus();return;}
                           $("#clientAssessBtn").addClass('cssBtnDead').removeClass('cssBtn2').html('Search');
                           $.get("/content/pages/account.php",{rt:'assessmentSearch',cname:$("#clientSearchName").val(),p:1,ajax:1},
										function(retData){//console.log(retData);
											if(retData.indexOf('<table')==-1){alert(retData);clientSearchReset(1);}
											else{$("#clientAssessSearchRes").html(retData);$("#clientSearchResetBtn").css('display','inline');}
                                 $("#clientAssessBtn").removeClass('cssBtnDead').addClass('cssBtn2').html('Search &rsaquo;');
										}
									);
                        }
                        function clientSearchReset(noTxtReset=0){
                           $("#clientAssessSearchRes").html('');
                           $("#clientSearchResetBtn").css('display','none');
                           if(!noTxtReset){$("#clientSearchName").val('');}
                        }
                     </script>
                     <?php
                  }

						//3-29-22 - check for upcoming conferences or clinics where this user is registered as a worker OR has been added to the permission list for the event
						//if there are any registered clients with medical forms submitted, show access to those forms here
						if($_SESSION['masterPrefs']['medSumAvail']=='yes'){
							$evtIDs=array();
							$sq="SELECT e.id AS eID, e.med_sum_accts, e.med_sum_release, GROUP_CONCAT(r.acctID) AS acctIDs FROM events e JOIN registrations r ON r.eventID=e.id AND r.deleted!='1' AND (r.regVars LIKE '%\"conference_worker\"%' OR r.regVars LIKE '%\"clinic_worker\"%')
							WHERE e.startDate-".(intval($_SESSION['masterPrefs']['medSumDaysPrior'])*86400)."<".time()." AND e.endDate+".(intval($_SESSION['masterPrefs']['medSumDaysAfter'])*86400).">".time()." AND (e.type='conference' OR e.type='clinic') AND e.med_sum_release='1' GROUP BY e.id";
							$sRes=processDB('query',$sq); #error_log($sq);
							while($sRow=processDB('assoc',$sRes)){#error_log($sRow['acctIDs']);
								$workerIDs=explode(',',$sRow['acctIDs']); $workerIDs[]=customVarSetup('acctSvetlana'); $workerIDs[]=customVarSetup('acctPamela'); //ALWAYS include Pamela and Svetlana for med summary access
								if(in_array($_SESSION['usract']['id'],$workerIDs)||($sRow['med_sum_accts']&&stripos($sRow['med_sum_accts'],decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']))!==false)){$evtIDs[]=$sRow['eID'];}
							}
							if($evtIDs){
								?><div style="text-align:left;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;background:#e8edf6;border:1px solid #023f79;color:#023f79;">
								<h5 style="color:#023f79;">Client Summaries Available &#x203a; <a href="javascript:void(0);" onclick="openAcctOption('masClientSums',0,'<?php base64_encode(print implode('|',$evtIDs).'|'.time()); ?>');">Click Here</a></h5>
								</div><?php
							}
						}
                  //check for registration credit or balance - this may change while user is still logged in, so this needs to be dynamically retrieved every time it is shown
                  updateUsrActRegCredit($_SESSION['usract']['id']); 
                  if($_SESSION['usract']['regCredit']){ 
                     $negCred=intval($_SESSION['usract']['regCredit'])<0?1:0; 
                     $showCreditMemRenewal=!$negCred && $showMemStatus && $memExpStatus!='Green' && !accessData('accountMembershipRenewalDisabled') && $_SESSION['usract']['MNRI_LAC']=='Approved'?1:0; ?>
                     <div style="text-align:left;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;background:#<?php print $negCred?'fceded':'f4faf5'; ?>;border:1px solid #<?php print $negCred?'990000':'b9d7c0'; ?>;">
                        <h5 style="color:#<?php print $negCred?'990000':'497252'; ?>;">You have a $<?php print abs($_SESSION['usract']['regCredit']).' '.(
                           $negCred?'account balance which can be <a href="/account-payments">paid here &#x203a;</a>':'credit which may be applied to any <a href="/events">event</a> or <a href="/appointments">appointment</a> registration'.
                           ($showCreditMemRenewal?', or <a href="javascript:void(0);" onclick="processAcctOption(\'membership\','.$_SESSION['usract']['memID'].');">membership renewal</a>':'')); ?>
                           <?php if($negCred && $_SESSION['usract']['regCreditNotes']){print '<div style="font-size:.8em;color:#8a4d4d;padding-top:3px;line-height:1.3em;">'.nl2br(trim($_SESSION['usract']['regCreditNotes'])).'</div>';} ?></h5>
                     </div>
                  <?php }
                  //5-31-24 - check for any PAST EVENT registration that still have an outstanding balance and list those here
                  $qStr="SELECT r.id, r.regPswd, r.regPaid, r.regTotal, e.link_title FROM registrations r JOIN events e ON r.eventID=e.id ".
                  "WHERE r.acctID='".$_SESSION['usract']['id']."' AND r.deleted!='1' AND r.regCanceled!='1' AND r.async!='1' AND r.regPaid < r.regTotal AND e.startDate > ".(strtotime("-1 year"))." ORDER BY e.startDate DESC";
                  $rRes=processDB('query',$qStr); $regList=array();
                  while($rRow=processDB('assoc',$rRes)){
                     $regList[]='<li style="line-height:1.3em;">'.$rRow['link_title'].' <br class="show599" /><span style="color:#990000;"> &bull; $'.($rRow['regTotal']-$rRow['regPaid']).' due</span> &nbsp;&rsaquo;&nbsp; <a href="/register?uc='.$rRow['regPswd'].'">Update</a></li>'; 
                  }
                  if(!empty($regList)){
                     print '<div style="text-align:left;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;background:#fceded;border:1px solid #990000;">
                     <h5 style="color:#990000;">Registrations with outstanding payment</h5><ul>'.implode("\n",$regList).'</ul></div>';
                  }

						$bQry=""; $bHTML="";
						foreach($acctGroups as $k => $v){//acctGroups retrieved above
							if($v[1]){$bQry.=($bQry?' OR ':'')."`".$v[0]."`='1'";}
						}
						if($bQry){
							$bRes=processDB('query',"SELECT * FROM `bulletins` WHERE `expDate`>'".time()."' AND `approved`='1' AND (".$bQry.") ORDER BY `dispOrder`+0 ASC");
							if(processDB('rowCt',$bRes)>0){ ob_start(); ?>
									<div style="text-align:left;border:1px solid #b9d7c0;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;background:#f4faf5;">
										<h5 style="color:#497252;">Bulletin Board</h5>
										<ul class="acctOverviewList">
												<?php while($bRow=processDB('assoc',$bRes)){
													print '<li style="color:#497252;">'.$bRow['title'].($bRow['actionContent']?' &#x203a; <a href="javascript:void(0);" onclick="showPopDiv('."'fl','".$bRow['id']."','bulletins','','',1,'','',1,'',760);".'">read more</a>':'').'</li>';
												} ?>
										</ul>
									</div>
								<?php print ob_get_clean();
							} 
						}
						//12-21-20 - check to see if there are any videos available for purchase and show a link to them if so
						if(empty($_SESSION['usract']['acctCoursework'])){ //this process can be SLOW, so save it in the usract session since this is just video promotion - it will be reloaded in the acct coursework section
                     $vpLinks=array();
                     $_SESSION['usract']['acctCoursework']=acctOnlineCoursework($_SESSION['usract']['id'],$_SESSION['usract'],'',1); ## MODIFIED from the coursework resources section below to ONLY show purchasable videos
                     foreach($_SESSION['usract']['acctCoursework'] as $k => $v){#error_log($k.' - '.$v['title']);
                        if(!empty($v['resourcePurchase']) && (($v['vids'] && $v['vids']['accessExpired']) || !$v['vids'])){ #error_log('v[resourcePurchase]: '.$v['resourcePurchase']);
                           $p=$v['resourcePurchase'];
                           $vpLinks[]='<li style="color:#777;"><a href="'.$p['purchaseURL'].'" class="payLink">$'.$p['purchaseCost'].' Buy</a> &#x203a; '.
                           (substr($p['title'],0,4)=='MNRI'?str_replace('MNRI&reg; ','',$p['title']):$p['title']).' '.($p['post']?'Review':'Training').($p['vidCt']?' Video'.($p['vidCt']>1?'s':''):'').($p['materialsExpire']?' ('.$p['materialsExpire'].' Day Access)':'').'</li>';
                           #error_log($vpLinks[count($vpLinks)-1]);
                        }	
                     }
                     if(count($vpLinks)>0){$_SESSION['usract']['vidpurchlinks']=$vpLinks;}//$_SESSION['vidpurchlinks_'.$_SESSION['usract']['id']]
                   } 
                   if(!empty($_SESSION['usract']['vidpurchlinks'])){ ?>
                     <div style="text-align:left;border:1px solid #d7c1b9;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;background:#faf4f4;">
                        <h5 style="color:#6f3732;">New Training Videos Available For You &#x203a; <a href="javascript:void(0);" onclick="showPopDiv('fl','0','training_vids_purchase','','',1,'','',1,'',760);" style="font-weight:400!important;"><span class="hide479">Learn </span>More</a></h5>
                     </div><?php 
                  }
						if($lacResources||$expSysAvailable||$aptPractitioner||$aptInstructor){
							$lacReq=$ckRow['MNRI_LAC'] && customVarSetup('reqElements','courseRequestSystemLive')?1:0; ?>
							<!--<div style="display:block;border:1px solid #ccc;background:#2396db;border-radius:3px;padding:9px 18px;text-align:left;line-height:1.3em;">-->
							<div style="text-align:left;border:1px solid #d3d3d3;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;">
								<h5>LAC/Instructor/Worker Resources<?php if($ckRow['lacOrInstructor']){ ?><span class="hide479"><span style="margin:0 7px;">&#x203a;</span><a 
                           href="<?php print customVarSetup('lacGuideURL'); ?>" target="_blank" style="font-size:.85em;position:relative;top:0px;">View&nbsp;Instruction&nbsp;Guide</a></span><?php } ?>
                        </h5>
								 <ul class="acctOverviewList">
								<?php if($ckRow['lacOrInstructor']){ ?>
								   <li><a href="javascript:void(0);" onclick="openAcctOption('masAttendees');">Event resources, reg<span class="hide479">istration</span>s, forms and eval<span class="hide479">uation</span>s</a></li>
								<?php }
								if($ckRow['assess_assist']){ ?>
								   <li><a href="javascript:void(0);" onclick="openAcctOption('masAssessUpload');">Upload assessment videos</a></li>
								<?php } 
								if($ckRow['MNRI_instructor']){
                           //check to see if this instructor has completed the instructor agreement- added 4/15/20 
									if(processDB('queryRowCt',("SELECT `id` FROM `_form_data` WHERE `acctID`='".intval($_SESSION['usract']['id'])."' AND `formID`='".customVarSetup('onlineForms','inst_agmt')."' AND `draft`!='1' LIMIT 1"))==0){ ?>
										<li><a href="<?php print prepActionLink(57,'form','href'); ?>" style="color:#990000;">View and complete the instructor agreement</a></li>
									<?php }
								   //added 4/2/20 - look for any upcoming events that need an instructor, that are marked as showing the need in user accounts, and for which this user is qualified
									$cIDsCk=processDB('queryAssoc',("SELECT GROUP_CONCAT(row2 SEPARATOR '|') AS eventSetupIDs FROM _table_relations WHERE tbl1='_usracts' AND row1='191' AND tbl2='events_setup'"));
									$instCourseIDs=$cIDsCk['eventSetupIDs']?explode('|',$cIDsCk['eventSetupIDs']):array();
									if($instCourseIDs && processDB('queryRowCt',("SELECT events.id FROM events WHERE events.startDate>'".time()."' AND events.instructor_acct_disp='1' AND events.eventSetupID IN ('".implode("','",$instCourseIDs)."')"))>0){ ?>
									   <li><a href="javascript:void(0);" onclick="openAcctOption('masInstructorsNeeded');">View courses needing an instructor</a></li>
								   <?php } 
                        }
								if($lacReq){ /*if($ckRow['lacOrInstructor']){ ?><hr style="margin:8px 0;" /><?php }*/ ?>
									<li><a href="<?php print prepActionLink(51,'form','href'); /*prepActionLink(216,'page','href');*/ ?>">Request to host a course</a></li>
								<?php } 

                        if($expSysAvailable){
                           ?><li><a href="javascript:void(0);" onclick="openAcctOption('masExpenses');"><!--<strong style="color:#990000;">New:</strong> -->Expense reporting form</a><!-- &nbsp;//&nbsp; <a href="https://masgutovamethod.com/?bXw2Nzg=">user guide</a>--></li><?php 
                        }

                        if($aptPractitioner||$aptInstructor){
                           ?><li><a href="/aptcal/?rt=login&tp=data&ac=<?php print urlencode(base64_encode($_SESSION['usract']['id'].'_mnriuact')); ?>" target="_blank"><?php 
                           print $viewPfx?'Add or modify ':''; ?>MNRI appointments calendar</a></li><?php 
                        }

                        if($ckRow['MNRI_instructor']){//book link added for instructors 7-19-23 ?>
                           <li><a href="https://masgutovamethod.com/?bXw4MTI=" target="_blank">Download &ldquo;Phillip Goes To Brainland&rdquo;</a></li>
                           <?php //check for any student teacher evals due - 1-30-25
                           #$stq="SELECT e.instID, GROUP_CONCAT(DISTINCT r.acctID) AS stIDs, GROUP_CONCAT(DISTINCT r.firstName,' ',r.lastName) AS stNames 
                           #FROM events e JOIN registrations r WHERE e.instID='".$_SESSION['usract']['id']."' AND r.eventID=e.id AND r.regDesc='Student Teacher'";
                           $stq="SELECT e.id AS eventID, e.link_title, e.instID, r.acctID, CONCAT(r.firstName,' ',r.lastName) AS stName, f.id AS formID
                           FROM events e JOIN registrations r ON r.eventID=e.id AND r.regDesc='Student Teacher' LEFT JOIN _form_data f ON f.eventID=e.id AND f.acctID=r.acctID AND f.formID=88
                           WHERE e.instID='".$_SESSION['usract']['id']."' AND endDate<=".time()." AND startDate>".(time()-(86400*365*1))." GROUP BY e.id,r.acctID ORDER BY e.startDate ASC"; #error_log($stq);
                           $stRes=processDB('query',$stq);
                           while($stRow=processDB('assoc',$stRes)){
                              if(empty($stRow['formID'])){
                                 print '<li><a href="'.prepActionLink(88,'form','href').'?'.base64_encode($stRow['eventID'].'|'.$stRow['instID'].'|'.$stRow['acctID']).'" style="color:#990000;" target="_blank">Complete The Student Teacher Eval For '.$stRow['stName'].'</a></li>';
                              }
                           }
                        } ?>
								</ul>
							</div>
                  <?php } //close LAC etc resource container 
							//if this user has attended any courses include this link - NOT needed for standard family participants
                     ob_start();
                     //4-3-25 - check for a course that is happening RIGHT NOW for this user, and include a sign in form link if so
                     if(!empty($_SESSION['masterPrefs']['onlineSignIn'])){
                        $curDate=strtotime("today");
                        $liveEvtQ="SELECT e.*,r.acctID FROM events e JOIN registrations r ON r.eventID=e.id AND r.acctID=".intval($_SESSION['usract']['id'])." 
                        WHERE e.startDate<=".$curDate." AND e.endDate>=".$curDate." AND e.deleted!=1 AND e.event_canceled!=1 AND r.deleted!=1 AND r.regCanceled!=1 AND r.regNoShow!=1;";
                        if($csRow=processDB('queryAssoc',$liveEvtQ)){
                           if(customVarSetup('onlineSignIn',$csRow)){
                              $fmURL=prepActionLink(customVarSetup('onlineForms','course_sign_in_out'),'form|_form_setup',"hrefAbs","").'?eid='.intval($csRow['id']);
                              print '<li><a style="color:#13812e;" href="'.$fmURL.'">Sign in/out form : '.$csRow['title'].'</a></li>';
                           }
                        }
                     }
                     $confClinicManuals=($ckRow['clinicReg'] && $ckRow['clinicManuals'] && customVarSetup('clinicManualsStart')<time()) || ($ckRow['confReg'] && $ckRow['confManuals'] && customVarSetup('conferenceManualsStart')<time())?1:0;
                     if($ckRow['asyncReg'] || $ckRow['asyncAttend']){ ?>
                        <li><a href="javascript:void(0);" onclick="openAcctOption('masAsync');"><?php print $viewPfx?'View ':''; ?>Self-paced courses</li><?php 
                     } if($ckRow['studentReg'] || $ckRow['studentAttend'] || $ckRow['lacOrInstructor'] || $ckRow['MNRI_class']=='Core Specialist' || $ckRow['online_training_all_access']){ ?>
                        <li><a href="javascript:void(0);" onclick="openAcctOption('masStats');"><?php print $viewPfx?'View ':''; ?>Transcripts, cert<span class="hide420">ificate</span>s, agreements &amp; uploads</a></li><?php
                     } if($ckRow['studentReg'] || $ckRow['studentAttend'] || $ckRow['lacOrInstructor'] || $ckRow['MNRI_class']=='Core Specialist' || $ckRow['online_training_all_access'] || $confClinicManuals){ ?>
                        <li><a href="javascript:void(0);" onclick="openAcctOption('masCoursework');"><?php print $viewPfx?'View ':''; ?>Manuals and coursework resources</a></li><?php 
                     } 

                     //6-24-25 - check for learning pods for this user and add My learning pods menu item if needed - either as a participant or instructor
                     $lpUserCt=processDB('queryRowCt',"SELECT `id` FROM `_table_relations` WHERE `tbl1`='_usracts' AND `row1`=".intval($_SESSION['usract']['id'])." AND `tbl2`='lpods'");
                     $lpInstCt=processDB('queryRowCt',"SELECT `id` FROM `events_setup` WHERE `lpInstructor`=".intval($_SESSION['usract']['id']));
                     if($lpUserCt>0||$lpInstCt>0){
                        ?><li><a href="javascript:openAcctOption('masLearningPods');">My learning pods</a></li><?php 
                     }

                     $eventResourceLinks=ob_get_clean();
                     if(!empty($eventResourceLinks)){ ?>
                        <div style="text-align:left;border:1px solid #d3d3d3;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:4px;">
                           <h5>MNRI Training Resources</h5>
                           <ul class="acctOverviewList"><?php print $eventResourceLinks; ?></ul>
                        </div>
                     <?php } ?>
                     <div style="text-align:left;border:1px solid #d3d3d3;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;">
                    <h5>Account Resources</h5>
				   <?php } //close masSites check ?>
					<ul class="acctOverviewList">
						<li><a href="javascript:void(0);" onclick="openAcctOption('profile');"><?php print $viewPfx?'View or modify ':''; ?><?php print $acctCorpPanel?($viewPfx?'p':'P').'ersonal':($viewPfx?'a':'A').'ccount'; ?> profile</a><?php 
						if(accessData('accountsShowID')){ print '<span class="acctOverviewUserID"> &nbsp;&#x203a;&nbsp; account id: '.$_SESSION['usract']['id'].'</span>'; } ?></li>
						<?php if($acctCorpPanel){ ?><li><a href="javascript:void(0);" onclick="openAcctOption('corp');"><?php print $viewPfx?'View or modify p':'P'; ?>rofessional profile</a></li><?php } ?>
						<?php if($masSite){ 
							#if($ckRow['clientAttend']||$ckRow['clientReg']||$ckRow['clientRecord']){
							?><li><a href="javascript:void(0);" onclick="openAcctOption('masClients');"><?php print $viewPfx?'Add or modify a':'A'; ?>ssessment clients</a></li><?php 
							#}
							if(customVarSetup('aptcalLive')){ 
								$aptClient=processDB("queryRowCt","SELECT `id` FROM `apts_made` WHERE `acctID`='".$_SESSION['usract']['id']."' LIMIT 1")>0?1:0;
								#$aptCIT=(!$_SESSION['usract']['MNRI_instructor'] || $_SESSION['usract']['no_instructor_appts']) && (strpos($ckRow['MNRI_class'],'Level')!==false || $ckRow['MNRI_class']=='Core Specialist')?1:0;
								if($aptClient/*||$aptCIT*/){
									?><li><a href="javascript:openAcctOption('masAppts');"><?php 
									print $viewPfx?'Add or modify ':''; ?>MNRI client appointments</a></li><?php 
								}
							}
                     //3-2-26 - check for active online screening purchase OR any previous submissions
                     $prchCt=processDB('queryRowCt',"SELECT `id` FROM `_estore_transactions` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `items` LIKE '%SCRN%' AND `deleted`=0 AND `submitDate`>=".(strtotime('- '.intval($_SESSION['masterPrefs']['screenAccessDays']).' days',time())));
                     $scrnCt=processDB('queryRowCt',"SELECT `id` FROM `screening` WHERE `acctID`='".$_SESSION['usract']['id']."'");
                     if($prchCt||$scrnCt){
                        ?><li><a class="masAcctBtn2" href="javascript:openAcctOption('masScreen');">Masgutova Reflex Screening</a></li><?php 
                     }
						} //close masSite
						//add form links if available
						if($_SESSION['sitePanels']['_form_setup']){
							if(accessData('formBuilderUserAcctAssoc')){
								#@$fuRes=processDB('query',"SELECT `acctID`,`formID` FROM `_form_data` WHERE `acctID`='".$_SESSION['usract']['id']."' ORDER BY `id` DESC");
								$fuQ="SELECT _form_data.acctID, _form_data.formID, _form_setup.userAcctSubShow FROM _form_data JOIN _form_setup ON _form_setup.id=_form_data.formID ".
								"WHERE _form_setup.userAcctSubShow='1' AND _form_data.acctID='".$_SESSION['usract']['id']."' ORDER BY _form_data.id DESC";#error_log($fuQ);
								@$fuRes=processDB('query',$fuQ);
								#if(accessData('formBuilderQuizOpts')){ //check for submitted quizzes if available
								#	@$fuQuiz=processDB('queryRowCt',("SELECT _form_data.id, _form_setup.id as fsID FROM _form_data JOIN _form_setup ON _form_data.formID=_form_setup.id WHERE _form_data.acctID='".$_SESSION['usract']['id']."' AND _form_setup.quiz='1' LIMIT 1"));
								#}
								if(@processDB('rowCt',$fuRes)>0){ ?><li><a href="javascript:void(0);" onclick="openAcctOption('formsAcct');"><?php print $viewPfx?'View c':'C'; ?>ompleted / draft forms<?php /*if($fuQuiz){ ?> and tests<?php }*/ ?></a></li><?php }
							}
							if(accessData('formBuilderUserAcctAssoc') && !accessData('formBuilderUserAcctAssocNoList')){
								$fpRes=processDB('query',"SELECT `id`,`action`,`title`,`lookupURL` FROM `_form_setup` WHERE `userAcctShow`='1' ORDER BY `dispOrder`+0 ASC, `id` ASC");
								if(processDB('rowCt',$fpRes)>1){ ?> 	
									<li><a href="javascript:void(0);" onclick="openAcctOption('formsList');"><?php #print $viewPfx?'View a':'A'; ?>View all available forms</a></li>
								<?php }else{
									while(@$fpRow=processDB('assoc',$fpRes)){
										$pgURL=prepActionLink($fpRow['id'],$fpRow['action'],"href",($fpRow['lookupURL']?$fpRow['lookupURL']:$fpRow['title']));
										print '<li><a href="'.$pgURL.'">'.ucfirst(strtolower($fpRow['title'])).'</a></li>'; 
									}
								}
							}
						} ?>
						<?php if((accessData('accountsFiles') && $_SESSION['usract']['documents']) || ($masSite && ($_SESSION['usract']['documents_watermark']||$_SESSION['usract']['permLibFiles']))){ ?>
                     <li><a href="javascript:void(0);" onclick="openAcctOption('documents');"><?php print $viewPfx?'View a':'A'; ?>ccount<?php #print $masSite?'/assessment':''; ?> documents</a></li>
						<?php } if($masSite){
							acctDispVideos($_SESSION['usract']['id'],$_SESSION['usract'],'js',0,'all',1); //update account session with all available videos
							if($_SESSION['usract']['allAcctVideos']){ ?><li><a href="javascript:void(0);" onclick="openAcctOption('masVids');"><?php print $viewPfx?'View a':'A'; ?>ccount videos</a></li><?php } 
							/*if(acctYumpuLinks($_SESSION['usract']['id'],$_SESSION['usract'])){ ?><li><a href="javascript:void(0);" onclick="openAcctOption('masYumpu');"><?php print $viewPfx?'View o':'O'; ?>nline materials</a></li><?php } */
							/*if(acctYumpuLinks($_SESSION['usract']['id'],$_SESSION['usract'],'',1)){ ?><li><a href="javascript:void(0);" onclick="openAcctOption('masYumpu');"><?php print $viewPfx?'View o':'O'; ?>nline documents</a></li><?php } */
							?><li><a href="javascript:void(0);" onclick="openAcctOption('masReg');"><?php print $viewPfx?'View e':'E'; ?>vent registrations</a></li><?php 
						} //close masSite ?>
						<?php if(accessData('txnUserAccts')){ //if ecommerce transactions are in effect, show appropriate account options based on the type of ecommerce
							//show saved payment update if available - if regular payment data is NOT being stored locally or in gateway, we're only updating recurring payments
							if(!accessData('accountHideTxnHistory') && (accessData('eDonationsActive') || accessData('estoreActive'))){ ?>
                      <li><a href="javascript:void(0);" onclick="openAcctOption('orders');"><?php 
							print (accessData('accountTxnTitle')?accessData('accountTxnTitle'):($viewPfx?'View ':'').(accessData('eDonationsActive') && accessData('eDonationsRecurring')?
							($viewPfx?'h':'H').'istory / manage recurring payments':/*(accessData('eDonationsActive')?*/($viewPfx?'t':'T').'ransaction'/*:'purchase')*/.' history')); ?></a></li>
                     <?php } if(accessData('accountEstoreItemAssoc')){ ?>
							<li><a href="javascript:void(0);" onclick="openAcctOption('items');"><?php print $viewPfx?'View p':'P'; ?>urchased items</a></li>
                     <?php } //JSD white label site setup
                     if(!empty($_SESSION['masterPrefs']['whiteLabelURL'])&&$_SESSION['masterPrefs']['whiteLabelCustom']=='yes'){ ?>
                        <li><a href="javascript:void(0);" onclick="openAcctOption('whitelabel');">Customize client website</a></li>
                     <?php } 
                     if(accessData('accountMemberships') && accessData('accountMembershipLoginPage') && ($acctPrefs['memDevMode']!='yes' || $_SESSION['showDevSite']==1) && ($_SESSION['usract']['memActive']||!accessData('accountMembershipLoginPageActiveOnly'))){ ?>
							<li><a href="<?php print accessData('accountMembershipLoginPage'); ?>"><?php print ($_SESSION['usract']['memActive']?'Open ':'Subscribe to ').accessData('accountMembershipTitle'); ?></a></li>
                     <?php } if(accessData('accountMessagingSystem')){ ?><li><a href="javascript:void(0);" onclick="openAcctOption('messages');"><?php print accessData('accountMessagingSystem'); //3-14-23 DBH ?></a></li>
                     <?php } if((accessData('pmtFreqActive') && accessData('estoreSetup','itemAutoReorderOption')) || (accessData('accountMemberships') && strpos(accessData('accountMembershipRenewalType'),'auto')!==false)){ 
                         if(table_exists('_estore_subscriptions') && processDB('queryRowCt',"SELECT `id` FROM `_estore_subscriptions` WHERE `acctID`='".$_SESSION['usract']['id']."' LIMIT 1")>0){ ?>
							<li><a href="javascript:void(0);" onclick="openAcctOption('subscriptions');">Update or cancel subscriptions</a></li>
                     <?php }} if(accessData('accountPmtDataUpdate') || ($_SESSION['usract']['memAutoRenewID'] && $_SESSION['usract']['memAutoRenewActive'] && $_SESSION['usract']['memAutoRenewMethod'])){  ?>
							<li><a href="javascript:void(0);" onclick="openAcctOption('pmtData');"><?php
                        if($_SESSION['usract']['memAutoRenewActive']){ ?>Update or cancel <?php print accessData('accountMembershipTitleShort')?strtolower(accessData('accountMembershipTitleShort')):'membership'; }else{ 
                        ?>Update <?php if((!accessData('saveUserPmtData') && !accessData('gatewayUserPmtData')) || $_SESSION['usract']['memAutoRenewActive']){print ' recurring';} ?> payment<?php 
							   print !$_SESSION['usract']['memAutoRenewActive'] && accessData('accountPmtDataUpdate')?' information':'s'; } ?></a></li>
							<?php } if(accessData('eDonationsActive') && !accessData('estoreActive') && accessData('eDonationsPageURL')){ ?>
                     <li><a href="<?php print accessData('eDonationsPageURL'); ?>">Make a new donation</a></li>
                     <?php } if(accessData('estoreActive') && accessData('accountWishList')){ ?>
                     <li><a href="javascript:void(0);" onclick="openAcctOption('wishList');"><?php print $viewPfx?'View w':'W'; ?>ish list items</a></li>
                     <?php } ?>
						<?php } if((accessData('eDonationsActive') || accessData('estoreActive')) && @$_SESSION['cart']['itemCount']>0){ ?>
							<li><a href="/estore-cart">View cart (<?php print $_SESSION['cart']['itemCount']; ?> items)</a></li>
						<?php } /*end ecommerce txn actions*/ 
						#errorLogArray($_SESSION['usract']);
						if($_SESSION['usract']['loginPages']){
							//if a single login page is available, show direct link to that page, if multiple pages are available, show links login pages account panel
							$rRes=processDB('query',"SELECT * FROM `_page_setup` WHERE `loginReq`='1' AND `approved`='1'".(accessData('accountLoginPagesUnlistedOpt')?" AND `acctTitle`!=''":"")." ORDER BY `pageOrder`!='STAND ALONE' DESC, `pageOrder`+0 ASC"); //4-29-21 - MAS unlisted opt
							$pgCt=processDB('rowCt',$rRes);
							if(!accessData('accountLoginPagesForceSubpage') && ($pgCt==1 || $_SESSION['sitePanels']['_usracts']['loginPagesAcctDirectLinks'])){
								while($rRow=processDB('assoc',$rRes)){ print '<li><a href="'.prepActionLink($rRow['id'],'page','href').'">'.($rRow['acctTitle']?$rRow['acctTitle']:$rRow['title']).'</a></li>';}
							}elseif($pgCt>=1){ ?><li><a href="javascript:void(0);" onclick="openAcctOption('loginPages');"><?php 
								print accessData('accountLoginPagesTitle')?accessData('accountLoginPagesTitle'):($viewPfx?'View m':'M').'embers-only pages'; ?></a></li><?php 
							}
						} 
						if($masSite){ ?>
							<li><a href="javascript:void(0);" onclick="openAcctOption('masCourseAlerts');">Upcoming course alerts</a></li>
						<?php }
						//CSC ONLY OPTIONS
						if(strpos($_SERVER['HTTP_HOST'],'cscshelter')!==false||strpos($_SERVER['HTTP_HOST'],'cebushelter')!==false){ ?>
                     <li><a href="javascript:void(0);" onclick="openAcctOption('tripinfo');">CSC visit information</a></li>
						   <!--<li><a href="javascript:void(0);" onclick="openAcctOption('infopages');">Required/recommended reading</a></li>-->
                  <?php } //END CSC ONLY OPTIONS
						//CGA CUSTOM OPTIONS
						if(strpos($_SERVER['HTTP_HOST'],'cleangrid')!==false){ ?>
                     <li><a href="javascript:void(0);" onclick="openAcctOption('workingGroups');">Working Group Subscriptions</a></li>
                  <?php } //END CGA ONLY OPTIONS ?>
						<?php }  // close !accessData('accountHeaderLogout')
						 	if(!accessData('accountLoginPagesOnly')&&!accessData('accountHeaderLogout')){ ?><li><?php } if(!accessData('accountHeaderLogout')){ ?>
                        <a href="javascript:void(0);"<?php if(accessData('accountLoginPagesOnly')){ ?> class="cssBtn1"<?php } ?> onclick="processAcctOption('logout');">Logout</a><?php }
							if(!accessData('accountLoginPagesOnly')){if(!accessData('accountHeaderLogout')){ ?></li><?php } ?>
					</ul>
					<?php if($masSite){ ?></div><?php } //close section dividers added for MAS sites ?>
					<?php } //what is this closing?
					if($masSite){ 
						//show a downloadable record of registration cancellations where the event was cancelled - setup for COVID-19
						if($cDocAlertDates=customVarSetup('acctCancelAlertDates')){ $eventCt=0;
							$cdQ="SELECT registrations.acctID, events.id FROM events JOIN registrations ON registrations.eventID=events.id ".
							"WHERE registrations.acctID='".intval($_SESSION['usract']['id'])."' AND events.event_canceled='1' AND events.startDate>='".intval($cDocAlertDates[0])."' AND events.endDate<='".intval($cDocAlertDates[1])."' AND events.type='course' AND events.onlineEvent!='1'";
							#error_log($cdQ);
							@$eventCt=processDB('queryRowCt',($cdQ));
							if($eventCt>0){ ?>
								<div style="text-align:left;border:1px solid #e3c3c2;background:#ffe9e9;border-radius:3px;padding:7px 16px 0px 16px;margin-top:4px;" class="masAcctUpdates">
									<h5>Event Cancellation Documentation</h5>
									<p><a href="/content/templates/event_cancellation_notice.php?rt=pdf&p=inline&uid=<?php print intval($_SESSION['usract']['id']); ?>" target="_blank"  
									style="text-decoration:underline;">Click here</a> to download documentation showing the course<?php print $eventCt>1?'s':''; ?> you had registered to attend <?php print $eventCt>1?'were':'was'; ?> 
									cancelled due to the Coronavirus pandemic. We are providing this documentation in the event that your licensing or professional association requires a record of your planned continuing education prior to the pandemic.</p>
								</div>
							<?php }
						} ?>
						<div style="text-align:left;border:1px solid #d3d3d3;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;margin-top:4px;" class="masAcctUpdates">
							<h5>Account Updates</h5>
							<ul class="acctOverviewList"><li><a href="<?php print prepActionLink(58,'form','href'); ?>"  style="font-size:1em;color:#0193de;">Update missing course or conference attendance</a></li></ul>
							<?php print checkLACagmtDue($_SESSION['usract']['id']); //if any upcoming event LAC agreements are outstanding, show link here ?>
							<?php print checkPostCourseDue($_SESSION['usract']['id']); //if any course evaluations or assessments are outstanding before attendance credit is given, show links to those evals here ?>
						</div>
					<?php } //close masSite
					
					//if the membership system is in use, show the membership status and renewal button if needed - setup at the top so any membership status variables would be available for use in the menu options above (MAS 10-25-23)
					if(accessData('accountMemberships') && ($acctPrefs['memDevMode']!='yes' || $_SESSION['showDevSite']==1)){print $memStatus;}
					//show custom home screen message if one is available
					if($acctPrefs['acctHomeMsg']){print '<div class="acctStatusBarMsg acctHomeMsg">'.str_replace("\n",'<br class="hide479" />',$acctPrefs['acctHomeMsg']).'</div>';}
					?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='overview'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
            
            <!--JSD WHITE LABEL CLIENT SITE OPTS-->
            <div id="whitelabelGroup" class="acctGroup" style="display:none;">
					<?php if($ajax && $rt=='whitelabel'){ob_start();} ?>
					<input type="hidden" name="whitelabelTitle" id="whitelabelTitle" value="Client Website" />
               <?php 
					$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					$uRow=processDB('assoc',$uRes);
					$wlUrlBase='https://'.$_SESSION['masterPrefs']['whiteLabelURL'].'/';
					$wlDefURL=urlencode(base64_encode($_SESSION['usract']['id'].'|u')); //if no custom URL has been entered, create a base64 string based on current acct ID (padded for length)
					$wlUrlUser=$uRow['whiteLabelURL']?$uRow['whiteLabelURL']:$wlDefURL;
					$wlEmail=decryptData(accessData('encstr'),($uRow['whiteLabelEml']?$uRow['whiteLabelEml']:$uRow['eAdd']));
					$wlCats=array();
					if($uRow['whiteLabelCats']){
						$wlCatsData=explode(',',$uRow['whiteLabelCats']);
						foreach($wlCatsData as $wlCatData){
							$wlCatData=explode('|',$wlCatData);
							$wlCatID=array_shift($wlCatData);
							$wlCats['ucat_'.$wlCatID]=$wlCatData;
						}
					}
					$wlProds=$uRow['whiteLabelProds']; ?>
					<input type="hidden" name="whitelabelDefURL" id="whitelabelDefURL" value="<?php print $wlDefURL; ?>" />
					<div id="whitelabelStatusBar" class="acctStatusBar">
                  <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                  Customize your personal client website
               </div>
               <p style="margin-bottom:15px;padding-bottom:15px;border-bottom:1px dotted #ccc;">Use the controls below to customize your personal client website.<br />
               This website allows your clients to view our designs on a site branded with your logo.<br /> 
               Your clients can make template selections and easily send their selections directly to you.</p>
                    
               <table border="0" cellpadding="7" cellspacing="0" width="100%" style="line-height:normal;">
                  <tr>
                  <td width="22%" align="right" style="white-space:nowrap;">Your custom URL:</td>
                  <td width="78%" align="left">
                     <div id="wlURL_disp">
                        <a id="wlURL_link" href="<?php print $wlUrlBase.$wlUrlUser; ?>" target="_blank" class="bold"><?php print $wlUrlBase.$wlUrlUser; ?></a><a href="javascript:void(0);" onclick="toggleWhiteLabelURL('edit',0);" class="whitelabelBtns">Edit URL</a>
                        </div>
                        <div id="wlURL_edit" style="display:none;">
                        <span class="bold"><?php print $wlUrlBase; ?></span><input 
                           type="text" name="whitelabel_url" id="whitelabel_url" value="<?php print $wlUrlUser; ?>" class="acInput" style="width:140px;" /><a 
                        href="javascript:void(0);" onclick="toggleWhiteLabelURL('display',1);processAcctOption('whitelabel');" class="whitelabelBtns">Update URL</a>
                        </div>
                  </td>
                  </tr><tr id="wlURL_edited_note" style="display:none;">
                  <td style="padding-top:0px;">&nbsp;</td>
                  <td align="left" style="padding-top:0px;color:#660000;">* Click <em>Save Customization</em>
                     <!--<a href="javascript:void(0);" onclick="processAcctOption('whitelabel');" style="font-style:italic;">Save Customization</a>--> to activate your updated URL *<br />* The system may slightly modify your URL once it is saved *</td>
                  </tr><tr>
                  <td align="right" valign="top" style="padding-top:9px;white-space:nowrap;">Your custom Logo:<!--<div class="titleNote">Brand your client site with your logo</div>--></td>
                  <td align="left" valign="top" style="padding-top:9px;">
                     <div id="whitelabelImgThumb">
                        <?php if($uRow['whiteLabelImg']){print imageOutput(array('outputFolder'=>'white_label_logo','src'=>$uRow['whiteLabelImg'],'maxW'=>200,'maxH'=>150,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0));} ?>
                     </div>
                     <input type="hidden" name="whitelabel_img" id="whitelabel_img" value="<?php print $uRow['whiteLabelImg']; ?>" />
                     <iframe style="height:22px;width:195px;margin:0px;padding:0px;background:##f4f8ea;" scrolling="no" frameborder="0" src="/content/pages/account-upload.php"></iframe>
                     <script type="text/javascript">
                        function acctShowUploadedImg(imgPath,imgW,imgH){
                           $("#whitelabel_img").val(imgPath);
                           $("#whitelabelImgThumb").html('<img src="'+imgPath+'" alt="logo" style="margin:0px;" />');
                        }
                  
                        var wlBaseURL="<?php print $wlUrlBase; ?>";
                  
                        function toggleWhiteLabelURL(dir,showNote){
                           //$("#wlURL_edited_note").css('display',showNote==1?'':'none');
                           if(dir=='display'){
                              wlNewURL=wlBaseURL+$("#whitelabel_url").val();
                              $("#wlURL_link").attr('href',wlNewURL).html(wlNewURL);
                              $("#wlURL_disp").css('display','block');
                              $("#wlURL_edit").css('display','none');
                           }else{
                              $("#wlURL_disp").css('display','none');
                              $("#wlURL_edit").css('display','block');
                           }
                        }

                        function whiteLabelCatToggle(cCt){
                           ckd=$("#ucat_"+cCt).prop('checked');
                           //toggle cat label style
                           $("#ucat_"+cCt+"_label").addClass((ckd?'whiteLabelCatLive':'whiteLabelCat'));
                           $("#ucat_"+cCt+"_label").removeClass((ckd?'whiteLabelCat':'whiteLabelCatLive'));
                           //toggle subcat checkboxes div display
                           $("#ucat_"+cCt+"_subs").css('display',(ckd?'block':'none'));
                           //check or uncheck all subcat checkboxes
                           $("#ucat_"+cCt+"_subs").find(':checkbox').each(function(){$(this).prop('checked',ckd)}); 
                           //toggle subcat label style
                           $("#ucat_"+cCt+"_subs").find('label').each(function(){
                              $(this).addClass((ckd?'whiteLabelSubCatLive':'whiteLabelSubCat'));
                              $(this).removeClass((ckd?'whiteLabelSubCat':'whiteLabelSubCatLive'));
                           }); 
                        }

                        function whiteLabelSubCatToggle(cSubID){
                           ckd=$("#ucat_"+cSubID).prop('checked');
                           $("#ucat_"+cSubID+"_label").addClass((ckd?'whiteLabelSubCatLive':'whiteLabelSubCat'));
                           $("#ucat_"+cSubID+"_label").removeClass((ckd?'whiteLabelSubCat':'whiteLabelSubCatLive'));
                        }

								function whiteLabelCatSelUpdate(){
									$("#whiteLabel_cats_div").css('display',($("#whiteLabel_cats").val()=='all'?'none':'block'));
								}
                     </script>
                  </td>
                  </tr><tr>
                  <td align="right" style="line-height:normal;white-space:nowrap;">Email address to receive&nbsp;<br />client template selections:</td>
                  <td align="left"><input type="text" name="whitelabel_email" id="whitelabel_email" value="<?php 
                  print $wlEmail; ?>" class="acInput" /></td>
                  </tr><tr>
                  <td align="right" style="line-height:normal;white-space:nowrap;" valign="top">Categories to Display:</td>
                  <td align="left">
                     <div style="padding-bottom:6px;"><select id="whiteLabel_cats" onchange="whiteLabelCatSelUpdate();">
                        <option value="all"<?php print !$wlCats?' selected':''; ?>>All Categories</option>
                        <option value="select"<?php print $wlCats?' selected':''; ?>>Select Categories</option>
                        </select></div>
							<div id="whiteLabel_cats_div" style="display:<?php print !$wlCats?'none':'block'; ?>;"><?php $ctCt=0;
                        $ctRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items' AND `toggle`='1' AND `approved`='1' ORDER BY `dispOrder` ASC");
                        while($ctRow=processDB('assoc',$ctRes)){ $ctCt++;
                           print '<div><input type="checkbox" name="ucat_'.$ctCt.'" id="ucat_'.$ctCt.'" value="'.$ctRow['id'].'" onchange="whiteLabelCatToggle('.$ctCt.');"'.
								   (array_key_exists('ucat_'.$ctRow['id'],$wlCats)?' checked':'').' /> <label id="ucat_'.$ctCt.'_label" for="ucat_'.$ctCt.'" class="'.
								   (array_key_exists('ucat_'.$ctRow['id'],$wlCats)?'whiteLabelCatLive':'whiteLabelCat').'">'.$ctRow['title'].'</label></div>';
                           ### setup subcats selection ##
                           $subCatOpts=array();
                           $scQry="SELECT DISTINCT `subcategory` FROM `_estore_items` WHERE (`category`='".$ctRow['id']."'".
                           ($_SESSION['masterPrefs']['shopSecondaryCats']?" OR `addlCats`='".$ctRow['id']."' OR `addlCats` LIKE '%|".$ctRow['id']."' OR `addlCats` LIKE '%|".$ctRow['id']."~%'":"").
                           ") AND `approved`='1' AND `subcategory`!='' ORDER BY `subcategory` ASC"; #error_log($scQry);
                           $subCatRes=processDB('query',$scQry); $ctCtSub=0;
                           while($subCatRow=processDB('assoc',$subCatRes)){
                              $curSubCats=explode(',',$subCatRow['subcategory']); foreach($curSubCats as $curSubCat){if(!in_array($curSubCat,$subCatOpts)){$subCatOpts[]=$curSubCat;}}
                           }
                           if(count($subCatOpts)>0){
                              print '<div id="ucat_'.$ctCt.'_subs" style="display:'.(array_key_exists('ucat_'.$ctRow['id'],$wlCats)?'block':'none').';">';
                              foreach($subCatOpts as $subCatOpt){ $ctCtSub++;
                                 print '<div class="whiteLabelSubCatDiv"><input type="checkbox" name="ucat_'.$ctCt.'_'.$ctCtSub.'" id="ucat_'.$ctCt.'_'.$ctCtSub.'" value="'.$subCatOpt.'"'.
                                 ($wlCats['ucat_'.$ctRow['id']] && in_array($subCatOpt,$wlCats['ucat_'.$ctRow['id']])?' checked':'').' onchange="whiteLabelSubCatToggle(\''.$ctCt.'_'.$ctCtSub.'\');" /> <label 
                                 id="ucat_'.$ctCt.'_'.$ctCtSub.'_label" for="ucat_'.$ctCt.'_'.$ctCtSub.'" class="'.
                                 ($wlCats['ucat_'.$ctRow['id']] && in_array($subCatOpt,$wlCats['ucat_'.$ctRow['id']])?'whiteLabelSubCatLive':'whiteLabelSubCat').'">'.$subCatOpt.'</label></div>';
                              }
                              print '</div>';
                           }
                        } ?>
                     </div>
                  </td>
                  </tr><tr>
                  <td align="right" style="line-height:normal;white-space:nowrap;" valign="top">Products to Display:</td>
                  <td align="left">
                     <select id="whitelabel_prods"><?php
                        $wlProdsAr=array(
                           'all_current'=>"All current products",
                           'all_current_retired'=>"All current products + retired products I've purchased",
                           'purchased_current'=>"Only current products I've purchased",
                           'purchased_current_retired'=>"Only current + retired products I've purchased"
                        );
                        foreach($wlProdsAr as $v => $t){
                           print '<option value="'.$v.'"'.($wlProds==$v?' selected':'').'>'.$t.'</option>';
                        } ?>
                     </select>
                  </td>
                  </tr>
               </table>
               <div id="whitelabelBtn" class="acctBtnDiv2">
                  <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2"><span class="cssBtnArrow">&#x2039;</span> Back</a>
                  <a href="javascript:void(0);" onclick="processAcctOption('whitelabel');" class="cssBtn1">Save Customization <span class="cssBtnArrow">&#x203a;</span></a>
               </div>
					<?php if($ajax && $rt=='whitelabel'){$ajaxHTML=ob_get_clean();} ?>
				</div>
            <!--/JSD WHITE LABEL CLIENT SITE OPTS-->
                
                <!--CSC ACCOUNT OPTS -->
              	<div id="tripinfoGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='tripinfo'){ob_start(); ?>
					<input type="hidden" name="tripinfoTitle" id="tripinfoTitle" value="CSC Visit Information" />
                    <div id="tripinfoStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Please complete the following information<br />if you are planning a visit to CSC
                    </div>
                    <?php
						@$uRes=processDB('query',"SELECT `tripstart`,`tripinfo`,`infopages` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
						@$uRow=processDB('assoc',$uRes);
						$tripInfo=$uRow['tripinfo']?unserialize($uRow['tripinfo'],['allowed_classes'=>false]):array();
						$infoPages=$uRow['infopages']?unserialize($uRow['infopages'],['allowed_classes'=>false]):array();
                    ?>
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
                        <tr>
                        <td width="30%" align="right" style="padding-left:15px;">Arrival in Cebu:</td>
                        <td width="70%" align="left">
                        <span id="dateDisp_arrival" style="color:#0b4806;"><?php if($tripInfo['arrival']){print date("m/d/Y",$tripInfo['arrival']).'&nbsp;&nbsp;';} ?></span><input 
                        type="hidden" name="tripinfo_arrival" id="tripinfo_arrival" value="<?php if($tripInfo['arrival']){print date("m/d/Y",$tripInfo['arrival']);} ?>" />
                        <span id="dateReset_arrival" style="visibility:<?php print $tripInfo['arrival']?'visible':'hidden'; ?>;">&nbsp;<a 
                        href="javascript:void(0);" onclick="$('#tripinfo_arrival').val('');$('#dateDisp_arrival').html('');$('#dateReset_arrival').css('visibility','hidden');">clear date</a></span>
                        <script type="text/javascript">
                        $(function(){
                            $("#tripinfo_arrival").datepicker({
                                showOn: "button",
                                buttonImage: "/_images/shared/icon-calendar.gif",
                                buttonImageOnly: true,
                                onSelect: function(dateText, inst) {$("#dateDisp_arrival").html(dateText+'&nbsp;&nbsp;');$("#dateReset_arrival").css('visibility','visible');},
                                //buttonText: "Select Date",
                                showAnim: "fadeIn",
                                autoSize: true
                            });
                        });
                        </script>
                       	</td>
                        </tr><tr>
                        <td align="right" style="padding-left:15px;padding-bottom:8px;">Departure from Cebu:</td>
                        <td align="left" style="padding-bottom:8px;">
                        <span id="dateDisp_departure" style="color:#0b4806;"><?php if($tripInfo['departure']){print date("m/d/Y",$tripInfo['departure']).'&nbsp;&nbsp;';} ?></span><input 
                        type="hidden" name="tripinfo_departure" id="tripinfo_departure" value="<?php if($tripInfo['departure']){print date("m/d/Y",$tripInfo['departure']);} ?>" />
                        <span id="dateReset_departure" style="visibility:<?php print $tripInfo['departure']?'visible':'hidden'; ?>;">&nbsp;<a 
                        href="javascript:void(0);" onclick="$('#tripinfo_departure').val('');$('#dateDisp_departure').html('');$('#dateReset_departure').css('visibility','hidden');">clear date</a></span>
                        <script type="text/javascript">
                        $(function(){
                            $("#tripinfo_departure").datepicker({
                                showOn: "button",
                                buttonImage: "/_images/shared/icon-calendar.gif",
                                buttonImageOnly: true,
                                onSelect: function(dateText, inst) {$("#dateDisp_departure").html(dateText+'&nbsp;&nbsp;');$("#dateReset_departure").css('visibility','visible');},
                                //buttonText: "Select Date",
                                showAnim: "fadeIn",
                                autoSize: true
                            });
                        });
                        </script>
                        </td>
                        </tr><tr>
                        <td align="right" valign="top"><input type="checkbox" name="tripinfo_formerRes" id="tripinfo_formerRes" value="1" <?php print $tripInfo['formerRes']?' checked':''; ?> /></td>
                        <td align="left" valign="top" style="padding-bottom:8px;"><label for="tripinfo_formerRes">I am a former resident of the Children's Shelter of Cebu</label></td>
                        </tr><tr>
                        <td align="right" valign="top"><input type="checkbox" name="tripinfo_cscContactCk" id="tripinfo_cscContactCk" value="1" onchange="toggleCscContactAlert();" <?php print $tripInfo['cscContact']?' checked':''; ?> /></td>
                        <td align="left" valign="top" style="padding-bottom:8px;"><label for="tripinfo_cscContactCk">I have been in contact with a CSC employee about my trip</label>
                        <div id="cscContact_input" style="padding-top:3px;display:<?php print $tripInfo['cscContact']?'block':'none'; ?>;">
                        	<span style="font-size:.8em;line-height:1.2em;color:#990000;">* I've talked to:</span><br /><input type="text" name="tripinfo_cscContact" id="tripinfo_cscContact" value="<?php print $tripInfo['cscContact']; ?>" class="acInput" style="margin-left:6px;" />
                        </div>
                        <script type="text/javascript">
							function toggleCscContactAlert(){
								$("#cscContact_input").css('display',$("#tripinfo_cscContactCk").prop('checked')==true?'block':'none');
							}
						</script>
                        </td>
                        </tr><tr>
                        <td align="right" valign="top"><input type="checkbox" name="tripinfo_weekPlus" id="tripinfo_weekPlus" value="1" onchange="toggleWeekPlusAlert();" <?php print $tripInfo['weekPlus']?' checked':''; ?> /></td>
                        <td align="left" valign="top" style="padding-bottom:15px;"><label for="tripinfo_weekPlus">I will be employed or volunteering at CSC for a week or more</label>
                        <div id="weekPlus_alert" style="font-size:.8em;line-height:normal;color:#990000;display:<?php print $tripInfo['weekPlus']?'block':'none'; ?>;">
                        	* If you have not already done so, you must complete a Field Application before arriving in Cebu. <strong>Please use your user account email address in this form.</strong></span>
                        	<div style="padding-top:5px;font-size:.8em;line-height:1.2em;"><a href="/forms/field-application" target="_blank">&#x203a; Click here to access this application form</a></div>
                        </div>
                        <script type="text/javascript">
							function toggleWeekPlusAlert(){
								$("#weekPlus_alert").css('display',$("#tripinfo_weekPlus").prop('checked')==true?'block':'none');
							}
						</script>
                        </td>
                        </tr><tr style="background:#f8f5f4;">
                        <td align="right" style="border:1px solid #ddd7d6;border-right:none;border-bottom:none;">&nbsp;</td>
						<td align="left" style="border:1px solid #ddd7d6;border-left:none;border-bottom:none;font-size:.8em;line-height:1.2em;color:#671300;padding:10px 15px 15px 3px;">
                        <strong>Travelers Insurance Requirement:</strong><br />If you will be on site at the Children&rsquo;s Shelter of Cebu for more than 3 days or riding in any CSC vehicles, 
                        we require you to have Travel Insurance that provides you at least $10,000 in emergency medical coverage and $50,000 for emergency medical evacuation. This is meant to protect you and CSC. 
                        While it adds to the cost of your trip and we hope you don&rsquo;t need it, this is a wise addition to your adventure in Cebu. The risks are too high not to be covered.</td>
						</tr><tr style="background:#f8f5f4;">
                        <td align="right" style="border-left:1px solid #ddd7d6;padding-left:15px;">Insurance Provider:</td>
						<td align="left" style="border-right:1px solid #ddd7d6;"><input type="text" name="tripinfo_insurer" id="tripinfo_insurer" value="<?php print $tripInfo['insurer']; ?>" class="acInput" /></td>
						</tr><tr style="background:#f8f5f4;">
                        <td align="right" style="padding-bottom:12px;padding-left:15px;border:1px solid #ddd7d6;border-right:none;border-top:none;">Ins. Policy Number:</td>
						<td align="left" style="padding-bottom:12px;border:1px solid #ddd7d6;border-left:none;border-top:none;"><input type="text" name="tripinfo_policy" id="tripinfo_policy" value="<?php print $tripInfo['policy']; ?>" class="acInput" /></td>
						</tr><tr>
                        <!--<td style="padding:0px;"><img src="/_images/shared/spacer.gif" width="1" heigh="1" /></td><td style="padding:0px;"><img src="/_images/shared/spacer.gif" width="1" heigh="1" /></td>-->
                        <td></td><td></td>
                        </tr><tr style="background:#f8f5f4;">
                        <td align="right" style="border:1px solid #ddd7d6;border-right:none;border-bottom:none;">&nbsp;</td>
						<td align="left" style="border:1px solid #ddd7d6;border-left:none;border-bottom:none;font-size:.8em;line-height:1.2em;color:#671300;padding:10px 15px 15px 3px;">
                        <strong>Required &amp; Recommended Reading:</strong><br /><em>All CSC visitors are expected to read the following information before coming to Cebu.</em>
						Even if you have visited before, are a relative of a staff member or are a generous contributor who makes CSC possible, your commitment to review this information will improve your visit for all involved. 
                        Thanks and we look forward to seeing you in Cebu!</td>
						</tr><tr style="background:#f8f5f4;">
                        <?php @$iRes=processDB('query',"SELECT * FROM `infopages` WHERE `userAcct`='1' AND `approved`='1' ORDER BY `dispOrder`+0 ASC"); ?>
                        <td align="right" valign="top" style="padding-bottom:12px;padding-left:15px;border:1px solid #ddd7d6;border-right:none;border-top:none;">
                        Required Reading:<br /><span style="color:#8c3100;">&nbsp;<span id="infopages_complete"><?php print count($infoPages).'</span> of '.@processDB('rowCt',$iRes); ?> complete</span></td>
                        <td align="left" style="padding-bottom:12px;border:1px solid #ddd7d6;border-left:none;border-top:none;">
                        	<!--<span style="background:#ffce72;color:#300900;">&nbsp;2 of 10 complete&nbsp;</span> <a href="#">&#x203a; View required reading</a>-->
                        	<ul style="margin-top:0px;">
                            	<?php 
								while(@$iRow=processDB('assoc',$iRes)){
									#print '<li style="margin:0px;padding:0px;list-style-image:url(/_images/shared/icon_'.(@in_array($iRow['id'],$infoPages)?'checkLg':(!$iRow['eSignReq']?'circle_gray':'alert_circle')).'.png);" id="infopage_'.$iRow['id'].'"><a 
									#href="javascript:void(0);" onclick="openAcctOption(\'infopages\',0,'.$iRow['id'].');">'.$iRow['title'].(!$iRow['eSignReq']?'<span style="font-size:.8em;color:#777;margin-left:8px;">(not required)</span>':'').'</a></li>'."\n";
									print '<li style="margin:0px;padding:0px;list-style-image:url(/_images/shared/icon_'.(@in_array($iRow['id'],$infoPages)?'checkLg':(!$iRow['eSignReq']?'circle_gray':'alert_circle')).'.png);line-height:1.1em;margin-bottom:.6em;" id="infopage_'.$iRow['id'].'">'.
									'<a href="javascript:void(0);" onclick="processAcctOption(\'tripinfo\','.$iRow['id'].');" style="text-decoration:none;">'.$iRow['title'].
									(!$iRow['eSignReq']?'<br /><span style="font-size:.8em;color:#777;">(not required)</span>':($iRow['formerResOnly']?'<br /><span style="font-size:.8em;color:#777;">(required for former residents)</span>':'')).'</a></li>'."\n";
								}
								?>
                        		<!--<li style="margin:0px;padding:0px;"><img src="/_images/shared/icon_checkLg.png" style="margin-right:10px;" /><a href="">Out and about in Cebu City</a></li>
                        		<li style="margin:0px;padding:0px;"><img src="/_images/shared/icon_alert_circle.png" style="margin-right:10px;" /><a href="">Pictures, Videos and Social Media</a></li>
                        		<li style="margin:0px;padding:0px;"><img src="/_images/shared/icon_circle_gray.png" style="margin-right:10px;" /><a href="">Interactions with CSC Children</a></li>-->
                        	</ul>
                        </td>
                        </tr><tr>
                        <td align="left" colspan="2">
                           <div id="tripinfoBtn" class="acctBtnDiv2">
                                <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
                                <a href="javascript:void(0);" onclick="processAcctOption('tripinfo');" class="cssBtn1">Update Visit Info <span class="cssBtnArrow">&#x203a;</span></a>
                            </div>
                        </td>
                        </tr>
                    </table>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='tripinfo'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <div id="infopagesGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='infopages'){ob_start(); ?>
					<input type="hidden" name="infopagesTitle" id="infopagesTitle" value="CSC Visit Information" />
                    <div id="infopagesStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Please read the following information and confirm at the bottom
                    </div>
                    <div style="text-align:left;padding:5px 20px 20px 20px;">
						<?php
                            @$iRes=processDB('query',"SELECT * FROM `infopages` WHERE `id`='".($args?intval($args):0)."' AND `approved`='1' LIMIT 1");
                            if(@$iRow=processDB('assoc',$iRes)){
                                print '<h3 style="padding-bottom:13px;border-bottom:1px solid #ddd7d6;">'.$iRow['title'].'<a 
                                href="/_pdf.php?'.urlencode(base64_encode('infopages|'.$iRow['id'].'|'.$iRow['title'])).'" class="divPdfLink hide599" style="top:6px;font-size:.8em;line-height:11px;font-weight:normal;"
                                ><img src="/_images/shared/icon_pdf4.png" width="18" height="18" alt="download as pdf" align="middle" />Save as PDF</a></h3>'.$iRow['content'];
                            }else{
                                print '<p class="bold">Sorry, the requested information could not be found.</p>';
                            }
                        ?>
                        <input type="hidden" name="infopages_rID" id="infopages_rID" value="<?php print @$iRow?$iRow['id']:0; ?>" />
                    </div>
                    <div id="infopagesBtn" class="acctBtnDiv2">
                        <a href="javascript:void(0);" onclick="openAcctOption('tripinfo');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back To Visit Info</a>
                        <?php if(@$iRow){ ?><a href="javascript:void(0);" onclick="processAcctOption('infopages');" class="cssBtn1">I Confirm That I Have Read This Information <span class="cssBtnArrow">&#x203a;</span></a><?php } ?>
                    </div>
                    <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='infopages'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
				<!--END CSC ACCOUNT OPTS-->
                
					<!--CGA WORKING GROUP SUBSCRIPTIONS -->
					<div id="workingGroupsGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='workingGroups'){ob_start(); ?>
               <input type="hidden" name="workingGroupsTitle" id="workingGroupsTitle" value="Working Group Subscriptions" />
               <div id="workingGroupsStatusBar" class="acctStatusBar">
                  Check the boxes below for any working group email lists that you would like to join.
                  <!--Check the boxes below for any working group email lists you would like to join. If your company&rsquo;s membership includes Business Services for that state, you will also be added to the associated lobby group.-->
               </div>
               <?php
					$uReg=processDB('queryAssoc',"SELECT `assocGroups` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
					if(!$uReg){$uReg=array();}else{$uReg=explode("~",$uReg['assocGroups']);}
					$rRes=processDB('query',"SELECT * FROM `groups` WHERE `approved`='1' ORDER BY `type`,`title` ASC");
					if(processDB('rowCt',$rRes)==0){ ?><p>* No working groups found *</p><?php }else{ $groupIDs=array(); ?>
						<ul class="acctOverviewList" style="list-style:none;">
							<?php while($rRow=processDB('assoc',$rRes)){ 
                        //4-14-26 - exclude any restricted groups for this user
                        if(empty($_SESSION['usract']['excludeGroups']) || !in_array($rRow['id'],$_SESSION['usract']['excludeGroups'])){
                           $groupIDs[]='gp'.$rRow['id'];
                           print '<li><input type="checkbox" name="gp'.$rRow['id'].'" id="gp'.$rRow['id'].'"'.(in_array('|'.$rRow['id'],$uReg)?' checked':'').' /> <label for="gp'.$rRow['id'].'">'.$rRow['title'].'</label>';
                           # 6-21-22 - as of CGA site v3 we no longer have on-site working group pages
                           #if(/*$rRow['type']=='aState'*/$rRow['lookupURL'] || $rRow['pgURL']){
                           #	print '&nbsp;<span class="cssBtnArrow">&#x203a;</span>&nbsp; <a href="'.($rRow['type']=='aState'?prepActionLink($rRow['id'],$rRow['action'],"href",$rRow['title']):$rRow['pgURL']).'">view</a></li>';
                           #}
                        }
							} ?>
						</ul>
                    <?php } ?>
                    <script type="text/javascript">var subscriptionInputIDs=new Array(<?php print $groupIDs?'"'.implode('","',$groupIDs).'"':''; ?>);</script>
                    <div id="workingGroupsBtn" class="acctBtnDiv2">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
                        <a href="javascript:void(0);" onclick="processAcctOption('workingGroups');" class="cssBtn1">Update Subscriptions <span class="cssBtnArrow">&#x203a;</span></a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='workingGroups'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
				<!--END CGA WORKING GROUP SUBSCRIPTIONS-->
                
					<!--MAS ACCOUNT OPTS-->

               <div id="masLearningPodsGroup" class="acctGroup" style="display:none;">
						<?php if(/*!$ajax || */$rt=='masLearningPods'){ob_start(); ?>
                  <input type="hidden" name="masLearningPodsTitle" id="masLearningPodsTitle" value="My Learning Pods" />
                  <div id="masLearningPodsStatusBar" class="acctStatusBar">
                     <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                     Click a course title to view current participant list, or to unsubscribe
                  </div>
                  <div style="text-align:left;">
                     <div class="masStatsTitle">My Learning Pods</div>
                     <div class="masStatsData" style="margin-bottom:2px;">
                        <?php 
                        //combine any learning pods subscribed as a user with any setup as instructor
                        $lpRows=array();
                        $csRes=processDB('query',"SELECT t.id AS trID, t.groupID AS trGroup, t.nonUSA AS trNonUS, e.title, e.id AS esID FROM _table_relations t JOIN events_setup e ON t.row2=e.id WHERE `tbl1`='_usracts' AND `row1`=".intval($_SESSION['usract']['id'])." AND `tbl2`='lpods'");
                        while($csRow=processDB('assoc',$csRes)){$lpRows['_'.$csRow['esID']]=array_merge($csRow,array('uType'=>'participant'));}
                        $csRes=processDB('query',"SELECT `title`, `id` AS esID FROM `events_setup` WHERE `lpInstructor`=".intval($_SESSION['usract']['id']));
                        while($csRow=processDB('assoc',$csRes)){$lpRows['_'.$csRow['esID']]=array_merge($csRow,array('uType'=>'instructor'));}
                        foreach($lpRows as $csRow){ 
                           $lpID='lp'.$csRow['esID'];
                           //get subscribers list
                           $lpQ="SELECT u.firstName,u.lastName,u.profession,u.eAdd,t.id AS trID FROM _table_relations t JOIN _usracts u ON t.row1=u.id WHERE u.approved=1 AND t.tbl1='_usracts' AND t.tbl2='lpods' AND t.row2=".intval($csRow['esID']).
                           ($csRow['uType']=='instructor'?'':" AND t.groupID=".$csRow['trGroup']." AND t.nonUSA=".$csRow['trNonUS'])." ORDER BY u.lastName ASC"; //currenlty only one instructor can be assigned to ALL learning pod participants for a given course type - no group or US/non US
                           $lpRes=processDB("query",$lpQ);
                           $uList=array();
                           while($lpRow=processDB("assoc",$lpRes)){
                              $eAdd=decryptData(accessData('encstr'),$lpRow['eAdd']);
                              $emList[]=$eAdd;
                              $uList[]=trim($lpRow['firstName']).' '.trim($lpRow['lastName']).' : <a href="mailto:'.$eAdd.'">'.$eAdd.'</a>';
                           }
                           ?>
                           <div id="container_<?php print $lpID; ?>" style="margin-bottom:10px;position:relative;"><a href="javascript:void(0);" onclick="toggleContDiv('<?php print $lpID; ?>','&#x02212;','','&#x0002B;','','','',0,0);"
                           style="text-decoration:none;display:block;background:#fff;border:1px solid #ccc;border-radius:3px;width:22px;height:20px;position:absolute;top:2px;text-align:center;"><strong 
                           id="divTogTitle_<?php print $lpID; ?>" style="position:relative;font-size:20px;line-height:1em;top:-3px;">&#x0002B;</strong></a><a 
                           href="javascript:void(0);" onclick="toggleContDiv('<?php print $lpID; ?>','&#x02212;','','&#x0002B;','','','',0,0);"
                           style="position:relative;display:inline-block;margin-left:32px;line-height:1.4em;"><?php print $csRow['title']/*.($csRow['uType']=='instructor'?' (instructor)':'')*/; ?></a>
                           <div id="contDiv_<?php print $lpID; ?>" style="display:none;"><div style="padding:6px 0 0 1px;"><?php 
                           if(empty($uList)){ 
                              print '<p><strong>No Current Particiants</strong></p>';}else{ ?>
                              <ul><li><?php print implode('</li><li>',$uList); ?></li><li style="list-style-type: none;padding-top:10px;"><a 
                              href="mailto:<?php print implode(',',$emList); ?>?subject=<?php print $csRow['title']; ?> Learning Pod" 
                              class="payLink payLink2" style="padding:5px 8px;"><strong>&rsaquo;</strong>&nbsp; Email This Group</a><?php 
                              if($csRow['uType']=='participant'){ //instructors cant unsubscribe from here ?> &nbsp; <a 
                                 href="javascript:processAcctOption('masLearningPods','rmv|<?php print $csRow['esID']; ?>|<?php print str_replace('"','',str_replace("'",'',$csRow['title'])); ?>');" 
                                 class="payLink payLink3" style="padding:5px 8px;"><strong>X</strong>&nbsp; Unsubscribe</a><?php 
                              } ?>
                              </li></ul><?php
                           } ?>
                           </div></div></div><?php
                        } ?>
                     </div>
                     <div id="masLearningPodsBtn" class="acctBtnDiv2">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                     </div>
                  </div>
                  <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masLearningPods'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
               </div>

					<div id="masCourseAlertsGroup" class="acctGroup" style="display:none;">
						<?php if(/*!$ajax || */$rt=='masCourseAlerts'){ob_start(); ?>
						<input type="hidden" name="masCourseAlertsTitle" id="masCourseAlertsTitle" value="Upcoming Course Email Alerts" />
						<div id="masCourseAlertsStatusBar" class="acctStatusBar">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
							Receive email notification for selected courses <br />whenever they are added to the events calendar
							<!--Select specific courses you wish to be notified about <br />when they are added to the upcoming events calendar-->
						</div><div style="text-align:left;font-size:.9em;">
						<?php print fullCourseList(1); ?></div>
						<div id="masCourseAlertsBtn" class="acctBtnDiv2">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
						</div>
						<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masCourseAlerts'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
					</div>

					<div id="masAssessUploadGroup" class="acctGroup" style="display:none;">
						<?php if(/*!$ajax || */$rt=='masAssessUpload'){ob_start(); ?>
						<input type="hidden" name="masAssessUploadTitle" id="masAssessUploadTitle" value="Upload Assessment Videos" />
						<div id="masAssessUploadStatusBar" class="acctStatusBar">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
							Upload a video from your device or retrieve a Zoom recording
                     <div style="font-size:.9em;line-height:1.3em;color:#965011;padding-top:3px;">Zoom recordings must be in the MNRI Foundation Zoom account</div>
						</div>
                  <div style="text-align:left;">
                     <table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;margin:0 auto;" class="acctInputsTable">
                        <tr>
                           <td align="right" style="padding-bottom:12px;padding-top:13px;width:35%;">Assessment Date:</td>
                           <td align="left" style="padding-bottom:12px;">
                           <span id="asmt_dateDisp" style="color:#0b4806;"></span><input type="hidden" name="asmt_date" id="asmt_date" value="" />
                           <!--<span id="dateReset_assess" style="visibility:hidden;">&nbsp;<a 
                           href="javascript:void(0);" onclick="$('#asmt_date').val('');$('#asmt_dateDisp').html('');$('#dateReset_assess').css('visibility','hidden');">clear date</a></span>-->
                           <script type="text/javascript">
                              $(function(){
                                 $("#asmt_date").datepicker({
                                    showOn: "button",
                                    buttonImage: "/_images/shared/calendar-80.png",
                                    buttonImageOnly: true,
                                    onSelect: function(dateText,inst){$("#asmt_dateDisp").html(dateText+'&nbsp;&nbsp;');/*$("#dateReset_assess").css('visibility','visible');*/},
                                    //buttonText: "Select Date",
                                    showAnim: "fadeIn",
                                    autoSize: true
                                 });
                              });
                              function asmtUploadTypeSelect(){
                                 tp=$("#asmt_uploadType").val();
                                 $("#trZoom").css('display',tp=='zoom'?'table-row':'none');
                                 $("#trUpload").css('display',tp=='upload'?'table-row':'none');
                              }
                              function asmtEventSelect(){
                                 aeSel=$("#asmt_event").val();
                                 $("#trAsmtEventOffline").css('display',aeSel=='offline'?'table-row':'none');
                              }
                           </script>
                           </td>
                        </tr><tr>
                           <td align="right">Location/Event:</td>
                           <td align="left"><select id="asmt_event" onchange="asmtEventSelect();"><option value="">-- Select One --</option><option value="offline">Offline Event</option><?php
                           $eventSelect=array('999999|Assessment Appointment'=>'Assessment Appointment');
                           $iRes=processDB('query',"SELECT `id`,`title`,`startDate`,`endDate`,`type`,`location` FROM `events` WHERE ((`type`='conference' OR `type`='clinic') AND `startDate`<'".time()."' AND `startDate`>'".(time()-(86400*365))."') ORDER BY `startDate` DESC");
                           while($iRow=processDB('assoc',$iRes)){
                              $dt=prepDateRangeString($iRow['startDate'],$iRow['endDate'],1,0,0);
                              $nm=ucfirst($iRow['type']).' - '.$iRow['location'];
                              $eventSelect[$iRow['id'].'|'.str_replace('"','',$nm)]=$dt.' : '.$nm;
                           }
                           foreach($eventSelect as $eK => $eV){
                              print '<option value="'.$eK.'">'.$eV.'</option>';
                           }
                           ?>
                           </select>
                           </td>
                        </tr><tr id="trAsmtEventOffline" style="display:none;">
                           <td align="right">Offline Event:</td>
                           <td align="left"><input id="asmt_eventOffline" type="text" class="acInput" value="" /></td>
                        </tr><tr>
                           <td align="right">Client Name:</td>
                           <td align="left"><input id="asmt_client" type="text" class="acInput" value="" /></td>
                        </tr><tr>
                           <td align="right">Client Gender:</td>
                           <td align="left"><select id="asmt_gender"><option value="">-- Select One --</option><option value="Male">Male</option><option value="Female">Female</option><select></td>
                        </tr><tr>
                           <td align="right">Client DOB:</td>
                           <td align="left"><input id="asmt_dob" type="text" class="acInputSM" value="" /><span style="margin-left:10px;color:#965011;font-size:.9em;">(mm/dd/yy)</span></td>
                        </tr><tr>
                           <td align="right">Parent Name:</td>
                           <td align="left"><input id="asmt_parent" type="text" class="acInput" value="" /></td>
                        </tr><tr>
                           <td align="right">Parent Email:</td>
                           <td align="left"><input id="asmt_eAdd" type="text" class="acInput" value="" /></td>
                        </tr><tr>
                           <td align="right">Video Source:</td>
                           <td align="left"><select id="asmt_uploadType" onchange="asmtUploadTypeSelect();"><option value="">-- Select One --</option><option value="zoom">Zoom Recording</option><option value="upload">File Upload</option><select></td>
                        </tr><tr id="trZoom" style="display:none;">
                           <td align="right">Zoom Meeting ID:<div style="font-size:.85em;line-height:1em;color:#009900;">ex. 223 5477 5524</div></td>
                           <td><input id="asmt_zoomMtgID" type="text" class="acInput" value="" /></td>
                        </tr><tr id="trUpload" style="display:none;">
                           <td align="right">Video File:</td>
                           <td align="left"><input type="file" name="asmt_upload__new" id="asmt_upload__new" class="acInput" /></td>
                        </tr>
                     </table>
						</div><hr />
						<div id="masAssessUploadBtn" class="acctBtnDiv2">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
                     <a href="javascript:void(0);" onclick="processAcctOption('masAssessUpload');" class="cssBtn1">Upload Video <span class="cssBtnArrow">&#x203a;</span></a>
						</div>
						<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masAssessUpload'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
					</div>

					<div id="masClientSumsGroup" class="acctGroup" style="display:none;">
						<?php if(/*!$ajax || */$rt=='masClientSums'){ob_start(); 
							if($_SESSION['masterPrefs']['medSumAvail']!='yes'){$args='';}
							$eIDs=explode('|',$args); $cLinks=array(); $tStampToss=array_pop($eIDs);
							if(count($eIDs)>0){
								foreach($eIDs as $eID){ //similar to query setup in events.php admin script
									#$qe="SELECT GROUP_CONCAT(f.id) AS fIDs, f.data, f.name, f.clientID AS cID, f.acctID, f.pswd, f.tStamp, c.clientName, c.clientFirstName,c.clientLastName, r.id AS rID, fb.title, fb.lookupURL AS url, fb.id AS fbID
									#FROM _form_data f JOIN _form_setup fb ON fb.id=f.formID JOIN registrations r ON r.eventID='".intval($eID)."' AND r.clientID!='0' AND r.regDesc LIKE '%Client%' JOIN clients c ON c.id=f.clientID 
									#WHERE f.formID='".customVarSetup('onlineForms','med_form')."' AND f.clientID=r.clientID GROUP BY cID ORDER BY c.clientName DESC";
									//5-16-23 - INCLUDING ALL CLIENT REGISTRATIONS HERE - whether or not a med form has been submitted - if no med form, will show only available client data from client DB record
                           //setup similar to med-summary 'all' query
                           #(SELECT `data` FROM _form_data WHERE clientID=r.clientID AND formID='".customVarSetup('onlineForms','med_form')."' ORDER BY id DESC LIMIT 1) as fData, fb.title 
                           $qe="SELECT r.id AS rID, r.clientID AS rClientID, r.acctID AS rAcctID, r.firstName AS pFirstName, r.lastName AS pLastName, c.clientName, c.clientFirstName, c.clientLastName, c.clientGender, c.clientDOB, c.clientPhoto, 
                           (SELECT `id` FROM _form_data WHERE clientID=r.clientID AND formID='".customVarSetup('onlineForms','med_form')."' ORDER BY id DESC LIMIT 1) as fID, fb.title 
                           FROM registrations r JOIN clients c ON c.id=r.clientID LEFT JOIN _form_data f ON f.formID='".customVarSetup('onlineForms','med_form')."' AND f.clientID=r.clientID LEFT JOIN _form_setup fb ON fb.id=f.formID 
                           WHERE r.eventID='".$eID."' AND r.clientID!='0' AND r.regDesc LIKE '%Client%' AND r.deleted!='1' AND r.regCanceled!='1' AND r.regNoShow!='1' 
                           GROUP BY rClientID ORDER BY c.clientName DESC"; #error_log($qe);
                           $fmRes=processDB("query",$qe);
									if(processDB("rowCt",$fmRes)>0){
										while($fmRow=processDB('assoc',$fmRes)){
											$fID=$fmRow['fID'];#explode(',',$fmRow['fIDs']);$fID=array_pop($fID);
											#$rDataTmp=!$fmRow['fData']?array():unserialize(decryptData(accessData('encstr'),$fmRow['fData']),['allowed_classes'=>false]); $rDataByID=array();
											#foreach($rDataTmp as $fbID => $fbSaved){
											#	$rDataByID['_'.$fbSaved['rID']]=array_merge($fbSaved,array('orderKey'=>$fbID));
    										#}
                                 #$fName=$fmRow['name']?explode(' ',$fmRow['name'],2):array();
                                 #$fName=$rDataByID['_1647451434422']['a'][0]?explode(' ',$rDataByID['_1647451434422']['a'][0],2):array(); 
											#$cName=$fmRow['clientFirstName']?$fmRow['clientFirstName'].' '.(substr($fmRow['clientLastName'],0,1)):$fName[0].($fName[1]?' '.substr($fName[1],0,1):'');
                                 $cName=$fmRow['clientFirstName'].' '.(substr($fmRow['clientLastName'],0,1));
                                 //parent name - in this case default to form value, since its possible the client was registered under a therapist's account (shouldn't happen!)
											#if($rDataByID['_1418149753115']&&$rDataByID['_1418149753115']['a'][0]!='--'){
                                  #  $pName=explode(' ',$rDataByID['_1418149753115']['a'][0],2);
                                   # $pName=$pName[0]=='--'?'':$pName[0].' '.($pName[1]?' '.substr($pName[1],0,1):'');
                                 #}else{
                                    $pName=$fmRow['pFirstName'].' '.substr($fmRow['pLastName'],0,1);
                                 #}
											$cLinks['_'.$fmRow['rClientID']]='<li><a href="javascript:void(0);" onclick="showPopDiv('."'fl','".base64_encode($fmRow['rAcctID'].'|'.($fID?$fID:'e'.$eID))."','mas_client_sum','','',1,'','',1,'',760".');">'.$cName.' ('.$pName.')</a></li>';
										}
									}
								}
							}
							?>
							<input type="hidden" name="masClientSumsTitle" id="masClientSumsTitle" value="Client Summaries" />
							<div id="masClientSumsStatusBar" class="acctStatusBar">
								<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
								Click a client (parent) name<br />to view medical summary
							</div>
							<?php if(!$cLinks){ print '<h4>No client summaries currently available</h4>';}
							else{ print '<div style="text-align:left;"><ul>'.implode("\n",$cLinks).'</ul></div>';} ?>
							<div id="masClientSumsBtn" class="acctBtnDiv2">
								<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
							</div>
							<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masClientSums'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
					</div>
              	
               <div id="masInstructorsNeededGroup" class="acctGroup" style="display:none;">
						<?php if(/*!$ajax || */$rt=='masInstructorsNeeded'){ob_start(); ?>
						<input type="hidden" name="masInstructorsNeededTitle" id="masInstructorsNeededTitle" value="Courses Needing an Instructor" />
						<div id="masInstructorsNeededStatusBar" class="acctStatusBar">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
							Click any course you may wish to instruct for more information
						</div>
						<?php
						$evRes=0;
						$cIDsCk=processDB('queryAssoc',("SELECT GROUP_CONCAT(row2 SEPARATOR '|') AS eventSetupIDs FROM _table_relations WHERE tbl1='_usracts' AND row1='191' AND tbl2='events_setup'"));
						$instCourseIDs=$cIDsCk['eventSetupIDs']?explode('|',$cIDsCk['eventSetupIDs']):array();
						if($instCourseIDs){
							$evRes=processDB('query',"SELECT events.* FROM events WHERE events.startDate>'".time()."' AND events.instructor_acct_disp='1' AND events.eventSetupID IN ('".implode("','",$instCourseIDs)."') ORDER BY events.startDate DESC");
						}
						if($evRes && processDB('rowCt',$evRes)>0){
							print '<div style="text-align:left;border:1px solid #d3d3d3;background:#fff;border-radius:3px;padding:7px 16px 0px 16px;"><ul class="acctOverviewList">';
							while($evRow=processDB('assoc',$evRes)){
								$respLink=prepActionLink(54,"form|_form_setup","hrefAbs")."?";
								print '<li><a href="'.$respLink.urlencode(base64_encode($evRow['id'].'|'.$_SESSION['usract']['id'])).'">'.$evRow['link_title'].($evRow['startTime']?' @ '.date("g:ia",$evRow['startTime']):'').' &bull; '.$evRow['location'].'</a></li>';
							}
							print '</ul></div>';
							}else{
							print '<p>* No courses currently available *</p>';
						}
						?>
						<div id="masInstructorsNeededBtn" class="acctBtnDiv2">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
						</div>
						<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masInstructorsNeeded'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
					</div>
                
                <div id="masAttendeesGroup" class="acctGroup" style="display:none;">
                  <?php if(/*!$ajax || */$rt=='masAttendees'){ob_start(); ?>
                  <input type="hidden" name="masAttendeesTitle" id="masAttendeesTitle" value="LAC / Instructor Event Resources" />
                  <div id="masAttendeesStatusBar" class="acctStatusBar">
                     <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                     Access event registrations, forms, recorded attendees and evaluations
                     <div style="padding:5px 0 0 0;">
                        <a href="<?php print customVarSetup('lacGuideURL'); ?>" target="_blank" style="font-size:1em;color:#0193de;" class="text-normal-condensed">View&nbsp;Instruction&nbsp;Guide</a>
                     </div>
                  </div>
                  <?php
                  #$evalIDs=customVarSetup('onlineForms','course_eval',1); 
                  $recLimit=time()-(86400*365*customVarSetup('acctEventAttendeesRecLimit')); 
                  $uID=intval($_SESSION['usract']['id']);
                  $q="SELECT events.*, events_setup.libfile_manual, events_setup.libfile_manual_part1, events_setup.libfile_manual_part2 
                  FROM events JOIN events_setup ON events.eventSetupID=events_setup.id 
                  WHERE (events.lacID='".$uID."' OR events.instID='".$uID."' OR events.inst2ID='".$uID."') AND events.startDate>'".$recLimit."' AND events.deleted!='1' AND events.async!='1' ORDER BY events.startDate DESC";
                  $eRes=processDB('query',$q);
                  if(processDB('rowCt',$eRes)>0){ ?>
                        <table style="margin-bottom:15px;margin:0 auto 17px auto;"><tr><td style="color:#333;" align="right">Display:</td>
                           <td style="padding-right:0;" align="left"><select id="selLacInstEvtID" class="natwidth" style="width:100%;" onchange="fetchEventLacInstData();"><option>-- Select One --</option>
                           <?php print checkAgmtLAC()?'<option value="laclib">Show LAC Resource Library</option>':''; ?>
                           <option value="all">Show All Events</option>
                           <?php while($eRow=processDB('assoc',$eRes)){ print '<option value="'.$eRow['id'].'">'.($eRow['dispDates']?$eRow['dispDates']:prepDateRangeString($eRow['startDate'],$eRow['endDate'],1,0,0)).' &bull; '.$eRow['title'].
                              ($eRow['onlineEvent']?' &rsaquo; Online':'').($eRow['event_canceled']?' (Canceled)':'').'</option>';} ?>
                           </select></td></tr>
                        </table>
                        <div id="eventSelectResDiv" style="min-height:140px;"></div>
                        <script>
                           function fetchEventLacInstData(){//console.log('fetchEventLacInstData called');
                              eID=$("#selLacInstEvtID").val();
                              if(!eID){$("#eventSelectResDiv").html('');return;}
                              $("#eventSelectResDiv").html('<div style="padding-top:20px;height:40px;background:url(/_images/shared/_loading/circle-arrows.gif) center no-repeat;"></div>');
                              $.get("/content/pages/account.php",{rt:'fetchEventLacInstData',evtID:eID,p:1,ajax:1},
                                 function(retData){//console.log(retData);
                                    if(retData.indexOf('<table')==-1){alert(retData);$("#eventSelectResDiv").html('');}
                                    else{$("#eventSelectResDiv").html(retData);}
                                 }
                              );
                           }
                        </script>
                     <?php
                  }  ?>
                  <div id="masAttendeesBtn" class="acctBtnDiv2">
                     <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
                     <?php if($_SESSION['showDevSite']){ ?>
                     <a href="<?php print prepActionLink(216,'page','hrefAbs'); ?>" class="cssBtn1">Host A Course<!-- <span class="cssBtnArrow">&#x203a;</span>--></a>
                     <?php } ?>
                  </div>
                  <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masAttendees'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
               </div>
                
                <div id="masWaitListGroup" class="acctGroup" style="display:none;">
                	<?php if(/*!$ajax || */$rt=='masWaitList'){ob_start(); ?>
                  <input type="hidden" name="masWaitListTitle" id="masWaitListTitle" value="Event Waiting List" />
                  <div id="masWaitListStatusBar" class="acctStatusBar">
                        <!--<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>-->
                        <?php
						#@$evtID=$initArgs['act']?$initArgs['act']:($acctRtSaved['act']?$acctRtSaved['act']:$reqVars['act']);
						#if(!$evtID){print '<h4>Sorry, no event data provided</h4>';} 
						//currently $reqVars should never have the values - always either initArgs or acctRtSaved if user had to log in first
						$wArgs=$initArgs['act']?$initArgs['act']:($acctRtSaved['act']?$acctRtSaved['act']:$reqVars['act']);
						if(strpos($wArgs,'~')===false&&intval($wArgs)==0){$wArgs=base64_decode(str_replace('_','+',$wArgs));}//base64 decode arguments if sent that way
						#error_log($wArgs);
						@$eVals=explode('~',$wArgs); #error_log('evals 2: '.$eVals[2]);
						$eVals[2]=$eVals[2]?intval($eVals[2]):0; //prereq bypass value
						$eVals[1]=$eVals[1]?str_replace('_',' ',$eVals[1]):'';
						
						if(!$eVals || count($eVals)<2){print '<h4>Sorry, no event data provided</h4>';} 
						elseif(!@$eRow=processDB('queryAssoc',("SELECT * FROM `events` WHERE `id`='".$eVals[0]."' LIMIT 1"))){print '<h4>Sorry, event could not be found. Please try again.</h4>';}
						else{print 'Waiting List for: &nbsp;<span>'.($eRow['dispDates']?$eRow['dispDates']:prepDateRangeString($eRow['startDate'],$eRow['endDate'],1,0,0)).'</span><br /><span class="bold">'.$eRow['title'].'</span>';}
						?>
                    </div>
                    <div id="masWaitListDynamic">
						<?php 
						if($eRow){ #error_log('type: '.$eVals[1]);
							$conf=$eRow['type']=='conference'?1:0;
							$confClinic=$conf||$eRow['type']=='clinic'?1:0;
							$regDescs=regDescOpts(array(),0);
							$prereqAlerts=$eVals[2]?array():checkRegRestrictions($eRow,$eRow['eventSetupID'],0,0); //evals[2] is a flag to indicate prereqs should be bypassed
							
							## NOTE - CURRENTLY WORKER CAPACITY IS NOT DEFINED, SO WAITLIST SHOULD NEVER BE USED AND WOULD NEVER BE AUTO TRIGGERED ##
							$presetRegType=""; $regAlerts=""; $traineeRegOK=1; #$workerRegOK=$eRow['type']=='course'?0:1;
							$familyRegOK=$eRow['type']=='course'||$eVals[1]=='Student'||$eVals[1]=='Worker'?0:1; //if a user is attempting to get on the waiting list as a student or worker, DONT offer family registration options
							
							//setup potential prereq alerts
							if($eRow['type']=='course' && $prereqAlerts['course_fee_standard']){
								$regAlerts=$prereqAlerts['course_fee_standard']; $traineeRegOK=0;
							}elseif($eRow['type']=='conference'){		
								if($regAlerts=$prereqAlerts['conference_ipet']){$traineeRegOK=0;}
								#if($prereqAlerts['conference_worker']){$workerRegOK=0;}
							}elseif($eRow['type']=='clinic'){	//currently ONLY family/client registrations accepted for clinics
								if(!$eRow['clinic_ipet_days']){$traineeRegOK=0;} //only setup clinic IPET prereq alerts for clinics which ALLOW CITs to register
								elseif($regAlerts=$prereqAlerts['clinic_ipet']){$traineeRegOK=0;}
								#if($prereqAlerts['clinic_worker']){$workerRegOK=0;}
							}
							
							//preset regtype value for non-conference and clinic events (courses and perhaps some other TBD event type) - recorded below
							if($eRow['type']=='course'){
								if($traineeRegOK){$presetRegType=$eVals[1]='Student';} //regType for courses will ALWAYS be Student
							}elseif($eRow['type']=='clinic'){
								#if($traineeRegOK){$presetRegType=$eVals[1]=$regDescs[$eRow['type'].'_assessment_session'];}
								//NO PRE-SELECT FOR CLINICS - REQUIRE USER TO MAKE A SELECTION
								$trnRegTtl=$regDescs[$eRow['type'].'_ipet']; 
							}else{
								//for conferences, set family and trainee option titles - if the provided type title matches either and that reg type is available, make it the default
								$fmRegTtl=$regDescs[$eRow['type'].'_family_base'];
								if($eVals[1]=='Client'&&$familyRegOK){$presetRegType=$fmRegTtl;}
								$trnRegTtl=$eRow['type']=='course'?'Student':$regDescs[$eRow['type'].'_ipet']; 
								if($eVals[1]=='Student'&&$traineeRegOK){$presetRegType=$trnRegTtl;}
							}
							
							#if($regAlerts && (!$presetRegType || ($presetRegType==$trnRegTtl && !$traineeRegOK) || ($presetRegType==$fmRegTtl && !$familyRegOK))){
							if($regAlerts && !$presetRegType){
								print '<div style="padding-bottom:14px;">'.$regAlerts.'</div>';
							}
							
							if($traineeRegOK||$familyRegOK/*||$workerRegOK*/){ #error_log('confClinic: '.$confClinic);
								//add note about potential email alert if space is available
								print '<div style="max-width:600px;margin:auto;'.($confClinic&&!$presetRegType?'visibility:hidden;':'').'" id="mWaitTogNote">We will send you an alert at <strong>'.
								decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']).'</strong> if space becomes available.</div>';#.' PLEASE&nbsp;NOTE that we cannot hold open spots, so you must take action as soon as possible if you receieve an alert email.
								
								//make sure there is a phone number in this user's account, and ask for it if needed 
								//for conference waiting list, ask if user wants to register as a family/client or conference trainee
								if($confClinic || !$_SESSION['usract']['phone']){ ?>
									<div style="padding:15px 0 20px 0;">
									<table width="100%">
									<?php if($confClinic){ #$workerRegType=ucwords($eRow['type']).' Worker'; ?>
										<tr><td width="35%" align="right"><?php print $eRow['type']=='clinic'&&(!$eRow['clinic_ipet_days']||$traineeRegOK==0)?'Desired Service':'Registration Type'; ?>:</td>
										<td width="65%" align="left"><?php 
										if($presetRegType){print '<strong>'.$presetRegType.'</strong>';}else{ ?>
										<select name="masWaitList_regType" id="masWaitList_regType" onchange="masWaitToggleNote();">
											<option value="select">-- Select One --</option>
											<?php 
											$optList=array();
											//for clinics, ONLY show waiting list for options that are filled - check capacity usage then set options
											## 1-28-22 - NOTE THAT WE ARE ONLY CHECKING IN-PERSON CLINIC OPTIONS HERE ## - NOTE WE NEVER SHOW DR M SESSIONS HERE (8/15/23)
											if($eRow['type']=='clinic'){
												$clinicAvail=array();
												$unusedRet=checkRegAvail($eRow);
												$cPfx=$regDescs[$eRow['type'].'_prefix'];
												$optList=array();
												#if($eRow['clinic_assessment_capacity'] && $clinicAvail['assessments']<=0){$optList[$cPfx.$regDescs[$eRow['type'].'_assessment']]=$cPfx.$regDescs[$eRow['type'].'_assessment'];}
												if($eRow['clinic_assessment_inperson'] && $eRow['clinic_drm_capacity'] && $clinicAvail['assessments']<=0){$optList[$cPfx.$regDescs[$eRow['type'].'_assessment']]=$cPfx.$regDescs[$eRow['type'].'_assessment'];}
												if($eRow['clinic_session_capacity'] && $clinicAvail['sessions']<=0){$optList[$cPfx.$regDescs[$eRow['type'].'_session']]=$regDescs[$eRow['type'].'_session'];}
												//always offer BOTH options in the waiting list since someone may not want to come if only assessments or sessions are available
												#if($eRow['clinic_assessment_capacity'] && $eRow['clinic_session_capacity']){
                                    if($eRow['clinic_assessment_inperson'] && $eRow['clinic_drm_capacity'] && $eRow['clinic_session_capacity']){
                                       $optList[$cPfx.$regDescs[$eRow['type'].'_assessment_session']]=$regDescs[$eRow['type'].'_assessment_session'];
												}
												if($traineeRegOK){$optList[$trnRegTtl]=$trnRegTtl;}
											}else{
												if($familyRegOK){$optList[$fmRegTtl]=$fmRegTtl;}
												if($traineeRegOK){$optList[$trnRegTtl]=$trnRegTtl;}
												//$optList[]=$workerRegType;
											}
											foreach($optList as $optVal => $optTtl){#error_log($eVals[1].', '.$optTtl);
												print '<option value="'.$optVal.'"'.($eVals[1]&&($eVals[1]==$optVal||$eVals[1]==$optTtl)?' selected':'').'>'.$optTtl.'</option>';
											}
											?>
											</select>
											<script>
											function masWaitToggleNote(){
												$("#mWaitTogNote").css({visibility:$("#masWaitList_regType").val()!='select'?'visible':'hidden'});
											}
											masWaitToggleNote();
										</script>
                                        <?php } ?>
										</td></tr>
									<?php } if(!$_SESSION['usract']['phone']){ ?>
										<tr>
										<td width="35%" align="right">Phone:</td>
										<td width="65%" align="left"><input type="text" name="masWaitList_phone" id="masWaitList_phone" value="" class="acInput<?php if(accessData('accountsPhoneType')){print 'SM acPhoneWithType';} ?>" /><?php 
										if(accessData('accountsPhoneType')){print phoneTypeSelect('masWaitList_phone_type','phone_type',$uRow);} ?></td>
										</tr>
									<?php } ?>
									</table>
									</div>
									<?php 
								}
								//record the presetRegType if available
								if($presetRegType){
									print '<input type="hidden" name="masWaitList_regType" id="masWaitList_regType" value="'.$presetRegType.'" />';
								}
							   }
                        } ?>
                        <input type="hidden" name="masWaitList_eventID" id="masWaitList_eventID" value="<?php print $eVals[0]; ?>" />
                        <input type="hidden" name="masWaitList_prereqBypass" id="masWaitList_prereqBypass" value="<?php print $eVals[2]; ?>" />
                        <div id="masWaitListBtn" class="acctBtnDiv2">
                            <?php if(!$eRow){ ?>
                            <a href="javascript:void(0);" onclick="hidePopDiv('ac');" class="cssBtn2">Close and try again</a>
                            <?php }elseif(!$traineeRegOK&&!$familyRegOK/*&&!$workerRegOK*/){ ?>
                            <a href="javascript:void(0);" onclick="hidePopDiv('ac');" class="cssBtn2">Close</a>
                            <?php }else{ ?>
                            <a href="javascript:void(0);" onclick="hidePopDiv('ac');" class="cssBtn2">Cancel</a>
                            <a href="javascript:void(0);" onclick="processAcctOption('masWaitList');" class="cssBtn1">Add me to the waiting list</a>
                            <?php } ?>
                        </div>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masWaitList'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
                </div>

               <div id="masScreenGroup" class="acctGroup" style="display:none;">
                  <?php if(/*!$ajax || */$rt=='masScreen'){ob_start(); ?>
                  <input type="hidden" name="masScreenTitle" id="masScreenTitle" value="Masgutova Reflex Screening" />
                  <div id="masScreenStatusBar" class="acctStatusBar">
                     <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                     Access previous screenings or begin a new screening
                  </div>
                  <?php $scSetup=clientScreeningTable($_SESSION['usract']['id']); print $scSetup['table']; /* clientScreeningTable() in MAS site-functions.php */ ?>
                  <div id="masScreenBtn" class="acctBtnDiv2">
                     <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
                     <a href="<?php print $scSetup['newScreenURL']; ?>" class="cssBtn1"><?php print $scSetup['newScreenTitle']; ?> <span class="cssBtnArrow cssBtnPlus">+</span></a>
                  </div>
                  <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masScreen'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
               </div>

					 <div id="masApptsGroup" class="acctGroup" style="display:none;">
						<?php if(/*!$ajax || */$rt=='masAppts'){ob_start(); ?>
						<input type="hidden" name="masApptsTitle" id="masApptsTitle" value="Appointments" />
						<div id="masApptsStatusBar" class="acctStatusBar">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
							Upcoming and Past MNRI<sup>&reg;</sup> Appointments
							<br /><a href="javascript:void(0);" onclick="showPopDiv('fl',JSON.stringify({acctAccess:1,recID:<?php print $_SESSION['usract']['id']; ?>,recType:'user'}),'apt_download','user','',1,0,'',1,'',400);" 
							class="masAcctBtn2" style="color:#fff;text-decoration:none;display:inline-block;padding:5px 9px 7px 9px;">Download Appointment History Report <strong>&#9662;</strong></a>
						</div>
						<div id="masApptsRecordsContainer" style="overflow:hidden;">
							<div id="masApptsRecords" style="overflow:hidden;">
								<?php print masApptsTbl('recs',1); ?>
							</div>
						</div>
						<?php print masApptsTbl('nav'); ?>
						<!--appointment printing iframe taken from aptcal.php, since it will never be used in conjunction with account overlay-->
						<div id="aptIframeDiv" style="position:fixed;top:-400px;"><iframe id="aptIframe" name="aptIframe" width="120" height="120"></iframe></div>
						<div id="masApptsBtn" class="acctBtnDiv2">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
							<?php if(($_SESSION['masterPrefs']['aptcalAddBtn']??'')=='yes'){ ?><a href="/appointments/" class="cssBtn1">Add Appointments <span class="cssBtnArrow cssBtnPlus">+</span></a><?php } ?>
						</div>
						<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masAppts'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
					</div>

               <div id="masClientsGroup" class="acctGroup" style="display:none;">
						<?php if(/*!$ajax || */$rt=='masClients'){ob_start(); ?>
						<input type="hidden" name="masClientsTitle" id="masClientsTitle" value="Assessment Clients" />
						<div id="masClientsStatusBar" class="acctStatusBar">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
							Add or modify assessment clients
						</div>
                  <div style="color:#880000;line-height:1.3em;margin:0 auto 20px auto;">Only a parent, guardian or client themselves should add a new assessment client here.<br class="hide599" />  
                  If you are a practitioner, please contact the client&rsquo;s parent to request assessment access.</div>
                  <?php print clientsTable($_SESSION['usract']['id'],1); /* clientsTable() in MAS site-functions.php */ ?>
                  <div id="masClientsBtn" class="acctBtnDiv2">
							<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
							<a href="javascript:void(0);" onclick="openAcctOption('masClient',0,'add');" class="cssBtn1">Add New Client <span class="cssBtnArrow cssBtnPlus">+</span></a>
                  </div>
						<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masClients'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
					</div>
                
               <div id="masClientGroup" class="acctGroup" style="display:none;">
                  <?php if(/*!$ajax || */$rt=='masClient'){ ob_start(); 
                  $args=$args?$args:($act?$act:($initArgs&&$initArgs['act']?$initArgs['act']:"add")); $argVals=explode('|',$args); #error_log('act: '.$act.', args: '.$args); errorLogArray($argVals);
                  ?>
                  <input type="hidden" name="masClientTitle" id="masClientTitle" value="<?php print $argVals[0]=='add'?'Add':'Update'; ?> Client" />
                  <div id="masClientStatusBar" class="acctStatusBar">
                     <a href="javascript:void(0);" onclick="openAcctOption('masClients');" class="acctStatusBarBackBtn">&nbsp;</a>
                     <?php print $argVals[0]=='add'?'Add a new assessment client':'Update this assessment client'; ?>
                  </div>
                  <?php 
                  $clientData=array();
                  if($argVals[0]=='update' && intval($argVals[1])>0){
                     $clientData=processDB('queryAssoc',"SELECT * FROM `clients` WHERE `id`='".intval($argVals[1])."' AND `acctID`='".escapeString($_SESSION['usract']['id'])."' LIMIT 1");
                  } ?>
                  <table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
                     <tr>
                     <td width="30%" align="right">First Name:</td>
                     <td width="70%" align="left"><input type="text" name="masClient_firstName" id="masClient_firstName" value="<?php print $clientData['clientFirstName']; ?>" class="acInput" /></td>
                     </tr><tr>
                     <td align="right">Last Name:</td>
                     <td align="left"><input type="text" name="masClient_lastName" id="masClient_lastName" value="<?php print $clientData['clientLastName']; ?>" class="acInput" /></td>
                     </tr><tr>
                           <td align="right">Gender:</td>
                           <td align="left"><select name="masClient_gender" id="masClient_gender"><option value="">-- Select One --</option>
                        <option value="Male"<?php print $clientData['clientGender']=='Male'?' selected':''; ?>>Male</option>
                        <option value="Female"<?php print $clientData['clientGender']=='Female'?' selected':''; ?>>Female</option>
                              </select>
                           </td>
                           </tr><tr>
                     <td align="right">Birthdate:<br />(mm/dd/yy)</td>
                     <td align="left"><input type="text" name="masClient_dob" id="masClient_dob" value="<?php print $clientData['clientDOB']?date("n/j/y",$clientData['clientDOB']):''; ?>" class="acInput" /></td>
                     </tr><tr>
                     <td align="right">Photo:</td>
                     <td align="left">
                           <div id="clientImgThumb" style="margin-bottom:6px;">
                              <?php if($clientData['clientPhoto']){print imageOutput(array('outputFolder'=>'acct_thumb','src'=>$clientData['clientPhoto'],'maxW'=>140,'maxH'=>140,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0,'style'=>'max-width:100%;height:auto;'));} ?>
                           </div>
                           <input type="hidden" name="masClient_photo" id="masClient_photo" value="<?php print $clientData['clientPhoto']; ?>" />
                           <iframe style="height:26px;width:100%;max-width:180px;margin:0px;padding:0px;" scrolling="no" frameborder="0" src="/content/pages/account-upload.php?fileUploadTitle=<?php print $clientData['clientPhoto']?'Replace+Photo':'Upload+Photo'; ?>&fileArgs=&fileEncrypt=0&fileKeepNm=0&fileSvPath=clients_photos"></iframe>
                           <script type="text/javascript">
                              function acctShowUploadedImg(imgPath,imgW,imgH){
                                 $("#masClient_photo").val(imgPath.replace('acct_thumb','_source'));
                                 $("#clientImgThumb").html('<img src="'+imgPath+'" alt="client photo" style="margin:0px;width:100%;max-width:140px;height:auto;" />');
                              }
                           </script>
                        </div>
                     </td>
                     </tr>
                     </table>
                     <input type="hidden" name="masClient_action" id="masClient_action" value="<?php print $argVals[0]; ?>" />
                     <input type="hidden" name="masClient_id" id="masClient_id" value="<?php print $argVals[1]; ?>" />
                     <input type="hidden" name="masClient_reloadpg" id="masClient_reloadpg" value="<?php print $argVals[2]; ?>" />
                     <div id="masClientBtn" class="acctBtnDiv2">
                     <a href="javascript:void(0);" onclick="openAcctOption('masClients');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Clients</a>
                     <a href="javascript:void(0);" onclick="processAcctOption('masClient');" 
                           class="cssBtn1"><?php print ucwords($argVals[0]); ?> Client <span class="cssBtnArrow<?php print $argVals[0]=='update'?'':'cssBtnPlus'; ?>"><?php print $argVals[0]=='update'?'&#x203a;':'+'; ?></span></a>
                     </div>
                  <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masClient'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				   </div>
                
                <div id="masVidsGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='masVids'){ob_start(); ?>
					<input type="hidden" name="masVidsTitle" id="masVidsTitle" value="Available Account Videos" />
					<div id="masVidsStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Select a video to view
                    </div>
                    <?php //show any available videos
					acctDispVideos($_SESSION['usract']['id'],$_SESSION['usract'],'js',0,'all',1); //update account session with all available videos
					if(!$_SESSION['usract']['allAcctVideos']){ ?><p>* No videos found *</p><?php }
					else{ 
						//put up IE/Edge video playback alert
						if(accessData('isIE')||(accessData('isEdge')&&!accessData('isEdge2'))){ 
							ob_start(); ?>
							<div style="text-align:left;border:1px solid #e3c3c2;background:#ffe9e9;border-radius:3px;padding:7px 16px 0px 16px;margin-bottom:10px;font-size:.95em;line-height:1.4em;" class="masAcctUpdates">
								<strong>PLEASE NOTE:</strong>&nbsp; Video playback on Internet Explorer or the original Microsoft Edge browser is not recommended.<br />
								For the best experience, download and use the latest version of <a href="https://www.microsoft.com/en-us/edge">Microsoft Edge</a> or <a href="https://www.google.com/chrome/">Google Chrome</a>.
							</div>
							<?php print ob_get_clean();
						}
						//first check for assessment videos
						if($_SESSION['usract']['assessmentVideos']){ ?>
						<h4 style="text-align:left;">Assessment Videos</h4>
						<table class="table1" width="100%" style="margin-bottom:2em;">
							<thead>
							<tr>
								<td align="center">View</td>
								<td align="center" class="hide599">Save</td>
								<td align="center" class="hide599">Share</td>
								<td align="center">Date</td>
								<td>Client</td>
								<td class="hide599">Event</td>
								<!--<td class="hide479">Assessment</td>-->
							</tr>
							</thead>
							<tbody>
							<?php 
							$rInc=0;
                     $asmtVids=array_reverse($_SESSION['usract']['assessmentVideos']);
							foreach($asmtVids as $vID => $vData){
                        print '<tr class="'.($rInc%2?'odd':'').'">';
                        if($vData['vidlink']){
                           print '<td align="center"><a href="'.$vData['vidlink'].'"><img src="/_images/shared/_playback/play.png" alt="play" width="30" height="30" align="absbottom" onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a></td><td colspan="5">'.$vData['title'].'</td>';
                        }else{
                           #$mTitle=str_replace('"', '', str_replace("'", '', $vData['client'].($vData["date"] ? ' . '.date("n/j/y", $vData["date"]) : '').($vData['event'] ? ' . '.$vData['event'] : '')/*.($assess?' . '.$assess:'')*/));
                           #$mLink='enc|'.encryptData(accessData('encstr'), $vData["libfile_1"]);|S3
                           print '<td align="center"><a href="'.prepActionLink($vData['id'],'media|'.$vData['id'].'|assessments',"href").'"><img src="/_images/shared/_playback/play.png" alt="play" width="30" height="30" align="absbottom" onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a></td>';
                           print '<td align="center" class="hide599">'.($vData['noDownload']&&!$_SESSION['usract']['vid_download_all'] ? '--' : '<a href="/_libs/file_download.php?fcdwn=1&src='.$vData["libfile_1"].'"><img src="/_images/shared/_playback/download.png"  align="absbottom" alt="download" width="30" height="30" onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a>').'</td>';
                           print '<td align="center" class="hide599"><a href="javascript:void(0);" onclick="showPopDiv(\'fl\',\''.$vData['id'].'\',\'mas_assess_share\',\''.$_SESSION['usract']['id'].'\',\'\',1,\'\',\'\',1,\'\',560);"><img src="/_images/shared/_playback/share.png" align="absbottom" 
                                                   alt="share" width="30" height="30" onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a></td>';
                           print '<td align="center" style="line-height:normal;">'.($vData["date"] ? date("n/j/y", $vData["date"]) : '--').'</td>';
                           print '<td style="line-height:normal;">'.($vData['client'] ? $vData['client'] : '--').'</td>';
                           print '<td style="line-height:normal;" class="hide599">'.($vData['event'] ? $vData['event'] : '--').'</td>';
                           #print '<td style="line-height:normal;white-space:nowrap;" class="hide479">'.($assess?$assess:'--').'</td>';
                        }
								print '</tr>';
								$rInc++;
							} ?>
							</tbody>
						</table>
						<?php }
						if($_SESSION['usract']['admin_media_access']){ ?>
						<h4 style="text-align:left;">Admin Library Videos</h4>
						<table class="table1" width="100%" style="margin-bottom:2em;">
							<tbody>
							<tr><td align="center" width="1%" style="padding-left:15px;padding-right:15px;"><div><a href="javascript:void(0);" onclick="top.location.href='<?php print siteHostURL().'/avl'; ?>'"><img 
							src="/_images/shared/_playback/magnifier.png" alt="play" width="30" height="30" align="absbottom" onmouseover="$(this).stop().animate({opacity:.7},300,'easeOutQuad');" 
							onmouseout="$(this).stop().animate({opacity:1},300,'easeOutQuad');"></a></div></td><td align="left" width="99%" style="line-height:normal;">Open Admin Video Library</td></tr>
							</tbody>
						</table>
						<?php }
						//check for videos in any of these groups
						$vidGroups=array(
							'homeprogramVideos'=>array('SMEI Home Program','play'),
							'lacOnlyVideos'=>array('LAC Videos','play'),
							'coresOnlyVideos'=>array('Core Videos','play'),
							'pswdGroupVideos'=>array('Account Videos','magnifier'),
							'therapyVideos'=>array('Therapy &amp; Lecture Videos','play'),
							'trainingVideos'=>array('Training Videos','magnifier')
						);
						foreach($vidGroups as $vidGroup => $vidGroupData){
							if($_SESSION['usract'][$vidGroup]){ ?>
								<h4 style="text-align:left;"><?php print $vidGroupData[0]; ?></h4>
								<table class="table1" width="100%" style="margin-bottom:2em;">
									<tbody>
									<?php 
									$rInc=0; $vByTitle=array(); $vInc=1; #error_log('vidGroup: '.$vidGroup);
									foreach($_SESSION['usract'][$vidGroup] as $vID => $vData){$vByTitle[$vData['title'].$vInc]=$vData;$vInc++;}
									ksort($vByTitle);
									foreach($vByTitle as $vTitleID => $vData){#error_log('dwn: '.$vData['dwn'].' title: '.$vData['title']);
										print '<tr class="'.($rInc%2?'':'').'">';
										print '<td align="center" width="1%" style="padding-left:15px;padding-right:15px;"><div'.(!$vData['dwn']?'':' style="width:65px;"').'>'.
										'<a href="javascript:void(0);" onclick="'.$vData['url'].'"><img src="/_images/shared/_playback/'.($vData['linkicon']?$vData['linkicon']:$vidGroupData[1]).'.png" 
										alt="play" width="30" height="30" align="absbottom" onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a>'.
										//download option added 10-16-20 for Svetlana and MINDS videos
										(!$vData['dwn']?'':'<a href="'.$vData['dwn'].'" style="margin-left:5px;"><img src="/_images/shared/_playback/download.png" 
										alt="download" width="30" height="30" align="absbottom" onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a>').
										'</div></td>';
										print '<td align="left" width="99%" style="line-height:normal;">'.$vData['title']./*($vidGroup!='trainingVideos'?'':' - '.($vData['postCourse']?'Review':'Training')).*/'</td>';
										print '</tr>';
										$rInc++;
									} ?>
									</tbody>
								</table>
							<?php } 
							}
					} ?>
                    <div id="masVidsBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masVids'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <!-- THIS IS UNUSED NOW - ALL VIDEOS SHOWN ABOVE -->
                <div id="masAssessmentVidsGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='masAssessmentVids'){ob_start(); ?>
					<input type="hidden" name="masAssessmentVidsTitle" id="masAssessmentVidsTitle" value="Assessment Videos" />
					<div id="masAssessmentVidsStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        View <?php print !isMobileDevice('',1)?'or download ':''; ?>assessment videos
                        <!--<div style="padding-top:5px;"><a href="/assessments?uid" style="background:#f4f8fb;display:inline-block;padding:3px 10px;border-radius:3px;text-decoration:none;">Show Full Page View &#x00bb;</a></div>-->
                    </div>
                    <?php
					$eRes=processDB('query',"SELECT * FROM `assessments` WHERE `approved`='1' AND `libfile_1`!='' AND `acctID`='".escapeString($_SESSION['usract']['id'])."' ORDER BY `date`,`increment`,`id` DESC");
					if(processDB('rowCt',$eRes)==0){ ?>
                        <h3>Sorry, no assessment videos were found for your account.</h3>
                    <?php }else{ ?>
                        <table class="table1" width="100%">
                            <thead>
                            <tr>
                                <td align="center">Date</td>
                                <td>Client</td>
                                <td class="hide599">Event</td>
                                <td class="hide479">Pre/Post Assessment</td>
                                <td align="center">View</td>
                                <td align="center" class="hide599">Download</td>
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                            $rInc=0;
                            while($eRow=processDB('assoc',$eRes)){ 
                                $assess=($eRow["prepost"]?$eRow["prepost"].($eRow["increment"]?' '.$eRow["increment"]:''):'');
                                $vHD=checkVideoHD($eRow["libfile_1"]);
                                $mTitle=str_replace('"','',str_replace("'",'',$eRow['client'].($eRow["date"]?' . '.date("n/j/y",$eRow["date"]):'').($eRow['event']?' . '.$eRow['event']:'').($assess?' . '.$assess:'')));
                                $mLink='enc|'.encryptData(accessData('encstr'),$eRow["libfile_1"]);
								print '<tr class="'.($rInc%2?'odd':'').'">';
                                print '<td align="center" style="line-height:normal;">'.($eRow["date"]?date("n/j/y",$eRow["date"]):'--').'</td>';
                                print '<td style="line-height:normal;">'.($eRow['client']?$eRow['client']:'--').'</td>';
                                print '<td style="line-height:normal;" class="hide599">'.($eRow['event']?$eRow['event']:'--').'</td>';
                                print '<td style="line-height:normal;white-space:nowrap;" class="hide479">'.($assess?$assess:'--').'</td>';
                                print '<td align="center"><a href="javascript:mp(\''.$mLink.'\',\''.$mTitle.'\',0,0,'.$vHD.',1);"><img src="/_images/shared/_playback/play.png" alt="play" width="30" height="30" align="absbottom"
								onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a></td>';
                                print '<td align="center" class="hide599">'.($eRow['noDownload']?'--':'<a href="/_libs/file_download.php?fcdwn=1&src='.$eRow["libfile_1"].'"><img src="/_images/shared/_playback/download.png" align="absbottom" 
								alt="download" width="30" height="30" onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a>').'</td>';
                                print '</tr>';
                                $rInc++;
                            } ?>
                            </tbody>
                        </table>
                    <?php } ?>
                    <div id="masAssessmentVidsBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
						<a href="/assessments?uid" class="cssBtn1">Full Page View <span class="cssBtnArrow">&#x203a;</span></a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masAssessmentVids'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
            <div id="masYumpuGroup" class="acctGroup" style="display:none;">
               <?php if(/*!$ajax || */$rt=='masYumpu'){ob_start(); ?>
					<input type="hidden" name="masYumpuTitle" id="masYumpuTitle" value="Online Materials" />
					<div id="masYumpuStatusBar" class="acctStatusBar">
                  <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                  Select an item to view
               </div>
               <?php //yumpu PDF list - if directly linking to the yumpu control panel, yumpLinks array may not have been populated, so ALWAYS reload here
					$_SESSION['usract']['yumpuLinks']=acctYumpuLinks($_SESSION['usract']['id'],$_SESSION['usract']); 
					if(!$_SESSION['usract']['yumpuLinks']){ ?><p>* No manuals found *</p><?php }else{ ?>
                  <?php /*<ul class="acctOverviewList">
                  <?php foreach($_SESSION['usract']['yumpuLinks'] as $vID => $vData){print '<li><a href="javascript:void(0);" onclick="'.$vData['url'].'">'.$vData['title'].'</a></li>';} ?>
                  </ul> */ ?>
                  <table class="table1" width="100%">
                     <!--<thead><tr><td align="center">View</td><td align="left">Title</td></tr></thead>-->
                     <tbody>
                     <?php 
                     $rInc=0;
                     foreach($_SESSION['usract']['yumpuLinks'] as $yID => $yData){
                        print '<tr class="'.($rInc%2?'':'').'">';
                        print '<td align="center"><a href="'.$yData['url'].'"><img src="/_images/shared/_playback/magnifier.png" alt="play" width="30" height="30" align="absbottom"
                              onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a></td>';
                        print '<td align="left" style="line-height:normal;">'.$yData['title'].'</td>';
                        print '</tr>';
                        $rInc++;
                        } ?>
                     </tbody>
                  </table>
               <?php } ?>
               <div id="masYumpuBtn" class="acctBtnDiv2">
                  <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
               </div>
               <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masYumpu'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
            </div>


            <div id="masAsyncGroup" class="acctGroup" style="display:none;">
               <?php if(/*!$ajax || */$rt=='masAsync'){ob_start(); ?>
					<input type="hidden" name="masAsyncTitle" id="masAsyncTitle" value="Self-Paced Courses" />
					<div id="masAsyncStatusBar" class="acctStatusBar">
                  <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                  Select a course to open or a certificate to download
               </div>
               <?php //yumpu PDF list - if directly linking to the yumpu control panel, yumpLinks array may not have been populated, so ALWAYS reload here
					$_SESSION['usract']['asyncCourses']=acctAsyncCourses($_SESSION['usract']['id'],$_SESSION['usract']); 
					if(!$_SESSION['usract']['asyncCourses']){ ?><p>* No self-paced course registrations found *<br />See the <a href="/events">Event Calendar</a> page to register for a self-paced course.</p><?php }
               else{ ?>
                  <?php /*<ul class="acctOverviewList"><?php foreach($_SESSION['usract']['yumpuLinks'] as $vID => $vData){print '<li><a href="javascript:void(0);" onclick="'.$vData['url'].'">'.$vData['title'].'</a></li>';} ?></ul> */ ?>
                  <table class="table1" width="100%">
                     <thead><tr><td align="center">Open</td><td align="center">Cert</td><td align="left">Course Title</td><td align="center">Access Remaining</td></tr></thead>
                     <tbody>
                     <?php 
                     $rInc=0;
                     foreach($_SESSION['usract']['asyncCourses'] as $yID => $yData){
                        print '<tr class="'.($rInc%2?'':'').'">';
                        print '<td align="center">'.($yData['expired']?'':'<a href="javascript:void(0);" onclick="'.$yData['action'].'">').'<img src="/_images/shared/_playback/play.png" alt="play" width="30" height="30" align="absbottom"
                              '.($yData['expired']?'style="opacity:.2;"':'onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');"').' />'.($yData['expired']?'':'</a>').'</td>';
                        print '<td align="center" style="line-height:normal;">'.($yData['cert']?'<a href="'.$yData['cert'].'" target="_blank"><img 
                              src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png"" style="width:26px;height:auto;display:block;cursor:pointer;" /></a>':'n/a').'</td>';
                        print '<td align="left" style="line-height:normal;">'.$yData['title'].'</td>';
                        print '<td align="center" style="line-height:normal;">'.$yData['days'].'</td>';
                        print '</tr>';
                        $rInc++;
                     } ?>
                     </tbody>
                  </table>
                  <script>
                     function smeiLmsLogin(rt){
                        creds=atob('<?php print base64_encode($_SESSION['usract']['id'].'|'.decryptData(accessData('encstr'),$_SESSION['usract']['cypherPswd'])); ?>').split('|');
                        $("#smei_lms_userid").val(creds[0]);
                        $("#smei_lms_password").val(creds[1]);
                        $("#smei_lms_login")[0].submit();
                     }
                  </script>
                  <form id="smei_lms_login" method="post" action="https://masgutovamethod.neolms.com/log_in/submit" target="_blank">
                     <input type="hidden" name="userid" id="smei_lms_userid" />
                     <input type="hidden" name="password" id="smei_lms_password" />
                     <div style="display:none;"><input type="submit" id="smei_lms_submit" tabindex="-1" style="position:fixed;right:-4000px;z-index:-10;" /></div>
                  </form>
               <?php } ?>
               <div id="masAsyncBtn" class="acctBtnDiv2">
                  <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
               </div>
               <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masAsync'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
            </div>
               
                
            <div id="masRegGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='masReg'){ob_start(); ?>
					<input type="hidden" name="masRegTitle" id="masRegTitle" value="Registrations" />
					<?php 
					$cDeadlines=customVarSetup('cancelationDeadlines');
					$regList="";
					$qStr="SELECT r.id, r.acctID, r.regPswd, r.regCanceled, r.regPaid, r.regTotal, r.regPmtMethod, r.asyncAccessDays AS course_async_days, ".
					"e.action, e.title, e.deliverySfx, e.deliveryOpt, e.onlineEvent, e.event_canceled, e.id AS evtID, e.startDate, e.type, e.async ".
					"FROM registrations r JOIN events e ON r.eventID=e.id WHERE r.acctID='".$_SESSION['usract']['id']."' AND r.deleted!='1' AND r.regCanceled!='1' ORDER BY e.async DESC, e.startDate DESC, r.regDate DESC"; #error_log($qStr);
					@$uRes=processDB('query',$qStr);
					if(processDB('rowCt',$uRes)>0){
						while(@$uRow=processDB('assoc',$uRes)){
							$evtLnk="";
							$cEvtRef=$uRow['onlineEvent']?'online':$uRow['type'];
							#if($uRow['type']!='general' || $uRow['eventSetupID']){$evtLnk=prepActionLink($uRow['evtID'],$uRow['action'],"href",$uRow['title']);}
							$showRegCancel=!$uRow['event_canceled']&&!$uRow['regCanceled']&&$uRow['startDate']>time()?1:0;
							$showRegMod=!$uRow['event_canceled']&&!$uRow['regCanceled']&&($uRow['startDate']>time()||($uRow['regPaid']<$uRow['regTotal'] && $uRow['regPmtMethod']!='scholarship'))?1:0;
							$showRegSuffix=$uRow['event_canceled']||$uRow['regCanceled']||$showRegCancel||$showRegMod?1:0;
							$cancelFees='';
							if($uRow['type'] && array_key_exists($uRow['type'],$cDeadlines)){
								$cancelData=$cDeadlines[$cEvtRef]['refundFull'].'|'.$cDeadlines[$cEvtRef]['refundPart'].'|'.$cDeadlines[$cEvtRef]['refundMidFee'].'|'.$cDeadlines[$cEvtRef]['refundLateFee'].'|'.
								$uRow['regTotal'].'|'.$uRow['regPaid'].'|'.$uRow['regPmtMethod'].'|'.$uRow['type'];#.'|'.$uRow['organizer'].'|'.$uRow['eAdd'];
							}
							$regList.='<li>'.
							'<a href="/content/templates/events_receipt.php?'.urlencode(base64_encode('id|'.$uRow['id'].'~rte|web')).'" target="_blank">Receipt</a> : '.
							($evtLnk?'<a href="'.$evtLnk.'">':'').date("n/j/y",$uRow[$uRow['async']?'regDate':'startDate']).' - '.
							#$uRow['title'].($uRow['deliverySfx']||$uRow["onlineEvent"]?' &bull; '.customVarSetup('deliverySfxTitle',$uRow['deliverySfx'],$uRow['deliveryOpt']):'').
                     setupEventTitle($uRow,$uRow,1).
							($evtLnk?'</a>':'').
                     ($uRow['event_canceled']||$uRow['regCanceled']||$uRow['regTotal']<=$uRow['regPaid']?'':' <span style="color:#990000;"> &bull; $'.($uRow['regTotal']-$uRow['regPaid']).' due</span>').
							(!$showRegSuffix?'':' &nbsp;|&nbsp;'.
							($uRow['event_canceled']||!$uRow['regCanceled']?'':' <span style="color:#990000;">Canceled</span>').
							(!$showRegMod?'':' <span id="evtOpts'.$uRow['id'].'"><a href="/register?uc='.$uRow['regPswd'].'">Update</a>').
							(!$showRegCancel?'':'&nbsp;&nbsp;|&nbsp;&nbsp;<a href="javascript:void(0);" onclick="masRegCancel('.$uRow['id'].','.$uRow['startDate'].',\''.$cancelData.'\');">Cancel</a></span>').
							'<span id="evtUpdate'.$uRow['id'].'" style="display:none;">[Updating]</span>').
							'</li>'; 
						}
					}
               	if(!$regList){ ?>
                    	<div class="acctStatusBarAlert">
                            <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                            No event registrations found
							<?php if(!$GLOBALS['masFound'] && @$_SESSION['usract']['eventsAttended']['courseKeys']){ ?>
                                <div style="color:#444;padding-top:2px;">Your attendance records are located in the <a href="javascript:void(0);" onclick="openAcctOption('masStats');">MNRI&reg; training and agreements</a> area</div>
                            <?php } ?>
                        </div>
                    <?php }else{ ?>
                    	<script type="text/javascript">
							function masRegCancel(rID,stDate,feeData){
								//6-11-21 user registration cancellation is now handled entirely in the overlay.php script
								showPopDiv('fl',rID,'evtreg_cancel','','',1,0,'',1,'',480);
								return;
							}
						</script>
                        <div id="masRegStatusBar" class="acctStatusBar">
                           <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                           Upcoming and past event registrations
							      <?php if(!$GLOBALS['masFound'] && @$_SESSION['usract']['eventsAttended']['courseKeys']){ ?>
                                <div style="color:#444;padding-top:2px;">Your attendance records are located in the <a href="javascript:void(0);" onclick="openAcctOption('masStats');">MNRI&reg; training and agreements</a> area</div>
                           <?php } ?>
                        </div>
                        <ul class="acctOverviewList"><?php print $regList; ?></ul>
					<?php } ?>
                    <div id="masRegBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masReg'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <div id="masStatsGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='masStats'){ob_start(); 
					//if an $act value was passed, only show the indicated section of the masStatsGroup layout
					#error_log('initArgs: '.$initArgs['act'].', acctRtSaved: '.$acctRtSaved['act'].', reqVars: '.$reqVars['act']);
					$statsAct=$initArgs['act']?$initArgs['act']:($acctRtSaved['act']?$acctRtSaved['act']:$reqVars['act']); #error_log('statsAct: '.$statsAct);
					if($statsAct){
						$statsAct=explode('~',$statsAct);
						$dspTitle=str_replace('_',' ',$statsAct[0]);
						$dspGp=$statsAct[1]; #error_log('dspGp: '.$dspGp);
						$dspSubGp=$statsAct[2]; #error_log('dspSubGp: '.$dspSubGp);
						$acctCloseWinReload=$statsAct[3]; 
					}	
				 	sessionAcctSetup('reload');
					$uRow=$_SESSION['usract'];
					?>
					<input type="hidden" name="masStatsTitle" id="masStatsTitle" value="Training, Agreements and Uploads" />
                    <div id="masStatsStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        <?php print $dspTitle?$dspTitle: 'Your MNRI<sup>&reg;</sup> level, transcripts, documents and agreements'; ?>
                    </div>
					<div style="text-align:left;">
					<?php if(!$dspGp || $dspGp=='onlineCoursework'){ ?>
						<div class="masStatsTitle">Online Coursework</div>
						<div class="masStatsData">Coursework resources have <a href="javascript:void(0);" onclick="openAcctOption('masCoursework');">moved here</a>.</div>
						<?php } if(!$dspGp || $dspGp=='traininglevel'){ 
							$csOrCit=$uRow['MNRI_class']=='' || $uRow['MNRI_class']=='Student'?0:1; ?>
                     <div class="masStatsTitle">Training Level <span style="color:#666;font-style:italic;"> &nbsp;&#x203a;&nbsp; Missing events? <a 
                     href="<?php print prepActionLink(58,'form','href'); ?>"  style="font-size:1em;color:#0193de;">Click here</a></span></div>
                     <div class="masStatsData">
                        <div style="padding:0px 0px 12px 0px;margin-bottom:10px;border-bottom:1px solid #ddd;">
                        <?php $levelSummary=mnriLevelCalc($uRow,'summary'); //show current training level summary 
                           if($uRow['MNRI_class']=='Student' && $_SESSION['usract']['memActive']){$levelSummary=str_replace('Student','Course Participant',$levelSummary);}
                           print $levelSummary;
                        ?>
                        </div>
                        <?php print checkPostCourseDue($_SESSION['usract']['id']); //if any course evaluations or assessments are outstanding before attendance credit is given, show links to those evals here ?>
                        <div style="padding:0px 0px 2px 10px;">
                           <img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" align="absmiddle" style="position:relative;top:-1px;margin-right:8px;" /> 
                           <a href="/content/templates/transcript.php?<?php print urlencode(base64_encode('tp=ed&mPDF=inline&tID='.$_SESSION['usract']['id'].'&em='.substr($uRow["eAdd"],0,10))); ?>"
                           target="_blank">Download Course Participant Record</a>
                        </div>
                        <div style="padding:0px 0px 2px 10px;">
                           <img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" align="absmiddle" style="position:relative;top:-1px;margin-right:8px;<?php print !$csOrCit?'opacity:.5;':''; ?>" /> 
                           <a <?php 
                           if(!$csOrCit){
										print 'href="javascript:alert(\'You must first be a Core In Training to download this transcript.\nHowever, your Course Participant Record is always available.\');"';
									}else{
										print 'href="/content/templates/transcript.php?'.urlencode(base64_encode('tp=cs&mPDF=inline&tID='.$_SESSION['usract']['id'].'&em='.substr($uRow["eAdd"],0,10))).'" target="_blank"';
									} 
									print !$csOrCit?' style="color:#bbb;text-decoration:none;"':''; ?>>Download Core <?php print $uRow['MNRI_cert_date']?'Specialist':'In Training'; ?> Transcript</a>
                        </div>
                        <?php 
                        $csCertsLive=customVarSetup('reqElements','userCoreSpecialistCertsLive');
								if($csCertsLive && (/*$_SESSION['usract']['MNRI_class']=='Core Specialist' ||*/ $_SESSION['usract']['MNRI_cert_date'])){ //1-31-24 - account CS cert download relies solely on MNRI_cert_date ?>
									<div style="padding:0px 0px 2px 10px;">
										<img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" align="absmiddle" style="position:relative;top:-1px;margin-right:8px;" /> 
										<a href="/content/templates/certificate-cs.php?prc=pdf&fdwn=1&crt=<?php print urlencode(base64_encode($_SESSION['usract']['id'].'|'.$_SESSION['usract']['MNRI_cert_date'].'|usr')); ?>" target="_blank">Download Core Specialist Certificate</a>
									</div>
                        <?php } 
								$instCertsLive=customVarSetup('reqElements','userInstructorCertsLive');
								if($instCertsLive && $_SESSION['usract']['MNRI_instructor']){ ?>
									<div style="padding:0px 0px 2px 10px;">
										<img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" align="absmiddle" style="position:relative;top:-1px;margin-right:8px;" /> 
										<a href="/content/templates/certificate.php?prc=pdf&fdwn=0&crt=<?php print urlencode(base64_encode('instacct|'.$_SESSION['usract']['id'].'|all')); ?>" target="_blank">Download Instructor Achievement Certificates</a>
									</div>
                        <?php }
								$certsLive=customVarSetup('reqElements','userCourseCertsLive');
								if($certsLive && $certsLive!=time()){ 
									if($certsLive==1 || processDB('queryRowCt',("SELECT id FROM events_usracts WHERE acctID='".$_SESSION['usract']['id']."' AND type LIKE 'course%' AND date>='".$certsLive."' LIMIT 1"))){ ?>
									<div style="padding:0px 0px 2px 10px;">
										<img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" align="absmiddle" style="position:relative;top:-1px;margin-right:8px;" /> 
										<a href="/content/templates/certificate.php?prc=pdf&fdwn=0&crt=<?php print urlencode(base64_encode('usracct|'.$_SESSION['usract']['id'])); ?>" target="_blank">Download Attendance Certificates</a>
										<?php if($certsLive>1){print '<div style="padding-left:26px;font-style:italic;color:#888;font-size:.9em;">Online certificates available for courses taken after '.date("n/j/y"/*"F jS, Y"*/,$certsLive).'</div>';} ?>
									</div>
                        <?php }} ?>
                        <!--<div style="padding:5px 0 0 0;color:#666;" class="text-normal-condensed">Missing courses in your profile? <a 
                        href="<?php #print prepActionLink(58,'form','href'); ?>"  style="font-size:1em;color:#0193de;">Click here</a> to request update.</div>-->
                     </div>
                       <?php } if(!$dspGp || $dspGp=='documents'){ ?>
                           <!--<div class="masStatsTitle">Agreements, Doc<span class="hide479">ument</span>s &amp; Waivers on File</div>-->
                           <div class="masStatsTitle">Agreements &amp; Documents</div>
                           <div class="masStatsData">
										<?php
										//include any available or required online forms
										$onlineForms=customVarSetup('onlineForms');
										$fmCkIDs=array();
										$fmCkIDs[$onlineForms['ed_bkgd'][0]]=$onlineForms['ed_bkgd'][1];
										if(customVarSetup('reqElements','ctAgmtReq') && ($_SESSION['usract']['MNRI_class']!='Core Specialist'&&!$_SESSION['usract']['MNRI_cert_date'])){
											$fmCkIDs[$onlineForms['ct_agmt'][0]]=$onlineForms['ct_agmt'][1];
											$ctFmOK=array_values(array_intersect($_SESSION['usract']['formSubmissions']['complete']['fIDs'],customVarSetup('onlineForms','ct_agmt',1)));
											if($ctFmOK){$fmCkIDs[$onlineForms['ct_agmt'][0]]=$ctFmOK[0];} //use completed contract form if one is available, even if not most current
										}
										if(customVarSetup('reqElements','csAgmtReq') && ($_SESSION['usract']['MNRI_class']=='Core Specialist'||$_SESSION['usract']['MNRI_cert_date'])){
											$fmCkIDs[$onlineForms['cs_agmt'][0]]=$onlineForms['cs_agmt'][1];
											$csFmOK=array_values(array_intersect($_SESSION['usract']['formSubmissions']['complete']['fIDs'],customVarSetup('onlineForms','cs_agmt',1)));
											#errorLogArray($_SESSION['usract']['formSubmissions']['complete']['fIDs']); errorLogArray(customVarSetup('onlineForms','cs_agmt',1)); errorLogArray($csFmOK);
											if($csFmOK){$fmCkIDs[$onlineForms['cs_agmt'][0]]=$csFmOK[0];} //use completed contract form if one is available, even if not most current
										}
										if($_SESSION['usract']['MNRI_instructor'] && customVarSetup('reqElements','instAgmtReq')){
											$fmCkIDs[$onlineForms['inst_agmt'][0]]=$onlineForms['inst_agmt'][1];
											$instFmOK=array_values(array_intersect($_SESSION['usract']['formSubmissions']['complete']['fIDs'],customVarSetup('onlineForms','inst_agmt',1)));
											if($instFmOK){$fmCkIDs[$onlineForms['inst_agmt'][0]]=$instFmOK[0];} //use completed contract form if one is available, even if not most current
										}
										//list online forms
										foreach($fmCkIDs as $fmCkTtl => $fmCkID){
											$qStr="SELECT _form_data.id,_form_data.formID,_form_data.acctID,_form_data.pswd,_form_data.tStamp,_form_data.draft,_form_setup.lookupURL,_form_setup.title,_form_setup.editPostSubmit,_form_setup.saveAsPDF,_form_setup.pdfOnSubmit ".
											"FROM _form_data JOIN _form_setup WHERE _form_data.acctID='".$_SESSION['usract']['id']."' AND _form_data.formID='".$fmCkID."' AND _form_setup.id=_form_data.formID ORDER BY _form_data.draft DESC LIMIT 1";
											@$fuRes=processDB('query',$qStr);
											if(processDB('rowCt',$fuRes)>0){
												$fuRow=processDB('assoc',$fuRes);
												#$pdfTitle=str_replace('"','',($fuRow['name']?$fuRow['name'].'-':($fuRow['eAdd']?decryptData(accessData('encstr'),$fuRow['eAdd']).'-':'')).$fuRow['title']).'-'.date("n.j.y",$fuRow['subTime']);
												$pdfTitle=str_replace('"','',$fuRow['title']).'-'.date("n.j.y",$fuRow['subTime']); //dont need name and email since this is downloaded by the account owner here
												$docs.='<li>'.($fuRow['draft']?'<span style="color:#660000;">':'').date("n/j/y",$fuRow['tStamp']).' - '.$fmCkTtl.' '.($fuRow['draft']?'<span style="color:#995a00;">Saved as Draft</span></span>':'Submitted').
												(!$fuRow['draft']&&($fuRow['saveAsPDF']||$fuRow['pdfOnSubmit'])?' &nbsp;|&nbsp; <a href="/frmpdf?'.urlencode(base64_encode($fuRow['formID'].'|'.$fuRow['pswd'].'|'.$_SESSION['usract']['id'].'|'.$pdfTitle)).'">PDF</a>':'').#Save
												($fuRow['draft']||$fuRow['editPostSubmit']?' &nbsp;'.($fuRow['draft']?'&#x203a;':'|').'&nbsp; <a href="/forms/'.$fuRow['lookupURL'].'?pv=1&frPwd='.$fuRow['pswd'].'&acctID='.$fuRow['acctID'].'">'.($fuRow['draft']?'Complete':'Edit').'</a>':'').
												'</li>';
											}else{
												$docs.='<li style="color:#660000;">'.$fmCkTtl.' &nbsp;&#x203a;&nbsp; <a href="'.prepActionLink($fmCkID,"form|_form_setup","href","").'">Complete Now</a></li>';
											}
										}
										//finally output the docs list
										if($docs){print '<ul>'.$docs.'</ul>';}
										?>
									</div>
							<?php } if(!$dspGp || $dspGp=='uploads'){ #error_log('dspGp: '.$dspGp);
							$datedDocs=customVarSetup('datedDocs'); 
							foreach($datedDocs as $dk => $dv){#error_log($dspSubGp.' - |'.$dk);
								if(!$dv['dateOnly'] && ($dspSubGp||!$dv['mnriLevels']||in_array($uRow['MNRI_class'],$dv['mnriLevels'])) && (!$dspSubGp || $dspSubGp==$dk || strpos($dspSubGp,'--'.$dk)!==false)){
									print '
									<div class="masStatsData2">
										<div class="masStatsTitle2">'.$dv['title'].
										($dv['note']&&!$uRow['myfile_'.$dk]?' <span class="hide479" style="color:#aaa;font-size:.9em;">&nbsp;&bull;&nbsp;</span> <span style="font-size:.9em;color:#880000;"><br class="show479" />'.
                              ($dv['notePfx']?($dv['notePfx']=='na'?'':$dv['notePfx']):'Scan/photo').' '.$dv['note'].'</span>':'').
										(customVarSetup('regAlerts',$dk)?' &nbsp; <a class="masAcctBtn2" style="font-size:.9em;display:inline-block;font-style:normal;padding:3px 5px 4px 5px;"  
										href="javascript:void(0);" onclick="'."showPopDiv('fl','".$dk."','regAlerts','".str_replace("'",'',$dv['title'])."',0,1,0,'',1,'',500,'');".'">Learn More</a>':'').
										($dv['libID']&&!$uRow['myfile_'.$dk]&&$dv['libDownloadTitle']!='na'?' <span style="color:#aaa;font-size:.9em;">&nbsp;&bull;&nbsp;</span> <a style="font-size:.9em;" href="'.prepActionLink($dv['libID'],"file|_media_uploads","href","").
                              '" target="_blank">'.($dv['libDownloadTitle']?$dv['libDownloadTitle']:'Download Form').'</a>':'').
										'</div>
										<table border="0" cellpadding="0" cellspacing="0">
											<tr><td style="padding-left:10px;">
												<div id="'.$dk.'Title"'.($uRow['myfile_'.$dk]?' style="padding-bottom:8px;"':'').'>';
													if(!$uRow['myfile_'.$dk]){
														#print '<span style="color:#660000;">No File Uploaded</span>';
													}else{ //allow showing submission complete even if no upload is availble - in case admin specifies that insurance has been received offline
														print ($uRow[$dk.'_date']?'<span style="color:#004400;">Submitted on '.date("n/j/y",$uRow[$dk.'_date']):'').'</span>'.
														($uRow[$dk.'_date']&&$uRow['myfile_'.$dk]?' &nbsp;&#x203a;&nbsp; ':'').
														($uRow['myfile_'.$dk]?'<a href="'.$uRow['myfile_'.$dk].'" target="_blank">Download</a>':''); #<a href="/_libs/file_download.php?fcdwn=1&src='.$uRow['myfile_'.$dk].'">Download</a>
													}
													print '
												</div>
												<div>
													<div id="'.$dk.'Upload" style="display:block;">
														<!--<span style="float:left;margin-right:10px;'.(!$uRow['myfile_'.$dk]?'color:#660000;':'').'" class="hide479">Upload '.(!$uRow['myfile_'.$dk]?'Now':'New').':</span>--><iframe 
														style="height:26px;width:100%;max-width:180px;margin:0px;padding:0px;" scrolling="no" frameborder="0" src="/content/pages/account-upload.php?fileArgs='.$dk.'"></iframe>
													</div>
												</div>
											</td></tr>
										</table>
									</div>';
								}
							} 
						 } 
						 if((!$dspGp || $dspGp=='instructing') && $_SESSION['usract']['MNRI_instructor'] && $_SESSION['usract']['assocCourses']){ ?>
                             <div class="masStatsTitle">Currently Instructing Courses</div>
                             <div class="masStatsData">
                                <ul><?php
                                $courses=explode('~',$_SESSION['usract']['assocCourses']); $courseIDs=array();
                                foreach($courses as $course){$course=explode('|',$course); $courseIDs[]=$course[1];}
                                $crsRes=processDB('query',"SELECT `title` FROM `events_setup` WHERE `id` IN ('".implode("','",$courseIDs)."') ORDER BY `title` ASC");
                                while($crsRow=processDB('assoc',$crsRes)){
                                    print '<li style="margin-bottom:4px;">'.$crsRow['title'].'</li>';
                                }
                                ?></ul>
                              </div>
						<?php } ?>
                        <!--<div class="masStatsTitle">Uploaded Files</div>
                        <div class="masStatsData"></div>-->
                        <!-- file uploads -->
						<script type="text/javascript">
                            function insShowUpload(insType){
                                $("#"+insType+"Upload").css('display','block');
                                $("#"+insType+"UploadNew").css('display','none');
                            }
                            function acctShowUploadedImg(imgPath,imgW,imgH,srcPath,insType){
                                //save the new file upload
                                $.get("/content/pages/account.php",{p:1,rt:'masStats',masStatsAct:insType,masStatsUpload:srcPath},
                                function(retVal){
                                    if(retVal.indexOf('success')==-1){
                                        alrt=retVal!=''?retVal:'Unable to save your file upload.  Please try again.'; alert(alrt);
                                        $("#"+insType+"Thumb").html('');
                                    }else{
                                        vals=retVal.split('|');
                                        $("#"+insType+"Thumb").html('<img src="'+vals[1]+'" alt="newAcctUpload" style="margin:0px;max-width:100%;height:auto;" />');
                                        $("#"+insType+"Title").css('padding-bottom','8px').html('Submitted on: '+vals[2]+' &nbsp;&#x203a;&nbsp; <a href="'+srcPath+'" target="_blank">Download</a>'); // &nbsp;|&nbsp; <a href="javascript:void(0);" onclick="location.reload();">Reload Page</a>
                                    }
                                });
                            }
                        </script>
                        <?php if($dspGp){ //put the nav buttons up here if showing a particular display group, otherwise it will be loaded twice if used below ?>
                            <div id="masStatsBtn" class="acctBtnDiv2">
                                <a href="javascript:void(0);" onclick="hidePopDiv('ac');<?php if($acctCloseWinReload){ ?>window.location.reload();<?php } ?>" class="cssBtn2">Close</a>
                            </div>
                        <?php } ?>
                    </div>
                    <?php if(!$dspGp){  ?>
                    <div id="masStatsBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
                    <?php } ?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masStats'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                 <div id="masCourseworkGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='masCoursework'){ob_start(); ?>
					<input type="hidden" name="masCourseworkTitle" id="masCourseworkTitle" value="Manuals and Course<span class='hide479'>work</span> Resources" />
					<div id="masCourseworkStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Your current coursework resources
                    </div>
					<div style="text-align:left;">
                  <div class="masStatsTitle">Available Resources<span style="color:#666;font-style:italic;"> &#x203a;&nbsp;Click <span class="hide599">titles </span>to view</span></div>
						<div class="masStatsData" style="margin-bottom:2px;">
							<?php 
						   //reload the user account to make sure current access permissions and status is shown
							sessionAcctSetup('reload');
							$uRow=$_SESSION['usract'];
							//check for current or renewable coursework resources
							$courseworkHTML=""; $courseworkArray=array(); 
							$acctCoursework=acctOnlineCoursework($_SESSION['usract']['id'],$_SESSION['usract'],'',1); 
                     $manOpts=acctPurchasableManuals($_SESSION['usract']); #errorLogArray($manOpts);
							foreach($acctCoursework as $k => $v){//error_log($k.' - '.$v['title']);errorLogArray($v);
								#if($v['purchaseOnly']){
								#	$courseworkArray[$v['title']][]='<li style="color:#777;"><a href="'.$v['purchaseURL'].'" class="payLink">$'.$v['purchaseCost'].' Buy</a> &#x203a; '.
								#	($v['post']?'Review':'Training').($v['vidCt']?' Video'.($v['vidCt']>1?'s':''):'').($v['vidCt']&&$v['yumpu']?' and ':'').($v['yumpu']?' Documents':'').($v['materialsExpire']?' ('.$v['materialsExpire'].' Day Access)':'').'</li>';
								#}else{
								if($v['manual']){
									$rsHTML='<li';
                           /*//11-2-26 - SKIP THIS - available purchases should already be accounted for here
                           if(!empty($manOpts[$k]) && !empty($manOpts[$k]['pdfDownloadDays'])){
                              $rsHTML.='><a style="color:#00517a;" href="'."javascript:manAccessAlert(".$manOpts[$k]['pdfDownloadDays'].",'".$manOpts[$k]['pdfDownloadURL']."');".'" target="_blank">Download Manual</a>'.
                              ' <span style="color:#aaa;"> : '.$manOpts[$k]['pdfDownloadDays'].' Day'.(intval($manOpts[$k]['pdfDownloadDays'])!=1?'s':'').' Remaining</span>';
                           }else*/if($v['manual']['accessExpired']){
										$rsHTML.=' style="color:#aaa;">Manual Download Expired</li>';
									}elseif($v['manual']['viewableOn']>time()){
										$tm=ceil(($v['manual']['viewableOn']-time())/86400); $rsHTML.=' style="color:#8a581d;">Manual Available in '.$tm.' Day'.($tm!=1?'s':'');
									}else{
										$rsHTML.='><a style="color:#00517a;" href="'.$v['manual']['url'].'" target="_blank">Download Manual</a>'.
										($v['manual']['expCk']&&($v['manual']['expDays']||$v['manual']['downAvail'])&&$_SESSION['masterPrefs']['materialAccessTimeDisp']=='yes'?
										' <span style="color:#aaa;"> : '.($v['manual']['downAvail']&&$v['manual']['downAvail']!=999?$v['manual']['downAvail'].' Download'.($v['manual']['downAvail']>1?'s':''):'').
										($v['manual']['downAvail']!=999&&$v['manual']['expDays']?' and ':'').($v['manual']['expDays']?$v['manual']['expDays'].' Day'.($v['manual']['expDays']!=1?'s':''):'').' Remaining</span>':'');
									}
									$rsHTML.='</li>';	
									$courseworkArray[$v['title']][]=$rsHTML;
								}
                        //2-28-23 check for additional PDFs
                        if($v['addlPDFs']){
                           foreach($v['addlPDFs'] as $v2){#errorLogArray($v2);
                              if(!$v2['accessExpired']){
                                 $rsHTML='<li><a style="color:#00517a;" href="'.$v2['url'].'" target="_blank">Download '.$v2['title'].'</a>'.
                                 ($v2['expCk']&&$v2['expDays']&&$_SESSION['masterPrefs']['materialAccessTimeDisp']=='yes'?' <span style="color:#aaa;"> : '.$v2['expDays'].' Day'.($v2['expDays']!=1?'s':'').' Remaining</span>':'').
                                 '</li>';
                                 $courseworkArray[$v['title']][]=$rsHTML;
                              }
                           }
                        }
								if($v['vids']||$v['yumpu']){
									if($v['vids']){#error_log('vids');
										$rsHTML='<li';
										if($v['vids']['accessExpired']){
											$rsHTML.=' style="color:#'.($v['vids']['purchaseURL']?'777':'aaa').';">';
											//add ability to re-purchase expired videos if offered
											if($v['resourcePurchase']){$p=$v['resourcePurchase'];
												$rsHTML.='<a href="'.$p['purchaseURL'].'" class="payLink">$'.$p['purchaseCost'].' Renew'.($p['materialsExpire']?' '.$p['materialsExpire'].' Day Access':'').'</a> &#x203a; ';
											}
											$rsHTML.=($v['post']?'Review':'Training').(/*$v['yumpu']['docs']?' Resources':*/' Video'.($v['vids']['vidCt']>1?'s':'')).' Access Expired';
										}elseif($v['vids']['viewableOn']>time()){
											$tm=ceil(($v['vids']['viewableOn']-time())/86400); $rsHTML.=' style="color:#8a581d;">'.($v['post']?'Review':'Training').' Video'.($v['vids']['vidCt']>1?'s':'').
											($v['quiz']&&!$v['quiz']['submit']&&!$v['quiz']['draft']?' and Quiz':'').' Available in '.$tm.' Day'.($tm!=1?'s':'');
										}else{
											$rsHTML.='><a style="color:#00517a;" href="'.$v['vids']['url'].'">'.($v['post']?'Review':'Training').' Video'.($v['vids']['vidCt']>1?'s':'').'</a>'
											.($v['vids']['expCk']&&$v['vids']['expDays']&&$_SESSION['masterPrefs']['materialAccessTimeDisp']=='yes'?' <span style="color:#aaa;"> : '.$v['vids']['expDays'].' Day'.($v['vids']['expDays']!=1?'s':'').' Remaining</span>':'');
										}
										$rsHTML.='</li>';
										$courseworkArray[$v['title']][]=$rsHTML;
									}
									if($v['yumpu'] && $v['yumpu']['viewableOn']<=time()){
										foreach($v['yumpu']['docs'] as $y){
											if($v['yumpu']['expCk']&&$v['yumpu']['expDays']<1&&$v['vids']){continue;}//DONT show yumpu expired if videos are available and showing expired already
											$rsHTML='<li';
											if($v['yumpu']['expCk']&&$v['yumpu']['expDays']<1){$rsHTML.=' style="color:#aaa;">'.($v['post']?'Review':'Training').' Documents Access Expired';}
											elseif($v['yumpu']['viewableOn']>time()){$tm=ceil(($v['yumpu']['viewableOn']-time())/86400); $rsHTML.=' style="color:#8a581d;">'.($v['post']?'Review':'Training').' Documents Available in '.$tm.' Day'.($tm!=1?'s':'');}
											else{$rsHTML.='><a style="color:#00517a;" href="'.$y['url'].'">'.(count($v['yumpu']['docs'])==1?($v['post']?'Review':'Training').' Documents':$y['title']).'</a>'
												.($v['yumpu']['expCk']&&$v['yumpu']['expDays']&&$_SESSION['masterPrefs']['materialAccessTimeDisp']=='yes'?' <span style="color:#aaa;"> : '.$v['yumpu']['expDays'].' Day'.($v['yumpu']['expDays']!=1?'s':'').' Remaining</span>':'');
											}
											$rsHTML.='</li>';
											$courseworkArray[$v['title']][]=$rsHTML;
										}
									}
								}elseif($v['resourcePurchase']){$p=$v['resourcePurchase'];
									$courseworkArray[$p['title']][]='<li style="color:#777;"><a href="'.$p['purchaseURL'].'" class="payLink">$'.$p['purchaseCost'].' Buy</a> &#x203a; '.
									($p['post']?'Review':'Training').($p['vidCt']?' Video'.($p['vidCt']>1?'s':''):'').($p['vidCt']&&$p['yumpu']?' and ':'').($p['yumpu']?' Documents':'').($p['materialsExpire']?' ('.$p['materialsExpire'].' Day Access)':'').'</li>';
								}	
								if($v['quiz'] && ($v['quiz']['viewableOn']<=time() || $v['quiz']['submit'] || $v['quiz']['draft'])){
								   #if($v['quiz'] && (!$v['vids'] || ($v['vids']['viewableOn']<=time()/* && (!$v['vids']['expCk'] || $v['vids']['expDays']>0)*/) || $v['quiz']['submit'] || $v['quiz']['draft'])){
									#if((!$v['quiz']['submit']&&!$v['quiz']['draft']) && $v['vids'] && $v['vids']['viewableOn']>time()){
									#	$tm=ceil(($v['vids']['viewableOn']-time())/86400); $curCourseworkHTML.='<li style="color:#8a581d;">Pre-Class Quiz Available in '.$tm.' Day'.($tm!=1?'s':'').'</li>';
									#}else{
										$courseworkArray[$v['title']][]='<li><a style="color:#00517a;" href="'.($v['quiz']['submit']&&!$v['quiz']['draft']?$v['quiz']['pdf']:$v['quiz']['url']).'">'.($v['post']?'Post':'Pre').'-Class Quiz <span style="color:#aaa;">:</span> '.
										($v['quiz']['draft']?'<span style="color:#995a00;">Saved as Draft</span>':
										($v['quiz']['submit']?'<span style="color:#006600;">Complete &#x203a; Save PDF</span>':'<span style="color:#aa0000;">Not Taken</span>')).'</a></li>';
									#}
								}
								//11-25-20 - check for additional resources added to specific events
								if($v['addl']){
									$rsHTML='<li';
									if($v['addl']['accessExpired']){
										$rsHTML.=' style="color:#aaa;">Additional Resource Access Expired';
									}elseif($v['addl']['viewableOn']>time()){
										$tm=ceil(($v['addl']['viewableOn']-time())/86400); $rsHTML.=' style="color:#8a581d;">Additional Resources Available in '.$tm.' Day'.($tm!=1?'s':'');
									}else{
										$rsHTML.='><a style="color:#00517a;" href="'.$v['addl']['url'].'">Additional Resources</a>'
										.($v['addl']['expCk']&&$v['addl']['expDays']&&$_SESSION['masterPrefs']['materialAccessTimeDisp']=='yes'?' <span style="color:#aaa;"> : '.$v['addl']['expDays'].' Day'.($v['addl']['expDays']!=1?'s':'').' Remaining</span>':'');
									}
									$rsHTML.='</li>';
									$courseworkArray[$v['title']][]=$rsHTML;
								}
								//6-7-21 - check for post course PDF link (permanent
								if($v['postPDF']){
									$rsHTML='<li';
									if($v['postPDF']['viewableOn']>time()){
										$tm=ceil(($v['postPDF']['viewableOn']-time())/86400); $rsHTML.=' style="color:#8a581d;">Post Course PDF Available in '.$tm.' Day'.($tm!=1?'s':'');
									}else{
										$rsHTML.='><a style="color:#00517a;" href="'.$v['postPDF']['url'].'" target="_blank">'.$v['postPDF']['title'].'</a>';
									}
									$rsHTML.='</li>';
									$courseworkArray[$v['title']][]=$rsHTML;
								}
							}
							ksort($courseworkArray);
							foreach($courseworkArray as $cTitle => $cLinks){
								$contID=alphaNumOnly($cTitle,0,1,1).rand(1000,9999);
								$courseworkHTML.='<div style="margin-bottom:10px;position:relative;">'.
								'<a href="javascript:void(0);" onclick="'."toggleContDiv('".$contID."','&#x02212;','','&#x0002B;','','','',0,0);".'" 
								style="text-decoration:none;display:block;background:#fff;border:1px solid #ccc;border-radius:3px;width:22px;height:20px;position:absolute;top:2px;text-align:center;"><strong 
								id="divTogTitle_'.$contID.'" style="position:relative;font-size:20px;line-height:1em;top:-3px;">&#x0002B;</strong></a><a style="position:relative;display:inline-block;margin-left:32px;line-height:1.4em;"
								href="javascript:void(0);" onclick="'."toggleContDiv('".$contID."','&#x02212;','','&#x0002B;','','','',0,0);".'">'.(substr($cTitle,0,4)=='MNRI'?str_replace('MNRI&reg; ','',$cTitle):$cTitle).'</a>'.
								'<div id="contDiv_'.$contID.'" style="display:none;"><div style="padding:6px 0 0 20px;"><ul>'.implode(' ',$cLinks).'</ul></div></div></div>';
							}
							print $courseworkHTML?$courseworkHTML:'<ul><li>No coursework resources available</li></ul>';
							?>
						</div>
						<div class="masStatsTitle">Available Manuals</div>
						<div class="masStatsData" style="margin-bottom:2px;">
                     <a href="#" id="manDownloadTrigger" target="_blank" style="position:fixed;z-index:-10;">&nbsp;</a>
                     <?php 
                     //check for hard copy manuals to purchase
                     $manOptsHTML=array();
                     if(!empty($manOpts)){//manOpts is set above so it can be used in the coursework resources area as well for previously purchased manuals
                        foreach($manOpts as $manOpt){
                           $manOptsHTML[$manOpt['title']]='<li style="color:#777;padding-top:3px;padding-bottom:6px;"><span style="color:#007700;">$'.$manOpt['purchaseCost'].'</span> &#x203a; 
                           <a href="'.$manOpt['hardPurchaseURL'].'" class="payLink">Hardcopy</a> or <a href="'.
                           ($manOpt['pdfDownloadURL']?"javascript:manAccessAlert(".$manOpt['pdfDownloadDays'].",'".$manOpt['pdfDownloadURL']."');".'" class="payLink payLink2"':$manOpt['pdfPurchaseURL'].'" class="payLink"').
                           '>PDF</a> &#x203a; '.$manOpt['title'].'</li>';
                        }						
                     }
                     if(!empty($manOptsHTML)){ ksort($manOptsHTML); ob_start(); ?>
                        <div style="margin-bottom:10px;position:relative;"><a href="javascript:void(0);" onclick="toggleContDiv('hcmanuals','&#x02212;','','&#x0002B;','','','',0,0);"
                        style="text-decoration:none;display:block;background:#fff;border:1px solid #ccc;border-radius:3px;width:22px;height:20px;position:absolute;top:2px;text-align:center;"><strong 
                        id="divTogTitle_hcmanuals" style="position:relative;font-size:20px;line-height:1em;top:-3px;">&#x0002B;</strong></a><a 
                        href="javascript:void(0);" onclick="toggleContDiv('hcmanuals','&#x02212;','','&#x0002B;','','','',0,0);"
                        style="position:relative;display:inline-block;margin-left:32px;line-height:1.4em;">View all manuals available for purchase or download</a>
                        <div id="contDiv_hcmanuals" style="display:none;"><div style="padding:6px 0 0 1px;"><ul><?php print implode(' ',$manOptsHTML); ?></ul></div></div></div>
                        <script>
                           function manAccessAlert(ds,dLnk){
                              if(confirm('You can download this manual for '+ds+' more day'+(ds!=1?'s':'')+".\nClick OK to download the manual now.")){
                                 $("#manDownloadTrigger").attr('href',dLnk);
                                 $("#manDownloadTrigger")[0].click();
                              }
                           }
                        </script>
                        <?php print ob_get_clean();	
                     }else{
                        print '<span style="color:#aaa;">No hard copy manuals available</span>';
                     } ?>
						</div>
                  <?php
                  //6-22-25 - add Supplemental Course Information if any available
                  $scRes=processDB('query',"SELECT c.id AS catID, m.* FROM _categories c JOIN _media_uploads m ON m.category=c.id WHERE c.id=143 AND m.approved=1");
                  if(processDB('rowCt',$scRes)>0){ ?>
                     <div class="masStatsTitle">Supplemental Course Information</div>
						   <div class="masStatsData" style="margin-bottom:2px;">
                        <?php 
                        $rInc=0;
                        while($scRow=processDB('assoc',$scRes)){ ?>
                           <div style="margin-bottom:10px;position:relative;"><a href="<?php print $scRow['libfile_1']; ?>" target="_blank"
                              style="text-decoration:none;display:block;background:#fff;border:1px solid #ccc;border-radius:3px;width:22px;height:20px;position:absolute;top:2px;text-align:center;"><strong 
                              id="divTogTitle_hcmanuals" style="position:relative;font-size:20px;line-height:1em;top:-3px;">&rsaquo;</strong></a><a 
                              href="<?php print $scRow['libfile_1']; ?>" target="_blank" style="position:relative;display:inline-block;margin-left:32px;line-height:1.4em;"><?php print $scRow['title']; ?></a>
                           </div>
                        <?php } ?>
                     </div>
                  <?php }
                  if(!customVarSetup('yumpuRetired')){
                     //check for any custom yumpu documents - event or user account specific only
                     if($_SESSION['usract']['yumpuLinks']=acctYumpuLinks($_SESSION['usract']['id'],$_SESSION['usract'],'',1)){ ?>
                        <div class="masStatsTitle">Additional Documents</div>
                        <div style="padding-top:15px;">
                           <table class="table1" width="100%">
                              <!--<thead>
                              <tr>
                                    <td align="center">View</td>
                                    <td align="left">Title</td>
                              </tr>
                              </thead>-->
                              <tbody>
                              <?php 
                              $rInc=0;
                              foreach($_SESSION['usract']['yumpuLinks'] as $yID => $yData){
                                    print '<tr class="'.($rInc%2?'':'').'">';
                                    print '<td align="center"><a href="'.$yData['url'].'"><img src="/_images/shared/_playback/magnifier.png" alt="play" width="30" height="30" align="absbottom"
                                    onmouseover="$(this).stop().animate({opacity:.7},300,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},300,\'easeOutQuad\');" /></a></td>';
                                    print '<td align="left" style="line-height:normal;">'.$yData['title'].'</td>';
                                    print '</tr>';
                                    $rInc++;
                              } ?>
                              </tbody>
                           </table>
                        </div>
                     <?php }
                     } ?>
                    </div>
                    <div id="masCourseworkBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masCoursework'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <!--END MAS ACCOUNT OPTS-->
                
               <div id="messagesGroup" class="acctGroup" style="display:none;">
                  <?php if(/*!$ajax || */$rt=='messages'){ ob_start(); ?>
                  <input type="hidden" name="messagesTitle" id="messagesTitle" value="<?php print accessData('accountMessagingSystem'); ?>" />
                  <div id="messagesStatusBar" class="acctStatusBar">
                     <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                     <?php print accessData('accountMessagingIntro'); ?>
                  </div>
                  <div id="acMessagesContainer">
                     <div class="acMessagesTitle">Messages:</div>
                     <div><div id="acMessagesContent"><?php $msgs="";
                     $mRes=processDB('query',"SELECT * FROM `messages` WHERE `acctID`='".$_SESSION['usract']['id']."' ORDER BY `date` DESC");
                     while($mRow=processDB('assoc',$mRes)){
                        $msgs.='<div class="msg'.ucwords($mRow['type']).'"><span>'.ucwords($mRow['type']).($mRow['type']=='answer'?'ed':'').' &bull; '.date("n.j.y",$mRow['date']).'</span> '.nl2br($mRow['message']).'</div>';
                     }
                     print $msgs?$msgs:'<div class="msgEmpty">No Messages Yet</div>';
                     ?>
                  </div></div>
                     <div class="acMessagesTitle">Question:</div>
                     <div><?php print accessData('accountMessagingDisabled')?'<div id="acMessagesDisabled">'.accessData('accountMessagingDisabled').'</div>':'<textarea class="acInputFull" rows="3" id="messages_question"></textarea>'; ?></div>
                  </div>
                  <div id="messagesBtn" class="acctBtnDiv2">
                     <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back<?php print accessData('accountMessagingDisabled')?' to Overview':''; ?></a>
						   <?php if(!accessData('accountMessagingDisabled')){ ?><a href="javascript:void(0);" onclick="processAcctOption('messages');" class="cssBtn1">Submit Question <span class="cssBtnArrow">&#x203a;</span></a><?php } ?>
                  </div>
                  <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='messages'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
               </div>
                
                <div id="documentsGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='documents'){ob_start(); ?>
					<input type="hidden" name="documentsTitle" id="documentsTitle" value="Documents" />
					<div id="documentsStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Download any of the documents saved in your account
                    </div>
                    <?php 
						//create array of all possible form names for use below - checking also for editPostSubmit and saveAsDraft options
						$rGlUL=$_SESSION['usract']['documents']?array_reverse(explode('|',$_SESSION['usract']['documents'])):array(); //show newest files first
                  if($GLOBALS['masSite']){
                     if($_SESSION['usract']['documents_watermark']){
                        $rGlUL=array_merge($rGlUL,unserialize($_SESSION['usract']['documents_watermark'],['allowed_classes'=>false]));
                     }
                     if($_SESSION['usract']['permLibFiles']){
                        $rsrcRes=processDB('query',"SELECT * FROM `_media_uploads` WHERE `id` IN (".str_replace('~',',',$_SESSION['usract']['permLibFiles']).") AND `approved`='1' AND `libfile_1`!=''");
                        while($rsrcRow=processDB('assoc',$rsrcRes)){
                           $rGlUL[]=$rsrcRow['libfile_1'];
                        }
                     }
                  }
                  $rCt=0;
						$returnData='<table cellpadding="4" cellspacing="0" border="0" width="100%">';
						#$returnData.='<tr class="tableHeader"><td class="bodySmallBold" colspan="5" style="white-space:nowrap;" align="center">'.$acctName.' : Uploaded Files</td></tr>';
						foreach($rGlUL as $k => $rGlNm){ $rCt++;
                     if(is_array($rGlNm)){
                        if($rGlNm['date'] && $rGlNm['date']<time()){continue;}//dont show if expired
                        $rGlnk='/onlinedocs?'.urlencode(base64_encode($_SESSION['usract']['id'].'|'.$_SESSION['usract']['id'].'|wmpdf|_usracts|documents_watermark|'/*.time()*/.'|rID_'.$rGlNm['rID']));
                        $rGlTl=$rGlNm['title'];
                        $rGlNm=$rGlNm['file'];
                     }else{
                        $rGlTl=str_replace('.enc','',basename($rGlNm));
                        $rGlnk='/_libs/file_download.php?fcdwn=1&src='.$rGlNm;
                     }
							if(file_exists($_SERVER['DOCUMENT_ROOT'].$rGlNm)){
								$rID=createID(8);
								$tSize=28;
								$returnData.='<tr>
                           <td valign="middle" align="center" style="width:1px;'.($rCt>1?'border-top:1px solid #ddd;':'').'"><a 
									href="'.$rGlnk.'"><img id="imgDwn_'.$rCt.'" name="imgDwn_'.$rCt.'" src="/_images/shared/_playback/download.png" border="0" alt="download" align="absbottom" width="30" height="30" /></a></td>
									<td align="center" valign="middle" style="white-space:nowrap;'.($rCt>1?'border-top:1px solid #ddd;':'').'"><a href="'.$rGlnk.'"><div style="width:'.$tSize.'px;overflow:hidden;">'.
									imageOutput(array('outputFolder'=>'fThumb','src'=>$rGlNm,'maxW'=>$tSize,'maxH'=>$tSize,'dispW'=>$tSize,'dispH'=>$tSize,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>1,'cropToW'=>1,'style'=>'float:left;')).'</a></div></td>'.
								   '<td align="left" valign="middle" style="'.($rCt>1?'border-top:1px solid #ddd;':'').'">'.$rGlTl;
                           #if($args['showSize']){
                              $fSize=round((filesize($_SERVER['DOCUMENT_ROOT'].$rGlNm)/1024)/1024,1);
                              if($fSize>1){$fSize.="MB";}else{$fSize=round(filesize($_SERVER['DOCUMENT_ROOT'].$rGlNm)/1024)."KB";}
                              $returnData.='<br /><strong>'.$fSize.'</strong>';
                           #}
                           $returnData.='</td>';
                           #if($args['showAge']){
                              $fDate=filemtime($_SERVER['DOCUMENT_ROOT'].$rGlNm);
                              $returnData.='<td align="center" valign="middle" class="hide479" style="'.($rCt>1?'border-top:1px solid #ddd;':'').'">'.date("n/j/y",$fDate)/*.date("n/j/y\\<\\b\\r\\>g:ia",$fDate)*/.'</td>';
                           #}
                        $returnData.='</tr>';
							}
						}
						$returnData.='</table>';
						print $returnData;
						?>
                    <div id="documentsBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='documents'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <div id="formsAcctGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='formsAcct'){ob_start(); ?>
					<input type="hidden" name="formsAcctTitle" id="formsAcctTitle" value="Completed / Draft Forms" />
					<div id="formsAcctStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Select any of your completed or draft forms below
                    </div>
                    <?php 
						//create array of all possible form names for use below - checking also for editPostSubmit and saveAsDraft options
						$fList=""; //$fSetupData=array(); $tRes=processDB('query',"SELECT `title`,`id`,`lookupURL`,`editPostSubmit`,`saveAsDraft`,`deletePostSubmit`,`saveAsPDF` FROM `_form_setup`");
						//while($tRow=processDB('assoc',$tRes)){$fSetupData[$tRow['id'].'_']=$tRow;}
						//@$fuRes=processDB('query',"SELECT `id`,`formID`,`acctID`,`name`,`eAdd`,`pswd`,`tStamp`,`draft` FROM `_form_data` WHERE `acctID`='".$_SESSION['usract']['id']."' ORDER BY `tStamp` DESC");
						$fuQ="SELECT f.id AS subID,f.formID,f.acctID,f.name,f.eAdd,f.pswd,f.tStamp AS subTime,f.draft,fs.* FROM _form_data AS f JOIN _form_setup AS fs ON f.formID=fs.id WHERE fs.userAcctSubShow='1' AND f.acctID='".$_SESSION['usract']['id']."' ORDER BY f.tStamp DESC";
						@$fuRes=processDB('query',$fuQ); #error_log($fuQ);
						while(@$fuRow=processDB('assoc',$fuRes)){
							if($fuRow['userAcctSubShow']){	//if($fuRow['draft']||$fSetupData[$fuRow['formID'].'_']['editPostSubmit']){ $pdfLink='/frmpdf?'.urlencode(base64_encode($row['formID'].'|'.$row['pswd'].'|'.$row['acctID'].'|'.$pdfTitle));
								#$pdfTitle=str_replace('"','',($fuRow['name']?$fuRow['name'].'-':($fuRow['eAdd']?decryptData(accessData('encstr'),$fuRow['eAdd']).'-':'')).$fuRow['title']).'-'.date("n.j.y",$fuRow['subTime']);
								$pdfTitle=str_replace('"','',$fuRow['title']).'-'.date("n.j.y",$fuRow['subTime']); //dont need name and email since this is downloaded by the account owner here
								$fList.='<li>'.
								date("n/j/y",$fuRow['subTime']).' : '.$fuRow['title'].($fuRow['name']&&!$fuRow['usrAcctNoDispName']?' &#x203a; '.$fuRow['name']:'').($fuRow['draft']?' <span style="color:#995a00;">[saved draft]</span>':'').
								(!$fuRow['draft']&&($fuRow['saveAsPDF']||$fuRow['pdfOnSubmit'])?' &nbsp;|&nbsp; <a href="/frmpdf?'.urlencode(base64_encode($fuRow['formID'].'|'.$fuRow['pswd'].'|'.$_SESSION['usract']['id'].'|'.$pdfTitle)).'">PDF</a>':'').#Save
								 ($fuRow['draft']||$fuRow['editPostSubmit']?' &nbsp;|&nbsp; <a href="/forms/'.$fuRow['lookupURL'].'?pv=1&frPwd='.$fuRow['pswd'].'&acctID='.$_SESSION['usract']['id'].'">Edit</a>':'').
								 ($fuRow['draft']||$fuRow['deletePostSubmit']?' &nbsp;|&nbsp; <a id="frmDelete'.$fuRow['subID'].'" href="javascript:void(0);" onclick="deleteAcctUsrForm('.$fuRow['subID'].');" style="color:#990000;">Delete</a>'.
								'<span id="frmDeleting'.$fuRow['subID'].'" style="display:none;">[Deleting]</span></li>':''); 
							}
						} 
						if(!$fList){ ?><p>* No completed or draft forms found *</p><?php }else{ ?><ul class="acctOverviewList"><?php print $fList; ?></ul><?php } ?>
                    <script type="text/javascript">
						function deleteAcctUsrForm(rID){
							if(confirm("Are you sure you want to permanently delete this form submission?  This cannot be undone.")){
								$("#frmDeleting"+rID).css('display','');
								$("#frmDelete"+rID).css('display','none');
								$.get("/content/pages/account.php",{p:1,rt:'formDelete',fID:rID},
								function(retVal){//alert('retVal:'+retVal);
									if(retVal!='success'){
										alrt=retVal!=''?retVal:'Unable to delete this form submission'; alert(alrt);
										$("#frmDeleting"+rID).css('display','none');
										$("#frmDelete"+rID).css('display','');
									}else{
										alert('This form submission has been deleted.');
										openAcctOption('formsAcct');
									}
								});
							}
						}
					</script>
                    <div id="formsAcctBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='formsAcct'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <div id="formsListGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='formsList'){ob_start(); ?>
					<input type="hidden" name="formsListTitle" id="formsListTitle" value="Available Forms" />
					<div id="formsListStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Select any of the available forms below
                    </div>
                    <?php 
						@$fpRes=processDB('query',"SELECT `id`,`action`,`title`,`lookupURL` FROM `_form_setup` WHERE `userAcctShow`='1' ORDER BY `dispOrder`+0 ASC, `id` ASC");
						if(processDB('rowCt',$fpRes)==0){ ?><p>* No forms found *</p><?php }else{ ?>
                            <ul class="acctOverviewList">
                            <?php while(@$fpRow=processDB('assoc',$fpRes)){
                                $pgURL=prepActionLink($fpRow['id'],$fpRow['action'],"href",($fpRow['lookupURL']?$fpRow['lookupURL']:$fpRow['title']));
                                print '<li><a href="'.$pgURL.'">'.ucfirst(strtolower($fpRow['title'])).'</a></li>'; 
                            } ?>
                            </ul>
                    <?php } ?>
                    <div id="formsListBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='formsList'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <div id="wishListGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='wishList'){ob_start(); ?>
					<input type="hidden" name="wishListTitle" id="wishListTitle" value="Wish List" />
                    <?php if(!$_SESSION['usract']['id']){ ?>
						<div class="acctStatusBarAlert">** Please log in to view account information **</div><?php 
					}else{ #look for wishList item IDs
						$wRecCt=0; $wRowCt=0; $wRows=array(); $wTbl=""; $wAlert="";
						@$uRes=processDB('query',"SELECT `wishList` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
						@$uRow=processDB('assoc',$uRes);
						if(!$uRow['wishList']){$wAlert='You do not have any wish list items';}
						else{
							$wSv=explode(',',$uRow['wishList']); $wIDs=array(); foreach($wSv as $v){$v=intval($v); if(!in_array($v,$wIDs)){$wIDs[]=$v;}} //generate a list of unique item IDs - there may be multiple wishlist items with options for any ID
							#print "SELECT * FROM `_estore_items` WHERE `approved`='1' AND `id` IN (".implode(',',$wIDs).") ORDER BY FIELD(`id`,".implode(',',$wIDs).")";
							@$wRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1' AND `id` IN (".implode(',',$wIDs).") ORDER BY FIELD(`id`,".implode(',',$wIDs).")");
							@$wRecCt=processDB('rowCt',$wRes);
							if($wRecCt<=0){$wAlert="Sorry, your saved items are no-longer available";}
							else{while($wRow=processDB('assoc',$wRes)){$wRows[$wRow['id'].'_']=$wRow;}}
						} 
						if($wRecCt>0){ ob_start(); //if any items were found, generate the wishlist table 
							?>
							<table id="shopCartTable" border="0" cellpadding="0" cellspacing="0" width="100%">
                                <thead>
                                <tr>
                                <td align="left" valign="middle" colspan="2">Item</td>
                                <?php if($acctPrefs['showInventory']){ ?>
                                	<td align="center" valign="middle">Status</td>
                                    <td align="center" valign="middle">Email&nbsp;Me&nbsp;When</td>
								<?php } ?>
                                <td align="right" valign="middle" width="1%">Price</td>
                                </tr>
                                </thead>
                                <tbody>
								<?php //retrieve any saved alert data for this user's wish list items
								$aRes=processDB('query',"SELECT * FROM `_estore_item_alerts` WHERE `acctID`='".$_SESSION['usract']['id']."'");
								$aItems=array(); while($aRow=processDB('assoc',$aRes)){$aItems[$aRow['itemID'].'_'.$aRow['itemOpt']]=$aRow['itemQty'];}
								//build the table - use the $wSv array to control what is shown here - because of item option selections, there may be multiple wish list items per estore_item row
								foreach($wSv as $wItm){
									$wItm=explode('|',$wItm); $wItmCkID=$wItm[0].'_'; $wItmOpt=$wItm[1];
									if(array_key_exists($wItmCkID,$wRows)){ //if found, update the layout with this item
										$wRow=$wRows[$wItmCkID]; $wRowCt++; $itmLink=prepActionLink($wRow['id'],'html|_estore_items',"href",urlPrepString($wRow['title']));
										$wItmInv=$wRow['inventory'];
										if($wItmOpt && $wRow['invArray']){
											$itemOpts=unserialize($wRow['invArray'],['allowed_classes'=>false]);
											$wItmInv=intval($itemOpts[$wItmOpt]['inventory']);
										}
										print '<tr class="'.($wRowCt%2==0?'even':'odd').'">';
										print '<td align="center" valign="middle" width="1%">';
										//show preview if available
										if($wRow['myimg_main']||$wRow['myimg_play']){ $wSrc=$wRow['myimg_main']?$wRow['myimg_main']:$wRow['myimg_play'];
											print '<a class="shopCartItemImgLink" href="'.$itmLink.'">'.imageOutput(array('outputFolder'=>'shopAccountThumbs','src'=>$wSrc,'format'=>'jpg','output'=>'img','cropToW'=>0,'cropToH'=>0,
											'maxW'=>$_SESSION['mediaDef']['shopAccountThumbs']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopAccountThumbs']['maxH'],'quality'=>$_SESSION['mediaDef']['shopAccountThumbs']['quality'])).'</a>';
										}else{
											print '--';
										}
										print '</td>
										<td align="left" valign="middle" class="shopCartItemTD"><a href="'.$itmLink.'">'.nl2br($wRow['title']).($wItmOpt?'<br />'.($wRow['optsTitle']?$wRow['optsTitle']:$acctPrefs['itemOptsTitle']).': '.$wItmOpt:'').'</a>';
										#print ($itemVals['category']?('<div class="shopCartCatTitle">('.$itemVals['category'].')</div>'):'');
										//if this item includes and editLink, create a button for that link
										print '</td>';
										if($acctPrefs['showInventory']){ 
											print '<td align="center" valign="middle" class="shopCartStatus">'.$wItmInv.'&nbsp;available</td>';
											print '<td align="center" valign="middle" class="shopCartStatus">';
											print '<select id="itmQtyAlertSelect_'.$wRow['id'].'" onchange="wishListAction('."'alert-from-list',".$wRow['id'].",'".$wItmOpt."','select'".');"><option value="noAlert">no email</option>';
											for($i=1;$i<intval($wItmInv);$i++){print '<option value="'.$i.'"'.($aItems[$wRow['id'].'_'.$wItmOpt]==$i?' selected':'').'>'.$i.' left</option>';}
											print '</select>';
											print '</td>';
										}
										print '<td align="right" valign="middle" class="shopCartPrice">'.
										($wRow['onSale']&&$wRow['salePrice']?'<span class="shopCartSalePrice">':'').
										'$'.number_format($wRow['onSale']&&$wRow['salePrice']?$wRow['salePrice']:$wRow['price'],2,'.','').
										($wRow['onSale']&&$wRow['salePrice']?'</span>':'');
										print '<div class="shopCartItemOpts">';
										if(!$acctPrefs['trackInventory'] || $wItmInv>0){print '<a href="javascript:wishListAction('."'add-to-cart',".$wRow['id'].",'".$wItmOpt."'".');">Add&nbsp;To&nbsp;Cart</a>';}
										print '<a href="javascript:wishListAction('."'remove-from-list',".$wRow['id'].",'".$wItmOpt."'".');">Remove</a></div></td>
										</tr>';
									}
								} ?>
								</tbody>
                            </table><?php
							#require_once("estore-content-forms.php"); FORMS NOW INCLUDED IN FOOTER-STANDARD.PHP
							$wTbl=ob_get_clean();
						}
						?>
                        <div style="position:relative;"><!--this enclosing div is needed to make sure the email icon stays aligned with the alert div-->
                            <div id="wishListStatusBar" class="acctStatusBar<?php print $wRowCt>0?'':'Alert'; ?>">
								<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
								<?php print $wRowCt>0?$wRowCt.' wish list item'.($wRowCt!=1?'s':''):($wAlert?$wAlert:'No items found'); ?>
                            </div>
                            <a href="javascript:void(0);" onclick="eWishList();" title="Email Your Wish List to a Friend" id="wishListEmailBtn">&nbsp;</a>
                        </div>
                        <?php print $wTbl; //output the wishlist table if available
					} ?>
                    <div id="wishListBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='wishList'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
                <div id="loginPagesGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='loginPages'){ob_start(); ?>
					<input type="hidden" name="loginPagesTitle" id="loginPagesTitle" value="Restricted Pages" />
                    <?php $rPgs=$_SESSION['usract']['loginPages']?1:0; ?>
					<div id="loginPagesStatusBar" class="acctStatusBar<?php print $rPgs?'':'Alert'; ?>">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        <?php print $rPgs?'Select any of the following members-only pages':'You do not have restricted page access'; ?>
                    </div>
                    <?php if($rPgs){ 
						//4-29-21 REQUIRE acctTitle value, allowing some acct req pages to NOT be listed here if desired
						$rRes=processDB('query',"SELECT * FROM `_page_setup` WHERE `loginReq`='1' AND `approved`='1'".(accessData('accountLoginPagesUnlistedOpt')?" AND `acctTitle`!=''":"")." ORDER BY `pageOrder`!='STAND ALONE' DESC, `pageOrder`+0 ASC");
						if(processDB('rowCt',$rRes)==0){ ?><p>* No pages found *</p><?php }else{ ?>
                            <ul class="acctOverviewList">
                                <?php while($rRow=processDB('assoc',$rRes)){
									switch($rRow['id']){
										## WOW PAGES ##
										/*case 49: print '<li><a href="'.prepActionLink($rRow['id'],'page','href').'">Members Toolkit</a></li>
										<li><a href="'.prepActionLink(33,'page','href').'?mo=1">Members Only News Feed</a></li>
										<li><a href="'.prepActionLink(23,'page','href').'?mo=1">Members Only Calendar</a></li>
										<li><a href="'.prepActionLink(39,'page','href').'">Members Resource Library</a></li>'; break;
										case 62: //create links to each of the working group update pages 
											print '<li><a href="'.prepActionLink(62,'page','href').'">All working group updates</a></li>'; 
										break;*/
										default: print '<li><a href="'.prepActionLink($rRow['id'],'page','href').'">'.($rRow['acctTitle']?$rRow['acctTitle']:$rRow['title']).'</a></li>'; break;
									}
								} ?>
                            </ul>
                    <?php } } ?>
                    <div id="loginPagesBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                    </div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='loginPages'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
				<div id="profileGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='profile'){ob_start(); ?>
					<input type="hidden" name="profileTitle" id="profileTitle" value="<?php if($acctCorpPanel){ ?>Personal <?php } ?>Profile" />
					<?php 
					if(!$_SESSION['usract']['id']){ ?>
						<div class="acctStatusBarAlert">** Please log in to view account information **</div><?php 
					}else{
						//if we're ONLY using gateway user data, set the $uRow array to mirror the usract session content, otherwise retrieve info from the local user account
						if(accessData('gatewayUserDataDisplay')){
							$uRow=$_SESSION['usract'];
						}else{
							$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
							$uRow=processDB('assoc',$uRes);
						}
						?>
					<div id="profileStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Update your <?php print $acctCorpPanel?'personal':'account'; ?> profile
                    </div>
						<!--<div class="acctStatusBar"></div>-->
						<table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
							<tr>
							<td width="30%" align="right">First Name:</td>
							<td width="70%" align="left"><input type="text" name="profile_firstName" id="profile_firstName" value="<?php print $uRow['firstName']; ?>" class="acInput" /></td>
							</tr><tr>
							<td align="right">Last Name:</td>
							<td align="left"><input type="text" name="profile_lastName" id="profile_lastName" value="<?php print $uRow['lastName']; ?>" class="acInput" /></td>
							</tr><?php
                            if(accessData('accountsCorp') && !accessData('accountsCorpSeparate') && !accessData('accountsCorpSkipName')){ ?><tr>
                                <td align="right">Company:</td>
                                <td align="left"><input type="text" name="profile_company" id="profile_company" value="<?php print $uRow['company']; ?>" class="acInput" /></td>
                                </tr><?php 
							} if(accessData('accountsPosition') || (accessData('accountsCorp') && !accessData('accountsCorpSeparate') && !accessData('accountsCorpSkipPos'))){ ?><tr>
                                <td align="right"><?php print accessData('accountsPosition')&&is_string(accessData('accountsPosition'))?accessData('accountsPosition'):'<span class="hide479">Title/</span>Position'; ?>:</td>
                                <td align="left"><input type="text" name="profile_position" id="profile_position" value="<?php print $uRow['position']; ?>" class="acInput" /></td>
                                </tr><?php 
							} if(accessData('accountsCorp') && !accessData('accountsCorpSeparate') && accessData('accountsTaxID')){ ?><tr>
                                <td align="right">Fed Tax ID:</td>
                                <td align="left"><input type="text" name="profile_taxID" id="profile_taxID" value="<?php print $uRow['taxID']; ?>" class="acInput" /></td>
                                </tr><?php 
							}
							?><tr>
							<td align="right">Email:</td>
							<td align="left"><input type="text" name="profile_eAdd" id="profile_eAdd" value="<?php print decryptData(accessData('encstr'),$uRow['eAdd']); ?>" class="acInput" /></td>
							</tr><?php 
							if(accessData('accountsAltEmail')){ ?><tr>
                            <td align="right">Alt Email:</td>
                            <td align="left"><input type="text" name="profile_eAdd_alt" id="profile_eAdd_alt" value="<?php print decryptData(accessData('encstr'),$uRow['eAdd_alt']); ?>" class="acInput" /></td>
                            </tr><?php } 
							if(accessData('accountsUserName')){ ?><tr>
                            <td align="right">Username:</td>
                            <td align="left"><input type="text" name="profile_userName" id="profile_userName" value="<?php print decryptData(accessData('encstr'),$uRow['userName']); ?>" class="acInput" /></td>
                            </tr><?php } 
							if(!accessData('accountsBasic') || accessData('gatewayUserDataDisplay')){ ?><tr>
                                <td align="right">Phone:</td>
                                <td align="left"><input type="text" name="profile_phone" id="profile_phone" value="<?php print $uRow['phone']; ?>" class="acInput<?php if(accessData('accountsPhoneType')){print 'SM acPhoneWithType';} ?>" /><?php 
								if(accessData('accountsPhoneType')){print phoneTypeSelect('profile_phone_type','phone_type',$uRow);} ?></td>
                                </tr><?php if(accessData('accountsAltPhone')){ ?><tr>
                                <td align="right">Alt Phone:</td>
                                <td align="left"><input type="text" name="profile_altPhone" id="profile_altPhone" value="<?php print $uRow['altPhone']; ?>" class="acInput<?php if(accessData('accountsPhoneType')){print 'SM acPhoneWithType';} ?>" /><?php 
								if(accessData('accountsPhoneType')){print phoneTypeSelect('profile_altPhone_type','altPhone_type',$uRow);} ?></td>
                                </tr><?php } ?><!--<tr>
                                <td align="right">Fax:</td>
                                <td align="left"><input type="text" name="profile_fax" id="profile_fax" value="<?php #print $uRow['fax']; ?>" class="acInput" /></td>
                                </tr>--><?php if(!accessData('accountsSkipAddress')){ ?><tr>
                                <td align="right"<?php /*if(accessData('accountsAddress2Line')){ ?> valign="top" style="padding-top:9px;"<?php }*/ ?>>Address:</td>
                    			<td align="left">
								<?php 
								$usrAddress=accessData('accountsAddress2Line')?explode("\r\n",$uRow['address']):array($uRow['address'],'');
								$intlInputs=accessData('accountsIntl')||$acctPrefs['globalShipping']||$acctPrefs['canadaShipping']?1:0;
								/*if(accessData('accountsAddress2Line')){?>
									<textarea name="profile_address" id="profile_address" rows="2" class="acInput"><?php print $uRow['address']; ?></textarea>
									<?php }else{*/ ?>
									<input type="text" name="profile_address" id="profile_address" value="<?php print $usrAddress[0]; ?>" class="acInput" />
									<?php //} ?>
									</td>
									</tr><?php if(accessData('accountsAddress2Line')){ ?><tr><td align="right"><?php print is_string(accessData('accountsAddress2Line'))?accessData('accountsAddress2Line'):'Apt/Suite'.($acctPrefs['noShipPOboxes']?'':'/PO') ?>:</td>
                    			<td align="left">
									<input type="text" name="profile_address2" id="profile_address2" value="<?php print $usrAddress[1]; ?>" class="acInput" />
									</td>
									</tr><?php } ?><tr>
									<td align="right">City:</td>
									<td align="left"><input type="text" name="profile_city" id="profile_city" value="<?php print $uRow['city']; ?>" class="acInput" /></td>
									</tr><tr>
									<td align="right" id="profile_state_td">State<?php if($intlInputs){ ?>/Prov<span class="mobileHide">ince</span><?php } ?>:</td>
									<td align="left"><?php 
									//setup correct states list depending on global shipping area
									if(accessData('accountsIntl')||$acctPrefs['globalShipping']){$stateSelect='statesprovincesInt';}
									elseif($acctPrefs['canadaShipping']){$stateSelect='statesprovinces';}
									else{$stateSelect='states';}
									print selectLists('profile_state',$stateSelect,@$uRow['state'],'',0,/*(!$intlInputs?'width:'.($stateSelect=='states'?120:100).'px;':'')*/'','',1); //7-29-21 input.css CSS controlled select sizes means can't set width
									#if($intlInputs){ ?></td></tr><tr><td align="right">Zip<?php if($intlInputs){ ?><span class="mobileHide">/Postal</span><?php } ?>:</td><td align="left"><?php /*}else{ ?><span style="margin:0px 5px 0px 10px;">Zip:</span><?php }*/ ?>
									<input type="text" name="profile_zip" id="profile_zip" value="<?php print $uRow['zip']; ?>" class="acInput<?php /*print !$intlInputs?'SM':'';*/ ?>"<?php /*if(!$intlInputs){ ?> style="width:<?php print $stateSelect=='states'?80:63; ?>px;"<?php }*/ ?> /></td>
									</tr><?php if($intlInputs){ #only show country select if international shipping is available ?><tr>
									<td align="right">Country:</td>
									<td align="left"><?php 
									$selName=(accessData('accountsIntl')||$acctPrefs['globalShipping']?(accessData('accountsCountryCodes')?'countryCodes':'countries'):'usCanada');
									$selDef=(@$uRow['country']?$uRow['country']:(accessData('accountsCountryCodes')?'US':'United States'));
									print selectLists('profile_country',$selName,$selDef,'',0,'','',1); 
									#print selectLists('profile_country',(accessData('accountsIntl')||$acctPrefs['globalShipping']?'countries':'usCanada'),(@$uRow['country']?$uRow['country']:'United States'),'',0,'','',1); ?></td>
									</tr><?php } 
							} } 
							if($GLOBALS['masSite']){ ?><tr>
                                <td align="right">ASHA #:</td>
                                <td align="left"><input type="text" name="profile_ASHA" id="profile_ASHA" value="<?php print $uRow['ASHA']; ?>" class="acInput" /></td>
                                </tr><tr>
                                <td align="right">HPCSA #:</td>
                                <td align="left"><input type="text" name="profile_HPCSA" id="profile_HPCSA" value="<?php print $uRow['HPCSA']; ?>" class="acInput" /></td>
                                </tr><tr>
                                <td align="right">AHNA #:</td>
                                <td align="left"><input type="text" name="profile_AHNA" id="profile_AHNA" value="<?php print $uRow['AHNA']; ?>" class="acInput" /></td>
                                </tr>
							<?php } ?>
                     <?php if(accessData('accountCustomFields')){ //6-6-23 DBH optional extra custom fields
                     foreach(accessData('accountCustomFields') as $ak => $av){ ?><tr>
                        <td align="right"><?php print $av; ?>:</td>
                        <td align="left"><input type="text" name="profile_<?php print $ak; ?>" id="profile_<?php print $ak; ?>" value="<?php print $uRow[$ak]; ?>" class="acInput profile_custom" /></td>
                        </tr>
                     <?php }} ?>
                     <tr>
							<td align="right">Password:</td>
							<td align="left"><input type="password" name="profile_pswd" id="profile_pswd" value="<?php print @$_SESSION['usract']['pswd']?decryptData(accessData('encstr'),$_SESSION['usract']['pswd']):$profile_pswd; ?>" class="acInput" autocomplete="off" /></td>
							</tr><tr>
							<td align="right">Confirm Password:</td>
							<td align="left"><input type="password" name="profile_pswd2" id="profile_pswd2" value="<?php print @$_SESSION['usract']['pswd']?decryptData(accessData('encstr'),$_SESSION['usract']['pswd']):$profile_pswd2; ?>" class="acInput" autocomplete="off" /></td>
							</tr>
                     <?php if(!accessData('accountsCorpSeparate') && accessData('accountsProfileImg')){ ?><tr>
							<td align="right" valign="top" style="padding-top:9px;"><?php print is_string(accessData('accountsProfileImg'))?accessData('accountsProfileImg'):'Profile Photo'; ?>:<!--<div class="titleNote"></div>--></td>
							<td align="left" valign="top" style="padding-top:9px;">
								<div id="profileImgThumb">
									<?php if($uRow['myimg_1']){print imageOutput(array('outputFolder'=>'acct_thumb','src'=>$uRow['myimg_1'],'maxW'=>180,'maxH'=>140,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0,'style'=>'max-width:100%;height:auto;'));} ?>
								</div>
								<input type="hidden" name="profile_myimg_1" id="profile_myimg_1" value="<?php print $uRow['myimg_1']; ?>" />
								<iframe style="height:26px;width:100%;max-width:180px;margin:0px;padding:0px;" scrolling="no" frameborder="0" src="/content/pages/account-upload.php"></iframe>
								<script type="text/javascript">
									function acctShowUploadedImg(imgPath,imgW,imgH,srcPath){
										$("#profile_myimg_1").val(imgPath);
										$("#profileImgThumb").html('<img src="'+imgPath+'" alt="photo" style="margin:0px;max-width:100%;height:auto;" />');
									}
								</script>
							</td>
							</tr><?php } 
                     $txtMsgs=$_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] && $_SESSION['masterPrefs']['txtMsgActive']=='yes'?1:0; //MOORE sites
							$subscriptionCols=array();
							foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $subscCol => $subscTitle){ if(strpos($subscCol,'|')===false){ $subscriptionCols[]=$subscCol; ?>
								<tr>
								<td align="right" style="padding-top:12px;" valign="top"><input type="checkbox" name="profile_<?php print $subscCol; ?>" id="profile_<?php print $subscCol; ?>" value="1" <?php print $uRow[$subscCol]?' checked':''; ?> /></td>
								<td align="left" style="padding-top:12px;" valign="top"><div class="acctCheckboxOpts">
								<label for="profile_<?php print $subscCol; ?>"><?php print 
								$acctPrefs[$subscCol.'CheckboxMsg']?$acctPrefs[$subscCol.'CheckboxMsg']:($subscCol=='newsletter'&&$acctPrefs['acctSignupCheckboxMsg']?$acctPrefs['acctSignupCheckboxMsg']:
								"I would like to receive occasional email ".strtolower($subscTitle)." ".
                        ($subscCol=='newsletter'&&($txtMsgs||accessData('estoreActive'))?' and'.($txtMsgs?' text message':'').' special offers':'').
                        ($bizTitle?' from '.$bizTitle:'')).($txtMsgs?'<br /><span style="font-size:.85em;font-style:italic;">(msg &amp; data rates may apply)</span>':'');
								 ?><!--<br />(you can unsubscribe at any time)--></label>
								</div></td>
								</tr><?php 
							}}
							//create a javascript array of all subscription options for use in processing 
							if(count($subscriptionCols)>0){print '<script type="text/javascript">var subscriptionOpts=new Array(\''.implode("','",$subscriptionCols).'\');</script>';}
							/*error_log('<script type="text/javascript">var subscriptionOpts=new Array(\''.implode("','",$subscriptionCols).'\');</script>');*/
							if(!accessData('accountsCorpSeparate') && accessData('accountMembershipEmail') && $_SESSION['usract']['memEmailToggle']){ #include members only email if available ?><tr>
                            <td align="right" style="padding-top:12px;" valign="top"><input type="checkbox" name="profile_memEmails" id="profile_memEmails" value="1" <?php print $uRow['memEmails']?' checked':''; ?> /></td>
                            <td align="left" style="padding-top:12px;" valign="top"><div class="acctCheckboxOpts">
                            <label for="profile_memEmails"><?php print accessData('accountMembershipEmail'); ?></label>
                            </div></td>
                            </tr><?php } ## THIS IS NOW HANDLED ABOVE ## 
							/*if($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['blog']){ #include blog preference if available ?><tr>
                            <td align="right" style="padding-top:5px;" valign="top"><input type="checkbox" name="profile_blog" id="profile_blog" value="1" <?php print $uRow['blog']?' checked':''; ?> /></td>
                            <td align="left" style="padding-top:5px;" valign="top"><div class="acctCheckboxOpts">
                            <label for="profile_blog">I would like to receive new blog posts<!-- from <?php #print $_SERVER['HTTP_HOST']; ?>--><!--<br />(you can unsubscribe at any time)--></label>
                            </div></td>
                            </tr><?php }*/ ?><tr>
							<td align="left" colspan="2">
								<div id="profileBtn" class="acctBtnDiv">
								 	<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
									<a href="javascript:void(0);" onclick="processAcctOption('profile');" class="cssBtn1">Update Account <span class="cssBtnArrow">&#x203a;</span></a>
								</div>
							</td>
							</tr>
						</table>
					<?php 
					} ?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='profile'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
			
            	<div id="corpGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='corp'){ob_start(); ?>
					<input type="hidden" name="corpTitle" id="corpTitle" value="Professional Profile" />
					<?php 
					if(!$_SESSION['usract']['id']){ ?>
						<div class="acctStatusBarAlert">** Please log in to view account information **</div><?php 
					}else{
						//if we're ONLY using gateway user data, set the $uRow array to mirror the usract session content, otherwise retrieve info from the local user account
						if(accessData('gatewayUserDataDisplay')){
							$uRow=$_SESSION['usract'];
						}else{
							$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
							$uRow=processDB('assoc',$uRes);
						}
						//if we arrived here and this user does not have full corporate profile access, only show name, email and phone inputs - used by MAS for LACs
						$fullCorp=accessData('accountsCorpSeparate')&&(!accessData('accountsCorpMemReq') || (accessData('accountsCorpDirectory') && $_SESSION['usract']['memDirectory']) || (!accessData('accountsCorpDirectory') && $_SESSION['usract']['memCorp']))?1:0; 
						?>
					<div id="profileStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Update or modify your professional profile<?php if($GLOBALS['masSite']){ ?>
                         <div style="padding:5px 0 0 0;color:#666;" class="text-normal-condensed">Missing events in your profile? <a 
                         href="<?php print prepActionLink(58,'form','href'); ?>"  style="font-size:1em;color:#0193de;">Click here</a> to request update.</div><?php } ?>
                    </div>
						<!--<div class="acctStatusBar"></div>-->
						<table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
							<tr><?php if($fullCorp && !accessData('accountsCorpSkipPos')){ ?><tr>
                            <td align="right">Professional Title:</td>
                            <td align="left"><input type="text" name="corp_position" id="corp_position" value="<?php print $uRow['position']; ?>" class="acInput" /></td>
                            </tr><?php } if(!accessData('accountsCorpSkipName')){ ?>
							<td align="right">Business Name:</td>
							<td align="left"><input type="text" name="corp_company" id="corp_company" value="<?php print $uRow['company']; ?>" class="acInput" /></td>
							</tr><?php } if($fullCorp && accessData('accountsWebsite')){ ?><tr>
							<td align="right">Business Website:</td>
							<td align="left"><input type="text" name="corp_website" id="corp_website" value="<?php print $uRow['website']; ?>" class="acInput" /></td>
							</tr><?php } ?><tr>
							<td align="right">Business Phone:</td>
							<td align="left"><input type="text" name="corp_bPhone" id="corp_bPhone" value="<?php print $uRow['bPhone']; ?>" class="acInput" /></td>
							</tr><?php if(accessData('accountsCorpEmail')){ ?><tr>
							<td align="right">Business Email:</td>
							<td align="left"><input type="text" name="corp_beAdd" id="corp_beAdd" value="<?php print $uRow['beAdd']?decryptData(accessData('encstr'),$uRow['beAdd']):''; ?>" class="acInput" /></td>
							</tr><?php } if($fullCorp){ ?><tr>
                            <td width="30%" align="right">Business Address:</td>
                            <td width="70%" align="left"><input type="text" name="corp_bAddress" id="corp_bAddress" value="<?php print $uRow['bAddress']; ?>" class="acInput" /></td>
                            </tr><tr>
                            <td align="right">City:</td>
                            <td align="left"><input type="text" name="corp_bCity" id="corp_bCity" value="<?php print $uRow['bCity']; ?>" class="acInput" /></td>
                            </tr><tr>
                            <td align="right" id="corp_bState_td">State<?php if(accessData('accountsIntl')){ ?>/Prov<span class="mobileHide">ince</span><?php } ?>:</td>
                            <td align="left"><?php 
                            //setup correct states list depending on global shipping area
                            $intlInputs=accessData('accountsIntl')||$acctPrefs['globalShipping']||$acctPrefs['canadaShipping']?1:0;
                            if(accessData('accountsIntl')||$acctPrefs['globalShipping']){$stateSelect='statesprovincesInt';}
							elseif($acctPrefs['canadaShipping']){$stateSelect='statesprovinces';}
							else{$stateSelect='states';}
							print selectLists('corp_bState',$stateSelect,@$uRow['bState'],'',0,(!$intlInputs?'width:'.($stateSelect=='states'?120:100).'px;':''),'',1); 
							if($intlInputs){ ?></td></tr><tr><td align="right">Zip<span class="mobileHide">/Postal</span>:</td><td align="left"><?php }
							else{ ?><span style="margin:0px 5px 0px 10px;">Zip:</span><?php } ?>
							<input type="text" name="corp_bZip" id="corp_bZip" value="<?php print $uRow['bZip']; ?>" class="acInput<?php print !$intlInputs?'SM':''; ?>"<?php if(!$intlInputs){ ?> style="width:<?php print $stateSelect=='states'?80:63; ?>px;"<?php } ?> /></td>
                            </tr><?php if(accessData('accountsIntl')||$acctPrefs['globalShipping']||$acctPrefs['canadaShipping']){ #only show country select if international shipping is available ?><tr>
                            <td align="right">Country:</td>
                            <td align="left"><?php 
							$selName=(accessData('accountsIntl')||$acctPrefs['globalShipping']?(accessData('accountsCountryCodes')?'countryCodes':'countries'):'usCanada');
							$selDef=(@$uRow['country']?$uRow['country']:(accessData('accountsCountryCodes')?'US':'United States'));
							print selectLists('corp_bCountry',$selName,$selDef,'',0,'','',1); 
							#print selectLists('corp_bCountry',(accessData('accountsIntl')||$acctPrefs['globalShipping']?'countries':'usCanada'),(@$uRow['country']?$uRow['country']:'United States'),'',0,'','',1); ?></td>
							</tr><?php } if(accessData('accountsProfileImg')){ ?><tr>
							<td align="right" valign="top" style="padding-top:9px;"><?php print is_string(accessData('accountsProfileImg'))?accessData('accountsProfileImg'):'Profile Photo'; ?>:<!--<div class="titleNote"></div>--></td>
							<td align="left" valign="top" style="padding-top:9px;">
								<div id="profileImgThumb">
									<?php if($uRow['myimg_1']){print imageOutput(array('outputFolder'=>'acct_thumb','src'=>$uRow['myimg_1'],'maxW'=>180,'maxH'=>140,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0,'style'=>'max-width:100%;height:auto;'));} ?>
								</div>
								<input type="hidden" name="corp_myimg_1" id="corp_myimg_1" value="<?php print $uRow['myimg_1']; ?>" />
								<iframe style="height:26px;width:100%;max-width:180px;margin:0px;padding:0px;" scrolling="no" frameborder="0" src="/content/pages/account-upload.php"></iframe>
								<script type="text/javascript">
									function acctShowUploadedImg(imgPath,imgW,imgH){
										$("#corp_myimg_1").val(imgPath);
										$("#profileImgThumb").html('<img src="'+imgPath+'" alt="photo" style="margin:0px;max-width:100%;height:auto;" />');
									}
								</script>
							</td>
							</tr><?php } if(accessData('accountsBio')){ ?><tr>
							<td align="right" valign="top">Professional Bio:</td>
							<td align="left"><textarea name="corp_bio" id="corp_bio" class="acInput" rows="7"><?php print $uRow['bio']; ?></textarea></td>
							</tr><?php } if(accessData('accountsCorpDirectory')){ ?><tr>
                            <td align="right" style="padding-top:12px;" valign="top"><input type="checkbox" name="corp_directory" id="corp_directory" value="1" <?php print $uRow['directory']?' checked':''; ?> /></td>
                            <td align="left" style="padding-top:12px;" valign="top"><div class="acctCheckboxOpts">
                            <label for="corp_directory"><?php print intval(accessData('accountsCorpDirectory'))==0?accessData('accountsCorpDirectory'):'Include my profile in the directory'; ?></label>
                            </div></td>
                            </tr><?php } if(accessData('accountMembershipEmail') && $_SESSION['usract']['memEmailToggle']){ #include members only email if available ?><tr>
                            <td align="right" style="padding-top:12px;" valign="top"><input type="checkbox" name="corp_memEmails" id="corp_memEmails" value="1" <?php print $uRow['memEmails']?' checked':''; ?> /></td>
                            <td align="left" style="padding-top:12px;" valign="top"><div class="acctCheckboxOpts">
                            <label for="corp_memEmails"><?php print accessData('accountMembershipEmail'); ?></label>
                            </div></td>
                            </tr><?php }
							} //close $fullCorp check ?>
                            <tr>
							<td align="left" colspan="2">
								<div id="profileBtn" class="acctBtnDiv">
								 	<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back</a>
									<a href="javascript:void(0);" onclick="processAcctOption('corp');" class="cssBtn1">Update Profile <span class="cssBtnArrow">&#x203a;</span></a>
								</div>
							</td>
							</tr>
						</table>
					<?php 
					} ?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='corp'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
            
				<div id="ordersGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='orders'){ob_start(); ?>
					<?php $oTitle=accessData('eDonationsActive') && !accessData('estoreActive')?'Donation':'Order'; ?>
					<input type="hidden" name="ordersTitle" id="ordersTitle" value="<?php #print $oTitle; ?> <?php print /*accessData('eDonationsActive')?*/'Transaction'/*:'Purchase'*/; ?> History" />
					<?php 
					if(!$_SESSION['usract']['id']){ ?>
						<div class="acctStatusBarAlert">** Please log in to view account information **</div><?php 
					}elseif((accessData('eDonationsActive') || accessData('estoreActive')) && $rt=='orders'){ //ONLY load this data in ajax call - so it doesnt load TWICE (once when loading inital page code, then again on ajax)
						//only show transactions recorded on the gateway if configured - MUST GENERATE THE $orderCt AND $orders VARIABLES FOR USE BELOW
						if(accessData('gatewayTransactionsDisplay') && accessData('gatewayUserAccts') && accessData('gatewayProcessScript')){ ##ADD ERROR HANDLING FOR GATEWAY PROCESS FAILURE ##
							@$orders=$_SESSION['usract']['gatewayOrderData']; @$orderCt=count($orders); //gateway order data is collected during user session setup
						}else{
							@$oRes=processDB('query',"SELECT * FROM `_estore_transactions` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `deleted`!=1 AND `pmtStatus`!='unconfirmed' ORDER BY `submitDate` DESC");
							@$orderCt=processDB('rowCt',$oRes); $orders=array();
							if($orderCt>0){while($oRow=processDB('assoc',$oRes)){$orders[]=$oRow;}}
						}
						//continue if there are transactions to show
						if($orderCt==0){ ?>
							<div class="acctStatusBarAlert">No transactions recorded in this account</div><?php 
						}else{ 
							$reportOutput=accessData('acctOrdersReport'); //added for TLI - 9-29-20 - orders/donations report filter and download options ?>
							<div id="ordersStatusBar" class="acctStatusBar"<?php if($reportOutput){ ?> style="margin-bottom:0;border-bottom:0;"<?php } ?>>
                                <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a><!--cssBtn1-->
                                <?php print $orderCt.' './*(accessData('eDonationsActive')?*/'transaction'/*:'purchase')*//*.$oTitle*/.($orderCt!=1?'s':''); ?> found
                        	</div>
									<?php if($reportOutput){ ?>
									<div class="acctOrdersFilterDownload">
										<?php 
										$reportYears=array();
										foreach($orders as $oRow){ 
											$y=date("Y",$oRow['submitDate']);
											if(!array_key_exists('_'.$y,$reportYears)){$reportYears['_'.$y]='<option value="'.$y.'">'.$y.'</option>';}
										}	
										krsort($reportYears);
										?>
										<span>Show Year:</span>&nbsp; <select class="acInputSM" id="orderReportYear" onchange="acctOrderDispUpdate();"><option value="all">All</option><?php print implode('',$reportYears); ?></select>
										&nbsp;<span style="font-size:1.3em;">&#x203a;</span>&nbsp; <a href="javascript:void(0);" onclick="acctOrderDispDownload();" id="acctReportDownloadBtn">Download</a>
										<!--<img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" style="display:inline-block;position:relative;position:absolute;" align="baseline" />-->
									</div>
									<script>
										function acctOrderDispUpdate(){
											oYr=$("#orderReportYear").val();
											$(".acctOrdersList li").css('display','list-item');
											if(oYr && oYr!='all'){
												$(".acctOrdersList li").not(".itemYear_"+oYr).css('display','none');
											}
										}
										function acctOrderDispDownload(){
											$("#acctReportDownloadBtn").html('Downloading').addClass('acctReportDownloading');
											setTimeout(function(){$("#acctReportDownloadBtn").html('Download').removeClass('acctReportDownloading');},2000);
											top.location.href="<?php print $reportOutput.'?uid='.$_SESSION['usract']['id'].'&yr='; ?>"+$("#orderReportYear").val();
										}
									</script>
									<?php } //close donation filter/report controls ?>						
							<!--<div class="acctStatusBar"></div>-->
							<ul class="acctOrdersList">
								<?php //display receipts inline or new window - depending on setup val
								foreach($orders as $oRow){
									//show each order in two lines IF the current system has recurring donations available - this link gets too long for a single line layout
									$iTitle=""; 
									$twoLine=accessData('eDonationsActive') && accessData('eDonationsRecurring')?1:0;
									$pmtTypeDesc=$oRow['pmtType']=='order'?'Order':'Payment';
									$nextRecur="";
									//if this is an active recurring transaction, set variable with next auto transaction date
									if($oRow['pmtWithdrawal'] && $oRow['pmtFrequency'] && strpos($oRow['pmtFrequency'],'Every ')===0 && (!$oRow['pmtFreqEnd']||$oRow['pmtFreqEnd']>time())){
										$nextRecur='<span style="font-style:italic;color:#'.(strtotime($oRow['pmtWithdrawal'])<time()?'990000':'666').';font-weight:normal;">&nbsp;&nbsp;&#x203a;&nbsp;&nbsp;next '.strtolower($pmtTypeDesc).': '.$oRow['pmtWithdrawal'].'</span>';
									}
									//if this is a donations only system, assume only one item per order, and use that item name as the order title, rather than the order number
									if(accessData('eDonationsActive') && !accessData('estoreActive')){
										$items=$oRow['items']?unserialize($oRow['items'],['allowed_classes'=>false]):array(); #$itemCt=count($items); //unpack the item data
										foreach($items as $item){$iTitle.=($iTitle?'<br />':'')/*.'$'.$item['itemTotal'].' - '*/.$item['title'];}
									}else{
										$iTitle.=(!$iTitle?'#':'').$oRow['orderID'];
									}			
									#($oRow['pmtFrequency']?' <span style="font-weight:normal;">['.$oRow['pmtFrequency'].']</span>':'').
									//10-7-20 - adding payment schedule note for TLI recurring donations.  pmtSchedule indicates this is NOT an actual payment, but rather the record of a recurring donation schedule
									print '<li class="acctListItem itemYear_'.date("Y",$oRow['submitDate']).'">'.($oRow['pmtSchedule']?$oRow['pmtFrequency'].' '.(accessData('eDonationsRecurring')?'Gift':$pmtTypeDesc).' Schedule':date("n/j/y",$oRow['submitDate'])).
									' &nbsp;<span style="color:#999;font-weight:bold;">&#x000B7;</span>&nbsp; $'.$oRow['pmtTotal']. //&#x025FC; &curren; &loz;
									' &nbsp;<span style="color:#999;font-weight:bold;">&#x000B7;</span>&nbsp; '.$iTitle.
									($twoLine?'<div>':'').
									'<a id="id_o'.$oRow['id'].'"></a>';
									#setup receipt link - NOTE WE DO NOT offer receipts for gateway based transactions, since they may not have originated here
									if(!accessData('gatewayTransactionsDisplay')){
										print (!$twoLine?' &nbsp;':'').'<a class="acctShowOrderDetailLink" style="font-weight:normal;white-space:nowrap;" '.(!accessData('acctReceiptsInline')?
										'href="'.accessData('txnReceiptPath').'?'.urlencode(base64_encode($oRow['orderID'])).'" target="_blank">':
										'href="javascript:void(0);" onclick="acctShowOrderDetail(\'o'.$oRow['id'].'\','.($twoLine?1:0).');" id="divTogSign_o'.$oRow['id'].'">').(!$twoLine?'&#x203a;&nbsp; ':'').' show details</a>';
									}
									#setup payment/frequency options for recurring payments if available
									print ($oRow['pmtFrequency']||$oRow['pmtFreqEnd']?(!accessData('gatewayTransactionsDisplay')?' <span style="font-weight:normal;" class="hide767">&nbsp;|&nbsp;</span><div class="show767" style="height:1px;width:100%;"></div> ':'').
									($oRow['pmtFreqEnd']&&$oRow['pmtFreqEnd']<=time()?'<span style="font-weight:normal;font-style:italic;color:#aaa;"><!--&#x203a;-->recurring '.strtolower($pmtTypeDesc).' ended '.date("n/j/y",$oRow['pmtFreqEnd']).'</span>':'<a style="font-weight:normal;" 
									href="javascript:void(0);" onclick="acctShowRecurring(\'r'.$oRow['id'].'\',\''.strtolower($pmtTypeDesc).'\');" class="itemPmtUpdateLink"><!--&#x203a;-->'.
									'<span id="divTogSign_r'.$oRow['id'].'">modify '.$oRow['pmtFrequency']/*recurring*/.' '.(accessData('eDonationsRecurring')?'gift':strtolower($pmtTypeDesc)).'</span></a>'):'');
									print $nextRecur;
									if($oRow['pmtFrequency']&&(!$oRow['pmtFreqEnd']||$oRow['pmtFreqEnd']>time())){ //setup recurring payment adjustment controls 
										//set variable to DISALLOW direct editing of payment amount, which may be altered ONLY by changing frequency, OR not at all 
										//$amtFollowsFreq is currently custom for TLI -> this applies to pastor sponsorships
										$amtFollowsFreq=$oRow['pmtType']=='donation'&&$items['item']['psID']?1:0; 
										$noAmtMod=$amtFollowsFreq||$oRow['pmtType']!='donation'?1:0; //amount can ONLY be modified for certain types of donations
										$freqOpts=accessData('pmtFreqOpts');
										?>
                              <div id="contDiv_r<?php print $oRow['id']; ?>" class="acctToggleContainerDiv" style="display:none;">
											<div class="itemDispDiv">
												<input type="hidden" id="rpFreqOrig<?php print $oRow['id']; ?>" name="rpFreqOrig<?php print $oRow['id']; ?>" value="<?php print $oRow['pmtFrequency']; ?>" />
												<input type="hidden" id="rpAmtOrig<?php print $oRow['id']; ?>" name="rpAmtOrig<?php print $oRow['id']; ?>" value="<?php print $oRow['pmtTotal']; ?>" />
												<div><?php print $pmtTypeDesc; ?> Frequency:<?php #some payment gateways may not allow frequency modification (authorize.net, eTapestry, etc) so disable this in those cases
												if(!$oRow['pmtMethod'] || ((accessData('gatewayTransactionsDisplay') || accessData($oRow['pmtMethod'].'Process')=='gateway') && !accessData('gatewayRecurringUpdates') && !accessData('pmtFreqUseOnsitePmtData'))){ ?>
													<span style="font-style:italic;margin-left:6px;"><?php print $oRow['pmtFrequency']; ?></span>
													<input type="hidden" id="rpFreq<?php print $oRow['id']; ?>" name="rpFreq<?php print $oRow['id']; ?>" value="<?php print $oRow['pmtFrequency']; ?>" />
													<input type="hidden" id="rpFreqTitle<?php print $oRow['id']; ?>" name="rpFreqTitle<?php print $oRow['id']; ?>" value="<?php print $freqOpts[$oRow['pmtFrequency']]; ?>" />
												<?php }else{ ?><select 
                                       id="rpFreq<?php print $oRow['id']; ?>" name="rpFreq<?php print $oRow['id']; ?>" style="margin-left:10px;"<?php if($amtFollowsFreq){ ?> onchange="rpFreqAmtMod(<?php print $oRow['id']; ?>)"<?php } ?>>
                                       <?php 
                                       //use standard frequency options
                                       foreach($freqOpts as $val=>$ttl){if($val!='One-Time'){ //for min/max situations, the pmtFrequency value will match the title, NOT the value
                                          print '<option value="'.$val.'"'.($oRow['pmtFrequency']==$val/*||$oRow['pmtFrequency']==$ttl*/?' selected':'').'>'.$ttl.'</option>';
                                       }}
                                       ?>
                                       </select><?php print $nextRecur; //show next withdrawal date if available and applicable
												} ?></div>
												<div style="margin-top:6px;"><?php print $pmtTypeDesc; ?> Amount:<span style="margin-left:10px;margin-right:3px;">$</span><input 
												type="<?php print $noAmtMod?'hidden':'text'; ?>" style="width:120px;" id="rpAmt<?php print $oRow['id']; ?>" name="rpAmt<?php print $oRow['id']; ?>" value="<?php print $oRow['pmtTotal']; ?>" 
												 /><?php if($noAmtMod){ ?><span id="rpAmtDisp<?php print $oRow['id']; ?>" style="font-weight:bold;"><?php print $oRow['pmtTotal']; ?></span><?php } ?></div>
												<div style="margin-top:7px;" id="updateBtns<?php print $oRow['id']; ?>">
													<a href="javascript:void(0);" onclick="acctModifyRecurring(<?php print $oRow['id']; ?>,'<?php print strtolower($pmtTypeDesc); ?>',<?php print $noAmtMod; ?>,'update');" class="itemUpdateBtn"
                                                    >UPDATE <?php print $noAmtMod?$pmtTypeDesc.' Frequency':'Recurring '.$pmtTypeDesc.'s'; ?><!-- &#x00bb;--></a><!-- &nbsp;&nbsp;|&nbsp;&nbsp; --><a 
													href="javascript:void(0);" onclick="acctModifyRecurring(<?php print $oRow['id']; ?>,'<?php print strtolower($pmtTypeDesc); ?>',<?php print $noAmtMod; ?>,'end');" class="itemUpdateBtn"
                                                    >END Recurring <?php print $pmtTypeDesc; ?></a><?php if($oRow['pmtFreqEnd']&&$oRow['pmtFreqEnd']>time()){ 
													print '&nbsp;&nbsp; <span style="font-style:italic;color:#777;">(recurring '.strtolower($pmtTypeDesc).' expires on '.date("n/j/y",$oRow['pmtFreqEnd']).')</span>';
													} ?>
												</div>
												<div style="margin-top:7px;color:#888;font-style:italic;display:none;background:url(/_images/shared/_loading/circle-arrows.gif) left center no-repeat;padding-left:21px;" 
                                                id="updatingBtns<?php print $oRow['id']; ?>">Updating -- one moment please</div>
											</div>
										</div><?php
									}
									//show receipt in collapsable div
									print '<div id="contDiv_o'.$oRow['id'].'" class="acctToggleContainerDiv" style="display:none;">'.generateTxnEmail('receipt','id',$oRow['id'],array('success','',0),2).'</div>';
									print ($twoLine?'</div>':'').'</li>';
								}
								 ?>
							</ul>
                            <script type="text/javascript">
								//this function changes the amount value based on the frequency selection 
								function rpFreqAmtMod(rID){
									//first calculate the monthly value of the original amount based on the original frequency selection
									pAmt=$("#rpAmtOrig"+rID).val();
									switch($("#rpFreqOrig"+rID).val()){
										case 'Quarterly': pAmt/=4; break;
										case 'Yearly': pAmt/=12; break;
									}
									//now create the new amount based on the new frequency selection and a starting monthly value
									switch($("#rpFreq"+rID).val()){
										case 'Quarterly': pAmt*=4; break;
										case 'Yearly': pAmt*=12; break;
									}
									//lastly update the current payment amount hidden value AND display only HTML
									$("#rpAmt"+rID).val(pAmt);
									$("#rpAmtDisp"+rID).html(pAmt);
								}
							</script>
						<?php 
						}
					} ?>
					<div id="ordersBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
               	<!--<a href="javascript:void(0);" onclick="" class="cssBtn3">Download</a>-->
					</div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='orders'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
			
				<div id="orderStatusGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='orderStatus'){ob_start(); ?>
					<input type="hidden" name="orderStatusTitle" id="orderStatusTitle" value="Order Status" />
					<div id="orderStatusStatusBar" class="acctStatusBar"><?php 
					if($args){ ?>
                    <a href="javascript:void(0);" onclick="openAcctOption('orderStatus');">Click here</a> to search for another order<br />
                    or <a href="javascript:void(0);" onclick="openAcctOption('login');">login to your account</a> to view all orders
                    <?php }else{ ?>
					Enter your order number or <a href="javascript:void(0);" onclick="openAcctOption('login');">login to your account</a> to view all orders<?php } ?>
                    </div>
					<?php if($args){ //show receipt
						print generateTxnEmail('receipt','id',$args,array('success','',0),2);
                    }else{ ?>
                        <table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;" class="acctInputsTable">
                            <tr>
                            <td width="30%" align="right">Order&nbsp;Number:</td>
                            <td width="70%" align="left"><input type="text" name="orderStatus_num" id="orderStatus_num" value="" class="acInput" /></td>
                            </tr><tr>
                            <td align="left" colspan="2">
                                 <div id="orderStatusBtn" class="acctBtnDiv">
                                     <!--<a href="javascript:void(0);" onclick="openAcctOption('login');" class="cssBtn2"><span class="cssBtnArrow">&#x2039;</span> Account Login</a> - or -->
                                     <a href="javascript:void(0);" onclick="processAcctOption('orderStatus');" class="cssBtn1">Check Order Status <span class="cssBtnArrow">&#x203a;</span></a>
                                 </div>
                            </td>
                            </tr>
                        </table>
                    <?php } ?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='orderStatus'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
				<div id="itemsGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='items'){ob_start(); ?>
					<input type="hidden" name="itemsTitle" id="itemsTitle" value="Purchased Items" />
					<?php 
					if(!$_SESSION['usract']['id']){ ?>
						<div class="acctStatusBarAlert">** Please log in to view account information **</div><?php 
					}elseif($rt=='items'){ //ONLY load this data in ajax call - so it doesnt load TWICE (once when loading inital page code, then again on ajax)
						$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
						$uRow=processDB('assoc',$uRes); $uItems=$uRow['estoreItems']?unserialize($uRow['estoreItems'],['allowed_classes'=>false]):array(); $itemIDs=array(); $itemRecords=array(); $itemRecCt=0;
						if(count($uItems)>0){
							foreach($uItems as $k => $v){$itemIDs[]=$v['id'];}
                     $storeCats=!empty($_SESSION['masterPrefs']['shopCategorized']) && empty($_SESSION['masterPrefs']['shopMultiCats'])?1:0;
                     $iRes=processDB('query',"SELECT _estore_items.*".($storeCats?", _categories.title AS catTitle":"")." FROM _estore_items".($storeCats?" LEFT JOIN _categories ON _estore_items.category=_categories.id":"")." WHERE _estore_items.id IN ('".implode("','",$itemIDs)."')");
							while($iRow=processDB('assoc',$iRes)){$itemRecords['_'.$iRow['id']]=$iRow;}
							$itemRecCt=count($itemRecords);
						}
						//continue if there are items to show
						if($itemRecCt==0){ ?>
							<div class="acctStatusBarAlert">No items are currently available in this account</div><?php 
						}else{ 
							ob_start();
							?>
							<table id="shopCartTable" border="0" cellpadding="0" cellspacing="0" width="100%">
                                <thead>
                                <tr>
                                <td align="left" valign="middle" width="1%">Order&nbsp;Date</td>
                                <td align="left" valign="middle" colspan="2">Product</td>
                                <td align="center" valign="middle" width="1%"><?php 
								print (array_key_exists('download',$acctPrefs['availableItemTypes'])!==false?'Download':'').
								(array_key_exists('stream',$acctPrefs['availableItemTypes'])!==false?(array_key_exists('download',$acctPrefs['availableItemTypes'])!==false?'/':'').'Open':''); 
								?></td>
                                </tr>
                                </thead>
                                <tbody>
								<?php //retrieve any saved alert data for this user's wish list items
								$rowCt=0;
								foreach($uItems as $itmKey => $itemVals){ 
									$itemRecord=$itemRecords['_'.$itemVals['id']]; 
									$rowCt++; $itmLink=prepActionLink($itemVals['id'],'html|_estore_items',"href",urlPrepString($itemRecord['title']));
									print '<tr class="'.($rowCt%2==0?'even':'odd').'">';
									print '<td align="center" valign="middle" width="1%" style="white-space:nowrap;">'.date("n/j/y",$itemVals['date']).'</td>';
									print '<td align="center" valign="middle" width="1%">';
									//show preview if available
									if($itemRecord['myimg_main']||$itemRecord['myimg_play']){$imgSrc=$itemRecord['myimg_main']?$itemRecord['myimg_main']:$itemRecord['myimg_play'];
										print '<a href="'.$itmLink.'">'.imageOutput(array('outputFolder'=>'shopAccountThumbs','src'=>$imgSrc,'format'=>'jpg','output'=>'img','cropToW'=>0,'cropToH'=>0,'style'=>'display:block;',
										'maxW'=>$_SESSION['mediaDef']['shopAccountThumbs']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopAccountThumbs']['maxH'],'quality'=>$_SESSION['mediaDef']['shopAccountThumbs']['quality'])).'</a>';
									}else{
										print '--';
									}
									print '</td>
									<td align="left" valign="middle" class="shopCartItemTD"><a href="'.$itmLink.'">'.nl2br($itemRecord['title']).
                           ($itemVals['opt']?'<br />'.($itemRecord['optsTitle']?$itemRecord['optsTitle']:$acctPrefs['itemOptsTitle']).': '.$itemVals['opt']:'').'</a>'.
									($itemRecord['catTitle']?'<div class="shopCartCatTitle">('.$itemRecord['catTitle'].')</div>':'').
									'</td><td align="center" valign="middle" style="white-space:nowrap;">';
									if($itemRecord['itemType']=='download' && $itemRecord['libfile_file']){
                              ####################################################################################################################
										## 5-21-24 incorporate downloadAccessDays masterPrefs value to create download cutoff time based on purchase date ##
										####################################################################################################################
										print '<a href="/?'.urlencode(base64_encode('ftk|'.$itemVals['id'].'|'.$_SESSION['usract']['id'])).'"><img
										src="/_images/estore/download_norm.png" alt="Download" title="Download" id="dwnld'.$itemVals['id'].'"
										onmouseover="imageSwap(\'enter\',\'dwnld'.$itemVals['id'].'\');" onmouseout="imageSwap(\'leave\',\'dwnld'.$itemVals['id'].'\');" /></a><!--<br />('.$itemVals['downloads'].' downloads)-->';
									}elseif($itemRecord['itemType']=='stream' && $itemRecord['libfile_media']){
										################################################################################################################
										############## NOTE - NEED A WAY TO GET OR ATTACH TO AN ORDER NUMBER IN ORDER FOR THIS TO WORK! ################
										#print '<a href="'.siteHostURL().'?'.urlencode(base64_encode('mpd|'.$itemVals['id'].'|'.$orderID)).'" target="_blank">Open Media</a>';
										################################################################################################################
										print '<a href="javascript:void(0);" onclick="'.prepActionLink($itemVals['id'],'media|'.$itemVals['id'].'|_estore_items',"hrefWin").'"><img 
										src="/_images/estore/playback_norm.png" id="open'.$itemVals['id'].'"
										onmouseover="imageSwap(\'enter\',\'open'.$itemVals['id'].'\');" onmouseout="imageSwap(\'leave\',\'open'.$itemVals['id'].'\');" /></a>';
									}else{
										print '<span class="acctItemNotDownloadable">Not<br />Downloadable</span>';
									}
									print '</td></tr>';
								} ?>
								</tbody>
                            </table><?php
							$itemsTbl=ob_get_clean();
						} ?>
                        <div id="itemsStatusBar" class="acctStatusBar">
                            <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a><!--cssBtn1-->
                            <?php print $itemRecCt.' item'.($itemRecCt!=1?'s':''); ?> found
                        </div>
                        <?php print $itemsTbl; //output the items table if available
					} ?>
					<div id="itemsBtn" class="acctBtnDiv2">
						<a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
					</div>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='items'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
                </div>

                <div id="subscriptionsGroup" class="acctGroup" style="display:none;">
                  <?php if(/*!$ajax || */$rt=='subscriptions'){ob_start(); ?>
                  <input type="hidden" name="subscriptionsTitle" id="subscriptionsTitle" value="Subscriptions" />
                     <div id="subscriptionsStatusBar" class="acctStatusBar">Update or cancel your subscriptions</div>
                     <?php
                     if(!$sRes=processDB('query',"SELECT * FROM `_estore_subscriptions` WHERE `acctID`='".$_SESSION['usract']['id']."' ORDER BY `startDate` DESC")){ ?>
                        <p>* No subscriptions found *</p>
                     <?php }else{ ?>
                        <ul class="acctOrdersList">
                           <?php
                           $reorderFreq=pmtFreqTitles();
                           $renewalFreq=array('Monthly_'=>'Monthly'); if($_SESSION['masterPrefs']['memCostAnnual']){$renewalFreq['Annual_']='Annual';}
                           while($sRow=processDB('assoc',$sRes)){
                              $item=unserialize($sRow['item'],['allowed_classes'=>false]);
                              $showFail=$sRow['failDate'] && $sRow['failDate']>=$sRow['nextDate']?1:0;
                              $curFreq=$sRow['pmtFreq'].'_';
                              $freqList=$sRow['pmtType']=='reorder'?$reorderFreq:$renewalFreq;
                              $curFreqTitle=$freqList[$curFreq];
                              #if(strpos($item['title'],$curFreqTitle)!==false&&!$showFail){$curFreqTitle="";} //dont show the frequency title if it already appears as part of the item title (memberships)
                              if($curFreqTitle && $sRow['pmtType']=='renewal'){$curFreqTitle.=' Renewal';} //add suffix to renewal frequency types if being displayed
                              $actTtl=$sRow['pmtType']=='renewal'?'Renewal':(stripos($_SESSION['masterPrefs']['reorderCartNote'],'AutoShip')!==false?'AutoShip':'Reorder');
                              print '<li class="acctListItem"><a id="id_s'.$sRow['id'].'"></a>'.$item['title'].($item['qty']>1?' <span style="color:#20437D;"> &bull; Qty '.$item['qty'].'</span>':'').'<div style="padding:4px 0 3px 0;">';
                              if(!$sRow['endDate'] && $showFail){
                                 print '<img src="/_images/shared/icon_alert.png" alt="failed" class="acctPmtFailedIcon" /><span style="color:#cc0000;white-space:nowrap;">'.$actTtl.' failed on '.date('n/j/y',$sRow['failDate']).'</span> &nbsp;<a 
                                 href="javascript:void(0);" onclick="openAcctOption(\'pmtData\');">&#x203a;&nbsp; update payment</a></div><div style="padding:4px 0 3px 0;">';
                              }
                              if($sRow['endDate']){
                                 print '<span style="color:#660202;white-space:nowrap;">'.$actTtl.' Ended '.date("n/j/y",$sRow['endDate']).'</span>';
                                 if($sRow['pmtType']=='renewal' && $_SESSION['usract']['memExpDate']>time()/*$sRow['nextDate']>time()*/){
                                    print ' &nbsp;-&nbsp; <span style="color:#205600;white-space:nowrap;">Active until '.date("n/j/y",$_SESSION['usract']['memExpDate'])/*date("n/j/y",$sRow['nextDate'])*/.'</span>';
                                 }
                              }else{
                                 print '<span style="color:#205600;white-space:nowrap;" class="hide479">'.(!$curFreqTitle?'':$curFreqTitle).($showFail?'':($curFreqTitle?' - ':'').'</span><span 
                                 style="color:#'.($sRow['nextDate']<time()?'cc0000':'205600').';white-space:nowrap;margin-right:6px;">'.($sRow['trialEndDate']>time()?'Billing Begins':'Next '.$actTtl).' '.date("n/j/y",$sRow['nextDate']).'</span>').' 
                                 <a class="acctShowOrderDetailLink acctUpdateSubscriptionLink" 
                                 style="" href="javascript:void(0);" onclick="acctShowOrderDetail(\'s'.$sRow['id'].'\',0);" id="divTogSign_s'.$sRow['id'].'">&#x203a;&nbsp; Update or cancel this subscription</a></div>
                                 <div id="contDiv_s'.$sRow['id'].'" class="acctToggleContainerDiv acctFreqOptsToggleContainer">
                                    <div class="itemDispDiv">
                                       <div class="flex-container acctFreqOptsContainer">
                                          <div>
                                          <input type="hidden" id="sbCurFreq'.$sRow['id'].'" value="'.$sRow['pmtFreq'].'" />
                                          <div class="acctFreqOptTitle">Update '.$actTtl.'</div> <select id="sbFreq'.$sRow['id'].'" onchange="sbUpdateBtnShow('.$sRow['id'].');">'; 
                                          foreach($freqList as $fk => $fv){
                                             print '<option value="'.$fk.'"'.($fk==$curFreq?' selected':'').'>'.$fv.'</option>';
                                          }
                                          print '</select></div><div><div class="acctFreqOptTitle">Cancel '.$actTtl.'</div> 
                                          <input type="checkbox" value="1" id="sbEndNow'.$sRow['id'].'" onchange="sbUpdateBtnShow('.$sRow['id'].');" /><label for="sbEndNow'.$sRow['id'].'" class="sbCancelLabel">Click to cancel</div>
                                    </div>
                                    <div id="sbUpdateBtns'.$sRow['id'].'" class="sbUpdateBtns"><a href="javascript:void(0);" onclick="processAcctOption(\'subscriptions\',\''.$sRow['id'].'\');" class="cssBtn1">Save Changes</a></div>
                                    <div class="sbUpdatingBtns" id="sbUpdatingBtns'.$sRow['id'].'">Updating -- one moment please</div>
                                 </div>';
                              } 
                              print '</li>';
                           } ?>
							   </ul>
                        <script>
                           function sbUpdateBtnShow(sID){
                              $("#sbUpdateBtns"+sID).css('display','block');
                           }
                        </script>
                     <?php } ?>
                     <div id="subscriptionsBtn" class="acctBtnDiv2">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                     </div>
                  <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='subscriptions'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				   </div>
                
                <div id="pmtDataGroup" class="acctGroup" style="display:none;">
					<?php if(/*!$ajax || */$rt=='pmtData'){ob_start(); ?>
					<input type="hidden" name="pmtDataTitle" id="pmtDataTitle" value="<?php if($_SESSION['usract']['memAutoRenewID']){print accessData('accountMembershipTitleShort')?accessData('accountMembershipTitleShort'):'Membership ';} ?> Payment Information" />
					<?php 
					if(!$_SESSION['usract']['id']){ ?>
						<div class="acctStatusBarAlert">** Please log in to view account information **</div><?php 
					}elseif(!accessData('accountPmtDataUpdate') && !$_SESSION['usract']['memAutoRenewID']){ ?>
						<div class="acctStatusBarAlert">** Payment information is not editable **</div><?php 
					}else{
						$updateOpts=array(); $pmtData=array();
						//if this member account has a recurring payment ID, get the input opts for this recurring payment
						if($_SESSION['usract']['memAutoRenewID'] && $_SESSION['usract']['memAutoRenewActive'] && $_SESSION['usract']['memAutoRenewMethod']){
							$updateOpts[]=$_SESSION['usract']['memAutoRenewMethod'];
						}
						//use the accountPmtDataUpdate array to determine whether or not the current payment type is available for updating
						if(accessData('accountPmtDataUpdate')){ #errorLogArray(accessData('accountPmtDataUpdate'));
							foreach(accessData('accountPmtDataUpdate') as $pMethod => $pOpts){
								//if user account will hold the updated payment info OR we're recording payment data updates in the estore_txn_updates table, make it available even if no orders have yet been placed
								if(in_array('usract',$pOpts)||accessData('saveUpdatePmtData')){$updateOpts[]=$pMethod;} 
								elseif(in_array('gateway',$pOpts)){ //if gateway is specified, there locally controlled subscription auto trasacions or some order placed via the gateway with txnID
									if(accessData('pmtFreqLocalAutoTxn')){$updateOpts[]=$pMethod;} //already checked for accessData('gatewayUserPmtData') in _setup.php to get this far
                           elseif(processDB('queryRowCt',"SELECT `id` FROM `_estore_transactions` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `pmtMethod`='".$pMethod."' AND `txnID`!='' AND `pmtStatus`!='unconfirmed' LIMIT 1")>0){$updateOpts[]=$pMethod;}}
								elseif(in_array('orders',$pOpts)){ //if only orders are used to hold updated payment info then there MUST be at least one current recurring payment order - recurring payments are the only ones updated
									$oQuery="SELECT `id` FROM `_estore_transactions` WHERE `acctID`='".$_SESSION['usract']['id']."' AND `pmtMethod`='".$pMethod."' AND `deleted`!='1' AND `pmtFrequency`!='' AND (`pmtFreqEnd`='' OR `pmtFreqEnd`>'".time()."') AND `pmtStatus`!='unconfirmed' LIMIT 1";
									if(processDB('queryRowCt',($oQuery))>0){$updateOpts[]=$pMethod;}
								}
							}
							//if payment data is being saved to the onsite user account, fetch any existing payment data here
							if(count($updateOpts)>0 && accessData('saveUserPmtData')){
								$uRes=processDB('query',"SELECT `pmt` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
								$uRow=processDB('assoc',$uRes);
								//setup payment password - this is ONLY used to decrypt saved payment data - session payment data will be encrypted with the default cryptPswd - since potentially not all users will be logged in
								$pmtPswd=$_SESSION['usract']['pswd']?decryptData(accessData('encstr'),$_SESSION['usract']['pswd']).accessData('getSalt'):0;
								if($uRow['pmt'] && $pmtPswd){$pmtData=unserialize(decryptData($pmtPswd,$uRow['pmt']),['allowed_classes'=>false]);}
							}
						}
						$showingUpdateOpts=$_SERVER['HTTPS']||!accessData('liveServer')?1:0;
						//now setup payment inputs
						if(count($updateOpts)==0){ ?>
                     <div class="acctStatusBarAlert">** No payment data recorded in this account **</div>
                  <?php }elseif(!$showingUpdateOpts){ ?>
                     <div class="acctStatusBarAlert">** Sorry, payment data can only be displayed on a secure page (HTTPS) **</div>
						<?php }else{ ?>
                     <div id="pmtDataStatusBar" class="acctStatusBar">
                        <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="acctStatusBarBackBtn">&nbsp;</a>
                        Update your payment information
                     </div>
                     <script type="text/javascript">
                        function updatePmtEditDisp(){
                           pmtTitle=$("#pmtData_pmtMethod :selected").text().toLowerCase();
                           $("#recurPmtUpdateTypeNote").html(pmtTitle);
                           pmtEdit=$("#pmtData_pmtMethod").val();
                           $("#recurPmtUpdateNote").css('display',pmtEdit==""||pmtEdit=='pp'||pmtEdit=='ppxpress'?'none':'block');
                           <?php if(accessData('saveUserPmtData')){ ?>
                              $("#pmtDeleteNote").css('display',pmtEdit==""||pmtEdit=='pp'||pmtEdit=='ppxpress'?'none':'block');
                              $("#pmtData_delete").prop('checked',false);
                           <?php } if($_SESSION['usract']['memAutoRenewID'] && $_SESSION['usract']['memAutoRenewActive'] && $_SESSION['usract']['memAutoRenewMethod']){ ?>
                              $("#pmtMemAutoEndNote").css('display',pmtEdit==""||pmtEdit!=$("#pmtData_memAutoRenewMethod").val()?'none':'block');
                              $("#pmtData_memAutoEnd").prop('checked',false);
                           <?php } 
                           foreach($updateOpts as $pOpt){ print '$("#tbl_'.$pOpt.'").css("display",pmtEdit!="'.$pOpt.'"?"none":"");'."\n"; } ?>
                        }
                        function closePmtEdits(dispUpdate=0){$("#pmtData_pmtMethod").val("");if(dispUpdate==1){updatePmtEditDisp();}}
                        function processPmtEdits(){
                           if($("#pmtData_pmtMethod").val()==''){alert('Please select a payment method to update');return;}
                           processAcctOption('pmtData');
                        }
								function toggleCurPmtEditOpts(boxCk){//console.log('pmtEdit: '+pmtEdit+', boxCk: '+boxCk);
									tblCk="#tbl_"+$("#pmtData_pmtMethod").val();
									if($(tblCk).length>0){
										$(tblCk).css('display',($("#pmtData_"+boxCk).prop('checked')==true?'none':''));
										if(boxCk=='memAutoEnd'){$("#recurPmtUpdateNote").css('display',(pmtEdit==""||pmtEdit=='pp'||pmtEdit=='ppxpress'||$("#pmtData_"+boxCk).prop('checked')==true?'none':'block'));}
                              $("#pmtDataUpdateBtn span.btnActionTitle").html(boxCk=='memAutoEnd'&&$("#pmtData_"+boxCk).prop('checked')==true?
                              'Cancel <?php print accessData('accountMembershipTitleShort')?accessData('accountMembershipTitleShort'):'Membership'; ?>':'Update Payment');
									}
								}

                        //cc number and type auto processing added 7-18-22 HODAG - shared with estore_billing.php
                        var ccPrevStr="";
                        var ccCardType="";
                        var ccAmexDivs=[4,10];
                        var ccCardDivs=[4,8,12];
                        function ccInputProcessAct(){//clean CC num and insert a dash at required intervals
                           /*All American Express card account numbers are embossed and begin with 37 or 34. This rule applies to all AmEx cards. By comparison, Visa card numbers begin with 4, Mastercard's start with 5 and Discover's — with 6.*/
                           ccCurStr=ccVal=$("#pmtData_ccNum").val();
                           ccVal = ccVal.replace(/\D/g,'').split("");
                           //detect card type and set type select if needed
                           if(ccVal.length>0 && ccVal.length<4){ //https://creditcardjs.com/credit-card-type-detection
                                 if(ccVal[0]=='3'){ccCardType='American Express';} //34 or 37 - 3 can also be diners club but we don't accept that so just 3 is OK
                                 if(ccVal[0]=='4'){ccCardType='Visa';}
                                 if(ccVal[0]=='5'){ccCardType='<?php print array_key_exists('MasterCard',accessData('acceptedCards'))?'MasterCard':'Mastercard'; ?>';}
                                 if(ccVal[0]=='6'){ccCardType='Discover';}
                                 if($("#pmtData_ccType").val()!=ccCardType){$("#pmtData_ccType").val(ccCardType);}
                           }
                           ccNewStr=""; 
                           for(i=0;i<ccVal.length;i++){
                                 ccNewStr+=ccVal[i];
                                 if(((ccCardType!='American Express' && ccCardDivs.indexOf(i+1)!=-1) || (ccCardType=='American Express' && ccAmexDivs.indexOf(i+1)!=-1)) && ((i+1)<ccVal.length||ccPrevStr.length<=ccCurStr.length)){ccNewStr+='-';}
                           } 
                           //console.log('prev: '+ccPrev.length+', cur: '+ccVal.length+', ccNewStr: '+ccNewStr);
                           $("#pmtData_ccNum").val(ccNewStr);
                           ccPrevStr=ccNewStr;
                        }
                     </script>
                     <table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;margin-bottom:6px;<?php if(count($updateOpts)==1){ print 'display:none;';} ?>" class="acctInputsTable">
                        <tr>
                        <td width="30%" align="right" style="color:#990000;">Payment Method:</td>
                        <td width="70%" align="left">
                           <select name="pmtData_pmtMethod" id="pmtData_pmtMethod" onchange="updatePmtEditDisp();" style=""><option value="">-- Select One --</option><?php
                              foreach($updateOpts as $pOpt){print '<option value="'.$pOpt.'">'.accessData('pmtKeys',$pOpt).'</option>';} ?>
                           </select>
                        </td>
                        </tr>
                     </table>
                     <?php 
							$ppOnly=count($updateOpts)==1 && $updateOpts[0]=='ppxpress'?1:0;
                     foreach($updateOpts as $pOpt){
                        print '<table id="tbl_'.$pOpt.'" border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;display:none;" class="acctInputsTable">';
                        switch($pOpt){
                           case 'ppxpress': ?>
                              <tr>
                                 <td width="30%" align="right" valign="top" style="font-weight:bold;">*</td>
                                 <td width="70%" align="left" valign="top" style="line-height:normal;">To modify recurring payments created via PayPal,<br />you will need to log into your PayPal account and<br />update or change your recurring payment source.</td>
                              </tr><?php
                           break;
                           case 'eft': ?>
                              <tr>
                                 <td width="30%" align="right"><span class="hide479">Bank </span>Account #:</td>
                                 <td width="70%" align="left"><input type="text" name="pmtData_eftAccount" id="pmtData_eftAccount" value="<?php
                                 $eftAct=$pmtData['eftAccount']?decryptData(accessData('encstr'),$pmtData['eftAccount']):"";
                              if($eftAct){for($i=0;$i<(strlen($eftAct)-3);$i++){print '*';} print substr($eftAct,-3);} ?>" class="acInput" /></td>
                              </tr>
                              <tr>
                                 <td width="30%" align="right"><span class="hide479">Bank </span>Routing #:</td>
                                 <td width="70%" align="left"><input type="text" name="pmtData_eftRouting" id="pmtData_eftRouting" value="<?php
                                 $eftRt=$pmtData['eftRouting']?decryptData(accessData('encstr'),$pmtData['eftRouting']):"";
                                 if($eftRt){for($i=0;$i<(strlen($eftRt)-3);$i++){print '*';} print substr($eftRt,-3);} ?>" class="acInput" /></td>
                              </tr><?php
                           break;
                           case 'cc': ?>
                              <?php #if($_SESSION['masterPrefs']['cartShowCardNameInput']){ //we cant relay on cart billing data, so include name and zip code here for possible update ?><tr>
                                 <td width="30%" align="right">Card Owner:</td>
                                 <td width="70%" align="left"><input type="text" id="pmtData_ccName" name="pmtData_ccName" value="<?php print $pmtData['ccName']?decryptData(accessData('encstr'),$pmtData['ccName']):""; ?>" class="acInput" /></td>
                              </tr><?php #} ?><tr>
                                 <td width="30%" align="right">Card Number:</td>
                                 <td width="70%" align="left"><input type="text" id="pmtData_ccNum" name="pmtData_ccNum" value="<?php 
                                 $ccn=$pmtData['ccNum']?decryptData(accessData('encstr'),$pmtData['ccNum']):"";
                                 if($ccn){for($i=0;$i<(strlen($ccn)-4);$i++){print '*';} print substr($ccn,-4);} ?>" class="acInput" maxlength="24" onkeyup="ccInputProcessAct();" /></td>
                              </tr><tr>
                                 <td width="30%" align="right">Card Type:</td>
                                 <td width="70%" align="left"><?php print selectLists('pmtData_ccType','cc',($pmtData['ccType']?decryptData(accessData('encstr'),$pmtData['ccType']):""),'',0); ?></td>
                              </tr><tr>
                                 <td width="30%" align="right">Expiration:</td>
                                 <td width="70%" align="left"><?php 
                                    print selectLists('pmtData_ccExpM','numMonth',($pmtData['ccExpM']?decryptData(accessData('encstr'),$pmtData['ccExpM']):""),'','','','acInputSM','mm').'<span class="acInputDivider">/</span>'.
                                    selectLists('pmtData_ccExpY','numYear',($pmtData['ccExpY']?decryptData(accessData('encstr'),$pmtData['ccExpY']):""),'','','','acInputSM','yyyy'); # MUST USE THE 4 DIGIT YEAR SELECT LIST - thats whats used in checkout # ?> 
                                 </td>
                              </tr><?php if($_SESSION['masterPrefs']['requireCVV']!='no'){ ?>
										<tr>
                                 <td width="30%" align="right">CVV Code:</td>
                                 <td width="70%" align="left">
                                    <div style="position:relative;">
                                       <input type="text" name="pmtData_ccCVV" id="pmtData_ccCVV" value="" style="width:70px;" /> 
                                       &nbsp;<a href="javascript:void(0);" onmouseover="$('#cvv2ol_help').css('display','block');" onmouseout="$('#cvv2ol_help').css('display','none');">Help</a>
                                       <img src='/_images/estore/cvv2help.jpg' id='cvv2ol_help' style="display:none;position:absolute;left:160px;top:-20px;"/>
                                    </div>
                                 </td>
                              </tr>
										<?php } ?>
                              <tr>
                                 <td width="30%" align="right">Billing Zip:</td>
                                 <td width="70%" align="left"><input type="text" id="pmtData_ccZip" name="pmtData_ccZip" value="<?php print $pmtData['ccZip']; ?>" class="acInputSM" /></td>
                              </tr>
                              <?php
                           break;
                        }
                        print '</table>';
                     }
                  } 
					} if($showingUpdateOpts && count($updateOpts)>0){ ?>
                  <table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;margin-top:8px;">
                     <tr>
                     <td align="left"><?php } if($showingUpdateOpts){ ?>
                        <div id="recurPmtOptions">
                           <div id="recurPmtUpdateNote">* Any recurring <span id="recurPmtUpdateTypeNote"></span> payments in your account will be updated.</div>
                           
                           <?php if(accessData('saveUserPmtData')){ #only show the delete option for locally stored payment data for now ?>
                           <div id="pmtDeleteNote" class="acctActionCallout">
                              <input name="pmtData_delete" id="pmtData_delete" type="checkbox" value="1" onchange="toggleCurPmtEditOpts('delete');" /><label 
                              for="pmtData_delete">Delete Saved Payment Information</label>
                           </div><?php } ?>
                           
                           <?php if($_SESSION['usract']['memAutoRenewID'] && $_SESSION['usract']['memAutoRenewActive'] && $_SESSION['usract']['memAutoRenewMethod']){ 
                           $memTitle=/*accessData('accountMembershipTitleShort')?accessData('accountMembershipTitleShort'):*/accessData('accountMembershipTitle');
                           $memTitle.=(strpos(strtolower($memTitle),'member')===false?' Membership':"").(strpos(strtolower($memTitle),'subscription')===false?' Subscription':""); ?>
                           <input type="hidden" name="pmtData_memAutoRenewMethod" id="pmtData_memAutoRenewMethod" value="<?php print $_SESSION['usract']['memAutoRenewMethod']; ?>" />
                           <div id="pmtMemAutoEndNote" class="acctActionCallout">
                              <input name="pmtData_memAutoEnd" id="pmtData_memAutoEnd" type="checkbox" value="1" onchange="toggleCurPmtEditOpts('memAutoEnd');" /><label 
                              for="pmtData_memAutoEnd">Cancel My <?php print $memTitle; ?></label>
                           </div><?php } ?>
                        </div>
                        <?php } //close showingUpdateOpts ?>
                        <div id="pmtDataBtn" class="acctBtnDiv<?php if(!$showingUpdateOpts || count($updateOpts)==0){print '2';} ?>">
                           <a href="javascript:void(0);" onclick="<?php if($showingUpdateOpts && count($updateOpts)>0){ ?>closePmtEdits();<?php } ?>openAcctOption('overview');" 
                           class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back<?php if(!$showingUpdateOpts || count($updateOpts)==0){print ' to Overview';} ?></a>
                           <?php if($showingUpdateOpts && count($updateOpts)>0){ ?>
                           <a href="javascript:void(0);" onclick="processPmtEdits();" id="pmtDataUpdateBtn" class="cssBtn1"><span class="btnActionTitle">Update Payment</span> <span class="cssBtnArrow">&#x203a;</span></a>
                           <?php } ?>
                        </div>
                        <?php if($showingUpdateOpts && count($updateOpts)>0){ ?>
                     </td>
                     </tr>
                  </table>
					<?php } //close showingUpdateOpts
					if($showingUpdateOpts && count($updateOpts)==1){ ?><script type="text/javascript">$("#pmtData_pmtMethod").val('<?php print $updateOpts[0]; ?>'); updatePmtEditDisp();</script><?php } ?>
					<?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='pmtData'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
				</div>
                
				<?php /* ## unused access request group - BE SURE TO CHECK CODE STRUCTURE IF EVER USING AGAIN ##
				<div id="reqGroup" class="acctGroup" style="display:none;">
					<?php if($ajax && $rt=='req'){ob_start();} ?>
                    <div style="font-size:.8em;line-height:normal;text-align:left;background:#dee6ef;padding:10px;margin-bottom:4px;">Complete the following information and submit your request for restricted access.</div>
					<table border="0" cellpadding="0" cellspacing="0" width="100%" style="line-height:normal;">
						<tr>
						<td width="30%" align="right" style="color:#990000;">Your&nbsp;Name:</td>
						<td width="70%" align="left"><input type="text" name="req_name" id="req_name" value="" style="width:170px;" /></td>
						</tr><tr>
						<td align="right" style="color:#990000;">Your&nbsp;Email&nbsp;Address:</td>
						<td align="left"><input type="text" name="req_eAdd" id="req_eAdd" value="" style="width:170px;" /></td>
						</tr><tr>
						<td align="right" style="color:#990000;" valign="top">Comments:</td>
						<td align="left"><textarea name="req_comments" id="req_comments" style="width:170px;height:40px;" ></textarea></td>
						</tr><tr>
						<td align="right">&nbsp;</td>
						<td align="left">
							<div id="reqBtn" class="acctBtnDiv">
								<div style="color:#000;border:1px solid #b5b5b5;background-color:#cee2c1;padding:5px 8px 5px 8px;font-size:.8em;line-height:12px;float:left;cursor:pointer;" 
								onmouseover="$(this).css({'backgroundColor':'#a5b3ca','color':'#04204f'});" onmouseout="$(this).css({'backgroundColor':'#cee2c1','color':'#000'});"
								onclick="processAcctOption('req');">Submit Request <span class="cssBtnArrow">&#x203a;</span></div>
							</div>
						</td>
						</tr>
					</table>
					<?php if($ajax && $rt=='pmtData'){$ajaxHTML=ob_get_clean();} ?>
				</div>
				*/ ?>
				
			   </form>
            <!-- MAS EXPENSES - must be outside acctForm because this has its own form container via the form builder and forms cannot be nested -->
            <div id="masExpensesGroup" class="acctGroup" style="display:none;">
				<?php if(/*!$ajax || */$rt=='masExpenses'){ob_start();
               $isEuroOrIntLAC=processDB("queryRowCt","SELECT `id` FROM `events` WHERE `lacID`='".$_SESSION['usract']['id']."' AND (`lacContractEuro`=1 OR `lacContractIntl`=1)  AND `startDate`>".(time()-(365*3*86400))." LIMIT 1"); //euro LAC in last 3 years
               ?>
                <input type="hidden" name="masExpensesTitle" id="masExpensesTitle" value="Expense Reporting Form<?php if(!$isEuroOrIntLAC){?> <a href='https://masgutovamethod.com/?bXw2Nzg=' target='_blank' class='masExpenseUserGuide'>User Guide</a><?php } ?>" />
                <div id="masExpensesStatusBar" class="acctStatusBar">
                    <a href="javascript:void(0);" onclick="empTimeAcctBackBtnAction();" class="acctStatusBarBackBtn" id="masExpensesBackBtn">&nbsp;</a><!--openAcctOption('overview');-->
                    Submit and track expense items
                    <?php if($isEuroOrIntLAC){ ?>
                     <div style="color:#990000;">Please enter all expenses as soon an event is complete.<br />This is required to generate the event financial report and payment invoice.</div>
                    <?php }else{
                        if(!$_SESSION['usract']['address']){ ?>
                        <div style="color:#990000;">
                              <!--<strong>NOTE:</strong> -->An address is required for reimbursement checks.<br class="hide479" />
                              <a href="javascript:void(0);" onclick="openAcctOption('profile');">Click&nbsp;here</a> to add your address to your account.&nbsp;
                              <a href="mailto:<?php print decryptData(accessData('encstr'),$_SESSION['masterPrefs']['expenseContactEmail']); ?>">Contact us</a> with questions.
                        </div>
                        <?php }else{ ?>
                        <div style="color:#07586f;">
                              <!--<strong>NOTE:</strong> -->Your account address will be used for reimbursement checks.<br class="hide599" /> 
                              <a href="javascript:void(0);" onclick="openAcctOption('profile');">Click&nbsp;here</a> to verify or update your address.&nbsp;
                              <a href="mailto:<?php print decryptData(accessData('encstr'),$_SESSION['masterPrefs']['expenseContactEmail']); ?>">Contact&nbsp;us</a> with questions.
                        </div>
                        <?php } ?>
                        <div style="color:#992222;">
                           All expenses must be submitted within <?php print customVarSetup('expenseRecLimit'); ?> days of the event. 
                        </div>
                     <?php } //close Euro LACs ?>
                </div>
                <div class="empTimeExpenseEncloseAccount">
					<?php 
					$rtSave=$rt; $actSave=$act;
                    $rt='html'; $frm='expense'; $act='setup'; require($_SERVER['DOCUMENT_ROOT']."/content/pages/exptime-content.php"); 
                    $rt=$rtSave; $act=$actSave;
                    ?>
                </div>
                <div id="masExpensesBtn" class="acctBtnDiv2">
                    <a href="javascript:void(0);" onclick="openAcctOption('overview');" class="cssBtn2 cssBtnBack"><span class="cssBtnArrow">&#x2039;</span> Back to Overview</a>
                </div>
                <?php $tmpHTML=ob_get_clean(); if($ajax&&$rt=='masExpenses'){$ajaxHTML=$tmpHTML;}else{print $tmpHTML;}} ?>
            </div>
            
		</div>
		<div style="clear:both;"></div>
	</div>
	<!--all variables and functions are in the account.js script - should be included in the site header so its accessible by the header account controls include (header-acct.php)-->
	<!--<script type="text/javascript" src="/_js/account.js"></script>-->
	<?php if($ajaxHTML){ ob_start(); } #if returning ajax HTML content, also reset the blur/focus controls for the current inputs ?>
	<script type="text/javascript">
		//when loading the account management script, attach onfocus and onblur functions to all account inputs
		$(document).ready(function(){
			//update the acctFocus variable whenever any input goes in or out of focus
			$("input").each(function(){
				$(this).focus(function(){acctFocus=$(this).attr('id');});
				$(this).blur=function(){acctFocus='';}
			});
			//refresh cufon titles if needed
			if(cufonUsed==1){Cufon.refresh();}
			//update the scrolling if needed
			updateAcctScroll();
         $("#usractRLO").val("<?php print empty($_SESSION['usract'])?"":encryptData(accessData('encstr'),$_SESSION['usract']['eAdd'].'||'.$_SESSION['usract']['id']); ?>");
         //console.log('ajx post, useractRLO: '+$("#usractRLO").val());
		});
	</script>
	<?php if($ajaxHTML){$ajaxHTML.=ob_get_clean();} ?>
	
	<script type="text/javascript">
		//$(document).ready(function(){ //no need to have this in doc ready, since it already follows the form HTML above
			//attach submit code to the form
			$("#acctForm").on("submit",function(){
				if($('#p').val()!=''){return true;}
				//if focus has been set, continue to process the form here
				if(acctFocus!=""){
					pAct=acctFocus.split('_');
					pAct=pAct[0];
					processAcctOption(pAct);
				}
				return false;
			});
		//});
		 
		//determine whether or not to process the account content via ajax or regular form submission
		//var acctAjax=<?php #print strpos($_SERVER['REQUEST_URI'],'/account')===false?1:0; ?>;
		var acctAjax=1;
		
		//open the initial account option group
		<?php 
      if(!empty($initAcctLoad)){$rt=$initRt;} //2-4-25 - we dont want to run ANY setup code above during initial account overlay load since it will be done in the openAcctOption function below 
		$initArgs='initArgs=1'; #'initArgs=1|tp='.$tp.'|id='.$id.'|tbl='.$tbl.'|rt='.$rt.'|act='.$act;
		$argsCheck=$_SESSION['acctRtSaved']?$_SESSION['acctRtSaved']:($reqVars?$reqVars:array());
		foreach($argsCheck as $k => $v){if(!is_array($v)){$initArgs.='||'.$k.'='.$v;}} #error_log('initArgs setup: '.$initArgs);
      ?>
      
		openAcctOption('<?php print $rt=='cart'?'login':$rt; ?>',1,'<?php print $rt=='cart'?'cart':$initArgs; //include all init values in arg string ?>');
	
	</script>
	
	<?php 
	//reconnect to current site database if needed
	if($_SESSION['sitePanels']['_usracts']['altDB']){connectDB();}
	//save any generated HTML
	$pHTML=ob_get_clean(); 
	if($ajaxHTML){print $ajaxHTML; exit;} //if ajaxHTML was created above, simply print out this HTML content and exit
	if(strpos($_SERVER['REQUEST_URI'],'/account')!==false){ //if we're setting up the account page, create the overlay div structure as the page content - NOTE that the account divs will NOT be setup in the footer on the account page
		#$content=$pHTML; $tbl='acctPage'; $tp='ac'; ob_start(); require_once("overlay.php"); $pData['actionContent']='<div id="acPopDiv" style="display:block;position:relative;width:'.(accessData('HTMLeditorW')-35).'px;"><div id="acPopContentDiv">'.ob_get_clean().'</div></div>';
		$pData['actionContent']="<script type='text/javascript'>skipPageHashProcess=1;$(document).ready(function(){showPopDiv('ac','','acctPage','login');});</script>";
		//display the rest of the page info normally
		require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
	}else{
		print $pHTML;
	}
}







?>