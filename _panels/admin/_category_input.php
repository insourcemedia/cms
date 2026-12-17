<?php 
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
	//route, newRow, showDesc, showLink, showToggle, rID, rCt, rLn, rTl, rDs, rDs2, rIt, rSp, rPb, rTg, rFd, rIm, rGl, rSb, rNv
	foreach($_REQUEST as $key => $val){
      $noHTMLencode=$key=='rTl'||$key=='rDs'||$key=='rDs2'||$key=='rFd'||strpos($val,"/_uploads/")!==false?1:0;
      $$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,$noHTMLencode,0,0);
   }
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(empty($rLn)){$rLn=$rCt;}	
}
//always determine here whether or not to show extra category input options 
$catCol=$_SESSION['sitePanels'][$_SESSION['curPanel']]['altCatCol']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['altCatCol']:'category'; #error_log('catCol: '.$catCol);
$catTitleMultiLine=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catTitleMultiLine'];
$showCatDesc=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catDesc'];
$showCatDesc2=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catDesc2'];
$toggleDesc=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catDescToggle'];
$catLink=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catLink'];
$catLinkInitIsTxt=!empty($catLink)&&intval($catLink)==0?1:0;
$catFieldLink=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catFieldLink']?1:0;
$catEncLink=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catEncLink']?1:0;
$showCatLink=!$catLink?0:($catLink==1?'/':($catLink=='curPanel'?'/'.$_SESSION['curPanel'].'/':$catLink));
$catLinkSuffix=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catLinkSuffix']?'-ct':'';
$showCatToggle=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggle']?1:0;
$catTogDefNo=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleDefNo']?1:0;
$catTogDefRed=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleDefRed']?1:0;
$showCatTogOrdList=!$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleOrdList']?0:(intval($_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleOrdList'])>1?intval($_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleOrdList']):1);
$catTogTitle=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggle'];
$showCatToggle2=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggle2']?1:0;
$catTogDefNo2=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleDefNo2']?1:0;
$catTogDefRed2=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleDefRed2']?1:0;
$showCatTogOrdList2=!$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleOrdList2']?0:(intval($_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleOrdList2'])>1?intval($_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggleOrdList2']):1);
$catTogTitle2=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catToggle2'];
$showCatField=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catField'];
$catFieldMultiLine=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catFieldMultiLine'];
$catFieldSelect=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catFieldSelect'];
$showCatImage=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catImage']?1:0;
$showCatMultiImage=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catMultiImage']?1:0;
$multiImageOverwriteOK=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catMultiImageOverwriteOK']?1:0;
$toggleCatImage=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catImageToggle'];
$showSubcat=$_SESSION['sitePanels'][$_SESSION['curPanel']]['showSubcat'];
$showCatNonNav=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catNonNav'];
$catItemsTitle=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catItemsTitle']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['catItemsTitle']:'Items';
$catImageTitle=$showCatImage && $_SESSION['sitePanels'][$_SESSION['curPanel']]['catImage']!=1?$_SESSION['sitePanels'][$_SESSION['curPanel']]['catImage']:'Image';
$catImageSize=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catImageSize']??"";
#$catTitleTitle=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catTypeTitleExact']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['catTypeTitleExact']:'Title';
$catTypeTitle=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catTypeTitleExact']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['catTypeTitleExact']:
($_SESSION['sitePanels'][$_SESSION['curPanel']]['catTypeTitle']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['catTypeTitle']:'Category');
#$multiCats=0; #$_SESSION['sitePanels'][$_SESSION['curPanel']]['multiCats']?1:0; //FOR development sys below
$catReset=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catReset'];
$secondaryCats=$_SESSION['sitePanels'][$_SESSION['curPanel']]['secondaryCats'];
$catSecondaryItemsTitle=$_SESSION['sitePanels'][$_SESSION['curPanel']]['catSecondaryItemsTitle']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['catSecondaryItemsTitle']:'Secondary';
//process according to route
switch($route){
	case 'display':
		$trID=$rID.rand(1,9999);
		if(@$newRow){print '<tr id="tr'.$trID.'">';} 
		#if(@$newRow){print '<tr>';} ?>
        <td align="center"<?php if($rIt>0||$rIt2>0){print 'class="crosshatchBkgd"';} ?>>
            <input type="hidden" class="rowID" name="cat_rID_<?php print $rID; ?>" id="cat_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="cat_oldOrder_<?php print $rID; ?>" id="cat_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />
            <?php if($rIt>0||$rIt2>0){ ?>
            <img src="/_images/shared/icon_removeLg_dead.png" alt="delete" onclick="alert('You cannot delete a category that has items assigned to it.');" />
            <?php }else{ ?>
            <img onMouseOver="top.imageSwap('enter','catRemove_<?php print $rID; ?>','navBottom')" onMouseOut="top.imageSwap('leave','catRemove_<?php print $rID; ?>','navBottom')" class="pointer" 
            name='catRemove_<?php print $rID; ?>' id='catRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="catRemoveLine('<?php print $rID; ?>');" />
            <?php } ?>
        </td>
        <td align="center">
            <img onMouseOver="top.imageSwap('enter','catEdit_<?php print $rID; ?>','navBottom')" onMouseOut="top.imageSwap('leave','catEdit_<?php print $rID; ?>','navBottom')" class="pointer" 
            name='catEdit_<?php print $rID; ?>' id='catEdit_<?php print $rID; ?>' src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="catEditLine('<?php print $rID; ?>',1,0);" />
        </td>
        <td align="center">
            <select class="orderSelect" name="cat_order_<?php print $rID; ?>" id="cat_order_<?php print $rID; ?>" onchange="catChangeOrder('<?php print $rID; ?>');">
                <?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>
        <td align="left" class="bodyBold" style="color:#<?php print $showSubcat && $rSb?'818a94':'41556c'; ?>;"><?php if($showSubcat && $rSb){ ?>
        	<input type="hidden" name="cat_subcat_<?php print $rID; ?>" id="cat_subcat_<?php print $rID; ?>" value="<?php print $rSb; ?>" /><span style="font-weight:bold;color:#9f9f9f;"><?php
        	#if($_SESSION['catRecords']){print $_SESSION['catRecords']['_'.$rSb]['title'];}
			#else{$cRow=processDB('queryAssoc',("SELECT `title` FROM `_categories` WHERE `id`='".$rSb."' LIMIT 1")); print $cRow['title'];}
			?>&#x203a;&#x203a; </span><?php } ?><?php print nl2br($rTl); ?>
            <input type="hidden" name="cat_title_<?php print $rID; ?>" id="cat_title_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
        </td>
        <?php /*if($showSubcat){ ?>
        <td align="left" class="bodyBold" style="font-weight:normal;font-style:italic;color:#9f9f9f;"><?php 
			if($rSb){
				//lookup the name of the parent category
				if($_SESSION['catRecords']){print $_SESSION['catRecords']['_'.$rSb]['title'];}
				#else{$cRow=processDB('queryAssoc',("SELECT `title` FROM `_categories` WHERE `id`='".$rSb."' LIMIT 1")); print $cRow['title'];}
			}else{ ?>--<?php } ?>
            <input type="hidden" name="cat_parent_<?php print $rID; ?>" id="cat_parent_<?php print $rID; ?>" value="<?php print $rSb; ?>" />
        </td>
        <?php }*/ ?>
        <?php if($showCatDesc){ ?>
        <td align="<?php print $toggleDesc?'center':'left'; ?>" class="bodyPlain" style="color:#41556c;"
        ><?php print $rDs?($toggleDesc?createCollapsingDiv(nl2br($rDs),0,1):'<div style="max-width:250px;">'.nl2br($rDs).'</div>'):'<span class="bodySmallLiteGray">--</span>'; ?>
            <input type="hidden" name="cat_desc_<?php print $rID; ?>" id="cat_desc_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rDs); ?>" />
        </td>
        <?php }if($showCatDesc2){ ?>
        <td align="<?php print $toggleDesc?'center':'left'; ?>" class="bodyPlain" style="color:#41556c;"
        ><?php print $rDs2?($toggleDesc?createCollapsingDiv(nl2br($rDs2),0,1):'<div style="max-width:250px;">'.nl2br($rDs2).'</div>'):'<span class="bodySmallLiteGray">--</span>'; ?>
            <input type="hidden" name="cat_desc2_<?php print $rID; ?>" id="cat_desc2_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rDs2); ?>" />
        </td>
        <?php } if($showCatField){ ?>
        <td align="center" class="bodyPlain" style="color:#41556c;">
        	<?php if($catFieldSelect){
				foreach($catFieldSelect as $cKey => $cSel){
					$cVal=is_numeric($cKey)?$cSel:$cKey;
					if($rFd==$cVal){print $cSel; break;}
				}
			}else{
				print nl2br($rFd);
			} ?>
            <input type="hidden" name="cat_field_<?php print $rID; ?>" id="cat_field_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rFd); ?>" />
        </td>
		<?php } if($showCatImage){ ?>
        <td align="<?php print $showCatMultiImage?'left':'center'; ?>" class="bodyPlain" style="color:#41556c;">
        	<div id="imageUploadDiv_<?php print $rID; ?>" style="min-width:<?php print $showCatMultiImage?260:100; ?>px;">
			<?php 
			//if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
			//for new uploads, rIm will be the path to the upload ready icon
			if($rIm){ 
				if($rIm=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'image\');</script>';}
				else{
               $catImgArr=array('src'=>$rIm,'noSearch'=>1,'output'=>'thumbImg');
               if($catImageSize){$catImgArr=array('src'=>$rIm,'noSearch'=>1,'output'=>'img','outputFolder'=>'catThumb','maxW'=>$catImageSize,'maxH'=>$catImageSize);}
					$data='<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput($catImgArr).'</a>';
					$rExt=removeExt($rIm,0,1);
					if(strpos($_SESSION['mediaDef']['imageFormats'],$rExt)===false){
						$fileDisplayName=str_replace("_"," ",str_replace("-"," ",basename(removeExt($rIm,1,0))));
						$data.='<div style="font-weight:normal;font-size:10px;padding-top:3px;">'.$fileDisplayName.'</div>';
					}
					print $toggleCatImage?createCollapsingDiv($data,0,1):$data;
				}
			}elseif($rGl){
					print '<ul>';
					$rGlUL=explode('|',$rGl);
					foreach($rGlUL as $rGlNm){print '<li style="margin-bottom:3px;">'.basename($rGlNm).'</li>';}
					print '</ul>';
			}else{
				/*print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'hide\',\'image\');</script>';*/
        		print '<span class="bodySmallLiteGray">'.($showCatMultiImage?'<span style="margin-left:7px;">':'').'none'.($showCatMultiImage?'</span>':'').'</span>';
            } 
			?>
            </div>
            <?php if(!$showCatMultiImage){ ?>
           	 	<input type="hidden" name="gal_image_<?php print $rID; ?>" id="gal_image_<?php print $rID; ?>" value="<?php print $rIm; ?>" />
            <?php }else{ ?>
            	<input type="hidden" name="cat_gallery_<?php print $rID; ?>" id="cat_gallery_<?php print $rID; ?>" value="<?php print $rGl; ?>" />
            <?php } ?>
        </td>
        <?php } if($showCatToggle){ ?>
        <td align="center"<?php if(!$showCatTogOrdList/* || $rTg*/){ ?> class="bodyBold"<?php } ?>>
			<?php if($showCatTogOrdList){
        		print $rTg?$rTg:'--';
            }else{ ?>
                <a href="javascript:catPropToggle('<?php print $rID; ?>','tog',1);" onmouseover="imageSwap('enter','cat_tog_img_<?php print $rID; ?>');" onmouseout="imageSwap('leave','cat_tog_img_<?php print $rID; ?>');"
                style="text-decoration:none;display:block;min-width:38px;"><span id="cat_tog_txt_<?php print $rID; ?>" class="bodySmall<?php print (!$rTg&&(!$catTogDefNo||$catTogDefRed))||($rTg&&($catTogDefNo&&!$catTogDefRed))?'Red':'Green'; ?>" 
                style="font-weight:bold;margin-right:5px;"><?php print !@$rTg?'no':'yes'; ?></span><img 
                id="cat_tog_img_<?php print $rID; ?>" src="/_images/shared/icon_reload<?php print (!$rTg&&(!$catTogDefNo||$catTogDefRed))||($rTg&&($catTogDefNo&&!$catTogDefRed))?'Red':'Green'; ?>_norm.png" border="0" alt="" /></a><?php 
            } ?>
            <input type="hidden" name="cat_tog_<?php print $rID; ?>" id="cat_tog_<?php print $rID; ?>" value="<?php print $rTg; ?>" />
        </td>
        <?php } if($showCatToggle2){ ?>
        <td align="center"<?php if(!$showCatTogOrdList2/* || $rTg2*/){ ?> class="bodyBold"<?php } ?>>
			<?php if($showCatTogOrdList2){
        		print $rTg2?$rTg2:'--';
            }else{ ?>
            <a href="javascript:catPropToggle('<?php print $rID; ?>','tog2',1);" onmouseover="imageSwap('enter','cat_tog2_img_<?php print $rID; ?>');" onmouseout="imageSwap('leave','cat_tog2_img_<?php print $rID; ?>');"
            style="text-decoration:none;display:block;min-width:38px;"><span id="cat_tog2_txt_<?php print $rID; ?>" class="bodySmall<?php print (!$rTg2&&(!$catTogDefNo2||$catTogDefRed2))||($rTg2&&($catTogDefNo2&&!$catTogDefRed2))?'Red':'Green'; ?>" 
            style="font-weight:bold;margin-right:5px;"><?php print !@$rTg2?'no':'yes'; ?></span><img 
            id="cat_tog2_img_<?php print $rID; ?>" src="/_images/shared/icon_reload<?php print (!$rTg2&&(!$catTogDefNo2||$catTogDefRed2))||($rTg2&&($catTogDefNo2&&!$catTogDefRed2))?'Red':'Green'; ?>_norm.png" border="0" alt="" /></a><?php 
            } ?>
            <input type="hidden" name="cat_tog2_<?php print $rID; ?>" id="cat_tog2_<?php print $rID; ?>" value="<?php print $rTg2; ?>" />
        </td>
        <?php } ?>
        <td align="center" class="bodyBold"><?php print '<span style="color:#'.($rIt==0?'990000':'0b4806').';">'.$rIt.'</span>'; if($rIt>0){ 
			?><a href="javascript:<?php if($secondaryCats){ ?>$('#filter__addlCats').val('');<?php } ?>$('#filter__<?php print $catCol; ?>').val(<?php print $rID; ?>);top.filterRecords('navBottom');"
            alt="<span style='font-size:11px;color:#7c7c7c;'>Show<br /><?php print $catItemsTitle; ?></span>" class="qTipDisp"><img 
        	src="/_images/shared/_magnifier1.png" border="0" alt="" style="margin-left:4px;width:12px;height:12px;position:relative;top:2px;" /></a><?php } 
			if($rIt>0 && $catReset && strpos($rID,'new_')===false){ ?>
			<a href="javascript:void(0);" onclick="categoryAssocReset(<?php print $rID; ?>);" id="catReset<?php print $rID; ?>" style="display:block;margin-top:4px;font-weight:normal;border-top:1px dashed #dedede;padding-top:4px;"><!--<img 
            src="/_images/shared/icon_remove_norm.gif" style="position:relative;margin-right:5px;top:1px;width:9px;height:9px;" />--><?php print $catReset!=1?$catReset:'reset'; ?><!--clear--></a>
			<?php } ?>
            <input type="hidden" name="cat_items_<?php print $rID; ?>" id="cat_items_<?php print $rID; ?>" value="<?php print $rIt; ?>" />
        </td>
        <?php if($secondaryCats){ ?>
        <td align="center" class="bodyBold"><?php print '<span style="color:#'.($rIt2==0?'990000':'0b4806').';">'.$rIt2.'</span>'; if($rIt2>0){ 
		?><a href="javascript:$('#filter__<?php print $catCol; ?>').val('');$('#filter__addlCats').val(<?php print $rID; ?>);top.filterRecords('navBottom');"
            alt="<span style='font-size:11px;color:#7c7c7c;'>Show<br /><?php print $catSecondaryItemsTitle; ?></span>" class="qTipDisp"><img 
        	src="/_images/shared/_magnifier1.png" border="0" alt="" style="margin-left:4px;width:12px;height:12px;position:relative;top:2px;" /></a><?php } ?>
            <input type="hidden" name="cat_addlItems_<?php print $rID; ?>" id="cat_addlItems_<?php print $rID; ?>" value="<?php print $rIt2; ?>" />
        </td>
    	<?php } if($showCatLink){ ?>
        <td align="center" class="bodyPlain" style="color:#41556c;">
        	<?php
			### THIS LINK SETUP IS ALSO USED IN shared_lib.php SITEMAP SETUP SCRIPT ###
			$useCatField=$catFieldLink&&$rFd?1:0;
			$cLink=$useCatField?$rFd:$rTl;
         $cLink=$catEncLink?urlencode(base64_encode($cLink)):(!$useCatField?urlPrepString($cLink):$cLink); //7-16-24 if using catFieldLink, DONT add anything to the URL text entered - assume this is already complete
         $cLink=siteHostURL().($useCatField&&empty($catLinkInitIsTxt)?$cLink:$showCatLink.$cLink.$catLinkSuffix); 
         $data='<a href="'.$cLink.'" target="_blank" style="text-decoration:underline;">'.$cLink.'</a>';
			print createCollapsingDiv($data,0,1);
			?>
       	 	<input type="hidden" name="cat_lnk_<?php print $rID; ?>" id="cat_lnk_<?php print $rID; ?>" value="1" />
        </td>
        <?php } if($showCatNonNav){ ?>
    	<td align="center" class="bodyBold">
            <a href="javascript:catPropToggle('<?php print $rID; ?>','nav',0);" onmouseover="imageSwap('enter','cat_nav_img_<?php print $rID; ?>');" onmouseout="imageSwap('leave','cat_nav_img_<?php print $rID; ?>');"
            style="text-decoration:none;display:block;min-width:38px;" alt="Non-Nav<br /><span style='font-size:10px;color:#7c7c7c;'>click to toggle</span>" class="qTipDisp"><span 
            id="cat_nav_txt_<?php print $rID; ?>" class="bodySmall<?php print !@$rNv?'Green':'Red'; ?>" 
            style="font-weight:bold;margin-right:5px;"><?php print !@$rNv?'no':'yes'; ?></span><img 
            id="cat_nav_img_<?php print $rID; ?>" src="/_images/shared/icon_reload<?php print !@$rNv?'Green':'Red'; ?>_norm.png" border="0" alt="" /></a>
            <input type="hidden" name="cat_nav_<?php print $rID; ?>" id="cat_nav_<?php print $rID; ?>" value="<?php print $rNv; ?>" />
        </td>
        <?php } ?>
    	<td align="center" class="bodyBold">
            <a href="javascript:catPropToggle('<?php print $rID; ?>','pub',1);" onmouseover="imageSwap('enter','cat_pub_img_<?php print $rID; ?>');" onmouseout="imageSwap('leave','cat_pub_img_<?php print $rID; ?>');"
            style="text-decoration:none;display:block;min-width:38px;" alt="Publish<br /><span style='font-size:10px;color:#7c7c7c;'>click to toggle</span>" class="qTipDisp"><span 
            id="cat_pub_txt_<?php print $rID; ?>" class="bodySmall<?php print !@$rPb?'Red':'Green'; ?>" 
            style="font-weight:bold;margin-right:5px;"><?php print !@$rPb?'no':'yes'; ?></span><img 
            id="cat_pub_img_<?php print $rID; ?>" src="/_images/shared/icon_reload<?php print !@$rPb?'Red':'Green'; ?>_norm.png" border="0" alt="" /></a>
            <input type="hidden" name="cat_pub_<?php print $rID; ?>" id="cat_pub_<?php print $rID; ?>" value="<?php print $rPb; ?>" />
        </td>
        <?php if(@$newRow){
			print '</tr>';
			/*print '
			<script type="text/javascript">
			var tr'.$trID.'Clr=$("#tr'.$trID.'").css("background-color");
			$("#tr'.$trID.'").on('mouseenter',function(){$("#tr'.$trID.'").css("background-color","#fdfbca");});
			$("#tr'.$trID.'").on('mouseleave',function(){$("#tr'.$trID.'").css("background-color",tr'.$trID.'Clr);});
			</script>
			</tr>';*/
		}
	break;
	case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
			<input type="hidden" class="rowID" name="cat_rID_<?php print $rID; ?>" id="cat_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="cat_oldOrder_<?php print $rID; ?>" id="cat_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="catSaveEditLine('<?php print $rID; ?>',1,0);"><img 
			id='catSave_<?php print $rID; ?>' name='catSave_<?php print $rID; ?>' src="/_images/shared/icon_checkGreen.gif" border="0" alt="" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<?php #if(!@$newRow){ ?>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="catCancelEditLine('<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id='catCancel_<?php print $rID; ?>' name='catCancel_<?php print $rID; ?>' src="/_images/shared/icon_closeThin.gif" border="0" alt="" />&nbsp;Cancel</a></div>
			<?php #} ?>
		</td>
		<td align="center" valign="top">
			<div class="fbTitles">Order:</div>
			<select class="orderSelect" name="cat_order_<?php print $rID; ?>" id="cat_order_<?php print $rID; ?>" onchange="catChangeOrder('<?php print $rID; ?>');"><!--<option value="join">join</option>-->
				<?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
		<td align="left" valign="top">
            <?php if($showSubcat){ ?><div style="min-width:235px;">
            <div style="float:left;padding:0px 12px 0px 4px;">
                <div class="fbTitles">Sub:</div>
                &nbsp;<input type="checkbox" name="cat_subcat_<?php print $rID; ?>" id="cat_subcat_<?php print $rID; ?>" value="1" <?php if($rSb){print ' checked';} ?> />
                <!--<div class="fbTitles">Parent:</div>
                <select name="cat_parent_<?php #print $rID; ?>" id="cat_parent_<?php #print $rID; ?>" style="width:100px;"><option value="">-- None --</option><?php
               /*if($_SESSION['catRecords']){#error_log('rSb='.$rSb);
                    foreach($_SESSION['catRecords'] as $cRow2){if($rID!=$cRow2['id']){
                        print '<option value="'.$cRow2['id'].'"'.($rSb==$cRow2['id']?' selected':'').'>'.$cRow2['title'].'</option>';
                    }}
                }*/ ?></select>-->
            </div>
            <?php } ?>
            <div style="float:left;width:<?php print $showSubcat?75:90; ?>%;">
                <div class="fbTitles"><?php print $catTypeTitle; ?>:</div>
                <?php if($catTitleMultiLine){ ?>
                <textarea name="cat_title_<?php print $rID; ?>" id="cat_title_<?php print $rID; ?>" style="width:99%;"><?php print $rTl; ?></textarea>
                <?php }else{ ?>
                <input type="text" name="cat_title_<?php print $rID; ?>" id="cat_title_<?php print $rID; ?>" value="<?php print $rTl; ?>" style="width:99%;" />
                <?php } ?>
        	</div>
			<div style="clear:both;"></div>
           <?php if($showSubcat){ ?></div><?php } ?>
        </td>  
        <?php /*if($showSubcat){ ?>
        <td align="left" valign="top">
		  	<div class="fbTitles">Parent Category:</div><select name="cat_parent_<?php print $rID; ?>" id="cat_parent_<?php print $rID; ?>" style="width:100px;"><option value="">-- none --</option><?php
          	if($_SESSION['catRecords']){
				foreach($_SESSION['catRecords'] as $cRow2){if($rID!=$cRow2['id']){
		  			print '<option value="'.$cRow2['id'].'"'.($rSb==$cRow2['id']?' selected':'').'>'.$cRow2['title'].'</option>';
				}}
		 	}
		  ?></select>
        </td>
        <?php }*/ ?>
        <?php if($showCatDesc){ ?>
        <td align="left" valign="top">
			<div class="fbTitles"><?php print $showCatDesc==1?'Description':$showCatDesc; ?>:</div>
			<textarea name="cat_desc_<?php print $rID; ?>" id="cat_desc_<?php print $rID; ?>" style="width:90%;" rows="5"><?php print $rDs; ?></textarea>
		</td>
        <?php } if($showCatDesc2){ ?>
        <td align="left" valign="top">
			<div class="fbTitles"><?php print $showCatDesc2==1?'Description':$showCatDesc2; ?>:</div>
			<textarea name="cat_desc2_<?php print $rID; ?>" id="cat_desc2_<?php print $rID; ?>" style="width:90%;" rows="5"><?php print $rDs2; ?></textarea>
		</td>
        <?php } if($showCatField){ ?>
        <td align="center" valign="top">
        	<div class="fbTitles"><?php print $showCatField; ?>:</div>
            <?php print ($catFieldMultiLine?'<textarea rows="5"':($catFieldSelect?'<select':'<input type="text"')).
            ' style="max-width:90%;" name="cat_field_'.$rID.'" id="cat_field_'.$rID.'"'.
            ($catFieldMultiLine?'>'.$rFd.'</textarea>':($catFieldSelect?'':' value="'.str_replace('"','&quot;',$rFd).'" /').'>'); 
			if($catFieldSelect){
				foreach($catFieldSelect as $cKey => $cSel){
					$cVal=is_numeric($cKey)?$cSel:$cKey;
					print '<option value="'.$cVal.'"'.($rFd==$cVal?' selected':'').'>'.$cSel.'</option>';
				}
				print '</select>';
			}
			?>
        </td>
        <?php } if($showCatImage){ ?>
        <td align="<?php print $showCatMultiImage?'left':'center'; ?>" valign="top" id="catImgTD<?php print $rID; ?>">
        	<div style="min-width:<?php print $showCatMultiImage?260:100; ?>px;">
                <!--<div style="height:9px;"></div>-->
                <div class="fbTitles"><?php print $catImageTitle; ?>:</div>
                <div id="imageUploadDiv_<?php print $rID; ?>" style="position:relative;">
					<?php if(!$showCatMultiImage){ //if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show upload inputs
                        //for new uploads, rIm will be the path to the upload ready icon
                        if($rIm){ 
                            if($rIm=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'image\');</script>';}
                            else{
                                print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg','noSearch'=>1)).'</a>';
                                $rExt=removeExt($rIm,0,1);
                                if(strpos($_SESSION['mediaDef']['imageFormats'],$rExt)===false){
                                    $fileDisplayName=str_replace("_"," ",str_replace("-"," ",basename(removeExt($rIm,1,0))));
                                    print '<div style="font-weight:normal;font-size:10px;padding-top:3px;">'.$fileDisplayName.'</div>';
                                }
                            }
                        }else{ 
                            print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'show\',\'image\');</script>';
                        }
                    }else{ // setup multiple image/file upload 
						if($rGl){ //show previously uploaded files
							print '<div style="padding-bottom:6px;border-top:1px solid #d2e4d9;padding-top:3px;">';
							$rGlUL=explode('|',$rGl); $rGlCt=0;
							foreach($rGlUL as $rGlFile){$rGlCt++;
								print '<div id="mfuFileDisp_'.$rGlCt.'" style="position:relative;display:block;margin-bottom:4px;border-bottom:1px solid #d2e4d9;padding-bottom:3px;"><a 
								onmouseover="top.imageSwap(\'enter\',\'mfu_removeImg'.$rGlCt.'\',\'navBottom\');" onmouseout="top.imageSwap(\'leave\',\'mfu_removeImg'.$rGlCt.'\',\'navBottom\');"
								href="javascript:void(0);" onclick="multiFileFileDelete(\'mfu\','.$rGlCt.');" style="position:absolute;"><img id="mfu_removeImg'.$rGlCt.'" 
								src="/_images/shared/icon_removeLg_norm.png" border="0" alt="cancel" /></a><a style="position:absolute;left:19px;top:-1px;" 
								href="/_libs/file_download.php?fcdwn=1&src='.$rGlFile.'" onMouseOver="top.imageSwap(\'enter\',\'imgDwn_'.$rGlCt.'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'imgDwn_'.$rGlCt.'\',\'navBottom\')"><img 
								id="imgDwn_'.$rGlCt.'" name="imgDwn_'.$rGlCt.'" src="/_images/shared/icon_dwnldLg_norm.png" border="0" alt="download" /></a>
								<span style="position:relative;top:-1px;color:#073f6f;display:block;margin-left:39px;font-weight:normal;">'.basename($rGlFile).'</span>
								<input type="hidden" id="mfuFilePath_'.$rGlCt.'" value="'.$rGlFile.'" /></div>';
							}
							print '</div>';
						} ?>
                        <div id="mfu_enclose" class="mfu_enclose">
                        	<form action="#" enctype="multipart/form-data">
                                <div id="mfu_results" class="mfu_results">
                                    <div id="mfu_uploadFiles" class="mfu_uploadFiles">
                                        <div style="font-weight:bold;border-bottom:1px solid #ccc;padding-bottom:8px;">
                                        	Selected Files
                                            <a id="mfu_uploadCancel" class="mfu_uploadCancel"  href="javascript:void(0);" onmouseover="top.imageSwap('enter','mfu_uploadCancelImg','navBottom');" onmouseout="top.imageSwap('leave','mfu_uploadCancelImg','navBottom');"><img 
                                        	id="mfu_uploadCancelImg" class="mfu_uploadCancelImg" src="/_images/shared/icon_removeLg_norm.png" border="0" alt="cancel" style="margin-right:3px;" /><span style="position:relative;top:-2px;">Cancel</span></a>
                                        </div>
                                        <div id="mfu_uploadFileList" class="mfu_uploadFileList"></div>
                                    </div>
                                </div>
                                <div id="mfu_inputs" class="mfu_inputs">
                                    <!-- The fileinput-button span is used to style the file input field as button -->
                                    <?php if(accessData('isIE<9')){ ?>
                                        <input id="mfu_files" class="mfu_files" type="file" name="files[]" multiple>
                                    <?php }else{ ?>
                                    <div class="cssBtn mfu_select" id="mfu_select">Select Files
                                        <!-- The file input field used as target for the file upload widget -->
                                        <input id="mfu_files" class="mfu_files" type="file" name="files[]" multiple>
                                    </div>
                                    <?php } if(!accessData('isIE9')&&!accessData('isIE<9')){ ?>
                                    <div id="mfu_dropzone" class="mfu_dropzone">Or Drag &amp; Drop<br />Files Here</div>
                                    <?php } ?>
                                    <div style="clear:both;"></div>
                                </div>
                                <input type="button" id="mfu_uploadTrigger" value="upload" style="position:absolute;right:10000px;" />
                                <input type="hidden" name="mfuID" id="mfuID" value="<?php print createID(10); ?>" />
                                <input type="hidden" name="mfuType" id="mfuType" value="category" />
                                <input type="hidden" name="mfuDir" id="mfuDir" value="_category" />
                                <input type="hidden" name="mfuTbl" id="mfuTbl" value="_category" />
                                <input type="hidden" name="mfuCol" id="mfuCol" value="" />
                                <input type="hidden" name="mfuFormats" id="mfuFormats" value="" />
                                <input type="hidden" name="mfuEncrypt" id="mfuEncrypt" value="0" />
                                <input type="hidden" name="mfuPostProcess" id="mfuPostProcess" value="" />
               					  <input type="hidden" name="mfuOverwriteOK" id="mfuOverwriteOK" value="<?php print $multiImageOverwriteOK; ?>" />
                            </form>
                        </div>
                        <script type="text/javascript">
							initMultiFileUpload('mfu'); //create initial multifile uploader instance
						</script>
                    <?php } ?>
                </div>
                <?php if(!$showCatMultiImage && $rIm){ ?>
                <div id="imageUploadOpts_<?php print $rID; ?>" style="position:relative;margin-top:5px;background:#ecf5f0;">
                    <div style="border:1px solid #dce0dd;">
                    <?php #if($rIm){ 
                    print '<div id="gal_image_new_'.$rID.'" style="padding:3px;white-space:nowrap;"><a href="javascript:galUploadNew(\''.$rID.'\',\'image\');" style="font-size:10px;">+ Upload New</a></div>'; 
                    print '<div id="gal_image_rm_'.$rID.'" style="padding:0px 3px 3px 3px;white-space:nowrap;"><a href="javascript:galUploadNew(\''.$rID.'\',\'image\',1);" style="font-size:10px;">- Remove</a></div>'; 
                    #} ?>
                    </div>
                </div>
                <?php } ?>
            </div>
            <?php if(!$showCatMultiImage){ ?>
           	 	<input type="hidden" name="gal_image_<?php print $rID; ?>" id="gal_image_<?php print $rID; ?>" value="<?php print $rIm?$rIm:""; ?>" />
            <?php }else{ ?>
            	<input type="hidden" name="cat_gallery_<?php print $rID; ?>" id="cat_gallery_<?php print $rID; ?>" value="<?php print $rGl?$rGl:""; ?>" />
            <?php } ?>
        </td>
        <?php } if($showCatToggle){ ?>
        <td align="center" valign="top">
        	<!--<div style="height:10px;"></div>-->
            <div class="fbTitles"><?php print $catTogTitle; ?></div>
            <select name="cat_tog_<?php print $rID; ?>" id="cat_tog_<?php print $rID; ?>"><?php 
			if($showCatTogOrdList){ 
				print '<option value=""'.(!$rTg?' selected':'').'>--</option>';
				$tot=$showCatTogOrdList>1?$showCatTogOrdList:($rCt?$rCt:20);
				for($i=1;$i<=$tot;$i++){
					print '<option value="'.$i.'"'.($rTg==$i?' selected':'').'>'.$i.'</option>';
				}
			}else{ ?>
                <option value="1"<?php print @$rTg || ($newRow && !$catTogDefNo)?' selected':''; ?>>Yes</option>
                <option value="0"<?php print !@$rTg && (!$newRow || $catTogDefNo)?' selected':''; ?>>No</option><?php 
			} ?>
            </select>
        </td>
        <?php } if($showCatToggle2){ ?>
        <td align="center" valign="top">
        	<!--<div style="height:10px;"></div>-->
            <div class="fbTitles"><?php print $catTogTitle2; ?></div>
            <select name="cat_tog2_<?php print $rID; ?>" id="cat_tog2_<?php print $rID; ?>"><?php 
			if($showCatTogOrdList2){ 
				print '<option value=""'.(!$rTg2?' selected':'').'>--</option>';
				$tot=$showCatTogOrdList2>1?$showCatTogOrdList2:($rCt?$rCt:20);
				for($i=1;$i<=$tot;$i++){
					print '<option value="'.$i.'"'.($rTg2==$i?' selected':'').'>'.$i.'</option>';
				}
			}else{ ?>
                <option value="1"<?php print @$rTg2 || ($newRow && !$catTogDefNo2)?' selected':''; ?>>Yes</option>
                <option value="0"<?php print !@$rTg2 && (!$newRow || $catTogDefNo2)?' selected':''; ?>>No</option><?php 
			} ?>
            </select>
        </td>
        <?php } ?>
        <td align="center" valign="top" class="bodyBold"><?php /*if($multiCats){ //IN DEVELOPMENT - if this is a multicat categorized system, then the display order is not tied to categories, and we can allow category/record relationship updates via the categories window
		?><a href="">Edit<br /><?php print $itemTitle; ?></a><div style="position:relative;"><div style="position:absolute;z-index:10000;background:#ccc;border:1px solid #000;padding:4px;">
        <iframe src="/_libs/cat_records_list.php?catID=<?php print $rID; ?>&recCatCol=category&recDispCol=eAdd" width="400" height="300" frameborder="0" scrolling="auto"></iframe>
        </div></div><?php }else{*/ ?>
			<div class="fbTitles"><?php print $catItemsTitle; ?>:</div><?php print '<span style="color:#'.($rIt>0?'0b4806':'990000').';">'.($rIt?$rIt:0).'</span>'; #} ?>
        	<input type="hidden" name="cat_items_<?php print $rID; ?>" id="cat_items_<?php print $rID; ?>" value="<?php print $rIt?$rIt:0; ?>" />
        </td>
    	<?php if($secondaryCats){ ?>
        <td align="center" valign="top" class="bodyBold">
			<div class="fbTitles"><?php print $catSecondaryItemsTitle; ?>:</div><?php print '<span style="color:#'.($rIt2>0?'0b4806':'990000').';">'.($rIt2?$rIt2:0).'</span>'; ?>
        	<input type="hidden" name="cat_addlItems_<?php print $rID; ?>" id="cat_addlItems_<?php print $rID; ?>" value="<?php print $rIt2?$rIt2:0; ?>" />
        </td>
    	<?php } if($showCatLink){ ?>
		<td align="center" valign="top">
        	<div class="fbTitles">URL:</div>
            <?php
			if($rTl || ($catFieldLink && $rFd)){
				$useCatField=$catFieldLink&&$rFd?1:0;
            $cLink=$useCatField?$rFd:$rTl;
            $cLink=$catEncLink?urlencode(base64_encode($cLink)):(!$useCatField?urlPrepString($cLink):$cLink); //7-16-24 if using catFieldLink, DONT add anything to the URL text entered - assume this is already complete
            $cLink=siteHostURL().($useCatField?$cLink:$showCatLink.$cLink.$catLinkSuffix); 
            $data='<a href="'.$cLink.'" target="_blank" style="text-decoration:underline;">'.$cLink.'</a>';
				print createCollapsingDiv($data,0,1);
			}else{
				print '--';
			}
			?>
       	</td>
        <?php } if($showCatNonNav){ #error_log('rNv='.$rNv); ?>
        <td align="center" valign="top">
			<div class="fbTitles">Non-Nav:</div>
             <select name="cat_nav_<?php print $rID; ?>" id="cat_nav_<?php print $rID; ?>">
                <option value="0"<?php print !@$rNv || $newRow?' selected':''; ?>>No</option>
                <option value="1"<?php print @$rNv && !$newRow?' selected':''; ?>>Yes</option>
            </select>
		</td>
    	<?php } ?>
        <td align="center" valign="top">
			<div class="fbTitles">Publish:</div>
             <select name="cat_pub_<?php print $rID; ?>" id="cat_pub_<?php print $rID; ?>">
                <option value="1"<?php print @$rPb || $newRow?' selected':''; ?>>Yes</option>
                <option value="0"<?php print !@$rPb && !$newRow?' selected':''; ?>>No</option>
            </select>
		</td>
        <?php if(@$newRow){print '</tr>';}
	break;
}
?>