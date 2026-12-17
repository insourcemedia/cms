<?php //updated 4-23-24 SMEI
# Google Adwords remarketing tag - added right before </body> tag - initially setup for zubaz.com
## NOTE - THIS IS THE ASYNCRONOUS VERSION, ONLY NEEDED FOR STORE TYPE WEBSITES WHERE AJAX EVENTS NEED TO BE TRACKED - USE ga_remarketing_non_ajax.php FOR OTHER TYPES ##
## STANDARD VERSION: https://developers.google.com/adwords-remarketing-tag/
## ASYNC VERSION:  https://developers.google.com/adwords-remarketing-tag/asynchronous/
# see fb_pixel.php code for other async setup examples #

##########################################################################
### 4-29-24 MUST BE UPDATED FOR GDPR CONTROLS INTEGRATION - SEE ga.php ###
##########################################################################

//setup default values - possible pageType values: home, searchresults, category, product, cart, purchase, other
$gaRemarketingID=$_SESSION['masterPrefs']['gmCode']; $gaProdID=''; $gaTotalValue=0; $gaPageType='other';

?>
<script type="text/javascript" src="//www.googleadservices.com/pagead/conversion_async.js" charset="utf-8"></script>
<script type="text/javascript">

	function gaRemarketingUpdate(gaUpdate){
		switch(gaUpdate){
			case 'addToCart':
				//alert("addToCart \n cartAddItemNum: "+cartAddItemNum+"\n cartAddItemCartTotal: "+cartAddItemCartTotal);
				gaRemarketingTrigger('cart', cartAddItemNum, cartAddItemCartTotal);
			break;
			case 'productDetail':
				//alert("productDetail \n itemID: "+$("#item_num").val()+"\n itemPrice: "+$("#item_price").val());
				gaRemarketingTrigger('product', $("#item_num").val(), $("#item_price").val());
			break;
		}
	}

	function gaRemarketingTrigger(gPgType, gProdID, gTotVal){
		window.google_trackConversion({
		  google_conversion_id: <?php print $gaRemarketingID; ?>, 
		  google_custom_params: {
			ecomm_pagetype: gPgType,
			ecomm_prodid: gProdID,
			ecomm_totalvalue: gTotVal
		  },
		  google_remarketing_only: true
		});
	}
	
	<?php #error_log('page: '.$page);
	if($page=='home'){
		print "gaRemarketingTrigger('home', '', 0);";
	}elseif($page=='search'){
		print "gaRemarketingTrigger('searchresults', '', 0);";
	}elseif($shopDetailPg){ //shopDetailPg pages could also include sCat value, so check for item first
		//THIS WILL ALWAYS BE A DYNAMIC CALL TO gaRemarketingUpdate() FUNCTION
	}elseif($sCat){
		print "gaRemarketingTrigger('category', '', 0);";
	}elseif($page=='estore-cart'){ //shopCheckoutPg also includes estore-cart value, so check for cart first
		//THIS WILL ALWAYS BE A DYNAMIC CALL TO gaRemarketingUpdate() FUNCTION
	}elseif($shopCheckoutPg){ 
		//save total value for use on estore-complete page, because the cart session will have been cleared before that page loads
		if($page!='estore-complete'){
			$_SESSION['estore-complete-gaCartTotal']=$_SESSION['cart']['cartTotal'];
		}else{
			if(@$_SESSION['estore-complete-gaCartTotal']){
				print "gaRemarketingTrigger('purchase', '', ".$_SESSION['estore-complete-gaCartTotal'].");";
				unset($_SESSION['estore-complete-gaCartTotal']);
			}
		}
	}
	?>
	
</script>
<?php /* the noscript tag is ONLY for the NON-AJAX version of the conversion.js tag
<noscript>
    <div style="display:inline;">
    	<img height="1" width="1" style="border-style:none;" alt="" src="//googleads.g.doubleclick.net/pagead/viewthroughconversion/<?php print $gaRemarketingID; ?>/?value=0&amp;guid=ON&amp;script=0"/>
    </div>
</noscript>*/ ?>

