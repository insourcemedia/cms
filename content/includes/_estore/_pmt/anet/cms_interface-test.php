<?php 
## ANET V2 - PROCESS TRANSACTIONS VIA AUTHORIZE.NET COMPOSER API - THIS CODE USED BY THE gatewayPmtProcess() FUNCTION - using COMPOSER installed anet SDK ##
#error_log('loaded interface');
## https://developer.authorize.net/api/reference/ ##

## PROVIDED PARAMETERS: $pmtPath, $pmtMethod, $pmtStatus, $orderID, $txnID, $custID, $acctID, $gwAction, $custAcctReq ##
## GENERATE ARRAY WITH 3 VALUES -> $processRes=array( success or error, message to display(if any) , gateway provided transaction ID or 0, new payment status if needed ); ##
## $gwAction variable will be supplied for action routing, with these possible values -> pmtVoid, pmtRefund, pmtProcess (default), beginRecurPmt, updateRecurPmt, createAct, updateActUSR, updateActCC, updateActEFT ##

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require_once(accessData('composer').'vendor/autoload.php');

use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;
#date_default_timezone_set('America/Los_Angeles');

$apiEndpoint=accessData('gatewaySandbox')?\net\authorize\api\constants\ANetEnvironment::SANDBOX:\net\authorize\api\constants\ANetEnvironment::PRODUCTION; //used in API call by controller below
#if(!defined("API_ENDPOINT")){
#define("API_ENDPOINT",(accessData('gatewaySandbox')?\net\authorize\api\constants\ANetEnvironment::SANDBOX:\net\authorize\api\constants\ANetEnvironment::PRODUCTION)); //used in API call by controller below
#define("TEST_REQUEST", accessData('gatewayLiveTest'));           	// You may want to set to true if testing against production
#define("AUTHORIZENET_LOG_FILE", $_SERVER['DOCUMENT_ROOT'].'/anet_log.txt');    // errorlog
#}

error_log('anet gateway script up, gwAction: '.$gwAction);

#errorLogArray($reqVars);

error_log($reqVars['acctID'].': '.$reqVars['firstName'].' '.$reqVars['lastName'].', '.$reqVars['eAdd']);

error_log('gatewayUID: '.$reqVars['gatewayUID']);
error_log('gatewayPID: '.$reqVars['gatewayPID']);
error_log('gatewayCID: '.decryptData(accessData('encstr'),$reqVars['gatewayCID']));

$processRes=array('success','','test12312321');


   
#} //close function

	

?>