<?php 

//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_input_prep.php'); 
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_display_prep.php'); 
	//route, newRow, rID, rCt, rLn, rTl, rIn, rIa, rVp, rVd ,rNm, rSc
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}

//setup variables for use below
$optPfx='inv';
$optDivWidth=620;
$optDoc='_estore_item_options_input.php';
$optCol=$relContColumn?$relContColumn:'invArray';
$optTitle=$relContTitle?$relContTitle:'Individual Option Details';
$optAddTitle=$relContAddTitle?$relContAddTitle:'Add New Option';
#$optSkipDiv=$relContSkipDiv?$relContSkipDiv:0; used in other gallery style setups, not used here
$optTblColCt=$relContTblColCt?$relContTblColCt:3; //setting this to 3 columns pushes any other inputs to the correct left align
$optImgDir=$relContImgDir?$relContImgDir:$_SESSION['curPanel'].'_'.$optPfx.'_content';
$optUpdateInventory=!$_SESSION['masterPrefs']['trackInventory']||$relNoInventory?0:1;

$showSaleCatPerOpt=$_SESSION['masterPrefs']['showSaleCatPerOpt'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']?1:0;
$showOutOfStockOpt=!$_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['showInOrOutOfStock']?1:0; //1-18-22 DOGBONE
$caShipCk=!$_SESSION['masterPrefs']['noShippingOpts'] && !$_SESSION['masterPrefs']['noShip'] && ($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping'])?1:0;
$showNoCanadaOpt=($caShipCk && $_SESSION['masterPrefs']['canadaShippingExcludePerSku']) || ($_SESSION['masterPrefs']['canadaContentByIP'])?1:0; //9-29-23 & 7-11-24 HODAG
$showCanadaInventory=($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['canadaSeparateInventory']?1:0; //9-29-23 HODAG
$canadaInvOnly=$_SESSION['userProfile']['canadaAdmin']?1:0; //HODAG
$opDefImg=empty($_SESSION['masterPrefs']['singleImageOnly']) && empty($_SESSION['sitePanels']['_estore_items']['imageAssocOpts'])?1:0; //9-27-25 MOORE
#error_log('canadaInvOnly: '.$canadaInvOnly);

//process according to route
switch($route){
    case 'process': 
        //process option inputs
        $invTotal=0; $invMax=0; $invCanadaTotal=0;
        $GLOBALS['db__'.$optCol]=array();
        $GLOBALS['type__'.$optCol]="TEXT";
        //cycle through all variables looking for form input groups
        foreach($GLOBALS as $curName => $curContent){
            if(strpos($curName,$optPfx.'_rID_')===0){
                $addOpt=1;
                //get the ID value for this group
                $rID=strip_tags($curContent);
                $oID=strip_tags($GLOBALS[$optPfx.'_order_'.$rID]);
                //remove extra spaces and do NOT allow single or double quotes since the option names are used in javascript strings & variables 
                //if this processing results in an empty string OR the title is already used by another option, DO NOT add this option ($addOpt==0)
                $oTitle=checkSlashes($GLOBALS[$optPfx.'_title_'.$rID],0,0,0,0,1,1); $oTitle=$oTitle?trim(alphaNumOnly($oTitle,"\/\:\.\-\_")):''; if(!$oTitle){$addOpt=0;}
                $oPrice=checkSlashes($GLOBALS[$optPfx.'_price_'.$rID],0,0,0,0,1,1); $oPrice=$oPrice?number_format($oPrice,2,'.',''):''; if(floatval($oPrice)<=0){$oPrice='';}
                $oColor=checkSlashes($GLOBALS[$optPfx.'_color_'.$rID],0,0,0,0,1,1); $oColor=$oColor?trim($oColor):'';
                $oWeight=checkSlashes($GLOBALS[$optPfx.'_weight_'.$rID],0,0,0,0,1,1); $oWeight=$oWeight?(strpos($oWeight,'.')!==false?number_format(trim($oWeight),1,'.',''):intval(trim($oWeight))):'';
                $oInvAlt=checkSlashes($GLOBALS[$optPfx.'_invAlt_'.$rID],0,0,0,0,1,1); $oInvAlt=$oInvAlt?intval($oInvAlt):0;
                $oInv=checkSlashes($GLOBALS[$optPfx.'_inventory_'.$rID],0,0,0,0,1,1); $oInv=$oInv?intval($oInv):0; 
                $itemNum=checkSlashes($GLOBALS[$optPfx.'_itemNum_'.$rID],0,0,0,0,1,1); $itemNum=$itemNum?trim($itemNum):($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']?createID(10,1):'');
                $itemUPC=checkSlashes($GLOBALS[$optPfx.'_itemUPC_'.$rID],0,0,0,0,1,1); $itemUPC=$itemUPC?trim($itemUPC):'';#UPCs SHOULD NOT BE GENERATED ($_SESSION['masterPrefs']['itemUPCs'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']?createID(10,1):'');
                $noStock=checkSlashes($GLOBALS[$optPfx.'_noStock_'.$rID],0,0,0,0,1,1); $noStock=$noStock?intval($noStock):0;
                $noCanada=checkSlashes($GLOBALS[$optPfx.'_noCanada_'.$rID],0,0,0,0,1,1); $noCanada=$noCanada?intval($noCanada):0;
                $invCanada=checkSlashes($GLOBALS[$optPfx.'_invCanada_'.$rID],0,0,0,0,1,1); $invCanada=$invCanada?intval($invCanada):0;
                $streamDays=checkSlashes($GLOBALS[$optPfx.'_streamDays_'.$rID],0,0,0,0,1,1); $streamDays=$streamDays?intval($streamDays):0;
                $defImage=checkSlashes($GLOBALS[$optPfx.'_defImage_'.$rID],0,0,0,0,1,1); $defImage=$defImage?intval($defImage):0;
                //update the total inventory count with the current option inventory and update the individual item max inventory to reflect the single highest item inventory count
                $invTotal+=$oInv; if($oInv > $invMax){$invMax=$oInv;} 
                $invCanadaTotal+=$invCanada; //HODAG also update canada inventory if available
                if($addOpt){
                    //save all inputs for this option
                    $GLOBALS['db__'.$optCol][$oID.'_']=array(
                    #$GLOBALS['db__'.$optCol][$oID.'|'.$oTitle]=array(
                        'rID'=>$rID,
                        'order'=>checkSlashes($GLOBALS[$optPfx.'_order_'.$rID],0,0,0,0,1,1),
                        'itemNum'=>$itemNum,
                        'itemUPC'=>$itemUPC,
                        'title'=>$oTitle,
                        'color'=>$oColor, //added 10-14-20 for HODAG
                        'weight'=>$oWeight, //added 9-2-21 for DBH
                        'inventory'=>$oInv,
                        'invAlt'=>$oInvAlt,
                        'price'=>$oPrice,
                        'dir'=>checkSlashes($GLOBALS[$optPfx.'_dir_'.$rID],0,0,0,0,1,1),
                        'saleCat'=>checkSlashes($GLOBALS[$optPfx.'_saleCat_'.$rID],0,0,0,0,1,1),
                        'noStock'=>$noStock,
                        'noCanada'=>$noCanada,
                        'invCanada'=>$invCanada,
                        'streamDays'=>$streamDays,
                        'defImage'=>$defImage
                    );
                }
            }
        }
        //finally, sort and serialize the galleryData for database insertion
        ksort($GLOBALS['db__'.$optCol],SORT_NUMERIC);
        //now that the correct order is established, since we need to reference the options by name, replace the numeric keys with the option title
        //ALSO, since option names are now the array keys, there is no risk of duplicate option names - any duplicate will be overwritted when populating the array
        $kInvArray=array(); foreach($GLOBALS['db__'.$optCol] as $k => $v){$kInvArray[$v['title']]=$v;}
        $GLOBALS['db__'.$optCol]=serialize($kInvArray);
        //update total inventory
        if($optUpdateInventory){
            $GLOBALS['db__inventory']=$invTotal;
            if($showCanadaInventory){$GLOBALS['db__invCanada']=$invCanadaTotal;}
        }
    break;
	case 'setup': ob_start(); ?>
        <!--begin image inputs-->
        <tr id="tr_invArray" class="<?php if(!$_SESSION['masterPrefs']['itemMultiOptionsAll']){ ?>tr_physical tr_donation tr_multi_type<?php }else{ ?>tr_all<?php } //2-4-25 SMEI ?> tr_multiple tr_canadaAdmin">
        <td align="middle" valign="top" style="padding-bottom:9px;" colspan="<?php print $optTblColCt; ?>">
        <table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tr><td><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
            <tr><td class="bodyBold divTableAjaxBkgd" align="center" style="padding-top:9px;padding-bottom:6px;border-top:1px solid rgb(180,180,180);">Individual Option Details</td></tr>
            <tr>
            <td class="bodyPlain divTableAjaxBkgd" align="center">
            <table class="divTableAjaxInnerBkgd">
                <tr><td style="padding:0px;">
            
                <div id="<?php print $optPfx; ?>InputsDispDiv" style="position:relative;min-width:<?php print $optDivWidth; ?>px;margin:0px 10px;"><!--this div needed for positioning-->
                    <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;" width="100%">
                        <tr class="bodyBold tableHeaderAjax">
                            <td align="center" style="width:20px;<?php if($canadaInvOnly){print 'display:none;';} ?>">Rmv</td>
                            <td align="center" style="width:20px;">Edit</td>
                            <td align="center" style="width:20px;<?php if($canadaInvOnly){print 'display:none;';} ?>">Order</td>
                            <?php if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']){ ?><td align="center" style="width:80px;">Item&nbsp;#</td><?php } ?>
                            <?php if($_SESSION['masterPrefs']['itemUPCs'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']){ ?><td align="center" style="width:80px;">UPC&nbsp;#</td><?php } ?>
                            <td align="center" style="width:120px;">Option&nbsp;Title</td>
                            <?php if($_SESSION['masterPrefs']['itemMultiOptionColors']){ ?><td align="center" style="width:80px;" class="multiOptColorTD">Color&nbsp;#</td><?php } #color options added 10-14-20 for HODAG ?>
                            <?php if($_SESSION['masterPrefs']['itemMultiOptionWeights']){ ?><td align="center" style="width:80px;" class="multiOptWeightTD">Alt&nbsp;Weight</td><?php } #weight options added 9-2-21 for DBH ?>
                            <?php if($_SESSION['masterPrefs']['trackInventory']){ ?><td align="center" style="width:20px;<?php if($canadaInvOnly){print 'display:none;';} ?>" class="multiOptInvTitle multiOptInvTD">Inventory</td><?php } ?>
                            <?php if($showCanadaInventory){ ?><td align="center" style="width:40px;">Canada Inventory</td><?php } ?>
                            <?php if($_SESSION['masterPrefs']['trackAltInventory']){ //setup for zubaz.com kitted vs non-kitted inventory
                            ?><td align="center" style="width:20px;"><?php print $_SESSION['masterPrefs']['trackAltInventory']!=1?$_SESSION['masterPrefs']['trackAltInventory']:'Alt Inventory'; ?></td><?php } ?>
                            <?php if($_SESSION['masterPrefs']['itemMultiOptionsAll']){ ?><td align="center" style="width:80px;" class="multiOptStreamTD">Stream&nbsp;Days</td><?php } #streaming days added 2-4-25 SMEI ?>
                            <td align="center" style="width:140px;<?php if($canadaInvOnly){print 'display:none;';} ?>">Price&nbsp;Variant</td>
                            <?php if($showSaleCatPerOpt){ ?><td align="center" style="width:90px;">Sale Area<div style="font-size:10px;color:#666;">show&nbsp;alone</div></td><?php } ?>
                            <?php if($showOutOfStockOpt){ ?><td align="center" style="width:40px;">Out&nbsp;of Stock</td><?php } ?>
                            <?php if($showNoCanadaOpt){ ?><td align="center" style="width:40px;">Canada Exempt</td><?php } ?>
                            <?php if($opDefImg){ ?><td align="center" style="width:80px;">Default<br />Image</td><?php } #defImage added 9-27-25 MOORE ?>
                        </tr>
                        <!--form input lines will be added here-->
                        <?php
                        if($recordID && @$row[$optCol] && $row[$optCol]!='a:0:{}'){
                            $invOpts=unserialize($row[$optCol],['allowed_classes'=>false]);
                            $rCt=count($invOpts);
                            $newRow=1;
                            $route='display';
                            $rLn=0;
                            foreach($invOpts as $item){
                                $rID=$item['rID'];
                                $rLn++; #$rLn=$item['order'];
                                $rNm=$item['itemNum'];
                                $rUp=$item['itemUPC'];
                                $rCl=$item['color'];
                                $rWt=$item['weight'];
                                $rTl=$item['title'];
                                $rIn=$item['inventory'];
                                $rIa=$item['invAlt'];
                                $rVp=$item['price'];
                                $rVd=$item['dir'];
                                $rSc=$item['saleCat'];
                                $rNs=$item['noStock'];
                                $rNc=$item['noCanada'];
                                $rIc=$item['invCanada'];
                                $rSd=$item['streamDays'];
                                $rDf=$item['defImage'];
                                include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_options_input.php");
                            }
                        }
                        ?>
                    </table>
                    <?php if(!$canadaInvOnly){ ?>
                    <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:100%;">
                        <tr>
                        <td align="center"><div style="padding:2px 9px 2px 9px;white-space:nowrap;">
                        <a href="javascript:void(0);" onclick="optAddLine('<?php print $optPfx; ?>',1);" style="font-size:12px;"><img 
                        id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; <?php print $optAddTitle; ?></a></div></td>
                        </tr>
                    </table>
                    <?php } ?>
                </div>
                <!--<script type="text/javascript" src="/_js/estoreItemOpts.js"></script> - using sharedTableBuilderOpts.js now - included in record_pop.php header-->
                <script type="text/javascript">
                  optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
                     [
                           ['rNm','itemNum'],['rUp','itemUPC'],['rTl','title'],['rIn','inventory'],['rVp','price'],['rVd','dir']
                           <?php if($_SESSION['masterPrefs']['itemMultiOptionColors']){ ?>,['rCl','color']<?php } ?>
                           <?php if($_SESSION['masterPrefs']['itemMultiOptionWeights']){ ?>,['rWt','weight']<?php } ?>
                           <?php if($_SESSION['masterPrefs']['trackAltInventory']){ ?>,['rIa','invAlt']<?php } ?>
                           <?php if($showSaleCatPerOpt){ ?>,['rSc','saleCat']<?php } ?>
                           <?php if($showOutOfStockOpt){ ?>,['rNs','noStock']<?php } ?>
                           <?php if($showNoCanadaOpt){ ?>,['rNc','noCanada']<?php } ?>
                           <?php if($showCanadaInventory){ ?>,['rIc','invCanada']<?php } ?>
                           <?php if($_SESSION['masterPrefs']['itemMultiOptionsAll']){ ?>,['rSd','streamDays']<?php } ?>
                           <?php if($opDefImg){ ?>,['rDf','defImage']<?php } ?>
                        ], //content inputs array
                     [], //file inputs array
                     '<?php print $optDoc; ?>', //processing script
                     1, //whether or not we're auto scrolling the page when new lines are added
                     1, //whether or not we're SKIPPING confirming item deletion
                     0 //whether or not we're using return key for add-new-line functionality
                  );
               
                  function checkMultiOptCols(){//console.log('checkMultiOptCols'); //2-4-25 SMEI - update option column titles as needed 
                     if($("#db__itemType").length>0){
                        $(".multiOptStreamTD").css('display',$("#db__itemType").val()=='stream'||$("#db__itemType").val()=='stream_multi'?'':'none');
                        $(".multiOptInvTD").css('display',$("#db__itemType").val()=='stream'||$("#db__itemType").val()=='stream_multi'?'none':'');
                        $(".multiOptColorTD").css('display',$("#db__itemType").val()=='stream'||$("#db__itemType").val()=='stream_multi'?'none':'');
                        $(".multiOptWeightTD").css('display',$("#db__itemType").val()=='stream'||$("#db__itemType").val()=='stream_multi'?'none':'');
                     }
                  }
                  checkMultiOptCols();
                  <?php /* function stkChangeType(rID){
                     //update content options 
                     rVars=optVarObject('<?php print $optPfx; ?>',rID);
                     $.post("/_panels/admin/<?php print $optDoc; ?>?route=contentInput",rVars,function(html){
                           //grab a reference to the current row, and the options table cell
                           curRow=optGetTR('<?php print $optPfx; ?>',rID,0);
                           optTD=$("#<?php print $optPfx; ?>Table tr:eq("+curRow+") td:eq(3)");
                           //insert the updated option HTML into this row
                           optTD.html(html);
                     });
                  } */ ?>
                </script>
        	    </td></tr>
            </table>
            </td></tr>
            <tr><td class="bodyBold divTableAjaxBkgd" align="center" style="padding-top:5px;padding-bottom:0px;">
            <?php if(!$canadaInvOnly){ ?>
            <div style="font-weight:normal;font-size:10px;color:#b92e2e;padding-top:3px;"><strong>NOTE:</strong> more/less price variants are relative to item regular OR sale price,<br />while fixed price variants are constant and independent of item pricing</div>
            <?php } if($showSaleCatPerOpt){ ?>
            <div style="font-weight:normal;font-size:10px;color:#b92e2e;padding-top:7px;"><strong>NOTE:</strong> if any options are selected to show in the sale area, then ONLY<br />the selected options from this product will be available in the sale area</div></td></tr>
            <?php } ?>
            <tr><td class="divTableAjaxBkgd" style="border-bottom:1px solid rgb(180,180,180);"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
        </table>
        </td></tr>
        <!--<tr>
        <td colspan="<?php #print $optTblColCt; ?>"><div style="border-top:1px solid #ccc;height:1px;margin-top:0px;padding-top:3px;"></div></td>
        </tr>-->
        <!--end option inputs-->
        <?php $optSetupHTML=ob_get_clean(); print $optSetupHTML;
	break;
	case 'display':
		if(@$newRow){print '<tr>';} ?>
        <td align="center"<?php if($canadaInvOnly){print ' style="display:none;"';} ?>>
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_oldOrder_'.$rID; ?>" id="<?php print $optPfx.'_oldOrder_'.$rID; ?>" value="<?php print $rSp; ?>" />
            <img onmouseover="opener.imageSwap('enter','optRemove_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','optRemove_<?php print $rID; ?>','popWin')" class="pointer" 
            name='optRemove_<?php print $rID; ?>' id='optRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="optRemoveLine('<?php print $optPfx; ?>','<?php print $rID; ?>');" />
        </td>
        <td align="center">
            <img onmouseover="opener.imageSwap('enter','<?php print $optPfx.'Edit_'.$rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','<?php print $optPfx.'Edit_'.$rID; ?>','popWin')" class="pointer" 
            id="<?php print $optPfx.'Edit_'.$rID; ?>" src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="optEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);" />
        </td>
        <td align="center"<?php if($canadaInvOnly){print ' style="display:none;"';} ?>>
            <select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
                <?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>
        <?php if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']){ ?>
		<td align="left" class="bodyPlain" style="color:#<?php print !$rNm?'ccc':'41556c'; ?>;"><?php print $rNm?$rNm:'--'; ?>
            <input type="hidden" name="<?php print $optPfx.'_itemNum_'.$rID; ?>" id="<?php print $optPfx.'_itemNum_'.$rID; ?>" value="<?php print str_replace('"','',$rNm); ?>" />
        </td>
        <?php } ?>
        <?php if($_SESSION['masterPrefs']['itemUPCs'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']){ ?>
		<td align="left" class="bodyPlain" style="color:#<?php print !$rUp?'ccc':'41556c'; ?>;"><?php print $rUp?$rUp:'--'; ?>
            <input type="hidden" name="<?php print $optPfx.'_itemUPC_'.$rID; ?>" id="<?php print $optPfx.'_itemUPC_'.$rID; ?>" value="<?php print str_replace('"','',$rUp); ?>" />
        </td>
        <?php } ?>
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rTl; ?>
            <input type="hidden" name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
        </td>
        <?php if($_SESSION['masterPrefs']['itemMultiOptionColors']){ ?>
		   <td class="multiOptColorTD" align="left" class="bodyPlain" style="color:#41556c;"><?php print $rCl?$rCl:'--'; ?>
            <input type="hidden" name="<?php print $optPfx.'_color_'.$rID; ?>" id="<?php print $optPfx.'_color_'.$rID; ?>" value="<?php print str_replace('"','',$rCl); ?>" />
        </td>
        <?php } if($_SESSION['masterPrefs']['itemMultiOptionWeights']){ ?>
		   <td class="multiOptWeightTD" align="left" class="bodyPlain" style="color:#41556c;"><?php print $rWt?$rWt:'--'; ?>
            <input type="hidden" name="<?php print $optPfx.'_weight_'.$rID; ?>" id="<?php print $optPfx.'_weight_'.$rID; ?>" value="<?php print str_replace('"','',$rWt); ?>" />
        </td>
        <?php } if($_SESSION['masterPrefs']['trackInventory']){ ?>
        <td align="left" class="bodyPlain multiOptInvTD" style="color:#<?php print intval($rIn)<=0?'990000':'087000'; if($canadaInvOnly){print ';display:none';} ?>;"><?php print intval($rIn); ?>
            <input type="hidden" name="<?php print $optPfx.'_inventory_'.$rID; ?>" id="<?php print $optPfx.'_inventory_'.$rID; ?>" value="<?php print str_replace('"','',$rIn); ?>" />
        </td>
        <?php } if($showCanadaInventory){ ?>
        <td align="left" class="bodyPlain" style="color:#<?php print intval($rIc)<=0?'990000':'087000'; ?>;"><?php print intval($rIc); ?>
            <input type="hidden" name="<?php print $optPfx.'_invCanada_'.$rID; ?>" id="<?php print $optPfx.'_invCanada_'.$rID; ?>" value="<?php print str_replace('"','',$rIc); ?>" />
        </td>
        <?php } if($_SESSION['masterPrefs']['trackAltInventory']){ ?>
        <td align="left" class="bodyPlain" style="color:#<?php print intval($rIa)<=0?'990000':'087000'; ?>;"><?php print intval($rIa); ?>
            <input type="hidden" name="<?php print $optPfx.'_invAlt_'.$rID; ?>" id="<?php print $optPfx.'_invAlt_'.$rID; ?>" value="<?php print str_replace('"','',$rIa); ?>" />
        </td>
        <?php } if($_SESSION['masterPrefs']['itemMultiOptionsAll']){ ?>
         <td class="multiOptStreamTD" align="left" class="bodyPlain" style="color:#087000"><?php print intval($rSd); ?>
            <input type="hidden" name="<?php print $optPfx.'_streamDays_'.$rID; ?>" id="<?php print $optPfx.'_streamDays_'.$rID; ?>" value="<?php print str_replace('"','',$rSd); ?>" />
        </td>
      <?php } ?>
        <td align="left" class="bodyPlain" style="color:#<?php print !$rVp||!$rVd?'ccc':'990000'; if($canadaInvOnly){print ';display:none';} ?>;">
			<?php print !$rVp||!$rVd?'--':'$'.number_format(floatval($rVp),2,'.','').' '.$rVd; ?>
            <input type="hidden" name="<?php print $optPfx.'_price_'.$rID; ?>" id="<?php print $optPfx.'_price_'.$rID; ?>" value="<?php print str_replace('"','',$rVp); ?>" />
            <input type="hidden" name="<?php print $optPfx.'_dir_'.$rID; ?>" id="<?php print $optPfx.'_dir_'.$rID; ?>" value="<?php print str_replace('"','',$rVd); ?>" />
        </td>
        <?php if($showSaleCatPerOpt){ ?>
        <td align="left" class="bodyPlain" style="color:#<?php print $rSc?'990000':'087000'; ?>;">
			<?php print $rSc?'Yes':'No'; ?>
            <input type="hidden" name="<?php print $optPfx.'_saleCat_'.$rID; ?>" id="<?php print $optPfx.'_saleCat_'.$rID; ?>" value="<?php print $rSc; ?>" />
        </td>
        <?php } ?>
        <?php if($showOutOfStockOpt){ ?>
        <td align="left" class="bodyPlain" style="color:#<?php print $rNs?'990000':'087000'; ?>;">
			<?php print $rNs?'Yes':'No'; ?>
            <input type="hidden" name="<?php print $optPfx.'_noStock_'.$rID; ?>" id="<?php print $optPfx.'_noStock_'.$rID; ?>" value="<?php print $rNs; ?>" />
        </td>
        <?php } ?>
        <?php if($showNoCanadaOpt){ ?>
        <td align="left" class="bodyPlain" style="color:#<?php print $rNc?'990000':'087000'; ?>;">
			<?php print $rNc?'Yes':'No'; ?>
            <input type="hidden" name="<?php print $optPfx.'_noCanada_'.$rID; ?>" id="<?php print $optPfx.'_noCanada_'.$rID; ?>" value="<?php print $rNc; ?>" />
        </td>
        <?php } 
        if($opDefImg){ ?>
         <td align="left" class="bodyPlain" style="color:#<?php print $rDf?'41556c':'ccc'; ?>;">
			<?php print $rDf?'Image '.$rDf:'--'; ?>
            <input type="hidden" name="<?php print $optPfx.'_defImage_'.$rID; ?>" id="<?php print $optPfx.'_defImage_'.$rID; ?>" value="<?php print $rDf; ?>" />
        </td>
        <?php } ?>
        <script>if(typeof checkMultiOptCols==='function'){checkMultiOptCols();}</script>
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" <?php if(!$canadaInvOnly){ ?>colspan="2"<?php } ?> valign="top">
			<input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_oldOrder_'.$rID; ?>" id="<?php print $optPfx.'_oldOrder_'.$rID; ?>" value="<?php print $rSp; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="optSaveEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);"><img 
			id="<?php print $optPfx.'Save_'.$rID; ?>" src="/_images/shared/icon_checkGreen.gif" border="0" alt="save" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="optCancelEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id="<?php print $optPfx.'Cancel_'.$rID; ?>" src="/_images/shared/icon_closeThin.gif" border="0" alt="cancel" />&nbsp;Cancel</a></div>
		</td>
		<td align="center" valign="top"<?php if($canadaInvOnly){print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_order_caption">Order:</div>
			<select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
				<?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
       	<?php if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']){ ?>
		<td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_itemNum_caption">Item #:</div>
			<input type="text"  name="<?php print $optPfx.'_itemNum_'.$rID; ?>" id="<?php print $optPfx.'_itemNum_'.$rID; ?>" value="<?php print $rNm; ?>" style="width:98%;" />
		</td>
        <?php } ?>
        <?php if($_SESSION['masterPrefs']['itemUPCs'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']){ ?>
		<td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_itemUPC_caption">UPC #:</div>
			<input type="text"  name="<?php print $optPfx.'_itemUPC_'.$rID; ?>" id="<?php print $optPfx.'_itemUPC_'.$rID; ?>" value="<?php print $rUp; ?>" style="width:98%;" />
		</td>
        <?php } ?>
        <td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_title_caption">Option Title:</div>
			<input type="text"  name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" value="<?php print $rTl; ?>" style="width:98%;" />
			<!--<textarea  name="opt_title_<?php #print $rID; ?>" id="opt_title_<?php #print $rID; ?>" style="width:96%;" rows="2"><?php #print $rTl; ?></textarea>-->
		</td>
        <?php if($_SESSION['masterPrefs']['itemMultiOptionColors']){ ?>
        <td class="multiOptColorTD" align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_color_caption">Color Hex:</div>
			<input type="text"  name="<?php print $optPfx.'_color_'.$rID; ?>" id="<?php print $optPfx.'_color_'.$rID; ?>" value="<?php print $rCl; ?>" style="width:98%;" />
		</td>
		<?php } if($_SESSION['masterPrefs']['itemMultiOptionWeights']){ ?>
        <td class="multiOptWeightTD" align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_weight_caption">Alt Weight:</div>
			<input type="text"  name="<?php print $optPfx.'_weight_'.$rID; ?>" id="<?php print $optPfx.'_weight_'.$rID; ?>" value="<?php print $rWt; ?>" style="width:98%;" />
		</td>
		<?php } if($_SESSION['masterPrefs']['trackInventory']){ ?>
       	<td class="multiOptInvTD" align="left" valign="top"<?php if($canadaInvOnly){print ' style="display:none;"';} ?>>
			<div class="fbTitles multiOptInvTitle" id="<?php print $rID; ?>_inventory_caption">Inventory:</div>
			<input type="text"  name="<?php print $optPfx.'_inventory_'.$rID; ?>" id="<?php print $optPfx.'_inventory_'.$rID; ?>" value="<?php print $rIn; ?>" style="width:98%;" />
		</td>
      <?php } if($showCanadaInventory){ ?>
      <td align="left" valign="top">
         <div class="fbTitles" id="<?php print $rID; ?>_invcanada_caption">Can Inv:</div>
         <input type="text"  name="<?php print $optPfx.'_invCanada_'.$rID; ?>" id="<?php print $optPfx.'_invCanada_'.$rID; ?>" value="<?php print $rIc; ?>" style="width:98%;" />
      </td>
      <?php } if($_SESSION['masterPrefs']['trackAltInventory']){ ?>
      <td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_inventory_caption"><?php print $_SESSION['masterPrefs']['trackAltInventory']!=1?$_SESSION['masterPrefs']['trackAltInventory']:'Inventory'; ?>:</div>
			<input type="text"  name="<?php print $optPfx.'_invAlt_'.$rID; ?>" id="<?php print $optPfx.'_invAlt_'.$rID; ?>" value="<?php print $rIa; ?>" style="width:98%;" />
		</td>
      <?php } if($_SESSION['masterPrefs']['itemMultiOptionsAll']){ ?>
      <td class="multiOptStreamTD" align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_streamDays_caption">Stream&nbsp;Days:</div>
			<input type="text"  name="<?php print $optPfx.'_streamDays_'.$rID; ?>" id="<?php print $optPfx.'_streamDays_'.$rID; ?>" value="<?php print $rSd; ?>" style="width:98%;" />
		</td>
      <?php } ?>
       	<td align="left" valign="top"<?php if($canadaInvOnly){print ' style="display:none;"';} ?>>
			<div class="fbTitles" id="<?php print $rID; ?>_price_caption">Price Variant:</div>
            <div style="white-space:nowrap;">
                <span style="color:#640000;">$</span>&nbsp;<input type="text"  name="<?php print $optPfx.'_price_'.$rID; ?>" id="<?php print $optPfx.'_price_'.$rID; ?>" value="<?php print $rVp; ?>" style="width:45px;margin-right:6px;" /><select 
                name="<?php print $optPfx.'_dir_'.$rID; ?>" id="<?php print $optPfx.'_dir_'.$rID; ?>">
                    <option value="more"<?php if($rVd=='more'){print ' selected';} ?>>More</option>
                    <option value="less"<?php if($rVd=='less'){print ' selected';} ?>>Less</option>
                    <option value="fixed"<?php if($rVd=='fixed'){print ' selected';} ?>>Fixed</option>
                </select>
            </div>
		</td>
        <?php if($showSaleCatPerOpt){ ?>
        <td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_price_caption">Sale Area:</div>
            <select name="<?php print $optPfx.'_saleCat_'.$rID; ?>" id="<?php print $optPfx.'_saleCat_'.$rID; ?>">
                <?php print '<option value=""'.(!$rSc?' selected':'').'>No</option><option value="1"'.($rSc?' selected':'').'>Yes</option>'; ?>
            </select>
        </td>
        <?php } ?>
        <?php if($showOutOfStockOpt){ ?>
        <td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_nostock_caption">Out of Stock:</div>
            <select name="<?php print $optPfx.'_noStock_'.$rID; ?>" id="<?php print $optPfx.'_noStock_'.$rID; ?>">
                <?php print '<option value=""'.(!$rNs?' selected':'').'>No</option><option value="1"'.($rNs?' selected':'').'>Yes</option>'; ?>
            </select>
        </td>
        <?php } ?>
        <?php if($showNoCanadaOpt){ ?>
        <td align="left" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_nocanada_caption">Canada Exempt:</div>
            <select name="<?php print $optPfx.'_noCanada_'.$rID; ?>" id="<?php print $optPfx.'_noCanada_'.$rID; ?>">
                <?php print '<option value=""'.(!$rNc?' selected':'').'>No</option><option value="1"'.($rNc?' selected':'').'>Yes</option>'; ?>
            </select>
        </td>
        <?php } ?>
        <?php if($opDefImg){ ?>
         <td align="left" valign="top">
           <div class="fbTitles" id="<?php print $rID; ?>_defImage_caption">Def Img #:</div>
            <input type="number"  name="<?php print $optPfx.'_defImage_'.$rID; ?>" id="<?php print $optPfx.'_defImage_'.$rID; ?>" value="<?php print $rDf; ?>" style="width:98%;" />
         </td>
         <?php } ?>
        <script>if(typeof checkMultiOptCols==='function'){checkMultiOptCols();}</script>
        <?php if(@$newRow){print '</tr>';}
	break;
	case 'panelDisplay':
		//the item options are used in a few different ways in the panel display, so that is not set up here
	break;
}

















?>