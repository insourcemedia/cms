<?php
//delete file and clear table column function
function clearFileColumn($curPanel,$inputName,$recordID){
//print 'in clear column, recordID='.$recordID;exit;
	//if recordID is not an integer, assume it is an actual filepath (or list of filepaths) and remove them
	if(!is_numeric($recordID)){
		//removeFiles('fileSearch',$recordID,$curPanel,1);
		$removeList=explode(",",$recordID);
		//if the files are folder files, split curPanel variable to find current folder name
		if(strpos($curPanel,"_folder__")===0){
			$folderName=explode("__",$curPanel);
			foreach($removeList as $curFile){removeFiles('fileSearch',$curFile,$folderName[1],1);}
		}else{
			foreach($removeList as $curFile){removeFiles('fileSearch',$curFile,$curPanel,1);}
		}
	}else{
		//only continue with the file deletion if the current column has a value and STARTS WITH 'myfile' or 'myimg' (ignore shared file columns which START WITH 'libfile' or 'libimg')
      $row=processDB('queryAssoc',"SELECT * FROM `".$curPanel."` WHERE `id`=".$recordID." LIMIT 1");
		if(!empty($row[$inputName])){
         if(strpos($inputName,'myimg')===0||strpos($inputName,'myfile')===0||$_SESSION['sitePanels'][$curPanel]['clearFileCols']){ //7-2-23 MGS - option to ALWAYS clear the current library item column
            //if NO other record in the current data table also references the current image, remove the image from the server
            if(!processDB('queryRowCt',"SELECT `".$inputName."` FROM `".$curPanel."` WHERE `".$inputName."`='".$row[$inputName]."'")){
               removeFiles('fileSearch',$row[$inputName],$curPanel,1);
            }
         }
         //remove the filepath info stored in this row column
         $result=processDB('query',"UPDATE ".$curPanel." SET ".$inputName."='' WHERE id='".$recordID."' LIMIT 1");
      }
	}
}

