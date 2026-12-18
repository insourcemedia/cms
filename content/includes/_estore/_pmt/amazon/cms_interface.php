<?php ## AMAZON PAY integration - setup for Moore sites 9-14-22 ##
//https://developer.amazon.com/docs/amazon-pay-api-v2/introduction.html
//https://github.com/amzn/amazon-pay-api-sdk-php
//https://developer.amazon.com/docs/amazon-pay-api-v2/charge.html

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require_once(accessData('composer').'vendor/autoload.php');
#echo "SDK_VERSION=" . Amazon\Pay\API\Client::SDK_VERSION . "\n";

//retrieve GET values and process request if required
if(strpos($_SERVER['PHP_SELF'],'cms_interface.php')!==false && $_GET['rt']){ if(accessData('amz_prelog')){error_log('amzpay - cms_interface direct call');}
    $rt=alphaNumOnly($_GET['rt']);
    $arg=alphaNumOnly($_GET['arg'],'-',1,1);
    amazonPayAction($rt,$arg);
}

//function to process all amazon pay API calls
function amazonPayAction($rt,$arg=""){ if(accessData('amz_prelog')){error_log('amzpay - amazonPayAction, rt: '.$rt.', arg: '.$arg);}
    global $reqVars; 
    //unset($_SESSION['amz']);
        
    $merchID=accessData('amz_merchID');
    $storeID=accessData('amz_storeID');
    $pubKey=accessData('amz_pubKey');
    $prvKey=accessData('amz_prvKey');

    $amazonpay_config = array(
        #'sandbox'       => true,               // true (Sandbox) or false (Production) boolean (not needed if keys indicate sandbox of live)
        'public_key_id' => $pubKey,  // RSA Public Key ID (this is not the Merchant or Seller ID)
        'private_key'   => $prvKey, // Path to RSA Private Key (or a string representation)
        'region'        => 'us'                // Must be one of: 'us', 'eu', 'jp' 
    );

    #$headers = array('x-amz-pay-Idempotency-Key' => uniqid()); //used by some API calls below
    $headers = array('x-amz-pay-Idempotency-Key' => bin2hex(random_bytes(16))); //used by some API calls below - php 8+ 12-18-26

    $client = new Amazon\Pay\API\Client($amazonpay_config);

    switch($rt){
        case 'signature':
        case 'startCheckoutSession':
            if(!$arg){
               $arg='USALL';//default to USALL as the allowable shipping destination
               if(/*accessData('amz_canada')&&*/$_SESSION['masterPrefs']['canadaShipping']&&$_SESSION['cart']&&!$_SESSION['cart']['noShipCanada']){$arg='USCA';} //allow Canada shipping destination
               elseif(/*accessData('amz_global')&&*/$_SESSION['masterPrefs']['globalShipping']&&$_SESSION['cart']&&!$_SESSION['cart']['noShipGlobal']){$arg='';} //allow global shipping destination
            }
            //if a checkout session has already been initiated and shipping parameters have not been altered, use existing session data
            if($_SESSION['amz'] && $_SESSION['amz']['btn'] && $_SESSION['amz']['ship']==$arg){ if(accessData('amz_prelog')){error_log('amzpay - '.$rt.' : use saved session');}
                print $rt=='signature'?$_SESSION['amz']['btn']['signature']:json_encode($_SESSION['amz']['btn']); exit;
            }
            //setup initial payload
            $payload = array(
                'webCheckoutDetails' => array( //must ALWAYS be https protocol AND live URL (assume .com suffix for local config)
                    'checkoutReviewReturnUrl' => 'https://'.$_SERVER['HTTP_HOST'].(!accessData('liveServer')?'.com':'').'/estore-amazonpay?rt=review',
                    'checkoutResultReturnUrl' => 'https://'.$_SERVER['HTTP_HOST'].(!accessData('liveServer')?'.com':'').'/estore-amazonpay?rt=complete',
                    'checkoutCancelUrl' => 'https://'.$_SERVER['HTTP_HOST'].(!accessData('liveServer')?'.com':'').'/estore-amazonpay?rt=canceled'
                ),
                'storeId' => $storeID
            );
            //setup payload shipping address restrictions
            switch($arg){
                case 'NOSHIP': //no shipping at all
                break;
                case 'GLOBAL': //no restrictions
                break;
                case 'USCONT': //Continental US
                case 'USCONTNOTERR': //Continental US no territories
                case 'USNOTERR': //All US states no territories
                    $payload["deliverySpecifications"]["addressRestrictions"]["type"]="NotAllowed";
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["GB"]=new stdClass();
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["DE"]=new stdClass();
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["FR"]=new stdClass();
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["IT"]=new stdClass();
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["ES"]=new stdClass();
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["IN"]=new stdClass();
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["JP"]=new stdClass();
                    switch($arg){
                        case 'USNOTERR': $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["US"]["statesOrRegions"]=["PR"]; break;
                        case 'USCONT': $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["US"]["statesOrRegions"]=["AK","HI"]; break;
                        case 'USCONTNOTERR': $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["US"]["statesOrRegions"]=["AK","HI","PR"]; break;
                    }
                break;
                case 'USALL': //All US states and territories (default)
                case 'USCA': //US and Canada
                    $payload["deliverySpecifications"]["addressRestrictions"]["type"]="Allowed";
                    $payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["US"]=new stdClass();
                    if($arg=='USCA'){$payload["deliverySpecifications"]["addressRestrictions"]["restrictions"]["CA"]=new stdClass();}
                break;
            }
            #error_log('Payload:');errorLogArray($payload);
            //generate button signature - first check for existing signature match
            if(!$resultSignature=accessData('amz_signature',$arg)){$resultSignature = $client->generateButtonSignature($payload);/*error_log('generate new signature');*/}
            if($rt=='signature'){print $resultSignature; exit;} //return just the signature if requested
            //generate checkout session
            $resultCheckOut = $client->createCheckoutSession($payload, $headers); #errorLogArray($resultCheckOut);
            if($resultCheckOut['status']== 201){ //if successful, update the requestResult array with live data
                $requestResult = [
                    'error' => 0,
                    'msg' => null,
                    'signature' => $resultSignature,
                    'payload' => $payload
                ];
                //save the generated shipping restrictions and button setup array to session for possible reuse
                $_SESSION['amz']=array();
                $_SESSION['amz']['ship']=$arg;
                $_SESSION['amz']['btn']=$requestResult;
                $responseJSON=json_decode($resultCheckOut['response'],1); #errorLogArray($responseJSON); error_log($responseJSON['checkoutSessionId']);
                $_SESSION['amz']['checkoutSessionId_btn'] = $responseJSON['checkoutSessionId']; //this is NOT this final checkout session ID, only initial for the button (I guess)
            }else{
                //set default (error) result array
                $requestResult = [
                    'error' => 1,
                    'msg' => 'Error: cannot create checkout session',
                    'signature' => null,
                    'payload' => null
                ];
                //reset all session values
                amazonPayAction('reset','all');
            }
            //errorLogArray($_SESSION['amz']);
            print json_encode($requestResult);
        break;
        case 'updateCartShipAndPay':
            try{
                $_SESSION['amz']['checkoutSessionId']=$arg; //capture and save the live checkout session ID provided by the calling script (estore-amazonpay.php)
                $resultCheckOut = $client->getCheckoutSession($arg);
                $responseJSON=json_decode($resultCheckOut['response'],1);
                #print '<pre>'; print_r($responseJSON); print '</pre>'; exit;
                $acctName=explode(' ',$responseJSON['buyer']['name'],2);
                $acctEmail=encryptData(accessData('encstr'),strtolower(trim($responseJSON['buyer']['email'])),1);
                $_SESSION['cart']['pmtMethod']='amz';
                $_SESSION['amz']['acctName']=$responseJSON['buyer']['name'];
                $_SESSION['amz']['acctEmail']=$acctEmail;
                $_SESSION['amz']['pmtDescription']=$responseJSON['paymentPreferences'][0]['paymentDescriptor'];
                $_SESSION['cart']['billing']=array('firstName'=>$acctName[0],'lastName'=>$acctName[1]);
                $_SESSION['cart']['firstName']=$acctName[0];
                $_SESSION['cart']['lastName']=$acctName[1];
                //only add the email to the cart & billing if NOT shipping - otherwise show email input on shipping page as it is labeled as the receipt alert there
                if(!$_SESSION['cart']['shipOrder']){ 
                  $_SESSION['cart']['billing']['email']=$acctEmail;
                  $_SESSION['cart']['email']=$acctEmail; 
                }else{
                    $shipName=explode(' ',$responseJSON['shippingAddress']['name'],2);
                    $countryCode=!$responseJSON['shippingAddress']['countryCode']?'US':$responseJSON['shippingAddress']['countryCode'];
                    $countries=selectLists('','countryCodes','','retarray');
                    $_SESSION['cart']['shipping']=array(
                        'firstName'=>$shipName[0],
                        'lastName'=>$shipName[1],
                        'email'=>$acctEmail,
                        'address'=>$responseJSON['shippingAddress']['addressLine1'].(!$responseJSON['shippingAddress']['addressLine2']?'':"\r\n".$responseJSON['shippingAddress']['addressLine2'].(!$responseJSON['shippingAddress']['addressLine3']?'':' '.$responseJSON['shippingAddress']['addressLine3'])),
                        'city'=>$responseJSON['shippingAddress']['city'],
                        'state'=>$responseJSON['shippingAddress']['stateOrRegion'],
                        'zip'=>$responseJSON['shippingAddress']['postalCode'],
                        'phone'=>$responseJSON['shippingAddress']['phoneNumber'],
                        'country'=>$countries[$countryCode]
                    ); 
                    $updateShip=1;
                    require($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-updateTotals.php'); //update shipping options/costs based on this shipping address
                }
            }
            catch (\Exception $e){return $e;}
        break;
        case 'updateCheckoutSession':
            $payload = array(
                "paymentDetails"=>array(
                    "paymentIntent"=>($_SESSION['cart']['pmtStatus']=='auth'?"Authorize":"AuthorizeWithCapture"),
                    "canHandlePendingAuthorization"=>false,
                    "softDescriptor"=>($_SESSION['cart']['pmtStatus']=='sale'?substr($_SESSION['masterPrefs']['orgTitle'],0,16):''),
                    "chargeAmount"=>array(
                        "amount"=>$_SESSION['cart']['orderTotal'],
                        "currencyCode"=>"USD"
                    ) 
                ),
                "merchantMetadata"=>array(
                    "merchantReferenceId"=>$_SESSION['cart']['orderID'],
                    "merchantStoreName"=>$_SESSION['masterPrefs']['orgTitle'],
                    "noteToBuyer"=>"",
                    "customInformation"=>""
                )
            );
            try{
                $resultCheckOut=$client->updateCheckoutSession($_SESSION['amz']['checkoutSessionId'],$payload);
                $responseJSON=json_decode($resultCheckOut['response'],1);
                if($resultCheckOut['status']!==200){
                    return $responseJSON['message'];
                }else{
                    #print '<pre>'; print_r($responseJSON); print '</pre>'; exit;
                    if(!$_SESSION['amz']['amazonPayRedirectUrl']=$responseJSON['webCheckoutDetails']['amazonPayRedirectUrl']){
                        return 'Sorry, insufficient data available to complete Amazon checkout. Please select a different payment method or shipping address.';
                    }else{
                        header("Location: ".$_SESSION['amz']['amazonPayRedirectUrl']); exit;
                    }
                }
            }
            catch (\Exception $e){return $e;}
        break;
        case 'completeCheckoutSession':
            $payload = array(
                "chargeAmount"=> array(
                    "amount"=>$_SESSION['cart']['orderTotal'],
                    "currencyCode"=>"USD"
                )
            );
            try{
                $resultCheckOut = $client->completeCheckoutSession($_SESSION['amz']['checkoutSessionId'],$payload);
                $responseJSON=json_decode($resultCheckOut['response'],1);
                if($resultCheckOut['status']!==200){//an error here seems to kill the checkout session, so clear the cart pmt, ship and start over
                    amazonPayAction('reset','all');
                    return $responseJSON['message']?$responseJSON['message']:"Sorry, payment processing failed. Please try again."; 
                }else{
                    #print '<pre>'; print 'HTTP result status code: '.$resultCheckOut['status'].'<br /><br />'; print_r($responseJSON); print '</pre>'; exit;
                    $_SESSION['amz']['txnID']=$responseJSON['chargeId'].'|'.$responseJSON['checkoutSessionId'];#.'|'.$responseJSON['chargePermissionId'];//saved with the order
                    return ''; //make sure an empty string is returned, indicating success
                }
            }
            catch (\Exception $e){return $e;}
        break;
        case 'pmtProcess':
            $chargeID=explode('|',$arg['txnID']); if(!$chargeID[0]){return 'Payment capture failed - charge ID not found.';}
            $payload = array(
                "softDescriptor"=>substr($_SESSION['masterPrefs']['orgTitle'],0,16),
                "captureAmount"=>array(
                    "amount"=>$arg['pmtTotal'],
                    "currencyCode"=>"USD"
                )
            ); #error_log($chargeID[0]); errorLogArray($payload);
            try{
                $resultCheckOut = $client->captureCharge($chargeID[0], $payload, $headers); #errorLogArray($resultCheckOut);
                $responseJSON=json_decode($resultCheckOut['response'],1);
                if($resultCheckOut['status']!==200){
                    return $responseJSON['message']?$responseJSON['message']:"payment capture failed";
                }else{
                    //nothing to return if successful
                }
            }
            catch (\Exception $e){return $e;}
        break;
        case 'pmtRefund':
            $chargeID=explode('|',$arg['txnID']); if(!$chargeID[0]){return 'Payment refund failed - charge ID not found.';}
            if(!$reqVars['refundTotal']){return 'Payment refund failed - no refund amount specified.';}
            $payload=array(
                "chargeId"=>$chargeID[0],
                "softDescriptor"=>substr($_SESSION['masterPrefs']['orgTitle'],0,16),
                "refundAmount"=>array(
                    "amount"=>$reqVars['refundTotal'],
                    "currencyCode"=>"USD"
                )
            );
            try{
                $resultCheckOut = $client->createRefund($payload, $headers);
                $responseJSON=json_decode($resultCheckOut['response'],1);
                if($resultCheckOut['status']!==201 && $resultCheckOut['status']!==200){//should only return 200 if retried with same idempotency key 
                    return $responseJSON['message']?$responseJSON['message']:"payment refund failed";
                }else{
                    //nothing to return if successful
                }
            }
            catch (\Exception $e){return $e;}
        break;
        case 'pmtVoid': if(accessData('amz_prelog')){error_log('amzpay - void start, txnID: '.$arg['txnID']);}
            $chargeID=explode('|',$arg['txnID']); if(!$chargeID[0]){return 'Payment void failed - charge ID not found.';}
            $payload=array("cancellationReason"=>"Order #".$arg['orderID']." charge cancelled by ".$_SESSION['masterPrefs']['orgTitle']);
            try{
                $resultCheckOut = $client->cancelCharge($chargeID[0], $payload); if(accessData('amz_prelog')){error_log('amzpay - void response raw:');errorLogArray($resultCheckOut);}
                $responseJSON=json_decode($resultCheckOut['response'],1); if(accessData('amz_prelog')){error_log('amzpay - void response JSON:');errorLogArray($responseJSON);}
                if($resultCheckOut['status']!==200){
                    return $responseJSON['message']?$responseJSON['message']:"payment void failed";
                }else{
                    //nothing to return if successful
                }
            }
            catch (\Exception $e){return $e;}
        break;
        case 'reset': #error_log('amzpay reset - clear relevant session variables');
            unset($_SESSION['amz']);
            if($arg=='all'){
                unset($_SESSION['cart']['pmtMethod']);
                unset($_SESSION['cart']['firstName']);
                unset($_SESSION['cart']['lastName']);
                $_SESSION['cart']['billing']=array();
                //$_SESSION['cart']['shipping']=array();
            }
        break;
        case 'getCheckoutSession':
            $resultCheckOut = $client->getCheckoutSession($arg);
            $responseJSON=json_decode($resultCheckOut['response'],1);
            print '<pre>'; print_r($resultCheckOut); print '</pre>';
        break;
        case 'getCharge':
            $resultCheckOut = $client->getCharge($arg);
            $responseJSON=json_decode($resultCheckOut['response'],1);
            print '<pre>'; print_r($resultCheckOut); print '</pre>';
        break;
    }
}

?>