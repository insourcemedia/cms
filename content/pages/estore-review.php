<?php
//first check that there is a cart session, and that it has a subTotal - if not, reroute to the cart page
if(!@$_SESSION['cart'] || !@$_SESSION['cart']['subTotal']){header("Location: ".siteHostURL().'/estore-cart'); exit;}
//next if the cart session ID was not sent back from the page form, reroute to cart page
#if($reqVars['cartSessID']!=$_SESSION['cart']['cartSessID']){header("Location: ".siteHostURL().'/estore-cart?crtErr='.urlencode("Sorry, Cart Session ID Not Found. Please Try Again.")); exit;}
if(!$_SESSION['cart']['cartSessID']){header("Location: ".siteHostURL().'/estore-cart?crtErr='.urlencode("Sorry, Cart Session ID Not Found. Please Try Again.")); exit;}
//if this store is meant to use the paypal checkout, reroute here
if(accessData('checkoutType')=='pp'){header("Location: ".siteHostURL().'/estore-ppcheckout'); exit;}
//also check for a shipping total, and if that is missing, reroute to the shipping page
if(@$_SESSION['cart']['shipOrder'] && !@$_SESSION['cart']['shipSelect']){header("Location: ".siteHostURL().'/estore-shipping'); exit;}
//if NOT paypal standard, also check for billing information, and if that is missing, reroute to the billing page - UNLESS the orderTotal is zero AND there is shipping info - otherwise there MUST be billing info
if($_SESSION['cart']['pmtMethod']!='pp' && $_SESSION['cart']['pmtMethod']!='amz' &&
	(($_SESSION['cart']['orderTotal']<=0 && !$_SESSION['cart']['shipOrder'] && !$_SESSION['cart']['billing']) ||
	 ($_SESSION['cart']['orderTotal']>0 && 
		(!$_SESSION['cart']['billing'] || !$_SESSION['cart']['pmtMethod'] ||
			($_SESSION['cart']['pmtMethod']=='cc' && !@$_SESSION['cart']['cc']) || 
			($_SESSION['cart']['pmtMethod']=='eft' && !@$_SESSION['cart']['eft']) || 
			($_SESSION['cart']['pmtMethod']=='ppxpress' && !@$_SESSION['pp']['payerID']/*!@$_SESSION['pp']['TOKEN']*/)
		)
	))
){header("Location: ".siteHostURL().'/estore-billing'); exit;}

if(function_exists('customStoreOrderReviewPreProcess')){customStoreOrderReviewPreProcess();} //10-4-24 TWRP

//if formData was sent, process the order and show the appropriate result message - NOTE that we include a portion of the cart session ID to ensure that ONLY the current cart is processed in the process.php script
if($fData){
   //11-12-22 MAS - check for any custom inputs added on this screen and add them to the cart orderPrefs array (orderPrefs originally created for MOORE sites)
   foreach($reqVars as $rK => $rV){#error_log($rK.' : '.$rV);
      if(strpos($rK,'custom__')!==false){#error_log('add to orderPrefs, '.str_replace('custom__','',$rK));
         $_SESSION['cart']['orderPrefs'][str_replace('custom__','',$rK)]=$rV;
      }
   }
	//if cartSessID is NOT available, DON'T CREATE IT HERE - this MUST be created in the cart screen and passed here - checked above - to help prevent cross-site request forgery
	#if(!$_SESSION['cart']['cartSessID']){$_SESSION['cart']['cartSessID']=createID(40);} //make sure this cart has a cart session ID (should be set in the cart script - this is just a precaution)
	header("Location: ".siteHostURL().'/estore-process?'.urlencode(base64_encode(substr($_SESSION['cart']['cartSessID'],-8)))); exit;
}

#$addHeaders=array("Connection: close","Cache-Control: no-store, no-cache, proxy-revalidate, must-revalidate","Expires: Mon, 26 Jul 1997 05:00:00 GMT","Pragma: no-cache");
#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

//reset variables
$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr'); $preloadItems=array(); $addHTML=""; $alert=""; $estoreCheckoutPg=1;
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Review";

$canadaBilling=$_SESSION['masterPrefs']['canadaShipping']||$_SESSION['masterPrefs']['canadaBilling']?1:0;
$globalBilling=$_SESSION['masterPrefs']['globalShipping']||$_SESSION['masterPrefs']['globalBilling']?1:0;

