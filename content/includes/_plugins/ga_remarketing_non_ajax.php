<?php //updated 4-23-24 SMEI
# Google Adwords remarketing code setup - setup for zubaz.com in footer-standard.php - https://support.google.com/adwords/answer/3103357 
## NOTE - UPDATE THIS SCRIPT TO WORK ON DYNAMIC CART ADDITION AND QUICK VIEW PRODUCT DETAIL DISPLAY (like facebook pixel javascript dynamic updates for example) ##
## STANDARD VERSION: https://developers.google.com/adwords-remarketing-tag/
## ASYNC VERSION:  https://developers.google.com/adwords-remarketing-tag/asynchronous/

##########################################################################
### 4-29-24 MUST BE UPDATED FOR GDPR CONTROLS INTEGRATION - SEE ga.php ###
##########################################################################

//setup default values - possible pageType values: home, searchresults, category, product, cart, purchase, other
$gaRemarketingID=$_SESSION['masterPrefs']['gmCode'];
$gaProdID=''; $gaTotalValue=0; $gaPageType='other';

#error_log('page: '.$page);

if($page=='home'){
	$gaPageType='home';
	
}elseif($page=='search'){
	$gaPageType='searchresults';
	
}elseif($shopDetailPg){ //shopDetailPg pages could also include sCat value, so check for item first
	$gaPageType='product';
	$gaTotalValue=$sRow['onSale']&&$sRow['salePrice']?$sRow['salePrice']:$sRow['price'];
	$gaProdID=$sRow['itemGroup']?$sRow['itemGroup']:$sRow['itemNum']; //using the group ID if available
	
}elseif($sCat){
	$gaPageType='category';
	
}elseif($page=='estore-cart'){ //shopCheckoutPg also includes estore-cart value, so check for cart first
	$gaPageType='cart'; 
	$gaTotalValue=$_SESSION['cart']['cartTotal'];

}elseif($shopCheckoutPg){ 
	$gaPageType='purchase';
	//save total value for use on estore-complete page, because the cart session will have been cleared before that page loads
	if($page!='estore-complete'){
		$gaTotalValue=$_SESSION['cart']['cartTotal'];
		$_SESSION['estore-complete-gaValues']=$_SESSION['cart']['cartTotal'];
	}else{
		$gaTotalValue=$_SESSION['estore-complete-gaValues'];
		//unset($_SESSION['estore-complete-gaValues']);
	}
}
?>
<!-- Google Code for Remarketing Tag -->
<!--------------------------------------------------
Remarketing tags may not be associated with personally identifiable information or placed on pages related to sensitive categories. See more information and instructions on how to setup the tag on: http://google.com/ads/remarketingsetup
--------------------------------------------------->
<script type="text/javascript">
	var google_tag_params = {
	ecomm_prodid: '<?php print $gaProdID; ?>',
	ecomm_pagetype: '<?php print $gaPageType; ?>',
	ecomm_totalvalue: <?php print $gaTotalValue; ?>,
	};
</script>
<script type="text/javascript">
	/* <![CDATA[ */
	var google_conversion_id = <?php print $gaRemarketingID; ?>;
	var google_custom_params = window.google_tag_params;
	var google_remarketing_only = true;
	/* ]]> */
</script>
<script type="text/javascript" src="//www.googleadservices.com/pagead/conversion.js"></script>

<noscript>
    <div style="display:inline;">
    	<img height="1" width="1" style="border-style:none;" alt="" src="//googleads.g.doubleclick.net/pagead/viewthroughconversion/<?php print $gaRemarketingID; ?>/?value=0&amp;guid=ON&amp;script=0"/>
    </div>
</noscript>
