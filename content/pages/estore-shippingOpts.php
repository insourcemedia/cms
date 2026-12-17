<?php
//unpack variables if this page is called independently
if(strpos($_SERVER['PHP_SELF'],'shippingOpts')!==false){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	
	#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
	
	//clean possible sent variables (but DONT escape)
	$varList=array('updateShip','shipSelect');
	$shipList=array('firstName','lastName','address','city','state','country','zip','comments');
	$checkList=array_merge($varList,$shipList);
	foreach($checkList as $curVar){@$$curVar=$reqVars[$curVar]=trim(checkSlashes($_REQUEST[$curVar],0,0,0,0,1,0));}
	
	//process shipping update if requested
	if($updateShip){
		//update whatever shipping info is provided
		foreach($shipList as $curVar){$_SESSION['cart']['shipping'][$curVar]=@$reqVars[$curVar];/*error_log($reqVars[$curVar]);*/}
		//setup shipSelect value base on info provided
		if($shipSelect){$shipSelect=explode("|",$shipSelect); $_SESSION['cart']['shipSelect']=$shipSelect[0];}
        //run the shipping update
        require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-updateTotals.php");
	}
}
?>
<?php if(!$_SESSION['cart']['shipOpts'] || @$_SESSION['cart']['shipOptsError']){ ?>
	<script type="text/javascript">$("#shipOptsUpdate").removeClass('shopOptBtnRefresh').addClass('shopOptBtnLive');</script>
   	<div id="shopShipOptAlert" style="text-align:center;">
		<?php 
        print @$_SESSION['cart']['shipOptsError']?nl2br($_SESSION['cart']['shipOptsError']):'<span id="shopShipOptNotice">* Enter an address for shipping options *</span>';
        #print @$_SESSION['cart']['shipOptsError']?nl2br($_SESSION['cart']['shipOptsError']):'<span id="shopShipOptNotice">* Enter '.(@$_SESSION['masterPrefs']['verifyShipAddr']=='yes'?'an address':'a zip'.
        #($_SESSION['masterPrefs']['canadaShipping']||$_SESSION['masterPrefs']['globalShipping']?'/postal':'').' code').' and click update shipping options *</span>'; ?>
    </div>
<?php } 
#error_log($_SESSION['cart']['shipping']['country']);
if($_SESSION['cart']['shipOpts'] && $_SESSION['masterPrefs']['shipSelectAlertMsg'] && ($_SESSION['cart']['shipping']['country']!='Canada'||!$_SESSION['masterPrefs']['canadaShippingRates'])){ ?>
   <div style="clear:both;" id="shopShipSelectAlert"><?php print nl2br($_SESSION['masterPrefs']['shipSelectAlertMsg']); ?></div>
<?php } if($_SESSION['cart']['shipOpts'] && $_SESSION['masterPrefs']['shipSelectCanadaMsg'] && $_SESSION['cart']['shipping']['country']=='Canada' && $_SESSION['masterPrefs']['canadaShippingRates']){ ?>
	<div style="clear:both;" id="shopShipIntlAlert"><?php print nl2br($_SESSION['masterPrefs']['shipSelectCanadaMsg']); ?></div>
<?php } if($_SESSION['cart']['shipOpts'] && $_SESSION['masterPrefs']['shipSelectIntlMsg'] && $_SESSION['cart']['shipping']['country']!='' && $_SESSION['cart']['shipping']['country']!='United States'){ ?>
	<div style="clear:both;" id="shopShipIntlAlert"><?php print nl2br($_SESSION['masterPrefs']['shipSelectIntlMsg']); ?></div>
<?php }

