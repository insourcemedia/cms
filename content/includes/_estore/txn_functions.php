<?php
#require_once(($_SERVER['DOCUMENT_ROOT']?$_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/':'').'cc_validate.php'); //include credit card validation script
$txnFuncPath=dirname(__FILE__).'/';
require_once($txnFuncPath.'cc_validate.php'); //cc_validate.php should reside in the same directory
#accessData('setupPrefs','master'); //make sure master site prefs are available - done in _setup.php now

//THIS FUNCTION IS CURRENTLY NOT USED AS THE ONLY ADMIN CALLS WILL BE TO CONVERT AN AUTHORIZE INTO A SALE
/*//function to populate reqVars array with order data from a saved order
function prepExistingOrderPmtVals($orderID=0){
	global $reqVars; $reqVars=array(); $cryptPswd=accessData('encstr');
	//retreive order data
	$oRes=processDB('query',"SELECT * FROM `_estore_transactions` WHERE `orderID`='".$orderID."' LIMIT 1");
	if(processDB('rowCt',$oRes)>0){
		$oRow=processDB('assoc',$oRes);
		//pmt data
		$reqVars['orderTotal']=$oRow['pmtTotal'];
		$reqVars['pmtCurrency']=@$oRow['pmtCurrency'];
		#$reqVars['pmtFrequency']=@$oRow['pmtFrequency'];
		#$reqVars['pmtFreqEnd']=@$oRow['pmtFreqEnd'];
		//billing data
		$reqVars['address']=$_SESSION['cart']['billing']['address'];
		$reqVars['city']=$_SESSION['cart']['billing']['city'];
		$reqVars['state']=$_SESSION['cart']['billing']['state'];
		$reqVars['country']=$_SESSION['cart']['billing']['country'];
		$reqVars['zip']=$_SESSION['cart']['billing']['zip'];
		//prep available payment data
	}
}*/

//10-10-22 MOORE - if an amazon pay error was thrown, create admin alert for troubleshooting
function amzFailAlert($errMsg="",$errStep=""){ error_log('amzpay error: '.$errMsg.', step: '.$errStep.', orderID: '.$_SESSION['cart']['orderID']);
	$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Amazon Pay Process Error - ".date("n/j/y g:ia");
	$GLOBALS['Message']="Amazon Pay failed during the ".$errStep." checkout step.\n\n----------------------\n\n".
	"Error Message: \n\n".$errMsg."\n\n----------------------\n\nAmz Session Values:\n\n";ob_start();print_r($_SESSION['amz']);$GLOBALS['Message'].=ob_get_clean();
	$GLOBALS['Message'].="\n\n----------------------\n\nCart Session Values:\n\n";ob_start();print_r($_SESSION['cart']);$GLOBALS['Message'].=ob_get_clean();
	$GLOBALS['Message'].="\n\n----------------------\n\nUser IP: ".$_SERVER['REMOTE_ADDR'];
	$GLOBALS['Message'].="\n\n----------------------\n\nUser Agent:\n\n".$_SERVER['HTTP_USER_AGENT'];
	$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
}

function txnFailAlert($pmtArgs=array()){
   global $reqVars;
   if(empty($reqVars) && !empty($_SESSION['cart'])){$reqVars=$_SESSION['cart'];}
   $GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - ".$pmtArgs['method']." Payment Gateway Error - ".date("n/j/y g:ia");
   $GLOBALS['Message']="The ".$_SERVER['HTTP_HOST']." payment gateway has just failed to processes a transaction request.\nThe following error was returned by the gateway:\n\n----------------------\n\n".
   strip_tags(str_replace("<br />","\n",$pmtArgs['alert']));
   $GLOBALS['Message'].="\n\n----------------------\nProcessing Action: ".$pmtArgs['action'];
   if($pmtArgs['method']=='cc'){
      $GLOBALS['Message'].="\n----------------------\nCard Type: ".$reqVars['ccType'];
      if($reqVars['ccNum']){$GLOBALS['Message'].="\nLast 4 Digits: ".substr($reqVars['ccNum'],-4,4);}
      if($reqVars['ccName']){$GLOBALS['Message'].="\nName On Card: ".$reqVars['ccName'];}
   }
   if($reqVars['firstName']){$GLOBALS['Message'].="\n----------------------\nCustomer Name: ".$reqVars['firstName'].' '.$reqVars['lastName'];}
   if($reqVars['phone']){$GLOBALS['Message'].="\n----------------------\nCustomer Phone: ".$reqVars['phone'];}
   if($reqVars['email']){$GLOBALS['Message'].="\n----------------------\nCustomer Email: ".$reqVars['email'];}
   if($pmtArgs['acctID']){$GLOBALS['Message'].="\n----------------------\nCustomer Account ID: ".$pmtArgs['acctID'];}
   $GLOBALS['Message'].="\n----------------------\nCustomer IP: ".$_SERVER['REMOTE_ADDR'];
   $GLOBALS['Message'].="\n----------------------\nAmount: $".$reqVars['orderTotal'];
   $GLOBALS['Message'].="\n----------------------\nPmt Path: ".$pmtArgs['path'];
   $GLOBALS['Message'].="\n----------------------\nPmt Method: ".$pmtArgs['method'];
   $GLOBALS['Message'].="\n----------------------\nPmt Status: ".$pmtArgs['status'];
   $GLOBALS['Message'].="\n----------------------\nOrder ID: ".$pmtArgs['orderID'];
   $GLOBALS['Message'].="\n----------------------\nTxn ID: ".$pmtArgs['txnID'];
   if($reqVars['items'] && is_array($reqVars['items'])){
      $GLOBALS['Message'].="\n----------------------\nItems:\n ";
      foreach($reqVars['items'] as $k => $v){
         $aTitle=str_replace("\n"," ",str_replace("\r","",strip_tags($v['title']))); if(!$aTitle){$aTitle='Item';}
         #$aDesc=substr(str_replace("\n"," ",str_replace("\r","",strip_tags($v['description']))),0,254); 
         $GLOBALS['Message'].="\n".($v['qty']?'Qty '.$v['qty'].': ':'').($v['itemNum']?$v['itemNum'].' - ':'').$aTitle/*.($aDesc?"\n\n".$aDesc:"")*/."\n";
      }
   }
   $mailRes=sendEmail("errorFormPmt",accessData('liveServer')?0:1);
}

