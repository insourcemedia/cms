<?php
##############################################################################################################################################
### IN DEVELOPMENT - list to allow adding records to categories via the category controls at the top of the given record set control panel ###
##############################################################################################################################################
require($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
extract($_REQUEST);
//make sure sent variables are clean
$checkList=array('catID','recCatCol','recDispCol');
//use the checkSlashes to remove any automatic escaping, but dont add new escaping (3rd parameter=0)
foreach($checkList as $curItem){
	$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);
}
//reset variables
$body=""; $selectAll=1;
//if the selectAll argument was sent, create an option to select/deselect all
if($selectAll){
	$body.='<div style="padding:2px 2px 6px 2px;margin-bottom:2px;border-bottom:1px dashed #999;"><a href="javascript:toggleSelectAll(\'all\');" class="bodySmallHot"
	>Select All</a>&nbsp;<strong>|</strong>&nbsp;<a href="javascript:toggleSelectAll(\'none\');" class="bodySmallHot">Deselect All</a></div>';
}
//get a list of record IDs for all records that are currently assigned to this category
#$cRes=processDB('query',"SELECT `id`,`".$recCatCol."`,`".$recDispCol."` FROM `".$_SESSION['curPanel']."` WHERE (`".$recCatCol."` LIKE '%|".$catID."' OR `".$recCatCol."` LIKE '%|".$catID."~%')");
$res=processDB('query',"SELECT `id`,`".$recCatCol."`,`".$recDispCol."` FROM `".$_SESSION['curPanel']."` ORDER BY `id` DESC");
while($row=processDB('assoc',$res)){
	if($recDispCol=='eAdd'){$row[$recDispCol]=decryptData(accessData('encstr'),$row[$recDispCol]);}
	#error_log(substr($row[$recCatCol],-strlen("|".$catID)));
	$selected=$row[$recCatCol]&&(substr($row[$recCatCol],-strlen("|".$catID))=="|".$catID || strpos($row[$recCatCol],"|".$catID."~")!==false)?" checked":"";
	$body.='<div style="padding:2px 2px 2px 6px;"><input type="checkbox" name="rID_'.$row['id'].'" id="rID_'.$row['id'].'"'.$selected.'><label for="rID_'.$row['id'].'">&nbsp;&nbsp;'.$row[$recDispCol].'</label></div>'."\n";
}
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
<title>Category Records List</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<script language="JavaScript" type="text/javascript">
function toggleSelectAll(dir){
	items=document.getElementsByTagName('input');
	for(i=0;i<items.length;i++){
		switch(dir){
			case 'all':
				items[i].checked=1;
			break;
			case 'none':
				items[i].checked=0;
			break;
		}
	}
}
</script>
</head>
<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
<table id="bodyTable" border="0" cellpadding="0" cellspacing="0" style="margin:2px 0px 10px 0px;">
	<tr><td class="bodySmallPlain" style="color:rgb(70,70,70);padding-left:5px;">
    <?php print $body; ?>
  </td></tr>
  </table>
</body>
</html>