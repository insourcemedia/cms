<?php
//first check that there is a cart session, and that it has a subTotal - if not, reroute to the cart page
if(!@$_SESSION['cart'] || !@$_SESSION['cart']['subTotal']){header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-cart'); exit;}
//if the orderTotal is zero or less, skip straight to the review page UNLESS shipping is required and no shipping info is yet available
if($_SESSION['cart']['orderTotal']<=0){header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].($_SESSION['cart']['shipOrder']&&!$_SESSION['cart']['shipSelect']?'/estore-shipping':'/estore-review')); exit;}

#$addHeaders=array("Connection: close","Cache-Control: no-store, no-cache, proxy-revalidate, must-revalidate","Expires: Mon, 26 Jul 1997 05:00:00 GMT","Pragma: no-cache");
#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

//reset variables
$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr'); $preloadItems=array(); $addHTML=""; $alert=""; $estoreCheckoutPg=1;
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Checkout"; 

//get the paypal API functions
$ppAPIDIR=$_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/_pmt/';
if(is_dir($ppAPIDIR.'paypal/')){$ppAPIDIR.='paypal/';} //11-12-20 check for the updated payment directory structure
require_once($ppAPIDIR.'paypal_API.php');

//if a paypal token has not been recorded, then this user has not yet gone through the process of verifying payment via paypal, so redirect to paypal checkout - otherwise, continue with the shipping process
if(!@$_SESSION['pp']['TOKEN']){
	$_SESSION['pp']=array(); //reset the paypal session array data
	//if a recurring payment is needed, make a note here that it will be setup - this is cross-checked during the final processing in the estore-process.php script
	if($_SESSION['cart']['items']['itemMembership'] && $_SESSION['cart']['items']['itemMembership']['autoRenew']==1 && accessData('accountMembershipRenewalType')=='auto-gateway'){$_SESSION['pp']['beginRecurPmt']=1;} 
	$ppPmtStatus=@$_SESSION['masterPrefs']['pmtProcessType']?$_SESSION['masterPrefs']['pmtProcessType']:(@$reqVars['pmtStatus']?$reqVars['pmtStatus']:'auth'); //default to auth only
	if($ppPmtStatus=='auth'){$ppPmtStatus='authorization';} //convert 'auth' to 'authorization' for paypal functions
	//initiate the paypal transaction - Call the SetExpressCheckout API call - The ppCallExpressCheckout function is defined in the file paypal_API.php,
	$reqVars['items']=$_SESSION['cart']['items']; //MOVE any cart items into reqVars for use in ppExpressCheckout - this is to standardize the access variables in the API scripts to all reference the reqVars array
	$resArray = ppSetExpressCheckout($_SESSION['cart']['orderTotal'],$_SESSION['cart']['subTotal'],$_SESSION['cart']['discountTotal'],($_SESSION['cart']['salesTax']+$_SESSION['cart']['shipSalesTax']),$_SESSION['cart']['shipTotal'],"USD",$ppPmtStatus,'',0);
	$ack = strtoupper($resArray["ACK"]);
	if($ack=="SUCCESS" || $ack=="SUCCESSWITHWARNING"){
		$_SESSION['pp']['TOKEN'] = $resArray['TOKEN'];
		//if all is well, redirect to paypal
		ppRedirectToPayPal($resArray["TOKEN"]);
	}else{ //TXN FAIL - unset pp array and setup alert 
		$alert=1; unset($_SESSION['pp']);
		//Display a user friendly Error on the page using any of the following error information returned by PayPal
		$ErrorCode = urldecode($resArray["L_ERRORCODE0"]);
		$ErrorShortMsg = urldecode($resArray["L_SHORTMESSAGE0"]);
		$ErrorLongMsg = urldecode($resArray["L_LONGMESSAGE0"]);
		$ErrorSeverityCode = urldecode($resArray["L_SEVERITYCODE0"]);
		$addHTML='<h2>Unable to connect with PayPal Express Checkout</h2><p>SetExpressCheckout API call failed.<br />Error Message: '.$ErrorLongMsg.'<br />Error Code: '.$ErrorCode.'<br />Error Severity Code: '.$ErrorSeverityCode.'</p>';
		#echo "Short Error Message: " . $ErrorShortMsg;
	}
}else{
	//if a token exists, then the user has returned from paypal, so gather any needed info from paypal
	$resArray = ppGetExpressCheckoutDetails($_SESSION['pp']['TOKEN']);
	$ack = strtoupper($resArray["ACK"]);
	if($ack == "SUCCESS" || $ack=="SUCCESSWITHWARNING"){
		//if no payerID was found, assume this user never logged into paypal, and redirect there now
		if(!$resArray['PAYERID']){ppRedirectToPayPal($_SESSION['pp']['TOKEN']);exit;}
		$_SESSION['pp']['payerID']=$resArray['PAYERID'];
		$_SESSION['pp']['payerData']=$resArray;
		$_SESSION['cart']['pmtMethod']='ppxpress'; //indicate ppxpress as the current payment method (since we've now successfully returned from paypal)
		unset($_SESSION['cart']['cc']); unset($_SESSION['cart']['eft']); //clear any credit card or EFT info
		#variable reference: https://cms.paypal.com/us/cgi-bin/?cmd=_render-content&content_ID=developer/e_howto_api_nvp_r_GetExpressCheckoutDetails
		//update cart shipping data with PayPal provided values
		$ppVals=array(); $ppfx='PAYMENTREQUEST_0_'; 
		$ppShared=array('address'=>array($ppfx.'SHIPTOSTREET',$ppfx.'SHIPTOSTREET2'),'city'=>$ppfx.'SHIPTOCITY','state'=>$ppfx.'SHIPTOSTATE','country'=>$ppfx.'SHIPTOCOUNTRYNAME'/*'SHIPTOCOUNTRYCODE'*/,'zip'=>$ppfx.'SHIPTOZIP');
		$ppVals['billing']=array_merge(array('firstName'=>'FIRSTNAME','lastName'=>'LASTNAME'),$ppShared);
		$ppVals['shipping']=array_merge(array('firstName'=>$ppfx.'SHIPTONAME',/*'lastName'=>'',*/'email'=>'EMAIL','phone'=>'PHONENUM'),$ppShared);
		foreach($ppVals as $grp => $arr){
			if(!@$_SESSION['cart'][$grp]){@$_SESSION['cart'][$grp]=array();}
			foreach($arr as $key => $var){
				if(is_array($var)){
					$_SESSION['cart'][$grp][$key]="";
					foreach($var as $subVar){$_SESSION['cart'][$grp][$key].=(@$_SESSION['cart'][$grp][$key]?' ':'').$resArray[$subVar];}
				}else{
					#$_SESSION['cart'][$grp][$key]=$resArray[$var];
					$_SESSION['cart'][$grp][$key]=($key=='email' && $resArray[$var])?encryptData($cryptPswd,$resArray[$var],1):$resArray[$var];
				}
			}
		}
		//split SHIPTONAME if available
		if($_SESSION['cart']['shipping']['firstName']){
			$cName=explode(" ",$_SESSION['cart']['shipping']['firstName'],2); //split the card holder name on space
			$_SESSION['cart']['shipping']['firstName']=$cName[0];
			$_SESSION['cart']['shipping']['lastName']=$cName[1];
		}
		//update all totals now to include the shipping calculation AND/OR if there is no shipping, but sales tax needs to be calculated based on billing address, that will be updated here too
		require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-updateTotals.php");
		//update the order totals based on this new information, including shipping update - ONLY update shipping costs if this order is being shipped
		if($_SESSION['cart']['shipOrder']){
			//ALWAYS return to the shipping screen, so the user can select shipping method. 
			//ONLY automatically update the shipping options if a US state AND US zip have been provided by paypal - otherwise clear the provided zip so the shipping opts will reset
			$states=selectLists('state','states',"","retarray",0);
			if(!$_SESSION['cart']['shipping']['state'] || array_key_exists(@$_SESSION['cart']['shipping']['state'],$states)==false){$_SESSION['cart']['shipping']['zip']="";}
			
			//attempt to update the shipping options based on the returned shipping address and go to the shipping page 
			require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-shippingCalc.php");
			header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-shipping'); exit;
			
			### DONT AUTOMATICALLY SELECT ANY SHIPPING OPTIONS ###
			/*//if we were unable to calculate shipping costs based on the data supplied by paypal, reroute to the shipping page
			if(!$_SESSION['cart']['shipOpts'] || $_SESSION['cart']['shipOptsError']){header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-shipping'); exit;}
			//if a shipping option and price were somehow set earlier, and now simply updated, leave them - otherwise default to the cheapest shipping option
			if(!$_SESSION['cart']['shipSelect'] || !$_SESSION['cart']['shipTotal']){
				$sOpts=array_keys($_SESSION['cart']['shipOpts']);
				$_SESSION['cart']['shipSelect']=$sOpts[0];
				$_SESSION['cart']['shipTotal']=$_SESSION['cart']['shipOpts'][$_SESSION['cart']['shipSelect']];
			}*/
		}
		//lastly, redirect to the review page
		header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-review'); exit;
	}else{ //TXN FAIL - unset pp array and setup alert 
		$alert=1; unset($_SESSION['pp']);
		//Display a user friendly Error on the page using any of the following error information returned by PayPal
		$ErrorCode = urldecode($resArray["L_ERRORCODE0"]);
		$ErrorShortMsg = urldecode($resArray["L_SHORTMESSAGE0"]);
		$ErrorLongMsg = urldecode($resArray["L_LONGMESSAGE0"]);
		$ErrorSeverityCode = urldecode($resArray["L_SEVERITYCODE0"]);
		$addHTML='<h2>Unable to connect with PayPal Express Checkout</h2><p>GetShippingDetails API call failed.<br />Error Message: '.$ErrorLongMsg.'<br />Error Code: '.$ErrorCode.'<br />Error Severity Code: '.$ErrorSeverityCode.'</p>';
		#echo "Short Error Message: " . $ErrorShortMsg;
	}
}

//FINAL HTML OUTPUT
//we will only get here if there was an error, otherwise the browser will have been redirected above
//if no addHTML was generated, there was some sort of processing error
if(!$addHTML){$alert=1; $addHTML='<h2>Sorry, there was an error processing your order.</h2>';}
//if some kind of error was flagged, show links back to the registration page (if available) and the calendar page
if($alert){$addHTML.='<h4><a href="/estore-cart">Click here to return to your shopping cart</a></h4>';}
$pData['actionContent'].=$addHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
?>