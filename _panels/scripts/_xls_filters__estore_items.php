<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

//include the registration process functions
#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/site_functions.php");

//setup subcategory groups if available
if($_SESSION['sitePanels'][$_SESSION['curPanel']]['subCatGroups']){
	$subCatGroups=array();
	$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$_SESSION['curPanel']."_subcat' ORDER BY `dispOrder`+0 ASC");
	while($scRow=processDB('assoc',$scRes)){
		$subCatGroups['subcat_'.$scRow['id']]=$scRow;
	}
}

function customColHead($colName){
	global $subCatGroups;
	//check for display col restrictions in the _setup script - also ALWAYS include any custom subcats - SETUP FOR ZUBAZ
	$forceCol=0; $origColName=$colName;
	if(is_array($_SESSION['masterPrefs']['itemXlsOutputCols']) && count($_SESSION['masterPrefs']['itemXlsOutputCols'])>0){
		 if(!in_array($colName,$_SESSION['masterPrefs']['itemXlsOutputCols']) && strpos($colName,'subcat_')===false){return 'SkipCol';}else{$forceCol=1;}
		 #elseif(in_array($colName,$_SESSION['masterPrefs']['itemXlsOutputCols']) || strpos($colName,'subcat_')!==false)
	}
	//prep any custom column headers
	switch($colName){
		case 'id': 
		case 'deleted':
		case 'action':
		case 'itemType':
		case 'assocItems':
		case 'Last Modified':
		case 'Display Order':
		case 'optsTitle':
		case 'invType':
		case 'lookupURL':
		case 'galleryData':
		case 'libfile_file':
		case 'libfile_media':
		case 'mediaThumbSelect':
		case 'myimg_play':
		//case 'myimg_main':
		case 'description':
		case 'features':
		case 'specs':
		case 'related_include': #$colName='Always Related Items'; break;
		case 'related_exclude': #$colName='Never Related Items'; break;
		#case 'saleCatOnly':
			$colName='SkipCol'; 
		break;
		case 'sizeChart': $colName='Size Chart'; break;
		case 'descID': $colName='Desc ID'; break;
		case 'itemGroup': $colName='Group #'; break;
		case 'title': $colName='Title'.($_SESSION['masterPrefs']['itemMultiOptions']?' > Options':''); break;
		case 'myimg_main': $colName='Item Image'; break;
		case 'inventory': if(!accessData('estoreSetup','trackInventory')){$colName='SkipCol';} break;
		case 'invArray': if(!accessData('estoreSetup','trackInventory')||accessData('estoreSetup','itemMultiOptionsNums')){$colName='SkipCol';}else{$colName='Inventory<br />Breakdown';} break;
		case 'featured': if(!accessData('estoreSetup','featured')){$colName='SkipCol';} break;
		case 'main_feature': if(!accessData('estoreSetup','mainFeature')){$colName='SkipCol';} break;
		case 'salePrice': if(!accessData('estoreSetup','showSalePricing')){$colName='SkipCol';}else{ $colName='Sale Price';} break;
		case 'onSale': if(!accessData('estoreSetup','showSalePricing')){$colName='SkipCol';}else{$colName='On Sale';} break;
		case 'saleCatOnly': if(!accessData('estoreSetup','showSaleCatOnly')){$colName='SkipCol';}else{$colName='Sale Cat<br />Only';} break;
		case 'freeShip': if(!accessData('estoreSetup','freeShip')){$colName='SkipCol';}else{$colName='Free Ship';} break;
		case 'noFreeShip': if(!accessData('estoreSetup','freeShip')){$colName='SkipCol';}else{$colName='Disallow<br />Free Ship';} break;
		case 'noSalesTax': if(accessData('estoreSetup','noSalesTaxOpts')){$colName='SkipCol';}else{$colName='Sales Tax<br />Exempt';} break;
		case 'noPromo':  if(!accessData('estoreSetup','promosActive')){$colName='SkipCol';}else{$colName='Promo Code<br />Exempt';} break;
		case 'noBulk':  if(!accessData('estoreSetup','bulkCostDiscounts')&&!accessData('estoreSetup','bulkShipDiscounts')){$colName='SkipCol';}else{$colName='Bulk Discount<br />Exempt';} break;
		case 'itemNum': if(!accessData('estoreSetup','itemNums')){$colName='SkipCol';}else{$colName='Item #';} break;
		case 'itemUPC': if(!accessData('estoreSetup','itemUPCs')){$colName='SkipCol';}else{$colName='UPC #';} break;
		case 'webOnly': if(!accessData('estoreSetup','webOnly')){$colName='SkipCol';}else{$colName='Web<br />Exclusive';} break;
		case 'inventoryAlert': if(!accessData('estoreSetup','trackInventory') || !accessData('estoreSetup','inventoryAlert')){$colName='SkipCol';}else{$colName='Show Low<br />Inventory';} break;
		case 'inventoryHideLevel': if(!accessData('estoreSetup','trackInventory') || !accessData('estoreSetup','inventoryHideLevel')){$colName='SkipCol';}else{$colName='Hide Remaining<br />Inventory';} break;
		case 'newUntil': if(!accessData('estoreSetup','newUntil')){$colName='SkipCol';}else{$colName='New<br />Until';} break;
		case 'tags': if(accessData('estoreSetup','hideTagsInput')){$colName='SkipCol';}else{$colName='Tags';} break;
		case 'Display Order': $colName='Display<br />Order'; break;
		case 'approved': $colName='Published'; break;
		case 'subcategory': $colName=$subCatGroups?'SkipCol':'Subcategory'; break;
		case 'noShipCanada':
			if((accessData('estoreSetup','canadaShipping') || accessData('estoreSetup','globalShipping')) && accessData('estoreSetup','canadaShippingExcludeOpt')){$colName='Canada Ship<br />Exempt';}else{$colName='SkipCol';}
		break;
		case 'noShipGlobal':
			if(accessData('estoreSetup','globalShipping') && accessData('estoreSetup','globalShippingExcludeOpt')){$colName='Global Ship<br />Exempt';}else{$colName='SkipCol';}
		break;
		case 'storeShow': if(accessData('estoreSetup','storeShowCheckbox')){$colName='Show in<br />Store';}else{$colName='SkipCol';} break;
		default:
			if(strpos($colName,'subcat_')===0){
				$colName=$subCatGroups[$colName]['title'];
				if(!$colName){$colName='SkipCol';}
			}
		break;
	} 
	//override skipcol if forcing column use above
	if($forceCol && $colName=='SkipCol'){$colName=$origColName;}
	return $colName;
}

