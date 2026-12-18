<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'firstName': $colName='First Name'; break;
		case 'lastName': $colName='Last Name'; break;
      case 'userName': $colName=accessData('accountsUserName')?"User Name":"SkipCol"; break;
      case 'position': $colName=accessData('accountsPosition')?$colName:"SkipCol"; break;
		case 'id': 
		case 'action':
		case 'Last Modified':
		case 'pswd':
		case 'pmt':
		case 'apmt':
		case 'confirmed':
		case 'txnID':
		case 'statusMsgSent':
		case 'myimg_1':
      case 'gatewayCID':
      case 'gatewayPID':
      case 'reqPwdReset':
		case 'cart': $colName='SkipCol'; break;
		case 'gatewayUID': $colName=accessData('gatewayUserAccts')?'Gateway ID':'SkipCol'; break;
		#case 'gatewayPID': $colName=accessData('gatewayUserAccts')?'Gateway PmtID':'SkipCol'; break;
      case 'acctRequested': $colName=accessData('accountMembershipApprovalReq')?'Account Requested':'SkipCol'; break;
		case 'taxID':$colName=accessData('accountsTaxID')?'Tax ID':'SkipCol'; break;
		case 'company': $colName=accessData('accountsCorp')?$colName:'SkipCol'; break; 
		case 'phone':
      case 'altPhone':
      case 'fax':
		case 'address':
		case 'city':
		case 'state':
		case 'zip': $colName=!accessData('accountsBasic')?$colName:'SkipCol'; break;
		case 'country': $colName=accessData('accountsIntl')?$colName:'SkipCol'; break;
		case 'shipping': $colName=accessData('estoreActive')&&accessData('txnUserAccts')?'Saved Shipping':'SkipCol'; break;
		case 'billing': $colName=accessData('estoreActive')&&accessData('txnUserAccts')?'Saved Billing':'SkipCol'; break;
		case 'wishList': $colName=accessData('accountWishList')?'Wish List':'SkipCol'; break;
		case 'usedPromoCodes': $colName=accessData('estoreActive')&&accessData('txnUserAccts')?'Used Promo Codes':'SkipCol'; break;
		case 'estoreItems': $colName=accessData('estoreActive')&&accessData('accountEstoreItemAssoc')?'Associated Items':'SkipCol'; break;
		#case 'assocGroups': $colName='Working Groups'; break;
      case 'existingCustomer': $colName=accessData('estoreActive')&&accessData('accountSignupExistingCustomer')?"Existing Customer":'SkipCol'; break;
      case 'howFoundUs': $colName=accessData('estoreActive')&&accessData('accountSignupHowFoundUs')?"How Found Us":'SkipCol'; break;
		case 'memType': $colName=accessData('estoreActive')&&accessData('accountMemberships')?'Member Type':'SkipCol'; break;
      case 'memID':
      case 'memStartDate':
      case 'memExpDate':
      case 'memApproved':$colName=accessData('estoreActive')&&accessData('accountMemberships')&&accessData('accountMembershipApprovalReq')?'Member Approved':'SkipCol'; break;
      case 'memStreamsUsed':
      case 'memEmails':
		case 'memMonths': $colName='SkipCol'; break;
		case 'memAutoRenewID': $colName='SkipCol'; break;
		case 'memAutoRenewMethod': $colName='SkipCol'; break;
		case 'memAutoRenewActive': $colName=accessData('estoreActive')&&accessData('accountMemberships')?'Member AutoRenewing':'SkipCol'; break;
		case 'memExpAlert': $colName='SkipCol'; break;
		case 'memExpired': $colName=accessData('estoreActive')&&accessData('accountMemberships')?'Member Expired':'SkipCol'; break;
		case 'approved': $colName=!accessData('accountsSubscriptionsOnly')?'Active':'SkipCol'; break;
		case 'category': $colName=!$_SESSION['sitePanels']['_usracts']['categorized']||$_SESSION['sitePanels']['_usracts']['catExportCols']?'SkipCol':'Subscription Categories'; break;
		case 'joined': $colName=!accessData('accountsSubscriptionsOnly')?'Joined':'SkipCol'; break;
		case 'userIP': $colName=!accessData('accountsSubscriptionsOnly')?'User IP':'SkipCol'; break;
		case 'sends':
		case 'opens':
		case 'forwards':
		case 'fails': $colName='SkipCol'; break; #$colName=@is_array($_SESSION['sitePanels']['enewsletters'])?ucfirst($colName):'SkipCol'; break;
		case 'blog': $colName=$_SESSION['sitePanels']['_usracts']['subscriptionOpts']['blog']?'Blog':'SkipCol'; break;
		case 'newsletter': $colName=$_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter']?'Mailing List':'SkipCol'; break;
		case 'userData': $colName=$_SESSION['sitePanels']['_usracts']['userData']?str_replace('&nbsp;',' ',strip_tags($_SESSION['sitePanels']['_usracts']['userData'][0])):'SkipCol'; break;
	}
	return $colName;
}

