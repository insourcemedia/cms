<?php 
## PROCESS TRANSACTIONS VIA PAYPAL API - THIS CODE USED BY THE gatewayPmtProcess() FUNCTION ##

## integration instructions -> https://developer.paypal.com/webapps/developer/docs/classic/api/NVPAPIOverview/  and  https://developer.paypal.com/webapps/developer/docs/classic/api/ ##

## PROVIDED PARAMETERS: $pmtPath, $pmtMethod, $pmtStatus, $orderID, $txnID, $custID, $acctID, $gwAction, $custAcctReq ##
## GENERATE ARRAY WITH 3 VALUES -> $processRes=array( success or error, message to display(if any) , gateway provided transaction ID or 0, new payment status if needed ); ##
## $gwAction variable will be supplied for action routing, with these possible values -> pmtVoid, pmtRefund, pmtProcess (default), updateRecurPmt, beginRecurPmt, createAct, updateActUSR, updateActCC, updateActEFT ##

require_once("paypal_API.php"); //get the paypal API functions
 
## SHARED VARIABLES ##

$cName=array(); if($reqVars['ccName']){$cName=explode(" ",$reqVars['ccName'],2);} //split the card holder name on space
//get an email address
$eAdd=$reqVars['email']?$reqVars['email']:($_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):'');
//lookup the payment country code
if($reqVars['country']){ #if($_SESSION['cart']['billing']['country']){
	if(strlen($reqVars['country'])==2){$cCode=$reqVars['country'];}
	else{
		$cCodes=selectLists('','countryCodes','','retarray',0);
		$cCode=array_search($reqVars['country'],$cCodes); #$cCode=array_search($_SESSION['cart']['billing']['country'],$cCodes);
	}
}
$countryCode=urlencode($cCode?$cCode:"US");
$cCart=$pmtPath=='aCart'?'aCart':'cart';
$currencyCode=$reqVars['currencyCode']?$reqVars['currencyCode']:"USD";

## GATEWAY ACTION PROCESSING ##
	
