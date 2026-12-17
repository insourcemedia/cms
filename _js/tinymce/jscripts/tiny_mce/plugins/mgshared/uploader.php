<?php
//if a new file was uploaded, first attempt to make the thumbnail and screen sizes of that file
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); 
extract($_FILES);
$warning=""; $uploadOK=0; $varList=array('addFile','mg','mt','ms','mc','md','pst'); #accessData('setupPrefs','master'); sitePanelSetup(); mediaDefSetup(); - done in _setup.php now
//clean any provided variables
foreach($varList as $curItem){
	$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);
}
#function checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0){
//if this is a mediaSelect call, do the database update here and return the appropriate HTML for editor insertion
if($mg=='mediaSelect'){ //mg:'mediaSelect',mt:mTitle,ms:srcType,mc:mCode   
	//if this is a new media item, insert it into the database here - this will only be true for url and embed media types - file uploads will already have records created when uploaded
	if($ms!='existing'){ unset($curDispOrder);
		//convert mediaLinks to embed code if needed
		if($ms=='url'){$mc=mediaLink2embed($mc); $ms='embed';}
		$qStr="(`id`,`action`,`title`,`sourceType`,`approved`,`isMedia`,`tStamp`,`embedCode`";
		if(!@$_SESSION['sitePanels']['_media_uploads']['categorized'] && !@$_SESSION['sitePanels']['_media_uploads']['noDispOrder']){
			$qStr.=",`dispOrder`"; $curDispOrder=processDB('queryRowCt',("SELECT `id` FROM `_media_uploads`")); 
		}
		$qStr="INSERT INTO `_media_uploads` ".$qStr.") VALUES ('0','media|_media_uploads','".escapeString($mt)."','".escapeString($ms)."','1','1','".time()."','".escapeString($mc)."'".(isset($curDispOrder)?",'".($curDispOrder+=1)."'":'').')';
		$res=processDB('query',$qStr);
		$mID=processDB('insertID');
	}else{ //if this was an existing media record continue here
		$mCode=explode('|',$mc); $ms=$mCode[0]; $mID=$mCode[1]; $fSrc=$mCode[2]; $tSel=$mCode[3]; //$mCode = upload | rID | imgPathForSelectSetup | selectedThumbnailForUploadType
		if($ms=='upload'){ //if this was a file upload, generate the current selected myimg_src and myimg_play images and update the database with these image paths
			if($tSel=='' || $tSel=='none'){
				$tSrc="";
				$pSrc="";
			}else{
				$tSrc="/_uploads/_media_images/_source/".$fSrc."-".$tSel.".jpg"; //$tSrc="/_uploads/_media_images/_source/".removeExt(basename($fSrc),1,0)."-".$tSel.".jpg";
				$pSrc=generateAssetImg($tSrc);
			}
			$res=processDB('query',"UPDATE `_media_uploads` SET `mediaThumbSelect`='".escapeString($tSel)."',`myimg_src`='".escapeString($tSrc)."',`myimg_play`='".escapeString($pSrc)."' WHERE `id`='".$mID."'");
		}
	}
	//now setup and return display HTML based on current $mID record
	$mRow=processDB('queryAssoc',"SELECT * FROM `_media_uploads` WHERE `id`='".$mID."' LIMIT 1");
	#error_log($mID.' - '.'media|'.$mID.'|_media_uploads'.' - '.($md=='embed'?'mediaEmbed':'href').' - '.$mt);
	$html=prepActionLink($mID,'media|'.$mID.'|_media_uploads',($md=='embed'?'mediaEmbed':'href'),$mt);
	//if this is an overlay, add the anchor and title or image to the current overlay link
	if($md=='overlay'){
		$html='<a href="'.$html.'">';
		if(!$pst && $mRow['myimg_play']){ //use an image as the link IF there is NOT preselected text from the editor
			$imgData=@getimagesize($_SERVER['DOCUMENT_ROOT'].$mRow['myimg_play']);
			$html.='<img src="'.$mRow['myimg_play'].'" width="'.$imgData[0].'" height="'.$imgData[1].'" alt="media overlay" />';
		}else{
			$html.=$mt;
		}
		$html.='</a>';
	}
	$html=str_replace('__EMBED__','',$html);
	print $html; exit;
}
?>
<!--<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">-->
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
    <!--<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">-->
    <meta http-equiv="X-UA-Compatible" content="IE=7" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <link href="/_css/shared.css" rel="stylesheet" type="text/css" />
    <!--<script type="text/javascript" src="/_js/jquery/jquery-1.3.2.min.js"></script>-->
    <script type="text/javascript" src="/_js/jquery/jquery-1.7.1.min.js"></script>
    <script language="JavaScript" type="text/javascript">
		//function to process file upload
		function uploadNow(){
			//alert('upload now');
			if($("#fileUpload__new").val()==''){
				alert('Please select a file to upload');
				return;
			}else{
				//this step covers a safari issue with hanging onto server connections, and not allowing a form to be submitted
				$.ajax({async:false, url:"/_libs/close_connection.php", success:function(){/*alert('connection reset complete');*/}, error: function(){/*alert('Sorry, unable to process selection');*/}});
				//alert('put up warning');
				$("#uploadWait").css("display","block");
				$("#addFile").val(1);
				$("#uploadForm").submit();
			}
		}
		<?php
		//update the default image size if needed
		if($mg=='image' && $_SESSION['masterPrefs']['defImgSize']){print "\n window.parent.defImgSize=".$_SESSION['masterPrefs']['defImgSize'].";\n";}
		//process uploaded file if needed
		if($addFile){
			//setup upload folder and allowed extensions according to the resource type we're managing
			switch($mg){
				case 'image': $uploadFolder='_image_uploads'; $allowedExt=$_SESSION['mediaDef']['imageFormats']; break;
				case 'media': $uploadFolder='_media_uploads'; $allowedExt=$_SESSION['mediaDef']['mediaFormats']; break;
				case 'file': 
					$uploadFolder=@$_SESSION['sitePanels']['_media_uploads'] && !@$_SESSION['sitePanels']['_file_uploads']?'_media_uploads':'_file_uploads';
					$allowedExt=$_SESSION['mediaDef']['fileFormats'];
				break;
			}
			//process the uploaded file
			$uploadReturn=uploadFile(array('keepName'=>1,'uploadName'=>0,'overwriteOK'=>0,'inputName'=>'fileUpload',
			'useSrcFormat'=>1,'createImages'=>'','noEnlarge'=>0,'uploadFolder'=>$uploadFolder,'allowedExt'=>$allowedExt));
			//if the upload was unsuccessful, show the error message
			if(@$uploadReturn[0]==0 && @$uploadReturn[2]){
				$uploadOK=0; $warning=$uploadReturn[2]; 
			}else{ //for successful uploads, route continuing action based on $mg value
				$uploadOK=1; $warning="Upload Complete"; $srcPath=$uploadReturn[1];  
				if($mg=='image'){
					$imgData=editorImgOptsPrep($srcPath); $warning.=" : Loading Details"; 
					?>window.parent.imgSourceSelectCH("<?php print $imgData; ?>");<?php 
				}elseif($mg=='file'||$mg=='media'){	
					$fTitle=prepFileTitle($srcPath);
					//also attempt to update the database with this file or media upload - if type specific table is not found, use _media_uploads (which may house both files and media)
					$table=table_exists('_'.$mg.'_uploads')?'_'.$mg.'_uploads':(table_exists('_media_uploads')?'_media_uploads':'');
					if($table){ 
						$res=updateUploadTbl($table,$fTitle,$srcPath);
						//return the path to the newly uploaded file record if the database update was successful
						if($res){ 
							if($mg=='file'){ ?>window.parent.fileUploadCH("<?php print prepActionLink(0,'file|'.processDB('insertID').'|'.$table,"href"); ?>","<?php print $fTitle; ?>");<?php }
							if($mg=='media'){ ?>window.parent.fileUploadCH("upload|<?php print processDB('insertID').'|'.removeExt(basename($srcPath),1,0); ?>","<?php print $fTitle; ?>");<?php }
						}
					}
				}
			}
		} 
		
		function updateUploadTbl($table,$fTitle,$srcPath){
			### THIS UPDATE CODE ADAPTED FROM PANEL_PROCESS.PHP UPDATE CODE - PERHAPS COMBINE AT SOME POINT ###
			//get a list of all current field names in this table
			$res=0; $checkCols=array(); $insertCols=array('libfile_1','libimg_1','myfile_1','myimg_1'); $insertCol=""; unset($curDispOrder);
			$colCheck=processDB('query',"SELECT * FROM `".$table."` LIMIT 1");
			while($curColObj=processDB('field',$colCheck)){array_push($checkCols,$curColObj->name);}
			//determine column to update
			foreach($insertCols as $curCol){if(in_array($curCol,$checkCols)){$insertCol=$curCol;break;}}
			if($insertCol){
				//determine whether or not the current table has a dispOrder column, and set the starting dispOrder value if needed - ONLY used in non-categorized dispOrder situations
				if(in_array('dispOrder',$checkCols) && !@$_SESSION['sitePanels'][$table]['categorized'] && !@$_SESSION['sitePanels'][$table]['noDispOrder']){
					$curDispOrder=processDB('queryRowCt',("SELECT `id` FROM `".$table."`"));
				}
				//indicate whether or not this is a media upload
				$isMedia=strpos($_SESSION['mediaDef']['mediaFormats'],removeExt(basename($srcPath),0,1))!==false?1:0;
				//if this IS a media upload, begin compression here, using default compression values, and create the thumbnail image options
				//if($isMedia){$myImgSrc$myImgPlay}
				//generate the query string and update the database
				$qString="INSERT INTO `".$table."` (`id`,".(in_array('isMedia',$checkCols)?"`isMedia`,":"").(in_array('sourceType',$checkCols)?"`sourceType`,":"").
				//(in_array('myimg_src',$checkCols)?"`myimg_src`,":"").(in_array('myimg_play',$checkCols)?"`myimg_play`,":"").
				(in_array('action',$checkCols)?"`action`,":"").(in_array('title',$checkCols)?"`title`,":"")."`".$insertCol."`,".
				(isset($curDispOrder)?"`dispOrder`,":"").(in_array('approved',$checkCols)?"`approved`,":"")."`tStamp`)";
				$qString.=" VALUES('0','".(in_array('isMedia',$checkCols)?$isMedia."','":"").(in_array('sourceType',$checkCols)?"upload','":"").
				//(in_array('myimg_src',$checkCols)&&$myImgSrc?$myImgSrc."','":"").(in_array('myimg_play',$checkCols)&&$myImgPlay?$myImgPlay."','":"").
				(in_array('action',$checkCols)?($isMedia?'media':'file')."|".$table."','":"").(in_array('title',$checkCols)?escapeString($fTitle)."','":"").escapeString($srcPath)."','".
				(isset($curDispOrder)?($curDispOrder+=1)."','":"").(in_array('approved',$checkCols)?"1','":"").time()."')";
				$res=processDB('query',$qString);
			}
			return $res;
		}
		?>
    </script>
    <style type="text/css">
		input,select{margin:0px;margin-left:1px;}
    </style>
