<?php  ### created for MAS 4/3/20 ###
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//route, newRow, rID, rCt, rLn, rTl,rDs,  rTp, rDv, rCv, rMin_x, rMax_x, rTtl_x, rMsg_x
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,1,0,1,1); /*error_log($key.': '.$$key);*/ }
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}
	$rDv=!$rDv?0:intval($rDv); //make sure rDv is an integer for use below
}
 //set the option prefix variable for use below to make sure operation functions always target this table and its inputs

//setup variables for use below
$optCol=$optColumn?$optColumn:'surveyGroups';
$optTitle=$optTitle?$optTitle:'SURVEY SCORING GROUPS';
$optAddTitle=$optAddTitle?$optAddTitle:'Add Survey Result Group';
$optPfx='srv';
$optDoc='_form_survey_input.php';
$optDivWidth=1010;
$optSkipDiv=$optSkipDiv?1:0;

//various potential group types - used by display and input sections below
$typeSetup=array(
	'sts'=>array('Survey Total Score','Scoring based on total points available survey-wide. Use the <strong>#score#</strong> merge tag in group text fields to display the total score.'),
	'gts'=>array('Group Total Score','Scoring based on total points in questions assigned to this group. Use the <strong>#score#</strong> merge tag in group text fields to display the total score.'),
	'svc'=>array('Survey Value Count','Scoring based on total survey-wide answers with the indicated value. Use the <strong>#score#</strong> merge tag in group text fields to display the total score.'),
	'stc'=>array('Survey Text Count','Scoring based on total survey-wide answers with the indicated text. Use the <strong>#score#</strong> merge tag in group text fields to display the total score.')
);

$divInputs=array('rMin','rMax','rTtl','rMsg');

