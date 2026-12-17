<?php
#####################################################################################
####################   STANDARD PAGE LOCATION AND ROUTING CODE   ####################
#####################################################################################

//NOTE this is done as an include and NOT as a function SO THAT the variables setup in here and in the called pages can be globalized WITHOUT having to declare them all as such in the enclosing function
if($ckType!='filematch'){
		
	//if ckType==pageID, we start by trying to find the pageID
	if($ckType=='pageID'){
		//if the page is not an integer at this point, the search failed, so we exit the script - otherwise update page and ckType and continue
		$pTmp=pgIdSearch(); if(intval($pTmp)==0){return;}else{$page=$pTmp; $ckType='page';}
	}
	
	//set the ckID and ckTable values based on ckType
	#if($ckType=='item'){$ckID=$isHtmlLnk1?$get[0]:$area; $ckTable=$isHtmlLnk1?$page:$urlPath[$pathCt-3];}
	if($ckType=='item'){
		$ckID=$itemRecID?$itemRecID:($isHtmlLnk1?$get[0]:$area); 
		$ckTable=$itemRecTable?$itemRecTable:(accessData('pageTableCheck',$isHtmlLnk1?$page:$urlPath[$pathCt-3]));
	}
	
	if($ckType=='page'){$ckID=$page; $ckTable='_page_setup';}
	
	$altDbOpen=accessData('altTableDbCheck','connect',$ckTable); //check for an alternate DB connection for the current table
	//search for record matches
	$res=processDB('query',"SELECT * FROM `".$ckTable."` WHERE `id`='".intval($ckID)."' LIMIT 1");
	if($altDbOpen){connectDB();$altDbOpen=0;} //close altDB connection
	if(processDB('rowCt',$res)>0){ 
		//if a record was found, set the pType and put the record data into the pData array
		$rFound=1; $pData=processDB('assoc',$res); $pID=$ckID; $pTable=$ckTable; $pType=$ckType; $pData['actionContentOrig']=$pData['actionContent'];
		//if this record was set as unapproved, show the default unpublished alert page and exit here - NOTE that for item records, this step ONLY applies to the item itself, NOT the parent page's published status
		//NOTE that we ALWAYS show enewsletter records in STAND ALONE mode when provided the $pv variable - in this case the $pv is for checking out the newsletter in its email-ready display
		if(($area=='enewsletters'&&$rID&&in_array('pv',$get)) || ((!$pData['approved']||$pData['tmpPg']/*||$pData['oneTime']*/) && !$pv && (!$rID||!accessData('allowItemAccessWhenParentUnpublished')))){#error_log('here');
			//if the current area is enewletters, and the parent is unpublished or unavailable, reroute directly to display the current newsletter independently of the site - independent newsletters are ALWAYS available
			require($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.(/*$pData['oneTime']||*/($rID&&$area=='enewsletters')?'enewsletters.php':'unavailable.php')); exit;
			#require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/unavailable.php'); exit;
		}
		
		//if some alternate action is needed for this page, process here - NOTE we DO NOT process further IF there is already a record ID established, meaning the content being shown is NOT this page - this is a parent page
		if($ckType=='page' && !$rID){
			if(!$pData['action']){
				header("Location: ".siteHostURL());
			}else{
				@$aVars=explode('|',$pData['action']);
				#error_log('ck page, pData[action]='.$pData['action'].', aVars[0]='.$aVars[0]);
				if(strpos('html mixed preset custom',$aVars[0])===false){ //if this is not a content page, redirect here
					switch($aVars[0]){
						case 'alias':
                     $altDbOpen=accessData('altTableDbCheck','connect',$ckTable); //check for an alternate DB connection for the current table
							$res=processDB('query',"SELECT * FROM `".$ckTable."` WHERE `id`='".intval($aVars[1])."'".(!$pv?" AND `approved`='1'":"")." LIMIT 1");
                     if($altDbOpen){connectDB();$altDbOpen=0;} //close altDB connection
							if(processDB('rowCt',$res)>0){
								//if a record was found, grab the actionContent from the aliased page (any other settings remain with this page), 
								//also grab the aliased page ID and page name (URL), in case there is also a special case file or database thread to link up below
								$aData=processDB('assoc',$res); $aID=$aData['id']; 
								$pData['actionContent']=$aData['actionContent'];
								$pgVals=prepActionLink($aVars[1],"page","pathVals");
								$aPage=$pgVals[1];
							}
						break;
						default:
							//if this is a page or web link, reload the intended content
							header("Location: ".prepActionLink($aVars[1],$pData['action'],"hrefAbs","")); exit;
						break;
					}
				}
			}
		}
		
		//reset the page and area variables (area will always be assigned a value so we dont trigger homepage code - ATTEMPT to find the parent page's area as well for item records
		if($ckType=='item'){
			$area=$page=$itemRecArea?$itemRecArea:($isHtmlLnk1?$page:$urlPath[$pathCt-3]); $pCkID=pgIdSearch(); #$pCkVals=pgIdSearch(1); $pCkID=$pCkVals[0]; 
			//for item records, IF there is a parent page, make SURE the parent page is also published, if NOT, reroute to the unavailable page EVEN if the item record itself is published, unless otherwise specified in setup.php
			## NOTE THAT THIS WOULD ONLY APPLY TO THREADED RECORD SETS THAT HAVE A CUSTOM FILE IN THE PAGES FOLDER - OTHERWISE THIS CHECK IS BUILT INTO THE _THREAD.PHP SYSTEM FOR SETTING UP THE THREADED PAGES - SO INCLUDE THIS CHECK IN CUSTOM FILES
			#if(!$pv && $pCkVals[0]!=0 && $pCkVals[1]==0 && $page!='enewsletters' && !accessData('allowItemAccessWhenParentUnpublished')){ //NOTE we always allow enewsletters, since they will display as stand-alone if not published on-site
			#	require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/unavailable.php'); exit;
			#}
		}
		if($ckType=='page'||$pCkID){
         $pgVals=prepActionLink($pCkID?$pCkID:$page,"page","pathVals");
         if(is_array($pgVals)){
            $page=$pgVals[1]; $area=($pgVals[0] && $pgVals[0]!="#"?$pgVals[0]:$page);
         } 
      }elseif(!$pCkID && $itemRecPage){$page=$itemRecPage;} //set the page value back if there was no page editor page found using the current area as the item page value
		
		//check to see if SSL is required for all items in the current database 
		if($pData && $_SESSION['sitePanels'][$ckTable]['assetOps']['sslReq']){$pData['sslReq']=1;}
			
		#error_log('cur area='.$area.', cur page='.$page.', cur pID='.$pID.', cur pCkID='.$pCkID.', cur title='.$pData['title']);

		//set httpsReq and acctReq values if needed
		if(@$pData['sslReq'] && accessData('structure','sslPages')){$httpsReq=$pData['sslReq'];}
		#if(@$pData['loginReq'] && accessData('structure','loginPages')){$acctReq=$pData['loginReq'];}
		if(@$pData['loginReq'] && (accessData('structure','loginPages') || accessData('accountsActive'))){$acctReq=$pData['loginReq'];}
		
		//if we are looking at a direct link record, and this record has a category, and it's database has category controlled login requirements (catLoginReq) - check to see if direct link login is required - setup initially for WOW site toolkit section 
		if($rID && @$rData['category']){ #sitePanelSetup(); - done in _setup.php now
			if(@$_SESSION['sitePanels'][$page]['catLoginReq']){ 
				#error_log('cat login check, page='.$page.' & area='.$area.' & pID='.$pID.' & ckID='.$ckID.', ckTable='.$ckTable.', pData[id]='.$pData['id'].', rID='.$rID.', rTable='.$rTable.', rData[category]='.$rData['category']);
				@$loginCatCk=processDB('queryAssoc',"SELECT `toggle` FROM `_categories` WHERE `id`='".intval($rData['category'])."'");
				$acctReq=@$loginCatCk['toggle']?1:0;
			}
		}
		
		//check for password requirement - do this BEFORE reading in page title, just in case that should be hidden from unauthorized users
		pswdReqPgCheck($pTable,$pData);
		
		//setup page metadata - if values are not already assigned
		if(!$pgTitle && @$pData['title']){$pgTitle=$pData['title'];}
		if(!$pgMetaTitle && @$pData['metaTitle']){$pgMetaTitle=$pData['metaTitle'];} 
		#if(!$keywords && @$pData['keywords']){$keywords=$pData['keywords'];}
		if(!$description && @$pData['description']){$description=$pData['description'];} 
		#if(!$smImage && ($pData['myimg_1']||$pData['libimg_1'])){$smImage=imageOutput(array('outputFolder'=>'share','src'=>($pData['myimg_1']?$pData['myimg_1']:$pData['libimg_1']),'maxW'=>250,'maxH'=>250,'format'=>'jpg','output'=>"returnRelURL",'noEnlarge'=>1,'forceSize'=>0,'cropToH'=>0,'cropToW'=>0,'quality'=>95));} 
		
		//if this page is set to display a specified table thread, setup the $aPage value here as the table name
		if($pData['threadTable']){$aPage=$pData['threadTable'];}
		
		#//check that this is in fact a content page by comparing the current URL path (minus GET variables) with the dynamically generated page link value - if they dont match, reload the proper page (this should not be needed here anymore)
		#$ckLink=prepActionLink($pData['id'],$pData['action'],"hrefAbs"); if(siteHostURL().$reqURL[0]!=$ckLink && $ckLink!="#"){header("Location: ".$ckLink); return;}
		
		//wrap the gathered actionContent in a div to identify it as user generated content - this div will be used to apply responsive styles to images to ensure they fit the current viewing area, among other possible manipulations
		if(!$pData['noGrid']&&!$pData['noActionContentContainer']&&!accessData('structure','noActionContentContainer')){$pData['actionContent']='<div class="actionContentContainer">'.$pData['actionContent'].'</div>';}
		
	}
	@processDB('freeRes',$res);
	//reconnect to site DB if needed
	if($altDbOpen){connectDB();$altDbOpen=0;}
}

