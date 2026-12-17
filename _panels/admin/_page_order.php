<?php
function pageOrderPanelScript(){ ob_start(); ?>
	<script type="text/javascript">
        var currID=0; var curpoID=0;
        function loadPageOrderOpts(rID,poID){
            if($("#poDiv_"+rID).html()=="Loading Options ..."){
                if(currID>0){
                    $("#poDiv_"+currID).html("Loading Options ...");
                    toggleContDiv(curpoID,"","","","","",1);
					//$("#tr"+rID).css("background-color",eval('tr'+rID+'Clr'));
                }
                currID=rID; curpoID=poID;
				toggleContDiv(poID,"","","","","",200);
                $.get("/_panels/admin/_page_order.php?rt=opts&id="+rID+"&poID="+poID,{},function(retHTML){$("#poDiv_"+rID).html(retHTML);});
            }else if(currID==rID){
                $("#poDiv_"+currID).html("Loading Options ...");
                toggleContDiv(curpoID,"","","","","",1);
				$("#tr"+rID).css("background-color",eval('tr'+rID+'Clr'));
                currID=0; curpoID=0;
            }
        }
    </script>
	<?php $scriptHTML=ob_get_clean(); return $scriptHTML;
} 


function pageOrderSelect($poID=0){
	global $sublistHTML, $subPgCt, $recordID, $row; 
	//add a visual representation of any subpages that exist for this page
	$subDepth=0; $subPgCt=0; $savedDepth=0; $savedPageOrder=""; $sublistHTML='<span class="bodyPlain" style="color:#555;font-style:italic;">none</span>'; 
	//proceed only if this is an existing record AND it has a structural placement
	if($recordID && $row['pageOrder'] && $row['pageOrder']!='STAND ALONE'){
		$p=processOrderPos($row['pageOrder'],'decode',2,0); $savedDepth=count($p); $savedPageOrder=processOrderPos($row['pageOrder'],'decode',0,0);
		//retrieve any child pages from the database - they will begin with this pages' pageOrder data, followed by their own subpage ordering
		$pRes=processDB('query',"SELECT `id`,`title`,`pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder` LIKE '".
		processOrderPos($savedPageOrder,'encode',0,0)."%' AND `id`!='".intval($row['id'])."' AND `homePg`!='1' ORDER BY `pageOrder`+0 ASC");
		if(processDB('rowCt',$pRes)>0){
			$sublistHTML="";
			//add subpages
			while($pRow=processDB('assoc',$pRes)){
				$subPgCt++;
				$p=processOrderPos($pRow['pageOrder'],'decode',2,0); $pDepth=count($p); if($pDepth>$subDepth){$subDepth=$pDepth;}
				if($pDepth==1){$mDepth=2;}else{$mDepth=($pDepth-$savedDepth)*3;}
				$sublistHTML.='<div style="font-weight:normal;margin:1px 0px 4px '.($mDepth*3).'px;"><a href="javascript:void(0);" 
				onclick="switchPopContent('.$pRow['id'].');" class="underlineHover" style="font-size:10px;font-weight:normal;"
				><span style="color:#003366;">&#x203a;&nbsp;'.$pRow['title'].'</span> &centerdot; edit</a></div>';
			}
		}
	}
	ob_start();
	?>
	<div id="initSelectDiv" style="white-space:nowrap;position:relative;"><div style="position:absolute;">Loading Options ...</div><?php
    #include invisible single entry select lists to set initial widths - grab the longest page title for the second list
	print '<div style="visibility:hidden;"><select><option value="">-- Select Placement --</option></select>&nbsp;&#x203a;&nbsp;<select><option value="">';
	$tCkRes=processDB('query',"SELECT `pageOrder`,`title` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `homePg`!='1' ORDER BY LENGTH(`title`) DESC LIMIT 1");
	if(processDB('rowCt',$tCkRes)>0){$tCkRow=processDB('assoc',$tCkRes);print $tCkRow['pageOrder'].'&nbsp;&nbsp;&#x203a;&nbsp;&nbsp;'.$tCkRow['title'];}
	print '</option></select></div>';
	?></div>
    <?php if($poID){ //in the panel setting, add extra controls, variables and displays here ?>
    	<input type="hidden" name="db__title" id="db__title" value="<?php print str_replace('"',"&quot;",$row['title']); ?>" />
    	<div style="padding:5px;white-space:nowrap;"><span id="locIDtag">Current&nbsp;Location</span>: <span style="font-weight:bold;margin:0px 0px 4px 5px;color:#003366;" id="curPageOrderDisp"></span></div>
    	<div style="padding:5px;white-space:nowrap;"><a href="javascript:top.updatePanelPageOrder(<?php print $recordID; ?>);">Update Order &#x00bb;</a> &nbsp;|&nbsp; <a href="javascript:loadPageOrderOpts(<?php print $recordID; ?>,'<?php print $poID; ?>')">Close</a></div>
    <?php } ?>
	<input type="hidden" name="pgID" id="pgID" value="<?php print $recordID?$recordID:0; ?>" />
	<input type="hidden" name="posLocked" id="posLocked" value="<?php print $recordID?$row['posLocked']:0; ?>" />
	<input type="hidden" name="topNav" id="topNav" value="<?php print $recordID?$row['topNav']:0; ?>" />
	<input type="hidden" name="subPgCt" id="subPgCt" value="<?php print $subPgCt; ?>" />
	<input type="hidden" name="subDepth" id="subDepth" value="<?php print $subDepth; ?>" />
	<input type="hidden" name="maxDepth" id="maxDepth" value="<?php print accessData('structure','navDepth'); ?>" />
	<input type="hidden" name="savedDepth" id="savedDepth" value="<?php print $savedDepth; ?>" />
	<input type="hidden" name="curDepth" id="curDepth" value="<?php print $savedDepth; ?>" />
	<input type="hidden" name="savedPageOrder" id="savedPageOrder" value="<?php print $savedPageOrder; ?>" />
	<input type="hidden" name="curPageOrder" id="curPageOrder" value="<?php print $savedPageOrder; ?>" />
	<script type="text/javascript">
		//PAGE ORDERING FUNCTIONS AND VARIABLES
		var selectedPageID=0;
		
		function updatePageOpts(pAct){
			//create a query string for loading modified select lists
			getString="/_panels/admin/_page_list.php?pAct="+pAct+"&topNav="+$("#topNav").val()+"&savedPageOrder="+$("#savedPageOrder").val()+"&subPgCt="+$("#subPgCt").val();
			getString+="&subDepth="+$("#subDepth").val()+"&savedDepth="+$("#savedDepth").val()+"&maxDepth="+$("#maxDepth").val()+"&pgID="+$("#pgID").val();
			//send the current selected values if this is not an init call
			if(pAct!='init'){
				getString+="&placeOpt="+$("#placeSelect").val()+"&pageOpt="+$("#pageSelect").val();
				//remove any flags from the current select list after a new selection from this list is made - BUT ONLY if the selected option HAS a flag on it (since that forces change in other select status)
				pSel='#'+(pAct=='page'?'place':'page')+'Select';
				if($(pSel+">option:selected").html().indexOf('(x)')>-1){
					$(pSel+">option:contains('(x)')").each(function(){
						str=$(this).html(); $(this).html(str.replace('(x)',''));
					});
				}
			}
			//put up a loading alert for the select list being refreshed
			//$("#"+pAct+"SelectDiv").html('<span style="color:#990000;">Loading Options ...</span>');
			//update the page location display
			$.get(getString,{},function(html){updatePageOptsDisp(pAct,html);});
		}
		
		function updatePageOptsDisp(pAct,html){
			//update the select lists display
			$("#"+pAct+"SelectDiv").html(html);
			//update the edit link for the currently selected relative page if available
			//$("#selectedPageEditLink").attr('href',(selectedPageID>0?"javascript:opener.popupGate('editRecords',"+selectedPageID+",0,0,1);":"#")).css('display',(selectedPageID>0?'inline':'none'));
			//update the curPageOrder value - default to "incomplete"
			cpo="INCOMPLETE"; pCt=0;
			placeSel=$("#placeSelect > option:selected").val();
			pageSel=$("#pageSelect > option:selected").val();
			//compute the new curPageOrder value based on the placement selection
			if(placeSel=='STAND ALONE'){cpo='STAND ALONE';}
			else if(placeSel!='STAND ALONE' && placeSel!='' && pageSel!=''){
				pSel=pageSel.split("."); pCt=pSel.length;
				switch(placeSel){
					case 'BEFORE':
					case 'AFTER':
						//setup variables for placement determination
						
						//process saved order values
						sOrder=$("#savedPageOrder").val(); 
						sOrder=sOrder.split('.'); savedLen=sOrder.length; savedLoc=parseInt(sOrder.pop()); savedParent=savedLen>1?parseInt(sOrder.pop()):0; 
						if(!savedLoc){savedLoc=0;} //if the savedLoc is STAND ALONE, or has no value, it will be set to zero for use below
						
						//process new order values
						nOrder=pageSel.split("."); newLen=nOrder.length; newLoc=parseInt(nOrder.pop()); newParent=newLen>1?parseInt(nOrder.pop()):0;
						
						//if this page already appears BEFORE its current location in the SAME level, de-increment the level by one, otherwise use the level of the selected page
						if(placeSel=='BEFORE' && savedLoc!=0 && savedLen==newLen && savedParent==newParent && savedLoc<newLoc){
							pSel[pCt-1]=parseInt(pSel[pCt-1])-1; pageSel=pSel.join(".");
						}
						
						//if this page already appears AFTER its current location in the SAME level, use the level of the selected page, otherwise increment the level by one
						if(placeSel=='AFTER' && (savedLoc==0 || savedLen!=newLen || savedParent!=newParent || savedLoc>=newLoc)){
							pSel[pCt-1]=parseInt(pSel[pCt-1])+1; pageSel=pSel.join(".");
						}
					break;
					case 'UNDER':
						//add a 1 to the end of the pSel list and increment the pCt value
						pSel.push(1); pageSel=pSel.join("."); pCt++;
					break;
				}
				//set cpo = pageSel for use below
				cpo=pageSel; 
			}
			//update the page location display title
			//pgt=$("#db__navTitle").val()?$("#db__navTitle").val():$("#db__title").val(); clr="#005a07";
			pgt=$("#db__title").val(); clr="#005a07";
			if(cpo=="STAND ALONE"){pgt+=" (stand alone)";}
			else if(placeSel!='STAND ALONE' && placeSel!='' && pageSel==''){pgt+=" (select page)"; clr="#ff0000";}
			else if(pageSel!='' && placeSel==''){pgt+=" (select placement)"; clr="#ff0000";}
			else if(pageSel=='' && placeSel==''){pgt+=" (select page and placement)"; clr="#ff0000";}
			else{pgt=cpo+". "+pgt;}
			if(pAct!='init'){pgt='<span style="color:'+clr+';">'+pgt+'</span>';} $("#curPageOrderDisp").html(pgt); 
			//also update the notice that a new page location has been selected (not on init call though)
			if(pAct!='init'){$("#locIDtag").html('<span style="color:'+clr+';">New&nbsp;Location</span>');}
			//save the new curPageOrder and curDepth values
			$("#curPageOrder").val(cpo); $("#curDepth").val(pCt);
		}
		
		//initialize the page order select lists
		updatePageOpts('init',0);
	</script>
<?php $selectSetupHTML=ob_get_clean();
	return $selectSetupHTML;
}


