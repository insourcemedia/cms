<?php 
## PROCESS TRANSACTIONS VIA USAePay API - THIS CODE USED BY THE gatewayPmtProcess() FUNCTION ##

## integration instructions -> https://help.usaepay.info/developer/sdks/php/ ##

## PROVIDED PARAMETERS: $pmtPath, $pmtMethod, $pmtStatus, $orderID, $txnID, $custID, $acctID, $gwAction, $custAcctReq ##
## GENERATE ARRAY WITH 3 VALUES -> $processRes=array( success or error, message to display(if any) , gateway provided transaction ID or 0, new payment status if needed ); ##
## $gwAction variable will be supplied for action routing, with these possible values -> pmtVoid, pmtRefund, pmtProcess (default), updateRecurPmt, beginRecurPmt, createAct, updateActUSR, updateActCC, updateActEFT ##

require_once(dirname(__FILE__).'/usaepay.php'); //get the usaepay API functions

## SHARED VARIABLES ##
//split the card holder name on space
$ccName=$reqVars['ccName']?$reqVars['ccName']:($reqVars['billingName']?$reqVars['billingName']:$reqVars['firstName'].' '.$reqVars['lastName']);
$ccNameArray=explode(" ",$ccName,2);

$transCommand="";								//transaction command - set and processed below
$tran=new umTransaction; 						//setup transaction object
$tran->key=accessData('gatewayKey');      		// Your Source Key
$tran->pin=accessData('gatewayPIN');      		// Source Key Pin
$tran->usesandbox=accessData('gatewaySandbox'); // Sandbox true/false
$tran->testmode=accessData('gatewayLiveTest');  // Change this to 0 for the transaction to process
$tran->ip=$REMOTE_ADDR;  						// This allows fraud blocking on the customers ip address

