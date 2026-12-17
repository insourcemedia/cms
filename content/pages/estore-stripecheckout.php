<?php //Stripe non-API checkout processing - called from estore-process.php script - IF we land on this page directly, REDIRECT to the estore-process.php page
if(strpos($_SERVER['REQUEST_URI'],'estore-stripecheckout')!==false){header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-process'); exit;}

//reset variables (commented out variables set & checked in estore-process.php script)
$preloadItems=array(); $addHTML=""; $alert=""; $estoreCheckoutPg=1; $aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Checkout";

ob_start(); ?>
<div id="checkoutContainerDiv">
	<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-nav.php'); #INCLUDE NAV - this contains the GA4 tracking setup code for this page ?>
    <div class="checkoutContainerStripeDiv">
		<?php ob_start(); require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/stripe/cms_interface.php"); print ob_get_clean(); ?>
	</div>
</div>
	
<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-autoscroll.php'); ?>

<?php 
//FINAL HTML OUTPUT
$addHTML=ob_get_clean(); $pData['actionContent'].=$addHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
?>