//process according to route
switch($route){
	case 'process': #$pTrack='process '.$optPfx.' data: '.date("n/j/y g:ia",time()); //it seems that occasionally some survey info records are being lost - track here for now
		//process related page data
		$GLOBALS['db__'.$optCol]=array();
		$GLOBALS['type__'.$optCol]="TEXT"; $optCt=0;
		//cycle through all variables looking for form input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,$optPfx.'_rID_')===0){$optCt++; #$pTrack.="\n".$curName.': '.$curContent;
				//get the ID value for this group
				$rID=strip_tags($curContent);
				$oID=intval($GLOBALS[$optPfx.'_order_'.$rID]);
				#if(array_key_exists($oID.'_',$GLOBALS['db__'.$optCol])){
				#	$pTrack.="\nALERT - duplicate order entry found - ".$oID."_\ncurrent rID: ".$rID.", saved rID: ".$GLOBALS['db__'.$optCol][$oID.'_']['rID'];
				#	$oID=count($GLOBALS['db__'.$optCol])+1;
				#}
				$rDv=intval($GLOBALS[$optPfx.'_divs_'.$rID]);
				//now capture all inputs related to this ID
				#checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0,$conformLineBreaks=0){
				$GLOBALS['db__'.$optCol][$oID.'_']=array(
					'rID'=>$rID,
					'order'=>checkSlashes($GLOBALS[$optPfx.'_order_'.$rID],0,0,0,1,0,1,1),
					'title'=>checkSlashes($GLOBALS[$optPfx.'_title_'.$rID],0,0,0,1,0,1,1),
					'desc'=>checkSlashes($GLOBALS[$optPfx.'_desc_'.$rID],0,0,0,1,0,1,1),
					'type'=>checkSlashes($GLOBALS[$optPfx.'_type_'.$rID],0,0,0,1,0,1,1),
					'ctVal'=>checkSlashes($GLOBALS[$optPfx.'_ctVal_'.$rID],0,0,0,1,0,1,1),
					'color'=>checkSlashes($GLOBALS[$optPfx.'_color_'.$rID],0,0,0,1,0,1,1),
					'divs'=>$rDv
				);
				for($i=1;$i<=$rDv;$i++){
					foreach($divInputs as $ipNm){
						$GLOBALS['db__'.$optCol][$oID.'_'][$ipNm.'_'.$i]=checkSlashes($GLOBALS[$optPfx.'_'.$ipNm.'_'.$i.'_'.$rID],0,0,0,1,0,1,1);
					}
				}
			}
		}
		//finally, sort and serialize the array for database insertion
		ksort($GLOBALS['db__'.$optCol],SORT_NUMERIC);
		#$pTrack.="\n".$optPfx.' processed IDs: '.$optCt.', sorted array length: '.count($GLOBALS['db__'.$optCol]);
		$GLOBALS['db__'.$optCol]=serialize($GLOBALS['db__'.$optCol]);
		//write the tracking information to the error log AND a permanent record  - send alert email if a problem was flagged, OR in this case, if the group count does NOT = 12
		/*file_put_contents($_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/'.$optPfx.'_update_log.txt',$pTrack."\n\n",FILE_APPEND); error_log($pTrack);
		if(strpos($pTrack,'ALERT')!==false||($GLOBALS['masSite'] && count($GLOBALS['db__'.$optCol])!=11)){
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Survey Group Data saving error";
			$GLOBALS['Recipient']=accessData('masterEmail');
			$GLOBALS['Message']=$pTrack;
			$result=sendEmail("generalForm",accessData('liveServer')?0:1);
		}*/
	break;
	case 'setup': 
		 ob_start(); ?>
        <!--begin image inputs-->
        <?php if(!$optSkipDiv){ ?><tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:16px;padding-bottom:11px;<?php 
		if(!$optSkipDiv){ ?>border-top:1px solid rgb(180,180,180);<?php } ?>"><?php print $optTitle; ?></td></tr>
       	<tr>
        <td colspan="2" class="bodyPlain divTableAjaxBkgd" align="center" style="">
        	<div id="<?php print $optPfx; ?>inputsDispDiv" style="position:relative;width:<?php print $optDivWidth; ?>px;"><!--this div needed for positioning upload buttons-->
                <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:<?php print $optDivWidth; ?>px;">
                    <tr class="tableHeaderAjax">
                        <td class="bodyBold" align="center" style="width:10px;">Rmv</td>
                        <td class="bodyBold" align="center" style="width:10px;">Edit</td>
                        <td class="bodyBold" align="center" style="width:10px;">Order</td>
                        <td class="bodyBold" align="center" style="width:240px;">Title&nbsp;&amp;&nbsp;Description</td>
                        <td class="bodyBold" align="center" style="width:130px;">Type&nbsp;&amp;&nbsp;Divisions</td>
                        <td class="bodyBold" align="center" style="width:620px;">Range Data</td>
                    </tr>
                    <!--form input lines will be added here-->
                    <?php
                    #if($recordID && @$row["volunteering"] && $row["volunteering"]!='a:0:{}'){
                    if($recordID){
                        $newRow=1;
                        $route='display';
                        $rLn=0;
                        $invOpts=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array();
                        $rCt=count($invOpts);
                        foreach($invOpts as $item){
                            $rLn++;
                            $rID=$item['rID'];
							$rLn=$item['order'];
                            $rTl=$item['title'];
                            $rDs=$item['desc'];
                            $rTp=$item['type'];
                            $rDv=intval($item['divs']);
                            $rCv=$item['ctVal'];
                            $rCl=$item['color'];
							for($i=1;$i<=$rDv;$i++){
								foreach($divInputs as $ipNm){
									$var=$ipNm.'_'.$i; $$var=$item[$var];
								}
							}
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
            <script>
                optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
                    [['rTl','title'],['rDs','desc'],['rTp','type'],['rCv','ctVal'],['rCl','color'],['rDv','divs',['rMin','rMax','rTtl','rMsg']]], //content inputs array - sub arrays added for MAS survey - 4/5/20
                    [/*'image','thumb'*/], //file inputs array
                    '<?php print $optDoc; ?>', //processing script
                    1, //whether or not we're auto scrolling the page when new lines are added
                    0, //whether or not we're SKIPPING confirming item deletion
                    0 //whether or not we're using return key for add-new-line functionality
                );
            </script>
			<script>
                function groupTypeUpdate(selVal){
                    $("#surveySelectVal").css('display',selVal=='svc'||selVal=='stc'?'block':'none');
                    $("#surveyGraphColor").css('display',selVal!='svc'&&selVal!='stc'?'block':'none');
                    $(".groupTypeDesc").css('display','none');
                    if(selVal!=''){$("#"+selVal+"_description").css('display','block');}
                }
                function groupDivsUpdate(selVal){
                    $("#groupDivsTableDiv").css('display',selVal==''?'none':'block');
                    selVal=(selVal==''?0:parseInt(selVal))+1; //compensate for title row which is always in the table
                    curRows=$("#groupDivsTable tr").length; //console.log('selVal: '+selVal+', curRows: '+curRows);
                    if(curRows>selVal){
                        for(i=curRows;i>=selVal;i--){$("#groupDivsTable tr:eq("+i+")").remove();}
                    }
                    if(curRows<selVal){
                        for(i=curRows;i<selVal;i++){
                            addHTML=$("#groupDivsTemplate tr").html().replace(/#/g,i); //console.log(addHTML);
                            $("#groupDivsTable tr:eq("+(i-1)+")").after('<tr>'+addHTML+'</tr>');
                        }
                    }
                }
            </script>
        </td> 
        </tr>
        <tr><td colspan="2" class="divTableAjaxBkgd" style="padding:0;"><div style="height:15px;"></div></td></tr>
        <!--end option inputs-->
        <?php $optSetupHTML=ob_get_clean(); print $optSetupHTML;
	break;
	case 'display':
		if(@$newRow){print '<tr>';} 
		$zIndexMaster=(10000-($rLn*50));
		?>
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
        <td align="left" class="bodyPlain" valign="top">
			<table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%" style="margin-bottom:10px;">
            	<tr><td class="bodyBold" style="color:#41556c;">Title:</td></tr><tr><td style="color:#7b3d1e;font-style:italic;"><?php print $rTl?nl2br($rTl):'<span style="color:#990000">No Group Title</span>'; ?></td></tr>
            </table>
            <?php if($rDs){ ?>
            <table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%">
            	<tr><td class="bodyBold" style="color:#41556c;">Description:</td></tr><tr><td style="color:#41556c;"><?php #print $rDs?nl2br($rDs):'<span style="color:#990000">No Description</span>';
				if(strlen($rDs)<140){
					print nl2br($rDs);
				}else{
					$togID='desc_'.$rID;
					print '
					<div style="position:relative;z-index:'.($zIndexMaster+1000).';"><a class="bodySmallHot" 
					href="javascript:void(0);" onclick="'."opener.toggleContDiv('".$togID."','Hide|1','','Show','','popWin',250);".'" style="text-decoration:none;"><nobr><img 
					name="divTogSign_'.$togID.'" id="divTogSign_'.$togID.'" src="/_images/shared/arrowB_closed.gif" 
					alt="" border="0" style="margin-right:3px;" align="baseline" /><span style="text-decoration:underline;" id="divTogTitle_'.$togID.'">Show</span></nobr></a></div>
					<div name="contDiv_'.$togID.'" id="contDiv_'.$togID.'" 
					style="display:none;margin:-16px 0px 0px -16px;min-width:90px;background-color:#fff;border:1px solid rgb(150,150,150);text-align:left;position:absolute;z-index:'.($zIndexMaster+999).';" class="dropShadSM">
						<div style="padding-top:17px;" class="barGray">
							<div style="border-top:1px solid rgb(150,150,150);background-color:#fff;text-align:left;padding:6px 6px 7px 6px;">'.nl2br($rDs).'</div>
						</div>
					</div>';
				} ?></td></tr>
            </table>
            <?php } ?>
            <input type="hidden" name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
            <input type="hidden" name="<?php print $optPfx.'_desc_'.$rID; ?>" id="<?php print $optPfx.'_desc_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rDs); ?>" />
        </td>
        <td align="left" class="bodyPlain" valign="top">
			<table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%" style="margin-bottom:10px;">
            	<tr><td class="bodyBold" style="color:#41556c;">Type:</td></tr><tr><td style="color:#41556c;white-space:nowrap;"><?php print $rTp?$typeSetup[$rTp][0]:'<span style="color:#990000">No Type Selected</span>'; ?></td></tr>
            </table>
            <?php if($rTp=='svc'){ ?>
            <table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%" style="margin-bottom:10px;">
            	<tr><td class="bodyBold" style="color:#41556c;">Count Value:</td></tr><tr><td style="color:#41556c;"><?php print $rCv!==''?$rCv:'<span style="color:#990000">No Count Value</span>'; ?></td></tr>
            </table>
            <?php } if($rTp=='stc'){ ?>
            <table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%" style="margin-bottom:10px;">
            	<tr><td class="bodyBold" style="color:#41556c;">Count Text:</td></tr><tr><td style="color:#41556c;"><?php print $rCv!==''?$rCv:'<span style="color:#990000">No Count Text</span>'; ?></td></tr>
            </table>
            <?php } ?>
            <table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%">
            	<tr><td class="bodyBold" style="color:#41556c;">Range Divisions:</td></tr><tr><td style="color:#41556c;"><?php print $rDv?$rDv.' Scoring Range'.($rDv!=1?'s':''):'<span style="color:#990000">No Divisions Selected</span>'; ?></td></tr>
            </table>
            <?php if($rTp!='svc'&&$rTp!='stc'){ ?>
            <table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%">
            	<tr><td class="bodyBold" style="color:#41556c;">Graph Color:</td></tr><tr><td style="color:#41556c;"><?php print $rCl?'<div style="background:#'.$rCl.';height:13px;width:100%;border-radius:2px;"></div>':'<span style="color:#990000">No Color Selected</span>'; ?></td></tr>
            </table>
            <?php } ?>
        	<input type="hidden" name="<?php print $optPfx.'_type_'.$rID; ?>" id="<?php print $optPfx.'_type_'.$rID; ?>" value="<?php print $rTp; ?>" />
            <input type="hidden" name="<?php print $optPfx.'_ctVal_'.$rID; ?>" id="<?php print $optPfx.'_ctVal_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rCv); ?>" />
            <input type="hidden" name="<?php print $optPfx.'_divs_'.$rID; ?>" id="<?php print $optPfx.'_divs_'.$rID; ?>" value="<?php print $rDv; ?>" />
        	<input type="hidden" name="<?php print $optPfx.'_color_'.$rID; ?>" id="<?php print $optPfx.'_color_'.$rID; ?>" value="<?php print $rCl; ?>" />
            <?php //add an extra hidden input for use by _form_input script to allow results group assignment if available
			if($rTp=='gts'){ ?><input type="hidden" class="gts_opt" id="gts_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rTl).'|'.$rID; ?>" /><?php } ?>
        </td>
        <td align="left" class="bodyPlain" valign="top">
        	<?php if($rDv>0){ ?>
            <table border="0" cellpadding="0" cellspacing="0" class="formTableInner" width="100%">
                <tr><td width="15%" class="bodyBold" style="color:#41556c;">Range&nbsp;%</td><td width="30%" class="bodyBold" style="color:#41556c;">Range Title</td><td width="55%" class="bodyBold" style="color:#41556c;">Range Message</td></tr>
                <?php  # USE SHOW/HIDE TOGGLE FOR RANGE MESSAGE ?
				for($i=1;$i<=$rDv;$i++){
					print '<tr>';
					foreach($divInputs as $ipNm){
						$var=$ipNm.'_'.$i; $varVal=$$var; $dispHTML.='<input type="hidden" name="'.$optPfx.'_'.$var.'_'.$rID.'" id="'.$optPfx.'_'.$var.'_'.$rID.'" value="'.str_replace('"','&quot;',$varVal).'" />';
						if($ipNm=='rMin'||$ipNm=='rMax'){$dispHTML.=($varVal?$varVal:'0').'%'.($ipNm=='rMin'?'-':'');}
						else{$dispHTML.=$$var;}
						if($ipNm!='rMin'){
							if(!$varVal){$dispHTML='<span style="color:#ccc;">--</span>';}
							elseif($ipNm!='rMsg'){$dispHTML=nl2br($dispHTML);}
							else{
								$togID=$var.'_'.$rID; 
								#$zIndex1=((($rDv-$i)+1)*2)+(10000-($rLn*50)); $zIndex2=$zIndex1-1; #error_log($rLn.', '.$zIndex1.', '.$zIndex2);
								$zIndex1=((($rDv-$i)+1)*2)+$zIndexMaster; $zIndex2=$zIndex1-1; 
								$dispHTML='<div style="position:relative;z-index:'.$zIndex1.';"><a class="bodySmallHot" 
								href="javascript:void(0);" onclick="'."opener.toggleContDiv('".$togID."','Hide|1','','Show','','popWin',250);".'" style="text-decoration:none;"><nobr><img 
								name="divTogSign_'.$togID.'" id="divTogSign_'.$togID.'" src="/_images/shared/arrowB_closed.gif" 
								alt="" border="0" style="margin-right:3px;" align="baseline" /><span style="text-decoration:underline;" id="divTogTitle_'.$togID.'">Show</span></nobr></a></div>
								<div name="contDiv_'.$togID.'" id="contDiv_'.$togID.'" 
								style="display:none;margin:-16px 0px 0px -16px;min-width:90px;background-color:#fff;border:1px solid rgb(150,150,150);text-align:left;position:absolute;z-index:'.$zIndex2.';" class="dropShadSM">
									<div style="padding-top:17px;" class="barGray">
										<div style="border-top:1px solid rgb(150,150,150);background-color:#fff;text-align:left;padding:6px 6px 7px 6px;">'.$dispHTML.'</div>
									</div>
								</div>';
							}
							print '<td style="color:#41556c;">'.$dispHTML.'</td>';
							$dispHTML="";
						}
					}
					print '</tr>';
				}
				?>
            </table>
            <?php } ?>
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
        <td align="center" valign="top">
            <div class="fbTitles <?php print $rID; ?>_title_caption">Group Title:</div>
            <textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>"  style="width:185px;" rows="3"><?php print $rTl; ?></textarea>
            
            <div class="fbTitles <?php print $rID; ?>_desc_caption" style="padding-top:10px;">Group Description:</div>
            <textarea name="<?php print $optPfx.'_desc_'.$rID; ?>" id="<?php print $optPfx.'_desc_'.$rID; ?>"  style="width:185px;" rows="7"><?php print $rDs; ?></textarea>
        </td>
        <td align="center" valign="top">
            <div style="width:144px;overflow:hidden;">
                <div class="fbTitles <?php print $rID; ?>_type_caption">Group Type:</div>
               	<select name="<?php print $optPfx.'_type_'.$rID; ?>" id="<?php print $optPfx.'_type_'.$rID; ?>" style="width:100%;" onchange="groupTypeUpdate($(this).val());">
                    <option value="">- Select Type -</option>
                    <?php foreach($typeSetup as $k => $v){
                        print '<option value="'.$k.'"'.($rTp==$k?' selected':'').'>'.$v[0].'</option>';
                    } ?>
                </select>
                <div id="surveySelectVal" style="padding-top:10px;display:<?php print $rTp=='svc'||$rTp=='stc'?'block':'none'; ?>;">
                    <div class="fbTitles <?php print $rID; ?>_ctval_caption">Value to Count:</div>
                    <input type="text" name="<?php print $optPfx.'_ctVal_'.$rID; ?>" id="<?php print $optPfx.'_ctVal_'.$rID; ?>" value="<?php print str_replace('"','&quot;',$rCv); ?>" style="width:100%;" />
                </div>
                <div style="padding-top:10px;font-size:11px;color:#CC6600;">
                	<?php foreach($typeSetup as $k => $v){print '<div id="'.$k.'_description" class="groupTypeDesc" style="display:'.($rTp==$k?'block':'none').'">'.$v[1].'</div>'; } ?>
                </div>
                <div style="padding:10px 0;">
                    <div class="fbTitles <?php print $rID; ?>_divs_caption">Range Divisions:</div>
                    <select name="<?php print $optPfx.'_divs_'.$rID; ?>" id="<?php print $optPfx.'_divs_'.$rID; ?>" style="width:100%;" onchange="groupDivsUpdate($(this).val());">
                        <option value="">- Select Divisions -</option>
                        <?php
                        for($i=1;$i<=10;$i++){
                            print '<option value="'.$i.'"'.($rDv==$i?' selected':'').'>'.$i.'</option>';
                        } ?>
                    </select>
                </div>
                <div id="surveyGraphColor" style="display:<?php print $rTp=='svc'||$rTp=='stc'?'none':'block'; ?>">
                    <div class="fbTitles <?php print $rID; ?>_color_caption">Graph Color Hex:</div>
                    #<input type="text" name="<?php print $optPfx.'_color_'.$rID; ?>" id="<?php print $optPfx.'_color_'.$rID; ?>" value="<?php print $rCl; ?>" style="width:65%;" />
                </div>
            </div>
        </td>
        <td align="center" valign="top">
            <div id="groupDivsTableDiv" style="display:<?php print $rDv>0?'block':'none'; ?>;">
                <table border="0" cellpadding="0" cellspacing="0" class="formTableInner" id="groupDivsTable" style="width:100%;">
                    <tr><td class="fbTitles" style="padding-top:0;">Range&nbsp;%</td><td class="fbTitles" style="padding-top:0;">Range Title</td><td class="fbTitles" style="padding-top:0;">Range Message</td></tr>
                    <?php ob_start(); //setup group division row template ?>
                    <tr>
                        <td valign="top"><input type="text" value="rMin_val" style="width:28px;" name="<?php print $optPfx.'_rMin_#_'.$rID; ?>" id="<?php print $optPfx.'_rMin_#_'.$rID; ?>"
                         />&nbsp;-&nbsp;<input type="text" value="rMax_val" style="width:28px;" name="<?php print $optPfx.'_rMax_#_'.$rID; ?>" id="<?php print $optPfx.'_rMax_#_'.$rID; ?>" /></td>
                        <td><textarea name="<?php print $optPfx.'_rTtl_#_'.$rID; ?>" id="<?php print $optPfx.'_rTtl_#_'.$rID; ?>"  style="width:125px;" rows="4">rTtl_val</textarea></td>
                        <td><textarea name="<?php print $optPfx.'_rMsg_#_'.$rID; ?>" id="<?php print $optPfx.'_rMsg_#_'.$rID; ?>"  style="width:285px;" rows="4">rMsg_val</textarea></td>
                    </tr>
                    <?php $trTemplate=ob_get_clean(); 
					for($i=1;$i<=$rDv;$i++){
						$dvTemplate=str_replace('#',$i,$trTemplate);
						foreach($divInputs as $ipNm){
							$var=$ipNm.'_'.$i;
							$dvTemplate=str_replace($ipNm.'_val',$$var,$dvTemplate);
						}
						print $dvTemplate;
					}
					?>
                </table>
            </div>
            <table id="groupDivsTemplate" style="display:none;">
            	<?php 
				$dvTemplate=$trTemplate;
				foreach($divInputs as $ipNm){$dvTemplate=str_replace($ipNm.'_val','',$dvTemplate);}
				print $dvTemplate;
				?>
            </table>
        </td>
        <?php if(@$newRow){print '</tr>';}
	break;
}

















?>