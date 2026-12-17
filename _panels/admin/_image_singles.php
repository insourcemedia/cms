<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$showSubmission=$_SESSION['sitePanels'][$curPanel]['showSubmission'];

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row;
	global $showThumbnails, $showTitle, $showDescription, $showSubmission, $showDispOrder, $categorized, $multiCats, $showWeblink, $showTarget;
	switch($getData){
	
	case 'input':
		ob_start();
		
		print dbOrderAndCatsSetup();
		
		if($showSubmission){
			print dbFieldSetup(array('title'=>'Submission Name','DBcol'=>'name','width'=>260,'validate'=>0));
			print dbFieldSetup(array('title'=>'Submission Email','DBcol'=>'eAdd','width'=>260,'validate'=>0,'uniqueCheck'=>0,'encryptKey'=>accessData('encstr')));
		}
		print dbFileSetup(array('title'=>'Image','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'hideFiles'=>1,'fileType'=>'Image'));
		#if($_SESSION['sitePanels'][$curPanel]['separateThumb']==1){
		if($showThumbnails){print dbFileSetup(array('title'=>'Thumbnail','note'=>'(optional)','DBcol'=>'myimg_thumb','allowUpload'=>1,'allowRemove'=>0,'closed'=>1,'previewOpen'=>1,'allowRename'=>0,'hideFiles'=>1,'fileType'=>'Image'));}
		if($showTitle){print dbFieldSetup(array('title'=>'Title','note'=>'','DBcol'=>'title','width'=>380,'validate'=>0,'isInt'=>0,'defText'=>''));}
		if($showDescription){print dbTextAreaSetup(array('title'=>'Description','DBcol'=>'description','width'=>380,'rows'=>4,'validate'=>0));}
		if($showWeblink){print dbFieldSetup(array('title'=>'Weblink','note'=>''/*'(optional)'*/,'DBcol'=>'weblink','width'=>380,'validate'=>0));}
		if($showTarget){print dbSelectSetup(array('title'=>'Link Target','DBcol'=>'target','selectList'=>array("_self"=>"Same Window","_blank"=>"New Window")));}
		#print dbTextAreaSetup(array('title'=>'Summary','DBcol'=>'summary','width'=>300,'rows'=>4));
		#print dbFieldSetup(array('title'=>'Copy Pos H','note'=>'(horiz offset)','DBcol'=>'copyH','size'=>10,'validate'=>1,'isInt'=>1,'defText'=>'665'));
		#print dbActionSelectSetup(array('title'=>'Link','DBcol'=>'action','noHTML'=>1,/*'defAction'=>'page',*/'showLinkRef'=>1,'hideTemplates'=>1));
		#print dbFieldSetup(array('title'=>'Copy Pos V','note'=>'(vert offset)','DBcol'=>'copyV','size'=>10,'validate'=>1,'isInt'=>1,'defText'=>'30'));
		#print dbSelectSetup(array('title'=>'Category','DBcol'=>'category','selectList'=>'DBcol','sort'=>1,'allowNew'=>1,'selectOneDef'=>1,'firstOption'=>'[Direct Access Only]'));
		#print dbTextAreaSetup(array('title'=>'Subtitle:','DBcol'=>'subtitle','cols'=>50,'rows'=>5));
		#print dbCheckBoxSetup(array('title'=>'Show in Library','DBcol'=>'libShow','checked'=>1));
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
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
	 	dbCheckboxProcess(array('approved'/*,'libShow'*/));
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}
		
		//process email address - force to lowercase
		if($showSubmission){
			if($GLOBALS['db__eAdd']){$GLOBALS['db__eAdd']=encryptData(accessData('encstr'),strtolower($GLOBALS['db__eAdd']),1);}
		}
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		#dbSelectProcess(array('DBcol'=>'category'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));;			
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_thumb','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>1,'uploadFolder'=>'file_thumbs');
		#$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>array('PDF','DOC','RTF','TXT','PUB'),'overwriteOK'=>1);
		$uploadList[]=array('DBcol'=>'myimg_1','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
		if($showThumbnails){$uploadList[]=array('DBcol'=>'myimg_thumb','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
			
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
	break;
	
	/*//HTML editor options
	case 'HTMLeditorH': return 350; break;
	case 'HTMLeditorW': return 590; break;
	case 'HTMLeditorCSS': return "/_css/input.css"; break;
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
	global $row, $curPanel, $filterString;
	global $showThumbnails, $showTitle, $showDescription, $showSubmission, $showDispOrder, $categorized, $multiCats, $showWeblink, $showTarget;
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
		#$delCols=array('myimg_1'=>$curPanel);
		#removeReorderProcess($delCols,0);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		if($showSubmission){
			$returnData[]=array('title'=>'Submission Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
			$returnData[]=array('title'=>'Submission Name','type'=>'dbField','column'=>'name');
		}
      if($showTitle){$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');}
		#$returnData[]=array('title'=>'Subtitle','type'=>'dbField','column'=>'subtitle');
		#$returnData[]=array('title'=>'Page','type'=>'dbSelect','column'=>'page');
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Show in Library','type'=>'dbSelect','column'=>'libShow','boolean'=>1);
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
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
		#$returnData="id";
		$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
      $headerList['Image']=0;
		if($showThumbnails){$headerList['Thumbnail']=0;}
		if($showTitle){$headerList['title']=0;}
		if($showDescription){$headerList['Description'.($_SESSION['sitePanels'][$curPanel]['displayDesc']?'':'<br />Available')]=0;}
		if($showWeblink){$headerList['Weblink']=0;}
		#if($showTarget){$headerList['Target']=0;}
		if($showSubmission){
			$headerList['Name']=0;
			$headerList['Email']=0;
		}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		$returnData.=filePreviewDisplay($row["myimg_1"],1);
		if($showThumbnails){$returnData.=filePreviewDisplay($row["myimg_thumb"],1);}
		if($showTitle){$returnData.=cellDisplay(array('data'=>$row["title"],'class'=>'bodySmallBold','isLink'=>0,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>0));}
      if($showDescription){$returnData.=$_SESSION['sitePanels'][$curPanel]['displayDesc']?cellDisplay(array('data'=>$row["description"],'style'=>'max-width:200px;','showNone'=>1,'useGray'=>1)):hasContentDisplay($row["description"]);}
		if($showWeblink){$returnData.=cellDisplay(array('data'=>$row["weblink"],'class'=>'bodySmallHot','isLink'=>1,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
		if($showSubmission){
			$returnData.=cellDisplay(array('data'=>$row["name"],'showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["eAdd"],'decrypt'=>1,'isEmail'=>1,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallHot'));
		}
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