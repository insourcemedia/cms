<?php
#$addHeaders=array("Connection: close","Cache-Control: no-store, no-cache, proxy-revalidate, must-revalidate","Expires: Mon, 26 Jul 1997 05:00:00 GMT","Pragma: no-cache");
#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

//reset variables
$httpsReq=1; $acctReq=$_SESSION['masterPrefs']['reqUserAccts']; $cryptPswd=accessData('encstr'); $preloadItems=array(); $addHTML=""; $alert=""; $estoreCheckoutPg=1;
$aNavTitle="Shop"; $aNavAction="/estore"; $pNavTitle="Checkout Complete"; 

ob_start(); ?>
<div id="checkoutContainerDiv">
	<?php if(!@$_REQUEST['mc_gross']&&!@$_REQUEST['pp']){require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-nav.php');} //include order nav if not a paypal order ?>
    <div id="checkoutContainerContent">
        <div id="checkoutContainerComplete"><?php
			//process according to checkout type
			if(@$_REQUEST['mc_gross']||@$_REQUEST['pp']){ //process here for paypal cart checkout systems (no onsite cart or order tracking)
				
				$addHTML.='<h2 class="shopComplete">Order Complete</h2>';
				$addHTML.='<p>'.nl2br(html_entity_decode($_SESSION['masterPrefs']['orderCompleteMsg'])).'</p>';
			
			}else{ //process here for onsite cart / order tracking checkout systems
				
				$qStr=explode("|",base64_decode(urldecode($_SERVER['QUERY_STRING'])));
				$txnOK=($qStr[0]=='success')?1:0; 
				$orderID=$txnOK?$qStr[1]:0;
				$pNavTitle="Checkout ".($txnOK?"Complete":"Error"); //update the page nav title depending on success
				
				//create basic order status message
				$addHTML.='<h2 class="'.($txnOK?'shopComplete':'shopAlert').'">Order '.($txnOK?"Complete":"Error")."</h2>";
				if($txnOK){
					$addHTML.='<p><span class="bold">Your Order ID is:&nbsp; <span class="shopComplete">'.$orderID.'</span></span>';
					//add receipt link if available
					if(accessData('txnReceiptPath')){$addHTML.='<br /><a href="'.accessData('txnReceiptPath').'?'.urlencode(base64_encode($orderID)).'" target="_blank">&#x00bb; Click here for a printable receipt</a>';}
					$addHTML.='</p>';	
					//currently possible item types: "physical","download","stream","donation" -> NOTE that we ONLY show these instructions or links when order pmtStatus is auth or sale
					#@$oRow=processDB('queryAssoc',("SELECT `items`,`pmtStatus`,`acctID` FROM `_estore_transactions` WHERE `orderID`='".$orderID."' LIMIT 1"));
					$oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `orderID`='".$orderID."' LIMIT 1");
					$oItems=unserialize($oRow['items'],['allowed_classes'=>false]); $itmTypes=array(); $mediaHTML=""; $fileHTML=""; $memHTML="";
					foreach($oItems as $oItem){ //first populate the $itmTypes array
						if(!in_array($oItem['itemType'],$itmTypes)){$itmTypes[]=$oItem['itemType'];}
					}
               //retrieve payment values for possible use below
					$costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
               $shipTotal=$costs['shipTotal']?number_format(($costs['shipTotal']+($costs['shipSalesTaxEmbed']?$costs['shipSalesTax']:0)),2,'.',''):0;
               $taxTotal=($costs['salesTax']+(!$costs['shipSalesTaxEmbed']?$costs['shipSalesTax']:0))>0?number_format(($costs['salesTax']+(!$costs['shipSalesTaxEmbed']?$costs['shipSalesTax']:0)),2,'.',''):0;
               $discountTotal=number_format(($costs['bulkDiscount']+$costs['promoDiscount']+$costs['autoPromoDiscount']),2,'.','');
               //setup title to represent any downloads or media streams in this order - 1/15/21 MAS LLC
					$fileWatermark=accessData('accountEstoreItemWatermark');
					$fileAcctTrack=accessData('accountEstoreItemAssoc')&&accessData('txnUserAccts')&&$oRow['acctID']?1:0;
					$filesOrStreams=(in_array('download',$itmTypes)?'downloadable files':'').(in_array('download',$itmTypes)&&in_array('stream',$itmTypes)?' and ':'').(in_array('stream',$itmTypes)?'video streams':'');
					$filesOrStreamsInAcct=$filesOrStreams&&$fileAcctTrack?1:0;
					#error_log('filesOrStreams: '.$filesOrStreams.', fileAcctTrack: '.$fileAcctTrack.', filesOrStreamsInAcct: '.$filesOrStreamsInAcct);
					//for completed payment orders, add additional instructions and/or links for certain types of orders - for downloadable items, streaming items, and/or items available in user accounts 
					if($oRow['pmtStatus']=='auth' || $oRow['pmtStatus']=='sale' || $oRow['pmtStatus']=='nocharge'){
						foreach($oItems as $oItemK => $oItem){ $dlHTML=""; 
							if(($oItem['itemType']=='stream' || $oItem['hasStream']) && (!accessData('accountFileAccessOnly') || !$oRow['acctID'])){ //only show stream link here if allowed
								#$sLnk=siteHostURL().'?'.urlencode(base64_encode('mpd|'.$oItem['id'].'|'.$oRow['id']));
								#$mediaHTML.=(!$mediaHTML?'<p class="bold">Media Streams:</p>':'').'<p><span class="bold">'.$oItem['title'].'</span><br />&bull; Media Link: <a href="'.$sLnk.'" target="_blank">'.$sLnk.'</a></p>';
								$mediaHTML.=(!$mediaHTML?'<p class="bold">Media Streams:</p>':'').'<p><span class="bold">'.$oItem['title'].'</span><ul>'.
                        prepOrderStreamLinks($oRow,$oItem,'<li>','</li>',0,'Click here to view').'</ul></p>'; //11-25-24 - SMEI - function in txn_functions.php
							}
							if(($oItem['itemType']=='download' || $oItem['hasFiles']) && (!accessData('accountFileAccessOnly') || !$oRow['acctID'])){ //only show download link here if allowed
								$fileHTML.=(!$fileHTML?'<p class="bold">File Downloads:</p>':'').'<p><span class="bold">'.$oItem['title'].'</span><ul>'.
							   prepOrderDownloadLinks($oRow,$oItem,'<li>','</li>',0,'Click here to download').'</ul></p>'; //8-28-21 - DBH - function in txn_functions.php
							}
							if($oItem['itemType']=='membership'){
                        $memTitle=accessData('accountMembershipTitleReceipt')?accessData('accountMembershipTitleReceipt'):accessData('accountMembershipTitle');
								//reload the user account, just to be sure that any updated membership data is available to the user (should happen during transaction processing, BUT for async paypal transactions, it may be missed)
								if($_SESSION['usract']['id']){sessionAcctSetup($_SESSION['usract']['id'],$_SESSION['usract']['pswd'],1,"");}
								## NOTE THESE MEMBERSHIP MESSAGES ARE ALSO FOUND IN THE TXN_FUNCTIONS.PHP RECEIPT GENERATION FUNCTION ##
								if(accessData('accountMembershipLoginPage')){
									$memHTML.='<p><a href="'.accessData('accountMembershipLoginPage').'">Click here to access your '.$memTitle.'</a></p>';
								}elseif($_SESSION['usract']['memActive']){
									$memTxt=accessData('accountMembershipInstructions',$_SESSION['usract'],1);
									$memHTML.='<p>'.($memTxt?$memTxt:'Your '.$memTitle.' is now active and available').'</p>';
								}elseif(!$_SESSION['usract']['memApproved']){
									$memHTML.='<p>Your '.$memTitle.' approval is pending.<br />We will notify you as soon as it is approved.</p>';
								}
							}
                     //10-16-26 DBH - add time to an existing membership if allowed and memTrial days has value in the current item
                     if($oItem['itemType']!='membership' && !empty($oItem['memTrial']) && !empty($_SESSION['usract']['memExpDate']) && !empty(accessData('accountMembershipFreeTrialDaysAddToExisting'))){#error_log('memTrial length: '.$oItem['memTrial']);
                        $newExpDate=strtotime("+ ".$oItem['memTrial']." days",(($_SESSION['usract']['memExpDate']??0)>time()?$_SESSION['usract']['memExpDate']:time())); 
                        processDB('query',"UPDATE `_usracts` SET `memExpDate`=".$newExpDate." WHERE `id`=".intval($_SESSION['usract']['id'])." LIMIT 1");
                        //if an ACTIVE (non-canceled) subscription exists for this user, update the nextDate
                        $autoRenew=strpos((accessData('accountMembershipRenewalType')??''),'auto')!==false?1:0;
                        if($autoRenew && accessData('pmtFreqLocalAutoTxn') && accessData('pmtFreqUseGatewayPmtData')){
                           if($sbRow=processDB('queryAssoc',"SELECT * FROM `_estore_subscriptions` WHERE `acctID`=".intval($_SESSION['usract']['id'])." AND `item` LIKE '%\"itemType\";s:10:\"membership\"%' AND `endDate`=0 ORDER BY `id` DESC LIMIT 1")){
                              processDB('query',"UPDATE `_estore_subscriptions` SET `nextDate`=".$newExpDate." WHERE `acctID`=".intval($_SESSION['usract']['id'])." AND `id`=".$sbRow['id']." LIMIT 1");
                           }
                        }
                        sessionAcctSetup('reload'); //reload the user account to track these updates
                     }
						}
                  //if any streams or downloads are available, and are ONLY accessible from the user account, and there is a user account associated with this order, then alert the user here
						if($filesOrStreamsInAcct){
							$fileHTML.='<p>Your '.$filesOrStreams.' are '.(accessData('accountFileAccessOnly')?'now':'also').' available in your user account.'.
							'<br /><a href="javascript:showPopDiv('."'ac','','acct','items'".');">Click here to access your items.</a></p>';
						}
                  //custom post processing added for SMEI - 5/16/20
						$customHTML=function_exists('estoreCompleteCustomProcess')?estoreCompleteCustomProcess($oRow):'';
						//if any extra item content was created, show that content here (download, stream or membership links, etc)
						#$itmHTML=$mediaHTML.$fileHTML.$memHTML.$customHTML;
						if($mediaHTML||$fileHTML){$addHTML.='<div class="shopPageSuccess" style="text-align:left;margin-bottom:1.1em;">'.$mediaHTML.$fileHTML.'</div>';}
						if($memHTML||$customHTML){$addHTML.='<div class="shopPageSuccess" style="text-align:left;margin-bottom:1.1em;">'.$memHTML.$customHTML.'</div>';}
						
					}
					//if the status is pending or is an echeck, show pending alert
					if($oRow['pmtStatus']=='echeck'){
						$addHTML.="<p><strong>*You paid for your purchase with an e-check</strong>.<br />E-checks typically take 3-5 business days to clear.<br />Once payment clears ".
						($filesOrStreamsInAcct?"your ".$filesOrStreams." will become available in your user account":"your order will be processed").".".
						"<br />If you believe the payment has cleared but your order has not been processed,<br />please contact us immediately and we will make the neccessary adjustments.</p>";
					}elseif($oRow['pmtStatus']=='pending'){
						$addHTML.="<p><strong>*Payment for your order is currently pending</strong>.<br />Once your payment clears ".
						($filesOrStreamsInAcct?"your ".$filesOrStreams." will become available in your user account":"your order will be processed").".".
						"<br />If you believe the payment has cleared but your order has not been processed,<br />please contact us immediately and we will make the neccessary adjustments.</p>";
					}
					//add NEW site independent Google Tracking code include - used by HODAG, DBH and NoseJammer as of 2-15-23
               if(accessData('estoreGoogleTracking')){
                  $gaRow=$oRow; $gaRow['items']=$oItems; $gaRow['costs']=$costs; $gaRow=array_merge($gaRow,array('shipTotal'=>$shipTotal,'taxTotal'=>$taxTotal,'discountTotal'=>$discountTotal));
                  $addHTML.=gaDataLayerUpdate('complete',$gaRow);
               }
               //setup javascript object to hold various order data for possible tracking code usage - IS THIS STILL USED ANYWHERE?
               $addHTML.='
               <script type="text/javascript">
                  var newOrderObj=new Object({"items":{}});
                  newOrderObj.orderID="'.$orderID.'";
                  newOrderObj.taxTotal="'.$taxTotal.'";
                  newOrderObj.shipTotal="'.$shipTotal.'";
                  newOrderObj.discountTotal="'.$discountTotal.'";
                  newOrderObj.promoCode="'.$oRow['promoCode'].($oRow['autoPromoCode']?($oRow['promoCode']?' - ':'').$oRow['autoPromoCode']:'').'";'."\n";
                  foreach($oItems as $oItmKey => $oItem){ 
                     $addHTML.='newOrderObj.items["'.$oItmKey.'"]={itemNum:"'.($oItem['itmOptNum']?$oItem['itmOptNum']:$oItem['itemNum']).'",itemQty:"'.$oItem['qty'].'",itemTotal:"'.$oItem['itemTotal'].'"};'."\n";
                  }
                  $addHTML.='
               </script>';
               //include pick up instructions if needed
               if($costs['shipPickup'] && $_SESSION['masterPrefs']['pickupAlertMsg']){
                  $addHTML.='<p class="shopCompletePickupMsg">'.html_entity_decode(nl2br($_SESSION['masterPrefs']['pickupAlertMsg'])).'</p>';
               }
				}
				//if there are any additional details to report, print those here, then unset transResMsg variable - USING A <div> tag here because HTML tags may be included in the transResMsg content
				if(@$_SESSION['transResMsg']){$addHTML.='<p class="'.($txnOK?'shopComplete':'shopAlert').'">'.(accessData('liveServer')?str_replace('http:','https:',$_SESSION['transResMsg']):$_SESSION['transResMsg']).'</p>';} 
				unset($_SESSION['transResMsg']);
				//add estore pref text if available
				if(!empty($_SESSION['masterPrefs']['order'.($txnOK?"Complete":"Error")."Msg"])){$addHTML.='<p>'.nl2br(html_entity_decode($_SESSION['masterPrefs']['order'.($txnOK?"Complete":"Error")."Msg"])).'</p>';}
				//add a link back to the order review screen if checkout failed, or a link to the order receipt
				if($txnOK){
               //6-22-25 DBH - if this site sells memberships, and a membership was NOT just purchased, and a membership promo is available, and user has never been a member, show promo
               if(accessData('accountMemberships') && empty($oItems['itemMembership']) && !empty($_SESSION['masterPrefs']['orderMemOffer']) && empty($_SESSION['usract']['memExpired']) && empty($_SESSION['usract']['memExpDate']) && empty($_SESSION['usract']['memEndMonthTime'])){
                  $addHTML.='<div class="shopCompleteMemOffer">'.nl2br(html_entity_decode($_SESSION['masterPrefs']['orderMemOffer'])).'</div>';
               }
					//only add the contact link if the word 'contact' is not already found in the generated message (contact may be specified already in custom checkout completion text)
					if(strpos($addHTML,'contact')===false && @clientData("mailTo_storeAlerts")){
						$addHTML.='<p>Please contact <a href="mailto:'.clientData("mailTo_storeAlerts").'">'.clientData("mailTo_storeAlerts").'</a> with any questions.</p>';
					}
					//include any custom transaction complete code from the admin if available
					if(@$contentBlocks['store-checkout-complete']['text']){$addHTML.=$contentBlocks['store-checkout-complete']['text'];}
				}else{
					$addHTML.='<p><a href="/estore-'.(accessData('checkoutType')=='pp'?'cart':'review').'">&#x00ab; Return to Order Review Screen</a></p>';
				}
				print $addHTML;
			} ?>
        </div>
    </div>
</div>

<?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-autoscroll.php'); ?>

<?php
//FINAL HTML OUTPUT
$pData['actionContent'].=ob_get_clean();
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
?>