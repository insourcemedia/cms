<?php

function documentsUpdateAlert($colName=""){ //see if documents have been altered and an alert should be sent to this user
   if(!empty($GLOBALS['db__'.$colName.'_upload_alert']) && $GLOBALS['db__'.$colName]!=$_SESSION['oldValues'][$colName] && !empty($GLOBALS['db__eAdd'])){

      #error_log($GLOBALS['db__'.$colName].', old: '.$_SESSION['oldValues'][$colName]);
      $docsTitle=ucwords(str_replace('_',' ',$colName));
      $prevDocs=!$_SESSION['oldValues'][$colName]?array():explode('|',$_SESSION['oldValues'][$colName]);
      $curDocs=explode('|',$GLOBALS['db__'.$colName]);
      if(count($curDocs)==1&&trim($curDocs[0])==""){$curDocs=array();}
      $newDocs=array(); 
      foreach($curDocs as $curDoc){
         if(!in_array($curDoc,$prevDocs)){$newDocs[]=$curDoc;}
      }
      $removedDocs=array();
      foreach($prevDocs as $prevDoc){
         if(!in_array($prevDoc,$curDocs)){$removedDocs[]=$prevDoc;}
      }
      $docChangeSub=count($newDocs)>0?'Added':'Modified';
      $docChangeTxt=count($newDocs)>0?'added to':'modified in';
      #$docChangeSub=count($curDocs)>=count($prevDocs)?'Added':'Modified';
      #$docChangeTxt=count($curDocs)>=count($prevDocs)?'added to':'modified in';
      
      #if(count($curDocs)>0){
         #$curDocs=array_reverse($curDocs);
         $showDocs=count($newDocs)>0?$newDocs:array_reverse($curDocs); //if new docs added, only show new docs, otherwise show all available docs
         //build and send the email
         $GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' : Account '.$docsTitle.' '.$docChangeSub;
         #$GLOBALS['Sender']=clientData("mailTo_accountAlerts");
         $GLOBALS['Recipient']=decryptData(accessData('encstr'),$GLOBALS['db__eAdd']);
         $GLOBALS['Message']="Hello".($GLOBALS['db__firstName']?' '.$GLOBALS['db__firstName']:'').", \n\n".$docsTitle." have been ".$docChangeTxt." your account.".
         (count($showDocs)==0?"\nYou currently have no ".strtolower($docsTitle)." in your account.":
         "\nYou can view all of your ".strtolower($docsTitle)." anytime by logging into your account at\n".siteHostURL()."/#ac..acct.overview.\n\n".
         (count($newDocs)>0?"New":"Available")." ".strtolower($docsTitle)." download links:");
         foreach($showDocs as $showDoc){
            if(trim($showDoc)==""){continue;}
            $dspNm=basename($showDoc);
            if(substr($dspNm,-4,4)=='.enc'){$dspNm=substr($dspNm,0,strlen($dspNm)-4);}
            $dspNm=removeExt($dspNm,1,0);
            if(substr($dspNm,-6,1)=='-'){$dspNm=substr($dspNm,0,strlen($dspNm)-6);}
            $dspNm=trim(ucwords(str_replace("_"," ",str_replace("-"," ",$dspNm))));
            $GLOBALS['Message'].="\n\n".$dspNm."\n".siteHostURL().'/_libs/file_download.php?fcdwn=1&bdc=1&src='.urlencode(base64_encode($showDoc));
         }
         #\n\nIf you have forgotten your account password, you can reset it on the login screen.
         $GLOBALS['Message'].="\n\n\nIf you have any questions, please email us at ".clientData("mailTo_accountAlerts")."\n\nThank you!\n";
         $mRes=sendEmail('generalForm',accessData('liveSite')?0:1);
      #}
   }
   unset($GLOBALS['type__'.$colName.'_upload_alert']);
   unset($GLOBALS['db__'.$colName.'_upload_alert']);
}

function removeSingleMultiFileUploads($colName="",$skipColCheck=0){ //remove SINGLE files from a mult-file upload field that may have been altered
	if($colName && $_SESSION['oldValues'][$colName] && $GLOBALS['db__'.$colName]!=$_SESSION['oldValues'][$colName]){ //NOTE - there would only be files to delete IF this record already existed, and the multi-file upload column had been altered
		global $curPanel, $recordID;
		$prevDocs=!$_SESSION['oldValues'][$colName]?array():explode('|',$_SESSION['oldValues'][$colName]);
		$curDocs=explode('|',$GLOBALS['db__'.$colName]);
		if(count($prevDocs)>0){
			foreach($prevDocs as $ckDoc){
				if(!in_array($ckDoc,$curDocs)){ //don't allow files in the _image_uploads folder to be removed - these could be referenced easily by other control panels
					if($skipColCheck || (strpos($ckDoc,'_image_uploads')===false && processDB('queryRowCt',("SELECT `id` FROM `".$curPanel."` WHERE `id`!='".$recordID."' AND `".$colName."` LIKE '%".$ckDoc."%' LIMIT 1"))==0)){
						#error_log('REMOVE FILE: '.$ckDoc);
						removeFiles('fileSearch',$ckDoc,$curPanel,1);
					}
				}
			}
		}
	}
}

function removeMultiFileUploads($colName="",$skipColCheck=0){ //remove ALL files in a multi-file upload field. # NOTE: DON'T use this function if these uploads are shared with OTHER control panels or columns
	if($colName){
		global $result, $curPanel;
		processDB('seek',$result,0);
		while($row=processDB('assoc',$result)){
			$gallery=explode('|',$row[$colName]);
			foreach($gallery as $itmFile){ //don't allow files in the _image_uploads folder to be removed - these could be referenced easily by other control panels
				if($skipColCheck || (strpos($itmFile,'_image_uploads')===false && processDB('queryRowCt',("SELECT `id` FROM `".$curPanel."` WHERE `id`!='".$row['id']."' AND `".$colName."` LIKE '%".$itmFile."%' LIMIT 1"))==0)){
					#error_log('REMOVE FILE: '.$itmFile);
					removeFiles('fileSearch',$itmFile,$curPanel,1);
				}
			}
		}
	}
}

