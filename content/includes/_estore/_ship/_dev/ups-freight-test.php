<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

#$ups->setServer($freight?accessData("UPS_freight_URL"):accessData("UPS_rates_URL"));
#$ups->setCredentials(accessData("UPS_access"),accessData("UPS_username"),accessData("UPS_pswd"),accessData("UPS_shipper"));

//setup standard freight test XML - guidelines for this test are preset by UPS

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
				<upss:Username>".accessData("UPS_username")."</upss:Username>
				<upss:Password>".accessData("UPS_pswd")."</upss:Password>
			</upss:UsernameToken>
			<upss:ServiceAccessToken>
				<upss:AccessLicenseNumber>".accessData("UPS_access")."</upss:AccessLicenseNumber>
			</upss:ServiceAccessToken>
		</upss:UPSSecurity>
	</env:Header>
	<env:Body>
		<frt:FreightRateRequest>  
			<common:Request>  
				<common:RequestOption>1</common:RequestOption>
				<common:TransactionReference>  
					<common:CustomerContext>InSource Freight Rate Request</common:CustomerContext>
				</common:TransactionReference>
			</common:Request> 
			<frt:ShipFrom> 
				<frt:Name>Developer Test 1</frt:Name>
				<frt:Address>  
					<frt:AddressLine>101 Developer Way</frt:AddressLine>  
					<frt:City>Richmond</frt:City>  
					<frt:StateProvinceCode>VA</frt:StateProvinceCode>  
					<frt:PostalCode>23224</frt:PostalCode>  
					<frt:CountryCode>US</frt:CountryCode>  
				</frt:Address>  
			</frt:ShipFrom>
			<frt:ShipTo>  
				<frt:Name>Consignee Test 1</frt:Name>
				<frt:Address>  
					<frt:AddressLine>1000 Consignee Street</frt:AddressLine>  
					<frt:City>Allanton</frt:City>  
					<frt:StateProvinceCode>MO</frt:StateProvinceCode>  
					<frt:PostalCode>63001</frt:PostalCode>  
					<frt:CountryCode>US</frt:CountryCode>
				</frt:Address>  
			</frt:ShipTo>  
			<frt:PaymentInformation>
				<frt:Payer>
					<frt:Name>Developer Test 1</frt:Name>
					<frt:Address>
						<frt:AddressLine>101 Developer Way</frt:AddressLine>
						<frt:City>Richmond</frt:City>
						<frt:StateProvinceCode>VA</frt:StateProvinceCode>
						<frt:PostalCode>23224</frt:PostalCode>
						<frt:CountryCode>US</frt:CountryCode>
					</frt:Address>
					<frt:ShipperNumber>".accessData("UPS_shipper")."</frt:ShipperNumber>
				</frt:Payer>
				<frt:ShipmentBillingOption>
					<frt:Code>10</frt:Code>
				</frt:ShipmentBillingOption>
			</frt:PaymentInformation>
			<frt:Service>  
				<frt:Code>308</frt:Code>
			</frt:Service>
			<frt:HandlingUnitOne>
				<frt:Quantity>1</frt:Quantity>
				<frt:Type>
					<frt:Code>LOO</frt:Code>
				</frt:Type>
			</frt:HandlingUnitOne>
			<frt:Commodity>
				<frt:Description>Test Package</frt:Description>
				<frt:Weight>
					<frt:Value>1500</frt:Value>
					<frt:UnitOfMeasurement>  
						<frt:Code>LBS</frt:Code>  
					</frt:UnitOfMeasurement>
				</frt:Weight>
				<frt:NumberOfPieces>1</frt:NumberOfPieces>
				<frt:PackagingType>
					<frt:Code>04</frt:Code>
				</frt:PackagingType>
				<frt:FreightClass>92.5</frt:FreightClass>
				<frt:NMFCCommodity>
					<frt:PrimeCode>116030</frt:PrimeCode>
					<frt:SubCode>1</frt:SubCode>
				</frt:NMFCCommodity>
			</frt:Commodity>
		</frt:FreightRateRequest>
	</env:Body>
</env:Envelope>"; 

	#error_log($data);
	#print $data; exit;
	$ch = curl_init("https://wwwcie.ups.com/webservices/FreightRate"); #"https://onlinetools.ups.com/webservices/FreightRate"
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
	print $res;
?>