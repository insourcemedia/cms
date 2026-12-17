<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row; //standard globals
	switch($getData){
	
	case 'input':
		ob_start(); ?>
		<!--BEGIN CUSTOM CONTENT-->
		<?php
		print dbSelectSetup(array('title'=>'Type','DBcol'=>'type','selectList'=>array('Permanent','Temporary')));
		print dbFieldSetup(array('title'=>'Old URL','note'=>'','DBcol'=>'oldURL','width'=>300,'validate'=>1));
		print dbFieldSetup(array('title'=>'New URL','note'=>'','DBcol'=>'newURL','width'=>300,'validate'=>1));
      print dbTextAreaSetup(array('title'=>'Notes','DBcol'=>'notes','width'=>300,'rows'=>5));
		print dbCheckBoxSetup(array('title'=>'Redirect Active','DBcol'=>'approved','checked'=>1));
		?>
		
		<!--END CUSTOM CONTENT-->
		<?php $returnData.= ob_get_clean();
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
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));
		
		if(strpos($GLOBALS['db__oldURL'],'http')!==false){$tmp=explode('//',$GLOBALS['db__oldURL'],2); $tmp=explode('/',$tmp[1],2); $GLOBALS['db__oldURL']='/'.$tmp[1];}
		if(strpos($GLOBALS['db__newURL'],'http')!==false){$tmp=explode('//',$GLOBALS['db__newURL'],2); $tmp=explode('/',$tmp[1],2); $GLOBALS['db__newURL']='/'.$tmp[1];}
		$GLOBALS['html__oldURL']=1; //dont HTML encode these links
		$GLOBALS['html__newURL']=1; //dont HTML encode these links
		
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		#dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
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
	global $curPanel, $row, $showRows, $filterString; //standard globals
	switch($getData){
	
   case 'title':
      //show applicable panel title controls & info
      ob_start(); ?>
      <a href="/_panels/scripts/_xls_filters.php?curPanel=_page_not_found&fExt=csv&xlsOrderBy=tStamp+DESC&pgTitle=Page+Not+Found+Report" target="_blank" class="cssBtn" style="position:relative;top:-2px;margin-left:6px;"><img src="/_images/shared/arrowG_closed.gif" /> Show Page Not Found Report</a>
      <?php $returnData.=ob_get_clean();
   break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
		#$delCols=array('myimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		#$returnData[]=array('title'=>'Type','type'=>'dbSelect','column'=>'type');
		$returnData[]=array('title'=>'Old URL','type'=>'dbField','column'=>'oldURL');
		$returnData[]=array('title'=>'New URL','type'=>'dbField','column'=>'newURL');
		#$returnData[]=array('title'=>'Display Subpage','type'=>'dbSelect','column'=>'assocPages','assoc'=>1,'checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title','condCol'=>'action','condVal'=>'html|_page_setup','sort'=>1);
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#if(@$_SESSION['sitePanels'][$curPanel]['ticker']){$returnData[]=array('title'=>'Ticker Published','type'=>'dbSelect','column'=>'ticker','boolean'=>1);}
		$returnData[]=array('title'=>'Active','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1,'emailOnlyOpt'=>0);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		#$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		#$returnData="ASC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Old URL'=>'oldURL','New URL'=>'newURL','Type'=>'type','Notes'=>'','Redirect Active'=>'approved');
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		#if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		#$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'','nobr'=>1,'showNone'=>1,'userGray'=>1));
		#if(@$categorized){$returnData.=categoryDisplay(array('data'=>$row["category"],'class'=>'bodySmallBlue'));}
		$returnData.=cellDisplay(array('data'=>$row["oldURL"]/*,'style'=>'max-width:300px;'/*,'align'=>'left'*/));
		$returnData.=cellDisplay(array('data'=>$row["newURL"]/*,'style'=>'max-width:300px;'/*,'align'=>'left'*/));
      $returnData.=cellDisplay(array('data'=>(!$row["type"]?'Permanent':$row['type'])/*,'style'=>'max-width:300px;'/*,'align'=>'left'*/));
      $returnData.=cellDisplay(array('data'=>$row["notes"],'collapsableMenu'=>1));
      #$returnData.=hasContentDisplay($row["actionContent"]);
		#$returnData.=assocListDisplay($row["assocPages"],0,array('checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title','collapsableMenu'=>1));
		#$returnData.=booleanToggleDisplay(array('DBcol'=>'faqPage','bkgd'=>0,'reverse'=>0));
		#if(@$_SESSION['sitePanels'][$curPanel]['pgLink']){$returnData.=recordLinkDisplay(1,0);}
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		#$returnData.='<td align="center" >'.$row["dispOrder"].'&nbsp;</td>';
		#$returnData.='<td align="left" class="bodySmallBold" style="padding-left:20px;">'.$row["title"].'&nbsp;</td>';
		#$returnData.='<td align="center">'.convertToHTML($row["description"]).'&nbsp;</td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["eventDate"])).'</nobr></td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["archiveDate"])).'</nobr></td>';
		#$returnData.='<td align="center">'.$row["author"].'&nbsp;</td>';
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