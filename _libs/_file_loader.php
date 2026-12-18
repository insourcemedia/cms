<?php //https://developers.google.com/speed/docs/best-practices/caching#LeverageBrowserCaching
$GLOBALS['noInitSetup']=1; require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); //no need to run the setup init function for this file based output
$fFiles=array(); $fType=""; $fTime=0;
//process checking for availability of a purchased media stream
if(@$estoreMediaCk==1){
	$qstr=explode('/',$_SERVER['REQUEST_URI']); $showMedia=1;
	//check to make sure thre requested order exists
	$mpRes=processDB('query',"SELECT `id`,`items`,`submitDate` FROM `orders_placed` WHERE `id`='".$qstr[2]."' LIMIT 1");
	if(processDB('rowCt',$mpRes)==0){$showMedia=0;}else{
		$mpRow=processDB('assoc',$mpRes);
		//next, make sure the requested video actually appears in this order
		$mpItems=unserialize($mpRow['items'],['allowed_classes'=>false]); $mpFound=0;
		foreach($mpItems as $mpItem){if($mpItem['id']==$qstr[3]){$mpFound=1;break;}}
		if($mpFound!=1){$showMedia=0;}else{
			//lastly, make sure the requested link has not expired
			accessData('setupPrefs','store'); //setup session store pref data
			//$endActive=time()-30;//testing expiration
			$endActive=strtotime(date("n/j/y",$mpRow['submitDate']))+86399+($_SESSION['storePrefs']['accessDays']*86400); //round to the END of the purchase day
			$remainingDays=floor(($endActive-time())/86400);
			if($endActive<time()){$showMedia=0;}
		}
	}
	//show either the requested media file, or the standard video unavailable clip
	generateVideoStream($showMedia?str_replace('/estoremedia/'.$qstr[2].'/'.$qstr[3].'/','/_uploads/estore_media/comps/',$_SERVER['REQUEST_URI']):'/_uploads/_defaults/_source/video-unavailable.mp4');
	exit; //always exit the script here
}
//process here if a file list is called as a GET variable - explode the file list on pipe character.  
//type, time and base may also be set as GET values.  base should be prepended to all file values. 
if(@strip_tags($_REQUEST['files'])){ 
	## CODE ##
}else{ //otherwise assume the request URI will include a session held group of files to load
	$fLoadGroup=strpos($_SERVER['REQUEST_URI'],'index.php')!==false?explode("_",$_SERVER['QUERY_STRING']):explode("_",$_SERVER['REQUEST_URI']); 
	#error_log('fLoadGroup[1]: '.$fLoadGroup[1]);
	//10-06-21 - IF this script is called INDEPENDENT of the site, there MAY NOT BE a SESSION with the requested files - in this case, load the header-standard.php script here to first populate the SESSION
	if(!$_SESSION['fLoads']){ #error_log('no fLoads session'); 
		setupInitContent();
		ob_start(); require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/header-standard.php"); ob_end_clean(); 
		header_remove('Content-Type'); header_remove('Expires'); header_remove("Cache-Control");
	}
	$fFiles=$_SESSION['fLoads'][$fLoadGroup[1]]['files'];
	$fType=$_SESSION['fLoads'][$fLoadGroup[1]]['type']; #error_log($fType);
	$fTime=$_SESSION['fLoads'][$fLoadGroup[1]]['time'];
}
//output files if any are available
//output files if any are available
if(@is_array($fFiles) && count($fFiles)>0){#error_log('create '.$fType);
	$reloadOffset = 60 * 60 * 24 * 300; // set to cache for 300 days - cannot set caching over 365 days
	//minify output if directed to do so in the _setup.php
	if(accessData('minifyOutput')){#error_log('minifyOutput');
		### MINIFIED OUTPUT #### -> https://github.com/mrclay/minify/
		//setup cache directory
		$cacheDir=$_SERVER['DOCUMENT_ROOT'].'/_uploads/_minify/';
		if(!is_dir($cacheDir)){@mkdir($cacheDir,accessData('uploadPerms'));}
		//setup sources
		$sources=array();
		foreach($fFiles as $fFile){$sources[]=$_SERVER['DOCUMENT_ROOT'].$fFile;}
		//setup serve options
		$options=array('files'=>$sources,'maxAge'=>$reloadOffset);
		//output via minify v 2.x if available
		if(is_dir($_SERVER['DOCUMENT_ROOT'].'/_minify')){
			set_include_path($_SERVER['DOCUMENT_ROOT'].'/_minify/lib/'.PATH_SEPARATOR.get_include_path());
			require 'Minify.php';
			require 'Minify/Cache/File.php';
			//Minify::setCache(new Minify_Cache_File()); // guesses a temp directory
			Minify::setCache($cacheDir); 
			Minify::serve('Files',$options);
		}else{ //otherwise assume we're using version 3.x installed via composer
			### https://github.com/mrclay/minify/blob/master/docs/CustomSource.wiki.md ###
			### using without composer: https://github.com/matthiasmullie/minify/issues/48 ###
			require_once(accessData('composer')."vendor/autoload.php");
			$cache = new Minify_Cache_File($cacheDir);
			$minify = new Minify($cache);
			$env = new Minify_Env();
			$sourceFactory = new Minify_Source_Factory($env, [], $cache);
			$controller = new Minify_Controller_Files($env, $sourceFactory);
			$minify->serve($controller, $options);
		}
	}else{
		#### NON-MINIFIED OUTPUT ####
		#error_log('non minified output');
		if($fType){header("Content-type: ".$fType);} //set content type if available
		header("Cache-Control: public"); //this avoids a problem with ssl caching on firefox
		//header("Cache-Control: max-age" . $reloadOffset . ", must-revalidate");
		header("Expires: " . gmdate ("D, d M Y H:i:s", time() + $reloadOffset) . " GMT");
		if($fTime){header("Last-Modified: " . gmdate("D, d M Y H:i:s", $fTime) . " GMT");} //include last modified header if available
		//now read in all of the files for delivery to the browser
		#ob_start();
		foreach($fFiles as $fFile){#error_log($fFile);
			include($_SERVER['DOCUMENT_ROOT'].$fFile); 
			print (strpos($fType,'javascript')!==false?";":"")."\n"; //add a linebreak and close any javsacript lines that were possibly left open by adding a semi-colon
		} 
		#ob_end_flush();
	}
}
?>