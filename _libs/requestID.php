<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
//if a new ID request was submitted, include the email_setup script here and process the message - we no longer allow direct access to the email_setup.php script
##############
#### CODE ####
##############
@$sent=checkSlashes(strip_tags($_REQUEST['sent']),0,0);
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
<title>Request a User ID</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<link href="/_css/site.css" rel="stylesheet" type="text/css" />
<script language="JavaScript" type="text/javascript" src="/_js/validator.js"></script>
</head>
<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
<div name="contentDiv" id="contentDiv" style="position:absolute;width:auto;height:auto;">
<?php ob_start(); ?>
<table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top:10px;">
	<tr>
	<td align="center" valign="top">
	<table id="bodyTable" border="0" cellpadding="0" cellspacing="0" class="borderAll">
		<tr class="rowOdd"> 
		<td align="center" valign="middle" class="bodyBold" style="padding:10px;border-bottom:2px solid #FFFFFF;">Complete and send the following form to request a user login.</td>
		</tr><tr class="rowEven"> 
		<td align="center" valign="top"> 
		<form name="popForm" id="popForm" method="post" action="<?php print $_SERVER['PHP_SELF']; ?>">
		<table name="formTable" id="formTable" border="0" cellpadding="0" cellspacing="8" class="bodyPlain"> 
			<tr>
			<td align="right" valign="top"><nobr>Your Name:</nobr></td>
			<td align="left" bordercolor="#FFFFFF"><input name="name" id="name" type="text" size="35">&nbsp;<span class="bodyBold" style="color: #FF0000;">*</span></td>
			</tr><tr>
			<td align="right" valign="top"><nobr>Email Address:</nobr></td>
			<td align="left" bordercolor="#FFFFFF"><input name="email" id="email" type="text" size="35">&nbsp;<span class="bodyBold" style="color: #FF0000;">*</span></td>
			</tr><tr>
			<td align="right" valign="top">Comments:</td>
			<td align="left" style="padding-bottom:15px;"><textarea name="comments" id="comments" cols="30" rows="5"></textarea></td>
			</tr><tr>
			<td align="right" valign="top">&nbsp;</td>
			<td align="left"><input type="hidden" name="route" id="route" value="requestID">
			<div name="refreshBtn" id="refreshBtn" class="cssBtn" style="display:block;float:left;margin-right:7px;">
			<nobr><a href="javascript:document.popForm.submit();" onClick="javascript:return document.popForm.onsubmit();" class="cssBtnHot">
			<img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Send Now&nbsp;</a></nobr>
			</div>
			<div name="refreshBtn" id="refreshBtn" class="cssBtn" style="display:block;float:left;margin-right:7px;">
			<nobr><a href="javascript:document.popForm.reset();" class="cssBtnHot">
			<img src="/_images/shared/icon_refresh.gif" border="0" alt="" />&nbsp;Reset&nbsp;</a></nobr>
			</div>
			<div class="cssBtn" style="display:block;float:left;margin-right:7px;">
			<nobr><a href="javascript:window.close()" class="cssBtnHot">
			<img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
			</div>
			<!--<div class="offScreen"><input type="submit" value="Send Now" /></div>-->
			<!--<input type="submit" name="submit" value="Send Now">&nbsp;&nbsp;&nbsp;
			<input type="reset" name="reset" value="Reset">&nbsp;&nbsp;&nbsp;
			<input type="button" name="close" id="close" value="Close Window" onClick="JavaScript:opener.closePopup()">-->
			</td></tr>
		</table>
		</form>
		</td>
		</tr>	
	</table>
	</td>
	</tr>	
</table>
<?php $reqForm=ob_get_contents();ob_end_clean();ob_start(); ?>
<table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top:10px;">
	<tr>
	<td align="center" valign="top">
	<table id="bodyTable" border="0" cellpadding="0" cellspacing="0" class="borderAll">
		<tr class="rowOdd"> 
		<td align="center" valign="middle" class="bodyBold" style="padding:10px;border-bottom:2px solid #FFFFFF;">Your request was sent successfully.</td>
		<tr class="rowEven">	
		</tr>
		<td align="center" valign="middle">
			<div class="cssBtn" style="display:block;margin:7px;">
			<nobr><a href="javascript:window.close()" class="cssBtnHot">
			<img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
			</div>
		</td>
		</tr>	
	</table>
	</td>
	</tr>	
</table>
<?php $sentYes=ob_get_contents();ob_end_clean();ob_start(); ?>
<table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top:10px;">
	<tr>
	<td align="center" valign="top">
	<table id="bodyTable" border="0" cellpadding="0" cellspacing="0" class="borderAll">
		<tr class="rowOdd"> 
		<td align="center" valign="middle" class="bodyBold" style="padding:10px;border-bottom:2px solid #FFFFFF;">Sorry, we are unable to send your request at this time.<br />Please try again later.</td>
		<tr class="rowEven">	
		</tr>
		<td align="center" valign="middle">
			<div class="cssBtn" style="display:block;margin:7px;">
			<nobr><a href="javascript:window.close()" class="cssBtnHot">
			<img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
			</div>
		</td>
		</tr>	
	</table>
	</td>
	</tr>	
</table>
<?php $sentNo=ob_get_contents();ob_end_clean();
//now print out the appropriate html
if(!@$sent){
	print $reqForm;
}elseif($sent=='1'){
	print $sentYes;
}elseif($sent=='0'){
	print $sentNo;
}
?>
</div>
</body>
<script language="JavaScript" type="text/javascript">
	validateObj=new Validator('popForm');
	validateObj.addValidation('email','email','Please enter a valid email address');

	//AUTOMATICALLY RESIZE AND POSITION THE POPUP WINDOW
	opener.resizePopup(1,1);
</script>
</html>