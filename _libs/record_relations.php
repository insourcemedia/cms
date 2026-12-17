<?php #relational table admin includes setup - created for Lord + Heinlein - see that site practice.php admin script for setup examples - can be set to show multiple table associations with one record
## UPDATED for MAS instructors/events setup on 8/30/18 - so the L+H examples will ONLY WORK with the older relRecProcess function below 

/*## L+H SETUP EXAMPLE - OLD v1: ##

require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/record_relations.php');
$relData=array('testimonials'=>'Testimonials','faqs'=>'FAQs','results'=>'Results','_file_uploads'=>'Resources');
$relMyTable=1; relRecProcess('initSetup'); 

## MAS SETUP EXAMPLE: ##

require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/record_relations.php'); 
$relData=array('_usracts'=>array('ttl'=>'Course Instructors','rel'=>array(),'src'=>array(),'cols'=>array('firstName','lastName'),'filters'=>array("MNRI_Instructor='1'"),'order'=>'firstName ASC','tablePos'=>2));
relRecProcess2('initSetup');

relRecProcess2('checkboxSetup',array('returnType'=>['inputs','div','section'],'divHeight'=>202,'divWidth'=>480));

## SOUTHDALE EYE CLINIC MULTIPLE TABLE RELATIONS FOR A SINGLE RECORD: ##

require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/record_relations.php'); 
$relData=array(
	'_page_setup'=>
		array('ttl'=>'Display Pages','subTtl'=>'','rel'=>array(),'src'=>array(),'cols'=>array('title'),'filters'=>array(),
		'order'=>'title ASC','tablePos'=>1,'useDateCol'=>0),
	'physicians'=>
	array('ttl'=>'Display Physicians','subTtl'=>'','rel'=>array(),'src'=>array(),'cols'=>array('firstName','lastName'),'filters'=>array(),
	'order'=>'lastName ASC','tablePos'=>1,'useDateCol'=>0)
);
relRecProcess2('initSetup');

*/


