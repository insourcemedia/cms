<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//put the admin panels under https if required
if(accessData('adminHttps')){accessData('httpsReq');}
//grab site specific nav setup
require_once($_SERVER['DOCUMENT_ROOT']."/_nav/navSetup.php");
//check user permissions
//checkUser();
//reset the javascript arrays for holding navMain and navSub data
$JScode="\ntop.navMainData=new Array();\ntop.navSubData=new Array();\n";
//print $_SESSION['accessArea'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
<title>Nav</title>
<meta http-equiv="X-UA-Compatible" content="IE=7" />
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<link href="/_css/standard.css" rel="stylesheet" type="text/css" />
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="/_js/jquery/jquery-1.8.3.min.js"></script>
<?php print checkFrameset('navFrame'); ?>
</head>
<body bgcolor="#FFFFFF" class="headerBkgd" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">	
<table width="100%" border="0" cellpadding="0" cellspacing="0">
<tr>
<td align="center" valign="top">
<form action="" method="post" enctype="multipart/form-data" name="navForm" id="navForm">
	<table border="0" cellpadding="0" cellspacing="0" width="760">
  	<tr>
	<!--left side logo top-->
	<td valign="top" rowspan="3"><img src="/_images/shared/_nav/header_logo1.jpg" alt="" border="0" /></td>
	<!--Row 1-->
	<td valign="top" colspan="2"><img src="/_images/spacer.gif" width="1" height="9" alt="" /></td>
	</tr>
	<tr class="headerRow1">
	<!--Row 2-->
	<td width="100%" align="left" valign="top" style="padding-left:7px;padding-top:2px;">
	<nobr>
	<!--BEGIN ROW 2 CONTENT-->
	<div class="headerTitle" style="float:left;padding-top:5px;"><span name="navTitle" id="navTitle">
	<?php 
	if(accessData('adminOnly')){print "Admin Control Panel";}else{print accessData('defNavTitle');} 
	?>
	</span><span name="navSubTitle" id="navSubTitle" class="headerSubTitle"></span></div>
    <?php if(accessData('devToLiveSync')&&accessData('devSite')){ //dev to live site sync - setup for trustonehomemortgage.com - 6/15/18 ?>
    <a id="devToLiveSync" class="devToLiveSyncBtn" href="javascript:void(0);" onclick="runDevToLiveSync();">Sync To Live</a>
    <script>
		var syncInProgress=0;
		function runDevToLiveSync(){
			if(syncInProgress!=0){
				alert("A site sync is currently in progress"); return;
			}else if(confirm("Please confirm you wish to immediately \nmove all dev site content into the live site")){
				$("#devToLiveSync").addClass('devToLiveRunning').html('Running Sync'); syncInProgress=1;
				//var ts = Math.round((new Date()).getTime() / 1000); 
				$.get("/_libs/dev_to_live_sync.php?rt=key",{},function(retKey){
					if(!retKey){
						alert("Sorry, unable to retrieve the sync key.\nPlease contact the webmaster for assistance.");
						$("#devToLiveSync").removeClass('devToLiveRunning').html('Sync To Live'); syncInProgress=0;
					}else{
						$.get("/_libs/dev_to_live_sync.php?rt=sync&k="+retKey,{},function(retStat){
							if(!retStat){retStat="Sorry, there was a problem with the sync.\nPlease contact the webmaster for assistance.";}
							alert(retStat);
							$("#devToLiveSync").removeClass('devToLiveRunning').html('Sync To Live'); syncInProgress=0;
						});
					}
				});
			}
		}
	</script>
    <?php } ?>
	<div class="headerNotes" style="float:right;padding-top:5px;"><?php 
	if(accessData('adminCrosslink')&&accessData('adminCrosslinkTitle')){
		print '<a href="https://'.accessData('adminCrosslink').'/_libs/access_router.php?userPswdEnc='.urlencode($_SESSION['userPswd']).'&userID='.urlencode($_SESSION['userID']).'&accessArea=adminPanels" target="_top" class="headerLogout"><img 
		align="baseline" src="/_images/shared/_nav/icon_logout.gif" border="0" alt="switch" style="margin-right:4px;position:relative;top:1px;" />Switch to '.accessData('adminCrosslinkTitle').' Admin'.'</a> | ';
	}
   if(!empty(accessData('adminConfig','loggedInUserShow'))){
      $dspNm=explode(' ',trim($_SESSION['userProfile']['userName']));
		print '<span style="font-weight:bold;">Welcome '.$dspNm[0].'</span> &nbsp;| ';
   }
	if(accessData('showHomeLink')){
		#remove the http://www. from the link for display
		print '<a href="'.clientData('homesite_url').'" class="headerLogout"><img align="baseline" src="/_images/shared/_nav/icon_logout.gif" 
		border="0" alt="logout" style="margin-right:4px;position:relative;top:1px;" />Return to '.substr(clientData('homesite_url'),7).'</a> | ';
	}
	if(accessData('showHelp')){
		print '<script>
		document.write(\'<a href="mailto:\'+'.jsEmail(clientData("mailTo_help")).'+\'?subject='.$_SERVER['HTTP_HOST'].'%20help%20request"\');
		document.write(\' class="headerLogout"><img align="baseline" src="/_images/shared/_nav/icon_help.gif" border="0" alt="help" style="margin-right:4px;position:relative;top:1px;" />Help</a> | \');
		</script>';
	}
	?><a href="javascript:top.logOut();" class="headerLogout"><img src="/_images/shared/_nav/icon_logout.gif" border="0" alt=""  style="margin-right:3px;position:relative;top:1px;" />Log Out</a>
	</div>
	<!--END ROW 2 CONTENT-->
	</nobr>
	</td>
	<!--Row 2 right end-->
	<td valign="top"><img src="/_images/shared/_nav/header_row1R.gif" alt=""></td>
	</tr>
	<tr class="headerRow2">
	<!--Row 3-->
	<td width="100%" align="left" valign="top" class="headerNavTD">
	<!--BEGIN MAIN NAV CONTENT-->
	<?php 
		if(accessData('adminOnly')){
			print navSetup('admin'); 
		}else{
			print navSetup('main'); 
		}
	?>
	<!--END MAIN NAV CONTENT-->
	</td>
	<!--Row 3 right end-->
	<td valign="top"><img src="/_images/shared/_nav/header_row2R.gif" alt=""></td>
	</tr>
	<tr>
	<!--left side logo bottom-->
	<td valign="top"><img src="/_images/shared/_nav/header_logo2.jpg" alt=""><div style="position:relative;"><a href="<?php print clientData('homesite_url')?>" target="_blank"><img 
    src="/_images/logos/<?php print accessData('adminLogoNavAlt')?accessData('adminLogoNavAlt'):'admin.png'; ?>" height="66" width="108" style="position:absolute;top:-72px;left:12px;z-index:2;" /></a></div></td>
	<!--row 4-->
	<td align="left" valign="top" colspan="2" class="headerSubTD">
		<!--BEGIN SUB NAV CONTENT-->
		<?php
		if(!accessData('adminOnly')){
			print '<table width="100%" border="0" cellpadding="0" cellspacing="0" class="headerSubMenuTable"><tr><td align="left" valign="middle">';
			print navSetup('sub');
			print '</td></tr></table>';
		}
		?>
	<!--END SUB NAV CONTENT-->
	</td>
	</tr>
	</table>
</form>
</td>
</tr>
</table>
</body>
<!--add any needed javascript calls here-->
<?php print '<script>'.$JScode.'</script>'; ?>
<!--do initial setup of the navTop navMain tabs, navSub tabs title and content-->
<?php print '<script>top.goNavFrame(\''.$_SESSION['accessArea']."','useRouter',".(accessData('adminOnly')?0:1).");</script>"; ?>
</html>


