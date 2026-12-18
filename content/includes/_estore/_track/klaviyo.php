<?php #Klaviyo store integration - based on MailChimp eCommerce API integration
//https://developers.klaviyo.com/en/docs/authenticate
//https://developers.klaviyo.com/en/docs/guide-to-syncing-a-custom-catalog-feed-to-klaviyo
//https://github.com/klaviyo/devportal/blob/master/custom_catalog_example.json
//https://developers.klaviyo.com/en/reference/track-post

//https://developers.klaviyo.com/en/v1-2/docs/guide-to-integrating-a-platform-without-a-pre-built-klaviyo-integration#active-on-site-tracking-snippet
//https://developers.klaviyo.com/en/v1-2/docs/track-api-reference
//https://developers.klaviyo.com/en/v1-2/docs/identify-api-reference

############################################################################################################################
## item and cart level javascript tracking assumes the klaviyo js script has been added via the CMS includes editor ##
## <script async type="text/javascript" src="//static.klaviyo.com/onsite/js/klaviyo.js?company_id=<COMPANYID>"></script>
############################################################################################################################
## BASED ON MAILCHIMP ECOMMERCE INTEGRATION SETUP FOR ZUBAZ ##
############################################################################################################################

//gather includes and check for storeTrackRT value if this script is called independently
if(strpos($_SERVER['PHP_SELF'],'klaviyo.php')!==false){
   require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); 
   //check for store track routing - provided by enclosing script, GET variable, or via the $getBase64 array, which is setup in index.php if a base64 encoded GET string is provided
   if(empty($storeTrackRT)){$storeTrackRT=checkSlashes($_GET['rt'],0,0,0,0,1,0);}
   if(!$storeTrackRT && $_SERVER['QUERY_STRING']){ //additional variables may have been tacked on to the bas64 encoded GET string, so remove them here and reset the $getBase64 array
      $storeTrackVars=explode('&',$_SERVER['QUERY_STRING'],2); $getBase64=explode('|',base64_decode($storeTrackVars[0]));
      $storeTrackRT=$getBase64[0];
   }
}

//add klaviyo javascript to site footer for javascript based interactions
$footHTML=($footHTML??"").'<script async type="text/javascript" src="//static.klaviyo.com/onsite/js/klaviyo.js?company_id='.accessData('klaviyoApiPubKey').'"></script>';

//continue here immedlately if $storeTrackRT value has been supplied
if(!empty($storeTrackRT)){estoreDataTrackProcess($storeTrackRT);}