function addCustomColHeads(&$colCt,$totalCols,$place='end'){
	#addColumnHeader('Used','usedCt',$colCt++);$totalCols++;
	switch($place){
		case 'start':
		break;
		case 'end':
			//ONLY show total items ordered if an order datespan was specified - saving calculations below if not needed
			if($GLOBALS['purchaseDateStart'] && $GLOBALS['purchaseDateEnd']){
				$pHead="Total Orders".($GLOBALS['purchaseDateStart'] && $GLOBALS['purchaseDateEnd']?"\n".date("n/j/y",$GLOBALS['purchaseDateStart']).' - '.date("n/j/y",$GLOBALS['purchaseDateEnd']):"");
				addColumnHeader($pHead,'orderCount',$colCt++);$totalCols++;
				$pHead2="Ordered By".($GLOBALS['purchaseDateStart'] && $GLOBALS['purchaseDateEnd']?"\n".date("n/j/y",$GLOBALS['purchaseDateStart']).' - '.date("n/j/y",$GLOBALS['purchaseDateEnd']):"");
				addColumnHeader($pHead2,'orderDetails',$colCt++);$totalCols++;
			}
		break;
	}
	return $totalCols;
}	

function customCellContent($curCol,$cData,$row,$inXtraRow=0){#error_log($curCol);
	global $xtraRows, $curRowVals;
	
	
	//process any custom cell content
	switch($curCol){
		## CAVCOM MOD ##
		#case 'description':
		#	$cData=explode("<hr />\r\n",$cData,2);
		#	$cData=strip_tags($cData[1]);
		#break;
		
		case 'title':
			$cData=trim(str_replace("\n"," ",str_replace("\r\n"," ",$row['title'])));
		break;
		
		case 'itemGroup':
			#$cData="";
			#if($_SESSION['masterPrefs']['itemMultiOptionsNums'] && $row['invType']=='multiple'/* && $row['invArray']*/){
				//ALWAYS include an itemGroup value - on re-import this will signal a new item, whether single or multi-option
				$cData=$row['itemGroup']?$row['itemGroup']:$row['itemNum'];
			#}
		break;
		
		case 'itemNum': //show individual option item numbers if store is configured this way (override main record itemNum value)
		case 'itemUPC': //show individual option item numbers if store is configured this way (override main record itemUPC value)
		case 'inventory':
			if($inXtraRow){$cData='SkipCell';}
			else{
				if($_SESSION['masterPrefs']['itemMultiOptionsNums'] && $row['invType']=='multiple' && $row['invArray']){
					$cData=""; $invArray=unserialize($row['invArray'],['allowed_classes'=>false]); $invInc=0;
					foreach($invArray as $t => $i){ $invInc++;
						#'rID','order','title','inventory','price','dir'
						#$cData.=($cData?"<br />":"")/*.$i['title'].': '*/.$i[$curCol]/*.($i['price']?' <span style="color:#990000;">($'.$i['price'].' '.$i['dir'].')</span>':'')*/;
						#if($invInc==1 && $curCol!='title'){$cData="";}
						#	if($curCol=='itemNum'){$cData="";}
						#	else{$cData=($curCol=='title'?$row[$curCol].' - ':'').$i[$curCol];}
						#}
						if($curCol=='inventory'/* && $invInc>1*/){
							$xKey='_'.rand(1,9999999);
							//$xtraRows[$xKey]=$row;
							#$xtraRows[$xKey]['invArray']="";
							$xtraRows[$xKey]['itemNum']=$i['itemNum'];
							$xtraRows[$xKey]['itemUPC']=$i['itemUPC'];
							#$xtraRows[$xKey]['title']=$row['title'].' - '.$i['title'];
							$xtraRows[$xKey]['title']='> '.$i['title'];
							$xtraRows[$xKey]['inventory']=$i['inventory'];
							if($i['saleCat']){$xtraRows[$xKey]['saleCatOnly']=$i['saleCat'];}
							$xtraRows[$xKey]['price']=$i['price'];
							if($i['price']&&$i['dir']){
								$optPrice=$i['dir']=='more'?$row['price']+$i['price']:($i['dir']=='less'?$row['price']-$i['price']:$i['price']);
								if($optPrice<0){$optPrice=0;} //be sure the final option price is NOT below zero
								$xtraRows[$xKey]['price']=$optPrice;
							}
						}
					}
				}
			}
		break;
		
		case 'inventoryAlert': $cData=intval($_SESSION['masterPrefs']['inventoryAlertGlobal']?$_SESSION['masterPrefs']['inventoryAlertGlobal']:$row['inventoryAlert']); break;
		case 'inventoryHideLevel': $cData=intval($_SESSION['masterPrefs']['inventoryHideGlobal']?$_SESSION['masterPrefs']['inventoryHideGlobal']:$row['inventoryHideLevel']); break;
		case 'invArray':
			if($row['invType']=='multiple' && $row['invArray']){ 
				$cData=""; $invArray=unserialize($row['invArray'],['allowed_classes'=>false]); $invInc=0;
				foreach($invArray as $t => $i){ $invInc++;
					#'rID','order','title','inventory','price','dir'
					#if(!$_SESSION['masterPrefs']['itemMultiOptionsNums']){
					$cData.=($cData?"<br />":"").($i['title'].': ').$i['inventory']/*.($i['price']?' <span style="color:#990000;">($'.$i['price'].' '.$i['dir'].')</span>':'')*/;
					#}
				}
			}else{
				$cData="";
			}
			
		break;
		case 'myimg_main':
			$cData=basename($cData);
		break;
		case 'category':
			$eRes=processDB('query',"SELECT `title` FROM `_categories` WHERE `id`='".$cData."' LIMIT 1");
			$eRow=processDB('assoc',$eRes);
			$cData=$eRow['title'];
		break;
		case 'newUntil':
			$cData=!$cData?'':date("n/j/y",$cData);
		break;
		case 'tags':
		case 'subcategory':
			$cData=implode("\n",explode(',',$cData));
		break;
		case 'orderCount':
			//list purchased items and date purchased BETWEEN the specified search dates (if search dates were provided)
			$cData="";$purchaseCt=0; $GLOBALS['orderDetails']="";
			/*@$pRes=processDB('query',"SELECT `eAdd`,`purchases` FROM `_usracts` WHERE `purchases` LIKE '%s:2:\"id\";s:".strlen($row['id']).":\"".$row['id']."\";%'");
			//if no date range was specified, only show the summary of purchases, if date range was specified, show detail of who purchased when
			if(!@$GLOBALS['purchaseDateStart'] && !@$GLOBALS['purchaseDateEnd']){
				@$cData=processDB('rowCt',$pRes)>0?processDB('rowCt',$pRes):'0';		
			}else{
				while(@$pRow=processDB('assoc',$pRes)){
					//unserialize the purchases and see if the current product purchase date falls within the specified purchase date range - if provided
					$prods=unserialize($pRow['purchases'],['allowed_classes'=>false]);
					foreach($prods as $curProd){
						if($curProd['id']==$row['id'] && (!@$GLOBALS['purchaseDateStart'] || !@$GLOBALS['purchaseDateEnd'] || ($curProd['date']>=$GLOBALS['purchaseDateStart'] && $curProd['date']<=$GLOBALS['purchaseDateEnd']))){
							$cCt++;
							$cData.=($cData?"\n":'').date("n/j/y",$curProd['date']).' - '.decryptData(accessData('encstr'),$pRow['eAdd']);
						}
					}
				}
				//display the purchase total at the top of the purchase history list
				$cData='Total: '.$cCt."\n".$cData; 
			}*/
			//check estore transactions table
			if(table_exists('_estore_transactions')){
				@$qString="SELECT `submitDate`,`items`,`eAdd` FROM `_estore_transactions` WHERE `items` LIKE '%s:2:\"id\";s:".strlen($row['id']).":\"".$row['id']."\";%' AND `deleted`!='1' AND `pmtStatus`!='unconfirmed'";
				if($GLOBALS['purchaseDateStart'] && @$GLOBALS['purchaseDateEnd']){$qString.=" AND `submitDate`>='".$GLOBALS['purchaseDateStart']."' AND `submitDate`<='".$GLOBALS['purchaseDateEnd']."'";} 
				if($GLOBALS['filter__usedPromoCodes'] && $GLOBALS['filter__usedPromoCodes']!='All'){$qString.=" AND `usedPromoCodes`='".escapeString($GLOBALS['filter__usedPromoCodes'])."'";}
				if($GLOBALS['filter__purchases'] && $GLOBALS['filter__purchases']!='All'){$qString.=" AND `estoreItems` LIKE '%:\"".escapeString($GLOBALS['filter__estoreItems'])."\";s:%'";}
				#error_log($qString);
				@$pRes=processDB('query',$qString);
				while(@$pRow=processDB('assoc',$pRes)){
					//now break out the products found in each purchase transaction
					$prods=unserialize($pRow['items'],['allowed_classes'=>false]);
					$purchaseCt+=($prods['item'.$row['id']]['qty']?$prods['item'.$row['id']]['qty']:1); //always count at least ONE for the quantity
					$GLOBALS['orderDetails'].=($GLOBALS['orderDetails']?"\n":"").date("n/j/y",$pRow['submitDate']).' - '.decryptData(accessData('encstr'),$pRow['eAdd']);
				}
			}
			//check older transaction history table if available
			if(table_exists('txn_history')){
				$qString="SELECT `submitDate`,`purchases`,`payer_email` FROM `txn_history` WHERE `purchases` LIKE '%s:2:\"id\";s:".strlen($row['id']).":\"".$row['id']."\";%'";
				if($GLOBALS['purchaseDateStart'] && @$GLOBALS['purchaseDateEnd']){$qString.=" AND `submitDate`>='".$GLOBALS['purchaseDateStart']."' AND `submitDate`<='".$GLOBALS['purchaseDateEnd']."'";} 
				if($GLOBALS['filter__usedPromoCodes'] && $GLOBALS['filter__usedPromoCodes']!='All'){$qString.=" AND `usedPromoCodes`='".escapeString($GLOBALS['filter__usedPromoCodes'])."'";}
				if($GLOBALS['filter__purchases'] && $GLOBALS['filter__purchases']!='All'){$qString.=" AND `purchases` LIKE '%:\"".escapeString($GLOBALS['filter__estoreItems'])."\";s:%'";}
				#error_log($qString);
				@$pRes=processDB('query',$qString);
				while(@$pRow=processDB('assoc',$pRes)){
					//now break out the products found in each purchase transaction
					$prods=unserialize($pRow['purchases'],['allowed_classes'=>false]);
					foreach($prods as $curProd){
						if($curProd['id']==$row['id']){
							$purchaseCt+=1;
							$GLOBALS['orderDetails'].=($GLOBALS['orderDetails']?"\n":"").date("n/j/y",$pRow['submitDate']).' - '.$pRow['payer_email'];
							break;
						}
					}
				}
			}
			//display the purchase total at the top of the purchase history list
			$cData=$purchaseCt==0?'0':$purchaseCt;
		break;
		case 'orderDetails':
			$cData=$GLOBALS['orderDetails']; //this value will have been created in the orderCount column step
		break;
	}
	
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>