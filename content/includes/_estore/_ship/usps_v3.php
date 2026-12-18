<?php //USPS API integration v3 - 7-11-25
#https://developers.usps.com/getting-started
#https://github.com/USPS/api-examples -- integration examples
#https://developers.usps.com/Oauth -- oAuth setup
#https://developers.usps.com/addressesv3 -- address validation
#https://developers.usps.com/domesticpricesv3 -- domestic prices
#https://developers.usps.com/internationalpricesv3 -- international prices
 
function uspsEndpoint($ret=""){
   $pfx='https://apis'.(!empty(accessData("USPS_sandbox"))?'-tem':'').'.usps.com';
   switch($ret){
      case 'oauthtoken': return array('url'=>$pfx.'/oauth2/v3/token','auth'=>0,'get'=>0); break;
      case 'oauthrevoke': return array('url'=>$pfx.'/oauth2/v3/revoke','auth'=>0,'get'=>0); break;
      case 'validate': return array('url'=>$pfx.'/addresses/v3/address','auth'=>1,'get'=>1); break;
      case 'domestic': return array('url'=>$pfx.'/prices/v3/base-rates/search','auth'=>1,'get'=>0); break;
      case 'international':  return array('url'=>$pfx.'/international-prices/v3/base-rates/search','auth'=>1,'get'=>0); break;
      default: return array(); break;
   }
}

function uspsCurlCall($call="",$data=array()){
   $urlData=uspsEndpoint($call);
   if(empty($urlData)){return array('error'=>'No endpoint specified');}
   $url=$urlData['url'].(!empty($data) && !empty($urlData['get'])?'?'.http_build_query($data):'');
   $headers=array('Accept: application/json');
   if(empty($urlData['get'])){$headers[]='Content-Type: application/json';}
   #else{$headers[]='Content-Type: application/x-www-form-urlencoded';}
   //make sure an oauth bearer token is available if required
   if(!empty($urlData['auth'])){
      $oCK=uspsGetToken();
      if(!empty($oCK['error'])){return $oCk;}
      else{$headers[]='Authorization: Bearer '.$_SESSION['uspsAccessToken']['token'];}
   }
   //make the curl call
   $ch = curl_init();
   curl_setopt($ch, CURLOPT_URL, $url);
   curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
   if(!empty($data) && empty($urlData['get'])){curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));}
   curl_setopt($ch, CURLOPT_HEADER, 0);
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1); #error_log('uspsCurlCall, url: '.$url.', headers:');errorLogArray($headers);errorLogArray($data);
   $ret = curl_exec($ch); #error_log('ret: '.$ret);
   #curl_close($ch);
   $ret=json_decode($ret,1); #errorLogArray($ret); //include 1 parameter to return an assoc array rather than an object
   if(empty($ret)||!empty($ret['error'])){$ret=array('error'=>$ret['error']['message']??'Unable to retrieve requested information');} 
   return $ret;
}

function uspsGetToken(){
   //used previously retrieved token if available and valid
   if(empty($_SESSION['uspsAccessToken']) || $_SESSION['uspsAccessToken']['expires']<=time()){ #error_log('generate new token');
      $data=array(
         "client_id"=>accessData('USPS_key'),
         "client_secret"=>accessData('USPS_secret'),
         "grant_type"=>"client_credentials"
      );
      $ret=uspsCurlCall('oauthtoken',$data); 
      if(!empty($ret['error'])){return $ret;} //return the error if needed
      else{$_SESSION['uspsAccessToken']=array('token'=>$ret['access_token'],'expires'=>time()+intval($ret['expires_in'])-60);} //shorten the saved expiration time by 60 seconds just to be safe
   } #errorLogArray($_SESSION['uspsAccessToken']);
   return $_SESSION['uspsAccessToken']??array('error'=>'no access token available'); //if still here, return the current token
}

function uspsClearToken(){
   $data=array("token"=>$_SESSION['uspsAccessToken']['token']);
   $ret=uspsCurlCall('oauthrevoke',$data); 
   unset($_SESSION['uspsAccessToken']);
}


