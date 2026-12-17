<?php //2-8-23 - script setup for NOSEJAMMER to track checkout process for advanced ecommerce analytics - GA4 
//NOTE - THIS IMPLEMENTATION USES GOOGLE TAG RATHER THAN TAG MANAGER, SO IS DIFFERENT THAN HODAG AND DBH IMPLEMENTATION
//https://developers.google.com/analytics/devguides/collection/ga4/ecommerce?client_type=gtm

//9-3-25 NJ - json_encode() below goes nuts converting 2 decimal floats to maaaany decimals - this ini_set removes the extra precision calculating done
ini_set('serialize_precision', -1); //https://stackoverflow.com/questions/42981409/php7-1-json-encode-float-issue

$gaProds=array(); //local product details array used below in dataLayer setup

function gaPrepString($str){
   return trim(convertFromHTML(str_replace("\n",' ',str_replace("\r\n",' ',str_replace('"','',$str)))));
}

function gaShopLinkAttributes($rt="",$itm=array(),$itmPos=1,$oRow=array()){
   global $gaProds;
   $ret="";
   //look up category if needed
   #error_log('item: '.$itm['title'].', category: '.$itm['category'].', catTitle: '.$itm['catTitle']);
  if($itm['category']&&!$itm['catTitle']&&(intval($itm['category'])>0||strpos($itm['category'],'|')!==false)){
      $catID=explode('~',$itm['category'],2);$catID=str_replace('|','',$catID[0]);#error_log($catID);
      $ctNmRow=processDB('queryAssoc',"SELECT `title` FROM `_categories` WHERE `id`='".intval($catID)."' LIMIT 1");
		$itm['catTitle']=$ctNmRow['title'];
	}
   if($itm['catTitle']){$itm['category']=$itm['catTitle'];}
   #$itmID='shop-item-'.$itm['id']; //updated to actual item or item opt number 5-2-24 MOORE
   $itmID=!$_SESSION['masterPrefs']['itemNums']?'shop-item-'.$itm['id']:(/*$itm['itmOptNum']?$itm['itmOptNum']:*/$itm['itemNum']);
   $name=gaPrepString($itm['title']);
   $category=!$itm['category']?"":gaPrepString($itm['category']);
   $price=floatval(number_format($itm[$itm['onSale']&&$itm['salePrice']?'salePrice':'price'],2,'.',''));
   $qty=$itm['qty']?$itm['qty']:1;
   if($rt=='array'){
      $iCt=!$gaProds[0]?0:count($gaProds[0]);

      $ga4Prod=array('index'=>$iCt,'item_id'=>$itmID,'item_name'=>$name,'item_variant'=>$itm['itmOptNum'],'item_category'=>$category,'item_brand'=>$_SESSION['masterPrefs']['gaBrand'],'affiliation'=>$_SESSION['masterPrefs']['gaStore'],'price'=>$price,'quantity'=>$qty);
      if($itm['itemFinalTotal']<$itm['itemTotal']){ //if the initial and final item prices are different, assume a promo code is at play
         $ga4Prod['discount']=round($itm['itemTotal']-$itm['itemFinalTotal'],2);
         $coupon=$oRow?$oRow['promoCode']:$_SESSION['cart']['promoCode']['code']; 
         if($coupon){$ga4Prod['coupon']=$coupon;}
      }
      if($_SESSION['cart']['promoCode']['itemKeys'] && $itm['itmKey'] && in_array($itm['itmKey'],$_SESSION['cart']['promoCode']['itemKeys'])){
         $ga4Prod['coupon']=$_SESSION['cart']['promoCode']['code'];
      }

      $gaProds[0][]=$ga4Prod; // GA4 item data
      $gaProds[1][]=array('id'=>$itmID,'name'=>$name,'variant'=>$itm['itmOptNum'],'category'=>$category,'brand'=>$_SESSION['masterPrefs']['gaBrand'],'price'=>$price,'quantity'=>$qty); // Universal item data
   }else{
      //create attribute string
      $ret=' data-track-prod-id="'.$itmID.'" data-track-prod-name="'.$name.'" data-track-prod-category="'.$category.'" data-track-prod-price="'.$price.'"';
      if($rt=='item'){$ret.=' data-track-pos="'.$itmPos.'"';}
      if($rt=='add'||$rt=='remove'){$ret.=' data-track-qty="'.$qty.'"';}
   }
   //error_log('attributes ret: '.$ret);
   return $ret;
}

