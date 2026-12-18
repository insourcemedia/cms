<?php

//5-24-23 NFI -libheif must be installed OR ImageMagick must be compiled with .heic support for this to work
//https://github.com/strukturag/libheif
//https://eplt.medium.com/5-minutes-to-install-imagemagick-with-heic-support-on-ubuntu-18-04-digitalocean-fe2d09dcef1 -> ./configure --with-heic=yes --with-webp=yes 
function heicConvert($srcPath){ #error_log('heic convert for '.$srcPath);
   $quality=$_SESSION['mediaDef']['heicQuality']?$_SESSION['mediaDef']['heicQuality']:90;
   $svPath=removeExt($srcPath,1).'.jpg'; #removeExt($fileName,$returnName=0,$returnExt=0,$removeEnc=0,$extToLower=0)
   if(accessData('libheif')){ 
      if(!accessData('liveServer')){ //12-19-25 - almalinux heic-convert is python and formatted differently
         #error_log(accessData('libheif')." -q ".$quality." ".escapeshellarg($srcPath)." ".escapeshellarg($svPath));
         exec(accessData('libheif')." -q ".$quality." ".escapeshellarg($srcPath)." ".escapeshellarg($svPath));
      }else{
         #error_log(accessData('libheif')." -q ".$quality." -f jpg ".escapeshellarg($srcPath));
         exec(accessData('libheif')." -q ".$quality." -f jpg ".escapeshellarg($srcPath));
      }
   }else{
      exec(accessData('imageMagick')."convert ".escapeshellarg($srcPath)." -background white -flatten -strip -colorspace RGB -quality ".$quality." ".escapeshellarg($svPath));
   }
   if(file_exists($svPath) && file_exists($srcPath)){unlink($srcPath); return $svPath;} //remove original file if new file was successfully created
   else{return $srcPath;} //if new image creation failed, return the original source path
}

function webpImagesOK(){ //https://stackoverflow.com/questions/18164070/detect-if-browser-supports-webp-format-server-side
	if(!isset($GLOBALS['webpOK'])){$GLOBALS['webpOK']=$_SERVER['HTTP_ACCEPT']=='*/*'||stripos($_SERVER['HTTP_ACCEPT'],'image/webp')!==false?1:0;} // */* is a wildcard meaning anything is OK
   return $GLOBALS['webpOK'];
}

function webpConvertImg($srcPath="",$svDir=""){
   $svPath=$srcPath;
   if(webpImagesOK() && strpos($srcPath,'_uploads')!==false){ //only convert images in the _uploads directory
      $srcPath=str_replace($_SERVER['DOCUMENT_ROOT'],'',$srcPath); //make sure we have a site relative path (it may already be relative)
      $quality=$_SESSION['mediaDef']['webpQuality']?$_SESSION['mediaDef']['webpQuality']:75;
      $nmBits=removeExt($srcPath,1,1,1,1);
      if($nmBits[1]!='webp' && in_array($nmBits[1],array('jpg','png','tif'))){
         $svPath=($svDir?str_replace('/_source/','/'.$svDir.'/',$nmBits[0]):$nmBits[0]).'.webp';
         //create a webp image if one doesn't exist or it is older than the source image
         if(!file_exists($_SERVER['DOCUMENT_ROOT'].$svPath) || filemtime($_SERVER['DOCUMENT_ROOT'].$svPath)<filemtime($_SERVER['DOCUMENT_ROOT'].$srcPath)){#error_log('create webp for '.$srcPath);
            $cwebp=accessData('cwebp')?accessData('cwebp'):'cwebp'; //use cwebp full executable path if available
            if($nmBits[1]=='jpg'||$nmBits[1]=='tif'){exec($cwebp." -q ".$quality." ".escapeshellarg($_SERVER['DOCUMENT_ROOT'].$srcPath).' -o '.escapeshellarg($_SERVER['DOCUMENT_ROOT'].$svPath));}
            if($nmBits[1]=='png'){exec($cwebp." -lossless ".escapeshellarg($_SERVER['DOCUMENT_ROOT'].$srcPath).' -o '.escapeshellarg($_SERVER['DOCUMENT_ROOT'].$svPath));}
         }
      }
   }
   return $svPath;
}

//2-7-22 - function to detect webp image support and convert indicated images - updated for CavCom and used in site-functions.php processActionContent() function
## SEE CavCom _responsive-callout-cycle-CC.php script for webp conversion usage for primary hero callouts ##
function webpConvert($actContent='',$convertImgs=0){ #error_log('run webpConvert');
	#if(!$actContent){return webpImagesOK();} //DONT return true or false here since we MAY be providing an empty actionContent string, and DONT want "1" returned.. not sure why this is setup
	#else
   if(webpImagesOK()){ //continue if webp images are allowed
		$actContent=str_replace('.webp.jpg','.webp',str_replace('.webp.png','.webp',$actContent)); //first update image suffix for any images in the content which indicate they already have a webp version available - so we avoid re-creating webp below
		if($convertImgs){ //4-6-22 add dynamic webp conversion for any png and jpg images found in the $actContent string - CavCom
			$exts=array('.jpg','.png','.tif'); $brackets=array('"'=>'"','('=>')'); #$quality=$_SESSION['mediaDef']['webpQuality']?$_SESSION['mediaDef']['webpQuality']:75;
			foreach($exts as $ext){
				foreach($brackets as $l => $r){
					$imgs=explode($ext.$r,$actContent);
					if(count($imgs)>1){
						$newContent="";
						for($i=0;$i<(count($imgs)-1);$i++){
							$implodeExt=$ext;
							$img=explode($l,$imgs[$i]);
							$img=$img[count($img)-1];
                     $srcPath=$_SERVER['DOCUMENT_ROOT'].$img.$ext;
							if(strpos($img,'/')===0 && strpos($img,'/_images/')===false && file_exists($srcPath)){#error_log('attempt webp convert: '.$img.$ext); //only process relative images
                        $newPath=webpConvertImg($srcPath);
								$implodeExt='.webp';
							}
							$newContent.=$imgs[$i].$implodeExt.$r;
						}
						$actContent=$newContent.$imgs[count($imgs)-1];
					}
				}
			}
		}
	}
	return $actContent;
}

//function to check image orientation
function checkImageOrientation($srcPath,$srcData){
	$imgRotateDeg=0;
	if(function_exists('exif_read_data')){
		if(@$exif=exif_read_data($srcPath)){ #foreach ($exif as $key => $section) {error_log("$key.$name: $section");}
         if($exif['Model']!='DSLR-A200'){ #SOMETHING is wonky with SONY DSLR-A200 orientation 8 - correcting for this orientation returns an incorrectly rotated image (on cscshelter.org)
            @$ort=$exif['Orientation'];
            switch(@$ort){
               case 3: $imgRotateDeg=180; break; //rotate 180 deg
               case 6: $imgRotateDeg=90; break; //rotate right 90 deg
               case 8: $imgRotateDeg=-90; break; //rotate left 90 deg
            }
         }
		}
		//switch the width and height values if provided and the source image needs to be rotated 90 degrees
		if($srcData && abs($imgRotateDeg)==90){$tmp=$srcData[0];$srcData[0]=$srcData[1];$srcData[1]=$tmp;}
	}
	return $srcData?array($imgRotateDeg,$srcData):$imgRotateDeg;
}

