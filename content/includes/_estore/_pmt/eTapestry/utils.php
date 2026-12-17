<?php
# INSOURCEMEDIA MODIFIED #
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

/**
 * Utility method to determine if a NuSoap fault or error occurred.
 * If so, output any relevant info and stop the code from executing. 
 */
function checkStatus($nsc,$retArr=0){
  if($nsc->fault || $nsc->getError()){
    if(!$nsc->fault){
      return array('error',"Error: ".$nsc->getError(),0);
    }else{
      return array('error',"Error - Fault Code: ".$nsc->faultcode."<br />Fault Alert: ".$nsc->faultstring,0);
    }
  }
  if($retArr){return array('success','',0);} //only return a success array if explicitly requested
}

/**
 * Start an eTapestry API session by instantiating a
 * nusoap_client instance and calling the login method.
 */
function startEtapestrySession(){
  // Set login details and initial endpoint
  $loginId = accessData('gatewayMerchID');
  $password = accessData('gatewayKey');
  $endpoint = accessData('gatewaySubmitURL');
  $authMethod = accessData('gatewayAuthMethod');
  // Instantiate nusoap_client
  $nsc = new nusoap_client($endpoint, true);
  // Did an error occur?
  if($er=checkStatus($nsc)){return $er;}
  // Invoke login method
  $newEndpoint = $nsc->call($authMethod, array($loginId, $password));
  // Did a soap fault occur?
  if($er=checkStatus($nsc)){return $er;}
  // Determine if the login method returned a value...this will occur
  // when the database you are trying to access is located at a different
  // environment that can only be accessed using the provided endpoint
  if($newEndpoint != ""){
    // Instantiate nusoap_client with different endpoint
    $nsc = new nusoap_client($newEndpoint, true);
    // Did an error occur?
  	if($er=checkStatus($nsc)){return $er;}
    // Invoke login method
    $nsc->call($authMethod, array($loginId, $password));
    // Did a soap fault occur?
  	if($er=checkStatus($nsc)){return $er;}
  }
  //return resulting session ref
  return array('success',$nsc,0);
}

/**
 * Start an eTapestry API session by calling the logout
 * method given a nusoap_client instance.
 */
function stopEtapestrySession($nsc){
  // Invoke logout method
  $nsc->call("logout");
}

/**
 * Take a United States formatted date (mm/dd/yyyy) and
 * convert it into a date/time string that NuSoap requires.
 */
function formatDateAsDateTimeString($dateStr){
  if ($dateStr == null || $dateStr == "") return "";
  if (substr_count($dateStr, "/") != 2) return "[Invalid Date: $dateStr]";

  $separator1 = stripos($dateStr, "/");
  $separator2 = stripos($dateStr, "/", $separator1 + 1);

  $month = substr($dateStr, 0, $separator1);
  $day = substr($dateStr, $separator1 + 1, $separator2 - $separator1 - 1);
  $year = substr($dateStr, $separator2 + 1);

  return ($month > 0 && $day > 0 && $year > 0) ? date(DATE_ATOM, mktime(0, 0, 0, $month, $day, $year)) : "[Invalid Date: $dateStr]";
}

?>