<?php
//NAV ARRAY BUILD FUNCTION - create nav array from _page_setup database to feed various navigation setup functions
function setupNavArray($sitemap="",$includeHidden=0,$navDispCol=""){ //$navDispCol argument = some column name that controls page records to use - setup for zubaz.com
	global $navArray, $rawNavData, $navReversed, $depthTrack, $pDepth, $prevDepth, $mostRecentMod;
	$navArray=array(); $rawNavData=array(); $depthTrack=array(); $standAlonePgs=array(); $prevDepth=0; $curTop=""; $hideDepth=0;
	$includeHidden=$includeHidden||$GLOBALS['includeHiddenNav']||($sitemap&&accessData('structure','showNavHiddenInSitemap'))?1:0; //determine whether or not to include hidden nav items for display
	if(accessData('structure','saveRawNavData')){$rawNavData['_sitemap']=array('approved'=>1,'title'=>'Sitemap','pgAction'=>'/sitemap');} //add the sitemap to the raw nav data if populating that array
	//create nav array from the _page_setup data
	$altDbOpen=accessData('altTableDbCheck','connect','_page_setup');
	$res=processDB('query',"SELECT * FROM `_page_setup` WHERE `pageOrder`!='' AND `tmpPg`!='1'".($navDispCol?" AND `".$navDispCol."`='1'":"").(!empty($_SESSION['sitePanels']['_page_setup']['noSitemapOpt'])?" AND `noSitemap`!=1":"")." ORDER BY `pageOrder`+0 ASC");
	while($row=processDB('assoc',$res)){
		//setup item variables
		if($row['tStamp']>$mostRecentMod){$mostRecentMod=$row['tStamp'];}
		$p=processOrderPos($row['pageOrder'],'decode',1); $pDepth=empty($p)?1:count($p);
		//prepActionLink($rID=0,$action="",$ret="",$title="",$ignoreAltRef=0,$catURL="",$titleIsLookupURL=0,$retPageURL=0)
		$pgAction=$row['homePg']?'/':($row['noNavAction']?'#':prepActionLink($row['id'],$row['action'],'href',$row['title'],0,'','',($sitemap?1:0))); #error_log('pgAction='.$pgAction);
		#$navTitle=$row['navTitle']?$row['navTitle']:$row['title'];
		$navTitle=($row['navTitleTablet']?'<span class="hide959">':'').($row['navTitle']?$row['navTitle']:$row['title']).($row['navTitleTablet']?'</span><span class="show959">'.$row['navTitleTablet'].'</span>':'');
		$target=$row['target']?$row['target']:'_self';
		
		//add this page to the raw nav data if requested - needed in some cases for use in other places // 3-30-26 - ALWAYS save this data for other possible uses
		/*if(accessData('structure','saveRawNavData')){*/$rawNavData['_'.$row['id']]=$row;$rawNavData['_'.$row['id']]['pgAction']=$pgAction;//}
		//set a session variable to note whether or not a store is live - used to control extra store options in header
		if($row['lookupURL']=='estore'||$row['pageURL']=='estore'){$_SESSION['estoreLive']=$row['approved'];}
			
		if(!$row['homePg']  || accessData('structure','homeInNav')){
			//if the current item is a stand alone page, put it in the stand alone section of the navArray - UNLESS it is unapproved OR is password protected
			//NOTE that we assume password protected pages that are part of the visible site tree (not nav-hidden) should be shown
			if($row['pageOrder']=='STAND ALONE'){if($row['approved'] && !$row['pswdAccess']){
				if(count($standAlonePgs)==0){$standAlonePgs=array(0,0,'Other Pages','#','_self',0,'Other Pages',0);}
				$standAlonePgs[]=array($navTitle,$pgAction,$target,$row['id'],$row['title'],$row['tStamp']);}
			}else{
				//if the current item is either not published, or not shown in the nav, then exclude it and any sub-pages under it
				//BUT if hidden levels are instructed to be shown or this is a sitemap then DO include hidden levels, though still NOT unpublished levels
				if($pDepth==1 || $hideDepth==0 || $pDepth<=$hideDepth){
					$hideDepth=(!$row['approved'] || ($row['navHide'] && !$includeHidden/* && !$sitemap*/))?$pDepth:0;
				}
				#error_log('pDepth: '.$pDepth.', hideDepth: '.$hideDepth.' for '.$row['title']);
				//if the current branch or page isnt hidden, add it to the nav array here
				if(!$hideDepth){
					if($pDepth==1){$depthTrack=array();} //reset depthTrack if needed for a new top-level nav item
					//if current page has auto generated pages based on a database tables CATEGORIES, set that up here - NOTE that the current setup page itself will be DROPPED
					if($row['subPgCatsTbl']){ #error_log('setup cat pages for: '.$row['subPgCatsTbl']); #$_SESSION['masterPrefs']['hideSubCats']=='yes' 
						$startDepth=$pDepth; //record current nav depth before auto generating category pages
						$catAtStartDepth=0; //set a variable to track whether a category page has been set at the start depth or not - important for hiding subcats if a top level cat is not yet available
						//select appropriate category records and add other filters if specified - make sure there are records available for these categories - OR we are in navdev mode OR all cats should be shown regardless
						$qString="SELECT DISTINCT _categories.* FROM _categories JOIN ".$row['subPgCatsTbl']." WHERE _categories.approved='1' AND _categories.group='".$row['subPgCatsTbl']."'".
						($_SERVER['QUERY_STRING']=='navdev' || $row['subPgCatsShowEmpty']==1 || $row['subPgCatsShowEmpty']=='all'?"":" AND (".$row['subPgCatsTbl'].".category=_categories.id".
						" OR (".$row['subPgCatsTbl'].".category LIKE CONCAT('%|',_categories.id) OR ".$row['subPgCatsTbl'].".category LIKE CONCAT('%|',_categories.id,'~%'))". //allow for multi-category select records
						($row['subPgCatsShowEmpty']=='top'?" OR _categories.subcat='0'":"").')').
                  (empty($_SESSION['sitePanels'][$row['subPgCatsTbl']]['catToggle'])?'':
                  ($_SESSION['sitePanels'][$row['subPgCatsTbl']]['catToggle']=='Nav Show'||!empty($_SESSION['sitePanels'][$row['subPgCatsTbl']]['catToggleNavShow'])?" AND `toggle`='1'":  //TLR
                  ($_SESSION['sitePanels'][$row['subPgCatsTbl']]['catToggle']=='Nav Hide'||!empty($_SESSION['sitePanels'][$row['subPgCatsTbl']]['catToggleNavHide'])?" AND `toggle`!='1'":''))). //TLR
                  " ORDER BY _categories.dispOrder+0 ASC"; #error_log($qString);
						## SHOULD THE ABOVE QUERY BE CHANGED TO LOOK MORE LIKE THIS?  THIS QUERY IS USED IN THE ESTORE-CATEOGRIES.PHP SCRIPT ##
						#$cRes=processDB('query',"SELECT _categories.* FROM _categories JOIN _estore_items 
						#ON (_estore_items.category=_categories.id OR _estore_items.category LIKE CONCAT('%|',_categories.id) OR _estore_items.category LIKE CONCAT('%|',_categories.id,'~%')) 
						#WHERE _estore_items.approved='1' AND _categories.approved='1' 
						#GROUP BY _categories.title 
						#ORDER BY _categories.dispOrder+0 ASC");
						$tRes=processDB('query',$qString);
						while($tRow=processDB('assoc',$tRes)){ #error_log('cat id='.$tRow['id']);
							if(!$tRow['nonNav']){ //dont add the current category if it is marked as non-nav
								//if the current category is a sub category, display nav one level deeper here
								$prevDepth=$pDepth; $pDepth=$startDepth+($tRow['subcat']?1:0); 
                        if(!$tRow['subcat']){$catAtStartDepth=1;}
                        if(!$tRow['subcat'] && $prevDepth>$pDepth){unset($depthTrack['_'.$prevDepth]);} //7-30-24 make sure to also reset the depthTrack if going back up a nav level for the current category (going from sub to main)
                        #error_log('cat '.$tRow['title'].', depthTrack: ');errorLogArray($depthTrack);
								//only add the current category to the nav if its either a top level category, or a sub that is added AFTER a top level category has already been added
								if($catAtStartDepth){
									//setup current category page URL
									$catLink=$_SESSION['sitePanels'][$row['subPgCatsTbl']]['catLink'];
									$catArea=!$catLink||$catLink==1||$catLink=='curPanel'?'/':$catLink;
									$catPage=$tRow['lookupURL'].($_SESSION['sitePanels'][$row['subPgCatsTbl']]['catLinkSuffix']?'-ct':'');
									$catPgURL=$catArea.$catPage;
									$catTitle=explode('_',$tRow['title'],2); $catTitle=$catTitle[0]; //only show the portion of the category title that appears BEFORE the underscore
									//if the current depth is at the nav root, extra setup here
									if($pDepth==1){
										$curTop=$catPage;
										//top nav array entries are: subnav offset, subnav width, title, action, target, id, pageTitle (which may differ from item title if an alternate nav title was used)
										$navArray[$curTop]=array(0,0,$catTitle,$catPgURL,'_self',$row['id'].'_'.$tRow['id'],$catTitle,$row['tStamp']);
									}else{ 
										//if there is no predefined category area value, add the $curTop as the area (this may be a parent category OR a content page area)
										if($catArea=='/'){$catPgURL='/'.$curTop.$catPgURL;}
										//add the category to the nav
										addSubNavItem($curTop,$catTitle,$catPgURL,'_self',$row['id'].'_'.$tRow['id'],$catTitle,$row['tStamp']);
									}
									//add pages under the current category if requested and nav depth allows - THIS ASSUMES dispOrder is AVAILABLE - setup for mnlordlaw.com
									if($row['subPgCatsTblRecs'] && accessData('structure','navDepth')>=$pDepth+1 && ($sitemap || $tRow['toggle2']!=1)){ //toggle2 controls whether or not to show the subpages under the current category in the nav
										$cpRes=processDB('query',"SELECT * FROM `".$row['subPgCatsTbl']."` WHERE (`category`='".$tRow['id']."' OR `category` LIKE '%|".$tRow['id']."' OR `category` LIKE '%|".$tRow['id']."~%') AND `approved`='1' ORDER BY `dispOrder`+0 ASC");
										if(processDB('rowCt',$cpRes)>0){
											$prevDepth+=1; $pDepth+=1;
											while($cpRow=processDB('assoc',$cpRes)){
												$cpURL=prepActionLink($cpRow['id'],$cpRow['action'],"href",($cpRow['title']?$cpRow['title']:'')); 
												if($cpURL!=$catPgURL){ //only add the category subpage if it has a different URL from the category - setup for Lord + Heinlein
													addSubNavItem($curTop,($cpRow['navTitle']?$cpRow['navTitle']:$cpRow['title']),$cpURL,'_self',$cpRow['id'],$cpRow['title'],$cpRow['tStamp']);
												}
											}
											unset($depthTrack['_'.$pDepth]);
											$pDepth-=1; $prevDepth-=1;
										}
									}
								}
							}
						}
						$pDepth=$startDepth; //reset depth to pre-category autopages level
					//if $pDepth==1, start a new top level nav entry and reset the depthTrack array
					}elseif($pDepth==1 && !$row['curPgTbl']){
						$curTop=$row['lookupURL']?$row['lookupURL']:urlPrepString($row['pageURL']?$row['pageURL']:$row['title']); #error_log('curtop: '.$curTop.' for lookup url: '.$row['lookupURL']);
						$prefs=explode(',',$row['prefs']);
						//top nav array entries are: subnav offset, subnav width, title, action, target, id, pageTitle (which may differ from item title if an alternate nav title was used)
						$navArray[$curTop]=array(intval($prefs[0]),intval($prefs[1]),$navTitle,$pgAction,$target,$row['id'],$row['title'],$row['tStamp']);
					//otherwise add normally
					}elseif(!$row['curPgTbl']){
						addSubNavItem($curTop,$navTitle,$pgAction,$target,$row['id'],$row['title'],$row['tStamp']);
					}
					//if the current page has auto generated subpages based on a database table, set that up here - NOTE that only tables with asset options will have been used
					### adapted from the _input_prep script asset linking code ###
					if($row['curPgTbl'] || $row['subPgTbl']/* && $sitemap!='xml'*/){#error_log('auto subpages');
						if($row['subPgTbl']){$pDepth+=1;} #sitePanelSetup(); - done in _setup.php now
						$curTbl=$row['curPgTbl']?$row['curPgTbl']:$row['subPgTbl'];
						$curOpt=$_SESSION['sitePanels'][$curTbl]['assetOps'];
						$qString="SELECT `id`,`tStamp`,`".str_replace(',','`,`',$curOpt['titleCol'])."`";
						$qString.=" FROM `".$curTbl."` WHERE `approved`='1' AND `".str_replace(',',"`!='' AND `",($curOpt['sortCol']&&!$curOpt['noDispOrder'])?$curOpt['sortCol']:$curOpt['titleCol'])."`!=''"; 
						//setup media type check for media and file lists when searching the _media_uploads table
						if($curTable=='_media_uploads'){$qString.=" AND `isMedia`='".($curOpt['plr']=='media'?'1':'0')."'";}
						//if $curOpt['pgActionReq']==1, then the current item MUST be have a page type action to be included in the select list
						if($curOpt['pgActionReq']==1){$qString.=" AND (`action` LIKE 'html|%' OR `action` LIKE 'mixed|%' OR `action` LIKE 'alias|%' OR `action` LIKE 'preset|%')";}
						//if other filters have been specified, follow them here - #TIME# and HTML decode added for BFC
						if($row['subPgFilters']){$qString.=" AND ".str_replace("#TIME#",time(),html_entity_decode($row['subPgFilters']));}
						//setup record ordering
						$qString.=" ORDER BY `".str_replace(',','`,`',($curOpt['sortCol']&&!$curOpt['noDispOrder'])?$curOpt['sortCol']:$curOpt['titleCol'])."` ".($curOpt['sortDir']?$curOpt['sortDir']:'ASC');
						#error_log($qString);
						//search and list found records
						$fRes=processDB('query',$qString);
						while($fRow=processDB('assoc',$fRes)){
							//create the option title - if titleCol has more than one column reference, combine them to create the title
							$optTitle=""; $tCols=explode(',',$curOpt['titleCol']); 
							foreach($tCols as $ctCol){$optTitle.=($optTitle?' ':'').$fRow[$ctCol];}
							$actPfx=$curOpt['actPfx']?$curOpt['actPfx']:$curOpt['sgl'];
							$act=$actPfx.'|'.$fRow['id'].'|'.$curTbl; #error_log($act);
							$ref=$curOpt['altRefType']?$curOpt['altRefType']:"href";
							$cLink=prepActionLink(0,$act,$ref,$fRow[$tCols[0]]);
							//replace the table name with the current parent page name if requested
							if($row['subPgTbl']&&$row['subPgTblUseCurPg']&&$row['lookupURL']){$cLink=str_replace($row['subPgTbl'],$row['lookupURL'],$cLink);}
							//create the nav link to this item
							if($pDepth==1){#error_log('add: '.$optTitle);errorLogArray($depthTrack);
								$navArrKey=strpos($cLink,'/')===0?substr($cLink,1):$cLink;
								$navArray[$navArrKey]=array(0,0,$optTitle,$cLink,'_self',$fRow['id'].'_'.$curTbl,$optTitle,$fRow['tStamp']);
							}else{ 
								addSubNavItem($curTop,$optTitle,$cLink,'_self',$fRow['id'].'_'.$curTbl,$optTitle,$fRow['tStamp']);
							}
						}				
					}
					//set the previous depth variable IF the current branch is not hidden
					if(!$row['subPgCatsTbl']){$prevDepth=$pDepth;} //for subPgCatTbl setups, KEEP the prevDepth set during the sub cat setup above, since it may be 2 levels deeper and needed for depthTrack reset below
				}
			}
		}
	}
	processDB('freeRes',$res);
	//reconnect to site DB if needed
	if($altDbOpen){connectDB();$altDbOpen=0;}
	
	//add stand alone pages to the end of the array
	if(count($standAlonePgs)>0){$navArray['STAND ALONE']=$standAlonePgs;}
	
	//if reverseTopNav==1, we need to reverse the order of the top nav - this happens when the top nav is right aligned
	if(accessData('structure','reverseTopNav')==1 && !$navReversed){$navReversed=1;$navArray=array_reverse($navArray);}
	#errorLogArray($navArray); exit; #print_r($navArray);
}

