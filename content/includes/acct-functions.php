<?php 
## ACCOUNT FUNCTIONS ##

//function to reroute to account login if required
function checkAcctLogin($acctReq=0){ 
   global $page;
	//save the current URL for possible use below
	#$curURL=accessData('curHttp').$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];#error_log('here~'.$curURL.', acctReq: '.$acctReq);
	$curURL=siteHostURL().$_SERVER['REQUEST_URI'];
	//first check to see if there is a session idle timelimit and a user account session value
	if(accessData('acctTimeoutInt')>0 && @$_SESSION['usract']){
		//check to see if the session timeout value is less than the last access user account value - if it is, clear any existing user account and payment data
		if(@$_SESSION['usract']['lastAccess'] && accessData('acctTimeoutInt')<(time()-@$_SESSION['usract']['lastAccess'])/60){
			clearUserAcct();
		}else{
			//if the account is not being cleared, update the lastAccess value
			$_SESSION['usract']['lastAccess']=time();
		}
	}
	//next, if an account is required, but there is not one open that has access, reroute to the account login screen
	if($acctReq){
		if(empty($_SESSION['usract']['id'])){#error_log('here2~'.$curURL);
         //only set the loginWaitPage if we are not already in the account area - then goto the account login page
			#if(strpos($curURL,'account')===false){$_SESSION['loginWaitPage']=$curURL;}
			if($page!='account'){$_SESSION['loginWaitPage']=$curURL;}
			header("Location: ".siteHostURL().'/account/'); exit;
		}elseif(!@$_SESSION['usract']['loginPages']){ //if this user is logged in, but simply does not have access, show alert page
			header("Location: ".siteHostURL().'/restricted/'); exit;
		}
	}
	//if we are not currently in the account area, reset the loginWaitPage value
	#if(strpos($curURL,'account')===false){$_SESSION['loginWaitPage']=0;/*error_log('reset loginWaitPage');*/}
   if(!empty($_SESSION['loginWaitPage']) && $page!='account'){$_SESSION['loginWaitPage']="";/*error_log('reset loginWaitPage');*/}
}

