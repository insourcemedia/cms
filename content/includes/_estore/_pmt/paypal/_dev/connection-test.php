<?php 

print 'begin PayPal connect test<br /><br />';

//setting the curl parameters.
$ch = curl_init();
#curl_setopt($ch, CURLOPT_URL,'https://api-3t.paypal.com/nvp');
curl_setopt($ch, CURLOPT_URL,'https://www.paypal.com/cgi-bin/webscr?cmd=_express-checkout&token=');
#curl_setopt($ch, CURLOPT_VERBOSE, 1);
curl_setopt($ch, CURLOPT_VERBOSE, TRUE);

//turning off the server and peer verification(TrustManager Concept).
#curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
#curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);

## PEER VERIFICATION ATTEMPT IS CURRENTLY RETURNING NO DATA FROM PAYPAL SERVERS - so this is broken / not working in production environment - tested in masgutovamethod.com ##
#curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
#curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, TRUE);
#curl_setopt($ch, CURLOPT_CAINFO, dirname(__FILE__) . '/paypal_ssl/verisign-G5-root.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
curl_setopt($ch, CURLOPT_POST, 1);

//setting the nvpreq as POST FIELD to curl
curl_setopt($ch, CURLOPT_POSTFIELDS, "Test=test");

#curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1); 
#curl_setopt($ch, CURLOPT_SSLVERSION, 1);
#curl_setopt($ch, CURLOPT_SSL_CIPHER_LIST, 'TLSv1');
#curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_DEFAULT);
#curl_setopt($ch, CURLOPT_VERBOSE, 1);
#error_log('CURLOPT_SSLVERSION set');

//if ppPROXY_USE set to TRUE, then only proxy will be enabled.
#if($ppPROXY_USE){curl_setopt($ch, CURLOPT_PROXY, $ppPROXY_HOST. ":" . $ppPROXY_PORT);}

//getting response from server
$response = curl_exec($ch);

print 'response: '.$response.'<br /><br />';

if(curl_errno($ch)){
	// moving to display page to display curl errors
	  #$_SESSION['curl_error_no']=curl_errno($ch);
	  #$_SESSION['curl_error_msg']=curl_error($ch);
	  print 'pp curl_error_no='.curl_errno($ch)."<br /><br />".'pp curl_error_msg='.curl_error($ch);
	  
}

//closing the curl
#curl_close($ch);




?>