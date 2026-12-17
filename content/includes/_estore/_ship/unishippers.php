<?php
/*
Unishippers PriceLink API functions

Copyright 2007-2009, Unishippers Global Logistics, LLC.

Modification and use of this file is governed by the terms
outlined in the LICENSE file which is included in this
software distribution.

UPS Rate Codes:

For Domestic Shipments:
ND - UPS Next Day Air
ND4 - UPS Next Day Air Saver
ND5 - UPS Next Day Air Early A.M.
SC - UPS 2nd Day Air
SC25 - UPS 2nd Day Air A.M.
SC3 - UPS 3 Day Select
SG - UPS Ground
SGR - UPS Ground (Residential Delivery)
SND � Saturday - UPS Next Day Air
SND5 � Saturday - UPS Next Day Air Early A.M.
SSC � Saturday - UPS 2nd Day Air
ALL - All Domestic Service Levels

For International Shipments:
ZZ1 - Worldwide Express
ZZ2 - Worldwide Expedited
ZZ90 - Worldwide Saver
ZZ11 - Standard (Canada)
ALL - All International Service Levels

*/

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/xmlparser.php");
 
function uniDomesticRequestSetup(
	$userName,
	$userPassword,
	$unishippersCustomerNumber,
	$upsAccountNumber,
	$requestKey,
	$senderState,
	$senderZip,
	$senderCountry,
	$receiverState,
	$receiverZip,
	$receiverCountry,
	$packageType,
	$dimLength,
	$dimWidth,
	$dimHeight,
	$weight,
	$specialServices,
	$serviceType,
	$cod,
	$declaredValue,
	$shipDate)
{
       $output = $output . "<unishippersdomesticraterequest>"
	   . "<username>$userName</username>"
	   . "<password>$userPassword</password>"
	   . "<requestkey>$requestKey</requestkey>"
	   . "<upsaccountnumber>$upsAccountNumber</upsaccountnumber>"
        . "<unishipperscustomernumber>$unishippersCustomerNumber</unishipperscustomernumber>"
        . "<service>$serviceType</service>"
        . "<packagetype>$packageType</packagetype>"
        . "<weight>$weight</weight>"
        . "<length>$dimLength</length>"
        . "<width>$dimWidth</width>"
        . "<height>$dimHeight</height>";
		
		 if($declaredValue > 0.00) {
        	$output = $output . "<declaredvalue>$declaredValue</declaredvalue>";
		}
        
        $output = $output . "<fees>";
		foreach ($specialServices as $specialService) {
		 $output = $output . "<fee>$specialService</fee>";
		}
        $output = $output . "</fees>"
        . "<shipdate>$shipDate</shipdate>";
        
        if($cod > 0.00) {
        	$output = $output . "<cod>$cod</cod>";
		}
        
         $output = $output . "<senderstate>$senderState</senderstate>"
		 . "<senderzip>$senderZip</senderzip>"
        . "<sendercountry>$senderCountry</sendercountry>"
        . "<receiverstate>$receiverState</receiverstate>"
        . "<receivercountry>$receiverCountry</receivercountry>"
        . "<receiverzip>$receiverZip</receiverzip>"
        . "</unishippersdomesticraterequest>";
       
		return $output;
}
	
