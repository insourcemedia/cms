<?php 
$pgTitle="Site Search";
$keywords="";
$description="";
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//clean possible sent variables (but DONT escape)
#error_log($_REQUEST['st']);
$varList=array('st');
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);}
$st=trim($st);
$searchLayout=customVarSetup('searchLayout')??''; //added for TLI and Redeemer

### START MASGUTOVA ALTS - KEEP DIRECT ACCESS TO ADMIN VIDEOS ###
if(!empty($GLOBALS['masSite']) && $st){//next check to see if this is an assessment video access code - if it is, list all assessment videos associated with this code
	$avlQ="SELECT `id` FROM `admin_media` WHERE `pswd`!='' AND `pswd`='".escapeString($st)."' LIMIT 1";
   if(processDB('queryRowCt',$avlQ)>0){header("Location: ".siteHostURL().'/avl?'.urlencode(base64_encode($st))); exit;}
}
### END MASGUTOVA ALTS ###

//reset search variables and retrieve table searchOps and assetOps information
$matches=array();$matchCt=0; $searchOpts=accessData('searchOptions'); $assetOpts=accessData('assetOptions');
//tokenize the search string
$stOpts=explode(" ",$st); $stStr="";
foreach($stOpts as $stOpt){$stStr.=($stStr?' AND':'')." `#TABLE#` LIKE '%".escapeString($stOpt)."%'";}

