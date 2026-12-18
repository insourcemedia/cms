<?php 
   # script to make sure the submission URL TLS cert is validating correctly 11-12-20

   $sagePostURL='https://www.sagepayments.net/cgi-bin/eftbankcard.dll?transaction';
   $data = "m_id=0";
   
   error_log('Sage curl call: '.$sagePostURL);

   $ch = curl_init(); //initialize the CURL library.
   curl_setopt($ch, CURLOPT_URL, $sagePostURL); // set the URL to post to.
   curl_setopt($ch, CURLOPT_POST, 1); // tell it to POST not GET (you can GET but POST is preferred)
   curl_setopt($ch, CURLOPT_POSTFIELDS, $data); // set the data to be posted.
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1); // this tells the library to return the data to you instead of writing it to a file
   curl_setopt($ch, CURLOPT_VERBOSE, 1);

   ## 11-12-20 - PEER VERIFICATION ATTEMPT IS CURRENTLY RETURNING NO DATA FROM SAGE SERVERS - so this is broken / not working in production environment - tested in cebushelter.org ##
   //turning off the server and peer verification(TrustManager Concept).
   #curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE); //https://curl.se/libcurl/c/CURLOPT_SSL_VERIFYPEER.html
   #curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, TRUE);

   $res = curl_exec($ch); // make the post.
   #curl_close($ch); // shut down the curl library.
   error_log('Sage curl returned: '.$res); // this is the response.


?>