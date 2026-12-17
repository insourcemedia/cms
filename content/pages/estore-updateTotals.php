<?php
//grab includes  & set updateShip variable value if this script was called on its own 
#if(strpos($_SERVER['PHP_SELF'],'estore-updateTotals.php')!==false){require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); $updateShip=@$_REQUEST['updateShip']?1:0;} 
#accessData('setupPrefs','master'); //make sure session store pref data is available - done in _setup.php now

$cCart=$cCart?$cCart:($isAdmin?'aCart':'cart');

### UPDATE ITEM TOTALS - OVERALL ORDER TOTAL IS UPDATED AT THE END IF THE SCRIPT BELOW ###
//set the number format of the cartTotal
$_SESSION[$cCart]['cartTotal']=number_format($_SESSION[$cCart]['cartTotal'],2,'.','');
//capture the combined cart discount total
$_SESSION[$cCart]['discountTotal']=@$_SESSION[$cCart]['bulkDiscount']['value']+@$_SESSION[$cCart]['promoCode']['value']+@$_SESSION[$cCart]['autoPromo']['value']/*+@$_SESSION['cart']['creditCode']['value']+@$_SESSION[$cCart]['pointDiscount']['value']*/;
#error_log('cartTotal='.$_SESSION[$cCart]['cartTotal'].', discountTotal='.$_SESSION[$cCart]['discountTotal']);
//create a subtotal based on cartTotal minus any discounts
$subTotalTmp=$_SESSION[$cCart]['cartTotal']-$_SESSION[$cCart]['discountTotal'];
//record the final subtotal - NOTE THAT SUBTOTAL CANNOT BE LESS THAN ZERO
$_SESSION[$cCart]['subTotal']=number_format(($subTotalTmp>0?$subTotalTmp:0),2,'.','');
#error_log('cart subtotal='.$_SESSION[$cCart]['subTotal']);

