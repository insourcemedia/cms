<?php

@$cCart=$isAdmin?'aCart':'cart';

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/xmlparser.php");


//check for provided zip code info
$zipRet=""; $zipCk=substr(trim(strval($inlineZipCk?$inlineZipCk:strip_tags($_REQUEST['zip']))),0,5); #error_log('zipCk: '.$zipCk);
if(!$zipCk){
	$zipRet='Error|No Zip Code Provided';
}elseif(strlen($zipCk)<5){ //if zipCk value is less than 5 digits, clear any previously calculated tax rate and return zero
	$zipRet=$_SESSION[$cCart]['salesTaxRate']=0; #error_log('zip too short - clear existing rate');
}elseif($_SESSION[$cCart]['curZip2Tax'] && $_SESSION[$cCart]['curZip2Tax']==$zipCk && $_SESSION[$cCart]['salesTaxRate']>0){ //if we already have a rate for the current zip code, don't call the API again
	$zipRet=$_SESSION[$cCart]['salesTaxRate']*100; #error_log('already have the rate: '.$zipRet);
}else{
	//reset the saved sales tax rate prior to calcluating the new rate
	$_SESSION[$cCart]['salesTaxRate']=0;
	//fetch the rate for the current zip code using API
	$insourceAPI=accessData('zip2taxInsourceAPI')?1:0;
	$apiURL=$insourceAPI?'salestax.insourcemedia.com/content/salestax-lookup.php':'api.zip2tax.com/TaxRate-USA.xml';
	$zipURL='https://'.$apiURL.'?username='.accessData('zip2taxUser').'&password='.accessData('zip2taxPswd').'&zip='.$zipCk; #error_log('zipURL: '.$zipURL);
	$ch = curl_init($zipURL);  
	curl_setopt($ch, CURLOPT_HEADER, 1);  
	curl_setopt($ch,CURLOPT_TIMEOUT, 60);  
	curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);  
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);  
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);  
	#curl_setopt($ch,CURLOPT_POST,1);  
	#curl_setopt($ch,CURLOPT_POSTFIELDS,$data);  
	//execute the curl call and recieve the response
	$zipRes = curl_exec($ch); #error_log($zipRes);
	$strSplit=$insourceAPI?'{':'<';
	$ats = strstr($zipRes,$strSplit); //discard opening reply string information
	#error_log($ats);
	#curl_close($ch); //close curl resource, and free up system resources
	if($insourceAPI){
		$zipArray=json_decode($ats,1);
		if(!$zipArray){$zipRet='Error|Sales Tax Lookup Error';}
		elseif($zipArray['Error']){$zipRet='Error|'.$zipArray['Error'];}
	}else{
		$xmlParser = new xmlparse(); //create an xml parser object
		$zipArray = $xmlParser->GetXMLTree($ats); //read response XML into an array
		#ob_start(); $xmlParser->printa($zipArray); $tmp=ob_get_clean(); error_log($tmp); #exit;
		$zErrCode=intval($zipArray['Z2TLOOKUP'][0]['ERRORINFO'][0]['ERRORCODE'][0]['VALUE']);
		$zErrMsg=$zipArray['Z2TLOOKUP'][0]['ERRORINFO'][0]['ERRORMESSAGE'][0]['VALUE'];
		//2-7-22 - zip2ax started returning error code 503 and error message 'Success' with successful lookups
		if($zErrCode!=0/*&&$zErrCode!=503*/&&$zErrMsg!=''&&$zErrMsg!='Success'&&@!$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX']){
			$zipRet='Error|'.$zipArray['Z2TLOOKUP'][0]['ERRORINFO'][0]['ERRORMESSAGE'][0]['VALUE'];
		}
	}
	if(strpos(strval($zipRet),'Error')===false){
		//set the base salestax value
		#$zipRet=floatval($insourceAPI?$zipArray['SalesTaxRate']:$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['TAXRATE'][0]['VALUE']); #error_log($zipRet);
		$zipRet=floatval($insourceAPI?$zipArray['SalesTaxRate']:$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['TAXRATE'][0]['VALUE']); #error_log($zipRet); # RATE LOCATION CHANGED 12-6-21 #
		//record the sales tax components for admin reporting output
		$_SESSION[$cCart]['salesTaxBreakdown']=array(
			#'shippingtaxable'=>$insourceAPI?$zipArray['ShippingTaxable']:$zipArray['ZIP2TAX.COM'][0]['SHIPPINGTAXABLE'][0]['VALUE'],
			'ckzip'=>$zipCk,
			#'ckstate'=>$salesTaxState,
			'rate'=>$zipRet,
			'state'=>floatval($insourceAPI?$zipArray['RateState']:$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL'][0]['TAXRATE'][0]['VALUE']),
			'county'=>floatval($insourceAPI?$zipArray['RateCounty']:$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL'][1]['TAXRATE'][0]['VALUE']),
			'city'=>floatval($insourceAPI?$zipArray['RateCity']:$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL'][2]['TAXRATE'][0]['VALUE']),
			'special'=>floatval($insourceAPI?$zipArray['RateSpecialDistrict']:$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL'][3]['TAXRATE'][0]['VALUE'])
		);
		//4-13-22 - retrieve sale tax breakdown jurisdiction values by repeat loop to catch any potential position change in the future - this will update position based values retrieved above (also needed for insource media API version)
		if(!$insourceAPI&&$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL']){
			foreach($zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL'] as $rt){ 
			#$rCt=count($zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL']);
			#if(!$rCt||$rCt>10){$rCt=4;}
			#for($r=0;$r<=($rCt-1);$r++){
				#$rt=$zipArray['Z2TLOOKUP'][0]['ADDRESSINFO'][0]['ADDRESSES'][0]['ADDRESS'][0]['SALESTAX'][0]['RATEINFO'][0]['RATEDETAILS'][0]['RATEDETAIL'][$r];
				#error_log(strtolower($rt['JURISDICTIONLEVEL'][0]['VALUE']).', '.$rt['TAXRATE'][0]['VALUE']);
				$_SESSION[$cCart]['salesTaxBreakdown'][strtolower($rt['JURISDICTIONLEVEL'][0]['VALUE'])]=$rt['TAXRATE'][0]['VALUE'];
			}
		}
		#errorLogArray($_SESSION[$cCart]['salesTaxBreakdown']);
		//save the new sales tax rate to the cart
		$_SESSION[$cCart]['salesTaxRate']=$zipRet/100;
		#error_log($_SESSION[$cCart]['salesTaxRate']);
		//if only applying city sales tax to shipping destinations remaining in the same zip code as the source, then remove the city sales tax from all other destinations
		if($_SESSION['masterPrefs']['cityTaxLocalOnly'] && $_SESSION['masterPrefs']['shipFromZip'] && ($_SESSION['masterPrefs']['shipFromZip'] != $zipCk)){
			$_SESSION[$cCart]['salesTaxRate']=($_SESSION[$cCart]['salesTaxBreakdown']['state']+$_SESSION[$cCart]['salesTaxBreakdown']['county'])/100;
		}
		//8-19-21 - also save the zip code used to calculate the current tax so we don't rerun this call if the value has already been retrieved
		$_SESSION[$cCart]['curZip2Tax']=$zipCk;
		#error_log($_SESSION[$cCart]['salesTaxRate']);
		#ob_start(); print_r($_SESSION[$cCart]['salesTaxBreakdown']); $tmp=ob_get_clean(); error_log('sales tax breakdown: '.$tmp);
		#//update the actual sales tax as well if a salesTaxableValue is available - NOTE: this will be handled in the estore-updateTotals script
		##if($_SESSION[$cCart]['salesTaxableValue']){$_SESSION[$cCart]['salesTax']=number_format($_SESSION[$cCart]['salesTaxableValue']*$_SESSION[$cCart]['salesTaxRate'],2,'.','');}
		#errorLogArray($_SESSION[$cCart]);
	}
}
#error_log('zipRet: '.$zipRet);

//if there was an error or no value returned, send an admin alert email - if zipRet==0, this is NOT considered an error
if(strpos(strval($zipRet),'Error')===0||(!$zipRet&&$zipRet!==0)){#error_log('send error message');
	$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Zip2Tax Lookup Error - ".date("n/j/y g:ia");
	$GLOBALS['Message']="The ".$_SERVER['HTTP_HOST']." Zip2Tax lookup failed.\nThe following error was returned:\n----------------------\n".($zipRet?$zipRet:'No Sales Tax value returned').
	"\n----------------------\nZip Provided: ".$zipCk."\n----------------------\nLookup Type: ".($inlineZipCk?'inline':'request');
	if($_SESSION['usract']['eAdd']){$GLOBALS['Message'].="\n----------------------\nCustomer Email Address: ".decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']);}
	if($_SESSION['usract']['id']){$GLOBALS['Message'].="\n----------------------\nCustomer Account ID: ".$_SESSION['usract']['id'];}
	$GLOBALS['Message'].="\n----------------------\nCustomer IP: ".$_SERVER['REMOTE_ADDR'];
	$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
}
	
//if not being called inline, print out the zipRet string for ajax to pick up
if(!$inlineZipCk){print $zipRet;}

?>