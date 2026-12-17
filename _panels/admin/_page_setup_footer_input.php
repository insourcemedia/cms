<?php 
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);} #
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}
//process according to route
switch($route){
	case 'display':
		$trID=$rID.rand(1,9999);
		if(@$newRow){print '<tr id="tr'.$trID.'">';} 
		#if(@$newRow){print '<tr>';} ?>
        <td align="center">
            <input type="hidden" class="rowID" name="cat_rID_<?php print $rID; ?>" id="cat_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <img onMouseOver="top.imageSwap('enter','catRemove_<?php print $rID; ?>','navBottom')" onMouseOut="top.imageSwap('leave','catRemove_<?php print $rID; ?>','navBottom')" class="pointer" 
            name='catRemove_<?php print $rID; ?>' id='catRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="catRemoveLine('<?php print $rID; ?>');" />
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
        <td align="left" class="bodyBold" style="color:#41556c;">
			<input type="hidden" name="cat_pID_<?php print $rID; ?>" id="cat_pID_<?php print $rID; ?>" value="<?php print $rPg; ?>" />
            <?php 
			if($rPg=='sitemap'){
				print 'Site Map';
			}else{
				$pRes=processDB('query',"SELECT `id`,`title`,`navTitle` FROM `_page_setup` WHERE `id`='".$rPg."' LIMIT 1");
				if(processDB('rowCt',$pRes)==0){
					print '<span style="color:#cc0000;">-- this page has been deleted --</span>';
				}else{
					$pRow=processDB('assoc',$pRes);
					print $pRow['title'].($pRow['navTitle']&&$pRow['navTitle']!=$pRow['title']?'<div style="font-style:italic;color:#888;">nav title: '.$pRow['navTitle'].'</div>':'');
				}
			}
			?>
        </td>
        <td align="left" class="bodyBold" style="color:#883d1c;"><?php print $rTl?$rTl:'<span style="font-weight:normal;color:#ccc;">--</span>'; ?>
            <input type="hidden" name="cat_title_<?php print $rID; ?>" id="cat_title_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
        </td>
        <td align="left" class="bodyBold" style="color:#883d1c;"><?php print $rMt?$rMt:'<span style="font-weight:normal;color:#ccc;">--</span>'; ?>
            <input type="hidden" name="cat_mobTitle_<?php print $rID; ?>" id="cat_mobTitle_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rMt); ?>" />
        </td>
    	<td align="center" class="bodyBold">
            <a href="javascript:catPropToggle('<?php print $rID; ?>','mob',1);" onmouseover="imageSwap('enter','cat_mob_img_<?php print $rID; ?>');" onmouseout="imageSwap('leave','cat_mob_img_<?php print $rID; ?>');"
            style="text-decoration:none;display:block;min-width:38px;" alt="Publish<br /><span style='font-size:10px;color:#7c7c7c;'>click to toggle</span>" class="qTipDisp"><span 
            id="cat_mob_txt_<?php print $rID; ?>" class="bodySmall<?php print !@$rMb?'Red':'Green'; ?>" 
            style="font-weight:bold;margin-right:5px;"><?php print !@$rMb?'no':'yes'; ?></span><img 
            id="cat_mob_img_<?php print $rID; ?>" src="/_images/shared/icon_reload<?php print !@$rMb?'Red':'Green'; ?>_norm.png" border="0" alt="" /></a>
            <input type="hidden" name="cat_mob_<?php print $rID; ?>" id="cat_mob_<?php print $rID; ?>" value="<?php print $rMb; ?>" />
        </td>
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
            <div class="fbTitles">Page:</div>
            <select name="cat_pID_<?php print $rID; ?>" id="cat_pID_<?php print $rID; ?>">
                <option value=""<?php print !$rPg || $newRow?' selected':''; ?>>-- Select Page --</option>
                <option value="sitemap"<?php print $rPg=='sitemap'?' selected':''; ?>>Site Map</option>
                <?php
				$pDispOrder=$_SESSION['sitePanels']['_page_setup']['assetOps']['listByDispOrder'];
				$pRes=processDB('query',"SELECT `id`,`title`,`navTitle`,`pageOrder`,`homePg` FROM `_page_setup` ORDER BY ".($pDispOrder?"`pageOrder`='STAND ALONE', `pageOrder`+0 ASC, `title`":"`title`")." ASC");
				while($pRow=processDB('assoc',$pRes)){
					print '<option value="'.$pRow['id'].'"'.($rPg && $pRow['id']==$rPg?' selected':'').'>'.($pDispOrder&&!$pRow['homePg']&&$pRow['pageOrder']!='STAND ALONE'?processOrderPos($pRow['pageOrder'],'decode').'. &#x203a; ':'').$pRow['title'].'</option>';
				}
				?>
            </select>
        </td> 
		<td align="left" valign="top">
            <div class="fbTitles">Alternate Title:</div>
            <input type="text"  name="cat_title_<?php print $rID; ?>" id="cat_title_<?php print $rID; ?>" value="<?php print $rTl; ?>" style="width:99%;" />
        	<div style="clear:both;"></div>
        </td> 
		<td align="left" valign="top">
            <div class="fbTitles">Alt Mobile Title:</div>
            <input type="text"  name="cat_mobTitle_<?php print $rID; ?>" id="cat_mobTitle_<?php print $rID; ?>" value="<?php print $rMt; ?>" style="width:99%;" />
        	<div style="clear:both;"></div>
        </td> 
        <td align="center" valign="top">
			<div class="fbTitles">Mobile:</div>
             <select name="cat_mob_<?php print $rID; ?>" id="cat_mob_<?php print $rID; ?>">
                <option value="1"<?php print @$rMb || $newRow?' selected':''; ?>>Yes</option>
                <option value="0"<?php print !@$rMb && !$newRow?' selected':''; ?>>No</option>
            </select>
		</td>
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