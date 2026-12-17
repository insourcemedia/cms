<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

$showRecID=$_SESSION['sitePanels'][$curPanel]['showRecID'];

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $contentSetupContainer; //standard globals
	global $showThumbnails, $showDescription, $showInThread, $threadTitle, $showDateRange, $loginReq, $loginReqTitle, $showEncryption, $accessTrack, $useS3; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		if($contentSetupContainer){ob_start();}
		?>
		<input type="hidden" name="db__sourceType" id="db__sourceType" value="upload" />
		<input type="hidden" name="type__sourceType" id="type__sourceType" value="VARCHAR(20)" />
		<input type="hidden" name="db__isMedia" id="db__isMedia" value="0" />
		<input type="hidden" name="type__isMedia" id="type__isMedia" value="TINYINT(1)" />
		<input type="hidden" name="db__rmLocked" id="db__rmLocked" value="<?php print @$row['rmLocked']?1:0; ?>" />
		<input type="hidden" name="type__rmLocked" id="type__rmLocked" value="TINYINT(1)" />
		<input type="hidden" name="db__editLocked" id="db__editLocked" value="<?php print @$row['editLocked']?1:0; ?>" />
		<input type="hidden" name="type__editLocked" id="type__editLocked" value="TINYINT(1)" />
		<input type="hidden" name="db__userUploaded" id="db__userUploaded" value="<?php print @$_SESSION['userProfile']['ref_data']?1:0; ?>" />
		<input type="hidden" name="type__userUploaded" id="type__userUploaded" value="TINYINT(1)" />
        <?php if($accessTrack){ ?>
		<input type="hidden" name="db__accessTrack" id="db__accessTrack" value="<?php print $row['accessTrack']?$row['accessTrack']:0; ?>" />
		<input type="hidden" name="type__accessTrack" id="type__accessTrack" value="INT(10)" />
        <?php } ?>
        
		<input type="hidden" name="db__action" id="db__action" value="file|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
		
		<?php
		//setup standard inputs
		print dbFieldSetup(array('title'=>'File Title','DBcol'=>'title','note'=>'(optional)','width'=>300,'validate'=>0)); //if no title is entered, use the uploaded filename
		if(@$showDescription){print dbTextAreaSetup(array('title'=>'Brief&nbsp;<br />Description:','DBcol'=>'description','width'=>300,'rows'=>4));}
		
		print dbOrderAndCatsSetup();
		
		if($showDateRange){
			print dbDateSelectSetup(array('title'=>'Publish Date','DBcol'=>'startDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1));
			print dbDateSelectSetup(array('title'=>'Remove Date','DBcol'=>'stopDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1));
		}
		
		//include any custom processing if requested
		if(!$contentSetupContainer && @$customProcess){print customRecordEdit($getData);}
		
		print dbFileSetup(array('title'=>'File','DBcol'=>'libfile_1','allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFiles']||!empty($useS3)?1:0,
		'allowRename'=>$_SESSION['sitePanels'][$curPanel]['allowRename'],'fileType'=>'File','encryptOpts'=>$showEncryption&&(accessData('fileEncstr')||$_SESSION['maPswd'])?1:0));
		if($_SESSION['sitePanels'][$curPanel]['emailAlerts']){
			print dbTextAreaSetup(array('title'=>'Email Notifications','note'=>'Enter 1 address per line&nbsp;<br />Recipients will be sent&nbsp;<br />a file download link',
			'DBcol'=>'emailAlerts','cols'=>40,'rows'=>4,'encryptKey'=>accessData('encstr')));
			print dbTextAreaSetup(array('title'=>'Email Message:','note'=>'Optional, and used only&nbsp;<br />if email recipients have&nbsp;<br />been entered above','DBcol'=>'emailMsg','width'=>300,'rows'=>4));
		
		}
		
		if($showThumbnails){
			print dbFileSetup(array('title'=>'Thumbnail'.($row['myimg_src']?'':' &nbsp; <span style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;">(for library &amp; page links - optional)</span>'),'DBcol'=>'myimg_src',
			'allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'uploadFolder'=>'_media_images','allowRename'=>0,'hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFileSelect'],'fileType'=>'Image',
			'trColor'=>'#e3e7ed','trClass'=>'thumb_TR'/*,'trStyle'=>(!$row['sourceType'] || ($row['sourceType']=='upload' && $row['isMedia']==1)?'display:none;':'')*/));
		}
		
		if($showInThread){print dbCheckBoxSetup(array('title'=>'Show in '.($threadTitle?$threadTitle:'Library'),'DBcol'=>'threadShow','checked'=>1));}
		if($loginReq){print dbCheckBoxSetup(array('title'=>$loginReqTitle?$loginReqTitle:'Acct Required','DBcol'=>'loginReq','checked'=>1));}
		#print dbCheckBoxSetup(array('title'=>'Send Email<br />Notification','DBcol'=>'sendEmail','checked'=>1));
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
		$bools=array('approved');
		if($showInThread){$bools[]='threadShow';}
		if($loginReq){$bools[]='loginReq';}
	 	dbCheckboxProcess($bools);
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}		
		
		//if email alert addresses were entered, encrypt them here
		if($GLOBALS['db__emailAlerts']){$GLOBALS['db__emailAlerts']=encryptData(accessData('encstr'),$GLOBALS['db__emailAlerts'],1);}
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		$formats=(@$_SESSION['sitePanels'][$curPanel]['formats']?$_SESSION['sitePanels'][$curPanel]['formats']:$_SESSION['mediaDef']['fileFormats']);
		$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>$formats,'overwriteOK'=>!empty($_SESSION['sitePanels'][$curPanel]['overwriteOK'])?1:0);
		#$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>'all','overwriteOK'=>1);
		if(@$showThumbnails){$uploadList[]=array('DBcol'=>'myimg_src','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'uploadFolder'=>'_file_images','overwriteOK'=>0);}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		//if no title was entered, use the filename
		if(!$GLOBALS['db__title']){$GLOBALS['db__title']=prepFileTitle($GLOBALS['libfile_1__new']['name']?$GLOBALS['libfile_1__new']['name']:$GLOBALS['libfile_1__saved']);}
		
		if($showDateRange){ 
			dbDateProcess(array('DBcol'=>'startDate','isInt'=>1));
			dbDateProcess(array('DBcol'=>'stopDate','isInt'=>1));		
		}
		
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
		//send email notification that this file is available if there are alertEmail addresses available
		if($_SESSION['sitePanels'][$curPanel]['emailAlerts'] && $GLOBALS['db__emailAlerts']){
			$emailList="";
			//prep email list - initially replace any commas in the recipients with new lines, then explode per line
			$emStr=nl2br(str_replace(",","<br />",decryptData(accessData('encstr'),$GLOBALS['db__emailAlerts'])));
			$emailArr=explode("<br />",$emStr);
			foreach($emailArr as $em){$em=trim($em); if($em){$emailList.=($emailList?",":"").$em;}}
			//build and send the email
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' : new file available > '.$GLOBALS['db__title'];
			$GLOBALS['Recipient']=$emailList;
			#$GLOBALS['htmlMsg']=$emContent;
			$GLOBALS['Message']="";
			if($GLOBALS['db__emailMsg']){$GLOBALS['Message'].=$GLOBALS['db__emailMsg']."\n\n------------------\n\n";}
			$GLOBALS['Message'].="A new file from ".$_SERVER['HTTP_HOST']." titled \"".$GLOBALS['db__title']."\" is available for download at the following link:\n\n";
			$GLOBALS['Message'].=prepActionLink($recordID?$recordID:$insertID,"file","hrefAbs","");
			#error_log($GLOBALS['Recipient']);
			#error_log($GLOBALS['Message']);
			//now attempt to deliver the message
			$mRes=sendEmail('generalForm',accessData('liveSite')?0:1);
		}
		
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		if($multiCats){$returnData.=assocProcess(array('category'));} //process multiple category relationships if needed
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	/*//HTML editor options
	case 'HTMLeditorH': return 350; break;
	case 'HTMLeditorW': return 590; break;
	case 'HTMLeditorCSS': return "/_css/content.css"; break;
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
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $showThumbnails, $showDescription, $showInThread, $threadTitle, $showDateRange, $loginReq, $loginReqTitle, $showEncryption, $accessTrack, $showRecID; //panel globals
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
		$delCols=array('libfile_1'=>$curPanel);
		removeReorderProcess($delCols,1,array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		if($showRecID){$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id','exact'=>1,'csv'=>1);}
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Filename','type'=>'dbField','column'=>'libfile_1');
		#if(@$categorized||$multiCats){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>$multiCats?1:0);}
		if($categorized||$multiCats){
			$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','showAll'=>1,
			'assoc'=>$multiCats?1:0,'condCol'=>'group','condVal'=>$curPanel,'checkTableOrderBy'=>'dispOrder','checkTableOrderDir'=>'ASC');
		}
		if($showInThread){$returnData[]=array('title'=>'Show in '.($threadTitle?$threadTitle:'Library'),'type'=>'dbSelect','column'=>'threadShow','boolean'=>1);}
		if($loginReq){$returnData[]=array('title'=>$loginReqTitle?$loginReqTitle:'Account Required','type'=>'dbSelect','column'=>'loginReq','boolean'=>1);}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'defSortBy':
		#$returnData="id";
		$returnData=$showDispOrder?"dispOrder":"id";
	break;
	
	
	case 'defSortDir':
		$returnData=$showDispOrder?"ASC":"DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showRecID){$headerList['ID']='id';}
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		if($showDateRange){$headerList=array_merge($headerList,array('Publish<br />Date'=>'startDate','Remove<br />Date'=>'stopDate'));}
		if($categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
		$headerList['Title']='title';
		if($showDescription){$headerList['Description<br />Available']=0;}
		
		//include thumbnail column if required
		if($showThumbnails){$headerList["Thumbnail"]='';}
		
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
		$headerList=array_merge($headerList,array('File<br /><span class="bodySmallRed">(download)</span>'=>0,'Download URL<br /><span class="bodySmallRed">(public download)</span>'=>0));
		if($accessTrack){$headerList['Download<br />Count']='accessTrack';}
		if($showInThread){$headerList['Show in<br />'.($threadTitle?$threadTitle:'Library')]='threadShow';}
		if($loginReq){$headerList[$loginReqTitle?$loginReqTitle:'Account<br />Required']='loginReq';}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
	
		$isEnc=removeExt($row["libfile_1"],0,1)=='enc'?1:0; //determine whether or not the current file is encrypted
	
		if($showRecID){$returnData.=cellDisplay(array('data'=>$row['id']));}
		if(@$showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if($showDateRange){
			$returnData.=cellDisplay(array('data'=>$row["startDate"]?date("n/j/y",$row["startDate"]):'','showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["stopDate"]?date("n/j/y",$row["stopDate"]):'','showNone'=>1,'useGray'=>1));
		}
		if($categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		$returnData.=cellDisplay(array('data'=>$row["title"].($isEnc?'<div style="padding-top:1px;color:#aa0000;font-weight:normal;">- encrypted -</div>':''),'class'=>'bodySmallBold'));
		if($showDescription){$returnData.=hasContentDisplay($row["description"]);}
		
		if($showThumbnails){
			if($row["myimg_src"]){
				$returnData.=filePreviewDisplay($row["myimg_src"],1);
			}else{
				$returnData.='<td align="center"><span class="bodySmallLiteGray">---</span></td>';
			}
		}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		#$returnData.=cellDisplay(array('data'=>strtoupper(removeExt($row["libfile_1"],0,1)),'class'=>'bodySmallGreen','style'=>'font-weight:bold;','showNone'=>1));
		$returnData.=$isEnc&&!accessData('fileEncstr')&&!$_SESSION['maPswd']?cellDisplay(array('data'=>'<span class="bodySmallLiteGray">no access</span>')):formatsDisplay($row["libfile_1"],0,"",0,1,0,$_SESSION['sitePanels'][$curPanel]['showAllFormats']?0:1); //7-2-23 MGS - ONLY show current DB file by default
		
		//direct access URL
		if($isEnc && !accessData('fileEncstr')){
			$returnData.=cellDisplay(array('data'=>'<span class="bodySmallLiteGray">no access</span>','showNone'=>1,'useGray'=>1));
		}else{
			$dLinkData=recordLinkDisplay(1,0);
			//add a direct add-to-cart link for single option items
			if($row['sourceType']=='upload' && !$row['isMedia'] && $_SESSION['sitePanels'][$curPanel]['showPlainLink']){
				$dirLnk=siteHostURL().'/'.removeExt(basename($row['libfile_1']),1,0,1);
				$dLinkData=str_replace("<!--endCollapseData-->",'<div style="padding:5px 5px 6px 5px;margin-top:8px;background:#f4f3f3;">plain-text download link:<br /><a href="'.
				$dirLnk.'" style="font-weight:normal;">'.$dirLnk.'</a></div>',$dLinkData);
			}
			$returnData.=$dLinkData;
		}
			
		if($accessTrack){
			$returnData.=cellDisplay(array('data'=>strpos($row['action'],'file|')!==false?$row['accessTrack']:'--','showNone'=>1,'useGray'=>1,'class'=>$row['accessTrack']?'bodySmallGreen':''));
		}
		#$urlLink=@$row["libfile_1"]?prepActionLink($row['id'],'file|'.$row['id'].'|'.$curPanel,"hrefAbs"):'';
		#$returnData.=cellDisplay(array('data'=>$urlLink,'isLink'=>1,'openSelf'=>1,'collapsableMenu'=>1));
		#$returnData.=booleanDisplay($row["approved"]);
		if($showInThread){
			if($categorized && !$row['category']){
				$returnData.=cellDisplay(array('data'=>'<span class="bodySmallLiteGray">n/a</span>','class'=>'crosshatchBkgd'));
			}else{
				$returnData.=booleanToggleDisplay(array('DBcol'=>'threadShow','bkgd'=>1,'reverse'=>0));
			}
		}
		if($loginReq){$returnData.=booleanToggleDisplay(array('DBcol'=>'loginReq','bkgd'=>1,'reverse'=>1));}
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