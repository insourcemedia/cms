<?php # MOORE DBH 
//grab includes if script called independently
if(strpos($_SERVER['PHP_SELF'],'acct-access')!==false){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	$page=$_REQUEST['page']?strip_tags($_REQUEST['page']):"";
	$acctAjaxCalled=1;
} 
//setup account access html
if(accessData('accountsActive')){
   if(accessData('accountsAccessTemplate')){require($_SERVER['DOCUMENT_ROOT']."/content/includes/".(strpos(accessData('accountsAccessTemplate'),'acct-access-')===false?'acct-access-':'').accessData('accountsAccessTemplate').".php");}
   else{print '<a href="javascript:showPopDiv('."'ac','','acct','overview'".');" id="acct-log'.($_SESSION['usract']['id']?'ged':'').'in" aria-label="Account Login"></a>';}
}
/* acct-access include files may have something like below for other sites
if(@$_SESSION['usract']['id']){ 
   if(accessData('accountShowUserName') && $_SESSION['usract']['firstName']){print '<span id="acct-welcome">Welcome '.$_SESSION['usract']['firstName'].'</span><span class="acctDivider acctDividerColon">:</span>';} 
   if(accessData('accountLoggedInTitle')){ ?><a href="javascript:showPopDiv('ac','','acct','overview');" id="acct-loggedin"><?php print accessData('accountLoggedInTitle'); ?></a><?php }  
   if(accessData('accountLogoutTitle')){ ?><span class="acctDivider">/</span><a href="javascript:acctAjaxLogout();" id="acct-logout"><?php print accessData('accountLogoutTitle'); ?></a><?php }
}elseif(accessData('accountsActive')){    
   if(accessData('accountLoginTitle')){ ?><a href="javascript:showPopDiv('ac','','acct','overview');" id="acct-login"><?php print accessData('accountLoginTitle'); ?></a><?php } 
   if(accessData('accountAllowSignup') && accessData('accountSignupTitle')){ if(accessData('accountLoginTitle')){ ?><span class="acctDivider">/</span><?php } ?><a 
   href="javascript:showPopDiv('ac','','acct','signup');" id="acct-signup"><?php print accessData('accountSignupTitle'); ?></a><?php }
}*/ 
?>