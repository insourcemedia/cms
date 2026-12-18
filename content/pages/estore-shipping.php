<?php
//first check that there is a cart session, and that it has a subTotal - if not, reroute to the cart page
if(!@$_SESSION['cart'] || !@$_SESSION['cart']['subTotal']){header("Location: ".siteHostURL().'/estore-cart'); exit;}
//next if the cart session ID was not sent back from the page form, reroute to cart page
#if($reqVars['cartSessID']!=$_SESSION['cart']['cartSessID']){header("Location: ".siteHostURL().'/estore-cart?crtErr='.urlencode("Sorry, Cart Session ID Not Found. Please Try Again.")); exit;}
if(!$_SESSION['cart']['cartSessID']){header("Location: ".siteHostURL().'/estore-cart?crtErr='.urlencode("Sorry, Cart Session ID Not Found. Please Try Again.")); exit;}
//if this store is meant to use the paypal checkout, reroute here
if(accessData('checkoutType')=='pp'){header("Location: ".siteHostURL().'/estore-ppcheckout'); exit;}
//if there is no shipping for this order, skip to the billing screen
if(!$_SESSION['cart']['shipOrder']){/*error_log('goto bill');*/header("Location: ".siteHostURL().'/estore-billing'); exit;}

//reset variables
$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr'); $preloadItems=array(); $addHTML=""; $alert=""; $estoreCheckoutPg=1;
$pmtOpts=$_SESSION['masterPrefs']['paymentOptions']; $pmtOptCt=$_SESSION['masterPrefs']['paymentOptCt']; 
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Shipping"; 
$shipList=array('firstName'=>1,'lastName'=>1,'email'=>($_SESSION['cart']['orderTotal']<=0 && !$_SESSION['usract']['eAdd'])?1:0,'store'=>0,'address'=>1,'city'=>1,'state'=>1,'country'=>1,'zip'=>1,'phone'=>0,'fax'=>0,'comments'=>0,'gift'=>0,'store_ID'=>0); 
$noBillingPage=$_SESSION['cart']['orderTotal']<=0 || ($_SESSION['masterPrefs']['paymentOptCt']==1 && $_SESSION['masterPrefs']['paymentOptions'][0]=='pp') || (!empty($_SESSION['cart']['pmtMethod']) && strpos('pp ppxpress amz',$_SESSION['cart']['pmtMethod'])!==false)?1:0; 
$shipNoEdit=$_SESSION['cart']['pmtMethod']=='amz'?1:0;

if(!@$_SESSION['cart']['shipping']){@$_SESSION['cart']['shipping']=array();} //add the shipping array if missing
	
//if formData was sent, update the cart session with that data and move onto the billing screen
if(@$fData){#error_log('process fData');
	
    $savedZip=@$_SESSION['cart']['shipping']['zip']; //save the current session zip - this will determine whether or not we automatically reload the shipping pricing below
	
	//UPDATE SHIPPING INFORMATION
	foreach($shipList as $var => $req){
		$val=$reqVars[$var];
		if($var=='address' && trim($reqVars['address2'])){$val.="\r\n".$reqVars['address2'];} //combine both address inputs if available
		//if any variable requiring a value was left blank, alert the user here
		if(!$val && $req){
			$alert.="You must enter a value for <strong>".ucfirst($var)."</strong>.<br />";
		}else{
			if($val==""&&strpos($var,'store')!==false){continue;} //6-11-26 Cavcom New Balance - dont save empty store data keys //!empty($_SESSION['masterPrefs']['shippingUseStoreLocations']) && table_exists('_estore_storefinder')
         if($var=='comments'){$val=alphaNumOnly($val,0,0,0,1,1);} //alphaNumOnly($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0,$allowPunctuation=0)
         $_SESSION['cart']['shipping'][$var]=(($var=='email' && @$val)?encryptData($cryptPswd,strtolower(trim($val)),1):$val); //add this value to the cart session - ALWAYS lowercase and encrypt email addresses if provided
		}
	}

   //5-9-25 TWRP - record company name if provided
   if($_SESSION['masterPrefs']['corporateCustomers'] && $reqVars['company']){
      $_SESSION['cart']['company']=$reqVars['company'];
   }

   //9-27-24 TWRP - add any custom checkbox selections
   if(!empty($_SESSION['masterPrefs']['shippingCheckboxOpts'])){
      foreach($_SESSION['masterPrefs']['shippingCheckboxOpts'] as $ckK => $ckV){
         if($reqVars[$ckK]){$_SESSION['cart']['shipping'][$ckK]=$reqVars[$ckK];}
      }
   }
	
    //9-20-22 process newsletter and/or text message signup
    checkoutSignupProcess('shipping',$reqVars);
	
	//UPDATE SHIPPING COSTS
	//if for some reason no shipping method was selected, alert the user
	if(/*!$_SESSION['masterPrefs']['noShippingOpts'] && */(!$shipSelect || !@$_SESSION['cart']['shipping']['zip'])){
		$alert.="You must select a shipping method and provide a valid shipping zip code.<br />";
		$_SESSION['cart']['shipSelect']=""; $_SESSION['cart']['shipTotal']=0; $_SESSION['cart']['shipPickup']=0;
	}else{
		//save the current shipping selection values, EVEN THOUGH we will reload shipping selection below since the user could have changed the shipping zip code after last loading the shipping info
		$shipSelect=explode("|",$shipSelect); 
		$_SESSION['cart']['shipSelect']=$shipSelect[0]; 
		$_SESSION['cart']['shipTotal']=number_format(floatval($shipSelect[1]),2,'.',''); //number format here because initial value could be a string ('pickup')
		$_SESSION['cart']['shipPickup']=$shipSelect[1]=='pickup'?1:0;
		//add shipping surcharge if needed
		#$_SESSION['cart']['shipSurcharge']=($_SESSION['cart']['shipping']['state']=='AK'||$_SESSION['cart']['shipping']['state']=='HI')?number_format(floatval($sitePrefs['HAsurcharge'])*$_SESSION['cart']['itemCount'],2,'.',''):0;
		//add drop shipping charge if requested
		#@$_SESSION['cart']['dropShip']=$dropShip?number_format(floatval($_SESSION['shopPrefs']['dropShipCost']),2,'.',''):0;
	}

   if(function_exists('customShipProcess')){customShipProcess();} //10-4-24 TWRP
	
	//if no alerts were thrown, we go to the billing screen OR, if the orderTotal is zero or less, go straight to the review screen
	if(!$alert){
		//first UPDATE OVERALL COST TOTALS - if the zip code submitted here is different than the one saved in session previously, also update the shipping costs
		if($savedZip!=$_SESSION['cart']['shipping']['zip']){$updateShip=1;} require("estore-updateTotals.php");
		//route according to orderTotal
		header("Location: ".siteHostURL().($noBillingPage?'/estore-review':'/estore-billing')); exit;
	}
}

