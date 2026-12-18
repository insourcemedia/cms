<?php
//first see if a stats row exists, and add it with default values if not
if(!table_exists('_hitcount')){
	$warning="Unable to create default database tables.<br>Please try again later.";
	$result=@processDB('query',"CREATE TABLE `_hitcount` (
	  `id` int(10) unsigned NOT NULL auto_increment,
	  `month` datetime NOT NULL default '',
	  `mCount` int(10) unsigned NOT NULL,
	  `dCount`  TEXT NOT NULL,
	  PRIMARY KEY (`id`)
	) ENGINE=MyISAM;");
	if(!$result){if($swf){print "warning=".$warning;}else{header("Location: ".siteHostURL()."/_libs/access_router.php?accessArea=error&warning=".$warning);}exit;}
}
//update the hit count for the current interval (week and month)
$curMonth=date('Y-m-01 00:00:00',time()); $curDay=date("n/j"); 
$result=processDB('query',"SELECT * FROM `_hitcount` WHERE `month`='".$curMonth."' LIMIT 1");
if(processDB('rowCt',$result)==0){
	//setup default day count array
	$dCount=array($curDay=>1); $dCount=serialize($dCount);
	$result=@processDB('query',"INSERT INTO `_hitcount` (`id`,`month`,`mCount`,`dCount`) VALUES ('','".$curMonth."','1','".$dCount."');");
}else{
	$row=processDB('assoc',$result);
	//update the mCount
	$mCount=intval($row['mCount']);
	$mCount++;
	//update the dCount array
	$dCount=unserialize($row['dCount'],['allowed_classes'=>false]);
	$dCount[$curDay]+=1;
	//now update the database
	$result=processDB('query',"UPDATE `_hitcount` SET `mCount`='".$mCount."',`dCount`='".serialize($dCount)."' WHERE `month`='".$curMonth."' LIMIT 1");
}
?>