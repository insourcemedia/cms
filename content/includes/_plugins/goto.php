<?php ## GOTO API connect - BFC ## INCOMPLETE AND CURRENTLY UNUSED ##
## GOTO no longer allows direct server to server OAuth login - user interaction is ALWAYS required.. BLAH!
## https://developer.goto.com/guides/References/05_Direct-Login_migration/ ##
#https://developer.goto.com/guides/Authentication/03_HOW_accessToken/
#https://github.com/dalpras/oauth2-gotowebinar

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

function gotoCurlCall($curlURL="",$headers=array(),$postVars=array(),$altReqType=''){
   $ch = curl_init();
   curl_setopt($ch, CURLOPT_URL, $curlURL);
   curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
   curl_setopt($ch,CURLOPT_TIMEOUT, 30); 
   curl_setopt($ch,CURLOPT_MAXREDIRS, 10);
   #curl_setopt($ch,CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
   if($altReqType){curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $altReqType);} //GET POST DELETE
   if($postVars){
      curl_setopt($ch, CURLOPT_POST, 1);
      curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postVars));
   }
   $response = curl_exec($ch);
   if($response===false){die('GoTo cURL error: '.curl_error($ch));}
   $jsonData = json_decode($response,1); #errorLogArray($jsonData); #print '<pre>'; print_r($jsonData); print '</pre>';
   return $jsonData;
}

function gotoGetToken(){ //ATTEMPTING DIRECT LOGIN - not allowed anymore, BOOOOOOooo
   //begin by establishing a token to use
   $curlURL="https://api.getgo.com/oauth/v2/token";
   $clientID=accessData("gotoClientID");
   $clientSecret=accessData("gotoClientSecret");
   $authVal=base64_encode($clientID.':'.$clientSecret); #error_log($authVal);
   $headers = array();
   $headers[] = "Authorization: Basic ".$authVal;
   $headers[] = "Content-Type: application/x-www-form-urlencoded";
   $postVars=array("grant_type"=>"password","username"=>'ccborden@polarisbrown.com',"password"=>'BFCIAEI2024');
   return gotoCurlCall($curlURL,$headers,$postVars,'');
}

print_r(gotoGetToken());

/*
curl -X 'POST' 'https://api.getgo.com/oauth/v2/token'\
  -H 'Authorization: Basic base64(my_client:client_secret)' \
  -H 'Content-Type: application/x-www-form-urlencoded' \
  -d 'grant_type=password&username=my_user@example.com&password=my_password'
  */

/*
$headers=array(
   "Authorization"=>"Basic ".base64_encode(accessData('gotoClientID').":".accessData('gotoClientSecret')),
   "Accept:application/json"
   "Content-Type: application/x-www-form-urlencoded"
);
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://authentication.logmeininc.com/oauth/token');
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch,CURLOPT_TIMEOUT, 30); 
curl_setopt($ch,CURLOPT_MAXREDIRS, 10);
#curl_setopt($ch,CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
if($altReqType){curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $altReqType);} //GET POST DELETE
if($postVars){
   curl_setopt($ch, CURLOPT_POST, 1);
   curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postVars));
}
$response = curl_exec($ch);
if($response===false){die('Zoom cURL error: '.curl_error($ch));}
$jsonData = json_decode($response,1); #errorLogArray($jsonData); #print '<pre>'; print_r($jsonData); print '</pre>';
return $jsonData;


curl -X POST "https://authentication.logmeininc.com/oauth/token" \
  -H "Authorization: Basic ".base64_encode(accessData('gotoClientID').":".accessData('gotoClientSecret')) \
  -H "Accept:application/json" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "redirect_uri=https://example.com&grant_type=authorization_code&code=iS0vynEEvRFA9i6kZ8gvNDnnOGE..."

*/


?>