$currencyCodeDisp=$_SESSION['masterPrefs']['currencyCodeDisp']?'<span class="shopReviewCurrencyCode">'.$_SESSION['masterPrefs']['currencyCodeDisp'].'</span>':'';

$blockCheckout=$_SESSION['cart']['reorderItems'] && $_SESSION['cart']['pmtMethod']=='amz'?'amz':''; //shortcut variable used below
				
ob_start(); ?>
<div id="checkoutContainerDiv">
	<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-nav.php'); ?>
    <div id="checkoutContainerContent">
        <div id="checkoutContainerReview">
			<?php if($alert){print '<div class="shopPageAlert">'.$alert."</div>";} //display alert if needed ?>
            <form action="" name="pForm" id="pForm" method="post" style="margin:0px;padding:0px;">
                <input type="hidden" name="cartSessID" id="cartSessID" value="<?php print $_SESSION['cart']['cartSessID']; ?>" />
                <div class="shopReviewTablesContainer"><div>
                    <table class="shopReviewTable shopRevItems">
                        <tr>
                        <td valign="top" align="left"><h4 class="shopReviewH4">Order Items &nbsp;<span class="shopReviewEditSpan">&#x203a; &nbsp;<a href="/estore-cart" class="shopReviewEditBtn">edit</a></span></h4></td>
                        </tr><tr>
                        <td valign="top" align="left">
                        <div class="shopReviewSubDiv">
                            <table border="0" cellspacing="0" class="shopReviewSubTable shopReviewItemsTable">
                            <?php  
                                $oItems=$_SESSION['cart']['items']; $itmInc=0; #errorLogArray($_SESSION['cart']['items']);
                                $bulkDiscount=!$_SESSION['cart']['bulkDiscount']['promoBlocked']&&$_SESSION['cart']['bulkDiscount']['items']?$_SESSION['cart']['bulkDiscount']['items']:array();
                                foreach($oItems as $oItmKey => $oItem){ $itmInc++;
                                    print '<tr><td valign="top" align="right" width="1">'.($oItem['qty']?'Qty.&nbsp;'.$oItem['qty']:'').'</td>
                                    <td valign="top" align="left">'.str_replace("\n"," ",$oItem['title']).
                                    ($oItem['itmOpt']&&!empty($oItem['optsTitle'])?'<br /><span> &#x203a; '.$oItem['optsTitle'].': '.$oItem['itmOpt'].'</span>':'').
                                    (strpos($oItmKey,'promoItem')===0&&intval($oItem['itemTotal'])==0?' <span class="shopReviewFreeItem"> &bull; Free Item</span>':'');
                                    //if an auto reorder item and some reorder interval was selected,
                                    if($oItem['autoReorder']&&$oItem['pmtFreq']&&$oItem['pmtFreq']!='na'){
                                       $rTtl=stripos($_SESSION['masterPrefs']['reorderCartNote'],'AutoShip')!==false?'AutoShip':'Reorder';
                                       $aOpts=explode("\n",trim($_SESSION['masterPrefs']['reorderIntervals']));
                                       foreach($aOpts as $aOp){ $aOp=explode('=',$aOp);
                                          if($oItem['pmtFreq']==trim($aOp[1])){$rTtl.=' '.trim($aOp[0]).' • Cancel Anytime';break;}
                                       }
                                       print '<br /><span class="shopReviewReorder"> &#x203a; '.$rTtl.'</span>';
                                    }
                                    //if a delayed payment item, show delay note here
                                    if(($oItem['pmtDelay'] || $oItem['autoRenew']) && $oItem['notes']){
                                       print '<br /><span class="shopReviewReorder"> &#x203a; '.$oItem['notes'].'</span>';
                                    }
                                    print '</td></tr>';
                                    /*$saleItem=$oItem['onSale']&&$oItem['salePrice']?1:0;
                                    #if(!in_array($oItem['itemType'],$itmTypes)){$itmTypes[]=$oItem['itemType'];} 
                                    $pLine=$oItem['qty']?'Qty. '.$oItem['qty'].' &nbsp;-&nbsp; ':'';
                                    //DONT show the itemTotal if this order has a frequency AND there is more than one item, since the orderTotal and frequency may be modified in the user account - but the distribution between items would not be known
                                    #$pLine.=($oItem['itemTotal']&&(!$oRow['pmtFrequency']||count($items)==1)?(($saleItem?'<span style="color:#dd0000;">':'').'$'.@number_format($oItem['itemTotal']/($oItem['qty']?$oItem['qty']:1),2,'.','').($oItem['qty']>1?' ea.':'').
                                    $pLine.=#(!$oItem['itemTotal']?'':(
                                    #($saleItem?'<span style="color:#dd0000;">':'').
                                    #'$'.@number_format($oItem['itemTotal']/($oItem['qty']?$oItem['qty']:1),2,'.','').
                                    #($oItem['qty']>1?' ea.':'').
                                    #($saleItem?' (sale)</span>':'').
                                    #($oRow['pmtFrequency'] && $oRow['pmtFreqType']!='reorder'?' / '.$oRow['pmtFrequency']:'').
                                    #' &nbsp;--&nbsp; ')).
                                    #($oItem['itemNum'] && $_SESSION['masterPrefs']['itemNums']?$oItem['itemNum'].': ':'').
                                    ($oItem['title']).($oItem['itmOpt']?'<span> &#x203a; '.$oItem['optsTitle'].': '.$oItem['itmOpt'].'</span>':'');#.
                                    #($bulkDiscount[$oItmKey]['percent'] && $bulkDiscount[$oItmKey]['value']?'<br /><span style="margin-left:'.
                                    #($oItem['qty']>9?56:49).'px;color:#006600;font-style:italic;font-size:11px;">&bull; '.$bulkDiscount[$oItmKey]['percent'].'% bulk discount applied in subtotal</span>':'').
                                    #($oItem['promoCode']?'<br /><span style="margin-left:'.($oItem['qty']>9?56:49).'px;color:#006600;font-style:italic;font-size:11px;">&bull; Promo: '.$oItem['promoCode'].'</span>':'');
                                    print '<div>'.$pLine.'</div>'; //output the current item line
                                    #print '<li style="'.(count($oItems)>1&&$itmInc%2!=0?'background:#f5f8fa;':'').'">'.$pLine.'</li>'; //output the current item line */
                                }
                            ?>
                            </table>
                        </div>
                        </td>
                        </tr>
                    </table>
                    <table class="shopReviewTable shopRevTotals">
                        <tr>
                        <td valign="top" align="left"><div class="shopReviewDivider"></div><h4 class="shopReviewH4">Order Totals &nbsp;<span class="shopReviewEditSpan">&#x203a; &nbsp;<a href="/estore-cart" class="shopReviewEditBtn">edit</a></span></h4></td>
                        </tr><tr>
                        <td valign="top" align="left">
                        <div class="shopReviewSubDivTotals">
                            <table border="0" cellspacing="0" class="shopReviewSubTable">
                                <tr>
                                <td valign="top" align="right" width="1">Cart&nbsp;Subtotal:</td>
                                <td valign="top" align="right" width="1" class="shopReviewPrice">$<?php print $_SESSION['cart']['subTotal']/*.$currencyCodeDisp*/; ?></td>
                                <td valign="top" align="left" class="shopReviewItemNotes shopReviewPromoNotes"><?php $subtotalNotes=array();
                                if(!$_SESSION['cart']['bulkDiscount']['promoBlocked'] && $_SESSION['cart']['bulkDiscount']['value']>0){$subtotalNotes[]='Bulk';}
                                if($_SESSION['cart']['autoPromo']['value']>0){$subtotalNotes[]='Auto';}
                                if($_SESSION['cart']['promoCode']['code'] && $_SESSION['cart']['promoCode']['value']>0){$subtotalNotes[]='Promo';}
                                print (count($subtotalNotes)==0?'':/*'&#x203a;&nbsp; '.*/'<span class="mobileHide">'.implode(' &amp; ',$subtotalNotes).' d</span><span class="mobileShow">D</span>iscount'.(count($subtotalNotes)>1?'s':'').' incl<span class="hide320">uded</span>'); ?></td>
                                </tr><?php if(/*!accessData('estoreSetup','noShippingOpts') &&*/ $_SESSION['cart']['shipOrder'] && ($_SESSION['cart']['shipSelect'] || $_SESSION['cart']['shipTotal']>0)){ ?><tr>
                                <td valign="top" align="right">Shipping:</td>
                                <td valign="top" align="right" class="shopReviewPrice"><?php 
                                $shipTotal=number_format($_SESSION['cart']['shipTotal']+($_SESSION['masterPrefs']['shipSalesTaxEmbed']=='yes'?$_SESSION['cart']['shipSalesTax']:0)/*+$_SESSION['cart']['shipSurcharge']*/,2,'.',''); 
                                print $_SESSION['cart']['shipPickup']?'$0.00':($shipTotal>0?'$'.$shipTotal/*.$currencyCodeDisp*/:'<span style="font-style:italic;">Free&nbsp;&nbsp;</span>');
                                ?></td>
                                <td valign="top" align="left" class="shopReviewItemNotes shopReviewShipNotes"><?php print /*'&#x203a;&nbsp; '.*/$_SESSION['cart']['shipSelect']; ?></td>
                                </tr><?php } if(floatval($_SESSION['cart']['salesTax']+($_SESSION['masterPrefs']['shipSalesTaxEmbed']=='no'?$_SESSION['cart']['shipSalesTax']:0))>0){ ?><tr>
                                <td valign="top" align="right">Sales&nbsp;Tax:</td>
                                <td valign="top" align="right" class="shopReviewPrice">$<?php print number_format($_SESSION['cart']['salesTax']+($_SESSION['masterPrefs']['shipSalesTaxEmbed']=='no'?$_SESSION['cart']['shipSalesTax']:0),2,'.',''); ?></td>
                                <td></td>
                                </tr><?php } ?><tr>
                                <td valign="top" align="right" class="shopReviewOrderTotal"><div>Order&nbsp;Total:</div></td>
                                <td valign="top" align="right" class="shopReviewOrderTotal shopReviewPrice"><div>$<?php print $_SESSION['cart']['orderTotal'].$currencyCodeDisp; ?></div></td>
                                <td class="shopReviewOrderTotal"><div>&nbsp;</div></td>
                                </tr><?php if($_SESSION['cart']['pmtFrequency']){ ?><tr>
                                <td valign="top" align="right" class="shopReviewReorder">Auto&nbsp;Reorder:</td>
                                <td valign="top" align="left" colspan="2" class="shopReviewReorder"><?php print $_SESSION['cart']['pmtFrequency']/*.' (reorder on '.$_SESSION['cart']['pmtWithdrawal'].')'*/; ?></td>
                                <td></td>
                                </tr><?php } ?>
                            </table>
                        </div>
                        </td>
                        </tr>
                    </table>
                    <?php if($_SESSION['cart']['pmtMethod']!='stripe'||empty(accessData('stripe_postcheckout'))){ ?>
                    <table class="shopReviewTable shopRevPayment">
                     <?php 
                     if($_SESSION['cart']['orderTotal']>0){ ?>
                        <tr>
                        <td valign="top" align="left"><div class="shopReviewDivider"></div><h4 class="shopReviewH4">Payment Method<?php 
                        #if(count($_SESSION['masterPrefs']['paymentOptions'])>1){ ?> &nbsp;<span class="shopReviewEditSpan">&#x203a; &nbsp;<a 
                        href="/estore-billing#sc.pmt" class="shopReviewEditBtn" id="reviewEditPayment">edit</a></span><?php #} ?></h4></td>
                        </tr><tr>
                        <td valign="top" align="left">
                        <div class="shopReviewSubDiv">
                            <span class="shopGray">Pmt Type:</span>&nbsp; <?php print accessData('pmtKeys',$_SESSION['cart']['pmtMethod']); ?><br /><?php
                            switch($_SESSION['cart']['pmtMethod']){
                                 case 'stripe': 
                                    if(empty(accessData('stripe_postcheckout'))){ 
                                       $gwPmtPath='cart'; $gwAction='pmt_review'; require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/stripe/cms_interface.php");
                                    }else{
                                       /* dont need to show this message again - it was displayed on the billing page ?>
                                       <div class="shopReviewAlert">You will complete payment after reviewing your order.</div><?php */
                                    }
                                 break;
                                case 'amz': 
                                 if($blockCheckout=='amz'){ ?><div class="shopReviewAlert">Amazon Pay cannot be used for auto-renewing purchases.<br /><a href="/estore-amazonpay?rt=change">Change payment method</a></div><?php }
                                 else{print str_replace('(Amazon Pay)','',$_SESSION['amz']['pmtDescription']);}
                                break;
                                case 'cc': ?>
                                    <span class="shopGray">Card Type:</span>&nbsp; <?php print @decryptData($cryptPswd,$_SESSION['cart']['cc']['ccType']); ?><br />
                                    <span class="shopGray">Card Owner:</span>&nbsp; <?php print @decryptData($cryptPswd,$_SESSION['cart']['cc']['ccName']); ?><br />
                                    <span class="shopGray">Number:</span>&nbsp; <?php 
                                    //only display the last 4 digits of the credit card number
                                    $ccn=@decryptData($cryptPswd,$_SESSION['cart']['cc']['ccNum']);
                                    for($i=0;$i<(strlen($ccn)-4);$i++){print '*';} print substr($ccn,-4);
                                    ?><br />
                                    <span class="shopGray">Exp:</span>&nbsp; <?php print @decryptData($cryptPswd,$_SESSION['cart']['cc']['ccExpM']).'/'.@decryptData($cryptPswd,$_SESSION['cart']['cc']['ccExpY']); ?>&nbsp;&nbsp;&nbsp;
                                    <?php if($_SESSION['masterPrefs']['requireCVV']!='no'){ ?><span class="shopGray">CVV:</span>&nbsp; <?php $ccv=@decryptData($cryptPswd,$_SESSION['cart']['cc']['ccCVV']); for($i=0;$i<strlen($ccv);$i++){print '*';} }
                                break;
                                case 'eft': ?>
                                    <span class="shopGray">Account #:</span>&nbsp; <?php 
                                    //only display the last 3 digits of the account numbers
                                    $eftAct=@decryptData($cryptPswd,$_SESSION['cart']['eft']['eftAccount']);
                                    for($i=0;$i<(strlen($eftAct)-3);$i++){print '*';} print substr($eftAct,-3);
                                    ?><br />
                                    <span class="shopGray">Routing #:</span>&nbsp; <?php
                                    $eftRt=@decryptData($cryptPswd,$_SESSION['cart']['eft']['eftRouting']);
                                    for($i=0;$i<(strlen($eftRt)-3);$i++){print '*';} print substr($eftRt,-3);
                                break;
                                case 'po': 
                                    if($_SESSION['cart']['po']['num']){ ?><span class="shopGray">PO Number:</span>&nbsp; <?php print $_SESSION['cart']['po']['num']; }
                                    /*if($_SESSION['cart']['po']['doc']){ ?><br /><span class="shopGray">PO Document:</span>&nbsp; <?php print basename($_SESSION['cart']['po']['doc']); }*/
                                    if($_SESSION['cart']['po']['doc']){ ?><br /><span class="shopGray">PO Doc Uploaded<?php }
                                break;
                                case 'pc': ?>
                                    <div class="shopReviewAlert">Order will be processed once payment is received</div>
                                    <?php 
                                break;
                                case 'ppxpress': ?>
                                    <div class="shopReviewAlert">PayPal Express Checkout</div>
                                    <?php 
                                break;
                                case 'pp': ?>
                                    <div class="shopReviewAlert">Payment will be completed at PayPal</div>
                                    <?php 
                                break;
                            } ?>
                        </div></td></tr><?php
                     }else{ //no order total value ?>
                        <tr><td valign="top" align="left"><div class="shopRevNoPayment">No Payment Is Required On This Order</div></td></tr>
                    <?php } //close order total check ?>
                    </table>
                    <?php } //close stripe post-payment check ?>

                </div><div>

                    <?php if(/*!accessData('estoreSetup','noShippingOpts') &&*/ $_SESSION['cart']['shipOrder'] && !$_SESSION['cart']['shipPickup'] /* && $_SESSION['cart']['shipping'] && count($_SESSION['cart']['shipping'])>0*/){ ?>
                    <table class="shopReviewTable shopRevShipping">
                        <tr>
                        <td valign="top" align="left"><div class="shopReviewDivider"></div><h4 class="shopReviewH4"><?php
                        print (!empty($_SESSION['masterPrefs']['shippingTitle'])?$_SESSION['masterPrefs']['shippingTitle']:'Shipping Address'); ?> &nbsp;<span class="shopReviewEditSpan">&#x203a; &nbsp;<a href="/estore-shipping" class="shopReviewEditBtn" id="reviewEditShip">edit</a></span></h4></td>
                        </tr><tr>
                        <td valign="top" align="left">
                        <div class="shopReviewSubDiv">
                           <?php print $_SESSION['cart']['shipping']['firstName'].' '.$_SESSION['cart']['shipping']['lastName']; ?><br />
                           <?php print str_replace("\r\n","<br />",$_SESSION['cart']['shipping']['address']); ?><br />
                           <?php print $_SESSION['cart']['shipping']['city']; ?>, 
                           <?php print $_SESSION['cart']['shipping']['state']; ?><br />
                           <?php if($_SESSION['cart']['shipping']['country']&&$_SESSION['cart']['shipping']['country']!='United States'){print $_SESSION['cart']['shipping']['country'].'<br />';} ?>
                           <?php print @$_SESSION['cart']['shipping']['zip']; ?>
                           <?php if($_SESSION['cart']['shipping']['phone']||$_SESSION['cart']['shipping']['email']||$_SESSION['cart']['shipping']['comments']||$_SESSION['cart']['company']){ ?>
                              <hr style="background:none;border-bottom:1px solid #ddd;height:8px;margin:0 0 10px 0;" />
                           <?php } ?>
                           <?php if($_SESSION['cart']['shipping']['phone']){ ?><div><?php print $_SESSION['cart']['shipping']['phone']; ?></div><?php } ?>
                           <?php if($_SESSION['cart']['shipping']['email']||($_SESSION['usract']['eAdd']&&$_SESSION['masterPrefs']['shipEmailPhoneReq'])){ ?>
                              <div><?php print decryptData($cryptPswd,$_SESSION['cart']['shipping']['email']?$_SESSION['cart']['shipping']['email']:$_SESSION['usract']['eAdd']); ?></div>
                           <?php } ?>
                           <?php if($_SESSION['cart']['company']){ ?><div><?php print $_SESSION['cart']['company']; ?></div><?php } ?>
                           <?php if($_SESSION['cart']['shipping']['comments']){ ?><div style="font-style:italic;max-width:450px;">Comments: &nbsp;<?php print $_SESSION['cart']['shipping']['comments']; ?></div><?php } ?>
                           <?php if(function_exists('customShipReview')){customShipReview();} //6-11-26 Cavcom New Balance ?>
                        </div>
                        </td>
                        </tr>
                    </table>
                    <?php }
                    if(($_SESSION['cart']['orderTotal']>0 || !$_SESSION['cart']['shipOrder']) && $_SESSION['cart']['pmtMethod']!='pp'){ #dont show any billing data for paypal standard checkouts ?>
                    <table class="shopReviewTable shopRevBilling">
                        <tr>
                        <td valign="top" align="left"><div class="shopReviewDivider"></div><h4 class="shopReviewH4"><?php 
                        print $_SESSION['cart']['pmtMethod']=='amz'?'Amazon Account'.($_SESSION['masterPrefs']['paymentOptCt']>1?' &nbsp;<span class="shopReviewEditSpan">&#x203a; &nbsp;<a href="/estore-amazonpay?rt=change" class="shopReviewEditBtn">switch payment</a></span>':''):
                        (!empty($_SESSION['masterPrefs']['billingTitle'])?$_SESSION['masterPrefs']['billingTitle']:'Billing Address').' &nbsp;<span class="shopReviewEditSpan">&#x203a; &nbsp;<a href="/estore-billing" class="shopReviewEditBtn">edit</a></span>'; ?></h4></td>
                        </tr><tr>
                        <td valign="top" align="left">
                        <div class="shopReviewSubDiv">
                            <?php 
                            if($blockCheckout=='amz'){ ?>
                              <div class="shopReviewAlert">Amazon Pay cannot be used for auto-renewing purchases.<br /><a href="/estore-amazonpay?rt=change" class="bold">Click here</a> to select a different payment option.</div>
                            <?php }elseif($_SESSION['cart']['pmtMethod']!='amz' && (($_SESSION['cart']['pmtMethod']!='pp' && $_SESSION['cart']['pmtMethod']!='ppxpress') || !$_SESSION['cart']['shipOrder'])){ ?>
                              <?php print $_SESSION['cart']['billing']['firstName'].' '.$_SESSION['cart']['billing']['lastName']; ?><br />
                              <?php if(!empty($_SESSION['cart']['billing']['store'])){print $_SESSION['cart']['billing']['store'].'<br />';} ?>
                              <?php print str_replace("\r\n","<br />",$_SESSION['cart']['billing']['address']); ?><br />
                              <?php print $_SESSION['cart']['billing']['city']; ?>,
                              <?php print $_SESSION['cart']['billing']['state']; ?><br />
                              <?php if($_SESSION['cart']['billing']['country']&&$_SESSION['cart']['billing']['country']!='United States'){print $_SESSION['cart']['billing']['country'].'<br />'; } ?>
                              <?php print @$_SESSION['cart']['billing']['zip']; ?>
                              <?php if($_SESSION['cart']['billing']['phone']||$_SESSION['cart']['billing']['email']||$_SESSION['cart']['billing']['comments']){ ?><hr style="background:none;border-bottom:1px solid #ddd;height:8px;margin:0 0 10px 0;" /><?php } ?>
                              <?php if($_SESSION['cart']['billing']['phone']){ ?><div><?php print $_SESSION['cart']['billing']['phone']; ?></div><?php } ?>
                              <?php if($_SESSION['cart']['billing']['email']||($_SESSION['usract']['eAdd']&&empty($_SESSION['masterPrefs']['shipEmailPhoneReq']))){ ?>
                                 <div><?php print decryptData($cryptPswd,$_SESSION['cart']['billing']['email']?$_SESSION['cart']['billing']['email']:$_SESSION['usract']['eAdd']); ?></div>
                              <?php } ?>
                              <?php if($_SESSION['cart']['billing']['comments']){ ?><div style="font-style:italic;max-width:450px;">Comments: &nbsp;<?php print $_SESSION['cart']['billing']['comments']; ?></div><?php } ?>
                            <?php }elseif($_SESSION['cart']['pmtMethod']=='pp'){ ?>
                                <div class="shopReviewAlert">Entered at PayPal</div>
                            <?php }elseif($_SESSION['cart']['pmtMethod']=='ppxpress'){ ?>
                                <div class="shopRed bold">PayPal Express Checkout</div>
                            <?php }elseif($_SESSION['cart']['pmtMethod']=='amz'){ ?>
                                <!--<div class="shopRed bold">Amazon Pay</div>-->
                                <?php print $_SESSION['cart']['firstName'].' '.$_SESSION['cart']['lastName'].
                                (!$_SESSION['cart']['shipOrder']||$_SESSION['cart']['shipping']['email']!=$_SESSION['amz']['acctEmail']?'<br />'.decryptData(accessData('encstr'),$_SESSION['amz']['acctEmail']):''); ?>
                            <?php } ?>
                           <?php if(function_exists('customPmtReview')){customPmtReview();} //6-11-26 Cavcom New Balance ?>
                        </div>
                        </td>
                        </tr>
                    </table>
                    <?php } #close billing data ?>
                </div>
                <div>
                    <table class="shopReviewTable shopRevNav">
                        <?php if(function_exists('customStoreOrderReviewDetails')){print customStoreOrderReviewDetails();} //11-12-22 MAS - added to allow custom content or restrictions during final checkout process ?>
                        <tr>
                        <td valign="top" align="left">
                            <div style="position:relative;">
                                <div class="shopNavBtnsDiv shopReviewNavBtns">
                                    <?php //go back to shipping screen if payment is paypal express, amazon pay, or there is no cost AND the order is being shipped
                                    if((($_SESSION['cart']['pmtMethod']!='pp'||count(accessData('paymentOptions'))>1) && $_SESSION['cart']['pmtMethod']!='ppxpress' && $_SESSION['cart']['pmtMethod']!='amz') && ($_SESSION['cart']['orderTotal']>0 || !$_SESSION['cart']['shipOrder'])){ ?>
                                    <a href="javascript:cartNav('billing','back');" class="shopBtn2 cssBtnBack" style="margin-left:0px;"><span class="shopBtnArrows">&#x2039;</span> Back <span class="hide320 hide420">To Billing</span></a>
                                    <?php }elseif($_SESSION['cart']['shipOrder']){ ?>
                                    <a href="javascript:cartNav('shipping','back');" class="shopBtn2 cssBtnBack" style="margin-left:0px;"><span class="shopBtnArrows">&#x2039;</span> Back <span class="hide320 hide420">To Shipping</span></a>
                                    <?php }else{ ?>
                                    <a href="<?php print $blockCheckout=='amz'?'/estore-amazonpay?rt=canceled':"javascript:cartNav('cart');"; ?>" class="shopBtn2 cssBtnBack" style="margin-left:0px;"><span class="shopBtnArrows">&#x2039;</span> Back <span class="hide320 hide420">To Cart</span></a>
                                    <?php }
                                    if(!$blockCheckout){ //dont offer checkout completion for amazon pay with recurring items ?>
                                    <a href="javascript:submitOrderGo();" class="shopBtn1" style="margin-right:0px;"><?php 
                                    print $_SESSION['cart']['pmtMethod']=='pp'||($_SESSION['cart']['pmtMethod']=='stripe'&&!empty(accessData('stripe_postcheckout')))?'<span class="hide374">Continue</span><span class="show374">Go</span> To '.
                                    ($_SESSION['cart']['pmtMethod']=='stripe'?'Payment':(accessData('ppAltTitle')?accessData('ppAltTitle'):'PayPal')):'Submit Order'; ?>  <span class="shopBtnArrows">&#x203a;</span></a>
                                    <?php } ?>
                                    <div style="clear:both;"></div>
                                </div>
                                <div class="shopNavSubmittingDiv shopReviewNavBtns">
                                    <img id="shopReviewSubmitAnim" src="/_images/shared/_loading/circle-arrows.gif" width="16" height="16" alt="submitting" />
                                    <a href="#" class="shopBtnDead shopNavProcessSubmit" style="margin-left:0px;"><?php print $_SESSION['cart']['pmtMethod']=='pp'||($_SESSION['cart']['pmtMethod']=='stripe'&&!empty(accessData('stripe_postcheckout')))?'Processing':'Submitting Order'; ?></a>
                                    <a href="#" class="shopBtnDead shopNavProcessBack" style="margin-left:0px;display:none;">Processing</a>
                                </div>
                            </div>
                        </td>
                        </tr>
                    </table>
                </div>
                </div>
                <input type="hidden" name="fData" id="fData" value="" />
            </form>
        </div>
    </div>
    <div id="updatingDiv" class="updatingOverlay cartUpdatingOverlay"><img src="/_images/shared/loading3.gif" /><h4>SUBMITTING<br />ORDER</h4></div> 
