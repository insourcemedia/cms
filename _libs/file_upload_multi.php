<?php //multi-file upload recieving script - for https://github.com/blueimp/jQuery-File-Upload ajax script

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

//reset variables
$mfuMsg=""; $mfuFailFile=""; $curPanel=$_SESSION['curPanel']??"";
                     
#error_log('fil_upload_multi.php called');
//make sure sent variables are clean
$checkList=array('mfuDeleteAll','mfuDelete','mfuComplete','mfuID','mfuType','mfuDir','mfuTbl','mfuCol','mfuPostProcess','mfuOverwriteOK','mfuEncrypt','mfuFormats','mfuNoCompress','mfuAcctReq','mfuIgnore');
foreach($checkList as $key){#foreach($_REQUEST as $key => $val){if($key!='PHPSESSID'/* && !intval($key) && $val*/){
	$$key=checkSlashes($_REQUEST[$key],0,0,0,0,1,0); //checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
	#error_log($key.': '.$$key);
}#} 

if($mfuEncrypt && $mfuEncrypt=='undefined'){$mfuEncrypt=0;}

function mfuDeleteAll($mfuID){
	if($_SESSION[$mfuID]['uploads']){
		foreach($_SESSION[$mfuID]['uploads'] as $uVal){@unlink($_SERVER['DOCUMENT_ROOT'].$uVal);}
		unset($_SESSION[$mfuID]['uploads']);
	}
}

