<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

#$faqAreas=array('Donations'=>'donations','Financial'=>'financial','Kenya'=>'kenya','Press'=>'press','Sponsorship'=>'sponsorship');

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row;
	switch($getData){
	
	case 'input':
		ob_start(); 
		print dbFieldSetup(array('title'=>'Discount Title','note'=>'','DBcol'=>'code','width'=>250,'validate'=>1,'uniqueCheck'=>1));
		#print dbFieldSetup(array('title'=>'Display Title','DBcol'=>'title','width'=>250,'validate'=>1,'uniqueCheck'=>0));
		if($_SESSION['masterPrefs']['bulkDiscountsAdvertise']){
			print dbCheckBoxSetup(array('title'=>'Display Title','note'=>'show title when&nbsp;<br />offering discount','DBcol'=>'showCode','checked'=>1));
		}
		
		print dbTextAreaSetup(array('title'=>'Admin Notes','note'=>'admin use only','DBcol'=>'notes','width'=>250,'rows'=>3));
		#print dbSelectSetup(array('title'=>'Display Order','DBcol'=>'dispOrder','selectList'=>'dispOrder'));
		print dbDatePickerSetup(array('title'=>'Start Date','note'=>'','DBcol'=>'startDate','hideReset'=>0,'validate'=>1,'showDef'=>1));
		print dbDatePickerSetup(array('title'=>'End Date','note'=>'optional','DBcol'=>'endDate','hideReset'=>0,'validate'=>0,'showDef'=>0));
		
		if($_SESSION['masterPrefs']['showSalePricing']){
			print dbCheckBoxSetup(array('title'=>'Regular Priced&nbsp;<br />Items Only','DBcol'=>'regPriceOnly','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_standard_automatic'));
		}else{ //default to NOT regular priced only if not using sale pricing - simply to setup & populate this column in the database
			print '<input type="hidden" name="db__regPriceOnly" id="db__regPriceOnly" value="0" /><input type="hidden" name="type__regPriceOnly" id="type__regPriceOnly" value="TINYINT(1)" />';
		}
		
		//include bulk discount levels setup tool
		$route='setup'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_bulk_discounts_input.php"); 
		
		//include estore item association tool
		#if($_SESSION['masterPrefs']['promosProdSpecific']){
       		$estoreAssocTitle="Available Only For&nbsp;<br />Selected Products"; $estoreAssocNote="empty = all products"; $estoreAssocNoAction=1; 
			require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_associate_items.php"); 
		#}
		
		print dbCheckBoxSetup(array('title'=>'Active','DBcol'=>'approved','checked'=>1));
		
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//add any extra validations here for custom input above (for input not run through the standard functions, or requiring extra validations)
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
	 	$ckBoxes=array('approved');
		if($_SESSION['masterPrefs']['showSalePricing']){$ckBoxes[]='regPriceOnly';}
		if($_SESSION['masterPrefs']['bulkDiscountsAdvertise']){$ckBoxes[]='showCode';}
		dbCheckboxProcess($ckBoxes);
		
		dbDatePickerProcess(array('DBcol'=>'startDate'));
		dbDatePickerProcess(array('DBcol'=>'endDate','endOfDay'=>1));	
		
		$GLOBALS['type__estoreItems']='TEXT';
		#if($_SESSION['masterPrefs']['promosProdSpecific']){
		dbEstoreAssocProcess('estoreItems');
		#}else{$GLOBALS['db__estoreItems']="a:0:{}";}
		
		//force codes to all uppercaseand remove any leading or trailing spaces
		#$GLOBALS['db__code']=strtoupper(trim($GLOBALS['db__code']));
		
		//process discount inputs
		$GLOBALS['db__bulkArray']=array();
		$GLOBALS['type__bulkArray']="TEXT";
		$bQtys=array();
		//cycle through all variables looking for form input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,'bulk_rID_')===0){
				//get the ID value for this group
				$rID=strip_tags($curContent);
				#$oID=strip_tags($GLOBALS['bulk_order_'.$rID]);
				//remove extra spaces and do NOT allow single or double quotes since the option names are used in javascript strings & variables 
				//if this processing results in an empty string OR the title is already used by another option, DO NOT add this option ($addOpt==0)
				@$bQty=checkSlashes($GLOBALS['bulk_qty_'.$rID],0,0,0,0,1,1); $bQty=$bQty?intval($bQty):0;
				@$bPDisc=checkSlashes($GLOBALS['bulk_pDisc_'.$rID],0,0,0,0,1,1); $bPDisc=$bPDisc?intval($bPDisc):0;
				@$bSDisc=checkSlashes($GLOBALS['bulk_pSisc_'.$rID],0,0,0,0,1,1); $bSDisc=$bSDisc?intval($bSDisc):0;
				#?trim(alphaNumOnly($oTitle,"\/\:\.\-\_")):''; if(!$oTitle){$addOpt=0;}
				#$oPrice=checkSlashes($GLOBALS['bulk_price_'.$rID],0,0,0,0,1,1); $oPrice=$oPrice?number_format($oPrice,2,'.',''):''; if(floatval($oPrice)<=0){$oPrice='';}
				//only add the current bulk discount if it has all required values, and there is not already a discount entered for the current item quantity
				if($bQty&&!in_array($bQty,$bQtys)&&($bPDisc||!$_SESSION['masterPrefs']['bulkCostDiscounts'])&&($bSDisc||!$_SESSION['masterPrefs']['bulkShippingDiscounts'])){
					$bQtys[]=$bQty;
					//save all inputs for this option
					$GLOBALS['db__bulkArray'][$bQty.'_']=array(
					#$GLOBALS['db__bulkArray'][$oID.'_']=array(
						'rID'=>$rID,
						#'order'=>checkSlashes($GLOBALS['bulk_order_'.$rID],0,0,0,0,1,1),
						'qty'=>$bQty,
						'pDisc'=>$bPDisc,
						'sDisc'=>$bSDisc
					);
				}
			}
		}
		//finally, sort and serialize the array for database insertion
		ksort($GLOBALS['db__bulkArray'],SORT_NUMERIC);
		//now that the correct order is established, since we need to reference the options by name, replace the numeric keys with the option title
		#$kInvArray=array(); foreach($GLOBALS['db__bulkArray'] as $k => $v){$kInvArray[$v['title']]=$v;}
		#$GLOBALS['db__bulkArray']=serialize($kInvArray);
		$GLOBALS['db__bulkArray']=serialize($GLOBALS['db__bulkArray']);
		
		//process HTML editors
	 	#dbHTMLprocess(array('answer'));
		
		//process select setups that have an alternate field entry
		
		#dbSelectProcess(array('DBcol'=>'category','newTable'=>'faq_categories'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));			
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG','GIF'),'overwriteOK'=>0);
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
	break;
	
	case "onSubmitJS":
		//include the associations capture function
		#$returnData.=assocProcess(array('assocAreas'));
	break;
	
	//HTML editor options
	#case 'HTMLeditorH': return 260; break;
	#case 'HTMLeditorW': return 470; break;
	//case 'HTMLeditorCSS': return "/_css/input_faqs.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,bullist,numlist"; break;
	#case 'HTMLeditorBtns2':return "link,unlink,|,image,media,|,undo,redo,|,removeformat,cleanup,code"; break;
	#case 'HTMLeditorBtns3':return ""; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString;
	switch($getData){
	
	case 'title':
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libimg_1'=>$curPanel),'approved'=>1));
		#@$ftpPath=$_SERVER['HTTP_HOST'].'/_uploads/'.$curPanel.'/_source/';
		#$returnData=tableStatsDisplay(array('filesUsed'=>array('libfile_1'=>$curPanel),'approved'=>1));
		$returnData='<p class="bodyPlain" style="color:rgb(80,80,80);margin:0px;padding:6px 0px 6px 0px;">NOTE: product specific discounts will overrule site-wide discounts, and newer will overrule older</p>';
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('myimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'code');
		if($_SESSION['masterPrefs']['showSalePricing']){$returnData[]=array('title'=>'Reg Priced Only','type'=>'dbSelect','column'=>'regPriceOnly','boolean'=>1);}
		$returnData[]=array('title'=>'Active','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		/*if($_SESSION['userProfile']['clinicID']!='MASTER'){
			if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
			$filterString.="`clinicID`='".$_SESSION['userProfile']['clinicID']."'";
		}*/
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData="id";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Discount<br />Title'=>0);
		if($_SESSION['masterPrefs']['bulkDiscountsAdvertise']){$headerList['Display<br />Title']='showCode';}
		$headerList['Discount Values']=0;
		if($_SESSION['masterPrefs']['showSalePricing']){$headerList['Reg Price<br />Itms Only']='regPriceOnly';}
		$headerList=array_merge($headerList,array('Start<br />Date'=>'startDate','End<br />Date'=>'endDate','Specific<br />Items'=>0,'Notes'=>0));
		$headerList['Active']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		$returnData.=cellDisplay(array('data'=>$row["code"].($row['showCode']?'<div class="bodySmallLiteGray" style="padding-top:1px;font-style:italic;">*showing title*</div>':''),
		'showNone'=>1,'useGray'=>0/*,'align'=>'left'*/,'class'=>'bodySmallBold'));
		if($_SESSION['masterPrefs']['bulkDiscountsAdvertise']){$returnData.=booleanToggleDisplay(array('DBcol'=>'showCode','bkgd'=>0,'reverse'=>0));}
		//setup discount values table
		$dHTML="";
		if($row['bulkArray']){
			$bArray=unserialize($row['bulkArray'],['allowed_classes'=>false]); 
			foreach($bArray as $k => $v){
				$dHTML.='<tr><td align="center">'.$v['qty'].'</td>'.
				($_SESSION['masterPrefs']['bulkCostDiscounts']?'<td align="center">'.$v['pDisc'].'%</td>':'').
				($_SESSION['masterPrefs']['bulkShipDiscounts']?'<td align="center">'.$v['sDisc'].'%</td>':'').'</tr>';
			}
		}
		if($dHTML){
			$dHTML='<table cellspacing="0" cellpadding="1" border="0" class="formTable" style="background:#fff;"><thead class="bodySmallBold tableHeaderAjax"><tr><td align="center">Qty</td>'.
			($_SESSION['masterPrefs']['bulkCostDiscounts']?'<td align="center">'.($_SESSION['masterPrefs']['bulkShipDiscounts']?'Cost Disc':'Discount').'</td>':'').
			($_SESSION['masterPrefs']['bulkShipDiscounts']?'<td align="center">'.($_SESSION['masterPrefs']['bulkCostDiscounts']?'Ship Disc':'Discount').'</td>':'').'</tr></thead>'.$dHTML.'</table>';
		}
		$returnData.=cellDisplay(array('data'=>$dHTML,'showNone'=>1,'useGray'=>0/*,'align'=>'left'*/,'class'=>''));
		
		if($_SESSION['masterPrefs']['showSalePricing']){$returnData.=$row['pType']=='storewide'?cellDisplay(array('data'=>'n/a','class'=>'bodySmallLiteGray')):booleanToggleDisplay(array('DBcol'=>'regPriceOnly','bkgd'=>0,'reverse'=>0));}
		
		$returnData.=cellDisplay(array('data'=>date("n/j/y",$row["startDate"]),'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBlue'/*,'align'=>'left'*/));
		$returnData.=cellDisplay(array('data'=>$row["endDate"]?date("n/j/y",$row["endDate"]):'<span class="bodySmallWarning">no-expire</span>','showNone'=>1,'useGray'=>1,'class'=>'bodySmallBlue'/*,'align'=>'left'*/));
		#if($_SESSION['masterPrefs']['promosProdSpecific']){
		$returnData.=estoreAssocItemsSetup(1,'',1);
		#}
		$returnData.=cellDisplay(array('data'=>'<div style="max-width:165px;">'.($row["notes"]?$row["notes"]:'--').'</div>','showNone'=>0,'useGray'=>1,'align'=>$row["notes"]?'left':'center','class'=>$row["notes"]?'':'bodySmallLiteGray'));
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		
		
		#if($_SESSION['masterPrefs']['bulkCostDiscounts']){$returnData.=cellDisplay(array('data'=>$row["costDiscount"].'%'));}
		#if($_SESSION['masterPrefs']['bulkShipDiscounts']){$returnData.=cellDisplay(array('data'=>$row["shipDiscount"].'%'));}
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








