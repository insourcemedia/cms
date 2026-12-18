<?php //standard grid style store item thumbnails (MOORE/CAVCOM)

//increment the total thumb count (initially set to zero in estore-content.php)
$thumbsTotal++;
//setup grid item id
$gridItemID=$sRow['id'].($singleItmOpt?$singleItmOpt['rID']:'');

$badge=""; //variable for possibly showing a status badge for the current item
//check for out of stock or sold out badge
if($_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showSoldOut']=='yes'&&($sRow['itemType']=='physical'||($sRow['itemType']=='multi_type'&&!$sRow['noPhysical']))){
	$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($sRow['inventoryHideLevel']?intval($sRow['inventoryHideLevel']):0);
	$InventoryAvailable=0;
	if($sRow['invType']=='multiple' && $sRow['invArray']){//check for at least one item option with sufficient inventory
		$itemOpts=unserialize($sRow['invArray'],['allowed_classes'=>false]);
		if(count($itemOpts)>0){ 
			//if the $singleItmOpt variable was provided, this is a single sub option of a store item that is being shown individually
			//NOTE that inventory availability for the single item opt will have been determined already by the enclosing script
			if($singleItmOpt){$InventoryAvailable=1;}else{foreach($itemOpts as $t=>$i){if($i['inventory']>$outOfStockLevel){$InventoryAvailable=1;break;}}}
		}
	}elseif($sRow['inventory']>$outOfStockLevel){$InventoryAvailable=1;} //if no options, check that overall item inventory is sufficient
	//if no inventory is available, setup the appropriate thumbnail badge
	if(!$InventoryAvailable){$badge=$_SESSION['masterPrefs']['showInOrOutOfStock']?'outofstock':'soldout'; $hPos='bottom'; $label="";} #$label=$_SESSION['masterPrefs']['showInOrOutOfStock']?"Out of Stock":"Sold Out"; 
}

$sRow=checkItemDiscount($sRow); //check for auto discounts
$saleItem=$sRow['onSale'] && $sRow['salePrice']?1:0;

//setup final pricing display values
$priceRange=0;
$price=!$_SESSION['masterPrefs']['wholeDollarOnly']?number_format($sRow['price'],2,'.',','):$sRow['price'];
$salePrice=!$_SESSION['masterPrefs']['wholeDollarOnly']?number_format($sRow['salePrice'],2,'.',','):$sRow['salePrice'];
//check for a price range based on selectable item variants
if($sRow['showPriceRange'] && $sRow['invType']=='multiple'){
	$lowPrice=$highPrice=$saleItem?$salePrice:$price; 
	$invItems=unserialize($sRow['invArray'],['allowed_classes'=>false]);
	foreach($invItems as $itm){
	  $itmP=$saleItem?$salePrice:$price; //relative item prices will follow sale price if item is on sale
	  if($itm['price'] && $itm['dir']=='more'){$itmP+=floatval($itm['price']);}
	  if($itm['price'] && $itm['dir']=='less'){$itmP-=floatval($itm['price']);}
	  if($itm['price'] && $itm['dir']=='fixed'){$itmP=floatval($itm['price']);}
	  if($itmP<$lowPrice){$lowPrice=$itmP;}
	  if($itmP>$highPrice){$highPrice=$itmP;}
	}
	$lowPrice=!$_SESSION['masterPrefs']['wholeDollarOnly']?number_format($lowPrice,2,'.',','):$lowPrice;
	$highPrice=!$_SESSION['masterPrefs']['wholeDollarOnly']?number_format($highPrice,2,'.',','):$highPrice;
	$priceRange=$lowPrice!=$highPrice?1:0;
}

//get the first image for this item - NOTE that the myimg_main value WILL BE SET IN THE ADMIN - either pulled from the gallery images, OR as a separate overview image input
$thumbImg=$sRow['myimg_main']?$sRow['myimg_main']:(is_file($_SERVER['DOCUMENT_ROOT'].'/_uploads/estore_images/_source/_default.jpg')?'/_uploads/estore_images/_source/_default.jpg':'');