//function to prep image editor sizing options
function editorImgOptsPrep($srcPath){
	//prepare all default size option dimensions for the current image
	$srcData=getimagesize($_SERVER['DOCUMENT_ROOT'].$srcPath);
	//see if image width and height need to be swapped
	$imgRotateData=checkImageOrientation($_SERVER['DOCUMENT_ROOT'].$srcPath,$srcData);
	$srcData=$imgRotateData[1];
	$maxW=$_SESSION['mediaDef']['editor']['maxW'];
	$maxH=$_SESSION['mediaDef']['editor']['maxH'];
	//setup size options
	$large=resizeRect($srcData[0],$srcData[1],$maxW,$maxH,0,0,0);
	$medium=resizeRect($srcData[0],$srcData[1],($maxW/2),($maxH/2),0,0,0);
	$small=resizeRect($srcData[0],$srcData[1],($maxW/4),($maxW/4),0,0,0);
	//retStr=local filepath | source size | large size | medium size | small size 
	$retStr=$srcPath.'|'.$srcData[0].'-'.$srcData[1].'|'.$large[0].'-'.$large[1].'|'.$medium[0].'-'.$medium[1].'|'.$small[0].'-'.$small[1];
	return $retStr;
}

//function to calculate new image dimensions
function resizeRect($curW=0,$curH=0,$maxW=0,$maxH=0,$cropToW=0,$cropToH=0,$noEnlarge=0){
	#error_log('curW: '.$curW.', curH: '.$curH.', maxW: '.$maxW.', maxH: '.$maxH.', cropToW: '.$cropToW.', cropToH: '.$cropToH.', noEnlarge:'.$noEnlarge);
	$newSize=array();
   $curW=intval($curW);
   $curH=intval($curH);
   $maxW=intval($maxW);
   $maxH=intval($maxH);
	if($curW>0 && $curH>0 && $maxH>0 && $maxW>0){
		$hRatio=$curH/$maxH;
		$wRatio=$curW/$maxW;
		if($hRatio>$wRatio){
			$newSize[0]=ceil($curW*($maxH/$curH)); //5-16-25 use ceil so we don't ever end up with zero
			$newSize[1]=$maxH;
		}else{
			$newSize[0]=$maxW;
			$newSize[1]=ceil($curH*($maxW/$curW)); //5-16-25 use ceil so we don't ever end up with zero
		}
		//set default x & y crop values to 0
		$newSize[2]=0; $newSize[3]=0;
		//if cropToH or cropToW were sent, set crop variables as needed
		if(!$noEnlarge){
			if($cropToW && $newSize[0]!=$maxW){
				//if we are here, by definition this image is taller than wide, since maxW was not reached
				$croppedH=$curW*($maxH/$maxW);
				$newSize[3]=($curH-$croppedH)/2;
				$newSize[0]=$maxW;
			}
			if($cropToH && $newSize[1]!=$maxH){
				//if we are here, by definition this image is wider than tall, since maxH was not reached
				$croppedW=$curH*($maxW/$maxH);
				$newSize[2]=($curW-$croppedW)/2;
				$newSize[1]=$maxH;
			}
		}
	}
	//var_dump($result)."<br>";
	return $newSize;
}

//function to create an embedded video  player
function embedMedia($src="",$mWidth=0,$mHeight=0,$auto=0,$abs=0,$rowID=0,$codeDisp=0,$poster="",$wmode="",$noControls=0,$S3=0){ #error_log('embed, mWidth: '.$mWidth);
	//decrypt source if needed
	if(strpos($src,'enc|')===0){$src=decryptData(accessData('encstr'),str_replace('enc|','',$src));}
	//setup variables
	$mediaID='media_'.createID(8); $sourceExt=strtolower(removeExt($src,0,1)); $code="";
	//setup default width and height for audio or video media if nothing was sent
	if(!$mWidth || !$mHeight){
		if(strpos($_SESSION['mediaDef']['aPlayFormats'],$sourceExt)!==false){
			$mWidth=200; $mHeight=20;
		}elseif(strpos($_SESSION['mediaDef']['vPlayFormats'],$sourceExt)!==false){#error_log('checking: '.$src);
			$vHD=checkVideoHD($src);
			//setup display width & height - use the provided width and height if provided
			$mHeight=$_SESSION['mediaDef']['video'.($vHD>0?'HD':'')]['maxH'];
			$mWidth=$vHD==2?intval(($mHeight/16)*9):$_SESSION['mediaDef']['video'.($vHD>0?'HD':'')]['maxW'];
		}else{
			$mWidth=$_SESSION['mediaDef']['videoHD']['maxW'];
			$mHeight=$_SESSION['mediaDef']['videoHD']['maxH'];
      }
	}
	//return embed code dependent on file type
	switch($sourceExt){
		//dew player
		case 'mp3':
			$code='<audio controls controlsList="nodownload"'.($auto?' autoplay':'').' style="width:100%;"><source src="'.$src.'" type="audio/mpeg">Sorry, your browser does not support the audio element</audio>';
		break;
		//quicktime 
		case "aif":
		case "aiff":
		case "m4a":
		case "mov":
		case "mpg":
		case "mpeg":
			$mHeight+=16;
			$code='<script language="JavaScript" type="text/javascript" src="'.($abs?siteHostURL():'').'/_js/qtembed.js"></script><script language="JavaScript" type="text/javascript">';
			$code.='QT_WriteOBJECT("'.$src.'", "'.$mWidth.'", "'.$mHeight.'", "","autoplay","'.($auto?'true':'false').'","controller","true","loop","false","scale","Aspect","target","myself","type","audio/quicktime");';
			$code.='</script><noscript>You must have JavaScript enabled<br />to play this audio clip.</noscript>';
		break;
		//windows media
		case "wmv":
		case "avi":
		case 'wav':
			$mHeight+=46;
			$code='<object id="MediaPlayer" width='.$mWidth.' height='.$mHeight.' classid="CLSID:22D6f312-B0F6-11D0-94AB-0080C74C7E95" standby="Loading Windows Media Player components..." type="application/x-oleobject" codebase="http://activex.microsoft.com/activex/controls/mplayer/en/nsmp2inf.cab#Version=6,4,7,1112">';
			$code.='<param name="autoStart" value="'.($auto?'true':'false').'">';
			$code.='<param name="fileName" value="'.$src.'">';
			$code.='<embed type="application/x-mplayer2 pluginspage="http://microsoft.com/windows/mediaplayer/en/download/" name="mediaPlayer" width="'.$mWidth.'" height="'.$mHeight.'" src="'.$src.'" autostart="'.($auto?'true':'false').'"></embed>';
			$code.='</object>';
		break;
		//HTML5
      case "ogg":
		case "mp4":
		case "m4v":
			$mHeight+=20;
			//if playback is requested, and this is an apple device, playback an HTML5 video stream
			if(strpos("mp4 m4v",$sourceExt)!==false && $codeDisp=='iframe'){ //this only works with _media_upload table, since only the rowID is supplied, without a table name
				$code='<iframe width="'.$mWidth.'" height="'.$mHeight.'" src="'.($abs?siteHostURL():'').'/_libs/media_embed.php?'.
				urlencode(base64_encode($rowID).'|'.$mWidth.'|'.($mHeight-20).'|'.($wmode?$wmode:'').'|'.($noControls?'1':'')).'" style="max-width:100%;" frameborder="0" scrolling="no" allowfullscreen></iframe>';
			}elseif(strpos("mp4 m4v",$sourceExt)!==false && $codeDisp=='playback'/*&& (isAppleDevice() || isMobileDevice())*/){ #error_log('video tag setup');
				//convert the source to a direct play media_embed URL so the actual video source path is never seen AND add a timestamp so this link CANNOT BE REUSED if copied from a browser
				$_SESSION['openVideoStream']=$src;//taken from media_embed.php - MAS 5-17-21 - protectMediaEmbeds will require a match against the openVideoStream session to play
				$dpSrc=urlencode(base64_encode('enc|'.encryptData(accessData('encstr'),time().'|'.$src.($S3?'|S3':(accessData('protectMediaEmbeds')?'':'|1'))))); 
				$code='<video'.($noControls?'':' controls').' controlsList="nodownload" id="videoEmbedObj"'.($auto?' autoplay':'').($poster?' poster="'.$poster.'"':'').' width="'.$mWidth.'" height="'.($mHeight-20).'">
				<source src="/_libs/media_embed.php?dp='.$dpSrc.'" type="video/mp4" /></video>';
			}elseif(strpos("mp4 m4v",$sourceExt)!==false && $rowID>0){ //this is ONLY used for code display, so add the textarea html here
				$code='<table cellspacing="3" cellpadding="0" border="0"><tr><td><div style="font-weight:bold;background:#ccc;padding:3px;">Larger Embed Code</div>';
				$code.='<textarea style="width:150px;height:100px;"><iframe width="'.$mWidth.'" height="'.$mHeight.'" src="'.($abs?siteHostURL():'').'/_libs/media_embed.php?'.
				urlencode(base64_encode($rowID).'|'.$mWidth.'|'.($mHeight-20).'|'.($wmode?$wmode:'').'|'.($noControls?'1':'')).'" style="max-width:100%;" frameborder="0" scrolling="no" allowfullscreen></iframe></textarea>';
				$code.='</td><td><div style="font-weight:bold;background:#ccc;padding:3px;">Smaller Embed Code</div>';
				$smW=intval(($mWidth/3)*2); $smH=intval((($mHeight-20)/3)*2);
				$code.='<textarea style="width:150px;height:100px;"><iframe width="'.$smW.'" height="'.($smH+20).'" src="'.siteHostURL().'/_libs/media_embed.php?'.
				urlencode(base64_encode($rowID).'|'.$smW.'|'.$smH.'|'.($wmode?$wmode:'').'|'.($noControls?'1':'')).'" style="max-width:100%;" frameborder="0" scrolling="no" allowfullscreen></iframe></textarea>';
				$code.='</td></tr></table>';
				$codeDisp=0;
			}
		break;
		//Flash - officially dead as of 1/1/21
		case "swf": 
		case "flv": $code='<p>Flash Player is no longer supported</p>'; break;
	}
	//add textarea around code if requested
	if($codeDisp && $codeDisp!='playback' && $codeDisp!='iframe' && $code){$code='<textarea style="width:200px;height:100px;">'.$code.'</textarea>';}
	return $code;
}

