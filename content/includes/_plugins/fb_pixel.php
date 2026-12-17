<?php //updated 4-23-24 SMEI
# FaceBook tracking pixel - added right before </head> tag - initially setup for zubaz.com
# https://www.facebook.com/business/help/218844828315224 -- https://www.facebook.com/business/help/402791146561655 -- https://developers.facebook.com/docs/ads-for-websites/tag-api
# see ga_remarketing.php code for other async setup examples #
# https://developers.facebook.com/docs/meta-pixel/reference#standard-events
# https://developers.facebook.com/docs/meta-pixel/implementation/conversion-tracking#standard-events
$fbIncludePixelSetup=!empty($_SESSION['masterPrefs']['fbCode']) && (empty($contentBlocks['head-close']['text']) || strpos($contentBlocks['head-close']['text'],'fbq(')===false)?1:0; //8-27-26 NJ - only include FB pixel setup code if needed
?>
<!-- Meta Pixel Code -->
<script>
   var metaGrantGDPR=1;
   function updateMetaGDPR(gact,gval){
      if(typeof gval=='undefined'){gval='';}
      defAccept=!defDenyGD&&!gval?1:0; //defDenyGD set in GDPR.php
      metaGrantGDPR=defAccept||gval=='acceptall'||gval.indexOf('target|yes')!=-1?1:0; //gval.indexOf('stats|yes')!=-1
      fbq('consent',metaGrantGDPR?'grant':'revoke');
   }
   <?php if($fbIncludePixelSetup){ //8-27-26 Nosejammer - only include FB pixel setup functions if requested - otherwise may be setup in includes ?>
	!function(f,b,e,v,n,t,s)
   {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
   n.callMethod.apply(n,arguments):n.queue.push(arguments)};
   if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
   n.queue=[];t=b.createElement(e);t.async=!0;
   t.src=v;s=b.getElementsByTagName(e)[0];
   s.parentNode.insertBefore(t,s)}(window, document,'script',
   'https://connect.facebook.net/en_US/fbevents.js');
	<?php if(!empty(accessData('GDPR')) && $_SESSION['masterPrefs']['GDPR_show']=='yes'){ //https://developers.facebook.com/docs/meta-pixel/implementation/gdpr/ ?>
      updateMetaGDPR('default',currentGDPR());
   <?php } ?>
	fbq('init', '<?php print $_SESSION['masterPrefs']['fbCode']; ?>');
	fbq('track', "PageView");
   <?php } ?>

   //https://developers.facebook.com/docs/meta-pixel/reference#standard-events
	function fbPixelUpdate(fbUpdate,args){//console.log('fbUpdate: '+fbUpdate);
      //if(!metaGrantGDPR){return;} - WILL THIS BE HANDLED INTERNALLY BY META PIXEL AFTER UPDATING CONSENT VALUE ABOVE?
      if(typeof fbq !== 'function'){return;} //8-27-26 NJ - if accessData('fbStoreTracking') is enabled, but no FB pixel setup code was configured, do not continue with store tracking setup
      fbObj={}; fbTitle=fbUpdate;
      switch(fbUpdate){
         case 'prodOptSelect':
            fbTitle='ViewContent';
            fbItmOptNum=$("#item_opt").val()!='' && typeof itmNumObj !== 'undefined'?itmNumObj[$("#item_opt").val()]:$("#item_num").val();
            fbObj={
					content_name: $("#item_title").val()+' - '+$("#item_opt").val(),
					content_category: $("#item_catTitle").val(),
					content_ids: [fbItmOptNum],
					content_type: 'product',
					value: parseFloat($("#item_price").val()),
					currency: 'USD'
				};
			break;
			case 'productDetail':
            fbTitle='ViewContent'; 
            fbItmNumArr=[];
            if(typeof itmNumObj !== 'undefined'){
               for(i in itmNumObj){fbItmNumArr.push(itmNumObj[i]);}
            }else{
               fbItmNumArr=[$("#item_num").val()];
            }
            fbObj={
					content_name: $("#item_title").val(),
					content_category: $("#item_catTitle").val(),
					content_ids: fbItmNumArr,
					content_type: 'product'+($("#item_multiOpt").val()=='1'?'_group':''),
					value: parseFloat($("#item_price").val()),
					currency: 'USD'
				};
			break;
			case 'AddToCart':
            fbObj={
					content_name: cartAddItemTitle+(cartAddItemOpt?' - '+cartAddItemOpt:''),
					content_category: cartAddItemCategory,
					content_ids: [cartAddItemNum],
               contents: [{'id':cartAddItemNum,'quantity':cartAddItemTotalQty}],
					content_type: 'product',
					value: cartAddItemCost,
					currency: 'USD'
				};
			break;
         case 'InitiateCheckout':
            fbQty=0; fbIDs=[]; fbContents=[]; fbTotal=0;
            if(typeof cartItemsObj==='undefined'){return;}
            //cartItemsObj["item68 Orange"]={itemNum:"PS-FHD-COMBO-O",itemQty:"4",itemTotal:"119.96"};
            for(ciKey in cartItemsObj){
               if(cartItemsObj.hasOwnProperty(ciKey)){
                  ciVal = cartItemsObj[ciKey];
                  fbTotal+=parseFloat(ciVal.itemTotal);
                  fbQty+=parseInt(ciVal.itemQty);
                  fbIDs.push(ciVal.itemNum);
                  fbContents.push({'id':ciVal.itemNum,'quantity':parseInt(ciVal.itemQty)});
               }
            }
            fbObj={
               content_ids: fbIDs,
               contents: fbContents,
               //content_type: 'product',
               //content_category: '',
               num_items: fbQty,
               value: fbTotal.toFixed(2),//BASING TOTAL ON ITEM COST - NOT INCLUDING ANY PROMO DISCOUNT //parseFloat($(".shopCartSubtotalPrice").text().substr(1)),
               currency: 'USD'
            }; 
         break;
         case 'Purchase':
            fbObj={
               content_ids: args[0],
               contents: args[1],
               content_type: 'product',
               num_items: args[2],
               value: args[3],
               currency: 'USD'
            }; 
         break;
		}
      if(fbTitle){//console.log(fbTitle); console.log(fbObj);
         fbq('track', fbTitle, fbObj);
      }
	}
	
	<?php //add additonal standard events as needed
   ob_start();
   if(!empty(accessData('fbStoreTracking'))){ 
      if($shopDetailPg){ //basic product detail page load call. if option selections are made fbPixelUpdate('prodOptSelect'); will be called via th estore-detail.php script
         print "$(document).ready(function(){fbPixelUpdate('productDetail');});"; 
      }elseif($page=='estore-cart'){ //shopCheckoutPg also includes estore-cart value, so check for cart first
        //NOTHING MORE DONE HERE CURRENTLY - fbPixelUpdate('AddToCart'); is called via the estore-cart-content.php script after an item is added to the cart 
      }elseif($shopCheckoutPg){ 
         //save total value for use on estore-complete page, because the cart session will have been cleared before that page loads
         if($page!='estore-complete'){
            $_SESSION['estore-complete-fbValues']=$_SESSION['cart'];
         }else{
            if(!empty($_SESSION['estore-complete-fbValues'])){
               $oItems=$_SESSION['estore-complete-fbValues']['items']; $oItemNums=array(); $oQtyTotal=0; $oItemContents=array();
               foreach($oItems as $oItmKey => $oItem){
                  $myID=!empty($oItem['itmOptNum'])?$oItem['itmOptNum']:$oItem['itemNum'];
                  $oItemNums[]=$myID; 
                  $oQtyTotal+=intval($oItem['qty']);
                  $oItemContents[]="{'id':'".$myID."','quantity':".intval($oItem['qty'])."}";
               }

               print "fbPixelUpdate('Purchase',[['".implode("','",$oItemNums)."'],[".implode(",",$oItemContents)."],".$oQtyTotal.",".$_SESSION['estore-complete-fbValues']['orderTotal']."]);";

               unset($_SESSION['estore-complete-fbValues']);
            }
         }
      }
   }
   $footerJS.=ob_get_clean();
	?>
</script>
<?php if($fbIncludePixelSetup){ ob_start(); //8-27-26 Nosejammer - include the facebook ecommerce functions, but NOT the pixel setup functions, which in this case are added via admin includes ?>
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=<?php print $_SESSION['masterPrefs']['fbCode']; ?>&ev=PageView&noscript=1" /></noscript>
<?php $pgMetaData['include_body_open'].=ob_get_clean(); } ?>
<!-- End Meta Pixel Code -->


