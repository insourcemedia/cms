<?php 
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
	//route, newRow, rID, rCt, rLn, rNm, rSw, rBk, rRn, rHd
	#foreach($_REQUEST as $key => $val){eval("\$".$key."=@checkSlashes(\$_REQUEST['".$key."'],0,0,0,0,1,0);\$GLOBALS['".$key."']=\$".$key.";/*error_log('".$key."='.\$".$key.");*/");}
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
	#require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/data_arrays.php"); 
	$curPanel=$_SESSION['curPanel'];
}
$multiSubCats=$_SESSION['sitePanels'][$curPanel]['multiSubCats'];
$subcatTypeTitle=$_SESSION['sitePanels'][$curPanel]['subcatTypeTitleExact']?$_SESSION['sitePanels'][$curPanel]['subcatTypeTitleExact']:
($_SESSION['sitePanels'][$curPanel]['subcatTypeTitle']?$_SESSION['sitePanels'][$curPanel]['subcatTypeTitle']:'Subcategory').' Title';
$subcatLink=$_SESSION['sitePanels'][$curPanel]['subcatLink']; #error_log('subcatLink='.$subcatLink);
$showSubcatLink=!$subcatLink?0:($subcatLink==1?'/':($subcatLink=='curPanel'?'/'.$curPanel.'/':$subcatLink)); #error_log('showSubcatLink='.$showSubcatLink);
$subcatItemsTitle=$_SESSION['sitePanels'][$curPanel]['subcatItemsTitle']?$_SESSION['sitePanels'][$curPanel]['subcatItemsTitle']:'Items';
$relatedItemsOpt=$_SESSION['masterPrefs']['relatedItems']??0;
$relatedItemsOptDefNo=$_SESSION['sitePanels'][$curPanel]['relatedItemsDefNo']??0;
$hideSubcatGroupsOpt=$_SESSION['masterPrefs']['hideSubcatGroupsOpt'];
$hideItemCount=$_SESSION['sitePanels'][$curPanel]['hideSubcatItemCount']??0;
 //set the option prefix variable for use below to make sure operation functions always target this table and its inputs
