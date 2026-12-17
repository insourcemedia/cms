<?php
//show current click count in record detail screen
function dbClickTrackSetup(){
	global $curPanel, $recordID;
	if($recordID){
		#print '<input type="hidden" name="type__clickTrack" id="type__clickTrack" value="INT(10)" />';
		#$clickCt=processDB('queryRowCt',("SELECT `id` FROM `_clicktrack` WHERE `table`='".$curPanel."' AND `rowID`='".$recordID."' ORDER BY `date` DESC"));
		$clickRow=processDB('queryAssoc',"SELECT `total` FROM `_clicktrack2` WHERE `tbl`='".$curPanel."' AND `rowID`='".$recordID."' LIMIT 1");
		print dbDisplayOnlySetup(array('title'=>'<strong>Click Count</strong>','trClass'=>'bodyBold','defText'=>$clickRow['total']?$clickRow['total']:'none'));
	}
}

//shortcut function to setup display order, category or multiple category selects
function dbOrderAndCatsSetup($args=array()){
	global $curPanel, $showDispOrder, $categorized, $multiCats, $descOrder, $noEditCats, $nonCatDispOrder;
	//if not categorized or is multicat-categorized AND dispOrder is needed, add non-category based record display order options
	if((!$categorized||$multiCats||$nonCatDispOrder)&&$showDispOrder){
		$args2=array_merge($args,array('title'=>'Display Order','DBcol'=>'dispOrder','selectList'=>'dispOrder','descOrder'=>$args['descOrder']||$descOrder?1:0)); $args2['width']=0;
		print dbSelectSetup($args2);
	}
	//add category options if needed - NOTE that category based display ordering will be added in dbCategorySetup function if needed
	if($categorized||$multiCats){
		$optTitle=$args['selectTitle']?$args['selectTitle']:((!$showDispOrder||!$multiCats)&&!$nonCatDispOrder&&$args['title']&&$args['title']!=1?$args['title']:($multiCats?'Categories':'Category'));
		$args3=array_merge($args,array('title'=>$optTitle,'group'=>$categorized?$categorized:$curPanel,
		'allowNew'=>$noEditCats||$args['noEditCats']?0:1,'selectOneDef'=>1,'selectOneDefTitle'=>$args['selectOneDefTitle']?$args['selectOneDefTitle']:('No '.$optTitle),
		'descOrder'=>$args['descOrder']||$descOrder?1:0,'validate'=>$args['validate']/*($noEditCats||$args['noEditCats']?$args['validate']:0)*/,'noSelectAll'=>1,'orderBy'=>$_SESSION['sitePanels'][$curPanel]['showSubcat']?'dispOrder':'title'));
		print dbCategorySetup($args3);
	}
	//if no display order is needed, add a dummy display order input so that this field exists for other functions which may exist and rely on dispOrder data for record ordering
	if(!$showDispOrder){print '<input type="hidden" name="db__dispOrder" id="db__dispOrder" value="" /><input type="hidden" name="type__dispOrder" id="type__dispOrder" value="VARCHAR(30)" />';}
}

//function to create a category select list based on entries for this control panel found in the _categories data table
function dbCategorySetup($args=array()){
	global $curPanel, $recordID, $row, $multiCats, $showDispOrder, $descOrder, $nonCatDispOrder, $tblHasRows; $tmpID='cat'.createID(6);
	$catCol=$args['catCol']?$args['catCol']:($_SESSION['sitePanels'][$curPanel]['altCatCol']?$_SESSION['sitePanels'][$curPanel]['altCatCol']:'category');
	//if this is a multiple category record type, setup the assoc cats list here
	if($multiCats||$args['multipleSelect']==1){
		return dbAssocIframeSetup(array('title'=>$args['title'],'note'=>$args['note'],'DBcol'=>$catCol,'height'=>$args['height']?$args['height']:104,'width'=>$args['width']?$args['width']:304,
		'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol='.$catCol.'&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&indentCol=subcat&condCol=group&condVal='.$curPanel.
		'&selectAll='.($args['noSelectAll']?0:1).'&orderBy='.($args['orderBy']?$args['orderBy']:'title').'&orderDir='.($args['orderDir']?$args['orderDir']:'ASC').($recordID?'&recordID='.$recordID:'')));
	}
	//if there is previous data, save it in the oldValues session array
	if($recordID && $row[$catCol]){$_SESSION['oldValues'][$catCol]=$row[$catCol];}
	if($recordID && $row['dispOrder']){$_SESSION['oldValues']['dispOrder']=$row['dispOrder'];}
	//create category options
	$cats=array();$catDispCt=array();
   $catQ=!empty($args['catQuery'])?$args['catQuery']:"SELECT * FROM `_categories` WHERE `group`='".($args['group']?$args['group']:$curPanel)."'".($args['catFilter']?" AND ".$args['catFilter']:'').
   " ORDER BY ".($args['orderBy']?"`".$args['orderBy']."`":"`dispOrder`+0")." ".($args['orderDir']?$args['orderDir']:'ASC');
	$cRes=processDB('query',$catQ);#($args['descOrder']||$descOrder?'DESC':'ASC')); - DESC ORDER MEANT FOR ITEMS UNDER A CATEGORY, NOT CATEGORY SELECT ITSELF
	while($cRow=processDB('assoc',$cRes)){
      $catTitle=($cRow['subcat']?'&nbsp;&#x203a;&nbsp;':'').$cRow['title'];
      if(!empty($args['showCatToggleTitles'])){//3-25-26 - Inspire
         $tog=[];
         if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle']) && !empty($cRow['toggle'])){$tog[]=$_SESSION['sitePanels'][$curPanel]['catToggle'];}
         if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle2']) && !empty($cRow['toggle2'])){$tog[]=$_SESSION['sitePanels'][$curPanel]['catToggle2'];}
         if(!empty($tog)){
            $catTitle.='&nbsp;('.implode('&nbsp;&amp;&nbsp;',$tog).')';
         }
      }
      if(array_key_exists($catTitle,$cats)){$catTitle.=' '.$cRow['id'];}
		$cats[$catTitle]=$cRow['id'];
		if($showDispOrder){
			$useCt=!$tblHasRows?0:processDB('queryRowCt',"SELECT `id` FROM `".$curPanel."` WHERE `".$catCol."`='".$cRow['id']."'".($GLOBALS['markDeleted']?" AND `deleted`!='1'":""));
			$catDispCt[]=array($cRow['id'],$useCt,$cRow['dispOrder']);
		}
	}#error_log($args['title']);
	//now return a category select list
	$catHTML=dbSelectSetup(array('title'=>$args['title'],'DBcol'=>$catCol,'note'=>$args['note'],'selectList'=>$cats,'sort'=>0,'allowNew'=>$args['allowNew'],'selectOneDef'=>$args['selectOneDef'],'validate'=>$args['validate'],'width'=>$args['width'],'tdStyle'=>$args['tdStyle'],
	'selectOneDefTitle'=>$args['selectOneDefTitle'],'assocArray'=>1,'reverseKeyVals'=>1,'onchange'=>($showDispOrder?$tmpID.'updateCatDispOrder(this.value);':'').$args['onchange'],'onkeyup'=>$showDispOrder?$tmpID.'updateCatDispOrder(\'addNew\');':''));
	//convert dispOrder to decimal layout if available - NOT applicable to multi-cat select situations
	if($showDispOrder&&!$multiCats&&!$args['noDispOrder']&&!$nonCatDispOrder){
		if(/*$recordID && */$row['dispOrder']){
			if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
			$curPos=processOrderPos($row['dispOrder'],'decode',0,0,$slotSize);
		}
		$catHTML.='
		<tr'.($args['trClass']?' class="'.$args['trClass'].'"':'').($args['trStyle']?' style="'.$args['trStyle'].'"':'').'>
		<td class="bodyPlain" align="right" valign="top"><nobr>Display Order:</nobr></td>
		<td align="left" valign="top"><select name="db__dispOrder" id="db__dispOrder"><option value="n/a">n/a</option></select><input type="hidden" name="type__dispOrder" id="type__dispOrder" value="VARCHAR(30)" /></td>
		</tr>
		<script type="text/javascript" src="/_js/jquery/jquery.selectboxes.min.js"></script>
		<script type="text/javascript">
			//save the current category selection if available
			var savedCatSelect='.($recordID && $row[$catCol]?$row[$catCol]:0).';
			var savedCatPos="'.($curPos?$curPos:0).'"; //make this a string to preserve decimal trailing zeros (ie, 6.10 WONT become 6.1 this way)
			var curCatCount='.count($catDispCt).';
			//store all current category dispOrder totals
			catDispTotals=new Object();';
			for($i=0;$i<=count($catDispCt);$i++){
				if($catDispCt[$i][0]>0){
					$catHTML.="\n catDispTotals['_".$catDispCt[$i][0]."']=new Array(".($catDispCt[$i][1]>0?$catDispCt[$i][1]:0).",".$catDispCt[$i][2].");";
				}
			}
			$catHTML.="\n".'function '.$tmpID.'updateCatDispOrder(newCatSelect){ 
				//alert(newCatSelect);
				//remove current display opts
				$("#db__dispOrder").removeOption(/./);
				//replace with display order opts available for the current category selection
				if(newCatSelect==0 || newCatSelect=="" || newCatSelect=="none"){
					$("#db__dispOrder").addOption("n/a","n/a");
				}else if(newCatSelect=="addNew"){
					optPos=(curCatCount+1)+".1";
					$("#db__dispOrder").addOption(optPos,optPos);
				}else{
					newOrderMax=catDispTotals["_"+newCatSelect][0];
					if(newCatSelect!=savedCatSelect){newOrderMax+=1;}
					for(i=1;i<=newOrderMax;i++){
						optPos=catDispTotals["_"+newCatSelect][1]+"."+i;
						$("#db__dispOrder").addOption(optPos,optPos);
					} 
					//newCatPos=(savedCatPos>0 && newCatSelect==savedCatSelect?savedCatPos:(catDispTotals["_"+newCatSelect][1]+".1"));
					newCatPos=(savedCatPos>0 && newCatSelect==savedCatSelect?savedCatPos:(catDispTotals["_"+newCatSelect][1]+"."+'.($args['descOrder']||$descOrder?'newOrderMax':'1').'));
					$("#db__dispOrder").selectOptions(""+newCatPos);
				}
			}
			//setup initial display order options
			if(savedCatSelect>0){'.$tmpID.'updateCatDispOrder(savedCatSelect);}
		</script>';
	}
	return $catHTML;
}

//function to setup comments moderation controls
function dbCommentModSetup($args){
	global $curPanel, $recordID;
	//only create the table row if this is an existing record AND any comments exist
	if($recordID){
		 $cRes=processDB('query',"SELECT * FROM `_comments` WHERE `link`='".$curPanel.'|'.$recordID."' ORDER BY `date` DESC");
		 if(processDB('rowCt',$cRes)>0){
		 	ob_start(); ?>
			<tr> 
			<td class="bodyPlain" align="right" valign="top">Comments:</td>
         <?php if(!empty($args['type']) && $args['type']=='iframe'){ ?>
			<td align="left">
			<iframe src="/_panels/admin/_comments_moderate.php?tbl=<?php print $curPanel; ?>&rID=<?php print $recordID; ?>" name="comments_iframe" id="comments_iframe" 
			marginwidth="0" marginheight="0" frameborder="0" scrolling="yes" style="width:848px;height:<?php print $args['height']?$args['height']:'300'; ?>px;"></iframe>
			</td>
         <?php }else{ print commentsDisplay(1);} ?>
         </tr>
			<?php $html=ob_get_clean(); return $html; 
		}
	}
}

//function to provide popup comment editing window
function dbCommentPopSetup(){
	global $curPanel, $recordID;
}