function relRecProcess2($rStep,$args=array()){
	global $curPanel, $recordID, $insertID, $row;
	global $relData; 
	$ckRecID=$args['recordID']?$args['recordID']:($recordID?$recordID:$insertID);
	switch($rStep){
		case 'initSetup':
			foreach($relData as $ckTbl => $ckArr){
            $cols=$ckArr['cols']?$ckArr['cols']:array('title');
            if($ckArr['dateSpanCols']){$cols=array_merge($cols,$ckArr['dateSpanCols']);} //2-19-23 TLC HR - if dateSpanCols were provided, they will be used to generate a title datespan for display below
				$q="SELECT `id`,`".implode("`,`",$cols)."` FROM `".$ckTbl."`".($ckArr['filters']?" WHERE ".implode(" AND ",$ckArr['filters']):'').($ckArr['order']?" ORDER BY ".$ckArr['order']:'');
            $altDbOpen=accessData('altTableDbCheck','connect',$ckTbl); #error_log($q); //connect to alternate database if needed
				$tRes=processDB('query',$q);
            if($altDbOpen){connectDB();$altDbOpen=0;}
				while($tRow=processDB('assoc',$tRes)){$relData[$ckTbl]['src']['_'.$tRow['id']]=$tRow;}
			}
		break;
		case 'relSetup':
			//retrieve any existing table relationships - reset rel array in case it was previously populated
			foreach($relData as $ckTbl => $ckArr){$relData[$ckTbl]['rel']=array();}
			if($ckRecID){	
				$relAssocTablePos=$ckArr['tablePos']; $relPanelTablePos=$relAssocTablePos==1?2:1; 
				$ckRes=processDB('query',"SELECT * FROM `_table_relations` WHERE `tbl".$relPanelTablePos."`='".$curPanel."' AND `row".$relPanelTablePos."`='".$ckRecID."' ORDER BY `id` DESC"); //id DESC will order correctly for display
				while($ckRow=processDB('assoc',$ckRes)){#error_log('found: '.$ckRow['id']);
					if(array_key_exists($ckRow['tbl'.$relAssocTablePos],$relData)){
						$relData[$ckRow['tbl'.$relAssocTablePos]]['rel']['_'.$ckRow['row'.$relAssocTablePos]]=$ckRow['row'.$relAssocTablePos];
						if($relData[$ckTbl]['useDateCol']){
							$relData[$ckRow['tbl'.$relAssocTablePos]]['rel_date']['_'.$ckRow['row'.$relAssocTablePos]]=$ckRow['date'];
						}
					}
				}
			}
		break;
		case 'checkboxSetup':
			//setup checkbox relationship collections
			$relHTML=""; if(!$args['returnType']){$args['returnType']='section';}
			relRecProcess2('relSetup');
			foreach($relData as $ckTbl => $ckArr){
				if($args['dispTable']&&$ckTbl!=$args['dispTable']){continue;}
				$relGroupHTML="";
				foreach($ckArr['src'] as $tRow){#error_log($ckArr['rel'].', '.count($ckArr['rel']).', '.in_array($tRow['id'],$ckArr['rel']));
					//add temp data to the current $row array to populate checkbox or date inputs during input setup if needed
					if($ckRecID){
						$row[$ckTbl.'_'.$tRow['id']]=in_array($tRow['id'],$ckArr['rel'])!==false?1:0;
						if($relData[$ckTbl]['useDateCol']){$row[$ckTbl.'_'.$tRow['id'].'_date']=$ckArr['rel_date']['_'.$tRow['id']];}
					} 
					//setup item title
					$ckTitle=""; foreach($ckArr['cols'] as $relCol){$ckTitle.=($ckTitle?($ckArr['colDivider']?$ckArr['colDivider']:" "):"").($relCol=='date'?date("n/j/y",$tRow[$relCol]).' -':($ckArr['stripTags']?strip_tags($tRow[$relCol]):$tRow[$relCol]));}
               //2-19-23 TLC HR - abilty to add formatted date to title prepDateRangeString($startDate=0,$stopDate=0,$shortDate=0,$useTime=0,$useBR=0,$noYear=0,$dashSpace=0)
               if($ckArr['dateSpanCols']){
                  $dtStr=prepDateRangeString($tRow[$ckArr['dateSpanCols'][0]],$tRow[$ckArr['dateSpanCols'][1]],$ckArr['dateSpanShortMonth'],0,0,$ckArr['dateSpanNoYear']); 
                  $ckTitle=($ckArr['dateSpanPrefix']?$dtStr.': ':'').$ckTitle.(!$ckArr['dateSpanPrefix']||$ckArr['dateSpanSuffix']?': '.$dtStr:'');
               }
               //setup enclosure and inputs
					$relGroupHTML.=($args['returnType']=='div'?'<div style="padding-bottom:4px;width:'.($args['divWidth']-15).'px;'.#overflow:hidden;text-overflow:ellipsis;
					($relData[$ckTbl]['useDateCol']?"padding:8px 2px;font-size:11.5px;border-bottom:1px dashed #ccc;":"").'"><div style="padding-left:3px;'.($relData[$ckTbl]['useDateCol']?'':'padding-bottom:8px;').'overflow:hidden;text-overflow:ellipsis;">':'').
					dbCheckBoxSetup(array('title'=>'','DBcol'=>$ckTbl.'_'.$tRow['id'],'checked'=>0,'checkboxLabel'=>$ckTitle,'noTR'=>$args['returnType']=='div'?1:0,
					'labelStyle'=>$args['returnType']=='div'?'margin-left:5px;font-size:10px;color:#333;position:relative;top:-2px;':'',
					'onchange'=>$relData[$ckTbl]['useDateCol']?$ckTbl."DateCheckboxToggle('".$ckTbl.'_'.$tRow['id']."','checkbox');":"")).
					(!$relData[$ckTbl]['useDateCol']?'':'</div><div style="padding-top:4px;">'.
					dbDatePickerSetup(array('title'=>'','note'=>'','DBcol'=>$ckTbl.'_'.$tRow['id'].'_date','validate'=>0,'hideReset'=>0,'showDef'=>0,'noTR'=>$args['returnType']=='div'?1:0,
					'onchange'=>$relData[$ckTbl]['useDateCol']?$ckTbl."DateCheckboxToggle('".$ckTbl.'_'.$tRow['id']."','date');":"",
					'prefixHTML'=>intval($relData[$ckTbl]['useDateCol'])==0?'<span style="margin-right:5px;font-size:10px;float:left;position:relative;top:6px;">'.$relData[$ckTbl]['useDateCol'].':</span>':'')).
					'</div>').($args['returnType']=='div'?'</div>':'');
				}
				switch($args['returnType']){
					case 'section': $relHTML.=dbInputGroupSetup(array('title'=>strtoupper(/*'Related '.*/$ckArr['ttl']),'closed'=>1,'groupToggle'=>1,'html'=>$args['preHTML'].$relGroupHTML.$args['postHTML'])); break;
					case 'div': $relHTML.='<tr class="'.($ckArr['trClass']?$ckArr['trClass']:'trRecRelations').'"><td align="right" class="bodyPlain" valign="top" width="1" style="padding-left:12px;white-space:nowrap;text-align:right;"><nobr><span>'.$ckArr['ttl'].':</span>'.
					($ckArr['subTtl']?'<div style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;padding-top:2px;">'.$ckArr['subTtl'].'</div>':'').
					'</nobr></td>
						<td align="left" valign="top" width="100%" style="white-space:nowrap;"><div class="borderAll"
						style="background:#fff;padding:7px;overflow:hidden;overflow-y:scroll;height:'.$args['divHeight'].'px;width:'.$args['divWidth'].'px;">'.$relGroupHTML.'</div></td></tr>'; 
					break;
					case 'inputs': $relHTML.=$relGroupHTML; break;
				}
				if($relData[$ckTbl]['useDateCol']){ob_start(); ?>
					<script type="text/javascript">
                  function <?php print $ckTbl; ?>DateCheckboxToggle(ckRowID,trgr){ 
                     if(trgr=='date'){
								$("#db__"+ckRowID).prop('checked',($("#db__"+ckRowID+"_date").val()!=''?true:false));
							}else{
								if($("#db__"+ckRowID).prop('checked')==false){
									$("#db__"+ckRowID+"_date").val('');
									$("#dateDisp_"+ckRowID+"_date").html('');
									$("#dateReset_"+ckRowID+"_date").css('visibility','hidden');
								}
							}
						}
					</script>
				<?php $relHTML.=ob_get_clean();
				}
			} 
			return $relHTML;
		break;
		case 'process':
			//process all table relationships - NOTE that ckRows [rel] array will be empty since that data is set during editing but is not carried over during submission
			foreach($relData as $ckTbl => $ckArr){
				foreach($ckArr['src'] as $tRow){
					if($GLOBALS['db__'.$ckTbl.'_'.$tRow['id']]){$relData[$ckTbl]['rel']['_'.$tRow['id']]=$tRow['id'];}
					unset($GLOBALS['type__'.$ckTbl.'_'.$tRow['id']]);
					unset($GLOBALS['db__'.$ckTbl.'_'.$tRow['id']]);
					if($relData[$ckTbl]['useDateCol']){
						if($GLOBALS['db__'.$ckTbl.'_'.$tRow['id'].'_date']){$relData[$ckTbl]['rel_date']['_'.$tRow['id']]=strtotime($GLOBALS['db__'.$ckTbl.'_'.$tRow['id'].'_date']);}
						unset($GLOBALS['type__'.$ckTbl.'_'.$tRow['id'].'_date']);
						unset($GLOBALS['db__'.$ckTbl.'_'.$tRow['id'].'_date']);
					}
				}
			}
		break;
		case 'tableUpdate':
			//process all table relationships
			foreach($relData as $ckTbl => $ckArr){
				$relAssocTablePos=$ckArr['tablePos']; $relPanelTablePos=$relAssocTablePos==1?2:1; 
				//first clear all records in relations table for this record - not needed for new record inserts ($insertID instead of $recordID)
				if($ckRecID){
					$q="DELETE FROM `_table_relations` WHERE `tbl".$relPanelTablePos."`='".$curPanel."' AND `tbl".$relAssocTablePos."`='".$ckTbl."' AND `row".$relPanelTablePos."`='".$ckRecID."'";
					$cRes=processDB('query',$q); #error_log($q);
				}
				//process any new associations
				foreach($ckArr['rel'] as $relKey => $relID){
					$q="INSERT INTO `_table_relations` (`id`,`tbl".$relPanelTablePos."`,`row".$relPanelTablePos."`,`tbl".$relAssocTablePos."`,`row".$relAssocTablePos."`,`tStamp`".($relData[$ckTbl]['useDateCol']&&$ckArr['rel_date'][$relKey]?",`date`":"").") ".
					"VALUES('0','".$curPanel."','".$ckRecID."','".$ckTbl."','".$relID."','".time()."'".($relData[$ckTbl]['useDateCol']&&$ckArr['rel_date'][$relKey]?",'".$ckArr['rel_date'][$relKey]."'":"").")";
					processDB('query',$q); #error_log($q);
				}
			}
		break;
      case 'panelFilter': //these can also be setup directly in the panel file (ie, NO PAIN practitioners) - put here for convenience
         //$returnData[]=array('title'=>'Modality','type'=>'dbSelectRecordRelations2','table'=>'modalities');
         foreach($relData as $ckTbl => $ckArr){
            //$args is actually $returnData supplied by the filter setup case in the panel setup script, so return args regardless of what is or isn't added here
            $args[]=array('title'=>$ckArr['ttl'],'type'=>'dbSelectRecordRelations2','table'=>$ckTbl);
         }
         return $args;
      break;
		case 'relDisplay':
			$relHTML=""; relRecProcess2('relSetup',array('recordID'=>$row['id']));
			foreach($relData as $ckTbl => $ckArr){
				if($args['dispTable']&&$ckTbl!=$args['dispTable']){continue;}
				if(count($ckArr['rel'])>0){
					$relHTML.=($args['noStyle']?'':'<div'.($args['noTitle']?'>':' style="padding-top:3px;"><strong>')).($args['noTitle']?'':$ckArr['ttl'].($args['noStyle']?'<br />':'')).
					($args['noStyle']?'':($args['noTitle']?'':'</strong>').'<ul style="margin:5px 0px 5px 10px;padding:0px 0px 0px 6px;">');
					$ckArr['rel']=array_reverse($ckArr['rel']);
					foreach($ckArr['rel'] as $relID){
						$ckTitle=""; 
						### MAS HACK for instructor certificates - 12/12/18 ###
						if(!$args['noStyle'] && $relData[$ckTbl]['masCertDownload']){
							#error_log('inst|'.($relData[$ckTbl]['tablePos']==1?$relID:$row['id']).'|'.($relData[$ckTbl]['tablePos']==1?$row['id']:$relID));
							$crtLnk=urlencode(base64_encode('inst|'.($relData[$ckTbl]['tablePos']==1?$relID:$row['id']).'|'.($relData[$ckTbl]['tablePos']==1?$row['id']:$relID)));
							$ckTitle='<a href="/content/templates/certificate.php?prc=pdf&crt='.$crtLnk.'" target="_blank" style="position:relative;top:0px;margin-right:5px;"><img 
							src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="14" height="14" align="absmiddle" /></a>';
						}
						### END MAS HACK ###
						if(!$args['noDate'] && $relData[$ckTbl]['useDateCol'] && $ckArr['rel_date']['_'.$relID]){$ckTitle.=($ckTitle?" ":"").date("n/j/y",$ckArr['rel_date']['_'.$relID]).' : ';}
						foreach($ckArr['cols'] as $relCol){$ckTitle.=($ckTitle?" ":"").($relCol=='date'?date("n/j/y",$ckArr['src']['_'.$relID][$relCol]).' -':$ckArr['src']['_'.$relID][$relCol]);}
						if($ckTitle){$relHTML.=($args['noStyle']?'':'<li style="line-height:1.3em;padding-right:5px;margin-bottom:2px;">').$ckTitle.($args['noStyle']?'<br />':'</li>');}
					}
					$relHTML.=($args['noStyle']?'':'</ul></div>');
				}
			}
			return $relHTML;
		break;
		case 'relDelete':
			global $result;
			//reset the internal DB pointer to the first row
			@processDB('seek',$result,0);
			#error_log('----- start -----');
			while(@$dRow=processDB('assoc',$result)){
				foreach($relData as $ckTbl => $ckArr){
					$relAssocTablePos=$ckArr['tablePos']; $relPanelTablePos=$relAssocTablePos==1?2:1; #error_log("DELETE FROM `_table_relations` WHERE `tbl".$relPanelTablePos."`='".$curPanel."' AND `row".$relPanelTablePos."`='".$dRow['id']."'");
					$ckRes=processDB('query',"DELETE FROM `_table_relations` WHERE `tbl".$relPanelTablePos."`='".$curPanel."' AND `row".$relPanelTablePos."`='".$dRow['id']."'"); 
				}
			}
		break;
	}
}

