<?php //USPS API integration - updated 9-13-22 with address verification for Moore sties
#https://www.usps.com/business/web-tools-apis/rate-calculator-api.htm
#https://www.usps.com/business/web-tools-apis/general-api-developer-guide.htm
 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/xmlparser.php");

function uspsCurlCall($str){
    $ch = curl_init();
    // set URL and other appropriate options
    curl_setopt($ch, CURLOPT_URL, $str);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

    // grab URL and pass it to the browser
    $ats = curl_exec($ch);
    
    // close curl resource, and free up system resources
    #curl_close($ch);
    $xmlParser = new xmlparse();
    $array = $xmlParser->GetXMLTree($ats); #errorLogArray($array);
    
    return $array;
}

class USPS {

    var $server = "";
    var $user = "";
    var $pass = "";
    var $service = "";
    var $dest_zip;
    var $orig_zip;
    var $pounds;
    var $ounces;
    var $container = "";
    var $size = "REGULAR";
    var $machinable = "True";
    var $country = "USA";
	var $height;
	var $width;
	var $length;
    
    function setServer($server) {
        $this->server = $server;
    }

    function setUserName($user) {
        $this->user = $user;
    }

    function setPass($pass) {
        $this->pass = $pass;
    }

    function setService($service) {
        $this->service = $service;
    }
    
    function setDestZip($sending_zip) {
        /* Must be 5 digit zip (No extension) */
        $this->dest_zip = $sending_zip;
    }

    function setOrigZip($orig_zip) {
        $this->orig_zip = $orig_zip;
    }

    function setWeight($pounds, $ounces=0) {
        /* Must weight less than 70 lbs. */
        $this->pounds = $pounds;
        $this->ounces = $ounces;
    }

    function setContainer($cont) {
        $this->container = $cont;
    }

    function setSize($size) {
        $this->size = $size;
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
        /* Required for Parcel Post only, set to True or False */
        $this->machinable = $mach;
    }
    
    function setCountry($country) {
        $this->country = $country;
    }

    function addressVerify($addrVals=array()){ //9-13-22 added for Moore - US ADDRESSES ONLY
        if(strlen(trim($addrVals['zip']))>5){
            $addrVals['zip']=substr(trim($addrVals['zip']),0,5);
            $addrVals['zip4']=substr(trim($addrVals['zip']),5);
            if(substr($addrVals['zip4'],0,1)=='-'){$addrVals['zip4']=substr($addrVals['zip4'],1);}//remove dash
        }
        if(strlen(trim($addrVals['state']))>2){
            $stLst=array_flip(selectLists('','state','','retarray'));
            $addrVals['state']=$stList[trim($addrVals['state'])];
        }
        $str = $this->server. "?API=Verify&XML=<AddressValidateRequest%20USERID=\"";
        $str .= $this->user ."\"%20PASSWORD=\"" . $this->pass . "\"><Revision/><Address%20ID=\"1\">"; //NOTE - the password field is NOT VALIDATED - it is for backward compatibility only
        $str .= "<Address1>" . urlencode(trim($addrVals['address2'])) . "</Address1>"; //apt, suite, etc - optional - use address2 value from checkout
        $str .= "<Address2>" . urlencode(trim($addrVals['address'])) . "</Address2>"; //primary address - required - used address value from checkout
        $str .= "<City>" . urlencode(trim($addrVals['city'])) . "</City>";
        $str .= "<State>" . urlencode(trim($addrVals['state'])) . "</State>";
        $str .= "<Zip5>" . urlencode(trim($addrVals['zip'])) . "</Zip5><Zip4>" . urlencode(trim($addrVals['zip4'])) . "</Zip4>";
        $str .= "</Address></AddressValidateRequest>"; #error_log($str);

        //execute API call
        $array=uspsCurlCall($str); #errorLogArray($array); error_log($array['ERROR'][0]['DESCRIPTION'][0]['VALUE']);
		
		//reset error
		$this->error=""; $this->addr=array();

      if(!empty($array['ERROR'])){
         $error = new USPSerror();
         $error->number = $array['ERROR'][0]['NUMBER'][0]['VALUE'];
         $error->source = $array['ERROR'][0]['SOURCE'][0]['VALUE'];
         $error->description = $array['ERROR'][0]['DESCRIPTION'][0]['VALUE'];
         $this->error = $error;
      }elseif(!empty($array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ERROR'])){
         $error = new USPSerror();
         $error->number = $array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ERROR'][0]['NUMBER'][0]['VALUE'];
         $error->source = $array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ERROR'][0]['SOURCE'][0]['VALUE'];
         $error->description = $array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ERROR'][0]['DESCRIPTION'][0]['VALUE'];
         $this->error = $error;
      }else{
         $this->addr=array(
            'address'=>$array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ADDRESS2'][0]['VALUE'],
            'address2'=>$array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ADDRESS1'][0]['VALUE'],
            'city'=>$array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['CITY'][0]['VALUE'],
            'state'=>$array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['STATE'][0]['VALUE'],
            'zip'=>$array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ZIP5'][0]['VALUE'].($array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ZIP4'][0]['VALUE']?'-'.$array['ADDRESSVALIDATERESPONSE'][0]['ADDRESS'][0]['ZIP4'][0]['VALUE']:'')
         );
      }

