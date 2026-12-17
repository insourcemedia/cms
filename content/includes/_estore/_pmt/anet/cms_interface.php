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

#error_log('anet gateway script up, gwAction: '.$gwAction);errorLogArray($reqVars);

#3-8-23 - CANT setup a function because this script may be called be multiple include or require calls within a single script - fix this in the future! ##
#$processRes=gwProcess($gwAction,$txnID,$orderID,$pmtStatus,$pmtPath); 
#function gwProcess($gwAction="",$txnID="",$orderID="",$pmtStatus="",$pmtPath=""){ global $reqVars;
   $processRes=array(); $refID='ref'.time(); $initRes=array(); #error_log('processRes reset'); //generic transaction reference ID used in txn calls below
   //set convenience variable to indicate if an active gateway user ID was provided
   $curUID=$gwAction!='pmtProcessAuto' && !empty($_SESSION['usract']['gatewayUID'])?$_SESSION['usract']['gatewayUID']:$reqVars['gatewayUID']; #error_log('curUID: '.$curUID.', gwAction: '.$gwAction); 
   //split the card holder name on space 
   $cName=array(); if($reqVars['ccName']){$cName=explode(" ",$reqVars['ccName'],2);} 
   //Create a merchantAuthenticationType object
   $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
   $merchantAuthentication->setName(accessData('gatewayMerchID'));
   $merchantAuthentication->setTransactionKey(accessData('gatewayKey'));

   //process according to requested route
   switch($gwAction){
      case 'pmtVoid': #http://developer.authorize.net/api/reference/#payment-transactions-void-a-transaction
         #error_log('pmtVoid, txnID: '.$txnID); 
         $txnReqType = new AnetAPI\TransactionRequestType();
         $txnReqType->setTransactionType("voidTransaction"); 
         $txnReqType->setRefTransId($txnID);
      break; 
      case 'pmtRefund': #http://developer.authorize.net/api/reference/#payment-transactions-refund-a-transaction
         #error_log('pmtRefund - txnID='.$txnID.', refundTotal='.$reqVars['refundTotal'].', ccLast4='.$reqVars['ccLast4']); 
         //credit card data for refund
         $creditCard = new AnetAPI\CreditCardType();
         $creditCard->setCardNumber($reqVars['ccLast4']);
         $creditCard->setExpirationDate("XXXX");
         $pmtData = new AnetAPI\PaymentType();
         $pmtData->setCreditCard($creditCard);
         //set txn type
         $txnReqType = new AnetAPI\TransactionRequestType();
         $txnReqType->setTransactionType("refundTransaction"); 
         $txnReqType->setAmount($reqVars['refundTotal']);
         $txnReqType->setPayment($pmtData);
         $txnReqType->setRefTransId($txnID);
      break; 
      case 'pmtProcess': //process a single transaction
      case 'pmtProcessAuto': //process a recurring subscription transaction
         if($txnID){ //update a previous transaction //https://developer.authorize.net/api/reference/index.html#payment-transactions-capture-a-previously-authorized-amount
            if($pmtStatus=='sale'){ //only continue if capturing a transaction //error_log('capture prior auth,txnID='.$txnID);
               $txnReqType = new AnetAPI\TransactionRequestType();
               $txnReqType->setTransactionType("priorAuthCaptureTransaction");
               $txnReqType->setRefTransId($txnID);
            }
         }else{ //process a new transaction //https://developer.authorize.net/api/reference/index.html#payment-transactions-charge-a-credit-card
            if($gwAction=='pmtProcessAuto'){ //use saved customer and payment data from gateway
               //first retrieve the current payment profile card type and last 4 digits for saving with the order
               $request = new AnetAPI\GetCustomerPaymentProfileRequest();
               $request->setMerchantAuthentication($merchantAuthentication);
               $request->setRefId($refID.'4');
               $request->setCustomerProfileId($reqVars['gatewayUID']);
               $request->setCustomerPaymentProfileId($reqVars['gatewayPID']);
               $controller = new AnetController\GetCustomerPaymentProfileController($request);
               $response = $controller->executeWithApiResponse($apiEndpoint/*API_ENDPOINT*/);
               if($response != null && $response->getMessages()->getResultCode() == "Ok"){
                  $reqVars['ccNum']=$response->getPaymentProfile()->getPayment()->getCreditCard()->getCardNumber();
                  $reqVars['ccType']=$response->getPaymentProfile()->getPayment()->getCreditCard()->getCardType();
               }
               //regardless of whether or not the card data fetch worked, we continue here
               $profileToCharge = new AnetAPI\CustomerProfilePaymentType();
               $profileToCharge->setCustomerProfileId($reqVars['gatewayUID']); #error_log('UID: '.$reqVars['gatewayUID']);
               $pmtProfile = new AnetAPI\PaymentProfileType();
               $pmtProfile->setPaymentProfileId($reqVars['gatewayPID']); #error_log('PID: '.$reqVars['gatewayPID']);
               if(!empty($reqVars['gatewayCID'])){$pmtProfile->setCardCode(decryptData(accessData('encstr'),$reqVars['gatewayCID']));/*error_log('set CID');*/} //required for CVV verification in gateway
               $profileToCharge->setPaymentProfile($pmtProfile);
            }else{ //non-subscription order data setup
               //create credit card object
               $creditCard = new AnetAPI\CreditCardType();
               $creditCard->setCardNumber($reqVars['ccNum']);
               $creditCard->setExpirationDate($reqVars['ccExpY'].'-'.$reqVars['ccExpM']);
               $creditCard->setCardCode($reqVars['ccCVV']);
               //Add the payment data to a paymentType object
               $pmtData = new AnetAPI\PaymentType();
               $pmtData->setCreditCard($creditCard);
               //Set the customer's Bill To address
               $billTo = new AnetAPI\CustomerAddressType();
               $billTo->setFirstName($cName[0]);
               $billTo->setLastName($cName[1]);
               $billTo->setCompany($reqVars['company']);
               $billTo->setAddress($reqVars['address']);
               $billTo->setCity($reqVars['city']);
               $billTo->setState($reqVars['state']);
               $billTo->setZip($reqVars['zip']);
               $billTo->setCountry($reqVars['country']);
               $billTo->setPhoneNumber($reqVars['phone']);
               //Set the customer's identifying information
               $customerData = new AnetAPI\CustomerDataType();
               $customerData->setType("individual");
               $customerData->setId($_SESSION['usract']['id']?'acct_'.$_SESSION['usract']['id']:'noacct_'.rand(100000000,999999999));
               $customerData->setEmail($reqVars['email']?$reqVars['email']:($_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):''));
               //add some merchant defined fields. These fields won't be stored with the transaction, but will be echoed back in the response.
               #$merchantDefinedField1 = new AnetAPI\UserFieldType();
               #$merchantDefinedField1->setName("customerLoyaltyNum");
               #$merchantDefinedField1->setValue("1128836273");
               #$merchantDefinedField2 = new AnetAPI\UserFieldType();
               #$merchantDefinedField2->setName("favoriteColor");
               #$merchantDefinedField2->setValue("blue");
            }
            //Create order information
            $order = new AnetAPI\OrderType();
            $order->setInvoiceNumber($orderID);
            $order->setDescription(($reqVars['pmtType']=='donation'?$reqVars['items']['item']['title']:($gwAction=='pmtProcessAuto'?"Subscription ":"")."Order ".$orderID).($reqVars['comments']?", Comments: ".$reqVars['comments']:''));
            //add values for transaction settings
            $duplicateWindowSetting = new AnetAPI\SettingType();
            $duplicateWindowSetting->setSettingName("duplicateWindow");
            $duplicateWindowSetting->setSettingValue("50"); //number of seconds in which a duplicate transaction will not be accepted by the gateway (http://developer.authorize.net/tools/responsereasoncode/ - enter code 11)
            //create a TransactionRequestType object and add the previous objects to it
            $txnReqType = new AnetAPI\TransactionRequestType();
            $txnReqType->setTransactionType($pmtStatus=='sale'?"authCaptureTransaction":"authOnlyTransaction"); 
            $txnReqType->setAmount($reqVars['orderTotal']);
            $txnReqType->setOrder($order);
            $txnReqType->addToTransactionSettings($duplicateWindowSetting);
            if($gwAction=='pmtProcessAuto'){
               $txnReqType->setProfile($profileToCharge);
            }else{
               $txnReqType->setPayment($pmtData);
               $txnReqType->setBillTo($billTo);
               $txnReqType->setCustomer($customerData);
               #$txnReqType->addToUserFields($merchantDefinedField1);
               #$txnReqType->addToUserFields($merchantDefinedField2);
            }
            //add detailed order info if requested - but not for donations or form submissions
            if(accessData('gatewayItemized') && $reqVars['pmtType']!='donation' && $reqVars['pmtPath']!='form'){
               if(is_array($reqVars['items'])){
                  foreach($reqVars['items'] as $k => $v){
                     $lineItem = new AnetAPI\LineItemType();
                     $lineItem->setItemId(!$v['itemNum']?'-':substr($v['itemNum'],0,30));
                     $lineItem->setName(!$v['title']?'Item':substr(str_replace("\n"," ",str_replace("\r","",strip_tags($v['title']))),0,30));
                     $lineItem->setDescription(!$v['description']?'':substr(str_replace("\n"," ",str_replace("\r","",strip_tags($v['description']))),0,254)); 
                     $lineItem->setQuantity($v['qty']);
                     $lineItem->setUnitPrice(number_format(($v['onSale']&&$v['salePrice'])?$v['salePrice']:$v['price'],2,'.','')); //dont use itemFinalTotal as it will change for auto txn reorders and can introduce rounding errors
                     $lineItem->setTaxable($reqVars['salesTax']?1:0);
                     $txnReqType->addToLineItems($lineItem);
                  }
               }
               ## NOT SURE HOW TO ADD THESE VALUES SENT IN V1 API => $reqVars['salesTax'] / $reqVars['shipTotal'] / $reqVars['taxID'] (tax exempt ID) / order shipping data ##
            }
         }
      break;
      case 'beginRecurPmt': //https://developer.authorize.net/api/reference/index.html#recurring-billing | https://developer.authorize.net/api/reference/features/recurring_billing.html
      case 'updateRecurPmt': //update a single recurring payment //https://developer.authorize.net/api/reference/index.html#recurring-billing-update-a-subscription
         //if no itmVars values are available, just use the reqVars for everything
         $itmVars=$reqVars['itmVars']?$reqVars['itmVars']:$reqVars;
         $pmtTotal=$itmVars['orderTotal'];
         $pmtTitle=$itmVars['title']?$itmVars['title']:($reqVars['items']['item']['title']?$reqVars['items']['item']['title']:$reqVars['firstName'].' '.$reqVars['lastName'].' Subscription '.date("n-j-y",time()));
         //make SURE the start date is in the future, checked against mountain time by ANET, so always add a couple hours to the current server time to come up with start date
         $startDate=date("Y-m-d",time()+7200+($itmVars['pmtDelay']?intval($itmVars['pmtDelay'])*86400:0));
         $freqTotal=$itmVars['freqTotal']?$itmVars['freqTotal']:"9999";
         $pmtFreq=$itmVars['pmtFreq']?$itmVars['pmtFreq']:$reqVars['pmtFrequency'];
         $freqVals=pmtFreqDecode($pmtFreq); //in txn_functions.php
         /*CODE FROM PAYTRACE/TLI FOR USING SELECTED WITHDRAWAL DATE - suplied pmtWithdrawal is a day of the month integer - if start date is already past for current month, move to next month
         $sMonth=intval(date("n",time())); $sYear=intval(date("Y",time())); $startDate=$sMonth."/".intval($reqVars['pmtWithdrawal']?$reqVars['pmtWithdrawal']:10)."/".$sYear;
         if(strtotime($startDate)<time()){if($sMonth==12){$sMonth=1;$sYear++;}else{$sMonth++;} $startDate=$sMonth."/".intval($reqVars['pmtWithdrawal']?$reqVars['pmtWithdrawal']:10)."/".$sYear;}*/
         if($gwAction=='beginRecurPmt'){ //setup subscription
            $subscription = new AnetAPI\ARBSubscriptionType();
            $subscription->setName($pmtTitle);
            
            $interval = new AnetAPI\PaymentScheduleType\IntervalAType();
            $interval->setLength($freqVals[0]);
            $interval->setUnit($freqVals[1]);

            $paymentSchedule = new AnetAPI\PaymentScheduleType();
            $paymentSchedule->setInterval($interval);
            $paymentSchedule->setStartDate(new DateTime($startDate));
            $paymentSchedule->setTotalOccurrences($freqTotal);
            $paymentSchedule->setTrialOccurrences("0");

            $subscription->setPaymentSchedule($paymentSchedule);
            $subscription->setAmount($pmtTotal);
            $subscription->setTrialAmount("0.00");
            
            $creditCard = new AnetAPI\CreditCardType();
            $creditCard->setCardNumber($reqVars['ccNum']);
            $creditCard->setExpirationDate($reqVars['ccExpY'].'-'.$reqVars['ccExpM']);
            $creditCard->setCardCode($reqVars['ccCVV']);

            $payment = new AnetAPI\PaymentType();
            $payment->setCreditCard($creditCard);
            $subscription->setPayment($payment);

            $order = new AnetAPI\OrderType();
            $order->setInvoiceNumber($orderID);        
            $order->setDescription($reqVars['comments']); 
            $subscription->setOrder($order); 
            
            $billTo = new AnetAPI\NameAndAddressType();
            $billTo->setFirstName($cName[0]);
            $billTo->setLastName($cName[1]);
            $billTo->setCompany($reqVars['company']);
            $billTo->setAddress($reqVars['address']);
            $billTo->setCity($reqVars['city']);
            $billTo->setState($reqVars['state']);
            $billTo->setZip($reqVars['zip']);
            $billTo->setCountry($reqVars['country']);
            $subscription->setBillTo($billTo);

            $customerData = new AnetAPI\CustomerType();
            $customerData->setType("individual");
            $customerData->setId($_SESSION['usract']['id']?'acct_'.$_SESSION['usract']['id']:'noacct_'.rand(100000000,999999999));
            $customerData->setEmail($reqVars['email']?$reqVars['email']:($_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):''));
            #$customerData->setPhoneNumber($reqVars['phone']);
            $subscription->setCustomer($customerData);
            
            $request = new AnetAPI\ARBCreateSubscriptionRequest();
            $request->setmerchantAuthentication($merchantAuthentication);
            $request->setRefId($refID);
            $request->setSubscription($subscription);
            $controller = new AnetController\ARBCreateSubscriptionController($request);
         }elseif($gwAction=='updateRecurPmt'){//update or cancel subscription
            if($pmtStatus=='cancel'||$reqVars['recurAct']=='end'){//cancel this recurring payment
               $request = new AnetAPI\ARBCancelSubscriptionRequest();
               $request->setMerchantAuthentication($merchantAuthentication);
               $request->setRefId($refID);
               $request->setSubscriptionId($txnID);
               $controller = new AnetController\ARBCancelSubscriptionController($request);
            }else{ //update the amount or interval
               $subscription = new AnetAPI\ARBSubscriptionType();

               $creditCard = new AnetAPI\CreditCardType();
               $creditCard->setCardNumber($reqVars['ccNum']);
               $creditCard->setExpirationDate($reqVars['ccExpY'].'-'.$reqVars['ccExpM']);
               $creditCard->setCardCode($reqVars['ccCVV']);

               $payment = new AnetAPI\PaymentType();
               $payment->setCreditCard($creditCard);
               $subscription->setPayment($payment);

               $subscription->setAmount($pmtTotal);

               //set profile information - not sure this is applicable here..
               #$profile = new AnetAPI\CustomerProfileIdType();
               #$profile->setCustomerProfileId("121212");
               #$profile->setCustomerPaymentProfileId("131313");
               #$profile->setCustomerAddressId("141414");
               #$subscription->setProfile($profile);
               
               //not sure subscription payment schedule can be updated - TEST before using 
               $interval = new AnetAPI\PaymentScheduleType\IntervalAType();
               $interval->setLength($freqVals[0]);
               $interval->setUnit($freqVals[1]);

               $paymentSchedule = new AnetAPI\PaymentScheduleType();
               $paymentSchedule->setInterval($interval);
               $subscription->setPaymentSchedule($paymentSchedule);
               
               $request = new AnetAPI\ARBUpdateSubscriptionRequest();
               $request->setMerchantAuthentication($merchantAuthentication);
               $request->setRefId($refID);
               $request->setSubscriptionId($txnID);
               $request->setSubscription($subscription);

               $controller = new AnetController\ARBUpdateSubscriptionController($request);
            }
         }
      break;
      case 'cancelRecurPmt':
         $request = new AnetAPI\ARBCancelSubscriptionRequest();
         $request->setMerchantAuthentication($merchantAuthentication);
         $request->setRefId($refID);
         $request->setSubscriptionId($txnID);
         $controller = new AnetController\ARBCancelSubscriptionController($request);
      break;
      case 'createAct': //https://developer.authorize.net/api/reference/index.html#customer-profiles-create-customer-profile
      case 'createActPmt':
         if($gwAction=='createActPmt' && $reqVars['ccNum']){ #error_log('new pmt'); //for now assuming ONLY CREDIT CARD payment types
            $creditCard = new AnetAPI\CreditCardType();
            $creditCard->setCardNumber($reqVars['ccNum']);
            $creditCard->setExpirationDate($reqVars['ccExpY'].'-'.$reqVars['ccExpM']);
            #$creditCard->setCardCode($reqVars['ccCVV']); //not stored in payment profile
            //Add the payment data to a paymentType object
            $pmtData = new AnetAPI\PaymentType();
            $pmtData->setCreditCard($creditCard);
            //Set the customer address ## 4-1-25, make sure we ONLY save the 5 digit zip code in CIM data.. might have some effect on the AVS testing?
            #$saveZip=empty($reqVars['country'])||$reqVars['country']=='United States'||$reqVars['country']=='US'?substr($reqVars['zip'],0,5):$reqVars['zip'];
            $saveZip=$reqVars['zip']; //9-25-25 - back to saving the entire zip since AVS mismatch is still an issue on CIM transactions
            $billTo = new AnetAPI\CustomerAddressType();
            $billTo->setFirstName($cName[0]);
            $billTo->setLastName($cName[1]);
            $billTo->setCompany($reqVars['company']);
            $billTo->setAddress($reqVars['address']);
            $billTo->setCity($reqVars['city']);
            $billTo->setState($reqVars['state']);
            $billTo->setZip($saveZip);
            $billTo->setCountry($reqVars['country']);
            $billTo->setPhoneNumber($reqVars['phone']);
            //Create a new CustomerPaymentProfile object
            $pmtProfile = new AnetAPI\CustomerPaymentProfileType();
            $pmtProfile->setCustomerType('individual');
            $pmtProfile->setBillTo($billTo);
            $pmtProfile->setPayment($pmtData);
            $pmtProfile->setDefaultPaymentProfile(true);
         }
         //check for new or existing user profile (may be existing for createActPmt routing)
         if($curUID){ #error_log('update existing account: '.$curUID); //update existing account
            $customerPmtProfile = new AnetAPI\CreateCustomerPaymentProfileRequest();
            $customerPmtProfile->setMerchantAuthentication($merchantAuthentication);
            $customerPmtProfile->setCustomerProfileId($curUID);
            $customerPmtProfile->setPaymentProfile($pmtProfile);
            $customerPmtProfile->setValidationMode("liveMode");
            $controller = new AnetController\CreateCustomerPaymentProfileController($customerPmtProfile); #error_log('update existing');
         }else{ //create new account
            $customerProfile = new AnetAPI\CustomerProfileType();
            $customerProfile->setDescription($reqVars['firstName'].' '.$reqVars['lastName']);
            $customerProfile->setMerchantCustomerId($_SESSION['usract']['id']?'acct_'.$_SESSION['usract']['id']:'noacct_'.rand(100000000,999999999));
            $customerProfile->setEmail($_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):($reqVars['email']?$reqVars['email']:''));
            //Create array of payment options and add to profile
            $pmtProfiles[] = $pmtProfile;
            $customerProfile->setPaymentProfiles($pmtProfiles);
            //create a profile shipping address
            if($reqVars['ship_address']){ 
               $customerShippingAddress = new AnetAPI\CustomerAddressType();
               $customerShippingAddress->setFirstName($reqVars['ship_firstName']);
               $customerShippingAddress->setLastName($reqVars['ship_lastName']);
               #$customerShippingAddress->setCompany();
               $customerShippingAddress->setAddress($reqVars['ship_address']);
               $customerShippingAddress->setCity($reqVars['ship_city']);
               $customerShippingAddress->setState($reqVars['ship_state']);
               $customerShippingAddress->setZip($reqVars['ship_zip']);
               $customerShippingAddress->setCountry($reqVars['ship_country']);
               //Create an array of shipping addresses and add to profile
               $shippingProfiles[] = $customerShippingAddress;
               $customerProfile->setShipToList($shippingProfiles);
            }
            //Assemble the complete transaction request
            $createProfile = new AnetAPI\CreateCustomerProfileRequest();
            $createProfile->setMerchantAuthentication($merchantAuthentication);
            $createProfile->setRefId($refID);
            $createProfile->setProfile($customerProfile);
            $controller = new AnetController\CreateCustomerProfileController($createProfile);
         }
      break;
      case 'updateActUSR': //https://developer.authorize.net/api/reference/index.html#customer-profiles-update-customer-profile
         //ONLY update the email address, since the name value is tied to the saved credit card
         $updateCustomerProfile = new AnetAPI\CustomerProfileExType();
         $updateCustomerProfile->setCustomerProfileId($_SESSION['usract']['gatewayUID']?$_SESSION['usract']['gatewayUID']:$reqVars['gatewayUID']);
         $updateCustomerProfile->setDescription("Updated on ".date("n/j/y",time()));
         $updateCustomerProfile->setEmail(decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']?$_SESSION['usract']['eAdd']:$reqVars['eAdd']));
         $request = new AnetAPI\UpdateCustomerProfileRequest();
         $request->setMerchantAuthentication($merchantAuthentication);
         $request->setRefId($refID);
         $request->setProfile($updateCustomerProfile);
         $controller = new AnetController\UpdateCustomerProfileController($request);
      break;
      case 'updateActCC': 
         $request = new AnetAPI\GetCustomerPaymentProfileRequest();
         $request->setMerchantAuthentication($merchantAuthentication);
         $request->setRefId($refID);
         $request->setCustomerProfileId($_SESSION['usract']['gatewayUID']?$_SESSION['usract']['gatewayUID']:$reqVars['gatewayUID']);
         $request->setCustomerPaymentProfileId($_SESSION['usract']['gatewayPID']?$_SESSION['usract']['gatewayPID']:$reqVars['gatewayPID']);
         $controller = new AnetController\GetCustomerPaymentProfileController($request);
         $response = $controller->executeWithApiResponse($apiEndpoint/*API_ENDPOINT*/);
         if($response == null || $response->getMessages()->getResultCode()!="Ok"){
            $processRes=array('error','Error '.$errorMessages[0]->getCode().': '.$errorMessages[0]->getText(),0);
         }else{
            $creditCard = new AnetAPI\CreditCardType();
            $creditCard->setCardNumber($reqVars['ccNum']);
            $creditCard->setExpirationDate($reqVars['ccExpY'].'-'.$reqVars['ccExpM']);
            #$creditCard->setCardCode($reqVars['ccCVV']); //not stored in payment profile
            //Add the payment data to a paymentType object
            $pmtData = new AnetAPI\PaymentType();
            $pmtData->setCreditCard($creditCard);
            $pmtProfile = new AnetAPI\CustomerPaymentProfileExType();
            $pmtProfile->setCustomerPaymentProfileId($_SESSION['usract']['gatewayPID']);
            $pmtProfile->setPayment($pmtData);	
            //start with the saved billing data - if Zip has changed start over with provided address data rather than update (only zip may be provided)
            $billTo = $response->getPaymentProfile()->getbillTo();
            $prevZip=substr($billTo->getZip(),0,5);
            if($reqVars['ccZip'] && $prevZip!=substr($reqVars['ccZip'],0,5)){$billTo = new AnetAPI\CustomerAddressType();/*error_log('new address');*/}
            if($reqVars['ccAddr']){$billTo->setAddress($reqVars['ccAddr']);}
            if($reqVars['ccCity']){$billTo->setCity($reqVars['ccCity']);}
            if($reqVars['ccState']){$billTo->setState($reqVars['ccState']);}
            if($reqVars['ccZip']){$billTo->setZip($reqVars['ccZip']);}
            if($cName){$billTo->setFirstName($cName[0]);$billTo->setLastName($cName[1]);}
            $pmtProfile->setBillTo($billTo);
            // Submit a UpdatePaymentProfileRequest
            $request = new AnetAPI\UpdateCustomerPaymentProfileRequest();
            $request->setMerchantAuthentication($merchantAuthentication);
            $request->setRefId($refID.'1');
            $request->setCustomerProfileId($_SESSION['usract']['gatewayUID']);
            $request->setPaymentProfile($pmtProfile);
            $controller = new AnetController\UpdateCustomerPaymentProfileController($request);
         }
      break;
      case 'updateActEFT': break;
      case 'deleteAct': break;
      case 'deleteActCC': break;
      case 'deleteActEFT': break;
   }

   //complete payment transaction request processing - shared by all immediate payment/refund/void actions
   if(strpos($gwAction,'pmt')===0){
      $txnReq = new AnetAPI\CreateTransactionRequest();
      $txnReq->setMerchantAuthentication($merchantAuthentication);
      $txnReq->setRefId($refID);
      $txnReq->setTransactionRequest($txnReqType);
      $controller = new AnetController\CreateTransactionController($txnReq);
   }

   //all calls will end here with the controller API call and some response value
   if(!$processRes && $controller){
      $response = $controller->executeWithApiResponse($apiEndpoint/*API_ENDPOINT*/);
      #ob_start();var_dump($response);$tmp=ob_get_clean();error_log($tmp);
      if($response==null){
         $processRes=array('error','Error: Unable to connect to payment gateway',0); $responseSet=1;
      }elseif($response->getMessages()->getResultCode()!="Ok"){
         if(strpos($gwAction,'pmt')===0){ //get transaction response for pmt types
            $tresponse = $response->getTransactionResponse();
            if($tresponse!=null && $tresponse->getErrors()!=null){
               $processRes=array('error','Error '.$tresponse->getErrors()[0]->getErrorCode().': '.$tresponse->getErrors()[0]->getErrorText(),0); 
            }
         }
         if(!$processRes){#errorLogArray($response);
            $errorMessages = $response->getMessages()->getMessage();
            if($errorMessages[0]->getCode()=='E00039' && ($gwAction=='createAct'||$gwAction=='createActPmt')){#error_log('error, process');
               $actID=0; $errMsg=$errorMessages[0]->getCode().': '.$errorMessages[0]->getText();
               if(strpos($errorMessages[0]->getText(),'ID')!==false){
                  $actStr=explode('ID',$errorMessages[0]->getText(),2);
                  $processRes=array('error','existingUID',intval(trim($actStr[1])));
               }elseif($gwAction=='createActPmt' && strpos($errorMessages[0]->getText(),'payment profile')!==false && $response->getCustomerPaymentProfileId()){
                  $processRes=array('success','',$response->getCustomerProfileId().'|'.$response->getCustomerPaymentProfileId());
               }
            }else{
               $processRes=array('error','Error '.$errorMessages[0]->getCode().': '.$errorMessages[0]->getText(),0);
            }
         }
      }else{ //general request was successful - return response values based on $gwAction
         switch($gwAction){
            case 'pmtVoid':
            case 'pmtRefund':
            case 'pmtProcess':
            case 'pmtProcessAuto':  //there may still be a failure in the transaction request
               $tresponse = $response->getTransactionResponse();
               if($tresponse==null || $tresponse->getMessages()==null){
                  if($tresponse!=null && $tresponse->getErrors()!=null){
                     $processRes=array('error','Error '.$tresponse->getErrors()[0]->getErrorCode().': '.$tresponse->getErrors()[0]->getErrorText(),0); 
                  }else{
                     $processRes=array('error','Error: Transaction Failed. Please try again.',0);
                  }
               }else{
                  $processRes=array('success','',$gwAction=='pmtProcess'&&$txnID?$tresponse->getRefTransId():$tresponse->getTransId());  #$tresponse->getAuthCode() #$tresponse->getResponseCode()
               }
            break;
            case 'createAct':
            case 'createActPmt':
               $processRes=array('success','',($curUID?$curUID:$response->getCustomerProfileId()).'|'.($curUID?$response->getCustomerPaymentProfileId():$response->getCustomerPaymentProfileIdList()[0]));
            break;
            case 'beginRecurPmt':
               $processRes=array('success','',$response->getSubscriptionId());
            break;
            case 'updateRecurPmt':
            case 'cancelRecurPmt':
            case 'updateActUSR':
            case 'updateActCC':
            case 'updateActEFT':
            case 'deleteAct':
            case 'deleteActCC':
            case 'deleteActEFT':
               $processRes=array('success','','');
            break;
         }
      }
   }

   //final output
   if(!$processRes){$processRes=array('error','Error: failed to process payment gateway request',0);}

   //replace Error E00003 with CVV code is missing (much more readable)
   if($processRes[0]=='error' && strpos($processRes[1],'Error E00003')!==false){
      $processRes[1]='Credit Card CVV Code Invalid. Please update via your user account.';
   }

   
#} //close function

	

?>