function gaItemQtySelectUpdate(){ ob_start(); //called from the estore-detail.php script ?>
   <script>
      $(document).ready(function(){
         $("#item_qty").on('keyup',function(){
            curItmQtyVal=parseInt($("#item_qty").val());
            if(isNaN(curItmQtyVal)){curItmQtyVal=1;} //console.log('qty changed to '+curItmQtyVal);
            $("#shopPopCartNavAdd").attr('data-track-qty',curItmQtyVal);
         });
      });
   </script>
   <?php return ob_get_clean();
}

function gaSetEvent($evt,&$eventParams){
   switch($evt){
      case 'begin_checkout': $eventParams[]='value: '.($_SESSION['cart']['orderTotal']?$_SESSION['cart']['orderTotal']:'0'); break;
      case 'add_shipping_info': 
         if($_SESSION['cart']['shipSelect']){
            $shipSel=explode('(',$_SESSION['cart']['shipSelect'],2);
            $eventParams[]='shipping_tier: "'.gaPrepString($shipSel[0]).'"';
         }
      break;
      case 'add_payment_info'; 
         if($_SESSION['cart']['pmtMethod']){$eventParams[]='payment_type: "'.gaPrepString(accessData('pmtKeys',$_SESSION['cart']['pmtMethod'])).'"';}
      break;
   }
}

function gaGenerateDL($event,$eventParams,$gaProds){
   #ini_set('serialize_precision','-1'); //https://stackoverflow.com/questions/41824959/json-encode-adding-lots-of-decimal-digits - done in php.ini on server
   //if an event was assigned, generate the dataLayer output 
   if($event && (accessData("liveSite") || accessData('estoreGoogleDevActive'))){ //gtag function must exist for this to work, so only process if gtag is available
      $dl='
      <script>
         gtag("event","'.$event.'",{
            currency: "USD",
            '.implode(",\n",$eventParams).($eventParams?',':'').'
            items: '.json_encode($gaProds[0]).'
         }); 
      </script>';
      return $dl;
   }
}

function gaAddItemsValue(){
   global $gaProds; $value=0;
   foreach($gaProds[0] as $gItm){$value+=($gItm['price']*$gItm['quantity']);}
   return 'value: '.($value?$value:'0');
}

