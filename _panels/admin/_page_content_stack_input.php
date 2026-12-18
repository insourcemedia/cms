<?php  ### initially created for ipoint.org, used in _page_setup script - 4/13/18 ###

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
$optCol=$stackColumn?$stackColumn:'contentStackData';
$optTitle=$stackTitle?$stackTitle:'Content Display';
$optAddTitle=$stackAddTitle?$stackAddTitle:'Add Content Item';
$optPfx='stk';
$optDoc='_page_content_stack_input.php';
$optDivWidth=700;
$optSkipDiv=$stackSkipDiv?$stackSkipDiv:0;
$optTblColCt=$stackTblColCt?$stackTblColCt:2; //setting this to 3 columns pushes any other inputs to the correct left align


//process according to route
switch($route){
	case 'panel': //used for control panel display - SEE _page_links_input.php usage in _page_setup on trustonehomemortgage.com as example
		/*if(!$GLOBALS['allPages']){ #error_log('setup all pages!');
			$GLOBALS['allPages']=array();
			$apRes=processDB('query',"SELECT `id`,`title`".($ttlCol?',`'.$ttlCol.'`':'')." FROM `".$srcTbl."`");
			#while($apRow=processDB('assoc',$apRes)){$GLOBALS['allPages']['_'.$apRow['id']]=$ttlCol&&$apRow[$ttlCol]?$apRow[$ttlCol]:($apRow['navTitle']?$apRow['navTitle']:$apRow['title']);}
			while($apRow=processDB('assoc',$apRes)){$GLOBALS['allPages']['_'.$apRow['id']]=$ttlCol&&$apRow[$ttlCol]?$apRow[$ttlCol]:$apRow['title'];}
		}
		$tbPageHTML=""; $tbPages=$row[$dstCol]?unserialize($row[$dstCol],['allowed_classes'=>false]):array(); 
		foreach($tbPages as $tbPage){#error_log($tbPage['recID']);
			if($GLOBALS['allPages']['_'.$tbPage['recID']]){
				$tbPageHTML.='<li style="padding:3px;"><a class="bodySmallHot" style="text-decoration:none;font-weight:normal;" target="_blank" href="'.prepActionLink($tbPage['recID'],'page','href').'">'.$GLOBALS['allPages']['_'.$tbPage['recID']].'</a></li>';
			}
		}
		#return $tbPageHTML;
		$returnData.=cellDisplay(array('data'=>$tbPageHTML,'showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));*/
	break;
	case 'process':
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
					'type'=>checkSlashes($GLOBALS[$optPfx.'_type_'.$rID],0,0,0,0,1,1),
					'title'=>checkSlashes($GLOBALS[$optPfx.'_title_'.$rID],0,0,0,0,1,1),
					'content'=>checkSlashes($GLOBALS[$optPfx.'_content_'.$rID],0,0,0,0,1,1),
					'date1'=>$GLOBALS[$optPfx.'_date1_'.$rID]?strtotime($GLOBALS[$optPfx.'_date1_'.$rID]):0,
					'date2'=>$GLOBALS[$optPfx.'_date2_'.$rID]?strtotime($GLOBALS[$optPfx.'_date2_'.$rID]):0,
					'dateFull'=>checkSlashes($GLOBALS[$optPfx.'_dateFull_'.$rID],0,0,0,0,1,1),
					'dateHide'=>checkSlashes($GLOBALS[$optPfx.'_dateHide_'.$rID],0,0,0,0,1,1),
					'target'=>checkSlashes($GLOBALS[$optPfx.'_target_'.$rID],0,0,0,0,1,1),
					'style'=>checkSlashes($GLOBALS[$optPfx.'_style_'.$rID],0,0,0,0,1,1)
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
                        <td class="bodyBold" align="center" style="width:140px;">Type</td>
                        <td class="bodyBold" align="center" style="width:500px;">Content</td>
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
                            $rTp=$item['type'];
                            $rTl=$item['title'];
                            $rCn=$item['content'];
                            $rD1=$item['date1']?date("n/j/y",$item['date1']):'';
                            $rD2=$item['date2']?date("n/j/y",$item['date2']):'';
                            $rDh=$item['dateHide'];
                            $rDf=$item['dateFull'];
                            $rTg=$item['target'];
                            $rSt=$item['style'];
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
                    <a href="javascript:void(0);" onclick="optAddLine('<?php print $optPfx; ?>',1);" style="font-size:12px;"><img 
                    id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; <?php print $optAddTitle; ?></a></div></td>
                    </tr>
                </table>
            </div>
            <!--<script type="text/javascript" src="/_js/sharedTableBuilderOpts.js"></script> - included in record_pop.php-->
            <script type="text/javascript">
                optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
                    [['rTp','type'],['rTl','title'],['rCn','content'],['rD1','date1'],['rD2','date2'],['rTg','target'],['rSt','style'],['rDh','dateHide'],['rDf','dateFull']], //content inputs array
                    [/*'image','thumb'*/], //file inputs array
                    '<?php print $optDoc; ?>', //processing script
                    1, //whether or not we're auto scrolling the page when new lines are added
                    1, //whether or not we're SKIPPING confirming item deletion
                    0 //whether or not we're using return key for add-new-line functionality
                );
				function stkChangeType(rID){
					//update content options 
					rVars=optVarObject('<?php print $optPfx; ?>',rID);
					$.post("/_panels/admin/<?php print $optDoc; ?>?route=contentInput",rVars,function(html){
						//grab a reference to the current row, and the options table cell
						curRow=optGetTR('<?php print $optPfx; ?>',rID,0);
						optTD=$("#<?php print $optPfx; ?>Table tr:eq("+curRow+") td:eq(3)");
						//insert the updated option HTML into this row
						optTD.html(html);
					});
				}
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
        <td align="left" class="bodyPlain" style="color:#622f2f;"><?php print $rTp; ?>
            <input type="hidden" name="<?php print $optPfx.'_type_'.$rID; ?>" id="<?php print $optPfx.'_type_'.$rID; ?>" value="<?php print $rTp; ?>" />
        </td>
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php $route='contentDisplay'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc); #display here is controlled by selected type value ?>
            <input type="hidden" name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
            <input type="hidden" name="<?php print $optPfx.'_date1_'.$rID; ?>" id="<?php print $optPfx.'_date1_'.$rID; ?>" value="<?php print $rD1; ?>" />
            <input type="hidden" name="<?php print $optPfx.'_date2_'.$rID; ?>" id="<?php print $optPfx.'_date2_'.$rID; ?>" value="<?php print $rD2; ?>" />
            <input type="hidden" name="<?php print $optPfx.'_dateFull_'.$rID; ?>" id="<?php print $optPfx.'_dateFull_'.$rID; ?>" value="<?php print $rDf?1:0; ?>" />
            <input type="hidden" name="<?php print $optPfx.'_dateHide_'.$rID; ?>" id="<?php print $optPfx.'_dateHide_'.$rID; ?>" value="<?php print $rDh?1:0; ?>" />
            <input type="hidden" name="<?php print $optPfx.'_target_'.$rID; ?>" id="<?php print $optPfx.'_target_'.$rID; ?>" value="<?php print $rTg; ?>" />
            <input type="hidden" name="<?php print $optPfx.'_style_'.$rID; ?>" id="<?php print $optPfx.'_style_'.$rID; ?>" value="<?php print $rSt; ?>" />
            <textarea name="<?php print $optPfx.'_content_'.$rID; ?>" id="<?php print $optPfx.'_content_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rCn; ?></textarea>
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
			<div class="fbTitles <?php print $rID; ?>_type_caption">Type:</div>
			<select name="<?php print $optPfx.'_type_'.$rID; ?>" id="<?php print $optPfx.'_type_'.$rID; ?>" onchange="stkChangeType('<?php print $rID; ?>');">
            	<option value="">-- Select One --</option>
				<?php //setup type options
                $stkOpts=array('Section Title','Event Dates','Text Block','Page Link','File Link','Media Link','Gallery Link','URL Link');
				foreach($stkOpts as $curOpt){print '<option value="'.$curOpt.'"'.($curOpt==$rTp?' selected':'').'>'.$curOpt.'</option>';}
                ?>
			</select>
        </td>
		<td align="left" valign="top">
			<?php $route='contentInput'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc); ?>
        </td>
        <?php if(@$newRow){print '</tr>';}
	break;
	case 'contentInput':
	case 'contentDisplay': #error_log('route: '.$route.', rTp: '.$rTp);
		$optHTML=''; $dsp=$route=='contentDisplay'?1:0; 
		switch($rTp){
			case 'Section Title':
				$optHTML.=$dsp?'<strong>'.$rTl.'</strong>':'<div class="fbTitles">Section Title:</div><input type="text" name="'.$optPfx.'_title_'.$rID.'" id="'.$optPfx.'_title_'.$rID.'" value="'.$rTl.'" style="width:98%;" />';
			break;
			case 'Text Block':
				#$optHTML.=$dsp?nl2br($rCn):'<div class="fbTitles">Text Block:</div><textarea name="'.$optPfx.'_content_'.$rID.'" id="'.$optPfx.'_content_'.$rID.'" style="width:98%;" rows="4">'.$rCn.'</textarea>';
				if($dsp){
					$optHTML.=nl2br($rCn).($rSt?'<div style="padding-top:2px;color:#5b2d0c;font-style:italic;">Show under callout box</div>':'');
				}else{
					$optHTML.='<div class="fbTitles">Text Block:</div><textarea name="'.$optPfx.'_content_'.$rID.'" id="'.$optPfx.'_content_'.$rID.'" style="width:98%;" rows="4">'.$rCn.'</textarea>
					<div style="padding-top:3px;"><input type="checkbox" name="'.$optPfx.'_style_'.$rID.'" id="'.$optPfx.'_style_'.$rID.'" value="1"'.($rSt?' checked':'').'><label for="'.$optPfx.'_style_'.$rID.'">Place this text below sidebar callout box</label></div>';
				}
			break;
			case 'Event Dates':
				if($dsp){ #error_log('rD1: '.$rD1.', rD2: '.$rD2);
					$optHTML.=prepDateRangeString($rD1,$rD2,0,0,0).($rCn?'<div style="padding-top:2px;">'.nl2br($rCn).'</div>':'').
					($rDf?'<div style="padding-top:2px;color:#990000;font-style:italic;">Event marked as full</div>':'').
					($rDh?'<div style="padding-top:2px;color:#5b2d0c;font-style:italic;">Hide from upcoming events page</div>':'');
				}else{
					$optHTML.='<table class="noPadTable" style="width:98%"><tr><td>
					<div class="fbTitles">Start Date:</div><input type="text" name="'.$optPfx.'_date1_'.$rID.'" id="'.$optPfx.'_date1_'.$rID.'" value="'.$rD1.'" style="width:100px" />&nbsp;(mm/dd/yy)
					</td><td><div class="fbTitles">End Date <span style="font-weight:normal;"> if applicable</span>:</div><input type="text" name="'.$optPfx.'_date2_'.$rID.'" id="'.$optPfx.'_date2_'.$rID.'" value="'.$rD2.'" style="width:100px" />&nbsp;(mm/dd/yy)
					</td></tr><tr><td colspan="2" style="padding-top:5px;"><div class="fbTitles">Description:</div><textarea name="'.$optPfx.'_content_'.$rID.'" id="'.$optPfx.'_content_'.$rID.'" style="width:98%;" rows="3">'.$rCn.'</textarea>
					</td></tr><tr><td colspan="2" style="padding-top:3px;"><input type="checkbox" name="'.$optPfx.'_dateFull_'.$rID.'" id="'.$optPfx.'_dateFull_'.$rID.'" value="1"'.($rDf?' checked':'').'><label for="'.$optPfx.'_dateFull_'.$rID.'">Mark this event date as full</label>'.
					'</td></tr><tr><td colspan="2" style="padding-top:1px;"><input type="checkbox" name="'.$optPfx.'_dateHide_'.$rID.'" id="'.$optPfx.'_dateHide_'.$rID.'" value="1"'.($rDh?' checked':'').'><label for="'.$optPfx.'_dateHide_'.$rID.'">Hide from upcoming events summary page</label>'.
					'</td></tr></table>';
				}
			break;
			case 'Page Link':
			case 'File Link':
			case 'Media Link':
			case 'Gallery Link':
			case 'URL Link':
				if($rTp!='URL Link'){
					$tpTitle=explode(' ',$rTp);
					$curItm=$rCn?explode('~',$rCn):array();
					if($dsp){
						$optHTML.=!$rCn?'[No '.$rTp.' Selected]':'<span style="color:#6f925e;">'.$tpTitle[0].'</span>: '.($rTl?$rTl:$curItm[2]).' ['.$rSt.']';
					}else{
						$itmLinks="";
						$dbCK=array(
							'Page Link'=>'_page_setup',
							'File Link'=>'_file_uploads',
							'Media Link'=>'_media_uploads',
							'Gallery Link'=>'_gallery_uploads'
						);
						$pDispOrder=$rTp=='Page Link'&&$_SESSION['sitePanels']['_page_setup']['assetOps']['listByDispOrder']?1:0;
						$lRes=processDB('query',"SELECT `id`,`title`,`action`".($pDispOrder?',`pageOrder`,`homePg`':'')." FROM `".$dbCK[$rTp]."` WHERE `approved`='1' ORDER BY ".($pDispOrder?"`pageOrder`='STAND ALONE', `pageOrder`+0 ASC, `title` ":"`title`")." ASC");
						while($lRow=processDB('assoc',$lRes)){
							$itmLinks.='<option value="'.$lRow['id'].'~'.$lRow['action'].'~'.str_replace('"','',$lRow['title']).'"'.($lRow['id']==$curItm[0]?' selected':'').'>'.
							($pDispOrder&&!$lRow['homePg']&&$lRow['pageOrder']!='STAND ALONE'?processOrderPos($lRow['pageOrder'],'decode').'. &#x203a; ':'').$lRow['title'].'</option>';
						}
						//alert if no resource selections were available
						if(!$itmLinks){
							$optHTML.='<div class="fbTitles">'.$rTp.':</div>[No '.$rTp.'s Available]';
						}else{
							$optHTML.='<div class="fbTitles">Link Title:</div><input type="text" name="'.$optPfx.'_title_'.$rID.'" id="'.$optPfx.'_title_'.$rID.'" value="'.$rTl.'" style="width:98%" />
							<div class="fbTitles" style="padding-top:5px;">'.$rTp.':</div><select id="'.$optPfx.'_content_'.$rID.'" name="'.$optPfx.'_content_'.$rID.'" style="width:98%"><option value="">-- Select One --</option>'.$itmLinks.'</select>';
						}
					}
				}else{ //URL link
					if($dsp){ 
						$optHTML.=!$rCn||!$rTl?'[Incomplete Link Setup]':'<a href="'.$rCn.'" target="_blank" style="font-weight:normal;color:#41556c;">'.$rTl.' &#x203a; <span style="color:#6f925e;">'.$rCn.'</span></a> ['.$rSt.']';
					}else{
						$optHTML.='
						<div class="fbTitles">Link Title:</div><input type="text" name="'.$optPfx.'_title_'.$rID.'" id="'.$optPfx.'_title_'.$rID.'" value="'.$rTl.'" style="width:98%" />
						<div class="fbTitles" style="padding-top:5px;">Link URL:</div><input type="text" name="'.$optPfx.'_content_'.$rID.'" id="'.$optPfx.'_content_'.$rID.'" value="'.$rCn.'" style="width:98%" />';
					}
				}
				if(!$dsp){
					$optHTML.='<table class="noPadTable"><tr><td style="padding-top:7px;">
					<div><span class="fbTitles">Link Style:</span></td><td style="padding-top:7px;"><input 
					type="radio" value="text" name="'.$optPfx.'_style_'.$rID.'" id="styleText" style="margin:0px 6px 0px 11px;"'.(!$rSt||$rSt=='text'?' checked':'').' /><label for="styleText">Text</label></td><td style="padding-top:7px;"><input 
					type="radio" value="button" name="'.$optPfx.'_style_'.$rID.'" id="styleButton" style="margin:0px 6px 0px 12px;"'.($rSt=='button'?' checked':'').' /><label for="styleButton">Button</label></div>
					</td></tr><tr><td style="padding-top:7px;padding-bottom:4px;">
					<div><span class="fbTitles">Link Window:</span></td><td style="padding-top:7px;padding-bottom:4px;"><input 
					type="radio" value="_self" name="'.$optPfx.'_target_'.$rID.'" id="targetSelf" style="margin:0px 6px 0px 11px;"'.(!$rTg||$rTg=='_self'?' checked':'').' /><label for="targetSelf">Same</label></td><td style="padding-top:7px;padding-bottom:4px;"><input 
					type="radio" value="_blank" name="'.$optPfx.'_target_'.$rID.'" id="targetBlank" style="margin:0px 6px 0px 12px;"'.($rTg=='_blank'?' checked':'').' /><label for="targetBlank">New</label></div>
					</td></tr></table>';
				}
			break;
			default:
				$optHTML=/*$route=='contentInput'?'<div class="fbTitles '.$rID.'_order_caption">&nbsp;</div>[select type]':*/'';
			break;
		}
		print $optHTML?$optHTML:(!$dsp?'<div class="fbTitles">&nbsp;</div>':'').'[No Content]';
	break;
}

















?>