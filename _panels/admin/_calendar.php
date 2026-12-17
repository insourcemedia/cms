<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$showRepeatOpts=$_SESSION['sitePanels'][$curPanel]['noRepeatOpts']?0:1;
$noDefAction=$_SESSION['sitePanels'][$curPanel]['noDefAction']?1:0;
$noCollapseDivs=$_SESSION['sitePanels'][$curPanel]['noCollapseDivs']?1:0;
$gridTitle=$_SESSION['sitePanels'][$curPanel]['altGridTitle']?1:0;
$catTitle=$_SESSION['sitePanels'][$curPanel]['catTitle']?1:0;

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $editorWidth, $noDefAction, $noCollapseDivs, $gridTitle, $catTitle; //standard globals
	global $showLocation, $htmlOnly, $showImage, $showRepeatOpts;#, $showSticky; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		
		if(!$noCollapseDivs){ob_start();}
		print dbFieldSetup(array('title'=>'Title','DBcol'=>'title','width'=>500/*$editorWidth*/,'validate'=>1));
		if($gridTitle){
			print dbFieldSetup(array('title'=>'Grid Title','note'=>'<strong>optional</strong>','notePostInput'=>'(alternative short title for grid display)', 'DBcol'=>'gridTitle','width'=>250/*$editorWidth*/,'validate'=>0));
		}
		if($showLocation){
			if($_SESSION['sitePanels']['calendar']['locFieldInput']){
				print dbFieldSetup(array('title'=>'Location','DBcol'=>'location','width'=>500/*$editorWidth*/,'validate'=>0));
			}else{
				print dbSelectSetup(array('title'=>'Location','DBcol'=>'location','selectList'=>'DBcol','allowNew'=>1,'selectOneDef'=>1));
			}
		}
		if($showImage){
			print dbFileSetup(array('title'=>'Featured Image','note'=>'(optional)','DBcol'=>'libimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>1,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image','uploadFolder'=>'_image_uploads'));
		}
		print dbActionSelectSetup(array('title'=>'Action','DBcol'=>'action','defAction'=>($noDefAction?'':'html'),'htmlOnly'=>$htmlOnly,'noAlias'=>1,'hideTemplates'=>1,'showLinkRef'=>1,'showInstructions'=>1/*,'refLinkType'=>'hrefAbs','TRcolor'=>'#e5ebee'*/));
		
		print dbOrderAndCatsSetup(array('title'=>$catTitle));
		
		//setup multi-select system for categories
		#print dbCategorySetup(array('title'=>'Categories','group'=>$categorized,'allowNew'=>1,'selectOneDef'=>1,'width'=>304,'height'=>115));
		#print dbHTMLeditorSetup(array('title'=>'Details','DBcol'=>'details','defText'=>'<p></p>'));
		#print dbSelectSetup(array('title'=>'Registration&nbsp;<br />Form Link','DBcol'=>'form','otherDB'=>'_form_setup','otherDBcol'=>'id','otherDBdisp'=>'title','selectList'=>'otherDBcol','allowNew'=>0,'selectOneDef'=>1));
		#print dbAssocIframeSetup(array('title'=>'Event&nbsp;<br />Categories','note'=>'(optional)','DBcol'=>'assocCats','height'=>145,'width'=>250,
		#'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=assocCats&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&condCol=group&condVal='.$curPanel.'&selectAll=1&orderBy=dispOrder&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
		#print dbDateSelectSetup(array('title'=>'Item Date','DBcol'=>'date','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1));
		#print dbDatePickerSetup(array('title'=>'Item Date','DBcol'=>'date','validate'=>1));
		#print dbActionSelectSetup(array('title'=>'Action','DBcol'=>'action','defAction'=>'html','showLinkRef'=>1/*,'refLinkType'=>'hrefAbs','TRcolor'=>'#e5ebee'*/));
		#print dbActionSelectSetup(array('title'=>'Secondary Action','DBcol'=>'action','defAction'=>'html','showLinkRef'=>1/*,'TRcolor'=>'#e5ebee'*/));
		#if(@$_SESSION['sitePanels'][$curPanel]['ticker']){print dbCheckBoxSetup(array('title'=>'Homepage Publish','DBcol'=>'ticker','checked'=>1));}
		#print dbCheckBoxSetup(array('title'=>($_SESSION['sitePanels'][$curPanel]['ticker']?ucfirst($curPanel):'').' Publish','DBcol'=>'approved','checked'=>1));
		#if($_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']){print dbCommentModSetup(array('height'=>300));}
		
		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
		
		#if($showSticky){print dbCheckBoxSetup(array('title'=>'Sticky Item','note'=>'(show at top)','DBcol'=>'sticky','checked'=>0));}
		if(!$noCollapseDivs){
			print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'GENERAL INFORMATION','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
			ob_start();
		
			?><tr><td width="1">&nbsp;</td><td width="100%">&nbsp;</td></tr><?php
		}
		$padCSS=$noCollapseDivs?'':'padding-left:10px;';
		print dbSelectSetup(array('tdStyle'=>$padCSS,'title'=>'Display Type','DBcol'=>'type','selectList'=>accessData('calEventTypes'),'reverseKeyVals'=>1,'sort'=>0,'allowNew'=>0,'selectOneDef'=>1,'assocArray'=>1,'onchange'=>'updateEventTypeSelect();'));
		print dbDatePickerSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS.'vertical-align:middle;','title'=>'Start Date','note'=>'','DBcol'=>'startDate','validate'=>0,'hideReset'=>0,'validate'=>0));
		print dbDatePickerSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS.'vertical-align:middle;','title'=>'End Date','note'=>'','DBcol'=>'stopDate','validate'=>0,'hideReset'=>0));
		print dbCheckBoxSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS.'vertical-align:middle;','title'=>'<em>No End Date</em>','DBcol'=>'startDateOnly','checked'=>0,'onchange'=>'updateEventTypeSelect();'));
		print dbTextAreaSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS,'title'=>'Specific Dates','note'=>'* comma separated,<br />m/d/yy format','DBcol'=>'specificDates','rows'=>3,'width'=>300));
		print dbDateSelectSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS.'vertical-align:middle;','title'=>'Start Time','DBcol'=>'startTime','useHour'=>1,'useMin'=>1,'hideDate'=>1,'minInc'=>5,'isInt'=>1,'validate'=>0));
		print dbCheckBoxSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS.'vertical-align:middle;','title'=>'<em>No Start Time</em>','DBcol'=>'noStartTime','checked'=>0,'onchange'=>'updateEventTypeSelect();'));
		print dbDateSelectSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS.'vertical-align:middle;','title'=>'End Time','DBcol'=>'stopTime','useHour'=>1,'useMin'=>1,'hideDate'=>1,'minInc'=>5,'isInt'=>1));
		print dbCheckBoxSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS.'vertical-align:middle;','title'=>'<em>No End Time</em>','DBcol'=>'noStopTime','checked'=>0,'onchange'=>'updateEventTypeSelect();'));
		print dbCheckBoxSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS,'title'=>'Add Exceptions','DBcol'=>'checkExceptions','checked'=>0,'onchange'=>'updateEventTypeSelect();'));
		print dbTextAreaSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS,'title'=>'Exception Dates','note'=>'* comma separated,<br />m/d/yy format','DBcol'=>'exceptionDates','rows'=>3,'width'=>300));
		print dbFieldSetup(array('trStyle'=>'display:none;','tdStyle'=>$padCSS,'title'=>'Exceptions Title','note'=>'replaces normal event<br />title on exception dates','DBcol'=>'exceptionsTitle','width'=>300,'validate'=>0));
		if($showRepeatOpts){
			$repList=array('All'=>0,'1'=>1,'2'=>2,'3'=>3,'4'=>4,'5'=>5,'6'=>6,'7'=>7,'8'=>8,'9'=>9,'10'=>10);
			print dbSelectSetup(array('tdStyle'=>$padCSS,'title'=>'Display Repeat','note'=>'only show first x&nbsp;<br />event repetitions&nbsp;<br />when in list mode','DBcol'=>'repetitions','reverseKeyVals'=>1,'selectList'=>$repList,'isInt'=>1));
		}
		if(!$noCollapseDivs){
			?><tr><td>&nbsp;</td><td width="100%">&nbsp;</td></tr><?php
		
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'DATES AND TIMES','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		}
		?>
        <script type="text/javascript">
			function updateEventTypeSelect(){
				typeVal=parseInt($("#db__type option:selected").val());
				if(!typeVal){typeVal=0;}
				//alert(typeVal);
				//first, make sure checkboxes are unchecked at all times under certain circumstances
				if(typeVal==0||typeVal==2||typeVal==11||typeVal==13||typeVal==14){$("#db__startDateOnly").prop('checked',false);}
				if(typeVal==0||/*typeVal==2||*/typeVal==13||typeVal==14){$("#db__noStopTime").prop('checked',false);}
				//next update TR visibilities
				$("#tr_startDate").css('display',(typeVal!=0&&typeVal!=11?'table-row':'none'));
				$("#tspan_startDate").html(typeVal==1||typeVal==13?'Date':'Start Date');
				$("#tr_stopDate").css('display',((typeVal!=0&&typeVal!=1&&typeVal!=11&&typeVal!=13&&$("#db__startDateOnly").prop('checked')==false)?'table-row':'none'));
				$("#tr_startDateOnly").css('display',(typeVal!=0&&typeVal!=1&&typeVal!=2&&typeVal!=11&&typeVal!=12&&typeVal!=13&&typeVal!=14?'table-row':'none'));
				$("#tr_startTime").css('display',(typeVal!=0&&typeVal!=12&&typeVal!=13&&typeVal!=14&&!$("#db__noStartTime").prop('checked')?'table-row':'none'));
				$("#tspan_startTime").html($("#db__noStopTime").prop('checked')?'Time':'Start Time');
				$("#tr_stopTime").css('display',((typeVal==0||typeVal==12||typeVal==13||typeVal==14||$("#db__noStopTime").prop('checked'))?'none':'table-row'));
				$("#tr_noStartTime").css('display',((typeVal!=0&&/*typeVal!=2&&*/typeVal!=12&&typeVal!=13&&typeVal!=14)?'table-row':'none'));
				$("#tr_noStopTime").css('display',((typeVal!=0&&/*typeVal!=2&&*/typeVal!=12&&typeVal!=13&&typeVal!=14)?'table-row':'none'));
				$("#tr_specificDates").css('display',(typeVal==11?'table-row':'none'));
				$("#tr_exceptionsTitle").css('display',((typeVal!=0&&typeVal!=1&&typeVal!=2&&typeVal!=11&&typeVal!=12&&typeVal!=13&&typeVal!=14&&$("#db__checkExceptions").prop('checked'))?'table-row':'none'));
				$("#tr_exceptionDates").css('display',((typeVal!=0&&typeVal!=1&&typeVal!=2&&typeVal!=11&&typeVal!=12&&typeVal!=13&&typeVal!=14&&$("#db__checkExceptions").prop('checked'))?'table-row':'none'));
				$("#tr_checkExceptions").css('display',(typeVal!=0&&typeVal!=1&&typeVal!=2&&typeVal!=11&&typeVal!=12&&typeVal!=13&&typeVal!=14?'table-row':'none'));
				<?php if($showRepeatOpts){ ?>
				$("#tr_repetitions").css('display',(typeVal!=0&&typeVal!=1&&typeVal!=2&&typeVal!=11&&typeVal!=12&&typeVal!=13&&typeVal!=14?'table-row':'none'));
				<?php } ?>
				opener.checkPopSize();
			}
			$(document).ready(function(){
				updateEventTypeSelect();
			});
		</script>
		
		<?php 
		
		if($noCollapseDivs){
			print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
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
		dbCheckboxProcess(array('approved'));
		#if($showSticky){dbCheckboxProcess(array('sticky'));}
		
		//process action select
		dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}
		
		//process HTML editors
	 	#dbHTMLprocess(array('details'));
		
		//process select setups that have an alternate field entry
		dbSelectProcess(array('DBcol'=>'type'));
		if($showRepeatOpts){dbSelectProcess(array('DBcol'=>'repetitions'));}
		if($showLocation){dbSelectProcess(array('DBcol'=>'location'));}
		#dbSelectProcess(array('DBcol'=>'form'));
		
		//first simply process all date variables
		dbDatePickerProcess(array('DBcol'=>'startDate','isInt'=>1));	
		dbDatePickerProcess(array('DBcol'=>'stopDate','isInt'=>1));	
		dbDateProcess(array('DBcol'=>'startTime','isInt'=>1));	
		dbDateProcess(array('DBcol'=>'stopTime','isInt'=>1));	
		dbCheckboxProcess(array('startDateOnly','noStartTime','noStopTime','checkExceptions'));
		
		//next process any entered specific dates or exception dates so they conform to the (m)m/(d)d/yy standard
		$ckFields=array('db__specificDates','db__exceptionDates');
		foreach($ckFields as $dbField){
			if($GLOBALS[$dbField]){
				//convert dates to array
				$dArray=explode(',',$GLOBALS[$dbField]);
				//convert dates to timestamps
				for($i=0;$i<count($dArray);$i++){$dArray[$i]=strtotime(trim($dArray[$i]));}
				//sort the array so dates are in order
				sort($dArray);
				//convert dates back to n/j/y strings
				for($i=0;$i<count($dArray);$i++){$dArray[$i]=date("n/j/y",$dArray[$i]);}
				//implode and save
				$GLOBALS[$dbField]=implode(", ",$dArray);
			}
		}
		
		//next, alter or discard any values that do not fit the currently selected event type, or that conflict with selected type options
		if(!$GLOBALS['db__type']){$GLOBALS['db__type']=13;}
		$eType=intval($GLOBALS['db__type']);
		#if no startDate was set, make today the startDate - this will be overwritten if needed below
		if(!$GLOBALS['db__startDate']){$GLOBALS['db__startDate']=time();}
		#force startDate to the beginning of its day
		$GLOBALS['db__startDate']=strtotime(date("n/j/y",$GLOBALS['db__startDate']));
		#ONLY force a stopDate for single date events, and force start and stop dates to match for single date events
		if($eType==13 || $eType==1){$GLOBALS['db__stopDate']=$GLOBALS['db__startDate'];}
		#force stopDate to the end of its day
		if($GLOBALS['db__stopDate']){$GLOBALS['db__stopDate']=strtotime(date("n/j/y",$GLOBALS['db__stopDate']))+86399;}
		#if no startTime was set, make now the startTime - this will be overwritten if needed below
		if(!$GLOBALS['db__startTime']){$GLOBALS['db__startTime']=time();}
		#if no stopTime has been set, make stopTime == startTime - this will be overwritten if needed below
		if(!$GLOBALS['db__stopTime']){$GLOBALS['db__stopTime']=$GLOBALS['db__startTime'];}
		
		#clear all events (type 12) and no-time events (13 & 14) has no start or stop time
		if($eType==12 || $eType==13 || $eType==14){
			$GLOBALS['db__startTime']=0;
			$GLOBALS['db__stopTime']=0;
			$GLOBALS['db__noStartTime']=0;
			$GLOBALS['db__noStopTime']=0;
		}
		#single events, specific dates events and clear all events cannot have startDateOnly or exception dates, ALSO there is no repetition data needed for these types
		if($eType==1 || $eType==2 || $eType==11 || $eType==12 || $eType==13 || $eType==14){
			$GLOBALS['db__startDateOnly']=0;
			$GLOBALS['db__checkExceptions']=0;
			$GLOBALS['db__repetitions']=0;
		}
		#single event multi-day MUST have an end time  - force noStopTime value to 0
		#if($eType==2){
		#	$GLOBALS['db__noStopTime']=0;
		#}
		#specific dates events do not have start or stop dates
		if($eType==11){
			$GLOBALS['db__startDate']=0;
			$GLOBALS['db__stopDate']=0;
		}else{
			#conversly, make sure there are no specific dates set if eType!=11
			$GLOBALS['db__specificDates']="";
		}
		#if noStopTime or startDateOnly, make sure there is no ending date or time values
		if(!$GLOBALS['db__stopDate'] || $GLOBALS['db__startDateOnly']==1){$GLOBALS['db__stopDate']=0;$GLOBALS['db__startDateOnly']=1;}
		if(!$GLOBALS['db__stopTime'] || $GLOBALS['db__noStopTime']==1){$GLOBALS['db__stopTime']=0;$GLOBALS['db__noStopTime']=1;}
		#clear exception dates data if db__checkExceptions=0
		if($GLOBALS['db__checkExceptions']==0){$GLOBALS['db__exceptionDates']="";$GLOBALS['db__exceptionsTitle']="";}
		#if $GLOBALS['db__exceptionDates'] is empty, clear db__checkExceptions & db__exceptionsTitle as well
		if($GLOBALS['db__checkExceptions']==1 && $GLOBALS['db__exceptionDates']==""){$GLOBALS['db__checkExceptions']=0; $GLOBALS['db__exceptionsTitle']="";}
		#if we are checking exceptions, exception dates are set, and there is no exceptions title, add a default here
		if($GLOBALS['db__checkExceptions']==1 && $GLOBALS['db__exceptionDates']!="" && $GLOBALS['db__exceptionsTitle']==""){$GLOBALS['db__exceptionsTitle']="No ".$GLOBALS['db__title'];}
		
		#	return array('Single Event : Single Day'=>1,'Single Event : Multi-Day'=>2,'Every Month'=>3,'Every Week'=>4,'Every Other Week'=>5,'Every 1st and 3rd Week'=>6,
		#	'Every 2nd and 4th Week'=>7,'Every Weekend'=>8,'Every Weekday'=>9,'Every Day'=>10,'Specific Dates'=>11,'CLEAR ALL EVENTS'=>12);
			
		$uploadList=array();
		if($showImage){
			$uploadList[]=array('DBcol'=>'libimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>'_image_uploads');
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
		dispOrderProcess(0);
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
	case 'HTMLeditorH': return customRecordEdit($getData); break;
	case 'HTMLeditorW': return customRecordEdit($getData)?customRecordEdit($getData):$editorWidth; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,blockquote"; break;
	#case 'HTMLeditorBtns2':return "link,unlink,|,image,|,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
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
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess, $gridTitle; //standard globals
	global $showLocation, $htmlOnly, $showImage, $showRepeatOpts;#, $showSticky; //panel globals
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
		#removeReorderProcess(0,1);
		#$delCols=array('libimg_1'=>$curPanel);
		$delCols=array();
		removeReorderProcess($delCols,1);
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'assocCats','assoc'=>1,'checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','condCol'=>'group','condVal'=>$curPanel);
		if(@$categorized||$multiCats){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','condCol'=>'group','condVal'=>$curPanel,'dispCol'=>'title','assoc'=>$multiCats?1:0);}
		$returnData[]=array('title'=>'Display Type','type'=>'dbSelect','column'=>'type','selectList'=>accessData('calEventTypes'),'reverseKeyVals'=>1);
		#$returnData[]=array('title'=>'Linked Form','type'=>'dbSelect','column'=>'form','checkTable'=>'_form_setup','checkCol'=>'id','dispCol'=>'title');
		if($showLocation){$returnData[]=array('title'=>'Location','type'=>'dbSelect','column'=>'location');}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		#if($showSticky){$returnData[]=array('title'=>'Sticky Items','type'=>'dbSelect','column'=>'sticky','boolean'=>1);}
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		$returnData[]=array('title'=>'Start Date','type'=>'dbDateSpan','column'=>'startDate','isInt'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		$returnData="startDate";
		#$returnData="id";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Dates<span style="color:#888;font-weight:normal;margin:0px 2px 0px 2px;">|</span><span class="bodyBoldGreen">Times</span><br /><span class="bodySmallRed">(exception dates)</span>'=>0,'Display Type'=>0,/*'Image'=>0,*/
		'Item Title<br /><span class="bodySmallRed">(exception title)</span>'=>0);
		if($showLocation){$headerList['Location']='location';}
		if(!$htmlOnly){$headerList['Action']=0;}
		if($categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
		
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
		if($_SESSION['sitePanels']['pgLink']/* && @!$_SESSION['sitePanels'][$curPanel]['threadOps']['noPermalinks']*/){$headerList['Direct URL']=0;}
		
		#if($showSticky){$headerList['Sticky']='sticky';}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		//setup date values - specific dates, or date ranges
		$dtString="";
		if($row["type"]==12||$row["type"]==13||$row["type"]==14){ //clear all event types (12) AND date-only types (13 & 14) have only dates, no times or exceptions, etc.
			$dtString=prepDateRangeString($row['startDate'],$row['stopDate'],1,0,0);
		}elseif($row["type"]==2){
			$dtString.=date("M j, Y",$row['startDate']).($row['noStartTime']?'':' @ <span class="bodySmallGreen">'.date("g:ia",$row['startTime']).'</span> -');
			$dtString.='<br />'.date("M j, Y",$row['stopDate']).($row['noStopTime']?'':' @ <span class="bodySmallGreen">'.date("g:ia",$row['stopTime']).'</span>');
		}else{
			if($row["type"]==11){
				$dArray=explode(',',$row['specificDates']);
				foreach($dArray as $date){
					$dtString.=($dtString!=""?'<br />':'').prepDateRangeString(strtotime($date),0,1,0,0);
				}
			}else{
				$stopDate=($row["type"]!=11 && $row["type"]!=1 && $row["startDateOnly"]!=1)?$row['stopDate']:0;
				$dtString=prepDateRangeString($row['startDate'],$stopDate,1,0,0);
			}
			//add explanation if this item has no end date - UNLESS it is only a single date event
			if($row["startDateOnly"] && $row['type']!=1){$dtString.=' - (no end date)';}
			//add times
			$dtString.='<div style="border-top:1px solid #ccc;padding-top:3px;margin-top:3px;width:100%;" class="bodySmallGreen">';
			$dtString.=$row['noStartTime']!=1?($row['type']==2?'Begins: ':'').date("g:ia",$row['startTime']):''; 
			$dtString.=$row['noStopTime']!=1?($row['type']==2?($row['noStartTime']!=1?', ':'').'Ends: ':' - ').date("g:ia",$row['stopTime']):'';
			$dtString.="</div>";
			//add exception times
			if($row['checkExceptions'] && $row['exceptionDates']){
				$exString=""; $dArray=explode(',',$row['exceptionDates']);
				foreach($dArray as $date){
					$exString.=($exString!=""?'<br />':'').prepDateRangeString(strtotime($date),0,1,0,0);
				}
				$dtString.='<div style="border-top:1px solid #ccc;padding-top:3px;margin-top:3px;width:100%;" class="bodySmallRed">'.$exString.'</div>';
			}
		}
		//output the completed dates display
		$returnData.=cellDisplay(array('data'=>$dtString,'nobr'=>1,'showNone'=>1,'useGray'=>1));
		
		//type & repetition display
		$type=array_search($row["type"],accessData('calEventTypes'));
		if($showRepeatOpts && strpos('3 4 5 6 7 8 9 10',$row["type"])!==false && $row['repetitions']>0){$type.='<div class="bodySmallBlue" style="margin-top:2px;">(show '.$row['repetitions'].' repetitions)</div>';}
		$returnData.=cellDisplay(array('data'=>$type,'nobr'=>1,'showNone'=>1,'useGray'=>1,'class'=>($type=='CLEAR ALL EVENTS'?'bodySmallRed':'')));
		#$returnData.=filePreviewDisplay($row["libimg_1"],1);
		$title=$row["title"];
		
		if($gridTitle && $row["gridTitle"]){
			$title.='<div style="border-top:1px solid #ccc;padding-top:3px;margin-top:3px;width:100%;" class="bodySmallBlue">'.$row["gridTitle"].'</div>';
		}
		
		if($row['checkExceptions'] && $row['exceptionDates'] && $row["exceptionsTitle"]){
			$title.='<div style="border-top:1px solid #ccc;padding-top:3px;margin-top:3px;width:100%;" class="bodySmallRed">'.$row["exceptionsTitle"].'</div>';
		}
		
		$returnData.=cellDisplay(array('data'=>'<div style="width:160px;">'.$title.'</div>','showNone'=>1,'class'=>'bodySmallBold'));
		if($showLocation){$returnData.=cellDisplay(array('data'=>($row["location"]?'<div style="width:100px;">'.$row["location"].'</div>':''),'showNone'=>1,'useGray'=>1));}
		if(!$htmlOnly){$returnData.=actionDisplay(array('data'=>$row["action"],'showNone'=>1,'useGray'=>1));}
		#$returnData.=hasContentDisplay($row["actionContent"],0);
		#$returnData.=cellDisplay(array('data'=>($formLink?'<div style="width:100px;">'.$formLink.'</div>':''),'showNone'=>1,'useGray'=>1));
		if(@$categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		#$returnData.=assocListDisplay($row["assocCats"],1,array('checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title'));
		if($_SESSION['sitePanels']['pgLink']/* && @!$_SESSION['sitePanels'][$curPanel]['threadOps']['noPermalinks']*/){$returnData.=recordLinkDisplay(1,0);}
		
		#if($showSticky){$returnData.=booleanToggleDisplay(array('DBcol'=>'sticky','bkgd'=>1,'reverse'=>1));}
		
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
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