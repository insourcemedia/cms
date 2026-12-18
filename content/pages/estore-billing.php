<?php
//first check that there is a cart session, and that it has a subTotal - if not, reroute to the cart page
if(!@$_SESSION['cart'] || !@$_SESSION['cart']['subTotal']){header("Location: ".siteHostURL().'/estore-cart'); exit;}
//next if the cart session ID was not sent back from the page form, reroute to cart page
#if($reqVars['cartSessID']!=$_SESSION['cart']['cartSessID']){header("Location: ".siteHostURL().'/estore-cart?crtErr='.urlencode("Sorry, Cart Session ID Not Found. Please Try Again.")); exit;}
if(!$_SESSION['cart']['cartSessID']){header("Location: ".siteHostURL().'/estore-cart?crtErr='.urlencode("Sorry, Cart Session ID Not Found. Please Try Again.")); exit;}
//if this store is meant to use the paypal checkout, reroute here
if(accessData('checkoutType')=='pp'){header("Location: ".siteHostURL().'/estore-ppcheckout'); exit;}
//also check for a shipping selection, and if that is missing, reroute to the shipping page
if($_SESSION['cart']['shipOrder'] && !$_SESSION['cart']['shipSelect']){header("Location: ".siteHostURL().'/estore-shipping'); exit;}
//if the orderTotal is zero or less, AND shipping info has been gathered, skip straight to the review page - if no shipping, need at least billing address info from this screen
#if($_SESSION['cart']['orderTotal']<=0 && $_SESSION['cart']['shipSelect']){header("Location: ".siteHostURL().'/estore-review'); exit;}
$noPaymentDue=$_SESSION['cart']['orderTotal']<=0 && !$_SESSION['cart']['pmtDelayItems']?1:0; //set convenience variable for use below
if($_SESSION['cart']['pmtMethod']=='amz' || ($_SESSION['cart']['shipOrder'] && $noPaymentDue)){header("Location: ".siteHostURL().'/estore-review'); exit;}

//reset variables
$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr'); $preloadItems=array(); $addHTML=""; $alert=""; $estoreCheckoutPg=1;
$pmtOpts=$_SESSION['masterPrefs']['paymentOptions']; $pmtOptCt=$_SESSION['masterPrefs']['paymentOptCt']; #accessData('paymentOptions');
//setup payment password - this is ONLY used to decrypt saved payment data - session payment data will be encrypted with the default cryptPswd - since potentially not all users will be logged in
$pmtPswd=$_SESSION['usract']['pswd']?decryptData($cryptPswd,$_SESSION['usract']['pswd']).accessData('getSalt'):0;
//setup titles and array values
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Payment";
$aemailReq=accessData('txnUserAccts') && $_SESSION['cart']['reorderItems'] && !$_SESSION['usract']['id'] && accessData('accountCheckPostPurchase')?1:0;
$emailReq=!$_SESSION['cart']['shipping']['email'] && !$_SESSION['usract']['eAdd'] && !$aemailReq?1:0;
$billList=array('firstName'=>1,'lastName'=>1,'email'=>$emailReq,'store'=>0,'address'=>1,'city'=>1,'state'=>1,'country'=>1,'zip'=>1,'phone'=>0,'fax'=>0,'comments'=>0,'aemail'=>$aemailReq,'apswd'=>0,'store_ID'=>0); 
$ccList=array('ccName'=>1,'ccType'=>1,'ccNum'=>1,'ccExpM'=>1,'ccExpY'=>1,'ccCVV'=>$_SESSION['masterPrefs']['requireCVV']!='no'?1:0,'ccSave'=>0); 
$eftList=array('eftAccount'=>1,'eftRouting'=>1); 
if(!$_SESSION['cart']['billing']){$_SESSION['cart']['billing']=array();} //add the billing array if missing
	
//if paypal standard is the ONLY payment option, continue directly to review screen - no need to gather billing data here, as this will all be supplied by paypal
if($pmtOptCt==1 && $pmtOpts[0]=='pp' && $_SESSION['cart']['orderTotal']>0){#$pmtMethod='pp';$fData=1;  && !$_SESSION['cart']['pmtDelayItems']
	$_SESSION['cart']['pmtMethod']=$pmtOpts[0];
	header("Location: ".siteHostURL().'/estore-review'); exit;
}

