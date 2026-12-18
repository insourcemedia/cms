<?php ## PHP 7+ file decryption code ##

//watermark generator added for MGS - 1/6/21, updated for SMEI store 1/20/21. Adapted from MAS-LLC manual watermarking
function fileWatermarkGenerator($uRow,$uTbl="",$altPaperSize="",$noPgWatermark=0,$noHeadFootWatermark=0,$pgOrientation='portrait'){
	if(is_int($uRow)){$uRow=processDB('queryAssoc',("SELECT `id`,".($uTbl=='_estore_transactions'?"`acctID`,":"")."`firstName`,`lastName` FROM `".$uTbl."` WHERE `id`='".intval($uRow)."' LIMIT 1"));}
	if(!$uRow){return false;}
	if($uTbl=='_estore_transactions'&&$uRow['acctID']){$uRow['id']=$uRow['acctID'];} //use the account ID for the watermark if referencing the transactions database and an account ID is available
	ob_start(); 
	require($_SERVER['DOCUMENT_ROOT'].accessData('accountEstoreItemWatermark'));
	$content=ob_get_clean();
	$pdfFilePath=$_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/watermark-'.$uRow['id'].'.pdf';
	outputDOMPDF($content,$pdfFilePath,"file","",'customnopage',$pgOrientation,30,96,7,$altPaperSize);
	return $pdfFilePath;
}

function fileOutputWatermarkedPDF($uID=0,$uTbl="",$pdfTitle="",$pdfPath="",$appendPath=""){ #print 'fileOutputWatermarkedPDF'; exit;
	//check for PDF processor
	if(!$pdftk=accessData('pdftk')){die("PDF processor not found");}
	//increase memory (will have been adjusted during domPDF output in fileWatermarkGenerator)
	adjustMemoryLimit(256); 
	//retrieve either the default OR a event-specific replacement manual
	$srcPath=$_SERVER['DOCUMENT_ROOT'].$pdfPath; #error_log($srcPath);exit;
	$srcPathBits=removeExt($srcPath,1,1,0,1); //removeExt($fileName,$returnName=0,$returnExt=0,$removeEnc=0,$extToLower=0)
	$srcExt=$srcPathBits[1];
	//make sure a malicious user is not trying to access a php or javascript file
	if($srcExt=="php" || $srcExt=="js"){die('you cannot access this file.');}
	//setup output name/path
	$outputName=alphaNumOnly($pdfTitle?$pdfTitle:basename($srcPathBits[0]),'-',1,1).'.pdf';
	$outputPath=$_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/'.$outputName;
	//if this file is encrypted, decrypt and download here if possible
	$decryptPath="";
	if($srcExt=='enc'){
		$decryptKey=accessData('fileEncstr');#?accessData('fileEncstr'):$_SESSION['maPswd'];
		$decryptPath=$_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/'.basename($srcPath).'.pdf';
		if(!decryptFile($srcPath, $decryptKey, $decryptPath)){die('Unable to decrypt the requested file. Please contact the site admin.');}
		$srcPath=$decryptPath;
	}
	//get the orientation of the current PDF file
	#print $pdftk.' '.escapeshellarg($srcPath).' dump_data'; exit;
	exec($pdftk.' '.escapeshellarg($srcPath).' dump_data',$pdfData); #var_dump($pdfData); exit;
	$pgOrientation="portrait";
	foreach($pdfData as $pD){
		$pD=explode(":",$pD);
		if(stripos($pD[0],'dimension')!==false){#print $pD[1].'<br>';
			$pDim=explode(" ",trim($pD[1]));
			if(intval($pDim[0])>intval($pDim[1])){$pgOrientation="landscape";}
			break;
		}
	}#print $pgOrientation; exit;

	//create watermark file
	if(!$watermarkPath=fileWatermarkGenerator($uID,$uTbl,'A4',0,0,$pgOrientation)){die("Unable to generate watermark".(!$uID?" - no account ID provided":""));}
	#print $outputName.'<br />'.$outputPath.'<br />'.$watermarkPath; exit; 
	
	//if an appended manual file was specified, retrieve the filepath here and create a new source file for watermarking - these will NEVER BE ENCRYPTED
	if($appendPath){
		$appendedOutputPath=str_replace('.pdf','_appended.pdf',$appendPath);
		exec($pdftk.' '.escapeshellarg($srcPath).' '.escapeshellarg($appendPath).' cat output '.escapeshellarg($appendedOutputPath));
	}	
	//create the watermarked PDF for output
	#print $pdftk.' '.escapeshellarg(($appendedOutputPath?$appendedOutputPath:$srcPath)).' multistamp '.escapeshellarg($watermarkPath).' output '.escapeshellarg($outputPath); exit;
	exec($pdftk.' '.escapeshellarg(($appendedOutputPath?$appendedOutputPath:$srcPath)).' multistamp '.escapeshellarg($watermarkPath).' output '.escapeshellarg($outputPath));
	//remove any temporary files
	unlink($watermarkPath);
	if($decryptPath){unlink($decryptPath);}
	if($appendedOutputPath){unlink($appendedOutputPath);}
	
	$inline=0; ## NOTE - inline manual output seems to create an infinite loop so DONT use this option ##		
	
	header("Content-Length: ".filesize($outputPath));
	header("Content-type:application/pdf");
	header("Content-Disposition: ".($inline?'inline':'attachment')."; filename=".$outputName); ## NOTE - inline seems to create an infinite loop so DONT use that option ##
	//readfile($fileInfo[1]);//NOTE THAT THE METHOD BELOW USES LESS MEMORY AND WILL WORK FOR LARGE FILE DOWNLOADS
	if(!$file=fopen($outputPath,'rb')){die('Unable to output the requested file.  Please contact the site admin.');}
	while(!feof($file) && (connection_status()==0)){
		print(fread($file,1024*8));
		flush();
	}
	fclose($file);
	unlink($outputPath);
	exit;
}