## GATEWAY ACTION PROCESSING ##
#error_log('gwAction: '.$gwAction);
switch($gwAction){
	case 'pmtVoid': 
	case 'pmtRefund':
		$transCommand="creditvoid";
		$tran->refnum=$txnID; // Specify refnum of the transaction that you would like to void or refund.
		$tran->amount=$reqVars['refundTotal']; // refund amount in dollars
		#error_log('transCommand: '.$transCommand.', refnum: '.$txnID.', refund total: '.$reqVars['refundTotal']);
	break; 
	case 'pmtProcess': //process a single transaction
		if($txnID){ //update a previous transaction 
			if($pmtStatus=='sale'){
				$transCommand="cc:capture";    // Command to run; Possible values are: cc:sale, cc:authonly, cc:capture, cc:credit, cc:postauth, check:sale, check:credit, void, void:release, refund, creditvoid and cc:save. Default is cc:sale.
				$tran->refnum=$txnID;   // Specify refnum of the transaction that you would like to capture.
			}
		}else{ //process a new transaction 
			#$ccName=$reqVars['ccName']?$reqVars['ccName']:($reqVars['billingName']?$reqVars['billingName']:$reqVars['firstName'].' '.$reqVars['lastName']);
			#error_log('ccName: '.$ccName);
			$tran->card=$reqVars['ccNum'];     // card number, no dashes, no spaces
			$tran->exp=$reqVars['ccExpM'].$reqVars['ccExpY'];          // expiration date 4 digits no /
			$tran->amount=$reqVars['orderTotal'];           // charge amount in dollars
			$tran->invoice=''; //substr($orderID,0,10);          // invoice number.  must be unique - this can only be 10 digits
			$tran->orderid=$orderID;          // invoice number.  must be unique.
			$tran->cardholder=$ccName;   // name of card holder
			$tran->street=$reqVars['address'];   // street address
			$tran->zip=$reqVars['zip'];         // zip code
			$tran->custemail=$reqVars['email']?$reqVars['email']:($_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):''); //customer email
			$tran->cvv2=$reqVars['ccCVV'];          // cvv2 code
			//include transaction description 
			$desc="";
			if(($reqVars['pmtType']=='donation'||/*$reqVars['pmtType']=='payment'||*/$reqVars['pmtPath']=='page')&&@count($_SESSION['cart']['items'])==1){$desc.=$_SESSION['cart']['items']['item']['title'];}
			if($reqVars['comments']){$desc.=($desc?' / ':'')."Comments: ".$reqVars['comments'];}
			if(!$desc){$desc="Online ".($reqVars['pmtType']?ucfirst($reqVars['pmtType']):"Payment");}
			$tran->description=$desc;
		
			$tran->billfname=$ccNameArray[0];	
			$tran->billlname=$ccNameArray[1];
			//$tran->billcompany	
			$tran->billstreet=$reqVars['address'];
			//$tran->billstreet2	
			$tran->billcity=$reqVars['city'];
			$tran->billstate=$reqVars['state'];
			$tran->billzip=$reqVars['zip'];
			//$tran->billcountry=
			$tran->billphone=$reqVars['phone'];
			
			//extra inputs setup for southdale eye clinic
			if($reqVars['accountNumber']){$tran->custom1=$reqVars['accountNumber'];}
			if($reqVars['patientFirstName']){$tran->custom2=$reqVars['patientFirstName'].' '.$reqVars['patientLastName'];}
			
			//add detailed order info if requested - but not for donations or payment forms
			/*if(accessData('gatewayItemized') && $reqVars['pmtType']!='donation' && $reqVars['pmtPath']!='form'){
				//additional order cost detail
				$txnFields['tax']=$reqVars['salesTax'];
				$txnFields['freight']=$reqVars['shipTotal'];
				$txnFields['tax_exempt']=$reqVars['taxID']?1:0;
				#if(@$reqVars['promo_discount']){$transaction->setCustomFields(array('promo_code'=>$reqVars['promo_code'],'promo_discount'=>$reqVars['promo_discount']));}//custom fields are not stored on anet
				//shipping data
				$shipName=explode(" ",$reqVars['shipping']['name'],2);
				$txnFields['ship_to_first_name']=$shipName[0];
				$txnFields['ship_to_last_name']=$shipName[1];
				$txnFields['ship_to_address']=$reqVars['shipping']['address'];
				$txnFields['ship_to_city']=$reqVars['shipping']['city'];
				$txnFields['ship_to_state']=$reqVars['shipping']['state'];
				$txnFields['ship_to_zip']=$reqVars['shipping']['zip'];
				$txnFields['ship_to_country']=$reqVars['shipping']['country'];
				//itemized data
				if(is_array($reqVars['items'])){
					foreach($reqVars['items'] as $k => $v){
						$aItem=substr($v['itemNum'],0,30); if(!$aItem){$aItem='-';}
						$aTitle=substr(str_replace("\n"," ",str_replace("\r","",strip_tags($v['title']))),0,30); if(!$aTitle){$aTitle='Item';}
						$aDesc=substr(str_replace("\n"," ",str_replace("\r","",strip_tags($v['description']))),0,254); 
						#error_log($aItem." , ".$aTitle." , ".$aDesc." , ".$v['qty']." , ".(($v['onSale']&&$v['salePrice'])?$v['salePrice']:$v['price'])." , ".($reqVars['salesTax']?1:0));
						$transaction->addLineItem($aItem, $aTitle, $aDesc, $v['qty'], (($v['onSale']&&$v['salePrice'])?$v['salePrice']:$v['price']), ($reqVars['salesTax']?1:0));
					}
				}
			}*/
			
			//run either authonly or auth and capture process
			switch($pmtStatus){
				case 'auth': $transCommand="cc:authonly"; break;
				case 'sale': $transCommand="cc:sale"; break;
				default: $processRes=array('error','no payment processing action found',0); break;
			}
		}
	break;
	case 'beginRecurPmt':
	break;
	case 'updateRecurPmt': //update a single recurring payment
	break;
	case 'createAct': 
	break;
	case 'updateActUSR': //update data on all recurring payments
	case 'updateActCC': 
	case 'updateActEFT': 
		if(!$_SESSION['usract']['id']){$processRes=array('error','No user account information available',0); break;}
	break;
}

//check response if response is an object
if($transCommand){
	$tran->command=$transCommand;
	if($tran->Process()){
		$processRes=array('success','',$tran->refnum); #$tran->authcode #error_log('transaction approved');
	}else{ 
		$processRes=array('error',(/*'Error '.$tran->result.': '.*/$tran->error.($tran->curlerror?' '.$tran->curlerror.'.':'')),0);
	}
}

//a processRes array should have been generated above and will be used by the enclosing script


?>