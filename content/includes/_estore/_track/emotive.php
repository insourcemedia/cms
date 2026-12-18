<?php #emotive order tracking setup for Nose Jammer 7-26-21 / based on MailChimp tracking set up for zubaz.com
# https://emotive.zendesk.com/hc/en-us/articles/1500005054421-Emotive-Open-API-Integration-Instructions-Orders-
# https://intercom.help/emotiveai/en/articles/4399819-api-instructions-for-custom-sites

############################################################################################################################
/*
BE SURE TO ADD emotiveRefID AND emotiveOrderID CELLS TO _estore_transactions TABLE
*/
############################################################################################################################
	
//gather includes and check for storeTrackRT value if this script is called independently
if(strpos($_SERVER['PHP_SELF'],'emotive.php')!==false){
   require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
   //check for store track routing - provided by enclosing script, GET variable, or via the $getBase64 array, which is setup in index.php if a base64 encoded GET string is provided
   if(!$storeTrackRT){@$storeTrackRT=checkSlashes($_GET['rt'],0,0,0,0,1,0);}
   if(!$storeTrackRT && $_SERVER['QUERY_STRING']){ //additional variables may have been tacked on to the bas64 encoded GET string, so remove them here and reset the $getBase64 array
      $storeTrackVars=explode('&',$_SERVER['QUERY_STRING'],2); $getBase64=explode('|',base64_decode($storeTrackVars[0]));
      $storeTrackRT=$getBase64[0];
   }
}

//continue here immedlately if $storeTrackRT value has been supplied
if($storeTrackRT){estoreDataTrackProcess($storeTrackRT);}

