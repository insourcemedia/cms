<?php #  generate a google shopping product feed  
# facebook shopping feed variant (single products, no size options) -> https://developers.facebook.com/docs/marketing-api/dynamic-product-ads/product-catalog/v2.9 

## SETUP FOR HODAG 8-2-22 ##

## HELPFUL LINKS ##
#https://support.google.com/merchants/answer/188494
#https://support.google.com/merchants/answer/1705911
#https://support.google.com/merchants/answer/6219078
#https://support.google.com/merchants/answer/1347943
#https://support.google.com/merchants/answer/1344057
#https://support.google.com/merchants/answer/160567

#https://www.facebook.com/business/help/120325381656392?id=725943027795860
#https://www.facebook.com/business/help/2256580051262113?id=725943027795860

#GOOGLE CATEGORIES -> https://www.google.com/basepages/producttype/taxonomy-with-ids.en-US.txt

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

//setup control variables
$dev=!empty($_GET['dev'])?1:0;
$fbFeed=!empty($_GET['fb'])?1:0;
$pLimit=!empty($_GET['lmt'])?intval($_GET['lmt']):0;
$singleItems=!empty($_SERVER['QUERY_STRING']) && strpos($_SERVER['QUERY_STRING'],'singles')!==false?1:0;
$trackInventory=!empty($_SESSION['masterPrefs']['trackInventory'])?1:0;
$showInventory=$trackInventory && !empty(accessData('googleShopInvQty'))?1:0; #error_log('showinv: '.$showInventory);

//set brand value
$brand=$_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle'];
//set out of stock level
$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($row['inventoryHideLevel']?intval($row['inventoryHideLevel']):0);
//set requireed inputs, may be different for some sites
$reqCols=array();
#if(!$fbFeed){$reqCols[]=array('gTag'=>'gtin','col'=>'itemUPC','subOpt'=>1);} //GTIN is NOT required - should be used whenever available
$reqCols[]=array('gTag'=>'image_link','col'=>'prodImgLink','subOpt'=>0);

//reset data arrays
$skippedItems=array(); foreach($reqCols as $reqCol){$skippedItems[$reqCol['gTag']]=array();}
$noProdCatItems=array();
$xml=array();
$optDirectLink=0; //whether or not item option links should go to a page with ONLY the current option, or go the general option page with the current option selected

//setup array to keyword match products with appropriate preset google product categories - catchall category is 1604
$gProdDefCat=accessData('googleShopDefCat')??'';
$gProdCats=accessData('googleShopCats')??array();

//used below to convert size abbreviations to full text
$gProdSizeKeys=array('XS'=>'Extra Small','SM'=>'Small','MD'=>'Medium','LG'=>'Large','XL'=>"Extra Large");

//get all estore categories if used
$estoreCats=array();
if($_SESSION['masterPrefs']['shopCategorized']){
	$eCatRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items'");
	while($eCatRow=processDB('assoc',$eCatRes)){$estoreCats["_".$eCatRow['id']]=$eCatRow['title'];}
}

//get all standard descriptions (if used)
$prodDescs=array();
if(table_exists('_estore_item_descriptions')){
	$res=processDB('query',"SELECT * FROM `_estore_item_descriptions` WHERE `approved`='1'");
	while($row=processDB('assoc',$res)){$prodDescs['_'.$row['id']]=$row['actionContent'];}
}

