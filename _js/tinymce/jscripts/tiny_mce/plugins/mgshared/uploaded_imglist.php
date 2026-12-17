<?php 
//grab standard includes & setup media def
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
mediaDefSetup();

#error_log($_SESSION['curPanel']);

//reset variables - ONLY show source images, since they are always prepped for a particluar insertion
$ckDirs=array("/_uploads/_image_uploads/_source");

//include the current control panel's upload directory if available (11-6-20)
if($_SESSION['curPanel'] && !$_SESSION['sitePanels'][$_SESSION['curPanel']]['shareImages']){
	$ckDirs[]="/_uploads/".$_SESSION['curPanel']."/_source";
}

$retFiles=array();
$output="";


//look through specified folders for files to list
foreach($ckDirs as $curDir){
	$fullDir=$_SERVER['DOCUMENT_ROOT'].$curDir;
	if(is_dir($fullDir)){
		$dirHandle=opendir($fullDir);
		while($file=readdir($dirHandle)) {
			 // make sure this file exists, is not a hidden file or subdirectory, and has an acceptible image extension
			if(!preg_match('~^\.~',$file) && is_file($fullDir.'/'.$file) && !is_dir($fullDir.'/'.$file) && strpos($_SESSION['mediaDef']['imageFormats'],removeExt($file,0,1))!==false){
				// We got ourselves a file! Make an array entry
				$retFiles[removeExt($file,1,0)]=editorImgOptsPrep($curDir.'/'.$file);
			}
		}
		closedir($dirHandle);
	}
}

ksort($retFiles,SORT_NATURAL|SORT_FLAG_CASE);

foreach($retFiles as $fName => $fData){
	$output.=($output?',':'').'["'.utf8_encode($fName).'", "'.utf8_encode($fData).'"]';
}

header('Content-type: text/javascript'); // Make output a real JavaScript file!
echo 'var tinyMCEImageList = new Array('.$output.');'; // Now we can send data to the browser because all headers have been set!
?>