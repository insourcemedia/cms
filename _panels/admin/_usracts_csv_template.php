<?php ## USRACTS CSV FILE UPLOAD PROCESSING ##
## USRACT CSV columns: firstName, lastName, email, phone, fax, address, city, state, zip, country, company, newsletter, blog - NOTE if accountsBasic or accountsCorp = true, then we add or skip certain fields ##

#control variables are setup by the enclosing script: $added=0; $updated=0; $duplicates=0; $insertRow=1; $updateRow=0; $csvPos=0;

## MATCH CHECK VALUE SETUP ##

$emCkArray=array();

if($emailList){ //if this is an email list only upload, every entry should be an email, so check all of them - ONLY valid email addresses should be added
	foreach($d as $emCkVal){
		if($emCkVal && validateEmail($emCkVal)){
			$emCkArray[]=escapeString(encryptData(accessData('encstr'),strtolower(trim($emCkVal)),1));
		}
	}
}else{ //otherwise just check for a single email address in the current csv line - even if no viable email address is found, continue below
	$eAddPos=2+(accessData('gatewayUserAccts')?1:0)+(accessData('accountsCorp')?1:0)+(accessData('accountsCorp')&&accessData('accountsTaxID')?1:0);
	$emCkArray[]=$d[$eAddPos] && validateEmail($d[$eAddPos])?escapeString(encryptData(accessData('encstr'),strtolower(trim($d[$eAddPos])),1)):"no-email";
}