function dbEstoreAssocProcess($colName=""){
	if(!$colName){$colName='estoreItems';}
	$GLOBALS['db__'.$colName]=serialize($_SESSION['estoreAssocItems']?$_SESSION['estoreAssocItems']:array());
	$GLOBALS['type__'.$colName]='TEXT';
}

function dbCategoryAssocProcess($colName=""){
	global $curPanel; if(!$colName){$colName='assocCats';}
	$GLOBALS['db__'.$colName]=serialize($_SESSION[$curPanel.'AssocCats']?$_SESSION[$curPanel.'AssocCats']:array());
	$GLOBALS['type__'.$colName]='TEXT';
}

function dbSubCatGroupAssocProcess($colName=""){
	global $curPanel; if(!$colName){$colName='assocSubCatGroups';}
	$GLOBALS['db__'.$colName]=serialize($_SESSION[$curPanel.'AssocSubCatGroups']?$_SESSION[$curPanel.'AssocSubCatGroups']:array());
	$GLOBALS['type__'.$colName]='TEXT';
}

function galleryRemove($galleryData,$rmvEmptyDir=0){
	if($galleryData){
		$gallery=unserialize($galleryData,['allowed_classes'=>false]);
      $galSourceDir="";
		foreach($gallery as $item){ //DONT DELETE THE SOURCE IMAGES IF they're in the shared image upload folder, since they may be shared wtih other pages
			if($item['image'] && strpos($item['image'],'_image_uploads')===false){removeFiles('fileSearch',$item['image'],0,1);$galSourceDir=$_SERVER['DOCUMENT_ROOT'].dirname($item['image']);} 
			if($item['thumb'] && strpos($item['thumb'],'_image_uploads')===false){removeFiles('fileSearch',$item['thumb'],0,1);}
			if($item['overlay'] && strpos($item['overlay'],'_image_uploads')===false){removeFiles('fileSearch',$item['overlay'],0,1);}
		}
      if($rmvEmptyDir==1 && !empty($galSourceDir)){ //10-22-25 TLC - if there is nothing left in the gallery source dir, remove it entirely
         $curDir=basename($galSourceDir); $parentDir=basename(dirname($galSourceDir)); #error_log('curDir: '.$curDir.', parentDir: '.$parentDir);
         $flCt=count(fileArray($galSourceDir)); #error_log('remaining files: '.$flCt);
         if($flCt==0 && $curDir=='_source' && $parentDir!='_uploads' && strpos($galSourceDir,'/_uploads/')!==false){ 
            exec("rm -rf ".dirname($galSourceDir)); #error_log('deleted the parent directory: '.dirname($galSourceDir));
         }
      }
	}
}

function galleryProcess($galleryDir='_gallery_uploads',$galleryCol='galleryData',$forceCropCk=0){#error_log('galleryProcess');
	global $recordID, $curPanel, $shareImages;
	$route='process'; $galUploadStatus=0; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_gallery_input.php");
   return $galUploadStatus; //galUploadStatus is set by include processing
}

function dbTagsProcess($col='',$noStrToLower=0){
	//process tags to make sure the string is standardized
	$col=$col?$col:'tags';
	if($GLOBALS['db__'.$col]){
		$curTags=explode(",",$GLOBALS['db__'.$col]); $GLOBALS['db__'.$col]="";
		foreach($curTags as $curTag){
			$curTag=trim($curTag);
			if($noStrToLower!=1){$curTag=strtolower($curTag);}
			if($curTag){$GLOBALS['db__'.$col].=($GLOBALS['db__'.$col]?",":"").$curTag;}
		}
	}
}

function dbCategoryProcess($group='',$col=''){
	global $curPanel, $showDispOrder, $multiCats, $nonCatDispOrder; if($multiCats){return;} //skip category processing for multi-category selects
	$col=$col?$col:($_SESSION['sitePanels'][$curPanel]['altCatCol']?$_SESSION['sitePanels'][$curPanel]['altCatCol']:'category');
   
   if($GLOBALS['db__'.$col]=='addNew' && $GLOBALS['new__'.$col]){
		//insert this new category name into the categories database in the proper dispOrder
		$res=processDB('query',"SELECT `id` FROM `_categories` WHERE `group`='".$group."'");
		$rowCt=processDB('rowCt',$res);
		$cURL=urlPrepString($GLOBALS['new__'.$col]);
		$cTitle=escapeString($GLOBALS['new__'.$col]);
		$res=processDB('query',"INSERT INTO `_categories` (`id`,`group`,`title`,`dispOrder`,`lookupURL`,`approved`,`tStamp`) VALUES(0,'".$group."','".$cTitle."','".($rowCt+1)."','".$cURL."','1','".time()."')");
		$GLOBALS['db__'.$col]=processDB('insertID');
		//if $rowCt==0, then this is the first category for this group, so setup an initial dispOrder value as well
		if($showDispOrder && $rowCt==0){$GLOBALS['db__dispOrder']='1.1';}
	//if noneIsEmpty was sent, and the current value is none, then set the variable to an empty string
	}elseif(($args['noneIsEmpty'] && $GLOBALS['db__'.$col]=='none') || $GLOBALS['db__'.$col]=="" || ($GLOBALS['db__'.$col]=='addNew' && !$GLOBALS['new__'.$col])){
		$GLOBALS['db__'.$col]=""; if($showDispOrder){$GLOBALS['db__dispOrder']="";}
	}
	//if display order has value, convert it to storage datatype here
	if($showDispOrder && !$nonCatDispOrder && $GLOBALS['db__dispOrder']!=""){
		if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
		$GLOBALS['db__dispOrder']=processOrderPos($GLOBALS['db__dispOrder'],'encode',0,0,$slotSize); #error_log('db__dispOrder: '.$GLOBALS['db__dispOrder']);
	}
}