//if formData was not sent, then we setup values for this screen - if there is no shipping data in the cart session yet, and this store has user accounts, read in the default user data here if available
if(!$alert && !$_SESSION['cart']['shipping'] && accessData('txnUserAccts') && @$_SESSION['usract']['id']){
	@$res=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
	@$row=processDB('assoc',$res);
	//read in default shipping data - first check for saved shipping data, and use that if available, otherwise use account address values
	if($row['shipping']&&!accessData('ignoreSavedShipping')){$shipping=unserialize($row['shipping'],['allowed_classes'=>false]);}else{$shipping=array();}
	$_SESSION['cart']['shipping']=array();
	foreach($shipList as $curVar => $req){
		switch($curVar){
			case "comments": $_SESSION['cart']['shipping']['comments']=""; break;
			case "email": $_SESSION['cart']['shipping']['email']=""; break;  //DONT include and email address if we have an active user account - we'll use the user account email address
			default: $_SESSION['cart']['shipping'][$curVar]=count($shipping)>0?$shipping[$curVar]:($row[$curVar]?$row[$curVar]:""); break;
		}
	}
	//also setup initial shipping options if a saved zip code was available
	if($_SESSION['cart']['shipping']['zip']){$updateShip=1; require("estore-updateTotals.php");}
}

