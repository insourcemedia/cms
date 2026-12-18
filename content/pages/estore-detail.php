<?php #ESTORE ITEM DETAIL
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
$iLayout=$_REQUEST['iLayout']?strip_tags($_REQUEST['iLayout']):(accessData('estoreDetailLayout')?accessData('estoreDetailLayout'):$_SESSION['masterPrefs']['shopItemDetailLayout']);
//if an alternate estore detail template is requested, use that script instead of the default below
if(accessData('estoreDetailTemplate')){
	require($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-detail-".accessData('estoreDetailTemplate').".php");
}else{ //otherwise process normally with the default detail script
	if($src || $_REQUEST['src']){ //OUTPUT NEW PRODUCT LARGE IMAGE & CLOUDZOOM IMAGE IF REQUESTED
		
		if(!$src){$src=strip_tags($_REQUEST['src']);}
		if(!$txt){$txt=strip_tags($_REQUEST['txt']);}
		if(!$alt){$alt=strip_tags($_REQUEST['alt']);}
		if(!$inc){$inc=strip_tags($_REQUEST['inc']);} 
		if(!$pop){$pop=strip_tags($_REQUEST['pop']);}  #error_log('pop='.$pop);
		
		$vidLink=$alt&&strpos($alt,'http')===0?1:0; //2-3-22 DBH - if a URL is supplied as the Alt text, assume this is a video clip link
														
		#if(!$itmID){$itmID=strip_tags($_REQUEST['itmID']);}
		$itmID=createID(15);
		if(!$sRow){$sRow=array();}//$sRow should exist when image output is called as an include
		$imgFill=$sRow['thumbDisp']=='Fill'||!empty($_SESSION['mediaDef']['shopThumb']['cropToFill'])?1:0; //8-26-21 - Added for DBH - thumbDisp option available in _estore_items panel to control whether or not image is cropped to fill container

		$zoomData=imageOutput(array('outputFolder'=>'popZoom','src'=>$src,'format'=>'jpg','output'=>"array",'cropToW'=>0,'cropToH'=>0,
		'maxW'=>$_SESSION['mediaDef']['shopPopZoom']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopPopZoom']['maxH'],'quality'=>$_SESSION['mediaDef']['shopPopZoom']['quality']));
		
		$screenData=imageOutput(array('outputFolder'=>'popScreen'.($imgFill?'_crop':''),'src'=>$src,'format'=>'jpg','output'=>"array",'cropToW'=>$imgFill?1:$_SESSION['mediaDef']['shopPop']['crop'],'cropToH'=>$imgFill?1:$_SESSION['mediaDef']['shopPop']['crop'],
		'maxW'=>$_SESSION['mediaDef']['shopPop']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopPop']['maxH'],'quality'=>$_SESSION['mediaDef']['shopPop']['quality'],'fillToSize'=>$imgFill||$_SESSION['mediaDef']['shopPop']['natHeight']?0:1,'fillColor'=>$_SESSION['mediaDef']['shopPop']['fillColor']));
		
		$totalW=$screenData[1]+($_SESSION['mediaDef']['shopPop']['maxW']-$screenData[1]);
		$padW=floor(($_SESSION['mediaDef']['shopPop']['maxW']-$screenData[1])/2); //ALWAYS center the image left to right
		$totalH=$screenData[2]+($_SESSION['mediaDef']['shopPop']['maxH']-$screenData[2]);
		$padH=/*!$oneImgOnly && */$_SESSION['mediaDef']['shopPop']['imgCenter']?floor(($_SESSION['mediaDef']['shopPop']['maxH']-$screenData[2])/2):0;
		//convert padding to percentages so it can react to responsive resizing
		$padW=round(($padW/$_SESSION['mediaDef']['shopPop']['maxW'])*100);
		$padH=round(($padH/$_SESSION['mediaDef']['shopPop']['maxH'])*100);
		### NOTE THAT CLOUD ZOOM SEEMS TO DO A PAGE RELOAD CALL WHEN THE shopPopImgDiv IS FADED UP VIA THE showShopPopImg(); SEEING THIS EXTRA LOADING IN THE LOG - NOT SURE WHY, OR WHAT THAT ACCOMPLISHES ###
		#'" id="'.$zoomData[3].'"'.($_SESSION['masterPrefs']['showItemCloudZoom']?' class="cloud-zoom"':'').' rel="adjustX:-4,adjustY:-4,position:\'shopPopImgDiv2\',zoomWidth:'.$totalW.',zoomHeight:'.$totalH.'"><img 
		#<div class="noPrint" style="position:relative;width:'.$screenData[1].'px;height:'.$screenData[2].'px;" id="shopPopImgDiv2">
		#if($vidLink){
		#	print '<div style="position:relative;width:100%;max-width:'.$screenData[1].'px;height:auto;padding:'.$padH.'% '.$padW.'% '.$padH.'% '.$padW.'%;"" id="shopPopImgDivInner">'.mediaLink2embed($alt,0,0,0).'</div><script>showShopPopImg('.($pop?1:0).',0);</script>';
		#}else{
		$imgDetailLink=!$vidLink&&($_SESSION['masterPrefs']['showItemOverlayGallery']||$_SESSION['masterPrefs']['showItemCloudZoom'])?1:0;
		print '
		<div class="printOnly"><img id="shopPopImgPrint" src="'.$screenData[0].'" width="'.$screenData[1].'" height="'.$screenData[2].'" alt="'.($alt?$alt:'item image').'" /></div>
			
		<div class="noPrint" style="position:relative;width:100%;max-width:'.$screenData[1].'px;height:auto;padding:'.$padH.'% '.$padW.'% '.$padH.'% '.$padW.'%;" id="shopPopImgDivInner">'.
			(!$imgDetailLink?'':'<a href="'.($_SESSION['masterPrefs']['showItemCloudZoom']?'#':($_SESSION['masterPrefs']['showItemOverlayGallery']?'javascript:cloudZoomClicked('.($pop?1:0).');':'#')).
			'" id="'.$zoomData[3].'"'.($_SESSION['masterPrefs']['showItemCloudZoom']?' class="cloud-zoom"':'').' rel="adjustX:-4,adjustY:-4,position:\'inside\'">').'<img class="shopPopImg"
			id="shopPopImg'.$itmID.'" src="/_images/shared/spacer.gif" style="width:100%;max-width:'.$screenData[1].'px;height:auto;"  width="'.$screenData[1].'" height="'.$screenData[2].'" alt="'.($alt&&!$vidLink?$alt:'item image').'" />'.(!$imgDetailLink?'':'</a>').
			($txt?'<div id="shopPopImgTxt" style="width:100%;max-width:'.$screenData[1].'px;"><div>'.$txt.'</div></div>':'').
			($vidLink?'<div style="position:absolute;top:0;bottom:0;left:0;right:0;width:100%;height:100%;background:#fff;">'.mediaLink2embed($alt,0,0,0,'100%','100%',1).'</div>':'').'
		</div>
		
		<script> 
			$(document).ready(function(){
				//using .one() ensures the load event will only be triggered ONCE
				$("#shopPopImg'.$itmID.'").off("load").one("load",function(){'./*(!$imgDetailLink?'':*/'showShopPopImg('.($pop?1:0).','.($_SESSION['masterPrefs']['showItemCloudZoom']).');'/*)*/.'})  
				.attr("src","'.$screenData[0].'") //Set the source so it begins fetching
				.each(function(){if(this.complete){$(this).triggerHandler("load");}}); //Cache fix for browsers that dont trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
			});
			'/*.($vidLink?'openOverlay("iframe","'.$txt.'","'.mediaLink2embed($alt,1,0,0).'","'.$_SESSION['mediaDef']['videoHD']['dispW'].'","'.$_SESSION['mediaDef']['videoHD']['dispH'].'","0");':'')*/.'
		</script>';
		#}
	}else{ //OTHERWISE OUTPUT FULL ITEM DETAIL LAYOUT
		//reset item variables
		$popDiv=0; $sRow=0; $sNext=""; $sPrev=""; $imgCt=0; $firstImg=""; $firstTitle="";  $firstAlt=""; 
			
		//setup initial values - these will already be set when called as a page include, but needed when called via ajax
		if(strpos($_SERVER['PHP_SELF'],'estore-detail')!==false){
			#mediaDefSetup(); //make sure media setup data is available - done in _setup.php now
			#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
			if($sID=intval($_REQUEST['id'])){
				$sRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".$sID."' AND `approved`='1' LIMIT 1");
			}
			$popDiv=$_REQUEST['nonpop']?0:1; //indicate that this is a pop div item display
		}elseif($sItem){ //$sItem will be provided if this script is called as an include
			$catInURL=$_SESSION['masterPrefs']['shopCategorized'] && !$_SESSION['masterPrefs']['shopMultiCats'] && $_SESSION['sitePanels']['_estore_items']['useCatInItemURL']?1:0;
			$sRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `lookupURL`='".escapeString($sItem)."' AND `approved`='1' LIMIT 1");
			$ctRow=array();
			//make the default item URL fall under the top level category if required and available
			if($sRow['category'] && $_SESSION['masterPrefs']['shopCategorized'] && !$_SESSION['masterPrefs']['shopMultiCats'] && $_SESSION['sitePanels']['_estore_items']['useCatInItemURL']){
				@$ctRow=processDB('queryAssoc',"SELECT * FROM `_categories` WHERE `id`='".intval($sRow['category'])."' and `approved`='1' LIMIT 1");
				if($ctRow['lookupURL']){$sRow['catURL']=$ctRow['lookupURL'];$sRow['catTitle']=$ctRow['title'];}
			}
		}
		if(!$sRow){ #show warning if no item was retrieved 
         recordPageNotFound(); //9-12-25 MOORE - record page not found URLs ?>
			<h3 style="text-align:center;padding:40px 20px;">Sorry, the requested item could not be found.</h3>
		<?php }else{ 
			if(function_exists('customStoreItemModification')){customStoreItemModification($sRow,'detail');} //10-17-22 MAS - process any custom store item record modifications - put in site-functions.php
         //if an estore item detail custom script is available, require it here (added for CavCom extra tab data) - alternate to the customStoreItemModification function route - 8-20-24 NO LONGER USED FOR CAVCOM
         #if(file_exists($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-detail-custom.php")){require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-detail-custom.php");}
			
			//setup the generic URL for this item
			  			#prepActionLink($rID=0,$action="",$ret="",$title="",$ignoreAltRef=0,$catURL="")
			$shopItemURL=prepActionLink($sRow['id'],$sRow['action'],"hrefAbs",$sRow['lookupURL'],"",$sRow['catURL']); //current item URL
			#if($_SESSION['masterPrefs']['shopItemSetCanonical']){$pgCanonical=$shopItemURL;} - canonical setup is now handled in pgMetaDataSetup() function
			
			//unserialize itemOptions if they exist for use in a few different places below
			$itemOpts=$sRow['invArray']?unserialize($sRow['invArray'],['allowed_classes'=>false]):array();

			$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($sRow['inventoryHideLevel']?intval($sRow['inventoryHideLevel']):0);
			//setup all category data
			$sCat=$sCat?$sCat:($c?$c:($_REQUEST['c']?strip_tags($_REQUEST['c']):'all'));
			$sSubCatURL=$sSubCatURL?$sSubCatURL:($_REQUEST['sc']?strip_tags($_REQUEST['sc']):'');
			$sSubCatGroupURL=$sSubCatGroupURL?$sSubCatGroupURL:($_REQUEST['scg']?strip_tags($_REQUEST['scg']):'');
			#$sSubCatArgs=$sSubCatArgs?$sSubCatArgs:($_REQUEST['sca']?strip_tags($_REQUEST['sca']):'');
			$showSaleCatPerOpt=$sCat=='sale' && $_SESSION['masterPrefs']['showSaleCatPerOpt'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']?1:0;
			//if a single item option ID was sent, find the corresponding inventory array option item for use below
			$singleItmOptID=$singleItmOptID?$singleItmOptID:($_REQUEST['sglop']?strip_tags($_REQUEST['sglop']):'');
			if($singleItmOptID && /*$showSaleCatPerOpt &&*/ $sRow['invArray']){ //DONT restrict per the $showSaleCatPerOpt value here - allow single option direct links with or without per-option sales being active
				$singlePrevID=0; $singleNextID=0; $singleIdFound=0;
				#$itemOpts=unserialize($sRow['invArray'],['allowed_classes'=>false]); //already unserialized above
				foreach($itemOpts as $t=>$i){ //keep track of any other internal single item callouts for prev/next as well as current
					if($i['rID']==$singleItmOptID){$singleItmOpt=$i;$singleIdFound=1;}
					elseif($singleIdFound==0&&$i['saleCat']){$singlePrevCurItemID=$i['rID'];}
					elseif($singleIdFound==1&&$i['saleCat']){$singleNextCurItemID=$i['rID'];break;}
				}
			}
			#error_log('singleItmOpt[itemNum]: '.$singleItmOpt['itemNum']);
			//setup specific curItemURL value based on current location within the store (this may not match the cannonical URL)
			$curItemURL=prepActionLink($sRow['id'],$sRow['action'],"href",$sRow['lookupURL']); 
			if($sCat){$curItemURL=str_replace('/all/','/'.$sCat.'/'.($sSubCatGroupURL?$sSubCatGroupURL.'/':'').($sSubCatURL?$sSubCatURL.'/':''),$curItemURL);}
			#if($sSubCatArgs){$curItemURL.='?'.$sSubCatArgs;}
			if($singleItmOptID){$curItemURL.=(strpos($curItemURL,'?')===false?'?':'&').'sglop='.$singleItmOptID;}
         $showCanadaAvailable=($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['canadaSeparateInventory']?1:0;
         $showCanadaNotes=!$_SESSION['masterPrefs']['canadaContentByIP']||$_SESSION['canadaIP']?1:0;
         $showCanadaFreeShip=!$_SESSION['masterPrefs']['canadaContentByIP']||!$_SESSION['canadaIP']||$_SESSION['masterPrefs']['canadaFreeShip']?1:0;
			$showCanadaInventory=$showCanadaAvailable && $_SESSION['masterPrefs']['canadaContentByIP'] && $_SESSION['canadaIP']?1:0;
         $canadaSeparateDisp=$_SESSION['masterPrefs']['canadaContentByIP']/* && $_SESSION['masterPrefs']['canadaSeparateProcessing']*/?1:0; //7-11-24 HODAG - show ONLY Canada available items and option on the canadaIP site
         
			//update the login wait page for this specific product if needed (initially may be set in the estore.php script)
			if((/*$sRow['userAcctReq'] &&*/ ($_SESSION['masterPrefs']['usrAcctReqForPricing'] || $_SESSION['masterPrefs']['usrAcctReqForPurchase']) && !$_SESSION['usract']['id']) ||
				($sRow['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && !$_SESSION['usract']['memActive'] && !$_SESSION['usract']['memStoreBypass']) ||
				($sRow['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && $_SESSION['usract']['id'] && !$_SESSION['usract']['memStoreAccess'] && !$_SESSION['usract']['memStoreBypass']))
				{$_SESSION['loginWaitPage']=$GLOBALS['loginWaitPage']=$curItemURL;/*error_log('detail loginWaitPage set - curItemURL='.$curItemURL);*/} # SET global loginWaitPage to force saving this value in the estore.php script for detail pages
		
         $sRow=checkItemDiscount($sRow); //check for auto discounts 11-16-23
			//setup onsale status variable
			$saleItem=$sRow['onSale']&&$sRow['salePrice']?1:0;
			
			//if this is a single item option, change the pricing and sale status to reflect the item option cost instead of the general product cost 
			//if an option price is available, but no dir is available, assume the option price is the complete price, otherwise default to base price
			if($singleItmOpt){
				$basePrice=$saleItem?$sRow['salePrice']:$sRow['price'];
				$singleOptPrice=$singleItmOpt['dir']=='more'?$basePrice+$singleItmOpt['price']:($singleItmOpt['dir']=='less'?$basePrice-$singleItmOpt['price']:($singleItmOpt['price']?$singleItmOpt['price']:$basePrice));
				#error_log($singleItmOpt['dir'].', base price: '.$basePrice.', singleOptPrice: '.$singleOptPrice);
				if($singleOptPrice<=0){$singleOptPrice=0;}
				//if for some reason this single item price is GREATER than the standard full price for this item, then DO NOT show it as a sale item, but rather a regular price item
				if(($singleItmOpt['saleCat']==1 || $sRow['onSale']==1) && $singleOptPrice<$sRow['price']){
					$sRow['salePrice']=$singleOptPrice; $sRow['onSale']=1; $saleItem=1;
				}else{
					$sRow['price']=$singleOptPrice; $sRow['onSale']=0; $saleItem=0;
				}
			}
			
			//add standard description content to current description if available
			if($sRow['descID']){
				$dRes=processDB('query',"SELECT * FROM `_estore_item_descriptions` WHERE `id`='".intval($sRow['descID'])."' AND `approved`='1'");
				if(@$dRow=processDB('assoc',$dRes)){
					if(trim($dRow['actionContent'])!=trim($sRow['description'])){
						$sRow['description']=$dRow['actionContent'].$sRow['description'];
					}
				}
			}
			//add price-point alert to description if needed
			if($saleItem && $_SESSION['masterPrefs']['pricePtAlertVal'] && $_SESSION['masterPrefs']['pricePtAlertTxt'] && floatval($_SESSION['masterPrefs']['pricePtAlertVal'])>=floatval($sRow['salePrice'])){
				#error_log(floatval($_SESSION['masterPrefs']['pricePtAlertVal']).' - '.floatval($sRow['salePrice']));
				$sRow['description'].='<div class="shopItemTextAlert">'.nl2br($_SESSION['masterPrefs']['pricePtAlertTxt']).'</div>';
			}
			
			//get category, if available, for display below
			if(($_SESSION['masterPrefs']['showItemCatOnDetailAlways'] && !$_SESSION['masterPrefs']['shopMultiCats'] && $sRow['category']) || ($sCat && $sCat!='all')){
				$catCkByID=($_SESSION['masterPrefs']['showItemCatOnDetailAlways'] && !$_SESSION['masterPrefs']['shopMultiCats'] && $sRow['category'])?1:0;
				$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items' AND ".($catCkByID?"`id`='".intval($sRow['category'])."'":"`lookupURL`='".escapeString($sCat)."'")." AND `approved`='1' LIMIT 1");
				if(processDB('rowCt',$scRes)>0){
					$scRow=processDB('assoc',$scRes);
					$sCatTitle=$scRow['title']; $sCatID=$scRow['id'];
				}
			}
			
			//use item data for SEO & social media sharing links when not in overlay mode
			if(!$popDiv){ 
				$keywords=$sRow['tags'];
				$description=explode('</p>',$sRow['description']); $description=convertFromHTML(strip_tags($description[0]),'UTF-8');
				$pgTitle=convertFromHTML(str_replace("\n"," ",$sRow['title']),'UTF-8');
				#if($sSubCat){$pgTitle=$sSubCat.' | '.trim(str_replace($sSubCat,'',$pgTitle));}
				//prepend category title to the page title if requested, and replace any occurances of the cat title in the original page title
				if(is_array($_SESSION['masterPrefs']['shopItemTitleCatsPrefix']) && $c && in_array($c,$_SESSION['masterPrefs']['shopItemTitleCatsPrefix'])){
					$pgTitle=$sCatTitle.' '.trim(str_replace("  "," ",str_replace($sCatTitle,'',$pgTitle)));
				}
				//append subcat title to the page title if requested, and replace any occurances of the subcat title in the original page title
				if(is_array($_SESSION['masterPrefs']['shopItemTitleSubCatsSuffix']) && $subCatGroups){
					foreach($_SESSION['masterPrefs']['shopItemTitleSubCatsSuffix'] as $subCatID){
						if($subCatGroups['subcat_'.$subCatID] && $sRow['subcat_'.$subCatID]){ #error_log($sbGroup['title'].': '.$sRow['subcat_'.$subCatID]);
							$pgTitle=trim(str_replace("  "," ",str_replace($sRow['subcat_'.$subCatID],'',$pgTitle))).' | '.$sRow['subcat_'.$subCatID];
						}
					}
				}
			}
			
			//unpack image gallery data and get an initial image count, first image link and title text
			$gallery=$sRow['galleryData']?unserialize($sRow['galleryData'],['allowed_classes'=>false]):array();
			if(!$_SESSION['masterPrefs']['singleImageOnly'] && count($gallery)>0){
				foreach($gallery as $item){if(@$item['image'] && file_exists($_SERVER['DOCUMENT_ROOT'].$item['image'])){
					$imgCt++; 
					if(!$firstImg){
						$firstImg=$item['image']; 
						$firstTitle=$item['title']?alphaNumOnly($item['title'],0,0,0):"";
						$firstAlt=$item['alt']?alphaNumOnly($item['alt'],0,0,1):"";
					}
				}}
			//if only one image is available, set that up as the first image here
			}elseif($sRow['myimg_main']){$firstImg=$sRow['myimg_main']; $firstTitle=''; $firstAlt='';}
			elseif(is_file($_SERVER['DOCUMENT_ROOT'].'/_uploads/estore_images/_source/_default.jpg')){$firstImg='/_uploads/estore_images/_source/_default.jpg';}
			//generate social media sharing image
			$smImage=imageOutput(array('outputFolder'=>'popShare','src'=>$firstImg,'format'=>'jpg','output'=>"returnURL",'cropToW'=>0,'cropToH'=>0,
			'maxW'=>$_SESSION['mediaDef']['shopPop']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopPop']['maxH'],'quality'=>$_SESSION['mediaDef']['shopPop']['quality']));
			
            #SETUP ALL TEXT AND LINK DATA FOR CURRENT ITEM - organized differently depending on layout type
			
			$iTitleOpt=($singleItmOpt?'<span class="shopPopItemTitleOpt">'.$sRow['optsTitle'].' '.$singleItmOpt['title'].' &#x203a;</span> ':'');
			$iTitleNum=($_SESSION['masterPrefs']['itemNums']&&!$_SESSION['masterPrefs']['hideItemNums']&&$sRow['itemNum']&&!$singleItmOpt?'<span id="shopPopItemNum">&#x203a; '.$sRow['itemNum'].'</span>':'');
			$iTitle='<h1 id="shopPopItemTitle">'.$iTitleOpt.nl2br($sRow['title']).$iTitleNum.'</h1>';
			$iTitleMobile='<h1 id="shopPopItemTitleMobile">'.$iTitleOpt.nl2br($sRow['title']).($iTitleNum?str_replace('&#x203a; ','',$iTitleNum):'').'</h1>';
			
			$iShipAlert=($sRow['noShipAlaskaHawaii']?'<div class="shopPopNoShipAlert">This item cannot be shipped to Alaska or Hawaii</div>':'').
			($showCanadaNotes&&$sRow['noShipCanada']?'<div class="shopPopNoShipAlert">'.($_SESSION['masterPrefs']['canadaShippingExcludeMsg']?$_SESSION['masterPrefs']['canadaShippingExcludeMsg']:'This item cannot be shipped to Canada').'</div>':'').
         ($showCanadaNotes&&!$sRow['noShipCanada']&&$showCanadaAvailable&&$sRow['invCanada']-$outOfStockLevel<=0?'<div class="shopPopNoShipAlert">'.($_SESSION['masterPrefs']['canadaNoInventoryMsg']?$_SESSION['masterPrefs']['canadaNoInventoryMsg']:'This item is currently unavailable in Canada').'</div>':'').
			($sRow['noShipGlobal']?'<div class="shopPopNoShipAlert">This item cannot be shipped outside of the US</div>':'');
			
			$iShipAlertMobile=str_replace('shopPopNoShipAlert','shopPopNoShipAlertMobile',$iShipAlert);
		
			$iFreeShipAlert=$showCanadaFreeShip&&$_SESSION['masterPrefs']['freeShipTotal']&&($sRow['itemType']=='physical'||($sRow['itemType']=='multi_type'&&!$sRow['noPhysical']))?
            '<div class="shopPopFreeShipAlert">Free Shipping On Orders Over $'.$_SESSION['masterPrefs']['freeShipTotal']/*.($_SESSION['masterPrefs']['freeShipIntOK']=='no'?' (US Only)':'')*/.'</div>':'';
		
			$iReorderAlert=$sRow['autoReorder'] && $_SESSION['masterPrefs']['reorderItemNote'] && $_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals'] ?
         '<div class="shopPopReorderAlert">'.nl2br($_SESSION['masterPrefs']['reorderItemNote']).'</div>':''; 
         if($iReorderAlert && $_SESSION['masterPrefs']['reorderDiscount']){
            $iReorderAlert=str_replace('#DISCOUNT#',$_SESSION['masterPrefs']['reorderDiscount'],$iReorderAlert);
            $usePrice=$saleItem?$sRow['salePrice']:$sRow['price'];
            $iReorderAlert=str_replace('#DISCPRICE#',number_format($usePrice-($usePrice*(intval($_SESSION['masterPrefs']['reorderDiscount'])/100)),2,'.',','),$iReorderAlert);
         }
		
			$iStoreFinder=$_SESSION['sitePanels']['_estore_storefinder']&&!$_SESSION['masterPrefs']['noStoreFinderDetailPages']&&!$sRow['onlineOnly']?
			'<div class="shopPopStoreFinderLink"><a href="/'.$_SESSION['sitePanels']['_estore_storefinder']['linkPage'].'">'.($_SESSION['masterPrefs']['storeFinderLinkTitle']?$_SESSION['masterPrefs']['storeFinderLinkTitle']:'Find In A Store').' <span>&#x00bb;</span></a></div>':'';
		
			if($sRow['itemType']!='physical' && $sRow['itemType']!='donation' && $sRow['itemType']!='membership' && $sRow['itemType']!='custom' && count(accessData('estoreSetup','availableItemTypes'))>1){
            //2-4-25 SMEI - updated to accommodate variable viewing day options
            if($sRow['itemType']=='stream'||$sRow['itemType']=='stream_multi'){
               $shortestStream=$longestStream=$sRow['streamAccessDays']||$_SESSION['masterPrefs']['streamAccessDays']?($sRow['streamAccessDays']?$sRow['streamAccessDays']:$_SESSION['masterPrefs']['streamAccessDays']):0;
               if($_SESSION['masterPrefs']['itemMultiOptionsAll'] && count($itemOpts)>0){
                  foreach($itemOpts as $t=>$i){
                     if(!empty($i['streamDays']) && intval($i['streamDays'])>$longestStream){$longestStream=intval($i['streamDays']);}
                     if(!empty($i['streamDays']) && ($shortestStream==0||intval($i['streamDays'])<$shortestStream)){$shortestStream=intval($i['streamDays']);}
                  }
               }
               $streamMsg=' &#x203a; '.($shortestStream==0?'unlimited':($shortestStream!=$longestStream?$shortestStream.' to '.$longestStream:$longestStream).' day').' online viewing access';
            }
				$iAddlInfo='<div class="shopPopItemTitleNotes">'.accessData('estoreSetup','availableItemTypes',$sRow['itemType']).(!empty($streamMsg)?$streamMsg:'').'</div>';
				$iTitle.=$iAddlInfo; $iTitleMobile.=str_replace('shopPopItemTitleNotes','shopPopItemTitleNotesMobile',$iAddlInfo);
			}
			
			#$iItemNum='<div id="shopPopItemNum">'.$sRow['itemNum'].'</div>';
			#error_log('sRow noteInput: '.$sRow['noteInput']);
			$iNoteInput=$sRow['noteInput']?'<div id="shopPopUserNote"><div id="shopPopNoteTitle">'.
			nl2br(($sRow['noteTitle']?$sRow['noteTitle']:($_SESSION['masterPrefs']['itemTextInputTitleDef']?$_SESSION['masterPrefs']['itemTextInputTitleDef']:'Enter a Note'))).' :</div><textarea id="item_note">'.$sRow['noteDefText'].'</textarea></div>':'';
			
			$iOrigin=$sRow['origin']?'<div id="shopPopOrigin">Origin : <span>'.$sRow['origin'].'</span></div>':'';
			
         //9-11-25 HODAG
         $iDescTop="";
         if(!empty($sRow['descTopCallout'])){
            $descArr=explode('</p>',$sRow['description'],2);
            $iDescTop='<div id="shopPopDescTop">'.array_shift($descArr).'</div>'; #error_log($iDescTop);
            $sRow['description']=implode('</p>',$descArr);
         }

			$iDesc=$sRow['description']||(accessData('whiteLabelSite')&&$sRow['whiteLabelDesc'])?'<div id="shopPopDescription">'.(accessData('whiteLabelSite')&&$sRow['whiteLabelDesc']?$sRow['whiteLabelDesc']:($_SESSION['masterPrefs']['itemDescHTML']?$sRow['description']:nl2br($sRow['description']))).'</div>':'';
			//10-31-20 HODAG custom content for description area
			if(@$contentBlocks['store-item-description-extra']['text']){$iDesc.=$contentBlocks['store-item-description-extra']['text'];} //include any custom code from the admin if available - NOTE, $contentBlocks will NOT be available for ajax calls)
			if($_SESSION['masterPrefs']['storeItemDescExtra']){$iDesc.='<div id="shopPopDescExtra">'.$_SESSION['masterPrefs']['storeItemDescExtra'].'</div>';} //include any custom code from the admin if available

         //show PDF file download if available - 7-2-25 DRP
         if($sRow['libfile_pdf']){
            $iDesc.='<div class="shopPopProdPDF"><a href="'.$sRow['libfile_pdf'].'" target="_blank"><img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" alt="PDF" /><span>'.(!empty($sRow['pdf_title'])?$sRow['pdf_title']:'Product PDF').'</span></a></div>';
         }

         //7-3-25 TWRP
         if($_SESSION['masterPrefs']['itemAlertCallout'] && $sRow['itemAlertTxt']){
            $iDesc='<div id="shopPopDescAlert">'.$sRow['itemAlertTxt'].'</div>'.$iDesc;
         }

			if(($_SESSION['masterPrefs']['usrAcctReqForPricing'] || $_SESSION['masterPrefs']['usrAcctReqForPurchase']) && !$_SESSION['usract']['id']){
				$iPrice='<div id="shopPopAccountAlert"><div>'.($_SESSION['masterPrefs']['usrAcctReqProdAlertText']?$_SESSION['masterPrefs']['usrAcctReqProdAlertText']:
            ('You must have an active user account<br class="hide479" /> to '.($_SESSION['masterPrefs']['usrAcctReqForPurchase']?'purchase this item':'view product pricing'))).
				'</div>'.
            (!empty($_SESSION['masterPrefs']['usrAcctReqNoSignup'])?'':'<a href="javascript:showPopDiv(\'ac\',\'\',\'acct\',\'overview\');" class="shopBtn1">Log In or Sign Up Now</a>').'</div>';
			}elseif($sRow['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && $_SESSION['usract']['id'] && !$_SESSION['usract']['memStoreAccess'] && !$_SESSION['usract']['memStoreBypass']){
				$iPrice='<div id="shopPopAccountAlert"><div>Sorry, your membership account does not<br class="hide479" /> include access to this item</div></div>';
			}elseif($sRow['memAcctReq'] && ($_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['masterPrefs']['memAcctReqForPurchase']) && !$_SESSION['usract']['memActive'] && !$_SESSION['usract']['memStoreBypass']){
				$iPrice='<div id="shopPopAccountAlert"><div>You must have an active membership account<br class="hide479" /> to '.($_SESSION['masterPrefs']['memAcctReqForPurchase']?'purchase this item':'view pricing').
				'</div>'.($_SESSION['usract']['id']?'':'<a href="javascript:showPopDiv(\'ac\',\'\',\'acct\',\'overview\');" class="shopBtn1">Log In Now</a>'.
				(accessData('accountMembershipLandingPage')?' &nbsp;or <a href="'.accessData('accountMembershipLandingPage').'">click here</a> to learn more.':'')).'</div>';
			}elseif(function_exists('customStoreItemRestrictions')){
				$iPrice=customStoreItemRestrictions($sRow,'detail'); //10-17-22 MAS - process any custom user account login processing if needed - put in site-functions.php
			}
			if(!$iPrice){
				//9-4-21- DBH - setup price range display if needed for multi-option / multi-price items
				$priceRange=0;
				$price=number_format($sRow['price'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
				$salePrice=number_format($sRow['salePrice'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
				if($sRow['showPriceRange'] && $sRow['invType']=='multiple'){
					$lowPrice=$highPrice=$saleItem?$sRow['salePrice']:$sRow['price'];
					foreach($itemOpts as $t=>$itm){
						$itmP=$saleItem?$sRow['salePrice']:$sRow['price']; //relative item prices will follow sale price if item is on sale
						if($itm['price'] && $itm['dir']=='more'){$itmP+=floatval($itm['price']);}
						if($itm['price'] && $itm['dir']=='less'){$itmP-=floatval($itm['price']);}
						if($itm['price'] && $itm['dir']=='fixed'){$itmP=floatval($itm['price']);}
						if($itmP<$lowPrice){$lowPrice=$itmP;}
						if($itmP>$highPrice){$highPrice=$itmP;}
					}
               $lowPrice=number_format($lowPrice,($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
               $highPrice=number_format($highPrice,($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
					#$lowPrice=!$_SESSION['masterPrefs']['wholeDollarOnly']?number_format($lowPrice,2,'.',','):$lowPrice;
					#$highPrice=!$_SESSION['masterPrefs']['wholeDollarOnly']?number_format($highPrice,2,'.',','):$highPrice;
					$priceRange=$lowPrice!=$highPrice?1:0; //show the price range by default IF showing all prices in option select
				}
				$iPrice='<div id="shopPopPrice">';
				if($sRow["price"]==0 && $_SESSION['masterPrefs']['zeroPriceAlert']){
					$iPrice.='<span id="shopPopZeroPriceAlert">'.ucwords($_SESSION['masterPrefs']['zeroPriceAlert']).'</span>';
				}else{
					$iPrice.='<span id="'.($saleItem?'shopPopRegSalePrice':'shopPopRegPrice').'">'.
					(!$sRow['onSale']||!$sRow['salePrice']?'<span id="shopPopRegPricePrefix">Only</span>':'').
					(!$priceRange?'$<span'.($saleItem?'':' class="shopPopPriceNumber"').'>'.$price.'</span>':($saleItem?'':'$<span class="shopPopPriceNumber">'.$lowPrice.' - $'.$highPrice.'</span>')).'</span>'.
					($saleItem?'<span id="shopPopSalePrice">$<span class="shopPopPriceNumber">'.($priceRange?$lowPrice.' - $'.$highPrice:$salePrice).'</span></span>':'').
               ($_SESSION['masterPrefs']['currencyCodeDisp']?'<span class="shopPopCurrencyCode">'.$_SESSION['masterPrefs']['currencyCodeDisp'].'</span>':'');
				}
				$iPrice.='</div>';
			}
			
			//never show the total inventory count for multiple option items IF the $outOfStockLevel>0, since this total count may not accurately reflect use accessible inventory

         if($showCanadaInventory){$sRow['inventory']=$sRow['invCanada'];} //10-6-23 if in Canada, use Canadian inventory

			//10-6-22 - MOORE - updated to function properly for all inventory display types 
			$showInv=$sRow['itemType']=='physical' && $_SESSION['masterPrefs']['trackInventory'] 
			&& ($sRow['invType']!='multiple'||$outOfStockLevel==0) 
			&& $sRow['inventory']-$outOfStockLevel>0
			&& ($_SESSION['masterPrefs']['showInventory']=='yes'||($_SESSION['masterPrefs']['showLowInventory'] && $sRow['inventory']<=$_SESSION['masterPrefs']['showLowInventory']))?1:0;

			$iInventory=$showInv?'<div id="shopPopInventory"'.($sRow['inventory']<=intval($_SESSION['masterPrefs']['showLowInventory'])?' class="shopPopInventoryLow"':'').
         ($sRow['invType']=='multiple' && $sRow['invArray'] && $sRow['inventory']>$outOfStockLevel?'style="display:none;"':'').'>'.
			($_SESSION['masterPrefs']['showLowInventory']&&$sRow['inventory']<=intval($_SESSION['masterPrefs']['showLowInventory'])&&$sRow['inventory']>$outOfStockLevel?
			str_replace('##','<span id="shopPopInventoryInner">'.strval($sRow['inventory']-$outOfStockLevel).'</span>',$_SESSION['masterPrefs']['showLowInventoryTxt']):
			($_SESSION['masterPrefs']['showInOrOutOfStock']?($sRow['inventory']>$outOfStockLevel?'In':'Out of').' Stock':($sRow['inventory']>$outOfStockLevel?'('.$sRow['inventory'].' available)':'<span id="shopPopInventorySoldOut">Sold Out</span>'))).
			'</div>':'';

			$iBackordered=$_SESSION['masterPrefs']['showBackordered']&&$sRow['backorderedUntil']&&$sRow['backorderedUntil']>time()?'<div id="shopPopBackordered">Backordered until '.date("n/j/y",$sRow['backorderedUntil']).'</div>':'';
			
			$iOpts=""; ob_start(); $InvArrayOptsAvailable=0; #determine if this item has multiple options available - keep track of how many options are available
			if($sRow['invType']=='multiple' && $sRow['invArray'] && ($sRow['itemType']!='physical' || !$_SESSION['masterPrefs']['trackInventory'] || $sRow['inventory']>$outOfStockLevel)){
				#$itemOpts=unserialize($sRow['invArray'],['allowed_classes'=>false]); //already unserialized above
				if(count($itemOpts)>0){ ?>	
					<div id="shopPopOpts"><?php $optSelectHTML=""; $preSelOptIndex=0; $optSelectJS="";
						//see if a pre-selected option was provided
						$preSelOpt=($_REQUEST['selop']?strip_tags($_REQUEST['selop']):'');#error_log($sRow['defOptSelect']);
						
                  //7-11-24 if Canada prod availability is completely separate, and we're on the Canada site, dont show any noCanada marked options
                  if($canadaSeparateDisp && $_SESSION['canadaIP']){ 
                     $itemOptsCA=array();
                     foreach($itemOpts as $t=>$i){if(!$i['noCanada']){$itemOptsCA[$t]=$itemOpts[$t];}}
                     $itemOpts=$itemOptsCA;
                  }
                  
                  //11-17-20 HODAG - check for preset option selection in this item record - NOTE THIS ASSUMES INVENTORY IS AVAILABLE FOR ALL OPTIONS since its index based and may go beyond actual available options if many are unavailable
						if(!$preSelOpt&&$sRow['defOptSelect']&&$sRow['defOptSelect']!='None'){
							if($sRow['defOptSelect']=='Random'){$preSelOptIndex=rand(1,count($itemOpts));}
							elseif($sRow['defOptSelect']=='First Option'){$preSelOptIndex=1;}
							elseif($sRow['defOptSelect']=='Last Option'){$preSelOptIndex=count($itemOpts);}
						}
                  //if the $singleItmOpt variable was provided, this is a single sub option of a store item that is being shown individually, SO PRESET the current option as selected, and show NO OTHER options
						//NOTE that inventory availability for the single item opt will have been determined already by the enclosing script
						if($singleItmOpt){ $InvArrayOptsAvailable=1; 
							$optSelectHTML='<span id="itemOptsTitle">'.$singleItmOpt['title'].'</span>'; ?><input type="hidden" id="item_opt" name="item_opt" value="<?php print $singleItmOpt['title']; ?>"><?php
						}else{
							$basePrice=$saleItem?$sRow['salePrice']:$sRow['price'];
							foreach($itemOpts as $t=>$i){
                        #if($canadaSeparateDisp && $_SESSION['canadaIP'] && $i['noCanada']){continue;} //7-11-24 - non-canada options are removed above
                        if($showCanadaInventory){$i['inventory']=$i['invCanada'];} //10-6-23 if in Canada, use Canadian inventory
								if(($sRow['itemType']=='physical'||$sRow['itemType']=='multi_type') && !$i['noStock'] && $_SESSION['masterPrefs']['trackInventory'] && $i['inventory']<=$outOfStockLevel){$i['noStock']=1;}
								#if(!$_SESSION['masterPrefs']['trackInventory'] || $i['inventory']>$outOfStockLevel){ $InvArrayOptsAvailable++; //increment the count of available item options 
								if(!$i['noStock']||$_SESSION['masterPrefs']['showSoldOut']=='yes'){ if(!$i['noStock']){$InvArrayOptsAvailable++;} //increment the count of available item options 
									//11-17-20 HODAG - if no pre-selection option provided, but this store is set to have first option pre-selected, add here - UNLESS the current option is out of stock (1-18-22)
									$optSelected=!$i['noStock']&&(($preSelOpt&&$preSelOpt==$i['rID'])||($preSelOptIndex&&$preSelOptIndex==$InvArrayOptsAvailable))?1:0;
                           if($optSelected){$optSelectJS='itmOptChanged();';}
									$optSelectHTML.='<option value="'.$t.'"'.($optSelected?' selected':'').($i['noStock']?' disabled':'').'>'.$t;
									#($i['price']?' &nbsp;('.($i['dir']=='more'?'+':($i['dir']=='less'?'-':'')).'$'.$i['price'].')':'').
									if($sRow['showPriceRange']||($i['price']&&$i['dir'])){
										$optPrice=$basePrice;
										if($i['price']&&$i['dir']=='more'){$optPrice+=$i['price'];}
										if($i['price']&&$i['dir']=='less'){$optPrice-=$i['price'];}
										if($i['price']&&$i['dir']=='fixed'){$optPrice=$i['price'];}
										#$optPrice=$i['dir']=='more'?$basePrice+$i['price']:($i['dir']=='less'?$basePrice-$i['price']:$i['price']);
										if($optPrice<0){$optPrice=0;} //be sure the final option price is NOT below zero
										$optSelectHTML.=' &nbsp;($'.number_format($optPrice,($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').')';
										#$optSelectHTML.=' &nbsp; ('.($i['dir']=='more'?'+':'-').'$'.number_format($i['price'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').')';
									} 
                           //option select suffixes updated for Moore sites - 10-7-22
									if($i['noStock']){$optSelectHTML.='&nbsp;&bull;&nbsp;out of stock';}
									elseif($_SESSION['masterPrefs']['showLowInventory']&&$i['inventory']<=intval($_SESSION['masterPrefs']['showLowInventory'])&&$i['inventory']>$outOfStockLevel){
										$optSelectHTML.='&nbsp;&bull;&nbsp;'.str_replace('##',strval($i['inventory']-$outOfStockLevel),$_SESSION['masterPrefs']['showLowInventoryTxt']);}
									elseif($_SESSION['masterPrefs']['showInventory']=='yes'&&$i['inventory']-$outOfStockLevel>0&&!$_SESSION['masterPrefs']['showInOrOutOfStock']){
										$optSelectHTML.=' &nbsp;:&nbsp; '.($i['inventory']-$outOfStockLevel).' available';
									}
                           //9-29-23 HODAG - adding Canada availability note to individual product options if needed - dont use showCanadaNotes option here - always show this alert if applicable (NOT if Canada display is completely separate -> $canadaSeparateDisp)
                           if(!$canadaSeparateDisp&&!$i['noStock']&&($i['noCanada']||($showCanadaAvailable&&!$sRow['noShipCanada']&&$sRow['invCanada']&&$i['invCanada']-$outOfStockLevel<=0))){
                              $optSelectHTML.=" (".($_SESSION['masterPrefs']['canadaNoInventoryPerSkuMsg']?$_SESSION['masterPrefs']['canadaNoInventoryPerSkuMsg']:"US Only").")";
                           }
									$optSelectHTML.='</option>';
								}
							} 
							//if select list entries were created, output here
							if($optSelectHTML){
								$optSelectHTML='
								<select id="item_opt" name="item_opt" onchange="itmOptChanged();" aria-label="Item Options">
								<option value="">-- Select --</option>'.$optSelectHTML.'</select>';
								ob_start(); ?>
								<script type="text/javascript">
									<?php 
                           if($_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showLowInventory']){ //set inventory alert values if needed ?>
										var lowInvAlertLevel=<?php print intval($_SESSION['masterPrefs']['showLowInventory']); ?>;
										var itmInvObj=new Object();
										<?php
										foreach($itemOpts as $t=>$i){
											print "itmInvObj['".$t."']=".($i['inventory']-$outOfStockLevel).";\n";
										}
									}
                           //4-30-24 MOORE - add item option numbers, for use in facebook shop tracking viao fb_pixel.php fbPixelUpdate() function called below
                           if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']){ ?>
                              var itmNumObj=new Object();
										<?php
										foreach($itemOpts as $t=>$i){
											print "itmNumObj['".$t."']='".str_replace("'",'',$i['itemNum'])."';\n";
										}
									}
									//9-27-25 MOORE - switch to default image for current selection if available - create this object even if no def images available or assigned ?>
                           var itmDefImgObj=new Object();
                           <?php
                           foreach($itemOpts as $t=>$i){
                              print "itmDefImgObj['".$t."']=".intval($i['defImage']??0).";\n";
                           }
                           ?>
									function itmOptChanged(){
                              optV=$("#item_opt").val();
									   <?php if($_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showLowInventory']){ //update inventory alerts if needed ?>
											optInvVal=itmInvObj[optV];
											//alert(lowInvObj[optV]);
											showInvAlrt=(optInvVal>0 && optInvVal<=lowInvAlertLevel)?1:0;
											$("#shopPopInventoryInner").html(showInvAlrt?optInvVal:'');
											$("#shopPopInventory").css('display',showInvAlrt?'inline-block':'none');
									   <?php } 
                              if(!empty($_SESSION['sitePanels']['_estore_items']['imageAssocOpts'])){ //4-11-24 DBH - show associated product image for current selection if assigned ?>
                                 optImgCk=optV.replace(/ /g, "_");//console.log(optImgCk);
                                 if($(".relopt_"+optImgCk).length>0){
                                    ckInc=parseInt($(".relopt_"+optImgCk).data('thumbinc'));//console.log(ckInc);
                                    updateShopPopImg(0,ckInc);
                                 }
                              <?php }elseif(empty($_SESSION['sitePanels']['singleImageOnly'])){ //9-27-25 MOORE - if not associating images via gallery but do have mutiple image, see if any def image is assigned to current opt ?>
                                 optDefImg=itmDefImgObj[optV]??0; //console.log('optV: '+optV+', optDefImg: '+optDefImg);
                                 if(optDefImg>0){
                                    updateShopPopImg(0,optDefImg-1);
                                 }
                              <?php } ?>
										//if this item has an alternate price, update the pricing value
										if($("#item_opt option:selected").text().indexOf("$")!=-1){//alert('price variable');
										priceVariant=parseFloat($("#item_opt option:selected").text().split('$')[1]).toFixed(<?php print $_SESSION['masterPrefs']['wholeDollarOnly']?0:2; ?>);
										$(".shopPopPriceNumber").html(priceVariant);
										}else if($(".shopPopPriceNumber").html()!=$("#item_price").val()){$(".shopPopPriceNumber").html($("#item_price").val());}
                              //4-30-24 MOORE - if facebook pixel store tracking is in use, also run the fbPixelUpdate() function
                              if(typeof fbPixelUpdate === 'function'){fbPixelUpdate('prodOptSelect');}
									}
									<?php print !empty($optSelectJS)?'$(document).ready(function(){'.$optSelectJS.'});':''; ?>
								</script>
								<?php $optSelectHTML.=ob_get_clean(); 
							}
						}
						//now add the option select HTML if available - otherwise only include a hidden input indicating that no options are available - preventing this item from being added to the cart
						if($optSelectHTML){
							print '<span id="itemOptsTitle">'.($sRow['optsTitle']?$sRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle']).'</span><span>:&nbsp; </span>'.$optSelectHTML;
						}else{
							print '<input type="hidden" id="item_opt" name="item_opt" value="unavailable" />';
						}
						//check for sizing chart inclusion
						if($sRow['sizeChart']){ 
							if(@processDB('queryRowCt',("SELECT * FROM `_estore_size_charts` WHERE `id`='".$sRow['sizeChart']."' AND `myimg_1`!='' AND `approved`='1' LIMIT 1"))>0){
							?>
							<a id="shopPopItemOptsChart" href="javascript:void(0);" onclick="showPopDiv('fl',<?php print $sRow['sizeChart']; ?>,'_estore_size_charts','','',1,0,'',1,'');"
                            ><span id="shopPopItemOptsChartPlus">+</span> <span id="shopPopItemOptsChartTitle"><?php print $sRow['optsTitle']?$sRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle']; ?> Chart</span></a>
						<?php }} ?>
					</div><?php
				}
			} $iOpts=ob_get_clean(); //save whatever data was created
			
			$iProdNav=""; 
			if($sRow['storeShow']){ //only show previous/next buttons if this item appears in the store
				ob_start(); #add previous and next buttons if available - in overlay mode the category will be 'all' 
				if($popDiv){$c='all'; $scType=""; require('estore-content-query.php');}
				#error_log('setup nex/prev nav, sRowCt='.$sRowCt);
				if($sRowCt>0){ 
					//find the location of the current item
					$pFound=0;
					while($sRowCk=processDB('assoc',$sResCt)){#error_log('invArray='.$sRowCk['invArray']);
						if($sRowCk['id']==$sRow['id']){$pFound=1;}
						elseif($pFound==0){$sPrev=$sRowCk;}
						elseif($pFound==1){$sNext=$sRowCk;break;}
					}
					//add contextual back button
					//print '<div id="shopPopPrevNext"><a href="/estore'.($sCat && $sCat!='all'?'/'.$sCat:'').'">&#x00ab; '.($sCat && $sCat!='all' && $sCatTitle?'Show All '.$sCatTitle:'Show All').'</a>';
					$backURL='/estore/'.($sCat && $sCat!='all'?($scType=='PromoPage'?'sale/':'').$sCat.'/':'').($sSubCatGroupURL?$sSubCatGroupURL.'/':'').($sSubCatURL?$sSubCatURL.'/':'').($sSubCatArgs?'?'.$sSubCatArgs:'');
					if($_SESSION['estoreFilters']['pg'] && !$_SESSION['masterPrefs']['ajaxPageLoad']){$backURL.=(strpos($backURL,'?')===false?'?':'&').'pg='.$_SESSION['estoreFilters']['pg'];} //add the page value if provided, to return to the correct category page
					print '<div id="shopPopPrevNext"><a href="'.$backURL.'" id="shopPopBackToShopLink">&#x00ab; '.($_SESSION['masterPrefs']['shopItemShowAllBtnTitle']?$_SESSION['masterPrefs']['shopItemShowAllBtnTitle']:'Back to Shop').'</a>';
					//create the links if ID's were found
					if($sNext || $sPrev){
						if($sPrev){
							if($popDiv){$sPrev="javascript:showPopDiv('st',".$sPrev['id'].");";}
							else{
								//if the previous page has saleCat item options, add that data to the previous page link
								if($showSaleCatPerOpt && $sPrev['invArray'] && strpos($sPrev['invArray'],'"saleCat";s:1:"1"')!==false){
									$sPrevItemOpts=unserialize($sPrev['invArray'],['allowed_classes'=>false]);
									foreach($sPrevItemOpts as $t=>$i){if($i['saleCat']){$singlePrevNewItemID=$i['rID'];}} //looking for the last saleCat option, so don't break the foreach loop
								}
								$goItmData=$singlePrevCurItemID?$sRow:$sPrev;
								$goItmURL=prepActionLink($goItmData['id'],$goItmData['action'],"href",$goItmData['lookupURL']); unset($goItmData);
								$sPrev=(accessData('altSiteRootURL')??'').str_replace('/all/','/'.($scType=='PromoPage'?'sale/':'').$sCat.'/'.($sSubCatGroupURL?$sSubCatGroupURL.'/':'').($sSubCatURL?$sSubCatURL.'/':''),$goItmURL).($sSubCatArgs&&!$_SESSION['masterPrefs']['shopItemNoQueryString']?'?'.$sSubCatArgs:'');
								if($singlePrevCurItemID||$singlePrevNewItemID){$sPrev.=(strpos($sPrev,'?')===false?'?':'&').'sglop='.($singlePrevCurItemID?$singlePrevCurItemID:$singlePrevNewItemID);}
							}
							print '<a href="'.$sPrev.'">&#x2039; Previous</a>';
						}
						if($sNext){
							if($popDiv){$sNext="javascript:showPopDiv('st',".$sNext['id'].");";}
							else{
								//if the previous page has saleCat item options, add that data to the previous page link
								if($showSaleCatPerOpt && $sNext['invArray'] && strpos($sNext['invArray'],'"saleCat";s:1:"1"')!==false){
									$sNextItemOpts=unserialize($sNext['invArray'],['allowed_classes'=>false]);
									foreach($sNextItemOpts as $t=>$i){if($i['saleCat']){$singleNextNewItemID=$i['rID'];break;}} //looking for the first saleCat option, so break as soon as one is found
								}
								$goItmData=$singleNextCurItemID?$sRow:$sNext;
								$goItmURL=prepActionLink($goItmData['id'],$goItmData['action'],"href",$goItmData['lookupURL']); unset($goItmData);
								$sNext=(accessData('altSiteRootURL')??'').str_replace('/all/','/'.($scType=='PromoPage'?'sale/':'').$sCat.'/'.($sSubCatGroupURL?$sSubCatGroupURL.'/':'').($sSubCatURL?$sSubCatURL.'/':''),$goItmURL).($sSubCatArgs&&!$_SESSION['masterPrefs']['shopItemNoQueryString']?'?'.$sSubCatArgs:'');
								if($singleNextCurItemID||$singleNextNewItemID){$sNext.=(strpos($sNext,'?')===false?'?':'&').'sglop='.($singleNextCurItemID?$singleNextCurItemID:$singleNextNewItemID);}
							}	
							print '<a href="'.$sNext.'">Next &#x203a;</a>';
						}
					}
					print '</div>'; //close shopPopPrevNext div
				} $iProdNav=ob_get_clean(); //save whatever data was created
			}
			
			$iQty=""; ob_start(); //quantity selection if available
			if((/*!$sRow['userAcctReq'] ||*/ (!$_SESSION['masterPrefs']['usrAcctReqForPricing'] && !$_SESSION['masterPrefs']['usrAcctReqForPurchase']) || $_SESSION['usract']['id']) 
			&& (!$sRow['memAcctReq'] || (!$_SESSION['masterPrefs']['memAcctReqForPricing'] && !$_SESSION['masterPrefs']['memAcctReqForPurchase']) || $_SESSION['usract']['memStoreAccess'] || $_SESSION['usract']['memStoreBypass'])){
				//NOTE - if tracking inventory and 'invType'=='multiple', show out of stock even if some total inventory is available above the $outOfStockLevel value, but no individual option is above the $outOfStockLevel level
				if($sRow['itemType']!='physical' || !$_SESSION['masterPrefs']['trackInventory'] || ($sRow['invType']=='multiple' && $InvArrayOptsAvailable>0) || ($sRow['invType']!='multiple' && @$sRow['inventory']>$outOfStockLevel)){ 
					if($sRow["price"]>0 || !$_SESSION['masterPrefs']['zeroPriceAlert']){
						if($_SESSION['masterPrefs']['qtyFixed'] || $sRow['qtyFixed'] || ($sRow['itemType']!='physical'&&$sRow['itemType']!='donation'/*&&($sRow["itemType"]!='multi_type'||$sRow['noPhysical'])*/)){ 
							#setup hidden qty input if fixed ?><input type="hidden" name="item_qty" id="item_qty" value="<?php print $sRow['qtyFixed']?$sRow['qtyFixed']:1; ?>" /><?php 
						}else{ ?><div id="shopPopQuantity"><span id="shopPopQuantityTitleInput"><span>Q<span>uanti</span>ty</span><span>:&nbsp; </span> <input 
							type="text" name="item_qty" id="item_qty" value="1<?php #print @$_SESSION['cart']['items']['item'.$sRow['id']]['qty']?$_SESSION['cart']['items']['item'.$sRow['id']]['qty']:1; #show existing cart qty if any ?>" onclick="$(this).val('');"
							class="shopItemQty" aria-label="Item Quantity" /><span id="shopPopItemCartQty"><?php
							$curCartQty=@intval($_SESSION['cart']['items']['item'.$sRow['id']]['qty']); #NOTE - this alert will ONLY show for items WITHOUT option selections error_log('curCartQty: '.$curCartQty);
							if($curCartQty>0){print 'Qty '.(accessData('estoreSelectOnly')?'selected':'in cart').': '.$curCartQty;}
							?></span></span></div><?php
							if(accessData('estoreGoogleTracking')){print gaItemQtySelectUpdate();} /*3-18-21 HODAG Google tracking attributes - update add to cart button attributes when qty changes*/
						}
					}
				}
			} $iQty=ob_get_clean(); //save whatever data was created
			
			$iCartNav=""; ob_start(); //setup cart nav options	
			#add to cart / view cart ?>
            <?php if((/*!$sRow['userAcctReq'] ||*/ (!$_SESSION['masterPrefs']['usrAcctReqForPricing'] && !$_SESSION['masterPrefs']['usrAcctReqForPurchase']) || $_SESSION['usract']['id']) 
            && (!$sRow['memAcctReq'] || (!$_SESSION['masterPrefs']['memAcctReqForPricing'] && !$_SESSION['masterPrefs']['memAcctReqForPurchase']) || $_SESSION['usract']['memStoreAccess'] || $_SESSION['usract']['memStoreBypass'])){
            ?>
				<div id="shopPopCartNav"> 
               <?php if(accessData('estoreSelectOnly')){ //JSD white label site & Deerview site
                  if($sRow["outOfStock"] && $_SESSION['masterPrefs']['showInOrOutOfStock']){ $showOutOfStockMsg=1; ?>
                     <a href="javascript:void(0);" class="shopBtnDead shopBtnSelections shopPopOutOfStockBtn" id="shopPopCartNavAdd">Out Of Stock</a>
               <?php }elseif(accessData('estoreSelectWholeProds') || $sRow['whiteLabelSgl'] || count($gallery)<2){ #curItemID,curItemOpt,useForm,inPopDiv,wlSite ?> 
                     <a href="javascript:addToCart(<?php print $sRow['id']; ?>,0,0,0,1);" class="shopBtn1 shopBtnSelections" id="shopPopCartNavAdd">Add This Product <br />To My Selections</a>
                     <a href="javascript:void(0);" class="shopBtnDead shopBtnSelections" id="shopPopCartNavAdding">Updating Selections</a>
                  <?php }else{ ?>
                     <div class="shopBtnSelectThumbnails">Click through the thumbnails<br />to make your selections</div>
                  <?php } ?>
                  <a href="<?php print accessData('altSiteRootURL')??''; ?>/estore-cart" class="shopBtn3 shopBtnSelections" id="shopPopCartNavViewCart">Review My <br />Selections<span id="shopPopCartNavAddArrows" class="shopBtnArrows"> &#x00bb;</span></a>
               <?php }else{ ?>
                  <!--<a href="javascript:void(0);" class="shopBtnDead" id="shopPopCartNavAdd">Account Required</a>-->
                  <?php if($sRow["outOfStock"] && $_SESSION['masterPrefs']['showInOrOutOfStock']){ $showOutOfStockMsg=1; ?>
                     <a href="javascript:void(0);" class="shopBtnDead shopPopOutOfStockBtn" id="shopPopCartNavAdd">Out Of Stock</a>
                  <?php }elseif($sRow["price"]==0 && $_SESSION['masterPrefs']['zeroPriceAlert']){ ?>
                     <a href="javascript:void(0);" class="shopBtnDead" id="shopPopCartNavAdd"><?php print $_SESSION['masterPrefs']['zeroPriceAlert']; ?></a>
                  <?php }elseif(($sRow['itemType']=='physical'||$sRow['itemType']=='donation'||($sRow["itemType"]=='multi_type'&&!$sRow["noPhysical"])) && $_SESSION['masterPrefs']['trackInventory'] && (@$sRow['inventory']<=$outOfStockLevel || ($sRow['invType']=='multiple' && $sRow['invArray'] && $InvArrayOptsAvailable==0))){ $showOutOfStockMsg=1; ?> 
                     <a href="javascript:void(0);" class="shopBtnDead shopPopOutOfStockBtn" id="shopPopCartNavAdd"><?php print $_SESSION['masterPrefs']['showInOrOutOfStock']?'Out Of Stock':'Sold Out'; ?></a>
                  <?php /*}elseif($_SESSION['masterPrefs']['showBackordered']&&$sRow['backordered']){ ?> 
                  <a href="javascript:void(0);" class="shopBtnDead" id="shopPopCartNavAdd"><?php print 'Backordered'; ?></a>
                  <?php*/ }else{ //2-3-25 DBH - added membership option ?>
                     <a href="<?php print $sRow['itemType']=='membership'?'/estore?mem='.strtolower($sRow['memType']):'javascript:void(0);" onclick="addToCart('.$sRow['id'].',\''.($sRow['itemType']=='custom'?($sRow['customOpt']??''):'').
                     '\',0,'.($popDiv?1:0).');'; ?>" class="shopBtn1" id="shopPopCartNavAdd"<?php 
                     if(accessData('estoreGoogleTracking')){print gaShopLinkAttributes('add',$sRow);}/*3-18-21 HODAG Google tracking attributes*/ ?>>Add To Cart<span id="shopPopCartNavAddArrows" class="shopBtnArrows"> &#x00bb;</span></a>
                     <a href="javascript:void(0);" class="shopBtnDead" id="shopPopCartNavAdding" style="display:none;">Updating<span class="hide320"> Cart</span></a>
                  <?php } ?>
                  <!--<img src="/_images/estore/cart-pop.gif" width="92" height="25" alt="view cart" style="position:absolute;right:102px;" class="handCursor" onclick="top.location='/estore-cart';"
                  onmouseover="$(this).stop().animate({opacity:.7},150,'easeOutQuad');" onmouseout="$(this).stop().animate({opacity:1},150,'easeOutQuad');" />-->
                  <a href="/estore-cart" class="shopBtn3" id="shopPopCartNavViewCart">View Cart<span id="shopPopCartNavViewArrows" class="shopBtnArrows"> &#x203a;</span></a>
               <?php } ?>
            </div>
			<?php } $iCartNav=ob_get_clean(); //save whatever data was created
			
			$iWishlist=""; 
			if($sRow['storeShow']){ //only show wishlist if this item appears in the store
				ob_start(); //setup wishlist options	
				if(accessData('txnUserAccts')||!empty($showOutOfStockMsg)){ #wishlist and 1 left email require user accounts ?>
					<div id="shopPopAlertLinks"><?php
						if(accessData('accountWishList')){ ?>
							<a href="javascript:wishListAction('add-from-item',<?php print $sRow['id']; ?>,'ckOpts');" id="shopPopWishList">+ Add To Wish List</a><?php
							if($sRow['itemType']=='physical' && $_SESSION['masterPrefs']['trackInventory'] && @$sRow['inventory']>($outOfStockLevel+1)){ 
								?><a href="javascript:wishListAction('alert-from-item',<?php print $sRow['id']; ?>,'ckOpts',1);" id="shopPopSendEmail">Email Me When 1 Left</a><?php 
							} 
						}
                  if(!empty($showOutOfStockMsg) && !empty($_SESSION['masterPrefs']['outOfStockDetailTxt'])){print str_replace('<pid>',$sRow['id'],$_SESSION['masterPrefs']['outOfStockDetailTxt']);} //9-26-24 TWRP - <pid> optional
                  ?>
						<div style="clear:both;"></div>
					</div>
					<?php
				} $iWishlist=ob_get_clean(); //save whatever data was created
			}
				
			$iSocialMedia=""; ob_start(); //setup social media sharing options ## 7-12-23 - addThis IS DEAD - updated similar to page_setup.php social sharing
			if(!$popDiv && $sRow['storeShow'] && $_SESSION['masterPrefs']['enableShare']=='yes'){ 
            $smStandardIcons=$iLayout=='zubaz'||$iLayout=='mas'||$iLayout=='nosejammer'||$iLayout=='hodag'||$iLayout=='dbh'||$iLayout=='racegas'?1:0; 
            $smCustomIcons=!$smStandardIcons&&$_SESSION['masterPrefs']['customSharingIcons']?1:0; ?>
				<div id="shopPopSocialMedia">
               <span class="addThisTitle">Share:</span>
					<div id="shopPopAddThisTools">
                  <a href="javascript:void(0);" onclick="goURL('https://www.facebook.com/sharer/sharer.php?u=<?php print urlencode($shopItemURL); ?>','popup',700,400,1,1,'');" class="addThisFB"><img 
                  src="<?php print $smCustomIcons?'/_images/site/link_facebook_norm.gif':'/_images/shared/_socialNetwork/black-facebook.png'; ?>" 
                  width="24" height="19" alt="Share to Facebook" class="mouseTogOpacity2 addThisIcon" /></a>
                  <span class="addthis_separator">&nbsp;&nbsp;</span>
                  <a href="javascript:void(0);" onclick="goURL('https://twitter.com/intent/tweet?text=<?php print str_replace('"',"",str_replace("'","",$sRow['title'])).' : '.urlencode($shopItemURL); ?>','popup',700,400,1,1,'');" class="addthis_button_twitter"><img 
                  src="<?php print $smCustomIcons?'/_images/site/link_twitter_norm.gif':'/_images/shared/_socialNetwork/black-twitter.png'; ?>" 
                  width="24" height="19" border="0" alt="Share to Twitter" class="mouseTogOpacity2 addThisIcon" /></a>
                  <?php /*if($_SESSION['masterPrefs']['enableImagePins']=='yes'){ #$smImage ?>
                     <span class="addthis_separator">&nbsp;&nbsp;</span>
                     <a class="addthis_button_pinterest_share"><img src="/_images/shared/_socialNetwork/black-pinterest.png" width="24" height="19" border="0" alt="Share on Pinterest" class="mouseTogOpacity2 addThisIcon" /></a>
                  <?php }*/ ?>
					</div>
               <div style="clear:both;"></div>
				</div>
				<?php 
			} $iSocialMedia=ob_get_clean(); //save whatever data was created
			
			$iBreadcrumbs=!$popDiv && $_SESSION['masterPrefs']['showItemBreadcrumbs'] && $sCatTitle?'<div id="shopPopBreadcrumbs"'.
			($scRow['field']&&$_SESSION['masterPrefs']['showCatCustomBkgds']?' style="background:#'.$scRow['field'].';"':'').'>'.$sCatTitle.($sSubCat?' &nbsp;&#x203a;&nbsp; '.$sSubCat:'').'</div>':'';
			//add any additional subCat selections to the breadcrumb title
			if($iBreadcrumbs && $subCatGroups){
				$iBreadcrumbs=str_replace('</div>','',$iBreadcrumbs);
				foreach($subCatGroups as $sbCol => $sbGroup){
					if($sbGroup['filterVal']){$iBreadcrumbs.=' &nbsp;/&nbsp; '.$sbGroup['filterVal'];}
				}
				$iBreadcrumbs.='</div>';
			}
			
			$iDiv='<div class="shopPopTextDivider"></div>';
			
			$iCartAdd='<div id="shopPopAddedAlertContainer"><div class="shopPopAddedAlert" id="shopPopAddedAlert"><!--ajax populated--></div></div>';
			
			$iGroupOpen='<div class="shopPopTextGroup">'; 
			$iGroupClose='</div>';
			
			//if this product allows bulk discounts, setup any bulk discount offer available for the current product - look for product specific bulk discounts FIRST, then goto all product discounts
			$iBulkOffer=""; $purchaseBlocked=$_SESSION['masterPrefs']['usrAcctReqForPricing'] && !$_SESSION['usract']['id']?1:0;

			if(!$purchaseBlocked&&!$sRow['noBulk']&&$_SESSION['masterPrefs']['bulkDiscountsAdvertise']&&($_SESSION['masterPrefs']['bulkCostDiscounts']||$_SESSION['masterPrefs']['bulkShipDiscounts'])){
				$chkOpen="SELECT * FROM `_estore_bulk_discounts` WHERE ";
				$chkProd="`estoreItems` LIKE '%\"item".$sRow['id']."\";a:%'";
				$chkAll="`estoreItems`='a:0:{}'";
				$chkClose=($saleItem?" AND `regPriceOnly`!='1'":"")." AND `bulkArray`!='' AND `bulkArray`!='a:0:{}' AND `startDate`<='".time()."' AND (`endDate`='0' OR `endDate`>='".time()."') AND `approved`='1'";
				$chkClose.=" ORDER BY `startDate` DESC, `endDate` DESC, `id` DESC LIMIT 1";
				$pcRes=processDB('query',$chkOpen.$chkProd.$chkClose); //check for product specific bulk discounts first
				if(processDB('rowCt',$pcRes)==0){$pcRes=processDB('query',$chkOpen.$chkAll.$chkClose);$pCodeGeneral=1;} //check for general bulk discounts if no prod specific found
				// if any bulk discount is available, process here
				if(processDB('rowCt',$pcRes)>0){
					$pcRow=processDB('assoc',$pcRes); #error_log($pcRow['code']);
					$bulkArray=$pcRow['bulkArray']?unserialize($pcRow['bulkArray'],['allowed_classes'=>false]):array(); //the bulk array will already be in ascending order, so check for the next bulk discount level above the current cart total for the current item
					$bAdCt=0; $bulkArrayCt=0; $bulkArrayTotal=count($bulkArray);
					//if this bulk offer already exists in the cart, then other applicable products may already be in the cart, 
					//so use the overall current cart qty applied to this promo, rather than just this particular item's current cart qty
					$bulkCkQty=$_SESSION['cart']['bulkDiscount']['c']['d'.$pcRow['id']]?$_SESSION['cart']['bulkDiscount']['c']['d'.$pcRow['id']]['qty']:$curCartQty;
					#error_log('current item cart qty='.$curCartQty);
					foreach($bulkArray as $k => $v){ $bulkArrayCt++; #error_log($k);
						if($bulkCkQty<$v['qty'] || ($bulkArrayCt==$bulkArrayTotal)){ //always look for qtys ABOVE the current qty to incentivise further purchase - show at LEAST the last offer (if the current qty is higher than highest offer)
							#error_log('current qty in cart='.$curCartQty.', current discount offer='.$v['pDisc'].'%');
							if($_SESSION['masterPrefs']['bulkCostDiscounts']){
								$iBulkOffer.='<div class="shopPopBulkOffer"><table border="0" cellpadding="0" cellspacing="0"><tr><td class="shopPopBulkQty">Buy '.$v['qty'].' or more '.
								($pcRow['showCode']?$pcRow['code']:($pCodeGeneral?$_SESSION['masterPrefs']['bulkDiscountAdTitle']:'')).
								' and <span>save!</span></td><td class="shopPopBulkPerc">save '.$v['pDisc'].'%</td></tr></table></div>';
							}
							#if($_SESSION['masterPrefs']['bulkShipDiscounts']){}
							$bAdCt++; //once we're reached the limit of bulk discount offer displays, break the loop
							if($bAdCt>=$_SESSION['masterPrefs']['bulkDiscountsAdvertise']){break;}
						}
					}
				}
			}
			
			//prep any product features
			$iProdFeatures="";
			if($_SESSION['masterPrefs']['productFeatures'] && $sRow['features']){
            if(!empty($sRow['collapseTag'])){$sRow['features']=processAutoCollapse($pData,$sRow['features'],'<'.$sRow['collapseTag'].'>');}
				$iProdFeatures='<div class="shopPopProdFeatures">'.$sRow['features'].'</div>'; #shopPopDescription
			}
			
			//prep any product specs
			$iProdSpecs="";
			if($_SESSION['masterPrefs']['productSpecs'] && $sRow['specs']){//error_log('specs found, collapseTag: '.$sRow['collapseTag']);
            if(!empty($sRow['collapseTag'])){$sRow['specs']=processAutoCollapse($pData,$sRow['specs'],'<'.$sRow['collapseTag'].'>');}
				$iProdSpecs='<div class="shopPopProdSpecs">'.$sRow['specs'].'</div>'; #shopPopDescription
			}
			
			//prep any label graphic
			$iProdLabel="";
			if($_SESSION['masterPrefs']['productLabel'] && $sRow['myimg_label']){
				$iProdLabel='<div class="shopPopProdLabel">'.imageOutput(array('outputFolder'=>'page','src'=>$sRow['myimg_label'],'format'=>'jpg','output'=>"img",
				'cropToW'=>$_SESSION['mediaDef']['shopPopLabel']['crop'],'cropToH'=>$_SESSION['mediaDef']['shopPopLabel']['crop'],"noEnlarge"=>1,
				'maxW'=>$_SESSION['mediaDef']['shopPopLabel']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopPopLabel']['maxH'],'quality'=>$_SESSION['mediaDef']['shopPopLabel']['quality'])).'</div>';
			}
			
			//prep any product reviews - updated with inline review inputs option for MOORE sites - 5/31/22
			$iProdReviews='';
			if($_SESSION['masterPrefs']['productReviews']){#error_log('show reviews');
				//look for existing reviews
				$rTbl='testimonials'; $dispLimit=accessData($_SESSION['masterPrefs']['reviewDispLimit'])?accessData($_SESSION['masterPrefs']['reviewDispLimit']):3;
				if(table_exists('_table_relations')){
					$tq="SELECT ".$rTbl.".* FROM _table_relations JOIN ".$rTbl." WHERE _table_relations.tbl2='_estore_items' AND _table_relations.row2='".$sRow['id']."' AND _table_relations.tbl1='".$rTbl."' AND _table_relations.row1=".$rTbl.".id ".
					"AND ".$rTbl.".actionContent!='' AND ".$rTbl.".approved='1' ORDER BY `dispOrder`+0 ASC LIMIT ".($dispLimit+1);
					$tRes=processDB('query',$tq);
				}else{
					$tRes=processDB('query',"SELECT * FROM `".$rTbl."` WHERE (`assocProds` LIKE '%|".$sRow['id']."' OR `assocProds` LIKE '%|".$sRow['id']."~%') AND `approved`='1' ORDER BY `dispOrder`+0 ASC LIMIT ".($dispLimit+1));
				}
				$revCt=processDB('rowCt',$tRes);

				$iProdReviews.='<div id="shopPopReviews"'.($revCt==0?' class="shopPopNoReviewsContainer"':'').'><h3 id="shopPopReviewsTitle">'.(intval($_SESSION['masterPrefs']['productReviews'])?'Reviews':$_SESSION['masterPrefs']['productReviews']).'</h3>';
				if($_SESSION['masterPrefs']['productReviewsInline']){ ob_start(); ?> 
				<div id="shopPopReviewSubmitResult"></div>
				<div id="shopPopReviewSubmitInline" class="flex-container">
					<div>
						<form id="inline_rev_form" action="#">
							<input type="hidden" name="action" id="irev_action" value="html|testimonials" />
							<input type="hidden" name="pid" id="irev_pid" value="<?php print $sRow['id']; ?>" />
							<input type="hidden" name="date" id="irev_date" value="<?php print time(); ?>" />
							<input type="hidden" name="form_type" id="irev_form_type" value="Customer Review" />
							<textarea placeholder="Leave us a review!" onkeyup="togInlineReview('show');" id="irev_message" name="message"></textarea>
							<div id="shopPopReviewToggle">
								<div class="shopPopReviewInputTitle">Name:</div><input type="text" placeholder="Your name" id="irev_name" name="name" />
								<div class="shopPopReviewInputTitle">Email:</div><input type="email" placeholder="Your email" id="irev_eAdd" name="eAdd" />
								<?php if($_SESSION['masterPrefs']['reviewImgUpload']=='yes'&& !accessData('isIE<10')){ ?><div class="shopPopReviewInputTitle">Photo: (optional)</div><input type="file" name="myimg_1" id="irev_myimg_1" /><?php } ?>
							</div>
						</form>
					</div>
					<div>
						<a id="shopPopReviewSubmit" href="javascript:void(0);" class="cssBtn3" onclick="inlineRevSubmit();">Submit&nbsp;Review</a>
					</div>
				</div>
				<script>
					var revDir=""; 
					var subProcessing=0;
					var txtHeight=0;
					var subHTML="";
					
					function togInlineReview(dir){
						if(dir=='revDir'){return;}
						revDir=dir;
						if(revDir=='show'){txtHeight=$("#irev_message").outerHeight();subHTML=$("#shopPopReviewSubmit").html();}
						$("#shopPopReviewToggle").animate({opacity:revDir,height:revDir},250);$("#irev_message").css("height",revDir=='show'?100:txtHeight);
					}

					function inlineRevSubmit(){ //https://stackoverflow.com/questions/5392344/sending-multipart-formdata-with-jquery-ajax
						if(subProcessing){return;}
						if(!$("#irev_message").val()){alert("Please enter your review");$("#irev_message").focus();return;}
						if(!$("#irev_name").val()){alert("Please enter your name");$("#irev_name").focus();return;}
						if(!$("#irev_eAdd").val()){alert("Please enter your email address");$("#irev_eAdd").focus();return;}
						if($("#irev_eAdd").val().indexOf('@')==-1||$("#irev_eAdd").val().indexOf('.')==-1){alert("Please enter a valid email address");$("#irev_eAdd").focus();return;}

						subProcessing=1;
						$("#shopPopReviewSubmitResult").html('').animate({opacity:"hide",height:"hide"},100);
						let myForm = document.getElementById('inline_rev_form');
						let data = new FormData(myForm);
						data.append('pSend','ajx');
						$("#shopPopReviewSubmit").html('Submitting...');
						$.ajax({
							url: '/content/forms/customer-review',
							data: data,
							cache: false,
							contentType: false,
							processData: false,
							method: 'POST',
							type: 'POST', // For jQuery < 1.9
							success: function(data){
								$("#shopPopReviewSubmitResult").html(data).animate({opacity:"show",height:"show"},200);
								msgTop=($("#shopPopReviewSubmitResult").offset().top)-($("#header").length>0?$("#header").height()+30:120);
								curScrollTop=$(window).scrollTop();
								if(msgTop<curScrollTop){
									$.scrollTo(msgTop,200,{easing:'easeInOutQuad','axis':'y',onAfter:function(){}});
								}
								//alert(data);
								if(data.indexOf('pFormFail')==-1){
									$("#inline_rev_form")[0].reset();
									//togInlineReview('hide');
									$("#shopPopReviewSubmitInline").animate({opacity:"hide",height:"hide"},200);
								}
								$("#shopPopReviewSubmit").html(subHTML);
								subProcessing=0;
							}
						});
					}
				</script>
				<?php $iProdReviews.=ob_get_clean(); }
				else{ //non-inline review inputs
					$iProdReviews.='<a id="shopPopReviewSubmit" href="javascript:void(0);" class="cssBtn3" onclick="openOverlay(\'iframe\',\'Product Review\',\'/estore-item-review?p='.$sRow['id'].'\',490,490);">Submit A Review</a>';
				}
				//show any existing reviews
				if($revCt){
					$rwCt=0;
					$dWidth=$_SESSION['mediaDef']['shopPopReview']['maxW']?$_SESSION['mediaDef']['shopPopReview']['maxW']:320;
					$dHeight=$_SESSION['mediaDef']['shopPopReview']['maxH']?$_SESSION['mediaDef']['shopPopReview']['maxH']:240;
					while($tRow=processDB('assoc',$tRes)){$rwCt++;
						if($rwCt>$dispLimit){
							$iProdReviews.='<div id="shopPopReviewShowMore"><a href="javascript:void(0);" onclick="showPopDiv('."'fl',".$sRow['id'].",'prod_reviews','','',1,50)".';" class="cssBtn3">See More Reviews</a></div>';
						}else{
							$tImg=$tRow['myimg_1']&&$_SESSION['masterPrefs']['reviewImgUpload']=='yes'?imageOutput(array('src'=>$tRow['myimg_1'],'output'=>'returnRelURL','outputFolder'=>'pg_thumb','maxW'=>$dWidth,'maxH'=>$dHeight,'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1)):'';
							$iProdReviews.='<div class="shopPopReview">'.(!$tImg?'':'<div class="flex-container"><div><img src="'.$tImg.'" alt="'.basename($tImg).'" /></div><div>').
							($tRow['title']?'<p class="shopPopReviewTitle">'.$tRow['title'].($tRow['credit']?'<br /><span>'.$tRow['credit'].'</span>':'').'</p>':'').
							($tRow['prodContent']?$tRow['prodContent']:$tRow['actionContent']).(!$tRow['title']&&$tRow['credit']?'<p class="shopPopReviewCredit">'.$tRow['credit'].'</p>':'').
							($tRow['date']&&$_SESSION['masterPrefs']['showReviewDate']=='yes'?'<div class="shopPopReviewDate">'.date("F j, Y",$tRow['date']).'</div>':'').(!$tImg?'':'</div></div>').'</div>';
						}
					}
				}else{
					$iProdReviews.='<p class="shopPopNoReviews">Be the first to review this product!</p>';
				}
				$iProdReviews.='</div>';
			}
			
			if(function_exists('customStoreItemTabs')){customStoreItemTabs($sRow,'detail');} //8-20-24 ORTON - process and additional custom product tab data - put in site-functions.php

			//setup data tabs for description, product label and product reviews - this may or may not be used, and its contents may be used separately in some situations
			$iTabs="";
         if($iProdFeatures||$iProdSpecs||$iProdLabel||$iProdReviews||!empty($iTabsNavExtra)){
            $iTabs='<div id="shopPopTabs"><div id="shopPopTabsInner">'.
               #(/*$iOrigin||$iDesc?*/'<a id="descriptionTab" href="javascript:void(0);" onclick="switchShopPopTab('.($popDiv?1:0).',\'description\');" class="liveTab">Description</a>'/*:''*/).
               ($iProdFeatures?'<a id="featuresTab" href="javascript:void(0);" onclick="switchShopPopTab('.($popDiv?1:0).',\'features\');" class="liveTab">'.$_SESSION['masterPrefs']['productFeatures'].'</a>':'').
               ($iProdSpecs?'<a id="specsTab" href="javascript:void(0);" onclick="switchShopPopTab('.($popDiv?1:0).',\'specs\');"'.($iProdFeatures?'':' class="liveTab"').'>'.$_SESSION['masterPrefs']['productSpecs'].'</a>':'').
               ($iProdLabel?'<a id="labelTab" href="javascript:void(0);" onclick="switchShopPopTab('.($popDiv?1:0).',\'label\');"'.($iProdFeatures||$iProdSpecs?'':' class="liveTab"').'>'.$_SESSION['masterPrefs']['productLabel'].'</a>':'').
               ($iProdReviews?'<a id="reviewsTab" href="javascript:void(0);" onclick="switchShopPopTab('.($popDiv?1:0).',\'reviews\');"'.($iProdFeatures||$iProdSpecs||$iProdLabel?'':' class="liveTab"').'>'.$_SESSION['masterPrefs']['productReviews'].'</a>':'').
               (!empty($iTabsNavExtra)?$iTabsNavExtra:''). //4-16-24 CavCom - populated by estore-detail-custom script
               '<span>&nbsp;</span>
            </div></div>
            <div id="shopPopTabsContentOuter">
               <div id="shopPopTabsContent">'.
                  #(/*$iOrigin||$iDesc?*/'<div id="descriptionTabContent">'.$iOrigin.$iDesc.'</div>'/*:''*/).
                  ($iProdFeatures?'<div id="featuresTabContent">'.$iProdFeatures.'</div>':'').
                  ($iProdSpecs?'<div id="specsTabContent"'.($iProdFeatures?' style="display:none;"':'').'>'.$iProdSpecs.'</div>':'').
                  ($iProdLabel?'<div id="labelTabContent"'.($iProdFeatures||$iProdSpecs?' style="display:none;"':'').'>'.$iProdLabel.'</div>':'').
                  ($iProdReviews?'<div id="reviewsTabContent"'.($iProdFeatures||$iProdSpecs||$iProdLabel?' style="display:none;"':'').'>'.$iProdReviews.'</div>':'').
                  (!empty($iTabsContentExtra)?$iTabsContentExtra:''). //4-16-24 CavCom - populated by estore-detail-custom script
               '</div>
            </div>';
         }
			
			//setup global alert message if available
			$iGlobalAlert=trim($_SESSION['masterPrefs']['itemAlertMsg'])?'<div class="shopItemTextAlert">'.nl2br($_SESSION['masterPrefs']['itemAlertMsg']).'</div>':'';

			//setup any extra text area content
			$iTextExtras="";
			switch($iLayout){
				case 'cavcom':
				case 'cavcom_preview':
				case 'zubaz':
				case 'zubaz_preview':
				case 'mas_preview':
					if($sRow['earMoldReq']){$iTextExtras.='<div class="shopItemTextAlert">'.$_SESSION['masterPrefs']['earMoldReqTxt'].'</div>';}
					if($sRow['adapterReq']){$iTextExtras.='<div class="shopItemTextAlert">'.$_SESSION['masterPrefs']['adapterReqTxt'].'</div>';}
					#$iTextExtras.='<div style="margin-top:20px;">Questions? Call us: <span class="text-blue">(866) 547-4988</span></div>';
					$iTextExtras.=$contentBlocks['store-contact']['text'];
					if($iLayout=='cavcom_preview'||$iLayout=='zubaz_preview'||$iLayout=='mas_preview'){#error_log('sCat='.$sCat);
						$iTextExtras.='<a href="'.$curItemURL.'" class="shopPopShowDetailsLink">View full product details &#x00bb;</a>'; //curItemURL is setup at top of script
						if(strpos($iLayout,'zubaz')===false){$iTextExtras.=$iGlobalAlert;}
					}
				break;
				case 'greensworld':
					$iTextExtras.=$iProdFeatures;
				break;
				default:
					$iTextExtras.=$iGlobalAlert;
				break;
			}
			if($iTextExtras){$iTextExtras='<div id="shopPopExtras">'.$iTextExtras.'</div>';}
			
			$iRelatedItems=""; ob_start(); $saveRow=$sRow; $saveSingleItmOpt=$singleItmOpt; $saveGallery=$gallery; $saveSaleItem=$saleItem; //setup related items - FIRST save the current live product data for further use below #$singleItmOptID
			if($_SESSION['masterPrefs']['relatedItems'] && $_SESSION['masterPrefs']['maxRelatedItems']>0){ #show related items if required and available 
				$assocItems=array(); $assocItemIDs=array(); 
				//added for NoseJammer v3 - if relatedItemsTitle refers to a category column, and that column is available, then use its contents as the related items title
				$catRelTitle="";
				if($_SESSION['masterPrefs']['relatedItemsTitle'] && strpos($_SESSION['masterPrefs']['relatedItemsTitle'],'catcol:')!==false && count($ctRow)>0){$catRelTitle=$ctRow[str_replace('catcol:','',$_SESSION['masterPrefs']['relatedItemsTitle'])];}
				$assocTitle=($scType=='Collection'?($_SESSION['masterPrefs']['relatedCollectionItemsTitle']?$_SESSION['masterPrefs']['relatedCollectionItemsTitle']:"Coordinating Pieces"):($catRelTitle?$catRelTitle:
				($_SESSION['masterPrefs']['relatedItemsTitle']?$_SESSION['masterPrefs']['relatedItemsTitle']:"You Might Also Be Interested In"))).($popDiv?' ...':'');
				$baseCkStr="SELECT * FROM `_estore_items` WHERE `approved`='1' AND `myimg_main`!='' AND `storeShow`='1'".
            ($c!='sale' && $_SESSION['masterPrefs']['showSaleCatOnly'] && array_key_exists('sale',$_SESSION['masterPrefs']['presetCats'])?" AND `saleCatOnly`!='1'":"")." AND `id`!='".$sRow['id']."' AND #CKSTR#".
				($_SESSION['masterPrefs']['trackInventory']?" AND (`inventory`>'".intval($_SESSION['masterPrefs']['inventoryHideGlobal'])."' OR (`itemType`!='physical' AND `itemType`!='donation' AND (`itemType`!='multi_type' OR `noPhysical`='1')))":"").
				#($_SESSION['masterPrefs']['showBackordered']?" AND `backordered`!='1'":"").
				($_SESSION['masterPrefs']['usrAcctReqForViewing']&&!$_SESSION['usract']['id']?" AND `userAcctReq`!='1'":"").
				($_SESSION['masterPrefs']['memAcctReqForViewing']&&!$_SESSION['usract']['memStoreAccess']?" AND `memAcctReq`!='1'":"").
				(!$_SESSION['masterPrefs']['relatedSaleItems']?" AND `onSale`!='1'":"");
				//add include or exclude item numbers  to the baseCkStr - these may be just item number PREFIXES
				if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['relatedItemsIncludeExclude']){
					if($sRow['related_exclude']){
						$includeNums=explode(",",$sRow['related_exclude']);
						foreach($includeNums as $includeNum){
							$baseCkStr.=" AND `itemNum` NOT LIKE '".escapeString($includeNum)."%'".($sRow['invType']=='multiple'?" AND `invArray` NOT LIKE '%:\"".escapeString($includeNum)."%'":"");
						}
					}
				}
				//if this item contains a value for a subcat group that can ONLY show records which have exactly the same or no value for that subcat, add that restriction to the baseCkStr here
				if($_SESSION['masterPrefs']['shopSubCats']==1 && $_SESSION['masterPrefs']['relatedItemsIncludeSubCats'] && $_SESSION['masterPrefs']['shopSubCatGroups']){
					$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items_subcat' AND `toggle`='1' ORDER BY `dispOrder`+0 ASC");
					while($scRow=processDB('assoc',$scRes)){
						if($sRow['subcat_'.$scRow['id']]){
							$baseCkStr.=" AND (`subcat_".$scRow['id']."`='".escapeString($sRow['subcat_'.$scRow['id']])."' OR `subcat_".$scRow['id']."`='')";
						}
					}
				}
				
				//first check for items that MUST be included in the related items - these should ALWAYS be the FIRST items related, before further options below
				if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['relatedItemsIncludeExclude'] && $sRow['related_include']){
					$ckStr=""; $includeNums=explode(",",$sRow['related_include']);
					foreach($includeNums as $includeNum){
						$ckStr.=($ckStr?" OR ":"")."`itemNum` LIKE '".escapeString(trim($includeNum))."%'".($_SESSION['masterPrefs']['itemMultiOptions']?" OR `invArray` LIKE '%:\"".escapeString(trim($includeNum))."%'":"");
					}
				}
					
				//now search for related items if a check string was created
				if($ckStr){
					$ckStr=str_replace("#CKSTR#",'('.$ckStr.')',$baseCkStr)." ORDER BY FIELD(itemNum,'".implode("','",$includeNums)."')".($scType=='Collection'?"":" LIMIT ".$_SESSION['masterPrefs']['maxRelatedItems']); //DONT limit the number of related items in collections
					#error_log($ckStr);
					@$ascRes=processDB('query',$ckStr); while(@$ascRow=processDB('assoc',$ascRes)){$assocItems[]=$ascRow;$assocItemIDs[]=$ascRow['id'];}
				}
				
				//if need more matches, check for collection or tag base relationships
				if(count($assocItems)<$_SESSION['masterPrefs']['maxRelatedItems']){
					$ckStr=""; $ord="";
					if(@$scType=='Collection' && @$scRow['galleryData'] && !$sRow['tags']){ 
						//if this is a collection item, show other collection items if available - NOTE that scType and scRow are set in the estore-content script, so currently NOT available for overlays
						$colGal=unserialize($scRow['galleryData'],['allowed_classes'=>false]); $tmpStr="";
						foreach($colGal as $gItem){if($gItem['recID']){$tmpStr.=($tmpStr?',':'').$gItem['recID'];}}
						$ord=" ORDER BY FIELD(`id`,".$tmpStr.")"; $ckStr.="`id` IN (".$tmpStr.")";
					}
					if($sRow['tags']){ //if tags are present, match on tags - this will fine tune the related items display for collection pieces
						 $tags=explode(",",$sRow['tags']); $tmpStr=""; $useItemDefURL=1;
						//check for tags alone, first, last, or in between other tags - OR, if indicated in store setup, check against other product names
						foreach($tags as $tag){ $tag=trim($tag); $tmpStr.=($tmpStr?" OR ":"");
							if($_SESSION['masterPrefs']['relatedItemsTagType']=='prodname'){
								#$tmpStr.="BINARY `title`='".$tag."'"; //case sensitive
								$tmpStr.="`title`='".escapeString($tag)."'"; //not case sensitive
							}else{//match by keyword is the assumed default
								$tmpStr.="`tags`='".escapeString($tag)."' OR `tags` LIKE '".escapeString($tag).",%' OR `tags` LIKE '%,".escapeString($tag)."' OR `tags` LIKE '%,".escapeString($tag).",%'";
							}
						}
						$ckStr.=($ckStr?" AND ":"")."(".$tmpStr.")";
					}
					//now search for related items if a check string was created
					if($ckStr){
						$ckStr=str_replace("#CKSTR#",$ckStr,$baseCkStr).($ord?$ord:" ORDER BY RAND()").($scType=='Collection'?"":" LIMIT ".$_SESSION['masterPrefs']['maxRelatedItems']); //DONT limit the number of related items in collections
                  #error_log($ckStr);
						@$ascRes=processDB('query',$ckStr); while(@$ascRow=processDB('assoc',$ascRes)){$assocItems[]=$ascRow;$assocItemIDs[]=$ascRow['id'];}
					}	
				}
					
				//if need more matches, check for items in the same shop category
				if(($_SESSION['masterPrefs']['relatedItemsIncludeCats'] || $_SESSION['masterPrefs']['relatedItemsIncludeSubCats']) && count($assocItems)<$_SESSION['masterPrefs']['maxRelatedItems'] && 
				($_SESSION['masterPrefs']['shopCategorized']==1 || $sRow['category'])){
					$ckStr=""; $ord=""; $catCkStr=""; $subCkStr=array(); //add a category match to the query string
					
					if($_SESSION['masterPrefs']['relatedItemsIncludeCats']){ //only give the catCkStr value if including top level cat in search
						if(!$_SESSION['masterPrefs']['shopMultiCats']){$catCkStr="`category`='".escapeString($sRow['category'])."'";}
						else{
							$myCats=explode('~',$sRow['category']);
							foreach($myCats as $mc){
								$catCkStr.=($catCkStr?" OR ":"")."`category` LIKE '%".escapeString($mc)."' OR `category` LIKE '%".escapeString($mc)."~%'";
							}
							if($catCkStr){$catCkStr='('.$catCkStr.')';}
						}
					} 
					
					//if subcats are in use, attempt to also match on subcategory
					if($_SESSION['masterPrefs']['shopSubCats']==1 && $_SESSION['masterPrefs']['relatedItemsIncludeSubCats']){
						if($_SESSION['masterPrefs']['shopSubCatGroups']){//setup multiple subcategory groups search (single or multi value per group)
							$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items_subcat' ORDER BY `dispOrder`+0 ASC");
							while($scRow=processDB('assoc',$scRes)){
								if($sRow['subcat_'.$scRow['id']]){
									$subCkStr[]="(`subcat_".$scRow['id']."`='".escapeString($sRow['subcat_'.$scRow['id']])."'".
									($_SESSION['masterPrefs']['shopMultiSubCats']?" OR `subcat_".$scRow['id']."` LIKE '".escapeString($sRow['subcat_'.$scRow['id']]).",%' OR `subcat_".$scRow['id'].
									"` LIKE '%,".escapeString($sRow['subcat_'.$scRow['id']])."' OR `subcat_".$scRow['id']."` LIKE '%,".escapeString($sRow['subcat_'.$scRow['id']]).",%'":"").")";
								}
							}
						}elseif($sRow['subcategory']){//setup non grouped subcategory search (single or multi value)
							$subCkStr[]="(`subcategory`='".escapeString($sRow['subcategory'])."'".
							($_SESSION['masterPrefs']['shopMultiSubCats']?" OR `subcategory` LIKE '".escapeString($sRow['subcategory']).
							",%' OR `subcategory` LIKE '%,".escapeString($sRow['subcategory'])."' OR `subcategory` LIKE '%,".escapeString($sRow['subcategory']).",%'":"").")";
						}
					}
					//first run an additional cat and subcat query if subcats are available to match
					if(count($subCkStr)>0){
						#### SEARCH FIRST ON ALL SUBCAT GROUPS MATCHING, THEN BACK OFF ONE BY ONE UP TO THE FIRST SUBCAT ####
						for($i=count($subCkStr);$i>0;$i--){
							if(count($assocItems)<$_SESSION['masterPrefs']['maxRelatedItems']){
								$subCkCompStr=implode(' AND ',array_slice($subCkStr, 0, $i));
								$ckStr=str_replace("#CKSTR#",(!$_SESSION['masterPrefs']['relatedItemsIncludeSubCatsAlone']&&$catCkStr?$catCkStr.' AND ':'').$subCkCompStr,$baseCkStr).(count($assocItemIDs)>0?" AND `id` NOT IN (".implode(',',$assocItemIDs).")":"").
								($ord?$ord:" ORDER BY RAND()")." LIMIT ".($_SESSION['masterPrefs']['maxRelatedItems']-count($assocItems)); #error_log($ckStr);
								@$ascRes=processDB('query',$ckStr); while(@$ascRow=processDB('assoc',$ascRes)){$assocItems[]=$ascRow;$assocItemIDs[]=$ascRow['id'];}
							}
						}
					}
					//if still not a full list of assocItems, try a last query with ONLY the category and NO subcats
					if(count($assocItems)<$_SESSION['masterPrefs']['maxRelatedItems'] && $_SESSION['masterPrefs']['relatedItemsIncludeCats']){
						$ckStr=str_replace("#CKSTR#",$catCkStr,$baseCkStr).(count($assocItemIDs)>0?" AND `id` NOT IN (".implode(',',$assocItemIDs).")":"").
						($ord?$ord:" ORDER BY RAND()")." LIMIT ".($_SESSION['masterPrefs']['maxRelatedItems']-count($assocItems)); #error_log($ckStr);
						@$ascRes=processDB('query',$ckStr); while(@$ascRow=processDB('assoc',$ascRes)){$assocItems[]=$ascRow;$assocItemIDs[]=$ascRow['id'];}
					}
				}	
				#error_log('assoc: '.count($assocItems));
				//if any associated items were found, continue 
				if(count($assocItems)>0){ ?>
                	<div id="shopPopRelatedElementsDivider"></div><!--put here for cavcom - an absolutely positioned divider stretching 100% of window width-->
					      <div id="shopPopRelatedElementsOuter">
                        <div id="shopPopRelatedElements">
                            <div id="shopPopRelatedTitle"><?php print $assocTitle; ?></div>
                            <div id="shopPopRelatedItems">
                                <?php
                                //reset thumbnail setup variables
                                $pInc=1; $pBreak=$_SESSION['masterPrefs']['itemsPerRow']; $thumbRows=0; $thumbsTotal=0; $mainFeatureUsed=0; $relatedItemsSetup=1; //$relatedItemsSetup may be used in estore-content-thumbs for any related items specific setup
								         $skipSubCatURL=1; $useItemDefURL=$scType=='Collection'?0:1; //dont include category or subcat on related items, except for collections
                                //setup each item thumbnail
                                foreach($assocItems as $sRow){$singleItmOpt=0; require('estore-content-thumbs.php');}
                                ?>
                                <div class="clearBoth" style="clear:both;"></div><!--for backward compatability-->
                            </div>
                       </div>
					</div><?php 
				}
			} $iRelatedItems=ob_get_clean(); $sRow=$saveRow; $singleItmOpt=$saveSingleItmOpt; $gallery=$saveGallery; $saleItem=$saveSaleItem; //save whatever data was created AND reset the $sRow array to the current main product data
			
			##############################
			### SETUP HTML FOR DISPLAY ###
			##############################
			
			//include item submission forms - needed here since this detail may be called as an overlay on any page, or included into the estore script as either an overlay or a detail page 
			#require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content-forms.php"); IN FOOTER-STANDARD.PHP NOW
			?>
            <!--setup product specific enclosing container-->
            <div id="shopPopDetails<?php print $sRow['id']; ?>">
                <!--setup hidden data containers for this item - NOTE that most of these are used for offsite checkout form submission - for onsite checkout, non-user editable item values will be retrieved in the cart script -->
                <input type="hidden" name="item_id" id="item_id" value="<?php print $sRow['id']; ?>" />
                <input type="hidden" name="item_num" id="item_num" value="<?php print $sRow['itemNum']?str_replace('"',"'",$sRow['itemNum']):$sRow['id']; ?>" />
                <input type="hidden" name="item_price" id="item_price" value="<?php print accessData('estoreSelectOnly')?0:($saleItem?$sRow['salePrice']:$sRow['price']); ?>" />
                <input type="hidden" name="item_title" id="item_title" value="<?php print str_replace('"',"'",str_replace("\n"," ",str_replace("\r\n"," ",$sRow['title']))); ?>" />
                <input type="hidden" name="item_catTitle" id="item_catTitle" value="<?php print $sCatTitle?str_replace('"',"'",str_replace("\n"," ",str_replace("\r\n"," ",$sCatTitle))):""; ?>" />
                <input type="hidden" name="item_catID" id="item_catID" value="<?php print $sCatID??''; ?>" />
                <input type="hidden" name="item_weight" id="item_weight" value="<?php print $sRow['weight']; ?>" />
                <input type="hidden" name="item_freeShip" id="item_freeShip" value="<?php print ($_SESSION['sitePanels']['_estore_items']['storeOps']['freeShip'] && $sRow['freeShip'])?1:0; ?>" />
                <input type="hidden" name="item_pickupOnly" id="item_pickupOnly" value="<?php print ($_SESSION['sitePanels']['_estore_items']['storeOps']['pickupOnly'] && $sRow['pickupOnly'])?1:0; ?>" />
                <input type="hidden" name="item_addlOptsTitle" id="item_addlOptsTitle" value="<?php print str_replace('"',"'",$sRow['addlOptsTitle']); ?>" />
                <input type="hidden" name="item_multiOpt" id="item_multiOpt" value="<?php print $sRow['invType']=='multiple'?1:0; ?>" />
                <?php #set an item number javascript variable for possible tracking code usage - setup for zubaz.com ?>
                <script type="text/javascript">
						var detailItemNum="<?php print $sRow['itemNum']?str_replace('"',"'",$sRow['itemNum']):$sRow['id']; ?>";
                 	var detailItemAjax=<?php print strpos($_SERVER['PHP_SELF'],'estore-detail')!==false?1:0; ?>;
                </script>
                <?php if($popDiv){ ?><div id="stPopScrollDiv"><?php }else{ ?><div id="shopPopContainer"><?php } #include scrollpane for overlay mode - will be closed below ?>
                
                <div id="shopPopTopElements"><?php //setup layout specific top elements
                    switch($iLayout){
                        case '3col':
                            print $iBreadcrumbs.$iProdNav;
                        break;
                        case 'tabs':
                            print str_replace('</div>',$iSocialMedia.'</div>',$iBreadcrumbs); //insert the social media links into the breadcrumbs div
                        break;
                        case 'drcoco':
                            print $iProdNav.$iTitleMobile.$iShipAlertMobile;
                        break;
								case 'racegas':
								case 'hodag':
								case 'dbh':
                        case 'lionstap':
									print $iTitleMobile.$iShipAlertMobile;
							  break;
								case 'greensworld':
								case 'nosejammer':
                        case 'cavcom':
                        case 'zubaz':
								case 'mas':
                            print (!$popDiv?$iProdNav:'').$iTitleMobile.$iShipAlertMobile;
                        break;
                        case 'cavcom_preview': 
                        case 'zubaz_preview': 
                        case 'mas_preview': 
                            print $iTitleMobile.$iShipAlertMobile;
                        break; 
                        case '2col':
                        default:
                            print $iBreadcrumbs;
                        break;
                    }
                ?>
                </div>
                
                <div id="shopPopImgTextElements"><!--cavcom added-->
                    <div id="shopPopImgElements">
						  <?php  
						  	switch($iLayout){
								case 'racegas':
								case 'hodag':
								case 'dbh': print $iProdNav; break;
							} 
							#USE THE gallery.php CODE TO CREATE PRODUCT IMAGE GALLERY DISPLAY IF REQUESTED
							if($_SESSION['masterPrefs']['showItemAsGallery']){
									@processDB('seek',$sRes,0); $gRow=$sRow; $gTable="_estore_items"; $gSkipDesc=1; $gInclude=1; $gInitLoad=1;
									require($_SERVER['DOCUMENT_ROOT']."/content/pages/gallery.php");
							}else{ 
								if(!$firstImg){$firstImg='/_uploads/_defaults/_source/product.png';}
                            //setup the first image display HTML
                            $oneImgOnly=$_SESSION['masterPrefs']['singleImageOnly']||count($gallery)==1?1:0;
                            $imgCenter=$_SESSION['mediaDef']['shopPop']['imgCenter'];
                            $imgMaxW=$_SESSION['mediaDef']['shopPop']['maxW'];
                            $imgMaxH=$_SESSION['mediaDef']['shopPop']['maxH'];
                            $imgEncloseW=$_SESSION['mediaDef']['shopPop']['imgDivW'];
                            $imgEncloseH=$_SESSION['mediaDef']['shopPop']['imgDivH'];
                            $imgEnclosePad=round(($_SESSION['mediaDef']['shopPop']['imgDivW']-$_SESSION['mediaDef']['shopPop']['maxW'])/2);
                            #error_log('firstImg='.$firstImg);
                            ob_start(); $src=$firstImg; $txt=$firstTitle; $alt=$firstAlt; $itmID=$item['id']; $pop=$popDiv?1:0; $inc=0; require("estore-detail.php"); $firstImgHTML=ob_get_clean();
                            //NOTE that we ALWAYS use the max width of the pop img when setting up the enclosing divs, ONLY the HEIGHT may be variable if we have only one image AND we are NOT forcing the images to center in the max height area
                            //NOTE that the $screenData array used below is generated with the setup of the first large image above
                            ?>
                            <div id="shopPopImgEnclose" style="position:relative;width:100%;padding:<?php print $imgEnclosePad; ?>px;<?php if($_SESSION['mediaDef']['shopPop']['imgBorder']){print 'border:1px solid #'.$_SESSION['mediaDef']['shopPop']['imgBorder'].';';} ?>">
                                <div id="shopPopImgLoading"></div>
                                <div id="shopPopImgDiv"<?php if(!$popDiv && $imgCt>1 && $_SESSION['masterPrefs']['showItemOverlayGallery']){ ?> class="tipSetup" alt="Click to view image gallery"<?php } #gallery tooltip is for non-overlay item detail pages only ?>>
                                    <script type="text/javascript">var shopPopShowGalleryOverlay=<?php print $_SESSION['masterPrefs']['showItemOverlayGallery']&&count($gallery)>1?1:0; ?>;</script><?php #hide gallery overlay if requested (wont matter on popDiv pages)
                                    print $firstImgHTML;
                                     ?>
                                </div>
                                <?php 
											//add special item badges & labels, in order of least to greatest importance (greater will override lesser) - UPDATED for DBH 8/26/21
											$badge=""; #$label="";
											if($sRow['webOnly']){
													$badge='WebOnly'; 
											} if($sRow['newUntil']>time()){
													$badge='New'; #$label="New!";
											} if($saleItem){
													$badge='Sale'; #$label="Sale!";
											} if($_SESSION['masterPrefs']['trackInventory']&&($sRow['inventoryAlert']>0 && $sRow['inventory']<=$sRow['inventoryAlert'])){
													$badge='Qty'; #$label=$sRow['inventory']." Left!";
											} if($sRow['itemType']=='download'||($sRow['itemType']=='multi_type'&&($sRow['multiFiles']||$sRow["libfile_file"]))){
												$badge='Download'; 
											} if($_SESSION['masterPrefs']['trackInventory']&&$sRow['inventory']<=$outOfStockLevel){
													$badge='SoldOut'; #$label="Sold Out";
											} 
											//apply the badge if one was added
											if($badge){print '<div id="shopThumbImgBadge'.$sRow['id'].'" class="shopThumbImgDivBadge shopThumbImgBadge'.$badge.'"></div>';} 
										 	//show initial magnifying glass overlay symbol to alert user that image rollover will show zoomed in image ?>
                                	 <div id="shopPopImgMagnify" class="shopPopImgMagnify" style="width:100%;height:<?php print $oneImgOnly&&!$imgCenter?$screenData[2].'px':'100%'/*$imgEncloseH*/; ?>;"></div>
										  <?php if(count($gallery)>1){ //9-1-21 HODAG - direct left/right buttons to switch the store item image on mobile ?>
										    <div id="shopPopImgNavBack" class="shopPopImgNavBtns" onclick="updateShopPopImg(<?php print $popDiv?1:0; ?>,'back');"><div><span></span></div></div>
										    <div id="shopPopImgNavNext" class="shopPopImgNavBtns" onclick="updateShopPopImg(<?php print $popDiv?1:0; ?>,'next');"><div><span></span></div></div>
										  <?php } ?>
                            </div>
                            <?php if(count($gallery)>1){ #if more than one image is available, prepare additional images and gallery overlay ?>
                                <div id="shopPopThumbsDiv"><?php $tInc=0; $galOverlay=""; $curThumbRowWidth=0; $maxThumbRowWidth=$imgEncloseW;
                                    foreach($gallery as $item){
                                        if(@$item['image'] && file_exists($_SERVER['DOCUMENT_ROOT'].$item['image'])){ 
														$vidLink=strpos($item['alt'],'http')===0?1:0; //2-3-22 DBH - if a URL is supplied as the Alt text, assume this is a video clip link
														//setup thumbnail image
														$tData=imageOutput(array('outputFolder'=>'popThumb','src'=>$item['image'],'output'=>'array','cropToW'=>1,'cropToH'=>1,
														'maxW'=>$_SESSION['mediaDef']['shopPopThumb']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopPopThumb']['maxH'],'quality'=>$_SESSION['mediaDef']['shopPopThumb']['quality']));
														if($vidLink){ #generate a play button version of the thumbnail image - alt play button overlay option: /_images/shared/_playback/round2/play-shad.png
															$tData[3]=generateAssetImg($item['image'],'','','media',$_SESSION['mediaDef']['shopPopThumb']['maxW'],$_SESSION['mediaDef']['shopPopThumb']['maxH'],1,1,1,0,'vidThumb');
														}
														print '<img src="/_images/shared/spacer.gif" width="'.$tData[1].'" height="'.$tData[2].'" alt="item thumbnail" id="shopPopThumbImg'.$tInc.'" data-thumbinc="'.$tInc.'"
														class="shopPopThumbImg'.($curThumbRowWidth==0?'First':'').($tInc==0?' shopPopThumbImgActive':'').' handCursor'.($item['relopt']?' relopt_'.str_replace(' ','_',str_replace('"','',trim($item['relopt']))):'').'" />
														<script type="text/javascript">
															$(document).ready(function(){
                                                $("#shopPopThumbImg'.$tInc.'").on("mouseenter",function(){$(this).stop().animate({opacity:.7},250);});
                                                $("#shopPopThumbImg'.$tInc.'").on("mouseleave",function(){$(this).stop().animate({opacity:1},250);});
                                                $("#shopPopThumbImg'.$tInc.'").on("mouseup",function(){updateShopPopImg('.($popDiv?1:0).','.$tInc.');});
                                                //$("#shopPopThumbImg'.$tInc.'").load(function(){$(this).css({"visibility":"visible","display":"none"}).fadeIn(200);}).attr("src","'.$tData[3].'");
                                                $("#shopPopThumbImg'.$tInc.'").one("load",function(){$(this).css({"visibility":"visible","display":"none"}).fadeIn(200);})  
                                                .attr("src","'.$tData[3].'") //Set the source so it begins fetching
                                                .each(function(){if(this.complete){$(this).triggerHandler("load");}}); //Cache fix for browsers that dont trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
															});
														</script>';
														//increment the current thumbnail row width - reset if over the max width
														$curThumbRowWidth+=$_SESSION['mediaDef']['shopPopThumb']['maxW']; if(($curThumbRowWidth+$_SESSION['mediaDef']['shopPopThumb']['maxW'])>$maxThumbRowWidth){$curThumbRowWidth=0;}
														//setup image title for gallery overlay
														$itemTitle=$item['title']?alphaNumOnly($item['title'],0,0,0):"";
														$itemAlt=$item['alt']?($vidLink?$item['alt']:alphaNumOnly($item['alt'],0,0,1)):"";
														//setup hidden input for large image and title
														print '<input type="hidden" name="shopPopImgData'.$tInc.'" id="shopPopImgData'.$tInc.'" value="'.$item['image'].'|'.$itemTitle.'|'.$itemAlt.'" />'."\n";	
														//setup overlay gallery data	
														$galOverlay.='<a class="gal__gallery_shopPop" title="'.($itemTitle?'<span style=\'font-size:80%\'>'.$itemTitle.'</span>':'').'"
														href="'.imageOutput(array('src'=>$item['image'],'output'=>'returnURL','outputFolder'=>'popGallery',
														'maxW'=>$_SESSION['mediaDef']['galleries']['maxW'],'maxH'=>$_SESSION['mediaDef']['galleries']['maxH'],'quality'=>$_SESSION['mediaDef']['galleries']['quality'])).'">image</a>'."\n";
														$tInc++; //increment the counter - NOTE that it is zero based
                                        }
                                    }
                                    //output the gallery overlay HTML - NOT for overlay items
                                    if(!$popDiv){
                                        print '<div style="display:none;" id="gal__gallery_shopPopDiv">'.$galOverlay.'</div>';
                                        //setuponLoad JS for shop item gallery collection
                                        $onLoadJS.="\n".'lk__gallery_shopPop=$(".gal__gallery_shopPop"); if(lk__gallery_shopPop.length){Shadowbox.setup(lk__gallery_shopPop,{gallery:"gal__gallery_shopPop",slideshowDelay:'.
                                        (@$_SESSION['masterPrefs']['galleryPause']?$_SESSION['masterPrefs']['galleryPause']:4).',continuous:true}); gc__gallery_shopPop=$("#gal__gallery_shopPopDiv a");/*Shadowbox.open(gc__gallery_shopPop[0]);*/}'."\n";
                                    }
                                    ?>
                                    <div style="clear:both;"></div>
                                </div><?php
                            } //close gallery images available
                        } //close show item as gallery 
							if($iLayout=='zubaz'||$iLayout=='mas'){print $iSocialMedia;} //add zubaz social media on item detail pages 
							if($iLayout=='zubaz'||$iLayout=='zubaz_preview'){print $iGlobalAlert;} //add zubaz global alert
							?>
                    </div>
                    
                    <div id="shopPopTextElements">
                        <div id="shopPopTextLeft">
                            <?php //add left layout elements
									#error_log('iNoteInput: '.$iNoteInput.', iLayout: '.$iLayout);
                            switch($iLayout){
										case '3col':
                                 print $iTitle.(!accessData('estoreSelectOnly')||!accessData('estoreSelectHideCost')?$iShipAlert.$iPrice.$iInventory.$iOrigin:'').(!accessData('estoreSelectOnly')||!accessData('estoreSelectHideDesc')||$sRow['whiteLabelDesc']?$iDesc:'');
										break;
										case 'tabs':
											print $iProdNav.$iTitle.$iShipAlert.$iGroupOpen.$iPrice.$iOpts./*$iCartQty.*/$iQty.$iCartNav.$iCartAdd.$iWishlist.$iInventory.$iGroupClose.$iTextExtras.$iBulkOffer;
											#$iDiv - no standard dividers used here
											#$iSocialMedia - this was added to the shopPopTopElements above
											#$iRelatedItems - related items are added to the sidebar via the footer include
										break;
										case 'drcoco':
											print /*$iProdNav.*/$iTitle.$iShipAlert.$iGroupOpen.$iPrice.$iOpts./*$iCartQty.*/$iQty.$iCartNav.$iCartAdd.$iWishlist.$iInventory.$iGroupClose.$iTextExtras.$iBulkOffer;
											#$iDiv - no standard dividers used here
											print $iSocialMedia;
										break;
										case 'greensworld':
											print $iTitle.$iShipAlert.$iGroupOpen.$iDesc.$iReorderAlert.$iFreeShipAlert.$iPrice.$iOpts.$iQty.$iInventory.$iNoteInput.$iBackordered.$iCartNav.$iCartAdd.$iWishlist.$iGroupClose.$iBulkOffer.$iTextExtras.$iStoreFinder.$iDiv.$iSocialMedia;
										break;
										case 'nosejammer':
										case 'racegas':
											print $iTitle.$iShipAlert.$iGroupOpen.$iDesc.$iReorderAlert.$iFreeShipAlert.$iPrice.$iOpts.$iQty.$iInventory.$iNoteInput.$iBackordered.$iCartNav.$iCartAdd.$iWishlist.$iTextExtras.$iGroupClose.$iBulkOffer.$iStoreFinder.$iDiv.$iSocialMedia;
										break;
										case 'dbh':
										case 'hodag':
											print $iTitle.$iShipAlert.$iGroupOpen.$iDescTop.$iPrice.'<div id="shopPopOptsQty">'.$iOpts.$iQty.'</div>'.$iInventory.$iNoteInput.$iBackordered.$iCartNav.$iCartAdd.$iWishlist.$iReorderAlert.$iFreeShipAlert.$iDesc.$iTextExtras.$iGroupClose.$iBulkOffer.$iStoreFinder.$iDiv.$iSocialMedia;
										break;
										case 'cavcom':
                              case 'zubaz':
                        		case 'mas': 
                                 print /*$iProdNav.*/$iTitle.$iShipAlert.$iGroupOpen.$iPrice.$iOpts./*$iCartQty.*/$iQty.$iInventory.$iNoteInput.$iBackordered.$iCartNav.$iCartAdd.$iWishlist.$iGroupClose.
											$iDesc.$iTextExtras.$iBulkOffer/*.$iSocialMedia*/;
										break;
                              case 'zubaz_preview': 
										case 'cavcom_preview':
										case 'mas_preview': 
                        			print /*$iProdNav.*/$iCartAdd.$iTitle.$iShipAlert.$iGroupOpen.$iPrice.$iOpts.$iInventory./*$iCartQty.*/$iQty.$iNoteInput.$iBackordered.$iCartNav.$iWishlist.$iGroupClose.$iDesc.$iTextExtras.$iBulkOffer;
                                 #print /*$iProdNav.*/$iCartAdd.$iTitle.$iShipAlert.$iGroupOpen.$iPrice.$iOpts./*$iCartQty.*/$iQty.$iNoteInput.$iBackordered.$iCartNav.$iWishlist.$iInventory.$iGroupClose.$iDesc.$iTextExtras.$iBulkOffer;
                              break;
                              case 'lionstap': 
                                 print $iTitle.$iShipAlert.$iPrice.$iInventory.$iProdNav.$iGroupOpen.$iDiv.$iOrigin.$iDesc.$iOpts.$iQty.$iCartNav.$iCartAdd.$iDiv.$iWishlist.$iGroupClose.$iSocialMedia.$iTextExtras;
                              break;
										case '2col':
                              default:
                                 print $iTitle.$iShipAlert.$iPrice.$iInventory.$iProdNav.$iDiv.$iOrigin.$iDesc.$iOpts.$iQty.$iCartNav.$iCartAdd.$iDiv.$iWishlist.$iSocialMedia.$iTextExtras.$iRelatedItems;
                              break;
                            } ?>
                        </div><div id="shopPopTextRight">
                            <?php //add right layout elements
                            switch($iLayout){
                              case '3col':
                                 print (!accessData('estoreSelectOnly')?$iOpts.$iQty:'').$iCartNav.$iCartAdd.(!accessData('estoreSelectOnly')?$iDiv.$iWishlist.$iSocialMedia.$iTextExtras.$iDiv.$iRelatedItems:'');
                              break;
										case 'greensworld':
										case 'racegas':
										case 'hodag':
										case 'dbh':
										case 'nosejammer':
                              case 'drcoco':
                              case 'cavcom':
                           	case 'cavcom_preview':
                        		case 'zubaz': 
                        		case 'zubaz_preview': 
                        		case 'mas': 
                        		case 'mas_preview': 
                              case 'tabs':
                              case '2col':
                              default: break; //right column unsed 
                            } ?>
                        </div>
                    </div>
                    <div style="clear:both;"></div><!--should probably be class controlled-->
                </div><!--clas shopPopImgTextElements - cavcom added-->
                
                <div id="shopPopBottomElements">
                    <?php //add bottom layout elements
                        switch($iLayout){
                           case 'tabs':
                           case 'drcoco':
                           case 'cavcom':
                           	print $iTabs.(!$popDiv?$iRelatedItems:'');
                           break;
									case 'hodag':
									case 'dbh':
										print !$popDiv?$iProdReviews.$iRelatedItems:''; break;
									break;
									case 'greensworld':
									case 'racegas':
									case 'nosejammer':
									case 'zubaz':
									case 'mas': 
                           case 'lionstap': print !$popDiv?$iRelatedItems:''; break;
                           case 'cavcom_preview':
                        	case 'zubaz_preview': 
                        	case 'mas_preview': 
                           case '3col':
                           case '2col':
                           default: break; //no bottom elements
                        } ?>
              
                </div>
                
            <?php
            } //close item content ?>
            </div><!--close scrollpane div OR shopPopContainer div (opened above) -->
            <?php
            if($popDiv){ #show close buttom only for overlays and close the scrollpane ?>
                <!--<a class="shopPopClose" href="javascript:hidePopDiv('st');">X Close</a>-->
                <a class="shopPopClose" href="javascript:void(0);" onclick="hidePopDiv('st');"><img src="/_images/shared/pop-close-lg.png" width="33" height="33" align="absbottom" class="mouseTogOpacity" id="acPopCloseImg" /></a>
                <?php 
            } ?>
            <div style="clear:both;"></div>
        </div><!--close shopPopDetails product specific div container--> 
		<?php /*if(@$contentBlocks['store-item-detail']['text']){print @eval(" ?>".$contentBlocks['store-item-detail']['text']."<?php ");} //include any custom code from the admin if available - NOTE, $contentBlocks will NOT be available for ajax calls
		elseif(accessData('setupContentBlocksArray') && @$cbRow=processDB('queryAssoc',("SELECT `text` FROM `_text_blocks` WHERE `block`='store-item-detail' LIMIT 1"))){print @eval(" ?>".$cbRow['text']."<?php ");} ?>
		<?php*/ if(@$contentBlocks['store-item-detail']['text']){print $contentBlocks['store-item-detail']['text'];} //include any custom code from the admin if available - NOTE, $contentBlocks will NOT be available for ajax calls
		elseif(accessData('setupContentBlocksArray') && @$cbRow=processDB('queryAssoc',("SELECT `text` FROM `_text_blocks` WHERE `block`='store-item-detail' LIMIT 1"))){print $cbRow['text'];} ?>
<?php } 
} ?>