<?php
## process returned paypal payment notification data - PDT or IPN ##
## testing simulator: https://developer.paypal.com/webapps/developer/applications/ipn_simulator ##
## sample test URL: https://jamieschultzdesigns.com/content/includes/_estore/_pmt/paypal/paypal_PDT_IPN.php?ppDV=1&ppSB=1&ppNR=1 ##

## PDT user click to return LOWERCASE PARAMS BUG:  http://stackoverflow.com/questions/20781504/paypal-payment-data-transferpdt-error-4002 ##

//if the ignore value was sent, simply exit
if(!empty($_REQUEST['ignore'])){exit;}

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

//reset variables
$tx=strip_tags($_REQUEST['tx']); $ppArray=array(); $txnStatus=""; $msg=""; $verifyRetStr=""; $processRes=array('success','',0); $retPmtStatus=""; $txnType="";
//possible paytpal testing variables - sample usage: http://dev.jamieschultzdesigns.com/content/includes/_estore/_pmt/paypal/paypal_PDT_IPN.php?ppDV=1&ppSB=1&ppNR=1
$ppForceSandbox=strip_tags($_REQUEST['ppSB'])?1:0; 
$ppNoRecord=strip_tags($_REQUEST['ppNR'])?1:0; 
$ppArgs=strip_tags($_REQUEST['ppArgs'])?1:0;  
$ppDev=strip_tags($_REQUEST['ppDV'])?1:0;
$ppAlt=strip_tags($_REQUEST['ppAlt']?$_REQUEST['ppAlt']:$_REQUEST['ppalt']); 
$ppForceReport=$ppDev || accessData('ppAPI_sandbox') || accessData('ppSandbox') || accessData('ppForceReport')?1:0; 

if($ppArgs){ //if ppArgs is set, then we use the values found in the query string of this script to route below - used for testing
	foreach($_REQUEST as $k => $v){$ppArray[$k]=strip_tags($v);} 
	$txnStatus=$ppArray['txnStatus']?$ppArray['txnStatus']:'verified';
	#$ppArray=array('txn_id'=>'1234test','mc_gross'=>'150.50','item_name'=>'Test Payment Designation','payer_email'=>'online@insourcemedia.com','payment_type'=>'instant','payment_status'=>'Completed','custom'=>'FE587A090A20179');
}else{ //process live or sandbox PayPal PDT or IPN process
	//check whether this is an IPN or PDT verification process
	if($tx){
		//PDT verification - read the post from PayPal system and add 'cmd'
		$req='cmd=_notify-synch';
		$tx_token=strtoupper($tx);//PayPal bug may force lowercase on all PDT params
		$req.="&tx=".$tx_token."&at=".accessData('ppAuthToken');
	}else{
		//IPN verification - read the post from PayPal system and add 'cmd' - ALSO read the $_POST values into an array for use later
		$req='cmd=_notify-validate';
		foreach($_POST as $key=>$value){
			$ppArray[$key]=strip_tags(stripslashes($value));
			$req.="&".$key."=".urlencode(stripslashes($value));
		}
	}
	
	//post back to PayPal system to validate
	#$header.="POST /cgi-bin/webscr HTTP/1.0\r\n";
	#$header.="Content-Type: application/x-www-form-urlencoded\r\n";
	#$header.="Content-Length: ".strlen($req)."\r\n\r\n";
	### UPDATED HTTP 1.1 HEADER INFO ###
	$header.="POST /cgi-bin/webscr HTTP/1.1\r\n";
	$header.="Content-Type: application/x-www-form-urlencoded\r\n";
	$host=explode('//',accessData('ppSubmitSock',$ppForceSandbox)); 
	$header.="Host: ".$host[1]."\r\n"; #$header.="Host: www.paypal.com\r\n";
	$header.="Content-Length: ".strlen($req)."\r\n";
	$header.="Connection: close\r\n\r\n";
	#error_log('ppAuthHeader: '.$header.', ppAuthReq: '.$req);
	
	$fp=fsockopen(accessData('ppSubmitSock',$ppForceSandbox), 443, $errno, $errstr, 30);
	
	if(!$fp){
		$txnStatus='err'; //HTTP ERROR
	}else{
		//read the body data
		fwrite($fp,$header.$req);
		while(!feof($fp)){
			$line=trim(fgets($fp,1024)); //trim any spaces or line returns off the current data line
			$verifyRetStr.=($verifyRetStr?"\n":"").$line; //record the current data line for possible reporting below
			if($tx){ //for PDT, this returned data will be all of the order data, so do NOT break the loop once txn status is set
				if(!$txnStatus && strcasecmp($line,"SUCCESS")==0){$txnStatus='verified';}
				elseif(!$txnStatus && strcasecmp($line,"FAIL")==0){$txnStatus='ppBadDataErr';}
				elseif($txnStatus){ //if txnStatus is set, populate the ppArray with returned data
					list($key,$val)=explode("=",$line); $ppArray[urldecode($key)]=strip_tags(urldecode($val));
				}
			}else{ //for IPN, this returned data will be a verification only - transaction data was passed FIRST, so break the loop once txn status is set
				if(strcasecmp($line,"VERIFIED")==0){$txnStatus='verified';break;}
				if(strcasecmp($line,"INVALID")==0){$txnStatus='ppBadDataErr';break;}
			}
		}
		fclose($fp);
	}
	#error_log('txnStatus='.$txnStatus);
}