//make the item detail link relative to the current category - mostly for possible detail page breadcrumb trail usage - NOTE we use $sCat since $c may be an integer now
if($popDiv){$lnk="javascript:showPopDiv('st',".$sRow['id'].",'','".($singleItmOpt?$singleItmOpt['rID']:'')."');";}
else{$lnk=prepActionLink($sRow['id'],$sRow['action'],"href",$sRow['lookupURL']); 
	if($sCat && !$useItemDefURL){$lnk=str_replace('/all/','/'.($scType=='PromoPage'?'sale/':'').$sCat.'/'.($skipSubCatURL?"":($sSubCatGroupURL?$sSubCatGroupURL.'/':'').($sSubCatURL?$sSubCatURL.'/':'')),$lnk);
		if($sSubCatArgs&&!$_SESSION['masterPrefs']['shopItemNoQueryString']){$lnk.='?'.$sSubCatArgs;}
	}
}
//add preselected or single display item opt if needed
if($singleItmOpt){$lnk.=(strpos($lnk,'?')===false?'?':'&').'sglop='.$singleItmOpt['rID'];}	
$imgFill=$sRow['thumbDisp']=='Fill'||!empty($_SESSION['mediaDef']['shopThumb']['cropToFill'])?1:0;
$imgData=imageOutput(array('src'=>$thumbImg,'output'=>'array','outputFolder'=>'grid_thumb'.($imgFill?'_crop':''),'maxW'=>$_SESSION['mediaDef']['shopThumb']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopThumb']['maxH'],'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>$imgFill?1:0,'cropToH'=>$imgFill?1:0,'fillToSize'=>$imgFill?0:1));

//see if there is an alt tag value in the gallery data to use for the grid thumbnail
$thumbAlt="";
if(!$_SESSION['masterPrefs']['separateOverviewImg'] && !$_SESSION['masterPrefs']['singleImageOnly'] && $sRow['galleryData']){
	$gallery=unserialize($sRow['galleryData'],['allowed_classes'=>false]);
	foreach($gallery as $item){$thumbAlt=$item['alt']?$item['alt']:""; break;} //ONLY check the first image for an alt tag (immedate break)
}
$thumbAlt=alphaNumOnly(($thumbAlt?$thumbAlt:$sRow['title']),"\-",0,1);
$purchaseBlocked=!empty($_SESSION['masterPrefs']['usrAcctReqForPricing']) && empty($_SESSION['usract']['id'])?1:0; //greensworld
$hasDownloads=$sRow['itemType']=='download'||($sRow['itemType']=='multi_type'&&($sRow['multiFiles']||$sRow["libfile_file"]))?1:0; //set variable for downloadable items badge
$addToCart=!empty($_SESSION['masterPrefs']['directAddToCart'])?1:0;

//3-18-21 HODAG Google track attributes
$gaAttributesItem=accessData('estoreGoogleTracking')&&function_exists('gaShopLinkAttributes')?' '.gaShopLinkAttributes('item',$sRow,$thumbsTotal):'';
$gaAttributesAdd=accessData('estoreGoogleTracking')&&function_exists('gaShopLinkAttributes')?' '.gaShopLinkAttributes('add',$sRow,$thumbsTotal):'';
//5-3-23 add click tracking function for Brad DBH - setup site-functions.php
$gaTrack=function_exists('storeItemClickTrack')?storeItemClickTrack($sRow,$saleItem,$thumbsTotal):''; //alphaNumOnly($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0

$defImg=!empty($_SESSION['mediaDef']['shopThumb']['defImgPath'])?$_SESSION['mediaDef']['shopThumb']['defImgPath']:'/_uploads/_defaults/_source/square-'.$_SESSION['mediaDef']['shopThumb']['maxW'].'.png"';