### accessData('accountEstoreItemAssoc') ###
### accessData('accountMemberships') ###

function addCustomColHeads(&$colCt,$totalCols,$place='end'){
	#addColumnHeader('Used','usedCt',$colCt++);$totalCols++;
	switch($place){
		case 'start':
		break;
		case 'end':
			if(accessData('estoreActive')&&accessData('txnUserAccts')){
				addColumnHeader("Order Numbers",'placedOrders',$colCt++);$totalCols++;
			}
			//show any user account categories as separate columns if requested
			if($_SESSION['sitePanels']['_usracts']['categorized']&&$_SESSION['sitePanels']['_usracts']['catExportCols']){ 
				$ctRes=processDB('query',"SELECT `id`,`title` FROM `_categories` WHERE `group`='_usracts' ORDER BY `dispOrder` ASC");
				while($ctRow=processDB('assoc',$ctRes)){
					addColumnHeader(/*"CAT: ".*/$ctRow['title'],'catid_'.$ctRow['id'],$colCt++);$totalCols++;
				}
			}
			//add cols AFTER categories to show enewsletter stats if needed
			if(@is_array($_SESSION['sitePanels']['enewsletters'])){
				$addArr=array('sends','opens','forwards','fails');
				foreach($addArr as $ac){addColumnHeader('em '.$ac,$ac,$colCt++);$totalCols++;}
			}
         //additional custom processing - wwpfr 10-25-24
         if(!empty($GLOBALS['customProcess'])){
            $GLOBALS['custColCt']=$colCt;
            if($addCt=customRecordsDisplay('addCustomColHeads')){
               $colCt+=$addCt; $totalCols+=$addCt;
            }
         }
		break;
	}
	return $totalCols;
}

function customCellContent($curCol,$cData,$row){ #error_log($curCol);
	//process any custom cell content
	switch($curCol){
		case 'joined':
		case 'confirmed': $cData=$cData?date("n/j/y",$cData):'--'; break;
		case 'shipping':
		case 'billing':
			if($cData){
				$data=unserialize($cData,['allowed_classes'=>false]);		
				$cData=$data['name']."\n".$data['address']."\n".$data['city'].", ".$data['state']."  ".$data['zip']."\n".$data['country'].($data['phone']?"\n".$data['phone']:"").($data['fax']?"\nfax: ".$data['fax']:"");
			}
		break;
		case 'wishList': 
			$cData=!$cData?'':csvListSetup($cData,1,array('csv'=>',','checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title','noStyle'=>1));
		break;
		case 'usedPromoCodes': $cData=implode("\n",explode("|",$cData)); break; 
		case'placedOrders':
			$cData="";
			@$oRes=processDB('query',"SELECT `orderID`,`pmtTotal` FROM `_estore_transactions` WHERE `acctID`='".$row['id']."'");
			while(@$oRow=processDB('assoc',$oRes)){$cData.=($cData?"\n":"").$oRow['orderID'].' ($'.$oRow['pmtTotal'].')';}
		break;
		case 'category':
			$cData=!$cData?'':assocListSetup($cData,1,array('checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','noStyle'=>1));
		break;
		case 'assocGroups': 
			$cData=!$cData?'':assocListSetup($cData,1,array('checkTable'=>'groups','checkCol'=>'id','dispCol'=>'title','noStyle'=>1));
		break;
		case 'sends':
		case 'opens':
		case 'forwards':
		case 'fails':
			$cData="";
			if($_SESSION['sitePanels']['_usracts']['enewsReportCt']){
				$cData=$row[$curCol]?explode(',',$row[$curCol]):array();
				$cData=$cData?count($cData):'';
			}else{
				@$res2=processDB('query',"SELECT * FROM `enewsletters` WHERE `id` IN (".$row[$curCol].")");
				while(@$row2=processDB('assoc',$res2)){$cData.=($cData?"\n":"")."".$row2['title'].($row2['oneTime']?' (one-time)':'');}
			}
		break;
		default:
         //additional custom processing - wwpfr 10-25-24
         if(!empty($GLOBALS['customProcess'])){
            $GLOBALS['custCurCol']=$curCol;
            if($custColData=customRecordsDisplay('customCellContent')){
               $cData=$custColData;
            }
         }
			//if exporting useract categories as individual columns, setup the column data here
			if($_SESSION['sitePanels']['_usracts']['categorized']&&$_SESSION['sitePanels']['_usracts']['catExportCols']&&strpos($curCol,'catid_')!==false){
				$curCol=explode('_',$curCol); $curCat=$curCol[1]; $cats=explode("~",$row['category']);
				$cData=(in_array('|'.$curCat,$cats))?'1':'0';
			}
		break;
	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>