//function to add individual nav sub-items to the $navArray
function addSubNavItem($curTop,$nvt,$act,$tgt,$rID,$ttl,$stp){ #addSubNavItem($curTop,($cpRow['navTitle']?$cpRow['navTitle']:$cpRow['title']),$cpURL,'_self',$cpRow['id'],$cpRow['title'],$cpRow['tStamp']);
	global $navArray, $depthTrack, $pDepth, $prevDepth;
	global $page, $urlPage; #$page=$urlPage;
	if($pData['navDispArea']){$area=$pData['navDispArea'];}else{global $area;} #global $area, $urlArea; #$area=$urlArea;
	
	//if the current item is a hash value action, and we are currently on the page for these hash values, then convert the URL to a javascript hash action - this hash function will handle 
	if(strpos($act,'/'.$page)!==false && strpos($act,'#')!==false && strpos($act,'#')!==strlen($act)-1){ 
		#error_log($page.', '.$act);
		$act=explode('#',$act); $act=explode('.',$act[1]); $hashArgs="['#".$act[0]."'"; for($i=1;$i<count($act);$i++){$hashArgs.=",'".$act[$i]."'";} $hashArgs.="]";
		$act="javascript:processHashAction(".$hashArgs.",0);";
	}
	//if pDepth<previous page pDepth, remove any depthTrack counts downline from the depth
	if($pDepth<$prevDepth){for($i=$prevDepth;$i>$pDepth;$i--){unset($depthTrack['_'.$i]);}}
	//add current subpage data - subnav array entries are: title, action, target, id, title, tStamp
	$depthTrack['_'.$pDepth]=$depthTrack['_'.$pDepth]?($depthTrack['_'.$pDepth]+1):($pDepth==2?8:6);
	#$evalStr="\$navArray[\$curTop]"; for($i=2;$i<=$pDepth;$i++){$evalStr.='['.$depthTrack['_'.$i].']';}
	#eval($evalStr."=array(\$nvt,\$act,\$tgt,\$rID,\$ttl,\$stp);"); 
   //12-18-26 updated to remove eval() usage
   if(!isset($navArray[$curTop])){$navArray[$curTop]=[];}
   //1. Point a reference directly to the original array
   $curNavItm = &$navArray[$curTop];
   //2. Walk down each key by reference
   for($i=2;$i<=$pDepth;$i++){
      if(!isset($curNavItm[$depthTrack['_'.$i]])){$curNavItm[$depthTrack['_'.$i]]=[];}
      $curNavItm = &$curNavItm[$depthTrack['_'.$i]];
   }
   //3. Update the final target location (permanently updates $data)
   $curNavItm = array($nvt,$act,$tgt,$rID,$ttl,$stp);
   //4. Always unset the reference afterward so future loops don't accidentally overwrite $data
   unset($curNavItm);
}


//HTML NAV SETUP HELPER FUNCTIONS
//function to stylize page level nav item if live
function livePageCk($itemData){ 
	global $pPageTitle, $pNavTitle, $pNavAction, $pNavNoHilight, $reqVars, $pType, $rType, $curRelURLNoVars; #error_log($rType);
	global $page, $urlPage; #$page=$urlPage;
	#error_log($itemData[1].', '.$curRelURLNoVars);
	$liveFound=0; #error_log($page.','.$itemData[1].','.$itemData[3]);
	if($rType=='item'||$pType=='item'){ //dealing with an auto subpage, which is not part of the page editor - check for hilight
		#if(/*is_string($itemData[3]) && */$itemData[1]==$curRelURLNoVars){$liveFound=1;} #error_log('live found='.$itemData[1].','.$itemData[3]); 
		if($page==basename(removeExt($itemData[1],1,0)) || (/*is_string($itemData[3]) && */$itemData[1]==$curRelURLNoVars)){$liveFound=1;/*error_log('live page found, page: '.$page.', itemData[1]: '.$itemData[1].', itemData[3]: '.$itemData[3]);*/} 
	}elseif($page==basename(removeExt($itemData[1],1,0)) || $page.'?'.$reqVars['getString']==basename(removeExt($itemData[1],1,0))){ //only set live page values if not already preset (these overrides are currently used in the blog setup)
		//make sure this page is not a crosslink - only hilight the actual pages, NOT page link pages
		##############################################################################################################
		##### STORE THE ACTION DATA IN THE NAV SETUP ARRAY SO THAT WE DONT HAVE TO RE-QUERY THE DATABASE HERE!! ######
		##############################################################################################################
		//if we're allowing crosslinks to be hilighted on this site, setup a dummy check row to allow highlight - but ONLY if there is a complete URL match, including the GET string
		if(accessData('structure','crosslinkNavHilight') && $page.($reqVars['getString']?'?'.$reqVars['getString']:'')==basename(removeExt($itemData[1],1,0))){$ckRow['action']='';}
		else{$ckRow=processDB('queryAssoc',"SELECT `action` FROM `_page_setup` WHERE `id`='".$itemData[3]."' LIMIT 1");}
		if(strpos($ckRow['action'],'page|')===false){$liveFound=1;}
	}
	if($liveFound==1){
		#if(!$pPageTitle){$pPageTitle=$itemData[4];} if(!$pNavTitle){$pNavTitle=$itemData[0];} if(!$pNavAction){$pNavAction=$itemData[1];}  <- SHOULD BE HANDLED IN setupNavItem() FUNCTION
		if(!$pNavNoHilight){return 'sideNavLive';} 
	}
}


