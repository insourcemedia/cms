<?php require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); //this script may be called on its own, so grab the includes if needed
if(accessData('checkoutType')=='onsite'){ 
   //10-17-23 - stripe session data should ONLY exist during estore-process step //7-7-24 HODAG - handled in estore-process.php script now
   #if($_SESSION['cart']['pmtMethod']=='stripe' && !empty(accessData('stripe_postcheckout')) && !empty($_SESSION['cart']['stripe']) && $page!='estore-process'){unset($_SESSION['cart']['stripe']);}
	if(accessData('estoreGoogleTracking') && strpos($_SERVER['PHP_SELF'],'estore-nav')===false){print gaDataLayerUpdate('checkout');} //4-14-22 - add GA dataLayer tracking for checkout process
	if(accessData('estoreDataTracking') && strpos($_SERVER['PHP_SELF'],'estore-nav')===false){print estoreDataTrackProcess('checkout');} //4-14-22 - add GA dataLayer tracking for checkout process ?>
	<div id="checkoutNavContainerDiv">
		<ul id="checkoutNav">
			<?php $navClass=$page=='estore-cart'?'current':'past';	?>
			<li><a href="/estore-cart" class="<?php print $navClass; ?>">Cart</a></li>
			<?php if(!$_SESSION['masterPrefs']['noShippingOpts'] || $_SESSION['cart']['shipOrder']){ //only show shipping step if shipping is used in this store 
				if(!empty($_SESSION['cart']['items']) && !$_SESSION['cart']['shipOrder']){$navClass='unused';}
				elseif($page=='estore-cart'){$navClass='future';}
				elseif($page=='estore-shipping'){$navClass='current';}
				else{$navClass='past';}
				?>
				<li><a href="javascript:cartNav('shipping');" class="<?php print $navClass; ?>">Ship<span class="hide479">ping</span></a></li>
			<?php } if($_SESSION['masterPrefs']['paymentOptCt']>1 || $_SESSION['masterPrefs']['paymentOptions'][0]!='pp'){ //if paypal standard is the ONLY available payment option, then billing on PayPal will happen AFTER review, not here
				if($_SESSION['cart']['pmtMethod']=='amz' || ($_SESSION['cart']['orderTotal']<=0 && !$_SESSION['cart']['pmtDelayItems'] && $_SESSION['cart']['shipOrder'])){$navClass='unused';}
				elseif($page=='estore-cart'||$page=='estore-shipping'){$navClass='future';}
				elseif($page=='estore-billing'){$navClass='current';}
				else{$navClass='past';}
				?>
				<?php /*<li><a href="/estore-billing" class="<?php print $navClass; ?>">Pay<span class="hide479">ment</span></a></li>*/ ?>
				<li><a href="javascript:cartNav('billing');" class="<?php print $navClass; ?>">Bill<span class="hide479">ing</span></a></li>
			<?php } 
			if($page=='estore-cart'||$page=='estore-shipping'||$page=='estore-billing'/*||$page=='estore-ppcheckout'*/){$navClass='future';}
			elseif($page=='estore-review'){$navClass='current';}
			else{$navClass='past';}
			?>
			<li><a href="javascript:cartNav('review');" class="<?php print $navClass; ?>">Review</a></li>
			<li><a href="#" class="<?php print $page=='estore-complete'?'current':'future'; ?>">Complete</a></li>
		</ul>
	</div>
<?php } ?>