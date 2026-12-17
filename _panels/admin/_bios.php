<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$positionTitle="";
if(!empty($_SESSION['sitePanels'][$curPanel]['position'])){
   $positionTitle=!empty($_SESSION['sitePanels'][$curPanel]['positionTitle'])?$_SESSION['sitePanels'][$curPanel]['positionTitle']:(!intval($_SESSION['sitePanels'][$curPanel]['position'])?$_SESSION['sitePanels'][$curPanel]['position']:'Position');
}

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $showPgLink, $editorWidth, $editorHeight, $positionTitle; //standard globals
	switch($getData){
	
	case 'input':
		ob_start(); ?>
		<!--BEGIN CUSTOM CONTENT-->
		<input type="hidden" name="db__action" id="db__action" value="html|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
		<?php
		
		print dbOrderAndCatsSetup(array('width'=>326,'height'=>78));
		#print dbSelectSetup(array('title'=>'Display Order','DBcol'=>'dispOrder','selectList'=>'dispOrder'));
		print dbFieldSetup(array('title'=>'First Name','DBcol'=>'firstName','width'=>320,'validate'=>1));
		print dbFieldSetup(array('title'=>'Last Name','DBcol'=>'lastName','width'=>320,'validate'=>0));
      if($_SESSION['sitePanels'][$curPanel]['suffix']){
         print dbFieldSetup(array('title'=>'Suffix','DBcol'=>'suffix','width'=>320,'validate'=>0));
		}
		if($_SESSION['sitePanels'][$curPanel]['staffgroup']){
			print dbSelectSetup(array('title'=>'Group','DBcol'=>'group','selectList'=>'DBcol','sort'=>0,'allowNew'=>1,'validate'=>0,'selectOneDef'=>1));
		}
		if($positionTitle){
			if($_SESSION['sitePanels'][$curPanel]['position']=='select'){
				print dbSelectSetup(array('title'=>$positionTitle,'DBcol'=>'position','selectList'=>'DBcol','sort'=>0,'allowNew'=>1,'validate'=>0,'selectOneDef'=>1));
			}elseif($_SESSION['sitePanels'][$curPanel]['position']=='textarea'){
				print dbTextAreaSetup(array('title'=>$positionTitle,'DBcol'=>'position','width'=>320, 'rows'=>3));
			}else{
				print dbFieldSetup(array('title'=>$positionTitle,'DBcol'=>'position','width'=>320,'validate'=>0));
			}
		}
		if($_SESSION['sitePanels'][$curPanel]['email']){print dbFieldSetup(array('title'=>'Email','DBcol'=>'eAdd','width'=>320,'validate'=>0,'encryptKey'=>accessData('encstr')));}
		if($_SESSION['sitePanels'][$curPanel]['phone']){print dbFieldSetup(array('title'=>intval($_SESSION['sitePanels'][$curPanel]['phone'])==0?$_SESSION['sitePanels'][$curPanel]['phone']:'Phone','DBcol'=>'phone','width'=>320,'validate'=>0));}
		if($_SESSION['sitePanels'][$curPanel]['phone2']){print dbFieldSetup(array('title'=>intval($_SESSION['sitePanels'][$curPanel]['phone2'])==0?$_SESSION['sitePanels'][$curPanel]['phone2']:'Phone 2','DBcol'=>'phone2','width'=>320,'validate'=>0));}
		#print dbFieldSetup(array('title'=>'Start Date','DBcol'=>'startDate','width'=>320,'validate'=>1));
		#print dbTextAreaSetup(array('title'=>'Favorite<br />Camp Memory','DBcol'=>'memory','cols'=>40, 'rows'=>5));
		#print dbTextAreaSetup(array('title'=>'If You Could<br />Do Anything...','DBcol'=>'fantasy','cols'=>40, 'rows'=>5));
		#print dbSelectSetup(array('title'=>'Group','DBcol'=>'group','selectList'=>'DBcol','perpetualOpts'=>array("Missionaries &amp; US Staff","Childcare &amp; Operations Staff","School Faculty &amp; Staff"),'sort'=>0,'allowNew'=>0,'validate'=>1,'selectOneDef'=>1));
		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
		if(!$_SESSION['sitePanels'][$curPanel]['no-bio']){
			print dbHTMLeditorSetup(array('title'=>'Bio','DBcol'=>'actionContent','defText'=>'<p></p>','showLinkRef'=>1));
		}
		if(!$_SESSION['sitePanels'][$curPanel]['no-image']){
			print dbFileSetup(array('title'=>'Image','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'image','hideFiles'=>1,
			'cropSelect'=>$_SESSION['sitePanels'][$curPanel]['imgCropSelect'],'caption'=>$_SESSION['sitePanels'][$curPanel]['noAltTags']?'':'Img Alt Tag','size'=>35));
		}

		if(@$customProcess){print customRecordEdit('inputLast');}

		#print dbFieldSetup(array('title'=>'Blog URL','DBcol'=>'blogURL','width'=>320,'validate'=>0));
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		#print dbDateSelectSetup(array('title'=>'Publish Date','DBcol'=>'pubDate','useHour'=>0,'useMin'=>0));
		#print dbFieldSetup(array('title'=>'Start Date','DBcol'=>'startDate','width'=>320,'validate'=>1));
		#print dbTextAreaSetup(array('title'=>'Favorite<br />Camp Memory','DBcol'=>'memory','cols'=>40, 'rows'=>5));
		#print dbTextAreaSetup(array('title'=>'If You Could<br />Do Anything...','DBcol'=>'fantasy','cols'=>40, 'rows'=>5));
		#print dbTextAreaSetup(array('title'=>'If You Could<br />Do Anything...','DBcol'=>'fantasy','cols'=>40, 'rows'=>5));
		#print dbDateSelectSetup(array('title'=>'Event Date:<br /><span style="font-size:10px;color:#BA713B;">(if applicable)</span>','DBcol'=>'eventDate','useHour'=>0,'useMin'=>0,'hideDate'=>0));
		#print dbFieldSetup(array('title'=>'Link Title','DBcol'=>'linkTitle','size'=>20));
		#print dbSelectSetup(array('title'=>'Target','DBcol'=>'target','selectList'=>array("_self","_blank")));
		#print dbFieldSetup(array('title'=>'<strong>Weblink</strong>','DBcol'=>'weblink','size'=>70));
		#print dbFieldSetup(array('title'=>'Found','DBcol'=>'found','width'=>320,'validate'=>1));
		#print dbHTMLeditorSetup(array('title'=>'Description','DBcol'=>'description'));
		#print dbFieldSetup(array('title'=>'Author','DBcol'=>'author','validate'=>1));
		#print dbHTMLeditorSetup(array('title'=>'Content','DBcol'=>'content','defText'=>'<p></p>'));
		#print dbFieldSetup(array('title'=>'Specialty Area','DBcol'=>'specialty','validate'=>1));
		/*print dbTextAreaSetup(array('title'=>'Medical School','DBcol'=>'school','cols'=>'40'));
		print dbTextAreaSetup(array('title'=>'Residency/Internship','DBcol'=>'residency','cols'=>'40'));
		print dbTextAreaSetup(array('title'=>'Certification','DBcol'=>'certification','cols'=>'40'));
		print dbTextAreaSetup(array('title'=>'Professional Associations','DBcol'=>'associations','cols'=>'40'));
		print dbTextAreaSetup(array('title'=>'Personal Profile','DBcol'=>'profile','cols'=>'40'));
		print dbTextAreaSetup(array('title'=>'Special Interests','DBcol'=>'interests','cols'=>'40'));
		print dbTextAreaSetup(array('title'=>'Keywords','DBcol'=>'keywords','cols'=>'40'));*/
		#print dbFileSetup(array('title'=>'Image','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>1,'previewOpen'=>1,'fileType'=>'image','divideSelect'=>1,'allowRename'=>1));
		#print dbFieldSetup(array('title'=>'Weblink','DBcol'=>'weblink'));
		#print dbFileSetup(array('title'=>'Thumbnail','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'image','uploadFolder'=>'inspiration_thumb'));
		#print dbFieldSetup(array('title'=>'Image Caption','DBcol'=>'caption','width'=>320));
		#print dbDateSelectSetup(array('title'=>'Publish Date','DBcol'=>'pubDate','useHour'=>0,'useMin'=>0,'hideDate'=>0));
		#print dbDateSelectSetup(array('title'=>'Publish Date','DBcol'=>'pubDate','useHour'=>0,'useMin'=>0,'hideDate'=>0));
		#print dbDateSelectSetup(array('title'=>'Archive Date','DBcol'=>'archiveDate','useHour'=>0,'useMin'=>0,'hideDate'=>0));
		
		$returnData=ob_get_clean();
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

		if(!empty($showPgLink)){generateLookupURL();}
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));
		
		//process category if applicable
		if(!empty($categorized)){dbCategoryProcess($categorized);}
		
		//process HTML editors
		if(empty($_SESSION['sitePanels'][$curPanel]['no-bio'])){
	 		dbHTMLprocess(array('actionContent'));
		}
		
      if(!empty($_SESSION['sitePanels'][$curPanel]['email']) && !empty($GLOBALS['db__eAdd'])){
			//process email address - force to lowercase
		   $GLOBALS['db__eAdd']=encryptData(accessData('encstr'),strtolower(trim($GLOBALS['db__eAdd'])),1);
		}
		
		//process select setups that have an alternate field entry
		if($_SESSION['sitePanels'][$curPanel]['position']=='select'){
			dbSelectProcess(array('DBcol'=>'position'));
		}
		if($_SESSION['sitePanels'][$curPanel]['staffgroup']){
			dbSelectProcess(array('DBcol'=>'group'));
		}
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));			
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		if(!$_SESSION['sitePanels'][$curPanel]['no-image']){
			$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
		}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
			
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
	case 'HTMLeditorW': return @$customProcess&&customRecordEdit($getData)?customRecordEdit($getData):$editorWidth; break;
	case 'HTMLeditorH': return @$customProcess&&customRecordEdit($getData)?customRecordEdit($getData):$editorHeight; break;
	/*case 'HTMLeditorCSS': return "/_css/input.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns2':return "bullist,numlist,|,outdent,indent,blockquote,|,link,unlink,|,cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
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
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess, $showPgLink, $positionTitle; //standard globals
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
		$delCols=array();#'myimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
		removeReorderProcess($delCols,0);
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'firstName');
		$returnData[]=array('title'=>'Last Name','type'=>'dbField','column'=>'lastName');
		if($_SESSION['sitePanels'][$curPanel]['staffgroup']){$returnData[]=array('title'=>'Group','type'=>'dbSelect','column'=>'group');}
		if($_SESSION['sitePanels'][$curPanel]['position']){$returnData[]=array('title'=>$positionTitle,'type'=>'dbSelect','column'=>'position');}
		if($_SESSION['sitePanels'][$curPanel]['email']){$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));}
		#if($_SESSION['sitePanels'][$curPanel]['phone']){$returnData[]=array('title'=>'Phone','type'=>'dbSelect','column'=>'phone');}
		#if(@$categorized){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title');}
		if(@$categorized||$multiCats){
			$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title',
			'assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'');
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Event Date','type'=>'dbDateSpan','column'=>'eventDate');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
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
		$returnData=$showDispOrder?"dispOrder":($_SESSION['sitePanels'][$curPanel]['lastNameSort']?"lastName":"id");
	break;
	
	
	case 'defSortDir':
		$returnData=$showDispOrder||$_SESSION['sitePanels'][$curPanel]['lastNameSort']?"ASC":"DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		if(!$_SESSION['sitePanels'][$curPanel]['no-image']){$headerList=array_merge($headerList,array('Image'=>0,'Name'=>'lastName'));}
		if($_SESSION['sitePanels'][$curPanel]['staffgroup']){$headerList['Group']='group';}
		if($_SESSION['sitePanels'][$curPanel]['position']){$headerList[$positionTitle]='position';}
		if($_SESSION['sitePanels'][$curPanel]['email']){$headerList['Email']=0;}
		if($_SESSION['sitePanels'][$curPanel]['phone']){$headerList[intval($_SESSION['sitePanels'][$curPanel]['phone'])==0?$_SESSION['sitePanels'][$curPanel]['phone']:'Phone']=0;}
		if($_SESSION['sitePanels'][$curPanel]['phone2']){$headerList[intval($_SESSION['sitePanels'][$curPanel]['phone2'])==0?$_SESSION['sitePanels'][$curPanel]['phone2']:'Phone 2']=0;}
		if(@$categorized){$headerList['Category']=0;}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		if(!$_SESSION['sitePanels'][$curPanel]['no-bio']){$headerList['Bio<br />Available']=0;}
		if($showPgLink){$headerList['Direct<br />URL']=0;}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if(!$_SESSION['sitePanels'][$curPanel]['no-image']){$returnData.=filePreviewDisplay($row["myimg_1"],0);}
		$returnData.=cellDisplay(array('data'=>$row["firstName"].' '.$row["lastName"].($_SESSION['sitePanels'][$curPanel]['suffix']?'<div style="color:#777;font-weight:normal;">'.$row['suffix'].'</div>':''),'class'=>'bodySmallBold','nobr'=>0));
		if($_SESSION['sitePanels'][$curPanel]['staffgroup']){$returnData.=cellDisplay(array('data'=>$row["group"],'showNone'=>1,'useGray'=>1));}
		if($_SESSION['sitePanels'][$curPanel]['position']){$returnData.=cellDisplay(array('data'=>$row["position"],'showNone'=>1,'useGray'=>1,'style'=>'max-width:220px;'));}
		if($_SESSION['sitePanels'][$curPanel]['email']){$returnData.=cellDisplay(array('data'=>$row["eAdd"],'decrypt'=>1,'isEmail'=>1,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallHot'));}
		if($_SESSION['sitePanels'][$curPanel]['phone']){$returnData.=cellDisplay(array('data'=>$row["phone"],'showNone'=>1,'useGray'=>1));}
		if($_SESSION['sitePanels'][$curPanel]['phone2']){$returnData.=cellDisplay(array('data'=>$row["phone2"],'showNone'=>1,'useGray'=>1));}
		if(@$categorized){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		#$returnData.=cellDisplay(array('data'=>$row["group"]));
		if(!$_SESSION['sitePanels'][$curPanel]['no-bio']){$returnData.=hasContentDisplay($row["actionContent"],0);}
		#$returnData.=hasContentDisplay($row["blogURL"],0);
		if($showPgLink){$returnData.=recordLinkDisplay(1,0);}
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		#$returnData.='<td align="center" >'.$row["dispOrder"].'&nbsp;</td>';
		#$returnData.='<td align="center">'.$row["startDate"].'&nbsp;</td>';
		#$returnData.='<td align="center">'.convertToHTML($row["description"]).'&nbsp;</td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["eventDate"])).'</nobr></td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["archiveDate"])).'</nobr></td>';
		#$returnData.='<td align="center">'.$row["author"].'&nbsp;</td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["pubDate"])).'</nobr></td>';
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