<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $showPgLink; //standard globals
	switch($getData){
	
	case 'input':
		ob_start(); ?>
		<!--BEGIN CUSTOM CONTENT-->
		<?php
		print dbFieldSetup(array('title'=>'Title','DBcol'=>'title','width'=>416,'validate'=>1));
		#print dbHTMLeditorSetup(array('title'=>'Content','DBcol'=>'actionContent','defText'=>'<p></p>'));
		print dbFileSetup(array('title'=>'Image','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'image'));
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		$returnData=ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));
		
		//process HTML editors
	 	#dbHTMLprocess(array('actionContent'));
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);	
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
	break;
	
	case "onSubmitJS":
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return 400; break;
	case 'HTMLeditorW': return 400; break;
	case 'HTMLeditorCSS': return "/_css/input.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,styleselect,formatselect"; break; #|,justifyleft,justifycenter,justifyright,justifyfull
	case 'HTMLeditorBtns2':return "bullist,numlist,|,outdent,indent,blockquote,|,link,unlink,|,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	case 'HTMLeditorBtns3':return ""; break;
	case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess, $showPgLink; //standard globals
	switch($getData){
	
	case 'title':
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
	break;
	
	
	case 'hardcodeFilters':
	break;
	
	
	case 'defSortBy':
		$returnData="id";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Title'=>'title','Chart Graphic'=>0,/*'Has Content'=>0,*/'Published'=>'approved');
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		$returnData.=cellDisplay(array('data'=>$row["title"],'showNone'=>1,'useGray'=>0));
		$returnData.=filePreviewDisplay($row["myimg_1"],0);
		#$returnData.=hasContentDisplay($row["actionContent"],0);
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