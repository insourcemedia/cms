<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	switch($getData){
	
	case 'input':
		ob_start();
				
		print dbFieldSetup(array('title'=>'Password','DBcol'=>'pswd','note'=>'','width'=>300,'validate'=>1,'encryptKey'=>accessData('encstr')));
	
		print dbTextAreaSetup(array('title'=>'Notes','DBcol'=>'notes','width'=>300,'note'=>'(optional)'));
	
		print dbDatePickerSetup(array('title'=>'Start Date','note'=>'','DBcol'=>'startDate','validate'=>1,'hideReset'=>0,'showDef'=>0));
		print dbDatePickerSetup(array('title'=>'End Date','note'=>'','DBcol'=>'stopDate','validate'=>1,'hideReset'=>0,'showDef'=>0));
		#print dbDateSelectSetup(array('title'=>'Start Date','DBcol'=>'startDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1));
		#print dbDateSelectSetup(array('title'=>'End Date','DBcol'=>'stopDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1));
		
		print dbCheckBoxSetup(array('title'=>'Active','DBcol'=>'approved','checked'=>1));
		
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//include any custom processing if requested
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));

		if($GLOBALS['db__pswd']){$GLOBALS['db__pswd']=encryptData(accessData('encstr'),$GLOBALS['db__pswd'],1);}
		
		//process the date variables
		dbDatePickerProcess(array('DBcol'=>'startDate'));
		dbDatePickerProcess(array('DBcol'=>'stopDate','endOfDay'=>1));
		#dbDateProcess(array('DBcol'=>'startDate','isInt'=>1));
		#dbDateProcess(array('DBcol'=>'stopDate','isInt'=>1,'endOfDay'=>1));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));;			
		
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		#dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordEdit($getData);}
		//include the associations capture function
		#if($multiCats){$returnData.=assocProcess(array('category'));}
		#if($showPgSelect){$returnData.=assocProcess(array('assocPages'));}
		//since we have multiple assocs to update - remove the 'return' strings from them, so that they all execute
		#if($multiCats && $showPgSelect){$returnData=str_replace("return","",$returnData)."\nreturn true;\n";}
	break;
	
	/*//HTML editor options
	case 'HTMLeditorH': return 350; break;
	case 'HTMLeditorW': return 590; break;
	case 'HTMLeditorCSS': return "/_css/content.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,|,link,unlink"; break;
	case 'HTMLeditorBtns2':return "cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	case 'HTMLeditorBtns3':return ""; break;
	case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;
	*/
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
		//code here to run when records are being deleted - if the image column is a lib type and we are not using shared images, add that image column to the delete list
		#$delCols=strpos($imgCol,'lib')!==false&&!$shareImages?array($imgCol=>$curPanel):array();
		#removeReorderProcess($delCols,1,array('multiLevel'=>@$categorized?1:0));
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Password','type'=>'dbField','column'=>'pswd');
		
		$returnData[]=array('title'=>'Start Date','type'=>'dbDateSpan','column'=>'startDate','isInt'=>1);
		$returnData[]=array('title'=>'End Date','type'=>'dbDateSpan','column'=>'stopDate','isInt'=>1);
		
		$returnData[]=array('title'=>'Active','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		$returnData="id";
		#$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		
		$headerList=array('Password'=>0,'Start Date'=>'startDate','End Date'=>'stopDate','Notes'=>0,'Active'=>'approved');
		
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		
		$returnData.=cellDisplay(array('data'=>$row["pswd"],'showNone'=>1,'useGray'=>0,'class'=>'bodySmallBold'/*,'max-width'=>200*/,'decrypt'=>1));
		#$returnData.=hasContentDisplay($row["notes"],0,1);
	
		$returnData.=cellDisplay(array('data'=>$row["startDate"]?date("n/j/y",$row["startDate"]):'','showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>$row["stopDate"]?date("n/j/y",$row["stopDate"]):'','showNone'=>1,'useGray'=>1));
	$returnData.=cellDisplay(array('data'=>$row["notes"],'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1/*,'max-width'=>200*/));
	
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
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