//function to populate item link data
function setupItemLink($navArea,$linkData){ 
	if(substr($linkData,0,1)=="#" || substr($linkData,0,1)=="/" || substr($linkData,0,4)=="http" || substr($linkData,0,4)=="java"){
		return $linkData;
	}elseif(substr($linkData,0,6)=="mailto"){ //encode any mailto email addresses
		return stringToDecimals($linkData);
	}else{
	 	return '/'.$navArea.'/'.$linkData;
	}
}


//function to create menu items
function setupNavItem($navArea,$itemData,$itemLoc,$itemCt,$itemLevel,$sitemap=0,$hasSubPgs=0,$mobileNav=0){#error_log('hasSubPgs: '.$hasSubPgs); #error_log($itemData[0].', '.$itemLevel.', '.$itemLoc);
	global $xmlPages, $pData, $rawNavData, $topNavNoHilight;
	global $aPageTitle, $aNavTitle, $aNavAction;
	global $pPageTitle, $pNavTitle, $pNavAction;
	global $page, $urlPage, $sCat; #$page=$urlPage;
	if($pData['navDispArea']){$area=$pData['navDispArea'];}else{global $area;} #global $area, $urlArea; #$area=$urlArea;
	$domainURL='http'.(httpsURL()?'s':'').'://'.(accessData('wwwPrefix')=='required'?'www.':'').$_SERVER['HTTP_HOST'];
	$subnavDivs=!$mobileNav&&accessData('structure','subnavDivs')?1:0; //10-19-20 HODAG - setup Level 2 & 3 desktop nav as nested divs rather than UL lists
	$itemHTML="";
	#error_log('area='.$area.', page='.$page.', navArea='.$navArea.', curURL='.basename(removeExt($itemData[1],1,0)));
	//check for live top level and possibly sub-level pages - setup global live nav values if live nav items are found
	#if(!$sitemap && $itemLevel==1 && ($navArea==(/*$pData['catArea']?$pData['catArea']:*/$area) || ($navArea=='home' && !$area))){error_log('live');$liveNav=1;$aPageTitle=$itemData[4]; $aNavTitle=$itemData[0]; $aNavAction=$itemData[1];}
	//($area=='estore' && $navArea==$sCat) added 10-3-24 TWRP
   if(!$sitemap && $itemLevel==1 && ($navArea==$area || ($area=='estore' && $navArea==$sCat) || ($navArea=='home' && $page=='home'))){$liveNav=1;$aPageTitle=$itemData[4]; $aNavTitle=$itemData[0]; $aNavAction=$itemData[1];}
	elseif(!$sitemap && $itemLevel>1 && $page==basename(removeExt($itemData[1],1,0))){$liveNav=1;$pPageTitle=$itemData[4]; $pNavTitle=$itemData[0]; $pNavAction=$itemData[1];}
	
	//CGA updated 3/23/21 - if this is an xml sitemap item, create the xml entry here and return - ONLY include on-site pages (link begins with '/') and don't include items already found in the $xmlPages array
	if($sitemap=='xml'){
		if(strpos($itemData[1],'/')!==0 || in_array($itemData[1],$xmlPages)){return array('');}
		else{//errorLogArray($itemData);
         $pgImages=[];
         if(!empty($_SESSION['sitePanels']['_page_setup']['sitemapImages']) && !empty($rawNavData['_'.$itemData[3]]['sitemapImages'])){
            $siteMapImages=explode("\n",$rawNavData['_'.$itemData[3]]['sitemapImages']);
            foreach($siteMapImages as $smi){
               $pgImages[]='<image:image><image:loc>'.(strpos($smi,'http')!==false?trim($smi):siteHostURL().'/_uploads/_image_uploads/_source/'.trim($smi)).'</image:loc></image:image>';
            }
         }
			$xmlPages[]=$itemData[1]; $pgURL=$domainURL.setupItemLink($navArea,$itemData[1]); $pgDate=date("Y-m-d",$itemData[5]); $pgPriority=(floatval(.9/$itemLevel)); #$pgPos=$navArea!='STAND ALONE'?
			$pOrderDisp=$rawNavData&&$navArea!='STAND ALONE'?processOrderPos($rawNavData['_'.$itemData[3]]['pageOrder'],'decode'):'';
			if($pOrderDisp){$GLOBALS['curOrderDisp']=$pOrderDisp;}
			if(!$pOrderDisp&&$rawNavData&&$navArea!='STAND ALONE'){$pOrderDisp=$GLOBALS['curOrderDisp'].'.'.($itemLoc-($itemLevel==2?7:5));}
			return array('<url>'.($GLOBALS['sitemapCSV']?'<ttl>'.convertFromHTML($itemData[4],"",1,0,1,1).'</ttl><type>'.($navArea=='STAND ALONE'?'Stand Alone':'Nav Page').'</type><pos>'.$pOrderDisp.'</pos>':'').
			'<loc>'.$pgURL.'</loc>'.implode('',$pgImages).'<lastmod>'.$pgDate.'</lastmod><priority>'.$pgPriority.'</priority></url>'."\n");
		}
	}

	//determine if this is the first and/or last item in its list (only applies to subnav items) - NOTE that level 3 and higher subnavs will start with 6, not 8
	$firstItem=(($itemLevel==2&&$itemLoc==8)||($itemLevel>2&&$itemLoc==6)?1:0); $lastItem=($itemLoc==$itemCt?1:0);
	//add top nav divider if needed
	if($itemLevel==1 && $itemLoc!=1 && !$sitemap){$itemHTML.='<li class="navDivider"></li>';}
	//setup item class and ID values
	$liClass="nav_id_".$itemData[3]." ".$navArea."_".$itemData[3].($hasSubPgs?' navHasSubs':''); 
	$aClass="nav_id_".$itemData[3]." ".$navArea."_".$itemData[3].($hasSubPgs?' navHasSubs':'');
	$liID=""; $aID="";
	//extra styling setup for IPOINT
	if($itemLevel==1 && $rawNavData['_'.$itemData[3]]['navStyle']){
		$liClass.=" navstyle_".strtolower($rawNavData['_'.$itemData[3]]['navStyle']);
		$aClass.=" navstyle_".strtolower($rawNavData['_'.$itemData[3]]['navStyle']);
	}
	// add nav link icon if available - setup for CavCom 3/4/19 - MODIFIED FOR DOG BONE 8/20/21
	$itemIcon=""; $topNavImg="";
   if(!$sitemap && $itemLevel==1 && !empty($rawNavData['_'.$itemData[3]]['myimg_navbtn'])){//add top nav graphics if available - ROSANN K
      $topNavImg='<img src="'.$rawNavData['_'.$itemData[3]]['myimg_navbtn'].'" alt="'.ucfirst($navArea).'" class="topnav_btn_img" id="'.$navArea.'Btn" />';
   }
	if(!$sitemap && $itemLevel==2 && !empty($rawNavData['_'.$itemData[3]]['myimg_navicon'])){
		if($_SESSION['sitePanels']['_page_setup']['navIconUseSrc']){
         $iconData=getimagesize($_SERVER['DOCUMENT_ROOT'].$rawNavData['_'.$itemData[3]]['myimg_navicon']);
			$itemIcon='<img src="'.$rawNavData['_'.$itemData[3]]['myimg_navicon'].'" alt="'.$itemData[0].'" width="'.$iconData[0].'" height="'.$iconData[1].'" class="navIcon" />';
		}else{
			$iconImgSize=$_SESSION['sitePanels']['_page_setup']['navIconImgSize']?$_SESSION['sitePanels']['_page_setup']['navIconImgSize']:60;
			$iconDispSize=$_SESSION['sitePanels']['_page_setup']['navIconDispSize']?$_SESSION['sitePanels']['_page_setup']['navIconDispSize']:30;
			$itemIcon=imageOutput(array('src'=>$rawNavData['_'.$itemData[3]]['myimg_navicon'],'output'=>'img','outputFolder'=>'nav','format'=>'png','noEnlarge'=>0,'alt'=>$itemData[0],'class'=>'navIcon',
			'maxW'=>$iconImgSize,'maxH'=>$iconImgSize,'dispW'=>$iconDispSize,'dispH'=>$iconDispSize,'fillToSize'=>1,'cropToW'=>0,'cropToH'=>0));
		}
		$aClass.=" navIcon_a";//also add navIcon class to enclosing anchor tag for css styling - 8/20/21
	}
	if($sitemap && $itemLevel==1){$aClass='bold';}
	if(!$sitemap && $itemLevel==1){$liClass.=' topnav_li topnav_'.$navArea; $aClass.=' topnav_a'; $liID='topnav_'.$navArea; $aID='topnav_a_'.$navArea;}
	if(!$sitemap && $itemLevel>1){$liClass.=' subnav_li subnav_'.$navArea; $aClass.=' subnav_a'; $liID='subnav_'.$navArea.'_'.$itemData[3]/*$itemLoc*/; $aID='subnav_a_'.$navArea.'_'.$itemData[3]/*$itemLoc*/;}
	if(!$sitemap && $liveNav && !$topNavNoHilight){$liClass.=' live'.($itemLevel>1?'Sub':'').'Nav'; $aClass.=' live'.($itemLevel>1?'Sub':'').'Nav';}
	if($rawNavData['_'.$itemData[3]]['navBuffer']==1){$liClass.=' navBuffer';}
	//add opening list item tag with class and ID if available
	$itemHTML.=($itemLevel>1 && $subnavDivs?'<div':'<li').($liClass?' class="'.$liClass.'"':'').($liID?' id="'.$liID.'"':'').'>';
	//add opening anchor tag with class and ID if available
	$itemHTML.='<a'.($aClass?' class="'.$aClass.'"':'').($aID?' id="'.$aID.'"':'');
   //WINNING EDGE - modify nav color if requested
	if($itemLevel==1 && !$sitemap && $rawNavData['_'.$itemData[3]]['navColor']){$itemHTML.=' style="color:#'.$rawNavData['_'.$itemData[3]]['navColor'].';"';}
	//add the nav link - either a specific action, or use the navArea in conjunction with the link data to link to a static page
	$itemHTML.=' href="'.setupItemLink($navArea,$itemData[1]).'"';
	//add link target - hash links will always have a _self target, sitemap links will replace _self with _top, otherwise use whatever target was supplied
	$itemHTML.=' target="'.(substr($itemData[1],0,1)=="#"?'_self':(($sitemap && $itemData[2]=="_self")?"_top":$itemData[2])).'"';
    //close the opening anchor tag
	$itemHTML.='>';

	//10-19-20 add the navSubhead if available AND not setting up the mobile nav - added for HODAG
	$navSubhead=$mobileNav?'':$rawNavData['_'.$itemData[3]]['navSubhead'];
	//add nav title, subhead and icon if available
	$itemHTML.=($navSubhead?'<div>':$itemIcon).($topNavImg?$topNavImg:$itemData[0]).($navSubhead?'</div>'.$itemIcon.'<span>'.nl2br(trim($navSubhead)).'</span>':'');

	//close the anchor tag and return this nav item - closing list item tag is applied later, since there may be sub-items within the current list item tag
	return array(/*"\n".*/$itemHTML.'</a>',$liveNav);
}


