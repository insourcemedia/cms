<?php
//setup all text_blocks for HTML editor
$fileList=array();
@$aRes=processDB('query',"SELECT DISTINCT `group` FROM `".$editSource."` WHERE `noEdit`='0' ".($editGroup?"AND `group`='".$editGroup."' ":"")."ORDER BY `dispOrder`+0,`group` ASC");
while($aRow=processDB('assoc',$aRes)){
	$pRes=processDB('query',"SELECT * FROM `".$editSource."` WHERE `group`='".$aRow['group']."' AND `noEdit`='0' ORDER BY `dispOrder`+0,`block` ASC");
	while(@$pRow=processDB('assoc',$pRes)){
		//if a page title exists, use it as the label, otherwise use the block name
		$pTitle=$pRow['title']?$pRow['title']:$pRow['block'];
		//if there is a colon in the current title, only use the characters after the colon
		if(strpos($pTitle,':')!==false){$pTitle=explode(':',$pTitle);$pTitle=$pTitle[1];}
		//prepend the area to the title
		$pTitle=$aRow['group'].' &#x203a; '.$pTitle;
		$fileList[$pTitle]=$pRow['id'];
	}
}
//ksort($fileList);
?>