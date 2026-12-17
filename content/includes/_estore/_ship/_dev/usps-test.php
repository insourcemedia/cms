USPS Rates
<pre>
<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require("usps.php");
#see http://www.usps.com/webtools/htm/Rate-Calculators-v2-3.htm for input options
$usps = new USPS;
$usps->setServer(accessData("USPS_rate_URL"));
$usps->setUserName(accessData("USPS_username"));
$usps->setService("All");
$usps->setDestZip("55043");#sample canadian zip: "H2Z 1A4"
$usps->setOrigZip("32666");
$usps->setWeight(0, 3);
#$usps->setContainer("Flat Rate Box");
$usps->setCountry("Canada"); #for international, use Priority Mail International
$usps->setMachinable("true");
#$usps->setSize("LARGE"); #default is REGULAR
$price = $usps->getPrice(); 
print_r($price);

if(@$price->error){
	print $price->error->description;
}else{
	$pList=$price->list;
	print $pList[1]->mailservice;
	print $pList[1]->rate;
}
?>
</pre>