//MAIN NAV SETUP FUNCTION
function setupNav($sitemap="",$navDispCol="",$mobileNav=0,$retLevelsArray=0,$noMobileSubDivs=0){ #error_log('mobileNav: '.$mobileNav); //retLevelsArray added to return each level as a separate array - setup for ipoint
	global $navArray, $navReversed, $mostRecentMod, $xmlPages, $pData, $rawNavData;
	$subnavDivs=!$mobileNav&&accessData('structure','subnavDivs')?1:0; //10-19-20 HODAG - setup Level 2 & 3 desktop nav as nested divs rather than UL lists
	global $page, $urlPage; #$page=$urlPage;
	if($pData['navDispArea']){$area=$pData['navDispArea'];}else{global $area;} #global $area, $urlArea; #$area=$urlArea;
	$domainURL='http'.(httpsURL()?'s':'').'://'.(accessData('wwwPrefix')=='required'?'www.':'').$_SERVER['HTTP_HOST'];
	$isMobile=isMobileDevice('',1);
	
	//reset local variables
	$navHTML=""; $subHTML=""; $navTopCt=0; $retLevels=array();
	//create the navArray if it doesnt yet exist
	if(!$navArray||$navDispCol){setupNavArray($sitemap,0,$navDispCol);} $navTopTotal=count($navArray)-($navArray['STAND ALONE']?1:0); 
	//if we are creating the sitemap, and the nav is reversed, reverse it back 
	if($sitemap && accessData('structure','reverseTopNav')==1 && $navReversed==1){$navReversed=0;$navArray=array_reverse($navArray);}
	
	//build the main nav - start with homepage if creating sitemap page or xml
	if($sitemap=='pg'){$navHTML.='<ul id="sitemap-list">';if(!accessData('structure','homeInNav')){$navHTML.='<li><a href="/" target="_top" class="bold">Homepage</a></li>';}}
	elseif($sitemap=='xml'){$xmlPages[]='/'; $navHTML.='<url>'.($GLOBALS['sitemapCSV']?'<ttl>Home</ttl><type>Nav Page</type>':'').'<loc>'.$domainURL.'/</loc>'.(!$mostRecentMod?'':'<lastmod>'.date("Y-m-d",$mostRecentMod).'</lastmod>').'<priority>1.0000</priority></url>'."\n";}
	elseif(!$sitemap){$navHTML.="\n".'<ul id="sf-menu-top" class="sf-menu">';}

   //3-17-23 DBH - make sure sitemap output includes ALL nav items, not just the depth marked for site display
   $navDepth=accessData('structure',($sitemap?'navDepth':'navDisplayDepth')); 
	#errorLogArray($navArray);
	//add top and sub nav items
	foreach($navArray as $navArea=>$subNav){
		if($navArea!='STAND ALONE' || ($sitemap && $_SESSION['masterPrefs']['standAloneInSitemap']=='yes')){
			$navTopCt++;
			#error_log($subNav[2].','.$subNav[3].','.$subNav[4].','.$subNav[5].','.$subNav[6].','.$subNav[7]); - //example: Services,/services,_self,20,Services,1461891989
			//if this is a tablet, DO NOT allow top nav items to have their own links IF there is a subnav menu dropdown - move the link into the first dropdown position (so that dropdowns are accessible on tablet devices where normal nav layout is still visible)
			#if($isMobile && (!$mobileNav || $mobileNav=='tabletMenu') && count($subNav)>8 && $subNav[3]!='#'){#error_log('_'.$subNav[5].', '.$rawNavData['_'.$subNav[5]]['action']);#error_log('_'.$subNav[5].', '.$rawNavData['_'.$subNav[5]]['subnavTitleTablet']);
			if(($isMobile || $mobileNav) && count($subNav)>8 && $subNav[3]!='#'){#error_log('_'.$subNav[5].', '.$rawNavData['_'.$subNav[5]]['action']);#error_log('_'.$subNav[5].', '.$rawNavData['_'.$subNav[5]]['subnavTitleTablet']);
				//don't create a link for this top nav item if it is just a site page redirect
				if(!accessData('structure','noAutoMobileTopNavOverview')&&(!$rawNavData||strpos($rawNavData['_'.$subNav[5]]['action'],'site_page|')===false)){//error_log('overview found');
					$subTlt=$rawNavData && $rawNavData['_'.$subNav[5]]['subnavTitleTablet']?$rawNavData['_'.$subNav[5]]['subnavTitleTablet']:'Overview';
					array_splice($subNav,8,0,array(array($subTlt,$subNav[3],$subNav[4],$subNav[5],$subNav[6],$subNav[7])));
				}
				$subNav[4]='_self';$subNav[3]=$mobileNav?"#":"javascript:void(0);";/*11-20-20 - mobileNav will convert # below / using javascript:void(0); will NOT force the page to scroll back to top, so better than hash $subNav[3]="#";*/
			}
			//setup L1 list item
			#error_log('L1 ID: '.$subNav[5]);
			$ni1=setupNavItem($navArea,array($subNav[2],$subNav[3],$subNav[4],$subNav[5],$subNav[6],$subNav[7]),$navTopCt,$navTopTotal,1,$sitemap,(count($subNav)>8?1:0),$mobileNav); $navHTML.=$ni1[0];

			//add L2 items if available
			$navHasL2=0;
			if(count($subNav)>8 && (!$navDepth||$navDepth>1)){
				$sub2HTML=""; $sub2Live=0; $navHasL2=1;
				//setup L2 nav items
				for($i=8;$i<count($subNav);$i++){
					//if this is a tablet, DO NOT allow top nav items to have their own links IF there is a subnav menu dropdown - move the link into the first dropdown position (so that dropdowns are accessible on tablet devices where normal nav layout is still visible)
					#error_log($subNav[$i][3]); #error_log(count($subNav[$i]));
					#if($isMobile && (!$mobileNav || $mobileNav=='tabletMenu') && count($subNav[$i])>6 && $subNav[$i][1]!='#'){
					if(($isMobile || $mobileNav) && count($subNav[$i])>6 && $subNav[$i][1]!='#' && (!$navDepth||$navDepth>2)){
                  if(strpos($rawNavData['_'.$subNav[$i][3]]['action'],'site_page|')===false){ //5-9-23 BCO - only add the overview page if this page has its own content
                     $subTlt=$rawNavData && $rawNavData['_'.$subNav[$i][3]]['subnavTitleTablet']?$rawNavData['_'.$subNav[$i][3]]['subnavTitleTablet']:'Overview';
                     array_splice($subNav[$i],6,0,array(array($subTlt,$subNav[$i][1],$subNav[$i][2],$subNav[$i][3],$subNav[$i][4],$subNav[$i][5])));
                  }
						$subNav[$i][2]='_self';$subNav[$i][1]=$mobileNav?"#":"javascript:void(0);";/*11-20-20 - mobileNav will convert # below / using javascript:void(0); will NOT force the page to scroll back to top, so better than hash $subNav[3]="#";*/
					}
               #errorLogArray($subNav);
					//setup L2 list item
					#error_log('L2 ID: '.$subNav[$i][3]);
					$ni2=setupNavItem($navArea,$subNav[$i],$i,count($subNav)-1,2,$sitemap,(count($subNav[$i])>6?1:0),$mobileNav); $sub2HTML.=$ni2[0];
					if($ni2[1]==1){$sub2Live=1;} //note that an L2 item is live
					//add L3 items if available
					$navHasL3=0;
					if(count($subNav[$i])>6 && (!$navDepth||$navDepth>2)){ #error_log('add L3');
						$sub3HTML=""; $sub3Live=0; $navHasL3=1;
						//setup L3 nav items - include the closing </li> tag immediately here since there is no further subnav
						for($ii=6;$ii<count($subNav[$i]);$ii++){
							#error_log('L3 ID: '.$subNav[$i][$ii][3]);
							$ni3=setupNavItem($navArea,$subNav[$i][$ii],$ii,count($subNav[$i])-1,3,$sitemap,0,$mobileNav); 
							$sub3HTML.=$ni3[0].($sitemap!='xml'?($subnavDivs?'</div>':'</li>'):'');
							if($ni3[1]==1){$sub3Live=1;} //note that an L3 item is live
							#if($retLevelsArray){$retLevels['_'.$subNav[5]]['L3'][]=$ni3[0].($subnavDivs?'</div>':'</li>');}
							if($retLevelsArray){$retLevels['_'.$subNav[5]]['L3']['_'.$subNav[$i][3]][]=$ni3[0].($subnavDivs?'</div>':'</li>');}
						}
                  //5-14-25 PBH - make sure the specifi L2 <li> tag also shows live nav - different from the entire L2 <ul> tag having the subNavL2Live class set below
                  if($sub3Live){
                     $tmp=explode('<li',$sub2HTML);
                     $tmp2=$tmp[count($tmp)-1];
                     $tmp2=explode('class="',$tmp2);
                     $tmp3=explode('"',$tmp2[1]);
                     $tmp3[0].=$tmp3[0]." subNavL2LiveLI";
                     $tmp2[1]=implode('"',$tmp3);
                     $tmp2=implode('class="',$tmp2);
                     $tmp[count($tmp)-1]=$tmp2;
                     $sub2HTML=implode('<li',$tmp);
                  }
						//create the L3 list and add it to the L2 data - either array or HTML string
						$sub3UL=($sitemap!='xml'?"\n".'<!--open L3 '.$navArea.'_'.$subNav[$i][3].'-->'.($subnavDivs?'<div':'<ul').' class="subNavL3'.($ni2[1]==1||$sub3Live?' subNavL3Live':'')/*.' subL3Area_'.$navArea*//*.' nav_parent_id_'.$subNav[$i][3]*/.
						' subnav_ul_'.$navArea.'_'.$subNav[$i][3].'">':'').$sub3HTML.($sitemap!='xml'?($subnavDivs?'</div>':'</ul>').'<!--close L3 '.$navArea.'_'.$subNav[$i][3].'-->':'');
						if($retLevelsArray){$retLevels['_'.$subNav[5]]['L3_UL'].=$sub3UL;}else{$sub2HTML.=$sub3UL;}
						if(!$sitemap && !$retLevelsArray){//also add level 3 indicator to level 2 nav item - make sure NOT to accidentally put it in the L3 space if nav words are repeated there
							$sub2L2HTML=explode('subNavL3 ',$sub2HTML);//keep space after subNavL3 so subNavL3Live isn't also used to split the string - 2-15-22
							$sub2L2HTML[count($sub2L2HTML)-2]=str_replace($subNav[$i][0],'<div class="sf-arrows">'.(!empty(accessData('altNavArrow'))?accessData('altNavArrow'):'&#x203a;').'</div>'.$subNav[$i][0],$sub2L2HTML[count($sub2L2HTML)-2]);
							$sub2HTML=implode('subNavL3 ',$sub2L2HTML);
						} 
					}
					if($sitemap!='xml'){$sub2HTML.=($subnavDivs?'</div>':'</li>');} //close the current level 2 list item 
					#if($retLevelsArray){$retLevels['_'.$subNav[5]]['L2'][]=$ni2[0].($subnavDivs?'</div>':'</li>');}
					if($retLevelsArray){$retLevels['_'.$subNav[5]]['L2']['_'.$subNav[$i][3]]=$ni2[0].($subnavDivs?'</div>':'</li>');}
				}
				//create the L2 list and add it to the L1 data - ALSO add any required offset for this subnav AND specific width if required
				$sub2UL=($sitemap!='xml'?("\n".'<!--open L2 '.$navArea.'-->'.($subnavDivs?'<div':'<ul').' id="subNavL2_'.$navArea.'" '.(!$sitemap?(' class="subNavL2'.($ni1[1]==1||$sub2Live?' subNavL2Live':'').
				' subNavL2_'.$navTopCt.($navTopCt==1?' subNavL2_first':'').($navTopTotal==$navTopCt?' subNavL2_last':'')/*.' nav_parent_id_'.$subNav[5]*/.' subnav_ul_'.$navArea.'_'.$subNav[$i][3].'"'.
				($mobileNav?'':' style="'.($subNav[0]?'margin-left:'.$subNav[0].'px;':'').($subNav[1]?'width:'.$subNav[1].'px;':'').'"')):'').'>'):'').$sub2HTML.($sitemap!='xml'?($subnavDivs?'</div>':'</ul>').'<!--close L2 '.$navArea.'-->':''); 
				if($retLevelsArray){$retLevels['_'.$subNav[5]]['L2_UL'].=$sub2UL;}else{$navHTML.=$sub2UL;}
			}
			if($sitemap!='xml'){$navHTML.='</li>';} //close L1 list item
			if($retLevelsArray){$retLevels['_'.$subNav[5]]['L1']=$ni1[0].'</li>';}
		}
	}
	//add cart to nav if needed
	if(accessData('estoreActive') && accessData('cartType') && accessData('structure','cartInNav') && ($_SESSION['cart']['itemCount']>0 || accessData('structure','cartInNavEmpty')) && !$sitemap){
		$cartHTML='<li id="navCart" class="topnav_li topnav_cart'.(!$_SESSION['cart']['itemCount']&&!$_SESSION['masterPrefs']['shopNavShowEmptyCartCt']?' topnav_cart_no_items':'').
		'" onclick="top.location=\'/estore-cart\'"><a href="/estore-cart" class="topnav_a" id="topnav_a_cart"><span>Cart</span></a><span id="navCartCt" class="cart-item-ct" onclick="top.location.href=\'/estore-cart\'">';
		// CODE HERE SHOULD MATCH etore-cart-content.php CODE
		if($_SESSION['cart']['itemCount']||$_SESSION['masterPrefs']['shopNavShowEmptyCartCt']){ 
			$cartHTML.=' <span id="shopAcctCartCtDivider">'.$_SESSION['masterPrefs']['shopNavCartCtDivider'].'</span> ';
			$cartHTML.=intval($_SESSION['cart']['itemCount']);
			if(!$_SESSION['masterPrefs']['shopNavHideCartCtText']){
            $cartHTML.='<span class="shopAcctCartCtSuffix"> item'.($_SESSION['cart']['itemCount']!=1?'s':'').'</span>';
         }
		}
		$cartHTML.='</span></li>';
		$navHTML.=$cartHTML;
		if($retLevelsArray){$retLevels['_cart']['L1']=$cartHTML;}
	}
	if($sitemap!='xml'){$navHTML.='</ul>';} //close the complete top nav list
	if($retLevelsArray){$retLevels['L1_UL']=$navHTML;}
	
	//add the dynamic presentation of the nav items (skip for sitemap setup)
	if(!$sitemap){
		//setup top nav mouse actions
		foreach($navArray as $navArea=>$subNav){ #error_log($navArea.', '.$area);
			if($navArea!='home'){ //no special styling for home nav link
				if($navArea==$area || ($navArea=='home' && !$area)){#error_log('live nav='.$navArea);
					$aPageTitle=$subNav[6]; $aNavTitle=$subNav[2]; $aNavAction=$subNav[3];
					if(!$mobileNav){$navJS.='$("#topnav_'.$navArea.'").addClass("liveNav");'."\n";}
				}else{
					#$navJS.='$("#topnav_'.$navArea.'").on('mouseenter',function(){$(this).animate({marginTop:-6},100,\'easeOutQuad\');}).on('mouseleave',function(){$(this).animate({marginTop:0},100,\'easeOutQuad\');});'."\n";
				}
			}
		}
		if($navJS){$navHTML.='<script>'.$navJS.'</script>';}
	}
	
	//setup mobile nav specific changes
	if($mobileNav&&!$retLevelsArray){
		$navHTML=str_replace('sf-menu','mobi-menu',str_replace("\n","",$navHTML));
		$navHTML=str_replace("\n","",$navHTML);
		#$navHTML=str_replace('</a><!--open L2','</a><a href="javascript:void(0);" class="mobi-menu-subtoggle mobi-menu-subtoggle-L2" onclick="toggleMobileSubNav($(this),0);">+</a>'.($noMobileSubDivs?'':'<div class="L2-enclose mobi-menu-subenclose">').'<!--open L2',$navHTML);
		#$navHTML=str_replace('</a><!--open L3','</a><a href="javascript:void(0);" class="mobi-menu-subtoggle mobi-menu-subtoggle-L3" onclick="toggleMobileSubNav($(this),0);">+</a>'.($noMobileSubDivs?'':'<div class="L3-enclose mobi-menu-subenclose">').'<!--open L3',$navHTML);
      //12-7-26 - NOPAIN - Google lighthouse/pagespeed suggestion - remove href attribute and add aria role
		$navHTML=str_replace('</a><!--open L2','</a><a role="button" class="mobi-menu-subtoggle mobi-menu-subtoggle-L2" onclick="toggleMobileSubNav($(this),0);">+</a>'.($noMobileSubDivs?'':'<div class="L2-enclose mobi-menu-subenclose">').'<!--open L2',$navHTML);
		$navHTML=str_replace('</a><!--open L3','</a><a role="button" class="mobi-menu-subtoggle mobi-menu-subtoggle-L3" onclick="toggleMobileSubNav($(this),0);">+</a>'.($noMobileSubDivs?'':'<div class="L3-enclose mobi-menu-subenclose">').'<!--open L3',$navHTML);
		$navHTML=str_replace('<!--close L2 ',($noMobileSubDivs?'':'</div>').'<!--close L2 ',$navHTML);
		$navHTML=str_replace('<!--close L3 ',($noMobileSubDivs?'':'</div>').'<!--close L3 ',$navHTML);
		#$navHTML=str_replace('href="#"','href="javascript:void(0);" onclick="toggleMobileSubNav($(this),1);"',$navHTML);
		$navHTML=str_replace('href="#"','role="button" onclick="toggleMobileSubNav($(this),1);"',$navHTML);
		$navHTML=str_replace('id="','id="mobi_',$navHTML);
	}
	//desktop nav specific changes
	if(!$mobileNav&&!$retLevelsArray){
		#$navHTML=str_replace('href="#"','href="javascript:void(0);"',$navHTML);
		$navHTML=str_replace('href="#"','role="button"',$navHTML);
	}
	
	//return the completed nav
	return $retLevelsArray?$retLevels:processContent($navHTML);
}