//check all indicated tables for search matches
foreach($searchOpts as $cTable => $cData){
   $matches[$cTable]=array();
   for($i=0;$i<count($cData[5]);$i++){
      if(accessData('whiteLabelSite') && $cTable!='_estore_items'){continue;}//JSD - only show store items on white label site
      if(table_exists($cTable) && (!$cData[6] || @$_SESSION['usract']['id'])){ #error_log('check '.$cTable);
         //first check to see if this table has an associated page - if so, and the page is NOT approved, skip this table
         $curTblOK=1; @$pgCkTbl=accessData('pageTableCheck',$cTable);
         if($cTable=='_estore_collections'||$cTable=='_estore_items'){$pgCkTbl='estore';}
         @$pgCk=processDB('query',"SELECT `approved` FROM `_page_setup` WHERE `lookupURL`='".($pgCkTbl?$pgCkTbl:$cTable)."' LIMIT 1");
         if(processDB('rowCt',$pgCk)>0){$pgCk=processDB('assoc',$pgCk);if($pgCk['approved']!=1){$curTblOK=0;}}
         #error_log("SELECT `approved` FROM `_page_setup` WHERE `lookupURL`='".($pgCkTbl?$pgCkTbl:$cTable)."' LIMIT 1");
         if($curTblOK){
            //check for an alternate DB connection for the current table
            $altDbOpen=accessData('altTableDbCheck','connect',$cTable);
            //check the specified column for the provided search text
            $qStr="SELECT * FROM `".$cTable."` WHERE (".str_replace("#TABLE#",$cData[5][$i],$stStr).")";
            //only show approved records if requested
            $qStr.=$cData[0]?" AND `approved`='1'":"";
            //dont show login required records unless the user is logged in - use the custom column name if provided (default to 'restricted' if cData[1] is an integer)
            $qStr.=$cData[1]&&!@$_SESSION['usract']['id']?" AND `".(intval($cData[1])==0?$cData[1]:"loginReq")."`!='1'":"";
            //only show records that have assoc pages
            $qStr.=$cData[2]?" AND `assocPages`!=''":"";
            //if a hardcoded filter string was provided, add it here
            if($cData[7]){$qStr.=" AND ".$cData[7];}
            //only show store items that are currently visible in the store
            $qStr.=$cTable=='_estore_collections'||$cTable=='_estore_items'?" AND `storeShow`='1' AND `myimg_main`!=''":"";
            //if store items require user login to be visible, add that filter here
            $qStr.=$cTable=='_estore_items'&&$_SESSION['masterPrefs']['usrAcctReqForViewing']&&!$_SESSION['usract']['id']?" AND `userAcctReq`!='1'":"";
            $qStr.=$cTable=='_estore_items'&&$_SESSION['masterPrefs']['	memAcctReqForViewing']&&!$_SESSION['usract']['memStoreAccess']?" AND `memAcctReq`!='1'":"";
            //if store items are tracking inventory, do not show item unless some inventory is available
            $qStr.=$cTable=='_estore_items'&&$_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showSoldOut']!='yes'?
            " AND (_estore_items.inventory>'".($_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):0)."' OR `itemType`!='physical')":"";
            //if store items are single categorized, only show if category is published
            if($cTable=='_estore_items'&&$_SESSION['sitePanels']['_estore_items']['categorized']&&!$_SESSION['sitePanels']['_estore_items']['multiCats']){
               $pubCats=processDB('queryAssoc',"SELECT GROUP_CONCAT(`id`) AS pubIDs FROM `_categories` WHERE `group`='_estore_items' AND `approved`='1'");
               $qStr.=" AND _estore_items.category IN (".$pubCats['pubIDs'].")";
            }
            //order by provided column
            $qStr.=" ORDER BY `".$cData[3]."` ".(stripos($cData[3],'date')!==false||$cData[3]=='dispOrder'?"DESC":"ASC");
            if(function_exists('searchCustomQry')){$qStr=searchCustomQry($qStr,$cTable);} //5-20-24 added for JSD White Label mods
            $res=processDB('query',$qStr);
            if(processDB('rowCt',$res)>0){
               while($row=processDB('assoc',$res)){
                  #exclude any records that have the showInThread option and are set to NOT threadShow
                  if(is_array($_SESSION['sitePanels'][$cTable]) && $_SESSION['sitePanels'][$cTable]['showInThread'] && !$row['threadShow']){continue;}
                  #create a new match array - keep the entire row for estore items
                  $newMatch=$cTable=='_estore_items'?$row:array('id'=>$row['id'],'action'=>isset($row['action'])?$row['action']:'');
                  #if we are checking the assocPages column, add the assocPages value to the saved data
                  if($cData[2]){
                     $fArea=explode('~',$row['assocPages']);
                     $fArea=explode('|',$fArea[0]);
                     $newMatch['assocPage']=$fArea[1];
                     #error_log('assocPage='.$newMatch['assocPage']);
                  }
                  #add all other check columns
                  for($ii=0;$ii<count($cData[5]);$ii++){$newMatch[$cData[5][$ii]]=$row[$cData[5][$ii]];}
                  #add the page link for non-store pages
                  if($cTable!='_estore_items'){$newMatch['pageLink']=prepActionLink(($newMatch['action']?$newMatch['id']:0),($newMatch['action']?$newMatch['action']:$assetOpts[$cTable]['sgl'].'|'.$newMatch['id'].'|'.$cTable),"href");}
                  #only add this new entry if it doesnt already exist
                  if(!in_array($newMatch,$matches[$cTable])){$matches[$cTable][]=$newMatch;$matchCt++;}
               }
            }
            //reconnect to site DB if needed
            if($altDbOpen){connectDB();$altDbOpen=0;}
         }
      }
   }
}
ob_start();
if($searchLayout=='splitpage'){ //TLI & Redeemer ?>
   <div id="searchResultsContainer" class="split-static-container">
      <div class="split-static-slides">
         <div class="split-static-slides-inner">
               <div class="pad3">
                  <div class="site-search-content">
                     <form action="/search" name="searchPgForm" id="searchPgForm" method="post" onsubmit="return runSearch('searchPgForm','searchPg');">
                        <input type="hidden" name="searchPgDef" id="searchPgDef" value="Search" />
                        <input type="text" name="st" id="searchPg" value="<?php print $st?$st:'Search'; ?>" class="site-search-input<?php print $st?' site-search-usr-txt':''; ?>"
                        onfocus="if($(this).val()==$('#searchPgDef').val()){$(this).val('');}$(this).addClass('site-search-usr-txt');" 
                        onblur="if($(this).val()==''){$(this).val($('#searchPgDef').val()).removeClass('site-search-usr-txt');}" /><img src="/_images/site/go-arrow@2x.png" 
                        class="site-search-go" onclick="runSearch('searchPgForm','searchPg');" alt="search-go" width="30" height="30" />
                        <!--<a href="javascript:void(0);" onclick="runSearch('searchForm','searchPg'););"><span></span></a>-->
                     </form>
                  </div>
               </div>
         </div>
      </div>
      <div class="split-static-content">
         <div id="searchResultsDiv" class="pad-sides3 pad-top-bottom2">
<?php }else{
   print '<div id="searchResultsDiv">';
   //default to title being hidden, add h1#searchResultsTitle{display:block!important;} to search.css to use this title (if current site doesn't have page titling setup in header.php)
   print '<h1 id="searchResultsTitle" style="display:none;">'.($st?'Search Results: <span class="searchStringTitle">'.$st.'</span>':'Site Search').'</h1>'; 
   if(!$st){ ?>
      <form action="/search" name="searchPgForm" id="searchPgForm" method="post" onsubmit="return runSearch('searchPgForm','searchPg');">
         <input type="hidden" name="searchPgDef" id="searchPgDef" value="search for ..." />
         <input type="text" name="st" id="searchPg" value="search for ..." onfocus="$(this).val('');" /><a 
         href="javascript:void(0);" onclick="runSearch('searchPgForm','searchPg');" class="cssBtn1 cssBtnInline" id="searchPageBtn">Search &#x00bb;</a>
      </form>
   <?php } 
}
if($st){
	//if no results were found - alert the user, otherwise output the results
	if($matchCt==0){
		print '<div id="searchResNone">Sorry, no matching results found.</div>';
		print $searchFm;
	}else{
      print '<h3 id="searchResCountTitle">'.$matchCt.' RESULTS FOUND</h3>';
		print '<div id="searchResultsDivInner">';
		//setup any additional or alternate match information for retrieved records
      $sInc=0;
		foreach($matches as $mArea=>$mData){
			if(count($mData)>0){$sInc++; #$sInc=1;
            if($searchLayout=='splitpage'){
               print "\n".'<a id="i'.$sInc.'"></a>
               <div id="encloseDiv_i'.$sInc.'" class="divEnclose'.($sInc==count($matches)?' divLastItem':'').'">
               <div id="groupDiv_i'.$sInc.'" class="divGroup"'.(!$noCollapse?' onclick="'."updateDivGroup('i".$sInc."','',0,1,1,1);".'"':'').'>';
               if(!$noCollapse){
                  print '<img id="divTogSign_i'.$sInc.'" src="/_images/site/div_closed.png" alt="Open Item" class="divTitleToggle mouseTogOpacity" />';
               }
               print '<h4 class="searchResGroupTitle divTitle">'.$searchOpts[$mArea][4].'<span>&nbsp; /&nbsp;&nbsp;'.count($mData).'</span></h4><div style="clear:both;"></div></div>
               <div id="contDiv_i'.$sInc.'" class="divContent" style="display:'.(!$noCollapse?'none':'block').';">
               <div class="divContentContainer">';
            }else{
               print '<h3 class="searchResGroup">'.$searchOpts[$mArea][4].'</h3>
               <div class="searchResGroupList">'."\n";
            }
				//setup estore items as they appear in the estore thumbnails page
				if($mArea=='_estore_items'){
            	require('estore-item-preview.php');
               $pBreak=$_SESSION['masterPrefs']['itemsPerRow']; $usedCats=array(); $thumbRows=0; $thumbsTotal=0; $mainFeatureUsed=0; $pInc=1;
               print '<div id="shopContent"><div id="shopItemsDiv"><div id="shopItemsDivInner">';
               foreach($mData as $sRow){require('estore-content-thumbs.php');}
               print '<div style="clear:both;"></div></div></div></div>';
				}else{
					foreach($mData as $match){
						//add divider if needed and prep the result item link
						print ($sInc>1&&$searchLayout!='splitpage'?'<div class="searchResDivider"></div>':'').'<div class="searchResItem">';
						$resLink=$match['pageLink']; #prepActionLink(0,($assetOpts[$mArea]['sgl'].'|'.$match['id'].'|'.$mArea),"href");
						//now create the result display - add a file or image thumbnail if available
						$thumbSrc=""; $thumbType=""; foreach($match as $mKey=>$mVal){if(strpos($mKey,'libimg')!==false||strpos($mKey,'libfile')!==false||strpos($mKey,'myimg')!==false||strpos($mKey,'myfile')!==false){$thumbType=$mKey; $thumbSrc=$mVal; break;}}
						if($thumbSrc && file_exists($_SERVER['DOCUMENT_ROOT'].$thumbSrc)){
							$dispSize=strpos('myfile_1 libfile_1',$thumbType)!==false?24:60; //error_log($dispSize);
							$imgData=imageOutput(array('outputFolder'=>'searchThumb','mediaImg'=>1,'src'=>$thumbSrc,'format'=>'jpg','dispW'=>$dispSize,'dispH'=>$dispSize,'maxW'=>$dispSize,'maxH'=>$dispSize,'output'=>"array",'cropToW'=>1,'cropToH'=>1));
							print '<div class="searchResImg" style="padding-top:'.round(($dispSize-$imgData[2])/2).'px;"><a href="'.$resLink.'"><img src="'.$imgData[3].'" width="'.$imgData[1].'" height="'.$imgData[2].'" alt="search thumbnail" style="display:block;" /></a></div>';
						}
						$resTitle=""; 
						if(strpos($assetOpts[$mArea]['titleCol'],',')!==false){//error_log('multi');
							$resTitleCols=explode(',',$assetOpts[$mArea]['titleCol']);
							foreach($resTitleCols as $resTitleCol){//error_log($resTitleCol.','.$match[$resTitleCol]);
								if($match[$resTitleCol]){$resTitle.=($resTitle!=""?" ":"").$match[$resTitleCol];}
							}
						}else{
							$resTitle=$match[$assetOpts[$mArea]['titleCol']];
						}
						print '<div '.($thumbSrc?'style="padding-top:'.(strpos('myfile_1 libfile_1',$thumbType)!==false?4:18).'px;"':'').'><a class="searchResLink" href="'.$resLink.'"><span><!--&#x203a;-->&#9656; </span>'.$resTitle.'</a></div>'; 
						print '<div style="clear:both;"></div></div>';
						$sInc++;
					}
				}
				print '</div><div style="clear:both;"></div>';
            if($searchLayout=='splitpage'){print '</div></div>';
               //add div mouseenter/leave functions
               if(!$noCollapse){
                  print '<script type="text/javascript">
                  $("#encloseDiv_i'.$sInc.'").mouseenter(function(){$(this).addClass("encloseDivRoll");});
                  $("#encloseDiv_i'.$sInc.'").mouseleave(function(){$(this).removeClass("encloseDivRoll");});
                  $("#groupDiv_i'.$sInc.'").mouseenter(function(){$(this).addClass("groupDivRoll");});
                  $("#groupDiv_i'.$sInc.'").mouseleave(function(){$(this).removeClass("groupDivRoll");});
                  </script>';
               }
            }
			}
		}
		print '</div>';
	}
}

if($searchLayout=='splitpage'){print '</div></div></div>';}
else{
   print '</div><div style="clear:both;padding:6px;"></div>';
   $pData=array('title'=>$st?'Search Results: <span class="searchStringTitle">'.$st.'</span>':'Site Search');
}
$searchHTML=ob_get_clean();

require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/header.php");
print $searchHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/footer.php"); 
?>