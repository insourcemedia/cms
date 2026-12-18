<?php #error_log('sSubCatArgs='.$sSubCatArgs);
### NOTE - all store item and category setup values are populated in the index.php script during initial page setup ###
if($sItem || $_SESSION['masterPrefs']['defaultShopCat']=='txt'){$pText=$pData['actionContent']; $pData['actionContent']="";} //clear any estore default text if this is an item detail page OR the estore text is for display with txt category only
if($reqVars['ajaxitems']){ob_start();} //we will ONLY return the item thumbnails in an ajax call, and discard all other interface HTML
elseif(file_exists($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content-custom.php")){ //if an estore custom script is available, require it here (added for MAS collections code input)
	require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content-custom.php");
}
?>
<div id="shopContentAndCats">
	<?php 
	#$presetCats=array(); //$presetCats will be populated in estore-categories.php if loaded - this array needs to exist as it is checked below
   $presetCats=$_SESSION['masterPrefs']['presetCats'];
	//get current category or collection data - SKIP THIS if category is txt. We do these queries first, as some of this data is used by the estore-detail script
	if($c!='txt'&&$c!='custom'){
		//grab the query setup script 
		require('estore-content-query.php');
		//if we're on the store main page, and the DEFAULT category has nothing to show, revert to showing everything (DON'T do this if a subCat or subCatGroup has been provided)
		if($sRowCt==0 && $c!='all' && $c!='txt' && !$sSubCat && !$sSubCatGroup){
			$ePg=explode('?',$_SERVER['REQUEST_URI']);
			if($ePg[0]=='/estore/'||$ePg[0]=='/estore'){$c=$sCat='all';$scType="";$sPresetCat=1;require('estore-content-query.php');}
		}
	}
	//show the shop category/collection navigation if needed
	if((!$sItem || $_SESSION['masterPrefs']['showNavOnDetail']) && $_SESSION['masterPrefs']['shopNavType']!='none' && $c!='custom'){require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-categories.php');} ?>
    <div id="shopContent">
        <?php //if this is the page text only cat, show the estore page text and nothing else
        if($c=='txt'){print $pText?$pText:$pData['actionContent'];}
        //if sItem was provided, this is an item detail page, so show that here
        elseif($sItem){require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-detail.php');}
        //otherwise setup the normal store item thumbnail layout
        else{ 
            //add the item preview overlay to the footer HTML if needed
            require('estore-item-preview.php');
            ?>
            <!--CURRENT CATEGORY OR COLLECTION TITLE & INTRO-->
            <div id="shopCatIntroDiv">
                <?php //setup collection or category titling and intro information if available
                if($scBanner && $_SESSION['masterPrefs']['showCatBanners']){
                    print imageOutput(array('outputFolder'=>'site','src'=>$scBanner,'output'=>"img",'format'=>'jpg','cropToH'=>0,'cropToW'=>1,
                    'maxW'=>$_SESSION['mediaDef']['shopBanner']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopBanner']['maxH'],'quality'=>$_SESSION['mediaDef']['shopBanner']['quality'],'class'=>'shopCatBannerImg'));
                }
                //dont display a title for show-all - but display main title for all other preset cats, categories & collections
                if($c!='all' || $_SESSION['masterPrefs']['displayShowAllTitle']){ if($c=='all'){$scTitle=$scType=$_SESSION['masterPrefs']['displayShowAllTitle'];} #12-5-22 LTap - seems this should set scTitle rather than scType
					//if the current top level category or collection contains multiple category groups for display, and each category title will be shown, then DONT show the current collection/category title alone at the page top
               if(((!array_key_exists($c,$presetCats) && $scType!='Collection' && $scType!='SubCategory') || $_SESSION['masterPrefs']['alwaysShowPresetCatTitles']) || !$_SESSION['masterPrefs']['showCatTitles']){
						print '<h1 class="shopCatIntroTitle'.($scBanner?'WithBanner':'').'">'.($_SESSION['masterPrefs']['showCatAndColType']||!$scTitle?$scType.($scTitle?' &#x203a; ':''):'').
						($_SESSION['masterPrefs']['showCatAndColType']?'<span>':'').($scTitle?$scTitle:'').($multiSubCatTitle||$sSubCat?($scTitle?' : ':'').($multiSubCatTitle?$multiSubCatTitle:$sSubCat):'').
						($_SESSION['masterPrefs']['showCatAndColType']?'</span>':'').'</h1>';
					}
				}
                //if a description for the current category was available, print it above the category items
                if($scDesc){print '<div id="introDesc">'.$scDesc.'</div>';}
                ?>
            </div>
            <!--SHOP CONTENT-->
            <div id="shopItemsDiv">
                <?php
                //if no item was found, alert the user
                if($sRowCt<=0){
                    print '<h2>Sorry, no items available</h2>';
                }else{
						if($c!='custom'){
							$showRows=@intval($_SESSION['masterPrefs']['shopItemsPerPage']); if($showRows<=0){$showRows=10000;}
							//figure total page count
							$pageCt=ceil($sRowCt/$showRows);
							//make sure we have a current page variable, so set to 1 if not present, or set to the page maximum if higher than current max, otherwise leave it alone
							if(!$pg || $pg<1){$pg=1;}elseif($pageCt && $pg>$pageCt){$pg=$pageCt;}
							//set ajaxPageLoad value if content is being called via ajax
							$ajaxPageLoad=$_SESSION['masterPrefs']['ajaxPageLoad']; 
							//setup gridSlot starting position if ajax loading page data - NOTE the gridSlot value here should be the last visible grid slot loaded before this ajax call
							if($ajaxPageLoad && $pg>1){$gridSlot=((($pg-1)*$showRows)%intval($_SESSION['masterPrefs']['itemsPerRow']));} //NOTE gridSlot is used in Zubaz store, but should be applied to standard store thumbs as well
							
							//create page nav if needed
							$ePageNav="";
							if($pageCt>1 && !$ajaxPageLoad){ #if($pg>1 || $pg<$pageCt){
								$ePageNav.='<div class="threadNextPrevBar">';
								if($pg<$pageCt){$ePageNav.='<a href="'.$reqURL[0].'?'.($sSubCatArgs?$sSubCatArgs.'&':'').'pg='.($pg+1).'" class="threadNewerBtn">More &#x00bb;</a>';}
								if($pg>1){$ePageNav.='<a href="'.$reqURL[0].'?'.($sSubCatArgs?$sSubCatArgs.'&':'').'pg='.($pg-1).'" class="threadPreviousBtn">&#x00ab; Previous</a>';}
								$pgSelect='<select onchange="top.location.href=$(this).val();">';
								for($i=1;$i<=$pageCt;$i++){$pgSelect.='<option value="'.$reqURL[0].'?'.($sSubCatArgs?$sSubCatArgs.'&':'').'pg='.$i.'"'.($pg==$i?' selected':'').'>'.$i.'</option>';}
								$pgSelect.='</select>';
								$ePageNav.='<div class="threadPageSelect">Page '.$pgSelect.' of '.$pageCt.'</div>';
								$ePageNav.='<div class="shopClearDiv" style="clear:both;"></div></div>';
							}
							
							//always include the top next prev bar container to add proper spacing even if no page nav is available - NOT SURE ABOUT THIS, better to have the spacing based on shopItemsDiv
							if($ePageNav){print '<div class="threadNextPrevBarTop">'.$ePageNav.'</div>'; }
						}
						print '<div id="shopItemsDivInner">';
						if($c!='custom'){
							//now set the segment of items we want
							$startRow=($pg*$showRows)-$showRows;
							//grab the results for this page, reusing the qStr created in the estore-content-query.php script
							#error_log('qStr: '.$qStr);
                     $pgQuery=str_replace('SELECT _estore_items.id, _estore_items.action, _estore_items.lookupURL','SELECT _estore_items.*',$qStr)." LIMIT ".$startRow.",".$showRows; #error_log('pgQuery: '.$pgQuery);
							$sRes=processDB('query',$pgQuery);
							
							if($reqVars['ajaxitems']){ob_end_clean();}
							
							//create thumbnail callouts array if requested
							$callouts=array(); $calloutInt=0; $calloutsTotal=0;
							if($scType!='Collection' && $_SESSION['masterPrefs']['thumbCallouts'] && $_SESSION['masterPrefs']['calloutThumbInt']>0){
								@$cRes=processDB('query',"SELECT * FROM `_estore_callouts` WHERE `approved`='1' ORDER BY RAND()");
								while(@$cRow=processDB('assoc',$cRes)){$callouts[]=$cRow;} @processDB('freeRes',$cRes); $calloutInt=intval($_SESSION['masterPrefs']['calloutThumbInt']);
							}
						}
					//layout all products - reset layout variables
					$pInc=1; $pBreak=$_SESSION['masterPrefs']['itemsPerRow']; $usedCats=array(); $thumbRows=0; $thumbsTotal=0; $mainFeatureUsed=0;
					//show main feature if requested ###### THIS NEEDS TO BE UPDATED ######
					/*if($c=='featured' && $_SESSION['masterPrefs']['mainFeature']){
						$sRes2=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1' AND `main_feature`='1'".(($_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showSoldOut']!='yes')?" AND `inventory`>'0'":"")." ORDER BY rand() LIMIT 1");
						if(processDB('rowCt',$sRes2)){
								## IF LARGE PREVIEW HAS ADD-TO-CART BTN, NEED TO SOMEHOW INCLUDE THE ITEM SUBMISSION FORMS HERE SINCE THEY ARE NORMALLY PART OF THE ESTORE-DETAIL SCRIPT - will duplicating these forms cause issues if item overlays also appear here? ###
								#require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content-forms.php"); IN FOOTER-STANDARD.PHP NOW
								$mainFeatureUsed=1;
								$sRow2=processDB('assoc',$sRes2);
								print ' <div class="shopFeatureDiv">
									<div class="shopFeatureDiv2">
										<div class="shopFeatureImgDiv" onclick="showPopDiv(\'st\','.$sRow2['id'].');" class="handCursor">';
												print imageOutput(array('outputFolder'=>'shopFeatured','src'=>$sRow2['libimg_1'],'format'=>'jpg','output'=>"img",'cropToW'=>1,'cropToH'=>1,
												'maxW'=>$_SESSION['mediaDef']['shopFeature']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopFeature']['maxH'],'quality'=>$_SESSION['mediaDef']['shopFeature']['quality']));
												//add on sale or out of stock overlays
												if($_SESSION['masterPrefs']['trackInventory']&&$sRow2['inventory']==0){print '<img src="/_images/estore/soldout-thumb-lg.png" style="position:absolute;top:0px;left:0px;" />';}
												elseif($sRow2['onSale']&&$sRow2['salePrice']){print '<img src="/_images/estore/sale-thumb-lg.png" style="position:absolute;top:0px;left:0px;" />';}
										print '</div>
										<div class="shopFeatureTextDiv">
												<div class="shopFeatureTextDiv2">
													<div class="shopFeatureItemTitle">'.$sRow2['title'].'</div>
													<div><span class="'.($sRow2['onSale']&&$sRow2['salePrice']?'shopFeatureRegSalePrice':'shopFeatureRegPrice').'">$'.number_format($sRow2['price'],2,'.','').'</span>'; 
														if($sRow2['onSale']&&$sRow2['salePrice']){print ' &nbsp;<span class="shopFeatureSalePrice">$'.number_format($sRow2['salePrice'],2,'.','').'</span>';} 
													print '</div>';
													if($_SESSION['masterPrefs']['showInventory']=='yes'){print '<div class="shopInventory">('.$sRow2['inventory'].' available)</div>';} 
													print '
												</div>
												<div class="shopFeatureScrollDivContainer">
													<div class="scroll-pane" id="shopFeatureScrollDiv">'.$sRow2['description'].'</div>
													<script type="text/javascript">$("#shopFeatureScrollDiv").jScrollPane();</script>
												</div>
												<div class="shopFeatureMoreInfoDiv">
													<!--<a href="javascript:showPopDiv(\'st\','.$sRow2['id'].');" class="button_right2">More Info &#x00bb;</a>
													<a href="'."javascript:addToCart(".$sRow2['id'].");".'" class="button_right"><img src="/_images/site/cart.gif" style="margin-right:4px;" />Add to Cart</a>
													<div class="shopClearDiv" style="clear:both;"></div>-->
													<img src="/_images/estore/more-info-lg.gif" width="124" height="25" alt="more info" style="position:absolute;left:0px;" class="handCursor" onclick="showPopDiv(\'st\','.$sRow2['id'].');"
													onmouseover="$(this).stop().animate({opacity:.7},150,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},150,\'easeOutQuad\');" />
													<img src="/_images/estore/add-lg.gif" width="123" height="25" alt="add to cart" style="position:absolute;right:0px;" class="handCursor" onclick="addToCart('.$sRow2['id'].');"
													onmouseover="$(this).stop().animate({opacity:.7},150,\'easeOutQuad\');" onmouseout="$(this).stop().animate({opacity:1},150,\'easeOutQuad\');" />
												</div>
										</div>
									</div>
								</div>';
						}
					}*/
					//add opening div if there is a main feature and there are additional features
					#if($mainFeatureUsed && processDB('rowCt',$sRes)>0){print '<div style="float:right;">';}
                    
					//FIRST read all product results into a new array so they can be manipulated if needed for pricing - needed to sort pricing for sitewide promo sale pricing - ZUBAZ  
					$prodRows=array();
					if(!empty($customProdRows)){$prodRows=$customProdRows;} //if the estore-content-custom.php script generated a custom products array, that will override below
					elseif($_SESSION['masterPrefs']['storewidePromos'] && ($c=='price' || ($subCatGroups && @$subCatGroups['price_sort']['filterVal']))){#error_log('price sorting');
						//determine the final price of each product and add it to the $prodRows array
						while($sRow=processDB('assoc',$sRes)){
							$sRow=checkItemDiscount($sRow); //check for auto discounts 11-16-23
							$priceKey=($sRow['onSale']==1 && $sRow['salePrice']?$sRow['salePrice']:$sRow['price']).' '.$sRow['id']; #error_log('priceKey: '.$priceKey);
							$prodRows[$priceKey]=$sRow;
						}
						if($subCatGroups && @$subCatGroups['price_sort']['filterVal']=='High to Low'){
							krsort($prodRows,SORT_NUMERIC);
						}else{
							ksort($prodRows,SORT_NUMERIC);
						}
					//MAS 3-5-21 - if NOT already showing a specific subcategory, and this site has multi subcat display, process records here since we MAY need to show subcat titles AND records MAY appear under more than one subcat
					}elseif(strpos($scType,'SubCat')===false/*$scType!='SubCategoryGroup' && !$sSubCatGroup*/ && $_SESSION['masterPrefs']['shopSubCatGroups'] && $_SESSION['masterPrefs']['shopMultiSubCats']){
						$subCatGroups=array(); $subCatKeys=array();
						while(@$sRow=processDB('assoc',$sRes)){
							if($sRow['subcategory']){
								$scs=explode('~',$sRow['subcategory']);
								foreach($scs as $sc){
									$subCatGroups['_'.substr($sc,1)]['_'.$sRow['id']]=$sRow;
									$subCatKeys[]=substr($sc,1);
								}
							}
							if(!$sRow['subcategory']||$sRow['showOutsideSubcats']){ //3-8-21 MAS - show item outside of any subcategory IF no subcategory has been assigned OR the showOutsideSubcats flag is set (which would have this item under a subcat and ALSO appearing above all subcats)
								$prodRows['_'.$sRow['id']]=$sRow;//if no subcat was found for this item, add it to the normal items display array - SUBCAT GROUPS WILL ALWAYS APPEAR AFTER RECORDS WITH NO SUBCATS
							}
						}
						if($subCatKeys){ //if any subcat groups were found, add them here
							$sbRes=processDB("query","SELECT * FROM `_categories` WHERE `id` IN (".implode(',',$subCatKeys).") ORDER BY `dispOrder` ASC");
							while($sbRow=processDB("assoc",$sbRes)){
								foreach($subCatGroups['_'.$sbRow['id']] as $sKey => $sRow){ #error_log('subcat ID: '.$sbRow['id'].', item ID: '.$sRow['id']);
									$sRow['dispCat']=$sbRow['id']; $sRow['dispCatTitle']=$sbRow['title'];
									$prodRows['_'.$sRow['id'].'_'.$sbRow['id']]=$sRow;
								}
							}
						}
						#processDB('seek',$sRes,0); 
					}

					if(!$prodRows){ //if no prodRows array has been created above, read query results into the prodRows array
						 while(@$sRow=processDB('assoc',$sRes)){$prodRows['_'.$sRow['id']]=$sRow;}
					}

					//setup normal thumbnail layouts - which may include more featured items
					#while(@$sRow=processDB('assoc',$sRes)){
					foreach($prodRows as $sRow){
						//record new categories as they appear, and add a category divider if needed
						$dispCat=$sRow['dispCat']?$sRow['dispCat']:$sRow['category'];
						if($dispCat && !in_array($dispCat,$usedCats)){
							$usedCats[]=$dispCat;
							//show category titles if needed and requested (for $c=='all', preset cats (which may include all), collections, SubCategories or CategoryGroups)
							//3-5-21 - if dispCat is set, then ALWAYS show the category
							if($sRow['dispCat'] || ($c=='all' || array_key_exists($c,$presetCats) || /*$scType=='Collection' || $scType=='CategoryGroup' ||*/ $scType=='SubCategory') && $_SESSION['masterPrefs']['showCatTitles']){
                        #$cRes=processDB('query',"SELECT * FROM `_categories` WHERE `id`='".$sRow['category']."' LIMIT 1");
								#$cRow=processDB('assoc',$cRes);
								$cRow=array('title'=>$sRow['dispCatTitle']?$sRow['dispCatTitle']:$sRow['catTitle'],'field'=>$sRow['dispCatField']?$sRow['dispCatField']:$sRow['catField']);
								print '<div class="shopClearDiv" style="clear:both;"></div><div class="shopDivider'.(count($usedCats)>1?2:'').' shopCatTitle"'.
								($cRow['field']&&$_SESSION['masterPrefs']['showCatCustomBkgds']?' style="background:#'.$cRow['field'].';"':'').'>'.
								$scTitle.($scTitle==$cRow['title']?"":($scTitle?" : ":"").$cRow['title']).'</div>'."\n";
								$pInc=1; $gridSlot=0; //NOTE gridSlot is used in Zubaz store, but should be applied to standard store thumbs as well
							}
						}
						//if the current item has sub options and some of those sub options are being called out individually in the current sale area, separate them into individual products here IF there is enough inventory
						//NOTE we ONLY show those sub options designated to display in the sale area - NOTE THAT the ENTIRE item may NOT be currently on sale, BUT this particular option should still appear in the sale section
						$showSaleCatPerOpt=$c=='sale' && $_SESSION['masterPrefs']['showSaleCatPerOpt'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']?1:0;
						if($showSaleCatPerOpt && $sRow['invArray'] && strpos($sRow['invArray'],'"saleCat";s:1:"1"')!==false){
							$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($sRow['inventoryHideLevel']?intval($sRow['inventoryHideLevel']):0);
							$itemOptsL1=unserialize($sRow['invArray'],['allowed_classes'=>false]);
							if(count($itemOptsL1)>0){ $sRowOrig=$sRow;
								foreach($itemOptsL1 as $tL1=>$iL1){
									if($iL1['saleCat'] && (!$_SESSION['masterPrefs']['trackInventory'] || $iL1['inventory']>$outOfStockLevel)){
										$sRow=$sRowOrig; $singleItmOpt=$iL1; require('estore-content-thumbs.php'); //sRow may be modified in the content-thumbs script, so revert to saved version here before continuing
									}
								}
							}			
						}else{
							//otherwise setup the current item thumbnail
							$singleItmOpt=0; require('estore-content-thumbs.php');
						}
						//if callouts are in use, and its time to show one, and callouts are avaialble, add the callout thumbnail here
						if($calloutInt>0 && ($thumbsTotal-$calloutsTotal)%$calloutInt==0 && count($callouts)>0){ 
							$callout=array_pop($callouts); #error_log('thumbsTotal='.$thumbsTotal);
							$gridSlot++; //NOTE gridSlot is used in Zubaz store, but should be applied to standard store thumbs as well
							#<div id="shopThumbCalloutDiv'.$callout['id'].'" class="shopThumbDiv'.(($pInc<$pBreak && (!$mainFeatureUsed || $thumbRows>0))?' shopThumbMarginRight':'').'"'.(($mainFeatureUsed && $thumbRows==0)?' style="float:none;"':'').'>
							print 
							'<div id="shopThumbCalloutDiv'.$callout['id'].'" class="shopThumbDiv shopThumbDiv'.$pInc.'"'.(($mainFeatureUsed && $thumbRows==0)?' style="float:none;"':'').'>
								<div class="shopThumbDivInner">'; //setup callout image & link
									if($callout['action']){print '<a href="'.prepActionLink($callout['id'],$callout['action'],"href").'" target="'.$callout['target'].'">';}
									print imageOutput(array('outputFolder'=>'shopThumbs','src'=>$callout['libimg_1'],'format'=>'jpg','output'=>"img",'cropToW'=>1,'cropToH'=>1,'objID'=>'shopThumbCallout'.$callout['id'],
									'maxW'=>$_SESSION['mediaDef']['shopCallout']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopCallout']['maxH'],'quality'=>$_SESSION['mediaDef']['shopCallout']['quality']));
									if($callout['action']){print '</a>';}
									print '
								</div>
								<div class="shopClearDiv" style="clear:both;"></div>
							</div>
							<script type="text/javascript">';
							if($callout['action']){
								print '$("#shopThumbCallout'.$callout['id'].'").on("mouseenter",function(){$(this).stop().animate({opacity:.75},250);});
								$("#shopThumbCallout'.$callout['id'].'").on("mouseleave",function(){$(this).stop().animate({opacity:1},250);});';
							}
							print '$("#shopThumbCallout'.$callout['id'].'").load(function(){$("#shopThumbCalloutDiv'.$callout['id'].'").css({"visibility":"visible","display":"none"}).fadeIn(200);});
							</script>';
							//increment the total thumb count
							$thumbsTotal++; $calloutsTotal++;
							//create new lines after every nth product - if this is the second featured thumb and there was a main feature shown, also close the right float div
							if(($pBreak>0 && $pInc>=$pBreak)||($mainFeatureUsed&&$thumbsTotal==2)){print (($mainFeatureUsed&&$thumbsTotal==2)?'</div>':'')/*.'<div class="shopClearDiv" style="clear:both;"></div>'*/;$pInc=1;$thumbRows++;}else{$pInc++;}
						}
					}	
                    
					//if there were less than 2 thumbs and a main feature was displayed, close the right floated thumb holder div here
					#if($mainFeatureUsed && $thumbsTotal<2){print '</div>';}
                    
					if($reqVars['ajaxitems']){exit;}
					
					print '</div>'; //close shopItemsDivInner div
					if($ePageNav){print '<div class="threadNextPrevBarBottom">'.$ePageNav.'</div>';} //add bottom page nav
					
					if($ajaxPageLoad && $pageCt>1){ #error_log('ajaxRecLoad, pageCt='.$pageCt);//auto load more thread records via ajax if required
						print '<div id="ajaxPageLoadTrigger"></div>
						<!--<div id="wpLoadCheck" style="position:fixed;top:10px;right:0px;height:50px;width:100px;background:#ccc;color:#000;z-index:100000;"></div>-->
						<script type="text/javascript">
							var recPage=1;
							var recPageCt='.$pageCt.';
							var waypoint=0;
							function checkThreadWaypoint(init){
								if(init==1){
									var waypoint = new Waypoint({
									  element: $("#ajaxPageLoadTrigger")[0], //document.getElementById("ajaxPageLoadTrigger"),
									  handler: function(direction){this.destroy();checkThreadWaypoint();},
									  offset: "bottom-in-view"
									});
								}else if(recPage<recPageCt){
									recPage++; //$("#wpLoadCheck").html("load recs for page "+recPage);
									$("#ajaxPageLoadTrigger").addClass("ajaxPageLoadAnim");
									$.get("'.$reqURL[0].'?'.($sSubCatArgs?$sSubCatArgs.'&':'').'pg="+recPage+"&ajaxitems=1",{},function(recHTML){//alert(recHTML);
										$("#ajaxPageLoadTrigger").removeClass("ajaxPageLoadAnim");
										$("#shopItemsDivInner").append(recHTML);
										checkThreadWaypoint(1);
									});
								}
							}
							$(document).ready(function(){
								checkThreadWaypoint(1);
							});
						</script>';
					}
                }
            ?>
            </div>
        <?php } ?>
        <div class="shopClearDiv" style="clear:both;"></div>
    </div><!--/#shopContent-->
    <div class="shopClearDiv" style="clear:both;"></div>
</div><!--/#shopContentAndCats-->