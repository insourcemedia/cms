<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$lookupURL=$_SESSION['sitePanels'][$curPanel]['saveLookupURL']||$_SESSION['sitePanels'][$curPanel]['assetOps']['lookupURL']?1:0; //3-17-23 DBH - seting assetOps lookupURL has implications for sitemap and page setup URL parsing, use with caution
$defType=$_SESSION['sitePanels'][$curPanel]['defType'];
$noTitle=$_SESSION['sitePanels'][$curPanel]['noTitle'];
$showRecID=$_SESSION['sitePanels'][$curPanel]['showRecID'];
$filesOnly=$_SESSION['sitePanels'][$curPanel]['filesOnly'];
$noSaveFile=$_SESSION['sitePanels'][$curPanel]['noSaveFile'];
$uploadsOnly=$_SESSION['sitePanels'][$curPanel]['uploadsOnly'];
$showSummary=$_SESSION['sitePanels'][$curPanel]['showSummary'];
$noDirectLink=$_SESSION['sitePanels'][$curPanel]['noDirectLink'];
$secondaryCats=$_SESSION['sitePanels'][$curPanel]['secondaryCats'];
$noEmbedDisplay=$_SESSION['sitePanels'][$curPanel]['noEmbedDisplay'];
$titleMultiline=$_SESSION['sitePanels'][$curPanel]['titleMultiline']; 
$showActionSelect=!$filesOnly && $_SESSION['sitePanels'][$curPanel]['showActionSelect']?1:0;

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $secondaryCats, $customProcess, $showSummary, $lookupURL; //standard globals
	global $showThumbnails, $showDescription, $showInThread, $showCustomLast, $loginReq, $loginReqAuto, $loginReqTitle, $accessTrack, $showActionSelect, $filesOnly, $uploadsOnly, $noTitle, $noEmbedDisplay, $noDirectLink, $noSaveFile, $defType, $titleMultiline; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); ?>
        
		<input type="hidden" name="db__rmLocked" id="db__rmLocked" value="<?php print @$row['rmLocked']?1:0; ?>" />
		<input type="hidden" name="type__rmLocked" id="type__rmLocked" value="TINYINT(1)" />
		<input type="hidden" name="db__editLocked" id="db__editLocked" value="<?php print @$row['editLocked']?1:0; ?>" />
		<input type="hidden" name="type__editLocked" id="type__editLocked" value="TINYINT(1)" />
		<input type="hidden" name="db__userUploaded" id="db__userUploaded" value="<?php print @$_SESSION['userProfile']['ref_data']?1:0; ?>" />
		<input type="hidden" name="type__userUploaded" id="type__userUploaded" value="TINYINT(1)" />
		<?php /*action will be set during the processing step <input type="hidden" name="db__action" id="db__action" value="media|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />*/ ?>
        <?php if($accessTrack){ ?>
		<input type="hidden" name="db__accessTrack" id="db__accessTrack" value="<?php print $row['accessTrack']?$row['accessTrack']:0; ?>" />
		<input type="hidden" name="type__accessTrack" id="type__accessTrack" value="INT(10)" />
        <?php } ?>
		<!-- THE NO CONTROLS OPTION IS INTEGRATED INTO THE MEDIA_EMBED.PHP AND IMAGE_OUTPUT.PHP CODE, BUT NOT YET IMPLIMENTED HERE OR IN THE ASSET LINKING SYSTEM - THE SAME IS TRUE FOR WMODE OPTIONS
		<input type="hidden" name="db__noControls" id="db__noControls" value="0" />
		<input type="hidden" name="type__noControls" id="type__noControls" value="TINYINT(1)" />-->
      <script type="text/javascript">
         function typeSelectUpdate(val){
            ck=new Array('upload','url','embed','weblink','action');
            for(i=0;i<=ck.length;i++){
               $("."+ck[i]+"_TR").css('display',(ck[i]!=val?'none':''));
            }
            <?php if($showThumbnails){ ?>
            //show the separate thumbnail upload for URL and embed code
            //$(".thumb_TR").css('display',(val=='embed'||val=='url'?'':'none'));
            $(".thumb_TR").css('display','');
            //$(".vid_alt_thumb_title").css('display',(val=='url'||val=='embed'?'':'none'));
            $(".vid_alt_thumb_title").css('display',(val=='url'?'':'none'));
            $(".url_embed_TR").css('display',(val=='url'||val=='embed'?'':'none'));
            <?php } ?>
            opener.checkPopSize();
         }
         function libfile_1_ckUploadFileTypePost(fileExt,fmType){ //alert('here'); //called after a new file upload has been selected
            //alert(fileExt+" , "+fmType);
            recThumbToggle(fmType,'');
         }
         function recThumbToggle(fmType,imgSelect){//alert('here');
            $(".thumb_TR").css('display',fmType=='video'&&imgSelect!='alt'?'none':''); //dont show the thumbnail upload for video uploads - thumbnails are taken from the video in this case
            $(".vid_alt_thumb_title").css('display',fmType=='video'?'':'none'); //show video title prefix for alternate thumbnail upload if this is a video file
            $(".nonvid_thumb_title").css('display',fmType=='video'?'none':''); //show video title prefix for alternate thumbnail upload if this is a video file
            opener.checkPopSize();
         }
      </script>
		<?php
		//setup standard inputs
		if(!$noTitle){
         if($titleMultiline){print dbTextAreaSetup(array('title'=>'Title','DBcol'=>'title','width'=>300,'rows'=>3));}
         else{print dbFieldSetup(array('title'=>'Title','DBcol'=>'title','width'=>300,'validate'=>0));} //if no title is entered, use the uploaded filename
      }
		if($showSummary){print dbTextAreaSetup(array('title'=>(!is_int($showSummary)?$showSummary:'Short Summary'),'note'=>'','DBcol'=>'summary','width'=>300,'rows'=>$_SESSION['sitePanels'][$curPanel]['summaryRows']?$_SESSION['sitePanels'][$curPanel]['summaryRows']:3));}
		if($showDescription){
         print dbTextAreaSetup(array('title'=>($showSummary?'Full ':'').'Description:','DBcol'=>'description','isHTML'=>$_SESSION['sitePanels'][$curPanel]['descriptionHTML']??0,
         'width'=>300,'rows'=>$_SESSION['sitePanels'][$curPanel]['descriptionRows']?$_SESSION['sitePanels'][$curPanel]['descriptionRows']:4));
      }
		print customRecordEdit('inputAfterTitle');

		print dbOrderAndCatsSetup(array('height'=>$_SESSION['sitePanels'][$curPanel]['multicatSelectHeight']));
		if($secondaryCats){
			print dbAssocIframeSetup(array('title'=>'Secondary&nbsp;<br />Categories'/*,'note'=>'display order will follow&nbsp;<br />dates items were added'*/,'DBcol'=>'addlCats',
			'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=addlCats&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&indentCol=subcat&condCol=group&condVal='.$curPanel.'&selectAll=0&orderBy=dispOrder&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
		}
		//include any custom processing if requested
		if(@$customProcess&&!$showCustomLast){print customRecordEdit($getData);}
		
		//preset sourceType if needed ?>
      <input type="hidden" name="type__sourceType" id="type__sourceType" value="VARCHAR(50)" />
      <?php
		if(!$row['sourceType'] && ($recordID || $filesOnly || $uploadsOnly)){$row['sourceType']='upload';}
		//dont show type selection if this is a files only setup
		if(($filesOnly || $uploadsOnly) && (!$row['sourceType'] || $row['sourceType']=='upload')){ ?>
			<input type="hidden" name="db__sourceType" id="db__sourceType" value="upload">
      <?php }else{ ?>
		   <tr><td class="bodyPlain" align="right" valign="middle" style="white-space:nowrap;">&nbsp;Type:</td>
         <td align="left" valign="middle" style="white-space:nowrap;">
            <select name="db__sourceType" id="db__sourceType" onchange="typeSelectUpdate(this.value);">
               <?php
               if(!$recordID&&$defType){$row['sourceType']=$defType;}
               $eTypes=array(""=>"-- Select Type --","upload"=>"File Upload","url"=>"YouTube/Vimeo Link","embed"=>"Media Embed Code","weblink"=>"Weblink");
               if($showActionSelect){$eTypes['action']='Other Action';} //setup for MAS
               foreach($eTypes as $k=>$v){print '<option value="'.$k.'"'.($row['sourceType']==$k?' selected':'').'>'.$v.'</option>';}
               //require a type to be selected
               $GLOBALS['validations'].="\n".'frmvalidator.addValidation("db__sourceType","req","A Source Selection is required to continue");';
               ?>
            </select>
        </td>
        </tr><!--<tr>
		<td colspan="2"><div style="border-top:1px solid #ccc;height:1px;margin-top:3px;padding-top:3px;"></div></td>
		</tr>-->
		<?php }
		$weblinkTxt=$recordID && ($row['sourceType']=='weblink'||strpos($row['action'],'weblink|')===0)?str_replace('weblink|','',$row['action']):'';#error_log('weblinkTxt: '.$weblinkTxt);
      if($recordID && $weblinkTxt){$row['weblink']=$weblinkTxt;}
      print dbFieldSetup(array('title'=>'Weblink','DBcol'=>'weblink','width'=>300,'validate'=>0,'trColor'=>'#e3e7ed','trClass'=>'weblink_TR','trStyle'=>($row['sourceType']!='weblink'?'display:none;':'')/*,'defText'=>$weblinkTxt*/)); 
		#print dbFieldSetup(array('title'=>'Target','DBcol'=>'weblink','width'=>300,'validate'=>0,'trColor'=>'#e3e7ed','trClass'=>'weblink_TR','trStyle'=>($row['sourceType']!='weblink'?'display:none;':''))); 
		
		#print dbSelectSetup(array('title'=>'Store Item','DBcol'=>'storeItem','defSelect'=>'','allowNew'=>0,'selectOneDef'=>1));
		if($showActionSelect){
			print dbActionSelectSetup(array('title'=>'Action','DBcol'=>'action','defAction'=>'','showLinkRef'=>1,'noHTML'=>1,'noWeblink'=>1,'trColor'=>'#e3e7ed','trClass'=>'action_TR','trStyle'=>($row['sourceType']!='action'?'display:none;':'')));
		}
		#print dbSelectSetup(array('title'=>'Author','DBcol'=>'mediaThumbSelect','defSelect'=>'test','allowNew'=>1,'selectOneDef'=>1));
		
		print dbFileSetup(array('title'=>'File Upload','DBcol'=>'libfile_1','allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'noThumbnails'=>$showThumbnails?0:1,
		'fileType'=>'file','hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFileSelect'],'noCompress'=>$filesOnly?1:0,'showPostMax'=>1,
		'trColor'=>'#e3e7ed','trClass'=>'upload_TR','trStyle'=>($row['sourceType']!='upload'?'display:none;':'')));
		
      print dbFieldSetup(array('title'=>'YouTube or&nbsp;<br />Vimeo Link','note'=>'(sharing link)','DBcol'=>'mediaURL','width'=>300,'validate'=>0,'defText'=>'',
		'tdVert'=>'middle','trColor'=>'#e3e7ed','trClass'=>'url_TR','trStyle'=>($row['sourceType']!='url'?'display:none;':'')));
        
		print dbTextAreaSetup(array('title'=>'Embed Code','DBcol'=>'embedCode','width'=>300,'rows'=>4,'defText'=>'',
		'trColor'=>'#e3e7ed','trClass'=>'embed_TR','trStyle'=>($row['sourceType']!='embed'?'display:none;':'')));
		
		if(@$showThumbnails){
		
			print dbCheckBoxSetup(array('title'=>'Get YouTube or&nbsp;<br />Vimeo Thumb','note'=>'<span class="embed_TR"'.($row['sourceType']=='embed'?' style="display:none;"':'').'>(if applicable)</span>',
			'DBcol'=>'remoteThumbCk','checked'=>$recordID?0:1,'trColor'=>'#e3e7ed','trClass'=>'url_embed_TR','trStyle'=>($row['sourceType']!='url'&&$row['sourceType']!='embed'?'display:none;':'')));
		
			print dbFileSetup(array('title'=>'<span class="vid_alt_thumb_title" style="'.(!$recordID&&$defType&&($row['sourceType']=='url'||$row['sourceType']=='embed')?'':'display:none;').'">Alternate Video </span>Thumbnail<span 
			style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;"> &nbsp; <span class="nonvid_thumb_title">(for page links)</span><!--<span 
			class="vid_alt_thumb_title" style="display:none;">(overrides frame thumbnail above)</span>--></span>','DBcol'=>'myimg_src','cropSelect'=>$_SESSION['sitePanels'][$curPanel]['cropSelect'],
			'allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'uploadFolder'=>'_media_images','allowRename'=>0,'hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFileSelect'],'fileType'=>'Image',
			'trColor'=>'#e3e7ed','trClass'=>'thumb_TR','trStyle'=>(!$row['sourceType'] /*|| ($row['sourceType']=='upload' && $row['isMedia']==1)*/?'display:none;':'')));
		}
		
		if($showThumbnails && $recordID && $row['libfile_1']){ //make sure correct thumbnail inputs are displayed if opening a previous record 
			$fmTypeInit='';
			if($row['isMedia']==1){
				$fmExt=removeExt($row['libfile_1'],0,1,0,1);
				if(strpos($_SESSION['mediaDef']['videoFormats'],$fmExt)!==false){$fmTypeInit='video';}
			} ?>
			<script type="text/javascript">
                recThumbToggle('<?php print $fmTypeInit; ?>','<?php print $row['mediaThumbSelect']; ?>');
            </script>
        	<?php 
		} ?>
        <tr>
		<td colspan="2"><!--<div style="border-top:1px solid #ccc;height:1px;margin-top:3px;padding-top:3px;"></div>--></td>
		</tr>
        <?php
		//include any custom processing if requested
		if(@$customProcess&&$showCustomLast){print customRecordEdit($getData);}
		if(@$customProcess){print customRecordEdit('input_bottom');}
		if($showInThread){print dbCheckBoxSetup(array('title'=>'Show in Library','DBcol'=>'threadShow','checked'=>1));}
		if($loginReq){print dbCheckBoxSetup(array('title'=>$loginReqTitle?$loginReqTitle:'Acct Required','DBcol'=>'loginReq','checked'=>0));}
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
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
		
		#dbSelectProcess(array('DBcol'=>'mediaThumbSelect'));
		
		//process checkboxes
		$bools=array('approved');
		if($showInThread){$bools[]='threadShow';}
		if($loginReq){$bools[]='loginReq';}
		dbCheckboxProcess($bools);
      if($loginReqAuto){$GLOBALS['db__loginReq']=1;}
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}	
		
		//start file prep
		$uploadList=array();
		
		#error_log($GLOBALS['libfile_1__mediaThumbSelect'].','.$GLOBALS['myimg_src__saved'].','.$GLOBALS['libfile_1__saved']);
		//if an alternate video image upload was indicated, make SURE we don't delete any frame grab that was previously selected and may currently be occupying the myimg_1 value

      #error_log('myimg_src: '.$GLOBALS['myimg_src'].', '.$GLOBALS['db__myimg_src'].', '); errorLogArray($GLOBALS['myimg_src__new']);

		if($GLOBALS['myimg_src__saved'] && $GLOBALS['libfile_1__saved'] && strpos(removeExt(basename($GLOBALS['myimg_src__saved']),1,0,0,1),removeExt(basename($GLOBALS['libfile_1__saved']),1,0,0,1))!==false){
			$GLOBALS['myimg_src__saved']=""; $GLOBALS['myimg_src__remove']=0; $noColumnClear=1; #error_log('prevent column clear');
		}
		#error_log('showThumbnails: '.$showThumbnails.', db__remoteThumbCk: '.$GLOBALS['db__remoteThumbCk']); errorLogArray($GLOBALS['myimg_src__new']);

      if(!empty($GLOBALS['myimg_src__new']['name']) && !empty($GLOBALS['db__remoteThumbCk'])){$GLOBALS['db__remoteThumbCk']=0;/*error_log('clear remote check');*/}

		if(!empty($showThumbnails) && !$GLOBALS['db__remoteThumbCk']){
			$uploadList[]=array('DBcol'=>'myimg_src','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'uploadFolder'=>'_media_images','overwriteOK'=>0,'noColumnClear'=>$noColumnClear);
		}
		
		//process according to source type
		if($GLOBALS['db__sourceType']=='url' || $GLOBALS['db__sourceType']=='embed'){
			$GLOBALS['html__embedCode']=1; //indicate that the embedCode input is HTML
			#if($GLOBALS['db__mediaURL']){$GLOBALS['db__embedCode']=mediaLink2embed($GLOBALS['db__mediaURL'],0,$GLOBALS['db__remoteThumbCk']);}
			#error_log('db__remoteThumbCk='.$GLOBALS['db__remoteThumbCk']);
			$mediaData=mediaLink2embed(($GLOBALS['db__mediaURL']?$GLOBALS['db__mediaURL']:$GLOBALS['db__embedCode']),0,$GLOBALS['db__remoteThumbCk'],1);
			if($GLOBALS['db__mediaURL']){$GLOBALS['db__embedCode']=$mediaData[0];}
			if($GLOBALS['db__remoteThumbCk'] && $mediaData[1]){$GLOBALS['db__myimg_src']=$mediaData[1];} //if a remote thumbnail was found and retrieved, set myimg_src to this image file
			$GLOBALS['db__sourceType']='embed'; //mediaURLs will be converted to embed code, so update the sourceType
			$GLOBALS['db__libfile_1']=""; //clear the file value
			$GLOBALS['db__mediaURL']=""; //clear the mediaURL value
			$GLOBALS['db__mediaThumbSelect']="";//clear upload thumbnail select
		}elseif($GLOBALS['db__sourceType']=='upload'){
			$GLOBALS['db__embedCode']="";//clear the embed code value
			$GLOBALS['db__mediaURL']="";//clear the mediaURL value
			//save frame selection
			$GLOBALS['db__mediaThumbSelect']=$GLOBALS['libfile_1__mediaThumbSelect'];
			//process file uploads - create an array of sub-arrays with file upload instructions
			if(@$_SESSION['sitePanels'][$curPanel]['formats']){$formats=$_SESSION['sitePanels'][$curPanel]['formats'];}
			elseif(@$_SESSION['sitePanels'][$curPanel]['mediaOnly']){$formats=$_SESSION['mediaDef']['mediaFormats'];}
			elseif(@$filesOnly){$formats=$_SESSION['mediaDef']['fileFormats'];}
			else{$formats=$_SESSION['mediaDef']['allFormats'];}
			$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>$formats,'overwriteOK'=>0);
		}
		
		unset($GLOBALS['db__remoteThumbCk']); unset($GLOBALS['type__remoteThumbCk']); //make SURE the remote thumbnail check value is NEVER stored in the database
		
		//process uploads - if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		//if there was a previous libfile, and it is different from current, remove all of the image thumbnails for that file
		if($GLOBALS['libfile_1__saved'] && $GLOBALS['libfile_1__saved']!=$GLOBALS['db__libfile_1']){
			$baseNm="/_uploads/_media_images/_source/".removeExt(basename($GLOBALS['libfile_1__saved']),1,0,0,1)."-";
			$fGrabs=array_merge($_SESSION['mediaDef']['frameGrabs'],array(0));
			foreach($fGrabs as $fSec){ #error_log('delete: '.$baseNm.$fSec.".jpg");
				removeFiles('fileSearch',$baseNm.$fSec.".jpg",0,1);
			}
			//also remove the media file itself
			@unlink($_SERVER['DOCUMENT_ROOT'].$GLOBALS['libfile_1__saved']);
		}
		
		//identify if the current file upload is a media file
		$GLOBALS['type__isMedia']='TINYINT(1)';
		$GLOBALS['db__isMedia']=$GLOBALS['db__mediaURL'] || $GLOBALS['db__embedCode'] || (!$filesOnly && $GLOBALS['db__libfile_1'] && strpos($_SESSION['mediaDef']['mediaFormats'],removeExt($GLOBALS['db__libfile_1'],0,1,0,1))!==false)?1:0;

		//set or update action as needed
		$GLOBALS['type__action']="VARCHAR(255)";
      if($_SESSION['sitePanels'][$curPanel]['customAction']){ //3-17-23 DBH - if there is a special fixed action type for this control panel, use it (setting up as 'html' action types for DBH premium videos)
         $GLOBALS['db__action']=$_SESSION['sitePanels'][$curPanel]['customAction'];
      }else{
         switch($GLOBALS['db__sourceType']){
            case 'action': dbActionSelectProcess(array('DBcol'=>'action')); break;
            case 'weblink': $GLOBALS['db__action']='weblink|'.$GLOBALS['db__weblink']; break;
            default: $GLOBALS['db__action']=($GLOBALS['db__isMedia']?'media':'file').'|'.$curPanel; break; //update the action to reflect whether or not the current record is a media or file item
         }
      }
		//make sure the weblink input is NOT saved - if a weblink is in use, it will be stored in the action column
		unset($GLOBALS['type__weblink']); unset($GLOBALS['db__weblink']);
		
		//determine if the current file is a video, uploaded or embedded - for thumbnail setup below (audio files are marked as isMedia, but would use thumbnails like other non-media files)
		$isVideo=$GLOBALS['db__isMedia']==1 && ($GLOBALS['db__sourceType']=='embed' || ($GLOBALS['db__libfile_1'] && strpos($_SESSION['mediaDef']['videoFormats'],removeExt($GLOBALS['db__libfile_1'],0,1,0,1))!==false))?1:0;
		
		//if this is a media upload and a frame was selected setup the base asset image here
		if($processOK && $GLOBALS['db__sourceType']=='upload' && $isVideo){
			if($GLOBALS['db__mediaThumbSelect']!='alt'){ //if an alternate video image upload was indicated, do NOT replace it with any frame selection
				$GLOBALS['type__myimg_src']='VARCHAR(150)';
				$GLOBALS['db__myimg_src']=($GLOBALS['db__libfile_1'] && $GLOBALS['db__mediaThumbSelect']!='' && $GLOBALS['db__mediaThumbSelect']!='none')?"/_uploads/_media_images/_source/".removeExt(basename($GLOBALS['db__libfile_1']),1,0,0,1)."-".$GLOBALS['db__mediaThumbSelect'].".jpg":"";
			}
		}
		
		//if this is a file upload, and the file is an image, create a myimg_src record for this item as well using the same libfile_1 value
		#if($GLOBALS['myimg_src__remove']==1 || (!$GLOBALS['myimg_src__saved'] && !$GLOBALS['myimg_src__new']['name'])){
		if(!$isVideo && $GLOBALS['db__libfile_1'] && strpos($_SESSION['mediaDef']['imageFormats'],removeExt(basename($GLOBALS['db__libfile_1']),0,1,0,1))!==false && !$GLOBALS['db__myimg_src']){
			$GLOBALS['type__myimg_src']='VARCHAR(150)';
			$GLOBALS['db__myimg_src']=$GLOBALS['db__libfile_1'];#generateAssetImg($GLOBALS['db__libfile_1'],'','none');
		}
		#}
		
		//create the play image if needed (only needed for media records)
		$GLOBALS['type__myimg_play']='VARCHAR(150)';
		$GLOBALS['db__myimg_play']=generateAssetImg($GLOBALS['db__myimg_src'],'','',$GLOBALS['db__isMedia']?'media':'file');

      if($lookupURL){ #error_log('update lookupURL OK');
			if($_SESSION['sitePanels'][$curPanel]['assetOps']['hidePageID']==1||$_SESSION['sitePanels'][$curPanel]['assetOps']['lookupURL']==1){
				generateLookupURL();
			}else{
				generateLookupURL(1,1);
			}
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
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		$assocProc=array();
		if($multiCats){$$assocProc[]='category';} //process multiple category relationships if needed
		if($secondaryCats){$assocProc[]='addlCats';} //process secondary category associations
		#if($subCats && $subCatGroups && $multiSubCats){$assocProc[]='subcategory';} //process multiple subcategory associations - MAS 3-5-21
		if($assocProc){$returnData.=assocProcess($assocProc);} //process any associations if needed
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	/*//HTML editor options
	case 'HTMLeditorH': return 180; break;
	case 'HTMLeditorW': return 470; break;
	case 'HTMLeditorCSS': return "/_css/content.css"; break;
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
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $secondaryCats, $customProcess, $showSummary, $lookupURL; //standard globals
	global $showThumbnails, $showDescription, $showInThread, $showCustomLast, $loginReq, $loginReqAuto, $loginReqTitle, $accessTrack, $showActionSelect, $filesOnly, $noTitle, $noEmbedDisplay, $noDirectLink, $noSaveFile, $showRecID; //panel globals
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');
		?>
        <script type="text/javascript">
			function updateThumbSelect(rID,fSec){
				$("#"+rID+'imgPrev').load("/_libs/panel_process.php?route=updateMediaThumb&rID="+rID+"&tbl=<?php print $curPanel; ?>&fSec="+fSec);
			}
		</script>
		<?php
		$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//setup ajax div for monitoring encoding progress/status
		$returnData='<div id="ajaxStatus" style="height:1px;">&nbsp;</div>';
		//show applicable panel subtitle controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('myimg_src'=>$curPanel);
		#removeReorderProcess($delCols,1);
		//NOTE - since we are removing files from the comps folder as well, run the delete process here instead of using the removeReorderProcess function
		global $result;
		//reset the internal DB pointer to the first row
		@processDB('seek',$result,0);
		$delCols=array('libfile_1'=>$curPanel);
		#if(@$showThumbnails){$delCols['myimg_src']=$curPanel;}
		while(@$row=processDB('assoc',$result)){
			foreach($delCols as $delCol => $imgFolder){
				//delete the associated images, even though they are myimg files, UNLESS it is used by another record
				@$resultCK=processDB('query',"SELECT * FROM ".$curPanel." WHERE ".$delCol."='".$row[$delCol]."'");
				if(!@processDB('rowCt',$resultCK) || @processDB('rowCt',$resultCK)<=1){
					removeFiles('fileSearch',$row[$delCol],$imgFolder,1);
					//ALSO search for and remove source videos
					//$srcFile=str_replace('comps','_source',removeExt($row['libfile_1'],1,0,0,1));
					//removeFiles('fileSearch',$srcFile,$curPanel,1);
				}
			}
			//remove all frame thumbnails
			if($row['libfile_1'] && $row['sourceType']=='upload'){
				$baseNm="/_uploads/_media_images/_source/".removeExt(basename($row['libfile_1']),1,0,0,1)."-";
				$fGrabs=array_merge($_SESSION['mediaDef']['frameGrabs'],array(0));
				foreach($fGrabs as $fSec){ #error_log('tbl delete: '.$baseNm.$fSec.".jpg");
					removeFiles('fileSearch',$baseNm.$fSec.".jpg",0,1);
				}
			}
		}
		//also reorder the records (skip the file deletion here since that was handled in a custom way above)
		removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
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
		if($categorized||$multiCats){
			#$returnData[]=array('title'=>($secondaryCats?'Primary ':'').'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','showAll'=>1,
			#'assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'','checkTableOrderBy'=>'dispOrder','checkTableOrderDir'=>'ASC');
			$returnData[]=array('title'=>($secondaryCats?'Primary ':'').'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','showAll'=>1,
			'assoc'=>$multiCats?1:0,'condCol'=>'group','condVal'=>$curPanel,'checkTableOrderBy'=>'dispOrder','checkTableOrderDir'=>'ASC');
		}
		if($secondaryCats){$returnData[]=array('title'=>'Secondary Category','type'=>'dbSelect','column'=>'addlCats','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>1,'condCol'=>'group','condVal'=>$curPanel);}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		$returnData[]=array('title'=>'Audio/Video Item','type'=>'dbSelect','column'=>'isMedia','boolean'=>1);
		$returnData[]=array('title'=>'Source Type','type'=>'dbSelect','column'=>'sourceType');
		if($showInThread){$returnData[]=array('title'=>'Show in Library','type'=>'dbSelect','column'=>'threadShow','boolean'=>1);}
		if($loginReq){$returnData[]=array('title'=>$loginReqTitle?$loginReqTitle:'Account Required','type'=>'dbSelect','column'=>'loginReq','boolean'=>1);}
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
		if(@$customProcess){
			if($headBool=customRecordsDisplay('header_top')){$headerList=array_merge($headerList,$headBool);}//12-9-21 - CGA - may not exist for other sites so only add if found
		}

		if(@$categorized||$multiCats){$headerList[($secondaryCats?'Primary<br />':'').($multiCats?'Categories':'Category')/*.
		($showSubcat?'<span class="bodySmallBlue divDivider">sub&nbsp;categor'.($multiCats||$multiSubCats?'ies':'y').'</span>':'')*/]=0;}
      if($secondaryCats){$headerList['<span class="bodySmallDarkGreen" style="font-weight:bold;">Secondary<br />Categories</span>']=0;}
         
		if(!$noTitle){$headerList['Title']='title';}
		if($showSummary){$headerList[(!is_int($showSummary)?str_replace(' ','<br />',$showSummary):'Summary')]=0;}
		if(@$showDescription){$headerList[($showSummary?'Full<br />':'').'Description']=0;}#<br />Available
		//include any custom processing if requested
		if(@$customProcess&&!$showCustomLast){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
		//include thumbnail column if required
		if(@$showThumbnails && !$filesOnly){$headerList["Thumbnail"]='';}
		
		$headerList=array_merge($headerList,array('Source'=>0));
		if(!$filesOnly&&!$noEmbedDisplay){$headerList['Embed<br />Code']=0;}
		if(!$noDirectLink){$headerList['Direct<br />Link']=0;}
		if(!$noSaveFile){$headerList['Save<br />File']=0;}
		if($accessTrack){$headerList['Access<br />Count']='accessTrack';}
		if(@$customProcess&&$showCustomLast){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		if(@$customProcess){
			if($headBool=customRecordsDisplay('header_booleans')){$headerList=array_merge($headerList,$headBool);}//12-9-21 - CGA - may not exist for other sites so only add if found
		}
		if($showInThread){$headerList['Show in<br />Library']='threadShow';}
		if($loginReq){$headerList[$loginReqTitle?$loginReqTitle:'Account<br />Required']='loginReq';}
		$headerList['Published']='approved';
		#$headerList=array_merge($headerList,array('Source'=>0,'Embed<br />Code'=>0,'Direct<br />URL'=>0,'Published'=>'approved'));
		#$headerList=array_merge($headerList,array('Source'=>0,'<nobr>Embed Code<br /><span style="font-size:10px;color:#ff0000;">(copy into HTML)</span></nobr>'=>0,
		#'<nobr>Direct Access URL<br /><span style="font-size:10px;color:#ff0000;">(copy into browser)</span></nobr>'=>0,'Published'=>'approved'));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showRecID){$returnData.=cellDisplay(array('data'=>$row['id']));}
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if(@$customProcess){$returnData.=customRecordsDisplay('content_top');}
		if(@$categorized||$multiCats){
			$returnData.=categoryDisplay(array('data'=>$row['category'],'collapsableMenu'=>$multiCats&&!$_SESSION['sitePanels'][$curPanel]['multicatTableShow']?1:0));
		}
      if($secondaryCats){$returnData.=assocListDisplay($row["addlCats"],1,array('checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','class'=>'bodySmallDarkGreen'/*,'noStyle'=>1,'align'=>'center'*/));}
		if(!$noTitle){$returnData.=cellDisplay(array('data'=>$row["title"],'showNone'=>1,'style'=>'max-width:200px;overflow:hidden;'));}
		if($showSummary){$returnData.=cellDisplay(array('data'=>nl2br($row["summary"]),'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
      #if(@$showDescription){$returnData.=hasContentDisplay($row["description"]);}
		if($showDescription){$returnData.=cellDisplay(array('data'=>nl2br($row["description"]),'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
		
		//include any custom processing if requested
		if(@$customProcess&&!$showCustomLast){$returnData.=customRecordsDisplay($getData);}
		
		//MEDIA THUMBNAIL
		if(@$showThumbnails && !$filesOnly){
			//show additional thumbnail options if a media file was uploaded
			#if(strpos($_SESSION['mediaDef']['imageFormats'],removeExt($row["libfile_1"],0,1,0,1))!==false){$imgUpload=1;}
			#if($row["myimg_src"]){
			#error_log($_SERVER['DOCUMENT_ROOT'].'/_uploads/_media_images/_source/'.removeExt(basename($row["libfile_1"]),1,0).'-0.jpg');
			if($row["myimg_src"] || file_exists($_SERVER['DOCUMENT_ROOT'].'/_uploads/_media_images/_source/'.removeExt(basename($row["libfile_1"]),1,0,0,1).'-0.jpg')){
			#if($row["libfile_1"] && $row['sourceType']=='upload' && ($row['isMedia'] || $imgUpload)){
				$prevImg=filePreviewDisplay($row["myimg_src"],1);
				if($row['isMedia'] && $row['sourceType']=='upload' && $row['mediaThumbSelect']!='alt' && strpos($_SESSION['mediaDef']['videoFormats'],removeExt($row['libfile_1'],0,1,0,1))!==false){
					$imgAdd='<select name="mediaThumbSelect" id="mediaThumbSelect" onchange="updateThumbSelect('.$row['id'].',this.value);">
						<!--<option value="">-- frame --</option>-->
						<option value="none"'.($row['mediaThumbSelect']==='' || $row['mediaThumbSelect']=='none'?' selected':'').'>no image</option>
						<!--<option value="alt"'.($row['mediaThumbSelect']=='alt'?' selected':'').'>alt image</option>-->
						<option value="0"'.($row['mediaThumbSelect']=='0'?' selected':'').'>first frame</option>';
						foreach($_SESSION['mediaDef']['frameGrabs'] as $fSec){
							$imgAdd.='<option value="'.$fSec.'"'.($row['mediaThumbSelect']!="" && $row['mediaThumbSelect']!="none" && $row['mediaThumbSelect']==$fSec?' selected':'').'>'.
							$fSec.' second'./*(intval($fSec)!=1?'s':'').*/''.'</option>';
						} $imgAdd.='
					</select>';
					$prevImg=str_replace('<td align="center">','<td align="center"><div id="'.$row['id'].'imgPrev">',$prevImg);
					$prevImg=str_replace('</td>','</div><div style="padding-top:3px;">'.$imgAdd.'</div></td>',$prevImg);
				}
				//show final thumbnail output
				$returnData.=$prevImg;
			}else{
				$returnData.='<td align="center"><span class="bodySmallLiteGray">---</span></td>';
			}
		}
		
		//COMP TRACKING VARIABLES
		//reset variables for use below
		$trackProg=0; $srcExt=@$row["libfile_1"]?strtolower(removeExt($row["libfile_1"],0,1,0,1)):"";
		//if all of the following criteria are met, then the current file is in process of being compressed, so indicate that we need to track that progress
		if(@$row["libfile_1"] && @$_SESSION['mediaComps'] && array_key_exists($row["libfile_1"],$_SESSION['mediaComps'])){
			#error_log('current file may be compressing');
			//so far it appears that this media item is still being compressed, so get the current completion state and see if it is less than 100
			$encodeProg=checkCompProg($row["libfile_1"],$_SESSION['mediaComps'][$row["libfile_1"]]['compData'],$_SESSION['mediaComps'][$row["libfile_1"]]['srcDuration'],$_SESSION['mediaComps'][$row["libfile_1"]]['queID']);
			//if $encodeProg<100 then continue to track the progress
			if($encodeProg<100){$trackProg=1;}
		}
		
		//DISPLAY SOURCE
		if($row['sourceType']=='action'||$row['sourceType']=='weblink'/*||strpos($row['action'],'weblink|')===0*/){
			$returnData.='<td align="center" id="mediaStatus_'.$row['id'].'" style="white-space:nowrap;padding-right:7px;">';
			$lnk=prepActionLink($row['id'],$row['action'],"href",$row['title']);
			$returnData.='<a style="text-decoration:none;" href="'.$lnk.'" target="_blank" class="bodySmallHot"><img src="/_images/shared/icon_link.png" 
			align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">'.($row['sourceType']=='weblink'?'Weblink':'Page Link').'</span></a>';
			$returnData.='</td>';
			#$returnData.=cellDisplay(array('data'=>$urlLink,'class'=>$urlLink=='--'?'bodySmallLiteGray':'bodySmallHot'));
		//if the file is an image, no compression will be happening, so simply show a thumbnail
		}elseif($srcExt && strpos($_SESSION['mediaDef']['imageFormats'],$srcExt)!==false){
			$returnData.=filePreviewDisplay($row["libfile_1"],1);
		}else{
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
					compUpdate_'.$row['id'].'=setInterval(function(){$.get("/_libs/progress_check.php?ck=comp&compFile='.urlencode($row["libfile_1"]).'&compData='.
					urlencode($_SESSION['mediaComps'][$row["libfile_1"]]['compData']).'&srcDuration='.$_SESSION['mediaComps'][$row["libfile_1"]]['srcDuration'].'&id='.$row['id'].'&queID='.$_SESSION['mediaComps'][$row["libfile_1"]]['queID'].
					'",function(data){updateCompProgBar(data);});},2000);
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
				}elseif(@$row["embedCode"]){
					//if this record has no file, but does have embed code, show embed link
					$fIcon.='<img src="/_images/shared/icon_link.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Embed</span>';
				}//if some file or embed was found, show it, otherwise show none
				if($fIcon){
					$returnData.='<a style="text-decoration:none;" href="'.prepActionLink($row['id'],($row['isMedia']?'media':'file').'|'.$row['id'].'|'.$curPanel,($row['isMedia']?"hrefWin":"hrefDownload")).'" class="bodySmallHot">'.$fIcon.'</a>';
				}else{
					$returnData.='<div align="center" class="bodySmallWarning">none</div>';
				}
			}
			$returnData.='</td>';
		}
		
		//SETUP EMBED, JAVASCRIPT AND DIRECT LINK DISPLAY
		if($trackProg==1||$row['sourceType']=='action'||$row['sourceType']=='weblink'){
			//still encoding this media
			if(!$filesOnly&&!$noEmbedDisplay){$returnData.='<td align="center"><span class="bodySmallLiteGray">---</span></td>';}
			if(!$noDirectLink){
				if($row['sourceType']=='action'||$row['sourceType']=='weblink'){$returnData.=recordLinkDisplay(1,0);}
				else{$returnData.='<td align="center"><span class="bodySmallLiteGray">---</span></td>';}
			}
			if(!$noSaveFile){$returnData.='<td align="center"><span class="bodySmallLiteGray">---</span></td>';}
		}elseif(!@$row["libfile_1"] && !@$row["embedCode"]){
			//no file or embed code available
			if(!$filesOnly&&!$noEmbedDisplay){$returnData.='<td align="center"><span class="bodySmallWarning">none</span></td>';}
			if(!$noDirectLink){$returnData.='<td align="center"><span class="bodySmallWarning">none</span></td>';}
			if(!$noSaveFile){$returnData.='<td align="center"><span class="bodySmallLiteGray">---</span></td>';}
		}else{
			//SETUP EMBED CODE
			if(!$filesOnly&&!$noEmbedDisplay){
				$dispData="";
				if(@$row["embedCode"]){
					$dispData='<textarea style="width:260px;height:160px;">'.@$row["embedCode"].'</textarea>';
				}elseif($row["libfile_1"]){
					$dispData=embedMedia(siteHostURL().$row["libfile_1"],0,0,@$row['autostart']?1:0,1,$row['id'],1);
				}
				//setup collapsing div for embed code display
				$returnData.=cellDisplay(array('data'=>($dispData?$dispData:'<span class="bodySmallLiteGray">---</span>'),'isLink'=>0,'collapsableMenu'=>$dispData?1:0));
			}
			//SETUP DIRECT ACCESS URL
			if(!$noDirectLink){
				$dLinkData=recordLinkDisplay(1,0);
				//add a plain text direct download link for uploaded media items if required
				if($row['sourceType']=='upload' && !$row['isMedia'] && $_SESSION['sitePanels'][$curPanel]['showPlainLink']){
					$dirLnk=siteHostURL().'/'.removeExt(basename($row['libfile_1']),1,0,0,1);
					$dLinkData=str_replace("<!--endCollapseData-->",'<div style="padding:5px 5px 6px 5px;margin-top:8px;background:#f4f3f3;">plain-text download link:<br /><a href="'.
					$dirLnk.'" style="font-weight:normal;">'.$dirLnk.'</a></div>',$dLinkData);
				}
				$returnData.=$dLinkData;
			}
			//FILE DOWNLOAD
			if(!$noSaveFile){
				if($row["libfile_1"]){
					$urlLink='<a href="http'.($_SERVER['HTTPS']?'s':'').'://'.$_SERVER['HTTP_HOST'].'/_libs/file_download.php?fcdwn=1&src='.$row["libfile_1"].'" class="bodySmallHot"><img src="/_images/shared/icon_dwnldLg_norm.png" title="download"
					id="download_'.$row['id'].'" onmouseover="imageSwap(\'enter\',\'download_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'download_'.$row['id'].'\');" /></a>';
				}else{
					$urlLink='<span class="bodySmallLiteGray">---</span>';
				}
				$returnData.=cellDisplay(array('data'=>$urlLink,'class'=>$urlLink=='--'?'bodySmallLiteGray':'bodySmallHot'));
			}
		}
		
		if($accessTrack){
			#$returnData.=cellDisplay(array('data'=>strpos($row['action'],'file|')!==false?$row['accessTrack']:'<span class="bodySmallLiteGray">---</span>','showNone'=>1,'useGray'=>1,'class'=>$row['accessTrack']?'bodySmallGreen':''));
			$returnData.=cellDisplay(array('data'=>$row['accessTrack'],'showNone'=>1,'useGray'=>1,'altNone'=>'--','class'=>$row['accessTrack']?'bodySmallGreen':''));
		}
		
		//include any custom processing if requested
		if(@$customProcess&&$showCustomLast){$returnData.=customRecordsDisplay($getData);}
		if(@$customProcess){$returnData.=customRecordsDisplay('content_booleans');}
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