function getFileTypeImage($ext,$v1only=0){
	if(strpos($ext,'.')!==false){$ext=removeExt($ext,0,1,0,1);} //get the file extension if a full filename was provided in the $ext argument
	#error_log('/_images/shared/_file_icons_v2/_xc_icon_'.$ext.'.png'.', '.'/_images/shared/_file_icons/_xc_icon_'.$ext.'.png');
	if(!$v1only && file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons_v2/_xc_icon_'.$ext.'.png')){
		$img='/_images/shared/_file_icons_v2/_xc_icon_'.$ext.'.png';
	}elseif(file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons/_xc_icon_'.$ext.'.png')){
		$img='/_images/shared/_file_icons/_xc_icon_'.$ext.'.png';
	}elseif(file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons/__xc_icon_'.$ext.'.png')){
		$img='/_images/shared/_file_icons/__xc_icon_'.$ext.'.png';
	}else{
		$img="";
	} #error_log($img);
	return $img;
}

//image output function
function imageOutput($args){
	#make sure image size defaults are available
	#mediaDefSetup(); - done in _setup.php now
	#process arguments into individual variables
	$checkList=array('db','src','format','output','closeBtn','outputFolder','outputName','outputSuffix','maxW','maxH','quality','dispW','dispH','objID','forceSize','fillToSize','fillColor',
	'noEnlarge','cropToH','cropDirH','cropToW','cropDirW','noCache','mediaImg','style','class','attr','alt','noSearch','printFail','onclick','natDispSize','noWebp','decrypt','forceNew');
   foreach($checkList as $curItem){$$curItem=$args[$curItem]??"";/*error_log($curItem.': '.$args[$curItem]);*/}
	//reset other variables
	$defOutput=''; $permOutput=0; $PHPout=0; $newSize=array(); if($alt){$alt=str_replace('"','',$alt);} $iconSize=$_SESSION['mediaDef']['iconsize']?$_SESSION['mediaDef']['iconsize']:32;
   awsUploadDirs(); $awsImage=0; //8-28-24 - setup global for any aws upload directories
   //cropDir values MAY BE ZERO, which means crop should begin at image top rather than center - if ANY integer value is set USE IT BELOW
   if($cropDirW!==""){$cropDirW=intval($cropDirW);}
   if($cropDirH!==""){$cropDirH=intval($cropDirH);}
	//if no source argument was sent, use default image
	if(!$src){$src="/_images/shared/_xc_image_none.jpg";} $origSrc=$src;
	//if no object ID was sent, set to an empty string
	if(!$objID){$objID="";}
	//if src argument begins with _xc_, then assume it is a shared default image to use
	if(strpos($src,"_xc_")===0){$src="/_images/shared/".removeExt($src,1,0).".jpg";}
	//if no output argument was sent, default to screen
	if(!$output){$output='screen';}
	//if an outputFolder was specified, set permOutput=1
	if($outputFolder){$permOutput=1;} #error_log($outputFolder);
	//should we create a default folder for array types??
	if($output=='array' && !$outputFolder){$outputFolder='array_'.$maxW.'_'.$maxH;$permOutput=1;}
	//if outputFolder is not specified, only output variables with output, screen or thumb STARTING the name will use permanent image folders
	if(strpos($output,'output')===0){$defOutput='output';$permOutput=1;}
	if(strpos($output,'screen')===0){$defOutput='screen';$permOutput=1;}
	if(strpos($output,'thumb')===0){$defOutput='thumb';$permOutput=1;}
	//use the screen size as the catch all defOutput
	if($defOutput==''){$defOutput='screen';}
	//if maxW, maxH or quality were not passed, use the defaults for the current image output 
	if(!$quality){$quality=$_SESSION['mediaDef'][$defOutput]['quality']?$_SESSION['mediaDef'][$defOutput]['quality']:$_SESSION['mediaDef']['imgQuality'];}
	if(!$maxW){$maxW=$_SESSION['mediaDef'][$defOutput]['maxW'];}
	if(!$maxH){$maxH=$_SESSION['mediaDef'][$defOutput]['maxH'];} 
	//see if we need to fetch the image path from a database - if no image path is found then default to shared/_xc_image_none.jpg
	//NOTE, the $db sting is constructed like: dbName|imgColumn|chkColumn
	if($db){
		$db=explode("|",$db);
		$imgSearch="SELECT ".$db[1]." FROM ".$db[0]." WHERE ".$db[2]."='".checkSlashes($src,0,1)."' LIMIT 1";
		$imgResult=processDB('query',$imgSearch);
		if(processDB('rowCt',$imgResult)==0){
			$src="/_images/shared/_xc_image_none.jpg";
		}else{
			$rowData=processDB('assoc',$imgResult);
			if(!$src=$rowData[$db[1]]){$src="/_images/shared/_xc_image_none.jpg";}
		}
	}
	//make sure we are retrieving the requested image file from the correct folder
	#error_log('src='.$src);
	$urlData=parse_url($src);
	#error_log('path='.$urlData["path"]);
	$sourceExt=strtolower(removeExt($urlData["path"],0,1));
	//if the sourceExt is 'enc', get the unencrypted file extension for use below
	if($sourceExt=='enc'){
      $unEncSrcExt=removeExt($urlData["path"],0,1,1);
      //9-24-25 NFI - decrypt image if requested in temp dir
      if(!empty($decrypt)){
         $src=decryptFile($_SERVER['DOCUMENT_ROOT'].$src, (intval($decrypt)==1?accessData('fileEncstr'):$decrypt), $_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/".$outputFolder.'_'.basename($urlData['path']).'.'.$unEncSrcExt);
         $src=str_replace($_SERVER['DOCUMENT_ROOT'],'',$src); #error_log('src: '.$src);
         $urlData=parse_url(str_replace($_SERVER['DOCUMENT_ROOT'],'',$src));
         $sourceExt=$unEncSrcExt;
         $outputFolder='_imageTemp'; 
      }
   }
	#error_log('sourceExt='.$sourceExt);
	if(!$sourceExt){$src="/_images/shared/_xc_image_none.jpg"; $sourceExt='jpg';}
   if($sourceExt=='svg'){ //8-14-23 skip all image manipulation code if this is an SVG image
      $newSize=array($maxW,$maxH);$outputPath=$src;
   }else{
      //use image's own format if requested
      if($format=='src'){$format=$sourceExt;}
      //5-5-22 - updated 7-11-23 - force webp output format if specified
      if((accessData('webpForceFormat')||$_SESSION['masterPrefs']['webpForce']=='yes')&&!$noWebp){$format='webp';}
      //if the format is webp but this isn't supported by the current php installation, use the source format
      if($format=='webp'){ #https://stackoverflow.com/questions/14772634/what-does-accept-mean-under-client-section-of-request-headers #https://stackoverflow.com/questions/18164070/detect-if-browser-supports-webp-format-server-side
         if(!webpImagesOK()||!function_exists('imagewebp')){#error_log('no webp conversion');
            $format=$sourceExt; 
            if(webpImagesOK()&&$output!='direct'&&($format=='png'||$format=='jpg')){$webpReq=1;$quality=95;}//convert the completed image to webp if possible
         }elseif(is_string($_SESSION['mediaDef']['imageFormats']) && strpos($_SESSION['mediaDef']['imageFormats'],'webp')===false){$_SESSION['mediaDef']['imageFormats'].='webp';} //make sure webp is an accepted source image format
         elseif(is_array($_SESSION['mediaDef']['imageFormats']) && !in_array('webp',$_SESSION['mediaDef']['imageFormats'])){$_SESSION['mediaDef']['imageFormats'][]='webp';} //make sure webp is an accepted source image format
      }
      //if no format argument was sent default to jpg
      if(!$format){$format='jpg';}
      
      //skip ALL this image manipulation code if the source is an audio or video file UNLESS mediaImg==1
      if(stripos($output,'pop')===false && (strpos($_SESSION['mediaDef']['mediaFormats'],$sourceExt)===false || $mediaImg==1)){
         //if the sourcePath does not exist,is not found in the _uploads OR _images folder, or is not a included in the allowable image formats, process alternatives here
         if(!file_exists($_SERVER['DOCUMENT_ROOT'].$urlData["path"]) || (strpos($urlData["path"],'_uploads')===false && strpos($urlData["path"],'_images')===false) || strpos($_SESSION['mediaDef']['imageFormats'],$sourceExt)===false){
            #error_log("file isnt good:".$urlData["path"]);
            ## 8-28-24 WORK IN PROGRESS - CREATING OUTPUT IMAGES FOR AWS HOSTED SOURCE IMAGES - how to handle screenPop, etc ##
            ## idea is to check if requested resized image isnt available, download remote image, create alt, and delete, otherwise just return existing resized image ##
            ## this doesn't help us with source image size or date changes however ##
            if(!empty($GLOBALS['awsUploadDirs']) && strpos($urlData["path"],'_uploads/')!==false){ #errorLogArray($GLOBALS['awsUploadDirs']);
               $f=explode('_uploads/',$urlData["path"]); $f=explode('/',$f[1]);
               if(in_array($f[0],$GLOBALS['awsUploadDirs'])){ $awsImage=1;
                  $ckPath=str_replace('_source',$outputFolder,$urlData["path"]);
                  ################   
                  ##### CODE #####
                  #error_log('remote image, ckPath: '.$ckPath.', output: '.$output); $src="/_images/shared/_file_icons/__xc_icon_jpg.png";
                  ################
               }
            }
            //continue here if this is NOT an AWS image file
            if(empty($awsImage)){
               //search for a manipulatable version of this source
               $altSrc=strpos($urlData["path"],'_uploads')===false||$noSearch?'':findPngTifBmpJpgGif($src);
               //if no appropriate image file was found (altSrc remains empty), use the default image instead
               //NOTE that if the original filepath WAS found (just not a correct image file), we use image_noPreview, otherwise use image_none
               if($altSrc==""){
                  if($src==""){
                     $src="/_images/shared/_xc_image_none.jpg";
                  }else{
                     $src=getFileTypeImage($unEncSrcExt?$unEncSrcExt:$sourceExt);
                     if($src==""){$src="/_images/shared/_xc_image_noPreview.jpg";}
                  }
               }else{
                  //set the src to use the new altSrc file
                  $src=$altSrc;
               }
            } //close AWS check
            //now parse the new source, whatever it is
            $urlData=parse_url($src); 
         }
         //draw the system level file path
         $sourcePath=$_SERVER['DOCUMENT_ROOT'].$urlData["path"];
         #error_log('sourcePath='.$sourcePath);
         //make sure we have correct permission to manipulate this uploaded file - 11-21-23 - THIS IS NOT NEEDED TO SIMPLY READ THE IMAGE 644 permissions should be fine
         #if(!strpos($src,'_xc_')){@chmod($sourcePath,accessData('uploadPerms'));}
         $imageData=@getimagesize($sourcePath);#errorLogArray($imageData);
         #error_log('imageData='.$imageData);
         //if the image is not a JPG, PNG, TIF or BMP but does exist, then use the shared/_xc_image_noPreview.jpg file
         #gif=1,jpg=2,png=3,bmp=6,tif=7
         #error_log($sourcePath.' '.$imageData["mime"]);
         if(@strpos("image/tiff image/jpeg image/bmp image/png image/gif image/webp","".$imageData["mime"])===false){
            $src="/_images/shared/_xc_image_noPreview.jpg";
            $sourcePath=$_SERVER['DOCUMENT_ROOT'].$src;
            $imageData=@getimagesize($sourcePath);
         }
         //exit if unsuccessful so far
         if(!$imageData){
            #error_log('noSourcePath');
            if($printFail){print 'noSourcePath';} return;
         }
         #error_log("current image source=".$src);
         //if the maxsize setup variables have value, and the current image exceeds those limits, return an error alert
         if(@$_SESSION['mediaDef']['maxsize']){
            #$_SESSION['mediaDef']['maxsize']=array('maxW'=>18000,'maxH'=>18000,'maxPx'=>324000000);
            if($imageData[0]>$_SESSION['mediaDef']['maxsize']['maxW'] || $imageData[1]>$_SESSION['mediaDef']['maxsize']['maxH'] || ($imageData[0]*$imageData[1])>$_SESSION['mediaDef']['maxsize']['maxPx']){
               return 'imageError|Source Image Is Too Large';
            }
         }
         //determine if orientation needs to be tweaked - some cameras mix up width and height image metadata, and rely on orientation info to correct this
         $imgRotateData=checkImageOrientation($sourcePath,$imageData); 
         $imgRotateDeg=$imgRotateData[0]; $imageData=$imgRotateData[1];
         //get new image sizing - NOTE that if the forceSize argument was sent, then force the current image into exactly the maxW and maxH dimensions
         if($forceSize){
            $newSize=array($maxW,$maxH);
         }elseif($noEnlarge && $imageData[0]<$maxW && $imageData[1]<$maxH){
            //if the noEnlarge argument was sent, then don't allow the image to grow beyond its original width and height
            $newSize=array($imageData[0],$imageData[1]);
         }else{
            //print_r($newSize);exit;
            $newSize=resizeRect($imageData[0],$imageData[1],$maxW,$maxH,$cropToW,$cropToH,$noEnlarge);
         }
         #error_log('new size: '.$newSize[0]." x ".$newSize[1]);
         //if the output variable contains 'Pop', or if we are using a default graphic, then DO NOT create an image at this point - we are simply constructing a URL path to return
         if(stripos($output,'pop')!==false || strpos($src,'_xc_')){$makeNewImage=0;}else{$makeNewImage=1;}
         //if we are using a standard file icon, force the outputPath to use the orginal image and icon image size
         if(strpos($src,'_xc_icon')!==false){$newSize=array(($maxW<$iconSize?$maxW:$iconSize),($maxH<$iconSize?$maxH:$iconSize));$outputPath=$src;}
         //if we are using a missing graphic image, force the outputPath to use the orginal image, and use the newSize set above to force image size
         if(strpos($src,'_xc_image')!==false){$newSize=array($maxW,$maxH);$outputPath=$src;}
         //if($makeNewImage && $src!="/_images/shared/_xc_image_none.jpg" && $permOutput==1){
         //if($makeNewImage && strpos($src,'_xc_image')===false && strpos($src,'/_images/')===false && $permOutput==1){
         if($makeNewImage && strpos($src,'_xc_image')===false && $permOutput==1){
            //if the current image does not originate in the _uploads dir, setup a new dir in _uploads for this image (especially useful for /_images/ sources being edited in the HTML editor)
            if(strpos($src,'/_uploads/')===false){
               $newRelativePath='/_uploads/_non_user_images/';
               if(!is_dir($_SERVER['DOCUMENT_ROOT'].$newRelativePath)){mkdir($_SERVER['DOCUMENT_ROOT'].$newRelativePath,accessData('uploadPerms'));}
            }else{
               //see if a matching image already exists in the destination folder (we're assuming parallel folders for the source file and whatever output)
               $newRelativePath=dirname(dirname($urlData["path"]))."/";
            }
            //print $newRelativePath.'<br>'.$defOutput.'<br>'.$outputFolder.'<br>';
            //use either the outputFolder (if defined) or defOutput in the new folder path
            if($outputFolder){$newRelativePath.=$outputFolder."/";}else{$newRelativePath.=$defOutput."/";}
            //add the document root to create a full system folder path
            $newFullPath=$_SERVER['DOCUMENT_ROOT'].$newRelativePath;
            //print $newFullPath;exit;
            //now make sure the requested folder path exists, and attemp to create it if it does not
            if(!is_dir($newFullPath)){mkdir($newFullPath,accessData('uploadPerms'));}
            //now attach the new filename to the newRelativePath and newFullPath variables - use custom filename if requested
            #error_log('outputSuffix='.$outputSuffix);
            $outputName=($outputName?$outputName:removeExt(basename($sourcePath),1,0)).($outputSuffix?$outputSuffix:'').(is_int($cropDirW)?'-'.$cropDirW:'').(is_int($cropDirH)?'-'.$cropDirH:'').".".$format;
            #error_log('outputName='.$outputName);
            $newRelativePath.=$outputName;
            $newFullPath.=$outputName;
            //check to see if a previous version of this output file exists - IF AN IMAGE IS FOUND WITH A MATCHING FILENAME AND SIZE, USE IT INSTEAD OF CREATING A NEW IMAGE FILE
            if(file_exists($newFullPath) && filemtime($sourcePath)<=filemtime($newFullPath)){
               #error_log($newFullPath.' file exists for '.$output);
               $newImageData=@getimagesize($newFullPath);
               #error_log('filename='.basename($newFullPath).', makeNewImage: '.$makeNewImage.', fillToSize: '.$fillToSize.', source orientation='.$ort.', existing file size= '.$newImageData[0]." x ".$newImageData[1].', new file size= '.$newSize[0]." x ".$newSize[1]);
               #if($newImageData[0]==$newSize[0] && $newImageData[1]==$newSize[1]){
               if(!$forceNew && $newImageData[0]==($fillToSize?$maxW:$newSize[0]) && $newImageData[1]==($fillToSize?$maxH:$newSize[1])){
                  #error_log('use existing file path: "'.$newRelativePath.'" for '.$output);
                  //if the output file was found, is younger than the source file, and is the same size, then assume it was created from this source file and use it UNLESS explicitly required to always create a new file
                  $makeNewImage=0;
                  $outputPath=$newRelativePath;
               }
            }
         }
         #error_log('outputPath: '.$outputPath.', makeNewImage: '.$makeNewImage.', forceNew: '.$forceNew);
         //continue here if a new image needs to be created - note that the source image must be a PNG or a JPG file
         if($makeNewImage){
            //make sure we have at least 192M of memory available - 2988 x 5312 size image crashed with 128MB of memory
            $imgMem=$_SESSION['mediaDef']['imgMemoryLimit']??256; #error_log('imgMem: '.$imgMem); //2-14-25 NFI - 192M still crashing - increase the default memory size and allow per-site customization if needed
            adjustMemoryLimit($imgMem);  //width x height x 4 for both source and destination images - (seems low still)
            #error_log('create new file for '.$output.', filesize='.filesize($sourcePath).', outputName='.$outputName);
            //if the image is larger than 6000x6000 pixels, or larger than 6MB, or is not a jpg or png, or output is not jpg or png then use imageMagick to create the output
            if($imageData[0]<=6000 && $imageData[1]<=6000 && filesize($sourcePath)<=(6*(1024*1024)) && strpos("image/jpeg image/png image/gif image/webp","".$imageData["mime"])!==false && strpos("png jpg jpeg webp",$format)!==false){
               #error_log("using php to create output");
               $PHPout=1;
               //if the source image is not too big, use PHP to create the output image
               switch($imageData[2]){
                  case 1: $srcImage=@imagecreatefromgif($sourcePath); break;
                  case 2: $srcImage=@imagecreatefromjpeg($sourcePath); break;
                  case 3: $srcImage=@imagecreatefrompng($sourcePath); break;
                  case 18: $srcImage=@imagecreatefromwebp($sourcePath); break;
               }
               //exit if unsuccessful so far
               if(!$srcImage){
                  #imagedestroy($srcImage);
                  if($printFail){print 'cantImportImage';}
                  return;
               }
               //now create the resized image
               //if($output=='screenDoc'){print $newSize[0]." ".$newSize[1];exit;}
               #error_log(($fillToSize?$maxW:$newSize[0]).' x' .($fillToSize?$maxH:$newSize[1]));
               $destImage=imagecreatetruecolor($fillToSize?$maxW:$newSize[0],$fillToSize?$maxH:$newSize[1]);
               if($format=='jpg'||($format=='webp'&&$sourceExt=='jpg')){
                  //make the bkgd of a jpg white OR whatever provided RGB color values since there is no alpha
                  $fillColorVals=array(255,255,255);
                  if($fillColor){#error_log($fillColor);
                     $fillColor=explode('|',$fillColor); 
                     if(count($fillColor)==3){$fillColorVals=array($fillColor[0],$fillColor[1],$fillColor[2]);}
                  }
                  $back=@imagecolorallocate($destImage,$fillColorVals[0],$fillColorVals[1],$fillColorVals[2]);
               }elseif($format=='png'||($format=='webp'&&$sourceExt=='png')){
                  //attempt to preserve the alpha information in the resized png file
                  imagealphablending($destImage,0); 
                  imagesavealpha($destImage,1);  
                  $back=imagecolorallocatealpha($destImage,0,0,0,127); 
               }
               @imagefill($destImage,0,0,$back);
               //if the image orientation needs to be tweaked, do that here - NOTE that the imagerotate function rotates COUNTER CLOCKWISE - so set the rotation value to NEGATIVE
               if(@$imgRotateDeg!=0){$srcImage = imagerotate($srcImage,-($imgRotateDeg),0);}
               //create the new resized image
               $srcStartX=$newSize[2]; $srcW=$imageData[0]-($srcStartX*2);
               $srcStartY=$newSize[3]; $srcH=$imageData[1]-($srcStartY*2);
               
               //if cropDirW or cropDirH was provided, adjust crop marks appropriately if the image is being cropped in the associated dimension
               //if cropDir==50, then the selected crop is centered, which is already the default, so no additional adjustments are required
               if(is_int($cropDirW) && $cropDirW!=50 && $srcStartX>0){
                  $totalCropW=$srcStartX*2; $srcStartX=floor($totalCropW*($cropDirW*.01)); #error_log('cropDirW='.$cropDirW.', totalCropW='.$totalCropW.', newStartX='.$srcStartX);
               }
               if(is_int($cropDirH) && $cropDirH!=50 && $srcStartY>0){
                  $totalCropH=$srcStartY*2; $srcStartY=floor($totalCropH*($cropDirH*.01)); #error_log('cropDirH='.$cropDirH.', totalCropH='.$totalCropH.', newStartY='.$srcStartY);
               }
               
               //if $fillToSize was provided, create a final image at the specified size, but add white around the current image as needed to preserve its dimensions
               if($fillToSize){
                  $desStartX=floor(($maxW-$newSize[0])/2);
                  $desStartY=floor(($maxH-$newSize[1])/2);
                  #error_log($destImage.' - '.$srcImage.' - '.$desStartX.' - '.$desStartY.' - '.$srcStartX.' - '.$srcStartY.' - '.$newSize[0].' - '.$newSize[1].' - '.$srcW.' - '.$srcH);
                  @imagecopyresampled($destImage,$srcImage,$desStartX,$desStartY,$srcStartX,$srcStartY,$newSize[0],$newSize[1],$srcW,$srcH);
               }else{
                  #imagecopyresampled($dst_image , $src_image , $dst_x , $dst_y , $src_x , $src_y , $dst_w , $dst_h , $src_w , $src_h )
                  @imagecopyresampled($destImage,$srcImage,0,0,$srcStartX,$srcStartY,$newSize[0],$newSize[1],$srcW,$srcH);
               }
               
               //clear the srcImage from memory
               #imagedestroy($srcImage);
            }
            //save output image to a file if output is NOT 'direct'
            if($output!='direct'){
               //if the image output is thumb, screen or output, then write to the appropriate thumb, screen or output folders
               if(!strpos($src,'_xc_') && $permOutput==1){
                  $outputPath=$newRelativePath;
               }else{
                  //if we're using a temp image source, or not creating permanent output, make sure the _imageTemp folder exists
                  $tempPath="/_uploads/_imageTemp/";
                  if(!is_dir($_SERVER['DOCUMENT_ROOT'].$tempPath)){mkdir($_SERVER['DOCUMENT_ROOT'].$tempPath,accessData('uploadPerms'));}
                  $saveName=createID(16).".".$format;
                  $outputPath=$tempPath.$saveName;
               }
               if($PHPout){
                  //output using PHP 
                  #error_log('output with php');
                  if($format=='jpg'){
                     imagejpeg($destImage,$_SERVER['DOCUMENT_ROOT'].$outputPath,$quality);
                  }elseif($format=='png'){
                     imagepng($destImage,$_SERVER['DOCUMENT_ROOT'].$outputPath);
                  }elseif($format=='webp'){
                     $q=$sourceExt=='png'?100:$quality;
                     imagewebp($destImage,$_SERVER['DOCUMENT_ROOT'].$outputPath,$q);
                  }
               }else{
                  $cmdPath=accessData('imageMagick');
                  #error_log('output with imagemagick at '.$cmdPath);
                  //output using ImageMagick
                  #$commandLine=$cmdPath."convert -cache 1 ".escapeshellarg($sourcePath)." -shave ".$newSize[2]."x".$newSize[3]."! "." -scale ".$newSize[0]."x".$newSize[1]."! ";
                  #$commandLine=$cmdPath."convert -define registry:temporary-path=/home/gdaddyps/tmp -cache 1 ".escapeshellarg($sourcePath)." -shave ".$newSize[2]."x".$newSize[3]."! "." -scale ".$newSize[0]."x".$newSize[1]."! ";
                  #$commandLine=$cmdPath."convert -limit memory 300 -limit map 300 ".escapeshellarg($sourcePath)." -shave ".$newSize[2]."x".$newSize[3]."! "." -scale ".$newSize[0]."x".$newSize[1]."! ";
                  $commandLine=$cmdPath."convert ".escapeshellarg($sourcePath).($imgRotateDeg!=0?" -rotate ".$imgRotateDeg:'')." -shave ".$newSize[2]."x".$newSize[3]."! "." -scale ".$newSize[0]."x".$newSize[1]."!";
                  #error_log($commandLine);
                  if($format=='jpg'){
                     //if the $format=='jpg', then also flatten the image to get rid of ugly outside colors
                     exec($commandLine." -background white -flatten -strip -colorspace RGB -quality ".$quality." ".escapeshellarg($_SERVER['DOCUMENT_ROOT'].$outputPath));
                  }else{
                     exec($commandLine." -strip -colorspace RGB -quality ".$quality." ".escapeshellarg($_SERVER['DOCUMENT_ROOT'].$outputPath));
                  }
               }
            }
         }
      }
      //at this point, if the $imgRotateDeg==90, reverse the imageData and newSize width and height values which my be used below
      #if(abs($imgRotateDeg)==90 && @$imageData){$tmp=$imageData[0];$imageData[0]=$imageData[1];$imageData[1]=$tmp;}
      #if(abs($imgRotateDeg)==90 && @$newSize){$tmp=$newSize[0];$newSize[0]=$newSize[1];$newSize[1]=$tmp;}
      //if dispW and dispH were sent, that means a different display size will be used other than the actual image size (for avoiding recreating thumbnails, etc)
      if((strpos($_SESSION['mediaDef']['mediaFormats'],$sourceExt)===false || $mediaImg==1) && $dispW && $dispH){$newSize=resizeRect($imageData[0],$imageData[1],$dispW,$dispH,$cropToW,$cropToH,$noEnlarge);}
      //also, setup the display sizes for a video file
      if(strpos($_SESSION['mediaDef']['videoFormats'],$sourceExt)!==false && $mediaImg!=1){
         //set default video sizing rules - do we need to do a live test here? 2-14-25
         $vHD=1; #$vHD=checkVideoHD($urlData["path"]); 
			$mHeight=$_SESSION['mediaDef']['video'.($vHD>0?'HD':'')]['maxH'];
			$mWidth=$vHD==2?intval(($mHeight/16)*9):$_SESSION['mediaDef']['video'.($vHD>0?'HD':'')]['maxW'];
         $vidSize=array($mWidth,$mHeight);
         //now, if the output is NOT something screen use the sent sizes if available (screen output will always use the default video sizing)
         if(strpos($output,"screen")===false && (($dispW && $dispH) || ($maxW && $maxH))){
            $vidSize=resizeRect($vidSize[0],$vidSize[1],($dispW?$dispW:$maxW),($dispH?$dispH:$maxH));
         }
      }
      //5-5-22 - if webp format was requested but the php imagewebp function was not available, convert the output image here - UNLESS it is already avaialble
      #error_log('webpReq: '.$webpReq.', output: '.$output.', format: '.$format);
      if($webpReq==1 && ($format=='jpg'||$format=='png')){
         $webpPath=str_replace('.'.$format,'.webp',$outputPath); #$webpPath=str_replace('.jpg','.webp',$outputPath);
         if(!file_exists($_SERVER['DOCUMENT_ROOT'].$webpPath) || filemtime($sourcePath)>filemtime($_SERVER['DOCUMENT_ROOT'].$webpPath)){ #error_log('make webp for '.$webpPath.', source: '.$sourcePath);
            $webpQuality=$_SESSION['mediaDef']['webpQuality']?$_SESSION['mediaDef']['webpQuality']:75;
            $cwebp=accessData('cwebp')?accessData('cwebp'):'cwebp'; //use cwebp full executable path if available
            if($format=='jpg'){exec($cwebp." -q ".$webpQuality." ".escapeshellarg($_SERVER['DOCUMENT_ROOT'].$outputPath).' -o '.escapeshellarg($_SERVER['DOCUMENT_ROOT'].$webpPath));}
            if($format=='png'){exec($cwebp." -lossless ".escapeshellarg($_SERVER['DOCUMENT_ROOT'].$outputPath).' -o '.escapeshellarg($_SERVER['DOCUMENT_ROOT'].$webpPath));}
            $format='webp'; $outputPath=$webpPath;
         }
      }
   } //8-14-23 close SVG check
	//if the noCache argument was sent, add a random value to the end of the image path to stop any caching
	if($noCache==1){$outputPath.='?'.createID(10);}
	$imgOutputSize=array(($dispW?$dispW:($fillToSize||empty($newSize)?$maxW:$newSize[0])),($dispH?$dispH:($fillToSize||empty($newSize)?$maxH:$newSize[1]))); #errorLogArray($imgOutputSize);
	//finally return the correct data depending on the indeded use of this new image
	switch($output){
		
		case "direct":
			if($PHPout){
				//output the image directly to the browser - NOTE, this only works for PHP created images
				header("Content-type: image/".($format=='jpg'?'jpeg':$format));
            //how to accommodate SVG here?
				if($format=='jpg'){
					imagejpeg($destImage,"",$quality);
				}elseif($format=='png'){
					imagepng($destImage);
				}elseif($format=='webp'){
					imagewebp($destImage);
				}
			}
		break;
		
		case "saveDirect":
			//read the generated output image directly to browser - NOTE this is different from regular 'direct' output in that we SAVE this image before sending to the browser so it is only generated ONCE
			header("Content-type: image/".($format=='jpg'?'jpeg':$format));
			//readfile($outputPath);//NOTE THAT THE METHOD BELOW USES LESS MEMORY AND WILL WORK FOR LARGE FILE DOWNLOADS
			if($file=fopen($_SERVER['DOCUMENT_ROOT'].$outputPath,'rb')){
				#if($decryptCreds){stream_filter_append($file, 'mdecrypt.tripledes', STREAM_FILTER_READ, $decryptCreds);} //add the decryption output stream filter if needed
				while(!feof($file) && (connection_status()==0)){
					print(fread($file,1024*8));
					flush();
				}
				fclose($file);
			}
		break;
	
		case "printPath":
		case "outputPath":
		case "screenPath":
		case "thumbPath":
			//print the file path to the new image
			print siteHostURL().$outputPath;
		break;
	
		case "printData":
			print siteHostURL().$outputPath.'|'.$imgOutputSize[0].'|'.$imgOutputSize[1].'|'.$outputPath;
		break;
			
		case "download":
		case "outputDownload":
		case "screenDownload":
		case "thumbDownload":
			//now pull in the download function and push this image as a download
			require_once($_SERVER['DOCUMENT_ROOT']."/_libs/file_download.php");
			downloadFile($outputPath,0,0);
		break;
			
		case "returnURL":
		case "outputURL":
		case "screenURL":
		case "thumbURL":
		case "returnRelURL":
			//return correct URL depending on original file type
			$retStr=""; $retPfx=$output=="returnRelURL"?"":siteHostURL();
			/*if($sourceExt=='swf'){ ##SWF support REMOVED 1-23-21
				$retStr="javascript:openOverlay('swf','','".$origSrc."',640,400,'');";
			}else*/if(strpos($_SESSION['mediaDef']['vPlayFormats'],$sourceExt)!==false){
				$retStr="javascript:mp('".$origSrc."','',0,0,".checkVideoHD($origSrc).",0);";
			}elseif(strpos($_SESSION['mediaDef']['aPlayFormats'],$sourceExt)!==false){
				$retStr="javascript:mp('".$origSrc."','',0,0,0,0);";
			}elseif(strpos($_SESSION['mediaDef']['fileFormats'],$sourceExt)!==false){
				$retStr=$retPfx."/_libs/file_download.php?fcdwn=1&src=".$origSrc;
			}else{
				$retStr=$retPfx.$outputPath;
			}
			return $retStr;
		break;

		case "returnBase64": //3-4-24 - used in email receipts so no image linking is needed (loads on iPhone mail app)
         return 'data:image/'.removeExt($outputPath,0,1).';base64, '.base64_encode(file_get_contents($_SERVER['DOCUMENT_ROOT'].$outputPath));
      break;

		case "img":
		case "relImg":
		case "printImg":
		case "outputImg":
		case "screenImg":
		case "thumbImg":
		case "tempImg":
			#if(strpos($_SESSION['mediaDef']['audioFormats'],$sourceExt)!==false && $mediaImg!=1){
			#	$imgStr=embedMedia($src,0,0,0,0,0,'playback');
			#}elseif(strpos($_SESSION['mediaDef']['videoFormats'].',swf',$sourceExt)!==false && $mediaImg!=1){
			if(strpos($_SESSION['mediaDef']['mediaFormats'],$sourceExt)!==false && $mediaImg!=1){
				$imgStr='<img src="'.($output=='relImg'?'':siteHostURL()).'/_images/shared/_file_icons/_xc_icon_'.$sourceExt.'.png" style="border:0;'.
				($natDispSize?'':'width:'.($dispW&&$dispW<$iconSize?$dispW:($maxW&&$maxW<$iconSize?$maxW:$iconSize)).'px;height:'.($dispH&&$dispH<$iconSize?$dispH:($maxH&&$maxH<$iconSize?$maxH:$iconSize)).'px;').
				($style?$style:'').'" alt="'.$sourceExt.'"'.($objID?' id="'.$objID.'"':'').($attr?' '.$attr:'').($class?' class="'.$class.'"':'').
				($onclick?' onclick="'.$onclick.'"':'').' />';
			}else{#error_log($newSize[0]);
				//return an image tag => <img src="newImgSrc" width="newImgWidth" height="newImgHeight" alt="" border="0" />
				$imgStr='<img src="'.($output=='relImg'?'':siteHostURL()).$outputPath.'" '.($natDispSize?'':'width="'.$imgOutputSize[0].'" height="'.$imgOutputSize[1].'" ').'style="border:0;'.($style?$style:'').'"'.
				' alt="'.($alt?$alt:str_replace('-',' ',str_replace('_',' ',basename(removeExt($outputPath,1,0))))).'"'.($objID?' id="'.$objID.'"':'').($attr?' '.$attr:'').($class?' class="'.$class.'"':'').
				($onclick?' onclick="'.$onclick.'"':'').' />';
			}
			if($output=='printImg'){print $imgStr;}else{return $imgStr;}
		break;
			
		case "pop":
		case "outputPop":
		case "screenPop":
		case "thumbPop":
		case "tempPop":
			//return the popup string => "JavaScript:top.goURL('/_libs/image_output.php?".newImageArguments."','popup','".(newImageWidth+20)."','".(newImageHeight+50)."','1','1')"
			//simply pass along most of the arguments, with the exception of width, height and output name
			//NOTE: DO NOT send width and height - that will be calculated upon return here (dont want to calculate it twice, rounding errors occur! and images are recreated when not needed)
			$popOutput=explode("Pop",$output);
			$popOutput=implode("Doc",$popOutput);
			$popURL="/_libs/image_output.php?src=".$src."&format=".$format."&quality=".$quality."&save=".$save."&output=".$popOutput."&closeBtn=".$closeBtn."&outputFolder=".$outputFolder."&noEnlarge=".$noEnlarge."&db=".$db."&objID=".$objID;
			if(strpos($_SESSION['mediaDef']['audioFormats'],$sourceExt)!==false && $mediaImg!=1){
				return("JavaScript:top.goURL('".$popURL."','previewPop','200','160','1','1')");
			}elseif(strpos($_SESSION['mediaDef']['videoFormats'].',swf',$sourceExt)!==false && $mediaImg!=1){
				return("JavaScript:top.goURL('".$popURL."','previewPop','".($vidSize[0]+80)."','".($vidSize[1]+110)."','1','1')");
			}elseif(strpos($_SESSION['mediaDef']['fileFormats'],$sourceExt)!==false){
				return "/_libs/file_download.php?fcdwn=1&src=".$origSrc; //DONT generate a popup window for files, rather just download them
			}else{
				return("JavaScript:top.goURL('".$popURL."','previewPop','".($imgOutputSize[0]+20)."','".($imgOutputSize[1]+100)."','1','1')");
			}
		break;
		
		case "doc":
		case "outputDoc":
		case "screenDoc":
		case "thumbDoc":
		case "tempDoc":
			//create an html document to display the image
			print '<html><head><title>Image Window</title><meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">';
			print '</head><body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">	
			<table id="imageTable" width="100%" height="100%" border="0" cellpadding="0" cellspacing="0"><tr><td align="center" valign="middle">';
			if(strpos($_SESSION['mediaDef']['audioFormats'],$sourceExt)!==false && $mediaImg!=1){
				print embedMedia($src,0,0,0,0,0,'playback');
				if($output=="thumbDoc"){print '<a name="popLink" id="popLink" href="'.imageOutput(array('src'=>$src,'output'=>'screenPop','noEnlarge'=>$noEnlarge,'closeBtn'=>1)).'"></a>';}
			}elseif(strpos($_SESSION['mediaDef']['videoFormats'].',swf',$sourceExt)!==false && $mediaImg!=1){
				print embedMedia($src,$vidSize[0],$vidSize[1],0,0,0,'playback');
				if($output=="thumbDoc"){print '<a name="popLink" id="popLink" href="'.imageOutput(array('src'=>$src,'output'=>'screenPop','noEnlarge'=>$noEnlarge,'closeBtn'=>1)).'"></a>';}
			}else{
				if($output=="thumbDoc"){print '<a name="popLink" id="popLink" href="'.imageOutput(array('src'=>$src,'output'=>'screenPop','noEnlarge'=>$noEnlarge,'closeBtn'=>1)).'">';}
				print '<img src="'.$outputPath.'" width="'.$imgOutputSize[0].'" height="'.$imgOutputSize[1].'" border="0">';
				if($output=="thumbDoc"){print '</a>';}
			}
			if($closeBtn){
				//include a close button
				print '<br /><img src="/_images/spacer.gif" width="1" height="10"><br />
				<input type="button" name="close" id="close" value="Close Window" onClick="JavaScript:window.close();" />';
			}
			print '</td></tr></table></body></html>';
		break;
			
		case "output":
		case "screen":
		case "thumb":
		case "temp":
		case "array":	
		default:
			if(strpos($_SESSION['mediaDef']['mediaFormats'],$sourceExt)===false || $mediaImg==1){
				return array(siteHostURL().$outputPath,$imgOutputSize[0],$imgOutputSize[1],$outputPath);
			}
		break;
			
	}
	//finally clear the destImage from memory
	#if($makeNewImage && $PHPout){imagedestroy($destImage);}	
}	

//grab includes and unpack variables if this script is being called directly
if(strpos($_SERVER['PHP_SELF'],'image_output.php')!==false||@strpos($_SERVER['REQUEST_URI'],'/_generateImage')!==false){
	session_cache_limiter('none');
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	#mediaDefSetup(); - done in _setup.php now
	#checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
	$checkList=array('db','src','format','output','outputFolder','outputName','outputSuffix'); #UNUSED VALUES IN REMOTE CALLS -> 'objID','style','class','attr','alt'
	foreach($checkList as $curItem){$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);}
	$checkList=array('closeBtn','maxW','maxH','dispW','dispH','cropToH','cropToW','quality','forceSize','noEnlarge','noCache','noSearch','mediaImg');
	foreach($checkList as $curItem){$$curItem=intval(checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0));}
	//send arguments to the image output function
	imageOutput(array('db'=>$db,'src'=>$src,'format'=>$format,'output'=>$output,'outputFolder'=>$outputFolder,'outputName'=>$outputName,'outputSuffix'=>$outputSuffix,
	'closeBtn'=>$closeBtn,'maxW'=>$maxW,'maxH'=>$maxH,'dispW'=>$dispW,'dispH'=>$dispH,'cropToH'=>$cropToH,'cropToW'=>$cropToW,
	'quality'=>$quality,'forceSize'=>$forceSize,'noEnlarge'=>$noEnlarge,'noCache'=>$noCache,'noSearch'=>$noSearch,'mediaImg'=>$mediaImg));
	
}	
### FUNCTION ARRAY VARIABLES FROM ABOVE ###
# $checkList=array('db','src','format','output','closeBtn','outputFolder','outputName','outputSuffix','maxW','maxH','quality','dispW','dispH','objID','forceSize',
# 'noEnlarge','cropToH','cropToW','noCache','mediaImg','style','class','attr','alt','noSearch');





?>