<?php

function tableHeadSetup($headerList,$rowSpan=1,$bkgdColor='',$txtColor=''){
	foreach($headerList as $curTitle => $curCol){
		//setup rowSpan of current table cell
		$td='<td align="center" rowspan="'.$rowSpan.'"';
		if($bkgdColor){$td.=' style="background-color:#'.$bkgdColor.';"';}
		$td.='>';
		if($curCol){
			//first setup the link HTML
			$link='<a title="sort" class="tableHeadBlack"';
			if($txtColor){$link.=' style="color:#'.$txtColor.';"';}
			$link.=' href="javascript:top.changeSort(\''.$curCol."','__NEWTOGGLE__','navBottom')\">".$curTitle.'</a>';
			//switch the sort toggle for the current sortBy column, otherwise default to DESC
			if($GLOBALS['sortBy']==$curCol){
				if($GLOBALS['sortDir']=='ASC'){
					$returnData.=$td.'<img src="/_images/shared/icon_sortUp.gif">'.str_replace('__NEWTOGGLE__','DESC',$link).'</td>';
				}elseif($GLOBALS['sortDir']=='DESC'){
					$returnData.=$td.'<img src="/_images/shared/icon_sortDown.gif">'.str_replace('__NEWTOGGLE__','ASC',$link).'</td>';
				}
			}else{
				$returnData.=$td.str_replace('__NEWTOGGLE__','ASC',$link).'</td>';
			}
		}else{
			//non-linking titles
			$returnData.=$td.'<span';
			if($txtColor){$returnData.=' style="color:'.$txtColor.';"';}
			$returnData.='>'.$curTitle.'</span></td>';
		}
	}
	return $returnData;
}

function galleryDataDisp($galleryData,$showNone=0,$useGray=0,$noCaption=0,$altNone='',$custW=0,$custH=0){
	global $curPanel; 
	if($galleryData&&$galleryData!='a:0:{}'){
		$gallery=unserialize($galleryData,['allowed_classes'=>false]);
		foreach($gallery as $item){if($item['image']){$dispImg=$item['image'];if(!$_SESSION['sitePanels'][$curPanel]['lastImgThumb']){break;}}}
		$args=array();
      if(!$noCaption){$args['caption']='1 of '.count($gallery);}
      if($custW){$args['maxW']=$custW;}
      if($custH){$args['maxH']=$custH;}
		return filePreviewDisplay($dispImg,$useGray,$args);
	}else{
		return cellDisplay(array('data'=>'','showNone'=>$showNone,'useGray'=>$useGray,'altNone'=>$altNone,'align'=>'center','class'=>''));
	}
}

function assocCatsSetup($collapsable=1,$colName=""){
	global $curPanel, $row; 
	$itmTxt=""; if(!$colName){$colName='assocCats';}
	if($row[$colName]){
		$itemIDs=array(); $itemRecords=array(); $assocCats=unserialize($row[$colName],['allowed_classes'=>false]); 
		foreach($assocCats as $k => $v){$itemIDs[]=$v['id'];}
		$iRes=processDB('query',"SELECT * FROM `_categories` WHERE `id` IN ('".implode("','",$itemIDs)."')");
		while($iRow=processDB('assoc',$iRes)){$itemRecords['_'.$iRow['id']]=$iRow;}
		foreach($assocCats as $item){
			if($itemRecords['_'.$item['id']]){
				$itemRecord=$itemRecords['_'.$item['id']];
				$itmTxt.='<div style="white-space:nowrap;padding-bottom:2px;">&bull; <span>'.$itemRecord['title'].'</span></div>';
			}
		}
	}
	return cellDisplay(array('data'=>$itmTxt,'showNone'=>1,'useGray'=>1,'nobr'=>0,'align'=>($itmTxt&&!$collapsable?'left':'center'),'collapsableMenu'=>$collapsable));
}

function assocSubCatGroupsSetup($collapsable=1,$colName=""){
	global $curPanel, $row; 
	$itmTxt=""; if(!$colName){$colName='assocSubCatGroups';}
	if($row[$colName]){
		$subcatKeys=array(); $subcatRecords=array(); $assocSubCats=unserialize($row[$colName],['allowed_classes'=>false]); 
		foreach($assocSubCats as $k => $v){
			if(!in_array($v['id'],$subcatKeys)){$subcatKeys[]=$v['id'];}
		}
		$iRes=processDB('query',"SELECT * FROM `_categories` WHERE `id` IN ('".implode("','",$subcatKeys)."')");
		while($iRow=processDB('assoc',$iRes)){$subcatRecords['_'.$iRow['id']]=$iRow;}
		foreach($assocSubCats as $subcatKey => $subcatVals){
			if($subcatRecords['_'.$subcatVals['id']]){ //continue only if the current record is still available in the estore items
				$itmTxt.='<div style="white-space:nowrap;padding-bottom:2px;">&bull; <span>'.$subcatRecords['_'.$subcatVals['id']]['title'].': '.$subcatVals['txt'].'</span></div>';
			}
		}
	}
	return cellDisplay(array('data'=>$itmTxt,'showNone'=>1,'useGray'=>1,'nobr'=>0,'align'=>($itmTxt&&!$collapsable?'left':'center'),'collapsableMenu'=>$collapsable));
}

function estoreAssocItemsSetup($collapsable=1,$colName="",$hideDownloads=0,$noOptDisplay=0){
	global $curPanel, $row; 
	$itmTxt=""; if(!$colName){$colName='estoreItems';}
	if($row[$colName]){
		$itemIDs=array(); $itemRecords=array(); $itemsList=array(); $estoreItems=unserialize($row[$colName],['allowed_classes'=>false]); 
		foreach($estoreItems as $k => $v){$itemIDs[]=$v['id'];}
		$iRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `id` IN ('".implode("','",$itemIDs)."')");
		while($iRow=processDB('assoc',$iRes)){$itemRecords['_'.$iRow['id']]=$iRow;}
		foreach($estoreItems as $item){
			$itemRecord=$itemRecords['_'.$item['id']];
         $itmKey='_'.$item['id'].($item['opt']&&!$noOptDisplay?$item['opt']:'');
         $itemsList[$itmKey]=$itemRecord['title'].($item['opt']&&!$noOptDisplay?' : '.$item['opt']:'').'</span>';
			if($itemRecord['itemType']=='download'){
				if(!$hideDownloads){$itemsList[$itmKey].='<br />&nbsp;&nbsp;('.$item['downloads'].' downloads)';}
				if($itemRecord['libfile_file']){
					//setup download link - add watermark processing if needed - 1/7/21- MGS
					if(accessData('accountEstoreItemAssoc')&&accessData('accountEstoreItemWatermark')){
						$dLnk="top.location.href='/?".urlencode(base64_encode('ftk|'.$itemRecord['id'].'|'.$row['id'].'|||1'))."'"; //see file_download.php
					}else{
						$dLnk="top.location.href='/_libs/file_download.php?fcdwn=1&src=".str_replace("'","\'",$itemRecord['libfile_file'])."'";
					}
					$itemsList[$itmKey].='&nbsp;<img src="/_images/shared/icon_dwnldLg_norm.png" id="dwnBtn'.$item['date'].'" class="handCursor" align="absbottom"
					onclick="'.$dLnk.';" onmouseover="opener.imageSwap(\'enter\',\'dwnBtn'.$item['date'].'\',\'popWin\');" onmouseout="opener.imageSwap(\'leave\',\'dwnBtn'.$item['date'].'\',\'popWin\');" />';
				}
			}
		}
      $openDiv='<div style="white-space:nowrap;padding-bottom:6px;">&bull; <span'.(!$hideDownloads?' class="bodySmallBold"':'').'>';
      $itmTxt=count($itemsList)==0?"":$openDiv.implode('</div>'.$openDiv,$itemsList).'</div>';
	}
	return cellDisplay(array('data'=>$itmTxt,'showNone'=>1,'useGray'=>1,'nobr'=>0,'align'=>($itmTxt&&!$collapsable?'left':'center'),'collapsableMenu'=>$collapsable));
}

