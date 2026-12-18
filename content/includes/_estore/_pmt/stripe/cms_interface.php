<?php
### PROCESS TRANSACTIONS VIA STRIPE API OR ELEMENTS (forms) - THE API CALLS are used by gatewayPmtProcess() FUNCTION ###

### PHP SDK: https://github.com/stripe/stripe-php ###

### INTEGRATION DOCS ###
# https://docs.stripe.com/upgrades (API version updates)
# https://stripe.com/docs/api/events/types
# https://stripe.com/docs/webhooks/quickstart
# https://stripe.com/docs/payments/payment-intents
# https://stripe.com/docs/api/payment_intents/object
# https://stripe.com/docs/api/payment_intents/update?lang=php
# Instructions to programmatically create a webhook URL: https://docs.stripe.com/api/webhook_endpoints/object
# https://docs.stripe.com/api/idempotent_requests
# https://docs.stripe.com/payments/build-a-two-step-confirmation
# https://docs.stripe.com/elements/appearance-api

### enable APPLE PAY AND GOOGLE PAY by verifying the site using the stripe integration via Stripe Dashboard > Settings > Payment methods > Payment method domains (https://dashboard.stripe.com/settings/payment_method_domains) ### 

# https://dashboard.stripe.com/webhooks <- location of webhook setup within Stripe dashboard
# https://<website>/content/includes/_estore/_pmt/stripe/cms_interface.php?gwact=webhooks <- sample webhooks URL for local site

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
            
//require_once(accessData('composer')."vendor/autoload.php"); //OUT OF DATE
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/stripe/stripe-php/init.php");
//reset/check variables
$gwAction=$gwAction??alphaNumOnly($_GET['gwact'],"\_\.",1,1); //gwAction string needs to allow underscores 
$gwPmtType=strtolower(!empty($gwPmtType)?$gwPmtType:(!empty($_GET['gwptp'])?alphaNumOnly($_GET['gwptp'],0,1,1):'payment')); //2-22-23 BFC added to route to separate Stripe account for donations 
$gwPmtPath=strtolower(!empty($gwPmtPath)?$gwPmtPath:(!empty($_GET['gwpth'])?alphaNumOnly($_GET['gwpth'],0,1,1):'form')); //10-17-23 HBB added to allow form or cart processing 
$gwPmtAcct=strtolower(!empty($gwPmtAcct)?$gwPmtAcct:(!empty($_GET['gwact'])?alphaNumOnly($_GET['gwpac'],0,1,1):'main')); //9-3-325 BLC added to allow different stripe accounts  
$gwPmtCt=intval(!empty($gwPmtCt)?$gwPmtCt:(!empty($_GET['gwpct'])?$_GET['gwpct']:1)); //9-17-25 BLC added to allow subscription/installment payment setup
$gwPmtInt=strtolower(!empty($gwPmtInt)?$gwPmtInt:(!empty($_GET['gwint'])?alphaNumOnly($_GET['gwint'],0,1,1):'month')); //9-17-25 BLC added to allow subscription/installment payment setup
$gwPmtSt=intval(!empty($gwPmtSt)?$gwPmtSt:(!empty($_GET['gwpst'])?$_GET['gwpst']:0)); //9-17-25 BLC added to allow subscription/installment payment setup
$gwPmtVar=alphaNumOnly(!empty($gwPmtVar)?$gwPmtVar:($_GET['gwvar']??""),0,1,1); //12-8-26 BLC added to allow a variable that may be used somewhere below - for bank only payment option for instance
$gwCurCode=strtolower($gwPmtPath=='cart'&&!empty($_SESSION['cart']['pmtCurrency'])?$_SESSION['cart']['pmtCurrency']:(!empty($_SESSION['masterPrefs']['currencyCodeDisp'])?$_SESSION['masterPrefs']['currencyCodeDisp']:'USD')); //7-8-24 HODAG
$gwTwoStep=$gwPmtPath=='cart'&&empty(accessData('stripe_postcheckout'))?1:0;
$gwCredsArg=$gwPmtType.'|'.$gwPmtAcct;

#error_log('gwAction: '.$gwAction.', gwPmtType: '.$gwPmtType.', gwPmtPath: '.$gwPmtPath.', gwPmtAcct: '.$gwPmtAcct.', gwPmtCt: '.$gwPmtCt.', gwCurCode: '.$gwCurCode.', gwTwoStep: '.$gwTwoStep.', gwCredsArg: '.$gwCredsArg.', gwPmtVar: '.$gwPmtVar);
if($gwAction=='webhooks'){
   \Stripe\Stripe::setApiKey(accessData('gatewayPIN',$gwCredsArg,'stripe')); //set API access for webhooks use - third parameter ensures use of stripe creds for multi-processor sites (HODAG) 
}else{
   #error_log('gwCredsArg: '.$gwCredsArg.', key: '.accessData('gatewayPIN',$gwCredsArg,'stripe'));
   $stripe = new \Stripe\StripeClient(accessData('gatewayPIN',$gwCredsArg,'stripe')); //setup stripe client for all other processes - third parameter ensures use of stripe creds for multi-processor sites (HODAG)
}

