<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */
/* THIS CONTROL PANEL WILL HOUSE OFFFSITE ACCOUNT PAYMENT AND RECURRING PAYMENT UPDATE REQUESTS, MADE AFTER INITIAL ORDERS OR DONATIONS */

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
#set a global variable that indicates this record is never fully deleted, just marked as deleted
$GLOBALS['markDeleted']=1;
//setup master password if available for use below
$maPswd=$_SESSION['maPswd'] && ($_SERVER['HTTPS'] || !accessData('liveServer'))?decryptData(accessData('encstr'),$_SESSION['maPswd']):'';
$oTitle='Update Requests'; #accessData('eDonationsActive') && !accessData('estoreActive')?'Donation':'Order';

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $showRows, $result;
	global $maPswd, $oTitle, $uData;
	switch($getData){
	
	case 'update':
		//process payment on the current transaction if requested
		if($rID=strip_tags($_REQUEST['processUpdate'])){
			//if the current update involves account or credit card numbers, remove them during update
			$uRes1=processDB('query',"SELECT `update` FROM `".$curPanel."` WHERE `id`='".$rID."' LIMIT 1");
			$uRow=processDB('assoc',$uRes1);
			if(strpos($uRow['update'],"Credit Card Update")!==false){
				$uRow['update']=serialize(array("Credit Card Update|title"=>"","Update Processed"=>date("n/j/y",time())));
			}elseif(strpos($uRow['update'],"Checking/Savings Update")!==false||strpos($uRow['update'],"Chequing/Savings Update")!==false){
				$uRow['update']=serialize(array("Checking/Savings Update|title"=>"","Update Processed"=>date("n/j/y",time())));
			}
			$uRes=processDB('query',"UPDATE `".$curPanel."` SET `processDate`='".time()."', `update`='".escapeString($uRow['update'])."' WHERE `id`='".$rID."' LIMIT 1");
			//if we didnt get kicked out by this point, the charge was a success
			$GLOBALS['txnProcessMsg']='<div class="bodyBold'.(!$uRes?'Red':'Green').'" style="padding-top:3px;">'.(!$uRes?'** Unable to mark as processed **':'** Update marked as processed **').'</div>';
		}
	break;
	
	
	case 'title':
		$returnData.=tableStatsDisplay(array('processPending'=>1,'notDeleted'=>1,'noPmtStatus'=>1,'dispTitle'=>'Update Requests'));
		
		$returnData.='<input type="hidden" name="updateRecords" id="updateRecords" value="0" />';
		$returnData.='<input type="hidden" name="editPanel" id="editPanel" value="'.urlencode($curPanel).'" />';
		
		$returnData.='<input type="hidden" name="processUpdate" id="processUpdate" value="" />';
		if(@$GLOBALS['txnProcessMsg']){$returnData.=$GLOBALS['txnProcessMsg'];}
		
		$returnData.='<input type="hidden" name="sendReceiptEmail" id="sendReceiptEmail" value="" />';
		if(@$GLOBALS['emailSentMsg']){$returnData.='<br /><span class="bodyBold" style="color:#FF0000;line-height:16px;">* '.$GLOBALS['emailSentMsg'].' *</span>';}
		
		$returnData.='<script type="text/javascript">
		function inlineUpdateProcess(pID){
			//if(confirm("Please confirm that you want to process this update.")){
				$("#updateProcessBtn"+pID).html(\'<span style=\\\'color:#444;\\\'>processing</span>\');
				$("#processUpdate").val(pID);
				$("#updateRecords").val(1);
				document.tableForm.submit();
			//}
		}</script>';
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run if this record is being deleted
		#global $result;
		//reset the internal DB pointer to the first row
		#@processDB('seek',$result,0);
		#while(@$row=processDB('assoc',$result)){}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect, xlsOutput
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		if(accessData('txnUserAccts')){$returnData[]=array('title'=>'Acct ID','type'=>'dbField','column'=>'acctID','exact'=>1);}
		//$returnData[]=array('title'=>$oTitle.' ID','type'=>'dbField','column'=>'orderID','exact'=>1);
		//$returnData[]=array('title'=>'Txn ID','type'=>'dbField','column'=>'txnID','exact'=>1);
		#$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'firstName');
		$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'acctID','filterName'=>'acctID2','checkTable'=>'_usracts','checkCol'=>'id','dispCol'=>'firstName','assoc'=>0);
		$returnData[]=array('title'=>'Last Name','type'=>'dbField','column'=>'acctID','filterName'=>'acctID3','checkTable'=>'_usracts','checkCol'=>'id','dispCol'=>'lastName','assoc'=>0);
		$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'acctID','filterName'=>'acctID4','checkTable'=>'_usracts','checkCol'=>'id','dispCol'=>'eAdd','assoc'=>0,'encryptKey'=>accessData('encstr'));
		#$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
		$returnData[]=array('title'=>'Submit Dates','type'=>'dbDateSpan','column'=>'submitDate','isInt'=>1);
		$returnData[]=array('title'=>'Process Dates','type'=>'dbDateSpan','column'=>'processDate','isInt'=>1);
		#$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>'1','emailOnlyOpt'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		$filterString.=(@$filterString?" AND ":" WHERE ")."`deleted`!='1' ";
	break;
	
	
	case 'defSortBy':
		$returnData="submitDate";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		#error_log('here, rows: '.processDB('rowCt',$result));
		@processDB('seek',$result,0); $uData=array(); $acctIDs=array();
		while($uRow=processDB('assoc',$result)){$acctIDs[]=$uRow['acctID'];}
		@processDB('seek',$result,0);
		if(count($acctIDs)>0){
					#error_log("SELECT `id`,`firstName`,`lastName`,`eAdd`,`gatewayUID` FROM `_usracts` WHERE `id` IN (".implode(',',$acctIDs).")");
			$uRes=processDB('query',"SELECT `id`,`firstName`,`lastName`,`eAdd`,`gatewayUID` FROM `_usracts` WHERE `id` IN (".implode(',',$acctIDs).")");
			while($uRow=processDB('assoc',$uRes)){$uData['_'.$uRow['id']]=$uRow;}
		}
		//headerList=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		$headerList['Submit<br />Date']='submitDate';
		#$headerList[$oTitle.'&nbsp;ID']=0;
		$headerList['Acct ID<div style="padding-top:3px;font-size:9px;color:#585858;">Gateway ID</div>']=0;
		$headerList['Acct Name/Email']=0;
		$headerList['Update Request']=0;
		$headerList['Update<br />Status']=0;
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
	
		$returnData.=cellDisplay(array('data'=>date("n/j/y",$row["submitDate"]),'nobr'=>1));
		
		#$returnData.=cellDisplay(array('data'=>$row["orderID"].($row['txnID']?'<div style="padding-top:3px;font-size:9px;color:#585858;">txn: '.$row["txnID"].'</div>':'')/*,'class'=>"bodySmallBold"*/));
		
		## user and account data ##
		$returnData.=cellDisplay(array('data'=>$row['acctID'].
		($uData['_'.$row['acctID']]['gatewayUID']?'<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;font-size:9px;color:#585858;">'.$uData['_'.$row['acctID']]['gatewayUID'].'</div>':''),'showNone'=>1,'useGray'=>1));
		
		if($uData['_'.$row['acctID']]){
			$nmEm='<strong>'.$uData['_'.$row['acctID']]['firstName'].' '.$uData['_'.$row['acctID']]['lastName'].'</strong>'.
			'<div><a class="bodySmallHot" href="mailto:'.decryptData(accessData('encstr'),$uData['_'.$row['acctID']]["eAdd"]).'">'.decryptData(accessData('encstr'),$uData['_'.$row['acctID']]["eAdd"]).'</a></div>';
		}else{$nmEm="";}
		$returnData.=cellDisplay(array('data'=>$nmEm,'showNone'=>1,'useGray'=>0,'nobr'=>1,'align'=>'left'));
			
		## update request details ##
		$updateStr="";
		if($row['update']){
			//unpack and display payment details if available
			$update=unserialize($row['update'],['allowed_classes'=>false]);
			$maPswd=$_SESSION['maPswd']?decryptData(accessData('encstr'),$_SESSION['maPswd']):'';
			foreach($update as $k=>$v){
				$k=explode('|',$k);
				$updateStr.='<div'.($updateStr?' style="padding-top:2px;"':'').'><span class="bodySmallBold'.($k[1]=='title'?'Blue':'').'">'.$k[0].'</span>';
				if($v){$updateStr.=": ";
					if($k[1]=='enc'){$decoded=$maPswd?sslDecode($v,$maPswd):'';} 
					$updateStr.='<span class="bodySmall'.($k[1]!='enc'||$decoded?'Green':'Warning').'">'.($k[1]!='enc'?$v:($decoded?$decoded:'No Access')).'</span>';
				}
				$updateStr.='</div>';
			}
		}
		$returnData.=cellDisplay(array('data'=>$updateStr,'nobr'=>1,'showNone'=>1,'align'=>'left'));
		
		## process status ##
		if($row['processDate']){
			$processStatus='Processed<br />'.date("n/j/y",$row['processDate']);
		}else{
			$processStatus='<div class="cssBtnTall" style="padding:3px 4px 4px 4px;margin-top:7px;"><!--<img src="/_images/shared/icon_edit_norm.gif" border="0" alt="" />&nbsp;--><a 
			class="cssBtnHot" href="javascript:void(0);" onclick="inlineUpdateProcess('.$row['id'].');" id="updateProcessBtn'.$row['id'].'">Mark As<br />Processed</a></div>';
			
		}
		$processClass=$row['processDate']?'bodySmallGreen':'bodySmallWarning';
		$returnData.=cellDisplay(array('data'=>$processStatus,'class'=>$processClass,'showNone'=>1,'style'=>('background:#'.($processClass=="bodySmallWarning"?'ebc1c1':'d8edc8').';')));
		
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup(1,1,1);
	}
}


?>