<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//check user permissions
checkPanelUser();
//grab any passed variables
extract($_REQUEST);
?>

<html>
<head>
<title>Welcome</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<script language="JavaScript" type="text/javascript" src="/_js/site.js"></script>
<script language="JavaScript" type="text/javascript" src="/_js/shared.js"></script>
</head>
<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" onLoad="initFolders()">
<table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0">
<tr>
<td align="center" valign="top">
	<table id="contentTable" width="760" border="0" cellpadding="0" cellspacing="4" style="padding:10px 0px 20px 110px;">
	<tr>
	<td align="center" valign="top">
		<table width="560" border="0" cellpadding="6" cellspacing="0" class="borderAll" style="margin:20px;">
		<tr class="rowOdd">
		<td align="center" valign="top" class="bodyBold" style="padding:20px;"><nobr><h1 style="margin:0px;">Welcome to <span class="emColor1"><?php print $_SERVER['HTTP_HOST']; ?></span>
		<br /><span class="bodyBold"><span class="emColor2" style="line-height:30px;">Please select an area from the menu above</span></span></h1></nobr></td>
		</tr>
		</table>
	</td>
	</tr>
    </table>
</td>
</tr>
<!--end content table-->
</table>
</body>
</html>