<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'id': 
		#case 'acctID':
		case 'deleted':
		case 'alertDate':
		case 'pmtPath':
		case 'bulkDiscount':
		case 'promoCode':
		case 'autoPromoCode':
		case 'creditCode':
		case 'items':
		case 'costs':
		case 'pmtTotal':
		case 'pmtRefund':
		case 'Last Modified':
		case 'orderPrefs':
		case 'pmtFreqType':
		case 'pmtFreqAlert': 
      case 'userAgent':
         $colName='SkipCol'; break;
		case 'pmtFrequency':
		case 'pmtWithdrawal':
		case 'pmtFreqEnd':  if(!accessData('txnShowFreqOpts')){$colName='SkipCol';} break;
		case 'pmtPoNum':
		case 'pmtPoDoc': if(in_array('po',accessData('paymentOptions'))==false){$colName='SkipCol';} break;
		case 'shipping': if(!accessData('txnShowShipping') || accessData('estoreSetup','csvShipAddressBreakdown')){$colName='SkipCol';} break;
		case 'shipDate':
		case 'shipTracking': if(!accessData('txnShowShipping')){$colName='SkipCol';} break;
		case 'billing': if(!accessData('txnShowBilling')){$colName='SkipCol';} break;
		case 'pmtDetails': if(!$_SESSION['maPswd'] || !accessData('dwnldOrderPmtData') || /*@$row['pmtStatus']!='auth' ||*/ (!$_SERVER['HTTPS'] && accessData('liveServer'))){$colName='SkipCol';} break;
		case 'howFoundUs': $colName='How Did You Find Us?'; break;
		case 'firstName': $colName='First Name'; break;
		case 'lastName': $colName='Last Name'; break;
		case 'company':
		case 'taxID': if(!accessData('estoreSetup','corporateCustomers')){$colName='SkipCol';} break;
		//case 'alertDate': $colName='AlertSent'; break;
		//case 'pmtMethod': $colName='Payment Method'; break;
	}
	return $colName;
}

