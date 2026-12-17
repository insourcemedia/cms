<?php  //dev to live site sync script - setup for trustonehomemortgage.com
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//make sure sync setup values are available
if(!accessData('devToLiveSync')||!accessData('devSite')||!accessData('devToLiveSiteRoot')){print 'Site sync is currently unavailable'; exit;}
//process according to route
$rt=alphaNumOnly($_REQUEST['rt'],0,1,1);
switch($rt){
	case 'key':
		print time();
	break;
	case 'sync':
		$k=intval($_REQUEST['k']); //make sure the request was made sometime in the last 60 seconds
		if($k+60<time()){
			print 'Sync failed - invalid sync key provided';
		}else{
         if(function_exists('devToLivePreSync')){devToLivePreSync();} //11-20-25 Inspire - add custom sync function option
			//set sync variables	
			$sPath=accessData('devToLiveSiteRoot'); #error_log($sPath);
			$sTables=accessData('devToLiveTables'); 
			$sDirs=accessData('devToLiveDirs');
			//first update the _uploads directories
			foreach($sDirs as $sDir){
            //make sure the source and destination directories exist - protect from some weird injection attack
            if(!is_dir($sPath.'/_uploads/')){print 'Sync failed - destination parent directory "/_uploads/" does not exist';exit;}
            if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$sDir)){print 'Sync failed - source directory "'.$sDir.'" does not exist';exit;}
				exec('rm -rf '.$sPath.'/_uploads/'.$sDir);
				exec('cp -r '.$_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$sDir.' '.$sPath.'/_uploads/'.$sDir);
			}
			//next update the database - NOTE THIS ASSUMES THE CURRENT DB USER HAS ACCESS TO BOTH DATABASES
			$devDB=array('',accessData('DBuser'),accessData('DBpswd'),accessData('DBname'));
			$liveDB=array('',accessData('DBuser',1),accessData('DBpswd',1),accessData('DBname',1));
			connectDB($liveDB[0],$liveDB[1],$liveDB[2],$liveDB[3]);
			foreach($sTables as $sTable){
				processDB('query',"DROP TABLE IF EXISTS `".$sTable."`");
				processDB('query',"CREATE TABLE ".$sTable." LIKE ".$devDB[3].".".$sTable);
				processDB('query',"INSERT INTO ".$sTable." SELECT * FROM ".$devDB[3].".".$sTable);
			}
         //update the admin log if in use
			connectDB($devDB[0],$devDB[1],$devDB[2],$devDB[3]);
         updateAdminLog('Dev To Live','--','Successful Dev To Live Sync','Sync Run','');
         //11-20-25 Inspire - add custom sync function option
         if(function_exists('devToLivePostSync')){devToLivePostSync();} 
			print 'The live site has been updated successfully';
		}
	break;
	default:
		print 'Sync failed - no route provided';
	break;
}
	
	
?>