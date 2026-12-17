<?php // this must be the very first line in your PHP file!

// You can't simply echo everything right away because we need to set some headers first!
$output = ''; // Here we buffer the JavaScript code we want to send to the browser.
$delimiter = "\n"; // for eye candy... code gets new lines

$output .= 'var tinyMCEMediaList = new Array(';


/*$printDir="/_uploads/_media_uploads/comps";
$directory = $_SERVER['DOCUMENT_ROOT'].$printDir;

// Since TinyMCE3.x you need absolute image paths in the list...
$abspath = preg_replace('~^/?(.*)/[^/]+$~', '/\\1', $_SERVER['SCRIPT_NAME']);

if (is_dir($directory)) {
    $direc = opendir($directory);

    while ($file = readdir($direc)) {
        if (!preg_match('~^\.~', $file)) { // no hidden files / directories here...
            if (is_file("$directory/$file")) {
                // We got ourselves a file! Make an array entry:
                $output .= $delimiter
				. '["'
				. utf8_encode($file)
				. '", "'
				. utf8_encode("$printDir/$file")
				. '"],';
            }
        }
    }

    $output = substr($output, 0, -1); // remove last comma from array item list (breaks some browsers)
    $output .= $delimiter;

    closedir($direc);
}*/
//if the _media_uploads table exists, grab any available media uploads - obey the approved status as well
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
if(table_exists('_media_uploads') && !empty($_SESSION['sitePanels']['_media_uploads'])){ //12-1-23 - make sure the table AND an admin panel exist before querying, in case an unused empty media or file table exists
	@$res=processDB('query',"SELECT * FROM `_media_uploads` WHERE `libfile_1`!='' AND `approved`='1' AND `isMedia`='1'");
	while(@$row=processDB('assoc',$res)){
		$lnk=""; $curExt=strtolower(removeExt($row["libfile_1"],0,1));
		if($curExt=='mp3'){
			$lnk="javascript:top.mp('".$row["libfile_1"]."','',0,0,2,0);";
		}elseif($curExt=='mp4'||$curExt=='m4v'/*||$curExt=='mov'*/){
			$lnk="javascript:top.mp('".$row["libfile_1"]."','',0,0,0,0);"; //assuming an HD video file
		}
		if($lnk){
			$output .= $delimiter.'["'.utf8_encode($row['title']).'","'.utf8_encode($lnk).'"],';
		}
	}
}

$output = substr($output, 0, -1); // remove last comma from array item list (breaks some browsers)
$output .= $delimiter;

$output .= ');'; // Finish code: end of array definition. Now we have the JavaScript code ready!

header('Content-type: text/javascript'); // Make output a real JavaScript file!

echo $output; // Now we can send data to the browser because all headers have been set!

?>