function estoreDataTrackProcess($storeTrackRT,$arg=array()){
   global $getBase64;

   //set emotive API key if available and active
   $emotiveKey=$_SESSION['masterPrefs']['emotiveActive']=='yes'&&$_SESSION['masterPrefs']['emotiveKey']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['emotiveKey']):"";
   if(!$emotiveKey){return;}

	$mcAlerts=array(); //array to hold any errors to be reported
	$cCart='cart'; //cart SESSION indicator used below
				
	//process according to $storeTrackRT value
	switch($storeTrackRT){
		case 'storedelete': break;
		case 'storesetup': break;
		case 'prodsync': break;
		case 'savedcart': //check for saved cart data for the provided custID value - if available, and there are NOT currently items in the cart, put these saved items in the cart
		case 'sc': break; //shorthand version may be passed in querystring
		case 'itemview': break;
      case 'cartadd': break;
      case 'cartremove': break;
		case 'cartupdate': break;
		case 'checkout': break; //triggered by estore-nav.php - process according to $page value
		case 'orderplaced': #error_log('orderplaced');
			//NOTE - tblID and mcUserID should be available, having been setup during cart updates above
			if($_SESSION[$cCart]['items'] && count($_SESSION[$cCart]['items'])>0){ #print '<pre>';print_r($_SESSION[$cCart]);print '</pre>'; exit;
				//create cart item lines array for mailchimp use
				$cartLines=array();
				foreach($_SESSION[$cCart]['items'] as $itmKey => $itemVals){
					$itm=array(
						'product'=>array('title'=>$itemVals['title'],'sku'=>$itemVals['itemNum']),
						'price'=>$itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price'],
						'quantity'=>$itemVals['qty']#,
						#'collection'=>array('title'=>'','id'=>''),
						#'notes'=>"",
						#'extra_data'=>array()
					);
					if($itemVals['itmOpt']){
						$itm['variant']=array('title'=>$itemVals['itmOpt'],'id'=>$itemVals['itmOptNum']?$itemVals['itmOptNum']:($itemVals['itmOptID']?$itemVals['itmOptID']:$itemVals['id'].'_'.$itemVals['itmOpt']));
					}
					$cartLines[]=$itm;
				}
				//shipping country must be 2 digit contry code
				$shipCountry=$_SESSION[$cCart]['shipping']['country'];
				if(!$shipCountry || $shipCountry=="United States" || $shipCountry=="USA" || $shipCountry=="US"){$shipCountry="US";}
				else{$cCodes=selectLists('','countryCodes','','retarray',0); $shipCountry=array_search($shipCountry,$cCodes);}
				//split address on line-break if it exists
				$addr=explode("\n",$_SESSION[$cCart]['shipping']['address'],2);
				//setup order values array
				$orderVals=array(
					"customer"=>array(
						"id"=>'cID_'.($_SESSION[$cCart]['orderID']?$_SESSION[$cCart]['orderID']:'na'),
						"first_name"=>$_SESSION[$cCart]['billing']['firstName']?$_SESSION[$cCart]['billing']['firstName']:$_SESSION[$cCart]['shipping']['firstName'], 
						"last_name"=>$_SESSION[$cCart]['billing']['lastName']?$_SESSION[$cCart]['billing']['lastName']:$_SESSION[$cCart]['shipping']['lastName'], 
						"phone"=>$_SESSION[$cCart]['billing']['phone']?$_SESSION[$cCart]['billing']['phone']:$_SESSION[$cCart]['shipping']['phone'],
						"email"=>decryptData(accessData('encstr'),$_SESSION[$cCart]['billing']['email']?$_SESSION[$cCart]['billing']['email']:$_SESSION[$cCart]['shipping']['email'])#,
						#"notes"=>"",
						#"extra_data"=>array()
					),
					"shipping_address"=>array(
						"state_code"=>$_SESSION[$cCart]['shipping']['state'],
						"name"=>$_SESSION[$cCart]['shipping']['firstName'].' '.$_SESSION[$cCart]['shipping']['lastName'],
						"zip"=>$_SESSION[$cCart]['shipping']['zip'],
						"city"=>$_SESSION[$cCart]['shipping']['city'],
						"address1"=>trim($addr[0]),
						"address2"=>trim($addr[1]),
						"country_code"=>strtolower($shipCountry),
						"notes"=>$_SESSION[$cCart]['shipping']['comments']?$_SESSION[$cCart]['shipping']['comments']:""#,
						#"extra_data"=>array()
					),
					"discount_codes"=>$_SESSION[$cCart]['promoCode']['code']?$_SESSION[$cCart]['promoCode']['code']:"",
					"total_price"=>$_SESSION[$cCart]['orderTotal'],
					"currency"=>"USD",
					"order_id"=>$_SESSION[$cCart]['orderID']?$_SESSION[$cCart]['orderID']:'noID',
					"order_date"=>date("Y-m-d\TH:i:s",time()),#"2020-02-02T10:10:10", 
					#"cart_id"=>
					#"is_subscribed_order"=> false,
					#"email_opt_in"=> false,
					#"text_opt_in"=> false,
					#"notes"=>"",
					#"extra_data"=>array(),
					#"customer_tags": ["Test Customer", "New Tag"],
					"line_items" => $cartLines
				);
				#"tax_total" => $_SESSION[$cCart]['salesTax'],
				#"shipping_total" => $_SESSION[$cCart]['shipTotal'],\
				#print '<pre>'.json_encode($orderVals, JSON_PRETTY_PRINT).'</pre>';exit;
				$jsonSend=json_encode($orderVals); #error_log('json send: '.$jsonSend);

				$emURL='https://api.emotiveapp.co/ecommerce/v1/orders/';
				$emHead = array(
					"Content-Type: application/json",
					"Authorization: Token ".$emotiveKey
				); #errorLogArray($emHead);
				$ch = curl_init($emURL);
				curl_setopt($ch, CURLOPT_URL, $emURL);
				curl_setopt($ch, CURLOPT_HTTPHEADER, $emHead);
				curl_setopt($ch, CURLOPT_POST, 1);
				curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonSend);
				curl_setopt($ch, CURLOPT_HEADER, 1);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
				curl_setopt($ch, CURLOPT_TIMEOUT, 60); 
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);  
				curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);  
				$response = curl_exec($ch); #error_log('full response: '.$response);
				$info = curl_getinfo($ch);
				#curl_close($ch); 
				//check returned status code
				$retStatus=$info['http_code']?intval($info['http_code']):0; #error_log('returned http status code: '.$info['http_code']);
				if($retStatus<200||$retStatus>210){
					$mcAlerts[]='Emotive transfer failed, returned status code: '.$info['http_code'].' for Order ID: '.$_SESSION[$cCart]['orderID']; 
				}
				//check returned JSON data
				$actualResponse = (isset($info["header_size"]))?substr($response,$info["header_size"]):""; #error_log('response without headers: '.$actualResponse);
				@$jsonData = json_decode($actualResponse,1); if(!$jsonData){$jsonData=array();} #error_log('returned json: ');errorLogArray($jsonData);
				if(!$jsonData){
					$mcAlerts[]='Emotive transfer failed, no response JSON data provided for Order ID: '.$_SESSION[$cCart]['orderID'];
				}
				//if any alert was thrown, also check to see if additional details are available and exit
				if($mcAlerts){
					if($jsonData['status']['code']){$mcAlerts[]='JSON Code: '.$jsonData['status']['code'];}
					if($jsonData['status']['description']){$mcAlerts[]='JSON description: '.$jsonData['status']['description'];}
					if($jsonData['status']['message']){$mcAlerts[]='JSON Message: '.$jsonData['status']['message'];}
					if($jsonData['status']['detail']){$mcAlerts[]='JSON Error Detail: '.$jsonData['status']['detail'];}
					#if($jsonData['status']['errors']&&is_array($jsonData['status']['errors'])){$mcAlerts[]='JSON Errors: '.var_dump($jsonData['status']['errors']);}
					#if($jsonData['status']['warnings']&&is_array($jsonData['status']['warnings'])){$mcAlerts[]='JSON Warnings: '.var_dump($jsonData['status']['warnings']);}
					break; //dont proceed to DB update
				}
				//update orders database
				$emRefID=$jsonData['reference_id'];
				$emOrdID=$jsonData['order_id'];
				$emotiveRes=processDB("query","UPDATE `_estore_transactions` SET `emotiveRefID`='".escapeString($emRefID)."', `emotiveOrderID`='".escapeString($emOrdID)."' WHERE `orderID`='".escapeString($_SESSION[$cCart]['orderID'])."' LIMIT 1");
				if(!$emotiveRes){$mcAlerts[]="Emotive post API send _estore_transactions table update failed, Order ID: ".$_SESSION[$cCart]['orderID'].', emotive reference ID: '.$emRefID.', emotive Order ID: '.$emOrdID;}
			} //close cart items check
		break;
	}
	
	//if error alerts have been generated, send an admin alert email
	if(count($mcAlerts)>0){	#error_log('alerts generated: '); errorLogArray($mcAlerts);	
		$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Emotive eCommerce ".$storeTrackRT." Errors";
		$GLOBALS['Message']="-------------------\n".$storeTrackRT." Errors:\n-------------------\n\n".implode("\n\n",$mcAlerts); #error_log('send that mail');
		#$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
	}
	
}

?>