<?php ob_start();
//show user acct, search, etc controls if requested
if($_SESSION['masterPrefs']['shopUserNavLocation']=='sidebar' && 
	(($_SESSION['masterPrefs']['shopNavShowAcctAccess'] && accessData('txnUserAccts')) || $_SESSION['masterPrefs']['shopNavShowCart'] || $_SESSION['masterPrefs']['shopNavShowSearch'])){ 
	require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-user-nav.php');
}  
//show shop categories if requested
if($_SESSION['masterPrefs']['shopCategorized']&&$_SESSION['masterPrefs']['showCatNav']){
	//SHOW ADMIN DEFINED CATEGORIES
	$adminCatLookupURLs=array(); $adminCatTitles=array(); $adminCatLinks=""; $adminSubCatLinks=""; $presetCatLinks=array(); $allCatLink=""; $catDispCt=0;
   $showInStoreOpt=!$_SESSION['masterPrefs']['storeShowIgnore'] && ($_SESSION['masterPrefs']['shopCollections']||$_SESSION['masterPrefs']['storeShowCheckbox'])?1:0; //taken from _estore_items.php
	#$cRes=processDB('query',"SELECT _categories.title,_categories.id,_categories.lookupURL,_categories.image FROM _estore_items JOIN _categories ON _categories.id=_estore_items.category WHERE _estore_items.approved='1' AND _categories.approved='1' GROUP BY _categories.title ORDER BY _categories.dispOrder+0 ASC");
	#$cRes=processDB('query',"SELECT _categories.* FROM _categories JOIN _estore_items ON _estore_items.category=_categories.id WHERE _estore_items.approved='1' AND _categories.approved='1' GROUP BY _categories.title ORDER BY _categories.dispOrder+0 ASC");
	$cQry="SELECT _categories.* FROM _categories JOIN _estore_items ON (_estore_items.category=_categories.id OR _estore_items.category LIKE CONCAT('%|',_categories.id) OR _estore_items.category LIKE CONCAT('%|',_categories.id,'~%')".
	($_SESSION['masterPrefs']['shopSecondaryCats']?" OR _estore_items.addlCats=_categories.id OR _estore_items.addlCats LIKE CONCAT('%|',_categories.id) OR _estore_items.addlCats LIKE CONCAT('%|',_categories.id,'~%')":'').
	") WHERE (_estore_items.approved='1'".($showInStoreOpt?" AND _estore_items.storeShow='1'":"").") AND _categories.approved='1'".
   (!empty($_SESSION['masterPrefs']['presetCats']['clearance'])?" AND _estore_items.clearance!='1'":'').
	" GROUP BY _categories.title ORDER BY _categories.dispOrder+0 ASC"; #error_log($cQry);

   if(function_exists('estoreCategoriesCustomQry')){$cQry=estoreCategoriesCustomQry($cQry);} //5-20-24 added for JSD White Label mods
   #error_log($cQry);
	$cRes=processDB('query',$cQry);
	while($cRow=processDB('assoc',$cRes)){ $catDispCt++; #error_log($scType.','.$c);'%|".$c."' OR _estore_items.category LIKE '%|".$c."~%'
		$adminCatLookupURLs[]=$cRow['lookupURL']; 
		$adminCatTitles[$cRow['lookupURL']]=$cRow['title'];
		//prep any possible subcategories
		$subCatLinks="";
		### NOTE - SITES WITH shopSubCatGroups SUBCAT TYPES WILL HAVE THE SUBCATS SHOWN SEPARATELY BELOW ###
		if($_SESSION['masterPrefs']['shopSubCats'] && !$_SESSION['masterPrefs']['shopSubCatGroups']){ //add any subcats for the current category - NOTE that some stores may have multiple sub cats, so create a new array of unique options to test against
			#$subCatRes=processDB('query',"SELECT DISTINCT `subcategory` FROM `_estore_items` WHERE `category`='".$cRow['id']."' AND `approved`='1' AND `subcategory`!='' ORDER BY `subcategory` ASC");
			$scQry="SELECT DISTINCT `subcategory` FROM `_estore_items` WHERE (`category`='".$cRow['id']."' OR `category` LIKE '%|".$cRow['id']."' OR `category` LIKE '%|".$cRow['id']."~%'".
			($_SESSION['masterPrefs']['shopSecondaryCats']?" OR `addlCats`='".$cRow['id']."' OR `addlCats` LIKE '%|".$cRow['id']."' OR `addlCats` LIKE '%|".$cRow['id']."~%'":"").
			") AND `approved`='1' AND `subcategory`!=''".(!empty($_SESSION['masterPrefs']['presetCats']['clearance'])?" AND clearance!='1'":'')." ORDER BY `subcategory` ASC";
			
         if(function_exists('estoreSubCategoriesCustomQry')){$scQry=estoreSubCategoriesCustomQry($scQry);} //5-20-24 added for JSD White Label mods
         #error_log($scQry);
         $subCatRes=processDB('query',$scQry);
			$subCatOpts=array();
			while($subCatRow=processDB('assoc',$subCatRes)){
				$curSubCats=explode(',',$subCatRow['subcategory']); 
            foreach($curSubCats as $curSubCat){
               ## NOTE - filtering for SUBCATS MUST happen here, because query above could still include records with subcats that are NOT to be shown, since we are INCLUDING subcats we want, NOT EXCLUDING subcats we don't want
               if(!in_array($curSubCat,$subCatOpts)){
                  if(function_exists('estoreSubCatExcludeCheck')){ //5-20-24 added for JSD white label
                     if(estoreSubCatExcludeCheck($cRow,$curSubCat)){continue;} //if true is returned, exclude this category
                  }
                  $subCatOpts[]=$curSubCat;
               }
            }
			}
			//ONLY show the current subcategories IF we're NOT hiding subcats, OR the current parent category is clicked, OR one of the current subcats is active
			if(!$_SESSION['masterPrefs']['hideShopSubCats']||($c==$cRow['id']||$c==$cRow['lookupURL'])||($c==$cRow['lookupURL'] && $sSubCat && in_array($sSubCat,$subCatOpts))){
				foreach($subCatOpts as $subCatOpt){
					$subCatOptTitle=explode('.',$subCatOpt,2); $subCatOptTitle=trim($subCatOptTitle[count($subCatOptTitle)-1]);
					$subCatLinks.='<a href="'.(accessData('altSiteRootURL')??'').'/estore/'.$cRow['lookupURL'].'/'.urlPrepString($subCatOpt).'" id="subCatTitle'.$cRow['id'].'" class="'.
					($scType=='Category' && $sSubCat==$subCatOpt && ($c==$cRow['id']||$c==urlPrepString($subCatOpt))?'shopSubCatItemLive':'shopSubCatItem').'">'.$subCatOptTitle.'</a>';
				}
			}
		}
		//add current category and any subcategory links to HTML - subcategories may be displayed indepentently or with the categories
		$curCatIsLive=$scType=='Category' && (!$sSubCat || in_array($sSubCat,$subCatOpts)) && ($c==$cRow['id']||$c==$cRow['lookupURL'])?1:0;
		$adminCatLinks.='<a href="'.(accessData('altSiteRootURL')??'').'/estore/'.$cRow['lookupURL'].'" id="catTitle'.$catDispCt.'" class="'.($curCatIsLive?'shopCatItemLive':'shopCatItem').'">'.
		($cRow['image']?'<img src="'.($curCatIsLive?str_replace('norm','live',$cRow['image']):$cRow['image']).'" alt="'.$cRow['title'].'" class="mouseTogOpacity" />':$cRow['title']).'</a>'; //if the current category has an image, use it
		if($_SESSION['masterPrefs']['showSubCatTitlesAlone']){$adminSubCatLinks.=$subCatLinks;}else{$adminCatLinks.=$subCatLinks;}
	}
	//SHOW PRESET CATEGORIES
	foreach($_SESSION['masterPrefs']['presetCats'] as $op=>$tl){if($op!='txt'){
		//check certain preset cats and DONT SHOW them if no matches are found, OR if this category was already included in the admin created categories
		if(!in_array($op,$adminCatLookupURLs)){
			$presetCatDispCk=1;
			if(strpos(' featured new sale web ',$op)!==false){require('estore-content-query.php');}
			if($presetCatDispCk){ //altSiteRootURL and homepage are JSD mods
				$tmpCatLink='<a href="'.(accessData('altSiteRootURL')??'').($op=='homepage'?'':'/estore/'.$op).'" id="catTitle'.$op.'" class="'.($c==$op?' shopCatItemLive':'').'">'.$tl.'</a>';
				if($op=='all'){$allCatLink=$tmpCatLink;}else{$presetCatLinks[$op]=$tmpCatLink;} //the all cats links always goes last
			} 
			unset($presetCatDispCk);
		}
	}}
	$shopCatDiv='<div id="shopCatsDivider"></div>';
	if($adminCatLinks||$presetCatLinks){ #show category links if found - NOTE that SHOW ALL will always go at the bottom (if it has any content) ?>
		<?php if($_SESSION['masterPrefs']['shopCatTitle']){ ?><div class="shopCatsGroup"><?php print $_SESSION['masterPrefs']['shopCatTitle']; ?></div><?php } ?>
		<div class="shopCatsItems"><?php 
         if($_SESSION['masterPrefs']['presetCatsLocation']=='split'){
            foreach($_SESSION['masterPrefs']['presetCats'] as $op=>$tl){
               if($op=='split'){break;}
               elseif(array_key_exists($op,$presetCatLinks)){print $presetCatLinks[$op];$presetCatLinks[$op]='';}
            }
            print $shopCatDiv.$adminCatLinks.$shopCatDiv.implode('',$presetCatLinks).$allCatLink; 
         }else{
            print ($_SESSION['masterPrefs']['presetCatsLocation']=='top'?implode('',$presetCatLinks).$shopCatDiv.$adminCatLinks:$adminCatLinks.$shopCatDiv.implode('',$presetCatLinks)).$allCatLink; 
         } ?>
      </div><?php
      if($adminSubCatLinks){ ?>
			<div class="shopSubCatsContainer">
				<?php if($_SESSION['masterPrefs']['shopSubCatTitle']){ ?><div class="shopSubCatsGroup"><?php print $_SESSION['masterPrefs']['shopSubCatTitle']; ?></div><?php } ?>
				<div class="shopSubCatsItems"><?php 
					if($_SESSION['masterPrefs']['shopSubCatShowAll']){
						$adminSubCatLinks='<a href="'.(accessData('altSiteRootURL')??'').'/estore/'.$sCat.'" class="'.(!$sSubCat?'shopSubCatItemLive':'shopSubCatItem').'">'.
						(is_string($_SESSION['masterPrefs']['shopSubCatShowAll'])?$_SESSION['masterPrefs']['shopSubCatShowAll']:'All'.($adminCatTitles[$sCat]?' '.$adminCatTitles[$sCat]:'')).'</a>'.$adminSubCatLinks;
					}
					print str_replace('</a><a','</a> <span>|</span> <a',$adminSubCatLinks); ?></div>
			</div><?php 
		}
	}
} 
//show shop collections if requested
if($_SESSION['masterPrefs']['shopCollections']&&$_SESSION['masterPrefs']['showColNav']){ 
	//SHOW COLLECTIONS
	$collectionLinks="";
	$cRes=processDB('query',"SELECT `id`,`title` FROM `_estore_collections` WHERE `storeShow`='1' AND `approved`='1' AND `galleryData`!='' AND `galleryData`!='a:0:{}' ORDER BY `dispOrder` ASC");
	while($cRow=processDB('assoc',$cRes)){
		$collectionLinks.='<a href="'.(accessData('altSiteRootURL')??'').'/estore/'.urlPrepString($cRow['title']).'" id="colTitle'.$cRow['id'].'" class="'.($scType=='Collection' && ($c==$cRow['id']||$c==urlPrepString($cRow['title']))?' shopCatItemLive':'').'">'.$cRow['title'].'</a>';
	}
	if($collectionLinks){ #show collection links if found ?>
		<?php if($_SESSION['masterPrefs']['shopColTitle']){ ?><div class="shopCatsGroup"><?php print $_SESSION['masterPrefs']['shopColTitle']; ?></div><?php } ?>
		 <div class="shopCatsItems"><?php print $collectionLinks; ?></div><?php
	}
} 
//show shopSubCatGroups
if(/*!$sItem && */$_SESSION['masterPrefs']['shopSubCats'] && $_SESSION['masterPrefs']['shopSubCatGroups'] && $_SESSION['masterPrefs']['showSubCatGroupsNav'] && $_SESSION['masterPrefs']['showSubCatGroupsNav']!='none'){
	$multiSubCatTitle="";
	//ONLY show the current subcategory groups IF we're NOT hiding subcats, OR a top level admin generated category is present
	if($subCatGroups && ($scType=='Category'||$scType=='CategoryGroup'||$sPresetCat) && (!$_SESSION['masterPrefs']['hideShopSubCats']||!$sPresetCat)){ //sPresetCat is set in index.php
		foreach($subCatGroups as $sbCol => $sbGroup){//error_log('sSubCat: '.$sSubCat.', filterVal: '.$sbGroup['filterVal']);
			#error_log($sbGroup['title'].': '.count($sbGroup['subcatOpts']));
			#if($sbGroup['subcatOpts']){
			if(!$sbGroup['noShow'] && count($sbGroup['subcatOpts'])>1){ //dont bother showing a select list with only ONE option
				if($_SESSION['masterPrefs']['showSubCatGroupsNav']=='select'){
					print '<span class="shopSubcatGroupSelectEnclose"><span class="shopSubcatGroupSelectTitle">'.$sbGroup['title'].':</span><span class="shopSubcatGroupSelectList"><select id="'.$sbCol.'" 
					class="shopSubcatGroupSelect'.($sbGroup['primarySubCat']?" shopSubcatUrlGroup":"").'" onchange="shopSubcatGroupFilter('.($sbGroup['primarySubCat']?1:0).');">';
					print '<option value=""> All </option>';
					if($sbGroup['subcatOpts']){
						if(!$sbGroup['subcatOptsNoSort']){natsort($sbGroup['subcatOpts']);}
						foreach($sbGroup['subcatOpts'] as $subGrpVal){//error_log($sbGroup['filterVal'].': '.$subGrpVal);
							$liveSubCatVal=$sbGroup['filterVal']==$subGrpVal||$sSubCat==$subGrpVal?1:0;
							print '<option value="'.urlPrepString($subGrpVal).'"'.($liveSubCatVal?' selected':'').'>'.$subGrpVal.'</option>';
							if($liveSubCatVal){$multiSubCatTitle.=($multiSubCatTitle?' &#x203a; ':'').$subGrpVal;} //this title may be used on a page where no primary subCat was selected, but a lower subCat was
						}
					}
					print '</select><input type="hidden" id="'.$sbCol.'_lookupURL" value="'.$sbGroup['lookupURL'].'" /></span></span>';
				}
				//elseif($_SESSION['masterPrefs']['showSubCatGroupsNav']=='list'){ ### CODE ### }
			}
		}
	}
}