foreach($emCkArray as $emCkVal){

	$eAdd=$emCkVal=="no-email"?"":$emCkVal;
	
	## MATCH CHECK - MARK AS UPDATE OR DUPLICATE ##
	if($uploadAction!='replace' && $eAdd){
		$ckRes=processDB('query',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".$eAdd."' LIMIT 1");
		if(processDB('rowCt',$ckRes)>0){
			$insertRow=0; //if a row was found, we will not insert a new record, so update the insertRow value accordingly
			if($uploadAction=='update'){ //if a match was found and we're updating matched rows, capture the current row ID
				$ckRow=processDB('assoc',$ckRes);
				$updateRow=$ckRow['id'];
			}else{ //if NOT replacing or updating existing records, update the duplicates count if this email address is found
				$duplicates++;
			}
		}
	}
	
	## ADD OR UPDATE RECORD ##
	if($insertRow||$updateRow){
		if($emailList){//ONLY adding email addresses for emailList uploads
			$colNames="`eAdd`".
			//($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['blog']?",`blog`":"").
			($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter']?",`newsletter`":"");
			$qString="'".$eAdd."'".
			//($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['blog']?",'1'":",'0'").
			($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter']?",'1'":",'0'");
		}else{
			## set column names - NOTE THIS MUST MATCH THE SPREADSHEET COLUMN ORDER CREATED BY THE USACTS XLS OUTPUT ##
			$colNames=(accessData('gatewayUserAccts')?"`gatewayUID`,":"").
			(accessData('accountsCorp')?(accessData('accountsTaxID')?"`taxID`,":"")."`company`,":"").
			"`firstName`,`lastName`,`eAdd`".
			(!accessData('accountsBasic')&&!accessData('accountsSubscriptionsOnly')?",`phone`,`fax`,`address`,`city`,`state`,`zip`".(accessData('accountsIntl')?",`country`":""):"").
			($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['blog']?",`blog`":"").
			($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter']?",`newsletter`":"").
			($_SESSION['sitePanels']['_usracts']['categorized']?",`category`":"");
			#error_log('colNames='.$colNames);
			
			## set column values ##
			$qString="'".(accessData('gatewayUserAccts')?escapeString(trim($d[$csvPos++]))."','":"").
			(accessData('accountsCorp')?(accessData('accountsTaxID')?escapeString(trim($d[$csvPos++]))."','":"").escapeString(trim($d[$csvPos++]))."','":"").
			escapeString(trim($d[$csvPos++]))."','".escapeString(trim($d[$csvPos++]))."','".$eAdd."'"; $csvPos++; //increment the position past the email address
			if(!accessData('accountsBasic')&&!accessData('accountsSubscriptionsOnly')){
				$qString.=",'".escapeString(trim($d[$csvPos++]))."','".escapeString(trim($d[$csvPos++]))."','".escapeString(trim($d[$csvPos++]))."','".
				escapeString(trim($d[$csvPos++]))."','".escapeString(trim($d[$csvPos++]))."','".escapeString(trim($d[$csvPos++]))."'";
				if(accessData('accountsIntl')){$qString.=",'".escapeString(trim($d[$csvPos++]))."'";}
				if(accessData('accountsCorp')){$qString.=",'".escapeString(trim($d[$csvPos++]))."'";}
				if(accessData('accountsTaxID')){$qString.=",'".escapeString(trim($d[$csvPos++]))."'";}
			}
			if($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['blog']){$qString.=",'".escapeString(trim($d[$csvPos++]))."'";}
			if($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter']){$qString.=",'".escapeString(trim($d[$csvPos++]))."'";}
			if($_SESSION['sitePanels']['_usracts']['categorized']){ 
				//scan all of the remaining csv column headers for any that match the current category names - if matches are found, assume these are category selections
				$categoryData=""; $ckCats=array(); $catListApproved=0;
				$ctRes=processDB('query',"SELECT `id`,`title` FROM `_categories` WHERE `group`='_usracts'");
				while($ctRow=processDB('assoc',$ctRes)){$catTitle=strtolower(trim($ctRow['title'])); $catTitles[$catTitle]=$ctRow['id'];}
				//first check for Subscription Categories column title, and if found, check every line in this $d cell for a matching category - THIS IS HOW THE DEFAULT EXPORTED XLS IS FORMATTED
				if(in_array('Subscription Categories',$csvColTitles)){ 
					$catListApproved=1; $subPos=array_search('Subscription Categories',$csvColTitles); #error_log('subcat pos='.$subPos);
					//try several methods for separating the lines
					$ckCats=explode("\r",$d[$subPos]); 
					if(count($ckCats)==1){$ckCats=explode("\n",$d[$subPos]);} 
					if(count($ckCats)==1){$ckCats=explode("\r\n",$d[$subPos]);}
				}else{ //otherwise do a general column title search agains all remaining columns to the right - THIS IS AN ALTERNATE XLS EXPORT OPTION if catExportCols=>1 in _usract panel setup
					for($i=$csvPos;$i<count($csvColTitles);$i++){
						if(strpos($csvColTitles[$i],'Em ')!==0){$ckCats[]=$csvColTitles[$i].'|'.$i;} //make sure to exclude the email send columns, which always start with 'Em '
					} 
				}
				//now if any possible category titles were found, search for matches here
				if(count($ckCats)>0){
					foreach($ckCats as $ckTitle){ //check to see if the current column title matches an existing category title, AND that the current column cell has a 1 in it if needed
						$ckTitleData=explode('|',$ckTitle); $ckTitle=strtolower(trim($ckTitleData[0])); @$ckPos=$ckTitleData[1]; #error_log($ckTitle);
						if(array_key_exists($ckTitle,$catTitles) && ($catListApproved==1 || intval($d[$ckPos])>0)){ 
							$categoryData.=$_SESSION['sitePanels']['_usracts']['multiCats']?($categoryData?'~':'').'|'.$catTitles[$ckTitle]:$catTitles[$ckTitle];
						}
					}
				}
				//now add whatever category data may have been collected
				$qString.=",'".$categoryData."'";
			}
		}
		#error_log('qString='.$qString);
		
		## proces insert or update ##
		if($insertRow){
			//add a few values that are only for new record operations
			$colNames.=",`joined`,`confirmed`,`userIP`,`approved`";
			$qString.=",'".time()."','".time()."','".$_SERVER['REMOTE_ADDR']."','".(accessData('accountApprovalReq')?0:1)."'";
				   #error_log("INSERT INTO `_usracts` (`id`,`tStamp`,".$colNames.") VALUES('0','".time()."',".$qString.")");
			$res=processDB('query',"INSERT INTO `_usracts` (`id`,`tStamp`,".$colNames.") VALUES('0','".time()."',".$qString.")");
			if($res){$added++;}
		}elseif($updateRow){
			//reorganize the colnames and qstring values for record update instead of insert
			$colNames=explode(',',$colNames);
			$colVals=explode("','",$qString);
			$colVals[0]=substr($colVals[0],1);
			$colVals[count($colVals)-1]=substr($colVals[count($colVals)-1],0,strlen($colVals[count($colVals)-1])-1);
			$qString="";
			foreach($colNames as $colPos => $colName){$qString.=($qString?',':'').$colName."='".$colVals[$colPos]."'";}
				   #error_log("UPDATE `_usracts` SET ".$qString." WHERE `id`='".$updateRow."' LIMIT 1");
			$res=processDB('query',"UPDATE `_usracts` SET ".$qString." WHERE `id`='".$updateRow."' LIMIT 1");
			if($res){$updated++;}
		}
	}
}









?>