<?php
//setup convenience variables used a few places below
$cartContentSetup=strpos($_SERVER['PHP_SELF'],'cart-content')!==false?1:0;
$cartPageSetup=!$cartContentSetup && strpos($_SERVER['REQUEST_URI'],'estore-cart')!==false?1:0;
#error_log('cartPageSetup: '.$cartPageSetup.', cartContentSetup: '.$cartContentSetup.' : '.$_SERVER['REQUEST_URI']);

//unpack variables if this page is called independently
if($cartContentSetup){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//clean possible sent variables (but DONT escape)
	$varList=array('itmID','itmQty','itmAct','itmOpt','itmList','itmNote','itmCatID','itmOptReset','pCode','cCode','ajaxUpdate','newFreq','sessionUpdate');/*,'itmAddlOpt','itmAddlOptTitle'*/
	$varSrc=$_REQUEST['btm']?unserialize(base64_decode($_REQUEST['btm']),['allowed_classes'=>false]):$_REQUEST;
   foreach($varList as $curItem){@$$curItem=checkSlashes($varSrc[$curItem],0,0,0,0,1);/*error_log($curItem.': '.$$curItem);*/}
}

//reset variables
$promoAlert=array(); $rowCt=0; $alert=""; #if(!$sessionUpdate){$alert="";} //don't reset the $alert variable if this is a session update, as the enclosing script may already have an alert

//create a session variable for the cart contents if it doesnt already exist
if(!$_SESSION['cart']){$_SESSION['cart']=array();}
if(!$_SESSION['cart']['items']){$_SESSION['cart']['items']=array();}
if(!$_SESSION['cart']['shipOpts']){$_SESSION['cart']['shipOpts']=array();}
if(!$_SESSION['cart']['shipping']){$_SESSION['cart']['shipping']=array();}
if(!$_SESSION['cart']['billing']){$_SESSION['cart']['billing']=array();}
//set cart user ID and cart session ID separately in case they get blitzed somehow - saw this issue on Zubaz for some reason
if(!$_SESSION['cart']['cartSessID']){$_SESSION['cart']['cartSessID']=createID(20);}
if(!$_SESSION['cart']['uid']){$_SESSION['cart']['uid']=$_SESSION['usract']['id'];}
//reset certain cart variables - these values are reset because they are based on cart contents - SHIPPING will be updated, if needed, in the updateTotals script
$cartVals=array('itemCount','salesTaxableValue','salesTax','cartTotal','discountTotal','taxableTotal','subTotal','orderTotal','cartWeightTotal','shipOrder','noFreeShip','noShipAlaskaHawaii','noShipCanada','noShipGlobal','freeShipCt','pickupOnly'); 
foreach($cartVals as $val){$_SESSION['cart'][$val]=0;}
$_SESSION['cart']['itemTypes']=array();
$_SESSION['cart']['taxableItems']=array();
$_SESSION['cart']['onSaleItems']=array();
$_SESSION['cart']['freeItems']=array();
$_SESSION['cart']['memFreeStreams']=array();
$_SESSION['cart']['noPromoItems']=array();
$_SESSION['cart']['noMemDiscountItems']=array();
$_SESSION['cart']['reorderItems']=array();
$_SESSION['cart']['pmtDelayItems']=array();
$_SESSION['cart']['autoPromo']=array(); //auto promos ARE added based on cart contents - reset everytime cart is updated
if(!$_SESSION['cart']['promoCode']){$_SESSION['cart']['promoCode']=array();} //manual promos ARE NOT added based on cart contents - DONT reset if already existing - any updates will be handled below
$_SESSION['cart']['bulkDiscount']=array(); //bulk discounts ARE added based on cart contents - reset everytime cart is updated
$_SESSION['cart']['promoItemsSaved']=array();
$_SESSION['cart']['altShipItem']="";
$_SESSION['cart']['pmtCurrency']=!empty($_SESSION['masterPrefs']['currencyCodeDisp'])?$_SESSION['masterPrefs']['currencyCodeDisp']:'USD'; //7-5-24 HODAG use currencyCodeDisp value if available - may be CAD if processing Canada orders separately

