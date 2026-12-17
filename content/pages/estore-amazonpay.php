<?php #AMAZON PAY return URL for order shipping type select, order review or completion
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
if(accessData('amz_prelog')){error_log('amzpay - estore-amazonpay, rt: '.$_GET['rt']);}
//first check that there is an amazon pay session and a cart session with items - if not, reroute to the cart page 
if(!$_SESSION['amz'] || !$_SESSION['cart']['items']/* || !$_SESSION['cart']['subTotal']*/){if(accessData('amz_prelog')){error_log('amzpay - no items in cart');} header("Location: ".siteHostURL().'/estore-cart'); exit;}

#$addHeaders=array("Connection: close","Cache-Control: no-store, no-cache, proxy-revalidate, must-revalidate","Expires: Mon, 26 Jul 1997 05:00:00 GMT","Pragma: no-cache");

//reset variables
$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr'); $preloadItems=array(); $alertHTML=""; $estoreCheckoutPg=1;
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Checkout"; 

//retrieve API interface code
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/amazon/cms_interface.php");

$rt=alphaNumOnly($_GET['rt']);
switch($rt){
	case 'review':
		//populate cart with returned payment and shipping data - show error if returned, otherwise continue to shipping or review page
		if(!$alertHTML=amazonPayAction('updateCartShipAndPay',$_GET['amazonCheckoutSessionId'])){ //use checkout session ID provided in URL query string
			//if no shipping selection has previously been made, first route to the shipping page ## MAKE SURE SHIP TO INFO IS NOT EDITABLE OR VALIDTED ## 
			header("Location: ".siteHostURL().($_SESSION['cart']['shipOrder']&&!$_SESSION['cart']['shipSelect']?'/estore-shipping':'/estore-review')); exit;
		}
	break;
	case 'complete': //if no error message is returned when completing the checkout validation, continue to the order completion page
		$_SESSION['amz']['amzPmtComplete']=1;
		header("Location: ".siteHostURL().'/estore-process?'.urlencode(base64_encode(substr($_SESSION['cart']['cartSessID'],-8)))); exit;
	break;
	case 'canceled': #error_log('amzpay canceled, clear and return to cart');
	case 'change': #error_log('amzpay canceled, clear and select alternate payment');
		amazonPayAction('reset','all');
		header("Location: ".siteHostURL().'/estore-'.($rt=='change'?'billing':'cart')); exit;
	break;
}
//FINAL HTML OUTPUT
//we will only get here if there was an error, otherwise the browser will have been redirected above
$pData['actionContent']='<div style="max-width:800px;margin:0 auto;padding:20px;text-align:center;"><h3 style="color:#990000;">'.
($alertHTML?$alertHTML:'Sorry, there was an error processing your order.').'</h3>
<h4><a href="/estore-cart">Click here to return to your shopping cart</a></h4></div>';
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
?>