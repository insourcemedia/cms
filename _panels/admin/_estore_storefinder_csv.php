<?php ## STORE FINDER CSV FILE UPLOAD PROCESSING ##
## standard CSV columns: name, address, city, state, zip, phone, website, longitude, latitude ##
## possible alts: name, <address>, <country>, phone, website, longitude, latitude, <custom cols> ##
#first make sure this record doesnt already exist if needed
$insertRow=1;

$curPanel='_estore_storefinder';
$showCountry=!empty($_SESSION['sitePanels'][$curPanel]['country'])?1:0; //added for RaceGas 5-10-22
$singleAddress=!empty($_SESSION['sitePanels'][$curPanel]['singleAddress'])?1:0; //added for RaceGas 5-10-22
$address2=!empty($_SESSION['sitePanels'][$curPanel]['address2'])?1:0; //added for Cavcom 6-8-26
$noWebsite=!empty($_SESSION['sitePanels'][$curPanel]['noWebsite'])?1:0; //added for Cavcom 6-8-26
$storeNum=!empty($_SESSION['sitePanels'][$curPanel]['storeNumber'])?1:0; //added for Cavcom 6-15-26
$customCols=!empty($_SESSION['sitePanels'][$curPanel]['customColsCSV'])?1:0; //added for RaceGas 5-10-22

$posAdj1=!$storeNum?-1:0;
$posAdj2=$posAdj1+(!$address2||$singleAddress?-1:0);
$posAdj3=$posAdj1+$posAdj2+($singleAddress?-3:0)+(!$showCountry||$singleAddress?-1:0);
$posAdj4=$posAdj3+($noWebsite?-1:0);

$numPos=0;
$namePos=1+$posAdj1;
$addrPos=2+$posAdj1;
$addrPos2=3+$posAdj1;
$cityPos=4+$posAdj2;
$statePos=5+$posAdj2;
$zipPos=6+$posAdj2;
$countryPos=7+$posAdj2;
$phonePos=8+$posAdj3;
$webPos=9+$posAdj3;
$latPos=10+$posAdj4;
$longPos=11+$posAdj4;
$addColPos=12+$posAdj4;

#error_log('numPos: '.$numPos.', namePos: '.$namePos.', addrPos: '.$addrPos.', addrPos2: '.$addrPos2.', cityPos: '.$cityPos.', statePos: '.$statePos.', zipPos: '.$zipPos.', countryPos: '.$countryPos.', phonePos: '.$phonePos.', webPos: '.$webPos.', latPos: '.$latPos.', longPos: '.$longPos);

$addr=trim($d[$addrPos]); //6-8-26 cavcom - optional second address input
if($address2 && trim($d[$addrPos2])){$addr.=", ".trim($d[$addrPos2]);}

if(!$replaceDB){
	$ckRes=processDB('query',"SELECT `id` FROM `_estore_storefinder` WHERE `name`='".escapeString(trim($d[$namePos]))."' AND `address`='".escapeString($addr)."' LIMIT 1");
	if(processDB('rowCt',$ckRes)>0){$duplicates++;$insertRow=0;}
}

if($insertRow){
	//attempt to populate latitude and longitude if missing AND full address is available
	//getGeoLocation() function added to shared_lib.php on 2-5-21 for NO PAIN site
	if(!empty($_SESSION['sitePanels']['_estore_storefinder']['autoGeocode'])){
		$latLongArgs=array('latitude'=>trim($d[$latPos]),'longitude'=>trim($d[$longPos]));
		if($singleAddress){$latLongArgs['search']=$addr;}
		else{$latLongArgs=array_merge($latLongArgs,array('address'=>$addr,'city'=>trim($d[$cityPos]),'state'=>trim($d[$statePos]),'zip'=>trim($d[$zipPos])));}
		if($showCountry){
         $latLongArgs['country']=trim($d[$countryPos]);
         if(empty($latLongArgs['country'])){$latLongArgs['country']='United States';}
      }
		$latLongRet=getGeoLocation(1,$latLongArgs); //geo location function will skip operation if missing parameters, or lat/long are already available
		$d[$latPos]=$latLongRet['latitude'];
		$d[$longPos]=$latLongRet['longitude'];
	}

	$colNames=(!$storeNum?"":"`number`,")."`name`,`address`,".($singleAddress?"":"`city`,`state`,`zip`,").(!$showCountry?"":"`country`,")."`phone`,".($noWebsite?"":"`website`,")."`latitude`,`longitude`";
	if($customCols){
		foreach($customCols as $cCol){$colNames.=",`".$cCol."`";}
	}

	$qString=(!$storeNum?"":"'".escapeString(trim($d[$numPos]))."',")."'".escapeString(trim($d[$namePos]))."','".escapeString($addr)."',".
   ($singleAddress?"":"'".escapeString(trim($d[$cityPos]))."','".escapeString(trim($d[$statePos]))."','".escapeString(trim($d[$zipPos]))."',").
   (!$showCountry?"":"'".escapeString(!empty(trim($d[$countryPos]))?trim($d[$countryPos]):'United States')."',")."'".escapeString(trim($d[$phonePos]))."',".
	($noWebsite?"":"'".escapeString(trim($d[$webPos]))."',")."'".escapeString(trim($d[$latPos]))."','".escapeString(trim($d[$longPos]))."'";
	if($customCols){
		foreach($customCols as $cCol){$qString.=",'".escapeString(trim($d[$addColPos]))."'";$addColPos++;}
	}
   #error_log("INSERT INTO `_estore_storefinder` (`id`,`approved`,`tStamp`,".$colNames.") VALUES('0','1','".time()."',".$qString.")");exit;
	$res=processDB('query',"INSERT INTO `_estore_storefinder` (`id`,`approved`,`tStamp`,".$colNames.") VALUES('0','1','".time()."',".$qString.")");
	if($res){$added++;}
}
?>