//process cart item updates if an item ID was provided
if($itmID || $itmList){
	if($itmID){ //process a normal single item update - set intial item identifiers for possible use below as the standard $itmKey and $itmID variable names will be populated with alternate values in the script below 
		$initItmKey=updateItemStart($itmAct,$itmID,$itmQty,$itmOpt,'cart',$itmNote,$itmCatID);
		$initItmID=$itmID; 
	}else{ //if a list was provided, process each item
		$itmList=explode('~',$itmList); 
		foreach($itmList as $curItm){
			$itmVals=explode('|',$curItm); #error_log($itmVals[0].','.$itmVals[1].','.$itmVals[2].','.$itmVals[3].','.$itmVals[4].','.$itmVals[5]);
			updateItemStart($itmVals[0],$itmVals[1],$itmVals[2],$itmVals[3],'cart',($itmVals[4]??''),($itmVals[5]??''));
		}
	}
	//if itmAct=='arr' and a tmpItemData array is available, use the tmp array values as the cart item values and clear the tmp array
	#if($itmAct=='arr' && @$_SESSION['tmpItemData']){$_SESSION['cart']['items'][$itmKey]=$_SESSION['tmpItemData']; unset($_SESSION['tmpItemData']);}
}
//cycle through current cart items - update display and cart values - NOTE that we only bother to run this code IF there are currently items in the cart OR if auto adding a promo code via URL (pcad) - 7-18-22 HODAG
#if(($_SESSION['cart']['items'] && (count($_SESSION['cart']['items'])>0 || $reqVars['pcad']))||$reqVars['ptrl']){
if(count($_SESSION['cart']['items'])>0 || $pCode){ //1-17-25 - allow processing here regardless of item count if either pcad or ptrl values are provided - these are converted to $pCode in enclosing estore.php script
	foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){#errorLogArray($itemVals);
		//if the current item is a promoItem, REMOVE IT - these are ALWAYS updated below (and may not reappear depending on how the cart contents have changed)
		if(strpos($itmKey,'promoItem')===0){
			if(!$itmOptReset || $itmOptReset!=$_SESSION['cart']['items'][$itmKey]['cID']){//DONT save this item to the saved items array IF an opts reset for it has been requested
				$_SESSION['cart']['promoItemsSaved'][$itmKey]=$_SESSION['cart']['items'][$itmKey]; //save the promo item as some parameters may be needed when it is re-added in the promo code eval section (such as sub-options - setup for zubaz)
			}
			unset($_SESSION['cart']['items'][$itmKey]);
		}else{
         //3-12-25 DBH - if this item includes a membership free trial offer, and user is not already subscribed, add offer
			if($cartPageSetup && !empty($itemVals['memTrial']) && empty($_SESSION['usract']['memExpDate'])){ 
            //remove any existing membership trial promo code
            if(!empty($_SESSION['cart']['promoCode']) && $_SESSION['cart']['promoCode']['pType']=='trial'){unset($_SESSION['cart']['promoCode']);}
            //add membership item if not already present in the cart
            if(empty($_SESSION['cart']['items']['itemMembership'])){
               addMembershipToCart($itmAct);
            }else{ //after adding membership, we should loop right back here for the next step adding trial days
               $_SESSION['cart']['items']['itemMembership']['trialOffer']=1;//set values to direct which acceptance overlay to display
               $_SESSION['cart']['items']['itemMembership']['trialDays']=$itemVals['memTrial']; //save trial length with product info
               unset($_SESSION['cart']['items'][$itmKey]['memTrial']); //clear the initial memTrial trigger - only adding this once
            }
         }
         //if this is a streaming item, and this user has free streams, add this stream to the freeItems array
			if($itemVals['itemType']=='stream'&&!$itemVals['nonFreeStream']){ //4-9-20 - added nonFreeStream flag to estore items
				if(@$_SESSION['usract']['memFreeStreams']>0 && count($_SESSION['cart']['memFreeStreams'])<$_SESSION['usract']['memFreeStreams']){
					if(!in_array($itmKey,$_SESSION['cart']['memFreeStreams'])){$_SESSION['cart']['memFreeStreams'][]=$itmKey;}
					$itemVals['itemTotal']=$_SESSION['cart']['items'][$itmKey]['itemTotal']=0;
					$_SESSION['cart']['items'][$itmKey]['memFreeStream']=1;
				}elseif($itemVals['itemTotal']<=0){
					$itemVals['itemTotal']=$_SESSION['cart']['items'][$itmKey]['itemTotal']=number_format($itemVals['qty']*($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price']),2,'.','');
					unset($_SESSION['cart']['items'][$itmKey]['memFreeStream']);
				}
			}
			//reset itemFinalTotal each time through since this will be updated to reflect any bulk or promo discounts added below
			$_SESSION['cart']['items'][$itmKey]['itemFinalTotal']=$itemVals['itemTotal'];
			//set sale item convenience variable
			$saleItem=$itemVals['onSale']&&$itemVals['salePrice']?1:0;
			//update cart total item count
			$_SESSION['cart']['itemCount']+=$itemVals['qty'];
			//update item count and cart cost totals
			$_SESSION['cart']['cartTotal']+=$itemVals['itemTotal']; 
			//if item is taxable, add its value to the taxable total
			if(!$itemVals['noSalesTax']){ 
				$_SESSION['cart']['taxableItems'][]=$itmKey; 
				$_SESSION['cart']['taxableTotal']+=$itemVals['itemTotal'];
			} 
			//if the current item is shippable, setup shipOrder value and increment the cart weight total
			#$shippable=$itemVals['itemType']=='physical' || ($itemVals['itemType']=='multi_type' && !$itemVals['noPhysical']) || ($itemVals['itemType']=='membership' && $itemVals['weight']>0)?1:0; //also set in estore-cart-content 
         $shippable=checkItemShippable($itemVals); //function in estore-content-functions.php
			if(!$_SESSION['masterPrefs']['noShippingOpts'] && !$itemVals['noShip'] && !$itemVals['pickupOnly'] && $shippable){
				$_SESSION['cart']['shipOrder']=1;
				$_SESSION['cart']['cartWeightTotal']+=($itemVals['weight']*$itemVals['qty']);
			}
			//next, if any item is marked as noFreeShip, then disallow free shipping for entire order
			if($itemVals['noFreeShip']){$_SESSION['cart']['noFreeShip']=$itmKey;}
			//note if any item is marked as noShipAlaskaHawaii, noShipCanada of noShipGlobal
			if($itemVals['noShipAlaskaHawaii']){$_SESSION['cart']['noShipAlaskaHawaii']=$itmKey;}
			if($itemVals['noShipCanada']){$_SESSION['cart']['noShipCanada']=$itmKey;}
			if($itemVals['noShipGlobal']){$_SESSION['cart']['noShipGlobal']=$itmKey;}
			//if the current item has either free shipping or no shipping, increment the freeShipCt - if the freeShipCt = count($_SESSION['cart']['items']) in shippingCalc script, then free shipping will be offered
			if(!$itemVals['noFreeShip'] && ($itemVals['freeShip'] || $itemVals['noShip'])){$_SESSION['cart']['freeShipCt']++;}
			//if an item is set to pick-up only, only show pick-up shipping option
			if($itemVals['pickupOnly']){$_SESSION['cart']['pickupOnly']=$itmKey;}
         //if this is a single item auto subscription, add it to the reorderItems
         if($itemVals['pmtFreq']&&$itemVals['pmtFreq']!='na'){$_SESSION['cart']['reorderItems'][]=$itmKey;}
         //if this order has delayed payment items record here - this will FORCE billing inputs for use with delayed payments even if current total is zero
         if($itemVals['pmtDelay']){$_SESSION['cart']['pmtDelayItems'][]=$itmKey;}
			//if an item is set to no-promo, record it in the noPromoItems array
			if($itemVals['noPromo']){$_SESSION['cart']['noPromoItems'][]=$itmKey;}
			//if an item is set to no member discoun, record it in the noMemDiscountItems array
			if($itemVals['noMemDiscount']){$_SESSION['cart']['noMemDiscountItems'][]=$itmKey;}
			//if an item is on sale, record it in the onSaleItems array
			if($saleItem){$_SESSION['cart']['onSaleItems'][]=$itmKey;}
			//update the itemTypes if needed
			if(!in_array($itemVals['itemType'],$_SESSION['cart']['itemTypes'])){$_SESSION['cart']['itemTypes'][]=$itemVals['itemType'];}
			//if an item is marked as altShip, update cart to indicate that an altShip item is present
			if($itemVals['altShipItem']){$_SESSION['cart']['altShipItem']=$itmKey;}
         //3-10-25 DBH - make sure any previously set promo alert is cleared - will be re-added if needed below
         unset($_SESSION['cart']['items'][$itmKey]['promoAlert']); 
		}
	}
	#error_log('initial taxable total='.$_SESSION['cart']['taxableTotal']);
	
	if(!accessData('estoreSelectOnly')||!accessData('estoreSelectHideCost')){ //JSD client white label site
      //CALCULATE ANY BULK DISCOUNTS - NOTE any promo discounts are calculated AFTER bulk discounts ### NOT CURRENTLY SETUP TO HANDLE BULK SHIPPING DISCOUNTS ###
      if($_SESSION['masterPrefs']['bulkCostDiscounts']/*||$_SESSION['masterPrefs']['bulkShipDiscounts']*/){
         //first check for product specific bulk discounts for the current item.  If none available, check for sitewide discounts
         //when matches are found, record the discount ID and the current item's qty added to that discount ID, since different items may be used to change the qty calc total for any specific discount ID
         foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){
            if($itemVals['itemType']!='membership' && !$itemVals['noBulk']){ //continue if the current item is bulk discount eligible
               $itemVals=$_SESSION['cart']['items'][$itmKey];
               $saleItem=$itemVals['onSale']&&$itemVals['salePrice']?1:0;
               //setup discount query options
               $chkOpen="SELECT * FROM `_estore_bulk_discounts` WHERE ";
               $chkProd="`estoreItems` LIKE '%\"item".$itemVals['id']."\";a:%'";
               $chkAll="`estoreItems`='a:0:{}'";
               $chkClose=($saleItem?" AND `regPriceOnly`!='1'":"")." AND `bulkArray`!='' AND `bulkArray`!='a:0:{}' AND `startDate`<='".time()."' AND (`endDate`='0' OR `endDate`>='".time()."') AND `approved`='1'";
               $chkClose.=" ORDER BY `startDate` DESC, `endDate` DESC, `id` DESC LIMIT 1";
               $pcRes=processDB('query',$chkOpen.$chkProd.$chkClose); //check for product specific bulk discounts first
               if(@processDB('rowCt',$pcRes)==0){$pcRes=processDB('query',$chkOpen.$chkAll.$chkClose);} //check for general bulk discounts if no prod specific found
               //if any bulk discount is available, process here
               if(@processDB('rowCt',$pcRes)>0){
                  $pcRow=processDB('assoc',$pcRes); #error_log('item key: '.$itmKey.' uses bulk discount code: '.$pcRow['code']);
                  $dID='d'.$pcRow['id']; //setup an array ID shortcut variable
                  if(!$_SESSION['cart']['bulkDiscount']['c'][$dID]){ //if an entry for this bulk discount does not yet exist in the cart, create it here
                     $_SESSION['cart']['bulkDiscount']['c'][$dID]=array('id'=>$pcRows['id'],'bulkArray'=>unserialize($pcRow['bulkArray'],['allowed_classes'=>false]),'items'=>array(),'qty'=>0,'calcTotal'=>0,'taxableCalcTotal'=>0,'percent'=>0,'value'=>0);
                  }
                  //now update the current discount data array with the current item data
                  $_SESSION['cart']['bulkDiscount']['c'][$dID]['items'][]=$itmKey;
                  $_SESSION['cart']['bulkDiscount']['c'][$dID]['qty']+=$itemVals['qty'];
                  $_SESSION['cart']['bulkDiscount']['c'][$dID]['calcTotal']+=$itemVals['itemTotal'];
                  if(!$itemVals['noSalesTax']){$_SESSION['cart']['bulkDiscount']['c'][$dID]['taxableCalcTotal']+=$itemVals['itemTotal'];}
               }
            }
         }
         //now that we've updated the bulkDiscount array with any applicable item data, calculate the various current bulk discount values
         //note that the bulk array is organized in ascending order, so the discount should also increase as far as possible as the discount qty increases
         if(@is_array($_SESSION['cart']['bulkDiscount']['c'])){
            foreach($_SESSION['cart']['bulkDiscount']['c'] as $dID => $dData){
               foreach($dData['bulkArray'] as $k => $v){ //if the current total quantity of items in the current discount group is the same or higher than some entry in the discount table, record the discount percentage
                  if($v['qty']<=$dData['qty']){$_SESSION['cart']['bulkDiscount']['c'][$dID]['percent']=$v['pDisc'];} 
               }
               //if a matching discount was found for the current discount group, calculate the actual discount values
               if($_SESSION['cart']['bulkDiscount']['c'][$dID]['percent']>0){ 
                  $_SESSION['cart']['bulkDiscount']['available']=1; //set a variable showing that some bulk discount is available - used if there is a promo/bulk discount conflict and the bulk value is set to zero
                  $_SESSION['cart']['bulkDiscount']['c'][$dID]['value']=number_format($_SESSION['cart']['bulkDiscount']['c'][$dID]['calcTotal']*(floatval($_SESSION['cart']['bulkDiscount']['c'][$dID]['percent'])/100),2,'.','');
                  //update the overall bulk discount cost value with the current group value
                  $_SESSION['cart']['bulkDiscount']['value']+=$_SESSION['cart']['bulkDiscount']['c'][$dID]['value'];
                  //reduce the taxableTotal amount by the appropriate bulk discount for taxable only items
                  if($_SESSION['cart']['bulkDiscount']['c'][$dID]['taxableCalcTotal']){
                     $taxableDiscount=number_format($_SESSION['cart']['bulkDiscount']['c'][$dID]['taxableCalcTotal']*(floatval($_SESSION['cart']['bulkDiscount']['c'][$dID]['percent'])/100),2,'.','');
                     $_SESSION['cart']['taxableTotal']-=$taxableDiscount;
                  }
                  //also setup individual item discount values for use in promo calcs and cart table display
                  foreach($dData['items'] as $dItmKey){
                     //also add the current item and its values to an items specific array for use in promo calcs above and cart table display
                     $itemID=$_SESSION['cart']['items'][$dItmKey]['id'];
                     $itemDiscVal=number_format($_SESSION['cart']['items'][$dItmKey]['itemTotal']*(floatval($_SESSION['cart']['bulkDiscount']['c'][$dID]['percent'])/100),2,'.','');
                     $_SESSION['cart']['bulkDiscount']['items'][$dItmKey]=array('blkID'=>$dData['id'],'itmID'=>$itemID,'type'=>'c','percent'=>$_SESSION['cart']['bulkDiscount']['c'][$dID]['percent'],'value'=>$itemDiscVal);
                     $_SESSION['cart']['bulkDiscount']['itemKeys'][]=$dItmKey;
                  }			
               }
               //if a bulkDiscount value exists, set its dollar formatting
               if($_SESSION['cart']['bulkDiscount']['value']>0){$_SESSION['cart']['bulkDiscount']['value']=number_format($_SESSION['cart']['bulkDiscount']['value'],2,'.','');}
            }
         }
      }	
      
      //CHECK FOR REORDER FREQUENCY UPDATES
      if($newFreq){ //if a new payment frequency was selected, update relevant cart values
         //add or remove forced free shipping from the cart if required 
         $_SESSION['cart']['forceFreeShipOpt']=$newFreq!='none'&&$_SESSION['masterPrefs']['freeShipReorders']=='yes'?1:0;
         $updateFreeShipOnly=1; //set variable for use in estore-updateTotals script - only need to update the free shipping value, without refiguring all shipping values
         //update freq cart values
         if($newFreq=='none'){
            unset($_SESSION['cart']['pmtFreqType']);
            unset($_SESSION['cart']['pmtFrequency']);
            unset($_SESSION['cart']['pmtWithdrawal']);
            unset($_SESSION['cart']['pmtFreqEnd']);
         }else{
            $_SESSION['cart']['pmtFrequency']=$newFreq;
            $_SESSION['cart']['pmtFreqType']='reorder';
            $newFreqBits=explode(' ',$newFreq); 
            $interval=intval($newFreqBits[1]); 
            $daysPerInt=strpos($newFreq,'Month')!==false?30:(strpos($newFreq,'Week')!==false?7:1);
            $newWithdrawalTime=time()+($interval*$daysPerInt*24*60*60);
            $_SESSION['cart']['pmtWithdrawal']=date("n/j/y",$newWithdrawalTime);
            $_SESSION['cart']['pmtFreqEnd']=0;
            $pCode='remove'; #PROMO CODES CANNOT be used with recurring orders
         }
      }
      
      //CHECK PROMO CODE AVAILABILITY AND VALIDITY
      $_SESSION['cart']['promoCodeOLD']=0;
      /* if($_SESSION['cart']['items']['itemMembership']){$_SESSION['cart']['promoCode']=array();}else*/
      //if the membership promo was added but the user elected to have it removed in favor of entering a manual code (or no code) setup memDiscountIgnore here
      //NOTE that if a manual code is added after this is removed, and that code is in turn removed, the membership discount will again be active by default
      if($_SESSION['usract']['memActive'] && $_SESSION['usract']['memDiscount']){
         if($pCode=='remove'){$_SESSION['usract']['memDiscountIgnore']=$_SESSION['cart']['promoCode']['code']=='MEMBER DISCOUNT'?1:0;}
         if(!$_SESSION['usract']['memDiscountIgnore']){
            $_SESSION['cart']['promoCode']=array('code'=>'MEMBER DISCOUNT','minPurchase'=>0,'maxValue'=>100000,'type'=>'Percent',
            'amount'=>floatval($_SESSION['usract']['memDiscount']),'value'=>0,'usage'=>'NO LIMIT','shipping'=>0/*,'taxableAmt'=>floatval($pcRow['taxableAmt'])*/);
            unset($pCode);
         }
      }elseif($_SESSION['cart']['promoCode']['code']=='MEMBER DISCOUNT'){ //if a member just logged out, make sure the member promo code is removed too
         $_SESSION['cart']['promoCode']=array(); unset($pCode);
      }
      if($pCode){ //process the new promo code value if one was provided
         if(@$_SESSION['cart']['promoCode']){$_SESSION['cart']['promoCodeOLD']=$_SESSION['cart']['promoCode'];}
         $_SESSION['cart']['promoCode']=array();
         if($pCode!='remove'){
            //force the promoCode to all upper case - that way there will always be a textual match with previous codes in the database, regardless of case
            $pCode=strtoupper(trim(str_replace(" ","",$pCode))); $pcRowCt=0;
            if(!table_exists('_estore_promotions')){
               $promoAlert[]='Sorry, promo codes are currently unavailable.';
            }else{
               @$pcRes=processDB('query',"SELECT * FROM `_estore_promotions` WHERE `code`='".escapeString($pCode)."' AND (`pType`='standard' OR `pType`='trial') LIMIT 1");
               $pcRowCt=@processDB('rowCt',$pcRes);
               //if no standard codes were found, look for multiCodes if available
               if($pcRowCt==0){
                  $pq="SELECT * FROM `_estore_promotions` WHERE (`multiCodes`='".escapeString($pCode)."' OR `multiCodes` LIKE '".escapeString($pCode).",%' OR `multiCodes` LIKE '%, ".escapeString($pCode).",%' OR `multiCodes` LIKE '%, ".escapeString($pCode)."') AND `pType`='multicode' LIMIT 1";
                  @$pcRes=processDB('query',$pq);
                  $pcRowCt=@processDB('rowCt',$pcRes);
               }
            }
            if(count($promoAlert)==0 && $pcRowCt==0){
               $promoAlert[]='Sorry, The promo code <strong>'.$pCode.'</strong> does not exist.';
            }else{
               $pcRow=processDB('assoc',$pcRes);
               $apvCK='approved'.($_SESSION['masterPrefs']['currencyCodeDisp']=='CAD'&&!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])?'CA':'');
               if($pcRow[$apvCK]!=1){$promoAlert[]='Sorry, the promo code <strong>'.$pCode.'</strong> is not available.';}
               //check to see if this promo code is only for members
               if($pcRow['membersOnly'] && !@$_SESSION['usract']['memActive']){
                  $promoAlert[]='Sorry, the promo code <strong>'.$pCode.'</strong> is only available to current members.<br />If you are a member, please <a href="javascript:showPopDiv(\'ac\',\'\',\'acct\',\'overview\');">login</a> to use this promo code.';
               }
               //now, check the effective dates for this code - ADD A DAY TO THE END TIME SO THE CODE IS GOOD THROUGH THE END DAY -- NOTE, endDate should ALREADY BE SET TO END OF DAY IN ADMIN
               $startDate=$pcRow['startDate']; $endDate=$pcRow['endDate']/*+86400*/; $curDate=time();
               if($curDate<$startDate){$promoAlert[]='Sorry, the promo code <strong>'.$pCode.'</strong> is not yet valid.<br />It will be valid beginning '.date("n/j/y",$pcRow['startDate']).'.';}
               if($endDate>86400 && $curDate>$endDate){$promoAlert[]='Sorry, the promo code <strong>'.$pCode.'</strong> is no longer valid.';}
            }
            if(count($promoAlert)==0){
               //if we've made it this far, check to see if this code can be used - referral codes my only be used once per account, promo codes have more possibilities
               switch($pcRow['usage']){
                  case 'Once Per IP Address':
                     if(processDB('queryRowCt',"SELECT `promoCode` FROM `_estore_transactions` WHERE `promoCode`='".escapeString($pCode)."' AND `userIP`='".escapeString($_SERVER['REMOTE_ADDR'])."' LIMIT 1")>0){
                        $promoAlert[]='Sorry, the promo code <strong>'.$pCode.'</strong> is only available for one-time use';
                     }
                  break;
                  case 'Once Per User':
                  case 'Specific Accounts':
                     //user must be logged in to use a once-per-user promo code
                     if(empty($_SESSION['usract']['id'])){
                        $promoAlert[]='Sorry, you must be logged in to use the promo code <strong>'.$pCode.'</strong><div style="padding-top:5px;"><a 
                        class="shopOptBtnGo" href="javascript:void(0);" onclick="showPopDiv(\'ac\',\'\',\'acct\',\'overview\');">&#x00bb; Login'.($pcRow['usage']!='Specific Accounts'?' or create an account':' Now').'</a></div>';
                     }elseif($pcRow['usage']=='Specific Accounts'){ //12-2-24 SMEI
                        $pcAcctIDs=explode(',',$pcRow['usageAcctIDs']); $uFound=0;
                        foreach($pcAcctIDs as $paID){
                           if(intval($paID)==$_SESSION['usract']['id']){$uFound=1;break;}
                        }
                        if($uFound!=1){$promoAlert[]='Sorry, this code is only available for specific accounts';}
                        #}elseif(table_exists('_usracts')){
                     }else{ //if this is meant to be an account restricted code,_usracts MUST exist or an error should be thrown
                        //check to make sure this code has not been previously used by this user
                        $uRow=processDB('queryAssoc',"SELECT `usedPromoCodes` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
                        $usedCodes=explode("|",$uRow['usedPromoCodes']);
                        if(in_array($pCode,$usedCodes)){$promoAlert[]='Sorry, our records indicate that you have already used the promo code <strong>'.$pCode.'</strong>';}
                        #else{$promoAlert[]="NOTE - this code can only be used <strong>one time</strong>.";}
                     }
                  break;
                  case 'Exact Use Count':
                  case 'One Use Only':
                  case 'Once Per Code': //Once Per Code usage is for multiCode promotions
                     @$ckRes=processDB('query',"SELECT `promoCode` FROM `_estore_transactions` WHERE `promoCode`='".escapeString($pCode)."'");
                     if(@processDB('rowCt',$ckRes)>=($pcRow['usage']=='Exact Use Count'?intval($pcRow['usageCt']):1)){$promoAlert[]='Sorry, the promo code <strong>'.$pCode.'</strong> is no longer available';}
                  break;
                  case 'No Limit':
                     //nothing more is needed for no limit codes - doesn't matter by whom or how often this code has been used
                  break;
               }
            }
            //if no promo alerts were thrown at this point, the coupon is valid, so indicate that in the session 
            //NOTE THAT WE DONT CHECK FOR MINIMUM PURCHASE, ITEM OR CATEGORY RESTRICTIONS HERE, SO THE PROMO CODE WILL BE STORED EITHER WAY, BUT JUST NOT NECCESSARILY USED IF THE CART CONTENT DOES NOT MEET REQUIREMENTS
            //this way we catch the need to remove the promocode if the user goes back and removes items from the cart to reduce the total below the promocode threshold
            if(count($promoAlert)==0){
               //check to see if there is an alternate amount that should be used in this promo code
               if($pcRow['amountAlt'] && ($pcRow["endDateAlt"]||$pcRow["startDateAlt"])){
                  $altStartDate=$pcRow['startDateAlt']?$pcRow['startDateAlt']:$pcRow['startDate']; $altEndDate=$pcRow['endDateAlt']/*+86400*/; $curDate=time();
                  if($curDate>=$altStartDate && ($altEndDate<=86400 || $curDate<$altEndDate)){$pcRow['amount']=$pcRow['amountAlt'];}
               }
               //now setup promoCode cart values
               $_SESSION['cart']['promoCode']=array('code'=>$pCode,'minPurchase'=>$pcRow['minPurchase'],'maxValue'=>$pcRow['maxValue'],'type'=>$pcRow['type'],'pType'=>$pcRow['pType'],'amount'=>floatval($pcRow['amount']),'membersOnly'=>intval($pcRow['membersOnly']),
               'calcTotal'=>0,'taxableCalcTotal'=>0,'value'=>0,'usage'=>$pcRow['usage'],'freeItemOffers'=>$pcRow['freeItems'],'freeItems'=>'','notes'=>$pcRow['notes'],'showNotes'=>$pcRow['showNotes'],'trialDays'=>$pcRow['trialDays'],
               'shipping'=>$pcRow['shipping'],'useFreeShip'=>/*!$_SESSION['cart']['noFreeShip']&&$pcRow['shipping']?1:*/0,'regPriceOnly'=>intval($pcRow['regPriceOnly']),'alwaysUsable'=>$pcRow['alwaysUsable'],
               'estoreItems'=>$pcRow['estoreItems']?unserialize($pcRow['estoreItems'],['allowed_classes'=>false]):array(),'assocCats'=>$pcRow['assocCats']?unserialize($pcRow['assocCats'],['allowed_classes'=>false]):array(),'assocSubCatGroups'=>$pcRow['assocSubCatGroups']?unserialize($pcRow['assocSubCatGroups'],['allowed_classes'=>false]):array()
               /*,'taxableAmt'=>floatval($pcRow['taxableAmt'])*/);
            }
         }
      }
      //6-14-23 DBH - CHECK MEMBERSHIP FREE TRIAL OPTIONS - will return immediately if not applicable - 3-11-25 DO NOT run this on ajax operations (add to cart operations for other products)
      if(!$ajaxUpdate){$promoAlert=checkMemFreeTrialOpts($promoAlert,$itmAct);}
       #error_log('itmAct: '.$itmAct); error_log('post checkMemFreeTrialOpts promoAlert: ');errorLogArray($promoAlert);
       
      //CHECK FOR AVAILABLE PROMO CODE DISCOUNT - based on the subTotal - make SURE the subtotal is high enough to have the discount apply - DO NOT RUN THIS for URL added promo codes (pcad & ptrl)
      if($_SESSION["masterPrefs"]['promosActive'] && !empty($_SESSION['cart']['promoCode']['code']) && empty($reqVars['pcad']) && empty($reqVars['ptrl'])){$promoAlert=checkPromoValue('promoCode',$promoAlert);}
      
      //CHECK FOR AVAILABLE AUTO PROMO DISCOUNT - based on the post-promo code and bulk-discount totals, run through any available auto promos and apply the first that fits any of the current cart contents
      //6-13-23 SHOULD this be stopped for membership free trial codes?  that will have no promoCode value. LEAVE IT ACTIVE FOR NOW
      if($_SESSION["masterPrefs"]['promosActive'] && $_SESSION["masterPrefs"]['autoPromosActive']){
         unset($_SESSION['cart']['autoPromo']); //clear any previous autoPromo data
         if(!$_SESSION['cart']['promoCode']['value'] || $_SESSION["masterPrefs"]['autoAndCodePromoOK']=='yes'){ //&& $_SESSION['cart']['promoCode']['type']!='trial'
            $pcQuery="SELECT * FROM `_estore_promotions` WHERE `pType`='automatic'".($_SESSION['cart']['promoCode']['value'] && $_SESSION["masterPrefs"]['noMemAutoAndCodePromo']=='yes'?" AND `membersOnly`!='1'":"").
            " AND `approved".($_SESSION['masterPrefs']['currencyCodeDisp']=='CAD'&&!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])?'CA':'')."`='1' AND `startDate`<='".time()."'".
            ($_SESSION['masterPrefs']['promosProdSpecific'] && $_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals'] && empty($_SESSION['cart']['reorderItems'])?" AND `autoshipReq`=0":"").//1-23-26 DBH
            " AND (`endDate`='0' OR `endDate`>='".time()."') ORDER BY".($_SESSION["masterPrefs"]['memberAutoPriority']=='yes'?" `membersOnly` DESC,":"")." `startDate` DESC, `endDate` DESC, `id` DESC";
            #error_log($pcQuery);

            $pcRes=processDB('query',$pcQuery);
            while($pcRow=processDB('assoc',$pcRes)){#error_log($pcRow['code']);
               if(!$pcRow['membersOnly'] || @$_SESSION['usract']['memActive']){ // continue if this auto promo is NOT for members only OR the current user IS a member
                  //setup the autoPromo cart array with potential promo values - to be used if this auto promo comes back with any value or free items
                  $_SESSION['cart']['autoPromo']=array('code'=>$pcRow['code'],'minPurchase'=>$pcRow['minPurchase'],'maxValue'=>$pcRow['maxValue'],'type'=>$pcRow['type'],'pType'=>$pcRow['pType'],'amount'=>floatval($pcRow['amount']),'membersOnly'=>intval($pcRow['membersOnly']),
                  'calcTotal'=>0,'taxableCalcTotal'=>0,'value'=>0,'usage'=>$pcRow['usage'],'freeItemOffers'=>$pcRow['freeItems'],'freeItems'=>'','notes'=>$pcRow['notes'],'showNotes'=>$pcRow['showNotes'],'trialDays'=>$pcRow['trialDays'],
                  'shipping'=>$pcRow['shipping'],'useFreeShip'=>/*!$_SESSION['cart']['noFreeShip']&&$pcRow['shipping']?1:*/0,'regPriceOnly'=>intval($pcRow['regPriceOnly']),'alwaysUsable'=>$pcRow['alwaysUsable'],
                  'estoreItems'=>$pcRow['estoreItems']?unserialize($pcRow['estoreItems'],['allowed_classes'=>false]):array(),'assocCats'=>$pcRow['assocCats']?unserialize($pcRow['assocCats'],['allowed_classes'=>false]):array()/*,'taxableAmt'=>floatval($pcRow['taxableAmt'])*/);
                  checkPromoValue('autoPromo'); //check for auto promo value
                  //if the current auto promo was able to generate some value, exit the auto promo seach here, otherwise clear the autoPromo cart array so no values are picked up or recorded below (ie, free shipping calc)
                  if($_SESSION['cart']['autoPromo']['value']>0||$_SESSION['cart']['autoPromo']['freeItems']||$_SESSION['cart']['autoPromo']['useFreeShip']){break;}else{$_SESSION['cart']['autoPromo']=array();} 
               }
            }
         }
      }
      
      //UPDATE 'itemFinalTotal' VALUES FOR EACH ITEM IN THE CART - ORDER OF PRECEDENCE - bulk discount, code promo, auto promo
      #$allItemsTotal=0;
      foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){
         $itemTotalDiscount=0;
         //check for bulk discount
         if($_SESSION['cart']['bulkDiscount']['value']>0 && in_array($itmKey,$_SESSION['cart']['bulkDiscount']['itemKeys'])){
            $itemTotalDiscount=$_SESSION['cart']['bulkDiscount']['items'][$itmKey]['value'];
         }
         //check for promo and auto code discounts
         $ckPromos=array('promoCode','autoPromo');
         foreach($ckPromos as $promoRef){
            if($_SESSION['cart'][$promoRef]['value']>0 && in_array($itmKey,$_SESSION['cart'][$promoRef]['itemKeys'])){
               $itemPromoStartVal=$_SESSION['cart']['items'][$itmKey]['itemTotal']-$itemTotalDiscount;
               $itemPromoPercentage=$itemPromoStartVal/$_SESSION['cart'][$promoRef]['calcTotal'];
               $itemTotalDiscount+=($_SESSION['cart'][$promoRef]['value']*$itemPromoPercentage);
               #error_log('itemPromoStartVal: '.$itemPromoStartVal.', itemPromoPercentage: '.$itemPromoPercentage.', itemPromoDiscount: '.$itemPromoDiscount);
            }
         }
         //calculate itemFinalTotal value
         $_SESSION['cart']['items'][$itmKey]['itemFinalTotal']=number_format($_SESSION['cart']['items'][$itmKey]['itemTotal']-$itemTotalDiscount,2,'.','');
         //error_log('itemFinalTotal: $'.$_SESSION['cart']['items'][$itmKey]['itemFinalTotal']);
         #$allItemsTotal+=$_SESSION['cart']['items'][$itmKey]['itemFinalTotal']; //6-13-23 - this value doesn't seem to be used anywhere currently
      }

      //UPDATE OVERALL COST TOTALS
      #if(@$_SESSION['cart']['promoCodeOLD']['shipping'] != @$_SESSION['cart']['promoCode']['shipping']){error_log('here');$updateShip=1;} //update the shipping if the promocode was changed, and it includes free shipping
      unset($_SESSION['cart']['promoCodeOLD']); if($itmAct||$pCode){$updateShip=1;} //if any change was made to the cart content or promo value, force update the shipping data
      require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-updateTotals.php");
      
      //if an item adjustment was just made and there is an active user account, also update the cart column of this user account
      if(($itmID || $itmList) && $_SESSION['usract']['id']){@$upRes=processDB('query',"UPDATE `_usracts` SET `cart`='".escapeString(serialize($_SESSION['cart']))."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");}
   } //close JSD estoreSelectOnly check
}

