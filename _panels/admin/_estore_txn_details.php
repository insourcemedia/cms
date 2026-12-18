<?php 
//process direct calls to _estore_txn_details.php script
if(strpos($_SERVER['PHP_SELF'],'_estore_txn_details.php')!==false){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	if($_REQUEST['txnUpdate']){ //UPDATE TRANSACTION STATUS/PROCESS IF REQUESTED - used by ajax update calls from within this page in the admin
		//extract any sent variables and/or files - DONT escape
		$reqVars=array(); foreach($_REQUEST as $key => $val){@$reqVars[$key]=checkSlashes($_REQUEST[$key],0,0,1,1,1);}
		//process the update with provided values
		if($reqVars['rtAct']=='refund'){$reqVars['refundTotal']=$reqVars['rtAmt'];}
		$processRes=updateOrderStatus($reqVars['rt'],$reqVars['rtAct'],$reqVars['rID'],"",array());
		$retVal=$reqVars['rt'].'|'.$reqVars['rtAct'].'|3|'.$processRes[0].'|'.$processRes[1];
		#error_log($retVal);
		print $retVal; exit;
	}
}

$donationOnly=!accessData('estoreActive')&&accessData('eDonationsActive')?1:0;
$estoreOnly=accessData('estoreActive')&&!accessData('eDonationsActive')?1:0;
$estoreAndDonation=$donationOnly&&$estoreOnly?1:0;

## NOTE - BATCH PRINT CODE IS AT BOTTOM OF SCRIPT (uses displaySetup() function below, so must follow the setup of that function) ##