function clickTrackDisplay(){
	global $curPanel, $row;
	#$clickCt=processDB('queryRowCt',("SELECT `id` FROM `_clicktrack` WHERE `table`='".$curPanel."' AND `rowID`='".$row['id']."' ORDER BY `date` DESC"));
	#$clickRow=processDB('queryAssoc',("SELECT `total` FROM `_clicktrack2` WHERE `table`='".$curPanel."' AND `rowID`='".$row['id']."' LIMIT 1"));
	#return cellDisplay(array('data'=>$clickRow['total'],'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBoldBlue'));
	$hitCt=processDB('queryAssoc',("SELECT `total` FROM `_clicktrack2` WHERE `tbl`='".$curPanel."' AND `rowID`='".$row['id']."' LIMIT 1"));
	return cellDisplay(array('data'=>$hitCt['total'],'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBoldBlue'));
	
}


function categoryDisplay($args=array()){
	global $curPanel, $multiCats, $showSubcat, $catData; 
	#$addl=$args['addl']?'<span class="bodySmallBlue" style="display:block;margin-top:3px;padding-top:3px;border-top:1px solid rgb(210,210,210);">'.$args['addl'].'</span>':'';
	if($multiCats||$args['multipleSelect']==1){
		return assocListDisplay($args["data"],1,array('checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','class'=>$args['class'],'style'=>$args['style'],'collapsableMenu'=>$args['collapsableMenu'],'addl'=>$args['addl']));
	}
	//process non-multi-cat display
	$row=array(); $catTitle="";
	if($args['data'] && $args['data']!='none'){
		$row=$catData?$catData['_'.$args['data']]:processDB('queryAssoc',("SELECT * FROM `_categories` WHERE `id`='".$args['data']."' LIMIT 1"));
		$catTitle=$row['title'];
		if(!$multiCats && $showSubcat && $catData && $catData['_'.$args['data']]['catParentID']){
			$catTitle='<div class="bodySmallBlue" style="padding-bottom:3px;">'.$catData['_'.$catData['_'.$args['data']]['catParentID']]['title'].'</div>-&nbsp;'.$catTitle.'&nbsp;-';
		}
	}
	#return cellDisplay(array('data'=>$row['title'].((!$args['hideApproved'] && !$row['approved'])?(($row['title']?'<br />':'').'<span class="bodySmallWarning">(no category)</span>'):''),'showNone'=>1));
	return cellDisplay(array('data'=>(!$catTitle?'<span class="'.($args['useGray']?'bodySmallLiteGray':'bodySmallWarning').'">'.($args['altNone']?($args['altNone']!=1?$args['altNone']:''):($args['useGray']?'none':'no category')).'</span>
	':($catTitle.(!$row['approved'] && !$_SESSION['sitePanels'][$curPanel]['catUnpublishedTableHide']?'<br /><span class="bodySmallWarning">(unpublished)</span>':'').
	($row['toggle'] && $_SESSION['sitePanels'][$curPanel]['catToggle'] && !$_SESSION['sitePanels'][$curPanel]['catToggleTableHide']?
	'<br /><span class="bodySmallBlue">('.str_replace('<br />',' ',$_SESSION['sitePanels'][$curPanel]['catToggle']).')</span>':'')).$args['addl']),
	'showNone'=>1,'class'=>$args['class'],'style'=>$args['style'],'max-width'=>$args['max-width'],'collapsableMenu'=>!$catTitle?0:$args['collapsableMenu']));
}


function commentsDisplay($inRecordPop=0){
	global $curPanel, $row;
	$cCt=0;$uCt=0;$commentsHTML="";
	$cRes=processDB('query',"SELECT * FROM `_comments` WHERE `link`='".$curPanel.'|'.$row['id']."' ORDER BY `date` DESC");
	while($cRow=processDB('assoc',$cRes)){$cCt++;if(!$cRow['approved']){$uCt++;}}
	$commentsHTML='<span class="bodySmall'.($cCt>0?'DarkGreen':'LiteGray').'" style=\"white-space:nowrap;\">'.$cCt." Comment".($cCt!=1?"s":"")."</span>".($uCt>0?"
	<div style=\"margin-top:4px;white-space:nowrap;\" class=\"bodySmallWarning\"><strong>".$uCt." Unapproved</strong></div>":"");
	//setup the comment review popup button
	if($cCt>0){
		$emPop="javascript:top.goURL('/_panels/admin/_comments_moderate.php?tbl=".$curPanel."&rID=".$row['id']."','subPop',884,650,1,1);";
		$commentsHTML.='<div style="height:12px;"></div><div class="cssBtn" style="padding:2px 4px 2px 4px;display:inline;"><!--<img src="/_images/shared/icon_edit_norm.gif" border="0" alt="" />&nbsp;--><a 
		class="cssBtnHot" href="'.$emPop.'">Review Comments</a></div><div style="height:4px;"></div>';
	}
	return cellDisplay(array('data'=>$commentsHTML,'align'=>$inRecordPop?'left':'center'));
}