//SIDENAV SETUP FUNCTION
function setupSidenav($navDispCol=""){
	global $navArray, $navReversed, $rawNavData, $aPageTitle, $pNavTitle, $reqVars, $gRow, $pType, $pData, $rType, $rData, $curRelURLNoVars;
	global $page, $urlPage; if($pData['navDispArea']){$area=$pData['navDispArea'];}else{global $area;} //use appropriate value for local $area variable
	global $parentID, $parentData, $L2parentID, $L3parentID;
	//reset variables
	$snCt=0; $sidenavHTML=''; $sidenavL3HTML=''; $liveNavLevel=0;
	
	//create the navArray if it doesnt yet exist OR if a $navDispCol value was provided
	if(!$navArray||$navDispCol){setupNavArray("",0,$navDispCol);}
	//dont continue if the current $area does not exist in the navArray
	if(!array_key_exists($area,$navArray)){return;}
	//if the nav is reversed, reverse it back 
	if(accessData('structure','reverseTopNav')==1 && $navReversed==1){$navReversed=0;$navArray=array_reverse($navArray);}
	
	//show current area page in sidenav if requested and there are additional subpages available
	if(accessData('structure','areaInSideNav') && count($navArray[$area])>8){
		$sidenavHTML.='<li class="areaInSideNav ftSideNav '.($page==$area/* && $rType!='item'*/?'sideNavLive':'').'"><a href="'.$navArray[$area][3].'" target="'.$navArray[$area][4].'">'.
      (strval(accessData('structure','areaInSideNav'))=='title'?$navArray[$area][2]:'Overview').'</a></li>'."\n";
	}
	
	#error_log($rType.', '.$rData['title']);
	$matchPage=$rType=='item'||$pType=='item'?$urlPage:$page; //urlPage should be set in index.php for category item pages
	
	for($i=8;$i<count($navArray[$area]);$i++){
		$onL3=0; $showL3=0; $snCt++;
		//add any level 3 links if available and not hidden
		if(count($navArray[$area][$i])>6 && !accessData('structure','hideSideNavL3')){
			//if sidenav L3 visibility is set to toggle, then ONLY show L3 if the current the parent L2 page is active, or one of the sibling L3 pages is active
			if(accessData('structure','toggleSideNavL3')||accessData('structure','showSidenavL3Alone')||accessData('structure','separateSideNavL3')){
				if($matchPage==basename($navArray[$area][$i][1])){$showL3=1;}else{
					for($ii=6;$ii<count($navArray[$area][$i]);$ii++){
						#error_log($urlPage.', '.basename($navArray[$area][$i][$ii][1]));
						if($matchPage==basename($navArray[$area][$i][$ii][1])){$showL3=1;break;}
						
					}
				}
			}else{$showL3=1;}
		}
			
		$sidenavHTML.='<li class="'.($snCt==1&&!accessData('structure','areaInSideNav')?'ftSideNav ':'').($showL3&&accessData('structure','toggleSideNavL3')?'sideNavOpenL3 ':'');
		if($liveClass=livePageCk($navArray[$area][$i])){
			$liveNavLevel=2; 
			$sidenavHTML.=$liveClass;
		 	$L2parentID=$parentID=$navArray[$area][5]; 
		}	
		$sidenavHTML.='"><a href="'.setupItemLink($area,$navArray[$area][$i][1]).'"';
		//add link target - hash links will always have a _self target, sitemap links will replace _self with _top, otherwise use whatever target was supplied
		$sidenavHTML.=' target="'.(substr($navArray[$area][$i][1],0,1)=="#"?'_self':$navArray[$area][$i][2]).'"';
		$sidenavHTML.='><!--&#x203a; -->'.$navArray[$area][$i][0].'</a></li>'."\n";
		
		//continue with L3 display if visible
		if($showL3){
			$sidenavL3HTML="";
			for($ii=6;$ii<count($navArray[$area][$i]);$ii++){
				$onL3=1;
				//only add this L3 item if it has a DIFFERENT URL from the parent item OR inclusion in the nav is requested anyway in structure setup
				if(setupItemLink($area,$navArray[$area][$i][1])!=setupItemLink($area,$navArray[$area][$i][$ii][1]) || !empty(accessData('structure','includeDupLinksL3'))){
					$sidenavL3HTML.='<li class="sideNavL3 ';
					if($liveClass=livePageCk($navArray[$area][$i][$ii])){
						$liveNavLevel=3;
						$sidenavL3HTML.=$liveClass;
						$L2parentID=$navArray[$area][5];
						$L3parentID=$parentID=$navArray[$area][$i][3];
					}
					$sidenavL3HTML.='"><a href="'.setupItemLink($area,$navArray[$area][$i][$ii][1]).'"';
					//add link target - hash links will always have a _self target, sitemap links will replace _self with _top, otherwise use whatever target was supplied
					$sidenavL3HTML.=' target="'.(substr($navArray[$area][$i][$ii][1],0,1)=="#"?'_self':$navArray[$area][$i][$ii][2]).'"';
					#$sidenavL3HTML.='>'.(accessData('structure','separateSideNavL3')||accessData('structure','showSidenavL3Alone')?'':'&bull; ').$navArray[$area][$i][$ii][0].'</a></li>'."\n";
					$sidenavL3HTML.='>'.$navArray[$area][$i][$ii][0].'</a></li>'."\n";
				}
			}
			if(!accessData('structure','separateSideNavL3')){$sidenavHTML.=$sidenavL3HTML;}
		}
	}
	
	//if we are showing the L3 sidenav alone, and the live page is a tier 3 page, of an L2 page with L3 subpages,then set the entire sidenav HTML to the L3 nav
	if(accessData('structure','showSidenavL3Alone') && ($liveNavLevel==3 || ($liveNavLevel==2 && $sidenavL3HTML!=""))){$sidenavHTML=$sidenavL3HTML; $sidenavL3HTML="";}
	//if a parent ID exists, setup the parent data - DO NOT store any parent data for the L2 pages
	if($rawNavData && $liveNavLevel>2 && $parentID){$parentData=$rawNavData['_'.$parentID];}
	
	//if any sidenavHTML was generated, complete the setup here
	if($sidenavHTML!=""){
		$sidenavHTML='<ul id="sideNav">'.$sidenavHTML.'</ul>';
		if(accessData('structure','separateSideNavL3') && $sidenavL3HTML){$sidenavHTML.='<ul id="sideNavL3">'.$sidenavL3HTML.'</ul>';}
	}
	
	//return the completed sidenav
	return processContent($sidenavHTML);
}


