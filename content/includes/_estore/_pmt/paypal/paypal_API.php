<?php 
	################################################################################################
	###  PayPal API reference: https://developer.paypal.com/webapps/developer/docs/classic/api/  ###
	################################################################################################

	require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/_setup.php');
	
 	#error_log('in paypal_API.php, args[PayPalAltAcct]='.$args['PayPalAltAcct']);
	if(!$args){$args=array();} //the $args array should be set already if we're in the gatewayPmtProcess function
	$ppAltAcct=$args['PayPalAltAcct']?$args['PayPalAltAcct']:'';
 	
	//provide for possible alternate PayPal account use - setup for Masgutova 
	$GLOBALS['ppAPI_Version']="106"; #https://developer.paypal.com/webapps/developer/docs/classic/release-notes/
	$GLOBALS['ppAPI_UserName'] = accessData('ppAPI_username',$ppAltAcct);
	$GLOBALS['ppAPI_Password'] = accessData('ppAPI_password',$ppAltAcct);
	$GLOBALS['ppAPI_Signature'] = accessData('ppAPI_signature',$ppAltAcct);
	
	$GLOBALS['ppAPI_Endpoint'] = accessData('ppAPI_endpoint');
	$GLOBALS['ppAPI_URL'] = accessData('ppAPI_submitURL');
	$GLOBALS['ppxNotifyURL'] = accessData('ppNotifyURL');
	$GLOBALS['ppxReturnURL'] = accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-ppxpress';
	$GLOBALS['ppxCancelURL'] = accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-cart?ppxcancel=1'; //ppxcancel=1 will clear the $_SESSION['pp'] array upon return
	$GLOBALS['ppxLandingPage'] = "Login"; #Login or Billing - use 'Login' if we want the default to be the paypal login
	
	#$GLOBALS['ppPROXY_HOST'] = '127.0.0.1';
	#$GLOBALS['ppPROXY_PORT'] = '808';
	#$GLOBALS['ppPROXY_USE'] = FALSE;
	
	function ppTransactionDescription($showComments=0,$recurType=""){ //setup transaction description
		global $reqVars; $ppTxnDesc="";
		if($recurType){
			#$ppTxnDesc=$recurType=='order'?"Auto Reordering ":str_replace('Subscription','Renewal',($reqVars['items']['itemMembership']['title']?$reqVars['items']['itemMembership']['title']:accessData('accountMembershipTitle')));
			$ppTxnDesc=$recurType=='order'?"Auto Reordering ":($reqVars['items']['itemMembership']['title']?$reqVars['items']['itemMembership']['title']:accessData('accountMembershipTitle'));
		}
		if($recurType!='membership'){
			if($reqVars['pmtType']=='registration'){$ppTxnDesc.="Registration from ".$_SERVER['HTTP_HOST'];}
			elseif($reqVars['pmtType']=='donation'){$ppTxnDesc.=@$reqVars['items']['item']['title']?$reqVars['items']['item']['title']:"Donation made via ".$_SERVER['HTTP_HOST'];}
			else{$ppTxnDesc.="Purchases from ".$_SERVER['HTTP_HOST'];}
			if($showComments && $reqVars['comments']){$ppTxnDesc.=($ppTxnDesc?', ':'')."Comments: ".$reqVars['comments'];}
		}
		return substr($ppTxnDesc,0,127);
	}
	
	function ppTransactionItemized($items=array(),$discount=0,$ppx=0){
		global $reqVars; $nvpstr="";
		#if(accessData('gatewayItemized') && $reqVars['pmtType']!='donation' && $reqVars['pmtPath']!='form'){
		if(accessData('gatewayItemized') && @is_array($items) && @count($items)>0){ //include individual item details if required
			#ob_start(); print_r($reqVars['items']); $tmp=ob_get_clean(); error_log('ppTransactionItemized - reqVars items: '.$tmp);
			$itmInc=0; $ppfx=$ppx?"&L_PAYMENTREQUEST_0_":"&L_";
			foreach($items as $k => $v){#error_log('cur item: '.$k.', title: '.$v['title']);
				$aItem=$_SESSION['masterPrefs']['itemNums']&&$v['itemNum']?urlencode(substr($v['itemNum'],0,127)):''; #if(!$aItem){$aItem='-';}
				$aTitle=urlencode(substr(str_replace("\n"," ",str_replace("\r","",strip_tags($v['title']))),0,127)); if(!$aTitle){$aTitle='Item';}
				$aDesc=urlencode(substr(str_replace("\n"," ",str_replace("\r","",strip_tags($v['description']))),0,127)); 
				//update string
				$nvpstr .= $ppfx."NAME".$itmInc."=".$aTitle;
				if($aItem){$nvpstr .= $ppfx."NUMBER".$itmInc."=".$aItem;}
				$nvpstr .= $ppfx."DESC".$itmInc."=".$aDesc;
				$nvpstr .= $ppfx."QTY".$itmInc."=".$v['qty'];
				$nvpstr .= $ppfx."AMT".$itmInc."=".number_format($v['itemTotal']/($v['qty']?$v['qty']:1),2,'.',''); #number_format($v['itemTotal'],2,'.','');
				#$nvpstr .= $ppfx."TAXAMT.$itmInc."=" (Optional)
				#$nvpstr .= $ppfx."ITEMCATEGORY.$itmInc."=" (Digital or Physical) # SKIP THIS
				$itmInc++;
			}
			//add the total discount as its own item, since there is no other way to show discount
			if($discount>0){
				$nvpstr .= $ppfx."NAME".$itmInc."=".urlencode("DISCOUNT TOTAL");
				$nvpstr .= $ppfx."QTY".$itmInc."=1";
				$nvpstr .= $ppfx."AMT".$itmInc."=-".number_format($discount,2,'.','');
			}
		}	
		#error_log('ppTransactionItemized: '.$nvpstr);
		return $nvpstr;
	}
	
	function ppTransactionShipping($ppx=0){
		global $reqVars; $nvpstr="";
		$ppfx=$ppx?"&PAYMENTREQUEST_0_":"&";
		if($reqVars['ship_address']){
			$nvpstr .= $ppfx.'SHIPTONAME='.urlencode($reqVars['ship_firstName'].' '.$reqVars['ship_lastName']);
			$nvpstr .= $ppfx.'SHIPTOSTREET='.urlencode($reqVars['ship_address']);
			$nvpstr .= $ppfx.'SHIPTOCITY='.urlencode($reqVars['ship_city']);
			$nvpstr .= $ppfx.'SHIPTOSTATE='.urlencode($reqVars['ship_state']);
			$nvpstr .= $ppfx.'SHIPTOZIP='.urlencode($reqVars['ship_zip']);
			#$nvpstr .= $ppfx.'SHIPTOCOUNTRYNAME='.urlencode($reqVars['ship_country']);
			$dstCountry=$reqVars['ship_country'];
			//default to US, and make sure we're using 2 character country code
			if(!$dstCountry || $dstCountry=="United States" || $dstCountry=="USA" || $dstCountry=="US"){$dstCountry="US";}
			if(strlen($dstCountry)>2){
				$cCodes=selectLists('','countryCodes','','retarray',0); $dstCountry=array_search($reqVars['ship_country'],$cCodes);
			}
			$nvpstr .= $ppfx.'SHIPTOCOUNTRYCODE='.urlencode($dstCountry);
		}
		return $nvpstr;
	}
	
	function ppBillOutstandingAmount($profileID,$note='',$billAmt=0){
		global $ppxNotifyURL, $ppxReturnURL, $ppxCancelURL, $ppxLandingPage, $reqVars; 
		
		$nvpstr  = '';
		$nvpstr .= "&PROFILEID=".$profileID;
		if($note){$nvpstr .= "&NOTE=".urlencode($note);}
		if($billAmt){$nvpstr .= "&AMT=".urlencode($billAmt);}
		
		$resArray=ppHashCall("BillOutstandingAmount", $nvpstr);
	    return $resArray;
	}
	
	function ppGetRecurringPaymentsProfileDetails($profileID){
		global $ppxNotifyURL, $ppxReturnURL, $ppxCancelURL, $ppxLandingPage, $reqVars; 
		
		$nvpstr  = '';
		$nvpstr .= "&PROFILEID=".$profileID;
		
		$resArray=ppHashCall("GetRecurringPaymentsProfileDetails", $nvpstr);
	    return $resArray;
	}
	
	function ppManageRecurringPaymentsProfileStatus($profileID, $note='', $action){
		global $ppxNotifyURL, $ppxReturnURL, $ppxCancelURL, $ppxLandingPage, $reqVars; 
		
		$nvpstr  = '';
		$nvpstr .= "&PROFILEID=".$profileID;
		$nvpstr .= "&ACTION=".$action;
		if($note){$nvpstr .= "&NOTE=".urlencode($note);}
		
		$resArray=ppHashCall("ManageRecurringPaymentsProfileStatus", $nvpstr);
	    return $resArray;
	}
	
	#function ppUpdateRecurringPaymentsProfile($profileID, $note, $amt, $firstName, $lastName, $street, $city, $state, $zip, $eAdd, $countryCode, $ccFirstName, $ccLastName, $ccType, $ccNum, $ccExp, $ccCVV){
	function ppUpdateRecurringPaymentsProfile($profileID, $note='', $newAmt=0, $taxAmt=0, $ccType='', $ccNum, $ccExp, $ccCVV){
		global $ppxNotifyURL, $ppxReturnURL, $ppxCancelURL, $ppxLandingPage, $reqVars; 
		
		$nvpstr  = '';
		$nvpstr .= "&PROFILEID=".$profileID;
		if($ccType){
			$nvpstr .= "&CREDITCARDTYPE=" . ($ccType=='American Express'?'Amex':$ccType);
			$nvpstr .= "&ACCT=" . $ccNum;
			$nvpstr .= "&EXPDATE=" . $ccExp;
			$nvpstr .= "&CVV2=" . $ccCVV;
		}
		if($note){$nvpstr .= "&NOTE=".urlencode($note);}
		if($newAmt){$nvpstr .= "&AMT=".urlencode($newAmt);}
		if($taxAmt){$nvpstr .= "&TAXAMT=".urlencode($taxAmt);}
		
		/*$nvpstr .= "&FIRSTNAME=" . urlencode($firstName);
		$nvpstr .= "&LASTNAME=" . urlencode($lastName);
		$nvpstr .= "&STREET=" . urlencode($street);
		$nvpstr .= "&CITY=" . urlencode($city);
		$nvpstr .= "&STATE=" . urlencode($state);
		$nvpstr .= "&ZIP=" . urlencode($zip);
		$nvpstr .= "&COUNTRYCODE=" . $countryCode;
		$nvpstr .= "&EMAIL=" . urlencode($eAdd);*/
		
		#$nvpstr .= "&AUTOBILLOUTAMT=AddToNextBilling"; #NoAutoBill
		#$nvpstr .= "&MAXFAILEDPAYMENTS=1";
		#$nvpstr .= "&FAILEDINITAMTACTION=ContinueOnFailure"; #CancelOnFailure
		
		$resArray=ppHashCall("UpdateRecurringPaymentsProfile", $nvpstr);
	    return $resArray;
	}
	
	function ppCreateRecurringPaymentsProfile($recurType, $recurTotal, $recurTax, $currencyCode, $recurPeriod, $recurFreq, $recurStart, $firstName, $lastName, $street, $city, $state, $zip, $eAdd, $countryCode, $orderID=0, $ccFirstName, $ccLastName, $ccType='', $ccNum, $ccExp, $ccCVV){
		global $ppxNotifyURL, $ppxReturnURL, $ppxCancelURL, $ppxLandingPage, $reqVars; 
		
		$recurTitle=urlencode(ppTransactionDescription(0,$recurType));
		
		$nvpstr  = '';
		if($_SESSION['pp']['TOKEN']){
			$nvpstr .= "&TOKEN=".$_SESSION['pp']['TOKEN'];
		}elseif($ccType){
			$nvpstr .= "&CREDITCARDTYPE=" . ($ccType=='American Express'?'Amex':$ccType);
			$nvpstr .= "&ACCT=" . $ccNum;
			$nvpstr .= "&EXPDATE=" . $ccExp;
			$nvpstr .= "&CVV2=" . $ccCVV;
		}
		
		$nvpstr .= "&SUBSCRIBERNAME=" . urlencode($firstName." ".$lastName);
		$nvpstr .= "&FIRSTNAME=" . urlencode($_SESSION['pp']['TOKEN']?$firstName:$ccFirstName);
		$nvpstr .= "&LASTNAME=" . urlencode($_SESSION['pp']['TOKEN']?$lastName:$ccLastName);
		$nvpstr .= "&STREET=" . urlencode($street);
		$nvpstr .= "&CITY=" . urlencode($city);
		$nvpstr .= "&STATE=" . urlencode($state);
		$nvpstr .= "&ZIP=" . urlencode($zip);
		$nvpstr .= "&COUNTRYCODE=" . $countryCode;
		$nvpstr .= "&EMAIL=" . urlencode($eAdd);
		
		$nvpstr .= "&AUTOBILLOUTAMT=NoAutoBill"; #AddToNextBilling
		#$nvpstr .= "&MAXFAILEDPAYMENTS=1";
		#$nvpstr .= "&FAILEDINITAMTACTION=ContinueOnFailure"; #CancelOnFailure
		$nvpstr .= "&PROFILEREFERENCE=".$orderID;
		$nvpstr .= "&PROFILESTARTDATE=".$recurStart;
		$nvpstr .= "&BILLINGPERIOD=".$recurPeriod;
		$nvpstr .= "&BILLINGFREQUENCY=".$recurFreq;
		$nvpstr .= "&DESC=".$recurTitle;
		$nvpstr .= "&AMT=".$recurTotal;
		if($recurTax){$nvpstr .= "&TAXAMT=".$recurTax;}
		$nvpstr .= "&CURRENCYCODE=".$currencyCode;
		#$nvpstr .= "&L_PAYMENTREQUEST_0_ITEMCATEGORY0=".($recurType=='membership'?'Digital':'Physical'); ## APPARENTLY USING DIGITAL HERE REQUIRES EXTRA PAYPAL ACCOUNT SETUP STEPS ## http://docs.woothemes.com/document/paypal-digital-goods-for-express-checkout-gateway/
		#$nvpstr .= "&L_PAYMENTREQUEST_0_ITEMCATEGORY0=Physical";
		$nvpstr .= "&L_PAYMENTREQUEST_0_NAME0=".$recurTitle;
		$nvpstr .= "&L_PAYMENTREQUEST_0_AMT0=".$recurTotal;
		if($recurTax){$nvpstr .= "&L_PAYMENTREQUEST_0_TAXAMT0=".$recurTax;}
		$nvpstr .= "&L_PAYMENTREQUEST_0_QTY0=1";
		
		$resArray=ppHashCall("CreateRecurringPaymentsProfile", $nvpstr);
	    return $resArray;
	}
	
	function ppSetExpressCheckout( $totalAmt, $subTotalAmt, $discountAmt, $taxAmt, $shipAmt, $currencyCode, $pmtStatus, $ppTOKEN='', $orderID=0 ) {
		global $ppxNotifyURL, $ppxReturnURL, $ppxCancelURL, $ppxLandingPage, $reqVars; 
		
		$nvpstr  = '';
		$nvpstr .= "&PAYMENTREQUEST_0_AMT=" . number_format($totalAmt,2,'.','');
		$nvpstr .= "&PAYMENTREQUEST_0_ITEMAMT=". number_format($subTotalAmt,2,'.','');
		$nvpstr .= "&PAYMENTREQUEST_0_TAXAMT=". number_format($taxAmt,2,'.','');
		$nvpstr .= "&PAYMENTREQUEST_0_SHIPPINGAMT=". number_format($shipAmt,2,'.','');
		$nvpstr .= "&PAYMENTREQUEST_0_CURRENCYCODE=" . $currencyCode;
		$nvpstr .= "&PAYMENTREQUEST_0_PAYMENTACTION=" . ucfirst($pmtStatus);
		$nvpstr .= "&PAYMENTREQUEST_0_NOTIFYURL=" . urlencode($ppxNotifyURL);
		$nvpstr .= "&PAYMENTREQUEST_0_DESC=". urlencode(ppTransactionDescription());
		
		if($reqVars['items']){$nvpstr .= ppTransactionItemized($reqVars['items'],$discountAmt,1);}
		
		if($orderID){$nvpstr .= '&PAYMENTREQUEST_0_INVNUM=' . $orderID;} 
		if($ppTOKEN){$nvpstr .= "&TOKEN=" . $ppTOKEN;}
		
		$nvpstr .= "&RETURNURL=" . urlencode($ppxReturnURL);
		$nvpstr .= "&CANCELURL=" . urlencode($ppxCancelURL);
		$nvpstr .= "&LANDINGPAGE=" . $ppxLandingPage;
		
		//if the current order includes an auto-recurring membership OR is set to auto-reoder itself, also setup a billing agreement - NOTE we assume there will only be ONE membership per transaction
		if(($reqVars['pmtFrequency'] && !accessData('pmtFreqUseOnsitePmtData')) || ($reqVars['items']['itemMembership'] && $reqVars['items']['itemMembership']['autoRenew']==1 && accessData('accountMembershipRenewalType')=='auto-gateway')){
			$recurType=$reqVars['pmtFrequency']?'order':'membership';
			$nvpstr .= "&L_BILLINGTYPE0=RecurringPayments";
			$nvpstr .= "&L_BILLINGAGREEMENTDESCRIPTION0=".urlencode(ppTransactionDescription(0,$recurType));
		}
		
		$resArray=ppHashCall("SetExpressCheckout", $nvpstr);
	    return $resArray;
	}
	
	function ppExpressCheckoutPayment( $totalAmt, $subTotalAmt, $discountAmt, $taxAmt, $shipAmt, $currencyCode, $pmtStatus, $payerID='', $ppTOKEN='', $orderID=0 ){
		global $ppxNotifyURL, $reqVars; 
		
		//first run the SetExpressCheckout function to update the tax and shipping if needed - this appears to be required in paypal live mode, but is not in the sandbox
		//ignore the returned data - if theres a problem, it will be reflected in the call below
		## DOES THIS AFFECT THE SETUP OF RECURRING PAYMENTS ?? ##
		ppSetExpressCheckout( $totalAmt, $subTotalAmt, $discountAmt, $taxAmt, $shipAmt, $currencyCode, $pmtStatus, $ppTOKEN, $orderID );
		
		$nvpstr  = '';
		$nvpstr .= "&PAYMENTREQUEST_0_AMT=" . number_format($totalAmt,2,'.','');
		$nvpstr .= "&PAYMENTREQUEST_0_ITEMAMT=". number_format($subTotalAmt,2,'.','');
		$nvpstr .= "&PAYMENTREQUEST_0_TAXAMT=". number_format($taxAmt,2,'.','');
		$nvpstr .= "&PAYMENTREQUEST_0_SHIPPINGAMT=". number_format($shipAmt,2,'.','');
		$nvpstr .= '&PAYMENTREQUEST_0_CURRENCYCODE=' . $currencyCode;
		$nvpstr .= '&PAYMENTREQUEST_0_PAYMENTACTION=' . ucfirst($pmtStatus);
		$nvpstr .= "&PAYMENTREQUEST_0_NOTIFYURL=" . urlencode($ppxNotifyURL);
		$nvpstr .= "&PAYMENTREQUEST_0_DESC=". urlencode(ppTransactionDescription());
					
		$nvpstr .= ppTransactionShipping(1);
		
		$nvpstr .= ppTransactionItemized($reqVars['items'],$discountAmt,1);
		
		$nvpstr .= '&PAYMENTREQUEST_0_INVNUM=' . $orderID; 
		$nvpstr .= "&TOKEN=" . $ppTOKEN;
		$nvpstr .= "&PAYERID=" . $payerID;
		$nvpstr .= '&IPADDRESS=' . $_SERVER['REMOTE_ADDR'];

		$resArray=ppHashCall("DoExpressCheckoutPayment",$nvpstr);
		return $resArray;
	}
	
	function ppDirectPayment( $totalAmt, $subTotalAmt, $discountAmt, $taxAmt, $shipAmt, $currencyCode, $pmtStatus, $ccType, $ccNum, $ccExp, $ccCVV, $firstName, $lastName, $street, $city, $state, $zip, $eAdd, $countryCode, $orderID=0 ){
		global $ppxNotifyURL, $reqVars; 
		
		$nvpstr  = '';
		$nvpstr .= "&AMT=" . number_format($totalAmt,2,'.','');
		$nvpstr .= "&ITEMAMT=". number_format($subTotalAmt,2,'.','');
		$nvpstr .= "&TAXAMT=". number_format($taxAmt,2,'.','');
		$nvpstr .= "&SHIPPINGAMT=". number_format($shipAmt,2,'.','');
		$nvpstr .= "&CURRENCYCODE=" . $currencyCode;
		$nvpstr .= "&PAYMENTACTION=" . ucfirst($pmtStatus);
		$nvpstr .= "&INVNUM=" . $orderID;
		$nvpstr .= "&NOTIFYURL=" . urlencode($ppxNotifyURL);
		
		$nvpstr .= ppTransactionItemized(@$reqVars['items'],$discountAmt,0);
		
		$nvpstr .= "&CREDITCARDTYPE=" . ($ccType=='American Express'?'Amex':$ccType);
		$nvpstr .= "&ACCT=" . $ccNum;
		$nvpstr .= "&EXPDATE=" . $ccExp;
		$nvpstr .= "&CVV2=" . $ccCVV;
		
		$nvpstr .= "&FIRSTNAME=" . urlencode($firstName);
		$nvpstr .= "&LASTNAME=" . urlencode($lastName);
		$nvpstr .= "&STREET=" . urlencode($street);
		$nvpstr .= "&CITY=" . urlencode($city);
		$nvpstr .= "&STATE=" . urlencode($state);
		$nvpstr .= "&ZIP=" . urlencode($zip);
		$nvpstr .= "&COUNTRYCODE=" . $countryCode;
		$nvpstr .= "&EMAIL=" . urlencode($eAdd);
		$nvpstr .= "&IPADDRESS=" . $_SERVER['REMOTE_ADDR'];
					
		$nvpstr .= ppTransactionShipping();
		
		#error_log('complete NVP: '.$nvpstr);
		
		$resArray=ppHashCall("DoDirectPayment", $nvpstr);
		return $resArray;
	}
	
	function ppCapturePayment( $totalAmt, $currencyCode, $txnID, $orderID=0 ){
		//NOTE that ONLY the final overall order total amount is used in DoCapture call
		$nvpstr  = '';
		$nvpstr .= "&AMT=" . number_format($totalAmt,2,'.','');
		$nvpstr .= "&CURRENCYCODE=" . $currencyCode;
		$nvpstr .= "&AUTHORIZATIONID=" . $txnID;
		$nvpstr .= "&INVNUM=" . $orderID;
		$nvpstr .= "&COMPLETETYPE=Complete";
		
		$resArray=ppHashCall("DoCapture", $nvpstr);
		return $resArray;
	}
	
	function ppGetExpressCheckoutDetails( $token ){
	    $nvpstr="&TOKEN=" . $token;
		
	    $resArray=ppHashCall("GetExpressCheckoutDetails",$nvpstr);
		return $resArray;
	}

	function ppHashCall( $methodName, $nvpStr ){
		//declaring of global variables
		global $ppAPI_Endpoint, $ppAPI_Version, $ppAPI_UserName, $ppAPI_Password, $ppAPI_Signature;
		#global $ppPROXY_USE, $ppPROXY_HOST, $ppPROXY_PORT;
		
		//NVPRequest for submitting to server
		$nvpreq="METHOD=" . urlencode($methodName) . "&VERSION=" . urlencode($ppAPI_Version) . "&PWD=" . urlencode($ppAPI_Password) . "&USER=" . urlencode($ppAPI_UserName) . "&SIGNATURE=" . urlencode($ppAPI_Signature) . $nvpStr;
		
		#error_log('PP HASH CALL: '.$nvpreq);	
		
		//setting the curl parameters.
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL,$ppAPI_Endpoint);
		#curl_setopt($ch, CURLOPT_VERBOSE, 1);
		curl_setopt($ch, CURLOPT_VERBOSE, FALSE);

		## 11-12-20 - new local ca-bundle.crt on LW server allowed this to WORK without having to skip VERIFYPEER and VERIFYHOST steps ##
		## local ca-bundle.crt needed to be updated: https://manuals.gfi.com/en/kerio/connect/content/server-configuration/ssl-certificates/adding-trusted-root-certificates-to-the-server-1605.html
		## see ca-bundle-server-update-CHAT.txt in SSL-TLS server setup notes section
		#curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE); //https://curl.se/libcurl/c/CURLOPT_SSL_VERIFYPEER.html
		#curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); 

		curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
		curl_setopt($ch, CURLOPT_POST, 1);
		
		//setting the nvpreq as POST FIELD to curl
		curl_setopt($ch, CURLOPT_POSTFIELDS, $nvpreq);
		
		#curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1); 
		#curl_setopt($ch, CURLOPT_SSLVERSION, 1);
		#curl_setopt($ch, CURLOPT_SSL_CIPHER_LIST, 'TLSv1');
		#curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_DEFAULT);
		#curl_setopt($ch, CURLOPT_VERBOSE, 1);
		#error_log('CURLOPT_SSLVERSION set');
		
	    //if ppPROXY_USE set to TRUE, then only proxy will be enabled.
	   	#if($ppPROXY_USE){curl_setopt($ch, CURLOPT_PROXY, $ppPROXY_HOST. ":" . $ppPROXY_PORT);}

		//getting response from server
		$response = curl_exec($ch);
		
		#error_log('PP RESPONSE: '.$response);

		//convrting NVPResponse to an Associative Array
		$nvpResArray=ppDeformatNVP($response);
		#$nvpReqArray=ppDeformatNVP($nvpreq);
		#$_SESSION['nvpReqArray']=$nvpReqArray;

		if(curl_errno($ch)){
			// moving to display page to display curl errors
			  #$_SESSION['curl_error_no']=curl_errno($ch);
			  #$_SESSION['curl_error_msg']=curl_error($ch);
			  error_log('pp curl_error_no='.curl_errno($ch));
			  error_log('pp curl_error_msg='.curl_error($ch));
		}else{ #error_log('close curl');
			 //closing the curl
		  	#curl_close($ch);
		}

		return $nvpResArray;
	}

	function ppRedirectToPayPal( $token ){
		global $ppAPI_URL;
		
		//Redirect to paypal.com here
		$payPalURL = $ppAPI_URL . $token;
		header("Location: ".$payPalURL);
	}

	function ppDeformatNVP( $nvpstr ){
		$intial=0;
	 	$nvpArray=array();

		while(strlen($nvpstr)){
			//postion of Key
			$keypos=strpos($nvpstr,'=');
			//position of value
			$valuepos=strpos($nvpstr,'&')?strpos($nvpstr,'&'):strlen($nvpstr);

			/*getting the Key and Value values and storing in a Associative Array*/
			$keyval=substr($nvpstr,$intial,$keypos);
			$valval=substr($nvpstr,$keypos+1,$valuepos-$keypos-1);
			//decoding the respose
			$nvpArray[urldecode($keyval)]=urldecode($valval);
			$nvpstr=substr($nvpstr,$valuepos+1,strlen($nvpstr));
	     }
		 
		return $nvpArray;
	}
	
