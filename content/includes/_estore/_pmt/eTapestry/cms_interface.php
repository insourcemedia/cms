<?php 
## CODE TO PROCESS TRANSACTION VIA ETAPESTRY API - WILL BE ACCESSED IN THE gatewayPmtProcess() FUNCTION ##
## PROVIDED PARAMETERS: gatewayPmtProcess($pmtPath,$pmtMethod,$pmtStatus,$orderID=0,$txnID=0) ##
## GENERATE ARRAY WITH 3 VALUES -> $processRes=array( success or error, message to display(if any) , gateway provided transaction ID or 0 ); ##
## $gwAction variable will be supplied for action routing, with these possible values -> pmtProcess (default), createAct, getActUSR, updateActUSR, updateActCC, updateActEFT, updateRecurPmt, beginRecurPmt, getActTxns ##
/* 10-18-24 - TECH SUPPORT NOTE FOR TOKENS:
You still need to pass a Valuable object along with a CreditCard or ElectronicFundsTransfer object.  For one time credit card donations, the CreditCard number value should be the string “paymentToken:xxx” where xxx is the token obtained from Blackbaud Checkout.  For one time bank account donations, the ElectronicFundsTransfer accountNumber value should be the string “paymentToken:xxx” where xxx is the token obtained from Blackbaud Checkout.  Adding the text “paymentToken:” helps differentiate and properly validate Blackbaud Checkout related donations compared to non Blackbaud Checkout donations (which will no longer be supported soon).  The same concept (but different text) is true for recurring donations as outlined in the second bullet point.  Does this help?
*/
//https://app.etapestry.com/hosted/files/api3/bbCheckout.html
//https://app.etapestry.com/hosted/files/api3/home.html

require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/eTapestry/utils.php");
require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/eTapestry/nusoap.php");

//SHARED VARIABLE SETUP
global $reqVars; //this may be reduntant
#accessData('setupPrefs','master'); //setup session store pref data - also may be redundant
$processRes=array(); //reset resVals and processRes arrays
$newGatewayAcct=0; //local variable to track creation of a new gateway account
if($reqVars['email']){$reqVars['email']=strtolower(trim($reqVars['email']));} //if reqVars email has been provided, is trimmed and all lowercase
$freqCodes=array("Weekly"=>52,"Bi-Weekly"=>26,"Monthly"=>12,"Quarterly"=>4,"Yearly"=>1);//set array for frequency codes
/*1 = Annually
2 = Semi-Annually
4 = Quarterly
6 = Bi-Monthly
12 = Monthly
24 = Semi-Monthly
26 = Bi-Weekly
52 = Weekly*/
$pmtMethods=array('eft'=>4,'eft_token'=>4,'cc'=>3,'cc_token'=>3,'check'=>2,'cash'=>1);
/*1 = Cash
2 = Check
3 = Credit Card
4 = EFT
5 = In Kind
6 = Real Estate
7 = Stock
8 = Bond
9 = Insurance*/

