<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$showProdAssoc=accessData('estoreActive')&&$_SESSION['sitePanels'][$curPanel]['showProdAssoc']?1:0;
$shortTitle=$_SESSION['sitePanels'][$curPanel]['shortTitle'];
$summaryTitle=$_SESSION['sitePanels'][$curPanel]['summaryTitle']; $summaryTitle=$summaryTitle?$summaryTitle:'Summary';
$fullTitle=$_SESSION['sitePanels'][$curPanel]['fullTitle']; $fullTitle=$fullTitle?$fullTitle:'Full Content';
$authorTitle=$_SESSION['sitePanels'][$curPanel]['authorTitle']; $authorTitle=$authorTitle?$authorTitle:'Author';
$authorEmailTitle=$_SESSION['sitePanels'][$curPanel]['authorEmailTitle']; $authorEmailTitle=$authorEmailTitle?$authorEmailTitle:'Author Email';
$authorOneLine=$_SESSION['sitePanels'][$curPanel]['authorOneLine']; 
$imageTitle=$_SESSION['sitePanels'][$curPanel]['imageTitle']; $imageTitle=$imageTitle?$imageTitle:'Image';
$hideFullContent=$_SESSION['sitePanels'][$curPanel]['hideFullContent'];
$showFullContent=$_SESSION['sitePanels'][$curPanel]['showFullContent'];
$showBioAssoc=$_SESSION['sitePanels'][$curPanel]['showBioAssoc']?1:0;
$showFileUpload=$_SESSION['sitePanels'][$curPanel]['showFileUpload']?1:0;
$hideNotes=$_SESSION['sitePanels'][$curPanel]['hideTextNotes'];
$useDateSelect=$_SESSION['sitePanels'][$curPanel]['useDateSelect']?1:0;

$showApproved=$_SESSION['sitePanels'][$curPanel]['noApproved']?0:1;
$showAuthorPhone=$_SESSION['sitePanels'][$curPanel]['showPhone']?1:0;
$authorPhoneTitle=$_SESSION['sitePanels'][$curPanel]['phoneTitle']?$_SESSION['sitePanels'][$curPanel]['phoneTitle']:'Phone';
	
$inputWidth=$_SESSION['sitePanels'][$curPanel]['inputWidth']?$_SESSION['sitePanels'][$curPanel]['inputWidth']:($hideFullContent?350:accessData('HTMLeditorW')+18);
$subInputWidth=$hideFullContent?$inputWidth:round($inputWidth/2);
		
