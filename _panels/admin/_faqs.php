<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$qTitle=$_SESSION['sitePanels'][$curPanel]['altQuestionTitle']?$_SESSION['sitePanels'][$curPanel]['altQuestionTitle']:'Question';
$aTitle=$_SESSION['sitePanels'][$curPanel]['altAnswerTitle']?$_SESSION['sitePanels'][$curPanel]['altAnswerTitle']:'Answer';
$addCats=$_SESSION['sitePanels'][$curPanel]['addCats']?1:0;
$addCatsTitle=$_SESSION['sitePanels'][$curPanel]['addCatsTitle']?$_SESSION['sitePanels'][$curPanel]['addCatsTitle']:'Additional&nbsp;<br />Categories';
$tags=$_SESSION['sitePanels'][$curPanel]['tags']?1:0;  
$tagsTitle=$_SESSION['sitePanels'][$curPanel]['tagsTitle']?$_SESSION['sitePanels'][$curPanel]['tagsTitle']:'Content Tags';  
#$aliasRecords=$_SESSION['sitePanels'][$curPanel]['aliasRecords']?1:0;
		

//function for popup edit window
function recordEdit($getData){ $returnData=''; #error_log('recordEdit: '.$getData);
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $addCats, $addCatsTitle, $customProcess, $contentSetupContainer, $editorWidth; //standard globals
	global $showImage, $showTicker, $qTitle, $aTitle, $tags, $tagsTitle; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		if($contentSetupContainer){ob_start();}
		?>
		<!--BEGIN CUSTOM CONTENT-->
		<input type="hidden" name="db__action" id="db__action" value="html|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
		<?php
		print dbOrderAndCatsSetup();
		
		if($addCats){
			print dbCategorySetup(array('multipleSelect'=>1,'catCol'=>'addCats','title'=>$addCatsTitle,'noSelectAll'=>1,'orderBy'=>($categorized&&$showDispOrder?'dispOrder':''),
			'width'=>$_SESSION['sitePanels'][$curPanel]['addCatsWidth'],'height'=>$_SESSION['sitePanels'][$curPanel]['addCatsHeight']));
		}
		/*
		if($allowRecAlias){}
		if($secondCat){
			print dbSelectSetup(array('title'=>'Secondary Category', 'DBcol'=>'category2', 'selectList'=>'otherDBcol','filterString'=>"`group`='".$curPanel."'",
			'sort'=>0, 'allowNew'=>0,'otherDB'=>'_categories','otherDBcol'=>'id','otherDBdisp'=>'title', 'orderBy'=>'dispOrder','orderDir'=>'ASC','selectOneDef'=>1));
		}*/
		
		if($_SESSION['sitePanels'][$curPanel]['singleLineTitle']){
			print dbFieldSetup(array('title'=>$qTitle,'DBcol'=>'title','width'=>$editorWidth+18,'validate'=>1));
		}else{
			print dbTextAreaSetup(array('title'=>$qTitle,'DBcol'=>'title','width'=>$editorWidth+18,'rows'=>3,'validate'=>1));
		}
		
		print dbHTMLeditorSetup(array('title'=>$aTitle,'DBcol'=>'actionContent','showLinkRef'=>1,'defText'=>'<p></p>'));
		//print dbActionSelectSetup(array('title'=>'Answer','DBcol'=>'action','defAction'=>'','showLinkRef'=>1,'useContentfiles'=>0,'hideTemplates'=>1,'curTemplate'=>'',
		//'templateGroup'=>'','htmlOnly'=>1,'showInstructions'=>1,'TRcolor'=>'#f6f8fa'));
		#print dbCheckBoxSetup(array('title'=>'Display on&nbsp;<br />FAQ Page','DBcol'=>'faqPage','checked'=>0));
		#print dbAssocIframeSetup(array('title'=>'Display on&nbsp;<br />Subpages','DBcol'=>'assocPages','height'=>180,'width'=>280,
		#'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=assocPages&checkTable=_page_setup&itemCol=id&dispCol=title&hideItem=1&selectAll=1&orderBy=title&orderDir=ASC&condCol=action&condVal=html|_page_setup'.($recordID?'&recordID='.$recordID:'')));
		
      if($tags){
			print dbTagsSetup(array('title'=>$tagsTitle,'note'=>'comma separate','DBcol'=>'tags','defText'=>'','width'=>$editorWidth+18,'validate'=>0));
		}else{
			print '<input type="hidden" name="type__tags" id="type__tags" value="VARCHAR(255)" />'; #if not showing tags, make sure there is still a column defined as the search system references the tags column
		}

		//include any custom processing if requested
		if(!$contentSetupContainer && @$customProcess){print customRecordEdit($getData);}
		
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
		if($contentSetupContainer){
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'Content Setup','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
			//include any custom processing if requested
			if(@$customProcess){print customRecordEdit($getData);}
		}
		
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
	 	dbCheckboxProcess(array('approved'/*,'faqPage'*/));
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}
		
		//process HTML editors
	 	dbHTMLprocess(array('actionContent'));

       //process tags to make sure the string is standardized
       if($tags){dbTagsProcess();}
		
      if($_SESSION['sitePanels'][$curPanel]['assetOps']['hidePageID']==1||$_SESSION['sitePanels'][$curPanel]['assetOps']['lookupURL']==1){
         generateLookupURL();
      }

		//process HTML editors
	 	#dbHTMLprocess(array('content'));
		
		//process select setups that have an alternate field entry
		//dbSelectProcess(array('DBcol'=>'specialty'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'date','isInt'=>1));	
		#dbDatePickerProcess(array('DBcol'=>'date'));
				
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		
		$uploadList=array();
		#$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>1);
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
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		//include the associations capture function
		if($multiCats){$returnData.=assocProcess(array('category'));}
		if($addCats){$returnData.=assocProcess(array('addCats'));}
		#$returnData.=assocProcess(array('assocPages'));
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return empty($customProcess)||!customRecordEdit($getData)?'':customRecordEdit($getData); break;
	case 'HTMLeditorW': return empty($customProcess)||!customRecordEdit($getData)?$editorWidth:customRecordEdit($getData); break;
	#case 'HTMLeditorCSS': return "/_css/input.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,styleselect,formatselect"; break;
	#case 'HTMLeditorBtns2':return "bullist,numlist,|,link,unlink,|,image,media,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	#case 'HTMLeditorBtns3':return ""; break;
	#case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $addCats, $addCatsTitle, $customProcess; //standard globals
	global $showImage, $showTicker, $qTitle, $aTitle, $tags, $tagsTitle; //panel globals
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
		#removeReorderProcess($delCols,1);
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>$qTitle,'type'=>'dbField','column'=>'title');
		if(@$categorized){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title');}
		if($addCats){
			$returnData[]=array('title'=>$addCatsTitle,'type'=>'dbSelect','column'=>'addCats','assoc'=>1,'checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','condCol'=>'group','condVal'=>$curPanel,'sort'=>1);
		}
      if($tags){$returnData[]=array('title'=>$tagsTitle,'type'=>'dbSelect','column'=>'tags','csv'=>1,'sort'=>1);}
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#if(@$_SESSION['sitePanels'][$curPanel]['ticker']){$returnData[]=array('title'=>'Ticker Published','type'=>'dbSelect','column'=>'ticker','boolean'=>1);}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		if($categorized){$headerList['Category']=0;}
		if($addCats){$headerList[str_replace(' <br','<br',$addCatsTitle)]=0;}
		$headerList=array_merge($headerList,array($qTitle=>0,$aTitle.'<br />Available'=>0));/*,'Display on<br />Subpages'=>0,'Display on<br />FAQ Page'=>0*/
		if($tags){$headerList[str_replace(' ','<br />',$tagsTitle)]=0;}
		if(@$_SESSION['sitePanels'][$curPanel]['pgLink']){$headerList['Direct<br />URL']=0;}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		$headerList=array_merge($headerList,array('Published'=>'approved'));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		#$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'','nobr'=>1,'showNone'=>1,'userGray'=>1));
		if($categorized){$returnData.=categoryDisplay(array('data'=>$row["category"],'class'=>'bodySmallBlue'));}
		if($addCats){$returnData.=categoryDisplay(array('data'=>$row["addCats"],'multipleSelect'=>1,'useGray'=>1,'class'=>$categorized?'bodySmallDarkBrown':'bodySmallBlue'));}//bodySmallItalic
		$returnData.=cellDisplay(array('data'=>$row["title"],'style'=>'max-width:300px;'/*,'align'=>'left'*/));
		$returnData.=hasContentDisplay($row["actionContent"]);
		if($tags){$returnData.=cellDisplay(array('data'=>str_replace(",","<br />",$row["tags"]),'align'=>'center','class'=>'bodySmallBlue','showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
		#$returnData.=assocListDisplay($row["assocPages"],0,array('checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title','collapsableMenu'=>1));
		#$returnData.=booleanToggleDisplay(array('DBcol'=>'faqPage','bkgd'=>0,'reverse'=>0));
		if(@$_SESSION['sitePanels'][$curPanel]['pgLink']){$returnData.=recordLinkDisplay(1,0);}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		#$returnData.='<td align="center" >'.$row["dispOrder"].'&nbsp;</td>';
		#$returnData.='<td align="left" class="bodySmallBold" style="padding-left:20px;">'.$row["title"].'&nbsp;</td>';
		#$returnData.='<td align="center">'.convertToHTML($row["description"]).'&nbsp;</td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["eventDate"])).'</nobr></td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["archiveDate"])).'</nobr></td>';
		#$returnData.='<td align="center">'.$row["author"].'&nbsp;</td>';
	break;
	
	case 'noDelete':
		return 0;
	break;
	
	case 'noEdit':
		return 0;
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