//upload file function
function uploadFile($args=array()){
	#SENT ARGUMENTS => array('DBcol','inputName','allowedExt','uploadFolder','keepName','uploadName','createImages','useSrcFormat','overwriteOK','noEnlarge']);
	#mediaDefSetup(); - done in _setup.php now
	//if DBcol was passed, use it as the input name
	if(@$args['DBcol']){$args['inputName']=$args['DBcol'];}
	#process arguments into individual variables
	$checkList=array('DBcol','inputName','allowedExt','uploadFolder','uploadFolderExact','keepName','uploadName','createImages','overwriteOK','noEnlarge','noSuffix','noColumnClear','encryptFile');
	foreach($checkList as $curItem){$$curItem=$args[$curItem];}
	global $curPanel,$recordID; #error_log('uploadFile, uploadFolder: '.$uploadFolder);
	$showMsg="";
	//setup the new and saved filepath data here
	$uploadOK=0;
	$multiUpload=0;
	$newUploads="";
	$newUploadData=$GLOBALS[$inputName.($noSuffix?'':'__new')];
	$savedUpload=$GLOBALS[$inputName.'__saved'];
	$colVarName=$inputName.($noSuffix?'':'__new');
	//print $newUpload; print @$newUpload['name']; exit;
	/*if(!$newUpload && @$newUpload['name']==""){
		$showMsg.='<div class="bodyBoldWarning">No upload file found.</div>';
	}else{*/
	#ob_start(); print_r($newUploadData); $tmp=ob_get_clean(); 
	#error_log('newUpload data: '.$tmp);
	#error_log('newUpload[name]: '.$newUpload['name']);
	if($newUploadData && $newUploadData['name']){
		#error_log('name is array: '.is_array($_FILES[$colVarName]["name"]).', name is string: '.is_string($_FILES[$colVarName]["name"]));
		//an upload file was at least selected by the user, so continue here
		if(is_array($_FILES[$colVarName]["name"])){ //setup for multi-file upload
			$rawUploadData=$_FILES[$colVarName]; $multiUpload=1;
			$uploadFileCt = count($rawUploadData["name"]);
		}else{ //setup single file upload
			$rawUploadData=array(); $uploadFileCt=1;
			foreach($_FILES[$colVarName] as $k => $v){$rawUploadData[$k]=array($v);}
		}	
      #errorLogArray($rawUploadData);
		#error_log('uploadFileCt: '.$uploadFileCt);
		for($fCt=0;$fCt<$uploadFileCt;$fCt++){ #error_log('cur file name: '.$rawUploadData['name'][$fCt]);
			$newUpload=""; //reset variable for the current new upload
			if(!$showMsg){ //dont continue if an alert message has been generated
				if(!$rawUploadData['name'][$fCt]){
					if($multiUpload){continue;}//for a multi-file upload, there may be a blank array set, so ignore it here
					//if the file could not be uploaded, warn the user here
					$showMsg.='<div class="bodyBoldWarning">Selected file could not be uploaded<br />Please try again</div>';
					$queryOK=0;
				//next see if this filesize exceeds the maximum set for the server
				//}elseif($rawUploadData['error'][$fCt]==UPLOAD_ERR_INI_SIZE){
				}elseif($rawUploadData['error'][$fCt]==1){
					//if the file is too big, warn the user here
					$showMsg.='<div class="bodyBoldWarning">You have exceeded the maximum upload file size<br />Each file must be under'.ini_get('upload_max_filesize').'B</div>';
					$queryOK=0;
				}else{
					//make sure the uploaded file is in an acceptable format
					$ext=removeExt($rawUploadData['name'][$fCt],0,1,0,1); #removeExt($fileName,$returnName=0,$returnExt=0,$removeEnc=0,$extToLower=0)
					//convert tiff to tif and jpeg to jpg
					if($ext=='tiff'){$ext='tif';} if($ext=='jpeg'){$ext='jpg';}
               //reset extension variables
					$extOK=0;$okFormats='';
					//if the calling script did not define and allowedExt array, then create a default array here
					if(!$allowedExt){$allowedExt=$_SESSION['mediaDef']['allFormats'];}
					//if any extension is OK, then skip this step, otherwise check the current extension against the allowed extensions list
					if($allowedExt=='all'){
						$extOK=1;
					}else{
						//make sure allowedExt is an array before continuing
						if(!@is_array($allowedExt)){$allowedExt=explode(",",$allowedExt);}
						//if we find an extension match, set extOK to 1 here, otherwise add the current extension name the $okFormats error string
						foreach($allowedExt as $curExt){if($ext==strtolower($curExt)){$extOK=1;break;}else{$okFormats.=$curExt.', ';}}
					}
               //5-24-23 if heic file and heic is not in acceptable upload extensions but libheif is available for conversion below, allow upload
               if(!$extOK && $ext=='heic' && accessData('libheif')){$extOK=1;}
					//print $extOK;exit;
					if($extOK==0){
						//file does not have an acceptable extension
						$showMsg.='<div class="bodyBoldWarning">'.basename($rawUploadData['name'][$fCt]).' upload failed -- incorrect file type<br />Acceptable types are: '.substr($okFormats,0,strlen($okFormats)-2).'</div>';
						$queryOK=0;
					}else{ #error_log('noColumnClear='.$args['noColumnClear']);
						//if we are working on an existing database record, then remove any previous file uploaded into this record column, and reset the column to empty
						if($recordID && !$args['noColumnClear']){#error_log('clear column');
							//NOTE - record ID may also be the name of an image library image, not a DB id.
							clearFileColumn($curPanel,$inputName,$recordID);
							//notify that the old files are gone, so if the new upload fails, the saved image path should not be reused
							$uploadOK=1;
						}
						//PREPARE TO UPLOAD THE FILE TO THE SERVER
						if($uploadFolder){
							//if an uploadFolder was sent with the data, use it, otherwise place in default source folder
							$relativeDir="/_uploads/".$uploadFolder."/".(!$uploadFolderExact?"_source/":"");
						}elseif($curPanel){
							$relativeDir="/_uploads/".$curPanel."/_source/";
						}else{
							$relativeDir="/_uploads/_source/";
						}
						//create a complete system path
						$uploadDir=$_SERVER['DOCUMENT_ROOT'].$relativeDir;
						//2-6-23 - allow any directory depth - if the upload dir does not exist, or its parent directory, attempt to create it with the needed access permissions
                  $dirBits=explode('/_uploads/',$uploadDir); //remove trailing slash from _source/
                  $subDirs=explode('/',substr($dirBits[1],0,-1));
                  $dirStub=$dirBits[0].'/_uploads';
                  foreach($subDirs as $dr){if($dr){
                     $dirStub.='/'.$dr; if(!is_dir($dirStub)){mkdir($dirStub,accessData('uploadPerms'));}
                  }}
                  //error_log('again uploadDir: '.$uploadDir);
						##if(!is_dir(dirname($uploadDir))){mkdir(dirname($uploadDir),accessData('uploadPerms'));}
						##if(!is_dir($uploadDir)){mkdir($uploadDir,accessData('uploadPerms'));}
						if($keepName && !$uploadName){
							//if keepName exists (and uploadName does not), we will retain the original filename
							$uploadName=$rawUploadData['name'][$fCt];
						}elseif(!$uploadName){
							//create a unique name for this file
							$uploadName=($curPanel?$curPanel.'_':'').createID(12);
						}
						//replace any bad characters with underscores
						$uploadName=alphaNumOnly($uploadName,"\_\-\.",1); #$uploadName=fixFileChars($uploadName,0);
						//print $uploadName;exit;
						//now remove any existing file extension from whichever uploadName we ended up with
						$uploadName=removeExt(basename($uploadName),1,0);
						//SIMILAR TO file_upload_multi.php PROCESS - if it is OK to overwrite other files with the same name, skip the next step
						if(!$overwriteOK){
							//see if any other files in the current directory have this name, and add a number to this file if there is a duplicate
                     $ckFile=$uploadName.'.'.$ext.($GLOBALS[$inputName.'__encrypt']==1||$encryptFile?'.enc':'');
                     if(!empty($_SESSION['sitePanels'][$curPanel]['useS3'])){ #error_log('check s3 for '.$uploadDir.$ckFile); //CHECK VIA S3
                        $existingSrc=processS3FileAction("checkFile",$uploadDir.$ckFile); //will only check current extension
                     }else{
                        $curFilesArray=fileArray($uploadDir,0);
                        if(!$existingSrc=in_array($ckFile,$curFilesArray)){//exact file match not found so check image extensions
                           $existingSrc=findPngTifBmpJpgGif($uploadDir.$ckFile);//this may be same filename but different extension
                        }
                     }
                     if(!empty($existingSrc)){$uploadName.='-'.createID(4);}
						}#error_log('existingSrc: '.$existingSrc);
						//add the extension back on
						$uploadName.='.'.$ext;
						//create the full upload path and move the file
						$uploadPath=$uploadDir.$uploadName; #error_log('uploadPath: '.$uploadPath);
						//if the current file is set to be encrypted, do that here 
						//NOTE that no further processing is allowed AND that the unencrypted file is NEVER moved into the site uploads folder - it is read directly from the php uploads temp folder
						if($GLOBALS[$inputName.'__encrypt']==1||$encryptFile){ #error_log('encryption requested');
							if(!accessData('fileEncstr') && !$_SESSION['maPswd']){
								 $queryOK=0; $showMsg.='<div class="bodyBoldWarning">File encryption requested, but encryption key is not available</div>';
							}elseif($rawUploadData['error'][$fCt] != UPLOAD_ERR_OK || !is_uploaded_file($rawUploadData['tmp_name'][$fCt])){ //checks for errors and that file is uploaded
								$queryOK=0; $showMsg.='<div class="bodyBoldWarning">'.basename($rawUploadData['name'][$fCt]).' file upload failed</div>';
							}else{ #error_log('process encryption');
								adjustMemoryLimit(256); //increase memory size for encryption process
								$encryptKey = accessData('fileEncstr')?accessData('fileEncstr'):$_SESSION['maPswd'];
								if(!encryptFile($rawUploadData['tmp_name'][$fCt], $encryptKey, $uploadPath.'.enc')){
									$queryOK=0; $showMsg.='<div class="bodyBoldWarning">Unable to encrypt file '.basename($rawUploadData['name'][$fCt]).'</div>';
								}else{
									chmod($uploadPath.'.enc',0644); //setup correct permissions on the uploaded file
									$newUpload=$relativeDir.$uploadName.'.enc'; //reset the newUpload variable to just reflect the relative path to the newly uploaded file
									$uploadOK=2; //update the upload status
								}
								unlink($rawUploadData['tmp_name'][$fCt]); //remove the temp file
							}
						}elseif(!move_uploaded_file($rawUploadData['tmp_name'][$fCt], $uploadPath)){
							$queryOK=0; $showMsg.='<div class="bodyBoldWarning">Unable to upload '.basename($rawUploadData['name'][$fCt]).'</div>';
						}else{
                     //5-24-23 NFI - assume we should attempt to convert heic file formats - reset $ext and $uploadName after conversion
                     if($ext=='heic'){ #removeExt($fileName,$returnName=0,$returnExt=0,$removeEnc=0,$extToLower=0)
                        $uploadPath=heicConvert($uploadPath); $ext=removeExt($uploadPath,0,1,0,1); $uploadName=basename($uploadPath); #error_log($uploadPath.', '.$uploadName.','.$ext);
                     }
							chmod($uploadPath,0644); //setup correct permissions on the uploaded file
							$newUpload=$relativeDir.$uploadName; //now reset the newUpload variable to just reflect the relative path to the newly uploaded file
							$uploadName=''; //reset uploadName for mult-file upload use
							$uploadOK=2; //update the upload status
							//if the current file is a media file and needs to be compressed, that action will be processed in the mediaProcessSetup function
							//if the upload is a media file, and it is being compressed, the resulting compressed file path will be returned for use in the $newUpload variable
							$compPath=mediaProcessSetup($inputName,$newUpload,$ext,$curPanel,$recordID); 
                     if($compPath){$newUpload=$compPath;}
                     //image manipulation if this is an image file - same as in file_upload_multi.php
                     if(strpos($_SESSION['mediaDef']['imageFormats'],$ext)!==false){ #error_log('allowable image format');
								//make sure the uploaded image does NOT exceed the maximum allowed upload size
                        if($_SESSION['mediaDef']['uploadresize']){ #error_log('check for filesize, maxw: '.$_SESSION['mediaDef']['uploadresize']['maxW'].', maxh: '.$_SESSION['mediaDef']['uploadresize']['maxH']);
                           $forceNew=!empty($_SESSION['mediaDef']['uploadForceNew'])||!empty($_SESSION['sitePanels'][$curPanel]['uploadForceNew'])?1:0;
                           $retData=imageOutput(array('src'=>$newUpload,'format'=>$ext,'outputFolder'=>'_source','quality'=>95,'output'=>'returnURL','noWebp'=>1, //noWebp here will not prevent a webp source, just prevents forced conversion at this step
                           'noEnlarge'=>1,'maxW'=>$_SESSION['mediaDef']['uploadresize']['maxW'],'maxH'=>$_SESSION['mediaDef']['uploadresize']['maxH'],'forceNew'=>$forceNew));
                        }
								//create additional new images if requested
								if($createImages){
									if(!is_array($createImages)){$createImages=explode(",",$createImages);} //createImages is a comma delimited list of output types
									foreach($createImages as $curImage){
										if(!is_array($curImage)){
											//make an image based on the upload format if requested - if its something other than jpg, since thats always automatically generated
											if(!empty($args['useSrcFormat']) && $ext!='jpg'){$retData=imageOutput(array('src'=>$newUpload,'output'=>$curImage,'format'=>$ext,'noEnlarge'=>$noEnlarge));}
											//also make a jpg image by default
											$retData=imageOutput(array('src'=>$newUpload,'output'=>$curImage,'format'=>'jpg','noEnlarge'=>$noEnlarge));
										}else{ //specific output options are provided when each $curImage is supplied as an array
											$retData=imageOutput(array('src'=>$newUpload,'output'=>$curImage['output'],'maxW'=>$curImage['maxW'],'maxH'=>$curImage['maxH'],'format'=>$curImage['format'],
											'quality'=>$curImage['quality'],'closeBtn'=>$curImage['closeBtn'],'outputFolder'=>$curImage['outputFolder'],'db'=>$curImage['db'],'noEnlarge'=>$curImage['noEnlarge']));
										}
									}
								}
							}
                     //2-2-24 MAS - if S3 storage is requested, the completed comp should be moved to the specified AWS location and the local comp deleted
                     //NOTE - we are NOT CURRENTLY STORING ON S3 locally created images generated above
                     //2-9-24 - DO NOT process S3 here if a media item is being compressed via mediaProcessSetup() above - S3 move will happen in media_process.php
                     if(empty($compPath)&&!empty($curPanel)&&!empty($_SESSION['sitePanels'][$curPanel]['useS3'])){ #error_log('use S3');
                        processS3FileAction("putFile",$newUpload,array('rmvSrc'=>1));
                     }
						}
					}
				}
			}
			//record the new upload path for saving if available
			if($newUpload){$newUploads.=($newUploads?',':'').$newUpload;}
		} //end for($uploadFileCt)
	}
	#error_log('newUploads: '.$newUploads);
	//now return whatever file path info we have along with showMsg text
	//array(uploadComplete(0 or 1),filePath,messageText);
	switch($uploadOK){
	case 0:
		return array(0,$savedUpload,$showMsg);
		break;
		
	case 1:
		return array(0,'',$showMsg);
		break;
		
	case 2:
		return array(1,$newUploads,$showMsg);
		break;
	}
}

?>