//FOOTNAV SETUP FUNCTION
function setupFootnav($includeSitemap=0,$navDispCol=""){
	global $navArray, $navReversed, $area, $page;
	$footnavHTML=""; $nCt=0; #$aKeys=array_keys($navArray);
	if(accessData('structure','footerNavDepth')>=1){ //build footer nav if requested
		//if the current site allows nav hiding, BUT the footer is set to included hidden nav items, REBUILD the navArray here to include hidden nav items
		if(accessData('structure','footerIncludeNavHide')==1||$navDispCol){setupNavArray('',1,$navDispCol);}
		//if the nav is reversed, reverse it back 
		if(accessData('structure','reverseTopNav')==1 && $navReversed==1){$navReversed=0;$navArray=array_reverse($navArray);}
		//setup variables for footer nav grouping
		$navGroups=accessData('structure','footerNavGroups'); if(!$navGroups){$navGroups=array();} $groupCt=0;
		//build the footernav - showing L1 top, L2 & indented L3, as indicated in _setup.php
		foreach($navArray as $navArea=>$subNav){ $nCt++; 
			if($subNav[2]!='Other Pages' && (accessData('structure','homeInFooter') || $subNav[3]!='/')){
				//check to see if a new UL should be created, depending on preset grouping
				$openGroup=1; $closeGroup=1;
				if(count($navGroups)>0){
					$groupCt++; $groupCtStr=strval($groupCt);
					foreach($navGroups as $cGp){
						if(strpos($cGp,','.$groupCtStr)!==false){$openGroup=0;}
						if(strpos($cGp,$groupCtStr.',')!==false){$closeGroup=0;}
					}
				}
				//setup current nav group
				if($openGroup){$footnavHTML.='<ul>';}
				$footnavHTML.='<li class="ftNavL1"><a href="'.$subNav[3].'">'.$subNav[2].'</a></li>'."\n";
				//build the level 2 nav for this area
				if(accessData('structure','footerNavDepth')>=2){
					for($i=8;$i<count($subNav);$i++){
						//add link target - hash links will always have a _self target, sitemap links will replace _self with _top, otherwise use whatever target was supplied
						$footnavHTML.='<li><a href="'.setupItemLink($navArea,$subNav[$i][1]).'" target="'.(substr($subNav[$i][1],0,1)=="#"?'_self':$subNav[$i][2]).'">'.$subNav[$i][0].'</a></li>'."\n";
						//add level 3 items if available
						if(count($subNav[$i])>6 && accessData('structure','footerNavDepth')>=3){
							$footnavHTML.='<li><ul>';
							//setup each level 3 list item - include the closing </li> tag inline here since there is no further subnav
							for($ii=6;$ii<count($subNav[$i]);$ii++){
								$footnavHTML.='<li><a './*livePageCk($subNav[$i][$ii]).*/' href="'.setupItemLink($area,$subNav[$i][$ii][1]).'"';
								//add link target - hash links will always have a _self target, sitemap links will replace _self with _top, otherwise use whatever target was supplied
								$footnavHTML.=' target="'.(substr($subNav[$i][$ii][1],0,1)=="#"?'_self':$subNav[$i][$ii][2]).'">'.$subNav[$i][$ii][0].'</a></li>'."\n";
							}
							$footnavHTML.='</ul></li>';
						}
					}
				}
				if($closeGroup){$footnavHTML.='</ul>';}
			}
		}
		#$footnavHTML.='</ul>';
	}
	//return the completed footnav
	return processContent($footnavHTML);
}

//FOOTNAV SPECIFIC-PAGES SETUP FUNCTION
function setupFootPages(){
	global $rawNavData; 
	
	$ftRes=processDB('query',"SELECT * FROM `_site_setup` WHERE `name`='footer_pages' LIMIT 1");
	$ftRow=processDB('assoc',$ftRes);
	$ftPages=$ftRow['prefs']?unserialize($ftRow['prefs'],['allowed_classes'=>false]):array();
	$ftPgHTML="";
	foreach($ftPages as $ftPg){
		if($ftPg['approved'] && $rawNavData['_'.$ftPg['pID']]['approved']){
			$ftPgHTML.=($ftPgHTML?'<span class="footer-navDivider'.(!$ftPg['mobile']?' hide599':'').'">|</span>':'').'<a class="footer-navItem'.(!$ftPg['mobile']?' hide599':'').'" href="'.$rawNavData['_'.$ftPg['pID']]['pgAction'].'"'.
			($rawNavData['_'.$ftPg['pID']]['target']=='_blank'?' target="_blank"':'').' id="footnav_'.$ftPg['pID'].'">'.
			($ftPg['altMobTitle']?'<span class="hide599">':'').($ftPg['altTitle']?$ftPg['altTitle']:($rawNavData['_'.$ftPg['pID']]['navTitle']?$rawNavData['_'.$ftPg['pID']]['navTitle']:$rawNavData['_'.$ftPg['pID']]['title'])).($ftPg['altMobTitle']?'</span>':'').
			($ftPg['altMobTitle']?'<span class="show599">'.$ftPg['altMobTitle'].'</span>':'').
			'</a>';
		}
	}
	return processContent($ftPgHTML);
}

//SHOP CATEGORY NAVIGATION - initially created for zubaz.com
function setupShopSubnav($snLinks,$snTotal){
	//reset variables - separate subnav links into 4 blocks
	$snDispCols=4; $snPerCol=array(); $snCtTotal=0; $snPos=0; 
	while($snCtTotal<$snTotal){$snPerCol[$snPos]+=1; $snCtTotal++; $snPos=$snPos==3?0:$snPos+1;}
	//ouput html links into divs
	$shopSubnavHTML="";
	for($i=0;$i<$snDispCols;$i++){ //foreach($snPerCol as $snColCt){
		$snColCt=$snPerCol[$i];
		$snAddEmpty=$snColCt<ceil($snTotal/$snDispCols)?1:0;
		$shopSubnavHTML.='<div class="navDropDiv'.($snAddEmpty && $snColCt==0?' navDropEmptyRow1':'').'">';
		if($snColCt>0){$shopSubnavHTML.=implode('',array_splice($snLinks,0,$snColCt));}
		if($snAddEmpty){$shopSubnavHTML.='<a href="#" class="navDropEmpty">&nbsp;</a>';}
		$shopSubnavHTML.='</div>';
	}
	if($shopSubnavHTML){ //<div class="navDropEncloseDiv responsive-container"> - needed if setting fixed widths for .navDropDiv
		$shopSubnavHTML='<ul id="subNavL2_'.$cRow['lookupURL'].'" class="subNavL2 hide767"><li><div class="navDropArrow"></div><div class="navDropEncloseDiv">'.$shopSubnavHTML.'</div></li></ul>';
	}
	return $shopSubnavHTML;
}

