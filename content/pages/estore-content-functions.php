<?php
## CART/STORE CONTENT PROCESS FUNCTIONS ##

function checkoutStoreLocations($ckArea='billing'){
   ob_start(); ?>
   <tr>
      <td align="right">Search&nbsp;Zip:</td>
      <td align="left"><input type="text" id="schz" class="shopFieldsSM shopFieldsZipSearch" value="" onkeyup="storeLocSearch();" readonly onfocus="this.removeAttribute('readonly');" <?php #onfocus="$(this).val('');" ?> /><select 
      id="schr" class="shopFieldsSM shopFieldsZipSearch" style="margin-right:0px;" onchange="storeLocSearch();"><?php
      $rad=array(5,10,15,20,30,40,50,90);
      foreach($rad as $r){print '<option value="'.$r.'">Within '.$r.' Miles</option>';}
      ?></select>
      </td>
   </tr><tr>
      <td align="right">Store:</td>
      <td align="left">
         <?php
         $stLocs=array();
         $stRes=processDB('query',"SELECT * FROM `_estore_storefinder` WHERE `approved`=1 ORDER BY `name` ASC");
         while($stRow=processDB('assoc',$stRes)){
            $stLocs['_'.$stRow['id']]=$stRow;
            if(empty($stLocs['_'.$stRow['id']]['country'])){$stLocs['_'.$stRow['id']]['country']='United States';}
         }
         ?>
         <input type="hidden" name="store_ID" id="store_ID" value="<?php print $_SESSION['cart']['billing']['store_ID']??""; ?>" />
         <input type="hidden" name="store" id="store" value="<?php print $_SESSION['cart']['billing']['store']??""; ?>" />
         <input type="hidden" name="address" id="address" value="<?php print $_SESSION['cart']['billing']['address']??""; ?>" />
         <input type="hidden" name="address2" id="address2" value="<?php print $_SESSION['cart']['billing']['address2']??""; ?>" />
         <input type="hidden" name="city" id="city" value="<?php print $_SESSION['cart']['billing']['city']??""; ?>" />
         <input type="hidden" name="state" id="state" value="<?php print $_SESSION['cart']['billing']['state']??""; ?>" />
         <input type="hidden" name="zip" id="zip" value="<?php print $_SESSION['cart']['billing']['zip']??""; ?>" />
         <input type="hidden" name="country" id="country" value="<?php print $_SESSION['cart']['billing']['country']??""; ?>" />
         <select name="locations" id="locations" class="shopLocationSelect" onchange="shopLocSelected();"><option value="">-- All Locations --</option></option></select>
         <script>
            curStoreID='<?php print $_SESSION['cart']['billing']['store_ID']??""; ?>';
            locMax=<?php print processDB('rowCt',$stRes); ?>;
            locIDs=<?php print json_encode(array_keys($stLocs)); ?>;
            locData=<?php print json_encode($stLocs); ?>;
            function shopLocSelected(){
               dKey=$("#locations").val(); //console.log(dKey);
               dta=dKey==""?{}:locData[dKey]; //console.log(dta);
               $("#store_ID").val(dKey==""?"":dKey);
               $("#store").val(dKey==""?"":(dta['number']!==undefined?dta['number']+' : ':'')+dta['name']);
               $("#address").val(dKey==""?"":dta['address']);
               $("#city").val(dKey==""?"":dta['city']);
               $("#state").val(dKey==""?"":dta['state']);
               $("#zip").val(dKey==""?"":dta['zip']);
               $("#country").val(dKey==""?"":dta['country']);
            }
            function storeLocSearch(){
               zp=$("#schz").val();//console.log('search: '+zp);
               if(zp==''){storeLocPopulate('all');}
               else if(zp.length>=5){
                  $.get("/_panels/admin/_estore_storefinder.php?ajx=1&rt=search&zp="+zp+"&rd="+$("#schr").val(),{},function(retIDs){
                     if(retIDs.indexOf('Error')!=-1||retIDs.indexOf('Sorry')!=-1){alert(retIDs);retIDs='all';}
                     else{retIDs=JSON.parse(retIDs);}
                     storeLocPopulate(retIDs);
                  });
               }
            }
            function storeLocPopulate(dispIDs){
               $("#locations").empty();
               if(dispIDs=='all'){dispIDs=locIDs;}
               $("#locations").append('<option value="">-- '+(dispIDs.length>=locMax?'All':dispIDs.length)+' Location'+(dispIDs.length!=1?'s':'')+' --</option>');
               for(i in dispIDs){
                  locRef=locData[dispIDs[i]];
                  $("#locations").append('<option value="_'+locRef['id']+'"'+(dispIDs[i]==curStoreID?' selected':'')+'>'+(locRef['number']!==undefined?locRef['number']+' : ':'')+locRef['name']+' - '+locRef['address']+', '+locRef['city']+', '+locRef['state']+' '+locRef['zip']+'</option>');
               }
            }
            storeLocPopulate('all');
         </script>
      </td>
   </tr><?php
   print ob_get_clean();
}

function checkPromoOptions($updateMasterPrefs=0){#error_log('checkPromoOptions');
   if($GLOBALS["estorePrefs"]['promosActive'] && table_exists('_estore_promotions')){
      $GLOBALS["estorePrefs"]['promosLoaded']=1;
      $pQry="SELECT * FROM `_estore_promotions` WHERE `pType`='storewide'".
      ($_SERVER['QUERY_STRING']=='pv'?"":" AND `approved".($GLOBALS["estorePrefs"]['currencyCodeDisp']=='CAD'&&!empty($GLOBALS["estorePrefs"]['canadaSeparateProcessing'])?"CA":"")."`='1'").
      " AND `startDate`<='".time()."' AND (`endDate`='0' OR `endDate`>='".time()."') ORDER BY `startDate` DESC, `endDate` DESC, `id` DESC"; #error_log($pQry);
      $pmRes=processDB('query',$pQry);
      if(processDB('rowCt',$pmRes)>0){
         while($pmRow=processDB('assoc',$pmRes)){#errorLogArray($pmRow);
            $GLOBALS["estorePrefs"]['storewidePromos']['_'.$pmRow['id']]=$pmRow; //save all current storewide promo data for possible use in general sale page and promo page setup - REGARDLESS of amount
            $catPromos=$GLOBALS["estorePrefs"]['promosCatSpecific'] && $GLOBALS["estorePrefs"]['shopCategorized']?1:0;
            $assocCats=$pmRow['assocCats'] && $pmRow['assocCats']!='a:0:{}'?unserialize($pmRow['assocCats'],['allowed_classes'=>false]):array();
            $assocSubCatGroups=/*$GLOBALS['estorePrefs']['shopSubCatGroups'] && */$pmRow['assocSubCatGroups'] && $pmRow['assocSubCatGroups']!='a:0:{}'?unserialize($pmRow['assocSubCatGroups'],['allowed_classes'=>false]):array();
            $assocItems=$pmRow['estoreItems'] && $pmRow['estoreItems']!='a:0:{}'?unserialize($pmRow['estoreItems'],['allowed_classes'=>false]):array();
            if($pmRow['amount']){ //continue if some promo amount was entered
               //use the first result that has no category or product restrictions as the all store sale value
               if(empty($GLOBALS["estorePrefs"]['allSalePerc']) && !$assocCats && !$assocSubCatGroups && !$assocItems){
                  $GLOBALS["estorePrefs"]['allSalePerc']=$pmRow['amount']; #error_log('setupall: '.$pmRow['amount']);
               } 
               //next check for subcat groups 
               if($catPromos && $assocSubCatGroups){
                  $subcatMatchReq=0;
                  $GLOBALS["estorePrefs"]['subcatGroupSalePerc']['_'.$pmRow['id']]=array('amount'=>$pmRow['amount'],'cats'=>array());
                  //add any top level cats if available
                  if($assocCats){$subcatMatchReq++;}
                  foreach($assocCats as $assocCat){
                     $GLOBALS["estorePrefs"]['subcatGroupSalePerc']['_'.$pmRow['id']]['cats'][]=$assocCat['id'];
                  }
                  //add all subcat group acceptable titles per subcat group
                  foreach($assocSubCatGroups as $scK => $scV){
                     if(empty($GLOBALS["estorePrefs"]['subcatGroupSalePerc']['_'.$pmRow['id']]['subcat_'.$scV['id']])){
                        $subcatMatchReq++;
                        $GLOBALS["estorePrefs"]['subcatGroupSalePerc']['_'.$pmRow['id']]['subcat_'.$scV['id']]=array();
                     }
                     $GLOBALS["estorePrefs"]['subcatGroupSalePerc']['_'.$pmRow['id']]['subcat_'.$scV['id']][]=$scV['txt'];
                  }
                  $GLOBALS["estorePrefs"]['subcatGroupSalePerc']['_'.$pmRow['id']]['matchReq']=$subcatMatchReq; //add the total number of cat/subcat matches required for an item to use this subcat group discount
               } 
               //next check for primary categories
               if($catPromos && $assocCats){
                  foreach($assocCats as $assocCat){
                     if(empty($GLOBALS["estorePrefs"]['catSalePerc']['_'.$assocCat['id']])){$GLOBALS["estorePrefs"]['catSalePerc']['_'.$assocCat['id']]=$pmRow['amount'];}
                  }
               } 
               //lastly check for any product specific storewide discounts - this can be IN ADDITION to category level applications
               if($assocItems){#errorLogArray($assocItems);
                  foreach($assocItems as $itmK => $assocItem){
                     if(empty($GLOBALS["estorePrefs"]['itemSalePerc']['_'.$assocItem['id']])){$GLOBALS["estorePrefs"]['itemSalePerc']['_'.$assocItem['id']]=$pmRow['amount'];}
                  }
               }
            }
         }
      }
      if($updateMasterPrefs==1){$_SESSION['masterPrefs']=array_merge($_SESSION['masterPrefs'],$GLOBALS["estorePrefs"]);} //11-19-24 directly update the masterPrefs if requested
   }
}