//search through products
#$q="SELECT * FROM `_estore_items` WHERE `approved`='1' AND (`itemType`='physical'".(!empty(accessData('googleShopAltDesc'))?" OR (`itemType`='multi_type' AND `googleFeedDesc`!='')":"").")".
#$q="SELECT * FROM `_estore_items` WHERE `approved`='1' AND (`itemType`='physical'".(!empty(accessData('googleShopFeedToggle'))?" OR `itemType`='multi_type'":"").")". //if user is explicitly marking an item to be included in Google Feed, allow multi-type items
$q="SELECT * FROM `_estore_items` WHERE `approved`='1' AND (`itemType`='physical'".(!empty(accessData('googleShopFeedToggle'))?" OR `itemType`!='donation'":"").")". //7-30-26 DBH - allow ALL but donation if user is explicitly marking an item to be included in Google Feed, allow multi-type items
(!empty(accessData('googleShopFeedToggle'))?" AND `googleFeedShow`='1'":" AND `storeShow`='1'")." ORDER BY `dispOrder`+0 ASC".(!empty($pLimit)?" LIMIT ".$pLimit:""); #error_log($q);
$res=processDB('query',$q);
while($row=processDB('assoc',$res)){

   //4-11-24 DBH - ONLY allow fully physical items in FaceBook feed, since FB is forcing checkout via their own storefront
   #if($fbFeed && !empty($row['itemType']) && $row['itemType']!='physical'){continue;}
   $saleItem=$row['onSale']&&$row['salePrice']?1:0;
	//set a forced single-line title for use below
	$titleNoBr=trim(str_replace("\n"," ",str_replace("\r\n"," ",$row['title'])));
	$titleCheck=" ".trim($titleNoBr)." "; //add opening space for word prefix check below (to avoid picking up word suffixes by accident)
	//find main product image and any additional images
	$row['prodImgLink']=""; $gallery=array(); $addImages=array(); $relOptImages=array();
	if(($_SESSION['masterPrefs']['separateOverviewImg']||$_SESSION['masterPrefs']['singleImageOnly'])&&$row['myimg_main']){
		$row['prodImgLink']=siteHostURL().$row['myimg_main'];
	}elseif(!$_SESSION['masterPrefs']['singleImageOnly']){
		$gallery=unserialize($row['galleryData'],['allowed_classes'=>false]);
		foreach($gallery as $item){
         if(!empty($item['image'])){
            if(empty($row['prodImgLink'])){$row['prodImgLink']=siteHostURL().$item['image'];}
            else{$addImages[]=siteHostURL().$item['image'];}
            if(!empty($item['relopt'])){$relOptImages['_'.$item['relopt']]=siteHostURL().$item['image'];}
         }
      }
	}

	//set gProdCat and indicator on whether or not the current item is apparel (apparel codes will end with .1)
	$gProdCat=!empty($row["googleCatCode"])?$row["googleCatCode"]:$gProdDefCat;
	$catBits=empty($gProdCat)?array():explode('.',strval($gProdCat));
	$gProdCat=$catBits[0]??'';
	$isApparel=$catBits[1]??'';
	//setup default google product category if needed and save item data for admin alert
	if(!$row["googleCatCode"]){$noProdCatItems[]=$row['id'].' - '.$row['itemNum'].' - '.$titleNoBr;}

	//setup apparel specific tags if needed
	if(!empty($isApparel)){
		//set age tag to default and possibly change if alternate is found
		$gProdAge=""; 
		$ageCk=array('kids'=>array('youth','child','kids'));
		foreach($ageCk as $ageCat=>$ageTags){
			foreach($ageTags as $ageTag){
				if(stripos($titleCheck,' '.$ageTag)!==false){$gProdAge=$ageCat;break;}
			}
			if($gProdAge){break;}
		}
		if(!$gProdAge){$gProdAge='adult';}
		//set gender tag to default and possibly change if alternate is found
		$gProdGender=""; 
		$genderCk=array('female'=>array("women","woman","girl"), 'male'=>array("man ","men ","men's ","boy ","boy's ")); //add extra space around men, man and boy since these seem more likely to be the suffixes of other words
		foreach($genderCk as $genCat=>$genTags){
			foreach($genTags as $genTag){
				if(stripos($titleCheck,' '.$genTag)!==false){$gProdGender=$genCat;break;}
			}
			if($gProdGender){break;}
		}
		if(!$gProdGender){$gProdGender='unisex';}
	}

	//set base item URL
	$itemURL=prepActionLink($row['id'],$row['action'],"hrefAbs",$row['lookupURL']/*,"",$row['catURL']*/);
		
   $row=checkItemDiscount($row); //check for auto discounts 11-16-23
	
	//setup description - ONLY use the standard OR local description - sometimes these can be repetative, so never use both
	$desc="";
	if($row['googleFeedDesc']){
		$desc=$row['googleFeedDesc']; #$desc=nl2br($row['googleFeedDesc']);
	}elseif($row['descID'] && $prodDescs['_'.$row['descID']]){
		$desc=$prodDescs['_'.$row['descID']];
	}else{
		$desc=$row['description']?$row['description']:$titleNoBr;
	}
	//convert list items to text only representation
	$desc=str_replace('<li>'," - ",str_replace('<ul>'," Features:  ",$desc));
	$desc=convertFromHTML($desc,'UTF-8',1,1,1);
	
	//add product type designation using category naems if this is a categorized store - use first category for multi-category items - 2/20/25 HODAG
   $pCat=$row['category']??0; if(!empty($pCat) && substr(strval($pCat),0,1)=='|'){$pCat=intval(substr(strval($pCat),1));}
	$gProdType=!empty($pCat) && $estoreCats['_'.$pCat]?$estoreCats['_'.$pCat]:''; #error_log($row['category'].', '.$pCat.', '.$gProdType);
	
	//set item title
	$gItemTitle=$row['googleFeedTitle']?$row['googleFeedTitle']:$titleNoBr; #error_log($gItemTitle);

	//set GTIN/UPC
	$gItemGTIN=$row['itemUPC']?alphaNumOnly($row['itemUPC'],0,1,1,0):'';

   //2-20-25 NJ - if flat rate shipping is being used include cost of the first shipping option in XML  - also used in ga_structured_data.php
   ## NOTE - we can show multiple shipping options in the feed, but stick with just the first (presumably standard) shipping option for now ##
   $itemShipXML=""; $fixedShipRate=0; $fixedShipTitle=""; $shipOnlyUS=empty($_SESSION['masterPrefs']['canadaShipping'])&&empty($_SESSION['masterPrefs']['globalShipping'])?1:0;
   $shippable=checkItemShippable($row);
   if(accessData('flatRateShipping') && !empty($_SESSION['masterPrefs']['flatShipRates'])){
      $rates=explode("\n",trim($_SESSION['masterPrefs']['flatShipRates']));
      if(!empty($rates)){ //use only first shipping option
         $rate=explode('=',$rates[0]); 
         $fixedShipTitle=explode('|',trim($rate[0]??'Standard')); //not currently used in schema below
         $fixedShipTitle=$fixedShipTitle[0]; //remove possible additional delivery time values form title (HODAG)
         if($fixedShipRate=trim($rate[1]??'')){
            $itemShipXML=
            '<g:shipping>
               '.(/*$shipOnlyUS?*/'<g:country>US</g:country>'/*:''*/)/*the country attribute is REQUIRED - safe to assume US will always be a potential ship country*/.'
               <g:service>'.$fixedShipTitle.'</g:service>
               <g:price>'.($shippable?$fixedShipRate:0).' USD</g:price>
            </g:shipping>';
         }
      }
   }
   //2-20-25 NJ - include free ship threshold if available and applicable - NOTE - THIS INCLUDES THE REQUIRED <country> ATTRIBUTE FOR THE US, SO IT DOESNT MATTER IF INTERNATIONAL FREE SHIP DISCOUNT IS OFFERED - ONLY SHOWING FOR US PURCHASES
   if($shippable && !empty($itemShipXML) && !empty($_SESSION['masterPrefs']['freeShipTotal']) /*&& (!empty($_SESSION['masterPrefs']['freeShipIntOK']) || (empty($_SESSION['masterPrefs']['canadaShipping'])&&empty($_SESSION['masterPrefs']['globalShipping'])))*/){
      $itemShipXML.=
      '<g:free_shipping_threshold>
      '.(/*$shipOnlyUS?*/'<g:country>US</g:country>'/*:''*/)/*the country attribute is REQUIRED - safe to assume US will always be a potential ship country*/.'
         <g:price_threshold>'.$_SESSION['masterPrefs']['freeShipTotal'].' USD</g:price_threshold>
      </g:free_shipping_threshold>';
   }

	//create shared XML for this item - will be reused for multi-option items
	$shared=
	'<g:title><![CDATA['.$gItemTitle.']]></g:title>'.
	'<g:description><![CDATA['.$desc.']]></g:description>'.
	'<g:condition>new</g:condition>'.
	($gProdCat?'<g:google_product_category>'.$gProdCat.'</g:google_product_category>':'').
	($gProdType?'<g:product_type>'.str_replace('/','&#47;',$gProdType).'</g:product_type>':'').
	'<g:brand>'.$brand.'</g:brand>'.(!$isApparel?'':
	'<g:gender>'.$gProdGender.'</g:gender>'.
	'<g:age_group>'.$gProdAge.'</g:age_group>');
	//if there are multiple options for this item, setup each option here as a distinct XML node
	if($_SESSION['masterPrefs']['itemMultiOptionsNums'] && $row['invType']=='multiple' && $row['invArray']){
		$itemOpts=unserialize($row['invArray'],['allowed_classes'=>false]);
		$itemOptsTotal=count($itemOpts); $itemOptsCt=0;
		foreach($itemOpts as $t=>$i){
			$itmOK=1; $itmReq=""; $itemOptsCt++;
			//check for required values and update skippedItems array if they are missing, otherwise generate the xml tag data for this item
			//NOTE - because we're looking at item options, check to see if the values we're checking are also item option values
			foreach($reqCols as $reqCol){
				if(!$reqCol['subOpt']&&!$row[$reqCol['col']]){$skippedItems[$reqCol['gTag']][]=$row['id'].' - '.$i['itemNum'].' - '.$titleNoBr.' -- '.$t; $itmOK=0;}
				if($reqCol['subOpt']&&!$i[$reqCol['col']]){$skippedItems[$reqCol['gTag']][]=$row['id'].' - '.$i['itemNum'].' - '.$titleNoBr.' -- '.$t; $itmOK=0;}
				else{
					$val=$reqCol['subOpt']?$i[$reqCol['col']]:$row[$reqCol['col']];
               //DBH 4-11-24 - for multi-opt items with multiple images, check to see if any particular image was set as the default display image for the current option and rearrange images accordingly
					if($reqCol['gTag']=='image_link' && !empty($gallery)){
                  $curOptImg=!empty($relOptImages['_'.trim($i['title'])])?$relOptImages['_'.trim($i['title'])]:$row['prodImgLink'];
                  $itmReq.='<g:image_link>'.str_replace('/','&#47;',$curOptImg).'</g:image_link>';
                  $allImages=array_merge(array($row['prodImgLink']),$addImages);
                  foreach($allImages as $addImg){
                     if($addImg!=$curOptImg){$itmReq.='<g:additional_image_link>'.str_replace('/','&#47;',$addImg).'</g:additional_image_link>';}
                  }
               }else{
                  $itmReq.='<g:'.$reqCol['gTag'].'>'.str_replace('/','&#47;',$val).'</g:'.$reqCol['gTag'].'>';
                  #if($reqCol['gTag']=='gtin'){$val=alphaNumOnly($val,0,1,1,0);}
                  #if($reqCol['gTag']=='color'){$itmReq.='<g:custom_label_1>'.str_replace('/','&#47;',($reqCol['subOpt']?$i[$reqCol['col']]:$row[$reqCol['col']])).'</g:custom_label_1>';} //custom_label_1 added 11/27/17 Zubaz
               }
				}
			}
         
			//continue if required values were available
			if($itmOK){
				//check for sub item GTIN
				$itmGTIN=$i['itemUPC']?alphaNumOnly($i['itemUPC'],0,1,1,0):$gItemGTIN;
				//determine availability
				$gAvail=$row['itemType']!='physical' || !$trackInventory || $i['inventory']>$outOfStockLevel?'in_stock':'out_of_stock';
				//if this is a single item feed, and the current option is out of stock, and more options remain to check, then skip back to the beginning of the foreach loop and look at the next item option
				if($gAvail=='out_of_stock' && $singleItems && $itemOptsTotal>$itemOptsCt){continue;}
				//determine price
				if($singleItems){$optPrice=$row['price'];}
				else{$optPrice=$i['dir']=='more'?$row['price']+floatval($i['price']):($i['dir']=='less'?$row['price']-floatval($i['price']):($i['price']?$i['price']:$row['price']));}
				//determine possible sale price - fixed option prices are not changed
				if($saleItem){
					if($singleItems){$optPrice=$row['salePrice'];}
					else{$optSalePrice=$i['dir']=='more'?$row['salePrice']+floatval($i['price']):($i['dir']=='less'?$row['salePrice']-floatval($i['price']):($i['price']?$i['price']:$row['salePrice']));}
				}
				//be sure the final option price is NOT below zero
				if($optPrice<0){$optPrice=0;} 
				if($optSalePrice<0){$optSalePrice=0;} 
				//generate a groupID if needed
				if(!$singleItems && !$row['itemGroup'] && $row['itemNum']){$row['itemGroup']=$row['itemNum'].'-GP';}
            //reset variant tags
				$itmMaterial=""; $itmPattern=""; $itmColor=""; $itmSize=""; 
            //create full text version of size if the option is only a size abbreviation - for use below
				$itmOptName=array_key_exists(trim($i['title']),$gProdSizeKeys)?$gProdSizeKeys[trim($i['title'])]:trim($i['title']);
				//setup appropriate variant tagging - CURRENT ONLY ONE VARIANT TAG CAN BE USED since our store does not accommodate multiple variant types, multiple variant tags here would all have the same data
				if(!$singleItems){
               if(!$isApparel){ 
                  if(stripos($row['optsTitle'],'color')!==false){$itmColor=$itmOptName;}
                  elseif(stripos($row['optsTitle'],'size')!==false){$itmSize=$itmOptName;}
                  elseif(stripos($row['optsTitle'],'pattern')!==false){$itmPattern=$itmOptName;}
                  elseif(stripos($row['optsTitle'],'material')!==false){$itmMaterial=$itmOptName;}
               }else{//for apparel items, attempt to get a size and color values
                  $optTitles=array(explode('- ',trim($i['title'])),explode('/',trim($i['title'])));
                  $itmColor=$row['googleFeedColor']?$row['googleFeedColor']:$itmOptName;
                  if(stripos($row['optsTitle'],'color')!==false){ //Zubaz
                     foreach($optTitles as $op){
                        foreach($op as $op2){
                           if(!in_array(trim($op2),array_keys($gProdSizeKeys)) && !in_array(trim($op2),$gProdSizeKeys)){$itmColor=str_replace(' and ','/',trim($op2));break;}
                        }
                        if($itmColor){break;}
                     }
                  }
                  $itmSize=/*$row['googleFeedSize']?$row['googleFeedSize']:*/'one size';
                  if(stripos($row['optsTitle'],'size')!==false){
                     foreach($optTitles as $op){
                        foreach($op as $op2){
                           if(in_array(trim($op2),array_keys($gProdSizeKeys)) || in_array(trim($op2),$gProdSizeKeys)){$itmSize=trim($op2);break;}
                        }
                        if($itmSize){break;}
                     }
                  }
               }
            }
				//create item URL GET string
				$itmArgs=array();
				if(!$singleItems){$itmArgs[]=($optDirectLink?'sglop':'selop').'='.urlencode($i['rID']);}
				## if(!$fbFeed){$itmArgs[]='om=CSE:Google-Shopping:'.urlencode($i['itemNum']);} - ZUBAZ ONLY OR GENERALLY NEEDED? ##
            //output the complete xml for this option
				$xml[]=
				'<item>'.
					'<g:id>'.($i['itemNum']?$i['itemNum']:$row['itemNum'].'-'.$t).'</g:id>'.
					($singleItems?'':'<g:item_group_id>'.$row['itemGroup'].'</g:item_group_id>').
					'<g:link>'.str_replace('&','&amp;',$itemURL.(count($itmArgs)>0 && strpos($itemURL,'?')===false?'?':'').implode('&',$itmArgs)).'</g:link>'.
					($itmGTIN?'<g:gtin>'.$itmGTIN.'</g:gtin>':'').
               #(!$shippable?'<g:identifier_exists>no</g:identifier_exists>':'').
					($singleItems||$fbFeed?$shared:str_replace($gItemTitle,$gItemTitle.', '.$itmOptName,$shared)).$itmReq. //add the current item option value into the title for Google multi-products NOT Facebook (must have variants below)
               '<g:availability>'.$gAvail.'</g:availability>'.	
               (!$fbFeed && $showInventory?'<g:quantity>'.($i['inventory']-$outOfStockLevel).'</g:quantity>':'').
               ($fbFeed && $trackInventory && $gAvail=='in_stock'?'<quantity_to_sell_on_facebook>'.($i['inventory']-$outOfStockLevel).'</quantity_to_sell_on_facebook>':''). //4-11-24 DBH - specify quantity available to see directly via Facebook if applicable
					'<g:price>'.$optPrice.' USD</g:price>'.
					($saleItem?'<g:sale_price>'.$optSalePrice.' USD</g:sale_price>'
               /*.'<g:sale_price_effective_date>'.date("c",strtotime("- 2 weeks")).'/'.date("c",strtotime("+ 2 months")).'</g:sale_price_effective_date>'*/:'').
               (!$_SESSION['masterPrefs']['weight']||!$_SESSION['masterPrefs']['weightUnits']||!$row['weight']?'':'<g:shipping_weight>'.$row['weight'].' '.$_SESSION['masterPrefs']['weightUnits'].'</g:shipping_weight>').
					(/*$singleItems||!$isApparel||*/!$itmSize?'':'<g:size>'.$itmSize.'</g:size>').
					(/*$singleItems||!$isApparel||*/!$itmColor?'':'<g:color>'.$itmColor.'</g:color>').
					(/*$singleItems||!$isApparel||*/!$itmMaterial?'':'<g:material>'.$itmMaterial.'</g:material>').
					(/*$singleItems||!$isApparel||*/!$itmPattern?'':'<g:pattern>'.$itmPattern.'</g:pattern>').
					
               ($itemShipXML && empty($sRow['pickupOnly'])?$itemShipXML:'').//2-20-25 add shipping if available
               //5-21-26 Nj - add sales tax info if needed 
               (!empty($_SESSION['masterPrefs']['gaTaxRate'])||!empty($row['noSalesTax'])?'<g:tax>
                  <g:rate>'.(!empty($row['noSalesTax'])?'0':$_SESSION['masterPrefs']['gaTaxRate']).'</g:rate>'.
                  (!empty($_SESSION['masterPrefs']['shippingSalesTax'])?'<g:tax_ship>'.$_SESSION['masterPrefs']['shippingSalesTax'].'</g:tax_ship>':'').
               '</g:tax>':''). 
				'</item>';
				if($singleItems){break;} //only include ONE sub-item for single item feeds
			}
		}
	}else{ //if this is NOT a multiple option item, complete the single option elements here	
		$itmOK=1; $itmReq=""; 
		//check for required values and update skippedItems array if they are missing, otherwise generate the xml tag data for this item
		foreach($reqCols as $reqCol){
			if(!$row[$reqCol['col']]){$skippedItems[$reqCol['gTag']][]=$row['id'].' - '.$row['itemNum'].' - '.$titleNoBr;$itmOK=0;}
			else{$itmReq.='<g:'.$reqCol['gTag'].'>'.str_replace('/','&#47;',($reqCol['gTag']=='gtin'?alphaNumOnly($row[$reqCol['col']],0,1,1,0):$row[$reqCol['col']])).'</g:'.$reqCol['gTag'].'>';}
         if($reqCol['gTag']=='image_link' && !empty($addImages)){
            foreach($addImages as $addImg){$itmReq.='<g:additional_image_link>'.str_replace('/','&#47;',$addImg).'</g:additional_image_link>';}
         }
		}
		//continue if required values were available
		if($itmOK){
			//determine availability
			$gAvail=$row['itemType']!='physical' || !$trackInventory || $row['inventory']>$outOfStockLevel?'in_stock':'out_of_stock';
			//create item URL GET string
			$itmArgs=array();
			## if(!$fbFeed){$itmArgs[]='om=CSE:Google-Shopping:'.urlencode($row['itemNum']);} - ZUBAZ ONLY OR GENERALLY NEEDED? ##
				//output the complete xml for this single option item
			$xml[]=
			'<item>'.
				'<g:id>'.$row['itemNum'].'</g:id>'.
				'<g:link>'.str_replace('&','&amp;',$itemURL.(count($itmArgs)>0 && strpos($itemURL,'?')===false?'?':'').implode('&',$itmArgs)).'</g:link>'.
				($gItemGTIN?'<g:gtin>'.$gItemGTIN.'</g:gtin>':'').
            #(!$shippable?'<g:identifier_exists>no</g:identifier_exists>':'').
				$shared.$itmReq.
				'<g:availability>'.$gAvail.'</g:availability>'.
            (!$fbFeed && $showInventory?'<g:quantity>'.($row['inventory']-$outOfStockLevel).'</g:quantity>':'').
            ($fbFeed && $trackInventory && $gAvail=='in_stock'?'<quantity_to_sell_on_facebook>'.($row['inventory']-$outOfStockLevel).'</quantity_to_sell_on_facebook>':''). //4-11-24 DBH - specify quantity available to see directly via Facebook if applicable
				'<g:price>'.$row['price'].' USD</g:price>'.
				($saleItem?'<g:sale_price>'.$row['salePrice'].' USD</g:sale_price>'
            /*<g:sale_price_effective_date>'.date("c",strtotime("- 2 weeks")).'/'.date("c",strtotime("+ 2 months")).'</g:sale_price_effective_date>'*/:'').
				($singleItems||!$isApparel?'':'<g:size>one size</g:size>'). //If your item is one size fits all or one size fits most, you can use the phrase 'one size', 'OS', 'one size fits all', OSFA, one size fits most, or OSFM in this attribute.
				($singleItems||!$isApparel||!$row['googleFeedColor']?'':'<g:color>'.$row['googleFeedColor'].'</g:color>'). 
            ($itemShipXML && empty($sRow['pickupOnly'])?$itemShipXML:'').//2-20-25 add shipping if available
            //5-21-26 Nj - add sales tax info if needed 
            (!empty($_SESSION['masterPrefs']['gaTaxRate'])||!empty($row['noSalesTax'])?'<g:tax>
               <g:rate>'.(!empty($row['noSalesTax'])?'0':$_SESSION['masterPrefs']['gaTaxRate']).'</g:rate>'.
               (!empty($_SESSION['masterPrefs']['shippingSalesTax'])?'<g:tax_ship>'.$_SESSION['masterPrefs']['shippingSalesTax'].'</g:tax_ship>':'').
            '</g:tax>':''). 
			'</item>';
		}
	}
}