switch($gwAction){
	case 'pmtVoid': /* ## SET THIS UP ## */ break;
	case 'pmtRefund': /* ## SET THIS UP ## */ break;
	case 'pmtProcess': //process or update a single transaction OR begin a recurring payment profile if needed - BOTH direct payment and express checkout transactions are updated here
	case 'beginRecurPmt': 
		if($txnID){ //update a previous one-time transaction 
			if($pmtStatus=='sale'){/*error_log('capture prior auth,txnID='.$txnID);*/
				$ppRes=ppCapturePayment($reqVars['orderTotal'], $currencyCode, $txnID, $orderID);
				$processRes=ppTxnReturnProcess($ppRes,$pmtMethod);
			}
		}elseif($reqVars['orderTotal']>0){ //process or complete a NEW transaction - ALL RECURRING TRANSACTIONS ARE INITIALLY BILLED AS ONE-TIME TRANSACTIONS
			if($pmtStatus=='auth'){$pmtStatus='authorization';} //convert 'auth' to 'authorization' for paypal functions
			if($pmtMethod=='ppxpress'){ //this will complete the transaction started in the estore-ppxpress script, based on a paypal token and payerID generated earlier
				$ppRes=ppExpressCheckoutPayment($reqVars['orderTotal'], $reqVars['subTotal'], $reqVars['discountTotal'], ($reqVars['salesTax']+$reqVars['shipSalesTax']), $reqVars['shipTotal'], $currencyCode, $pmtStatus, 
				$_SESSION['pp']['payerID'], $_SESSION['pp']['TOKEN'], $orderID);
				$processRes=ppTxnReturnProcess($ppRes,$pmtMethod);
			}elseif($pmtMethod=='cc'){ #error_log('cc process');
				//process direct payment	
				$ppRes=ppDirectPayment($reqVars['orderTotal'], $reqVars['subTotal'], $reqVars['discountTotal'], ($reqVars['salesTax']+$reqVars['shipSalesTax']), $reqVars['shipTotal'], $currencyCode, $pmtStatus, 
				$reqVars['ccType'], $reqVars['ccNum'], ($reqVars['ccExpM'].$reqVars['ccExpY']), $reqVars['ccCVV'], 
				$cName[0], $cName[1], $reqVars['address'], $reqVars['city'], $reqVars['state'], $reqVars['zip'], $eAdd, $countryCode, $orderID);
				$processRes=ppTxnReturnProcess($ppRes,$pmtMethod);
			}
			#$processRes=array('success','',0); // force success for testing
		}
		//if a recurring payment profile must be created as part of a new transaction, continue here to set that up - INITIAL COSTS ARE ALWAYS BILLED ABOVE AS ONE-TIME TRANSACTIONS
		if(!$txnID && $processRes[0]=='success' && 
		(($gwAction=='beginRecurPmt' && $reqVars['pmtFrequency'] && $reqVars['pmtFrequency']!='One-Time') || 
		($reqVars['items']['itemMembership'] && $reqVars['items']['itemMembership']['autoRenew']==1 && accessData('accountMembershipRenewalType')=='auto-gateway'))){
			//if the gwAction is to begin recurring pmt, assume the entire cart value will be recurring, otherwise assume this is a membership setup and only the membership cost should be renewing
			#$recurName=$gwAction=='beginRecurPmt'?'Order: '.$orderID:$reqVars['items']['itemMembership']['title'];
			$recurType=$gwAction=='beginRecurPmt'?'order':'membership';
			$recurSelect=$gwAction=='beginRecurPmt'?$reqVars['pmtFrequency']:($reqVars['items']['itemMembership']['memOpt']?$reqVars['items']['itemMembership']['memOpt']:'Monthly');
			$recurTotal=$gwAction=='beginRecurPmt'?$reqVars['orderTotal']:$reqVars['items']['itemMembership']['price'];
			//if there is sales tax in the cart, and the membership is taxable, setup the membership salestax
			if($gwAction!='beginRecurPmt' && $reqVars['items']['itemMembership']['noSalesTax']!=1 && $reqVars['salesTaxRate']){
				$recurTax=number_format($reqVars['items']['itemMembership']['price']*$reqVars['salesTaxRate'],2,'.',''); #error_log('recurTax='.$recurTax);
			}else{$recurTax=0;}
			//$recurData will be -> array(period, frequency, nextPaymentInt, nextPaymentDate)
			$recurData=ppRecurSetup($recurSelect,$gwAction=='beginRecurPmt'?0:1);
			//NOTE that the credit card vars will only have value if this is an onsite transaction - if a ppexpress token is available, it will be found and used within the function
			$ppRes=ppCreateRecurringPaymentsProfile($recurType, $recurTotal, $recurTax, $currencyCode, $recurData[0], $recurData[1], $recurData[2], 
			$reqVars['firstName'], $reqVars['lastName'], $reqVars['address'], $reqVars['city'], $reqVars['state'], $reqVars['zip'], $eAdd, $countryCode, $orderID,
			$cName[0], $cName[1], $reqVars['ccType'], $reqVars['ccNum'], ($reqVars['ccExpM'].$reqVars['ccExpY']), $reqVars['ccCVV']);
			//NOTE that we DO NOT want to interfere with the main processRes values at this point, since the one-time transactions have been successfully processed by this point
			$processResRecur=ppTxnReturnProcess($ppRes,$pmtMethod,'beginRecurPmt');
			//process recurring profile setup result
			if($processResRecur[0]=='error'){
				$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Recurring Payment Setup Error - ".date("n/j/y g:ia");
				$GLOBALS['Message']="The ".$_SERVER['HTTP_HOST']." payment gateway has just failed to create a recurring payment profile.\nThe following error was returned by the gateway.\n----------------------\n".
				strip_tags(str_replace("<br />","\n",str_replace("<p>","\n",$processResRecur[1])));
				$GLOBALS['Message'].="\n----------------------\nOrder ID: ".$orderID;
				$GLOBALS['Message'].="\n----------------------\nCustomer Name: ".$reqVars['firstName']." ".$reqVars['lastName'];
				$GLOBALS['Message'].="\n----------------------\nCustomer Email Address: ".$eAdd;
				$GLOBALS['Message'].="\n----------------------\nCustomer IP: ".$_SERVER['REMOTE_ADDR'];
				$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
				//Add the error information generated by the recurring transaction setup failure to the $_SESSION['transResMsg'] variable
				$_SESSION['transResMsg'].='<div class="shopCompleteAlertDiv">'.str_replace('h2','h3',$processResRecur[1]).'</div>';
			}elseif($gwAction=='beginRecurPmt'){ //for whole-order recurring payments, add the returned recurring transaction profile ID to the current order 
				$_SESSION[$cCart]['autoID']=$processResRecur[2]; 
				## DOES ANY OTHER SETUP NEEDS TO HAPPEN HERE TO ALLOW AUTO REORDER MODIFICATIONS? ##
			}else{ //for membership subscriptions, save the recurring profile ID into the user account table and indicate that an auto renewing membership is active
				$_SESSION[$cCart]['items']['itemMembership']['memAutoRenewID']=$processResRecur[2];
				$_SESSION[$cCart]['items']['itemMembership']['memAutoRenewMethod']=$pmtMethod;
				$_SESSION[$cCart]['items']['itemMembership']['memAutoRenewActive']=1; //ActiveProfile or PendingProfile could be used to set this value - when the profile is officially created, an IPN notice is sent which could update this if needed
				$_SESSION[$cCart]['items']['itemMembership']['memAutoRenewStatus']=$processResRecur[3];  //ActiveProfile or PendingProfile - not using this at the moment, always assume an active profile, any trouble alerts will come via IPN
			}
		}
	break;
	case 'updateRecurPmt':
		#$recurAct and $recurID provided by enclosing script
		$ppRes=0;
		switch($pmtStatus){ //using the gatewayPmtProcess $pmtStatus argument to carry the recurring process routing
			case 'cancel':
				$recurNote='Recurring payment canceled';
				$ppRes=ppManageRecurringPaymentsProfileStatus($txnID,$recurNote,'Cancel');
				$processRes=ppTxnReturnProcess($ppRes,'',$gwAction);
			break;
			case 'updatePmt':
				$recurNote='New payment source selected'; #$reqVars['ccName']
				$ppRes=ppUpdateRecurringPaymentsProfile($txnID, $recurNote, 0, 0, $reqVars['ccType'], $reqVars['ccNum'], ($reqVars['ccExpM'].$reqVars['ccExpY']), $reqVars['ccCVV']);
				//if the update was successful, check to see if there is an outstanding balance to bill, and attempt to process it if possible
				$processRes=ppTxnReturnProcess($ppRes,'',$gwAction);
				if($processRes[0]=='success'){
					$ppRes2=ppGetRecurringPaymentsProfileDetails($txnID);
					if(strtoupper($ppRes2["ACK"])=='SUCCESS' && floatval($ppRes2["OUTSTANDINGBALANCE"])>0){
						$recurNote='Processing outstanding subscription balance';
						$ppRes3=ppBillOutstandingAmount($txnID,$recurNote,0); //ignore return values here - if outstanding amounts were processed, account updates will come via IPN
						if(strtoupper($ppRes3["ACK"])=='SUCCESS'){$processRes[1].="Your outstanding subscription balance has been processed.";}
					}
				}
			break;
			default:
				$processRes=array('error', 'No payment update action found', 0);
			break;
		}
	break;
	case 'createAct': /*NOT USED*/ break;
	case 'updateActUSR':  /*NOT SETUP - SEE ANET*/ break;
	case 'updateActCC':  /*NOT SETUP - SEE ANET*/ break;
	case 'updateActEFT':  /*NOT SETUP - SEE ANET*/ break;
}

//a processRes array should have been generated above and will be used by the enclosing script



?>