function assocProcess($args=array()){
	$returnData="";
	foreach($args as $curArg){
		#$returnData.="\nreturn opener.assocUpdate('".$curArg."_iframe','db__".$curArg."','popWin');\n";
		$returnData.="\nopener.assocUpdate('".$curArg."_iframe','db__".$curArg."','popWin');\n";
	}
	return $returnData;
}

//process display order - ripple move any other items that may have this item's order number, until all numbers are taken
//NOTE that we only proceed here if this is a new record, OR if this is an existing record and the old and new dispOrder values do not match
//NOTE ALSO - that for multi-level ordering, the FIRST (category) level CANNOT GO HIGHER THAN 99 - BUT the subsequent record level can go to ANY number
function dispOrderProcess($args=array()){ #error_log('dispOrderProcess'); #multiLevel
	global $recordID, $curPanel, $showDispOrder, $multiCats, $nonCatDispOrder, $previewRecord;
	#error_log('old order='.$_SESSION['oldValues']['dispOrder'].', new order='.$GLOBALS['db__dispOrder']);
	if(!$previewRecord){ //ONLY process display order update if this is NOT a record preview
		if($multiCats||$nonCatDispOrder){$args['multiLevel']=0;} //no multilevel display ordering with multicats or if non category based ordering is used
		if($showDispOrder){
			if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
			if($GLOBALS['db__dispOrder'] && (!$recordID || $_SESSION['oldValues']['dispOrder']!=$GLOBALS['db__dispOrder'])){	
				//if this was a new record, then retrieve the recordID here
				if($recordID){$oID=$recordID;$oldVal=$_SESSION['oldValues']['dispOrder'];}else{$oID=processDB('insertID');$oldVal=0;}
				#error_log('recordID='.$oID);
				//FIRST, if there is an old dispOrder value, move any records above it down, since that value no longer is taken by this record
				#error_log('----- start -----');
				if($oldVal){
					#error_log('old vals');
					//prep the level up value for a multiLevel dispOrder value
					if($args['multiLevel']){
						$orderArr=processOrderPos($oldVal,'decode',1,0,$slotSize); 
						#error_log('current level count:'.count($orderArr));
						$orderArr[count($orderArr)-1]=str_pad('1',$slotSize,'0',STR_PAD_LEFT); 
						$levelUp=count($orderArr)-2; $orderArr[$levelUp]=str_pad(strval(intval($orderArr[$levelUp])+1),$slotSize,'0',STR_PAD_LEFT);
						$orderLevelUp=implode('',$orderArr);
						#error_log('oldVal='.$oldVal.', order level up='.$orderLevelUp);
					}
					//search the database
					#error_log("SELECT `id`,`dispOrder` FROM `".$curPanel."` WHERE `dispOrder`+0>'".$oldVal."'".($args['multiLevel']?" AND `dispOrder`+0<'".$orderLevelUp."'":"")." AND `id`!='".$oID."'".($args['filterString']?" AND ".$args['filterString']:"")." ORDER BY `dispOrder`+0 ASC");
					$oRes=processDB('query',"SELECT `id`,`dispOrder` FROM `".$curPanel."` WHERE `dispOrder`!='999999' AND `dispOrder`+0>'".$oldVal."'".($args['multiLevel']?" AND `dispOrder`+0<'".$orderLevelUp."'":"").
					" AND `id`!='".$oID."'".($args['filterString']?" AND ".$args['filterString']:"").($GLOBALS['markDeleted']?" AND `deleted`!='1'":"")." ORDER BY `dispOrder`+0 ASC");
					while($oRow=processDB('assoc',$oRes)){
						#error_log('old val='.$oRow['dispOrder']);
						if($args['multiLevel']){
							$newNum=str_pad((intval(substr($oRow['dispOrder'],-$slotSize))-1),$slotSize,'0',STR_PAD_LEFT); 
							#error_log('newNum='.$newNum);
							$newOrder=substr_replace($oRow['dispOrder'],$newNum,-$slotSize);
							#error_log('newOrder='.$newOrder);
						}else{
							$newOrder=intval($oRow['dispOrder'])-1;
						}
						#error_log("UPDATE `".$curPanel."` SET `dispOrder`='".$newOrder."' WHERE `id`='".$oRow['id']."' LIMIT 1");
						$uRes=processDB('query',"UPDATE `".$curPanel."` SET `dispOrder`='".$newOrder."' WHERE `id`='".$oRow['id']."' LIMIT 1");
					}
				}
				//SECOND, move all records up that are the same or above the new record value - NOTE that if the new value is the last value, this wont get triggered
				$newVal=$GLOBALS['db__dispOrder'];
				if($newVal!="" && $newVal>0){
					#error_log('new vals');
					//prep the level up value for a multiLevel dispOrder value
					if($args['multiLevel']){
						$orderArr=processOrderPos($newVal,'decode',1,0,$slotSize); 
						#error_log('current level count:'.count($orderArr));
						$orderArr[count($orderArr)-1]=str_pad('1',$slotSize,'0',STR_PAD_LEFT); 
						$levelUp=count($orderArr)-2; $orderArr[$levelUp]=str_pad(strval(intval($orderArr[$levelUp])+1),$slotSize,'0',STR_PAD_LEFT);
						$orderLevelUp=implode('',$orderArr);
						#error_log('newVal='.$newVal.', order level up='.$orderLevelUp);
					}
					//search the database
               $oQ="SELECT `id`,`dispOrder` FROM `".$curPanel."` WHERE `dispOrder`!='999999' AND `dispOrder`+0>='".$newVal."'".($args['multiLevel']?" AND `dispOrder`+0<'".$orderLevelUp."'":"").
					" AND `id`!='".$oID."'".($args['filterString']?" AND ".$args['filterString']:"").($GLOBALS['markDeleted']?" AND `deleted`!='1'":"")." ORDER BY `dispOrder`+0 ASC"; #error_log($oQ);
					$oRes=processDB('query',$oQ);
					while($oRow=processDB('assoc',$oRes)){#errorLogArray($oRow);
						if($args['multiLevel']){
							$newNum=str_pad((intval(substr($oRow['dispOrder'],-$slotSize))+1),$slotSize,'0',STR_PAD_LEFT); 
							#error_log('newNum='.$newNum);
							if(strlen($newNum)==1){$newNum='0'.$newNum;}
							$newOrder=substr_replace($oRow['dispOrder'],$newNum,-$slotSize);
							#error_log('newOrder='.$newOrder);
						}else{
							$newOrder=intval($oRow['dispOrder'])+1;
						}
						#error_log("UPDATE `".$curPanel."` SET `dispOrder`='".$newOrder."' WHERE `id`='".$oRow['id']."' LIMIT 1");
						$uRes=processDB('query',"UPDATE `".$curPanel."` SET `dispOrder`='".$newOrder."' WHERE `id`='".$oRow['id']."' LIMIT 1");
					}
				}
				//LASTLY, update the current record if requested (usually asked only from the panel window, not the record edit window)
				if($args['updateRecord']){ 
               $catCol=$args['catCol']?$args['catCol']:($_SESSION['sitePanels'][$curPanel]['altCatCol']?$_SESSION['sitePanels'][$curPanel]['altCatCol']:'category');
					$uRes=processDB('query',"UPDATE `".$curPanel."` SET `dispOrder`='".$GLOBALS['db__dispOrder']."'".($args['updateCat']?",`".$catCol."`='".$args['updateCat']."'":"")." WHERE `id`='".$oID."' LIMIT 1");
				}
			}
		}
	}
}

