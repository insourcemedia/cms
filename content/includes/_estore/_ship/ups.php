<?php

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/xmlparser.php");

class UPS {
    var $AccessLicenseNumber;  
    var $UserId;  
    var $Password;
    var $shipperNumber;
	var $error;
	var $freight;
	
	var $srcName;
	var $srcAddr;
	var $srcCity;
	var $srcState;
	var $srcZip;
	var $srcCountry;
	
	var $dstName;
	var $dstAddr;
	var $dstCity;
	var $dstState;
	var $dstZip;
	var $dstCountry;

    function setCredentials($access,$user,$pass,$shipper,$freightAccess,$freightShipper) {
		$this->AccessLicenseNumber = $access;
		$this->UserID = $user;
		$this->Password = $pass;	
		$this->shipperNumber = $shipper;
		$this->freightAccessLicenseNumber = $freightAccess;
		$this->freightShipperNumber = $freightShipper;
    }
    
    function setServer($server) {
        $this->server = $server;
    }
	
	function setSource($country="",$zip="",$state="",$city="",$addr="",$name="") {
		$this->srcCountry = $country;
		$this->srcZip = $zip;
		$this->srcState = $state;
		$this->srcCity = $city;
		$this->srcAddr = str_replace('&','&amp;',$addr);
		$this->srcName = str_replace('&','&amp;',$name);
	}
	
	function setDest($country="",$zip="",$state="",$city="",$addr="",$name="") {
		$this->dstCountry = $country;
		$this->dstZip = $zip;
		$this->dstState = $state;
		$this->dstCity = $city;
		$this->dstAddr = str_replace('&','&amp;',$addr);
		$this->dstName = str_replace('&','&amp;',$name);
	}
	
