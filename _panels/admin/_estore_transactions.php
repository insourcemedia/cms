<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
#set a global variable that indicates this record is never fully deleted, just marked as deleted
$GLOBALS['markDeleted']=1;
//setup master password if available for use below
$maPswd=$_SESSION['maPswd'] && ($_SERVER['HTTPS'] || !accessData('liveServer'))?decryptData(accessData('encstr'),$_SESSION['maPswd']):'';
$oTitle=$_SESSION['sitePanels'][$curPanel]['recTitle']?$_SESSION['sitePanels'][$curPanel]['recTitle']:(accessData('eDonationsActive') && !accessData('estoreActive')?'Donation':'Order');
if($_SESSION['sitePanels'][$curPanel]['altTitle'.$oTitle]){$oTitle=$_SESSION['sitePanels'][$curPanel]['altTitle'.$oTitle];} //custom payment type title

$showPO=in_array('po',accessData('paymentOptions'))?1:0;
$donationOnly=!accessData('estoreActive')&&accessData('eDonationsActive')?1:0;
$estoreOnly=accessData('estoreActive')&&!accessData('eDonationsActive')?1:0;
$estoreAndDonation=$donationOnly&&$estoreOnly?1:0;

$canadaAdmin=$_SESSION['userProfile']['canadaAdmin']?1:0; //HODAG

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $refRecID, $insertID, $row;
	global $maPswd, $oTitle, $showPO, $donationOnly, $estoreOnly, $estoreAndDonation, $canadaAdmin;
	switch($getData){
	
	case 'input':
		#error_log('record input setup: refRecID='.$refRecID);
		if($refRecID){ //if refRecID was sent, setup all user and possibly payment inputs for this order to match those in the refRecID order.  NOT including any order items or other details
			$row=array(); #error_log("SELECT * FROM `".$curPanel."` WHERE `id`='".$refRecID."' LIMIT 1");
			$rRow=processDB('queryAssoc',("SELECT * FROM `".$curPanel."` WHERE `id`='".$refRecID."' LIMIT 1"));
			$dCopy=array('acctID','taxID','company','firstName','lastName','eAdd','shipping','billing');
			foreach($dCopy as $c){$row[$c]=$rRow[$c];}
			//if a user account was found, make SURE to use the current email address for that account
			if($row['acctID']){
				@$uRow=processDB('queryAssoc',("SELECT `id`,`eAdd` FROM `_usracts` WHERE `id`='".$row['acctID']."' LIMIT 1"));
				if(!$uRow){unset($row['acctID']);}
				else{$row['eAdd']=$uRow['eAdd'];}
			}
		}
		//setup current or new orderID
		if($row['orderID']){
			$orderID=$row['orderID'];
		}elseif($_SESSION['masterPrefs']['incOrderID']){
			$orderID='A-'.createTableIncID('_estore_transactions',8642,7,3); #createTableIncID($tbl="",$startVal=0,$numLen=4,$prefixLen=0)
		}else{
			$orderID=createIncID('A');
		} 
		ob_start(); ## SETUP ALL JAVASCRIPT FUNCTIONS AND VARIABLES FOR THE RECORD EDIT MODE ## 
		  /*<input type="hidden" name="acctID" id="acctID" value="<?php print $row['acctID']; ?>" /> - THIS IS HANDLED BELOW NOW */ ?>
		  <input type="hidden" name="txnID" id="txnID" value="<?php print $row['txnID']; ?>" />
        <input type="hidden" name="orderID" id="orderID" value="<?php print $orderID ?>" />
        <input type="hidden" name="autoID" id="autoID" value="<?php print $row['autoID']; ?>" />
        <input type="hidden" name="submitDate" id="submitDate" value="<?php print $row['submitDate']; ?>" />
        <script type="text/javascript">
			<?php if($refRecID && $row['acctID']){ #run the ajax user update if we're loading a new record based on a reference record ID, and there was a user account attached to that record ?>
			$(document).ready(function(){adminUpdateUsrActSelection(1);});
			<?php } ?>
			function adminCopySavedAddress(){
				ck=['firstName','lastName','address','city','state','zip','country'];
				for(i=0;i<ck.length;i++){if($("#db__s_"+ck[i]).length>0&&$("#db__b_"+ck[i]).length>0){$("#db__b_"+ck[i]).val($("#db__s_"+ck[i]).val());}}
			}
			
			function adminUpdateOrderVariables(getStr){//alert(getStr); //alert('adminUpdateOrderVariables');
				$("#updatingCostsDiv").stop().css({'display':'block','opacity':0}).fadeTo(150,.9);
				$.post("/_panels/admin/_estore_txn_purchases.php?"+getStr,{},function(data){//alert(data);
					data=data.split('~');
					for(i=0;i<data.length;i++){
						cData=data[i].split('|');//alert(cData[0]+'='+cData[1]);
						switch(cData[0]){
							case 'uActFound': $("#acctFoundNote").html(cData[1]=='yes'?'Account Found':'Account Not Found').css('color',cData[1]=='yes'?'#009900':'#990000'); break;
							case 'costRefresh': adminUpdateOrderValues(); break;
							case 'shipSelect': 
								if($("#db__shipSelect").length>0){
									selectHTML='<select name="db__shipSelect" id="db__shipSelect" onchange="adminUpdateOrderValues(0,\'select\')"><option value="">-- Select One --</option>';
									selectOpts=cData[1].split('::');
									for(ii=0;ii<selectOpts.length;ii++){selectHTML+='<option value="'+selectOpts[ii]+'">'+selectOpts[ii]+"</option>";}
									selectHTML+="</select>";
									$("#td_input_shipSelect").html(selectHTML);
								}
							break;
							case 'shipSelected': $("#db__shipSelect").val(cData[1]); break;
							default: 
								if(cData[0]!='eAdd' && $("#db__"+cData[0]).length>0){ //general variable value update - NOTE that we don't ever update the main eAdd value this way
									if(cData[1]=='checked'){$("#db__"+cData[0]).prop('checked',true);}
									else if(cData[1]=='unchecked'){$("#db__"+cData[0]).prop('checked',false);}
									else{$("#db__"+cData[0]).val(cData[1]);} 
								}
							break; 
						}
					}
					//alert($("#contDiv_Payment_Information").css('display')); $("#updatingCostsDiv").stop().fadeOut(150);
					if($("#contDiv_Payment_Information").css('display')!='block'){$("#updatingCostsDiv").stop().css('display','none');}else{$("#updatingCostsDiv").stop().fadeOut(150);}
				});
			}
			
			var usrActCheckInt=0;
			
			function adminUpdateUsrActSelectionTimeout(){
				clearTimeout(usrActCheckInt);
				usrActCheckInt=setTimeout(function(){adminUpdateUsrActSelection();},700);
			}
			
			function adminUpdateUsrActSelection(refRecUpdate){//alert('check');
				userEmail=$("#db__eAdd").val(); getStr='eAct=userLookup&eAdd='+escape(userEmail.indexOf('@')!=-1?userEmail:'reset')+(refRecUpdate==1?'&refRecUpdate=1':'');
				adminUpdateOrderVariables(getStr);
			}
			
			var useCustomShipCost=0;
			
			function adminUpdateOrderValues(cartRecalc,shipCalcOpts){//alert('recalc');
				//update shipping calc instructions - may be using automatic calc, or custom entered value
				if(cartRecalc!=1&&shipCalcOpts=='custom'){useCustomShipCost=1;} //if shipping value was manually changed, note here
				if(cartRecalc==1||shipCalcOpts=='select'){useCustomShipCost=0;} //if recalculating entire cart value, OR a new shipping selection was made, note here
				
				//setup the order values GET string
				getStr='eAct=updateCosts&cartRecalc='+(cartRecalc==1?1:0)+'&useCustomShipCost='+useCustomShipCost;
				
				//add the current shipping and billing state and zip if available to update the aCart data for possible sales tax and shipping updates
				if($("#db__s_firstName").length>0){getStr+="&s_firstName="+$("#db__s_firstName").val();}
				if($("#db__s_lastName").length>0){getStr+="&s_lastName="+$("#db__s_lastName").val();}
				if($("#db__s_address").length>0){getStr+="&s_address="+$("#db__s_address").val();}
				if($("#db__s_city").length>0){getStr+="&s_city="+$("#db__s_city").val();}
				if($("#db__s_state").length>0){getStr+="&s_state="+$("#db__s_state").val();}
				if($("#db__s_zip").length>0){getStr+="&s_zip="+$("#db__s_zip").val();}
				if($("#db__s_country").length>0){getStr+="&s_country="+$("#db__s_country").val();}
				
				//billing state and zip are only for possible sales tax use if no shipping address is available
				if($("#db__b_state").length>0){getStr+="&b_state="+$("#db__b_state").val();}
				if($("#db__b_zip").length>0){getStr+="&b_zip="+$("#db__b_zip").val();}
				
				//always include all currently available values or value placeholders so the processing script knows what is available
				getStr+='&cartTotal='+$("#db__cartTotal").val();
				if($("#db__promoDiscount").length>0){getStr+='&promoDiscount='+$("#db__promoDiscount").val();}
				if($("#db__shipTotal").length>0){getStr+='&shipTotal='+$("#db__shipTotal").val();}
				if($("#db__shipSelect").length>0){getStr+='&shipSelect='+$("#db__shipSelect").val();}
				adminUpdateOrderVariables(getStr);
			}
			
			var adminUpdateOrderValuesInt=0
			
			function adminUpdateOrderValuesTimer(cartRecalc,shipCalcOpts){
				clearTimeout(adminUpdateOrderValuesInt);
				adminUpdateOrderValuesInt=setTimeout(function(){/*alert('load');*/adminUpdateOrderValues(cartRecalc,shipCalcOpts);},700);
			}
			
			function adminCheckLivePmtProcess(){
				showLiveProcessOpt=0;
				switch($("#db__pmtMethod").val()){
					case 'po': showLiveProcessOpt=0; break;
					case 'cc': showLiveProcessOpt=<?php print accessData('ccProcess')=='gateway'/*||(accessData('sslPubKeyCheck') && accessData('saveOrderPmtData'))*/?1:0; ?>; break;
					case 'eft': showLiveProcessOpt=<?php print accessData('eftProcess')=='gateway'/*||(accessData('sslPubKeyCheck') && accessData('saveOrderPmtData'))*/?1:0; ?>; break;
				}
				$(".poInputs_TR").css('display',($("#db__pmtMethod").val()=='po'?'':'none'));
				$(".ccInputs_TR").css('display',($("#db__pmtMethod").val()=='cc'&&showLiveProcessOpt==1?'':'none'));
				$(".eftInputs_TR").css('display',($("#db__pmtMethod").val()=='eft'&&showLiveProcessOpt==1?'':'none'));
				$(".autoSaleMarked_TR").css('display',(showLiveProcessOpt==1?'none':''));
				opener.checkPopSize();
			}
		</script> <?php
      ob_start();
		#####################################################################################################################################
		####### pmtType and no ship should eventually be selections, which changes the popup options shown for orders vs donations ########## 
		#####################################################################################################################################
		/*if(!$recordID){ ?>
		<tr>
		<td colspan="2" align="center" style="color:#ff0000;padding-bottom:8px;white-space:nowrap;">
        	<span style="font-weight:bold;">NOTE:</span> Orders added here are <strong>automatically marked as payment completed</strong>.<br />Use the normal storefront to add orders requiring online payment processing.
        </td>
		</tr>
		<?php }*/
		$shipData=$row['shipping']?unserialize($row['shipping'],['allowed_classes'=>false]):array(); //unpack the shipping data
		$billData=$row['billing']?unserialize($row['billing'],['allowed_classes'=>false]):array(); //unpack the billing data
		$items=$row['items']?unserialize($row['items'],['allowed_classes'=>false]):array(); //unpack the item data
		$costs=$row['costs']?unserialize($row['costs'],['allowed_classes'=>false]):array(); //unpack the costs data
		$pmtPrefix=$row['pmtType']?ucfirst($row['pmtType']):(!accessData('estoreActive')&&accessData('eDonationsActive')?'Donation':'Order'); //payment type prefix for use below
		if($_SESSION['sitePanels']['_estore_transactions']['altTitle'.$pmtPrefix]){$pmtPrefix=$_SESSION['sitePanels']['_estore_transactions']['altTitle'.$pmtPrefix];} //custom payment type title
		
		//setup an admin cart session array to hold a subset of data from this order, for admin based order updates - the aCart data will be updated in the _estore_txn_purchases script and in ajax calls to this script
		unset($_SESSION['aCart']); $_SESSION['aCart']=array('txnID'=>$row['txnID'],'items'=>$items,'shipping'=>$shipData,'billing'=>$billData,'pmtCurrency'=>'USD');
				
		//generate an orderID if one does not exist
		#print dbDisplayOnlySetup(array('title'=>((!$recordID?'New ':'').$pmtPrefix.' ID'), 'note'=>'', 'DBcol'=>'orderID', 'dispText'=>createIncID('S-'), 'class'=>'bodyBoldGreen'));
		//show order ID if it exists
		if($row['orderID']){print dbDisplayOnlySetup(array('title'=>$pmtPrefix.' ID', 'note'=>'', 'DBcol'=>'orderID', 'class'=>'bodyBoldGreen'));}
		//show transacstion ID if one exists
		if($row['txnID']){print dbDisplayOnlySetup(array('title'=>'Txn ID', 'note'=>'', 'DBcol'=>'txnID', 'class'=>'bodyPlain'));}
		if($row['autoID']){print dbDisplayOnlySetup(array('title'=>'Recurring ID', 'note'=>'', 'DBcol'=>'autoID', 'class'=>'bodyPlain'));}
		if($row['txnGateway']){print dbDisplayOnlySetup(array('title'=>'Gateway', 'note'=>'', 'DBcol'=>'txnGateway', 'class'=>'bodyPlain'));}
		if($row['pmtStatus']){print dbDisplayOnlySetup(array('title'=>'Status', 'note'=>'', 'DBcol'=>'blaa', 'dispText'=>accessData('pmtStatus',$row['pmtStatus']),'class'=>'bodyPlainBlue'));}
		if($row['orderID'] || $row['txnID']){ #add a divider line if order or txn IDs are being shown ?>
		<tr>
		<td colspan="2"><div style="border-top:1px solid #ccc;height:1px;margin-top:2px;padding-top:2px;"></div></td>
		</tr>
		<?php }

		if(accessData('txnUserAccts')){
			//user account sync
			$route='single'; $gInputsTitle="User Account"; $gSearchTitle='Acct Search'; $gNoAcctTxt="No User Account Selected"; $gSelectWidth=310; $gStaticName=1; $gTrClass='barGrayColor'; $gInputCol='acctID'; #$gSelAction='updateContactInputs();';
			$gUpdateInputs=array( //7-30-21 - Greensworld - inputs in the order to fill with account values if they exist and order values are empty
				'eAdd'=>'eAdd',
				'firstName'=>'firstName',
				'lastName'=>'lastName',
				'company'=>'company',
				'taxID'=>'taxID',
				's_firstName'=>'firstName',
				's_lastName'=>'lastName',
				's_email'=>'email',
				's_address'=>'address',
				's_city'=>'city',
				's_state'=>'state',
				's_zip'=>'zip',
				's_country'=>'country',
				'b_firstName'=>'firstName',
				'b_lastName'=>'lastName',
				'b_email'=>'email',
				'b_address'=>'address',
				'b_city'=>'city',
				'b_state'=>'state',
				'b_zip'=>'zip',
				'b_country'=>'country'
			);
			include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_usracts_acct_select.php");
		}
      
		/*if(!$row['eAdd'] && accessData('txnUserAccts')){
			print dbFieldSetup(array('title'=>'Account Email','DBcol'=>'eAdd','width'=>250,'validate'=>1,'encryptKey'=>accessData('encstr'),
			'onKeyUp'=>'adminUpdateUsrActSelectionTimeout();','suffixHTML'=>'<span style="font-weight:bold;font-size:10px;margin-left:7px;" id="acctFoundNote"></span>'));
		}elseif($row['eAdd'] && $row['acctID'] && accessData('accountAutoCreate') && !$recordID){ //if creating a new order tied to an existing account, DO NOT allow email to be edited (changing email will create a new account)
			print dbDisplayOnlySetup(array('title'=>'Order Acct', 'note'=>'', 'DBcol'=>'eAdd', 'hiddenInput'=>1, 'encryptKey'=>accessData('encstr'), //offer sync to account to update order info to match account ship/bill info
			'appendText'=>' (Acct ID: '.$row['acctID'].') &nbsp;&bull;&nbsp; <a href="javascript:void(0);" onclick="adminUpdateUsrActSelection();" style="font-weight:normal;">sync to account</a>','class'=>'bodyPlainBlue'));
		}else{*/
			print dbFieldSetup(array('title'=>$pmtPrefix.' Email','DBcol'=>'eAdd','width'=>250,'validate'=>0,'encryptKey'=>accessData('encstr')));
		#}
		print dbFieldSetup(array('title'=>'First Name','DBcol'=>'firstName','width'=>250,'validate'=>1));
		print dbFieldSetup(array('title'=>'Last Name','DBcol'=>'lastName','width'=>250,'validate'=>1));

		if(accessData('txnUserAccts') && accessData('accountsCorp') && !accessData('accountsCorpSkipName')){print dbFieldSetup(array('title'=>'Company','DBcol'=>'company','width'=>250,'validate'=>0));}
		if(accessData('txnUserAccts') && accessData('accountsCorp') && accessData('accountsTaxID')){print dbFieldSetup(array('title'=>'Tax ID','DBcol'=>'taxID','width'=>250,'validate'=>0));}
		
		if(accessData('estoreActive')){
			?>
			<tr> 
			<td class="bodyPlain" align="right" valign="top" style="padding-top:7px;">Purchased Items:</td>
			<td align="left" style="padding-top:7px;">
			<script type="text/javascript">
			<?php require_once($_SERVER['DOCUMENT_ROOT']."/_js/estore.js"); //read in estore javascript functions ?>
			</script>
			<div style="position:relative;width:500px;padding-bottom:4px;">
				<div id="updatingDiv" class="updatingOverlay" style="padding-top:10px;"><img src="/_images/shared/loading3.gif" style="margin-top:10px;" /><h4 style="margin-top:10px;color:#000;">UPDATING<br />PURCHASES</h4></div> 
				<div id="shopCartDiv">
					<?php require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_txn_purchases.php"); ?>
				</div>
				<div style="clear:both;"></div>
			</div>
			</td></tr>
			<?php 
			
			if(!$recordID && $_SESSION['masterPrefs']['trackInventory']){
				print dbCheckBoxSetup(array('title'=>'Reduce Inventory','inputName'=>'reduceInventory','checked'=>1,'tdStyle'=>'color:#990000;padding-bottom:7px;'));
			}
		}elseif(count($items)==1&&$items['item']){
			print dbTextAreaSetup(array('title'=>$pmtPrefix.' Items','DBcol'=>'singleItemTitle','width'=>250,'dispText'=>$items['item']['title'],'validate'=>0));
		}


      $HTMLinput=ob_get_clean();
      print dbInputGroupSetup(array('title'=>'Order Information','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
		
		#if(accessData('txnShowShipping') && (!$recordID || $row['shipOrder'])){
		if(!$recordID || $row['shipOrder']){#errorLogArray($shipData);
			ob_start();
				
			print dbFieldSetup(array('title'=>'First Name','DBcol'=>'s_firstName','width'=>250,'dispText'=>$shipData['firstName'],'validate'=>0));
			print dbFieldSetup(array('title'=>'Last Name','DBcol'=>'s_lastName','width'=>250,'dispText'=>$shipData['lastName'],'validate'=>0));
			#print dbFieldSetup(array('title'=>'Name','DBcol'=>'name','width'=>250,'validate'=>1));
			print dbFieldSetup(array('title'=>'Email','inputName'=>'s_email','dispText'=>decryptData(accessData('encstr'),$shipData['email']),'width'=>250,'validate'=>0,'encryptKey'=>accessData('encstr')));
			#print dbFieldSetup(array('title'=>'Email','DBcol'=>'eAdd','width'=>250,'validate'=>0,'encryptKey'=>accessData('encstr')));
			print dbFieldSetup(array('title'=>'Phone','inputName'=>'s_phone','dispText'=>$shipData['phone'],'width'=>250,'validate'=>0));
			if(accessData('accountsAddress2Line')){
				print dbTextAreaSetup(array('title'=>'Address','inputName'=>'s_address','dispText'=>$shipData['address'],'width'=>250,'rows'=>2,'validate'=>0));
			}else{
				print dbFieldSetup(array('title'=>'Address','inputName'=>'s_address','dispText'=>$shipData['address'],'width'=>250,'validate'=>0));
			}
			print dbFieldSetup(array('title'=>'City','inputName'=>'s_city','dispText'=>$shipData['city'],'width'=>250,'validate'=>0));
			print dbSelectSetup(array('title'=>'State','inputName'=>'s_state','dispSelect'=>$shipData['state'],'selectList'=>selectLists('','statesprovincesInt','','retarray',0),'sort'=>0,'allowNew'=>0,'onchange'=>$row['txnID']?'':'adminUpdateOrderValuesTimer();'));
			print dbFieldSetup(array('title'=>'Zip','inputName'=>'s_zip','dispText'=>$shipData['zip'],'width'=>100,'onKeyUp'=>$row['txnID']?'':'adminUpdateOrderValuesTimer();'));
			print dbSelectSetup(array('title'=>'Country','inputName'=>'s_country','dispSelect'=>$shipData['country']?$shipData['country']:"United States",'selectList'=>selectLists('','countries','','retarray',0),'sort'=>0,'allowNew'=>0));
			print dbTextAreaSetup(array('title'=>'Comments','inputName'=>'s_comments','dispText'=>$shipData['comments'],'width'=>250,'rows'=>4)); 
			
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'Shipping Information','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		}
		
		#if(accessData('txnShowBilling')){
		
			ob_start(); if(!$recordID || $row['shipOrder']){ ?>
            <tr>
            <td align="right">&nbsp;</td>
            <td style="padding-bottom:7px;"><a style="font-size:11px;font-weight:normal;text-decoration:none;" href="javascript:adminCopySavedAddress();"><img src="/_images/shared/icon_sortDown.gif" style="margin-right:1px;"
             /><span style="text-decoration:underline;">copy shipping information</span></a></td>
            </tr>
            <?php }
			
			print dbFieldSetup(array('title'=>'First Name','DBcol'=>'b_firstName','width'=>250,'dispText'=>$billData['firstName'],'validate'=>0));
			print dbFieldSetup(array('title'=>'Last Name','DBcol'=>'b_lastName','width'=>250,'dispText'=>$billData['lastName'],'validate'=>0));
			print dbFieldSetup(array('title'=>'Email','inputName'=>'b_email','dispText'=>decryptData(accessData('encstr'),$billData['email']),'width'=>250,'validate'=>0,'encryptKey'=>accessData('encstr')));
			#print dbFieldSetup(array('title'=>'Email','DBcol'=>'eAdd','width'=>250,'validate'=>0,'encryptKey'=>accessData('encstr')));
			print dbFieldSetup(array('title'=>'Phone','inputName'=>'b_phone','dispText'=>$billData['phone'],'width'=>250,'validate'=>0));
			if(accessData('accountsAddress2Line')){
				print dbTextAreaSetup(array('title'=>'Address','inputName'=>'b_address','dispText'=>$billData['address'],'width'=>250,'rows'=>2,'validate'=>0));
			}else{
				print dbFieldSetup(array('title'=>'Address','inputName'=>'b_address','dispText'=>$billData['address'],'width'=>250,'validate'=>0));
			}
			print dbFieldSetup(array('title'=>'City','inputName'=>'b_city','dispText'=>$billData['city'],'width'=>250,'validate'=>0));
			print dbSelectSetup(array('title'=>'State','inputName'=>'b_state','dispSelect'=>$billData['state'],'selectList'=>selectLists('','statesprovincesInt','','retarray',0),'sort'=>0,'allowNew'=>0,'onchange'=>$row['txnID']?'':'adminUpdateOrderValuesTimer();'));
			print dbFieldSetup(array('title'=>'Zip','inputName'=>'b_zip','dispText'=>$billData['zip'],'width'=>100,'onKeyUp'=>$row['txnID']?'':'adminUpdateOrderValuesTimer();'));
			print dbSelectSetup(array('title'=>'Country','inputName'=>'b_country','dispSelect'=>$billData['country']?$billData['country']:"United States",'selectList'=>selectLists('','countries','','retarray',0),'sort'=>0,'allowNew'=>0));
			
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>(@$row['pmtType']=='donation'?'Donor':'Billing').' Information','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		#}
		
		ob_start();
		
		//dont allow payment information to be changed for pending or completed transactions
		if($recordID && $row['txnID']){ 
			$aMsg="";
			switch($row['pmtStatus']){
				case 'sale': $aMsg="Online payment is complete."; break;
				case 'auth': $aMsg="Online payment has already been authorized."; break;
				case 'pending': $aMsg="Online payment is pending."; break;
				case 'echeck': $aMsg="Online payment is pending eCheck processing."; break;
				case '': $aMsg="Online transaction status is unknown."; break;
				default: $aMsg="Online transaction status: ".accessData('pmtStatus',$row['pmtStatus'])."."; break;
			}
			if($costs['orderTotal']){
				print dbDisplayOnlySetup(array('title'=>$pmtPrefix.' Total', 'DBcol'=>'noCol', 'dispText'=>'<strong>$'.$costs['orderTotal'].'</strong>'));
				print dbDisplayOnlySetup(array('title'=>'Payment Method','DBcol'=>'blah',
				'dispText'=>'<strong>'.accessData('pmtKeys',$row['pmtMethod']).'</strong><br /><span style="color:#ff0000">'.$aMsg.'<br />Costs for this order are not editable.</span></strong>','class'=>'bodyPlain'));
			}
		//allow costs to be edited for records that do NOT have an online txnID
		}elseif(!$row['txnID']){ 
			if($recordID && $row['pmtStatus']){ //if this is an existing record, alert the user to the current transaction status
				$aMsg="";
				switch($row['pmtStatus']){
					case 'sale': $aMsg="sale complete"; break;
					case 'auth': $aMsg="payment authorized"; break;
					case 'pending': $aMsg="pending"; break;
					case 'echeck': $aMsg="eCheck pending"; break;
					default: $aMsg=accessData('pmtStatus',$row['pmtStatus']); break;
				}
				if($aMsg){
					print dbDisplayOnlySetup(array('title'=>'<strong>NOTE</strong>','DBcol'=>'blah','dispText'=>'This transaction is marked as <strong>'.$aMsg.'</strong>.<br />However, this was an offline transaction so costs are editable.</span>',
					'tdStyle'=>'color:#990000;','class'=>'bodyPlain'));
				}
			}
			?>
            <input type="hidden" name="editCosts" id="editCosts" value="1" />
			<?php
			//PAYMENT SELECTION	
			print dbSelectSetup(array('title'=>'Payment Method','DBcol'=>'pmtMethod','selectList'=>accessData('pmtKeys'),'sort'=>0,'allowNew'=>0,'selectOneDef'=>1,'validate'=>1,'onchange'=>'adminCheckLivePmtProcess();'));
			
			print dbDisplayOnlySetup(array('title'=>'<strong>NOTE</strong>','DBcol'=>'blahzay','dispText'=>'This transaction will be automatically marked as <span style="font-weight:bold;">Complete</span>',
			'class'=>'bodyPlainRed','trClass'=>'autoSaleMarked_TR','trStyle'=>'display:none;'));
			
			//PO INPUTS SETUP
			if($showPO){
				print dbFieldSetup(array('title'=>'PO Number','DBcol'=>'pmtPoNum','size'=>25,'dispText'=>'','validate'=>0,'trClass'=>'poInputs_TR','trStyle'=>'display:'.($row['pmtMethod']=='po'?'':'none').';background:#ecd8d8;'));
				if($_SESSION['masterPrefs']['poPmtUpload']=='yes'){
					print dbFileSetup(array('title'=>'Po Document','DBcol'=>'pmtPoDoc','uploadFolder'=>'estore_pos','trClass'=>'poInputs_TR','trStyle'=>'display:'.($row['pmtMethod']=='po'?'':'none').';background:#ecd8d8;',
					'allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'File','hideFiles'=>1));
				}
			}
			
			//CC INPUTS SETUP
			#if(($_SERVER['HTTPS'] || !accessData('liveServer')) && accessData('ccProcess')=='gateway'/* && $_SESSION['maPswd']*/){//dont require master password to complete a transaction
			if(($_SERVER['HTTPS'] || !accessData('liveSite')) && accessData('ccProcess')=='gateway'/* && $_SESSION['maPswd']*/){//dont require master password to complete a transaction
				print dbSelectSetup(array('title'=>'Payment Action','inputName'=>'ccPmtAction','selectList'=>array('sale'=>'Capture Payment','auth'=>'Authorize Payment','complete'=>'Payment Already Complete'),'selectOneDef'=>1,
				'sort'=>0,'allowNew'=>0,'tdStyle'=>'color:#990000;','trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;','dispSelect'=>$_SESSION['masterPrefs']['pmtProcessType'],'defSelectNoAdd'=>1));
				print dbFieldSetup(array('title'=>'Card Owner','DBcol'=>'ccName','width'=>250,'dispText'=>'','validate'=>0,'trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				print dbSelectSetup(array('title'=>'Card Type','inputName'=>'ccType','dispSelect'=>'','selectList'=>selectLists('','cc','','retarray',0),'sort'=>0,'allowNew'=>0,'trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				print dbFieldSetup(array('title'=>'Card Number','DBcol'=>'ccNum','width'=>250,'dispText'=>'','validate'=>0,'trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				print dbSelectSetup(array('title'=>'Exp Month','inputName'=>'ccExpM','dispSelect'=>'','selectList'=>selectLists('','numMonth','','retarray',0),'sort'=>0,'allowNew'=>0,'trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				print dbSelectSetup(array('title'=>'Exp Year','inputName'=>'ccExpY','dispSelect'=>'','selectList'=>selectLists('','numYear','','retarray',0),'sort'=>0,'allowNew'=>0,'trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				print dbFieldSetup(array('title'=>'CVV Code','DBcol'=>'ccCVV','width'=>50,'dispText'=>'','validate'=>0,'trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				if(accessData('saveAdminPmtData')){print dbCheckBoxSetup(array('title'=>'Save Card Info','note'=>'(for future &amp recurring&nbsp;<br />payments - acct req)','inputName'=>'ccSave','checked'=>1,'trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));}
				#print dbCheckBoxSetup(array('title'=>'Process Payment','inputName'=>'ccPmtProcess','checked'=>1,'tdStyle'=>'color:#990000;','trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
			}elseif(accessData('ccProcess')=='gateway'){
				print dbDisplayOnlySetup(array('title'=>'<strong>NOTE</strong>','DBcol'=>'blahzay',
				'dispText'=>'This transaction will be automatically marked as <span style="font-weight:bold;">Complete</span>.<br />If you want to process a live payment, please login to the admin securely',
				'class'=>'bodyPlainRed','trClass'=>'ccInputs_TR','trStyle'=>'display:none;'));
			}
			
			//EFT INPUTS SETUP
			#if(($_SERVER['HTTPS'] || !accessData('liveServer')) && accessData('eftProcess')=='gateway'/* && $_SESSION['maPswd']*/){//dont require master password to complete a transaction
			if(($_SERVER['HTTPS'] || !accessData('liveSite')) && accessData('eftProcess')=='gateway'/* && $_SESSION['maPswd']*/){//dont require master password to complete a transaction
				print dbSelectSetup(array('title'=>'Payment Action','inputName'=>'eftPmtAction','selectList'=>array('sale'=>'Capture Payment','complete'=>'Payment Already Complete'),'selectOneDef'=>1,
				'sort'=>0,'allowNew'=>0,'tdStyle'=>'color:#990000;','trClass'=>'eftInputs_TR','trStyle'=>'display:none;background:#ecd8d8;','dispSelect'=>''));
				print dbFieldSetup(array('title'=>'Bank Account #','DBcol'=>'eftAccount','width'=>250,'dispText'=>'','validate'=>0,'trClass'=>'eftInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				print dbFieldSetup(array('title'=>'Bank Routing #','DBcol'=>'eftRouting','width'=>250,'dispText'=>'','validate'=>0,'trClass'=>'eftInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
				#print dbCheckBoxSetup(array('title'=>'Process Payment','inputName'=>'ccPmtProcess','checked'=>1,'tdStyle'=>'color:#990000;','trClass'=>'ccInputs_TR','trStyle'=>'display:none;background:#ecd8d8;'));
			}elseif(accessData('eftProcess')=='gateway'){
				print dbDisplayOnlySetup(array('title'=>'<strong>NOTE</strong>','DBcol'=>'blahzay',
				'dispText'=>'This transaction will be automatically marked <span style="font-weight:bold;">as Complete</span>.<br />If you want to process a live payment, please login to the admin securely',
				'class'=>'bodyPlainRed','trClass'=>'eftInputs_TR','trStyle'=>'display:none;'));
			}
			
			//COST TOTALS
			print dbFieldSetup(array('title'=>'Cart Total','inputName'=>'cartTotal','dispText'=>$costs['cartTotal'],'size'=>25,'validate'=>0,'onKeyUp'=>'adminUpdateOrderValuesTimer();'));
			
			if(accessData('estoreSetup','promosActive')){
				print dbFieldSetup(array('title'=>'Promo Code','DBcol'=>'promoCode','size'=>25,'validate'=>0));
				print dbFieldSetup(array('title'=>'Promo Discount','note'=>'(positive value)','inputName'=>'promoDiscount','dispText'=>$costs['promoDiscount'],'size'=>25,'validate'=>0,'onKeyUp'=>'adminUpdateOrderValuesTimer();'));
			}
			
			print dbFieldSetup(array('title'=>'Subtotal','inputName'=>'subTotal','dispText'=>$costs['subTotal'],'size'=>25,'validate'=>0,'readonly'=>1,'style'=>'background:#fdfdfd url(/_images/shared/crosshatch-med.png) repeat;'));
			
			if(!accessData('estoreSetup','noSalesTaxOpts')){
				print dbFieldSetup(array('title'=>'Sales Tax','inputName'=>'salesTax','dispText'=>$costs['salesTax'],'size'=>25,'validate'=>0,'readonly'=>1,'style'=>'background:#fdfdfd url(/_images/shared/crosshatch-med.png) repeat;'));
				print dbFieldSetup(array('title'=>'Shipping Tax','inputName'=>'shipSalesTax','dispText'=>$costs['shipSalesTax'],'size'=>25,'validate'=>0,'readonly'=>1,'style'=>'background:#fdfdfd url(/_images/shared/crosshatch-med.png) repeat;'));
			}
			
			#if(!accessData('estoreSetup','noShippingOpts')){
			if(!accessData('estoreSetup','noShip')){
				print dbFieldSetup(array('title'=>'Shipping Type','inputName'=>'shipSelect','dispText'=>$costs['shipSelect'],'size'=>25,'validate'=>0));
				print dbFieldSetup(array('title'=>'Shipping Total','inputName'=>'shipTotal','dispText'=>$costs['shipTotal'],'size'=>25,'validate'=>0,'onKeyUp'=>'adminUpdateOrderValuesTimer(0,\'custom\');'));
			}
			
			print dbFieldSetup(array('title'=>'Order Total','inputName'=>'orderTotal','dispText'=>$costs['orderTotal'],'size'=>25,'validate'=>1,'tdStyle'=>'font-weight:bold;color:#990000;','readonly'=>1,'style'=>'background:#fdfdfd url(/_images/shared/crosshatch-med.png) repeat;'));
			
			//give admin ability to immediately mark this order as shipped (skips tracking # and alert emails)
			if(@!$row["shipDate"]){
				print dbCheckBoxSetup(array('title'=>'Mark as Shipped','note'=>'(no shipping email)','inputName'=>'shipDate','checked'=>accessData('txnShowShipping')?0:1));
			}
			
			if(!$recordID){
				print dbCheckBoxSetup(array('title'=>'Send Admin Email','note'=>'(new order alert)','inputName'=>'newOrderAdminEmail','checked'=>1));
				print dbCheckBoxSetup(array('title'=>'Send User Email','note'=>'(new order receipt)','inputName'=>'newOrderUserEmail','checked'=>1));
			}
		}
		
		if($recordID && $row['shipOrder'] && $row["shipDate"]){
			#print dbDisplayOnlySetup(array('title'=>'Shipped On','DBcol'=>'blah','dispText'=>date("n/j/y",$row['shipDate']),'class'=>'bodyPlain'));
			print dbDatePickerSetup(array('title'=>'Shipped On','note'=>'','DBcol'=>'shipDate','validate'=>0,'hideReset'=>0,'showDef'=>0));
		}
		
		//RECURRING PAYMENTS - allow updating or adding recurring payment IF this is a new record, OR there is saved payment data in an attached user account
		if(accessData('txnUserAccts') && accessData('txnShowFreqOpts') && accessData('pmtFreqActive') && accessData('pmtFreqWholeOrder') && accessData('pmtFreqAdminEditable') && ((!$recordID && accessData('accountAutoCreate')) || accessData('pmtFreqUseOnsitePmtData'))){ ## EVENTUALLY allow gateway recurring updates here
			//ONLY ALLOW RECURRING PAYMENT INPUTS FOR NEW TRANSACTIONS OR EXISTING TRANSACTIONS THAT ARE HANDLED BY A GATEWAY
			if(!$row['txnID'] || ($row['pmtMethod']=='cc' && accessData('ccProcess')=='gateway') || ($row['pmtMethod']=='eft' && accessData('eftProcess')=='gateway')){
				#if(!$row['pmtFreqEnd'] || $row['pmtFreqEnd']>time()){
				print dbSelectSetup(array('title'=>$pmtPrefix.' Frequency','note'=>'(recurring '.strtolower($pmtPrefix).'s)','DBcol'=>'pmtFrequency','selectList'=>accessData('pmtFreqOpts'),'validate'=>0));
				#}
				print dbDatePickerSetup(array('title'=>'Recurring End Date','note'=>'(end recurring pmt)','DBcol'=>'pmtFreqEnd','validate'=>0,'hideReset'=>0,'showDef'=>0));
			}
		}
		
		$HTMLinput=ob_get_clean();
		$gTmp=dbInputGroupSetup(array('title'=>'Payment Information','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		$costsUpdating='<div id="updatingCostsDiv" class="updatingOverlay" style="padding-top:5px;"><img src="/_images/shared/loading3.gif" style="margin-top:50px;" /><h4 style="margin-top:10px;color:#000;">UPDATING<br />COSTS</h4>
		<a href="javascript:void(0);" onclick="adminUpdateOrderValues();" style="font-size:11px;font-weight:normal;display:block;margin-top:20px;">click here to force refresh</a></div>';
		print str_replace('(200,200,200);">','(200,200,200);">'.$costsUpdating,$gTmp);
		
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//add any extra validations here for custom input above (for input not run through the standard functions, or requiring extra validations)
	break;
	
	
	case "onSubmitJS": //make sure a payment action is selected for new credit card and EFT payment types
		global $onSubmitJS; 
		ob_start(); ?><script type="text/javascript"><?php ob_get_clean(); ob_start(); ?>
		if($("#db__pmtMethod").length>0){ //this value will only exist for new transactions
			<?php if(accessData('ccProcess')=='gateway'){ ?>if($("#db__pmtMethod").val()=="cc" && $("#db__ccPmtAction").val()==""){alert("Please select a credit card payment action");$("#db__ccPmtAction").focus();return false;}<?php } ?>
			<?php if(accessData('eftProcess')=='gateway'){ ?>if($("#db__pmtMethod").val()=="eft" && $("#db__eftPmtAction").val()==""){alert("Please select an EFT payment action");$("#db__eftPmtAction").focus();return false;}<?php } ?>
			if(($("#db__pmtFrequency").length>0 && $("#db__pmtFrequency").val()!='' && $("#db__pmtFrequency").val()!='One-Time') || ($("#db__pmtFreqEnd").length>0 && $("#db__pmtFreqEnd").val()!='')){
				freqOK=0;
				<?php if(accessData('ccProcess')=='gateway'){ ?>if($("#db__pmtMethod").val()=='cc'){freqOK=1;}<?php } ?>
				<?php if(accessData('eftProcess')=='gateway'){ ?>if($("#db__pmtMethod").val()=='eft'){freqOK=1;}<?php } ?>
				if(freqOK!=1){alert("You can only setup recurring orders with payment methods that are processed via your payment gateway, such as credit card or checking/savings");$("#db__pmtFrequency").focus();return false;}
			}
		}
		<?php $returnData=ob_get_clean(); ob_start(); ?></script><?php ob_get_clean();
		//add any previously generated $onSubmitJS code
		if(@$onSubmitJS){$returnData.=$onSubmitJS;}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1; $showMsg=""; 
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//include the estore process functions - in _libs_inc now
		#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/txn_functions.php");
		
		$_SESSION['estorePostProcess']=array(); //setup and array to hold post processing preferences
		
		//setup values that are ALWAYS set for new records
		if(!$recordID){
			$GLOBALS['db__orderID']=$GLOBALS['orderID']; //ONLY save the orderID to the database on a new record, JUST to avoid any accidental changes
			$GLOBALS['db__pmtCurrency']='USD';
			$GLOBALS['db__pmtType']=!accessData('estoreActive')&&accessData('eDonationsActive')?'donation':'order';
			$GLOBALS['db__pmtPath']='admin';
			$GLOBALS['submitDate']=$GLOBALS['db__submitDate']=time();
			if(!accessData('txnShowShipping')){$GLOBALS['db__shipDate']=time();}
			$GLOBALS['db__shipOrder']=$_SESSION['aCart']['shipOrder']; //there should always be an aCart session for new orders
			$GLOBALS['db__pmtStatus']='sale'; //DEFAULT VALUE - may be overwritten below IF doing a live payment process
			$GLOBALS['db__processDate']=time(); //DEFAULT VALUE - may be overwritten below IF doing a live payment process
		}
		
		//save the new order ID for possible use in the postProcess script
		$_SESSION['estorePostProcess']['orderID']=$GLOBALS['orderID']; 
		
		//conform the promo code text if new (used also in creating new user accounts below)
		if($GLOBALS['db__promoCode'] && $GLOBALS['db__promoCode']!=$_SESSION['oldValues']['promoCode']){$GLOBALS['db__promoCode']=trim(strtoupper($GLOBALS['db__promoCode']));}
		
		//if the shipDate variable has value (it is a checkbox when included), set the real shipDate column value to today's date - NOTE that setting this here will NOT trigger a shipment email for the user
		if($GLOBALS['db__shipDate']){$GLOBALS['db__shipDate']=$GLOBALS['db__shipDate']==1?time():strtotime($GLOBALS['db__shipDate']);}
		
		#if(accessData('txnShowShipping') && $GLOBALS['db__shipOrder']){
			//update the shiping data
			$shipping=array();
			$shipList=array('firstName','lastName','email','phone','address','city','state','zip','country','comments'); 
			foreach($shipList as $k){$shipping[$k]=($k=='email'?encryptData(accessData('encstr'),$GLOBALS['db__s_'.$k]):$GLOBALS['db__s_'.$k]); unset($GLOBALS['db__s_'.$k]); unset($GLOBALS['type__s_'.$k]);}
			$GLOBALS['db__shipping']=serialize($shipping);
		#}
		
		#if(accessData('txnShowBilling')){
			//update the billing data
			$billing=array();
			$billList=array('firstName','lastName','email','phone','address','city','state','zip','country'); 
			foreach($billList as $k){$billing[$k]=($k=='email'?encryptData(accessData('encstr'),$GLOBALS['db__b_'.$k]):$GLOBALS['db__b_'.$k]); unset($GLOBALS['db__b_'.$k]); unset($GLOBALS['type__b_'.$k]);}
			$GLOBALS['db__billing']=serialize($billing);
		#}	
		
		//process order email address and user account - NOTE, EVEN IF THE ORDER FAILS TO PROCESS BELOW, we'll want to have the user account anyway, and having the final email address & usract ID may be helpful in some processor cases
		#error_log('db__eAdd='.$GLOBALS['db__eAdd'].', new__eAdd='.$GLOBALS['new__eAdd']);
		#if($GLOBALS['db__eAdd']=='addNew'){$addNewAcct=1;$GLOBALS['db__eAdd']=$GLOBALS['new__eAdd'];}
		if($GLOBALS['db__eAdd']){ #error_log('current eAdd='.$GLOBALS['db__eAdd']); #$_SESSION['oldValues'][$inputName]
			$GLOBALS['db__eAdd']=encryptData(accessData('encstr'),strtolower(trim($GLOBALS['db__eAdd'])),1);
			//if using transaction user accounts, and accounts are set to autocreate when needed, check for existence of this user in the usracts, and add if needed
			if(!$recordID && !$GLOBALS['db__acctID'] && accessData('txnUserAccts')/* && $_SESSION['oldValues'][$inputName] && $GLOBALS['db__eAdd']!=$_SESSION['oldValues'][$inputName]*/){
				$uRow=array();
				#error_log("SELECT `id` FROM `_usracts` WHERE `eAdd`='".escapeString($GLOBALS['db__eAdd'])."' LIMIT 1");
				$uCkRes=processDB('query',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".escapeString($GLOBALS['db__eAdd'])."' LIMIT 1");
				if(processDB('rowCt',$uCkRes)>0){
					#if($addNewAcct==1){ //if the user was attempting to add a new account, and this account already exists, return an alert and stop the submission - this matters especially for recurring payment estores
					#	$processOK=0; $showMsg="You attempted to add an account email address that already exists. Please select this email from the account list or enter a unique email address.";
					#}else{
						$uRow=processDB('assoc',$uCkRes);
					#}
				}elseif(accessData('accountAutoCreate')){ #error_log('add user account'); //add a new user account
					//add option columns and values
					$optCols=(accessData('accountAutoSubscribe')?",`".accessData('accountAutoSubscribe')."`":"").($GLOBALS['db__promoCode']?",`usedPromoCodes`":"");
					$optVals=(accessData('accountAutoSubscribe')?",'1'":"").($GLOBALS['db__promoCode']?",'".escapeString($GLOBALS['db__promoCode'])."'":"");
					//update the user account main address fields with the billing data IF billing data is available
					if(count($billing)>0){
						$billList2=array('address','city','state','zip','country'); 
						foreach($billList2 as $itm){
							if($billing[$itm]){
								$optCols.=",`".$itm."`"; 
								$optVals.=",'".escapeString($billing[$itm])."'";
							}
						}
					}
					//now insert the new user account
					#$uQStr="INSERT INTO `_usracts` (`id`,`firstName`,`lastName`,`eAdd`,`shipping`,`billing`,`joined`,`confirmed`,`userIP`,`tStamp`,`approved`".$optCols.")".
					$uQStr="INSERT INTO `_usracts` (`id`,`firstName`,`lastName`,`eAdd`,`joined`,`confirmed`,`userIP`,`tStamp`,`approved`".$optCols.")".
					" VALUES('0','".escapeString($GLOBALS['db__firstName'])."','".escapeString($GLOBALS['db__lastName'])."','".escapeString($GLOBALS['db__eAdd'])."','".
					#escapeString($GLOBALS['db__shipping'])."','".escapeString($GLOBALS['db__billing'])."','".
					time()."','".time()."','".$_SERVER['REMOTE_ADDR']."','".time()."','1'".$optVals.")";
					$uAddRes=processDB('query',$uQStr); #error_log($uQStr);
					$uRow=array('id'=>processDB('insertID'),'eAdd'=>$GLOBALS['db__eAdd']);
				}
				//if this is a new record, also make the user account association
				if($uRow['id']){$GLOBALS['acctID']=$GLOBALS['db__acctID']=$uRow['id'];}
			}
		}
		
		//update payment frequency end date if available - NOTE that the frequency select list will update automatically if its available ## EVENTUALLY allow gateway recurring updates here
		if($processOK){
			if($GLOBALS['db__pmtFrequency']=='One-Time'){
				$GLOBALS['db__pmtFrequency']="";
				$GLOBALS['db__pmtFreqType']="";
				$GLOBALS['db__pmtWithdrawal']="";
				$GLOBALS['db__pmtFreqEnd']="";
				$GLOBALS['db__pmtFreqAlert']="";
				
			}elseif($GLOBALS['db__pmtFrequency'] || $GLOBALS['db__pmtFreqEnd']){
			
				if(!$recordID && !$GLOBALS['acctID']){ //if attempting to start up a recurring payment and there is no user account linked to this order, flag an alert and quit the record process
					$processOK=0; $showMsg="To create a recurring payment, you must link this order to a user account.  Please select an account email address, or enter a new account email.";
				}else{
					if($GLOBALS['db__pmtFreqEnd']){
						dbDatePickerProcess(array('DBcol'=>'pmtFreqEnd'));
						$_SESSION['aCart']['pmtFreqEnd']=$GLOBALS['db__pmtFreqEnd'];
					}
					
					$_SESSION['aCart']['pmtFrequency']=$GLOBALS['db__pmtFrequency'];
					
					if(strpos($GLOBALS['db__pmtFrequency'],'Every ')===0){ //retrieve the appropriate interval elements from the frequency text string
						$_SESSION['aCart']['pmtFreqType']=$GLOBALS['db__pmtFreqType']='reorder';
						$newFreq=$GLOBALS['db__pmtFrequency'];
						$newFreqBits=explode(' ',$newFreq); 
						$interval=intval($newFreqBits[1]); 
						$daysPerInt=strpos($newFreq,'Month')!==false?30:(strpos($newFreq,'Week')!==false?7:1);
						#error_log('submitDate='.$GLOBALS['submitDate'].', interval='.$interval.', daysPerInt='.$daysPerInt);
						$newWithdrawalTime=$GLOBALS['submitDate']+($interval*$daysPerInt*24*60*60);
						//make sure the new withdrawal date is still in the future
						if($newWithdrawalTime<time()){$newWithdrawalTime=time()+86400;}
						$_SESSION['aCart']['pmtWithdrawal']=$GLOBALS['db__pmtWithdrawal']=date("n/j/y",$newWithdrawalTime);
					}
				}
			}
		}
			
		#error_log('txnID='.$GLOBALS['txnID']);
		//if this order does NOT yet have a transaction ID, allow update of payment status, processing date, and live processing
		if($processOK && !$GLOBALS['txnID']){ $pMtd=$GLOBALS["db__pmtMethod"]; //setup shortcut variable for pmtMethod
			//if the editCosts variable was sent, process the costs
			if($GLOBALS['editCosts']){ #error_log('edit costs');
				//update the costs array - NOTE that these totals ARE NOT linked to what is shown in the items array
				$costs=array();
				$costList=array("cartTotal","promoDiscount","subTotal","salesTax","shipSalesTax","shipTotal","orderTotal","shipSelect");
				foreach($costList as $k){
               $costs[$k]=$k=="shipSelect"?$GLOBALS['db__'.$k]:floatval($GLOBALS['db__'.$k]);
               unset($GLOBALS['db__'.$k]);unset($GLOBALS['type__'.$k]);
            }
				//capture additional info from the aCart array if available
				if($_SESSION['aCart']){
					$costs['salesTaxRate']=floatval($_SESSION['aCart']['salesTaxRate']?number_format($_SESSION['aCart']['salesTaxRate'],4,'.',''):0);
					$costs['salesTaxState']=$_SESSION['aCart']['salesTaxState'];
					$costs['salesTaxZip']=$_SESSION['aCart']['salesTaxZip'];
					$costs['salesTaxBreakdown']=$_SESSION['aCart']['salesTaxBreakdown']?$_SESSION['aCart']['salesTaxBreakdown']:array();
					$costs['shipSalesTaxEmbed']=$_SESSION['masterPrefs']['shipSalesTaxEmbed']=='yes'?1:0;
				}
				$GLOBALS['db__costs']=serialize($costs);
				//also update the pmtTotal amount
				$GLOBALS['db__pmtTotal']=$costs['orderTotal'];
			}
			
			//next, process live payment if required
			if($costs['orderTotal']<=0){
				$GLOBALS['db__pmtStatus']='nocharge'; //if the order total was zero, change the payment type value to nocharge
				#$GLOBALS['db__pmtMethod']='nocharge';
			}elseif(!$GLOBALS['txnID'] && strpos('cc eft',$pMtd)!==false && accessData($pMtd.'Process')=='gateway' && ($GLOBALS['db__'.$pMtd.'PmtAction']=='auth'||$GLOBALS['db__'.$pMtd.'PmtAction']=='sale')){
				//setup the reqVars array for possible use below in live transaction processing - make sure the aCart array has all current information
				$_SESSION['aCart']['shipping']=$shipping;	
				$_SESSION['aCart']['billing']=$billing;
				$GLOBALS['db__pmtStatus']=$GLOBALS['db__'.$pMtd.'PmtAction'];
				//if this is an authorize only transaction, set the pmtStatus accordingly and clear the processDate value 
				if($GLOBALS['db__'.$pMtd.'PmtAction']=='auth'){$GLOBALS['db__processDate']=0;} 
				//if ccNum, eftRouting or eftAccount values include asterisks, assume we are to use saved values from the cart
				$asteriskCk=array('cc'=>array('ccNum'),'eft'=>array('eftAccount','eftRouting'));
				foreach($asteriskCk[$pMtd] as $aCk){
					if($GLOBALS['db__'.$aCk] && strpos($GLOBALS['db__'.$aCk],'*')!==false && $_SESSION['aCart'][$pMtd][$aCk]){
						$GLOBALS['db__'.$aCk]=@decryptData(accessData('encstr'),$_SESSION['aCart'][$pMtd][$aCk]);
					}
				}
				//route according to process, if any - NOTE THAT PAYMENT and other values are moved to aCart array in txn_functions moveCartPmtToReqVars() function, called within the functions below
				$processRes=array('success','',0);
				//validate credit card data - DONT require CVV - saved payment data will NOT have CVV value
				#if($pMtd=='cc'){$processRes=validateCC('aCart',1,$_SESSION['masterPrefs']['requireCVV']!='no'?1:0,0);}
				if($pMtd=='cc'){$processRes=validateCC('aCart',1,0,0);}
				//process transaction
				if($processRes[0]=='success'){$processRes=gatewayPmtProcess('aCart',$GLOBALS["db__pmtMethod"],$GLOBALS['db__pmtStatus'],$GLOBALS['orderID'],0,0,"",$GLOBALS['acctID']);}
				//if the transaction failed for some reason, alert the user, otherwise capture the transaction ID & processor name
				if($processRes[0]!='success'){$processOK=0; $showMsg=$processRes[1];}else{$GLOBALS['db__txnID']=$processRes[2]; $GLOBALS['db__txnGateway']=accessData('processorName');}
			}
			
			//TEST error message
			#$processOK=0; $showMsg='<h2>Unable to '.($GLOBALS["db__pmtMethod"]=='cc'?'Process Credit Card Transaction':'Complete PayPal Express Checkout').'</h2> '.
			#'<p><span style="color:#ff0000;">Error Message: some kinda message goes here about this not working</span><br />Error Code: 100001<br />Error Severity Code: super duper severe</p>';
			
			//if process is OK so far, update user account with recurring payment data if needed - only for new cc or eft transactions, OR if admin has specified to save the payment data
			if($processOK && $GLOBALS['acctID'] && strpos('cc eft',$pMtd)!==false && accessData('sslPubKeyCheck') && (($GLOBALS['db__pmtFrequency'] && accessData('pmtFreqUseOnsitePmtData')) || $GLOBALS['db__'.$pMtd.'Save'])){
				#error_log('save apmt data');
				//get existing pmt array from user account
				$uRes2=processDB('query',"SELECT `id`,`apmt` FROM `_usracts` WHERE `id`='".$GLOBALS['acctID']."' LIMIT 1");
				$uRow2=processDB('assoc',$uRes2);
				$apmt=$uRow2['apmt']?unserialize(decryptData(accessData('encstr'),$uRow2['apmt']),['allowed_classes'=>false]):array();
				//now update requested payment type
				switch($pMtd){
					case 'cc': $updateVals=array('ccName','ccType','ccNum','ccExpM','ccExpY'); break;
					case 'eft': $updateVals=array('eftAccount','eftRouting'); break;
					default: $updateVals=array();
				}
				//update the specified payment values in the apmt array - skip value if not present
				foreach($updateVals as $k){if($GLOBALS['db__'.$k]){$apmt[$k]=sslEncode($GLOBALS['db__'.$k]);}}
				//serialize, encrypt and escape new payment data array for storage - IF the payment array is empty, pass an empty string to the database update
				$apmt=count($apmt)>0?escapeString(encryptData(accessData('encstr'),serialize($apmt))):"";
				$uRes3=processDB('query',"UPDATE `_usracts` SET `apmt`='".$apmt."',`tStamp`='".time()."' WHERE `id`='".$GLOBALS['acctID']."' LIMIT 1");
			}
		}
		
		//clear any unwanted payment action variables - we do NOT want DB columns created for these values
		$rmlist=array('ccPmtAction','ccSave','ccName','ccType','ccNum','ccExpM','ccExpY','ccCVV','eftPmtAction','eftSave','eftAccount','eftRouting');
		foreach($rmlist as $rmv){unset($GLOBALS['db__'.$rmv]); unset($GLOBALS['type__'.$rmv]);}
		
		if($processOK){ //only bother with this setup if process is OK so far
			//if the aCart array exists, save items and reduce inventory if requested (in post process)
			if(@$_SESSION['aCart']['items']){
				//if a single item exists in this order, check for title update for this item - this would only be available if estore is not active - for donations or one-time payments
				if($GLOBALS['db__singleItemTitle']){
					$_SESSION['aCart']['items']['item']['title']=trim($GLOBALS['db__singleItemTitle']);
					unset($GLOBALS['db__singleItemTitle']); unset($GLOBALS['type__singleItemTitle']);
				}
				$GLOBALS['db__items']=serialize($_SESSION['aCart']['items']);
				if($GLOBALS['db__reduceInventory']){$_SESSION['estorePostProcess'][]='reduceInventory';}
			}
			//clear reduceInventory variables
			unset($GLOBALS['db__reduceInventory']); unset($GLOBALS['type__reduceInventory']);
			
			//check for user and admin alert emails - to be send in post process - and make sure no new order email alert data is carried to the database
			if($GLOBALS['db__newOrderAdminEmail']){$_SESSION['estorePostProcess'][]='newOrderAdminEmail';} unset($GLOBALS['db__newOrderAdminEmail']); unset($GLOBALS['type__newOrderAdminEmail']);
			if($GLOBALS['db__newOrderUserEmail']){$_SESSION['estorePostProcess'][]='newOrderUserEmail';} unset($GLOBALS['db__newOrderUserEmail']); unset($GLOBALS['type__newOrderUserEmail']);
		}
		
		//process checkboxes
		#$ckboxes=array('approved');
		#idbCheckboxProcess($ckboxes);
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process HTML editors
	 	#dbHTMLprocess(array('content'));
		
		//process select setups that have an alternate field entry
		//dbSelectProcess(array('DBcol'=>'specialty'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'date','isInt'=>1));	
		#dbDatePickerProcess(array('DBcol'=>'date'));
		if($showPO && $_SESSION['masterPrefs']['poPmtUpload']=='yes'){
			$uploadList=array();
			$uploadList[]=array('DBcol'=>'pmtPoDoc','createImages'=>'','allowedExt'=>$_SESSION['mediaDef']['fileFormats'],'uploadFolder'=>'estore_pos','overwriteOK'=>0);
			//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
			$processOK=dbFileProcessSetup($uploadList);
		}
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		#error_log('processOK='.$processOK.', showMsg='.$showMsg);
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess": #error_log('in post process'); //ONLY run these processes for NEW Records (should also be controlled above)
		if($insertID && $_SESSION['estorePostProcess'] && count($_SESSION['estorePostProcess'])>0){ #error_log('found estorePostProcess entries');
			foreach($_SESSION['estorePostProcess'] as $act){ #error_log('estorePostProcess= '.$act);
				switch($act){
					case 'reduceInventory': reduceInventory($_SESSION['aCart']['items'],'onsite',array(),'aCart'); break;
					case 'newOrderAdminEmail': #error_log('admin order: send admin alert email for orderID: '.$_SESSION['estorePostProcess']['orderID']);
						$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : New Admin Online Order (".date("n/j/y g:ia").')';
						$GLOBALS['Recipient']=clientData("mailTo_storeAlerts");
						$GLOBALS['Message']="A new online order has been placed via the ".$_SERVER['HTTP_HOST']." store admin system\n\nOrder ID: ".$_SESSION['estorePostProcess']['orderID'];
						$GLOBALS['Message'].="\n\nLogin to the ".siteHostURL()." admin to process this order.";
						$mailRes=sendEmail("generalForm",accessData('liveServer')?0:1);
					break;
					case 'newOrderUserEmail': #error_log('admin order: send user receipt email for orderID: '.$_SESSION['estorePostProcess']['orderID']);
						generateTxnEmail('receipt','orderID',$_SESSION['estorePostProcess']['orderID'],array('success','',0),1);
					break;
				}
			}
			//update the user account if needed (what, if any, updates are needed will be checked in the updateTxnUserAcct function)
			$processRes=updateTxnUserAcct($_SESSION['estorePostProcess']['orderID'],'admin',array('success','',0));
		}
		//clear session arrays
		unset($_SESSION['estorePostProcess']); unset($_SESSION['aCart']);
	break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $showRows, $customProcess;
	global $maPswd, $oTitle, $showPO, $donationOnly, $estoreOnly, $estoreAndDonation, $canadaAdmin;
	switch($getData){
	
	case 'update':
		$pOK=0;
		//send receipt email if requested
		if($rID=strip_tags($_REQUEST['sendReceiptEmail'])){#error_log('sending receipt, recipID='.$rID);
			#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/txn_functions.php"); - in _libs_inc now			
			$processRes=generateTxnEmail('receipt','id',$rID,array('success','',0),1,$curPanel);
			$GLOBALS['emailSentMsg']=$processRes[1];//capture the email result message for reporting use below
		}
		//process action on provided transaction record ID if requested
		if($rID=intval($_REQUEST['txnRecord'])){ #error_log('process record: '.$rID);
			global $reqVars;
         $orderData=array();
			$txnRoute=$_REQUEST['txnRoute']?strip_tags($_REQUEST['txnRoute']):'paymentUpdate';
			$txnAction=alphaNumOnly($_REQUEST['txnAction']);
         $liveCancel=alphaNumOnly($_REQUEST['txnLiveCancel']);
         if($txnAction=='shipped'){
            $txnRoute='orderShipped';
            if($_REQUEST['shipTracking']){$reqVars['shipTracking']=$_REQUEST['shipTracking'];}
            if($_REQUEST['shipCarrier']){$reqVars['shipCarrier']=$_REQUEST['shipCarrier'];}
            $reqVars['shippedEmail']='yes';
         }elseif($txnAction=='refund'){
				$reqVars['refundTotal']=number_format(floatval(strip_tags($_REQUEST['txnRefund'])),2,'.','');
            if($liveCancel=='offline'){//12-5-25 Moore - allow offline refund processing for online pmt orders
               $txnAction='refund';
               $orderData['altPmtMethod']='offline';
            } 
			}
         #$processRes=array('error','something terrible happened...');
			$processRes=updateOrderStatus($txnRoute,$txnAction,$rID,$curPanel,$orderData);
			if($processRes[0]!='success'){
				$txnAlertMsg=(strpos(strtolower($processRes[1]),'error')===false?'Error: ':'').$processRes[1];
            if($txnAction=='refund'){
               $txnAlertMsg.='<div style="padding-top:4px;"><a href="javascript:inlineTxnAction('.$rID.',\'refund\','.$reqVars['refundTotal'].',0,\'offline\');" 
               style="font-size:inherit;">Click here</a> to mark this transaction as refunded anyway.</div>';
            }
         }elseif($txnRoute=='orderShipped'){ //if order was just marked as shipped, attempt to process payment if needed
            $pOK=1; $txnAlertMsg="Order marked as shipped and confirmation email sent.";
            $oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `id`='".$rID."' LIMIT 1");
            if($oRow['pmtStatus']=='auth'){
               $processRes=updateOrderStatus('paymentUpdate','process',$rID,$curPanel,$orderData);
               if($processRes[0]!='success'){$txnAlertMsg.='<br />'.$processRes[1];}
            }
         }elseif($txnRoute=='paymentUpdate' && ($txnAction=='refund'||$txnAction=='void') && (empty($liveCancel)||$liveCancel=='offline')){
				$txnAlertMsg='Transaction marked as '.$txnAction.'ed in the Placed Orders database. You must still manually '.$txnAction.' this transaction in your payment gateway.';
			}else{
				$pOK=1;
				switch($txnRoute){
					case 'paymentUpdate': $txnAlertMsg='Payment '.$txnAction.' completed successfully.'; break;
					case 'shipComplete': $txnAlertMsg='Order marked as shipped.'; break;
				}
			}
			#$GLOBALS['txnProcessMsg']='<br /><span class="bodyBold" style="color:#'.$txnAlertColor.';line-height:18px;">* '.$txnAlertMsg.' *</span>';
			$GLOBALS['txnProcessMsg']='<div class="panel'.($pOK?'Success':'Fail').'Msg" style="margin-bottom:10px;">'.$txnAlertMsg.'</div>';
		}
	break;
	
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		if(!$donationOnly && $_SESSION['sitePanels'][$curPanel]['mod']){ //this does not apply to only online donation system 
			$returnData.='<br /><span 
			style="font-weight:normal;font-size:11px;line-height:normal;color:#073146;display:inline-block;background:#e6edf1;padding:3px 7px 4px 7px;margin:4px 0px 3px 0px;-moz-border-radius:3px;-webkit-border-radius:3px;border-radius:3px;"
			>Order ID Prefix Key: ';
			$oPfx=array();
			$oPfx[]='A=Admin';
			#if(accessData('pmtFreqActive') && accessData('txnUserAccts') && (in_array('cc',accessData('paymentOptions')) || in_array('eft',accessData('paymentOptions')))){$oPfx[]='R=Recurring';}
         if(accessData('txnUserAccts') && ((accessData('pmtFreqActive') && table_exists('_estore_subscriptions')) || !empty(accessData('accountMemberships')))){$oPfx[]='S=Subscription';}
         if(accessData('pmtFreqActive') && accessData('txnUserAccts') && table_exists('_estore_sub_rewards')){$oPfx[]='R=Rewards';}
			if(!empty($_SESSION['sitePanels']['_form_setup']) && accessData('formBuilderRecordTxn')){$oPfx[]='F=Form';}
			$returnData.=implode(', ',$oPfx).'</span>';
		}
	break;
	
	
	case 'subtitle':
		$returnData.='<input type="hidden" name="updateRecords" id="updateRecords" value="0" />';
		$returnData.='<input type="hidden" name="editPanel" id="editPanel" value="'.urlencode($curPanel).'" />';
		
		$returnData.='<input type="hidden" name="txnRecord" id="txnRecord" value="" />';
		$returnData.='<input type="hidden" name="txnAction" id="txnAction" value="" />';
		$returnData.='<input type="hidden" name="txnRoute" id="txnRoute" value="" />';
		$returnData.='<input type="hidden" name="txnRefund" id="txnRefund" value="" />';
		$returnData.='<input type="hidden" name="txnLiveCancel" id="txnLiveCancel" value="" />';
		
		if(@$GLOBALS['txnProcessMsg']){$returnData.=$GLOBALS['txnProcessMsg'];}
		
		$returnData.='<input type="hidden" name="sendReceiptEmail" id="sendReceiptEmail" value="" />';
		if(@$GLOBALS['emailSentMsg']){$returnData.='<div class="panelSuccessMsg">'.$GLOBALS['emailSentMsg'].'</div>';}
		
		ob_start(); ?>
		<script type="text/javascript">
         function inlineTxnAction(pID,txnAct,pmtTotal,addlRefund,liveCancel){
				reqSend=0; refundAmt=0;
            if(txnAct=='shipped'){
               if(confirm('Please confirm that this order has shipped'+($("#shipCarrier"+pID).val()==""||$("#shipTracking"+pID).val()==""?', and that you ARE NOT including a shipment carrier and tracking number.':"."))){
                  reqSend=1;
               }
            }else if(txnAct=='refund'){
					refundAmt = prompt("Please enter the"+(addlRefund==1?' additional':'')+" amount to be refunded",pmtTotal);
					if(refundAmt==null){return;} //user canceled
					if(isNaN(parseFloat(refundAmt))){alert("You must enter some dollar amount to be refunded.");return;}
					if(parseFloat(refundAmt)==0){alert("You must enter some dollar amount to be refunded.");return;}
               if(parseFloat(refundAmt)>parseFloat(pmtTotal)){alert("The refund cannot be greater than the "+(addlRefund==1?'remaining':'original')+" payment.");return;}
					$("#txnRefund").val(refundAmt); reqSend=1;
				}else{
					reqSend=confirm("Please confirm that you want to "+txnAct+" this transaction.")
				}
				if(reqSend==1){
					$("#"+txnAct+"TxnBtn"+pID).html('<span style="color:#aaa;">process</span>');
					$("#txnRecord").val(pID);
					$("#txnAction").val(txnAct);
					$("#updateRecords").val(1);
					$("#txnLiveCancel").val(liveCancel);
					//alert($("#txnLiveCancel").val()); return;
					document.tableForm.submit();
				}
			}
			function batchPrintOrders(printNow){
				if(printNow==2){//print all
					$("form input.panelBatchPrintBtn[type=checkbox]").prop('checked',true);
				}
				totalBatchChecks=$("form input.panelBatchPrintBtn[type=checkbox]:checked").size();
				//console.log(totalBatchChecks);
				if(printNow>0){
					if(totalBatchChecks==0){alert("Please select at least one order to print");return;}
					txnIDs="";
					$("form input.panelBatchPrintBtn[type=checkbox]:checked").each(function(){txnIDs+=(txnIDs?',':'')+$(this).val();});
					$('#batchPrintIframe').attr('src','/_panels/admin/_estore_txn_details.php?txnPrint=1&txnIDs='+txnIDs);
					if(printNow==2){$("form input.panelBatchPrintBtn[type=checkbox]").prop('checked',false);$("a#batchPrintHeaderBtn").removeClass("cssBtnBlock");}
				}else{
					if(totalBatchChecks>0){$("a#batchPrintHeaderBtn").addClass("cssBtnBlock");}else{$("a#batchPrintHeaderBtn").removeClass("cssBtnBlock");}
				}
			}
         function labelBtnClicked(pID){ //add stand-in values for carrier and tracking if the label generator button was clicked, which will save real values to the database for this order. These values are only meant to toggle shipping confirmation alert above
            $("#shipCarrier"+pID).val('processing');
            $("#shipTracking"+pID).val('processing');
            return true;
         }
        </script>
        <!--hidden iframe target for batch printing - NOTE that this cannot be invisible or it wont print, so just have it off screen-->
        <div style="position:fixed;top:-400px;height:200px;"><iframe id="batchPrintIframe" name="batchPrintIframe" width="120" height="120"></iframe></div>
		<?php $returnData.=ob_get_clean();
		//show applicable panel subtitle controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		#$returnData='<iframe name="imgRemoveInterval" id="imgRemoveInterval" src="/_panels/admin/orders_placed_removeint.php" frameborder="0" width="620" height="55" scrolling="no"></iframe>';
	break;
	
	
	case 'delete':
		//code here to run if this record is being deleted
		global $result;
		//reset the internal DB pointer to the first row
		if($showPO && $row['pmtPoDoc']){@removeFiles('fileSearch',$row['pmtPoDoc'],0,1);}
		#@processDB('seek',$result,0);
		#while(@$row=processDB('assoc',$result)){}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect, xlsOutput
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id','exact'=>1);
		if(accessData('txnUserAccts')||$_SESSION['sitePanels'][$curPanel]['remoteUserAcctIDs']){$returnData[]=array('title'=>'Acct ID','type'=>'dbField','column'=>'acctID','exact'=>1);}
		$returnData[]=array('title'=>$oTitle.' ID','type'=>'dbField','column'=>'orderID','exact'=>0);
		if(accessData('pmtFreqActive')){
         $returnData[]=array('title'=>'Recurring Order','type'=>'dbSelect','column'=>'autoID','hasContent'=>1,'boolean'=>1,'filterName'=>'hasAutoID');
         $returnData[]=array('title'=>'Recurring ID','type'=>'dbField','column'=>'autoID','exact'=>1);
      }
		$returnData[]=array('title'=>'Txn ID','type'=>'dbField','column'=>'txnID','exact'=>1);
		$returnData[]=array('title'=>'Txn Gateway','type'=>'dbSelect','column'=>'txnGateway');
		if($showPO){$returnData[]=array('title'=>'PO Number','type'=>'dbField','column'=>'pmtPoNum','exact'=>1);}
		if($_SESSION['sitePanels'][$curPanel]['showGateway']){$returnData[]=array('title'=>'Gateway','type'=>'dbSelect','column'=>'txnGateway');}
		$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'firstName');
		$returnData[]=array('title'=>'Last Name','type'=>'dbField','column'=>'lastName');
		$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
		if(accessData('estoreSetup','corporateCustomers')){
			$returnData[]=array('title'=>'Company','type'=>'dbField','column'=>'company');
			$returnData[]=array('title'=>'Tax ID','type'=>'dbField','column'=>'taxID','exact'=>1);
		}
		if(accessData('txnShowPmtType')){$returnData[]=array('title'=>'Payment Type','type'=>'dbSelect','column'=>'pmtType');}
		if(accessData('txnShowShipping')){
         $returnData[]=array('title'=>'Shipping State','type'=>'dbSelect','selectList'=>selectLists('state','statesprovincesInt','','retarray',0),'customPrefix'=>':"','customSuffix'=>'";s:','column'=>'shipping','filterName'=>'shippingState');
         if($_SESSION['masterPrefs']['canadaShipping']||$_SESSION['masterPrefs']['globalShipping']){
            $returnData[]=array('title'=>'Shipping Country','type'=>'dbSelect','selectList'=>selectLists('country',($_SESSION['masterPrefs']['globalShipping']?'countries':'usCanada'),'','retarray',0),'customPrefix'=>':"','customSuffix'=>'";s:','column'=>'shipping','filterName'=>'shippingCountry');
         }
      }
		if(accessData('txnShowSalesTax') && !accessData('estoreSetup','noSalesTaxOpts')){
			#$returnData[]=array('title'=>'Sales Tax State','type'=>'dbSelect','selectList'=>selectLists('state','statesprovincesInt','','retarray',0),'customPrefix'=>':"','customSuffix'=>'";s:','column'=>'costs');
			$returnData[]=array('title'=>'Sales Tax Zip','type'=>'dbField','customPrefix'=>'"salesTaxZip";s:5:"','customSuffix'=>'";s:','column'=>'costs');
		}
		if(accessData('txnShowPromoCodes')){$returnData[]=array('title'=>'Promo Code','type'=>'dbSelect','column'=>'promoCode');}
		if(accessData('txnShowPromoCodes') && accessData('estoreSetup','autoPromosActive')){$returnData[]=array('title'=>'Auto Promo','type'=>'dbSelect','column'=>'autoPromoCode');}
		if(accessData('txnShowFreqOpts')){$returnData[]=array('title'=>'Frequency','type'=>'dbSelect','column'=>'pmtFrequency');}
		$returnData[]=array('title'=>'Item Name/ID','type'=>'dbField','column'=>'items','customPrefix'=>($_SESSION['masterPrefs']['itemNums']?':"':'')/*,'customSuffix'=>'";'*/);
		#$returnData[]=array('title'=>'Item Name','type'=>'dbSelect','column'=>'items','assoc'=>1,'checkTable'=>'estore','checkCol'=>'title','dispCol'=>'title','customPrefix'=>':"','customSuffix'=>'";');
		#$returnData[]=array('title'=>'Item Number','type'=>'dbSelect','column'=>'items','assoc'=>1,'checkTable'=>'estore','checkCol'=>'itemNum','dispCol'=>'itemNum','customPrefix'=>':"','customSuffix'=>'";');
		$returnData[]=array('title'=>'Transaction&nbsp;<br>Dates','type'=>'dbDateSpan','column'=>'submitDate','isInt'=>1);
		if(accessData('txnShowShipping')){$returnData[]=array('title'=>'Shipped Dates','type'=>'dbDateSpan','column'=>'shipDate','isInt'=>1);}
		if($_SESSION['masterPrefs']['alternateShipping']){$returnData[]=array('title'=>'Alternate Ship','type'=>'dbSelect','column'=>'altShipItems','isInt'=>1,'boolean'=>1);}
		if(accessData('estoreSetup','howFoundUsList')){$returnData[]=array('title'=>'How Found Us','type'=>'dbSelectByResCt','column'=>'howFoundUs');}
		$returnData[]=array('title'=>'Pmt Status','type'=>'dbSelect','column'=>'pmtStatus');
		$returnData[]=array('title'=>'Sale/Auth Only','type'=>'dbFilter','filterName'=>'saleAuthOnly','filterVal'=>"(`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='nocharge' OR `pmtStatus`='refunded')");
		$returnData[]=array('title'=>'IP Address','type'=>'dbField','column'=>'userIP','exact'=>1);
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>'1','emailOnlyOpt'=>1,'userTotalOpt'=>1,'dailyTotalOpt'=>1);
	break;
	
   
	case 'panelFilters':
	case 'hardcodeFilters':
		//add any unchangable filters here
      if($getData=='panelFilters'){ global $queryFilters;
         if($GLOBALS['filter__notDead']){$queryFilters[]="(`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='pending' OR `pmtStatus`='echeck' OR `pmtStatus`='nocharge' OR `pmtStatus`='refunded')";}
      }else{
         $filterString.=(@$filterString?" AND ":" WHERE ")."`deleted`!='1' AND `pmtStatus`!='unconfirmed' ";
         if($GLOBALS['filter__notDead']){$filterString.=(@$filterString?" AND ":" WHERE ")."(`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='pending' OR `pmtStatus`='echeck' OR `pmtStatus`='nocharge' OR `pmtStatus`='refunded') ";}
         if($GLOBALS['filter__isEmpty']){$filterString.=(@$filterString?" AND ":" WHERE ")."(`".$GLOBALS['filter__isEmpty']."`='' OR `".$GLOBALS['filter__isEmpty']."`='0') ";}
         if($canadaAdmin){$filterString.=($filterString?' AND ':' WHERE ')."shipping LIKE '%s:6:\"Canada\";%'";}
         #$showRows=16;
         if(@$customProcess){customRecordsDisplay($getData);} //added for HODAG Canada admin access
      }
	break;
	
	
	case 'defSortBy':
		$returnData="submitDate";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if(accessData('txnShowProcessLink')){$headerList['Process']=0;}
		if(accessData('txnShowNewOrderBtnInline')){$headerList['New<br />Order']=0;}
		if(accessData('txnShowBatchPrint')){$headerList['<div style="border-bottom:1px solid #ccc;padding-bottom:3px;margin-bottom:2px;">
			<a href="javascript:void(0);" onclick="batchPrintOrders(2);" class="tableHeadHot" style="text-decoration:none;"
			>All</a></div><a id="batchPrintHeaderBtn" href="javascript:void(0);" onclick="batchPrintOrders(1);" class="tableHeadHot" style="text-decoration:none;"><!--<img 
			id="iconBatchPrint" name="iconBatchPrint" src="/_images/shared/icon_printer3.gif" border="0" /><br />-->Print</a>']=0;
		}
		$headerList['Submit<br />Date']='submitDate';
		if(accessData('txnShowShipping') && !$donationOnly){$headerList['Shipped<br />Date']='shipDate';}
		if(accessData('txnShowShippingAddress') && !$donationOnly){$headerList['Shipping<br />Address']=0;}
		$headerList[$oTitle.'&nbsp;ID<div style="margin-top:3px;padding-top:3px;border-top:1px solid #ccc;font-size:10px;color:#585858;font-weight:normal;">Txn ID</div>']=0;
		$headerList[accessData('txnShowBillingInline')?'Customer<br />Information':'Name/Email']=0;
		if(accessData('estoreSetup','corporateCustomers')){$headerList['Company']='company';}
		if(accessData('txnShowItemsInline')){$headerList[$oTitle.'<br />Items']=0;}
		$headerList['Payment<br />Total']='pmtTotal+0';
		if(accessData('txnShowSalesTax') && !accessData('estoreSetup','noSalesTaxOpts') && !$donationOnly){$headerList['Sales<br />Tax']=0;}
		if(accessData('txnShowPmtType')){$headerList['Payment<br />Type']='pmtType';}
		$headerList['Payment<br />Method']='pmtMethod';
		if($showPO){$headerList['PO#']=0;}
		$headerList['Payment<br />Status']='pmtStatus';
		if(accessData('txnShowPromoCodes') && !$donationOnly){$headerList['Promo<br />Code']=0;}
		if(accessData('txnShowReceiptLink')){$headerList[$oTitle.'<br />Receipt']=0;}
		if(accessData('estoreSetup','howFoundUsList') && accessData('txnShowHowFoundInline')){$headerList['How Found Us']='howFoundUs';}
		
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
	
		$pmtPrefix=$row['pmtType']?ucfirst($row['pmtType']):(!accessData('estoreActive')&&accessData('eDonationsActive')?'Donation':'Order'); //payment type prefix for use below
		//setup frequency display here - this may be used in a couple different places below
		$deadTxn=strpos('sale auth pending echeck nocharge refunded',$row["pmtStatus"])===false?1:0;
		$refundTxn=$row["pmtStatus"]=='refunded'?1:0;
		
		@$bData=unserialize($row['billing'],['allowed_classes'=>false]); //unpack the billing data for possible use below
		@$sData=unserialize($row['shipping'],['allowed_classes'=>false]); //unpack the shipping data for possible use below
		$costs=unserialize($row['costs'],['allowed_classes'=>false]);
		
		## process link ##
		if(accessData('txnShowProcessLink')){
			$returnData.='<td align="center" style="background:#'.
			#($row["pmtStatus"]=='auth'||!$row["processDate"]||($row['shipOrder'] && !$row['shipDate']))?'f8ebdb':'d8edc8').';"><nobr><a name="processBtn_'.$row["id"].'" id="processBtn_'.$row["id"].'" href="/_libs/panel_setup.php?newPanel='.$curPanel.'--/_panels/admin/_estore_txn_details&orderID='.$row["orderID"].'&curPage='.$_SESSION['curPage'].'&';
			($deadTxn||$refundTxn?'ebc1c1':(!$row["processDate"]||($row['shipOrder'] && !$row['shipDate'] && !$costs['shipPickup'])?'f8ebdb':'d8edc8')).
			';"><nobr><a name="processBtn_'.$row["id"].'" id="processBtn_'.$row["id"].'" href="/_libs/panel_setup.php?newPanel='.$curPanel.'--/_panels/admin/_estore_txn_details&orderID='.$row["orderID"].'&curPage='.$_SESSION['curPage'].'&'.
			'" onmouseover="top.imageSwap(\'enter\',\'iconProcess_'.$row["id"].'\',\'navBottom\')" onmouseout="top.imageSwap(\'leave\',\'iconProcess_'.$row["id"].'\',\'navBottom\')"><img id="iconProcess_'.$row["id"].'" name="iconProcess_'.
			$row["id"].'" src="/_images/shared/icon_process_norm.png" border="0" alt="" /></a></nobr></td>';
		}
		
		## create new order btn ##
		if(accessData('txnShowNewOrderBtnInline')){
			$returnData.='<td align="center"><nobr><a name="newOrderBtn_'.$row["id"].'" id="newOrderBtn_'.$row["id"].'" href="javascript:void(0);" onclick="top.popupGate(\'addRecords\',\''.$row["id"].'\')"'.
			' onmouseover="top.imageSwap(\'enter\',\'iconNewOrder_'.$row["id"].'\',\'navBottom\')" onmouseout="top.imageSwap(\'leave\',\'iconNewOrder_'.$row["id"].'\',\'navBottom\')"><img id="iconNewOrder_'.$row["id"].'" name="iconNewOrder_'.
			$row["id"].'" src="/_images/shared/icon_add_norm.png" border="0" alt="" /></a></nobr></td>';
		}
		
		## batch print packing slips ##
		if(accessData('txnShowBatchPrint')){
			$returnData.='<td align="center" width="25"><input type="checkbox" class="panelBatchPrintBtn" name="batchPrintBtn_'.$rowInc.'" id="batchPrintBtn_'.$rowInc.'" value="'.$row['orderID'].'" onclick="batchPrintOrders();" /></td>';
		}
		
		## submit date ##
		$returnData.=cellDisplay(array('data'=>date("n/j/y\\<\\b\\r \\/\\>g:ia",$row["submitDate"]),'nobr'=>1));
		
		## shipping ##
		if(accessData('txnShowShipping') && !$donationOnly){
			if(@$row['shipOrder'] && !$costs['shipPickup']){
				$shpData=$row["shipDate"]?date("n/j/y",$row["shipDate"]):'Not Shipped';
				if($row['altShipItems']){$shpData.='<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;color:#990000;font-weight:bold;">Alt Ship</div>';}
				if($costs['shipSelect']){$shpData.='<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;color:#666;max-width:120px;white-space:normal;">'.$costs['shipSelect'].'</div>';}
				
            if($row['shipOrder'] && ($row['shipLabel']||!$row['shipDate']) && ($_SESSION['masterPrefs']['canadaShipping']||$_SESSION['masterPrefs']['globalShipping']) && ($sData['country']=='CA'||$sData['country']=='Canada') && $_SESSION['masterPrefs']['canadaPostShipLabels']){
               $shipLabel='/content/includes/_estore/_ship/canada-post.php?rt=label&rID='.$row['id'];
               if($row['shipDate']){
                  $shpData.='<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;"><a target="_blank" href="'.$shipLabel.'" class="bodySmallHot" style="font-weight:normal;text-decoration:none;">Show Label</a></div>';
               }else{
                  $shpData.='<div style="padding-top:8px;"><a class="cssBtn" target="_blank" href="'.$shipLabel.'" onclick="labelBtnClicked('.$row['id'].');" id="shipLabelBtn'.$row['id'].'" style="display:block;">Get Label</a></div>
                  <div style="padding-top:4px;"><a class="cssBtn" href="javascript:void(0);" onclick="inlineTxnAction('.$row['id'].',\'shipped\');" id="shippedTxnBtn'.$row['id'].'" style="display:block;">Shipped</a>
                  <input type="hidden" id="shipCarrier'.$row['id'].'" value="'.$row['shipCarrier'].'" /><input type="hidden" id="shipTracking'.$row['id'].'" value="'.$row['shipTracking'].'" /></div>';
               }
            }

				$returnData.=cellDisplay(array('data'=>$shpData,'class'=>$deadTxn||$refundTxn?'bodySmallLiteGray':($row["shipDate"]?"bodySmallGreen":"bodySmallDarkOrange"),
				'nobr'=>1,'style'=>('background:#'.($deadTxn||$refundTxn?'ebc1c1':($row["shipDate"]?'d8edc8':'f8ebdb')).';')));
			}elseif($costs['shipPickup']){
				$returnData.=cellDisplay(array('data'=>$costs['shipSelect'],'class'=>$deadTxn||$refundTxn?'bodySmallLiteGray':"bodySmallGreen",
				'nobr'=>1,'style'=>('background:#'.($deadTxn||$refundTxn?'ebc1c1':'d8edc8').';')));
			}else{
				$returnData.=cellDisplay(array('data'=>'n/a','class'=>'crosshatchBkgd bodySmallLiteGray'));
			}
		}
		if(accessData('txnShowShippingAddress') && !$donationOnly){
			if(@$row['shipOrder']){
				$shipLabel="";
				#foreach($sData as $k => $v){if($v && $k!='email' && $k!='comments' && ($k!='country' || ($v!='United States' && $v!='US'))){ $shipLabel.=($shipLabel&&$k!='state'&&$k!='firstName'&&$k!='lastName'?'<br />':($k=='state'?', ':' ')).$v; }} 
				$shipLabel=$sData['firstName'].' '.$sData['lastName'].'<br />'.
				($sData['address']?trim($sData['address']).'<br />':'').($sData['city']?trim($sData['city']).', ':'').($sData['state']?trim($sData['state']).' ':'').trim($sData['zip']).
				($sData['country']&&$sData['country']!='US'&&$sData['country']!='United States'?'<br />'.trim($sData['country']):'');
				$returnData.=cellDisplay(array('data'=>$shipLabel,'showNone'=>1,'align'=>'left','collapsableMenu'=>strval(accessData('txnShowShippingAddress'))=='toggle'?1:0));
			}else{
				$returnData.=cellDisplay(array('data'=>'n/a','class'=>'crosshatchBkgd bodySmallLiteGray'));
			}
		}
		
		## order ID ##
		$oHTML=$row["orderID"]
		#.($row['pmtPoNum']?'<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;font-size:9px;color:#585858;white-space:nowrap;">PO: '.$row["pmtPoNum"].'</div>':'')
		#.($row['pmtPoDoc']?'<div style="margin-top:2px;"><a class="cssBtn" href="'.$row['pmtPoDoc'].'" target="_blank" style="display:block;">PO Doc</a></div>':'')
		#.($row['txnGateway']?'<div style="padding-top:0px;font-size:9px;color:#585858;">gtwy: '.$row["txnGateway"].'</div>':'')
		.($row['txnID']?'<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;font-size:9px;color:#585858;">'.$row["txnID"].'</div>'.
      (stripos($row['txnID'],'Test')!==false?'<div style="padding-top:3px;"><div style="color:#fff;font-weight:bold;background:#aa0000;padding:4px 5px;border-radius:3px;line-height:1em;display:inline-block;">TEST TXN</div></div>':'')
      :'')
		.($row['autoID']?'<div style="padding-top:2px;font-size:9px;color:#585858;">recur: '.$row["autoID"].'</div>':'');
		if($row['pmtFrequency']){
			if(!$row['pmtFreqEnd'] || $row['pmtFreqEnd']>time()){
				$oHTML.='<div style="margin-top:3px;padding:3px 4px;background:#106a98;color:#fff;-moz-border-radius:3px;-webkit-border-radius:3px;border-radius:3px;">'.($row['pmtFrequency']?'Recur '.$row['pmtFrequency']:'')
				.($row['pmtWithdrawal']?'<div style="padding-top:2px;">'.($row['pmtFreqType']=='reorder'?'Next Order':'Withdrawal Date').': '.$row['pmtWithdrawal'].'</div>':'').'</div>';
			}
			if($row['pmtFreqEnd']){
				$oHTML.='<div style="padding-top:3px;margin-top:3px;border-top:1px solid #ccc;color:#741101;font-weight:normal;">Recurring '.$pmtPrefix.'<br />'.($row['pmtFreqEnd']>time()?'Ending':'Ended').' '.date("n/j/y",$row['pmtFreqEnd']).'</div>';
			}
		}
		$returnData.=cellDisplay(array('data'=>$oHTML,'style'=>'max-width:180px;'));
		
		## order user info ##
		$nmEm=(accessData('txnShowBillingInline')?'<strong>':'').$row['firstName'].' '.$row['lastName'].
		($row['acctID']&&accessData('accountsShowID')?' <span style="font-weight:normal;white-space:nowrap;">(id:'.$row['acctID'].')</span>':'').(accessData('txnShowBillingInline')?'</strong>':'').
		($row["eAdd"]?('<div '.(!accessData('txnShowBillingInline')?'style="padding-top:3px;"':'').'><a class="bodySmallHot" href="mailto:'.decryptData(accessData('encstr'),$row["eAdd"]).'">'.decryptData(accessData('encstr'),$row["eAdd"]).'</a></div>'):'');
		#($bData["phone"]||$sData["phone"]?('<div '.(!accessData('txnShowBillingInline')?'style="padding-top:3px;"':'').'>'.($bData["phone"]?$bData["phone"]:$sData["phone"]).'</div>'):'');
		//show billing data if requested
		if(accessData('txnShowBillingInline') && $row['billing'] && $row['billing']!='a:0:{}'){
			$nmEm.='<div style="padding-top:3px;">';
			if($bData['firstName']&&$row['firstName'].' '.$row['lastName']!=$bData['firstName'].' '.$bData['lastName']){$nmEm.='<span style="font-style:italic;">* '.$bData['firstName'].' '.$bData['lastName'].' *</span><br />';}
			$nmEm.=($bData['phone']?$bData['phone'].'<br />':'').($bData['address']?str_replace("\r\n","<br />",$bData['address']).'<br />':'').($bData['city']?$bData['city'].', ':'').($bData['state']?$bData['state'].' ':'').$bData['zip'].
			($bData['country']&&$bData['country']!='US'&&$bData['country']!='United States'?'<br />'.$bData['country']:'').'</div>';
		}
		//if this order is linked to a user account, add a live link to that account
		if(accessData('txnUserAccts') && $row['acctID']){
			#$acctLink='/_libs/access_router.php?emlnk=1&accessArea=adminPanels&openNavFS=0&defAdminPanel=_usracts&curPage=1&newFilters=1&filterShowRows=1000&filter__id='.$row['acctID'].'&userID='.$_SESSION['userID'].'&userPswd='.$_SESSION['userPswd'];
			$acctLink='/_libs/panel_setup.php?accessArea=adminPanels&newPanel=_usracts&curPage=1&newFilters=1&filterShowRows=1000&filter__id='.$row['acctID'].'&updateTopNav=1';
			$nmEm.='<div style="padding-top:4px;"><a class="bodySmallHot" href="'.$acctLink.'" style="text-decoration:none;font-weight:normal;'.(!accessData('txnShowBillingInline')?'margin-left:6px;':'').'">&bull; Show User Account &#x00bb;</a></div>';
		}
		#if(accessData('txnShowNewOrderBtnInline')){
		#	$nmEm.='<div style="padding-top:4px;"><a class="bodySmallHot" href="#" style="text-decoration:none;font-weight:normal;'.(!accessData('txnShowBillingInline')?'margin-left:6px;':'').'">&bull; Create New Order &#x00bb;</a></div>';
		#}
      if(($row['shipOrder']||$costs['shipPickup']) && !accessData('txnShowShippingAddress') && !accessData('txnShowBillingInline') && ($_SESSION['masterPrefs']['canadaShipping']||$_SESSION['masterPrefs']['globalShipping']) && $sData['country'] && $sData['country']!='US' && $sData['country']!='United States'){
         $nmEm.='<div style="padding-top:4px;white-space:normal;font-style:italic;color:#666;">'.($costs['shipPickup']?'Pick up in':'Ship to').' '.$sData['country'].'</div>';
      }
		
		$returnData.=cellDisplay(array('data'=>$nmEm,'nobr'=>1,'align'=>accessData('txnShowBillingInline')?'left':'center'));
		
		## company name ##
		if(accessData('estoreSetup','corporateCustomers')){
			$returnData.=cellDisplay(array('data'=>$row["company"].($row['taxID']?'<div style="padding-top:3px;font-size:9px;color:#585858;">TaxID: '.$row["taxID"].'</div>':''),'nobr'=>1,'showNone'=>1,'useGray'=>1));
		}
		
		## ordered items ##
		if(accessData('txnShowItemsInline')){
			$itmTxt=""; $items=$row['items']?unserialize($row['items'],['allowed_classes'=>false]):array(); //unpack the item data
			foreach($items as $item){
				$itmTxt.='<ul style="margin:0 0 0 8px;padding:0 0 0 8px;"><li>'.$item['title'].($item['itmOpt']&&!empty($item['optsTitle'])?' &#x203a; '.$item['optsTitle'].': '.$item['itmOpt']:'').($item['qty']?' ('.$item['qty'].')':'').'</li></ul>';
			}
			if($bData['comments']){$itmTxt.='<div style="padding-top:6px;max-width:300px;"><strong>User Comments:</strong><br />'.$bData['comments'].'</div>';}
			$returnData.=cellDisplay(array('data'=>$itmTxt,'showNone'=>1,'align'=>'left','style'=>'max-width:250px;','collapsableMenu'=>accessData('txnShowItemsInlineCollapsed')?1:0));
		}
		
		## order total ##
		$pmtTotal='$'.($row['pmtTotal']?$row['pmtTotal']:0)/*.(!accessData('txnShowPmtType')&&$freq?$freq:'')*/; //if not showing payment type below & frequency info is available, show it here
		#if($row["pmtStatus"]=='void'){$pmtTotal='--';}
		if($deadTxn){$pmtTotal='--';}
      if($row['pmtStatus']=='refunded'){$pmtTotal.='<div class="divDivider bodySmallRed">'.($row['pmtRefund']?'$'.$row['pmtRefund'].'<br />':'').'refunded</div>';}
      if(!empty($row['pmtCurrency'])&&($row['pmtCurrency']!='USD'||$canadaAdmin)){$pmtTotal.='<div style="padding-top:4px;white-space:normal;color:#666;font-weight:normal;">['.$row['pmtCurrency'].']</div>';}
		$returnData.=cellDisplay(array('data'=>$pmtTotal,'showNone'=>1,'class'=>'bodySmallBold'));
		
		## sales tax ##
		if(accessData('txnShowSalesTax') && !accessData('estoreSetup','noSalesTaxOpts') && !$donationOnly){
			if($row['pmtType']=='donation'){
				$returnData.=cellDisplay(array('data'=>'n/a','class'=>'crosshatchBkgd bodySmallLiteGray'));
			}else{
				#$returnData.=cellDisplay(array('data'=>(($costs['salesTax']||$costs['shipSalesTax'])&&$row["pmtStatus"]!='void'?'$'.(number_format($costs['salesTax']+$costs['shipSalesTax'],2,'.','')):''),
				$salesTax=(($costs['salesTax']||$costs['shipSalesTax'])&&!$deadTxn?(number_format(floatval($costs['salesTax'])+floatval($costs['shipSalesTax']),2,'.','')):0);
				$returnData.=cellDisplay(array('data'=>$salesTax>0?'$'.$salesTax:'','showNone'=>1,'useGray'=>1,'class'=>'bodySmallRed'));
			}
		}
		
		## payment type ##
		if(accessData('txnShowPmtType')){
			$pmtData=ucwords($row['pmtType'])/*.($freq?$freq:'')*/; //add frequency info here if available
			$returnData.=cellDisplay(array('data'=>$pmtData,'nobr'=>1));
		}
		
		## payment method ##
		$pmtDt=$row['pmtMethod']?accessData('pmtKeys',$row['pmtMethod']):'n/a';
		if(accessData('txnShowPmtDataInline')){
			#$pmtDt='<strong>Method</strong>: '.$pmtDt;
			$pmtDt='<span class="bodySmallBoldGreen">'.$pmtDt.'</span>';
			if($row['pmtDetails']){ $pShow="";
				if($maPswd || strpos($row['pmtDetails'],'|enc')===false){
					//unpack and display payment details if available
					$pmtDetails=unserialize($row['pmtDetails'],['allowed_classes'=>false]);
					foreach($pmtDetails as $pmtTitle=>$pmtData){
						$pmtTitle=explode('|',$pmtTitle);
						$pmtDisp=$pmtTitle[1]=='enc'?sslDecode($pmtData,$maPswd):($pmtTitle[1]=='sym'?decryptData(accessData('encstr'),$pmtData):$pmtData);
						if($pmtDisp){$pShow.=($pShow?'<br />':'').'<strong>'.str_replace('Card ','',$pmtTitle[0]).'</strong>: '.$pmtDisp;}
					}
				}
				//if there is a txnID and NOT pShow data, dont show alert because the real payment data is saved to the payment gateway anyway
				if($pShow || !$row['txnID']){$pmtDt.='<div style="padding-top:3px;" class="bodySmall'.($pShow?'Green':'Warning').'">'.($pShow?$pShow:'No Payment<br />Data Access').'</div>';}
			}
		}
		//moved up above in order ID column
		#if($row['pmtWithdrawal'] && (!$row['pmtFreqEnd'] || $row['pmtFreqEnd']>time())){$pmtDt.='<div style="padding-top:3px;" class="bodySmallBlue">['.($row['pmtFreqType']=='reorder'?'Next Order':'Withdrawal Date').': '.$row['pmtWithdrawal'].']</div>';}
		$returnData.=cellDisplay(array('data'=>$pmtDt,'nobr'=>accessData('txnShowPmtDataInline')?1:0,'showNone'=>1,'align'=>accessData('txnShowPmtDataInline')?'left':'center'));
		
		## order PO ##
		if($showPO){
			$returnData.=cellDisplay(array('data'=>$row["pmtPoNum"]
			.($row['pmtPoDoc']?'<div style="margin-top:2px;"><a class="cssBtn" href="'.$row['pmtPoDoc'].'" target="_blank" style="display:block;">PO Doc<img 
			src="/_images/shared/icon_arrowDown_norm.png" border="0" alt="" style="position:relative;top:1px;left:3px;" /></a></div>':'')
			));
		}
		
		## payment status ##
      $subscriptionSched=strpos(($row['txnID']??""),'sub_sched_')!==false?1:0;//10-12-26 Stripe subcriptions for Hudson Baseball
		$pmtStatus=$subscriptionSched?($row['pmtStatus']=='canceled'?'Canceled':'Pmt Schedule'):($row['pmtStatus']?($row['pmtStatus']=='refunded'&&$row['pmtRefund']&&floatval($row['pmtRefund'])<floatval($row['pmtTotal'])?'Partially<br />':'').
		accessData('pmtStatus',$row['pmtStatus']):'n/a').(floatval($row['pmtTotal'])>0 && !$row['txnID']?'<br /><span style="font-size:9px;">&bull;&nbsp;offline&nbsp;&bull;</span>':'');
		if($row['processDate']){$pmtStatus.="<br />".date("n/j/y",$row['processDate']);}
      if($row['pmtStatus']=='auth'&&$row['txnID']&&!$row['processDate']){$pmtStatus.="<br />until ".date("n/j/y",strtotime("+7 days",$row['submitDate']));}
		
		if(accessData('txnShowProcessInline') && $row["pmtStatus"]=='auth'){
			$pmtStatus.='<div style="padding-top:8px;"><a class="cssBtnTall" href="javascript:void(0);" onclick="inlineTxnAction('.$row['id'].',\'process\');" id="processTxnBtn'.$row['id'].'" style="display:block;"
			>Process<br />Payment</a></div>';
		}
		if($row['txnID'] && accessData('txnAllowVoid') && $row["pmtStatus"]=='auth'){
			$pmtStatus.='<div style="padding-top:8px;"><a class="cssBtn" href="javascript:void(0);" onclick="inlineTxnAction('.$row['id'].',\'void\',0,0,'.
			(in_array($row['pmtMethod'],accessData('paymentOptsVoid'))?1:0).');" id="voidTxnBtn'.$row['id'].'" style="display:block;width:45px;"
			>Void</a></div>';
		}
      if((accessData('txnAllowCancel') || $subscriptionSched) && $row["pmtStatus"]!='canceled'){ //6-15-26 Cavcom New Balance, 10-12-26 added Stripe subscription schedule cancellation for Hudson baseball
         $pmtStatus.='<div style="padding-top:6px;"><a class="cssBtn" href="javascript:void(0);" onclick="inlineTxnAction('.$row['id'].',\'cancel\',\''.
            $pmtRemain.'\','.(floatval($refunded)>0?1:0).','.(in_array($row['pmtMethod'],accessData('paymentOptsRefund'))?1:0).');" 
            id="refundTxnBtn'.$row['id'].'" style="display:block;width:45px;">Cancel</a></div>';
      }
		if($row['txnID'] &&!$subscriptionSched && accessData('txnAllowRefund') && $row["pmtMethod"]!='prepaid'){ //updated 9-24-24 to allow multiple partial refunds where allowed
         $refunded=number_format(floatval($row['pmtRefund']??0),2,'.','');
			$pmtRemain=number_format((floatval($row['pmtTotal']??0)-floatval($row['pmtRefund']??0)),2,'.','');
         if(($row["pmtStatus"]=='sale' && floatval($row["pmtTotal"])>0)||($row['pmtStatus']=='refunded' && floatval($pmtRemain)>0 && in_array($row['pmtMethod'],accessData('paymentOptsPartialRefund')??array()))){
            $pmtStatus.='<div style="padding-top:6px;"><a class="cssBtn" href="javascript:void(0);" onclick="inlineTxnAction('.$row['id'].',\'refund\',\''.
            $pmtRemain.'\','.(floatval($refunded)>0?1:0).','.(in_array($row['pmtMethod'],accessData('paymentOptsRefund'))?1:0).');" 
            id="refundTxnBtn'.$row['id'].'" style="display:block;width:45px;">Refund'.($row['pmtStatus']=='refunded' && floatval($pmtRemain)>0?'<br />More':'').'</a></div>';
         }
      }
		
		#$returnData.=cellDisplay(array('data'=>$pmtStatus,'class'=>$pmtClass,'showNone'=>1,'style'=>('background:#'.(strpos($pmtClass,"bodySmallWarning")!==false?'ebc1c1':($pmtClass=="bodySmallOrange"?'f8ebdb':'d8edc8')).';')));
		$returnData.=cellDisplay(array('data'=>$pmtStatus,'class'=>$deadTxn||$refundTxn?'bodySmallWarning':($row["pmtStatus"]=='sale'||$row["pmtStatus"]=='nocharge'?'bodySmallGreen':'bodySmallDarkOrange'),
		'showNone'=>1,'style'=>'background:#'.($deadTxn||$refundTxn?'ebc1c1;':($row["pmtStatus"]=='sale'||$row["pmtStatus"]=='nocharge'?'d8edc8':'f8ebdb').';')));
		
		## promo codes ##
		if(accessData('txnShowPromoCodes') && !$donationOnly){
			if($row['pmtType']=='donation'){
				$returnData.=cellDisplay(array('data'=>'n/a','class'=>'crosshatchBkgd bodySmallLiteGray'));
			}else{
				$returnData.=cellDisplay(array('data'=>$row['promoCode'].($row['autoPromoCode']?'<div>'.$row['autoPromoCode'].'</div>':''),'nobr'=>1,'showNone'=>1,'useGray'=>1));
			}
		}
		
		## receipt link ##
		if(accessData('txnShowReceiptLink')){
			$receiptLinks='<a href="'.accessData('txnReceiptPath').'?p='.urlencode(base64_encode($row['orderID'])).'&t='.urlencode(base64_encode($curPanel)).'" target="_blank" class="bodySmallHot" style="display:block;font-weight:normal;text-decoration:none;">View</a>
			<a href="javascript:void(0);" onclick="$(this).html(\'<span style=\\\'color:#444;\\\'>sending</span>\');document.tableForm.sendReceiptEmail.value='.$row["id"].';document.tableForm.updateRecords.value=1;document.tableForm.submit();" 
			class="bodySmallHot" style="display:block;font-weight:normal;text-decoration:none;margin-top:2px;padding-top:2px;border-top:1px solid #ccc;">Resend</a>';
			$returnData.=cellDisplay(array('data'=>$receiptLinks,'nobr'=>1));
		}
		
		##how found us display
		if(accessData('estoreSetup','howFoundUsList') && accessData('txnShowHowFoundInline')){
			$returnData.=cellDisplay(array('data'=>'<div style="max-width:200px;">'.$row['howFoundUs'].'</div>'));
		}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	case 'noDelete':
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	case 'noEdit':
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
   global $canadaAdmin;
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup($canadaAdmin?0:1,$canadaAdmin?0:1,1);
	}
}


?>