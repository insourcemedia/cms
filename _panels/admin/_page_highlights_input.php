<?php  ### initially created for CavCom v2, used in _page_setup script - 3/28/19 ###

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


//setup variables for use below - 6-25-26 - MOVE AWAY FROM USING 'relCont' variable prefix - also used by _page_related_content_input.php script and COULD create conflict if both are used simultaneously
$optPfx=$hlPfx?$hlPfx:($relContPfx?$relContPfx:($opt?$opt:'hlt')); //$opt is provided by ajax calls
$optDivWidth=($hlNoTitle||$relContNoTitle)&&($hlNoDesc||$relContNoDesc)?400:($hlNoTitle||$hlNoDesc||$relContNoTitle||$relContNoDesc?600:800);
$optImgNote=$hlNote?$hlNote:($relContImgNote?$relContImgNote:'');
$optDoc='_page_highlights_input.php';
$optCol=$hlColumn?$hlColumn:($relContColumn?$relContColumn:$optPfx.'ContentData');
$optTitle=$hlTitle?$hlTitle:($relContTitle?$relContTitle:'Content Display');
$optAddTitle=$hlAddTitle?$hlAddTitle:($relContAddTitle?$relContAddTitle:'Add Content Item');
$optSkipDiv=$hlSkipDiv?$hlSkipDiv:($relContSkipDiv?$relContSkipDiv:0);
$optTblColCt=$hlTblColCt?$hlTblColCt:($relContTblColCt?$relContTblColCt:2); //setting this to 3 columns pushes any other inputs to the correct left align
$optImgDir=$hlImgDir?$hlImgDir:($relContImgDir?$relContImgDir:$curPanel.'_'.$optPfx.'_content');
if($route=='setup'){
	$_SESSION[$optPfx.'optNoImg']=!($hlHasImg??($relContHasImg??0));
	$_SESSION[$optPfx.'optNoTitle']=$hlNoTitle??($relContNoTitle??0);
	$_SESSION[$optPfx.'optNoDesc']=$hlNoDesc??($relContNoDesc??0);
	$_SESSION[$optPfx.'optDescTitle']=$hlDescTitle??($relContDescTitle??"");
	$_SESSION[$optPfx.'optTitleTitle']=$hlTitleTitle??($relContTitleTitle??"");
}
$optNoImg=$_SESSION[$optPfx.'optNoImg'];
$optNoTitle=$_SESSION[$optPfx.'optNoTitle'];
$optTitleTitle=$_SESSION[$optPfx.'optTitleTitle'];
$optNoDesc=$_SESSION[$optPfx.'optNoDesc'];
$optDescTitle=$_SESSION[$optPfx.'optDescTitle'];
$optClassTR=$relContClassTR?' class="'.$relContClassTR.'"':"";

