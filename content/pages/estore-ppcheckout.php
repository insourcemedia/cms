<?php 
//require the process script - which will do page checking, variable setup, and record the current order as an unconfirmed transaction
//NOTE THAT this script will ALWAYS be included in the estore-process script, which should provide the  $localTxnID value for the current unconfirmed transaction
//SO - IF we land on this page directly, REDIRECT to the estore-process.php page
if(strpos($_SERVER['REQUEST_URI'],'estore-ppcheckout')!==false){header("Location: ".accessData('curHttp').$_SERVER['HTTP_HOST'].'/estore-process'); exit;}

//reset variables (commented out variables set & checked in estore-process.php script above)
/*$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr');*/ $preloadItems=array(); $addHTML=""; $alert=""; $estoreCheckoutPg=1;
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Checkout";

ob_start(); ?>
<div id="checkoutContainerDiv">
	<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-nav.php'); #INCLUDE NAV - this contains the GA4 tracking setup code for this page ?>
    <div class="checkoutContainerPPcheckout">
		<?php
        if($localTxnID){ #NOTE - if the processing to this point was NOT successful and no localTxnID was generated, the user would have been re-routed to the estore-complete page and shown an error message ?>
            <form action="<?php print accessData('ppSubmitURL'); ?>" name="ppSendForm" id="ppSendForm" method="post">
            <div style="padding:80px 0px 100px 0px;text-align:center;font-size:18px;">
               <?php if(accessData('ppShowInstructions')){ //9-22-23 Hudson Football - adding more instructions on checking out without an account - PayPal is making this DIFFICULT ?>
               <h5>To pay with a CREDIT CARD and not a PayPal account</h5>
               <div style="max-width:600px;text-align:left;margin:15px auto 20px auto;background:#eee;padding:16px 14px 6px 14px;border-radius:6px;">
                  <ol style="margin-bottom:0;"><li>Once at PayPal, click on &ldquo;Pay with Debit or Credit Card&rdquo;.</li>
                  <li>A &ldquo;Pay with PayPal&rdquo; screen may appear again, simply enter your email address.</li>
                  <li>Proceed with payment using your credit or debit card.</li>
                  <li>Uncheck &ldquo;Save info & create your PayPal account&rdquo;.</li></ol>
               </div>
               <a href="javascript:document.ppSendForm.submit();" class="cssBtn1">Continue To PayPal</a>
               <?php }else{ ?>
               Processing Order <img src="/_images/shared/_loading/standard.gif" style="position:relative;top:7px;margin-left:10px;" />
               <div style="padding-top:50px;"><a href="javascript:document.ppSendForm.submit();">Click here if the screen does not refresh in a few moments</a></div>
               <?php } ?>
            </div>
            <?php
            //add standard values
            $subData="";
            $subData.="\n".'<input type="hidden" name="notify_url" value="'.accessData('ppNotifyURL').'" />';
            $subData.="\n".'<input type="hidden" name="return" value="'.accessData('ppNotifyURL').'" />';
			   $subData.="\n".'<input type="hidden" name="cancel_return" value="'.siteHostURL().'/estore-cart?ppcancel=1" />'; //ppcancel=1 will clear any paypal data upon return
            $subData.="\n".'<input type="hidden" name="cmd" value="_cart" />';
            $subData.="\n".'<input type="hidden" name="upload" value="1" />';
            $subData.="\n".'<input type="hidden" name="business" value="'.accessData('ppMerchantID').'" />';
            //add the order ID as a custom variable value to be passed back for local database order record matchup
            $subData.="\n".'<input type="hidden" name="custom" value="'.$_SESSION['cart']['orderID']/*$localTxnID*/.'" />';
            //add all item specific data
            $pInc=0;
            foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){
                $pInc++;
                $itemName=$itemVals['title'].($itemVals['itemNote']?' - '.($itemVals['noteTitle']?$itemVals['noteTitle']:'Note').': '.$itemVals['itemNote']:''); //11-20-20 item note option added (BLC)
                $subData.="\n".'<input type="hidden" name="item_name_'.$pInc.'" value="'.preg_replace("/[^A-Za-z0-9- ]/","",html_entity_decode($itemName,ENT_COMPAT,'UTF-8')).'" />';
                $subData.="\n".'<input type="hidden" name="item_number_'.$pInc.'" value="'.($_SESSION['masterPrefs']['itemNums']?$itemVals['itemNum']:$itemVals['id']).'" />';
                $subData.="\n".'<input type="hidden" name="amount_'.$pInc.'" value="'.($itemVals['itemTotal']/$itemVals['qty']).'" />';
                $subData.="\n".'<input type="hidden" name="quantity_'.$pInc.'" value="'.$itemVals['qty'].'" />';
                $subData.="\n".'<input type="hidden" name="on0_'.$pInc.'" value="'.($itemVals['itmOpt']?($itemVals['optsTitle']?$itemVals['optsTitle']:'Option'):'').'" />';
                $subData.="\n".'<input type="hidden" name="os0_'.$pInc.'" value="'.($itemVals['itmOpt']?$itemVals['itmOpt']:'').'" />';
                #$subData.="\n".'<input type="hidden" name="on1_'.$pInc.'" value="'.($itemVals['itmAddlOptTitle']?$itemVals['itmAddlOptTitle']:'').'" />';
                #$subData.="\n".'<input type="hidden" name="os1_'.$pInc.'" value="'.($itemVals['itmAddlOpt']?$itemVals['itmAddlOpt']:'').'" />';
                if(accessData('checkoutType')=='onsite'){$subData.="\n".'<input type="hidden" name="shipping_'.$pInc.'" value="0" />';} //override any shipping paypal would add if checkout process is onsite (shipping will have already been added)
                #$subData.="\n".'<input type="hidden" name="shipping2_'.$pInc.'" value="'..'" />';
                #$subData.="\n".'<input type="hidden" name="tax_'.$pInc.'" value="'..'" />';
            }
            //add any discount information
            @$dAmt=$_SESSION['cart']['bulkDiscount']['value']+@$_SESSION['cart']['promoCode']['value']+@$_SESSION['cart']['autoPromo']['value'];
			if($dAmt>0){
				//do NOT allow discount amount to exceed order total, or it will FAIL
				if($dAmt>$_SESSION['cart']['cartTotal']){$dAmt=$_SESSION['cart']['cartTotal'];}
				$subData.="\n".'<input type="hidden" name="discount_amount_cart" value="'.$dAmt.'" />';
			}
            //if this is a paypal payment with an onsite checkout, then override any shipping cost or address info that paypal would otherwise add
            if(accessData('checkoutType')=='onsite'){
                //if local shipping values have been setup, override any paypal values
                if(@$_SESSION['cart']['shipOrder'] && $_SESSION['cart']['shipSelect']){
                    $subData.="\n".'<input type="hidden" name="no_shipping" value="1" />';
                    $subData.="\n".'<input type="hidden" name="address_override" value="1" />';
                    //add shipping cost and tax if already calculated
                    if($_SESSION['cart']['shipTotal']>0){$subData.="\n".'<input type="hidden" name="handling_cart" value="'.$_SESSION['cart']['shipTotal'].'" />';}
                }
                //if sales tax values are being assessed onsite, and an onsite shipping or billing state was gathered with which to calculate the tax, 
                //then add cart tax value even if empty to override any paypal sales tax settings (avoids paypal adding tax to items marked as tax exempt, etc)
                if($_SESSION['masterPrefs']['overridePayPalTax'] || (!$_SESSION['masterPrefs']['noSalesTaxOpts'] && ($_SESSION['cart']['shipping']['state'] || $_SESSION['cart']['billing']['state']))){
					#error_log('add pp salesTax:'.$_SESSION['cart']['salesTax']);
                    $subData.="\n".'<input type="hidden" name="tax_cart" value="'.$_SESSION['cart']['salesTax'].'" />';
                }
            }
            //other values that could be passed -> first_name last_name address1 address2 city state zip country cbt='Complete Payment'
            print $subData."\n";
            //finally add code to automatically submit this information 
            if(!accessData('ppShowInstructions')){ ?>
            <script type="text/javascript">
                //function submitToPP(){$("#ppSendForm").trigger("submit");}
                //setTimeout(function(){submitToPP();},300);
                $(document).ready(function(){$("#ppSendForm").trigger("submit");});
            </script>
            <?php } ?>
            </form>
        <?php } ?>
	</div>
</div>
	
<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-autoscroll.php'); ?>

<?php 
//FINAL HTML OUTPUT
$addHTML=ob_get_clean(); $pData['actionContent'].=$addHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
?>