#################################################################################################################################################################################
################# ADD SEPARATE SETUP FOR DONATION TRANSACTIONS - $row['pmtType'] - DONT FORGET TO SHOW RECURRING AS WELL IF AVAILABLE - EVEN IF DISABLED AS AN OPTION ###########
#################################################################################################################################################################################	

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $showRows;
	#switch($getData){
		#case 'https': $returnData=1; break;
	#}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	global $body, $curPanel, $panelData, $orderID, $txnPrint, $donationOnly, $estoreOnly, $estoreAndDonation;
	$warning="";
	//make sure this user has access to view this order
	if($_SESSION['accessArea']!='adminPanels'){$warning="You do not have access to this order.";}
	//check that a valid orderID was sent
	if(!$warning && !$orderID=strip_tags($orderID)){$warning="Invalid Order ID.<br>Please try again.";}
	//now get the order details for this order
	if(!$warning){
		@$result=processDB('query',"SELECT * FROM `_estore_transactions` WHERE `orderID`='".$orderID."' LIMIT 1");
		@$rows=processDB('rowCt',$result);
		if($rows==0){$warning="Order not found.<br>Please try again.";}else{$row=processDB('assoc',$result);}
	}
	//go back to the order list page if an error occured
	if($warning){header("Location: ".siteHostURL()."/_libs/panel_setup.php?newPanel=".$curPanel."&curPage=".$_SESSION['curPage']."&warning=".$warning); exit;}
	//if all is well, unpack serialized array data
	#accessData('setupPrefs','master'); //make sure estore site prefs are available - done in _setup.php now
	$costs=$row['costs']?unserialize($row['costs'],['allowed_classes'=>false]):array(); //unpack the costs data
   $shipping=$row['shipping']?unserialize($row['shipping'],['allowed_classes'=>false]):array(); //unpack the shipping data
	$shipping=array_merge(array('name'=>$shipping['firstName'].' '.$shipping['lastName']),$shipping); unset($shipping['firstName']); unset($shipping['lastName']); //combine names for display
	$billing=$row['billing']?unserialize($row['billing'],['allowed_classes'=>false]):array(); //unpack the billing data
   $billing=array_merge(array('name'=>$billing['firstName'].' '.$billing['lastName']),$billing); unset($billing['firstName']); unset($billing['lastName']); //combine names for display
	$items=$row['items']?unserialize($row['items'],['allowed_classes'=>false]):array(); //unpack the item data
	$pmtType=$row['pmtType']?ucfirst($row['pmtType']):'Order'; //payment type title for use below
	if($_SESSION['sitePanels'][$curPanel]['altTitle'.$pmtType]){$pmtType=$_SESSION['sitePanels'][$curPanel]['altTitle'.$pmtType];} //custom payment type title
	$bulkDiscount=$row['bulkDiscount']?unserialize($row['bulkDiscount'],['allowed_classes'=>false]):array();
	$orderPrefs=$row['orderPrefs']?unserialize($row['orderPrefs'],['allowed_classes'=>false]):array();//11-8-23 Moore - added for custom receipt messages
	ob_start(); ?>
	<!--<td align="center" valign="top" style="padding-bottom:40px;">-->
	<td align="center" valign="top">
    	<script>
			function printOrder(){
				$('#batchPrintIframe').attr('src','/_panels/admin/_estore_txn_details.php?txnPrint=1&txnIDs=<?php print $row['orderID']; ?>');
			}
		</script>
        <!--hidden iframe target for batch printing - NOTE that this cannot be invisible or it wont print, so just have it off screen-->
        <div style="position:fixed;left:-400px;width:200px;height:200px;"><iframe id="batchPrintIframe" name="batchPrintIframe" width="120" height="120"></iframe></div>
	 </script>
    <div style="position:relative;">
    	<!--using updating overlay in panel_setup.php-->
        <!--<div id="updatingDiv" class="updatingOverlay" style="padding-top:200px;"><img src="/_images/shared/loading3.gif" /><h1 style="margin-top:15px;" id="updatingText">Updating Transaction</h1></div>-->
        <div>
        
            <table width="600" border="0" cellpadding="0" cellspacing="0">
                <tr>
                <td align="left" valign="top" width="100%" style="padding:12px 10px 10px 0px;">
                <h1 style="margin:0px;padding:0px;font-size:1.4em;"><span class="noPrint" style="color:rgb(100,100,100);font-size:70%;">Order # &nbsp;</span><span class="emColor1"><span 
                class="printOnly emColor1"><?php print $_SESSION['masterPrefs']['orgTitle']; ?> <span style="color:#ddd;">:</span> Order # </span><?php print $row['orderID']; ?></span></h1>
                </td>
                <td align="right" valign="top" style="padding:17px 0px 10px 0px;white-space:nowrap;"><div class="noPrint">
                	<?php if($_SESSION['accessArea']=="adminPanels"){ //if we are in the admin accessArea, then the return button returns us the placed orders admin table ?>
                  <?php } ?><a href="javascript:void(0);" onclick="printOrder();" class="bodySmallHot">Print Order</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a target="_blank"
                     href="<?php print accessData('txnReceiptPath').'/?'.urlencode(base64_encode($orderID)); ?>" class="bodySmallHot">Show Receipt</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a 
                     href="/_libs/panel_setup.php?newPanel=_estore_transactions&curPage=<?php print $_SESSION['curPage']; ?>" class="bodySmallHot" style="text-decoration:none;"><span 
                     style="text-decoration:underline;">Back to Placed Orders</span><img 
                     src="/_images/shared/icon_go.gif" alt="" style="margin-left:6px;" border="0" /></a>
                  </div></td>
                </tr>
            </table>
                
            <table width="620" border="0" cellpadding="2" cellspacing="0" class="borderAll"<?php print $txnPrint?'':' style="background-color:rgb(250,250,250);"'; ?>>
                <tr>
                <td align="center" valign="top" style="padding-bottom:10px;">
                <table class="bodyPlain" border="0" cellpadding="3" cellspacing="0">
                    <tr>		  
                      <td align="right" valign="top" class="bodyBold" height="1" style="width:220px;height:2px;"></td>
                      <td align="left" valign="top" class="bodyBold" style="width:400px;height:2px;"></td>
                    </tr>
                    <?php if($orderPrefs['receiptMsg']){ ?>
                    <tr>		  
                      <td align="left" valign="top" colspan="2" style="padding:2px 10px 12px 10px;"><div style="border-radius:4px;background:#fff;font-size:1.1em;padding:15px;border:1px solid #eee;font-style:italic;"><?php print nl2br($orderPrefs['receiptMsg']); ?></div></td>
                    </tr>
                    <?php } ?>
                    <tr>
                      <td align="right" valign="top" class="bodyPlainUnderline"><?php print $pmtType; ?> Overview</td>
                      <td align="left" valign="top">&nbsp;</td>
                    </tr><tr>
                      <td align="right" valign="top" class="bodyBold">Name:</td>
                      <td align="left" valign="top"><?php print $row["firstName"].' '.$row["lastName"]; ?></td>
                    </tr><tr>
                      <td align="right" valign="top" class="bodyBold">Email:</td>
                      <td align="left" valign="top"><?php print '<a href="mailto:'.decryptData(accessData('encstr'),@$row["eAdd"]).'" class="bodySmallHot">'.decryptData(accessData('encstr'),@$row["eAdd"]).'</a>'; ?></td>
                    </tr>
                    <?php if($shipping['phone']||$billing['phone']){ ?>
                    <tr>
                      <td align="right" valign="top" class="bodyBold">Phone:</td>
                      <td align="left" valign="top"><?php print $shipping['phone']?$shipping['phone']:$billing['phone']; ?></td>
                    </tr>
					<?php } if($row['company']){ ?>
                    <tr>
                      <td align="right" valign="top" class="bodyBold">Company:</td>
                      <td align="left" valign="top"><?php print $row["company"]; ?></td>
                    </tr>
                    <?php } if($shipping['store']||$billing['store']){ ?>
                    <tr>
                      <td align="right" valign="top" class="bodyBold">Store:</td>
                      <td align="left" valign="top"><?php print $shipping['store']?$shipping['store']:$billing['store']; ?></td>
                    </tr>
                    <?php } ?>
					<?php if($row['taxID']){ ?>
                    <tr>
                      <td align="right" valign="top" class="bodyBold">Tax ID:</td>
                      <td align="left" valign="top"><?php print $row["taxID"]; ?></td>
                    </tr>
                    <?php } ?>
                    <tr>
                      <td align="right" valign="top" class="bodyBold">Submitted On:</td>
                      <td align="left" valign="top"><?php print date("n/j/y",$row['submitDate']); ?></td>
                    </tr><?php if($costs['cartTotal']){ ?><tr>
                      <td align="right" valign="top" class="bodyBold">Cart Total:</td>
                      <td align="left" valign="top" class="">$<?php print $costs['cartTotal']?$costs['cartTotal']:0; ?></td>
                    </tr><?php } if($costs['bulkDiscount']){ ?><tr>
                      <td align="right" valign="top" class="bodyBoldGreen">Bulk Discount:</td>
                      <td align="left" valign="top" class=""><span class="bodyPlainGreen">-$<?php print $costs['bulkDiscount']/*.($costs['bulkDiscPerc']?' &#x203a; '.$costs['bulkDiscPerc'].'%':'')*/; ?></span></td>
                    </tr><?php } if($row['promoCode']){ ?><tr>
                      <td align="right" valign="top" class="bodyBoldGreen">Promo <?php print $costs['promoDiscount']?'Discount':'Code'; ?>:</td>
                      <td align="left" valign="top" class=""><span class="bodyPlainGreen"><?php 
					  print ($costs['promoDiscount']?'-$'.$costs['promoDiscount']:'').($costs['promoDiscount']?' &#x203a; ':'').$row['promoCode']; ?></span></td>
                    </tr><?php } if($row['autoPromoCode']){ ?><tr>
                      <td align="right" valign="top" class="bodyBoldGreen">Auto <?php print $costs['autoPromoDiscount']?'Discount':'Code'; ?>:</td>
                      <td align="left" valign="top" class=""><span class="bodyPlainGreen"><?php 
					  print ($costs['autoPromoDiscount']?'-$'.$costs['autoPromoDiscount']:'').($costs['autoPromoDiscount']?' &#x203a; ':'').$row['autoPromoCode']; ?></span></td>
                    </tr><?php } if($row['promoNotes']){ ?><tr>
                      <td align="right" valign="top" class="bodyBold">Promo Notes:</td>
                      <td align="left" valign="top" class="" style="font-style:italic;color:#666666;"><?php print $row['promoNotes']; ?></td>
                    </tr><?php } if($row['shipOrder'] && ($costs['shipTotal']>0 || $costs['shipSelect'])){ ?><tr>
                      <td align="right" valign="top" class="bodyBold">Shipping Total:</td>
                      <td align="left" valign="top" class="">$<?php print ($costs['shipTotal']?number_format($costs['shipTotal'],2,'.',''):'0').($costs['shipSelect']?' &#x203a; '.$costs['shipSelect'].'':''); ?></td>
                    </tr><?php } if($costs['salesTax']||$costs['shipSalesTax']){ ?><tr>
                      <td align="right" valign="top" class="bodyBold">Sales Tax:</td>
                      <td align="left" valign="top" class="">$<?php 
					   print ($costs['salesTax']||$costs['shipSalesTax']?(number_format(floatval($costs['salesTax'])+floatval($costs['shipSalesTax']),2,'.','')):0).($costs['shipSalesTax']?' (includes shipping sales tax)':''); ?></td>
                    </tr><?php } ?><tr>
                      <td align="right" valign="top" class="bodyBoldGreen"><?php print $pmtType; ?> Total:</td>
                      <td align="left" valign="top" class="bodyBoldGreen">$<?php print $costs['orderTotal']?$costs['orderTotal']:0; ##NOTE - should this be pmtTotal instead of orderTotal?? 
					  if($row['pmtStatus']=='void'){ ?> <span class="bodyBoldRed">(Void)</span><?php } ?></td>
                    </tr><?php if($row['pmtStatus']=='refunded'){ ?><tr>
                      <td align="right" valign="top" class="bodyBoldRed">Refund Total:</td>
                      <td align="left" valign="top" class="bodyBoldRed">$<?php print $row['pmtRefund']?$row['pmtRefund']:0; ?></td>
                    </tr>
					<?php } if((!$row['pmtFreqEnd'] || $row['pmtFreqEnd']>time()) && $row['pmtFrequency']){ ?><tr>
                      <td align="right" valign="top" class="bodyBoldDarkBlue"><?php print $row['pmtFreqType']=='reorder'?'Order':'Payment'; ?> Frequency:</td>
                      <td align="left" valign="top" class="bodyPlainDarkBlue"><?php print $row['pmtFrequency']; ?></td>
                    </tr><?php } if((!$row['pmtFreqEnd'] || $row['pmtFreqEnd']>time()) && $row['pmtWithdrawal']){ ?><tr>
                      <td align="right" valign="top" class="bodyBoldDarkBlue"><?php print $row['pmtFreqType']=='reorder'?'Next Order':'Withdrawal Date'; ?>:</td>
                      <td align="left" valign="top" class="bodyPlainDarkBlue"><?php print $row['pmtWithdrawal']; ?></td>
                    </tr><?php } if($row['altShipItems']){ ?><tr>
                      <td align="right" valign="top" class="bodyBoldItalic" style="color:#990000;">**</td>
                      <td align="left" valign="top" class="bodyBoldItalic" style="color:#990000;">Order includes alternate ship items</td>
                    </tr><?php } if(($shipping['comments'] && !$row['shipOrder'])||($billing['comments']&&($row["pmtStatus"]=='nocharge'||!$row['txnID']))){ ?><tr>
                      <td align="right" valign="top" class="bodyBold">Comments:</td>
                      <td align="left" valign="top"><?php print $shipping['comments']?$shipping['comments']:$billing['comments']; ?></td>
                    </tr>
                    <?php } ?>
                    <?php if(function_exists('customTxnDetails')){customTxnDetails($row);} //6-11-26 Cavcom New Balance ?>
                    <tr>		  
                      <td align="right" valign="top" height="1" style="width:220px;height:10px;"></td>
                      <td align="left" valign="top" style="width:400px;height:10px;"></td>
                    </tr><tr class="noPrint">
                      <td align="right" valign="top" class="bodyPlainUnderline" style="padding-top:12px;border-top:1px dashed rgb(180,180,180);"><?php print $pmtType; ?> Completion</td>
                      <td align="left" valign="top" style="padding-top:12px;border-top:1px dashed rgb(180,180,180);">&nbsp;</td>
                    </tr>
					<?php if($costs['shipPickup']){ ?>
					<tr><td align="right" valign="top" class="bodyBold"<?php if($extraPad==1){ ?> style="padding-top:9px;padding-bottom:9px;"<?php } ?>><?php print $pmtType; ?> Delivery:</td>
                     <td align="left" valign="top" class="bodyBold"<?php if($extraPad==1){ ?> style="padding-top:9px;padding-bottom:9px;"<?php } ?>><?php print $costs['shipSelect']; ?></td></tr>
					<?php } if(/*accessData('txnShowShipping') &&*/ @$row['shipOrder'] && !$costs['shipPickup']){ ?>
					<?php if((!$row['shipDate'] || $row['shipDate']=="0")){ ?>
                    <tr class="noPrint">
                      <td align="right" valign="middle" class="bodyBold">Send Alert When Shipped:</td>
                      <td align="left" valign="middle" style="padding-bottom:7px;"><input type="radio" id="shippedEmailYes" name="shippedEmail" value="yes" checked />&nbsp;<label for="shippedEmailYes">Yes</label>&nbsp;
                      <input type="radio" id="shippedEmailNo" name="shippedEmail" value="no" />&nbsp;<label for="shippedEmailNo">No</label></td>
                    </tr><?php if(strpos($row["pmtStatus"],'auth')!==false){ ?><tr class="noPrint">
                      <td align="right" valign="middle" class="bodyBold">Process Payment When Shipped:</td>
                      <td align="left" valign="middle" style="padding-bottom:7px;"><input type="radio" id="shippedChargeYes" name="shippedCharge" value="yes" checked />&nbsp;<label for="shippedChargeYes">Yes</label>&nbsp;
                      <input type="radio" id="shippedChargeNo" name="shippedCharge" value="no" />&nbsp;<label for="shippedChargeNo">No</label></td>
                    </tr><?php }} $noShipDate=!$row['shipDate']||$row['shipDate']=="0"?1:0; ?><tr class="shipTR<?php if($noShipDate){ ?> noPrint<?php } ?>"<?php if($noShipDate){ ?> style="background:#f2e6e5;"<?php } ?>>
                      <td align="right" valign="top" class="bodyBold"<?php if($noShipDate){ ?> style="padding-top:9px;padding-bottom:9px;"<?php } ?>>Shipment Carrier:</td>
                      <td align="left" valign="top"<?php if($noShipDate){ ?> style="padding-top:9px;padding-bottom:9px;"<?php } ?>><?php if($noShipDate){ ?>
                      	<select id="shipCarrier" name="shipCarrier" style="width:189px;"><option value="">-- Select Carrier --</option><?php
                        	$carriers=array('UPS','USPS','FedEx','Spee-Dee'/*,'DHL'*/);
                           if(accessData('estoreSetup','canadaSeparateProcessing')){$carriers[]='Canada Post';} //10-16-23 HODAG
							foreach($carriers as $carrier){
								print '<option value="'.$carrier.'"'.($row['shipCarrier']==$carrier||(!$row['shipCarrier']&&strpos($costs['shipSelect'],$carrier.' ')===0)?' selected':'').'>'.$carrier.'</option>';
							}
						?></select>
                      	<?php }else{ print $row['shipCarrier']?$row['shipCarrier']:'--'; } ?></td>
                    </tr><tr class="shipTR<?php if($noShipDate){ ?> noPrint<?php } ?>"<?php if($noShipDate){ ?> style="background:#f2e6e5;"<?php } ?>>
                      <td align="right" valign="top" class="bodyBold">Shipment Tracking #:</td>
                      <td align="left" valign="top"><?php 
                        if($row['shipDate']){print '<input type="hidden" id="shipDate" value="'.$row['shipDate'].'" />';/*save to pass back through if updating tracking info*/ }
                        print '<input name="shipTracking" id="shipTracking" type="text" maxlength="250" style="width:180px;display:'.($noShipDate?'inline':'none').';" value="'.$row['shipTracking'].'" />
                        <span id="shipTrackUpdate" style="display:none;">&nbsp;<a href="javascript:void(0);" onclick="editShipTracking(\'save\');">Save</a> | <a href="javascript:void(0);" onclick="editShipTracking(\'cancel\');">Cancel</a></span>
                        <span id="shipTrackDisp" style="display:'.($noShipDate?'none':'inline').';"><span id="shipTrackNum">'.($row['shipTracking']?$row['shipTracking']:'--').'</span> &rsaquo; <a href="javascript:void(0);" onclick="editShipTracking(\'edit\');">Edit</a></span>'; 
                      
                      ?>
                     <script>
                        function editShipTracking(rt){
                           $("#shipTracking").css('display',rt=='edit'?'inline':'none');
                           $("#shipTrackUpdate").css('display',rt=='edit'?'inline':'none');
                           $("#shipTrackDisp").css('display',rt=='edit'?'none':'inline');
                           if(rt=='save'){
                              $("#shipTrackNum").html($("#shipTracking").val());
                              updateOrderDetails('orderTrackingUpdated');
                           }
                        }
                     </script> 
                     </td>
                    </tr><tr class="shipTR<?php if($noShipDate){ ?> noPrint<?php } ?>"<?php if($noShipDate){ ?> style="background:#f2e6e5;"<?php } ?>>
                      <td align="right" valign="top" class="bodyBold"<?php if($noShipDate){ ?> style="padding-top:9px;padding-bottom:9px;"<?php } ?>>Shipped On:</td>
                      <td align="left" valign="top"<?php if($noShipDate){ ?> style="padding-top:10px;padding-bottom:9px;"<?php } ?>><div id="shippedDateDiv"><?php 
					  print $noShipDate?'<a class="cssBtn" href="javascript:void(0);" onclick="updateOrderDetails(\'orderShipped||1\');"><img 
					  src="/_images/shared/icon_smGo.gif" border="0" alt="" style="position:relative;" /> Click here when order has shipped</a>':date("n/j/y",$row['shipDate']); 
					  ?></div></td>
                    </tr><?php } $pmtIncomplete=strpos("auth echeck pending",$row["pmtStatus"])!==false?1:0; ?><tr id="pmtTR"<?php if($pmtIncomplete){ ?> class="noPrint" style="background:#f2e6e5;"<?php } ?>>
                      <?php $extraPad=0; $pmtStatHTML="";
                           switch($row["pmtStatus"]){
                              case 'nocharge': $pmtStatHTML.='<span class="bodyPlainOrange" style="font-weight:bold;">No Charge</span>'; break;
                              case 'sale': $pmtStatHTML.='<span class="bodyPlainGreen" style="font-weight:bold;">Payment Processed'.(!$row["txnID"]?' &bull; Offline':'').'</span>'; break;
                              case 'auth': $extraPad=1;
                                 $pmtStatHTML.='<span class="bodyPlainWarning">-- Payment Authorized --</span>
                                 <div style="padding-top:13px;" class="noPrint"><a class="cssBtn" href="javascript:void(0);" onclick="updateOrderDetails(\'paymentUpdate|process|1\');"><img 
                                 src="/_images/shared/icon_smGo.gif" border="0" alt="" style="position:relative;" /> '.($row["txnID"]?'Click here to capture payment':'Click here when processed offline').'</a></div>';
                              break;
                              case 'echeck': 
                              case 'pending': $extraPad=1; 
                                 $pmtStatHTML.='<span class="bodyPlainWarning">-- '.($row["pmtStatus"]=='echeck'?'eCheck ':'').'Payment Pending'.(!$row["txnID"]?' &bull; Offline':'').' --</span>
                                 <div style="padding-top:13px;" class="noPrint"><a class="cssBtn" href="javascript:void(0);" onclick="updateOrderDetails(\'paymentUpdate|process|1\');"><img 
                                 src="/_images/shared/icon_smGo.gif" border="0" alt="" style="position:relative;" /> Click here to '.($row["pmtStatus"]=='echeck'?'force complete':' process payment').'</a></div>';
                                 $pmtStatHTML.='<div style="padding-top:5px;font-style:italic;color:#444;">NOTE: you may need to process via the payment gateway</div>';
                              break;
                              default : $pmtStatHTML.='<span class="bodyBoldRed" style="font-weight:bold;">'.
                              ($row['pmtStatus']=='refunded'&&floatval($row['pmtRefund'])<floatval($row['pmtTotal'])?'Partially':'Payment').' '.
                              ($row['pmtStatus']?accessData('pmtStatus',$row['pmtStatus']):'n/a').'</span>'; break;
                           }
                           if($row['txnID'] && accessData('txnAllowVoid') && (/*$row["pmtStatus"]=='sale'||*/$row["pmtStatus"]=='auth')){ $extraPad=1;
                              $pmtStatHTML.='<div style="padding-top:13px;" class="noPrint"><a class="cssBtn" href="javascript:void(0);" onclick="updateOrderDetails(\'paymentUpdate|void|1\');"><img 
                              src="/_images/shared/icon_smGo.gif" border="0" alt="" style="position:relative;" /> Click here to void payment</a></div>';
                           }
                           if($row['txnID'] && accessData('txnAllowRefund') && $row["pmtStatus"]=='sale'){ $extraPad=1;
                              $pmtStatHTML.='<div style="padding-top:13px;" class="noPrint"><a class="cssBtn" href="javascript:void(0);" onclick="updateOrderDetails(\'paymentUpdate|refund|1|'.
                              number_format((floatval($row['pmtTotal'])-floatval($row['pmtRefund'])),2,'.','').'\');"><img 
                              src="/_images/shared/icon_smGo.gif" border="0" alt="" style="position:relative;" /> Click here refund payment</a></div>';
                           }
                        ?>
                      <td align="right" valign="top" class="bodyBold"<?php if($extraPad==1){ ?> style="padding-top:9px;padding-bottom:9px;"<?php } ?>>Payment Status:</td>
                      <td align="left" valign="top"<?php if($extraPad==1){ ?> style="padding-top:9px;padding-bottom:9px;"<?php } ?>><div id="pmtStatusDiv"><?php print $pmtStatHTML; ?></div></td>
                    </tr><?php if($row['pmtMethod']&&($row['pmtMethod']!='nocharge'||$row["pmtStatus"]!='nocharge')){ ?><tr>
                      <td align="right" valign="top" class="bodyBold">Payment Method:</td>
                      <td align="left" valign="top"><?php print $row['pmtMethod']?accessData('pmtKeys',$row['pmtMethod']):'n/a'; 
                        //if pmtDetails are available, display them if allowable and if this item is not yet processed
                           if($row['pmtDetails'] && $row['pmtStatus']=='auth'){
                              $pShow=""; $pmtDetails=unserialize($row['pmtDetails'],['allowed_classes'=>false]);
                              if(strpos($row['pmtDetails'],'|enc')===false || ($_SESSION['maPswd'] && ($_SERVER['HTTPS'] || !accessData('liveServer')))){
                                 //unpack and display payment details if available
                                 $maPswd=decryptData(accessData('encstr'),$_SESSION['maPswd']);
                                 foreach($pmtDetails as $pmtTitle=>$pmtData){
                                    $pmtTitle=explode('|',$pmtTitle);
                                    $pmtDisp=$pmtTitle[1]=='enc'?sslDecode($pmtData,$maPswd):($pmtTitle[1]=='sym'?decryptData(accessData('encstr'),$pmtData):$pmtData);
                                    #$pmtDisp=$pmtTitle[1]=='enc'?sslDecode($pmtData,$maPswd):($pmtTitle[1]=='sym'?'':$pmtData); ## FOR NOW DON'T SHOW SYMMETRICALLY ENCRYPTED DATA - WILL ONLY BE CC LAST 4 ##
                                    if($pmtDisp){$pShow.=($pShow?'<br />':'').'<strong>'.str_replace('Card ','',$pmtTitle[0]).'</strong>: '.$pmtDisp;}
                                 }
                              }
                              //if no access AND there is MORE than one item in the pmtDetails array, flag a note.  There may be ONE item in the array since we ALWAYS capture the card type
                              if(!$pShow && count($pmtDetails)>1){print '<div style="padding-top:3px;" class="bodyBoldWarning">NOTE: Payment data for offline processing exists,<br />but you do not have sufficient access to view it.</div>'; }
                              else{
                                 print '<div style="padding-top:3px;" class="bodyPlainGreen noPrint">'.$pShow.'</div>';
                                 //also, if this payment COULD be processed online now - give the opportunity to do so
                                 #if(accessData($row['pmtMethod'].'Process')=='gateway'){
                                    #### CODE HERE ###
                                 #}
                              }
                           }
                        ?>
                      </td>
                  <?php } //close pmtMethod==nocharge ?>
                    </tr><?php if($row['pmtPoNum']){ ?><tr>
                      <td align="right" valign="top" class="bodyBold" style="padding-top:8px;">PO Number:</td>
                      <td align="left" valign="top" class="bodyBoldDarkBlue" style="padding-top:8px;"><?php print $row['pmtPoNum']; ?></td>
                    </tr><?php } if($row['pmtPoDoc']){ ?><tr>
                      <td align="right" valign="top" class="bodyBold" style="padding-top:10px;">PO Document:</td>
                      <td align="left" valign="top" class="" style="padding-top:8px;"><a class="cssBtn" href="<?php print $row['pmtPoDoc']; ?>" target="_blank" style="display:inline-block;"><img 
							src="/_images/shared/icon_smGo.gif" border="0" alt="" style="position:relative;" /> Download PO Document <?php #print basename($row['pmtPoDoc']); ?></a></td>
                    </tr><?php } ?>
					  
                </table>
                </td>
                </tr> 
            </table> 
                        
            <table width="620" border="0" cellpadding="1" cellspacing="0" class="borderAll" style="<?php print $txnPrint?'':'background-color:rgb(250,250,250);'; ?>margin-top:16px;">
                <tr>
                <td align="center" valign="top">
                <table class="bodyPlain" border="0" cellpadding="3" cellspacing="0">
                    <tr>		  
                      <td align="right" valign="top" class="bodyBold" height="1" style="width:220px;height:2px;"></td>
                      <td align="left" valign="top" class="bodyBold" style="width:400px;height:2px;"></td>
                    </tr><?php if(/*accessData('txnShowShipping') &&*/ $row['shipOrder'] && !$costs['shipPickup']){ ?><tr>
                      <td align="right" valign="top" class="bodyPlainUnderline"><?php print $pmtType.((accessData('txnShowShipping') && $row['shipOrder'])?'/Shipping':''); ?> Information</td>
                      <td align="left" valign="top"><div class="noPrint" style="position:relative;">
                        	&#x203a; <?php
                           $shipLabel=""; $zipBreak=$_SESSION['masterPrefs']['shipAddrZipBreak']?1:0; $autoCopy=!$_SESSION['masterPrefs']['shipAddrNoAutoCopy']?1:0;
                           foreach($shipping as $k => $v){
                              if($v && $k!='email' && $k!='comments' && ($k!='country' || ($v!='United States' && $v!='US'))){
                                 if(empty($_SESSION['masterPrefs']['shippingCheckboxOpts']) || !array_key_exists($k,$_SESSION['masterPrefs']['shippingCheckboxOpts'])){ //9-27-24 TWRP
                                    $shipLabel.=($shipLabel&&$k!='state'&&($k!='zip'||$zipBreak)?($autoCopy?"\n":'<br />'):($k=='state'?', ':($k=='zip'?' ':''))).($autoCopy?$v:str_replace("\r\n","<br />",$v)); 
                                 }
                              }
                           }
                           if($_SESSION['masterPrefs']['shipAddrNoAutoCopy']){ ?>
                              <a href="javascript:void(0);" onClick="toggleContDiv('copyAddr','Hide copy ready address','','Show copy ready address','','',100,0);" style="font-weight:normal;" id="divTogSign_copyAddr">Show copy ready address</a>
									   <div id="contDiv_copyAddr" style="position:absolute;top:18px;left:3px;background:#ebf0e9;border:1px solid #596a54;padding:12px 15px 12px 15px;font-size:12px;line-height:normal;box-shadow:2px 2px 6px rgba(0, 0, 0, 0.4);display:none;">
                                 <?php print nl2br($shipLabel); ?>
                              </div>
                           <?php }else{ ?>
                              <a href="javascript:void(0);" onClick="autoCopyShipAddress();" style="font-weight:normal;">Copy address to clipboard</a><span id="autoCopyDone" style="color:#000077;font-weight:bold;opacity:0;"> &#x203a; Copied!</span>
                              <textarea id="autoCopyAddr" style="position:fixed;top:-200px;"><?php print $shipLabel; ?></textarea>
                              <script>
                                 function autoCopyShipAddress(){
                                    $("#autoCopyAddr").select();
                                    document.execCommand("copy");
                                    $('#autoCopyDone').css('opacity',1);
                                    setTimeout(function(){$('#autoCopyDone').animate({opacity:0},1000);},1000);
                                 }
                              </script>
                           <?php } ?>
                        </div>
                      </td>
                    </tr><tr>
                    <td align="right" valign="top" class="bodyBoldGreen">Shipping Method:</td><td align="left" valign="top" class="bodyBoldGreen">&nbsp;<?php print $costs['shipSelect']?$costs['shipSelect']:"n/a"; ?></td>
                    </tr><tr>
                   <?php 
						//include all available fields EXCEPT email  and phone 
						foreach($shipping as $k => $v){
                     if(trim($v) && $v!='undefined' && $k!='email' && $k!='phone' && $k!='store_ID'){
                        if(!empty($_SESSION['masterPrefs']['shippingCheckboxOpts']) && array_key_exists($k,$_SESSION['masterPrefs']['shippingCheckboxOpts'])){
                           print '<td align="right" valign="top" style="font-weight:bold;color:#004400;font-size:1.3em;">&rightarrow;&nbsp;</td><td align="left" valign="top" style="font-weight:bold;font-style:italic;color:#004400;">&nbsp;'.str_replace("\r\n","<br />&nbsp;",$_SESSION['masterPrefs']['shippingCheckboxOpts'][$k]).'</td></tr><tr>';
                        }else{
                           print '<td align="right" valign="top" class="bodyBold">'.ucfirst($k).':</td><td align="left" valign="top">&nbsp;'.str_replace("\r\n","<br />&nbsp;",$v).'</td></tr><tr>';
                        }
                     }
                  }
               }
					//include how found us if available
					if($row['howFoundUs']){ ?><tr class="noPrint">
                    <td align="right" valign="top" class="bodyBoldBlue">How did you find us?:</td><td align="left" valign="top" class="bodyPlainBlue">&nbsp;<?php print $row['howFoundUs']; ?></td>
                    </tr>
                    <?php } if(accessData('txnShowBilling') || ($row['billing'] && $row['billing']!='a:0:{}' && !$row['txnID'])){ #show the billing info if this order will be processed offline - may be needed to process offline payment data ?>
                    <td align="right" valign="top" colspan="2" style="height:12px;"></td>
                    </tr><tr <?php if(accessData('txnNoPrintBilling')){ ?>class="noPrint"<?php } ?>>
                      <td align="right" valign="top" class="bodyPlainUnderline"<?php if(accessData('txnShowShipping') && $row['shipOrder'] && !$costs['shipPickup']){ ?> style="padding-top:12px;border-top:1px dashed rgb(180,180,180);"<?php } ?>>Billing Information</td>
                      <td align="left" valign="top"<?php if(accessData('txnShowShipping') && $row['shipOrder'] && !$costs['shipPickup']){ ?> style="padding-top:12px;border-top:1px dashed rgb(180,180,180);"<?php } ?>>&nbsp;</td>
                    </tr><tr <?php if(accessData('txnNoPrintBilling')){ ?>class="noPrint"<?php } ?>>
                    <?php 
					//include all available fields EXCEPT email and phone
					foreach($billing as $k => $v){
						if(trim($v) && $v!='undefined' && $k!='email' && $k!='phone'){print '<td align="right" valign="top" class="bodyBold">'.ucfirst($k).':</td><td align="left" valign="top">&nbsp;'.str_replace("\r\n","<br />&nbsp;",$v).
						'</td></tr><tr'.(accessData('txnNoPrintBilling')?' class="noPrint"':'').'>';}
					}
                   } ?>
                      <td align="right" valign="top" class="bodyBold" height="1" style="width:220px;height:10px;"></td>
                      <td align="left" valign="top" class="bodyBold" style="width:400px;height:10px;"></td>
                    </tr><tr>
                      <!--<td align="left" valign="top">&nbsp;</td>-->
                      <td align="left" valign="top" colspan="2" style="padding-top:12px;border-top:1px dashed rgb(180,180,180);padding:14px;">
                      <table border="0" cellpadding="6" cellspacing="0" width="100%" class="borderAllCells">
                        <tr class="bold">
                        <!--<td align="center" valign="middle" style="font-weight:bold;">Preview</td>-->
                        <?php if($_SESSION['masterPrefs']['itemNums']&&(!$txnPrint||!$_SESSION['masterPrefs']['hideItemNumsPackingSlip'])){ ?><td align="center" valign="middle" style="font-weight:bold;">Item #</td><?php } ?>
                        <td align="center" valign="middle" style="font-weight:bold;">Item Name</td>
                        <?php if(!$donationOnly){ ?><td align="center" valign="middle" style="font-weight:bold;">Qty</td><?php } ?>
                        <td align="center" valign="middle" style="font-weight:bold;">Total</td>
                        </tr>
								<?php
								$rowCt=0;
                        #$fileWatermark=accessData('accountEstoreItemWatermark');
								#$fileAcctTrack=accessData('accountEstoreItemAssoc')&&accessData('txnUserAccts')&&$row['acctID']?1:0;
								foreach($items as $itmKey => $itemVals){
                           print '<tr'.($txnPrint?'':' class="row'.($rowCt%2==0?'Even':'Odd').'"').'>';
                           if($_SESSION['masterPrefs']['itemNums']&&(!$txnPrint||!$_SESSION['masterPrefs']['hideItemNumsPackingSlip'])){
										print '<td align="center" valign="middle">'.$itemVals['itemNum'].($itemVals['itmOptNum']?($itemVals['itemNum']?'<br />':'').'<span style="color:#662b2b;">'.$itemVals['itmOptNum'].'</span>':'').'</td>'.
										($itemVals['altShipItem']?'<div class="bodyPlainBlue divDividerDash">&bull; alternate ship item &bull;</div>':'').'</td>';
									}
									print '<td align="center" valign="middle" style="padding-top:9px;padding-bottom:9px;">'.
									nl2br($itemVals['title']).($itemVals['itmOpt']&&!empty($itemVals['optsTitle'])?'<br /><span style="color:#662b2b;">'.$itemVals['optsTitle'].': '.$itemVals['itmOpt'].'</span>':'');

									//11-20-20 item note - added for BLC
									if($itemVals['itmNote']){
										print '<div style="margin:2px 0px 4px 0px;color:#113388;">'.$itemVals['noteTitle'].':<br /><em>'.nl2br($itemVals['itmNote']).'</em></div>';
									}
									//create the stream link if this is a media stream item
									if($itemVals['itemType']=='stream'||$itemVals['hasStream']){ 
										#$sURL=siteHostURL().'/?'.urlencode(base64_encode('mpd|'.$itemVals['id'].'|'.$row['id']));
										#print '<div style="margin:2px 0px 4px 0px;color:#555;">Media Link: <a class="bodySmallHot" target="_blank" href="'.$sURL.'">'.$sURL.'</a></div>';
										print prepOrderStreamLinks($row,$itemVals,'<div style="margin:7px 0px 7px 0px;color:#555;">','</div>',0,'<span class="noPrint">View</span>',1); //8-28-21 - DBH - function in txn_functions.php
										if($itemVals['memFreeStream']){print '<div style="margin:2px 0px 4px 0px;color:#006600;font-style:italic;">(Free with membership)</div>';}
									}

                           //11-25-24 - if a form was associated with this item, link to the PDF submission in the notes
                           $outputLink="";
                           if(!empty($itemVals['formReq']) && !empty($itemVals['formSub'])){
                              $fmRow=processDB('queryAssoc',"SELECT d.id, d.name, d.acctID, d.tStamp, d.formID, d.pswd, f.title FROM _form_data d JOIN _form_setup f ON d.formID=f.id WHERE d.pswd='".escapeString($itemVals['formSub'])."' LIMIT 1");
                              $pdfTitle=str_replace('"','',($fmRow['name']?$fmRow['name'].'-':'').$fmRow['title']).'-'.date("n.j.y",$row['tStamp']);
                              $pdfLink='/frmpdf?'.urlencode(base64_encode($fmRow['formID'].'|'.$fmRow['pswd'].'|'.$fmRow['acctID'].'|'.$pdfTitle.'|||1'));
                              $outputLink='<a href="'.$pdfLink.'" style="text-decoration:none;margin-right:7px;position:relative;top:2px;" target="_blank"><img 
                              src="'.siteHostURL().'/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" /></a>';
                              $itemVals['notes']=$outputLink.$itemVals['notes'];
                           }

									print ($itemVals['notes']?'<div style="color:#9a5252;">'.($outputLink?'':'&bull; ').$itemVals['notes'].'</div>':'').
									($itemVals['backorderedUntil']&&$itemVals['backorderedUntil']>time()?'<div style="color:#9a5252;">&bull; Backordered until '.date("n/j/y",$itemVals['backorderedUntil']).'</div>':'');
									//add download link if this is a downloadable item
									if($itemVals['itemType']=='download'||$itemVals['hasFiles']){ 
										print prepOrderDownloadLinks($row,$itemVals,'<div style="margin:7px 0px 7px 0px;color:#555;">','</div>',0,'<span class="noPrint">Download</span>',1); //8-28-21 - DBH - function in txn_functions.php
									}
                           //add auto reorder data if available - attempt to match admin reorder intervals, but show total days or interval title if no match is found
                           if($itemVals['autoReorder']&&$itemVals['pmtFreq']&&$itemVals['pmtFreq']!='na'){
                              print '<div style="color:#9a5252;">&bull; '.pmtFreqTitles($itemVals).'</div>';
                           }
									if($itemVals['itemType']=='membership'){ 
										### show membership access link? ###
									}
                           if(function_exists('customStoreItemPostOrderDetails')){print customStoreItemPostOrderDetails($row,$itemVals,$itmKey);} //10-17-22 MAS - add custom processing for store items to create download link for watermarked PDFs - put in site-functions.php
									print '</td>'.
                           ($donationOnly?'':'<td align="center" valign="middle">'.($itemVals['qty']?$itemVals['qty']:1).'</td>').
                           '<td align="center" valign="middle">'.'$'.$itemVals['itemTotal'].($itemVals['onSale']?' <span class="bodyPlainRed">(sale)</span>':'').
									($bulkDiscount[$itmKey]['percent'] && $bulkDiscount[$itmKey]['value']?'<br /><span class="bodyPlainGreen">'.$bulkDiscount[$itmKey]['percent'].'% bulk discount applied</span>':'').
									($itemVals['promoCode']?'<br /><span class="bodyPlainGreen">Promo: '.$itemVals['promoCode'].'</span>':'').
									($itemVals['itemFinalTotal']&&$itemVals['itemFinalTotal']!=$itemVals['itemTotal']?'<div class="bodyPlainBlue divDividerDash">After Promo: $'.$itemVals['itemFinalTotal'].
									/*($itemVals['qty']>1?'<br />Discounted Per: $'.number_format($itemVals['itemFinalTotal']/$itemVals['qty'],2,'.',''):'').*/'</div>':'').
									'</td>
									</tr>';
									$rowCt++;
                        }
                        ?>	  
                      </table>
                      </td>
                    </tr>
                </table>
            	<?php if(!$txnPrint){ #dont include this javascript if simply batch printing orders ?>
                    <input type="hidden" name="route" id="route" value="" />
                    <input type="hidden" name="curPage" id="curPage" value="<?php print $_SESSION['curPage']; ?>" />
                     <input type="hidden" name="eAdd" id="eAdd" value="<?php print decryptData(accessData('encstr'),@$row["eAdd"]); ?>" />
                    <input type="hidden" name="rowID" id="rowID" value="<?php print $row['id']; ?>" />
                    <input type="hidden" name="txnID" id="txnID" value="<?php print $row['txnID']; ?>" />
                    <input type="hidden" name="orderID" id="orderID" value="<?php print $row['orderID']; ?>" />
                    <input type="hidden" name="pmtType" id="pmtType" value="<?php print $row['pmtType']; ?>" />
                    <input type="hidden" name="pmtStatus" id="pmtStatus" value="<?php print $row['pmtStatus']; ?>" />
                    <input type="hidden" name="pmtMethod" id="pmtMethod" value="<?php print $row['pmtMethod']; ?>" />
                    <input type="hidden" name="txnShipping" id="txnShipping" value="<?php print (accessData('txnShowShipping') && $row['shipOrder'])?1:0; ?>" />
               <?php } ?>
                </td>
                </tr>
            </table>
            <div class="printOnly" style="width:600px;margin:0 auto;text-align:center;padding-top:13px;color:#888;"><?php 
            print siteHostURL().' &nbsp;|&nbsp; '.$_SESSION['masterPrefs']['orgPhone'].' &nbsp;|&nbsp; '.decryptData(accessData('encstr'),$_SESSION['masterPrefs']['adminEmail']); ?></div>
            <?php if(!$txnPrint){ #dont include this javascript if simply batch printing orders ?>
			   <script type="text/javascript" src="/_js/jquery/jquery.form.min.js"></script>
            <script type="text/javascript">
				//save the row ID for use below
				var rID=<?php print $row['id']; ?>;
				var pmtAuthorized=<?php print $row["pmtStatus"]=='auth'?1:0; ?>;
				var pmtLiveVoid=<?php print in_array($row['pmtMethod'],accessData('paymentOptsVoid'))?1:0; ?>;
				var pmtLiveRefund=<?php print in_array($row['pmtMethod'],accessData('paymentOptsRefund'))?1:0; ?>;
                
            //function to handle order details updates
            function updateOrderDetails(data){ //alert('updateOrderDetails data= '+data);
					data=data.split("|"); loadingOverlay=0;
					switch(data[0]){
						case 'paymentUpdate':
							switch(parseInt(data[2])){
								case 1: 
									reqSend=0; refundAmt=0;
									if(data[1]=='refund'){
										refundAmt = prompt("Please enter the amount to be refunded",data[3]);
										if(refundAmt==null){return;} //user canceled
										if(isNaN(parseFloat(refundAmt))){alert("ERROR: You must enter some dollar amount to be refunded.");return;}
										if(parseFloat(refundAmt)==0){alert("ERROR: You must enter some dollar amount to be refunded.");return;}
										$("#txnRefund").val(refundAmt); reqSend=1;
									}else{
										reqSend=confirm('Please confirm that you want to '+data[1]+' this transaction.');
									}
									if(reqSend!=1){$("#updatingDiv").stop().css({'display':'none'});return;}
									loadingOverlay='Processing Transaction Update';
									//reset the connection
									$.get("/_libs/close_connection.php",function(html){updateOrderDetails(data[0]+'|'+data[1]+'|2|'+refundAmt);});
								break;
								case 2:
									$('#tableForm').ajaxSubmit({url:'/_panels/admin/_estore_txn_details.php?txnUpdate=1&rt='+data[0]+'&rtAct='+data[1]+'&rID='+rID+'&rtAmt='+data[3],type:'POST',resetForm:0,iframe:false,success:updateOrderDetails});
								break;
								case 3:
									switch(data[3]){
										case 'error':
											alert('Payment '+data[1]+" error:\n"+data[4]);
										break;
										case 'success':
											if((data[1]=='refund'&&pmtLiveVoid==0) || (data[1]=='void'&&pmtLiveVoid==0)){
												alert("PLEASE NOTE: This transaction is marked as "+data[1]+"ed in the Placed Orders database, BUT you must still manually "+data[1]+" this transaction in your payment gateway.");
											}else{
												alert('Payment '+data[1]+' completed successfully.');
											}
											$("#pmtTR").css('background','none');
											$("#pmtStatusDiv").html(data[4]);
											pmtAuthorized=0;
										break;
									}
									loadingOverlay='hide';
								break;
							}
						break;
						case 'orderShipped':
							switch(parseInt(data[2])){
								case 1: 
									if(!confirm('Please confirm that this order has shipped'+($("#shipCarrier").val()==""||$("#shipTracking").val()==""?", and that you ARE NOT including a shipment carrier and tracking number.":"."))){return;}
									loadingOverlay='Updating Order Shipment Status';
									//reset the connection
									$.get("/_libs/close_connection.php",function(html){updateOrderDetails(data[0]+'|'+data[1]+'|2');});
								break;
								case 2:
									$('#tableForm').ajaxSubmit({url:'/_panels/admin/_estore_txn_details.php?txnUpdate=1&rt='+data[0]+'&rtAct='+data[1]+'&rID='+rID,type:'POST',resetForm:0,iframe:false,success:updateOrderDetails});
								break;
								case 3:
									switch(data[3]){
										case 'error':
											alert("Shipping update error:\n"+data[4]);
										break;
										case 'success':
											alert('The shipment status for this order has been updated.');
											$(".shipTR").css('background','none');
											$("#shippedDateDiv").html(data[4]);
											//if data 4 was sent, some portion of the call was not a success
											//if(data[4]){alert(data[4]);}
											//if payment processing is needed, do that here
											if(pmtAuthorized==1){ 
												if($('input[name=shippedCharge]').length>0 && $('input[name=shippedCharge]:checked').val()=='yes'){updateOrderDetails('paymentUpdate|process|1');return;}
											}
										break;
									}
									loadingOverlay='hide';
								break;
							}
						break;
                  case 'orderTrackingUpdated': //alert($("#shipTracking").val());
                     shpEm=confirm('Do you want to resend the shipping confirmation email?')?'yes':'no';
                     $.get('/_panels/admin/_estore_txn_details.php?txnUpdate=1&rt=orderShipped&rtAct=&rID='+rID+'&shipDate='+$("#shipDate").val()+'&shipTracking='+$("#shipTracking").val()+'&shippedEmail='+shpEm,function(data){
                        data=data.split("|");
                        if(data[3]=='error'){alert("Shipping update error:\n"+data[4]);}
								else{alert('The shipment tracking for this order has been updated.');}
                     });
                  break;
					}
					//update the loading overlay as needed
					if(loadingOverlay!='hide' && loadingOverlay!=0){$("#updatingText").html(loadingOverlay);$("#updatingDiv").stop().css({'display':'block',opacity:0}).fadeTo(150,.9);}
					if(loadingOverlay=='hide'){$("#updatingDiv").stop().fadeOut(200);}
            }
                
            </script>
            <?php } ?>
        </div>
    </div>
    
	</td>
	<?php
	$body.=ob_get_clean();
}