function pageOrderProcess($panelCall=0,$postProcess=0){
	$savedDepth=intval($GLOBALS['savedDepth']);
	$curDepth=intval($GLOBALS['curDepth']);
	$subPgCt=intval($GLOBALS['subPgCt']);
	$skipIDs=$GLOBALS['pgID']; 
	#error_log('pgID='.$GLOBALS['pgID'].', curPageOrder='.$GLOBALS['curPageOrder'].', savedPageOrder='.$GLOBALS['savedPageOrder'].', subPgCt='.$subPgCt);
	//if curPageOrder==savedPageOrder, don't update the pageOrder database entry and skip this step altogether (don't set the db_pageOrder variable at all)
	if($GLOBALS['curPageOrder']!=$GLOBALS['savedPageOrder']){
		//prepare encoded versions of the saved and current page ordres
		//if curPageOrder==STAND ALONE but it has subpages, revert to the savedPageOrder for this page (this should be prevented above however)
		if($GLOBALS['curPageOrder']=='STAND ALONE' && $subPgCt>0){
			$GLOBALS['db__pageOrder']=$GLOBALS['savedPageOrder'];
		//if curPageOrder==INCOMPLETE, revert to savedPageOrder if available, otherwise default to STAND ALONE 
		//NOTE that stand alone should only be invoked here for new pages, so the page ordering shouldn't be affected
		}elseif($GLOBALS['curPageOrder']=='INCOMPLETE'){
			$GLOBALS['db__pageOrder']=!empty($GLOBALS['savedPageOrder'])?$GLOBALS['savedPageOrder']:'STAND ALONE';
		//if we've made it here, we have a new legit selection then make sure to update the page ordering or any other affected pages accordingly
		}else{	
			//next update the page order structure IF this was an existing page and had a savedDepth greater than 0 
			//NOTE that a previous page with no existing structural placement (savedDepth=0, ie. STAND ALONE page) doesn't require this step
			if($savedDepth>0){
				//if this is NOT a topNav page, set a variable to track the NEXT entry ONE LEVEL UP (ie, if this pageOrder is 1.2.3, savedLevelUp would be 1.3)
				$savedLevelUp='';
				if($savedDepth>1){$savedLevelUp=explode('.',$GLOBALS['savedPageOrder']); $tmp=array_pop($savedLevelUp); $savedLevelUp[count($savedLevelUp)-1]=intval($savedLevelUp[count($savedLevelUp)-1])+1; $savedLevelUp=implode('.',$savedLevelUp);}
				//next see if the relative selected page will be moved to accomodate this page move:
				//IF (new is NUMERICALLY GREATER than saved) AND (new DEPTH IS GREATER than saved) AND (new is LESS THAN ONE LEVEL UP from the saved OR if savedDepth==1 (indicating topNav page) and new is subpage) THEN the relative selected page will be moved
				$relPageMoved=(processOrderPos($GLOBALS['curPageOrder'],'encode',0,1)>processOrderPos($GLOBALS['savedPageOrder'],'encode',0,1) && $curDepth>$savedDepth && 
				(processOrderPos($GLOBALS['curPageOrder'],'encode',0,1)<processOrderPos($savedLevelUp,'encode',0,1) || ($savedDepth==1 && $curDepth>1)))?1:0;
				//if the relative page has moved, also de-increment the curPageOrder value accordingly
				if($relPageMoved==1){$newOrder=explode('.',$GLOBALS['curPageOrder']); $newOrder[$savedDepth-1]=(intval($newOrder[$savedDepth-1])-1); $GLOBALS['curPageOrder']=implode('.',$newOrder);}
				//next update this pages' children - also save a list of the IDs for these pages to be skipped in the processes below 
				$pRes=processDB('query',"SELECT `id`,`pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder` LIKE '".
				processOrderPos($GLOBALS['savedPageOrder'],'encode',0,0)."%' AND `id` NOT IN (".$skipIDs.") AND `homePg`!='1' ORDER BY `pageOrder`+0 ASC");
				while($pRow=processDB('assoc',$pRes)){
					$skipIDs.=($skipIDs?',':'').$pRow['id']; //update the skipIDs string with the current page ID
					//remove the savedPageOrder prefix from this record and then add the curPageOrder prefix - NOTE that we do lots of decoding & re-encoding to make sure the final string lenght is exactly correct, so DONT CHANGE THAT
					$newOrder=processOrderPos(processOrderPos($GLOBALS['curPageOrder'],'encode',0,0).(substr($pRow['pageOrder'],strlen(processOrderPos($GLOBALS['savedPageOrder'],'encode',0,0)))),'decode',0,0);
					$p2Res=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='".processOrderPos($newOrder,'encode',0,1)."' WHERE `id`='".$pRow['id']."' LIMIT 1");
				}
				//next de-increment any pages that are siblings & their children following the old page placement - make sure to SKIP the current page and its children (skipIDs)
				//make sure NOT to select any records ABOVE the old page placement's level in the page order tree
				$pRes=processDB('query',"SELECT `id`,`pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder`+0>'".processOrderPos($GLOBALS['savedPageOrder'],'encode',0,1)."'".
				($savedDepth>1?" AND `pageOrder`+0<'".processOrderPos($savedLevelUp,'encode',0,1)."'":'')." AND `pageOrder`!='' AND `pageOrder`!='STAND ALONE' AND `id` NOT IN (".$skipIDs.") AND `homePg`!='1' ORDER BY `pageOrder`+0 ASC");
				if(processDB('rowCt',$pRes)>0){
					while($pRow=processDB('assoc',$pRes)){
						//only de-increment the page order at the same depth as the old page placement (not always the last number in the page order of any given page)
						$newOrder=processOrderPos($pRow['pageOrder'],'decode',2,0); $newOrder[$savedDepth-1]=(intval($newOrder[$savedDepth-1])-1); $newOrder=implode('.',$newOrder);
						$p2Res=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='".processOrderPos($newOrder,'encode',0,1)."' WHERE `id`='".$pRow['id']."' LIMIT 1");
					}
				}
			}
			//next increment any pages that are siblings & their children following the new page placement - make sure to SKIP the current page and its children (skipIDs) 
			//NOTE that a page with no new structural placement (curDepth=0, ie. STAND ALONE page) doesn't require this step
			//make sure NOT to select any records ABOVE the new page placement's level in the page order tree
			if($curDepth>0){
				if($curDepth>1){$curLevelUp=explode('.',$GLOBALS['curPageOrder']); $tmp=array_pop($curLevelUp); $curLevelUp[count($curLevelUp)-1]=intval($curLevelUp[count($curLevelUp)-1])+1; $curLevelUp=implode('.',$curLevelUp);}
				$pRes=processDB('query',"SELECT `id`,`pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder`+0>='".processOrderPos($GLOBALS['curPageOrder'],'encode',0,1)."'".
				($curDepth>1?" AND `pageOrder`+0<'".processOrderPos($curLevelUp,'encode',0,1)."'":'')." AND `pageOrder`!='' AND `pageOrder`!='STAND ALONE' AND `id` NOT IN (".$skipIDs.") AND `homePg`!='1' ORDER BY `pageOrder`+0 ASC");
				if(processDB('rowCt',$pRes)>0){
					while($pRow=processDB('assoc',$pRes)){
						//only increment the page order at the same depth as the new page placement (not always the last number in the page order of any given page)
						$newOrder=processOrderPos($pRow['pageOrder'],'decode',2,0); $newOrder[$curDepth-1]=(intval($newOrder[$curDepth-1])+1); $newOrder=implode('.',$newOrder);
						$p2Res=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='".processOrderPos($newOrder,'encode',0,1)."' WHERE `id`='".$pRow['id']."' LIMIT 1");
					}
				}
			}
			//if this is a panelCall, we need to update the current record here
			if($panelCall==1){#error_log('update record for ID: '.$GLOBALS['pgID']);
				$curTopNav=($GLOBALS['curPageOrder'] && $GLOBALS['curPageOrder']!="STAND ALONE" && count(processOrderPos($GLOBALS['curPageOrder'],'decode',1))==1)?1:0;#error_log('curTopNav: '.$curTopNav);
				$p2Res=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='".processOrderPos($GLOBALS['curPageOrder'],'encode',0,1)."', `topNav`='".$curTopNav."' WHERE `id`='".$GLOBALS['pgID']."' LIMIT 1");
			}
			//now make the new pageOrder value for this record equal to the curPageOrder value - set for use below
			$GLOBALS['db__pageOrder']=$GLOBALS['curPageOrder'];
		}
		//lastly, make sure that the db__pageOrder value is encoded for db insertion along with the rest of the normal record update data (NOTE that 'STAND ALONE' values will not be encoded)
		$GLOBALS['db__pageOrder']=processOrderPos($GLOBALS['db__pageOrder'],'encode',0,1);
		//also, determine the value of the topNav column for this record. 
		$GLOBALS['db__topNav']=($GLOBALS['db__pageOrder'] && $GLOBALS['db__pageOrder']!="STAND ALONE" && count(processOrderPos($GLOBALS['db__pageOrder'],'decode',1))==1)?1:0;
		//if this function is called in the postProcess step, update the current record page ordering here
		if(!$panelCall && $postProcess && ($GLOBALS['insertID']||$GLOBALS['recordID'])){#error_log('post process - '.$GLOBALS['db__pageOrder'].', '.$GLOBALS['db__topNav']);
			$ppRes=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='".$GLOBALS['db__pageOrder']."', `topNav`='".$GLOBALS['db__topNav']."' WHERE `id`='".($GLOBALS['insertID']?$GLOBALS['insertID']:$GLOBALS['recordID'])."' LIMIT 1");
		}
	}
}


