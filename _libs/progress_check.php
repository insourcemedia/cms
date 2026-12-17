<?php
//NOTE - we are no longer using source frame count because that data is unreliable
function checkCompProg($compFile=0,$compData=0,$srcDuration=0,$queID=0){ #error_log('checkCompProg, compFile: '.$compFile.', compData: '.$compData.', srcDuration: '.$srcDuration.', queID: '.$queID);
	//return compression status information
	$percComplete=0;
	//if there is an open que and no compData file is available, assume it has not been written yet and cycle through
	if(!is_file($compData)||filesize($compData)==0){
		if(!$queID || $srcDuration==0){ //if no srcDuration was supplied, simply exit out of the progress check loop
			unset($_SESSION['mediaComps'][$compFile]); $percComplete=100; #error_log('set percComplete=100 for compFile: '.$compFile.', srcDuration: '.$srcDuration.', queID: '.$queID);
		}
	}else{ //if the requested comp file exists, open it and determine current frame count
		$compRef=fopen($compData,'r');
		$compData=fread($compRef,filesize($compData));
		@fclose($compRef);
		###### ADD SOME CODE HERE TO CHECK FOR COMPRESSOR ERRORS AND REPORT THOSE TO THE USER #######
		//first make sure encoding is in process, progress lines always show up after the 'stop encoding' line
		#$compCheck=explode('Press [q] to stop encoding',$compData);
		$compCheck=explode('Press [q]',$compData);
		if(count($compCheck)>1){
			if(strpos($compCheck[count($compCheck)-1],'muxing')!==false){
				$percComplete=100;
			}else{
				$compData=explode('time=',$compData);
				$curTimeData=$compData[count($compData)-1];
				$compDuration=explode('bitrate=',$curTimeData);
				$compDuration=@intval(strtotime($compDuration[0])-strtotime('TODAY'));
				$percComplete=ceil(($compDuration/$srcDuration)*100);
			}
			//if the media compression is complete, remove the current item from the mediaComps session array
			if($percComplete>=100 && @$_SESSION['mediaComps'] && array_key_exists($compFile,$_SESSION['mediaComps'])){
				//add some buffer time for videos to allow the process to complete before reloading the media page panel - do that here - NOTE that this is an imperfect guess, so it might need tweaking!
				if(!@$_SESSION['mediaComps'][$compFile]['finishTime']){$_SESSION['mediaComps'][$compFile]['finishTime']=time();}
				if($_SESSION['mediaComps'][$compFile]['finishTime']+4<time() || $_SESSION['mediaComps'][$compFile]['compType']=='audio'){
					unset($_SESSION['mediaComps'][$compFile]); //DO NOT remove tmpdir text files, as they MAY still be in use at this point - let normal tmp dir cleanout handle that
				}else{
					$percComplete=99; //if we're still giving time for the process, fake the percComplete value to 99
				}	
			}
		}
	}
	#error_log('in checkCompProg, return: '.$percComplete.' for compFile: '.$compFile);
	return $percComplete;
}

function checkUploadProg($uploadID){
	//return requested upload process information
	$retData='noData';
	if(function_exists('uploadprogress_get_info')){
		//attempt to get the upload info about the current upload (using the uploadprogress PHP extension)
		$info=uploadprogress_get_info($uploadID);
		if($info!==null){
			//first create percent complete
			$percComplete=round((intval($info['bytes_uploaded'])/intval($info['bytes_total']))*100);
			//next convert remaining seconds to minutes and seconds
			$hrs=floor(($info['est_sec'] / 60) / 60);
			//next convert remaining seconds to minutes and seconds
			$mins=floor(($info['est_sec'] / 60)-($hrs*60));
			if($mins<10){$mins='0'.$mins;}
			//$secs=$info['est_sec']-($mins*60);
			$secs=$info['est_sec'] % 60;
			if(intval($secs)<10){$secs='0'.$secs;}
			//return results	
			$retData=$percComplete."|".$hrs.":".$mins.":".$secs;
		}
	}
	return $retData;
}

//if this script was called remotely, process the request here - this script may be called by command line php
#if(!session_id()){
if(strpos($_SERVER['PHP_SELF'],'progress_check.php')!==false){
	session_start();
	require_once("shared_lib.php");
	$checkList=array('ck','uploadID','compFile','compData','srcDuration','id','queID');
	//use the checkSlashes to remove any automatic escaping, but dont add new escaping (3rd parameter=0)
	foreach($checkList as $curItem){$$curItem=checkSlashes(strip_tags($_REQUEST[$curItem]),0,0);}
	//call the requested function
	if($ck=='upload'){
		print checkUploadProg($uploadID);
	}elseif($ck=='comp'){
		$compType=$_SESSION['mediaComps'][$compFile]['compType'];//set the compType BEFORE running the checkCompProg function, since the compType will be cleared during the final checkCompProg run through
		$percComplete=checkCompProg($compFile,$compData,$srcDuration,$queID);
		print $percComplete.'|'.$id.'|'.$compType;
	}
}

?>