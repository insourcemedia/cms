<?php  ### initially created for DogBoneHunter, used in _page_setup script - 8/29/21 ###

//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_input_prep.php'); 
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_display_prep.php'); 
	//route, newRow, rID, rCt, rLn, rNm, rSw, rBk, rRn
	#foreach($_REQUEST as $key => $val){eval("\$".$key."=@checkSlashes(\$_REQUEST['".$key."'],0,0,0,0,1,0);\$GLOBALS['".$key."']=\$".$key.";/*error_log('".$key."='.\$".$key.");*/");}
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	 
}
 //set the option prefix variable for use below to make sure operation functions always target this table and its inputs


//setup variables for use below
$optPfx='mst';
$optDivWidth=600;
$optDoc='_estore_item_multistream_input.php';
$optCol=$relContColumn?$relContColumn:'multiStreams';
$optTitle=$relContTitle?$relContTitle:'Media Titles and Files';
$optAddTitle=$relContAddTitle?$relContAddTitle:'Add Media File';
$optSkipDiv=$relContSkipDiv?$relContSkipDiv:0;
$optTblColCt=$relContTblColCt?$relContTblColCt:2; //setting this to 3 columns pushes any other inputs to the correct left align
$optImgDir=$relContImgDir?$relContImgDir:$curPanel.'_'.$optPfx.'_content';


//process according to route
switch($route){
	case 'process':
		//IF this is an existing record edit, create an array of existing images for this gallery record
		$rmImages=array();
		if(@$recordID){
			@$dRes=processDB('query',"SELECT `".$optCol."` FROM `".$curPanel."` WHERE `id`='".$recordID."' LIMIT 1");
			@$dRow=processDB('assoc',$dRes);
			$optData=@$dRow[$optCol]?unserialize($dRow[$optCol],['allowed_classes'=>false]):array();
			foreach($optData as $item){ //only add images & thumbs to the deletion list IF they are NOT coming from the shared images folder
				if(@$item['thumb'] && strpos($item['thumb'],'_image_uploads')==false){$rmImages[$item['thumb']]=1;}
				if(@$item['image'] && strpos($item['image'],'_image_uploads')==false){$rmImages[$item['image']]=1;}
			}
		}
		//process related page data
		$GLOBALS['db__'.$optCol]=array();
		$GLOBALS['type__'.$optCol]="TEXT";
		//cycle through all variables looking for input groups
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
					'url'=>checkSlashes($GLOBALS[$optPfx.'_url_'.$rID],0,0,0,0,1,1)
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
      <?php if(!$optSkipDiv){ ?><tr class="tr_stream_multi"><td colspan="<?php print $optTblColCt; ?>"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr class="tr_stream_multi"><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$optSkipDiv){ ?>border-top:1px solid #aaa;<?php } ?>"><?php print $optTitle; ?></td></tr>
      	<tr class="tr_stream_multi">
        	<td colspan="<?php print $optTblColCt; ?>" class="bodyPlain divTableAjaxBkgd" align="center">
        	<div id="<?php print $optPfx; ?>InputsDispDiv" style="position:relative;max-width:<?php print $optDivWidth; ?>px;margin:0px 10px;"><!--this div needed for positioning upload buttons-->
                <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:100%;">
                    <tr class="tableHeaderAjax">
                        <td class="bodyBold" align="center" style="width:20px;">Rmv</td>
                        <td class="bodyBold" align="center" style="width:20px;">Edit</td>
                    	   <td class="bodyBold" align="center" style="width:20px;">Order</td>
                        <td class="bodyBold" align="center" style="width:180px;">Title</td>
                        <td class="bodyBold" align="center" style="width:270px;">Media File</td>
                    </tr>
                    <!--form input lines will be added here-->
                    <?php
                    if($recordID){
                        $rLn=0;
                        $invOpts=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array();
                        $rCt=count($invOpts);
                        foreach($invOpts as $item){
                            $rLn++;
                            $rID=$item['rID'];
                            $rTl=$item['title'];
                            $rLk=$item['url'];
							$newRow=1;
							$route='display';
							include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc);
                        }
                    }
					?>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:100%;">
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
                    [['rTl','title'],['rLk','url']], //content inputs array
                    [], //file inputs array
                    '<?php print $optDoc; ?>', //processing script
                    1, //whether or not we're auto scrolling the page when new lines are added
                    1, //whether or not we're SKIPPING confirming item deletion
                    0 //whether or not we're using return key for add-new-line functionality
                );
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
        </td> 
        </tr>
        <tr class="tr_stream_multi"><td colspan="<?php print $optTblColCt; ?>" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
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
         <td align="left" class="bodyPlain" style="color:#41556c;"><?php print ($rTl?nl2br($rTl):''); ?>
            <textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rTl; ?></textarea>
        </td>
         <td align="left" class="bodyPlain" style="color:#41556c;"><?php print basename($rLk); ?>
            <textarea name="<?php print $optPfx.'_url_'.$rID; ?>" id="<?php print $optPfx.'_url_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rLk; ?></textarea>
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
			<div class="fbTitles <?php print $rID; ?>_title_caption">Title:</div>
			<textarea  name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="width:96%;" rows="2"><?php print $rTl; ?></textarea>
        </td>
       	<td align="left" valign="top">
			<div class="fbTitles <?php print $rID; ?>_url_caption">Media File:</div>
			<select name="<?php print $optPfx.'_url_'.$rID; ?>" id="<?php print $optPfx.'_url_'.$rID; ?>" style="width:96%;">
            <?php $drCk=array('_source','comps'); $allFiles=array();
            foreach($drCk as $fdr){
               $files=fileArray($_SERVER['DOCUMENT_ROOT'].'/_uploads/estore_media/'.$fdr);
               foreach($files as $file){$allFiles[$file]='/_uploads/estore_media/'.$fdr.'/'.$file;}
            }
            ksort($allFiles,SORT_NATURAL | SORT_FLAG_CASE);
            foreach($allFiles as $fName => $fLink){ #error_log($fLink);
               print '<option value="'.$fLink.'"'.($fLink==$rLk?' selected':'').'>'.$fName.'</option>';
            } ?>
         </select>
        </td>
        <?php if(@$newRow){print '</tr>';}
	break;
	case 'panelDisplay':
		$optHTML="";
		if($row[$optCol]){
			$optData=unserialize($row[$optCol],['allowed_classes'=>false]);
			foreach($optData as $optItem){if($optItem['title']){
				$optHTML.='<li style="margin-bottom:8px;"><strong>'.$optItem['title'].'</strong><br />'.$optItem['url'].'</li>';
			}}
		}
		return $returnData.=cellDisplay(array('data'=>($optHTML?'<ol style="margin-left:8px;padding-left:8px;">'.$optHTML.'<!--MULTICLOSE--></ol>':''),'collapsableMenu'=>1,'showNone'=>0,'useGray'=>1));#,'align'=>'center','class'=>''
	break;
}

















?>