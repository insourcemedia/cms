<?php 
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//route, newRow, rID, rCt, rLn, rTl, rAt, rIm, rTm, rSp, rCw, rCh, rSb, rHd
   foreach($_REQUEST as $key => $val){$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,$key=='rTl'?0:1,0);/*error_log($key.': '.$GLOBALS[$key]);*/}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!$rLn){$rLn=$rCt;}	
}

//matching crop opts in _input_prep.php script unless otherwise specified - setup for ipoint
$cropOptsW=$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsW']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsW']:array('0%'=>'Left','25%'=>'Center-Left','50%'=>'Center','75%'=>'Center-Right','100%'=>'Right');
$cropOptsH=$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsH']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsH']:array('0%'=>'Top','25%'=>'Center-Top','50%'=>'Center','75%'=>'Center-Bottom','100%'=>'Bottom');
#error_log('gallery input route: '.$route);
//process according to route
switch($route){
	case 'process': //called by galleryProcess($galleryDir='_gallery_uploads',$galleryCol='galleryData',$forceCropCk=0) function in _process_prep.php
      #global $recordID, $curPanel, $shareImages;
      $galUploadStatus=0;
      $galUploadDir=!empty($shareImages)?'_image_uploads':(!empty($galleryDir)?$galleryDir:'_gallery_uploads'); #error_log('galUploadDir: '.$galUploadDir);
      //IF this is an existing record edit, create an array of existing images for this gallery record
      $rmImages=array();
      if(!empty($recordID)){
         $dRes=processDB('query',"SELECT `".$galleryCol."` FROM `".$curPanel."` WHERE `id`='".$recordID."' LIMIT 1");
         $dRow=processDB('assoc',$dRes);
         $gallery=$dRow[$galleryCol]?unserialize($dRow[$galleryCol],['allowed_classes'=>false]):array();
         foreach($gallery as $item){ //ONLY add gallery images & thumbs to the deletion list IF they are not coming from the shared images folder
            if($item['image'] && strpos($item['image'],'_image_uploads')==false){$rmImages[$item['image']]=1;}
            if($item['thumb'] && strpos($item['thumb'],'_image_uploads')==false){$rmImages[$item['thumb']]=1;}
            if($item['overlay'] && strpos($item['overlay'],'_image_uploads')==false){$rmImages[$item['overlay']]=1;}
         }
      }
      //process image upload inputs
      $GLOBALS['db__'.$galleryCol]=array();
      $GLOBALS['type__'.$galleryCol]="TEXT";
      //setup db type template for asset image column - if an image is available, create the asset image if needed
      #$GLOBALS['type__myimg_play']='VARCHAR(255)'; $firstImg=0;
      //setup acceptable file types, based on provided type variables
      $okFormats=$_SESSION['mediaDef']['imageFormats'];
      if($GLOBALS['gAllowFiles']){$okFormats.=','.$_SESSION['mediaDef']['fileFormats'];}
      if($GLOBALS['gAllowMedia']){$okFormats.=','.$_SESSION['mediaDef']['mediaFormats'];}
      //cycle through all variables looking for form input groups
      foreach($GLOBALS as $curName => $curContent){ 
         if(strpos($curName,'gal_rID_')===0){ #error_log('gal_subtitle: '.$GLOBALS['gal_subtitle_'.$rID]);
            //get the ID value for this group
            $rID=strip_tags($curContent);
            $oID=strip_tags($GLOBALS['gal_order_'.$rID]);
            //capture all non image inputs related to this ID: rID_, order_, title_, subtitle_, alt_
            $GLOBALS['db__'.$galleryCol][$oID.'_']=array(
               'rID'=>$rID,
               'order'=>checkSlashes($GLOBALS['gal_order_'.$rID],0,0,0,0,1,1),
               'title'=>checkSlashes($GLOBALS['gal_title_'.$rID],0,0,0,0,1,1),
               'subtitle'=>checkSlashes($GLOBALS['gal_subtitle_'.$rID],0,0,0,0,1,1),
               'alt'=>checkSlashes($GLOBALS['gal_alt_'.$rID],0,0,0,0,1,1),
               'hide'=>intval($GLOBALS['gal_hide_'.$rID]??0) //10-10-25
            );
            //add related option if needed for store items
            if($curPanel=='_estore_items' && !empty($_SESSION['sitePanels'][$curPanel]['imageAssocOpts'])){
               $GLOBALS['db__'.$galleryCol][$oID.'_']['relopt']=checkSlashes($GLOBALS['gal_relopt_'.$rID],0,0,0,0,1,1);
            }
            //add crop data if required
            if($forceCropCk||$_SESSION['sitePanels'][$curPanel]['imgCropSelect']){
               $GLOBALS['db__'.$galleryCol][$oID.'_']['cropW']=checkSlashes($GLOBALS['gal_cropW_'.$rID],0,0,0,0,1,1);
               $GLOBALS['db__'.$galleryCol][$oID.'_']['cropH']=checkSlashes($GLOBALS['gal_cropH_'.$rID],0,0,0,0,1,1);
            }
            //process possible image uploads - Overlay added for CavCom v2
            $ckImgs=array('image','thumb','overlay');
            foreach($ckImgs as $ckImg){
               $ckImgVar='gal_'.$ckImg.'_'.$rID;
               if($GLOBALS[$ckImgVar]=='New Upload'){$GLOBALS[$ckImgVar]="/_images/shared/_xc_image_none.jpg";}
               $GLOBALS['db__'.$galleryCol][$oID.'_'][$ckImg]=!$GLOBALS[$ckImgVar]?"":checkSlashes($GLOBALS[$ckImgVar],0,0,0,0,1,1);
               //process the image upload if required
               if($GLOBALS[$ckImgVar.'__new']){
                  if(!dbFileProcess(array('DBcol'=>$ckImgVar,'allowedExt'=>$okFormats,'overwriteOK'=>0,'noColumnClear'=>1,'uploadFolder'=>$galUploadDir))){$galUploadStatus=array(0,$showMsg);}
                  //if the file upload was successful, remove the generated db field variable and update the current gallery item array with this new thumbnail upload
                  $GLOBALS['db__'.$galleryCol][$oID.'_'][$ckImg]=$GLOBALS['db__'.$ckImgVar];
                  unset($GLOBALS['db__'.$ckImgVar]);
               //if this item already has a thumbnail, and we're just passing its value back through, remove it from the image deletion list
               }elseif($GLOBALS[$ckImgVar]!="" && array_key_exists($GLOBALS[$ckImgVar],$rmImages)){
                  unset($rmImages[$GLOBALS[$ckImgVar]]);
               }
            }
         }
      }
      //if there are images left in the rmImages array, remove them from the server here
      if(count($rmImages)>0){
         foreach($rmImages as $imgName => $blah){#error_log('remove gallery image: '.$imgName);
            //if any other gallery in the current data table also references the current image, DO NOT remove the image from the server
            #error_log("SELECT * FROM `".$curPanel."` WHERE `".$galleryCol."` LIKE '%:\"".$imgName."\";%' AND `id`!='".$recordID."'");
            $shareCk=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `".$galleryCol."` LIKE '%:\"".$imgName."\";%' AND `id`!='".$recordID."'");
            if(processDB('rowCt',$shareCk)==0){removeFiles('fileSearch',$imgName,0,1);/*error_log('remove gallery image: '.$imgName);}else{error_log('dont remove gallery image: '.$imgName);*/}
         }
      }
      //now, check for any $batchUploadedFiles - which will only exist if this script is being run after a batch upload, in the panel_process script
      //NOTE THAT BATCH UPLOADS NEVER INCLUDE THUMBNAILS
      if(!empty($GLOBALS['mfuImageUploads'])){#error_log('found new uploads='.$GLOBALS['mfuImageUploads']);
         $batchUploadedFiles=explode('|',$GLOBALS['mfuImageUploads']);
         sort($batchUploadedFiles);//setup the batch images in alphabetical order by default
         //add these new batch uploads AFTER any existing previous images
         foreach($batchUploadedFiles as $newFile){
            #$newFile=str_replace($_SERVER['DOCUMENT_ROOT'],"",$newFile);
            #error_log('new file='.$newFile);
            $oID=count($GLOBALS['db__'.$galleryCol])+1;
            $rID=rand(100000000,9999999999);
            $GLOBALS['db__'.$galleryCol][$oID.'_']=array(
               'rID'=>$rID,
               'order'=>$oID,
               'title'=>"",
               'image'=>$newFile
            );
         }
      }
      //finally, sort and serialize the galleryData for database insertion
      ksort($GLOBALS['db__'.$galleryCol],SORT_NUMERIC);
      $GLOBALS['db__'.$galleryCol]=serialize($GLOBALS['db__'.$galleryCol]);
      $galUploadStatus=1; //set successful completion for enclosing script
	break;
	case 'setup':  
		$gTblColCt=$gTableColCt?$gTableColCt:2; //setting this to 3 columns pushes any other inputs to the correct left align
	
		$_SESSION['gHide']=!empty($gHideOpt)||!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['galHideOpt'])?1:0; //10-10-25 TLC
		$_SESSION['gNoCap']=!empty($gNoCaptions)||!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['noCaptions'])?1:0;
		$_SESSION['gNoAlt']=!empty($gNoAltTags)||!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['noAltTags'])?1:0;
		$_SESSION['gFileTitle']=!empty($gFileTitle)?$gFileTitle:(!empty($_SESSION['gFileTitle'])?$_SESSION['gFileTitle']:'Image');
		$_SESSION['gSubtitle']=!empty($gSubtitle)?$gSubtitle:(!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['captionSubtitle'])?$_SESSION['sitePanels'][$_SESSION['curPanel']]['captionSubtitle']:''); //7-28-25 TLC v2 added subtitle
		$_SESSION['gCapTitle']=!empty($gCaptionTitle)?$gCaptionTitle:(!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['captionTitle'])?$_SESSION['sitePanels'][$_SESSION['curPanel']]['captionTitle']:'Caption');
		$_SESSION['gCrop']=!empty($gImageCrop)||!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['imgCropSelect'])?1:0;
		$_SESSION['gSepThumb']=!empty($gSeparateThumb)||!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['separateThumb'])?1:0;
		$_SESSION['gThumbTitle']=!empty($gThumbTitle)?$gThumbTitle:(!empty($_SESSION['gThumbTitle'])?$_SESSION['gThumbTitle']:'Thumbnail'); #error_log($_SESSION['gThumbTitle']);
		$_SESSION['gOverlayImg']=!empty($gOverlayImg)||!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['gOverlayImg'])?1:0; //OVERLAY image options added for CavCom v2
		$_SESSION['gOverlayTitle']=!empty($gOverlayTitle)?$gOverlayTitle:(!empty($_SESSION['gOverlayTitle'])?$_SESSION['gOverlayTitle']:'Overlay'); #error_log($_SESSION['gThumbTitle']);
		$_SESSION['galNoConfirm']=!empty($gNoConfirm)?1:0;
		$_SESSION['gVideoLinks']=!empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['imageVideoLinks'])?1:0; //HODAG store
      $_SESSION['gAssocOpt']=$_SESSION['curPanel']=='_estore_items' && !empty($_SESSION['sitePanels'][$_SESSION['curPanel']]['imageAssocOpts'])?1:0; //DBH store 4-11-24
      $_SESSION['gDynamicInputTitles']=!empty($gDynamicInputTitles)?1:0; //7-29-25 TLC updated to make this optional.. not sure which site is using the dynamic title inputs
		//set input table width based on inputs required
      $gtWidth=!empty($_SESSION['gSepThumb'])||!empty($_SESSION['gCrop'])?720:520; 
      if(!empty($_SESSION['gNoCap'])&&!empty($_SESSION['gNoAlt'])){$gtWidth-=240;} 
      if(!empty($_SESSION['gOverlayImg'])){$gtWidth+=140;}
      if(!empty($_SESSION['gSubtitle'])){$gtWidth+=140;} 
		$_SESSION['gtWidth']=$gtWidth; #error_log($_SESSION['gtWidth']);

		ob_start(); ?>
     	<!--begin image inputs-->
        <tr><td colspan="<?php print $gTblColCt; ?>"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;border-top:1px solid rgb(180,180,180);text-transform:uppercase;"><?php print $gInputsTitle?$gInputsTitle:'Gallery Items'; ?></td></tr>
       	<tr>
        <td colspan="<?php print $gTblColCt; ?>" class="bodyPlain divTableAjaxBkgd" align="center">
            <table class="divTableAjaxInnerBkgd" style="width:<?php print $_SESSION['gtWidth']; ?>px;">
            <tr><td style="padding:0px;">
                <div id="inputsDispDiv" style="position:relative;"><!--this div needed for positioning upload buttons-->
                    <table border="0" cellpadding="0" cellspacing="0" id="galTable" class="formTable" style="background:#fff;" width="100%">
                        <tr class="tableHeaderAjax">
                        <td class="bodyBold" align="center" style="width:20px;">Rmv</td>
                        <td class="bodyBold" align="center" style="width:20px;">Edit</td>
                        <td class="bodyBold" align="center" style="width:20px;">Dwn</td>
                        <td class="bodyBold" align="center" style="width:20px;">Order</td>
                        <?php if(!empty($_SESSION['gHide'])){ ?>
                        <td class="bodyBold" align="center" style="width:20px;">Hide</td>
                        <?php } if(empty($_SESSION['gNoCap']) || empty($_SESSION['gNoAlt']) || $_SESSION['gAssocOpt'] || $_SESSION['gSubtitle']){ ?>
                        <td class="bodyBold" align="left" style="width:280px;"><?php 
                           print (!empty($_SESSION['gNoCap'])?'':$_SESSION['gCapTitle']).(empty($_SESSION['gSubtitle'])?'':' / '.$_SESSION['gSubtitle']).(!empty($_SESSION['gNoAlt'])?'':(!empty($_SESSION['gNoCap'])?'':' / ').'Alt&nbsp;Tag'.(!empty($_SESSION['gVideoLinks'])?' / Video URL':'')); 
                        ?></td>
                        <?php } if(!empty($_SESSION['gCrop'])){ ?><td class="bodyBold" align="center" style="width:130px;">Crop Focus</td><?php } ?>
                        <td class="bodyBold" align="center" style="width:160px;"><?php print $_SESSION['gFileTitle']; ?></td>
                        <?php if(!empty($_SESSION['gSepThumb'])){ ?><td class="bodyBold" align="center" style="width:160px;"><?php print $_SESSION['gThumbTitle']; ?></td><?php } ?>
                        <?php if(!empty($_SESSION['gOverlayImg'])){ ?><td class="bodyBold" align="center" style="width:160px;"><?php print $_SESSION['gOverlayTitle']; ?></td><?php } ?>
                        </tr>
                        <!--form input lines will be added here-->
                        <?php
                        if($recordID && $row["galleryData"] && $row["galleryData"]!='a:0:{}'){
                            $gallery=unserialize($row["galleryData"],['allowed_classes'=>false]);
                            $rCt=count($gallery);
                            $newRow=1;
                            $route='display';
                            $rLn=0;
                            foreach($gallery as $item){
                                $rID=$item['rID'];
                                $rLn++; #$rLn=$item['order'];
                                $rTl=$item['title'];
                                $rSb=$item['subtitle'];
                                $rAt=$item['alt'];
                                $rHd=intval($item['hide']??0);
                                $rOp=$item['relopt'];
                                $rIm=$item['image'];
                                $rTm=$item['thumb'];
                                $rOl=$item['overlay'];
                                $rCw=$item['cropW'];
                                $rCh=$item['cropH'];
                                include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_gallery_input.php");
                            }
                        }
                        ?>
                    </table>
                    <?php if(($curPanel=='_gallery_uploads' || $gMultiUploadOK) && !isMobileDevice()){ ?>
                    <div id="multiUploadDiv" style="position:relative;display:none;">
                        <div style="padding:10px 0px 6px 0px;">
                            <script type="text/javascript" src="/_js/multiFileUploader.js"></script>
                            <div id="mfu_enclose" class="mfu_enclose">
                                <form action="#" enctype="multipart/form-data">
                                    <div id="mfu_results" class="mfu_results">
                                        <div id="mfu_uploadFiles" class="mfu_uploadFiles">
                                            <div style="font-weight:bold;border-bottom:1px solid #ccc;padding-bottom:8px;">
                                                Selected Images
                                                <a id="mfu_uploadCancel" class="mfu_uploadCancel" href="javascript:void(0);" onmouseover="top.imageSwap('enter','mfu_uploadCancelImg','navBottom');" onmouseout="top.imageSwap('leave','mfu_uploadCancelImg','navBottom');"><img 
                                                id="mfu_uploadCancelImg" class="mfu_uploadCancelImg" src="/_images/shared/icon_removeLg_norm.png" border="0" alt="cancel" style="margin-right:3px;" /><span style="position:relative;top:-2px;">Cancel</span></a>
                                            </div>
                                            <div id="mfu_uploadFileList" class="mfu_uploadFileList"></div>
                                        </div>
                                    </div>
                                    <div id="mfu_inputs" class="mfu_inputs">
                                        <!-- The fileinput-button span is used to style the file input field as button -->
                                        <?php if(accessData('isIE<9')){ ?>
                                            <input id="mfu_files" class="mfu_files" type="file" name="files[]" multiple>
                                        <?php }else{ ?>
                                        <div class="cssBtn mfu_select" id="mfu_select">Select Images
                                            <!-- The file input field used as target for the file upload widget -->
                                            <input id="mfu_files" class="mfu_files" type="file" name="files[]" multiple>
                                        </div>
                                        <?php } if(!accessData('isIE9')&&!accessData('isIE<9')){ ?>
                                        <div id="mfu_dropzone" class="mfu_dropzone">Or Drag &amp; Drop<br />Images Here</div>
                                        <?php } ?>
                                        <div style="clear:both;"></div>
                                    </div>
                                    <input type="button" id="mfu_uploadTrigger" value="upload" style="position:absolute;right:10000px;" />
                                    <input type="hidden" name="mfuID" id="mfuID" value="<?php print $recordID?$recordID:createID(10); ?>" />
                                    <input type="hidden" name="mfuType" id="mfuType" value="<?php print $curPanel=='_gallery_uploads'?'gallery':'record'; ?>" />
                                    <input type="hidden" name="mfuDir" id="mfuDir" value="<?php print !empty($gUploadFolder)?$gUploadFolder:($curPanel=='_gallery_uploads'?'_gallery_uploads':'_image_uploads');#$curPanel; ?>" />
                                    <input type="hidden" name="mfuTbl" id="mfuTbl" value="<?php print $curPanel; ?>" />
                                    <input type="hidden" name="mfuCol" id="mfuCol" value="mfuImageUploads" />
                                    <input type="hidden" name="mfuFormats" id="mfuFormats" value="" />
                                    <input type="hidden" name="mfuEncrypt" id="mfuEncrypt" value="0" />
                                    <input type="hidden" name="mfuPostProcess" id="mfuPostProcess" value="" />
                                    <input type="hidden" name="mfuOverwriteOK" id="mfuOverwriteOK" value="0" />
                                </form>
                                <input type="hidden" name="mfuImageUploads" id="mfuImageUploads" value="" /><!--new multi-uploaded image names will be kept here for DB update processing-->
                            </div>
                            <script type="text/javascript">
                                initMultiFileUpload('mfu'); //create initial multifile uploader instance
                            </script>
                        </div>
                        <!--<table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:<?php print $_SESSION['gtWidth']; ?>px;">
                            <tr>
                            <td align="center"><div style="padding:3px 9px 3px 9px;white-space:nowrap;"><a 
                            href="javascript:void(0);" onclick="galleryBatchUploadDiscard('mfu');" style="font-size:12px;"><img id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp; Cancel Batch Upload</a></div></td>
                            </tr>
                        </table>-->
                    </div><?php } ?>
                    <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" width="100%">
                        <tr>
                        <td align="center"><div style="padding:3px 9px 3px 9px;white-space:nowrap;"><a href="javascript:void(0);" 
                        onclick="<?php if($curPanel=='_gallery_uploads'){ ?>galleryBatchUploadDiscard();<?php } ?>galAddLine(1);" style="font-size:12px;"><img 
                        id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; Add New <?php print $gBtnTitle?ucwords($gBtnTitle):'Gallery Image'; ?></a><?php 
                        if(($curPanel=='_gallery_uploads' || $gMultiUploadOK) && !isMobileDevice()){ ?> &nbsp;&nbsp;<span style="font-weight:bold;">|</span>&nbsp;&nbsp; <a id="galleryBatchUploadShow"
                        href="javascript:galleryBatchUpload(<?php print $curPanel!='_gallery_uploads'?1:0; ?>);" style="font-size:12px;"><img 
                        id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_edit_norm.gif" border="0" alt="" />&nbsp; Batch Upload <?php print $gBatchTitle?ucwords($gBatchTitle):'Images'; ?></a><a id="galleryBatchUploadHide"
                        href="javascript:void(0);" onclick="galleryBatchUploadDiscard('mfu');" style="font-size:12px;display:none;"><img 
                        id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp; Cancel Batch Upload</a><?php } ?></div></td>
                        </tr>
                    </table>
                </div>
                <script type="text/javascript" src="/_js/galleryBuilder.js"></script>
                <script type="text/javascript">
                  //setup array of input elements for this gallery
                  galCkInputs=[['rTl','title'],['rAt','alt'],['rIm','image']<?php 
                  if($_SESSION['gHide']){ ?>,['rHd','hide']<?php } 
                  if($_SESSION['gSubtitle']){ ?>,['rSb','subtitle']<?php } 
                  if($_SESSION['gAssocOpt']){ ?>,['rOp','relopt']<?php } 
                  if($_SESSION['gSepThumb']){ ?>,['rTm','thumb']<?php } 
                  if($_SESSION['gOverlayImg']){ ?>,['rOl','overlay']<?php } 
                  if($_SESSION['gCrop']){ ?>,['rCw','cropW'],['rCh','cropH']<?php } ?>];
                  galCkImages=['image'<?php if($_SESSION['gSepThumb']){ ?>,'thumb'<?php } if($_SESSION['gOverlayImg']){ ?>,'overlay'<?php } ?>];
                  galSetupScript="_gallery_input.php";
                </script>
            </td></tr>
            </table>
        </td>
        </tr>
        <tr><td colspan="<?php print $gTblColCt; ?>" class="divTableAjaxBkgd" style="border-bottom:1px solid rgb(180,180,180);"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
        <input type="hidden" name="gFileTitle" id="gFileTitle" value="<?php print $_SESSION['gFileTitle']; ?>" />
        <input type="hidden" name="gThumbTitle" id="gThumbTitle" value="<?php print $_SESSION['gThumbTitle']; ?>" />
        <input type="hidden" name="gOverlayTitle" id="gOverlayTitle" value="<?php print $_SESSION['gOverlayTitle']; ?>" />
        <input type="hidden" name="gAllowFiles" id="gAllowFiles" value="<?php print $gAllowFiles?1:0; ?>" />
        <input type="hidden" name="gAllowMedia" id="gAllowMedia" value="<?php print $gAllowMedia?1:0; ?>" />
        <!--end image inputs-->
        <?php $gSetupHTML=ob_get_clean(); print $gSetupHTML;
	break;
	case 'display':
		if($newRow){print '<tr>';} ?>
        <td align="center">
            <input type="hidden" class="rowID" name="gal_rID_<?php print $rID; ?>" id="gal_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="gal_oldOrder_<?php print $rID; ?>" id="gal_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />
            <img onmouseover="opener.imageSwap('enter','galRemove_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','galRemove_<?php print $rID; ?>','popWin')" class="pointer" 
            name='galRemove_<?php print $rID; ?>' id='galRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="galRemoveLine('<?php print $rID; ?>',<?php print $_SESSION['galNoConfirm']?1:0; ?>);" />
        </td>
        <td align="center">
            <img onmouseover="opener.imageSwap('enter','galEdit_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','galEdit_<?php print $rID; ?>','popWin')" class="pointer" 
            name='galEdit_<?php print $rID; ?>' id='galEdit_<?php print $rID; ?>' src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="galEditLine('<?php print $rID; ?>',1,0);" />
        </td>
        <td align="center">
        	<?php if($rIm && $rIm!='New Upload'){ ?>
            <img onmouseover="opener.imageSwap('enter','galDwnld_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','galDwnld_<?php print $rID; ?>','popWin')" class="pointer" 
            name='galDwnld_<?php print $rID; ?>' id='galDwnld_<?php print $rID; ?>' src="/_images/shared/icon_dwnldLg_norm.png" alt="download" onclick="top.location='/_libs/file_download.php?fcdwn=1&src=<?php print $rIm; ?>';" />
            <?php }else{ ?>--<?php } ?>
        </td>
        <td align="center">
            <select class="orderSelect" name="gal_order_<?php print $rID; ?>" id="gal_order_<?php print $rID; ?>" onchange="galChangeOrder('<?php print $rID; ?>');">
                <?php if(!$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>
        <?php if(!empty($_SESSION['gHide'])){ ?>
        <td align="center">
            <?php print '<span style="color:#'.(!empty($rHd)?'660000':'006600').';">'.(!empty($rHd)?'HIDE':'&mdash;').'</span>'; ?>
            <input type="hidden" name="gal_hide_<?php print $rID; ?>" id="gal_hide_<?php print $rID; ?>" value="<?php print $rHd; ?>" />
        </td>
        <?php } if(empty($_SESSION['gNoCap']) || empty($_SESSION['gNoAlt']) || $_SESSION['gAssocOpt'] || $_SESSION['gSubtitle']){ ?>
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php 
            print ($rTl?nl2br($rTl):'').
            ($rSb?'<div class="bodySmallLiteGray" style="font-style:italic;'.($rTl?'margin-top:3px;':'').'">'.$rSb.'</div>':'').
            ($rAt?'<div class="bodySmallGreen" style="font-style:italic;'.($rTl||$rSb?'margin-top:3px;':'').'">'.($_SESSION['gVideoLinks']&&strpos($rAt,'http')===0?'Video':'Alt').': '.$rAt.'</div>':'').
            ($rOp?'<div class="bodySmallBlue" style="font-style:italic;'.($rTl||$rSb||$rAt?'margin-top:3px;':'').'">Option Image: '.$rOp.'</div>':''); ?>
            <input type="hidden" name="gal_title_<?php print $rID; ?>" id="gal_title_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rTl); ?>" />
            <input type="hidden" name="gal_subtitle_<?php print $rID; ?>" id="gal_subtitle_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rSb); ?>" />
            <input type="hidden" name="gal_alt_<?php print $rID; ?>" id="gal_alt_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rAt); ?>" />
            <input type="hidden" name="gal_relopt_<?php print $rID; ?>" id="gal_relopt_<?php print $rID; ?>" value="<?php print str_replace('"','&quot;',$rOp); ?>" />
        </td>
        <?php } if($_SESSION['gCrop']){ ?>
        <td align="center" class="bodyPlain" style="color:#41556c;"><?php print ($rCw?$cropOptsW[$rCw]:'Center').'<div style="margin-top:3px;padding-top:3px;border-top:1px solid #eee;">'.($rCh?$cropOptsH[$rCh]:'Center').'</div>'; ?>
            <input type="hidden" name="gal_cropW_<?php print $rID; ?>" id="gal_cropW_<?php print $rID; ?>" value="<?php print $rCw; ?>" />
            <input type="hidden" name="gal_cropH_<?php print $rID; ?>" id="gal_cropH_<?php print $rID; ?>" value="<?php print $rCh; ?>" />
        </td>
        <?php } ?>
        <td align="center" class="bodyBold">
        	<div id="imageUploadDiv_<?php print $rID; ?>">
			<?php 
			//if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
			//for new uploads, rIm will be the path to the upload ready icon
			if($rIm){ 
				if($rIm=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'image\');</script>';}
				else{
					print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg','noSearch'=>1)).'</a>';
					$rExt=strtolower(removeExt($rIm,0,1));
					if(strpos($_SESSION['mediaDef']['imageFormats'],$rExt)===false){
						$fileDisplayName=str_replace("_"," ",str_replace("-"," ",basename(removeExt($rIm,1,0))));
						print '<div style="font-weight:normal;font-size:10px;padding-top:3px;">'.$fileDisplayName.'</div>';
					}
				}
			}else{
				/*print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'hide\',\'image\');</script>';*/
        		print '<span class="bodySmallWarning">none</span>';
            } 
			?>
            </div>
            <input type="hidden" name="gal_image_<?php print $rID; ?>" id="gal_image_<?php print $rID; ?>" value="<?php print $rIm; ?>" />
        </td>
        <?php if($_SESSION['gSepThumb']){ ?>
        <td align="center" class="bodyBold">
        	<div id="thumbUploadDiv_<?php print $rID; ?>">
			<?php 
			//if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
			//for new uploads, rIm will be the path to the upload ready icon
			if($rTm){ 
				if($rTm=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'thumb\');</script>';}
				else{print '<a href="'.imageOutput(array('src'=>$rTm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rTm,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
			}else{
				/*print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'hide\',\'thumb\');</script>';*/
        		print '<span class="bodySmallLiteGray">none</span>';
            } 
			?>
            </div>
            <input type="hidden" name="gal_thumb_<?php print $rID; ?>" id="gal_thumb_<?php print $rID; ?>" value="<?php print $rTm; ?>" />
        </td>
        <?php } ?>
		<?php if($_SESSION['gOverlayImg']){ ?>
        <td align="center" class="bodyBold">
        	<div id="thumbUploadDiv_<?php print $rID; ?>">
			<?php 
			//if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
			//for new uploads, rIm will be the path to the upload ready icon
			if($rOl){ 
				if($rTm=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'overlay\');</script>';}
				else{print '<a href="'.imageOutput(array('src'=>$rOl,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rOl,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
			}else{
				/*print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'hide\',\'overlay\');</script>';*/
        		print '<span class="bodySmallLiteGray">none</span>';
            } 
			?>
            </div>
            <input type="hidden" name="gal_overlay_<?php print $rID; ?>" id="gal_overlay_<?php print $rID; ?>" value="<?php print $rOl; ?>" />
        </td>
        <?php } ?>
    	<?php if($newRow){print '</tr>';}
	break;
	case 'input':
		if($newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
			<input type="hidden" class="rowID" name="gal_rID_<?php print $rID; ?>" id="gal_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="gal_oldOrder_<?php print $rID; ?>" id="gal_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="galSaveEditLine('<?php print $rID; ?>',1,0);"><img 
			id='galSave_<?php print $rID; ?>' name='galSave_<?php print $rID; ?>' src="/_images/shared/icon_checkGreen.gif" border="0" alt="" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<?php #if(!$newRow){ ?>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="galCancelEditLine('<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id='galCancel_<?php print $rID; ?>' name='galCancel_<?php print $rID; ?>' src="/_images/shared/icon_closeThin.gif" border="0" alt="" />&nbsp;Cancel</a></div>
			<?php #} ?>
		</td>
        <td align="center">
        	<?php if($rIm && $rIm!='New Upload'){ ?>
            <img onmouseover="opener.imageSwap('enter','galDwnld_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','galDwnld_<?php print $rID; ?>','popWin')" class="pointer" 
            name='galDwnld_<?php print $rID; ?>' id='galDwnld_<?php print $rID; ?>' src="/_images/shared/icon_dwnldLg_norm.png" alt="download" onclick="top.location='/_libs/file_download.php?fcdwn=1&src=<?php print $rIm; ?>';" />
            <?php }else{ ?>--<?php } ?>
        </td>
         <td align="center" valign="top">
            <div class="fbTitles">Order:</div>
            <select class="orderSelect" name="gal_order_<?php print $rID; ?>" id="gal_order_<?php print $rID; ?>" onchange="galChangeOrder('<?php print $rID; ?>');"><!--<option value="join">join</option>-->
               <?php if(!$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
         </td>
         <?php if(!empty($_SESSION['gHide'])){ ?>
        <td align="center" valign="top">
            <div class="fbTitles">Hide:</div>
            <select name="gal_hide_<?php print $rID; ?>" id="gal_hide_<?php print $rID; ?>">
               <option value=""<?php print intval($rHd??0)==0?' selected':''; ?>>No</option>
               <option value="1"<?php print intval($rHd??0)!=0?' selected':''; ?>>Yes</option>
            </select>
            <?php /*<input type="checkbox" value="1" name="gal_hide_<?php print $rID; ?>" id="gal_hide_<?php print $rOp; ?>" <?php if(!empty($rHd)){print ' checked';} ?> />*/ ?>
        </td>
        <?php }  if(empty($_SESSION['gNoCap']) || empty($_SESSION['gNoAlt']) || $_SESSION['gAssocOpt'] || $_SESSION['gSubtitle']){ ?>
         <td align="left" valign="top">
		      <?php if(!$_SESSION['gNoCap']){ ?>
            	<div class="fbTitles" id="<?php print $rID; ?>_title_caption"><?php print $_SESSION['gCapTitle']; ?>:</div>
               <textarea name="gal_title_<?php print $rID; ?>" id="gal_title_<?php print $rID; ?>" style="width:96%;" rows="3"><?php print $rTl; ?></textarea>
            <?php }else{ ?>
            	<input type="hidden" name="gal_title_<?php print $rID; ?>" id="gal_title_<?php print $rID; ?>" value="" />
            <?php } if($_SESSION['gSubtitle']){ ?>
            	<div class="fbTitles" style="margin-top:3px;"><?php print $_SESSION['gSubtitle']; ?>:</div>
               <textarea name="gal_subtitle_<?php print $rID; ?>" id="gal_subtitle_<?php print $rID; ?>" style="width:96%;" rows="2"><?php print $rSb; ?></textarea>
            <?php }else{ ?>
            	<input type="hidden" name="gal_subtitle_<?php print $rID; ?>" id="gal_subtitle_<?php print $rID; ?>" value="" />
            <?php } if(!$_SESSION['gNoAlt']){ ?>
                <div class="fbTitles"<?php if(!$_SESSION['gNoCap']){?> style="margin-top:3px;"<?php } ?>>Img Alt Tag<?php print $_SESSION['gVideoLinks']?' or Video URL:':': <span style="font-weight:normal;">(for better SEO)</span>'; ?></div>
                <textarea name="gal_alt_<?php print $rID; ?>" id="gal_alt_<?php print $rID; ?>" style="width:96%;" rows="1"><?php print $rAt; ?></textarea>
			   <?php }else{ ?>
            	<input type="hidden" name="gal_alt_<?php print $rID; ?>" id="gal_alt_<?php print $rID; ?>" value="" />
            <?php } if($_SESSION['gAssocOpt']){ ?>
                <div class="fbTitles"<?php if(!$_SESSION['gNoCap']||!$_SESSION['gNoAlt']){?> style="margin-top:3px;"<?php } ?>>Related Opt Title (if any):</div>
                <textarea name="gal_relopt_<?php print $rID; ?>" id="gal_relopt_<?php print $rID; ?>" style="width:96%;" rows="1"><?php print $rOp; ?></textarea>
			   <?php }else{ ?>
            	<input type="hidden" name="gal_relopt_<?php print $rID; ?>" id="gal_relopt_<?php print $rOp; ?>" value="" />
            <?php } ?>
        </td>
        <?php } if($_SESSION['gCrop']){ ?>
		<td align="left" valign="top">
			<div class="fbTitles">Crop Focus:</div>
            <div style="padding-top:3px;"><div style="padding-bottom:3px;">Width Crop:</div><select name="gal_cropW_<?php print $rID; ?>" id="gal_cropW_<?php print $rID; ?>" style="width:96%;"><?php #error_log('rCw: '.$rCw);
				foreach($cropOptsW as $cropPerc => $cropTitle){print '<option value="'.$cropPerc.'"'.($rCw==$cropPerc||(!$rCw && $cropPerc=='50%')?' selected':'').'>'.$cropTitle.'</option>';}
				 ?></select>
            </div>
             <div style="padding-top:5px;"><div style="padding-bottom:3px;">Height Crop:</div><select name="gal_cropH_<?php print $rID; ?>" id="gal_cropH_<?php print $rID; ?>" style="width:96%;"><?php 
				foreach($cropOptsH as $cropPerc => $cropTitle){print '<option value="'.$cropPerc.'"'.($rCh==$cropPerc||(!$rCh && $cropPerc=='50%')?' selected':'').'>'.$cropTitle.'</option>';}
				 ?></select>
            </div>
		</td>
		<?php } ?>
        <td align="center" valign="top">
			<div class="fbTitles" id="<?php print $rID; ?>_title_file"><?php print $_SESSION['gFileTitle']; ?>:</div>
        	<div id="imageUploadDiv_<?php print $rID; ?>" style="position:relative;">
			<?php 
            //if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show upload inputs
			//for new uploads, rIm will be the path to the upload ready icon
            if($rIm){ 
				if($rIm=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'image\');</script>';}
				else{
					print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg','noSearch'=>1)).'</a>';
					$rExt=removeExt($rIm,0,1);
					if(strpos($_SESSION['mediaDef']['imageFormats'],$rExt)===false){
						$fileDisplayName=str_replace("_"," ",str_replace("-"," ",basename(removeExt($rIm,1,0))));
						print '<div style="font-weight:normal;font-size:10px;padding-top:3px;">'.$fileDisplayName.'</div>';
					}
				}
            }else{ 
				print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'show\',\'image\');</script>';
			}
			?>
            </div>
            <?php if($rIm){ print '<div id="gal_image_new_'.$rID.'" style="padding-top:4px"><a href="javascript:galUploadNew(\''.$rID.'\',\'image\');">+ Upload New</a></div>'; } ?>
            <input type="hidden" name="gal_image_<?php print $rID; ?>" id="gal_image_<?php print $rID; ?>" value="<?php print $rIm?$rIm:""; ?>" />
        </td>
    	<?php if($_SESSION['gSepThumb']){ ?>
        <td align="center" valign="top">
			<div class="fbTitles"><?php print $_SESSION['gThumbTitle']; ?>:</div>
        	<div id="thumbUploadDiv_<?php print $rID; ?>">
			<?php 
			//if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
			//for new uploads, rIm will be the path to the upload ready icon
			if($rTm){ 
				if($rTm=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'thumb\');</script>';}
				else{print '<a href="'.imageOutput(array('src'=>$rTm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rTm,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
			}else{
				print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'show\',\'thumb\');</script>';
            } 
			?>
            </div>
            <?php if($rTm){ print '<div id="gal_thumb_new_'.$rID.'" style="padding-top:4px"><a href="javascript:galUploadNew(\''.$rID.'\',\'thumb\');">+ Upload New</a></div>'; } ?>
            <input type="hidden" name="gal_thumb_<?php print $rID; ?>" id="gal_thumb_<?php print $rID; ?>" value="<?php print $rTm?$rTm:""; ?>" />
        </td>
        <?php } ?>
        <?php if($_SESSION['gOverlayImg']){ ?>
        <td align="center" valign="top">
			<div class="fbTitles"><?php print $_SESSION['gOverlayTitle']; ?>:</div>
        	<div id="overlayUploadDiv_<?php print $rID; ?>">
			<?php 
			//if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
			//for new uploads, rIm will be the path to the upload ready icon
			if($rOl){ 
				if($rOl=='New Upload'){print '<script type="text/javascript">galUploadSelected(\''.$rID.'\',\'overlay\');</script>';}
				else{print '<a href="'.imageOutput(array('src'=>$rOl,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rOl,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
			}else{
				print '<script type="text/javascript">galUploadInput(\''.$rID.'\',\'show\',\'overlay\');</script>';
            } 
			?>
            </div>
            <?php if($rOl){ print '<div id="gal_overlay_new_'.$rID.'" style="padding-top:4px"><a href="javascript:galUploadNew(\''.$rID.'\',\'overlay\');">+ Upload New</a></div>'; } ?>
            <input type="hidden" name="gal_overlay_<?php print $rID; ?>" id="gal_overlay_<?php print $rID; ?>" value="<?php print $rOl?$rOl:""; ?>" />
         </td>
         <?php } 
         if(!empty($_SESSION['gDynamicInputTitles'])){ //7-29-25 TLC - this is now optional ?>
            <script type="text/javascript">
               if($("#<?php print $rID; ?>_title_caption").length>0){$("#<?php print $rID; ?>_title_caption").html($("#gFileTitle").val()+" <?php print $_SESSION['gCapTitle']; ?>:");}
               if($("#<?php print $rID; ?>_title_file").length>0){$("#<?php print $rID; ?>_title_file").html($("#gFileTitle").val()+":");}
            </script>
        <?php } if($newRow){print '</tr>';}
	break;
}

















?>