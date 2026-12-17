<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */
//function for popup edit window
$GLOBALS['keepOpen']=1;
$GLOBALS['showAddedRow']=1;
$enewsOnsite=accessData('newsletterShowOnsite'); 
$showDispOrder=$_SESSION['sitePanels'][$curPanel]['showDispOrder']?1:0;

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $showAuthor, $showTicker;
	global $enewsOnsite, $showDispOrder;
	switch($getData){
	
	case 'input':
		ob_start(); 
		
		print dbOrderAndCatsSetup();
		#print dbDateSelectSetup(array('title'=>'Publish Date','DBcol'=>'pubDate','useHour'=>0,'useMin'=>0));
		#print dbFieldSetup(array('title'=>'Record Title','note'=>($showTicker?'(news ticker title)':'(admin only)'),'DBcol'=>'recTitle','width'=>accessData('HTMLnewsletterEditorW')+18,'validate'=>0));
		print dbFieldSetup(array('title'=>'Record Title','note'=>'(admin only)','DBcol'=>'recTitle','width'=>accessData('HTMLnewsletterEditorW')+18,'validate'=>0));
		print dbFieldSetup(array('title'=>'Subject','DBcol'=>'title','width'=>accessData('HTMLnewsletterEditorW')+18,'validate'=>1));
		if($showAuthor){ $defAuthor=1;
			#print dbFieldSetup(array('title'=>'Author','DBcol'=>'author'));
			print dbSelectSetup(array('title'=>'Author','DBcol'=>'author','defSelect'=>$defAuthor?$_SESSION['userProfile']['userName']:'','allowNew'=>1,'selectOneDef'=>1));
		}
		#print dbFileSetup(array('title'=>'Header Image','DBcol'=>'libimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>1,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'image','hideFiles'=>0));
		#$eTemplate=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/_panels/admin/_newsletter_template.php');
		#print dbHTMLeditorSetup(array('title'=>'Content','DBcol'=>'content','defText'=>$eTemplate));
		$htmlEditor=dbActionSelectSetup(array('title'=>'Message'.($showTicker?' ':'&nbsp;<br />').'Content','DBcol'=>'action','defAction'=>'html','htmlOnly'=>1,'showLinkRef'=>1,'templateGroup'=>'enewsletters'));
		//add the CSV uploader if requested
		if($_SESSION['sitePanels']['enewsletters']['csvUpload']){ ob_start(); require($_SERVER['DOCUMENT_ROOT'].'/_panels/admin/_enewsletters_csv_upload.php'); $csvUploadHTML=ob_get_clean();
			$htmlEditor=str_replace('<!--END_ASSET_LINK_INPUTS-->',$csvUploadHTML,$htmlEditor);
		}
		print $htmlEditor;
		print dbTextAreaSetup(array('title'=>'Text&nbsp;Only'.($showTicker?' ':'&nbsp;<br />').'Version:','note'=>'(optional)'/*,'note'=>'(auto generated&nbsp;<br />if left blank)',*/,'DBcol'=>'textOnly','rows'=>5,
		'style'=>'width:'.(accessData('HTMLnewsletterEditorW')+20).'px;','validate'=>0));
		#print dbFileSetup(array('title'=>'PDF Newsletter','DBcol'=>'myfile_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'file'));
		#print dbFieldSetup(array('title'=>'Link Title','DBcol'=>'fileTitle','size'=>50,'validate'=>0,'defText'=>'Download Newsletter'));
		?>
		<!-- add hidden column to capture and hold date of newsletter email blast, NOTE that this column is ONLY populated by an email blast, and not ever touched here-->        
		<?php if(!$recordID){ #setup some initial columns for new records - these are populated or modified once the record is created ?>
            <input type="hidden" name="db__firstSent" id="db__firstSent" value="" />
            <input type="hidden" name="type__firstSent" id="type__firstSent" value="INT" />
            <input type="hidden" name="db__lastSent" id="db__lastSent" value="" />
            <input type="hidden" name="type__lastSent" id="type__lastSent" value="INT" />
            <input type="hidden" name="db__yearSent" id="db__yearSent" value="" />
            <input type="hidden" name="type__yearSent" id="type__yearSent" value="INT" />  
            <input type="hidden" name="db__sends" id="db__sends" value="" />
            <input type="hidden" name="type__sends" id="type__sends" value="TEXT" /> 
            <input type="hidden" name="db__opens" id="db__opens" value="" />
            <input type="hidden" name="type__opens" id="type__opens" value="TEXT" /> 
            <input type="hidden" name="db__forwards" id="db__forwards" value="" />
            <input type="hidden" name="type__forwards" id="type__forwards" value="TEXT" /> 
            <input type="hidden" name="db__fails" id="db__fails" value="" />
            <input type="hidden" name="type__fails" id="type__fails" value="TEXT" />  
            <input type="hidden" name="db__oneTime" id="db__oneTime" value="0" />
            <input type="hidden" name="type__oneTime" id="type__oneTime" value="TINYINT(1)" /> 
		<?php } if($enewsOnsite){ 
			print dbCheckBoxSetup(array('title'=>'Publish'.($showTicker?' ':'&nbsp;<br />').'Onsite','DBcol'=>'approved','checked'=>1,'tdStyle'=>($showTicker?'padding-bottom:10px;':'')));
		}else{ ?>
            <input type="hidden" name="db__approved" id="db__approved" value="1" />
            <input type="hidden" name="type__approved" id="type__approved" value="TINYINT(1)" />
        <?php }
		if($showTicker){
			print dbCheckBoxSetup(array('title'=>'Show in News Ticker','DBcol'=>'tickerShow','checked'=>0,'trClass'=>'barOrange','tdStyle'=>'padding-top:10px;'));
			print dbFieldSetup(array('title'=>'News Ticker Title','note'=>'(optional)','DBcol'=>'tickerTitle','width'=>accessData('HTMLnewsletterEditorW')+18,'validate'=>0,'trClass'=>'barOrangeColor'));
			print dbTextAreaSetup(array('title'=>'News Ticker Text','note'=>'(optional)','DBcol'=>'tickerText','rows'=>3,'width'=>accessData('HTMLnewsletterEditorW')+18,'validate'=>0,'trClass'=>'barOrangeBottom','tdStyle'=>'padding-bottom:12px;'));
		}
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
		//print $GLOBALS['db__topic'];exit;
		
		//process checkboxes
		if($enewsOnsite){dbCheckboxProcess(array('approved'));}
		if($showTicker){dbCheckboxProcess(array('tickerShow'));}
		
		//process HTML editors
	 	#dbHTMLprocess(array('content'));
		
		//process action select
		dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		if($showAuthor){dbSelectProcess(array('DBcol'=>'author'));}
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'msgType'));
		#dbSelectProcess(array('DBcol'=>'recipeCard'));
		
		//save direct lookup URL - dont bother updating any site links as the record ID for this post in the URL controls the direct link, not the post title
		generateLookupURL(1,1);
		
		//process the date variables
		//dbDateProcess(array('DBcol'=>'pubDate'));
		//dbDateProcess(array('DBcol'=>'earlyDeadline'));		
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_1','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>0);
		#$uploadList[]=array('DBcol'=>'myfile_1',/*'createImages'=>'thumb,screen',*/'allowedExt'=>array('PDF'),'overwriteOK'=>0);
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		dispOrderProcess(0);
	break;
	
	
	case "onSubmitJS":
		//include the imgLibSubmit function
		#$returnData.="\nreturn opener.assocProdUpdate('popWin');\n";
	break;
	
	
	//HTML editor options
	case 'HTMLeditorW': return accessData('HTMLnewsletterEditorW'); break;
	case 'HTMLeditorH': return accessData('HTMLnewsletterEditorH'); break;
	case 'HTMLeditorCSS': return accessData('HTMLnewsletterCSS'); break;
	#case 'HTMLeditorBtns1': return accessData('HTMLnewsletterEditorBtns1'); break;
	#case 'HTMLeditorBtns2': return accessData('HTMLnewsletterEditorBtns2'); break;
	#case 'HTMLeditorBtns3': return accessData('HTMLnewsletterEditorBtns3'); break;
		
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

