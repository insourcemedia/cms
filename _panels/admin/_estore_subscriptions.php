<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

if(!empty($_GET['renewalRetry']) && !empty($_GET['acctID']) && intval($_GET['acctID'])>0){
   require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
   subscriptionAutoTxns(intval($_GET['acctID']),1,1);
   print 'reload'; exit;
}

$reorderFreq=pmtFreqTitles();
$renewalFreq=array('Monthly_'=>'Monthly'); if($_SESSION['masterPrefs']['memCostAnnual']){$renewalFreq['Annual_']='Annual';}

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $customProcess, $reorderFreq, $renewalFreq;
	global $showCountry, $singleAddress;
	switch($getData){
	
	case 'input':
		ob_start();
		
		#print dbOrderAndCatsSetup();
      $actRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$row['acctID']."'LIMIT 1");
      print dbDisplayOnlySetup(array('title'=>'Account', 'DBcol'=>'na','class'=>'bodySmallBlue','defText'=>$actRow['firstName'].' '.$actRow['lastName'].' (ID: '.$actRow['id'].')'));

      $row['pmtFreq']=$row['pmtFreq'].'_';
      if($row['pmtType']=='reorder'){
		   print dbSelectSetup(array('title'=>'Frequency','DBcol'=>'pmtFreq','selectList'=>$reorderFreq,'sort'=>0,'allowNew'=>0));
      }else{
         print dbSelectSetup(array('title'=>'Frequency','DBcol'=>'pmtFreq','selectList'=>$renewalFreq,'sort'=>0,'allowNew'=>0));
      }

      $item=unserialize($row['item'],['allowed_classes'=>false]);
      $itmTxt.='<div style="display:block;font-weight:bold;">'.$item['title'].($item['qty']>1?' &bull; <span class="bodySmallBlue" style="font-weight:bold;"> Qty: '.$item['qty'].'</span>':'').'</div>';
      
      print dbDisplayOnlySetup(array('title'=>'Item', 'DBcol'=>'na2','defText'=>$itmTxt));
      print dbDisplayOnlySetup(array('title'=>'Start Date', 'DBcol'=>'na3','defText'=>'<div class="bodySmallGreen" style="font-weight:bold;font-size:11px;">'.date("n/j/Y",$row["startDate"]).'</div>'));

      print dbDatePickerSetup(array('title'=>'Next Date','note'=>'','DBcol'=>'nextDate','validate'=>0,'hideReset'=>0,'showDef'=>0));
		print dbDatePickerSetup(array('title'=>'End Date','note'=>'','DBcol'=>'endDate','validate'=>0,'hideReset'=>0,'showDef'=>0));
		
      #print dbFieldSetup(array('title'=>'Phone','DBcol'=>'phone','width'=>125));
		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
			
		#print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
	 	#dbCheckboxProcess(array('approved'));
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		#dbSelectProcess(array('DBcol'=>'category'));
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		
		//process the date variables
		dbDatePickerProcess(array('DBcol'=>'nextDate','timeCol'=>''));
		dbDatePickerProcess(array('DBcol'=>'endDate','timeCol'=>''));

      //process frequency selection
      $GLOBALS['db__pmtFreq']=substr($GLOBALS['db__pmtFreq'],0,-1);
      
      /* DO THIS IN USER ACCOUNT - ASSUME MANUAL DATE UPDATES HERE
      //adjust next date based on changes to pmtFreq - ONLY for items with integer based pmtFreq
      $newFreq=$GLOBALS['db__pmtFreq'];
      $oldFreq=substr($_SESSION['oldValues']['pmtFreq'],0,-1);
      if(intval($newFreq)>0 && intval($oldFreq)>0 && $newFreq!=$oldFreq){ #error_log('oldFreq: '.$oldFreq.',newFreq: '.$newFreq);
         $nextDate=intval($GLOBALS['db__nextDate']);
         $freqChange=intval($newFreq)-intval($oldFreq); #error_log(($freqChange<0?'-':'+').abs($freqChange).' days');
         $newDate=strtotime(($freqChange<0?'-':'+').abs($freqChange).' days',$nextDate);
         #$newDate=$nextDate+$freqChange;  error_log('freqChange: '.$freqChange.', newDate: '.date('n/j/y',$newDate).', nextDate: '.'newDate: '.date('n/j/y',$nextDate));
         if($newDate>time()){$GLOBALS['db__nextDate']=$newDate;} //only adjust nextDate if the new date is in the future
      }*/
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_thumb','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>1,'uploadFolder'=>'file_thumbs');
		#$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>array('PDF','DOC','RTF','TXT','PUB'),'overwriteOK'=>1);
		#$uploadList[]=array('DBcol'=>'myimg_1','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
		#if($showThumbnails){$uploadList[]=array('DBcol'=>'myimg_thumb','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		#$processOK=dbFileProcessSetup($uploadList);
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		#dispOrderProcess();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	/*//HTML editor options
	case 'HTMLeditorH': return 350; break;
	case 'HTMLeditorW': return 590; break;
	case 'HTMLeditorCSS': return "/_css/input.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,|,link,unlink"; break;
	case 'HTMLeditorBtns2':return "cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	case 'HTMLeditorBtns3':return ""; break;
	case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;
	*/
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $customProcess;
	global $showCountry, $singleAddress;
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
      ob_start(); ?>
      <script>
         var retryLoading=0;
         function retryRenewal(actID,recID){
            if(retryLoading==1){alert('A renewal retry is currently in progress');return;}
            retryLoading=1; $("#retryBtn"+recID).addClass('cssBtnLoading');//return;
            $.get("/_panels/admin/_estore_subscriptions.php",{renewalRetry:1,acctID:actID},function(){alert('Renewal retry complete');retryLoading=0;location.reload();});
         }
      </script>
      <?php $returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('myimg_1'=>$curPanel/*,'libimg_thumb'=>'file_thumbs'*/);
		#removeReorderProcess(array(),1);
		#removeReorderProcess($delCols,0);
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Subscription ID','type'=>'dbField','column'=>'id','exact'=>1);
		$returnData[]=array('title'=>'Account ID','type'=>'dbField','column'=>'acctID','exact'=>1);
		$returnData[]=array('title'=>'Order ID','type'=>'dbField','column'=>'orderID','exact'=>1);

		#$returnData[]=array('title'=>'Subscription Title','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Subscription Title','type'=>'dbSelect','column'=>'title');
		$returnData[]=array('title'=>'Fail Message','type'=>'dbSelect','column'=>'failMsg');

		$returnData[]=array('title'=>'Start Date','type'=>'dbDateSpan','column'=>'startDate','isInt'=>1);
		$returnData[]=array('title'=>'Next Date','type'=>'dbDateSpan','column'=>'nextDate','isInt'=>1);
		$returnData[]=array('title'=>'End Date','type'=>'dbDateSpan','column'=>'endDate','isInt'=>1);
		$returnData[]=array('title'=>'Fail Date','type'=>'dbDateSpan','column'=>'failDate','isInt'=>1);

		$returnData[]=array('title'=>'No End Date','type'=>'dbSelect','column'=>'endDate','boolean'=>1,'customFilter'=>'noEndDateCk');
		$returnData[]=array('title'=>'No Fail Date','type'=>'dbSelect','column'=>'failDate','boolean'=>1,'customFilter'=>'noFailDateCk');
		$returnData[]=array('title'=>'Active','type'=>'dbSelect','column'=>'active','boolean'=>1,'customFilter'=>'activeFilterCheck');
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}

		#$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>0,'emailOnlyOpt'=>0);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;

   case 'noEndDateCk': #error_log('got here!');
      return "`endDate`='0'";
   break;

   case 'noFailDateCk': #error_log('got here!');
      return "`failDate`='0'";
   break;

   case 'activeFilterCheck': #error_log('got here!');
      #return "(`endDate`='0' OR `endDate`>'".time()."')";
      return "(`nextDate`>'".time()."') AND (`endDate`='0' OR `endDate`>'".time()."')";
   break;
	
	
	case 'defSortBy':
		$returnData="id";
		#$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array(/*'ID'=>'',*/'Order ID'=>'','Account'=>'',/*'Title'=>'',*/'Subscription Item'=>'','Reorder<br />Frequency'=>'','Fail<br />Msg'=>0,'Start<br />Date'=>'startDate','Next<br />Date'=>'nextDate','End<br />Date'=>'endDate','Fail<br />Date'=>'failDate');
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		#$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
      
      #$returnData.=cellDisplay(array('data'=>$row['id'],'align'=>'center'));
      $returnData.=cellDisplay(array('data'=>$row['orderID'].'<div class="bodySmallLiteGray">Sub ID: '.$row['id'].'</div>','align'=>'center'));
		
      $actRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$row['acctID']."'LIMIT 1");

      $acctLink='/_libs/panel_setup.php?accessArea=adminPanels&newPanel=_usracts&curPage=1&newFilters=1&filterShowRows=1000&filter__id='.$row['acctID'].'&updateTopNav=1';
      $actTxt=$actRow["firstName"].' '.$actRow['lastName'].'<div class="bodySmallLiteGray"><div style="display:inline-block;" class="divDivider">Acct&nbsp;ID:&nbsp;'.$row['acctID'].
      '</div></div><div style="padding-top:4px;"><a class="bodySmallHot" href="'.$acctLink.'" style="text-decoration:none;font-weight:normal;">Show Account</a></div>';
		$returnData.=cellDisplay(array('data'=>$actTxt/*,'class'=>'bodySmallBold'*/,'showNone'=>1,'useGray'=>0));

      $item=unserialize($row['item'],['allowed_classes'=>false]);
      $itmTxt.='<div>'.$item['title'].($item['qty']>1?' <span class="bodySmallBlue" style="font-weight:bold;">&bull; Qty: '.$item['qty'].'</span>':'').
      (!$row['endDate']&&$row['trialEndDate']&&$row['trialEndDate']>=time()/*&&$row['trialEndDate']>=$row['nextDate']*/?'<div class="bodySmallBlue" style="padding-top:3px;font-weight:bold;">&bull; Free Trial Period &bull;</div>':'').'</div>';
      $returnData.=cellDisplay(array('data'=>$itmTxt,'showNone'=>1,'align'=>'left','style'=>'max-width:250px;','collapsableMenu'=>0));
		
      $freqTitle=pmtFreqTitles($row);
      if(!empty($row['failDate'])){$freqTitle.='<div class="bodySmallRed divDivider">Txn Failed: '.date("n/j/y",$row['failDate']).'</div>';}
      if(empty($row['endDate']) && $row['nextDate']<time()){
         if(empty($row['failDate'])){$freqTitle.='<div class="bodySmallRed divDivider">Txn Overdue</div>';}
         if(/*empty($row['failDate']) && */!empty($_SESSION['sitePanels']['_estore_subscriptions']['allowRenewalRetry'])){
            $freqTitle.='<div style="padding:7px 0 2px 0;"><a href="javascript:void(0);" onclick="retryRenewal('.$row['acctID'].','.$row['id'].');" class="cssBtn" id="retryBtn'.$row['id'].'">Retry Renewal</a></div>';
         }
      }
      $returnData.=cellDisplay(array('data'=>$freqTitle,'showNone'=>1,'useGray'=>0));

      $returnData.=cellDisplay(array('data'=>$row['failMsg']??'--','showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));
		
      $returnData.=cellDisplay(array('data'=>!$row["startDate"]?'':date("n/j/y",$row["startDate"]),'showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>!$row["nextDate"]?'':date("n/j/y",$row["nextDate"]),'showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>!$row["endDate"]?'':date("n/j/y",$row["endDate"]),'showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>!$row["failDate"]?'':date("n/j/y",$row["failDate"]),'showNone'=>1,'useGray'=>1,'class'=>'bodySmallRed'));
      
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		#$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup(0,1,1);
	}
}


?>