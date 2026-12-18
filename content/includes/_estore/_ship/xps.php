<?php //XPS shipping webhook integration - HODAG -> https://xpsshipper.com/restapi/docs/v1-ecommerce/webhooks/
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

$devMode=accessData('XPS_dev_mode');

//route according to active integration method
if(!$xpsMethod=accessData('XPS_method')){die('No integration method specified');}
if($xpsMethod=='api'){
   ############################
   ### API INTEGRATION HERE ###
   ############################
}elseif($xpsMethod=='webhooks'){
   //check webhooks access key
   if(!$devMode){
      if(!$sKey=accessData('XPS_key_'.$xpsMethod)){die('No key found');}
      if(!$keyCk = $_SERVER['HTTP_X_RSIS_KEY']){die('No key sent');}
      if($keyCk!=$sKey){die('Incorrect access key');}
   }
   //reset variables
   $siteHost=siteHostURL();
   $admAlerts="";
   $retData="";
   //set processing route based on provided data - default to "list" (no request data will be sent)
   $rt='list'; $oID="";
   #if($_GET['rt']){$rt=alphaNumOnly($_GET['rt']);}
   #$oID=intval($_REQUEST['orderId']);
   #if($oID=alphaNumOnly($_GET['orderId'],'-',1,1)){$rt='order';}
   #elseif($oID=alphaNumOnly($_POST['orderId'],'-',1,1)){$rt='update';}
   if($oID=intval($_GET['orderId'])){$rt='order';}
   elseif($oID=intval($_POST['orderId'])){$rt='update';}

   #error_log('XPS URL called: '.$_SERVER['REQUEST_URI'].', qstring: '.$_SERVER['QUERY_STRING']);
   #error_log('XPS rt: '.$rt.', orderID: '.$oID);
   #if($rt=='update'){ob_start();print_r($_POST);$tmp=ob_get_clean();error_log('XPS POST: '.$tmp);}

   //process according to route
   switch($rt){
      case 'list':
      case 'order':
         $orders=array();
         if($rt=='list'){$orders['orders']=array();}
         $q="SELECT * FROM `_estore_transactions` WHERE ".($oID?"`id`='".$oID."' LIMIT 1":"`deleted`!='1' AND `shipOrder`='1' AND `shipDate`='' AND (`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='nocharge')".
         ((accessData('estoreSetup','canadaShipping')||accessData('estoreSetup','globalShipping')) && accessData('estoreSetup','canadaSeparateProcessing')?" AND shipping NOT LIKE '%s:6:\"Canada\";%'":"")." ORDER BY `submitDate` ASC"); //10-6-23 HODAG - keep Canada processing separate if requested
         $res=processDB('query',$q);
         while($row=processDB('assoc',$res)){
            //unpack the shipping data
            $shipping=$row['shipping']?unserialize($row['shipping'],['allowed_classes'=>false]):array(); 
            $shipping=array_merge(array('name'=>$shipping['firstName'].' '.$shipping['lastName']),$shipping); unset($shipping['firstName']); unset($shipping['lastName']); //combine names for display
            $shipAddress=explode("\r\n",$shipping['address']);
           //update destination countries - THIS MUST BE 2 DIGIT COUNTRY CODE - if not US, then lookup the 2 digit country code
            $shipCountry=$shipping['country'];
            if(!@$shipCountry || $shipCountry=="United States" || $shipCountry=="USA" || $shipCountry=="US"){$shipCountry="US";}
            else{$cCodes=selectLists('','countryCodes','','retarray',0); $shipCountry=array_search($shipCountry,$cCodes);}
            //unpack the billing data
            $billing=$row['billing']?unserialize($row['billing'],['allowed_classes'=>false]):array(); 
            $billing=array_merge(array('name'=>$billing['firstName'].' '.$billing['lastName']),$billing); unset($billing['firstName']); unset($billing['lastName']); //combine names for display
            $billAddress=explode("\r\n",$billing['address']);
            //update destination countries - THIS MUST BE 2 DIGIT COUNTRY CODE - if not US, then lookup the 2 digit country code
            $billCountry=$billing['country'];
            if(!@$billCountry || $billCountry=="United States" || $billCountry=="USA" || $billCountry=="US"){$billCountry="US";}
            else{$cCodes=selectLists('','countryCodes','','retarray',0); $billCountry=array_search($billCountry,$cCodes);}
           
            //gather and unserialize relevant information for this order
            $costs=$row['costs']?unserialize($row['costs'],['allowed_classes'=>false]):array(); //unpack the costs data
            $items=$row['items']?unserialize($row['items'],['allowed_classes'=>false]):array(); //unpack the item data
            
            //setup items array
            $sendItems=array();
            foreach($items as $item){
               $sendItems[]=array(
                  "productId"=>$item['id'],
                  "sku"=>$item['itemNum'],
                  "title"=>html_entity_decode($item['title'],ENT_COMPAT,'UTF-8'), //need to convert html entities here? &trade; conversion question
                  #"title"=>str_replace('&trade;','™',$item['title']), //need to convert html entities here? &trade; conversion question
                  "price"=>$item['itemFinalTotal'], #all price related values stored per item: itemTotal itemFinalTotal price onSale salePrice
                  "quantity"=>$item['qty'],
                  "weight"=>$item['weight'],
                  "imgUrl"=>$siteHost.$item['myimg_main']
               );
            }
            //setup order array data
            $order=array(
               "orderId"=>$row['id'],
               #"status"=>"pending",
               #"dueByDate"=>"2015-11-30",
               "orderNumber"=>$row['orderID'],
               "orderDate"=>$row['submitDate'],
               "receiver"=>array(
                   "name"=>$shipping['name'],
                   "address1"=>$shipAddress[0],
                   "address2"=>$shipAddress[1],
                   "city"=>$shipping['city'],
                   "state"=>$shipping['state'],
                   "zip"=>$shipping['zip'],
                   "country"=>$shipCountry,
                   "phone"=>($shipping['phone']?$shipping['phone']:$billing['phone'])#,
                   #"email"=>decryptData(accessData('encstr'),$row['eAdd'])
               ),
               "shippingService"=>$costs['shipSelect'],
               "shipping_total"=>$costs['shipTotal'],
               "weightUnit"=>"lb",
               "items"=>$sendItems
            );
            if($rt=='list'){$orders['orders'][]=$order;}
            else{$orders['order']=$order;}
         }
         //finally return json order data
         $retData=json_encode($orders,JSON_UNESCAPED_SLASHES);
        #ob_start();print_r($orders);$tmp=ob_get_clean();error_log('orders: '.$tmp);
      break;
      case 'update': //$oID is set above
         $ckVars=array('orderId','carrier','trackingNumbers'); $reqVars=array();
         foreach($ckVars as $key){$reqVars[$key]=checkSlashes($_REQUEST[$key],0,0,0,0,1,0);}
         if($row=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `id`='".$oID."' LIMIT 1")){
            //update shipping address in order to match address actually used for shipment
            if(@$_POST['receiver'] && @$_POST['receiver']['name']){ #error_log('XPS shipping info received');
               $shipData=unserialize($row['shipping'],['allowed_classes'=>false]); $shipUpdate=0;
               foreach($shipData as $k => $v){
                  $ck=$k=='address'?'address1':$k;
                  if($_POST['receiver'][$ck]){$shipData[$k]=$_POST['receiver'][$ck];$shipUpdate=1;/*error_log('XPS ship item found, trigger update');*/}
               }
               if($shipUpdate){
                  #ob_start();print_r($shipData);$tmp=ob_get_clean();error_log('XPS update shipping data to : '.$tmp); error_log("XPS - UPDATE `_estore_transactions` SET `shipping`='".escapeString(serialize($shipData))."' WHERE `id`='".$oID."' LIMIT 1");
                  processDB('query',"UPDATE `_estore_transactions` SET `shipping`='".escapeString(serialize($shipData))."' WHERE `id`='".$oID."' LIMIT 1");
               }
            }
            //prep new shipping values to be updated
            $reqVars['shippedEmail']=$row['shipDate']?'no':'yes'; //DONT send shipping confirmation email if this item is already marked as shipped
            $trackNums=explode(',',$reqVars['trackingNumbers']);
            $reqVars['shipTracking']=$trackNums[0]; //only use first tracking number returned
            $reqVars['shipCarrier']=strtoupper($reqVars['carrier']);
            $processRes=updateOrderStatus('orderShipped','',$row['id'],'_estore_transactions',array('shipDate'=>($row['shipDate']?$row['shipDate']:time())));
            if($processRes[0]!='success'){$admAlerts.='Order ID '.$row['orderID'].' (record ID: '.$row['id'].') - shipping status update failed'."\n";}
            elseif($row["pmtStatus"]=='auth'){ #print $rID.' pmtStatus=auth, process payment<br />'; //if shipping update succeeded, check to see if payment should also be captured/processed
               $processRes=updateOrderStatus('paymentUpdate','process',$row['id'],'_estore_transactions',array());
               if($processRes[0]!='success'){$admAlerts.='Order ID '.$row['orderID'].' (record ID: '.$row['id'].') - shipping updated, but unable to complete payment'."\n";}
            }
         }
         /* SAMPLE POSTED DATA
         orderId=12345
         &carrier=ups
         &trackingNumbers=AAAA,BBBB,CCCC
         &items[0][id]=1234
         &items[0][quantity]=2
         &items[1][id]=4321
         &items[1][quantity]=1
         &receiver[company]=Rocksolid+Internet
         &receiver[name]=Al+Borland
         &receiver[address1]=1880+FooBar+Dr
         &receiver[address2]=
         &receiver[city]=La+Cucaracha
         &receiver[state]=California
         &receiver[zip]=91711
         &receiver[country]=US
         &receiver[phone]=8888881234
         &receiver[email]=foo@bar.com
         */
      break;
   }
}

//send an alert if the sync failed for some reason
if($admAlerts){#print ' SEND ALERT EMAIL, alerts='.$alerts;
	$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Order Sync Error - ".date("n/j/y g:ia");
	$GLOBALS['Message']="The ".$_SERVER['HTTP_HOST']." order sync program has failed with the following error:\n\n".$admAlerts;
   $mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
   http_response_code(304); //this header means "Not Modified" - returned instead of 200 for success
}else{
   header('Content-Type: application/json');
   print $retData;
}


?>