function addCustomColHeads(&$colCt,$totalCols,$place='end'){
	switch($place){
		case 'start':
		break;
		case 'end':
			#addColumnHeader($colName,$curField);
			#addColumnHeader("Used",'usedCt');
			if(accessData('txnShowPromoCodes')){
				addColumnHeader("Promo Code",'promoCodeDisp',$colCt++);$totalCols++;
				if(accessData('estoreSetup','autoPromosActive')){addColumnHeader("Auto Promo Code",'autoPromoCodeDisp',$colCt++);$totalCols++;}
				if(accessData('estoreSetup','creditPromosActive')){addColumnHeader("Credit Code",'creditPromoCodeDisp',$colCt++);$totalCols++;}
			}
			addColumnHeader("Item #",'itemsNums',$colCt++);$totalCols++;
			addColumnHeader("Item Name",'itemsNames',$colCt++);$totalCols++;
			addColumnHeader("Item Notes",'itemsNotes',$colCt++);$totalCols++;
			addColumnHeader("Qty",'itemsQty',$colCt++);$totalCols++;
			addColumnHeader("Price",'itemsPrice',$colCt++);$totalCols++;
			addColumnHeader("Initial Cart Total",'costsCartTotal',$colCt++);$totalCols++;
			if(accessData('txnShowPromoCodes')){
				addColumnHeader("Promo Discount",'costsPromoDiscount',$colCt++);$totalCols++;
				if(accessData('estoreSetup','autoPromosActive')){addColumnHeader("Auto Promo Discount",'costsAutoPromoDiscount',$colCt++);$totalCols++;}
				if(accessData('estoreSetup','creditPromosActive')){addColumnHeader("Credit Code Discount",'costsCreditPromoDiscount',$colCt++);$totalCols++;}
			}
			if(accessData('estoreSetup','bulkCostDiscounts') || accessData('estoreSetup','bulkShipDiscounts')){
				addColumnHeader("Bulk Discount",'costsBulkDiscount',$colCt++);$totalCols++;
			}
			addColumnHeader("Cart Subtotal",'costsCartSubtotal',$colCt++);$totalCols++;
			addColumnHeader("Shipping Cost",'costsShipping',$colCt++);$totalCols++;
			addColumnHeader("Sales Tax",'costsTax',$colCt++);$totalCols++;
			addColumnHeader("Order Total",'costsOrderTotal',$colCt++);$totalCols++;
			if(accessData('txnAllowRefund')){
				addColumnHeader("Refund Total",'costsRefundTotal',$colCt++);$totalCols++;
			}
			if(accessData('zip2taxUser')){
				addColumnHeader("State Tax",'costsTaxState',$colCt++);$totalCols++;
				addColumnHeader("County Tax",'costsTaxCounty',$colCt++);$totalCols++;
				addColumnHeader("City Tax",'costsTaxCity',$colCt++);$totalCols++;
				addColumnHeader("Special Tax",'costsTaxSpecial',$colCt++);$totalCols++;
			}
			if(!accessData('estoreSetup','noSalesTaxOpts')){addColumnHeader("Tax Calc State",'costsTaxCalcState',$colCt++);$totalCols++;}
			if(accessData('zip2taxUser')){
				addColumnHeader("Tax Calc Zip",'costsTaxCalcZip',$colCt++);$totalCols++;
				addColumnHeader("Tax Calc Rate",'costsTaxCalcRate',$colCt++);$totalCols++;
			}
			if(accessData('estoreSetup','csvShipAddressBreakdown')){
				addColumnHeader("Ship Street",'shipAddress',$colCt++);$totalCols++;
				addColumnHeader("Ship City",'shipCity',$colCt++);$totalCols++;
				addColumnHeader("Ship State",'shipState',$colCt++);$totalCols++;
				addColumnHeader("Ship Zip",'shipZip',$colCt++);$totalCols++;
				addColumnHeader("Ship Country",'shipCountry',$colCt++);$totalCols++;
				addColumnHeader("Ship Phone",'shipPhone',$colCt++);$totalCols++;
			}
			####### MAS EXTRA START #######
			if($GLOBALS['masSite']){
				addColumnHeader("Associated Event",'assocEvent',$colCt++);$totalCols++;
				addColumnHeader("Event Instructor",'eventInstruct',$colCt++);$totalCols++;
			}
			######## MAS EXTRA END ########
		break;
	}
	return $totalCols;
}


