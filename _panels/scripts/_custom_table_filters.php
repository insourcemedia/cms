<?php
switch($curFilter["type"]){
	case "customDateSpan":
		switch($curFilter["column"]){
			case "purchaseDateRange":
				if($filterStep=='input'){
					//setup purchase select filters - pick an early begin date, and use today as the end date
					foreach($dateVars as $name => $code){$dateList[$name.'1']=intval(date($code,strtotime("8/1/2009")));}
					foreach($dateVars as $name => $code){$dateList[$name.'2']=intval(date($code));}
				}elseif($filterStep=='query'){
					//setup purchase query filters - search for matching product purchases on specified dates in the txn_history table and get the user acct IDs that match - then restrict this query to those IDs
					$matchedIDs=array();
					//check for additional promo code or product purchase restrictions
					//check estore transactions table
					if(table_exists('_estore_transactions')){
						$qString="SELECT DISTINCT `acctID`,`items` FROM `_estore_transactions` WHERE `submitDate`>='".strtotime($startDateString)."' AND `submitDate`<='".strtotime($endDateString)."' AND `deleted`!='1' AND `pmtStatus`!='unconfirmed'";
						if($GLOBALS['filter__usedPromoCodes'] && $GLOBALS['filter__usedPromoCodes']!='All'){$qString.=" AND `usedPromoCodes`='".escapeString($GLOBALS['filter__usedPromoCodes'])."'";}
						if($GLOBALS['filter__purchases'] && $GLOBALS['filter__purchases']!='All'){$qString.=" AND `estoreItems` LIKE '%:\"".escapeString($GLOBALS['filter__estoreItems'])."\";s:%'";}
						$pRes=processDB('query',$qString);
						while($pRow=processDB('assoc',$pRes)){
							if($curPanel=='_usracts'){$matchedIDs[]=$pRow['acctID'];}
							if($curPanel=='_estore_items'){
								//now break out the products found in each purchase transaction
								$prods=unserialize($pRow['items'],['allowed_classes'=>false]);
								foreach($prods as $curProd){
									if(!in_array($curProd['id'],$matchedIDs)){$matchedIDs[]=$curProd['id'];}
								}
							}
						}
					}
					//check older transaction history table if available
					if(table_exists('txn_history')){
						$qString="SELECT DISTINCT `user_id`,`purchases` FROM `txn_history` WHERE `submitDate`>='".strtotime($startDateString)."' AND `submitDate`<='".strtotime($endDateString)."'";
						if($GLOBALS['filter__usedPromoCodes'] && $GLOBALS['filter__usedPromoCodes']!='All'){$qString.=" AND `usedPromoCodes`='".escapeString($GLOBALS['filter__usedPromoCodes'])."'";}
						if($GLOBALS['filter__purchases'] && $GLOBALS['filter__purchases']!='All'){$qString.=" AND `purchases` LIKE '%:\"".escapeString($GLOBALS['filter__estoreItems'])."\";s:%'";}
						$pRes=processDB('query',$qString);
						while($pRow=processDB('assoc',$pRes)){
							if($curPanel=='_usracts'){$matchedIDs[]=$pRow['user_id'];}
							if($curPanel=='_estore_items'){
								//now break out the products found in each purchase transaction
								$prods=unserialize($pRow['purchases'],['allowed_classes'=>false]);
								foreach($prods as $curProd){
									if(!in_array($curProd['id'],$matchedIDs)){$matchedIDs[]=$curProd['id'];}
								}
							}
						}
					}
					//if any account IDs OR transaction IDs were matched, add a filter for them here
					#if(count($matchedIDs)>0){$queryFilters[]="`id` IN (".implode(',',array_unique($matchedIDs)).")";}
					$queryFilters[]="`id` IN (".implode(',',array_unique($matchedIDs)).")";
					//ALSO - MAKE THESE DATES GLOBAL FOR USE BY THE CUSTOM XLS OUTPUT SCRIPT!
					$GLOBALS['purchaseDateStart']=strtotime($startDateString);
					$GLOBALS['purchaseDateEnd']=strtotime($endDateString);
				}
			break;
		}
	break;
}
?>