//remove the usract and any saved payment data from the current session
function clearUserAcct(){#error_log('clearUserAcct');
	unset($_SESSION['usract']); unset($_SESSION['pp']); 
	if(!empty($_SESSION['cart'])){
		unset($_SESSION['cart']['cc']);unset($_SESSION['cart']['eft']);unset($_SESSION['cart']['pp']);unset($_SESSION['cart']['po']);
		/*//also remove any membership item from the cart if available
		if($_SESSION['cart']['items']['itemMembership']){
			$_SESSION['cart']['itemCount']-=1;
            if($_SESSION['cart']['items']['itemMembership']['weight']){$_SESSION['cart']['cartWeightTotal']-=$_SESSION['cart']['items']['itemMembership']['weight'];}
			unset($_SESSION['cart']['items']['itemMembership']);
		}*/
		//REMOVE any cart items that REQUIRE an active user account OR membership account - including membership purchase
		$curCartItems=$_SESSION['cart']['items'];
		foreach($curCartItems as $itmKey => $itemVals){
			if((/*$itemVals['userAcctReq'] &&*/ ($_SESSION['masterPrefs']['usrAcctReqForPricing'] || $_SESSION['masterPrefs']['usrAcctReqForPurchase']) && !$_SESSION['usract']['id']) ||
			($itemVals['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && !$_SESSION['usract']['memActive'] && !$_SESSION['usract']['memStoreBypass']) ||
			($itemVals['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && $_SESSION['usract']['id'] && !$_SESSION['usract']['memStoreAccess'] && !$_SESSION['usract']['memStoreBypass']))
			{
				$_SESSION['cart']['itemCount']-=$itemVals['qty'];
				if(!$itemVals['noShip'] && !$itemVals['pickupOnly'] && ($itemVals['itemType']=='physical'||($itemVals['itemType']=='membership' && $itemVals['weight']>0))){
					$_SESSION['cart']['cartWeightTotal']-=($itemVals['weight']*$itemVals['qty']);
				}
				unset($_SESSION['cart']['items'][$itmKey]);
			}
			/*#if($itemVals['usractReload']||$itemVals['usractRequired']){
				unset($_SESSION['cart']['items'][$itmKey]);
				#if($itemVals['usractReload']){
					updateItemStart('add',$itemVals['id'],$itemVals['qty'],$itemVals['itmOpt']);
				#}
			#}*/
		}
		unset($curCartItems);
		/*//reload any items that are user account login dependent - where some aspect of the item changes with logout (login updates wont work here, since this is called by sessionAcctSetup before new usract data is in session)
		$curCartItems=$_SESSION['cart']['items'];
		foreach($curCartItems as $itmKey => $itemVals){
			#if($itemVals['usractReload']||$itemVals['usractRequired']){
				unset($_SESSION['cart']['items'][$itmKey]);
				#if($itemVals['usractReload']){
					updateItemStart('add',$itemVals['id'],$itemVals['qty'],$itemVals['itmOpt']);
				#}
			#}
		}
		unset($curCartItems);*/
	}
   if(function_exists('clearUserAcctCustom')){$alert=clearUserAcctCustom();}
}

//read user account values into the usract session array - NOTE that we store the email & password here with symetric encryption, just in case the session itself is ever compromised
function sessionAcctSetup($uRow,$pswd="",$noEncPswd=0,$rt="",$ajax=0){#error_log('sessionAcctSetup');error_log('uRow='.$uRow);
	$alert="";
   //if a reload of the current user account was requested, setup variables here
	if(is_string($uRow)&&$uRow=='reload'&&$_SESSION['usract']['id']){$uRow=$_SESSION['usract']['id']; $pswd=$_SESSION['usract']['pswd']; $noEncPswd=1; $rt='reload';}
	//if uRow is just a row ID, fetch the appropriate user row here - NOTE that we WONT have the unencoded password this way however
	if(!is_array($uRow)&&intval($uRow)>0){$uRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".intval($uRow)."' LIMIT 1");}
	//if the rt is profile, we're in the midst of a profile update on an open user account, so SAVE any gatewayOrderData so that we don't have to query the gateway again - this data is not changed during profile update
	$gatewayOrderData=$rt=='profile'&&$_SESSION['usract']['gatewayOrderData']?$_SESSION['usract']['gatewayOrderData']:array();
	//clear any existing user account or payment data if exists for a different account
	if(!empty($_SESSION['usract']['id']) && $_SESSION['usract']['id']!=$uRow['id']){clearUserAcct();}
	//if for some reason there is no new user data, simply return here
	if(!$uRow){/*error_log('no user row found');*/ return;}
	//if there is an active cart, add the current user ID to the cart
	if(@$_SESSION['cart']){$_SESSION['cart']['uid']=$uRow['id'];}
	//reset the usract array with saved account values
	$_SESSION['usract']=array('loginPages'=>$uRow['approved']?1:0,'pswd'=>$pswd?($noEncPswd?$pswd:encryptData(accessData('encstr'),$pswd,1)):'','gatewayOrderData'=>$gatewayOrderData);
	$_SESSION['usract']['billing']=$uRow['billing']?unserialize($uRow['billing'],['allowed_classes'=>false]):array();
	$_SESSION['usract']['shipping']=$uRow['shipping']?unserialize($uRow['shipping'],['allowed_classes'=>false]):array();   
	foreach($uRow as $k => $v){if(strpos('statusMsgSent txnID cart pmt pswd shipping billing',$k)===false){$_SESSION['usract'][$k]=$v;}}
	//record whether or not the master account password was used to access this account - may influence some options shown in the account - mstPwdUsd value is set in account.php login process
	$_SESSION['usract']['masterPswdUsed']=$pswd=='mstPwdUsd'||$pswd==encryptData(accessData('encstr'),'mstPwdUsd',1)?1:0;
	//add membership details to session data if available - any months when this user had a membership will be held in the memMonths array
	if(accessData('accountMemberships')){
	
		//if tracking membership by individual months, process here (setup for JSD)
		if(accessData('accountMembershipTrackMonths') && $uRow['memMonths']){
			$memMonths=explode(',',$uRow['memMonths']); 
			sort($memMonths); //make sure the memMonths are sorted in ascending order - with the most recent member month in the first position
			$_SESSION['usract']['memMonths']=$memMonths;
			//set month variables and determine whether the membership extends into the current month
			$_SESSION['usract']['memEndMonth']=$memMonths[count($memMonths)-1]; 
			$_SESSION['usract']['memEndDateDisplay']=date("F Y",strtotime($_SESSION['usract']['memEndMonth']." +1 month"));
			$_SESSION['usract']['memEndMonthTime']=strtotime(date("Y-m-t",strtotime($_SESSION['usract']['memEndMonth']))); //t==last date of the month
         #error_log(date("Y-m-d",$_SESSION['usract']['memEndMonthTime']));
			$_SESSION['usract']['memCurMonthTime']=strtotime(date("Y-m",time()));
			$_SESSION['usract']['memActive']=$_SESSION['usract']['memEndMonthTime']>=$_SESSION['usract']['memCurMonthTime']?1:0; //a membership could be marked as expired, BUT the user still has member access to the current month
         #error_log('memEndMonth: '.$_SESSION['usract']['memEndMonth'].', memActive: '.$_SESSION['usract']['memActive']);
		}else{ //otherwise assume there is a membership expiration date (setup for MAS) - 11-20-23 DBH - include memExpDate as an active day for the membership
			#$_SESSION['usract']['memActive']=$uRow['memExpDate']>strtotime('today')+864399?1:0;
			$_SESSION['usract']['memActive']=strtotime('today',$uRow['memExpDate'])>=strtotime('today')?1:0;
         #error_log(date("n/j/y g:ia",strtotime('today',$uRow['memExpDate'])).', '.date("n/j/y g:ia",strtotime('today')));
		}
		//if membership approval is required and the current membership is not approved, make sure it is set to inactive
		if(accessData('accountMembershipApprovalReq') && !$uRow['memApproved']){$_SESSION['usract']['memActive']=0;} #error_log('member active: '.$_SESSION['usract']['memActive']);
		
		$_SESSION['usract']['memStoreAccess']=$_SESSION['usract']['memActive']&&$uRow['memStoreAccess']?1:0;
		$_SESSION['usract']['memEmailToggle']=accessData('accountMembershipEmail')?1:0; //assume all members are member email eligible if the system is using member email
		
		//set default memDiscount value to zero - may be updated below
      $_SESSION['usract']['memDiscount']=0;
      
      //possible additional membership options that may vary depending on user's membership type ## setup for MAS ##
		if($_SESSION['usract']['memActive'] && accessData('accountMembershipOptsDB') && $uRow['memID']){
			$mRow=processDB('queryAssoc',"SELECT * FROM `".accessData('accountMembershipOptsDB')."` WHERE `id`='".$uRow['memID']."' LIMIT 1"); 
			//update certain existing values
			if($mRow['duration']=='lifetime' && (!accessData('accountMembershipApprovalReq') || $uRow['memApproved'])){ //update memExpired ONLY if this is a lifetime membership
				$_SESSION['usract']['memExpired']=0; 
				$_SESSION['usract']['memActive']=1;
			}
			#$_SESSION['usract']['loginPages']=$_SESSION['usract']['memActive']?$mRow['restrictedPages']:0; //DONT reset loginPages with membership - non-members may need access to login pages!
			$_SESSION['usract']['memLoginPages']=$_SESSION['usract']['memActive']?$mRow['restrictedPages']:0;
			$_SESSION['usract']['memStoreAccess']=$_SESSION['usract']['memActive']?$mRow['restrictedItems']:0;
			$_SESSION['usract']['memEmailToggle']=$_SESSION['usract']['memActive']?$mRow['emailAlerts']:0;
			//add additional membership values
			$_SESSION['usract']=array_merge($_SESSION['usract'],
			array(
				'memID'=>$uRow['memID'],
				'memTitle'=>$mRow['title'],
				'memCorp'=>$mRow['corporate'],
				'memDirectory'=>$uRow['directory']?$uRow['directory']:$mRow['directory'], //allow the directory checkbox in the admin controlled user account to OVERRIDE the directory setting in the current membership
				'memDiscount'=>$_SESSION['usract']['memActive']?$mRow['storeDiscount']:0,
				'memRegDiscount'=>$_SESSION['usract']['memActive']?$mRow['regDiscount']:0, //course registration discount - added for MAS - 12/31/18
				'memFreeStreams'=>$_SESSION['usract']['memActive']?($mRow['freeStreams']>$uRow['memStreamsUsed']?$mRow['freeStreams']-$uRow['memStreamsUsed']:0):0)
			);
		}

      //3-3-23 DBH - if a global discount member discount value is set, or per account custom discounts are allowed and available, event for altOptsDB setups, process here
      if($_SESSION['usract']['memActive'] && accessData('accountMembershipStoreDiscounts') && (!accessData('accountMembershipOptsDB') || (accessData('accountMemberCustomDiscount') && $uRow['memDiscount']))){
         $_SESSION['usract']['memDiscount']=accessData('accountMemberCustomDiscount') && $uRow['memDiscount']?$uRow['memDiscount']:$_SESSION['masterPrefs']['memDiscount'];
      }

      //2-12-25 DBH - if there is a live cart session, make sure there are no free trial promos currently being used - this could happen if logging in during checkout process
      if(accessData('estoreActive') && !empty(accessData('accountMembershipFreeTrialDays')) && empty($_SESSION['cart']['acctIsNew']) && !empty($_SESSION['cart']['items']['itemMembership']) && ($_SESSION['usract']['memActive'] || $_SESSION['usract']['memExpDate'])){//error_log('check trial');
         $backToCart=0;
         if(!empty($_SESSION['cart']['items']['itemMembership']['trialDays'])){unset($_SESSION['cart']['items']['itemMembership']);$backToCart=1;}
         if(($_SESSION['cart']['promoCode']['pType']??"")=='trial'){unset($_SESSION['cart']['promoCode']);$backToCart=1;}
         if(($_SESSION['cart']['autoPromo']['pType']??"")=='trial'){unset($_SESSION['cart']['autoPromo']);$backToCart=1;} 
         if($backToCart){//error_log('backToCart, updating location: '.$backToCart);
            $retLink=siteHostURL().'/estore-cart?crtErr='.urlencode("Sorry, you cannot use a free trial membership with this account");
            if($ajax){$alert="href|".$retLink;}else{header("Location: ".$retLink); exit;}
         }
      }
	}
	//NOTE - $uRow['memType']== Monthly or Annual in JSD (should perhaps be memRenewalType?)
	//if no login pages are available, and user accounts are not required for store checkout, set loginPages to 0.. IS THIS NEEDED ??
	#if($_SESSION['usract']['loginPages'] && !$_SESSION['masterPrefs']['reqUserAccts'] && processDB('queryRowCt',("SELECT `id` FROM `_page_setup` WHERE `loginReq`='1'"))==0){$_SESSION['usract']['loginPages']=0;}
	#resetUserCart();
	//SMEI - process any custom user account login processing if needed 
   if(!$alert && function_exists('usractLoginCustomSetup')){$alert=usractLoginCustomSetup($uRow);}
   return $alert;
}

//3-14-23 DBH - account messaging system using specified email inbox for admin message reponses to be dropped into user accounts - run from _cron.php
function accountMessages(){
   #$type 0 = "text/"; 
   #$type 1 = "multipart/"; 
   #$type 2 = "message/"; 
   #$type 3 = "application/"; 
   #$type 4 = "audio/"; 
   #$type 5 = "image/"; 
   #$type 6 = "video"; 
   #$type 7 = "other/"; 
   //continue if allowed and all variables are populated
   $pCk=$_SESSION['masterPrefs'];
   if($pCk['acctMsgEmail'] && $pCk['acctMsgSendEmail'] && $pCk['acctMsgSendPwd'] && $pCk['acctMsgSendSrv']){
      $msgInboxHost='{'.decryptData(accessData('encstr'),$pCk['acctMsgSendSrv']).':993/imap/ssl/novalidate-cert}INBOX'; #.':143/imap/novalidate-cert}INBOX';
      $msgInboxEmail=trim(strtolower(decryptData(accessData('encstr'),$pCk['acctMsgSendEmail'])));
      $msgInboxPwd=decryptData(accessData('encstr'),$pCk['acctMsgSendPwd']);
      $msgSendEmail=trim(strtolower(decryptData(accessData('encstr'),$pCk['acctMsgEmail'])));
      //open mailbox and check messages
      $mbox = imap_open($msgInboxHost,$msgInboxEmail,$msgInboxPwd) or die('Cannot connect to mail: '.imap_last_error()); 
      $mc = imap_check($mbox) or die("Failed to get mail"); #print $mc->Nmsgs;
      //fetch an overview for all messages in INBOX
      $res = imap_fetch_overview($mbox,"1:{$mc->Nmsgs}",0);
      foreach($res as $overview){ #errorLogArray($overview);
         //reset values
         $newContent=""; $dbData=array();
         //check to see if the sender of this email is approved
         $from=trim(strtolower($overview->from));
         #if($from!=$msgSendEmail){mail($overview->from,'Invalid Sender',"This email address is not approved to submit account message updates.\nPlease respond to account messages only from the approved address."); continue;}
         /*//extract account and message record ID from subject if available - BUT HOW TO DETERMINE APPROPRIATE MESSAGE CONTENT BLOCK WITHOUT USING THE INLINE RESPONSE REFERENCE (#### RESPOND ABOVE THIS LINE)
         $subj=$overview->subject;
         if(strpos($subj,'memQID_')!==false){
            $dbData=explode('memQID_',$subj,2);
            $dbData=explode('_',$dbData[1]);
         }*/
			//search for message content
         $structure = imap_fetchstructure($mbox,$overview->msgno,0); #errorLogArray($structure);exit;
         $pArr=em_create_part_array($structure);
         foreach($pArr as $arr){ #print 'current part type='.$arr['part_object']->type.'<br />current part name='.$arr['part_object']->dparameters[0]->value.'<br />';
            //ONLY process plain text content from the message - ignore any attachments or HTML
            if(@$arr['part_object']->disposition!="attachment" && $arr['part_object']->type==0 && (!$arr['part_object']->subtype || strtolower($arr['part_object']->subtype)=="plain")){ #error_log('found plain text content');
               //retrieve text content
               $msgTxt=trim(imap_fetchbody($mbox,$overview->msgno,$arr['part_number'])); #error_log('txt: '.$msgTxt);
               //process quoted-printable encoded strings
               if($arr['part_object']->encoding==4){$msgTxt=quoted_printable_decode($msgTxt);}
               //check for associated record indicator - skip if not found (there may be more than one text section in an email so dont trigger alert here)
               if(strpos($msgTxt,'#### RESPOND ABOVE THIS LINE _memQID_')===false){continue;}
               //if message ID was found, parse out message content and message/user IDs
               $msgData=explode('#### RESPOND ABOVE THIS LINE _memQID_',$msgTxt,2);
               $msgTxt=trim($msgData[0]);
               $dbData=explode('_',$msgData[1]);
               if(!intval($dbData[0]) || !intval($dbData[1])){continue;}
               //if IDs found, continue to process content
               //remove common footers automatically added by mobile devices
               $msgTxt=explode("Sent from ",$msgTxt); $msgTxt=trim($msgTxt[0]);
               
               //5-26-23 - explode the content by line breaks.  Add sections back together starting at the top, until one of the end-of-content keywords is found
               $msgEndKeys=array($msgInboxEmail,'_____','From:','wrote:'); #,$_SESSION['masterPrefs']['adminEmailName'].' wrote:'
               $msgTxt=explode("\n",$msgTxt); $addOK=1;
               foreach($msgTxt as $mTxt){
                  foreach($msgEndKeys as $mKey){
                     if(stripos($mTxt,$mKey)!==false){$addOK=0;break;}
                  }
                  if(!$addOK){break;}
                  $newContent.="\n".$mTxt;
               }
               //remove extra line breaks - max of 2 in a row
               $newContent=trim(str_replace("\r\n\r\n\r\n","\r\n\r\n",str_replace("\r\n\r\n\r\n\r\n","\r\n\r\n",$newContent)));
               /*
               //now look for the first empty line, and keep everything above that line
               $msgCkTxt=$msgTxt=array_reverse(explode("\n",$msgTxt));
               foreach($msgCkTxt as $mTxt){#error_log("curtxt: ".$mTxt);
                  if(trim($mTxt)){array_shift($msgTxt);}else{break;}
               }
               $msgTxtBits=array_reverse($msgTxt); $msgTxt="";
               //remove unwanted line breaks mid content
               $msgTxt=$msgTxtBits[0];
               for($i=1;$i<count($msgTxtBits);$i++){#error_log("curtxt: ".$mTxt);
                  $msgTxt.=(trim($msgTxtBits[$i])?" ":"\n\n").str_replace("\r","",$msgTxtBits[$i]);
               }
               $msgTxt=trim($msgTxt);
               //finally add the msgTxt value to the newContent
               if($msgTxt){$newContent.=($newContent?"\n\n":"").$msgTxt;}
               */
            }
         } #error_log($newContent);
         imap_delete($mbox, $overview->msgno); //mark current message as deleted, regardless of whether or not the content is saved correctly below
         if(!$newContent){
            $alertMsg="The account message response with the subject line shown below did not contain any usable content, or was missing the account identifier from the original message. Please respond again to the original question.\n\nResponse subject: ".$overview->subject;
            mail($overview->from,'No message content or account found',$alertMsg); continue;
         }
         if(!$mRow=processDB('query',"SELECT * FROM `messages` WHERE `id`='".intval($dbData[0])."' AND `acctID`='".intval($dbData[1])."' LIMIT 1")){
            $alertMsg="The account message response below could not be matched with a user account and question. Please respond again to the original question.\n\nResponse content: ".$newContent;
            mail($overview->from,'No question or account found',$alertMsg); continue;
         }else{
            $q="INSERT INTO `messages` (`id`,`acctID`,`origID`,`date`,`type`,`name`,`message`,`tStamp`) ".
            "VALUES('0','".intval($dbData[1])."','".intval($dbData[0])."','".time()."','answer','".escapeString($_SESSION['masterPrefs']['acctMsgName'])."','".escapeString($newContent)."','".time()."')";
            if(!$mRes=processDB("query",$q)){
               $alertMsg="Unable to save the account message response below. Please respond again to the original question.\n\nResponse content: ".$newContent;
               mail($overview->from,'Unable to save account message response',$alertMsg); continue;
            }elseif(!$uRow=processDB('queryAssoc',"SELECT `eAdd` FROM `_usracts` WHERE `id`='".intval($dbData[1])."' LIMIT 1")){ //if everything worked and we end up here, alert the user to the new message in his or her account
               $alertMsg="Unable to locate the user account for the following response content: ".$newContent;
               mail($overview->from,'Unable to locate user account',$alertMsg); continue;
            }else{
               $htmlEm=htmlEmailTemplateAvailable()?1:0;
               $GLOBALS['Subject']=$_SESSION['masterPrefs']['acctMsgAnsSubject']?$_SESSION['masterPrefs']['acctMsgAnsSubject']:$_SESSION['masterPrefs']['orgTitle'].' question response now available';
               $GLOBALS['Sender']=clientData("mailFrom_def");
               $GLOBALS['Recipient']=decryptData(accessData('encstr'),$uRow['eAdd']);
               $GLOBALS['Message']=$_SESSION['masterPrefs']['acctMsgAnsMsg']?$_SESSION['masterPrefs']['acctMsgAnsMsg']:"The answer to your question is ready.\n\nPlease log into your ".$_SESSION['masterPrefs']['orgTitle'].
               ' user account to view the answer: \n\n'.($htmlEm?'<a href="'.siteHostURL().'/#ac..acct.messages">':'').siteHostURL()."/#ac..acct.messages".($htmlEm?"</a>":"");
               $GLOBALS['htmlMsg']=addHTMLEmailTemplate($GLOBALS['Message'],'Question Response Now Available');
               if(!$mRes=sendEmail("generalForm",accessData('liveServer')?0:1)){} //for the moment don't flag any error here since the reponse is in fact available in the user account at this point
            }
         }
      }
   }
   imap_expunge($mbox); //permamently delete any messages marked for deletion
   imap_close($mbox); //close the mailbox connection
   //imap_close($mbox,CL_EXPUNGE); //alternate means to simultaneously close the mailbox connection and expunge deleted messages
}

//function to process account type/membership values pre and post payment, if payment is required
//IF memTypeSelect is 'def', then use membership costs found in the master prefs array, otherwise look for data from a membership DB table.. (ref MAS)
function processMembership($step,$args=array(),$adminUsr=0){ #error_log('processMembership, step: '.$step); //NOTE that the processMembership function assumes that a user account has already been created and is loaded into session
	global $reqVars, $rt, $id, $alert, $p, $acctStatus, $txn;
	switch($step){
      case 'memCredOptSelect':
         if(intval($_SESSION['usract']['regCredit'])>0){
            $costReduce=$_SESSION['usract']['regCredit']>$_SESSION['acctReqVars']['memCost']?$_SESSION['acctReqVars']['memCost']:$_SESSION['usract']['regCredit'];
            $_SESSION['acctReqVars']['memCreditUsed']=$costReduce;
            $_SESSION['acctReqVars']['memCost']-=$costReduce;
            $_SESSION['acctReqVars']['memNote']='$'.$costReduce.' account credit used to reduce renewal cost';
         }
         return 'payment'; #return 'acctError'; $_SESSION['acctErrorMsg']="";
      break;
		case 'checkCost':
			//if reqVars['memTypeSelect'] doesn't exist, the actual memTypeSelect values could be held in the $id variable, which would have been passed to the overlay.php script by the showPopDiv() javascript function
			$memVars=$reqVars['memTypeSelect']?$reqVars['memTypeSelect']:($reqVars['id']?$reqVars['id']:'def');
			unset($reqVars['memTypeSelect']); //make sure to clear any memTypeSelect value from the reqVars to avoid any processing loops
			###########################################################################
			###### VARIABLES USED IN OLD DIRECT MEMBERSHIP PROCESSING CODE BELOW ######
			#$reqVars['origRT']=$rt; //save the route value for post-updateAccount processing
			#$reqVars[$rt.'_memID']=$memVars[0]; //this will be 'def' if using default master pref values, otherwise it will be the record ID for the specific membership options
			#$reqVars['acctActID']=$_SESSION['usract']['id']; //save the current user account ID if available
			#$reqVars['acctActPwd']=$_SESSION['usract']['pswd']; //save the current user account pswd if available
			#$_SESSION['acctReqVars']=$reqVars; //setup the acctReqVars session array for use in cart & payment processing - move all existing reqVars into the acctReqVars array
			#$_SESSION['acctReqVars']['memRoute']=$reqVars['origRT'];
			###########################################################################
			
			################################################################
			### MAS HACK - FORCE MEMBER TYPE FOR CERTAIN TRAINING LEVELS ###
			if($GLOBALS['masSite']){ #if(strpos($_SERVER['HTTP_HOST'],'masgutova')!==false||strpos($_SERVER['HTTP_HOST'],'masfound')!==false){
				if($_SESSION['usract']['MNRI_cert_date']){ #error_log('force level 7');
					$memVars=7; //force core specialist membership level
				}elseif($_SESSION['usract']['MNRI_class'] && strpos($_SESSION['usract']['MNRI_class'],'Level')!==false){ #error_log('force level 6');
					$memVars=6; //force core trainee membership level
				}else{ #error_log('force level 5');
               $memVars=5; //force course participant membership level
            }
			}
			### END MAS HACK ###
			################################################################
			#error_log('memVars: '.$memVars);
			$_SESSION['acctReqVars']['itemID']='membership'; //used as the item ID when sending data to the estore cart script
			if(accessData('accountMembershipOptsDB') && intval($memVars)>0){ //if alternate membership options are being offered and the memVars is an integer, it will be a row ID in the alternate membership setup DB table
				@$mRes=processDB('query',"SELECT * FROM `".accessData('accountMembershipOptsDB')."` WHERE `id`='".$memVars."' AND `approved`='1' LIMIT 1"); 
				if(@$mRow=processDB('assoc',$mRes)){
					$_SESSION['acctReqVars']['memID']=$memVars;
					$_SESSION['acctReqVars']['memRenew']=accessData('accountMembershipRenewalType')?accessData('accountMembershipRenewalType'):'manual';
					$_SESSION['acctReqVars']['memOpt']=$mRow['duration'];
					$_SESSION['acctReqVars']['memCost']=intval($mRow['cost']);
					$_SESSION['acctReqVars']['addMonths']=accessData('accountMembershipRenewalFreq',$mRow['duration']);
					$_SESSION['acctReqVars']['memApprovalReq']=$mRow['approvalReq'];
					$_SESSION['acctReqVars']['memDescription']=$mRow['title'].' '.ucwords($mRow['duration']).' Membership'.(($_SESSION['usract']['memEndMonth']||$_SESSION['usract']['memExpDate'])?' - Renewal':'');
					$_SESSION['acctReqVars']['memEmails']=$mRow['emailAlerts'];
					$_SESSION['acctReqVars']['memDirectory']=$mRow['directory'];
					
					################################################################
					### MAS HACK - IF THIS MEMBERSHIP LEVEL HAS A CLASS ATTENDANCE PRE-REQ, CHECK TO MAKE SURE THE CURRENT USER HAS ATTENDED THE REQUIRED NUMBER OF CLASSES ###
					#if(strpos($_SERVER['HTTP_HOST'],'masgutova')!==false||strpos($_SERVER['HTTP_HOST'],'masfound')!==false){
					if($GLOBALS['masSite']){ #error_log('check membership selection');
						$reqCourseCt=intval($mRow['reqCourseCt']);
						$uCourseCt=$_SESSION['usract']['acctStats']['studentAttend'];
						$reqLevel=$mRow['levelReq'];
						if(!$_SESSION['usract']['MNRI_cert_date']){ //Core Specialists always get a pass on prereq checks
							if($reqCourseCt>0 && $uCourseCt<$reqCourseCt){
								$_SESSION['acctErrorMsg']='Sorry - your account shows you have completed <strong>'.($uCourseCt?$uCourseCt:'0').' MNRI course'.($uCourseCt!=1?'s':'').
								'</strong>.<br />However <strong>'.$reqCourseCt.' course'.($reqCourseCt!=1?'s':'').'</strong> '.($reqCourseCt!=1?'are':'is').' required to join this membership level.';
							}
							if($reqLevel && $reqLevel!='Student' && $_SESSION['usract']['MNRI_class']!=$reqLevel){ #error_log($_SESSION['usract']['MNRI_class'].' - '.$reqLevel); //check training level requirement
								if($reqLevel=='Core Specialist'){
									$_SESSION['acctErrorMsg']='Sorry - you must be a <strong>Core Specialist</strong> to join this membership level.'; 
								}elseif(strpos($reqLevel,'Level')!==false && (!$_SESSION['usract']['MNRI_class'] || $_SESSION['usract']['MNRI_class']=='Student' || $_SESSION['usract']['MNRI_class']<$reqLevel)){
									$_SESSION['acctErrorMsg']='Sorry - you must be a <strong>'.$reqLevel.' Core In Training</strong> to join this membership level.'; 
									//INCLUDE LINKS TO ANY ONLINE REQUIREMENTS TO BECOME THIS CORE LEVEL
									$levelToDoHTML=array();
									$masDatedDocs=customVarSetup('datedDocs');
									$masLevelData=customVarSetup('mnriLevels');
									$masForms=$masLevelData[$reqLevel]['forms'];
									$masDocs=$masLevelData[$reqLevel]['docs'];
									if($masDocs){
										foreach($masDocs as $lReqDoc){ 
											if(!$_SESSION['usract'][$lReqDoc.'_date']){
												$libID=$masDatedDocs[$lReqDoc]['libID'];
												$levelToDoHTML[]=($libID?'<a href="'.prepActionLink($libID,"file|_media_uploads","href","").'" target="_blank">':'').$masDatedDocs[$lReqDoc]['title'].($libID?'</a>':'');
											}
										}
									}
									if($masForms){
										foreach($masForms as $lReqFormID){
											if(!$_SESSION['usract']['formSubmissions']['complete']['_'.$lReqFormID]){
												if($lReqFormID==61 && $_SESSION['usract']['trainee_date'] && customVarSetup('reqElements','ctAgmtEither')){
													#error_log('allow online form requirement bypass for level calc');
												}else{
													$fmData=processDB('queryAssoc',("SELECT `title`,`lookupURL`,`action` FROM `_form_setup` WHERE `id`='".$lReqFormID."' LIMIT 1"));
													$levelToDoHTML[]='<a href="'.prepActionLink($lReqFormID,$fmData['action'],"href","").'">'.$fmData['title'].' form</a>';
												}
											}
										}
									}
									if(count($levelToDoHTML)>0){
										$_SESSION['acctErrorMsg'].='<div style="padding-top:5px;">To become a '.$reqLevel.' Core In Training, please complete the following:<div style="padding-top:5px;">'.implode('</div><div style="padding-top:5px;">',$levelToDoHTML).'</div></div>';
									}
								}	
							}
						}
						//return error if an issue was flagged
						if($_SESSION['acctErrorMsg']){
							unset($_SESSION['acctReqVars']);
							return 'acctError'; //reroute to acctError screen in account overlay and show acctErrorMsg
						}
                  //10-25-23 - if this is an LAC account with available credit, and no credit usage choice has already been made, reroute to the credit check
                  if($_SESSION['usract']['regCredit'] && intval($_SESSION['usract']['regCredit'])>0 && $_SESSION['usract']['MNRI_LAC']=='Approved'/* && !isset($_SESSION['acctReqVars']['memUseCredit'])*/){return 'memCredOpt';}
					}
					### END MAS HACK ###
					################################################################
				}
			}elseif(strpos($memVars,'|')!==false){ //if all membership values were supplied in the memVars array, use them here
				$memVars=explode('|',$memVars); //get memTypeSelect values
				$_SESSION['acctReqVars']['memRenew']=accessData('accountMembershipRenewalType')?accessData('accountMembershipRenewalType'):'manual';
				$_SESSION['acctReqVars']['memOpt']=$memVars[0];
				$_SESSION['acctReqVars']['memCost']=intval($memVars[1]);
				$_SESSION['acctReqVars']['addMonths']=$memVars[2];
				$_SESSION['acctReqVars']['memApprovalReq']=$memVars[3];
				$_SESSION['acctReqVars']['memDescription']=$memVars[4];
				$_SESSION['acctReqVars']['memEmails']=1;
				$_SESSION['acctReqVars']['memDirectory']=0;
			}elseif(!accessData('accountMembershipRenewalType') || accessData('accountMembershipRenewalType')=='manual'){ //manually renewed subscriptions - these may include discounts for renewals
				$_SESSION['acctReqVars']['memRenew']='manual';
				$_SESSION['acctReqVars']['memOpt']='';
				$_SESSION['acctReqVars']['memCost']=intval(intval($_SESSION['masterPrefs']['memCost'])*($_SESSION['usract']['memEndMonth']&&$_SESSION['masterPrefs']['memRenewalDiscount']?intval($_SESSION['masterPrefs']['memRenewalDiscount'])/100:1));
				$_SESSION['acctReqVars']['addMonths']=$_SESSION['masterPrefs']['memMonths'];
				$_SESSION['acctReqVars']['memApprovalReq']=$_SESSION['masterPrefs']['memApprovalReq'];
				$_SESSION['acctReqVars']['memDescription']=accessData('accountMembershipTitle').' - '.($_SESSION['usract']['memEndMonth']?'Renewal':'Subscription');
				#$_SESSION['acctReqVars']['memEmails']=1; //DONT reset memEmails for renewals
				$_SESSION['acctReqVars']['memDirectory']=0;
			}elseif(strpos(accessData('accountMembershipRenewalType'),'auto')!==false){ //setup auto renewing memberships - monthly or annual will be supplied as the second memVars value
				#error_log('memVars: '.$memVars);
            $memVars=ucfirst(!$memVars||$memVars=='def'?(!empty(accessData('accountMembershipFreeTrialDefault'))?accessData('accountMembershipFreeTrialDefault'):'Monthly'):$memVars); //default to monthly - always capitalize
				#error_log('memVars: '.$memVars);
            $_SESSION['acctReqVars']['memRenew']='auto';
				$_SESSION['acctReqVars']['memOpt']=$memVars;
				$_SESSION['acctReqVars']['memCost']=round(floatval($_SESSION['masterPrefs']['memCost'.$memVars]),2);
				$_SESSION['acctReqVars']['addMonths']=accessData('accountMembershipRenewalFreq',$memVars);
				$_SESSION['acctReqVars']['memApprovalReq']=0;
            $descSfx=$memVars.' Subscription';#.($_SESSION['usract']['memEndMonth']?' Renewal':'')
            if(!empty($_SESSION['usract']['memActive'])){ //11-20-23 DBH - if user has an active membership, this is just adding time to the existing membership
               $_SESSION['acctReqVars']['memAddToExisting']=1;
               $descSfx=' add '.(stripos($memVars,'month')!==false?'1 month':(stripos($memVars,'annual')!==false||stripos($memVars,'year')!==false?'1 year':$memVars));#.' to current membership';
            }
				$_SESSION['acctReqVars']['memDescription']=accessData('accountMembershipTitle').' - '.$descSfx;
				#$_SESSION['acctReqVars']['memEmails']=1; //DONT reset memEmails for renewals
				$_SESSION['acctReqVars']['memDirectory']=0;
			}
			if($_SESSION['acctReqVars']['memCost']==0){ //if there is no cost to the current membership level, continue directly below, skipping the payment re-routing
				return processMembership('updateAccount',array($_SESSION['acctReqVars']['addMonths'],$_SESSION['usract']['id']));
			}else{ //this membership level carries a cost, so return to main account.php script and reroute to payment section to complete processing
            return 'payment';
			}
		break;
		case 'updateAccount':
			if($_SESSION['acctReqVars']){unset($_SESSION['acctReqVars']);} //SESSION['acctReqVars'] is no longer needed (if it exists)
			//if uRow is just a row ID, fetch the appropriate user row here - NOTE that we WONT have the unencoded password this way however
			$uRow=$args[1]; if(is_int($uRow)){$uRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$uRow."' LIMIT 1");}
			//if memArgs is just an integer, then we are ONLY adding months - assume that this is an auto renewal of an existing membership
			$memArgs=$args[0];
			if(!is_array($memArgs)){$memArgs=array('addMonths'=>intval($memArgs));}
			//begin account update string - reset values	
			$updateStr="`memStreamsUsed`='0',`memExpAlert`='0',`memExpired`='0',";
         //3-27-23 DBH - if no membership startDate, add this value
         if(accessData('accountMembershipTrackStart') && !$uRow['memStartDate']){$updateStr.="`memStartDate`='".time()."',";}
			//if membership approval is required, first check to see if the current account already has approval, so we dont re-require approval
			$mApproved=$memArgs['memApprovalReq']?($uRow['memApproved']?'1':'0'):'1';
			$updateStr.="`memApproved`='".$mApproved."',";
			//set member email prefs ONLY if this is a new membership
			#error_log('memEmails: '.$memArgs['memEmails']);
			$updateStr.="`memEmails`='".($uRow['memExpDate']||$uRow['memMonths']?$uRow['memEmails']:$memArgs['memEmails'])."',";
			if($memArgs['memID']){$updateStr.="`memID`='".escapeString($memArgs['memID'])."',";}
			if($memArgs['memOpt']){$updateStr.="`memType`='".escapeString($memArgs['memOpt'])."',";}
			//if this membership is auto renewing, record those values here
			if($memArgs['memAutoRenewID']){
				$updateStr.=
				"`memAutoRenewActive`='".escapeString($memArgs['memAutoRenewActive'])."',".
				"`memAutoRenewID`='".escapeString($memArgs['memAutoRenewID'])."',".
				"`memAutoRenewMethod`='".escapeString($memArgs['memAutoRenewMethod'])."',";
			}
			if($memArgs['addMonths']>0){
				if(!accessData('accountMembershipTrackMonths')){ //this membership is tracked with an expiration date rather than a list of months
					//if the current user account is already a member with a memExpDate value, simply increase that value by the addMonths as LONG as the memExpDate value is still in the FUTURE
					//if the current user is a new member, or if memExpDate is a past date, set the memExpDate value to the current date plus addMonths
					$expStartDate=($uRow['memExpDate']&&$uRow['memExpDate']>time()?$uRow['memExpDate']:time()); 
					//3-10-23 DBH - if a trial period is set for this membership, set the initial expiration date to match the trial length
               if($memArgs['pmtDelay']){$newExpDate=$expStartDate+$memArgs['pmtDelay'];}
               else{$newExpDate=strtotime("+".$memArgs['addMonths']." months",$expStartDate);}
               //add an extra day to expiration date
               #$updateStr.="`memExpDate`='".strtotime("+ 1 day",$newExpDate)."',"; //11-20-23 DBH - this creates issues for monthly renewals as an additional day is added every month, getting subscription renewals out of sync
               $updateStr.="`memExpDate`='".$newExpDate."',"; 
				}else{ //this membership is tracked as a list of months
					$memMonths=$uRow['memMonths']?explode(',',$uRow['memMonths']):array();
					sort($memMonths); //make sure the memMonths are sorted in ascending order - with the most recent member month in the first position
					//add newly purchased membership months - if the user has a membership currently, and the end month is in the future, start the new months AFTER the current end month
					$startTime=strtotime(date("Y-m",time()));
					if(count($memMonths)>0 && strtotime($memMonths[count($memMonths)-1])>=$startTime){$startTime=strtotime($memMonths[count($memMonths)-1].' +1 month');}
					$endTime=strtotime(date("Y-m",$startTime)." +".$memArgs['addMonths']." months");
					$memMonths=implode(',',array_unique(array_merge($memMonths,returnMonths($startTime,$endTime,0))));
					$updateStr.="`memMonths`='".escapeString($memMonths)."',";
				}
			}
			
			//add directory designation if current site uses account directories, and the current membership offers directory listing, and this is NOT an existing membership update
			if(accessData('accountsCorpDirectory') && $memArgs['memDirectory'] && !$uRow['memExpDate'] && !$uRow['memMonths']){$updateStr.="`directory`='1',";}
			
			        #error_log("UPDATE `_usracts` SET ".$updateStr."`tStamp`='".time()."' WHERE `id`='".$uRow['id']."' LIMIT 1");
			processDB('query',"UPDATE `_usracts` SET ".$updateStr."`tStamp`='".time()."' WHERE `id`='".$uRow['id']."' LIMIT 1");
			//if the user is logged in (and not an admin user update with temporary usract session), reload membership info - resetting the usract session with the saved password, which is already encrypted (3rd param=1)
			if($_SESSION['usract']['id']&&empty($adminUsr)){sessionAcctSetup($_SESSION['usract']['id'],$_SESSION['usract']['pswd'],1);}
			//if approval is required, send an alert email to the membership admin that this membership must be approved
			if(!$mApproved){#error_log('send acct alert email');
				$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : Membership Approval Required";
				$GLOBALS['Recipient']=clientData('mailTo_memberAlerts');
				$GLOBALS['Message']='The following '.$_SERVER['HTTP_HOST']." membership account is waiting for approval:";
				$GLOBALS['Message'].="\n\n---------- Account Information ----------";
				$GLOBALS['Message'].="\n\nName: ".$uRow['firstName'].' '.$uRow['lastName'];
				$GLOBALS['Message'].="\n\nEmail: ".decryptData(accessData('encstr'),$uRow['eAdd']);
				$GLOBALS['Message'].="\n\nAccount ID: ".$uRow['id'];
				$GLOBALS['Message'].="\n\n-----------------------------------------";
				$GLOBALS['Message'].="\n\nPlease log into your admin user accounts control panel and review this membership.";
				$mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
			}
         
         //3-14-23 DBH - check for a custom processMembership->updateAccount script
	      if(function_exists('updateAccountCustomSetup')){updateAccountCustomSetup($memArgs,$uRow);}

			//reroute to the account overview page if needed
			if($memArgs['addMonths']>0){return 'overview';} 
		break;
		#################################################################################################################################################################
		######### THIS IS USED WITH DIRECT PAYPAL CHECKOUT - SKIPPING THE CART AND ON-SITE ORDER TRACKING - THIS NEEDS TO BE UPDATED/REVIEWED BEFORE USING ##############
		#################################################################################################################################################################
		/*case 'txnReturn': 
			$p=0; //set p=0 as default - only signup will be further processed if needed
			if($txn=='cancel'){ //if canceled, just show alert on login screen
				$alert="Payment Canceled"; unset($_SESSION['acctReqVars']); $rt='login';
			}elseif(intval($txn)<time()-(86400*7) || !$_SESSION['acctReqVars']){ //if txn value is not within past 7 days (a 'sort of' validation since we are not evaluating paypal values) OR there is no acctReqVars, generate a warning
				//set alert, reqVar and rt values and send a failure email alert
				$alert=(!$_SESSION['acctReqVars']?'Member information could not be found.':'Payment could not be validated').'<br />Please contact '.clientData('mailTo_def').' for assistance.';
				@$reqVars=$_SESSION['acctReqVars']; unset($_SESSION['acctReqVars']); 
				$rt=$reqVars['origRT']?$reqVars['origRT']:'login'; $reqVars['pmtProcess']='txn='.$txn.', rt='.$rt;
				acctEmailAlert('Payment',0);
			}else{ //otherwise, process user account update - $rt will be reset to either signup or overview (membership renewal ALWAYS becomes overview after processing)
				processMembership('updateAccount'); 
			}
		break;*/
		#########################################################################################################################################################################################
		## THIS IS USED WITH NO PAY/NO CART AND DIRECT PAYPAL CHECKOUT - SKIPPING THE CART AND ON-SITE ORDER TRACKING - THIS NEEDS TO BE MODIFIED AND ADDED TO updateAccount STEP BEFORE USING ##
		### NOTE THAT THE PROCESS HERE IS FROM MASGUTOVA, AND IS NOT CURRENT - MEMBERSHIP ORDERS ARE NOW PROCESSED IN THE updateTxnUserAcct() FUNCTION ONLY, WHICH REQUIRES AN ORDER RECORD #####
		#########################################################################################################################################################################################
		/*case 'updateAccount': 
			if($_SESSION['acctReqVars']){$reqVars=$_SESSION['acctReqVars']; unset($_SESSION['acctReqVars']);} //if SESSION['acctReqVars'] is set, use it to populate the reqVars array
			//if the account ID being updated is available in the reqVars, reset the usrAct to just hold that ID - this helps ensure that the correct account is credited with the membership selection/payment. 
			//NOTE that we only do this reset if the IDs don't match - this way if the update fails below, the current user session data hasn't been lost 
			if($reqVars['acctActID'] && $_SESSION['usract']['id'] && $reqVars['acctActID']!=$_SESSION['usract']['id']){$_SESSION['usract']=array('id'=>$reqVars['acctActID']);}
			$rt=$reqVars['origRT'];//update $rt to reflect the current pre-updateAccount routing
			//get membership/account type data for the selected member type and use it for insertion into current user account
			@$mRes=processDB('query',"SELECT * FROM `membership` WHERE `id`='".$reqVars[$rt.'_memID']."' LIMIT 1"); 
			if(processDB('rowCt',$mRes)==0){
				$alert='Sorry, the requested membership type was not found.<br />Please contact '.clientData('mailTo_def').' for assistance.';
			}else{
				@$mRow=processDB('assoc',$mRes);
				$memDuration=$mRow['duration']=='1 year'?(31556926+86400):''; //set duration for 1 year + 1 day, or NO value if liftime duration, or if no default membership duration is set
				if($rt=='signup'){ $p=1; //set p=1 as signup will be processed further below
					$reqVars['signup_memExp']=$memDuration?time()+$memDuration:''; //if memDuration has value, add its value to the current time, otherwise leave memExp empty
					$reqVars['signup_memApproved']=$mRow['approvalReq']?0:1;
					$reqVars['signup_memEmails']=$mRow['emailAlerts'];
					$reqVars['signup_memTranscript']=1;
					#$reqVars['signup_txnID']=$reqVars['acctTmpID']; //save the temp ID for paypal IPN script
					#$reqVars['signup_directory']=$mRow['directory']; - some core specialists may sign up for membership that does not give extended resource directory listing, BUT dont disable their basic listing
				}elseif($rt=='renewal'){ //for renewals, ONLY extend the expiration duration - ALWAYS pull new values from the database, since there is a chance the usract session values may not be correct or available
					$renewOK=0; 
					if(!$reqVars['acctActID']){
						$alert='Sorry, the account ID was not found - '.accessData('accountMembershipTitle').' renewal failed.<br />Please contact '.clientData('mailTo_def').' for assistance.';
					}else{
						//NOTE it is possible that the membership type may have changed, so update all membership benefit & expiration related values
						$uRes1=processDB('query',"SELECT `memExp` FROM `participants` WHERE `id`='".$reqVars['acctActID']."' LIMIT 1");
						$uRow1=processDB('assoc',$uRes1);
						//if the current account expiration date is still in the future, go a year out from that date, otherwise a year from today - also save the temp ID for paypal IPN script
						$rqStr="`memID`='".$reqVars[$rt.'_memID']."',`memStreamsUsed`='0',`memExp`='".(!$memDuration?'':($uRow1['memExp']<time()?time()+$memDuration:$uRow1['memExp']+$memDuration))."',`txnID`='".$reqVars['acctTmpID']."'";
						$uRes2=processDB('query',"UPDATE `participants` SET ".$rqStr.",`tStamp`='".time()."' WHERE `id`='".$reqVars['acctActID']."' LIMIT 1");
						//make sure the update was successful and route accordingly
						if(!$uRes2){
							$alert='Sorry, your '.accessData('accountMembershipTitle').' renewal failed.<br />Please contact '.clientData('mailTo_def').' for assistance.';
						}else{
							//now that the update is complete, update the usract session array with updated account values
							$uRes3=processDB('query',"SELECT * FROM `participants` WHERE `id`='".$reqVars['acctActID']."' LIMIT 1");
							@$uRow3=processDB('assoc',$uRes3);
							sessionAcctSetup($uRow3,$reqVars['acctActPwd'],1,$rt); //resetting the usract session with the saved password, which is already encrypted (3rd param=1)
							$alert='Membership renewed successfully. Thank you!';
							$renewOK=1;
						}
					}
					//generate the renewal email alert here and, no matter if success or failure, redirect the route to display the account overview page below
					acctEmailAlert(accessData('accountMembershipTitle').' renewal',$renewOK); 
					$rt='overview';
				}
			}
		break;*/
	}
}

//function to generate admin email messages when an account is created or renewed
function acctEmailAlert($type,$statusOK=0,$uRow=array()){
	global $reqVars, $rt, $alert, $acctStatus;
	$acctStatus=$status; //this will be used in further processing by the estore-process script
	$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : User Account ".(ucfirst($type))." ".(!$statusOK?'Failed ':'').date("n/j/y");
	$GLOBALS['Recipient']=$statusOK?clientData('mailTo_accountAlerts'):accessData('masterEmail');
	if($statusOK){ //trigger admin email alert is update was a success
		$GLOBALS['Message']='The following '.$_SERVER['HTTP_HOST']." user account ".($type)." has been processed";
		#if($_SESSION['masterPrefs']['accountMemberships'] && $_SESSION['usract']['memApproved']==0){
		if($rt=='acctPendingApproval' || ($rt=='signup' && accessData('accountApprovalReq'))){
			$GLOBALS['Message'].="\n\n#### PLEASE NOTE: THIS ACCOUNT REQUIRES ADMIN APPROVAL BEFORE BECOMING ACTIVE ####\nPlease review this user account as soon as possible";
		}
		$GLOBALS['Message'].="\n\n---------- Account Information ----------\n";
		$uData=count($uRow)>0?$uRow:($_SESSION['usract']?$_SESSION['usract']:array());
		foreach($uData as $k => $v){
			switch($k){
				case 'id': $k='Acct ID'; break;
				case 'firstName': $k='First Name'; break;
				case 'lastName': $k='Last Name'; break;
				case 'eAdd': $k='Email'; $v=decryptData(accessData('encstr'),$v); break;
				case 'phone': $k='Phone'; break;
				case 'company': $k='Company'; break;
				case 'position':
				case 'address': 
				case 'city': 
				case 'state': 
				case 'zip': 
				case 'country': $k=ucwords($k); break;
				case 'existingCustomer':$k='Existing Customer'; $v=$v==1?'Yes':'No'; break;
				case 'howFoundUs': $k='How did you hear about us'; break;
				#case 'memTitle': $k='Membership Type'; break;
				#case 'memExp': $k='Membership Expiration Date'; $v=$v?date("n/j/y",$v):'lifetime'; break;
				#case 'memApproved': $k='Membership Approved'; $v=$v?'YES':'NO'; break;
				#case 'memFullList': $k='Resource Directory Listing'; $v=$v?'YES':'NO'; break;
				#case 'memDiscount': $k= 'Membership Discount'; $v.='%'; break;
				#case 'memFreeStreams': $k= 'Free Streaming Videos'; break;
				default: $k=""; break;
			}
			//if $k and $v have value, add them to the message
			if($k && $v){$GLOBALS['Message'].="\n".$k.': '.$v."\n";}
		}
		if($uRow['userData']){ //if some custom userData exists for this account, include it here (initially setup for CavCom)
			$GLOBALS['Message'].="\n".($_SESSION['sitePanels']['_usracts']['userData']?"--------------------------------\n\n".str_replace('&nbsp;',' ',strip_tags($_SESSION['sitePanels']['_usracts']['userData'][0])).":\n\n":"").$uRow['userData'];
		} 
	}else{
		$GLOBALS['Message']="user account ".$type." failed.\n\nreqVar values:\n\n";
		ob_start();print_r($reqVars)."\n\nusract values:\n\n".print_r($_SESSION['usract']);$GLOBALS['Message'].=ob_get_clean();
	}
	//send the email alert if requested OR there is an error that needs to be reported to master admin
	if(accessData('accountAdminEmailAlerts') || !$statusOK/*$GLOBALS['Recipient']==accessData('masterEmail')*/){ 
		$mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
	}
}
?>