function uniInternationalRequestSetup(
	$userName,
	$userPassword,
	$unishippersCustomerNumber,
	$upsAccountNumber,
	$requestKey,
	$packageType,
	$dimLength,
	$dimWidth,
	$dimHeight,
	$weight,
	$serviceType,
	$declaredValue,
	$shipDate,
	$senderState,
	$senderZip,
	$senderCountry,
	$receiverState,
	$receiverZip,
	$receiverCountry)
{
	$output = $output . "<unishippersinternationalraterequest>"
		. "<username>$userName</username>"
		. "<password>$userPassword</password>"
		. "<requestkey>$requestKey</requestkey>"
		. "<upsaccountnumber>$upsAccountNumber</upsaccountnumber>"
		. "<unishipperscustomernumber>$unishippersCustomerNumber</unishipperscustomernumber>"
		. "<service>$serviceType</service>"
		. "<packagetype>$packageType</packagetype>"
		. "<weight>$weight</weight>"
		. "<length>$dimLength</length>"
		. "<width>$dimWidth</width>"
		. "<height>$dimHeight</height>";
		
		if($declaredValue > 0.00) {
        	$output = $output . "<declaredvalue>$declaredValue</declaredvalue>";
		}
		
		$output = $output . "<shipdate>$shipDate</shipdate>"
		. "<sendercountry>$senderCountry</sendercountry>"
		. "<senderstate>$senderState</senderstate>"
		. "<senderzip>$senderZip</senderzip>"
		. "<receiverstate>$receiverState</receiverstate>"
        . "<receivercountry>$receiverCountry</receivercountry>"
        . "<receiverzip>$receiverZip</receiverzip>"
		. "</unishippersinternationalraterequest>";
        
        return $output;
}

function uniGetRates($host,$method,$path,$data,$useragent=0) {
    // Supply a default method of GET if the one passed was empty
    if (empty($method)) {
        $method = 'GET';
    }
    $method = strtoupper($method);
    $fp = fsockopen($host, 80);
    if ($method == 'GET') {
        $path .= '?' . $data;
    }
    fputs($fp, "$method $path HTTP/1.1\r\n");
    fputs($fp, "Host: $host\r\n");
    fputs($fp,"Content-type: application/x-www-form- urlencoded\r\n");
    fputs($fp, "Content-length: " . strlen($data) . "\r\n");
    if ($useragent) {
        fputs($fp, "User-Agent: MSIE\r\n");
    }
    fputs($fp, "Connection: close\r\n\r\n");
    if ($method == 'POST') {
        fputs($fp, $data);
    }

    while (!feof($fp)) {
        $buf .= fgets($fp,128);
    }
    fclose($fp);
	#error_log($buf);
	$ats = strstr($buf, '<unishippersdomesticrateresponse>'); //discard opening reply string information
	$ats='<?xml version="1.0" encoding="UTF-8"?>'.$ats; //add the opening XML definition
	$xmlParser = new xmlparse(); //create an xml parser object
	$array = $xmlParser->GetXMLTree($ats); //read response XML into an array
	#$xmlParser->printa($array);exit;
	return $array; //return the XML generated array
}

function uniParseResponse($uniRateResponse=array()){
	global $newShipOpts, $shipPkgsUpcharge, $upsCodeKey, $uniShippersCodeKey;
	//process the returned data- if the rate request failed, show the errors
	if(@$uniRateResponse['UNISHIPPERSDOMESTICRATERESPONSE'][0]['STATUS'][0]['VALUE']!='OK'){
		$_SESSION['cart']['shipOptsError'].=($_SESSION['cart']['shipOptsError']?'<br />':'').'Unable to obtain shipping rates.<br />Please check shipping address information.<br />';
		if(!empty($uniRateResponse['UNISHIPPERSDOMESTICRATERESPONSE'][0]['ERRORS'])){
			foreach($uniRateResponse['UNISHIPPERSDOMESTICRATERESPONSE'][0]['ERRORS'] as $value){
				$_SESSION['cart']['shipOptsError'].=($_SESSION['cart']['shipOptsError']?'<br />':'').$value['ERROR'][0]['VALUE'];
			}
		}
		if(!empty($uniRateResponse['UNISHIPPERSDOMESTICRATERESPONSE'][0]['WARNINGS'])){
			foreach($uniRateResponse['UNISHIPPERSDOMESTICRATERESPONSE'][0]['WARNINGS'] as $value){
				$_SESSION['cart']['shipOptsError'].=($_SESSION['cart']['shipOptsError']?'<br />':'').$value['WARNING'][0]['VALUE'];
			}
		}
	}else{
		//if rates were returned, parse them for display here - NOTE THAT WE ARE IGNORING FEE INFORMATION FOR NOW - TO INTEGRATE FEES, CHECK API DOCS AND ADJUST CODE ACCORDINGLY
		foreach($uniRateResponse['UNISHIPPERSDOMESTICRATERESPONSE'][0]['RATES'][0]['RATE'] as $value){
			$uniRate=$value['TOTAL'][0]['VALUE'];
			$uniCode=$value['SERVICE'][0]['VALUE'];
			#$commitment=$value['RATE'][0]['COMMITMENT'][0]['VALUE'];
			//convert the unishippers code to UPS code to see if this service is available (setup in store prefs)
			@$svcName=$uniShippersCodeKey[$uniCode];
			@$upsCode=array_search($svcName,$upsCodeKey);
			if(@$upsCode && $_SESSION['masterPrefs']['UPS_'.$upsCode]){
				$newShipOpts['UPS '.$svcName]+=($uniRate+$shipPkgsUpcharge); //add both the quoted rate AND any packaging cost to the total
			}
		}
	}
}


