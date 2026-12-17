<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//1-23-25 Inspire - check for header host injection
validHostCheck();
//put the login under https if required
if(accessData('adminHttps') || accessData('loginHttps')){accessData('httpsReq');}
//clean out temp images
removeFiles('imageTemp');
$warning=strip_tags(($_REQUEST['warning']??""),'<br><div>');
//if the user has logged out, kill all the session data here:
if($warning&&!empty(session_id())){session_destroy();}
//added for Inspire Sleep - 8/27/19 - redirect to dev site admin if needed
if(accessData('devToLiveSync')&&accessData('devToLiveDevAdminOnly')&&accessData('devToLiveSiteRoot')&&$_SERVER['HTTP_HOST']!=accessData('devURL')){#basename(accessData('devToLiveSiteRoot'))){
	if(accessData('devURL')){
		header("Location: https://".accessData('devURL').'/_admin/');
	}else{
		print 'Please use the dev admin only';
	}
}
$noAutoPop=!empty(accessData('adminConfig','loginDisableAutoPopulate'))?'__rmvsfx'.rand(10000,99999):'';
$loginFields=(accessData('loginFields')??2);
$pwdField='password';#accessData('passwordField');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
<title><?php print removeWWW($_SERVER['HTTP_HOST']); ?> Login</title>
<?php if(accessData('isIE<9')){ ?><meta http-equiv="X-UA-Compatible" content="IE=7" /><?php } ?>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<script language="JavaScript" type="text/javascript" src="/_js/shared.js"></script>
<script language="javascript" type="text/javascript">if(top.location!=location){top.location.href=location.href}</script>
</head>
<body class="adminLogin">
<table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top:40px;">
	<tr>
	<td align="center" valign="top">
    <form action="/_libs/access_router.php" method="post" name="loginForm" id="loginForm"<?php print $noAutoPop?' autocomplete="off"':''; ?>>
        <table width="300" border="0" align="center" cellpadding="0" cellspacing="2" class="bodyBold" style="margin-bottom:12px;">
            <tr>
            <td align="center" valign="top" style="padding-bottom:15px;"><a href="<?php print clientData('homesite_url'); ?>"><img src="/_images/logos/<?php print accessData('adminLogoSmallAlt')?accessData('adminLogoSmallAlt'):'small.jpg'; ?>" alt="" border="0"></a></td>
            </tr><tr>
            <td align="center" valign="top">
               <?php if(!empty($warning)){print '<div class="bodyBoldWarning" style="padding-bottom:15px;">'.$warning.'<div>';} ?>
            </td>
            </tr><tr>
            <td align="center" valign="top">
            	<div class="borderAll2 borderRoundLG rowEven">
                  <table width="100%" border="0" align="center" cellpadding="3" cellspacing="0" class="bodyBold">
                     <tr>
                     <td align="center" valign="top" colspan="2" style="padding:10px;border-bottom:2px solid #FFFFFF;font-size:100%;line-height:130%;">
                        <?php print accessData('loginTitle'); ?>
                     </td>
                     </tr><tr class="rowOdd">
                     <td style="padding:0px 20px 0px 20px;">
                        <table width="100%" border="0" align="center" cellpadding="3" cellspacing="0" class="bodyBold">
                           <?php
                           print '<tr>
                           <td align="right" valign="middle" style="padding:6px 3px 0px 3px;" width="33%">'.accessData('userIDTitle').':&nbsp;</td>
                           <td align="left" valign="middle" style="padding:6px 3px 0px 3px;">'.
                              ($noAutoPop?'<input type="'.($loginFields==1?$pwdField:'text').'" name="userID_stat" id="userID_stat" value="" tabindex="-1" style="position:fixed;top:-100px;" />':'').'
                              <input type="'.($loginFields==1?$pwdField:'text').'" name="userID'.$noAutoPop.'" id="userID'.$noAutoPop.'" value="" tabindex="1" style="width:135px;" />
                           </td></tr>';
                           if(accessData('loginFields')==2){
                              print '<tr>
                              <td align="right" valign="middle" style="padding:6px 3px 6px 3px;">'.accessData('userPswdTitle').':&nbsp;</td>
                              <td align="left" valign="middle" style="padding:6px 3px 6px 3px;">'.
                                 ($noAutoPop?'<input type="'.$pwdField.'" name="userID_stat" id="userID_stat" value="" tabindex="-1" style="position:fixed;top:-100px;" />':'').'
                                 <input type="'.$pwdField.'" name="userPswd'.$noAutoPop.'" id="userPswd'.$noAutoPop.'" value="" tabindex="2" style="width:135px;" />
                              </td></tr>';
                           }
                           if(accessData('useMasterPswd')){
                              print '<tr>
                              <td align="right" valign="middle" style="padding:0px 3px 6px 3px;">Master&nbsp;Pwd:&nbsp;</td>
                              <td align="left" valign="middle" style="padding:0px 3px 6px 3px;"><input type="password" name="maPswd'.$noAutoPop.'" id="maPswd'.$noAutoPop.'" autocomplete="off" value="" tabindex="3" style="width:135px;" /></td></tr>';
                           } ?>
                           </tr>
                        </table>
                     </td>
                     </tr><tr>
                     <td align="center" valign="top" colspan="2" style="padding:15px;border-top:2px solid #FFFFFF;">
                        <?php
                        print '<input type="hidden" name="accessArea" id="accessArea" value="'.(accessData('adminOnly')?'adminPanels':accessData('defAccessArea')).'" />
                        <input type="hidden" name="openNavFS" id="openNavFS" value="1" />';
                        ?>
                        <noscript><span style="color:#FF0000;">WARNING: you must enable<br />Javascript to continue!</span></noscript>
                        <script language="JavaScript" type="text/javascript"> 
                        document.write('<table border="0" cellpadding="0" cellspacing="0" align="center"><tr><td>');
                        document.write('<div name="adminLogin" id="adminLogin" class="cssBtn" style="">');
                        document.write('<a href="javascript:document.loginForm.submit();" class="cssBtnHot">');
                        document.write('<img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;<span name="addText" id="addText">Login Now</span></a>');
                        document.write('</div>');
                        document.write('</td></tr></table>');
                        document.write('<div class="offScreen"><input type="submit" value="login" /></div>');
                        </script>
                     </td>
                     </tr>
                  </table>
               </div>
            </td>
            </tr>
        </table> 
    </form>
   <?php
   if(accessData('adminLoginCustomHTML')){ print '<div>'.accessData('adminLoginCustomHTML').'</div>';}
   if(!empty($_SESSION['masterPrefs']['gaCode']) && !accessData('noAnalyticsLink')){ 
      ?><a href="https://analytics.google.com/analytics/web/" target="_blank">Google Analytics Login</a><?php 
   } 
   if(accessData('gmailLogin')){
      print (!empty($_SESSION['masterPrefs']['gaCode'])?' &nbsp;|&nbsp; ':''); ?> <a href="https://www.google.com/a/<?php print $_SERVER['HTTP_HOST']; ?>" target="_blank">Gmail Admin Login</a><?php 
   } ?>
   <p style="padding-top:6px;" class="bodySmallBold"><span class="emColor2">You must allow popup windows on this site<br />to view all of the site content</span></p>
   <?php if(accessData('requestID')){print "<p><a href=\"javascript:goURL('/_libs/requestID.php','popup','120','120','1','1')\" class=\"bodySmallHot\">Click here to request a user login</a></p>";} ?>
	</td>
	</tr>
</table> 
</body>
</html>