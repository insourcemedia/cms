<?php

#### setup convenience variables for use in the panel setup and display functions ####

$showDispOrder=!empty($_SESSION['sitePanels'][$curPanel]['noDispOrder'])?0:1;
$categorized=!empty($_SESSION['sitePanels'][$curPanel]['categorized'])?($_SESSION['sitePanels'][$curPanel]['categorized']!=1?$_SESSION['sitePanels'][$curPanel]['categorized']:$curPanel):0;
$showSubcat=!empty($_SESSION['sitePanels'][$curPanel]['showSubcat'])?1:0; //showSubcat is an indicator that categories may be marked as sub categories.  This is for a different purpose than the subCats value below
$multiCats=!empty($_SESSION['sitePanels'][$curPanel]['multiCats'])?1:0;
$subCats=!empty($_SESSION['sitePanels'][$curPanel]['subCats'])?1:0;
$multiSubCats=!empty($_SESSION['sitePanels'][$curPanel]['multiSubCats'])?1:0;
$subCatGroups=!empty($_SESSION['sitePanels'][$curPanel]['subCatGroups'])?1:0;
$noEditCats=!empty($_SESSION['sitePanels'][$curPanel]['noEditCats'])?1:0;
$nonCatDispOrder=!empty($_SESSION['sitePanels'][$curPanel]['nonCatDispOrder'])?1:0;
$orderByDate=!empty($_SESSION['sitePanels'][$curPanel]['orderByDate'])?1:0;

$showTitle=!empty($_SESSION['sitePanels'][$curPanel]['showTitle'])?1:0;
$showSubTitle=!empty($_SESSION['sitePanels'][$curPanel]['showSubTitle'])||!empty($_SESSION['sitePanels'][$curPanel]['showSubtitle'])?1:0;
$showDescription=!empty($_SESSION['sitePanels'][$curPanel]['description'])||!empty($_SESSION['sitePanels'][$curPanel]['descriptionHTML'])?1:0;
$showDescHTML=!empty($_SESSION['sitePanels'][$curPanel]['descriptionHTML'])?1:0;
$showAuthor=!empty($_SESSION['sitePanels'][$curPanel]['author'])?1:0;
$showAuthorEmail=!empty($_SESSION['sitePanels'][$curPanel]['authorEmail'])?1:0;
$showAuthorTitle=!empty($_SESSION['sitePanels'][$curPanel]['authorTitle'])?1:0;
$showPosition=!empty($_SESSION['sitePanels'][$curPanel]['showPosOpts'])?1:0;
$showLinkTitle=!empty($_SESSION['sitePanels'][$curPanel]['showLinkTitle'])?1:0;
$showThumbnails=!empty($_SESSION['sitePanels'][$curPanel]['thumbnails'])?1:0;
$showLocation=!empty($_SESSION['sitePanels'][$curPanel]['location'])?1:0;
$htmlOnly=!empty($_SESSION['sitePanels'][$curPanel]['htmlOnly'])?1:0;
$showHTML=!empty($_SESSION['sitePanels'][$curPanel]['htmlInput'])?1:0;
$showSticky=!empty($_SESSION['sitePanels'][$curPanel]['sticky'])?1:0;
$editorWidth=!empty($_SESSION['sitePanels'][$curPanel]['editorWidth'])?$_SESSION['sitePanels'][$curPanel]['editorWidth']:accessData('HTMLeditorW');
$editorHeight=!empty($_SESSION['sitePanels'][$curPanel]['editorHeight'])?$_SESSION['sitePanels'][$curPanel]['editorHeight']:accessData('HTMLeditorH');
$editorAltCSS=!empty($_SESSION['sitePanels'][$curPanel]['editorAltCSS'])?$_SESSION['sitePanels'][$curPanel]['editorAltCSS']:"";
$showImage=!empty($_SESSION['sitePanels'][$curPanel]['image'])?1:0;
$hideImage=!empty($_SESSION['sitePanels'][$curPanel]['noImage'])?1:0;
$showMultiImage=!empty($_SESSION['sitePanels'][$curPanel]['multiImage'])?1:0;
$showTicker=!empty($_SESSION['sitePanels'][$curPanel]['ticker'])?1:0;
$showFeatured=!empty($_SESSION['sitePanels'][$curPanel]['featured'])?1:0;
$descOrder=!empty($_SESSION['sitePanels'][$curPanel]['descOrder'])?1:0;
$showDate=!empty($_SESSION['sitePanels'][$curPanel]['noDate'])?0:1;
$showDateRange=!empty($_SESSION['sitePanels'][$curPanel]['showDateRange'])?1:0;
$showPgLink=!empty($_SESSION['sitePanels'][$curPanel]['pgLink'])?1:0;
$showPgSelect=!empty($_SESSION['sitePanels'][$curPanel]['pgSelect'])?1:0;
$showSglPgSelect=!empty($_SESSION['sitePanels'][$curPanel]['sglPgSelect'])?1:0;
$showAction=!empty($_SESSION['sitePanels'][$curPanel]['showAction'])?1:0;
$showSummary=!empty($_SESSION['sitePanels'][$curPanel]['summary'])?1:0;
$shareImages=!empty($_SESSION['sitePanels'][$curPanel]['shareImages'])?1:0;
$showInThread=!empty($_SESSION['sitePanels'][$curPanel]['showInThread'])?1:0;
$threadTitle=!empty($_SESSION['sitePanels'][$curPanel]['threadTitle'])?$_SESSION['sitePanels'][$curPanel]['threadTitle']:'';
$imgInputType=!empty($_SESSION['sitePanels'][$curPanel]['imgInputType'])?$_SESSION['sitePanels'][$curPanel]['imgInputType']:'';
$showClickTrack=!empty($_SESSION['sitePanels'][$curPanel]['clickTrack'])?1:0;
$loginReqAuto=!empty($_SESSION['sitePanels'][$curPanel]['loginReqAuto'])?1:0;
$loginReq=!$loginReqAuto&&(!empty($_SESSION['sitePanels'][$curPanel]['searchOps'][1])||!empty($_SESSION['sitePanels'][$curPanel]['loginReq']))?1:0;
$loginReqTitle=!empty($_SESSION['sitePanels'][$curPanel]['loginReqTitle'])?$_SESSION['sitePanels'][$curPanel]['loginReqTitle']:'Account Required';
$showEncryption=!empty($_SESSION['sitePanels'][$curPanel]['showEncryption'])?1:0;
$showCustomLast=!empty($_SESSION['sitePanels'][$curPanel]['showCustomLast'])?1:0;
$accessTrack=!empty($_SESSION['sitePanels'][$curPanel]['accessTrack'])?1:0;
$showWeblink=!empty($_SESSION['sitePanels'][$curPanel]['showWeblink'])?1:0;
$showTarget=!empty($_SESSION['sitePanels'][$curPanel]['showTarget'])?1:0;
$useS3=!empty($_SESSION['sitePanels'][$curPanel]['useS3'])?1:0;

