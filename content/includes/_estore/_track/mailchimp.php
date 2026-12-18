<?php #MailChimp eCommerce API integration
//https://github.com/drewm/mailchimp-api
//https://mailchimp.com/developer/marketing/api/ecommerce-stores/
//https://us1.api.mailchimp.com/playground/

############################################################################################################################

/*
## MAILCHIMP ECOMMERCE DATABASE TABLE SETUP ##
CREATE TABLE `_mailchimp` (
  `id` int(11) NOT NULL,
  `mcUserID` varchar(40) NOT NULL,
  `mcCartID` varchar(40) NOT NULL,
  `eAdd` varchar(255) NOT NULL,
  `cart` text NOT NULL,
  `tStamp` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
ALTER TABLE `_mailchimp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mcUserID` (`mcUserID`) USING BTREE;
ALTER TABLE `_mailchimp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
*/

############################################################################################################################
	
//gather includes and check for storeTrackRT value if this script is called independently
if(strpos($_SERVER['PHP_SELF'],'mailchimp.php')!==false){
   require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
   //check for store track routing - provided by enclosing script, GET variable, or via the $getBase64 array, which is setup in index.php if a base64 encoded GET string is provided
   if(!$storeTrackRT){@$storeTrackRT=checkSlashes($_GET['rt'],0,0,0,0,1,0);}
   if(!$storeTrackRT && $_SERVER['QUERY_STRING']){ //additional variables may have been tacked on to the bas64 encoded GET string, so remove them here and reset the $getBase64 array
      $storeTrackVars=explode('&',urldecode($_SERVER['QUERY_STRING']),2); $getBase64=explode('|',base64_decode($storeTrackVars[0]));
      $storeTrackRT=$getBase64[0];
   }
}

//continue here immedlately if $storeTrackRT value has been supplied
if(!empty($storeTrackRT)){estoreDataTrackProcess($storeTrackRT);}

function mChimpEmailDeny(){ //1-21-25 DBH testing@example.com causing errors
   $emCk=!empty($_SESSION['mchimp']['user']['email'])?decryptData(accessData('encstr'),$_SESSION['mchimp']['user']['email']):'none';
   if($emCk=='testing@example.com'){die;}
   $fail=(strpos($emCk,'example')!==false||strpos($emCk,'test')!==false)?1:0;
   #error_log('email status for '.$emCk.' : '.($fail?'fail':'pass'));
   return $fail;
}

