<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//clean any provided variables
$varList=array('rt','id','tbl');
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
switch($rt){
	case 'tp':
		//return the HTML of the selected template
		$res=processDB('query',"SELECT `content` FROM `_page_templates` WHERE `id`='".$id."' LIMIT 1");
		$row=processDB('assoc',$res);
		#print 'width:'.($row['width']?$row['width']:accessData('HTMLeditorW')).'~|~'.$row['content'];
		print $row['content'];
	break;
	case 'rv':
		//return the HTML of the selected template
		$res=processDB('query',"SELECT `actionRevert` FROM `".($tbl?$tbl:'_page_setup')."` WHERE `id`='".$id."' LIMIT 1");
		$row=processDB('assoc',$res);
		print $row['actionRevert'];
		#$action=explode('|',$row['actionRevert'],2);
		#print $action[1];
	break;
}
?>