//function to handle record tagging
function dbTagsSetup($args){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType, $panelData; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	$DBcol=$args['DBcol']; $dispTl=$args['title'];
	if($recordID && $row[$DBcol]){$_SESSION['oldValues'][$DBCol]=$row[$DBcol];}
	$tagsVal=$row[$DBcol]?str_replace(",",", ",trim($row[$DBcol])):($args['defText']?$args['defText']:'');
	$html=buildCommon($args,'open',1);
	ob_start();
   if(!empty($args['rows'])){ ?>
   <textarea name="db__<?php print $DBcol; ?>" id="db__<?php print $DBcol; ?>" style="width:<?php print $args['width']; ?>px;" rows="<?php print $args['rows']; ?>"><?php print $tagsVal; ?></textarea>
   <?php }else{ ?>
   <input type="text" name="db__<?php print $DBcol; ?>" id="db__<?php print $DBcol; ?>" maxlength="255" style="width:<?php print $args['width']; ?>px;" value="<?php print $tagsVal; ?>" />
   <?php } ?>
    <input type="hidden" name="type__<?php print $DBcol; ?>" id="type__<?php print $DBcol; ?>" value="VARCHAR(255)" />
	<div id="encloseDiv_<?php print $DBcol; ?>" style="position:relative;padding:4px 0px 4px 0px;">
		<div id="groupDiv_<?php print $DBcol; ?>" onclick="opener.toggleContDiv('<?php print $DBcol; ?>','- Hide Existing <?php print $dispTl; ?>','','+ Show Existing <?php print $dispTl; ?>','','popWin',200,0);">
			<a href="javascript:void(0);" class="bodySmallHot" id="divTogSign_<?php print $DBcol; ?>">+ Show Existing <?php print $dispTl; ?></a>
		</div>
		<div id="contDiv_<?php print $DBcol; ?>" style="display:none;white-space:normal;">
			<div style="padding:5px 10px 2px 10px;line-height:16px;width:<?php print intval($args['width'])-15; ?>px;overflow:hidden;"><?php
				$allTags=array(); $tagText="";
				$tRes=processDB('query',"SELECT DISTINCT `".$DBcol."` FROM `".$curPanel."`");
				if(processDB('rowCt',$tRes)>0){
					?><div style="padding-bottom:0px;font-style:italic;">Click a <?php print strtolower($args['sgl']?$args['sgl']:$DBcol); ?> name to add it to this <?php print strtolower($panelData['sgl']); ?>:</div><?php
					while($tRow=processDB('assoc',$tRes)){
						$curTags=explode(',',$tRow[$DBcol]);
						foreach($curTags as $tag){
							$tag=strtolower(trim($tag));
							if($tag!="" && !in_array($tag,$allTags)){
								$allTags[]=$tag;
								#$tagText.=($tagText?', ':'').'<a href="javascript:void(0);" onclick="addTag($(this).html());" class="bodySmallHot" style="white-space:nowrap;margin:0px;line-height:normal;">'.$tag.'</a>';
							}
						}
					}
				}
				if(count($allTags)>0){
					natsort($allTags);
					foreach($allTags as $tag){$tagText.=($tagText?', ':'').'<a href="javascript:void(0);" onclick="addTag'.$DBcol.'($(this).html());" class="bodySmallHot" style="white-space:nowrap;margin:0px;line-height:normal;">'.$tag.'</a>';}
				}
				print $tagText?$tagText:'<em>no existing '.strtolower($dispTl).' found</em>';
				?>
			</div>
		</div>
	</div>	<script type="text/javascript">
		function addTag<?php print $DBcol; ?>(tVal){
			if($('#db__<?php print $DBcol; ?>').val().indexOf(tVal)==-1){
				newVal=$('#db__<?php print $DBcol; ?>').val();
				newVal+=(newVal!=""?", ":"")+tVal;
				$('#db__<?php print $DBcol; ?>').val(newVal);
			}
		}
	</script>
	<?php $html.=ob_get_clean();
	//add validations
	if(!empty($args['validate'])){$GLOBALS['validations'].="\n".'frmvalidator.addValidation("db__'.$DBcol.'","req","'.escapeString(strip_tags($args['title'])).' are required to continue");';}
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function dbLinkOptsSetup($step="",$args=array(),$curOpt=array(),$curTable="",$checkOpt=array()){#error_log('dbLinkOptsSetup, step: '.$step);
	$html=""; $selectOpts=array(); global $curPanel;
	switch($step){
		case 'linkRefSetup':
		case 'actionSetup':
			//setup the possible action select options: $selectOpts['panelName']=>array('plr'=>'','sgl'=>'','title'=>'','titleCol'=>'','pgActionReq'=>1,'altRefType'=>'');
			$selectOpts=accessData('assetOptions',($args['pagesOnly']?'pagesOnly':''));

         //6-23-25 SMEI, allow excluding specified tables from the link select list - large tables can really slow admin record loading (media_uploads on SMEI)
         $arrPos=0;
         foreach($selectOpts as $curOpt){
            if(!empty($curOpt['noLinkSelect'])){array_splice($selectOpts,$arrPos,1);}else{$arrPos++;}
         }

			//don't include any select list modifications here if creating a pagesOnly selection
			if(empty($args['pagesOnly'])){
				if($step=='actionSetup'){
					//disallow any embed items from appearing the action setup list
					$arrPos=0;
					foreach($selectOpts as $curOpt){
						if(strpos(strtolower($curOpt['title']),'embed')!==false){array_splice($selectOpts,$arrPos,1);}else{$arrPos++;}
					}
					//add selection of site root html files
					$selectOpts['contentfiles']=array('plr'=>'contentfiles','sgl'=>'contentfile','title'=>'Use HTML File','titleCol'=>'','pgActionReq'=>0,'altRefType'=>0);
					//add page alias option if page setup is included in this site
					if(array_key_exists('_page_setup',$selectOpts) && !$args['noAlias']){
						$selectOpts=array_push_after($selectOpts,array('_page_setup|alias'=>array('plr'=>'aliases','sgl'=>'alias','title'=>'Alias Site Page','titleCol'=>'title','pgActionReq'=>1,'altRefType'=>0)),'_page_setup');
					}
				}
				//if media uploads and file uploads are included, and the media table exists, also include media table contents in the file uploads list, since it MAY contain non-media entries
            //12-1-23 - make sure the table AND an admin panel exist //6-23-25 SMEI - SKIP if noLinkSelect 
				if(!$args['noMedia'] && !$args['noFile'] && table_exists('_media_uploads') && !empty($_SESSION['sitePanels']['_media_uploads']) && empty($_SESSION['sitePanels']['_media_uploads']['assetOps']['noLinkSelect'])){
					if(empty($args['fileTables'])){$args['fileTables']=array();}
					if(!in_array('_media_uploads',$args['fileTables'])){$args['fileTables'][]='_media_uploads';}
					//also add the file uploads table to the fileTables if it exists (since the existence of the main table will be ignored now that we've created a fileTables array)
					if(array_key_exists('_file_uploads',$selectOpts) && !in_array('_file_uploads',$args['fileTables'])){$args['fileTables'][]='_file_uploads';}
					//also make sure that we check for file uploads in the first place - if file_uploads are not already being checked for, add that trigger to the selectOpts here
					if(!array_key_exists('_file_uploads',$selectOpts)){
						$selectOpts=array_push_before($selectOpts,array('_file_uploads'=>array('plr'=>'files','sgl'=>'file','title'=>'Download File','titleCol'=>'title'/*,'sortCol'=>'dispOrder'*/,'pgActionReq'=>0,'altRefType'=>0)),'_media_uploads');
					}
				}
				//add any additional special-case asset link options
				if($step=='linkRefSetup'){
					//add estore item overlay for display on current page if available, and update title of standard item linking to distinguish
					if(table_exists('_estore_items') && !empty($_SESSION['sitePanels']['_estore_items']) && accessData('estoreSetup','overlayLinkRef')){
						$selectOpts=array_push_after($selectOpts,array('_estore_items|overlay'=>array(
						'plr'=>'store_item_overlay','sgl'=>'store_item_overlay','title'=>'Overlay Store Item','titleCol'=>'title','assetImgCol'=>'myimg_play','pgActionReq'=>1,
						'altRefType'=>accessData('estoreSetup','overlayLinkRef'))),'_estore_items');
					}
					//add media embed link options if there are media items in the asset select list //12-1-23 - make sure the table AND an admin panel exist //6-23-25 SMEI - SKIP if noLinkSelect 
					if(table_exists('_media_uploads') && !empty($_SESSION['sitePanels']['_media_uploads']) && empty($_SESSION['sitePanels']['_media_uploads']['assetOps']['noLinkSelect'])){
						$selectOpts=array_push_after($selectOpts,array('_media_uploads|embed'=>array(
						'plr'=>'media_embed','sgl'=>'media_embed','title'=>'Embed Media','titleCol'=>'title'/*,'sortCol'=>'dispOrder'*/,'pgActionReq'=>0,'altRefType'=>'mediaEmbed')),'_media_uploads');
					}
					//add gallery embed links if there are gallery items in the asset select list
					if(table_exists('_gallery_uploads') && !empty($_SESSION['sitePanels']['_gallery_uploads']) && empty($_SESSION['sitePanels']['_gallery_uploads']['noGalleryEmbeds'])){
						$selectOpts=array_push_after($selectOpts,array('_gallery_uploads|embed'=>array(
						'plr'=>'gallery_embed','sgl'=>'gallery_embed','title'=>'Embed Gallery','titleCol'=>'title'/*,'sortCol'=>'dispOrder'*/,'pgActionReq'=>0,'altRefType'=>'galleryEmbed')),'_gallery_uploads');
					}
					//add gallery page links if there are gallery items in the asset select list
					if(table_exists('_gallery_uploads') && !empty($_SESSION['sitePanels']['_gallery_uploads']) && empty($_SESSION['sitePanels']['_gallery_uploads']['noGalleryPgLinks'])){
						$selectOpts=array_push_after($selectOpts,array('_gallery_uploads|link'=>array(
						'plr'=>'gallery_link','sgl'=>'gallery_link','title'=>'Link to Gallery Page','titleCol'=>'title'/*,'sortCol'=>'dispOrder'*/,'pgActionReq'=>0,'altRefType'=>'galleryPage')),'_gallery_uploads');
					}
					//add image flex-container as the first select option if available - 11/6/20
					if(accessData('imageGridInsertOption') || $_SESSION['sitePanels'][$curPanel]['imageGridInsert']){#error_log('imageGridInsert');
						$selectOpts=array_merge(array('image_grid'=>array('plr'=>'image_grid','sgl'=>'image_grid','title'=>'Embed Image Grid','titleCol'=>'','pgActionReq'=>0,'altRefType'=>'imageGrid')),$selectOpts);
					}
				}
			}
         #errorLogArray($selectOpts);
		break;
		case 'linkRefSelect':
		case 'actionSelect':
			//if there are any items available, list them here - start with the default table name
			if(empty($args[$curOpt['sgl'].'Tables'])){$args[$curOpt['sgl'].'Tables']=array($curTable);}
			foreach($args[$curOpt['sgl'].'Tables'] as $curTable){ #error_log($curTable);
				//11-6-20 - create image grid insert select options 2 to 4 images
				if($curTable=='image_grid'){
					for($i=2;$i<=4;$i++){
						$html.='<option value="__EMBED__<div class=\'flex-gallery flex-gallery-'.$i.'col\'>';
						for($ii=1;$ii<=$i;$ii++){$html.='<div><img src=\'/_uploads/_defaults/_source/flex-gallery-default.png\' width=\'500\' height=\'500\' /></div>';}
						$html.='</div>">'.$i.' Images</option>';
					}
					continue;
				}
				//special select item ordering & display for _page_setup records
				$pDispOrder=$curTable=='_page_setup'&&$_SESSION['sitePanels']['_page_setup']['assetOps']['listByDispOrder']?1:0;
				if($curOpt['sgl']!='contentfile'){
					$ckTable=explode('|',$curTable);
					//include an image asset if available - if included, asset insert links will use an image - NOTE that titleCol and sortCol MIGHT be a comma separated list of columns, so process those before adding to query
					$qString="SELECT `id`,".($curOpt['catPages']||$ckTable[0]=='_page_setup'?'`lookupURL`,':'').($pDispOrder?'`pageOrder`,`homePg`,':'').($curOpt['catPages']?'`subcat`,':'').
					"`".str_replace(',','`,`',$curOpt['titleCol'])."`".($curOpt['assetImgCol']?",`".$curOpt['assetImgCol']."`":"").($curOpt['dateCol']?",`".$curOpt['dateCol']."`":"");
					//include itemNum if this is a store item and item numbers are being used 
					if($ckTable[0]=='_estore_items' && accessData('estoreSetup','itemNums')){$qString.=",`itemNum`";}
					//NOTE - we SHOULD allow items that DO NOT have a dispOrder value to appear in the list - for example, some files may not have a category and thus not appear in the file library BUT they should be accessible here
					#$qString.=" FROM `".($curOpt['catPages']?'_categories':$ckTable[0])."` WHERE `approved`='1' AND `".str_replace(',',"`!='' AND `",($curOpt['sortCol']&&!$curOpt['noDispOrder']?$curOpt['sortCol']:$curOpt['titleCol']))."`!=''"; 
					$qString.=" FROM `".($curOpt['catPages']?'_categories':$ckTable[0])."` WHERE "./*`approved`='1' AND*/" `".str_replace(',',"`!='' AND `",$curOpt['titleCol'])."`!=''"; 
					//if we're looking for category based pages instead of regular record based pages for the current table
					if($curOpt['catPages']){$qString.=" AND `group`='".$ckTable[0]."'";}
					//setup media type check for media and file lists when searching the _media_uploads table
					if($ckTable[0]=='_media_uploads'){$qString.=" AND `isMedia`='".(strpos($curOpt['plr'],'media')===0?'1':'0')."'".(strpos($curOpt['plr'],'file')===0?" AND `libfile_1`!=''":'');}
					//if $curOpt['pgActionReq']==1, then the current item MUST be have a page type action to be included in the select list
					#if($curOpt['pgActionReq']==1){$qString.=" AND (`action` LIKE 'html|%' OR `action` LIKE 'mixed|%' OR `action` LIKE 'alias|%' OR `action` LIKE 'preset|%')";}
					if($curOpt['pgActionReq']==1){$qString.=" AND (`action` LIKE 'html|%' OR `action` LIKE 'mixed|%' OR `action` LIKE 'preset|%' OR `action` LIKE 'weblink|%')";}
					//if another custom filter was provided, add it here
					if($curOpt['filter']){$qString.=" AND ".$curOpt['filter'];}
					//if store items, and should be listed by item number, process accordingly
					if($pDispOrder){$qString.=" ORDER BY `pageOrder`='STAND ALONE', `pageOrder`+0 ASC, `title` ASC";}
					elseif($ckTable[0]=='_estore_items' && $_SESSION['sitePanels'][$ckTable[0]]['listByItemNum']){$qString.=" ORDER BY `itemNum` ASC";}
					else{$qString.=" ORDER BY `".str_replace(',','`,`',($curOpt['dateCol']?$curOpt['dateCol']:($curOpt['sortCol']&&!$curOpt['noDispOrder']?$curOpt['sortCol']:$curOpt['titleCol'])))."` ".($curOpt['sortDir']?$curOpt['sortDir']:'ASC');}
					//search and list found records
					#error_log($qString);
					$altDbOpen=accessData('altTableDbCheck','connect',$ckTable[0]); //connect to alternate database if needed
					$fRes=processDB('query',$qString);
               if($altDbOpen){connectDB();$altDbOpen=0;/*error_log($ckTable[0].' : '.processDB('rowCt',$fRes));*/}
				}
				if(($curOpt['sgl']=='contentfile' && $args['useContentfiles']) || processDB('rowCt',$fRes)>0){
					//if there is more than one file table represented, split the list into optgroups
					if(count($args[$curOpt['sgl'].'Tables'])>1){$html.='<optgroup label="'.ucwords(str_replace("_"," ",$_SESSION['sitePanels'][$curTable]['plr'])).'">';}
					//process file list if this is contentfile list
					if($curOpt['sgl']=='contentfile'){
						$dirFiles=fileArray($_SERVER['DOCUMENT_ROOT']."/",0,"xml txt ico gif");
						foreach($dirFiles as $curFile){$html.='<option value="'.$curFile.'"'.(($checkOpt[0]==$curOpt['sgl'] && $checkOpt[1]==$curFile)?' selected':'').'>'.$curFile.'</option>';}
					}else{
						//now add any available files from this table
						while($fRow=processDB('assoc',$fRes)){
							//create the option title - if titleCol has more than one column reference, combine them to create the title
							$optTitle=""; 
							//include page order prefix if needed
							if($pDispOrder&&!$fRow['homePg']&&$fRow['pageOrder']!='STAND ALONE'){$optTitle.=processOrderPos($fRow['pageOrder'],'decode').'. &#x203a; ';}
							//setup title text
							$tCols=explode(',',$curOpt['titleCol']); foreach($tCols as $ctCol){$optTitle.=($optTitle&&!$pDispOrder?' - ':'').$fRow[$ctCol];}
							//if a dateCol was specified, add it as a title prefix
							if($curOpt['dateCol']){$optTitle=date("n/j/y",$fRow[$curOpt['dateCol']]).'&nbsp;&#x203a;&nbsp;'.$optTitle;}
							//indent the current option title if this is a subcat
							if($curOpt['catPages']&&$fRow['subcat']){$optTitle='&nbsp;&#x203a;&nbsp;'.$optTitle;}
							//include itemNum if this is a store item
							if($fRow['itemNum']){
								if($_SESSION['sitePanels'][$ckTable[0]]['listByItemNum']){$optTitle=$fRow['itemNum'].'&nbsp;&#x203a;&nbsp;'.$optTitle;}
								else{$optTitle.='&nbsp;&#x203a;&nbsp;'.$fRow['itemNum'];}
							}
							//include the current table name in the option value
							if($step=='linkRefSelect'){
								//if the current asset link is based on category pages for the current table, set that up here, otherwise setup asset link via prepActionLink below
								if($curOpt['catPages']){#error_log('ere');
									$catLink=$_SESSION['sitePanels'][$curTable]['catLink'];
									$cLink=$catLink==1?'/':($catLink=='curPanel'?'/'.$curTable.'/':($catLink?$catLink:'')).$fRow['lookupURL'];
								}else{
									$actPfx=$curOpt['actPfx']?$curOpt['actPfx']:$curOpt['sgl'];
									$act=$actPfx.'|'.$fRow['id'].'|'.$curTable; #error_log($act);
									$ref=$args['refLinkType']?$args['refLinkType']:($curOpt['altRefType']?$curOpt['altRefType']:"href");
									$cLink=prepActionLink(0,$act,$ref,$fRow[$tCols[0]]);
									//if an asset image is available, include that data
									if(isset($_SESSION['sitePanels'][$curTable]['assetOps']['assetImgCol']) && !empty($fRow[$_SESSION['sitePanels'][$curTable]['assetOps']['assetImgCol']])){ 
										#### NOTE - WE ASSUME THIS IMAGE COLUMN POINTS TO AN IMAGE THAT HAS ALREADY BEEN OPTIMIZED ####
										#$imgData=imageOutput(array('outputFolder'=>'assetLinks','src'=>$fRow[$_SESSION['sitePanels'][$curTable]['assetOps']['assetImgCol']],
										#'maxW'=>$_SESSION['mediaDef']['assetLink']['maxW'],'maxH'=>$_SESSION['mediaDef']['assetLink']['maxH'],'format'=>'png','output'=>"array",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0));
										if(file_exists($_SERVER['DOCUMENT_ROOT'].$fRow[$_SESSION['sitePanels'][$curTable]['assetOps']['assetImgCol']])){
                                 if($imgData=getimagesize($_SERVER['DOCUMENT_ROOT'].$fRow[$_SESSION['sitePanels'][$curTable]['assetOps']['assetImgCol']])){
                                    $cLink.='*'.$fRow[$_SESSION['sitePanels'][$curTable]['assetOps']['assetImgCol']].'*'.$imgData[0].'*'.$imgData[1];
                                 }
                              }
									}
								}
								#error_log($cLink);
								$html.='<option value="'.$cLink.'">'.$optTitle.'</option>';
							}elseif($step=='actionSelect'){ //for category based page links, include '_categories' in the reference data instead of the current table name
								$curRecSelected=($checkOpt[0]==$curOpt['sgl'] && $checkOpt[1].'|'.$checkOpt[2]==$fRow['id'].'|'.($curOpt['catPages']?'_categories':$curTable))?1:0;
								$html.='<option value="'.$fRow['id'].'|'.($curOpt['catPages']?'_categories':$curTable).'"'.($curRecSelected?' selected':'').'>'.$optTitle.'</option>';
								if($curRecSelected){$GLOBALS['curRecSelectTitle']=$optTitle;} //save the current record title in a global for possible page titling use (currently for global_metadata panel display)
								//add extra SEO pages, related to the current page, if needed
								if(!empty($args['seoPages'])){ 
									//check for form completion pages
									if(($curTable=='_page_setup' && file_exists($_SERVER['DOCUMENT_ROOT'].'/content/forms/'.$fRow['lookupURL'].'.php')) || $curTable=='_form_setup'){
										#error_log($_SERVER['DOCUMENT_ROOT'].'/content/forms/'.$fRow['lookupURL'].'.php');
										$curRecSelected=($checkOpt[0]==$curOpt['sgl'] && $checkOpt[1].'|'.$checkOpt[2]==$fRow['id'].'-complete|'.$curTable)?1:0;
										$html.='<option value="'.$fRow['id'].'-complete|'.$curTable.'"'.($curRecSelected?' selected':'').'>'.$optTitle.' &#x203a; Form Submitted</option>';
										if($curRecSelected){$GLOBALS['curRecSelectTitle']=$optTitle.' &#x203a; Form Submitted';} //save the current record title in a global
									}
									//add any category pages - if categories are being used as independent subpages under the current page, there will be a value for catLink in the sitePanels data
									if($curTable=='_page_setup'){
										if($pgTbl=accessData('pageTableCheck',$fRow['lookupURL'])){
											if($_SESSION['sitePanels'][$pgTbl]['catLink']){ #error_log('page categories found for: '.$optTitle);
												$cCkRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$pgTbl."' ORDER BY `title` ASC"); #`dispOrder`+0 ASC"
												while($cCkRow=processDB('assoc',$cCkRes)){
													$curRecSelected=($checkOpt[0]==$curOpt['sgl'] && $checkOpt[1].'|'.$checkOpt[2]==$cCkRow['id'].'-category|'.$curTable)?1:0;
													$html.='<option value="'.$cCkRow['id'].'-category|'.$curTable.'"'.($curRecSelected?' selected':'').'>'.$optTitle.' &#x203a; '.$cCkRow['title'].'</option>';
													if($curRecSelected){$GLOBALS['curRecSelectTitle']=$optTitle.' &#x203a; '.$cCkRow['title'];} //save the current record title in a global
												}
											}
											if($pgTbl=='_estore_items'){#error_log('add fixed cats');
												$presetCats=accessData('estoreSetup','presetCats');
												foreach($presetCats as $cKey => $cTtl){
													$curRecSelected=($checkOpt[0]==$curOpt['sgl'] && $checkOpt[1].'|'.$checkOpt[2]==$cKey.'-presetcat|'.$curTable)?1:0;
													$html.='<option value="'.$cKey.'-presetcat|'.$curTable.'"'.($curRecSelected?' selected':'').'>'.$optTitle.' &#x203a; '.$cTtl.'</option>';
													if($curRecSelected){$GLOBALS['curRecSelectTitle']=$optTitle.' &#x203a; '.$cTtl;} //save the current record title in a global
												}
											}
										}
									}
								}
							}
						}
						//add additional special case SEO pages if needed -> category pages (including fixed cats for estore) and estore checkout pages
						if(!empty($args['seoPages'])){
							$addPages=array();
							if($curTable=='_page_setup'){
								if(accessData('estoreActive') && table_exists('_estore_items')){ //add checkout pages
									$ckoutPgs=array('Checkout &#x203a; Cart'=>'estore-cart','Checkout &#x203a; Shipping'=>'estore-shipping','Checkout &#x203a; Billing'=>'estore-billing','Checkout &#x203a; Review'=>'estore-review');
									#if(in_array('pp',accessData('paymentOptions'))){$ckoutPgs['Checkout &#x203a; PayPal Standard']='estore-ppcheckout';}
									#if(in_array('ppxpress',accessData('paymentOptions'))){$ckoutPgs['Checkout &#x203a; PayPal Express']='estore-ppxpress';}
									$addPages=array_merge($addPages,$ckoutPgs,array('Checkout &#x203a; Complete'=>'estore-complete'));
								}
							}
							## FUTURE ADDITIONAL SEO SPECIAL PAGES GO HERE - NOTE, USE PAGE NAMES AS table_id VALUE - NOT NUMBERS TO AVOID CONFLICTS WITH NORMAL _page_setup RECORDS ##
							if($addPages){
								foreach($addPages as $aPgTtl => $aPgKey){
									$curRecSelected=($checkOpt[0]==$curOpt['sgl'] && $checkOpt[1].'|'.$checkOpt[2]==$aPgKey.'|'.$curTable)?1:0;
									$html.='<option value="'.$aPgKey.'|'.$curTable.'"'.($curRecSelected?' selected':'').'>'.$aPgTtl.'</option>';
									if($curRecSelected){$GLOBALS['curRecSelectTitle']=$aPgTtl;} //save the current record title in a global
								}
							}
						}
					}
					//close the optgroup if more than one table was provided
					if(count($args[$curOpt['sgl'].'Tables'])>1){$html.='</optgroup>';}
				}
			}
		break;
	}
	//return generated and updated content
	return array($html,$args,$selectOpts);
}

//11-6-20 - insert a flex-grid of selected images
function dbImageGrid($act=0,$args=array()){

}

//function for choosing between an input URL, a file download, or play media 
function dbLinkReference($act=0,$args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html=""; 
   $linkRefCk='linkRef'.(!empty($args['skipTR'])?'NoTR':'');
   $inputName="#INPUTNAME#"; $editorInputName="#EDITORINPUTNAME#";
   $inputNameReal='linkRef'.createID(10); $editorInputNameReal=buildCommon($args,'inputName');  
   if(empty($GLOBALS[$linkRefCk])){
      //skip the table row/cell setup if requested
      if(!empty($args['skipTR'])){
         $html.='<div class="assetLinkBkgd">';
      }else{
         $html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').($args['trClass']?' class="'.$args['trClass'].'"':'').($args['trStyle']?' style="'.$args['trStyle'].'"':'').'><td class="bodyPlain" align="right" valign="top">&nbsp;</td>';
         $html.='<td align="left" valign="top">';
      }
      //create setup options array and assign returned values
      $vals=dbLinkOptsSetup('linkRefSetup',$args);
      $html.=$vals[0]; $args=$vals[1]; $selectOpts=$vals[2];
      //setup select groups
      $html.='<div style="padding-bottom:3px;text-align:center;">
         <span class="bodySmallBold" style="color:#'.($args['skipTR']?'fff':'005227').';">'.
         ($args['refListTitle']?$args['refListTitle']:($args['pagesOnly']?'Content Area':(!$args['refHideInsert']?'Insert&nbsp;Resource&nbsp;Link':'Resource&nbsp;Link&nbsp;Reference'))).
         ':</span>&nbsp;<select name="'.$inputName.'_select" id="'.$inputName.'_select" onchange="'.$inputName.'LinkSelectUpdate(this.value);" style="max-width:280px;"><option value="">-- Select One --</option>';
         //check for select list availability
         foreach($selectOpts as $curTable => $curOpt){
            $ckTable=explode('|',$curTable); #error_log('ckTable: '.$ckTable[0]); //separate db table name from other possible included values
            $curOptTitle=$curOpt['title'];
            if(!$args['no'.ucfirst($curOpt['plr'])] && ($ckTable[0]=='image_grid' || table_exists($ckTable[0]) || $args[$curOpt['sgl'].'Tables'])){$html.='<option value="'.$curOpt['sgl'].'">'.$curOptTitle.'</option>';}
         }
         $html.='</select>
      </div>';
      //setup asset option select lists
      foreach($selectOpts as $curTable => $curOpt){
         $ckTable=explode('|',$curTable); //separate db table name from other possible included values
         //add file download option if available - either look for the default table, OR look for a provided list of file table names
         if(!$args['no'.ucfirst($curOpt['plr'])] && ($ckTable[0]=='image_grid' || table_exists($ckTable[0]) || $args[$curOpt['sgl'].'Tables'])){
            #error_log('process entries for '.$curOpt['plr']);
            $html.='<div id="'.$inputName.'_div_'.$curOpt['sgl'].'" style="display:none;padding-bottom:4px;text-align:right;">
               <span'.($args['skipTR']?' style="color:#fff;"':' class="bodySmallItalic"').'><!--&#x203a;&nbsp;-->Select&nbsp;'.ucwords(str_replace("_"," ",$curOpt['sgl'])).':</span>&nbsp;<select name="'.$inputName.'_'.$curOpt['sgl'].'" id="'.$inputName.'_'.$curOpt['sgl'].'"
               onchange="'.$inputName.'LinkSubSelectUpdate(this.value,$(\'#'.$inputName.'_'.$curOpt['sgl'].' option:selected\').text(),\''.ucwords(str_replace("_"," ",$curOpt['sgl'])).'\');" style="max-width:280px;"><option value="">-- Select One --</option>';
               //create select options array and assign returned values
               $vals=dbLinkOptsSetup('linkRefSelect',$args,$curOpt,$curTable);
               $html.=$vals[0]; #$args=$vals[1]; $selectOpts=$vals[2];
               //close select list
               $html.='</select>
            </div>';
         }
      }
      //add text input field for URL reference display AND/OR immediate link insertion button
      $html.='<div style="display:none;text-align:center;" id="'.$inputName.'_link_div">';
      if(empty($args['refHideInsert'])){
         $html.='<div style="padding-bottom:3px;">
            <a id="'.$inputName.'_link_insert" href="javascript:'.$inputName.'insertLink();"
            class="'.($args['skipTR']?'editorButton':'bodySmallHot underlineHover').'" '.($args['skipTR']?'':'style="font-style:italic;"').'
            ><!--&#x203a;-->&#x00bb; Insert <span id="'.$inputName.'_link_title_pfx">Link to </span>Selected <span name="'.$inputName.'_link_title" id="'.$inputName.'_link_title"></span></a>
         </div>';
      }
      if(!empty($args['refShowData'])){
         $html.='<span class="bodySmallItalic" style="float:left;">Link Data:&nbsp;</span><textarea 
         name="'.$inputName.'_link_data" id="'.$inputName.'_link_data" type="text" cols="30" rows="2"></textarea>';
      }
      $html.='</div>';
      //add javascript for opening and closing divs
      $html.='<script type="text/javascript">
         var '.$inputName.'_curType="";
         var '.$inputName.'_curTitle="";
         var '.$inputName.'_curLink="";
         function '.$inputName."LinkSelectUpdate(actSelect){\n";
            $html.=$inputName."_curType=actSelect;\n";
            foreach($selectOpts as $curTable => $curOpt){
               $ckTable=explode('|',$curTable); //separate db table name from other possible included values
               if(!$args['no'.ucfirst($curOpt['plr'])] && ($ckTable[0]=='image_grid' || table_exists($ckTable[0]) || $args[$curOpt['sgl'].'Tables'])){$html.="$('#".$inputName."_div_".$curOpt['sgl']."').css('display','none');\n";}
            }
            $html.="$('#".$inputName."_div_'+actSelect).css('display','block');
            $('#".$inputName."_'+actSelect).val('');
            $('#".$inputName."_link_title').html('');";
            if(!empty($args['refShowData'])){$html.="$('#".$inputName."_link_data').val('');\n";}
            $html.="$('#".$inputName."_link_div').css('display','none');
         }
         function ".$inputName."LinkSubSelectUpdate(actSelect,linkTitle,linkType){console.log(actSelect+', '+linkTitle+', '+linkType);
            ".$inputName."_curLink=actSelect;
            ".$inputName."_curTitle=linkTitle;
            $('#".$inputName."_link_title_pfx').css('display',(linkType.indexOf('Embed')!==-1||linkType.indexOf('Grid')!==-1?'none':'inline'));
            $('#".$inputName."_link_title').html(linkType);\n";
            if(!empty($args['refShowData'])){$html.="$('#".$inputName."_link_data').val(actSelect);\n";}
            $html.="$('#".$inputName."_link_div').css('display','block');
         }
         function ".$inputName."LinkTitle(){
            switch(".$inputName."_curType){\n";
            foreach($selectOpts as $curOpt){
               $html.='case "'.$curOpt['sgl'].'": return "'.prepActionLink(0,ucwords(str_replace("_"," ",$curOpt['sgl'])),"txt").'"; break;'."\n";
            }
         $html.="}
         }
         //NOTE that this reference will fail if more than one HTML editor on a page, so we're assuming only ONE.  Using a generic variable to make this accessible to media & file manager plugins within the tinyMCE instance
         function ".$inputName."insertLink(){
            mediaThmLnk=0;
            //if this link has embed code, process here, regardless of any selections in the editor
            if(".$inputName."_curLink.indexOf('__EMBED__')!=-1){
               lnk=".$inputName."_curLink.split('EMBED__')[1];
            }else{
               lnkTitle=tinyMCE.get('".(!$act?'db__':'').$editorInputName.($act?'_html':'')."').selection.getContent();
               if(lnkTitle==''){ //nothing selected in editor, so use link item title as text or use asset image if available
                  lnkTitle=".$inputName."_curTitle;
                  if(".$inputName."_curLink.indexOf('*')!=-1){ //alert('has asset image');
                     mediaThmLnk=1;
                     aImg=".$inputName."_curLink.split('*');
                     lnkTitle='<img src=\"'+aImg[1]+'\" width=\"'+aImg[2]+'\" height=\"'+aImg[3]+'\" alt=\"media overlay\" class=\"media_thumb_admlnk\" />';
                     ".$inputName."_curLink=aImg[0];
                  }
               }else{ //if something was selected in the editor, make sure the link created for it is free of extra parameters
                  ".$inputName."_curLink=".$inputName."_curLink.split('*')[0];
               }
               lnk='<a href=\"'+".$inputName."_curLink+'\" class=\"'+(mediaThmLnk==1?'media':'text')+'_admlnk\">'+lnkTitle+'</a>';".'
            }
            if(typeof(mcePosBookmark)!="undefined" && mcePosBookmark!=0){tinyMCE.get("'.(!$act?'db__':'').$editorInputName.($act?'_html':'').'").selection.moveToBookmark(mcePosBookmark);}
            tinyMCE.execInstanceCommand("'.(!$act?'db__':'').$editorInputName.($act?'_html':'').'","mceInsertContent", false, lnk);'."
         }
      </script>\n<!--END_ASSET_LINK_INPUTS-->";
      //now return whatever HTML was generated
      $html.=$args['skipTR']?'</div>':'</td></tr>';
      $GLOBALS[$linkRefCk]=$html;
   }
   return str_replace($inputName,$inputNameReal,str_replace($editorInputName,$editorInputNameReal,$GLOBALS[$linkRefCk]));
}

