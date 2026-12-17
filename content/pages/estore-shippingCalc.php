<?php
#error_log('running shipping update');

$cCart=$cCart?$cCart:($isAdmin?'aCart':'cart');

#accessData('setupPrefs','master'); //make sure session store pref data is available - done in _setup.php now

if(!$updateFreeShipOnly){ //ONLY reset if we are NOT just updating free shipping offer
	$_SESSION[$cCart]['shipOpts']=array(); //reset shipping options
	$_SESSION[$cCart]['shipTotal']=0; //reset the shipping total
	$_SESSION[$cCart]['shipOptsError']=""; //rest the error message container
	//set the shipping weight to the cart weight (used to see if cart weight has changed since shipping was calculated) if no weight is available, default to 1
	#$_SESSION[$cCart]['shipWeightTotal']=$_SESSION[$cCart]['cartWeightTotal']?$_SESSION[$cCart]['cartWeightTotal']:1; 
	$_SESSION[$cCart]['shipWeightTotal']=$_SESSION[$cCart]['cartWeightTotal']; 
	if($_SESSION['masterPrefs']['weightUnits']=='lbs' && $_SESSION[$cCart]['shipWeightTotal']<.1){$_SESSION[$cCart]['shipWeightTotal']=.1;}
	if($_SESSION['masterPrefs']['weightUnits']=='oz' && $_SESSION[$cCart]['shipWeightTotal']<1){$_SESSION[$cCart]['shipWeightTotal']=1;}
	
	if(empty($_SESSION[$cCart]['shipSelect'])){$_SESSION[$cCart]['shipSelect']="";} //set the shipSelect value to "" if it is not set
}
//if this order MUST be picked up, set that up here and skip all other shipping options
if($_SESSION[$cCart]['pickupOnly']){
	$_SESSION[$cCart]['shipOpts'][$_SESSION['masterPrefs']['pickupTitle']?$_SESSION['masterPrefs']['pickupTitle']:'Store Pickup']='pickup';
}elseif($_SESSION[$cCart]['itemCount']>0 && $_SESSION[$cCart]['shipping']['zip']){ //only offer shipping options if there is one or more items in the cart AND a destination zip has been entered
		
	//SHIPPING SOURCE/DESINATION VARIABLE SETUP
   $cCodes=selectLists('','countryCodes','','retarray',0);

	$srcName=$_SESSION['masterPrefs']['shipFromName'];
	$srcAddr=$_SESSION['masterPrefs']['shipFromAddress'];
	$srcCity=$_SESSION['masterPrefs']['shipFromCity'];
	$srcState=$_SESSION['masterPrefs']['shipFromState'];
	$srcZip=$_SESSION['masterPrefs']['shipFromZip'];
	$srcCountry="United States"; //assume US as source for now
   $srcCountryCode="US";
	
	$dstName=$_SESSION[$cCart]['shipping']['firstName'].' '.$_SESSION[$cCart]['shipping']['lastName'];
	$dstAddr=$_SESSION[$cCart]['shipping']['address'];
	$dstCity=$_SESSION[$cCart]['shipping']['city'];
	$dstState=$_SESSION[$cCart]['shipping']['state'];
	$dstZip=$_SESSION[$cCart]['shipping']['zip']; #sample canadian zip: "H2Z 1A4"
	$dstCountry=trim($_SESSION[$cCart]['shipping']['country']); #set the basic destination country if available (this may be modified below)
   if(!$dstCountry||$dstCountry=='USA'){$dstCountry='United States';}
   if(strlen($dstCountry)==2){$dstCountry=$cCodes[$dstCountry];} //$dstCountry should always be full name
	$dstCountryCode=array_search($dstCountry,$cCodes);//dstCountryCode should always be 2 letters (dstCountry will now always be full name prior to this check)
   $dstCountryIsUSA=$dstCountryCode=='US'?1:0;
   $canadaLiveShipRating=$dstCountryCode=='CA'&&$_SESSION['masterPrefs']['canadaShippingRates']&&accessData('canadaLiveRateShipping')?1:0;
   
   $offerFreeShip=checkOfferFreeShip($cCart);
	#//if cart allows freeShip, AND all items have freeShip, OR a promocode with free shipping was used, OR the order subtotal (total after promo reduction) is over the free shipping total, prepend free shipping as the first option 
	#//UNLESS the cart session indicates that free shipping cannot be used on the current cart contents
	#$freeShipTitle=$_SESSION['masterPrefs']['freeShipTitle']?$_SESSION['masterPrefs']['freeShipTitle']:'Free Standard Shipping';
	#$freeShipTotal=@floatval($_SESSION['masterPrefs']['freeShipTotal']);
	#$offerFreeShip=$_SESSION[$cCart]['forceFreeShipOpt'] || (!$_SESSION[$cCart]['noFreeShip'] && ($_SESSION['masterPrefs']['freeShipIntOK']=='yes' || $dstCountryIsUSA)
   #&& ($_SESSION[$cCart]['freeShipCt']>=count($_SESSION[$cCart]['items']) || (@$_SESSION[$cCart]['promoCode']['useFreeShip']==1 && ($_SESSION[$cCart]['promoCode']['alwaysUsable'] || !$_SESSION[$cCart]['noPromoItems'])) 
   #/* || $_SESSION['cart']['creditCode']['useFreeShip']==1*/ || @$_SESSION[$cCart]['autoPromo']['useFreeShip']==1 || ($freeShipTotal>0 && $_SESSION[$cCart]['subTotal']>=$freeShipTotal)))?1:0;
	
   if($offerFreeShip){if(!$_SESSION[$cCart]['shipOpts'][$offerFreeShip]){$_SESSION[$cCart]['shipOpts']=array_merge(array($offerFreeShip=>'0'),$_SESSION[$cCart]['shipOpts']);}} //free shipping is available, so add it here - MAKE SURE it is the FIRST OPTION
	elseif($updateFreeShipOnly){unset($_SESSION[$cCart]['shipOpts'][$offerFreeShip]);} //if we are ONLY updating the free shipping offer, make SURE it is unset from the ship options array, as the rest of the array will NOT have already been cleared
	#error_log('shipOpts');errorLogArray($_SESSION[$cCart]['shipOpts']);
	//ONLY continue here if we are NOT just updating free shipping offer
	if(!$updateFreeShipOnly){#error_log('not update free ship only');
		//add store pickup option if available - check global availability and item level availability
		$offerPickup=$isAdmin||($_SESSION['masterPrefs']['offerPickup']&&($_SESSION['masterPrefs']['pickupOption']||($_SESSION['masterPrefs']['canadaPickupOption']&&$dstCountryCode=='CA')))?1:0;
		if(!$offerPickup){foreach($_SESSION[$cCart]['items'] as $k => $v){if($v['offerPickup']==1){$offerPickup=1;break;}}}
		if($offerPickup){$_SESSION[$cCart]['shipOpts'][$_SESSION['masterPrefs']['pickupTitle']?$_SESSION['masterPrefs']['pickupTitle']:'Store Pickup']='pickup';} 
		//grab paid shipping options - starting with table rate if required - NOTE THAT THESE SHIPPING TYPES ARE MUTUALLY EXCLUSIVE, so only one type will be active
		if(accessData('tableRateShipping') && $dstZip && !$canadaLiveShipRating){ //setup table rate options
			#############################
			### TABLE RATE SETUP CODE ###
			#############################
		}elseif(accessData('flatRateShipping') && $dstZip && !$canadaLiveShipRating){ //setup flat rate options
			if(accessData('flatRateDeliveryEstimates')){
				//setup delivery estimation variables
				$ordTime=time(); # WED 12/7 TEST TIME - remove the 39600 to show after cutoff - $ordTime=(1481506153-(39600)-(86400*4));
				#$ordTime=strtotime('12/29/18 17:53');
				$ordEndTimeCk = strtotime('+4 weeks', $ordTime); //check dates up to 4 weeks out (way longer than we'd need)
				$ordNoShipDates=array();
				//add today to the ordNoShipDates array if we're past the cutoff time  - we're still basing the exclude dates on ordStartDate, but use time() to calculate today's cutoff time
				#error_log($ordTime.' - '.strtotime($_SESSION['masterPrefs']['flatShipCutoff'],strtotime(date('n/j/y',$ordTime))));
				if($_SESSION['masterPrefs']['flatShipCutoff'] && $ordTime > strtotime($_SESSION['masterPrefs']['flatShipCutoff'],strtotime(date('n/j/y',$ordTime)))){#error_log('add!');
					$ordNoShipDates[]=date("n/j/y",$ordTime);
					#error_log('exclude setup today: '.date("n/j/y",$ordTime));
				} 
				//setup saturday exclusions if needed 
				if($_SESSION['masterPrefs']['flatShipWeekends']=='no'){
					for($i = strtotime('Saturday', $ordTime); $i <= $ordEndTimeCk; $i = strtotime('+1 week', $i)){
						$ordNoShipDates[]=date("n/j/y",$i);
						#error_log('exclude setup saturday: '.date("l n/j/y",$i));
					}			
				}
				//always exclude sundays
				for($i = strtotime('Sunday', $ordTime); $i <= $ordEndTimeCk; $i = strtotime('+1 week', $i)){
					$ordNoShipDates[]=date("n/j/y",$i);
					#error_log('exclude setup sunday: '.date("l n/j/y",$i));
				}	
				//check for any extra dates in the current timeframe that are being skipped (due to holidays, etc)
				if($_SESSION['masterPrefs']['flatShipExcludeDates']){
					$exDs=explode(',',$_SESSION['masterPrefs']['flatShipExcludeDates']);
					foreach($exDs as $exD){
						$exD=trim($exD);
						$exD=explode(' ',$exD);
						foreach($exD as $exDt){
							$exDt=date("n/j",strtotime(trim($exDt))); //make sure this date is only month/day so we can set it for the current year AND next year
							$ordNoShipDates[]=$exDt.'/'.date("y");
							$ordNoShipDates[]=$exDt.'/'.date("y",strtotime('+1 year'));
							#error_log('exclude setup holiday: '.$exDt.'/'.date("y").', '.$exDt.'/'.date("y",strtotime('+1 year')));
						}
					}
				}
				//now sort the no ship dates - converting them to timestamps for sorting and back to dates
				$ordNoShipDatesTmp=array();
				foreach($ordNoShipDates as $t){$ordNoShipDatesTmp[]=strtotime($t);}
				sort($ordNoShipDatesTmp); $ordNoShipDates=array_unique($ordNoShipDatesTmp);
				#foreach($ordNoShipDates as $t){error_log(date("n/j/y",$t));}
			}
			#error_log('flat rates, dstCountry: '.$dstCountry);
			$flatOptCt=0;
			$flatOpts=explode("\n",$_SESSION['masterPrefs']['flatShipRates']);
			//7-14-21 added Canada flat rate options for HODAG
			if($dstCountryCode=='CA' && $_SESSION['masterPrefs']['canadaShipping'] && $_SESSION['masterPrefs']['canadaShippingRates'] && $_SESSION['masterPrefs']['flatShipRatesCanada']){
				$flatOpts=explode("\n",$_SESSION['masterPrefs']['flatShipRatesCanada']);
			//11-11-21 added international flat rate options for DBH
			}elseif($dstCountryCode!='US' && $_SESSION['masterPrefs']['globalShipping'] && $_SESSION['masterPrefs']['globalShippingRates'] && $_SESSION['masterPrefs']['flatShipRatesInt']){ 
				$flatOpts=explode("\n",$_SESSION['masterPrefs']['flatShipRatesInt']);
				//1-20-22 adding country specific flat rate options for DBH
				if($_SESSION['masterPrefs']['flatShipRatesPerCountry']){
               $ctryFound=0; $flatOptsCtry=explode("\n",$_SESSION['masterPrefs']['flatShipRatesPerCountry']);
               foreach($flatOptsCtry as $flOpt){
                  if(strpos($flOpt,$dstCountryCode.'|')===0){
                     $flOpt=substr($flOpt,3);#error_log($flOpt);
                     if(!$ctryFound){$flatOpts=array();$ctryFound=1;}
                     $flatOpts[]=$flOpt;
                  }
               }
				}
			}
			foreach($flatOpts as $flatOpt){
				$flatOpt=explode("=",trim($flatOpt)); //trim here removes possible \r prefix/suffix
				if(count($flatOpt)>1 && $flatOpt[0]!=''){$flatOptCt++;
					//split the flat rate title into components separated by the pipe character. possible components are -> title | transit days for this option | shipping code (zubaz DA ship code)
					$flatOptData=explode('|',$flatOpt[0]);
					$shipOptTitle=$flatOptData[0];
					//estimate delivery date if requested - using setup data from above
					if(count($flatOptData)>0 && intval($flatOptData[1])>0 && accessData('flatRateDeliveryEstimates')){
						//first setup datespan for delivery at the current speed assuming every day including today is a shipping day
						$ordShipDate=strtotime(date("n/j/y",$ordTime)); //ship date should be first second of order time day
						$ordArriveDate=$ordShipDate+(intval($flatOptData[1])*86400)+86399; //arrive date should be last second of arrival day
						//check for date exclusions
						foreach($ordNoShipDates as $excludeDate){#error_log($excludeDate.' - '.date("l n/j/y",$excludeDate));
							if($excludeDate>=$ordShipDate && $excludeDate<=$ordArriveDate){
								#error_log($excludeDate.' - '.date("l n/j/y",$excludeDate));
								$ordArriveDate+=86400;
							}
						}
						//now add the estimated delivery date to the option title
						$shipOptTitle.=' ('.($_SESSION['masterPrefs']['flatShipDeliveryPrefix']?$_SESSION['masterPrefs']['flatShipDeliveryPrefix'].' ':'').date("l, n/j",$ordArriveDate).')'; 
					}
					//if anything above basic shipping is restricted for alaska and hawaii, DONT display any additional shipping options
					if($flatOptCt>1 && $_SESSION['masterPrefs']['contiguousOnlyExpressShip'] && $dstCountryIsUSA && ($dstState=='HI'||$dstState=='AK')){continue;} //stripos($shipOptTitle,'ground')!==false || stripos($shipOptTitle,'standard')!==false
					//save the option title and cost
					$_SESSION[$cCart]['shipOpts'][$shipOptTitle]=@number_format(floatval($flatOpt[1]),2,'.','');
				}
			}
		//only process live ship quotes if destination zip and order weight values are available
		}elseif((accessData('liveRateShipping')||$canadaLiveShipRating) && $dstZip && @$_SESSION[$cCart]['shipWeightTotal']>0){
			//ORDER PACKAGE VARIABLE SETUP
			//class to hold individual package details for live shipping quotes
			class pkgObj{
				var $title;
				var $lbs;
				var $oz;
				var $lbsOnly;
				var $ozOnly;
				var $length;
				var $width;
				var $height;
				var $value;
				var $pkgCost;
				var $itemMax;
				var $itemCt;
			}
			//setup array to hold all package detail objects and variable to hold packaging upcharge total
			$shipPkgs=array();

         //7-12-24 - add any admin specified pad to the total shipment weight
         $shipWeight=$_SESSION[$cCart]['shipWeightTotal'];
         if(!empty($_SESSION['masterPrefs']['shipPkgWeight'])){$shipWeight+=floatval($_SESSION['masterPrefs']['shipPkgWeight']);}
         #error_log('shipWeight: '.$shipWeight);
			$weightUnits=$_SESSION['masterPrefs']['weightUnits'];
         //either calculate the number, size, and weight of packages to be shipped, OR simply calculate shipping based on total order weight
			if($_SESSION['masterPrefs']['shipCalcPerPkg'] && table_exists('packaging')){
				### SETUP INDIVIDUAL PACKAGING DETAILS CODE - may be different for different sites -> see keepsakecanvas for example ###
			}else{
				//create a single package object based only on total cart weight
				$curPkg=new pkgObj();
				//setup weight values in a variety of formats
				$curPkg->title="Online Order - Package 1";
				$curPkg->lbs=$weightUnits=='lbs'?floor($shipWeight):floor($shipWeight/16);
				$curPkg->lbsOnly=$weightUnits=='lbs'?$shipWeight:round(($shipWeight/16),1);
				$curPkg->oz=$weightUnits=='lbs'?(round(($shipWeight-floor($shipWeight))*16)):($shipWeight%16);
				$curPkg->ozOnly=$weightUnits=='lbs'?($shipWeight*16):$shipWeight;
				if($curPkg->lbs==0 && $curPkg->oz==0){$curPkg->oz=$curPkg->ozOnly=1;} //don't allow rounding to remove all weight values - important for very low weight items
				$curPkg->kg=round(floatval($curPkg->ozOnly/16)/2.205,2); //10-26-23 HODAG - add kilogram weight for Canada Post shipping
            //setup other package details
				$curPkg->length=0;
				$curPkg->width=0;
				$curPkg->height=0;
				$curPkg->value=$_SESSION[$cCart]['cartTotal']; //total package value - use entire cart value since we are assumimg only one package for the entire order
				$curPkg->pkgCost=$_SESSION['masterPrefs']['packagingUpcharge']?$_SESSION['masterPrefs']['packagingUpcharge']:0; //additional per-package upcharge for packaging costs
				$shipPkgs[]=$curPkg;
			} #errorLogArray($shipPkgs);
			
			//GET UPS RATES (can have a non-US source country)
			if(accessData("UPS_getRates") && accessData('liveRateShipping') && !$_SESSION[$cCart]['shipOptsError']){
				//include ups rate class
				require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_ship/ups.php"); 
				//reset variables
				$newShipOpts=array(); $freight=0;
				//determine if freight rating is needed, or allowed, for any package over 150lbs - NOTE, this could also factor in length and girth
				//more instructions here: http://www.ups.com/content/us/en/resources/ship/packaging/weight_size.html
				if(accessData('freightEnabled')){foreach($shipPkgs as $curPkg){if($curPkg->lbsOnly>150){$freight=1;break;}}}
				//if using the Uni-Shippers API, process the rate request using the unishipppers script
				if(accessData('UniShippers_active')){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_ship/unishippers.php");}
				else{
					//otherwise, initialize normal UPS rating object
					$ups = new UPS();
					$ups->freight=$freight;
					//set connection data - NOTE that if the total order weight exeeds 150lbs, then we need to get freight rates
					$ups->setServer(accessData("UPS_rates_URL"));
					$ups->setCredentials(accessData("UPS_access"),accessData("UPS_username"),accessData("UPS_pswd"),accessData("UPS_shipper"),
					accessData("UPS_access_freight")?accessData("UPS_access_freight"):accessData("UPS_access"),accessData("UPS_shipper_freight")?accessData("UPS_shipper_freight"):accessData("UPS_shipper"));
					//set shared shipping data
					$ups->setSource($srcCountryCode,$srcZip,$srcState,$srcCity,$srcAddr,$srcName);
					$ups->setDest($dstCountryCode,$dstZip,$dstState,$dstCity,$dstAddr,$dstName);
					//generate shipping rates
					$upsCodeKey=accessData('UPS_codeKey');
					$upsObj=$ups->getRates($shipPkgs,'all',0);
					if(@$upsObj->error){ #error_log('UPS error found');
						//if an error was returned, make note of it here
						$_SESSION[$cCart]['shipOptsError'].=($_SESSION[$cCart]['shipOptsError']?'<br />':'').'UPS: '.$upsObj->error->description;
					}else{
						//add any requested UPS rates to the newShipOpts array
						foreach($upsObj->list as $pObj){
							//only include rates that have been admin specified to be offered - NOTE that we must translate the returned codes into text labels using the upsCodeKey array
							$svcCheck='UPS_'.$pObj->code;
							if($_SESSION['masterPrefs'][$svcCheck] && array_key_exists($pObj->code,$upsCodeKey)){$newShipOpts[(accessData('brandedShipping')?'UPS ':'').$upsCodeKey[$pObj->code]]+=($pObj->rate+$pkg->pkgCost);} //add both the quoted rate AND any packaging cost to the total
						}
					}
				}
				//if no alert was flagged, numerically sort the new shipping options and add them to the shipOpts array
				if(!$_SESSION[$cCart]['shipOptsError']){ 
					asort($newShipOpts,SORT_NUMERIC); $_SESSION[$cCart]['shipOpts']=array_merge($_SESSION[$cCart]['shipOpts'],$newShipOpts); 
				}
			}
			
			//GET USPS RATES (cannot have a non-US source country)
         ### UPDATED 7-14-25 FOR USPS API v3 ###
			if(accessData("USPS_getRates") && accessData('liveRateShipping') && !$_SESSION[$cCart]['shipOptsError']){
				//include usps rate class
				require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_ship/usps_v3.php");
				//reset variables
				$newShipOpts=array(); 
				//setup USPS options array for EITHER domestic or international options, based on admin selected USPS shipping preferences and associated service or class IDs
            /* MEDIA_MAIL is returning the following error:
            "error": {
               "code": "400",
               "message": "Could not find working sku from SSF ingredients",
               "errors": [{"title":"Could not find working sku from SSF ingredients","detail":"","code":"030002"}]
            } */
				if($dstCountryIsUSA){
               $uspsRateOpts=array(
                  #'USPS_DOM_Media_Mail'=>array('svc'=>'MEDIA_MAIL','ttl'=>'Media Parcel','tot'=>0),
                  'USPS_DOM_Standard_Post'=>array('svc'=>'USPS_GROUND_ADVANTAGE','ttl'=>'Standard Ground','tot'=>0),
                  'USPS_DOM_Priority_Mail'=>array('svc'=>'PRIORITY_MAIL','ttl'=>'Priority Mail','tot'=>0),
                  'USPS_DOM_Priority_Mail_Express'=>array('svc'=>'PRIORITY_MAIL_EXPRESS','ttl'=>'Priority Mail Express','tot'=>0)
               );
            }else{
               $uspsRateOpts=array(
                  'USPS_INT_First-Class_International'=>array('svc'=>'FIRST-CLASS_PACKAGE_INTERNATIONAL_SERVICE','ttl'=>'First-Class','tot'=>0),
                  'USPS_INT_Priority_Mail_International'=>array('svc'=>'PRIORITY_MAIL_INTERNATIONAL','ttl'=>'Priority Mail','tot'=>0),
                  'USPS_INT_Priority_Mail_Express_International'=>array('svc'=>'PRIORITY_MAIL_EXPRESS_INTERNATIONAL','ttl'=>'Priority Mail Express','tot'=>0)
               );
            }
				//initialize USPS rating object
				$usps = new USPS();
				//use only priority commercial if selected - NOTE that service selection is ignored in international rating
				$usps->setDestZip($dstZip);
				$usps->setOrigZip($srcZip);
				$usps->setCountry($dstCountryCode);
				//retrieve and combine rates for all packages as needed
            foreach($uspsRateOpts as $rOptKey => $rOptVals){
               if(!empty($_SESSION[$cCart]['shipOptsError'])){break;}
               if(empty($_SESSION['masterPrefs'][$rOptKey])){continue;}
               foreach($shipPkgs as $pkg){
                  $usps->setService($rOptVals['svc']); 
                  $usps->setWeight($pkg->lbs,$pkg->oz);
                  $usps->setLength($pkg->length); 
                  $usps->setWidth($pkg->width); 
                  $usps->setHeight($pkg->height); 
                  #$usps->setMachinable(1); default is true - some packaging situations could cause this to be false - MORE ON THAT HERE: http://forums.oscommerce.com/topic/64990-usps-machinable-vs-non-machinable/
                  #if(!empty($_SESSION['masterPrefs']['USPS_container'])){$usps->setContainer($_SESSION['masterPrefs']['USPS_container']);}//7-13-25 - need to update this, applied to "rateIndicator" in API v2
                  $uspsRet=$usps->getRates(); #errorLogArray($uspsRet);
                  if(!empty($uspsRet['error'])){ //if an error was returned, make note of it and exit the foreach loop
                     $_SESSION[$cCart]['shipOptsError'].=($_SESSION[$cCart]['shipOptsError']?'<br />':'').'USPS: '.$uspsRet['error']; break;
                  }else{ //add any requested USPS rates to the newShipOpts array
                     if(floatval($uspsRet['totalBasePrice']??0)>0){ //make sure some cost value was returned before offering this shipping option
                        $shipOptTitle=(accessData('brandedShipping')?'USPS ':'').$rOptVals['ttl'];
                        $newShipOpts[$shipOptTitle]+=number_format(floatval($uspsRet['totalBasePrice'])+floatval($pkg->pkgCost),2,'.',''); //add both the quoted rate AND any packaging cost to the total
                     }
                  }
					}
				}
				//if no alert was flagged, numerically sort the new shipping options and add them to the shipOpts array
				if(!$_SESSION[$cCart]['shipOptsError']){ 
					asort($newShipOpts,SORT_NUMERIC); $_SESSION[$cCart]['shipOpts']=array_merge($_SESSION[$cCart]['shipOpts'],$newShipOpts); 
				}
			}

			//GET Canada Post RATES (only for Canadian shipping destinations)
			if(accessData("caPost_getRates") && $canadaLiveShipRating && !$_SESSION[$cCart]['shipOptsError']){
				foreach($shipPkgs as $pkg){
               $newShipOpts=array(); $rt='rates'; require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_ship/canada-post.php"); //will populate $cpRates array with shipping options
               if(!$cpRates){$_SESSION[$cCart]['shipOptsError'].='Error: No shipping options returned, please check your address.';}
               else{
                  foreach($cpRates as $rate){ #error_log($rate['dispCode']);
                     if($_SESSION['masterPrefs'][$rate['dispCode']]){ #error_log($pkg->pkgCost.' - '.$rate['priceUSD'].' - '.$rate['priceCAD']);
                        $newShipOpts[$rate['name']]+=$rate['price'.($_SESSION['masterPrefs']['currencyCodeDisp']=='CAD'?'CAD':'USD')]+$pkg->pkgCost;
                     }
                  }
               }
            }#errorLogArray($newShipOpts);
            if(!$newShipOpts){$_SESSION[$cCart]['shipOptsError'].='Error: No shipping options available for this order.';}
            else{asort($newShipOpts,SORT_NUMERIC); $_SESSION[$cCart]['shipOpts']=array_merge($_SESSION[$cCart]['shipOpts'],$newShipOpts);}
         }

			//AFTER OBTAINING DYNAMIC RATES - if there was an error obtaining shipping rates, clear the shipSelect and shipOpts values
			if($_SESSION[$cCart]['shipOptsError'] && !accessData('overrideShipErrors')){#error_log('clear array and show error'); error_log('shipOptsError='.$_SESSION['aCart']['shipOptsError']);
				$_SESSION[$cCart]['shipSelect']=""; $_SESSION[$cCart]['shipOpts']=array();
			}
		}
	}
}

//7-30-21 ADD CUSTOM USER ACCOUNT FLAT RATE OPTIONS if available - GreensWorld - NOTE currently NOT INCLUDING DELIVERY ESTIMATE CODING HERE (see flat rate system above if this needs to be added at some point)
if($_SESSION['masterPrefs']['acctCustomShipOpts'] && $_SESSION['usract'] && $_SESSION['usract']['acctShipOpts']){
	$flatOpts=explode("\n",$_SESSION['usract']['acctShipOpts']);
	foreach($flatOpts as $flatOpt){
		$flatOpt=explode("=",trim($flatOpt)); //trim here removes possible \r prefix/suffix
		if(count($flatOpt)>1 && $flatOpt[0]!=''){
			$_SESSION[$cCart]['shipOpts'][trim($flatOpt[0])]=number_format(floatval($flatOpt[1]),2,'.','');
		}
	}
}

//CALCULATE POSSIBLE SHIPPING DISCOUNTS based on total items in the cart - use the highest available discount - SKIP THIS if only updating free shipping offer
if(!$updateFreeShipOnly && table_exists('_estore_shipping_discounts') && count($_SESSION[$cCart]['shipOpts'])>0){
	@$dRes=processDB('query',"SELECT `discount` FROM `_estore_shipping_discounts` WHERE `items` <= '".$_SESSION[$cCart]['itemCount']."' ORDER BY `items` DESC LIMIT 1");
	if(@processDB('rowCt',$dRes)>0){
		$dRow=processDB('assoc',$dRes); 
		//apply the discount to all quoted rates that have value above zero
		foreach($_SESSION[$cCart]['shipOpts'] as $curOpt=>$curVal){ if(intval($curVal)>0){
			$_SESSION[$cCart]['shipOpts'][$curOpt]=$curVal*(floatval(100-$dRow['discount'])/100);
			if($_SESSION[$cCart]['shipOpts'][$curOpt]<=0){$_SESSION[$cCart]['shipOpts'][$curOpt]=0;} //dont allow rates below $0
		}}
	}
}

#error_log('shipOptsError='.$_SESSION[$cCart]['shipOptsError']); print '<pre>'; print_r($_SESSION[$cCart]); print '</pre>'; exit;
//UPDATE OPTION SELECTION if a shipping type has already been selected, and a matching price option is available, update the shipTotal using the cost entry for the selected shipping type
if($_SESSION[$cCart]['shipSelect'] && count($_SESSION[$cCart]['shipOpts'])>0 && array_key_exists($_SESSION[$cCart]['shipSelect'],$_SESSION[$cCart]['shipOpts'])){
	$_SESSION[$cCart]['shipTotal']=number_format(floatval($_SESSION[$cCart]['shipOpts'][$_SESSION[$cCart]['shipSelect']]),2,'.',''); //number format here because initial value could be a string ('pickup')
}else{
	$_SESSION[$cCart]['shipSelect']=""; //if shipSelect did exist, but the current shipping options dont include it, clear the existing selection
}


?>