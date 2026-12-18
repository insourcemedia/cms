<?php 
## SETUP VARIABLE VALUES ## - NOTE THAT THE aCart SESSION CART VALUE WILL HAVE BEEN INITIALLY CREATED IN THE ENCLOSING _estore_transactions.php SCRIPT
$alert=""; $isAdmin=1; $retStr="";

//unpack variables if this page is called independently
$ajaxCalled=strpos($_SERVER['PHP_SELF'],'_estore_txn_purchases')!==false?1:0;
if($ajaxCalled){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//unpack any provided request variables
	#$varList=array('itmID','itmQty','itmAct','pCode','itmOpt'/*,'itmAddlOpt','itmAddlOptTitle'*/);
	foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key) && $val){
		@$$key=$reqVars[$key]=checkSlashes($val,0,0,1,1,1,0);
	}}
	//this script may be called directly to lookup account information OR update order totals - route here
	if($reqVars['eAct']){#error_log('eAct='.$reqVars['eAct']);
		//process according to requested action
		switch($reqVars['eAct']){
			case 'userLookup':
				if($eAdd){
					@$uRes=processDB('query',"SELECT * FROM `_usracts` WHERE `eAdd`='".encryptData(accessData('encstr'),$eAdd,1)."' LIMIT 1");
					@$uRow=processDB('rowCt',$uRes)>0?processDB('assoc',$uRes):array();
					$retStr='uActFound|'.(processDB('rowCt',$uRes)>0?'yes':'no').'~taxID|'.$uRow['taxID'].'~acctID|'.$uRow['id']; 
					if(!$reqVars['refRecUpdate']){ //if doing an initial updated based on a reference record, do NOT initially update the user, shipping and billing info from whatever may be in the user account
						$addVals=array('firstName','lastName','eAdd','phone','address','city','state','zip','country');
						foreach($addVals as $v){$retStr.="~".$v.'|'.($v=='eAdd'?decryptData(accessData('encstr'),$uRow[$v]):$uRow[$v]);}
						$uShipping=$uRow['shipping']?unserialize($uRow['shipping'],['allowed_classes'=>false]):array();
						foreach($addVals as $v){$retStr.="~s_".$v.'|'.(count($uShipping)>0?$uShipping[$v]:$uRow[$v]);}
						$uBilling=$uRow['billing']?unserialize($uRow['billing'],['allowed_classes'=>false]):array();
						foreach($addVals as $v){$retStr.="~b_".$v.'|'.(count($uBilling)>0?$uBilling[$v]:$uRow[$v]);}
					}
					//also update the current aCart data
					$_SESSION['aCart']['shipping']=$uShipping; $_SESSION['aCart']['billing']=$uBilling;
					//prep any saved admin usable payment data
					unset($_SESSION['aCart']['cc']); unset($_SESSION['aCart']['eft']);
					$pmtOpts=array('cc'=>array('ccName','ccType','ccNum','ccExpM','ccExpY'/*,'ccCVV'*/),'eft'=>array('eftAccount','eftRouting'));
					#error_log('apmt raw='.$uRow['apmt']);
					if(accessData('saveAdminPmtData') && $uRow['apmt']){
						//make sure a payment decryption key is available
						$fname=explode('.',$_SERVER['HTTP_HOST']); $fname=$fname[0]!='www'?$fname[0]:$fname[1]; $fpath=accessData('slk').$fname.'.php'; #error_log($fpath);
						if(is_file($fpath)){ #error_log('is file');
							require_once($fpath); //include ioncube encoded decryption key - $maPswd
							@$maPswd=decryptData(accessData('encstr'),base64_decode($maPswd)); //decrypt and unencode key
							if($maPswd){ #error_log('have maPswd'); //setup payment options
								@$apmt=unserialize(decryptData(accessData('encstr'),$uRow['apmt']),['allowed_classes'=>false]); if(!$apmt){$apmt=array();}
								foreach($pmtOpts as $pMethod => $pKeys){
									$_SESSION['aCart'][$pMethod]=array(); //reset cart array for current payment type
									foreach($pKeys as $pKey){
										if($apmt[$pKey]){$_SESSION['aCart'][$pMethod][$pKey]=encryptData(accessData('encstr'),sslDecode($apmt[$pKey],$maPswd));} //put the current payment value into the cart
										else{unset($_SESSION['aCart'][$pMethod]); break;} //if any value is missing from the apmt array for the current pMethod, clear the entire payment option from the cart
									}
								}
							}
						}
					}
					//now update or clear the frontend display values based on any discovered payment data here
					foreach($pmtOpts as $pMethod => $pKeys){
						foreach($pKeys as $pKey){
							$retStr.="~".$pKey."|"; $pVal=@$_SESSION['aCart'][$pMethod][$pKey]?decryptData(accessData('encstr'),$_SESSION['aCart'][$pMethod][$pKey]):"";
							if($pVal && in_array($pKey,array('ccNum','eftAccount','eftRouting'))){
								for($i=0;$i<(strlen($pVal)-4);$i++){$retStr.='*';} $retStr.=substr($pVal,-4);
							}else{
								$retStr.=$pVal;
							}
						}
						$retStr.=($pMethod=='cc'?"~".$pMethod."CVV|":"")."~".$pMethod."Save|checked"; //add instruction to make sure the pMethod save checkbox is checked - whether or not any values are returned
					}
					//also return instruction to run the cost refresh based on retrieved user account info (this should always be the LAST instruction in the return string)
					$retStr.="~costRefresh|";
					#error_log('retStr='.$retStr);
				}
			break;
			case 'updateCosts':
				#$ck=array('autoAll','cartTotal','hasPromo','promoDiscount','hasTax','salesTax','hasShipping','shipTotal','shipSelect');
				#foreach($ck as $k){$$k=checkSlashes(strip_tags($$k),0,0,1,1,0,0);}
				
				//record any address updates - force sales tax and shipping reload as well if some address values have changed
				#$_SESSION['aCart']['shipping']['firstName']="test person";
				if($s_firstName){$_SESSION['aCart']['shipping']['firstName']=$s_firstName;}
				if($s_lastName){$_SESSION['aCart']['shipping']['lastName']=$s_lastName;}
				if($s_address){$_SESSION['aCart']['shipping']['address']=$s_address;}
				if($s_city){$_SESSION['aCart']['shipping']['city']=$s_city;}
				if($s_state && $s_state!=$_SESSION['aCart']['shipping']['state']){$_SESSION['aCart']['shipping']['state']=$s_state; $updateShip=1; $_SESSION['aCart']['salesTaxRate']=0;}
				if($s_zip && $s_zip!=$_SESSION['aCart']['shipping']['zip']){$_SESSION['aCart']['shipping']['zip']=$s_zip; $updateShip=1; $_SESSION['aCart']['salesTaxRate']=0;}
				if($s_country){$_SESSION['aCart']['shipping']['country']=$s_country;}
				if($b_state && $b_state!=$_SESSION['aCart']['billing']['state']){$_SESSION['aCart']['billing']['state']=$b_state; if($_SESSION['masterPrefs']['billingTax']=='yes'){$_SESSION['aCart']['salesTaxRate']=0;}}
				if($b_zip && $b_zip!=$_SESSION['aCart']['billing']['zip']){$_SESSION['aCart']['billing']['zip']=$b_zip; if($_SESSION['masterPrefs']['billingTax']=='yes'){$_SESSION['aCart']['salesTaxRate']=0;}}
				#error_log('ship state='.$_SESSION['aCart']['shipping']['state'].', ship zip='.$_SESSION['aCart']['shipping']['zip']);
				
				//update shipping select if available
				if($shipSelect && $shipSelect!=$_SESSION['aCart']['shipSelect']){
					$_SESSION['aCart']['shipSelect']=$shipSelect;
					//update the shipping cost if available and allowed
					if(!$useCustomShipCost && !empty($_SESSION['aCart']['shipOpts']) && array_key_exists($_SESSION['aCart']['shipSelect'],$_SESSION['aCart']['shipOpts'])){
						$_SESSION['aCart']['shipTotal']=$_SESSION['aCart']['shipOpts'][$_SESSION['aCart']['shipSelect']];
					}
				}
				
				//DONT update the shipping cost if manual shipping cost is being used
				if($useCustomShipCost){ #error_log('using custom shipping costs');
					$skipShippingUpdate=1; $_SESSION['aCart']['shipTotal']=$shipTotal?$shipTotal:0;
				}
				//always include a free shipping option for admin orders
				$_SESSION['aCart']['forceFreeShipOpt']=1;
				
				//save or reset current promo code value
				$_SESSION['aCart']['promoCode']['value']=@$promoDiscount>0?number_format($promoDiscount,2,'.',''):0;
				
				//if cartRecalc was sent, recalculate cartTotal based on current cart content
				#error_log('cartRecalc='.$cartRecalc);
				if(($cartRecalc||!$cartTotal)/*&&count($_SESSION['aCart']['items'])>0*/){$cartTotal=0; foreach($_SESSION['aCart']['items'] as $k=>$v){$cartTotal+=$v['itemTotal'];}}
				$_SESSION['aCart']['cartTotal']=$cartTotal;
				
				//use the updateTotals script to calculate new order totals, sales tax and shipping values
				require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-updateTotals.php");
				
				#error_log('shipOptCt='.count($_SESSION['aCart']['shipOpts']).', shipOptsError='.$_SESSION['aCart']['shipOptsError']);
				
				//send back updated order values - starting with shipping options and selection if available
				if($_SESSION['aCart']['shipOpts'] && count($_SESSION['aCart']['shipOpts'])>0){
					$shipOpts='';
					foreach($_SESSION['aCart']['shipOpts'] as $k => $v){$shipOpts.=($shipOpts?'::':'').$k;}
					$retStr.=($retStr?'~':'').'shipSelect|'.$shipOpts; 
					if($_SESSION['aCart']['shipSelect']){$retStr.='~shipSelected|'.$_SESSION['aCart']['shipSelect'];}
				}
				//send back other cost values
				$retStr.=($retStr?'~':'').'promoDiscount|'.($_SESSION['aCart']['promoCode']['value']?number_format($_SESSION['aCart']['promoCode']['value'],2,'.',''):'');
				$ckVals=array('cartTotal','subTotal','salesTax','shipSalesTax','shipTotal','orderTotal');
				foreach($ckVals as $ck){$retStr.=($retStr?'~':'').$ck.'|'.($_SESSION['aCart'][$ck]?number_format($_SESSION['aCart'][$ck],2,'.',''):'');}
				
			break;
		}
		print $retStr; exit;
	}
}
	