#print 'xml nodes: '.count($xml); exit;
// generate an admin alert email listing items that had to be skipped.  break this into sections based on why an item was skipped
// also list items that did not fit into a google product category based on title keyword comparison, and so were lumped into a generic product category

$alertMsg="";
if(!empty($gProdDefCat) && count($noProdCatItems)>0){
	$alertMsg.="The following products could not be paired with an exact\nGoogle product category and were assigned the default category: ".$gProdDefCat.
	"\n---------------------------------------------------------\n".implode("\n",$noProdCatItems)."\n---------------------------------------------------------\n";
}
if(count($skippedItems)>0){
	foreach($skippedItems as $skippedCol => $skippedItems){
		if($skippedItems){
			$alertMsg.="The following products are missing a '".$skippedCol."' value and were skipped".
			"\n---------------------------------------------------------\n".implode("\n",$skippedItems)."\n---------------------------------------------------------\n";
		}
	}
}
//send admin alert if needed
if($alertMsg && !$dev && !$fbFeed){
	$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : Google Shopping Transfer Alerts";
	$GLOBALS['Recipient']=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['googleShopEmail']);
	#$GLOBALS['Recipient']='admin@insourcemedia.com';
	$GLOBALS['Message']="The following alerts were generated during the Google Shopping products XML export.\n\n---------------------------------------------------------\n".$alertMsg;
	#error_log($GLOBALS['Message']);
	$mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
}
// now output completed XML
header('Content-Type: text/xml; charset=UTF-8'); 
print 
'<?xml version="1.0"?>
<rss xmlns:g="http://base.google.com/ns/1.0" version="2.0">
	<channel>
		<title>'.$brand.' Online Store</title>
		<link>'.siteHostURL().'</link>
		<description>'.$brand.' online store products</description>
		'.implode("\n",$xml).'
	</channel>
</rss>';
exit;

?>