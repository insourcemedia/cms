<?php 
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
   foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,1,1,1); /*error_log($key.': '.$val);*/}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}

//process according to route
switch($route){
	case 'process':
		$fbPmtRound=accessData('formBuilderPaymentsRound'); //1-4-22 HODAG - optional rounding of payment values
		#$orderAdd=0;
		//process related page data
		$GLOBALS['db__formInputs']=array();
		$GLOBALS['type__formInputs']="TEXT";
		//cycle through all variables looking for form input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,'rID_')===0){
				$rID=strip_tags($curContent); //get the ID value for this group
				$oID=intval($GLOBALS['order_'.$rID])*1000;#+$orderAdd;
				$GLOBALS['db__formInputs'][$oID.'_']=array(
					'rID'=>$rID,
					'order'=>($oID/1000), #checkSlashes($GLOBALS['order_'.$rID],0,0,0,0,1,1),
					'dispType'=>checkSlashes($GLOBALS['dispType_'.$rID],0,0,0,0,1,1),
					'dispCond'=>checkSlashes($GLOBALS['dispCond_'.$rID],0,0,0,0,1,1),
					'repGroup'=>checkSlashes($GLOBALS['repGroup_'.$rID],0,0,0,0,1,1),
					'repHide'=>checkSlashes($GLOBALS['repHide_'.$rID],0,0,0,0,1,1),
					'question'=>checkSlashes(trim($GLOBALS['question_'.$rID]),0,0,0,1,1,1),
					'prefix'=>checkSlashes(trim($GLOBALS['prefix_'.$rID]),0,0,0,1,1,1),
					'suffix'=>checkSlashes(trim($GLOBALS['suffix_'.$rID]),0,0,0,1,1,1),
					'type'=>checkSlashes($GLOBALS['type_'.$rID],0,0,0,0,1,1),
					'req'=>checkSlashes($GLOBALS['req_'.$rID],0,0,0,0,1,1),
					'fileTitle'=>checkSlashes($GLOBALS['fileTitle_'.$rID],0,0,0,1,1,1),
					'layoutOpts'=>checkSlashes($GLOBALS['layoutOpts_'.$rID],0,0,0,1,1,1),
					'natWidth'=>checkSlashes($GLOBALS['natWidth_'.$rID],0,0,0,1,1,1),
					#'cssBtn'=>checkSlashes($GLOBALS['cssBtn_'.$rID],0,0,0,1,1,1),
					'scored'=>intval($GLOBALS['scored_'.$rID]),
					'scoreGroup'=>intval($GLOBALS['scoreGroup_'.$rID]),
					'payments'=>intval($GLOBALS['payments_'.$rID]),
					'pmtShow'=>intval($GLOBALS['pmtShow_'.$rID]),
					'pmtQty'=>intval($GLOBALS['pmtQty_'.$rID]),
					'qtyTtl'=>checkSlashes($GLOBALS['qtyTtl_'.$rID],0,0,0,1,1,1),
					'optsAsCols'=>intval($GLOBALS['optsAsCols_'.$rID]),
               'nonZero'=>intval($GLOBALS['nonZero_'.$rID])
				);
				//now add any available options
				$optMinCt=explode(" ",$GLOBALS['type_'.$rID]); $optMinCt=intval($optMinCt[0]);
				$optCt=0; $optCk=1;
				while($optCk==1){
					$optCt++;
					if($GLOBALS['opt_'.$optCt.'_'.$rID]||$optCt<=$optMinCt){
						$GLOBALS['db__formInputs'][$oID.'_']['opt_'.$optCt]=checkSlashes(trim($GLOBALS['opt_'.$optCt.'_'.$rID]),0,0,0,1,1,1);
						if(isset($GLOBALS['opt_'.$optCt.'ans_'.$rID])||$GLOBALS['scored_'.$rID]){ //add correct answer if applicable - answer values here are always numbers - either for quiz, survey or payment purposes
							$ansVal=!$GLOBALS['payments_'.$rID]||$fbPmtRound?round(floatval($GLOBALS['opt_'.$optCt.'ans_'.$rID])):number_format(floatval($GLOBALS['opt_'.$optCt.'ans_'.$rID]),2,'.',''); #error_log($ansVal);
							$GLOBALS['db__formInputs'][$oID.'_']['opt_'.$optCt.'ans']=$ansVal;
						}
					}elseif($optCt>$fbMinOptCk){$optCk=0;}
				}
				//1-4-22 HODAG - if the current input has payment values, and a quantity input should be used, ADD that input here AUTOMATICALLY and increase the overall display ordering by 1
				if($GLOBALS['payments_'.$rID]&&$GLOBALS['pmtQty_'.$rID]){ #$orderAdd+=1; 
					#$GLOBALS['db__formInputs'][($oID+1).'_']=array(
               $GLOBALS['db__formInputs'][($oID+9).'_']=array( //10-13-23 - CREATE A HIGH ORDER INCREMENT VALUE FOR THIS DYNAMIC INPUT - it doesn't really control actual order placement, but must be higher than any real input to not interfere with conditionals
                  'rID' => $GLOBALS['db__formInputs'][$oID.'_']['rID'].'9', //the rID value must NEVER CHANGE since it is used to associate qty with item in submitted forms - so create it based on the associated input rID
						'order' => ($oID+9),
						'dispType' => 'In-Line',
						'question' => $GLOBALS['db__formInputs'][$oID.'_']['qtyTtl']?$GLOBALS['db__formInputs'][$oID.'_']['qtyTtl']:'Quantity',
						'type' => 'Tiny Line',
						'req' => $GLOBALS['db__formInputs'][$oID.'_']['req'],
						'opt_3' => 'numReq',
						'preset' => 1,
						'pmtQtyInput' => $rID,
                  'optsAsCols'=>$GLOBALS['db__formInputs'][$oID.'_']['optsAsCols']
					);
				}
			}
		}
		ksort($GLOBALS['db__formInputs'],SORT_NUMERIC); 
      //10-13-23 REMOVE EXTRA key numeric padding here - needed to initially keep any pmyQtyInputs in place for initial sort, but then revert all other inputs to normal correct ordering
		$fTmp=$GLOBALS['db__formInputs']; $GLOBALS['db__formInputs']=array();
      foreach($fTmp as $k => $v){#error_log($k);
         $k=intval($k)/($v['pmtQtyInput']?1:1000); $GLOBALS['db__formInputs'][$k.'_']=$v;
      }
      $GLOBALS['db__formInputs']=serialize($GLOBALS['db__formInputs']);	
	break;
	case 'setup':
		ob_start(); ?>
		<!--begin form builder inputs-->
			<tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
			<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;border-top:1px solid rgb(150,150,150);">FORM INPUTS<?php 
			if(accessData('formBuilderMergeTags')){ ?> <span>&nbsp;&rsaquo;&nbsp;</span>
				<a href="javascript:void(0);" onclick="fbToggleMergeTags();" id="fbTogMergeTagsBtn"><span>Show</span> Merge Tags</a>
                <script type="text/javascript">
					var fbMergeTogState='none';
					function fbToggleMergeTags(){
						fbMergeTogState=fbMergeTogState=='none'?'block':'none';
						$(".fbMergeTags").css('display',fbMergeTogState);
						$("span","#fbTogMergeTagsBtn").html(fbMergeTogState=='none'?"Show":"Hide");
						
					}
				</script>
			<?php } ?></td></tr>
			<tr>
			<td colspan="2" class="bodyPlain divTableAjaxBkgd" align="center">
				<table border="0" cellpadding="0" cellspacing="0" id="fbTable" class="formTable" style="background:#fff;width:1010px;">
				  <tr class="tableHeaderAjax">
					<td class="bodyBold" align="center" style="width:10px;">Rmv</td>
					<td class="bodyBold" align="center" style="width:10px;">Edit</td>
					<td class="bodyBold" align="center" style="width:10px;">Order</td>
					<td class="bodyBold" align="left" style="width:100px;">Display</td>
					<td class="bodyBold" align="left" style="width:320px;">Title or Question</td>
					<td class="bodyBold" align="left" style="width:160px;">Type</td>
					<td class="bodyBold">Options<span class="fbQuizLabels" style="display:<?php print $row['quiz']?'inline':'none'; ?>;"> / <span style="color:#006600;">Correct Answers</span></span></td>
					<td class="bodyBold" align="center" style="width:10px;">Required</td>
					</tr>
					<!--form input lines will be added here-->
					<?php
					if((!$recordID && !empty($defInputs)) || ($recordID && @$row["formInputs"] && $row["formInputs"]!='a:0:{}')){
						$fbSurvey=$row['survey'];
						$fbQuiz=$row['quiz'];
						$fbPayments=$row['payments'];
						$fInputs=unserialize(!$recordID && !empty($defInputs)?$defInputs:$row["formInputs"],['allowed_classes'=>false]); //$defInputs added for WWITM 3-8-24

						//1-4-22 HODAG - REMOVE any automatically added payment quantity inputs
						foreach($fInputs as $fk => $fb){
							if($fb['pmtQtyInput']){unset($fInputs[$fk]);}
						}

						$rCt=count($fInputs);
						$newRow=1; $init=1; $lnCt=0;
						$route='display';
						foreach($fInputs as $fb){ $lnCt++;
							//setup line variables
							$rID=$fb['rID'];
							$rLn=$lnCt;#$fb['order'];
							$rDt=$fb['dispType'];
							$rDc=$fb['dispCond'];
							$rGp=$fb['repGroup'];
							$rHd=$fb['repHide'];
							$rQu=$fb['question'];
							$rPx=$fb['prefix'];
							$rSx=$fb['suffix'];
							$rTp=$fb['type'];
							$rRq=$fb['req'];
							$rFt=$fb['fileTitle'];
							$rLo=$fb['layoutOpts'];
							$rNw=$fb['natWidth'];
							#$rBt=$fb['cssBtn'];
							$rSc=$fb['scored'];
							$rSg=$fb['scoreGroup'];
							$rPm=$fb['payments'];
							$rPs=$fb['pmtShow'];
							$rPq=$fb['pmtQty'];
							$rQt=$fb['qtyTtl'];
							$rOc=$fb['optsAsCols'];
							$rNz=$fb['nonZero'];
							//show option inputs
							$optMinCt=explode(" ",$rTp); $optMinCt=intval($optMinCt[0]);
							$optCt=0; $optCk=1;
							while($optCk==1){
								$optCt++;
								if($fb['opt_'.$optCt]||$optCt<=$optMinCt){
									$GLOBALS["rOp".$optCt.$rID]=$fb['opt_'.$optCt];
									if(isset($fb['opt_'.$optCt.'ans'])){$GLOBALS["rOp".$optCt.'ans'.$rID]=$fb['opt_'.$optCt.'ans'];} //add correct answer if applicable - may be something other than 1 - for now, answer values here are always numbers - either for quiz, survey or payment purposes
								}elseif($optCt>$fbMinOptCk){$optCk=0;}
							}
							include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_input.php");
						}
					}
					?>
				</table>
				<table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:1010px;">
					<tr>
					<td align="center"><div style="padding:4px 0px 4px 9px;white-space:nowrap;"><a href="javascript:void(0);" onclick="fbAddLine(1);" style="font-size:12px;"><img 
					id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; Add New Form Input</a><!-- &nbsp;&nbsp;<span style="font-weight:bold;">|</span>&nbsp;&nbsp; <a href="#" style="font-size:12px;"><img 
					id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_edit_norm.gif" border="0" alt="" />&nbsp; Preview Form</a>--></div></td>
					</tr>
				</table>
			   <script type="text/javascript">
               
					var fbMinOptCk=<?php print accessData('formBuilderMinOptCk'); ?>;
               var fbAltConfigType='<?php print $row['quiz']?'Quiz':($row['survey']?'Survey':($row['payments']?'Payments':'')); ?>';
					var fbAltConfigOpts=['Quiz','Survey','Payments'];
               var fbMultiConditionals=<?php print accessData('formBuilderMultiConditional')?1:0; //6-13-23 NFI ?>;
					
					//configure currently selected alt form type - DONT let survey/quiz/payment form types exist at the same time
					function fbAltConfigToggle(fbConfigOpt){//console.log('fbAltConfigToggle, fbConfigOpt: '+fbConfigOpt);
						fbAltConfigType=$("#db__"+(fbConfigOpt.toLowerCase())).prop('checked')?fbConfigOpt:'';//console.log(fbAltConfigType);
						for(i in fbAltConfigOpts){
							ckConfigOpt=fbAltConfigOpts[i]; 
							$("#db__"+(ckConfigOpt.toLowerCase())).prop('checked',fbAltConfigType==ckConfigOpt?1:0);
							$(".fb"+ckConfigOpt+"Labels").css('display',ckConfigOpt=='Quiz'&&fbAltConfigType==ckConfigOpt?'inline':'none'); //survey and payments labels are controlled by current status per input
							$(".fb"+ckConfigOpt+"Inputs").css('visibility',fbAltConfigType==ckConfigOpt?'visible':'hidden');
							$(".fb"+ckConfigOpt+"AnsDisp").css('color',fbAltConfigType==ckConfigOpt?'#006600':'');
						}
					}
					
					//init alt config type call
					if($("#db__quiz").length>0||$("#db__survey").length>0||$("#db__payments").length>0){fbAltConfigToggle(fbAltConfigType);}
					
					function scoreInputsToggle(ckID){
						//$(".fbInputScoreSpan_"+ckID).css('display',($("#scored_"+ckID).prop('checked')?'inline':'none'));
						$(".fbInputScoreSpan_"+ckID).css('visibility',$("#scored_"+ckID).prop('checked')?'visible':'hidden');
						$(".fbInputScoreDiv_"+ckID).css('display',$("#scored_"+ckID).prop('checked')?'block':'none');
						$(".fbSurveyLabels").css('display',$("#scored_"+ckID).prop('checked')?'inline':'none');
					}

					function paymentsInputsToggle(ckID){
						//$(".fbInputPmtSpan_"+ckID).css('display',($("#payments_"+ckID).prop('checked')?'inline':'none'));
						$(".fbInputPmtSpan_"+ckID).css('visibility',$("#payments_"+ckID).prop('checked')?'visible':'hidden');
						$(".pmtOptsDiv_"+ckID).css('display',$("#payments_"+ckID).prop('checked')?'block':'none');
						$(".fbPaymentsLabels").css('display',$("#payments_"+ckID).prop('checked')?'inline':'none');
						if($("#payments_"+ckID).prop('checked')==false){$(".fbPaymentsInputs input").val('');}//clear any previous payment data
                  paymentsQtyTitleToggle(ckID);
					}

               function paymentsQtyTitleToggle(ckID){
						$(".pmtOptsQtyTitleDiv_"+ckID).css('display',$("#payments_"+ckID).prop('checked')&&$("#pmtQty_"+ckID).prop('checked')?'block':'none');
               }
					
					function scoreGroupAssocSelect(ckID,ckSg){//console.log('scoreGroupAssocSelect, ckID: '+ckID+', ckResGp: '+ckResGp);
						gpSelHTML="";
						if($(".gts_opt").length>0){ //if there are some results group options available, create a select list here
							$(".gts_opt").each(function(){//console.log($(this).val());
								gpOpt=$(this).val();
								optArr=gpOpt.split('|');
								gpSelHTML+='<option value="'+optArr[1]+'"'+(ckSg&&ckSg==optArr[1]?' selected':'')+'>'+optArr[0]+'</option>';
								//gpSelHTML+='<option value="'+gpOpt+'"'+(ckSg&&ckSg==gpOpt?' selected':'')+'>'+optArr[0]+'</option>';
							});
							gpSelHTML='<select id="scoreGroup_'+ckID+'" name="scoreGroup_'+ckID+'" style="width:180px;"><option value="">- Scoring Group -</option>'+gpSelHTML+'</select>';
						}
						$("#scoreGroupSelectContainer_"+ckID).html(gpSelHTML);
					}
					
					function scoreGroupDisplay(ckID,ckSg){
						gpSelHTML="";
						gpSelHTML=$("#gts_"+ckSg).length>0?'Scoring Group: <em>'+$("#gts_"+ckSg).val().replace('|'+ckSg,'')+'</em>':'<em>Scoring Group Deleted</em>';
						$("#scoreGroupDisp_"+ckID).html(gpSelHTML);
					}

               function toggleRepItemHide(ckID){
                  $(".repHideDiv"+ckID).css('display',$("#repGroup_"+ckID).val()==''?'none':'block');
               }
            </script>
				<script type="text/javascript" src="/_js/formBuilder.js"></script>
			</td>
			</tr>
			<tr><td colspan="2" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
			<!--end form builder inputs-->
        <?php $optSetupHTML=ob_get_clean(); print $optSetupHTML;
	break;
	case 'display':
		if(!empty($newRow)){print '<tr>';} ?>
        <td align="center">
			<input type="hidden" class="rowID" name="rID_<?php print $rID; ?>" id="rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <img onmouseover="opener.imageSwap('enter','lineRemove_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','lineRemove_<?php print $rID; ?>','popWin')" class="pointer" 
            name='lineRemove_<?php print $rID; ?>' id='lineRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="rmv" onclick="fbRemoveLine('<?php print $rID; ?>');" />
        </td>
        <td align="center">
            <img onmouseover="opener.imageSwap('enter','lineEdit_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','lineEdit_<?php print $rID; ?>','popWin')" class="pointer" 
            name='lineEdit_<?php print $rID; ?>' id='lineEdit_<?php print $rID; ?>' src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="fbEditLine('<?php print $rID; ?>',1,0);" />
        </td>
        <td align="center">
            <select class="orderSelect" name="order_<?php print $rID; ?>" id="order_<?php print $rID; ?>" onchange="fbChangeOrder('<?php print $rID; ?>');">
                <?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>
        <td align="left" class="bodyItalic" style="white-space:nowrap;color:#597392;">
         <?php print '<span id="dispTypeShow_'.$rID.
			'" style="color:#'.($rDt=='Conditional'?(!$rDc?'e20000':'a57b22'):($rDt=='In-Line'?'973939':($rDt=='New Section'?'13679c':($rDt=='New Page'?'c07513':'2b7d24')))).';">'.
			($rDt=='In-Line'?'&rsaquo; ':'').($rDt=='Conditional'&&!$rDc?'* ':'').$rDt.($rDt=='Conditional'&&!$rDc?' *':'').'</span>'; ?>
            <?php if($rDt=='Conditional'){ //$rDc == itemID||OptNum||OrderNum - NOTE orderNum MAY CHANGE as new questions are added or reorganized, so this should be javascript updated
               print '<div id="dispCondShow_'.$rID.'" style="max-width:100px;margin-top:3px;padding-top:2px;border-top:1px solid #ddd;color:#'.(!$rDc?'e20000':'a57b22').';">'.(!$rDc?'* Select Q/A *':'');
               if($rDc){ //6-13-23 NFI - updated to accommodate possible multi conditional selections
                  $rDcHTML=array(); $rDcOpts=explode('~',$rDc);
                  foreach($rDcOpts as $rDcOpt){
                     $rDcDisp=explode('||',$rDcOpt);
                     $rDcHTML[]='if Q'.$rDcDisp[2].' &ndash; A'.$rDcDisp[1];
                  }
                  print implode('<br />',$rDcHTML);
               }
               print '</div>';
			   } ?>
            <input type="hidden" name="dispType_<?php print $rID; ?>" id="dispType_<?php print $rID; ?>" value="<?php print $rDt; ?>" />
            <input type="hidden" name="dispCond_<?php print $rID; ?>" id="dispCond_<?php print $rID; ?>" value="<?php print $rDc; ?>" />
        </td>
        <td align="left">
            <?php print $rQu?($rTp=='HTML Code'?'<span style="color:#153b6a;font-weight:bold;">&lt; HTML CODE &gt;</span>':nl2br($rQu)):'&nbsp;&nbsp;&nbsp;--'; ?>
            <textarea name="question_<?php print $rID; ?>" id="question_<?php print $rID; ?>" style="position:absolute;right:3000px;"><?php print $rQu; ?></textarea>
            <?php 
			if(accessData('formBuilderMergeTags')){ 
			    print '<div class="fbMergeTags" style="padding-top:5px;margin-top:5px;border-top:1px dashed #dfdfdf;font-size:10px;color:#7a7a7a;display:'.
				($mergeState?$mergeState:'none').'">Merge:&nbsp; '.accessData('formBuilderMergeTags').$rID.accessData('formBuilderMergeTags').'</div>';
			}
			?>
        </td>
        <td align="left" class="bodyItalic" style="white-space:nowrap;color:#446388;">
            <?php print $rTp; ?>
            <input type="hidden" name="type_<?php print $rID; ?>" id="type_<?php print $rID; ?>" value="<?php print $rTp; ?>" />
        </td>
        <td align="left" class="bodyPlainDarkOrange form_setup_lists">
        <?php
		   $fbPmtRound=accessData('formBuilderPaymentsRound'); //1-4-22 HODAG - optional rounding of payment values
			$fbMinOptCk=accessData('formBuilderMinOptCk')?accessData('formBuilderMinOptCk'):4;
			//show option inputs
			$optMinCt=explode(" ",$rTp); $optMinCt=intval($optMinCt[0]);$listContainer=$optMinCt>0?'ol>':'ul>';
			$optCt=0; $optCk=1; $optInputs=""; $optLIs=""; $optLIsAddl=""; $optDispHTML="";
			while($optCk==1){
				$optCt++;
				if($GLOBALS['rOp'.$optCt.$rID]||$optCt<=$optMinCt){
					$optLIs.='<li'.($fbQuiz && $GLOBALS['rOp'.$optCt.'ans'.$rID]?' class="fbQuizAnsDisp" style="color:#006600;"':'').'>';
					//special setup for 1 checkbox option
					if($rTp=='1 Checkbox'){
						$optLIs=$GLOBALS['rOp2'.$rID]=='questionAsLabel'?'<em>Use Question as Label</em>':$GLOBALS['rOp1'.$rID];
						$optInputs.='<input name="opt_2_'.$rID.'" id="opt_2_'.$rID.'" type="hidden" value="'.$GLOBALS['rOp2'.$rID].'" />'; //force opt2 for single checkbox items since we will not run through the loop again
						$optCk=0; //exit the while loop after first opt ct for single checkboxes
					}else{
						if($GLOBALS['rOp'.$optCt.$rID]=='userName'){$optLIs.='Form User Name';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='userEmail'){$optLIs.='Form User Email';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='uniqueReq'){$optLIs.='Must be Unique';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='encryptReq'){$optLIs.='Encrypt Answer';}
						#elseif($GLOBALS['rOp'.$optCt.$rID]=='fileTitle'){$optLIs.='<span style="color:#254990;">File Title Input</span>';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='numReq'){$optLIs.='Must Be Numeric';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='hour_24'){$optLIs.='24 Hour List';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='singleList'){$optLIs.='Single Hour/Min List';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='pmDef'){$optLIs.='PM Default';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='nowDef'){$optLIs.='Current Time Default';}
						#elseif($GLOBALS['rOp'.$optCt.$rID]=='decimals'){$optLIs.='Decimal Hour/Min List';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='no_future_dates'){$optLIs.='No Future Dates';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='cur_date_def'){$optLIs.='Today As Default';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='upload_button'){$optLIs.='Use Button Styling';}
						elseif($GLOBALS['rOp'.$optCt.$rID]=='upload_tiles'){$optLIs.='Show Uploads as Tiles';}
						elseif(strpos($GLOBALS['rOp'.$optCt.$rID],'min_')===0){$optLIs.=str_replace('min_','',$GLOBALS['rOp'.$optCt.$rID]).' Minute Increments';}
                  elseif($rTp=='Finger Sketch'){ $optLIs.=($optCt==1?'Width':($optCt==2?'Height':'Bkgd')).': '.$GLOBALS['rOp'.$optCt.$rID].($optCt<3?'%':'');}
						elseif(strpos($rTp,'Credit Card')!==false){$optLIs.='Fixed Pmt: $'.$GLOBALS['rOp'.$optCt.$rID];}
						else{$optLIs.=$GLOBALS['rOp'.$optCt.$rID];}
					}
					#$ansVal="";
					#if($GLOBALS['rOp'.$optCt.'ans'.$rID]){ //for now, answer values here are always numbers - either for quiz, survey or payment purposes
					#	$ansVal=!$rPm||$fbPmtRound?round(floatval($GLOBALS['rOp'.$optCt.'ans'.$rID])):number_format(floatval($GLOBALS['rOp'.$optCt.'ans'.$rID]),2,'.','');
					#}
               #error_log($GLOBALS['rOp'.$optCt.'ans'.$rID]);
					$ansVal=!isset($GLOBALS['rOp'.$optCt.'ans'.$rID])?($rPm?'0':""):(!$rPm||$fbPmtRound?round(floatval($GLOBALS['rOp'.$optCt.'ans'.$rID])):number_format(floatval($GLOBALS['rOp'.$optCt.'ans'.$rID]),2,'.',''));

					if($rSc){$optLIs.=' <span style="color:#999;">('.$ansVal.')</span>';}
					if($rPm){$optLIs.=' <span style="color:#13491a;">&rsaquo; $'.(strpos($rTp,'Line')!==false?'User':$ansVal).'</span>';}
					$optLIs.='</li>';
					$optInputs.='<input name="opt_'.$optCt.'_'.$rID.'" id="opt_'.$optCt.'_'.$rID.'" type="hidden" value="'.str_replace('"','',$GLOBALS['rOp'.$optCt.$rID]).'" />';//error_log('ans: '.$GLOBALS['rOp'.$optCt.'ans'.$rID]);
					$optInputs.='<input name="opt_'.$optCt.'ans_'.$rID.'" id="opt_'.$optCt.'ans_'.$rID.'" type="hidden" value="'.$ansVal.'" />'; //for now, answer values here are always numbers - either for quiz, survey or payment purposes
				}elseif($optCt>$fbMinOptCk){$optCk=0;}
			}
         //check non-zero requirement for number inputs
         if(accessData('formBuilderInputNumReq') && $rNz){
				$optLIs.='<li>Must Be Non-Zero</li>';
				$optInputs.='<input name="nonZero_'.$rID.'" id="nonZero_'.$rID.'" type="hidden" value="'.$rNz.'" />';
         }
			
			//check for file titling option
			if(accessData('formBuilderAllowFileTitleInputs') && $rFt){
				$optLIsAddl.='<li><span style="color:#254990;">File Title Input</span></li>';
				$optInputs.='<input name="fileTitle_'.$rID.'" id="fileTitle_'.$rID.'" type="hidden" value="'.$rFt.'" />';
			}
			
			//check for input field prefix
			if(accessData('formBuilderInputPrefix') && $rPx){
				$optLIsAddl.='<li><span style="color:#254990;">Prefix: '.$rPx.'</span></li>';
				$optInputs.='<input name="prefix_'.$rID.'" id="prefix_'.$rID.'" type="hidden" value="'.$rPx.'" />';
			}

			//check for input field suffix
			if(accessData('formBuilderInputPrefix') && $rSx){
				$optLIsAddl.='<li><span style="color:#254990;">Suffix: '.$rSx.'</span></li>';
				$optInputs.='<input name="suffix_'.$rID.'" id="suffix_'.$rID.'" type="hidden" value="'.$rSx.'" />';
			}

			//check for payment item
			if($rPm){
				$optLIsAddl.='<li style="color:#880000;">'.(strpos($rTp,'Line')!==false?'User Payment Value':'Has Payment Values').'</li>';
				$optInputs.='<input name="payments_'.$rID.'" id="payments_'.$rID.'" type="hidden" value="'.$rPm.'" />';
			}

			//check for payment display
			if($rPs){
				$optLIsAddl.='<li style="color:#880000;">Show Payment Values</li>';
				$optInputs.='<input name="pmtShow_'.$rID.'" id="pmtShow_'.$rID.'" type="hidden" value="'.$rPs.'" />';
			}

			//check for payment quantity select
			if($rPq){
				$optLIsAddl.='<li style="color:#880000;">Show Quantity Select</li>';
				$optInputs.='<input name="pmtQty_'.$rID.'" id="pmtQty_'.$rID.'" type="hidden" value="'.$rPq.'" />';
			}

			//check for payment quantity select title
			if($rPq && $rQt){
				$optLIsAddl.='<li style="color:#880000;">Qty Title: <em>'.$rQt.'</em></li>';
				$optInputs.='<input name="qtyTtl_'.$rID.'" id="qtyTtl_'.$rID.'" type="hidden" value="'.$rQt.'" />';
			}

			//check for disallow options to display as columns
			if($rOc){
				$optLIsAddl.='<li style="color:#880000;">Items as XLS Columns</li>';
				$optInputs.='<input name="optsAsCols_'.$rID.'" id="optsAsCols_'.$rID.'" type="hidden" value="'.$rOc.'" />';
			}

			//check for scored item
			if($rSc){
				$optLIsAddl.='<li style="color:#880000;">Scored Question</li>';
				$optInputs.='<input name="scored_'.$rID.'" id="scored_'.$rID.'" type="hidden" value="'.$rSc.'" />';
			}

			//check for scoring group
			if($rSg){
				$optLIsAddl.='<li style="color:#880000;" id="scoreGroupDisp_'.$rID.'"><script>'.($init?'$(document).ready(function(){':'').'scoreGroupDisplay(\''.$rID.'\',\''.$rSg.'\');'.($init?'});':'').'</script></li>';
				$optInputs.='<input name="scoreGroup_'.$rID.'" id="scoreGroup_'.$rID.'" type="hidden" value="'.$rSg.'" />';
			}

			//check for layout type
			if($rLo){
				$optLIsAddl.='<li><span style="color:#254990;">'.ucwords($rLo).'</span></li>';
				$optInputs.='<input name="layoutOpts_'.$rID.'" id="layoutOpts_'.$rID.'" type="hidden" value="'.$rLo.'" />';
			}
			
			//allow user to override possible CSS defined strict input widths for each input type
			if(accessData('formBuilderNatWidthOpt') && $rNw){
				$optLIsAddl.='<li><span style="color:#254990;">Use Natural Width</span></li>';
				$optInputs.='<input name="natWidth_'.$rID.'" id="natWidth_'.$rID.'" type="hidden" value="'.$rNw.'" />';
			}
			
			//10-19-22 NFI - select to display the upload as a button rather than standard upload input style
			#if(accessData('formBuilderUploadAsBtn') & $rBt){
			#	$optLIsAddl.='<li><span style="color:#254990;">Use Button Styling</span></li>';
			#	$optInputs.='<input name="cssBtn_'.$rID.'" id="cssBtn_'.$rID.'" type="hidden" value="'.$rBt.'" />';
			#}
			
			//setup display HTML list
			$optDispHTML=$optLIs?($optLIs=='<li></li>'?'<em>* No Label *</em>':(strpos($optLIs,'<li>')===false?$optLIs:'<'.$listContainer.$optLIs.'</'.$listContainer)):'';
			if($optLIsAddl){$optDispHTML.='<div'.($optDispHTML?' style="border-top:1px dashed #ddd;margin-top:6px;"':'').'><ul>'.$optLIsAddl.'</ul></div>';}
			
			
			//check for replication grouping options
			if(accessData('formBuilderAllowReplicateGroups')){
				if($rDt=='In-Line'){
					$optDispHTML.='<div style="color:#999;font-style:italic;'.($optDispHTML?'border-top:1px dashed #ddd;margin-top:6px;':'').'"><ul><li>Cond/Rep follows parent</li></ul</div>';
				}elseif($rGp){
					$optDispHTML.='<div style="color:#990000;'.($optDispHTML?'border-top:1px dashed #ddd;margin-top:6px;':'').'"><ul><li>Replicate Group: '.$rGp.($rHd?'<br /><em>Rep Button Only</em>':'').'</li></ul></div>';
					$optInputs.='<input name="repGroup_'.$rID.'" id="repGroup_'.$rID.'" type="hidden" value="'.$rGp.'" />';
					$optInputs.='<input name="repHide_'.$rID.'" id="repHide_'.$rID.'" type="hidden" value="'.$rHd.'" />';
				}
			}

			//drag-n-drop multi-upload note - NOT BUILT YET
			#if($rTp=='Drag-Drop Upload'){$optLIs.='<li style="color:#990000;font-style:italic;">1 drag/drop per form </li>';}
			
			print ($optDispHTML?$optDispHTML:'&nbsp;&nbsp;&nbsp;--').$optInputs;
			
        ?>
        </td>
        <td align="center">
            <?php print '<span class="bodySmall'.($rRq=='yes'?'Red':'Green').'">'.strtoupper($rRq).'</span>'; ?>
            <input type="hidden" name="req_<?php print $rID; ?>" id="req_<?php print $rID; ?>" value="<?php print $rRq; ?>" />
        </td>
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
            <input type="hidden" class="rowID" name="rID_<?php print $rID; ?>" id="rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="fbSaveEditLine('<?php print $rID; ?>',1,0);"><img 
			id='fbSave_<?php print $rID; ?>' name='fbSave_<?php print $rID; ?>' src="/_images/shared/icon_checkGreen.gif" border="0" alt="" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<?php #if(!@$newRow){ ?>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="fbCancelEditLine('<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id='fbCancel_<?php print $rID; ?>' name='fbCancel_<?php print $rID; ?>' src="/_images/shared/icon_closeThin.gif" border="0" alt="" />&nbsp;Cancel</a></div>
			<?php #} ?>
		</td>
		<td align="center" valign="top">
			<div class="fbTitles">Order:</div>
			<select class="orderSelect" name="order_<?php print $rID; ?>" id="order_<?php print $rID; ?>" onchange="fbChangeOrder('<?php print $rID; ?>');">
				<?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
		 <td align="left" valign="top"><?php $route='disp'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_input.php");?></td>
		<td align="left" valign="top"><?php $route='title'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_input.php");?></td>
		<td align="left" valign="top">
			<div class="fbTitles">Input Type:</div>
			<select name="type_<?php print $rID; ?>" id="type_<?php print $rID; ?>" onchange="fbChangeType('<?php print $rID; ?>',1,0);">
            <option value="">-- Select Type --</option>
				<?php
				//setup standard inputs
				$inputs=array(
				"Section Title/Text"=>array('Heading 1','Heading 2','Heading 3','Heading 4','Paragraph','Italic Paragraph','Bold Paragraph','Bold-Italic Paragraph','Notice Paragraph','Alert Paragraph','HTML Code'), 
				"Text Inputs"=>array('Email Address','Email &amp; Confirm','Phone Number','Full-Width Line','Long Line','Medium Line','Short Line','Tiny Line','X-Large Textbox','Large Textbox','Medium Textbox','Small Textbox','Tiny Textbox'),
				"Selectors"=>array('Date Selector','Time Selector','US State Selector','State/Prov Selector','Country Selector')
				);
				//include file upload if specified
            if(accessData('formBuilderAllowFingerSign')){$inputs['Text Inputs'][]='Finger Signature';}
            if(accessData('formBuilderAllowSketch')){$inputs['Text Inputs'][]='Finger Sketch';}
				#$inputs['Text Inputs'][]='Hidden Input';
				//include file upload if specified
            if(accessData('formBuilderAllowUpload')){$inputs['Upload Options']=array('File Upload','Image Upload','Media Upload');}
				if(accessData('formBuilderAllowMultiUpload')){$inputs['Upload Options'][]='Multiple Upload';}
				if(accessData('formBuilderAllowDragDropUpload')){$inputs['Upload Options'][]='Drag-Drop Upload';}
				//include credit card inputs if specified
				#if(accessData('formBuilderAllowCC')){$inputs['Payment Options'][]='Credit Card Inputs';} //11-21-20 - THIS SHOULD NO LONGER BE USED - payment will be triggered by formBuilderInputCostValues and formBuilderPaymentOptions in setup.php
				//add multi-input options
				$multiInputs=array("Checkboxes"=>'Checkboxes',"Radio Buttons"=>'Radio Buttons',"Select List"=>'List Items');
				$inputOptMax=accessData('formBuilderOptMaxCt');
				foreach($multiInputs as $gp => $ttl){
					$opts=array();
					if($ttl=='Checkboxes'){$opts[]='1 Checkbox';} //checkboxes are the only group to allow a single input
					for($iAdd=2;$iAdd<=$inputOptMax;$iAdd++){$opts[]=$iAdd.' '.$ttl;}
					$inputs[$gp]=$opts;
				}
				//now generate the options
				foreach($inputs as $group=>$opts){
					print '<optgroup label="'.$group.'">';#error_log('rTp: '.$rTp);
					foreach($opts as $curOpt){print '<option value="'.$curOpt.'"'.($curOpt==@$rTp||str_replace('&amp;','&',$curOpt)==@$rTp?' selected':'').'>'.$curOpt.'</option>';}
					print '</optgroup>';
				}
				?>
			</select>
		</td>
		<td align="left" valign="top"><?php $route='opts'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_input.php");?></td>
		<td align="center" valign="top"><?php $route='req'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_input.php");?></td>
        <!-- <script type="text/javascript">returnAddLineSetup();</script>  taken from TLC triathlon inputs -->
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'opts':
		$optHTML=""; $optAddHTML=""; 
		#$fbPayments=!$fbQuiz&&!$fbSurvey&&accessData('formBuilderInputCostValues')?1:0; 
		$fbAltConfig=$fbPayments||$fbQuiz||$fbSurvey?1:0;
      $optTitle='Options';
		//determine if there are any options to show for the current input type:
		if($rTp){//error_log($rTp);
			$optCt=explode(" ",$rTp); $optCt=intval($optCt[0]); 
			//get input titling
			if(strpos($rTp,'Checkbox')!==false){$optTitle='Checkbox';$optInput="Box";}
			elseif(strpos($rTp,'Radio')!==false){$optTitle=($fbAltConfig?'':'Radio ').'Button';$optInput="Btn";}
			elseif(strpos($rTp,'List')!==false){$optTitle='Select'.($fbAltConfig?'':' List');$optInput="Itm";}
			elseif(strpos($rTp,'Line')!==false){/*$optTitle='Text';*/$optInput="Line";}
			if($optCt>0){ //setup multi-option inputs
				//show option inputs ## survey options - added for MAS 4/6/20 ##
				$optTitle.=' Labels'.
				($fbQuiz?'<span class="fbQuizLabels"> / Correct Answers</span>':
				($fbSurvey?'<span class="fbSurveyLabels"'.(!$rSc?' style="display:none;"':'').'> / Score Values</span>':
				($fbPayments?'<span class="fbPaymentsLabels"'.(!$rPm?' style="display:none;"':'').'> / Pmt Values</span>':
				'')));
				$optHTML.='<div style="text-align:right;">';
				for($i=1;$i<=$optCt;$i++){
					$optHTML.='<div class="nobr">'.$optInput.' '.$i.': '.
					'<input name="opt_'.$i.'_'.$rID.'" id="opt_'.$i.'_'.$rID.'" type="text" value="'.$GLOBALS['rOp'.$i.$rID].'" style="width:'.($fbAltConfig?'135':'160').'px;margin-bottom:1px;'.($fbAltConfig?'margin-right:'.($fbQuiz?6:3).'px;':'')/*.($GLOBALS['rOp2'.$rID]=='questionAsLabel'?'display:none;':'')*/.'" />'.
					($fbQuiz?'<input class="fbQuizInputs" type="checkbox" name="opt_'.$i.'ans_'.$rID.'" id="opt_'.$i.'ans_'.$rID.'" value="1"'.($GLOBALS['rOp'.$i.'ans'.$rID]?' checked':'').' />':
					($fbSurvey?'<span class="fbSurveyInputs fbInputScoreSpan_'.$rID.'"'.(!$rSc?' style="visibility:hidden;"':'').'><input type="text" name="opt_'.$i.'ans_'.$rID.'" id="opt_'.$i.'ans_'.$rID.'" value="'.$GLOBALS['rOp'.$i.'ans'.$rID].'" style="width:31px;" /></span>':
					($fbPayments?'<span class="fbPaymentsInputs fbInputPmtSpan_'.$rID.'"'.(!$rPm?' style="visibility:hidden;"':'').'><input type="text" name="opt_'.$i.'ans_'.$rID.'" id="opt_'.$i.'ans_'.$rID.'" value="'.$GLOBALS['rOp'.$i.'ans'.$rID].'" style="width:'.
					(accessData('formBuilderPaymentsRound')?35:45).'px;" /></span>':
					''))).'</div>';
				}
				$optHTML.='</div><div>'; //close "text-align:right;" div above
				if($fbSurvey && (strpos($rTp,'Radio')!==false || strpos($rTp,'List')!==false)){
					$optHTML.='<div class="nobr" style="padding-top:3px;color:#003333;"><input name="scored_'.$rID.'" id="scored_'.$rID.'" type="checkbox" value="1" onchange="scoreInputsToggle('.$rID.');"'.($rSc?' checked':'').' /> <label for="scored_'.$rID.'">Score This Question</label></div>'.
					'<div id="scoreGroupSelectContainer_'.$rID.'" class="fbInputScoreDiv_'.$rID.'" style="padding:6px 0 2px 0;'.(!$rSc?'display:none;':'').'"><script>scoreGroupAssocSelect(\''.$rID.'\',\''.$rSg.'\');</script></div>'; //check for availability of results group assignment
				}
				if($fbPayments && (strpos($rTp,'Checkbox')!==false || strpos($rTp,'Radio')!==false || strpos($rTp,'List')!==false)){
					$optHTML.='<div class="nobr" style="padding-top:3px;color:#003333;"><input name="payments_'.$rID.'" id="payments_'.$rID.'" type="checkbox" value="1" onchange="paymentsInputsToggle('.$rID.');"'.($rPm?' checked':'').' /> <label for="payments_'.$rID.'">Add Payment Values</label></div>';
					$optHTML.='<div class="nobr pmtOptsDiv_'.$rID.'" style="padding-top:3px;color:#003333;display:'.($rPm?'block':'none').';"><input name="pmtShow_'.$rID.'" id="pmtShow_'.$rID.'" type="checkbox" value="1"'.($rPs?' checked':'').' /> <label for="pmtShow_'.$rID.'">Show Payment Values</label></div>';
					//1-4-22 HODAG - allow variable quantity for LIST type inputs, but NOT for radio or checkbox inputs.  These would need somewhere for the quantity input(s) to go - tricky and can be tackled later if needed
					if(strpos($rTp,'List')!==false){
						$optHTML.='<div class="nobr pmtOptsDiv_'.$rID.'" style="padding-top:3px;color:#003333;display:'.($rPm?'block':'none').';"><input 
                  name="pmtQty_'.$rID.'" id="pmtQty_'.$rID.'" type="checkbox" value="1" onchange="paymentsQtyTitleToggle('.$rID.');"'.($rPq?' checked':'').' /> <label for="pmtQty_'.$rID.'">Show Quantity Select</label></div>';
						$optHTML.='<div class="nobr pmtOptsQtyTitleDiv_'.$rID.'" style="padding-top:8px;color:#003333;display:'.($rPm&&$rPq?'block':'none').';padding-left:25px;">Qty Title: <input 
                  type="text" name="qtyTtl_'.$rID.'" id="qtyTtl_'.$rID.'" value="'.($rQt?$rQt:'Quantity').'" style="width:130px;" /></div>';
					}
				}
				if($rTp=='1 Checkbox'){
					$optHTML.='<div class="nobr"><input name="opt_2_'.$rID.'" id="opt_2_'.$rID.'" type="checkbox" value="questionAsLabel"'.($GLOBALS['rOp2'.$rID]=='questionAsLabel'?' checked':'')./*' onchange="toggleQuestionAsLabel('.$rID.');"*/' /> <label for="opt_2_'.$rID.'">Use Question As Label</label></div>';
				}elseif(strpos($rTp,'Checkbox')!==false || strpos($rTp,'Radio')!==false){
					$optHTML.='<div class="nobr" style="padding-top:3px;color:#003333;"><input name="layoutOpts_'.$rID.'" id="layoutOpts_'.$rID.'" type="checkbox" value="vertical layout"'.
					($rLo=='vertical layout'?' checked':'').' /> <label for="layoutOpts_'.$rID.'">Vertical Button Layout </label></div>';
				}
            if($optCt>1 && (strpos($rTp,'Checkbox')!==false || strpos($rTp,'Radio')!==false || strpos($rTp,'List')!==false) && !accessData('formBuilderHideOptsAsCols')){
					$optHTML.='<div class="nobr" style="padding-top:3px;color:#003333;"><input name="optsAsCols_'.$rID.'" id="optsAsCols_'.$rID.'" type="checkbox" value="1"'.($rOc?' checked':'').' /> <label for="optsAsCols_'.$rID.'">Items as XLS Columns</label></div>';
            }
				$optHTML.='</div>'; //close </div><div> above
			}elseif(strpos($rTp,'Line')!==false||strpos($rTp,'Email')!==false||strpos($rTp,'Phone')!==false){ //add unique check for certain input types
				$isEmail=strpos($rTp,'Email')!==false?1:0;
				$isPhone=strpos($rTp,'Phone')!==false?1:0;
				$optHTML.='
				<div class="nobr"><input type="checkbox" name="opt_1_'.$rID.'" id="opt_1_'.$rID.'" value="uniqueReq"'.($GLOBALS['rOp1'.$rID]=='uniqueReq'?' checked':'').' /> <label for="opt_1_'.$rID.'">Must be Unique</label></div>';
				//the following options are not applicable to email inputs
				if(!$isEmail&&!$isPhone){ 
					$optHTML.='<div class="nobr"><input type="checkbox" name="opt_2_'.$rID.'" id="opt_2_'.$rID.'" value="encryptReq"'.($GLOBALS['rOp2'.$rID]=='encryptReq'?' checked':'').' /> <label for="opt_2_'.$rID.'">Encrypt Answer</label></div>';
					//check for integer required
					if(accessData('formBuilderInputNumReq')){
						$optHTML.='<div class="nobr"><input type="checkbox" name="opt_3_'.$rID.'" id="opt_3_'.$rID.'" value="numReq"'.($GLOBALS['rOp3'.$rID]=='numReq'?' checked':'').' /> <label for="opt_3_'.$rID.'">Must Be Numeric</label></div>';
						$optHTML.='<div class="nobr"><input type="checkbox" name="nonZero_'.$rID.'" id="nonZero_'.$rID.'" value="1"'.($rNz?' checked':'').' /> <label for="nonZero_'.$rID.'">Must Be Non-Zero</label></div>';
					}
				}
            if($fbPayments && strpos($rTp,'Line')!==false/*(strpos($rTp,'Short')!==false||strpos($rTp,'Tiny')!==false)*/){
               $optHTML.='<div class="nobr"><input name="payments_'.$rID.'" id="payments_'.$rID.'" type="checkbox" value="1"'.($rPm?' checked':'').' /> <label for="payments_'.$rID.'">User Payment Value</label></div>';
            }
				if(!$isPhone){
					$optHTML.='<div class="nobr"><input type="checkbox" name="opt_4_'.$rID.'" id="opt_4_'.$rID.'" value="user'.($isEmail?'Email':'Name').'"'.($GLOBALS['rOp4'.$rID]=='user'.($isEmail?'Email':'Name')?' checked':'').' /> <label 
					for="opt_4_'.$rID.'">'.($isEmail?'Form User Email':'Form User Name').'</label></div>';
				}
			}elseif(strpos($rTp,'Credit Card')!==false){ //add preset payment amount
				$optTitle='Fixed Payment Amt';
				$optHTML.='<div class="nobr">$ <input type="text" name="opt_1_'.$rID.'" id="opt_1_'.$rID.'" value="'.$GLOBALS['rOp1'.$rID].'" style="width:45px;margin-bottom:1px;" /> (optional)</div>';
			}elseif($rTp=='Time Selector'){
				$optHTML.='
				<div class="nobr" style="color:#003333;"><input type="checkbox" name="opt_1_'.$rID.'" id="opt_1_'.$rID.'" value="hour_24"'.($GLOBALS['rOp1'.$rID]=='hour_24'?' checked':'').' /> <label for="opt_1_'.$rID.'">24 Hours (no AM/PM)</label></div>
				<div class="nobr" style="padding-top:1px;color:#003333;"><input type="checkbox" name="opt_2_'.$rID.'" id="opt_2_'.$rID.'" value="singleList"'.($GLOBALS['rOp2'.$rID]=='singleList'?' checked':'').' /> <label for="opt_2_'.$rID.'">Single Hour/Min List</label></div>
				'/*<div class="nobr" style="padding-top:1px;color:#003333;"><input type="checkbox" name="opt_5_'.$rID.'" id="opt_5_'.$rID.'" value="nowDef"'.($GLOBALS['rOp5'.$rID]=='nowDef'?' checked':'').' /> <label for="opt_5_'.$rID.'">Current Time Default</label></div>*/.'
				<div class="nobr" style="padding-top:1px;color:#003333;"><input type="checkbox" name="opt_4_'.$rID.'" id="opt_4_'.$rID.'" value="pmDef"'.($GLOBALS['rOp4'.$rID]=='pmDef'?' checked':'').' /> <label for="opt_4_'.$rID.'">PM Default</label></div>
				<div class="nobr" style="padding-top:5px;color:#003333;"><select name="opt_3_'.$rID.'" id="opt_3_'.$rID.'">';
					$minOpts=array(1,5,10,15,20,30);
					foreach($minOpts as $minOpt){$optHTML.='<option value="min_'.$minOpt.'"'.('min_'.$minOpt==$GLOBALS['rOp3'.$rID]?' selected':'').'>'.$minOpt.'</option>';}
					$optHTML.='</select> <label for="opt_3_'.$rID.'">Minute Increment</label>
				</div>';
			}elseif($rTp=='Date Selector'){
				$optHTML.='
				<div class="nobr" style="color:#003333;"><input type="checkbox" name="opt_1_'.$rID.'" id="opt_1_'.$rID.'" value="no_future_dates"'.($GLOBALS['rOp1'.$rID]=='no_future_dates'?' checked':'').' /> <label for="opt_1_'.$rID.'">No Future Dates</label></div>
				<div class="nobr" style="color:#003333;"><input type="checkbox" name="opt_2_'.$rID.'" id="opt_2_'.$rID.'" value="cur_date_def"'.($GLOBALS['rOp2'.$rID]=='cur_date_def'?' checked':'').' /> <label for="opt_2_'.$rID.'">Today As Default</label></div>';
			}elseif(strpos($rTp,'Upload')!==false && (accessData('formBuilderUploadAsBtn')||accessData('formBuilderUploadsAsTiles'))){ //10-19-22 NFI - select to display the upload as a button rather than standard upload input style
				#$optHTML.='<div class="nobr" style="padding-top:3px;color:#003333;"><input type="checkbox" name="cssBtn_'.$rID.'" id="cssBtn_'.$rID.'" value="1"'.($rBt?' checked':'').' /> <label for="cssBtn_'.$rID.'">Use Button Styling</label></div>';
				if(accessData('formBuilderUploadAsBtn')){
					$optHTML.='<div class="nobr" style="color:#003333;"><input type="checkbox" name="opt_1_'.$rID.'" id="opt_1_'.$rID.'" value="upload_button"'.($GLOBALS['rOp1'.$rID]=='upload_button'?' checked':'').' /> <label for="opt_1_'.$rID.'">Use Button Styling</label></div>';
				} if(accessData('formBuilderUploadsAsTiles')){
					$optHTML.='<div class="nobr" style="color:#003333;"><input type="checkbox" name="opt_2_'.$rID.'" id="opt_2_'.$rID.'" value="upload_tiles"'.($GLOBALS['rOp2'.$rID]=='upload_tiles'?' checked':'').' /> <label for="opt_2_'.$rID.'">Show Uploads as Tiles</label></div>';
				}
			}elseif($rTp=='Finger Sketch'){
				$optTitle='Sketch Box Size';
				#$optHTML.='<div class="nobr" style="padding-left:3px;">Width: <input type="text" name="opt_1_'.$rID.'" id="opt_1_'.$rID.'" value="'.$GLOBALS['rOp1'.$rID].'" style="width:45px;margin-bottom:6px;" /> px</div>';
				#$optHTML.='<div class="nobr">Height: <input type="text" name="opt_2_'.$rID.'" id="opt_2_'.$rID.'" value="'.$GLOBALS['rOp2'.$rID].'" style="width:45px;margin-bottom:6px;" /> px</div>';
            $whOpts=array('25','50','75','100');
				$optHTML.='<div class="nobr" style="padding-left:3px;margin-bottom:5px;">Width: <select name="opt_1_'.$rID.'" id="opt_1_'.$rID.'">';
            foreach($whOpts as $whOpt){$optHTML.='<option value="'.$whOpt.'"'.($whOpt==$GLOBALS['rOp1'.$rID]?' selected':'').'>'.$whOpt.'%</option>';}
				$optHTML.='</select></div>
            <div class="nobr" style="margin-bottom:5px;">Height: <select name="opt_2_'.$rID.'" id="opt_2_'.$rID.'">';
            foreach($whOpts as $whOpt){$optHTML.='<option value="'.$whOpt.'"'.($whOpt==$GLOBALS['rOp2'.$rID]?' selected':'').'>'.$whOpt.'%</option>';}
				$optHTML.='</select></div>
            <div class="nobr" style="padding-left:8px;">Bkgd: <input type="text" name="opt_3_'.$rID.'" id="opt_3_'.$rID.'" value="'.$GLOBALS['rOp3'.$rID].'" style="width:150px;margin-bottom:1px;" /></div>';
         }
			
			//check for file titling option
			if(accessData('formBuilderAllowFileTitleInputs') && (strpos($rTp,'Line')!==false||strpos($rTp,'Email')!==false||strpos($rTp,'List')!==false||strpos($rTp,'Select')!==false||strpos($rTp,'Heading')!==false)){
				$optHTML.='<div class="nobr" style="padding-top:3px;color:#003333;">
					<input type="checkbox" name="fileTitle_'.$rID.'" id="fileTitle_'.$rID.'" value="fileTitle"'.($rFt=='fileTitle'?' checked':'').' /> <label for="fileTitle_'.$rID.'">File Title Input</label>
				</div>';
			}
			
			//allow user to override possible CSS defined strict input widths for each input type
			if(accessData('formBuilderNatWidthOpt') && strpos($rTp,'HTML')===false && strpos($rTp,'Finger')===false){
				$optHTML.='<div class="nobr" style="padding-top:3px;color:#003333;">
					<input type="checkbox" name="natWidth_'.$rID.'" id="natWidth_'.$rID.'" value="natWidth"'.($rNw=='natWidth'?' checked':'').' /> <label for="natWidth_'.$rID.'">Use Natural Width</label>
				</div>';
			}
			
			//check for input prefix/suffix - for lines, select lists or time select
			if(accessData('formBuilderInputPrefix') && (strpos($rTp,'Line')!==false||strpos($rTp,'List')!==false||$rTp=='Time Selector')){
				$optHTML.='<div class="nobr" style="'.($optHTML?'border-top:1px dashed #bbb;padding-top:7px;margin-top:7px;padding-bottom:1px;':'').'">
					Prefix: <input type="text" name="prefix_'.$rID.'" id="prefix_'.$rID.'" value="'.$rPx.'" style="width:40px;" />&nbsp;
					Suffix: <input type="text" name="suffix_'.$rID.'" id="suffix_'.$rID.'" value="'.$rSx.'" style="width:40px;" />
				</div>';
			}
			
			//drag-n-drop multi-upload note - NOT YET AVAILABLE
			#if($rTp=='Drag-Drop Upload'){
			#	$optAddHTML.='<div style="color:#880000;border:1px solid #880000;padding:3px 2px 4px 2px;line-height:1em;text-align:center;border-radius:3px;background:#f0e4e4;">1 drag/drop per form</div>';
			#}
			
		}
		//check for replication grouping options - only inputs can be replicated - inputs that have javascript initialization cannot be replicated, such as date (finger signature can now be replicated I believe)
		if(accessData('formBuilderAllowReplicateGroups') && (!$fbAltConfig||$fbPayments) && $rTp!='' && strpos($rTp,'Date')===false && strpos($rTp,'Credit')===false && strpos($rTp,'Upload')===false /*&& strpos($rTp,'Finger')===false*/){
			$optAddHTML.='<div style="color:#990000;'.($optHTML||$optAddHTML?'border-top:1px dashed #bbb;padding-top:7px;margin-top:7px;padding-bottom:1px;':'').'">';
			if($rDt=='In-Line'){
				$optAddHTML.='<span style="font-style:italic;color:#888;">Cond/Rep follows parent</span>';
			#}elseif($rDt=='Conditional'){
			#	$optAddHTML.='<span style="font-style:italic;color:#888;">Replicate unavailable</span>'; //9-28-21 - replication is now allowed for conditional inputs
			}else{
				$optAddHTML.='Replicate Group: <select name="repGroup_'.$rID.'" id="repGroup_'.$rID.'" onchange="toggleRepItemHide('.$rID.');"><option value="">--</option>';
				$inputOptMax=accessData('formBuilderOptMaxCt');
				for($i=1;$i<=$inputOptMax;$i++){
					$optAddHTML.='<option value="'.$i.'"'.($i==$rGp?' selected':'').'>'.$i.'</option>';
				}
				$optAddHTML.='</select>'.
            '<div class="nobr repHideDiv'.$rID.'" style="padding-top:3px;color:#770000;font-style:italic;display:'.($rGp?'block':'none').';">
					<input type="checkbox" name="repHide_'.$rID.'" id="repHide_'.$rID.'" value="1"'.($rHd?' checked':'').' /> <label for="repHide_'.$rID.'">Show Rep Button Only</label>
				</div>';
			}
			$optAddHTML.='</div>';
		}
		
		print ($optTitle?'<div class="fbTitles">'.$optTitle.':</div>':'').($optHTML||$optAddHTML?$optHTML.$optAddHTML:'--');
	break;	
	case 'disp':
      #error_log('rDc: '.$rDc);
		//determine what display types are available for the current input type
		//NOTE - inline elements cannot be conditional themselves - they will FOLLOW the preceding block level element conditional AND repGroup options
		print '<div class="fbTitles">Display:</div>
		<select class="dispTypeSelect" name="dispType_'.$rID.'" id="dispType_'.$rID.'" onchange="fbDispTypeUpdate(\''.$rID.'\');" style="width:100px;">';
			//determine whether or not the current input selection can be shown in-line - 2-10-22 - checkbox and radio button groups also CANNOT BE INLINE - also disallow full width line and email with confirm since these take the full width
			$inLineOK=!$rTp || (strpos($rTp,'HTML')===false && strpos($rTp,'Textbox')===false && strpos($rTp,'Heading')===false && strpos($rTp,'Paragraph')===false && strpos($rTp,'Check')===false && strpos($rTp,'Radio')===false && strpos($rTp,'Full')===false && strpos($rTp,'Confirm')===false)?1:0;
			$optsArr=array(); 
			$optsArr[]='New Line'; if($inLineOK){$optsArr[]='In-Line';} if($inLineOK && !accessData('formBuilderNoInlineOptPDF')){$optsArr[]='PDF In-Line';} $optsArr[]='New Section'; $optsArr[]='New Page'; $optsArr[]='Conditional'; 
			//setup display options
			foreach($optsArr as $cOpt){print '<option'.($rDt==$cOpt?' selected':'').' value="'.$cOpt.'">'.(strpos($cOpt,'In-Line')===0?'&rsaquo; ':'').$cOpt.'</option>';}
		print '</select>';
		//add any conditional select data
		print '<div id="dispCondDiv_'.$rID.'" style="padding-top:5px;"></div><input type="hidden" name="dispCondSaved_'.$rID.'" id="dispCondSaved_'.$rID.'" value="'.$rDc.'" />';
	break;//formBuilderMultiConditional
	case 'title':
		//determine the current title type
      $ttl=strpos($rTp,'HTML')!==false?'Raw HTML Code':(strpos($rTp,'Paragraph')!==false?'Paragraph Content':(strpos($rTp,'Heading')!==false?'Title Content':'Input Title or Question'));
      #print '<div class="fbTitles">Input Title/Question:</div><input type="text" name="question_'.$rID.'" id="question_'.$rID.'" value="'.$rQu.'" style="width:300px;" />';
      print '<div class="fbTitles">'.$ttl.':</div><textarea name="question_'.$rID.'" id="question_'.$rID.'" style="width:300px;" rows="4">'.$rQu.'</textarea>';
	break;
	case 'req': 
		print '<div class="fbTitles">Required:</div>';
		//determine whether req is a viable option for this type
		if(!$rTp || (strpos($rTp,'HTML')!==false || strpos($rTp,'Heading')!==false || strpos($rTp,'Paragraph')!==false || strpos($rTp,'Checkboxes')!==false/* || strpos($rTp,'Hidden')!==false/* || $rTp=='Email Validate'*/)){ 
		 	 print '--<input type="hidden" name="req_'.$rID.'" id="req_'.$rID.'" value="--" />';
		}else{
			//conditional inputs CAN HAVE VALIDATION because the validation code will SKIP inputs that are not shown (display:none)
            print '
			<div id="reqInputDiv'.$rID.'" style="display:'.(/*$rDt=='Conditional'?'none':*/'block').';">
				<select name="req_'.$rID.'" id="req_'.$rID.'">
					<option'.(@$rRq=='no'? ' selected':'').' value="no">NO</option>
					<option'.(@$rRq=='yes'? ' selected':'').' value="yes">YES</option>
				</select>
			</div>';
			#<div id="reqInputDivHide'.$rID.'" style="display:'.(/*$rDt=='Conditional'?'block':*/'none').';">NO</div>';
		}
	break;
}





?>