#error_log('PP loaded, tx: '.$tx.', ppAlt: '.$ppAlt.', txnStatus: '.$txnStatus.', ppArray:');
#errorLogArray($ppArray);

//setup returned payment status values - THESE MAY OR MAY NOT BE USED BY THE VARIOUS FUNCTIONS AND PROCESSES BELOW
$paymentType		= strtolower($ppArray['payment_type']); //Indicates whether the payment is instant or delayed. Possible values: none, echeck, instant 
$paymentStatus		= strtolower($ppArray['payment_status']); //Completed, Pending or a number of other possible values - FORCE LOWERCASE TO AVOID PAYPAL AUTO LOWERCASE POSSIBLE BUG (see link at top)
$pendingReason		= $ppArray['pending_reason']; //if payment is marked as pending, details are found here
#error_log('paymentStatus='.$paymentStatus.', paymentType='.$paymentType.', pendingReason='.$pendingReason); 
//if a paymentStatus value was returned, use it to update the retPmtStatus if needed
if($paymentStatus && ($paymentStatus=='completed' || $paymentStatus=='processed' || $paymentStatus=='completed_funds_held')){$retPmtStatus='sale';} //THIS NOT REALLY NEEDED HERE - if this was a sale, it will already be known by the enclosing script
elseif($paymentStatus && $paymentStatus!='completed' && $paymentStatus!='processed' && $paymentStatus!='completed_funds_held'){ //if the payment status is NOT Completed, translate it into one of the admin recognized formats
	if($paymentStatus=="pending"||$paymentStatus=="in_progress"){
		if($paymentType=='instant' && ($pendingReason=='authorization' || $pendingReason=='order')){
			$retPmtStatus='auth';
		}elseif($paymentType=='echeck' || $pendingReason=='echeck'){
			$retPmtStatus='echeck';
		}else{
			$retPmtStatus='pending';
		}
	}elseif($paymentStatus=='canceled_reversal'){
		$retPmtStatus='sale';
	}elseif($paymentStatus=='denied' || $paymentStatus=='expired' || $paymentStatus=='failed'){
		$retPmtStatus='failed';
	}elseif($paymentStatus=='voided'){
		$retPmtStatus='void';
	}elseif($paymentStatus=='refunded' || $paymentStatus=='partially_refunded'){
		$retPmtStatus='refunded';
	}elseif($paymentStatus=='reversed'){
		$retPmtStatus='reversed';
	}
}

