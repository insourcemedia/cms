<?php 
//update category association for all indicated records
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//clean provided variables
$checkList=array('multiCats','curPanel','catCol','catVal','recCol','optCol','recVals','act');
foreach($checkList as $key){@$$key=checkSlashes(strip_tags($_REQUEST[$key]),0,0,1,1,0,0);}
//update the current data table category column with the current selections
if($act!='reset' && !$recVals){print 'no update values provided'; exit;}
if(!$catVal){print 'no category value provided'; exit;}
if(!$curPanel){print 'no database value provided'; exit;}
if(!$catCol){$catCol='category';}
if(!$recCol){$recCol='eAdd';}
if(!$optCol){$optCol='newsletter';}
if(!$optVal){$optVal=1;}
if(!$act){$act='add';}
//if $act==reset, then process category/record disassociation here
if($act=='reset'){
	if(!$multiCats){ //if not dealing with multiple category records, simply remove the category ID from any matching records
		@$cRes=processDB('query',"UPDATE `".$curPanel."` SET `".$catCol."`='' WHERE `".$catCol."`='".$catVal."'");
	}else{
		@$cRes=processDB('query',"SELECT `id`,`".$catCol."` FROM `".$curPanel."` WHERE ".(!$multiCats?"`".$catCol."`='".$catVal."'":"(`".$catCol."` LIKE '%|".$catVal."' OR `".$catCol."` LIKE '%|".$catVal."~%')"));
		while($cRow=processDB('assoc',$cRes)){
			$uCats=explode("~",$cRow[$catCol]);
			$uCats=array_diff($uCats,array('|'.$catVal));
			$uRes=processDB('query',"UPDATE `_usracts` SET `".$catCol."`='".implode('~',$uCats)."' WHERE `id`='".$cRow['id']."' LIMIT 1");
			if(!$uRes){$catResetError=1;}
		}
	}
	print $catResetError?'Unable to completely reset category.':'Category reset complete.';
	exit;
}
$recVals=str_replace("\n",",",$recVals); //assume any new line is intended to be a new record
$recVals=explode(",",$recVals); //for now, always assume we're working with comma separated email addresses, BUT may eventually adjust this script for wider use
$updateCt=0; $addCt=0;
foreach($recVals as $recVal){ #error_log($recVal);
	$recVal=trim($recVal);
	if($recCol=='eAdd'){
		$firstName=$lastName=""; 
		//if name values were included, signified by a color, separate them here
		if(strpos($recVal,':')!==false/*||strpos($recVal,';')!==false*/){
			$recVal=explode(/*(strpos($recVal,':')!==false?':':';')*/':',$recVal);
			$name=trim($recVal[0]); $recVal=trim($recVal[1]);
			$name=explode(' ',$name,2);
			@$firstName=escapeString($name[0]); @$lastName=escapeString($name[1]);
		}
		$recVal=strtolower($recVal);
		$recVal=validateEmail($recVal)?encryptData(accessData('encstr'),$recVal,1):'';
	}
	if($recVal){
		//first attempt to update an existing column with this email address - add it if it does not exist
		@$cRes=processDB('query',"SELECT `id`,`".$catCol."`,`".$recCol."` FROM `".$curPanel."` WHERE `".$recCol."`='".$recVal."'".($act=='rm'?" AND (`".$catCol."` LIKE '%|".$catVal."' OR `".$catCol."` LIKE '%|".$catVal."~%')":'')." LIMIT 1");
		if((!@$cRes || @processDB('rowCt',$cRes)==0)){
			if($act=='add'){ //only create new accounts if we are ADDING records
				$qStr="INSERT INTO `".$curPanel."` (`id`".($firstName?',`firstName`':'').($lastName?',`lastName`':'').",`".$recCol."`,`".$optCol."`,`".$catCol."`,`joined`,`confirmed`,`userIP`,`tStamp`,`approved`)";
				$qStr.=" VALUES('0'".($firstName?",'".$firstName."'":'').($lastName?",'".$lastName."'":'').",'".$recVal."','".$optVal."','".($multiCats?'|':'').$catVal."','".time()."','".time()."','".$_SERVER['REMOTE_ADDR']."','".time()."','1')";
				$uRes=processDB('query',$qStr);
				if($uRes){$addCt++;}
			}
		}else{
			$cRow=processDB('assoc',$cRes);
			//only update if the current category is not already associated with the current record - DO NOT UPDATE THE OVERALL OPT IN / OPT OUT OR APPROVAL STATUS OF THIS USER
			if($act=='add'){
				if($cRow[$catCol]!="|".$catVal && strpos($cRow[$catCol],"|".$catVal.'~')===false){
					$uRes=processDB('query',"UPDATE `".$curPanel."` SET `".$catCol."`='".($multiCats?($cRow[$catCol]?$cRow[$catCol].'~':'').'|':'').$catVal."'".
					($firstName?",`firstName`='".$firstName."'":'').($lastName?",`lastName`='".$lastName."'":'')." WHERE `".$recCol."`='".$recVal."' LIMIT 1"); //NOTE that we're assuming multicats here too for now
					if($uRes){$updateCt++;}
				}
			}elseif($act=='rm'){//ONLY users who are currently subscribed to this category will appear here - the sql query above makes sure of that
				#error_log('remove, '.$cRow[$catCol]);
				if($multiCats){
					$uCats=explode("~",$cRow[$catCol]);
					$uCats=array_diff($uCats,array('|'.$catVal));
				}
				$uRes=processDB('query',"UPDATE `".$curPanel."` SET `".$catCol."`='".($multiCats?implode('~',$uCats):'')."' WHERE `".$recCol."`='".$recVal."' LIMIT 1"); //NOTE that we're assuming multicats here too for now
				if($uRes){$updateCt++;}
			}
		}
	}
}
//print out summary of action taken
if($updateCt+$addCt==0){
	print 'No records were updated.';
}else{
	print $updateCt.' record'.($updateCt==1?' was':'s were').' updated'.($act=='add'?', '.$addCt.' record'.($addCt==1?' was':'s were').' added.':'');
}
?>