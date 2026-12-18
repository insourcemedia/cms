<?php //Canada Post API integration - 10-18-23 HODAG
#https://www.canadapost-postescanada.ca/info/mc/business/productsservices/developers/services/onestepshipping/default.jsf
#https://www.canadapost-postescanada.ca/info/mc/business/productsservices/developers/services/shippingmanifest/default.jsf -- contact shipping label
#https://www.canadapost-postescanada.ca/info/mc/business/productsservices/developers/services/onestepshipping/createshipment.jsf
#https://www.canadapost-postescanada.ca/info/mc/business/productsservices/developers/services/rating/getrates/default.jsf

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

$rt=$rt?$rt:alphaNumOnly($_GET['rt']);
if(!$rt){print 'Error: no routing provided';exit;}

switch($rt){
   case 'customer':
      $service_url='https://'.(accessData('caPost_sandbox')?'ct.':'').'soa-gw.canadapost.ca/rs/customer/'.accessData('caPost_acct');#print  $service_url;
      $xml=caCurlCall($rt,$service_url,'',array('Content-Type: application/vnd.cpc.customer+xml', 'Accept: application/vnd.cpc.customer+xml')); #errorLogArray($xml);
      print_r($xml);
   break;
   case 'rates':
      $cpRates=array();
      $service_url='https://'.(accessData('caPost_sandbox')?'ct.':'').'soa-gw.canadapost.ca/rs/ship/price';
      $xmlRequest = '<?xml version="1.0" encoding="UTF-8"?>
      <mailing-scenario xmlns="http://www.canadapost.ca/ws/ship/rate-v4">
        <customer-number>'.accessData('caPost_acct').'</customer-number>
        <parcel-characteristics>
          <weight>'.$pkg->kg.'</weight>
        </parcel-characteristics>
        <origin-postal-code>'.strtoupper(str_replace(' ','',$_SESSION['masterPrefs']['caShipPostal'])).'</origin-postal-code>
        <destination>'.($dstCountryCode=='CA'?'
          <domestic>
            <postal-code>'.strtoupper(str_replace(' ','',$dstZip)).'</postal-code>
          </domestic>'
          :($dstCountryCode=='US'?
          '<united-states>
          <zip-code>'.strtoupper(str_replace(' ','',$dstZip)).'</zip-code>
          </united-states>'
          :'<international>
          <country-code>'.$dstCountryCode.'</country-code>
          <postal-code>'.str_replace(' ','',$dstZip).'</postal-code>
          </international>')).'
        </destination>
      </mailing-scenario>'; #error_log($xmlRequest);
      $xml=caCurlCall($rt,$service_url,$xmlRequest,array('Content-Type: application/vnd.cpc.ship.rate-v4+xml', 'Accept: application/vnd.cpc.ship.rate-v4+xml')); #errorLogArray($xml);
      if($xml->{'price-quotes'}->{'price-quote'}){
         $cadExchange=floatval($_SESSION['masterPrefs']['cadExchangeRate'])?floatval($_SESSION['masterPrefs']['cadExchangeRate']):1;
         foreach($xml->{'price-quotes'}->{'price-quote'} as $quote){
            $service=strval($quote->{'service-code'});
            $name=strval($quote->{'service-name'});
            $priceCAD=floatval($quote->{'price-details'}->{'due'}); #error_log('service: '.$service.', name: '.$name.', price: '.$price);
            $priceUSD=round($priceCAD/$cadExchange,2);
            $cpRates[$service]=array('name'=>$name,'priceUSD'=>$priceUSD,'priceCAD'=>$priceCAD,'dispCode'=>'CP_'.str_replace('.','',$service));
         } #errorLogArray($cpRates);
      } //$cpRates will be used by the enclosing estore-shippingCalc.php script
   break;
   case 'label': #https://ct.soa-gw.canadapost.ca/rs/0009510816/0009510816/shipment
      $contract=accessData('caPost_contract')?1:0; 
      $rID=$rID?$rID:intval($_GET['rID']);
      if(!$rID){print 'Error: no order ID provided';exit;}
      $oRow=processDB("queryAssoc","SELECT * FROM `_estore_transactions` WHERE `id`='".$rID."' LIMIT 1");
      if(!$oRow['shipLabel']){ #error_log("generate new"); //generate a new label if needed
         if(!$ship=unserialize($oRow['shipping'],['allowed_classes'=>false])){print 'Error: No shipping address available for this order';exit;}
         $cCodes=selectLists('','countryCodes','','retarray',0); 
         $shipCountry=strlen($ship['country'])>2?array_search($ship['country'],$cCodes):$ship['country'];
         $items=unserialize($oRow['items'],['allowed_classes'=>false]); $weightLBS=0;
         foreach($items as $item){
            $weightLBS+=(floatval($item['weight'])?floatval($item['weight']):.1)*intval($item['qty']?$item['qty']:1); //force some weight value per item and at least a quantity of one
         }
         if($_SESSION['masterPrefs']['weightUnits']=='oz'){$weightLBS=$weightLBS/16;} //if system weight is ounces, convert the ounce value to pounds
         $weightKG=round($weightLBS/2.205,2); //convert pounds to kilograms - NOTE we do NOT include any admin specified extra weight here - only used for rating
         $costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
         $svc='DOM.RP';
         if(stripos($costs['shipSelect'],'Expedited')!==false){$svc='DOM.EP';}
         elseif(stripos($costs['shipSelect'],'Xpress')!==false){$svc='DOM.XP';}
         elseif(stripos($costs['shipSelect'],'Priority')!==false){$svc='DOM.PC';}
         $service_url='https://'.(accessData('caPost_sandbox')?'ct.':'').'soa-gw.canadapost.ca/rs/'.accessData('caPost_acct').'/'.($contract?accessData('caPost_acct').'/':'nc').'shipment';
         #print $service_url; 
         $xmlRequest = '<?xml version="1.0" encoding="UTF-8"?>
         '.($contract?'<shipment xmlns="http://www.canadapost.ca/ws/shipment-v8">':'<non-contract-shipment xmlns="http://www.canadapost.ca/ws/ncshipment-v4">').'
            '.($contract?'<group-id>'.date("Y-m-d",time()).'</group-id><customer-request-id>'.$oRow['orderID'].'</customer-request-id>'/*<v8:transmit-shipment>true</v8:transmit-shipment>*/:'').'
            <requested-shipping-point>'.trim(str_replace(' ','',$_SESSION['masterPrefs']['caShipPostal'])).'</requested-shipping-point>
            <delivery-spec>
               <service-code>'.$svc.'</service-code>
               <sender>
                  <company>'.trim($_SESSION['masterPrefs']['caShipCompany']).'</company>
                  <contact-phone>'.trim($_SESSION['masterPrefs']['caShipPhone']).'</contact-phone>
                  <address-details>
                     <address-line-1>'.trim($_SESSION['masterPrefs']['caShipAddress']).'</address-line-1>
                     <city>'.trim($_SESSION['masterPrefs']['caShipCity']).'</city>
                     <prov-state>'.trim($_SESSION['masterPrefs']['caShipProvince']).'</prov-state>
                     '.($contract?'<country-code>CA</country-code>':'').'
                     <postal-zip-code>'.strtoupper(str_replace(' ','',$_SESSION['masterPrefs']['caShipPostal'])).'</postal-zip-code>
                  </address-details>
               </sender>
               <destination>
                  <name>'.convertFromHTML($ship['firstName'].' '.$ship['lastName']).'</name>
                  <address-details>
                     <address-line-1>'.convertFromHTML($ship['address']).'</address-line-1>
                     <city>'.convertFromHTML($ship['city']).'</city>
                     <prov-state>'.$ship['state'].'</prov-state>
                     <country-code>'.$shipCountry.'</country-code>
                     <postal-zip-code>'.strtoupper(str_replace(' ','',$ship['zip'])).'</postal-zip-code>
                  </address-details>
               </destination>
               <parcel-characteristics>
                  <weight>'.$weightKG.'</weight>
                  <dimensions>
                     <length>1</length>
                     <width>1</width>
                     <height>1</height>
                  </dimensions>
               </parcel-characteristics>
               <preferences>
                  <show-packing-instructions>true</show-packing-instructions>
               </preferences>'.
               ($contract?'<settlement-info>
               <contract-id>'.accessData('caPost_contract').'</contract-id>
               <intended-method-of-payment>Account</intended-method-of-payment>
               </settlement-info>':'').'
            </delivery-spec>
         '.($contract?'</shipment>':'</non-contract-shipment>');
         #print $xmlRequest; exit;
         $contentType=$contract?'application/vnd.cpc.shipment-v8+xml':'application/vnd.cpc.ncshipment-v4+xml';
         $xml=caCurlCall($rt,$service_url,$xmlRequest,array('Content-Type: '.$contentType, 'Accept: '.$contentType));
         #print '<pre>';print_r($xml);print '</pre>';exit;
         $shipID=""; $shipTrack=""; $shipLabel="";
         if($xml->{($contract?'':'non-contract-').'shipment-info'}){	
            $shipment = $xml->{($contract?'':'non-contract-').'shipment-info'}->children('http://www.canadapost.ca/ws/'.($contract?'shipment-v8':'ncshipment-v4')); 
            if($shipment->{'shipment-id'}){
               $shipID=$shipment->{'shipment-id'};
               $shipTrack=$shipment->{'tracking-pin'};
               foreach($shipment->{'links'}->{'link'} as $link){ 
                  if($link->attributes()->{'rel'}=='label'){$shipLabel=$link->attributes()->{'href'};}
               }
            }
         }
         if(!$shipID||!$shipTrack||!$shipLabel){
            #print '<pre>';print_r($xml);print'</pre>';exit;
            print 'Error: Label could not be generated<br /><br />';
            print_r($xml);exit;
         }
         if(!$pRes=processDB("query","UPDATE `_estore_transactions` SET `shipID`='".escapeString($shipID)."',`shipCarrier`='Canada Post',`shipTracking`='".escapeString($shipTrack)."',`shipLabel`='".escapeString($shipLabel)."' WHERE `id`='".$rID."' LIMIT 1")){
            print 'Error: Unable to update order with shipping label'; exit;
         }
         $oRow['shipLabel']=$shipLabel; //add the shipping label into the original order row array for use below
      } //close check for existing shipping label
      $pdfContent=caCurlCall($rt,$oRow['shipLabel'],'pdf',array('Accept:application/pdf', 'Accept-Language:en-CA')); $pdfInline=1;
      #header("Content-Length: ".$fileSize);
      header("Content-type: application/".($pdfInline?'pdf':'octet-stream'));
      header("Content-Disposition: ".($pdfInline?'inline':'attachment')."; filename=shipping-label-".$oRow['orderID'].".pdf");
      print $pdfContent; exit;
   break;
}

function caCurlCall($rt,$service_url,$request,$header){
   $curl = curl_init($service_url); // Create REST Request
   curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
   curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
   curl_setopt($curl, CURLOPT_CAINFO, $_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/_ship/canada-post.pem'); // Signer Certificate in PEM format
   curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
   curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
   curl_setopt($curl, CURLOPT_USERPWD, accessData('caPost_user').':'.accessData('caPost_pswd'));
   curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
   if($request!='pdf' && $request){
      curl_setopt($curl, CURLOPT_POST, true);
      curl_setopt($curl, CURLOPT_POSTFIELDS, $request);
   }
   $curl_response = curl_exec($curl); // Execute REST Request
   if(curl_errno($curl)){echo 'Curl call failed, error: ' . curl_error($curl); exit;}
   #echo 'HTTP Response Status: ' . curl_getinfo($curl,CURLINFO_HTTP_CODE) . "\n";
   $contentType =  curl_getinfo($curl,CURLINFO_CONTENT_TYPE); 
   #curl_close($curl);
   if($request=='pdf'){
      if(strpos($contentType,'application/pdf')===false){print 'Error: PDF was not returned from the server';exit;}
      return $curl_response;
   }else{
      libxml_use_internal_errors(true);
      $xml = simplexml_load_string('<root>' . preg_replace('/<\?xml.*\?>/','',$curl_response) . '</root>');
      if(!$xml){
         echo 'Failed loading XML' . "\n". $curl_response . "\n";
         foreach(libxml_get_errors() as $error) {echo "\t" . $error->message;} exit;
      }
      return $xml;
   }
}


?>