$catsHTML=ob_get_clean();
//output category HTML if available
if($catsHTML){ ?>
<div id="shopCatsDiv">
	<div id="shopCatsDivContent">
		<?php print $catsHTML; ?>
    </div>
</div>
<?php }else{ //insert a spacer placeholder if needed ?>
<div id="shopNoCatsDiv"></div>
<?php }
if($_SESSION['masterPrefs']['shopNavType']=='vert'||!empty($shopCatNavFixed)){ #add shop nav static display code if nav is shown in the sidebar ?>
<script type="text/javascript">
	$("#shopCatsDivContent").click(function(event){event.stopPropagation();});
	<?php if(!isMobileDevice() && !isTabletDevice()){ ob_start(); #this doesnt work well on mobile browsers -- AND is BAD if there are more categories than fit on the screen - you'll never see the lower ones! ?>
		//$(document).ready(function(){
			//alert($(window).height()+','+($("#shopCatsDiv").height()+50));
			if(($("#shopCatsDiv").height()+50)<$(window).height()){ //ONLY allow the nav to have a fixed position IF the window is taller than the nav
				//function to keep the category menu onscreen
				$.fn.followTo = function(pad){
					var $this = this;
					var offset=$("#shopCatsDiv").offset();
					var origTop=$("#shopCatsDiv").css('top');
					//alert(origTop+', '+offset.top);
					$(window).scroll(function(e){ 
						if($(window).scrollTop() <= offset.top-pad){
							$this.css({
								position: 'relative',
								top:origTop
							});
						}else{
							$this.css({
								position: 'fixed',
								top:pad
							});
						}
					});
				};
				//assign the menu positioning to the show category nav
				$('#shopCatsDivContent').followTo(10);
			}
		//});
    <?php $onLoadJS.="\n".ob_get_clean(); } ?>
</script>
<?php } ?>