function parseSrc($src,$prefix=""){
	if(strpos($src,'http')===0){
		$isRemote=1; $filepath=$src; //dont modify remote paths
	}else{
		$isRemote=0; $urlData=parse_url($src);
		$filepath=$_SERVER['DOCUMENT_ROOT'].($prefix?$prefix:'').$urlData["path"];
	}
	//make sure a malicious user is not trying to access a php or javascript file
	$ext = pathinfo($filepath, PATHINFO_EXTENSION);
	if($ext=="html" || $ext=="php" || $ext=="js"){die('you cannot access this file.');}
	return array(basename($src),$filepath,$isRemote);
}

function downloadFile($src="",$dir=0,$zip=0,$srcList="",$altName="",$forceDownload=0,$prefix="",$preserveEnc=0,$useSrcDirs=0,$noDateSfx=0){ #error_log('src: '.$src.', altName: '.$altName); return;
	$tmpFiles=array(); //array to hold any temporary files to be deleted when output is complete
   awsUploadDirs(); //8-28-24 - setup global for any aws upload directories
	//11-5-21 - MAS - check to see if an active user account login is required to access to current file
	if(!$_SESSION['admin'] && $src && strpos($src,'|')===false && accessData('accountsActive') && accessData('accountsFiles') && accessData('accountsFileDownloadLoginReq')){
      if(!customVarSetup('allAccessAcct') || $_SESSION['usract']['id']!=customVarSetup('allAccessAcct')){
         #$q="SELECT GROUP_CONCAT(`id`) AS IDs FROM `_usracts` WHERE `documents` LIKE '%".escapeString(basename($src))."%'"; error_log($q);
         $q="SELECT GROUP_CONCAT(`id`) AS IDs FROM `_usracts` WHERE `documents`='".escapeString($src)."' OR `documents` LIKE '".escapeString($src)."|%' OR `documents` LIKE '%|".escapeString($src)."|%' OR `documents` LIKE '%|".escapeString($src)."'"; #error_log($q);
         $loCk=processDB('queryAssoc',$q);
         if($loCk && $loCk['IDs']){
               if(!$_SESSION['usract']['id'] || (empty($_SESSION['usract']['allAcctFileAccess']) && !in_array($_SESSION['usract']['id'],explode(',',$loCk['IDs'])))){
               die('<div style="padding-top:20px;text-align:center;"><p>You must be logged in to the account which owns this file to access it.</p>
               <p>Log in to your account here: <a href="'.siteHostURL().'?acctlogin=1">'.siteHostURL().'?acctlogin=1</a>.</p><p>Then select "Account documents".</p></div>');
            }
         }
      }
   }

	//if(ini_get('zlib.output_compression')){ini_set('zlib.output_compression', 0);} //make sure this outut isnt compressed... not sure if this matters here
	if(strpos($src,'tbfl|')===0||strpos($src,'admfl|')===0){ //if the table file indicator string was provided in the source variable, the file will be retrieved from the specified data table
		$dVars=explode('|',$src); //dVars values will be: tbfl, file table, file record ID, file column, download tracking column (if tracking), admin account required (optional)
		$fTbl=alphaNumOnly($dVars[1],"\_",1,1); 
      $fID=intval($dVars[2]); 
      $fCol=alphaNumOnly($dVars[3],"\_",1,1); 
      $fTrkCol=alphaNumOnly($dVars[4],"\_",1,1); 
      $aReq=$dVars[0]=='admfl'?1:intval($dVars[5]);
		if($aReq && !$_SESSION['userProfile']['userRecID']){exit;} //if an active admin account is required but not available, abort the download
      $altDbOpen=accessData('altTableDbCheck','connect',$fTbl); //connect to alternate database if needed
		$row=processDB('queryAssoc',"SELECT `".$fCol."`".(!empty($_SESSION['sitePanels'][$fTbl]['loginReq'])?",`loginReq`":'')." FROM `".$fTbl."` WHERE `id`=".$fID." LIMIT 1");
		if($_SESSION['sitePanels'][$fTbl]['loginReq'] && $row['loginReq'] && !$_SESSION['usract']['id']){ //11-1-22 CGA - if this file is marked as loginRequired, and this table has login requirement option
			die('<p>You must be logged in to access this file.</p><p>Log in to your account here: <a href="'.siteHostURL().'?acctlogin=1">'.siteHostURL().'?acctlogin=1</a>. Then reload the download link.</p>');
      }
		$src=$row[$fCol]; $srcExt=removeExt($src,0,1,0,1);
		//only force the download if needed - if the current file is a PDF or image file.  It seems the force download file data output can sometimes result in corrupt files (JSD)
		## just use whatever forceDownload value was passed ##
		#$forceDownload=$srcExt=='pdf'||strpos($_SESSION['mediaDef']['mediaImageFormats'],$srcExt)!==false?1:0;
		//increment the general (non-user specific) download tracking if requested
		if($fTrkCol){
			processDB('query',"UPDATE `".$fTbl."` SET ".$fTrkCol."=".$fTrkCol."+1 WHERE id=".$fID);
		}
		if($altDbOpen){connectDB();$altDbOpen=0;}
	}
	if(strpos($src,'ftk|')===0){ //if the file track argument was provided, this is an account specific download tracking request
		# 1/20/21 - add ability to output a watermarked file by referencing the order rather than an account, in cases when NOT tracking items directly via account - SMEI
		$dVars=explode('|',$src); //dVars values will be: ftk, estore record ID, track record ID, track table, track column
		$fTp=substr($dVars[2],0,1);
		$eID=intval($dVars[1]); 
		$tID=intval(substr($dVars[2],$fTp=='o'?1:0)); 
		$tTbl=alphaNumOnly($dVars[3]?$dVars[3]:($fTp=='o'?'_estore_transactions':'_usracts'),"\_",1,1);
		$tCol=alphaNumOnly($dVars[4]?$dVars[4]:($fTp=='o'?'items':'estoreItems'),"\_",1,1); 
		$tForce=intval($dVars[5]?$dVars[5]:0);
		$uActID=intval($dVars[6]?$dVars[6]:($tID?$tID:0)); //$dVars[6] added for JSD member-access.php 6-14-24
		//1/6/21 MAS - require the associated user account for accessing this file - as long as a user account ID is included in the file link (rather than an order number)
		if($fTp!='o' && accessData('accountEstoreItemLoginReq') && !$_SESSION['admin'] && (!$_SESSION['usract']['id'] || $_SESSION['usract']['id']!=$uActID)){
			die('<div style="padding-top:20px;text-align:center;"><p>You must be logged in to the account which owns this file to access it.</p>
         <p>Log in to your account here: <a href="'.siteHostURL().'?acctlogin=1">'.siteHostURL().'?acctlogin=1</a>.</p><p>Then select "View purchased items".</p></div>');
		}
		$altDbOpen=accessData('altTableDbCheck','connect',$tTbl); //connect to alternate database if needed
		if($tForce){$pItems['force']=array('id'=>$eID);}
		else{
			$tRow=processDB('queryAssoc',"SELECT `".$tCol."` FROM `".$tTbl."` WHERE `id`='".$tID."' LIMIT 1");
			$pItems=$tRow[$tCol]?unserialize($tRow[$tCol],['allowed_classes'=>false]):array();
		}
		foreach($pItems as $k => $itmVals){
			if($itmVals['id']==$eID){ //find specified file
				$pRow=processDB('queryAssoc',"SELECT `title`,`libfile_file` FROM `_estore_items` WHERE `id`=".$eID." LIMIT 1");
				$src=$pRow['libfile_file']; if(!$src){die("Unable to locate the selected file.");}
				$srcExt=removeExt($src,0,1,0,1); $srcExtNoEnc=removeExt($src,0,1,1,1);
				//only force the download if specified or needed - if the current file is a PDF or image file.  It seems the force download file data output can sometimes result in corrupt files (JSD)
				$forceDownload=$forceDownload?$forceDownload:($srcExt=='pdf'||strpos($_SESSION['mediaDef']['mediaImageFormats'],$srcExt)!==false?1:0);
				//a matching product ID was found, so update the download count for this product and update the database, then output the file if available
				if(!$_SESSION['admin']){ //1-7-21 - DONT increment the download count if the current user is an admin user - assume this download is being performed by the admin and not a regular user
					$pItems[$k]['downloads']+=1; 
					$uRes=processDB('query',"UPDATE `".$tTbl."` SET `".$tCol."`='".escapeString(serialize($pItems))."',`tStamp`='".time()."' WHERE `id`=".$tID." LIMIT 1");
				}
				//if PDF watermarking is requested, complete the output in the watermarking function - script will exit at the end of that function
				if($srcExtNoEnc=='pdf' && accessData('accountEstoreItemWatermark')){fileOutputWatermarkedPDF($tID,$tTbl,$pRow['title'],$src,"");exit;}
				break;
			}
		}
		if($altDbOpen){connectDB();$altDbOpen=0;}
		if(!$srcExt){die("Unable to locate the selected file.");}
	}
	//parse src into various variables - DO NOT continue if there is no source
	if($src || $srcList){
		set_time_limit(0);
		//common headers
		header("Pragma: public");
		header("Pragma: no-cache");
		header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); 
		header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
		header("Cache-Control: private",false);
		//header("Content-Transfer-Encoding: binary");
		if($srcList){ //if srcList was sent, convert it to an array if needed
			if(!is_array($srcList)){$srcList=explode("|",$srcList);} #errorLogArray($srcList);
			//if srcList only contains one item, and we're NOT EXPLICITLY creating a zip file, then set the src variable to that item and unset the srcList 
			if(count($srcList)==1&&!$zip){$src=$srcList[0];$srcList=0;if($dir){$altName=$dir;}}
		}
		//output single, non-ziped file here
		if($src && !$zip && !$srcList){
         $srcExt=removeExt($src,0,1,0,1); #removeExt($fileName,$returnName=0,$returnExt=0,$removeEnc=0,$extToLower=0)
         //4-12-23 get file path _uploads sub directory for use below if available
         $uploadSubDir=""; if(strpos($src,'_uploads/')!==false){$f=explode('_uploads/',$src); $f=explode('/',$f[1]); $uploadSubDir=$f[0];}
			//if this file is encrypted, decrypt and download here if possible
			$decryptKey=($srcExt=='enc'&&!$preserveEnc)?(accessData('fileEncstr')?accessData('fileEncstr'):$_SESSION['maPswd']):0;
			if(strpos($src,'emhtml|')===0){ //if this is a dynamically generated database email HTML file, output here - used for outputting records as individual HTML files (blog posts for instance)
				@$dVars=explode('|',$src); //dVars values will be: html, table name, record ID
				$htmlContent=sendToSubscribers($dVars[1],$dVars[2],3);
				header('Content-Type: text/html');
				header("Content-Disposition: attachment; filename=".urlPrepString(trim($htmlContent[0])).'.html');
				header('Cache-Control: max-age=0');
				print $htmlContent[1];
				exit;
         //4-12-23 - MAS - point to this file on the S3 server if needed
      #}elseif($uploadSubDir && !file_exists($_SERVER['DOCUMENT_ROOT'].$src) && accessData('awsUploadDirs') && (accessData('awsUploadDirs')===true || (is_array(accessData('awsUploadDirs')) && in_array($uploadSubDir,accessData('awsUploadDirs'))))){
      }elseif($uploadSubDir && !file_exists($_SERVER['DOCUMENT_ROOT'].$src) && !empty($GLOBALS['awsUploadDirs']) && in_array($uploadSubDir,$GLOBALS['awsUploadDirs'])){
         if($srcExt=='pdf'){header("Location: ".processS3FileAction('retURL',$src));}
            else{
               $remoteURL=processS3FileAction('retURL',$src);
               header("Content-type: application/x-file-to-save"); 
               header("Content-Disposition: attachment; filename=".basename($src));
               ob_end_clean(); //readfile seems to send to the output buffer no problem for large files - not sure ob_end_clean() is needed here, but doesn't hurt
               readfile($remoteURL);
               exit;
            }
         //9-14-21 - DBH - large video files do terrible being read through the site, so download directly if possible - in object storage set headers to force download! //https://www.liquidweb.com/kb/what-is-object-storage/
			//ex: aws --endpoint-url https://objects.liquidweb.services s3 cp --content-type 'application/octet-stream' --metadata-directive REPLACE <sourceVideoFile.mp4> s3://<bucket>/<SavedVideoFile.mp4>
			}elseif(accessData('awsBucketURL') && strpos($src,accessData('awsBucketURL'))!==false && !accessData('awsNoAuth')){ //create credentialed access URL for authenticated aws files
				header("Location: ".processS3FileAction('retURL',$src)); exit;
			//if the file is NOT a media, image or a file to be decrypted and forceDownload was not required, OR a remote file that must be downloaded via fopen below, simply redirect to that file
			}elseif((!$decryptKey && !$forceDownload && strpos($_SESSION['mediaDef']['mediaImageFormats'],$srcExt)===false) || (strpos($src,"://")!==false && !empty(accessData('remoteFilesDirectDownload')))){ 
				if(strpos($src,"://")===false){$src=siteHostURL().$src;} #error_log('non-force download, location= '.$src);
				header("Location: ".$src); exit;
			}else{
				$fileInfo=parseSrc($src,$prefix);
				$outputName=str_replace(' ','_',($altName?alphaNumOnly($altName,"\_\-\.",1,1,0).'.'.removeExt($fileInfo[0],0,1,0,1):$fileInfo[0]));
				if(substr($outputName,-4,4)=='.enc'){$outputName=substr($outputName,0,-4);} //remove the enc from the output zip name if needed
            $outputExt=removeExt($outputName,0,1,0,1);
				if($decryptKey){
					$decryptPath=substr($fileInfo[1],0,-4);
					if(!decryptFile($fileInfo[1], $decryptKey, $decryptPath)){die('Unable to decrypt file');}
					$fileInfo[1]=$decryptPath;
				}
				if($fileInfo[2]){ //if this is a remote file, first use CURL to get filesize data - 8/28/21 - DBH - NOT GOOD FOR LARGE REMOTE FILES - server refuses to flush the data to the browser while reading the file for some reason
					$fCurl = curl_init($fileInfo[1]);
					curl_setopt($fCurl, CURLOPT_FOLLOWLOCATION, true); //Set CURLOPT_FOLLOWLOCATION to TRUE so that our cURL request follows any redirects.
					curl_setopt($fCurl, CURLOPT_RETURNTRANSFER, true); //We want curl_exec to return  the output as a string.
					curl_setopt($fCurl, CURLOPT_HEADER, true); //Set CURLOPT_HEADER to TRUE so that cURL returns the header information.
					curl_setopt($fCurl, CURLOPT_NOBODY, true); //Set CURLOPT_NOBODY to TRUE to send a HEAD request. This stops cURL from downloading the entire body of the content.
					curl_exec($fCurl); //Execute the request.
					$fileSize = curl_getinfo($fCurl, CURLINFO_CONTENT_LENGTH_DOWNLOAD); //Retrieve the size of the remote file in bytes.
				}else{
					$fileSize = @filesize($fileInfo[1]); //get local file filesize
				}
            $pdfInline=!$forceDownload&&$outputExt=='pdf'?1:0; //allow encrypted PDFs to appear inline if possible
            $imageInline=!$forceDownload&&strpos($_SESSION['mediaDef']['imageFormats'],$outputExt)!==false&&empty($_SESSION['masterPrefs']['forceImgDownload'])?1:0; //11-13-25 NFI - allow images to open directly if not forced to download
				header("Content-Length: ".$fileSize);
            header("Content-type: ".($imageInline?"image/".($outputExt=='jpg'?'jpeg':$outputExt):"application/".($pdfInline?'pdf':'octet-stream')));
				header("Content-Disposition: ".($pdfInline||$imageInline?'inline':'attachment')."; filename=".$outputName);
				//readfile($fileInfo[1]);//NOTE THAT THE METHOD BELOW USES LESS MEMORY AND WILL WORK FOR LARGE FILE DOWNLOADS
				if($file=fopen($fileInfo[1],'rb')){
					while(!feof($file) && (connection_status()==0)){
						print(fread($file,1024*8));
						flush();
					}
					fclose($file);
				}
				if($decryptPath){unlink($decryptPath);unset($decryptPath);}
            if($pdfInline||$imageInline){exit;}
			}
		}elseif($zip || $srcList){#error_log("process");errorLogArray($srcList);
			//setup path to the temp directory and make sure this directory exists
			$tempDir=$_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/";
			if(!is_dir($tempDir)){@mkdir($tempDir,accessData('uploadPerms'));}
			//setup output naming and archive directory based on whether we have one or more files
			$dir=$dir?str_replace(" ","_",$dir):"Files"; //create directory name if needed
			$outputName=$altName?alphaNumOnly($altName,"\_\-\.",1,1,0):($srcList?$dir:basename($src)); //output filename is either directory name for srcLists or the filename itself
			if(substr($outputName,-4,4)=='.enc'){$outputName=substr($outputName,0,-4);} //remove the enc from the output zip name if needed
			//$addDir=$srcList||$useSrcDirs?1:0; //create a directory within the zip file if srcList provided (even if srcList has only one item)
			if($src){$srcList=array($src);} //add this single item to the srcList array so that from here out we are always working with the srcList array
			$tempFiles=array(); //setup an array to hold any temporary file paths for deletion below - for unencrypted files
			//cycle through the srcList array, adding items to the archive
			for($i=0;$i<count($srcList);$i++){
				$src=$srcList[$i]; #error_log('srcList item: '.$src);
				$fileInfo=parseSrc($src,$prefix);
				if(is_file($fileInfo[1])){#error_log('src file: '.$fileInfo[1]);
					$srcExt=removeExt($src,0,1,0,1);
					//if this file is encrypted, decrypt and download here if possible
					$decryptKey=($srcExt=='enc'&&!$preserveEnc)?(accessData('fileEncstr')?accessData('fileEncstr'):$_SESSION['maPswd']):0;
					if($decryptKey){
						$decryptPath=dirname($fileInfo[1]).'/'.substr(basename($src),0,-4); //create path to temporary unencrypted file
						if(is_file($decryptPath)){$decryptPath=dirname($fileInfo[1]).'/'.substr(basename($src),0,-8).'_'.rand(10000,99999).substr(basename($src),-8,4);} //be sure not to overwrite existing output files
						if(!decryptFile($fileInfo[1], $decryptKey, $decryptPath)){die('Unable to decrypt file');}
						$srcList[$i]=$tempFiles[]=$decryptPath; //replace the encrypted filepath in the srcList with the unencrypted temp file path, also add this temp path to the tempFiles array
					}else{
						$srcList[$i]=$fileInfo[1]; //if not dealing with encryption, simply replace the relative filepath in the srclist with the complete system path for the current file
					}
				}
			} #errorLogArray($srcList);
			//create the archive object and add all files to the archive
         $zipContainer=$tempDir.md5(microtime().rand()); //outer container, ensures no conflicts if someone else is also outputting files with the same directory name
         mkdir($zipContainer,accessData('uploadPerms')); 
         $zipDir=$zipContainer.'/'.$dir; #error_log($zipDir); //create inner zip files container
         mkdir($zipDir,accessData('uploadPerms'));
         foreach($srcList as $zpSrc){#error_log('zpSrc: '.$zpSrc);
            $curZipDir=$zipDir;
            if($useSrcDirs && strpos($zpSrc,"/_uploads")!==false){ //recreate relative filepaths within the zip directory
               $relPath=explode("/_uploads/",dirname($zpSrc),2);
               $relPathBits=explode('/',$relPath[1]);
               foreach($relPathBits as $pBit){#error_log('pBit: '.$pBit);
                  $curZipDir.='/'.$pBit;
                  if(!is_dir($curZipDir)){mkdir($curZipDir,accessData('uploadPerms'));}
               }
            }
            exec("cp ".$zpSrc." ".$curZipDir."/".basename($zpSrc)); #error_log("cp ".$zpSrc." ".$curZipDir."/".basename($zpSrc));
         }
         $zipFile=$zipDir.'.zip';
         chdir($zipContainer);
         exec("zip -r ".basename($zipFile)." ".basename($zipDir)); #error_log("zip -r ".basename($zipFile)." ".basename($zipDir));
			//force immediate download of the zip file
			header("Content-type: application/octet-stream");
			header("Content-disposition: attachment; filename=".str_replace(' ','_',$outputName.($altName||$noDateSfx?'':'_'.date("n-j-y"))).".zip"); //for IE
			//readfile($fileInfo[1]);//NOTE THAT THE METHOD BELOW USES LESS MEMORY AND WILL WORK FOR LARGE FILE DOWNLOADS
			//print file_get_contents($zipDir); //output the zip file
			if($file=fopen($zipFile,'rb')){
				while(!feof($file) && (connection_status()==0)){
					print(fread($file,1024*8));
					flush();
				}
				fclose($file);
			}
         exec("rm -rf ".$zipContainer); //remove zip staging directory
         if(!empty($tempFiles)){ //remove any temp files
            foreach($tempFiles as $tmpFl){unlink($tmpFl);}
         }
		}
	}
}
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set.
if(strpos($_SERVER['PHP_SELF'],'file_download.php')!==false){
	session_cache_limiter('none');
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	if($_REQUEST['urq'] && !$_SESSION['userProfile']['userRecID']){exit;} //exit immediately if an open user profile is required for this download
	//setup session media def data
	#mediaDefSetup(); - done in _setup.php now
	//file_download.php?dir=name of zip directory (if creating a zipped file) & zip=1 OR 0 & src=source path from site root OR complete URL to a file
	$src=strip_tags($_REQUEST['bdc']?base64_decode($_REQUEST['src']):$_REQUEST['src']); //base64 decode the source if requested
	$zip=strip_tags($_REQUEST['zip']);
	$srcList=strip_tags($_REQUEST['srcList']);
	$prefix=strip_tags($_REQUEST['prefix']);
	$altName=strip_tags($_REQUEST['altName']);
	$dir=strip_tags($_REQUEST['dir']);
	$forceDownload=strip_tags($_REQUEST['fcdwn']);
	$dTrack=strip_tags($_REQUEST['ftk']);
	$preserveEnc=strip_tags($_REQUEST['psvEnc']);
	$useSrcDirs=strip_tags($_REQUEST['srcDirs']);

   //7-2-25 - if no src or srcList or dir was set, check to see if there are no variables provided in the GET string.  if not, and the get string contains "/_uploads/", then assume it is a filepath
   if(empty($src) && empty($srcList) && empty($dir) && !empty($_SERVER['QUERY_STRING']) && stripos($_SERVER['QUERY_STRING'],'/_uploads/')!==false){
      $src=$_SERVER['QUERY_STRING'];
   }
	
	################################
	//If an account ID is included in the src parameter, make sure that account is open before allowing file download (NEEDS TESTING)
	if(strpos($src,'|')!==false){
		$srcArgs=explode('|',$src);
		if(intval($srcArgs[1])>0){
         if(!$_SESSION['usract']['id'] && !$_SESSION['admin']){
				$acctReq=1; validatePageURL();
			}elseif($_SESSION['usract']['id'] && $_SESSION['usract']['id']!=intval($srcArgs[1]) && empty($_SESSION['usract']['allAcctFileAccess']) && !$_SESSION['admin']){
            #die('<div style="padding-top:20px;text-align:center;"><p>You must be logged in to the account which owns this file to access it.</p>
            #<p>Log in to your account here: <a href="'.siteHostURL().'?acctlogin=1">'.siteHostURL().'?acctlogin=1</a>.</p><p>Then try this file link again.</p></div>');
            unset($_SESSION['usract']); #error_log($_SERVER['REQUEST_URI']);
            die('<div style="padding-top:20px;text-align:center;"><p>You must be logged in to the account which owns this file to access it.</p>
            <p>Please <a href="'.siteHostURL().$_SERVER['REQUEST_URI'].'">click here to try again</a>.</p></div>');
			}else{
				$src=$srcArgs[0];
			}
		}
	}
	################################
	
	#$chStr="--- REQUEST variables ---";
	#foreach($_REQUEST as $k => $v){$chStr.="\n".$k.": ".$v;}
	#mail('admin@insourcemedia.com','MAS file download vars',$chStr);
	
	#error_log($srcList);
	if($dTrack){ //if download track data was provided, any file downloads will be processed here
		downloadFileTrack(base64_decode($dTrack)); //IS THIS USED ANYMORE? 
	}else{
		downloadFile($src,$dir,$zip,$srcList,$altName,$forceDownload,$prefix,$preserveEnc,$useSrcDirs);
	}
}

?>