function customCellContent($curCol,$cData,$row,$inXtraRow=0){
	global $xtraRows, $curRowVals;
	
	//setup an array to hold unpacked data needed a few different times below - this allows the data to be unpacked just once
	if(!$curRowVals || $curRowVals['id']!=$row['id']){
		$curRowVals=array(
			'id'=>$row['id'],
			'costs'=>empty($row['costs'])?[]:unserialize($row['costs'],['allowed_classes'=>false]),
			'pmtDetails'=>empty($row['pmtDetails'])?[]:unserialize($row['pmtDetails'],['allowed_classes'=>false]),
			'items'=>empty($row['items'])?[]:unserialize($row['items'],['allowed_classes'=>false]),
			'shipping'=>empty($row['shipping'])?[]:unserialize($row['shipping'],['allowed_classes'=>false]),
			'billing'=>empty($row['billing'])?[]:unserialize($row['billing'],['allowed_classes'=>false])
		); 
	}
	
	//process any custom cell content
	switch($curCol){
		####### MAS EXTRA START #######
		case 'assocEvent':
			if($row['colCode']){
				@$eRes=processDB('query',"SELECT `title` FROM `events_setup` WHERE `pswd`='".$row['colCode']."' LIMIT 1");
				@$eRow=processDB('assoc',$eRes);
				@$cData=$eRow['title'];
			}
		break;
		case 'eventInstruct':
			if($row['evtCode']){
				@$eRes=processDB('query',"SELECT `instructor`,`instructor2` FROM `events` WHERE `pswd`='".$row['evtCode']."' LIMIT 1");
				@$eRow=processDB('assoc',$eRes);
				@$cData=$eRow['instructor'].($eRow['instructor2']?' / '.$eRow['instructor2']:'');
			}
		break;	
		######## MAS EXTRA END ########
		case 'id': 
		#case 'acctID':
		case 'deleted':
		case 'alertDate':
		case 'pmtPath':
		case 'promoCode':
		case 'autoPromoCode':
		case 'creditCode':
		case 'items':
		case 'costs':
		case 'pmtTotal':
		case 'pmtRefund':
		case 'Last Modified': $cData='SkipCell'; break; 	
		#case 'submitDate':
		case 'processDate':$cData=$cData?date("n/j/y",$cData):'--'; break;
		case 'shipDate': $cData=accessData('txnShowShipping')?($cData?date("n/j/y",$cData):'--'):'SkipCell'; break;
		case 'pmtFreqType': $cData=accessData('txnShowFreqOpts')?$cData:'SkipCell'; break;
		case 'pmtFrequency': $cData=accessData('txnShowFreqOpts')?($cData?$cData:''):'SkipCell'; break;
		case 'pmtWithdrawal': $cData=accessData('txnShowFreqOpts')?($cData?'Next Pmt: '.$cData:''):'SkipCell'; break;
		case 'pmtFreqEnd': $cData=accessData('txnShowFreqOpts')?($cData?'Pmt End: '.date("n/j/y",$cData):''):'SkipCell'; break;
		case 'shipTracking':
			if(!accessData('txnShowShipping')){$cData='SkipCell';}
			else{
				$costs=$curRowVals['costs'];
				$cData=($costs['shipSelect']?$costs['shipSelect']:'').($row['shipTracking']?(($costs['shipSelect']?"\n":'').'Tracking: '.$row['shipTracking']):'');
			}
		break;
		case 'shipAddress':
		case 'shipCity':
		case 'shipState':
		case 'shipZip':
      case 'shipCountry':
      case 'shipPhone':
			$ship=unserialize($row['shipping'],['allowed_classes'=>false]);
			$shipCol=strtolower(str_replace('ship','',$curCol));
			$cData=$ship[$shipCol];
         if(!$cData && $curCol=='shipPhone'){
            $bill=unserialize($row['billing'],['allowed_classes'=>false]);
            $cData=$bill['phone'];
         }
		break;
		case 'shipping':
			if(!accessData('txnShowShipping')){$cData='SkipCell';}
			else{
				$ship=$curRowVals['shipping'];
				#$cData=$ship['firstName'].' '.$ship['lastName']."\n".$ship['address']."\n".$ship['city'].", ".$ship['state']."  ".$ship['zip']."\n".$ship['country'].($ship['phone']?"\n".$ship['phone']:"").($ship['fax']?"\nfax: ".$ship['fax']:"").($ship['comments']?"\ncomments: ".$ship['comments']:""); //comments seem to cause output to choke sometimes
				$cData=$ship['firstName'].' '.$ship['lastName']."\n".$ship['address']."\n".$ship['city'].", ".$ship['state']."  ".$ship['zip']."\n".$ship['country'].($ship['phone']?"\n".$ship['phone']:"").($ship['fax']?"\nfax: ".$ship['fax']:"");
			}
		break;
		case 'billing':
			if(!accessData('txnShowBilling')){$cData='SkipCell';}
			else{
				$bill=$curRowVals['billing'];
				#$cData=$bill['firstName'].' '.$bill['lastName']."\n".$bill['address']."\n".$bill['city'].", ".$bill['state']."  ".$bill['zip']."\n".$bill['country'].($bill['phone']?"\n".$bill['phone']:"").($bill['fax']?"\nfax: ".$bill['fax']:"").($bill['comments']?"\ncomments: ".$bill['comments']:""); //comments seem to cause output to choke sometimes
				$cData=$bill['firstName'].' '.$bill['lastName']."\n".$bill['address']."\n".$bill['city'].", ".$bill['state']."  ".$bill['zip']."\n".$bill['country'].($bill['phone']?"\n".$bill['phone']:"").($bill['fax']?"\nfax: ".$bill['fax']:"");
			}
		break;
		case 'promoCodeDisp': $cData=accessData('txnShowPromoCodes')?($row['promoCode']?$row['promoCode']:''):'SkipCell'; break;
		case 'autoPromoCodeDisp': $cData=accessData('estoreSetup','autoPromosActive')?($row['autoPromoCode']?$row['autoPromoCode']:''):'SkipCell'; break;
		case 'creditPromoCodeDisp': $cData=accessData('estoreSetup','creditPromosActive')?($row['creditCode']?$row['creditCode']:''):'SkipCell'; break;
		
		case 'pmtMethod': $cData=$cData?accessData('pmtKeys',$cData):'n/a'; break;
		/*case 'items':
			$items=unserialize($cData,['allowed_classes'=>false]);
			$cData="";
		 	foreach($items as $itmKey => $itemVals){
				$cData.=($cData?"\n":"").($itemVals['itemNum']?($itemVals['itemNum'].' : '):'').html_entity_decode($itemVals['title'])."\n[Qty: ".$itemVals['qty']."] [Price: $".number_format($itemVals['itemTotal'],2,'.','').($itemVals['onSale']?" / sale price":"")."]";
			}
			#a:2:{s:5:"item1";a:11:{s:2:"id";s:1:"1";s:3:"qty";i:1;s:5:"title";s:36:"MNRI Dynamic &amp; Postural Reflexes";s:5:"price";s:2:"65";s:6:"onSale";s:1:"1";s:9:"salePrice";s:2:"45";s:11:"description";s:0:"";
			#s:6:"weight";s:2:"26";s:8:"libimg_1";s:40:"/_uploads/store_items/_source/manual.jpg";s:9:"inventory";s:2:"10";s:9:"itemTotal";i:45;}s:5:"item2";a:11:{s:2:"id";s:1:"2";s:3:"qty";i:2;s:5:"title";s:24:"MNRI Archetype Movements";s:5:"price";s:2:"45";s:6:"onSale";s:1:"1";s:9:"salePrice";s:2:"35";s:11:"description";s:436:"Something here about this awesome and important DVD sdaf dasf dsfksdjf dl adskljf salkjh dljk; hadsfjlk sadhfkljasd fhjkasdlfdashjf sadhjkl fgdsfghkjld shjfkldfhsdkjl hf hdjklf hdjklg dhfgklj hgjdkflh gdklfjsdaf dasf dsfksdjf dl adskljf salkjh dljk; hadsfjlk sadhfkljasd fhjkasdlfdashjf sadhjkl fgdsfghkjld shjfkldfhsdkjl hf hdjklf hdjklg dhfgklj hgjdkflh gdklfjgh dkjlghdkjfladsh fkjldhf kljdfh o[ij erkl[fgsjkdl;gfdj;klgdf test ending";s:6:"weight";s:1:"5";s:8:"libimg_1";s:37:"/_uploads/store_items/_source/DVD.png";s:9:"inventory";s:2:"30";s:9:"itemTotal";i:70;}}
		break;*/
		case 'itemsNums':
		case 'itemsNames':
		case 'itemsNotes':
		case 'itemsQty':
		case 'itemsPrice':
			if($inXtraRow){$cData='SkipCell';}
			else{
				$items=$curRowVals['items']; if(empty($items)){$items=[];}
				$cData=""; $itemCt=0;
				foreach($items as $itmKey => $itemVals){ $itemCt++;
					//if there is more than one item, create separate rows for additional items if requested
					$newData="";
					switch($curCol){
						case 'itemsNums': $newData=($itemVals['itemNum']||$itemVals['itmOptNum'])&&$_SESSION['masterPrefs']['itemNums']?($itemVals['itmOptNum']?$itemVals['itmOptNum']:$itemVals['itemNum']):''; break;
						case 'itemsNames': $newData=$itemVals['title'].($itemVals['itmOpt']?' - '.$itemVals['optsTitle'].': '.$itemVals['itmOpt']:''); break;
						case 'itemsNotes': $newData=str_replace('?','',$itemVals['itmNote']); break; //question mark here will most likely represent characters that can't be translated - BLC 1/4/21
						case 'itemsQty': $newData=$itemVals['qty']; break;
						case 'itemsPrice': $newData=number_format($itemVals['itemTotal'],2,'.',''); break;
					}
					if(count($items)>1 && $itemCt>1 && accessData('txnShowItemsInRowsXLS')){
						if(!$xtraRows[$itmKey]){$xtraRows[$itmKey]=array('orderID'=>$row['orderID'],'txnID'=>$row['txnID']);}
						$xtraRows[$itmKey][$curCol]=strip_tags($newData);
					}else{
						$cData.=($cData?"\n":"").strip_tags($newData); 
					}
					#$cData.="\n[Qty: ".."] [Price: $"..($itemVals['onSale']?" - sale price":"")."]";
				}
			}
		break;
		case 'costsCartTotal':
		case 'costsPromoDiscount':
		case 'costsAutoPromoDiscount':
		case 'costsCreditPromoDiscount':
		case 'costsBulkDiscount':
		case 'costsCartSubtotal':
		case 'costsShipping':
		case 'costsTax':
		case 'costsOrderTotal':
		case 'costsRefundTotal':
		case 'costsTaxState':
		case 'costsTaxCounty':
		case 'costsTaxCity':
		case 'costsTaxSpecial':
		case 'costsTaxCalcState':
		case 'costsTaxCalcZip':
		case 'costsTaxCalcRate':
			$deadTxn=strpos('sale auth pending echeck nocharge refunded',$row["pmtStatus"])===false?1:0;
			$costs=$curRowVals['costs']; //FIND A WAY NOT TO HAVE TO UNSERIALIZE THIS EVERY TIME THROUGH THE FUNCTION
			$cData="";
			switch($curCol){
				case 'costsCartTotal': $cData.=$deadTxn||empty($costs['cartTotal'])?0:number_format($costs['cartTotal'],2,'.',''); break;
				case 'costsPromoDiscount': $cData.=$deadTxn||empty($costs['promoDiscount'])?0:'-'.number_format($costs['promoDiscount'],2,'.',''); break;
				case 'costsAutoPromoDiscount': $cData.=$deadTxn||empty($costs['autoPromoDiscount'])?0:'-'.number_format($costs['autoPromoDiscount'],2,'.',''); break;
				case 'costsCreditPromoDiscount': $cData.=$deadTxn||empty($costs['creditDiscount'])?0:'-'.number_format($costs['creditDiscount'],2,'.',''); break; ## NOT YET IMPLIMENTED UNIVERSALLY - SEE SAJ SITE ##
				case 'costsBulkDiscount': $cData.=$deadTxn||empty($costs['bulkDiscount'])?0:'-'.number_format($costs['bulkDiscount'],2,'.',''); break;
				case 'costsCartSubtotal': $cData.=$deadTxn||empty($costs['subTotal'])?0:number_format($costs['subTotal'],2,'.',''); break;
				case 'costsShipping': $cData.=$deadTxn||empty($costs['shipTotal'])?0:number_format($costs['shipTotal'],2,'.',''); break;
				case 'costsTax': $cData.=$deadTxn||empty($costs['salesTax'])?0:number_format(floatval($costs['salesTax'])+floatval($costs['shipSalesTax']),2,'.',''); break;
				case 'costsOrderTotal': $cData.=$deadTxn||empty($costs['orderTotal'])?0:number_format($costs['orderTotal'],2,'.',''); break;
				case 'costsRefundTotal': $cData.=$deadTxn||!$row['pmtRefund']?0:number_format($row['pmtRefund'],2,'.',''); break;
				case 'costsTaxState': 
				case 'costsTaxCounty':
				case 'costsTaxCity':
				case 'costsTaxSpecial':
					$tClass=strtolower(str_replace('costsTax','',$curCol));
					#$tString=strpos('costsTaxCkState costsTaxCkZip',$curCol)!==false?1:0;
					#if($deadTxn || !$costs['salesTaxBreakdown'] || !$costs['salesTaxBreakdown'][$tClass]){$cData.=$tString?'':0;}
					if($deadTxn || !$costs['salesTaxBreakdown'] || !$costs['salesTaxBreakdown'][$tClass]){$cData.=0;}
					elseif($tString){$cData.=$costs['salesTaxBreakdown'][$tClass];}
					else{
						//calculate based on actual taxable order total
						#$tTotal=$costs['subTotal']+($costs['shipSalesTax']?$costs['shipTotal']:0);
						#$tClassPerc=floatval($costs['salesTaxBreakdown'][$tClass]/100);
						#$tValue=$tTotal*$tClassPerc;
						//OR calculate based on total tax collected
						$tTotal=$costs['salesTax']+$costs['shipSalesTax'];
						#$tClassPerc=floatval(($costs['salesTaxBreakdown'][$tClass]/($costs['salesTaxBreakdown']['rate']?($costs['salesTaxBreakdown']['rate']/100):$costs['salesTaxRate']))/100);
						$tClassPerc=floatval(($costs['salesTaxBreakdown'][$tClass]/($costs['salesTaxBreakdown']['rate']/100))/100);
						$tValue=$tTotal*$tClassPerc;
						#error_log('tTotal='.$tTotal.", costs['salesTaxBreakdown'][$tClass]=".$costs['salesTaxBreakdown'][$tClass].', tClassPerc='.$tClassPerc.', tValue='.$tValue);
						$cData.=number_format($tValue,2,'.',''); 
					}
				break;
				case 'costsTaxCalcState': $cData.=$costs['salesTaxState']; break;
				case 'costsTaxCalcZip': $cData.=$costs['salesTaxZip']; break;
				case 'costsTaxCalcRate': $cData.=$costs['salesTaxRate']?(floatval($costs['salesTaxRate'])*100).'%':''; break;
			}
		break;
		case 'pmtTotal': $cData='SkipCell';/*$cData="$".$cData;*/ break;
		case 'pmtMethod': $cData=$cData?accessData('pmtKeys',$cData):'n/a'; break;
		case 'pmtStatus': $cData=$cData?($row['pmtStatus']=='refunded'&&floatval($row['pmtRefund'])<floatval($row['pmtTotal'])?'Partially ':'').accessData('pmtStatus',$cData):'n/a'; break;
		case 'pmtDetails':
			//disable download if not allowed - even if master password is available - also only show payment data for authorized payments
			if(!$_SESSION['maPswd'] || !accessData('dwnldOrderPmtData') || !$cData || /*@$row['pmtStatus']!='auth' ||*/ (!$_SERVER['HTTPS'] && accessData('liveServer'))){$cData='--';}
			else{ 
				//unpack and display payment details if available
				$pmtDetails=$curRowVals['pmtDetails']; $cData=""; $maPswd=decryptData(accessData('encstr'),$_SESSION['maPswd']);
				foreach($pmtDetails as $pmtTitle=>$pmtData){
					$pmtTitle=explode('|',$pmtTitle);
					$pmtDisp=$pmtTitle[1]=='enc'?sslDecode($pmtData,$maPswd):($pmtTitle[1]=='sym'?decryptData(accessData('encstr'),$pmtData):$pmtData);
					$cData.=($cData?'<br />':'').($pmtDisp?('<strong>'.$pmtTitle[0].'</strong>: '.$pmtDisp):'<span style="color:#FF0000;">No Access</span>');
				}
			}
		break;
	}
	return $cData;
}

#function addCustomCellContent(){;
	#addCellContent($cData,$curType);
	#return;
#}


?>