### UPDATE SHIPPING ###
if(!accessData('estoreSetup','noShippingOpts') && !$skipShippingUpdate){
	//if this order is not being shipped, clear the shipTotal
	if(!$_SESSION[$cCart]['shipOrder']){
		$_SESSION[$cCart]['shipTotal']=0;
	//if updateShip OR there is a shipping zip code available OR flat rate shipping is in use, AND the current shipping weightTotal is different from the current cart weightTotal, recalculate the shipping options
	}elseif($updateShip || $updateFreeShipOnly || ((@$_SESSION[$cCart]['shipping']['zip']) && @$_SESSION[$cCart]['cartWeightTotal']!=@$_SESSION[$cCart]['shipWeightTotal'])){ #error_log('lookup new shipping');
		require($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-shippingCalc.php");
	}
}

### UPDATE SALES TAX ###
if(!accessData('estoreSetup','noSalesTaxOpts') && !$skipSalesTaxUpdate){
	//reset all sales tax variables
	$_SESSION[$cCart]['salesTax']=0;
	$_SESSION[$cCart]['shipSalesTax']=0;
	$_SESSION[$cCart]['salesTaxableValue']=0;

	### DETERMINE SALES TAXABLE VALUE ###
	//NOTE that during the cart processing any promo or bulk discount value will have been removed from the taxableTotal.  HOWEVER - if for some reason the subtotal is less than the taxable total, use the subtotal
	//we DONT do this automatically since there may be some cases where the taxable value of an item is greater than the amount the user must pay
	$salesTaxableValue=$_SESSION[$cCart]['subTotal']<$_SESSION[$cCart]['taxableTotal']&&$_SESSION['masterPrefs']['salesTaxOnLowestTotal']?$_SESSION[$cCart]['subTotal']:$_SESSION[$cCart]['taxableTotal']; 
	#error_log('subTotal='.$_SESSION[$cCart]['subTotal'].', taxableTotal='.$_SESSION[$cCart]['taxableTotal']);
	//if a promo code was used, there may be taxable amount implications on the sales tax, so determine that here - note this ONLY APPLIES TO DOLLAR TYPE PROMO CODES AND A TAXABLE AMOUNT HAS BEEN SET
	/*if(@$_SESSION[$cCart]['promoCode']['taxableAmt']>0 && @$_SESSION[$cCart]['promoCode']['type']=='Dollars'){
		//if the cartTotal (before promo is applied) is LESS THAN the promo code taxable value, base salestax on the cartTotal
		if($_SESSION[$cCart]['cartTotal']<$_SESSION[$cCart]['promoCode']['taxableAmt']){$salesTaxableValue=$_SESSION[$cCart]['cartTotal'];}
		//otherwise base the salestax on the order taxableTotal PLUS the taxableAmt (the taxableTotal already reflects the discounted price, which at a zero value carries the taxableAmt, so any taxableTotal value over zero is taxed in addition)
		$salesTaxableValue=$_SESSION[$cCart]['promoCode']['taxableAmt']+$_SESSION[$cCart]['taxableTotal'];
		//if the order taxableTotal (after promo is applied) is GREATER THAN the promo code taxable value, base salestax on the order taxableTotal PLUS the taxableAmt
		#if($_SESSION[$cCart]['taxableTotal']>$_SESSION[$cCart]['promoCode']['taxableAmt']){$salesTaxableValue=$_SESSION[$cCart]['taxableTotal'];}
		//otherwise, base the salestax on the promocode taxable value
		#if($salesTaxableValue==0){$salesTaxableValue=$_SESSION[$cCart]['promoCode']['taxableAmt'];}
		#error_log($salesTaxableValue);
	}else*/
	#if(@$_SESSION[$cCart]['promoCode']['value']>0){$salesTaxableValue-=$_SESSION[$cCart]['promoCode']['value'];}
	//the sales taxable value will be saved in a hidden input as well, for use when javascript is dynamically calculating tax for selected states on shipping page
	$_SESSION[$cCart]['salesTaxableValue']=($salesTaxableValue<0?0:$salesTaxableValue); 
	#error_log('salesTaxableValue='.$_SESSION[$cCart]['salesTaxableValue']);
	
	### DETERMINE SALES TAX AMOUNT ###
   //6-23-24 HODAG - if this is a canadian order, and canadian orders are taxable, lookup the appropriate GST based on the destination province
   if(($_SESSION[$cCart]['shipping']['country']??"")=='Canada' && !empty($_SESSION['masterPrefs']['canadaOrdersTaxable'])){#error_log('1');
      if(!empty($_SESSION['masterPrefs']['prov_'.$_SESSION[$cCart]['shipping']['state']])){#error_log('2'); //continue if a tax value is available for this canadian province
         if(empty($_SESSION['masterPrefs']['salesTaxRates'])){$_SESSION['masterPrefs']['salesTaxRates']="";} //make sure the salesTaxRates variable is available
         if(strpos($_SESSION['masterPrefs']['salesTaxRates'],$_SESSION[$cCart]['shipping']['state'])===false){#error_log('3'); //add the canadian province tax value to the salesTaxRates string if not already done
            $_SESSION['masterPrefs']['salesTaxRates'].=($_SESSION['masterPrefs']['salesTaxRates']?"\n":"").
            $_SESSION[$cCart]['shipping']['state'].'='.$_SESSION['masterPrefs']['prov_'.$_SESSION[$cCart]['shipping']['state']];
         }
      }
      //update shippingSalesTax value if required for Canada orders setup below
      $_SESSION['masterPrefs']['shippingSalesTax']=$_SESSION['masterPrefs']['caShippingSalesTax']=='yes'?'yes':'no';
   }
   #error_log('salestaxrates: '.$_SESSION['masterPrefs']['salesTaxRates']);
   //if a shipping state was selected, assign sales tax for that state if it exists AND if there is no tax ID on file for this user -use the billing data if allowed and no shipping data is available
   $salesTaxState=!empty($_SESSION[$cCart]['shipping']['state'])?$_SESSION[$cCart]['shipping']['state']:($_SESSION['masterPrefs']['billingTax']=='yes'&&!empty($_SESSION[$cCart]['billing']['state'])?$_SESSION[$cCart]['billing']['state']:'');
   $salesTaxZip=!empty($_SESSION[$cCart]['shipping']['zip'])?$_SESSION[$cCart]['shipping']['zip']:($_SESSION['masterPrefs']['billingTax']=='yes'&&!empty($_SESSION[$cCart]['billing']['zip'])?$_SESSION[$cCart]['billing']['zip']:'');
   #error_log('salesTaxableValue='.$_SESSION[$cCart]['salesTaxableValue'].', salesTaxState='.$salesTaxState.', salesTaxZip='.$salesTaxZip);
   if($salesTaxState && !empty($_SESSION['masterPrefs']['salesTaxRates']) && strpos($_SESSION['masterPrefs']['salesTaxRates'],$salesTaxState)!==false && empty($_SESSION['usract']['taxID'])){#error_log('check tax');
      $sTaxOpts=explode("\n",substr($_SESSION['masterPrefs']['salesTaxRates'],strpos($_SESSION['masterPrefs']['salesTaxRates'],$salesTaxState)+3)); #errorLogArray($sTaxOpts);
      $sTaxOpt=trim($sTaxOpts[0]); #error_log('sTaxOpt: '.$sTaxOpt); //trim here removes possible \r prefix/suffix
      $_SESSION[$cCart]['salesTaxState']=$salesTaxState;
      $_SESSION[$cCart]['salesTaxZip']=$salesTaxZip;
      //if this is not a zipcheck state, reset the sales tax breakdown values and use the flat sales tax rate for the current state
      if($sTaxOpt!='zipcheck'){$_SESSION[$cCart]['salesTaxBreakdown']=array();$_SESSION[$cCart]['salesTaxRate']=floatval(trim($sTaxOpt))/100;}
      //if this is a zipcheck state & we have a zip & there is not yet any value for salesTaxRate, then run the zip check here. 
      //NOTE - If there IS a value, it was ALREADY correctly generated by ajax calls to the zip check script as the user modified his or her address
      elseif($sTaxOpt=='zipcheck' && $salesTaxZip && !$_SESSION[$cCart]['salesTaxRate']){
         $inlineZipCk=$salesTaxZip; //the session salesTaxRate value will be populated by the zip tax lookup script
         require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/zip-tax-lookup.php");
      }
      #error_log('salestaxrate: '.$_SESSION[$cCart]['salesTaxRate']);
      //now calculate the total sales tax due
      $_SESSION[$cCart]['salesTax']=number_format($_SESSION[$cCart]['salesTaxableValue']*$_SESSION[$cCart]['salesTaxRate'],2,'.','');
      #error_log('salesTax: '.$_SESSION[$cCart]['salesTax']);
      //if shipping has been selected and has a dollar value, and shippingSalesTax==yes, increase the sales taxable value by the value of the shipping
      if($_SESSION['masterPrefs']['shippingSalesTax']=='yes' && $_SESSION[$cCart]['shipTotal']>0){
         $_SESSION[$cCart]['shipSalesTax']=number_format($_SESSION[$cCart]['shipTotal']*$_SESSION[$cCart]['salesTaxRate'],2,'.','');
      }
   }else{
      //clear the sales tax rate here if the current selected state is not charged sales tax.  
      //NOTE we DO NOT clear this above, since the salesTaxRate may have been previously set by the zip code lookup system - either here or via AJAX on the shipping screen - and we're avoiding extra tax DB queries
      $_SESSION[$cCart]['salesTaxRate']=0;
   }
}

### UPDATE ORDER TOTAL ###
//create an orderTotal based on subTotal, salesTax, shipTotal, dropShip & shipSurcharge
$orderTotal=$_SESSION[$cCart]['subTotal']+$_SESSION[$cCart]['salesTax']+$_SESSION[$cCart]['shipTotal']+$_SESSION[$cCart]['shipSalesTax']/*+@$_SESSION[$cCart]['dropShip']+@$_SESSION[$cCart]['shipSurcharge']*/;
$_SESSION[$cCart]['orderTotal']=number_format($orderTotal,2,'.','');

## UPDATE estoreDataTracking script if needed for non-admin orders (ex mailchimp for Zubaz) - 12-8-22 MOVED into estore-cart-content.php script and reworked to use function call ##
#if(accessData('estoreDataTracking') && !$isAdmin){$storeTrackRT='cartupdate'; require_once($_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/_track/'.accessData('estoreDataTracking').'.php');}


?>