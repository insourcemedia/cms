<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$gShowDate=$_SESSION['sitePanels'][$curPanel]['showDate']; //showDate value set in variable prep script ASSUMES a date will be shown, so setup gallery specific date check here assuming a date will NOT be shown
$gTitleOpts=$_SESSION['sitePanels'][$curPanel]['titleOpts'];
$gTitleLabel=$_SESSION['sitePanels'][$curPanel]['titleLabel']; if(!$gTitleLabel){$gTitleLabel='Title';} //allow an alternative label for the title field - setup for TLC

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $showDescription, $shareImages, $gShowDate, $gTitleOpts, $gTitleLabel, $showInThread; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); ?>
        
		<input type="hidden" name="db__rmLocked" id="db__rmLocked" value="<?php print @$row['rmLocked']?1:0; ?>" />
		<input type="hidden" name="type__rmLocked" id="type__rmLocked" value="TINYINT(1)" />
		<input type="hidden" name="db__editLocked" id="db__editLocked" value="<?php print @$row['editLocked']?1:0; ?>" />
		<input type="hidden" name="type__editLocked" id="type__editLocked" value="TINYINT(1)" />
		<input type="hidden" name="db__userUploaded" id="db__userUploaded" value="<?php print @$_SESSION['userProfile']['ref_data']?1:0; ?>" />
		<input type="hidden" name="type__userUploaded" id="type__userUploaded" value="TINYINT(1)" />
        
		<input type="hidden" name="db__action" id="db__action" value="gallery|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(100)" />
		
		<?php
		print dbOrderAndCatsSetup();
		
		if($gShowDate){
			print dbDatePickerSetup(array('title'=>'Date','note'=>'','DBcol'=>'date','validate'=>1,'hideReset'=>0,'showDef'=>1));
		}
		
		//setup standard inputs - allow title to be a preset option list - setup for TLC website
		if($gTitleOpts && is_array($gTitleOpts)){
			print dbSelectSetup(array('title'=>$gTitleLabel, 'DBcol'=>'title', 'selectList'=>$gTitleOpts, 'sort'=>0, 'allowNew'=>0,"selectOneDef"=>1,"validate"=>1));
		}else{
			print dbFieldSetup(array('title'=>$gTitleLabel,'DBcol'=>'title','width'=>300,'validate'=>1));
		}
		if($showDescription){print dbTextAreaSetup(array('title'=>'Brief&nbsp;<br />Description:','DBcol'=>'description','width'=>400,'rows'=>6));}
		
		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
		
		if($showInThread){print dbCheckBoxSetup(array('title'=>'Show on <br />Gallery Page','DBcol'=>'threadShow','checked'=>1,'tdVert'=>'middle'));}
		//continue with standard inputs
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
		//setup gallery image inputs
		$route='setup'; $gAllowFiles=0; $gAllowMedia=0; $gInputsTitle=""; $gFileTitle=""; $gBtnTitle=""; $gUploadFolder=$shareImages?'_image_uploads':$curPanel; $gNoConfirm=1;
		include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_gallery_input.php");
		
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
		//REMEMBER to retrieve any needed variables out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
		$bools=array('approved');
		if($showInThread){$bools[]='threadShow';}
		dbCheckboxProcess($bools);
		
		if($gShowDate){dbDatePickerProcess(array('DBcol'=>'date','isInt'=>1,'endOfDay'=>1));}
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}	
		
		//process gallery data
		$processRes=galleryProcess(); if($processRes!=1){$processOK=0; $showMsg=$processRes[1];}
		
		//setup db type template for asset image column - if an image is available, create the asset image if needed
		$GLOBALS['type__myimg_play']='VARCHAR(255)';
		$GLOBALS['db__myimg_play']="";
		if($GLOBALS['db__galleryData']){
			$gallery=unserialize($GLOBALS['db__galleryData'],['allowed_classes'=>false]);
			foreach($gallery as $item){if(@$item['image']){$GLOBALS['db__myimg_play']=generateAssetImg($item['image']);break;}}
		}
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>array('JPG','PNG'),'overwriteOK'=>0);
		//if zero is returned, there was some error and we quit the sequence here, showMsg will have been updated by the dbImageProcess function
		#foreach($uploadList as $curUpload){if(!dbFileProcess($curUpload)){$processOK=0; break;}}
		
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}	
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		if($multiCats){$returnData.=assocProcess(array('category'));} //process multiple category relationships if needed
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	#case 'HTMLeditorH': return 260; break;
	#case 'HTMLeditorW': return 715; break;
	//case 'HTMLeditorCSS': return "/_css/input_faqs.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,formatselect"; break;
	#case 'HTMLeditorBtns2':return "bullist,numlist,link,unlink,|,media,|,undo,redo,|,removeformat,cleanup,code"; break;
	#case 'HTMLeditorBtns3':return ""; break;
	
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
	global $showDescription, $shareImages, $gShowDate, $gTitleOpts, $gTitleLabel, $showInThread; //panel globals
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
		//code here to run when records are being deleted - remove any stored images in this gallery record
		global $result;
		@processDB('seek',$result,0);
		while(@$row=processDB('assoc',$result)){galleryRemove($row["galleryData"]);}
		#$delCols=array('myimg_1'=>$curPanel);
		removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		if($gTitleOpts){$returnData[]=array('title'=>$gTitleLabel,'type'=>'dbSelect','column'=>'title');}
      else{$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');}
      
		if($gShowDate){$returnData[]=array('title'=>'Date','type'=>'dbDateSpan','column'=>'date','isInt'=>1);}
		
		if(@$categorized||$multiCats){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>$multiCats?1:0);}
		if($showInThread){$returnData[]=array('title'=>'Show on <br>Gallery Page','type'=>'dbSelect','column'=>'threadShow','boolean'=>1);}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		/*if($_SESSION['userProfile']['clinicID']!='MASTER'){
			if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
			$filterString.="`clinicID`='".$_SESSION['userProfile']['clinicID']."'";
		}*/
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		#$returnData="clinicID,approved,dispOrder";
		$returnData=$showDispOrder?"dispOrder":($gShowDate?'date':'id');
	break;
	
	
	case 'defSortDir':
		$returnData=$showDispOrder?"ASC":"DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		if($gShowDate){$headerList['Date']='date';}
		if(@$categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
		$headerList[$gTitleLabel]='title';
		if(@$showDescription){$headerList['Description<br />Available']=0;}

		//include any custom processing if requested
		if(@$customProcess){if($addList=customRecordsDisplay('header_pre_images')){$headerList=array_merge($headerList,$addList);}}

		#$headerList[$_SESSION['sitePanels'][$curPanel]['lastImgThumb']?'Last<br />Image':'First<br />Image']=0;
		$headerList['Images<span class="bodySmallLiteGray" style="display:block;margin-top:3px;padding-top:1px;border-top:1px solid rgb(210,210,210);color:#6b6b6b;">img count</span>']=0;
		
		#$headerList['Total<br />Images']=0;
		
		if(!$_SESSION['sitePanels'][$curPanel]['noDirectLinks']){
			#$headerList=array_merge($headerList,array('Direct URL<br /><span class="bodySmallBlue">(Overlay)</span>'=>0,'Gallery URL<br /><span class="bodySmallBlue">(Gallery Page)</span>'=>0));
			$headerList['Direct URL<br /><span class="bodySmallBlue">(Overlay)</span>']=0;
			if(!$_SESSION['sitePanels'][$curPanel]['noGalleryPgLinks']){$headerList['Gallery URL<br /><span class="bodySmallBlue">(Gallery Page)</span>']=0;}
		}
		
		if($showInThread){$headerList['Show on<br />Gallery Page']='threadShow';}
		
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
		#$headerList=array_merge($headerList,array('<nobr>Direct Access URL<br /><span style="font-size:10px;color:#ff0000;">(copy into browser)</span></nobr>'=>0,'Published'=>'approved'));
		$headerList=array_merge($headerList,array('Published'=>'approved'));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if(@$showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if($gShowDate){$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'','nobr'=>1,'showNone'=>1,'useGray'=>1));}
		if(@$categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		$returnData.=cellDisplay(array('data'=>$row["title"],'class'=>'bodySmallBold'));
		if(@$showDescription){$returnData.=hasContentDisplay($row["description"]);}

		if(@$customProcess){$returnData.=customRecordsDisplay('content_pre_images');}

		$gallery=unserialize($row['galleryData'],['allowed_classes'=>false]);
		foreach($gallery as $item){if(@$item['image']){$dispImg=$item['image'];if(!$_SESSION['sitePanels'][$curPanel]['lastImgThumb']){break;}}}
		$returnData.=filePreviewDisplay($dispImg,1,array('caption'=>'1 of '.count($gallery)));
		#$returnData.=cellDisplay(array('data'=>count($gallery),'showNone'=>1,'class'=>'bodySmallBold','useGray'=>1));
		//galery preview
		#$dispData=prepActionLink($row['id'],($row['isMedia']?'media':'file').'|'.$row['id'].'|'.$curPanel,"hrefAbs");
		#$returnData.=cellDisplay(array('data'=>$dispData,'isLink'=>1,'openSelf'=>($row['isMedia']?0:1),'collapsableMenu'=>1));
		
		//direct access URL
		if(!$_SESSION['sitePanels'][$curPanel]['noDirectLinks']){
			$returnData.=recordLinkDisplay(1,0);
			if(!$_SESSION['sitePanels'][$curPanel]['noGalleryPgLinks']){
				$returnData.=cellDisplay(array('data'=>siteHostURL()."/gallery#gl.".$row['id'],'class'=>'bodySmallHot','isLink'=>1,'collapsableMenu'=>1));
			}
		}
		#$urlLink=prepActionLink($row['id'],'gallery|'.$row['id'].'|'.$curPanel,"hrefAbs");
		#$returnData.=cellDisplay(array('data'=>$urlLink,'isLink'=>1,'collapsableMenu'=>1));
		#$returnData.=booleanDisplay($row["approved"]);
		if($showInThread){
			$returnData.=booleanToggleDisplay(array('DBcol'=>'threadShow','bkgd'=>1,'reverse'=>0));
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
	break;
	
	case 'noDelete':
		return !@$row['userUploaded']&&(@$row['rmLocked']||@$_SESSION['userProfile']['noRemove']==1)?1:0;
	break;
	
	case 'noEdit':
		return !@$row['userUploaded']&&(@$row['editLocked']||@$_SESSION['userProfile']['noEdit']==1)?1:0;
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