//function to add an item to the cart array if it doesnt already exist ## THIS SECTION SHOULD ROUGHLY MATCH THE ESTORE-CART-CONTENT.PHP UPDATEITEM() SCRIPT ##
function updateItemAdm($itmKey,$itmID,$updateVals){
	//if this item is not yet in the cart, add it here
	if(!$_SESSION['aCart']['items'][$itmKey]){
		//setup initial values
		$_SESSION['aCart']['items'][$itmKey]=array('id'=>$itmID,'qty'=>0,'cID'=>time()); //create a unique cart ID for this item, CANNOT use record ID since there may be multiple options selected for one DB item record, each as its own cart item
		//add standard values from this item's database record
		@$iRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `id`='".$itmID."' LIMIT 1");
		@$iRow=processDB('assoc',$iRes);
		## THIS SECTION SHOULD ROUGHLY MATCH THE ESTORE-CART-CONTENT.PHP UPDATEITEM() SCRIPT - MERGE AT SOME POINT  ## - //NOTE in here we do not calculate auto discounts as in the cart
		//add other item data from the items database
		$itemOpts=$updateVals['itmOpt']&&$iRow['invArray']?unserialize($iRow['invArray'],['allowed_classes'=>false]):0;
		$addCols=array('itemNum','itemType','invType','title','description','myimg_main','price','onSale','salePrice','inventory','qtyFixed','weight','itmNote','noteTitle','noPhysical',#'inventoryHideLevel',
		'noShip','noShipCanada','noShipGlobal','noFreeShip','freeShip','pickupOnly','noSalesTax','noPromo','noBulk','backorderedUntil','memAcctReq','userAcctReq','altShipItem','nonFreeStream','noMemDiscount','autoDiscounted','streamAccessDays','hasStream','hasFiles'); 
		foreach($addCols as $col){
			if($col=='weight' && $_SESSION['masterPrefs']['itemMultiOptionWeights'] && $itemOpts && $itemOpts[$updateVals['itmOpt']]['weight']){ //9-2-21 DBH - if tthis item has an option based weight variant, use it instead of standard item weight
				$wt=$itemOpts[$updateVals['itmOpt']]['weight']; $iRow['weight']=strpos($wt,'.')!==false?number_format($wt,1,'.',''):intval($wt);
			}
		   if($col=='hasStream'){$iRow[$col]=$iRow['itemType']=='stream'||($iRow["itemType"]=='multi_type'&&$iRow["libfile_media"])?1:0;} //9-2-21 DBH - indicate whether a stream is available with this item, needed for multi_type items
			if($col=='hasFiles'){$iRow[$col]=$iRow['itemType']=='download'||($iRow["itemType"]=='multi_type'&&($iRow['multiFiles']||$iRow["libfile_file"]))?1:0;} //9-2-21 DBH - indicate whether a download is available with this item, needed for multi_type items
			if($col=='streamAccessDays'){ //added for MAS 7-9-20
				if($iRow['itemType']!='stream'){continue;} //no need to add streamAccessDays value to non-stream items
				if(!$iRow['streamAccessDays']&&$_SESSION['masterPrefs']['streamAccessDays']){$iRow['streamAccessDays']=$_SESSION['masterPrefs']['streamAccessDays'];} //use either item specific or global streamAccessDays value if available
				#error_log('stream access days: '.$iRow['streamAccessDays']);
			}
			if($col=='description'){$iRow[$col]='';} //DONT save the actual description text - not sure why we would save this and some product descriptions are LONG HTML
			if($col=='qtyFixed' && ($_SESSION['masterPrefs']['qtyFixed']||$iRow['itemType']!='physical')){$iRow[$col]=1;} //force fixed quantity if globally specified OR this is not a physical item
			if($col=='myimg_main'&&!$iRow['myimg_main']){ //use an alternative image if myimg_main is not available
				$iRow['myimg_main']=$iRow['myimg_play']?$iRow['myimg_play']:(is_file($_SERVER['DOCUMENT_ROOT'].'/_uploads/estore_images/_source/_default.jpg')?'/_uploads/estore_images/_source/_default.jpg':'');
			} 
			if($col=='inventory'){ 
				//setup current inventoryHideLevel variable for inventory reduction below
				$availableInventoryReduce=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($iRow['inventoryHideLevel']?intval($iRow['inventoryHideLevel']):0);
				//if this item contains sub-option selection data, use the specific option inventory
				if($itemOpts){
					@$iRow['inventory']=intval($itemOpts[$updateVals['itmOpt']]['inventory']);
					$_SESSION['aCart']['items'][$itmKey]['optsTitle']=$iRow['optsTitle']?$iRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle'];
					//if tracking alternate inventory, save the available alt inventory here as well - setup for ZUBAZ kitted items
					if($_SESSION['masterPrefs']['trackAltInventory']){
						@$_SESSION['aCart']['items'][$itmKey]['invAlt']=$itemOpts[$updateVals['itmOpt']]['invAlt']-=$availableInventoryReduce; 
						if($_SESSION['aCart']['items'][$itmKey]['invAlt']<0){$_SESSION['aCart']['items'][$itmKey]['invAlt']=0;}
					}
				}
				//reduce the inventory number stored here by the current inventoryHideLevel
				$iRow['inventory']-=$availableInventoryReduce; if($iRow['inventory']<0){$iRow['inventory']=0;}
			}
			//capture itemOpt number if available and applicable
			if($col=='itemNum' && $itemOpts){
				$_SESSION['aCart']['items'][$itmKey]['itmOptID']=$itemOpts[$updateVals['itmOpt']]['rID']; //capture the unique ID for this item option regardless of whether itemOptNums are being used
				if($_SESSION['masterPrefs']['itemMultiOptionsNums']){
					$_SESSION['aCart']['items'][$itmKey]['itmOptNum']=($itemOpts[$updateVals['itmOpt']]['itemNum']?$itemOpts[$updateVals['itmOpt']]['itemNum']:$itemOpts[$updateVals['itmOpt']]['rID']); //also capture the itmOptNum if available
				}
			}
			if($col=='price' && $itemOpts){ //if this item contains sub-option selection data, use the specific option price variant if specified
				$pVar=floatval($itemOpts[$updateVals['itmOpt']]['price']);
				if($pVar>0){ $ckPrices=array('price','salePrice');
					foreach($ckPrices as $cPrice){if($iRow[$cPrice]){
						$iDir=$itemOpts[$updateVals['itmOpt']]['dir'];
						#$iRow[$cPrice]=number_format(($iDir=='fixed'?$i['price']:($iDir=='less'?$basePrice-$i['price']:$basePrice+$i['price'])),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').')':'').
						$optPrice=$iDir=='more'?$iRow[$cPrice]+$pVar:($iDir=='less'?$iRow[$cPrice]-$pVar:$pVar);
						if($optPrice<0){$optPrice=0;} //be sure the final option price is NOT below zero
						$iRow[$cPrice]=number_format($optPrice,($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
					}}
				}
			}
			$_SESSION['aCart']['items'][$itmKey][$col]=$iRow[$col];
		}
	}
	
	//now add or update provided values (THESE MAY OVERWRITE DB VALUES ADDED ABOVE)
	foreach($updateVals as $k=>$v){
		###	NOTE THAT FOR ADMIN ORDERS, WE COMPLETELY SKIP ANY INVENTORY GATE KEEPING ###
		//if the update is a quantity, make sure there is enough inventory to cover the request - IF inventory is being tracked
		//NOTE that if there is NOT enough inventory for a promo based item, simply REMOVE that item from the cart - DO NOT FLAG A WARNING
		/*if($k=='qty'){ 
			if($_SESSION['masterPrefs']['trackInventory'] && intval($_SESSION['aCart']['items'][$itmKey]['inventory'])<intval($v)){
				if(strpos($itmKey,'promoItem')===0 || intval($_SESSION['aCart']['items'][$itmKey]['inventory'])==0){
					$removeItem=1;
				}else{
					$itemAlert.="Sorry, you cannot raise the quantity for <strong>".str_replace('<br />',' ',$_SESSION['aCart']['items'][$itmKey]['title']).
					($_SESSION['aCart']['items'][$itmKey]['itmOpt']?' ('.$_SESSION['aCart']['items'][$itmKey]['itmOpt'].')':'')."</strong> higher than <strong>".$_SESSION['aCart']['items'][$itmKey]['inventory'].'</strong>';
					$v=$_SESSION['aCart']['items'][$itmKey]['inventory'];
				}
			}elseif($_SESSION['aCart']['items'][$itmKey]['qtyFixed']>0){ //if the item has a fixeed quantity, always use that quantity
				$v=$_SESSION['aCart']['items'][$itmKey]['qtyFixed'];
			}
		}*/
		//update the cart item with the current updateVal
		$_SESSION['aCart']['items'][$itmKey][$k]=$v;
	}
	//update the total cost for this item
	$itemVals=$_SESSION['aCart']['items'][$itmKey]; 
	$_SESSION['aCart']['items'][$itmKey]['itemTotal']=$itemVals['qty']*($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price']);

	$_SESSION['aCart']['items'][$itmKey]['itemFinalTotal']=$_SESSION['aCart']['items'][$itmKey]['itemTotal']; //NOT CALCULATING ANY PROMO VALUES HERE - in estore-cart-content this value reflects total AFTER promo value is removed

}

//process updates if an item ID was provided
if($itmID){
	//create an item key for use in the cart items array - membership item may also be represented by the number 999999
	$itmKey='item'.($itmID=='999999'||$itmID=='membership'?'Membership':$itmID).($itmOpt?' '.$itmOpt:''); //include the item option in the item key if an option value has been provided
	$initItmID=$itmID; $initItmKey=$itmKey;  //save these initial item identifiers for possible use below - especially in ajax updates - as the standard variable names may be populated with alternate values later
	//if itmAct=='remove', remove the current item from the cart (if it exists)
	if($itmAct=='remove' && @$_SESSION['aCart']['items'][$itmKey]){unset($_SESSION['aCart']['items'][$itmKey]);}
	//if itmAct=='add', add itmQty value, or 1, to whatever existing qty there is
	if($itmAct=='add'||$itmAct=='update'){
		if(intval($itmQty)<=0){$itmQty=1;} //make sure we're adding at least a quantity of one
		//only add the itmQty value onto existing cart item value if this is an add action - since add comes from outside the cart, and doesn't include any possible current cart qty for this item
		if($itmAct=='add' && $_SESSION['aCart']['items'][$itmKey]){$itmQty+=$_SESSION['aCart']['items'][$itmKey]['qty'];}
		$updateArgs=array('qty'=>intval($itmQty),'itmOpt'=>$itmOpt/*,'itmAddlOpt'=>$itmAddlOpt,'itmAddlOptTitle'=>$itmAddlOptTitle*/);
		updateItemAdm($itmKey,$itmID,$updateArgs);
	}
}


//if an alert was generated, show it here
if($alert){print '<div style="color:#ff0000;margin-bottom:10px;font-size:13px;">'.$alert."</div>";} ?>
<div style="margin:1px;">
	<?php if($_SESSION['aCart']['txnID']){ ?><div class="bodySmallWarning" style="padding-bottom:10px;">(<strong>NOTE -</strong> alterations to purchased items <strong>WILL NOT</strong> change payment totals)</div><?php } ?>
    <table class="tableSetup" style="background:#fff;width:495px;" cellpadding="6" cellspacing="0">
        <tr class="bodySmallBold tableHeader">
        <td align="center" valign="middle">Remove</td>
         <!--<td align="center" valign="middle">Preview</td>-->
        <?php if($_SESSION['masterPrefs']['itemNums']){ ?><td align="center" valign="middle">Item #</td><?php } ?>
        <td align="center" valign="middle">Item Name</td>
        <td align="center" valign="middle">Quantity</td>
        <!--<td align="center" valign="middle">Total</td>-->
        </tr>
        <?php
        $rowCt=0; 
		//reset certain cart variables - these values are reset because they are based on cart contents - SHIPPING will be updated, if needed, in the updateTotals script
		### NOTE that we are only updating a subset of information that is calculated in the front-end cart - MANY STEPS ARE SKIPPED HERE, OR MAY BE OVERRIDDEN BY THE ADMIN ###
		$cartVals=array('itemCount','salesTaxableValue','salesTax','cartTotal','discountTotal','taxableTotal','subTotal','orderTotal','cartWeightTotal','shipOrder','noFreeShip','freeShipCt','pickupOnly'); 
		foreach($cartVals as $val){$_SESSION['aCart'][$val]=0;}
        //now update cart session and display values
		foreach($_SESSION['aCart']['items'] as $itmKey => $itemVals){
			//update cart total item count
			$_SESSION['aCart']['itemCount']+=$itemVals['qty'];
			//update item count and cart cost totals
			$_SESSION['aCart']['cartTotal']+=$itemVals['itemTotal']; 
			//if item is taxable, add its value to the taxable total
			if(!$itemVals['noSalesTax']){ 
				#$_SESSION['aCart']['taxableItems'][]=$itmKey; 
				$_SESSION['aCart']['taxableTotal']+=$itemVals['itemTotal'];
			} 
			//if the current item is shippable, setup shipOrder value and increment the cart weight total
			if(!$itemVals['noShip'] && !$itemVals['pickupOnly'] && ($itemVals['itemType']=='physical'||($itemVals['itemType']=='membership' && $itemVals['weight']>0))){
				$_SESSION['aCart']['shipOrder']=1;
				$_SESSION['aCart']['cartWeightTotal']+=($itemVals['weight']*$itemVals['qty']);
			}
			//next update the layout
            $rowCt++;
            print '<tr class="row'.($rowCt%2==0?'Even':'Odd').'">
            <td align="center" valign="middle"><img src="/_images/shared/icon_removeLg_norm.png" id="rmvBtn'.$itemVals['cID'].'" class="handCursor" onclick="updateCart('."'remove','".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."',1".');"
            onmouseover="opener.imageSwap(\'enter\',\'rmvBtn'.$itemVals['cID'].'\',\'popWin\');" onmouseout="opener.imageSwap(\'leave\',\'rmvBtn'.$itemVals['cID'].'\',\'popWin\');" /></td>';
            #<td align="center" valign="middle" style="padding:4px;"><a 
            #href="'.imageOutput(array('src'=>$itemVals['libimg_1'],'format'=>'jpg','maxW'=>400,'maxH'=>400,'quality'=>70,'output'=>"screenPop",'cropToW'=>0,'cropToH'=>0,'noEnlarge'=>0,'closeBtn'=>1)).'"
            #>'.imageOutput(array('outputFolder'=>'shopThumbs','src'=>$itemVals['libimg_1'],'format'=>'jpg','maxW'=>142,'maxH'=>105,'quality'=>70,'output'=>"img",'cropToW'=>1,'cropToH'=>1)).'</a></td>
            if($_SESSION['masterPrefs']['itemNums']){ print '<td align="center" valign="middle">'.$itemVals['itemNum'].
			($itemVals['itmOptNum']?($itemVals['itemNum']?'<br />':'').'<span style="color:#662b2b;">'.$itemVals['itmOptNum'].'</span>':'').'</td>';}
			print '<td align="center" valign="middle">'.$itemVals['title'].($itemVals['itmOpt']?'<br /><span style="color:#662b2b;">'.$itemVals['optsTitle'].': '.$itemVals['itmOpt']:'').'</span></td>
            <td align="center" valign="middle">
                <input id="qty_'.$itemVals['cID'].'" type="text" value="'.$itemVals['qty'].'" style="width:25px;margin:0px;" onkeyup="alertQtyAlt('."'".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."',1".');" />
                <div style="position:relative;top:6px;padding-bottom:8px;line-height:normal;display:none;" id="qtyUpdateDiv_'.$itemVals['cID'].'"><a 
				href="javascript:void(0);" onclick="updateCart('."'qty','".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."',1".');"
                class="alertRed bold">Update&nbsp;&#x00bb;</a></div>
            </td>';
            #<td align="right" valign="middle" style="white-space:nowrap;">$'.number_format($itemVals['itemTotal'],2,'.','').'</td>
            print '</tr>';
        }
    	?>
    </table>  
    <table border="0" cellpadding="0" cellspacing="0" class="formTable barYellow" style="width:495px;">
        <tr>
        <td align="center"><div style="padding:3px 9px 3px 9px;white-space:nowrap;">
        <select name="prodAdd" id="prodAdd" style="width:<?php print 280; #!$_SESSION['aCart']['txnID']?215:260; ?>px;"><option value="">-- Select Item To Add --</option>
        <?php
        @$iRes=processDB('query',"SELECT `itemNum`,`title`,`id`,`invType`,`invArray`,`inventory` FROM `_estore_items` WHERE `approved`='1' ORDER BY `title` ASC");
        while($iRow=processDB('assoc',$iRes)){
			//break out all item options as well
			if($iRow['invType']=='multiple' && $iRow['invArray']){
				$itemOpts=unserialize($iRow['invArray'],['allowed_classes'=>false]);
				foreach($itemOpts as $t=>$i){
					#print '<option value="'.$iRow['id'].'|'.$t.'">'.($_SESSION['masterPrefs']['itemNums']?$iRow['itemNum'].' - ':'').$iRow['title'].' : '.$t.'</option>'."\n";
					$alertItemOptNum=$_SESSION['masterPrefs']['itemNums']&&$_SESSION['masterPrefs']['itemMultiOptionsNums']&&$i['itemNum']?$i['itemNum']:'';
					$alertItemNum=$_SESSION['masterPrefs']['itemNums']?($alertItemOptNum?$alertItemOptNum.($iRow['itemNum']?' (parent: '.$iRow['itemNum'].')':''):$iRow['itemNum']):'';
					print '<option value="'.$iRow['id'].'|'.$t.'">'.($alertItemNum?$alertItemNum.' - ':'').$iRow['title'].' : '.$t.'</option>'."\n";
				}
			}else{
            	print '<option value="'.$iRow['id'].'|">'.($_SESSION['masterPrefs']['itemNums']?$iRow['itemNum'].' - ':'').$iRow['title'].'</option>'."\n";
			}
        }
        ?>
        </select>&nbsp;&nbsp;
    	<a href="javascript:void(0);" onclick="adminAddToCart();" class="cssBtn"><img src="/_images/shared/icon_add.gif" border="0" />&nbsp;Add&nbsp;Item</a><?php /*if(!$_SESSION['aCart']['txnID']){ ?>
        &nbsp; <a href="javascript:void(0);" onclick="adminUpdateTotals();" class="cssBtn"><img src="/_images/shared/icon_reloadGreen_norm.png" border="0" />&nbsp;Update&nbsp;Cost&nbsp;Totals</a><?php }*/ ?>
       	<!--<input type="hidden" name="up_cartTotal" id="up_cartTotal" value="<?php
		#$cartTotal=0;
        #foreach($_SESSION['aCart']['items'] as $k=>$v){$cartTotal+=$v['itemTotal'];}
		#print number_format($cartTotal,2,'.','');
		?>" />-->
        <script type="text/javascript">
			function adminAddToCart(){
				//check for any option selection before updating the cart
				prodVals=$('#prodAdd').val().split('|');
				updateCart('add',prodVals[0],prodVals[1],'',1);
			}
			<?php if(!$_SESSION['aCart']['txnID'] && $ajaxCalled){ #if the current order items have been updated (this called via ajax after initial inline setup) and there is no existing txnID, then update all order totals ?>
				adminUpdateOrderValues(1);
			<?php } ?>
		</script>
        </div></td>
        </tr>
    </table>
     
   
</div>