//_categories table col "toggle2" determines whether or not the current shop category should be shown on mobile devices
//_categories table col "field" determines if the current category is part of a category group, and the group will be the top nav, with any categories in that group appearing in the subnav
function setupShopNav($mobileSetup=0){
	global $pData, $sCat, $sSubCatURL, $subCatGroups, $homePg, $area, $page;
	$shopNavHTML=""; $shopCatsHTML=""; $shopCatGroups=array(); #$shopNavArray=array(); //$shopNavArray=array(topCat=>array(subCat, subCat));
	$ckTb='_estore_items'; $ctTb='_categories';
	
	//if the store is currently unavailable, return an empty nav
	if(!accessData('estoreActive')){return '<ul id="sf-menu-top" class="sf-menu"></ul>';}
	
	##setup array of available subcategories - note in the store section, this array will have already been created in the index.php script ##
	if(!$subCatGroups){
		$subCatGroups=array();
		$scgRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items_subcat' ORDER BY `dispOrder`+0 ASC");
		while($scgRow=processDB('assoc',$scgRes)){$subCatGroups['subcat_'.$scgRow['id']]=$scgRow;}
	}
	## query to only select categories that have been used by published records in the associated table
	#$catCkRes=processDB('query',"SELECT DISTINCT ".$ctTb.".* FROM ".$ctTb." JOIN ".$ckTb." WHERE ".$ctTb.".approved='1' AND ".$ckTb.".approved='1' AND ".$ctTb.".group='".$ckTb."' AND ".$ckTb.".category=".$ctTb.".id ORDER BY ".$ctTb.".dispOrder+0 ASC");
	## query to only select categories that have been used by the associated table - FOR MULTIPLE CAT ASSOCIATIONS
	#$bcRes=processDB('query',"SELECT DISTINCT ".$ctTb.".* FROM ".$ctTb." JOIN ".$ckTb." WHERE ".$ctTb.".approved='1' AND ".$ctTb.".group='".$ckTb."' AND ".$ctTb.".toggle='1' AND ".$ckTb.".approved='1' AND (".$ckTb.".category LIKE CONCAT('%|',".$ctTb.".id) OR ".$ckTb.
	#".category LIKE CONCAT('%|',".$ctTb.".id,'~%')) ORDER BY ".$ctTb.".dispOrder+0 ASC");
	## query to only select records and associated category data where both categories and records are approved
	#$res=processDB('query',"SELECT ".$ctTb.".title AS catTitle, ".$ckTb.".* FROM ".$ckTb." JOIN ".$ctTb." WHERE ".$ckTb.".approved='1' AND ".$ctTb.".approved='1' AND ".$ckTb.".category=".$ctTb.".id ORDER BY ".$ckTb.".dispOrder+0 ASC");
	## DEV ONLY - not restricted to categories with published records ##
	#$catCkRes=processDB('query',"SELECT DISTINCT ".$ctTb.".* FROM ".$ctTb." JOIN ".$ckTb." WHERE ".$ctTb.".approved='1' AND ".$ctTb.".group='".$ckTb."' ORDER BY ".$ctTb.".dispOrder+0 ASC");
	#error_log("SELECT ".$ctTb.".* FROM ".$ctTb." JOIN ".$ckTb." ON (".$ckTb.".category=".$ctTb.".id OR ".$ckTb.".category LIKE CONCAT('%|',".$ctTb.".id) OR ".$ckTb.".category LIKE CONCAT('%|',".$ctTb.".id,'~%')) WHERE ".$ckTb.".approved='1' AND ".$ckTb.".storeShow='1' AND ".
	#$ckTb.".myimg_main!='' AND ".$ctTb.".approved='1' GROUP BY ".$ctTb.".title ORDER BY ".$ctTb.".dispOrder+0 ASC");
	$catCkRes=processDB('query',"SELECT ".$ctTb.".* FROM ".$ctTb." JOIN ".$ckTb." ON (".$ckTb.".category=".$ctTb.".id OR ".$ckTb.".category LIKE CONCAT('%|',".$ctTb.".id) OR ".$ckTb.".category LIKE CONCAT('%|',".$ctTb.".id,'~%')) WHERE ".$ckTb.".approved='1' AND ".$ckTb.".storeShow='1' AND ".
	$ckTb.".myimg_main!='' AND ".$ctTb.".approved='1' GROUP BY ".$ctTb.".title,".$ctTb.".id ORDER BY ".$ctTb.".dispOrder+0 ASC");
	while($cRow=processDB('assoc',$catCkRes)){
		if($cRow['field']){ //this category is part of a category group
			if(!array_key_exists($cRow['field'],$shopCatGroups)){ //add this group to the shopCatGroups array if needed
				$shopCatGroups[$cRow['field']]=array('liveNav'=>$sCat==urlPrepString($cRow['field'])?1:0,'links'=>array(),'mobileShow'=>0);
				$shopCatsHTML.="##".$cRow['field']."##"; //add a placeholder to the shopCatsHTML for this category group
			}
			//if any cat in this cat group is live, then set the group liveNav
			if($sCat==$cRow['lookupURL']){$shopCatGroups[$cRow['field']]['liveNav']=1;}
			//add this cat subnav link to the current cat group
			$shopCatGroups[$cRow['field']]['links'][]='<a href="/estore/'.$cRow['lookupURL'].'" target="_self">'.$cRow['title'].'</a>';
			if($cRow['toggle2']){$shopCatGroups[$cRow['field']]['mobileShow']++;} 
		}else{
			$liveNav=/*$pData['catPage']*/$sCat==$cRow['lookupURL']?' liveNav':'';
			$shopCatsHTML.=($shopCatsHTML?'<li class="navDivider'.($cRow['toggle2']?'':' hide767').'"></li>':'').
			'<li class="topnav_li topnav_'.$cRow['lookupURL'].$liveNav.($cRow['toggle2']?'':' hide767').'" id="topnav_'.$cRow['lookupURL'].
			'"><a class="topnav_a'.$liveNav.'" id="topnav_a_'.$cRow['lookupURL'].'" href="/estore/'.$cRow['lookupURL'].'" target="_self">'.$cRow['title'].'</a>';
			//subnav - list subcategories that have the first match within this main category, search by subcategory order
			foreach($subCatGroups as $scCol => $scData){
				$scCkRes=processDB('query',"SELECT DISTINCT `".$scCol."` FROM `".$ckTb."` WHERE `category`='".$cRow['id']."' AND `".$scCol."`!='' AND `approved`='1' AND `storeShow`='1' AND `myimg_main`!=''".
				($_SESSION['masterPrefs']['showSoldOut']!='yes'?" AND `inventory`>'".($_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):0)."'":"").
				" ORDER BY `".$scCol."` ASC");
				if(processDB('rowCt',$scCkRes)>0){ //entries for the current subcat have been found, so populate the dropdown with entries from this category
					$snTotal=processDB('rowCt',$scCkRes); 
					$snLinks=array();
					//create html links
					while($scCkRow=processDB('assoc',$scCkRes)){
						$snLinks[]='<a href="/estore/'.$cRow['lookupURL'].'/'.$scData['lookupURL'].'/'.urlPrepString($scCkRow[$scCol]).'" target="_self">'.$scCkRow[$scCol].'</a>';
					}
					//convert links to subnav HTML
					$shopCatsHTML.=setupShopSubnav($snLinks,$snTotal);
					break; //since a subcategory was found, exit the foreach here
				}
			}
			$shopCatsHTML.='</li>';
		}
	}
	//now, if any shopCatGroups were configured, add them to the shopCatsHTML here
	if(count($shopCatGroups)>0){
		foreach($shopCatGroups as $catGroupTitle => $catGroupData){
			$catGroupLiveNav=$catGroupData['liveNav']?' liveNav':'';
			$catGroupTitleURL=urlPrepString($catGroupTitle);
			$shopCatGroupHTML=setupShopSubnav($catGroupData['links'],count($catGroupData['links']));
			//NOTE - if ANY of the category group links indicated mobile show, then the group will be shown on mobile - if NO group cats are set to mobile show, then the group will NOT be shown in mobile
			$shopCatsArray=explode("##".$catGroupTitle."##",$shopCatsHTML,2);
			$shopCatsArray[0].=($shopCatsArray[0]?'<li class="navDivider'.($catGroupData['mobileShow']?'':' hide767').'"></li>':''). //add a divider if any HTML appears before this group in the shopCatsHTML
			'<li class="topnav_li topnav_'.$catGroupTitleURL.$catGroupLiveNav.($catGroupData['mobileShow']?'':' hide767').'" id="topnav_'.$catGroupTitleURL.
			'"><a class="topnav_a'.$catGroupLiveNav.'" id="topnav_a_'.$catGroupTitleURL.'" href="/estore/'.$catGroupTitleURL.'" target="_self">'.$catGroupTitle.'</a>'.$shopCatGroupHTML.'</li>';
			$shopCatsHTML=implode("",$shopCatsArray);
		}
	}
	/*//add sale category if anything is currently on sale
	$sQry="SELECT `id` FROM `_estore_items` WHERE ((`onSale`='1' AND `salePrice`!='0') OR `invArray` LIKE '%\"saleCat\";s:1:\"1\"%') AND `approved`='1' AND `storeShow`='1' AND `myimg_main`!='' AND `inventory`>'".
	($_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):0)."' LIMIT 1";
	#error_log($sQry);
	if(processDB('queryRowCt',($sQry))>0){
		$liveNav=$sCat=='sale'?' liveNav':'';
		$shopCatsHTML.=($shopCatsHTML?'<li class="navDivider hide767"></li>':'').
		'<li class="topnav_li topnav_sale'.$liveNav.' hide767" id="topnav_sale"><a class="topnav_a'.$liveNav.'" id="topnav_a_sale" href="/estore/sale" target="_self">Sale</a></li>';
	}*/
	
	//add any page editor pages indicated for shop nav - ONLY TOP LEVEL PAGES ARE INCLUDED FOR NOW - the topNav column value seems a bit fickle, so skip it for now
	$res=processDB('query',"SELECT * FROM `_page_setup` WHERE `pageOrder`!='' AND `tmpPg`!='1' AND `shopNavDisp`='1'".($mobileSetup?" AND `btmDisp`!='1'":"")." AND (`navHide`!='1' OR `lookupURL`='estore') AND `approved`='1'"./*" AND `topNav`='1'".*/" ORDER BY `pageOrder`+0 ASC");
	while($row=processDB('assoc',$res)){
		$skipNavItem=0; $liveNav='';
		//setup item variables
		$navTitle=($row['navTitleTablet']||$row['shopNavDispTitleTablet']?'<span class="hide959">':'').($row['shopNavDispTitle']?$row['shopNavDispTitle']:($row['navTitle']?$row['navTitle']:$row['title'])).
		($row['navTitleTablet']||$row['shopNavDispTitleTablet']?'</span><span class="show959">'.($row['shopNavDispTitleTablet']?$row['shopNavDispTitleTablet']:$row['navTitleTablet']).'</span>':'');
		//determine liveNav and linkURL values
		if($row['lookupURL']=='sale'){ //setup page editor sale page to link to shop sale section
			$linkURL='/estore/sale';
			$liveNav=$sCat=='sale'?' liveNav':'';
			//add sale category if anything is currently on sale
			$sQry="SELECT `id` FROM `_estore_items` WHERE ((`onSale`='1' AND `salePrice`!='0') OR `invArray` LIKE '%\"saleCat\";s:1:\"1\"%') AND `approved`='1' AND `storeShow`='1' AND `myimg_main`!='' AND `inventory`>'".
			($_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):0)."' LIMIT 1";
			#error_log($sQry);
			if(processDB('queryRowCt',($sQry))==0){$skipNavItem=1;} //don't show the sale nav if no sale items are available
		}elseif($row['lookupURL']=='estore'){ //insert any shopCatsHTML generated above where the estore nav item is located
			$skipNavItem=1; #error_log('shopNavHTML: '.$shopNavHTML);
			$shopNavHTML.=($shopNavHTML?'<li class="navDivider'.($row['shopNavDispMobile']?'':' hide767').'"></li>':'').$shopCatsHTML;
		}else{ //add any other standard content page
			$linkURL=$row['homePg']?'/':prepActionLink($row['id'],$row["action"],'href');
			$liveNav=$page==$row['lookupURL']?' liveNav':'';
		}
		if(!$skipNavItem){ //add current nav item if allowed
			$shopNavHTML.=($shopNavHTML?'<li class="navDivider'.($row['shopNavDispMobile']?'':' hide767').'"></li>':'').
			'<li class="topnav_li topnav_'.$row['lookupURL'].$liveNav.($row['shopNavDispMobile']?'':' hide767').'" id="topnav_'.$row['lookupURL'].'"><a class="topnav_a'.$liveNav.'" id="topnav_a_'.$row['lookupURL'].'" href="'.$linkURL.'" target="_self">'.$navTitle.'</a></li>';
		}
	}
	//now add any collection icons to subpages if available
	if(!$homePg && accessData('estoreSetup','shopCollections')){
		$colRes=processDB('query',"SELECT * FROM `_estore_collections` WHERE `myimg_icon`!='' AND `approved`='1'");
		while($colRow=processDB('assoc',$colRes)){
			$iconData=getimagesize($_SERVER['DOCUMENT_ROOT'].$colRow['myimg_icon']);
			$icon2Data=resizeRect($iconData[0],$iconData[1],100,22,0,1,0);
			$shopNavHTML.=($shopNavHTML?'<li class="navDivider collectionIcon hide767"></li>':'').
			'<li class="topnav_li topnav_icon collectionIcon hide767"><img src="'.$colRow['myimg_icon'].'" width="'.$icon2Data[0].'" height="'.$icon2Data[1].'" onclick="'.prepActionLink($colRow['id'],$colRow['action'],"js",($colRow['title']?$colRow['title']:'')).'" /></li>';
		}
	}
	//return the completed nav
	return '<ul id="sf-menu-top" class="sf-menu">'.$shopNavHTML.'</ul>';
}