function removeReorderProcess($delCols=0,$reorder=0,$args=array()){
	global $result, $curPanel, $multiCats, $nonCatDispOrder;
	if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
	//reset the internal DB pointer to the first row
	processDB('seek',$result,0);
	#error_log('----- start -----');
	while($row=processDB('assoc',$result)){
		if($delCols){
			foreach($delCols as $delCol => $imgFolder){
				//delete the associated images, even though they are libimg files, UNLESS it is used by another record
				$resultCK=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `".$delCol."`='".$row[$delCol]."'");
				if(!processDB('rowCt',$resultCK) || processDB('rowCt',$resultCK)<=1){removeFiles('fileSearch',$row[$delCol],$imgFolder,1);}
			}
		}
		if(/*$reorder && */$row['dispOrder']){
			if($multiCats||$nonCatDispOrder){$args['multiLevel']=0;} //no multilevel display ordering with multicats or if non category based ordering is used
			#error_log('----- start current item reorder -----');
			//fix the row ordering here - first get the adjusted dispOrder for the current row (may have changed from original query if this is a multi-row deletion)
			$rRes=processDB('query',"SELECT `id`,`dispOrder` FROM `".$curPanel."` WHERE `id`='".$row['id']."' LIMIT 1");
			$rRow=processDB('assoc',$rRes);
			//prep the level up value for a multiLevel dispOrder value
			if($args['multiLevel']){
				$orderArr=processOrderPos($rRow['dispOrder'],'decode',1,0,$slotSize); 
				#error_log('current level count:'.count($orderArr));
				$orderArr[count($orderArr)-1]=str_pad('1',$slotSize,'0',STR_PAD_LEFT); 
				$levelUp=count($orderArr)-2; $orderArr[$levelUp]=str_pad(strval(intval($orderArr[$levelUp])+1),$slotSize,'0',STR_PAD_LEFT);
				$orderLevelUp=implode('',$orderArr);
				#error_log('oldVal='.$oldVal.', order level up='.$orderLevelUp);
			}
			//search the database
			#error_log("SELECT `id`,`dispOrder` FROM `".$curPanel."` WHERE `dispOrder`+0>'".$rRow['dispOrder']."'".($args['multiLevel']?" AND `dispOrder`+0<'".$orderLevelUp."'":"")." AND `id`!='".$rRow['id']."'".($args['filterCol']?" AND `".$args['filterCol']."`='".$row['filterCol']."'":""));
			$oRes=processDB('query',"SELECT `id`,`dispOrder` FROM `".$curPanel."` WHERE `dispOrder`!='999999' AND `dispOrder`+0>'".$rRow['dispOrder']."'".($args['multiLevel']?" AND `dispOrder`+0<'".$orderLevelUp."'":"").
			" AND `id`!='".$rRow['id']."'".($args['filterCol']?" AND `".$args['filterCol']."`='".$row['filterCol']."'":"").($GLOBALS['markDeleted']?" AND `deleted`!='1'":""));
			while($oRow=processDB('assoc',$oRes)){
				#error_log('old val='.$oRow['dispOrder']);
				if($args['multiLevel']){
					$newNum=str_pad((intval(substr($oRow['dispOrder'],-$slotSize))-1),$slotSize,'0',STR_PAD_LEFT); 
					#error_log('newNum='.$newNum);
					$newOrder=substr_replace($oRow['dispOrder'],$newNum,-$slotSize);
					#error_log('newOrder='.$newOrder);
				}else{
					$newOrder=intval($oRow['dispOrder'])-1;
				}
				#error_log("UPDATE `".$curPanel."` SET `dispOrder`='".$newOrder."' WHERE `id`='".$oRow['id']."' LIMIT 1");
				$uRes=processDB('query',"UPDATE `".$curPanel."` SET `dispOrder`='".$newOrder."' WHERE `id`='".$oRow['id']."' LIMIT 1");
			}
		}
	}
}