//function to process a payment via whatever payment gateway API is in use with the current site
function gatewayPmtProcess($pmtPath,$pmtMethod,$pmtStatus="",$orderID="",$txnID="",$custID="",$gwAction="",$uActID="",$args=array()){
	global $reqVars; $processRes=array(); $reorderItems=array();
	$gatewayProcessScript=accessData('gatewayProcessScript',$pmtMethod,$pmtPath); #error_log('gatewayProcessScript: '.$gatewayProcessScript.', pmtMethod: '.$pmtMethod.', pmtPath: '.$pmtPath);
   if(empty($gatewayProcessScript)){
		$processRes=array('error','Error: payment gateway not found.',0);
   }else{
      $pmtFreqWholeOrder=accessData('pmtFreqWholeOrder')??0; //7-3-24 TLI CA - set convenience variable here for possible updating and use below
		//if pmtPath==cart, move all of the needed variables from the cart session into the reqVars array
      if(stripos($pmtPath,'cart')!==false){moveCartPmtToReqVars($pmtPath,$gwAction);}else{$pmtFreqWholeOrder=1;}//7-3-24 TLI CA - if this is NOT a cart situation, ALWAYS allow whole order recurring payment setup if applicable below
		//if reqVars email has been provided,make sure it is trimmed and all lowercase
		if($reqVars['email']){$reqVars['email']=strtolower(trim($reqVars['email']));} 
		//setup account ID local variable (this is also set again in the recordTransaction function below)
		$acctID=intval($uActID?$uActID:($_SESSION['usract']['id']?$_SESSION['usract']['id']:0)); #error_log('acctID: '.$acctID);
		//if a user is logged in locally, use their record ID as the gateway customer ID, otherwise generate a random customer ID for one-off account creation (no local account ID available)
		$custID=$custID?$custID:($acctID?'UID-'.$acctID:($reqVars['email']?$reqVars['email'].' ('.createID(4).')':createID(14))); #error_log('custID='.$custID);
		//a transaction account is required if gatewayUserAccts is set AND there is an open user account OR a payment frequency value (recurring payments may require a user account, depending on gateway)
		$custAcctReq=accessData('gatewayUserAccts') && ($acctID || $reqVars['pmtFrequency'])?1:0;
		//setup the default gateway process action if not provided
		$gwAction=$gwAction?$gwAction:'pmtProcess'; 
		//setup orderID if not provided
		$orderID=$orderID?$orderID:createIncID();
		//setup default pmtStatus if not provided
		$pmtStatus=$pmtStatus?$pmtStatus:(@$_SESSION['masterPrefs']['pmtProcessType']?$_SESSION['masterPrefs']['pmtProcessType']:(@$reqVars['pmtStatus']?$reqVars['pmtStatus']:'sale'));
		//change gwAction to begin recurring payment if a new payment process is requested (no txnID) and there is a payment frequency defined AND recurring payments are NOT using onsite saved payment data OR local autoTxn control, AND whole order recurring in use
		if($gwAction=='pmtProcess' && !$txnID && $reqVars['pmtFrequency'] && !accessData('pmtFreqUseOnsitePmtData') && !accessData('pmtFreqLocalAutoTxn') && $pmtFreqWholeOrder){$gwAction='beginRecurPmt';}
      #error_log('in gatewayPmtProcess, pmtPath: '.$pmtPath.', pmtMethod: '.$pmtMethod.', pmtStatus: '.$pmtStatus.', orderID: '.$orderID.', txnID: '.$txnID.', custID: '.$custID.', gwAction: '.$gwAction.', uActID: '.$uActID);
		//9-28-21 check the queryTxnFailTable function, which will kill the script if txn failures from the current IP address or email address exceed the specified or default number
		if(!accessData('gatewayLocalTest')&&$gwAction=='pmtProcess'&&!$txnID){queryTxnFailTable('check',$reqVars['email'],$orderID,$reqVars['orderTotal']);}
      //3-10-23 DBH (anet) - subscription items setup  DO THIS FIRST - reorderItems is set by items with a pmtFreq value, meaning they are SINGLE ITEM subscriptions within an order (vs whole order recurring)
      //if pmtFreqUseGatewayPmtData is true, recurring payments are made using the gateway, either by subscription or by using saved customer payment data on the gateway
      if($gwAction=='pmtProcess' && $reqVars['reorderItems'] && accessData('pmtFreqUseGatewayPmtData')){ #error_log('reorderItems, continue');
         foreach($reqVars['items'] as $itmKey => $oItem){ #errorLogArray($oItem);
            if($oItem['pmtFreq'] && $oItem['pmtFreq']!='na' && ($oItem['autoReorder'] || $oItem['autoRenew'])){
               //setup subscription item values for gateway processing and subscription database table 
               $reorderItems[$itmKey]=array(); $itmVars=$oItem;
               $itmVars['title']=$itmVars['title'].($itmVars['itmOpt']&&!empty($itmVars['optsTitle'])?' - '.strip_tags($itmVars['optsTitle']).': '.$itmVars['itmOpt']:'');#.($itmVars['qty']>1?' (Qty '.$itmVars['qty'].')':'');
               $itmVars['itemTotal']=$itmVars['pmtDelay']&&$itmVars['pmtDelayAmt']?$itmVars['pmtDelayAmt']:$itmVars['itemTotal']; //both pmtDelayAmt and itemTotal will reflect item quantity
               $itmVars['orderTotal']=$itmVars['itemTotal']; ## NOTE: if allowing promo usage on gateway managed subscriptions, how to get the discounted price for use here? ##
               $itmVars['reorderTotal']=$oItem['itemType']=='membership'?$itmVars['price']:$itmVars['orderTotal']; //11-17-23 DBH - make sure membership reorder total is set at full price - SHOULD THIS BE FOR ALL REORDER ITEMS?
               $reqVars['itmVars']=$itmVars;
               //subscription is controlled locally using gateway payment data - DBH
               if(accessData('pmtFreqLocalAutoTxn')/*&&accessData('gatewayUserPmtData')*/){ //shouldnt need to check gatewayUserPmtData value here since pmtFreqUseGatewayPmtData is true above
                  if($_SESSION['usract']['gatewayUID'] && $_SESSION['usract']['gatewayPID']){//if gatewayUID and gatewayPID already exists for this user skip this step
                     $processRes=array('success','','');
                  }else{//if a gateway payment ID is not yet created for this user, set it up here
                     if(accessData('gatewayLocalTest')){$processRes=array('success','','UTEST123|PTEST321');}
                     else{
                        $gwAction='createActPmt'; require(dirname(__FILE__).'/../../..'.$gatewayProcessScript);
                        if($processRes[0]!='success' && $processRes[1]=='existingUID'){ #error_log('duplicate exists, ID: '.$processRes[2]); //ANET ALERT - duplicate account exists, so use returned account ID to look up account
                           $_SESSION['usract']['gatewayUID']=$processRes[2]; require(dirname(__FILE__).'/../../..'.$gatewayProcessScript);
                        }
                     } //$processRes will be generated 
                     //save the newly generated PID and UID if successful - clear returned ID values ($processRes[2]="";) so they aren't saved as a txnID in _estore_subscriptions
                     if($processRes[0]=='success'){ 
                        $gIDs=explode('|',$processRes[2]); $processRes[2]=""; $_SESSION['usract']['gatewayUID']=$gIDs[0]; $_SESSION['usract']['gatewayPID']=$gIDs[1]; $cID=$reqVars['ccCVV']?encryptData(accessData('encstr'),$reqVars['ccCVV']):'';
                        processDB('query',"UPDATE `_usracts` SET `gatewayUID`='".escapeString($gIDs[0])."',`gatewayPID`='".escapeString($gIDs[1])."',`gatewayCID`='".escapeString($cID)."' WHERE `id`='".$acctID."' LIMIT 1");
                     }
                  }
               }else{ //setup a fully gateway based subscription
                  if(accessData('gatewayLocalTest')){$processRes=array('success','','TEST-SUBSCRPTN');}
                  else{$gwAction='beginRecurPmt'; require(dirname(__FILE__).'/../../..'.$gatewayProcessScript);} //$processRes will be generated 
               }
               if($processRes[0]!='success'){break;} //if subscription setup was NOT successful, set error here to return below 
               else{ //if successful this far, add this subscription to the database for use in user accounts for subscription management
                  $addSubscription=1;
                  $addTime=$itmVars['pmtDelay']?array(($itmVars['pmtDelay']/86400),"days"):pmtFreqDecode($itmVars['pmtFreq']); 
                  $nextDate=strtotime("+".$addTime[0]." ".$addTime[1],strtotime('today'));
                  //11-20-23 - additional procesing for memberships
                  if($oItem['itemType']=='membership'){ #error_log('membership subscription record setup');
                     //make sure the renewal date begins AFTER any member time left in the user account if memExpDate exists and is greater than today
                     if($_SESSION['usract']['memExpDate'] && $_SESSION['usract']['memExpDate']>strtotime('today')){ 
                        $nextDate=strtotime("+".$addTime[0]." ".$addTime[1],strtotime('- 1 day',$_SESSION['usract']['memExpDate']));
                     }
                     //if this is a membership, check for existing subscription to UPDATE rather than entering a NEW subscription - even if canceled, RESTART THIS RECORD but leave original startDate and orderID intact
                     if($sbRow=processDB('queryAssoc',"SELECT * FROM `_estore_subscriptions` WHERE `acctID`=".$acctID." AND `item` LIKE '%\"itemType\";s:10:\"membership\"%' ORDER BY `id` DESC LIMIT 1")){#AND `endDate`='0' 
                        if(processDB('query',"UPDATE `_estore_subscriptions` SET `endDate`=0,`nextDate`=".$nextDate." WHERE `acctID`=".$acctID." AND `id`=".$sbRow['id']." LIMIT 1")){
                           $addSubscription=0; //updated existing subscription, so DO NOT add a new subscription below
                        }
                     }
                  }
                  if($addSubscription){ #error_log('add subscription');
                     //setup query
                     $subQ="INSERT INTO `_estore_subscriptions` (`id`,`acctID`,`orderID`,`txnID`,`txnGateway`,`title`,`item`,`pmtTotal`,`pmtType`,`pmtFreq`,`startDate`,`nextDate`,`endDate`,`trialEndDate`,`tStamp`)".
                     " VALUES('0','".$acctID."','".escapeString($orderID)."','".escapeString($processRes[2])."','".escapeString($reqVars['txnGateway']?$reqVars['txnGateway']:accessData('processorName'))."','".
                     escapeString($itmVars['title'])."','".escapeString(serialize($itmVars))."','".escapeString($itmVars['reorderTotal'])."','".
                     ($itmVars['autoRenew']?'renewal':'reorder')."','".escapeString($itmVars['pmtFreq'])."','".time()."','".$nextDate."','0','".($itmVars['pmtDelay']?$nextDate:'0')."','".time()."')"; #error_log($subQ);
                     if(!$subRes=processDB('query',$subQ)){$processRes=array('error','Error: unable to record subscription transaction',0);break;} //exit the foreach loop with an error if table update failed
                     else{$reorderItems[$itmKey]=array('tblID'=>processDB('insertID'),'txnID'=>$processRes[2]);}//record this new subscription in the reorderItems array for possible use below if any transaction process fails
                  } 
               }
            }
         }
         $gwAction='pmtProcess'; //reset gwAction in case its been changed during account or subscription setup
      }
      #error_log('processRes1: ');errorLogArray($processRes);

      //next process main transaction
      if(!$processRes||$processRes[0]=='success'){ 
         if(!accessData('gatewayLocalTest') && ($gwAction!='pmtProcess'||$reqVars['orderTotal']>0)){ //if some order total value, send to gateway - expecting a successful gateway transaction to generate a $processRes array like: array('success','',transactionID);
            require(dirname(__FILE__).'/../../..'.$gatewayProcessScript); //content/includes/_estore/txn_functions.php - 3 levels up to site root
         }else{
            $processRes=array('success','',accessData('gatewayLocalTest')&&$reqVars['orderTotal']>0?createIncID("TEST-TXN",16,0,1):'');
            //if the order total is zero and we're dealing with a live cart order, change the payment type value to nocharge and set success
            if($reqVars['orderTotal']<=0 && stripos($pmtPath,'cart')!==false){$_SESSION[$pmtPath]['pmtMethod']=$_SESSION[$pmtPath]['pmtStatus']='nocharge';}
         }
      }
      #error_log('processRes2: ');errorLogArray($processRes);error_log('reorderItems: ');errorLogArray($reorderItems);

      //if any of the above processes failed, make sure to cancel and clear any subscriptions that were created (if subscriptions failed, main txn would not have executed)
      if($processRes && $processRes[0]!='success' && count($reorderItems)>0){ #error_log('clear subscriptions');
         foreach($reorderItems as $rK => $rV){#error_log('clear subscription ID '.intval($rV['tblID']));
            if($rV['tblID']){processDB('query',"DELETE FROM `_estore_subscriptions` WHERE `id`='".intval($rV['tblID'])."' LIMIT 1");}
            if($rV['txnID']){ //if a transaction ID was recorded, this is a gateway subscription, so cancel it here - NOTE WE IGNORE THE processRes returned here to preserve the current error for display
               $processResSave=$processRes; $gwAction='cancelRecurPmt'; $txnID=$rV['txnID']; require(dirname(__FILE__).'/../../..'.$gatewayProcessScript);
               if($processRes[0]!='success'){$processResSave[1].='; '.$processRes[1];} $processRes=$processResSave;
            }
         }
      }

      //if everything was successful to here, and one of the ordered items was a membership, and we have a membership specific email list available, add this user
      if($processRes && $processRes[0]=='success' && count($reorderItems)>0 && array_key_exists('itemMembership',$reorderItems) && accessData('accountsSubscriptionsOffsite') && $_SESSION['masterPrefs'][accessData('accountsSubscriptionsOffsite').'MemListID']){
         //subscriptionPostProcess($action="",$uEmail="",$uFirstName="",$uLastName="",$subscription="newsletter",$offsiteListID="")
         $offsiteListID=decryptData(accessData('encstr'),$_SESSION['masterPrefs'][accessData('accountsSubscriptionsOffsite').'MemListID']);
         subscriptionPostProcess("subscribe",decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']),$_SESSION['usract']['firstName'],$_SESSION['usract']['lastName'],"memberlist",$offsiteListID);
      }

      //if no processRes has been set, assume an error has occurred
      if(!$processRes){$processRes=array('error','Error: unable to process '.($pmtPath=='account'?'account update':'payment').'.',0);}
		//if the transaction failed, send an alert to the site admin
		if($processRes[0]!='success'){
			if($pmtMethod!='cc'||substr($reqVars['ccNum'],0,4)!='4111'){ //10-5-22 - DONT trigger a failure alert or database update if a test card is being used (4111 visa)
				if($gwAction=='pmtProcess'&&!$txnID){queryTxnFailTable($processRes[1],$reqVars['email'],$orderID,$reqVars['orderTotal']);} //9-28-21 - add this failed transaction to the _txn_failure table to prevent runaway bad transactions
				$pmtArgs=array('alert'=>$processRes[1],'action'=>$gwAction,'method'=>$pmtMethod,'acctID'=>$acctID,'path'=>$pmtPath,'status'=>$pmtStatus,'orderID'=>$orderID,'txnID'=>$txnID);
            txnFailAlert($pmtArgs);
			}
		}elseif(accessData('gatewayLocalTest')){ //5-28-24 if transaction succeeded and is a text transaction - SEND AN ADDITIONAL ALERT to admin, JUST in case this is a MISTAKE on a live site
         $GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - TEST TXN COMPLETED - ".date("n/j/y g:ia");
         $GLOBALS['Message']="The ".$_SERVER['HTTP_HOST']." website has just processed a TEST transaction.";
         $GLOBALS['Message'].="\n----------------------\nCustomer IP: ".$_SERVER['REMOTE_ADDR'];
         $GLOBALS['Message'].="\n----------------------\nAmount: $".$reqVars['orderTotal'];
         $GLOBALS['Message'].="\n----------------------\nPmt Path: ".$pmtPath;
         $GLOBALS['Message'].="\n----------------------\nPmt Method: ".$pmtMethod;
         $GLOBALS['Message'].="\n----------------------\nPmt Status: ".$pmtStatus;
         $GLOBALS['Message'].="\n----------------------\nOrder ID: ".$orderID;
         $GLOBALS['Message'].="\n----------------------\nTxn ID: ".$txnID;
         $mailRes=sendEmail("errorFormPmt",accessData('liveServer')?0:1);
      }
	}
	return $processRes;
}

function pmtFreqDecode($pmtFreq="",$reverse=0){ //used by cms interface scripts
   //set array for frequency code length and unit values
   $freqCodes=array("Monthly"=>array('1','months'),"Quarterly"=>array('4','months'),"Yearly"=>array('12','months'),"Annual"=>array('12','months')); 
   //set default values
   $freqLength=0; $freqUnit='days'; 
   if(intval($pmtFreq)>0){ //if the pmtFreq value is an integer, assume it is a number of days
      $freqLength=intval($pmtFreq);
      $freqUnit='days';
   }elseif($freqCodes[ucfirst($pmtFreq)]){ //if pmtFreq is found in the freqCodes array, use values from that array
      $freqLength=$freqCodes[ucfirst($pmtFreq)][0];
      $freqUnit=$freqCodes[ucfirst($pmtFreq)][1];
   }else{ //if pmtFreq is neither an integer or a freqCodes keyword, attempt to parse it out here
      $fBits=explode(' ',$pmtFreq);
      if($fKey=array_search('Week',$fBits)){$freqLength=intval($fBits[$fKey-1])*7; $freqUnit='days';}
      if($fKey=array_search('Weeks',$fBits)){$freqLength=intval($fBits[$fKey-1])*7; $freqUnit='days';}
      if($fKey=array_search('Month',$fBits)){$freqLength=intval($fBits[$fKey-1]); $freqUnit='months';}
      if($fKey=array_search('Months',$fBits)){$freqLength=intval($fBits[$fKey-1]); $freqUnit='months';}
      if($fKey=array_search('Year',$fBits)){$freqLength=intval($fBits[$fKey-1])*12; $freqUnit='months';}
      if($fKey=array_search('Years',$fBits)){$freqLength=intval($fBits[$fKey-1])*12; $freqUnit='months';}
   }
   return array($freqLength,$freqUnit);
}


function pmtFreqTitles($itm=array()){
   $rTtl=""; $freqOpts=array();
   $aOpts=explode("\n",trim($_SESSION['masterPrefs']['reorderIntervals']));
   foreach($aOpts as $aOp){ 
      $aOp=explode('=',$aOp); 
      if(!$itm){$freqOpts[trim($aOp[1]).'_']=trim($aOp[0]);}
      elseif($itm['pmtFreq']==trim($aOp[1])){$rTtl=trim($aOp[0]);break;}
   }
   if(!$itm){return $freqOpts;}
   elseif(!$rTtl){$rTtl=intval($itm['pmtFreq'])>0?' Every '.$itm['pmtFreq'].' ':$itm['pmtFreq'];}
   return ($itm['pmtType']!='renewal'?(stripos($_SESSION['masterPrefs']['reorderCartNote'],'AutoShip')!==false?'AutoShip':'Reorder').' ':'').$rTtl.($itm['pmtType']=='renewal'?' Renewal':'');
}

//function to move certain payment values into the reqVars array for standardized processing 
function moveCartPmtToReqVars($pmtPath,$gwAction=""){
	global $reqVars; $cryptPswd=accessData('encstr'); $cCart=$pmtPath=='aCart'?'aCart':'cart'; $isAdmin=$pmtPath=='aCart'?1:0;
   if($gwAction=='pmtProcessAuto'){$reqVars=array();} //3-9-25 DBH - make sure to completely clear the reqVars array when processing auto transactions, as there may be more than one   
	#error_log('moving vars, cart='.$cCart);
	//pmt data
	$reqVars['orderTotal']=$_SESSION[$cCart]['orderTotal'];
	$reqVars['subTotal']=$_SESSION[$cCart]['subTotal'];
	$reqVars['discountTotal']=$_SESSION[$cCart]['discountTotal'];
	$reqVars['salesTax']=$_SESSION[$cCart]['salesTax'];
	$reqVars['salesTaxRate']=$_SESSION[$cCart]['salesTaxRate'];
	$reqVars['shipTotal']=number_format($_SESSION[$cCart]['shipTotal'],2,'.','');
	$reqVars['shipSalesTax']=$_SESSION[$cCart]['shipSalesTax'];
	$reqVars['pmtCurrency']=$_SESSION[$cCart]['pmtCurrency'];
	$reqVars['pmtFreqType']=$_SESSION[$cCart]['pmtFreqType'];
	$reqVars['pmtFrequency']=$_SESSION[$cCart]['pmtFrequency'];
	$reqVars['pmtFreqEnd']=$_SESSION[$cCart]['pmtFreqEnd'];
	$reqVars['autoTxn']=$_SESSION[$cCart]['autoTxn'];
	$reqVars['reorderItems']=$_SESSION[$cCart]['reorderItems'];
   //3-27-23 DBH move gateway user account and payment data to reqVars
   $reqVars['gatewayUID']=$_SESSION[$cCart]['gatewayUID'];
   $reqVars['gatewayPID']=$_SESSION[$cCart]['gatewayPID'];
   $reqVars['gatewayCID']=$_SESSION[$cCart]['gatewayCID']; //this will be decrypted when needed in gateway script
	//setup any purchase order data
	$reqVars['pmtPoNum']=$_SESSION[$cCart]['po']['num'];
	$reqVars['pmtPoDoc']=$_SESSION[$cCart]['po']['doc'];
	//dont attempt to move payment information if pmtDetails is already holding some kind of payment info
	if(!$_SESSION[$cCart]['pmtDetails']){
		//cc data
		$reqVars['ccType']=$isAdmin?$GLOBALS['db__ccType']:decryptData($cryptPswd,$_SESSION[$cCart]['cc']['ccType']);
		$reqVars['ccName']=$isAdmin?$GLOBALS['db__ccName']:decryptData($cryptPswd,$_SESSION[$cCart]['cc']['ccName']);
		$reqVars['ccNum']=$isAdmin?$GLOBALS['db__ccNum']:decryptData($cryptPswd,$_SESSION[$cCart]['cc']['ccNum']);
		$reqVars['ccExpM']=$isAdmin?$GLOBALS['db__ccExpM']:decryptData($cryptPswd,$_SESSION[$cCart]['cc']['ccExpM']);
		$reqVars['ccExpY']=$isAdmin?$GLOBALS['db__ccExpY']:decryptData($cryptPswd,$_SESSION[$cCart]['cc']['ccExpY']);
		$reqVars['ccCVV']=$isAdmin?$GLOBALS['db__ccCVV']:decryptData($cryptPswd,$_SESSION[$cCart]['cc']['ccCVV']);
		//eft data
		$reqVars['eftAccount']=$isAdmin?$GLOBALS['db__eftAccount']:decryptData($cryptPswd,$_SESSION[$cCart]['eft']['eftAccount']);
		$reqVars['eftRouting']=$isAdmin?$GLOBALS['db__eftRouting']:decryptData($cryptPswd,$_SESSION[$cCart]['eft']['eftRouting']);
	}
	//billing & order data
	$reqVars['address']=str_replace("\r\n",", ",$_SESSION[$cCart]['billing']['address']??"");
	$reqVars['city']=$_SESSION[$cCart]['billing']['city']??"";
	$reqVars['state']=$_SESSION[$cCart]['billing']['state']??"";
	$reqVars['country']=$_SESSION[$cCart]['billing']['country']??"";
	$reqVars['zip']=$_SESSION[$cCart]['billing']['zip']??"";
	$reqVars['comments']=$_SESSION[$cCart]['billing']['comments']??"";
	#$reqVars['textAlerts']=$_SESSION[$cCart]['billing']['textAlerts'];
	//shipping if available
	$reqVars['ship_firstName']=$_SESSION[$cCart]['shipping']['firstName']??"";
	$reqVars['ship_lastName']=$_SESSION[$cCart]['shipping']['lastName']??"";
	$reqVars['ship_address']=str_replace("\r\n",", ",$_SESSION[$cCart]['shipping']['address']??"");
	$reqVars['ship_city']=$_SESSION[$cCart]['shipping']['city']??"";
	$reqVars['ship_state']=$_SESSION[$cCart]['shipping']['state']??"";
	$reqVars['ship_country']=$_SESSION[$cCart]['shipping']['country']??"";
	$reqVars['ship_zip']=$_SESSION[$cCart]['shipping']['zip']??"";
	if(!empty($_SESSION[$cCart]['shipping']['comments'])){$reqVars['comments']=($reqVars['comments']?$reqVars['comments'].", ":"").$_SESSION[$cCart]['shipping']['comments'];}
	//add user information if available
	if($isAdmin){
		$reqVars['firstName']=$GLOBALS['db__firstName'];
		$reqVars['lastName']=$GLOBALS['db__lastName'];
		$reqVars['email']=decryptData(accessData('encstr'),$GLOBALS['db__eAdd']);
		$reqVars['acctID']=$GLOBALS['acctID'];
	}else{
		$uVars=array('firstName','lastName','email');
		foreach($uVars as $uVar){
			$uActVar=$uVar=='email'?'eAdd':$uVar;
			if($cCart!='aCart' && $_SESSION['usract'][$uActVar]){$reqVars[$uVar]=$_SESSION['usract'][$uActVar];}
			elseif($_SESSION[$cCart][$uVar]){$reqVars[$uVar]=$_SESSION[$cCart][$uVar];}
			elseif($_SESSION[$cCart]['billing'][$uVar]){$reqVars[$uVar]=$_SESSION[$cCart]['billing'][$uVar];}
			elseif($_SESSION[$cCart]['shipping'][$uVar]){$reqVars[$uVar]=$_SESSION[$cCart]['shipping'][$uVar];}
			else{$reqVars[$uVar]="";}
			if($uVar=='email' && $reqVars[$uVar]!=""){$reqVars[$uVar]=decryptData(accessData('encstr'),$reqVars[$uVar]);}
		}
		#if($cCart!='aCart' && $_SESSION['usract']['eAdd']){$email=$_SESSION['usract']['eAdd'];}
		#elseif($_SESSION[$cCart]['email']){$email=$_SESSION[$cCart]['email'];}
		#elseif($_SESSION[$cCart]['billing']['email']){$email=$_SESSION[$cCart]['billing']['email'];}
		#elseif($_SESSION[$cCart]['shipping']['email']){$email=$_SESSION[$cCart]['shipping']['email'];}
		#else{$email="";}
		#$reqVars['email']=decryptData(accessData('encstr'),$email);
		$reqVars['fax']=$_SESSION['usract']['fax']?$_SESSION['usract']['fax']:($_SESSION[$cCart]['billing']['fax']?$_SESSION[$cCart]['billing']['fax']:'');
		$reqVars['phone']=$_SESSION['usract']['phone']?$_SESSION['usract']['phone']:($_SESSION[$cCart]['billing']['phone']?$_SESSION[$cCart]['billing']['phone']:'');
		$reqVars['company']=$_SESSION['usract']['company']?$_SESSION['usract']['company']:($_SESSION[$cCart]['company']?$_SESSION[$cCart]['company']:"");
		$reqVars['taxID']=$_SESSION['usract']['taxID']?$_SESSION['usract']['taxID']:($_SESSION[$cCart]['taxID']?$_SESSION[$cCart]['taxID']:"");
		$reqVars['acctID']=$_SESSION['usract']['id']?$_SESSION['usract']['id']:($_SESSION[$cCart]['acctID']?$_SESSION[$cCart]['acctID']:0);
	}
	$reqVars['userIP']=$_SERVER['REMOTE_ADDR'];
	//additional item and cost details
	$reqVars['items']=$_SESSION[$cCart]['items'];
	$reqVars['shipping']=$_SESSION[$cCart]['shipping'];
	$reqVars['promo_code']=$_SESSION[$cCart]['promoCode']['code'];
	$reqVars['promo_discount']=$_SESSION[$cCart]['promoCode']['value'];
	$reqVars['auto_promo_code']=$_SESSION[$cCart]['autoPromo']['code'];
	$reqVars['auto_promo_discount']=$_SESSION[$cCart]['autoPromo']['value'];
	$reqVars['promo_notes']=$_SESSION['cart']['promoCode']['notes']&&$_SESSION['cart']['promoCode']['showNotes']?$_SESSION['cart']['promoCode']['notes']:'';
	if($reqVars['auto_promo_code']){$reqVars['promo_notes'].=$_SESSION['cart']['autoPromo']['notes']&&$_SESSION['cart']['autoPromo']['showNotes']?($reqVars['promo_notes']?", ":"").escapeString($_SESSION['cart']['autoPromo']['notes']):"";}
	$reqVars['orderPrefs']=$_SESSION[$cCart]['orderPrefs']; //6-7-22 MOORE for text message alerts
}

//function to prep payment inputs from the form builder for use by payment processing functions below
function formBuilderPrepPmt($pmtCkID,$pmtMethod,$formTitle,$fsvEmail,$fsvName){
	global $reqVars; 
	//payment values
	$reqVars['orderTotal']=$reqVars[$pmtCkID.'_amt'];
	if($pmtMethod=='cc'){
		$reqVars['ccType']=$reqVars[$pmtCkID.'_type'];
		$reqVars['ccName']=$reqVars[$pmtCkID.'_name'];
		$reqVars['ccNum']=$reqVars[$pmtCkID.'_num'];
		$reqVars['ccExpM']=$reqVars[$pmtCkID.'_expM'];
		$reqVars['ccExpY']=$reqVars[$pmtCkID.'_expY'];
		$reqVars['ccCVV']=@$reqVars[$pmtCkID.'_cvv'];
	}
	//prep user identity values if available
	if($fsvEmail){$reqVars['email']=$fsvEmail;}
	if($fsvName){$reqVars['name']=$fsvName; $nm=explode(' ',$fsvName); $reqVars['lastName']=count($nm)>1?array_pop($nm):''; $reqVars['firstName']=implode(' ',$nm);}
	//billing data
	$reqVars['address']=$reqVars[$pmtCkID.'_address'];
	$reqVars['zip']=$reqVars[$pmtCkID.'_zip'];
	$reqVars['billing']=array('firstName'=>$reqVars['firstName'],'lastName'=>$reqVars['lastName'],'email'=>$reqVars['email'],'address'=>$reqVars['address'],'zip'=>$reqVars['zip']);
	//include memo info indicating what this payment was for, using the title of the form
	$reqVars['comments']=date("n-j-y g:ia",time()).' pmt for '.trim(convertFromHTML($formTitle));
	$reqVars['items']=array('item'=>array('id'=>0,'noShip'=>1,'qty'=>1,'itemType'=>'formPmt','itemTotal'=>$reqVars['orderTotal'],'title'=>trim(convertFromHTML($formTitle))));
}

//function to check for all required credit card input data
function validateCC($pmtPath="",$ckAddress=0,$ckCVV=0,$ckAmount=0){
	global $reqVars; $cCart=$pmtPath=='aCart'?'aCart':'cart'; $isAdmin=$pmtPath=='aCart'?1:0;
	//if pmtPath==cart, move all of the needed variables from the cart into the reqVars array
	if($pmtPath=='cart'||$pmtPath=='aCart'){moveCartPmtToReqVars($pmtPath);}
	//skip all payment checks if pre-packaged pmtDetails are already available in the cart
	if(!$_SESSION[$cCart]['pmtDetails']){
		/*error_log('ccType='.$reqVars['ccType']);
		error_log('ccName='.$reqVars['ccName']);
		error_log('ccNum='.$reqVars['ccNum']);
		error_log('ccExpM='.$reqVars['ccExpM']);
		error_log('ccExpY='.$reqVars['ccExpY']);
		error_log('ccCVV='.$reqVars['ccCVV']);
		error_log('address='.$reqVars['address']);
		error_log('zip='.$reqVars['zip']);*/
		//if any essential information is missing, return an error
		if((!$reqVars['ccType'] || !$reqVars['ccName'] || !$reqVars['ccNum'] || !$reqVars['ccExpM'] || !$reqVars['ccExpY']) || ($ckCVV==1 && !$reqVars['ccCVV'])){ 
			return array('error','Please complete all of the credit card payment fields.',0);
		}elseif($ckAddress==1 && (!$reqVars['address'] || !$reqVars['zip'])){
			return array('error','Please enter a billing address and zip code.',0);
		}elseif($ckAmount==1 && !$reqVars['orderTotal']){
			return array('error','The payment total is not above zero.',0);
		}
		//check card expiration
		$ccExp=strtotime($reqVars['ccExpY']."-".$reqVars['ccExpM']."-01");
		if($ccExp<time()){return array('error',"It appears your credit card has expired.<br />Please update your credit card information.",0);}
		//validate the credit card data - if error, return code for bad credit card data.
		$ccErrNum=0; $ccErrText="";
		if(!checkCreditCard(trim($reqVars['ccNum']), $reqVars['ccType'], $ccErrNum, $ccErrText)){return array('error','Your credit card number is invalid. Please try again.',0);}
	}
	//if all is well, return success
	return array('success','',0);
}

//check for duplicate transactions, based on current payment key value - helps prevent double payments
function uniqueTransCheck($oID="",$pmtType="",$removeExisting=0){
	//if any existing duplicate should be automatically removed, do any removal first
	//NOTE THAT WE DO NOT REMOVE ANY ORDERS THAT HAVE AN EXTERNAL TRANSACTION ID ATTACHED - WHICH MEANS THIS ORDER WAS ALREADY PROCESSED OFFSITE
	if($removeExisting){
		$rmRes=processDB('query',"UPDATE `_estore_transactions` SET `deleted`='1',`orderID`='".$oID."-1CKRM',`tStamp`=".time()." WHERE `orderID`='".$oID."' AND (`txnID`='' OR `txnID`='0')");
		if(processDB('affectedRows')>0){
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - order deletion alert - 1CKRM";
			$GLOBALS['Message']="An order has just been marked as deleted in the ".$_SERVER['HTTP_HOST']." txn_functions.php script uniqueTransCheck() function.  Order #".$oID;
			$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
		}
	}
	//ALWAYS REMOVE any abandoned PayPal transactions where the pmtStatus=unconfirmed (needed if user goes to paypal, then returns and attempts to pay with a credit card)
	$rmRes=processDB('query',"UPDATE `_estore_transactions` SET `deleted`='1',`orderID`='".$oID."-2CKRM',`tStamp`=".time()." WHERE `orderID`='".$oID."' AND `pmtMethod`='pp' AND `pmtStatus`='unconfirmed' AND (`txnID`='' OR `txnID`='0')");
	if(processDB('affectedRows')>0){
		$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - order deletion alert - 2CKRM";
		$GLOBALS['Message']="An order has just been marked as deleted in the ".$_SERVER['HTTP_HOST']." txn_functions.php script uniqueTransCheck() function.  Order #".$oID;
		$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
	}
	//next check for duplicate transactions
	$ckRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE `orderID`='".$oID."' LIMIT 1");
	if(processDB('rowCt',$ckRes)>0){
		$storeEm=explode(',',clientData("mailTo_storeAlerts"),2);$storeEm=trim($storeEm[0]);
		$msg='It appears this '.($pmtType?$pmtType:'payment').' has already been processed.';
		$msg.='<br />If you believe this is an error, please contact <a href="mailto:'.$storeEm.'">'.$storeEm.'</a>.';
		return array('error',$msg,0);
	}else{
		return array('success','',0); 
	}
}

//function to record transaction in local database
function recordTransaction($txnID=0,$oID="",$pmtMethod="",$pmtType="",$pmtPath="",$pmtStatus=""){
	global $reqVars; 
	$cCart=$pmtPath=='form'?'noCart':($pmtPath=='aCart'?'aCart':'cart'); 
	$isAdmin=$pmtPath=='aCart'?1:0;
	$isForm=$pmtPath=='form'?1:0;
	$orderTotal=isset($_SESSION[$cCart]['orderTotal'])?$_SESSION[$cCart]['orderTotal']:(isset($reqVars['orderTotal'])?$reqVars['orderTotal']:0);
   
	//check to see if a credit card donation was placed, and verify the card information if needed - ONLY if a transaction ID was NOT supplied (indicating that the Credit Card has already been transacted)
	if($pmtMethod=='cc' && !$txnID){
		$processRes=validateCC($pmtPath,0,0,0);
		if($processRes[0]!='success'){return $processRes;}
	}
	
	//prepare values based on payment path and payment type
	$form=$pmtPath=='form'?1:0; //set a variable to indicate NOT to check for cart data
	switch($pmtPath){
		case 'cart':
		case 'aCart':
		case 'page':
		case 'form':
			$autoTxn=$_SESSION[$cCart]['autoTxn']?1:0;
			$autoID=$_SESSION[$cCart]['autoID'];
			$acctID=intval($_SESSION['usract']['id']?$_SESSION['usract']['id']:($_SESSION[$cCart]['acctID']?$_SESSION[$cCart]['acctID']:0));
			$orderID=escapeString($oID?$oID:$_SESSION[$cCart]['orderID']);
			$txnID=escapeString($txnID?$txnID:($_SESSION[$cCart]['txnID']?$_SESSION[$cCart]['txnID']:""));
			$taxID=escapeString($_SESSION['usract']['taxID']?$_SESSION['usract']['taxID']:($_SESSION[$cCart]['taxID']?$_SESSION[$cCart]['taxID']:""));
			$company=escapeString($_SESSION['usract']['company']?$_SESSION['usract']['company']:($_SESSION[$cCart]['company']?$_SESSION[$cCart]['company']:""));
			//setup first & last name and email for this order - use account name if available, next check for billing email, lastly shipping email
			$uVars=array('firstName','lastName','email');
			foreach($uVars as $uVar){
				$uActVar=$uVar=='email'?'eAdd':$uVar;
				if($_SESSION['usract'][$uActVar]){$uVars[$uVar]=escapeString($_SESSION['usract'][$uActVar]);}
				elseif($isForm){$uVars[$uVar]=escapeString($reqVars[$uVar]);}
				elseif($_SESSION[$cCart][$uVar]){$uVars[$uVar]=escapeString($_SESSION[$cCart][$uVar]);}
				elseif($_SESSION[$cCart]['billing'][$uVar]){$uVars[$uVar]=escapeString($_SESSION[$cCart]['billing'][$uVar]);}
				elseif($_SESSION[$cCart]['shipping'][$uVar]){$uVars[$uVar]=escapeString($_SESSION[$cCart]['shipping'][$uVar]);}
			}
			//if the eAdd value is available in the usract session data, it trumps any email value found above for use as the order email reference
			#if(@$_SESSION['usract']['eAdd']){$uVars['email']=escapeString($_SESSION['usract']['eAdd']);}
			$howFoundUs=escapeString(@$_SESSION[$cCart]['howFoundUs']=='_other'?@$_SESSION[$cCart]['howFoundUsOther']:@$_SESSION[$cCart]['howFoundUs']);
			#$shipOrder=$_SESSION[$cCart]['shipOrder']?1:0;
			//ONLY mark an order as shippable if there is a shipping selection OR a shipping cost
			$shipOrder=$_SESSION[$cCart]['shipOrder'] && ($_SESSION[$cCart]['shipSelect'] || $_SESSION[$cCart]['shipTotal']>0)?1:0;
			$shipping=escapeString(serialize($_SESSION[$cCart]['shipping']?$_SESSION[$cCart]['shipping']:array()));
			//add fax number to billing if available from user account and NOT currently in billing data
			if(@$_SESSION['usract']['fax'] && $_SESSION[$cCart]['billing'] && !$_SESSION[$cCart]['billing']['fax']){$_SESSION[$cCart]['billing']['fax']=$_SESSION['usract']['fax'];}
			$billing=escapeString(serialize($_SESSION[$cCart]['billing']?$_SESSION[$cCart]['billing']:($reqVars['billing']?$reqVars['billing']:array())));
			$items=escapeString(serialize($_SESSION[$cCart]['items']?$_SESSION[$cCart]['items']:($reqVars['items']?$reqVars['items']:array())));
			$costs=escapeString(serialize(array(
				'cartTotal'=>$_SESSION[$cCart]['cartTotal']?$_SESSION[$cCart]['cartTotal']:0,
				'promoDiscount'=>$_SESSION[$cCart]['promoCode']['value']?$_SESSION[$cCart]['promoCode']['value']:0,
				'autoPromoDiscount'=>$_SESSION[$cCart]['autoPromo']['value']?$_SESSION[$cCart]['autoPromo']['value']:0,
				'bulkDiscount'=>$_SESSION[$cCart]['bulkDiscount']['value']?$_SESSION[$cCart]['bulkDiscount']['value']:0,
				#'bulkDiscPerc'=>$_SESSION[$cCart]['bulkDiscount']['perc']?$_SESSION[$cCart]['bulkDiscount']['perc']:0,
				'subTotal'=>$_SESSION[$cCart]['subTotal']?$_SESSION[$cCart]['subTotal']:0,
				'shipSelect'=>$_SESSION[$cCart]['shipSelect']?$_SESSION[$cCart]['shipSelect']:'',
				'shipTotal'=>$_SESSION[$cCart]['shipTotal']?number_format($_SESSION[$cCart]['shipTotal'],2,'.',''):0,
				'shipPickup'=>$_SESSION[$cCart]['shipPickup']?$_SESSION[$cCart]['shipPickup']:0,
				'salesTax'=>$_SESSION[$cCart]['salesTax']?$_SESSION[$cCart]['salesTax']:0,
				'salesTaxRate'=>$_SESSION[$cCart]['salesTaxRate']?number_format($_SESSION[$cCart]['salesTaxRate'],4,'.',''):0,
				'salesTaxState'=>$_SESSION[$cCart]['salesTaxState'],
				'salesTaxZip'=>$_SESSION[$cCart]['salesTaxZip'],
				'salesTaxBreakdown'=>$_SESSION[$cCart]['salesTaxBreakdown']?$_SESSION[$cCart]['salesTaxBreakdown']:array(),
				'shipSalesTax'=>$_SESSION[$cCart]['shipSalesTax']?$_SESSION[$cCart]['shipSalesTax']:0,
				'shipSalesTaxEmbed'=>$_SESSION['masterPrefs']['shipSalesTaxEmbed']=='yes'?1:0,
				#'shipSurcharge'=>$_SESSION[$cCart]['shipSurcharge']?$_SESSION[$cCart]['shipSurcharge']:0,
				'orderTotal'=>$orderTotal
			)));
			//only keep item specific bulk discount info - no need to save all the calculation data
			$bulkDiscount=escapeString(serialize(!$_SESSION[$cCart]['bulkDiscount']['promoBlocked']&&$_SESSION[$cCart]['bulkDiscount']['items']?$_SESSION[$cCart]['bulkDiscount']['items']:array()));
			//ALWAYS add the promo or auto promo code because it may be for some free item that doesn't affect the order or shipping value
			#$bulkCodes=$_SESSION[$cCart]['bulkDiscount']?escapeString(implode('|',$_SESSION[$cCart]['bulkDiscount']['codes'])):"";
			$promoCode=$_SESSION[$cCart]['promoCode']?escapeString($_SESSION[$cCart]['promoCode']['code']):""; 
			$autoPromoCode=$_SESSION[$cCart]['autoPromo']?escapeString($_SESSION[$cCart]['autoPromo']['code']):"";
			$promoNotes=$_SESSION[$cCart]['promoCode']['notes']&&$_SESSION[$cCart]['promoCode']['showNotes']?escapeString($_SESSION[$cCart]['promoCode']['notes']):"";
			if($autoPromoCode){$promoNotes.=$_SESSION[$cCart]['autoPromo']['notes']&&$_SESSION[$cCart]['autoPromo']['showNotes']?($promoNotes?", ":"").escapeString($_SESSION[$cCart]['autoPromo']['notes']):"";}
			$pmtCurrency=escapeString($_SESSION[$cCart]['pmtCurrency']?$_SESSION[$cCart]['pmtCurrency']:"USD");
			$pmtTotal=escapeString($orderTotal); 
			$pmtMethod=escapeString($_SESSION[$cCart]['pmtMethod']?$_SESSION[$cCart]['pmtMethod']:$pmtMethod);
			$pmtType=escapeString($_SESSION[$cCart]['pmtType']?$_SESSION[$cCart]['pmtType']:$pmtType);
			$pmtPath=escapeString($_SESSION[$cCart]['pmtPath']?$_SESSION[$cCart]['pmtPath']:$pmtPath);
			$pmtStatus=escapeString($_SESSION[$cCart]['pmtStatus']?$_SESSION[$cCart]['pmtStatus']:$pmtStatus);
			$pmtPoNum=escapeString($_SESSION[$cCart]['po']['num']?$_SESSION[$cCart]['po']['num']:($_SESSION[$cCart]['pmtPoNum']?$_SESSION[$cCart]['pmtPoNum']:$pmtPoNum));
			$pmtPoDoc=escapeString($_SESSION[$cCart]['po']['doc']?$_SESSION[$cCart]['po']['doc']:($_SESSION[$cCart]['pmtPoDoc']?$_SESSION[$cCart]['pmtPoDoc']:$pmtPoDoc));
			//for now, we only process a single payment frequency option per cart - use the cart orderTotal as the recurring amount.  Eventually needs to be configured per item for multi-item cart scenarios.
			$pmtFreqType=$_SESSION[$cCart]['pmtFreqType']?$_SESSION[$cCart]['pmtFreqType']:''; 
			$pmtFrequency=$_SESSION[$cCart]['pmtFrequency']?$_SESSION[$cCart]['pmtFrequency']:''; 
			$pmtWithdrawal=$_SESSION[$cCart]['pmtWithdrawal']?$_SESSION[$cCart]['pmtWithdrawal']:''; 
			$pmtFreqEnd=$_SESSION[$cCart]['pmtFreqEnd']?$_SESSION[$cCart]['pmtFreqEnd']:0;
			$txnGateway=escapeString($_SESSION[$cCart]['txnGateway']?$_SESSION[$cCart]['txnGateway']:($txnID?accessData('processorName'):(strpos('pp ppxpress',$pmtMethod)!==false?'paypal':'')));
			$orderPrefs=$_SESSION[$cCart]['orderPrefs']?escapeString(serialize($_SESSION[$cCart]['orderPrefs'])):''; //6-7-22 MOORE for text message alerts
		break;
		default:
			//if no pmtPath was found, return error
			return array('error','Unable to process payment. Payment path not found.',0);
		break;
	}
	
	//reset pmtDetails variable - UNLESS pmtDetails data was provided in the cart session, in which case we use that data without modification
	$pmtDetails="";
	if($_SESSION[$cCart]['pmtDetails']){
		$pmtDetails=$_SESSION[$cCart]['pmtDetails'];
	//prep sensitive payment data - ONLY save this data if $txnID doesn't exists (payment hasn't been processed), an SSL public key is available, and admin setup has indicated this is permissible
	}elseif(!$txnID && accessData('saveOrderPmtData') && accessData('sslPubKeyCheck')){
		if($pmtPath=='cart'||$pmtPath=='aCart'){moveCartPmtToReqVars($pmtPath);} //if pmtPath==cart, move all of the needed variables from the cart into the reqVars array
		$pmtDetails=prepPmtDetails($pmtMethod);
	//even if cc payment was processed via gateway, STILL save the credit card type and last 4 cc digits for reference - NOT SSL encoded
	}elseif($pmtMethod=='cc' && $reqVars['ccType']){
		#$pmtDetails=escapeString(serialize(array('Card Type'=>sslEncode($reqVars['ccType']))));
		$pmtDetails=escapeString(serialize(array('Card Type'=>$reqVars['ccType'],'Last 4|sym'=>encryptData(accessData('encstr'),substr($reqVars['ccNum'],-4,4)))));
	}
	
	//insert into the orders database
	$qString="INSERT INTO `_estore_transactions` (`id`,`autoTxn`,`autoID`,`acctID`,`orderID`,`txnID`,`txnGateway`,`taxID`,`company`,`firstName`,`lastName`,`eAdd`,";
	$qString.="`howFoundUs`,`shipping`,`billing`,`items`,`costs`,`bulkDiscount`,`promoCode`,`autoPromoCode`,`promoNotes`,";
	$qString.="`pmtCurrency`,`pmtTotal`,`pmtDetails`,`pmtMethod`,`pmtType`,`pmtPath`,`pmtStatus`,`pmtPoNum`,`pmtPoDoc`,`pmtFreqType`,`pmtFrequency`,`pmtWithdrawal`,`pmtFreqEnd`,";
	$qString.="`shipOrder`,`shipCarrier`,`shipTracking`,`submitDate`,`processDate`,`shipDate`,`alertDate`,`deleted`,`userIP`,`tStamp`".
	(accessData('txnRecordUserAgent')?",`userAgent`":""). //10-5-22 - record the browser user agent data - MOORE - potentially useful for troubleshooting
	($_SESSION[$cCart]['altShipItem']?",`altShipItems`":""). //only include altShip column if altShip is being used - older stores may not have this column
	($_SESSION['openEventCollection']?",`colCode`,`evtCode`,`usrCode`":""). //CUSTOM CODE TRACKING ADDED FOR SMEI
   ($orderPrefs?",`orderPrefs`":"").") "; //6-7-22 - only include $orderPrefs column if it has value - older stores may not have this column
   //add values
	$qString.="VALUES('0','".$autoTxn."','".$autoID."','".$acctID."','".$orderID."','".$txnID."','".$txnGateway."','".$taxID."','".$company."','".$uVars['firstName']."','".$uVars['lastName']."','".$uVars['email']."','";
	$qString.=$howFoundUs."','".$shipping."','".$billing."','".$items."','".$costs."','".$bulkDiscount."','".$promoCode."','".$autoPromoCode."','".$promoNotes."','";
	$qString.=$pmtCurrency."','".$pmtTotal."','".$pmtDetails."','".$pmtMethod."','".$pmtType."','".$pmtPath."','".$pmtStatus."','".$pmtPoNum."','".$pmtPoDoc."','".$pmtFreqType."','".$pmtFrequency."','".$pmtWithdrawal."','".$pmtFreqEnd."','";
	//auto set the processDate value if there is no charge OR if the transaction was finalized.  Auto set the shipDate value if this is a donation.  Only include altShipItem column value if it is used
	$qString.=$shipOrder."','','','".time()."','".(($pmtStatus=='sale'||$pmtStatus=='nocharge')?time():'0')."','".(!$shipOrder?time():'0')."','0','0','".escapeString($_SERVER['REMOTE_ADDR'])."','".time()."'".
	(accessData('txnRecordUserAgent')?",'".escapeString($_SERVER['HTTP_USER_AGENT'])."'":""). //10-5-22 - record the browser user agent data - MOORE - potentially useful for troubleshooting
	($_SESSION[$cCart]['altShipItem']?",'1'":"").
	($_SESSION['openEventCollection']?",'".escapeString($_SESSION['openEventCollection']['colCode'])."','".escapeString($_SESSION['openEventCollection']['evtCode'])."','".escapeString($_SESSION['openEventCollection']['usrCode'])."'":""). //CUSTOM CODE TRACKING ADDED FOR SMEI
   ($orderPrefs?",'".$orderPrefs."'":"").")";
	if($_SESSION['openEventCollection']){unset($_SESSION['openEventCollection']);} //CUSTOM CODE TRACKING ADDED FOR SMEI - remove openEventCollection from session
	#error_log($qString);
	//send temp admin alert to check orders update process
	#mail('insourcemedia@gmail.com','record new transaction - '.date("n/j/y g:ia",time()),"Query: ".$qString);
	#error_log('record new transaction - '.date("n/j/y g:ia",time())."\nQuery: ".$qString);
	
	$oRes=processDB('query',$qString);
	//process here if the database update wasnt successful for some reason
	if(!$oRes){
		$storeEm=explode(',',clientData("mailTo_storeAlerts"),2);$storeEm=trim($storeEm[0]);
		//if no live transaction has taken place, just alert the user that recording the order was unsuccessful
		if(!$txnID){
			return array('error','Error: Sorry, we were unable to process your '.$pmtType.'.  Please try again later, or contact <a href="mailto:'.$storeEm.'">'.$storeEm.'</a>.',0);
		}else{
			//if the transaction was processed offsite (txnID has value), shoot an alert message to the admin that there is a credit card auth made, but no corresponding database entry
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - ".ucfirst($pmtType)." Error: Immediate Attention Required - ".date("n/j/y g:ia");
			$GLOBALS['Sender']=clientData("mailFrom_def");
			$GLOBALS['Recipient']=clientData("mailTo_storeAlerts").','.clientData("mailTo_error");
			$GLOBALS['Message']="An ".$pmtType." has just been charged, but then failed to update the ".$pmtType." transactions database. ";
			$GLOBALS['Message'].="You will need to void this transaction in your gateway terminal, or contact the customer and manually process the purchase via the website admin.\n\n";
			$GLOBALS['Message'].=ucfirst($pmtType)." number: ".$orderID.($txnID?("\nGateway Transaction ID: ".$txnID):'')."\nCustomer Email Address: ".decryptData(accessData('encstr'),$uVars['email']);
			$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
			//return the fail alert for the user
			$msg='Error: Sorry! Your '.$pmtType.' payment was processed, but we were unable to update the '.$pmtType.' database.<br />';
			$msg.='The site administrator has been notified. Please contact us at '.$storeEm.' for assistance.<br />Reference '.$pmtType.': '.$orderID.($txnID?(' and Transaction ID: '.$txnID):'').'.';	
			return array('error',$msg,$txnID);
		}
	}else{
		return array('success','',processDB('insertID')); #return array('success','',0); 
	}
}

function prepPmtDetails($pmtMethod="",$dbPrep=1){
	global $reqVars; $mEnc='|enc';
	if(!accessData('sslPubKeyCheck')){return false;} //available ssl public key is required for this to work
	switch($pmtMethod){ //prep the payment variables based on the current payment method
		case 'pc': $pmtDetails=array('Pmt'=>'Paper Check via Mail'); break;
		case 'cc': $pmtDetails=array('Card Type'=>$reqVars['ccType'],'Card Name'.$mEnc=>$reqVars['ccName'],'Card Number'.$mEnc=>$reqVars['ccNum'],'Exp Date'.$mEnc=>$reqVars['ccExpM'].'/'.$reqVars['ccExpY']); break;
		case 'eft': $pmtDetails=array('Account #'.$mEnc=>$reqVars['eftAccount'],'Routing #'.$mEnc=>$reqVars['eftRouting']); break;
		default: return ""; break; //if no payment method match was found, immediately return an empty string
	}
	foreach($pmtDetails as $curTitle=>$curData){$pmtDetails[$curTitle]=strpos($curTitle,$mEnc)!==false?sslEncode($curData):$curData;} //SSL encrypt each requested piece of payment data (encrypting the entire array may fail)
	return $dbPrep?escapeString(serialize($pmtDetails)):$pmtDetails; //serialize and return the payment array for database insertion
}

//process items array to reduce individual item inventory
function reduceInventory($oItems=array(),$process='onsite',$processRes=array('success','',0),$cCart='cart'){
	if($_SESSION['masterPrefs']['trackInventory']){
		switch($process){
			case 'onsite': //process onsite-checkout based inventory reduction	
				foreach($oItems as $oItem){
					#ob_start(); print_r($oItem); $tmp=ob_get_clean(); error_log('oItem: '.$tmp);
					//if the current item does not have an id, it is not a store item that can be deincremented
					if(@$oItem['id']){reduceInventoryItem($oItem['id'],"id",$oItem['itmOpt'],$oItem['qty'],$cCart);}
				}
			break;
			//NOTE that for paypal transactions that have been processed via paypal express or the paypal API, there will be no itemNum values returned via the paypal IPN call, so this step will be effectively ignored
			//in those cases, any inventory reduction will have been done during the regular checkout process
			case 'ppPDT': //PROCESS FOR EITHER IPN OR PDT CALL - this function will ONLY be called the first time paypal returns transaction status as "Completed" (see paypal PDT IPN script for details)
			case 'ppIPN': //process paypal IPN based inventory reduction
				for($i=1;$i<100;$i++){
					//looking for item_number[x] values - if found, then we retrieve the corresponding quantity[x] value and de-increment the inventory accordingly
					if(!array_key_exists('item_number'.$i,$oItems)){ 
						return array('success','',0); //since the returned item number keys will always increment by one, then once we don't find a value, there are no more to be found so exit the function here
					}else{
						//an item number was found, so find the corresponding quantity value and update the database
						$itemCol=$_SESSION['masterPrefs']['itemNums']?'itemNum':'id'; //paypal item_number will either be an item record ID OR user entered item number
						$itemID=$oItems['item_number'.$i];
						$reduceQty=intval($oItems['quantity'.$i]);
						//add the item sub-option value if available (ex, item size, etc) - NOTE both the option_name and option_selection may be available, but we're only concerned with option_selection
						@$itemOpt=$oItems['option_selection1_'.$i];
						reduceInventoryItem($itemID,$itemCol,$itemOpt,$reduceQty,$cCart);
					}
				}
			break;
		}
	}
	return $processRes;
}

//function to reduce individual estore item inventory
function reduceInventoryItem($itemID=0,$itemCol='id',$itemOpt='',$reduceQty=0,$cCart='cart'){
	//continue only if we are tracking inventory for this estore
	if($_SESSION['masterPrefs']['trackInventory']){
      $invCol=$_SESSION['masterPrefs']['canadaSeparateInventory'] && @$_SESSION[$cCart]['shipping']['country']=='Canada'?'invCanada':'inventory'; //10-6-23 HODAG - reduce Canada inventory if required
		if($sRow=processDB('queryAssoc',"SELECT `id`,`itemType`,`itemNum`,`title`,`optsTitle`,`".$invCol."`,`invType`,`invArray`,`inventoryAlert` FROM `_estore_items` WHERE `".$itemCol."`='".$itemID."' LIMIT 1")){ 
			//reduce inventory only if this is a physical or donation item
			if(!$sRow['itemType'] || $sRow['itemType']=='estoreItem' || $sRow['itemType']=='physical' || $sRow['itemType']=='donation' || ($sRow['itemType']=='multi_type' && !$sRow['noPhysical'])){
				$reduceQty=intval($reduceQty); $invTotal=intval($sRow[$invCol]); $itemOpts=array();
				//if this is a sub option of the current item, first de-increment that sub-option
				if($itemOpt && $sRow['invArray']){
					$itemOpts=unserialize($sRow['invArray'],['allowed_classes'=>false]);
					if($itemOpts[$itemOpt]){//if a matching item sub option was found, reduce its inventory and also the overall inventory
						$itemOpts[$itemOpt][$invCol]-=$reduceQty;
						//allow this particular item's inventory to go negative, but dont reduce the overall inventory by more than the total available for this item
						if($itemOpts[$itemOpt][$invCol]<0){$reduceQty+=$itemOpts[$itemOpt][$invCol];} //this will reduce the $reduceQty value by the amount that the current item is in the negative
						//reduce the alternate inventory as well if being tracked - DONT allow this to go negative.  This value is NOT used in calculating overall inventory - setup to track Zubaz Kitted inventory
						if($_SESSION['masterPrefs']['trackAltInventory'] && $itemOpts[$itemOpt]['invAlt']){
							$itemOpts[$itemOpt]['invAlt']-=$reduceQty; if($itemOpts[$itemOpt]['invAlt']<0){$itemOpts[$itemOpt]['invAlt']=0;}
						}
					}
					//now cycle through all $itemOpts inventories and update the invTotal value with the highest item inventory available ## 9/7/18 ##
					$invMax=0;
					foreach($itemOpts as $ckOpt){
						if($ckOpt[$invCol]>$invMax){$invMax=$ckOpt[$invCol];}
					}
					$invTotal=$invMax;
				}else{
					//reduce the overall inventory ONLY IF this is not a sub opt item ## 9/7/18 ##
					$invTotal-=$reduceQty; //if($invTotal<0){$invTotal=0;} //also ALLOW the inventory to go negative
				}
				#error_log("UPDATE `_estore_items` SET `inventory`='".$invTotal."'".($itemOpts?",`invArray`='".serialize($itemOpts)."'":"")." WHERE `".$itemCol."`='".$itemID."' LIMIT 1");
				$sRes2=processDB('query',"UPDATE `_estore_items` SET `".$invCol."`='".$invTotal."'".($itemOpts?",`invArray`='".serialize($itemOpts)."'":"")." WHERE `".$itemCol."`='".$itemID."' LIMIT 1"); 
				
				//send an inventory alert to store admin if the current item or item subopt inventory is below the alert threshold or out altogether
				$alertItemInv=$itemOpt&&$itemOpts[$itemOpt]?$itemOpts[$itemOpt][$invCol]:$invTotal;
				$alertItemOptNum=$_SESSION['masterPrefs']['itemNums']&&$_SESSION['masterPrefs']['itemMultiOptionsNums']&&$itemOpt&&$itemOpts[$itemOpt]['itemNum']?$itemOpts[$itemOpt]['itemNum']:'';
				$alertItemNum=$_SESSION['masterPrefs']['itemNums']?($alertItemOptNum?$alertItemOptNum.($sRow['itemNum']?' (parent: '.$sRow['itemNum'].')':''):$sRow['itemNum']):'';
				$lowAlertLevel=$_SESSION['masterPrefs']['inventoryAlertGlobal']?intval($_SESSION['masterPrefs']['inventoryAlertGlobal']):($sRow['inventoryAlert']?intval($sRow['inventoryAlert']):0);
				$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($sRow['inventoryHideLevel']?intval($sRow['inventoryHideLevel']):0);
				$outOfStock=$alertItemInv<=$outOfStockLevel?1:0;
				if($alertItemInv<=$lowAlertLevel){
					//also send an email alert to the site admin
					$GLOBALS['Sender']=clientData("mailFrom_def");
					$GLOBALS['Recipient']=clientData("mailTo_storeAlerts"); 
               if($_SESSION['masterPrefs']['canadaSeparateProcessing']&&$invCol=='invCanada'){$GLOBALS['Recipient'].=','.clientData("mailTo_storeAlertsCanada");} //10-8-23 HODAG
					$GLOBALS['Subject']=html_entity_decode(($_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle']),ENT_COMPAT,'UTF-8').
					' : Online Store Item '.($outOfStock?'Out Of Stock':'Low Inventory').($alertItemNum?' : #'.$alertItemNum:'');#.' - '.date("n/j/y");
					$GLOBALS['Message']="The following item has an online ".($invCol=='invCanada'?'Canadian ':'')."inventory level of ".($alertItemInv==0?"zero":$alertItemInv).
					($outOfStock?", and is unavailable for purchase until inventory level is increased".($outOfStockLevel>0?" over ".$outOfStockLevel:""):"").":\n\n";
					//NOTE - if this is a subopt and it has its own item num, we use that INSTEAD of the main product number
					$GLOBALS['Message'].=' -> '.($alertItemNum && $alertItemNum!=$sRow['title']?/*($sRow['itemNum']&&$sRow['itemNum']!=$alertItemNum?$sRow['itemNum'].' > ':'').*/'#'.$alertItemNum.' : ':'').
					alphaNumOnly($sRow['title'],1,0,1).($itemOpt?' > '.strip_tags($sRow['optsTitle']).': '.$itemOpt:''); //($itemOpt&&$itemOpts[$itemOpt]['title']?" / ".$itemOpts[$itemOpt]['title']:"");
					if(!accessData('txnAutoProcess')){$GLOBALS['Message'].="\n\nLogin to the ".siteHostURL()." admin to update the inventory level for this product.";}
					$mailRes=sendEmail("generalForm",accessData('liveServer')?0:1);
				}
				
				//if user accounts and user wishlists are active, check to see if any quantity change alerts need to be sent to users
				if(accessData('accountsActive') && accessData('accountWishList') && table_exists('_estore_item_alerts')){itemQtyUserAlerts($sRow['id'],$itemOpt,$alertItemInv,$sRow);}
			}
		}
	}
}

function itemQtyUserAlerts($itemID=0,$itemOpt='',$itemInv=0,$sRow=0){
	//if sRow was not provided, get it here
	if(!$sRow){
		@$sRes=processDB('query',"SELECT `id`,`itemType`,`itemNum`,`title`,`optsTitle`,`inventory`,`invType`,`invArray` FROM `_estore_items` WHERE `id`='".$itemID."' LIMIT 1"); 
		@$sRow=processDB('assoc',$sRes);
	}
	//now check for any entries in the estore item alerts table for this item record, and send alert if needed
	$usrIDs=array(); $usrInv=array();
	$aRes=processDB('query',"SELECT * FROM `_estore_item_alerts` WHERE `itemID`='".$itemID."' AND `itemOpt`='".($itemOpt?$itemOpt:'')."' AND `itemQty`>='".$itemInv."' AND `acctID`!='' AND `alertSent`='0'");
	if(processDB('rowCt',$aRes)){
		while($aRow=processDB('assoc',$aRes)){$usrIDs[]=$aRow['acctID']; $usrInv[$aRow['acctID'].'_']=$aRow['itemQty'];} $usrIDs=array_unique($usrIDs);
		//now find users who have requested the inventory level alerts and send off messages
		#$GLOBALS['Recipient']="";$GLOBALS['bccList']="";
		$prodLink=($_SESSION['masterPrefs']['itemNums'] && !$_SESSION['masterPrefs']['hideItemNums'] && $sRow['itemNum'] && $sRow['itemNum']!=$sRow['title']?($sRow['itemNum'].' : '):'').
		alphaNumOnly($sRow['title'],1).($itemOpt?' > '.strip_tags($sRow['optsTitle']).': '.$itemOpt:'').
		" (".$itemInv." available)\n".prepActionLink($sRow['id'],'html|_estore_items',"hrefAbs",urlPrepString($sRow['title']));
		$uRes=processDB('query',"SELECT `id`,`firstName`,`eAdd` FROM `_usracts` WHERE `eAdd`!='' AND `id` IN (".implode(',',$usrIDs).")");
		while($uRow=processDB('assoc',$uRes)){
			#$GLOBALS['bccList'].=($GLOBALS['bccList']?',':'').decryptData(accessData('encstr'),$uRow['eAdd']);
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' inventory alert: '.$sRow['title'];
			$GLOBALS['Sender']=clientData("mailFrom_def");
			$GLOBALS['Recipient']=decryptData(accessData('encstr'),$uRow['eAdd']);
			$GLOBALS['Message']="Hi ".$uRow['firstName'].",\n\nYou have asked to be notified when the following item has ".($usrInv[$uRow['id'].'_'])." or less available:\n\n".$prodLink;
			$mailRes=sendEmail("generalForm",accessData('liveServer')?0:1);
		}
		#$aRes=processDB('query',"UPDATE `_estore_item_alerts` SET `alertSent`='".time()."' WHERE `acctID` IN (".implode(',',$usrIDs).")"); //now update the alert sent values
		$aRes=processDB('query',"DELETE FROM `_estore_item_alerts` WHERE `acctID` IN (".implode(',',$usrIDs).")"); //just remove this entry once an alert has been sent
	}
}

//function to update the user account
function updateTxnUserAcct($orderID=0,$process='onsite',$processRes=array('success','',0)){ 
	global $reqVars;
	if($orderID && (accessData('txnUserAccts') || $_SESSION['cart']['newsletterSignup'])){#error_log('order id found');#error_Log('count memFreeStreams: '.count($_SESSION['cart']['memFreeStreams']).', usract ID:'. $_SESSION['usract']['id']);
		//if free streams were used, deincrement available streams in this user account AND in the usract session data (setup for MAS)
		## NOTE - change this to store the actual item IDs of the free streams in the future (need to update the user account admin panel as well) ##
		if($_SESSION['usract']['id'] && $_SESSION['cart']['memFreeStreams'] && count($_SESSION['cart']['memFreeStreams'])>0){
			$_SESSION['usract']['memFreeStreams']-=count($_SESSION['cart']['memFreeStreams']);
			$_SESSION['usract']['memStreamsUsed']+=count($_SESSION['cart']['memFreeStreams']);
			#error_log("UPDATE `_usracts` SET `memStreamsUsed`='".$_SESSION['usract']['memStreamsUsed']."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
			$memRes=processDB('query',"UPDATE `_usracts` SET `memStreamsUsed`='".$_SESSION['usract']['memStreamsUsed']."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
		}
		//get the user account ID from the order database
		if(!$oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `orderID`='".escapeString($orderID)."' LIMIT 1")){return array('error','Your order could not be found. Please contact the site administrator.',0);}
		//if there is no account ID associated with the current order, and we are required to create user account records for all checkouts OR are processing a checkout newsletter signup, 
		//then see if there is an existing user account with the email address used on this order, and if not then create an account (NOTE checkout newsletter signup option is ONLY shown when no user account is currently active)
		#error_log("oRow['acctID']=".$oRow['acctID'].", accessData('accountAutoCreate')=".accessData('accountAutoCreate').", reqVars['email']=".$reqVars['email'].", _SESSION['usract']['id']=".$_SESSION['usract']['id']);
		$reqVars['email']=strtolower(trim($reqVars['email']?$reqVars['email']:decryptData(accessData('encstr'),$oRow['eAdd']))); //make sure email is trimmed and all lowercase (probably redundant here)
		if(!$oRow['acctID'] && !$_SESSION['usract']['id'] && $reqVars['email'] && (accessData('accountAutoCreate') || $_SESSION['cart']['newsletterSignup'])){ #error_log('order not linked to a user account, so search or create');
			$uRes=processDB('query',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".escapeString(encryptData(accessData('encstr'),$reqVars['email'],1))."' LIMIT 1");
			if(processDB('rowCt',$uRes)>0){$uRow=processDB('assoc',$uRes);}
			else{//add a new user account - create first and last name if needed
				if(!$reqVars['firstName'] && !$reqVars['lastName'] && $reqVars['name']){
					@$nm=explode(" ",$reqVars['name'],2);
					@$reqVars['firstName']=$nm[0];
					@$reqVars['lastName']=$nm[1];
				}
				//add option columns and values
				$optCols=accessData('accountAutoSubscribe')?",`".accessData('accountAutoSubscribe')."`":"";
				$optVals=accessData('accountAutoSubscribe')?",'1'":"";
				#if($_SESSION['cart']['newsletterSignup'] && accessData('accountAutoSubscribe')!='newsletter'){$optCols.=",`newsletter`"; $optVals=",'1'";}
				//update the user account main address fields with the billing data IF billing data is available and this is NOT just a cart newsletter signup (address is updated below for orders)
				if(!$_SESSION['cart']['newsletterSignup'] && count($_SESSION['cart']['billing'])>0){
					$billList2=array('address','city','state','zip','country'); 
					foreach($billList2 as $itm){
						if($_SESSION['cart']['billing'][$itm]){
							$optCols.=",`".$itm."`"; 
							$optVals.=",'".escapeString($_SESSION['cart']['billing'][$itm])."'";
						}
					}
				}
            //5/9/25 TWRP - if accounts have companies, add any available company name
            if(accessData('accountsCorp') && !empty($oRow['company'])){
               $optCols.=",`company`"; 
					$optVals.=",'".escapeString($oRow['company'])."'";
            }
				//now insert the new user account
				#$qStr="INSERT INTO `_usracts` (`id`,`firstName`,`lastName`,`eAdd`,`shipping`,`billing`,`joined`,`confirmed`,`userIP`,`tStamp`,`approved`".$optCol.")".
				$qStr="INSERT INTO `_usracts` (`id`,`firstName`,`lastName`,`eAdd`,`joined`,`confirmed`,`userIP`,`tStamp`,`approved`".$optCols.")".
				" VALUES('0','".escapeString($reqVars['firstName'])."','".escapeString($reqVars['lastName'])."','".escapeString(encryptData(accessData('encstr'),$reqVars['email'],1))."','".
				#($_SESSION['cart']['shipping']?escapeString(serialize($_SESSION['cart']['shipping'])):"")."','".($_SESSION['cart']['billing']?escapeString(serialize($_SESSION['cart']['billing'])):"")."','".
				time()."','".time()."','".$_SERVER['REMOTE_ADDR']."','".time()."','".(accessData('accountApprovalReq')?0:1)."'".$optVals.")";
				@$addRes=processDB('query',$qStr);
				if($addRes){
					$uRow=array('id'=>processDB('insertID'));
					#if($_SESSION['cart']['newsletterSignup']){
					#	subscriptionPostProcess('subscribe',$reqVars['email'],$reqVars['firstName'],$reqVars['lastName'],'newsletter');
					#}
				}
			}
			//now update the current order with the located or created user account ID - NOTE we check again for accountAutoCreate
			//if a new user is simply signing up for the newsletter subscription and this site does NOT have accountAutoCreate enabled, we DONT continue any further in the account update process
			if($uRow['id'] && accessData('accountAutoCreate')){
				$upRes=processDB('query',"UPDATE `_estore_transactions` SET `acctID`='".$uRow['id']."' WHERE `id`='".$oRow['id']."' LIMIT 1");
				$oRow['acctID']=$uRow['id']; $autoAcct=1;
			}
		}

		//6-9-22 DBH - if newslsetterSignup was selected, we update the user account regardless of whether it is new or previously existed
		if($_SESSION['cart']['newsletterSignup']){
			$txtCountry=($_SESSION['cart']['billing']['country']?$_SESSION['cart']['billing']['country']:$_SESSION['cart']['shipping']['country']);
			$txtMkt=$_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] && $_SESSION['masterPrefs']['txtMsgActive']=='yes' && ($reqVars['phone']||$_SESSION['cart']['orderPrefs']['textNum'])?1:0;
			$txtNum=!$txtMkt?"":($_SESSION['cart']['orderPrefs']['textNum']?$_SESSION['cart']['orderPrefs']['textNum']:textMsgNumPrep($reqVars['phone'],'addPfx',$txtCountry,0));
			$loCol=$oRow['acctID']||$_SESSION['usract']['id']?'id':'eAdd';
			$loVal=$oRow['acctID']?$oRow['acctID']:($_SESSION['usract']['id']?$_SESSION['usract']['id']:encryptData(accessData('encstr'),$reqVars['email'],1));
			$loQ="UPDATE `_usracts` SET `newsletter`='1'".($txtNum?",`txtMsgNum`='".$txtNum."',`txtMsgOptIn`='".time()."',`txtMsgOptOut`='0'":'')." WHERE `".$loCol."`='".escapeString($loVal)."'";
			$upRes=processDB('query',$loQ);
         //3-2-23 DBH - if recording a phone number for text messaging, send the welcome message - account.php, subscription.php, txn_functions.php
         if($upRes && $txtNum){textMsgSubscription("subscribe",$txtNum);}
			//run any external extra email newsletter subscription processing
			subscriptionPostProcess('subscribe',$reqVars['email'],$reqVars['firstName'],$reqVars['lastName'],'newsletter');
			//3-2-23 DBH - set a cookie to note that subscription was a success and keep other subscription offerings from appearing
		   if(function_exists('hideSubscriptionOffers')){hideSubscriptionOffers($upRes?'set':'clear');}
      }

		//continue here whether or not this is a new or existing user account, as long as an acctID is available
		if($oRow['acctID']){#error_log("acct 2, acctID: ".$oRow['acctID']);
			//get a reference to current saved account values
			$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `id`=".$oRow['acctID']." LIMIT 1");
			if(processDB('rowCt',$uRes)>0){#error_log("act found");
				$uRow=processDB('assoc',$uRes); 
				//first clear any saved cart data - DONT do this for paypal IPN, which may come independently at a later time
				$updateStr=$process!='ppIPN'?"`cart`=''":"";
				//if a promo code or auto promo was used, record those codes in the user account
				$usedPromoCodes=$uRow['usedPromoCodes'];
				if($oRow['promoCode'] && strpos($usedPromoCodes,$oRow['promoCode'])===false){$usedPromoCodes.=($usedPromoCodes?'|':'').$oRow['promoCode'];}
				if($oRow['autoPromoCode'] && strpos($usedPromoCodes,$oRow['autoPromoCode'])===false){$usedPromoCodes.=($usedPromoCodes?'|':'').$oRow['autoPromoCode'];}
				if($usedPromoCodes!=$uRow['usedPromoCodes']){$updateStr.=($updateStr?',':'')."`usedPromoCodes`='".escapeString($usedPromoCodes)."'";}
				//process purchase associations with the current user account IF the current sale is FINAL
				if($oRow['pmtStatus']=='auth' || $oRow['pmtStatus']=='sale' || $oRow['pmtStatus']=='nocharge'){
					$oItems=$oRow['items']?unserialize($oRow['items'],['allowed_classes'=>false]):array(); //unserialize current order items for use below
					//if there is a membership in the order - add it to the user account regardless of whether or not purchases are normally directly tied to user accounts
					if(accessData('accountsActive') && accessData('accountMemberships') && $oItems['itemMembership']){#error_log('add membership');
						processMembership('updateAccount',array($oItems['itemMembership'],$uRow),($process=='admin'?1:0));
					}
					//if explicitly associating purchased items with user accounts then update the current user account estoreItems with the purchased items
					if(accessData('accountEstoreItemAssoc')){
						$uItems=$uRow['estoreItems']?unserialize($uRow['estoreItems'],['allowed_classes'=>false]):array(); $addItems=array();
						foreach($oItems as $itmKey => $oItem){
							if(!$uItems[$itmKey] && $itmKey!='itemMembership' && $oItem['itemType']!='membership'){ //memberships are NOT normal store items, so DO NOT add them to the user's estoreItems 
								$addItems[$itmKey]=array('date'=>time(),'id'=>$oItem['id'],'opt'=>$oItem['itmOpt'],'downloads'=>0,'views'=>0);
							}
						}
						//update the user account estoreItems if new items are being added
						if(count($addItems)>0){$updateStr.=($updateStr?',':'')."`estoreItems`='".escapeString(serialize(array_merge($addItems,$uItems)))."'";}
					}
				}
				//process additional values for user account update according to process route
            #error_log("continue with process: ".$process);
				switch($process){
					case 'admin': break; //nothing needed here for admin orders
					case 'onsite': //must be a live usract ID for onsite user account update
						if($_SESSION['usract']['id']){
							//if the user requested saving payment data, prep and save it here
							$pmtMethod=$_SESSION['cart']['pmtMethod'];
							$pmtPswd=$_SESSION['usract']['pswd']?decryptData(accessData('encstr'),$_SESSION['usract']['pswd']).accessData('getSalt'):0;
							if(strpos('cc eft',$pmtMethod)!==false){ //currently we are ONLY saving cc and eft data - if a different payment method was used, SKIP THIS STEP
								//SAVE user editable payment data if requested
							 	#if($pmtPswd && (accessData('saveUserPmtData') || ($_SESSION['cart']['pmtFrequency'] && accessData('pmtFreqUseOnsitePmtData')))){ 
							 	if($pmtPswd && accessData('saveUserPmtData')){ 
									#if($pmtPswd && @$_SESSION['cart'][$pmtMethod][$pmtMethod.'Save'] && accessData('saveUserPmtData')){
									if($pmtMethod=='cc'){unset($_SESSION['cart']['cc']['ccCVV']);} //remove the credit card CVV number!
									//combine new payment data with any saved payment data - OR remove the current payment data entries from the saved pmt array
									$savePmt=$_SESSION['cart'][$pmtMethod][$pmtMethod.'Save']||($_SESSION['cart']['pmtFrequency'] && accessData('pmtFreqUseOnsitePmtData') && accessData('sslPubKeyCheck'))?1:0;
									$pmt=$uRow['pmt']?unserialize(decryptData($pmtPswd,$uRow['pmt']),['allowed_classes'=>false]):array();
									foreach($_SESSION['cart'][$pmtMethod] as $k => $v){if($savePmt){$pmt[$k]=$v;}else{unset($pmt[$k]);}}
									//serialize, encrypt and escape new payment data array for storage - IF the payment array is empty, pass an empty string to the database update
									$pmt=count($pmt)>0?escapeString(encryptData($pmtPswd,serialize($pmt))):"";
									$updateStr.=($updateStr?',':'')."`pmt`='".$pmt."'";
									#}elseif(!$pmtPswd || !@$_SESSION['cart'][$pmtMethod][$pmtMethod.'Save']){
										//clear any saved payment data if the save payment method value is NOT set, or is zero
										#$updateStr.=($updateStr?',':'')."`pmt`=''";
									#}
								}
								//save admin accessible payment data if needed for recurring payments - NOTE THAT WE DO NOT DELETE THIS DATA HERE, ONLY UPDATE IF NEEDED - this may be deleted via the user control panel
								if($_SESSION['cart']['pmtFrequency'] && accessData('pmtFreqUseOnsitePmtData') && accessData('sslPubKeyCheck')){
									if($pmtMethod=='cc'){unset($_SESSION['cart']['cc']['ccCVV']);} //remove the credit card CVV number!
									//combine new payment data with any saved payment data 
									$apmt=$uRow['apmt']?unserialize(decryptData(accessData('encstr'),$uRow['apmt']),['allowed_classes'=>false]):array();
									foreach($_SESSION['cart'][$pmtMethod] as $k => $v){$apmt[$k]=sslEncode(decryptData(accessData('encstr'),$v));}
									//serialize, encrypt and escape new payment data array for storage - IF the payment array is empty, pass an empty string to the database update
									$apmt=count($apmt)>0?escapeString(encryptData(accessData('encstr'),serialize($apmt))):"";
									$updateStr.=($updateStr?',':'')."`apmt`='".$apmt."'";
								}
							}
							//save the current shipping and billing info for future checkout default use
							if($_SESSION['cart']['shipping'] && count($_SESSION['cart']['shipping'])>0){
								$uShipping=$_SESSION['cart']['shipping']; unset($uShipping['comments']); 
								$updateStr.=($updateStr?',':'')."`shipping`='".escapeString(serialize($uShipping))."'";
								#$_SESSION['usract']['shipping']=$uShipping; //NOT currently updating the user account session with this data
							}
							if($_SESSION['cart']['billing'] && count($_SESSION['cart']['billing'])>0){
								$uBilling=$_SESSION['cart']['billing']; unset($uBilling['comments']);
								$updateStr.=($updateStr?',':'')."`billing`='".escapeString(serialize($uBilling))."'";
								#$_SESSION['usract']['billing']=$uBilling; //NOT currently updating the user account session with this data
								//also update the user account main address fields with the billing data IF they are currently empty (should these always be updated?)
								$billList=array('address','city','state','country','zip','phone','fax');
								foreach($billList as $itm){
									if($_SESSION['cart']['billing'][$itm] && !$uRow[$itm]){$updateStr.=($updateStr?',':'')."`".$itm."`='".escapeString($_SESSION['cart']['billing'][$itm])."'";}
								}
							}
						}
					break;
					case 'ppIPN':
					case 'ppPDT':
						## NOTHING MORE FOR NOW - POSSIBLY GET SHIPPING ADDRESS VALUES OUT OF PAYPAL ARRAY FOR USER ACCOUNT UPDATES - but NOT for onsite checkout shops ##
					break;
				}
				//now update the user account
				if($updateStr){
                              #error_log("UPDATE `_usracts` SET ".$updateStr." WHERE `id`='".$oRow['acctID']."' LIMIT 1");
               $uRes2=processDB('query',"UPDATE `_usracts` SET ".$updateStr." WHERE `id`='".$oRow['acctID']."' LIMIT 1");
            }
			}
		}
	} #error_log('return from updateTxnUserAcct');
	//dont return any new values for this process, success or not - failure in this update is not critical
	return $processRes;
}

//function to process order updates - called by _estore_txn_details and some offsite sync scripts, such as zubaz da_sync.php script
function updateOrderStatus($rt="",$rtAct="",$rID=0,$ckTable="",$orderData=array()){
	global $reqVars, $curPanel; 
	$ckTable=$ckTable?$ckTable:($curPanel?$curPanel:($_SESSION['curPanel']?$_SESSION['curPanel']:'_estore_transactions')); $ckTable=explode('--',$ckTable); $ckTable=$ckTable[0];
	//process according to specified routing
	switch($rt){
		case 'paymentUpdate': 
			//reset variables and fetch order data
			$processOK=0; $processRes=array(); $rtAct='pmt'.ucfirst($rtAct); //possible values: pmtProcess, pmtRefund, pmtVoid - gateway scripts will handle routing & processing for these actions
			$row=processDB('queryAssoc',"SELECT * FROM `".$ckTable."` WHERE `id`='".intval($rID)."' LIMIT 1");
			//return if there are any issues with the payment status
			if($row["pmtStatus"]=='failed'||$row["pmtStatus"]=='rejected'){return array('error','This payment has already failed or has been rejected by the processor.',0);}
			#if($row["pmtStatus"]=='pending'){return array('error','This payment is pending and must be completed by the payment processor.',0);} ## ALLOW FORCING PENDING PAYMENTS TO COMPLETE ##
			if($row["pmtStatus"]=='nocharge'){return array('error','This transaction has no charge.',$rID);}
			if($rtAct=='pmtProcess' && $row["pmtStatus"]=='sale'){return array('error','This payment has already been processed.',0);}
			#if($row["pmtStatus"]!='auth'){return 'paymentError|This payment is not authorized.';}
			if($rtAct=='pmtVoid' && $row["pmtStatus"]!='auth' && $row["pmtStatus"]!='sale'){return array('error','This payment has not been captured or authorized and cannot be voided.',0);}
			if($rtAct=='pmtRefund' && (!$row["txnID"] || ($row["pmtStatus"]!='sale'&&$row["pmtStatus"]!='refunded'))){return array('error','This payment cannot be refunded.',0);}
         if($rtAct=='pmtRefund' && floatval($reqVars['refundTotal'])>floatval($row['pmtTotal'])-floatval($row['pmtRefund'])){return array('error','This refund is greater than the original payment and cannot be processed.',0);}
			$reqVars['orderTotal']=$row['pmtTotal']; //put the current order total back into the reqVars array for possible use in completing the transaction (in some cases the value may have changed since the original auth)
			//set extra parameters for refund process
			if($rtAct=='pmtRefund'){
				if(!$reqVars['refundTotal']){$reqVars['refundTotal']=$row['pmtTotal'];} //assume total refund if a different amount is not specified
				//get last 4 of credit card to send to gateway if available (authorize.net)
				if(!empty($row['pmtDetails'])){
					$pmtDetails=unserialize($row['pmtDetails'],['allowed_classes'=>false]);
					foreach($pmtDetails as $pmtTitle=>$pmtData){
						if(strpos($pmtTitle,'Last 4')===0){
							$reqVars['ccLast4']=decryptData(accessData('encstr'),$pmtData);
							break; //quit the loop once cc digits are found
						}
					}
				}
			}
         //12-5-25 Moore - allow an alternate payment method designation to make certain changes [refunds] without actually connecting to the initial payment gateway
         $pmtMethod=!empty($orderData['altPmtMethod'])?$orderData['altPmtMethod']:$row['pmtMethod'];
			//switch processing according to pmtMethod
			switch($pmtMethod){
            case 'stripe': 
               #$processOK=1;
               $gwAction=$rtAct; 
               ob_start(); require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/stripe/cms_interface.php"); $errMsg=ob_get_clean();
               $processRes=array(($errMsg?'error':'success'),$errMsg,0); 
               if($errMsg){return $processRes;}else{$processOK=1;}
            break; 
				case 'amz': #error_log('process: '.$rtAct);
					//update the amazon pay session object with final order values
					require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_pmt/amazon/cms_interface.php");
					$errMsg=amazonPayAction($rtAct,$row); //amzPmtComplete set in estore-amazonpay.php
					$processRes=array(($errMsg?'error':'success'),$errMsg,0); 
					if($errMsg){return $processRes;}else{$processOK=1;}
				break;
				case 'cc': 
				case 'eft':
				case 'ppxpress': 
					if($row['txnID']&&$row['txnID']!='noTxnID'){ //if a transaction ID exists, complete the payment via the payment gateway, otherwise simply mark as processed
						$processRes=gatewayPmtProcess('admin',$pmtMethod,($rtAct=='pmtProcess'?'sale':$row["pmtStatus"]),$row['orderID'],$row['txnID'],0,$rtAct);
						//if error, return the error, if success, mark as processed OK
						if($processRes[0]!='success'){return $processRes;}else{$processOK=1;}
					}else{
						$processOK=1; //if no txnID, assume this is an offline sale, and simply mark it as processed
						//also remove any credit card or banking account data since the offline processing is complete
						if(!empty($row['pmtDetails']) && $row['pmtDetails']!='a:0:{}'){
                     $pmtDetails=unserialize($row['pmtDetails'],['allowed_classes'=>false]); $newPmtDetails=array();
                     foreach($pmtDetails as $pmtTitle=>$pmtData){if(strpos($pmtTitle,'Last 4')===0||strpos($pmtTitle,'Type')!==false){$newPmtDetails[$pmtTitle]=$pmtData;}} //save last 4 of card and card type if available
                     $newPmtDetails['Processed']=date("n/j/y",time());#errorLogArray($newPmtDetails);
							$uResPmt=processDB('query',"UPDATE `".$ckTable."` SET `pmtDetails`='".escapeString(serialize($newPmtDetails))."' WHERE `id`='".$reqVars['rID']."' LIMIT 1");
						}
					}
				break;
            case 'offline':
				case 'pp': #if(!$row['txnID']){$processOK=1;} break; ### ALLOW PP FORCE PROCESS WITH OR WITHOUT txnID ### if no transaction ID is available for a standard paypal transaction, simply mark it as processed, otherwise flag the alert below
				case 'po':
				case 'pc': $processOK=1; break; //paper check orders are simply marked as processed
			}
			//if processOK==0, no payment was processed above - most likely because the current item's pmtMethod was not matched to any process
			if(!$processOK){return array('error','No payment method was found for this order.',0);}	
			
			//if a 3rd paramenter was returned in the processRes array, it is a new pmtStatus value.  If no value available, use defaults for each action, or existing value if needed
			if(!empty($processRes[3])){$newPmtStatus=$processRes[3];}
			elseif($rtAct=='pmtProcess'){$newPmtStatus='sale';}
			elseif($rtAct=='pmtRefund'){$newPmtStatus='refunded';}
			elseif($rtAct=='pmtVoid'){$newPmtStatus='void';}
			elseif($rtAct=='pmtCancel'){$newPmtStatus='canceled';}//6-15-26 Cavcom New Balance
			else{$newPmtStatus=$row["pmtStatus"];}
			#$newPmtStatus=$processRes[3]?$processRes[3]:($rtAct=='pmtProcess'?'sale':$row["pmtStatus"]);
			
			//also update the pmtRefund amount in the place orders database - NOTE this is setup to allow MORE THAN ONE refund at a less-than-order-total amount
			if($newPmtStatus=='refunded'){$qStrXtra.="`pmtRefund`='".number_format((floatval($reqVars['refundTotal'])+floatval($row['pmtRefund'])),2,'.','')."',";}
			
			//update the order database to show that this payment was completed - update the transaction ID if a new one was provided
         $upQ="UPDATE `".$ckTable."` SET ".$qStrXtra."`pmtStatus`='".$newPmtStatus."',`processDate`='".time()."'".($processRes[2]?",`txnID`='".$processRes[2]."'":'')." WHERE `id`='".$rID."' LIMIT 1";
			$uRes=processDB('query',$upQ); #error_log($upQ);
			if(!$uRes){return array('error','The payment '.str_replace('pmt','',$rtAct).' was completed successfully, but the orders database could not be updated.',0);}
			//if the pre-update paymentStatus was not sale or auth, and this store has direct user/item association, update the user account as well (non-form payments)
			if($ckTable!='_form_data' && $rtAct=='pmtProcess' && accessData('accountEstoreItemAssoc') && ($newPmtStatus=='sale'||$newPmtStatus=='auth') && $row['pmtStatus']!='sale' && $row['pmtStatus']!='auth'){
				$processRes=updateTxnUserAcct($row['orderID']);
				if($processRes[0]!='success'){
					return array('success','<span class="bodyPlainGreen" style="font-weight:bold;">Payment Processed '.(!$row["txnID"]?' &bull; Offline':'').'</span>'.
					'<br /><span class="bodyPlainRed">HOWEVER - the user account could not be updated</span>',$rID);
				}
				//also generate an email receipt for this order - only done under IPN and only for Complete transactions ($tx variable comes with PDT)
				#if($processRes[0]=='success'){$processRes=generateTxnEmail('receipt','orderID',$ppArray['custom'],$processRes);}
			}
			
			//if a payment has just been refunded or voided, resend user receipt here
			if($newPmtStatus=='void'||$newPmtStatus=='refunded'||$newPmtStatus=='canceled'){
            if($ckTable=='_form_data'){
               ## SEND UPDATED FORM SUBMISSION RECEIPT SHOWING REFUND, VOID, etc ## 
            }else{
               /*$processRes=*/generateTxnEmail('receipt','id',$rID,array('success','',0),1,$ckTable,1);
               #generateTxnEmail($rStep='',$IDcol='',$IDval=0,$processRes=array('success','',0),$rType=0,$ckTable='')
            }
			}
			
			//if we didnt get kicked out by this point, the update was a success
			if($rtAct=='pmtProcess'){
				return array('success','<span class="bodyPlainGreen" style="font-weight:bold;">Payment Processed '.(!$row["txnID"]?' &bull; Offline':'').'</span>'.
				($newPmtStatus!='sale'?'<br /><span class="bodyPlainRed">HOWEVER - the gateway returned a payment status of '.$newPmtStatus.'</span>':''),$rID);
			}else{
				return array('success','<span class="bodyBoldWarning" style="font-weight:bold;">Payment '.(accessData('pmtStatus',$newPmtStatus)).'</span>',$rID);
			}
		break;
		
		case 'orderShipped':
			//first attempt to update the database to show that this order has shipped
			$shipDate=$orderData['shipDate']?$orderData['shipDate']:($reqVars['shipDate']?intval($reqVars['shipDate']):time()); #error_log(date("n/j/y",$shipDate));return array('error');
			if(!is_int($shipDate)){$shipDate=strtotime($shipDate);}
			if(intval($shipDate)==0){$shipDate=time();}//if for some reason shipDate still lacks a numeric value here, just set it to current time (potential issues w/DBH & HODAG sites)
			$uRes=processDB('query',"UPDATE `".$ckTable."` SET `shipDate`='".$shipDate."'".($reqVars['shipTracking']?",`shipTracking`='".escapeString($reqVars['shipTracking'])."'":"").
			($reqVars['shipCarrier']?",`shipCarrier`='".escapeString($reqVars['shipCarrier'])."'":"")." WHERE `id`='".$rID."' LIMIT 1");
			if(!$uRes){return array('error','Unable to update shipping data in orders database. Please try again.',0);}
			//send a shipping notice email if requested - ignore email success or fail
			if($reqVars['shippedEmail']=='yes'){generateTxnEmail('shipped','id',$rID,array('success','',0),0,$ckTable);}#else{error_log('no shipped alert email');}
			//if we made it here, everything was updated successfully
			return array('success',date("n/j/y",time()),$rID);
		break;
		
		case 'ppPDT': //called by paypal_PDT_IPN.php using data returned from PayPal - UPDATE FOR EITHER IPN OR PDT, once the pmtStatus is set to 'sale', this function will not be called again
		case 'ppIPN': 
			if(accessData('orderTrackType')=='onsite'){
				//use orderData returned from paypal to update the order pmtStatus, txnID, name, eAdd, shipping data and total cost to include any shipping and tax added by paypal
				//check for a paypal account mismatch
				#if($orderData['receiver_id']!=accessData('ppMerchantID')){return array('error',"The Receiving PayPal Account is incorrect.  Please alert the site administrator to this issue.",0);}
				//check for mc_currency mismatch (should be USD)
				$orderID=$orderData['invoice']?$orderData['invoice']:$orderData['custom'];
				@$oRow=processDB('queryAssoc',("SELECT * FROM `".$ckTable."` WHERE `orderID`='".$orderID."' LIMIT 1"));
				if($orderID && @$oRow){
					//add user and txn status data
					$pmtStatus=$rtAct;
					$updateStr=array();
					$updateStr[]="`pmtStatus`='".escapeString($pmtStatus)."'"; //pmtStatus should be provided as an argument by the calling script
					$updateStr[]="`txnID`='".escapeString($orderData['txn_id'])."'";
					//add/update user and shipping data ONLY if NOT on-site checkout, otherwise shipping info will have been set in the on-site checkout process and PayPal is ONLY processing payment/billing
					//HOWEVER if firstName, lastName or eAdd are NOT set, add those values - this could happen if payment is always handled via PayPal standard, and there is no shipping (BLC - 12-4-20)
					if(!$oRow['firstName']){$updateStr[]="`firstName`='".escapeString($orderData['first_name'])."'";}
					if(!$oRow['lastName']){$updateStr[]="`lastName`='".escapeString($orderData['last_name'])."'";}
					if(!$oRow['eAdd'] && $orderData['payer_email']){$updateStr[]="`eAdd`='".escapeString(encryptData(accessData('encstr'),$orderData['payer_email'],1))."'";}
					#if(accesData('checkoutType')=='pp'){
					if(accessData('checkoutType')!='onsite'){
						$shipping=array();
						$shipping['firstName']=$orderData['address_name'];
						if($orderData['payer_email']){$shipping['email']=encryptData(accessData('encstr'),$orderData['payer_email'],1);}
						$shipping['address']=$orderData['address_street'];
						$shipping['city']=$orderData['address_city'];
						$shipping['state']=$orderData['address_state'];
						$shipping['zip']=$orderData['address_zip'];
						$shipping['country']=$orderData['address_country'];
						$shipping['comments']=$orderData['memo'];
						$updateStr[]="`shipping`='".escapeString(serialize($shipping))."'";
					}
					//NOTE - we could always update billing info since the payment is actually being made via PayPal
					//HOWEVER, it seems that the address_ PayPal values are NOT being returned in recent tests, so keep on-site values if available
					if((!$oRow['billing'] || $oRow['billing']=='a:0:{}') && $orderData['address_name']){
						$billing=array();
						$billing['firstName']=$orderData['address_name'];
						if($orderData['payer_email']){$billing['email']=encryptData(accessData('encstr'),$orderData['payer_email'],1);}
						$billing['address']=$orderData['address_street'];
						$billing['city']=$orderData['address_city'];
						$billing['state']=$orderData['address_state'];
						$billing['zip']=$orderData['address_zip'];
						$billing['country']=$orderData['address_country'];
						$billing['comments']=$orderData['memo'];
						$updateStr[]="`billing`='".escapeString(serialize($billing))."'";
					}
					### NOTE THAT FOR REFUNDS, NEGATIVE NUMBERS WILL BE SHOWN, SHOWING THE AMOUNT OF THE REFUND - SO IF THE NUMBERS ARE NEGATIVE, SUBTRACT THEM FROM THE VALUES SAVED HERE - BUT DONT GO BELOW ZERO ### 
					### FOR NOW, DO NOT UPDATE THE PAYMENT VALUES IF THIS IS A DEAD TRANSACTION - THEY WILL NOT BE USED IN REPORTING OUTPUT, BUT WILL BE KEPT HERE FOR REFERENCE ###
					$deadTxn=strpos('sale auth pending echeck nocharge',$pmtStatus)===false?1:0;
					if(!$deadTxn){
						//update shipping method, shipping cost, sales tax, and overall total in the costs array
						$costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
						if(accessData('checkoutType')!='onsite'){//DONT update shipping method if checkout was onsite
							$costs['shipSelect']=$orderData['shipping_method']?$orderData['shipping_method']:'Standard';
						} 
						//DO update the final costs - these should NOT change for on-site checkout, BUT update them here since these reflect the final costs actually paid by the customer
						$costs['shipTotal']=($orderData['mc_shipping']?$orderData['mc_shipping']:0)+($orderData['mc_handling']?$orderData['mc_handling']:0);
						#### NOTE - SALES TAX BREAKDOWN VALUES WILL NOT BE ALTERED BY THIS UPDATE - SO WE ASSUME THEY WILL STILL MATCH - SHOULD THIS BE SKIPPED?? ####
						$costs['salesTax']=$orderData['tax']?$orderData['tax']:0;
						$costs['orderTotal']=$orderData['mc_gross'];
						$updateStr[]="`costs`='".escapeString(serialize($costs))."'";
						//also update the pmtTotal value
						$updateStr[]="`pmtTotal`='".escapeString($orderData['mc_gross'])."'";
					}
					
					//update the processDate
					$updateStr[]="`processDate`='".time()."'";
					
					//send temp admin alert to check orders update process
					#mail('insourcemedia@gmail.com','PP txn update','rt: '.$rt."\n\nrtAct: ".$rtAct."\n\nrID: ".$rID."\n\norderTrackType: ".accessData('orderTrackType')."\n\norderTrackType==onsite? ".
					#(accessData('orderTrackType')=='onsite'?'yes':'no')."\n\nQuery: UPDATE `".$ckTable."` SET ".implode(",",$updateStr)." WHERE `orderID`='".$orderID."' LIMIT 1");
					#error_log('PP txn update - rt: '.$rt."\n\nrtAct: ".$rtAct."\n\nrID: ".$rID."\n\norderTrackType: ".accessData('orderTrackType')."\n\norderTrackType==onsite? ".
					#(accessData('orderTrackType')=='onsite'?'yes':'no')."\n\nQuery: UPDATE `".$ckTable."` SET ".implode(",",$updateStr)." WHERE `orderID`='".$orderID."' LIMIT 1");
					
					//attempt to update the order data - alert the user if unsuccessful
					$storeEm=explode(',',clientData("mailTo_storeAlerts"),2);$storeEm=trim($storeEm[0]);
					if(!$oRes2=processDB('query',"UPDATE `".$ckTable."` SET ".implode(",",$updateStr)." WHERE `orderID`='".$orderID."' LIMIT 1")){
						return array('error','Error: Sorry, we were unable to update your order to confirm payment.  Please contact <a href="mailto:'.$storeEm.'">'.$storeEm.'</a> and reference order '.$orderID,0);
					}
				}
			}
			//return that the order status update is complete (or has been skipped)
			return array('success','',$oRow['id']); 
		break;
	}
}

//11-25-24 SMEI centralized place to setup order stream links - used by _estore_txn_details.php, estore-complete.php and generateTxnEmail function below
function prepOrderStreamLinks($oRow=array(),$oItem=array(),$linkPrefix="",$linkSuffix="",$noHTML=0,$linkTitle="",$noExpAlert=0){ #'&bull; Media Link: <a href="'.$sLnk.'" target="_blank">'.$sLnk.'</a></p>';
	$dLinks=array();
   $eRow=processDB("queryAssoc","SELECT * FROM _estore_items WHERE `id`='".intval($oItem['id'])."' LIMIT 1"); 
   if(!empty($eRow['multiStreams'])){
      $dCt=0; $r=unserialize($eRow['multiStreams'],['allowed_classes'=>false]);
      foreach($r as $r2){$dCt++;
         $dLinks[]=array(($r2['title']?$r2['title']:'View Media'),siteHostURL().'?'.urlencode(base64_encode('mpd|'.$oItem['id'].'|'.$oRow['id'].'|'.$r2['rID'])),1);
      }
   }elseif(!empty($eRow['libfile_media'])){ //process single file link - which may exist alongside remove file downloads
      $dLinks[]=array('Media Link',siteHostURL().'?'.urlencode(base64_encode('mpd|'.$oItem['id'].'|'.$oRow['id'])));
   }
	foreach($dLinks as $dl){
		$ret.=$linkPrefix.$dl[0].': '.($noHTML?'':($dl[2]&&!$linkTitle?'<br />':'').'<a href="'.$dl[1].'" style="font-weight:normal;" target="_blank">').($linkTitle&&!$noHTML?$linkTitle:$dl[1]).($noHTML?'':'</a>').$linkSuffix; 
	}
	return $ret;
}

//8-28-21 DBH centralized place to setup order download links - used by _estore_txn_details.php, estore-complete.php and generateTxnEmail function below
function prepOrderDownloadLinks($oRow=array(),$oItem=array(),$linkPrefix="",$linkSuffix="",$noHTML=0,$linkTitle="",$noExpAlert=0){
	$dLinks=array();
	$expDate=strtotime(date("n/j/y",$oRow['submitDate']))+86399; //set expiration date to end of day on date of purchase
	$fileWatermark=accessData('accountEstoreItemWatermark');
	$fileAcctTrack=accessData('accountEstoreItemAssoc')&&accessData('txnUserAccts')&&$oRow['acctID']?1:0;
	if($fileAcctTrack||$fileWatermark){ //NOTE - CURRENTLY ACCOUNT TRACK AND WATERMARK ARE NOT AVAIALBLE TO MULTIPLE FILE DOWNLOAD ITEMS
		//use account ID if available and tracking downloads, otherwise use order ID, with 'o' prefix - see file_download.php	
		$dLinks[]=array('Download Link',siteHostURL().'/?'.urlencode(base64_encode('ftk|'.$oItem['id'].'|'.($fileAcctTrack&&$oRow['acctID']?$oRow['acctID']:'o'.$oRow['id'])))); 
	}else{
		#$tps=accessData('estoreSetup','availableItemTypes'); //get data from store item row IF remote files OR multiple item downloads are possible
		#$rowCk=array_key_exists('multi_type',$tps)||array_key_exists('download_multi',$tps)?1:0;
		#$eRow=!$rowCk?array():processDB("queryAssoc","SELECT * FROM _estore_items WHERE `id`='".$oItem['id']."' LIMIT 1"); 
		$eRow=processDB("queryAssoc","SELECT * FROM _estore_items WHERE `id`='".intval($oItem['id'])."' LIMIT 1"); 
		if(!empty($eRow['multiFiles'])){ //8-28-21 multiple file downloads using remote URLs - added for DogBone
			$dCt=0; $r=unserialize($eRow['multiFiles'],['allowed_classes'=>false]);
			foreach($r as $r2){$dCt++;
				$dLinks[]=array(($r2['title']?$r2['title']:'Download Link'),prepActionLink($oItem['id'],'file|'.$oItem['id'].'|_estore_items|~'.$r2['rID'].'~'.$expDate.'~'.$oRow['id'],"hrefAbsDownload"),1);
			}
		}
		if(!empty($eRow['libfile_file'])){ //process single file link - which may exist alongside remove file downloads
			$dLinks[]=array(($eRow['multiFiles']?'Additional ':'').'Download Link',prepActionLink($oItem['id'],'file|'.$oItem['id'].'|_estore_items|~0~'.$expDate.'~'.$oRow['id'],"hrefAbsDownload")); #"hrefAbs"
		}
	}
	$hasExp=$noExpAlert||!$_SESSION['masterPrefs']['downloadAccessDays']?'':' '.($noHTML?'':'<span>').'• expires '.date("n/j/y",($expDate+(intval($_SESSION['masterPrefs']['downloadAccessDays'])*86400))).($noHTML?'':'</span>');
	foreach($dLinks as $dl){
		$ret.=$linkPrefix.$dl[0].': '.($noHTML?'':($dl[2]&&!$linkTitle?'<br />':'').'<a href="'.$dl[1].'" style="font-weight:normal;">').($linkTitle&&!$noHTML?$linkTitle:$dl[1]).($noHTML?'':'</a>').$hasExp.$linkSuffix; # target="_blank" not needed since download is forced
	}
	return $ret;
}

//function to build and send transaction related email messages
## RETURNS ARRAY WITH 3 VALUES -> $processRes=array( success or error, message to display(if any) , gateway provided transaction ID or 0 ); ##
function generateTxnEmail($rStep='',$IDcol='',$IDval=0,$processRes=array('success','',0),$rType=0,$ckTable='',$forceTxt=0){ #error_log('generateTxnEmail');
	## NOTE $rType KEY --> 0 = original txn receipt send, 1 = resend via admin, 2 = inline display in user account, 3 = populate HTML receipt ##
	$ckTable=$ckTable?$ckTable:"_estore_transactions";
	$storeEm=explode(',',clientData("mailTo_storeAlerts"),2);$storeEm=trim($storeEm[0]);
	//continue if order tracking is done onsite for this system
	if(accessData('orderTrackType')=='onsite'){
		//first lookup the order 
		@$oRes=processDB('query',"SELECT * FROM `".$ckTable."` WHERE `".$IDcol."`='".$IDval."' LIMIT 1");
		if(processDB('rowCt',$oRes)>0){
			//setup initial variable values
			$oRow=processDB('assoc',$oRes);
         //10-16-26 DBH - always read in the user account data if available - may be needed below
         $uRow=empty($oRow['acctID'])?array():processDB("queryAssoc","SELECT * FROM `_usracts` WHERE `id`=".intval($oRow['acctID'])); #errorLogArray($uRow);
			$orderPrefs=$oRow['orderPrefs']?unserialize($oRow['orderPrefs'],['allowed_classes'=>false]):array();//6-7-22 Moore - added for text message alert prefs
			$costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
			$pmtType=ucfirst($oRow['pmtType']);
			if($_SESSION['sitePanels'][$ckTable]['altTitle'.$pmtType]){$pmtType=$_SESSION['sitePanels'][$ckTable]['altTitle'.$pmtType];} //custom payment type title
			$pmtTypePrefix=$_SESSION['sitePanels'][$ckTable]['noPmtTypePrefix']?'':$pmtType; //dont include the payment type prefix on some of the information lines if requested (too redundant sometimes)
			$rStep=ucfirst($rStep); #error_log($oRow['pmtStatus']);
			$orderStatusSuffix=(strpos('void failed',$oRow['pmtStatus'])!==false?'Canceled':($oRow['pmtStatus']=='refunded'?
			(floatval($oRow['pmtRefund'])<floatval($oRow['pmtTotal'])?'Partially ':'').'Refunded':(!$oRow['shipOrder']?'Complete':(($oRow['shipDate'] && !$costs['shipPickup'])?'Shipped':'In Process'))));
			$orderStatus=$pmtType.' '.$orderStatusSuffix;
			//setup format shortcuts
			$lBreak=$rType<2?"\n":"<br />";
			$l2Break=$rType<2?"\n\n":"<br />";
			$l2FullBreak=$rType<2?"\n\n":"<br /><br />";
			$lOpen=$rType<2?"\n":"<p>";
			$l2Open=$rType<2?"\n\n":"<br /><p>";
			$lEmOpen=$rType<2?"\n":'<p style="font-style:italic;color:#666;">';
			$lClose=$rType<2?"":"</p>";
			$l2Close=$rType<2?"\n":"</p>";
			$tOpen=$rType<2?"":"<strong>";
			$tClose=$rType<2?" ":"&nbsp;</strong> ";
			$tlClose=$rType<2?"":"</strong></p>";
			$ltOpen=$rType<2?"\n":"<p><strong>";
			$l2tOpen=$rType<2?"\n\n":"<p><strong>";
			$ltNoteOpen=$rType<2?"\n":'<p style="color:#006600;"><strong>';
			$l2tNoteOpen=$rType<2?"\n\n":'<p style="color:#006600;"><strong>';
			$ltAlertOpen=$rType<2?"\n":'<p style="color:#660000;"><strong>';
			$ltRedOpen=$rType<2?"\n":'<p style="color:#ff0000;"><strong>';
			$l2tAlertOpen=$rType<2?"\n\n":'<p style="color:#660000;"><strong>';
			$ltTotalOpen=$rType<2?"\n":'<p style="color:#204865;"><strong>';
			$secDiv=$rType<2?"\n\n------------------------------------------\n":"<hr />";
			$secOpen=$rType<2?"\n\n------------------------------------------\n":"<hr /><h2>";
			$secClose=$rType<2?"\n------------------------------------------\n":"</h2>";
			$secCloseInline=$rType<2?"\n------------------------------------------":"</h2>";
			#$itmSubOpen=$rType<2?"\n#SPACE#• ":'<div style="margin-left:#SPACE#px;#COLOR#font-style:italic;font-size:12px;padding-top:6px;line-height:1.2em!important;">';
			$itmSubOpen=$rType<2?"\n#SPACE#• ":'<div style="#COLOR#font-style:italic;font-size:12px;padding-top:6px;line-height:1.2em!important;">';
			$itmSubClose=$rType<2?"":"</div>";
			$itmSubOpenInline=$rType<2?"":'<span style="font-size:12px;">';
			$itmSubCloseInline=$rType<2?"":"</span></p>";
			$noBreakOpen=$rType<2?"":'<span style="white-space:nowrap;">';
			$noBreakClose=$rType<2?"":'</span>';
         $emOpen=$rType<2?"":'<em>';
         $emClose=$rType<2?"":'</em>';
			//generate the standard order message content
			$emMsg=""; $pmtMsg=""; $storeTitle=html_entity_decode(($_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle']),ENT_COMPAT,'UTF-8');
			if($rType<2){$emMsg.="Notice from ".$_SERVER['HTTP_HOST']."\n\n";}
			//add payment status alert if needed
			if($oRow['pmtStatus']=='canceled'){$pmtMsg="### THIS TRANSACTION HAS BEEN CANCELED ###".$lBreak;}//6-15-26 Cavcom New Balance
			if($oRow['pmtStatus']=='refunded'){$pmtMsg="### THIS TRANSACTION HAS BEEN".(floatval($oRow['pmtRefund'])<floatval($oRow['pmtTotal'])?' PARTIALLY':'')." REFUNDED ###".$lBreak;}
			if($oRow['pmtStatus']=='void'){$pmtMsg="### THIS TRANSACTION HAS BEEN VOIDED ###".$lBreak."### NO CHARGES HAVE BEEN PROCESSED ###";}
			if($oRow['pmtStatus']=='failed'){$pmtMsg="### THIS TRANSACTION HAS FAILED ###".$lBreak."### NO CHARGES HAVE BEEN PROCESSED ###";}
			if($oRow['pmtStatus']=='pending'){$pmtMsg="### THIS TRANSACTION IS PENDING PAYMENT APPROVAL ###".$lBreak."### ITEMS WILL BE ".($oRow['shipOrder']?"SHIPPED":"AVAILABLE")." ONCE PAYMENT IS COMPLETE ###";}
			if($oRow['pmtStatus']=='echeck'){$pmtMsg="### THIS TRANSACTION IS PENDING eCHECK APPROVAL ###".$lBreak."### ITEMS WILL BE ".($oRow['shipOrder']?"SHIPPED":"AVAILABLE")." ONCE THE eCHECK HAS CLEARED ###";}
			if($pmtMsg){
				if($rType<2){$emMsg.=$pmtMsg."\n\n";}else{$emMsg.='<h4 style="color:#ff0000;">'.$pmtMsg.'</h4><hr />';}
			}
			//receipt title line - plain text versions only
			if($rType<2){
				$emMsg.="------------------------------------------\n".$storeTitle.' : Online '.$pmtType." ".($rStep=='Shipped'&&$costs['shipPickup']?'Ready For PICKUP':$rStep);
				$emMsg.="\n------------------------------------------\n";																	   
			}
			//recurring payment notice
			if($oRow['autoTxn']){
            if($oRow['autoID']){$emMsg.=($rType<2?"\n":'<p style="color:#4d7990;"><strong>')."** Recurring ".$pmtType." **".$tClose.($rType!=2?" (recurring ".strtolower($pmtType)."s are editable via your user account)":"").$l2Close;}
				else{$emMsg.=($rType<2?"\n":'<p style="color:#4d7990;"><strong>')."** Automatic Reorder **".$tClose.($rType!=2?" (auto reorders editable via your user account)".$l2Close:"");}
			}
			//basic order info
			$emMsg.=
			(strpos($orderStatus,'Canceled')!==false||strpos($orderStatus,'Refunded')!==false?$ltAlertOpen:$ltNoteOpen).$pmtTypePrefix.' Status:'.$tClose.$orderStatusSuffix.$lClose.
			$ltOpen.$pmtType." ID:".$tClose.$oRow['orderID'].$lClose.
			$ltOpen.$pmtType." Date:".$tClose.date("n/j/y",$oRow['submitDate']).$lClose.													   
			($rType!=2?$ltOpen.$pmtTypePrefix." Email:".$tClose.decryptData(accessData('encstr'),$oRow['eAdd']).$lClose:"").
			($oRow['company']?$ltOpen."Company:".$tClose.$oRow['company'].$lClose:"").
			($oRow['taxID']?$ltOpen."Tax ID:".$tClose.$oRow['taxID'].$lClose:"");
			//add shipping info if available
			if(/*accessData('txnShowShipping') &&*/ $oRow['shipOrder'] && ($oRow['pmtStatus']!='void' && $oRow['pmtStatus']!='refunded')){
				//add note that shipping notification will come if this item is shippable, and has not yet shipped
				if($rStep!='Shipped' && accessData('txnShowShipping') && $oRow['shipOrder'] && !$oRow['shipDate'] && !$costs['shipPickup']){
					$emMsg.=$lEmOpen."You will receive an additional email when your order has shipped".$lClose;
				}
				//if a ship date is available, include shipping data
				if($oRow['shipDate'] && !$costs['shipPickup']){
					$emMsg.=($rType<2?"\n":'<div class="divShipped">').
					$ltOpen."Shipment Date:".$tClose.date("n/j/y",$oRow['shipDate']).$lClose.
					($costs['shipSelect']?$ltOpen."Shipment Method:".$tClose.$costs['shipSelect'].$lClose:"").
					//include shipping carrier if available and not already included in the shipSelect text
					($oRow['shipCarrier'] && strpos($costs['shipSelect'],$oRow['shipCarrier'].' ')===false?$ltOpen."Shipment Carrier:".$tClose.$oRow['shipCarrier'].$lClose:"").
					($oRow['shipTracking']?$ltOpen."Shipment Tracking #:".$tClose.$oRow['shipTracking'].$lClose:"");
					if($oRow['shipCarrier'] && $oRow['shipTracking']){
						$shipTrackLink="";
						switch(strtoupper($oRow['shipCarrier'])){
							case 'UPS': $shipTrackLink='https://wwwapps.ups.com/WebTracking/track?track=yes&trackNums='.$oRow['shipTracking']; break;
							case 'USPS': $shipTrackLink='https://tools.usps.com/go/TrackConfirmAction.action?tLabels='.$oRow['shipTracking']; break; #https://tools.usps.com/go/TrackConfirmAction_input?qtc_tLabels1=
							case 'FEDEX': $shipTrackLink='https://www.fedex.com/fedextrack/?trknbr='.$oRow['shipTracking']; break;
							case 'DHL-US': $shipTrackLink='https://www.dhl.com/us-en/home/tracking.html?tracking-id='.$oRow['shipTracking']; break;
							case 'DHL-GLOBAL': $shipTrackLink='https://webtrack.dhlglobalmail.com/orders?trackingNumber='.$oRow['shipTracking']; break;
                     case 'SPEE-DEE': $shipTrackLink='https://speedeedelivery.com/track-a-shipment?v=detail&barcode='.$oRow['shipTracking']; break;
                     case 'CANADA POST': $shipTrackLink='https://www.canadapost.ca/track-reperage/en#/search?searchFor='.$oRow['shipTracking']; break;
						}
						//for rType==2, the shipTrackLink value will be passed directly in the returned data for the account track shipping button
						if($shipTrackLink && $rType!=2){
							$emMsg.=$rType<2?"\n\nTrack your package: ".$shipTrackLink:'<p class="noPrint">&#x203a; <a href="'.$shipTrackLink.'" target="_blank">Click here to track your package</a></p>';
						}
					}
					$emMsg.=$rType<2?"":'</div>';
				}
            //unpack shipping data even if this is a pickup - needed below for possible Canada order email alert
            $shipping=!empty($oRow['shipping'])?unserialize($oRow['shipping'],['allowed_classes'=>false]):array();
				//add shipping address
				if(!empty($shipping) && !$costs['shipPickup']){
					$emMsg.=$secOpen.(!empty($_SESSION['masterPrefs']['shippingTitle'])?$_SESSION['masterPrefs']['shippingTitle']:'Shipping Address').$secClose;
					//include all available fields EXCEPT email 
					#if($rStep!='Shipped'){$shipList[]='comments';}
					$shipping=array_merge(array('name'=>$shipping['firstName'].' '.$shipping['lastName']),$shipping); unset($shipping['firstName']); unset($shipping['lastName']); //combine names for display
					foreach($shipping as $k => $v){if($v && $k!='email' && $k!='store_ID'){
						if($k=='state'){$k='State/Province';}elseif($k=='zip'){$k='Zip/Postal';}
                  if(!empty($_SESSION['masterPrefs']['shippingCheckboxOpts']) && array_key_exists($k,$_SESSION['masterPrefs']['shippingCheckboxOpts'])){
                     $emMsg.=$ltNoteOpen.$emOpen.$_SESSION['masterPrefs']['shippingCheckboxOpts'][$k].$emClose.$tlClose;
                  }else{
                     $emMsg.=$ltOpen.ucwords(str_replace('_',' ',$k)).':'.$tClose.str_replace("\r\n",", ",str_replace('_',' ',$v)).$lClose;
                  }
					}}
				}
			}
			//add billing info if available and NOT generating shipping receipt, and NOT showing inline in user account
			if($rStep!='Shipped' && accessData('txnShowBilling') && $oRow['billing'] && $oRow['billing']!='a:0:{}' && $rType!=2){
				$billing=unserialize($oRow['billing'],['allowed_classes'=>false]);
				$emMsg.=$secOpen.(!empty($_SESSION['masterPrefs']['billingTitle'])?$_SESSION['masterPrefs']['billingTitle']:($oRow['pmtType']=='donation'?"Donor":"Billing")." Information").$secClose;
				//include all available fields EXCEPT email 
				$billing=array_merge(array('name'=>$billing['firstName'].' '.$billing['lastName']),$billing); unset($billing['firstName']); unset($billing['lastName']); //combine names for display
				foreach($billing as $k => $v){if($v && $k!='email' && $k!='store_ID'){
					if($k=='state'){$k='State/Province';}elseif($k=='zip'){$k='Zip/Postal';}
					$emMsg.=$ltOpen.ucwords(str_replace('_',' ',$k)).':'.$tClose.str_replace("\r\n",", ",str_replace('_',' ',$v)).$lClose;
				}}
			}
			//add item info if available
			if($oRow['items']){ $itmInc=0;
				#$fileWatermark=accessData('accountEstoreItemWatermark');
				#$fileAcctTrack=accessData('accountEstoreItemAssoc')&&accessData('txnUserAccts')&&$oRow['acctID']?1:0;
				$saleComplete=strpos('auth sale nocharge',$oRow['pmtStatus'])!==false?1:0; //set saleComplete variable to control possible product links below
				$oItems=unserialize($oRow['items'],['allowed_classes'=>false]); $itmTypes=array(); $bulkDiscount=$oRow['bulkDiscount']?unserialize($oRow['bulkDiscount'],['allowed_classes'=>false]):array();
				$emMsg.=$secOpen.($rStep=='Shipped'?'Shipped':$pmtTypePrefix)." Item".(count($oItems)>1?"s":"").$secCloseInline.($rType>=2?'<ul style="list-style-type:none;">':'');
				foreach($oItems as $oItmKey => $oItem){ $itmInc++;
					$saleItem=$oItem['onSale']&&$oItem['salePrice']?1:0;
					if(!in_array($oItem['itemType'],$itmTypes)){$itmTypes[]=$oItem['itemType'];}
					$itmSubSpace=$rType<2?("         ".($oItem['qty']>9?" ":"")):($oItem['qty']>9?56:49); ## NOTE - is there ever a case where there is NOT qty value, and we need LESS itmSubSpace? Like media items or downloads? ##
					$curItmSubOpen=str_replace("#SPACE#",$itmSubSpace,str_replace("#COLOR#","color:#717171;",$itmSubOpen));
					$curItmSubOpen2=str_replace("#SPACE#",$itmSubSpace,str_replace("#COLOR#","color:#002288;",$itmSubOpen));
					$curItmSubOpenNote=str_replace("#SPACE#",$itmSubSpace,str_replace("#COLOR#","color:#006600;",$itmSubOpen));
					$curItmSubOpenAlert=str_replace("#SPACE#",$itmSubSpace,str_replace("#COLOR#","color:#660000;",$itmSubOpen));
					$curItmSubOpenAlert2=str_replace("#660000","#990000",$curItmSubOpenAlert);
					//if generating a shipping receipt, ONLY include physical items
					if($rStep!='Shipped' || $oItem['itemType']=='physical' || $oItem['itemType']=='multi_type' || $oItem['itemType']=='estoreItem'){
						//begin the current item line
						$pLine=($rType>=2?'<table><tr><td valign="top">':'');
                  $pLine.=($oItem['qty']?'Qty.'.($rType<2?' ':'&nbsp;').$oItem['qty'].($rType<2?' - ':'&nbsp;:&nbsp;'):'');
						$pLine.=($rType>=2?'</td><td valign="top">':'');
                  //dont include price info on the shipping receipt
						if($rStep!='Shipped'){
							//DONT show the itemTotal if this order has a frequency AND there is more than one item, since the orderTotal and frequency may be modified in the user account - but the distribution between items would not be known
							$pLine.=!intval($oItem['itemTotal'])?(strpos($oItmKey,'promoItem')===0?'Free Item: ':''):(
							($rType>=2 && $saleItem?'<span style="color:#dd0000;">':'').
							'$'.@number_format($oItem['itemTotal']/($oItem['qty']?$oItem['qty']:1),2,'.','').
							($oItem['qty']>1?' ea.':'').
							($saleItem?' (sale)'.($rType>=2?'</span>':''):'').
							($oRow['pmtFrequency'] && $oRow['pmtFreqType']!='reorder'?' / '.$oRow['pmtFrequency']:'').
							($rType>=2?' &nbsp;--&nbsp; ':' -- '));
						}
						$pLine.=($_SESSION['masterPrefs']['itemNums'] && (!$_SESSION['masterPrefs']['hideItemNums']||!empty($_SESSION['masterPrefs']['showItemNumsReceipt'])) && (($oItem['itemNum'] && $oItem['itemNum']!=$oItem['title']) || $oItem['itmOptNum'])?
						($oItem['itmOptNum']?$oItem['itmOptNum']:$oItem['itemNum']).': ':'').($rType<2?strip_tags(alphaNumOnly($oItem['title'],1,0,1)):/*nl2br*/($oItem['title'])).
						($oItem['itmOpt']&&!empty($oItem['optsTitle'])?$noBreakOpen.($rType<2?' > ':' &#x203a; ').strip_tags($oItem['optsTitle']).': '.$oItem['itmOpt'].$noBreakClose:'').
						($oItem['itmNote']?$curItmSubOpen2.($oItem['noteTitle']?$oItem['noteTitle'].':':'').$lBreak.($rType<2?$oItem['itmNote']:nl2br($oItem['itmNote'])).$itmSubClose:'').
						($oItem['memFreeStream']?($rType<2?' ':' <span style="color:#006600;font-style:italic;">').'(Free with membership)'.($rType<2?'':'</span>'):'');
						//add price-point alert if needed
						if($saleItem && $_SESSION['masterPrefs']['pricePtAlertVal'] && $_SESSION['masterPrefs']['pricePtAlertTxt'] && floatval($_SESSION['masterPrefs']['pricePtAlertVal'])>=floatval($oItem['salePrice'])){
							#error_log(floatval($_SESSION['masterPrefs']['pricePtAlertVal']).' - '.floatval($sRow['salePrice']));
							$pLine.=$curItmSubOpenAlert2.$_SESSION['masterPrefs']['pricePtAlertTxt'].$itmSubClose;
						}

                  //add stream link if needed & allowed
                  if(($oItem['itemType']=='stream' || $oItem['hasStream']) && (!accessData('accountFileAccessOnly') || !$oRow['acctID']) && $saleComplete){ 
                     #$sLnk=siteHostURL().'/?'.urlencode(base64_encode('mpd|'.$oItem['id'].'|'.$oRow['id']));
                     #$pLine.=$curItmSubOpen."Media Link: ".($rType<2?$sLnk:'<a href="'.$sLnk.'" target="_blank">'.$sLnk.'</a>').$itmSubClose;
                     $pLine.=prepOrderStreamLinks($oRow,$oItem,$curItmSubOpen,$itmSubClose,($rType<2?1:0),'Click here to open');
                  }
                  //add download link if needed & allowed
                  if(($oItem['itemType']=='download' || $oItem['hasFiles']) && (!accessData('accountFileAccessOnly') || !$oRow['acctID']) && $saleComplete){
                     $pLine.=prepOrderDownloadLinks($oRow,$oItem,$curItmSubOpen,$itmSubClose,($rType<2?1:0),'Click here to download');
                  }

                  //10-16-26 DBH - add note about extra training library access if available for this item
                  if($oItem['itemType']!='membership' && !empty($oItem['memTrial']) && !empty(accessData('accountMembershipFreeTrialDaysAddToExisting')) && !empty($uRow) && !empty($uRow['memExpDate'])){
                     $pLine.=$curItmSubOpen2.'+ '.$oItem['memTrial'].' days of '.(accessData('accountMembershipTitleReceipt')??accessData('accountMembershipTitle')).' access'.$itmSubClose;
                  }

                  //3-2-26 SMEI - possible extra processing for custom items
                  if($oItem['itemType']=='custom' && $saleComplete && function_exists('estoreReceiptCustomProcess')){
                     $pLine.=estoreReceiptCustomProcess($oRow,$oItem,$curItmSubOpen,$itmSubClose,($rType<2?1:0)); 
                  }
						
						//if this item has alt shipping, indicate that here
						$pLine.=($oItem['altShipItem']&&count($oItems)>1?$curItmSubOpenAlert2.'This item ships separately'.$itmSubClose:'');
						
                  //11-25-24 - if a form was associated with this item, link to the PDF submission in the notes
                  if($rType>=2 && !empty($oItem['formReq']) && !empty($oItem['formSub'])){
                     $fmRow=processDB('queryAssoc',"SELECT d.id, d.name, d.acctID, d.tStamp, d.formID, d.pswd, f.title FROM _form_data d JOIN _form_setup f ON d.formID=f.id WHERE d.pswd='".escapeString($oItem['formSub'])."' LIMIT 1");
                     $pdfTitle=str_replace('"','',($fmRow['name']?$fmRow['name'].'-':'').$fmRow['title']).'-'.date("n.j.y",$row['tStamp']);
                     $pdfLink='/frmpdf?'.urlencode(base64_encode($fmRow['formID'].'|'.$fmRow['pswd'].'|'.$fmRow['acctID'].'|'.$pdfTitle.'|||1'));
                     $outputLink='<a href="'.$pdfLink.'" style="text-decoration:none;margin-right:7px;position:relative;top:2px;" target="_blank"><img 
                     src="'.siteHostURL().'/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" /></a>';
                     $oItem['notes']=$outputLink.$oItem['notes'];
                  }

                  $pLine.=($oItem['notes']?$curItmSubOpenAlert.$oItem['notes'].$itmSubClose:'');

						//skip this info for shipped items
						if($rStep!='Shipped'){
							$pLine.=
							($oItem['pickupOnly']?$curItmSubOpenAlert.'Pickup Only'.$itmSubClose:'').
							($oItem['backorderedUntil']&&$oItem['backorderedUntil']>time()?$curItmSubOpenAlert.'Backordered until '.date("n/j/y",$oItem['backorderedUntil']).$itmSubClose:'').
							($bulkDiscount[$oItmKey]['percent'] && $bulkDiscount[$oItmKey]['value']?$curItmSubOpenNote.$bulkDiscount[$oItmKey]['percent'].'% bulk discount applied below'.$itmSubClose:'').
							($oItem['promoCode']?$curItmSubOpenNote.'Promo: '.$oItem['promoCode'].$itmSubClose:'');
                  }

                  //add auto reorder data if available - attempt to match admin reorder intervals, but show total days or interval title if no match is found
                  if(($oItem['autoReorder']||$oItem['autoRenew'])&&$oItem['pmtFreq']&&$oItem['pmtFreq']!='na'){ 
                     $pLine.=$curItmSubOpenAlert.($oItem['autoRenew']?'':pmtFreqTitles($oItem).' • Cancel Anytime'.$itmSubClose.$curItmSubOpenAlert/*.' -- '*/).
                     'Manage in your '.($rType<2?'':'<a href="'.siteHostURL().'?acctlogin=1" target="_blank">').' user account'.($rType<2?'':'</a>').$itmSubClose;
                  }
                  //show membership status alerts IF an acctID is available
                  if($oItem['itemType']=='membership'){ 
                     if($oRow['acctID']){
                        @$uoRow=processDB('queryAssoc',("SELECT * FROM `_usracts` WHERE `id`='".$oRow['acctID']."' LIMIT 1"));
                        if(@$uoRow['id']){ //continue if a user account was found 
                           ## NOTE THESE MEMBERSHIP MESSAGES ARE ALSO FOUND ON THE ESTORE-COMPLETE.PHP SCRIPT ##
                           if(accessData('accountMembershipLoginPage')){
                              $memURL=siteHostURL().accessData('accountMembershipLoginPage');
                              $memTitle=accessData('accountMembershipTitleReceipt')?accessData('accountMembershipTitleReceipt'):(accessData('accountMembershipTitleShort')?accessData('accountMembershipTitleShort'):'membership');
                              $pLine.=$curItmSubOpen.'Access your '.strtolower($memTitle).' here: '.($rType>=2?'<a href="'.$memURL.'">':'').$memURL.($rType>=2?'</a>':'');
                           }elseif($uoRow['memApproved']){
                              $memTxt=accessData('accountMembershipInstructions',$uoRow);
                              $pLine.=$curItmSubOpen.($memTxt?$memTxt:'Your '.accessData('accountMembershipTitle').' is now active and available');
                           }elseif(!$uoRow['memApproved']){
                              $pLine.=$curItmSubOpen.'Your '.accessData('accountMembershipTitle').' approval is pending. We will notify you as soon as it is approved.';
                           }
                        }
                     }
                  }
                  $pLine.=($rType>=2?'</td></tr></table>':'');
						//output the current item line
						$emMsg.=($rType<2?"\n\n":'<li style="list-style-type:none" class="itemRow'.(count($oItems)>1&&$itmInc%2!=0?'Odd':'Even').'">').$pLine.($rType<2?'':'</li>'); 
					}
				}
				$emMsg.=($rType>=2?'</ul>':'');
				//if any streams or downloads are available, and are ONLY accessible from the user account, and there is a user account associated with this order, then alert the user here
				if($rStep!='Shipped' && accessData('accountEstoreItemAssoc') && accessData('txnUserAccts') && $oRow['acctID'] && $saleComplete && (in_array('download',$itmTypes)||in_array('stream',$itmTypes))){
					$emMsg.=$l2Open."** Your ordered items are ".(accessData('accountFileAccessOnly')?'now':'also').' available in your on-site user account **'.$lClose;
				}
			}
			//add payment totals if NOT a shipping receipt - $costs array was unserialized above
			if($rStep!='Shipped'){
				$emMsg.=$secOpen.$pmtTypePrefix." Total".(strpos($pmtType,'Donation')!==false?"":"s").$secClose;
				//include discount if applied
				if($costs['bulkDiscount']||$costs['promoDiscount']||$costs['autoPromoDiscount']){
					$emMsg.=$ltOpen."Initial Cart Total:".$tClose."$".$costs['cartTotal'].$lClose.
					($costs['bulkDiscount']>0?$ltNoteOpen."Bulk Discount:".$tClose."-$".$costs['bulkDiscount'].$lClose:"").
					($costs['promoDiscount']>0?$ltNoteOpen."Promo Discount:".$tClose."-$".$costs['promoDiscount'].$itmSubOpenInline.' ('.$oRow['promoCode'].')'.$itmSubCloseInline:"").
					($costs['autoPromoDiscount']>0?$ltNoteOpen."Automatic Discount:".$tClose."-$".$costs['autoPromoDiscount'].$itmSubOpenInline.' ('.$oRow['autoPromoCode'].')'.$itmSubCloseInline:"");
				}
				if($costs['subTotal']){$emMsg.=$ltOpen."Cart Subtotal:".$tClose."$".$costs['subTotal'].$lClose;}
				if($oRow['shipOrder'] && ($costs['shipSelect'] || $costs['shipTotal']>0)){
					$emMsg.=$ltOpen."Shipping:".$tClose.($costs['shipTotal']?("$".number_format((floatval($costs['shipTotal'])+($costs['shipSalesTaxEmbed']?floatval($costs['shipSalesTax']):0)),2,'.','')." ("):'').$costs['shipSelect'].($costs['shipTotal']?')':'').$lClose;
					//if($costs['shipPickup'] && $_SESSION['masterPrefs']['pickupAlertMsg']){$emMsg.=$lEmOpen.$_SESSION['masterPrefs']['pickupAlertMsg'].$lClose;}
				}
				if((floatval($costs['salesTax'])+(!$costs['shipSalesTaxEmbed']?floatval($costs['shipSalesTax']):0))>0){
               $emMsg.=$ltOpen."Sales Tax:".$tClose."$".number_format((floatval($costs['salesTax'])+(!$costs['shipSalesTaxEmbed']?floatval($costs['shipSalesTax']):0)),2,'.','').$lClose;
            }
				#$emMsg.=$ltOpen.$pmtType." Total:".$tClose."$".$costs['orderTotal'].$lClose;
				$emMsg.=$ltTotalOpen.$pmtType." Total: $".$costs['orderTotal'].($_SESSION['masterPrefs']['currencyCodeDisp']?' '.$_SESSION['masterPrefs']['currencyCodeDisp']:(isset($shipping) && $shipping['country']!='US' && $shipping['country']!='United States'?' USD':'')).$tlClose.$l2Break;
				
				if($oRow['pmtStatus']=='refunded'&&$oRow['pmtRefund']>0){$emMsg.=$ltRedOpen."Refund Total:".$tClose.'$'.$oRow['pmtRefund'].$lClose;}
				if($oRow['pmtStatus']=='void'){$emMsg.=$ltRedOpen."Payment Total:".$tClose.'$0'.$lClose;}
				
				if($oRow['pmtMethod']&&$oRow['pmtMethod']!='nocharge'){$emMsg.=$l2tOpen."Payment Method:".$tClose.accessData('pmtKeys',$oRow['pmtMethod']).$lClose;}
				
				if($oRow['pmtPoNum']){$emMsg.=$ltOpen."PO Number:".$tClose.$oRow['pmtPoNum'].$lClose;}
				#if($oRow['pmtPoDoc']){$emMsg.=$ltOpen."PO Document:".$tClose.basename($oRow['pmtPoDoc']).$lClose;}
				if($oRow['pmtPoDoc']){$emMsg.=$ltOpen."PO Doc Uploaded".$tlClose;}
				
				if($oRow['pmtStatus']!='auth'&&$oRow['pmtStatus']!='sale'&&($oRow['pmtStatus']!='nocharge'||$costs['orderTotal']>0)){
               $emMsg.=$l2tOpen."Payment Status: ".($oRow['pmtStatus']=='echeck'?'eCheck Pending':strtoupper($oRow['pmtStatus'])).$tlClose;
            }
				
				if($oRow['pmtFreqType']=='reorder'){
					$emMsg.=($rType<2?"\n\n":'<br /><p style="color:#4d7990;"><strong>')."** ".($oRow['pmtWithdrawal']?"Next Reorder On: ".$oRow['pmtWithdrawal']:"Recurring Order")." **".$tClose.($rType!=2?" (auto reorders editable via your user account)":"").$l2Close;
				}else{
					if($oRow['pmtWithdrawal']){$emMsg.=$ltOpen."Withdrawal Date:".$tClose.$oRow['pmtWithdrawal'].$lClose;}
					if($oRow['pmtFrequency']){$emMsg.=$ltOpen."Payment Frequency:".$tClose.$oRow['pmtFrequency'].$lClose;}
					if($oRow['pmtFreqEnd']){$emMsg.=$ltOpen."Recurring Payments End".($oRow['pmtFreqEnd']<time()?'ed':'ing').":".$tClose.date("n/j/y",$oRow['pmtFreqEnd']).$lClose;}
				}
				//include promo code title here if one was entered, but there is no discount value (may be for a free item)
				if($oRow['promoCode']&&$costs['promoDiscount']<=0){$emMsg.=$l2tNoteOpen."Promo Code Entered:".$tClose.$oRow['promoCode'].$lClose;} 
				if($oRow['autoPromoCode']&&$costs['autoPromoDiscount']<=0 && $costs['shipTotal']<=0){$emMsg.=$l2tNoteOpen."Automatic Promo:".$tClose.$oRow['autoPromoCode'].$lClose;} 
				if($oRow['promoNotes']){$emMsg.=$l2tNoteOpen."Promo Notes:".$tClose.$oRow['promoNotes'].$lClose;} //include the promo note text if available
			}
			//add bottom standard content divider if NOT displaying in user account
			if($rType!=2){
				$emMsg.=$secDiv.$lEmOpen;
				#//add note that shipping notification will come if this item is shippable, and has not yet shipped
				#if($rStep!='Shipped' && accessData('txnShowShipping') && $oRow['shipOrder'] && !$oRow['shipDate'] && !$costs['shipPickup']){
				#	$emMsg.="You will receive an additional email when your order has shipped.".$l2Break;
				#}
				//add custom message if available, otherwise add a standard message
				if($oRow['pmtStatus']=='void' || $oRow['pmtStatus']=='failed' || $oRow['pmtStatus']=='refunded'){
					$emMsg.="### This order has ".($oRow['pmtStatus']=='void'?'been VOIDED':($oRow['pmtStatus']=='refunded'?'been '.
					(floatval($oRow['pmtRefund'])<floatval($oRow['pmtTotal'])?'PARTIALLY ':'').'REFUNDED':'FAILED'))." ###".$lBreak."Please contact ".$storeEm." with any questions.".$l2Break;
				}elseif($oItems && count($oItems)==1 && $oItems['itemMembership']){ //if there is only a membership in this order, show either the default membership intro text, or a month specific text
					$memRow=array();
               if(table_exists('member_collections')){
                  $memRow=processDB('queryAssoc',"SELECT * FROM `member_collections` WHERE `approved`='1' AND `month`='".date("Y-m",time())."-01 00:00:00' LIMIT 1");
               }
               $memMsg=!empty($memRow['emTeaser'])?$memRow['emTeaser']:(!empty($_SESSION['masterPrefs']['memAutoRenewMsg'])?$_SESSION['masterPrefs']['memAutoRenewMsg']." ":"")."\n\n".$_SESSION['masterPrefs']['orderReceiptMsg'];
					$emMsg.=($rType<2?$memMsg:nl2br($memMsg)).$l2Break;
				}else{

               //6-22-25 DBH - if this site sells memberships and a membership was NOT just purchased, and user is not and has never been a member, and a membership promo is available, show promo
               if(accessData('accountMemberships') && empty($oItems['itemMembership']) && !empty($_SESSION['masterPrefs']['orderMemOffer'])){
                  if(empty($uRow) || (empty($uRow['memExpired']) && empty($uRow['memExpDate']) && empty($uRow['memEndMonthTime']))){
                     $emMsg.='<div class="shopCompleteMemOffer">'.nl2br(html_entity_decode($_SESSION['masterPrefs']['orderMemOffer'])).'</div>';#.$l2Break;
                  }
               }

					if($costs['shipPickup'] && $_SESSION['masterPrefs']['pickupAlertMsg']){$emMsg.='<span style="color:#005500;">'.nl2br($_SESSION['masterPrefs']['pickupAlertMsg']).'</span>'.$l2FullBreak;}
					if($orderPrefs['receiptMsg']){$emMsg.=($rType<2?$orderPrefs['receiptMsg']:nl2br($orderPrefs['receiptMsg'])).$l2Break;} //show custom receipt message rather than statndard message if available
               elseif($_SESSION['masterPrefs']['orderReceiptMsg']){$emMsg.=($rType<2?$_SESSION['masterPrefs']['orderReceiptMsg']:nl2br($_SESSION['masterPrefs']['orderReceiptMsg'])).$l2Break;}
					else{$emMsg.="Please contact ".$storeEm." with any questions.".$lBreak."Thank you!".$l2Break;}
				}
				$emMsg.=$lClose;
			}
			
			//return generated receipt content if requested
			if($rType>=2){
				//change all paragraphs to spans and line breaks because MICROSOFT email clients IGNORE paragraph margin CSS, making the line leading too large ... grrrr!
				$emMsg=str_replace('<p','<span',str_replace('</p>','</span><br />',$emMsg)); 
				if($rType==2){ //$rType==2, receipt content is displayed in user account overlay - add some extra HTML and return here
					$emMsg='<div class="itemDispDiv"><div class="itemDispBtns">'.($shipTrackLink?'<a href="'.$shipTrackLink.'" target="_blank" class="itemPrintBtn"
					><img src="/_images/shared/icon_package.png" align="absmiddle" /><span>Track Shipment</span></a>':'').'<a href="'.accessData('txnReceiptPath').'?'.urlencode(base64_encode($oRow['orderID'].'|print')).'" target="_blank" 
					class="itemPrintBtn mobileHide"><img src="/_images/shared/icon_printer3.gif" align="absmiddle" /><span>Print</span></a></div>'.
					'<div class="itemDispStatus"><!--&#x203a;&nbsp; -->'.$orderStatus.'</div>'.$emMsg.'</div>';
				}
				return $emMsg; #exit;
			}
			
			//if still in the script, prep and send email to user
         if(!$orderPrefs['noUserEmail']){
            $GLOBALS['ReplyTo']=$storeEm;
            $GLOBALS['Recipient']=decryptData(accessData('encstr'),$oRow['eAdd']);		
            $GLOBALS['Subject']=$storeTitle.' : Online '.$pmtType.' '.($rStep=='Shipped' && $costs['shipPickup']?'Ready For PICKUP':$rStep)#.' - '.date("n/j/y",time());
            .($oRow['pmtStatus']=='canceled'?' - CANCELED':'').($oRow['pmtStatus']=='void'?' - VOID':'').($oRow['pmtStatus']=='refunded'?' - '.(floatval($oRow['pmtRefund'])<floatval($oRow['pmtTotal'])?'PARTIALLY ':'').'REFUNDED':'');
            $GLOBALS['Message']=$emMsg;
            //add the HTML receipt version as well
            $receiptHTML=generateTxnEmail($rStep,$IDcol,$IDval,array('success','',0),3); $receiptAction='email';
            ob_start(); include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/receipt.php'); $receiptHTML=ob_get_clean(); 
            $receiptHTML=str_replace('#RECEIPTLINK#',accessData('txnReceiptPath').'?p='.urlencode(base64_encode($oRow['orderID'])).'&t='.urlencode(base64_encode($ckTable)),$receiptHTML);
            $receiptHTML=prepEmailContent($receiptHTML,0);
            //add header to *supposedly* prevent iOS devices from automatically detecting links in email messages
            $receiptHTML=str_replace('</head>','<meta name="format-detection" content="telephone=no" /></head>',$receiptHTML);
            #$receiptHTML=str_replace('<p','<span',str_replace('</p>','</span><br />',$receiptHTML)); //this is now done above
            $GLOBALS['htmlMsg']=$receiptHTML;
            #error_log($GLOBALS['htmlMsg']);
            
            $mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
            #error_log('customer receipt sent to '.$GLOBALS['Recipient']);
            unset($GLOBALS['htmlMsg']); //clear the HTML message so it isn't accidentally sent in another email later (admin alerts, etc)
            if(@$mRes){$processRes[1].=($processRes[1]?'<br />':'')."An email receipt has been delivered to ".decryptData(accessData('encstr'),$oRow['eAdd']).".";}
            else{
               $processRes[1].=($processRes[1]?'<br />':'')."NOTE: we were unable to deliver an email ".strtolower($rStep)." to ".decryptData(accessData('encstr'),$oRow['eAdd']).". ".
               "However, your ".$oRow['pmtType']." will still be processed normally. Please contact ".$storeEm." if you have any questions or concerns.";
            }
         } //close noUserEmail check
			//send an email alert to the site admin IF this is an original receipt send
			if($rStep=='Receipt' && $rType==0 && !$orderPrefs['noAdminEmail'] && ($_SESSION['masterPrefs']['estoreOrderEmAlert']!='no' || ($oRow['altShipItems'] && $_SESSION['masterPrefs']['altShipAlertEmail']))){
            $canadaProcess=$_SESSION['masterPrefs']['canadaSeparateProcessing'] && isset($shipping) && $shipping['country']=='Canada'?1:0;
				$GLOBALS['Sender']=clientData("mailFrom_def");
				$GLOBALS['Recipient']=clientData("mailTo_storeAlerts"); 
            if($canadaProcess){$GLOBALS['Recipient'].=','.clientData("mailTo_storeAlertsCanada");} //10-8-23 HODAG
				if($oRow['altShipItems'] && $_SESSION['masterPrefs']['altShipAlertEmail']){$GLOBALS['Recipient'].=($GLOBALS['Recipient']?',':'').decryptData(accessData('encstr'),$_SESSION['masterPrefs']['altShipAlertEmail']);}
				$GLOBALS['Subject']=$storeTitle.' : New Online '.$pmtType.($oRow['altShipItems']?' - with alternate ship items':'');#.' - '.date("n/j/y",time());
				$GLOBALS['Message']="A new online ".$oRow['pmtType'].($oRow['altShipItems']?' with alternate ship items':'')." has been placed at ".$_SERVER['HTTP_HOST'].
				//only include the admin-login-to-process note if the transaction requires shipping or the sale is not completed or pending
				((!accessData('txnAutoProcess')||($canadaProcess && !accessData('txnAutoProcessCanada'))) && ($oRow['shipOrder']||($oRow['pmtStatus']!="sale"&&$oRow['pmtStatus']!="pending"))?".\nLogin to the ".siteHostURL()." admin to process this ".$oRow['pmtType']:"").".\n\n".$emMsg;
				$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
			}
			if($rType==0||$forceTxt==1){sendOrderTextMsg($oRow,$rStep);}//6-7-22 MOORE send text message order update if this is an original send
		}
	}
	//return the processRes with any updates
	return $processRes;
}

function orderTotalsReport($tp='txt',$cron=0,$start="",$stop="",$repContent='all',$itmFilter="",$paidOnly=0,$qFilter=""){#error_log($itmFilter);
	### NOTE - AVOID INCREMENTING BY 86400 AS THIS WILL GET MESSED UP DURING DAYLIGHT SAVINGS TIME TRANSITIONS ###
	//generate an order Totals report for each day between specified start and stop dates.  If start and stop dates were not supplied, default to current date 
	//NOTE - for cron, default to PREVIOUS DAY (cron runs AFTER midnight)
	if(!$tp){$tp='txt';} //reset default in case empty strings are passed
	if(!$repContent){$repContent='all';} //reset default in case empty strings are passed

   #error_log('qFilter: '.base64_decode(decryptData(accessData('encstr'),urldecode($qFilter))));
   if($qFilter){
      if(!$qFilter=base64_decode(decryptData(accessData('encstr'),urldecode($qFilter)))){
         die('<p style="text-align:center;padding-top:20px;">Sorry, this report URL contains an error.<br />Please run the report again from the website admin. (1)</p>');
      }
      if(stripos($qFilter,'All Countries')!==false){$qFilter="";}
   }
   
   if(!empty($_SESSION['userProfile']['canadaAdmin']) && (empty($qFilter) || strpos($qFilter,'anada')===false)){ //Canada admin report MUST have the Canada shipping query string in the URL
      die('<p style="text-align:center;padding-top:20px;">Sorry, this report URL contains an error.<br />Please run the report again from the website admin.</p>');
   }

	$start=$start?(strpos($start,'-')===false?$start:strtotime($start)):strtotime(date("n/j/y",time()).($cron?" - 1 day":""));
	$start=strtotime(date("n/j/y",$start)); //make sure the start timestamp represents the first second of the day
	
	$stop=$stop?(strpos($stop,'-')===false?$stop:strtotime($stop)):strtotime(date("n/j/y",time()).($cron?" - 1 day":""));
	$stop=strtotime(date("n/j/y",$stop)." + 1 day")-1; //make sure the stop timestamp represents the last second of the day
	
	$oData=array(); $iData=array(); $iDataRanked=array(); $sumData=array('orders'=>0,'items'=>0,'gross'=>0,'shipping'=>0,'tax'=>0,'shipTypes'=>array());
	$reportDayCt=round(($stop-$start)/86400); //OK to use seconds here because rounding will compensate for daylight savings changes
	
	//check orders for each day between start and stop timestamps
	for($repDay=0;$repDay<$reportDayCt;$repDay++){
		//setup transaction date range
		$dayStart=strtotime(date("n/j/y",$start).($repDay==0?"":" + ".$repDay." day".($repDay>1?"s":"")));
		$dayEnd=strtotime(date("n/j/y",$dayStart)." + 1 day")-1;
		$oDate=date("n/j/y",$dayStart);
		#error_log('date: '.$oDate);
		$oData[$oDate]=array('gross'=>0,'shipping'=>0,'tax'=>0,'orders'=>0,'items'=>0,'shipTypes'=>array());
		#$oRes=processDB('query',"SELECT `pmtTotal`,`pmtRefund`,`costs` FROM `_estore_transactions` WHERE `deleted`!='1' AND `pmtStatus`!='unconfirmed' AND `submitDate`>='".$start."' AND `submitDate`<='".$stop."'");
		$qStr="SELECT * FROM `_estore_transactions` WHERE (`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='nocharge'".(!$paidOnly?" OR `pmtStatus`='pending' OR `pmtStatus`='echeck'":"").") ". // OR `pmtStatus`='refunded'
		"AND `deleted`!='1' AND `submitDate`>='".$dayStart."' AND `submitDate`<='".$dayEnd."'";
      if($qFilter){$qStr.=" AND ".$qFilter;} #error_log($qStr);
		$oRes=processDB('query',$qStr);
		while($oRow=processDB('assoc',$oRes)){
			//setup order variables and unserialize data
			$costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
			$items=$oRow['items']?unserialize($oRow['items'],['allowed_classes'=>false]):array();
			$oGross=floatval($oRow['pmtTotal'])-floatval($oRow['pmtRefund']);
			$oShip=$costs['shipTotal']==0?0:floatval($costs['shipTotal'])+($costs['shipSalesTaxEmbed']?floatval($costs['shipSalesTax']):0);
			$oTax=$costs['salesTax']==0?0:floatval($costs['salesTax'])+(!$costs['shipSalesTaxEmbed']?floatval($costs['shipSalesTax']):0);
			$shipSelect=$costs['shipSelect']?explode('(',$costs['shipSelect']):array();
			$shipSelect=$shipSelect[0];
			if($shipSelect && !$oData[$oDate]['shipTypes'][$shipSelect]){$oData[$oDate]['shipTypes'][$shipSelect]=array('gross'=>0,'shipping'=>0,'tax'=>0,'orders'=>0,'items'=>0);}
			$filterItmFound=0;
			//setup item level data
			foreach($items as $itemKey => $itemVals){
				//UPDATES FOR MAS 9/8/20 - prefer item TITLE over itemNum for ordering if current site does NOT use item numbers explicitly for organization
				$itmNum=$itemVals['itmOptNum']?$itemVals['itmOptNum']:($_SESSION['masterPrefs']['itemNums']&&$itemVals['itemNum']?$itemVals['itemNum']:$itemVals['title']);
				$itmNumKey='_'.$itmNum; #error_log('itmNumKey: '.$itmNumKey);
				$itemVals['title']=removeLineBreaks($itemVals['title']);
            $itemTotal=isset($itemVals['itemFinalTotal'])?$itemVals['itemFinalTotal']:$itemVals['itemTotal'];
				if(!$itmFilter || stripos($itemVals['title'],$itmFilter)!==false || stripos($itmNum,$itmFilter)!==false){
					if(!array_key_exists($itmNumKey,$iData)){
						$iData[$itmNumKey]=array('itemNum'=>$itmNum,'title'=>$itemVals['title'],'optTitle'=>($itemVals['itmOpt']&&!empty($itemVals['optsTitle'])?strip_tags($itemVals['optsTitle']).' '.$itemVals['itmOpt']:''),'qty'=>0,'itemTotal'=>0,'pmtData'=>array());
					}
					//include some payment details - setup for Southdale Eye Clinic where each transaction will appear in its own line
					if($_SESSION['masterPrefs']['reportPmtData']){
						$pmtData=unserialize($oRow['pmtDetails'],['allowed_classes'=>false]);
						switch($oRow['pmtMethod']){
							case 'cc':
								$iData[$itmNumKey]['pmtData'][]=$pmtData['Card Type'].' • '.decryptData(accessData('encstr'),$pmtData['Last 4|sym']);
							break;
						}
					}
					$iData[$itmNumKey]['itemTotal']+=$itemTotal;
					$qtyInc=$itemVals['qty']?$itemVals['qty']:1;
					$iData[$itmNumKey]['qty']+=$qtyInc;
					$oData[$oDate]['items']+=$qtyInc; 
					if($shipSelect){$oData[$oDate]['shipTypes'][$shipSelect]['items']+=$qtyInc;}
					//if filtering for only certain items, also update the order level gross data here
					if($itmFilter){
						$filterItmFound=1;
						$oData[$oDate]['gross']+=$itemTotal;
						if($shipSelect){$oData[$oDate]['shipTypes'][$shipSelect]['gross']+=$itemTotal;}
					}
				}
			}
			//setup order level data if NOT including only matched items - add order total & tax to overall totals for the current date
			if(!$itmFilter){
				$oData[$oDate]['gross']+=$oGross;
				if($shipSelect){$oData[$oDate]['shipTypes'][$shipSelect]['gross']+=$oGross;}
				$oData[$oDate]['tax']+=$oTax;
				if($shipSelect){$oData[$oDate]['shipTypes'][$shipSelect]['tax']+=$oTax;}
			}
			if(!$itmFilter||$filterItmFound){
				$oData[$oDate]['orders']+=1;
				if($shipSelect){$oData[$oDate]['shipTypes'][$shipSelect]['orders']+=1;}
				$oData[$oDate]['shipping']+=$oShip;
				if($shipSelect){$oData[$oDate]['shipTypes'][$shipSelect]['shipping']+=$oShip;}
			}
		}
		//format order total values
		$oData[$oDate]['gross']=$oData[$oDate]['gross']?number_format($oData[$oDate]['gross'],2,'.',','):0;
		$oData[$oDate]['shipping']=$oData[$oDate]['shipping']?number_format($oData[$oDate]['shipping'],2,'.',','):0;
		$oData[$oDate]['tax']=$oData[$oDate]['tax']?number_format($oData[$oDate]['tax'],2,'.',','):0;
		foreach($oData[$oDate]['shipTypes'] as $shipType => $shipVals){
			$oData[$oDate]['shipTypes'][$shipType]['gross']=$shipVals['gross']?number_format($shipVals['gross'],2,'.',','):0;
			$oData[$oDate]['shipTypes'][$shipType]['shipping']=$shipVals['shipping']?number_format($shipVals['shipping'],2,'.',','):0;
			$oData[$oDate]['shipTypes'][$shipType]['tax']=$shipVals['tax']?number_format($shipVals['tax'],2,'.',','):0;
			//setup another entry for this data where the order total is prepended to the ship type title so we can do a numeric key sort for display
			$oData[$oDate]['shipTypes'][$oData[$oDate]['shipTypes'][$shipType]['orders']." - ".$shipType]=$shipVals;
		}
		krsort($oData[$oDate]['shipTypes'],SORT_NUMERIC);
	}
	//create item sales hierarchy
	#foreach($iData as $itmNumKey => $itmData){$iDataRanked[$itmData['qty']][$itmData['title'].($itemVals['itmOpt']?' - '.$itemVals['optsTitle'].' '.$itemVals['itmOpt']:'')]=$itmData;}
	foreach($iData as $itmNumKey => $itmData){$iDataRanked[$itmData['qty']][$itmNumKey]=$itmData;}
	krsort($iDataRanked,SORT_NUMERIC);
	
	//now generate the report content
	$oDateRange=date("n/j/y",$start).($start+86400<$stop?' - '.date("n/j/y",$stop):'');
	$repTitle=html_entity_decode(($_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle']),ENT_COMPAT,'UTF-8').' - Daily Order Totals Report  :  '.$oDateRange;
	$itmFilterTitle=!$itmFilter?'':($tp=='txt'?"\n* ":'<div style="color:#884444;font-size:.9em;padding-top:7px;">&#x203a; ').'Only including items containing '.($tp=='txt'?'"':'&ldquo;').$itmFilter.($tp=='txt'?'" *':'&rdquo;</div>');
	$report="";
	if($tp=='txt'){
		$sDiv="-------------------------------------------";
		$report.=/*$sDiv."\n".*/$repTitle.$itmFilterTitle/*."\n".$sDiv."\n\n"*/;
		if($repContent=='all'||$repContent=='totals'){
			foreach($oData as $oDate => $dData){
				$report.="\n\n".$sDiv."\n".$oDate." Totals\n".$sDiv."\n";
				$report.="Orders: ".$dData['orders']."\nItems: ".$dData['items']."\n".($itmFilter?'Item':'Gross')." Sales: $".
				$dData['gross'].($itmFilter?'':($dData['shipping']?"\nShipping: $".$dData['shipping']:'').($dData['tax']?"\nTax: $".$dData['tax']:''));
				//update sum totals
				$sumData['orders']+=$dData['orders'];
				$sumData['items']+=$dData['items'];
				$sumData['gross']+=str_replace(',','',$dData['gross']);
				if($dData['shipping']){$sumData['shipping']+=str_replace(',','',$dData['shipping']);}
				if($dData['tax']){$sumData['tax']+=str_replace(',','',$dData['tax']);}
			}
			//add sum totals
			$report.="\n\n".$sDiv."\n--- OVERALL TOTALS ---\n".$sDiv."\nOrders: ".$sumData['orders']."\nItems: ".$sumData['items']."\n".($itmFilter?'Item':'')." Gross: $".number_format($sumData['gross'],2,'.',',');
			if(!$itmFilter){$report.="\nShipping: $".number_format($sumData['shipping'],2,'.',',')."\nTax: $".number_format($sumData['tax'],2,'.',',');}
		}
		if($repContent=='all'||$repContent=='items'){
			$report.="\n\n".$sDiv."\nTotal Item".($itmFilter?'s containing "'.$itmFilter.'"':"")." Sales : ".$oDateRange."\n".$sDiv."\n";
			foreach($iDataRanked as $itms){
				ksort($itms,SORT_STRING);
				foreach($itms as $itm){
               $itmTotal=isset($itm['itemFinalTotal'])?$itm['itemFinalTotal']:$itm['itemTotal'];
					$report.="(".$itm['qty'].") ".$itm['itemNum'].' : '.$itm['title'].($itm['optTitle']?' > '.$itm['optTitle']:'').
					($_SESSION['masterPrefs']['reportItemTotals']?' -- $'.number_format($itmTotal,2,'.',','):'')."\n\n";
				}
			}
			//add sum totals
			$report.="\n\n".$sDiv."\n--- ITEM SALES QUANTITY TOTAL: ".$sumData['items']." ---\n".$sDiv."\n\n";
		}
		return $report;
	}elseif($tp=='html'||$tp=='email'){
		$report.='<!DOCTYPE HTML>
		<html>
		<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		'.($tp=='email'?'':'<script type="text/javascript" src="/_js/jquery/jquery-1.8.3.min.js"></script>').'
		<title>'.$repTitle.'</title>
		<style type="text/css">
			body{margin:0;font-size:13px;line-height:1.3em;font-family: Helvetica, Arial, sans-serif;color: #313234;}
			a{color:#990000;text-decoration:none;}
			a:hover{text-decoration:underline;}
			h2{font-size:20px;line-height:1em;}
			h4{font-size:15px;line-height:1em;}
			p{color:green;}
			table{border-collapse:collapse;empty-cells:show;background:#fff;}
			td{empty-cells:show;border:1px solid #ddd;color:#494040;font-size:13px;}
			.encloseDiv{width:700px;max-width:96%;margin-left:auto;margin-right:auto;text-align:left;}
			.reportDiv{background:#fafafa;padding:5px 20px 20px 20px;border:1px solid #ddd;}
			.printDiv{padding:10px 0px 11px 0px;}
			.rowEven{background:#f8fafc;}
			.rowHead{background:#f1f1f1;}
			@media print{
				body,td{font-size:11px;}
				.reportDiv{border:none;background:none;}
				.printDiv{display:none;}
			}
		</style>
		</head>
		<body>
			<table width="100%" border="0" cellpadding="0" cellspacing="0">
				<tr><td width="100%" align="center" style="padding:'.($tp=='email'?'2':'').'0px 20px '.($tp=='email'?'2':'').'0px 20px;border:none;">
					<div class="encloseDiv">'.($tp=='email'?'':'
						<div class="printDiv">
							<a href="javascript:void(0);" onclick="window.print();"><img src="/_images/shared/icon_printer3.gif" style="margin-right:6px;position:relative;top:2px;" border="0" />Print Report</a>
							'./*(!empty($_SESSION['userProfile']['canadaAdmin'])?'':'&nbsp;&nbsp;|&nbsp;&nbsp; <a href="javascript:void(0);" onclick="emailOrderTotalsReport();"><img 
							src="/_images/shared/icon_email2.png" style="margin-right:6px;position:relative;top:2px;" border="0" /><span id="emailSend">Email To Admin</span></a>').*/'
							<script type="text/javascript">
								function emailOrderTotalsReport(){
									$("#emailSend").html("Sending...");
									$.get("/_ordertotalsreport?tp=email&st='.$start.'&sp='.$stop.'&rc='.urlencode($repContent).'&ft='.urlencode($itmFilter).'",{},function(data){
										alert(data); $("#emailSend").html("Email To Admin");
									});
								}
							</script>
						</div>').'
						<div class="reportDiv">';
						if($repContent=='all'||$repContent=='totals'||$repContent=='shiptotals'){
							$report.='
							<h2>'.$repTitle.$itmFilterTitle.'</h2>
							<table cellpadding="7" cellspacing="0" border="0" width="100%">
								<tr class="rowHead"><td align="center"><strong>Date</strong></td><td align="middle"><strong>Orders</strong></td><td align="middle"><strong>Items</strong></td>
								<td align="middle"><strong>'.($itmFilter?'Items ':'').'Gross'.($itmFilter?'':' Sales').'</strong></td>'.($itmFilter?'':'<td align="middle"><strong>Shipping</strong></td>'.
								($repContent!='shiptotals'?'':'<td><strong>Shipping Details</strong></td>').'<td align="middle"><strong>Tax</strong></td>').'</tr>';
								$inc=0;
								foreach($oData as $oDate => $dData){$inc++;
									$report.='<tr class="row'.($inc%2==0?'Even':'Odd').'"><td align="center">'.$oDate.'</td><td align="middle">'.$dData['orders'].'</td><td align="middle">'.$dData['items'].'</td><td align="right">$'.$dData['gross'].'</td>';
									if(!$itmFilter){
										$report.='<td align="right">$'.(empty($dData['shipping'])?'0':number_format(floatval($dData['shipping']),2,'.',',')).'</td>';
										if($repContent=='shiptotals'){
											$report.='<td>';
											$shipTot=count($dData['shipTypes']);$shipCt=0;
											foreach($dData['shipTypes'] as $shipType => $shipVals){$shipCt++;
												if(intval($shipType)==0){ //use original shipType arrays to increment summary data
													if(!$sumData['shipTypes'][$shipType]){$sumData['shipTypes'][$shipType]=array('orders'=>0,'ship'=>0,'gross'=>0);}
													$sumData['shipTypes'][$shipType]['orders']+=$shipVals['orders'];
													$sumData['shipTypes'][$shipType]['gross']+=str_replace(',','',$shipVals['gross']);
													$sumData['shipTypes'][$shipType]['shipping']+=str_replace(',','',$shipVals['shipping']);
													$sumData['shipTypes'][$shipType]['tax']+=str_replace(',','',$shipVals['tax']);
												}else{ //use shipTypes with prepended integer for display
													$report.='<div style="padding:2px 0px;'.($shipCt<($shipTot/2)?'border-bottom:1px dashed #ccc;':'').'">'.$shipType/*.' / $'.$shipVals['gross']*/.'</div>'; //could add order total and shipping cost values here
												}
											}
											$report.='</td>';
										}
										$report.='<td align="right">$'.(empty($dData['tax'])?'0':number_format(floatval($dData['tax']),2,'.',',')).'</td>';
									}
									$report.='</tr>';
									//update sum totals
									$sumData['orders']+=$dData['orders'];
									$sumData['items']+=$dData['items'];
									$sumData['gross']+=str_replace(',','',$dData['gross']);
									if(!empty($dData['shipping'])){$sumData['shipping']+=str_replace(',','',$dData['shipping']);}
									if(!empty($dData['tax'])){$sumData['tax']+=str_replace(',','',$dData['tax']);}
								}
								//add sum total row
								$report.='<tr class="row'.($inc%2==0?'Even':'Odd').'">'.
								'<td valign="top" align="center" style="border-top:2px solid #000;font-weight:bold;">TOTALS</td>'.
								'<td valign="top" style="border-top:2px solid #000;font-weight:bold;" align="middle">'.$sumData['orders'].'</td>'.
								'<td valign="top" style="border-top:2px solid #000;font-weight:bold;" align="middle">'.$sumData['items'].'</td>'.
								'<td valign="top" style="border-top:2px solid #000;font-weight:bold;" align="right">$'.number_format($sumData['gross'],2,'.',',').'</td>';
								if(!$itmFilter){
									$report.='<td valign="top" style="border-top:2px solid #000;font-weight:bold;" align="right">$'.number_format($sumData['shipping'],2,'.',',').'</td>';
									if($repContent=='shiptotals'){
										$report.='<td style="border-top:2px solid #000;font-weight:bold;">';
										foreach($sumData['shipTypes'] as $shipType => $shipVals){
											$sumData['shipTypes'][$sumData['shipTypes'][$shipType]['orders']." - ".$shipType]=$shipVals;
										}
										krsort($sumData['shipTypes'],SORT_NUMERIC);
										$shipTot=count($sumData['shipTypes']);$shipCt=0;
										foreach($sumData['shipTypes'] as $shipType => $shipVals){$shipCt++;
											if(intval($shipType)>0){
												$report.='<div style="padding:2px 0px;'.($shipCt<($shipTot/2)?'border-bottom:1px dashed #ccc;':'').'">'.$shipType/*.' / $'.number_format($shipVals['gross'],2,'.',',')*/.'</div>';
											}	
										}
										$report.='</td>';
									}
									$report.='<td valign="top" style="border-top:2px solid #000;font-weight:bold;" align="right">$'.number_format($sumData['tax'],2,'.',',').'</td>';
								}
								$report.='</tr>
							</table>';
						}
						if($repContent=='all'||$repContent=='items'){
							$report.='
							<h2>Total Item Sales : '.$oDateRange.$itmFilterTitle.'</h2>
							<table cellpadding="7" cellspacing="0" border="0" width="100%">
								<tr class="rowHead"><td align="center"><strong>Qty</strong></td>'.($_SESSION['masterPrefs']['itemNums']?'<td><strong>Item Number</strong></td>':'').
								'<td><strong>Item Name</strong></td>'.($_SESSION['masterPrefs']['itemMultiOptions']?'<td><strong>Item Option</strong></td>':'').
								($_SESSION['masterPrefs']['reportPmtData']?'<td><strong>Payment</strong></td>':'').
								($_SESSION['masterPrefs']['reportItemTotals']?'<td align="middle"><strong>Item Totals</span></td>':'').'</tr>';
								$inc=0; $itmsCt=0; $itmsTotal=0;
								foreach($iDataRanked as $itms){ 
									ksort($itms,SORT_STRING); 
									foreach($itms as $itm){$inc++;
                              $itmTotal=isset($itm['itemFinalTotal'])?$itm['itemFinalTotal']:$itm['itemTotal'];
										$itmsTotal+=$itmTotal;
										$itmsCt+=$itm['qty'];
										$report.='<tr class="row'.($inc%2==0?'Even':'Odd').'"><td align="center">'.$itm['qty'].'</td>'.($_SESSION['masterPrefs']['itemNums']?'<td>'.$itm['itemNum'].'</td>':'').
										'<td>'.$itm['title'].'</td>'.($_SESSION['masterPrefs']['itemMultiOptions']?'<td'.(!$itm['optTitle']?' style="color:#ccc;"':'').'>'.($itm['optTitle']?$itm['optTitle']:'--').'</td>':'').
										($_SESSION['masterPrefs']['reportPmtData']?'<td>'.($itm['pmtData']?implode('<br />',$itm['pmtData']):'--').'</td>':'').
										($_SESSION['masterPrefs']['reportItemTotals']?'<td align="right">$'.number_format($itmTotal,2,'.',',').'</td>':'').'</tr>';
									}	
								}
								//add sum total row
								$report.='<tr class="row'.($inc%2==0?'Even':'Odd').'">'.
								'<td align="center" style="border-top:2px solid #000;font-weight:bold;">'.$itmsCt.'</td>'.
								'<td style="border-top:2px solid #000;font-weight:bold;">TOTAL QTY</td>'.
								($_SESSION['masterPrefs']['itemNums']?'<td style="border-top:2px solid #000;font-weight:bold;">&nbsp;</td>':'').
								($_SESSION['masterPrefs']['itemMultiOptions']?'<td style="border-top:2px solid #000;font-weight:bold;">&nbsp;</td>':'').
								($_SESSION['masterPrefs']['reportPmtData']?'<td style="border-top:2px solid #000;font-weight:bold;">&nbsp;</td>':'').
								($_SESSION['masterPrefs']['reportItemTotals']?'<td style="border-top:2px solid #000;font-weight:bold;" align="right">$'.number_format($itmsTotal,2,'.',',').'</td>':'').
								'</tr>';
							$report.='</table>';
						}
						$report.='
						</div>
					</div>
				</td></tr>
			</table>
		</body>
		</html>';
		if($tp=='html'){print $report;}
		elseif($tp=='email'){
			$GLOBALS['Recipient']=clientData("mailTo_storeOrderTotalsAlerts");		
			$GLOBALS['Subject']=$repTitle;
			$GLOBALS['Message']=orderTotalsReport('txt',0,$start,$stop,$repContent,$itmFilter);
			$GLOBALS['htmlMsg']=prepEmailContent($report,0);
			$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
			if(!$cron){print $mRes?'Order Totals report sent to '.clientData("mailTo_storeOrderTotalsAlerts"):'Sorry, unable to email report';}
			#else{error_log('ZubazOrderTotalsReportEmailTriggered sent to: '.$GLOBALS['Recipient']);}
		}
	}
}

function lowInventoryReport($tp='txt',$cron=0){ //tp = txt, html, pdf, email
	//generate a summary report of all store items that are currently at or below the low inventory level, and at or below the out inventory level
	$repData=array(); $ckPrefix=array('no','low');
	$repData['lowInvAlertLevel']=intval($_SESSION['masterPrefs']['inventoryAlertGlobal']?$_SESSION['masterPrefs']['inventoryAlertGlobal']:0);
	$repData['noInvAlertLevel']=intval($_SESSION['masterPrefs']['inventoryHideGlobal']?$_SESSION['masterPrefs']['inventoryHideGlobal']:0);
	$repData['repTitle']=html_entity_decode(($_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle']),ENT_COMPAT,'UTF-8').' Low Inventory Report  :  '.date("n/j/y - g:ia",time());
	$repData['noInvTitle']='Out Of Stock Items (inventory at'.($repData['noInvAlertLevel']>0?' or below':'').' '.$repData['noInvAlertLevel'].')';
	$repData['lowInvTitle']='Low Inventory Items (inventory between '.($repData['noInvAlertLevel']+1).' and '.$repData['lowInvAlertLevel'].')';
	$repData['noInvNoItemsTitle']='** No items are currently at the out of stock alert level **';
	$repData['lowInvNoItemsTitle']='** No items are currently at the low inventory alert level **';
	$repData['noInvItems']=array(); $repData['lowInvItems']=array();
	//check for low and out of stock items - NOTE if this site has sub-options, then need to check invArrays as well as overall inventory level
	foreach($ckPrefix as $c){
		$qStr="SELECT * FROM `_estore_items` WHERE `approved`='1' AND `itemType`='physical'".($c=='low'?" AND `inventory`>'".$repData['noInvAlertLevel']."'":"")." AND (`inventory`<='".$repData[$c.'InvAlertLevel']."'";
		if($_SESSION['masterPrefs']['itemMultiOptions']){
			$lowCt=$c=='low'?($repData['noInvAlertLevel']+1):0;
			for($i=$lowCt;$i<=$repData[$c.'InvAlertLevel'];$i++){/*error_log('c='.$c.', i='.$i);*/$qStr.=" OR `invArray` LIKE '%\"inventory\";i:".$i.";%'";}
		}
		$qStr.=") AND `myimg_main`!=''";
		#error_log($qStr);
		$qRes=processDB('query',$qStr);
		while($qRow=processDB('assoc',$qRes)){
			//if this item does NOT have invArray values, then add the main item data
			if(!$qRow['invArray']){
				$repData[$c.'InvItems'][$qRow['inventory'].'.'][]=array('inventory'=>$qRow['inventory'],'itemNum'=>$qRow['itemNum'],'title'=>$qRow['title'],'optTitle'=>'');
			}else{ //if this item DOES have invArray values, check each individual option for inventory status
				$invArray=unserialize($qRow['invArray'],['allowed_classes'=>false]);
				foreach($invArray as $t => $i){ #'rID','order','title','inventory','price','dir','saleCat'
					if($i['inventory']<=$repData[$c.'InvAlertLevel']&&($c=='no'||$i['inventory']>$repData['noInvAlertLevel'])){
						$repData[$c.'InvItems'][$i['inventory'].'.'][]=array('inventory'=>$i['inventory'],'itemNum'=>($i['itemNum']?$i['itemNum']:$qRow['itemNum']),'title'=>$qRow['title'],'optTitle'=>strip_tags($qRow['optsTitle']).' '.$i['title']);
					}
				}
			}
		}
		#error_log($c); foreach($repData[$c.'InvItems'] as $k => $v){error_log($k);}
		ksort($repData[$c.'InvItems'],SORT_NUMERIC);
	}
	$report="";
	if($tp=='txt'){
		$sDiv="-------------------------------------------";
		$report.=$sDiv."\n".$repData['repTitle']."\n".$sDiv."\n\n";
		foreach($ckPrefix as $c){
			$report.="\n\n".$repData[$c.'InvTitle']."\n".$sDiv."\n";
			if(count($repData[$c.'InvItems'])<=0){
				$report.=$repData[$c.'InvNoItemsTitle']."\n";
			}else{
				foreach($repData[$c.'InvItems'] as $itms){
					foreach($itms as $itm){
						$report.="(".$itm['inventory'].") ".($_SESSION['masterPrefs']['itemNums']?$itm['itemNum'].' : ':'').$itm['title'].($itm['optTitle']?' > '.$itm['optTitle']:'')."\n\n";
					}	
				}
			} 
		}
		return $report;
	}elseif($tp=='html'||$tp=='email'){
		$report.='<!DOCTYPE HTML>
		<html>
		<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		'.($tp=='email'?'':'<script type="text/javascript" src="/_js/jquery/jquery-1.8.3.min.js"></script>').'
		<title>'.$repData['repTitle'].'</title>
		<style type="text/css">
			body{margin:0;font-size:13px;line-height:1.3em;font-family: Helvetica, Arial, sans-serif;color: #313234;}
			a{color:#990000;text-decoration:none;}
			a:hover{text-decoration:underline;}
			h2{font-size:20px;line-height:1em;}
			h4{font-size:15px;line-height:1em;}
			p{color:green;}
			table{border-collapse:collapse;empty-cells:show;background:#fff;}
			td{empty-cells:show;border:1px solid #ddd;color:#494040;font-size:13px;}
			.encloseDiv{width:700px;max-width:96%;margin-left:auto;margin-right:auto;text-align:left;}
			.reportDiv{background:#fafafa;padding:5px 20px 20px 20px;border:1px solid #ddd;}
			.printDiv{padding:10px 0px 11px 0px;}
			.rowEven{background:#f8fafc;}
			.rowHead{background:#f1f1f1;}
			@media print{
				body,td{font-size:11px;}
				.reportDiv{border:none;background:none;}
				.printDiv{display:none;}
			}
		</style>
		</head>
		<body>
			<table width="100%" border="0" cellpadding="0" cellspacing="0">
				<tr><td width="100%" align="center" style="padding:'.($tp=='email'?'2':'').'0px 20px '.($tp=='email'?'2':'').'0px 20px;border:none;">
					<div class="encloseDiv">'.($tp=='email'?'':'
						<div class="printDiv">
							<a href="javascript:void(0);" onclick="window.print();"><img src="/_images/shared/icon_printer2.gif" style="margin-right:6px;position:relative;top:2px;" border="0" />Print Report</a>
							&nbsp;&nbsp;|&nbsp;&nbsp; <a href="javascript:void(0);" onclick="emailInventoryReport();"><img 
							src="/_images/shared/icon_email2.png" style="margin-right:6px;position:relative;top:2px;" border="0" /><span id="emailSend">Email To Admin</span></a>
							<script type="text/javascript">
								function emailInventoryReport(){
									$("#emailSend").html("Sending...");
									$.get("/_inventoryreport?tp=email",{},function(data){
										alert(data); $("#emailSend").html("Email To Admin");
									});
								}
							</script>
						</div>').'
						<div class="reportDiv">
							<h2>'.$repData['repTitle'].'</h2>';
							foreach($ckPrefix as $c){
								$report.='<h4>'.$repData[$c.'InvTitle'].'</h4>';
								if(count($repData[$c.'InvItems'])<=0){
									$report.='<p>'.$repData[$c.'InvNoItemsTitle'].'</p>';
								}else{
									$report.='<table cellpadding="7" cellspacing="0" border="0" width="100%">
									<tr class="rowHead"><td align="center"><strong>Inventory</strong></td>'.($_SESSION['masterPrefs']['itemNums']?'<td><strong>Item Number</strong></td>':'').
									'<td><strong>Item Name</strong></td>'.($_SESSION['masterPrefs']['itemMultiOptions']?'<td><strong>Item Option</strong></td>':'').'</tr>';
									$inc=0;
									foreach($repData[$c.'InvItems'] as $itms){
										foreach($itms as $itm){$inc++;
											$report.='<tr class="row'.($inc%2==0?'Even':'Odd').'"><td align="center">'.$itm['inventory'].'</td>'.($_SESSION['masterPrefs']['itemNums']?'<td>'.$itm['itemNum'].'</td>':'').'<td>'.$itm['title'].
											'</td>'.($_SESSION['masterPrefs']['itemMultiOptions']?'<td'.(!$itm['optTitle']?' style="color:#ccc;"':'').'>'.($itm['optTitle']?$itm['optTitle']:'--').'</td>':'').'</tr>';
										}	
									}
									$report.='</table>';
								} 
							}
							$report.='
						</div>
					</div>
				</td></tr>
			</table>
		</body>
		</html>';
		if($tp=='html'){print $report;}
		elseif($tp=='email'){
			$GLOBALS['Recipient']=clientData("mailTo_storeInventoryAlerts");	
			$GLOBALS['Subject']=$repData['repTitle'];
			$GLOBALS['Message']=lowInventoryReport('txt');
			$GLOBALS['htmlMsg']=prepEmailContent($report,0);
			$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
			if(!$cron){print $mRes?'Inventory report sent to '.clientData("mailTo_storeInventoryAlerts"):'Sorry, unable to email report';}
		}
	}
}

function waitingOrdersReport(){
	#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
	//reset variables
	$curTime=time();
	$waitDays=intval($_SESSION['masterPrefs']['ordersWaitingInt']?$_SESSION['masterPrefs']['ordersWaitingInt']:3);
	//one day = 86400 seconds
	$firstAlertTime=86400*$waitDays;
	//repeat the alert every day after waiting the initial waitDays
	$repeatAlertTime=86400;
   $waitAlerts=array(); //10-7-23 HODAG - if canada orders are separately processed, send any late alerts there first since the alert time will be set during the "ALL" alerts step
   if((accessData('estoreSetup','canadaShipping')||accessData('estoreSetup','globalShipping')) && accessData('estoreSetup','canadaSeparateProcessing')){
      $waitAlerts[" AND `shipping` LIKE '%s:6:\"Canada\";%'"]=clientData("mailTo_storeAlertsCanada");
   }
   $waitAlerts['ALL']=clientData("mailTo_storeWaitingAlerts");
   //generate alerts as needed
   foreach($waitAlerts as $aFilters => $aRecips){
      $alertMsg="";
      //check for any stalled orders - ONLY check once per day (last alert time is at least a day ago)
      #$checkList=array("processed"=>array("processDate","submitDate"),"shipped"=>array("shipDate","submitDate"));
      $checkList=array("shipped"=>array("shipDate","submitDate"));
      $q="SELECT * FROM `_estore_transactions` WHERE `shipDate`='0' AND `shipOrder`='1' AND `deleted`!='1' AND `pmtStatus`!='unconfirmed' AND `pmtStatus`!='pending' AND `pmtStatus`!='void' AND `alertDate`<='".(time()-86400)."'".($aFilters!='ALL'?$aFilters:''); #error_log($q);
      $res=processDB('query',$q);
      //now see if any order has been waiting more than the max allowed time at the processing or shipping stage
      while($row=processDB('assoc',$res)){
         foreach($checkList as $checkName => $checkRows){
            if(!$row[$checkRows[0]] && $row[$checkRows[1]]!='0' && ($curTime-$row[$checkRows[1]])>=$firstAlertTime){
               //this order has waited too long, so alert the admin person
               //HOWEVER, if an alert has already gone out today, wait for the repeat alert interval before sending another alert
               if(!$row["alertDate"] || ($curTime-$row["alertDate"])>$repeatAlertTime){
                  $alertMsg.="\n\n".ucfirst($row['pmtType'])." # ".$row["orderID"]." has not been ".$checkName;
                  //update the alertDate field during the ALL alert step
                  if($aFilters=='ALL'){$res2=processDB('query',"UPDATE `_estore_transactions` SET `alertDate`='".time()."' WHERE `id`='".$row["id"]."' LIMIT 1");}
               }
               //if we've triggered an alert, then exit this foreach loop (even if no alert is sent because of the repeat alert timeout)
               break;
            }
         }
      }	
      
      //finally, if we are sending any alerts, call the email_send scripts here
      if($alertMsg!=""){
         //append info for the admin
         $alertMsg="The following online orders have been waiting for over ".$waitDays." days:\n".$alertMsg."\n\n\nPlease login to the ".siteHostURL()." admin to complete these orders."; #error_log('alertMsg: '.$alertMsg);
         //now send the alert			
         $GLOBALS['Recipient']=$aRecips;	
         $GLOBALS['Subject']='ALERT: '.$_SERVER['HTTP_HOST'].' Online Order Delays - '.date("n/j/y");
         $GLOBALS['Message']=$alertMsg;
         #$priority=1;
         $mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
      }
   } //close waitAlerts loop
}

function subscriptionAutoTxns($acctID=0,$noUsrAlert=0,$adminUsr=0){ #error_log('subscriptionAutoTxns, acctID: '.$acctID.', noUsrAlert: '.$noUsrAlert.', adminUsr: '.$adminUsr); //3-12-23 - updated 9-9-26 DBH
   $reorderFreq=pmtFreqTitles(); $renewalFreq=array('Monthly_'=>'Monthly'); if($_SESSION['masterPrefs']['memCostAnnual']){$renewalFreq['Annual_']='Annual';}
   //if a specific account ID was provided, check for any active subscriptions that have a nextDate in the past and update the nextDate to today and attempt to run the order again - let failCt continue to increment to keep a history
   if($acctID){
              #error_log("UPDATE `_estore_subscriptions` SET `nextDate`=".strtotime('today').",`failDate`=0,`failMsg`='' WHERE `endDate`=0 AND `nextDate`<".strtotime('today')." AND `acctID`=".intval($acctID));
      processDB('query',"UPDATE `_estore_subscriptions` SET `nextDate`=".strtotime('today').",`failDate`=0,`failMsg`='' WHERE `endDate`=0 AND `nextDate`<".strtotime('today')." AND `acctID`=".intval($acctID)); //9-9-926 REMOVE failDate check, but still SKIP subscriptions with endDate
      if($adminUsr){sessionAcctSetup($acctID);}//make sure the current transaction is tied to the current user account - this will ONLY be active during the transaction
   }
   //next check for any subscriptions due for renewal today, for all users or current account only
                 #error_log("SELECT * FROM `_estore_subscriptions` WHERE `endDate`=0 AND `nextDate`>=".strtotime('today')." AND `nextDate`<".(strtotime('tomorrow')-7200).($acctID?" AND `acctID`=".intval($acctID):"")." ORDER BY `id` DESC");
   $sRes=processDB('query',"SELECT * FROM `_estore_subscriptions` WHERE `endDate`=0 AND `nextDate`>=".strtotime('today')." AND `nextDate`<".(strtotime('tomorrow')-7200).($acctID?" AND `acctID`=".intval($acctID):"")." ORDER BY `id` DESC");
   while($sRow=processDB('assoc',$sRes)){ #error_log('check subscription:');errorLogArray($sRow);
      if(!$uRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`=".intval($sRow['acctID'])." AND `approved`=1")){continue;} //skip if user account is not available
      $oRow=!$sRow['orderID']?array():processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `orderID`='".escapeString($sRow['orderID'])."'"); //retrieve original order details if possible for use below
      $item=unserialize($sRow['item'],['allowed_classes'=>false]); 
      if($item['pmtDelay']){unset($item['pmtDelay']);} //remove any pmtDelay values if they exist (initial membership)
      if($sRow['pmtType']=='renewal'){$item['notes']='';} //remove membership renewal note about start date, interval and cost - that's include in the line-item title
      #if($item['notes']&&strpos($item['notes'],' beginning')!==false){$item['notes']=explode(' beginning',$item['notes'],2);$item['notes']=$item['notes'][0];}
      $membership=$item['itemType']=='membership'?1:0; //shortcut variable
      $sbTitle=$sRow['pmtType']=='renewal'?'Renewal':(stripos($_SESSION['masterPrefs']['reorderCartNote'],'AutoShip')!==false?'AutoShip':'Reorder');
      $freqList=$sRow['pmtType']=='reorder'?$reorderFreq:$renewalFreq;
      $curFreqTitle=$freqList[$sRow['pmtFreq'].'_'];
      $initTotal=$itmTotal=floatval($sRow['pmtTotal']); //start with saved price
      //calculate cost of this reorder
      if($membership){ //membership pricing setup - use current if requested and available - NO discounts on membership renewals
         if($_SESSION['masterPrefs']['memRenewalPrice']=='current'&&$_SESSION['masterPrefs']['memCost'.$sRow['pmtFreq']]){$initTotal=$itmTotal=floatval($_SESSION['masterPrefs']['memCost'.$sRow['pmtFreq']]);}
      }else{ //store item pricing setup
         $itemUnavailable=0;
         if(!$itmRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".intval($item['id'])."' LIMIT 1")){$itemUnavailable=1;} //item no longer exists
         elseif(empty($itmRow['autoReorderAlways'])){ //if item reorder requires available inventory or published item record, check those requirements here 11-21-24 DBH
            if(!$itmRow['approved']){$itemUnavailable=1;} //unpublished
            elseif($_SESSION['masterPrefs']['trackInventory'] && !$itmRow['inventory']){$itemUnavailable=1;} //no inventory available
         }
         if($itemUnavailable){ //item is no longer available so kill this reorder record
            $sRes2=processDB('query',"UPDATE `_estore_subscriptions` SET `endDate`=".time()." WHERE `id`=".intval($sRow['id']));
            //send admin and user alert to the missing item and cancelled subscription
            $GLOBALS['Subject']='ALERT: '.$_SESSION['masterPrefs']['orgTitle'].' Subscription '.$sbTitle.' Failed - item no longer available';
            $GLOBALS['Message']="Hi ".$uRow['firstName'].",\n\nAn attempt to process the following subscription ".strtolower($sbTitle)." has failed:\n\n".
            "Item: ".$sRow['title']."\n\n".$curFreqTitle."\n\nThis item is no longer available and your subscription has been automatically cancelled.  We apologize for any inconvenience.";
            $GLOBALS['Sender']=clientData("mailFrom_def");
            $GLOBALS['Recipient']=decryptData(accessData('encstr'),$uRow['eAdd']).','.clientData('mailTo_error');
            $GLOBALS['htmlMsg']=addHTMLEmailTemplate($GLOBALS['Message'],'Item No Longer Available');
            $mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
            continue; //dont run any code below
         }
         //update with current pricing for this auto order item
         if($_SESSION['masterPrefs']['reorderPrice']=='current'){
            $item['price']=$itmRow['price']; $item['salePrice']=$itmRow['salePrice']; $item['onSale']=$itmRow['onSale'];
            $initTotal=$itmTotal=floatval($itmRow['onSale']&&$itmRow['salePrice']?$itmRow['salePrice']:$itmRow['price'])*($item['qty']?intval($item['qty']):1);
         }
         //include possible reorder discount
         if($_SESSION['masterPrefs']['reorderDiscount']){
            $itmTotal-=($itmTotal*(intval($_SESSION['masterPrefs']['reorderDiscount'])/100));
         }
         //include possible member discount
         if($_SESSION['masterPrefs']['memDiscount'] && $uRow['memExpDate']>time()){
            $memDisc=accessData('accountMemberCustomDiscount') && $uRow['memDiscount']?$uRow['memDiscount']:$_SESSION['masterPrefs']['memDiscount'];
            $itmTotal-=($itmTotal*(intval($memDisc)/100));
         }
      }
      //construct an auto order
      $cCart='cart';
      //populate order owner from user account
      $_SESSION[$cCart]=array();
      $_SESSION[$cCart]['email']=$uRow['eAdd'];
      $_SESSION[$cCart]['firstName']=$uRow['firstName'];
      $_SESSION[$cCart]['lastName']=$uRow['lastName'];
      $_SESSION[$cCart]['taxID']=$uRow['taxID'];
      $_SESSION[$cCart]['company']=$uRow['company'];
      $_SESSION[$cCart]['shipping']=$uRow['shipping']?unserialize($uRow['shipping'],['allowed_classes'=>false]):array(); //unpack the shipping data - SHOULD shipping from original order be used instead?
      $_SESSION[$cCart]['billing']=$uRow['billing']?unserialize($uRow['billing'],['allowed_classes'=>false]):array(); //unpack the billing data

      //grab a few values from original order if available
      $_SESSION[$cCart]['orderID']=createIncID('S');
      $_SESSION[$cCart]['pmtPath']=$cCart; 
      $_SESSION[$cCart]['pmtCurrency']=$oRow['pmtCurrency']?$oRow['pmtCurrency']:'USD';
      $_SESSION[$cCart]['pmtMethod']=$oRow['pmtMethod']&&$oRow['pmtMethod']!='nocharge'?$oRow['pmtMethod']:'cc';
      $_SESSION[$cCart]['pmtType']=$oRow['pmtType']?$oRow['pmtType']:'order';
      $_SESSION[$cCart]['pmtStatus']=$membership?'sale':($_SESSION['masterPrefs']['pmtProcessType']?$_SESSION['masterPrefs']['pmtProcessType']:'auth'); //use default pmtStatus
      
      //gateway payment access values to be used by gateway (anet)
      $_SESSION[$cCart]['autoTxn']=1;
      $_SESSION[$cCart]['acctID']=$uRow['id'];
      $_SESSION[$cCart]['autoID']=$uRow['gatewayPID']; //gateway payment ID saved with order details (anet)
      $_SESSION[$cCart]['gatewayUID']=$uRow['gatewayUID'];
      $_SESSION[$cCart]['gatewayPID']=$uRow['gatewayPID'];
      $_SESSION[$cCart]['gatewayCID']=$uRow['gatewayCID']; //this will be decrypted when needed in gateway script
     
      //update item details and move item data into cart items array
      $item['itemTotal']=number_format($initTotal,2,'.','');
      $item['itemFinalTotal']=number_format($itmTotal,2,'.','');
      $_SESSION[$cCart]['items']=array('item'.($membership?'Membership':$item['id'])=>$item);
      $_SESSION[$cCart]['itemCount']=1;
      //update intitial totals
      $_SESSION[$cCart]['cartTotal']=number_format($initTotal,2,'.','');
      $_SESSION[$cCart]['promoCode']['value']=$initTotal<=$itmTotal?0:number_format(($initTotal-$itmTotal),2,'.','');
      $_SESSION[$cCart]['promoCode']['code']=$initTotal<=$itmTotal?'':($_SESSION['masterPrefs']['memDiscount'] && $uRow['memExpDate']>time()?'MEMBER DISCOUNT':strtoupper($sbTitle));
      $_SESSION[$cCart]['subTotal']=number_format($itmTotal,2,'.',''); #error_log('initTotal: '.$initTotal.', final itmTotal: '.$itmTotal);
      $_SESSION[$cCart]['taxableTotal']=$item['noSalesTax']?0:number_format($itmTotal,2,'.','');
      //retrieve shipping options if needed - take the first available options - could be free or standard
      $_SESSION[$cCart]['shipOrder']=$membership?0:1;
      if($_SESSION[$cCart]['shipOrder']){
         $_SESSION[$cCart]['cartWeightTotal']=$item['weight']?$item['weight']*$item['qty']:0;
         if($_SESSION['masterPrefs']['freeShipReorders']=='yes'){$_SESSION[$cCart]['promoCode']['useFreeShip']=1;}
         $updateShip=1; require($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-shippingCalc.php");
         if($_SESSION[$cCart]['shipOpts']){
            foreach($_SESSION[$cCart]['shipOpts'] as $sk => $sv){
               $_SESSION[$cCart]['shipSelect']=$sk;
               $_SESSION[$cCart]['shipTotal']=number_format(floatval($sv),2,'.',''); 
               break; //only retrieve first option
            }
         }
      }
      #print '<pre>'; print_r($_SESSION[$cCart]); print '</pre>'; exit;
      //now calculate any sales tax and order total
      $updateShip=0; require($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-updateTotals.php");

      #error_log("cart:");errorLogArray($_SESSION[$cCart]); 
      #unset($_SESSION[$cCart]); continue;

      ### 10-08-26 DBH - inject some code here to see if this recurring transaction has already been processed, by comparing purchased items serialized array with existing recurring orders from this user in the past hour
      ### account 8066 had 3 recurring orders go through at once - user was on an iPhone
      ### CODE ###
      ############

      //process transaction
      #function gatewayPmtProcess($pmtPath,$pmtMethod,$pmtStatus="",$orderID="",$txnID="",$custID="",$gwAction="",$uActID="",$args=array()){
      $processRes=gatewayPmtProcess($cCart,$_SESSION[$cCart]['pmtMethod'],$_SESSION[$cCart]['pmtStatus'],$_SESSION[$cCart]['orderID'],0,0,'pmtProcessAuto',$_SESSION[$cCart]['acctID']);
      #error_log('gatewayPmtProcess: ');errorLogArray($processRes);
      //record the transaction in the local database (inventory management also happens in this function)
      if($processRes[0]=='success'){
         if($processRes[3]&&$processRes[3]!=$_SESSION[$cCart]['pmtStatus']){$_SESSION[$cCart]['pmtStatus']=$processRes[3];} //if the processRes has a 4th element - it will be a revised payment status
         $processRes=recordTransaction($processRes[2],$_SESSION[$cCart]['orderID'],$_SESSION[$cCart]['pmtMethod'],$_SESSION[$cCart]['pmtType'],$_SESSION[$cCart]['pmtPath']);
      }
      #error_log('recordTransaction: ');errorLogArray($processRes);
      //if the transaction process has been successful update the subscription table
      if($processRes[0]=='success'){
         $addTime=pmtFreqDecode($sRow['pmtFreq']); $nextDate=strtotime("+".$addTime[0]." ".$addTime[1],strtotime('today')); #error_log('addTime: +'.$addTime[0]." ".$addTime[1], nextDate: '.$nextDate);
                           #error_log("UPDATE `_estore_subscriptions` SET `txnCt`=txnCt+1, `failDate`='0', `nextDate`='".$nextDate."' WHERE `id`='".$sRow['id']."' LIMIT 1");
         if(!$res2=processDB('query',"UPDATE `_estore_subscriptions` SET `txnCt`=txnCt+1, `failDate`=0, `nextDate`=".$nextDate.", `tStamp`=".time()." WHERE `id`=".$sRow['id']." LIMIT 1")){
            $GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Subscription Txn Alert: unable to update subscription record - ".date("n/j/y g:ia");
            $GLOBALS['Message']="New recurring subcription transaction completed, but unable to update subscription record.\n\nSubscription Record ID: ".$sRow['id']."\n\nNew Order ID: ".$_SESSION[$cCart]['orderID'];
            $mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
         }
      }
      //if the order was recorded successfully, reduce the available inventory of the purchased items if required - NOTE that we do NOT track any inventory reduction failure here
      if($processRes[0]=='success'){/*$processRes=*/reduceInventory($_SESSION[$cCart]['items'],'onsite',$processRes);}
      #error_log("reduceInventory done");
      //update the user account if needed - NOTE that this may ADD to the processRes values, but will NOT replace it, however this is IGNORED here since this is an automated action and no returned message is displayed
      if($processRes[0]=='success'){/*$processRes=*/updateTxnUserAcct($_SESSION[$cCart]['orderID'],($adminUsr?'admin':'onsite'),$processRes);}
      #error_log("updateTxnUserAcct done"); 
      //generate user and admin receipt email - NOTE that this may ADD to the processRes values, but will NOT replace it, however this is IGNORED here since this is an automated action and no returned message is displayed
      if($processRes[0]=='success'){/*$processRes=*/generateTxnEmail('receipt','orderID',$_SESSION[$cCart]['orderID'],$processRes);}
      #error_log("generateTxnEmail done");
      
      //if failure, alert both admin and customer - point customer back to user account to update payment
      //also set the failDate and failCt and failMsg in the user's account
      if($processRes[0]!='success'){#error_log('process failed, send alert');
         processDB('query',"UPDATE `_estore_subscriptions` SET `failDate`=".time().", `failCt`=failCt+1, `failMsg`='".escapeString($processRes[1])."' WHERE `id`=".$sRow['id']." LIMIT 1");
         if(!$noUsrAlert && strpos($processRes[1],'Error E00013')===false){//DONT send an alert for anet error E00013 - "Amount is invalid" - this is a programming issue, and will be noted in gateway error email to admin
            $priority=1; $loginURL=siteHostURL()."?acctlogin=1"; $htmlMsg=htmlEmailTemplateAvailable();
            $GLOBALS['Subject']='ALERT: '.$_SESSION['masterPrefs']['orgTitle'].' Subscription '.$sbTitle.' Failed - Attention Required';
            $GLOBALS['Message']="Hi ".$uRow['firstName'].",\n\nAn attempt to process the following subscription ".strtolower($sbTitle)." has failed:\n\n".
            "Item: ".$sRow['title']."\n\n".$sbTitle.': '.$curFreqTitle.($processRes[1]?"\n\nFailure message: ".str_replace('<br />',"\n",$processRes[1]):'').
            "\n\n------------------------------------------\n\nPlease log in to your ".$_SERVER['HTTP_HOST']." user account and click ".($htmlMsg?'<br /><strong><em>':'').'"Update payment information"'.($htmlMsg?'</em></strong>':'').'.'.
            "\n\n".($htmlMsg?'<strong><a href="'.$loginURL.'">':'').$loginURL.($htmlMsg?'</a></strong>':'')."\n\nYou can also modify or cancel your subscriptions in your user account.";
            $GLOBALS['Sender']=clientData("mailFrom_def");
            $GLOBALS['Recipient']=decryptData(accessData('encstr'),$uRow['eAdd']).','.clientData('mailTo_error');
            $GLOBALS['htmlMsg']=addHTMLEmailTemplate($GLOBALS['Message'],'Subscription '.$sbTitle.' Failed');
            $mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
         }
      }

      //clear the cart session for next loop regardless of outcome above
      unset($_SESSION[$cCart]);
   } //end while loop 
   if($acctID && $adminUsr){clearUserAcct();}//if user login was specifically requested, log out the user account here
}

function rewardsAutoTxns($acctID=0){ #error_log('rewardsAutoTxns'); //11-6-23 DBH
   $rRows=array(); $uRows=array(); $today=strtotime(date("n/j/y",time())); #error_log('today tStamp: '.$today.', date: '.date("n/j/y",$today));
   $hardStart=accessData('accountMemberRewardsStartDate'); //optional hard start date - and memStartDate before this is moved up to this date
   //check for any active rewards records
   $rRes=processDB('query',"SELECT * FROM `_estore_sub_rewards` WHERE `approved`='1' ORDER BY `week` ASC");
   while($rRow=processDB('assoc',$rRes)){
      $rRow['used']=!$rRow['used']?array():explode(',',$rRow['used']);
      $rRows[]=$rRow;
   }
   if(!$rRows){return;} //if rewards are available, create a list of subscribers and start dates for checking agains rewards
   $uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `memStartDate`>'0' AND `memExpDate`>'".time()."' AND (`country`='United States' OR `country`='US')");
   while($uRow=processDB('assoc',$uRes)){
      if($hardStart && $uRow['memStartDate']<$hardStart){$uRow['memStartDate']=$hardStart;}
      $uRow['memStartDate']=strtotime(date("n/j/y",$uRow['memStartDate'])); //make sure memStartDate is the first second of the day
      $uRows[]=$uRow;
   }
   if(!$uRows){return;} //if rewards and subscribers are available, check for matches
   foreach($rRows as $rRow){
      foreach($uRows as $uRow){ 
         $ckTime=strtotime('+ '.$rRow['week'].' weeks',$uRow['memStartDate']); #error_log('week: '.$rRow['week'].', ckTime: '.$ckTime.', ckTimeDate: '.date("n/j/y",$ckTime));
         if($ckTime==$today && !in_array($uRow['id'],$rRow['used'])){ #error_log('send reward to '.$uRow['firstName'].' '.$uRow['lastName']);
            $pdID=explode('|',$rRow['product']);
            if($pRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".intval(substr($pdID[0],1))."' AND `approved`='1' LIMIT 1")){ //make sure the indicated item exists
               $invArray=array('inv'=>array('inventory'=>$pRow['inventory'],'itemNum'=>$pRow['itemNum'],'itemUPC'=>$pRow['itemUPC']));
               if($_SESSION['masterPrefs']['trackInventory'] && !$_SESSION['sitePanels']['_estore_sub_rewards']['ignoreInventory']){ //make sure inventory is available
                  if($pRow['invType']=='multiple' && $pRow['invArray']){$invArray=unserialize($pRow['invArray'],['allowed_classes'=>false]);}
                  if(!$invArray[$pdID[1]?$pdID[1]:'inv']['inventory']){//include an admin alert email HERE (use break rather than continue since NO product is available)
                     ## ADMIN EMAIL ALERT HERE ##
                     error_log('rewards item out of inventory: '.$rRow['product']); break;
                  } 
                  #error_log('continue: '.$invArray[$pdID[1]?$pdID[1]:'inv']['inventory']);
               }
               //if here we are either not checking inventory or there is enough, so continue
               //construct an auto order
               $cCart='cart';
               $_SESSION[$cCart]=array();
               //populate order owner from user account
               $_SESSION[$cCart]['acctID']=$uRow['id'];
               $_SESSION[$cCart]['email']=$uRow['eAdd'];
               $_SESSION[$cCart]['firstName']=$uRow['firstName'];
               $_SESSION[$cCart]['lastName']=$uRow['lastName'];
               #$_SESSION[$cCart]['shipping']=unserialize($uRow['shipping']?$uRow['shipping']:$uRow['billing'],['allowed_classes'=>false]); 
               $_SESSION[$cCart]['shipping']=$uRow['shipping']?unserialize($uRow['shipping'],['allowed_classes'=>false]):array('address'=>$uRow['address'],'city'=>$uRow['city'],'state'=>$uRow['state'],'country'=>$uRow['country'],'zip'=>$uRow['zip']); 
               $_SESSION[$cCart]['shipping']['firstName']=$uRow['firstName'];
               $_SESSION[$cCart]['shipping']['lastName']=$uRow['lastName'];
               $_SESSION[$cCart]['billing']=array();#$uRow['billing']?unserialize($uRow['billing'],['allowed_classes'=>false]):$_SESSION[$cCart]['shipping'];
               //setup other standard order/cart values
               $_SESSION[$cCart]['orderID']=createIncID('R');
               $_SESSION[$cCart]['pmtPath']=$cCart; 
               $_SESSION[$cCart]['pmtCurrency']='USD';
               $_SESSION[$cCart]['pmtType']='order';
               $_SESSION[$cCart]['pmtMethod']='nocharge';
               $_SESSION[$cCart]['pmtStatus']='nocharge';
               #$_SESSION[$cCart]['autoTxn']=1;

               $_SESSION[$cCart]['items']=array();
               $itemKey='item'.substr($pdID[0],1).($pdID[1]?' '.$pdID[1]:'');
               updateItemStart('add',substr($pdID[0],1),1,$pdID[1],'cart');
               $_SESSION[$cCart]['items'][$itemKey]['itemFinalTotal']=0;
              
               $_SESSION[$cCart]['itemCount']=1;
               $_SESSION[$cCart]['cartWeightTotal']=$pRow['weight'];
               $_SESSION[$cCart]['shipSelect']='Free Shipping';
               $_SESSION[$cCart]['shipOrder']=1;
               $_SESSION[$cCart]['promoCode']['value']=$_SESSION[$cCart]['promoDiscount']=$_SESSION[$cCart]['cartTotal']=$_SESSION[$cCart]['items'][$itemKey]['itemTotal'];
               $_SESSION[$cCart]['promoCode']['code']='MEMREWARD'.$rRow['id'];
               $_SESSION[$cCart]['subTotal']=0; #error_log('initTotal: '.$initTotal.', final itmTotal: '.$itmTotal);
               $_SESSION[$cCart]['taxableTotal']=0;
               $_SESSION[$cCart]['salesTax']=0;
               $_SESSION[$cCart]['shipTotal']=0; 
               $_SESSION[$cCart]['orderTotal']=0;

               $_SESSION[$cCart]['orderPrefs']['noUserEmail']=1; //prevent user email receipt from being sent
               if($rRow['note']){$_SESSION[$cCart]['orderPrefs']['receiptMsg']=$rRow['note'];} //include any custom message for use in the orderPrefs array
               
               #print '<pre>';print_r($_SESSION[$cCart]);print '</pre>';#exit;

               //record the transaction in the local database (inventory management also happens in this function)
               $processRes=recordTransaction("",$_SESSION[$cCart]['orderID'],$_SESSION[$cCart]['pmtMethod'],$_SESSION[$cCart]['pmtType'],$_SESSION[$cCart]['pmtPath']);
     
               //if the order was recorded successfully, reduce the available inventory of the purchased items if required - NOTE that we do NOT track any inventory reduction failure here
               if($processRes[0]=='success'){reduceInventory($_SESSION[$cCart]['items'],'onsite',$processRes);}
               
               //update the user account if needed - NOTE that this may ADD to the processRes values, but will NOT replace it
               #if($processRes[0]=='success'){$processRes=updateTxnUserAcct($_SESSION[$cCart]['orderID'],'onsite',$processRes);}
      
               //generate user and admin receipt email - any returned processRes value can be ignored
               if($processRes[0]=='success'){generateTxnEmail('receipt','orderID',$_SESSION[$cCart]['orderID'],$processRes);}
               
               //lastly, if the process has been successful update the subscriber rewards table
               if($processRes[0]=='success'){
                  $ruRow=processDB('queryAssoc',"SELECT `used` FROM `_estore_sub_rewards` WHERE `id`='".$rRow['id']."' LIMIT 1");
                  if(!$res2=processDB('query',"UPDATE `_estore_sub_rewards` SET `used`='".escapeString($ruRow['used'].($ruRow['used']?',':'').$uRow['id'])."' WHERE `id`='".$rRow['id']."' LIMIT 1")){
                     $GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Subscriber Rewards Alert: unable to update rewards record - ".date("n/j/y g:ia");
                     $GLOBALS['Message']="New rewards order has been placed but unable to record this order in the subscriber rewards record.\n\nRewards Record ID: ".$rRow['id']."\n\nNew Order ID: ".$_SESSION[$cCart]['orderID'];
                     $mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
                  }
               }

               //clear the cart session for next loop regardless of outcome above
               unset($_SESSION[$cCart]); 

            }
         }
      }
   }
} 

function estoreAutoTxns(){ #error_log('in estoreAutoTxns'); OLDER full order auto transaction using local saved payment data
	//make sure a payment decryption key is available
	$fname=explode('.',$_SERVER['HTTP_HOST']); $fname=$fname[0]!='www'?$fname[0]:$fname[1]; $fpath=accessData('slk').$fname.'.php'; #error_log($fpath);
	if(!is_file($fpath)){#error_log('is file');
		$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Recurring Txn Alert: unable to locate slk - ".date("n/j/y g:ia");
		$GLOBALS['Message']="While attempting to check for recurring order transactions the slk file could not be located.";
		$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
	}else{
		require_once($fpath); //include ioncube encoded decryption key - $maPswd
		@$maPswd=decryptData(accessData('encstr'),base64_decode($maPswd)); //decrypt and unencode key
		if(!$maPswd){ //continue if key is available
			$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Recurring Txn Alert: unable to decrypt slk - ".date("n/j/y g:ia");
			$GLOBALS['Message']="While attempting to check for recurring order transactions the slk data could not be decrypted.";
			$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
		}else{
			//check for any user account associated reorder transactions whose pmtWithdrawal date is today or earlier - only check completed and NOT deleted or recur ended transactions with cc or eft pmt methods
			@$oRes=processDB('query',"SELECT * FROM `_estore_transactions` WHERE `acctID`!='' AND `pmtFreqType`='reorder' AND `pmtFrequency`!='' AND `pmtWithdrawal`!='' AND (`pmtMethod`='cc' OR `pmtMethod`='eft') AND (`pmtFreqEnd`='' OR `pmtFreqEnd`>'".time()."') AND (`pmtStatus`='sale' OR `pmtStatus`='auth') AND `deleted`!='1'");
			while(@$oRow=processDB('assoc',$oRes)){
				$processRes=array('success','',0); //reset processRes
				if(strtotime($oRow['pmtWithdrawal'])<=time() && accessData($oRow['pmtMethod'].'Process')=='gateway'){ //continue if this is a gateway transaction marked for processing today or earlier
					#error_log('recurring orderID: '.$oRow['orderID']);
					//attempt to retrieve user payment data
					$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `id`='".$oRow['acctID']."' LIMIT 1");
					if(processDB('rowCt',$uRes)){
						$uRow=processDB('assoc',$uRes);
						if($oRow['autoID']){ //if an autoID is available, then this transaction should be handled using a gateway recurring transaction profile, not with local payment data
							
							### CODE HERE - ALERT USER THAT A TRANSACTION MEANT TO BE AUTO-PROCESSED HAS NOT BEEN PROCESSED (will there be a time when auto processes start on-site and bill a gateway profile??) ###
						
						}elseif(!$oRow['autoID'] && !$uRow['apmt']){
							$processRes=array("error","Recurring order payment data not available.",0);
						}else{ //decode the saved payment data
							//now move variables from existing order into new order - make sure to update pmtWithdrawal date to reflect NEXT withdrawal, and set autoTxn=1
							$cCart='cart';
                     $_SESSION[$cCart]=array();
							$_SESSION[$cCart]['autoTxn']=1;
							$_SESSION[$cCart]['autoID']=$oRow['autoID']; //this would be the recurring transaction ID if using a gateway to manage the recurring transactions (ie, paypal)
							$_SESSION[$cCart]['acctID']=$oRow['acctID'];
							$_SESSION[$cCart]['orderID']=createIncID('S');
							
							$_SESSION[$cCart]['shipping']=unserialize($oRow['shipping'],['allowed_classes'=>false]); //unpack the shipping data
							$_SESSION[$cCart]['billing']=unserialize($oRow['billing'],['allowed_classes'=>false]); //unpack the billing data
							$_SESSION[$cCart]['items']=unserialize($oRow['items'],['allowed_classes'=>false]); //unpack the item data
							
							$costs=unserialize($oRow['costs'],['allowed_classes'=>false]); //unpack the costs data
							$_SESSION[$cCart]['cartTotal']=$costs['cartTotal'];
							$_SESSION[$cCart]['promoCode']['value']=$costs['promoDiscount'];
							$_SESSION[$cCart]['autoPromo']['value']=$costs['autoPromoDiscount'];
							$_SESSION[$cCart]['bulkDiscount']['value']=$costs['bulkDiscount'];
							#'bulkDiscPerc'=>$_SESSION[$cCart]['bulkDiscount']['perc']?$_SESSION[$cCart]['bulkDiscount']['perc']:0,
							$_SESSION[$cCart]['subTotal']=$costs['subTotal'];
							$_SESSION[$cCart]['shipSelect']=$costs['shipSelect'];
							$_SESSION[$cCart]['shipTotal']=$costs['shipTotal'];
							$_SESSION[$cCart]['shipPickup']=$costs['shipPickup'];
							$_SESSION[$cCart]['salesTax']=$costs['salesTax'];
							$_SESSION[$cCart]['salesTaxRate']=$costs['salesTaxRate'];
							$_SESSION[$cCart]['salesTaxState']=$costs['salesTaxState'];
							$_SESSION[$cCart]['salesTaxZip']=$costs['salesTaxZip'];
							$_SESSION[$cCart]['salesTaxBreakdown']=$costs['salesTaxBreakdown'];
							$_SESSION[$cCart]['shipSalesTax']=$costs['shipSalesTax'];
							$_SESSION[$cCart]['shipSalesTaxEmbed']=$costs['shipSalesTaxEmbed'];
							#'shipSurcharge'=>$_SESSION[$cCart]['shipSurcharge']?$_SESSION[$cCart]['shipSurcharge']:0,
							$_SESSION[$cCart]['orderTotal']=$costs['orderTotal'];
							
							$_SESSION[$cCart]['email']=$oRow['eAdd'];
							$_SESSION[$cCart]['firstName']=$oRow['firstName'];
							$_SESSION[$cCart]['lastName']=$oRow['lastName'];
							$_SESSION[$cCart]['taxID']=$oRow['taxID'];
							$_SESSION[$cCart]['company']=$oRow['company'];
							
							$_SESSION[$cCart]['howFoundUs']="";
							$_SESSION[$cCart]['shipOrder']=$oRow['shipOrder'];
			
							//only keep item specific bulk discount info - no need to save all the calculation data
							#$bulkDiscount=escapeString(serialize(!$_SESSION[$cCart]['bulkDiscount']['promoBlocked']&&$_SESSION[$cCart]['bulkDiscount']['items']?$_SESSION[$cCart]['bulkDiscount']['items']:array()));
							//ALWAYS add the promo or auto promo code because it may be for some free item that doesn't affect the order or shipping value
							#$bulkCodes=$_SESSION[$cCart]['bulkDiscount']?escapeString(implode('|',$_SESSION[$cCart]['bulkDiscount']['codes'])):"";
							
							$_SESSION[$cCart]['promoCode']['code']=$oRow['promoCode'];
							$_SESSION[$cCart]['autoPromo']['code']=$oRow['autoPromoCode'];
							
							$_SESSION[$cCart]['pmtCurrency']=$oRow['pmtCurrency'];
							$_SESSION[$cCart]['pmtMethod']=$oRow['pmtMethod'];
							$_SESSION[$cCart]['pmtType']=$oRow['pmtType'];
							$_SESSION[$cCart]['pmtPath']=$cCart; #$oRow['pmtPath'];
							$_SESSION[$cCart]['pmtStatus']=$_SESSION['masterPrefs']['pmtProcessType']?$_SESSION['masterPrefs']['pmtProcessType']:'auth'; //use default pmtStatus
							
							$_SESSION[$cCart]['pmtFreqType']=$oRow['pmtFreqType'];
							$_SESSION[$cCart]['pmtFrequency']=$oRow['pmtFrequency'];
							$_SESSION[$cCart]['pmtFreqEnd']=$oRow['pmtFreqEnd'];
							$_SESSION[$cCart]['pmtWithdrawal']=""; //update pmtWithdrawal
							#if(strpos($GLOBALS['db__pmtFrequency'],'Every ')===0){ //retrieve the appropriate interval elements from the frequency text string
								$newFreq=$oRow['pmtFrequency'];
								$newFreqBits=explode(' ',$newFreq); 
								$interval=intval($newFreqBits[1]); 
								$daysPerInt=strpos($newFreq,'Month')!==false?30:(strpos($newFreq,'Week')!==false?7:1);
								$newWithdrawalTime=time()+($interval*$daysPerInt*24*60*60);
								//make sure the new withdrawal date is still in the future
								if($newWithdrawalTime<time()){$newWithdrawalTime=time()+86400;}
								$_SESSION[$cCart]['pmtWithdrawal']=date("n/j/y",$newWithdrawalTime);
							#}
							
							//setup payment options
							switch($oRow['pmtMethod']){
								case 'cc': $pmtKeys=array('ccName','ccType','ccNum','ccExpM','ccExpY'/*,'ccCVV'*/); break;
								case 'eft': $pmtKeys=array('eftAccount','eftRouting'); break;
								default: $pmtKeys=array();
							}
							$apmt=unserialize(decryptData(accessData('encstr'),$uRow['apmt']),['allowed_classes'=>false]);
							foreach($pmtKeys as $k){
								if($apmt[$k]){
									$_SESSION[$cCart][$oRow['pmtMethod']][$k]=encryptData(accessData('encstr'),sslDecode($apmt[$k],$maPswd));
								}else{
									$processRes=array('error',accessData('pmtKeys',$oRow['pmtMethod']).' payment information is missing or incomplete.',0); break;
								}
							}
							
							//process order
							//validate credit card data - NOTE THAT WE WILL NOT HAVE CVV NUMBERS FOR RECURRING ORDERS - its illegal to store these
							if($processRes[0]=='success' && $oRow['pmtMethod']=='cc'){$processRes=validateCC($cCart,1,0,0);}
							//process transaction
							if($processRes[0]=='success'){$processRes=gatewayPmtProcess($cCart,$_SESSION[$cCart]['pmtMethod'],$_SESSION[$cCart]['pmtStatus'],$_SESSION[$cCart]['orderID'],0,0,"",$_SESSION[$cCart]['acctID']);}
							
							//record the transaction in the local database (inventory management also happens in this function)
							if($processRes[0]=='success'){
								if($processRes[3]&&$processRes[3]!=$_SESSION[$cCart]['pmtStatus']){$_SESSION[$cCart]['pmtStatus']=$processRes[3];} //if the processRes has a 4th element - it will be a revised payment status
								$processRes=recordTransaction($processRes[2],$_SESSION[$cCart]['orderID'],$_SESSION[$cCart]['pmtMethod'],$_SESSION[$cCart]['pmtType'],$_SESSION[$cCart]['pmtPath']);
							}
							
							//if the order was recorded successfully, reduce the available inventory of the purchased items if required - NOTE that we do NOT track any inventory reduction failure here
							if($processRes[0]=='success'){/*$processRes=*/reduceInventory($_SESSION[$cCart]['items'],'onsite',$processRes);}
							
							//update the user account if needed - NOTE that this may ADD to the processRes values, but will NOT replace it
							if($processRes[0]=='success'){$processRes=updateTxnUserAcct($_SESSION[$cCart]['orderID'],'onsite',$processRes);}
							
							//generate user and admin receipt email - NOTE that this may ADD to the processRes values, but will NOT replace it
							if($processRes[0]=='success'){$processRes=generateTxnEmail('receipt','orderID',$_SESSION[$cCart]['orderID'],$processRes);}
							
							//lastly, if the process has been successful, clear the cart session array and remove all recurring txn data from the old order
							if($processRes[0]=='success'){
								$res2=processDB('query',"UPDATE `_estore_transactions` SET `pmtFreqType`='',`pmtFrequency`='',`pmtWithdrawal`='',`pmtFreqEnd`='0',`pmtFreqAlert`='0' WHERE `id`='".$oRow['id']."' LIMIT 1");
								if(!$res2){
									$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - Recurring Txn Alert: unable to update parent txn - ".date("n/j/y g:ia");
									$GLOBALS['Message']="New auto recurring transaction completed, but unable to update parent txn frequency values.\n\nParent Order ID: ".$oRow['orderID']."\n";
									$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
								}
							}
                  
                     //clear the cart session for next loop regardless of outcome above
                     unset($_SESSION[$cCart]); 
						}
						
						//if unsuccessful, generate alert email messages here - last alert must have been at least 22 hours ago (43200 = 12 hours)
						if($processRes[0]!='success' && $oRow['pmtFreqAlert']<(time()-79200)){ 
							$priority=1;
							$GLOBALS['Subject']='ALERT: '.$_SERVER['HTTP_HOST'].' auto recurring order failed - attention required';
							$GLOBALS['Message']="\nAn attempt to process the following auto recurring order has failed.\n\n------------------------------------------\n\nOrder ID: ".$oRow['orderID']."\n\nFailure message: ".
							str_replace('<br />',"\n",$processRes[1]).
							"\n\n------------------------------------------\n\nPlease log in to your ".$_SERVER['HTTP_HOST']." user account, click 'Update payment information' and make sure your payment information is correct.".
							"\n\nYou can also modify or cancel your recurring orders by clicking 'View transaction history' and then clicking 'modify recurring order' on the appropriate order.";
							$GLOBALS['Sender']=clientData("mailFrom_def");
							$GLOBALS['Recipient']=decryptData(accessData('encstr'),$oRow['eAdd']);
							$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
							//also send an alert to the store admin
							$GLOBALS['Message']="\nThe following recurring order error message was sent to ".$GLOBALS['Recipient'].
							".\nThe system will continue attempting to process this recurring order once daily until it is canceled or the problem is resolved.\n\n------------------------------------------\n".$GLOBALS['Message'];
							$GLOBALS['Recipient']=clientData("mailTo_storeAlerts");
							$mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
							//lastly, update the pmtFreqAlert value
							@$oRes2=processDB('query',"UPDATE `_estore_transactions` SET `pmtFreqAlert`='".time()."' WHERE `id`='".$oRow['id']."' LIMIT 1");
						}
					}
				}
			}
		}
	}
}

function shipTrackRedirect($oID){
	if(!$oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `".(accessData('estorePrefs','shipShortcutUseRecID')?'id':'orderID')."`='".$oID."' LIMIT 1")){die('Sorry, order not found.');}
	$costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
	if($costs['shipPickup']){die('Order #'.$oRow['orderID'].' is set for customer pick up.');}
	if(!$oRow['shipDate']){die('Sorry, order #'.$oRow['orderID'].' has not shipped.');}
	if(!$oRow['shipCarrier']||!$oRow['shipTracking']){die('Sorry, order #'.$oRow['orderID'].' does not have carrier or tracking data available.');}
	switch(strtoupper($oRow['shipCarrier'])){
		case 'UPS': $shipTrackLink='https://wwwapps.ups.com/WebTracking/track?track=yes&trackNums='.$oRow['shipTracking']; break;
		case 'USPS': $shipTrackLink='https://tools.usps.com/go/TrackConfirmAction.action?tLabels='.$oRow['shipTracking']; break; #https://tools.usps.com/go/TrackConfirmAction_input?qtc_tLabels1=
		case 'FEDEX': $shipTrackLink='https://www.fedex.com/fedextrack/?trknbr='.$oRow['shipTracking']; break;
		case 'DHL-US': $shipTrackLink='https://www.dhl.com/us-en/home/tracking.html?tracking-id='.$oRow['shipTracking']; break;
		case 'DHL-GLOBAL': $shipTrackLink='https://webtrack.dhlglobalmail.com/orders?trackingNumber='.$oRow['shipTracking']; break;
		case 'SPEE-DEE': $shipTrackLink='https://speedeedelivery.com/track-a-shipment?v=detail&barcode='.$oRow['shipTracking']; break;
      case 'CANADA POST': $shipTrackLink='https://www.canadapost.ca/track-reperage/en#/search?searchFor='.$oRow['shipTracking']; break;
		default: $shipTrackLink=""; break;
	}
	if(!$shipTrackLink){die('Sorry, order #'.$oRow['orderID'].' does not have a tracking link available.');}
	header("Location: ".$shipTrackLink);
}

//6-7-22 MOORE added to manage order text messages
function sendOrderTextMsg($oRow,$rt){$rt=strtolower($rt);#error_log('sendOrderTextMsg, rt: '.$rt);
	if(!$_SESSION['masterPrefs']['txtMsgConfirmations'] || $_SESSION['masterPrefs']['txtMsgActive']!='yes'){return;}//only continue if order confirmation texts are in use and active
	if(!$relURL=accessData('txtMsgScript')){/*error_log('txtmsg no text script');*/ return;}
	if(is_int($oRow)){$oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `id`='".intval($oRow)."' LIMIT 1");}
	if(!$oRow||!$oRow['orderPrefs']){/*error_log('txtmsg no orderPrefs');*/ return;}
	$orderPrefs=unserialize($oRow['orderPrefs'],['allowed_classes'=>false]);
	if(!$orderPrefs['textNum']||!$orderPrefs['textAlerts']||$orderPrefs['textAlerts']!='yes'){/*error_log('txtmsg no num or alert allowed');*/ return;}
	if(!$oRow['shipOrder']){/*error_log('txtmsg no ship order');*/ return;}
	$msg="";
	switch($rt){
		case 'receipt': #error_log('pmtStatus: '.$oRow['pmtStatus']);
			$ord='Your '.$_SESSION['masterPrefs']['orgName'].' Order #'.$oRow['orderID']." ";
			$call=$_SESSION['masterPrefs']['orgPhone']?" Questions? Call ".$_SESSION['masterPrefs']['orgPhone']:"";
			switch($oRow['pmtStatus']){
				case 'refunded': $msg=$ord."has been".(floatval($oRow['pmtRefund'])<floatval($oRow['pmtTotal'])?' partially':'')." refunded.".$call; break;
				case 'void': $msg=$ord."has been voided. No charges have been processed.".$call; break;
				case 'failed': $msg=$ord."has failed.  No charges have been processed.".$call; break;
				case 'pending': $msg=$ord."is pending payment approval. Items will ".($oRow['shipOrder']?"ship":"be available")." once payment is complete."; break;
				case 'echeck': $msg=$ord."is pending eCheck approval. Items will ".($oRow['shipOrder']?"ship":"be available")." once the check has cleared."; break;
				default: 
					$msg=$_SESSION['masterPrefs']['txtMsgOrderConf']?str_replace('1234-1234567',$oRow['orderID'],trim($_SESSION['masterPrefs']['txtMsgOrderConf'])):
					$ord." has been received.  We'll let you know once the order has shipped.".$call; 
				break;
			}
		break;
		case 'shipped':
			$costs=unserialize($oRow['costs'],['allowed_classes'=>false]);
			if($costs['shipPickup']){
				$msg=$_SESSION['masterPrefs']['txtMsgPickupConf']?str_replace('1234-1234567',$oRow['orderID'],trim($_SESSION['masterPrefs']['txtMsgPickupConf'])):$ord." is ready for pick up.".$call;
			}elseif($oRow['shipDate']){
				$msg=$_SESSION['masterPrefs']['txtMsgShipConf']?str_replace('1234-1234567',$oRow['orderID'],trim($_SESSION['masterPrefs']['txtMsgShipConf'])):
				$ord." has been shipped. Tracking: ".siteHostURL()."/otk?".$oRow['orderID'].$call;
			}
		break;
	}
	if($msg){
		//check to see if marketing promo text should be appended - only add if the user is not already subscribed
		if($_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] && ($rt=='shipped'||!$_SESSION['cart']['newsletterSignup']) && $_SESSION['masterPrefs']['txtMsgOrderShipPromo']){
			if(!processDB('queryRowCt',"SELECT `id` FROM `_usracts` WHERE `txtMsgNum`='".$orderPrefs['textNum']."' AND `txtMsgOptOut`='0' AND `txtMsgOptIn`!='0' LIMIT 1")){
				$msg.="\n\n".trim($_SESSION['masterPrefs']['txtMsgOrderShipPromo']);
			}
		}
		#error_log('msg: '.$msg);
		#$head="X_INS_SEND: ".hashValue($msg,1)."\r\n"; ## ADD VALIDATION HEADER - NOT WORKING ##
		$data=http_build_query(array('twMsg'=>$msg,'twRecip'=>$orderPrefs['textNum'],'rt'=>'send','X_INS_SEND'=>hashValue($msg,1)));//opt out not needed as these are just a couple one-off messages, not ongoing marketing messages
		#error_log('url: '.siteHostURL().$relURL.', data: '.$data.', head: '.$head); 
		do_post_request(siteHostURL().$relURL,$data/*,$head*/);
	}
}
?>