//setup tile HTML / 4-16-24 TWRP - DONT do any dynamic loading of related items since there position on the page can change AFTER loading when user clicks through the data tabs
$thumbTitle='<div class="shopItemTitle">'.(!empty($sRow['catTitle']) && !empty($_SESSION['mediaDef']['shopThumb']['titleCatPrefix'])?'<span>'.$sRow['catTitle'].':</span>':'').
nl2br($sRow['title']).($hasDownloads?'<div>'.($sRow['itemType']=='multi_type'?'Includes ':'').'Digital Download</div>':'').
($addToCart&&$saleItem&&!$purchaseBlocked&&!$sRow['outOfStock']&&$badge!='outofstock'?'<div class="shopItemSaleBadge">Sale</div>':'').'</div>';
print '
<div class="shopItem animate-item'.(!empty($relatedItemsSetup)?' animated-item':'').($sRow['thumbDisp']?' shopItemThumb'.$sRow['thumbDisp']:'').($addToCart?" shopItemDirectAdd":"").'" id="shopItemEnclose'.$gridItemID.'">
   <div onclick="'.$gaTrack.'pageFade(\''.$lnk.'\');'.'"'.$gaAttributesItem.'>
      <div> 
         <div>
            <a id="shopItem'.$gridItemID.'"></a>
            '.(empty($_SESSION['mediaDef']['shopThumb']['titlePos'])||$_SESSION['mediaDef']['shopThumb']['titlePos']=='top'?$thumbTitle:'').'
            <div id="shopItemThumbEnclose'.$gridItemID.'" class="shopItemThumbEnclose">
               <img id="shopItemThumb'.$gridItemID.'" class="shopItemThumb'.(!empty($relatedItemsSetup)?'" src="'.$imgData[3].'"':' lazy" data-src="'.$imgData[3].'" src="'.$defImg.'"').
               ' align="absbottom" alt="'.$thumbAlt.'" />'.//use default image to avoid CLS hit
               //apply the badges if needed
               ($hasDownloads?'<div class="shopThumbImgBadgeDownload"></div>':'').
               /*($badge && $_SESSION['masterPrefs']['showItemBadges']?'<div id="shopThumbImgDivBadge'.$gridItemID.'" class="shopThumbImgDivBadge'.$badge.'"></div>':'').*/'
            </div>
         </div>'. //9-26-24 TWRP - extra outOfStockAlertTxt with optional product ID variable
         ($sRow['outOfStock']||$badge=='outofstock'?'<div class="shopItemOutOfStock">'.(!empty($_SESSION['masterPrefs']['outOfStockAlertTxt'])?str_replace('<pid>',$sRow['id'],$_SESSION['masterPrefs']['outOfStockAlertTxt']):'Out Of Stock').'</div>':'
         <div class="shopItemPrice flex-container'.($saleItem&&!$purchaseBlocked?' shopItemSalePrice':'').'">'.
            ($saleItem&&!$purchaseBlocked?'<div class="saleDisp">Sale</div>':'').
            '<div class="priceDisp"><span>'.
               ($purchaseBlocked?'&nbsp;':
               (!$priceRange?'$'.$price:($saleItem?'':'$'.$lowPrice.' - $'.$highPrice)).
               ($saleItem?'</span><span>$'.($priceRange?$lowPrice.' - $'.$highPrice:$salePrice):'')).'</span>
            </div>'.
            ($purchaseBlocked?'':
            ($addToCart?'<div class="addToCartDisp" onclick="'.$gaTrack.'pageFade(\'/estore-cart?ia='.urlencode(base64_encode($sRow['id'].'|add')).'\');event.stopPropagation();"'.$gaAttributesAdd.'><span>Add To Cart</span><span></span></div>':
            '<div class="detailsDisp'.(isMobileDevice()?'':' btnArrowAnim').'" onclick="'.$gaTrack.'pageFade(\''.$lnk.'\');"'.$gaAttributesItem.'><span>Details</span><span></span></div>')).'
         </div>').
      '</div>'.
      ($_SESSION['mediaDef']['shopThumb']['titlePos']=='bottom'?$thumbTitle:'').'
   </div>'.
   ($_SESSION['mediaDef']['shopThumb']['titlePos']=='below'?$thumbTitle:'').'
   <!--search engine friendly-->
   <noscript>
      <div style="float:left;clear:both;">
         <img src="'.$imgData[3].'" alt="'.$thumbAlt.'" />
         <a href="'.$lnk.'">'.nl2br($sRow['title']).'</a>
      </div>
   </noscript>
</div>';			   
#HODAG extra explainatory image for some products - NOT incrementing $thumbsTotal for these callouts since HODAG uses that value in google attributes
if($sRow['myimg_callout'] && !$sItem){
	$imgData=imageOutput(array('src'=>$sRow['myimg_callout'],'output'=>'array','outputFolder'=>'grid_thumb','maxW'=>$_SESSION['mediaDef']['shopThumb']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopThumb']['maxH'],'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1,'fillToSize'=>0));
	print '
	<div class="shopItem animate-item'.(!empty($relatedItemsSetup)?' animated-item':'').' callout-image" id="shopItemEnclose'.$gridItemID.'_callout">
		<div id="shopItemThumbEnclose'.$gridItemID.'_callout" class="shopItemThumbEnclose">
      <img id="shopItemThumb'.$gridItemID.'" class="shopItemThumb'.(!empty($relatedItemsSetup)?'" src="'.$imgData[3].'"':' lazy" data-src="'.$imgData[3].'" src="'.$defImg.'"').' align="absbottom" alt="'.$thumbAlt.' - product callout" />'.//use default image to avoid CLS hit
		'</div>
	</div>';				   
}

?>