function estoreDataTrackProcess($storeTrackRT,$arg=array()){ #error_log('estoreDataTrackProcess, storeTrackRT: '.$storeTrackRT);
   global $getBase64, $page, $sItem, $sRow;

   //5-2-24 MOORE - if GDPR is in use and marketing cookies are not allowed, do not continue here (unless running a general product sync with MailChimp)
   if($storeTrackRT!='prodsync' && !empty(accessData('GDPR')) && $_SESSION['masterPrefs']['GDPR_show']=='yes'){
      $gdprPrefs=$_COOKIE['GDPR_Preferences']??'';
      if($gdprPrefs!='acceptall'&&strpos($gdprPrefs,'perform|yes')===false){return;}
   }

	require_once(accessData('composer')."vendor/drewm/mailchimp-api/src/MailChimp.php");
	require_once(accessData('composer')."vendor/drewm/mailchimp-api/src/Batch.php");
	
	$mailChimpAPI=accessData('mailChimpAPI'); #print $mailChimpAPI;exit;
	$mailChimpListID=accessData('mailChimpListID'); #print $mailChimpListID; exit;
	$storeID=strtolower(alphaNumOnly(accessData('mailChimpStoreName'),0,1,1,0)); //($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0

	$mcAlerts=array(); //array to hold any errors to be reported
	$cCart='cart'; //cart SESSION indicator used below
			
	## NOTE - 'use' fails when this script is also used as an include ##
	#use \DrewM\MailChimp\MailChimp; //http://php.net/manual/en/language.namespaces.rationale.php
	#use \DrewM\MailChimp\Batch;
	#$MailChimp = new MailChimp($mailChimpAPI);
	
	$MailChimp = new \Drewm\MailChimp\MailChimp($mailChimpAPI);
				
	//process according to $storeTrackRT value
	switch($storeTrackRT){
		case 'storedelete':
			## EXAMPLE: http://zubaz/content/includes/_estore/_track/mailchimp.php?rt=storedelete&listid=2113Adf
         $ckStoreID=!$_GET['storeid']?'':alphaNumOnly($_GET['storeid'],0,1,1,0);
         if($ckStoreID!=$storeID){exit;} //if the storeid value provided in the GET variables does not match the active store ID, DO NOT proceed with deletion
			$mcRes=$MailChimp->delete("ecommerce/stores/".$storeID);
			if($MailChimp->success()){
				#print_r($result); 
				print 'store deleted';  
			}else{
				echo $MailChimp->getLastError();
				print_r($MailChimp->getLastResponse());
			}
		break;
		case 'storesetup':
			## EXAMPLE: http://zubaz/content/includes/_estore/_track/mailchimp.php?rt=storesetup&name=Zubaz&domain=zubaz.com&email=admin@zubaz.com
			## initial store setup - only done one time ##
			$result = $MailChimp->post("ecommerce/stores", [
				"id" => $storeID,
				"list_id" => $mailChimpListID,
				"name" => checkSlashes($_GET['name'],0,0,0,0,1,0),
				"domain" => checkSlashes($_GET['domain'],0,0,0,0,1,0),
				"email_address" => checkSlashes($_GET['email'],0,0,0,0,1,0),
				"currency_code" => "USD"
			]);  		
			if($MailChimp->success()){
				print_r($result);   
			}else{
				echo $MailChimp->getLastError();
				print_r($MailChimp->getLastResponse());
			}	
		break;
      case 'storeinfo':
      case 'storelist':
         $result = $MailChimp->get("ecommerce/stores",['store_id'=>$storeTrackRT=='storeinfo'?$storeID:'']);
         print '<pre>';		
			if($MailChimp->success()){
				print_r($result);  
			}else{
				echo $MailChimp->getLastError();
				print_r($MailChimp->getLastResponse());
			}	 
         print '</pre>';
      break;
      case 'prodlist':
         $result = $MailChimp->get("ecommerce/stores/".$storeID."/products");
         print '<pre>';		
			if($MailChimp->success()){
				print_r($result);  
			}else{
				echo $MailChimp->getLastError();
				print_r($MailChimp->getLastResponse());
			}	 
         print '</pre>';
      break;
		case 'prodsync':
			## EXAMPLE: http://<WEBSITE>/content/includes/_estore/_track/mailchimp.php?rt=prodsync&prodlimit=3
			$prodLimit=intval($_GET['prodlimit']); //for testing - limits total products passed to MailChimp
			//set out of stock level
			$outOfStockLevel=$_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):($row['inventoryHideLevel']?intval($row['inventoryHideLevel']):0);
			//whether or not item option links should go to a page with ONLY the current option, or go the general option page with the current option selected
			$optDirectLink=0; 
			//arrays to hold any product and batch data
			$prodBatchIDs=array();
			$allProds=array('remote'=>array(),'local'=>array(),'add'=>array(),'update'=>array(),'delete'=>array());
			
			//get all current products stored in MailChimp for comparison against current website products
         if(empty($_GET['localdev'])){
            $mcRes1=$MailChimp->get("ecommerce/stores/".$storeID."/products?fields=products.id,products.variants.id&count=3000"); //must include the count parameter to get all products, otherwise only 10 are returned
            if(!$MailChimp->success()){
               $mcAlerts[]='Unable to read any products from MailChimp Store -- '.$MailChimp->getLastError();
            }else{
               foreach($mcRes1['products'] as $prod){
                  $allProds['remote'][$prod['id']]=array();
                  foreach($prod['variants'] as $prodVar){
                     $allProds['remote'][$prod['id']][]=$prodVar['id'];
                  }
               }
               #print count($allProds['remote']).'<br /><br />'; print_r($allProds['remote']); exit;
            }
         }
			
			//continue if no adminAlerts were flagged
			if(count($mcAlerts)==0){
				//get all standard descriptions
				$prodDescs=array();
				if(table_exists('_estore_item_descriptions')){
					$res=processDB('query',"SELECT * FROM `_estore_item_descriptions` WHERE `approved`='1'");
					while($row=processDB('assoc',$res)){$prodDescs['_'.$row['id']]=$row['actionContent'];}
				}
				
				//search through products and compare against existing mailchimp products
            $mcStoreShowOnly=$_SESSION['masterPrefs']['mcStoreShowOnly']??'';
				$res=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1'".($mcStoreShowOnly=='yes'?" AND `storeShow`='1'":'')." ORDER BY `dispOrder`+0 ASC".($prodLimit?" LIMIT ".$prodLimit:""));
				#$res=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1' AND `storeShow`='1' ORDER BY `dispOrder`+0 ASC".($prodLimit?" LIMIT ".$prodLimit:""));
				#$res=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1' AND `storeShow`='1' ORDER BY `id` ASC".($prodLimit?" LIMIT ".$prodLimit:""));
				while($row=processDB('assoc',$res)){
					//setup the product ID and add it to the local prod/variant IDs array
					$prodID='prod_'.$row['id']; $allProds['local'][$prodID]=array();
					
					//set a forced single-line title for use below
					$titleNoBr=trim(str_replace("\n"," ",str_replace("\r\n"," ",$row['title'])));
					
					//find main product image
					$row['prodImgLink']="";
					if(($_SESSION['masterPrefs']['separateOverviewImg']||$_SESSION['masterPrefs']['singleImageOnly'])&&$row['myimg_main']){
						$row['prodImgLink']=siteHostURL().$row['myimg_main'];
					}elseif(!$_SESSION['masterPrefs']['singleImageOnly']){
						$gallery=unserialize($row['galleryData'],['allowed_classes'=>false]);
						foreach($gallery as $item){if(@$item['image']){$row['prodImgLink']=siteHostURL().$item['image'];break;}}
					}
					
					//set base item URL
					$itemURL=prepActionLink($row['id'],$row['action'],"hrefAbs",$row['lookupURL'],"",$row['catURL'],1);
					
					//setup description - ONLY use the standard OR local description - sometimes these can be repetative, so never use both
					$desc=$row['descID'] && $prodDescs['_'.$row['descID']]?$prodDescs['_'.$row['descID']]:($row['googleFeedDesc']?$row['googleFeedDesc']:($row['description']?$row['description']:$titleNoBr));
					//convert an description HTML to text only
					$desc=str_replace('<li>'," - ",str_replace('<ul>'," Features:  ",$desc));
					$desc=convertFromHTML($desc,'UTF-8',1,1,1);
					
               $row=checkItemDiscount($row); //check for auto discounts 11-16-23
					
					//if current product does not already exist in the remote products array, place it in the add array
					if(!array_key_exists($prodID,$allProds['remote'])){ #print '<br />remote ID not found for '.$prodID.'<br />';
						$allProds['add'][$prodID]=array(
							'id'=>$prodID,
							'title'=>$titleNoBr,
							//'handle'=>$row['lookupURL'], # not sure what this is for
							'url'=>$itemURL,
							'description'=>$desc,
							'image_url'=>$row['prodImgLink'],
							'published_at_foreign'=>$row['tStamp'],
							'variants'=>array()
						);
					}
					
					//process product variant options, and keep track of current variants to compare against existing remote variants
					if($_SESSION['masterPrefs']['itemMultiOptionsNums'] && $row['invType']=='multiple' && $row['invArray']){
						$itemOpts=unserialize($row['invArray'],['allowed_classes'=>false]);
					}else{
						$itemOpts=array('sglOptProd'=>array('rID'=>$row['id'],'itemNum'=>$row['itemNum'],'itemUPC'=>'','title'=>$titleNoBr,'inventory'=>$row['inventory'],'price'=>0,'dir'=>''));		
					}
					foreach($itemOpts as $t=>$i){
						//setup the variant ID and add it to the local prod/variant IDs array
						$pVarID='var_'.$i['rID']; $allProds['local'][$prodID][]=$pVarID;
						//determine inventory display based on out of stock level - if not physical or not tracking inventory, simply set to a high number
						$pInv=($row['itemType']!='physical' && $row['itemType']!='multi_type') || !$_SESSION['masterPrefs']['trackInventory']?10000:($i['inventory']>$outOfStockLevel?($i['inventory']-$outOfStockLevel):0);
						//determine price
						$optPrice=$i['dir']=='more'?$row['price']+floatval($i['price']):($i['dir']=='less'?$row['price']-floatval($i['price']):($i['price']?floatval($i['price']):$row['price']));
						//determine sale price if available
						if($row['onSale']&&$row['salePrice']){
							$optSalePrice=$i['dir']=='more'?$row['salePrice']+floatval($i['price']):($i['dir']=='less'?$row['salePrice']-floatval($i['price']):($i['price']?floatval($i['price']):$row['salePrice']));
						}
						//be sure the final option price is NOT below zero
						if($optPrice<0){$optPrice=0;} 
						if($optSalePrice<0){$optSalePrice=0;}
						//update MailChimp variant
						$variant=array(
							'id'=>$pVarID,
							//'title'=>$titleNoBr.' - '.$i['title'],
							'title'=>$i['title'],
							//'handle'=>$row['lookupURL'], # not sure what this is for
							//'url'=>str_replace('&','&amp;',$itemURL.(strpos($itemURL,'?')===false?'?':'&').($optDirectLink?'sglop':'selop').'='.urlencode($i['rID']).'&om=CSE:Google-Shopping:'.urlencode($i['itemNum'])),
							'url'=>$itemURL.($t=='sglOptProd'?'':(strpos($itemURL,'?')===false?'?':'&').($optDirectLink?'sglop':'selop').'='.urlencode($i['rID'])), //add extra URL components for direct link to individual multi-option item options
							'sku'=>$i['itemNum'],
							'price'=>($row['onSale']&&$optSalePrice?$optSalePrice:$optPrice),
							'inventory_quantity'=>$pInv,
							'image_url'=>$row['prodImgLink']
						);
						//if this variant is part of a newly added product, included it in the product add data, otherwise add it to the updates array for existing products
						if(array_key_exists($prodID,$allProds['add'])){
							$allProds['add'][$prodID]['variants'][]=$variant;
						}else{
							if(!$allProds['update'][$prodID]){$allProds['update'][$prodID]=array();}
							$allProds['update'][$prodID][$pVarID]=$variant; #error_log('update variant: '.$pVarID);
						}
					}	
						
					//now run through the existing remote variants for this product - if any exist in this array that are NOT in the local array, delete them
					if(!array_key_exists($prodID,$allProds['add'])){
						foreach($allProds['remote'][$prodID] as $remoteVarID){
							if(!in_array($remoteVarID,$allProds['local'][$prodID])){ #error_log('delete prod: '.$prodID.' variant: '.$remoteVarID);
								if(!$allProds['delete'][$prodID]){$allProds['delete'][$prodID]=array();}
								$allProds['delete'][$prodID][]=$remoteVarID;
							}
						}
					}
				}
					
				//now check for any products in the $remoteProdID array that are NOT in the local prod array, and delete them
				foreach($allProds['remote'] as $remoteProdID => $remoteProdVarIDs){
					if(!array_key_exists($remoteProdID,$allProds['local'])){ #error_log('delete prod: '.$remoteProdID);
						$allProds['delete'][$remoteProdID]=array('all');
					}
				}
			}
			
			if(!empty($_GET['localdev'])){
            print '<pre><strong>ADD</strong><br />'; print_r($allProds['add']); 
            print '<br /><br /><strong>LOCAL</strong><br />'; print_r($allProds['local']); 
            print '<br /><br /><strong>REMOTE</strong><br />'; print_r($allProds['remote']); print '</pre>'; exit;
         }
			
			//now batch process additions, updates and deletions
			//the batchRes will have an ID, with which the status of the batch can be followed up on 
			//the batch is processed asyncronously so the process will most likely not be complete immediately
			if(count($allProds['add'])>0){ #error_log('total adds: '.count($allProds['add']));
				$Batch=$MailChimp->new_batch(); $inc=0;
				foreach($allProds['add'] as $prodID => $prodData){ $inc++;
					$Batch->post("op".$inc, "ecommerce/stores/".$storeID."/products", $prodData);
				}
				$batchRes = $Batch->execute(300); //allow 300 seconds for the script to process before timeout
				#print_r($batchRes);
				$prodBatchIDs['add']=$batchRes['id'];
			}
			if(count($allProds['delete'])>0){ #error_log('total deletions: '.count($allProds['delete']));
				$Batch=$MailChimp->new_batch(); $inc=0;
				foreach($allProds['delete'] as $prodID => $prodVars){ $inc++;
					//if first prodVars array value is 'all', delete the entire product
					if($prodVars[0]=='all'){
						$Batch->delete("op".$inc, "ecommerce/stores/".$storeID."/products/".$prodID);
					}else{
						//otherwise delete specified variants within the current product
						foreach($prodVars as $prodVar){ $inc++;
							$Batch->delete("op".$inc, "ecommerce/stores/".$storeID."/products/".$prodID."/variants/".$prodVar);
						}
					}
				}
				$batchRes = $Batch->execute(300); //allow 300 seconds for the script to process before timeout
				#print_r($batchRes);
				$prodBatchIDs['delete']=$batchRes['id'];
			}
			if(count($allProds['update'])>0){ #error_log('total updates: '.count($allProds['update']));
				$Batch=$MailChimp->new_batch(); $inc=0;
				foreach($allProds['update'] as $prodID => $prodVariants){ 
					foreach($prodVariants as $pVarID => $variantData){ $inc++;
						$Batch->put("op".$inc, "ecommerce/stores/".$storeID."/products/".$prodID."/variants/".$pVarID, $variantData);
					}
				}
				$batchRes = $Batch->execute(300); //allow 300 seconds for the script to process before timeout
				#print_r($batchRes);
				$prodBatchIDs['update']=$batchRes['id'];
			}
			
			#################################################################################################################################################################
			## DEVELOP THIS - FOR BATCH OPERATION ERROR CHECKING, NEED AN ADDITIONAL ASYNCRONOUS SCRIPT THAT WILL FOLLOW UP ON THE SUBMITTED BATCHES TO CHECK FOR ERRORS ##
			/*if(count($prodBatchIDs)>0){
				$Batch=$MailChimp->new_batch();
				foreach($prodBatchIDs as $batchType => $bID){
					$batchResDetails = $Batch->check_status($bID);
					#print_r($batchResDetails);
					if($batchResDetails['status']=='finished'){
						print '<br />'.$batchType.': total - '.$batchResDetails['total_operations'].', finished -'.$batchResDetails['finished_operations'].', errors - '.$batchResDetails['errored_operations'].', details - '.$batchResDetails['response_body_url']."\n\n<br />";
					}
				}
			}*/
			#################################################################################################################################################################
			
			print $_SERVER['HTTP_HOST'].' - MailChimp Product Sync Complete, Total Prods: '.count($allProds['local']).', Adds: '.count($allProds['add']).', Updates: '.count($allProds['update']).', Deletions: '.count($allProds['delete']); 
			if(count($prodBatchIDs)>0){
				print '<br /><br />Batch IDs:';
				foreach($prodBatchIDs as $b => $d){print '<br />'.$b.': '.$d;}
			}
		break;
		case 'savedcart': //check for saved cart data for the provided custID value - if available, and there are NOT currently items in the cart, put these saved items in the cart
		case 'sc': //shorthand version may be passed in querystring
			//SAMPLE URL FROM MAILCHIMP:	http://zubaz.com/cartreturn?c2N8MQ==&mc_cid=f9423f33f6&mc_eid=5a58c5d273
			if(!@$_SESSION['cart'] || @$_SESSION['cart']['itemCount']==0){
				$custID=intval(checkSlashes($_GET['cd'],0,0,0,0,1,0));
				if(!$custID && $getBase64){$custID=intval($getBase64[1]);} //NOTE - other variables may have been added to the GET string, but intval should always evaluate correctly - dropping all string characters after the record ID
				if($custID){
					$custRes=processDB('query',"SELECT * FROM `_mailchimp` WHERE `id`='".$custID."' LIMIT 1");
					if(processDB('rowCt',$custRes)>0){
						$custRow=processDB('assoc',$custRes);
						if($custRow['cart']){
							$_SESSION['cart']=unserialize($custRow['cart'],['allowed_classes'=>false]);
							$_SESSION['cart']['cartSessID']=createID(40); //create a new cart session ID - some saved carts seem to be missing this value, and probably good to reset anyway for a new session
						}
					}
				}
			}
			//regardless of whether or not items were put back into the cart, go to the cart page if 'sc' routing was used (otherwise user may be left with a blank screen)
			if($storeTrackRT=='sc'){header("Location: ".siteHostURL().'/estore-cart?om=EM:AbandonedCart');exit;}// is om=EM:AbandonedCart GET required, or was this just a Zubaz/Adobe thing?
		break;
      case 'itemview': break;
      case 'cartadd': break;
      case 'cartremove': break;
      case 'checkout': if(strpos('estore-shipping estore-billing estore-review',$page)===false){break;} //triggered by estore-nav.php - process according to $page value
		case 'cartupdate': #error_log('cartupdate');
         if(count($_SESSION[$cCart]['items'])>0){
            //5-2-24 MOORE - if memberships are active, and the only product in the cart is a membership, do not continue as memberships are not currently tracked by Mailchimp
            if(!empty(accessData('accountMemberships')) && array_key_exists('itemMembership',$_SESSION[$cCart]['items']) && count($_SESSION[$cCart]['items'])==1){return;}
				if(!$_SESSION['mchimp']){$_SESSION['mchimp']=array();}
				//if the current customer has not already been setup or found in the _mailchimp database, check that first
				if(!$_SESSION['mchimp']['tblID']){
					$_SESSION['mchimp']['user']=array(); 
					$uVars=array('firstName','lastName','email');
					foreach($uVars as $uVar){
						$uActVar=$uVar=='email'?'eAdd':$uVar;
						if($_SESSION['usract'][$uActVar]){$_SESSION['mchimp']['user'][$uVar]=escapeString($_SESSION['usract'][$uActVar]);}
						elseif($_SESSION[$cCart][$uVar]){$_SESSION['mchimp']['user'][$uVar]=escapeString($_SESSION[$cCart][$uVar]);}
						elseif($_SESSION[$cCart]['billing'][$uVar]){$_SESSION['mchimp']['user'][$uVar]=escapeString($_SESSION[$cCart]['billing'][$uVar]);}
						elseif($_SESSION[$cCart]['shipping'][$uVar]){$_SESSION['mchimp']['user'][$uVar]=escapeString($_SESSION[$cCart]['shipping'][$uVar]);}
					}
               if(mChimpEmailDeny()){return;}
					//continue if first and last names and email data was found for the current customer
					if(count($_SESSION['mchimp']['user'])==3){ #error_log('enough customer data to update cart');
						#error_log(decryptData(accessData('encstr'),$_SESSION['mchimp']['user']['email']));
						//use an md5 hash  of the user's email address (32 chars long) as the unique identifier for mailchimp since this user may or may not have an open user account
						$_SESSION['mchimp']['emHash']=md5(decryptData(accessData('encstr'),$_SESSION['mchimp']['user']['email']));
						#error_log('custHash: '.$_SESSION['mchimp']['custHash']);
						//make sure a record is available for this email in the _mailchimp table - add a record if needed
						if(!$_SESSION['mchimp']['tblID']){
							@$mcRow=processDB('queryAssoc',"SELECT `id` FROM `_mailchimp` WHERE `mcUserID`='".escapeString($_SESSION['mchimp']['emHash'])."' LIMIT 1");
							if($mcRow){
								$_SESSION['mchimp']['tblID']=$mcRow['id'];
							}else{
								$mcRes=processDB('query',"INSERT INTO `_mailchimp` (`mcUserID`,`eAdd`,`tStamp`) VALUES('".escapeString($_SESSION['mchimp']['emHash'])."','".escapeString($_SESSION['mchimp']['user']['email'])."','".time()."')");
								$_SESSION['mchimp']['tblID']=processDB('insertID');
							}
						}
					}
				}
            if(mChimpEmailDeny()){return;}
			   //if a local table record was established and is available for the current user, continue here
				//next make sure we have a mailchimp customer record setup for this customer - NOTE that mcUserID and emHash are the same, but mcUserID is not set until its existence on MailChimp is verified
				if($_SESSION['mchimp']['tblID'] && !$_SESSION['mchimp']['mcUserID']){
					#error_log('check for mailchimp customer acct');
					$mcRes = $MailChimp->get("ecommerce/stores/".$storeID."/customers/".$_SESSION['mchimp']['emHash']); 		
					if($MailChimp->success()){ #error_log('customer already exists on mailchimp');
						#ob_start(); print_r($result); $tmp=ob_get_clean(); error_log($tmp);
						$_SESSION['mchimp']['mcUserID']=$_SESSION['mchimp']['emHash'];
					}else{ #error_log('customer does not exist, set it up');
						#ob_start(); echo $MailChimp->getLastError(); print_r($MailChimp->getLastResponse()); $tmp=ob_get_clean(); error_log($tmp);
						$mcRes = $MailChimp->post("ecommerce/stores/".$storeID."/customers", [
							"id" => $_SESSION['mchimp']['emHash'],
							"email_address" => decryptData(accessData('encstr'),$_SESSION['mchimp']['user']['email']),
							"first_name" => $_SESSION['mchimp']['user']['firstName'],
							"last_name" => $_SESSION['mchimp']['user']['lastName'],
							"opt_in_status" => false //opt-ins are handled elsewhere
						]);  		
						if($MailChimp->success()){ #error_log('customer created on mailchimp');
							$_SESSION['mchimp']['mcUserID']=$_SESSION['mchimp']['emHash'];
						}else{
							ob_start(); $err='unable to create customer on mailchimp - email: '.decryptData(accessData('encstr'),$_SESSION['mchimp']['user']['email']).', emHash: '.$_SESSION['mchimp']['emHash']."\n"; 
							echo $MailChimp->getLastError(); print_r($MailChimp->getLastResponse()); $err.=ob_get_clean(); $mcAlerts[]=$err; #error_log($err);
						}	
					}	
				}
				//if both local and remote mailchimp customer records are setup and available, sync current cart data
				if($_SESSION['mchimp']['tblID'] && $_SESSION['mchimp']['mcUserID']){ #error_log('got local and remote customer IDs');
					//save the current cart content in the local mailchimp database for abandoned cart link
					$mcRes=processDB('query',"UPDATE `_mailchimp` SET `cart`='".escapeString(serialize($_SESSION['cart']))."' WHERE `id`='".$_SESSION['mchimp']['tblID']."' LIMIT 1");
					//if campaign ID was provided, and we aren't already tracking a verified campaign ID, check the validity of the current campaign ID here - make SURE it is a campaign from the currently linked MailChimp list
					if($_SESSION['mc_cid'] && !$_SESSION['mchimp']['campaign_id'] && $_SESSION['mchimp']['ignore_campaign_id']!=$_SESSION['mc_cid']){
						$mcRes = $MailChimp->get("campaigns/".$_SESSION['mc_cid']."?fields=id,type,recipients.list_id");  	
						$ckListID=$mcRes['recipients']['list_id'];
						if($ckListID==$mailChimpListID){$_SESSION['mchimp']['campaign_id']=$_SESSION['mc_cid'];}
						else{$_SESSION['mchimp']['ignore_campaign_id']=$_SESSION['mc_cid'];}
					}
					//create cart item lines array for mailchimp use
					$cartLines=array();
					foreach($_SESSION[$cCart]['items'] as $itmKey => $itemVals){ #error_log('item id: '.$itemVals['id']);
                  if($itmKey=='itemMembership'){continue;} //5-2-24 MOORE - dont send membership data
                  if(strpos($itmKey,'promoItem')!==false){continue;} //5-29-24 MOORE - dont send promo item data
						#$backupID=0; $buIdArr=explode('tem',$itmKey,2); if(count($buIdArr)>1){$backupID=intval($buIdArr[1]);}
						$cartLines[]=array(
							'id'=>$itmKey, #$itemVals['cID'], //cID is unique ID for this cart item, created in updateItem function - $itmKey should be unique as well, and more readable
							#'product_id'=>'prod_'.($itemVals['id']?$itemVals['id']:$backupID),
							'product_id'=>'prod_'.$itemVals['id'],
							'product_variant_id'=>'var_'.($itemVals['itmOptID']?$itemVals['itmOptID']:$itemVals['id']),
							'quantity'=>$itemVals['qty'],
							'price'=>($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price'])
							#number_format($itemVals['qty']*($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price']),2,'.','');
						);
					}
               if(empty($cartLines)){return;} //if the cart only contains a membership, do not report the cart to MailChimp
					//update or create mailchimp remote cart
					if(!$_SESSION['mchimp']['mcCartID']){ #error_log('create new mailchimp cart'); //no cart yet, so set it up here
						#$mcCartID=md5(time().'.'.microtime()); //generate a random ID for this cart
                  $mcCartID=bin2hex(random_bytes(16)); //php 8+ 12-18-26
						$cartVals=array(
							"id" => $mcCartID,
							"customer" => ['id'=>$_SESSION['mchimp']['mcUserID']],
							"currency_code" => "USD",
							"order_total" => $_SESSION[$cCart]['orderTotal'],
							"tax_total" => $_SESSION[$cCart]['salesTax'],
							#"checkout_url" =>siteHostURL()."/cartreturn?rt=sc&cd=".$_SESSION['mchimp']['tblID'], 
							"checkout_url" =>siteHostURL()."/cartreturn?".urlencode(base64_encode("sc|".$_SESSION['mchimp']['tblID'])),
							"lines" => $cartLines
						);
						if($_SESSION['mchimp']['campaign_id']){$cartVals["campaign_id"]=$_SESSION['mchimp']['campaign_id'];} //include the campaign ID if available - LEAVE THIS OUT FOR NOW - GETTING campaign not found errors
						$mcRes = $MailChimp->post("ecommerce/stores/".$storeID."/carts",$cartVals);  		
						if($MailChimp->success()){ #error_log('cart created on mailchimp');
							$_SESSION['mchimp']['mcCartID']=$mcCartID;
							//now also add this new mailchimp cart to the current user's _mailchimp record for tracking and deletion
							//first check to see if there is an existing mailchimp cart and DELETE it if so - only want one cart to exist per user
							@$dbRow=processDB('queryAssoc',("SELECT `mcCartID` FROM `_mailchimp` WHERE `id`='".$_SESSION['mchimp']['tblID']."' LIMIT 1"));
							if(@$dbRow['mcCartID']){ #error_log('previous mailchimp cart ID found - remove from mailchimp');
								$MailChimp->delete("ecommerce/stores/".$storeID."/carts/".$dbRow['mcCartID']);
								if($MailChimp->success()){ #error_log('old mailchimp cart deleted successfully');
								}else{
									ob_start(); $err='unable to delete old mailchimp cart - userID: '.$_SESSION['mchimp']['tblID'].', cartID: '.$dbRow['mcCartID']."\n"; 
									echo $MailChimp->getLastError(); print_r($MailChimp->getLastResponse()); $err.=ob_get_clean(); $mcAlerts[]=$err; #error_log($err);
								}	
							}
							//now add the current mailchimp cart ID to the user record
							$dbRes=processDB('query',"UPDATE `_mailchimp` SET `mcCartID`='".$_SESSION['mchimp']['mcCartID']."' WHERE `id`='".$_SESSION['mchimp']['tblID']."' LIMIT 1");
						}else{
							ob_start(); $err='unable to create cart on mailchimp - cartID: '.$mcCartID."\n\n"; 
							echo $MailChimp->getLastError(); print_r($MailChimp->getLastResponse()); print "\n\nCart Data: "; print_r($cartVals); $err.=ob_get_clean(); $mcAlerts[]=$err; #error_log($err);
						}	
					}else{ //if the mcCartID is available, PATCH the current cart with the current product lines
						$mcRes = $MailChimp->patch("ecommerce/stores/".$storeID."/carts/".$_SESSION['mchimp']['mcCartID'], ["lines" => $cartLines]);  		
						if($MailChimp->success()){ #error_log('cart lines updated on mailchimp');
						}else{
							ob_start(); $err='unable to update cart lines on mailchimp - cartID: '.$_SESSION['mchimp']['mcCartID']."\n\n"; 
							echo $MailChimp->getLastError(); print_r($MailChimp->getLastResponse()); print "\n\nCart Lines: "; print_r($cartLines); $err.=ob_get_clean(); $mcAlerts[]=$err; #error_log($err);
						}	
					}
					#error_log(siteHostURL()."/cartreturn?".base64_encode("sc|".$_SESSION['mchimp']['tblID']));
					#error_log(siteHostURL()."/cartreturn?rt=sc&cd=".$_SESSION['mchimp']['tblID']);
				}
			}
		break;
		case 'orderplaced': #error_log('orderplaced');
			//NOTE - tblID and mcUserID should be available, having been setup during cart updates above
			if(count($_SESSION[$cCart]['items'])>0 && $_SESSION['mchimp']['tblID'] && $_SESSION['mchimp']['mcUserID']){
				//create cart item lines array for mailchimp use
				$cartLines=array();
				foreach($_SESSION[$cCart]['items'] as $itmKey => $itemVals){
               if($itmKey=='itemMembership'){continue;}//5-2-24 MOORE - dont send membership data
               if(strpos($itmKey,'promoItem')!==false){continue;} //5-29-24 MOORE - dont send promo item data
					$cartLines[]=array(
						'id'=>$itmKey, #$itemVals['cID'], //cID is unique ID for this cart item, created in updateItem function - $itmKey should be unique as well, and more readable
						'product_id'=>'prod_'.$itemVals['id'],
						'product_variant_id'=>'var_'.($itemVals['itmOptID']?$itemVals['itmOptID']:$itemVals['id']),
						'quantity'=>$itemVals['qty'],
						'price'=>($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price'])
						#number_format($itemVals['qty']*($itemVals['onSale']&&$itemVals['salePrice']?$itemVals['salePrice']:$itemVals['price']),2,'.','');
					);
				}
            if(empty($cartLines)){return;} //if the cart only contains a membership, do not report the cart to MailChimp
				//setup order values
				$orderVals=array(
					"id" => $_SESSION['cart']['orderID'],
					"customer" => ['id'=>$_SESSION['mchimp']['mcUserID']],
					"currency_code" => "USD",
					"order_total" => $_SESSION[$cCart]['orderTotal'],
					"tax_total" => $_SESSION[$cCart]['salesTax'],
					"shipping_total" => $_SESSION[$cCart]['shipTotal'],
					"processed_at_foreign" => date("Y-m-d H:i:s"), 
					"lines" => $cartLines
				);
				if($_SESSION['mchimp']['campaign_id']){$orderVals["campaign_id"]=$_SESSION['mchimp']['campaign_id'];} //include the verified campaign ID if available
				if($_SESSION['mc_tc']){$orderVals["tracking_code"]=$_SESSION['mc_tc'];} //include tracking code if available
				$mcRes = $MailChimp->post("ecommerce/stores/".$storeID."/orders",$orderVals);  		
				if($MailChimp->success()){ #error_log('order created on mailchimp');
					//now DELETE any open cart for this user - NOTE $_SESSION['mchimp']['mcCartID'] should already match the DB mcCartID value - but double check that here
					$delCarts=array($_SESSION['mchimp']['mcCartID']);
					@$dbRow=processDB('queryAssoc',("SELECT `mcCartID` FROM `_mailchimp` WHERE `id`='".$_SESSION['mchimp']['tblID']."' LIMIT 1"));
					if($dbRow['mcCartID'] && !in_array($dbRow['mcCartID'],$delCarts)){$delCarts[]=$dbRow['mcCartID'];}
					foreach($delCarts as $delCartID){
						$MailChimp->delete("ecommerce/stores/".$storeID."/carts/".$delCartID);
						if($MailChimp->success()){ #error_log('completed mailchimp cart deleted successfully');
						}else{
							ob_start(); $err='unable to delete completed mailchimp cart after order submission - userID: '.$_SESSION['mchimp']['tblID'].', cartID: '.$delCartID."\n"; 
							echo $MailChimp->getLastError(); print_r($MailChimp->getLastResponse()); $err.=ob_get_clean(); $mcAlerts[]=$err; #error_log($err);
						}
					}
					//now remove the saved mailchimp cart ID and cart content from the user record
					$dbRes=processDB('query',"UPDATE `_mailchimp` SET `mcCartID`='', `cart`='' WHERE `id`='".$_SESSION['mchimp']['tblID']."' LIMIT 1");
				}else{
					ob_start(); $err='unable to create order on mailchimp - orderID: '.$_SESSION['cart']['orderID']."\n\n"; 
					echo $MailChimp->getLastError(); print_r($MailChimp->getLastResponse()); print "\n\nOrder Data: "; print_r($orderVals); $err.=ob_get_clean(); $mcAlerts[]=$err; #error_log($err);
				}
				//finally, clear all mailchimp session data now that the order is complete
				unset($_SESSION['mchimp']);
			}
		break;
	}
	
	//if admin alerts or prodErrors have been generated, send an admin alert email
	if(count($mcAlerts)>0 && empty(accessData('mailChimpIgnoreErrors'))){ #error_log('ERRORS');
		$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." - MailChimp eCommerce ".$storeTrackRT." Errors";
		$GLOBALS['Message']="-------------------\n".$storeTrackRT." Errors:\n-------------------\n\n".implode("\n\n",$mcAlerts);
		$mailRes=sendEmail("errorForm",accessData('liveServer')?0:1);
	}
	
}




?>