function gaDataLayerUpdate($rt="",$oRow=array(),$forceStep=""){ #error_log('gaDataLayerUpdate rt: '.$rt); #errorLogArray($oRow); //NOTE - $oRow is populated in the estore-complete.php script
   global $gaProds, $page, $sItem, $sRow, $scTitle, $gaObOpen; $ckStep=1; $event=""; $eventParams=array();
   if($rt=='checkout' && !empty($reqVars['ia']) && !$forceStep){return;} //8-28-24 - dont process initial checkout step if an item has just been added to the cart via direct link - processing in estore-cart-content.php
   if(!$gaObOpen){ob_start();}
   if(strpos($rt,'item-')!==false){//dont use cart items to populate gaProds array when working with individual item pages or thumbnail grids
      if($rt=='item-view' && $gaProds){print gaDataLayerUpdate('item-thumb-list');$gaProds=array();} //if a list of thumbnail products has been generated, add the view_item_list entry below
      if($rt=='item-thumb' || ($rt=='item-view' && $sItem)){gaShopLinkAttributes('array',$sRow);} //add the current product if building a thumbnail list or on a detail page and a detail item is available
      if(!$gaProds){$gaObOpen=0; return ob_get_clean();} //item-view without sItem (general thumbnail page) will result in an empty gaProds array, so dont continue
   }else{
      //setup current products for data layer
      $gaItems=$oRow['items']?$oRow['items']:($_SESSION['cart']['items']?$_SESSION['cart']['items']:array());
      if(count($gaItems)>0){ $gaProds=array();
         foreach($gaItems as $itmKey => $itemVals){ //generate the GA attributes for each item
            $itemVals['itmKey']=$itmKey;
            gaShopLinkAttributes('array',$itemVals,0,$oRow);
         } 
      }
   }
   ## GA4 DATALAYER CODE ##
   switch($rt){ 
      case 'item-thumb': break; //this pass only adds items to the gaProds array, no javascript output yet
      case 'item-thumb-list': $event='view_item_list'; 
         $eventParams[]='item_list_name: "'.gaPrepString($sItem?'Related Items':($scTitle?$scTitle:'Store').' Items').'"';
      break;
      case 'item-view': $event='view_item'; $eventParams[]=gaAddItemsValue(); break;
      case 'cart-add': $event='add_to_cart'; $eventParams[]=gaAddItemsValue(); break;
      case 'cart-remove': $event='remove_from_cart'; $eventParams[]=gaAddItemsValue(); break;
      case 'cart-update': $page='estore-cart'; //process same as estore-cart update below
      case 'checkout': 
         switch($page){ //NOTE: in GA4 these events are AFTER THE FACT - so event represents the step that was completed on the previous page
            case 'estore-cart': $event='view_cart'; $eventParams[]='value: '.$_SESSION['cart']['orderTotal']; break;
            case 'estore-shipping':
               $event='begin_checkout'; gaSetEvent($event,$eventParams); 
            break;
            case 'estore-billing': 
               $event=!$_SESSION['cart']['shipOrder']?'begin_checkout':'add_shipping_info'; //if not shipping this order or using paypal checkout, set the begin_checkout event instead of add_shipping_info
               gaSetEvent($event,$eventParams); 
            break;
            case 'estore-ppcheckout': //if checkoutType==pp this is where begin_checkout event happens, then we leave the site so add break to stop additional processing options
               if(accessData('checkoutType')=='pp'){
                  $event='begin_checkout'; gaSetEvent($event,$eventParams); 
                  break;
               }
            case 'estore-review':
               $noBillingPage=$_SESSION['cart']['orderTotal']<=0 || ($_SESSION['masterPrefs']['paymentOptCt']==1 && $_SESSION['masterPrefs']['paymentOptions'][0]=='pp') || strpos('pp ppxpress amz',$_SESSION['cart']['pmtMethod'])!==false?1:0;
               if($noBillingPage&&$_SESSION['cart']['shipOrder']){//if shipping was added but no billing is being done OR the local billing page is not used, setup the add_shipping_info event here
                  $event='add_shipping_info'; gaSetEvent($event,$eventParams); 
               }
               if($_SESSION['cart']['pmtMethod']){
                  if($event){print gaGenerateDL($event,$eventParams,$gaProds);} //if add_shipping_info was setup above, output that XML and reset for add_payment_info
                  $event='add_payment_info'; gaSetEvent($event,$eventParams);
               }
            break;
            case 'estore-complete': //if the test credit card number was used, record the transaction here as though it went through - NOTE if txn was successful, the session cart will be empty
               if(accessData('liveSite') && $_SESSION['cart']['pmtMethod']=='cc' && @intval(substr(decryptData(accessData('encstr'),$_SESSION['cart']['cc']['ccNum']),0,8))==41111111){ #error_log('triggered test complete');
                  $GLOBALS['ga4CheckoutComplete']=1;
                  $event='purchase'; 
                  $eventParams[]='transaction_id: "'.$_SESSION['cart']['orderID'].'"';
                  $eventParams[]='affiliation: "'.gaPrepString($_SESSION['masterPrefs']['gaStore']).'"';
                  $eventParams[]='coupon: "'.$_SESSION['cart']['promoCode']['code'].'"';
                  $eventParams[]='value: '.($_SESSION['cart']['orderTotal']?$_SESSION['cart']['orderTotal']:'0');
                  $eventParams[]='shipping: '.($_SESSION['cart']['shipTotal']?$_SESSION['cart']['shipTotal']:'0');
                  $eventParams[]='tax: '.($_SESSION['cart']['salesTax']?$_SESSION['cart']['salesTax']:'0');
               }
            break;
         } 
         if($page!='estore-cart' && $_SESSION['cart']['promoCode']['code']){$eventParams[]='coupon: "'.$_SESSION['cart']['promoCode']['code'].'"';}
      break;
      case 'complete': 
         if(!$GLOBALS['ga4CheckoutComplete']){ #error_log("triggered live complete"); //if test card was used and transaction was already recorded above, don't continue here - NOTE, transactions that are recorded, even with test data, will also be processed here
            $event='purchase'; 
            $eventParams[]='transaction_id: "'.$oRow['orderID'].'"';
            $eventParams[]='affiliation: "'.gaPrepString($_SESSION['masterPrefs']['gaStore']).'"';
            $eventParams[]='coupon: "'.$oRow['promoCode'].'"';
            $eventParams[]='value: '.($oRow['pmtTotal']?$oRow['pmtTotal']:'0');
            $eventParams[]='shipping: '.($oRow['shipTotal']?$oRow['shipTotal']:'0');
            $eventParams[]='tax: '.($oRow['taxTotal']?$oRow['taxTotal']:'0');
         }
      break;
   }
   
   print gaGenerateDL($event,$eventParams,$gaProds); //output the GA dataLayer

   ## NOTE - THIS IS USED BY GA UNIVERSAL, NOT GA4 - but the gaUpdateDL() function is called in other shipping & billing scripts ##
   if($rt=='checkout'&&($page=='estore-shipping'||$page=='estore-billing')){  ?>
      <script>function gaUpdateDL(rt){}</script>
   <?php }

   $gaObOpen=0; return ob_get_clean();
}




?>