        //return resulting object
        return $this;
    }
    
    function getRates() {
        if($this->country=="USA"){
            //retrieve US rates - may need to urlencode xml portion
            $zip5=substr($this->dest_zip,0,5); #error_log('zip5: '. $zip5);
            $str = $this->server. "?API=RateV4&XML=<RateV4Request%20USERID=\"";
            $str .= $this->user . "\"%20PASSWORD=\"" . $this->pass . "\"><Revision/><Package%20ID=\"1\">"; //NOTE - the password field is NOT VALIDATED - it is for backward compatibility only
			   $str .= "<Service>" . urlencode($this->service) . "</Service>";
			   $str .= "<ZipOrigination>" . $this->orig_zip . "</ZipOrigination>";
            $str .= "<ZipDestination>" . $zip5/*$this->dest_zip*/ . "</ZipDestination>";
            $str .= "<Pounds>" . $this->pounds . "</Pounds><Ounces>" . $this->ounces . "</Ounces>";
			   $str .= ($this->container?("<Container>".urlencode($this->container)."</Container>"):"<Container/>");
            #$str .= "<Container>".($this->container?(urlencode($this->container)):"VARIABLE")."</Container>";
            $str .= "<Size>" . $this->size . "</Size>";
            if($this->length){$str .= "<Length>" . $this->length . "</Length>";}
            if($this->width){$str .= "<Width>" . $this->width . "</Width>";}
            if($this->height){$str .= "<Height>" . $this->height . "</Height>";}
            if($this->machinable){$str .= "<Machinable>" . $this->machinable . "</Machinable>";}
			   $str .= "</Package></RateV4Request>";
        }else{
			   //retrieve international rates
            $str = $this->server. "?API=IntlRateV2&XML=<IntlRateV2Request%20USERID=\"";
            $str .= $this->user . "\"%20PASSWORD=\"" . $this->pass . "\"><Revision>2</Revision><Package%20ID=\"1\">";
			   $str .= "<Pounds>" . $this->pounds . "</Pounds><Ounces>" . $this->ounces . "</Ounces>";
            $str .= "<MailType>Package</MailType><ValueOfContents/>";
            $str .= "<Country>".urlencode($this->country)."</Country>";
            $str .= $this->container?"<Container>".urlencode($this->container)."</Container>":"<Container/>";
            $str .= "<Size>" . $this->size . "</Size>";
            $str .= '<Width/><Length/><Height/><Girth/>';
            $str .= '<OriginZip>'.$this->orig_zip.'</OriginZip>';
            #$str .= '<AcceptanceDateTime/>';
            #$str .= '<DestinationPostalCode>'.$this->dest_zip.'</DestinationPostalCode>';
         	#if($this->machinable){$str .= "<Machinable>" . $this->machinable . "</Machinable>";} #NOTE - SETTING THIS PARAMETER SEEMS TO CAUSE AN ERROR TO BE RETURNED SAYING THE WIDTH IS NOT DEFINED
            $str .= "</Package></IntlRateV2Request>";
        }

        //execute API call
        $array=uspsCurlCall($str);
		
		//reset list and error
		$this->error=""; $this->list=array();
		
		//parse returned values
        if(!empty($array['ERROR'])) { // If it is error
            $error = new USPSerror();
            $error->number = $array['ERROR'][0]['NUMBER'][0]['VALUE'];
            $error->source = $array['ERROR'][0]['SOURCE'][0]['VALUE'];
            $error->description = $array['ERROR'][0]['DESCRIPTION'][0]['VALUE'];
            $error->helpcontext = $array['ERROR'][0]['HELPCONTEXT'][0]['VALUE'];
            $error->helpfile = $array['ERROR'][0]['HELPFILE'][0]['VALUE'];
            $this->error = $error;
        } else if(!empty($array['RATEV4RESPONSE'][0]['PACKAGE'][0]['ERROR'])) {
            $error = new USPSerror();
            $error->number = $array['RATEV4RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['NUMBER'][0]['VALUE'];
            $error->source = $array['RATEV4RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['SOURCE'][0]['VALUE'];
            $error->description = $array['RATEV4RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['DESCRIPTION'][0]['VALUE'];
            $error->helpcontext = $array['RATEV4RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['HELPCONTEXT'][0]['VALUE'];
            $error->helpfile = $array['RATEV4RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['HELPFILE'][0]['VALUE'];
            $this->error = $error;        
        } else if(!empty($array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['ERROR'])){ //if it is international shipping error
            $error = new USPSerror($array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['ERROR']);
            $error->number = $array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['NUMBER'][0]['VALUE'];
            $error->source = $array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['SOURCE'][0]['VALUE'];
            $error->description = $array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['DESCRIPTION'][0]['VALUE'];
            $error->helpcontext = $array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['HELPCONTEXT'][0]['VALUE'];
            $error->helpfile = $array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['ERROR'][0]['HELPFILE'][0]['VALUE'];
            $this->error = $error;
        } else if(!empty($array['RATEV4RESPONSE'])){ // if everything OK
            //print_r($array['RATEV4RESPONSE']);
            $this->zone = $array['RATEV4RESPONSE'][0]['PACKAGE'][0]['ZONE'][0]['VALUE'];
            foreach ($array['RATEV4RESPONSE'][0]['PACKAGE'][0]['POSTAGE'] as $value){
                $price = new USPSprice();
                $price->id = $value['ATTRIBUTES']['CLASSID'];
                $price->svcdescription = $value['MAILSERVICE'][0]['VALUE'];
                $price->rate = @$value['COMMERCIALRATE'][0]['VALUE']?$value['COMMERCIALRATE'][0]['VALUE']:$value['RATE'][0]['VALUE'];
                $this->list[] = $price;
				#error_log($price->svcdescription);
            }
        } else if(!empty($array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['SERVICE'])) { // if it is international shipping and it is OK
            foreach($array['INTLRATEV2RESPONSE'][0]['PACKAGE'][0]['SERVICE'] as $value) {
				#ob_start(); print_r($value); $tmp=ob_get_clean(); error_log($tmp);
			 	$price = new USPSintPrice();
                $price->id = $value['ATTRIBUTES']['ID'];
                $price->pounds = $value['POUNDS'][0]['VALUE'];
                $price->ounces = $value['OUNCES'][0]['VALUE'];
                $price->mailtype = $value['MAILTYPE'][0]['VALUE'];
                $price->country = $value['COUNTRY'][0]['VALUE'];
                $price->rate = $value['POSTAGE'][0]['VALUE'];
                $price->svccommitments = $value['SVCCOMMITMENTS'][0]['VALUE'];
                $price->svcdescription = $value['SVCDESCRIPTION'][0]['VALUE'];
                $price->maxdimensions = $value['MAXDIMENSIONS'][0]['VALUE'];
                $price->maxweight = $value['MAXWEIGHT'][0]['VALUE'];
                $this->list[] = $price;
				#error_log($price->id.', '.$price->pounds.', '.$price->ounces.', '.$price->mailtype.', '.$price->country.', '.$price->rate.', '.$price->svccommitments.', '.$price->svcdescription.', '.$price->maxdimensions.', '.$price->maxweight);
			}
        
        }
		//return resulting object
        return $this;
    }
}

class USPSerror{
    var $number;
    var $source;
    var $description;
    var $helpcontext;
    var $helpfile;
}

class USPSprice{
	var $id;
    var $svcdescription;
    var $rate;
}

class USPSintPrice{
    var $id;
    var $svcdescription;
    var $rate;
} 

?>