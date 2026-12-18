<?php
//4-14-22 HODAG - setup GA4 dataLayer tracking if needed
if(accessData('estoreGoogleTracking')){print gaDataLayerUpdate('item-thumb',$sRow);}

//if an alternate estore thumbnail template is requested, use that script instead of the default below
if(accessData('estoreThumbsTemplate')){
	require($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content-thumbs-".accessData('estoreThumbsTemplate').".php");
}else{
	//setup grid item id
	$gridItemID=$sRow['id']; #$gridItemID=$gridItemID?$gridItemID:$sRow['id'];
	
   $sRow=checkItemDiscount($sRow); //check for auto discounts 11-16-23
	
	//get the first image for this item - NOTE that the myimg_main value WILL BE SET IN THE ADMIN - either pulled from the gallery images, OR as a separate overview image input
	$thumbImg=$sRow['myimg_main']?$sRow['myimg_main']:(is_file($_SERVER['DOCUMENT_ROOT'].'/_uploads/estore_images/_source/_default.jpg')?'/_uploads/estore_images/_source/_default.jpg':'');
   $detailImg=!empty($sRow['myimg_detail'])?$sRow['myimg_detail']:$thumbImg; //JSD
	
	//see if there is an alt tag value in the gallery data to use for the grid thumbnail
	$thumbAlt="";
	if(!$_SESSION['masterPrefs']['separateOverviewImg'] && !$_SESSION['masterPrefs']['singleImageOnly'] && $sRow['galleryData']){
		$gallery=unserialize($sRow['galleryData'],['allowed_classes'=>false]);
		foreach($gallery as $item){$thumbAlt=$item['alt']?$item['alt']:""; break;} //ONLY check the first image for an alt tag (immedate break)
	}
	$thumbAlt=alphaNumOnly(($thumbAlt?$thumbAlt:$sRow['title']),0,0,1);
	#$gallery=unserialize($sRow['galleryData'],['allowed_classes'=>false]); $thumbImg="";
	#foreach($gallery as $item){if(@$item['image'] && file_exists($_SERVER['DOCUMENT_ROOT'].$item['image'])){$thumbImg=$item['image'];break;}}
	#prepActionLink(0,('Store Item|'.$gridItemID.'|_estore_items'),"js") <- CODE TO CREATE DIRECT PAGE LINKS FOR ITEMS
	
	//generate grid HTML
	print '
	<input type="hidden" name="shopItemImgSrc'.$gridItemID.'" id="shopItemImgSrc'.$gridItemID.'" value="'.$detailImg.'" />
	<div id="shopThumbDiv'.$gridItemID.'" class="shopThumbDiv shopThumbDiv'.$pInc./*(($pInc<$pBreak && (!$mainFeatureUsed || $thumbRows>0))?' shopThumbMarginRight':'').*/'"'.(($mainFeatureUsed && $thumbRows==0)?' style="float:none;"':'').'>
		<div class="shopThumbDivInner">
			<div class="shopThumbImgDivOuter">
				<div class="shopThumbImgDiv">';
					//make the item detail link relative to the current category - mostly for possible detail page breadcrumb trail usage - NOTE we use $sCat since $c may be an integer now
					if($popDiv){$lnk="javascript:showPopDiv('st',".$sRow['id'].",'','".($singleItmOpt?$singleItmOpt['rID']:'')."');";}
					else{$lnk=(accessData('altSiteRootURL')??'').prepActionLink($sRow['id'],$sRow['action'],"href",$sRow['lookupURL']); 
						if($sCat && !$useItemDefURL){$lnk=str_replace('/all/','/'.($scType=='PromoPage'?'sale/':'').$sCat.'/'.($skipSubCatURL?"":($sSubCatGroupURL?$sSubCatGroupURL.'/':'').($sSubCatURL?$sSubCatURL.'/':'')),$lnk);
							if($sSubCatArgs&&!$_SESSION['masterPrefs']['shopItemNoQueryString']){$lnk.='?'.$sSubCatArgs;}
						}
					}
					//add preselected or single display item opt if needed
					if($singleItmOpt){$lnk.=(strpos($lnk,'?')===false?'?':'&').'sglop='.$singleItmOpt['rID'];}	
					print '<a href="'.$lnk.'">';
					//setup image
					$imgData=imageOutput(array('outputFolder'=>'shopThumbs','src'=>$thumbImg,'format'=>'jpg','output'=>"array",'cropToW'=>1,'cropToH'=>1,
					'maxW'=>$_SESSION['mediaDef']['shopThumb']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopThumb']['maxH'],'quality'=>$_SESSION['mediaDef']['shopThumb']['quality']));
					print '<img id="shopThumbImg'.$gridItemID.'" class="shopThumbImg" src="/_images/shared/spacer.gif" alt="'.$thumbAlt.'" width="'.$imgData[1].'" height="'.$imgData[2].'" />';
               $badge=""; $label="";
               if(!accessData('estoreSelectOnly')){
                  //add special item badges & labels, in order of least to greatest importance (greater will override lesser)
                  @$wOffset=round(($_SESSION['mediaDef']['shopThumb']['imgDivW']-$imgData[1])/2);
                  @$hOffset=round(($_SESSION['mediaDef']['shopThumb']['imgDivH']-$imgData[2])/2);
                  $hPos='top'; $wPos='left'; 
                  if($sRow['webOnly']){
                     $badge='web'; $hPos='bottom';
                     #$label="Web Exclusive!";
                  } if($sRow['newUntil']>time()){
                     $badge='new';
                     $label="New!";
                  } if($sRow['onSale']&&$sRow['salePrice']){
                     $badge='sale';
                     $label="Sale!";
                  } if($_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showInventory']=='yes'&&($sRow['inventoryAlert']>0 && $sRow['inventory']<=$sRow['inventoryAlert'])){
                     #$badge='qty';
                     $label=$sRow['inventory']." Left!";
                  } 
                  //check for out of stock or sold out badge
                  if($_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['showSoldOut']=='yes' && ($sRow['itemType']=='physical'||($sRow['itemType']=='multi_type'&&!$sRow['noPhysical']))){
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
                  //apply the badge if one was added
                  #($badge && $_SESSION['masterPrefs']['showItemBadges']?'<img id="shopThumbImgDivBadge'.$gridItemID.'" class="shopThumbImgDivBadge" src="/_images/estore/thumb-'.$badge.'.png" />':'').
                  if($badge && $_SESSION['masterPrefs']['showItemBadges']){print '<div style="position:absolute;'.$hPos.':'.$hOffset.'px;'.$wPos.':'.$wOffset.'px;width:'.$imgData[1].'px;overflow:hidden;"><img 
                  id="shopThumbImgDivBadge'.$gridItemID.'" class="shopThumbImgDivBadge" src="/_images/estore/thumb-'.$badge.'.png" style="display:block;" /></div>';} 
               } //close white label site check JSD
               print '
					</a>
				</div>
			</div>
			<div class="shopThumbTextDiv">
				<div class="shopThumbTextDiv2" id="shopItemText'.$gridItemID.'">
					<div class="shopItemTitle"><span class="shopItemTitle2">'.($label?'<span class="shopItemLabel">'.$label.'</span>':'').
					($singleItmOpt?'<span class="gridSquareTitleOpt">'.$sRow['optsTitle']." ".$singleItmOpt['title']." &#x203a;</span> ":"").nl2br($sRow['title']).'</span><span class="shopItemPrice">';
						if((!$_SESSION['masterPrefs']['usrAcctReqForPricing'] || $_SESSION['usract']['id']) && (!$_SESSION['masterPrefs']['memAcctReqForPricing'] || $_SESSION['usract']['memStoreAccess']) && !accessData('estoreSelectOnly')){
							//check for auto discounts 11-16-23
                     $sRow=checkItemDiscount($sRow); 
                     //setup onsale status variable
							$saleItem=$sRow['onSale']&&$sRow['salePrice']?1:0;
							//if this is a single item option, change the pricing and sale status to reflect the item option cost instead of the general product cost
							if($singleItmOpt){
								$basePrice=$saleItem?$sRow['salePrice']:$sRow['price'];
								$singleOptPrice=$singleItmOpt['dir']=='more'?$basePrice+$singleItmOpt['price']:($singleItmOpt['dir']=='less'?$basePrice-$singleItmOpt['price']:$singleItmOpt['price']);
								if($singleOptPrice<=0){$singleOptPrice=0;}
								//if for some reason this single item price is GREATER than the standard full price for this item, then DO NOT show it as a sale item, but rather a regular price item
								if($singleOptPrice<$basePrice){
									$sRow['salePrice']=$singleOptPrice; $sRow['onSale']=1; $saleItem=1;
								}else{
									$sRow['price']=$singleOptPrice; $sRow['onSale']=0; $saleItem=0;
								}
							}
							print '<span class="'.($saleItem?'shopRegSalePrice':'shopRegPrice').'">'.(!$saleItem?'<span class="shopRegPricePrefix">Only</span>':'').
							'$'.number_format($sRow['price'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').'</span>'; 
							if($saleItem){print '<span class="shopSalePrice">$'.number_format($sRow['salePrice'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').'</span>';} 
						}
						print '</span>
					</div>'.
					($sRow['itemType']=='physical' && $_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['showInventory']=='yes' && !accessData('estoreSelectOnly')?'<div class="shopInventory">'.
					($_SESSION['masterPrefs']['showInOrOutOfStock']?($sRow['inventory']>0?'In':'Out of').' Stock':'('.$sRow['inventory'].' available)').'</div>':'').'
				</div>
				<a id="shopShowDetailsBtn'.$gridItemID.'" class="shopShowDetailsBtn" href="'.$lnk.'">Details &#x00bb;</a>
			</div>
			<div style="clear:both;"></div>
		</div>
		<div style="clear:both;"></div>
	</div>
	 <script type="text/javascript">
		$(document).ready(function(){
			$("#shopThumbImg'.$gridItemID.'").on("mouseenter",function(){$(this).stop().animate({opacity:.75},250);prepItemPrevPop('.$gridItemID.');});
			$("#shopThumbImg'.$gridItemID.'").on("mouseleave",function(){$(this).stop().animate({opacity:1},250);hideItemPrevPop('.$gridItemID.');});
			$("#shopThumbImg'.$gridItemID.'").one("load",function(){$("#shopThumbDiv'.$gridItemID.'").css({"visibility":"visible","display":"none"}).fadeIn(200);})  
			.attr("src","'.$imgData[3]/*.'?'.createID(16)*/.'") //Set the source so it begins fetching
			.each(function(){if(this.complete){$(this).triggerHandler("load");}}); //Cache fix for browsers that dont trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
		});
	</script>
	<!--search engine friendly-->
	<noscript>
		<div style="float:left;clear:both;">
			<img src="'.$imgData[3].'" alt="'.$thumbAlt.'" />
			<a href="'.$lnk.'">+'.nl2br($sRow['title']).'</a>
		</div>
	</noscript>';
	//increment the total thumb count
	$thumbsTotal++;
	//create new lines after every nth product - if this is the second featured thumb and there was a main feature shown, also close the right float div
	#if(($pInc>=$pBreak)||($mainFeatureUsed&&$thumbsTotal==2)){print (($mainFeatureUsed&&$thumbsTotal==2)?'</div>':'').'<div style="clear:both;"></div>';$pInc=1;$thumbRows++;}else{$pInc++;}
	if(($pBreak>0 && $pInc>=$pBreak)||($mainFeatureUsed&&$thumbsTotal==2)){print (($mainFeatureUsed&&$thumbsTotal==2)?'</div>':'')/*.'<div style="clear:both;"></div>'*/;$pInc=1;$thumbRows++;}else{$pInc++;}				   
}
?>