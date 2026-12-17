<?php
//connect to the database
function connectDB($DBhost="",$DBuser="",$DBpswd="",$DBname=""){
	global $swf, $dxr;
	//if argument was not sent, use the defaults to connect to the database here
	if(!$DBhost){$DBhost=accessData('DBhost');}
	if(!$DBuser){$DBuser=accessData('DBuser');}
	if(!$DBpswd){$DBpswd=accessData('DBpswd');}
	if(!$DBname){$DBname=accessData('DBname');}
	//exit if missing any parameters (site may not have a database)
	if(!$DBhost || !$DBuser || !$DBpswd || !$DBname){return;}
	/*
	ADD ABILITY TO CREATE THE DATABASE AND ADD THE REQUESTED USER HERE IF A ROOT NAME AND PASSWORD WERE PROVIDED IN THE _SETUP.PHP FILE
	CREATE DATABASE `test2` ;
	CREATE USER 'test'@ 'localhost' IDENTIFIED BY '****';
	GRANT USAGE ON * . * TO 'test'@ 'localhost' IDENTIFIED BY '****' WITH MAX_QUERIES_PER_HOUR 0 
	MAX_CONNECTIONS_PER_HOUR 0 MAX_UPDATES_PER_HOUR 0 MAX_USER_CONNECTIONS 0 ;
	GRANT SELECT , INSERT , UPDATE , DELETE , CREATE , INDEX , ALTER ON `recg\_db` . * TO 'test'@'localhost';
	*/
	if(!@mysqli_connect($DBhost,$DBuser,$DBpswd)){
		$warning="Unable to establish database connection.<br>Please try again later.";
		if($swf){
			print "warning=".$warning;
		}elseif($dxr){
			header("Content-Type: text/rtf");print 'error - no db access';
		}else{
			//if the database cant be found at all, just die here to avoid a redirect loop
			die($warning);
		}
		exit;
	}
	if(!@processDB('selectDB',$DBname)){
		$warning="Unable to open the database.<br>Please try again later.";
		if($swf){
			print "warning=".$warning;
		}elseif($dxr){
			header("Content-Type: text/rtf");print 'error - no db access';
		}else{
			//if the database cant be found at all, just die here to avoid a redirect loop
			die($warning);
		}
		exit;
	}
}
//automatically open the database connection - NOTE, we do this using a function in _setup.php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
connectDB();


?>