function estoreDataTrackProcess($storeTrackRT,$arg=array()){#error_log('estoreDataTrackProcess, rt: '.$storeTrackRT);
   global $getBase64, $page, $sItem, $sRow, $footHTML;

   $klPubKey=accessData('klaviyoApiPubKey');
   $klPrivKey=accessData('klaviyoApiPrivKey');
   
   $kAlerts=array(); //array to hold any errors to be reported
   $cCart='cart'; //cart SESSION indicator used below
			
	//process according to $storeTrackRT value
	switch($storeTrackRT){
      case 'getOrderItems':
      case 'getOrderItemsCheckout':
      case 'getOrderItemsComplete':
         if(!$arg['items']){return;}
         $cartItems=array('titles'=>array(),'items'=>array(),'cats'=>array());
         foreach($arg['items'] as $itm){
            $iRow=estoreDataTrackProcess('getItemDetails',array('recID'=>$itm['id'])); #errorLogArray($iRow);
            if($iRow['itemCatTitles']){$cartItems['cats']=array_unique(array_merge($cartItems['cats'],$iRow['itemCatTitles']));}
            $cartItems['titles'][]=$iRow['titleNoBr'];
            $cartItems['items'][]='{"ProductName": "'.$iRow['titleNoBr'].'",
            "ProductID": "'.$iRow['itemNum'].'",'.
            ($_SESSION['masterPrefs']['itemUPCs']&&$iRow['itemUPC']?"\n".'"SKU": "'.$iRow['itemUPC'].'",':'').
            ($iRow['itemCatTitles']?"\n".'"ProductCategories": ["'.implode('","',$iRow['itemCatTitles']).'"],':'').'
            "ImageURL": "'.$iRow['itemImgLink'].'",
            "ProductURL": "'.$iRow['itemURL'].'",'.'
            "ItemPrice": '.($itm['onSale']&&$itm['salePrice']?$itm['salePrice']:$itm['price']).',
            "RowTotal": '.$itm['itemTotal'].',
            "Quantity": '.$itm['qty'].'}';
         }
         $ret='"$value": '.$arg['value'].','.
         ($storeTrackRT!='getOrderItems'&&$cartItems['cats']?"\n".'"Categories": ["'.implode('","',$cartItems['cats']).'"],':'').
         ($storeTrackRT!='getOrderItems'?"\n".'"CheckoutURL": "'.siteHostURL().'/estore-cart",':'').'
         "ItemNames": ["'.(implode('","',$cartItems['titles'])).'"],
         "Items": ['.implode(',',$cartItems['items']).']';
         return $ret;
      break;
      case 'getItemDetails':
            //either retrieve item row or use provided item details array
            $row=$arg['recID']?processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".$arg['recID']."'"):$arg;
           
            //get all standard descriptions
            #$prodDescs=array();
            #$res=processDB('query',"SELECT * FROM `_estore_item_descriptions` WHERE `approved`='1'");
            #while($row=processDB('assoc',$res)){$prodDescs['_'.$row['id']]=$row['actionContent'];}
            #$catNames=array();
            #$res=processDB('query',"SELECT * FROM `_categories` WHERE `approved`='1' AND `group`='_estore_items'");
            #while($row=processDB('assoc',$res)){$catNames['_'.$row['id']]=$row['title'];}

            //set a forced single-line title for use below
				$row['titleNoBr']=trim(str_replace("\n"," ",str_replace("\r\n"," ",$row['title'])));
				
				//find main product image
				$row['itemImgLink']="";
				if(($_SESSION['masterPrefs']['separateOverviewImg']||$_SESSION['masterPrefs']['singleImageOnly'])&&$row['myimg_main']){
					$row['itemImgLink']='https://'.$_SERVER['HTTP_HOST'].$row['myimg_main'];
				}elseif(!$_SESSION['masterPrefs']['singleImageOnly']){
					$gallery=unserialize($row['galleryData'],['allowed_classes'=>false]);
					foreach($gallery as $item){if(@$item['image']){$row['itemImgLink']='https://'.$_SERVER['HTTP_HOST'].$item['image'];break;}}
				}
				
				//set base item URL
				$row['itemURL']=prepActionLink($row['id'],$row['action'],"hrefAbs",$row['lookupURL'],"",$row['catURL'],1);
				
				//setup description - ONLY use the standard OR local description - sometimes these can be repetative, so never use both
				$desc=/*$row['descID'] && $prodDescs['_'.$row['descID']]?$prodDescs['_'.$row['descID']]:*/($row['description']?$row['description']:$titleNoBr);
				//convert an description HTML to text only
				$desc=str_replace('<li>'," - ",str_replace('<ul>'," Features:  ",$desc));
				$row['itemDesc']=convertFromHTML($desc,'UTF-8',1,1,1);
				
            $row=checkItemDiscount($row); //check for auto discounts 11-16-23

            //check for single or multiple categories
            $row['itemCatTitles']=array(); #error_log($row['category']);
            if($_SESSION['masterPrefs']['shopCategorized'] && $row['category']){
               $categories=array(); $catIDs=explode('~',$row['category']);
               foreach($catIDs as $catID){
                  $catID=explode('|',$catID);
                  $categories[]=$catID[count($catID)-1];
               } #error_log("SELECT GROUP_CONCAT(`title`) as titles FROM _categories WHERE id IN (".implode(',',$categories).")");
               $catTitles=processDB('queryAssoc',"SELECT GROUP_CONCAT(`title`) as titles FROM _categories WHERE id IN (".implode(',',$categories).")");
               $row['itemCatTitles']=explode(',',$catTitles['titles']);
            }
				#$row['itemCatTitles']=$row['category'] && array_key_exists('_'.$row['category'],$catNames)?array($catNames['_'.$row['category']]):array();
            return $row;
      break;
		case 'catalog':
			## EXAMPLE: http://nosejammer.com/content/includes/_estore/_track/klaviyo.php?rt=catalog ##
			$prodLimit=0; //limit products included in feed - mostly for testing
			//set out of stock level
			$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($row['inventoryHideLevel']?intval($row['inventoryHideLevel']):0);
			//whether or not item option links should go to a page with ONLY the current option, or go the general option page with the current option selected
			$optDirectLink=0; 
			//arrays to hold any product and batch data
			$allProds=array();
			//search through products and compare against existing products
			$res=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1' AND `storeShow`='1' ORDER BY `dispOrder`+0 ASC".($prodLimit?" LIMIT ".$prodLimit:""));
			while($row=processDB('assoc',$res)){
            $row=estoreDataTrackProcess('getItemDetails',$row);
				//update the product array
				$allProds[]=array(
					'id'=>$row['itemNum'],
					'title'=>$row['titleNoBr'],
					'link'=>$row['itemURL'],
					'description'=>$row['itemDesc'],
					'image_link'=>$row['itemImgLink'],
					"price"=>$row['onSale']&&$row['salePrice']?$row['salePrice']:$row['price'],
					"categories"=>$row['itemCatTitles'],
					"inventory_quantity"=>$row['inventory'],
					"inventory_policy"=>1
				);
				## KLAVIYO DOESN'T SEEM TO TRACK ITEM VARIANTS IN ITS PRODUCT LISTS - SO ONLY TOP LEVEL ITEM INFO IS USED ##
				/*
               //process product variant options, and keep track of current variants to compare against existing remote variants
               if($_SESSION['masterPrefs']['itemMultiOptionsNums'] && $row['invType']=='multiple' && $row['invArray']){
                  $itemOpts=unserialize($row['invArray'],['allowed_classes'=>false]);
               }else{
                  $itemOpts=array('sglOptProd'=>array('rID'=>$row['id'],'itemNum'=>$row['itemNum'],'itemUPC'=>'','title'=>$titleNoBr,'inventory'=>$row['inventory'],'price'=>0,'dir'=>''));		
               }
               foreach($itemOpts as $t=>$i){
                  //setup the variant ID and add it to the local prod/variant IDs array
                  $pVarID='var_'.$i['rID']; $allProds['local'][$prodID][]=$pVarID;
                  //determine inventory display based on out of stock level - if not physical or not tracking inventory, simply set to a high number
                  $pInv=$row['itemType']!='physical' || !$_SESSION['masterPrefs']['trackInventory']?10000:($i['inventory']>$outOfStockLevel?($i['inventory']-$outOfStockLevel):0);
                  //determine price
                  $optPrice=$i['dir']=='more'?$row['price']+$i['price']:($i['dir']=='less'?$row['price']-$i['price']:($i['price']?$i['price']:$row['price']));
                  //determine sale price if available
                  if($row['onSale']&&$row['salePrice']){
                     $optSalePrice=$i['dir']=='more'?$row['salePrice']+$i['price']:($i['dir']=='less'?$row['salePrice']-$i['price']:($i['price']?$i['price']:$row['salePrice']));
                  }
                  //be sure the final option price is NOT below zero
                  if($optPrice<0){$optPrice=0;} 
                  if($optSalePrice<0){$optSalePrice=0;}
                  //update MailChimp variant
                  $variant=array(
                     'id'=>$pVarID,
                     //'title'=>$titleNoBr.' - '.$i['title'],
                     'title'=>$i['title'],
                     //'handle'=>$row['lookupURL'], # not sure what this is for
                     //'url'=>str_replace('&','&amp;',$itemURL.(strpos($itemURL,'?')===false?'?':'&').($optDirectLink?'sglop':'selop').'='.urlencode($i['rID']).'&om=CSE:Google-Shopping:'.urlencode($i['itemNum'])),
                     'url'=>$itemURL.($t=='sglOptProd'?'':(strpos($itemURL,'?')===false?'?':'&').($optDirectLink?'sglop':'selop').'='.urlencode($i['rID'])), //add extra URL components for direct link to individual multi-option item options
                     'sku'=>$i['itemNum'],
                     'price'=>($row['onSale']&&$optSalePrice?$optSalePrice:$optPrice),
                     'inventory_quantity'=>$pInv,
                     'image_url'=>$row['itemImgLink']
                  );
                  //if this variant is part of a newly added product, included it in the product add data, otherwise add it to the updates array for existing products
                  if(array_key_exists($prodID,$allProds['add'])){
                     $allProds['add'][$prodID]['variants'][]=$variant;
                  }else{
                     if(!$allProds['update'][$prodID]){$allProds['update'][$prodID]=array();}
                     $allProds['update'][$prodID][$pVarID]=$variant; #error_log('update variant: '.$pVarID);
                  }
               }
            */	
			}
			header("Content-Type: application/json");
			print json_encode($allProds); exit;
			#print 'Product Sync Complete, Total Prods: '.count($allProds['local']).', Adds: '.count($allProds['add']).', Updates: '.count($allProds['update']).', Deletions: '.count($allProds['delete']);
		break;
		case 'savedcart': //check for saved cart data for the provided custID value - if available, and there are NOT currently items in the cart, put these saved items in the cart
		case 'sc': //shorthand version may be passed in querystring
			//SAMPLE URL FROM MAILCHIMP:	http://zubaz.com/cartreturn?c2N8MQ==&mc_cid=f9423f33f6&mc_eid=5a58c5d273
		break;
      case 'itemview': 
         if($sItem && $sRow){#errorLogArray($sRow);
            $row=estoreDataTrackProcess('getItemDetails',$sRow);
            $footHTML.="\n".'<script type="text/javascript">
            var _learnq = _learnq || [];
            var item = {
              "ProductName": "'.$row['titleNoBr'].'",
              "ProductID": "'.$row['itemNum'].'",'.
              ($_SESSION['masterPrefs']['itemUPCs']&&$row['itemUPC']?"\n".'"SKU": "'.$row['itemUPC'].'",':'').
              ($row['itemCatTitles']?"\n".'"Categories": ["'.implode('","',$row['itemCatTitles']).'"],':'').'
              "ImageURL": "'.$row['itemImgLink'].'",
              "URL": "'.$row['itemURL'].'",'.
              ($_SESSION['masterPrefs']['shopBrands'] && $row['brand']?"\n".'"Brand": "'.$row['brand'].'",':'').'
              "Price": '.($row['onSale']&&$row['salePrice']?$row['salePrice']:$row['price']).',
              "CompareAtPrice": '.$row['price'].'
            };
            _learnq.push(["track", "Viewed Product", item]);
            _learnq.push(["trackViewedItem", {
               "Title": item.ProductName,
               "ItemId": item.ProductID,
               "Categories": item.Categories,
               "ImageUrl": item.ImageURL,
               "Url": item.URL,
               "Metadata": {
                 "Brand": item.Brand,
                 "Price": item.Price,
                 "CompareAtPrice": item.CompareAtPrice
               }
             }]);
            </script>';
         }
      break;
      case 'cartadd': #errorLogArray($arg);
         $_SESSION[$cCart]['klCheckoutID']=0; //reset checkout event ID since the cart has changed
         $row=estoreDataTrackProcess('getItemDetails',array('recID'=>$arg['id'])); #errorLogArray($row);
         print '<script type="text/javascript">
         var _learnq = _learnq || [];
         _learnq.push(["track", "Added to Cart", {
         "AddedItemProductName": "'.$row['titleNoBr'].'",
         "AddedItemProductID": "'.$row['itemNum'].'",'.
         ($_SESSION['masterPrefs']['itemUPCs']&&$row['itemUPC']?"\n".'"AddedItemSKU": "'.$row['itemUPC'].'",':'').
         ($row['itemCatTitles']?"\n".'"AddedItemCategories": ["'.implode('","',$row['itemCatTitles']).'"],':'').'
         "AddedItemImageURL": "'.$row['itemImgLink'].'",
         "AddedItemURL": "'.$row['itemURL'].'",'.'
         "AddedItemPrice": '.($arg['onSale']&&$arg['salePrice']?$arg['salePrice']:$arg['price']).',
         "AddedItemQuantity": '.$arg['qty'].','."\n".
         estoreDataTrackProcess('getOrderItems',array('items'=>$_SESSION[$cCart]['items'],'value'=>$_SESSION[$cCart]['cartTotal'])).'
         }]);
         </script>';
      break;
      case 'cartremove': 
		case 'cartupdate': $_SESSION[$cCart]['klCheckoutID']=0; //force Started Checkout reload below
		case 'checkout': //triggered by estore-nav.php - process according to $page value
         if(!$_SESSION[$cCart]['klCheckoutID'] && $page!='estore-complete'){#&&($_SESSION['usract']['eAdd']||$_SESSION[$cCart]['shipping']['email']||$_SESSION[$cCart]['billing']['email'])){#error_log('add started checkout');
            //DO I NEED TO DO SOMETHING WITH THE EMAIL ADDRESS TO CONNECT TO KLAVIYO ACCOUNT?
            $_SESSION[$cCart]['klCheckoutID']=$_SESSION[$cCart]['cartSessID'].'_'.time();
            print '<script type="text/javascript">
            var _learnq = _learnq || [];
            _learnq.push(["track", "Started Checkout", {
            "$event_id": "'.$_SESSION[$cCart]['klCheckoutID'].'",'."\n".
            estoreDataTrackProcess('getOrderItemsCheckout',array('items'=>$_SESSION[$cCart]['items'],'value'=>$_SESSION[$cCart]['cartTotal'])).'
            }]);
            </script>';
         }
      break; 
		case 'orderplaced':
         $ttl='Placed Order'; $arg['orderID']=$_SESSION[$cCart]['orderID']; $kEvtID=$arg['orderID'].'_'.time();
         $kvRes=processDB("query","UPDATE `_estore_transactions` SET `klaviyoEvtID`='".escapeString($kEvtID)."' WHERE `orderID`='".escapeString($arg['orderID'])."' LIMIT 1");//save klaviyo event ID for use in cancel or refund processes
      case 'orderfulfilled': 
         if(!$ttl){$ttl='Fulfilled Order';}
      case 'ordercancelled':
         if(!$ttl){$ttl='Cancelled Order';}
      case 'orderrefunded':
         if(!$ttl){$ttl='Refunded Order';}
         $oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `orderID`='".escapeString($arg['orderID'])."' LIMIT 1");
         $billing=unserialize($oRow['billing'],['allowed_classes'=>false]);
         $shipping=unserialize($oRow['shipping'],['allowed_classes'=>false]);
         $costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
         $items=unserialize($oRow['items'],['allowed_classes'=>false]);
         $stCodes=array_flip(selectLists('','states','','retarray',0));
         $cCodes=selectLists('','countryCodes','','retarray',0); 
         $pstr='{
            "token": "'.$klPubKey.'",
            "event": "'.$ttl.'",
            "customer_properties": {
              "$email": "'.decryptData(accessData('encstr'),$oRow['eAdd']).'",
              "$first_name": "'.$oRow['firstName'].'",
              "$last_name": "'.$oRow['lastName'].'",
              "$phone_number": "'.$billing['phone'].'",
              "$address1": "'.str_replace("\r\n"," ",$billing['address']).'",
              "$address2": "",
              "$city": "'.$billing['city'].'",
              "$zip": "'.$billing['zip'].'",
              "$region": "'.array_search($billing['state'],$stCodes).'",
              "$country": "'.$billing['country'].'"
            },
            "properties": {
              "$event_id": "'.$oRow['klaviyoEvtID'].'",
              "OrderId": "'.$oRow['orderID'].'",'.
              ($oRow['promoCode']?"\n".'"DiscountCode": "'.$oRow['promoCode'].'",':'').
              ($costs['promoDiscount']?"\n".'"DiscountValue": "'.$costs['promoDiscount'].'",':'')."\n".
               #estoreDataTrackProcess('getOrderItemsComplete',array('items'=>$items,'value'=>floatval($costs['cartTotal']-$costs['promoDiscount']))).',
               estoreDataTrackProcess('getOrderItemsComplete',array('items'=>$items,'value'=>$costs['orderTotal'])).',
              "BillingAddress": {
                "FirstName": "'.$billing['firstName'].'",
                "LastName": "'.$billing['lastName'].'",
                "Address1": "'.str_replace("\r\n"," ",$billing['address']).'",
                "Address2": "",
                "City": "'.$billing['city'].'",
                "Region": "'.($billing['state']?array_search($billing['state'],$stCodes):'').'",
                "RegionCode": "'.$billing['state'].'",
                "Country": "'.$billing['country'].'",
                "CountryCode": "'.($billing['country']?array_search($billing['country'],$cCodes):'').'",
                "Zip": "'.$billing['zip'].'",
                "Phone": "'.$billing['phone'].'"
              },
              "ShippingAddress": {
               "FirstName": "'.$shipping['firstName'].'",
               "LastName": "'.$shipping['lastName'].'",
               "Address1": "'.str_replace("\r\n"," ",$shipping['address']).'",
               "Address2": "",
               "City": "'.$shipping['city'].'",
               "Region": "'.($shipping['state']?array_search($shipping['state'],$stCodes):'').'",
               "RegionCode": "'.$shipping['state'].'",
               "Country": "'.$shipping['country'].'",
               "CountryCode": "'.($shipping['country']?array_search($shipping['country'],$cCodes):'').'",
               "Zip": "'.$shipping['zip'].'",
               "Phone": "'.$shipping['phone'].'"
              }
            },
            "time": '.time().'
         }';
         if(estoreDataTrackProcess('postOrderData',array('data'=>$pstr))){
            foreach($items as $itmK => $itm){
               $iRow=estoreDataTrackProcess('getItemDetails',array('recID'=>$itm['id']));
               $pstr='{
                  "token": "'.$klPubKey.'",
                  "event": "Ordered Product",
                  "customer_properties": {
                     "$email": "'.decryptData(accessData('encstr'),$oRow['eAdd']).'",
                     "$first_name": "'.$oRow['firstName'].'",
                     "$last_name": "'.$oRow['lastName'].'"
                  },
                  "properties": {
                     "$event_id": "'.$oRow['klaviyoEvtID'].'_'.$itmK.'",
                     "OrderId": "'.$oRow['orderID'].'",
                     "ProductID": "'.$itm['itemNum'].'",'.
                     ($_SESSION['masterPrefs']['itemUPCs']&&$iRow['itemUPC']?"\n".'"SKU": "'.$iRow['itemUPC'].'",':'').'
                     "ProductName": "'.$iRow['titleNoBr'].'",
                     "Quantity": '.$itm['qty'].',
                     "ProductURL": "'.$iRow['itemURL'].'",
                     "ImageURL": "'.$iRow['itemImgLink'].'",'.
                     ($_SESSION['masterPrefs']['shopBrands'] && $iRow['brand']?"\n".'"Brand": "'.$iRow['brand'].'",':'').
                     ($iRow['itemCatTitles']?"\n".'"Categories": ["'.implode('","',$iRow['itemCatTitles']).'"],':'').'
                     "$value": '.$itm['itemTotal'].'
                  },
                  "time": '.time().'
               }';
               estoreDataTrackProcess('postOrderData',array('data'=>$pstr));
            }
         }
      break;
      case 'postOrderData':
         #error_log('postOrderData: '.$arg['data']);
         $goURL='https://a.klaviyo.com/api/track';
         $ch = curl_init(); // create a new cURL resource
         curl_setopt($ch, CURLOPT_URL, $goURL); // set URL and other appropriate options
         curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: text/html',
            'Content-Type: application/x-www-form-urlencoded'
         ));
         curl_setopt($ch, CURLOPT_POST, 1);
         curl_setopt($ch, CURLOPT_POSTFIELDS, 'data='.$arg['data']);
         curl_setopt($ch, CURLOPT_HEADER, 1);
         curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1); //call data will be returned as a string rather than direct output
         $response = curl_exec($ch); 
         $info = curl_getinfo($ch);
         $err = curl_error($ch);
         #curl_close($ch); // close cURL resource, and free up system resources
         if($err){
            error_log('klaviyo track APL curl error: '.$err.', data: '.$arg['data']);
            return 0;
         }else{
            $actualResponse = (isset($info["header_size"]))?substr($response,$info["header_size"]):""; #error_log('actualresponse: '.$actualResponse);
            return $actualResponse;
         }
      break;
	}
	
	//if admin alerts or prodErrors have been generated, send an admin alert email
	if(count($kAlerts)>0){			
		$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Klaviyo eCommerce ".$storeTrackRT." Errors";
		$GLOBALS['Message']="-------------------\n".$storeTrackRT." Errors:\n-------------------\n\n".implode("\n\n",$kAlerts);
		$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
	}
	
}




?>