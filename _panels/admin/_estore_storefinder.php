<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

#6-11-26 Cavcom New Balance - store location search, based on nopainmn map-data.php search methods
if(strpos($_SERVER['PHP_SELF'],'_estore_storefinder.php')!==false && !empty($_GET['ajx'])){
   require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
   switch($_GET['rt']){
      case 'search':
         if(empty($_GET['zp'])){die('Error: No zip or postal code provided.');}
         if(empty($_GET['rd'])){die('Error: No search radius provided.');}
         $geo=getGeoLocation(1,array('search'=>alphaNumOnly($_GET['zp'])));
         if(!$geo['latitude'] || !$geo['longitude']){die('Error: The zip or postal code appears to be invalid. Please try again.');}
         $ret=array();
         $q="SELECT `id`, ( 3959 * acos( cos( radians('".$geo['latitude']."') ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians('".$geo['longitude']."') ) + sin( radians('".$geo['latitude']."') ) * sin( radians( latitude ) ) ) ) AS `distance` 
         FROM `_estore_storefinder` WHERE `approved`=1 HAVING `distance` <= ".intval($_GET['rd'])." ORDER BY `name` ASC"; #error_log($q);
         $sRes=processDB('query',$q);
         while($sRow=processDB('assoc',$sRes)){$ret[]='_'.$sRow['id'];}
         if(empty($ret)){die("Sorry, no locations found for the selected search radius and zip code.");}
         print json_encode($ret);
      break;
   }
   exit;
}