## OUTPUT DISPLAY HTML ##

if(!$sessionUpdate){ //create HTML if NOT an cart session data update only (this may happen as an ajax call, or including this script in a parent script for updating the cart and promo session data only)
   $showCanadaFreeShip=!$_SESSION['masterPrefs']['canadaContentByIP']||!$_SESSION['canadaIP']||$_SESSION['masterPrefs']['canadaFreeShip']?1:0; //10-5-23 HODAG - convenience variable for free ship prompt control below for Canada content
	if(!$ajaxUpdate){ //create cart table layout if this is NOT an ajaxUpdate call
      if($alert){print '<div class="shopPageAlert">'.$alert."</div>";} #show alert if flagged
		#error_log('ajax update, removedItem: '.$GLOBALS['removedItem'].', estoreGoogleTracking: '.accessData('estoreGoogleTracking').', cart-content direct call: '.$cartContentSetup;
		if($cartContentSetup && $GLOBALS['removedItem']){ // 4-8-21 HODAG Google checkout tracking - track product deletion
			$retItms=array('items'=>array('deletedItem'=>$GLOBALS['removedItem'])); #errorLogArray($retItms);
			if(accessData('estoreGoogleTracking')){print gaDataLayerUpdate('cart-remove',$retItms);}
			if(accessData('estoreDataTracking')){estoreDataTrackProcess('cartremove',$GLOBALS['removedItem']);} //12-8-22 NoseJammer
		}

		if(!$_SESSION['cart']['items'] || count($_SESSION['cart']['items'])==0){ #display cart contents - or empty (dont simply exit on empty - we need some javascript below to run to update the top nav with the empty cart info) 
			print '<div id="checkoutContainerNoItems"><h2 class="estoreTitle">'.(accessData('estoreSelectOnly')?'You have no product selections.':'Your shopping cart is empty.').'</h2>'.
         (accessData('estoreSelectOnly')?'':'<p><a href="/estore">Click here to view the online shop &#x00bb;</a></p>').'</div>';
		}else{
			//SETUP CART TABLE DISPLAY
			$tblCols=$_SESSION['masterPrefs']['showInventoryCart']=='yes' && !accessData('estoreSelectOnly')?5:4; 
			$freeShipAvailable=checkFreeShipStatus(); //NOTE - freeShipAvailable is also used to display whether or not free shipping is available at the bottom of the cart
			//check for a free shipping alert
			if($_SESSION['masterPrefs']['freeShipPrompt']=='yes' && $showCanadaFreeShip){
            if($freeShipAvailable==1){if($_SESSION['masterPrefs']['freeShipAcheivedMsg']){print '<div id="shopCartFreeShipAvailable">'.$_SESSION['masterPrefs']['freeShipAcheivedMsg'].'</div>';}}
            elseif($freeShipAvailable!=0){if($_SESSION['masterPrefs']['freeShipRemainMsg'] && strpos($_SESSION['masterPrefs']['freeShipRemainMsg'],'$')!==false){
               print '<div id="shopCartFreeShipRemaining">'.str_replace('$','$'.$freeShipAvailable,$_SESSION['masterPrefs']['freeShipRemainMsg']).'</div>';
            }}
			}

         //8-28-24 - if an item was added directly to the cart via the ?ia GET variable, update the Google Tracking if needed (same call used when added via item detail page ajax add-to-cart below)
         if(!empty($reqVars['ia']) && accessData('estoreGoogleTracking')){
            print gaDataLayerUpdate('cart-add',$_SESSION['cart']['items'][$initItmKey]);
            print gaDataLayerUpdate('checkout',array(),1);
         }

			?>
			<table id="shopCartTable" border="0" cellpadding="0" cellspacing="0" width="100%">
				<thead>
				<tr>
				<td align="left" valign="middle" colspan="2"><?php print accessData('estoreSelectOnly')?'Selections':'Item'; ?></td>
				<?php if($_SESSION['masterPrefs']['showInventoryCart']=='yes' && !accessData('estoreSelectOnly')){ ?><td align="center" valign="middle">Status</td><?php } ?>
				<td <?php print accessData('estoreSelectOnly')&&accessData('estoreSelectUserNotes')?'align="left"':'align="center" width="1%"'; ?> valign="middle"><?php 
            print accessData('estoreSelectOnly')&&accessData('estoreSelectUserNotes')?'Notes':'Q<span class="mobileHide">uanti</span>ty'; ?></td>
				<td align="right" valign="middle" width="1%"><?php print accessData('estoreSelectOnly')&&accessData('estoreSelectHideCost')?'Remove':'Cost'; ?></td>
				</tr>
				</thead>
				<tbody>
				<?php 
				$cartRows=array(); #errorLogArray($_SESSION['cart']['items']);
				foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){$cartRows[]=addCartRowHTML($itmKey,$itemVals);} //generate the HTML table row for each item
				#$cartRows=array_reverse($cartRows);
				print implode("\n",$cartRows); unset($cartRows); #error_log('itmAct: '.$itmAct);
            if(!accessData('estoreSelectOnly')||!accessData('estoreSelectHideCost')){ //JSD - not for white label sites
               if($cartContentSetup && empty($GLOBALS['cartOptsReq'])){#error_log('add tracking'); //dont track if option selections are required
                  if(accessData('estoreGoogleTracking')){print gaDataLayerUpdate('cart-update');} #3-18-21 HODAG - ONLY trigger here if some item action was taken, which would change the make up of the products in the cart
                  if(accessData('estoreDataTracking')){estoreDataTrackProcess('cartupdate');} //12-8-22 NoseJammer
               } 
               //show any CART WIDE bulk discount display if a discount is generally available - NOTE that the perc value will only exist if a discount was generated
               //the bulk duscount row will NOT display an alert OR a value if bulk and promo codes cannot be combined AND the there is an auto promo in use WITH a discount value
               #if($_SESSION['cart']['bulkDiscount']['available'] && ($_SESSION['masterPrefs']['bulkAndPromoOK']=='yes' || ($_SESSION['cart']['autoPromo']['value']==0 && !$_SESSION['cart']['autoPromo']['freeItems']))){
               if($_SESSION['cart']['bulkDiscount']['available'] && ($_SESSION['masterPrefs']['bulkAndPromoOK']=='yes' || $_SESSION['cart']['autoPromo']['value']==0)){ ?>
                  <tr class="shopCartBulkTR">
                  <td colspan="<?php print $tblCols-($_SESSION['cart']['bulkDiscount']['value']>0?1:0); ?>" align="right" valign="<?php print $_SESSION['masterPrefs']['cartPromoAlignTop']?'top':'middle'; ?>" id="shopCartPromoTD"><?php
                  #if(($_SESSION['cart']['promoCode']['value']>0 || $_SESSION['cart']['autoPromo']['value']>0) && $_SESSION['masterPrefs']['bulkAndPromoOK']!='yes'){
                  if($_SESSION['cart']['bulkDiscount']['promoBlocked']){ ?>
                     <div id="shopCartBulkAlert"><span>Please Note: </span> Bulk discounts are available, but cannot be combined with a promo discount</div>
                  <?php }else{ ?>
                     <span id="shopCartBulkTitle">Bulk Discount Total:</span>
                  <?php } ?></td>
                  <?php if($_SESSION['cart']['bulkDiscount']['value']>0){ ?>
                  <td align="right" valign="middle" class="shopCartPromoValue"><?php 
                     print $_SESSION['cart']['bulkDiscount']['value']>0?'- $'.number_format($_SESSION['cart']['bulkDiscount']['value'],2,'.',','):'&nbsp;'; ?></td>
                  </tr>
               <?php } } 
               #######################################
               //show merchandise credit input if allowed 
               ##### UPDATE THIS CODE - IMPLEMENTED IN SHEER ADDICTION JEWELERY #####
               /*if($_SESSION['masterPrefs']['promosActive'] && $_SESSION['masterPrefs']['creditPromosActive']){ ?>
                     <tr class="shopCartCreditTR">
                  <td colspan="<?php print @$_SESSION['cart']['creditCode']['value']>0?$tblCols-1:$tblCols; ?>" align="right" valign="middle" class="bold" id="shopCartCreditTD">
                     <form name="promoCreditForm" id="promoCreditForm" style="margin:0px;padding:0px;" onsubmit="updateCart('<?php print @!$_SESSION['cart']['creditCode']['code']?'codeAdd':'codeRemove'; ?>','c');return false;">
                        <?php 
                        if(@!$_SESSION['cart']['creditCode']['code']){
                           print '<a id="cCodeApply" href="javascript:void(0)" onclick="updateCart(\'codeAdd\',\'c\');" class="shopOptBtnLive" 
                           onmouseover="$(this).addClass(\'shopOptBtnHover\');" onmouseout="$(this).removeClass(\'shopOptBtnHover\');"
                           style="visibility:hidden;float:right;">Click to Apply</a>';
                        }else{
                           print '<a id="cCodeApply" href="javascript:void(0)" onclick="updateCart(\'codeRemove\',\'c\');" class="shopOptBtnLive" style="float:right;"
                           onmouseover="$(this).addClass(\'shopOptBtnHover\');" onmouseout="$(this).removeClass(\'shopOptBtnHover\');">Click to Remove</a>';
                        }
                        if(!$_SESSION['cart']['creditCode']['code']){ ?>
                           <span style="float:right;">Enter Merchandise Credit Code: &nbsp;<input type="text" name="cCode" id="cCode" value="<?php if(@$_SESSION['cart']['creditCode']['code']){print $_SESSION['cart']['creditCode']['code'];} ?>"
                           style="width:100px;margin:0px;margin-right:8px;" onkeyup="enteringCode('c');" /><input type="hidden" name="cCodeSaved" id="cCodeSaved" value="<?php print @$_SESSION['cart']['creditCode']['code']; ?>" /></span>
                        <?php }else{ ?>
                           <span style="float:right;margin-right:10px;margin-top:3px;">Credit Code: &nbsp;<?php print $_SESSION['cart']['creditCode']['code']; ?></span>
                        <?php }
                        if(count($creditAlert)>0){print '<div id="shopCartCreditAlert" style="clear:both;">'.implode('<br />',$creditAlert).'</div>';} ?>
                     </form>
                  </td>
                  <?php if(@$_SESSION['cart']['creditCode']['value']>0){ ?>
                  <td align="right" valign="middle" class="bold" id="shopCartCreditValue">
                     <!--<span class="alertRed">--><?php if(@$_SESSION['cart']['creditCode']['value']>0){print '-$'.number_format($_SESSION['cart']['creditCode']['value'],2,'.','');} ?><!--</span>-->
                  </td>
                  <?php } ?>
                  </tr>
                  <?php }*/
               #######################################
               //show promo code input if allowed
               if($_SESSION['masterPrefs']['promosActive'] && !$_SESSION['cart']['noPromo']){ 
                  #$promoCols=$_SESSION['cart']['promoCode']['value'] || ($_SESSION['cart']['promoCode']['useFreeShip'] && !$_SESSION['cart']['noFreeShip'])>0?$tblCols-1:$tblCols;
                  $promoCols=$tblCols-1; ?>
                  <tr class="shopCartPromoTR">
                  <td colspan="<?php print $promoCols; ?>" align="right" valign="<?php print $_SESSION['masterPrefs']['cartPromoAlignTop']?'top':'middle'; ?>" id="shopCartPromoTD">
                     <?php 
                     if($_SESSION['cart']['pmtFrequency']){ ?>
                        <div class="shopCartPromoNotice"><span>Please Note: </span> Promo codes <span>cannot</span> be used with automatic reorders</div>
                     <?php }elseif($_SESSION['usract']['memDiscountIgnore'] || !$_SESSION['usract']['memDiscount'] || !$_SESSION['usract']['memActive']){ ?>
                        <form name="promoCodeForm" id="promoCodeForm" style="margin:0px;padding:0px;" onsubmit="updateCart('<?php print @!$_SESSION['cart']['promoCode']['code']?'codeAdd':'codeRemove'; ?>','p');return false;">
                           <?php 
                           if(@$_SESSION['cart']['promoCode']['code']){ ?>
                              <span id="shopCartPromoDisp">Promo Code: &nbsp;<span id="shopCartPromoName"><?php print $_SESSION['cart']['promoCode']['code']; ?></span></span>
                              <a id="shopPromoRemoveBtn" href="javascript:void(0)" onclick="updateCart('codeRemove','p');" class="shopOptBtnLive"
                              onmouseover="$(this).addClass('shopOptBtnHover');" onmouseout="$(this).removeClass('shopOptBtnHover');">Click to Remove</a>
                                    <?php if($_SESSION['masterPrefs']['promosNotesInCart']&&$_SESSION['cart']['promoCode']['notes']&&$_SESSION['cart']['promoCode']['showNotes']){ 
                                 print '<div id="shopCartPromoNotes" style="clear:both;">'.$_SESSION['cart']['promoCode']['notes'].'</div>'; 
                              }elseif($_SESSION['cart']['promoCode']['usage']=='Once Per User'){
                                 print '<div id="shopCartPromoNotes" style="clear:both;">NOTE: This code can only be used <strong>one time</strong></div>';
                              } ?>
                           <?php }else{ ?>
                              <span style="float:right;" class="shopCartPromoInputTitle"><span>Enter </span>Promo Code:<input type="text" name="pCode" id="pCode" value="<?php if(@$_SESSION['cart']['promoCode']['code']){print $_SESSION['cart']['promoCode']['code'];} ?>"
                              onkeyup="enteringCode('p');" /><input type="hidden" name="pCodeSaved" id="pCodeSaved" value="<?php print @$_SESSION['cart']['promoCode']['code']; ?>" /></span>
                              <?php if($_SESSION['masterPrefs']['showCouponNotice'] && count($promoAlert)==0 && !accessData('estoreSelectOnly')){ #show a promo code usage alert if no code has been entered or accepted AND no other promo alert is flagged to show ?>
                              <div id="shopCartPromoNotice" class="shopCartPromoNotice"><span>Please Note: </span> Promo codes <span>cannot</span> be applied after transaction is complete</div> 
                           <?php } 
                           }
                           if(count($promoAlert)>0){print '<div id="shopCartPromoAlert" style="clear:both;">'.implode('<br />',$promoAlert).'</div>';$promoAlertShown=1;} //REPEATED BELOW FOR MEMBER DISCOUNT SITES ?>
                        </form><?php
                     }
                     //show member login/reminder if memberships are active and there is not currently a membership in the cart, and no promo code has already been entered
                     if(accessData('accountMemberships') && accessData('accountMembershipStoreDiscounts') && !$_SESSION['cart']['items']['itemMembership']){ 
                        if(!$_SESSION['usract']['id']||$_SESSION['usract']['memDiscountIgnore']){ //if member is not logged in, show login ?>
                           <?php if($_SESSION['usract']['memDiscountIgnore']){ ?>
                                    <div style="padding-top:10px;" class="shopCartPromoNotice">
                                       <a id="shopPromoRemoveBtn" href="javascript:void(0)" onclick="updateCart('codeRemove','p');" class="shopOptBtnGo"
                              onmouseover="$(this).addClass('shopOptBtnHover');" onmouseout="$(this).removeClass('shopOptBtnHover');">Click Here to use your membership discount</a>
                                       </div>
                                 <?php }else{ ?>
                                    <div style="padding-top:10px;" class="shopCartPromoNotice">
                                          <span>Members, please <a href="javascript:showPopDiv('ac','','acct','login');">sign in</a> to apply your member discount</span>
                                       </div>
                                 <?php if(accessData('accountMembershipLandingPage')){ ?>
                                          <div class="shopCartNonMemberCallout">
                                             Not a member? <a href="<?php print accessData('accountMembershipLandingPage'); ?>">Click here</a> to learn about the benefits of membership
                                       </div>
                                       <?php } }
                        }elseif($_SESSION['usract']['memActive'] && $_SESSION['usract']['memDiscount']){ //if member is logged in and there is a discount, show it ?>
                           <span id="shopCartPromoDisp"><!--<?php #print ($_SESSION['usract']['memTitle']?$_SESSION['usract']['memTitle']:accessData('accountMembershipTitle')); 
                           ?>: &nbsp;--><span id="shopCartPromoName"><?php print $_SESSION['usract']['memDiscount']; ?>% Member Discount</span></span>
                           <a id="shopPromoRemoveBtn" href="javascript:void(0)" onclick="updateCart('codeRemove','p');" class="shopOptBtnLive"
                                 onmouseover="$(this).addClass('shopOptBtnHover');" onmouseout="$(this).removeClass('shopOptBtnHover');">Click to Remove</a><?php 
                        }
                              if(!$promoAlertShown && count($promoAlert)>0){print '<div id="shopCartPromoAlert" style="clear:both;">'.implode('<br />',$promoAlert).'</div>';} //REPEATED ABOVE FOR NON-MEMBER DISCOUNT SITES
                     } ?>
                  </td>
                  <?php if($promoCols<$tblCols){ #if(@$_SESSION['cart']['promoCode']['value']>0 || ($_SESSION['cart']['promoCode']['useFreeShip'] && !$_SESSION['cart']['noFreeShip'])){ ?>
                  <td align="<?php print $_SESSION['cart']['promoCode']['code']?'right':'left'; ?>" valign="<?php print $_SESSION['cart']['promoCode']['code']?'middle':'top'; ?>" 
                     class="shopCartPromo<?php print !$_SESSION['cart']['promoCode']['code']?'No':'';?>Value">
                     <?php 
                     if(!$_SESSION['cart']['promoCode']['code']){ ?>
                        <a id="pCodeApply" href="javascript:void(0)" onclick="updateCart('codeAdd','p');" class="shopOptBtnLive" style="visibility:hidden;" 
                        onmouseover="$(this).addClass('shopOptBtnHover');" onmouseout="$(this).removeClass('shopOptBtnHover');"><span class="shopOptBtnPointer">&#x00bb;</span> Apply<span class="mobileHide"> <!--Promo -->Code</span></span></a><?php 
                     }else{
                        if(@$_SESSION['cart']['promoCode']['value']>0){print '- $'.number_format($_SESSION['cart']['promoCode']['value'],2,'.',',');}
                        /*if($_SESSION['cart']['promoCode']['useFreeShip'] && !$_SESSION['cart']['noFreeShip']){ ?><br /><span>Free Shipping</span><?php }*/
                     }
                     //free shipping can be available globally, with auto promo or code promo
                     if($freeShipAvailable==1&&$showCanadaFreeShip/* || $_SESSION['cart']['promoCode']['useFreeShip']) && !$_SESSION['cart']['noFreeShip']*/){ ?>
                        <div class="shopOptFreeShipNotice"><span>Free Ship<span class="hide420">ping</span></span></div><?php 
                     } ?>
                  </td>
                  <?php } ?>
                  </tr>
               <?php } 
               //show auto promo if a discount value is available
               if(@$_SESSION['cart']['autoPromo']['value']>0){ ?>
                  <tr class="shopCartBulkTR">
                  <td colspan="<?php print $tblCols-1; ?>" align="right" valign="middle" id="shopCartPromoTD">
                     <span id="shopCartBulkTitle">Automatic Discount (<?php print $_SESSION['cart']['autoPromo']['code']; ?>):</span>
                  </td>
                  <td align="right" valign="middle" class="shopCartPromoValue"><?php print $_SESSION['cart']['autoPromo']['value']>0?'-$'.number_format($_SESSION['cart']['autoPromo']['value'],2,'.',','):'&nbsp;'; ?></td>
                  </tr>
               <?php } ?>
				
               <tr class="shopCartSummaryTR">
               <td colspan="<?php print $tblCols-1; ?>" align="right" valign="middle" style="padding-right:5px;text-align:right;border-right:none;"><span class="shopCartSubtotal">Subtotal:</span></td>
               <td align="right" valign="middle" style="white-space:nowrap;border-left:none;"><span class="shopCartSubtotalPrice">$<?php print number_format($_SESSION['cart']['subTotal'],2,'.',',').
               ($_SESSION['masterPrefs']['currencyCodeDisp']?'<span class="shopCartCurrencyCode">'.$_SESSION['masterPrefs']['currencyCodeDisp'].'</span>':''); ?></span></td>
               </tr>
               
               <tr class="shopCartSubtotalDisclaimerTR">
               <td colspan="<?php print $tblCols; ?>" align="right" valign="middle"><?php 
               $btmNotice=""; if(!$_SESSION['masterPrefs']['noSalesTaxOpts']){$btmNotice.='tax';} #error_log('freeShipAvailable: '.$freeShipAvailable);
               $btmNotice.=$freeShipAvailable==1/* || ($_SESSION['cart']['promoCode']['useFreeShip'] && !$_SESSION['cart']['noFreeShip'])*/?'':($btmNotice?' &amp;':'').' shipping'; //NOTE $freeShipAvailable is set at top of checkout table
               print $btmNotice?'Excludes '.$btmNotice:''; 
               ?></td>
               </tr>
            <?php } //close estoreSelectOnly check ?>
            </tbody>
				<tfoot>
				</tfoot>
			</table>
			<div style="clear:both;"></div>
			<?php 
			if(!accessData('estoreSelectOnly')){ //JSD - not for white label sites
            //offer global auto re-order options if available - must have credit card and/or eft transaction types available
            if(accessData('pmtFreqActive') && accessData('pmtFreqWholeOrder') && accessData('txnUserAccts') && (in_array('cc',accessData('paymentOptions')) || in_array('eft',accessData('paymentOptions')))){ ?>
               <div id="shopCartReorderOpts">
                  Setup Automatic Reording: <select id="pmtFrequency" name="pmtFrequency" onchange="updateCart('autoReorder');"><option value="none">-- No Auto Reorder --</option>
                  <?php $freqOpts=accessData('pmtFreqOpts');
                  foreach($freqOpts as $val=>$ttl){if($val!='One-Time'){ //for min/max situations, the pmtFrequency value will match the title, NOT the value
                     print '<option value="'.$val.'"'.($_SESSION['cart']['pmtFrequency']==$val/*||$_SESSION['cart']['pmtFrequency']==$ttl*/?' selected':'').'>'.$ttl.'</option>';
                  }} ?>
                  </select>
               </div>
            <?php } 
         } //close estoreSelectOnly check ?>
			<div id="shopCartNavBtnsContainer">
				<div id="shopCartNavBtns" class="shopNavBtnsDiv">
               <?php 
               #if(!empty($GLOBALS['cartOptsReq']) && !empty($_SESSION['masterPrefs']['cartOptsReqBlockCheckoutBtns'])){ //7-22-24 HIDE checkout buttons if an option selection in the cart is needed (setup for hodag, but not used)
               #   print '<div id="shopCartOptionsReqAlert">'.$GLOBALS['cartOptsReq'].'</div>';
               #}else
               if(accessData('estoreSelectOnly')){ //7-2-25 - store selection only system updates for DRP site
                  if(!empty(accessData('estoreSelectSubmitText'))){
                     print '<div id="shopCartNavSelectOnlyTitle"><div>'.accessData('estoreSelectSubmitText').'</div></div>';
                  }
                  $emBtnTitle=!empty(accessData('estoreSelectSubmitBtn'))?accessData('estoreSelectSubmitBtn'):'Email My Selections';
                  if(accessData('estoreSelectType')=='designs'){ ?>
						   <a href="javascript:void(0);" onclick="emailDesignSelections();" class="shopBtn1 shopBtnSubmitSelections"><?php print $emBtnTitle; ?> <span class="shopBtnArrows"> &#x00bb;</span></a>
                  <?php }else{ ?>
						   <a href="javascript:void(0);" onclick="emailProductSelections();" class="shopBtn1 shopBtnSubmitSelections"><?php print $emBtnTitle; ?> <span class="shopBtnArrows"> &#x00bb;</span></a>
                  <?php }
				   }else{ ?>
                	<a href="javascript:cartNav('shop');" class="shopBtn2 cssBtnBack" style="margin-left:0px;"><span class="shopBtnArrows">&#x2039;</span> Back <span class="hide320 hide420">To Shop</span></a>
                  <?php #setup appropriate next step link for the checkout process - show user account login if needed
                  /*if(accessData('txnUserAccts') && !@$_SESSION['usract']['id']){$goLnk="acct";} <- THIS IS NOW HANDLED VIA JAVASCRIPT IN THE CARTNAV() FUNCTION, ESTORE.JS SCRIPT
                  else*/if(accessData('checkoutType')=='pp'){$goLnk="ppcheckout";}
                  elseif(!$_SESSION['cart']['shipOrder']){$goLnk="billing";}
                  else{$goLnk="shipping";}
                  ?>
                  <a href="javascript:void(0);" onclick="cartNav('<?php print $goLnk; ?>','init');" class="shopBtn1" id="shopCartCheckoutBtn"><?php 
                  print '<span class="hide320 hide420">'.(in_array('ppxpress',accessData('paymentOptions'))?'Secure':'Secure').'</span>'; ?> Checkout <span class="shopBtnArrows">&#x203a;</span></a><?php 
                  if(in_array('ppxpress',accessData('paymentOptions'))){ ?><span id="shopCartNavPPxpress"><span id="shopCartNavOrTxt">- or -</span><?php if(!$_SESSION['cart']['pmtFrequency']){ ?><img  align="top"
                     class="handCursor mouseTogOpacity" id="cart_ppxpress_btn" onclick="cartNav('ppxpress');" src="/_images/estore/paypal-express-checkout.png" alt="PayPal Express Checkout" /><?php }
                  else{ ?><img align="top" id="cart_ppxpress_btn_disabled" onclick="alert('Sorry, PayPal Express checkout is unavailable when automatic reordering is selected');" 
                     src="/_images/estore/paypal-express-checkout-disabled.png" alt="PayPal Express Checkout Unavailable"  /><?php } ?></span><?php 
                  }
                  //9-14-22 Amazon Pay added for Moore sites - NOTE - WE SHOULD RE-RENDER THIS BUTTON ANYTIME THE CART IS UPDATED, SINCE SHIP OPTIONS COULD CHANGE AS WELL AS ESTIMATED COST - not allowed for carts with subscription items
                  if(in_array('amz',accessData('paymentOptions')) && $_SESSION['cart']['subTotal']>0 && (accessData('liveSite') || $_SESSION['showDevSite']) && !$_SESSION['cart']['reorderItems'] && empty($GLOBALS['cartOptsReq'])){ ?>
                     <div id="amazonPayContainerOuter"><span id="amazonPayOr">- or -</span><div id="amazonPayContainer"><span id="AmazonPayButton"></span></div></div>
                     <script src="https://static-na.payments-amazon.com/checkout.js"></script>
                     <script type="text/javascript" charset="utf-8">
                        <?php 
                        $amzShipRestrict='USALL';//default shipping restriction
                        if(!$_SESSION['cart']['shipOrder']){$amzShipRestrict='NOSHIP';}
                        if($_SESSION['masterPrefs']['excludeTerritoryShipping']){$amzShipRestrict='USNOTERR';} //USCONTNOTERR
                        if($_SESSION['masterPrefs']['contiguousOnlyShipping']||$_SESSION['cart']['noShipAlaskaHawaii']){$amzShipRestrict='USCONT';}
                        if($_SESSION['masterPrefs']['canadaShipping']&&!$_SESSION['cart']['noShipCanada']){$amzShipRestrict='USCA';}
                        if($_SESSION['masterPrefs']['globalShipping']&&!$_SESSION['cart']['noShipGlobal']){$amzShipRestrict='GLOBAL';}
                        ?>
                        $.get("/content/includes/_estore/_pmt/amazon/cms_interface.php?rt=startCheckoutSession&arg=<?php print $amzShipRestrict; ?>",{},function(data){//console.log('ajax done');console.log(data);
                           dataJSON=JSON.parse(data);
                           const amazonPayButton = amazon.Pay.renderButton('#AmazonPayButton', {
                              // set checkout environment
                              merchantId: '<?php print accessData('amz_merchID'); ?>',
                              publicKeyId: '<?php print accessData('amz_pubKey'); ?>',
                              ledgerCurrency: 'USD',         
                              // customize the buyer experience
                              checkoutLanguage: 'en_US',
                              productType: '<?php print !$_SESSION['cart']['shipOrder']?'PayOnly':'PayAndShip'; ?>',
                              placement: 'Cart',
                              buttonColor: 'Gold',
                              estimatedOrderAmount: {"amount": "<?php print $_SESSION['cart']['subTotal']; ?>", "currencyCode": "USD"},
                              // configure Create Checkout Session request
                              createCheckoutSessionConfig: {                     
                                 payloadJSON: JSON.stringify(dataJSON['payload']),
                                 signature: dataJSON['signature']
                              }   
                           });
                        });
                     </script>
                  <?php } 
               } // close estoreSelectOnly check ?>
					<input type="hidden" name="cartSessID" id="cartSessID" value="<?php print $_SESSION['cart']['cartSessID']; ?>" />
				</div>
				<div class="shopNavSubmittingDiv">
					<img id="shopReviewSubmitAnim" src="/_images/shared/_loading/circle-arrows.gif" width="16" height="16" alt="submitting" />
					<a href="#" class="shopBtnDead" style="margin-left:0px;">Processing</a>
				</div>
			</div>
        <?php if(!accessData('estoreSelectOnly')){ ?>
			<div id="shopCartRelated">
				<?php include('estore-cart-related.php'); //include site-specific file here for showing cross-sell suggestions ?>
			</div>
         <?php } // close estoreSelectOnly check ?>
	<?php } //close cart content layout setup
	}else{ #error_log('ajaxUpdate continue'); //if this IS an ajaxUpdate, setup ajax return HTML here
      $itmKey=$initItmKey?$initItmKey:$itmKey; //make sure we are referencing the actual initial updated item for ajax feedback display
      $itemVals=$_SESSION['cart']['items'][$itmKey]; #errorLogArray($itemVals); #error_log('itemKey='.$itmKey); ?>
		<div id="shopAddAjaxDiv">
			<?php if($alert){ ?><div id="shopAddAjaxAlert"><?php print str_replace("*","",$alert); ?></div><?php }else{ ?><div id="shopAddAjaxAddedAlert">Item added to your <?php print accessData('estoreSelectOnly')?'selections':'cart'; ?></div><?php }
         if(accessData('estoreGoogleTracking')){print gaDataLayerUpdate('cart-add',array('items'=>array('addItem'=>$itemVals)));} #4-14-22 - GA4 tracking cart addition
         if(accessData('estoreDataTracking')){estoreDataTrackProcess('cartadd',$itemVals);} //12-8-22 NoseJammer
         $saleItem=$itemVals['onSale']&&$itemVals['salePrice']?1:0;
			if($itemVals['myimg_main']){print imageOutput(array('outputFolder'=>'ajaxAdd','src'=>$itemVals['myimg_main'],'format'=>'jpg','output'=>'img',
			'cropToW'=>0,'cropToH'=>0,'fillToSize'=>0,'maxW'=>130,'maxH'=>150,'objID'=>'shopAddAjaxImg','quality'=>$_SESSION['mediaDef']['shopCart']['quality']));}
			print'<div id="shopAddAjaxTitle">'.$itemVals['title'].'</div>';
			if($itemVals['itmOpt']&&$itemVals['optsTitle']){print'<div id="shopAddAjaxOpt">'.$itemVals['optsTitle'].': '.$itemVals['itmOpt'].'</div>';}
         if(!accessData('estoreSelectOnly')){
            print'<div id="shopAddAjax'.($saleItem?'Sale':'').'Price">$'.number_format(($saleItem?$itemVals['salePrice']:$itemVals['price']),2,'.',',').($itemVals['qty']>1?'/ea':'').'</div>';
            print'<div id="shopAddAjaxQty">'.($itemVals['qty']>1?'Total ':'').'Quantity : '.($itemVals['qty']?$itemVals['qty']:1).'</div>'; 
            //show bulk discount alert if available
            if($_SESSION['cart']['bulkDiscount']['items'][$itmKey]['percent'] && $_SESSION['cart']['bulkDiscount']['items'][$itmKey]['value']){
               print'<div id="shopAddAjaxBulkDiscount"><span>'.$_SESSION['cart']['bulkDiscount']['items'][$itmKey]['percent'].'%</span> bulk discount is<br />applied in the subtotal</div>';
            }
         } // close estoreSelectOnly check 
		 	?>
			<div class="shopAddAjaxDivider"></div>
			<span id="shopAddAjaxItems"><?php print $_SESSION['cart']['itemCount'].' item'.(intval($_SESSION['cart']['itemCount'])>1?'s':'').' in your '.(accessData('estoreSelectOnly')?'selections':'cart'); ?></span>
         <?php if(!accessData('estoreSelectOnly')){ ?>
			<span id="shopAddAjaxSubtotal">Subtotal : $<?php print $_SESSION['cart']['subTotal']; ?></span>
         <?php } ?>
			<div class="shopAddAjaxDivider2"></div>
			<?php
			//check for a free shipping alert
			if($_SESSION['masterPrefs']['freeShipPrompt']=='yes' && $showCanadaFreeShip){
            $freeShipAvailable=checkFreeShipStatus();
            if($freeShipAvailable==1){if($_SESSION['masterPrefs']['freeShipAcheivedMsg']){print '<div id="shopAddFreeShipAvailable">'.$_SESSION['masterPrefs']['freeShipAcheivedMsg'].'</div>';}}
            elseif($freeShipAvailable!=0){if($_SESSION['masterPrefs']['freeShipRemainMsg'] && strpos($_SESSION['masterPrefs']['freeShipRemainMsg'],'$')!==false){
               print '<div id="shopAddFreeShipRemaining">'.str_replace('$','$'.$freeShipAvailable,$_SESSION['masterPrefs']['freeShipRemainMsg']).'</div>';
            }}
         }
			?>
			<div id="shopAddAjaxBtns">
				<a href="<?php print accessData('altSiteRootURL')??''; ?>/estore-cart" class="shopBtn1"><span>View <?php print accessData('estoreSelectOnly')?'Selections':'Cart'; ?></span><span></span></a><!--spans added for HODAG arrows - should not interfere with older stores-->
				<a href="javascript:shopAddAjaxClose();" class="shopBtn2">Close</a>
			</div>
			<div style="clear:both;"></div>
		</div>
	<?php } //close ajaxUpdate check 
	## BOTH ajax and non-ajax run the following cart count update javascript - similar action is also done in the account.js script if cart items are re-added after user login ## 
   $itmKey=$initItmKey?$initItmKey:$itmKey; //make sure we are referencing the actual initial updated item for ajax feedback display
   $itemVals=$_SESSION['cart']['items'][$itmKey]; ?>
	<script type="text/javascript">
		//update the cart nav - updating display of shipping, billing, etc, cart nav tabs
		<?php if(!$ajaxUpdate && accessData('checkoutType')=='onsite'){ ?>$("#checkoutNavContainer").load('/content/pages/estore-nav.php');<?php } ?>
		//also update the cart quantity count as needed
		if($(".cart-item-ct").length>0){$(".cart-item-ct").html('<?php 
		if($_SESSION['cart']['itemCount']||$_SESSION['masterPrefs']['shopNavShowEmptyCartCt']){  //NOTE - THIS SHOULD MATCH account.js AND navsetup.php
			print ' <span id="shopAcctCartCtDivider">'.$_SESSION['masterPrefs']['shopNavCartCtDivider'].'</span> '; //NOTE - this is NOT reflected in account.js
			print intval($_SESSION['cart']['itemCount']);
         if(!$_SESSION['masterPrefs']['shopNavHideCartCtText']){
			   print '<span class="shopAcctCartCtSuffix"> item'.($_SESSION['cart']['itemCount']!=1?'s':'').'</span>';
         }
		}
		?>');} 
      <?php if(!$_SESSION['masterPrefs']['shopNavShowEmptyCartCt']){ print'$(".topnav_cart").'.($_SESSION['cart']['itemCount']>0?'remove':'add').'Class("topnav_cart_no_items");';} //also toggle topnav_cart_no_items class if show/hide count is requested ?>
		//also update the item specific cart quantity count as needed
		if($("#shopPopItemCartQty").length>0){$("#shopPopItemCartQty").html("Qty in cart: <?php print $itemVals['qty']; ?>");}
		<?php #set a cart added item number javascript variable for possible tracking code usage - setup for zubaz.com 
		if(($itmID/* || $itmList*/) && ($itmAct=='add'||$itmAct=='update')){ #error_log('itmID: '.$itmID.', itmAct: '.$itmAct.', initItmKey: '.$initItmKey.', itmKey: '.$itmKey); errorLogArray($itemVals); ?>
			var cartAddItemAjax=<?php print $ajaxUpdate?1:0; ?>;
			var cartAddItemAction="<?php print $itmAct; ?>";
			var cartAddItemTitle="<?php print str_replace('"',"",str_replace("\n"," ",str_replace("\r\n"," ",$itemVals['title']))); ?>";
			var cartAddItemOpt="<?php print empty($itemVals['itmOpt'])?'':str_replace('"',"",str_replace("\n"," ",str_replace("\r\n"," ",$itemVals['itmOpt']))); ?>";
			var cartAddItemNum="<?php print !$_SESSION['masterPrefs']['itemNums']?'shop-item-'.$itemVals['id']:($itemVals['itmOptNum']?$itemVals['itmOptNum']:$itemVals['itemNum']); ?>";
			var cartAddItemQty="<?php print $itmQty; ?>";
			var cartAddItemTotalQty="<?php print $itemVals['qty']; ?>";
			var cartAddItemCost=<?php print number_format(($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price']),2,'.',''); ?>;
			var cartAddItemTotalCost=<?php print number_format(($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price'])*$itemVals['qty'],2,'.',''); ?>;
			var cartAddItemCategory="<?php print str_replace('"',"",str_replace("\n"," ",str_replace("\r\n"," ",$itemVals['category']))); ?>";
			var cartAddItemCartTotal=<?php print $_SESSION['cart']['cartTotal']; ?>;
         //4-30-24 MOORE - if facebook pixel store tracking is in use, also run the fbPixelUpdate() function
         if(typeof fbPixelUpdate === 'function'){fbPixelUpdate('AddToCart');};
		<?php } ?>
		//refresh cufon titles if needed
		$(document).ready(function(){if(cufonUsed==1){Cufon.refresh();}});
	</script>
	<?php 
	//include any custom code from the admin if available -$contentBlocks will NOT be available for ajax calls
	if(@$contentBlocks['store-cart-add']['text']){print $contentBlocks['store-cart-add']['text'];} 
	elseif(accessData('setupContentBlocksArray') && @$cbRow=processDB('queryAssoc',("SELECT `text` FROM `_text_blocks` WHERE `block`='store-cart-add' LIMIT 1"))){print $cbRow['text'];} 
} ?>