function uspsAddressVerify($addrVals=array()){ //9-13-22 added for Moore - US ADDRESSES ONLY
   if(strlen(trim($addrVals['zip']))>5){
         $addrVals['zip']=substr(trim($addrVals['zip']),0,5);
         $addrVals['zip4']=substr(trim($addrVals['zip']),5);
         if(substr($addrVals['zip4'],0,1)=='-'){$addrVals['zip4']=substr($addrVals['zip4'],1);}//remove dash
   }
   if(strlen(trim($addrVals['state']))>2){
         $stList=array_flip(selectLists('','state','','retarray'));
         $addrVals['state']=$stList[trim($addrVals['state'])];
   }
   $dCk=array(
      'streetAddress'=>trim($addrVals['address']??""),
      'secondaryAddress'=>trim($addrVals['address2']??""),
      'city'=>trim($addrVals['city']??""),
      'state'=>trim($addrVals['state']??""),
      'ZIPCode'=>trim($addrVals['zip']??""),
      'ZIPPlus4'=>trim($addrVals['zip4']??"")
   );
   $data=array(); //ONLY populate the address array with keys that have available corresponding values - OTHERWISE THE API CHOKES
   foreach($dCk as $dk => $dv){
      if(!empty($dv)){$data[$dk]=$dv;}
   }
   return uspsCurlCall("validate",$data);
}

class USPS {

   var $service = "";
   var $dest_zip;
   var $orig_zip;
   var $pounds;
   var $ounces;
   var $container = "";
   var $machinable = 1;
   var $country = "US";
   var $height;
   var $width;
   var $length;

   function setService($service) {
      $this->service = $service;
   }
   
   function setDestZip($sending_zip) { //Must be 5 digit zip (No extension)
      $this->dest_zip = substr(strval($sending_zip),0,5);
   }

   function setOrigZip($orig_zip) {
      $this->orig_zip = substr(strval($orig_zip),0,5);
   }

   function setWeight($pounds, $ounces=0) { //Must weight less than 70 lbs.
      $this->pounds = $pounds;
      $this->ounces = $ounces;
   }

   function setContainer($cont) {
      $this->container = $cont;
   }

   function setLength($length) {
      $this->length = $length;
   }

   function setWidth($width) {
      $this->width = $width;
   }

   function setHeight($height) {
      $this->height = $height;
   }

   function setMachinable($mach) {
      $this->machinable = $mach;
   }
   
   function setCountry($country) {
      $this->country = $country;
   }
   
   function getRates() { 
      #https://developers.usps.com/domesticpricesv3#tag/Resources/operation/post-base-rates-search
      #https://pe.usps.com/BusinessMail101/Index?ViewName=ClassesOfMail
      $data=array(
         "originZIPCode"=>$this->orig_zip,
         "weight"=>(ceil($this->pounds + ($this->ounces/16))),
         "length"=>$this->length,
         "width"=>$this->width,
         "height"=>$this->height,
         "mailClass"=>$this->service,
         "processingCategory"=>!empty($this->machinable)?"MACHINABLE":"NONSTANDARD", //default to machineable for now - NOT SURE THIS IS BEST, are most packages machineable?
         "destinationEntryFacilityType"=>"NONE",
         "priceType"=>!empty($_SESSION['masterPrefs']['USPS_pricetype'])?strtoupper($_SESSION['masterPrefs']['USPS_pricetype']):"RETAIL"
      );
      if($this->country=="US"){ 
         $apiCall='domestic';
         $data["destinationZIPCode"]=$this->dest_zip;
         $data["rateIndicator"]=!empty($this->container)?$this->container:"DR"; //DR for dimensional rectangular, or could try BA for basic
      }else{ //https://developers.usps.com/internationalpricesv3#tag/Resources/operation/get-international-base-rates-search
         $apiCall='international';
         $data["foreignPostalCode"]=$this->dest_zip;
         $data["destinationCountryCode"]=$this->country;
         $data["rateIndicator"]="SP"; //LE: Single piece parcel, SP: single piece
      }
      //execute API call
      return uspsCurlCall($apiCall,$data);
   }
}

?>