$emTemplates=array();
@$emTemplatesRes=processDB('query',"SELECT * FROM `_page_templates` WHERE `group`='enewsletters'");
while(@$emTemplatesRow=processDB('assoc',$emTemplatesRes)){$emTemplates['_'.$emTemplatesRow['id']]=$emTemplatesRow;}

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $emTemplates, $showAuthor, $showTicker;
	global $enewsOnsite, $showDispOrder;
	switch($getData){
	
	case 'title':
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libimg_1'=>$curPanel),'approved'=>1));
		#@$ftpPath=$_SERVER['HTTP_HOST'].'/_uploads/'.$curPanel.'/_source/';
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libfile_1'=>$curPanel),'approved'=>1));
		#$returnData='<br /><span class="bodyPlain" style="color:rgb(120,120,120);"><em>Image FTP Path</em> &#x203a; <a target="_blank" href="ftp://'.$ftpPath.'">'.$ftpPath.'</a></span>';
		
		
	break;
	
	
	case 'subtitle':
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
	break;
	
	
	case 'pageControls':
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('libimg_1'=>$curPanel);
		removeReorderProcess(0,0);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Subject','type'=>'dbSelect','column'=>'title','selectFilters'=>array('oneTime'=>0));
		if($showAuthor){$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');}
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'yearSent','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'yearSent','type'=>'dbSelect','column'=>'yearSent');
		#$returnData[]=array('title'=>'Published On Site','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1,'emailOnlyOpt'=>0);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		$filterString.="oneTime!='1' ";
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData=$showDispOrder?"dispOrder":"id";
	break;
	
	
	case 'defSortDir':
		$returnData=$showDispOrder?"ASC":"DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		//$headerList=array('Preview'=>0,'Email'=>0,'Title'=>'title','Content Image'=>0,'Tip Included'=>0,'Approved'=>'approved');
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		$headerList=array_merge($headerList,array('<!--Email<br />-->Preview'=>0,'<!--Email<br />-->Send'=>0));
		if($_SESSION['sitePanels'][$curPanel]['pdfSave']){$headerList['Save<br />PDF']=0;}
		if($showAuthor){$headerList['Author']='author';}
		$headerList=array_merge($headerList,array('Title<div style="color:#777;font-weight:normal;">(admin use)</div>'=>0,'Subject'=>0,'Has<br />Content'=>0));
		if($enewsOnsite){$headerList['Direct<br />URL']=0;}
		$headerList=array_merge($headerList,array('First Sent<div style="color:#777;font-weight:normal;margin-top:2px;padding-top:1px;border-top:1px dashed #ccc;">Last Sent</div>'=>0/*,'Last Sent'=>0*/,'Email<br />Stats'=>0/*,'Published<br />On Site'=>0*/));
		if($enewsOnsite){$headerList['Publish<br />Onsite']=0;}
		if($showTicker){$headerList['News<br />Ticker']=0;}
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		//button to preview this newsletter
		#$returnData.=recordLinkDisplay(0,1);
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"]));}
		$lnkData='<a href="/enewsletters/?'.urlencode(base64_encode($row["id"].'|pv')).'" target="_blank"><img src="/_images/shared/icon_preview_norm.png" id="previewBtn_'.$row['id'].'" class="handCursor" 
		onmouseover="imageSwap(\'enter\',\'previewBtn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'previewBtn_'.$row['id'].'\');" /></a>';
		$returnData.=cellDisplay(array('data'=>$lnkData));
		
		//button to email this newsletter
		$lnkData='<a href="JavaScript:goURL('."'/_panels/admin/_enewsletters_send.php?mAct=review&mID=".$row["id"]."','popup','980','".(accessData('HTMLnewsletterEditorH')+310)."','1','1'".');"><img src="/_images/shared/icon_email_norm.png" 
		id="emailBtn_'.$row['id'].'" class="handCursor" onmouseover="imageSwap(\'enter\',\'emailBtn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'emailBtn_'.$row['id'].'\');" /></a>';
		$returnData.=cellDisplay(array('data'=>$lnkData));
		
		//save as PDF
		if($_SESSION['sitePanels'][$curPanel]['pdfSave']){
			$pdfSafe=$row['actionTemplate'] && !$emTemplates['_'.$row['actionTemplate']]['pdfSafe']?0:1;
			if(!$pdfSafe){$pdfLink='n/a';}
			else{$pdfLink='<a href="/enewsletters/?'.urlencode(base64_encode($row["id"].'|pv|pdf')).'" style="text-decoration:none;" target="_self"><img src="/_images/shared/icon_pdf.png" /></a>';}
			$returnData.=cellDisplay(array('data'=>$pdfLink,'class'=>!$pdfSafe?'crosshatchBkgd bodySmallLiteGray':''));
		}
		
		if($showAuthor){$returnData.=cellDisplay(array('data'=>$row["author"],'showNone'=>1,'useGray'=>1));}
		
		$returnData.=cellDisplay(array('data'=>'<div style="max-width:150px;">'.$row["recTitle"].'</div>'));
		$returnData.=cellDisplay(array('data'=>'<div style="max-width:250px;">'.$row["title"].'</div>'/*,'class'=>'bodySmallBold'*/));
		$returnData.=hasContentDisplay($row["actionContent"],0);
		#$returnData.=formatsDisplay($row["myfile_1"],0,"",1,0);
		if($enewsOnsite){$returnData.=recordLinkDisplay(1,0);}
		
		//date sent
		$sent=!$row["firstSent"]?'not sent':date("n/j/y\\<\\b\\r \\/\\>g:i a",$row["firstSent"]);
		$sent.=!$row["lastSent"]?'':'<div style="margin-top:4px;padding-top:3px;border-top:1px dashed #ccc;color:#777;">'.date("n/j/y\\<\\b\\r \\/\\>g:i a",$row["lastSent"]).'</div>';
		
		$returnData.=cellDisplay(array('data'=>$sent,'align'=>'center','style'=>'white-space:nowrap;','class'=>!$row["firstSent"]?'bodySmallWarning':'bodySmallBlue'));
		#$returnData.=cellDisplay(array('data'=>!$row["firstSent"]?'not sent':date("n/j/y\\<\\b\\r \\/\\>g:i a",$row["firstSent"]),'align'=>'center','style'=>'white-space:nowrap;','class'=>!$row["firstSent"]?'bodySmallWarning':'bodySmallBlue'));
		#$returnData.=cellDisplay(array('data'=>!$row["lastSent"]?'--':date("n/j/y\\<\\b\\r \\/\\>g:i a",$row["lastSent"]),'align'=>'center','style'=>'white-space:nowrap;','class'=>!$row["lastSent"]?'bodySmallLiteGray':'bodySmallBlue'));
		
		$stats="--";
		if($row["firstSent"]/*&&!$row["oneTime"]*/){
			$sends=$row["sends"]?explode(',',$row["sends"]):array();
			$opens=$row["opens"]?explode(',',$row["opens"]):array();
			$forwards=$row["forwards"]?explode(',',$row["forwards"]):array();
			$fails=$row["fails"]?explode(',',$row["fails"]):array();
			$stats='<div class="bodySmallDarkOrange">sends: '.count($sends).'</div><div class="bodySmallGreen">opens: '.count($opens).'</div>';
			$stats.='<div class="bodySmallGreen">forwards: '.count($forwards).'</div><div class="bodySmallRed">fails: '.count($fails).'</div>';
			$stats.='<a href="javascript:top.goURL(\'/_panels/admin/_enewsletters_stats.php?tbl='.$curPanel.'&rID='.$row['id'].'\',\'popup\',300,200,1,1);" 
			class="bodySmallHot" style="display:block;margin-top:4px;padding-top:3px;border-top:1px dashed #ccc;font-weight:normal;">show details</a>';
		}
		$returnData.=cellDisplay(array('data'=>'<div style="padding:0px 3px 0px 3px;">'.$stats.'</div>','align'=>$stats=='--'?'center':'left','style'=>'white-space:nowrap;','class'=>$stats=='--'?'bodySmallLiteGray':''));
		
		if($enewsOnsite){$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));}
		if($showTicker){$returnData.=booleanToggleDisplay(array('DBcol'=>'tickerShow','bkgd'=>1,'reverse'=>0));}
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