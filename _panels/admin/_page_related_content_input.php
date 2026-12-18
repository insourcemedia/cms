<?php  ### initially created for CavCom v2, used in _page_setup script - 3/28/19 - UPDATED for CGA v3 12/2/21 ###

//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_input_prep.php'); 
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_display_prep.php'); 
	//route, newRow, rID, rCt, rLn, rNm, rSw, rBk, rRn, rTl
	#foreach($_REQUEST as $key => $val){eval("\$".$key."=@checkSlashes(\$_REQUEST['".$key."'],0,0,0,0,1,0);\$GLOBALS['".$key."']=\$".$key.";/*error_log('".$key."='.\$".$key.");*/");}
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	 
}
 //set the option prefix variable for use below to make sure operation functions always target this table and its inputs


//setup variables for use below
$optPfx=$relContPfx?$relContPfx:($opt?$opt:'rel'); #error_log('optPfx: '.$optPfx);
$optDivWidth=900;
$optImgNote=$relContImgNote?$relContImgNote:'';
$optDoc='_page_related_content_input.php';
$optCol=$relContColumn?$relContColumn:$optPfx.'ContentData';
$optTitle=$relContTitle?$relContTitle:'Content Display';
$optAddTitle=$relContAddTitle?$relContAddTitle:'Add Content Item';
$optSkipDiv=$relContSkipDiv?$relContSkipDiv:0;
$optTblColCt=$relContTblColCt?$relContTblColCt:2; //setting this to 3 columns pushes any other inputs to the correct left align
$optImgDir=$relContImgDir?$relContImgDir:$curPanel.'_'.$optPfx.'_content';
if($route=='setup'){
	$_SESSION[$optPfx.'optNoTitle']=$relContNoTitle?1:0;
	$_SESSION[$optPfx.'optNoImg']=$relContNoImg?1:0;
	$_SESSION[$optPfx.'optNoDesc']=$relContNoDesc?1:0;
	$_SESSION[$optPfx.'optExtraLinkOpts']=!empty($relContExtraLinkOpts)?$relContExtraLinkOpts:0;
}
$optNoImg=$_SESSION[$optPfx.'optNoImg'];
$optNoTitle=$_SESSION[$optPfx.'optNoTitle'];
$optNoDesc=$_SESSION[$optPfx.'optNoDesc'];
$optExtraLinkOpts=$_SESSION[$optPfx.'optExtraLinkOpts'];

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
					'description'=>checkSlashes($GLOBALS[$optPfx.'_description_'.$rID],0,0,0,0,1,1),
					'linkTitle'=>checkSlashes($GLOBALS[$optPfx.'_linkTitle_'.$rID],0,0,0,0,1,1),
					'action'=>checkSlashes($GLOBALS[$optPfx.'_action_'.$rID],0,0,0,0,1,1),
					'target'=>checkSlashes($GLOBALS[$optPfx.'_target_'.$rID],0,0,0,0,1,1)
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
        <?php if(!$optSkipDiv){ ?><tr><td colspan="<?php print $optTblColCt; ?>"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$optSkipDiv){ ?>border-top:1px solid #aaa;<?php } ?>"><?php print $optTitle; ?></td></tr>
       	<tr>
        <td colspan="<?php print $optTblColCt; ?>" class="bodyPlain divTableAjaxBkgd" align="center">
        	<div id="<?php print $optPfx; ?>InputsDispDiv" style="position:relative;width:<?php print $optDivWidth; ?>px;"><!--this div needed for positioning upload buttons-->
                <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:<?php print $optDivWidth; ?>px;">
                    <tr class="tableHeaderAjax">
                        <td class="bodyBold" align="center" style="width:20px;">Rmv</td>
                        <td class="bodyBold" align="center" style="width:20px;">Edit</td>
                    	   <td class="bodyBold" align="center" style="width:20px;">Order</td>
                        <td class="bodyBold" align="center" style="width:120px;<?php if($optNoImg){print 'display:none;';} ?>">Image<?php print $optImgNote?' '.$optImgNote:''; ?></td>
                        <td class="bodyBold" align="center" style="width:270px;<?php if($optNoDesc&&$optNoTitle){print 'display:none;';} ?>"><?php print (!$optNoTitle?'Title':'').(!$optNoTitle&&!$optNoDesc?'/':'').(!$optNoDesc?'Description':''); ?></td>
                        <td class="bodyBold" align="center" style="width:120px;">Link Title</td>
                        <td class="bodyBold" align="center" style="width:150px;">Link Action</td>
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
                            $rIm=$item['image'];
                            $rTl=$item['title'];
                            $rDs=$item['description'];
                            $rLt=$item['linkTitle'];
                            $rAc=$item['action'];
                            $rTg=$item['target'];
							$newRow=1;
							$route='display';
							include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc);
                        }
                    }
					?>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:<?php print $optDivWidth; ?>px;">
                    <tr>
                    <td align="center"><div style="padding:2px 9px 2px 9px;white-space:nowrap;">
                    <a href="javascript:void(0);" onclick="optAddLine('<?php print $optPfx; #error_log('setup optPfx: '.$optPfx); ?>',1);" style="font-size:12px;"><img 
                    id='msgEdit_<?php print $optPfx; ?>' name='msgEdit_<?php print $optPfx; ?>' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; <?php print $optAddTitle; ?></a></div></td>
                    </tr>
                </table>
            </div>
            <!--<script type="text/javascript" src="/_js/sharedTableBuilderOpts.js"></script> - included in record_pop.php-->
            <script type="text/javascript">
                optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
                    [['rIm','image'],['rTl','title'],['rDs','description'],['rLt','linkTitle'],['rAc','action'],['rTg','target']], //content inputs array
                    ['image'/*,'thumb'*/], //file inputs array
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
        <tr><td colspan="<?php print $optTblColCt; ?>" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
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
         <td align="left" class="bodyPlain" style="color:#41556c;<?php if($optNoDesc&&$optNoTitle){print 'display:none;';} ?>"><?php 
            print ($rTl?'<div style="font-weight:bold;'.($rDs?'margin-bottom:5px;':'').'">'.nl2br($rTl).'</div>':'').($rDs?nl2br($rDs):''); ?>
            <textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rTl; ?></textarea>
            <textarea name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rDs; ?></textarea>
        </td>
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php 
			if(!$rLt&&!$rAc){
				print '<div class="bodySmallLiteGray" style="text-align:center;">&mdash;</div>';
			}else{
				$dspTxt=$rLt?$rLt:($rAc?prepActionLink(0,$rAc,"txt"):''); 
				$dspTxt.='<div style="'.($dspTxt?'padding-top:6px;border-top:1px solid #ddd;margin-top:8px;':'').'color:#888;"><!--Target:<br />-->'.($rTg=='_blank'?'New':'Same').'&nbsp;Window</div>';
				print $dspTxt;
			} ?>
			<input type="hidden" name="<?php print $optPfx.'_linkTitle_'.$rID; ?>" id="<?php print $optPfx.'_linkTitle_'.$rID; ?>" value="<?php print $rLt; ?>" />
			<input type="hidden" name="<?php print $optPfx.'_target_'.$rID; ?>" id="<?php print $optPfx.'_target_'.$rID; ?>" value="<?php print $rTg; ?>" />
        </td>
        <td align="left" class="bodyPlain" style="color:#622f2f;"><?php 
            #error_log($rAc); errorLogArray($optExtraLinkOpts); $rAcBits=explode('|',$rAc);
            #if(!empty($optExtraLinkOpts) && array_key_exists($rAcBits[0],$optExtraLinkOpts)){
            #   print $optExtraLinkOpts[$rAcBits[0]];
            #}else{
		  		   print $rAc?actionDisplay(array('data'=>$rAc,'retTxtOnly'=>1)):'<div class="bodySmallLiteGray" style="text-align:center;">&mdash;</div>';#'<span class="bodySmallLiteGray">none</span>'; 
            #} ?>
            <input type="hidden" name="<?php print $optPfx.'_action_'.$rID; ?>" id="<?php print $optPfx.'_action_'.$rID; ?>" value="<?php print $rAc; ?>" />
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
       	<td align="left" valign="top"<?php if($optNoTitle&&$optNoDesc){print ' style="display:none;"';} ?>>
			<?php if(!$optNoTitle){ ?>
				<div class="fbTitles <?php print $rID; ?>_title_caption">Title:</div>
				<textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="width:96%;<?php print !$optNoDesc?'margin-bottom:5px;':''; ?>" rows="2"><?php print $rTl; ?></textarea>
			<?php } if(!$optNoDesc){ ?>
				<div class="fbTitles <?php print $rID; ?>_description_caption">Description:</div>
				<textarea name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="width:96%;" rows="7"><?php print $rDs; ?></textarea>
			<?php } ?>
        </td>
       	<td align="left" valign="top">
			<div class="fbTitles <?php print $rID; ?>_linkTitle_caption">Custom Link Title:</div>
			<input type="text"  name="<?php print $optPfx.'_linkTitle_'.$rID; ?>" id="<?php print $optPfx.'_linkTitle_'.$rID; ?>" style="width:96%;" value="<?php print str_replace('"',"'",$rLt); ?>" />
            <div style="color:#666;font-size:10px;padding-top:4px;font-style:italic;white-space:nowrap;">* Auto title used if blank</div>
            <div style="padding-top:13px;">
            	<div class="fbTitles">Link Window:</div>
                <input type="radio" value="_self" name="<?php print $optPfx.'_target_'.$rID; ?>" id="targetSelf" style="margin:0px 6px 0px 0px;"<?php print !$rTg||$rTg=='_self'?' checked':''; ?> /><label for="targetSelf">Same</label>
                <input type="radio" value="_blank" name="<?php print $optPfx.'_target_'.$rID; ?>" id="targetBlank" style="margin:0px 6px 0px 12px;"<?php print $rTg=='_blank'?' checked':''; ?> /><label for="targetBlank">New</label>
            </div>
        </td>
		<td align="left" valign="top">
			<div class="fbTitles <?php print $rID; ?>_action_caption">Link Action:</div><?php #error_log('input rAc: '.$rAc);
         $linkSetupOpts=array('title'=>'','DBcol'=>$optPfx.'_action_'.$rID,'defAction'=>$rAc,'noHTML'=>1,'trSkip'=>1,'blockTitles'=>1,'noAlias'=>1,'selectStyle'=>'width:96%;max-width:240px;');
         if($optExtraLinkOpts){$linkSetupOpts['extraOpts']=$optExtraLinkOpts;} //cavcom 4-9-24
			print dbActionSelectSetup($linkSetupOpts); ?>
        </td>
        <?php if(@$newRow){print '</tr>';}
	break;
	case 'panel':
	case 'panelDisplay':
		$optHTML="";
		if($row[$optCol]){
			$optData=unserialize($row[$optCol],['allowed_classes'=>false]);
			foreach($optData as $optItem){if($optItem['action']){
				$optHTML.='<li style="margin-bottom:8px;">'.actionDisplay(array('data'=>$optItem['action'],'retTxtOnly'=>1)).'</li>';
			}}
		}
		$returnData.=cellDisplay(array('data'=>($optHTML?'<ol style="margin-left:8px;padding-left:8px;">'.$optHTML.'</ol>':''),'collapsableMenu'=>1,'showNone'=>0,'useGray'=>1));#,'align'=>'center','class'=>''
      if($route=='panelDisplay'){return $returnData;}
	break;
}

















?>