## ZUBAZ CUSTOM TOP/SHOP NAV SETUP - UNUSED ##
//NOTE - ONLY TOP LEVEL PAGES ARE ACCEPTED FROM THE PAGE_EDITOR - any subpages will be ignored - only custom subnavs are created here
/*function setupZubazTopNav(){
	global $pData, $scRow, $sCat, $sSubCat, $sSubCatURL, $subCatGroups, $sSubCatGroup, $sSubCatGroupURL, $homePg, $page, $area, $reqVars;
	$shopNavHTML=""; 
	$res=processDB('query',"SELECT * FROM `_page_setup` WHERE `pageOrder`!='' AND `tmpPg`!='1' AND `shopNavDisp`='1' AND `topNav`='1' AND `navHide`!='1' AND `approved`='1' ORDER BY `pageOrder`+0 ASC");
	while($row=processDB('assoc',$res)){
		//setup item variables
		$navTitle=($row['navTitleTablet']||$row['shopNavDispTitleTablet']?'<span class="hide959">':'').($row['shopNavDispTitle']?$row['shopNavDispTitle']:($row['navTitle']?$row['navTitle']:$row['title'])).
		($row['navTitleTablet']||$row['shopNavDispTitleTablet']?'</span><span class="show959">'.($row['shopNavDispTitleTablet']?$row['shopNavDispTitleTablet']:$row['navTitleTablet']).'</span>':'');
			
		//determine liveNav and linkURL values
		$liveNav=0; $linkURL="";
		if($row['saleNav']){
			$linkURL='/estore/sale';
			$liveNav=$sCat=='sale'?1:0; 
		}elseif($row['teamsNav']){
			//show live nav if there is a team landing content page and it's live
			if($row['action'] && $page==$row['lookupURL']){$liveNav=1;}
			//IF there is content setup for this page, then link to the content page, otherwise link to show all teams in the store
			$linkURL=$row['action']?prepActionLink($row['id'],$row["action"],'href'):'/estore?leagues=1';
			$liveNav=$sCat && is_array($scRow) && $scRow['toggle']==1?1:0;
		}elseif($row['deptNav']){//NOTE - THESE ARE ONLY ZUBAZ BRANDED ITEM DEPARTMENTS
			//IF there is content setup for this page, then link to the content page, otherwise link to show all associated departments - or first department
			$myDepts=$row['dispDepts']?unserialize($row['dispDepts'],['allowed_classes'=>false]):array();
			#$linkURL=$row['action']?prepActionLink($row['id'],$row["action"],'href'):($myDepts?'/estore?department='.urlPrepString(implode('|',$myDepts)):'#'); ##	WORK OUT NEW CODE TO SHOW MULTIPLE DEPARTMENTS USING PIPE CHARACTER IN THE URL & LIMIT DEPT SELECT DISPLAY ##
			#$linkURL=$row['action']?prepActionLink($row['id'],$row["action"],'href'):($myDepts?'/estore?department='.urlPrepString($myDepts[0]):'#');
			#$linkURL=$row['action']?prepActionLink($row['id'],$row["action"],'href'):($myDepts?'/estore/zubaz/department/'.urlPrepString($myDepts[0]):'#');
			$linkURL=$row['action']?prepActionLink($row['id'],$row["action"],'href'):($myDepts?'/estore/zubaz/department/'.urlPrepString(implode('__',$myDepts),0,1,0):'#');
			//show live nav if there is a group landing content page for this set of departments, and it's live
			if($row['action'] && $page==$row['lookupURL']){$liveNav=1;}
			//show live nav if the current category is zubaz, and the current department appears in this nav item departments array
			if($area=='estore' && $sCat=='zubaz' && count($myDepts)>0 && ($reqVars['department'] || $sSubCatGroupURL=='department')){ #error_log('checking');
				$deptValCk=$reqVars['department']?$reqVars['department']:$sSubCatURL;
				foreach($myDepts as $dept){if(urlPrepString($dept)==$deptValCk){
					//LIVE DEPARTMENT FOUND FOR THIS GROUP
					$liveNav=1;
					//REMOVE any departments in the filter select list which are NOT available under the current group
					foreach($subCatGroups['subcat_35']['subcatOpts'] as $subGrpVal){
						if(!in_array($subGrpVal,$myDepts)){ #error_log("REMOVE: ".$subGrpVal);
							$pData['actionContent']=str_replace('<option value="'.urlPrepString($subGrpVal).'">'.$subGrpVal.'</option>','',$pData['actionContent']);
						}
					}
					//change ALL departments option to ONLY INCLUDE departments for this group
					$pData['actionContent']=str_replace('<option value=""> All </option>','<option value="'.urlPrepString(implode('__',$myDepts),0,1,0).'"> All </option>',$pData['actionContent']);
					break;
				}}
			}
		}else{ //this link has no special nav action, so setup as a normal page
			$linkURL=$row['homePg']?'/':prepActionLink($row['id'],$row["action"],'href');
			$liveNav=$page==$row['lookupURL']?1:0;
		}
		
		//setup top nav HTML
		$shopNavHTML.=($shopNavHTML?'<li class="navDivider'.($row['shopNavDispMobile']?'':' hide767').'"></li>':'').
		'<li class="topnav_li topnav_'.$row['lookupURL'].($liveNav?' liveNav':'').($row['shopNavDispMobile']?'':' hide767').'" id="topnav_'.$row['lookupURL'].
		'"><a class="topnav_a'.($liveNav?' liveNav':'').'" id="topnav_a_'.$row['lookupURL'].'" href="'.$linkURL.'" target="'.($row['target']?$row['target']:'_self').'">'.$navTitle.'</a>';
		
		//subnav - only available for teamsNav and deptNav
		$subnavLinks=array();
		if($row['teamsNav']){
			$res2=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items' AND `toggle`='1'");
			while($row2=processDB('assoc',$res2)){
				$subnavLinks[]=array('title'=>$row2['title'],'lookupURL'=>'/estore/'.$row2['lookupURL']);
			}
		}elseif($row['deptNav'] && $row['dispDepts']){
			$myDepts=unserialize($row['dispDepts'],['allowed_classes'=>false]);
			foreach($myDepts as $dept){
				$subnavLinks[]=array('title'=>$dept,'lookupURL'=>'/estore/zubaz/department/'.urlPrepString($dept));
			}
		}
		
		//add subnav links if available
		if($subnavLinks){
			$shopNavHTML.='<ul id="subNavL2_'.$row['lookupURL'].'" class="subNavL2 hide767"><li><div class="navDropArrow"></div><div class="navDropEncloseDiv">'; #<div class="navDropEncloseDiv responsive-container"> - needed if setting fixed widths for .navDropDiv
			//reset variables
			$snDispCols=4; $snPerCol=array(); $snCtTotal=0; $snPos=0; $snLinks=array();
			//separate into 4 blocks
			$snTotal=count($subnavLinks); 
			while($snCtTotal<$snTotal){$snPerCol[$snPos]+=1; $snCtTotal++; $snPos=$snPos==3?0:$snPos+1;}
			//create html links
			foreach($subnavLinks as $curSnLink){
				$snLinks[]='<a href="'.$curSnLink['lookupURL'].'" target="_self">'.$curSnLink['title'].'</a>';
			}
			//ouput html links into divs
			//foreach($snPerCol as $snColCt){
			for($i=0;$i<$snDispCols;$i++){
				$snColCt=$snPerCol[$i];
				$snAddEmpty=$snColCt<ceil($snTotal/$snDispCols)?1:0;
				$shopNavHTML.='<div class="navDropDiv'.($snAddEmpty && $snColCt==0?' navDropEmptyRow1':'').'">';
				if($snColCt>0){$shopNavHTML.=implode('',array_splice($snLinks,0,$snColCt));}
				if($snAddEmpty){$shopNavHTML.='<a href="#" class="navDropEmpty">&nbsp;</a>';}
				$shopNavHTML.='</div>';
			}
			$shopNavHTML.='</div></li></ul>';
		}
				
		$shopNavHTML.='</li>';
	}
	processDB('freeRes',$res);
	//return the completed nav
	return '<ul id="sf-menu-top" class="sf-menu">'.$shopNavHTML.'</ul>';
}*/



?>