switch($gwAction){
   case 'pmt_error':
      if(!empty($_SESSION['cart']['stripe']['pmtIntID'])){ #error_log('cancel pmt intent');
         $stripe->paymentIntents->cancel($_SESSION['cart']['stripe']['pmtIntID'],[]);
          unset($_SESSION['cart']['stripe']['pmtIntID']);
       }
       $pmtArgs=array(
          'alert'=>$_GET['alert']??'',
          'action'=>$_GET['action']??'',
          'method'=>'Stripe',
          'acctID'=>$_SESSION['usract']['id']??0,
          'path'=>$_GET['path']??'',
          'status'=>$_GET['status']??'failed',
          'orderID'=>$_SESSION['cart']['orderID']??0,
          'txnID'=>$_GET['txnID']??0
       );
       txnFailAlert($pmtArgs);
       exit;
   break;
   case 'webhooks': #error_log('webhooks called');  //https://docs.stripe.com/webhooks
      #https://bfciaei.org/content/includes/_estore/_pmt/stripe/cms_interface.php?gwact=webhooks&gwtp=donations <- 2-20-23 - extra parameter for donations processing (not sure we're using this?)
      $endpoint_secret = accessData('gatewayWebhookKey',$gwCredsArg,'stripe'); //local CLI webhook key moved to _setup_enc.php - see SMEI
      $payload = @file_get_contents('php://input');
      $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
      $event = null;
      #error_log('stripe webhooks - payload: '.$payload.', sig header: '.$sig_header.', sec: '.$endpoint_secret);

      try { 
         #$event = \Stripe\Event::constructFrom(json_decode($payload, true));
         $event = \Stripe\Webhook::constructEvent( //https://docs.stripe.com/webhooks#verify-official-libraries
            $payload, $sig_header, $endpoint_secret
         );
      } catch(\UnexpectedValueException $e) { #error_log('stripe webhooks - invalid payload');
         // Invalid payload
         http_response_code(400);
         echo json_encode(['Error parsing payload: ' => $e->getMessage()]);
         exit();
      } catch(\Stripe\Exception\SignatureVerificationException $e) { #error_log('stripe webhooks - invalid signature');
         // Invalid signature
         http_response_code(400);
         echo json_encode(['Error verifying webhook signature: ' => $e->getMessage()]);
         exit();
      }

      #error_log('webhooks type: '.$event->type.', id: '.$event->data->object->id);
      // Handle the event - update the forms or orders databases with the status of this payment - check both databases for the matching txnID
      $retPmtStatus="";
      switch ($event->type) {
         case 'payment_intent.canceled':
         case 'payment_intent.payment_failed': if(!$retPmtStatus){$retPmtStatus='failed';}
         case 'payment_intent.requires_action':
         case 'payment_intent.processing': if(!$retPmtStatus){$retPmtStatus='pending';}
         case 'payment_intent.succeeded': if(!$retPmtStatus){$retPmtStatus='sale';}
            if($txnID=$event->data->object->id){ #$txnID='pi_3KtfmnGngRvB0M0s0N4yWgcD';
               if(!empty(accessData('formBuilderPayments')) && table_exists('_form_data')){
                  if($fmRow=processDB("queryAssoc","SELECT fd.pswd,fs.lookupURL FROM _form_data fd JOIN _form_setup fs ON fd.formID=fs.id WHERE (fd.txnGateway='' OR fd.txnGateway='stripe') AND fd.txnID='".escapeString($txnID)."' LIMIT 1")){
                     basicCurlCall(siteHostURL()."/forms/".$fmRow['lookupURL']."?pv=1&fPrc=pmtpostok&frPwd=".$fmRow['pswd'].'&txnID='.$txnID.'&txnGateway=stripe&pmtStatus='.$retPmtStatus.'&pmtRep=webhook'); 
                  }
               }
               //NOTE - there should never be an issue with double user alerts here, since an order record will not yet exist if the webhook call beats the normal synchronous submission process
               if(table_exists('_estore_transactions')){
                  if($oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE (txnGateway='' OR txnGateway='stripe') AND `orderID`='".escapeString($txnID)."' LIMIT 1")){
                     //MODIFIED FROM paypal_PDT_IPN.php script
                     //only update the database if the current order is NOT already marked completed - ie, pmtStatus==sale or auth, OR if this is an IPN update, and it indicates the transaction has been killed - IE a VOID, REVERSE, ETC...
                     $markAsComplete=strpos('sale auth nocharge',$retPmtStatus)!==false?1:0;
                     $alreadyComplete=strpos('sale auth nocharge',$oRow['pmtStatus'])!==false?1:0;
                     if(!$alreadyComplete || !$markAsComplete){		
                        //update the order status
                        $processRes=updateOrderStatus('stripe',$retPmtStatus,$oRow['id'],"_estore_transactions",array());
                        //ONLY send a transaction complete receipt, update the user accounts and/or reduce inventory IF the transaction is fully complete - and only do this ONCE
                        if($processRes[0]=='success' && $markAsComplete && !$alreadyComplete){
                           //if the system tracks inventory, update the inventory here - we do NOT track any inventory reduction failure here
                           if($processRes[0]=='success'){/*$processRes=*/reduceInventory(unserialize($oRow['items'],['allowed_classes'=>false]),'onsite',$processRes);}
                           //if the system uses shop user accounts, update the user account here
                           if($processRes[0]=='success'){$processRes=updateTxnUserAcct($oRow['orderID'],'onsite',$processRes);}
                           //generate an email receipt for this order
                           if($processRes[0]=='success'){$processRes=generateTxnEmail('receipt','orderID',$oRow['orderID'],$processRes);}
                        }
                     }
                  }
               }
            }
         break;
         case 'charge.captured': break; //called after pmtProcess processed below
         case 'charge.refunded': break; //called after pmtRefund processed below
         case 'refund.created': break;
         //subscription webhooks - https://docs.stripe.com/billing/subscriptions/webhooks // https://docs.stripe.com/api/events/object // https://docs.stripe.com/api/invoices/object
         case 'subscription_schedule.created': 
         case 'subscription_schedule.updated':
         case 'subscription_schedule.canceled':
         case 'subscription_schedule.completed': 
         case 'customer.subscription.created': 
         case 'customer.subscription.updated':
         case 'customer.subscription.deleted': 
         case 'invoice.created':
         case 'invoice.updated':
         case 'invoice.paid': 
         case 'invoice.payment_action_required':
         case 'invoice.payment_succeeded': 
         case 'invoice.payment_failed': 
            ## 9-22-25 - NEED TO COMPLETE THIS INTEGRATION FOR MANAGEMENT OF INSTALLMENT / SUBSCRIPTION PAYMENTS ##
            #if($_SESSION['masterPrefs']['stripeUserAcctURL']){} //on failed invoice/subscription payments, ask the user to update payment method
            ob_start(); print "STRIPE WEBHOOK: ".$event->type." at ".date("n/j/y g:ia",time())."\n"; print_r($event->data->object); $stripeEvt=ob_get_clean();
            error_log($stripeEvt);
            file_put_contents($_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/stripe_webhooks.txt',$stripeEvt."\n\n\n",FILE_APPEND); 
         break;
         default:
            echo 'Received unknown event type ' . $event->type;
         break;
      }
      http_response_code(200);
      exit; //exit when webhooks processing is complete
   break;
   ###############################################
   ### ACTIONS FOR STRIPE ELEMENTS INTEGRATION ###
   ###############################################
   //payment inputs setup - expected variables: $gwTitle, $gwPmtType, $gwRetURL, ($gwTbl, $gwRec, $gwCol, $gwCostCol for forms)
   case 'pmt_token': //payment element only - NOT payment intent (2 step checkout)
   case 'pmt_client': //payment element AND payment intent (1 step checkout)
   case 'pmt_process': //payment intent setup using previously generated token (2 step checkout)
   case 'pmt_post': //payment validation check - expected variables: $gwTitle, $gwPmtType, $gwRetURL
      //error_log('setup '.$gwAction);
      //reverse the script closing tag since headerJS is assuming javascript elements that would appear inside a <script> - also add a new <script> block in case any further headerJS is added after this point
      $GLOBALS['headerJS'].='</script><script src="https://js.stripe.com/basil/stripe.js"></script><script>'; #<script src="https://js.stripe.com/v3/"></script> ?>
      <div id="stripe_stop_events"></div>
      <div id="stripe_checkout_container" class="stripe_<?php print $gwAction; ?>">
         <?php print $gwTitle; //add a title if provided ?>
         <div id="stripe_pmt_container">
            <div id="stripe_alert" class="fbAlert"></div>
            <div id="stripe_pmt" class="stripe_loading"></div>
            <?php if($gwAction!='pmt_token'){ ?>
            <div id="stripe_pmt_action">
               <div id="stripeSubmit">
                  <a href="javascript:void(0);" class="<?php print $gwPmtPath=='form'?'cssBtn1':'shopBtn1'; ?> fbSubmitBtn<?php if($gwAction=='pmt_post'||$gwAction=='pmt_process'){ ?> cssBtnBack<?php } ?>" <?php 
                  print $gwAction=='pmt_client'?'onclick="'.($gwPmtCt>1?'stripeSubscribeSetup();':'stripePmtSubmit();').'">'.($gwPmtCt>1?($gwPmtSt>time()?'Setup':'Begin').' '.($gwPmtCt==999?'Subscription':'Payments'):'Complete Payment').
                  ($gwPmtPath=='form'?'':' <span class="shopBtnArrows">&#x203a;</span>'):'onclick="stripePmtBack();">'.($gwPmtPath=='form'?'Return To Form':'Back To '.($gwAction=='pmt_process'?'Billing':'Review')); ?></a>
               </div>
               <div id="stripeSubmitting" style="display:none;"><div class="fbSubmitting"><div>Processing...</div>
               </div>
            </div>
            <?php } ?>
         </div>
      </div>
      <script>
         const pmtPath = "<?php print $gwPmtPath; ?>";
         const pmtType = "<?php print $gwPmtType; ?>";
         const pmtAcct = "<?php print $gwPmtAcct; ?>";
         const pmtVar = "<?php print $gwPmtVar; ?>";
         const pmtCt = <?php print $gwPmtCt; ?>; //console.log('pmtCt: '+pmtCt);
         const pmtSt = <?php print $gwPmtSt; ?>;
         const pmtSubsc = pmtCt==999?1:0;
         const pmtSched = pmtCt>1 && pmtCt<999?1:0; //console.log('pmtSched: '+pmtSched);
         const pmtInt =  "<?php print $gwPmtInt; ?>";
         const nextStepURL = "<?php print $gwRetURL; ?>";
         const curStep = "<?php print $gwAction; ?>";
         const stripe = Stripe("<?php print accessData('gatewayKey',$gwCredsArg,'stripe'); ?>");
         const order = [{tbl:"<?php print $gwTbl; ?>",col:"<?php print $gwCol ?>",rec:"<?php print $gwRec; ?>",cost:"<?php print $gwCostCol; ?>" }]; //only used for form submissions - cart data is pulled from session
         let elements;
         
         switch(curStep){
            case 'pmt_token': stripePmtInitialize(1); break;
            case 'pmt_client': stripePmtInitialize(pmtSched||pmtSubsc?1:2); break;
            case 'pmt_process': stripePmtInitialize(3); break;
            case 'pmt_post': stripeCheckStatus(); break; 
         }
          
         //Fetches a payment intent and captures the client secret
         async function stripePmtInitialize(pmtStep){ //console.log('stripePmtInitialize, pmtStep: '+pmtStep);
            if(pmtStep==1){ //pmt_token & subscription pmt_client - payment inputs only, payment intent will come after review (2 step checkout) OR after subscription setup
               options = {
                  mode: pmtSched?'setup':(pmtSubsc?'subscription':'payment'), 
                  currency: '<?php print $gwCurCode; ?>'
                  //appearance: {/*...*/}, /*https://docs.stripe.com/elements/appearance-api*/
               };
               if(!pmtSched){ //amount is not expected in setup only mode (payment scheduling)
                  options.amount=<?php print ($gwPmtPath=='form'?($reqVars['fb'.ucfirst($gwCostCol)]):$_SESSION['cart']['orderTotal'])*100; ?>
               }
               if(pmtVar=='ach'){
                  options.paymentMethodTypes=['us_bank_account'];
                  //options.allowedPaymentMethodTypes=['us_bank_account']; //this is used in stripe js versions after basil
               }
               elements = stripe.elements(options);
            }else{ //non-subscription pmt_client and pmt_process - payment intent setup with clientSecret
               var { clientSecret } = await fetch("/content/includes/_estore/_pmt/stripe/cms_interface.php?gwact=pmt_intent&gwpth="+pmtPath+"&gwptp="+pmtType+"&gwpac="+pmtAcct+"&gwpct="+pmtCt+"&gwint="+pmtInt+"&gwpst="+pmtSt+"&gwvar="+pmtVar, {
                  method: "POST",
                  headers: { "Content-Type": "application/json" },
                  body: JSON.stringify({ order }),
               }).then((r) => r.json());
            }
            if(pmtStep==2){ //pmt_client - create payment inputs element with payment intent (1 step checkout)
               elements = stripe.elements({ clientSecret });
            }
            if(pmtStep==3){ //pmt_process - generate payment intent and confirm payment using clientSecret and confirmation token (2 step checkout)
               stripePmtSubmit(clientSecret);
            }else{ //pmt_client and pmt_token - mount payment inputs interface
               //shared config
               configObj={};
               if(pmtVar=='ach'){ //not needed since the paymentMethodTypes was fixed above, except link supression could be needed since it saves bank data
                  configObj={
                     wallets: {
                     applePay: 'never',
                     googlePay: 'never',
                     link: 'never',
                  }};
               }
               const paymentElement = elements.create('payment',configObj); 
               paymentElement.mount("#stripe_pmt");
               paymentElement.on('ready',function(){
                  $("#stripe_pmt").removeClass('stripe_loading');
                  $("#stripe_pmt_action").css({visibility:"visible"});
               });
               <?php # NOT WORKING - 'change' event is triggered when paymentElement is loaded, not user input
               /* https://docs.stripe.com/js/element/events/on_change?type=paymentElement  ?>
               if(pmtStep==1){ //pmt_token - if any changes are made to the payment data, clear any existing saved token data so a new token is generated
                  paymentElement.on('change', function(event){ console.log('changed');
                     $("#stripeToken").val('');
                  });
               } */
               ?>
            }
         }
         //https://docs.stripe.com/payments/accept-a-payment-deferred?platform=web&type=subscription
         async function stripeSubscribeSetup(){
            stripeSubmitToggle(1); 
            // Trigger form validation and wallet collection
            const {error:submitError} = await elements.submit();
            if(submitError){stripeMessage(submitError.message); stripeSubmitToggle(0); return;}
            // Create the subscription - for scheduled finite installments, start with an intent setup here
            gActRt=pmtSched?'pmt_setup':'pmt_subscribe';
            var {error:setupError, type, clientSecret, subscID} = await fetch("/content/includes/_estore/_pmt/stripe/cms_interface.php?gwact="+gActRt+"&gwpth="+pmtPath+"&gwptp="+pmtType+"&gwpac="+pmtAcct+"&gwpct="+pmtCt+"&gwint="+pmtInt+"&gwpst="+pmtSt+"&gwvar="+pmtVar, {
               method: "POST",
               headers: { "Content-Type": "application/json" },
               body: JSON.stringify({ order }),
            }).then((r) => r.json());
            //const {error:setupError, type, clientSecret} = await res.json(); //console.log(setupError);
            if(setupError){stripeMessage(setupError); stripeSubmitToggle(0); return;}
            const confirmIntent = type === "setup" ? stripe.confirmSetup : stripe.confirmPayment;
            // Confirm the Intent using the details collected by the Payment Element
            const {error:confirmError} = await confirmIntent({
               elements,
               clientSecret,
               confirmParams: {
                  return_url: nextStepURL+"&txnCk=1"+(!pmtSched?'&subscID='+subscID:''), //payment confirmation page
               },
            });
            //This point will only be reached if there is an immediate error when confirming the payment. Otherwise, your customer will be redirected to return_url
            //For some payment methods like iDEAL, your customer will be redirected to an intermediate site first to authorize the payment, then redirected to the return_url
            if(confirmError){stripeMessage(confirmError.message,1);}
            stripeSubmitToggle(0);
         }

         //Process payment submission
         async function stripePmtSubmit(clientSecret){//console.log('stripePmtSubmit, clientSecret: '+clientSecret); //return;
            stripeSubmitToggle(1);
            if(typeof clientSecret=='undefined'){ //using elements inputs to confirm payment (1 step checkout)
               var {error} = await stripe.confirmPayment({
                  elements,
                  confirmParams: {
                     return_url: nextStepURL+"&txnCk=1", //payment confirmation page
                  },
               });
            }else{ //use clientSecret andconfirmation token to confirm payment (2 step checkout)
               var {error} = await stripe.confirmPayment({
                  clientSecret,
                  confirmParams: {
                     confirmation_token: '<?php print $_SESSION['cart']['stripe']['confToken']; ?>',
                     return_url: nextStepURL+"&txnCk=1",
                  },
               });
            }
            //This point will only be reached if there is an immediate error when confirming the payment. Otherwise, your customer will be redirected to return_url
            //For some payment methods like iDEAL, your customer will be redirected to an intermediate site first to authorize the payment, then redirected to the return_url
            if(error.type === "card_error" || error.type === "validation_error"){
               stripeMessage(error.message,1);
            }else{
               stripeMessage("An unexpected card validation error occured. <br>Please try again.",1);
            }
            stripeSubmitToggle(0);
         }
         
         //Fetches the payment intent status after payment submission
         async function stripeCheckStatus(){ //console.log('stripeCheckStatus');
            pfx=pmtSched?"setup":"payment"; //console.log('pfx: '+pfx);
            const clientSecret = new URLSearchParams(window.location.search).get(pfx+"_intent_client_secret");
            const intentID = new URLSearchParams(window.location.search).get(pfx+"_intent");
            if(pmtSubsc){var subscID = new URLSearchParams(window.location.search).get("subscID");}
            if(!clientSecret){
               stripeMessage("Unable to validate payment. <br>Please try again.",1); 
               return;
            }
            if(pmtSched){//console.log('retrieveSetupIntent');
               var { setupIntent:intentObj } = await stripe.retrieveSetupIntent(clientSecret);
            }else{
               var { paymentIntent:intentObj } = await stripe.retrievePaymentIntent(clientSecret);
            }
            //alert('status: '+intentObj.status+', id: '+intentObj.id); console.log(intentObj);//return;
            switch (intentObj.status) {
               case "succeeded":
               case "processing": 
               case "requires_capture":
                  //setup payment schedule now that account payment method has been established
                  if(pmtSched){
                     pmtID=intentObj.payment_method; //send the newly created payment method ID back to setup as the default payment method on the account
                     var {error:schedError, schedID} = await fetch("/content/includes/_estore/_pmt/stripe/cms_interface.php?gwact=pmt_schedule&gwpth="+pmtPath+"&gwptp="+pmtType+"&gwpac="+pmtAcct+"&gwpct="+pmtCt+"&gwint="+pmtInt+"&gwpst="+pmtSt+"&gwvar="+pmtVar+"&pmtID="+pmtID, {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({ order }),
                     }).then((r) => r.json());
                     if(schedError){
                        stripeMessage(schedError,1);
                        stripeSubmitToggle(0);
                        return;
                     }
                  } 
                  top.location.href=nextStepURL+"&txnID="+(pmtSched?schedID:(pmtSubsc?subscID:intentID)); return;
               break;
               case "requires_payment_method":
                  stripeMessage("Your payment was not successful, please try again.",1);
               break;
               default:
                  stripeMessage("Something went wrong, please try again.",1);
               break;
            }
         }
         
         async function stripeGetConfirmationToken(){ //console.log('stripeGetConfirmationToken'); //called during estore-billing.php form processing - complete submission here since this has async processes
            let retOK=1;
            $(".shopNavBtnsDiv").css("display","none");
            $(".shopNavSubmittingDiv").css("display","block");
            //trigger form validation and wallet collection
            var {error: submitError} = await elements.submit();
            //console.log('show errors'); console.log(error); console.log(submitError);
            if(submitError){
               stripeMessage(submitError.message,1);
               retOK=0;
            }
            //if no error, generate the ConfirmationToken using the details collected by the Payment Element
            if(retOK==1){
               var {error, confirmationToken} = await stripe.createConfirmationToken({
                  elements,
                  params: {
                     payment_method_data: {
                        billing_details: {
                           name: $("#firstName").val()+' '+$("#lastName").val(),
                        }
                     }
                  }
               });
               //console.log(error);
               //error flagged here means there's an immediate error when creating the ConfirmationToken. (ex. payment details incomplete)
               if(error){
                  stripeMessage(error.message,1);
                  retOK=0;
               }
            }
            //if still here, confirmation token is good, so save it and continue to the review screen
            if(retOK==1){
               //console.log(confirmationToken);return false; //confirmationToken is an object with all pmt selection data - https://docs.stripe.com/api/confirmation_tokens
               $("#stripeToken").val(confirmationToken.id);
               $("#stripePmtType").val(confirmationToken.payment_method_preview.type); //card, link, us_bank_account, etc
               //$("#stripeTokenObj").val(JSON.stringify(confirmationToken)); // saving full object, data in case needed for other purposes - NOT USED FOR NOW  - also available in pmt_review step
               $("#fData").val(1);
               document.pForm.submit();
            }else{ //error flagged so reset submission buttons
               $(".shopNavBtnsDiv").css("display","block");
               $(".shopNavSubmittingDiv").css("display","none");
            }
         }

         function stripePmtBack(){
            if(pmtPath=='form'){
               pwd=nextStepURL.split('frPwd=')[1];
               top.location.href=nextStepURL.split('?')[0]+'?pv=1&adm=1&frPwd='+pwd;
            }else{
               top.location.href=curStep=='pmt_process'?'/estore-billing':'/estore-review';
            }
            return;
         }

         function stripeMessage(msg,sendAlert){//console.log('stripeMessage, msg: '+msg+', sendAlert: '+sendAlert);
            $("#stripe_alert").html(msg).css('display','block'); //alert(msg);
            $(".stripe_hide_on_error").css('display','none');
            //show back to payment form button if needed
            if(curStep=='pmt_post'||curStep=='pmt_process'){
               $("#stripe_pmt").css('display','none');
               $("#stripe_pmt_action").css({visibility:"visible"});
            }
            if(sendAlert==1){
               $.get("/content/includes/_estore/_pmt/stripe/cms_interface.php",{'gwact':'pmt_error','alert':msg,'action':curStep,'path':pmtPath},function(data){});
            }
            $(document).ready(function(){scrollToNavAware("stripe_checkout_container");});
         }

         function stripeSubmitToggle(dir){//console.log('stripeSubmitToggle, dir: '+dir);
            $("#stripeSubmit").css({display:(dir==1?'none':'block')});
            $("#stripeSubmitting").css({display:(dir==1?'block':'none')}); //console.log('stripeSubmitting: '+$("#stripeSubmitting").css('display'));
         }
      </script>
      <?php //don't exit here since this is pulled as an include and the calling script must continue to execute - just make sure no additional code is executed below after JS setup
   break;
   case 'pmt_intent': //generate a paymentIntent object and return the clientSecret
   case 'pmt_setup': //generate a setupIntent object and return the clientSecret
   case 'pmt_subscribe': //generate a subscription and return clientSecret
   case 'pmt_schedule': //generate a subscription schedule using payment on file - nothing returned (step 2 process after pmt_setup)
      header('Content-Type: application/json');
      try {
         // retrieve JSON from POST body
         $jsonStr = file_get_contents('php://input'); //error_log($jsonStr);
         $jsonObj = json_decode($jsonStr);
         //12-9-26 BLC - setup shared ACH only payment options for possible use below
         $achOnlyOpts=[ 
            'payment_method_types' => ['us_bank_account'],
            #'allowed_payment_method_types' => ['us_bank_account'], //this is used in stripe js versions after basil
            'payment_method_options' => [
               'us_bank_account' => [
                  'verification_method' => 'automatic', //'automatic' (instant + micro-deposit fallback), 'instant', or 'microdeposits'
                  'financial_connections' => [
                     'permissions' => ['payment_method'] //Request only what you need; 'payment_method' is required to debit
                  ]
               ]
            ]
         ];
         //retrieve details from form submission or cart session
         if($gwPmtPath=='form'){  #error_log('still here 1');
            $oRow=processDB("queryAssoc","SELECT * FROM `".escapeString($jsonObj->order[0]->tbl)."` WHERE `".escapeString($jsonObj->order[0]->col)."`='".escapeString($jsonObj->order[0]->rec)."' LIMIT 1");
            $total=$oRow?floatval($oRow[$jsonObj->order[0]->cost])*100:0;
            $fRow=processDB('queryAssoc',"SELECT fs.title, fd.* FROM _form_setup fs JOIN _form_data fd ON fd.formID=fs.id WHERE fd.".escapeString($jsonObj->order[0]->col)."='".escapeString($jsonObj->order[0]->rec)."' LIMIT 1");
            $orderID=$fRow['pswd'];
            $uName=!empty($fRow['name'])?$fRow['name']:'';
            $uEmail=!empty($fRow['eAdd'])?$fRow['eAdd']:'';
            $orderTitle=$fRow['name'].' - '.($fRow['pmtMsg']?$fRow['pmtMsg']:$fRow['title']); //pmtMsg added 3-9-23 for BFC
         }elseif($gwPmtPath=='cart'){
            $total=$_SESSION['cart']['orderTotal']*100;
            $orderID=$_SESSION['cart']['orderID'];
            $uVars=array('firstName'=>'','lastName'=>'','email'=>'');
            foreach($uVars as $uVar => $uVal){
               if(!empty($_SESSION['cart'][$uVar])){$uVars[$uVar]=$_SESSION['cart'][$uVar];}
               elseif(!empty($_SESSION['cart']['billing'][$uVar])){$uVars[$uVar]=$_SESSION['cart']['billing'][$uVar];}
               elseif(!empty($_SESSION['cart']['shipping'][$uVar])){$uVars[$uVar]=$_SESSION['cart']['shipping'][$uVar];}
            }
            $uEmail=$uVars['email'];
            $uName=$uVars['firstName'].' '.$uVars['lastName'];
            $orderTitle=$uName.' - '.(!empty(accessData('stripe_orgNameInOrderTitle'))?trim($_SESSION['masterPrefs']['orgTitle']):'Online').' '.ucwords($_SESSION['cart']['pmtType']); 
         } 
         if(!$total){
            http_response_code(500); echo json_encode(['error' => 'No payment value found']); exit;
         }
         //setup user values for stripe account check/setup below - use local account values if available 
         $uName=!empty($_SESSION['usract']['firstName'])?$_SESSION['usract']['firstName'].' '.$_SESSION['usract']['lastName']:$uName;
         $uEmail=decryptData(accessData('encstr'),(!empty($_SESSION['usract']['eAdd'])?$_SESSION['usract']['eAdd']:$uEmail));
         $matchNameAndEmail=!empty(accessData('stripe_nameEmailMatch'))?1:0; //by default we only match on email address, NOT names for customer accounts
         $sessUsr=$uEmail.($matchNameAndEmail?$uName:'');
         $customerObj=new stdClass();
         #error_log('name: '.$uName.', email: '.$uEmail);
         if(!empty($sessUsr) && !empty($_SESSION['stripeCustomers'][$sessUsr])){#error_log('customer ID in session');
            $customerObj->id=$_SESSION['stripeCustomers'][$sessUsr];
         }else{
            //create or locate customer record
            if($uName||$uEmail){#error_log('attempt to locate or create customer');
               $cSearch=array();
               if(!empty($_SESSION['usract'])){
                  $cSearch[]='metadata[\'Acct ID\']:\''.$_SESSION['usract']['id'].'\'';
               }else{
                  if($uEmail){$cSearch[]='email:\''.$uEmail.'\'';}
                  if(!$uEmail||$matchNameAndEmail){$cSearch[]='name:\''.$uName.'\'';}
               }
               #error_log('search: '.implode(' AND ',$cSearch));
               $customerObj = $stripe->customers->search([
                  'query' => implode(' AND ',$cSearch),
               ]);
               //error_log('search results:'); errorLogArray($customerObj);
               if(!empty($customerObj) && !empty($customerObj->data)){#error_log('existing customer found');
                  $customerObj = $customerObj->data[0];
               }else{ //create new customer
                  $custData=array();
                  if($uName){$custData['name']=$uName;}
                  if($uEmail){$custData['email']=$uEmail;}
                  if(!empty($_SESSION['usract'])){$custData['metadata']=['Acct ID' => $_SESSION['usract']['id']];}
                  #error_log('create new customer: '); errorLogArray($custData);
                  $customerObj = $stripe->customers->create($custData);
               }
            }
            //save the customer data in session so multiple records are not created during sequential searches where previous new records are not yet searchable
            if(!empty($customerObj)){$_SESSION['stripeCustomers'][$sessUsr]=$customerObj->id;} 
         }
         #error_log('customer:'); errorLogArray($customerObj);
         //user account required for all actions except immediate payment intent
         if($gwAction!='pmt_intent' && empty($customerObj)){ 
            http_response_code(500); echo json_encode(['error' => 'A user account is required to setup payments']); exit;
         }
         ## SINGLE IMMEDIATE PAYMENT ##
         if($gwAction=='pmt_intent'){
            //Create a PaymentIntent with amount and currency
            $pmtData=[
               'amount' => $total,
               'currency' => $gwCurCode,
               'automatic_payment_methods' => [
                  'enabled' => $gwPmtVar=='ach'?false:true
               ],
               'description' => convertFromHTML($orderTitle??""),
               'metadata' => [
                  'Order ID' => $orderID??0, 
                  'Acct ID' => $_SESSION['usract']['id']??0
               ]
               #'customer' => !empty($customerObj->id)?$customerObj->id:'', //ADD THIS BELOW ONLY IF AVAILABLE (throws an error if empty)
               #'capture_method' => 'manual', //<- USE THIS to only authorize payments for later capture
               #'payment_method_options' => ['card' => ['capture_method' => 'manual']], # https://docs.stripe.com/payments/place-a-hold-on-a-payment-method // https://docs.stripe.com/payments/accept-a-payment?platform=web&ui=stripe-hosted#auth-and-capture
               #'setup_future_usage' => 'off_session', #https://docs.stripe.com/api/payment_intents/object#payment_intent_object-setup_future_usage
            ];
            //12-8-26 BLC - add bank only payment option if required
            if($gwPmtVar=='ach'){
               $pmtData=array_merge($pmtData,$achOnlyOpts);
            }
            //1-25-26 Moore - add pmt auth option / 12-8-26 skip if ACH is required
            if($gwPmtVar!='ach' && ($_SESSION['cart']['pmtStatus']??'sale')!='sale' && ($_SESSION['masterPrefs']['pmtProcessType']??'sale')=='auth'){
               #### as of 1/25/26 automatic_delayed IS NOT YET AVAILABLE #### - using 'automatic_delayed' means Stripe WILL automatically capture funds before auth times out if needed
               #$pmtData['payment_method_options'] = ['card' => ['capture_method' => 'automatic_delayed','capture_delay_days' => 6]]; # https://docs.stripe.com/payments/place-a-hold-on-a-payment-method 
               $pmtData['payment_method_options'] = ['card' => ['capture_method' => 'manual'],'link' => ['capture_method' => 'manual']]; # https://docs.stripe.com/payments/place-a-hold-on-a-payment-method // https://docs.stripe.com/payments/accept-a-payment?platform=web&ui=stripe-hosted#auth-and-capture
               #$pmtData['capture_method'] = 'manual'; // USE THIS to only authorize payments for later capture - Payment methods unable to authorize first will be filtered out when this is set to manual
               #'setup_future_usage' => 'off_session', #https://docs.stripe.com/api/payment_intents/object#payment_intent_object-setup_future_usage
            }
            //only add customer id if available
            if(!empty($customerObj->id)){$pmtData['customer']=$customerObj->id;} 
            #$pmtData['expand']=['payment_method'];
            #error_log('pmtData: '); errorLogArray($pmtData);
            $paymentIntent = $stripe->paymentIntents->create($pmtData);
            //set a cart variable to track the open paymentIntent
            if($gwPmtPath=='cart'){ 
               if(!empty($_SESSION['cart']['stripe']['pmtIntID'])){ #error_log('cancel pmt intent');
                  //NOTE - in two step scenario, the payment intent is created DURING FINAL CHECKOUT so it should never need updating - if error occurs, user sent back to billing screen
                  #if($gwTwoStep){ #error_log('cancel exisitng pi'); //for 2 step operations, retrieve the open payment intent if available
                  #   $paymentIntent = $stripe->paymentIntents->retrieve($_SESSION['cart']['stripe']['pmtIntID'],[]);
                  #}else{ #error_log('cancel exisitng pi'); //for non 2 step Stripe operations, completely reset the payment intent each time through
                     $stripe->paymentIntents->cancel($_SESSION['cart']['stripe']['pmtIntID'],[]);
                     unset($_SESSION['cart']['stripe']['pmtIntID']); 
                  #}
               }
               #error_log('paymentIntent: '); errorLogArray($paymentIntent);
               $_SESSION['cart']['stripe']['pmtIntID']=$paymentIntent->id;
               $_SESSION['cart']['stripe']['pmtSecret']=$paymentIntent->client_secret;
            } 
            #error_log('paymentIntent:'); errorLogArray($paymentIntent);
            echo json_encode(['clientSecret' => $paymentIntent->client_secret]); exit;
         }
         ## SUBSCRIPTION OR LIMITED INSTALLMENTS ##
         //always run scheduled payments through the setupIntent first to make sure we have a default payment method in the current user account
         if($gwAction=='pmt_setup'){ #error_log('setup intent');//setup a saved payment value for scheduled subscription use
            $setupObj=[
               'customer'=>$customerObj->id,
               'usage'=>'off_session',
               'automatic_payment_methods' => [
                  'enabled' => $gwPmtVar=='ach'?false:true
               ]
            ];
            //12-8-26 BLC - add bank only payment option if required
            if($gwPmtVar=='ach'){
               $setupObj=array_merge($setupObj,$achOnlyOpts);
            }
            $setupIntent = $stripe->setupIntents->create($setupObj);
            #error_log('setupIntent:'); errorLogArray($setupIntent); error_log($setupIntent->client_secret);
            echo json_encode(['type' => 'setup','clientSecret' => $setupIntent->client_secret]); exit;
         }
         if($gwAction=='pmt_subscribe'||$gwAction=='pmt_schedule'){ #https://docs.stripe.com/payments/accept-a-payment-deferred?platform=web&type=subscription
            //setup product and price objects for subscriptions
            $prodObj = $stripe->products->create(['name' => convertFromHTML($orderTitle??"")]);
            #error_log('prod:'); errorLogArray($prodObj);
            $priceObj = $stripe->prices->create([
               'currency' => 'usd',
               'unit_amount' => $total,
               'recurring' => ['interval' => $gwPmtInt??'month'],
               'product' => $prodObj->id
            ]);
            #error_log('price:'); errorLogArray($priceObj);
            if($gwAction=='pmt_schedule'){ ## SPECIFIC TOTAL INSTALLMENT SETUP - NOTE this ASSUMES a default user account payment method has ALREADY BEEN SETUP ##'
               $customer = $stripe->customers->update( //set the newly added payment data as the default payment method for this account
                  $customerObj->id,
                  ['invoice_settings' => ['default_payment_method' => alphaNumOnly($_REQUEST['pmtID'],1,1,1,0)]]
               );
               $subObj=[
                  'customer' => $customerObj->id,
                  'start_date' => $gwPmtSt>time()?$gwPmtSt:'now',
                  'end_behavior' => 'cancel', //end_behavior MUST be "cancel" for the subscription to END after this scheduled phase is complete
                  'phases' => [[
                     'items' => [[
                        'price' => $priceObj->id,
                        'quantity' => 1
                     ]],
                     'duration' => [
                        'interval' => $gwPmtInt??'month',
                        'interval_count' => $gwPmtCt
                     ],
                     #'iterations' => $gwPmtCt, //apparently this will be changed to duration[] in more current API connections
                     #'end_date' => strtotime("+ ".$gwPmtCt." ".($gwPmtInt??'month').'s',$gwPmtSt) //used instead of iterations or duration
                     #'default_payment_method' => alphaNumOnly($_REQUEST['pmtID'],1,1,1,0) //doesn't seem to work
                  ]],
                  'metadata' => [
                     'Order ID' => $orderID??0, 
                     'Acct ID' => $_SESSION['usract']['id']??0
                  ]
                  #'expand' => ['subscription.latest_invoice.confirmation_secret'] //this only exists for immediate start dates - no subscription is yet created for future start dates
                  #'default_settings' => [
                  #   'default_payment_method' => alphaNumOnly($_REQUEST['pmtID'],1,1,1,0) //doesn't seem to work
                  #]
               ]; #error_log('subscription schedule setup:');errorLogArray($subObj);
               $subscriptionSchedule = $stripe->subscriptionSchedules->create($subObj);
               #error_log('subscription schedule:'); errorLogArray($subscriptionSchedule);
               echo json_encode(['schedID' => $subscriptionSchedule->id]); exit;
            }
            if($gwAction=='pmt_subscribe'){ ## ONGOING SUBSCRIPTION SETUP ##
               $subObj=[
                  'customer' => $customerObj->id, //MUST have a customer ID for subscriptions
                  'items' => [['price' => $priceObj->id]],
                  'payment_behavior' => 'default_incomplete',
                  'payment_settings' => ['save_default_payment_method' => 'on_subscription'],
                  'expand' => ['latest_invoice.confirmation_secret', 'pending_setup_intent'],
                  'description' => convertFromHTML($orderTitle??""),
                  'metadata' => [
                     'Order ID' => $orderID??0, 
                     'Acct ID' => $_SESSION['usract']['id']??0
                  ]
                  #'currency' => 'usd',
                  #'billing_mode' => ['type' => 'flexible'], //required newer API connect
                  #'off_session' => 1
               ];
               //12-8-26 BLC - add bank only payment option if required (may not be needed here for subscriptions, but doesn't seem to hurt)
               if($gwPmtVar=='ach'){
                  $subObj['payment_settings']=array_merge($subObj['payment_settings'],$achOnlyOpts);
               }
               $subscription = $stripe->subscriptions->create($subObj);
               #error_log('subscription:'); errorLogArray($subscription);
               //subscriptions with a free trial period will only have a pending intent
               if($subscription->pending_setup_intent!== NULL){
                  echo json_encode(['subscID'=>$subscription->id,'type' => 'setup','clientSecret' => $subscription->pending_setup_intent->client_secret]); exit;
               }else{
                  echo json_encode(['subscID'=>$subscription->id,'type' => 'payment','clientSecret' => $subscription->latest_invoice->confirmation_secret->client_secret]); exit;
               }
            }
         }
      }
      catch (Stripe_Error $e){$stperr=$e->getMessage();}
      catch (Exception $e){$stperr=$e->getMessage();}
      catch (Error $e){$stperr=$e->getMessage();}
      if(!empty($stperr)){
         unset($_SESSION['cart']['stripe']); //clear any existing stripe data if an error occured generating the payment intent
         http_response_code(500);
         echo json_encode(['error' => $stperr]);
      }
      exit; //dont continue below
   break;
   case 'pmt_review': //display payment information on checkout review page & save for placed orders display
      if($_SESSION['cart']['stripe']['confToken']){
         $pmtDetails=array();
         $ret=$stripe->confirmationTokens->retrieve($_SESSION['cart']['stripe']['confToken'], []);
         #errorLogArray($ret); // see confirmation token object data returned in the $ret Object
         if(!empty($ret->payment_method_preview->card->brand)){
            print 'Pmt Card: '.ucwords($ret->payment_method_preview->card->brand);
            $pmtDetails['Card Type']=ucwords($ret->payment_method_preview->card->brand);
         }
         elseif(!empty($ret->payment_method_preview->type)){
            print 'Pmt Type: '.ucwords($ret->payment_method_preview->type);
            $pmtDetails['Pmt Type']=ucwords($ret->payment_method_preview->type);
         }
         if(!empty($ret->payment_method_preview->card->last4)){
            print ' *'.$ret->payment_method_preview->card->last4;
            $pmtDetails['Last 4|sym']=encryptData(accessData('encstr'),$ret->payment_method_preview->card->last4);
         }
         $_SESSION['cart']['pmtDetails']=escapeString(serialize($pmtDetails));
      }
   break;
	case 'pmtVoid': //called by updateOrderStatus(); in txn_functions.php - $row && $reqVars arrays provided by the enclosing script
      #https://docs.stripe.com/refunds?dashboard-or-api=api#cancel-payment
      try {
         $stripe->paymentIntents->cancel($row["txnID"], []);
      } 
      catch (Stripe_Error $e){print $e->getMessage();}
      catch (Exception $e){print $e->getMessage();}
	break; 
	case 'pmtRefund': #error_log('pmtRefund, amount: '.$reqVars['refundTotal']);//called by updateOrderStatus(); in txn_functions.php - $row && $reqVars arrays provided by the enclosing script
      #https://docs.stripe.com/api/refunds || https://docs.stripe.com/refunds?dashboard-or-api=api || webhook: charge.refunded
      try {
         $stripe->refunds->create([
            'payment_intent' => $row["txnID"],
            'amount' => $reqVars['refundTotal']*100, //value in cents
         ]);
      }  
      catch (Stripe_Error $e){print $e->getMessage();}
      catch (Exception $e){print $e->getMessage();}
	break; 
	case 'pmtProcess': //called by updateOrderStatus(); in txn_functions.php - $row && $reqVars arrays provided by the enclosing script
      try {
         //$intent = \Stripe\PaymentIntent::retrieve($row["txnID"]);
         $intent = $stripe->paymentIntents->retrieve($row["txnID"], []);
         $intent->capture(['amount_to_capture' => $row['pmtTotal']*100]); //value in cents #$reqVars['orderTotal']
      } 
      catch (Stripe_Error $e){print $e->getMessage();}
      catch (Exception $e){print $e->getMessage();}
	break;
   case 'pmtCancel': #error_log('pmtCancel test');//meant for subscriptions - only continue if txnID is a subscription schedule
      if(strpos(($row['txnID']??""),'sub_sched_')===false){print 'Error: Only subscription schedules can be canceled'; break;}
      try {
         $stripe->subscriptionSchedules->cancel($row['txnID'], []);
      } 
      catch (Stripe_Error $e){print $e->getMessage();}
      catch (Exception $e){print $e->getMessage();}
   break;
	case 'beginRecurPmt':
	break;
	case 'updateRecurPmt': //update a single recurring payment
	break;
	case 'createAct':
   break;
	case 'updateActUSR': //update data on all recurring payments
	case 'updateActCC': 
	case 'updateActEFT': 
	break;
   default: print 'Error: unsupported action'; break;
}

?>