## ADDITIONAL LOCAL PROCESS FUNCTIONS ##
# cannot include these in the paypal_gateway.php script - they will cause a script error if multiple calls are made to the gatewayPmtProcess function in a single script session - ie, processing a large payment in multiple transactions) ##

function ppTxnReturnProcess($resArray=array(),$pmtMethod="",$txnAction="pmtProcess"){
	if(!is_array($resArray)){
		return array('error', 'PayPal transaction failed. Please try again.', 0);
	}else{
		$ppfx=$pmtMethod=='ppxpress'?'PAYMENTINFO_0_':''; //variables have additional prefixes for ppxpress operations
		$ack = strtoupper($resArray["ACK"]); //using the standard ACK response, which all transactions have, not the sub-payment specific $ppfx.ACK response available only in ppxpress transactions
		if($ack=="SUCCESS" || $ack=="SUCCESSWITHWARNING"){
			switch($txnAction){
				case 'pmtProcess':
					//record several variables for possible use below - NOTE THAT NOT ALL OF THESE VALUES ARE RETURNED FOR IMMEDIATE CREDIT CARD PURCHASES VIA PAYPAL
					$retPmtStatus		=""; //any payment status to return will be set below - NOTE that the DoDirectPayment call does NOT return any status or type information
					$txnID				= $resArray[$ppfx."TRANSACTIONID"]; //Unique transaction ID of the payment. Note:  If the PaymentAction of the request was Authorization or Order, this value is your AuthorizationID for use with the Authorization & Capture APIs. 
					$txnType 			= $resArray[$ppfx."TRANSACTIONTYPE"]; //The type of transaction Possible values: cart, expresscheckout 
					$paymentType		= $resArray[$ppfx."PAYMENTTYPE"];  //Indicates whether the payment is instant or delayed. Possible values: none, echeck, instant 
					$paymentStatus		= $resArray[$ppfx."PAYMENTSTATUS"]; //Completed, Pending or a number of other possible values
					$pendingReason		= $resArray[$ppfx."PENDINGREASON"]; //if payment is marked as pending, details are found here
					#error_log('paymentStatus='.$paymentStatus.', paymentType='.$paymentType.', pendingReason='.$pendingReason); 
					//if a paymentStatus value was returned, use it to update the retPmtStatus if needed
					if($paymentStatus && ($paymentStatus=='Completed' || $paymentStatus=='Processed' || $paymentStatus=='Completed-Funds-Held')){
						$retPmtStatus='sale'; //THIS NOT ACTUALLY NEEDED HERE - if this was a sale, it will already be known by the enclosing script
					}elseif($paymentStatus && $paymentStatus!='Completed' && $paymentStatus!='Processed' && $paymentStatus!='Completed-Funds-Held'){ //if the payment status is NOT Completed, translate it into one of the admin recognized formats
						if($paymentStatus=="Pending"||$paymentStatus=="In-Progress"){
							if($paymentType=='instant' && ($pendingReason=='authorization' || $pendingReason=='order')){
								$retPmtStatus='auth';
							}elseif($paymentType=='echeck' || $pendingReason=='echeck'){
								$retPmtStatus='echeck';
							}else{
								$retPmtStatus='pending';
							}
						}elseif($paymentStatus=='Canceled-Reversal'){
							$retPmtStatus='sale';
						}elseif($paymentStatus=='Denied' || $paymentStatus=='Expired' || $paymentStatus=='Failed'){
							$retPmtStatus='failed';
						}elseif($paymentStatus=='Voided'){
							$retPmtStatus='void';
						}elseif($paymentStatus=='Refunded' || $paymentStatus=='Partially-Refunded'){
							$retPmtStatus='refunded';
						}elseif($paymentStatus=='Reversed'){
							$retPmtStatus='reversed';
						}
					}	
					return array('success', '', $txnID, $retPmtStatus);
					#$pendingReason		= $resArray[$ppfx."PENDINGREASON"];  
					#$reasonCode			= $resArray[$ppfx."REASONCODE"];
					#$orderTime 			= $resArray[$ppfx."ORDERTIME"];  //' Time/date stamp of payment
					#$amtGross			= $resArray[$ppfx."AMT"];  //' The final amount charged, including any shipping and taxes from your Merchant Profile.
					#$currencyCode		= $resArray[$ppfx."CURRENCYCODE"];  //' A three-character currency code for one of the currencies listed in PayPay-Supported Transactional Currencies. Default: USD. 
					#$amtFee				= $resArray[$ppfx."FEEAMT"];  //' PayPal fee amount charged for the transaction
					#$amtSettle			= $resArray[$ppfx."SETTLEAMT"];  //' Amount deposited in your PayPal account after a currency conversion.
					#$amtTax				= $resArray[$ppfx."TAXAMT"];  //' Tax charged on the transaction.
					#$exchangeRate		= $resArray[$ppfx."EXCHANGERATE"];  //' Exchange rate if a currency conversion occurred. Relevant only if your are billing in their non-primary currency. If the customer chooses to pay with a currency other than the non-primary currency, the conversion occurs in the customer�s account.
					//return the success array - if the payment isnt via credit card, and the status isn't instant, set it to pending
					#return array('success', '', $txnID, ($pmtMethod!='cc'&&$paymentType!='instant'?'pending':'')); //### echeck==pending, should none==nocharge ? ###
					//return the success array - if a payment status is available and the status isn't Completed, set it to pending, otherwise assume the sale is complete (direct credit card payments do not return a payment status)
					#return array('success', '', $txnID, ($pmtMethod=='ppxpress'&&($paymentStatus!='Completed'&&$paymentStatus!='Completed-Funds-Held')?'pending':''));
				break;
				case 'updateRecurPmt':
				case 'beginRecurPmt':
					$recurProfileID=$resArray['PROFILEID'];
					$recurProfileStatus=$resArray['PROFILESTATUS']; //this value is not returned for profile updates
					return array('success', '', $recurProfileID, $recurProfileStatus);
				break;
			}
		}else{ //if transaction was a failure - generate error info here
			if(count($resArray)==0){
				$ErrorCode = '0';
				$ErrorLongMsg = 'No values returned from processing server';
				$ErrorSeverityCode = '0';
			}else{
				//Display a user friendly Error on the page using any of the following error information returned by PayPal - these message containers are standard for any paypal call
				$ErrorCode = urldecode($resArray["L_ERRORCODE0"]); /*"PAYMENTINFO_0_ERRORCODE"*/
				$ErrorShortMsg = urldecode($resArray["L_SHORTMESSAGE0"]); /*"PAYMENTINFO_0_SHORTMESSAGE"*/
				$ErrorLongMsg = urldecode($resArray["L_LONGMESSAGE0"]); /*"PAYMENTINFO_0_LONGMESSAGE"*/
				$ErrorSeverityCode = urldecode($resArray["L_SEVERITYCODE0"]); /*"PAYMENTINFO_0_SEVERITYCODE"*/
			}
			switch($txnAction){
				case 'pmtProcess':
					$errMsg='Unable to '.($pmtMethod=='cc'?'Process Credit Card Transaction':'Complete PayPal Express Checkout');
				break;
				case 'beginRecurPmt':
					$errMsg='Your initial payment has been processed, but we were unable to create your ongoing subscription profile.  Please contact the website administrator for assistance.';
				break;
			}
			#$errMsg='<h2>'.$errMsg.'</h2> <p><span style="color:#ff0000;">Error Message: '.$ErrorLongMsg.'</span><br />Error Code: '.$ErrorCode.'<br />Error Severity Code: '.$ErrorSeverityCode.'<br />Process: '.$pmtMethod.', '.$txnAction.'</p>';
			$errMsg='<strong>'.$errMsg.'</strong><br />Error '.$ErrorCode.': '.($ErrorCode=='15005'?'Your card issuing bank did not accept the transaction.<br />Please ask them to allow this payment or try another card.':$ErrorLongMsg);
			//return error information
			return array('error', $errMsg, 0);
		}
	}
}
	