ob_start(); ?>
<div id="checkoutContainerDiv">
	<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-nav.php'); ?>
    <div id="checkoutContainerContent">
        <div id="checkoutContainerShipping">
            <?php if($alert){print '<div class="shopPageAlert">'.$alert."</div>";} //display alert if needed 
            
            //setup convenience variables for allowable billing origination
            $excludeTerritoryShipping=$_SESSION['masterPrefs']['excludeTerritoryShipping']?1:0;
            $contiguousOnlyShipping=$_SESSION['masterPrefs']['contiguousOnlyShipping']||$_SESSION['cart']['noShipAlaskaHawaii']?1:0;
            $canadaShipping=$_SESSION['masterPrefs']['canadaShipping']&&(!$_SESSION['cart']['noShipCanada']||$_SESSION['masterPrefs']['canadaNoShipPostAddressAlert'])?1:0;
            $globalShipping=$_SESSION['masterPrefs']['globalShipping']&&!$_SESSION['cart']['noShipGlobal']?1:0;
            //split the address into 2 array items in case we're using 2 address lines
            $addressDisp=accessData('accountsAddress2Line')?explode("\r\n",$_SESSION['cart']['shipping']['address']):array($_SESSION['cart']['shipping']['address'],''); 
            //6-24-24 HODAG - add Canada sales tax rates if applicable
            if(($globalShipping||$canadaShipping) && !empty($_SESSION['masterPrefs']['canadaOrdersTaxable'])){
               if(empty($_SESSION['masterPrefs']['salesTaxRates'])){$_SESSION['masterPrefs']['salesTaxRates']="";} //make sure the salesTaxRates variable is available
               $provinces=selectLists("","provinces","","retarray"); #errorLogArray($provices);
               foreach($provinces as $abv => $nm){ 
                  if(!empty($_SESSION['masterPrefs']['prov_'.$abv]) && strpos($_SESSION['masterPrefs']['salesTaxRates'],$abv)===false){
                     $_SESSION['masterPrefs']['salesTaxRates'].=($_SESSION['masterPrefs']['salesTaxRates']?"\n":"").
                     $abv.'='.$_SESSION['masterPrefs']['prov_'.$abv];
                  }
               }
            } 
            //3-4-25 SMEI - if not allowing global or canada shipping, make SURE the saved ship to country is United States
            if(!empty($_SESSION['cart']['shipping']['country']) && !$canadaShipping && !$globalShipping){$_SESSION['cart']['shipping']['country']='United States';}
            ?>

            <form action="/estore-shipping" name="pForm" id="pForm" method="post" style="margin:0px;padding:0px;">
            	<input type="hidden" name="cartSessID" id="cartSessID" value="<?php print $_SESSION['cart']['cartSessID']; ?>" />
               <input style="position:absolute;top:-3000px;" type="submit" value="submit" /><!--hidden submit button - allows return key to process form submission-->
               <input type="hidden" name="fData" id="fData" value="0" />
               <input type="hidden" name="utx" id="utx" value="<?php print $_SESSION['usract']['taxID']?1:0; ?>" />
               <input type="hidden" name="sbt" id="sbt" value="<?php print $_SESSION['cart']['subTotal']; ?>" />
               
               <input type="hidden" name="stv" id="stv" value="<?php print $_SESSION['cart']['salesTaxableValue']??0; ?>" />
               <input type="hidden" name="str" id="str" value="<?php print str_replace(' ','',str_replace('"','',str_replace("\r",'',str_replace("\n",";",$_SESSION['masterPrefs']['salesTaxRates']??'')))); ?>" />
               <input type="hidden" name="stc" id="stc" value="<?php print $_SESSION['cart']['salesTaxRate']??0; ?>" />
               <input type="hidden" name="stl" id="stl" value="<?php print $_SESSION['cart']['shipping']['state'].$_SESSION['cart']['shipping']['zip']; ?>" />
               <input type="hidden" name="sts" id="sts" value="<?php print !empty($_SESSION['masterPrefs']['shippingSalesTax']) && $_SESSION['masterPrefs']['shippingSalesTax']=='yes'?1:0; ?>" />
               <input type="hidden" name="ste" id="ste" value="<?php print !empty($_SESSION['masterPrefs']['shipSalesTaxEmbed']) && $_SESSION['masterPrefs']['shipSalesTaxEmbed']=='yes'?1:0; ?>" />
               <input type="hidden" name="stsc" id="stsc" value="<?php print !empty($_SESSION['masterPrefs']['caShippingSalesTax']) && $_SESSION['masterPrefs']['caShippingSalesTax']=='yes'?1:0; ?>" />
               <input type="hidden" name="stec" id="stec" value="<?php print !empty($_SESSION['masterPrefs']['caShipSalesTaxEmbed']) && $_SESSION['masterPrefs']['caShipSalesTaxEmbed']=='yes'?1:0; ?>" />
               <input type="hidden" name="sepc" id="sepc" value="<?php print $_SESSION['masterPrefs']['canadaSeparateProcessing']??0; ?>" />
               <input type="hidden" name="caip" id="caip" value="<?php print $_SESSION['canadaIP']??0; ?>" />
            
               <input type="hidden" name="fsa" id="fsa" value="<?php print !empty($_SESSION['masterPrefs']['freeShipAlertMsg'])?1:0; ?>" />
               <input type="hidden" name="pua" id="pua" value="<?php print !empty($_SESSION['masterPrefs']['pickupAlertMsg'])?1:0; ?>" />
               <input type="hidden" name="vsh" id="vsh" value="<?php print $_SESSION['masterPrefs']['verifyShipAddr']=='yes'||(accessData('flatRateShipping')&&($_SESSION['masterPrefs']['canadaShippingRates']||$_SESSION['masterPrefs']['globalShippingRates']))?1:0; ?>" />
               <input type="hidden" name="frs" id="frs" value="<?php print accessData('flatRateShipping')?1:0; ?>" />
               <input type="hidden" name="cas" id="cas" value="<?php print !empty($_SESSION['masterPrefs']['canadaShipping'])&&empty($_SESSION['cart']['noShipCanada'])?1:0; //no ship canada alert ?>" />
               <input type="hidden" name="gls" id="gls" value="<?php print !empty($_SESSION['masterPrefs']['globalShipping'])&&empty($_SESSION['cart']['noShipGlobal'])?1:0; //no ship global alert ?>" />
               <input type="hidden" name="tga" id="tga" value="<?php print !empty($_SESSION['masterPrefs']['canadaNoShipPostAddressAlert'])||!empty($_SESSION['masterPrefs']['globalNoShipPostAddressAlert'])?1:0; //toggle no ship alert ?>" />
               <input type="hidden" name="ccd" id="ccd" value="<?php print $_SESSION['masterPrefs']['currencyCodeDisp']; //currency code suffix for display if set (HODAG) ?>" />
               <!--<input type="hidden" name="dsc" id="dsc" value="<?php #print $_SESSION['masterPrefs']['dropShipCost']; ?>" />-->
               <input type="hidden" name="addressSaved" id="addressSaved" value="<?php print $addressDisp[0]; ?>" />
               <input type="hidden" name="address2Saved" id="address2Saved" value="<?php print $addressDisp[1]; ?>" />
               <input type="hidden" name="citySaved" id="citySaved" value="<?php print $_SESSION['cart']['shipping']['city']; ?>" />
               <input type="hidden" name="stateSaved" id="stateSaved" value="<?php print $_SESSION['cart']['shipping']['state']; ?>" />
               <input type="hidden" name="zipSaved" id="zipSaved" value="<?php print $_SESSION['cart']['shipping']['zip']; ?>" />
               <input type="hidden" name="countrySaved" id="countrySaved" value="<?php print $_SESSION['cart']['shipping']['country']; ?>" />
               <table border="0" cellpadding="0" cellspacing="0" id="shopShipTable">
                  <tr>
                  <td colspan="2" align="left"><h3 class="eStoreH3"><?php print !empty($_SESSION['masterPrefs']['shippingTitle'])?$_SESSION['masterPrefs']['shippingTitle']:'Shipping Information'; ?></h3><?php
                  if((($_SESSION['masterPrefs']['globalShipping']&&$_SESSION['cart']['noShipGlobal'])||($_SESSION['masterPrefs']['canadaShipping']&&$_SESSION['cart']['noShipCanada']))&&$_SESSION['masterPrefs']['showAlertsInShipHeader']){ 
                     //10-5-23 - for now the post address alert display is only setup for Canada, not global stores
                     $hideShipAlert=$_SESSION['masterPrefs']['canadaNoShipPostAddressAlert']&&(!$_SESSION['masterPrefs']['canadaContentByIP']||!$_SESSION['canadaIP'])&&(!$_SESSION['cart']['shipping']['country']||$_SESSION['cart']['shipping']['country']=='United States')?1:0; ?>
                     <div id="shopShipRestrictionAlert"<?php if($hideShipAlert){ ?> style="display:none;"<?php } ?>>There are items in your cart that cannot be shipped outside of the US</div><?php 
                  } ?>
                  </td>
                  </tr><tr>
                  <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->Name:</td>
                  <td align="left"><input type="text" name="firstName" id="firstName" class="shopFieldsSM" value="<?php print @$_SESSION['cart']['shipping']['firstName']; ?>" /><input 
                  type="text" name="lastName" id="lastName" class="shopFieldsSM" value="<?php print @$_SESSION['cart']['shipping']['lastName']; ?>" style="margin-right:0px;" /></td>
                  </tr><?php //only show email address here if we are using some type of store tracking system (want email address ASAP in that case) OR there is no billing for this order AND no user account email

                  #error_log('noBillingPage: '.$noBillingPage);
                  $shipEmailShow=!$_SESSION['usract']['eAdd'] && (!empty($_SESSION['masterPrefs']['shipEmailPhoneReq']) || accessData('estoreDataTracking') || $_SESSION['cart']['shipping']['email'] || $noBillingPage)?1:0;
                  $shipPhoneShow=$shipEmailShow==1 || !empty($_SESSION['masterPrefs']['shipEmailPhoneReq']) || $_SESSION['cart']['orderTotal']<=0?1:0;
                    //error_log('shipEmailShow: '.$shipEmailShow);
					   if($shipEmailShow){ ?>
                     <tr>
                     <td align="right"><!--<span class="alertRed">*</span>&nbsp;--><div style="line-height:1.2em;">Email<!--<span class="hide599"> Address</span>-->:<div id="shopEmailRecipAlert">(<span class="hide599">for&nbsp;</span>receipt)</div></div></td>
                     <td align="left"><input type="text" name="email" id="email" class="shopFields" value="<?php print @decryptData($cryptPswd,$_SESSION['cart']['shipping']['email']); ?>" /></td>
                     </tr><?php if(!$_SESSION['masterPrefs']['checkoutEmailNoConfirm']){ ?><tr>
                        <td align="right"><!--<span class="alertRed">*</span>&nbsp;--><div style="line-height:1.1em;">Email Confirm:</div></td>
                        <td align="left"><input type="text" name="emailConfirm" id="emailConfirm" class="shopFields" value="<?php print @decryptData($cryptPswd,$_SESSION['cart']['shipping']['email']); ?>" /></td>
                        </tr>
                     <?php } 
                  } 
                  if($shipPhoneShow){ ?>
                     <tr>
                     <td align="right"><span id="phonePfx"<?php print $_SESSION['cart']['orderPrefs']['textAlerts']=='yes'?'':' style="display:none;"'; ?>>Cell </span>Phone:</td>
                     <td align="left"><input type="text" name="phone" id="phone" class="shopFields" value="<?php print @$_SESSION['cart']['shipping']['phone']; ?>" /></td>
                     </tr>
                  <?php } 
                  if($_SESSION['masterPrefs']['corporateCustomers']){ ?>
                     <tr>
                     <td align="right">Company:</td>
                     <td align="left"><input type="text" name="company" id="company" class="shopFields" value="<?php print @$_SESSION['cart']['company']; ?>" /></td>
                     </tr>
                  <?php }
                  if($shipNoEdit){ //amazon pay only displays amazon selected shipping address WHICH IS NOT EDITABLE ?>
                     <tr><td align="right" valign="top">Address:</td><td align="left" valign="top"><div class="addressDisplayOnly"><?php print $_SESSION['cart']['shipping']['address'].
                     ($_SESSION['cart']['shipping']['address2']?'<br />'.$_SESSION['cart']['shipping']['address2']:'').'<br />'.
                     $_SESSION['cart']['shipping']['city'].', '.$_SESSION['cart']['shipping']['state'].'<br />'.
                     $_SESSION['cart']['shipping']['zip'].
                     ($_SESSION['cart']['shipping']['country']!='United States'?'<br />'.$_SESSION['cart']['shipping']['country']:''); ?></div>
                     <input type="hidden" name="address" id="address" value="<?php print $addressDisp[0]; ?>" />
                     <input type="hidden" name="address2" id="address2" value="<?php print $addressDisp[1]; ?>" />
                     <input type="hidden" name="city" id="city" value="<?php print @$_SESSION['cart']['shipping']['city']; ?>" />
                     <input type="hidden" name="state" id="state" value="<?php print @$_SESSION['cart']['shipping']['state']; ?>" />
                     <input type="hidden" name="zip" id="zip" value="<?php print @$_SESSION['cart']['shipping']['zip']; ?>" />
                     <input type="hidden" name="country" id="country" value="<?php print @$_SESSION['cart']['shipping']['country']; ?>" /></td></tr>
                  <?php 
                  //6-11-26 Cavcom New Balance - use store finder addresses ONLY if requested
                  }elseif(!empty($_SESSION['masterPrefs']['shippingUseStoreLocations']) && table_exists('_estore_storefinder')){ 
                     print checkoutStoreLocations('shipping');
                  }else{ ?><tr>
                    <td align="right">Address:</td>
                    <td align="left">
                    	<input type="text" name="address" id="address" class="shopFields" value="<?php print $addressDisp[0]; ?>"<?php if(@$_SESSION['masterPrefs']['verifyShipAddr']=='yes'){?> onkeyup="offerShippingUpdate('address');"<?php } ?> />
                     <?php //} ?>
                     <?php if(!accessData('accountsAddress2Line')){ ?><input type="hidden" name="address2" id="address2" value="" /><?php } ?>
                     <?php if(!accessData('accountsAddress2Line') && $_SESSION['masterPrefs']['noShipPOboxes']){ ?><div style="font-size:.9em;color:#990000;font-style:italic;margin-left:10px;line-height:1em;">* We cannot ship to PO boxes *</div><?php } ?></td>
                    </tr>
                    <?php if(accessData('accountsAddress2Line')){ ?>
                    <tr>
                    <td align="right"><?php print is_string(accessData('accountsAddress2Line'))?accessData('accountsAddress2Line'):'Apt/Suite'.($_SESSION['masterPrefs']['noShipPOboxes']?'':'<span class="hide479">/PO</span>'); ?>:</td>
                    <td align="left">
                    	<input type="text" name="address2" id="address2" class="shopFields" value="<?php print $addressDisp[1]; ?>"<?php if(@$_SESSION['masterPrefs']['verifyShipAddr']=='yes'){?> onkeyup="offerShippingUpdate('address');"<?php } ?> />
                        <?php if($_SESSION['masterPrefs']['noShipPOboxes']){ ?><div style="font-size:.9em;color:#990000;font-style:italic;margin-left:10px;line-height:1em;">* We cannot ship to PO boxes *</div><?php } ?></td>
                    </tr>
                    <?php } ?>
                    <tr>
                    <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->City:</td>
                    <td align="left"><input type="text" name="city" id="city" class="shopFields" value="<?php print @$_SESSION['cart']['shipping']['city']; ?>"<?php if(@$_SESSION['masterPrefs']['verifyShipAddr']=='yes'){?> onkeyup="offerShippingUpdate('city');"<?php } ?> /></td>
                    </tr><tr>
                    <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->State<?php if($globalShipping||$canadaShipping){ ?>/Prov<span class="mobileHide">ince</span><?php } ?>:</td>
                    <td align="left"><?php 
                    //setup correct states list depending on global shipping area
                 	  if($globalShipping){$stateSelect='statesprovincesInt';}
                    elseif($canadaShipping){$stateSelect='statesprovinces';}
                    elseif($contiguousOnlyShipping){$stateSelect='statesContiguous';}
                    elseif($excludeTerritoryShipping){$stateSelect='statesNoTerritories';}
                    else{$stateSelect='states';}
                   	//if canadian and US shipping is available, auto-update the current country (hidden country field) based on the selected state or province
                    print selectLists('state',$stateSelect,@$_SESSION['cart']['shipping']['state'],($globalShipping||$canadaShipping?"updateCountrySelect('');":"")."updateShipping('state');",0,"","shopSelect"); ?></td>
                    </tr>
                    <?php #only show country select if international shipping is available (canada will be auto-set if a province is selected) 
                    if($globalShipping||$canadaShipping){ ?><tr>
                    <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->Country:</td>
                    <td align="left"><?php print selectLists('country',($globalShipping?'countries':'usCanada'),(@$_SESSION['cart']['shipping']['country']?$_SESSION['cart']['shipping']['country']:'United States'),($globalShipping||$canadaShipping?"updateStateSelect('');":"").
					      "updateShipping('country');/*offerShippingUpdate('country');*/",0,"","shopSelect"); #default to US for shipping quote purposes - 1-20-22 DBH - replaced offerShippingUpdate() with updateShipping()  ?></td>
                    </tr><?php } ?>
                    <tr>
                    <td align="right"><!--<span class="alertRed">*</span>&nbsp;-->Zip<?php if($globalShipping||$canadaShipping){ ?>/Postal<?php } ?>:</td>
                    <td align="left" style="white-space:nowrap;"><input type="text" name="zip" id="zip" value="<?php print @$_SESSION['cart']['shipping']['zip']; ?>" class="shopFieldsSM" onkeyup="offerShippingUpdate('zip');" onchange="offerShippingUpdate('zip');" />
                    </td>
                    </tr>
                    <?php } //close if/then for amazon pay address display only check ?>
                    <tr>
                    <td valign="top" align="right"><span class="show599">Notes:</span><span class="hide599">Comments:</span></td>
                    <td align="left"><textarea name="comments" id="comments" class="shopFields" rows="4"><?php print @$_SESSION['cart']['shipping']['comments']; ?></textarea></td>
                    </tr>
                     <?php 
                     if(function_exists('customShipInputs')){customShipInputs();} //10-4-24 TWRP
                     if(!empty($_SESSION['masterPrefs']['shippingCheckboxOpts'])){ //9-27-24 TWRP
                     foreach($_SESSION['masterPrefs']['shippingCheckboxOpts'] as $ckK => $ckV){
                        print '<tr>
                           <td valign="top" align="right">&nbsp;</td>
                           <td align="left"><div class="shopCheckboxOpt"><input type="checkbox" name="'.$ckK.'" id="'.$ckK.'" value="Checked"'.(!empty($_SESSION['cart']['shipping'][$ckK])?' checked':'').' /><label 
                           for="'.$ckK.'">'.$ckV.'</label></div></td>
                        </tr>';
                     }
                    }
                     if($_SESSION['masterPrefs']['giftCheckbox']){ ?><tr>
                    <td valign="top" align="right"><input type="checkbox" name="gift" id="gift" value="YES" class="shopFields"<?php if(@$_SESSION['cart']['shipping']['gift']){print ' checked';} ?> /></td>
                    <td align="left"><label for="gift">This purchase is a gift</label></td>
                    </tr><?php } if(!$_SESSION['masterPrefs']['noShippingOpts']){ #check for shipping selection UNLESS noShippingOpts is set for this store ?><tr>
                    <td colspan="2" align="left"> 
                    <div class="shopShopOptDivider" id="shipOptsStart"></div>
                    <h3 class="eStoreH3" style="float:left;">Shipping Options <?php if(!accessData('flatRateShipping')){ ?><span id="cartShipOptsPointer">&nbsp;&#x00bb;&nbsp;&nbsp;</span><?php } ?></h3><?php
                    if(!accessData('flatRateShipping')){ ?><a id="shipOptsUpdate" href="javascript:void(0);" class="shopOptBtn<?php print @$_SESSION['cart']['shipOpts']?'Refresh':'Live'; ?>" 
                    onclick="updateShippingOpts(1);" onmouseover="$(this).addClass('shopOptBtnHover');" onmouseout="$(this).removeClass('shopOptBtnHover');"><span class="shopOptBtnPointer">&#x00bb;</span> Refresh<span class="mobileHide"> Shipping Options</span></a><?php } ?>
 			 		   <div style="clear:both;height:13px;"></div>
                    <div style="position:relative;">
                        <div id="updateShipOptsDiv">
                            <img id="updateShipOptsImg" src="/_images/shared/_loading/standard.gif" /><div id="updateShipOptsTitle">UPDATING SHIPPING PRICES</div>
                            <div style="clear:both;"></div>
                        </div>
                        <div id="shipOptsDiv">
                            <?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-shippingOpts.php'); ?>
                        </div>
                    </div>
                    </td>
                    </tr><?php } 
                    //show newsletter/text message signup inputs here if no billing page
                    if($noBillingPage){print checkoutSignupInputs();}
                     ?><tr>
                     <td colspan="2">
                        <div id="shopShipNavBtns" class="shopNavBtnsDiv">
                            <a href="javascript:cartNav('cart');" class="shopBtn2 cssBtnBack" style="margin-left:0px;"><span class="shopBtnArrows">&#x2039;</span> Back <span class="hide320 hide420">To Cart</span></a>
                            <a href="javascript:document.pForm.submit();" onclick="return document.pForm.onsubmit();" class="shopBtn1" style="margin-right:0px;"><?php 
                            //go to order review if not showing billing page for this checkout
                            print $noBillingPage?'Review Order':'<span class="hide320 hide420">Proceed</span><span class="show320 show420">Go</span> to Payment'; ?> <span class="shopBtnArrows">&#x203a;</span></a>
                            <div style="clear:both;"></div>
                        </div>
                        <div class="shopNavSubmittingDiv">
                    		   <img id="shopReviewSubmitAnim" src="/_images/shared/_loading/circle-arrows.gif" width="16" height="16" alt="submitting" />
                           <a href="#" class="shopBtnDead" style="margin-left:0px;">Processing</a>
                        </div>
                     </td>
                    </tr>
                    <?php if(accessData('UPS_getRates')){ //UPS requires showing their badge and text if offering UPS rates ?>
                    <tr>
                    <td colspan="2">
                        <div id="shipUPStag">
                                <img src="/_images/estore/_UPS.gif" alt="UPS" height="46" width="40" />
                                <span>UPS, the UPS brand mark, and the Color Brown are trademarks of United Parcel Service of America, Inc. All Rights Reserved</span>
                            <div style="clear:both;"></div>
                        </div>
                    </td>
                    </tr>
                    <?php } ?>
                 </table>
                <?php #if domestic or canadian shipping, default to United States, but MAY be auto-set to canada
				if(!$globalShipping&&!$canadaShipping){ ?>
                <input type="hidden" name="country" id="country" value="<?php print @$_SESSION['cart']['shipping']['country']?$_SESSION['cart']['shipping']['country']:'United States'; ?>" />
                <?php }  //if no shipOpts are available, create a dummy shipping selection input
                if($_SESSION['masterPrefs']['noShippingOpts']){ 
                    ?><input type="hidden" name="shipSelect" id="shipSelect" value="Standard Shipping|0" /><?php 
                } ?>
            </form>
        </div>
    </div>
</div>
<?php if(table_exists('_estore_ship_alerts')){ //if shipping destination alerts are in use, and the selected shipping state/province has an associated alert, and the alert has not been triggered, show it here before continuing 
	$aRes=processDB('query',"SELECT * FROM `_estore_ship_alerts` WHERE `approved`='1'");
	while($aRow=processDB('assoc',$aRes)){
		$shipAlertID='_'.str_replace('~','_',$aRow['locations']).'_'.$aRow['id'];
		print '<div id="'.$shipAlertID.'" style="display:none;"><h2>'.$aRow['title'].'</h2>'.$aRow['message'].'<div style="padding-top:20px;text-align:right;"><a href="javascript:document.pForm.submit();" 
		onclick="shipAlertChecked_'.$shipAlertID.'=1;return document.pForm.onsubmit();" class="cssBtn1">'.$aRow['continue'].'</a></div></div>';
		print '<script>shipAlertChecked_'.$shipAlertID.'=0;</script>';
	}
} ?>
<!--<script type="text/javascript" src="/_js/validator.js"></script>-->
<script language="JavaScript" type="text/javascript">
//set variable to indicate whether or not shipping options are available
var noShippingOpts=<?php print $_SESSION['masterPrefs']['noShippingOpts']?1:0; ?>;
var flatRateShipping=<?php print accessData('flatRateShipping')?1:0; ?>;
var noShipCountries=[<?php if(!empty($_SESSION['masterPrefs']['noShipCountries'])){ //6-5-24 SMEI - ability to exclude certain countries
   $ctrys=explode("\n",trim($_SESSION['masterPrefs']['noShipCountries'])); $ctrTxt=array();
   foreach($ctrys as $ctry){if($ctrNm=trim($ctry)){$ctrTxt[]=$ctrNm;}}
   print "'".implode("','",$ctrTxt)."'";
} ?>];
var noShipCountryMsg="<?php print str_replace('"','',str_replace("\n",' ',str_replace("\r",' ',$_SESSION['masterPrefs']['noShipCountryMsg']??'Sorry, this order cannot be shipped to the selected country.'))); ?>";
$(document).ready(function(){
	//make sure all necessary fields have been completed
	frmvalidator = new Validator("pForm");
	frmvalidator.addValidation("firstName","req","A shipping first name is required");
	frmvalidator.addValidation("lastName","req","A shipping last name is required");
	<?php if(($shipPhoneShow==1 || $_SESSION['cart']['orderTotal']<=0) && empty($_SESSION['masterPrefs']['checkoutPhoneOptional'])){ ?>
		frmvalidator.addValidation("phone","req","A phone number is required");
	<?php } if($shipEmailShow==1){ ?>
		frmvalidator.addValidation("email","req","An email address is required");
        <?php if(!$_SESSION['masterPrefs']['checkoutEmailNoValidate']){ ?>
		    frmvalidator.addValidation("email","email","Your email address must be valid");
        <?php } if(!$_SESSION['masterPrefs']['checkoutEmailNoConfirm']){ ?>
            frmvalidator.addValidation("emailConfirm","req","An email confirmation is required");
            frmvalidator.addValidation("emailConfirm","email","Your email confirmation must be valid");
	<?php } } ?>
	//frmvalidator.addValidation("address","req","A shipping address is required"); - handled below 
	frmvalidator.addValidation("city","req","A shipping city is required");
	frmvalidator.addValidation("country","req","A shipping country is required");
	frmvalidator.addValidation("state","req","A shipping state is required");
	frmvalidator.addValidation("zip","req","A shipping zip code is required");
	frmvalidator.setAddnlValidationFunction(prepFormSubmit);
});
function prepFormSubmit(){
   if($("#state").val()=='states'||$("#state").val()=='provinces'){alert("A shipping state is required");return false;}
   //7-5-24 HODAG - if Canada orders are being processed separately the REQUIRE Canada ship-to addresses to use the Canada site, and US addresses to use US site
   if($("#sepc").val()=='1' && (($("#country").val()=='Canada' && $("#caip").val()!='1') || ($("#country").val()!='Canada' && $("#caip").val()=='1'))){
      switchCountry=$("#caip").val()!='1'?'Canadian':'US';
      //alert('You must use the '+switchCountry+" site when shipping to a "+switchCountry+" address. Please switch to the "+switchCountry+' site.');
      showPopDiv('fl','','estore-ship-site-switch',switchCountry,'',1,'','',1,'',600); //showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,step,altURL,altWidth,addPopMedia,ajaxContent)
      return false;
   }
    <?php if($shipEmailShow==1 && $_SESSION['masterPrefs']['checkoutEmailNoValidate']){ ?>
		if($("#email").val().indexOf('@')==-1||$("#email").val().indexOf('.')==-1){alert("Your email addresses must be valid");$("#email").focus();return false;}
	<?php } if($shipEmailShow==1 && !$_SESSION['masterPrefs']['checkoutEmailNoConfirm']){ ?>
        //check for email confirmation match
        if($("#email").val()!=$("#emailConfirm").val()){alert("Your email addresses do not match");$("#email").focus();return false;}
	<?php } ?>
   //only require address 1 if address 2 has no value
   //if($("#address").val()==""&&($("#address2").length==0||$("#address2").val()=="")){alert("A shipping address is required");$("#address").focus();return false;}
   if($("#address").val()==""&&($("#address2").length>0&&$("#address2").val()!="")){$("#address").val($("#address2").val());$("#address2").val('');}
   if($("#address").val()==""){alert("A shipping address is required");$("#address").focus();return false;}
   if(!updateNoShipAlert(1)){return false;} //10-5-23 HODAG - check no shipping address alert if needed
    //proceed unless the zip code has changed and requires shipping update
	//if(flatRateShipping!=1){ - NEED to update here since state and/or zip code input will affect sales tax, which is shown during shipping opts refresh
    if(!updateShippingOpts()){
        alert("Your Shipping Options have been updated.\nPlease review your shipping selection before proceeding.");
        return false;
    }else{
        <?php 
         if(function_exists('customShipValidate')){customShipValidate();} //10-4-24 TWRP
         if(!$_SESSION['masterPrefs']['noShippingOpts']){ //check for shipping selection UNLESS noShippingOpts is set for this store ?>
        //make sure a shipping option has been selected
        if($("#shipSelect").length==0 || $("#shipSelect").val()==""){alert("Please select a shipping method\n(requires a valid shipping zip code)");return false;}
        <?php }
		if(table_exists('_estore_ship_alerts')){ //if shipping destination alerts are in use, and the selected shipping state/province has an associated alert, and the alert has not been triggered, show it here before continuing ?>
		//alert("[id^=_"+$("#state").val()+"_]"+", "+$("[id^="+$("#state").val()+"_]").length);
		if($("[id*=_"+$("#state").val()+"_]").length>0){
			shipAlertContentID="";
			$("[id*=_"+$("#state").val()+"_]").each(function(){
				//alert('shipAlertChecked_'+$(this).attr('id')+", "+window['shipAlertChecked_'+$(this).attr('id')]);
				shipAlertClicked=window['shipAlertChecked_'+$(this).attr('id')];
				if(shipAlertClicked!=1){shipAlertContentID=$(this).attr('id'); return false;}
			});
			if(shipAlertContentID){
				posCk=$("#shipOptsStart").offset();
				alertTop=posCk.top>0?posCk.top:0;
				showPopDiv('ft',0,'','','',1,alertTop,$("#"+shipAlertContentID).html(),1,'',''); 
				return false;
			}
		}
		<?php } 
      //show address confirmation box if required, NOT amazon pay and NOT live rates (live rate already requires correct addr)
      if(!empty($_SESSION['masterPrefs']['shipAddressConfReq']) && $_SESSION['masterPrefs']['shipAddressConfReq']=='yes' && $_SESSION['cart']['pmtMethod']!='amz' && !accessData('liveRateShipping')){ ?>
        if($("#shipSelect").val().indexOf('pickup')==-1){
            var addrValidate=<?php print $_SESSION['masterPrefs']['shipAddressValidate']?1:0;  //9-13-22 Moore - validate address with USPS API and show options/confirm in overlay window - make SURE overlay.php HAS 'estore-ship-address-verify' ?>;
            if(addrValidate && ($("#country").val()=='United States' || $("#country").val()=='US')){ //only validate US addresses
                addrStr=JSON.stringify({'address':$("#address").val(),'address2':$("#address2").val(),'city':$("#city").val(),'state':$("#state").val(),'country':$("#country").val(),'zip':$("#zip").val()});//console.log(addrStr);
                showPopDiv('fl','','estore-ship-address-verify',addrStr,'',1,'','',1,'',600); //showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,step,altURL,altWidth,addPopMedia,ajaxContent)
                return false;
            }else{
                confMsg="Please confirm your shipping address:\n\n"+$("#address").val()+"\n"+($("#address2").length>0&&$("#address2").val()!=''?$("#address2").val()+"\n":'')+$("#city").val();
                if($("#state").val() && $("#state").val()!='international'){confMsg+=", "+$("#state").val();}
                if($("#country").val() && $("#country").val()!='US' && $("#country").val()!='United States'){confMsg+="\n"+$("#country").val();}
                confMsg+="\n"+$("#zip").val()+"\n";
                if(!confirm(confMsg)){return false;}
            }
        }
      <?php } ?>
		//if all is well, submit the shipping info
		$(".shopNavBtnsDiv").css("display","none");
		$(".shopNavSubmittingDiv").css("display","block");
		$("#fData").val(1);
		return true;
	}
}
</script>
	
<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-autoscroll.php'); ?>

<?php 
//include any custom code from the admin if available
if(@$contentBlocks['store-shipping-page']['text']){print $contentBlocks['store-shipping-page']['text'];} 
//FINAL HTML OUTPUT
$addHTML=ob_get_clean(); $pData['actionContent'].=$addHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
?>