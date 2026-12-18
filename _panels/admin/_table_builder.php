<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

## CREATED FOR MLSERVICES.COM SITE ##

$showDispOrder=1;
$categorized=0;
$maxCols=6;
$maxRows=30;

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $maxCols, $maxRows; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		ob_start();
		
		print dbOrderAndCatsSetup(array('descOrder'=>0));
		
		print dbFieldSetup(array('title'=>'Table Name','DBcol'=>'title','width'=>600,'readonly'=>0));
		
		print dbFieldSetup(array('title'=>'Top Note','note'=>'above table','DBcol'=>'notes_top','width'=>600,'readonly'=>0));
		
		print dbTextAreaSetup(array('title'=>'Bottom Notes','note'=>'below table','DBcol'=>'notes_bottom','rows'=>20,'width'=>600,'readonly'=>0));
		
		print dbSelectSetup(array('title'=>'Bottom Notes <br />Placement','DBcol'=>'notes_bottom_pos', 'selectList'=>array('Under Table','Page Bottom')));
	
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
			
		#$HTMLinput=ob_get_clean();
		#print dbInputGroupSetup(array('title'=>'General Setup','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
		#ob_start();
		
		$tblData=$recordID&&$row['tblData']?unserialize($row['tblData'],['allowed_classes'=>false]):array();
		$tblCols=$recordID&&$row['tbl_cols']?$row['tbl_cols']:2;
		$tblRows=$recordID&&$row['tbl_rows']?$row['tbl_rows']:1;
		?>
        <tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
		<tr class="barGray"><td class="bodySmallBold" align="center" colspan="2" style="padding-top:8px;padding-bottom:9px;border-top:1px solid rgb(200,200,200);">Rate Table Setup</td></tr>
			
        <input type="hidden" name="type__tblData" id="type__tblData" value="TEXT" />
        <input type="hidden" name="db__tblData" id="db__tblData" value="" />
        <tr class="barGrayColor"><td align="center" colspan="2" style="padding-top:10px;padding-bottom:8px;" class="bodySmallBold">
        	Table Columns: <?php print dbSelectSetup(array('title'=>'','DBcol'=>'tbl_cols', 'selectList'=>'numList', 'minVal'=>2, 'maxVal'=>$maxCols,'onchange'=>"updateTbl();",'noTR'=>1)); ?>
			&nbsp;&nbsp; Table Rows: <?php print dbSelectSetup(array('title'=>'','DBcol'=>'tbl_rows', 'selectList'=>'numList', 'minVal'=>1, 'maxVal'=>$maxRows,'onchange'=>"updateTbl();",'noTR'=>1)); ?>
       	</td></tr>
		<tr class="barGrayColor"><td align="center" colspan="2" style="padding-top:10px;padding-bottom:8px;">
        	<table id="ratesTable" class="formTable formTableBorderGray" cellpadding="4" cellspacing="0" border="0">
                <tbody>
                    <tr style="background:#d3e2e9;font-weight:bold;">
                        <td>Hide</td>
                        <?php  
						for($i=1;$i<=$tblCols;$i++){
							print '<td>'.dbSelectSetup(array('title'=>'','DBcol'=>'hide_'.$i, 'selectList'=>array('Never Hide','Small Tablet','Large Phone','Small Phone'),'noTR'=>1,'style'=>'width:100%;','defSelect'=>@$tblData['col'.$i]['hide'])).'</td>';
						}
						?>
                    </tr>
                    <tr style="background:#bcd3dd;font-weight:bold;">
                        <td>Head</td>
                        <?php  
						for($i=1;$i<=$tblCols;$i++){
							print '<td><input type="text" name="head_'.$i.'" value="'.@str_replace('"',"&quot;",$tblData['col'.$i]['head']).'" style="width:170px;" /></td>';
						}
						?>
                    </tr>
                    <?php  
					for($ii=1;$ii<=$tblRows;$ii++){
						$rowColor=$ii%2==0?'f2f2f2':'fff';
						print '<tr style="background:#'.$rowColor.';"><td>Row '.$ii.'</td>';
						for($i=1;$i<=$tblCols;$i++){
							print '<td><input type="text" name="row_'.$ii.'_'.$i.'" value="'.@str_replace('"',"&quot;",$tblData['col'.$i]['rows']['row'.$ii]).'" style="width:170px;" /></td>';
						}
						print '</tr>';
					}
					?>
                </tbody>
        	</table>
        </td></tr>
		<script type="text/javascript">
			function updateTbl(){
				//make sure we have the appropriate number of rows and columns - adjust to include static columns and rows
				colSelCt=parseInt($("#db__tbl_cols").val())+1;
				colCurCt=$("#ratesTable tbody > tr:first-child td").length; 
				rowSelCt=parseInt($("#db__tbl_rows").val())+2;
				rowCurCt=$("#ratesTable tbody tr").length; 
				//alert(colSelCt+', '+colCurCt+', '+rowSelCt+', '+rowCurCt);
				//adjust columns if needed
				if(colSelCt!=colCurCt){
					dif=colSelCt-colCurCt;
					if(dif<0){ //remove columns
						for(i=colCurCt;i>colSelCt;i--){$('#ratesTable tr td:last-child').remove();}
					}else{ //add columns - starting with a column after the current col count
						for(i=(colCurCt+1);i<=colSelCt;i++){
							//add hide select
							htm=$('#ratesTable tr:nth-child(1) td:nth-child(2)').html();
							$('#ratesTable tr:nth-child(1)').append('<td>'+htm+'</td>');
							$('#ratesTable tr:nth-child(1) td:last-child select').val('').attr('name','db__hide_'+(i-1));
							//add column head
							htm=$('#ratesTable tr:nth-child(2) td:nth-child(2)').html();
							$('#ratesTable tr:nth-child(2)').append('<td>'+htm+'</td>');
							$('#ratesTable tr:nth-child(2) td:last-child input').val('').attr('name','head_'+(i-1));
							//add column row inputs
							for(ii=3;ii<=rowCurCt;ii++){
								htm=$('#ratesTable tr:nth-child('+ii+') td:nth-child(2)').html();
								$('#ratesTable tr:nth-child('+ii+')').append('<td>'+htm+'</td>');
								$('#ratesTable tr:nth-child('+ii+') td:last-child input').val('').attr('name','row_'+(ii-2)+'_'+(i-1));
							}
						}
					}
				}
				//adjust rows if needed
				if(rowSelCt!=rowCurCt){
					dif=rowSelCt-rowCurCt;
					if(dif<0){ //remove rows
						for(i=rowCurCt;i>rowSelCt;i--){$('#ratesTable tr:last-child').remove();}
					}else{ //add rows - starting with a row after the current row count
						for(i=(rowCurCt+1);i<=rowSelCt;i++){
							//add row title
							rowColor=i%2==0?'f2f2f2':'fff';
							$('#ratesTable tr:last-child').after('<tr style="background:#'+rowColor+'"><td>Row&nbsp;'+(i-2)+'</td></tr>');
							//add row inputs for all columns - NOTE there should now be colSelCt columns available
							for(ii=2;ii<=colSelCt;ii++){ 
								htm=$('#ratesTable tr:nth-child(3) td:nth-child(2)').html();
								$('#ratesTable tr:last-child').append('<td>'+htm+'</td>');
								$('#ratesTable tr:last-child td:last-child input').val('').attr('name','row_'+(i-2)+'_'+(ii-1));
							}
						}
					}
				}
				//resize window if needed
				opener.checkPopSize();setTimeout(function(){opener.checkPopSize();},350);
			}
		</script>
		<?php
		#$HTMLinput=ob_get_clean();
		#print dbInputGroupSetup(array('title'=>'Table Setup','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//add any extra validations here for custom input above (for input not run through the standard functions, or requiring extra validations)
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		$tblData=array();
		for($i=1;$i<=$maxCols;$i++){
			if($GLOBALS['db__hide_'.$i]){
				$tblData['col'.$i]=array('hide'=>$GLOBALS['db__hide_'.$i],'head'=>$GLOBALS['head_'.$i],'rows'=>array());
				unset($GLOBALS['db__hide_'.$i]); unset($GLOBALS['type__hide_'.$i]);
				for($ii=1;$ii<=$maxRows;$ii++){
					if($GLOBALS['row_'.$ii.'_'.$i]||$GLOBALS['row_'.$ii.'_'.$i]=='0'){$tblData['col'.$i]['rows']['row'.$ii]=$GLOBALS['row_'.$ii.'_'.$i];}
				}
			}
		}
		$GLOBALS['db__tblData']=serialize($tblData);
		$GLOBALS['html__tblData']=1;
		
		//process checkboxes
	 	#dbCheckboxProcess(array('approved'/*,'faqPage'*/));
		
		//process category if applicable
		#if(@$categorized){dbCategoryProcess($categorized);}
		
		//process HTML editors
	 	#dbHTMLprocess(array('actionContent'));
		
		//process HTML editors
	 	#dbHTMLprocess(array('content'));
		
		//process select setups that have an alternate field entry
		//dbSelectProcess(array('DBcol'=>'specialty'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'date','isInt'=>1));	
		#dbDatePickerProcess(array('DBcol'=>'date'));
				
		
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>1);
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		#$processOK=dbFileProcessSetup($uploadList);
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
	break;
	
	case "onSubmitJS":
		#global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		//include the associations capture function
		#if($multiCats){$returnData.=assocProcess(array('category'));}
		#$returnData.=assocProcess(array('assocPages'));
	break;
	
	//HTML editor options
	#case 'HTMLeditorH': return 350; break;
	#case 'HTMLeditorW': return 600; break;
	#case 'HTMLeditorCSS': return "/_css/input.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,styleselect,formatselect"; break;
	#case 'HTMLeditorBtns2':return "bullist,numlist,|,link,unlink,|,image,media,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	#case 'HTMLeditorBtns3':return ""; break;
	#case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $maxCols, $maxRows; //panel globals
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
		#$delCols=array('myimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Table Name','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1,'emailOnlyOpt'=>0);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Display<br />Order'=>'dispOrder','Table Name'=>'title','Published'=>'approved');
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		$returnData.=cellDisplay(array('data'=>$row['title']));
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
	break;
	
	case 'noDelete':
		return 0;
	break;
	
	case 'noEdit':
		return 0;
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup(1,1,1);
	}
}


?>