</div>
<?php if($_SESSION['cart']['pmtMethod']=='amz'){ ?><script src="https://static-na.payments-amazon.com/checkout.js"></script><script>
  $("#reviewEditPayment").attr('href','javascript:void(0);');
  amazon.Pay.bindChangeAction('#reviewEditPayment', {
    amazonCheckoutSessionId: '<?php print $_SESSION['amz']['checkoutSessionId']; ?>',
    changeAction: 'changePayment'
  });
<?php if($_SESSION['cart']['shipOrder']){ ?>
    $("#reviewEditShip").attr('href','javascript:void(0);');
    amazon.Pay.bindChangeAction('#reviewEditShip', {
    amazonCheckoutSessionId: '<?php print $_SESSION['amz']['checkoutSessionId']; ?>',
    changeAction: 'changeAddress'
  });
<?php }
?></script><?php } ?>
<script>
   function submitOrderGo(){ //11-12-22 - added for MAS so we can have custom processing action
      subCustCkOK=typeof submitOrderGoCustom==="function"?submitOrderGoCustom():1;
      if(!subCustCkOK){return;}
      $(".shopNavBtnsDiv").css("opacity",0);
      $(".shopNavSubmittingDiv").css({display:'block',position:'absolute',top:0,right:0,width:'100%'});
      $(".shopReviewEditSpan").css("visibility","hidden");
      //$("#updatingDiv").css("display","block");
      $("#pForm").attr('action','/estore-review');
      $("#fData").val(1);
      $("#pForm").submit();
      //$("#pForm")[0].submit(); //directly calls the form DOM element, bypassing onsubmit
   }
</script>
	
<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-autoscroll.php'); ?>

<?php 
//include any custom code from the admin if available
if(@$contentBlocks['store-review-page']['text']){print $contentBlocks['store-review-page']['text'];} 
//FINAL HTML OUTPUT
$addHTML=ob_get_clean(); $pData['actionContent'].=$addHTML;
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
?>