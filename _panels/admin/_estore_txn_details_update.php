<?php
if(strpos($_SERVER['PHP_SELF'],'_estore_txn_details_update.php')!==false){
	//grab the libraries
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//extract any sent variables and/or files - DONT escape
	$reqVars=array();
	foreach($_REQUEST as $key => $val){eval("\$reqVars['".$key."']=@checkSlashes(\$_REQUEST['".$key."'],0,0,1,1,1);/*error_log('".$key."='.\$reqVars['".$key."']);*/");}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
}
#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/txn_functions.php"); //include the registration process functions - in _libs_inc now
#accessData('setupPrefs','master'); //make sure master site prefs are available - in _setup now

//function to process order updates
function updateOrder($rt="",$rID=0){
	global $reqVars, $curPanel; 
	$ckTable=$curPanel?$curPanel:($_SESSION['curPanel']?$_SESSION['curPanel']:'_estore_transactions');
	$ckTable=explode('--',$ckTable); $ckTable=$ckTable[0];
	//process according to specified routing
	switch($rt){
		
		case 'processPayment':
			//reset variables and fetch order data
			$processOK=0;
			$res=processDB('query',"SELECT * FROM `".$ckTable."` WHERE `id`='".$rID."' LIMIT 1");
			$row=processDB('assoc',$res);
			//return if there are any issues with the payment status
			if($row["pmtStatus"]=='failed'||$row["pmtStatus"]=='rejected'){return 'paymentError|This payment has already failed or has been rejected by the processor.';}
			#if($row["pmtStatus"]=='pending'){return 'paymentError|This payment is pending and must be completed by the payment processor.';} ## ALLOW FORCING PENDING PAYMENTS TO COMPLETE ##
			if($row["pmtStatus"]=='nocharge'){return 'paymentError|No payment is required.';}
			if($row["pmtStatus"]=='sale'){return 'paymentError|This payment has already been processed.';}
			#if($row["pmtStatus"]!='auth'){return 'paymentError|This payment is not authorized.';}
			$reqVars['orderTotal']=$row['pmtTotal']; //put the current order total back into the reqVars array for possible use in completing the transaction (in some cases the value may have changed since the original auth)
			//switch processing according to pmtMethod
			switch($row['pmtMethod']){
				case 'cc': 
				case 'eft':
				case 'ppxpress': 
					if($row['txnID']){ //if a transaction ID exists, complete the payment via the payment gateway, otherwise simply mark as processed
						$processRes=gatewayPmtProcess('admin',$row['pmtMethod'],'sale',$row['orderID'],$row['txnID'],0,'pmtProcess');
						//if error, return the error, if success, mark as processed OK
						if($processRes[0]=='success'){$processOK=1;}else{return 'paymentError|'.$processRes[1];}
					}else{
						$processOK=1; //if no txnID, assume this is an offline sale, and simply mark it as processed
					}
				break;
				case 'pp': #if(!$row['txnID']){$processOK=1;} break; ### ALLOW PP FORCE PROCESS WITH OR WITHOUT txnID ### if no transaction ID is available for a standard paypal transaction, simply mark it as processed, otherwise flag the alert below
				case 'pc': $processOK=1; break; //paper check orders are simply marked as processed
			}
			//if processOK==0, no payment was processed above - most likely because the current item's pmtMethod was not matched to any process
			if(!$processOK){return 'paymentError|No payment method was found for this order.';}
			//if a 3rd paramenter was returned in the processOK array, it is a new pmtStatus value, which may be something other than SALE
			$newPmtStatus=$processOK[3]?$processOK[3]:'sale';
			//update the order database to show that this payment was completed
			$uRes=processDB('query',"UPDATE `".$ckTable."` SET `pmtStatus`='".$newPmtStatus."',`processDate`='".time()."' WHERE `id`='".$rID."' LIMIT 1");
			if(!$uRes){return 'paymentError|The payment was successfully processed, but the orders database could not be updated.';}
			//if the pre-update paymentStatus was not sale or auth, and this store has direct user/item association, update the user account as well
			if($row['pmtStatus']!='sale' && $row['pmtStatus']!='auth' && accessData('accountEstoreItemAssoc')){
				$processRes=updateTxnUserAcct($row['orderID']);
				if($processRes[0]!='success'){
					return 'paymentProcessed|<span class="bodyPlainGreen" style="font-weight:bold;">Payment Processed '.(!$row["txnID"]?' &bull; Offline':'').'</span>'.
					'<br /><span class="bodyPlainRed">HOWEVER - the user account could not be updated</span>';
				}
				//also generate an email receipt for this order - only done under IPN and only for Complete transactions ($tx variable comes with PDT)
				#if($processRes[0]=='success'){$processRes=generateTxnEmail('receipt','orderID',$ppArray['custom'],$processRes);}
			}
			//if we didnt get kicked out by this point, the charge was a success
			return 'paymentProcessed|<span class="bodyPlainGreen" style="font-weight:bold;">Payment Processed '.(!$row["txnID"]?' &bull; Offline':'').'</span>'.
			($newPmtStatus!='sale'?'<br /><span class="bodyPlainRed">HOWEVER - the gateway returned a payment status of '.$newPmtStatus.'</span>':'');
		break;
		
		case 'orderShipped':
			//first attempt to update the database to show that this order has shipped
			$uRes=processDB('query',"UPDATE `".$ckTable."` SET `shipDate`='".time()."'".($reqVars['shipTracking']?",`shipTracking`='".$reqVars['shipTracking']."'":"")." WHERE `id`='".$rID."' LIMIT 1");
			if(!$uRes){return 'shipError|Unable to update orders database. Please try again.';}
			//send a shipping notice email if requested - ignore email success or fail
			if($reqVars['shippedEmail']=='yes'){generateTxnEmail('shipped','id',$rID,array('success','',0),0,$ckTable);}
			//if we made it here, everything was updated successfully
			return 'shipComplete|'.date("n/j/y",time());
		break;
	}
}

if(strpos($_SERVER['PHP_SELF'],'_estore_txn_details_update.php')!==false){
	//automatically begin the update process with the provided values
	$retVal=$reqVars['rt'].'|3|'.updateOrder($reqVars['rt'],$reqVars['rID']);
	#error_log($retVal);
	print $retVal; return;
}elseif($rt&&$rID){
	$retVal=updateOrder($rt,$rID);
	$retVal=explode('|',$retVal);
	switch($retVal[0]){
		case 'paymentError':
		case 'shipError':
			$GLOBALS['txnProcessMsg']='<br /><span class="bodyBold" style="color:#FF0000;line-height:16px;">* '.ucwords(str_replace('Error',' Error',$retVal[0])).": ".$retVal[1].' *</span>';
		break;
		case 'paymentProcessed':
		case 'shipComplete':
			$GLOBALS['txnProcessMsg']='<br /><span class="bodyBold" style="color:#007e03;line-height:16px;">* '.($retVal[0]=='shipComplete'?'Order marked as shipped':'Payment processed successfully').' *</span>';
		break;
	}
}
?>






