function checkItemDiscount($sRow=array()){ #error_log('checkItemDiscount');
   //11-19-24 - if promo data has not been loaded, fetch it here - this happens when _setup.php is loaded before estore-content-functions.php during add-to-cart ajax calls to estore-cart-content.php which skips the normal index.php loading process
   if(empty($GLOBALS["estorePrefs"]['promosLoaded'])){checkPromoOptions(1);} 
   //7-5-24 HODAG - if viewing prices in CAD (on Canada site) adjust all pricing accordingly - round up per exchange rate, then back off to 99 cents if NOT using whole dollar only pricing
   if($_SESSION['masterPrefs']['currencyCodeDisp']=='CAD'){
      if($_SESSION['masterPrefs']['cadExchangeRate']){
         $sRow['price']=number_format(ceil($sRow['price']*floatval($_SESSION['masterPrefs']['cadExchangeRate']))-($_SESSION['masterPrefs']['wholeDollarOnly']?0:.01),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
         $sRow['salePrice']=number_format(ceil($sRow['salePrice']*floatval($_SESSION['masterPrefs']['cadExchangeRate']))-($_SESSION['masterPrefs']['wholeDollarOnly']?0:.01),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
      }
      //7-15-24 - if completely separate pricing is available, replace the converted exchange rate prices
      if($_SESSION['masterPrefs']['canadaSeparatePricing']){
         if($sRow['priceCA']){$sRow['price']=$sRow['priceCA'];} //use default pricing if no Canada regular price is available
         $sRow['salePrice']=$sRow['salePriceCA']; //always use Canada sale price
         $sRow['onSale']=$sRow['onSaleCA']; //always use Canada on-sale designation
      }
   }
   //if item is not currently on sale, check for storewide or category level sale pricing
   $autoDiscPerc=0; $autoDiscPrice=0;
   //check for item based discount
   if(!$autoDiscPerc && !empty($_SESSION['masterPrefs']['itemSalePerc']['_'.$sRow['id']])){
      $autoDiscPerc=$_SESSION['masterPrefs']['itemSalePerc']['_'.$sRow['id']];
   }
   //check for a subcat based discount
   if(!empty($_SESSION['masterPrefs']['subcatGroupSalePerc'])){
      foreach($_SESSION['masterPrefs']['subcatGroupSalePerc'] as $subcatGroup){//matchReq
         #ob_start(); print_r($subcatGroup); $tmp=ob_get_clean(); error_log($tmp);
         $subcatMatched=0;
         foreach($subcatGroup as $subcatK => $subcatV){
            if($subcatK=='cats'){
               foreach($subcatV as $catCkID){if($sRow['category'] && $sRow['category']==$catCkID){$subcatMatched++;break;}}
            }elseif(strpos($subcatK,'subcat_')===0){
               foreach($subcatV as $subcatTxt){if($sRow[$subcatK] && $sRow[$subcatK]==$subcatTxt){$subcatMatched++;break;}}
            }
         }
         if($subcatMatched>0 && $subcatMatched==$subcatGroup['matchReq']){$autoDiscPerc=$subcatGroup['amount'];break;}
      }
   }
   //check for category based discount
   if(!$autoDiscPerc && !empty($_SESSION['masterPrefs']['catSalePerc']) && $sRow['category']){
      $itmCats=$GLOBALS["estorePrefs"]['shopMultiCats']?explode('~',$sRow['category']):array('|'.strval($sRow['category'])); 
      foreach($itmCats as $itmCat){
         if(!empty($_SESSION['masterPrefs']['catSalePerc']['_'.substr($itmCat,1)])){
            $autoDiscPerc=$_SESSION['masterPrefs']['catSalePerc']['_'.substr($itmCat,1)]; break;
         }
      }
   }
   //check for storewide discount
   if(!$autoDiscPerc && $_SESSION['masterPrefs']['allSalePerc']>0){$autoDiscPerc=$_SESSION['masterPrefs']['allSalePerc'];} 
   //apply discount if one is available - if this item is already on sale, show the lower of the 2 discount prices
   if($autoDiscPerc){
      $autoDiscPrice=number_format($sRow['price']-($sRow['price']*(floatval($autoDiscPerc)/100)),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
      if($sRow['onSale']==1 && $sRow['salePrice'] < $autoDiscPrice){$autoDiscPrice=$sRow['salePrice'];}else{$sRow['autoDiscounted']=1;} //create a record of this item being auto discounted
      $sRow['onSale']=1; $sRow['salePrice']=$autoDiscPrice;
   }
   //DBH 2-3-25 - if this is a membership item, ignore all other pricing work above and set according to site prefs
   if($sRow['itemType']=='membership'){ 
      $sRow['price']=$_SESSION['masterPrefs']['memCost'.$sRow['memType']];
      $sRow['onSale']=!empty($_SESSION['masterPrefs']['memCostDiscount'])?1:0;
      $sRow['salePrice']=$sRow['onSale']?number_format(floatval($sRow['price'])*((100-intval($_SESSION['masterPrefs']['memCostDiscount']))/100),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.',''):0;
   }
   return $sRow;
}

function updateItemStart($itmAct,$itmID,$itmQty,$itmOpt='',$cCart='cart',$itmNote='',$itmCatID=''){ #error_log('updateItemStart: '.$itmID.' '.$itmOpt);
	//create an item key for use in the cart items array - membership item may also be represented by the number 999999
	//include the item option in the item key if an option value has been provided
	#$itmKey=($promoItem?'promoItem':'item').($itmID=='999999'||$itmID=='membership'?'Membership':$itmID).($itmOpt?' '.$itmOpt:''); 
   #11-18-25 Moore - promo items will have the promo_ prefix - modify item key here appropriately
   $promoItem=strpos($itmID,'promo_')===0?1:0;
   if($promoItem){$itmID=str_replace('promo_','',$itmID);}
	$itmKey=($promoItem?'promoItem':'item').($itmID=='999999'||$itmID=='membership'?'Membership':$itmID).($itmOpt&&$itmAct!='itmPmtFreq'?' '.$itmOpt:''); #error_log('itmKey: '.$itmKey);
	
   if($itmAct=='itmPmtFreq'){#error_log('itmKey: '.$itmKey.', itmOpt: '.$itmOpt);
      $_SESSION[$cCart]['items'][$itmKey]['pmtFreq']=$itmOpt;
      //update order total to include discount (or remove discount) if discount is available and this item is eligible
      if($_SESSION['masterPrefs']['reorderDiscount'] && $itmKey!='itemMembership' && intval($_SESSION[$cCart]['items'][$itmKey]['itemTotal'])>0){ # COULD add admin control here to decide if discount is immedate #
         $itemVals=$_SESSION[$cCart]['items'][$itmKey];
         if(isset($itemVals['salePriceInit'])){$itemVals['salePrice']=$itemVals['salePriceInit'];}
         if(isset($itemVals['onSaleInit'])){$itemVals['onSale']=$itemVals['onSaleInit'];}
			if($itmOpt && $itmOpt!='na'){ //add reorder discount immediately if available
            if(!isset($itemVals['salePriceInit'])){$itemVals['salePriceInit']=$itemVals['salePrice'];}
            if(!isset($itemVals['onSaleInit'])){$itemVals['onSaleInit']=$itemVals['onSale'];}
            $itemVals['onSale']=1;
            $startPrice=$itemVals['onSaleInit']&&$itemVals['salePriceInit']?$itemVals['salePriceInit']:$itemVals['price'];
            $itemVals['salePrice']=$startPrice-($startPrice*(intval($_SESSION['masterPrefs']['reorderDiscount'])/100));
         }
         $itemVals['itemTotal']=number_format($itemVals['qty']*($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price']),2,'.','');
         $_SESSION[$cCart]['items'][$itmKey]=$itemVals;
      }

   }
	//if itmAct=='optAdd', replace the matching cart item entry with a new entry including the selected opt - THIS is for products - probably only promo products - that have opt selection in the cart screen
	if($itmAct=='optAdd' && $itmOpt){
		foreach($_SESSION[$cCart]['items'] as $cKey => $cItem){
			if($cKey=='item'.$itmID || $cKey=='promoItem'.$itmID){
				$itmKey=$cKey.' '.$itmOpt; 
				$updateVals=array('itmOpt'=>$itmOpt,'qty'=>$cItem['qty'],'qtyFixed'=>$cItem['qtyFixed'],'itmNote'=>$itmNote,'itmCatID'=>$itmCatID);
				//preset price info for promo items - should always be zero
				if($cKey=='promoItem'.$itmID){$updateVals=array_merge($updateVals,array('price'=>0,'onSale'=>0,'salePrice'=>0));}
				$replaceArr=array($itmKey=>$_SESSION[$cCart]['items'][$cKey]);
				$_SESSION[$cCart]['items']=array_splice_assoc($_SESSION[$cCart]['items'], $cKey, 1, $replaceArr); #error_log($itmKey);
				updateItem($itmKey,$itmID,$updateVals,1); //force reload this item to load all the item Opt data - we keep it in the array to keep its place on the cart screen, and save its qty, but fully reload below
				break;
			}
		}
	}
   //JSD white label - update notes attached to current item
	if($itmAct=='notes' && !empty($_SESSION['cart']['items'][$itmKey])){$_SESSION['cart']['items'][$itmKey]['notes']=$itmNote=='Notes ...'?'':$itmNote;}
	//if itmAct=='remove', remove the current item from the cart (if it exists)
	if($itmAct=='remove'){
      #if(empty($_SESSION[$cCart]['items'][$itmKey])&&!empty($_SESSION[$cCart]['items']['promoItem'.$itmID])){$itmKey='promoItem'.$itmID;} //11-18-25 Moore - this shouldn't be needed with new itmKey setup code above
      if(!empty($_SESSION[$cCart]['items'][$itmKey])){
         $GLOBALS['removedItem']=$_SESSION[$cCart]['items'][$itmKey]; //4-8-21 removedItem used for HODAG analytics reporting - information passed back when item removed from cart to update JS dataLayer
         unset($_SESSION[$cCart]['items'][$itmKey]);
         if(strpos($itmKey,'promoItem')===0){$_SESSION[$cCart]['noFreePromoItem']=1;}
      }
   }
	//if itmAct=='add', add itmQty value, or 1, to whatever existing qty there is
	if($itmAct=='add'||$itmAct=='update'){
      $_SESSION[$cCart]['noFreePromoItem']=0; //11-18-25 Moore - once the cart is modified, allow promo items to reappear
		if(intval($itmQty)<=0){$itmQty=1;} //make sure we're adding at least a quantity of one
		#error_log('itmKey='.$itmKey.', itmQty='.$itmQty);
		//only add the itmQty value onto existing cart item value if this is an add action - since add comes from outside the cart, and doesn't include any possible current cart qty for this item
		if($itmAct=='add' && $_SESSION[$cCart]['items'][$itmKey]){$itmQty+=$_SESSION[$cCart]['items'][$itmKey]['qty'];}
		#error_log('itmOpt='.$itmOpt.', itmKey='.$itmKey.', itmQty='.$itmQty);
		$updateVals=array('qty'=>intval($itmQty),'itmOpt'=>$itmOpt,'itmNote'=>$itmNote,'itmCatID'=>$itmCatID/*,'itmAddlOpt'=>$itmAddlOpt,'itmAddlOptTitle'=>$itmAddlOptTitle*/);
		updateItem($itmKey,$itmID,$updateVals,0,$cCart);
	}
	return $itmKey; //return the itmKey that has been processed
}

//function to add an item to the cart array if it doesnt already exist
function updateItem($itmKey,$itmID,$updateVals,$forceReload=0,$cCart='cart'){ #error_log('updateItem, itmKey: '.$itmKey.', itmID: '.$itmID); #error_log(count($_SESSION[$cCart]['items']));
	$itemAlert=""; $removeItem=0; $aCart=$cCart=='aCart'?1:0; $iRow=array(); #errorLogArray($updateVals);
	//if this item is not yet in the cart, add it here - if item is a membership, REPLACE any existing membership entry (but ONLY if accReqVars are available)
	if(!$_SESSION[$cCart]['items'][$itmKey] || $forceReload==1 || $itmID=='membership'){#error_log('updateItem, item '.$itmKey.' not found');
		//NOTE that if this is a membership item, we allow an update here even if its in the cart 
      //BUT it may only be added IF the current user account has no active auto renewal in place (otherwise this would be a duplicate auto renew setup), or the current membership is expired 
      #error_log('memType: '.$_SESSION['usract']['memType'].', memAutoRenewActive: '.$_SESSION['usract']['memAutoRenewActive'].', memExpDate: '.date("n/j/y",$_SESSION['usract']['memExpDate']).' memExpired: '.$_SESSION['usract']['memExpired'].', acctReqVars: '.$_SESSION['acctReqVars']);
      //4-16-23 - MAS - MUST allow renewal before expiration date - the system offers this to members to make sure they stay current, and renewal time is added to actual expiration date
		if($itmID=='membership' && (!$_SESSION['acctReqVars'] || ($_SESSION['usract']['memType'] && ($_SESSION['usract']['memAutoRenewActive'] || (!accessData('accountMembershipRenewalNoExpDate') && !$_SESSION['usract']['memExpDate'] && !$_SESSION['usract']['memExpired']))))){return;}
		//setup initial values - PREPEND new items so they show up at the top of the cart list
		#$_SESSION[$cCart]['items'][$itmKey]=array('id'=>$itmID=='membership'?999999:$itmID,'qty'=>0,'cID'=>createID(20)); //create a unique cart ID for this item, CANNOT use record ID since there may be multiple options selected for one DB item record, each as its own cart item
		//create a unique cart ID for this item, CANNOT use record ID since there may be multiple options selected for one DB item record, each as its own cart item
		$_SESSION[$cCart]['items']=array_merge(array($itmKey=>array('id'=>$itmID=='membership'?999999:$itmID,'qty'=>0,'cID'=>createID(20))),$_SESSION[$cCart]['items']); 
		#error_log(count($_SESSION[$cCart]['items']));
		//if this is a membership purchase, setup values here - NOTE that we already checked for availability of accReqVars above
		if($itmID=='membership'){#errorLogArray($_SESSION['acctReqVars']);
			//add non-standard item values directly here
			$_SESSION[$cCart]['items'][$itmKey]['addMonths']=$_SESSION['acctReqVars']['addMonths']; 
			$_SESSION[$cCart]['items'][$itmKey]['memOpt']=$_SESSION['acctReqVars']['memOpt'];
			$_SESSION[$cCart]['items'][$itmKey]['memID']=$_SESSION['acctReqVars']['memID'];
			$_SESSION[$cCart]['items'][$itmKey]['memApprovalReq']=$_SESSION['acctReqVars']['memApprovalReq'];
			$_SESSION[$cCart]['items'][$itmKey]['memEmails']=$_SESSION['acctReqVars']['memEmails'];
			$_SESSION[$cCart]['items'][$itmKey]['memDirectory']=$_SESSION['acctReqVars']['memDirectory'];
         $_SESSION[$cCart]['items'][$itmKey]['notes']="";//reset notes as text may be added below
			if($_SESSION['acctReqVars']['memNote']){$updateVals['itmNote']=$_SESSION['acctReqVars']['memNote'];$updateVals['noteTitle']='Renewal Note';} //10-25-23 MAS - include a renewal note if requested (account credit used)
         if($_SESSION['acctReqVars']['memCreditUsed']){$_SESSION[$cCart]['items'][$itmKey]['memCreditUsed']=$_SESSION['acctReqVars']['memCreditUsed'];} //10-26-23 MAS - track any account credit used in renewal
         //3-7-23 DBH - add free trial days if available UNLESS this user previously held a membership - NO FREE TRIAL in that case
         if($_SESSION['masterPrefs']['memFreeTrialDays'] && !$_SESSION['usract']['memExpDate']/* && !$_SESSION['usract']['memType']*/){ //memType isn't set if membership added via admin _usracts panel
            $_SESSION[$cCart]['items'][$itmKey]['pmtDelay']=intval($_SESSION['masterPrefs']['memFreeTrialDays'])*86400;
            $_SESSION[$cCart]['items'][$itmKey]['freeTrialNote']=$_SESSION['masterPrefs']['memFreeTrialDays'].' day free trial';
         }
         //11-17-23 DBH - add membership cost discount if set in admin
         $memDiscount=!empty($_SESSION['masterPrefs']['memCostDiscount'])?100-intval($_SESSION['masterPrefs']['memCostDiscount']):0;
         if(!empty($_SESSION['acctReqVars']['memCostDiscount'])){$memDiscount=100-intval($_SESSION['acctReqVars']['memCostDiscount']);} //2-3-25 DBH - if a special discount was set in acctReqVars, use that instead
         $memOnSale=$memDiscount?1:0;
         $memSalePrice=!$memOnSale?0:floatval(number_format($_SESSION['acctReqVars']['memCost']*($memDiscount/100),2,'.',''));

			//add extra item parameters for auto renewing memberships - NOTE we skip this if just adding time to an existing membership
			if($_SESSION['acctReqVars']['memRenew']=='auto'){ 
				$_SESSION[$cCart]['items'][$itmKey]['autoRenew']=1;
				$_SESSION[$cCart]['items'][$itmKey]['category']='Auto Renewing';
				$_SESSION[$cCart]['items'][$itmKey]['pmtFreq']=$_SESSION['acctReqVars']['memOpt'];
            //6-14-23 - keep this auto renew note separate for possible use during the promo setup step
            $renewIntTitle=$_SESSION[$cCart]['items'][$itmKey]['pmtFreq']=='Annual'?'Yearly':$_SESSION[$cCart]['items'][$itmKey]['pmtFreq'];
            if($_SESSION['acctReqVars']['memAddToExisting']){$_SESSION[$cCart]['items'][$itmKey]['autoRenewNote']='1 '.($_SESSION[$cCart]['items'][$itmKey]['pmtFreq']=='Annual'?'year':'month').' added to existing membership';}
            else{$_SESSION[$cCart]['items'][$itmKey]['autoRenewNote']='Auto Renewing '.$renewIntTitle.($memSalePrice?' at $'.number_format($_SESSION['acctReqVars']['memCost'],2,'.',''):'').' • Cancel Anytime';}
			}
			//simulate a standard estore database array for use below - NOTE that weight and shipping entries may need modification if membership signups ever come with shippable extras - see MASGUTOVA example below ##
			$iRow=array('itemNum'=>'mem-'.$_SESSION['acctReqVars']['memOpt'],'itemType'=>'membership','title'=>$_SESSION['acctReqVars']['memDescription'],'description'=>'','myimg_main'=>'/_images/estore/_xc_image_membership.jpg',
			'price'=>$_SESSION['acctReqVars']['memCost'],'onSale'=>$memOnSale,'salePrice'=>$memSalePrice,'inventory'=>1,'qtyFixed'=>1,'weight'=>0,'noShip'=>1,'noShipAlaskaHawaii'=>0,'noShipCanada'=>0,'noShipGlobal'=>0,'noFreeShip'=>0,'freeShip'=>0,'pickupOnly'=>0,
			'noSalesTax'=>$_SESSION['masterPrefs']['memTaxable']!='yes'?1:0,'noPromo'=>1,'noBulk'=>1,'noMemDiscount'=>1);
			unset($_SESSION['acctReqVars']); //SESSION['acctReqVars'] is no-longer needed
      }
      //2-27-26 SMEI - run any custom update item processing, passing $updateVals, $itemAlert and $iRow by reference -> function updateItemCustomProcess($itmKey,$itmID,$cCart,&$updateVals,&$itemAlert,&$iRow){}
      if(function_exists('updateItemCustomProcess')){//error_log('check updateItemCustomProcess');
         updateItemCustomProcess($itmKey,$itmID,$cCart,$updateVals,$itemAlert,$iRow);
      }
      //if iRow was not populated above, check for and retrieve values from this item's database record
      if(empty($itemAlert) && empty($iRow)){
			$iRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `id`='".intval($itmID)."' AND `approved`='1' LIMIT 1");
			//if the item wasn't available, clear this item from the cart and show a warning
			if(!$iRes || processDB('rowCt',$iRes)==0){#error_log('item not found');
				$itemAlert="Sorry, the requested item was not found.";
			}else{
				$iRow=processDB('assoc',$iRes);
				//first make sure this item can be purchased by the current user - IGNORE these alerts if adding to an admin cart
				if(!$aCart && /*$iRow['userAcctReq'] &&*/ ($_SESSION['masterPrefs']['usrAcctReqForPricing'] || $_SESSION['masterPrefs']['usrAcctReqForPurchase']) && !$_SESSION['usract']['id']){
					$itemAlert='You must have an active user account to '.($_SESSION['masterPrefs']['usrAcctReqForPurchase']?'purchase this item':'view pricing').
					'. &nbsp;<a href="javascript:showPopDiv(\'ac\',\'\',\'acct\',\'overview\');">Log in or sign up now</a>.';
				}elseif(!$aCart && $iRow['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && !$_SESSION['usract']['memActive'] && !$_SESSION['usract']['memStoreBypass']){
					$itemAlert='You must have an active membership account to '.($_SESSION['masterPrefs']['memAcctReqForPurchase']?'purchase this item':'view pricing').
					'. &nbsp;<a href="javascript:showPopDiv(\'ac\',\'\',\'acct\',\'overview\');">Log in now</a>'.
					(accessData('accountMembershipLandingPage')?' or <a href="'.accessData('accountMembershipLandingPage').'">click here</a> to learn more':'').'.';
				}elseif(!$aCart && $iRow['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && $_SESSION['usract']['id'] && !$_SESSION['usract']['memStoreAccess'] && !$_SESSION['usract']['memStoreBypass']){
					$itemAlert='Sorry, your membership account does not include access to this item.';
				}elseif(function_exists('customStoreItemRestrictions')){
					$itemAlert=customStoreItemRestrictions($iRow,'cart'); //10-17-22 MAS -process any custom user account login processing if needed
				}
				if(!$itemAlert){
					$iRow=checkItemDiscount($iRow); //11-16-23 check for auto discount 

					//add the item category if this store is categorized - only for non-multi-cat stores
					if(!empty($updateVals['itmCatID']) || ($_SESSION['masterPrefs']['shopCategorized'] && !$_SESSION['masterPrefs']['shopMultiCats'] && $iRow['category'])){
						$cRes=processDB('query',"SELECT `id`,`title` FROM `_categories` WHERE `id`='".intval($updateVals['itmCatID']?$updateVals['itmCatID']:$iRow['category'])."' LIMIT 1");
						$cRow=processDB('assoc',$cRes);
						$_SESSION[$cCart]['items'][$itmKey]['categoryID']=$cRow['id'];
						$_SESSION[$cCart]['items'][$itmKey]['category']=$cRow['title'];
						$_SESSION[$cCart]['items'][$itmKey]['subcategory']=$iRow['subcategory'];
					}
					
					//add any subcategory groups - zubaz 1/12/18
					if($_SESSION['masterPrefs']['shopCategorized'] && $_SESSION['masterPrefs']['shopSubCatGroups']){
						@$scRes=processDB('query',"SELECT `id` FROM `_categories` WHERE `group`='_estore_items_subcat' ORDER BY `id` ASC");
							while($scRow=processDB('assoc',$scRes)){
							$_SESSION[$cCart]['items'][$itmKey]['subcat_'.$scRow['id']]=$iRow['subcat_'.$scRow['id']];
						}
					}
				}
			}
		}
		if($itemAlert){ //if an itemAlert was flagged at this point, a critical error was encountered, so remove the item from the cart
			unset($_SESSION[$cCart]['items'][$itmKey]);
		}else{ 
			## THIS SECTION SHOULD ROUGHLY MATCH THE _ESTORE_TXN_PURCHASES.PHP UPDATEITEM() SCRIPT - MERGE AT SOME POINT ##
			//add other item data from the items database
			$itemOpts=$updateVals['itmOpt']&&$iRow['invArray']?unserialize($iRow['invArray'],['allowed_classes'=>false]):0;
			$addCols=array('itemNum','itemType','invType','title','description','myimg_main','price','onSale','salePrice','inventory','qtyFixed','weight','itmNote','noteTitle','noPhysical','autoReorder',#'inventoryHideLevel',
			'noShip','noShipAlaskaHawaii','noShipCanada','noShipGlobal','noFreeShip','freeShip','pickupOnly','noSalesTax','noPromo','noBulk','backorderedUntil','memAcctReq','userAcctReq','altShipItem','nonFreeStream','noMemDiscount','autoDiscounted','streamAccessDays','hasStream','hasFiles','memTrial');
         if($_SESSION['masterPrefs']['canadaSeparateInventory']){$addCols[]='invCanada';}
			foreach($addCols as $col){
				//if a specific value for the current variable was provided in the updateVals array, it will OVERRIDE any database or calculated values here
            if($col=='autoReorder'&&strpos($itmKey,'promo')===0){continue;}//NO auto reorder for promo items
            if($updateVals[$col]){
					if($col=='itmNote'){$updateVals['itmNote']=str_replace('"','',str_replace("'","&rsquo;",$updateVals['itmNote']));}//remove any quotes from the item note - could mess up interaction with javascript later
					$_SESSION[$cCart]['items'][$itmKey][$col]=$updateVals[$col];
				}else{
					if($col=='noteTitle'&&!$iRow['noteTitle']&&$_SESSION[$cCart]['items'][$itmKey]['itmNote']&&$_SESSION['masterPrefs']['itemTextInputTitleDef']){$iRow['noteTitle']=$_SESSION['masterPrefs']['itemTextInputTitleDef'];}
					if($col=='weight' && $_SESSION['masterPrefs']['itemMultiOptionWeights'] && $itemOpts && $itemOpts[$updateVals['itmOpt']]['weight']){ //9-2-21 DBH - if tthis item has an option based weight variant, use it instead of standard item weight
						$wt=$itemOpts[$updateVals['itmOpt']]['weight']; $iRow['weight']=strpos($wt,'.')!==false?number_format($wt,1,'.',''):intval($wt);
					}
					if($col=='hasStream'){$iRow[$col]=$iRow['itemType']=='stream'||($iRow["itemType"]=='multi_type'&&$iRow["libfile_media"])?1:0;} //9-2-21 DBH - indicate whether a stream is available with this item, needed for multi_type items
					if($col=='hasFiles'){$iRow[$col]=$iRow['itemType']=='download'||($iRow["itemType"]=='multi_type'&&($iRow['multiFiles']||$iRow["libfile_file"]))?1:0;} //9-2-21 DBH - indicate whether a download is available with this item, needed for multi_type items
					if($col=='streamAccessDays'){ //added for MAS 7-9-20
						if($iRow['itemType']!='stream'){continue;} //no need to add streamAccessDays value to non-stream items
						
                  if($itemOpts && !empty($itemOpts[$updateVals['itmOpt']]['streamDays'])){$iRow['streamAccessDays']=$itemOpts[$updateVals['itmOpt']]['streamDays'];} //2-4-25 SMEI - adopt any streaming days found in the item option if provided

                  if(!$iRow['streamAccessDays']&&$_SESSION['masterPrefs']['streamAccessDays']){$iRow['streamAccessDays']=$_SESSION['masterPrefs']['streamAccessDays'];} //use either item specific or global streamAccessDays value if available
						#error_log('stream access days: '.$iRow['streamAccessDays']);
					}
					if($col=='description'){$iRow[$col]='';} //DONT save the actual description text - not sure why we would save this and some product descriptions are LONG HTML
					if($col=='qtyFixed' && ($_SESSION['masterPrefs']['qtyFixed']||($iRow['itemType']!='physical'&&$iRow['itemType']!='donation'&&($iRow['itemType']!='multi_type'||$iRow['noPhysical'])))){$iRow[$col]=1;} //force fixed quantity if globally specified OR this is not a physical item
					if($col=='myimg_main'){
                  if(accessData('estoreSelectOnly') && $updateVals['itmOpt']){ //JSD - white label site, the itmOpt value is a specific thumbnail selection
                     $gallery=unserialize($iRow['galleryData'],['allowed_classes'=>false]);
                     $iRow['myimg_main']=$gallery[$updateVals['itmOpt'].'_']['image'];
                     $_SESSION['cart']['items'][$itmKey]['optsTitle']='Design';
                  }elseif(!$iRow['myimg_main']){ //use an alternative image if myimg_main is not available
                     $iRow['myimg_main']=$iRow['myimg_play']?$iRow['myimg_play']:(is_file($_SERVER['DOCUMENT_ROOT'].'/_uploads/estore_images/_source/_default.jpg')?'/_uploads/estore_images/_source/_default.jpg':'');
                  }
               }
					if($col=='inventory'){ 
						//setup current inventoryHideLevel variable for inventory reduction below
						$availableInventoryReduce=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($iRow['inventoryHideLevel']?intval($iRow['inventoryHideLevel']):0);
						//if this item contains sub-option selection data, use the specific option inventory
						if($itemOpts){
							@$iRow['inventory']=intval($itemOpts[$updateVals['itmOpt']]['inventory']);
                     if($_SESSION['masterPrefs']['canadaSeparateInventory']){$iRow['invCanada']=intval($itemOpts[$updateVals['itmOpt']]['invCanada']);} //HODAG
                     if($_SESSION['masterPrefs']['canadaShippingExcludePerSku']&&$itemOpts[$updateVals['itmOpt']]['noCanada']){$iRow['noShipCanada']=1;} //HODAG
							$_SESSION[$cCart]['items'][$itmKey]['optsTitle']=$iRow['optsTitle']?$iRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle'];
							//if tracking alternate inventory, save the available alt inventory here as well - setup for ZUBAZ kitted items (ONLY used on item options)
							if($_SESSION['masterPrefs']['trackAltInventory']){
								@$_SESSION[$cCart]['items'][$itmKey]['invAlt']=$itemOpts[$updateVals['itmOpt']]['invAlt']-=$availableInventoryReduce; 
								if($_SESSION[$cCart]['items'][$itmKey]['invAlt']<0){$_SESSION[$cCart]['items'][$itmKey]['invAlt']=0;}
							}
						}
						//reduce the inventory number stored here by the current inventoryHideLevel
						$iRow['inventory']-=$availableInventoryReduce; if($iRow['inventory']<0){$iRow['inventory']=0;}
                  if($_SESSION['masterPrefs']['canadaSeparateInventory']){$iRow['invCanada']-=$availableInventoryReduce;if($iRow['invCanada']<0){$iRow['invCanada']=0;}} //HODAG
					}
					//capture itemOpt number if available and applicable
					if($col=='itemNum' && $itemOpts){
						$_SESSION[$cCart]['items'][$itmKey]['itmOptID']=$itemOpts[$updateVals['itmOpt']]['rID']; //capture the unique ID for this item option regardless of whether itemOptNums are being used
						if($_SESSION['masterPrefs']['itemMultiOptionsNums']){
							$_SESSION[$cCart]['items'][$itmKey]['itmOptNum']=($itemOpts[$updateVals['itmOpt']]['itemNum']?$itemOpts[$updateVals['itmOpt']]['itemNum']:$itemOpts[$updateVals['itmOpt']]['rID']); //also capture the itmOptNum if available
						}
					}
					if($col=='price' && $itemOpts){ //if this item contains sub-option selection data, use the specific option price variant if specified
						$pVar=floatval($itemOpts[$updateVals['itmOpt']]['price']);
						if($pVar>0 && $itemOpts[$updateVals['itmOpt']]['dir']){
							$ckPrices=array('price','salePrice');
							foreach($ckPrices as $cPrice){if($iRow[$cPrice]){
								$iDir=$itemOpts[$updateVals['itmOpt']]['dir'];
								#$iRow[$cPrice]=number_format(($iDir=='fixed'?$i['price']:($iDir=='less'?$basePrice-$i['price']:$basePrice+$i['price'])),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').')':'').
								$optPrice=$iDir=='more'?$iRow[$cPrice]+$pVar:($iDir=='less'?$iRow[$cPrice]-$pVar:$pVar);
								if($optPrice<0){$optPrice=0;} //be sure the final option price is NOT below zero
								$iRow[$cPrice]=number_format($optPrice,($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
							}}
						}
					}
					$_SESSION[$cCart]['items'][$itmKey][$col]=$iRow[$col];
				}
			}
         //11-24-24 SMEI - add ability to require a completed form
         if(!empty($iRow['formReq'])){
            $_SESSION[$cCart]['items'][$itmKey]['formReq']=$iRow['formReq'];
            $_SESSION[$cCart]['items'][$itmKey]['formSub']=0;
            $fmRow=processDB('queryAssoc',"SELECT `id`,`title` FROM `_form_setup` WHERE `id`='".intval($iRow['formReq'])."' LIMIT 1");
            $_SESSION[$cCart]['items'][$itmKey]['notes'].=$fmRow['title'];
         } 
         if(function_exists('customStoreItemAdditions')){customStoreItemAdditions($cCart,$itmKey,$iRow);} //11-22-24 SMEI (unused)
			#error_log('still here, itmKey='.$itmKey.'cart items itmKey id='.$_SESSION[$cCart]['items'][$itmKey]['id']);
			//if a user is signed in, and this item appears in his/her wishlist, remove it
			if(@$_SESSION['usract']['id'] && accessData('accountWishList')){
				$rt='wishList'; $act='remove-from-list'; $rID=$itmID; $p=1; $inline=1; require($_SERVER['DOCUMENT_ROOT'].'/content/pages/account.php');
			}
			#CAVCOM NOTE HACK
			if($iRow['earMoldReq']){$_SESSION[$cCart]['items'][$itmKey]['notes'].=$_SESSION['masterPrefs']['earMoldCartNote'];}
		}
	}
	if(!$itemAlert){
		//now add or update provided values (THESE MAY OVERWRITE DB VALUES ADDED ABOVE)
		foreach($updateVals as $k=>$v){
			//if the update is a quantity, make sure there is enough inventory to cover the request - IF inventory is being tracked
			//NOTE that if there is NOT enough inventory for a promo based item, simply REMOVE that item from the cart - DO NOT FLAG A WARNING
			if($k=='qty'){
            //HODAG - If tracking Canada inventory, and NOT currently seeing the Canada site, and available Canada inventory dips below zero, then also mark this item as noShipCanada in case a Canadian address is entered - NOT REVERSABLE as long as this prod is in the cart
            if($_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['canadaSeparateInventory'] && $_SESSION['masterPrefs']['canadaContentByIP'] && !$_SESSION['canadaIP'] && $_SESSION[$cCart]['items'][$itmKey]['invCanada']<$v){ 
               $_SESSION[$cCart]['items'][$itmKey]['noShipCanada']=1; #error_log('set no ship');
            } 
            $ckInv=intval($_SESSION[$cCart]['items'][$itmKey][$_SESSION['masterPrefs']['canadaContentByIP'] && $_SESSION['canadaIP']?'invCanada':'inventory']);
            //non-physical items, such as files and media, can never have a qty higher than 1, including multi_type items WITH phyical elements (noPhysical=0)
				if(strpos('physical donation multi_type',$_SESSION[$cCart]['items'][$itmKey]['itemType'])===false){
					$v=1;
				//NOTE - always allow admin carts to use inventory above available levels
				}elseif(!$aCart && $_SESSION['masterPrefs']['trackInventory'] && $ckInv<intval($v)){ 
					if(strpos($itmKey,'promoItem')===0 || $ckInv==0){
						$removeItem=1;
					}else{
						$itemAlert.="Sorry, you cannot raise the quantity for <strong>".str_replace('<br />',' ',$_SESSION[$cCart]['items'][$itmKey]['title']).
						($_SESSION[$cCart]['items'][$itmKey]['itmOpt']?' &#x203a; '.$_SESSION[$cCart]['items'][$itmKey]['optsTitle'].': '.
						$_SESSION[$cCart]['items'][$itmKey]['itmOpt']:'')."</strong> higher than <strong>".$ckInv.'</strong>';
                  if(!empty($_SESSION['masterPrefs']['lowInventoryAlertTxt'])){$itemAlert.=$_SESSION['masterPrefs']['lowInventoryAlertTxt'];} //9-26-24 CAVCOM
						$v=$ckInv;
					}
				}elseif($_SESSION[$cCart]['items'][$itmKey]['qtyFixed']>0){ //if the item has a fixed quantity, always use that quantity
					$v=intval($_SESSION[$cCart]['items'][$itmKey]['qtyFixed']);
				}
			}
			//update the cart item with the current updateVal
			$_SESSION[$cCart]['items'][$itmKey][$k]=$v;
		}
		//if the removeItem variable has been set, REMOVE this item from the cart, otherwise update the total cost for this item
		if($removeItem){unset($_SESSION[$cCart]['items'][$itmKey]);}
		else{
			$itemVals=$_SESSION[$cCart]['items'][$itmKey]; 
         $itemTotal=number_format($itemVals['qty']*($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price']),2,'.','');
			$_SESSION[$cCart]['items'][$itmKey]['itemTotal']=$itemVals['pmtDelay']?'0.00':$itemTotal;
			#$_SESSION[$cCart]['items'][$itmKey]['itemFinalTotal'] //itemFinalTotal is the final cost of these items after all cart discounts are applied - ADDED IN estore-cart-content processing so it only exists if accurate
         if($itemVals['pmtDelay']){ //add a note about the delayed payment owed
            $_SESSION[$cCart]['items'][$itmKey]['pmtDelayAmt']=$itemTotal; //store item total cost in a different key for use in setting up subscription - 3-7-23 DBH
            $frq=stripos($itemVals['pmtFreq'],'month')!==false?'/mo':(stripos($itemVals['pmtFreq'],'year')!==false||stripos($itemVals['pmtFreq'],'annual')!==false?'/yr':' '.$itemVals['pmtFreq']);
            $_SESSION[$cCart]['items'][$itmKey]['pmtStartNote']='$'.$itemTotal.$frq.' beginning '.date("n-j-y",strtotime(date("n/j/y",time()).' + '.intval($itemVals['pmtDelay']/86400).' days'));
         }
         //lastly, combine any notes generateed for this product
         if($_SESSION[$cCart]['items'][$itmKey]['freeTrialNote']){$_SESSION[$cCart]['items'][$itmKey]['notes'].=($_SESSION[$cCart]['items'][$itmKey]['notes']?'<br />':'').$_SESSION[$cCart]['items'][$itmKey]['freeTrialNote'];}
         if($_SESSION[$cCart]['items'][$itmKey]['pmtStartNote']){$_SESSION[$cCart]['items'][$itmKey]['notes'].=($_SESSION[$cCart]['items'][$itmKey]['notes']?'<br />':'').$_SESSION[$cCart]['items'][$itmKey]['pmtStartNote'];}
         if($_SESSION[$cCart]['items'][$itmKey]['autoRenewNote']){$_SESSION[$cCart]['items'][$itmKey]['notes'].=($_SESSION[$cCart]['items'][$itmKey]['notes']?'<br />':'').$_SESSION[$cCart]['items'][$itmKey]['autoRenewNote'];}
		}
	}
	//lastly, add the local alert to the global alert
	if($itemAlert){global $alert; $alert.=($alert?'<br />':'').$itemAlert;}
}

//PROMO CHECK FUNCTION - SHARED BY USER CODE ENTRY AND AUTO PROMOS

### ADD PROCESSING FOR cCode MERCHANDISE CREDIT CODES - SEE SHEER ADDICTION JEWELRY FOR IMPLEMENTATION ###

function checkPromoValue($promoRef,$promoAlert=array(),$cCart='cart'){ #error_log('checkPromoValue: '.$_SESSION[$cCart][$promoRef]['code']); #ob_start();print_r($_SESSION[$cCart][$promoRef]);$tmp=ob_get_clean();error_log($tmp);
	//reset promo code final value AND default to allowing use of promo free shipping, which may be disabled below
	$_SESSION[$cCart][$promoRef]['value']=0; $_SESSION[$cCart][$promoRef]['calcTotal']=0; $_SESSION[$cCart][$promoRef]['taxableCalcTotal']=0; $_SESSION[$cCart][$promoRef]['itemKeys']=array();

	//if the free shipping value is higher than zero, then there must be at least that many items in the cart to qualify for free shipping
	$_SESSION[$cCart][$promoRef]['useFreeShip']=$_SESSION[$cCart][$promoRef]['shipping']>0 && $_SESSION['cart']['itemCount']>=$_SESSION[$cCart][$promoRef]['shipping']?1:0;
	#error_log($_SESSION['cart']['itemCount'].', '.$_SESSION[$cCart][$promoRef]['shipping'].', useFreeShip: '.$_SESSION[$cCart][$promoRef]['useFreeShip']);		

	//create a total that can be used with this promo
	foreach($_SESSION[$cCart]['items'] as $itmKey => $itemVals){
		//if an item is not promo-excluded, or all items are always discounted with the current promo code, add the current item total to the promo calc total
      $autoPromo=$promoRef=='autoPromo'?1:0; #error_log('autoPromo: '.$autoPromo);
      $promoAlertDisp=!$autoPromo||$_SESSION['masterPrefs']['autoPromosAlertDisp']?1:0;
		$alwaysUse=$_SESSION[$cCart][$promoRef]['alwaysUsable']?1:0;
		$notMemCode=$_SESSION[$cCart][$promoRef]['code']!='MEMBER DISCOUNT'?1:0;
		$memDiscOK=$notMemCode||(!$itemVals['noMemDiscount'] && ($_SESSION['masterPrefs']['noMemAndStorewidePromo']!='yes' || !$itemVals['autoDiscounted']) && ($_SESSION['masterPrefs']['noMemAndSaleDiscount']!='yes' || !$itemVals['onSale'] || !$itemVals['salePrice']))?1:0;
		$itmPriceOK=!$itemVals['noPromo'] && (!$_SESSION[$cCart][$promoRef]['regPriceOnly'] || !$itemVals['onSale'])?1:0;
		#error_log('memDiscOK: '.$memDiscOK.',itmPriceOK: '.$itmPriceOK.',alwaysUse: '.$alwaysUse);
		if(!$memDiscOK && !in_array($itmKey,$_SESSION[$cCart]['noMemDiscountItems'])){$_SESSION[$cCart]['noMemDiscountItems'][]=$itmKey;} //items that are not member discount eligible due to global preferences will be added to the noMemDiscountItems array here
		
		if($alwaysUse || ($itmPriceOK && $memDiscOK)){#error_log('checkPromoValue: '.$_SESSION[$cCart][$promoRef]['code']); 
			
			$itmPromoOK=1;
			
			//if this is a category specific promo code, and this item is not in the specified categories, flag an alert
			if($itmPromoOK==1 && $_SESSION[$cCart][$promoRef]['assocCats'] && count($_SESSION[$cCart][$promoRef]['assocCats'])>0 && (!$itemVals['categoryID'] || !array_key_exists('cat'.$itemVals['categoryID'],$_SESSION[$cCart][$promoRef]['assocCats']))){ 
				$itmPromoOK=0;
				if($promoAlertDisp){#error_log('add alert1');
               $_SESSION[$cCart]['items'][$itmKey]['promoAlert']=($autoPromo?'The current auto discount':'Promo code').' does not apply to this item'; //11-23-21 HODAG - include promo exclusion note in item cart table row
				   $psMsg='<span>Please Note: </span> this promo code only applies to specific categories.'; if(!in_array($psMsg,$promoAlert)){$promoAlert[]=$psMsg;}
            }
			}
			
			//if this is a subcat group specific promo code, and this item is not in one of the specified subcat groups, flag an alert
			if($itmPromoOK==1 && $_SESSION[$cCart][$promoRef]['assocSubCatGroups'] && count($_SESSION[$cCart][$promoRef]['assocSubCatGroups'])>0){ 
				$subcatGroupMatchFound=0;
				foreach($_SESSION[$cCart][$promoRef]['assocSubCatGroups'] as $scK => $scV){
					if($itemVals['subcat_'.$scV['id']]==$scV['txt']){$subcatGroupMatchFound=1;break;} //only one subcat group match is required
				}
				if($subcatGroupMatchFound==0){ //if no subcat group matches were found, flag an alert
					$itmPromoOK=0;
               if($promoAlertDisp){#error_log('add alert2');
                  $_SESSION[$cCart]['items'][$itmKey]['promoAlert']=($autoPromo?'The current auto discount':'Promo code').' does not apply to this item'; //11-23-21 HODAG - include promo exclusion note in item cart table row
                  $psMsg='<span>Please Note: </span> this promo code only applies to specific subcategories.'; if(!in_array($psMsg,$promoAlert)){$promoAlert[]=$psMsg;}
               }
            }
         }
         
			//if this is an item specific promo code, and this item is not included, flag an alert
			if($itmPromoOK==1 && $_SESSION[$cCart][$promoRef]['estoreItems'] && count($_SESSION[$cCart][$promoRef]['estoreItems'])>0 && !$_SESSION[$cCart][$promoRef]['estoreItems'][$itmKey]){ 
				$itmPromoOK=0; #error_log('non discount item');
				if($promoAlertDisp){#error_log('add alert3, '.$promoRef);
               $_SESSION[$cCart]['items'][$itmKey]['promoAlert']=($autoPromo?'The current auto discount':'Promo code').' does not apply to this item'; //11-23-21 HODAG - include promo exclusion note in item cart table row
               $psMsg='<span>Please Note: </span> this promo code only applies to specific items.'; if(!in_array($psMsg,$promoAlert)){$promoAlert[]=$psMsg;}
            }
         }
         
			//if this item was not restricted from use with this promo code above, add it here
			if($itmPromoOK==1){#error_log('promo is ok');
				$_SESSION[$cCart][$promoRef]['itemKeys'][]=$itmKey; //record that the current item is used in the current promo code
				$_SESSION[$cCart][$promoRef]['calcTotal']+=$itemVals['itemTotal']; //increment the overall value of the promo
				if(in_array($itmKey,$_SESSION[$cCart]['taxableItems'])!==false){$_SESSION[$cCart][$promoRef]['taxableCalcTotal']+=$itemVals['itemTotal'];} //increment the taxable calc total as needed
            $_SESSION[$cCart]['items'][$itmKey]['promoAlert']='';//make sure any previously set promo alert is removed (for auto promos where applicable auto promo came after non-applicable auto promos were checked - 7-3-25 TWRP)
			}
		}
	}
	//if there are bulk discounts available, and they are allowed to be used in conjunction with promo codes AND there is a calc value to the current promo, REDUCE the current promo calcTotal by the bulk discount amount of any shared items
	if($_SESSION['masterPrefs']['bulkAndPromoOK']=='yes' && $_SESSION[$cCart][$promoRef]['calcTotal']>0 && $_SESSION[$cCart]['bulkDiscount']['value']>0){
		//create an array containing the item keys of any bulk discount items appearing in the current promo (auto or code) arrays, then reduce the calc value of the current promo by the combined bulk discount value of these shared items
		$valueReduceItems=array_intersect($_SESSION[$cCart]['bulkDiscount']['itemKeys'],$_SESSION[$cCart][$promoRef]['itemKeys']);
		foreach($valueReduceItems as $itmKey){
			$_SESSION[$cCart][$promoRef]['calcTotal']-=$_SESSION[$cCart]['bulkDiscount']['items'][$itmKey]['value']; if($_SESSION[$cCart][$promoRef]['calcTotal']<0){$_SESSION[$cCart][$promoRef]['calcTotal']=0;}
			if(!$_SESSION[$cCart]['items'][$itmKey]['noSalesTax']){
				$_SESSION[$cCart][$promoRef]['taxableCalcTotal']-=$_SESSION[$cCart]['bulkDiscount']['items'][$itmKey]['value']; if($_SESSION[$cCart][$promoRef]['taxableCalcTotal']<0){$_SESSION[$cCart][$promoRef]['taxableCalcTotal']=0;}
			}
		}
	}

	//if this is an autoPromo check, and there is both an auto promoCode and a regular promoCode value, REDUCE the autoPromo calcTotal by the promo code discount amount of any shared items
	if($promoRef=='autoPromo' && $_SESSION[$cCart]['autoPromo']['calcTotal']>0 && $_SESSION[$cCart]['promoCode']['value']>0){
		######################################################################################################################################################################################################
		//create an array containing the item keys of any promo code items appearing in the auto promo array, then reduce the calc value of the auto promo by the combined promo code discount value of these shared items
		#### NOTE THAT THIS IS HOW THIS SHOULD WORK - BUT WE DON'T CURRENTLY TRACK THE INDIVIDUAL PROMO VALUE OF ITEMS AFFECTED BY PROMO DISCOUNTS, SO WE DON'T HAVE THE MEANS TO CREATE THIS CALCULATION ####
		#### IS IT POSSIBLE TO COME UP WITH A WAY TO TRACK PROMO VALUE PER ITEM? TOUGH BECAUSE PROMOS CAN HAVE MIN/MAX VALUES, PERCENT OR DOLLAR, ETC, WHICH ALWAYS APPLY TO THE TOTAL PROMO CALC VALUE ######
		/*$valueReduceItems=array_intersect($_SESSION[$cCart]['promoCode']['itemKeys'],$_SESSION[$cCart]['autoPromo']['itemKeys']);
		foreach($valueReduceItems as $itmKey){
			$_SESSION[$cCart]['autoPromo']['calcTotal']-=$_SESSION[$cCart]['promoCode']['items'][$itmKey]['value']; if($_SESSION[$cCart]['autoPromo']['calcTotal']<0){$_SESSION[$cCart]['autoPromo']['calcTotal']=0;}
			if(!$_SESSION[$cCart]['items'][$itmKey]['noSalesTax']){
				$_SESSION[$cCart]['autoPromo']['taxableCalcTotal']-=$_SESSION[$cCart]['promoCode']['items'][$itmKey]['value']; if($_SESSION[$cCart]['autoPromo']['taxableCalcTotal']<0){$_SESSION[$cCart]['autoPromo']['taxableCalcTotal']=0;}
			}
		}*/
		######################################################################################################################################################################################################
		$_SESSION[$cCart]['autoPromo']['calcTotal']-=$_SESSION[$cCart]['promoCode']['value']; if($_SESSION[$cCart]['autoPromo']['calcTotal']<0){$_SESSION[$cCart]['autoPromo']['calcTotal']=0;}
		$_SESSION[$cCart]['autoPromo']['taxableCalcTotal']-=$_SESSION[$cCart]['promoCode']['value']; if($_SESSION[$cCart]['autoPromo']['taxableCalcTotal']<0){$_SESSION[$cCart]['autoPromo']['taxableCalcTotal']=0;}
	}
	#error_log($promoRef.' calcTotal='.$_SESSION[$cCart][$promoRef]['calcTotal']);
	//dont allow any of the following restrictions if the current promo code is marked as always usable
	
	#ob_start();print_r($_SESSION[$cCart][$promoRef]);$tmp=ob_get_clean();error_log($tmp);
	#ob_start();print_r($_SESSION['cart']['noMemDiscountItems']);$tmp=ob_get_clean();error_log($tmp);
	
	if(!$_SESSION[$cCart][$promoRef]['alwaysUsable']){
		//if the current promo code offers free shipping, but this order contains items that cannot be given free shipping, alert the user - DONT completely cancel the promo though - there may be a discount that still applies to order total
		if($_SESSION[$cCart]['noFreeShip'] && $_SESSION[$cCart][$promoRef]['useFreeShip']){ $_SESSION[$cCart][$promoRef]['useFreeShip']=0;
			 #$promoAlert[]='Sorry, the free shipping portion of this promo-code cannot be applied.<br />Item '.substr($_SESSION[$cCart]['noFreeShip']).' cannot have free shipping.';	
			 #$promoAlert[]='Sorry, the free shipping portion of this promo-code cannot be applied.<br />There are items in your cart which do not qualify for free shipping.';			
			 $promoAlert[]='<span>Please Note: </span> there are items in your cart which do not qualify for free shipping';			
		}
		//the actual total on which the discount is applied may be less than the cart total if there are noPromo items or sale items and a regular price only promo code
		if($_SESSION[$cCart][$promoRef]['regPriceOnly'] && count($_SESSION[$cCart]['onSaleItems'])>0){
			$promoAlert[]='<span>Please Note: </span> sale items are not included in this promo code discount';
		}
		if(count($_SESSION[$cCart]['noPromoItems'])>0){#errorLogArray($_SESSION[$cCart]['noPromoItems']);
			$promoAlert[]='<span>Please Note: </span> there are items in your cart that cannot be discounted';
		}elseif(count($_SESSION[$cCart]['noMemDiscountItems'])>0){
			$promoAlert[]='<span>Please Note: </span> there are items in your cart that cannot use your membership discount';
		}
	}
	//alert the user that the cart does not have a high enough total to use the current promo code, and dont generate any promoDiscount value
	if(/*!$_SESSION[$cCart][$promoRef]['alwaysUsable'] && */floatval($_SESSION[$cCart][$promoRef]['calcTotal'])<floatval($_SESSION[$cCart][$promoRef]['minPurchase'])){ $_SESSION[$cCart][$promoRef]['useFreeShip']=0;
		$promoAlert[]='Sorry, the promo code <strong>'.$_SESSION[$cCart][$promoRef]['code'].'</strong> requires<br />a minimum purchase of $'.number_format($_SESSION[$cCart][$promoRef]['minPurchase'],2,'.',',');
	//only continue if there is some calcTotal - this shows that at least something in the cart corresponds to the current promo code, even if the promotion isn't actually based on the calcTotal
	}elseif($_SESSION[$cCart][$promoRef]['calcTotal']>0){ #error_log($promoRef.' calcTotal='.$_SESSION[$cCart][$promoRef]['calcTotal']);
		//set the percent or dollar discount value of the current promo
		if($_SESSION[$cCart][$promoRef]['type']=='Percent'){
			$_SESSION[$cCart][$promoRef]['value']=number_format($_SESSION[$cCart][$promoRef]['calcTotal']*(floatval($_SESSION[$cCart][$promoRef]['amount'])/100),2,'.','');
			//if a maxValue is available, use it if the current promo value is higher
			if($_SESSION[$cCart][$promoRef]['maxValue']>0 && $_SESSION[$cCart][$promoRef]['value']>$_SESSION[$cCart][$promoRef]['maxValue']){$_SESSION[$cCart][$promoRef]['value']=$_SESSION[$cCart][$promoRef]['maxValue'];}
			//reduce the taxableTotal by the portion of the promo value that applies to taxable items
			$taxableDiscount=$_SESSION[$cCart][$promoRef]['taxableCalcTotal']*(floatval($_SESSION[$cCart][$promoRef]['amount'])/100);
			if($_SESSION[$cCart][$promoRef]['maxValue']>0 && $taxableDiscount>$_SESSION[$cCart][$promoRef]['maxValue']){$taxableDiscount=$_SESSION[$cCart][$promoRef]['maxValue'];}
			#error_log('pre promo discount taxableTotal='.$_SESSION[$cCart]['taxableTotal']);
			$_SESSION[$cCart]['taxableTotal']-=$taxableDiscount;
			#error_log('promo discount perc='.$_SESSION[$cCart][$promoRef]['amount'].',calcTotal='.$_SESSION[$cCart][$promoRef]['taxableCalcTotal'].', reduced taxable total by='.$taxableDiscount.', to='.$_SESSION[$cCart]['taxableTotal']);
		}
		if($_SESSION[$cCart][$promoRef]['type']=='Dollars' && $_SESSION[$cCart][$promoRef]['calcTotal']>0){//there has to be at least SOME value in the promoCode']['calcTotal to allow the dollar discount
			$_SESSION[$cCart][$promoRef]['value']=number_format($_SESSION[$cCart][$promoRef]['amount'],2,'.','');
			$_SESSION[$cCart]['taxableTotal']-=$_SESSION[$cCart][$promoRef]['value']; //dollar value promo is just a flat across the board price reduction, so it is removed entirely from the taxableTotal as well
			#error_log('promo discount dollars='.$_SESSION[$cCart][$promoRef]['amount'].', reduced taxable total by='.$_SESSION[$cCart][$promoRef]['value'].', to='.$_SESSION[$cCart]['taxableTotal']);
		}
		//calculate the current combined total promo discount value for use below
		$totalPromoValue=$_SESSION[$cCart]['promoCode']['value']+$_SESSION[$cCart]['autoPromo']['value']; #error_log('totalPromoValue: '.$totalPromoValue);
		//if the current promo includes free items, and it is not already in the cart, move them from the freeItemOffers variable into the freeItems (telling the system that they are legit and available)
		if(!empty($_SESSION[$cCart][$promoRef]['freeItemOffers']) && count($_SESSION[$cCart]['noPromoItems'])<count($_SESSION[$cCart]['items']) && empty($_SESSION[$cCart]['noFreePromoItem'])){#error_log('promo item');
			//NOTE - if the current promo has as minimum purchase amount, and promosFreeProdMinTotalCheck value is set to POST, 
			//then we ONLY add this free item if the FINAL cart total, POST discounts, equals the minimum purchase requirement for the current promo
			#error_log('calcTotal='.$_SESSION[$cCart][$promoRef]['calcTotal']);
			#error_log($_SESSION[$cCart]['cartTotal']-(($_SESSION['masterPrefs']['bulkAndPromoOK']=='yes'?$_SESSION[$cCart]['bulkDiscount']['value']:0)+$_SESSION[$cCart]['promoCode']['value']+$_SESSION[$cCart]['autoPromo']['value']));
			//allow any bulk discount to be used IF bulk and promo can be used together, OR there is no discount value to the current combined promo codes
			@$curSubTotal=$_SESSION[$cCart]['cartTotal']-($totalPromoValue+($_SESSION['masterPrefs']['bulkAndPromoOK']=='yes'||$totalPromoValue==0?$_SESSION[$cCart]['bulkDiscount']['value']:0));
			if(!$_SESSION[$cCart][$promoRef]['minPurchase'] || $_SESSION['masterPrefs']['promosFreeProdMinTotalCheck']!='post' || $_SESSION[$cCart][$promoRef]['minPurchase']<=$curSubTotal){
				$_SESSION[$cCart][$promoRef]['freeItems']=$_SESSION[$cCart][$promoRef]['freeItemOffers'];
				if(@$frRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `id` IN ('".str_replace(",","','",$_SESSION[$cCart][$promoRef]['freeItems'])."')")){
					while($frRow=processDB('assoc',$frRes)){
						//if this item is already in the cart, remove it here and reduce the item count and cart weight accordingly 
						#### SKIP FOR NOW - THIS CAN CHANGE THE COST TOTAL CALCULATIONS, WHICH MAY AFFECT WHETHER OR NOT THE CURRENT PROMO IS EVEN AVAILABLE, CREATING A LOGIC LOOP ####
						#if(array_key_exists('item'.$frRow['id'],$_SESSION[$cCart]['items'])){error_log('array key exists');
						#	$_SESSION[$cCart]['itemCount']-=$_SESSION[$cCart]['items']['item'.$frRow['id']]['qty'];
						#	$_SESSION[$cCart]['cartWeightTotal']-=($_SESSION[$cCart]['items']['item'.$frRow['id']]['weight']*$_SESSION[$cCart]['items']['item'.$frRow['id']]['qty']);
						#	unset($_SESSION[$cCart]['items']['item'.$frRow['id']]);
						#}
						//update cart item count and shipping values with this free item
						$_SESSION[$cCart]['itemCount']+=1;
						$_SESSION[$cCart]['cartWeightTotal']+=$frRow['weight']; ### SHOULD PROBABLY HAVE FREE SHIPPING WITH A CODE THAT CONTAINS A FREE ITEM, SINCE THE USER MAY NOT HAVE CONTROL OVER RECEIVING THIS ITEM ###
                  if(!$frRow['noFreeShip'] && ($frRow['freeShip'] || $frRow['noShip'])){$_SESSION['cart']['freeShipCt']++;} //taken from estore-cart-content cart processing - needed here to preserve item-based free shipping
						if(!$frRow['noShip'] && ($frRow['itemType']=='physical'||($frRow['itemType']=='multi_type'&&!$fRow['noPhysical']))){$_SESSION[$cCart]['shipOrder']=1;}
						//check to see if any parameters for this item were already stored in the $_SESSION[$cCart]['promoItemsSaved'] array
						//if so - use the saved promo item info, if not, add a new promo item to the cart
						$pItmFound=0; $ckKeys=array('promoItem'.$frRow['id']);
						if($frRow['invType']=='multiple' && $frRow['invArray']){
							$invArr=unserialize($frRow['invArray'],['allowed_classes'=>false]);
							foreach($invArr as $invK => $invD){$ckKeys[]='promoItem'.$frRow['id'].' '.$invK;}
						}
						foreach($ckKeys as $ckKey){
							if($_SESSION[$cCart]['promoItemsSaved'][$ckKey]){//error_log('promo saved found: '.$ckKey);
								$_SESSION[$cCart]['items']=array_merge(array($ckKey=>$_SESSION[$cCart]['promoItemsSaved'][$ckKey]),$_SESSION[$cCart]['items']); 
								$pItmFound=1; break;
							}
						}
						if(!$pItmFound){
							updateItem('promoItem'.$frRow['id'],$frRow['id'],array('qty'=>1,'qtyFixed'=>1,'price'=>0,'onSale'=>0,'salePrice'=>0));
							$_SESSION[$cCart]['items']['promoItem'.$frRow['id']]['promoCode']=$_SESSION[$cCart][$promoRef]['code']; //also add the promo code that brings this free item to the item values
						}
						#ob_start();var_dump($_SESSION[$cCart]['items']['promoItem'.$frRow['id']]);$tmp=ob_get_clean();error_log($tmp);
						if(!$ajaxUpdate){addCartRowHTML('promoItem'.$frRow['id'],$_SESSION[$cCart]['items']['promoItem'.$frRow['id']]);} //generate the HTML table row for this item if NOT running an ajax update
					}
				}
			}
		}
		//lastly, if bulk discount CANNOT be used in conjunction with a promo or auto promo code AND there is a promo discount value (auto and regular combined) then CLEAR the bulk discount value here
		if($_SESSION['masterPrefs']['bulkAndPromoOK']!='yes' && $totalPromoValue>0 && @$_SESSION[$cCart]['bulkDiscount']['value']>0){$_SESSION[$cCart]['bulkDiscount']['value']=0;$_SESSION[$cCart]['bulkDiscount']['promoBlocked']=1;}
	}
	
	#error_log('type: '.$promoRef.', code: '.$_SESSION[$cCart][$promoRef]['code'].', calcTotal: '.$_SESSION[$cCart][$promoRef]['calcTotal'].', value: '.$_SESSION[$cCart][$promoRef]['value'].', free items: '.$_SESSION[$cCart][$promoRef]['freeItems']);
	//return any generated alert info
	return $promoAlert;
}

//6-13-23 DBH - if this cart includes a membership, update as needed for promo or no promo free trial days
function checkMemFreeTrialOpts($promoAlert=array(),$itmAct=''){ #error_log('checkMemFreeTrialOpts, itmAct: '.$itmAct);
   if(accessData('accountsActive') && accessData('accountMemberships') && accessData('accountMembershipFreeTrialDays')){
      $promoData=$_SESSION['cart']['promoCode']??array();
      $promoType=$promoData['pType']??'none';
      //any membership cart item updates will be handled by estore-cart-content code, which will update cart items with or without an active promo
      if($promoType=='trial' && !$_SESSION['cart']['items']['itemMembership']){
         if(!accessData('accountMembershipLandingPage')){$promoAlert[]='Sorry, new membership signup is currently unavailable';} //there must be a membership sgnup 
         elseif(accessData('accountMembershipFreeTrialDefault')&&accessData('accountCheckPostPurchase')){ //3-16-24 DBH - go directly to cart if requested, skipping membership options overlay
            addMembershipToCart($itmAct);
         }else{
            $memPage=processDB('queryAssoc',"SELECT `id` FROM `_page_setup` WHERE `lookupURL`='".str_replace('/','',accessData('accountMembershipLandingPage'))."' LIMIT 1");
            $promoAlert[]='<script>$(document).ready(function(){showPopDiv(\'fl\','.$memPage['id'].',\'_page_setup\');});</script>';
         }
      }elseif($_SESSION['cart']['items']['itemMembership']){ //process here regardless of promo code if a membership is present in the cart
         //setup shared notes that may be added together here or ni the overlay after terms acceptance
         $itmKey='itemMembership'; $itemVals=$_SESSION['cart']['items'][$itmKey];
         //trial cannot be used by an account that already has a membership, next check user entered promo code, then any trial days saved with the item, then global trial days
         $trialDays=!empty($_SESSION['usract']['memExpDate'])?0:(intval($promoType=='trial'?$promoData['trialDays']:(!empty($itemVals['trialDays'])?$itemVals['trialDays']:($_SESSION['masterPrefs']['memFreeTrialDays']??0))));
         #error_log('trialDays: '.$trialDays);
         //pmt frequency notes
         if($trialDays>0){
            $_SESSION['cart']['items'][$itmKey]['freeTrialNote']=$trialDays.' day free trial';
            if($itemVals['pmtFreq']){
               $frq=stripos($itemVals['pmtFreq'],'month')!==false?'/mo':(stripos($itemVals['pmtFreq'],'year')!==false||stripos($itemVals['pmtFreq'],'annual')!==false?'/yr':' '.$itemVals['pmtFreq']);
               $_SESSION['cart']['items'][$itmKey]['pmtStartNote']='$'.$itemVals['price'].$frq.' beginning '.date("n-j-y",strtotime(date("n/j/y",time()).' + '.intval($trialDays).' days'));
            }
         }
         //kill the free trial if this user already has or had a membership, the promo is not a free trial promo and there is no automatic free trial, or the trial terms were not accepted
         #if($_SESSION['usract']['memExpDate']||($promoType!='trial'&&!$_SESSION['masterPrefs']['memFreeTrialDays'])||(accessData('accountMembershipFreeTrialTerms') && !$itemVals['memTermsAccepted'])){
         if(!$trialDays||(accessData('accountMembershipFreeTrialTerms') && !$itemVals['memTermsAccepted'])){#error_log('terms not accepted, remove trial payment delay');
            if(!$itemVals['itemTotal']&&$itemVals['price']>0){ //also increment the overall cart total to reflect adding this price in if it was set to zero previously (by free trial usage)
               $_SESSION['cart']['cartTotal']+=$itemVals['price'];
               $_SESSION['cart']['items'][$itmKey]['itemTotal']=$itemVals['price'];
            }
            $_SESSION['cart']['items'][$itmKey]['pmtDelay']=0; 
            $_SESSION['cart']['items'][$itmKey]['pmtDelayAmt']=0;
            $_SESSION['cart']['items'][$itmKey]['memTermsAccepted']=0; //reset terms acceptance
            $_SESSION['cart']['items'][$itmKey]['notes']=$itemVals['autoRenewNote']; //remove free trial language from the notes, leaving only the auto renewal note
            //if prohibiting use of a user entered free trial promo code because this account has or had an existing membership, flag an alert
            if($_SESSION['usract']['memExpDate'] && $promoType=='trial'){$promoAlert[]='Sorry, this free trial promo is no longer available.';}
            //if the current user has not accepted the free trial terms, show the terms before allowing the free trial
            #elseif(($promoType=='trial'||$_SESSION['masterPrefs']['memFreeTrialDays']) && accessData('accountMembershipFreeTrialTerms') && !$itemVals['memTermsAccepted']){
            elseif($trialDays && accessData('accountMembershipFreeTrialTerms') && !$itemVals['memTermsAccepted']){//error_log('prep terms overlay, itmAct: '.$itmAct);
               $promoAlert[]='<input id="memTermsReq" type="hidden" value="'.(!empty($_SESSION['cart']['items']['itemMembership']['trialOffer'])?'offer':'promo').'" />'.
               ($itmAct==''||$itmAct=='add'?'<script>$(document).ready(function(){membershipTermsReq(0);});</script>':''); //function in estore.js
            }
         }else{ #error_log('setup trial payment delay'); //otherwise update the membership item with trial days and auto renew note if available
            if($itemVals['itemTotal']>0){ //also decrease the overall cart total to reflect removing this price if it was not delayed by free trial usage already
               $_SESSION['cart']['cartTotal']-=$itemVals['price'];
               $_SESSION['cart']['items'][$itmKey]['itemTotal']=0;
            }
            $_SESSION['cart']['items'][$itmKey]['pmtDelay']=$trialDays*86400;
            $_SESSION['cart']['items'][$itmKey]['pmtDelayAmt']=$itemVals['price'];
            //supress promo code alerts if using a membership free trial code
            if($promoType=='trial'){
               if(($memKey=array_search('itemMembership',$_SESSION['cart']['noPromoItems']))!==false){unset($_SESSION['cart']['noPromoItems'][$memKey]);}
               if(($memKey=array_search('itemMembership',$_SESSION['cart']['noMemDiscountItems']))!==false){unset($_SESSION['cart']['noMemDiscountItems'][$memKey]);}
            }
            //combine notes (same as in free trial accept in overlay.php)
            $nts=array(); $ntCk=array('freeTrialNote','pmtStartNote','autoRenewNote');
            foreach($ntCk as $nt){if(!empty($_SESSION[$cCart]['items'][$itmKey][$nt])){$nts[]=$_SESSION[$cCart]['items'][$itmKey][$nt];}}
            $_SESSION[$cCart]['items'][$itmKey]['notes']=implode('<br />',$nts);
         }
      }
   } //close check for applicable free trial promo processing
   return $promoAlert;
}

function addMembershipToCart($itmAct=''){//error_log('addMembershipToCart, itmAct: '.$itmAct);
   global $reqVars; //2-16-26 DBH - if there is an itmAct value, this is an ajax update happening in the cart, so while we want inline variables read, we need a URL returned rather than php page redirect in the account.php script
   $rt='membership'; $inline=$itmAct!=''?2:1; $p=1; $reqVars['memTypeSelect']=accessData('accountMembershipFreeTrialDefault'); 
   require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/account.php'); exit;
}

function checkItemShippable($itemVals=array()){
   return $itemVals['itemType']=='physical' || ($itemVals['itemType']=='multi_type' && !$itemVals['noPhysical']) || ($itemVals['itemType']=='membership' && $itemVals['weight']>0)?1:0; 
}

//CART ROW HTML DISPLAY SETUP FUNCTION
function addCartRowHTML($itmKey="",$itemVals=array(),$cCart='cart'){#errorLogArray($itemVals);
	global $rowCt; #errorLogArray($itemVals);
	//generate row variables and HTML
	$trHTML=""; $rowCt++; $itmLink=$itemVals['itemLink']?$itemVals['itemLink']:
   ($itemVals['itemType']=='membership'?(accessData('accountMembershipLandingPage')?accessData('accountMembershipLandingPage'):"#"):(intval($itemVals['id'])==0?'#':accessData('altSiteRootURL').prepActionLink($itemVals['id'],'html|_estore_items',"href",urlPrepString($itemVals['title']))));
   #($itemVals['itemType']=='membership'?(accessData('accountMembershipLandingPage')?accessData('accountMembershipLandingPage'):"#"):($itemVals['itemType']=='custom'?'#':accessData('altSiteRootURL').prepActionLink($itemVals['id'],'html|_estore_items',"href",urlPrepString($itemVals['title']))));
   $promoItem=strpos($itmKey,'promoItem')===0?1:0; 
	$saleItem=$itemVals['onSale']&&$itemVals['salePrice']?1:0;
   $shippable=checkItemShippable($itemVals);
	$inventoryItem=strpos('physical multi_type donation',$itemVals['itemType'])!==false?1:0;
	$trHTML.='<tr class="'.($promoItem?'promo':($rowCt%2==0?'even':'odd')).'">';
	/*<td align="center" valign="middle"><img src="/_images/estore/remove_norm.png" id="rmvBtn'.$itemVals['cID'].'" class="handCursor" onclick="updateCart('."'remove','".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."'".');"
	onmouseover="imageSwap(\'enter\',\'rmvBtn'.$itemVals['cID'].'\');" onmouseout="imageSwap(\'leave\',\'rmvBtn'.$itemVals['cID'].'\');" /></td>*/
	 $trHTML.='<td align="center" valign="middle" width="1%" class="shopCartItemImgTD"><div>';
	//show preview if available
	if($itemVals['myimg_main']){
		$trHTML.='<a href="'.$itmLink.'" class="shopCartItemImgLink">'.imageOutput(array('outputFolder'=>'shopCart','src'=>$itemVals['myimg_main'],'format'=>'jpg','output'=>'img',
		'cropToW'=>$_SESSION['mediaDef']['shopCart']['crop'],'cropToH'=>$_SESSION['mediaDef']['shopCart']['crop'],'fillToSize'=>$_SESSION['mediaDef']['shopCart']['crop']?0:1,
		'maxW'=>$_SESSION['mediaDef']['shopCart']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopCart']['maxH'],'quality'=>$_SESSION['mediaDef']['shopCart']['quality'])).'</a>';
	}else{
		$trHTML.='--';
	}
	$trHTML.='</div></td>
	<td align="left" valign="middle" class="shopCartItemTD"><a href="'.$itmLink.'" class="shopCartItemTitle">'.nl2br($itemVals['title']).
   ($itemVals['itemType']=='membership'&&$saleItem?' &bull; <span style="font-weight:bold;color:#990000;">'.(round((1-(floatval($itemVals['salePrice'])/floatval($itemVals['price'])))*100)).'% off</span>':'').
   ($itemVals['itmOpt']&&$itemVals['optsTitle']?'<br /><span>'.$itemVals['optsTitle'].': '.$itemVals['itmOpt'].'</span>':'').'</a>'
   #.'<input type="hidden" id="itemNum_'.$itemVals['cID'].'" class="cartItemNums" value="'.($itemVals['itmOptNum']?$itemVals['itmOptNum']:$itemVals['itemNum']).'" />' //added for fbPixelUpdate() use - 5-1-24 MOORE
   #.'<input type="hidden" id="itemQty_'.$itemVals['cID'].'" class="cartItemQtys" value="'.$itemVals['qty'].'" />' //added for fbPixelUpdate() use - 5-1-24 MOORE
	//for now only offer opt reset for promo items - could offer for all, but need to rework opt reset system for non-promo items
	.($promoItem&&$itemVals['itmOpt']?'<a href="javascript:void(0);" onclick="updateCart('."'optReset','','','".$itemVals['cID']."',0);".'" class="shopCartItemOptReset">&#x203a;&nbsp; Change <span class="hide599">'.$itemVals['optsTitle'].'</span></a>':'') 
	.($itemVals['category']?('<div class="shopCartCatTitle mobileHide">('.$itemVals['category'].')</div>'):'')
	.(!accessData('estoreSelectOnly') && $itemVals['itmNote']?'<div class="shopCartNotes shopCartCustomerNote">'.($itemVals['noteTitle']?$itemVals['noteTitle'].':':'').
	'<div>'.nl2br($itemVals['itmNote']).'</div></div><input type="hidden" id="itmNote'.$itemVals['cID'].'" value="'.$itemVals['itmNote'].'" />':'') //CUSTOMER NOTE added 11-18-20 BLC - updated for JSD 5-17-24
	.($itemVals['itemType']!='physical' && $itemVals['itemType']!='donation' && $itemVals['itemType']!='membership' && $itemVals['itemType']!='custom' && count(accessData('estoreSetup','availableItemTypes'))>1?'<div class="shopCartNotes"><span>'.accessData('estoreSetup','availableItemTypes',$itemVals['itemType'])
	.($itemVals['itemType']=='multi_type' && !empty($itemVals['memTrial']) && !empty($_SESSION['usract']['memExpDate']) && !empty(accessData('accountMembershipFreeTrialDaysAddToExisting'))?'<br />+ '.$itemVals['memTrial'].' days of '.(accessData('accountMembershipTitleReceipt')??accessData('accountMembershipTitle')).' access':'')
   .($itemVals['itemType']=='stream'?' &#x203a; '.($itemVals['streamAccessDays']||$_SESSION['masterPrefs']['streamAccessDays']?($itemVals['streamAccessDays']?$itemVals['streamAccessDays']:$_SESSION['masterPrefs']['streamAccessDays']).' day':'unlimited').' viewing access':'').'</span></div>':'')
	.($itemVals['pickupOnly']?'<div class="shopCartNotes"><span><span>&bull; </span>Pickup Only</span></div>':'')
	.($itemVals['notes'] && !accessData('estoreSelectOnly')?'<div class="shopCartNotes shopCartUserNotes"><span><span>&bull; </span>'.$itemVals['notes'].'</span></div>':'') //Enclosing spans added for styling for DBH 8-26-21
	.($itemVals['altShipItem']&&count($_SESSION[$cCart]['items'])>1?'<div class="shopCartNotes shopCartShipNotes bold"><span>This item ships separately</span></div>':'')
	.($itemVals['noFreeShip']&&$_SESSION['masterPrefs']['freeShip']?'<div class="shopCartNotes shopCartShipNotes bold"><span>This item does not qualify for free shipping</span></div>':'')
	.($itemVals['promoAlert']?'<div class="shopCartNotes shopCartShipNotes bold"><span>'.$itemVals['promoAlert'].'</span></div>':'');

	//add price-point alert if needed
	if($saleItem && $_SESSION['masterPrefs']['pricePtAlertVal'] && $_SESSION['masterPrefs']['pricePtAlertTxt'] && floatval($_SESSION['masterPrefs']['pricePtAlertVal'])>=floatval($itemVals['salePrice'])){
		#error_log(floatval($_SESSION['masterPrefs']['pricePtAlertVal']).' - '.floatval($sRow['salePrice']));
		$trHTML.='<div class="shopCartGeneralAlert">* '.nl2br($_SESSION['masterPrefs']['pricePtAlertTxt']).' *</div>';
	}
		
	//if this item has multiple item options and each suboption has a unique item number, but none has been selected, show the option select list
	//NOTE - this should really only appear for promo added items OR direct add-to-cart links, where a specific size/option will not yet have been selected
	//MOST OF THIS select system ADAPTED FROM estore-detail.php $iOps section
	if($itemVals['invType']=='multiple' && $_SESSION['masterPrefs']['itemMultiOptionsNums'] && !$itemVals['itmOptNum']){
		$optSelectHTML=""; $optSelectCt=0; $optSelectCur='';
		@$sRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".$itemVals['id']."' LIMIT 1");
		$saleItem=$sRow['onSale']&&$sRow['salePrice']?1:0;
		$basePrice=$saleItem?$sRow['salePrice']:$sRow['price'];
		$itemOpts=$sRow['invArray']?unserialize($sRow['invArray'],['allowed_classes'=>false]):array();
		$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($sRow['inventoryHideLevel']?intval($sRow['inventoryHideLevel']):0);
		if(count($itemOpts)>0 && (!$inventoryItem || !$_SESSION['masterPrefs']['trackInventory'] || $sRow['inventory']>$outOfStockLevel)){
			foreach($itemOpts as $t=>$i){if(!$_SESSION['masterPrefs']['trackInventory'] || $i['inventory']>$outOfStockLevel){ $optSelectCt++; $optSelectCur=$t;
				$optSelectHTML.='<option value="'.$t.'">'.$t.(!$promoItem && $_SESSION['masterPrefs']['showInventory']=='yes'?' &nbsp;:&nbsp; '.($_SESSION['masterPrefs']['showInOrOutOfStock']?'In Stock':$i['inventory'].' available'):'');
				if(!$promoItem && $i['price']&&$i['dir']){
					$optPrice=$i['dir']=='more'?$basePrice+$i['price']:($i['dir']=='less'?$basePrice-$i['price']:$i['price']);
					if($optPrice<0){$optPrice=0;} //be sure the final option price is NOT below zero
					$optSelectHTML.=' &nbsp; ($'.number_format($optPrice,($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.',',').')';
				}
				$optSelectHTML.='</option>';
			}}
			//if select list entries were created, output here
			if($optSelectHTML){
            $optAlert='Please Select a '.($sRow['optsTitle']?$sRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle']).' for your '.str_replace("\n"," ",str_replace("\r\n"," ",$itemVals['title']));
				$trHTML.='<div class="shopCartItemOptsSelect"><span class="shopCartItemOptsTitle">Select <span>'.($sRow['optsTitle']?$sRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle']).'</span></span><span class="shopCartItemOptsColon">:</span> '.
				'<select id="opt_'.$itemVals['cID'].'" name="opt_'.$itemVals['cID'].'" onchange="alertOptAlt('."'".$itemVals['id']."','".$itemVals['cID']."',0);".'"><option value="">-- Select --</option>'.$optSelectHTML.'</select>
				<input type="hidden" class="shopCartItemOptsAlertTitle" value="'.$optAlert.'" /></div>';
            $GLOBALS['cartOptsReq']=$optAlert; //used to delay checkout button appearance until options are selected in estore-cart-content.php
			}
			//check for sizing chart inclusion
			if($sRow['sizeChart']){ 
				if(@processDB('queryRowCt',("SELECT * FROM `_estore_size_charts` WHERE `id`='".$sRow['sizeChart']."' AND `myimg_1`!='' AND `approved`='1' LIMIT 1"))>0){
					$trHTML.='<div><a class="shopCartItemOptsChart" href="javascript:void(0);" onclick="'."showPopDiv('fl','".$sRow['sizeChart']."','_estore_size_charts','','',1,0,'',1,'');".
					'">+ '.($sRow['optsTitle']?$sRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle']).' Chart</a></div>';
				}
			}
		}
	}
	//if this item includes an editLink, create a button for that link
	if($itemVals['editLink']&&!$promoItem&&!accessData('estoreSelectOnly')){$trHTML.='<div style="padding-top:8px;"><a href="'.$itemVals['editLink'].'" class="shopBtn2">'.($itemVals['editTitle']?$itemVals['editTitle']:'Edit This Item').'</a></div>';}
   //if this item allows auto reorder, show the current selection here, and/or allow customer to update selection
   if($itemVals['autoReorder'] && $_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals']){
      $aOpts=explode("\n",trim($_SESSION['masterPrefs']['reorderIntervals'])); $reorderSelHTML=array(); #error_log($itemVals['pmtFreq']);
      foreach($aOpts as $aOp){ $aOp=explode('=',$aOp);
         $reorderSelHTML[]='<option value="'.trim($aOp[1]).'"'.($itemVals['pmtFreq']==trim($aOp[1])?' selected':'').'>'.trim($aOp[0]).'</option>';
      }
      $ttl=$_SESSION['masterPrefs']['reorderCartNote']?nl2br($_SESSION['masterPrefs']['reorderCartNote']):'Start AutoShip for #DISCOUNT#% off future orders!';
      $trHTML.='<div class="shopCartItemReorder flex-container"><div>'.str_replace('#DISCOUNT#',$_SESSION['masterPrefs']['reorderDiscount'],$ttl).
      '<div>Save $'.number_format($itemVals['itemTotal']*(intval($_SESSION['masterPrefs']['reorderDiscount'])/100),2,'.',',').' &amp; cancel anytime in your user account</div></div><div><select 
      id="reorder_'.$itemVals['cID'].'" name="reorder_'.$itemVals['cID'].'" onchange="alertReorderAlt('."'".$itemVals['id']."','".$itemVals['cID']."',0);".'">'.
      ($_SESSION['masterPrefs']['reorderSelectDef']?'<option value="">'.$_SESSION['masterPrefs']['reorderSelectDef'].'</option>':'').'
      <option value="na" '.($itemVals['pmtFreq']=='na'?' selected':'').'>One Time Purchase</option>'.implode("\n",$reorderSelHTML).'</select></div></div>';
   }
	//add a note if this item is not shippable outside the US
	if($shippable){
		if($itemVals['noShipAlaskaHawaii']){$trHTML.='<div class="shopCartNoShipAlert"><span>This item cannot be shipped to Alaska or Hawaii</span></div>';}
      
      $showCanadaInventory=($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['canadaSeparateInventory'];
      $showCanadaNotes=!$_SESSION['masterPrefs']['canadaContentByIP']||$_SESSION['canadaIP']?1:0;
		if($showCanadaNotes&&$itemVals['noShipCanada']){$trHTML.='<div class="shopCartNoShipAlert"><span>'.($_SESSION['masterPrefs']['canadaShippingExcludeMsg']?$_SESSION['masterPrefs']['canadaShippingExcludeMsg']:'This item cannot be shipped to Canada').'</span></div>';}
		if($showCanadaNotes&&!$itemVals['noShipCanada']&&$showCanadaInventory&&!$itemVals['invCanada']){
         $trHTML.='<div class="shopCartNoShipAlert"><span>'.($_SESSION['masterPrefs']['canadaNoInventoryMsg']?$_SESSION['masterPrefs']['canadaNoInventoryMsg']:'This item is currently unavailable in Canada').'</span></div>';
      }
      if($itemVals['noShipGlobal']){$trHTML.='<div class="shopCartNoShipAlert"><span>This item cannot be shipped outside of the US</span></div>';}
		if($_SESSION['masterPrefs']['showBackordered']&&$itemVals['backorderedUntil']&&$itemVals['backorderedUntil']>time()){$trHTML.='<div class="shopCartBackordered"><span>Backordered until '.date("n/j/y",$itemVals['backorderedUntil']).'</span></div>';}
	}
   
   if(!empty($itemVals['formReq']) && empty($itemVals['formSub'])){$trHTML.='<input type="hidden" id="itmFormReq_'.alphaNumOnly($itmKey,0,1,1,1).'" class="itmFormReq" value="'.$itmKey.'|'.intval($itemVals['formReq']).'" />';}

   if(function_exists('customCartItemAdditions')){$trHTML.=customCartItemAdditions($itemVals);} //11-22-24 SMEI added for item contract requirements
	$trHTML.='</td>';
	if($_SESSION['masterPrefs']['showInventoryCart']=='yes'&&!accessData('estoreSelectOnly')){$trHTML.='<td align="center" valign="middle" class="shopCartStatus">'.(!$inventoryItem||$promoItem?'--':($_SESSION['masterPrefs']['showInOrOutOfStock']?'In Stock':$itemVals['inventory'].' avail<span class="hide479">able</span>')).'</td>';}
	$trHTML.='<td align="center" valign="middle">';
   if(accessData('estoreSelectOnly')&&accessData('estoreSelectUserNotes')){ //JSD client portal
		$trHTML.='<textarea class="shopCartItemNotesInput" name="itmNote'.$itemVals['cID'].'" id="itmNote'.$itemVals['cID'].'" placeholder="Notes..."
		onkeyup="saveCartItemNotes('."'".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."'".');">'.($itemVals['notes']??"").'</textarea>';
	}else{
		$trHTML.='<form name="qty_'.$itemVals['cID'].'Form" id="qty_'.$itemVals['cID'].'Form" style="margin:0px;padding:0px;" onsubmit="updateCart('."'qty','".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."',0);return false;".'">';
      //if qtyFixed==1, then only display the quantity - it is NOT editable
      if($promoItem||$itemVals['qtyFixed']){
         $trHTML.=$itemVals['qty']?$itemVals['qty']:1;
      }else{
         $trHTML.='<div class="shopCartItemQtyDiv" style="display:none;"><a href="javascript:void(0);" onclick="incrementItemQty('."'".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."','-')".
         '">&ndash;</a><span id="qty_'.$itemVals['cID'].'Disp">'.$itemVals['qty'].'</span><a href="javascript:void(0);" onclick="incrementItemQty('."'".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."','+')".'">+</a></div>'.
         
         '<input id="qty_'.$itemVals['cID'].'" type="text" value="'.$itemVals['qty'].'" class="shopCartItemQty" onkeyup="alertQtyAlt('."'".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."',0);".'" />'.
         
         '<div class="shopCartItemQtyUpdate" id="qtyUpdateDiv_'.$itemVals['cID'].'"><a 
         href="javascript:void(0);" onclick="updateCart('."'qty','".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."',0);".'" 
         class="shopCartUpdateBtn">Update&nbsp;Qty&nbsp;&#x00bb;</a></div>';
      }
      $trHTML.='</form>';
   }
	$trHTML.='</td>
	<td align="right" valign="middle" class="shopCartPrice">';
   if(accessData('estoreSelectOnly')&&accessData('estoreSelectHideCost')){ //JSD white label site only shows remove button
		$trHTML.='<div class="shopCartItemOpts" style="margin-top:0px;"><a href="javascript:updateCart('."'remove','".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."'".');">Remove</a></div>';
   }else{
      $trHTML.=($promoItem||($_SESSION[$cCart]['items'][$itmKey]['itemTotal']==0&&!$_SESSION[$cCart]['items'][$itmKey]['pmtDelay'])?
      '<span class="shopCartFreePrice">Free Item'.($_SESSION[$cCart]['items'][$itmKey]['promoCode']?'<span class="shopCartFreeCode"><br />('.$_SESSION[$cCart]['items'][$itmKey]['promoCode'].')</span>':'').'</span>':
      (($saleItem?'<span class="shopCartSalePrice">':'').'$'.number_format($itemVals['itemTotal'],2,'.',',').($_SESSION['masterPrefs']['currencyCodeDisp']?'<span class="shopCartCurrencyCode">'.$_SESSION['masterPrefs']['currencyCodeDisp'].'</span>':'').
      ($itemVals['itemTotal']>($itemVals[$saleItem?'salePrice':'price'])?'<span class="shopCartPerItemPrice"><br />$'.number_format($itemVals[$saleItem?'salePrice':'price'],2,'.',',').'/ea</span>':'').
      #($itemVals['itemType']=='membership' && $itemVals['memOpt'] && $itemVals['autoRenew']?'<span class="shopCartPerItemPrice"><br />('.$itemVals['memOpt'].')</span>':'').
      ($saleItem?'</span>':'')));
      #if($itemVals['itemFinalTotal']<$itemVals['itemTotal']){$trHTML.='<div>Discounted Total: $'.$itemVals['itemFinalTotal'].'</div>';}
      if(!$promoItem){
         //show bulk discount alert if available
         if(!$_SESSION[$cCart]['bulkDiscount']['promoBlocked'] && $_SESSION[$cCart]['bulkDiscount']['items'][$itmKey]['percent'] && $_SESSION[$cCart]['bulkDiscount']['items'][$itmKey]['value']){
            $trHTML.='<div class="shopCartItemBulkDiscount"><span>'.$_SESSION[$cCart]['bulkDiscount']['items'][$itmKey]['percent'].'%</span> bulk discount<br />is applied below</div>';
         }
      }
      //show additional opts 
      $trHTML.='<div class="shopCartItemOpts">'.
      (!$promoItem&&accessData('txnUserAccts')&&accessData('accountWishList')&&$itemVals['itemType']!='membership'?
      '<a class="shopCartWishList" href="javascript:wishListAction('."'add-from-cart','".$itemVals['id']."','".$itemVals['itmOpt']."'".');">Move&nbsp;To Wish&nbsp;List</a>':'').'<a 
      class="shopCartRemove" href="javascript:updateCart('."'remove','".($promoItem?'promo_':'').$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."'".');"'.
      (accessData('estoreGoogleTracking')?gaShopLinkAttributes('delete',$itemVals):'')/*3-18-21 HODAG Google tracking attributes*/.'>R<span class="hide420">e</span>m<span class="hide420">o</span>v<span class="hide420">e</span></a></div>';
   }
	$trHTML.='</td></tr>';
	return $trHTML;
}

//taken from estore-shippingCalc.php and moved here - 12-6-22 LTAP
function checkOfferFreeShip($cCart='cart'){
   //if cart allows freeShip, AND all items have freeShip, OR a promocode with free shipping was used, OR the order subtotal (total after promo reduction) is over the free shipping total, prepend free shipping as the first option 
	//UNLESS the cart session indicates that free shipping cannot be used on the current cart contents
	$dstCountry=@$_SESSION[$cCart]['shipping']['country']; #set the basic destination country if available (this may be modified below)
	$dstCountryIsUSA=!$dstCountry || $dstCountry=='United States' || $dstCountry=='US' || $dstCountry=='USA'?1:0;
	$freeShipTitle=$_SESSION['masterPrefs']['freeShipTitle']?$_SESSION['masterPrefs']['freeShipTitle']:'Free Standard Shipping';
	$freeShipTotal=@floatval($_SESSION['masterPrefs']['freeShipTotal']);
	$offerFreeShip=$_SESSION[$cCart]['forceFreeShipOpt'] || (!$_SESSION[$cCart]['noFreeShip'] && ($_SESSION['masterPrefs']['freeShipIntOK']=='yes' || $dstCountryIsUSA)
   && ($_SESSION[$cCart]['freeShipCt']>=count($_SESSION[$cCart]['items']) || (@$_SESSION[$cCart]['promoCode']['useFreeShip']==1 && ($_SESSION[$cCart]['promoCode']['alwaysUsable'] || !$_SESSION[$cCart]['noPromoItems'])) 
   /* || $_SESSION['cart']['creditCode']['useFreeShip']==1*/ || @$_SESSION[$cCart]['autoPromo']['useFreeShip']==1 || ($freeShipTotal>0 && $_SESSION[$cCart]['subTotal']>=$freeShipTotal)))?1:0;
	return $offerFreeShip?$freeShipTitle:'';
}

function checkFreeShipStatus($cCart='cart'){
	global $isAdmin;
	$cCart=$isAdmin?'aCart':$cCart;
	$freeShipAvailable=0;
   if(checkOfferFreeShip($cCart)){$freeShipAvailable=1;}
	elseif($_SESSION[$cCart]['shipOpts']){
		foreach($_SESSION[$cCart]['shipOpts'] as $shipTitle => $shipCost){#error_log($shipTitle.': '.$shipCost);
			if(intval($shipCost)==0){#error_log('found free shipping');
				$freeShipAvailable=1; break;
			}
		}
	}
	//if free shipping is not currently available, see if there is an amount to spend that would make it available
	//NOTE - WE DO NOT CURRENTLY OFFER A REMAINING AMOUNT CALCULATION FOR AUTO PROMO FREE SHIPPING OFFERS
	if(!$freeShipAvailable && !$_SESSION[$cCart]['noFreeShip']){
		@$freeShipTotal=floatval($_SESSION['masterPrefs']['freeShipTotal']);
		if($freeShipTotal>0){
			$freeShipAvailable=number_format(($freeShipTotal-$_SESSION[$cCart]['subTotal']),2,'.','');
			if($freeShipAvailable<0){$freeShipAvailable=1;}
		}
	}//error_log('freeShipAvailable: '.$freeShipAvailable);
   if($_SESSION['masterPrefs']['noShippingOpts'] || (count($_SESSION[$cCart]['items'])>0 && !$_SESSION[$cCart]['shipOrder'])){$freeShipAvailable=0;}
	return $freeShipAvailable;
}

function checkoutSignupInputs(){
   if(!empty($_SESSION['canadaIP']) && !empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])){return;}
	//include newsletter signup option is no user account is currently active and newsletter subscriptions are available
	if(!$_SESSION['usract']['id'] && !$_COOKIE['usrsub'] && ($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter'] || $_SESSION['sitePanels']['_usracts']['txtMsgMarketing'])){ 
		ob_start();
		$txtMsgs=$_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] && $_SESSION['masterPrefs']['txtMsgActive']=='yes'?1:0; ?>
		<tr><td colspan="2" align="left">
			<div class="shopShopOptDivider<?php if($_SESSION['masterPrefs']['howFoundUs']){print '2';} ?>"></div></td>
		</tr><tr>
		<td align="right"><input type="checkbox" name="cartNewsletterSignup" id="cartNewsletterSignup" value="1"<?php if($_SESSION['cart']['newsletterSignup']||accessData('accountsSubscriptionsOptOut')){print ' checked';} ?> /></td>
		<td align="left">
			<div class="shopCartCheckboxText">
				<label for="cartNewsletterSignup"><?php print $_SESSION['masterPrefs']['acctSignupCheckboxMsg']?$_SESSION['masterPrefs']['acctSignupCheckboxMsg']:
				"I would like to receive occasional email newsletters and".($txtMsgs?" text message":"")." special offers from ".
				($_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SERVER['HTTP_HOST']).($txtMsgs?'<br /><span style="font-size:.85em;font-style:italic;">(msg &amp; data rates may apply)</span>':""); #<br />(you can unsubscribe at any time) ?>
				</label>
			</div>
		</td>
		</tr><?php 
		return ob_get_clean();
  }
}

function checkoutSignupProcess($rt,$reqVars){
	//save newsletter signup if requested
	$_SESSION['cart']['newsletterSignup']=$reqVars['cartNewsletterSignup']?1:0;
	#if($reqVars['cartNewsletterSignup']){$_SESSION['cart']['newsletterSignup']=1;}else{unset($_SESSION['cart']['newsletterSignup']);}
	//6-7-22 add textAlerts preferences if offering text tracking
	if(($_SESSION['masterPrefs']['txtMsgConfirmations']/* || $_SESSION['sitePanels']['_usracts']['txtMsgMarketing']*/) && $reqVars['phone']){ # && $_SESSION['masterPrefs']['txtMsgActive']=='yes'
		$_SESSION['cart']['orderPrefs']['textNum']=textMsgNumPrep($reqVars['phone'],'addPfx',$_SESSION['cart'][$rt]['country'],0);
		$_SESSION['cart']['orderPrefs']['textAlerts']=$_SESSION['cart']['orderPrefs']['textNum']&&$reqVars['textAlerts']?'yes':'no';
	}
}

function textMsgShipTracking(){ //only show for orders being shipped - a country must already be present in the shipping data
	if($_SESSION['masterPrefs']['txtMsgConfirmations'] && $_SESSION['masterPrefs']['txtMsgActive']=='yes' && $_SESSION['cart']['shipOrder'] && $_SESSION['cart']['shipping']['country']){ 
		$cCodes=array_flip(selectLists('','countryCodes','','retarray',0));
		$cCode=$cCodes[$_SESSION['cart']['shipping']['country']]?$cCodes[$_SESSION['cart']['shipping']['country']]:'US';
		#error_log($cCode.' - '.array_key_exists($cCode,accessData('txtMsgCountries')));
		if(array_key_exists($cCode,accessData('txtMsgCountries'))){
			 //check for previous opt-out for this user - cant check a number since we don't have one yet at this point
			 $eAddCk=$_SESSION['cart']['shipping']['email']?$_SESSION['cart']['shipping']['email']:($_SESSION['cart']['billing']['email']?$_SESSION['cart']['billing']['email']:$_SESSION['usract']['eAdd']);
			 @$ordCk=!$eAddCk?0:processDB("queryRowCt","SELECT `id` FROM `_estore_transactions` WHERE ".($_SESSION['usract']?"`acctID`='".$_SESSION['usract']['id']."'":"`eAdd`='".escapeString($eAddCk)."'")." AND `orderPrefs` LIKE '%textAlerts\";s:2:\"no%'");
			 @$acctCk=!$eAddCk||!$_SESSION['sitePanels']['_usracts']['txtMsgMarketing']?0:processDB("queryRowCt","SELECT `id` FROM `_usracts` WHERE ".($_SESSION['usract']?"`id`='".$_SESSION['usract']['id']."'":"`eAdd`='".escapeString($eAddCk)."'")." AND `txtMsgOptOut`!='0'");
			 if(!$ordCk&&!$acctCk){ ob_start(); ?>
				  <tr><td align="right">&nbsp;</td>
				  <td align="left"><div class="shopFieldsTextAlerts flex-container"><div><input type="checkbox" name="textAlerts" id="textAlerts" 
				  onchange="togglePhonePfx();" value="1"<?php print $_SESSION['cart']['orderPrefs']['textAlerts']=='yes'?'checked':''; ?> /></div><div><label 
				  for="textAlerts">Receive tracking updates via text message<br class="hide479" /> (msg &amp; data rates may apply)</label></div></div>
				  <script>
						function togglePhonePfx(){
							 $("#phonePfx").css('display',$("#textAlerts").prop('checked')?'inline':'none');
						}
				  </script>
				  </td>
				  </tr><?php 
				  return ob_get_clean();
			}
		}
	}
}

## END FUNCTIONS - BEGIN CART CONTENT PROCESS AND DISPLAY SETUP ##




?>