## PRESERVING THIS OLDER VERSION FOR LORD + HEINLEIN SITE ##
function relRecProcess($rStep){
	global $curPanel, $recordID, $row;
	global $relData, $relMyTable; $relAssocTable=$relMyTable==1?2:1;
	switch($rStep){
		case 'initSetup': ## NOTE - this script currently ASSUMES we're working with tables that have an id and title column ##
			foreach($relData as $ckTbl => $ckTtl){
				$relData[$ckTbl]=array('ttl'=>$ckTtl,'rel'=>array(),'src'=>array());
            $altDbOpen=accessData('altTableDbCheck','connect',$ckTbl); //connect to alternate database if needed
            $tRes=processDB('query',"SELECT `id`,`title` FROM `".$ckTbl."` ORDER BY `dispOrder`+0 ASC");
            if($altDbOpen){connectDB();$altDbOpen=0;}
				while($tRow=processDB('assoc',$tRes)){$relData[$ckTbl]['src']['_'.$tRow['id']]=$tRow;}
			}
		break;
		case 'relSetup':
			//retrieve any existing table relationships - reset rel array in case it was previously populated
			foreach($relData as $ckTbl => $ckTtl){$relData[$ckTbl]['rel']=array();}
			if($recordID){	
				$ckRes=processDB('query',"SELECT * FROM `_table_relations` WHERE `tbl".$relMyTable."`='".$curPanel."' AND `row".$relMyTable."`='".$recordID."'");
				while($ckRow=processDB('assoc',$ckRes)){
					if(array_key_exists($ckRow['tbl'.$relAssocTable],$relData)){$relData[$ckRow['tbl'.$relAssocTable]]['rel'][]=$ckRow['row'.$relAssocTable];}
				}
			}
		break;
		case 'checkboxSetup':
			//setup checkbox relationship collections
			$relHTML=""; relRecProcess('relSetup');
			foreach($relData as $ckTbl => $ckArr){
				ob_start(); 
				foreach($ckArr['src'] as $tRow){#error_log($ckArr['rel'].', '.count($ckArr['rel']).', '.in_array($tRow['id'],$ckArr['rel']));
					if($recordID){$row[$ckTbl.'_'.$tRow['id']]=in_array($tRow['id'],$ckArr['rel'])!==false?1:0;}
					print dbCheckBoxSetup(array('title'=>'','DBcol'=>$ckTbl.'_'.$tRow['id'],'checked'=>0,'checkboxLabel'=>$tRow['title']));
				}
				$HTMLinput=ob_get_clean();
				$relHTML.=dbInputGroupSetup(array('title'=>'Related '.$ckArr['ttl'],'closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
			}
			return $relHTML;
		break;
		case 'process':
			//process all table relationships - NOTE that ckRows [rel] array will be empty since that data is set during editing but is not carried over during submission
			foreach($relData as $ckTbl => $ckArr){
				foreach($ckArr['src'] as $tRow){
					if($GLOBALS['db__'.$ckTbl.'_'.$tRow['id']]){$relData[$ckTbl]['rel'][]=$tRow['id'];}
					unset($GLOBALS['type__'.$ckTbl.'_'.$tRow['id']]);
					unset($GLOBALS['db__'.$ckTbl.'_'.$tRow['id']]);
				}
			}
		break;
		case 'tableUpdate':
			//first clear all records in relations table for this practice record - not needed for new record inserts ($insertID instead of $recordID)
			if($recordID){$cRes=processDB('query',"DELETE FROM `_table_relations` WHERE `tbl".$relMyTable."`='".$curPanel."' AND `row".$relMyTable."`='".$recordID."'");}
			//process all table relationships
			foreach($relData as $ckTbl => $ckArr){
				foreach($ckArr['rel'] as $relID){
					processDB('query',"INSERT INTO `_table_relations` (`id`,`tbl".$relMyTable."`,`row".$relMyTable."`,`tbl".$relAssocTable."`,`row".$relAssocTable."`,`tStamp`) VALUES('0','".$curPanel."','".$recordID."','".$ckTbl."','".$relID."','".time()."')");
				}
			}
		break;
		case 'relDisplay':
			$relHTML=""; $recordID=$row['id']; relRecProcess('relSetup');
			foreach($relData as $ckTbl => $ckArr){
				if(count($ckArr['rel'])>0){
					$relHTML.='<div style="padding-top:3px;"><strong>'.$ckArr['ttl'].'</strong><ul style="margin:5px 0px 5px 10px;padding: 0px 0px 0px 10px;">';
					foreach($ckArr['rel'] as $relID){
						$relHTML.='<li style="line-height:1.4em;padding-right:7px;">'.$ckArr['src']['_'.$relID]['title'].'</li>';
					}
					$relHTML.='</ul></div>';
				}
			}
			return $relHTML;
		break;
	}
}




?>