//process all sent checkboxes
function dbCheckboxProcess($args=array()){
	foreach($args as $curArg){
		if(empty($GLOBALS['db__'.$curArg])){$GLOBALS['db__'.$curArg]="0";}
	}
}

//process HTML editors - make sure the html content has opening and closing <p> tags AND get rid of any unwanted strings
function dbHTMLprocess($args=array()){
	#$killStrings=array('<p></p>','<p>&nbsp;</p>','<p><p>','</p></p>');
	$killStrings=array('<p></p>','<p><p>','</p></p>'); 
   $fixStrings=array('<p><div>'=>'<div>','</div></p>'=>'</div>','<p><iframe'=>'<iframe','</iframe></p>'=>'</iframe>',"<p>&nbsp;</p>\r\n<div class=\"flex-gallery"=>"<div class=\"flex-gallery","</div>\r\n<p>&nbsp;</p>"=>"</div>\r\n"); //last two for flex-gallery fixes
	foreach($args as $curArg){
		$origArg=$GLOBALS['db__'.$curArg];
		//make sure the first content entry isnt a &nbsp;
		if($origArg && substr($origArg,0,6)=='&nbsp;'){$GLOBALS['db__'.$curArg]=substr($origArg,6);}
		//make sure there is no &nbsp; after the opening <p> tag
		if($origArg && substr($origArg,0,9)=='<p>&nbsp;'){$GLOBALS['db__'.$curArg]='<p>'.substr($origArg,9);}
		//convert all greater-than and less-than to tags (happens on second pass through as well - so do it here! makes pasted-in tags functional)
      if(empty(accessData('HTMLeditorNoTagConvert'))){ //made optional on CavCom 6-10-24
         $GLOBALS['db__'.$curArg]=str_replace('&lt;','<',$GLOBALS['db__'.$curArg]);
         $GLOBALS['db__'.$curArg]=str_replace('&gt;','>',$GLOBALS['db__'.$curArg]);
      }
		//kill all instances of the kill strings
		foreach($killStrings as $curString){$GLOBALS['db__'.$curArg]=str_replace($curString,'',$GLOBALS['db__'.$curArg]);}
		//fix all instances of the fix strings
		foreach($fixStrings as $oldStr => $newStr){$GLOBALS['db__'.$curArg]=str_replace($oldStr,$newStr,$GLOBALS['db__'.$curArg]);}
		//also make sure to indicate that this HTML should be preserved when characters are being encoded/modified upon entry into the database
		$GLOBALS['html__'.$curArg]=1;
	}	
}

//process lists
function dbListProcess($args=array()){
	//arguments array keys = DBcol, delimiter
	$col=$args['DBcol'];
	if(!$delimiter=$args['delimiter']){$delimiter='||';}
	$GLOBALS['db__'.$col]="";if(!$maxCt=$GLOBALS['inputCt__'.$col]){$maxCt=100;}
	#error_log($maxCt);
	//NOTE THAT WE CHECK FOR UP TO 100 INPUTS - this also allows to keep looking in case an item in the middle of the list was removed, leaving a blank input
	for($i=1;$i<=$maxCt;$i++){
		if($GLOBALS[$col.'_'.$i]){
			if($GLOBALS['db__'.$col]!=""){$GLOBALS['db__'.$col].='||';}
			$GLOBALS['db__'.$col].=$GLOBALS[$col.'_'.$i];
		}
	}
}

function dbDatePickerProcess($args=array()){
	$DBcol=$args['DBcol']; $addTime=0;
	//process the date if one is available
	if(!empty($GLOBALS['db__'.$DBcol])){
		//convert the date string to a timestamp
		$GLOBALS['db__'.$DBcol]=strtotime($GLOBALS['db__'.$DBcol]);
		//if specifically requesting date only - not minutes or seconds values, make sure the current value reflects that request
		if($args['dateOnly']){$GLOBALS['db__'.$DBcol]=strtotime(date("m/d/Y",$GLOBALS['db__'.$DBcol]));}
		//if no old value exists, OR the new value does not match the old value, then update the selected date string with today's current hours, minutes & seconds, this helps create a date hierarchy for records having the same date
		//however, IF the date is NOT today, DO NOT include hours, minutes & seconds - future dates should start at the beginning of that day
		//IF A TIME COLUMN ARGUMENT WAS PROVIDED - USE THAT AS THE TIME ON WHATEVER DATE WAS SELECTED
		elseif($args['addTime'] || $args['endOfDay'] || $args['timeCol'] || !$_SESSION['oldValues'][$DBcol] || $_SESSION['oldValues'][$DBcol]!=$GLOBALS['db__'.$DBcol]){
			//setup comparison dates - make sure they both are set to 12AM on their respective days
			$todaysDate=strtotime(date("m/d/Y",time())); $selectedDate=strtotime(date("m/d/Y",$GLOBALS['db__'.$DBcol])); 
			//if a specific addTime value was provided, add it to the initial date value
			if($args['addTime']){$addTime=$args['addTime'];
			//if this date should represent the end of the current day, add a full day of seconds, minus one
			}elseif($args['endOfDay']){$addTime=86399;
			//add user selected time selection if available
			}elseif($args['timeCol'] && $GLOBALS[$args['timeCol'].'_hour'] && $GLOBALS[$args['timeCol'].'_minute'] && $GLOBALS[$args['timeCol'].'_ampm']){
				dbDateProcess(array('DBcol'=>$args['timeCol'],'isInt'=>1)); $selectedTime=$GLOBALS['db__'.$args['timeCol']]; unset($GLOBALS['db__'.$args['timeCol']]); unset($GLOBALS['type__'.$args['timeCol']]);
				$addTime=$selectedTime-strtotime(date("m/d/Y",$selectedTime)); //extract just the seconds value from the selected time - remove the date value
			//add today's hours IF the selected date is TODAY
			}elseif($todaysDate==$selectedDate){$addTime=strtotime(date("m/d/Y H:i:s",time()))-strtotime(date("m/d/Y",time()));}
			//finally, add any additional time if needed (default is zero)
			$GLOBALS['db__'.$DBcol]=$selectedDate+$addTime; 
		}
	}
}

