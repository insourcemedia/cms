<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

$episodeTitle=$_SESSION['sitePanels'][$curPanel]['episodeTitle']?$_SESSION['sitePanels'][$curPanel]['episodeTitle']:'Title';
$showSeries=$_SESSION['sitePanels'][$curPanel]['showSeries']?1:0;
$seriesTitle=$_SESSION['sitePanels'][$curPanel]['seriesTitle']?$_SESSION['sitePanels'][$curPanel]['seriesTitle']:'Series';
$showSpeaker=$_SESSION['sitePanels'][$curPanel]['showSpeaker']?1:0;
$speakerTitle=$_SESSION['sitePanels'][$curPanel]['speakerTitle']?$_SESSION['sitePanels'][$curPanel]['speakerTitle']:'Speaker';
$showReference=$_SESSION['sitePanels'][$curPanel]['showReference']?1:0;
$referenceTitle=$_SESSION['sitePanels'][$curPanel]['referenceTitle']?$_SESSION['sitePanels'][$curPanel]['referenceTitle']:'Reference';
$refInTable=$_SESSION['sitePanels'][$curPanel]['referenceInTable']?1:0;
$showEmbed=$_SESSION['sitePanels'][$curPanel]['showEmbed']?1:0;
$embedTitle=$_SESSION['sitePanels'][$curPanel]['embedTitle']?$_SESSION['sitePanels'][$curPanel]['embedTitle']:'Video Embed:';
$showDescription=$_SESSION['sitePanels'][$curPanel]['noDescription']?0:1;
$descriptionTitle=$_SESSION['sitePanels'][$curPanel]['descriptionTitle']?$_SESSION['sitePanels'][$curPanel]['descriptionTitle']:'Description:';
$descInTable=$_SESSION['sitePanels'][$curPanel]['descriptionInTable']?1:0;
$showPDF=$_SESSION['sitePanels'][$curPanel]['noPDF']?0:1;
$pdfTitle=$_SESSION['sitePanels'][$curPanel]['notesTitle']?$_SESSION['sitePanels'][$curPanel]['notesTitle']:'PDF Notes';
$showDetails=$_SESSION['sitePanels'][$curPanel]['showDetails']?1:0;
$detailsTitle=$_SESSION['sitePanels'][$curPanel]['detailsTitle']?$_SESSION['sitePanels'][$curPanel]['detailsTitle']:'Details:';
$showThumbnail=$_SESSION['sitePanels'][$curPanel]['showThumbnail']?1:0;
$thumbnailTitle=$_SESSION['sitePanels'][$curPanel]['thumbnailTitle']?$_SESSION['sitePanels'][$curPanel]['thumbnailTitle']:'Thumbnail';
$showHtmlEditor=$_SESSION['sitePanels'][$curPanel]['showHtmlEditor']?1:0;
$htmlEditorTitle=$_SESSION['sitePanels'][$curPanel]['htmlEditorTitle']?$_SESSION['sitePanels'][$curPanel]['htmlEditorTitle']:'Page Content';
$showDownload=$_SESSION['sitePanels'][$curPanel]['noDownloadInTable']?0:1;
$hideFiles=$_SESSION['sitePanels'][$curPanel]['showAudioList']?0:1;

