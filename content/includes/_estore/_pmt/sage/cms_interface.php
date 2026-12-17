<?php 
#SAGE BankCard Integration - NOT USING THE NEWER RESTful OR SOAP services offered by SAGE, which require a verified developer account and site integration verification

##################################################################################################
## UPDATE THIS SCRIPT FOR USE WITH ESTORE - CURRENTLY SETUP ONLY FOR USE WITH CSC DONATION FORM ##
##################################################################################################
## all fraud and error checking except CC validation is currently performed in the give.php script

//include standard and credit card validation scripts
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require_once($_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/cc_validate.php');

//function to process transaction
function runSageTxn($txnID=0){
	global $reqVars; $pmtRes=array(); 
	
	if(!$txnID){$txnID=$reqVars["fSub"]?$reqVars["fSub"]:time();}
	
	//make the query
	$sagePostURL = accessData('gatewaySubmitURL'); //set the URL that will be posted to.
	$data = "m_id=" . accessData('gatewayMerchID'); //eftsecure merchant id.
	$data .= "&m_key=" . accessData('gatewayKey'); //eftsecure merchant key;
	
	$billing="";
	
	$cardholder_name = trim($reqVars['ccName']);
	$billing .= "&C_name=" . urlencode($cardholder_name);
	
	$billing_address = trim($reqVars['Address']);
	$billing .= "&C_address=" . urlencode($billing_address);
	
	$billing_city = trim($reqVars['City']);
	$billing .= "&C_city=" . urlencode($billing_city);
	
	$billing_state = trim($reqVars['State']);
	if(!$billing_state||strtolower($billing_state)=='international'){$billing_state="XX";} 
	$billing .= "&C_state=" . urlencode($billing_state);
	
	$billing_zip = trim(str_replace('-','',$reqVars['Zip']));
   if($reqVars['Country']=='US'){$billing_zip=substr($billing_zip,0,5);} //force a 5 digit only US zip code (no +4 data)
	#if(!$billing_zip){$billing_zip="NoZip";}
	$billing .= "&C_zip=" . urlencode($billing_zip);
	
	$billing_country = trim($reqVars['Country']);
	if(!$billing_country){$billing_country="US";}
	$billing .= "&C_country=" . urlencode($billing_country);
	
	$email_addr = strtolower(trim($reqVars['eAdd']));
	$billing .= "&C_email=" . urlencode($email_addr);
	
	$data.=$billing;
	
	$cardnumber = trim($reqVars['ccNum']);
	$data .= "&C_cardnumber=" . urlencode($cardnumber);
	
	$exp_Date = trim($reqVars['ccExpM']).trim($reqVars['ccExpY']);
	$data .= "&C_exp=" . urlencode($exp_Date);
	
	if($reqVars['ccCVV']){
		$cardCVV = trim($reqVars['ccCVV']);
		$data .= "&C_cvv=" . urlencode($cardCVV);
	}
	
	$amount = trim($reqVars['Amount']);
	$data .= "&T_amt=" . urlencode($amount);
	
	$data .= "&T_code=02"; // transaction type indicator
	
	$memo=""; // set an empty variable to hold memo data that may be added below
	
	if($reqVars['autoMemo']){$memo.=$reqVars['autoMemo'];} //if some admin controlled automatic memo info should be sent, add it here
	
	//setup recurring
	if(intval($reqVars['Recurring'])==1){
		$data .= "&T_recurring=1";
		$data .= "&T_recurring_type=".(@$reqVars['RecurringType']?$reqVars['RecurringType']:1);
		if($reqVars['RecurringTimesToProcess']){$data .= "&T_recurring_times_to_process=".$reqVars['RecurringTimesToProcess'];}
		$memo .= " * This is a recurring transaction".($reqVars['RecurringTimesToProcess']?" with ".$reqVars['RecurringTimesToProcess']." monthly payments":"").".";
	}
	
	if(intval($reqVars['ReceiptEmail'])==1){
		$memo .= " * The user checked the Receipt via Email Only box.";
	}
	
	if($reqVars['Memo']!=""){
		$memo .= " * Memo: ".$reqVars['Memo'];
	}
	
	//add the memo data to the transaction if needed
	if($memo!=""){$data .= "&T_memo=".urlencode($memo);}
			
	//if any information is missing, return null
	if(trim($cardholder_name) == '' || trim($billing_address) == '' || trim($billing_city) == '' || /*trim($billing_state) == '' || trim($billing_zip) == '' ||*/ trim($email_addr) == ''){ 
		$pmtRes=array('incompleteData');
	}else{
		//validate the credit card data
		$errornumber = 0; $errortext = "";
		if(!checkCreditCard(trim($cardnumber), $reqVars['ccType'], $errornumber, $errortext)){
			//if error (returned false), return code for bad credit card data
			$pmtRes=array('badCardData');
		}else{
			#$pmtRes=array('approved');
			//no error has occured, so now we will make the transaction. The first method is the preferred internal method using the built in CURL functions.
			//print $data;
			#error_log('Sage call: '.$sagePostURL);
			$ch = curl_init(); //initialize the CURL library.
			curl_setopt($ch, CURLOPT_URL, $sagePostURL); // set the URL to post to.
			curl_setopt($ch, CURLOPT_POST, 1); // tell it to POST not GET (you can GET but POST is preferred)
			curl_setopt($ch, CURLOPT_POSTFIELDS, $data); // set the data to be posted.
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1); // this tells the library to return the data to you instead of writing it to a file

			## 11-12-20 - new local ca-bundle.crt on LW server allowed this to WORK without having to skip VERIFYPEER and VERIFYHOST steps ##
			## local ca-bundle.crt needed to be updated: https://manuals.gfi.com/en/kerio/connect/content/server-configuration/ssl-certificates/adding-trusted-root-certificates-to-the-server-1605.html
			## see ca-bundle-server-update-CHAT.txt in SSL-TLS server setup notes section
			#curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE); //https://curl.se/libcurl/c/CURLOPT_SSL_VERIFYPEER.html
			#curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, TRUE);

			$res = curl_exec($ch); // make the post.
			curl_close($ch); // shut down the curl library.
			#echo $res . "<br />\n"; // this is the response.
			#error_log('Sage response: '.$res);
			#error_log('Sage Error Code: '.trim(substr($res,2,6)));
			#error_log('Sage Error Message: '.trim(substr($res,8,32)));
			//check the submission results
			switch($res[1]){
				case 'A': $pmtRes=array('approved'); break;
				case 'X': $pmtRes=array('gatewayError','Error Message: '.trim(substr($res,8,32)),'Error Code: '.trim(substr($res,2,6))); break; 
				case 'E':
				default: $pmtRes=array('processError','Error Message: '.trim(substr($res,8,32)),'Error Code: '.trim(substr($res,2,6))); break;
			}
		}
	}
	
	//return the result
	return $pmtRes;
}
?>