//process date selection for date column
function dbDateProcess($args=array()){
	//arguments array keys = DBcol
	$DBcol=$args['DBcol'];
	//see if a given returned date can be evaluated into a date - if not, set it to empty
	$checkList=array('year','month','day','hour','minute','ampm','noDate');
	//use the checkSlashes to remove any automatic escaping, but dont add new escaping (3rd parameter=0)
	foreach($checkList as $curItem){eval("\$curDate_".$curItem."=checkSlashes(strip_tags(\$GLOBALS['".$DBcol."_".$curItem."']),0,0);");}
	//first, if the 'noDate' variable has value, simply reset this date to 0000-00-00 00:00:00, otherwise look for new values
	if($curDate_noDate){
		$dateComp=($args['isInt']?"0":"0000-00-00 00:00:00");
	}else{
		//if ampm is pm, add 12 to the hour (if it is an AM hour) and vice versa - NOTE, if the value is exactly 12, leave it alone
		if($curDate_ampm=='pm' && intval($curDate_hour) < 12){$curDate_hour=intval($curDate_hour)+12;}
		if($curDate_ampm=='am' && intval($curDate_hour) >= 12){$curDate_hour=intval($curDate_hour)-12;}
		$dateComp=(strlen($curDate_year)==2?'20':'').$curDate_year."-".(strlen($curDate_month)==1?'0':'').$curDate_month."-".(strlen($curDate_day)==1?'0':'').$curDate_day;
		if($curDate_hour&&$curDate_minute){$dateComp.=" ".(strlen($curDate_hour)==1?'0':'').$curDate_hour.":".(strlen($curDate_minute)==1?'0':'').$curDate_minute.":00";}
		#error_log($dateComp);
		//if the strtotime returns -1, then set no start date 
		if(strtotime($dateComp)==-1){$dateComp=($args['isInt']?"0":"0000-00-00 00:00:00");}
	}
	#print $dateComp;exit;
	#error_log($dateComp);
	//now create a global variable with this value
	$GLOBALS['db__'.$DBcol]=$args['isInt']?strtotime($dateComp):$dateComp;
	//if this date should represent the end of the current day, add a full day of seconds, minus one
	if($GLOBALS['db__'.$DBcol] && $args['endOfDay'] && $args['isInt']){$GLOBALS['db__'.$DBcol]+=86399;}
}

//receive an array of file upload arguments to process below
function dbFileProcessSetup($args=array()){
	//if any upload fails, return 0
	if(is_array($args)){
		foreach($args as $curArg){if(!dbFileProcess($curArg)){return 0; break;}}
	}
	//if all uploads complete OK, return 1
	return 1;
}

