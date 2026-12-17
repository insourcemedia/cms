<?php
//removeFiles function
function removeFiles($route='',$checkFile='',$pathPrefix='',$defFolders=0,$remoteOnly=0){#error_log('removeFiles - route: '.$route.', checkFile: '.$checkFile.', pathPrefix: '.$pathPrefix.', defFolders: '.$defFolders);
   awsUploadDirs(); //8-28-24 - setup global for any aws upload directories
	switch($route){
		case 'imageTemp':
			#print 'removing temp files';
			$tempPaths=array('/_images/_imageTemp/','/_uploads/_imageTemp/');
			foreach($tempPaths as $curPath){
				$checkDir=$_SERVER['DOCUMENT_ROOT'].$curPath;
				if(@is_dir($checkDir)){
					#print "<br> in directory: ".$checkDir;
					//create an array of all the files in the current directory
					$dirFiles=fileArray($checkDir,1);
					#print_r($dirFiles);
					foreach($dirFiles as $curFile){	
						$filePath=$checkDir.$curFile;
						$fileAge=filemtime($filePath);
						#print "<br> file name: ".$curFile."  file age: ".intval(time()-$fileAge)."  time before deletion: ".intval(3600-(time()-$fileAge));
						//delete the current temp Image file if it is over 1 hour old (3600 seconds)
						if(intval(time()-$fileAge)>3600){@unlink($filePath);}
					}
				}
			}
		break;
		case 'fileSearch':
			if(!$checkFile){return;}
	      //checkFile may be a comma separated list of files
			$checkFiles=explode(',',$checkFile); #errorLogArray($GLOBALS['awsUploadDirs']);
			foreach($checkFiles as $ckFile){#error_log('find '.$ckFile);
            //4-11-23 MAS - attempt to remove a files from the S3 server if in use and specified
            if(!empty($GLOBALS['awsUploadDirs']) && strpos($ckFile,'_uploads/')!==false){
               $f=explode('_uploads/',$ckFile); $f=explode('/',$f[1]);
               #if($remoteOnly || (accessData('awsUploadDirs') && (accessData('awsUploadDirs')===true || (is_array(accessData('awsUploadDirs')) && in_array($f[0],accessData('awsUploadDirs')))))){
               if($remoteOnly || in_array($f[0],$GLOBALS['awsUploadDirs'])){ #error_log('S3 file: '.$ckFile);
                  processS3FileAction("deleteFile",$ckFile);
                  if($remoteOnly){continue;} //dont look for related local files if requested
               }
            }
				//if ckFile is a file path and not just a file name, attempt to remove this file before checking other folders 
				if($ckFile!=basename($ckFile)){@unlink($_SERVER['DOCUMENT_ROOT'].$ckFile);}
				//only continue here if either or both of the $pathPrefix and $defFolders arguments are something other than zero
				if($pathPrefix || $defFolders){
					//now setup folder searchpaths for finding any other files with the ckFile name
					$checkFolders=array();
					//if not checking the default folders, assume that pathPrefix argument will be one or more complete folder paths to check
					if($pathPrefix && !$defFolders){$checkFolders=explode(",",$pathPrefix);}
					//if checking default folders, create a listing of all subfolders within the current upload area folders
					if($defFolders){#error_log('check defFolders');
						$folderRoot=$pathPrefix?'/_uploads/'.$pathPrefix:dirname(dirname($ckFile)); #error_log('folderRoot: '.$folderRoot);
						@$rootDirs=scandir($_SERVER['DOCUMENT_ROOT'].$folderRoot); #error_log('rootDirs: ');errorLogArray($rootDirs);
						if(@$rootDirs){
							foreach($rootDirs as $curDir){#error_log('curDir: '.$curDir);
								if(strpos($curDir,'.')===false){array_push($checkFolders,$folderRoot.'/'.$curDir.'/');}
							}
						}
					}
					//errorLogArray($checkFolders);
					//remove any path values from the ckFile variable
					$fileName=basename($ckFile);
					//remove any file extension
					$fileName=removeExt($fileName,1,0);
					//now scan the requested folders for any matching files
					foreach($checkFolders as $curFolder){
						$checkDir=$_SERVER['DOCUMENT_ROOT'].$curFolder;
						//first make sure the directory we're looking for exist 
						if(is_dir($checkDir)){
							//create an array of all the files in the directory were checking
							$dirFiles=fileArray($checkDir,0);
							foreach($dirFiles as $curFile){
                        //grab the extension WITHOUT the dot
                        $curExt=removeExt($curFile,0,1);
                        //reset curFile without the extension
                        $curFile=removeExt($curFile,1,0);
								//if a name match was found, remove the file
								if($curFile==$fileName){@unlink($checkDir.$fileName.".".$curExt);}
							}
						}
					}
				}
			}
		break;
	}
}

//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set.
if(strpos($_SERVER['PHP_SELF'],'file_remove.php')!==false){
	#session_cache_limiter('none');
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	//check for imgFile or checkFile sent variable
	if(!$ckFile=strip_tags($_REQUEST['imgFile'])){$ckFile=strip_tags($_REQUEST['checkFile']);}
	$pathPrefix=strip_tags($_REQUEST['pathPrefix']??'');
	$defFolders=intval($_REQUEST['defFolders']??0);
	//if route variable was not sent, assume that we should clean out the image temp folders
	$route=strip_tags($_REQUEST['route']); if(!$route){$route='imageTemp';}
	//process file removal
	removeFiles($route,$ckFile,$pathPrefix,$defFolders);
}

?>