</head>
<body leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
    <!--upload warning div-->
    <div name="uploadWait" id="uploadWait" style="background-color:#fff;display:none;position:absolute;left:0px;right:0px;z-index:2;padding-top:2px;height:28px;width:270px;">
        <img src="/_images/shared/_loading/circle-arrows.gif" style="float:left;margin-left:5px;" align="middle"><div 
        style="float:left;margin-left:9px;font-size:12px;font-family:Verdana, Arial, Helvetica, sans-serif;color:#6a0000;font-weight:bold;">FILE UPLOADING ...</div>
     </div>
     <?php if($warning){ #show the upload warning if one was set ?>
     <div name="uploadAlert" id="uploadAlert" style="background-color:#fff;display:block;position:absolute;left:0px;right:0px;z-index:4;padding-top:2px;height:28px;width:270px;cursor:pointer;"
     	onclick="$('#uploadAlert').css('display','none');">
        <img src="/_images/shared/icon_<?php print $uploadOK?'success':'alert'; ?>.png" style="float:left;margin-left:5px;" width="18px" height="16" align="middle"><div 
        style="white-space:nowrap;margin-left:28px;height:14px;overflow:hidden;position:relative;top:1px;font-size:11px;font-family:Verdana, Arial, Helvetica, sans-serif;color:#<?php print $uploadOK?'005b02':'ff0000'; ?>;font-weight:normal;"
        ><?php print $warning; ?></div>
     </div>
     <script type="text/javascript">
	 	setTimeout(function(){$("#uploadAlert").fadeOut(600);},2000);
	 </script>
     <?php } ?>
    <!--content div-->
    <div name="contentDiv" id="contentDiv" style="position:absolute;width:270px;height:30px;">
        <form action="<?php print $_SERVER['PHP_SELF']; ?>" method="post" enctype="multipart/form-data" name="uploadForm" id="uploadForm" style="margin-top:1px;">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?php print intval(ini_get('upload_max_filesize'))*1024*1024; ?>" />
            <input type="hidden" name="addFile" id="addFile" value="0" />
            <input type="hidden" name="mg" id="mg" value="<?php print $mg; ?>" />
            <input type="file" name="fileUpload__new" id="fileUpload__new" class="fileBtn" onchange="uploadNow();" />
        </form>
    </div>
</body>
</html>

