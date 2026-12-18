<?php
//now create the colVars array by processing incoming variable data according to current DB table
//NOTE, if there is an error in the initial processing, recordProcess will return an empty array or zero for colVars
//returns array(processOK, showMsg)
$recordVals=recordEdit('process');
$showMsg.=$recordVals[1];
$recAlts="";
if($recordVals[0]!=1){ #error_log('in record_process, recProcessFail==1');
	$recProcessFail=1; //if process has failed, skip the database update step below
}else{ //if the process is OK to here, merge the current table variables into a preliminary queryString
	if($tSetupData[0]=="_folder"){ //proceed here ONLY if we are not dealing with folder files
		if($addRecord){
			$showMsg.=$sglName.' Added Successfully.';
			$result=1;
		}elseif($updateRecord && !$GLOBALS['keepOpen']){
			//if this was an UPDATE, then automatically close the popup window here
			$closePop=1;
		}
	}else{ //prepare an array of all existing columns in the current data table
		$checkCols=array(); //$queryString="";
		$colCheck=processDB('query',"SELECT * FROM `".$curPanel."` LIMIT 1");
		while($curColObj=processDB('field',$colCheck)){array_push($checkCols,$curColObj->name);}
		//make sure this table has a timestamp column, and update its value
		$GLOBALS['type__tStamp']='INT'; $GLOBALS['db__tStamp']=time();
		//if previews are allowed for this record, make sure a tmpPg column exists
		if($_SESSION['sitePanels'][$curPanel]['allowPreview']){$GLOBALS['type__tmpPg']='TINYINT(1)';}
		//spin through all the variables and find the ones needed for database updating - they will begin with 'db_'
		//print_r($GLOBALS);exit; #	USE GLOBALS INSTEAD OF REQUEST BECAUSE WE MAKE MODIFICATIONS TO SOME SENT VARIABLES THAT WILL APPREAR IN THE GLOBALS LIST AND NOT THE REQUEST LIST
		foreach($GLOBALS as $curName => $curContent){
			//remove any prefix from the variable name, as well as any other suffix double underscore seperators
			$curColName=explode("__",$curName); $curColName=isset($curColName[1])?$curColName[1]:'';
         //12-4-25 Inspire - remove autofill prevention suffix if needed
         if(strpos($curColName,'__rmvsfx')!==false){$curColName=explode('__rmvsfx',$curColName);$curColName=$curColName[0];}
			//check for the presence of all needed input fields in the database, and create missing fields
			if($curColName && strpos($curName,'type__')===0 && !in_array($curColName, $checkCols)){
				$curType=checkSlashes(strip_tags($GLOBALS['type__'.$curColName]),0,0);
				$makeCol=processDB('query',"ALTER TABLE `".$curPanel."` ADD `".$curColName."` ".$curType.(strpos($curType,'VARCHAR')!==false||strpos($curType,'TEXT')!==false?' CHARACTER SET utf8 ':'')." NOT NULL");
				//if we failed in making the missing column, exit here with a warning
				if(!$makeCol){$queryString="";$showMsg.='<span class="bodyBoldWarning">Database update failed.<br />Could not create missing fields.</span>';break;}
				else{array_push($checkCols,$curColName);}
			//process database input data
			}elseif(strpos($curName,'db__')===0){ 
				//setup convenience variable for current value
				$curValue=$GLOBALS[$curName];
				//dont convert characters to HTML in incoming HTML data - preserves tag attributes in that HTML, also dont encode serialized arrays, which always start with 'a:' - also dont encode filepaths
				if(!empty($GLOBALS['html__'.$curColName]) || substr($curValue,0,2)=='a:' || strpos($curValue,"/_uploads/")===0){$noHTMLencode=1;}else{$noHTMLencode=0;}
				//for serialized arrays, we also DO NOT want to fix any bad characters because the potential change in character count will mess up the serialized data - also dont encode filepaths
				if(substr($curValue,0,2)=='a:' || strpos($curValue,"/_uploads/")===0){$dontFixChars=1;$stripTags=1;}else{$dontFixChars=0;$stripTags=1;}
				//do not strip tags if specifically set not to
				if(!empty($GLOBALS['noStripTags__'.$curColName])){$stripTags=0;/*error_log('no striptags for '.$curColName);*/}
				//now process the current value - NOTE that we always strip tags - unless SPECIFICALLY denied, since safe tags are allowed, and if serialized data is effected, that means it had unsafe tags embedded
				$curValue=checkSlashes($curValue,0,0,$dontFixChars,$noHTMLencode,$stripTags,1);
				if(!$curValue && !empty($GLOBALS['type__'.$curColName]) && strpos($GLOBALS['type__'.$curColName],'INT')!==false){$curValue='0';}
				//if this was a record update, check for changes from old values to new and record those changes in the log - 12-4-25 Inspire - added nolog__ option
				if(($updateRecord || !empty(accessData('adminLogAllDetails'))) && strpos('tStamp actionRevert',$curColName)===false && $_SESSION['oldValues'][$curColName]!=$curValue && empty($GLOBALS['nolog__'.$curColName])){
               //12-4-25 Inspire - check for an alternative column display name for this column - /hardcode altertive col names for admin users account
               if($curPanel=='_users'){
                  $logColNames=array('tStampPwdReset'=>'Initial Pswd Reset',
                  'lastPwdReset'=>'Last Pswd Reset',
                  'reqPwdReset'=>'Pswd Reset Required',
                  'privies'=>'Admin Panels',
                  'hasPrivies'=>'Admin Access',
                  'allPrivies'=>'Full Admin Access',
                  'userName'=>'User Name',
                  'userPswd'=>'User Pswd',
                  'userID'=>'User ID',
                  'eAdd'=>'Email');
                  $logColName=$logColNames[$curColName]?$logColNames[$curColName]:$curColName;
               }else{
                  $logColName=!empty($_SESSION['sitePanels'][$curPanel]['logColNames'][$curColName])?$_SESSION['sitePanels'][$curPanel]['logColNames'][$curColName]:($curColName=='eAdd'?'Email':$curColName);
               }
               $oldValue=$_SESSION['oldValues'][$curColName]??"";
               $logNewVal=empty($curValue)?'[no value]':$curValue;
               $logOldVal=empty($oldValue)?'[no value]':$oldValue;
               if($curPanel=='_users' && $curColName=='userID'){
                  if(!empty($curValue)){$logNewVal=decryptData(accessData('encstr'),$logNewVal);}
                  if(!empty($oldValue)){$logOldVal=decryptData(accessData('encstr'),$oldValue);}
               }
               if(strpos($curColName,'eAdd')!==false||stripos($curColName,'pswd')!==false){
                  if(!empty($curValue)){$logNewVal='[encrypted value]';}
                  if(!empty($oldValue)){$logOldVal='[encrypted value]';}
               }
              if(substr($logNewVal,0,2)=='a:' && substr($logNewVal,-1,1)=='}'){ //12-4-25 Inspire - unserialize arrays to make data more legible 
                  $prv=unserialize($logNewVal,['allowed_classes'=>false]); $logNewVal=array(); $isList=array_is_list($prv);
                  foreach($prv as $pk => $pv){if($pk=='_welcome'){continue;} $logNewVal[]=($isList?'':$pk.': ').$pv;}#(intval($pv)==1?'yes':'no');}
                  $logNewVal=!empty($logNewVal)?implode(", ",$logNewVal):'[no value]';
               }
               if(strpos($curColName,'date')!==false && intval($curValue)>0){
                  $logNewVal=date("n/j/y",$curValue);
                  if(!empty($oldValue)){$logOldVal=date("n/j/y",$oldValue);}
               }
               if($curColName=='category' && (!empty($curValue)||!empty($oldValue))){
                  if(!empty($_SESSION['sitePanels'][$curPanel]['catTypeTitleExact'])){$logColName=strtolower($_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']);}
                  $ctRes=processDB('query',"SELECT `id`,`title` FROM `_categories` WHERE `id` IN (".(!empty($curValue)?intval($curValue):'').(!empty($curValue)&&!empty($oldValue)?',':'').(!empty($oldValue)?intval($oldValue):'').")");
                  while($ctRow=processDB('assoc',$ctRes)){
                     if($ctRow['id']==intval($curValue)){$logNewVal=$ctRow['title'];}
                     if($ctRow['id']==intval($oldValue)){$logOldVal=$ctRow['title'];}
                  }
               }
               if($curValue||$oldValue){
                  $recAlts.=($recAlts?'<hr />':'').'<strong>'.$logColName.' '.(!$oldValue?'set':'changed').' to:</strong> '.$logNewVal.(!$oldValue?'':' <strong>from:</strong> '.$logOldVal);
               }
            }
				//add a comma if there is already text in the queryString or colNames
				if($colNames){$colNames.=",";}
				$colNames.="`".$curColName."`";
				if($queryString){$queryString.=",";}
				//include column name for a record update (remove any other double underscore variable seperators)
				if($updateRecord){$queryString.="`".$curColName."`=";}
				//add the new value to the queryString
				$queryString.="'".escapeString($curValue)."'";
			}
		}
		//if this is a page preview, make sure there is a tmpPg column in the table and add the tmpPg value to the querystring
		if($previewRecord){
			#if(!in_array('tmpPg', $checkCols)){$makeCol=processDB('query',"ALTER TABLE `".$curPanel."` ADD `tmpPg` TINYINT(1) NOT NULL");}
			$colNames.=",`tmpPg`"; $queryString.=",'1'";
		}
	}#exit;
	#error_log($colNames); //check what all columns are being added/updated
	//run the DB add or update operation
	if($queryString){
		if($addRecord){ #error_log('record addded, showAddedRow='.$GLOBALS['showAddedRow']);
					  #error_log("INSERT INTO `".$curPanel."` (`id`,".$colNames.") VALUES('0',".$queryString.")");
			$recRes=processDB('query',"INSERT INTO `".$curPanel."` (`id`,".$colNames.") VALUES('0',".$queryString.")");
			//save the new record ID as insertID for use below if needed
			$insertID=processDB('insertID');
			//if this new record data should still appear in the popup after DB insertion, then get the recordID of the newly inserted row
			if(!empty($GLOBALS['showAddedRow'])){$recordID=processDB('insertID');}
			//store the generated insert ID	
			//NOTE - for now if we are duplicating, we DO NOT update the old record!
		}elseif($updateRecord){
					  			#error_log("UPDATE `".$curPanel."` SET ".$queryString." WHERE `id`='".$recordID."' LIMIT 1");	
			$recRes=processDB('query',"UPDATE `".$curPanel."` SET ".$queryString." WHERE `id`='".$recordID."' LIMIT 1");
		}
		//here we report if the update was successful or not
		if(!$recRes){
			$showMsg.='<span class="bodyBoldWarning">'.$sglName.' '.($addRecord?'addition':'update').' failed.<br />Close this popup and try again.</span>';
		}else{
			//generate success message
			$showMsg.=$sglName;if($saveAsRecord){$showMsg.=' Copied Successfully';}elseif($addRecord){$showMsg.=' Added Successfully (ID:'.$insertID.')';}elseif($updateRecord){$showMsg.=' Updated Successfully';/* (ID:'.$recordID.')';*/}
			//run any post processing scripts
			$recordVals=recordEdit('postProcess');
			if($recordVals){$showMsg.=$recordVals;$GLOBALS['keepOpen']=1;} //if some alert was returned from the postProcess call, keep the popup open to display the alert
			//$showMsg.='<br /><span class="mBoxNote">Add another '.$sglName.' or close this popup</span>';
			
			//get the record title for admin log if available
			$titleCol=$curPanel=='_users'?'userName':(isset($_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol'])?$_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol']:'title');
			$recTitle=isset($GLOBALS['db__'.$titleCol])?$GLOBALS['db__'.$titleCol]:(isset($GLOBALS['db__title'])?$GLOBALS['db__title']:(isset($GLOBALS['db__name'])?$GLOBALS['db__name']:
			(isset($GLOBALS['db__firstName'])?$GLOBALS['db__firstName'].' '.$GLOBALS['db__lastName']:(isset($GLOBALS['db__first_name'])?$GLOBALS['db__first_name'].' '.$GLOBALS['db__last_name']:'n/a')))); 
         //12-4-25 Inspire - make sure to capture the record title if it is using category selection as title
         if($recTitle=='n/a' && !empty($_SESSION['sitePanels'][$curPanel]['categorized']) && !empty($_SESSION['sitePanels'][$curPanel]['catAsTitle']) && !empty($GLOBALS['db__category'])){
            if($tlRow=processDB('queryAssoc',"SELECT `title` FROM `_categories` WHERE `group`='".escapeString($curPanel)."' AND `id`=".intval($GLOBALS['db__category'])." LIMIT 1")){
               $recTitle=$tlRow['title'];
            }
         }
			if($addRecord || $recAlts){updateAdminLog($curPanel,($addRecord?$insertID:$recordID),$recTitle,($addRecord?'New':'Updated').' Record',$recAlts);} //update the admin log
			//if the database query was an UPDATE AND there is no value in the keepOpen global variable, then automatically close the popup window here
			if($updateRecord && empty($GLOBALS['keepOpen'])){$closePop=1;}
		}
	}
}
?>