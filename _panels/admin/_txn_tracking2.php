<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */
/* THIS CONTROL PANEL WILL DISPLAY TRANSACTION DATA RECORDED IN THE _txn_tracking2.php SCRIPT - adapted from _estore_txn_updates.php */

/* added for Hudson BLC - 1/31/22 */

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
#set a global variable that indicates this record is never fully deleted, just marked as deleted
$GLOBALS['markDeleted']=1;
//setup master password if available for use below
#$maPswd=$_SESSION['maPswd'] && ($_SERVER['HTTPS'] || !accessData('liveServer'))?decryptData(accessData('encstr'),$_SESSION['maPswd']):'';
#$oTitle='Update Requests'; #accessData('eDonationsActive') && !accessData('estoreActive')?'Donation':'Order';

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $showRows, $result;
	global $maPswd, $oTitle, $uData;
	switch($getData){
	
	/*case 'update':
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
	break;*/
	
	
	case 'title':
		/*$returnData.=tableStatsDisplay(array('processPending'=>1,'notDeleted'=>1,'noPmtStatus'=>1,'dispTitle'=>'Update Requests'));
		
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
		}</script>';*/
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
		#if(accessData('txnUserAccts')){$returnData[]=array('title'=>'Acct ID','type'=>'dbField','column'=>'acctID','exact'=>1);}
		//$returnData[]=array('title'=>$oTitle.' ID','type'=>'dbField','column'=>'orderID','exact'=>1);
		$returnData[]=array('title'=>'Txn ID','type'=>'dbField','column'=>'txnID','exact'=>1);
		#$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'firstName');
		$returnData[]=array('title'=>'Name','type'=>'dbField','column'=>'name');
		$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
		#$returnData[]=array('title'=>'Submit Dates','type'=>'dbDateSpan','column'=>'submitDate','isInt'=>1);
		$returnData[]=array('title'=>'Process Dates','type'=>'dbDateSpan','column'=>'processDate','isInt'=>1);
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>'1','emailOnlyOpt'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		$filterString.=(@$filterString?" AND ":" WHERE ")."`pmtStatus`='complete' ";
	break;
	
	
	case 'defSortBy':
		$returnData="processDate";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerList=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Date'=>'processDate','Amount'=>'amt','Designation'=>0,'Name/Email'=>'name','Notes'=>0,'Transaction ID'=>0);
		#$headerList['Submit<br />Date']='submitDate';
		#$headerList[$oTitle.'&nbsp;ID']=0;
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
	
		$returnData.=cellDisplay(array('data'=>date("n/j/y\\<\\b\\r \\/\\>g:ia",$row["processDate"]),'nobr'=>1));
		
		$returnData.=cellDisplay(array('data'=>'$'.$row['amt'],'showNone'=>1,'useGray'=>0,'nobr'=>1,'align'=>'right','class'=>'bodySmallBold'));

		$returnData.=cellDisplay(array('data'=>$row['designation'],'showNone'=>1,'useGray'=>1,'nobr'=>0,'style'=>'max-width:300px;','align'=>'left'));

		$nmEm=$row['name'].' '.($row["eAdd"]?('<div style="padding-top:3px;"><a class="bodySmallHot" href="mailto:'.decryptData(accessData('encstr'),$row["eAdd"]).'">'.decryptData(accessData('encstr'),$row["eAdd"]).'</a></div>'):'');
		$returnData.=cellDisplay(array('data'=>$nmEm,'showNone'=>1,'useGray'=>1,'nobr'=>0/*,'align'=>'left'*/));
		#$returnData.=cellDisplay(array('data'=>decryptData(accessData('encstr'),$row["eAdd"]),'showNone'=>1,'useGray'=>1,'nobr'=>0,'isLink'=>1/*,'align'=>'left'*/));

		$returnData.=cellDisplay(array('data'=>$row['notes'],'showNone'=>1,'useGray'=>1,'nobr'=>0,'style'=>'max-width:300px;','align'=>'left'));

		$returnData.=cellDisplay(array('data'=>ucwords($row['txnGateway']).'<div style="margin-top:3px;padding-top:3px;border-top:1px solid #ccc;">'.$row['txnID'],'showNone'=>1,'useGray'=>1,'nobr'=>0));
					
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