$processRes=startEtapestrySession(); // login to eTapestry
if($processRes[0]=='success'){ //if login was successful, attempt to connect to the current user's account - or create a new account if needed
	$nsc=$processRes[1]; //extract the eTap session object
	$uActRef=$_SESSION['usract']?$_SESSION['usract']['gatewayUID']:''; //move the current gatewayUID to a local variable if usract  & gatewayUID are available
	
	### if this is an initial account login, or there is no live user account session with a verified gatewayUID, attempt to locate or create an account ###
	### NOTE THAT WHATEVER USER ACCOUNT INFO WE RETURN FROM HERE WILL OVERWRITE ALL OLD GATEWAY ACCOUNT DATA, SO BE SURE TO RETURN THE SAME ACCOUNT OBJECT THAT WAS RETRIEVED ###
	if($gwAction=='getActUSR' || !$uActRef){ #error_log('looking for acct'); //if we do have a uActRef, but are on the initial login call, attempt to retrieve the gateway account data and thus validate this uActRef
		//NOTE that new account calls will always route through here because they do not yet have a uActRef value
		//if a gateway user ID is available for this user, attempt to retrieve this user's eTap account
		if($uActRef){
			$acctObj = $nsc->call("getAccount", array($uActRef)); //based on database ref
			#error_log("faultcode: ".$nsc->faultcode);
			//if the user account ref is not found, clear local reference variables and search below - if an account is found, these local values will be updated below
			if($nsc->faultcode==8){$uActRef=0;$_SESSION['usract']['gatewayUID']=0;unset($acctObj);} #echo 'a gatewayUID was found, but no matching account was found, continue to account match search<br>';
			else{$processRes=checkStatus($nsc,1);} //Did a soap fault occur?
			#if($acctObj){error_log('account found via gateway id');}
		}
		//if no account has been found, search for the account based on local account name and email values 
		//NOTE that we check eTap first even if in a createAct call, in case an account already exists on eTapestry for this user, but is not linked
		if($processRes[0]=='success' && !$acctObj){	
			//Initialize parameters for account search
			$das = array();
			$das["name"] = $_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName']:$reqVars['firstName']." ".$reqVars['lastName'];
			#$das["address"] = "";
			$das["email"] = $_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):$reqVars['email'];
			//$das["accountRoleTypes"] = 1; //personal account types
			$das["allowEmailOnlyMatch"] = true;
			//Invoke getDuplicateAccount method
			$acctObj = $nsc->call("getDuplicateAccount", array($das));
			$processRes=checkStatus($nsc,1);//Did a soap fault occur?
			#if($acctObj){error_log('account found via search');}
		}
		//if no account has been found, assume it does not exist and create it here
		if($processRes[0]=='success' && !$acctObj){	
			//Define Account Object - use usract values if available
			$acctObj = array();
			$acctObj["personaType"] = "Personal";
			$acctObj["nameFormat"] = 1; #https://www.blackbaudhq.com/files/etapestry/api3/objects/Account.html
			$acctObj["name"] = $_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName']:$reqVars['firstName']." ".$reqVars['lastName'];
			$acctObj["firstName"] = $_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']:$reqVars['firstName'];
			$acctObj["lastName"] = $_SESSION['usract']['lastName']?$_SESSION['usract']['lastName']:$reqVars['lastName'];
			$acctObj["sortName"] = $_SESSION['usract']['lastName']?$_SESSION['usract']['lastName'].", ".$_SESSION['usract']['firstName']:$reqVars['lastName'].', '.$reqVars['firstName'];
			$acctObj["shortSalutation"] = $_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']:$reqVars['firstName'];
			$acctObj["longSalutation"] = $_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName']:$reqVars['name'];
			$acctObj["address"] = $_SESSION['usract']['address']?$_SESSION['usract']['address']:$reqVars['address'];
			$acctObj["city"] = $_SESSION['usract']['city']?$_SESSION['usract']['city']:$reqVars['city'];
			$acctObj["state"] = $_SESSION['usract']['state']?$_SESSION['usract']['state']:$reqVars['state'];
			$acctObj["country"] = $_SESSION['usract']['country']?$_SESSION['usract']['country']:($reqVars['country']?$reqVars['country']:customVarSetup('defCountry')); //v3 REQUIRES a country value
			//Make sure country is 2 digit value - if not US, then lookup the 2 digit country code
			if($acctObj["country"] && strlen($acctObj["country"])>2){
				$cCodes=selectLists('','countryCodes','','retarray',0); 
				$acctObj["country"]=array_search($acctObj["country"],$cCodes);
			} #error_log('TLI country: '.$acctObj["country"]);
			$acctObj["postalCode"] = $_SESSION['usract']['zip']?$_SESSION['usract']['zip']:$reqVars['zip'];
			$acctObj["email"] = $_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):$reqVars['email'];
			//$acctObj["webAddress"] = "";
			// Define Phone
			$phone = array();
			$phone["type"] = "Voice";
			$phone["number"] = $_SESSION['usract']['phone']?$_SESSION['usract']['phone']:$reqVars['phone'];
			//Add Phone to Account
			$acctObj["phones"] = array($phone);
			// Define DefinedValue
			#$dv = array();
			#$dv["fieldName"] = "Company";
			#$dv["value"] = "Indiana Pacers";
			// Add persona based DefinedValue to Account (optional)
			#$account["personaDefinedValues"] = array($dv);
			$acctObj["note"] .= "Created via TLI website: ".date("n/j/y",time())/*date("n/j/y - g:ia",time())*/;
			// Invoke addAccount method
			$acctObj['ref'] = $nsc->call("addAccount", array($acctObj, false));
			$processRes=checkStatus($nsc,1); //Did a soap fault occur?
			if($processRes[0]=='success'){$newGatewayAcct=1;} //if all is well to here, indicate that a new gateway account has just been created
		}
		//if an account object has been returned or created, capture the account ref for use in subsequent actions
		if($processRes[0]=='success' && $acctObj && @$acctObj['ref']){
			$uActRef=$acctObj['ref'];
			//if the returned database ref does not match what we currently have in the session, update the user account
			if($_SESSION['usract']['id'] && $_SESSION['usract']['gatewayUID']!=$uActRef){ #echo "gateway ref mismatch - update local database<br>";
				$_SESSION['usract']['gatewayUID']=$uActRef;
				$uRes=processDB('query',"UPDATE `_usracts` SET `gatewayUID`='".$uActRef."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
				#if(!$uRes){echo "could not update local user account with gateway user ID<br><br>";}
				#error_log('local gateway ID mismatch with remote ID - saving current gateway ID to the current user account');
			}
		}
	}
	
	### at this point, if there is no uActRef, then no account was found, and we were unable to create a new account ###
	if($processRes[0]=='success' && !$uActRef){$processRes=array('error','Unable to find or create user account',0);}
	
	### update the local account info with gateway data on initial login ###
	// if a new gateway account had to be created on login, this will be skipped - conversely, if a new account was requested, but already existed, use it to update the local variables
	if($processRes[0]=='success' && ($gwAction=='getActUSR' || ($gwAction=='createAct' && !$newGatewayAcct)) && $acctObj){
		#error_log('updating live user account with retrieved account information');
		//create first and last name information - guessing with spaces if needed
		if($acctObj['name'] && (!$acctObj['firstName'] || !$acctObj['lastName'])){
			$nm=explode(" ",$acctObj['name'],2);
			$acctObj['firstName']=$nm[0];
			$acctObj['lastName']=$nm[1];
		}
		#ob_start();print_r($acctObj);$tmp=ob_get_clean();error_log($tmp);
		//read in gateway contact values
		$ckVals=array('name','firstName','lastName','address','city','state','country','zip|postalCode');
		foreach($ckVals as $k){
			$k=explode('|',$k); $_SESSION['usract'][$k[0]]=$acctObj[$k[count($k)-1]];
		}
		//check for a phone object	
		if(@$acctObj['phones'][0]['number']){$_SESSION['usract']['phone']=$acctObj['phones'][0]['number'];}
	}
	
	### get all transactions associated with the current account - MUST GENERATE THE $orderCt AND $orders VARIABLES ###
	//NOTE that we retrieve account transactions when directly requested, on account login, or when a new gateway account is requested but already existed
	if($processRes[0]=='success' && ($gwAction=='getActTxns' || $gwAction=='getActUSR' || ($gwAction=='createAct' && !$newGatewayAcct))){
		#other possible journal entry filters -> $start, $count, $startDate, $endDate
		$orders=array(); 
		$orderCt=0; //total orders (transactions)
		$txnInc=0; //position of current incrementing transaction record
		$txnPage=1; //current transaction records page
		$txnPageCt=1; //total pages of transactions available - may be updated below
		while($txnPage<=$txnPageCt){ #error_log('txnPage: '.$txnPage.', txnPageCt: '.$txnPageCt);
			$txnsReq = array();
			if($txnPage==1){ //the arguments array is only used on the first API call - the 'next' call uses the initial values automatically - https://www.blackbaudhq.com/files/etapestry/api/methods/getNextJournalEntries.html
				$txnsReq["accountRef"] = $uActRef;
				$txnsReq["types"]=array(5,6,7,8,9); //types 5=Gift, 6=pledge, 7=payment, 8=Recurring Gift Schedule, 9=Recurring Gift
				$txnsReq["start"] = 0;
				$txnsReq["count"] = 100; //max value of 100 - if more than 100 records exist, the while loop will run additional calls
			}		
			$fCall="get".($txnPage>1?'Next':'')."JournalEntries";
			$fArgs=$txnPage>1?array():array($txnsReq);
			$txnsObj = $nsc->call($fCall, $fArgs);
			#ob_start();print_r($txnsObj);$tmp=ob_get_clean();error_log($tmp);
			$processRes=checkStatus($nsc,1); //Did a soap fault occur?
			if($processRes[0]!='success' || !$txnsObj){break;} //exit the while loop if there was an error or no object was returned
			if($txnPage==1){ //save total number of transactions and record pages during the first loop through
				$orderCt=$txnsObj['total'];
				$txnPageCt=$txnsObj['pages'];
			} 
			$txnPage++; //increment the txnPage value for a potental additional loop through
			#variables for $orders array -> `id`,`orderID`,`submitDate`,`pmtStatus`,`pmtFrequency`,`pmtFreqEnd`,`items`,`pmtTotal`
			foreach($txnsObj['data'] as $txnData){ $txnInc++; #errorLogArray($txnData); #error_log('txnInc: '.$txnInc.', type: '.$txnData['type']);
				//setup special order array values  paymentValuable
				$freqVal=$txnData['type']!=8?'':array_search($txnData['schedule']['frequency'],$freqCodes); if(!$freqVal){$freqVal='';}
				$freqEnd=$txnData['type']!=8?'':($txnData['schedule']['stopDate']?strtotime($txnData['schedule']['stopDate']):'');
				#$pmtValRef=($txnData['type']==8?'scheduledValuable':($txnData['type']==6?'paymentValuable':'valuable'));
				#$pmtValRef='valuable';
				$pmtValRef=$txnData['type']==8?'scheduledValuable':'valuable';
				$pmtType=$txnData[$pmtValRef]['type'];
				$pmtMethod=array_search($pmtType,$pmtMethods); //NOTE that this will be empty for manually processed recurring gifts or gift schedules as well as unsupported transaction types
				#error_log('pmtValRef='.$pmtValRef.', pmtType='.$pmtType.', pmtMethod='.$pmtMethod);
				if($txnData['note']){$txnData['note']=explode(";",$txnData['note']);$txnData['note']=$txnData['note'][0];}
				$items=array('item'=>array('title'=>$txnData['note']?$txnData['note']:$txnData['fund'],'itemType'=>'donation')); 
				$oID="";
				#ob_start(); var_dump($txnData['definedValues']); $tmp=ob_get_clean(); error_log('defined values: '.$tmp);
				if(is_array($txnData['definedValues'])){
					foreach($txnData['definedValues'] as $dvs){
						if($dvs['fieldName']=='Order ID'){$oID=$dvs['value'];}
						if($dvs['fieldName']=='Pastor ID'){$items['item']['psID']=$dvs['value'];}
					}
				}
				//setup order array //10-7-20 - add note that this is a recurring payment SCHEDULE, not an actual payment - controls display in account.php
				$order=array('id'=>$txnInc,'orderID'=>$oID,'txnID'=>$txnData['ref'],'psID'=>$psID,'submitDate'=>strtotime($txnData['date'/*'createdDate'*/]),'pmtStatus'=>'sale',
				'pmtType'=>'donation','pmtMethod'=>$pmtMethod,'pmtFrequency'=>$freqVal,'pmtFreqEnd'=>$freqEnd,'items'=>serialize($items),'pmtTotal'=>$txnData['amount'],'pmtSchedule'=>($txnData['type']==8?1:0)); #errorLogArray($order);
				//add the new order data to the orders array
				$orders['_'.$txnInc]=$order;
			}
		} //end while loop
		#$orders=array_reverse($orders); //switch the order so newer transactions appear first
		$_SESSION['usract']['gatewayOrderData']=$orders; //save these orders in the useract session for display and manipulation
	}
	
	### update the remote user contact data ###
	if($processRes[0]=='success' && ($gwAction=='updateActUSR' || $gwAction=='pmtProcess' || $gwAction=='beginRecurPmt')){
		#error_log('updating gateway user account with user updated account information');
		//first retrieve the current user account gateway object
		$acctObj = $nsc->call("getAccount", array($uActRef)); //based on database ref
		$processRes=checkStatus($nsc,1); //Did a soap fault occur?
		//if we're in a checkout process, ONLY update the remote address information, and ONLY if no address data exists
		if($processRes[0]=='success' && $acctObj && ($gwAction=='updateActUSR' || !$acctObj['address'])){
			//update the retrieved account object with udpated values
			$reqPfx=$gwAction=='updateActUSR'?'profile_':'';
			#$acctObj['ref'] = $uActRef;
			#$acctObj["personaType"] = "Personal";
			if($gwAction=='updateActUSR'){ //ONLY update this profile data when actually updating the account - ONLY update address/phone info if here during checkout
				$acctObj["email"] = $reqVars[$reqPfx.'eAdd'];
				$acctObj["name"] = $reqVars[$reqPfx.'firstName']." ".$reqVars[$reqPfx.'lastName'];
				$acctObj["firstName"] = $reqVars[$reqPfx.'firstName'];
				$acctObj["lastName"] = $reqVars[$reqPfx.'lastName'];
				$acctObj["sortName"] = $reqVars[$reqPfx.'firstName'].", ".$reqVars[$reqPfx.'lastName'];
				$acctObj["shortSalutation"] = $reqVars[$reqPfx.'firstName'];
				$acctObj["longSalutation"] = $reqVars[$reqPfx.'firstName']." ".$reqVars[$reqPfx.'lastName'];
			}
			$acctObj["address"] = $reqVars[$reqPfx.'address'];
			$acctObj["city"] = $reqVars[$reqPfx.'city'];
			$acctObj["state"] = $reqVars[$reqPfx.'state'];
			$acctObj["postalCode"] = $reqVars[$reqPfx.'zip'];
			$acctObj["country"] = $reqVars[$reqPfx.'country'];
			//Make sure country is 2 digit value - if not US, then lookup the 2 digit country code
			if($acctObj["country"] && strlen($acctObj["country"])>2){
				$cCodes=selectLists('','countryCodes','','retarray',0); 
				$acctObj["country"]=array_search($acctObj["country"],$cCodes);
			}
			//$acctObj["webAddress"] = "";
			// attempt to update or add the voice phone number
			$phoneFound=0; if(!$acctObj['phones']){$acctObj['phones']=array();}
			for($i=0;$i<count($acctObj['phones']);$i++){
				if($acctObj['phones'][$i]['type']=='Voice'){$acctObj['phones'][$i]['number']=$reqVars[$reqPfx.'phone']; $phoneFound=1; break;}
			}
			if($phoneFound==0){$acctObj['phones'][] = array("type"=>"Voice","number"=>$reqVars[$reqPfx.'phone']);/*error_log('add voice');*/}
			$acctObj["note"] .= " * Profile update submitted: ".date("n/j/y",time())/*date("n/j/y - g:ia",time())*/;
			#ob_start(); var_dump($acctObj); $tmp=ob_get_clean(); error_log('acct: '.$tmp);
			// Invoke updateAccount method
			$uActRef = $nsc->call("updateAccount", array($acctObj, false));
			$processRes=checkStatus($nsc,1); //Did a soap fault occur?
			#if($uActRef){error_log('account updated');} #error_log('processRes alert='.$processRes[1]);
		}
	}
	
	### process current transaction ###
	if($processRes[0]=='success' && ($gwAction=='pmtProcess' || $gwAction=='beginRecurPmt')){
		// Define Valuable & pmt Type
		$valuable = array();
		$valuable["type"] = $pmtMethods[accessData('gatewayLiveTest')?'cash':$reqVars['pmtMethod']]; //retreive the eTap payment method code from array defined above
		if(accessData('gatewayLiveTest')){
			$valuable["cash"]=array("note"=>"Gateway live test, intended payment method for live transactions = ".$reqVars['pmtMethod']);
		}elseif($reqVars['pmtMethod']=='cc_token'){
         if($gwAction=='beginRecurPmt'){
            $valuable["creditCard"] = array('number'=>'recurringToken:'.$reqVars['bbpsRecurringToken']);
         }else{
            $valuable["creditCard"] = array('number'=>'paymentToken:'.$reqVars['bbpsPaymentToken']);
         }
		}elseif($reqVars['pmtMethod']=='eft_token'){
         if($gwAction=='beginRecurPmt'){
            $valuable["electronicFundsTransfer"] = array('accountNumber'=>'recurringToken:'.$reqVars['bbpsRecurringToken']);
         }else{
            $valuable["electronicFundsTransfer"] = array('accountNumber'=>'paymentToken:'.$reqVars['bbpsPaymentToken']);
         }
		}elseif($reqVars['pmtMethod']=='cc'){
			$cc = array();
			$cc["cardType"] = $reqVars['ccType'];
			$cc["nameOnCard"] = $reqVars['ccName'];
			$cc["number"] = $reqVars['ccNum'];
			$cc["expirationMonth"] = $reqVars['ccExpM'];
			$cc["expirationYear"] = $reqVars['ccExpY'];
			$cc['cvv2'] = $reqVars['ccCVV'];
			$valuable["creditCard"] = $cc;
		}elseif($reqVars['pmtMethod']=='eft'){
			$eft = array();
			$eft['routingNumber']=$reqVars['eftRouting'];
			$eft['accountNumber']=$reqVars['eftAccount'];
			$valuable["electronicFundsTransfer"] = $eft;
		}
		// Define Transaction
		$trans = array();
		$trans["accountRef"] = $uActRef; 
		$trans["fund"] = $_SESSION['masterPrefs']['eTapFund']?$_SESSION['masterPrefs']['eTapFund']:'Individual Contribution';
		$trans["amount"] = $reqVars['orderTotal'];	
		$trans[($gwAction=='beginRecurPmt'&&!accessData('gatewayLiveTest')?"scheduledValuable":"valuable")] = $valuable;
		$trans["definedValues"]=array();
		//include paymentID if available - for correlating this payment against local transaction database
		if(@$orderID){$trans["definedValues"][]=array("fieldName"=>"Order ID","value"=>$orderID);}
		if(@$_SESSION['cart']['items']['item']['psID']){$trans["definedValues"][]=array("fieldName"=>"Pastor ID","value"=>$_SESSION['cart']['items']['item']['psID']);}
		//include transaction description if needed
		if(@$reqVars['comments'] || $reqVars['pmtType']=='donation'){
			$cartTitle=$_SESSION['cart']['items']['item']['title'];
			$trans["note"] = $cartTitle.($cartTitle && $reqVars['comments']?"; Comments: ":"").($reqVars['comments']?$reqVars['comments']:"");
		}
		// Define single or recurring transaction variables
		if($gwAction=='beginRecurPmt'){ //also create a payment schedule for a new recurring transaction
			$pmtSchedule=array();
			$pmtSchedule['frequency'] = $freqCodes[$reqVars['pmtFrequency']]; //retreive the eTap frequency code from array defined above
			$pmtSchedule['processType']=accessData('gatewayLiveTest')?0:1; //set to auto process, 0=manual
			$pmtSchedule['installmentAmount'] = $reqVars['orderTotal'];
			#$pmtSchedule['note']="Recurring gift schedule submitted: ".date("n/j/y - g:ia",time());
			//make SURE the start date is in the future
			$sMonth=intval(date("n",time())); $sYear=intval(date("Y",time())); 
			$startDate=formatDateAsDateTimeString($sMonth."/".intval($reqVars['pmtWithdrawal']?$reqVars['pmtWithdrawal']:10)."/".$sYear);
			#$startDate=$sYear.'-'.str_pad($sMonth, 2, '0', STR_PAD_LEFT)."-".str_pad(intval($reqVars['pmtWithdrawal']?$reqVars['pmtWithdrawal']:10), 2, '0', STR_PAD_LEFT)." 00:00:01";
			//the startdate is already past, so move to the next month
			if(strtotime($startDate)<time()){ 
				if($sMonth==12){$sMonth=1;$sYear++;}else{$sMonth++;} 
				$startDate=formatDateAsDateTimeString($sMonth."/".intval($reqVars['pmtWithdrawal']?$reqVars['pmtWithdrawal']:10)."/".$sYear);
				#$startDate=$sYear.'-'.str_pad($sMonth, 2, '0', STR_PAD_LEFT)."-".str_pad(intval($reqVars['pmtWithdrawal']?$reqVars['pmtWithdrawal']:10), 2, '0', STR_PAD_LEFT)." 00:00:01";
			}
			$pmtSchedule['firstInstallmentDate']= $startDate; #'0000-00-00 00:00:00'; #Y-m-d H:i:s #sprintf('%08d', 1234567);
			#$pmtSchedule['stopDate']='0000-00-00 00:00:00'; #Y-m-d H:i:s
			$trans["schedule"] = $pmtSchedule;
		}
		// Invoke addAndProcessGift or addRecurringGiftSchedule method
		$pCall=($gwAction=='beginRecurPmt'?'addRecurringGiftSchedule':(accessData('gatewayLiveTest')?'addGift':'addAndProcessGift'));
      #error_log('gwAction: '.$gwAction.', pCall: '.$pCall.', new transaction:'); errorLogArray($trans);
		#$processRes=array('error','Unable to process recurring gift at this time.  Please try again later.'); //TESTING ONLY
      $gatewayTxnID = $nsc->call($pCall, array($trans, false));
		$processRes=checkStatus($nsc,1); //Did a soap fault occur?

		#if($uActRef){error_log('account updated');} #error_log('processRes alert='.$processRes[1]);
		if($processRes[0]=='success'){
			$processRes=array('success','Payment processed successfully',$gatewayTxnID);
			//ON SUCCESSFUL TRANSACTION, ALSO UPDATE THE LOCAL gatewayOrderData ARRAY IN THE USRACT SESSION WITH THIS NEW TRANSACTION DATA - DO THIS WITHOUT RELOADING ALL TXNS FROM THE GATEWAY - USE RETURNED VALUES FROM THIS PROCESS
			//we dont reload gateway txn data every time we show the txn account page because recurring txn mods are not live - so reloading would make the user wonder if the mods were lost since they are not done real time
			if($_SESSION['usract']['id']){
				$_SESSION['usract']['gatewayOrderData']=array_reverse($_SESSION['usract']['gatewayOrderData']); //switch the order so newer transactions appear LAST
				$items=serialize($_SESSION['cart']['items']); #$items=serialize(array('item'=>array('title'=>$txnData['note']?$txnData['note']:$txnData['fund'],'itemType'=>'donation')));
				$oCt=count($_SESSION['usract']['gatewayOrderData'])+1;
				$_SESSION['usract']['gatewayOrderData']['_'.$oCt]=array('id'=>$oCt,'orderID'=>$orderID,'txnID'=>$gatewayTxnID,'submitDate'=>time(),'pmtStatus'=>$reqVars['pmtStatus'],
				'pmtType'=>$reqVars['pmtType'],'pmtMethod'=>$reqVars['pmtMethod'],'pmtFrequency'=>$reqVars['pmtFrequency'],'pmtFreqEnd'=>'','items'=>$items,'pmtTotal'=>$reqVars['orderTotal']); 
				$_SESSION['usract']['gatewayOrderData']=array_reverse($_SESSION['usract']['gatewayOrderData']); //switch the order so newer transactions appear FIRST
			}
		}
	}
	
	## for payment update requests, simply add a note to the user account - live payment updates are not available on eTapestry ##
	if($processRes[0]=='success' && ($gwAction=='updateActCC' || $gwAction=='updateActEFT' || $gwAction=='updateRecurPmt')){
		$acctObj = $nsc->call("getAccount", array($uActRef)); //based on database ref
		$processRes=checkStatus($nsc,1); //Did a soap fault occur?
		if($processRes[0]=='success' && $acctObj){
			if($gwAction=='updateActCC'){$acctObj["note"] .= " * Credit Card update submitted: ".date("n/j/y",time())/*date("n/j/y - g:ia",time())*/;}
			if($gwAction=='updateActEFT'){$acctObj["note"] .= " * Checking/Savings update submitted: ".date("n/j/y",time())/*date("n/j/y - g:ia",time())*/;}
			if($gwAction=='updateRecurPmt'){$acctObj["note"] .= " * Recurring payment update submitted: ".date("n/j/y",time())/*date("n/j/y - g:ia",time())*/;}
			// Invoke updateAccount method
			$uActRef = $nsc->call("updateAccount", array($acctObj, false));
			$processRes=checkStatus($nsc,1); //Did a soap fault occur?
		} 
	}
	
	stopEtapestrySession($nsc); // logout of eTapestry
}











?>