if(strpos($_SERVER['PHP_SELF'],'_estore_txn_details.php')!==false && $_REQUEST['txnPrint'] && $_REQUEST['txnIDs']){ //RETURN REQUESTED TXN DETAILS HTML
	ob_start(); ?>
	<!DOCTYPE HTML>
	<html>
		<head>
			<title>Transaction Print</title>
			<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
			<link href="/_css/standard.css" rel="stylesheet" type="text/css" />
			<link href="/_css/shared_site.css" rel="stylesheet" type="text/css" />
			<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
			<script type="text/javascript" src="/_js/jquery-1.8.3.min.js"></script>
		</head>
		<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
            <div id="panelContentDiv">
                <!--<h2>TESTING print CONTENT for Txn IDs: <?php #print $_REQUEST['txnIDs']; ?></h2>-->
                <table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0">
                    <tr><td align="center" valign="top">
                    <?php 
						$txnIDs=explode(',',$_REQUEST['txnIDs']); $txnCt=0; $curPanel='_estore_transactions'; $orderID=0; $txnPrint=1;
						foreach($txnIDs as $txnID){ $orderID=$txnID; $txnCt++; $body="";
							if($txnCt>1){$body.='<div style="page-break-before:always;height:1px;">&nbsp;</div>';}
							$body.='
							<table id="contentTable" border="0" cellpadding="0" cellspacing="4" class="summaryTableWidth" style="width:100%;margin:0 auto;">
							<!--this first TD with the DIV forces the minimum width to take effect-->
							<tr>'; displaySetup(); $body.='</tr>';
							print '</table>';
							print $body;
						}
						?>
                    </td>
                    </tr>
                </table>
            </div>
		</body>
        <script type="text/javascript">
			window.onload=function(){
				//window.print();
				window.parent.frames['batchPrintIframe'].focus(); 
				window.parent.frames['batchPrintIframe'].print();
			}
		</script>
	</html>
	<!--window.parent.frames['pFormIframe'].focus(); 
	window.parent.frames['pFormIframe'].print();-->
	<?php $printHTML=ob_get_clean();
	print $printHTML; exit;
}

?>