	//function to setup and execute the curl calls and return received data arrays
	function curlCall($data,$dest){
		#error_log('REQUEST: '.$data);
		$ch = curl_init($dest=='freight'?accessData("UPS_freight_URL"):$this->server.$dest);  
		curl_setopt($ch, CURLOPT_HEADER, 1);  
		curl_setopt($ch,CURLOPT_POST,1);  
		curl_setopt($ch,CURLOPT_TIMEOUT, 60);  
		curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);  
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);  
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);  
		curl_setopt($ch,CURLOPT_POSTFIELDS,$data);  
		//execute the curl call and recieve the response
		$res = curl_exec($ch);
		#error_log($res);
		$ats = strstr($res, '<'); //discard opening reply string information
		#error_log('RESPONSE: '.$ats);
		#if($dest=='XAV'){error_log($ats);} // THIS LINE IS FOR DEBUG PURPOSES ONLY-IT WILL SHOW IN HTML COMMENTS  
		#if($dest=='Rate'){file_put_contents($_SERVER['DOCUMENT_ROOT'].'/_uploads/tmp.txt',$res);}
		#curl_close($ch); //close curl resource, and free up system resources
		$xmlParser = new xmlparse(); //create an xml parser object
		$array = $xmlParser->GetXMLTree($ats); //read response XML into an array
		#$xmlParser->printa($array);exit;
		return $array; //return the XML generated array
	}
	
    function getRates($shipPkgs,$service='all',$overrideAddrVerify=0) {
		global $cCart;
		//reset variable values
		$rateClass=@$_SESSION['masterPrefs']['UPS_rateClass']?$_SESSION['masterPrefs']['UPS_rateClass']:'04'; #determines quoted pricing -> 01=WHOLESALE, 03=OCCASIONAL, 04=RETAIL
		$verifyShipAddr=@$_SESSION['masterPrefs']['verifyShipAddr']=='yes'&&!$overrideAddrVerify?1:0; #determines whether or not to verify the ship-to address ($overrideAddrVerify may be sent if address was already verified earlier
		$commercialRecip=0; #quoted prices may depend on recipient type being either commercial or residential - this value is controlled by the address validation mechanism below
		$this->error=""; 
		$this->list=array();
		$credString="<?xml version=\"1.0\"?>  
		<AccessRequest xml:lang=\"en-US\">  
			<AccessLicenseNumber>$this->AccessLicenseNumber</AccessLicenseNumber>  
			<UserId>$this->UserID</UserId>  
			<Password>$this->Password</Password>  
		</AccessRequest>";
		
		//check credentials
		if(!$this->AccessLicenseNumber){$this->error='UPS rate request credentials unavailable';}
		
		//process to address validation if requested and no error has been thrown (for US addresses only)
		if($verifyShipAddr && $this->dstCountry=='US' && !$this->error){
			$data=$credString."<?xml version=\"1.0\" ?>
			<AddressValidationRequest xml:lang=\"en-US\">
				<Request>
					<TransactionReference>
						<CustomerContext>InSource Rate Request</CustomerContext> 
						<XpciVersion>1.0001</XpciVersion>
					</TransactionReference>
					<RequestAction>XAV</RequestAction>
					<RequestOption>3</RequestOption>
				</Request>
				<MaximumListSize>3</MaximumListSize>
				<AddressKeyFormat>";
					if($this->dstName){$data.="<ConsigneeName>".$this->dstName."</ConsigneeName>";}
					#$data.="<BuildingName>Some Place</BuildingName>";
					if($this->dstAddr){
						$dstAddrLines=explode("\r\n",$this->dstAddr);
						foreach($dstAddrLines as $dstAddrLine){
							$data.="<AddressLine>".$dstAddrLine."</AddressLine>";
						}
					}
					#<AddressLine>P.O. Box 400</AddressLine>
					#<AddressLine>Main Office</AddressLine>
					if($this->dstCity){$data.="<PoliticalDivision2>".$this->dstCity."</PoliticalDivision2>";}
					if($this->dstState){$data.="<PoliticalDivision1>".$this->dstState."</PoliticalDivision1>";}
					if($this->dstZip){$data.="<PostcodePrimaryLow>".$this->dstZip."</PostcodePrimaryLow>";}
					if($this->dstCountry){$data.="<CountryCode>".$this->dstCountry."</CountryCode>";}
				$data.="</AddressKeyFormat>
			</AddressValidationRequest>";
			
			//send the data to UPS and receive the parsed response array
			$array=$this->curlCall($data,'XAV');
			
			//parse returned values
			if(!empty($array['ADDRESSVALIDATIONRESPONSE'][0]['RESPONSE'][0]['ERROR'])){ //report the returned error
				$error = new UPSerror();
				$error->severity = $array['ADDRESSVALIDATIONRESPONSE'][0]['RESPONSE'][0]['ERROR'][0]['ERRORSEVERITY'][0]['VALUE'];
				$error->code = $array['ADDRESSVALIDATIONRESPONSE'][0]['RESPONSE'][0]['ERROR'][0]['ERRORCODE'][0]['VALUE'];
				$error->description = $array['ADDRESSVALIDATIONRESPONSE'][0]['RESPONSE'][0]['ERROR'][0]['ERRORDESCRIPTION'][0]['VALUE'];
				$this->error = $error;
			}elseif(@$array['ADDRESSVALIDATIONRESPONSE'][0]['RESPONSE'][0]['RESPONSESTATUSDESCRIPTION'][0]['VALUE']!='Success'){ //if not success, generate an error
				$error = new UPSerror();
				$error->severity = 'Hard';
				$error->code = '0';
				$error->description = 'Unable to validate address: '.$array['ADDRESSVALIDATIONRESPONSE'][0]['RESPONSE'][0]['RESPONSESTATUSDESCRIPTION'][0]['VALUE'];
				$this->error = $error;
			}elseif(@$array['ADDRESSVALIDATIONRESPONSE'][0]['NOCANDIDATESINDICATOR']){ //bad address
				$error = new UPSerror();
				$error->severity = 'Hard';
				$error->code = '0';
				$error->description = 'Please enter a complete and valid shipping address.';
				$this->error = $error;
			}elseif(@$array['ADDRESSVALIDATIONRESPONSE'][0]['VALIDADDRESSINDICATOR'] && (@$array['ADDRESSVALIDATIONRESPONSE'][0]['ADDRESSKEYFORMAT'][0]['POLITICALDIVISION1'][0]['VALUE']!=$this->dstState)){
				//if the address validated, but there is a mismatch between the returned state and the state in the cart, alert the user
				$error = new UPSerror();
				$error->severity = 'Hard';
				$error->code = '0';
				$error->description = 'The zip code you\'ve entered does not match the selected state.';
				$this->error = $error;
			}elseif(@$array['ADDRESSVALIDATIONRESPONSE'][0]['VALIDADDRESSINDICATOR']||@$array['ADDRESSVALIDATIONRESPONSE'][0]['AMBIGUOUSADDRESSINDICATOR']){//allow both validated and ambiguous addresses to proceed
				#error_log('validated'); //if this address was specifically validated as commercial, set the commercial recipent flag to 1
				if($array['ADDRESSVALIDATIONRESPONSE'][0]['ADDRESSCLASSIFICATION'][0]['DESCRIPTION'][0]['VALUE']=='Commercial'){$commercialRecip=1;/*error_log('business');*/}
			}
		}
		
		//proceed to get rates if no error has been thrown
		if(!$this->error){
			//route for either package or freight rating
			if($this->freight==1){
				#error_log($this->freightShipperNumber);
				#error_log($this->freightAccessLicenseNumber);
				//get freight rating
				$data="<?xml version=\"1.0\" encoding=\"UTF-8\" ?>
				<env:Envelope xmlns:auth=\"http://www.ups.com/schema/xpci/1.0/auth\"
				xmlns:upss=\"http://www.ups.com/XMLSchema/XOLTWS/UPSS/v1.0\"
				xmlns:env=\"http://schemas.xmlsoap.org/soap/envelope/\"
				xmlns:xsd=\"http://www.w3.org/2001/XMLSchema\"
				xmlns:common=\"http://www.ups.com/XMLSchema/XOLTWS/Common/v1.0\"
				xmlns:frt=\"http://www.ups.com/XMLSchema/XOLTWS/FreightRate/v1.0\"
				xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\"
				xmlns:wsf=\"http://www.ups.com/schema/wsf\">
					<env:Header>
						<upss:UPSSecurity>
							<upss:UsernameToken>
								<upss:Username>$this->UserID</upss:Username>
								<upss:Password>$this->Password</upss:Password>
							</upss:UsernameToken>
							<upss:ServiceAccessToken>
								<upss:AccessLicenseNumber>$this->freightAccessLicenseNumber</upss:AccessLicenseNumber>
							</upss:ServiceAccessToken>
						</upss:UPSSecurity>
					</env:Header>
					<env:Body>  
						<frt:FreightRateRequest>  
							<common:Request>  
								<common:TransactionReference>  
									<common:CustomerContext>InSource Freight Rate Request</common:CustomerContext>
								</common:TransactionReference>  
								<common:RequestOption>1</common:RequestOption> <!--ground--> 
								<!--<frt:RequestOption>2</frt:RequestOption>--> <!--air - THIS REQUIRES PACKAGE DIMENSIONS - SO SKIP FOR NOW -->
							</common:Request> 
							<frt:ShipFrom>  
								<frt:Address>  
									<frt:PostalCode>$this->srcZip</frt:PostalCode>  
									<frt:CountryCode>$this->srcCountry</frt:CountryCode>  
								</frt:Address>  
							</frt:ShipFrom>
							<frt:ShipTo>  
								<frt:Address>  
									<frt:PostalCode>$this->dstZip</frt:PostalCode>  
									<frt:CountryCode>$this->dstCountry</frt:CountryCode>
								</frt:Address>  
							</frt:ShipTo>  
							<frt:PaymentInformation>
								<frt:Payer>
									<frt:Name>$this->srcName</frt:Name>
									<frt:Address>
										<frt:AddressLine>$this->srcAddr</frt:AddressLine>
										<frt:City>$this->srcCity</frt:City>
										<frt:StateProvinceCode>$this->srcState</frt:StateProvinceCode>
										<frt:PostalCode>$this->srcZip</frt:PostalCode>
										<frt:CountryCode>$this->srcCountry</frt:CountryCode>
									</frt:Address>
									<frt:ShipperNumber>$this->freightShipperNumber</frt:ShipperNumber>
								</frt:Payer>
								<frt:ShipmentBillingOption>
									<frt:Code>".accessData('freightBillingCode')."</frt:Code>
								</frt:ShipmentBillingOption>
							</frt:PaymentInformation>
							<frt:Service>  
								<frt:Code>".accessData('freightServiceCode')."</frt:Code>
							</frt:Service>
							<frt:HandlingUnitOne>
								<frt:Quantity>1</frt:Quantity>
								<frt:Type>
									<frt:Code>".accessData('freightHandlingTypeCode')."</frt:Code>
								</frt:Type>
							</frt:HandlingUnitOne>";
						foreach($shipPkgs as $pkg){
							$data.="
							<frt:Commodity>
								<frt:Description>".$pkg->title."</frt:Description>";
							if($pkg->lbsOnly){
								$data.="
								<frt:Weight><!--Required if ShipmentTotalWeight is not provided-->
									<frt:Value>".round($pkg->lbsOnly,1)."</frt:Value>
									<frt:UnitOfMeasurement>  
										<frt:Code>LBS</frt:Code>  
									</frt:UnitOfMeasurement>
								</frt:Weight>";
							}
							if($pkg->length && $pkg->width && $pkg->height){
								$data.="
								<frt:Dimensions>  
									<frt:UnitOfMeasurement>  
										<frt:Code>IN</frt:Code>  
									</frt:UnitOfMeasurement>  
									<frt:Length>$pkg->length</frt:Length>  
									<frt:Width>$pkg->width</frt:Width>  
									<frt:Height>$pkg->height</frt:Height>  
								</frt:Dimensions>";
							}
							$data.="
								<frt:NumberOfPieces>1</frt:NumberOfPieces>
								<frt:PackagingType>
									<frt:Code>".accessData('freightPackagingType')."</frt:Code>
								</frt:PackagingType>
								<frt:FreightClass>".accessData('freightClass')."</frt:FreightClass>";
							if(accessData('freightNMFCPrimeCode') && accessData('freightNMFCSubCode')){
								$data.="
								<frt:NMFCCommodity>
									<frt:PrimeCode>".accessData('freightNMFCCommodityPrimeCode')."</frt:PrimeCode>
									<frt:SubCode>".accessData('freightNMFCCommoditySubCode')."</frt:SubCode>
								</frt:NMFCCommodity>";
							}
							$data.="
							</frt:Commodity>";
						}	
						$data.="  
						</frt:FreightRateRequest>
					</env:Body>
				</env:Envelope>";  
				
				//send the data to UPS and receive the parsed response array
				$array=$this->curlCall($data,'freight');
				
				#print serialize($array); exit;
				//parse returned values - if query was not successful, get alert messages to show
				if(@$array["SOAPENV:ENVELOPE"][0]['SOAPENV:BODY'][0]['SOAPENV:FAULT'][0]){ //access fault
					$this->error = new UPSerror();
					$this->error->severity= '';
					$this->error->code = $array["SOAPENV:ENVELOPE"][0]['SOAPENV:BODY'][0]['SOAPENV:FAULT'][0]['DETAIL'][0]['ERR:ERRORS'][0]['ERR:ERRORDETAIL'][0]['ERR:PRIMARYERRORCODE'][0]['ERR:CODE'][0]['VALUE'];
					$this->error->description = 'Freight Error: '.$array["SOAPENV:ENVELOPE"][0]['SOAPENV:BODY'][0]['SOAPENV:FAULT'][0]['DETAIL'][0]['ERR:ERRORS'][0]['ERR:ERRORDETAIL'][0]['ERR:PRIMARYERRORCODE'][0]['ERR:DESCRIPTION'][0]['VALUE'];
					if($this->error->description == 'Freight Error: Invalid Access License number'){
						$this->error->description='Please Note: Freight shipment pricing is currently unavailable.<br />If you cannot pick up your order, 
						please contact <a href="mailto:'.$_SESSION['masterPrefs']['adminEmail'].'">'.$_SESSION['masterPrefs']['adminEmail'].'</a>
						<br />and we will gladly make other arrangements.';
					}
				}elseif($array["SOAPENV:ENVELOPE"][0]['SOAPENV:BODY'][0]['FREIGHTRATE:FREIGHTRATERESPONSE'][0]['COMMON:RESPONSE'][0]['COMMON:RESPONSESTATUS'][0]['COMMON:CODE'][0]['VALUE']!=1){ //query success
					foreach ($array["SOAPENV:ENVELOPE"][0]['SOAPENV:BODY'][0]['FREIGHTRATE:FREIGHTRATERESPONSE'][0]['COMMON:RESPONSE'][0]['COMMON:ALERT'] as $value){
						if(!$this->error){$this->error = new UPSerror();}
						$this->error->severity .= '';
						$this->error->code .= ($this->error->code?',':'').$value['COMMON:CODE'][0]['VALUE'];
						$this->error->description .= ($this->error->description?'<br />':'').$value['COMMON:DESCRIPTION'][0]['VALUE'];
					}
				}else{
					//if success, return the total freight shipment cost - NOTE we are ONLY getting ONE rate at this time
					$price = new UPSprice();
					$price->code = $array["SOAPENV:ENVELOPE"][0]['SOAPENV:BODY'][0]['FREIGHTRATE:FREIGHTRATERESPONSE'][0]['FREIGHTRATE:SERVICE'][0]['FREIGHTRATE:CODE'][0]['VALUE'];
					$price->rate = $array["SOAPENV:ENVELOPE"][0]['SOAPENV:BODY'][0]['FREIGHTRATE:FREIGHTRATERESPONSE'][0]['FREIGHTRATE:TOTALSHIPMENTCHARGE'][0]['FREIGHTRATE:MONETARYVALUE'][0]['VALUE'];
					$this->list[] = $price;
				}
			}else{
				//get packaging rating
				$data=$credString."<?xml version=\"1.0\"?>  
				<RatingServiceSelectionRequest xml:lang=\"en-US\">  
					<Request>  
						<TransactionReference>  
							<CustomerContext>InSource Package Rate Request</CustomerContext>  
							<XpciVersion>1.0001</XpciVersion>  
						</TransactionReference>   
						<RequestOption>".(!$service||$service=='all'?'Shop':'Rate')."</RequestOption>  
					</Request>  
					<CustomerClassification>
						<Code>$rateClass</Code>
					</CustomerClassification>
					<PickupType>  
						<Code>01</Code>  
					</PickupType>  
					<Shipment>  
						<Shipper>  
							<Address>  
								<PostalCode>$this->srcZip</PostalCode>  
								<CountryCode>$this->srcCountry</CountryCode>  
							</Address>  
							<ShipperNumber>$this->ShipperNumber</ShipperNumber>  
						</Shipper>  
						<ShipTo>  
							<Address>  
								<PostalCode>$this->dstZip</PostalCode>  
								<CountryCode>$this->dstCountry</CountryCode>".
								($commercialRecip?"":"<ResidentialAddressIndicator/>").
							"</Address>  
						</ShipTo>  
						<ShipFrom>  
							<Address>  
								<PostalCode>$this->srcZip</PostalCode>  
								<CountryCode>$this->srcCountry</CountryCode>  
							</Address>  
						</ShipFrom>";
					if($service&&$service!='all'){
						$data.="
						<Service>  
							<Code>$service</Code>  
						</Service>";
					}
					foreach($shipPkgs as $pkg){
						$data.="
						<Package>  
							<PackagingType>  
								<Code>02</Code>  
							</PackagingType>";
						if($pkg->lbsOnly){
							$data.="
							<PackageWeight>  
								<UnitOfMeasurement>  
									<Code>LBS</Code>  
								</UnitOfMeasurement>  
								<Weight>".round($pkg->lbsOnly,1)."</Weight>  
							</PackageWeight>";
						}
						if($pkg->length && $pkg->width && $pkg->height){
							$data.="
							<Dimensions>  
								<UnitOfMeasurement>  
									<Code>IN</Code>  
								</UnitOfMeasurement>  
								<Length>$pkg->length</Length>  
								<Width>$pkg->width</Width>  
								<Height>$pkg->height</Height>  
							</Dimensions>";
						}
						if($_SESSION['masterPrefs']['UPS_insurance']){ //request insurance based on value of the current package
							$insureValue=$pkg->value?$pkg->value:'1.00';
							#error_log('request insurance - value of this package: '.$insureValue);
							$data.="
							<PackageServiceOptions>
								<InsuredValue>
									<CurrencyCode>USD</CurrencyCode>
									<MonetaryValue>".$insureValue."</MonetaryValue>
								</InsuredValue>
							</PackageServiceOptions>";
						}
						$data.="
						</Package>";
					}
					$data.="
					</Shipment>  
				</RatingServiceSelectionRequest>";  
				
				//send the data to UPS and receive the parsed response array
				$array=$this->curlCall($data,'Rate');
				
				//parse returned values
				if(!empty($array['RATINGSERVICESELECTIONRESPONSE'][0]['RESPONSE'][0]['ERROR'])){ //report the returned error
					$error = new UPSerror();
					$error->severity = $array['RATINGSERVICESELECTIONRESPONSE'][0]['RESPONSE'][0]['ERROR'][0]['ERRORSEVERITY'][0]['VALUE'];
					$error->code = $array['RATINGSERVICESELECTIONRESPONSE'][0]['RESPONSE'][0]['ERROR'][0]['ERRORCODE'][0]['VALUE'];
					$error->description = $array['RATINGSERVICESELECTIONRESPONSE'][0]['RESPONSE'][0]['ERROR'][0]['ERRORDESCRIPTION'][0]['VALUE'];
					$this->error = $error;
				}elseif(@$array['RATINGSERVICESELECTIONRESPONSE'][0]['RESPONSE'][0]['RESPONSESTATUSDESCRIPTION'][0]['VALUE']!='Success'){ //if not success, generate an error
					$error = new UPSerror();
					$error->severity = 'Hard';
					$error->code = '0';
					$error->description = 'Unable to obtain shipping rates: '.$array['RATINGSERVICESELECTIONRESPONSE'][0]['RESPONSE'][0]['RESPONSESTATUSDESCRIPTION'][0]['VALUE'];
					$this->error = $error;
				}elseif(!empty($array['RATINGSERVICESELECTIONRESPONSE'][0]['RATEDSHIPMENT'])){ //if everything OK (domestic AND international) return the supplied rates
					#print '<pre>'; print_r($array['RATINGSERVICESELECTIONRESPONSE']); print '</pre>'; exit;
					foreach ($array['RATINGSERVICESELECTIONRESPONSE'][0]['RATEDSHIPMENT'] as $value){
						#error_log('new rating, code='.$value['SERVICE'][0]['CODE'][0]['VALUE']);
						$price = new UPSprice();
						$price->code = $value['SERVICE'][0]['CODE'][0]['VALUE'];
						$price->rate = $value['TOTALCHARGES'][0]['MONETARYVALUE'][0]['VALUE'];
						$this->list[] = $price;
					}
				}
			}
		}
		//return resulting package or freight rating object
		return $this;
	}  
}

class UPSerror {
    var $severity;
    var $code;
    var $description;
}

class UPSprice {
    var $code;
    var $rate;
}



?>