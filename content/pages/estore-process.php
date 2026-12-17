<?php 

//set a variable to indicate whether or not paypal offsite payment is being used
$ppStdTxn=(accessData('checkoutType')=='pp'||$_SESSION['cart']['pmtMethod']=='pp'||@$reqVars['pmtMethod']=='pp')?1:0;
//if processing a cart, check additional values below
if(!@$reqVars['pmtPath'] || @$reqVars['pmtPath']=='cart'){
	//check that there is a cart session, and that it has a subTotal - if not, reroute to the cart page
	if(!$_SESSION['cart'] || !$_SESSION['cart']['subTotal']){header("Location: ".siteHostURL().'/estore-cart'); exit;}
	//only perform the following checks if this is NOT a paypal checkout situation
	if(!$ppStdTxn){
		//also check for a shipping selection, and if that is missing, reroute to the shipping page
		if($_SESSION['cart']['shipOrder'] && !$_SESSION['cart']['shipSelect']){header("Location: ".siteHostURL().'/estore-shipping'); exit;}
		//also check for billing information and reroute to the billing page if needed - if no shipping info there MUST be billing info, otherwise skip if orderTotal == 0 & no pmyDelay value (amazon pay skips all this)
		if($_SESSION['cart']['pmtMethod']!='amz' && ((/*$_SESSION['cart']['orderTotal']<=0 &&*/ !$_SESSION['cart']['shipOrder'] && !$_SESSION['cart']['billing']) ||
		(($_SESSION['cart']['orderTotal']>0 || $_SESSION['cart']['pmtDelayItems']) && (!$_SESSION['cart']['billing'] || ($_SESSION['cart']['pmtMethod']=='cc' && !$_SESSION['cart']['cc']) || ($_SESSION['cart']['pmtMethod']=='ppxpress' && !$_SESSION['pp']['payerID']/*!@$_SESSION['pp']['TOKEN']*/))))){
			header("Location: ".siteHostURL().'/estore-billing'); exit;
		}
	}
}elseif(!$_SESSION['cart']){ //if this is not a cart checkout and no cart session has been created, create it here - SAME CART SETUP AS FOUND IN estore-cart-content.php script
	$_SESSION['cart']=array('cartSessID'=>createID(40),'uid'=>@$_SESSION['usract']['id'],'items'=>array(),'shipOpts'=>array(),'shipping'=>array(),'billing'=>array());
}
		
//reset variables
$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr'); $_SESSION['transResMsg']=""; if(@$reqVars['pmtPath']!='page'){$reqVars=array();} //reset reqVars if not page pmtPath
$amzPay=$_SESSION['cart']['pmtMethod']=='amz'?1:0; //shortcut used for error checking below - calls amzFailAlert() function in txn_functions.php
$amzPayLog=$amzPay&&accessData('amz_log')?1:0;

//setup cart processing values - overwrite if reqVars values were sent
if(!$_SESSION['cart']['pmtType']||!empty($reqVars['pmtType'])){$_SESSION['cart']['pmtType']=$reqVars['pmtType']??'order';} //order, donation, sponsorship, etc - default to order
if(!$_SESSION['cart']['pmtMethod']||!empty($reqVars['pmtMethod'])){$_SESSION['cart']['pmtMethod']=$ppStdTxn?'pp':($reqVars['pmtMethod']??'cc');} //default to credit card - this SHOULD be set on the billing screen or supplied via reqVars
if(!$_SESSION['cart']['pmtPath']||!empty($reqVars['pmtPath'])){$_SESSION['cart']['pmtPath']=$reqVars['pmtPath']??'cart';} //cart, form, page or admin - default to cart (estore transactions are always cart)
if($_SESSION['cart']['pmtPath']!='cart' && !empty($reqVars['orderTotal'])){$_SESSION['cart']['orderTotal']=$reqVars['orderTotal'];} //if not cart checkout, and an orderTotal was provided via reqVars, use it as the cart orderTotal
$_SESSION['cart']['pmtStatus']=$ppStdTxn?'unconfirmed':($_SESSION['masterPrefs']['pmtProcessType']??($reqVars['pmtStatus']??'sale')); //default to sale
//10-06-21 DBH - if this order is NOT being shipped and pmtStatus==auth AND pmtCaptureForNoShip=1, then convert to immediate payment capture
if($_SESSION['cart']['pmtStatus']=='auth' && !$_SESSION['cart']['shipOrder'] && $_SESSION['masterPrefs']['pmtCaptureForNoShip']){$_SESSION['cart']['pmtStatus']='sale';}
if(!$_SESSION['cart']['orderID']){ //generate orderID if needed - created here initially for carts and not replaced until order is processed
	if($_SESSION['masterPrefs']['incOrderID']){
		$_SESSION['cart']['orderID']=createTableIncID('_estore_transactions',8642,7,4); #createTableIncID($tbl="",$startVal=0,$numLen=4,$prefixLen=0)
	}else{
		$_SESSION['cart']['orderID']=createIncID(); #createIncID(strtoupper(substr($_SESSION['cart']['pmtType'],0,1)));
	} 
}