function recordLinkDisplay($showDirectLink=0,$showPreviewLink=0,$title="",$hash=0,$catURL="",$retPageURL=0){
	global $curPanel, $row; $returnData="";
	//prep direct link and preview link - use the row action value if available, otherwise create an action string using available table data
	### NOTE that similar link setup code is also used in the shared_lib in the generateSitemapXML() function - keep these in sync ### 
	$curAssetOps=$_SESSION['sitePanels'][$curPanel]['assetOps'];
	$pgAction=$row['action']?$row['action']:($curAssetOps['actPfx']||$curAssetOps['sgl']?($curAssetOps['actPfx']?$curAssetOps['actPfx']:$curAssetOps['sgl']).'|'.$row['id'].'|'.$curPanel:'');
	$pgTitle=$row['lookupURL']?$row['lookupURL']:($title && $title!='returnLinkOnly'?$title:'');
	if(!$pgTitle && $_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol']){
		$titleCols=explode(",",$_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol']);
		foreach($titleCols as $tCol){$pgTitle.=($pgTitle?" ":"").$row[$tCol];}
	}
	$pgURL=prepActionLink($row['id'],$pgAction,"hrefAbs",$pgTitle,0,$catURL,0,$retPageURL); #error_log('pgURL: '.$pgURL);
	if(substr($pgURL,0,1)=='/'){$pgURL=accessData('curHttp').$_SERVER['HTTP_HOST'].$pgURL;} //convert on-site relative URLs to absolute
	#prepActionLink($rID=0,$action="",$ret="",$title="",$ignoreAltRef=0,$catURL="")
	if($hash){$hashURL=prepActionLink($row['id'],$row['action'],"hrefAbs",$hash);}
	if($pgURL!='#'){
		if($showPreviewLink){
			$prevURL=prepActionLink($row['id'],$pgAction,"hrefAbsPrev",($hash?$hash:($row['lookupURL']?$row['lookupURL']:'')));
			if($title=='returnLinkOnly'){return $prevURL;}
			#$returnData.='<td align="center"><a href="'.($hash?$hashURL:($pgURL.(strpos($pgURL,'?')===false?'?pv':''))).'" target="'.((isset($row['action'])&&strpos($row['action'],'file')===0)||(isset($row['isMedia'])&&$row['isMedia']==0)?'_self':'_blank').'"><img 
			$returnData.='<td align="center"><a href="'.$prevURL.'" target="'./*((isset($row['action'])&&strpos($row['action'],'file')===0)||(isset($row['isMedia'])&&$row['isMedia']==0)?'_self':*/'_blank'/*)*/.'"><img 
			src="/_images/shared/icon_preview_norm.png" id="previewBtn_'.$row['id'].'" class="handCursor" 
			onmouseover="imageSwap(\'enter\',\'previewBtn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'previewBtn_'.$row['id'].'\');" /></a></td>';
		}
		if($showDirectLink){
			if($title=='returnLinkOnly'){return $pgURL;}
			//if the returned link is relative, make it absolute here
			if(strpos($pgURL,'http')===false && strpos($pgURL,'javascript:')!==0){#error_log($pgURL);
				$ckPath=$_SESSION['sitePanels'][$curPanel]['assetOps']['hideLinkPage']?"/":($_SESSION['sitePanels'][$curPanel]['assetOps']['linkPage']?$_SESSION['sitePanels'][$curPanel]['assetOps']['linkPage']:$curPanel);
				if($ckPath=='/'){$pgURL=siteHostURL().$pgURL;}
				else{$pgURL=str_replace('/'.$ckPath,siteHostURL().'/'.$ckPath,$pgURL);}
			}

         if(!empty($row['overlay'])){
            $olType=empty(accessData('structure','showOverlay'))||intval(accessData('structure','showOverlay'))>0?'fl':accessData('structure','showOverlay'); //this may be a 1 for default fl overlay type, or a two character overlay type, ie 'pg'
            $pgURL='<a href="'.$pgURL.'" target="_blank">'.$pgURL."</a>
            <div style=\"background:#eee;border-radius:3px;padding:5px 8px;margin-top:5px;\"><strong>Overlay link for &lt;a&gt; tags:</strong><div style=\"padding-top:2px;\">javascript:showPopDiv('".$olType."','".$row['id']."','".$curPanel."');</div></div>";
         }

			$returnData.=cellDisplay(array('data'=>$pgURL,'collapsableMenu'=>1,'isLink'=>empty($row['overlay'])?1:0,'openSelf'=>/*(((isset($row['action'])&&strpos($row['action'],'file')===0)||(isset($row['isMedia'])&&$row['isMedia']==0))?1:*/0/*)*/));
		}
	}else{
		if($showDirectLink){$returnData.=cellDisplay(array('data'=>'','showNone'=>1, 'useGray'=>1));}
		if($showPreviewLink){$returnData.=cellDisplay(array('data'=>'','showNone'=>1, 'useGray'=>1));}
	}
	return $returnData;
}


function formatsDisplay($sourcePath,$showScreen=0,$fileFolder="",$showSize=0,$useIcon='',$noTD=0,$primaryOnly=0){
	//create a list of the available formats for the current file - 7-2-23 MGS - if primaryOnly argument is sent, ONLY return the file that is currently listed in the database column, DO NOT search for other matches
	$foundExt=$primaryOnly?array(removeExt($sourcePath,0,1,1,1)):findFiles($sourcePath,1);
	if(count($foundExt)==0){
		$returnData.=($noTD?'':'<td align="center">').'<div class="bodySmallWarning">None</div>'.($noTD?'':'</td>');
	}else{
		$returnData.=($noTD?'':'<td align="center">').'<div class="bodySmallHotDead"><span style="white-space:nowrap;">';
		$formatInc=1;
		foreach($foundExt as $curExt){
			$lineReturn=1;
			//if we are not using icons, have 3 links on the same line, otherwise we only allow one item per line
			if(!$useIcon){$returnData.='|';if($formatInc<=3){$lineReturn=0;}}
         $outputExt=$curExt=='enc'?removeExt(substr($sourcePath,0,-4),0,1):$curExt; //if this is an encrypted file, show the actual output file extension
         $showIcon=$useIcon && file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons/_xc_icon_'.$outputExt.'.png')?1:0;
			//create line return if needed
			if($lineReturn==1 && $formatInc>1){$returnData.='</span></div><div class="bodySmallHotDead" style="padding-top:6px;"><span style="white-space:nowrap;">';$formatInc=0;}else{$returnData.='&nbsp;';}
			//now insert the download link - force file download
			$returnData.='<a href="/_libs/file_download.php?fcdwn=1&src='.removeExt($sourcePath,1,0).'.'.$curExt.'" class="bodySmallHot"'.($showIcon?' style="text-decoration:none;"':'').'>';
			//show either a filetype icon, or the extension text
			if($showIcon){
				$returnData.='<img src="/_images/shared/_file_icons/_xc_icon_'.$outputExt.'.png" border="0" align="middle"'.($useIcon!='lg'?' style="margin-right:6px;width:20px;height:20px;"':'').' />';
				$returnData.='<span style="position:relative;top:3px;text-decoration:underline;">'.strtoupper($outputExt).'</span>';
			}else{
				$returnData.=strtoupper($outputExt);
			}
			//show the filesize if requested
			if($showSize){$returnData.='&nbsp;('.returnSize($sourcePath).')';}
			$returnData.='</a>&nbsp;';
			$formatInc++;
		}
		if(!$useIcon){$returnData.='|';}
		$returnData.='</span></div>';
		//if $showScreen==1, then include the screen rez image as well
		if($showScreen){
			if(!$fileFolder){$fileFolder=$GLOBALS['curPanel'];}
			//offer both PNG and JPG low rez options - NOTE, the source file must be a JPG or PNG image 
			$srcPathNoExt=$_SERVER['DOCUMENT_ROOT'].removeExt($sourcePath,1,0);
			if(file_exists($srcPathNoExt.'.jpg') || file_exists($srcPathNoExt.'.png') || file_exists($srcPathNoExt.'.JPG') || file_exists($srcPathNoExt.'.PNG')){
				//$returnData.='<div class="bodySmallHotDead" style="margin-top:10px;padding-top:10px;border-top:1px solid rgb(150,150,150);"><span style="white-space:nowrap;">Low Res</span></div>';
				$returnData.='<div class="bodySmallHotDead" style="padding-top:15px;"><span style="white-space:nowrap;">Low Res</span></div>';
				$returnData.='<div class="bodySmallHotDead" style="padding-top:5px;"><span style="white-space:nowrap;">|&nbsp;';
				$returnData.='<a href="/_libs/image_output.php?src='.$sourcePath.'&output=screenDownload&format=jpg" class="bodySmallHot">JPG</a>&nbsp;|&nbsp;';
				$returnData.='<a href="/_libs/image_output.php?src='.$sourcePath.'&output=screenDownload&format=png" class="bodySmallHot">PNG</a>';
				$returnData.='&nbsp;|</span></div>';
			}
			
		}
		$returnData.=$noTD?'':'</td>';
	}
	return $returnData;
}


function booleanToggleDisplay($args=array()){
	global $row;
	//for a no edit user, redirect to simply showing the toggle status
	if($_SESSION['userProfile']['noEdit'] && !$args['noEditOverride']){return booleanDisplay($row[$args['DBcol']],$args['reverse']?1:0); exit;}
	//otherwise continue
	$togID='boolToggle_'.$row['id'].'_'.$args['DBcol']; $data=$row[$args['DBcol']];
	$returnData.='<td align="center" id="td_'.$togID.'" ';
	if($args['class']||$args['bkgd']){$returnData.=' class="'.($args['class']?$args['class'].($args['bkgd']?' ':''):'').($args['bkgd']?((($data&&!$args['reverse'])||(!$data&&$args['reverse']))?'shBkgdGreen':'shBkgdRed'):'').'"';}
	//togFieldUpdate added for MAS events cancellation 3/25/20 - so boolean update can be accompanied by a text field update as well - togFieldUpdate FORMAT: text field DB name | prompt input box title"
	$returnData.='><a href="javascript:'.
	($args['noToggle']?'void(0);':'top.updatePanelBoolean('.$row['id'].",'".$args['DBcol']."',".($data?0:1).",'".(!$data && $args['togFieldUpdate']?str_replace('"','',str_replace("'",'',$args['togFieldUpdate'])):"")."');").
	'" alt="'.ucwords(str_replace('_',' ',$args['alt']?$args['alt']:($args['DBcol']=='approved'?'publish':$args['DBcol']))).'<br /><span style=\'font-size:10px;color:#7c7c7c;\'>click to toggle</span>" style="text-decoration:none;white-space:nowrap;" '.
	($args['noToggle']?'':'class="qTipDisp" onmouseover="imageSwap(\'enter\',\''.$togID.'\')" onmouseout="imageSwap(\'leave\',\''.$togID.'\')"').
	' id="a_'.$togID.'"><span class="bodySmall'.($data?(!$args['reverse']?'Green':'Warning').'">'.($args['reverseText']?'no':'yes'):(!$args['reverse']?'Warning':'Green').'">'.($args['reverseText']?'yes':'no')).'</span>'.
	($args['noToggle']?'':'&nbsp;<img id=\''.$togID.'\' src="/_images/shared/icon_reload'.((($data&&!$args['reverse'])||(!$data&&$args['reverse']))?'Green':'Red').'_norm.png" border="0" alt="" />').'</a></td>';
	return $returnData;
}


function booleanDisplay($data,$yesRed=0,$reverse=0){
	global $row;
	if(is_array($data)){
		$yesRed=$data['yesRed'];
		$reverse=$data['reverse'];
		$data=$row[$data['DBcol']];
	}
	if(($data/*==1 dont specify value so any value can trigger a positive here*/&&!$reverse)||(!$data&&$reverse==1)){
		$returnData='<span class="'.($yesRed?"bodySmallWarning":"bodySmallGreen").'">'.($args['reverseText']?'no':'yes').'</span>';
	}else{
		$returnData='<span class="'.($yesRed?"bodySmallGreen":"bodySmallWarning").'">'.($args['reverseText']?'yes':'no').'</span>';
	}
	return '<td align="center">'.$returnData.'</td>';
}


function hasContentDisplay($data="",$yesRed=0,$useGray=0){
	if($yesRed){$color1="bodySmallWarning";$color2="bodySmallGreen";}else{$color1="bodySmallGreen";$color2="bodySmallWarning";}
	$returnData.='<td align="center">';
	if($data){
		$returnData.='<span class="'.$color1.'">yes</span>';
	}else{
		$returnData.='<span class="'.($useGray?'bodySmallLiteGray':$color2).'">no</span>';
	}
	$returnData.='</td>';
	return $returnData;
}


function filePreviewDisplay($data,$useGray=0,$args=array()){
	$returnData.=$args['noTD']?'':'<td align="center">';
	if(!$data){
		$returnData.='<span class="bodySmall'.($useGray?'LiteGray':'Red').'">'.($args['altNone']?($args['altNone']!=1?$args['altNone']:''):'none').'</span>';
	}else{
		$imgData=imageOutput(array('src'=>$data,'output'=>'array','format'=>($args['format']?$args['format']:'jpg'),'noEnlarge'=>($args['noEnlarge']?$args['noEnlarge']:''),
		'maxW'=>($args['maxW']?$args['maxW']:$_SESSION['mediaDef']['thumb']['maxW']),'maxH'=>($args['maxH']?$args['maxH']:$_SESSION['mediaDef']['thumb']['maxH']),'outputFolder'=>($args['outputFolder']?$args['outputFolder']:'filePreview'),
		'forceSize'=>($args['forceSize']?$args['forceSize']:''),'cropToH'=>($args['cropToH']?$args['cropToH']:''),'cropToW'=>($args['cropToW']?$args['cropToW']:'')));
		$returnData.='<div style="position:relative;display:block;width:'.$imgData[1].'px;height:'.$imgData[2].'px;"><a href="'.($args['download']?'/_libs/file_download.php?fcdwn=1&src='.$data:imageOutput(array('src'=>$data,'output'=>'screenPop','closeBtn'=>1,'format'=>($args['format']?$args['format']:'jpg')))).
		'" class="bodySmallHot"><img src="'.($GLOBALS['lazyImgs']?'/_images/shared/spacer.gif" data-src="'.$imgData[3].'" class="lazy':$imgData[3]).'" width="'.$imgData[1].'" height="'.$imgData[2].'" style="display:block;" /></a>'.
		($args['caption']?'<div style="position:absolute;bottom:0px;background:url(/_images/shared/_bkgds/black-70.png) repeat;width:'.($imgData[1]-6).'px;color:#fff;padding:2px 3px 3px 3px;z-index:30;font-weight:bold;">'.$args['caption'].'<div>':'').
		'</div>';
	}
	return $returnData.($args['noTD']?'':'</td>');
}


function assocListDisplay($data,$useGray,$args){
	$returnData=$args['noTD']?'':($args['collapsableMenu']?'<td align="center">':'<td align="left" style="padding:5px 10px 5px 10px;'.$args['style'].'">');
	$assocString=$args['csv']?csvListSetup($data,$useGray,$args):assocListSetup($data,$useGray,$args);
	if(!$assocString){
		$returnData.='<div align="center" class="bodySmall'.($useGray?'LiteGray':'Red').'">'.($args['altNone']?($args['altNone']!=1?$args['altNone']:''):'none').'</div>'.$args['addl'];
	}else{
		$returnData.=$args['collapsableMenu']?createCollapsingDiv($assocString.$args['addl'],0,0,0,$args):$assocString.$args['addl'];
	}
	return $returnData.($args['noTD']?'':'</td>');
}


function csvListSetup($data,$useGray,$args){
	global $curPanel; $assocString=""; 
	if($args['extraItems'] && is_array($args['extraItems'])){
		foreach($args['extraItems'] as $item){$assocString.=($assocString?"<br />":"").($args['noStyle']?'':'<span style="'.(!empty($args['linewrap'])?'':'white-space:nowrap;').'">&bull;&nbsp;').$item.($args['noStyle']?'':'</span>');}
	}
	//if an alternate database was specified, link to it here
	if($args['checkDB']){processDB('selectDB',$args['checkDB']);}
	$assocData=explode($args['csv']==1?',':$args['csv'],$data);
	foreach($assocData as $item){
		if($item=trim($item)){
			if($args['checkTable'] && $args['checkCol'] && $args['dispCol']){
				//if the item is only an ID reference to another table/column value - fetch that value here
				$fRes=processDB('query',"SELECT `".$args['dispCol']."` FROM `".$args['checkTable']."` WHERE `".$args['checkCol']."`='".$item."' LIMIT 1");
				$fRow=processDB('assoc',$fRes);
				$item=$fRow[$args['dispCol']];
			}
			if($item){$assocString.=($assocString?"<br />":"").($args['noStyle']?'':'<span style="'.(!empty($args['linewrap'])?'':'white-space:nowrap;').'">&bull;&nbsp;').$item.($args['noStyle']?'':'</span>');}
		}
	}
	//if we've been connected to an alternate database, reconnect to the default DB here
	if($args['checkDB']){
		#processDB('selectDB',accessData($DBname));
		$dbNm=$_SESSION['sitePanels'][$curPanel]['altDB']?($_SESSION['sitePanels'][$curPanel]['altDB']['DBname']?$_SESSION['sitePanels'][$curPanel]['altDB']['DBname']:$_SESSION['sitePanels'][$curPanel]['altDB'][3]):accessData('DBname');
		processDB('selectDB',$dbNm);
	}
	return $assocString;
}


function assocListSetup($data,$useGray,$args){
	global $curPanel;
	//if assoc values are based on a standard select list set, retrieve the list values here, and automatically indicate that there are no groups
	if($args['selectList']){$listVals=selectLists("",$args['selectList'],"","retarray",0,"","",0);$args['noGroup']=1;}
	$assocString="";
	if($args['extraItems'] && is_array($args['extraItems'])){
		foreach($args['extraItems'] as $item){
			$assocString.=($assocString?"<br />":"").
			($args['noStyle']?'':('<span style="'.(!empty($args['linewrap'])?'':'white-space:nowrap;').'line-height:1.5em;"'.($args['class']?' class="'.$args['class'].'"':'').'>&bull;&nbsp;').$item.($args['noStyle']?'':'</span>'));
		}
	}
	$groupArray=array();
	$assocData=explode('~',$data);
	foreach($assocData as $curAssoc){
		$curItem=explode('|',$curAssoc);
		$group=($curItem[0]&&!$args['hideGroup']&&!$args['noGroup']?$curItem[0]:"noGroup");
		if(!array_key_exists($group,$groupArray)){$groupArray[$group]=array();}
		$groupArray[$group][]=$curItem[$args['noGroup']?0:1];
	}
	foreach($groupArray as $group=>$items){
		if($group!='noGroup'){
			//if a group exists and is an ID reference to another table/column value - fetch that value here
			if($args['checkGpTable'] && $args['checkGpCol'] && $args['dispGpCol']){
				//if an alternate database was specified, link to it here
				if($args['checkGpDB']){processDB('selectDB',$args['checkGpDB']);}
				//if the item is only an ID reference to another table/column value - fetch that value here
				$fRes=processDB('query',"SELECT `".$args['dispGpCol']."` FROM `".$args['checkGpTable']."` WHERE `".$args['checkGpCol']."`='".$group."' LIMIT 1");
				$fRow=processDB('assoc',$fRes);
				$group=$fRow[$args['dispGpCol']];
				//if we've been connected to an alternate database, reconnect to the default DB here
				if($args['checkGpDB']){
					#processDB('selectDB',accessData($DBname));
					$dbNm=$_SESSION['sitePanels'][$curPanel]['altDB']?($_SESSION['sitePanels'][$curPanel]['altDB']['DBname']?$_SESSION['sitePanels'][$curPanel]['altDB']['DBname']:$_SESSION['sitePanels'][$curPanel]['altDB'][3]):accessData('DBname');
					processDB('selectDB',$dbNm);
				}
			}
			$assocString.=($assocString?"<br />":"").'<span class="bodySmallBold'.($args['class']?' '.$args['class']:'').'">'.$group.'</span>';
		}
		//if an alternate database was specified, link to it here
		if($args['checkDB']){processDB('selectDB',$args['checkDB']);}
		foreach($items as $item){if($item){
			if($args['selectList']){
				$item=$listVals[$item];
			}elseif($args['checkTable'] && $args['checkCol'] && $args['dispCol']){
				//if the item is only an ID reference to another table/column value - fetch that value here
				$fRes=processDB('query',"SELECT `".$args['dispCol']."` FROM `".$args['checkTable']."` WHERE `".$args['checkCol']."`='".$item."' LIMIT 1");
				$fRow=processDB('assoc',$fRes);
				$item=$fRow[$args['dispCol']];
				//if we've been connected to an alternate database, reconnect to the default DB here
				if($args['checkDB']){
					#processDB('selectDB',accessData($DBname));
					$dbNm=$_SESSION['sitePanels'][$curPanel]['altDB']?($_SESSION['sitePanels'][$curPanel]['altDB']['DBname']?$_SESSION['sitePanels'][$curPanel]['altDB']['DBname']:$_SESSION['sitePanels'][$curPanel]['altDB'][3]):accessData('DBname');
					processDB('selectDB',$dbNm);
				}
			}
			$assocString.=($assocString?"<br />":"").($args['noStyle']?'':'<span style="'.(!empty($args['linewrap'])?'':'white-space:nowrap;').'line-height:1.5em;"'.($args['class']?' class="'.$args['class'].'"':'').'>&bull;&nbsp;').
			($args['strRemove']?str_replace($args['strRemove'],'',$item):$item).($args['noStyle']?'':'</span>');
		}}
		//if we've been connected to an alternate database, reconnect to the default DB here
		if($args['checkGpDB']){
			#processDB('selectDB',accessData($DBname));
			$dbNm=$_SESSION['sitePanels'][$curPanel]['altDB']?($_SESSION['sitePanels'][$curPanel]['altDB']['DBname']?$_SESSION['sitePanels'][$curPanel]['altDB']['DBname']:$_SESSION['sitePanels'][$curPanel]['altDB'][3]):accessData('DBname');
			processDB('selectDB',$dbNm);
		}
	}
	return $assocString;
}

function createCollapsingDiv($data,$id=0,$useDescCt=0,$topOffset=0,$args=array()){#error_log('max width: '.$args['max-width']);
	global $showRows, $rowInc, $row, $collapseCount; $collapseCount++; $id=$id?$id:createID(10); 
	global $descCount; if($useDescCt && !$descCount){$descCount=7000;} if(!$row['id']){$row['id']=createID(5);}
	$zIndex=$useDescCt?($descCount-=1):(($showRows*2)+400-(($rowInc*2)+($collapseCount*2)-1));
	$zIndex2=$useDescCt?($descCount-=1):(($showRows*2)+400-(($rowInc*2)+($collapseCount*2)));
	#error_log('zIndex='.$zIndex.', zIndex2='.$zIndex2);
	return '<div style="padding:0px 8px 0px 4px;position:relative;z-index:'.$zIndex.';'.($topOffset?'top:'.$topOffset.'px;':'').'"><a class="bodySmallHot" 
	href="javascript:void(0);" onclick="'."toggleContDiv('".$row["id"].'_'.$id."','".($args['altHide']?$args['altHide']:"Hide")."|1','','".($args['altShow']?$args['altShow']:"Show")."','','',250);".'" style="text-decoration:none;"><span style="white-space:nowrap;"><img 
	name="divTogSign_'.$row["id"].'_'.$id.'" id="divTogSign_'.$row["id"].'_'.$id.'" src="/_images/shared/arrowB_closed.gif" 
	alt="toggleCollapse" border="0" style="margin-right:3px;width:7px;height:auto;" align="baseline" /><span '.($args['noUnderline']?'':'style="'.($args['altStyle']?$args['altStyle']:'text-decoration:underline;').'" ').'id="divTogTitle_'.$row["id"].'_'.$id.'">'.($args['altShow']?$args['altShow']:"Show").'</span></span></a></div>
	<div name="contDiv_'.$row["id"].'_'.$id.'" id="contDiv_'.$row["id"].'_'.$id.'" 
	style="display:none;margin:-16px 0px 0px -16px;min-width:90px;background-color:#fff;border:1px solid rgb(150,150,150);text-align:left;position:absolute;z-index:'.$zIndex2.';'.($args['max-width']?'max-width:'.$args['max-width'].'px;':'').'" class="dropShadSM">
		<div style="padding-top:17px;" class="barGray">
			<div style="border-top:1px solid rgb(150,150,150);background-color:#fff;text-align:left;padding:6px 6px 7px 6px;">'.$data.'<!--endCollapseData--></div>
		</div>
	</div>';
}

function actionDisplay($args){//error_log('actionDisplay, data: '.$args['data']);
	global $row;
	//first prep the data, then finish with cellDisplay
	if($args['data']){
		$actions=explode('|',$args['data']); $args['data']="";
		//convert straight HTML display to mixed if we are auto adding records from another database table to this page
		if($actions[0]=='html' && ($row['threadTable'] || $row['curPgTbl'] || $row['subPgTbl'] || $row['subPgCatsTbl'])){$actions[0]='mixed';}
		//setup according to action type
		switch($actions[0]){
			#case 'overlay': $args['data']='Overlay Content'.(!$row['actionContent']?'<br /><span class="bodySmallWarning">(no content)</span>':''); $args['class']='bodySmallDarkOrange'; break;
			case 'html': 
				$args['data']=($row['overlay']?'<span class="bodySmallDarkOrange">--Show in Overlay--</span><br />':'').'Content Page'.(!$row['actionContent']&&!$args['skipNoContentAlert']?'<br /><span class="bodySmallWarning">(no content)</span>':''); 
				$args['class']='bodySmallDarkGreen'; 
			break;
			#case 'weblink': $args['data']='Weblink:<br />'.$actions[1]; $args['class']='bodySmallDarkRed'; break;
			case 'weblink': $args['data']=$args['showLink']?'Weblink:<br />'.$actions[1]:'Custom Weblink'; $args['class']='bodySmallDarkRed'; break;
			case 'file':
				$args['data']='Download ';
			case 'media':
				if(!$args['data']){$args['data']='Play ';}
			case 'gallery':
				if(!$args['data']){$args['data']='Show ';}
				//use the default media and file tables unless an alternate table name was supplied ($actions[2])
				$tRes=processDB('query',"SELECT `title` FROM `".($actions[2]?$actions[2]:"_".$actions[0]."_uploads")."` WHERE `id`='".$actions[1]."'");
				$tRow=processDB('assoc',$tRes);
				$args['data'].=ucfirst($actions[0]).":<br />".$tRow['title'];
				$args['class']='bodySmallDarkRed';
			break;
			case 'mixed':
				$args['data']=($row['overlay']?'<span class="bodySmallDarkOrange">--Show in Overlay--</span><br />':'').'Mixed Content';
				$args['class']='bodySmallDarkRed';
			break;
			case 'contentfile':
				$args['data']='Use File:<br />'.$actions[1];
				$args['class']='bodySmallDarkRed';
			break;
			case 'custom':
			case 'preset':
				#$args['data']="<span style='font-style:italic'>".($actions[0]=='custom'?'Custom':'Preset')." Content</span>";
				$args['data']=ucfirst($actions[0]).' Content';
				if($actions[0]=='custom'){$args['data']='<span class="bodySmallBlue">'.$args['data'].'</span>';}
				$args['class']='crosshatchBkgd bodySmallDarkRed';
			break;
			case 'testimonial': $args['data']='Testimonial Link'; $args['class']='bodySmallDarkRed'; break;
			default:
            if(!table_exists($actions[2])){
               $args['data']=$actions[0];
            }else{
               $altDbOpen=accessData('altTableDbCheck','connect',$actions[2]);
               $tRes=processDB('query',"SELECT * FROM `".$actions[2]."` WHERE `id`='".$actions[1]."'");
               $tRow=processDB('assoc',$tRes);
               if($altDbOpen){connectDB();$altDbOpen=0;}
               //create the link title - if titleCol has more than one column reference, combine them to create the title
               $optTitle="";
               $tCol=$_SESSION['sitePanels'][$actions[2]]['assetOps']['titleCol']?$_SESSION['sitePanels'][$actions[2]]['assetOps']['titleCol']:($tRow['title']?'title':'name');
               $tCols=explode(',',$tCol);
               foreach($tCols as $ctCol){
                  if($ctCol=='title'&&!empty($tRow['navTitle'])){$ctCol='navTitle';}
                  if(!empty($tRow[$ctCol])){$optTitle.=($optTitle?' - ':'').$tRow[$ctCol];}}
               
               $args['data']=($actions[0]=='alias'?'Page Alias':ucwords(str_replace("_"," ",$actions[0])).' Link').':<br />'.$optTitle;
            }
         $args['class']='bodySmallDarkRed';
			break;
		}
		#$args['data']='<div style="width:160px;">'.$args['data'].'</div>';
		//if there is a contentLocked field in the current row, and if it = 1, then add teh crosshatchedBkgd class
		if($row['contentLocked'] && strpos($args['class'],'crosshatchBkgd')===false){$args['class'].=' crosshatchBkgd';}
	}
	//finish using the cellDisplay function
	#$args['width']=180;
	return $args['retTxtOnly']?$args['data']:cellDisplay($args);
}


function dispOrderDisplay($args){
	//$args=array('data'=>$row["dispOrder"],'multiLevel'=>0 or 1)
	global $curPanel, $row, $dispOrderCt, $multiCats, $nonCatDispOrder; $data="";
	if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
	if($multiCats||$nonCatDispOrder){$args['multiLevel']=0;} //no multilevel display ordering with multicats or if non category based ordering is used
	$catCol=$args['catCol']?$args['catCol']:($_SESSION['sitePanels'][$curPanel]['altCatCol']?$_SESSION['sitePanels'][$curPanel]['altCatCol']:'category');
	#if($args['data']){
		//open the current record dispOrder select list
		$data.='<select name="dispOrder_'.$row['id'].'" id="dispOrder_'.$row['id'].'" onchange="top.updatePanelDispOrder('.$row['id'].',\''.$row['dispOrder'].'\',$(this).val());">';
      if(!$args['data']){$data.='<option value="" selected>--</option>';}
		//setup single level re-ordering select list
		if(!$args['multiLevel']){
			//setup shared dispOrder data first time through
			if(!$dispOrderCt){$dispOrderCt=processDB('queryRowCt',"SELECT `id` FROM `".$curPanel."` WHERE `dispOrder`!=''".($GLOBALS['markDeleted']?" AND `deleted`!='1'":""));}
			//setup dispOrder options
			for($i=1;$i<=$dispOrderCt;$i++){$data.='<option value="'.$i.'"'.($row['dispOrder']==$i?' selected':'').'>'.$i.'</option>';}
		//setup multi-level re-ordering select list
		}else{
			//setup shared dispOrder data first time through
			if(!$dispOrderCt){$dispOrderCt=array();
            $catQ=!empty($args['catQuery'])?$args['catQuery']:"SELECT * FROM `_categories` WHERE `group`='".($args['group']?$args['group']:$curPanel)."' ORDER BY `dispOrder`+0 ASC";
				$cRes=processDB('query',$catQ);
				while($cRow=processDB('assoc',$cRes)){
					#$cats[$cRow['title']]=$cRow['id'];
					$useCt=processDB('queryRowCt',"SELECT `id` FROM `".$curPanel."` WHERE `".$catCol."`='".$cRow['id']."'".($GLOBALS['markDeleted']?" AND `deleted`!='1'":""));
					$dispOrderCt[]=array($cRow['id'],$useCt,$cRow['dispOrder']);
				}
			}
			//setup current positon for comparison below
			#$curPos=processOrderPos($row['dispOrder'],'decode',$slotSize);
			//setup dispOrder options
			for($i=0;$i<count($dispOrderCt);$i++){
				$dispOrderMax=$dispOrderCt[$i][1]+($row[$catCol]!=$dispOrderCt[$i][0]?1:0); //show an extra position place for all categories EXCEPT the category of the current record
				for($ii=1;$ii<=$dispOrderMax;$ii++){
					
					$optPosDisp=$dispOrderCt[$i][2].".".$ii;
					$optPosEnc=processOrderPos($optPosDisp,'encode',0,0,$slotSize);
					#error_log('dispOrder='.$row['dispOrder'].', optPosDisp='.$optPosDisp.', optPosEnc='.$optPosEnc);
					
					#if($row['dispOrder']==$optPosEnc){error_log('match');}
					
					$data.='<option value="'.$optPosEnc.'~'.$dispOrderCt[$i][0].'"'.($row['dispOrder']==$optPosEnc?' selected':'').'>'.$optPosDisp.'</option>';
					
				} 
			}
			
		}
		//close the dispOrder select list
		$data.="</select>";
	#}else{
	#	$data='--';
	#}
	//update the arguments and return the order select list in a table cell - NOTE that we always set multiLevel to zero at this point, since multilevel display was already dealt with
	$args['data']=$data; $args['multiLevel']=0;
	return cellDisplay($args);
}


function cellDisplay($args){
	global $curPanel;
	//get display title from associated database table if needed
	if($args['data'] && $args['checkTable'] && $args['checkCol'] && $args['dispCol']){
		$fRow=processDB('queryAssoc',("SELECT `".(is_array($args['dispCol'])?implode('`,`',$args['dispCol']):$args['dispCol'])."` FROM `".$args['checkTable']."` WHERE `".$args['checkCol']."`='".$args['data']."' LIMIT 1"));
		if(is_array($args['dispCol'])){
			$str=""; foreach($args['dispCol'] as $otCol){$str.=($str?' ':'').($otCol=='eAdd'?'<br />'.decryptData(accessData('encstr'),$fRow[$otCol]):$fRow[$otCol]);}
			$args['data']=$str;
		}else{
			$args['data']=$fRow[$args['dispCol']];
		}
	}
	if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
	$data=$args["decrypt"]?decryptData(accessData('encstr'),$args["data"]):($args['multiLevel']?processOrderPos($args["data"],'decode',0,0,$slotSize):$args["data"]);
	if($data){$data=$args['dataPrefix'].$data.$args['dataSuffix'];}
	$dispData=$data||$args["isNum"]?($args["isLink"]||$args["isEmail"]?'<a '.(!$args["isEmail"]&&!$args["openSelf"]?'target="_blank"':'').' href="'.($args["isEmail"]?'mailto:':'').$data.'"
	'.($args['class']?' class="'.$args['class'].'"':'').'>'.(!$data?'0':$data).'</a>
	':$data):($args['showNone']?'<span class="bodySmall'.($args['useGray']?'LiteGray':'Red').'">'.($args['altNone']?$args['altNone']:'none').'</span>':'&nbsp;');
	$returnData='<td align="'.($args['align']?$args['align']:'center').'" '.($args['class']?'class="'.$args['class'].'" ':' ').($args['style']?'style="'.$args['style'].'" ':' ').'>';
	if($args['width']||$args['max-width']){$returnData.='<div style="'.($args['max-width']?'max-':'').'width:'.($args['max-width']?$args['max-width']:$args['width']).'px;overflow:hidden;">';}
	$returnData.=$args["nobr"]?'<span style="white-space:nowrap;">'.$dispData.'</span>':($args['collapsableMenu']&&$data?createCollapsingDiv($dispData,0,0,0,$args):$dispData);
	if($args['width']||$args['max-width']){$returnData.='</div>';}
	return $returnData.'</td>';
}


function multiFileUploadDisplay($args){ 
	## SAMPLE: $returnData.=multiFileUploadDisplay(array('data'=>$row['gallery'],'showDownload'=>1,'showThumbnails'=>0,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1,'align'=>$row['gallery']?'left':'center','smThumb'=>1));
	if($args['data']){
		$rGlUL=explode('|',$args['data']); $rCt=0;
		$returnData='<table cellpadding="6" cellspacing="0" border="0" class="tableSetupBorderless">';
		#$returnData.='<tr class="tableHeader"><td class="bodySmallBold" colspan="5" style="white-space:nowrap;" align="center">'.$acctName.' : Uploaded Files</td></tr>';
		foreach($rGlUL as $rGlNm){ $rCt++;
			/*#$returnData.='<li style="margin-bottom:3px;margin-right:10px;">'.basename($rGlNm).'</li>';
			$returnData.='<div style="'.($args['collapsableMenu']?'white-space:nowrap;':'').'padding-top:5px;clear:both;">';
			if($args['showThumbnails']){
				$returnData.=imageOutput(array('outputFolder'=>'fThumb','src'=>$rGlNm,'maxW'=>50,'maxH'=>50,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0,'style'=>'float:left;margin:0px 5px 5px 0px'));
			}else{
				$returnData.='&bull;&nbsp;';
			}
			$returnData.=basename($rGlNm).'</div>';*/
			$rID=createID(8);
			$tSize=$args['thumbSize']?$args['thumbSize']:($args['smThumb']?25:50); #error_log($tSize);
			$returnData.='<tr>';
			if($args['showDownload']){
				$returnData.='<td valign="middle" align="center" style="width:1px;'.($rCt>1?'border-top:1px solid #ddd;':'').'"><a 
				href="/_libs/file_download.php?fcdwn=1&src='.$rGlNm.'" onMouseOver="top.imageSwap(\'enter\',\'imgDwn_'.$rID.'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'imgDwn_'.$rID.'\',\'navBottom\')"><img 
				id="imgDwn_'.$rID.'" name="imgDwn_'.$rID.'" src="/_images/shared/icon_dwnldLg_norm.png" border="0" alt="" /></a></td>';
			}
			if($args['showThumbnails']){
				$returnData.='<td align="left" valign="middle" style="white-space:nowrap;'.($rCt>1?'border-top:1px solid #ddd;':'').'"><a href="/_libs/file_download.php?fcdwn=1&src='.$rGlNm.'"><div style="width:'.$tSize.'px;overflow:hidden;">'.
				imageOutput(array('outputFolder'=>'fThumb','src'=>$rGlNm,'maxW'=>$tSize,'maxH'=>$tSize,'dispW'=>$tSize,'dispH'=>$tSize,'format'=>'jpg','output'=>"img",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0,'style'=>'float:left;')).'</a></div></td>';
			}
			$dspNm=basename($rGlNm);
			if(substr($dspNm,-4,4)=='.enc'){$dspNm=substr($dspNm,0,strlen($dspNm)-4);}
			$returnData.='<td align="left" valign="middle" style="'.($args['collapsableMenu']?'white-space:nowrap;':'').($rCt>1?'border-top:1px solid #ddd;':'').'">'.$dspNm;
			if($args['showSize']){
				$fSize=round((filesize($_SERVER['DOCUMENT_ROOT'].$rGlNm)/1024)/1024);
				if($fSize>1){$fSize.="MB";}else{$fSize=round(filesize($_SERVER['DOCUMENT_ROOT'].$rGlNm)/1024)."KB";}
				$returnData.='<br /><strong>'.$fSize.'</strong>';
			}
			$returnData.='</td>';
			if($args['showAge']){
				$fDate=filemtime($_SERVER['DOCUMENT_ROOT'].$rGlNm);
				$returnData.='<td align="center" valign="middle" style="'.($args['collapsableMenu']?'white-space:nowrap;':'').($rCt>1?'border-top:1px solid #ddd;':'').'">'.date("n/j/y\\<\\b\\r\\>g:ia",$fDate).'</td></tr>';
			}
		}
		#$args['data']=$returnData;
		$args['data']=$returnData.'</table>';
	}
	return cellDisplay($args);
}


function tableStatsDisplay($args){
	#DISPLAY STATS ON FILES USED IN CURRENT DB
	if($args['filesUsed']){
		//run this code for any filesUsed requests, check array entries are 'DBcolName'=>'uploadFolder'
		foreach($args['filesUsed'] as $DBcol=>$uploadFolder){
			//create an array of all the files in this image folder - favoring PNGs, then JPGs, then TIF, then whatever else
			$dirFiles=fileArray($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$uploadFolder.'/_source/',"PNG,JPG,TIF");
			//make sure the files in this directory appear in alphabetical order, regardless of caps
			natcasesort($dirFiles);
			//now, if $args['divideSelect'] is passed, divide the select list into 2 optGroups, the first being files that are not currently used in the current table column anywhere
			$fileCkRes=processDB('query',"SELECT ".$DBcol." FROM ".$GLOBALS['curPanel']);
			$usedNames=array();
			while($fileCkRow=processDB('assoc',$fileCkRes)){
				$showName=str_replace("_"," ",removeExt(basename($fileCkRow[$DBcol]),1,0));
				//only add the current filename to the usedArray if it not already present
				if(!in_array($showName,$usedNames) && $showName!=""){$usedNames[]=$showName;}
			}
			//now setup the folder file select list
			$unusedNames=array();
			foreach($dirFiles as $curFile){
				//if we find the file that is already attached to this record, make it selected
				if(strpos($curFile,'.')!==0 && $curFile!="Thumbs.db"){
					//remove underscores and extension for display in the list
					$showName=str_replace("_"," ",removeExt($curFile,1,0));
					//if the current showName does not appear in the usedNames list, add it to the unusedNames list
					if(!in_array($showName,$usedNames) && !in_array($showName,$unusedNames)){$unusedNames[]=$showName;}
				}
			}
			//now simply display a count of the unused files
			if(count($unusedNames)>0){
				$returnData.='<br /><span class="bodyBold" style="color:rgb(100,100,100);line-height:16px;">Unused '.$GLOBALS['panelData']['sgl'].' Files: <span class="bodyBoldWarning">'.count($unusedNames).'</span></span>';
			}
		}
	}
	#DISPLAY COUNT OF ROWS IN REQUESTED DB COLUMN MATCHING SPECIFIED CRITERIA
	if($args['checkRows']){
		foreach($args['checkRows'] as $curRow){
			//determine how many empty cells in this DBcol
			$dbCkRes=processDB('query',"SELECT ".$curRow["DBcol"]." FROM ".$GLOBALS['curPanel']." WHERE ".$curRow["DBcol"]."='".$curRow["DBval"]."'");
			if(processDB('rowCt',$dbCkRes)>0){
				$returnData.='<br /><span class="bodyBold" style="color:rgb(100,100,100);line-height:16px;">'.$curRow["dispTxt"].': 
				<span class="bodyBoldWarning">'.processDB('rowCt',$dbCkRes).'</span></span>';
				//if DBval is an empty string, then replace it with '_EMPTY_ to correctly trigger a database filter for an empty cell
				if($curRow["DBval"]==""){$curRow["DBval"]="_EMPTY_";}
				$returnData.='<a href="'.$_SERVER['PHP_SELF'].'?curPage=1&newFilters=1&filter__'.$curRow["DBcol"].'='.$curRow["DBval"].'" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
			}
		}
	}
	#DISPLAY DB RECORD APPROVAL STATUS
	if($args['approved']){
		//determine how many unapproved records exist
		$fileCkRes=processDB('query',"SELECT approved FROM ".$GLOBALS['curPanel']." WHERE approved='0'");
		if(processDB('rowCt',$fileCkRes)>0){
			$returnData.='<br /><span class="bodyBold" style="color:rgb(100,100,100);line-height:16px;">'.($args['title']?$args['title']:'Unapproved').' '.$GLOBALS['panelData']['plr'].': 
			<span class="bodyBoldWarning">'.processDB('rowCt',$fileCkRes).'</span></span>';
			$returnData.='<a href="'.$_SERVER['PHP_SELF'].'?curPage=1&newFilters=1&filter__approved=0" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
		}
	}
	//setup order or donation title
	$oTitle=accessData('eDonationsActive') && !accessData('estoreActive')?'Donations':'Orders';
	#DISPLAY ORDER PROCESS STATUS
	if($args['processPending']){
		//also determine how many unapproved files there are - either for all orders or for a given user
		if($args['userID']){
			$fileCkRes=processDB('query',"SELECT `processDate` FROM `".$GLOBALS['curPanel']."` WHERE (`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='pending' OR `pmtStatus`='echeck') AND `userID`='".$args['userID']."' AND (`processDate`='0000-00-00 00:00:00' OR `processDate`='0')".($args['notDeleted']?" AND deleted!='1'":""));
		}else{
			$fileCkRes=processDB('query',"SELECT `processDate` FROM `".$GLOBALS['curPanel']."` WHERE".($args['noPmtStatus']?"":" (`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='pending' OR `pmtStatus`='echeck') AND")." (`processDate`='0000-00-00 00:00:00' OR `processDate`='0')".($args['notDeleted']?" AND deleted!='1'":""));
		}
		if(processDB('rowCt',$fileCkRes)>0){
			$returnData.='<br /><span class="bodyBold" style="color:rgb(100,100,100);line-height:16px;">Unprocessed '.($args['dispTitle']?$args['dispTitle']:$oTitle).': 
			<span class="bodyBoldWarning">'.processDB('rowCt',$fileCkRes).'</span></span>';
			#$returnData.='<a href="javascript:top.changeSort(\'processDate\',\'ASC\',\'navBottom\')" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
			$returnData.='<a href="'.$_SERVER['PHP_SELF'].'?curPage=1&newFilters=1&filter__notDead=1&filter__isEmpty=processDate&filterShowRows=100" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>'; 
			#$returnData.='<a href="'.$_SERVER['PHP_SELF'].'?curPage=1&filter__notDead=1&filter__isEmpty=processDate&filterShowRows=100" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
		}
	}
	#DISPLAY ORDER SHIPPED STATUS
	if($args['shipPending']){
		//also determine how many unapproved files there are - either for all orders or for a given user
		$fileCkRes=processDB('query',"SELECT `id` FROM `".$GLOBALS['curPanel']."` WHERE `shipDate`='0' AND `shipOrder`='1' AND `deleted`!='1' AND `pmtStatus`!='unconfirmed' AND `pmtStatus`!='pending' AND `pmtStatus`!='void'".
		($args['acctID']?"  AND `acctID`='".$args['acctID']."'":"").($args['notDeleted']?" AND `deleted`!='1'":""));
		if(processDB('rowCt',$fileCkRes)>0){
			$returnData.='<br /><span class="bodyBold" style="color:rgb(100,100,100);line-height:16px;">Unshipped '.$oTitle.': 
			<span class="bodyBoldWarning">'.processDB('rowCt',$fileCkRes).'</span></span>';
			#$returnData.='<a href="javascript:top.changeSort(\'shipDate\',\'ASC\',\'navBottom\')" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
			$returnData.='<a href="'.$_SERVER['PHP_SELF'].'?curPage=1&newFilters=1&filter__notDead=1&filter__isEmpty=shipDate&filterShowRows=100" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>'; 
			#$returnData.='<a href="'.$_SERVER['PHP_SELF'].'?curPage=1&filter__notDead=1&filter__isEmpty=shipDate&filterShowRows=100" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
		}
	}
	#OLD -- DISPLAY ORDER APPROVAL STATUS
	if($args['qcPending']){
		//also determine how many unapproved files there are - either for all orders or for a given user
		if($args['userID']){
			$fileCkRes=processDB('query',"SELECT `approveDate` FROM `".$GLOBALS['curPanel']."` WHERE `pmtStatus`!='unconfirmed' AND `userID`='".$args['userID']."' AND (`approveDate`='0000-00-00 00:00:00' OR `approveDate`='0')");
		}else{
			$fileCkRes=processDB('query',"SELECT `approveDate` FROM `".$GLOBALS['curPanel']."` WHERE `pmtStatus`!='unconfirmed' AND (`approveDate`='0000-00-00 00:00:00' OR `approveDate`='0')");
		}
		if(processDB('rowCt',$fileCkRes)>0){
			$returnData.='<br /><span class="bodyBold" style="color:rgb(100,100,100);line-height:16px;">Unapproved '.$oTitle.': 
			<span class="bodyBoldWarning">'.processDB('rowCt',$fileCkRes).'</span></span>';
			$returnData.='<a href="javascript:top.changeSort(\'approveDate\',\'ASC\',\'navBottom\')" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
		}
	}
	#OLD -- DISPLAY ORDER PRINTED STATUS
	if($args['printPending']){
		//also determine how many unapproved files there are - either for all orders or for a given user
		if($args['userID']){
			$fileCkRes=processDB('query',"SELECT `shipDate` FROM `".$GLOBALS['curPanel']."` WHERE `pmtStatus`!='unconfirmed' AND `userID`='".$args['userID']."' AND `approveDate`!='0000-00-00 00:00:00' AND `shipDate`='0000-00-00 00:00:00'");
		}else{
			$fileCkRes=processDB('query',"SELECT `shipDate` FROM `".$GLOBALS['curPanel']."` WHERE `pmtStatus`!='unconfirmed' AND `approveDate`!='0000-00-00 00:00:00' AND `shipDate`='0000-00-00 00:00:00'");
		}
		if(processDB('rowCt',$fileCkRes)>0){
			$returnData.='<br /><span class="bodyBold" style="color:rgb(100,100,100);line-height:16px;">Unprinted '.$oTitle.': 
			<span class="bodyBoldWarning">'.processDB('rowCt',$fileCkRes).'</span></span>';
			$returnData.='<a href="javascript:top.changeSort(\'shipDate\',\'ASC\',\'navBottom\')" class="filterTitle2">&nbsp;&#x203a;&nbsp;Show</a>';
		}
	}
	
	return $returnData;
}


?>