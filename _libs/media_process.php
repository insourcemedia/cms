<?php 
####################################
# THIS SCRIPT REQUIRES FFMPEG 3.2+ #
####################################

//grab setup code
$GLOBALS['noInitSetup']=1; # 1/31/20 - DONT need any database or global connections - since this is accessed via command line PHP, MAMP MySQL will not be available and will throw an error
require_once('_setup.php');

//process media que if available
if(strpos($argv[1],'que')===0){ #error_log('process que');
	$tempSysDir=$argv[2].'/_uploads/_imageTemp/';
	$que=$tempSysDir.$argv[1].'.txt';
	if(is_file($que)){
		$qData=explode("\n",file_get_contents($que));
		foreach($qData as $cmd){
			if(trim($cmd)!=""){
				$cmd=explode('||',$cmd);
				#file_put_contents($argv[2].'/_uploads/_imageTemp/proclog.txt',"\n".'foreach que cmd: '.$cmd[1]."\n",FILE_APPEND); 
				exec($cmd[1]);
				#exec($cmd[1].' > '.$tempSysDir.$cmd[0].'_.txt 2>&1 & echo $! >> '.$tempSysDir.$cmd[0].'_.pid.txt');
				#exec(sprintf("%s > %s 2>&1 & echo $! >> %s",$convertCMD,$tempSysDir.$compName.'_.txt',$tempSysDir.$compName.'_.pid.txt'));
				#error_log('execution finished');
			}
		}
		//remove the que file when finished
		exec('rm -f '.escapeshellarg($que));
	}
//otherwise process current media item
}else{ #error_log('process item');
	//unpack received variables
	$docRoot=$argv[1];
	$compType=$argv[2];
	$vFPS=$argv[3];
	$vSize=$argv[4];
	$vBitrate=$argv[5];
	$aBitrate=$argv[6];
	$aFreq=$argv[7];
	$aChannels=$argv[8];
	$uploadPath=$argv[9];
	$compPath=$argv[10];
	$compData=$argv[11];
	$preserveSrc=$argv[12];
	$useS3=$argv[13];
		
	//setup ffmpeg and mp4box executable paths
	$ffmpeg=accessData('ffmpeg',$docRoot);
	#$mp4box=accessData('mp4box',$docRoot);
	#file_put_contents($docRoot.'/_uploads/_imageTemp/proclog.txt',"\n".'media_process: '.$uploadPath.', '.$compData."\n",FILE_APPEND); 
	
	if($ffmpeg){ //continue if ffMpeg is found
	
		#$vPreset=0; //REMOVED 4/5/21 ffmpeg 2.8.x installs don't seem to require a preset, and medium is not available - look up other presets if desired for future use, and google search to find preset location on OSX and remote servers
		#$liveServer=strpos($docRoot,"/Users/")===false && strpos(docRoot,"/Sites/")===false?1:0;
		exec($ffmpeg.' -version',$vers);
		$vers=explode('version ',$vers[0],2);
		$vers=explode(' ',trim($vers[1]));
		$vers=floatval($vers[0]);

		//setup additional environment variables to access ffmpeg components if requested
		/*$resetEnVars=0; //this should no longer be required
		if($resetEnVars){
			$locPath=dirname(dirname($ffmpeg));
			if(substr($locPath,-1,1)!='/'){$locPath.='/';}
			#file_put_contents($docRoot.'/_uploads/_imageTemp/testdata.txt',$locPath);
			$enVars=array();
			$enVars['PATH']=array('add'=>$locPath.'lib:'.$locPath.'bin:'.$locPath.'lib64','orig'=>'');
			$enVars['LD_LIBRARY_PATH']=array('add'=>$locPath.'lib:'.$locPath.'lib64','orig'=>'');
			$enVars['LIBRARY_PATH']=array('add'=>$locPath.'lib:'.$locPath.'lib64','orig'=>'');
			$enVars['CPATH']=array('add'=>$locPath.'include','orig'=>'');
			
			//inject these new environment variables
			foreach($enVars as $envName=>$envPaths){
				$envPaths['orig']=getenv($envName);
				if(@$envPaths['orig']){$envPaths['add'].=":".$envPaths['orig'];}
				putenv($envName.'='.$envPaths['add']);
			}
		}*/

      #https://trac.ffmpeg.org/wiki/Encode/AAC
      #https://ffmpeg.org/ffmpeg-formats.html
		
		//begin conversion process
		if($compType=='video'){
			//convert the video stream - NOTE THAT "-b:v" REQUIRES FFMPEG 2.8+ - this will not work on older versions, which expect just "-b"
			## UPDATED 4/5/21 - using ffmpeg built-in aac encoder - libfaac is no longer available after ffmpeg v3.2 ##
			#$execStr=$ffmpeg.' -i '.escapeshellarg($uploadPath).' -vcodec libx264 -s '.$vSize.' -b:v '.$vBitrate.' -r '.$vFPS.' -g '.(intval($vFPS)*3).
			#' -acodec '.($vers<3.2?'libf':'').'aac -ab '.$aBitrate.' -ar '.$aFreq.' -ac '.$aChannels.' -y '.escapeshellarg($compPath).' 2>'.escapeshellarg($compData);
         ## UPDATED 12-10-25 - using the built in -movflags +faststart option to remove need for mp4box for progressive download
         $execStr=$ffmpeg.' -i '.escapeshellarg($uploadPath).' -vcodec libx264 -s '.$vSize.' -b:v '.$vBitrate.' -r '.$vFPS.' -g '.(intval($vFPS)*3).' -movflags +faststart'.
			' -acodec '.($vers<3.2?'libf':'').'aac -ab '.$aBitrate.' -ar '.$aFreq.' -ac '.$aChannels.' -y '.escapeshellarg($compPath).' 2>'.escapeshellarg($compData);
			//file_put_contents($docRoot.'/_uploads/_imageTemp/testdata.txt',$execStr."\n\n");exit; 
			exec($execStr);
			//once the file is converted, run it through MP4Box to make it fast start/streamable
			/*if($mp4box){
				$execStr=$mp4box.' -isma '.escapeshellarg($compPath).' -tmp '.escapeshellarg($docRoot.'/_uploads/_imageTemp');
				#file_put_contents($docRoot.'/_uploads/_imageTemp/testdata.txt',$execStr."\n\n");
				exec($execStr);
			}*/
		}elseif($compType=='audio'){
			$execStr=$ffmpeg.' -i '.escapeshellarg($uploadPath).' -acodec libmp3lame -ab '.$aBitrate.' -ar '.$aFreq.' -ac '.$aChannels.' -y '.escapeshellarg($compPath).' 2>'.escapeshellarg($compData);
			#file_put_contents($docRoot.'/_uploads/_imageTemp/testdata.txt',$execStr."\n\n");
			exec($execStr);
		}
		
		//remove the source video file if requested
		if(!$preserveSrc){exec('rm -f '.escapeshellarg($uploadPath));}

		//revert to original environment variables if requested - UNUSED
		#if($resetEnVars){foreach($enVars as $envName=>$envPaths){putenv($envName.'='.$envPaths['orig']);}}

      //4-11-23 MAS - if S3 storage is requested, the completed comp should be moved to the specified AWS location and the local comp deleted
      if($useS3){
         if(!$_SERVER['DOCUMENT_ROOT'] && $docRoot){$_SERVER['DOCUMENT_ROOT']=$docRoot;} //populate the document root value if needed for later functions when called via command line
         processS3FileAction("putFile",$compPath,array('rmvSrc'=>1));
      }
		
	}
	
	#USING BUILT-IN FFMPEG AAC CODEC > exec($cPfx.'local/bin/ffmpeg -i '.escapeshellarg($uploadPath).' -vcodec libx264 -s '.$vSize.' -b '.$vBitrate.
	#' -r '.$vFPS.' -g '.(intval($vFPS)*3).' -acodec ffaac -ab '.$aBitrate.' -ar '.$aFreq.' -ac '.$aChannels.' -y '.escapeshellarg($compPath).' 2>'.escapeshellarg($compData));
	
	#USING THIS IN THE COMMAND LINE SUCCESSFULLY CREATED AN OGV FILE
	#ffmpeg -i '/Users/insource/Desktop/ab_motionreel_2014_6.mp4' -vcodec libtheora -s 848x478 -b 1500k -g 30 -acodec libvorbis -ab 96000 -ar 44100 -ac 2 -y '/Users/insource/Desktop/ab_motionreel_2014_6.ogv'
	
	/*http://johndyer.name/ffmpeg-settings-for-html5-codecs-h264mp4-theoraogg-vp8webm/
	REM mp4 (H.264 / ACC)
	"c:\program files\ffmpeg\bin\ffmpeg.exe" -i %1 -b 1500k -vcodec libx264 -vpre slow -vpre baseline -g 30 -s 640x360 %1.mp4
	REM webm (VP8 / Vorbis)
	"c:\program files\ffmpeg\bin\ffmpeg.exe" -i %1 -b 1500k -vcodec libvpx -acodec libvorbis -ab 160000 -f webm -g 30 -s 640x360 %1.webm
	REM ogv (Theora / Vorbis)
	"c:\program files\ffmpeg\bin\ffmpeg.exe" -i %1 -b 1500k -vcodec libtheora -acodec libvorbis -ab 160000 -g 30 -s 640x360 %1.ogv
	REM jpeg (screenshot at 10 seconds)
	"c:\program files\ffmpeg\bin\ffmpeg.exe" -i %1 -ss 00:10 -vframes 1 -r 1 -s 640x360 -f image2 %1.jpg*/
}

?>