//function for choosing between an input URL, a file download, or play media 
function dbActionSelectSetup($args=array()){ 
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html=""; $checkOpt=array();
	//setup common code and record previous data in oldValues
	$inputName=buildCommon($args,'inputName');
	if(empty($args['panelDisp'])){
		if(!empty($row[$inputName])){
			$_SESSION['oldValues'][$inputName]=$row[$inputName];
			$checkOpt=explode('|',$row[$inputName],3); //populate checkOpt with saved value
		}
		if(!empty($args['htmlOnly'])){$args['title']=str_replace('Action','Content',$args['title']);}
		else{$args['title']='<span style="position:relative;top:3px;">'.$args['title'].':</span>';}
		$html=buildCommon($args,'open',1);
		$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="VARCHAR(255)" />';
	}
	//if checkOpt is an empty array, see if any default action option was sent and use it
	if(count($checkOpt)==0 && $args['defAction']){//error_log('defAction: '.$args['defAction']);
		if(is_array($args['defAction'])){$checkOpt=$args['defAction'];}
		elseif(strpos($args['defAction'],'|')!==false){$checkOpt=explode('|',$args['defAction'],3);}
		else{$checkOpt[]=$args['defAction'];}
	}
	//convert actions tagged as mixed to html AND mark this entry as htmlOnly
	if($checkOpt[0]=='mixed'){$checkOpt[0]='html';$args['htmlOnly']=1;}
	//convert actions tagged as overlay to html
	#if($checkOpt[0]=='overlay'){$checkOpt[0]='html';}
	//create setup options array and assign returned values
	$vals=dbLinkOptsSetup('actionSetup',$args);
	$html.=$vals[0]; $args=$vals[1]; $selectOpts=$vals[2];
	//setup select groups - if NOT htmlOnly
	$html.='<div style="padding-bottom:4px;'.($args['htmlOnly']?'display:none;':'').'">'.($args['panelDisp']?'<h3 style="margin:10px 0px 0px 0px;">Content Area &#x203a;&nbsp; ':'').'
		<select name="'.$inputName.'_select" id="'.$inputName.'_select" onchange="'.$inputName.'SelectUpdate(this.value);'.$args['onchange'].'" style="'.($args['selectStyle']?$args['selectStyle']:(!$args['panelDisp']?'max-width:220px;':'width:240px;')).'">'.
		(!$args['htmlOnly']?'<option value="">'.(!$args['panelDisp']?'-- No Action --':'Select a content area').'</option>':'');
		//include html editor if not prohibited
		if(empty($args['panelDisp']) && !$args['noHTML'] && (!$args['actionOpts']||in_array('html',$args['actionOpts']))){$html.='<option value="html"'.($checkOpt[0]=='html'?' selected':'').'>New Content Page</option>';}
		//check for select list availability
		foreach($selectOpts as $curTable => $curOpt){
         if(empty($curOpt['titleCol'])){continue;}
			$ckTable=explode('|',$curTable); //error_log($curTable.' - '.$curOpt['title'].' - '.$checkOpt[0]);
			if(empty($args['actionOpts'])||in_array($ckTable[0],$args['actionOpts'])){
				if(empty($args['htmlOnly']) && !$args['no'.ucfirst($curOpt['plr'])] && (($curOpt['sgl']=='contentfile' && $args['useContentfiles']) || table_exists($ckTable[0]) || $args[$curOpt['sgl'].'Tables'])){
					$curOptTitle=$curOpt['title'];
					if(!empty($args['pagesOnly'])){$curOptTitle=str_replace('Link to','',$curOptTitle); $curOptTitle.='s';}
					$curGroupSelected=$checkOpt[0]==$curOpt['sgl']?1:0;
					$html.='<option value="'.$curOpt['sgl'].'"'.($curGroupSelected?' selected':'').'>'.$curOptTitle.'</option>';
					if($curGroupSelected){$GLOBALS['curGroupSelectTitle']=$curOptTitle;} 
				}
			}
		}
		//include weblink option if not prohibited
		if(empty($args['panelDisp']) && !$args['htmlOnly'] && !$args['noWeblink'] && (!$args['actionOpts'] || in_array('weblink',$args['actionOpts']))){$html.='<option value="weblink"'.($checkOpt[0]=='weblink'?' selected':'').'>Go To Weblink</option>';}
      //include any custom options provided in arguments - cavcom 4-9-24
      if(!empty($args['extraOpts'])){
         #foreach($args['extraOpts'] as $optK => $optV){$html.='<option value="'.$optK.'"'.($checkOpt[0]==$optK?' selected':'').'>'.$optV.'</option>';}
         foreach($args['extraOpts'] as $xopt){$html.='<option value="'.$xopt.'"'.($checkOpt[0]==$xopt?' selected':'').'>'.$xopt.'</option>';}
      }
		$html.='</select>'.($args['panelDisp']?'</h3>':'').'
	</div>';
	//setup PAGE, file, gallery and media option select lists
	foreach($selectOpts as $curTable => $curOpt){
		$ckTable=explode('|',$curTable); //separate db table name from other possible included values
		//add current selet type options if available - either look for the default table, OR look for a provided list of file table names
		if(empty($args['htmlOnly']) && !$args['no'.ucfirst($curOpt['plr'])] && ($curOpt['sgl']=='contentfile' || table_exists($ckTable[0]) || $args[$curOpt['sgl'].'Tables'])){
			$html.='<div id="'.$inputName.'_div_'.$curOpt['sgl'].'" style="display:'.($checkOpt[0]==$curOpt['sgl']?'block':'none').';">'.
				($args['panelDisp']?'<h3 style="margin:5px 0px 0px 0px;">':'<'.($args['blockTitles']?'div':'span').' class="bodySmallItalic"'.($args['blockTitles']?' style="padding-bottom:4px;"':'').'>Select ').ucwords(str_replace('_',' ',$curOpt['sgl'])).
				($args['panelDisp']?' &#x203a;&nbsp; ':':</'.($args['blockTitles']?'div':'span').'>').' <select class="'.$curOpt['sgl'].'" name="'.$inputName.'_'.$curOpt['sgl'].'" id="'.$inputName.'_'.$curOpt['sgl'].
				'" style="'.($args['selectStyle']?$args['selectStyle']:(!$args['panelDisp']?'max-width:220px;':'width:240px;')).'"'.($args['panelDisp']||$args['onchange']?' onchange="'.($args['panelDisp']?$inputName.'PageEdit(this.value);':'').$args['onchange'].'"':'').
				'><option value="">'.($args['panelDisp']?'Select a '.str_replace('_',' ',$curOpt['sgl']):'-- Select One --').'</option>';
				//create select options array and assign returned values
				$vals=dbLinkOptsSetup('actionSelect',$args,$curOpt,$curTable,$checkOpt);
				$html.=$vals[0]; #$args=$vals[1]; $selectOpts=$vals[2];
				//close select list
				$html.='</select>'.($args['panelDisp']?'</h3>':'').'
			</div>';
		}
	}
	if(empty($args['panelDisp'])){
		//add weblink input if not prohibited
		if(empty($args['htmlOnly']) && empty($args['noWeblink'])){
			$html.='<div id="'.$inputName.'_div_weblink" style="display:'.($checkOpt[0]=='weblink'?'block':'none').';">
			<span class="bodySmallItalic">Weblink:</span> <input type="text" name="'.$inputName.'_weblink" id="'.$inputName.'_weblink" maxlength="250" value="'.($checkOpt[0]=='weblink'&&$checkOpt[1]?str_replace('"',"'",$checkOpt[1]):'').'"'.
         'style="'.($args['selectStyle']?$args['selectStyle']:(!$args['panelDisp']?'max-width:220px;':'width:240px;')).'" />
			</div>';
		}
		//include html editor if not prohibited
		if(!$args['noHTML']){
			//start by defining the content and revert inputs - IF NEEDED - the content for them (if any) will be set in the process_prep script
			if(!$row[$inputName.'Content']){$html.='<input type="hidden" name="type__'.$inputName.'Content" id="type__'.$inputName.'Content" value="TEXT" /><input type="hidden" name="db__'.$inputName.'Content" id="db__'.$inputName.'Content" value="" />';}
			if(!$row[$inputName.'Revert']){$html.='<input type="hidden" name="type__'.$inputName.'Revert" id="type__'.$inputName.'Revert" value="TEXT" /><input type="hidden" name="db__'.$inputName.'Revert" id="db__'.$inputName.'Revert" value="" />';}
			$html.='<div id="'.$inputName.'_div_html" style="display:'.($checkOpt[0]=='html'?'block':'none').';">';
				//setup html editor - NOTE that existing HTML is sent as it may be modified
				$html=htmlEditorBuild(1,$inputName,$args,$html);
				//add overlay option if allowed
				if(!empty($args['showOverlay'])){
					ob_start(); ?>
					<div style="margin:6px 0px 3px 0px;padding:3px 0px 3px 10px;width:<?php print (recordEdit('HTMLeditorW')?recordEdit('HTMLeditorW'):accessData('HTMLeditorW'))+15; ?>px;" class="borderRoundSM barBlue">
                  <label for="db__overlay">Show Page in Overlay:</label>
						<input type="checkbox" name="db__overlay" id="db__overlay" value="1"<?php print $row['overlay']?' checked':''; ?> style="position:relative;top:2px;" />
                  <input type="hidden" value="TINYINT(1)" id="type__overlay" name="type__overlay" />
                  <?php if(empty(accessData('structure','hideOverlayPosition'))){ ?>
                  <label for="db__overlayTop" style="margin-left:17px;">Overlay Top Align:</label>
						<input type="checkbox" name="db__overlayTop" id="db__overlayTop" value="1"<?php print $row['overlayTop']?' checked':''; ?> style="position:relative;top:2px;" />
                  <input type="hidden" value="TINYINT(1)" id="type__overlayTop" name="type__overlayTop" />
                  <?php } if(empty(accessData('structure','hideOverlaySizeOpts'))){ 
							$ifm=is_string(accessData('structure','showOverlay'))?0:1;
							?><span style="margin-left:17px;">Overlay Custom <?php print $ifm?'Size':'Width'; ?>:
							<input type="text" style="width:30px;" value="<?php print $row['overlayW']?$row['overlayW']:($ifm?accessData('overlayW'):''); ?>" id="db__overlayW" name="db__overlayW" />
							<input type="hidden" value="INT(4)" id="type__overlayW" name="type__overlayW" />px
							<?php if($ifm){ ?> X
                        <input type="text" style="width:30px;" value="<?php print $row['overlayH']?$row['overlayH']:accessData('overlayH'); ?>" id="db__overlayH" name="db__overlayH" />px</span>
                        <input type="hidden" value="INT(4)" id="type__overlayH" name="type__overlayH" /><?php 
                     }/*else{ ?><span style="margin-left:4px;color:#555;font-style:italic;">(optional, default width is used if blank)</span><?php }*/
						} ?>
					</div>
					<?php $html.=ob_get_clean();
				}
				//add password protect option if allowed
				if(!empty($args['pswdAccess'])){
					ob_start(); ?>
					<div style="margin:6px 0px 3px 0px;padding:3px 0px 3px 10px;width:<?php print (recordEdit('HTMLeditorW')?recordEdit('HTMLeditorW'):accessData('HTMLeditorW'))+15; ?>px;" class="borderRoundSM barRed">Page Access Password<!-- (if used)-->:
						<input type="text" style="width:150px;" value="<?php print $row['pswdAccess']?decryptData(accessData('encstr'),$row['pswdAccess']):''; ?>" id="db__pswdAccess" name="db__pswdAccess" />
						<a href="javascript:$('#db__pswdAccess').val('');" class="bodySmallHot">clear field</a>
						<input type="hidden" value="VARCHAR(255)" id="type__pswdAccess" name="type__pswdAccess" />
					</div>
					<?php $html.=ob_get_clean();
				}
				
			$html.='</div>';
		}
	}
	//add javascript for opening and closing divs
	$html.='<script type="text/javascript">
		function '.$inputName."SelectUpdate(actSelect){\n";
			if(empty($args['htmlOnly']) && empty($args['noWeblink'])){$html.="$('#".$inputName."_div_weblink').css('display','none');\n";}
			foreach($selectOpts as $curTable => $curOpt){
				$ckTable=explode('|',$curTable); //separate db table name from other possible included values
				if(empty($args['htmlOnly']) && empty($args['no'.ucfirst($curOpt['plr'])]) && (($curOpt['sgl']=='contentfile' && $args['useContentfiles']) || table_exists($ckTable[0]) || $args[$curOpt['sgl'].'Tables'])){$html.="$('#".$inputName."_div_".$curOpt['sgl']."').css('display','none');\n";}
			}
			if(!$args['noHTML']){$html.="$('#".$inputName."_div_html').css('display','none');\n";}
			$html.="$('#".$inputName."_div_'+actSelect).css('display','block'); ".(!$args['panelDisp']?'opener.checkPopSize();':'')."
		}";
		$html.="
	</script>";
	//now return whatever HTML was generated
	return $html.(!$args['panelDisp']?buildCommon($args,'close'):'');
}