$GLOBALS['markDeleted']=!empty($_SESSION['sitePanels'][$curPanel]['markDeleted'])?1:0;
if(empty($GLOBALS['keepOpen'])){$GLOBALS['keepOpen']=!empty($_SESSION['sitePanels'][$curPanel]['keepOpen'])?1:0;} // MAY be set programmatically and already be available
if(empty($GLOBALS['showAddedRow'])){$GLOBALS['showAddedRow']=!empty($_SESSION['sitePanels'][$curPanel]['showAddedRow'])?1:0;} // MAY be set programmatically and already be available

//if showSubcat is set, setup catData array for use in table display of cat and subcat
if($showSubcat){#error_log('setup showSubcat');
	$catData=array(); $catParentID=0;
	$res=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$curPanel."' ORDER BY `dispOrder` ASC");
	while($row=processDB('assoc',$res)){
		$catData['_'.$row['id']]=$row;
		if(!$row['subcat']){
			$catParentID=$row['id'];
		}elseif($catParentID){
			$catData['_'.$row['id']]['catParentID']=$catParentID;
		}
	}
}

//include any custom processing if requested
$customProcess=0; #errorLogArray($tSetupData); 
#error_log($displayFile);
if(empty($_SESSION['sitePanels'][$curPanel]['noCustomProcess']) && $displayFile && strpos('_site_setup',basename($displayFile))===false){ //the _site_setup file brings in any custom scripting at the end if the script, so DONT get it here
	if(count($tSetupData)>1){ //this is set in the record_pop script, if it has more than one value, it is likely a folder reference and may have some custom processing
		$customFile=$_SERVER['DOCUMENT_ROOT']."/_panels/admin/_folder_".$tSetupData[1].".php"; #error_log($customFile);
		if(file_exists($customFile)){$customProcess=1; require_once($customFile);}
   }
   if(!$customProcess){ //otherwise just check for a custom processing script based on the current displayFile value
		$customFile=$_SERVER['DOCUMENT_ROOT'].$displayFile."_custom.php"; 
		if(file_exists($customFile)){$customProcess=1; require_once($customFile);}
	}
}
//variable controlling whether or not the standard setup content for the current control panel should be enclosed in a collapsable "Content Setup" div
$contentSetupContainer=function_exists('relRecProcess')?1:0;

?>