if(!$_SESSION['cart']['shipOpts']){ ?><input type="hidden" name="shipSelect" id="shipSelect" value="" /><?php }else{ ?>
    <table id="shipOptsTable" border="0" cellpadding="5" cellspacing="0" style="margin-left:0px;" width="100%">
        
        <tr class="tRowOdd" id="shipSubtotalTR">
        <td align="right" valign="middle" style="padding-right:4px;">Subtotal:</td>
        <td align="right" valign="middle">$<?php print $_SESSION['cart']['subTotal']; ?></td>
        </tr>
        
        <tr class="tRowOdd" id="shipSelectTR">
        <td align="right" valign="middle" style="padding-right:4px;">
            <!--<span class="req">*</span>&nbsp;--><select name="shipSelect" id="shipSelect" onchange="updateShipping('shipOpt');" class="shopSelect">
                <option value="">Select Shipping Method</option> <?php
                foreach($_SESSION['cart']['shipOpts'] as $sName => $sCost){
					if(trim($sName)!=""){ //DONT convert the pickup option to a number value
                    	print '<option value="'.$sName."|".($sCost=='pickup'?$sCost:number_format(floatval($sCost),2,'.','')).'"'.($sName==$_SESSION['cart']['shipSelect']?' selected':'').'>'.$sName.'</option>';
					}
                } ?>
            </select>
        </td>
        <td align="right" valign="middle" id="shipTotalTD">$<span id="shipTotalTbl"><?php print @$_SESSION['cart']['shipTotal']; ?></span></td>
        </tr>
        
        <tr class="tRowOdd" id="shipAlertTR" style="display:none;">
        <td align="right" valign="middle" class="shipAlertMsg" id="shipAlertTD"><!--javascript populated--></td>
        <td align="right" valign="middle">&nbsp;</td>
        </tr>
        
        <tr class="tRowOdd" id="shipPickupAlertTR"<?php print $_SESSION['masterPrefs']['pickupAlertMsg'] && $_SESSION['cart']['shipPickup']?'':' style="display:none;"'; ?>>
        <td align="right" valign="middle" class="shipAlertMsg"><?php print nl2br($_SESSION['masterPrefs']['pickupAlertMsg']); ?></td>
        <td align="right" valign="middle">&nbsp;</td>
        </tr>
        
        <tr class="tRowOdd" id="shipFreeAlertTR"<?php print $_SESSION['masterPrefs']['freeShipAlertMsg'] && $_SESSION['cart']['shipSelect'] && $_SESSION['cart']['shipSelect']!='pickup' && $_SESSION['cart']['shipTotal']==0?'':' style="display:none;"'; ?>>
        <td align="right" valign="middle" class="shipAlertMsg"><?php print nl2br($_SESSION['masterPrefs']['freeShipAlertMsg']); ?></td>
        <td align="right" valign="middle">&nbsp;</td>
        </tr>
        
        <!--<tr class="tRowOdd">
        <td align="right" valign="middle" style="font-weight:normal;padding-right:4px;padding-bottom:12px;">
            <div style="float:right;"><label for="dropShip">Drop Ship ($<?php #print number_format($_SESSION['masterPrefs']['dropShipCost'],2,'.',''); ?>) 
            &nbsp;</label><input type="checkbox" id="dropShip" name="dropShip" value="<?php #print $_SESSION['masterPrefs']['dropShipCost']; ?>" class="fCkBox" 
            <?php #if(@$_SESSION['cart']['dropShip']){print 'checked';} ?> onclick="updateShipping('dropShip');" /></div>
            <img src="/_images/site/canvas/help_norm.png" id="help_image" class="handCursor" onclick="infoPop('dropship','popups');" 
            onmouseover="imageSwap('enter','help_image');" onmouseout="imageSwap('leave','help_image');" style="float:right;margin-right:9px;" /></td>
        <td align="right" valign="middle" style="padding-bottom:12px;">
            <span id="dropShipTbl" style="display:<?php #print $_SESSION['cart']['dropShip']?'block':'none'; ?>"><nobr><?php #print '$'.number_format(floatval($_SESSION['masterPrefs']['dropShipCost']),2,'.',''); ?></nobr></span>
        </td>
        </tr>
        
        <tr class="tRowOdd">
        <td align="right" valign="middle" style="font-weight:normal;padding-right:4px;padding-bottom:12px;">
            <div style="float:right;"><label for="unbrandedPkg">Unbranded Packaging 
            &nbsp;</label><input type="checkbox" id="unbrandedPkg" name="unbrandedPkg" value="1" class="fCkBox" 
            <?php #if(@$_SESSION['cart']['shipping']['unbrandedPkg']||$_SESSION['usract']['resellerApproved']){print 'checked';} ?> /></div></td>
        <td align="right" valign="middle" style="padding-bottom:12px;">&nbsp;</td>
        </tr>-->
        
        <tr class="tRowOdd" id="shipSalesTaxTR"<?php if(!@$_SESSION['cart']['salesTax'] || @$_SESSION['usract']['taxID']){print ' style="display:none";';} #set initial display of this row based on whether or not there is currently sales tax applied ?>>
        <td align="right" valign="middle" style="padding-right:4px;"><span id="salesTaxStateSpan"><?php print $_SESSION['shipping']['state']; ?></span> Sales Tax:</td>
        <td align="right" valign="middle" id="salesTaxValueTD">$<span id="salesTaxValueSpan"><?php print $_SESSION['cart']['salesTax']; ?></span></td>
        </tr>
       
        <tr class="tRowEven" id="shipOrderTotalTR">
        <td align="right" valign="middle" style="padding-right:4px;">Order Total<?php if($_SESSION['masterPrefs']['currencyCodeDisp']){ print '<span class="shipTotalCurrencyCode">('.$_SESSION['masterPrefs']['currencyCodeDisp'].')</span>';} ?>:</td>
        <td align="right" valign="middle">$<span id="orderTotalTbl"><?php print $_SESSION['cart']['orderTotal']; ?></span></td>
        </tr>
    </table>
    <script type="text/javascript">$(document).ready(function(){updateShipping('all');});</script>
 <?php } ?>