$showCountry=$_SESSION['sitePanels'][$curPanel]['country']; //added for RaceGas 5-10-22
$singleAddress=$_SESSION['sitePanels'][$curPanel]['singleAddress']; //added for RaceGas 5-10-22
$noWebsite=!empty($_SESSION['sitePanels'][$curPanel]['noWebsite'])?1:0; //added for Cavcom 6-8-26
$storeNum=!empty($_SESSION['sitePanels'][$curPanel]['storeNumber'])?1:0; //added for Cavcom 6-15-26

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $customProcess;
	global $showCountry, $singleAddress, $noWebsite, $storeNum;
	switch($getData){
	
	case 'input':
		ob_start();
		
		#print dbOrderAndCatsSetup();
		
		if($storeNum){print dbFieldSetup(array('title'=>'Number','DBcol'=>'number','width'=>250));}
		print dbFieldSetup(array('title'=>'Name','DBcol'=>'name','width'=>250,'validate'=>1));
		if($singleAddress){
			print dbTextAreaSetup(array('title'=>'Address','DBcol'=>'address','width'=>250,'rows'=>3));
		}else{
			#print dbFieldSetup(array('title'=>'Address','DBcol'=>'address','width'=>250));
			print dbTextAreaSetup(array('title'=>'Address','DBcol'=>'address','width'=>250,'rows'=>2));
			print dbFieldSetup(array('title'=>'City','DBcol'=>'city','width'=>250));
			#print dbFieldSetup(array('title'=>'State/Province','DBcol'=>'state','width'=>20));
			#print dbSelectSetup(array('title'=>'State','DBcol'=>'state','selectList'=>'states','sort'=>1,'allowNew'=>0));
			print dbSelectSetup(array('title'=>'State/Province','DBcol'=>'state','defSelect'=>"MN",'selectList'=>selectLists('','statesprovincesInt','','retarray',0),'sort'=>0,'allowNew'=>0));
			print dbFieldSetup(array('title'=>'Zip/Postal','DBcol'=>'zip','width'=>125));
		}
		if($showCountry){print dbFieldSetup(array('title'=>'Country','DBcol'=>'country','width'=>250));}
		print dbFieldSetup(array('title'=>'Phone','DBcol'=>'phone','width'=>125));
		if(!$noWebsite){print dbFieldSetup(array('title'=>'Website','DBcol'=>'website','width'=>250));}
		print dbFieldSetup(array('title'=>'Latitude','DBcol'=>'latitude','width'=>125,'validate'=>0,'isFloat'=>1));
		print dbFieldSetup(array('title'=>'Longitude','DBcol'=>'longitude','width'=>125,'validate'=>0,'isFloat'=>1));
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
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		#dbSelectProcess(array('DBcol'=>'category'));
		
		//getGeoLocation() function added to shared_lib.php on 2-5-21 for NO PAIN site
		//attempt to populate latitude and longitude if missing AND full address is available - this will only process if needed, otherwise existing lat and long values will be returned
		if(!empty($_SESSION['sitePanels']['_estore_storefinder']['autoGeocode'])){
			$latLongArgs=array('latitude'=>$GLOBALS['db__latitude'],'longitude'=>$GLOBALS['db__longitude']);
			if($singleAddress){$latLongArgs['search']=$GLOBALS['db__address'];}
			else{$latLongArgs=array_merge($latLongArgs,array('address'=>$GLOBALS['db__address'],'city'=>$GLOBALS['db__city'],'state'=>$GLOBALS['db__state'],'zip'=>$GLOBALS['db__zip']));}
			if($showCountry){$latLongArgs['country']=$GLOBALS['db__country'];}
			$latLongRet=getGeoLocation(1,$latLongArgs);
			$GLOBALS['db__latitude']=$latLongRet['latitude'];
			$GLOBALS['db__longitude']=$latLongRet['longitude'];
		}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));;			
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_thumb','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>1,'uploadFolder'=>'file_thumbs');
		#$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>array('PDF','DOC','RTF','TXT','PUB'),'overwriteOK'=>1);
		#$uploadList[]=array('DBcol'=>'myimg_1','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
		#if($showThumbnails){$uploadList[]=array('DBcol'=>'myimg_thumb','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);}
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
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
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
	global $row, $curPanel, $filterString, $customProcess;
	global $showCountry, $singleAddress, $noWebsite, $storeNum;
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
		#$delCols=array('myimg_1'=>$curPanel/*,'libimg_thumb'=>'file_thumbs'*/);
		#removeReorderProcess(array(),1);
		#removeReorderProcess($delCols,0);
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
      if($storeNum){
         $returnData[]=array('title'=>'Number','type'=>'dbField','column'=>'number');
      }
		$returnData[]=array('title'=>'Name','type'=>'dbField','column'=>'name');
		if($singleAddress){
			$returnData[]=array('title'=>'Address','type'=>'dbField','column'=>'address');
		}else{
			$returnData[]=array('title'=>'City','type'=>'dbSelect','column'=>'city');
			$returnData[]=array('title'=>'State/Province','type'=>'dbSelect','column'=>'state');
			$returnData[]=array('title'=>'Zip/Postal','type'=>'dbField','column'=>'zip');
		}
		if($showCountry){$returnData[]=array('title'=>'Country','type'=>'dbSelect','column'=>'country');}
		$returnData[]=array('title'=>'Phone','type'=>'dbField','column'=>'phone');

		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}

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
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>0,'emailOnlyOpt'=>0);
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
      $headerList=array();
      if($storeNum){$headerList['Number']='number';}
		$headerList=array_merge($headerList,array('Name'=>'name','Address'=>0));
		if(!$singleAddress){$headerList=array_merge($headerList,array('City'=>'city','State'=>'state','Zip'=>'zip'));}
		if($showCountry){$headerList['Country']='country';}
		$headerList['Phone']='phone';
      if(!$noWebsite){$headerList['Website']='website';}
      $headerList['Latitude']=0;
      $headerList['Longitude']=0;
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		#$returnData.=cellDisplay(array('data'=>$row["name"],'class'=>'bodySmallHot','isLink'=>1,'showNone'=>1,'useGray'=>1));
      if($storeNum){$returnData.=cellDisplay(array('data'=>$row["number"],'class'=>'bodySmallBlue','showNone'=>1,'useGray'=>1));}
		$returnData.=cellDisplay(array('data'=>$row["name"],'class'=>'bodySmallBold','showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>$row["address"],'showNone'=>1,'useGray'=>1,'style'=>'max-width:'.($singleAddress?300:200).'px;'));
		if(!$singleAddress){
			$returnData.=cellDisplay(array('data'=>$row["city"],'showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["state"],'showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["zip"],'showNone'=>1,'useGray'=>1));
		}
		if($showCountry){$returnData.=cellDisplay(array('data'=>$row["country"],'showNone'=>1,'useGray'=>1));}
		$returnData.=cellDisplay(array('data'=>$row["phone"],'showNone'=>1,'useGray'=>1));
		if(!$noWebsite){$returnData.=cellDisplay(array('data'=>$row["website"],'isLink'=>1,'class'=>'bodySmallHot','showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
		$returnData.=cellDisplay(array('data'=>$row["latitude"],'showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>$row["longitude"],'showNone'=>1,'useGray'=>1));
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