function ppRecurSetup($recurSelect,$subscription=0){
	//set array for standard period and frequency values -> array(period, frequency, nextPaymentDate)
	$recurOpts=array("Weekly"=>array('Week',1),"Monthly"=>array('Month',1),"Quarterly"=>array('Month',3),"Semiannual"=>array('Month',6),"Yearly"=>array('Year',1),"Annual"=>array('Year',1)); 
	//MAY need to return more arbitrary combinations, like every 5 weeks or every 2 months - this would be used in auto-reorder scenarios (should only contain week and month intervals)
	$recurSelect=ucwords($recurSelect);
	if(!$recurData=$recurOpts[$recurSelect]){
		$recurData=array();
		$recurTokens=explode(' ',$recurSelect);
		$recurData[0]=strpos($recurSelect,'Month')!==false?'Month':'Week';
		if(!$recurInt=intval($recurTokens[1])){$recurInt=1;} //for 'every week' or 'every month' recurSelect values
		$recurData[1]=$recurInt;
		#$recurData[1]=floor(($recurData[0]=='Month'?12:52)/$recurInt);
	}
	//assume that initial recurring payment was made as a one-time purchase above, so the recurring start date should begin at the next interval
	//NOTE that subscriptions will ALWAYS start at the beginning of the current month, so the next billing date is based on the beginning of the current month, NOT the current day
	$curTime=time();
	$startTime=$subscription==1?strtotime(date("n/1/y",$curTime)):strtotime(date("n/j/y",$curTime));
	$recurTime=strtotime("+".$recurData[1]." ".$recurData[0], $startTime);
	$recurDate=date("Y-m-d\T01:00:00",$recurTime);
	$recurData[2]=$recurDate;
	#error_log('recurSelect='.$recurSelect.', startTime='.$startTime.', recurTime='.$recurTime.', recurDate='.$recurDate);
	//return completed frequency setup data
	return $recurData;
}

?>