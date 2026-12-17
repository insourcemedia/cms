<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row;
	switch($getData){
	
	case 'input':
		ob_start();
		
		#print dbSelectSetup(array('title'=>'Display Order','DBcol'=>'dispOrder','selectList'=>'dispOrder'));
		print dbFieldSetup(array('title'=>'Package Width','note'=>'(inches)','DBcol'=>'width','size'=>10,'isInt'=>1,'validate'=>1));
		print dbFieldSetup(array('title'=>'Package Height','note'=>'(inches)','DBcol'=>'height','size'=>10,'isInt'=>1,'validate'=>1));
		print dbFieldSetup(array('title'=>'Package Depth','note'=>'(inches)','DBcol'=>'depth','size'=>10,'isInt'=>1,'validate'=>1));
		print dbFieldSetup(array('title'=>'Packaging Weight','note'=>'(pounds)','DBcol'=>'weight','size'=>10,'isFloat'=>1,'validate'=>0));
		print dbFieldSetup(array('title'=>'Packaging Cost','note'=>'(don\'t include $)','DBcol'=>'cost','size'=>10,'isFloat'=>1,'validate'=>0));
		print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;font-weight:bold;">Pkg Available</span>','DBcol'=>'approved','checked'=>1));
		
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
	 	#dbHTMLprocess(array('answer'));
		
		//process select setups that have an alternate field entry
		
		#dbSelectProcess(array('DBcol'=>'category','newTable'=>'faq_categories'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));			
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG','GIF'),'overwriteOK'=>0);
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
		//include the associations capture function
		#$returnData.=assocProcess(array('assocAreas'));
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return 260; break;
	case 'HTMLeditorW': return 470; break;
	//case 'HTMLeditorCSS': return "/_css/input_faqs.css"; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,bullist,numlist"; break;
	case 'HTMLeditorBtns2':return "link,unlink,|,image,media,|,undo,redo,|,removeformat,cleanup,code"; break;
	case 'HTMLeditorBtns3':return ""; break;
	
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
	switch($getData){
	
	case 'title':
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libimg_1'=>$curPanel),'approved'=>1));
		#@$ftpPath=$_SERVER['HTTP_HOST'].'/_uploads/'.$curPanel.'/_source/';
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libfile_1'=>$curPanel),'approved'=>1));
		#$returnData='<br /><span class="bodyPlain" style="color:rgb(120,120,120);"><em>Image FTP Path</em> &#x203a; <a target="_blank" href="ftp://'.$ftpPath.'">'.$ftpPath.'</a></span>';
	break;
	
	
	case 'subtitle':
		#$returnData='<iframe name="imgRetouchCost" id="imgRetouchCost" src="/_panels/admin/canvas_sizes_retouchcost.php" frameborder="0" width="620" height="55" scrolling="no"></iframe>';
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		//$delCols=array('myimg_1'=>$curPanel);
		//removeReorderProcess($delCols,1);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		#$returnData[]=array('title'=>'Display Area','type'=>'dbField','column'=>'assocAreas');
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Style Name','type'=>'dbField','column'=>'name');
		#$returnData[]=array('title'=>'Submitted By','type'=>'dbField','column'=>'submitNm');
		#$returnData[]=array('title'=>'Show Wrap Options','type'=>'dbSelect','column'=>'wrapOpts','boolean'=>1);
		#$returnData[]=array('title'=>'Show Framing Options','type'=>'dbSelect','column'=>'framingOpts','boolean'=>1);
		$returnData[]=array('title'=>'Width','type'=>'dbSelect','column'=>'width');
		$returnData[]=array('title'=>'Height ','type'=>'dbSelect','column'=>'height');
		$returnData[]=array('title'=>'Depth','type'=>'dbSelect','column'=>'depth');
		$returnData[]=array('title'=>'Available','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Event Date','type'=>'dbDateSpan','column'=>'eventDate');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Area','type'=>'dbBoolColSelect','columns'=>$faqAreas);
		#$returnData[]=array('title'=>'Display Area','type'=>'dbGroupSelect','groupCol'=>'','itemCol'=>'area','column'=>'assocAreas','checkTable'=>'faq_areas');
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		/*if($_SESSION['userProfile']['clinicID']!='MASTER'){
			if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
			$filterString.="`clinicID`='".$_SESSION['userProfile']['clinicID']."'";
		}*/
		#global $showRows; $showRows=30;
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData="width,height,depth";
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Size (WxHxD)'=>'width','Pkg Weight'=>'weight','Pkg Cost'=>'cost','Available'=>'approved');
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		$returnData.=cellDisplay(array('data'=>$row["width"]." x ".$row["height"]." x ".$row["depth"],'class'=>'bodySmallBold'));
		$returnData.=cellDisplay(array('data'=>$row["weight"]?$row["weight"].' lbs':''));
		$returnData.=cellDisplay(array('data'=>$row["cost"]?"$".number_format($row["cost"],2,'.',''):''));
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








