<?php #setup query to determine available items for current category or collection
if($presetCatDispCk){$cSave=$c; $c=$op; $qStrSave=$qStr;}else{$sResCt=0; $sRowCt=0;} #error_log('c: '.$c);
//select records based on provided $c value - setup standard query elements to use below
#SELECT _estore_items.dispOrder AS itmOrd, _categories.dispOrder AS catOrd, _estore_items.id, _estore_items.action, _estore_items.lookupURL, _categories.title AS catTitle 
#FROM _estore_items JOIN _categories WHERE _categories.group='_estore_items' AND _estore_items.category=_categories.id AND _estore_items.approved='1' AND _estore_items.storeShow='1' AND _estore_items.newUntil>'1389897540' 
#ORDER BY  _categories.dispOrder +0 ASC, _estore_items.dispOrder+0 ASC
$shopCategorized=$_SESSION['masterPrefs']['shopCategorized'];
$shopMultiCats=$_SESSION['masterPrefs']['shopMultiCats']; //controls category search setup below
$shopSecondaryCats=$_SESSION['masterPrefs']['shopSecondaryCats'];
$shopMultiSubCats=$_SESSION['masterPrefs']['shopMultiSubCats']; //3-5-21 MAS - if using subCatGroups AND multi-cats,  each sub cat has ONLY the value assigned in the sub cat editor, meaning the value in the item record is only the category ID, not any text/descriptive text (unlike zubaz)
$showInStoreOpt=!$_SESSION['masterPrefs']['storeShowIgnore'] && ($_SESSION['masterPrefs']['shopCollections']||$_SESSION['masterPrefs']['storeShowCheckbox'])?1:0; //taken from _estore_items.php
$shopPublishedCats="";
#if($shopCategorized){
#   $ctzRow=processDB("queryAssoc","SELECT GROUP_CONCAT(id) AS catIDs FROM _categories WHERE (`group`='_estore_items' OR `group`='_estore_collections') AND `approved`='1' ORDER BY `dispOrder` ASC");
#   $shopPublishedCats=$ctzRow['catIDs'];
#}
$grp=$shopCategorized&&$scType!='Category'?" GROUP BY _estore_items.id ":"";
$sel="SELECT _estore_items.id, _estore_items.action, _estore_items.lookupURL".
(/*$_SESSION['masterPrefs']['subCats']||*/($_SESSION['masterPrefs']['shopSubCatGroups']&&$shopMultiSubCats)?", _estore_items.subcategory":""). //3-5-21 MAS added for subcategory groups - used in estore-content.php to gather records into subcat groups if needed
($shopCategorized?", _categories.dispOrder AS catOrd, _categories.title AS catTitle":"").
($c=='sale'?($_SESSION['masterPrefs']['shopSaleCatsCustomOrder']?", _categories.".$_SESSION['masterPrefs']['shopSaleCatsCustomOrder']." AS catSaleOrd":"").", _estore_items.invArray":""); //NOTE - $_SESSION['masterPrefs']['shopSaleCatsCustomOrder'] should be a column name
$frm=" FROM _estore_items".($shopCategorized?" JOIN _categories":"");
#$whr=" WHERE _estore_items.approved='1' ".($scType!='Collection'?"AND _estore_items.storeShow='1' ":"").($shopCategorized?"AND _estore_items.category!='' AND _estore_items.category=_categories.id":"").
$whr=" WHERE _estore_items.approved='1' AND _estore_items.myimg_main!=''".($scType!='Collection' && $showInStoreOpt?" AND _estore_items.storeShow='1'":"").
($c!='sale' && $_SESSION['masterPrefs']['showSaleCatOnly'] && array_key_exists('sale',$_SESSION['masterPrefs']['presetCats'])?" AND `saleCatOnly`!='1'":'').
// 11-10-20 ADDED _categories.approved here - will this cause any issues for mult-cat stores
($shopCategorized?" AND _estore_items.category!='' AND (_categories.group='_estore_items' OR _categories.group='_estore_collections') AND _categories.approved='1'"
#($shopCategorized?" AND _estore_items.category!='' AND (_categories.group='_estore_items' OR _categories.group='_estore_collections') AND (_categories.approved='1'"." AND _categories.id IN (".$shopPublishedCats.")"/*.($shopMultiCats?" OR _estore_items.category LIKE '%~%'":"")*/.")" 
//IF we're NOT looking up a specific category, only include items with direct category matches OR for multicat situations, use GROUP BY _estore_items.id (set above) so that we only have ONE result for each product (instead of looking at only first cat since it may be unpublished)
.($scType!='Category'?" AND (_estore_items.category=".(!$shopMultiCats?"_categories.id":"CONCAT('',_categories.id) OR _estore_items.category LIKE CONCAT('%|',_categories.id) OR _estore_items.category LIKE CONCAT('%|',_categories.id,'~%')").")":"")
#.($scType!='Category'?" AND (_estore_items.category=".(!$shopMultiCats?"_categories.id":"CONCAT('',_categories.id) OR _estore_items.category LIKE CONCAT('|',_categories.id) OR _estore_items.category LIKE CONCAT('|',_categories.id,'~%'))"):"")
#.($scType!='Category'?" AND (_estore_items.category=_categories.id OR _estore_items.category LIKE CONCAT('|',_categories.id) OR _estore_items.category LIKE CONCAT('|',_categories.id,'~%'))":"")
#.($shopMultiCats?" AND (_estore_items.category LIKE CONCAT('%|',_categories.id) OR _estore_items.category LIKE CONCAT('%|',_categories.id,'~%'))":" AND _estore_items.category=_categories.id")
#."AND (_estore_items.category=_categories.id OR _estore_items.category LIKE CONCAT('%|',_categories.id) OR _estore_items.category LIKE CONCAT('%|',_categories.id,'~%'))"
#."AND (_estore_items.category LIKE CONCAT('%|',_categories.id) OR _estore_items.category LIKE CONCAT('%|',_categories.id,'~%'))"
:"").($_SESSION['masterPrefs']['usrAcctReqForViewing']&&!$_SESSION['usract']['id']?" AND `userAcctReq`!='1'":"").($_SESSION['masterPrefs']['memAcctReqForViewing']&&!$_SESSION['usract']['memStoreAccess']?" AND `memAcctReq`!='1'":"").
($_SESSION['masterPrefs']['presetCats']['clearance']?" AND _estore_items.clearance".($c!='clearance'?"!":"")."='1'":''); //JSD
$invHideLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):0;
$inv=($_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showSoldOut']!='yes'?" AND (_estore_items.itemType!='physical' OR _estore_items.inventory>'".$invHideLevel."')":"");
$ordCats="";
//setup shop category ordering values - we STILL want top level categories grouped together when doing alternate ordering, by price, etc, so ordCats may be used below with additional alternate ordering
if($shopCategorized){
	//first order by freeform ordering input in category data if that option is available - also ALWAYS include the regular category dispOrder as not every category may have been given a freeform ordering value
	if($c=='sale' && $_SESSION['masterPrefs']['shopSaleCatsCustomOrder']){$ordCats="catSaleOrd=0, CAST(catSaleOrd AS SIGNED) ASC";}
	if($c!='all' && !$shopMultiCats){ //11-14-23 HODAG - if using mulit-cat setup, DONT order by categories, as each item may exist in multiple cats AND already has an independent overall order value we should use
      $ordCats.=($ordCats?", ":"")."_categories.dispOrder+0 ".($c=='sale'&&$_SESSION['masterPrefs']['shopSaleCatsReverse']?'DESC':'ASC');
   }
}
//setup overall standard order
$defOrd=$_SESSION['masterPrefs']['noDisplayOrder']?"":" ORDER BY _estore_items.dispOrder+0 ASC";
$ord=" ORDER BY ".($ordCats?$ordCats.", ":"").($_SESSION['masterPrefs']['noDisplayOrder']||($_SESSION['masterPrefs']['shopSaleOrderByTitle']&&($c=='sale'||$scType=='PromoPage'))?"_estore_items.title ASC":"_estore_items.dispOrder+0 ASC");

$pfx=$sel.$frm.$whr; 
$sfx=$inv.$grp.$ord; 
$qStr=""; 
//create final record query
if(!$presetCatDispCk){ //skip admin category selection if only running presetCatDispCk to determine preset cat availability in nav
	//PROCESS grouped subcategories REGARDLESS of scType as long as we're not on a SubCategory type already (these subcats may apply to preset categories as well)
	if(strpos($scType,'SubCat')===false){
		//grouped subcategories - either entire group or a specific group value
		if($sSubCatGroup){
			if($shopMultiSubCats){$pfx.=" AND (_estore_items.subcategory='".$c."' OR _estore_items.subcategory LIKE '%|".$c."' OR  _estore_items.subcategory LIKE '%|".$c."~%')";}
			else{$pfx.=" AND _estore_items.subcat_".$sSubCatGroupID.($sSubCat?"='".escapeString($sSubCat)."'":"!=''");}
		}
		//add any additional subcat group value filters passed as URL arguments (setup in index.php)
		if($subCatGroups && !$shopMultiSubCats){
			foreach($subCatGroups as $sbCol => $sbGroup){
				if($sbGroup['filterVal']&&!$sbGroup['altFilter']){$pfx.=" AND _estore_items.subcat_".$sbGroup['id']."='".escapeString($sbGroup['filterVal'])."'";}
			}
		}
	}
	//process according to scType
	if($scType=='CategoryGroup'&&$_SESSION['masterPrefs']['shopCatGroups']){ //include all categories which share the current category group value
		//USE $cgRes ALREADY SET IN index.php (avoids an additional DB call)
		#$cgRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items' AND `".$_SESSION['masterPrefs']['shopCatGroups']."`='".str_replace('-',' ',$c)."'");
		@processDB('seek',$cgRes,0); //reset cgRes pointer as it may have been used previously
		$cgStr=""; $cg2Str="";
		while($cgRow=processDB('assoc',$cgRes)){
			$cgStr.=($cgStr?" OR ":"")."_estore_items.category='".$cgRow['id']."' OR _estore_items.category LIKE '%|".$cgRow['id']."' OR _estore_items.category LIKE '%|".$cgRow['id']."~%'".
			($shopSecondaryCats?" OR _estore_items.addlCats='".$cgRow['id']."' OR _estore_items.addlCats LIKE '%|".$cgRow['id']."' OR _estore_items.addlCats LIKE '%|".$cgRow['id']."~%'":"");
			$cg2Str.=($cg2Str?" OR ":"")."_categories.id='".$cgRow['id']."'";
		}
		if($cgStr){
			$pfx.=" AND (".$cg2Str.")"." AND (".$cgStr.")"; 
			if($sSubCat&&!$sSubCatGroup){$sfx=$inv.$defOrd;} //clear sfx if sSubCat is available - 5/17/24 - keep inventory and def order, not sure why we wouldn't want this?
		}
	}
	if($scType=='Category'){ #error_log('cat check, sSubCat: '.$sSubCat); 
      if($_SESSION['sitePanels']['_estore_items']['showSubcat']){ //4-15-24 CavCom - setup extra category searching IF using in-line subcategories for the current store
         $ckCats=array(); $catStr=""; $crCatFound=0;
         $alcRes=processDB('query',"SELECT `id`,`subcat` FROM `_categories` WHERE `group`='_estore_items' ORDER BY `dispOrder` ASC");
         while($alcRow=processDB('assoc',$alcRes)){#errorLogArray($alcRow);
            if($alcRow['id']==$c){
               $crCatFound=1; $ckCats[]=$alcRow['id']; if($alcRow['subcat']){break;}
            }elseif($crCatFound==1){
               if(!$alcRow['subcat']){break;}
               else{$ckCats[]=$alcRow['id'];}
            }
         }
         foreach($ckCats as $ckC){
            $catStr.=($catStr?" OR ":"")."(_categories.id='".$ckC."' AND (_estore_items.category='".$ckC."' OR _estore_items.category LIKE '%|".$ckC."' OR _estore_items.category LIKE '%|".$ckC."~%'".
            ($shopSecondaryCats?" OR _estore_items.addlCats='".$ckC."' OR _estore_items.addlCats LIKE '%|".$ckC."' OR _estore_items.addlCats LIKE '%|".$ckC."~%'":"").'))';
         }
         $pfx.=" AND (".$catStr.")";
      }else{ //single category search
         $pfx.=" AND _categories.id='".$c."' AND (_estore_items.category='".$c."' OR _estore_items.category LIKE '%|".$c."' OR _estore_items.category LIKE '%|".$c."~%'".
         ($shopSecondaryCats?" OR _estore_items.addlCats='".$c."' OR _estore_items.addlCats LIKE '%|".$c."' OR _estore_items.addlCats LIKE '%|".$c."~%'":"").')';
      }
		if($sSubCat&&!$sSubCatGroup){$sfx=$inv.$defOrd;} //clear sfx if sSubCat is available - 5/17/24 - keep inventory and def order, not sure why we wouldn't want this?
	} 
	if($scType=='SubCategory'||($scType=='Category'&&$sSubCat&&!$sSubCatGroup)){ //SubCategory query will also be added to Category scType if a non-subCatGroup subCat value is available
		$cCk=escapeString($scType=='Category'?$sSubCat:$c);
		$pfx.=" AND (_estore_items.subcategory='".$cCk."' OR _estore_items.subcategory LIKE '%,".$cCk.",%' OR _estore_items.subcategory LIKE '".$cCk.",%' OR _estore_items.subcategory LIKE '%,".$cCk."')";
	}
	if($scType=='SubCategoryGroup'){ //show all records that have some value for the current subcat group
		$pfx.=$shopMultiSubCats?" AND (_estore_items.subcategory='".$c."' OR _estore_items.subcategory LIKE '%|".$c."' OR _estore_items.subcategory LIKE '%|".$c."~%')":" AND _estore_items.subcat_".$c."!=''";
	}
	if($scType=='SubCategoryGroupValue'){ //only show records for current subcat group value ## NOTE WE SHOULD NEVER GET HERE ## should ALWAYS have a category group and NOT JUST a group value
		$cCk=escapeString(str_replace('-',' ',$c));
		$pfx.=" AND _estore_items.subcat_".$scGroupCol."='".$cCk."'";
	}
	if($scType=='Collection'){
		$itmData=unserialize($scRow['galleryData'],['allowed_classes'=>false]); $itmIDs=array();
		foreach($itmData as $item => $data){$itmIDs[]=$data['recID'];}
		$itmIDs=array_unique($itmIDs); //keep the ID ordering specified in the collection
		$pfx.=" AND _estore_items.id IN (".implode(',',$itmIDs).") ".$inv." ORDER BY FIELD(_estore_items.id,".implode(',',$itmIDs).")"; 
		$sfx=""; //clear suffix
	}
	if($scType=='PromoPage'){
		//first check to see if this is the blowout sale page
		if($_SESSION['masterPrefs']['blowoutSalePageOpts'] && $_SESSION["masterPrefs"]['blowoutSaleAmt'] && $_SESSION['masterPrefs']['blowoutSaleURL'] && $sCat==$_SESSION['masterPrefs']['blowoutSaleURL']){
			$pfx.=" AND _estore_items.salePrice<='".number_format(floatval($_SESSION["masterPrefs"]['blowoutSaleAmt']),2,'.','')."'";
		}elseif(!$GLOBALS["estorePrefs"]['storewidePromos']['_'.$c]){
			$pfx.=" AND _estore_items.id='123123123'"; //KILL this page if a matching promo page group cannot be found by requesting a single non-existant product ID
		}else{
			$pmRow=$GLOBALS["estorePrefs"]['storewidePromos']['_'.$c]; $catQ=array(); $sCatQ=array();
			$assocCats=$pmRow['assocCats'] && $pmRow['assocCats']!='a:0:{}'?unserialize($pmRow['assocCats'],['allowed_classes'=>false]):array();
			$assocSubCatGroups=$pmRow['assocSubCatGroups'] && $pmRow['assocSubCatGroups']!='a:0:{}'?unserialize($pmRow['assocSubCatGroups'],['allowed_classes'=>false]):array(); 
			//add any category restrictions
			foreach($assocCats as $pCat){$catQ[]="_estore_items.category='".$pCat['id']."'";}
			if(count($catQ)>0){$pfx.=" AND (".implode(' OR ',$catQ).")";}
			//add any subcategory restrictions
			foreach($assocSubCatGroups as $scK => $scV){$sCatQ['subcat_'.$scV['id']][]="_estore_items.subcat_".$scV['id']."='".$scV['txt']."'";}
			foreach($sCatQ as $sK => $sV){$pfx.=" AND (".implode(' OR ',$sV).")";}
		}
	}
}
#error_log($pfx);
//check preset categories and alternate sort options
if($c=='featured'){
	$pfx.=" AND _estore_items.featured='1'".($_SESSION['masterPrefs']['mainFeature']?" AND _estore_items.main_feature!='1'":"");
} 
if($c=='new'){
	$pfx.=" AND _estore_items.newUntil>'".time()."'";
} 
if($c=='sale'){
	//include any storewide promo discounts if available - DONT include these if we're on the blowoutSalePage - zubaz
	$pmAllQry="";
	if($_SESSION['masterPrefs']['storewidePromos'] && !$_SESSION['masterPrefs']['storewidePromosHideFromSalePage'] && (!$_SESSION['masterPrefs']['blowoutSaleURL'] || $sCat!=$_SESSION['masterPrefs']['blowoutSaleURL'])){
		foreach($_SESSION['masterPrefs']['storewidePromos'] as $pmRow){
			if($pmRow['amount']>0){ //only include storewide promos with a discount amount set
				$pmQry=""; $catQ=array(); $sCatQ=array();
				$assocCats=$pmRow['assocCats'] && $pmRow['assocCats']!='a:0:{}'?unserialize($pmRow['assocCats'],['allowed_classes'=>false]):array();
				$assocSubCatGroups=$pmRow['assocSubCatGroups'] && $pmRow['assocSubCatGroups']!='a:0:{}'?unserialize($pmRow['assocSubCatGroups'],['allowed_classes'=>false]):array(); 
				//add any category restrictions
				foreach($assocCats as $pCat){$catQ[]="_estore_items.category='".$pCat['id']."'";}
				if(count($catQ)>0){$pmQry.="(".implode(' OR ',$catQ).")";}
				//add any subcategory restrictions
				foreach($assocSubCatGroups as $scK => $scV){$sCatQ['subcat_'.$scV['id']][]="_estore_items.subcat_".$scV['id']."='".$scV['txt']."'";}
				foreach($sCatQ as $sK => $sV){$pmQry.=($pmQry?" AND ":"")."(".implode(' OR ',$sV).")";}
				//add current promo query to all promo query 
				if($pmQry){$pmAllQry.=($pmAllQry?" OR ":"")."(".$pmQry.")";}
			}
		}
	}
	//add onSale, salePrice and any sitewide promo queries to the store items query string
	$saleCatPerOpt=$_SESSION['masterPrefs']['showSaleCatPerOpt'];
	$pfx.=" AND ".($saleCatPerOpt||$pmAllQry?'((':'')."_estore_items.onSale='1' AND _estore_items.salePrice!='0'".($saleCatPerOpt||$pmAllQry?")":"").
	($saleCatPerOpt?" OR _estore_items.invArray LIKE '%\"saleCat\";s:1:\"1\"%'":"").($pmAllQry?" OR ".$pmAllQry:"").($saleCatPerOpt||$pmAllQry?")":""); #OR `saleCatOnly`='1'
} 
if($c=='web'){
	$pfx.=" AND _estore_items.webOnly='1'";
} 
if($c=='quantity'){
	$sfx=$inv." ORDER BY _estore_items.inventory ASC"; //set alternate suffix
} 
if($c=='price'||($subCatGroups && @$subCatGroups['price_sort']['filterVal'])){
	//NOTE if global or per-category sale price is in effect, it will apply to all items, so ordering should not change (and categories are grouped together)
	#$sfx=$inv." ORDER BY LEAST(_estore_items.salePrice,_estore_items.price) ".
	$pfx=str_replace("FROM",", IF(_estore_items.onSale=1,_estore_items.salePrice,_estore_items.price) as sortPrice FROM",$pfx);
	$sfx=$inv." ORDER BY ".($ordCats?$ordCats.", ":"")."sortPrice ".($subCatGroups && @$subCatGroups['price_sort']['filterVal']=='High to Low'?'DESC':'ASC'); //set alternate suffix
}

//7-11-24 HODAG - exclude noShipCanada items if looking at a Canada specific site
if($_SESSION['masterPrefs']['canadaContentByIP'] && $_SESSION['canadaIP']){$pfx.=" AND _estore_items.noShipCanada!='1'";}

//4-16-24 CavCom - add any provided custom filter string 
if(!empty($customFilterQ)){$pfx.=$customFilterQ;}
//create final query string
$qStr=$pfx.$sfx; #error_log($qStr);
if(function_exists('estoreContentCustomQry')){$qStr=estoreContentCustomQry($qStr);} //5-20-24 added for JSD White Label mods
#error_log('estore content query, c: '.$c.', q: '.$qStr);
//run initial query to determine avaialble total rows - if no products were selected, show alert
if($presetCatDispCk){$presetCatDispCk=@processDB('queryRowCt',($qStr)); $c=$cSave; $qStr=$qStrSave;}
else{$sResCt=processDB('query',$qStr); $sRowCt=@processDB('rowCt',$sResCt);} #error_log($qStr.','.$sRowCt);














?>