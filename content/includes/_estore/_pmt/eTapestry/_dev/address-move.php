<?php #SCRIPT OT MOVE USER BILLING DATA INTO MAIN ACCOUNT ADDRESS DATA 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

$uInc=0;
$res=processDB('query',"SELECT * FROM `_usracts` where `billing`!=''");
while($row=processDB('assoc',$res)){
	$billing=unserialize($row['billing'],['allowed_classes'=>false]);
	$billList=array('name','address','city','state','country','zip','phone');
	$updateStr="";
	foreach($billList as $v){
		$updateStr.=($updateStr?',':'')."`".$v."`='".$billing[$v]."'";
	}
	if($updateStr){$uRes2=processDB('query',"UPDATE `_usracts` SET ".$updateStr." WHERE `id`='".$row['id']."' LIMIT 1");if($uRes2){$uInc++;}}
}
print $uInc.' accounts updated';
?>