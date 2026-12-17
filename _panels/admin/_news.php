<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$imgDir=$shareImages?'_image_uploads':$curPanel;
$showSummary=/*!accessData('globalMetaData') && */$_SESSION['sitePanels'][$curPanel]['showSummary']?1:0;
$summaryTitle=$_SESSION['sitePanels'][$curPanel]['summaryTitle']?$_SESSION['sitePanels'][$curPanel]['summaryTitle']:'SEO&nbsp;<br /> Summary';
$summaryNote=$_SESSION['sitePanels'][$curPanel]['summaryNote']?$_SESSION['sitePanels'][$curPanel]['summaryNote']:'';
$contentTitle=$_SESSION['sitePanels'][$curPanel]['contentTitle'];
$tickerOnly=$_SESSION['sitePanels'][$curPanel]['tickerOnly']?1:0;
$actionNoHTML=$_SESSION['sitePanels'][$curPanel]['noHTML']?1:0;
$altTitle=$_SESSION['sitePanels'][$curPanel]['altTitle'];
$altDateTitle=$_SESSION['sitePanels'][$curPanel]['altDateTitle'];
$showTickerRemove=$_SESSION['sitePanels'][$curPanel]['showTickerRemove'];
$addCats=$_SESSION['sitePanels'][$curPanel]['addCats']?1:0;
$addCatsTitle=$_SESSION['sitePanels'][$curPanel]['addCatsTitle']?$_SESSION['sitePanels'][$curPanel]['addCatsTitle']:'Additional <br />Categories';
$titleWidth=$_SESSION['sitePanels'][$curPanel]['titleWidth'];
$showTickerInputs=$_SESSION['sitePanels'][$curPanel]['tickerInputs']?1:0;
$featured=$_SESSION['sitePanels'][$curPanel]['showFeatured']/* && $_SESSION['masterPrefs']['enableBlogFeatured']=='yes'*/?1:0; 
$sticky=$_SESSION['sitePanels'][$curPanel]['showSticky']/* && $_SESSION['masterPrefs']['blogFeaturedSticky']=='yes'*/?1:0; 

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $contentSetupContainer, $addCats, $addCatsTitle; //standard globals
	global $editorWidth, $titleWidth, $showImage, $showTicker, $showDate, $showPgLink, $showAuthor, $showDateRange, $htmlOnly, $imgDir, $showAuthorTitle, $contentTitle, 
	$showSummary, $summaryTitle, $summaryNote, $tickerOnly, $actionNoHTML, $altTitle, $altDateTitle, $showTickerRemove, $showTickerInputs, $featured, $sticky; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		if($contentSetupContainer){ob_start();}
		
		print dbOrderAndCatsSetup();
		
		if($addCats){
			print dbCategorySetup(array('multipleSelect'=>1,'catCol'=>'addCats','title'=>$addCatsTitle,'noSelectAll'=>1,'orderBy'=>($categorized&&$showDispOrder?'dispOrder':''),
			'width'=>$_SESSION['sitePanels'][$curPanel]['addCatsWidth'],'height'=>$_SESSION['sitePanels'][$curPanel]['addCatsHeight']));
		}
		if($showDate){print dbDatePickerSetup(array('title'=>($altDateTitle?$altDateTitle:'Date'),'note'=>'','DBcol'=>'date','validate'=>1,'hideReset'=>0,'showDef'=>1));}
		if($showDateRange){
			print dbDateSelectSetup(array('title'=>($tickerOnly?'Display Start':'Start Date'),'DBcol'=>'startDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1));
			print dbDateSelectSetup(array('title'=>($tickerOnly?'Display End':'End Date'),'DBcol'=>'stopDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1));
		}
		if($_SESSION['sitePanels'][$curPanel]['titleMultiLine']){
			$titleRows=$_SESSION['sitePanels'][$curPanel]['titleMultiLineCt']?$_SESSION['sitePanels'][$curPanel]['titleMultiLineCt']:3;
			print dbTextAreaSetup(array('title'=>($altTitle?$altTitle:'Title'),'DBcol'=>'title','width'=>$titleWidth?$titleWidth:($actionNoHTML?350:$editorWidth+18),'rows'=>$titleRows,'validate'=>1));
		}else{
			print dbFieldSetup(array('title'=>($altTitle?$altTitle:'Title'),'DBcol'=>'title','width'=>$titleWidth?$titleWidth:($actionNoHTML?350:$editorWidth+18),'validate'=>1));
		}
		if($showAuthor){print dbFieldSetup(array('title'=>'Author','DBcol'=>'author','width'=>$editorWidth+18,'validate'=>0));}
		if($showAuthorTitle){print dbFieldSetup(array('title'=>'Author Title','DBcol'=>'authorTitle','width'=>$editorWidth+18,'validate'=>0));}
		
		//include any custom processing if requested
		if(!$contentSetupContainer && @$customProcess){print customRecordEdit($getData);}
		
		if($showSummary){print dbTextAreaSetup(array('title'=>$summaryTitle,'note'=>$summaryNote,'DBcol'=>'summary','width'=>$editorWidth+18,'rows'=>3));}
		
		print dbActionSelectSetup(array('title'=>$contentTitle?$contentTitle:($tickerOnly?'Action':'Content'),'DBcol'=>'action','defAction'=>$tickerOnly?'':'html','showLinkRef'=>1,
		'htmlOnly'=>!$actionNoHTML&&!$tickerOnly&&$htmlOnly?1:0,'hideTemplates'=>1,'noAlias'=>1,'noHTML'=>$actionNoHTML?1:0));

		if($showImage){print dbFileSetup(array('title'=>'Callout Image','note'=>'optional','DBcol'=>'libimg_1','allowUpload'=>1,'allowRemove'=>1,'caption'=>'Img Alt Tag','size'=>35,
      'closed'=>0,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image','hideFiles'=>0,'uploadFolder'=>$imgDir));}
      
      if($sticky){print dbCheckBoxSetup(array('title'=>'Sticky',/*'note'=>'(stick to top)',*/'DBcol'=>'sticky','checked'=>0,'notePostInput'=>'(stick to top)'));}
		if($featured){print dbCheckBoxSetup(array('title'=>'Featured','DBcol'=>'featured','checked'=>0));}
		
		if($showTicker){
			print dbCheckBoxSetup(array('title'=>'Ticker Publish','DBcol'=>'ticker','checked'=>1));
		}
		if($showTicker||$showTickerRemove){
			print dbDatePickerSetup(array('title'=>'Ticker Remove','note'=>'remove on this date&nbsp;<br />leave blank for never','DBcol'=>'tickerEnd','validate'=>0,'hideReset'=>0,'showDef'=>0));
		}
      if($showTicker && $showTickerInputs){
         print dbFieldSetup(array('title'=>'News Ticker Title','note'=>'(optional)','DBcol'=>'tickerTitle','width'=>$editorWidth+18,'validate'=>0,'trClass'=>'barOrange','tdStyle'=>'padding-top:14px;'));
         print dbTextAreaSetup(array('title'=>'News Ticker Text','note'=>'(optional)','DBcol'=>'tickerText','rows'=>3,'width'=>$editorWidth+18,'validate'=>0,'trClass'=>'barOrangeBottom','tdStyle'=>'padding-bottom:12px;'));
      }

		if($_SESSION['sitePanels'][$curPanel]['noSitemapOpt']){
			print dbCheckBoxSetup(array('title'=>'No Index','DBcol'=>'noSitemap','checked'=>0,'notePostInput'=>'Exclude from search engine sitemap and indexing'));
		}
		
		print dbCheckBoxSetup(array('title'=>($showTicker?ucfirst($curPanel):'').' Publish','DBcol'=>'approved','checked'=>1));
		
		if(!$actionNoHTML && $_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']){print dbCommentModSetup(array('height'=>300));}
		
		if($contentSetupContainer){
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'Content Setup','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
			//include any custom processing if requested
			if(@$customProcess){print customRecordEdit($getData);}
		}
		?>
		
		<!--END CUSTOM CONTENT-->
		<?php $returnData.= ob_get_clean();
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
		$ckboxes=array('approved');
		if($showTicker){$ckboxes[]='ticker';}
		if($_SESSION['sitePanels'][$curPanel]['noSitemapOpt']){$ckboxes[]='noSitemap';}
		if($featured){$ckboxes[]='featured';}
		if($sticky){$ckboxes[]='sticky';}
	 	dbCheckboxProcess($ckboxes);
		
		//process action select
		dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		
		//process HTML editors
	 	#dbHTMLprocess(array('content'));
		
		//process select setups that have an alternate field entry
		//dbSelectProcess(array('DBcol'=>'specialty'));
		
		//ONLY generate a new lookupURL if this post is NOT yet live or does not yet have a lookupURL - this will prevent losing social media shares once a post is live
		#if(!$recordID || $GLOBALS['db__date']>time()){ #error_log('update lookupURL OK');
			if($_SESSION['sitePanels'][$curPanel]['assetOps']['hidePageID']==1||$_SESSION['sitePanels'][$curPanel]['assetOps']['lookupURL']==1){
				generateLookupURL();
			}else{
				generateLookupURL(1,1);
			}
		#}
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'date','isInt'=>1));	
		if($showDate){dbDatePickerProcess(array('DBcol'=>'date'));}
		if($showTicker){dbDatePickerProcess(array('DBcol'=>'tickerEnd'));}
		if($showDateRange){ 
			dbDateProcess(array('DBcol'=>'startDate','isInt'=>1));
			dbDateProcess(array('DBcol'=>'stopDate','isInt'=>1));		
		}
				
		if($showImage){
			$uploadList=array();
			$uploadList[]=array('DBcol'=>'libimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>$imgDir);
			//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
			$processOK=dbFileProcessSetup($uploadList);
		}
			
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
	case 'HTMLeditorW': return $editorWidth; break;
	//case 'HTMLeditorH': return @$_SESSION['sitePanels'][$curPanel]['htmlHeight']; break;
	#case 'HTMLeditorH': return customRecordEdit($getData); break;
	#case 'HTMLeditorW': return customRecordEdit($getData); break;
	/*//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,blockquote"; break;
	case 'HTMLeditorBtns2':return "link,unlink,|,image,|,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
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
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess, $addCats, $addCatsTitle; //standard globals
	global $editorWidth, $showImage, $showTicker, $showDate, $showPgLink, $showAuthor, $showDateRange, $htmlOnly, $showSummary, $tickerOnly, $actionNoHTML, $altTitle, $altDateTitle, $showTickerInputs, $featured, $sticky; //panel globals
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
		#$delCols=array('libimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	case 'postDelete':
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>$altTitle?$altTitle:'Title','type'=>'dbField','column'=>'title');
		if($showAuthor){$returnData[]=array('title'=>'Author','type'=>'dbField','column'=>'author');}
		if(@$categorized||$multiCats){
			$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title',
			'assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'');
		}
		if($addCats){
			$returnData[]=array('title'=>$addCatsTitle,'type'=>'dbSelect','column'=>'addCats','assoc'=>1,'checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','condCol'=>'group','condVal'=>$curPanel,'sort'=>1);
		}
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		if($sticky){$returnData[]=array('title'=>'Sticky Posts','type'=>'dbSelect','column'=>'sticky','boolean'=>1);}
		if($featured){$returnData[]=array('title'=>'Featured','type'=>'dbSelect','column'=>'featured','boolean'=>1);}
		if($showTicker){$returnData[]=array('title'=>'Ticker Published','type'=>'dbSelect','column'=>'ticker','boolean'=>1);}
		if($showDateRange){
			$returnData[]=array('title'=>'Start Date','type'=>'dbDateSpan','column'=>'startDate','isInt'=>1);
			$returnData[]=array('title'=>'End Date','type'=>'dbDateSpan','column'=>'stopDate','isInt'=>1);
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		if($showDate){$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'date','isInt'=>1);}
		
		$returnData[]=array('title'=>($showTicker?ucfirst($curPanel).' Page<br />':'').'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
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
		#$returnData="approved,title";
		$returnData=(($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder)&&!$_SESSION['sitePanels'][$curPanel]['sortByDate']?"dispOrder":($showDate?"date":($showDateRange?"startDate":"id"));
	break;
	
	
	case 'defSortDir':
		$returnData=((($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder)&&!$_SESSION['sitePanels'][$curPanel]['sortByDate'])||(!$showDate&&!$showDateRange)?"ASC":"DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		if($showDate){$headerList['Date']='date';}
		if($showDateRange){$headerList=array_merge($headerList,array(($tickerOnly?'Display<br />Start':'Start<br />Date')=>'startDate',($tickerOnly?'Display<br />End':'End<br />Date')=>'stopDate'));}
		if($categorized){$headerList['Categor'.($multiCats?'ies':'y')]=0;}
		if($addCats){$headerList[str_replace(' <br','<br',$addCatsTitle)]=0;}
		if($showAuthor){$headerList['Author']=0;}
		$headerList[$altTitle?$altTitle:'Title']='title';
		if($showSummary){$headerList['Has<br />Summary']='summary';}
		if($showImage){$headerList['Callout<br />Image']=0;}
		if(!$htmlOnly){$headerList['Action']=0;}else{$headerList['Has<br />Content']='actionContent';}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		if($_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']){$headerList['Comments']=0;}
		if($showPgLink){$headerList['Direct<br />URL']=0;}
		if($showTicker){$headerList['Ticker<br />Published']='ticker';}
		if($sticky){$headerList['Sticky']='sticky';}
		if($featured){$headerList['Featured']='featured';}
		$headerList=array_merge($headerList,array(($showTicker?ucfirst($curPanel).' Page<br />':'').'Published'=>'approved'));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if($showDate){$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'','nobr'=>1,'showNone'=>1,'useGray'=>1));}
		if($showDateRange){
			$returnData.=cellDisplay(array('data'=>$row["startDate"]?date("n/j/y",$row["startDate"]):'','showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["stopDate"]?date("n/j/y",$row["stopDate"]):'','showNone'=>1,'useGray'=>1));
		}
		if($categorized){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		if($addCats){$returnData.=categoryDisplay(array('data'=>$row["addCats"],'multipleSelect'=>1,'useGray'=>1,'class'=>$categorized?'bodySmallDarkBrown':'bodySmallBlue'));}//bodySmallItalic
		if($showAuthor){$returnData.=cellDisplay(array('data'=>$row["author"],'nobr'=>1,'showNone'=>1,'useGray'=>1));}
		$returnData.=cellDisplay(array('data'=>'<div style="max-width:230px;">'.$row["title"].'</div>'));
		if($showSummary){$returnData.=hasContentDisplay($row["summary"],0,1);}
		if($showImage){$returnData.=filePreviewDisplay($row["libimg_1"],1);}
		if(!$htmlOnly){$returnData.=actionDisplay(array('data'=>$row["action"],'showNone'=>1,'useGray'=>1));}
		else{$returnData.=hasContentDisplay($row["actionContent"]);}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		#comments status display
		if($_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']){$returnData.=commentsDisplay();}
		#directy link display
		if($showPgLink){$returnData.=recordLinkDisplay(1,0);}
		#approvals
		if($showTicker){$returnData.=booleanToggleDisplay(array('DBcol'=>'ticker','bkgd'=>1,'reverse'=>0));}
		if($sticky){$returnData.=booleanToggleDisplay(array('DBcol'=>'sticky','bkgd'=>1,'reverse'=>1));}
		if($featured){$returnData.=booleanToggleDisplay(array('DBcol'=>'featured','bkgd'=>1,'reverse'=>1));}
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