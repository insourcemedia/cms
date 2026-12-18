<?php
#$addHeaders=array("Connection: close","Cache-Control: no-store, no-cache, proxy-revalidate, must-revalidate","Expires: Mon, 26 Jul 1997 05:00:00 GMT","Pragma: no-cache");
//reset variables
$httpsReq=1; $acctReq=0; $preloadItems=array(); $addHTML=""; $estoreCheckoutPg=1;
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Cart"; 

# 8-27-25 Moore - setup a landing page for Facebook/Instagram shops to process product information from URL, add to cart and apply any coupons
# https://developers.facebook.com/docs/commerce-platform/setup-checkout-url
if(!empty($reqVars['cart_origin'])){
   if($reqVars['coupon']){$reqVars['pc']=$reqVars['coupon'];} //move any provided coupon code over to internal promo variable
   unset($_SESSION['cart']); $itmList=array();
   $prods=!empty($reqVars['products'])?explode(',',$reqVars['products']):array();
   foreach($prods as $prod){
      $prod=explode(':',$prod); $itmOpt="";
      if($mProd=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE (`itemNum`='".escapeString($prod[0])."' OR `invArray` LIKE '%:\"".escapeString($prod[0])."\";s:%') AND `approved`='1' LIMIT 1")){ //could add invArray search for itemNum for multi option items
         if($mProd['invType']=='multiple' && $mProd['invArray']){
            $itemOpts=unserialize($mProd['invArray'],['allowed_classes'=>false]);
            foreach($itemOpts as $t=>$i){
               if($i['itemNum']==$prod[0]){$itmOpt=$t;break;}
            }
         }
         $itmList[]='add|'.$mProd['id'].'|'.$prod[1].'|'.$itmOpt;
      }
   }
   $itmList=implode('~',$itmList);
}

//if ppxcancel or ppcancel was sent, clear appropriate paypal data and reroute if needed
if($ppxcancel){unset($_SESSION['pp']); $_SESSION['cart']['pmtMethod']="";}
if($ppcancel){ 
	#if($_SESSION['cart']['orderID']){@processDB('query',"DELETE FROM `_estore_transactions` WHERE `orderID`='".$_SESSION['cart']['orderID']."' AND `pmtStatus`='unconfirmed' LIMIT 1");}
	if($_SESSION['cart']['orderID']){
		@$rmRes=processDB('query',"UPDATE `_estore_transactions` SET `deleted`='1', `orderID`='".$_SESSION['cart']['orderID']."-CTRM',`tStamp`='".time()."' WHERE `orderID`='".$_SESSION['cart']['orderID']."' AND `pmtStatus`='unconfirmed' AND (`txnID`='' OR `txnID`='0')");
		if(processDB('affectedRows')>0){
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - order deletion alert - CTRM";
			$GLOBALS['Message']="An order has just been marked as deleted in the ".$_SERVER['HTTP_HOST']." estore-cart.php script.  Order #".$_SESSION['cart']['orderID'];
			$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
		}
	}
	if(accessData('checkoutType')=='onsite'){header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-review'); exit;}
}
//if the $ia variable was sent (item action), setup variables to add/update/remove the specified item
if($reqVars['ia']){
	$itmElements=explode('|',base64_decode($reqVars['ia']));
	$itmID=$itmElements[0];
	$itmAct=$itmElements[1];
   if(!empty($itmElements[2])){$itmOpt=$itmElements[2];}
}
if($reqVars['pc']){$pCode=strtoupper(trim(alphaNumOnly($reqVars['pc'],'\-',1,1,0)));}//if a promo code was included in the URL, add it here to be processed below

ob_start(); ?>
<div id="checkoutContainerDiv"<?php if(accessData('estoreSelectOnly')){ ?> class="checkoutSelectOnly"<?php } ?>>
	<?php if(!accessData('estoreSelectOnly')){require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-nav.php');} ?>
    <div id="checkoutContainerContent">
        <div id="checkoutContainerCart">
            <div id="shopCartDiv">
                <?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-cart-content.php'); ?>
            </div>
            <div style="clear:both;"></div>
        </div>
    </div>
    <div id="updatingDiv" class="updatingOverlay cartUpdatingOverlay"><img src="/_images/shared/loading3.gif" /><h3>UPDATING<br /><?php print accessData('estoreSelectOnly')?'SELECTIONS':'CART'; ?></h3></div> 
</div>

<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-autoscroll.php'); ?>

<?php if($reqVars['crtErr']){ #if a cart error string was provided, display a javascript alert ?>
<script type="text/javascript">
	alert("<?php print $reqVars['crtErr']; ?>");
</script>
<?php } //create javascript object to hold data on all items in the cart for possible tracking code usage - setup for zubaz.com ?>
<script type="text/javascript">
	var cartItemsObj=new Object();
	<?php foreach($_SESSION['cart']['items'] as $cItmKey=>$cItem){ ?>
	cartItemsObj["<?php print $cItmKey; ?>"]={itemNum:"<?php print $cItem['itmOptNum']?$cItem['itmOptNum']:$cItem['itemNum']; ?>",itemQty:"<?php print $cItem['qty']; ?>",itemTotal:"<?php print $cItem['itemTotal']; ?>"};
	<?php } ?>
</script>
<?php 
//include any custom code from the admin if available
if(@$contentBlocks['store-cart-page']['text']){print $contentBlocks['store-cart-page']['text'];}
//FINAL HTML OUTPUT
$addHTML=ob_get_clean(); $pData['actionContent'].=$addHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
?>