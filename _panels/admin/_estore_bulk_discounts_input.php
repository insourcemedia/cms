<?php 
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//route, newRow, rID, rCt, rLn, rQty, rPdc, rSdc
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}
//process according to route
switch($route){
	case 'setup': ob_start(); ?>
     	<!--begin option inputs-->
        
        <tr class="bulk_discount_setup"> 
        <td class="bodyPlain" align="right" valign="top" style="padding-left:12px;white-space:nowrap;text-align:right;">Discount Levels:<br />
        <span style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;">use integers only</span></td>
        <td align="left">
        <div id="bulkInputsDispDiv" style="position:relative;padding-bottom:5px;"><!--this div needed for positioning-->
            <table border="0" cellpadding="0" cellspacing="0" id="bulkTable" class="formTable" style="background:#fff;" width="98%">
               	<tr class="bodyBold tableHeaderAjax">
                    <td align="center" style="width:20px;">Rmv</td>
                    <td align="center" style="width:20px;">Edit</td>
                    <!--<td align="center" style="width:20px;">Order</td>-->
                    <td align="center" style="width:90px;">Item&nbsp;Quantity</td>
                    <?php if($_SESSION['masterPrefs']['bulkCostDiscounts']){ ?><td align="center" style="width:90px;">Cost&nbsp;Discount&nbsp;%</td><?php } ?>
                    <?php if($_SESSION['masterPrefs']['bulkShippingDiscounts']){ ?><td align="center" style="width:90px;">Ship&nbsp;Discount&nbsp;%</td><?php } ?>
                	</tr>
                 <!--form input lines will be added here-->
                <?php
				#print dbFieldSetup(array('title'=>'Number of Eligible Items','DBcol'=>'itemCt','size'=>5,'isInt'=>1,'validate'=>1));
				#if($_SESSION['masterPrefs']['bulkCostDiscounts']){print dbFieldSetup(array('title'=>'Cost Discount %','note'=>"whole numbers only&nbsp;<br />don't include %",'DBcol'=>'costDiscount','size'=>5,'isInt'=>1,'validate'=>1));}
				if($recordID && @$row["bulkArray"] && $row["bulkArray"]!='a:0:{}'){
                    $bulkOpts=unserialize($row["bulkArray"],['allowed_classes'=>false]);
                    $rCt=count($bulkOpts);
                    $newRow=1;
                    $route='display';
                    $rLn=0;
                    foreach($bulkOpts as $item){
                        $rID=$item['rID'];
                        $rLn++; #$rLn=$item['order'];
                        $rQty=$item['qty'];
                        $rPdc=$item['pDisc'];
                        $rSdc=$item['sDisc'];
                        include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_bulk_discounts_input.php");
                    }
                }
                ?>
            </table>
            <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="" width="98%">
                <tr>
                <td align="center"><div style="padding:2px 9px 2px 9px;white-space:nowrap;">
                <a href="javascript:void(0);" onclick="bulkAddLine(1);" style="font-size:12px;"><img 
                id='msgEdit_bulk' name='msgEdit_bulk' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; Add New Discount Level</a></div></td>
                </tr>
            </table>
        </div>
        <div style="clear:both;"></div>
        <script type="text/javascript" src="/_js/estoreBulkDiscounts.js"></script>
        <script type="text/javascript">
            //setup array of input elements for this item
            bulkCkInputs=[['rQty','qty'],['rPdc','pDisc'],['rSdc','sDisc']];
            bulkSetupScript="_estore_bulk_discounts_input.php";
        </script>
        
        </td></tr>
        
        <!--end option inputs-->
        <?php $bulkSetupHTML=ob_get_clean(); print $bulkSetupHTML;
	break;
	case 'display':
		if(@$newRow){print '<tr>';} ?>
        <td align="center">
            <input type="hidden" class="rowID" name="bulk_rID_<?php print $rID; ?>" id="bulk_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <!--<input type="hidden" class="rowID" name="bulk_oldOrder_<?php print $rID; ?>" id="bulk_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />-->
            <img onmouseover="opener.imageSwap('enter','bulkRemove_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','bulkRemove_<?php print $rID; ?>','popWin')" class="pointer" 
            name='bulkRemove_<?php print $rID; ?>' id='bulkRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="bulkRemoveLine('<?php print $rID; ?>',1);" />
        </td>
        <td align="center">
            <img onmouseover="opener.imageSwap('enter','bulkEdit_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','bulkEdit_<?php print $rID; ?>','popWin')" class="pointer" 
            name='bulkEdit_<?php print $rID; ?>' id='bulkEdit_<?php print $rID; ?>' src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="bulkEditLine('<?php print $rID; ?>',1,0);" />
        </td>
        <!--<td align="center">
            <select class="orderSelect" name="bulk_order_<?php print $rID; ?>" id="bulk_order_<?php print $rID; ?>" onchange="bulkChangeOrder('<?php print $rID; ?>');">
                <?php #if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>-->
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rQty.' item'.($rQty!=1?'s':''); ?>
            <input type="hidden" name="bulk_qty_<?php print $rID; ?>" id="bulk_qty_<?php print $rID; ?>" value="<?php print $rQty; ?>" />
        </td>
        <?php if($_SESSION['masterPrefs']['bulkCostDiscounts']){ ?><td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rPdc.'% Discount'; ?>
            <input type="hidden" name="bulk_pDisc_<?php print $rID; ?>" id="bulk_pDisc_<?php print $rID; ?>" value="<?php print $rPdc; ?>" />
        </td><?php } ?>
        <?php if($_SESSION['masterPrefs']['bulkShippingDiscounts']){ ?><td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rSdc.'% Discount'; ?>
            <input type="hidden" name="bulk_sDisc_<?php print $rID; ?>" id="bulk_sDisc_<?php print $rID; ?>" value="<?php print $rSdc; ?>" />
        </td><?php } ?>
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
			<input type="hidden" class="rowID" name="bulk_rID_<?php print $rID; ?>" id="bulk_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <!--<input type="hidden" class="rowID" name="bulk_oldOrder_<?php print $rID; ?>" id="bulk_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />-->
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="bulkSaveEditLine('<?php print $rID; ?>',1,0);"><img 
			id='bulkSave_<?php print $rID; ?>' name='bulkSave_<?php print $rID; ?>' src="/_images/shared/icon_checkGreen.gif" border="0" alt="" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<?php #if(!@$newRow){ ?>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="bulkCancelEditLine('<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id='bulkCancel_<?php print $rID; ?>' name='bulkCancel_<?php print $rID; ?>' src="/_images/shared/icon_closeThin.gif" border="0" alt="" />&nbsp;Cancel</a></div>
			<?php #} ?>
		</td>
		<!--<td align="center" valign="top">
			<div class="fbTitles">Order:</div>
			<select class="orderSelect" name="bulk_order_<?php print $rID; ?>" id="bulk_order_<?php print $rID; ?>" onchange="bulkChangeOrder('<?php print $rID; ?>');">
				<?php #if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>-->
       	<td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_qty_caption">Item Quantity:</div>
			<input type="text"  name="bulk_qty_<?php print $rID; ?>" id="bulk_qty_<?php print $rID; ?>" value="<?php print $rQty; ?>" style="width:90px;" />
		</td>
        <?php if($_SESSION['masterPrefs']['bulkCostDiscounts']){ ?><td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_pDisc_caption">Cost Discount %:</div>
			<input type="text"  name="bulk_pDisc_<?php print $rID; ?>" id="bulk_pDisc_<?php print $rID; ?>" value="<?php print $rPdc; ?>" style="width:90px;" />
		</td><?php } ?>
        <?php if($_SESSION['masterPrefs']['bulkShippingDiscounts']){ ?><td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_sDisc_caption">Ship Discount %:</div>
			<input type="text"  name="bulk_sDisc_<?php print $rID; ?>" id="bulk_sDisc_<?php print $rID; ?>" value="<?php print $rSdc; ?>" style="width:90px;" />
		</td><?php } ?>
        <?php if(@$newRow){print '</tr>';}
	break;
}

















?>