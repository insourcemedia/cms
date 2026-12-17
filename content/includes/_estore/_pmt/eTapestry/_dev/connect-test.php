<?php ## TESTING BASIC LOGIN ## 

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/eTapestry/utils.php");
require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/eTapestry/nusoap.php");

// Set login details and initial endpoint
$loginId = accessData('gatewayMerchID');
$password = accessData('gatewayKey');
$endpoint = accessData('gatewaySubmitURL');

// Instantiate nusoap_client
echo "Establishing NuSoap Client...";
$nsc = new nusoap_client($endpoint, true);
echo "Done<br><br>";

// Did an error occur?
checkStatus($nsc);

// Invoke login method
echo "Calling login method...";
$newEndpoint = $nsc->call("login", array($loginId, $password));
echo "Done<br><br>";

// Did a soap fault occur?
checkStatus($nsc);

// Determine if the login method returned a value...this will occur
// when the database you are trying to access is located at a different
// environment that can only be accessed using the provided endpoint
if ($newEndpoint != "")
{
  echo "New Endpoint: $newEndpoint<br><br>";

  // Instantiate nusoap_client with different endpoint
  echo "Establishing NuSoap Client with new endpoint...";
  $nsc = new nusoap_client($newEndpoint, true);
  echo "Done<br><br>";

  // Did an error occur?
  checkStatus($nsc);

  // Invoke login method
  echo "Calling login method...";
  $nsc->call("login", array($loginId, $password));
  echo "Done<br><br>";

  // Did a soap fault occur?
  checkStatus($nsc);
}

// Output results
echo "Login Successful<br><br>";

// Call logout method
stopEtapestrySession($nsc);

?>