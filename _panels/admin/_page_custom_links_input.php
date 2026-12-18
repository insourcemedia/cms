<?php  ### initially created for TruStone Home Mortgage site - _page_setup script ###
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//route, newRow, rID, rCt, rLn, rNm, rSw, rBk, rRn
	#foreach($_REQUEST as $key => $val){eval("\$".$key."=@checkSlashes(\$_REQUEST['".$key."'],0,0,0,0,1,0);\$GLOBALS['".$key."']=\$".$key.";/*error_log('".$key."='.\$".$key.");*/");}
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}
 //set the option prefix variable for use below to make sure operation functions always target this table and its inputs


//setup variables for use below
$optCol=$optColumn?$optColumn:'customLinkData';
$optTitle=$optTitle?$optTitle:'Custom Page Links';
$optAddTitle=$optAddTitle?$optAddTitle:'Add Custom Link';
$optPfx='cLinks';
$optDoc='_page_custom_links_input.php';
$optDivWidth=660;
$optSkipDiv=$optSkipDiv?1:0;

//process according to route
switch($route){
	case 'process':
		//process related page data
		$GLOBALS['db__'.$optCol]=array();
		$GLOBALS['type__'.$optCol]="TEXT";
		//cycle through all variables looking for form input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,$optPfx.'_rID_')===0){#error_log($curName.': '.$curContent);
				//get the ID value for this group
				$rID=strip_tags($curContent);
				$oID=strip_tags($GLOBALS[$optPfx.'_order_'.$rID]);
				//now capture all inputs related to this ID
				$GLOBALS['db__'.$optCol][$oID.'_']=array(
					'rID'=>$rID,
					'order'=>checkSlashes($GLOBALS[$optPfx.'_order_'.$rID],0,0,0,0,1,1),
					'title'=>checkSlashes($GLOBALS[$optPfx.'_title_'.$rID],0,0,0,0,1,1),
					'link'=>checkSlashes($GLOBALS[$optPfx.'_link_'.$rID],0,0,0,0,1,1),
					'target'=>checkSlashes($GLOBALS[$optPfx.'_target_'.$rID],0,0,0,0,1,1)
				);
			}
		}
		//finally, sort and serialize the array for database insertion
		ksort($GLOBALS['db__'.$optCol],SORT_NUMERIC);
		$GLOBALS['db__'.$optCol]=serialize($GLOBALS['db__'.$optCol]);
	break;
	case 'setup': 
		 ob_start(); ?>
        <!--begin image inputs-->
        <?php if(!$optSkipDiv){ ?><tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$optSkipDiv){ ?>border-top:1px solid rgb(150,150,150);<?php } ?>"><?php print $optTitle; ?></td></tr>
       	<tr>
        <td colspan="2" class="bodyPlain divTableAjaxBkgd" align="center">
        	<div id="<?php print $optPfx; ?>inputsDispDiv" style="position:relative;overflow:hidden;padding:0 30px;"><!--this div needed for positioning upload buttons-->
                <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:100%;table-layout:fixed;">
                    <tr class="tableHeaderAjax">
                        <td class="bodyBold" align="center" style="width:30px;">Rmv</td>
                        <td class="bodyBold" align="center" style="width:30px;">Edit</td>
                    	<td class="bodyBold" align="center" style="width:50px;">Order</td>
                        <td class="bodyBold" align="center" style="width:140px;">Link Title</td>
                        <td class="bodyBold" align="center" style="width:220px;">Link URL</td>
                        <td class="bodyBold" align="center" style="width:80px;">Target</td>
                    </tr>
                    <!--form input lines will be added here-->
                    <?php
                    if($recordID){
                        $newRow=1;
                        $route='display';
                        $rLn=0;
                        $invOpts=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array();
                        $rCt=count($invOpts);
                        foreach($invOpts as $item){
                        #$ckRes=processDB('query',"SELECT * FROM `records_volunteering` WHERE `records_id`='".$recordID."' ORDER BY `date` DESC");
                        #$rCt=processDB('rowCt',$ckRes);
                        #while($item=processDB('assoc',$ckRes)){
                            $rLn++;
                            $rID=$item['rID'];
                            #$rDt=$item['date']?date("n/j/y",$item['date']):'';
                            $rTl=$item['title'];
                            $rLk=$item['link'];
                            $rTg=$item['target'];
                            include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc);
                        }
                    }
                    ?>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:100%;table-layout:fixed;">
                    <tr>
                    <td align="center"><div style="padding:2px 9px 2px 9px;white-space:nowrap;">
                    <a href="javascript:void(0);" onclick="optAddLine('<?php print $optPfx; ?>',1);" style="font-size:12px;"><img 
                    id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; <?php print $optAddTitle; ?></a></div></td>
                    </tr>
                </table>
            </div>
            <!--<script type="text/javascript" src="/_js/sharedTableBuilderOpts.js"></script> - included in record_pop.php-->
            <script type="text/javascript">
                optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
                    [['rTl','title'],['rLk','link'],['rTg','target']], //content inputs array
                    [/*'image','thumb'*/], //file inputs array
                    '<?php print $optDoc; ?>', //processing script
                    1, //whether or not we're auto scrolling the page when new lines are added
                    1, //whether or not we're SKIPPING confirming item deletion
                    0 //whether or not we're using return key for add-new-line functionality
                );
            </script>
        </td> 
        </tr>
        <tr><td colspan="2" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
        <!--end option inputs-->
        <?php $optSetupHTML=ob_get_clean(); print $optSetupHTML;
	break;
	case 'display':
		if(@$newRow){print '<tr>';} ?>
        <td align="center">
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
            <img onmouseover="opener.imageSwap('enter','<?php print $optPfx.'Remove_'.$rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','<?php print $optPfx.'Remove_'.$rID; ?>','popWin')" class="pointer" 
            id="<?php print $optPfx.'Remove_'.$rID; ?>" src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="optRemoveLine('<?php print $optPfx; ?>','<?php print $rID; ?>');" />
        </td>
        <td align="center">
            <img onmouseover="opener.imageSwap('enter','<?php print $optPfx.'Edit_'.$rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','<?php print $optPfx.'Edit_'.$rID; ?>','popWin')" class="pointer" 
            id="<?php print $optPfx.'Edit_'.$rID; ?>" src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="optEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);" />
        </td>
        <td align="center">
            <select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
                <?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>
        <td align="left" class="bodyPlain" style="color:#41556c;overflow:hidden;text-overflow:ellipsis;"><?php print nl2br($rTl); ?>
            <input type="hidden" name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
        </td>
        <td align="left" class="bodyPlain" style="color:#41556c;overflow:hidden;text-overflow:ellipsis;"><?php print $rLk; ?>
            <input type="hidden" name="<?php print $optPfx.'_link_'.$rID; ?>" id="<?php print $optPfx.'_link_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rLk); ?>" />
        </td>
        <td align="center" class="bodyPlain" style="color:#41556c;"><?php print (!$rTg||$rTg=='_self'?'Same':'New').' Window'; ?>
            <input type="hidden" name="<?php print $optPfx.'_target_'.$rID; ?>" id="<?php print $optPfx.'_target_'.$rID; ?>" value="<?php print $rTg; ?>" />
        </td>
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
			<input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="optSaveEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);"><img 
			id="<?php print $optPfx.'Save_'.$rID; ?>" src="/_images/shared/icon_checkGreen.gif" border="0" alt="save" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="optCancelEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id="<?php print $optPfx.'Cancel_'.$rID; ?>" src="/_images/shared/icon_closeThin.gif" border="0" alt="cancel" />&nbsp;Cancel</a></div>
		</td>
		<td align="center" valign="top">
			<div class="fbTitles <?php print $rID; ?>_order_caption">Order:</div>
			<select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
				<?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
       	<td align="left" valign="top">
			<div class="fbTitles <?php print $rID; ?>_title_caption">Link Title:</div>
			<!--<input type="text" class="returnAddLine" name="<?php #print $optPfx.'_title_'.$rID; ?>" id="<?php #print $optPfx.'_title_'.$rID; ?>" value="<?php #print $rTl; ?>" style="width:100%;" />-->
			<textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="width:100%;" rows="2"><?php print $rTl; ?></textarea>
		</td>
       	<td align="left" valign="top">
			<div class="fbTitles <?php print $rID; ?>_link_caption">Link URL:</div>
			<!--input type="text" class="returnAddLine" name="<?php #print $optPfx.'_link_'.$rID; ?>" id="<?php #print $optPfx.'_link_'.$rID; ?>" value="<?php #print $rLk; ?>" style="width:100%;text-overflow: ellipsis;" />-->
			<textarea name="<?php print $optPfx.'_link_'.$rID; ?>" id="<?php print $optPfx.'_link_'.$rID; ?>" style="width:100%;" rows="2"><?php print $rLk; ?></textarea>
		</td>
        <td align="center" valign="top">
			<div class="fbTitles <?php print $rID; ?>_link_caption">Target:</div>
            <select name="<?php print $optPfx.'_target_'.$rID; ?>" id="<?php print $optPfx.'_target_'.$rID; ?>">
                <option value="_self"<?php print !$rTg||$rTg=='_self'?' selected':''; ?>>Same Window</option>
                <option value="_blank"<?php print $rTg=='_blank'?' selected':''; ?>>New Window</option>
            </select>
        </td>
        <?php if(@$newRow){print '</tr>';}
	break;
   case 'panel': //used for control panel display
   case 'panelDisplay':
       $optAltNone=$optAltNone?$optAltNone:'';
     $cLinksHTML=""; $cLinks=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array(); 
     foreach($cLinks as $cLink){
        $cLinksHTML.='<li style="padding:3px;"><a class="bodySmallHot" style="text-decoration:none;font-weight:normal;" target="_blank" href="'.$cLink['link'].'">'.$cLink['title'].'</a></li>';
     }
     #return $cLinksHTML;
     $returnData.=cellDisplay(array('data'=>$cLinksHTML,'showNone'=>1,'useGray'=>1,'altNone'=>$optAltNone,'collapsableMenu'=>1/*,'align'=>'left'*/));
     if($route=='panelDisplay'){return $returnData;}
  break;
}

















?>