function pageOrderDelete(){
	global $result; 
	//reset the internal DB pointer to the first row & iterate through all delete rows
	processDB('seek',$result,0);
	while($row=processDB('assoc',$result)){
		//first, get adjusted pageOrder data for the current row (may have changed from original query if this is a multi-row deletion)
		$rmRes=processDB('query',"SELECT `id`,`pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `id`='".$row['id']."' LIMIT 1");
		$row=processDB('assoc',$rmRes);
		//proceed if this page is part of the pageOrder hierarchy
		if($row['pageOrder']!="" && $row['pageOrder']!="STAND ALONE"){
			//create control variables for updates below
			$sibInc=-1; $skipIDs=$row['id'];
			$level=processOrderPos($row['pageOrder'],'decode',2,0); $savedDepth=count($level); $savedDepthNum=intval($level[count($level)-1]); 
			$level[count($level)-1]=intval($level[count($level)-1])+1; $nextSib=implode('.',$level);
			if($savedDepth>1){$tmp=array_pop($level); $level[count($level)-1]=intval($level[count($level)-1])+1; $levelUp=implode('.',$level);}else{$levelUp='';}
			//first, remove the pageOrder value from this row so that it doesn't interfere with multi-record deletions (possibly creating multiple records with the same pageOrder)
			$rmRes=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='' WHERE `id`='".$row['id']."' LIMIT 1");
			//if any children exist for the current page, they will need to be moved up a level, and all other records after this page on that level will need to be shuffled accordingly
			$pRes=processDB('query',"SELECT `id`,`pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder` LIKE '".
			processOrderPos($row['pageOrder'],'encode',0,0)."%' AND `id` NOT IN (".$skipIDs.") AND `homePg`!='1' ORDER BY `pageOrder`+0 ASC");
			while($pRow=processDB('assoc',$pRes)){
				$sibInc++; $skipIDs.=($skipIDs?',':'').$pRow['id'];
				//only re-increment the subpage order at the same depth as the old page placement
				$newOrder=processOrderPos($pRow['pageOrder'],'decode',2,0);
				//slice out the level of the removed page
				$tmp=array_splice($newOrder,$savedDepth-1,1);
				//set the increment value of the page which is now at the level we've removed
				$newOrder[$savedDepth-1]=($savedDepthNum+$sibInc);
				//implode the pageOrder for DB insertion
				$newOrder=implode('.',$newOrder);
				$p2Res=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='".processOrderPos($newOrder,'encode',0,1)."' WHERE `id`='".$pRow['id']."' LIMIT 1");
			}
			//next, re-increment any pages that are siblings & their children following the old page placement
			$pRes=processDB('query',"SELECT `id`,`pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder`+0>='".processOrderPos($nextSib,'encode',0,1)."'".
			($savedDepth>1?" AND `pageOrder`+0<'".processOrderPos($levelUp,'encode',0,1)."'":'')." AND `pageOrder`!='' AND `pageOrder`!='STAND ALONE' AND `id` NOT IN (".$skipIDs.") AND `homePg`!='1' ORDER BY `pageOrder`+0 ASC");
			if(processDB('rowCt',$pRes)>0){
				while($pRow=processDB('assoc',$pRes)){
					//only re-increment the page order at the same depth as the old page placement (not always the last number in the page order of any given page)
					$newOrder=processOrderPos($pRow['pageOrder'],'decode',2,0); $newOrder[$savedDepth-1]=(intval($newOrder[$savedDepth-1])+$sibInc); $newOrder=implode('.',$newOrder);
					$p2Res=processDB('query',"UPDATE `".escapeString($_SESSION['curPanel'])."` SET `pageOrder`='".processOrderPos($newOrder,'encode',0,1)."' WHERE `id`='".$pRow['id']."' LIMIT 1");
				}
			}
		}
	}
}


//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set.
if(strpos($_SERVER['PHP_SELF'],'_page_order.php')!==false){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	//get any site structure data from the _site_setup database - read the preferences into global variables
	accessData('setupPrefs','structure');
	//now route as requested
	switch(strip_tags($_REQUEST['rt'])){
		case 'opts':
			//setup and print the pageOrder options for the provided page ID
			 $recordID=strip_tags($_REQUEST['id']); 
			 $res=processDB('query',"SELECT * FROM `".escapeString($_SESSION['curPanel'])."` WHERE `id`='".$recordID."' LIMIT 1");
			 $row=processDB('assoc',$res);
			 print pageOrderSelect(strip_tags($_REQUEST['poID']));
		break;
	}
}


?>