//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $descOrder, $showInThread, $contentSetupContainer; //standard globals
	global $showImage, $showTicker, $showPgSelect, $showSummary, $showAuthor, $authorOneLine, $showAuthorEmail, $showDate, $showProdAssoc, $summaryTitle, $showFullContent, $useDateSelect,
	$showMultiImage, $authorTitle, $imageTitle, $hideFullContent, $showBioAssoc, $showFileUpload, $shortTitle, $hideNotes, $inputWidth, $subInputWidth, $authorEmailTitle, $showApproved, $fullTitle, $showAuthorPhone, $authorPhoneTitle; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		if($contentSetupContainer){ob_start();}
		?>
		<!--BEGIN CUSTOM CONTENT-->
		<input type="hidden" name="db__action" id="db__action" value="html|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
		<?php
		print dbOrderAndCatsSetup(array('descOrder'=>$descOrder));
		
		#print dbFieldSetup(array('title'=>'Email Address','DBcol'=>'email','size'=>60));
		if($showDate){
         if($useDateSelect){print dbDateSelectSetup(array('title'=>'Submit Date','DBcol'=>'date','useHour'=>0,'useMin'=>0,'hideDay'=>0,'hideMonth'=>0,'hideYear'=>0,'isInt'=>1,'allowNoDate'=>0));}
         else{print dbDatePickerSetup(array('title'=>'Submit Date','DBcol'=>'date','useHour'=>0,'useMin'=>0,'hideDay'=>0,'hideMonth'=>0,'hideYear'=>0,'isInt'=>1,'allowNoDate'=>0,'showDef'=>0));}
      }
		if($showAuthor){
			if($authorOneLine){
				print dbFieldSetup(array('title'=>$authorTitle,'DBcol'=>'credit','width'=>$subInputWidth));
			}else{
				print dbTextAreaSetup(array('title'=>$authorTitle,'DBcol'=>'credit','rows'=>3,'width'=>$subInputWidth));
			}
			if($showAuthorEmail){print dbFieldSetup(array('title'=>$authorEmailTitle,'DBcol'=>'eAdd','width'=>$subInputWidth,'encryptKey'=>accessData('encstr')));}
			if($showAuthorPhone){print dbFieldSetup(array('title'=>$authorPhoneTitle,'DBcol'=>'phone','width'=>$subInputWidth));}
		}
		if($shortTitle){
			print dbFieldSetup(array('title'=>$shortTitle,'note'=>'','DBcol'=>'shortTitle','width'=>$subInputWidth,'validate'=>0));
		}
		if($showSummary){
			if($_SESSION['sitePanels'][$curPanel]['summaryOneLine']){
				print dbFieldSetup(array('title'=>$summaryTitle,'note'=>$hideNotes?'':'displayed in&nbsp;<br />page callouts','DBcol'=>'title','width'=>$inputWidth,'validate'=>0));
			}elseif($_SESSION['sitePanels'][$curPanel]['summaryHTML']){
				print dbHTMLeditorSetup(array('title'=>$summaryTitle,'note'=>$hideNotes?'':'displayed in&nbsp;<br />page callouts','DBcol'=>'title','defText'=>'<p></p>'));
			}else{
				print dbTextAreaSetup(array('title'=>$summaryTitle,'note'=>$hideNotes?'':'displayed in&nbsp;<br />page callouts','DBcol'=>'title','rows'=>$hideFullContent?10:3,'width'=>$inputWidth,'validate'=>0));
			}
		}
		if(!$hideFullContent){
			print dbHTMLeditorSetup(array('title'=>$fullTitle,'note'=>$hideNotes||!$showSummary?'':'displayed on&nbsp;<br />testimonials pg','DBcol'=>'actionContent','defText'=>'<p></p>'));
		}
		if($showImage){print dbFileSetup(array('title'=>$imageTitle.' <span style="font-weight:normal;">(optional)</span>','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,
		'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image','hideFiles'=>1,'allowDownload'=>1,'cropSelect'=>$_SESSION['sitePanels'][$curPanel]['imageCropSelect']));}
		if($showFileUpload){
			print dbFileSetup(array('title'=>'PDF File <span style="font-weight:normal;">(optional)</span>','DBcol'=>'myfile_1','allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'hideFiles'=>0,
			'allowRename'=>$_SESSION['sitePanels'][$curPanel]['allowRename'],'fileType'=>'File'/*,'encryptOpts'=>$showEncryption&&(accessData('fileEncstr')||$_SESSION['maPswd'])?1:0*/));
		}
		if($showMultiImage){
			$route='setup'; $gInputsTitle="Images"; $gBtnTitle="Image"; $gUploadFolder=$curPanel; $gMultiUploadOK=1;
			include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_gallery_input.php");
			print dbFieldSetup(array('title'=>'Image Gallery Title','note'=>'if images available','DBcol'=>'galleryTitle','width'=>$subInputWidth));
			#print dbFieldSetup(array('title'=>'Gallery Overlay Title','DBcol'=>'overlayTitle','width'=>$subInputWidth));
		}
		#print dbAssocIframeSetup(array('title'=>'Display on&nbsp;<br />Page Sidebars','DBcol'=>'assocPages','height'=>203,'width'=>300,
		#'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=assocPages&checkTable=_page_setup&itemCol=id&dispCol=title&hideItem=1&selectAll=1&condLike=1&condNot=1&condVal=page|&condCol=action'.($recordID?'&recordID='.$recordID:'')));
		if($showPgSelect){
			print dbAssocIframeSetup(array('title'=>'Display on&nbsp;<br />Pages','DBcol'=>'assocPages','height'=>138,'width'=>$inputWidth,
			'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=assocPages&checkTable=_page_setup&itemCol=id&dispCol=title&hideItem=1&selectAll=1'.
			'&condString=(`action` LIKE \'html|%\' OR `action` LIKE \'mixed|%\' OR `action` LIKE \'alias|%\' OR `action` LIKE \'preset|%\')&orderBy=pageOrder&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
		}
		if($showProdAssoc){
			print dbAssocIframeSetup(array('title'=>'Product Page&nbsp;<br />Display','note'=>'','DBcol'=>'assocProds','height'=>138,'width'=>$inputWidth,
			'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=assocProds&checkTable=_estore_items&itemCol=id&dispCol=title&hideItem=1&selectAll=1&orderBy=title&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
		}
		if($showBioAssoc){
			print dbSelectSetup(array('title'=>'Associated&nbsp;<br />Staff Bio','note'=>'','DBcol'=>'assocBio','selectList'=>'otherDBcol','selectOneDef'=>1,'selectOneDefTitle'=>'No Bio Selected',
			'otherDB'=>'bios','otherDBcol'=>'id','otherDBdisp'=>array('firstName','lastName'),'orderBy'=>'firstName','orderDir'=>'ASC','trClass'=>''));
		}
		
		//include any custom processing if requested
		if(!$contentSetupContainer && @$customProcess){print customRecordEdit($getData);}
		
		if($showInThread){print dbCheckBoxSetup(array('title'=>'Testimonials&nbsp;<br />Page Display','DBcol'=>'threadShow','checked'=>1));}
		#print dbCheckBoxSetup(array('title'=>'Show in Callouts','DBcol'=>'sidebar','checked'=>1));
		if($showApproved){print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));}
		#if($_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']){print dbCommentModSetup(array('height'=>300));}
		
		if($contentSetupContainer){
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'CONTENT SETUP','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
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
		if($showApproved){dbCheckboxProcess(array('approved'));}
		if($showInThread){dbCheckboxProcess(array('threadShow'));}
		
		//process HTML editors
	 	if(!$hideFullContent){dbHTMLprocess(array('actionContent'));}
		
		if($_SESSION['sitePanels'][$curPanel]['summaryHTML']){dbHTMLprocess(array('title'));}
		
		//encrypt email address - also force it to all lowercase
		if(@$GLOBALS['db__eAdd']){$GLOBALS['db__eAdd']=encryptData(accessData('encstr'),strtolower($GLOBALS['db__eAdd']),1);}
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}	
		
		//process gallery images if applicable
		if($showMultiImage){
			$processRes=galleryProcess($curPanel); if($processRes!=1){$processOK=0; $showMsg=$processRes[1];}
		}	
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'placement'));
		
		//process the date variables
		if($showDate){
         if($useDateSelect){dbDateProcess(array('DBcol'=>'date','isInt'=>1));}
		   else{dbDatePickerProcess(array('DBcol'=>'date','isInt'=>1));}
      }
		
		//now do image uploads
		$uploadList=array();
		if($showImage){$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);}
		if($showFileUpload){$uploadList[]=array('DBcol'=>'myfile_1','createImages'=>'','allowedExt'=>$_SESSION['mediaDef']['fileFormats'],'overwriteOK'=>0);}
		#$uploadList[]=array('DBcol'=>'myimg_home','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG','JPEG','GIF'),'overwriteOK'=>0);
		//if zero is returned, there was some error and we quit the sequence here, showMsg will have been updated by the dbImageProcess function
		foreach($uploadList as $curUpload){if(!dbFileProcess($curUpload)){$processOK=0; break;}}
			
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
		//include the associations capture function
		if($showPgSelect){$returnData.=assocProcess(array('assocPages'));}
		if($showProdAssoc){$returnData.=assocProcess(array('assocProds'));}
		if($multiCats){$returnData.=assocProcess(array('category'));} //process multiple category relationships if needed
		//since we have multiple assocs to update - remove the 'return' strings from them, so that they all execute
		if($showPgSelect && $showProdAssoc){$returnData=str_replace("return","",$returnData)."\nreturn true;\n";}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	case 'HTMLeditorH':
	case 'HTMLeditorW': return $customProcess?customRecordEdit($getData):0; break;
	/*case 'HTMLeditorCSS': return "/_css/input.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns2':return "bullist,numlist,|,outdent,indent,blockquote,|,link,unlink,|,cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	case 'HTMLeditorBtns3':return ""; break;
	case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;*/
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess, $showInThread; //standard globals
	global $showImage, $showTicker, $showPgSelect, $showSummary, $showAuthor, $showDate, $showProdAssoc, $summaryTitle, $authorTitle, $showFullContent, $useDateSelect,
	$showMultiImage, $imageTitle, $hideFullContent, $showBioAssoc, $showFileUpload, $shortTitle, $showAuthorEmail, $authorEmailTitle, $showApproved, $fullTitle, $showAuthorPhone, $authorPhoneTitle; //panel globals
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
		if($showMultiImage){
			global $result;
			@processDB('seek',$result,0);
			while(@$row=processDB('assoc',$result)){
				if($row["galleryData"]){
					$gallery=unserialize($row["galleryData"],['allowed_classes'=>false]);
					foreach($gallery as $item){
						if(@$item['image']){
							//if any other gallery in the current data table also references the current image, DO NOT remove the image from the server
							#error_log("SELECT * FROM `".$curPanel."` WHERE `galleryData` LIKE '%:\"".$item['image']."\";%' AND `id`!='".$row["id"]."'");
							@$shareCk=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `galleryData` LIKE '%:\"".$item['image']."\";%' AND `id`!='".$row["id"]."'");
							if(processDB('rowCt',$shareCk)==0){removeFiles('fileSearch',$item['image'],'estore_images',1);/*error_log('remove gallery image: '.$item['image']);}else{error_log('dont remove gallery image: '.$item['image']);*/}
							//if(@$item['thumb']){removeFiles('fileSearch',$item['thumb'],'estore_images',1);}
						}
					}
				}
			}
		}
		//code here to run when records are being deleted
		$delCols=array(/*'myimg_1'=>$curPanel,'myimg_home'=>$curPanel*/);
		removeReorderProcess($delCols,1,array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		#$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'firstName');
		#$returnData[]=array('title'=>'Last Name','type'=>'dbField','column'=>'lastName');
		#$returnData[]=array('title'=>'Order ID','type'=>'dbSelect','column'=>'orderID');
		if(@$categorized||$multiCats){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>$multiCats?1:0);}
		if($showAuthor){$returnData[]=array('title'=>'Credit','type'=>'dbField','column'=>'credit');}
		if($showAuthorEmail){$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));}
		if($showAuthorPhone){$returnData[]=array('title'=>'Phone','type'=>'dbField','column'=>'phone');}
		
      #$returnData[]=array('title'=>'Display Homepage','type'=>'dbSelect','column'=>'homepage','boolean'=>1);
		#$returnData[]=array('title'=>'Placement','type'=>'dbSelect','column'=>'placement');
		#$returnData[]=array('title'=>'Display Area','type'=>'dbField','column'=>'assocAreas');
		#$returnData[]=array('title'=>'Sidebar','type'=>'dbSelect','column'=>'sidebar','boolean'=>1);
		if($showInThread){$returnData[]=array('title'=>'Show in '.($threadTitle?$threadTitle:'Library'),'type'=>'dbSelect','column'=>'threadShow','boolean'=>1);}
		if($showApproved){$returnData[]=array('title'=>'Publish','type'=>'dbSelect','column'=>'approved','boolean'=>1);}
		#$returnData[]=array('title'=>'Event Date','type'=>'dbDateSpan','column'=>'eventDate');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		if($showPgSelect){
			$returnData[]=array('title'=>'Display Pages','type'=>'dbSelect','column'=>'assocPages','assoc'=>1,'checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title'/*,'condCol'=>'action','condVal'=>'html|_page_setup'*/,'sort'=>1);
		}
		if($showProdAssoc){
			$returnData[]=array('title'=>'Product Page&nbsp;&nbsp;<br>Testimonials','type'=>'dbSelect','column'=>'assocProds','assoc'=>1,'checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title'/*,'condCol'=>'action','condVal'=>'html|_page_setup'*/,'sort'=>1);
		}
		if($showBioAssoc){
			$returnData[]=array('title'=>'Bio Testimonials','type'=>'dbSelect','column'=>'assocBio','checkTable'=>'bios','checkCol'=>'id','dispCol'=>'firstName','sort'=>1);
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		#$returnData[]=array('title'=>'Sidebar Pages','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'title','column'=>'assocPages','checkTable'=>'_page_setup');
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
      $ord=array();
      if($showDispOrder){$ord[]="`dispOrder` ASC";}
      if($showDate){$ord[]="`date` DESC";}
      $ord[]="`id` DESC";
		$returnData=implode(',',$ord);
	break;
	
	
	case 'defSortDir':
		#$returnData=$showDispOrder?"ASC":"DESC";
	break;


	case 'header':
		//headerList=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList=array('Display<br />Order'=>'dispOrder');}
		if($categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
		if($showPgSelect){$headerList['Display<br />Pages']=0;}
		if($showDate){$headerList['Submit<br />Date']='date';}
		if($showAuthor){$headerList[$authorTitle/*.($showAuthorEmail?'<div style="margin-top:3px;padding-top:3px;border-top:1px solid #ccc;font-weight:normal;">'.$authorEmailTitle.'</div>':'')*/]='credit';}
      if($showAuthorPhone){$headerList[$authorPhoneTitle]='phone';}
		if($shortTitle){$headerList[$shortTitle]='shortTitle';}
		if($showSummary){$headerList[$summaryTitle]='title';}
		if($showFullContent){$headerList['Content']='actionContent';}
		elseif(!$hideFullContent){$headerList['Has '.($fullTitle?str_replace(' ','<br />',$fullTitle):'Full<br />Content')]='actionContent';}
		if($showImage){$headerList[$imageTitle]=0;}
		if($showFileUpload){$headerList['PDF<!--<br />Uploaded-->']=0;}
		if($showMultiImage){$headerList['Images']=0;}
		if($showProdAssoc){$headerList['Product<br />Pages']=0;}
		if($showBioAssoc){$headerList['Associated<br />Staff Bio']=0;}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		#if($_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']){$headerList['Comments']=0;}
		#if(@!$_SESSION['sitePanels'][$curPanel]['noPermalinks']){$headerList['Direct URL']=0;}
		if($showInThread){$headerList['Testimonials<br />Page Display']='threadShow';}
		if($showApproved){$headerList['Published']='approved';}
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if($categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		if($showPgSelect){$returnData.=assocListDisplay($row["assocPages"],1,array('collapsableMenu'=>0,'checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title'));}
		if($showDate){$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'--','nobr'=>1));}
		if($showAuthor){
			$eAdd=$showAuthorEmail&&$row['eAdd']?decryptData(accessData('encstr'),$row["eAdd"]):'';
			$aTxt=($row["credit"]?'<div style="max-width:'.($eAdd?2:1).'50px;">'.$row["credit"].'</div>':'').
			($eAdd?'<div style="max-width:'.($eAdd?2:1).'50px;border-top:1px solid #ccc;margin-top:4px;padding-top:3px;"><a href="mailto:'.$eAdd.'" class="bodySmallHot" style="font-weight:normal;">'.$eAdd.'</a></div>':'');
			$returnData.=cellDisplay(array('data'=>$aTxt,'showNone'=>1,'useGray'=>1));
		}
		if($showAuthorPhone){$returnData.=cellDisplay(array('data'=>$row["phone"],'showNone'=>0,'useGray'=>1));}
		#$returnData.=cellDisplay(array('data'=>$row["title"],'showNone'=>1,'useGray'=>1));
		if($shortTitle){$returnData.=cellDisplay(array('data'=>($row["shortTitle"]?'<div style="max-width:250px;">'.$row["shortTitle"].'</div>':''),'showNone'=>1,'useGray'=>1));}
		if($showSummary){$returnData.=cellDisplay(array('data'=>($row["title"]?'<div style="max-width:250px;">'.$row["title"].'</div>':''),'showNone'=>1,'useGray'=>1,'align'=>$row["title"]?'left':'center'));}
		#$returnData.=hasContentDisplay($row["caption"],0);
		#$returnData.=cellDisplay(array('data'=>nl2br($row["credit"])));
		if($showFullContent){$returnData.=cellDisplay(array('data'=>$row["actionContent"],'showNone'=>1,'useGray'=>1,'align'=>'left','style'=>'max-width:300px;'));}
		elseif(!$hideFullContent){$returnData.=hasContentDisplay($row["actionContent"],0);}
		#$returnData.=cellDisplay(array('data'=>$row["firstName"].' '.$row["lastName"],'class'=>'bodySmallBold','nobr'=>0));
		#$returnData.=hasContentDisplay($row["content"],0);
		if($showImage){$returnData.=filePreviewDisplay($row["myimg_1"],1);}
		if($showFileUpload){$returnData.=filePreviewDisplay($row["myfile_1"],1);}
		if($showMultiImage){
			if($row['galleryData']){
				$gallery=unserialize($row['galleryData'],['allowed_classes'=>false]);
				foreach($gallery as $item){if(@$item['image']){$firstImg=$item['image'];break;}}
				$returnData.=filePreviewDisplay($firstImg,1,array('caption'=>'1 of '.(count($gallery))));
			}else{
				$returnData.=cellDisplay(array('data'=>'','showNone'=>1,'useGray'=>1));
			}
		}
		if($showProdAssoc){
			$returnData.=assocListDisplay($row["assocProds"],1,array('collapsableMenu'=>1,'checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title'));
		}
		if($showBioAssoc){
			$prod=""; if($row['assocBio']){$pRow=processDB('queryAssoc',("SELECT `firstName`,`lastName` FROM `bios` WHERE `id`='".$row['assocBio']."'")); $bio=$pRow['firstName'].' '.$pRow['lastName'];}
			$returnData.=cellDisplay(array('data'=>$bio,'showNone'=>1,'useGray'=>1,'class'=>$row['assocBio']?'bodySmallBlue':''));
		}
		#comments status display
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		#if($_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']){$returnData.=commentsDisplay();}
		#directy link display
		#if(@!$_SESSION['sitePanels'][$curPanel]['noPermalinks']){$returnData.=recordLinkDisplay(1,0);}
		#$returnData.=booleanToggleDisplay(array('DBcol'=>'sidebar','bkgd'=>0,'reverse'=>0));
		if($showInThread){$returnData.=booleanToggleDisplay(array('DBcol'=>'threadShow','bkgd'=>1,'reverse'=>0));}
		if($showApproved){$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));}
		#$returnData.=booleanDisplay($row["homepage"]);
		#$returnData.=filePreviewDisplay($row["myimg_home"],0);
		#$returnData.='<td align="center" >'.$row["dispOrder"].'&nbsp;</td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["pubDate"])).'</nobr></td>';
		#$returnData.='<td align="center">'.$row["position"].'&nbsp;</td>';
		#$returnData.='<td align="center">'.$row["startDate"].'&nbsp;</td>';
		#$returnData.='<td align="center">'.convertToHTML($row["description"]).'&nbsp;</td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["eventDate"])).'</nobr></td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["archiveDate"])).'</nobr></td>';
		#$returnData.='<td align="center">'.$row["author"].'&nbsp;</td>';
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