if($ppAlt=='form'){ //process form builder payment submissions
	$frPwd=alphaNumOnly($ppArray['custom'],0,1,1);
	if($frPwd && $txnStatus=='verified'){#NOTE - had one issue with txnStatus not being set so keep any eye out for errors due to this happening again
		$fRow=processDB("queryAssoc","SELECT _form_setup.lookupURL, _form_data.id FROM _form_data LEFT JOIN _form_setup ON _form_setup.id=_form_data.formID WHERE _form_data.pswd='".escapeString($frPwd)."' LIMIT 1");
		header("Location: ".siteHostURL()."/forms/".$fRow['lookupURL']."?pv=1&fPrc=pmtpostok&frPwd=".$frPwd.'&txnID='.$ppArray['txn_id'].'&txnGateway=paypal&pmtStatus='.$retPmtStatus.'&pmtRep='.($tx?'PDT':'IPN'));
	}else{
		print '<h2>Sorry, '.($txnStatus!='verified'?'your payment could not be verified':'No Form ID found').'. The site administrator has been notified of this error.</h2>';
		#Please contact the site administrator: <a href="mailto:'.clientData('mailTo_error').'">'.clientData('mailTo_error').'"</a></h2>';
	}
	if($ppForceReport || $txnStatus!='verified' || !$frPwd){
		$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - PayPal ".($tx?'PDT':'IPN')." Form Payments Alert";#.' - '.date("n/j/y g:ia");
		$msg="The PayPal IPN/PDT processing script ".($txnStatus!='verified'?'had a bad txnStatus value':'was missing a form submission pswd value').'.'.
		"\n\nPP call: ".($tx?'PDT':'IPN')."\n\ntxnStatus: ".$txnStatus."\n\nfrPwd: ".$frPwd."\n\nQuery String: ".$_SERVER['QUERY_STRING'].
		"\n\n :: ".($tx?'PDT':'IPN')." Verification Header :: \n\n".$header."\n\n :: Verification Req String :: \n\n".$req."\n\n :: Verification Return String :: \n\n".$verifyRetStr."\n\nUser Agent: ".$_SERVER['HTTP_USER_AGENT'].
		"\n\n:: Payment Values ::";
		foreach($ppArray as $key=>$val){$msg.="\n".$key.": ".$val;}
		$GLOBALS['Message']=$msg;
		$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
	}
}elseif($ppAlt){ //if some alternate routing was specified, process here - this is SITE SPECIFIC
   require_once('paypal_PDT_IPN_alt.php');
}else{ //otherwise continue with standard processing ## NOTE we ASSUME here that this is a transaction tied to the standard onsite eCommerce system ##
	//if $txnStatus=='verified' then process the received variables in the database
	if($txnStatus=='verified'){
		if($ppArray['recurring_payment_id']){ //PROCESS RECURRING PAYMENTS
			# important IPN values ->  recurring_payment_id / outstanding_balance / rp_invoice_id / amount / payment_cycle => Monthly or Yearly / product_name
			#########################################################################################################################
			### COULD ADD CODE HERE FOR PROCESSING WHOLE RECURRING ORDERS THAT ARE NOT MEMBERSHIPS - ASSUMING MEMBERSHIPS FOR NOW ###
			#########################################################################################################################
			$txnType='recurring';
			//check for order ID
			$ppOrderID=$ppArray['rp_invoice_id'];
			$retPmtStatus=$ppArray['payment_status']?$ppArray['payment_status']:'na';
			//attempt to find a user account with the current recurring payment ID
			@$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `memAutoRenewID`='".$ppArray['recurring_payment_id']."' LIMIT 1");
			if(processDB('rowCt',$uRes)>0){ $uRow=processDB('assoc',$uRes);
				//route according to txn type
				switch($ppArray['txn_type']){
					case 'recurring_payment_profile_created': 
						//currently initial payment is processed as part of a one-time purchase so nothing more is required here
						//eventually this may be where we set the usract memAutoRenewActive value to 1 to show that the profile setup was successful
					break;
					case 'recurring_payment_profile_modify': 
						//found this one on stack overflow, but this doesnt appear to be an actual status message used by paypal
						//if it WERE a legit notice, we'd attempt to trigger the billOutstandingAmount API call to see that the account is paid up
					break; 
					case 'recurring_payment_suspended':
					case 'recurring_payment_suspended_due_to_max_failed_payment':
						//these would come if the payer or payee suspend the agreement - it does NOT appear that paypal sends another IPN with a profile is reactivated
						//so for now we'll ignore these messages - payment attempts will likely continue with paypal sending alert messages and user will be shown payment pending in the user account ...
					break;
					case 'recurring_payment_profile_cancel':
					case 'recurring_payment_expired':
						//recurring payment profile is ended - update the user account and generate an alert email
						 #error_log("UPDATE `_usracts` SET `tStamp`='".time()."', `memExpAlert`='0',`memExpired`='1'".($uRow['memAutoRenewID']?", `memAutoRenewActive`='0'":"")." WHERE `id`='".$uRow['id']."' LIMIT 1");
						processDB('query',"UPDATE `_usracts` SET `tStamp`='".time()."', `memExpAlert`='0',`memExpired`='1'".($uRow['memAutoRenewID']?", `memAutoRenewActive`='0'":"")." WHERE `id`='".$uRow['id']."' LIMIT 1");
						//send email
						$GLOBALS['Sender']=clientData("mailTo_storeAlerts");
						$GLOBALS['Recipient']=decryptData(accessData('encstr'),$uRow['eAdd']);
						$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - ".accessData('accountMembershipTitle')." subscription canceled";# - '.date("n/j/y g:ia");
						$GLOBALS['Message']="This is a confirmation that your ".$_SERVER['HTTP_HOST']." ".accessData('accountMembershipTitle')." subscription has been canceled.\nYou can renew your subscription at any time via your user account.";
						$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
					break;
					case 'recurring_payment_skipped':
					case 'recurring_payment_failed':
						 #error_log("UPDATE `_usracts` SET `tStamp`='".time()."', `memExpAlert`='".time()."' WHERE `id`='".$uRow['id']."' LIMIT 1");
						processDB('query',"UPDATE `_usracts` SET `tStamp`='".time()."', `memExpAlert`='".time()."' WHERE `id`='".$uRow['id']."' LIMIT 1");
						//a failed payment alert will trigger email alerts to admin and user, and update user account memExpAlert field with current timestamp
						$GLOBALS['Subject']='ALERT: '.$_SERVER['HTTP_HOST']." - ".accessData('accountMembershipTitle')." subscription payment failed - action required";# - '.date("n/j/y g:ia");.' auto recurring order failed - attention required';
						$GLOBALS['Message']="Your most recent ".accessData('accountMembershipTitle')." subscription payment could not be processed.";
						if($uRow['memAutoRenewMethod']=='ppxpress'||$uRow['memAutoRenewMethod']=='pp'){
							$GLOBALS['Message'].="\n\nPlease log in to your PayPal account and update your payment information.";
						}else{
							$GLOBALS['Message'].="\n\nPlease log in to your ".$_SERVER['HTTP_HOST']." user account, click 'Update or cancel recurring payments' and enter updated payment information.";
						}
						$GLOBALS['Recipient']=decryptData(accessData('encstr'),$oRow['eAdd']);
						$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
						//also send an alert to the store admin
						#$GLOBALS['Message']="\nThe following recurring order error message was sent to ".$GLOBALS['Recipient'].
						#".\nThe system will continue attempting to process this recurring order once daily until it is canceled or the problem is resolved.\n\n------------------------------------------\n".$GLOBALS['Message'];
						#$GLOBALS['Recipient']=clientData("mailTo_storeAlerts");
						#$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
					break;
					case 'recurring_payment': //process the recurring payment onsite is it is complete
						if(!$ppArray['payment_status'] || $ppArray['payment_status']=='Completed' || $ppArray['payment_status']=='Processed'){
							//a recurring payment has been made - update the placed orders database and add the appropriate number of membership months to the user account
							//include message in receipt from current month membership record if available
							//determine how many new membership months to add using the memType field in the current user account - if this field isnt available, perhaps rely on the payment_cycle Monthly or Yearly data
							$ppOrderID=createIncID('S'); #S prefix for subscription
							
							$addMonths=accessData('accountMembershipRenewalFreq',$uRow['memType']);
							
							processMembership('updateAccount',array($addMonths,$uRow,1));
							
							$recurPmtTotal=$ppArray['payment_gross']?$ppArray['payment_gross']:$ppArray['amount'];
							
							//get details for the new order record based on the original order record - NOTE that we assume the basic parameters of the membership cannot be changed after the initial purchase
							@$oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `orderID`='".$ppArray['rp_invoice_id']."' LIMIT 1");
							if(!@$oRow){$oRow=array();}
							$billing=$oRow?unserialize($oRow['billing'],['allowed_classes'=>false]):($uRow['billing']?$uRow['billing']:array());
							$costs=$oRow?unserialize($oRow['costs'],['allowed_classes'=>false]):array();
							//extract the itemMembership item from the original transaction record, and update it for the current transaction
							$oItems=$oRow?unserialize($oRow['items'],['allowed_classes'=>false]):array();
							$oItems['itemMembership']['price']=$oItems['itemMembership']['itemTotal']=$ppArray['amount']; //update the item price with the current amount returned by paypal
							$oItems['itemMembership']['addMonths']=$addMonths;
							$oItems['itemMembership']['cID']=time();
							
							$_SESSION['cart']=array(
								'autoTxn'=>1,
								'autoID'=>$ppArray['recurring_payment_id'],
								'acctID'=>$uRow['id'],
								'orderID'=>$ppOrderID,
								'taxID'=>$uRow['taxID'],
								'company'=>$uRow['company'],
								'firstName'=>$uRow['firstName'],
								'lastName'=>$uRow['lastName'],
								'email'=>$uRow['eAdd'],
								'billing'=>$billing,
								'cartTotal'=>$ppArray['amount'],
								'subTotal'=>$ppArray['amount'],
								'salesTax'=>$ppArray['tax'],
								'salesTaxRate'=>$costs['salesTaxRate']?number_format($costs['salesTaxRate'],4,'.',''):0,
								'salesTaxState'=>$costs['salesTaxState'],
								'salesTaxZip'=>$costs['salesTaxZip'],
								'salesTaxBreakdown'=>$costs['salesTaxBreakdown']?$costs['salesTaxBreakdown']:array(),
								'orderTotal'=>$ppArray['amount'],
								'pmtCurrency'=>"USD",
								'orderTotal'=>$recurPmtTotal,
								'pmtMethod'=>$uRow['memAutoRenewMethod'],
								'pmtType'=>'order',
								'pmtPath'=>'cart',
								'pmtStatus'=>'sale',
								'items'=>array('itemMembership'=>$oItems['itemMembership'])
								/*'items'=> array('itemMembership'=>array(
									'id' => 999999,
									'qty' => 1,
									'cID' => time(),
									'addMonths' => $addMonths
									'memOpt' => Monthly
									'autoRenew' => 1
									'category' => 'Auto Renewing'
									[itemNum] => mem-Monthly
									[itemType] => membership
									[title] => Member Access - Monthly Subscription
									[description] => 
									[myimg_main] => /_images/estore/_xc_image_membership.jpg
									[price] => 25
									[onSale] => 0
									[salePrice] => 0
									[inventory] => 1
									[qtyFixed] => 1
									[weight] => 0
									[noShip] => 1
									[noFreeShip] => 0
									[freeShip] => 0
									[pickupOnly] => 0
									[noSalesTax] => 1
									[noPromo] => 1
									[noBulk] => 1
									[itmOpt] => 
									[itemTotal] => 25
								))*/
							);
							
							#recordTransaction($txnID=0,$oID,$pmtMethod,$pmtType,$pmtPath)
							$processRes=recordTransaction($ppArray['txn_id'],$ppOrderID,$uRow['memAutoRenewMethod'],'order','cart');
							
							//update the user account if needed - NOTE that this may ADD to the processRes values, but will NOT replace it - ACCT UPDATE HANDLED ABOVE
							#if($processRes[0]=='success'){$processRes=updateTxnUserAcct($_SESSION['cart']['orderID'],'onsite',$processRes);}
							
							//generate user and admin receipt email - NOTE that this may ADD to the processRes values, but will NOT replace it
							if($processRes[0]=='success'){$processRes=generateTxnEmail('receipt','orderID',$ppOrderID,$processRes);}
							
							unset($_SESSION['cart']);
						}
					break;
				}
			}
		}else{ //PROCESS ONE-TIME PAYMENTS
			$txnType='onetime';
			//set convenience variables
			$deadTxn=strpos('sale auth pending echeck nocharge',$retPmtStatus)===false?1:0;
			$markAsComplete=strpos('sale auth nocharge',$retPmtStatus)!==false?1:0;
			//check for order ID
			$ppOrderID=$ppArray['invoice']?$ppArray['invoice']:($ppArray['custom']?$ppArray['custom']:'');
			if(!$ppOrderID){$txnStatus='noOrderID';} //if there is no order ID value, we cannot update the database, so set an error
			elseif(!$ppNoRecord){ //if the database should be updated, process here
				//only update the database if the current order is NOT already marked completed - ie, pmtStatus==sale or auth, OR if this is an IPN update, and it indicates the transaction has been killed - IE a VOID, REVERSE, ETC...
				@$oRow=processDB('queryAssoc',("SELECT `id`,`pmtStatus` FROM `_estore_transactions` WHERE `orderID`='".$ppOrderID."' LIMIT 1"));
				$alreadyComplete=strpos('sale auth nocharge',$oRow['pmtStatus'])!==false?1:0;
				if(@$oRow && (!$alreadyComplete || (!$tx && $deadTxn))){		
					//update the order status
					$processRes=updateOrderStatus('pp'.($tx?'PDT':'IPN'),$retPmtStatus,$oRow['id'],"_estore_transactions",$ppArray);
					//ONLY send a transaction complete receipt, update the user accounts and/or reduce inventory IF the transaction is fully complete - and only do this ONCE
					if($markAsComplete && !$alreadyComplete){
						//if the system tracks inventory, update the inventory here - we do NOT track any inventory reduction failure here
						if($processRes[0]=='success'){/*$processRes=*/reduceInventory($ppArray,'pp'.($tx?'PDT':'IPN'),$processRes);}
						//if the system uses shop user accounts, update the user account here
						if($processRes[0]=='success'){$processRes=updateTxnUserAcct($ppOrderID,'pp'.($tx?'PDT':'IPN'),$processRes);}
						//generate an email receipt for this order
						if($processRes[0]=='success'){$processRes=generateTxnEmail('receipt','orderID',$ppOrderID,$processRes);}
					}
				}
			}
		}
	}
	
	//email admin for any transaction that does NOT end if a txnStatus of complete (error checking)
	if($ppForceReport || $txnStatus!='verified' || $processRes[0]!='success' || $deadTxn || $retPmtStatus=='echeck' || $txnType=='recurring'){ //include echeck and recurring here FOR TESTING
		$msg='PayPal '.($tx?'PDT':'IPN')." data processed resulting in the following transaction\n\nTransaction Type: ".$txnType."\n\nTransaction Status: ".$txnStatus.
		"\n\nPayPal Payment Status: ".$ppArray['payment_status']."\n\nDB Payment Status: ".$retPmtStatus."\n\nTransaction Date: ".date("n/j/y \\a\\t g:ia",time())."\n\nOrder ID: ".($ppOrderID?$ppOrderID:'n/a').
		"\n\nError Alert: ".($processRes[1]?$processRes[1]:'n/a')."\n\n :: Payment Values :: \n\n";
		foreach($ppArray as $key=>$val){$msg.="\n".$key." = ".$val;}
		$msg.="\n\n :: ".($tx?'PDT':'IPN')." Verification Header :: \n\n".$header."\n\n :: Verification Req String :: \n\n".$req."\n\n :: Verification Return String :: \n\n".$verifyRetStr."\n\nUser Agent: ".$_SERVER['HTTP_USER_AGENT'];
		$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - PayPal ".($tx?'PDT':'IPN')." Alert - Type: ".$txnType." - Txn Status: ".$txnStatus.' - DB Pmt Status: '.$retPmtStatus;#.' - '.date("n/j/y g:ia");
		$GLOBALS['Message']=$msg;
		$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
	}
	
	//finally, for PDT, show the transaction complete page - NOTE that this is only triggered for shop systems that have onsite carts and paypal checkout
	if($tx && $txnType!='recurring' && accessData('cartType')=='onsite'){
		if($txnStatus=='verified'){ //if txnStatus==verified, clear the cart and update the txnStatus to the current payment status
			$txnStatus=$retPmtStatus; $_SESSION['cart']=0; unset($_SESSION['cart']);
		} 
		//put any alert messages into the transResMsg session variable, replacing 
		$_SESSION['transResMsg']=$processRes[1];
		switch($txnStatus){ 
			case 'cancel': $_SESSION['transResMsg']="Your order has been canceled."; break;
			case 'failed': $_SESSION['transResMsg']="Your order has failed."; break;
			case 'void': $_SESSION['transResMsg']="Your order has been voided."; break;
			case 'refunded': $_SESSION['transResMsg']="Your order payment has been refunded."; break;
			case 'reversed': $_SESSION['transResMsg']="Your order payment has been reversed."; break;
			case 'err': 
				$_SESSION['transResMsg']="We're sorry, but we encountered an error while processing your order.<br />";
				$_SESSION['transResMsg'].="If you believe you have completed payment, please contact us immediately and we will make the neccessary adjustments."; 
			break;
			case 'noOrderID': 
				$_SESSION['transResMsg']="Your order payment may have been processed by PayPal, but no Order ID was found.<br />"; 
				$_SESSION['transResMsg'].="Please contact us immediately and we will make the neccessary adjustments."; 
			break;
			case 'ppBadDataErr':
				$_SESSION['transResMsg']="We're sorry, but we encountered an error while processing your payment information.<br />";
				$_SESSION['transResMsg'].="If you believe you have completed payment, please contact us immediately and we will make the neccessary adjustments."; 
			break;
		}
		//now reroute to the completion page - if the $deadTxn variable was set, or some alert message was generated, show the errors on the estore complete page, otherwise trigger success messages
		header("Location: ".siteHostURL()."/estore-complete?".urlencode(base64_encode(!$deadTxn&&$processRes[0]=='success'&&(!$_SESSION['transResMsg']||$_SESSION['transResMsg']==$processRes[1])?"success|".$ppOrderID:"error")));
		#header("Location: ".siteHostURL()."/estore-complete?".base64_encode($processRes[0]=='success'?("success|".$orderID):"error"));
	}
}


?>