//PROCESS UNISHIPPERS RATE REQUESTS
#error_log('using unishippers'); //setup unishippers access variables
$upsCodeKey=accessData('UPS_codeKey');
$uniShippersCodeKey=accessData('UniShippersUPS_codeKey');
$uniUser=accessData('UniShippersAPI_username');
$uniPswd=accessData('UniShippersAPI_pswd');
$uniAcct=accessData('UniShippers_acct');
$upsAcct=accessData('UPS_shipper');
$specialServices = array(); # array('REP');
//we are rating only ONE package via unishippers - so if multiple package requests exist, their data will be combined here, based on total weight, and the largest provided package dimension
$pkgLength=0; $pkgWidth=0; $pkgHeight=0; $pkgWeight=0;
foreach($shipPkgs as $pkg){
	$pkgWeight+=round($pkg->lbsOnly,1);
	if($pkg->length > $pkgLength){$pkgLength=$pkg->length;}
	if($pkg->width > $pkgWidth){$pkgWidth=$pkg->width;}
	if($pkg->height > $pkgHeight){$pkgHeight=$pkg->height;}
}
//round package weight up to the next whole number
$pkgWeight=ceil($pkgWeight);
//setup domestic rate request
if($dstCountryCode=="US"){
	$dRateRequest = uniDomesticRequestSetup($uniUser,$uniPswd,$uniAcct,$upsAcct,"website-rate-request",$srcState,$srcZip,"US",$dstState,$dstZip,$dstCountryCode,"P",$pkgLength,$pkgWidth,$pkgHeight,$pkgWeight,$specialServices,"ALL",0,0,date("Y-m-d"));
}
//get domestic rates
$dRateResponse = uniGetRates('uone-price.unishippers.com', 'post','/price/pricelink',$dRateRequest);
//parse the returned data into the cart session and newShipOpts arrays
uniParseResponse($dRateResponse);
//add international rates if required - if enabled AND destintion country is NOT USA
if(($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $dstCountryCode!="US"){
	//setup international rate request
	$iRateRequest = uniInternationalRequestSetup($uniUser,$uniPswd,$uniAcct,$upsAcct,"website-rate-request","P",$pkgLength,$pkgWidth,$pkgHeight,$pkgWeight,"ALL",0,date("Y-m-d"),$srcState,$srcZip,"US",$dstState,$dstZip,$dstCountryCode);
	//get international rates
	$iRateResponse = uniGetRates('uone-price.unishippers.com', 'post','/price/pricelink',$iRateRequest);
	//parse the returned data into the cart session and newShipOpts arrays
	uniParseResponse($iRateResponse);
}
//NOTE - adding these shipping options or errors to the cart will be handled back in the estore-shippingCalc script







?> 