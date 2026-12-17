<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//setup correct states list depending on global shipping area
if($_SESSION['masterPrefs']['globalShipping']&&!$_SESSION['cart']['noShipGlobal']){$locSelect='statesprovincesInt';}
elseif($_SESSION['masterPrefs']['canadaShipping']&&!$_SESSION['cart']['noShipCanada']){$locSelect='statesprovinces';}
elseif($_SESSION['masterPrefs']['contiguousOnlyShipping']){$locSelect='statesContiguous';}
else{$locSelect='states';}
		
//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $locSelect;
	switch($getData){
	
	case 'input':
		ob_start(); 
		
		print dbFieldSetup(array('title'=>'Shipping Alert Title','DBcol'=>'title','width'=>616,'validate'=>1));
		
		print dbHTMLeditorSetup(array('title'=>'Shipping Alert Message','DBcol'=>'message','showLinkRef'=>1,'defText'=>'<p></p>'));
		
		print dbFieldSetup(array('title'=>'Continue Button Title','DBcol'=>'continue','width'=>300,'validate'=>1,'defText'=>'Agree and Continue'));
		
		print dbAssocIframeSetup(array('title'=>'Applicable States/Provinces','note'=>'','DBcol'=>'locations','height'=>200,'width'=>307,
		'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=locations&checkSelectList='.$locSelect.'&selectAll=1&orderBy=title&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
	
		print dbCheckBoxSetup(array('title'=>'Active','DBcol'=>'approved','checked'=>1));
		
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
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));
		
		//process HTML editors
	 	dbHTMLprocess(array('message'));
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));;	
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_banner','allowedExt'=>array('JPG','JPEG','PNG'),'uploadFolder'=>'page_headers','overwriteOK'=>1);
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		#$processOK=dbFileProcessSetup($uploadList);
		
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		#dispOrderProcess();
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; 
		#if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		//include the associations capture function
		$returnData.=assocProcess(array('locations'));
		//since we have multiple assocs to update - remove the 'return' strings from them, so that they all execute
		#if($multiCats && $showPgSelect){$returnData=str_replace("return","",$returnData)."\nreturn true;\n";}
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return 280; break;
	case 'HTMLeditorW': return 600; break;
	/*case 'HTMLeditorCSS': return "/_css/input.css"; break;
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
	global $row, $curPanel, $filterString, $locSelect;
	switch($getData){
	
	case 'title':
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('libimg_banner'=>$curPanel);
		#removeReorderProcess($delCols,1);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Location','type'=>'dbSelect','column'=>'locations','assoc'=>1,'selectList'=>$locSelect,'sort'=>1);
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Website','type'=>'dbField','column'=>'weblink');
		#$returnData[]=array('title'=>'Subtitle','type'=>'dbField','column'=>'subtitle');
		#$returnData[]=array('title'=>'Page','type'=>'dbSelect','column'=>'page');
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Show in Library','type'=>'dbSelect','column'=>'libShow','boolean'=>1);
		#$returnData[]=array('title'=>'State','type'=>'dbSelect','column'=>'state');
		#$returnData[]=array('title'=>'Show in Store','type'=>'dbSelect','column'=>'storeShow','boolean'=>1);
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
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
		$headerList=array('Title'=>'title',"Message<br />Available"=>0,"Shipping<br />Locations"=>0,'Published'=>'approved');
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		$returnData.=cellDisplay(array('data'=>$row["title"],'showNone'=>1,'useGray'=>1));
		$returnData.=hasContentDisplay($row["message"]);
		$returnData.=assocListDisplay($row["locations"],0,array('collapsableMenu'=>1,'selectList'=>$locSelect));
		#$returnData.=filePreviewDisplay($row["libimg_banner"],1);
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