#error_log('area='.$area.', page='.$page);
if(!$area && $page && $page!='home'){$area=$page;} //ONLY leave $area empty if this is the homepage, otherwise $area must ALWAYS have a value

//look for a file to use with the current page data if requested
if($fileCheck && ($ckType=='filematch' || $rFound==1)){
	#error_log('found record, ckType='.$ckType);error_log($pID);
	//if the action for this file is contentfile, include that file here
	if(@strpos($pData['action'],'contentfile')===0){$action=explode('|',$pData['action']);require_once($_SERVER['DOCUMENT_ROOT'].'/'.$action[1]); exit;}
	//if there is a page specifically setup for this table, use it, otherwise use the default content file for display (look for page url AND page ID matches)
	if(file_exists($_SERVER['DOCUMENT_ROOT'].'/'.($area?$area.'/':'').($aPage?$aPage:$page).'.php')){require_once($_SERVER['DOCUMENT_ROOT'].'/'.($area?$area.'/':'').($aPage?$aPage:$page).'.php'); exit;}
	//check for special files in the forms or pages folders setup for this content
	foreach(array('pages','forms') as $dir){
		if(file_exists($_SERVER['DOCUMENT_ROOT'].'/content/'.$dir.'/'.($aPage?$aPage:$page).'.php')){require_once($_SERVER['DOCUMENT_ROOT'].'/content/'.$dir.'/'.($aPage?$aPage:$page).'.php'); exit;}
		//if ckType==item, the pID is an item record ID, NOT a page ID - so skip this section
		if($ckType!='item'){
			if(file_exists($_SERVER['DOCUMENT_ROOT'].'/content/'.$dir.'/pID_'.($aID?$aID:$pID).'.php')){require_once($_SERVER['DOCUMENT_ROOT'].'/content/'.$dir.'/pID_'.($aID?$aID:$pID).'.php'); exit;}
		}
	}
	//if nothing has been found, check to see if the page uses another table or page as its root - this is indicated by a double dash in the page URL
	if($ckType=='filematch' && strpos($page,'--')!==false && strpos($page,'--')!==0){$aPage=explode('--',$page);$aPage=$aPage[0];$ckType='page';}
	#print 'cur2 area='.$area.', cur2 page='.$page;#error_log($ckType);
	//if ckType==page AND a database table exists with the same name as the current page, ASSUME this page has recurring records of some kind and is threaded
	//NOTE that if this page has a matching database but isn't a standardized thread, we should have been routed to a custom setup page above (ie, staff bios, etc)
	//ALSO check to see if this page should be displayed in an overlay ($olpg==1)
	//NOTE that for page values which begin with 'blog-' we assume they are meant to deal with the blog table, and compensate for that in the thread setup below
	$pgCkTbl=accessData('pageTableCheck',$aPage?$aPage:$page);
	#error_log($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.($ckType=='filematch'?'missing':'_'.($ckType=='page' && table_exists($pgCkTbl)?'thread':($olpg==1?'overlay':$ckType))).'.php');
	#require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.($ckType=='filematch'?'missing':'_'.($ckType=='page' && table_exists($pgCkTbl)?'thread':($olpg==1?'overlay':$ckType))).'.php'); exit;
	require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.($ckType=='filematch'?'missing':'_'.($ckType=='page' && table_exists($pgCkTbl)?'thread':$ckType)).'.php'); exit;
}
	
?>