//if formData was sent, update the cart session with that data and move onto the review screen
if($fData){

    //double check recaptcha if in use - checking the form HTML content for the "captcha" keyword, so NOT relying on anything sent back from the client during submission to trigger this additional check
    if(!empty($reqVars['form_hash']) && $reqVars['form_hash']!=hashValue($_SESSION['cart']['cartSessID'])){//error_log('double check captcha');
      $recapRt='post'; require_once($_SERVER['DOCUMENT_ROOT']."/_libs/recaptcha_verify.php");
      if($recapError){$alert=$recapError;} //if the extra testing failed, alert user and exit submission process
   }

   //1-23-26 Moore - track user selection to use shipping address for billing as well - only used for inputs set ups below
   $_SESSION['cart']['billingUseShipping']=$_SESSION['cart']['shipOrder'] && !empty($reqVars['billingUseShipping'])?1:0;
   
	//UPDATE BILLING INFORMATION (this may be overwritten by PayPal returned data if using PayPal checkout, BUT capture here initially if available - needed especially for the email address)
   $_SESSION['cart']['acctSetup']=array();//reset account setup array for potential population below - 1-3-24 DBH
   foreach($billList as $var => $req){
      #eval("\$val=\$".$var.";");
      $val=!empty($reqVars[$var])?trim($reqVars[$var]):'';
      if($var=='address' && trim($reqVars['address2'])){$val.="\r\n".$reqVars['address2'];} //combine both address inputs if available
      if(($var=='email'||$var=='aemail'||$var=='apswd') && $val){$val=encryptData($cryptPswd,($var=='email'||$var=='aemail'?strtolower($val):$val),1);} //email addresses are forced to lowercase, email & apswd are encrypted - 1-3-24 DBH
      //if any variable requiring a value was left blank, alert the user here
      if(!$val && $req){
         $alert.="You must enter a value for <strong>".ucfirst($var)."</strong>.<br />";
      }else{
         if($val==""&&strpos($var,'store')!==false){continue;} //6-11-26 Cavcom New Balance - dont save empty store data keys //!empty($_SESSION['masterPrefs']['billingUseStoreLocations']) && table_exists('_estore_storefinder')
         if($var=='comments'){$val=alphaNumOnly($val,0,0,0,1,1);} //alphaNumOnly($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0,$allowPunctuation=0)
         if($var!='aemail'&&$var!='apswd'){$_SESSION['cart']['billing'][$var]=$val;} //dont save new account password in the billing data if provided
         if(!empty($reqVars['apswd'])){$_SESSION['cart']['acctSetup'][$var]=$val;} //populate the acctSetup array if a new password has been set
      }
   }
   //2-12-25 DBH - if acctSetup data was added, check to see if this account already exists and alert the user to login 
   //9-11-25 DBH - AUTO LOG IN the user if BOTH the email and password are found
   if(!empty($_SESSION['cart']['acctSetup']['aemail'])){
      if(processDB('queryRowCt',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".escapeString($_SESSION['cart']['acctSetup']['aemail'])."' LIMIT 1")>0){
         $uRow=empty($reqVars['apswd'])?array():processDB('queryAssoc',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".escapeString($_SESSION['cart']['acctSetup']['aemail'])."' AND `pswd`='".escapeString(hashValue(trim($reqVars['apswd']),1))."' LIMIT 1");
         if(!empty($uRow)){
            sessionAcctSetup($uRow['id'],$_SESSION['cart']['acctSetup']['apswd'],1,"");
         }else{
            $alert='An account with this email address already exists.<br />Please <a href="javascript:showPopDiv(\'ac\',\'\',\'acct\',\'overview\');">log in</a> to your existing account.';
         }
      }
      $pswd=trim($login_pswd);
      $pEnc=hashValue($pswd,1);
   }
	#$rldRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$rldID."' AND `eAdd`='".escapeString($rldEm)."' LIMIT 1")
    //9-20-22 process newsletter and/or text message signup
    checkoutSignupProcess('billing',$reqVars);

	//SAVE HOW FOUND US INFORMATION IF AVAILABLE
	if(accessData('estoreSetup','howFoundUsList')){
		$_SESSION['cart']['howFoundUs']=$howFoundUs?urldecode($howFoundUs):'';
		$_SESSION['cart']['howFoundUsOther']=$howFoundUsOther?alphaNumOnly($howFoundUsOther,0,0,0,1,1):''; //alphaNumOnly($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0,$allowPunctuation=0)
	}
	
	//UPDATE SALES TAX TOTAL IF NEEDED
	//if there is no shipping for this order, and we're asked to calculate sales tax based on billing address if no shipping, then update the totals here
	if(!$_SESSION['cart']['shipOrder'] && $_SESSION['masterPrefs']['billingTax']=='yes'){$skipShippingUpdate=1; require("estore-updateTotals.php");}
	
	//UPDATE PAYMENT INFORMATION
	if($noPaymentDue){
		$_SESSION['cart']['pmtMethod']='nocharge';
	}else{
		//update the payment method indicator variable
		$_SESSION['cart']['pmtMethod']=$ppxpress?'ppxpress':$pmtMethod; 
		//prep payment information
		switch($_SESSION['cart']['pmtMethod']){
         case 'stripe':
            if(empty(accessData('stripe_postcheckout'))){
               if(empty($reqVars['stripeToken'])){$alert="There was a problem with your payment data.  Please try again.";}
               else{
                  $_SESSION['cart']['stripe']['confToken']=$reqVars['stripeToken'];
                  $_SESSION['cart']['stripe']['pmtType']=$reqVars['stripePmtType'];
                  #$_SESSION['cart']['stripe']['confTokenObj']=json_decode($_REQUEST['stripeTokenObj']??"");// saving full object, data in case needed for other purposes - https://docs.stripe.com/api/confirmation_tokens - also available in cms_interface pmt_review step
                  #errorLogArray($_SESSION['cart']['stripe']);
               }
            }
         break;
			case 'pp': /*paypal standard - should have been redirected above*/ break;
			case 'ppxpress':
				//if ppxpress was checked, make sure we have paypal credentials saved from earlier in the process, otherwise route the user to paypal
				if(!@$_SESSION['pp']['payerID']){header("Location: ".siteHostURL().'/estore-ppxpress'); exit;}
			break;
			case 'cc':
				if(!@$_SESSION['cart']['cc']){$_SESSION['cart']['cc']=array();}
				//if the credit card number contains asterisk characters, and there is a stored credit card number, use the stored number
				if(!empty($ccNum) && strpos($ccNum,'*')!==false && !empty($_SESSION['cart']['cc']['ccNum'])){$ccNum=decryptData($cryptPswd,$_SESSION['cart']['cc']['ccNum']);}
				//if the CVV number contains asterisk characters, and there is a stored CVV number, use the stored number
				if(!empty($ccCVV) && strpos($ccCVV,'*')!==false && !empty($_SESSION['cart']['cc']['ccCVV'])){$ccCVV=decryptData($cryptPswd,$_SESSION['cart']['cc']['ccCVV']);}
				//if no ccName value was provided, assume we are using the billing name - 7-18-22 HODAG
            if(!$ccName){$ccName=$reqVars['firstName'].' '.$reqVars['lastName'];}
				//remove any dashes or spaces from the credit card number
            $ccNum=!empty($ccNum)?alphaNumOnly($ccNum,0,2,1,0):'';
				//now process provided cc values
				foreach($ccList as $var => $req){
					$val=trim($$var);
               if(!$val && $req){$alert.="You must enter a value for <strong>".ucfirst($var)."</strong>.<br />";}//if any variable requiring a value was left blank, alert the user here
					else{$_SESSION['cart']['cc'][$var]=encryptData($cryptPswd,$val);}
				}
				//check card integrity and expiration
				$processRes=validateCC("cart",1,$_SESSION['masterPrefs']['requireCVV']!='no'?1:0,0);
				if($processRes[0]!='success'){$alert=$processRes[1];}
			break;
			case 'eft': 
				if(!@$_SESSION['cart']['eft']){$_SESSION['cart']['eft']=array();}
				//if the eft numbers contains asterisk characters, and there are stored eft numbers, use the stored numbers
				if(!empty($eftAccount) && strpos($eftAccount,'*')!==false && !empty($_SESSION['cart']['eft']['eftAccount'])){$eftAccount=decryptData($cryptPswd,$_SESSION['cart']['eft']['eftAccount']);}
				if(!empty($eftRouting) && strpos($eftRouting,'*')!==false && !empty($_SESSION['cart']['eft']['eftRouting'])){$eftRouting=decryptData($cryptPswd,$_SESSION['cart']['eft']['eftRouting']);}
				//now process provided eft values
				foreach($eftList as $var => $req){
					$val=trim($$var);
					//if any variable requiring a value was left blank, alert the user here
					if(!$val && $req){$alert.="You must enter a value for <strong>".ucfirst($var)."</strong>.<br />";}
					else{$_SESSION['cart']['eft'][$var]=encryptData($cryptPswd,$val);}
				}
			break;
			case 'po': 
				if(!@$_SESSION['cart']['po']){$_SESSION['cart']['po']=array();}
				if(!$poNum&&$_SESSION['masterPrefs']['poNumOptional']!='yes'){$alert.="You must enter a PO number.<br />";}
				else{ 
					$_SESSION['cart']['po']['num']=$poNum;
					//check for a PO doc upload as well
					extract($_FILES);
					if($_FILES['poDoc__new']['name']){
						$uploadReturn=uploadFile(array('keepName'=>$poNum?0:1,'uploadName'=>$poNum,'overwriteOK'=>0,'inputName'=>'poDoc','uploadFolder'=>'estore_pos','allowedExt'=>$_SESSION['mediaDef']['fileFormats']));
						if($uploadReturn[0]==0){
							$alert=$uploadReturn[2]?$uploadReturn[2]:'We were unable to upload your PO Document.<br />Please make sure your file is under 5MB in size and try again.';
						}else{
							$_SESSION['cart']['po']['doc']=$uploadReturn[1];
						}
					}
				}
				#$_SESSION['cart']['po']['doc']="/_uploads/estore_pos/_source/test-po.pdf";
			break;
			case 'pc': /*paper check - nothing more needed*/ break;
         case 'offline': /*nothing more needed*/ break;
		}
	}

   if(function_exists('customPmtProcess')){customPmtProcess();} //6-11-26 Cavcom New Balance
	
   //if no alerts were thrown, we go to the review screen
	if(!$alert){header("Location: ".siteHostURL().'/estore-review'); exit;}
}

//if formData wasnt sent, setup for this screen - if there is no billing data or payment in the cart session yet, and this store has user accounts, read in the default user data here if available
if(!$alert && accessData('txnUserAccts') && @$_SESSION['usract']['id']){
	@$res=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
	@$row=processDB('assoc',$res);
	//read in default billing data - first check for saved billing data, and use that if available, otherwise use account address values
	if(!$_SESSION['cart']['billing']){
		if($row['billing']&&!accessData('ignoreSavedBilling')){$billing=unserialize($row['billing'],['allowed_classes'=>false]);}else{$billing=array();}
		$_SESSION['cart']['billing']=array();
		foreach($billList as $curVar => $req){
			switch($curVar){
				case "email": $_SESSION['cart']['billing']['email']=""; break;  //DONT include and email address if we have an active user account - we'll use the user account email address
				default: $_SESSION['cart']['billing'][$curVar]=count($billing)>0?$billing[$curVar]:($row[$curVar]?$row[$curVar]:""); break;
			}
		}
	}
	//SETUP CC/EFT DEFAULTS - note any saved payment values require the account pswd hash for decryption - NOTE that these saved payment values will already be encrypted themselves using the site encryption key
	if($row['pmt'] && $pmtPswd){
		$pmtData=unserialize(decryptData($pmtPswd,$row['pmt']),['allowed_classes'=>false]);
		//check EFT
		if(!$_SESSION['cart']['eft'] || (is_array($_SESSION['cart']['eft']) && count($_SESSION['cart']['eft'])==0)){
			$_SESSION['cart']['eft']=array();
			foreach($eftList as $curVar => $req){$_SESSION['cart']['eft'][$curVar]=$pmtData[$curVar];}
		}
		if(!$_SESSION['cart']['cc'] || (is_array($_SESSION['cart']['cc']) && count($_SESSION['cart']['cc'])==0)){
			$_SESSION['cart']['cc']=array();
			foreach($ccList as $curVar => $req){$_SESSION['cart']['cc'][$curVar]=$pmtData[$curVar];}
			//check the credit card expiration date if available - if it has expired, alert the user
			if($pmtData['ccExpM'] && $pmtData['ccExpY']){
				$ccExp=strtotime(decryptData($cryptPswd,$pmtData['ccExpY'])."-".decryptData($cryptPswd,$pmtData['ccExpM'])."-01");
				if($ccExp<time()){$alert.="It appears your saved credit card has expired.<br />Please update your credit card information.";}
			}
		}
	}
}

ob_start(); ?>
<div id="checkoutContainerDiv">
	<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-nav.php'); ?>
    <div id="checkoutContainerContent">
        <div id="checkoutContainerBilling">
            <?php if($alert){print '<div class="shopPageAlert">'.$alert."</div>";} //display alert if needed 
            //split the address into 2 array items in case we're using 2 address lines
            $addressSaved=accessData('accountsAddress2Line')?explode("\r\n",$_SESSION['cart']['shipping']['address']):array($_SESSION['cart']['shipping']['address'],''); ?>
            <form action="/estore-billing" name="pForm" id="pForm" style="margin:0px;padding:0px;" method="post" enctype="multipart/form-data">
               <input type="hidden" name="form_ckst" id="form_ckst" value="<?php print time(); ?>" />
               <input type="hidden" name="form_hash" id="form_hash" value="<?php print hashValue($_SESSION['cart']['cartSessID']); ?>" />
               <input type="hidden" name="cartSessID" id="cartSessID" value="<?php print $_SESSION['cart']['cartSessID']; ?>" />
               <input style="position:absolute;top:-3000px;" type="submit" value="submit" /><!--hidden submit button - allows return key to process form submission-->
               <input type="hidden" name="fData" id="fData" value="0" />
               <input type="hidden" name="s_firstName" id="s_firstName" value="<?php print $_SESSION['cart']['shipping']['firstName']; ?>" />
               <input type="hidden" name="s_lastName" id="s_lastName" value="<?php print $_SESSION['cart']['shipping']['lastName']; ?>" />
               <input type="hidden" name="s_address" id="s_address" value="<?php print $addressSaved[0]; ?>" />
               <input type="hidden" name="s_address2" id="s_address2" value="<?php print $addressSaved[1]; ?>" />
               <input type="hidden" name="s_city" id="s_city" value="<?php print $_SESSION['cart']['shipping']['city']; ?>" />
               <input type="hidden" name="s_state" id="s_state" value="<?php print $_SESSION['cart']['shipping']['state']; ?>" />
               <input type="hidden" name="s_zip" id="s_zip" value="<?php print $_SESSION['cart']['shipping']['zip']; ?>" />
               <input type="hidden" name="s_country" id="s_country" value="<?php print $_SESSION['cart']['shipping']['country']; ?>" />
               <?php 
               //setup convenience variables for allowable billing origination
               $contiguousOnlyBilling=$_SESSION['masterPrefs']['contiguousOnlyShipping']||$_SESSION['masterPrefs']['contiguousOnlyBilling']?1:0;
               $canadaBilling=$_SESSION['masterPrefs']['canadaShipping']||$_SESSION['masterPrefs']['canadaBilling']?1:0;
               $globalBilling=$_SESSION['masterPrefs']['globalShipping']||$_SESSION['masterPrefs']['globalBilling']?1:0;
               ?>
               <table border="0" cellpadding="0" cellspacing="0" id="shopBillTable">
                  <tr>
                  <td colspan="2" align="left"><h3 class="eStoreH3"><?php print !empty($_SESSION['masterPrefs']['billingTitle'])?$_SESSION['masterPrefs']['billingTitle']:'Billing Information'; ?></h3></td>
                  </tr><?php if($_SESSION['cart']['shipOrder']){ #only offer shipping info copy IF shipping is available for this order ?>
                  <tr>
                  <td align="right">&nbsp;</td>
                  <td align="left" style="padding-bottom:7px;"><?php
                  if(!$_SESSION['masterPrefs']['billingUseShippingDef']){ //1-23-26 Moore - Either assume billing will use shipping address, or vice versa ?>
                     <a id="copySavedAddress" href="javascript:copySavedAddress();"><img src="/_images/shared/icon_sortDown.gif" style="margin-right:1px;"
                     /><span>copy shipping information</span></a>
                  <?php }else{ ?>
                     <input type="checkbox" name="billingUseShipping" id="billingUseShipping" value="1" onchange="toggleBillingAddrDisp();"<?php 
                     print !isset($_SESSION['cart']['billingUseShipping'])||!empty($_SESSION['cart']['billingUseShipping'])?' checked':''; ?> /> 
                     <label for="billingUseShipping">Use shipping address for billing</label>
                     </td></tr><?php 
                     }
                  } // end shipOrder check ?><tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->Name:</td>
                  <td align="left"><input type="text" name="firstName" id="firstName" value="<?php print @$_SESSION['cart']['billing']['firstName']; ?>" class="shopFieldsSM" /><input 
                  type="text" name="lastName" id="lastName" value="<?php print @$_SESSION['cart']['billing']['lastName']; ?>" class="shopFieldsSM" style="margin-right:0px;" /></td>
                  </tr><?php if(!$_SESSION['cart']['shipping']['email'] && !$_SESSION['usract']['eAdd'] #include an email input here if there is no shipping email AND no default account email
                  && !(accessData('txnUserAccts') && $_SESSION['cart']['reorderItems'] && !$_SESSION['usract']['id'] && accessData('accountCheckPostPurchase'))){ #opposite of account setup inputs below - dont show email here if showing there ?>
                  <tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;--><div style="line-height:1.2em;">Email<!--<span class="hide599"> Address</span>-->:<div id="shopEmailRecipAlert">(<span class="hide599">for&nbsp;</span>receipt)</div></div></td>
                  <td align="left"><input type="text" name="email" id="email" class="shopFields" value="<?php print @decryptData($cryptPswd,$_SESSION['cart']['billing']['email']); ?>" /></td>
                  </tr><?php if(!$_SESSION['masterPrefs']['checkoutEmailNoConfirm']){ ?>
                  <tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;--><div style="line-height:1.1em;">Email Confirm:</div></td>
                  <td align="left"><input type="text" name="emailConfirm" id="emailConfirm" class="shopFields" value="<?php print @decryptData($cryptPswd,$_SESSION['cart']['billing']['email']); ?>" /></td>
                  </tr><?php } } //close email and email confirm
                  if(!$_SESSION['cart']['shipping']['phone']){ ?>
                  <tr class="blInputs">
                  <td align="right"><span id="phonePfx"<?php print $_SESSION['cart']['orderPrefs']['textAlerts']=='yes'?'':' style="display:none;"'; ?>>Cell </span>Phone:</td>
                  <td align="left"><input type="text" name="phone" id="phone" class="shopFields" value="<?php print @$_SESSION['cart']['billing']['phone']; ?>" /></td>
                  </tr><?php print textMsgShipTracking(); } ?>
                  <?php //6-11-26 Cavcom New Balance - use store finder addresses ONLY if requested
                  if(!empty($_SESSION['masterPrefs']['billingUseStoreLocations']) && table_exists('_estore_storefinder')){ 
                     print checkoutStoreLocations('billing');
                  }else{ ?>
                  <tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->Address:</td>
                  <td align="left"><?php
                     //split the address into 2 array items in case we're using 2 address lines
                     $addressDisp=accessData('accountsAddress2Line')?explode("\r\n",$_SESSION['cart']['billing']['address']):array($_SESSION['cart']['billing']['address'],''); ?>
                     <input type="text" name="address" id="address" class="shopFields" value="<?php print $addressDisp[0]; ?>" />
                     <?php if(!accessData('accountsAddress2Line')){ ?><input type="hidden" name="address2" id="address2" value="" /><?php } ?>
                  </tr>
                  <?php if(accessData('accountsAddress2Line')){ ?>
                  <tr class="blInputs">
                  <td align="right"><?php print is_string(accessData('accountsAddress2Line'))?accessData('accountsAddress2Line'):'Apt/Suite'; ?>:</td>
                  <td align="left">
                  <input type="text" name="address2" id="address2" class="shopFields" value="<?php print $addressDisp[1]; ?>" />
                  </td>
                  </tr>
                  <?php } ?>
                  <tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->City:</td>
                  <td align="left"><input type="text" name="city" id="city" value="<?php print @$_SESSION['cart']['billing']['city']; ?>" class="shopFields" /></td>
                  </tr><tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->State<?php if($globalBilling||$canadaBilling){ ?>/Prov<!--<span class="mobileHide">ince</span>--><?php } ?>:</td>
                  <td align="left"><?php 
                  //setup correct states list depending on global shipping area
                  if($globalBilling){$stateSelect='statesprovincesInt';}
                  elseif($canadaBilling){$stateSelect='statesprovinces';}
                  elseif($contiguousOnlyBilling){$stateSelect='statesContiguous';}
                  else{$stateSelect='states';}
                  print selectLists('state',$stateSelect,@$_SESSION['cart']['billing']['state'],($globalBilling||$canadaBilling?"updateCountrySelect('');":""),0,"","shopSelect"); ?></td>
                  </tr>
                  <?php if($globalBilling||$canadaBilling){ #only show country select if international shipping is available (canada will be auto-set if a province is selected)?>
                  <tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->Country:</td>
                  <td align="left"><?php 
                     print selectLists('country',($globalBilling?'countries':'usCanada'),(@$_SESSION['cart']['billing']['country']?$_SESSION['cart']['billing']['country']:'United States'),($globalBilling||$canadaBilling?"updateStateSelect('');":""),0,"","shopSelect"); ?></td>
                  </tr><?php } ?>
                  <tr class="blInputs">
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->Zip<?php if($globalBilling||$canadaBilling){ ?>/Postal<?php } ?>:</td>
                  <td align="left"><input type="text" name="zip" id="zip" class="shopFieldsSM" value="<?php print @$_SESSION['cart']['billing']['zip']; ?>" />
                  <?php if(!$globalBilling&&!$canadaBilling){ #if domestic shipping only, automatically set country to United States ?>
                     <input type="hidden" name="country" id="country" value="United States" />
                  <?php } ?></td>
                  </tr>
                  <?php } //CLOSE store finder locations only 6-11-26
                  if(!@$_SESSION['cart']['shipOrder']){ #include a comments input here if there is no shipping screen for this order ?>
                  <tr>
                  <td valign="top" align="right"><span class="show599">Notes:</span><span class="hide599">Comments:</span></td>
                  <td align="left"><textarea name="comments" id="comments" class="shopFields" rows="4"><?php print @$_SESSION['cart']['billing']['comments']; ?></textarea></td>
                  </tr><?php } ?>
                  <?php if(($_SESSION['masterPrefs']['paymentTitle']??'')!='none'){ ?>
                  <tr>
                  <td colspan="2" align="left">
                     <div class="shopShopOptDivider"></div>
                     <?php //10-17-23 - dont show 'Payment Method' title for paypal standard and Stripe payment types - just message about payment collection after review (unless no payment is being collected)
                     if($noPaymentDue || (count($pmtOpts)>1||(($pmtOpts[0]!='stripe'||empty(accessData('stripe_postcheckout')))&&$pmtOpts[0]!='pp'))){ //DO show title if no payment is due ?>
                        <a id="pmt"></a><h3 class="eStoreH3 billingSubtitle"><?php 
                        if($noPaymentDue){ ?><em>No Payment Required</em><?php }
                        elseif(!empty($_SESSION['masterPrefs']['paymentTitle'])){ print $_SESSION['masterPrefs']['paymentTitle']; }
                        else{ ?>Payment Method<?php } ?></h3>
                     <?php } ?>
                  </td>
                  </tr>
                  <?php }
                  if(!$noPaymentDue){ //payment is due, so show payment options
                  ###### FOR NOW, THIS WILL BE SETUP IN THE DONATION AND SPONSORSHIP FORMS THAT APPEAR BEFORE THE CART, AND THE FREQUENCY SELECTION WILL BE STORED AS PART OF THE ITEM TITLE #######
                  //if there are any donation or sponsorship items in this cart, offer a recurring option - NOTE that only ONE recurring type can be setup per transaction - so sponsorship will supercede donation
                  /*if(accessData('txnShowFreqOpts')){
                     if(in_array('sponsorship',$_SESSION['cart']['itemTypes'])){ ?>
                           <tr>
                              <td align="right">Frequency:</td>
                              <td><select id="pmt_frequency" name="pmt_frequency" onchange="updateFreqOpts();">
                              <?php $freq=array("One-Time"=>'One-Time Gift',"Monthly"=>'Monthly',"Quarterly"=>'Quarterly',"Annual"=>'Annually');
                              foreach($freq as $val=>$ttl){
                                 print '<option value="'.$val.'"'.(@$reqVars['pmt_frequency']==$val?' selected':'').'>'.$ttl.'</option>';
                              }
                              ?>
                              </select></td>
                           </tr>
                     <?php }elseif(in_array('donation',$_SESSION['cart']['itemTypes'])){ ?>
                     
                     <?php }
                  } */
                  ?>	
                  <!--payment type selection-->
                  <?php #$pmtOpts=accessData('paymentOptions'); - this is set up at the top of the script now (to facilitate paypal standard immediate redirect)
                  if(!$pmtOpts || count($pmtOpts)==0){$pmtOpts=array('cc');} //make sure at least ONE payment option is available - default to credit card
                  //REMOVE any pmt options that SHOULD NOT be offered here
                  if(in_array('amz',$pmtOpts)){$ky=array_search('amz',$pmtOpts);array_splice($pmtOpts,$ky,1);$pmtOptCt--;} 
                  //if there is more than one option, create an option select list here
                  if(count($pmtOpts)>1){
                     $curPmtOpt=$_SESSION['cart']['pmtMethod']?$_SESSION['cart']['pmtMethod']:(accessData('paymentOptDef')?accessData('paymentOptDef'):'');
                     ?>
                     <tr>
                     <td align="right">P<span class="mobileHide">ay</span>m<span class="mobileHide">en</span>t&nbsp;Type:</td>
                     <td align="left"><select id="pmtMethod" name="pmtMethod" onchange="updatePmtMethod();">
                     <option value="">-- Select One --</option>
                     <?php foreach($pmtOpts as $pOpt){
                        if(!$_SESSION['cart']['pmtFrequency'] || strpos('cc eft',$pOpt)!==false){ //allow ONLY credit card or eft payment types if reordering is requested
                           print '<option value="'.$pOpt.'"'.($pOpt==$curPmtOpt?' selected':'').'>'.accessData('pmtKeys',$pOpt).'</option>';}
                        } ?>
                     </select>
                     </td>
                     </tr>
                  <?php }else{ //if only one payment type is available, create a hidden variable with the pmtMethod in it ?>
                     <input type="hidden" name="pmtMethod" id="pmtMethod" value="<?php print $pmtOpts[0]; ?>" />
                  <?php }
                  //setup payment type options
                  foreach($pmtOpts as $pOpt){
                     //setup enclosing tables ONLY IF there is more than one payment option
                     if(count($pmtOpts)>1){print '<tr><td colspan="2" align="left">
                     <table cellpadding="3" cellspacing="0" border="0" id="'.$pOpt.'" style="display:'.((count($pmtOpts)==1 || $pOpt==$curPmtOpt)?'':'none').';width:100%;margin:0px;">';}
                     //add payment type specific inputs
                     switch($pOpt){
                        case 'stripe': 
                           if(empty(accessData('stripe_postcheckout'))){ ?>
                              <tr><td colspan="2">
                              <input type="hidden" name="stripeToken" id="stripeToken" value="<?php #print $_SESSION['cart']['stripe']['confToken']??""; force recreation of a new token each time through - cannot update existing tokens ?>" />
                              <input type="hidden" name="stripeTokenObj" id="stripeTokenObj" value="" />
                              <input type="hidden" name="stripePmtType" id="stripePmtType" value="" />
                              <?php $gwPmtPath='cart'; $gwAction='pmt_token'; require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/stripe/cms_interface.php"); ?>
                              </td></tr>
                           <?php }else{ ?>
                              <tr><td colspan="2" class="shopReviewAlert">You will complete payment after reviewing your order.</td></tr>
                           <?php }
                        break;
                        case 'cc': if($_SESSION['masterPrefs']['cartShowCardNameInput']){ //7-18-22 HODAG ?>
                           <tr>
                           <td align="right">Card&nbsp;Owner:</td>
                           <td align="left"><input type="text" name="ccName" id="ccName" class="shopFields" value="<?php print @decryptData($cryptPswd,$_SESSION['cart']['cc']['ccName']); ?>" /></td>
                           </tr><?php } ?><tr>
                           <td align="right">Card&nbsp;Num<span class="hide479">ber</span>:</td>
                           <td align="left">
                              <input type="text" name="ccNum" id="ccNum" class="shopFields" value="<?php 
                              //only display the last 4 digits of the credit card number
                              if(@$_SESSION['cart']['cc']['ccNum']){
                                 $ccn=@decryptData($cryptPswd,$_SESSION['cart']['cc']['ccNum']);
                                 for($i=0;$i<(strlen($ccn)-4);$i++){print '*';} print substr($ccn,-4);
                              }
                              ?>" maxlength="24" onkeyup="ccInputProcess();" />
                           </td>
                           </tr><tr>
                           <td align="right">Card&nbsp;Type:</td>
                           <td align="left"><?php print selectLists('ccType','cc',@decryptData($cryptPswd,$_SESSION['cart']['cc']['ccType']),"",0); ?></td>
                           </tr><tr>
                           <td align="right">Expiration:</td>
                           <td align="left">
                              <?php print selectLists('ccExpM','numMonth',decryptData($cryptPswd,$_SESSION['cart']['cc']['ccExpM']),"",0,"","billingExpMonth","mm"); 
                              ?><span class="ccExpDivider">&nbsp;/&nbsp;</span><?php print selectLists('ccExpY','numYear',decryptData($cryptPswd,$_SESSION['cart']['cc']['ccExpY']),"",0,"","billingExpYear","yyyy"); ?>
                           </td>
                           </tr><?php if(@$_SESSION['masterPrefs']['requireCVV']!='no'){ ?><tr>
                           <td align="right">CVV Code:</td>
                           <td align="left">
                              <div style="position:relative;">
                                 <input type="text" name="ccCVV" id="ccCVV" class="shopFieldsSM" value="<?php  #print $_SESSION['cart']['cc']?decryptData($cryptPswd,$_SESSION['cart']['cc']['ccCVV']):""; 
                                 //obscure the CVV code as well
                                 if(@$_SESSION['cart']['cc']['ccCVV']){
                                    $ccv=@decryptData($cryptPswd,$_SESSION['cart']['cc']['ccCVV']);
                                    for($i=0;$i<strlen($ccv);$i++){print '*';}
                                 }
                                 ?>" /> 
                                 &nbsp;&nbsp;<a href="javascript:void(0);" id="cvvHelpLink" 
                                 onmouseover="$('#cvv2_help').css('display','block');" onmouseout="$('#cvv2_help').css('display','none');" onclick="$('#cvv2_help').css('display',($('#cvv2_help').css('display')=='none'?'block':'none'));">What is this?</a>
                                 <img src='/_images/estore/cvv2help.jpg' id='cvv2_help' />
                              </div>
                           </td>
                           </tr>
                           <?php } 
                           if(accessData('saveUserPmtData') && accessData('txnUserAccts') && @$_SESSION['usract']['id']){ #show save cc data if allowed
                              if(!$_SESSION['cart']['pmtFrequency']){ ?>
                                 <tr>
                                 <td align="right"><input type="checkbox" name="ccSave" id="ccSave" value="1" <?php if(@decryptData($cryptPswd,$_SESSION['cart']['cc']['ccSave'])){print ' checked';} ?> /></td>
                                 <td align="left" style="padding-top:6px;"><label for="ccSave"><span class="italic">&nbsp;Remember my credit card info</span></label></td>
                                 </tr><?php 
                              }elseif($_SESSION['cart']['pmtFrequency']){ ?>
                                 <tr>
                                 <td align="right"><input type="hidden" name="ccSave" id="ccSave" value="1" /></td>
                                 <td align="left" style="padding-top:6px;line-height:normal;font-size:11px;">
                                 &nbsp;* credit card data will be saved for auto reorder processing
                                 <br />&nbsp; &nbsp;you can update your card via your <a href="javascript:showPopDiv('ac','','acct','overview');">user account</a> anytime
                                 </td>
                                 </tr><?php 
                              }
                           }
                        break;
                        case 'eft': ?>
                           <tr>
                              <td align="right">Bank Account #:</td>
                              <td align="left"><input type="text" id="eftAccount" name="eftAccount" class="shopFields" value="<?php 
                              //display standin for eft numbers
                              if(@$_SESSION['cart']['eft']['eftAccount']){
                                    $eftAct=@decryptData($cryptPswd,$_SESSION['cart']['eft']['eftAccount']);
                                    for($i=0;$i<(strlen($eftAct)-3);$i++){print '*';} print substr($eftAct,-3);
                              }
                              ?>" /></td>
                           </tr><tr>
                              <td align="right">Bank Routing #:</td>
                              <td align="left"><input type="text" id="eftRouting" name="eftRouting" class="shopFields" value="<?php 
                              //display standin for eft numbers
                              if(@$_SESSION['cart']['eft']['eftRouting']){
                                    $eftRt=@decryptData($cryptPswd,$_SESSION['cart']['eft']['eftRouting']);
                                    for($i=0;$i<(strlen($eftRt)-3);$i++){print '*';} print substr($eftRt,-3);
                              }
                              ?>" /></td>
                           </tr>
                        <?php
                        break;
                        case 'po': ?>
                           <tr class="poNumber">
                              <td align="right">PO <span class="hide599">Number</span><span><span class="show599">#</span></span>:</td>
                              <td align="left"><input type="text" id="poNum" name="poNum" class="shopFields" value="<?php print @$_SESSION['cart']['po']['num']; ?>" /></td>
                           </tr><?php if($_SESSION['masterPrefs']['poPmtUpload']=='yes'){ ?><tr class="poUpload">
                              <td align="right">PO Upload:</td>
                              <td align="left">
                                    <!--<input type="hidden" name="MAX_FILE_SIZE" value=5400000>--><!--NOTE that 5MB is exactly 5242880 bytes, so we provide some grace here-->
                                    <input type="file" name="poDoc__new" id="poDoc__new" class="shopFields" />
                                    <?php if($_SESSION['cart']['po']['doc']){ ?><div class="poDocUploaded">
                                    &#x00bb; Uploaded: <?php print basename($_SESSION['cart']['po']['doc']); ?></div><?php } ?>
                              </td>
                           </tr><?php } if($_SESSION['masterPrefs']['poPmtMsg']){ ?><tr class="poNotes">
                              <td align="right">&nbsp;</td>
                              <td align="left"><?php print nl2br($_SESSION['masterPrefs']['poPmtMsg']); ?>
                              </td>
                           </tr>
                        <?php }
                        break;
                        case 'pc': ?>
                           <tr>
                              <td>&nbsp;</td>
                              <td align="left">Please mail your payment to: <br /><strong></strong><br />Your order will be processed once we receive your payment.</td>
                           </tr>
                        <?php
                        break;
                        case 'pp': ?>
                           <tr>
                              <td valign="middle"><img src="/_images/estore/paypal-checkout-new-sm.jpg" alt="PayPal Checkout" style="display:block;" /></td>
                              <td align="left" style="padding-left:10px;">After reviewing your order, you will be<br class="hide420" />taken to <strong>PayPal</strong> to complete payment.</td>
                           </tr>
                        <?php
                        break;
                        case 'ppxpress': ?>
                           <tr>
                              <td align="center" colspan="2" style="padding-top:10px;">
                                    <a href="javascript:document.pForm.submit();" onclick="javascript:return document.pForm.onsubmit();"><img 
                                    class="mouseTogOpacity" src="/_images/estore/paypal-express-checkout.png" alt="PayPal Express Checkout" /></a>
                              </td>
                           </tr>
                        <?php
                        break;
                        case 'prepaid':
                        case 'pc':
                        case 'offline':
                        break;
                     }
                     //close the payment type table IF there is more than one payment option
                     if(count($pmtOpts)>1){print '</table></td></tr>';}
                  }//cloase pmtOpts
                  if(function_exists('customPmtInputs')){customPmtInputs();} //6-11-26 Cavcom New Balance
                  } #close payment option inputs when payment is required ?>

                  <?php //show account login or setup inputs here if an account is REQUIRED for this order and no acct is active - DBH 1-3-24
                  if(accessData('txnUserAccts') && $_SESSION['cart']['reorderItems'] && !$_SESSION['usract']['id'] && accessData('accountCheckPostPurchase')){ ?>
                  <tr>
                  <td colspan="2" align="left">
                     <div class="shopShopOptDivider"></div><h3 class="eStoreH3">Account Setup</h3>
                     <div style="font-size:.9em;line-height:1.2em;font-style:italic;color:#2d7700;"><?php
                     print 'An account is required for '.(in_array('itemMembership',$_SESSION['cart']['reorderItems'])?accessData('accountMembershipTitleReceipt').' access':
                     (stripos($_SESSION['masterPrefs']['reorderCartNote'],'AutoShip')!==false?'autoship':'recurring').' orders').'.';
                     ?>
                     <br />If you already have an account, please <a href="javascript:showPopDiv('ac','','acct','overview');">log in now</a>.</div>
                  </td>
                  </tr><tr>
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;--><div style="line-height:1.2em;">Acc<span class="hide479">oun</span>t&nbsp;Email:</div></td>
                  <td align="left"><input type="text" name="aemail" id="aemail" class="shopFields" value="<?php print decryptData($cryptPswd,$_SESSION['cart']['acctSetup']['aemail']?$_SESSION['cart']['acctSetup']['aemail']:($_SESSION['cart']['shipping']['email']??'')); ?>" /></td>
                  </tr><tr>
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;--><div style="line-height:1.2em;">Password:</div></td>
                  <td align="left"><input type="password" name="apswd" id="apswd" class="shopFields" value="<?php print decryptData($cryptPswd,$_SESSION['cart']['acctSetup']['apswd']??''); ?>" /></td>
                  </tr>
                  <?php } //close account setup ?>

                  <?php if(!empty($_SESSION['masterPrefs']['howFoundUs'])){ #add how did you find up select list if required 
                     $howFoundCart=$_SESSION['cart']['howFoundUs']??""; ?>
                  <tr>
                  <td colspan="2" align="left">
                     <div class="shopShopOptDivider"></div><h3 class="eStoreH3 billingSubtitle">How did you hear about us?</h3></td>
                  </tr><tr>
                  <td>&nbsp;</td>
                  <td align="left"><select name="howFoundUs" id="howFoundUs" onchange="toggleFoundInput();" class="shopSelect">
                  <option value="">-- Select One --</option>
                  <?php
                     $fOpts=explode("\n",$_SESSION['masterPrefs']['howFoundUs']);
                     foreach($fOpts as $fOpt){ if($fOpt=trim($fOpt)){
                           #error_log($_SESSION['cart']['howFoundUs'].' : '.$fOpt);
                           print '<option value="'.urlencode($fOpt).'"'.(urlencode($howFoundCart)==urlencode($fOpt)?' selected':'').'>'.$fOpt.'</option>';
                     }}
                  ?>
                  <option value="_other" <?php print $howFoundCart=='_other'?' selected':''; ?>>Other</option>
                  </select></td>
                  </tr><tr>
                  <td align="right" valign="middle"><div class="howFoundUsOtherInput" style="display:<?php print $howFoundCart=='_other'?'block':'none'; ?>;">Other:</div></td>
                  <td align="left">
                     <div class="howFoundUsOtherInput" style="display:<?php print $howFoundCart=='_other'?'block':'none'; ?>;">
                        <input type="text" name="howFoundUsOther" id="howFoundUsOther" class="shopFields" value="<?php print $_SESSION['cart']['howFoundUsOther']??""; ?>" />
                     </div>
                  </td>
                  </tr>
                  <?php } 
                  //show newsletter/text message signup inputs here (shown on shipping page if no billing page on this checkout)
                  print checkoutSignupInputs();
                  ?><tr>
                  <td colspan="2">
                     <div id="shopBillNavBtns" class="shopNavBtnsDiv">
                           <?php if($_SESSION['cart']['shipOrder']){ ?>
                              <a href="javascript:cartNav('shipping');" class="shopBtn2 cssBtnBack" style="margin-left:0px;"><span class="shopBtnArrows">&#x2039;</span> Back<span class="hide320 hide420"> To Shipping</span></a>
                           <?php }else{ ?>
                              <a href="javascript:cartNav('cart');" class="shopBtn2 cssBtnBack" style="margin-left:0px;"><span class="shopBtnArrows">&#x2039;</span> Back<span class="hide320 hide420"> To Cart</span></a>
                           <?php } ?>
                           <a href="javascript:document.pForm.submit();" onclick="javascript:return document.pForm.onsubmit();" class="shopBtn1" style="margin-right:0px;">Review Order <span class="shopBtnArrows">&#x203a;</span></a>
                           <div style="clear:both;"></div>
                     </div>
                     <div class="shopNavSubmittingDiv">
                           <img id="shopReviewSubmitAnim" src="/_images/shared/_loading/circle-arrows.gif" width="16" height="16" alt="submitting" />
                        <a href="#" class="shopBtnDead" style="margin-left:0px;">Processing</a>
                     </div>
                  </td>
                  </tr>
               </table>
            </form>
        </div>
    </div>
</div>

<!--<script type="text/javascript" src="/_js/validator.js"></script>-->
<script>
   <?php if($_SESSION['cart']['shipOrder']){ //1-23-26 Moore - allow use of ship address for billing ?>
   shipAddr=<?php print json_encode($_SESSION['cart']['shipping']); ?>;
   function toggleBillingAddrDisp(init){
      if($("#billingUseShipping").length==0){return;}
      ushp=$("#billingUseShipping").prop('checked');
      $(".blInputs").css({display:ushp?'none':'table-row'});
      if(ushp){
         $(".blInputs input,.blInputs select").each(function(){
            $(this).val(shipAddr[$(this).attr('id')]);
         });
      }else if(init!=1){
         $(".blInputs input:not([type='hidden'],.blInputs select").val('');
         //$(".blInputs input,.blInputs select").val('');
      }
   }
   toggleBillingAddrDisp(1);
   <?php } ?>
	
	//function updateFreqOpts(){
	//	$("#processDate").css('display',($("#pmt_frequency").val()=="One-Time"?'none':'block'));
	//}
	
	function toggleFoundInput(){
		$(".howFoundUsOtherInput").css('display',($("#howFoundUs").val()=='_other'?'block':'none'));
	}
	
	function updatePmtMethod(){
		showTbl=$("#pmtMethod").val();
		ckTbls=[<?php $pKeys=accessData('pmtKeys'); $pLst=""; foreach($pKeys as $pKey=>$pNm){$pLst.=($pLst!=""?',':'')."'".$pKey."'";} print $pLst; ?>];
		for(i=0;i<ckTbls.length;i++){if($("#"+ckTbls[i]).length>0){$("#"+ckTbls[i]).css('display',(showTbl==ckTbls[i]?'':'none'));}} //table
	}

   //cc number and type auto processing added 7-18-22 HODAG - shared with account.php recurring payment updates
   var ccPrevStr="";
   var ccCardType="";
   var ccAmexDivs=[4,10];
   var ccCardDivs=[4,8,12];
   function ccInputProcess(){//clean CC num and insert a dash at required intervals
      /*All American Express card account numbers are embossed and begin with 37 or 34. This rule applies to all AmEx cards. By comparison, Visa card numbers begin with 4, Mastercard's start with 5 and Discover's — with 6.*/
      ccCurStr=ccVal=$("#ccNum").val();
      ccVal = ccVal.replace(/\D/g,'').split("");
      //detect card type and set type select if needed
      if(ccVal.length>0 && ccVal.length<4){ //https://creditcardjs.com/credit-card-type-detection
         if(ccVal[0]=='3'){ccCardType='American Express';} //34 or 37 - 3 can also be diners club but we don't accept that so just 3 is OK
         if(ccVal[0]=='4'){ccCardType='Visa';}
         if(ccVal[0]=='5'){ccCardType='<?php print array_key_exists('MasterCard',accessData('acceptedCards'))?'MasterCard':'Mastercard'; ?>';}
         if(ccVal[0]=='6'){ccCardType='Discover';}//console.log('ccCardType: '+ccCardType);
         if($("#ccType").val()!=ccCardType){//console.log($('#ccType option[value="'+ccCardType+'"]').length);
            if(ccCardType!="" && $('#ccType option[value="'+ccCardType+'"]').length==0){alert('Sorry, '+ccCardType+' is not accepted.');$("#ccNum").val('');return;}
            $("#ccType").val(ccCardType);
         }
      }
      ccNewStr=""; 
      for(i=0;i<ccVal.length;i++){
         ccNewStr+=ccVal[i];
         if(((ccCardType!='American Express' && ccCardDivs.indexOf(i+1)!=-1) || (ccCardType=='American Express' && ccAmexDivs.indexOf(i+1)!=-1)) && ((i+1)<ccVal.length||ccPrevStr.length<=ccCurStr.length)){ccNewStr+='-';}
      } 
      $("#ccNum").val(ccNewStr);
      ccPrevStr=ccNewStr;
   }
	
	<?php /*set a javscript variable indicating whether or not there is are saved payment numbers*/ 
	print 'var ccNumSaved='.(@$_SESSION['cart']['cc']['ccNum']?'1':'0').";\n";  
	print 'var eftActSaved='.(@$_SESSION['cart']['eft']['eftAccount']?'1':'0').";\n";   
	print 'var eftRtSaved='.(@$_SESSION['cart']['eft']['eftRouting']?'1':'0').";\n";  
	?>
	//make sure all necessary fields have been completed
	$(document).ready(function(){
		frmvalidator = new Validator("pForm");
      frmvalidator.addValidation("firstName","req","A billing first name is required");
      frmvalidator.addValidation("lastName","req","A billing last name is required");
      <?php ## Standard email validation checks(when checkoutEmailNoValidate is false)
      if(!$_SESSION['cart']['shipping']['email'] && !$_SESSION['usract']['eAdd'] #include an email input here if there is no shipping email AND no default account email
      && !(accessData('txnUserAccts') && $_SESSION['cart']['reorderItems'] && !$_SESSION['usract']['id'] && accessData('accountCheckPostPurchase'))){ #ONLY check for billing email IF NOT requiring an account email ?>
         frmvalidator.addValidation("email","req","An email address is required");
         <?php if(!$_SESSION['masterPrefs']['checkoutEmailNoValidate']){ #standard email validation check ?>
            frmvalidator.addValidation("email","email","Your email address must be valid");
         <?php } if(!$_SESSION['masterPrefs']['checkoutEmailNoConfirm']){ ?>
            frmvalidator.addValidation("emailConfirm","req","An email confirmation is required");
            //frmvalidator.addValidation("emailConfirm","email","Your email confirmation must be valid"); - not needed because confirmation must match original email, which is validated here or below
         <?php } 
      } if(empty($_SESSION['cart']['shipping']['phone']) && empty($_SESSION['masterPrefs']['checkoutPhoneOptional'])){ ?>
         frmvalidator.addValidation("phone","req","A phone number is required");
      <?php } ?>
      //frmvalidator.addValidation("address","req","A billing address is required"); - handled below
      frmvalidator.addValidation("city","req","A billing city is required");
      frmvalidator.addValidation("state","req","A billing state is required");
      frmvalidator.addValidation("zip","req","A billing zip/postal code is required.\nEnter n/a if you don't have a zip/postal code.");
		<?php if(@$_SESSION['masterPrefs']['howFoundUsReq']=='yes'){ ?>
			frmvalidator.addValidation("howFoundUs","req","Please indicate how you heard about us");
		<?php } ?>
		frmvalidator.setAddnlValidationFunction(prepFormSubmit);
	});
	function prepFormSubmit(){
      //basic email validation if needed - may be extra if using full validation above, but no harm in checking again here
		if($("#email").length>0 && ($("#email").val().indexOf('@')==-1||$("#email").val().indexOf('.')==-1)){alert("Your email addresses must be valid.");$("#email").focus();return false;}
      //check for email confirmation match if needed
      if($("#email").length>0 && $("#emailConfirm").length>0 && $("#email").val()!=$("#emailConfirm").val()){alert("Your email addresses do not match.");$("#email").focus();return false;}
      //only require address 1 if address 2 has no value (move address 2 to address 1 if needed)
      if($("#address").val()==""&&($("#address2").length>0&&$("#address2").val()!="")){$("#address").val($("#address2").val());$("#address2").val('');}
      if($("#address").val()==""){alert("A billing address is required");$("#address").focus();return false;}
      //check for account email and pswd if required
      if($("#aemail").length>0){
         if($("#aemail").val()==""){alert("Please enter an account email.");$("#aemail").focus();return false;}
		   if($("#aemail").val().indexOf('@')==-1||$("#aemail").val().indexOf('.')==-1){alert("Your account email addresses must be valid.");$("#aemail").focus();return false;}
      }
      if($("#apswd").length>0 && $("#apswd").val()==""){alert("Please enter an account password.");$("#apswd").focus();return false;}
		<?php if($_SESSION['cart']['orderTotal']>0 || $_SESSION['cart']['pmtDelayItems']){ ?>
		//first check that a payment method has been chosen
		if($("#pmtMethod").val()=="" /*&& $("#ppxpress").prop('checked')==false*/){alert("Please select a payment type");$("#pmtMethod").focus();return false;}
		//validate payment inputs depending on payment type selection
		switch($("#pmtMethod").val()){
         case 'stripe':<?php if(empty(accessData('stripe_postcheckout'))){ ?>  
            if($("#stripeToken").val()==""){stripeGetConfirmationToken(); return false;} //submission will be completd in the stripeGetConfirmationToken() function since it has async elements
            <?php } ?>
         break;
			case 'cc':
				if($("#ccName").length>0 && $("#ccName").val()==""){alert("Please enter the name on your credit card");$("#ccName").focus();return false;}
				if($("#ccNum").val()==""){alert("Please enter a credit card number");$("#ccNum").focus();return false;}
				if($("#ccType").val()==""){alert("Please select a credit card type");$("#ccType").focus();return false;}
				if($("#ccExpM").val()==""){alert("Please select an expiration month");$("#ccExpM").focus();return false;}
				if($("#ccExpY").val()==""){alert("Please select an expiration year");$("#ccExpY").focus();return false;}
				if($("#ccCVV").length>0 && $("#ccCVV").val()==""){alert("Please enter your credit card CVV code");$("#ccCVV").focus();return false;}
				//remove any * or - characters from the credit card number before testing it
				ccNum=$("#ccNum").val().split('*').join('').split('-').join(''); badChars = ccNum.search("[^0-9]");
				if(badChars>=0){alert("please enter a numeric credit card number \n(no spaces)"); $("#ccNum").focus(); return false;}
			break;
			case 'eft':
				//if($("#eftAccount").val()==""){alert("Please enter your bank account number");$("#eftAccount").focus();return false;}
				//if($("#eftRouting").val()==""){alert("Please enter your bank routing number");$("#eftRouting").focus();return false;}
				eftAct=$("#eftAccount").val(); if(eftActSaved==1){eftAct=eftAct.split('*').join('');} badChars = eftAct.search("[^0-9]");
				if(badChars>=0){alert("Please enter a numeric bank account number \n(no spaces or dashes)"); $("#eftAccount").focus(); return false;}
				eftRt=$("#eftRouting").val(); if(eftRtSaved==1){eftRt=eftRt.split('*').join('');} badChars = eftRt.search("[^0-9]");
				if(badChars>=0){alert("Please enter a numeric bank routing number \n(no spaces or dashes)"); $("#eftRouting").focus(); return false;}
			break;
			case 'po':
                <?php if($_SESSION['masterPrefs']['poNumOptional']!='yes'){ ?>
				if($("#poNum").val()==""){alert("Please enter your PO number");$("#poNum").focus();return false;}
                <?php } ?>
			break;
		}
		<?php } 
      if(function_exists('customPmtValidate')){customPmtValidate();} //6-11-26 Cavcom New Balance ?>
      processFormSubmission(1); return false; //form will be submitted after captcha check if required
		/*$(".shopNavBtnsDiv").css("display","none");
		$(".shopNavSubmittingDiv").css("display","block");
		return true;*/
	}

   function processFormSubmission(step,data){ //alert('processFormSubmission, step: '+step+', data: '+data);
      switch(step){
         case 1:
            $(".shopNavBtnsDiv").css("display","none");
            $(".shopNavSubmittingDiv").css("display","block");
            if($("#fbRecaptchaContainerInv").length>0<?php if(!empty($_SESSION['masterPrefs']['checkoutCaptchaLimited'])){ ?> && $("#s_firstName").length>0 && $("#s_firstName").val()!=$("#firstName").val()<?php } ?>){ //alert('check captcha');
               grecaptcha.execute();
            }else{
               processFormSubmission(2,'valid');
            }
         break;	
         case 2:
            //if captcha entry is incorrect, display the error, reset the submit button and load a new captcha
            if(data!='valid'){
               alert(data);
               $(".shopNavBtnsDiv").css("display","block");
               $(".shopNavSubmittingDiv").css("display","none");
               grecaptcha.reset();
            }else{
               $("#fData").val(1);
               //$("#pForm").attr('action',curBaseURL+'?s=1');
               $("#pForm")[0].submit();  //directly calls the form DOM element, bypassing the onsubmit
            }
            return false;
         break;
      }
   }
</script>
<?php if(!empty($_SESSION['masterPrefs']['checkoutCaptcha'])){ //assuming captcha v3 ?>
   <div id="fbRecaptchaContainerInv" style="position:relative;z-index:1000;"></div>
   <script>
      //captcha v2 invisible & v3
      function grecapInit(){//alert('grecapInit');
         grecapEle=$("#fbRecaptchaContainerInv")[0];
         grecaptcha.render(grecapEle, {
            'sitekey' : '<?php print accessData('recaptchaKey','v3'); ?>',
            'size' : 'invisible',
            //'badge' : 'inline',
            'callback' : function(token){
               if(!token){processFormSubmission(2,"Sorry, your submission token has expired. Please try again");}
               else{grecapValidate(token);}
            }//,
            //'expired-callback' : function(token){processFormSubmission(2,"Sorry, your submission has expired. Please try again.");}//,
            //'error-callback' : function(token){processFormSubmission(2,"Sorry, a network error was encountered. Please try again.");}
         });
      }
      function grecapValidate(grtoken){//alert('grecapValidate, grtoken: '+grtoken);
         //$.post("/_libs/recaptcha_verify.php",{},function(){alert('back');});
         //$.post("/_libs/recaptcha_verify.php?rcv="+recapVers,{gresponse:grtoken,hashret:1,ghash:$('#pForm #form_ckst').val()},
         $.post("/_libs/recaptcha_verify.php",{gresponse:grtoken,hashret:1,ghash:$('#pForm #form_ckst').val()},
            function(ret){//alert('grecapValidate return');
               ret=ret.split('|'); $('#pForm #form_hash').val(ret[1]);
               processFormSubmission(2,ret[0]);
            }
         );
      }
   </script>
   <script type="text/javascript" src="https://www.google.com/recaptcha/api.js?hl=en&onload=grecapInit" async defer"></script>
<?php } //close recaptcha check ?>
<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-autoscroll.php'); ?>

<?php 
//include any custom code from the admin if available
if(@$contentBlocks['store-billing-page']['text']){print $contentBlocks['store-billing-page']['text'];} 
//FINAL HTML OUTPUT
$addHTML=ob_get_clean(); $pData['actionContent'].=$addHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
?>