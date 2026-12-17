<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */
//function for popup edit window
$GLOBALS['keepOpen']=1;
$GLOBALS['showAddedRow']=1;
$autoOptOut=$_SESSION['sitePanels'][$curPanel]['autoOptOut'];
$showImage=$_SESSION['sitePanels'][$curPanel]['showImage'];

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $showAuthor, $showTicker, $showImage;
	global $autoOptOut;
	switch($getData){
	
	case 'input':
		ob_start(); 
		#print dbOrderAndCatsSetup();
		#print dbDateSelectSetup(array('title'=>'Publish Date','DBcol'=>'pubDate','useHour'=>0,'useMin'=>0));
		?>
		<tr><td colspan="2"><div style="margin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;line-height:1.4em;">
		NOTE: Messages segments have a 160 character limit including line breaks.<br />Exceeding this limit will incur an additional delivery fee per 160 characters.
		</div></td></tr>
		<tr>
		<?php
		print dbFieldSetup(array('title'=>'Admin Title','note'=>'','DBcol'=>'title','width'=>'350','validate'=>0));
		print dbTextAreaSetup(array('title'=>'Message','note'=>'','DBcol'=>'message','rows'=>10,'width'=>'350','validate'=>1,'isHTML'=>1));
		if($autoOptOut){print dbCheckBoxSetup(array('title'=>'Auto Opt-Out','notePostInput'=>'auto append "Reply STOP to opt out" (adds 23 characters)','DBcol'=>'autoOptOut','checked'=>0));}
		
		if($showImage){
			print dbFileSetup(array('title'=>'Image','note'=>'optional','DBcol'=>'libimg_1','allowUpload'=>1,'allowRemove'=>1,'caption'=>'','size'=>35,
			'closed'=>0,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image','hideFiles'=>0,'uploadFolder'=>$curPanel));
		}

		?>
		<!-- add hidden column to capture and hold date of newsletter email blast, NOTE that this column is ONLY populated by an email blast, and not ever touched here-->        
		<?php if(!$recordID){ #setup some initial columns for new records - these are populated or modified once the record is created ?>
            <input type="hidden" name="db__firstSent" id="db__firstSent" value="" />
            <input type="hidden" name="type__firstSent" id="type__firstSent" value="INT" />
            <input type="hidden" name="db__lastSent" id="db__lastSent" value="" />
            <input type="hidden" name="type__lastSent" id="type__lastSent" value="INT" />
            <!--<input type="hidden" name="db__recipients" id="db__recipients" value="" />
            <input type="hidden" name="type__recipients" id="type__recipients" value="TEXT" />-->
            <input type="hidden" name="db__sent" id="db__sent" value="" />
            <input type="hidden" name="type__sent" id="type__sent" value="TEXT" />
            <input type="hidden" name="db__failed" id="db__failed" value="" />
            <input type="hidden" name="type__failed" id="type__failed" value="TEXT" /> 
		<?php }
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
		dbCheckboxProcess(array('autoOptOut'));
		
		//process HTML editors
	 	#dbHTMLprocess(array('content'));
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		#if($showAuthor){dbSelectProcess(array('DBcol'=>'author'));}
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'msgType'));
		#dbSelectProcess(array('DBcol'=>'recipeCard'));
		
		//save direct lookup URL - dont bother updating any site links as the record ID for this post in the URL controls the direct link, not the post title
		#generateLookupURL(1,1);
		
		//process the date variables
		//dbDateProcess(array('DBcol'=>'pubDate'));
		//dbDateProcess(array('DBcol'=>'earlyDeadline'));		
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		if($showImage){
			$uploadList=array();
			$uploadList[]=array('DBcol'=>'libimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>$imgDir);
			//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
			$processOK=dbFileProcessSetup($uploadList);
		}

		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_1','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>0);
		#$uploadList[]=array('DBcol'=>'myfile_1',/*'createImages'=>'thumb,screen',*/'allowedExt'=>array('PDF'),'overwriteOK'=>0);
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		#$processOK=dbFileProcessSetup($uploadList);
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		#dispOrderProcess(0);
	break;
	
	
	case "onSubmitJS":
		//include the imgLibSubmit function
		#$returnData.="\nreturn opener.assocProdUpdate('popWin');\n";
	break;
	
	
	//HTML editor options
	#case 'HTMLeditorW': return accessData('HTMLnewsletterEditorW'); break;
	#case 'HTMLeditorH': return accessData('HTMLnewsletterEditorH'); break;
	#case 'HTMLeditorCSS': return accessData('HTMLnewsletterCSS'); break;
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

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $emTemplates, $showAuthor, $showTicker, $showImage;
	global $autoOptOut;
	switch($getData){
	
	case 'title':
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libimg_1'=>$curPanel),'approved'=>1));
		#@$ftpPath=$_SERVER['HTTP_HOST'].'/_uploads/'.$curPanel.'/_source/';
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libfile_1'=>$curPanel),'approved'=>1));
		#$returnData='<br /><span class="bodyPlain" style="color:rgb(120,120,120);"><em>Image FTP Path</em> &#x203a; <a target="_blank" href="ftp://'.$ftpPath.'">'.$ftpPath.'</a></span>';
	break;
	
	
	case 'subtitle':
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
	break;
	
	
	case 'pageControls':
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('libimg_1'=>$curPanel);
		#removeReorderProcess(0,0);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title'/*,'selectFilters'=>array('oneTime'=>0)*/);
		$returnData[]=array('title'=>'First Sent','type'=>'dbDateSpan','column'=>'firstSent','isInt'=>1);
		$returnData[]=array('title'=>'Last Sent','type'=>'dbDateSpan','column'=>'lastSent','isInt'=>1);
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'yearSent','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'yearSent','type'=>'dbSelect','column'=>'yearSent');
		if($autoOptOut){$returnData[]=array('title'=>'Auto Opt-Out','type'=>'dbSelect','column'=>'autoOptOut','boolean'=>1);}
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
		#$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1,'emailOnlyOpt'=>0);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="oneTime!='1' ";
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData="id";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerList=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Send'=>0,'Admin Title'=>'title','Message'=>0);
		if($showImage){$headerList['Image']=0;}
		$headerList=array_merge($headerList,array('First Sent<div style="color:#777;font-weight:normal;margin-top:2px;padding-top:1px;border-top:1px dashed #ccc;">Last Sent</div>'=>0,'Msg<br />Stats'=>0));
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		//message send window
		$lnkData='<a href="javascript:top.goURL('."'/_panels/admin/_text_messages_send.php?mAct=review&mID=".$row["id"]."','popup','500','750','1','1'".');"><img src="/_images/shared/icon_email_norm.png" 
		id="sendBtn_'.$row['id'].'" class="handCursor" onmouseover="imageSwap(\'enter\',\'sendBtn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'sendBtn_'.$row['id'].'\');" /></a>';
		$returnData.=cellDisplay(array('data'=>$lnkData));
		
		//content
		$returnData.=cellDisplay(array('data'=>'<div style="max-width:300px;">'.$row["title"].'</div>'/*,'class'=>'bodySmallBold'*/));
		$returnData.=cellDisplay(array('data'=>nl2br($row["message"].($autoOptOut&&$row['autoOptOut']?"\n\n".$autoOptOut:'')),'style'=>'width:300px;','align'=>'left'/*,'class'=>'bodySmallBold'*/));
		if($showImage){$returnData.=filePreviewDisplay($row["libimg_1"],1);}

		//date sent
		$sent=!$row["firstSent"]?'not sent':date("n/j/y\\<\\b\\r \\/\\>g:i a",$row["firstSent"]);
		$sent.=!$row["lastSent"]?'':'<div style="margin-top:4px;padding-top:3px;border-top:1px dashed #ccc;color:#777;">'.date("n/j/y\\<\\b\\r \\/\\>g:i a",$row["lastSent"]).'</div>';
		$returnData.=cellDisplay(array('data'=>$sent,'align'=>'center','style'=>'white-space:nowrap;','class'=>!$row["firstSent"]?'bodySmallWarning':'bodySmallBlue'));
		
		//send stats
		$stats="--";
		if($row["firstSent"]/*&&!$row["oneTime"]*/){
			$sent=$row["sent"]?explode(',',$row["sent"]):array();
			$failed=$row["failed"]?explode(',',$row["failed"]):array();
			$stats='<div class="bodySmallGreen">Sent: '.count($sent).'</div><div class="bodySmallRed" style="padding-top:3px;">Failed: '.count($failed).'</div>';
			$stats.='<div style="display:block;margin-top:4px;padding-top:3px;border-top:1px dashed #ccc;"><a 
			href="javascript:top.goURL(\'/_panels/admin/_text_messages_stats.php?tbl='.$curPanel.'&rID='.$row['id'].'\',\'popup\',300,200,1,1);" 
			class="bodySmallHot" style="font-weight:normal;">Details</a></div>';
		}
		$returnData.=cellDisplay(array('data'=>'<div style="padding:0px 3px 0px 3px;">'.$stats.'</div>','align'=>$stats=='--'?'center':'left','style'=>'white-space:nowrap;','class'=>$stats=='--'?'bodySmallLiteGray':''));
		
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