//update the feed XML file - FORCE A RELATIVE URL SO LOCAL DEV DOES NOT UPDATE LIVE PODCAST
function updatePodcastFeed(){
	$urlData=parse_url($_SESSION['masterPrefs']['podcastFeedURL']);
	$b=$urlData["path"];
	$fd=siteHostURL().$urlData["path"]; #error_log($fd);
	basicCurlCall($fd.'?buildfeed=1',1);
}

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $showSeries, $showSpeaker, $showReference, $showEmbed, $showDescription, $showPDF, $showDetails, $showThumbnail, $showDownload,
	$seriesTitle, $speakerTitle, $referenceTitle, $embedTitle, $descriptionTitle, $pdfTitle, $detailsTitle, $descInTable, $hideFiles, $episodeTitle, $refInTable, $thumbnailTitle, $showHtmlEditor, $htmlEditorTitle, 
	$showDispOrder, $categorized, $multiCats;
	
	switch($getData){
	
	case 'input':
		ob_start(); ?>
		<!--BEGIN CUSTOM CONTENT-->
		<input type="hidden" name="db__action" id="db__action" value="html|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
		<?php
		#print dbHTMLeditorSetup(array('title'=>'Item Title:<br /><span style="font-size:10px;color:#BA713B;">(appears above<br />media player)</span>','DBcol'=>'mTitle','defText'=>''));
		#print dbHTMLeditorSetup(array('title'=>'Additional Text:<br /><span style="font-size:10px;color:#BA713B;">(appears below<br />media player)</span>','DBcol'=>'mText','defText'=>'<p></p>'));
		#print dbTextAreaSetup(array('title'=>'Search&nbsp;<br />Keywords:','DBcol'=>'keywords','cols'=>40,'rows'=>2));
		#print dbCheckBoxSetup(array('title'=>'Media Autoplay','DBcol'=>'autostart','checked'=>0));
		#print dbDateSelectSetup(array('title'=>'Date','note'=>'','DBcol'=>'date','validate'=>1,'isInt'=>1));

		print dbDatePickerSetup(array('title'=>'Date','note'=>'','DBcol'=>'date','validate'=>1,'hideReset'=>0,'showDef'=>1));
		
		print dbFieldSetup(array('title'=>$episodeTitle,'DBcol'=>'title','width'=>300,'validate'=>1));
		
		print dbOrderAndCatsSetup(array('width'=>306,'height'=>78,'selectTitle'=>$_SESSION['sitePanels'][$curPanel]['catTitle']));
		
		if($showSeries){
			print dbSelectSetup(array('title'=>$seriesTitle,'DBcol'=>'series','selectList'=>'DBcol','sort'=>1,'allowNew'=>1,'selectOneDef'=>1,'width'=>310));
		}

		if($showSpeaker){
			print dbSelectSetup(array('title'=>$speakerTitle,'DBcol'=>'speaker','selectList'=>'DBcol','sort'=>1,'allowNew'=>1,'selectOneDef'=>1,'width'=>310));
		}

		if($showReference){
			print dbFieldSetup(array('title'=>$referenceTitle,'note'=>'','DBcol'=>'reference','width'=>300,'validate'=>0));
		}

		if($showDescription){
			print dbTextAreaSetup(array('title'=>$descriptionTitle,'DBcol'=>'description','width'=>300,'rows'=>4));
		}
		
		if($showEmbed){
			print dbTextAreaSetup(array('title'=>$embedTitle,'DBcol'=>'embedCode','note'=>'YouTube/Vimeo&nbsp;<br />embed code','width'=>300,'rows'=>4,'isHTML'=>1));
		}

		print dbFileSetup(array('title'=>'Audio File ('.ini_get('post_max_size').'B max)','DBcol'=>'libfile_media','allowUpload'=>1,'allowRemove'=>0,'mediaUpload'=>1,'audioOnly'=>1,'allowDownload'=>$showDownload?0:1,'previewOpen'=>1,'fileType'=>'file','hideFiles'=>$hideFiles));
		
		if($showPDF){
			print dbFileSetup(array('title'=>$pdfTitle,/*'note'=>'(optional)',*/'DBcol'=>'myfile_notes','uploadFolder'=>$curPanel.'_files','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'file','noCompress'=>1,'allowDownload'=>0,'hideFiles'=>$hideFiles));
		}

		if($showDetails){
			print dbHTMLeditorSetup(array('title'=>'Details','DBcol'=>'details','defText'=>'<p></p>','showLinkRef'=>1));
		}

		if($showThumbnail){
			print dbFileSetup(array('title'=>$thumbnailTitle,'DBcol'=>'myimg_src',
			'allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'uploadFolder'=>$curPanel.'_images','allowRename'=>0,'hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFileSelect'],'fileType'=>'Image','allowRemove'=>1,
			'trColor'=>'#e3e7ed','trClass'=>'thumb_TR','trStyle'=>'','cropSelect'=>$_SESSION['sitePanels'][$curPanel]['imgCropSelect'],
         'caption'=>$_SESSION['sitePanels'][$curPanel]['showAltTag']?(!is_int($_SESSION['sitePanels'][$curPanel]['showAltTag'])?$_SESSION['sitePanels'][$curPanel]['showAltTag']:'Img Alt Tag'):'','size'=>40));
			if($showEmbed){
				print dbCheckBoxSetup(array('title'=>'Get Embed Thumb','note'=>'','tdStyle'=>'padding-top:15px;padding-bottom:15px;',
				'DBcol'=>'remoteThumbCk','checked'=>0,'trColor'=>'#e3e7ed','trClass'=>'url_embed_TR','trStyle'=>'','notePostInput'=>'Requires YouTube/Vimeo embed code &amp; replaces current '.$thumbnailTitle));
			}
		}

      if($showHtmlEditor){
         print dbHTMLeditorSetup(array('title'=>$htmlEditorTitle, 'note'=>'', 'DBcol'=>'actionContent', 'defText'=>''));
      }

		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		?>
		
		<!--END CUSTOM CONTENT-->
		<?php $returnData.= ob_get_clean();
	break;
	
	
	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		generateLookupURL();
		
		//process checkboxes
	 	dbCheckboxProcess(array('approved'));
		
		//process series if applicable
		if($showSeries){dbSelectProcess(array('DBcol'=>'series'));}	
		if($showSpeaker){dbSelectProcess(array('DBcol'=>'speaker'));}

		//process HTML editors
		if($showDetails){dbHTMLprocess(array('details'));}
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}

      if($showHtmlEditor){dbHTMLprocess(array('actionContent'));}
				
		//process date
		dbDatePickerProcess(array('DBcol'=>'date'/*,'addTime'=>time()*/));
		
		//process file uploads - create an array of sub-arrays with file upload instructions - RENAME UPLOADED FILES WITH SERMON DATE IF AVAILABLE
		$uploadList=array();
		$uploadList[]=array('DBcol'=>'libfile_media','allowedExt'=>$_SESSION['mediaDef']['audioFormats'],'overwriteOK'=>0,'uploadName'=>($GLOBALS['db__date']?date("m_d_Y",$GLOBALS['db__date']):""));
		if($showPDF){
         $uploadList[]=array('DBcol'=>'myfile_notes','allowedExt'=>'PDF','overwriteOK'=>0,'uploadName'=>($GLOBALS['db__date']?date("m_d_Y",$GLOBALS['db__date']):""),'uploadFolder'=>$curPanel.'_files');
      }
		if($showThumbnail && !$GLOBALS['db__remoteThumbCk']){
			$uploadList[]=array('DBcol'=>'myimg_src','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'uploadFolder'=>$curPanel.'_images','overwriteOK'=>0,'noColumnClear'=>$noColumnClear);
		}

		if($showThumbnail && $showEmbed){
			$mediaData=mediaLink2embed(($GLOBALS['db__mediaURL']?$GLOBALS['db__mediaURL']:$GLOBALS['db__embedCode']),0,$GLOBALS['db__remoteThumbCk'],1); 
			$GLOBALS['db__embedCode']=$mediaData[0]; //make sure the embedCode conforms by saving what the mediaLink2embed produces
			#if($GLOBALS['db__mediaURL']){$GLOBALS['db__embedCode']=$mediaData[0];}
			if($GLOBALS['db__remoteThumbCk'] && $mediaData[1]){$GLOBALS['db__myimg_src']=$mediaData[1];} //if a remote thumbnail was found and retrieved, set myimg_src to this image file
			unset($GLOBALS['db__remoteThumbCk']); unset($GLOBALS['type__remoteThumbCk']); //make SURE the remote thumbnail check value is NEVER stored in the database
		}
		
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		//identify if the current file upload is a media file (THIS SHOULD ALWAYS BE THE CASE FOR PODCAST FILES, SINCE ONLY AUDIO FORMATS ARE ALLOWED)
		$GLOBALS['db__isMedia']=((!@$GLOBALS['db__libfile_media'] && $GLOBALS['db__embedCode']) || ($GLOBALS['db__libfile_media'] && strpos($_SESSION['mediaDef']['mediaFormats'],strtolower(@removeExt($GLOBALS['db__libfile_media'],0,1))))!==false)?1:0;
		$GLOBALS['type__isMedia']='TINYINT(1)';
		
		//also change the action type to either media or 
		
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		#dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
		updatePodcastFeed(); //update the feed XML file
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		if($multiCats){$returnData.=assocProcess(array('category'));} //process multiple category relationships if needed
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return $_SESSION['sitePanels'][$curPanel]['HTMLeditorH']; break;
	case 'HTMLeditorW': return $_SESSION['sitePanels'][$curPanel]['HTMLeditorW']; break;
	/*case 'HTMLeditorCSS': return "/_css/input.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,bullist,numlist,|,justifyleft,justifycenter,justifyright,justifyfull,|,fontsizeselect,fontselect"; break;
	case 'HTMLeditorBtns2':return "forecolor,backcolor,|,link,unlink,|,outdent,indent,|,image,|,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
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
	global $row, $curPanel, $filterString, $showRows, $rowInc, $headerList, 
	$showSeries, $showSpeaker, $showReference, $showEmbed, $showDescription, $showPDF, $showDetails, $showThumbnail, $showDownload,
	$seriesTitle, $speakerTitle, $referenceTitle, $embedTitle, $descriptionTitle, $pdfTitle, $detailsTitle, $descInTable, $hideFiles, $episodeTitle, $refInTable, $thumbnailTitle, $showHtmlEditor, $htmlEditorTitle, 
	$showDispOrder, $categorized, $multiCats;

	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		$returnData.=$_SESSION['sitePanels'][$curPanel]['subTitleExtra'];
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		$returnData='<div id="ajaxStatus"></div>';
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('libimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
		//NOTE - since we are removing files from the comps folder as well, run the delete process here instead of using the removeReorderProcess function
		global $result;
		//reset the internal DB pointer to the first row
		@processDB('seek',$result,0);
		$delCols=array('libfile_media'=>$curPanel/*,'myfile_notes'=>$curPanel.'_files'/*,'myimg_src'=>$curPanel.'_images'*/);
		while(@$row=processDB('assoc',$result)){
			foreach($delCols as $delCol => $imgFolder){
				//delete the associated images, even though they are libimg files, UNLESS it is used by another record
				@$resultCK=processDB('query',"SELECT * FROM ".$curPanel." WHERE ".$delCol."='".$row[$delCol]."'");
				if(!@processDB('rowCt',$resultCK) || @processDB('rowCt',$resultCK)<=1){
					removeFiles('fileSearch',$row[$delCol],$imgFolder,1);
					//ALSO search for and remove source videos
					$srcFile=str_replace('comps','_source',removeExt($row['libfile_media'],1,0));
					removeFiles('fileSearch',$srcFile,$curPanel,1);
				}
			}
		}
		//also reorder the records (skip the file deletion here since that was handled in a custom way above)
		#removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
	break;
	
	case 'postDelete':
		updatePodcastFeed(); //update the feed XML file
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>$episodeTitle,'type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Date','type'=>'dbDateSpan','column'=>'date','isInt'=>1);

		if(@$categorized||$multiCats){
			$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title',
			'assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'');
		}

		if($showSeries){$returnData[]=array('title'=>$seriesTitle,'type'=>'dbSelect','column'=>'series');}
		if($showSpeaker){$returnData[]=array('title'=>$speakerTitle,'type'=>'dbSelect','column'=>'speaker');}
		if($showReference){$returnData[]=array('title'=>$referenceTitle,'type'=>'dbField','column'=>'reference');}
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
	break;
	
	
	case 'defSortBy':
		$returnData="date";
		#$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Date'=>'date',$episodeTitle=>'title');
		if(@$categorized){$headerList['Category']=0;}
		if($showDescription&&$descInTable){$headerList['Description<br />Available']=0;}
		if($showSeries){$headerList[$seriesTitle]='series';}
		if($showSpeaker){$headerList[$speakerTitle]='speaker';}
		if($showReference&&$refInTable){$headerList[$referenceTitle]='reference';}
		if($showThumbnail){$headerList[$thumbnailTitle]=0;}
      #if($showHtmlEditor){$headerList[str_replace(' ','<br />',$htmlEditorTitle)]=0;}
		if($showPDF){$headerList[$pdfTitle]=0;}
		if($showEmbed){$headerList['Video']=0;}
		$headerList['Audio']=0;
		if($showDownload){$headerList['Save<br />Audio']=0;}
		$headerList=array_merge($headerList,array('Direct<br />Link'=>0,'Published'=>'approved'));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		#$returnData.=cellDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));
		$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'','nobr'=>1,'showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>$row["title"],'showNone'=>1,'style'=>'max-width:180px;'));
		if($categorized){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		if($showDescription&&$descInTable){$returnData.=hasContentDisplay($row["description"]);}
		if($showSeries){$returnData.=cellDisplay(array('data'=>$row["series"],'showNone'=>1,'useGray'=>1,'style'=>'max-width:150px;'));}
		if($showSpeaker){$returnData.=cellDisplay(array('data'=>$row["speaker"],'showNone'=>1,'useGray'=>1,'style'=>'max-width:150px;'));}
		if($showReference&&$refInTable){$returnData.=cellDisplay(array('data'=>$row["reference"],'showNone'=>1,'useGray'=>1,'style'=>'max-width:150px;'));}
		if($showThumbnail){$returnData.=filePreviewDisplay($row["myimg_src"],1);}
		#$returnData.=hasContentDisplay($row["myfile_notes"]);
		#$returnData.=filePreviewDisplay($row["myfile_notes"],1);
		#$returnData.=cellDisplay(array('data'=>strtoupper(removeExt($row["myfile_notes"],0,1)),'class'=>'bodySmallGreen','style'=>'font-weight:bold;'));
		#$returnData.=formatsDisplay($row["myfile_notes"],0,"",0,0);
      #if($showHtmlEditor){$returnData.=hasContentDisplay($row["actionContent"],0);}
		if($showPDF){
			$notes="";
			if($row["myfile_notes"]){
				$curExt=@strtolower(removeExt($row["myfile_notes"],0,1));
				$notes.='<a style="position:relative;top:3px;text-decoration:none;" href="/_libs/file_download.php?src='.$row["myfile_notes"].'" class="bodySmallHot">';
				$iconExt=file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons/_xc_icon_'.$curExt.'.png')?$curExt:'ico';
				$notes.='<img src="/_images/shared/_file_icons/_xc_icon_'.$iconExt.'.png" align="texttop" style="position:relative;top:-3px;margin-right:6px;width:20px;height:20px;" />';
				$notes.='<span style="text-decoration:underline;">'.strtoupper($curExt).'</span></a>';
			}
			$returnData.=cellDisplay(array('data'=>$notes,'showNone'=>1,'useGray'=>1));
		}
		if($showEmbed){
			$embedHTML="";
			if($row["embedCode"]){
				$embed=explode('src="',$row['embedCode'],2); $embed=explode('"',$embed[1],2); $embed=$embed[0];
				$embedLink="javascript:openOverlay('iframe','".str_replace("'","&rsquo;",$row['title'])."','".$embed."',".$_SESSION['mediaDef']['videoHD']['dispW'].','.($_SESSION['mediaDef']['videoHD']['dispH']).",'');";
				$embedHTML='<a style="text-decoration:none;" href="'.$embedLink.'" class="bodySmallHot"><img 
				src="/_images/shared/icon_link.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Embed</span></a>';
			}
			$returnData.=cellDisplay(array('data'=>$embedHTML,'showNone'=>1,'useGray'=>1));
		}
		
		//COMP TRACKING VARIABLES
		//reset variables for use below
		$trackProg=0; $srcExt=@$row["libfile_media"]?strtolower(removeExt($row["libfile_media"],0,1)):"";
		//if all of the following criteria are met, then the current file is in process of being compressed, so indicate that we need to track that progress
		if(@$row["libfile_media"] && @$_SESSION['mediaComps'] && array_key_exists($row["libfile_media"],$_SESSION['mediaComps'])){
			#error_log('current file may be compressing');
			//so far it appears that this media item is still being compressed, so get the current completion state and see if it is less than 100
			$encodeProg=checkCompProg($row["libfile_media"],$_SESSION['mediaComps'][$row["libfile_media"]]['compData'],$_SESSION['mediaComps'][$row["libfile_media"]]['srcFrameCt']);
			//if $encodeProg<100 then continue to track the progress
			if($encodeProg<100){$trackProg=1;}
		}
		
		//DISPLAY SOURCE
		$returnData.='<td align="center" id="mediaStatus_'.$row['id'].'" style="white-space:nowrap;padding-right:7px;'.($trackProg==1?'background-color:#ff3c3c':'background-color:#e5e9eb').'">';
		if($trackProg==1){
			//if currently tracking encoding process for this record, show encoding progress and setup javascript to monitor progress
			$returnData.='<div style="position:relative;top:3px;"><nobr><img src="/_images/shared/icon_encoding.png" align="texttop" style="position:relative;top:-3px;margin-right:1px;" />
			<span class="bodySmallBold"><strong>Encoding</strong></span></nobr></div>
			<div align="center">
				<div style="width:80px;text-align:center;position:relative;"><div id="uploadProgBar_'.$row['id'].'"></div></div>
				<div class="bodySmallPlain" style="margin-top:3px;" align="center"><span id="uploadProgBar_'.$row['id'].'-label">0%</span> Complete</div>
			</div>
			<script type="text/javascript">
				$(document).ready(function(){$("#uploadProgBar_'.$row['id'].'").progressCtrl('.$encodeProg.',{skin:\'/_js/jquery/jq-progressctrl/images/pbskin1.png\',width:80});});
				compUpdate_'.$row['id'].'=setInterval(function(){$.get("/_libs/progress_check.php?ck=comp&compFile='.urlencode($row["libfile_media"]).'&compData='.
				urlencode($_SESSION['mediaComps'][$row["libfile_media"]]['compData']).'&srcFrameCt='.$_SESSION['mediaComps'][$row["libfile_media"]]['srcFrameCt'].'&id='.$row['id'].'",function(data){updateCompProgBar(data);});},2000);
			</script>';
		}else{
			//if we're not tracking progress, assume the file is ready to view and show the link to it here
			$fIcon="";
			if($srcExt && strpos($_SESSION['mediaDef']['aPlayFormats'],$srcExt)!==false){
				$fIcon='<img src="/_images/shared/icon_audio.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Audio</span>';
			}elseif($srcExt && strpos($_SESSION['mediaDef']['vPlayFormats'],$srcExt)!==false){
				$fIcon='<img src="/_images/shared/icon_video.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Video</span>';
			}elseif($srcExt!=""){
				//if a file exists, but is not a media file, show a download link
				$iconExt=file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons/_xc_icon_'.$srcExt.'.png')?$srcExt:'ico';
				$fIcon.='<img src="/_images/shared/_file_icons/_xc_icon_'.$iconExt.'.png" align="middle" style="margin-right:6px;width:20px;height:20px;" />';
				$fIcon.='<span style="position:relative;top:3px;text-decoration:underline;">'.strtoupper($srcExt).'</span>';
			#}elseif(@$row["embedCode"]){
			#	//if this record has no file, but does have embed code, show embed link
			#	$fIcon.='<img src="/_images/shared/icon_link.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Embed</span>';
			}//if some file or embed was found, show it, otherwise show none
			if($fIcon){
				$returnData.='<a style="text-decoration:none;" href="'.prepActionLink($row['id'],($row['isMedia']?'media':'file').'|'.$row['id'].'|'.$curPanel,($row['isMedia']?"hrefWin":"hrefDownload")).'" class="bodySmallHot">'.$fIcon.'</a>';
			}else{
				$returnData.='<div align="center" class="bodySmallWarning">none</div>';
			}
		}
		$returnData.='</td>';

		//SETUP EMBED, JAVASCRIPT AND DIRECT LINK DISPLAY
		if($trackProg==1){
			//still encoding this media
			#if(!$_SESSION['sitePanels'][$curPanel]['filesOnly']){$returnData.='<td align="center"><span class="bodySmallLiteGray">---</span></td>';}
			if($showDownload){$returnData.='<td align="center"><span class="bodySmallLiteGray">--</span></td>';}
			$returnData.='<td align="center"><span class="bodySmallLiteGray">--</span></td>';
		}elseif(!@$row["libfile_media"]/* && !@$row["embedCode"]*/){
			//no file or embed code available
			#if(!$_SESSION['sitePanels'][$curPanel]['filesOnly']){$returnData.='<td align="center"><span class="bodySmallWarning">none</span></td>';}
			if($showDownload){$returnData.='<td align="center"><span class="bodySmallWarning">none</span></td>';}
			$returnData.='<td align="center">--</td>';
		}else{
			/*//SETUP EMBED CODE
			$dispData="";
			if(@$row["embedCode"]){
				$dispData='<textarea style="width:260px;height:160px;">'.@$row["embedCode"].'</textarea>';
			}elseif($row["libfile_media"]){
				$dispData=embedMedia(siteHostURL().$row["libfile_media"],0,0,@$row['autostart']?1:0,1,$row['id'],1);
			}
			//setup collapsing div for embed code display
			if(!$_SESSION['sitePanels'][$curPanel]['filesOnly']){$returnData.=cellDisplay(array('data'=>($dispData?$dispData:'<span class="bodySmallLiteGray">---</span>'),'isLink'=>0,'collapsableMenu'=>$dispData?1:0));}
			*/
			//FILE DOWNLOAD
			if($showDownload){
				if($row["libfile_media"]){
					$urlLink='<a href="'.siteHostURL().'/_libs/file_download.php?fcdwn=1&src='.$row["libfile_media"].'" class="bodySmallHot"><img src="/_images/shared/icon_dwnldLg_norm.png" title="download"
					id="download_'.$row['id'].'" onmouseover="imageSwap(\'enter\',\'download_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'download_'.$row['id'].'\');" /></a>';
				}else{
					$urlLink="--";
				}
				$returnData.=cellDisplay(array('data'=>$urlLink,'class'=>$urlLink=='--'?'bodySmallLiteGray':'bodySmallHot'));
			}

			//SETUP DIRECT ACCESS URL
			$returnData.=recordLinkDisplay(1,0);
		}
		#if($showInThread){$returnData.=booleanToggleDisplay(array('DBcol'=>'threadShow','bkgd'=>1,'reverse'=>0));}
		
		#$returnData.=booleanDisplay($row["approved"]);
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