//only proceed if a multi-file upload ID was provided
if($mfuID){
	$mfuID='_'.$mfuID;
	//if delete all was sent, delete any files currently listed in the mfuID session array
	if($mfuDeleteAll){ 
		mfuDeleteAll($mfuID);
		exit; //nothing returned
	//if upload process is complete, return list of uploaded files and update the database if requested	
	}elseif($mfuComplete){#error_log('complete');
		if($_SESSION[$mfuID]['uploads']){ #error_log('uploads found: ');errorLogArray($_SESSION[$mfuID]['uploads']); //continue if any files were uploaded
			if($mfuPostProcess && $mfuTbl){ //any post processing is handled in the panel_process.php file
				$route=$mfuPostProcess;
				$folder=$mfuDir;
				$table=$mfuTbl;
				$fileCol=$mfuCol;
				$ckFiles=$_SESSION[$mfuID]['uploads'];
				require_once($_SERVER['DOCUMENT_ROOT']."/_libs/panel_process.php"); //this will generate a $mfuMsg string for use below
			}
			 //create return message
			if($mfuMsg && strpos($mfuMsg,'Error')===0){mfuDeleteAll($mfuID);} //if a message was generated, there was an error with the database update, so remove all of the uploaded files here
			elseif(!$mfuMsg){$mfuMsg=implode('|',$_SESSION[$mfuID]['uploads']);} //return a list of the uploaded files
			unset($_SESSION[$mfuID]['uploads']); //clear the uploaded files array (if all were deleted above, this was already done)
         #error_log('all done');
         //4-14-25 - if mfuDelete was provided, remove any files listed in this string
         //UNUSED NOW because this script is only called IF something new is being uploaded, and skipped if only deleting things, so deletions are handled via javascript (record_pop.php for example)
         /*if(!empty($mfuDelete)){
            $mfuDelete=explode('|',$mfuDelete);
            foreach($mfuDelete as $mfDel){
               $mfDel=trim($mfDel);
               if(!empty($mfDel)){#error_log('remove '.$mfDel);
                  removeFiles('fileSearch',$mfDel,0,1);
               }
            }
         }*/
		}
		//return the message
		header('Content-type: text/plain');
		print $mfuMsg;
		exit;
		
	}elseif($mfuDir){//error_log('upload file');
		//throw an error if the user attempted to upload too much data 
		if($_SERVER['CONTENT_LENGTH']>(intval(ini_get('post_max_size'))*1024*1024)){
			$mfuMsg='Error: Upload too large.  Uploads must be under '.ini_get('upload_max_filesize').'B.';
      }elseif(!empty($mfuAcctReq) && !$_SESSION['usract']){
			$mfuMsg="Error: Your account access has timed out. Please logout and login again to proceed.";
		}else{
			//make sure an array exists for this upload process, and capture user form data
			//make sure a session holder is available for this upload data
			if(!$_SESSION[$mfuID]){$_SESSION[$mfuID]=array();}
			//make sure the upload folder exists
			$relativeDir="/_uploads/".$mfuDir."/_source/";
			$uploadDir=$_SERVER['DOCUMENT_ROOT'].$relativeDir; #error_log($uploadDir);
         //2-6-23 - allow any directory depth - if the upload dir does not exist, or its parent directory, attempt to create it with the needed access permissions
         $dirBits=explode('/_uploads/',$uploadDir); //remove trailing slash from _source/
         $subDirs=explode('/',substr($dirBits[1],0,-1));
         $dirStub=$dirBits[0].'/_uploads';
         foreach($subDirs as $dr){if($dr){
            $dirStub.='/'.$dr; if(!is_dir($dirStub)){mkdir($dirStub,accessData('uploadPerms'));}
         }}
         //1-17-25 SMEI - prep potential array of filenames to ignore
         $mfuIgnore=!empty($mfuIgnore)?explode('|',$mfuIgnore):array();
			//run through the uploaded files and place them in the specified uploadFolder
			#errorLogArray($_FILES);
			foreach($_FILES as $file=>$fileData){
				#error_log("File key: $file\n"); #foreach ($fileData as $item=>$val) {error_log("Data received: $item=>$val[0]\n");}
            //1-17-25 SMEI - ignore any upload files matching the file name(s) in the mfuIgnore list
            $fileOK=1; 
            foreach($mfuIgnore as $mfuIgnCk){if($mfuIgnCk==$fileData['name'][0]){$fileOK=0;break;}}
            if(!$fileOK){unlink($fileData['tmp_name'][0]);continue;}
				//conform the initial filename
				$fNameParts=removeExt(fixFileChars($fileData['name'][0],0),1,1,0,1);
            //convert tiff to tif and jpeg to jpg if needed
            if($fNameParts[1]=='tiff'){$fNameParts[1]='tif';} if($fNameParts[1]=='jpeg'){$fNameParts[1]='jpg';}
				//check that the current filetype is allowed
				$allowedExt=explode(",",$mfuFormats?$mfuFormats:$_SESSION['mediaDef']['allFormats']);
				if(!in_array($fNameParts[1],$allowedExt)){
					$mfuMsg.='Error: unable to upload file '.$fileData['name'][0].".\nThis file type is not allowed.\n";
				}elseif($fileData['error'][0] != UPLOAD_ERR_OK || !is_uploaded_file($fileData['tmp_name'][0])){ //checks for errors and that file is uploaded
					$mfuMsg.="Error: ".$fileData['name'][0]." file upload failed.\n";
				}else{
               //SIMILAR TO file_upload.php PROCESS - if it is OK to overwrite other files with the same name, skip the next step
               if(!$mfuOverwriteOK){
                  //see if any other files in the current directory have this name, and add a number to this file if there is a duplicate
                  $ckFile=$fNameParts[0].'.'.$fNameParts[1].($mfuEncrypt?'.enc':'');
                  if(!empty($_SESSION['sitePanels'][$curPanel]['useS3'])){ #error_log('check s3 for '.$uploadDir.$ckFile); //CHECK VIA S3
                     $existingSrc=processS3FileAction("checkFile",$uploadDir.$ckFile); //will only check current extension
                  }else{
                     $curFilesArray=fileArray($uploadDir,0);
                     if(!$existingSrc=in_array($ckFile,$curFilesArray)){//exact file match not found so check image extensions
                        $existingSrc=findPngTifBmpJpgGif($uploadDir.$ckFile);//this may be same filename but different extension
                     }
                  }
                  if(!empty($existingSrc)){$fNameParts[0].='-'.createID(4);}
               } #error_log('existingSrc: '.$existingSrc);
               $uploadName=$fNameParts[0].'.'.$fNameParts[1];
               //create the full upload path and move the file
					$uploadPath=$uploadDir.$uploadName;
					if($mfuEncrypt){ //encrypt uploaded file if requested (note we do NOT perform any resizing if this process is requested)
						$encryptKey = accessData('fileEncstr')?accessData('fileEncstr'):$_SESSION['maPswd'];
						if(!$encryptKey){
							$mfuMsg.="Error: File encryption requested, but encryption key is not available.\n";
						}elseif(!encryptFile($fileData['tmp_name'][0], $encryptKey, $uploadPath.'.enc')){
							$mfuMsg.="Error: Unable to encrypt file ".basename($fileData['tmp_name'][0]).".\n";
						}else{
							chmod($uploadPath.'.enc',0644); //setup correct permissions on the uploaded file
							$_SESSION[$mfuID]['uploads'][]=$relativeDir.$uploadName.'.enc'; //save the upload filepath for final database storage
						}
						unlink($fileData['tmp_name'][0]); //remove the temp file regardless of any encryption errors
					}else{
						if(!move_uploaded_file($fileData['tmp_name'][0], $uploadPath)){
							unlink($fileData['tmp_name'][0]);
							$mfuMsg.='Error: unable to upload file '.$fileData['name'][0].".\n";
						}else{
                     //if this is a HEIC file, convert to JPG
                     if($fNameParts[1]=='heic'){$uploadPath=heicConvert($uploadPath);$fNameParts[1]='.jpg';$uploadName=basename($uploadPath);}
							//if the upload is a media file, and it is being compressed, the resulting compressed file path will be returned for use in the $uploadName and $relativeDir variables//only compress the file upload if requested
                     $GLOBALS['mfu__noCompress']=$mfuNoCompress?1:0; #error_log('mfu_upload__noCompress: '.$GLOBALS['mfu_upload__noCompress']);
                     $compPath=mediaProcessSetup('mfu',$relativeDir.$uploadName,$fNameParts[1]);
                     if($compPath){
                        $uploadName=basename($compPath); 
                        $relativeDir=str_replace($_SERVER['DOCUMENT_ROOT'],'',dirname($compPath)).'/';
                     }
                     //image manipulation if this is an image file - same as in file_upload.php
                     if(strpos($_SESSION['mediaDef']['imageFormats'],$fNameParts[1])!==false){ #print 'got here';exit;
                        //make sure the uploaded image does NOT exceed the maximum allowed upload size
                        if($_SESSION['mediaDef']['uploadresize']){ #error_log('check for filesize');
                           $forceNew=!empty($_SESSION['mediaDef']['uploadForceNew'])||!empty($_SESSION['sitePanels'][$curPanel]['uploadForceNew'])?1:0;
                           $retData=imageOutput(array('src'=>$relativeDir.$uploadName,'format'=>$fNameParts[1],'outputFolder'=>'_source','quality'=>95,'output'=>'returnURL',
                           'noEnlarge'=>1,'maxW'=>$_SESSION['mediaDef']['uploadresize']['maxW'],'maxH'=>$_SESSION['mediaDef']['uploadresize']['maxH'],'forceNew'=>$forceNew));
                        }
                     }
                     //2-2-24 MAS - if S3 storage is requested, the completed comp should be moved to the specified AWS location and the local comp deleted
                     //NOTE - we are NOT CURRENTLY STORING ON S3 locally created images generated above
                     //2-9-24 - DO NOT process S3 here if a media item is being compressed via mediaProcessSetup() above - S3 move will happen in media_process.php
                     if(empty($compPath)&&!empty($curPanel)&&!empty($_SESSION['sitePanels'][$curPanel]['useS3'])){ #error_log('use S3');
                        processS3FileAction("putFile",$relativeDir.$uploadName,array('rmvSrc'=>1));
                     }
							//save the upload filepath for final database storage
							$_SESSION[$mfuID]['uploads'][]=$relativeDir.$uploadName;
						}
					}
				}
				if($mfuMsg){$mfuFailFile=$fileData['name'][0];break;} //if a failure was reported, exit the file repeat loop and alert the user
			}
		}
		#$mfuMsg='Error: Testing errors'; $mfuFailFile=$fileData['name'][0];
		//if an error was thrown here, delete any uploaded files that were part of this process
		## NOTE that currently a single failed file is allowed, and others are kept - so DO NOT delete all here ##
		#if(strpos($mfuMsg,'Error')===0 && $_SESSION[$mfuID]['uploads'] && count($_SESSION[$mfuID]['uploads'])>0){
		#	foreach($_SESSION[$mfuID]['uploads'] as $uVal){@unlink($_SERVER['DOCUMENT_ROOT'].$uVal);}
		#}
		//return json data to uploader
		header('Pragma: no-cache');
		header('Cache-Control: no-store, no-cache, must-revalidate');
		header('Content-Disposition: inline; filename="files.json"');
		//header('Location: '.sprintf($redirect, rawurlencode($json)));
		//header switcheroo for older browsers (<IE9)
		header('Vary: Accept');
		if (isset($_SERVER['HTTP_ACCEPT']) &&
			(strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
			header('Content-type: application/json');
		} else {
			header('Content-type: text/plain');
		}
		//output json array
		print json_encode(array('success' => strpos($mfuMsg,'Error')===0?false:true, 'reason' => $mfuMsg, 'filename' => strpos($mfuMsg,'Error')===0?$mfuFailFile:$fileData['name'][0]));
		/*print '{"files": [
		  {
			"name": "picture1.jpg",
			"size": 902604,
			"url": "http:\/\/example.org\/files\/picture1.jpg",
			"thumbnailUrl": "http:\/\/example.org\/files\/thumbnail\/picture1.jpg",
			"deleteUrl": "http:\/\/example.org\/files\/picture1.jpg",
			"deleteType": "DELETE",
			"error": "some test error"
		  }
		]}';*/
		exit;
	}
}
?>