<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $customProcess;
	switch($getData){
	
	case 'input':
		ob_start();
      #print dbSelectSetup(array('title'=>'Reward Week', 'DBcol'=>'week', 'selectList'=>'numList', 'minVal'=>1, 'maxVal'=>104,'notePostInput'=>'(weeks after subscription start)'));
      print dbFieldSetup(array('title'=>'Reward Week','DBcol'=>'week','width'=>40,'validate'=>1,'isInt'=>1));
      
      #print dbFieldSetup(array('title'=>'Reward Title','note'=>'admin use only','DBcol'=>'title','width'=>400,'validate'=>1));
      
      $pOpts=array();
      $iRes=processDB('query',"SELECT `itemNum`,`title`,`id`,`invType`,`invArray`,`inventory` FROM `_estore_items` WHERE `approved`='1' ORDER BY `title` ASC");
      while($iRow=processDB('assoc',$iRes)){
         //break out all item options as well
         if($iRow['invType']=='multiple' && $iRow['invArray']){
            $itemOpts=unserialize($iRow['invArray'],['allowed_classes'=>false]);
            foreach($itemOpts as $t=>$i){$pOpts['_'.$iRow['id'].'|'.$t]=($_SESSION['masterPrefs']['itemNums']?($i['itemNum']?$i['itemNum']:$iRow['itemNum']).' - ':'').$iRow['title'].($t?' : '.$t:'');}
         }else{
            $pOpts['_'.$iRow['id'].'|']=($_SESSION['masterPrefs']['itemNums']?$iRow['itemNum'].' - ':'').$iRow['title'];
         }
      }
      print dbSelectSetup(array('title'=>'Reward Product','note'=>'','DBcol'=>'product','selectList'=>$pOpts,'selectOneDef'=>1,'validate'=>1,'width'=>410));

      print dbTextAreaSetup(array('title'=>'Note for Recipient','note'=>'note will be included <br />on ship packing slip','DBcol'=>'note','width'=>400,'rows'=>10));

		#print dbFieldSetup(array('title'=>'Reward Week','note'=>'','DBcol'=>'week','width'=>50,'isInt'=>1));
      
      #print dbSelectSetup(array('title'=>'Offer Free Item','note'=>'auto added to cart','DBcol'=>'freeItems','selectList'=>'otherDBcol','selectOneDef'=>1,'selectOneDefTitle'=>'No Item Selected',
      #'otherDB'=>'_estore_items','otherDBcol'=>'id','otherDBdisp'=>'title','orderBy'=>'title','orderDir'=>'ASC','tdStyle'=>$_SESSION['masterPrefs']['promosAltValue']?'padding-top:17px;':'','trClass'=>'tr_standard_automatic_multicode'));
      #$_SESSION['estoreAssocShowOrder']=1; 
      #$estoreAssocTitle="Reward Products"; $estoreAssocNote="all selections will be sent"; $estoreAssocNoAction=1; #$estoreAssocClass='tr_standard_automatic_multicode_storewide';
		#require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_associate_items.php"); 

		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
			
		print dbCheckBoxSetup(array('title'=>'Active','DBcol'=>'approved','checked'=>1));
		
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
	 	dbCheckboxProcess(array('approved'));
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		#dbSelectProcess(array('DBcol'=>'category'));
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}

			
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
	global $row, $curPanel, $filterString, $customProcess, $showRows;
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

   case 'rewardRecipients':
      if($uVal=trim($_REQUEST['filter__recipient'])){
         $ret="";
         $uRes=processDB('query',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".escapeString(encryptData(accessData('encstr'),strtolower($uVal),1))."' OR `firstName` LIKE '%".escapeString($uVal)."%' OR `lastName` LIKE '%".escapeString($uVal)."%' ORDER BY `lastName` DESC");
         while($uRow=processDB('assoc',$uRes)){
            $ret.=($ret?' OR ':'')."(`used`='".$uRow['id']."' OR `used` LIKE '".$uRow['id'].",%' OR `used` LIKE '%,".$uRow['id'].",%' OR `used` LIKE '%,".$uRow['id']."')";
         }
         return $ret?$ret:"(`used`='100000000000')";
      }
   break;
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		#$returnData[]=array('title'=>'Reward Title','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Reward Week','type'=>'dbSelect','column'=>'week');

      $prodList=array();
      $rwRes=processDB('query',"SELECT `product` FROM `_estore_sub_rewards`");
      while($rwRow=processDB('assoc',$rwRes)){
         $prID=explode('|',$rwRow['product']); 
         $pdRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".intval(substr($prID[0],1))."' LIMIT 1");
         $prodList[$rwRow['product']]=$pdRow['title'].($prID[1]?' : '.$prID[1]:'');
      }
      $returnData[]=array('title'=>'Reward Product','type'=>'dbSelect','selectList'=>$prodList,'column'=>'product');

		$returnData[]=array('title'=>'Reward Recipient','type'=>'dbField','column'=>'recipient','customFilter'=>'rewardRecipients'); #customFilterPost
      $returnData[]=array('title'=>'Reward Active','type'=>'dbSelect','column'=>'approved','boolean'=>1);

      /*
      $uIDs=array();$usrs=array();
      $pRes=processDB('query',"SELECT `used` FROM `_estore_subscriber_rewards` WHERE `used`!=''");
      while($pRow=processDB('assoc',$pRes)){$uIDs=array_merge($uIDs,implode(',',$pRow['used']));}
      $uIDs=array_unique($uIDs);
      $pRes=processDB('query',"SELECT `id`,`firstName`,`lastName`,`eAdd` FROM `_usracts` WHERE `id` IN (".implode(',',$uIDs).")");
      while($pRow=processDB('assoc',$pRes)){$usrs[$uRow['id'].' ']=$uRow['firstName'].' '.$uRow['lastName'].' - '.decryptData(accessData('encstr'),$uRow['eAdd']);}
      $returnData[]=array('title'=>'Subscriber','type'=>'dbSelect','selectList'=>$usrs);
      */
		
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
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1,'emailOnlyOpt'=>0);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		$showRows=24;
	break;

   #case 'activeFilterCheck': #error_log('got here!');
   #   #return "(`endDate`='0' OR `endDate`>'".time()."')";
   #   return "(`nextDate`>'".time()."') AND (`endDate`='0' OR `endDate`>'".time()."')";
   #break;
	
	
	case 'defSortBy':
		$returnData="week";
		#$returnData="dispOrder";
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Week'=>'','Product'=>'','Note'=>'','Used&nbsp;Ct'=>'','Used&nbsp;By'=>'','Active'=>'');
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		#$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
   $returnData.=cellDisplay(array('data'=>$row['week'],'align'=>'center'/*,'class'=>'bodySmallBold'*/));
      #$returnData.=cellDisplay(array('data'=>$row['title'],'align'=>'center'));

      $prod=explode('|',$row['product']);
		$pRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".intval(substr($prod[0],1))."' LIMIT 1");
      $pTitle=$pRow['title'];
      if($prod[1]){
         $itemOpts=unserialize($pRow['invArray'],['allowed_classes'=>false]);
         $pTitle.=' : '.$itemOpts[$prod[1]]['title'];
      }
      $returnData.=cellDisplay(array('data'=>$pTitle,'align'=>'center','class'=>"bodySmallBlue"));

      $returnData.=cellDisplay(array('data'=>$row['note']?'<div style="max-width:340px;">'.nl2br($row['note']).'</div>':'','align'=>'center','collapsableMenu'=>1));

      $returnData.=cellDisplay(array('data'=>$row['used']?count(explode(',',$row['used'])):'','align'=>'center','showNone'=>1,'useGray'=>1));

      //check for any subscriber accounts that have received this reward
      $useAccts=array();
      if($row['used']){
         $uRes=processDB('query',"SELECT `id`,`firstName`,`lastName`,`eAdd` FROM `_usracts` WHERE `id` IN (".$row['used'].")");
         while($uRow=processDB('assoc',$uRes)){$useAccts[]='<li>'.$uRow['firstName'].' '.$uRow['lastName'].' - '.decryptData(accessData('encstr'),$uRow['eAdd']).'</li>';}
      }
      $returnData.=cellDisplay(array('data'=>implode('',$useAccts),'align'=>'center','collapsableMenu'=>1,'showNone'=>1,'useGray'=>1));
     
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));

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
		recordsSetup(1,1,1);
	}
}


?>