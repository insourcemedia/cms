<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$imgCol=$imgInputType?$imgInputType:'libimg_1';
$imgDir=$shareImages?'_image_uploads':$curPanel;

$subTextTitle=$_SESSION['sitePanels'][$curPanel]['subTextTitle']?$_SESSION['sitePanels'][$curPanel]['subTextTitle']:'Subtext';
$showImgCrop=$_SESSION['sitePanels'][$curPanel]['showImgCrop']?1:0;
$hideAction=!empty($_SESSION['sitePanels'][$curPanel]['noAction'])?1:0;

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $noEditCats, $customProcess, $editorWidth; //standard globals
	global $showHTML, $showDateRange, $showLink, $showLinkTitle, $showDescription, $hideImage, $imgInputType, $shareImages, $showClickTrack, $imgCol, $imgDir, $showDescHTML, $subTextTitle, $showImgCrop, $hideAction; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		
		print dbOrderAndCatsSetup();
		
		if($_SESSION['sitePanels'][$curPanel]['titleMultiLine']){
			print dbTextAreaSetup(array('title'=>'Title','DBcol'=>'title','rows'=>3,'width'=>270,'validate'=>0));
		}else{
			print dbFieldSetup(array('title'=>'Title','DBcol'=>'title','width'=>270,'validate'=>0));
		}
		#print dbFieldSetup(array('title'=>'Subtitle','DBcol'=>'subtitle','size'=>70,'validate'=>0));
		if($showDescription){
			if($showDescHTML){
				print dbHTMLeditorSetup(array('title'=>'Description','DBcol'=>'actionContent','showLinkRef'=>1,'defText'=>'<p></p>'));
			}else{
				print dbTextAreaSetup(array('title'=>$subTextTitle,'DBcol'=>'subtext','rows'=>4,'width'=>270,'validate'=>0));
			}
		}
		if(!$hideImage){
			print dbFileSetup(array('title'=>'Image','DBcol'=>$imgCol,'uploadFolder'=>$imgDir,'allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'Image','hideFiles'=>strpos($imgCol,'lib')!==false?0:1,'cropSelect'=>$showImgCrop));
		}
		if($showLinkTitle){print dbFieldSetup(array('title'=>'Link Title','DBcol'=>'linkTitle','size'=>20));}
		if(!$hideAction){print dbActionSelectSetup(array('title'=>($showLinkTitle?'Link ':'').'Action','DBcol'=>'action','noHTML'=>$showHTML?0:1,'defAction'=>'','noAlias'=>1,'noTemplate'=>1,'hideTemplates'=>0,'TRcolor'=>'#e5ebee'));}
		print dbSelectSetup(array('title'=>'Target','DBcol'=>'target','selectList'=>array("_self"=>"Same Window","_blank"=>"New Window")));
		if($showDateRange){
			print dbDateSelectSetup(array('title'=>'Start Date','DBcol'=>'startDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1));
			print dbDateSelectSetup(array('title'=>'End Date','DBcol'=>'stopDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1));
		}
		
		if($showClickTrack){print dbClickTrackSetup();}
		
		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
		
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		//print $GLOBALS['db__topic'];exit;
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}
		
		//process HTML editors
	 	if($showDescHTML){dbHTMLprocess(array('actionContent'));}
		
		//process action select
		if(!$hideAction){dbActionSelectProcess(array('DBcol'=>'action'));}
		
		//process select setups that have an alternate field entry
		//dbSelectProcess(array('DBcol'=>'specialty'));
		
		//process the date variables
		if($showDateRange){ 
			dbDateProcess(array('DBcol'=>'startDate','isInt'=>1));
			dbDateProcess(array('DBcol'=>'stopDate','isInt'=>1));		
		}
		
		//now do image uploads
		if(!$hideImage){
			$uploadList=array();
			$uploadList[]=array('DBcol'=>$imgCol,'uploadFolder'=>$imgDir,'createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
			//if zero is returned, there was some error and we quit the sequence here, showMsg will have been updated by the dbImageProcess function
			foreach($uploadList as $curUpload){if(!dbFileProcess($curUpload)){$processOK=0; break;}}
		}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		
		//print $GLOBALS['db__'.$inputName];exit;
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		//include the imgLibSubmit function
		#$returnData.="\nreturn opener.assocProdUpdate('popWin');\n";
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		//include the associations capture function
		if($multiCats){$returnData.=assocProcess(array('category'));}
	break;
	
	
	//HTML editor options
	case 'HTMLeditorW': return $editorWidth; break;
	#case 'HTMLeditorH': return 350; break;
	//case 'HTMLeditorCSS': return "/_css/input.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,forecolor,link,unlink,undo'; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $noEditCats, $customProcess; //standard globals
	global $showHTML, $showDateRange, $showLink, $showLinkTitle, $showDescription, $hideImage, $imgInputType, $shareImages, $showClickTrack, $imgCol, $imgDir, $showDescHTML, $subTextTitle, $hideAction; //panel globals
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
		//code here to run when records are being deleted - if the image column is a lib type and we are not using shared images, add that image column to the delete list
		$delCols=strpos($imgCol,'lib')!==false&&!$shareImages?array($imgCol=>$curPanel):array();
		removeReorderProcess($delCols,1,array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		if(@$categorized){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title');}
		if($showDateRange){
			$returnData[]=array('title'=>'Start Date','type'=>'dbDateSpan','column'=>'startDate','isInt'=>1);
			$returnData[]=array('title'=>'End Date','type'=>'dbDateSpan','column'=>'stopDate','isInt'=>1);
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'myimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData=$showDispOrder?"dispOrder":(!empty($_SESSION['sitePanels'][$curPanel]['orderByTitle'])?"title":"id");
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		//headerList=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		$headerList['Title']='title';
      if($showDescription && !$showDescHTML){$headerList[$subTextTitle]=0;}
		if(!$hideImage){$headerList['Image']=0;}
		if($showDescription && $showDescHTML){$headerList['Description']=0;}
		if(!$hideAction){$headerList['Action']=0;}
		if($showDateRange){$headerList=array_merge($headerList,array('Start Date'=>'startDate','End Date'=>'stopDate'));}
		if($showClickTrack){$headerList['Click Count']='_clicktrack2';}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		$returnData.=cellDisplay(array('data'=>$row["title"],'class'=>$showDescription && !$showDescHTML?'bodySmallBlue':'','showNone'=>1,'useGray'=>1));
		if($showDescription && !$showDescHTML){$returnData.=cellDisplay(array('data'=>$row["subtext"],'class'=>'','showNone'=>1,'useGray'=>1,'style'=>'max-width:250px;','align'=>'left'));}
      if(!$hideImage){$returnData.=filePreviewDisplay($row[$imgCol],0);}
		if($showDescription && $showDescHTML){$returnData.=hasContentDisplay($row["actionContent"]);}
		if(!$hideAction){$returnData.=actionDisplay(array('data'=>$row["action"],'showNone'=>1,'useGray'=>1));}
		if($showDateRange){
			$returnData.=cellDisplay(array('data'=>$row["startDate"]?date("n/j/y",$row["startDate"]):'','showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["stopDate"]?date("n/j/y",$row["stopDate"]):'','showNone'=>1,'useGray'=>1));
		}
		if($showClickTrack){$returnData.=clickTrackDisplay();}
		
		
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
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