//process file uploads or selection selection for date column
function dbFileProcess($args=array()){
	//arguments array keys = DBcol,inputName,uploadFolder,createImages
	//determine the inputName (default to DBcol)
	if($args['DBcol']){$inputName=$args['DBcol'];}else{$inputName=$args['inputName'];}
	//make sure a folder is specified, default to curPanel
	if(!$curFolder=$args['uploadFolder']){$curFolder=$GLOBALS['curPanel'];} 
   if($args['noThumbs']){$GLOBALS[$inputName.'__noThumbs']=1;}
	//setup crop select preferences if available
	if($GLOBALS[$inputName.'_cropSelectW']){$GLOBALS['db__'.$inputName.'_cropSelectW']=$GLOBALS[$inputName.'_cropSelectW'];$GLOBALS['type__'.$inputName.'_cropSelectW']='varchar(10) NOT NULL';}
	if($GLOBALS[$inputName.'_cropSelectH']){$GLOBALS['db__'.$inputName.'_cropSelectH']=$GLOBALS[$inputName.'_cropSelectH'];$GLOBALS['type__'.$inputName.'_cropSelectH']='varchar(10) NOT NULL';}
	//set up some variables for use below - different for file folders and databases
	if(strpos($GLOBALS['curPanel'],"_folder__")===0 && $GLOBALS['recordID']){
		//for folder files, remove the recordID variable so that new formats can be uploaded without deletion of the previous 
		//(recordID is not needed further) allow to overwrite the current file if doing a file update, but DO NOT allow overwrite during new file uploads
		if($GLOBALS[$inputName.'__saved']){$args['overwriteOK']=1;}else{$args['overwriteOK']=0;}
		$args['uploadName']=$GLOBALS['recordID'];
		$oldName=$GLOBALS['recordID'];
		$GLOBALS['recordID']=0;
	}elseif(is_numeric($GLOBALS['recordID'])){
		//for database entries, do not allow overwriting and do not automatically use the previous upload name
		$oldName=basename($GLOBALS[$inputName.'__saved']);
	}
	//NEXT see if the user selected to remove this file from this record and NOT replace with something else
	#error_log('prefix='.$inputName.', remove='.$GLOBALS[$inputName.'__remove'].', saved='.$GLOBALS[$inputName.'__saved']);
	if($GLOBALS[$inputName.'__remove'] && $GLOBALS[$inputName.'__saved']){ 
		//only actually delete files when the column begins with myfile or myimg AND there is no other column in this record pointing to this file
		if(strpos($inputName,'myimg')===0||strpos($inputName,'myfile')===0){
			$rmFile=1; $ckColQry=""; $ckCols=$args['checkCols']?$args['checkCols']:array($inputName); 
			foreach($ckCols as $ckCol){
				$ckColQry.=($ckColQry?" OR ":"")."`".$ckCol."`='".$GLOBALS[$inputName.'__saved']."'";
				if($ckCol!=$inputName && $GLOBALS[$ckCol.'__saved']==$GLOBALS[$inputName.'__saved']){$rmFile=0;break;}
			}
			//also make sure no other record in this table is referencing this image
			if($rmFile && processDB('queryRowCt',("SELECT * FROM `".$GLOBALS['curPanel']."` WHERE (".$ckColQry.")"))>1){$rmFile=0;}
			//finally remove the file if needed
			if($rmFile){removeFiles('fileSearch',$GLOBALS[$inputName.'__saved'],$curFolder,1);}
		}
		//remove the DB column reference to this image
		$GLOBALS['db__'.$inputName]="";
		//if this file has a caption, remove that as well
		if($GLOBALS['db__'.$inputName.'_cap']){$GLOBALS['db__'.$inputName.'_cap']="";}
	//if the rename field was filled, rename any matching files in the folders, as well as the current file upload if there is one
	}elseif($GLOBALS[$inputName.'__rename']){
		$args['uploadName']=alphaNumOnly($GLOBALS[$inputName.'__rename'],"\_\-\.",1); #$newName=fixFileChars($newName,0);
		if(strpos($GLOBALS['curPanel'],"_folder__")===0){
			dbChangeFileNames(array('uploadFolder'=>$GLOBALS['tSetupData'][1],'oldName'=>$oldName,'newName'=>$args['uploadName']));
		}elseif(is_numeric($GLOBALS['recordID'])){
			#error_log('newName='.$args['uploadName'].' oldName='.$oldName);
			dbChangeFileNames(array('uploadFolder'=>$curFolder/*$GLOBALS['curPanel']*/,'oldName'=>$oldName,'newName'=>$args['uploadName']));
			//update the DB file column reference to this new name
			$GLOBALS['db__'.$inputName]=dirname($GLOBALS[$inputName.'__saved'])."/".$args['uploadName'].".".removeExt(basename($GLOBALS[$inputName.'__saved']),0,1);
		}
	//next check to see if there is a select list option chosen and it is different from the saved file - this takes priority (if it exists) - it will be EMPTY if uploading a new file
	}elseif($GLOBALS[$inputName.'__select'] && $GLOBALS[$inputName.'__select']!=$GLOBALS[$inputName.'__saved']){
		$GLOBALS['db__'.$inputName]=$GLOBALS[$inputName.'__select'];
		//if any createimages arguments were passed, make sure the selected image also has those additional images created
		#updateAddlImages($inputName,$args);
		//if the upload is a media file, and it is being compressed, the resulting compressed file path will be returned for use in the $newUpload variable
		$compPath=mediaProcessSetup($inputName,$GLOBALS['db__'.$inputName],"",$GLOBALS['curPanel'],$GLOBALS['recordID']); if($compPath){$GLOBALS['db__'.$inputName]=$compPath;}
	//finally, if none of the above took place, check to see if a new image should be uploaded
	}else{ //error_log('upload new file - '.$inputName);
      $uploadArgs=$args;
      $uploadArgs['inputName']=$inputName;
      $uploadArgs['uploadFolder']=$curFolder;
      $uploadArgs['keepName']=!$args['randName']?1:0;
		$uploadReturn=uploadFile($uploadArgs);
      #$uploadReturn=uploadFile(array('keepName'=>$args['randName']?0:1,'uploadName'=>$args['uploadName'],'overwriteOK'=>$args['overwriteOK'],'inputName'=>$inputName,'encryptFile'=>$args['encryptFile'],
		#'uploadFolder'=>$curFolder,'uploadFolderExact'=>$args['uploadFolderExact'],'createImages'=>$args['createImages'],'allowedExt'=>$args['allowedExt'],'useSrcFormat'=>$args['useSrcFormat'],'noEnlarge'=>$args['noEnlarge'],'noColumnClear'=>$args['noColumnClear']));
		//place the return filePath into the db column variable (even if it is empty)
		$GLOBALS['db__'.$inputName]=$uploadReturn[1];
		//pass any messages from the upload back as well
		$GLOBALS['showMsg'].=$uploadReturn[2];
		//if $uploadReturn[1] has a value, but no new file was uploaded, then still make sure additional images are up-to-date
		#if($uploadReturn[0]==0 && $uploadReturn[1]!=""){updateAddlImages($inputName,$args);}
	}
	//if the upload was not neccessary, OR (unsuccessful AND there is an error message), return zero
	if($uploadReturn && $uploadReturn[0]==0 && $uploadReturn[2]){return 0;}else{return 1;}
}

