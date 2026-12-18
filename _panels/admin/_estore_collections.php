<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$showInStoreOpt=!$_SESSION['masterPrefs']['storeShowIgnore'] && ($_SESSION['masterPrefs']['shopCollections']||$_SESSION['masterPrefs']['storeShowCheckbox'])?1:0;
$showIcon=$_SESSION['sitePanels'][$curPanel]['icon']?1:0;

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row;
	global $showInStoreOpt, $showImage, $showDispOrder, $showIcon; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); ?>
        
		<input type="hidden" name="db__action" id="db__action" value="html|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
		
		<?php
		print dbOrderAndCatsSetup();
		#collection names must be unique among themselves AND product categories AND preset categories
		$uniqueCk=array_keys(accessData('estoreSetup','presetCats'));
		if(accessData('estoreSetup','shopCategorized')){
			$ckRes=processDB('query',"SELECT `title` FROM `_categories` WHERE `title`!='' AND `group`='_estore_items'");
			while($ckRow=processDB('assoc',$ckRes)){$uniqueCk[]=$ckRow['title'];}
		}
		print dbFieldSetup(array('title'=>'Title','DBcol'=>'title','width'=>accessData('HTMLeditorW')+18,'uniqueCheck'=>$uniqueCk,'validate'=>1));
		print dbHTMLeditorSetup(array('title'=>'Description','DBcol'=>'description','showLinkRef'=>1,'defText'=>'<p></p>'));
		
		if($showInStoreOpt){print dbCheckBoxSetup(array('title'=>'Show In Store','DBcol'=>'storeShow','checked'=>1,'redTitle'=>1,'noBold'=>1));}
		
		#print dbTextAreaSetup(array('title'=>'Description','DBcol'=>'description','width'=>340,'rows'=>7));
		if($showImage){
			print dbFileSetup(array('title'=>'Banner Image','DBcol'=>'libimg_banner','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'uploadFolder'=>'_estore_collections_banners','allowRename'=>0,'hideFiles'=>0,'fileType'=>'Image'));
		}
		if($showIcon){
			print dbFileSetup(array('title'=>'Collection Icon','DBcol'=>'myimg_icon','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'uploadFolder'=>'_estore_collections_icons','allowRename'=>0,'hideFiles'=>0,'fileType'=>'Image'));
		}
		
		/*
		//include category select tool
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized'] && !$_SESSION['masterPrefs']['shopMultiCats']){
			#print dbAssocIframeSetup(array('title'=>"Available Only For&nbsp;<br />Selected Categories",'DBcol'=>'assocCats','height'=>138,'width'=>257,
			#'src'=>'/_libs/group_list.php?myTable=_estore_items&myCol=assocCats&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&selectAll=0&condCol=group&condVal=_estore_items&orderBy=title&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
			$catAssocCol='assocCats'; $catAssocGroup='_estore_items'; $catAssocTitle="Available Only For&nbsp;<br />Selected Categories"; $catAssocNote="empty = all categories";
			require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_associate_categories.php"); 
		}
		
		//include sub category select tool
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized'] && $_SESSION['masterPrefs']['shopSubCatGroups']){
			$subcatAssocCol='assocSubCatGroups'; $subcatAssocGroup='_estore_items'; $subcatAssocTitle="Available Only For&nbsp;<br />Selected Subcategories"; $subcatAssocNote="empty = all subcategories";
			require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_associate_subcatgroups.php"); 
		}
		
		//include product select tool
		if($_SESSION['masterPrefs']['promosProdSpecific']){
       		$estoreAssocTitle="Available Only For&nbsp;<br />Selected Products"; $estoreAssocNote="empty = all products"; $estoreAssocNoAction=1; 
			require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_associate_items.php"); 
		}
		*/
		
		//setup gallery image inputs
		$route='setup'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_collections_input.php");
		
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1,'tdStyle'=>'padding-top:15px;'));
		
		#setup store item selection - allow item ordering, use gallery type system
		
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
		$ckBoxes=array('approved');
	 	if($showInStoreOpt){$ckBoxes[]='storeShow';}
		dbCheckboxProcess($ckBoxes);
		
		//process HTML editors
	 	dbHTMLprocess(array('description'));
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		#dbSelectProcess(array('DBcol'=>'category'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));;	
		
		//save direct lookup URL
		generateLookupURL(0,0,'/estore/');
		
		//process gallery data
		$GLOBALS['db__galleryData']=array();
		$GLOBALS['type__galleryData']="TEXT";
		//cycle through all variables looking for form input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,'gal_rID_')===0){
				//get the ID value for this group
				$rID=strip_tags($curContent);
				$oID=strip_tags($GLOBALS['gal_order_'.$rID]);
				//now capture all inputs related to this ID: rID_, order_, recID_
				$GLOBALS['db__galleryData'][$oID.'_']=array(
					'rID'=>$rID,
					'order'=>checkSlashes($GLOBALS['gal_order_'.$rID],0,0,0,0,1,1),
					'recID'=>checkSlashes($GLOBALS['gal_recID_'.$rID],0,0,0,0,1,1)
				);
			}
		}
		//finally, sort and serialize the galleryData for database insertion
		ksort($GLOBALS['db__galleryData'],SORT_NUMERIC);
		$GLOBALS['db__galleryData']=serialize($GLOBALS['db__galleryData']);
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		if($showImage){$uploadList[]=array('DBcol'=>'libimg_banner','allowedExt'=>array('JPG','JPEG','PNG'),'uploadFolder'=>'_estore_collections_banners','overwriteOK'=>1);}
		if($showIcon){$uploadList[]=array('DBcol'=>'myimg_icon','allowedExt'=>array('JPG','JPEG','PNG'),'uploadFolder'=>'_estore_collections_icons','overwriteOK'=>1);}
		#$uploadList[]=array('DBcol'=>'libimg_thumb','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>1,'uploadFolder'=>'file_thumbs');
		#$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>array('PDF','DOC','RTF','TXT','PUB'),'overwriteOK'=>1);
		#$uploadList[]=array('DBcol'=>'myimg_1','allowedExt'=>array('JPG','JPEG','PNG'),'overwriteOK'=>0);
		#$uploadList[]=array('DBcol'=>'myimg_thumb','allowedExt'=>array('JPG','JPEG','PNG'),'overwriteOK'=>0);
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		dispOrderProcess();
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; 
		if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return 260; break;
	//case 'HTMLeditorW': return 590; break;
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
	global $row, $curPanel, $filterString;
	global $showInStoreOpt, $showImage, $showDispOrder, $showIcon; //panel globals
	switch($getData){
	
	case 'title':
		/*$ftpPath=$_SERVER['HTTP_HOST'].'/_uploads/'.$curPanel.'/_source/';
		$returnData='<!--&nbsp;<span style="color:rgb(120,120,120);font-size:90%;">&#x203a; '.$GLOBALS['rType'].' Uploads</span>--><br />
		<span class="bodyPlain" style="color:rgb(120,120,120);"><em>FTP Path</em> &#x203a; <a target="_blank" href="ftp://'.$ftpPath.'">'.$ftpPath.'</a></span>';
		if(@$_SESSION['sitePanels'][$curPanel]['customProcess']){$returnData.=customFolderDisplay($getData);}*/
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		$delCols=array();
		if($showImage){$delCols=array('libimg_banner'=>$curPanel);}
		removeReorderProcess($delCols,1);
		#removeReorderProcess($delCols,1,array('multiLevel'=>@$categorized?1:0));
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		#$returnData[]=array('title'=>'Website','type'=>'dbField','column'=>'weblink');
		#$returnData[]=array('title'=>'Subtitle','type'=>'dbField','column'=>'subtitle');
		#$returnData[]=array('title'=>'Page','type'=>'dbSelect','column'=>'page');
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Show in Library','type'=>'dbSelect','column'=>'libShow','boolean'=>1);
		#$returnData[]=array('title'=>'State','type'=>'dbSelect','column'=>'state');
		if($showInStoreOpt){$returnData[]=array('title'=>'Show in Store','type'=>'dbSelect','column'=>'storeShow','boolean'=>1);}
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
		$returnData=$showDispOrder?"dispOrder":"id";
	break;
	
	
	case 'defSortDir':
		$returnData=$showDispOrder?"ASC":"DESC";
	break;


	case 'header':
		//headerList=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList=array('Display<br />Order'=>'dispOrder');}
		$headerList=array_merge($headerList,array('Title'=>0,"Description<br />Available"=>0));
		if($showImage){$headerList["Banner<br />Image"]=0;}
		if($showIcon){$headerList["Icon<br />Image"]=0;}
		$headerList=array_merge($headerList,array('Total<br />Items'=>0,'Direct<br />URL'=>0));
		if($showInStoreOpt){$headerList['Store<br />Show']='storeShow';}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		$returnData.=cellDisplay(array('data'=>$row["title"],'showNone'=>1,'useGray'=>1));
		$returnData.=hasContentDisplay($row["description"]);
		if($showImage){$returnData.=filePreviewDisplay($row["libimg_banner"],1);}
		if($showIcon){$returnData.=filePreviewDisplay($row["myimg_icon"],1,array('maxW'=>'20','maxH'=>20,'format'=>'png'));}
		$gallery=unserialize($row['galleryData'],['allowed_classes'=>false]);
		$returnData.=cellDisplay(array('data'=>count($gallery),'showNone'=>1,/*'class'=>'bodySmallBold',*/'useGray'=>1));
		$returnData.=recordLinkDisplay(1,0); //direct access URL
		if($showInStoreOpt){$returnData.=booleanToggleDisplay(array('DBcol'=>'storeShow','bkgd'=>1,'reverse'=>0));}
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