//setup a display only table row - NOTE that the d
function dbDisplayOnlySetup($args=array()){
	global $curPanel, $recordID, $row; $html="";
	$inputName=buildCommon($args,'inputName');
	$html=buildCommon($args,'open',$args['valign']=='middle'?0:1);
	if(!empty($args['DBcol']) && !empty($row[$args['DBcol']])){
		if(!empty($args['encryptKey'])){
			$txt=str_replace('"',"'",decryptData($args['encryptKey'],$row[$args['DBcol']]));
		}else{
			$txt=str_replace('"',"'",$row[$args['DBcol']]);
		}
	}elseif(!empty($args['defText'])){
		$txt=$args['defText'];
	}elseif(!empty($args['dispText'])){
      $txt=$args['dispText'];
   }

	//if a hidden input should be included to hold data, add that here and use whatever $txt value was generated above
	if(!empty($args['hiddenInput']) && !empty($args['DBcol']) && !empty($row[$args['DBcol']])){$html.='<input type="hidden" name="db__'.$args['DBcol'].'" id="db__'.$args['DBcol'].'" value="'.$txt.'" />';}
	//if some text was found to display, AND this item is flagged as a live email address, make it an email link
	if($txt!=""){$html.=(!empty($args['isEmail'])?'<a href="mailto:'.$txt.'">':'').(!empty($args['tStamp'])?date("n/j/y - g:i a",intval($txt)):$txt).(!empty($args['isEmail'])?'</a>':'');}else{$html.="&nbsp;";}
	//add extra text if requested
	if(!empty($args['appendText'])){$html.=$args['appendText'];}
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

//setup an assoc list iframe
function dbAssocIframeSetup($args=array()){
	global $recordID; $html="";
	//setup common code and record previous data in oldValues
	$inputName=buildCommon($args,'inputName');
	if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open',1);
	$html.='<iframe src="'.$args['src'].'" name="'.$args['DBcol'].'_iframe" id="'.$args['DBcol'].'_iframe" marginwidth="4" marginheight="4" frameborder="0" scrolling="yes" 
	height="'.($args['height']?$args['height']:104).'" width="'.($args['width']?$args['width']:304).'" class="borderAll"></iframe>
	<input type="hidden" name="db__'.$args['DBcol'].'" id="db__'.$args['DBcol'].'" value="" />
	<input type="hidden" name="type__'.$args['DBcol'].'" id="type__'.$args['DBcol'].'" value="TEXT" />';
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

//setup html for a preset string of HTML code
function dbInputGroupSetup($args=array()){
	//arguments array keys = title ,closed, html
	$html=""; $divID=alphaNumOnly(str_replace('+','plus',str_replace('-','minus',$args['title'])),0,1,1);
	$html.='<tr'.($args['trClass']?' class="'.$args['trClass'].'"':'').($args['trStyle']?' style="'.$args['trStyle'].'"':'').'><td align="center" colspan="3">'; #using colspan=3 here so that the td's above this area do NOT shift when the group div is opened
	//if we are toggling open divs, and this group is open, indicate that to javascript here
	if(empty($args['closed']) && !empty($args['groupToggle'])){$html.="\n".'<script type="text/javascript">'.(!empty($args['notPop'])?'':'opener.').'curTogDiv="'.$divID.'";</script>'."\n";}
	$html.='<table border="0" cellspacing="0" cellpadding="0" class="inputGroupEnclose" style="border:1px solid rgb(150,150,150);background:'.($args['bkgd']?$args['bkgd']:'#ebebf5').';margin:0px 4px 0px 4px;width:calc(100% - 8px);">
		<tr><td align="center">
		<table border="0" cellspacing="0" cellpadding="5" width="100%" class="bodySmallPlain '.($args['barBkgdClass']?$args['barBkgdClass']:'barDarkBlueGroup').'"'.($args['barBkgdStyle']?' style="'.$args['barBkgdStyle'].'"':'').'>
			<tr><td align="left" valign="top">
			<div class="bodySmallBold" style="cursor:pointer;color:#fff;" onClick="';
				//either just open and close this group, or toggle
				$html.="javascript:".($args['notPop']?'':'opener.')."toggleContDiv('".$divID."','[&#8211;]','#fff','[+]','#fff','".($args['notPop']?'':'popWin')."',300".($args['groupToggle']?',1':'').");opener.checkPopSize();setTimeout(function(){opener.checkPopSize();},350);";
				$html.='" onmouseover="'."javascript:".($args['notPop']?'':'opener.')."toggleUnderline('divTogSign_".$divID."','over','".($args['notPop']?'':'popWin')."')".'" 
				onmouseout="'."javascript:".($args['notPop']?'':'opener.')."toggleUnderline('divTogSign_".$divID."','norm','".($args['notPop']?'':'popWin')."')".'"><nobr><span 
				name="divTogSign_'.$divID.'" id="divTogSign_'.$divID.'" style="';
				$html.=$args['closed']?'color:#fff;">[+]':'color:#fff;">[&#8211;]';
				$html.='</span>&nbsp;&nbsp;'.$args['title'].'<span 
				name="dispFileName_'.$divID.'" id="dispFileName_'.$divID.'" style="font-weight:normal;"></span></nobr>
			</div></td></tr>
		</table>
		<div align="left" name="contDiv_'.$divID.'" id="contDiv_'.$divID.'" 
			style="display:'.($args['closed']?'none':'block').';padding:0px;margin:0px;background:'.($args['bkgd']?$args['bkgd']:'rgb(235,235,245)').';position:relative;border-top:1px solid rgb(200,200,200);">
			<table id="contTable_'.$divID.'" border="0" cellspacing="0" cellpadding="'.($args['cellpadding']?$args['cellpadding']:4).'" width="100%" style="margin:5px 0px 5px 0px;">'.$args['html'].($args['skipCloseTable']?'':'</table>').'
		</div>
		</td></tr>
	</table>
	</td></tr>';
	return "\n".$html;
}

//prepare expandable list input group
function dbListSetup($args=array()){
	global $curPanel, $recordID, $row, $rType; $html="";
	//arguments array keys = titlePL ,titleSL, DBcol, delimiter, size, noClear
	$col=$args['DBcol'];
	if($recordID && $row[$col]){$_SESSION['oldValues'][$col]=$row[$col];}
	$html.='<tr'.($args['trClass']?' class="'.$args['trClass'].'"':'').($args['trStyle']?' style="'.$args['trStyle'].'"':'').'><td align="center" colspan="2">
	<table border="0" cellspacing="0" cellpadding="0" width="100%" style="border:1px solid rgb(150,150,150);background:rgb(240,240,240);margin:0px 4px 0px 4px;">
		<tr><td align="center">
		<table border="0" cellspacing="0" cellpadding="5" width="100%" class="bodySmallPlain">
			<tr><td align="left" valign="top">
			<div class="bodySmallBold" style="cursor:pointer;" onClick="'."javascript:opener.toggleContDiv('".$col."','[&#8211;]','#DC0000','[+]','#329632','popWin',300)".'"  
				onmouseover="'."javascript:opener.toggleUnderline('divTogSign_".$col."','over','popWin')".'" 
				onmouseout="'."javascript:opener.toggleUnderline('divTogSign_".$col."','norm','popWin')".'"><nobr><span 
				name="divTogSign_'.$col.'" id="divTogSign_'.$col.'" style="color:#329632;">[+]</span>&nbsp;&nbsp;'.$args['titlePL'].'</nobr>
			</div></td></tr>
		</table>
		<div align="left" name="contDiv_'.$col.'" id="contDiv_'.$col.'" style="display:none;padding:5px 0px 5px 0px;background:rgb(230,230,240);border-top:1px solid rgb(200,200,200);">
			<div id="'.$col.'Inputs">';
				#list all current listed items - if there are currently no ingredients, show one blank ingredient line
				$itemCt=0;
				if(!$delimiter=$args['delimiter']){$delimiter='||';}
				if(!$size=$args['size']){$size='400';}
				if($recordID && $row[$col]){$curList=explode($delimiter,$row[$col]);}else{$curList=array('');}
				foreach($curList as $curItem){
					$itemCt++;
					$html.='<div style="padding:3px 0px 3px 30px;"><nobr><span class="bodySmallPlain">'.$args['titleSL'].' '.$itemCt.':</span> 
					<input type="text" name="'.$col.'_'.$itemCt.'" id="'.$col.'_'.$itemCt.'" value="'.$curItem.'" style="width:'.$size.'px;" />';
					if(!$args['noClear']){$html.='<a onclick="opener.clearText(\''.$col.'_'.$itemCt.'\',\'popWin\')" class="bodySmallHot pointer" style="margin:0px 10px 0px 8px;">clear</a>';}
					$html.='</nobr></div>';
				}
				$html.='<script type="text/javascript">var '.$col.'Ct='.$itemCt.';var '.$col.'Label=\''.$args['titleSL'].'\';</script>';
			$html.='</div>
			<div style="padding:5px 10px 5px 30px;"><a onclick="'."opener.addInputField('".$col."');".'" class="bodySmallHot pointer"><img 
			src="/_images/shared/icon_duplicate.gif" align="baseline" style="margin-right:4px;" border="0" />Add '.$args['titlePL'].'</a></div>
			<input type="hidden" name="db__'.$col.'" id="db__'.$col.'" value="" />
			<input type="hidden" name="type__'.$col.'" id="type__'.$col.'" value="TEXT" />
			<input type="hidden" name="inputCt__'.$col.'" id="inputCt__'.$col.'" value="'.$itemCt.'" />
		</div>
		</td></tr>
	</table>
	</td></tr>';
	return "\n".$html;
}

//prepare multifile upload options
function dbMultiFileSetup($args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	if(empty($args['inputsOnly'])){
		$args['tdStyle']='padding-top:15px;padding-bottom:15px;'.$args['tdStyle'];
		//setup common code & save previous data in the oldValues session array
		$inputName=buildCommon($args,'inputName');
		if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
		$html=buildCommon($args,'open',1);
	}
   //4-14-25 - add custom input prefix if requested to allow multiple multi-upload instances
   $pfx=$args['pfx']??'mfu';
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="TEXT" />';
	//setup current element value input
	$html.='<input type="hidden" name="db__'.$inputName.'" id="db__'.$inputName.'" value="'.$row[$inputName].'" />';
	ob_start(); ?>
        <div style="position:relative;min-width:260px;<?php print $args['width']?'width:'.$args['width'].'px;':'margin-right:15px;'; ?>">
            <?php if($row[$inputName]){ //show previously uploaded files
                print '<div class="fbTitles">Uploaded Files</div>';
               print '<div style="padding-bottom:6px;border-top:1px solid #d2e4d9;padding-top:3px;">';
               $rGlUL=explode('|',$row[$inputName]); $rGlCt=0;
               foreach($rGlUL as $rGlFile){$rGlCt++;
                  print '<div id="'.$pfx.'FileDisp_'.$rGlCt.'" style="position:relative;display:block;margin-bottom:4px;border-bottom:1px solid #d2e4d9;padding-bottom:3px;"><a 
                  onmouseover="opener.imageSwap(\'enter\',\''.$pfx.'_removeImg'.$rGlCt.'\',\'popWin\');" onmouseout="opener.imageSwap(\'leave\',\''.$pfx.'_removeImg'.$rGlCt.'\',\'popWin\');"
                  href="javascript:void(0);" onclick="multiFileFileDelete(\''.$pfx.'\','.$rGlCt.');" style="position:absolute;"><img id="'.$pfx.'_removeImg'.$rGlCt.'" 
                  src="/_images/shared/icon_removeLg_norm.png" border="0" alt="cancel" /></a><a style="position:absolute;left:19px;top:-1px;" 
                  href="/_libs/file_download.php?fcdwn=1&src='.$rGlFile.'" onMouseOver="opener.imageSwap(\'enter\',\'imgDwn_'.$rGlCt.'\',\'popWin\')" onMouseOut="opener.imageSwap(\'leave\',\'imgDwn_'.$rGlCt.'\',\'popWin\')"><img 
                  id="imgDwn_'.$rGlCt.'" name="imgDwn_'.$rGlCt.'" src="/_images/shared/icon_dwnldLg_norm.png" border="0" alt="download" /></a>
                  <span style="position:relative;top:-1px;color:#073f6f;display:block;margin-left:39px;font-weight:normal;">'.str_replace('.enc','',basename($rGlFile)).'</span>
                  <input type="hidden" id="'.$pfx.'FilePath_'.$rGlCt.'" value="'.$rGlFile.'" /></div>';
               }
               print '</div>';
            } ?>
            <div id="<?php print $pfx; ?>_enclose" class="mfu_enclose">
               <form action="#" enctype="multipart/form-data">
                <div id="<?php print $pfx; ?>_results" class="mfu_results">
                    <div id="<?php print $pfx; ?>_uploadFiles" class="mfu_uploadFiles">
                        <div style="font-weight:bold;border-bottom:1px solid #ccc;padding-bottom:8px;">
                        	Selected Files
                            <a id="<?php print $pfx; ?>_uploadCancel" class="mfu_uploadCancel" href="javascript:void(0);" onmouseover="opener.imageSwap('enter','<?php print $pfx; ?>_uploadCancelImg','popWin');" onmouseout="opener.imageSwap('leave','<?php print $pfx; ?>_uploadCancelImg','popWin');"><img 
                            id="<?php print $pfx; ?>_uploadCancelImg" class="mfu_uploadCancelImg" src="/_images/shared/icon_removeLg_norm.png" border="0" alt="cancel" style="margin-right:3px;" /><span style="position:relative;top:-2px;">Cancel</span></a>
                        </div>
                        <div id="<?php print $pfx; ?>_uploadFileList" class="mfu_uploadFileList"></div>
                    </div>
                </div>
                <div id="<?php print $pfx; ?>_inputs" class="mfu_inputs">
                    <!-- The fileinput-button span is used to style the file input field as button -->
                    <?php if(accessData('isIE<9')){ ?>
                        <input id="<?php print $pfx; ?>_files" class="mfu_files" type="file" name="files[]" multiple>
                    <?php }else{ ?>
                    <div id="<?php print $pfx; ?>_select" class="cssBtn mfu_select">Select Files
                        <!-- The file input field used as target for the file upload widget -->
                        <input id="<?php print $pfx; ?>_files" class="mfu_files" type="file" name="files[]" multiple>
                    </div>
                    <?php } if(!accessData('isIE9')&&!accessData('isIE<9')){ ?>
                    <div id="<?php print $pfx; ?>_dropzone" class="mfu_dropzone">Or Drag &amp; Drop<br />Files Here</div>
                    <?php } ?>
                    <div style="clear:both;"></div>
                </div>
                <input type="button" id="<?php print $pfx; ?>_uploadTrigger" class="mfu_uploadTrigger" value="upload" style="position:absolute;right:10000px;" />
                <input type="hidden" name="<?php print $pfx; ?>ID" id="<?php print $pfx; ?>ID" value="<?php print createID(10); ?>" />
                <input type="hidden" name="<?php print $pfx; ?>Type" id="<?php print $pfx; ?>Type" value="record" />
                <input type="hidden" name="<?php print $pfx; ?>Ignore" id="<?php print $pfx; ?>Ignore" value="image.png" />
                <input type="hidden" name="<?php print $pfx; ?>Dir" id="<?php print $pfx; ?>Dir" value="<?php print $args['uploadFolder']?$args['uploadFolder']:$curPanel; ?>" />
                <input type="hidden" name="<?php print $pfx; ?>Tbl" id="<?php print $pfx; ?>Tbl" value="<?php print $curPanel; ?>" />
                <input type="hidden" name="<?php print $pfx; ?>Col" id="<?php print $pfx; ?>Col" value="<?php print $inputName; ?>" />
                <input type="hidden" name="<?php print $pfx; ?>Formats" id="<?php print $pfx; ?>Formats" value="" />
                <input type="hidden" name="<?php print $pfx; ?>Encrypt" id="<?php print $pfx; ?>Encrypt" value="<?php print $args['encrypt']?1:0; ?>" />
                <input type="hidden" name="<?php print $pfx; ?>PostProcess" id="<?php print $pfx; ?>PostProcess" value="" />
                <input type="hidden" name="<?php print $pfx; ?>OverwriteOK" id="<?php print $pfx; ?>OverwriteOK" value="<?php print $args['overwriteOK']?1:0; ?>" />
                <input type="hidden" name="<?php print $pfx; ?>Delete" id="<?php print $pfx; ?>Delete" value="" />
               </form>
            </div>
            <script type="text/javascript">
                initMultiFileUpload('<?php print $pfx; ?>'); //create initial multifile uploader instance
            </script>
    	</div>
	<?php $html.=ob_get_clean();
	//now return whatever HTML was generated
	return $html.($args['inputsOnly']?'':buildCommon($args,'close'));
}

//prepare image options for an image record column
function dbFileSetup($args=array()){
	#if(!extension_loaded('ffmpeg')){$args['noCompress']=1;} //force no compression option if the ffmpeg extension is not available
	if(!accessData('ffmpeg')){$args['noCompress']=1;} //force no compression option if ffmpeg is not available
	//arguments array keys = title,DBcol,inputName,fileFolder,allowDownload,allowUpload,TRcolor,area
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	//determine the inputName
	if(!empty($args['inputName'])){$inputName=$args['inputName'];}else{$inputName=$args['DBcol'];}
	//next determine the file type, starting with any passed value, then onto resource type value, then to default
	if(!$fType=$args['fileType']){if(!$fType=$rType){$fType='file';}}
	$html.='<input type="hidden" name="'.$inputName.'__fType" id="'.$inputName.'__fType" value="'.$fType.'" />'."\n";
	//get the column filepath info, if any - NOTE, if recordID IS NOT numeric, assume it is a filename and create the filepath from sent data
	$src="";$srcExt="";
	if($recordID){
		if(is_numeric($recordID)){$src=$row[$inputName];}else{$src='/_uploads/'.$args['uploadFolder'].'/_source/'.$recordID;}
		//NOW make sure this source file still exists, if not, check for a png, tif, bmp or jpg version.  If they are not found, src will return empty
      //4-11-23 if this panel is using S3 for file storage, assume the file is still available remotely
		if(!$_SESSION['sitePanels'][$curPanel]['useS3'] && !file_exists($_SERVER['DOCUMENT_ROOT'].$src)){$src=findPngTifBmpJpgGif($src);}
		$srcExt=strtolower(removeExt($src,0,1)); #error_log('srcExt: '.$srcExt);
	}
	//setup common code
	#$inputName=buildCommon($args,'inputName');
	#$html=buildCommon($args,'open',1);
	//opening HTML
	$html.='<tr id="'.($args['trID']?$args['trID']:'tr_'.buildCommon($args,'inputName')).'"'.($args['trStyle']?' style="'.$args['trStyle'].'"':'').($args['trClass']?' class="'.$args['trClass'].'"':'').'>';
	$html.='<td align="center" colspan="3">';
	$html.='<div style="margin:0px 4px 0px 4px;"><table border="0" cellspacing="0" cellpadding="0" width="100%" style="border:1px solid rgb(150,150,150);background:rgb(240,240,240);"><tr>
	<td align="center">';
	$html.='<table border="0" cellspacing="0" cellpadding="5" width="100%" class="bodySmallPlain"><tr><td align="left" valign="top">
	<div class="bodySmallBold" style="cursor:pointer;" onclick="';
	//if an area argument was sent, setup calls relative to that area, otherwise default to popup situation
	$html.=($args['area']?'top':'opener').'.toggleContDiv(\''.$inputName."','[&#8211;]','#DC0000','[+]','#329632','".($args['area']?$args['area']:'popWin')."',300);\"  
	onmouseover=\"".($args['area']?'top':'opener').".toggleUnderline('divTogSign_".$inputName."','over','".($args['area']?$args['area']:'popWin')."');\" 
	onmouseout=\"".($args['area']?'top':'opener').".toggleUnderline('divTogSign_".$inputName."','norm','".($args['area']?$args['area']:'popWin')."');\">";
	//setup open/close sign
	$html.='<nobr><span name="divTogSign_'.$inputName.'" id="divTogSign_'.$inputName.'" style="'.($args['closed']?'color:#329632;">[+]':'color:#DC0000;">[&#8211;]').'</span>&nbsp;&nbsp;'.$args['title'];
	//show post max if requested
	if(!empty($args['showPostMax'])){$html.=' ('.ini_get('post_max_size').'B max)';}
	//add note if requested
	$html.=$args['note']?'&nbsp;<span style="font-weight:normal;font-size:10px;color:#BA713B;">'.$args['note'].'</span>':'';
	//add the current filename if any
	$html.='<span name="dispFileName_'.$inputName.'" id="dispFileName_'.$inputName.'" style="font-weight:normal;">';
	if($recordID && $src){$html.=' : '.basename($src).(substr($src,-4,4)=='.enc'?'<span style="color:#aa0000;"> - encrypted</span>':'');} //show file title and encrypted notice if needed
	$html.='</span>';
	//close up the title left side
	$html.='</nobr></div>';
	//put the status for this image column
	$html.='</td><td align="right"><div class="bodySmallBold" name="statDiv_'.$inputName.'" id="statDiv_'.$inputName.'" style="';
	if($recordID && $src){
		$html.='color:#174917">('.$fType.'&nbsp;ok)';
	//}elseif($recordID && $src=="__missing__"){
	//	$html.='color:#FF9000">('.$fType.'&nbsp;missing)';
	}else{
		$html.='color:#830000">(no&nbsp;'.$fType.')';
	}
	$html.='</div>';
	$html.='</td></tr></table>';
	$html.='<div name="contDiv_'.$inputName.'" id="contDiv_'.$inputName.'" style="display:'.($args['closed']?'none':'block').';">
	<table border="0" cellspacing="0" cellpadding="5" width="100%" class="bodySmallPlain" style="background:'.($args['bkgd']?$args['bkgd']:'#ececf5').';border-top:1px solid rgb(200,200,200);padding:4px 0px 4px 0px;">';
	//file preview - DONT SHOW FOR FILE (non image) UPLOADS - UNLESS it is an audio/video file, in which case we show a player
	#if(!strstr($args['DBcol'],"file") || strtolower(removeExt($src,0,1))=="mp3" || $fType=="audio"){
	if(strpos($args['DBcol'],"file")===false || $fType=="audio" || $fType=="video" || ($srcExt && strpos($_SESSION['mediaDef']['imageFormats'],$srcExt)!==false)){
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'>
		<td align="right" class="bodyPlain" valign="middle" width="1"><div name="filePrevTitle_'.$inputName.'" id="filePrevTitle_'.$inputName.'" style="';
		if($recordID && $src){$html.='display:block;';}else{$html.='display:none;';}
		$html.='"><div>Current&nbsp;'.ucfirst($fType).':</div>';
		//add preview popup
      #$html.='<div style="padding-top:3px;"><a onclick="opener.openPopPreview(\''.$inputName.'\',\''.(!empty($args['area'])?$args['area']:'popWin').'\');" class="pointer"><span style="font-weight:normal;">[Larger&nbsp;Preview]</span></a></div>';
      $html.='<div style="padding-top:3px;font-weight:normal;font-size:.9em;white-space:nowrap;color:#666;">(click to enlarge)</div>';
		$html.='</div></td><td align="left" valign="top" width="100%">';
		//setup iframe to display the current image
		$html.='<div name="filePrevCont_'.$inputName.'" id="filePrevCont_'.$inputName.'" style="';
		if(!empty($args['previewOpen']) || ($recordID && $src)){$html.='display:block;';}else{$html.='display:none;';}
		#$html.='display:block;';
		$html.='"><iframe style="border:1px solid rgb(150,150,150);"';
		//only give the iframe a source if there is something to show
		if($recordID && $src){$html.=' src="/_libs/image_output.php?src='.$src.'&output=thumbDoc"';}else{$html.=' src=""';}
		$html.=' name="iframe_'.$inputName.'" id="iframe_'.$inputName.'" marginwidth="0" marginheight="0" frameborder="0" scrolling="no"';
		$html.=' width="'.($fType=="audio"?82:$_SESSION['mediaDef']["thumb"]["maxW"]).'" height="'.($fType=="audio"?32:$_SESSION['mediaDef']["thumb"]["maxH"]).'"></iframe></div>
		</td></tr>';
	}
	//show crop select tool if requested
	if(!empty($args['cropSelect']) && strpos($curPanel,"_folder__")===false){
		//matching crop opts in _gallery_input.php script
		#$cropOptsW=array('0%'=>'Left','25%'=>'Center-Left','50%'=>'Center','75%'=>'Center-Right','100%'=>'Right');
		#$cropOptsH=array('0%'=>'Top','25%'=>'Center-Top','50%'=>'Center','75%'=>'Center-Bottom','100%'=>'Bottom');
		$cropOptsW=$_SESSION['sitePanels'][$curPanel]['cropOptsW']?$_SESSION['sitePanels'][$curPanel]['cropOptsW']:array('0%'=>'Left','25%'=>'Center-Left','50%'=>'Center','75%'=>'Center-Right','100%'=>'Right');
		$cropOptsH=$_SESSION['sitePanels'][$curPanel]['cropOptsH']?$_SESSION['sitePanels'][$curPanel]['cropOptsH']:array('0%'=>'Top','25%'=>'Center-Top','50%'=>'Center','75%'=>'Center-Bottom','100%'=>'Bottom');
		
		$disp=' style="display:'.($args['previewOpen'] || ($recordID && $src)?'block':'none').';"';
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="middle">
			<div id="cropSelWidthTitle_'.$inputName.'"'.$disp.'>Width Crop:</div></td><td align="left" class="bodySmallPlain" valign="middle">
			<div id="cropSelWidthCont_'.$inputName.'"'.$disp.'><select name="'.$inputName.'_cropSelectW" id="'.$inputName.'_cropSelectW">';
			foreach($cropOptsW as $cropPerc => $cropTitle){
				$html.='<option value="'.$cropPerc.'"'.($row[$inputName.'_cropSelectW']==$cropPerc||(!$row[$inputName.'_cropSelectW'] && $cropPerc=='50%')?' selected':'').'>'.$cropTitle.'</option>';
			}
		$html.='</select> (focus area if crop required)</div></td>
		</tr><tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="middle">
			<div id="cropSelHeightTitle_'.$inputName.'"'.$disp.'>Height Crop:</div></td><td align="left" class="bodySmallPlain" valign="middle">
			<div id="cropSelHeightCont_'.$inputName.'"'.$disp.'><select name="'.$inputName.'_cropSelectH" id="'.$inputName.'_cropSelectH">';
			foreach($cropOptsH as $cropPerc => $cropTitle){
				$html.='<option value="'.$cropPerc.'"'.($row[$inputName.'_cropSelectH']==$cropPerc||(!$row[$inputName.'_cropSelectH'] && $cropPerc=='50%')?' selected':'').'>'.$cropTitle.'</option>';
			}
		$html.='</select> (focus area if crop required)</div></td>
		</tr>'; 
	}
	//create a select list of all the files in the current directory IF this is a libimg or libfile and NOT a myimg, myfile OR a folder file
	if(strpos($inputName,'libimg')===0 || strpos($inputName,'libfile')===0){
		//use the folder if one is specified, otherwise default to the curPanel source folder
		if(!empty($args['uploadFolder'])){$fileFolder='/_uploads/'.$args['uploadFolder'].'/_source/';}else{$fileFolder='/_uploads/'.$curPanel.'/_source/';}
		//if the fileList argument was sent, then that is the array of images the user should select from
		//otherwise create an array of all the files in this image folder - favoring PNGs over JPGs - ALSO remove any excluded filenames if requested
		if(!$dirFiles=$args['fileList']){$dirFiles=fileArray($_SERVER['DOCUMENT_ROOT'].$fileFolder,"PNG,JPG",$args['exclude']);}
		//make sure the files in this directory appear in alphabetical order, regardless of caps, using the isort callback function found in the shared_lib
		//usort($dirFiles,'isort');
		natcasesort($dirFiles);
		//if requested, include a javascript array of the current filenames for use with javascript manipulation
		if(!empty($args['hideFiles']) || !empty($args['fileArray'])){
			$html.="\n".'<script language="JavaScript" type="text/javascript"> var '.$inputName.'__array=new Array();';
			$arrInc=0;
			foreach($dirFiles as $curFile){$html.="\n".$inputName.'__array['.$arrInc.']="'.$fileFolder.$curFile.'";';$arrInc++;}
			$html.="\n</script>";
		}
		//if we're hiding the file list, include a hidden input with the select name to hold any matches found using javascript
		if(!empty($args['hideFiles'])){
			$html.='<div style="display:none;"><select name="'.$inputName.'__select" id="'.$inputName.'__select"><option value=""></option></select></div>';
		}else{
			$html.='<tr';
			if(!empty($args['TRcolor'])){$html.=' bgColor="'.$args['TRcolor'].'"';}
			$html.='><td align="right" class="bodyPlain" valign="middle">Select&nbsp;'.'New'/*($curPanel=='_media_uploads'?'Source':'Existing')*/.':</td><td align="left" valign="middle">';
			//refreshImage(dbColumn,output,outputFolder,area)
			$html.='<select name="'.$inputName.'__select" id="'.$inputName.'__select"';
			if(!empty($args['area'])){
				$html.=' onchange="javascript:top.toggleFileDisplay(\''.$inputName.'\',\'select\',\''.$args['area'].'\');'.(!$args['noCompress']?$inputName.'_ckUploadFileType();':'').($args['encryptOpts']?$inputName.'_ckEncryptOpts(1);':'').'"';
				$html.=' onfocus="javascript:top.fileSelectStart(\''.$inputName.'\',\''.$args['area'].'\')"';
			}else{
				$html.=' onchange="javascript:opener.toggleFileDisplay(\''.$inputName.'\',\'select\',\'popWin\');'.(!$args['noCompress']?$inputName.'_ckUploadFileType();':'').($args['encryptOpts']?$inputName.'_ckEncryptOpts(1);':'').'"';
				$html.=' onfocus="javascript:opener.fileSelectStart(\''.$inputName.'\',\'popWin\')"';
			}
			$html.='>';
			//if there is not currently an uploaded image, prompt with a 'select one' option
			$html.='<option value="">-- Uploaded Files --</option>';
			//now, if $args['divideSelect'] is passed, divide the select list into 2 optGroups, the first being files that are not currently used in the current table column anywhere
			if(!empty($args['divideSelect'])){
				$fileCkRes=processDB('query',"SELECT ".$inputName." FROM ".$curPanel);
				$usedNames=array();
				while($fileCkRow=processDB('assoc',$fileCkRes)){
					#$showName=str_replace("_"," ",removeExt(basename($fileCkRow[$inputName]),1,0));
					$showName=removeExt(basename($fileCkRow[$inputName]),1,0);
					//$curFile=basename($fileCkRow[$inputName]);
					//only add the current filename to the usedArray if it not already present
					if(!in_array($showName,$usedNames) && $showName!=""){$usedNames[]=$showName;}
				}
			}
			//now setup the folder file select list
			$unusedOpts="";$usedOpts="";
			foreach($dirFiles as $curFile){
				//if we find the file that is already attached to this record, make it selected - ALSO remove any excluded filenames if requested
				$showName=removeExt($curFile,1,0);
				//if we are dividing the select list, and the current file is in the unusedFile array, add it to the unusedOpts options
				if(!empty($args['divideSelect']) && !in_array($showName,$usedNames)){
					$unusedOpts.='<option value="'.$fileFolder.$curFile.'">'.$showName.'</option>';
				}elseif($recordID && removeExt(basename($src),1,0)==removeExt($curFile,1,0)){
					//NOTE - use the actual src name for the selected value, BECAUSE the file extension on the compared folder file MAY be diffferent
					$usedOpts.='<option value="'.$fileFolder.basename($src).'" selected>'.$showName.'</option>';
				}else{
					$usedOpts.='<option value="'.$fileFolder.$curFile.'">'.$showName.'</option>';
				}
			}
			//print $usedOpts;
			//if we are dividing the selectList, set that up here
			if(!empty($args['divideSelect']) && $unusedOpts!=""){
				$html.='<optgroup label="Unused '.ucfirst($fType).'s">'."\n";
				$html.=$unusedOpts;
				$html.='</optgroup>'."\n";
			}
			//if we are dividing the selectList, even if there are no unused files, still indicate the used images here
			if(!empty($args['divideSelect'])){$html.='<optgroup label="Used '.ucfirst($fType).'s">'."\n";}
			//add the standard options
			$html.=$usedOpts;
			//close the divided selectList used files optGroup
			if(!empty($args['divideSelect'])){$html.='</optgroup>'."\n";}
			
			$html.='</select>';
			$html.='</td></tr>';
		}
	}
	//rename uploaded files
	if(!empty($args['allowRename']) && $recordID && $src){
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="top">Rename&nbsp;'.ucfirst($fType).':</td><td align="left" valign="top"><input type="text"';
		$html.=' name="'.$inputName.'__rename" id="'.$inputName.'__rename" maxlength="35" size="35" value=""';
		if(!empty($args['area'])){
			$html.='onFocus="top.clearText(\''.$inputName.'__rename\',\''.$args['area'].'\')"';
		}else{ 
			$html.='onFocus="opener.clearText(\''.$inputName.'__rename\',\'popWin\')"';
		} 
		$html.='/></td>
		</tr>';
	}
	//new file upload
	if(!empty($args['allowUpload'])){
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="middle" width="1">&nbsp;';
		//setup the correct file upload title
		if($GLOBALS['tSetupData'][0]=="_folder" && $recordID && $src){
			#$html.='Upload&nbsp;Add\'l&nbsp;Formats:<br />(or replace current)&nbsp;';
			$html.='Replace&nbsp;Current:';
		}elseif(strpos($inputName,'libimg')===0||strpos($inputName,'libfile')===0||!$recordID||!$src){
			$html.='Upload&nbsp;New:';
		}else{
			$html.='Upload&nbsp;Replacement:';
		}
		$html.='</td>
		<td align="left" class="bodySmallPlain" valign="middle" width="100%">
		<input type="hidden" name="MAX_FILE_SIZE" value='.(intval(ini_get('upload_max_filesize'))*1024*1024).' />
		<input type="file" name="'.$inputName.'__new'.($args['multiFileUpload']?'[]" multiple="multiple"':'"').' id="'.$inputName.'__new" 
      onchange="'.(!$args['noCompress']?$inputName.'_ckUploadFileType();':'').($args['encryptOpts']?$inputName.'_ckEncryptOpts();':'').($args['onchange']?$args['onchange']:'');
		$html.=($args['area']?"top":"opener").".toggleFileDisplay('".$inputName."','new','".($args['area']?$args['area']:'popWin')."');";
		$html.='" />
		</td>
		</tr>';
	}
	//include a caption input if requested
	if(!empty($args['caption'])){
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="top">
		<div name="fileCapTitle_'.$inputName.'" id="fileCapTitle_'.$inputName.'" style="white-space:nowrap;';
		#$html.='display:block;white-space:nowrap;';
		if(!empty($args['previewOpen']) || ($recordID && $src)){$html.='display:block;';}else{$html.='display:none;';}
		$html.='">'./*ucfirst($fType).' '.*/($args['caption']==1?'Caption':$args['caption']).':</div></td><td align="left" class="bodySmallPlain" valign="top">';
		$html.='<div name="fileCapCont_'.$inputName.'" id="fileCapCont_'.$inputName.'" style="';
		if(!empty($args['previewOpen']) || ($recordID && $src)){$html.='display:block;';}else{$html.='display:none;';}
		//add caption input field, along with size and maxLength parameters if sent
		$html.='"><'.($args['captionTextArea']?'textarea':'input type="text"').' name="db__'.$inputName.'_cap" id="db__'.$inputName.'_cap" 
		maxlength="'.($args['maxLength']?$args['maxLength']:'255').'" '.
      ($args['captionTextArea']?' cols="'.($args['size']?$args['size']:'35').'" rows="'.($args['captionRows']?$args['captionRows']:'3').'">'.$row[$args['DBcol'].'_cap'].'</textarea>':' size="'.($args['size']?$args['size']:'35').'" value="'.$row[$args['DBcol'].'_cap'].'" />').
		'<input type="hidden" name="type__'.$inputName.'_cap" id="type__'.$inputName.'_cap" value="VARCHAR(255)" /></div></td>
		</tr>'; 
	}
	//new file upload encryption
	if(!empty($args['encryptOpts'])){
		$html.='<tr id="'.$inputName.'__encrypt_TR" style="display:none;"';
		if(!empty($args['TRcolor'])){$html.=' bgColor="'.$args['TRcolor'].'"';}
		$html.='><td align="right" class="bodyPlain" valign="top" width="1" style="color:#aa0000;">&nbsp;Encrypt&nbsp;File:</td>
		<td align="left" class="bodySmallPlain" valign="top" width="100%">
		<input type="checkbox" name="'.$inputName.'__encrypt" id="'.$inputName.'__encrypt" value="1"'.((accessData('fileEncstr') && accessData('fileEncDefChecked')) || $recordID && $src && substr($src,-4,4)=='.enc'?' checked':'').' />
		</td>
		</tr>';
	}
	//setup the mediaThumbSelect cell type even if not in use since it may be processed by the enclosing script no matter what
	$html.='<input type="hidden" name="type__mediaThumbSelect" id="type__mediaThumbSelect" value="VARCHAR(10)" />';
	//setup media defaults and format check on new file select IF there is the possibility that this file may be compressed
	if(!empty($args['noCompress'])){
		//if the noCompress argument was passed, then do NOT show the compression controls no matter what file is selected
		$html.='<input type="hidden" name="'.$inputName.'__noCompress" id="'.$inputName.'__noCompress" value="1" />';
	}else{
		#mediaDefSetup(); - done in _setup.php now
		//setup thumbnail select
		if(empty($args['noThumbnails'])){
			$srcExt=!$src?'':removeExt($src,0,1);
			$html.='<tr style="display:'.($srcExt&&strpos($_SESSION['mediaDef']['videoFormats'],$srcExt)!==false?'':'none').';" id="'.$inputName.'__newCompThumb" ';
			if(!empty($args['TRcolor'])){$html.=' bgColor="'.$args['TRcolor'].'"';}
			$html.='><td align="right" class="bodyPlain" valign="top"><div style="padding-top:6px;" 
			>&nbsp;Thumbnail:</div></td><td align="left" valign="top">
			<select name="'.$inputName.'__mediaThumbSelect" id="'.$inputName.'__mediaThumbSelect" onchange="'.$inputName.'updateThumbSelect();">
				<option value="">-- select frame --</option>
				<option value="none"'.($row['mediaThumbSelect']=='none'?' selected':'').'>no image</option>'.($args['noAltImage']?'':'
				<option value="alt"'.($row['mediaThumbSelect']=='alt'?' selected':'').'>alternate image</option>').'
				<option value="0"'.($row['mediaThumbSelect']=='0'?' selected':'').'>first frame</option>';
				foreach($_SESSION['mediaDef']['frameGrabs'] as $fSec){
					$html.='<option value="'.$fSec.'"'.($row['mediaThumbSelect']!="" && $row['mediaThumbSelect']!="none" && $row['mediaThumbSelect']==$fSec?' selected':'').'>'.
					($fSec.' second'./*(intval($fSec)!=1?'s':'').*/' mark').'</option>';
				}$html.='
			</select>
			<div style="padding:6px 0px 0px 3px;"><div id="'.$inputName.'__framePreview" style="width:200px;height:100px;"></div></div>
			</td></tr>';
		}
		//setup compression
		$vBitrate=$_SESSION['mediaDef']['video']['bitrate'];
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="top"><div style="padding-top:6px;display:none;" id="'.$inputName.'__newCompTitle">&nbsp;Compression:</div></td><td align="left" valign="top">
		<script type="text/javascript">
			function '.$inputName.'_ckEncryptOpts(hideEnc){//alert("here");alert($("#'.$inputName.'__encrypt").attr("checked"));
				$("#'.$inputName.'__encrypt").prop("checked")==false;
				$("#'.$inputName.'__encrypt_TR").css("display",(hideEnc?"none":""));
			}
			function '.$inputName.'updateThumbSelect(init){
				tSelVal=$("#'.$inputName.'__mediaThumbSelect").val();
				if(tSelVal==""||tSelVal=="none"){
					$("#'.$inputName.'__framePreview").html("<img src=\'/_images/shared/_xc_image_noImageSelected.jpg\' width=\'132\' height=\'100\' />"); //clear the frame thumbnail preview if none selected
				}else if(tSelVal=="alt"){
					$("#'.$inputName.'__framePreview").html("<img src=\'/_images/shared/_xc_image_altImageSelected.jpg\' width=\'132\' height=\'100\' />"); //show alternate thumbnail indicator if alt is selected
				}else{';
				if($src){ 
					$html.='$("#'.$inputName.'__framePreview").load("/_libs/image_output.php?output=printImg&outputFolder=frameThumbs&maxW=200&maxH=100&format=jpg&src=/_uploads/_media_images/_source/'.removeExt(basename($src),1,0).'-"+tSelVal+".jpg");
					/*alert("/_uploads/_media_images/_source/'.removeExt(basename($src),1,0).'-"+tSelVal+".jpg");*/';
				}else{
					$html.='$("#'.$inputName.'__framePreview").html("<img src=\'/_images/shared/_xc_image_availAfterUpload.jpg\' width=\'132\' height=\'100\' />");';
				}
			$html.='}
				if(typeof recThumbToggle == "function" && init!=1){recThumbToggle("video",tSelVal);}
			}
			'.$inputName.'updateThumbSelect(1);
			function '.$inputName.'_ckUploadFileType(){
				audioFormats="'.$_SESSION['mediaDef']['audioFormats'].",".strtoupper($_SESSION['mediaDef']['audioFormats']).'";
				videoFormats="'.$_SESSION['mediaDef']['videoFormats'].",".strtoupper($_SESSION['mediaDef']['videoFormats']).'";
				fileExt=$("#'.$inputName.'__"+($("#'.$inputName.'__new").val()!=""?"new":"select")).val().split(".");
				fileExt=fileExt[fileExt.length-1]; fmType="";
				if(fileExt!="" && audioFormats.indexOf(fileExt)!=-1){ fmType="audio";
					$("#'.$inputName.'__newCompThumb").css("display","none");
					$("#'.$inputName.'__newCompTitle").css("display","block");
					$("#'.$inputName.'__newCompSlider").css("display","none");
					$("#'.$inputName.'__newCompAudio").css("display","block");
					$("#'.$inputName.'__newCompOpt").css("display","block");
					$("#'.$inputName.'__noCompWarn").css("display","none");
					$("#'.$inputName.'__forceHDDiv").css("display","none");
				}else if(fileExt!="" && videoFormats.indexOf(fileExt)!=-1){ fmType="video";
					$("#'.$inputName.'__newCompThumb").css("display","");
					$("#'.$inputName.'__newCompTitle").css("display","block");
					$("#'.$inputName.'__newCompSlider").css({"display":"block"});
					$("#'.$inputName.'__newCompAudio").css("display","block");
					$("#'.$inputName.'__newCompOpt").css("display","block");
					$("#'.$inputName.'__noCompWarn").css("display","none");
					$("#'.$inputName.'__forceHDDiv").css("display","block");
					$("#'.$inputName.'_qSlider").slider({value:'.$vBitrate.',min:'.($_SESSION['mediaDef']['videoHD']['bitrate']-900000).',max:'.($_SESSION['mediaDef']['videoHD']['bitrate']+900000).',
						slide:function(event,ui){
							$("#'.$inputName.'__vBitrate").val(ui.value);
							$("#'.$inputName.'_qSliderVal").html(": "+Math.round(ui.value/1024)+" kbps");
						}
					});
				}else{ fmType="file";
					$("#'.$inputName.'__newCompThumb").css("display","none");
					$("#'.$inputName.'__newCompTitle").css("display","none");
					$("#'.$inputName.'__newCompSlider").css("display","none");
					$("#'.$inputName.'__newCompAudio").css("display","none");
					$("#'.$inputName.'__newCompOpt").css("display","none");
					$("#'.$inputName.'__noCompWarn").css("display","none");
				}
				if(typeof '.$inputName.'_ckUploadFileTypePost == "function"){'.$inputName.'_ckUploadFileTypePost(fileExt,fmType);}
				opener.checkPopSize();
			}
			function '.$inputName.'_compToggle(){
				if(!$("#'.$inputName.'__noCompress").attr("checked")){
					$("#'.$inputName.'__forceHDDiv").css("display","block");
					$("#'.$inputName.'__forceHD").attr("checked",false).attr("disabled",false);
					$("#'.$inputName.'__preserveSrcDiv").css("display","block");
					$("#'.$inputName.'__preserveSrc").attr("checked",false).attr("disabled",false);
					'.$inputName.'_ckUploadFileType();
				}else{
					$("#'.$inputName.'__newCompTitle").css("display","block");
					$("#'.$inputName.'__newCompSlider").css("display","none");
					$("#'.$inputName.'__newCompAudio").css("display","none");
					$("#'.$inputName.'__newCompOpt").css("display","block");
					$("#'.$inputName.'__noCompWarn").css("display","block");
					$("#'.$inputName.'__forceHDDiv").css("display","none");
					$("#'.$inputName.'__preserveSrc").attr("checked",true).attr("disabled",true);
					$("#'.$inputName.'__preserveSrcDiv").css("display","none");
					
				}
			}
		</script>
		<div id="'.$inputName.'__noCompWarn" style="display:none;padding-top:7px;"><span style="font-size:10px;color:#990000;">File will not be compressed</span></div>
		<div id="'.$inputName.'__newCompSlider" style="display:none;">
			<input type="hidden" name="'.$inputName.'__vBitrate" id="'.$inputName.'__vBitrate" value="'.$vBitrate.'" />
			<div style="width:380px;padding-bottom:10px;">
				<div style="padding-top:8px;float:left;font-weight:bold;">Video:&nbsp;</div>
				<div id="'.$inputName.'_qSlider" style="margin:10px;width:250px;float:left;"></div>
				<div id="'.$inputName.'_qSliderVal" style="padding-top:8px;float:left;font-weight:bold;">: '.round($vBitrate/1024).' kbps</div>
				<div style="clear:both;"></div>
				<div style="float:left;margin-left:52px;">faster download</div>
				<div style="float:left;margin-left:98px;">higher quality</div>
				<div style="clear:both;"></div>
			</div>
		</div>
		<div id="'.$inputName.'__newCompAudio" style="display:none;white-space:nowrap;padding:8px 0px 4px 0px;">
			<span style="font-weight:bold;margin-right:12px;">Audio:</span><select 
			name="'.$inputName.'__aQuality" id="'.$inputName.'__aQuality"><option value="HQ">High Quality</option><option value="MQ" selected>Medium Quality</option><option value="LQ">Low Quality</option></select>
		</div>
		<div id="'.$inputName.'__newCompOpt" style="display:none;padding:9px 0px 2px 0px;">
			<div id="'.$inputName.'__forceHDDiv"><input type="checkbox" name="'.$inputName.'__forceHD" id="'.$inputName.'__forceHD" value="1" />&nbsp;<label 
			for="'.$inputName.'__forceHD" style="color:#990000;font-weight:bold;">&#x203a; Force 16x9 &nbsp;<span style="font-weight:normal;">(forces HD aspect ratio)</span></label></div>
			<div id="'.$inputName.'__preserveSrcDiv">';
			if(!$args['hideFiles'] && !$args['noPreserveSrc']){
				$html.='<input type="checkbox" name="'.$inputName.'__preserveSrc" id="'.$inputName.'__preserveSrc" value="1" />&nbsp;<label 
				for="'.$inputName.'__preserveSrc" style="color:#990000;font-weight:bold;">&#x203a; Preserve Source &nbsp;<span style="font-weight:normal;">(allows recompression)</span></label>';
			}else{
				$html.='<input type="hidden" name="'.$inputName.'__preserveSrc" id="'.$inputName.'__preserveSrc" value="0" />';
			}
			$html.='</div>';
			if(!empty($args['hideNoCompress'])){
				$html.='<input type="hidden" name="'.$inputName.'__noCompress" id="'.$inputName.'__noCompress" value="0" />';
			}else{
				$html.='<input type="checkbox" name="'.$inputName.'__noCompress" id="'.$inputName.'__noCompress" value="1" onchange="'.$inputName.'_compToggle();" />&nbsp;<label 
				for="'.$inputName.'__noCompress" style="color:#990000;font-weight:bold;">&#x203a; No Compression &nbsp;<span style="font-weight:normal;">(use source file as-is)</span></label>';
			}
		$html.='</div>';
		$html.='</td>
		</tr>';
	}
	//existing file download
	if(!empty($args['allowDownload']) && $recordID && $src){
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="middle" style="padding-top:0;">';
		$html.='Download&nbsp;'.ucfirst($fType).':';
		$html.='</td>
		<td align="left" class="bodySmallPlain" valign="middle" style="padding-top:0;">
		<a class="cssBtn" style="display:inline-block;" name="'.$inputName.'__download" id="'.$inputName.'__download" href="javascript:void(0);" onclick="';
		if(!empty($args['hideFiles'])){
			$html.='window.location=\'/_libs/file_download.php?fcdwn=1&src='.$row[$inputName].'\';"';
		}elseif(!empty($args['area'])){
			$html.='top.existingFileDownload(\''.$inputName.'\',\''.$src.'\',\''.$args['area'].'\');';
		}else{
			$html.='opener.existingFileDownload(\''.$inputName.'\',\''.$src.'\',\'popWin\');';
		}
		$html.='">Download'.
		'</a></td>
		</tr>'; 
	}
	//remove file from record
	if(!empty($args['allowRemove']) && $recordID && $src){
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="middle">Remove&nbsp;'.ucfirst($fType).':</td>
		<td align="left" class="bodySmallPlain" valign="middle">
		<input type="checkbox" name="'.$inputName.'__remove" id="'.$inputName.'__remove" value="1" onclick="';
		if(!empty($args['area'])){
			$html.='top.toggleFileDisplay(\''.$inputName.'\',\'remove\',\''.$args['area'].'\');';
		}else{
			$html.='opener.toggleFileDisplay(\''.$inputName.'\',\'remove\',\'popWin\');';
		}
		$html.='" /></td>
		</tr>';
	}else{
		//include a hidden remove field for automated use if needed
		$html.='<input type="hidden" name="'.$inputName.'__remove" id="'.$inputName.'__remove" value="0" />';
	}
	//if any warning text is needed, enter it here
	if($recordID && $src && $args['allowRename'] && (strpos($curPanel,"_folder__")===0 || strpos($inputName,'libimg')===0 || strpos($inputName,'libfile')===0)){
		$html.='<tr'.($args['TRcolor']?' bgColor="'.$args['TRcolor'].'"':'').'><td align="right" class="bodyPlain" valign="top"><span class="bodyBoldWarning">NOTE:</span></td>
		<td align="left" class="bodySmallPlain" valign="top">
		<span class="bodySmallWarning">If you rename this '.strtolower($fType).', be sure to check<br />any database records referencing this '.strtolower($fType).'.</span></td>
		</tr>';
	}
	//if there is a previous image, save it here
	if($recordID && $src){$html.='<input type="hidden" name="'.$inputName.'__saved" id="'.$inputName.'__saved" value="'.$src.'" />';}
	//if there is a previous image, save it in the oldValues session array
	if($recordID && $src){$_SESSION['oldValues'][$inputName]=$src;}
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="VARCHAR(255)" />';
	$html.='</table></div>';
	//add a location anchor to signify the bottom of this area - NOTE a space is needed between the opening and closing anchor tags for internet explorer
	$html.='<a name="anchor_'.$inputName.'" id="anchor_'.$inputName.'"> </a>';
	$html.='</td></tr></table></div>';	
   //add validations
	if(!empty($args['validate'])){
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'__new","fileUpload","A '.escapeString(strip_tags($args['title'])).' is required to continue");';
	}
	//now return whatever HTML was generated
	return "\n".$html.'</td></tr>';
}

function dbTextAreaSetup($args=array()){
	//arguments array keys = title,DBcol,inputName,cols,rows,validate,TRcolor
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open',1);
	$html.='<textArea  name="db__'.$inputName.'" id="db__'.$inputName.'"';
	//add disabled if requested
	if(!empty($args['disabled'])){$html.=' disabled';}
	if(!empty($args['maxLength'])){$html.=' maxlength="'.$args['maxLength'].'"';}
	//add cols and rows and style
	if(empty($args['width'])){if(!empty($args['cols'])){$html.=' cols="'.$args['cols'].'"';}else{$html.=' cols="20"';}}
	if(empty($args['height'])){if(!empty($args['rows'])){$html.=' rows="'.$args['rows'].'"';}else{$html.=' rows="4"';}}
	if(!empty($args['style'])||!empty($args['width'])||!empty($args['height'])){$html.=' style="'.($args['style']?$args['style']:'').($args['width']?'width:'.$args['width'].'px;':'').($args['height']?'height:'.$args['height'].'px;':'').'"';}
	$html.='>';
	//first use DB text if any exists, next check for sent defText, finally leave the textarea empty
	if(/*$recordID && */$args['DBcol'] && $row[$args['DBcol']]!=""){
		if(!empty($args['encryptKey'])){
			$html.=decryptData($args['encryptKey'],$row[$args['DBcol']]);
		}else{
			$html.=$row[$args['DBcol']];
		}
	}elseif(!$recordID && $args['defText']){ //only apply defText to NEW records - in some cases existing records may want to leave an input empty
		$html.=$args['defText'];
	}elseif(!empty($args['dispText'])){
		$html.=$args['dispText'];
   }
	$html.='</textArea>';
	//add validations
	if(!empty($args['validate'])){
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("db__'.$inputName.'","req","A '.escapeString(strip_tags($args['title'])).' is required to continue");';
	}
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="TEXT" />';
	if(!empty($args['isHTML'])){$html.='<input type="hidden" name="html__'.$inputName.'" id="html__'.$inputName.'" value="1" />';}
	if(!empty($args['noStripTags'])){$html.='<input type="hidden" name="noStripTags__'.$inputName.'" id="noStripTags__'.$inputName.'" value="1" />';}
	//if uniqueCheck was sent, we need to do a javascript test against either any other entries in the current column, COMBINED with any provided values (if uniqueCheck is an array)
	if(!empty($args['uniqueCheck'])){setupUniqueCheck($inputName,$args);}
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function dbFieldSetup($args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType, $onSubmitJS; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
   $noAutofillSfx=!empty($args['noAutofill'])?'__rmvsfx'.rand(10000,99999):'';
	if($recordID && !empty($row[$inputName])){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open');
   if($noAutofillSfx){$html.='<input type="'.($args['password']?'password':($args['isInt']?'number':'text')).'" name="'.$inputName.'_stat" id="'.$inputName.'_stat" value="" tabindex="-1" style="position:fixed;top:-100px;" />';}
	$html.='<input type="'.($args['password']?'password':($args['isInt']?'number':'text')).'" name="'.($args['noPrefix']?'':'db__').$inputName.$noAutofillSfx.'" id="'.($args['noPrefix']?'':'db__').$inputName.$noAutofillSfx.'"';
	if(!empty($args['readonly'])){$html.=' readonly="readonly"';}
	if(!empty($args['noAutofill'])){$html.=' autocomplete="off"';}
	if(!empty($args['maxLength'])){$html.=' maxlength="'.$args['maxLength'].'"';}else{$html.=' maxlength="255"';}
	if(!empty($args['style'])||!empty($args['width'])||!empty($args['height'])){$html.=' style="'.($args['style']?$args['style']:'').($args['width']?'width:'.$args['width'].'px;':'').($args['height']?'height:'.$args['height'].'px;':'').'"';}
	if(!empty($args['size'])){$html.=' size="'.$args['size'].'"';}elseif(!$args['style']){$html.=' size="25"';}
	$html.=' value="';
	//NOTE - may run into trouble here with quotes! - for now simply replace them with single quotes
	//first use DB text if any exists, next check for sent defText, finally leave the field empty
	if(/*$recordID && */$args['DBcol'] && $row[$args['DBcol']]!=""){
		if(!empty($args['encryptKey'])){
			$html.=str_replace('"',"'",decryptData($args['encryptKey'],$row[$args['DBcol']]));
		}elseif(!empty($args['tStampToDate'])){
			$html.=$row[$args['DBcol']]?date("n/j/y",$row[$args['DBcol']]):"";
		}else{
			$html.=$args['isCurrency']?number_format(floatval($row[$args['DBcol']]),2,'.',''):str_replace('"',"'",$row[$args['DBcol']]);
		}
	}elseif(!$recordID && !empty($args['defText'])){
		$html.=str_replace('"',"'",$args['defText']);
	}elseif(!empty($args['dispText'])){
		$html.=str_replace('"',"'",$args['dispText']);
	} 
	$html.='"';
	//only auto clear the text if requested
	if(!empty($args['clearText'])){$html.=' onFocus="opener.clearText(\''.(!empty($args['noPrefix'])?'':'db__').$inputName.$noAutofillSfx.'\',\'popWin\');"';}
	//add onBlur javascript if requested
	if(!empty($args['onBlur'])){$html.=' onBlur="'.$args['onBlur'].'"';}
	if(!empty($args['onKeyUp'])){$html.=' onKeyUp="'.$args['onKeyUp'].'"';}
	//add disabled if requested
	if(!empty($args['disabled'])){$html.=' disabled';}
	$html.=' />';
	//add validations
	if(!empty($args['validate'])){
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.($args['noPrefix']?'':'db__').$inputName.$noAutofillSfx.'","req","A '.escapeString(strip_tags($args['title'])).' is required to continue");';
		//also check numeric value if needed
		if(!empty($args['isInt'])){$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.(!empty($args['noPrefix'])?'':'db__').$inputName.$noAutofillSfx.'","numeric","A numeric '.escapeString(strip_tags($args['title'])).' is required to continue");';}
		if(!empty($args['isFloat'])){$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.(!empty($args['noPrefix'])?'':'db__').$inputName.$noAutofillSfx.'","float","A numeric '.escapeString(strip_tags($args['title'])).' is required to continue");';}
	}
	//check for presence of this column in database, and create appropriate column type
	if(!empty($args['isInt'])){
		$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="INT" />';
	}elseif(!empty($args['isFloat'])){
		$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="FLOAT" />';
	}else{
		$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="VARCHAR(255)" />';
	}
	if(!empty($args['isHTML'])){$html.='<input type="hidden" name="html__'.$inputName.'" id="html__'.$inputName.'" value="1" />';}
	if(!empty($args['noStripTags'])){$html.='<input type="hidden" name="noStripTags__'.$inputName.'" id="noStripTags__'.$inputName.'" value="1" />';}
   if(!empty($noAutofillSfx)){$html.='<input type="hidden" name="noAutofill__'.$inputName.'" id="noAutofill__'.$inputName.'" value="'.$noAutofillSfx.'" />';}
	//if uniqueCheck was sent, we need to do a javascript test against either any other entries in the current column, COMBINED with any provided values (if uniqueCheck is an array)
	if(!empty($args['uniqueCheck'])){setupUniqueCheck($inputName,$args,$noAutofillSfx);}
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function setupUniqueCheck($inputName,$args,$noAutofillSfx=''){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType, $onSubmitJS;
	$reservedTxt=array();
	$ckRes=processDB('query',"SELECT `".$inputName."` FROM `".$curPanel."`".($recordID?" WHERE `id`!='".$recordID."'":"").($args['uniqueCheckArgs']?($recordID?" AND ":" WHERE ").$args['uniqueCheckArgs']:""));
	while($ckRow=processDB('assoc',$ckRes)){
		//if the text is encrypted, decrypt here 
		$ckText=!empty($args['encryptKey'])?decryptData(accessData('encstr'),$ckRow[$inputName]):$ckRow[$inputName];
		if($ckText=str_replace("'","\'",str_replace("\n"," ",str_replace("\r\n"," ",strtolower(trim($ckText)))))){
			$reservedTxt[]=$ckText;
		}
	}
	if(!empty($args['uniqueCheck']) && is_array($args['uniqueCheck'])){$reservedTxt=array_merge($reservedTxt,$args['uniqueCheck']);}
	$reservedTxt=array_unique($reservedTxt);
	//if this is an existing record, make sure its name does not appear in the list (may appear in reserved names even though its ID was not used in the search above)
	if($recordID && $row[$args['DBcol']]){if($rPos=array_search(strtolower($row[$args['DBcol']]),$reservedTxt)){unset($reservedTxt[$rPos]);}}
	//now setup the javascript to validate unique input for this field
	if(count($reservedTxt)>0){
		$curSubmitJS="ckVal".$inputName."=$('#".($args['noPrefix']?'':'db__').$inputName.$noAutofillSfx."').val();
		if(ckVal".$inputName."!=''){ckVal".$inputName."=String(ckVal".$inputName.").replace(".'/(?:\r\n|\r|\n)/g, " ")'."; 
			uCk".$inputName."=new Array('".implode("','",$reservedTxt)."'); matchFound=0;
			for(i=0;i<=uCk".$inputName.".length;i++){if(String(uCk".$inputName."[i])==String(ckVal".$inputName.").toLowerCase()){
				alert('".($args['alertTxt']?$args['alertTxt']:"Sorry, the text \"'+ckVal".$inputName."+'\" is already being used by another ".strip_tags($args['title']).", or is reserved. Please enter an alternate ".strip_tags($args['title']).".")."');
				$('#".($args['noPrefix']?'':'db__').$inputName.$noAutofillSfx."').focus();
				return false;
			}}
		}";
		/*$html.='<script type="text/javascript">'."$('#db__".$inputName."').blur(function(){".$curSubmitJS."});</script>";*/ #using this causes infinite loops when clicking the alert popup, which blurs the text, etc
		$onSubmitJS.="\n".$curSubmitJS."\n";
	}
}

function htmlEditorBuild($act=0,$inputName="",$args=array(),$parentHTML=""){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	//build the editor - use included sizing, or record level sizing, or sitewide sizing
	$HTMLeditorW=$args['width']?$args['width']:(recordEdit('HTMLeditorW')?recordEdit('HTMLeditorW'):accessData('HTMLeditorW')); 
	$HTMLeditorH=$args['height']?$args['height']:(recordEdit('HTMLeditorH')?recordEdit('HTMLeditorH'):accessData('HTMLeditorH'));
	//show templates and revert if requested
	$showTemplates=table_exists('_page_templates') && (($act && !$args['hideTemplates']) || (!$act && $args['showTemplates']))?1:0;
	$showRevert=$row[$inputName.'Revert'] && (($act && !$args['noRevert']) || (!$act && $args['showRevert']))?1:0;
	if($showTemplates || $showRevert){
		//open the div for templates and content revert options, and add javscript function to handle both
		$html.='<div style="padding-bottom:5px;">
		<script type="text/javascript">
			function '.$inputName."updateEditorContent(rt,id){
				//processes route specific actions
				switch(rt){
					case 'tp': tmpMsg='Loading Template ...'; $('#db__".$inputName."Template').val(id); break;
					case 'rv': tmpMsg='Reverting Content ...'; $('#revertLinkSpan').css('display','none'); break; //NOTE that we dont update the template status when reverting - we dont save revert template data
				}
				//put up loading message and load replacement content
				tinyMCE.get('".($act?$inputName."_html":"db__".$inputName)."').setContent(tmpMsg);
				$.get('/_panels/admin/_page_content.php?rt='+rt+'&id='+id+'&tbl=".$curPanel."',{},function(retHTML){tinyMCE.get('".($act?$inputName."_html":"db__".$inputName)."').setContent(retHTML);});
			}
		</script>";
		//show templates if available - make sure to ONLY show the appropriate template group
		if($showTemplates){
			$tRes=processDB('query',"SELECT * FROM `_page_templates` WHERE `group`='".($args['templateGroup']?$args['templateGroup']:'page')."' ORDER BY `title` ASC");
			if(processDB('rowCt',$tRes)>0){
				$html.='<div style="padding-bottom:5px;"><span class="bodySmallItalic" style="font-weight:bold;color:#831124;">Content&nbsp;Template:</span>&nbsp;<select 
				name="'.$inputName.'_templates" id="'.$inputName.'_templates" onchange="'.$inputName.'updateEditorContent(\'tp\',this.value);"><option value="0">-- Templates --</option>';
				while($tRow=processDB('assoc',$tRes)){
					$html.='<option value="'.$tRow['id'].'"'.(($row[$inputName.'Template']==$tRow['id']||(!$row[$inputName.'Template']&&$tRow['default']))?' selected':'').'>'.$tRow['title'].'</option>';
					if($tRow['default']==1){$args['templateHTML']=$tRow['content'];}
				}
				$html.='</select>
				<input type="hidden" name="db__'.$inputName.'Template" id="db__'.$inputName.'Template" value="'.$row[$inputName.'Template'].'" />
				<input type="hidden" name="type__'.$inputName.'Template" id="type__'.$inputName.'Template" value="INT(10)" />';
			}
			//add a divider if also showing the revert button
			if($showRevert && processDB('rowCt',$tRes)>0){$html.='&nbsp;|&nbsp;&nbsp;';}
		}
		//show revert button if requested and revert content is available
		if($showRevert){
			$html.='<span id="revertLinkSpan"><a href="javascript:'.$inputName.'updateEditorContent(\'rv\','.$row['id'].');" class="bodySmallHot underlineHover" 
			style="white-space:no-wrap;"><img src="/_images/shared/icon_revertRed_norm.png" /> &nbsp;Revert To Previous Content</a></span>';
		}
		$html.='</div>';
	}
	//show editor instructions if requested
	if(empty($args['noInstructions']) || isMobileDevice()){
		$html.='<div style="color:#fff;width:'.($HTMLeditorW+25).'px;padding:2px 0px 1px 0px;background:#535353;text-align:center;font-size:10px;" class="borderRoundTopSM">';
		$html.=isMobileDevice()?'Note: The HTML editor is not available on mobile devices':'Note: RETURN = new paragraph, SHIFT + RETURN = new line';
		$html.='</div>';
	} 
	//setup editor HTML - add 5px per side input body padding, and 15px extra to width for scrollbar
	$html.='<textarea name="'.(!$act?'db__':'').$inputName.($act?'_html':'').'" id="'.(!$act?'db__':'').$inputName.($act?'_html':'').'" rows="18" cols="20" style="height:'.$HTMLeditorH.'px;width:'.($HTMLeditorW+20).'px;">'; 
	//add this htmleditor to the global editors list for use in tinymce initiazation
	$GLOBALS['htmlEditors']=(!empty($GLOBALS['htmlEditors'])?$GLOBALS['htmlEditors'].',':'').(!$act?'db__':'').$inputName.($act?'_html':'');
	//include any existing text if available - if there isnt any existing text, but there is a default template, show that content
	$htmlEditTxt="";
	if($act){
		$htmlEditTxt=(!empty($row[$inputName.'Content'])?$row[$inputName.'Content']:(!empty($args['templateHTML'])?$args['templateHTML']:''));
	}elseif(/*$recordID && */!empty($args['DBcol']) && !empty($row[$args['DBcol']])){
		$htmlEditTxt=$row[$args['DBcol']];
	}elseif(!$recordID && !empty($args['defText'])){
		$htmlEditTxt=$args['defText'];
	}elseif(!empty($args['dispText'])){
		$htmlEditTxt=$args['dispText'];
	}
	//encode any text with htmlentities - this will circumvent problems rendering the editor when form elements such as textarea are used in the content 
	$html.=($htmlEditTxt?htmlentities($htmlEditTxt):"").'</textarea>
	<!--NOTE that this reference to the open editor will ONLY WORK if there is ONLY ONE html editor open, since this variable is GENERIC - it is used by file & media management tinyMCE plugins to find reference to the open HTML editor
	Im SURE there is a better way for the plugins to get a reference to the tinyMCE instance they are operating within.. just dont know what it is off hand...-->
	<script type="text/javascript">var openHTMLeditorRef="'.(!$act?'db__':'').$inputName.($act?'_html':'').'";</script>';
	if(!isMobileDevice() && (!$args['noInstructions'] || $args['showLinkRef'])){
		$html.='<div style="padding:1px 6px 4px 6px;text-align:center;width:'.($HTMLeditorW+13).'px;background-color:#535353;" class="borderRoundBottomSM">';
		//include the link reference if requested - pass the same arguments that were given to this function, which will cover custom media tables and table inclusion/exclusion
		if(!empty($args['showLinkRef'])){$args['skipTR']=1; $html.=dbLinkReference($act,$args);}
		if(!empty($args['showImgGrid'])){$html.=dbImageGrid($act,$args);}
		$html.='</div>';
	}
	//if this NOT an action setup, OR is an htmlONLY action setup, AND there are templates OR revert buttons shown, then move the sidebar title DOWN a bit
	if($parentHTML && ((!$act || $args['htmlOnly']) && ($showRevert || ($showTemplates && processDB('rowCt',$tRes)>0)))){#error_log('edit');
		$parentHTML=str_replace('id="tspan_'.$inputName.'">','id="tspan_'.$inputName.'"><div style="height:'.($showTemplates && processDB('rowCt',$tRes)>0?28:18).'px;"></div>',$parentHTML);
	}
	
	//return both provided HTML and newly generated HTML (provided HTML may have been modified above)
	return $parentHTML.$html;
}	

function dbHTMLeditorSetup($args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open',1);
	$html=htmlEditorBuild(0,$inputName,$args,$html); //NOTE that existing HTML is sent as it may be modified
	//add validations - IGNORE FOR NOW - NOT WORKING (TINY_MCE MUST BE GOOFING IT UP)
	#if(!empty($args['validate'])){$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'","req","A '.escapeString(strip_tags($args['title'])).' is required to continue");';}
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="TEXT" />';
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function dbDatePickerSetup($args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open');
	//setup whether to show an existing date from the database, or the current date
	if($recordID && !empty($row[$args['DBcol']])){$curNum=$row[$args['DBcol']];}
	elseif(!empty($args['defDate'])){$curNum=$args['defDate'];}
	elseif(!empty($args['showDef'])){$curNum=time();}
	else{$curNum="";}
	$html.='<input type="hidden" name="db__'.$inputName.'" id="db__'.$inputName.'" value="'.($curNum?date("m/d/Y H:i:s",$curNum):'').'" />'.
	'<span class="bodyBold" style="color:#0b4806;margin-left:8px;position:relative;top:-7px;" id="dateDisp_'.$inputName.'">'.($curNum?date("m/d/Y",$curNum):'').'</span>';
	//add reset button if requested
	if(empty($args['hideReset'])){$html.='<span id="dateReset_'.$inputName.'" style="visibility:'.($curNum?'visible':'hidden').';position:relative;top:-7px;margin-left:6px;"><a 
	href="javascript:void(0);" onclick="$(\'#db__'.$inputName.'\').val(\'\');$(\'#dateDisp_'.$inputName.'\').html(\'\');$(\'#dateReset_'.$inputName.'\').css(\'visibility\',\'hidden\');'.($args['onchange']?$args['onchange']:'').'">clear date</a></span>';}
	$html.='<script type="text/javascript">
	$(function(){
		$("#db__'.$inputName.'").datepicker({
			showOn: "button",
			//buttonImage: "/_images/shared/icon-calendar.gif",
			buttonImage: "/_images/shared/calendar-24.png",
			buttonImageOnly: true,
			onSelect: function(dateText, inst){$("#dateDisp_'.$inputName.'").html(dateText);$("#dateReset_'.$inputName.'").css(\'visibility\',\'visible\');'.($args['onchange']?$args['onchange']:'').'},
			//buttonText: "Select Date",
			showAnim: "fadeIn",
			autoSize: true,
			changeYear: true,
			'.($args['beforeShowDay']?'beforeShowDay: '.$args['beforeShowDay'].',':'').'
			yearRange: "-'.($args['previousYears']?$args['previousYears']:90).':+'.($args['futureYears']?$args['futureYears']:10).'"
		});
	});
	</script>';
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="INT(11)" />';
	
	//add validations
	if(!empty($args['validate'])){$GLOBALS['validations'].="\n".'frmvalidator.addValidation("db__'.$inputName.'","req","A '.escapeString(strip_tags($args['title'])).' is required to continue");';}
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function dbDateSelectSetup($args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open');
	
	//if DBcol=='dateRange', setup 2 date selects named startDate and stopDate
	if(!empty($args['DBcol']) && ($args['DBcol']=='dateRange' || $args['DBcol']=='timeRange')){
		$type=($args['DBcol']=='dateRange'?'Date':'Time');
		$args['noTR']=1;
		$args['DBcol']='start'.$type; $html.=dbDateSelectSetup($args).'&mdash;&nbsp;&nbsp;&nbsp;';
		$args['DBcol']='stop'.$type; $html.=dbDateSelectSetup($args);
		//record any old values
		if($recordID && $row['start'.$type]){$_SESSION['oldValues']['start'.$type]=$row['start'.$type];}
		if($recordID && $row['stop'.$type]){$_SESSION['oldValues']['stop'.$type]=$row['stop'.$type];}
		//now return whatever HTML was generated
		return $html.buildCommon($args,'close');
	}
	
	//setup whether to show an existing date from the database, or the current date
	if(/*$recordID && */$row[$args['DBcol']] && $row[$args['DBcol']]!='0000-00-00 00:00:00'){
		$curNum=($args['isInt']?$row[$args['DBcol']]:strtotime($row[$args['DBcol']]));
	}else{
		$curNum=$args['defDate']?$args['defDate']:time();
	}
	//now set up values for the date select boxes
	$dateVars=array('month'=>'n','day'=>'j','year'=>'Y','hour'=>'g','minute'=>'i');
	foreach($dateVars as $name => $code){
			//print date("n/j/y - g:ia",$curNum);
		$checkNum=date($code,$curNum);
		if(strpos($name,'month')===0){$numList=array(1,12);}
		if(strpos($name,'day')===0){$numList=array(1,31);}
		//have the year select extend 10 years to either side of the current year - unless the saved date is older than 10 years, in which case make it the beginning year
		if(strpos($name,'year')===0){
			if(date("Y",$curNum)<(date("Y")-10)){$startDate=date("Y",$curNum);}else{$startDate=date("Y")-10;}
			if(date("Y",$curNum)>(date("Y")+10)){$endDate=date("Y",$curNum);}else{$endDate=date("Y")+10;}
			$numList=array($startDate,$endDate);
		}
		if(strpos($name,'hour')===0){$numList=array(1,12);}
		if(strpos($name,'minute')===0){$numList=array(0,59);}
		//now set up each date select list - NOTE, only do hour and minute if requested
		$createSelect=1;
		if($name=="hour" && !$args['useHour']){
			$html.='<input type="hidden" name="'.$inputName.'_'.$name.'" id="'.$inputName.'_'.$name.'" value="00" />';
			$createSelect=0;
		}elseif($name=="minute" && (!$args['useMin'] || !$args['useHour'])){
			$html.='<input type="hidden" name="'.$inputName.'_'.$name.'" id="'.$inputName.'_'.$name.'" value="00" />';
			$createSelect=0;
		}elseif(($name=="month" || $name=="day" || $name=="year") && $args['hideDate']){
			$html.='<input type="hidden" name="'.$inputName.'_'.$name.'" id="'.$inputName.'_'.$name.'" value="00" />';
			$createSelect=0;
		}
		//create the select list if requested
		if($createSelect){
			$htmlSelect='<select name="'.$inputName.'_'.$name.'" id="'.$inputName.'_'.$name.'"'.($args['allowNoDate']?' onchange="$(\'#'.$inputName.'_noDate\').attr(\'checked\',false);"':'').'>';
			for($ii=$numList[0];$ii<=$numList[1];$ii++){
				$showNum=$ii;
				//special setups for minutes
				if($name=='minute'){
					if(!empty($args['minInc'])){$showNum*=intval($args['minInc']);}
					if($showNum<10){$showNum='0'.$showNum;}
					if($showNum>$numList[1]){break;}
				}
				$htmlSelect.='<option value="'.$showNum.'"';
				if($checkNum==$showNum){$htmlSelect.=' selected';}
				$htmlSelect.='>'.$showNum.'</option>';
			}
			$htmlSelect.='</select>';
			//now use the name variable to hold the select data for this specific select list
			eval("\$".$name.$i."=\$htmlSelect;");
		}
	}
	//now assemble the date select lists
	$dateHTML="";
	if(empty($args['hideDate'])){
		if(empty($args['hideMonth'])){$dateHTML.=$month;}else{$html.='<input type="hidden" name="'.$inputName.'_month" id="'.$inputName.'_month" value="1" />';}
		if(empty($args['hideDay'])){if($dateHTML!=""){$dateHTML.='/';}$dateHTML.=$day;}else{$html.='<input type="hidden" name="'.$inputName.'_day" id="'.$inputName.'_day" value="1" />';}
		if(empty($args['hideYear'])){if($dateHTML!=""){$dateHTML.='/';}$dateHTML.=$year;}else{$html.='<input type="hidden" name="'.$inputName.'_year" id="'.$inputName.'_year" value="2000" />';}
	}
	$html.=$dateHTML;
	//add the time select lists if requested
	if(empty($args['hideDate']) && !empty($args['useHour']) && $dateHTML!=""){$html.='&nbsp;-&nbsp;';}
	if(!empty($args['useHour'])){$html.=$hour;}
	if(!empty($args['useMin']) && !empty($args['useHour'])){$html.=':'.$minute;}
	//if time is being used, add am or pm
	if(!empty($args['useHour'])){
		$html.='<select name="'.$inputName.'_ampm" id="'.$inputName.'_ampm">';
		if(date("a",$curNum)=='am'){$html.='<option value="am" selected>am</option><option value="pm">pm</option>';}
		if(date("a",$curNum)=='pm'){$html.='<option value="am">am</option><option value="pm" selected>pm</option>';}
		$html.='</select>';
	}
	$html.='&nbsp;&nbsp;';
	//if the allowNoDate arg was sent, add a checbox to reset date
	if(!empty($args['allowNoDate'])){
		$html.='<span style="display:inline-block;border-radius:2px;background:#ddd;padding:2px 8px 2px 3px;position:relative;top:2px;"><input type="checkBox" value="1" name="'.$inputName.'_noDate" id="'.$inputName.'_noDate" ';
		//if there is no record yet, then have this checked by default
		if(!$recordID || empty($row[$args['DBcol']]) || $row[$args['DBcol']]=='0000-00-00 00:00:00'){$html.="checked ";}
		$html.='/><label for="'.$inputName.'_noDate" style="position:relative;top:-2px;cursor:pointer;">&nbsp;No&nbsp;'.(empty($args['hideDate'])?'Date':'Time').'&nbsp;Set</label></span>';
	}
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="'.($args['isInt']?'INT(11)':'DATETIME').'" />';
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function dbDateFieldSetup($args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open');
	//setup whether to show an existing date, or just blank input fields
	if(/*$recordID && */$row[$args['DBcol']] && $row[$args['DBcol']]!='0000-00-00 00:00:00'){
		$showDate=1; $curNum=($args['isInt']?$row[$args['DBcol']]:strtotime($row[$args['DBcol']]));
	}else{
		$showDate=0;
	}
	//month
	$html.='<input type="text" name="'.$inputName.'_month" id="'.$inputName.'_month" value="';
	if($showDate){$html.=date("m",$curNum);}else{$html.='mm';}
	$html.='" size="3" maxlength="2" onFocus="opener.clearText(\''.$inputName.'_month\',\'popWin\')" />&nbsp;/&nbsp;';
	//day
	$html.='<input type="text" name="'.$inputName.'_day" id="'.$inputName.'_day" value="';
	if($showDate){$html.=date("d",$curNum);}else{$html.='dd';}
	$html.='" size="3" maxlength="2" onFocus="opener.clearText(\''.$inputName.'_day\',\'popWin\')" />&nbsp;/&nbsp;';
	//year
	$html.='<input type="text" name="'.$inputName.'_year" id="'.$inputName.'_year" value="';
	if($showDate){$html.=date("Y",$curNum);}else{$html.='yyyy';}
	$html.='" size="5" maxlength="4" onFocus="opener.clearText(\''.$inputName.'_year\',\'popWin\')" />&nbsp;';
	if(!empty($args['useHour'])){
		//hour
		$html.='-&nbsp;<input type="text" name="'.$inputName.'_hour" id="'.$inputName.'_hour" value="';
		if($showDate){$html.=date("g",$curNum);}else{$html.='hh';}
		//if($showDate){html.=date("h",$curNum);}else{html.='hh';}
		$html.='" size="3" maxlength="2" onFocus="opener.clearText(\''.$inputName.'_hour\',\'popWin\')" />&nbsp;:&nbsp;';
	}
	if(!empty($args['useMin'])){
		//minutes
		$html.='<input type="text" name="'.$inputName.'_minute" id="'.$inputName.'_minute" value="';
		if($showDate){$html.=date("i",$curNum);}else{$html.='mm';}
		$html.='" size="3" maxlength="2" onFocus="opener.clearText(\''.$inputName.'_minute\',\'popWin\')" />&nbsp;';
	}
	if(!empty($args['useHour'])){
		//am or pm
		$html.='<select name="'.$inputName.'_ampm" id="'.$inputName.'_ampm">';
		if(date("a",$curNum)=='am'){$html.='<option value="am" selected>am</option><option value="pm">pm</option>';}
		if(date("a",$curNum)=='pm'){$html.='<option value="am">am</option><option value="pm" selected>pm</option>';}
		$html.='</select>';
	}
	$html.='&nbsp;&nbsp;';
	//if the allowNoDate arg was sent, add a checbox to reset date
	if(!empty($args['allowNoDate'])){
		$html.='-&nbsp;<input type="checkBox" value="1" name="'.$inputName.'_noDate" id="'.$inputName.'_noDate" ';
		//if there is no record yet, then have this checked by default
		if(!$recordID || !$row[$args['DBcol']] || $row[$args['DBcol']]=='0000-00-00 00:00:00'){$html.="checked ";}
		$html.='/>&nbsp;No&nbsp;Date&nbsp;Set';
	}
	$html.='</nobr>';
	//add validations
	if(!empty($args['validate'])){
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_month","req","A month is required to continue");';
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_month","numeric","A numeric month is required to continue");';
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_day","req","A day is required to continue");';
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_day","numeric","A numeric day is required to continue");';
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_year","req","A year is required to continue");';
		$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_year","numeric","A numeric year is required to continue");';
		if(!empty($args['useHour'])){
			$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_hour","req","An hour is required to continue");';
			$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_hour","numeric","A numeric hour is required to continue");';
		}
		if(!empty($args['useMin'])){
			$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_minute","req","Minutes are required to continue");';
			$GLOBALS['validations'].="\n".'frmvalidator.addValidation("'.$inputName.'_minute","numeric","Numeric minutes are required to continue");';
		}
	}
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="'.($args['isInt']?'INT(11)':'DATETIME').'" />';
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function dbSelectSetup($args=array()){
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType, $tblHasRows; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	if($recordID && $row[$inputName]){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open');
	//first use the forced selection value if provided, next DB text if any exists, next check for sent defText, finally leave the field empty
	$checkOpt='';
   if(!empty($args['forceSelect'])){$checkOpt=$args['forceSelect'];}
	elseif(!empty($row[$args['DBcol']])){$checkOpt=$row[$args['DBcol']];}
	elseif(!empty($args['dispSelect'])){$checkOpt=$args['dispSelect'];}
	elseif(!$recordID && !empty($args['defSelect'])){$checkOpt=$args['defSelect'];} 	
	//if an encryptKey was passed, then decode the checkOpt value for comparrison use below
	if($checkOpt && !empty($args['encryptKey'])){$checkOpt=decryptData($args['encryptKey'],$checkOpt);}
	//if selectList is already an array, just use it as the selectList to show
	if(!is_array($args['selectList'])){
		//see if one of the default select lists was requested (selectList will be a string in this case)
		switch($args['selectList']){
		
			case 'dispOrder':
				//setup a display order select list
				$oMax=!$tblHasRows?0:processDB('queryRowCt',("SELECT `id` FROM `".$curPanel."` WHERE `dispOrder`!='' AND `dispOrder`!='999999'".($GLOBALS['markDeleted']?" AND `deleted`!='1'":"").
            ($args['filterString']?" AND ".$args['filterString']:"").($args['orderBy']?" ORDER BY `".$args['orderBy'].'`':"").($args['orderDir']?" ".$args['orderDir']:"")));
				if(!$oMax){$oMax=0;}
				//setup the display order select list based on the number of available rows plus 1 if this is a new record
				if(!$recordID || $_SESSION['oldValues'][$inputName]=="" || $_SESSION['oldValues'][$inputName]=="999999"){$oMax+=1;}
				//setup a numeric list based on the number or rows found in the current DB table
				$args['selectList']=array();
				if(!empty($args['descOrder'])){
					for($i=$oMax;$i>0;$i--){$args['selectList'][]=$i;}
				}else{
					for($i=1;$i<=$oMax;$i++){$args['selectList'][]=$i;}
				}
				//setup the db field type for dispOrder fields
				$args['isInt']=1;
			break;
		
			case 'indicia':
				//$args['selectList']=array('&reg;','&#8482;','SM');
				$args['selectList']=array('&reg;','TM','SM');
				$args['sort']=1;
			break;
		
			case 'statesCanada':
         case 'statesCanadaNames':
         case 'statesCanadaNamesDisp':
         case 'statesCanadaIntNames':
         case 'statesCanadaIntNamesDisp':
				#$statesCanada=array('Alberta','British Columbia','Manitoba','New Brunswick','Newfoundland and Labrador','Northwest Territories',
				#'Nova Scotia','Nunavut','Ontario','Prince Edward Island','Quebec','Saskatchewan','Yukon');
            $canada=array("provinces"=>"-- Canadian Provinces --","AB"=>"Alberta","BC"=>"British Columbia","MB"=>"Manitoba","NB"=>"New Brunswick","NL"=>"Newfoundland and Labrador","NS"=>"Nova Scotia","NT"=>"Northwest Territories","NU"=>"Nunavut","ON"=>"Ontario","PE"=>"Prince Edward Island","QC"=>"Quebec","SK"=>"Saskatchewan","YT"=>"Yukon");
         case 'states':
         case 'statesNames':
         case 'statesNamesDisp':
				#$args['selectList']=array('AK','AL','AR','AZ','CA','CO','CT','DC','DE','FL','GA','HI','IA','ID','IL','IN','KS','KY','LA','MA','MD','ME','MI','MN','MO',
				#'MS','MT','NC','ND','NE','NH','NJ','NM','NY','NV','OH','OK','OR','PA','RI','SC','SD','TN','TX','UT','VA','VT','WA','WI','WV','WY');
            $retArr=array("AL"=>"Alabama","AK"=>"Alaska","AZ"=>"Arizona","AR"=>"Arkansas","CA"=>"California","CO"=>"Colorado","CT"=>"Connecticut","DE"=>"Delaware","DC"=>"District Of Columbia","FL"=>"Florida","GA"=>"Georgia","HI"=>"Hawaii","ID"=>"Idaho","IL"=>"Illinois","IN"=>"Indiana","IA"=>"Iowa","KS"=>"Kansas","KY"=>"Kentucky","LA"=>"Louisiana","ME"=>"Maine","MD"=>"Maryland","MA"=>"Massachusetts","MI"=>"Michigan","MN"=>"Minnesota","MS"=>"Mississippi","MO"=>"Missouri","MT"=>"Montana","NE"=>"Nebraska","NV"=>"Nevada","NH"=>"New Hampshire","NJ"=>"New Jersey","NM"=>"New Mexico","NY"=>"New York","NC"=>"North Carolina","ND"=>"North Dakota","OH"=>"Ohio","OK"=>"Oklahoma","OR"=>"Oregon","PA"=>"Pennsylvania","PR"=>"Puerto Rico","RI"=>"Rhode Island","SC"=>"South Carolina","SD"=>"South Dakota","TN"=>"Tennessee","TX"=>"Texas","UT"=>"Utah","VT"=>"Vermont","VA"=>"Virginia","WA"=>"Washington","WV"=>"West Virginia","WI"=>"Wisconsin","WY"=>"Wyoming");
				if($canada){$retArr=array_merge(array("states"=>"-- US States --"),$retArr,$canada);}
            if(strpos($args['selectList'],'Int')!==false){$retArr=array_merge(array("international"=>"International"),$retArr);}
            if(strpos($args['selectList'],'Names')===false){$retArr=array_keys($retArr);}
            elseif(strpos($args['selectList'],'Disp')===false){$retArr=array_values($retArr);}
            $args['selectList']=$retArr;
				#if($statesCanada){$args['selectList']=array_merge($args['selectList'],$statesCanada);}
				$args['sort']=0;
			break;

         case 'states':
            case 'canada':
            case 'statesContiguous':
            case 'statesTerritories':
            case 'statesNoTerritories':
            case 'statesprovinces':
            case 'statesprovincesInt':
               $selectList=array(""=>$selectDef);
               if($type!='canada'){
                  if($type=='statesprovincesInt'){$selectList["international"]="International";}
                  if(strpos($type,'province')!==false){$selectList["states"]="-- US States --";}
                  $selectList=array_merge($selectList,array("AL"=>"Alabama","AK"=>"Alaska","AZ"=>"Arizona","AR"=>"Arkansas","CA"=>"California","CO"=>"Colorado","CT"=>"Connecticut","DE"=>"Delaware","DC"=>"District Of Columbia","FL"=>"Florida","GA"=>"Georgia","HI"=>"Hawaii","ID"=>"Idaho","IL"=>"Illinois","IN"=>"Indiana","IA"=>"Iowa","KS"=>"Kansas","KY"=>"Kentucky","LA"=>"Louisiana","ME"=>"Maine","MD"=>"Maryland","MA"=>"Massachusetts","MI"=>"Michigan","MN"=>"Minnesota","MS"=>"Mississippi","MO"=>"Missouri","MT"=>"Montana","NE"=>"Nebraska","NV"=>"Nevada","NH"=>"New Hampshire","NJ"=>"New Jersey","NM"=>"New Mexico","NY"=>"New York","NC"=>"North Carolina","ND"=>"North Dakota","OH"=>"Ohio","OK"=>"Oklahoma","OR"=>"Oregon","PA"=>"Pennsylvania","PR"=>"Puerto Rico","RI"=>"Rhode Island","SC"=>"South Carolina","SD"=>"South Dakota","TN"=>"Tennessee","TX"=>"Texas","UT"=>"Utah","VT"=>"Vermont","VA"=>"Virginia","WA"=>"Washington","WV"=>"West Virginia","WI"=>"Wisconsin","WY"=>"Wyoming"));
                  if($type=='statesContiguous'){unset($selectList['AK']); unset($selectList['HI']); unset($selectList['PR']);} //remove non contiguous states/territories
                  if($type=='statesNoTerritories'){unset($selectList['PR']);}  //remove US territories
                  #if($type=='statesTerritories'){$selectList=array_merge($selectList,array("PR"=>"Puerto Rico")); ksort($selectList);}  //add US territories
               }
               if($type=='canada' || $type=='statesprovinces' || $type=='statesprovincesInt'){$selectList=array_merge($selectList,array("provinces"=>"-- Canadian Provinces --","AB"=>"Alberta","BC"=>"British Columbia","MB"=>"Manitoba","NB"=>"New Brunswick","NL"=>"Newfoundland and Labrador","NS"=>"Nova Scotia","NT"=>"Northwest Territories","NU"=>"Nunavut","ON"=>"Ontario","PE"=>"Prince Edward Island","QC"=>"Quebec","SK"=>"Saskatchewan","YT"=>"Yukon"));}
            break;

			case 'mnCounties': //2-3-21 NO PAIN
				$args['selectList']=array('Aitkin','Anoka','Becker','Beltrami','Benton','Big Stone','Blue Earth','Brown','Carlton','Carver','Cass','Chippewa','Chisago','Clay','Clearwater','Cook','Cottonwood','Crow Wing','Dakota','Dodge','Douglas','Faribault','Fillmore','Freeborn',
				'Goodhue','Grant','Hennepin','Houston','Hubbard','Isanti','Itasca','Jackson','Kanabec','Kandiyohi','Kittson','Koochiching','Lac Qui Parle','Lake','Lake Of The Wood','Le Sueur','Lincoln','Lyon','Mahnomen','Marshall','Martin','McLeod','Meeker','Mille Lacs','Morrison',
				'Mower','Murray','Nicollet','Nobles','Norman','Olmsted','Otter Tail','Pennington','Pine','Pipestone','Polk','Pope','Ramsey','Red Lake','Redwood','Renville','Rice','Rock','Roseau','St. Louis','Scott','Sherburne','Sibley','Stearns','Steele','Stevens','Swift','Todd',
				'Traverse','Wabasha','Wadena','Waseca','Washington','Watonwan','Wilkin','Winona','Wright','Yellow Medicine');
			break;
			
			case 'txtMonth':
				$args['selectList']=array('January','February','March','April','May','June','July','August','September','October','November','December');
			break;
			
			case 'numMonth':
				$args['selectList']=array('01','02','03','04','05','06','07','08','09','10','11','12');
			break;
			
			case 'numDay':
				$args['selectList']=array('01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18','19','20','21','22','23','24','25','26','27','28','29','30','31');
			break;
			
			case 'numYear':
				//have the year select extend 10 years past the current year
				$args['selectList']=array();
				$startDate=date("Y");$endDate=date("Y")+10;
				for($i=$startDate;$i<=$endDate;$i++){$args['selectList'][]=$i;}
			break;
			
			case 'otherDBcol':
				//create select list from another data table column
				$q="SELECT DISTINCT `".$args['otherDBcol']."`".($args['otherDBdisp']?",`".(is_array($args['otherDBdisp'])?implode('`,`',$args['otherDBdisp']):$args['otherDBdisp'])."`":"")." FROM `".$args['otherDB']."`".($args['filterString']?" WHERE ".$args['filterString']:"").
				($args['orderBy']?" ORDER BY `".$args['orderBy'].'`':"").($args['orderDir']?" ".$args['orderDir']:""); #error_log($q);
				$sRes=processDB('query',$q);
				$args['selectList']=array(); $args['assocArray']=$args['otherDBdisp']?1:0;
				if(processDB('rowCt',$sRes)>0){while($sRow=processDB('assoc',$sRes)){
					$dColVal=$args['encryptKey']?decryptData($args['encryptKey'],$sRow[$args['otherDBcol']]):$sRow[$args['otherDBcol']]; //if an encryptKey was passed, then decode the value before placing it in the select list
					if(!empty($args['otherDBdisp'])){
						if(is_array($args['otherDBdisp'])){
							$str=""; $eAddFound=0; 
							foreach($args['otherDBdisp'] as $otCol){
								if($otCol=='eAdd'||$otCol=='eAdd_alt'||$otCol=='beAdd'){if($eAddFound){continue;}else{$eAddFound=1;}}
								if(empty($args['otherDBdispUniqueText'])||strpos($str,$sRow[$otCol])===false){
									$lstVal=$otCol=='eAdd'||$otCol=='eAdd_alt'||$otCol=='beAdd'?'- '.decryptData(accessData('encstr'),$sRow[$otCol]):($otCol=='date'||$otCol=='tStamp'?date("n/j/y",$sRow[$otCol]):$sRow[$otCol]);
									$str.=($str?($args['otherDBdispConcat']?$args['otherDBdispConcat']:' '):'').$lstVal;
								}
							}
							$args['selectList'][$str]=$dColVal;
						}else{
							//since we're using the display column as an array key, make SURE it is unique and will not be overwritten (the DISTINCT query check was performed on the otherDBcol value)
							$arKey=$sRow[$args['otherDBdisp']];
							while(array_key_exists($arKey,$args['selectList'])){$arKey.=" ";}
							$args['selectList'][$arKey]=$dColVal;
						}
					}else{
						$args['selectList'][]=$dColVal;
					}
				}}
				$args['encryptKey']=0; //unset encrypt key since we don't want it used below
				$args['reverseKeyVals']=1;
			break;
			
			case 'numList':
				//create a numeric select list based on minVal and maxVal arguments, or just 1-10 if min and max vals are absent
				$args['selectList']=array();
				if((!$args['minVal'] && $args['minVal']!==0) || !$args['maxVal']){$args['minVal']=1;$args['maxVal']=10;}
				for($i=$args['minVal'];$i<=$args['maxVal'];$i++){$args['selectList'][]=$i;}
				$args['isInt']=1;
			break;
			
			case 'DBcol':
			default:
				//create select list from a column in the current data table	
            $altDbOpen=accessData('altTableDbCheck','connect',$curPanel);
				$sRes=processDB('query',"SELECT DISTINCT `".$args['DBcol']."` FROM `".$curPanel."`".($args['filterString']?" WHERE ".$args['filterString']:"").($args['orderBy']?" ORDER BY `".$args['orderBy'].'`':"").($args['orderDir']?" ".$args['orderDir']:""));
				$args['selectList']=array();
				//now add all of the database results
				if(processDB('rowCt',$sRes)>0){while($sRow=processDB('assoc',$sRes)){
					$dColVal=$args['encryptKey']?decryptData($args['encryptKey'],$sRow[$args['DBcol']]):$sRow[$args['DBcol']]; //if an encryptKey was passed, then decode the value before placing it in the select list
					$args['selectList'][]=$dColVal;
				}}
				$args['encryptKey']=0; //unset encrypt key since we don't want it used below
            if($altDbOpen){connectDB();$altDbOpen=0;}
				#print_r($args['selectList']);exit;
			break;
		}
	}
	//now, if the perpetualOpts argument was passed and is an array, merge it with the database results
	if(is_array($args['perpetualOpts'])){
		$args['selectList']=array_unique(array_merge($args['perpetualOpts'],$args['selectList']));
	}
	//if defSelect was provided, add it to the array if not already available
	if(!empty($args['defSelect']) && empty($args['defSelectNoAdd'])){
		if(is_array($args['defSelect']) || (!in_array($args['defSelect'],$args['selectList']) && !array_key_exists($args['defSelect'],$args['selectList']))){
			$args['selectList']=array_unique(array_merge((!is_array($args['defSelect'])?array($args['defSelect']):$args['defSelect']),$args['selectList']));
		}
	}
	//now see if the list should be sorted alphabetically
	if(!empty($args['sort'])){
		if(!empty($args['reverseKeyVals'])){ksort($args['selectList'],SORT_NATURAL);}
		else{natcasesort($args['selectList']);}
	}
	//if a firstOption was indicated, place it in the selectList array now - this DOES NOT WORK with associate arrays
	if(is_array($args['selectList']) && $args['firstOption']){array_unshift($args['selectList'],$args['firstOption']);}
	//remove any duplicate entries
	$args['selectList']=array_unique($args['selectList']);

	//return array alone if requested - 7/1/21
	if(!empty($args['retArray'])){return $args['selectList']?$args['selectList']:array();}
	
	//now setup the select list, ONLY if there is some value to the selectList argument
	if(is_array($args['selectList']) && count($args['selectList'])>0){
		$noEdit=$args['readonly']||$args['disabled']?'noEdit':''; //5-20-22 MAS events - if this select is marked as NOT EDITABLE then set up a hidden input to carry any existing value
		if($noEdit){$html.='<input type="hidden" name="db__'.$inputName.'" id="db__'.$inputName.'" value="'.$checkOpt.'" />';}
		$html.='<select'.($noEdit?' disabled="1"':'').' name="db__'.$noEdit.$inputName.'" id="db__'.$noEdit.$inputName.'"'.($args['width']||$args['style']?' style="'.($args['width']?'width:'.$args['width'].'px;max-width:none;':'').($args['style']?$args['style']:'').'"':'');
		//add onchange scripting if requested
		if(!empty($args['allowNew']) || !empty($args['onchange'])){
			$html.=' onchange="';
			if(!empty($args['allowNew'])){$html.='if($(\'#db__'.$inputName.' option:selected\').val()==\'addNew\'){$(\'#addNew_'.$inputName.'\').css({display:\'block\'});}else{$(\'#addNew_'.$inputName.'\').css({display:\'none\'});};';}
			if(!empty($args['onchange'])){$html.=$args['onchange'];}
			$html.='" ';
		}
		$html.='>';
		
		//if the selectOneDef argument was sent, use it as the default first option (this trumps the firstOption argument)
		if(!empty($args['selectOneDef'])){
			$ttl=(!$args['selectOneDefExact']?'-- ':'').($args['selectOneDefTitle']?$args['selectOneDefTitle']:'Select One').(!$args['selectOneDefExact']?' --':'');
			$html.='<option value="'.($args['selectOneDefValue']?$args['selectOneDefValue']:'').'">'.$ttl.'</option>';
		}
		
		//if new entries are allowed, add that to the list here
		if(!empty($args['allowNew'])){$html.='<option value="addNew">** Add New '.$args['title'].' **</option>';}
		
		//setup select options
		#foreach($showList as $curKey => $curVal){
		foreach($args['selectList'] as $curKey=>$curVal){
			//setup key option value - if key is an integer, use the current value as the key
			$curKey=(!is_int($curKey)?trim($curKey):($args['encryptKey']?decryptData($args['encryptKey'],$curVal):$curVal));
			//switch key and value placements if requested
			$optKey=$args['reverseKeyVals']?$curVal:$curKey;
			$optVal=$args['reverseKeyVals']?$curKey:$curVal;
			//if an encryptKey was passed, then decode the value before placing it in the select list
			if(!empty($args['encryptKey'])){$optVal=decryptData($args['encryptKey'],$optVal);}
			//setup the select options - check for previously selected options
			if($optVal!=""){
				$html.='<option value="'.convertToHTML($optKey).'" ';
				#error_log($optKey.' : '.$checkOpt);
				if($optKey==$checkOpt){$html.=' selected';}
				$html.='>'.$optVal.'</option>';
			}
		}
		$html.='</select>';
		//if uniqueCheck was sent, we need to do a javascript test against either any other entries in the current column, COMBINED with any provided values (if uniqueCheck is an array)
		if(!empty($args['uniqueCheck'])){
			$args['alertTxt']='The selected '.$args['title']." option has already been used. Please select another ".$args['title'];
			setupUniqueCheck($inputName,$args);
		}
	}else{
	//show 'none available' if the user is NOT allowed to input new information, otherwise the new info field will just show up and no select list
		if(empty($args['allowNew'])){$html.='<span style="color:#FF0000;">Unavailable</span>';}
	}
	//if $args['allowNew']=1 then also allow the user to enter a new value in a field instead of just making a list selection
	if(!empty($args['allowNew'])){
		if(is_array($args['selectList']) && count($args['selectList'])>0){
			$html.='<div id="addNew_'.$inputName.'" style="display:none;">';
			$html.='<div style="color:#25580A;padding:3px;">New '.$args['title'].':</div>';
			//only colorize the input field background if a select list is present
			$html.='<input type="text" style="background-color:#F5ECDD;'.($args['width']?'width:'.($args['width']-10).'px;':'').'"';
		}else{
			$html.='<input type="hidden" name="db__'.$inputName.'" id="db__'.$inputName.'" value="addNew" />
			<input type="text"'.($args['onblur']?' onblur="'.$args['onblur'].'"':'').($args['onkeyup']?' onkeyup="'.$args['onkeyup'].'"':'').($args['width']?' style="width:'.($args['width']-10).'px;"':'');
		}
		$html.=' name="new__'.$inputName.'" id="new__'.$inputName.'"';
		if(!empty($args['maxLength'])){$html.=' maxlength="'.$args['maxLength'].'"';}else{$html.=' maxlength="255"';}
		if(empty($args['width'])){$html.=' size="'.($args['size']?$args['size']:'35').'"';}
		//only auto clear the text if requested
		if(!empty($args['clearText'])){$html.=' onFocus="opener.clearText(\'db__'.$inputName.'\',\'popWin\')"';}
		$html.=' />';
		if(is_array($args['selectList']) && count($args['selectList'])>0){$html.='</div>';}
	}
	//check for presence of this column in database, and create appropriate column type
	if(!empty($args['isInt'])){
		$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="INT" />';
	}elseif(!empty($args['isFloat'])){
		$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="FLOAT" />';
		#$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="DECIMAL(6,3)" />';
	}else{
		$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="VARCHAR(255)" />';
	}
	//setup validation if requested 
	if(!empty($args['validate'])){
      $GLOBALS['validations'].="\n".'frmvalidator.addValidation("db__'.$inputName.'","'.(!empty($args['allowNew'])?'selectOrField':'req').'","A '.escapeString(strip_tags($args['title'])).' is required to continue");';
   }
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

function dbCheckBoxSetup($args=array()){
	//arguments array keys = title,DBcol,checked
	//grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html=""; $args['checkbox']=1;
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName',0,1);
	if($recordID/* && $row[$inputName]*/){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open');
	$html.='<input type="checkbox" name="db__'.$inputName.'" id="db__'.$inputName.'" value="'.($args['inputVal']?$args['inputVal']:'1').'"'.($args['inputClass']?' class="'.$args['inputClass'].'"':'');
	//add onchange/onclick handler if requested
	if(!empty($args['onclick'])||!empty($args['onchange'])){$html.=' onclick="'.(!empty($args['onclick'])?$args['onclick']:$args['onchange']).'"';}
	//if there is previous data, use it to determine checked status, otherwise use default args
	if((/*$recordID && */$row[$args['DBcol']]) || (!$recordID && $args['checked']) || $args['alwaysChecked']){$html.=' checked';}
	if(!empty($args['disabled'])){$html.=' disabled';}
	$html.=' />';
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="TINYINT(1)" />';
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close',0,1);
}

function dbColorPickerSetup($args=array()){
   //grab globals and reset variables
	global $curPanel, $recordID, $row, $rType; $html="";
	//setup common code & save previous data in the oldValues session array
	$inputName=buildCommon($args,'inputName');
	if($recordID/* && $row[$inputName]*/){$_SESSION['oldValues'][$inputName]=$row[$inputName];}
	$html=buildCommon($args,'open',1);
	$html.='
	<script type="text/javascript">
		$(document).ready(function(){$("#picker_'.$inputName.'").farbtastic("#db__'.$inputName.'");});
		function toggleColorOpts'.$inputName.'(){
			$("#picker_'.$inputName.'Div").css("display",$("#picker_'.$inputName.'Div").css("display")=="none"?"block":"none");
			$("#picker_'.$inputName.'Link").html($("#picker_'.$inputName.'Div").css("display")=="none"?"Show Color Picker":"Hide Color Picker");
		}
	</script>
	<input type="text" id="db__'.$inputName.'" name="db__'.$inputName.'" value="'.($row[$inputName]?$row[$inputName]:($args['defColor']?$args['defColor']:"#000000")).'" style="width:50px;" /> 
	&nbsp;<a href="javascript:toggleColorOpts'.$inputName.'();" id="picker_'.$inputName.'Link">Show Color Picker</a>
	<div style="display:none;" id="picker_'.$inputName.'Div"><div id="picker_'.$inputName.'" align="left"></div></div>';
	//check for presence of this column in database
	$html.='<input type="hidden" name="type__'.$inputName.'" id="type__'.$inputName.'" value="VARCHAR(20)" />';
	//now return whatever HTML was generated
	return $html.buildCommon($args,'close');
}

//function to create the common table elements shared by all (or most) above inputs
function buildCommon($args=array(),$dir=0,$tTop=0,$ckBoxInput=0){
	$html="";
	switch($dir){
		case 'inputName': $html=$args['inputName']?$args['inputName']:$args['DBcol']; break;
		case 'open':
			if(empty($args['noTR']) && empty($args['trSkip'])){
				if(!empty($args['addTable'])){$html.='<table border="0" cellpadding="4" cellspacing="0">';}
				$html.='<tr id="'.($args['trID']?$args['trID']:'tr_'.buildCommon($args,'inputName')).'"';
				if(!empty($args['TRcolor'])){$args['trColor']=$args['TRcolor'];}
				if(!empty($args['trColor'])){$html.=' bgColor="'.$args['trColor'].'"';}
				if(!empty($args['trStyle'])){$html.=' style="'.$args['trStyle'].'"';}
				if(!empty($args['trClass'])){$html.=' class="'.$args['trClass'].'"';}
				$html.='><td id="td_'.buildCommon($args,'inputName').'" align="right" class="bodyPlain'.($args['titleClass']?' '.$args['titleClass']:($args['class']?' '.$args['class']:'')).'" valign="'.($args['tdVert']?$args['tdVert']:($tTop?'top':'middle')).'" width="1"
				style="padding-left:12px;white-space:nowrap;text-align:right;'.($args['tdStyle']?$args['tdStyle']:'').($args['titleBold']?'font-weight:bold;':'').($args['titleItalic']?'font-style:italic;':'').($args['titleStyle']?$args['titleStyle']:'').'"><nobr>';
				//show an asterisk if this is validated
				if(!empty($args['validate'])){$html.='<span style="color:#990000;">*</span>&nbsp;';}
				//add title - with emphasis for publish or require or approve checkboxes
				$aTitle='<'.($args['titleInnerStyle']||$args['titleInnerClass']?'div':'span').' id="tspan_'.buildCommon($args,'inputName').'"'.
            ($args['titleInnerStyle']?' style="'.$args['titleInnerStyle'].'"':'').''.($args['titleInnerClass']?' class="'.$args['titleInnerClass'].'"':'').'>'.str_replace(' <br />','&nbsp;<br />',$args['title']).
            ($args['title'] && strpos($args['title'],':')===false?':':'').'</'.($args['titleInnerStyle']||$args['titleInnerClass']?'div':'span').'>'; //only include colon here if the sent title DOES NOT already have a colon in it
            $html.=($args['noRedTitle']!=1 && ($args['alertTitle']==1 || $args['redTitle']==1 || ($args['checkbox']==1 && !$args['class'] && (strpos($args['title'],'Publish')!==false||strpos($args['title'],'Approved')!==false||strpos($args['title'],'Req')!==false||strpos($args['title'],'Active')!==false))))?
				'<span style="'.($args['noBold']?'':'font-weight:bold;').'color:#990000;">'.$aTitle.'</span>':$aTitle;
				//add post max if requested
				#if(!empty($args['showPostMax'])){$html.=' ('.ini_get('post_max_size').'B max)';}
				//add note if requested
				if(!empty($args['note'])){$html.='<br /><span '.($args['noteClass']?'class="'.$args['noteClass'].'"':'style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;"').'>'.str_replace(' <br />','&nbsp;<br />',$args['note']).' </span>';}
				$html.='</nobr></td><td id="td_input_'.buildCommon($args,'inputName').'" align="left" valign="'.($args['tdVert']?$args['tdVert']:'top').'" width="100%" style="white-space:nowrap;'.($args['tdStyle']?$args['tdStyle']:'').'" '.
				($args['class']||$args['contentClass']?' class="'.($args['contentClass']?$args['contentClass']:$args['class']).'"':'').'>'.
            ($args['contentStyle']||$args['contentClass']?'<div'.($args['contentStyle']?' style="'.$args['contentStyle'].'"':'').($args['contentClass']?' class="'.$args['contentClass'].'"':'').'>':'').'<nobr>';
			}
			if(!empty($args['notePreInput'])){$html.='<span '.($args['notePreInputClass']?'class="'.$args['notePreInputClass'].'"':'style="font-weight:normal;font-size:10px;color:#990000;margin-right:3px;"').'>'.$args['notePreInput'].'</span>';}
			if(!empty($args['prefixHTML'])){$html.=$args['prefixHTML'];}
		break;
		case 'close':
			if(!empty($args['checkboxLabel'])){$html.='<label for="db__'.$args['DBcol'].'" style="'.($args['labelStyle']?$args['labelStyle']:'margin-left:5px;font-size:11px;').'">'.$args['checkboxLabel'].'</label>';}
			if(!empty($args['suffixHTML'])){$html.=$args['suffixHTML'];}
			if(!empty($args['notePostInput'])){
				$html.='<span id="notepost_'.buildCommon($args,'inputName').'" '.($args['notePostInputClass']?'class="'.$args['notePostInputClass'].'"':
            'style="font-weight:normal;font-size:10px;color:#'.($args['notePostColor']?$args['notePostColor']:'990000').';margin-left:5px;position:relative;'.($ckBoxInput?'top:-2px;':'').'"').'>'.$args['notePostInput'].'</span>';
			}
         if(!empty($args['contentStyle'])||!empty($args['contentClass'])){$html.='</div>';}
			$html.="\n".(empty($args['noTR']) && empty($args['trSkip'])?'</nobr></td></tr>':'');
			if(!empty($args['addTable'])){$html.='</table>';}
		break;
	}
	return $html;
}





?>