function dbChangeFileNames($args=array()){
	$checkFolders=array('/_uploads/'.$args['uploadFolder'].'/_source/','/_uploads/'.$args['uploadFolder'].'/output/',
	'/_uploads/'.$args['uploadFolder'].'/screen/','/_uploads/'.$args['uploadFolder'].'/thumb/');
	$oldName=basename($args['oldName']);
	$newName=basename($args['newName']);
	//remove any file extensions
	$oldName=removeExt($oldName,1,0);
	$newName=removeExt($newName,1,0);
	//also make sure the new name is safe - replace any bad characters with underscores (ALREADY HANDLED ABOVE)
	#$newName=alphaNumOnly($newName,"\_\-\.",1); #$newName=fixFileChars($newName,0);
	#error_log('newname='.$newName);
	//create an array of all the files in the directory were checking
	foreach($checkFolders as $curFolder){
		$checkDir=$_SERVER['DOCUMENT_ROOT'].$curFolder;
		//first make sure the directory we're looking for exist 
		if(is_dir($checkDir)){
			//create an array of all the files in the directory were checking
			$dirFiles=fileArray($checkDir,0);
			foreach($dirFiles as $curFile){
				//separate the current filename and extension
				$curBits=removeExt($curFile,1,1);
				//if a name match was found, rename the file
				if($curBits[0]==$oldName){rename($checkDir.$curBits[0].".".$curBits[1],$checkDir.$newName.".".$curBits[1]);}
			}
		}
	}
}

function dbSelectProcess($args=array()){
	if($args['inputName']){$inputName=$args['inputName'];}else{$inputName=$args['DBcol'];}
	//if noneIsEmpty was sent, and the current value is none, then set the variable to an empty string
	if($args['noneIsEmpty'] && $GLOBALS['db__'.$inputName]=='none'){$GLOBALS['db__'.$inputName]="";}
	//now, if the 'new__'.DBcol is NOT empty, and addNew is selected, use the new value - otherwise use the current value from the select list (which will happen by default)
	#elseif($GLOBALS['db__'.$inputName]=='addNew' && $GLOBALS['new__'.$inputName]){$GLOBALS['db__'.$inputName]=$GLOBALS['new__'.$inputName];}
	elseif($GLOBALS['db__'.$inputName]=='addNew'){$GLOBALS['db__'.$inputName]=$GLOBALS['new__'.$inputName];}
}

function dbActionSelectProcess($args=array()){
	global $curPanel, $recordID;
	//setup input name and reset the db input value for this field
	$inputName=$args['inputName']?$args['inputName']:$args['DBcol']; $GLOBALS['db__'.$inputName]="";
	//first check to see if any action category was selected AND if any data for that category was entered or selected (unless an html editor was selected, in which case there doesnt have to be any data)
	if(($GLOBALS[$inputName."_select"] && $GLOBALS[$inputName."_".$GLOBALS[$inputName."_select"]]) || $GLOBALS[$inputName."_select"]=='html'){
		//if data was found, update the global value for this input - if its an html page, store only the html tag and the curPanel value here - the data will be stored in a separate row
		$GLOBALS['db__'.$inputName]=$GLOBALS[$inputName."_select"]."|".($GLOBALS[$inputName."_select"]=='html'?$curPanel:$GLOBALS[$inputName."_".$GLOBALS[$inputName."_select"]]);
		if($GLOBALS[$inputName."_select"]=='weblink'){$GLOBALS['html__'.$inputName]=1;} //7-26-22 - dont HTML encode a URL string - preserve exactly as-is
		//if this was an HTML text area, also process HTML - placing it into the Content column
	 	if($GLOBALS[$inputName."_select"]=='html'){
			$GLOBALS['db__'.$inputName.'Content']=$GLOBALS[$inputName."_".$GLOBALS[$inputName."_select"]];
			dbHTMLprocess(array($inputName."Content"));
			//process overlay option checkbox if available
			if($GLOBALS['type__overlay']){dbCheckboxProcess(array('overlay'));}
			if($GLOBALS['type__overlayTop']){dbCheckboxProcess(array('overlayTop'));}
			//preserve all content tags if requested
			if($args['noStripTags']==1){$GLOBALS['noStripTags__'.$inputName."Content"]=1;}
			//run more processing for existing html action records
			if($recordID){
				$ckRes=processDB('query',"SELECT `".$inputName."`,`".$inputName."Content` FROM `".$curPanel."` WHERE `id`='".$recordID."' LIMIT 1");
				$ckRow=processDB('assoc',$ckRes);
				//if there was any previous content in the action content field, move it to the revert field
				if($ckRow[$inputName."Content"]){
					$GLOBALS['db__'.$inputName."Revert"]=$ckRow[$inputName."Content"];
					$GLOBALS['html__'.$inputName."Revert"]=1;
					//preserve all content tags if requested
					if($args['noStripTags']==1){$GLOBALS['noStripTags__'.$inputName."Revert"]=1;}
				}
				//if this was previously tagged as a mixed action - and is now an html action, switch back to labeling it a mixed action - THIS is a special tag for pages that have a mix of custom and DB content
				if(strpos($ckRow[$inputName],'mixed')===0){$GLOBALS['db__'.$inputName]=str_replace('html|','mixed|',$GLOBALS['db__'.$inputName]);}
			}
		}
	}
	//process password access for this record - only if access passwords exist for this record, and then only allow for content pages
	if($GLOBALS['type__pswdAccess']){
	 	if($GLOBALS[$inputName.'_select']=='html' && $GLOBALS['db__pswdAccess']){ 
			$GLOBALS['db__pswdAccess']=encryptData(accessData('encstr'),$GLOBALS['db__pswdAccess'],1);
		}else{
			$GLOBALS['db__pswdAccess']=""; //if the above requirements are not met, make sure there is no password saved for this page
		}
	}
}









?>