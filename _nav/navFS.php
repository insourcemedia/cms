<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//1-23-25 Inspire - check for header host injection
validHostCheck();
//if devToLiveSync is active and this is not the dev site, reroute to the dev admin automatically - setup for trustonehomemortgage - 6/15/18
if(accessData('devToLiveSync')&&accessData('devToLiveDevAdminOnly')&&!accessData('devSite')&&accessData('devURL')){
	$devURL=accessData('devURL',(!accessData('liveServer')?1:0));
	header("Location: http".($_SERVER['HTTPS']?"s":"")."://".$devURL.'/_libs/access_router.php?userPswdEnc='.urlencode($_SESSION['userPswd']).'&userID='.urlencode($_SESSION['userID']).'&accessArea=adminPanels');exit;
}
//put the admin panels under https if required
if(accessData('adminHttps')){accessData('httpsReq');}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
<title><?php print removeWWW($_SERVER['HTTP_HOST']); ?> Panels</title>
<?php if(accessData('isIE<9')){ ?><meta http-equiv="X-UA-Compatible" content="IE=7" /><?php } ?>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">

<!--include multi-resolution favicon.ico on site root and add links to alternate favicons-->
<link rel="icon" sizes="32x32" href="/favicons/favicon-32.png">
<link rel="icon" sizes="48x48" href="/favicons/favicon-48.png">
<link rel="apple-touch-icon" sizes="57x57" href="/favicons/favicon-57.png">
<link rel="apple-touch-icon" sizes="114x114" href="/favicons/favicon-114.png">
<link rel="apple-touch-icon" sizes="120x120" href="/favicons/favicon-120.png">
<link rel="apple-touch-icon" sizes="152x152" href="/favicons/favicon-152.png">
<!--<link rel="apple-touch-icon-precomposed" href="/favicons/favicon-152.png">-->
<meta name="msapplication-TileColor" content="#FFFFFF">
<meta name="msapplication-TileImage" content="/favicons/favicon-144.png">

<?php print sharedJSvars(1); //retrieve standard JS setup variables from shared_lib.php ?>
<script type="text/javascript" src="/_js/jquery/jquery-1.8.3.min.js"></script>
<script language="JavaScript" type="text/javascript" src="/_js/site.js"></script>
<script language='JavaScript' type="text/javascript" src="/_js/shared.js"></script>
<script language='JavaScript' type="text/javascript" src="/_js/admin.js"></script>
<!--dont allow this page to appear within another frameset-->
<script language="javascript" type="text/javascript"> 
	if(top.location!=location){top.location.href=location.href} 
</script> 
</head>
<frameset rows="<?php print accessData('navHeight'); ?>,*" frameborder="0" border="0" framespacing="0">
  <frame src="/_nav/navTop.php" name="topFrame" id="topFrame" scrolling="no" marginWidth="0" marginHeight="0" border="0" noresize />
  <!--use the session goURL variable as the default URL for the bottom frame - OR - just let the navTop bring up the appropriate content-->
 <frame src="<?php //print $_SESSION['goURL']; ?>" name="bottomFrame" id="bottomFrame" scrolling="auto" marginWidth="0" marginHeight="0" border="0" />
 </frameset>
<noframes>
<table id="noframesTable" width="100%" border="0" cellpadding="0" cellspacing="0">
<tr><td align="center" valign="top"><br /><br/><p class="bodySmallPlain">Sorry, your browser must support frames to access this area.</p>
</td></tr></table>
</noframes>
</html>