$optPfx='subcat';
$optDoc='_category_sub_input.php';
//process according to route
switch($route){
	case 'setup': ob_start(); 
		?>
        <!--<table class="divTableAjaxInnerBkgd" style="width:100%;">-->
        <input type="hidden" name="<?php print $optPfx; ?>_optPfx" id="<?php print $optPfx; ?>_optPfx" value="<?php print $optPfx; ?>" />
        <input type="hidden" name="<?php print $optPfx; ?>_deleted" id="<?php print $optPfx; ?>_deleted" value="" />
        <table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td>
            <div id="<?php print $optPfx; ?>InputsDispDiv" style="position:relative;"><!--this div needed for positioning-->
                <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:100%;">
                    <tr class="tableHeaderAjax">
                    <td class="bodyBold" align="center" width="5%">Delete</td>
                    <td class="bodyBold" align="center" width="5%">Edit</td>
                    <td class="bodyBold" align="center" width="5%">Order</td>
                    <td class="bodyBold" align="left" width="40%" style="white-space:nowrap;"><?php print $subcatTypeTitle; ?></td>
                    <?php if($relatedItemsOpt){ ?>
                   		<td class="bodyBold" align="center" width="5%">Relate&nbsp;Items&nbsp;on<br />Same&nbsp;Text&nbsp;Only</td>
                    <?php } ?>
                    <?php if($hideSubcatGroupsOpt){ ?>
                   		<td class="bodyBold" align="center" width="5%">Hide&nbsp;Subcat<br />Store&nbsp;Filter</td>
                    <?php } if(empty($hideItemCount)){ ?>
                    <td class="bodyBold" align="center" width="5%">Items</td>
                    <?php } if($showSubcatLink){ ?>
                    	<td class="bodyBold" align="center" width="10%"><?php print $_SESSION['sitePanels'][$curPanel]['subcatLinkTitle']?$_SESSION['sitePanels'][$curPanel]['subcatLinkTitle']:'URL'; ?></td>
					<?php } ?>
                    <td class="bodyBold" align="left" width="5%">Published</td>
                    </tr>
                    <!--subscategory lines will be added here-->
                    <?php
					$cRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".($categorized?$categorized:$curPanel).'_'.$optPfx."' ORDER BY `dispOrder`+0 ASC");
					$rCt=processDB('rowCt',$cRes);
					$newRow=1;
					$route='display';
					while($cRow=processDB('assoc',$cRes)){
						$rID=$cRow['id']; 
						$rLn=$cRow['dispOrder'];
						$rSp=$cRow['dispOrder'];
						$rPb=$cRow['approved'];
						$rTl=$cRow['title'];
						$rRl=$cRow['toggle'];
						$rHd=$cRow['toggle2'];
                  $rIt=0;
                  if(empty($hideItemCount)){
                     $assocQuery="SELECT `id` FROM `".$curPanel."` WHERE ".($multiSubCats?"`subcategory`='".$rID."' OR `subcategory` LIKE '%|".$rID."' OR `subcategory` LIKE '%|".$rID."~%'":"`subcat_".$rID."`!=''");#error_log($assocQuery);
                     $rIt=processDB('queryRowCt',$assocQuery); #error_log('rID: '.$rID.', rIt: '.$rIt);
						}
						include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc);
					} ?>
                </table>
            </div>
             <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:100%;">
                <tr>
                <td align="center"><div style="padding:3px 0px 4px 0px;white-space:nowrap;"><a href="javascript:void(0);" onclick="optAddLine('<?php print $optPfx; ?>',1);" style="font-size:12px;"><img 
                id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; Add <?php 
                print $_SESSION['sitePanels'][$curPanel]['subcatAddBtnTitle']?$_SESSION['sitePanels'][$curPanel]['subcatAddBtnTitle']:$subcatTypeTitle; 
                ?></a>&nbsp;&nbsp;<span style="font-weight:bold;">|</span>&nbsp;&nbsp;<span id="<?php print $optPfx; ?>SaveBtn"><a 
                href="javascript:void(0);" onclick="optSaveChanges('<?php print $optPfx; ?>');" style="font-size:12px;"><img src="/_images/shared/icon_checkLg.png" border="0" alt="" />&nbsp; Save Changes</a></span>&nbsp;&nbsp;<span 
                style="font-weight:bold;">|</span>&nbsp;&nbsp;<a href="javascript:void(0);" onclick="top.refreshPanel();" style="font-size:12px;"><img 
                src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp; Cancel Changes</a></span></div></td>
                </tr>
            </table>
        </td></tr></table>
        <!--<script type="text/javascript" src="/_js/sharedTableBuilderOpts.js"></script> - included in record_pop.php-->
        <script type="text/javascript">
            optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
                [['rTl','title'],['rPb','pub'],['rIt','items']<?php if($relatedItemsOpt){ ?>,['rRl','relMatch']<?php } ?><?php if($hideSubcatGroupsOpt){ ?>,['rHd','hide']<?php } ?>], //content inputs array
                [/*'image','thumb'*/], //file inputs array
                '<?php print $optDoc; ?>', //processing script
                1, //whether or not we're auto scrolling the page when new lines are added
                0, //whether or not we're SKIPPING confirming item deletion
                0 //whether or not we're using return key for add-new-line functionality
            );
        </script>
        <?php $optSetupHTML=ob_get_clean(); print $optSetupHTML;
	break;
	case 'display':
		if(@$newRow){print '<tr>';} ?>
        <td align="center"<?php if($rIt>0){print 'class="crosshatchBkgd"';} ?>>
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_oldOrder_'.$rID; ?>" id="<?php print $optPfx.'_oldOrder_'.$rID; ?>" value="<?php print $rSp; ?>" />
            <?php if($rIt>0){ ?>
            <img src="/_images/shared/icon_removeLg_dead.png" alt="delete" onclick="alert('You cannot delete a category that has items assigned to it.');" />
            <?php }else{ ?>
            <img onmouseover="top.imageSwap('enter','<?php print $optPfx.'Remove_'.$rID; ?>','navBottom')" onmouseout="top.imageSwap('leave','<?php print $optPfx.'Remove_'.$rID; ?>','navBottom')" class="pointer" 
            name="<?php print $optPfx.'Remove_'.$rID; ?>" id="<?php print $optPfx.'Remove_'.$rID; ?>" src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="optRemoveLine('<?php print $optPfx; ?>','<?php print $rID; ?>');" />
            <?php } ?>
        </td>
        <td align="center">
            <img onmouseover="top.imageSwap('enter','<?php print $optPfx.'Edit_'.$rID; ?>','navBottom')" onmouseout="top.imageSwap('leave','<?php print $optPfx.'Edit_'.$rID; ?>','navBottom')" class="pointer" 
            name="<?php print $optPfx.'Edit_'.$rID; ?>" id="<?php print $optPfx.'Edit_'.$rID; ?>" src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="optEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);" />
        </td>
        <td align="center">
            <select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
                <?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rTl; ?>
            <input type="hidden" name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
        </td>
        <?php if($relatedItemsOpt){ ?>
        <td align="center" class="bodyPlain" style="color:#41556c;">
            <a href="javascript:optPropToggle('<?php print $optPfx; ?>','<?php print $rID; ?>','relMatch',0);" onmouseover="imageSwap('enter','<?php print $optPfx; ?>_relMatch_img_<?php print $rID; ?>');" 
            onmouseout="imageSwap('leave','<?php print $optPfx.'_relMatch_img_'.$rID; ?>');"
            style="text-decoration:none;display:block;min-width:38px;" alt="<span style='font-size:10px;color:#7c7c7c;'>click to toggle</span>" class="qTipDisp"><span 
            id="<?php print $optPfx.'_relMatch_txt_'.$rID; ?>" class="bodySmall<?php print @$rRl?'Red':'Green'; ?>" 
            style="font-weight:bold;margin-right:5px;"><?php print !@$rRl?'no':'yes'; ?></span><img 
            id="<?php print $optPfx.'_relMatch_img_'.$rID; ?>" src="/_images/shared/icon_reload<?php print @$rRl?'Red':'Green'; ?>_norm.png" border="0" alt="" /></a>
            <input type="hidden" name="<?php print $optPfx.'_relMatch_'.$rID; ?>" id="<?php print $optPfx.'_relMatch_'.$rID; ?>" value="<?php print $rRl; ?>" />
        </td>
        <?php } if($hideSubcatGroupsOpt){ ?>
        <td align="center" class="bodyPlain" style="color:#41556c;">
            <a href="javascript:optPropToggle('<?php print $optPfx; ?>','<?php print $rID; ?>','hide',0);" onmouseover="imageSwap('enter','<?php print $optPfx; ?>_hide_img_<?php print $rID; ?>');" 
            onmouseout="imageSwap('leave','<?php print $optPfx.'_hide_img_'.$rID; ?>');"
            style="text-decoration:none;display:block;min-width:38px;" alt="<span style='font-size:10px;color:#7c7c7c;'>click to toggle</span>" class="qTipDisp"><span 
            id="<?php print $optPfx.'_hide_txt_'.$rID; ?>" class="bodySmall<?php print @$rHd?'Red':'Green'; ?>" 
            style="font-weight:bold;margin-right:5px;"><?php print !@$rHd?'no':'yes'; ?></span><img 
            id="<?php print $optPfx.'_hide_img_'.$rID; ?>" src="/_images/shared/icon_reload<?php print @$rHd?'Red':'Green'; ?>_norm.png" border="0" alt="" /></a>
            <input type="hidden" name="<?php print $optPfx.'_hide_'.$rID; ?>" id="<?php print $optPfx.'_hide_'.$rID; ?>" value="<?php print $rHd; ?>" />
        </td>
        <?php } if(empty($hideItemCount)){ ?>
        <td align="center" class="bodyBold"><?php print '<span style="color:#'.($rIt==0?'990000':'0b4806').';">'.$rIt.'</span>'; 
			if($rIt>0){ ?><a href="javascript:<?php print $multiSubCats?"$('#filter__subcategory').val('".$rID."');":"$('#filter__subcat_".$rID."').val('__hasContent__');"; ?>top.filterRecords('navBottom');"
            alt="<span style='font-size:11px;color:#7c7c7c;'>Show<br /><?php print $subcatItemsTitle; ?></span>" class="qTipDisp"><img 
        	src="/_images/shared/_magnifier1.png" border="0" alt="" style="margin-left:4px;width:12px;height:12px;position:relative;top:2px;" /></a><?php } 
			/*if($rIt>0 && $subcatReset && strpos($rID,'new_')===false){ ?>
			<a href="javascript:void(0);" onclick="subcategoryAssocReset(<?php print $rID; ?>);" id="subcatReset<?php print $rID; ?>" style="display:block;margin-top:4px;font-weight:normal;border-top:1px dashed #dedede;padding-top:4px;"><!--<img 
            src="/_images/shared/icon_remove_norm.gif" style="position:relative;margin-right:5px;top:1px;width:9px;height:9px;" />--><?php print $subcatReset!=1?$subcatReset:'reset'; ?><!--clear--></a>
			<?php }*/ ?>
            <input type="hidden" name="<?php print $optPfx.'_items_'.$rID; ?>" id="<?php print $optPfx.'_items_'.$rID; ?>" value="<?php print $rIt; ?>" />
        </td>
        <?php } if($showSubcatLink){ ?>
        <td align="center" class="bodyPlain" style="color:#41556c;">
        	<?php
			### THIS LINK SETUP IS ALSO USED IN shared_lib.php SITEMAP SETUP SCRIPT ###
			$cLink=$subcatEncLink?urlencode(base64_encode($rTl)):urlPrepString($rTl);
			$cLink=siteHostURL().$showSubcatLink.$cLink.$subcatLinkSuffix;
			$data='<a href="'.$cLink.'" target="_blank" style="text-decoration:underline;">'.$cLink.'</a>';
			print createCollapsingDiv($data,0,1);
			?>
       	 	<input type="hidden" name="<?php print $optPfx.'_lnk_'.$rID; ?>" id="<?php print $optPfx.'_lnk_'.$rID; ?>" value="1" />
        </td>
        <?php } ?>
    	<td align="center" class="bodyBold">
            <a href="javascript:optPropToggle('<?php print $optPfx; ?>','<?php print $rID; ?>','pub',1);" onmouseover="imageSwap('enter','<?php print $optPfx; ?>_pub_img_<?php print $rID; ?>');" 
            onmouseout="imageSwap('leave','<?php print $optPfx.'_pub_img_'.$rID; ?>');"
            style="text-decoration:none;display:block;min-width:38px;" alt="Publish<br /><span style='font-size:10px;color:#7c7c7c;'>click to toggle</span>" class="qTipDisp"><span 
            id="<?php print $optPfx.'_pub_txt_'.$rID; ?>" class="bodySmall<?php print !@$rPb?'Red':'Green'; ?>" 
            style="font-weight:bold;margin-right:5px;"><?php print !@$rPb?'no':'yes'; ?></span><img 
            id="<?php print $optPfx.'_pub_img_'.$rID; ?>" src="/_images/shared/icon_reload<?php print !@$rPb?'Red':'Green'; ?>_norm.png" border="0" alt="" /></a>
            <input type="hidden" name="<?php print $optPfx.'_pub_'.$rID; ?>" id="<?php print $optPfx.'_pub_'.$rID; ?>" value="<?php print $rPb; ?>" />
        </td>
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
			<input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_oldOrder_'.$rID; ?>" id="<?php print $optPfx.'_oldOrder_'.$rID; ?>" value="<?php print $rSp; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="optSaveEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);"><img 
			id="<?php print $optPfx.'Save_'.$rID; ?>" src="/_images/shared/icon_checkGreen.gif" border="0" alt="save" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="optCancelEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id="<?php print $optPfx.'Cancel_'.$rID; ?>" src="/_images/shared/icon_closeThin.gif" border="0" alt="cancel" />&nbsp;Cancel</a></div>
		</td>
		<td align="center" valign="top">
			<div class="fbTitles">Order:</div>
			<select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
				<?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
       	<td align="left" valign="top">
			<div class="fbTitles <?php print $rID; ?>_title_caption"><?php print $subcatTypeTitle; ?><!-- Title-->:</div>
			<input type="text" class="returnAddLine" name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" value="<?php print $rTl; ?>" style="width:100%;" />
		</td>
        <?php if($relatedItemsOpt){ 
         $yesSel=!empty($rRl)||($newRow && empty($relatedItemsOptDefNo))?1:0;
         ?>
       	<td align="center" valign="top">
			<div class="fbTitles <?php print $rID; ?>_title_caption">Restrict Related:</div>
             <select name="<?php print $optPfx.'_relMatch_'.$rID; ?>" id="<?php print $optPfx.'_relMatch_'.$rID; ?>">
                <option value="1"<?php print $yesSel?' selected':''; ?>>Yes</option>
                <option value="0"<?php print !$yesSel?' selected':''; ?>>No</option>
            </select>
		</td>
        <?php } if($hideSubcatGroupsOpt){ ?>
       	<td align="center" valign="top">
			<div class="fbTitles <?php print $rID; ?>_title_caption">Hide Filter:</div>
             <select name="<?php print $optPfx.'_hide_'.$rID; ?>" id="<?php print $optPfx.'_hide_'.$rID; ?>">
                <option value="1"<?php print @$rHd || $newRow?' selected':''; ?>>Yes</option>
                <option value="0"<?php print !@$rHd && !$newRow?' selected':''; ?>>No</option>
            </select>
		</td>
        <?php } if(empty($hideItemCount)){ ?>
        <td align="center" valign="top" class="bodyBold">
			<div class="fbTitles"><?php print $subcatItemsTitle; ?>:</div><?php print '<span style="color:#'.($rIt>0?'0b4806':'990000').';">'.($rIt?$rIt:0).'</span>'; #} ?>
        	<input type="hidden" name="<?php print $optPfx.'_items_'.$rID; ?>" id="<?php print $optPfx.'_items_'.$rID; ?>" value="<?php print $rIt?$rIt:0; ?>" />
        </td>
        <?php } if($showSubcatLink){ ?>
		<td align="center" valign="top">
        	<div class="fbTitles">URL:</div>
            <?php
			if($rTl){
				$cLink=$subcatEncLink?urlencode(base64_encode($rTl)):urlPrepString($rTl);
				$cLink=siteHostURL().$showSubcatLink.$cLink.$subcatLinkSuffix;
				$data='<a href="'.$cLink.'" target="_blank" style="text-decoration:underline;">'.$cLink.'</a>';
				print createCollapsingDiv($data,0,1);
			}else{
				print '--';
			}
			?>
       	</td>
        <?php } ?>
        <td align="center" valign="top">
			<div class="fbTitles">Publish:</div>
             <select name="<?php print $optPfx.'_pub_'.$rID; ?>" id="<?php print $optPfx.'_pub_'.$rID; ?>">
                <option value="1"<?php print @$rPb || $newRow?' selected':''; ?>>Yes</option>
                <option value="0"<?php print !@$rPb && !$newRow?' selected':''; ?>>No</option>
            </select>
		</td>
        <?php if(@$newRow){print '</tr>';}
	break;
}

















?>