#error_log('highlight input route: '.$route);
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
				//if(@$item['thumb'] && strpos($item['thumb'],'_image_uploads')==false){$rmImages[$item['thumb']]=1;}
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
					'image'=>checkSlashes($GLOBALS[$optPfx.'_image_'.$rID],0,0,0,0,1,1),
					'title'=>checkSlashes($GLOBALS[$optPfx.'_title_'.$rID],0,0,0,0,1,1),
					'description'=>checkSlashes($GLOBALS[$optPfx.'_description_'.$rID],0,0,0,0,1,1)
				);
				//process the image upload if required
				if(@$GLOBALS[$optPfx.'_image_'.$rID.'__new']){
					dbFileProcess(array('DBcol'=>$optPfx.'_image_'.$rID,/*'createImages'=>'thumb,screen',*/'allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>$optImgDir));
					//if the file upload was successful, remove the generated db field variable and update the current gallery item array with this new image upload
					$GLOBALS['db__'.$optCol][$oID.'_']['image']=$GLOBALS['db__'.$optPfx.'_image_'.$rID];
					unset($GLOBALS['db__'.$optPfx.'_image_'.$rID]);
				//if this item already has an image, and we're just passing its value back through, remove it from the image deletion list
				}elseif($GLOBALS[$optPfx.'_image_'.$rID]!="" && array_key_exists($GLOBALS[$optPfx.'_image_'.$rID],$rmImages)){
					unset($rmImages[$GLOBALS[$optPfx.'_image_'.$rID]]);
				}
			}
		}
		//if there are images left in the rmImages array, remove them from the server here
		if(count($rmImages)>0){
			foreach($rmImages as $imgName => $blah){#error_log('remove image: '.$imgName);
				//if any other gallery in the current data table also references the current image, DO NOT remove the image from the server
				@$shareCk=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `".$optCol."` LIKE '%:\"".$imgName."\";%' AND `id`!='".$recordID."'");
				if(processDB('rowCt',$shareCk)==0){removeFiles('fileSearch',$imgName,0,1);/*error_log('remove image: '.$imgName);}else{error_log('dont remove image: '.$imgName);*/}
			}
		}
		//finally, sort and serialize the array for database insertion
		ksort($GLOBALS['db__'.$optCol],SORT_NUMERIC);
		$GLOBALS['db__'.$optCol]=serialize($GLOBALS['db__'.$optCol]);
	break;
	case 'setup': 
		 ob_start(); ?>
        <!--begin image inputs-->
        <?php if(!$optSkipDiv){ ?><tr <?php print $optClassTR; ?>><td colspan="<?php print $optTblColCt; ?>"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr <?php print $optClassTR; ?>><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$optSkipDiv){ ?>border-top:1px solid #aaa;<?php } ?>"><?php print $optTitle; ?></td></tr>
      <tr <?php print $optClassTR; ?>>
        <td colspan="<?php print $optTblColCt; ?>" class="bodyPlain divTableAjaxBkgd" align="center">
        	<div id="<?php print $optPfx; ?>InputsDispDiv" style="position:relative;width:<?php print $optDivWidth; ?>px;"><!--this div needed for positioning upload buttons-->
                <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:<?php print $optDivWidth; ?>px;">
                    <tr class="tableHeaderAjax">
                        <td class="bodyBold" align="center" style="width:20px;">Rmv</td>
                        <td class="bodyBold" align="center" style="width:20px;">Edit</td>
                    		<td class="bodyBold" align="center" style="width:20px;">Order</td>
                        <td class="bodyBold" align="center" style="width:160px;<?php if($optNoTitle){print 'display:none;';} ?>"><?php print $optTitleTitle?$optTitleTitle:'Title'; ?></td>
                        <td class="bodyBold" align="center" style="width:300px;<?php if($optNoDesc){print 'display:none;';} ?>"><?php print $optDescTitle?$optDescTitle:'Description'; ?></td>
                        <td class="bodyBold" align="center" style="width:120px;<?php if($optNoImg){print 'display:none;';} ?>">Image<?php print $optImgNote?' '.$optImgNote:''; ?></td>
                    </tr>
                    <!--form input lines will be added here-->
                    <?php
                    if($recordID){
                        $rLn=0;
                        $invOpts=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array();
                        $rCt=count($invOpts);
                        $route='display';
                        foreach($invOpts as $item){
                           $rLn++;
                           $rID=$item['rID'];
                           $rIm=$item['image'];
                           $rTl=$item['title'];
                           $rDs=$item['description'];
                           $newRow=1;
                           include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc);
                        }
                        $route='setup';
                    }
					?>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:<?php print $optDivWidth; ?>px;">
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
                    [['rIm','image'],['rTl','title'],['rDs','description']], //content inputs array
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
        <tr <?php print $optClassTR; ?>><td colspan="<?php print $optTblColCt; ?>" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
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
         <td align="left" class="bodyPlain" style="color:#41556c;<?php if($optNoTitle){print 'display:none;';} ?>"><?php print ($rTl?nl2br($rTl):''); ?>
            <textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rTl; ?></textarea>
        </td>
         <td align="left" class="bodyPlain" style="color:#41556c;<?php if($optNoDesc){print 'display:none;';} ?>"><?php print ($rDs?nl2br($rDs):''); ?>
            <textarea name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rDs; ?></textarea>
        </td>
		  <td align="center" class="bodyBold"<?php if($optNoImg){print ' style="display:none;"';} ?>>
        	<div id="imageUploadDiv_<?php print $rID; ?>">
			<?php 
			//if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
			//for new uploads, rIm will be the path to the upload ready icon
			if($rIm){ #error_log('rIm: '.$rIm);
				if($rIm=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'image\');</script>';}
				else{
					print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg','noSearch'=>1)).'</a>';
					$rExt=strtolower(removeExt($rIm,0,1));
					if(strpos($_SESSION['mediaDef']['imageFormats'],$rExt)===false){
						$fileDisplayName=str_replace("_"," ",str_replace("-"," ",basename(removeExt($rIm,1,0))));
						print '<div style="font-weight:normal;font-size:10px;padding-top:3px;">'.$fileDisplayName.'</div>';
					}
				}
			}else{
        		print '<span class="bodySmallLiteGray">none</span>';
         } 
			?>
			</div>
			<input type="hidden" name="<?php print $optPfx.'_image_'.$rID; ?>" id="<?php print $optPfx.'_image_'.$rID; ?>" value="<?php print $rIm; ?>" />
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
       	<td align="left" valign="top"<?php if($optNoTitle){print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_title_caption"><?php print $optTitleTitle?$optTitleTitle:'Title'; ?>:</div>
			<textarea  name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="width:96%;" rows="4"><?php print $rTl; ?></textarea>
        </td>
       	<td align="left" valign="top"<?php if($optNoDesc){print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_description_caption"><?php print $optDescTitle?$optDescTitle:'Description'; ?>:</div>
			<textarea  name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="width:96%;" rows="4"><?php print $rDs; ?></textarea>
        </td>
		  <td align="center" valign="top"<?php if($optNoImg){print ' style="display:none;"';} ?>>
			<div class="fbTitles" id="<?php print $rID; ?>_image_caption">Image:</div>
        	<div id="imageUploadDiv_<?php print $rID; ?>" style="position:relative;">
			<?php 
            //if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show upload inputs
			//for new uploads, rIm will be the path to the upload ready icon
            if($rIm){ 
				if($rIm=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'image\');</script>';}
				else{
					print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg','noSearch'=>1)).'</a>';
					$rExt=removeExt($rIm,0,1);
					if(strpos($_SESSION['mediaDef']['imageFormats'],$rExt)===false){
						$fileDisplayName=str_replace("_"," ",str_replace("-"," ",basename(removeExt($rIm,1,0))));
						print '<div style="font-weight:normal;font-size:10px;padding-top:3px;">'.$fileDisplayName.'</div>';
					}
				}
            }else{ 
				print '<script type="text/javascript">optUploadInput(\''.$optPfx.'\',\''.$rID.'\',\'show\',\'image\');</script>';
			}
			?>
            </div>
            <?php if($rIm){ print '<div id="'.$optPfx.'_image_new_'.$rID.'" style="padding-top:4px"><a href="javascript:optUploadNew(\''.$optPfx.'\',\''.$rID.'\',\'image\');">+ Upload New</a></div>'; } ?>
            <input type="hidden" name="<?php print $optPfx.'_image_'.$rID; ?>" id="<?php print $optPfx.'_image_'.$rID; ?>" value="<?php print $rIm?$rIm:""; ?>" />
        </td>
        <?php if(@$newRow){print '</tr>';}
	break;
	case 'panel':
	case 'panelDisplay':
		$optHTML="";
		if($row[$optCol]){
			$optData=unserialize($row[$optCol],['allowed_classes'=>false]);
			foreach($optData as $optItem){if($optItem['title']){
				$optHTML.='<li style="margin-bottom:8px;">'.$optItem['title'].'</li>';
			}}
		}
		$returnData.=cellDisplay(array('data'=>($optHTML?'<ol style="margin-left:8px;padding-left:8px;">'.$optHTML.'</ol>':''),'collapsableMenu'=>1,'showNone'=>0,'useGray'=>1));#,'align'=>'center','class'=>''
      if($route=='panelDisplay'){return $returnData;}
	break;
}

















?>