if(function_exists('customStorePreProcess')){customStorePreProcess();} //10-4-24 TWRP

$pmtPath=$_SESSION['cart']['pmtPath']; //set local pmtPath variable for post process routing below after the cart session has been cleared
#$orderID=$_SESSION['cart']['orderID'];

//if cart checkout, check to make sure the querystring contains a reference to the current session cart, and proceed only if it does - this extra security is NOT needed for the paypal checkout since no payment is being made at this step
//10-17-23 CANNOT USE this extra step with subsequent STRIPE cycles because txnID will be sent in the query string once javascript verification is complete (if cart>stripe is not set, this is first time through and validation here is fine)
$ordGetStr=explode('&',urldecode($_SERVER['QUERY_STRING']??""),2); $ordGetStr=$ordGetStr[0]; #error_log('ordGetStr: '.$ordGetStr); //7-9-24 - remove any potential additions to the query string leaving JUST the cartSessID value -> "&" never appears in base64 encoded strings
if($_SESSION['cart']['pmtPath']=='cart' && !$ppStdTxn && (!$ordGetStr || base64_decode($ordGetStr)!=substr($_SESSION['cart']['cartSessID'],-8))){
	$processRes=array('error','Error: Order information not found - please try again.',0);
}else{
	//check for known fraud values and kill transaction - this is done here to catch any type of checkout processing, local or remote - 9-14-22 Moore
	queryTxnFailTable('checkCartVals');
	//check for dupliate submission - if a duplicate is found AND is a paypal checkout, simply DELETE the existing order entry and create a new one (user must have come back from paypal and is restarting the checkout process)
	$processRes=uniqueTransCheck($_SESSION['cart']['orderID'],$_SESSION['cart']['pmtType'],$ppStdTxn);
	//not a duplicate order ID, or was a paypal transaction, so continue here - if post-purchase account should be created, setup here (must come BEFORE payment processing since subscriptions are updated in that step) - 1-3-24 DBH
   if($processRes[0]=='success' && !empty($_SESSION['cart']['acctSetup']['apswd']) && !empty($_SESSION['cart']['acctSetup']['aemail'])){ //ALL post checkout acct setup added for DBH on 1-3-24
      if(!empty($_SESSION['usract']['id'])){$acctExists=1;} //check for an existing account with this email address, if unavailable add a stub record for this email address
      else{
         $uQ="SELECT * FROM `_usracts` WHERE `eAdd`='".escapeString($_SESSION['cart']['acctSetup']['aemail'])."' LIMIT 1";
         $acctExists=processDB('queryRowCt',$uQ)>0?1:0;
         if(!$acctExists){processDB('query',"INSERT INTO `_usracts` (`id`,`eAdd`) VALUES ('0','".escapeString($_SESSION['cart']['acctSetup']['aemail'])."')");}
         $uRow=processDB('queryAssoc',$uQ); $qStr=""; $ckVals=array('firstName','lastName','address','city','state','country','zip','phone'); 
         //now update any missing values in the current user account, though ALWAYS use provided password
         foreach($ckVals as $ck){
            if(!$uRow[$ck] && !empty($_SESSION['cart']['acctSetup'][$ck])){$qStr.="`".$ck."`='".escapeString($_SESSION['cart']['acctSetup'][$ck])."',";}
         }
         $_SESSION['cart']['acctIsNew']=empty($acctExists)?1:0; //used by the sessionAcctSetup function when testing membership trial allowance 4-9-25 DBH
         $hashPswd=hashValue(decryptData(accessData('encstr'),$_SESSION['cart']['acctSetup']['apswd']),1);
         processDB('query',"UPDATE `_usracts` SET ".$qStr."`pswd`='".escapeString($hashPswd)."',`tStamp`='".time()."',`approved`='1' WHERE `id`='".intval($uRow['id'])."' LIMIT 1"); 
         sessionAcctSetup($uRow['id'],$_SESSION['cart']['acctSetup']['apswd'],1,"");
      }
      //if a free trial promo code was used and this was an existing account, make sure the code can be used and alert the user if not - all other restricted code types would have been caught in cart
      if($acctExists && !empty($_SESSION['cart']['promoCode']['pType']) && $_SESSION['cart']['promoCode']['pType']=='trial' && $_SESSION['usract']['memExpDate']){
         $processRes=array('error','Sorry, you cannot use a free trial with this account.',0);
      }
   }
   //continue with payment processing if no errors thus far
   if($processRes[0]=='success'){
		//only run a payment processing transaction if the order total is greater than zero OR pmtDelayItems has value - DBH 3-8-23
		if($_SESSION['cart']['orderTotal']<=0 && !$_SESSION['cart']['pmtDelayItems']){
			$_SESSION['cart']['pmtStatus']='nocharge'; //if the order total was zero, change the payment type value to nocharge
			$_SESSION['cart']['pmtMethod']='nocharge';
			$processRes=array('success','',0);
		}else{
			//process according to payment method
			switch($_SESSION['cart']['pmtMethod']){
            case 'stripe': #error_log('confToken: '.$_SESSION['cart']['stripe']['confToken'].', pmtIntID: '.$_SESSION['cart']['stripe']['pmtIntID']);
               $gwAction=""; $gwTitle=""; $gwPmtPath='cart'; $gwRetURL=siteHostURL().'/estore-process?'.urlencode(base64_encode(substr($_SESSION['cart']['cartSessID'],-8))); 
               if(empty($_GET['txnID'])){ #error_log('no txnID'); //transaction incomplete - either show payment inputs or payment processing steps
                  if(empty($_GET['txnCk']) && empty($_SESSION['cart']['stripe']['confToken']) /*&& empty($_SESSION['cart']['stripe']['pmtIntID'])*/){ #error_log('ck1'); //if no stripe session values have been created, show the payment collection inputs
                     $gwAction='pmt_client'; $gwTitle='<h5>'.ucwords($_SESSION['cart']['pmtType']).' Total: $'.$_SESSION['cart']['orderTotal'].'</h5>';
                  }else{ #error_log('ck2'); //if a session does exist but no transaction ID has been generated, assume the payment must be processed here
                     $gwAction=empty($_SESSION['cart']['stripe']['pmtIntID']) && !empty($_SESSION['cart']['stripe']['confToken'])?'pmt_process':'pmt_post'; 
                     $gwTitle='<div class="stripe_hide_on_error"><h3>Payment Processing</h3><h5>One Moment Please</h5></div>';
                  }
               }else{ //if txnID is available, the transaction is complete - ASSUMING immediate payment capture, NOTE that webhook calls COULD change this status
                  #$processRes=array('success','',$_GET['txnID'],'sale'); #error_log('all good');
                  $spType=$_SESSION['cart']['stripe']['pmtType']??'';
                  $captureType=($_SESSION['cart']['pmtStatus']??'sale')!='sale' && ($_SESSION['masterPrefs']['pmtProcessType']??'sale')=='auth' && !empty($spType) && strpos('card link',$spType)!==false?'auth':'sale';
                  #$captureType=($_SESSION['masterPrefs']['pmtProcessType']??'sale')=='auth' && ($_SESSION['cart']['stripe']['pmtType']??'')=='card'?'auth':'sale';
                  #$captureType=($_SESSION['masterPrefs']['pmtProcessType']??'sale');//1-28-26 Moore - If processing via manual capture (auth), Stripe Will filter out incompatible payment options during the checkout process
                  $processRes=array('success','',$_GET['txnID'],$captureType); #error_log('all good');
               }
               #error_log('gwAction: '.$gwAction);
               if($gwAction){ //if an action was setup for stripe checkout, bring in checkout script and exit the processing script
                  require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-stripecheckout.php"); exit; 
               }
            break;
				case 'amz': 
					//update the amazon pay session object with final order values
					require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/amazon/cms_interface.php");
					$amzStep=$_SESSION['amz']['amzPmtComplete']?'completeCheckoutSession':'updateCheckoutSession'; //amzPmtComplete set in estore-amazonpay.php
					if($amzPayLog){error_log('amzpay order init processing, orderID: '.$_SESSION['cart']['orderID'].', pmtPath: '.$_SESSION['cart']['pmtPath'].', amzStep: '.$amzStep);}
					$errMsg=amazonPayAction($amzStep);
					$processRes=array(($errMsg?'error':'success'),$errMsg,($_SESSION['amz']['amzPmtComplete']?$_SESSION['amz']['txnID']:0)); //txnID set in amazonPayAction('completeCheckoutSession') function
					if($errMsg){amzFailAlert($processRes[1],$amzStep);}
					if(!$errMsg && $_SESSION['amz']['amzPmtComplete']){
						amazonPayAction('reset'); //clear the amz session at ths point
						if($amzPayLog){error_log('amzpay txn verified, session reset, orderID: '.$_SESSION['cart']['orderID'].', pmtPath: '.$_SESSION['cart']['pmtPath'].', amzStep: '.$amzStep);}
					} 
				break;
				case 'po':
					//purchase order transactions are marked as authorized
					$_SESSION['cart']['pmtStatus']='auth';$processRes=array('success','',0);
				break;
				case 'pc':
					//paper check transactions are marked as pending
					$_SESSION['cart']['pmtStatus']='pending';$processRes=array('success','',0);
				break;
				case 'eft':
					//process the eft through the gateway if applicable, if processing offline, return success automatically AND force pmtStatus to 'auth'
					if(accessData('eftProcess')=='gateway'){$processRes=gatewayPmtProcess($_SESSION['cart']['pmtPath'],$_SESSION['cart']['pmtMethod'],$_SESSION['cart']['pmtStatus'],$_SESSION['cart']['orderID'],0);}
					elseif(accessData('eftProcess')=='offline'){$_SESSION['cart']['pmtStatus']='auth';$processRes=array('success','',0);}
				break;
				case 'cc': 
					//validate the credit card number first, then proceed to gateway
					$processRes=validateCC($_SESSION['cart']['pmtPath'],1,$_SESSION['masterPrefs']['requireCVV']!='no'?1:0,0);
					if($processRes[0]=='success'){
						//process the card through the gateway if applicable, if processing offline, return success automatically AND force pmtStatus to 'auth'
						if(accessData('ccProcess')=='gateway'){$processRes=gatewayPmtProcess($_SESSION['cart']['pmtPath'],$_SESSION['cart']['pmtMethod'],$_SESSION['cart']['pmtStatus'],$_SESSION['cart']['orderID'],0);}
						elseif(accessData('ccProcess')=='offline'){$_SESSION['cart']['pmtStatus']='auth';$processRes=array('success','',0);}
					}
					//add a link back to the billing screen if an error was thrown here AND this is a cart checkout (otherwise we're still on the form screen)
					if($processRes[0]!='success' && $_SESSION['cart']['pmtPath']=='cart'){$processRes[1].='<p><a href="/estore-billing">&#x00ab; Return to Billing Screen</a></p>';}
				break;
            case 'token': //TLI eTapestry 10-18-24
            case 'cc_token':
            case 'eft_token':
               $processRes=gatewayPmtProcess($_SESSION['cart']['pmtPath'],$_SESSION['cart']['pmtMethod'],$_SESSION['cart']['pmtStatus'],$_SESSION['cart']['orderID'],0);
            break;
				case 'ppxpress': 
					//complete the paypal checkout process here if token and payerID are available
					if(!@$_SESSION['pp']['TOKEN']){
						$processRes=array('error','<p style="color:#ff0000;font-weight:bold;">Error: PayPal Express Checkout Token Not Found.</p>',0);
					}elseif(!@$_SESSION['pp']['payerID']){
						$processRes=array('error','<p style="color:#ff0000;font-weight:bold;">Error: PayPal Express Checkout Payer ID Not Found.</p>',0);
					//IF a token has already been created and a membership was added to the cart after that step, and we are setting up auto-recurring payments via the paypal gateway, the token must be created again so the billing agreement can be shown
					}elseif($_SESSION['cart']['items']['itemMembership'] && $_SESSION['cart']['items']['itemMembership']['autoRenew']==1 && accessData('accountMembershipRenewalType')=='auto-gateway' && !$_SESSION['pp']['beginRecurPmt']){
						$ppErr='Error: It appears you have added a membership subscription after initiating your PayPal Express Checkout.  You must restart your Express Checkout from the shopping cart to include this subscription.';
						$processRes=array('error','<p style="color:#ff0000;font-weight:bold;">'.$ppErr.'</p>',0);
					}else{
						$processRes=gatewayPmtProcess($_SESSION['cart']['pmtPath'],$_SESSION['cart']['pmtMethod'],$_SESSION['cart']['pmtStatus'],$_SESSION['cart']['orderID'],0);
					}
					//add a link back to the cart screen if an error was thrown here AND this is a cart checkout (otherwise we're still on the form screen)
					if($processRes[0]!='success' && $_SESSION['cart']['pmtPath']=='cart'){$processRes[1].='<p><a href="/estore-cart">&#x00ab; Return to Shopping Cart</a></p>';}
					//clear the paypal session data at this point, regardless of success or failure - the transaction should be complete (cart data is still in use and will be cleared below)
					unset($_SESSION['pp']);
				break;
				case 'pp':
					//nothing more needed here
				break;
			}
		}
		
		//record the transaction in the local database (inventory management also happens in this function)
		if($processRes[0]=='success'){
			if($processRes[3]&&$processRes[3]!=$_SESSION['cart']['pmtStatus']){$_SESSION['cart']['pmtStatus']=$processRes[3];} //if the processRes has a 4th element - it will be a revised payment status
			$processRes=recordTransaction($processRes[2],$_SESSION['cart']['orderID'],$_SESSION['cart']['pmtMethod'],$_SESSION['cart']['pmtType'],$_SESSION['cart']['pmtPath']);
			if($amzPayLog){error_log('amzpay recordTransaction complete, orderID: '.$_SESSION['cart']['orderID'].', pmtPath: '.$_SESSION['cart']['pmtPath'].', processRes[0]: '.$processRes[0]);}
			if($processRes[0]!='success'&&$amzPay){amzFailAlert($processRes[1],'recordTransaction');}
		}
		
		//if transaction was recorded successfully, update the estoreDataTracking script if needed (for non-admin orders) (ex mailchimp for Zubaz)
		if($processRes[0]=='success' && accessData('estoreDataTracking')){
         estoreDataTrackProcess('orderplaced'); // 12-8-22 NoseJammer UPDATED to function access - estoreDataTracking added in _libs_inc.php
			#$storeTrackRT='orderplaced'; require_once($_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/_track/'.accessData('estoreDataTracking').'.php');
		}
		
		//if this IS a paypal standard transaction, make SURE there is a local transaction ID available
		//if this is NOT a paypal standard transaction, process further order completion variables (payPal standard will process inventory / user account / txn email functions via paypal_IPN_PDT script)
		if($ppStdTxn){
			if($processRes[0]=='success' && !$processRes[2]){
				$processRes=array('error','Error: Unable to record pending transaction prior to PayPal checkout.'.($_SESSION['cart']['pmtPath']=='cart'?'<br />Please return to the cart screen and try again.':''),0);
			}else{
				$localTxnID=$processRes[2];
			}
		}else{
			//if the order was recorded successfully, reduce the available inventory of the purchased items if required - NOTE that we do NOT track any inventory reduction failure here
			if($processRes[0]=='success'){
				/*$processRes=*/reduceInventory($_SESSION['cart']['items'],'onsite',$processRes,'cart'); 
				if($amzPayLog){error_log('amzpay reduceInventory complete, orderID: '.$_SESSION['cart']['orderID'].', pmtPath: '.$_SESSION['cart']['pmtPath'].', processRes[0]: '.$processRes[0]);}
				if($processRes[0]!='success'&&$amzPay){amzFailAlert($processRes[1],'reduceInventory');}
			}
			
			//update the user account if needed - NOTE that this may ADD to the processRes values, but will NOT replace it
			if($processRes[0]=='success'){
				$processRes=updateTxnUserAcct($_SESSION['cart']['orderID'],'onsite',$processRes); 
				if($amzPayLog){error_log('amzpay updateTxnUserAcct complete, orderID: '.$_SESSION['cart']['orderID'].', pmtPath: '.$_SESSION['cart']['pmtPath'].', processRes[0]: '.$processRes[0]);}
				if($processRes[0]!='success'&&$amzPay){amzFailAlert($processRes[1],'updateTxnUserAcct');}
			}
			
			//generate user and admin receipt email - NOTE that this may ADD to the processRes values, but will NOT replace it
			if($processRes[0]=='success'){
				$processRes=generateTxnEmail('receipt','orderID',$_SESSION['cart']['orderID'],$processRes); 
				if($amzPayLog){error_log('amzpay generateTxnEmail complete, orderID: '.$_SESSION['cart']['orderID'].', pmtPath: '.$_SESSION['cart']['pmtPath'].', processRes[0]: '.$processRes[0]);}
				if($processRes[0]!='success'&&$amzPay){amzFailAlert($processRes[1],'generateTxnEmail');}
			}

         //10-26-23 MAS - if a custom process function exists, run it here
         if($processRes[0]=='success' && function_exists('customEstoreProcess')){customEstoreProcess();} //older - SMEI (updated), anyone else?
         if($processRes[0]=='success' && function_exists('customStoreProcess')){customStoreProcess();}
			
			//lastly, if the process has been successful, save the order ID for use below, and clear the cart session array
			if($processRes[0]=='success'){
				$orderID=$_SESSION['cart']['orderID']; $_SESSION['cart']=0; unset($_SESSION['cart']);
				if($amzPayLog){error_log('amzpay processing complete, cart reset, orderID: '.$orderID.', pmtPath: '.$pmtPath.', processRes[0]: '.$processRes[0]);}
			}
		}
	}
}

if($amzPayLog){error_log('amzpay pre redirect, orderID: '.$orderID.', pmtPath: '.$pmtPath.', processRes[0]: '.$processRes[0]);}

//if this is a cart transaction AND is NOT a paypal transaction, OR if the transaction failed (onsite or paypal), redirect to the order completion page
if($pmtPath=='cart' && (!$ppStdTxn || $processRes[0]!='success')){
	//put any alert messages into the transResult session variable & reroute to the completion page
	$_SESSION['transResMsg'].=$processRes[1];
	$ordGetStr=urlencode(base64_encode($processRes[0]=='success'?("success|".$orderID):"error"));
	if($amzPayLog){error_log('amzpay '.($processRes[0]=='success'?'success':'error').', orderID: '.$orderID.', estore-complete redirect, GET: '.$ordGetStr);}
	header("Location: ".siteHostURL()."/estore-complete?".$ordGetStr);	
	exit;
}elseif($ppStdTxn){ //if this is a successful paypal transaction, pull in the paypal checkout processing form to complete the payment process
	require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-ppcheckout.php');
}

//if not a cart or ppTrans, the assumption is that this script has been processed as an include (ex, TLI donations page)

?>