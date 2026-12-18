<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

//BULK UNSUBSCRIBE CODE - CALLED DIRECTLY VIA AJAX (implemented in ipoint.org)
if(strpos($_SERVER['PHP_SELF'],'_usracts.php')!==false && $_POST['doBulkUnsubList']){//error_log('here');
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	$uCt=0;
	if(count($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])>0){
		$subCols="";
		foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $col=>$nm){$subCols.=($subCols?',':'')."`".$col."`='0'";}
		$emList=explode(",",$_POST['doBulkUnsubList']);
		foreach($emList as $em){
			$em=encryptData(accessData('encstr'),$em,1);
			$r=processDB('query',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".$em."'");
			if(processDB('rowCt',$r)>0){ $uCt++;
				//error_log("UPDATE `_usracts` SET ".$subCols." WHERE `eAdd`='".$em."'");
				$r2=processDB('query',"UPDATE `_usracts` SET ".$subCols." WHERE `eAdd`='".$em."'");
			}
		}
	}
	print $uCt.' addresses have been unsubscribed.';
	exit;
}

//setup array with all membership data if a membership table is in use
$memLevels=array();
if(accessData('accountMembershipOptsDB')){
	$mRes=processDB('query',"SELECT * FROM `".accessData('accountMembershipOptsDB')."`");
	while($mRow=processDB('assoc',$mRes)){$memLevels[$mRow['id'].'_']=$mRow;}
}

#error_log('maPswd='.$_SESSION['maPswd']);
//setup master password if available for use below
$maPswd=$_SESSION['maPswd'] && ($_SERVER['HTTPS'] || !accessData('liveServer'))?decryptData(accessData('encstr'),$_SESSION['maPswd']):'';

$catTitle=$_SESSION['sitePanels'][$curPanel]['catTitle']?$_SESSION['sitePanels'][$curPanel]['catTitle']:$_SESSION['sitePanels'][$curPanel]['sgl'];
$catTitlePlr=$_SESSION['sitePanels'][$curPanel]['catTitlePlr']?$_SESSION['sitePanels'][$curPanel]['catTitlePlr']:$_SESSION['sitePanels'][$curPanel]['plr'];	
$userData=$_SESSION['sitePanels'][$curPanel]['userData']?$_SESSION['sitePanels'][$curPanel]['userData']:0;	 //userData will be an array if available, holding the input title and table title for this data

$subscriptionsActive=is_array($_SESSION['sitePanels']['_usracts']['subscriptionOpts']) && count($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])>0?1:0;			
$subscriptionCats=$subscriptionsActive && $_SESSION['sitePanels']['_usracts']['categorized'] && $_SESSION['sitePanels']['_usracts']['catTitle']=='Subscription'?1:0;
$txtMsgs=$_SESSION['sitePanels']['_usracts']['txtMsgMarketing']?1:0; //6-8-22 MOORE 

$assocForms=accessData('formBuilderUserAcctAssoc') && !accessData('accountsSubscriptionsOnly') && table_exists('_form_setup')?1:0;
if($assocForms){
	//create array of all possible form names for use below
	$fSetupData=array(); $tRes=processDB('query',"SELECT `title`,`id`,`lookupURL`,`editPostSubmit`,`saveAsDraft` FROM `_form_setup`");
	while($tRow=processDB('assoc',$tRes)){$fSetupData[$tRow['id'].'_']=$tRow;}
}

function prepAssocForms($row,$editPop=0){
	global $fSetupData, $customProcess;
   $fList=""; 
   if($customProcess){$qFilter=customRecordsDisplay('formFilter')??"";}
	if($row['id']){
		$fQ="SELECT _form_data.*, _form_setup.userAcctSubShow FROM _form_data JOIN _form_setup ON _form_data.formID=_form_setup.id 
		WHERE _form_data.acctID='".$row['id']."'".(accessData('formBuilderUserAcctNoListAdmin')?" AND _form_setup.userAcctSubShow='1'":"")." ".$qFilter." ORDER BY _form_data.tStamp DESC";
		$fuRes=processDB('query',$fQ); //userAcctSubShow
		if(processDB('rowCt',$fuRes)>0){
			while($fuRow=processDB('assoc',$fuRes)){
            $editLink='/forms/'.$fSetupData[$fuRow['formID'].'_']['lookupURL'].'?pv=1&frPwd='.$fuRow['pswd'].'&acctID='.$fuRow['acctID'].'&adm=1';
				$pdfTitle=str_replace('"','',($fuRow['name']?$fuRow['name'].'-':($fuRow['eAdd']?decryptData(accessData('encstr'),$fuRow['eAdd']).'-':'')).$fSetupData[$fuRow['formID'].'_']['title']).'-'.date("n.j.y",$fuRow['tStamp']);
            $pdfLink='/content/pages/forms.php?'.urlencode(base64_encode('fID='.$fuRow['formID'].'&fPrc=pdf&pv=1&formTitle='.$pdfTitle.'&fPwd='.$fuRow['pswd'].'&acctID='.$fuRow['acctID'].'&adm=1'));
				#if($fuRow['draft']||$fSetupData[$fuRow['formID'].'_']['editPostSubmit']){
					$editBtn='<a href="'.$editLink.'" target="_blank" style="text-decoration:none;margin-right:5px;"
					onMouseOver="top.imageSwap(\'enter\',\'iconEdit_'.$fuRow['id'].'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'iconEdit_'.$fuRow['id'].'\',\'navBottom\')"><img 
					id="iconEdit_'.$fuRow['id'].'" name="iconEdit_'.$fuRow['id'].'" src="/_images/shared/icon_editLg_norm.png" border="0" alt="" align="absmiddle" /></a>';
					$pdfBtn='<a href="'.$pdfLink.'" style="text-decoration:none;margin-right:5px;" target="_blank"><img align="absmiddle" src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" /></a>';
					$fList.='<div style="padding:4px 0px 4px 0px;">'.$pdfBtn.' '.$editBtn.' <a href="'.$editLink.'" target="_blank" class="bodySmallHot" style="font-weight:normal;text-decoration:none;">'.
					date("n/j/y",$fuRow['tStamp']).' : '.$fSetupData[$fuRow['formID'].'_']['title'].($fuRow['name']&&$fuRow['name']!=$row['firstName'].' '.$row['lastName']?' &#x203a; '.$fuRow['name']:'').($fuRow['draft']?' <span style="color:#888;">[saved draft]</span>':'').'</a></div>'; 
				#}
			}
			if(!$editPop){
				$rLink='/_libs/panel_setup.php?accessArea=adminPanels&newPanel=_form_data&curPage=1&newFilters=1&filterShowRows=1000&filter__acctID='.$row['id'].'&updateTopNav=1';
				$fList.='<div style="padding:8px 0px 3px 2px;margin-top:3px;border-top:1px solid #ccc;"><a class="bodySmallHot" href="'.$rLink.'" style="text-decoration:none;">View all in form submissions panel &#x203a;</a></div>';
			}
		}
	}
	return $fList;
}

$memTitle=accessData('accountMembershipTitleShort')?accessData('accountMembershipTitleShort'):(accessData('accountMembershipTitle')?accessData('accountMembershipTitle'):"Membership");

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $subCats, $multiSubCats, $customProcess; //standard globals
	global $catTitle, $catTitlePlr, $maPswd, $subscriptionsActive, $subscriptionCats, $userData, $memLevels, $assocForms, $fSetupData, $txtMsgs, $memTitle;
	switch($getData){
	
	case 'input':
		ob_start(); ?>
		<!--BEGIN CUSTOM CONTENT-->
		<input type="hidden" name="db__action" id="db__action" value="html|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
		<?php 
		$corpInputs1="";$corpInputs2=""; //save corporate inputs to a variable in case they should be shown in a separate corporate only inputs area
		//separate user data into divs if we have membership, business or estore data in addition to account data
		$sections=((accessData('accountsCorp') && accessData('accountsCorpSeparate')) || (table_exists('_estore_transactions') && accessData('txnUserAccts') && !accessData('gatewayTransactionsDisplay')) || accessData('accountMemberships'))?1:0;
		
		//OPEN GENERAL INFO SECTION
		if($sections){ob_start();}
		
		if($recordID && (accessData('accountsShowID')||$_SESSION['sitePanels']['_usracts']['accountsShowID'])){print dbDisplayOnlySetup(array('title'=>'Account ID', 'DBcol'=>'id'));}
		print dbDisplayOnlySetup(array('title'=>'Sign Up Date', 'DBcol'=>'joined', 'defText'=>time(),'tStamp'=>1));
		
		if($categorized && !$subscriptionCats){print dbOrderAndCatsSetup();} //show category selection if cats are available and are NOT used for subscriptions
		if($subCats){
			if($multiSubCats){print dbTagsSetup(array('title'=>'Sub Categories','sgl'=>'Sub Category','note'=>'comma separate','DBcol'=>'subcategory','defText'=>'','width'=>$editorWidth,'validate'=>0));}
			else{print dbSelectSetup(array('title'=>'Sub Category',/*'note'=>'optional',*/'DBcol'=>'subcategory','size'=>40,'validate'=>0,'allowNew'=>1,'selectOneDef'=>1,'orderBy'=>'subcategory','orderDir'=>'ASC'));}
		}
		
		#user information
		print dbFieldSetup(array('title'=>'First Name','DBcol'=>'firstName','width'=>260,'validate'=>0));
		print dbFieldSetup(array('title'=>'Last Name','DBcol'=>'lastName','width'=>260,'validate'=>0));
		if(accessData('accountsUserName')){print dbFieldSetup(array('title'=>'Username','DBcol'=>'userName','width'=>260,'validate'=>0,'uniqueCheck'=>accessData('accountsUserNameNotUnique')?0:1,'encryptKey'=>accessData('encstr')));}
		if(accessData('accountsCorp')){
			if(!accessData('accountsCorpSkipName')){$corpInputs1.=dbFieldSetup(array('title'=>'Company','DBcol'=>'company','width'=>260,'validate'=>0));}
			if(!accessData('accountsCorpSkipPos')){$corpInputs1.=dbFieldSetup(array('title'=>'Position','DBcol'=>'position','width'=>260,'validate'=>0));}
			if(accessData('accountsTaxID')){$corpInputs1.=dbFieldSetup(array('title'=>'Tax ID','note'=>'(tax exempt)','DBcol'=>'taxID','size'=>20,'validate'=>0));}
			if(accessData('accountsCorpEmail')){$corpInputs1.=dbFieldSetup(array('title'=>(!accessData('accountsCorpSeparate')?'Business ':'').'Email','DBcol'=>'beAdd','width'=>260,'validate'=>0,'uniqueCheck'=>0,'encryptKey'=>accessData('encstr')));}
			if(!accessData('accountsCorpSeparate')){print $corpInputs1;}
		}
		print dbFieldSetup(array('title'=>(accessData('accountsCorp')&&accessData('accountsCorpEmail')&&!accessData('accountsCorpSeparate')?'Personal ':'').'Email','DBcol'=>'eAdd','width'=>260,
		'validate'=>(accessData('accountsEmailNotReq')?0:1),'uniqueCheck'=>1,'encryptKey'=>accessData('encstr')));
		if(accessData('accountsAltEmail')){print dbFieldSetup(array('title'=>'Alt Email','DBcol'=>'eAdd_alt','width'=>260,'validate'=>0,'uniqueCheck'=>0,'encryptKey'=>accessData('encstr')));}
		if(!accessData('accountsBasic')){
			print dbFieldSetup(array('title'=>'Phone','DBcol'=>'phone','width'=>120,'suffixHTML'=>accessData('accountsPhoneType')?'&nbsp;&nbsp;'.phoneTypeSelect('db__phone_type','phone_type',$row):''));
			if(accessData('accountsAltPhone')){
				print dbFieldSetup(array('title'=>'Alt Phone','DBcol'=>'altPhone','width'=>120,'suffixHTML'=>accessData('accountsPhoneType')?'&nbsp;&nbsp;'.phoneTypeSelect('db__altPhone_type','altPhone_type',$row):''));
			}
			#print dbFieldSetup(array('title'=>'Fax','DBcol'=>'fax','size'=>20));
			if(!accessData('accountsSkipAddress')){
				if(accessData('accountsAddress2Line')){		
					print dbTextAreaSetup(array('title'=>'Address','DBcol'=>'address','width'=>260,'rows'=>2));
				}else{
					print dbFieldSetup(array('title'=>'Address','DBcol'=>'address','width'=>260));
				}
				print dbFieldSetup(array('title'=>'City','DBcol'=>'city','width'=>260));
				#print dbSelectSetup(array('title'=>'State','DBcol'=>'state','selectList'=>'states','sort'=>1,'allowNew'=>0));
				print dbSelectSetup(array('title'=>'State/Prov','DBcol'=>'state','defSelect'=>"",'selectList'=>selectLists('','statesprovincesInt','','retarray',0),'sort'=>0,'allowNew'=>0));
				print dbFieldSetup(array('title'=>'Zip/Postal','DBcol'=>'zip','size'=>20));
				if(accessData('accountsIntl')){print dbSelectSetup(array('title'=>'Country','DBcol'=>'country','defSelect'=>'United States','selectList'=>selectLists('','countries','','retarray',0),'sort'=>0,'allowNew'=>0));}
			}
		}
		//include website input if requested
		if(accessData('accountsWebsite')){$corpInputs2.=dbFieldSetup(array('title'=>'Website','DBcol'=>'website','width'=>260,'validate'=>0));}
		//include bio input if requested
		if(accessData('accountsBio')){$corpInputs2.=dbTextAreaSetup(array('title'=>'Brief Bio or&nbsp;<br />Description:','DBcol'=>'bio','width'=>260,'rows'=>8));}
      if(accessData('accountCustomFields')){ //6-6-23 DBH optional extra custom fields
         foreach(accessData('accountCustomFields') as $ak => $av){ 
            print dbFieldSetup(array('title'=>$av,'DBcol'=>$ak,'width'=>260,'validate'=>0));   
         }
      }
		//include directory option if requested - IF this site has memberships, assume this goes in the membership area
		if(accessData('accountsCorpDirectory')){
			$directoryInput=dbCheckBoxSetup(array('title'=>'Show in Directory','note'=>'(if applicable)','DBcol'=>'directory','checked'=>0));
			$directoryInput.=dbCheckBoxSetup(array('title'=>'No Email in Directory','note'=>'(if applicable)','DBcol'=>'dirNoEmail','checked'=>0));
			if(accessData('accountsCorpDirectoryAddCountries')){ //added for SMEI 8/28/19 - extra countries in which to list this person in the directory
				$directoryInput.=dbTextAreaSetup(array('title'=>'Additional Countries, <br />States or Territories <br />for Directory Search','DBcol'=>'directoryCountries','width'=>260,'rows'=>3));
			}
			if(!accessData('accountMemberships')){$corpInputs2.=$directoryInput;}
		}
		//include image input if requested
		if(accessData('accountsProfileImg')){$corpInputs2.=dbFileSetup(array('title'=>'Profile Image','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>$sections?1:0,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image'));}
			
		//if not a separate corporate setup, print out these inputs here
		if(!accessData('accountsCorpSeparate')){print $corpInputs2;}
		
		if(accessData('accountSignupExistingCustomer')){ 
			#print dbCheckBoxSetup(array('title'=>'Existing customer&nbsp;<br />at signup','DBcol'=>'existingCustomer','checked'=>0)); 
			print dbSelectSetup(array('title'=>'Existing customer&nbsp;<br />at account signup','DBcol'=>'existingCustomer','selectOneDef'=>1,'selectList'=>array('Yes'=>1,'No'=>0),'sort'=>0,'allowNew'=>0,'reverseKeyVals'=>1));
		} 
		
		if(accessData('accountSignupHowFoundUs')){  
			print dbFieldSetup(array('title'=>'How did you&nbsp;<br />hear about us','DBcol'=>'howFoundUs','width'=>260));
		}
		
		if(!accessData('accountsSubscriptionsOnly')){
			#print dbFieldSetup(array('title'=>'Acct Password','note'=>'<strong>(encoded)</strong>','DBcol'=>'pswd','width'=>260,'validate'=>0));
			if(!accessData('accountHidePswd')){print dbFieldSetup(array('title'=>'New Password'/*,'note'=>'(password reset)'*/,'DBcol'=>'new_pswd','width'=>260,'validate'=>0));}
         print dbCheckBoxSetup(array('title'=>'Req Password <br />Reset on Login','DBcol'=>'reqPwdReset','checked'=>1,'tdVert'=>'middle','noBold'=>1));
			print dbCheckBoxSetup(array('title'=>'Acct Active','DBcol'=>'approved','checked'=>1));
		}else{ #for subscription only accounts, the approved value is always 1 ?>
			<input type="hidden" name="db__approved" id="db__approved" value="1" />
			<input type="hidden" name="type__approved" id="type__approved" value="TINYINT(1)" /><?php
		}
		
		if(accessData('accountsNotes')){print dbTextareaSetup(array('title'=>'Acct Notes','note'=>'(admin only)','DBcol'=>'notes','width'=>260,'rows'=>4));}
		
		if($userData){print dbTextareaSetup(array('title'=>$userData[0],'DBcol'=>'userData','width'=>260,'rows'=>12));}

		if(accessData('estoreSetup','acctCustomShipOpts')){print dbTextareaSetup(array('title'=>'Custom Ship Rates','note'=>'format: Title=Cost <br />one entry per line <br />no $ symbols','DBcol'=>'acctShipOpts','width'=>260,'rows'=>4));}

		//include any custom inputs for the account general section if requested - setup for MAS 4-11-22
		if($customProcess){print customRecordEdit('input_general');}
		
		//CLOSE GENERAL INFO SECTION
		if($sections){
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'GENERAL INFORMATION','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
		}
		
		//setup separate corporate inputs if needed - MAY BE A SEPARATE SECTION	
		if(accessData('accountsCorpSeparate')){
			if($sections){ob_start();}
			print $corpInputs1;
			print dbFieldSetup(array('title'=>'Phone','DBcol'=>'bPhone','width'=>260));
			if(accessData('accountsAddress2Line')){		
				print dbTextAreaSetup(array('title'=>'Address','DBcol'=>'bAddress','width'=>260,'rows'=>2));
			}else{
				print dbFieldSetup(array('title'=>'Address','DBcol'=>'bAddress','width'=>260));
			}
			print dbFieldSetup(array('title'=>'City','DBcol'=>'bCity','width'=>260));
			#print dbSelectSetup(array('title'=>'State','DBcol'=>'state','selectList'=>'states','sort'=>1,'allowNew'=>0));
			print dbSelectSetup(array('title'=>'State/Prov','DBcol'=>'bState','defSelect'=>"",'selectList'=>selectLists('','statesprovincesInt','','retarray',0),'sort'=>0,'allowNew'=>0));
			print dbFieldSetup(array('title'=>'Zip/Postal','DBcol'=>'bZip','size'=>20));
			if(accessData('accountsIntl')){print dbSelectSetup(array('title'=>'Country','DBcol'=>'bCountry','defSelect'=>'United States','selectList'=>selectLists('','countries','','retarray',0),'sort'=>0,'allowNew'=>0));}
			print $corpInputs2;
			if($sections){
				$HTMLinput=ob_get_clean();
				print dbInputGroupSetup(array('title'=>'BUSINESS INFORMATION','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
			}
		}
		
		//include any custom processing if requested - NOTE that if this is a collapsed div setup, the customProcess data should include its own collapsing setup
		if($customProcess){print customRecordEdit($getData);}
		
		//FORMS 
		if($assocForms){
			$fList=prepAssocForms($row,1);
			if($fList){
				if($sections){ob_start();}
				print '<tr><td colspan="2">'.$fList.'</td></tr>';
				#print dbDisplayOnlySetup(array('title'=>'Forms','defText'=>$fList));
				if($sections){
					$HTMLinput=ob_get_clean();
					print dbInputGroupSetup(array('title'=>'ONLINE FORMS ','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
				}
			}
		}
		
		//if account memberships are active, setup controls here - MAY BE A SECTION
		if(accessData('accountMemberships')){ 

			if($sections){ob_start();}
			if(accessData('accountMembershipOptsDB')){
				print dbSelectSetup(array('title'=>'Membership Type','DBcol'=>'memID','sort'=>0,'allowNew'=>0,'selectList'=>'otherDBcol','otherDB'=>accessData('accountMembershipOptsDB'),'trClass'=>($sections?'':'barBlue'),
				'otherDBcol'=>'id','otherDBdisp'=>'title','selectOneDef'=>1,'selectOneDefTitle'=>'Not A Member'));
			}
         if(accessData('accountMembershipTrackStart')){
				print dbDatePickerSetup(array('title'=>'Start Date','note'=>'','DBcol'=>'memStartDate','validate'=>0,'hideReset'=>0,'showDef'=>0,'trClass'=>($sections?'':'barBlue')));
         }
			if(!accessData('accountMembershipTrackMonths')){
				print dbDatePickerSetup(array('title'=>'Expiration Date','note'=>'','DBcol'=>'memExpDate','validate'=>0,'hideReset'=>0,'showDef'=>0,'trClass'=>($sections?'':'barBlue')));
			}else{
				print dbTextAreaSetup(array('title'=>'Has '.$memTitle.'&nbsp;<br />For Listed Months','note'=>'(YYYY-MM format,&nbsp;<br />comma separated)',
				'DBcol'=>'memMonths','trClass'=>($sections?'':'barBlue'),'tdStyle'=>($sections?'':'padding-top:12px;'),'width'=>'250','rows'=>'4','disabled'=>0)); 
				print dbCheckBoxSetup(array('title'=>'<span class="bodyPlainRed">Add '.$memTitle.'</span>','DBcol'=>'addMemMonths','note'=>'(add access between&nbsp;<br />the selected months)','trClass'=>($sections?'':'barBlueColor'),'checked'=>0));
				print dbDateSelectSetup(array('title'=>'Start Month', 'DBcol'=>'addMemStartMonth','trClass'=>($sections?'':'barBlueColor'),'validate'=>0,'useHour'=>0,'useMin'=>0, 'hideDate'=>0, 'hideDay'=>1, 'hideMonth'=>0, 'hideYear'=>0, 'isInt'=>0, 'allowNoDate'=>0));
				print dbDateSelectSetup(array('title'=>'End Month', 'DBcol'=>'addMemEndMonth','trClass'=>($sections?'':'barBlueColor'),'validate'=>0,'useHour'=>0,'useMin'=>0, 'hideDate'=>0, 'hideDay'=>1, 'hideMonth'=>0, 'hideYear'=>0, 'isInt'=>0, 'allowNoDate'=>0));
			}
         if(accessData('accountMembershipStoreDiscounts') && accessData('accountMemberCustomDiscount')){
            print dbFieldSetup(array('title'=>'Custom Store Discount','DBcol'=>'memDiscount','width'=>30,'isInt'=>1,'notePostInput'=>'%'.(accessData('accountMembershipOptsDB')?'':' &nbsp;(standard is '.$_SESSION['masterPrefs']['memDiscount'].'%)')));
         }
			if(accessData('accountMembershipStreams')){
				print dbSelectSetup(array('title'=>'Media Streams Used','note'=>'','DBcol'=>'memStreamsUsed','perpetualOpts'=>array('0',1,2,3,4,5,6,7,8,9,10),'selectOneDef'=>0,'sort'=>0,'allowNew'=>0,'trClass'=>($sections?'':'barBlueColor')));
			}
			if(accessData('accountMembershipEmail')){
				print dbCheckBoxSetup(array('title'=>'Send Member Email','note'=>'','DBcol'=>'memEmails','checked'=>0,'trClass'=>($sections?'':'barBlueColor')));
			}
			//include directory option if requested - the directory option input will have been created above, but not used above since this site has memberships
			if(accessData('accountsCorpDirectory')){ print $directoryInput;}
			if(accessData('accountMembershipApprovalReq')){
				print dbCheckBoxSetup(array('title'=>'Member Approved','note'=>'email notice of approval&nbsp;<br />will be sent to the user','DBcol'=>'memApproved','checked'=>0,'trClass'=>($sections?'':'barBlueColor')));
			}
			if($_SESSION['masterPrefs']['memAcctReqForPurchase']){
				print dbCheckBoxSetup(array('title'=>'Allow Non-Member <br />Store Video Access','DBcol'=>'memStoreBypass','note'=>'','checked'=>0/*,'onclick'=>'togInstructorInputs()'*/,'noRedTitle'=>1,'tdVert'=>'middle','notePostInput'=>''));
			}
         
         if($customProcess){print customRecordEdit('membership');}

			if(!$sections){ ?><tr><td colspan="2" class="barBlueBottom"></td></tr><?php }
			if($sections){
				$HTMLinput=ob_get_clean();
				print dbInputGroupSetup(array('title'=>'MEMBERSHIP'.(accessData('accountsCorpDirectory') && accessData('accountMemberships')?' AND DIRECTORY':''),'closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
			}
		}
		
		//ECOMMERCE SECTION
		if($sections){
			$storeSection=((accessData('accountEstoreItemAssoc') && table_exists('_estore_items')) || (table_exists('_estore_transactions') && accessData('txnUserAccts') && !accessData('gatewayTransactionsDisplay') && $recordID))?1:0;
			if($storeSection){ob_start();}
		}
		//show purchases and/or donations
		if(table_exists('_estore_transactions') && accessData('txnUserAccts') && !accessData('gatewayTransactionsDisplay') && $recordID){ 
			if(!$sections){ ?><tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php }
			//ORDERS
			$pRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE `acctID`='".$recordID."' AND `pmtType`='order' AND`deleted`!='1' AND `pmtStatus`!='unconfirmed'");
			$orders=processDB('rowCt',$pRes);
			//also check older format txn_history table if it exists
			if(table_exists('txn_history')){
				$ckRes=processDB('query',"SELECT `id` FROM `txn_history` WHERE `user_id`='".$recordID."'");
				$orders+=processDB('rowCt',$ckRes);
			}
			//show total order count
			if($orders==0){$orders='<span class="bodySmallLiteGray">NONE</span>';}
			else{
				$rLink='/_libs/panel_setup.php?accessArea=adminPanels&newPanel=_estore_transactions&curPage=1&newFilters=1&filterShowRows=1000&filter__acctID='.$recordID.'&updateTopNav=1';
				$orders.=' Order'.($orders!=1?'s':'').'<!-- &nbsp;<a class="bodySmallHot" style="text-decoration:none;" href="javascript:void(0);" 
				onclick="opener.location.href=\''.$rLink.'\';window.top.close();"><span style="text-decoration:underline;">Show</span> &#x203a;</a>-->';
			}
			print dbDisplayOnlySetup(array('title'=>'Orders','defText'=>$orders));
			
			//DONATIONS
			if(accessData('eDonationsActive')){
				$pRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE `acctID`='".$recordID."' AND `pmtType`='donation' AND`deleted`!='1' AND `pmtStatus`!='unconfirmed'");
				$donations=processDB('rowCt',$pRes);
				if($donations==0){$donations='<span class="bodySmallLiteGray">NONE</span>';}else{$donations.=' Donation'.($donations!=1?'s':'')/*.' <a class="bodySmallHot" href="javascript:void(0);" 
				onclick="opener.location.href=\'/_libs/access_router.php?emlnk=1&accessArea=adminPanels&openNavFS=1&defAdminPanel=_estore_transactions&curPage=1&newFilters=1&filterShowRows=1000&filter__acctID='.$recordID.
				'&userID='.$_SESSION['userID'].'&userPswd='.$_SESSION['userPswd'].'\';window.top.close();">Show &#x203a;</a>'*/;}
				print dbDisplayOnlySetup(array('title'=>'Donations','defText'=>$donations));
			}
			
			//promo code usage check
			if(accessData('estoreSetup','promosActive')){
				$pCodes=""; if($recordID){$pCodes=implode("<br />",explode("|",$row['usedPromoCodes']));}
				print dbDisplayOnlySetup(array('title'=>'Promos Used','defText'=>'<span class="'.($pCodes?'bodySmallGreen">'.$pCodes:'bodySmallLiteGray">NONE').'</span>'));
			}
			
			//saved payment data check
			if(accessData('saveUserPmtData')){
				if($row['pmt']){$pmt='<span class="bodySmallRed" style="font-weight:bold;">YES</span> &nbsp;&nbsp; <input type="checkbox" name="clearPmt" id="clearPmt" value="1" /> <label for="clearPmt">Delete Saved Payment Data</label>';
				}else{$pmt='<span class="bodySmallLiteGray">NO</span>';}
				print dbDisplayOnlySetup(array('title'=>'Pmt Data Saved','defText'=>$pmt));
				## ADD OPTION HERE TO DESTROY SAVED PAYMENT DATA
			}
			
			//saved admin payment use data
			/*if($row['apmt'] && $maPswd){
				$apmtTxt="";
				$apmt=unserialize(decryptData(accessData('encstr'),$row['apmt']),['allowed_classes'=>false]);
				foreach($apmt as $k => $v){$apmtTxt.=($apmtTxt?'<br />':'').$k.': '.sslDecode($v,$maPswd);}
				print dbDisplayOnlySetup(array('title'=>'Admin Pmt Data','defText'=>$apmtTxt));
			}*/
			
		}
		
		//show all wishlist items
		############
		### CODE ###
		############
		
		//show directly associated estore items if available
		if(accessData('accountEstoreItemAssoc') && table_exists('_estore_items')){
        	$estoreAssocTitle="Products"; require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_associate_items.php"); 
		}
		
		//CLOSE ECOMMERCE SECTION
		if($storeSection){
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'PURCHASES'.(accessData('eDonationsActive')?' AND DONATIONS':''),'closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		}
		
		//subscription preferences SECTION
		if($subscriptionsActive){ 
			if($sections){ob_start();}
			if($customProcess){print customRecordEdit('input_subscriptions');} //12-6-22 MAS
		
         if($categorized){ 
				if(!$sections){ ?><tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
				<?php print dbCategorySetup(array('title'=>$_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter'].'&nbsp;<br />'.$catTitle.'&nbsp;<br />Categories:','group'=>$categorized,'multipleSelect'=>1,'TRcolor'=>'#e5ebf4'));
			}
			if(!$sections){ ?>
                <tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
                <tr class="tableHeader"><td class="bodySmallBold" align="center" colspan="2" style="padding-top:8px;padding-bottom:9px;border-top:1px solid rgb(200,200,200);">Subscription Preferences</td></tr>
			<?php } 
			foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){
				if(strpos($sOpt,'ref|')!==0){
					print dbCheckBoxSetup(array('title'=>'<span class="bodyPlainDarkBlue">'.$sTitle.'</span>','DBcol'=>$sOpt,'checked'=>0,'trStyle'=>!$sections?'background:#f0f0f0;':'','tdStyle'=>!$sections?'border-top:1px solid rgb(200,200,200);':''));
				}
			} 
			if($_SESSION['sitePanels']['_usracts']['showDeliveryHistory']){
				$ctSends=!$row['sends']?'0 ':count(explode(',',$row['sends']));
				$ctOpens=!$row['opens']?'0 ':count(explode(',',$row['opens']));
				$ctFails=!$row['fails']?'0 ':count(explode(',',$row['fails']));
				print dbDisplayOnlySetup(array('title'=>'Sends', 'DBcol'=>'sendsCT','defText'=>$ctSends, 'class'=>'','trStyle'=>'background:#ccc;'));
				print dbDisplayOnlySetup(array('title'=>'Opens', 'DBcol'=>'opensCT','defText'=>$ctOpens, 'class'=>'','trStyle'=>'background:#ccc;'));
				print dbDisplayOnlySetup(array('title'=>'Fails', 'DBcol'=>'failsCT','defText'=>$ctFails, 'class'=>'','trStyle'=>'background:#ccc;'));
			}

			if($_SESSION['sitePanels']['_usracts']['allowDeliveryHistoryReset']){
				print dbCheckBoxSetup(array('title'=>'Reset Delivery History','redTitle'=>1,'DBcol'=>'deliveryHistoryReset','checked'=>0,
				'trStyle'=>!$sections?'background:#f0f0f0;':'','tdStyle'=>!$sections?'border-top:1px solid rgb(200,200,200);':'','notePostInput'=>'resets message open rate tracking for this user'));
			}

			if($txtMsgs){
				print dbFieldSetup(array('title'=>'Text Msg Number','DBcol'=>'txtMsgNum','width'=>100,'isInt'=>1,'notePostInput'=>' numeric with country code','trStyle'=>!$sections?'background:#f0f0f0;':'','tdStyle'=>'padding-top:11px;'.(!$sections?'border-top:1px solid rgb(200,200,200);':'')));
				$defStat=$row['txtMsgOptOut']?'Opt-Out':($row['txtMsgOptIn']?'Opt-In':'Not Set');
				print dbSelectSetup(array('title'=>'Text Msg Status','DBcol'=>'txtMsgStatus','defSelect'=>$defStat,'selectList'=>array('Not Set','Opt-In','Opt-Out'),'trStyle'=>!$sections?'background:#f0f0f0;':'','tdStyle'=>'padding-bottom:10px;')); ?>
				<input type="hidden" name="saved_optIn" id="saved_optIn" value="<?php print $row['txtMsgOptIn']; ?>" />
				<input type="hidden" name="saved_optOut" id="saved_optOut" value="<?php print $row['txtMsgOptOut']; ?>" /><?php
			}

			if(!$sections){ ?><tr><td colspan="2" style="padding-top:8px;padding-bottom:9px;border-top:1px solid rgb(200,200,200);"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php }

			if($sections){
				$HTMLinput=ob_get_clean();
				print dbInputGroupSetup(array('title'=>'SUBSCRIPTIONS ','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
			}
		}
		
		//file uploads SECTION 
		if(accessData('accountsFiles')){

         if($customProcess){print customRecordEdit('preAccountFiles');} //2-28-23 added for MAS

			if($sections){ob_start();}
         $fTtl=/*is_string(accessData('accountsFiles'))?ucwords(strtolower(accessData('accountsFiles'))):*/'User Files';
			print dbMultiFileSetup(array('title'=>$fTtl,'DBcol'=>'documents','closed'=>0,'width'=>$editorWidth+26,'uploadFolder'=>$curPanel,'overwriteOK'=>0,'encrypt'=>accessData('accountsFilesEncrypt')));
			
			if(accessData('accountsFileAlerts')){
				print dbCheckBoxSetup(array('title'=>'User Alert','note'=>'','DBcol'=>'documents_upload_alert','alwaysChecked'=>1,'checked'=>0,'suffixHTML'=>" send email when files are uploaded or removed"));
			}
			
			if($sections){
				$HTMLinput=ob_get_clean();
				$sTtl=is_string(accessData('accountsFiles'))?strtoupper(accessData('accountsFiles')):'FILE UPLOADS';
			   print dbInputGroupSetup(array('title'=>$sTtl,'closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
			}
		}
		
		?>
        <input type="hidden" name="db__joined" id="db__joined" value="<?php print ($recordID && $row['joined'])?$row['joined']:time(); ?>" />
		<input type="hidden" name="type__joined" id="type__joined" value="INT(11)" />
        <input type="hidden" name="db__confirmed" id="db__confirmed" value="<?php print ($recordID && $row['confirmed'])?$row['confirmed']:time(); ?>" />
		<input type="hidden" name="type__confirmed" id="type__confirmed" value="INT(11)" />
        <input type="hidden" name="db__userIP" id="db__userIP" value="<?php print ($recordID && $row['userIP'])?$row['userIP']:$_SERVER['REMOTE_ADDR']; ?>" />
		<input type="hidden" name="type__userIP" id="type__userIP" value="VARCHAR(20)" />
        <input type="hidden" name="db__statusMsgSent" id="db__statusMsgSent" value="<?php print $row['statusMsgSent']; ?>" />
		<input type="hidden" name="type__statusMsgSent" id="type__statusMsgSent" value="INT(10)" />
		<input type="hidden" name="saved_newsletter" id="saved_newsletter" value="<?php print $row['newsletter']; //value possibly used in post process for remote newsletter subscription management ?>" />
        <?php
        $returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		//print $GLOBALS['db__topic'];exit;

		//12-14-20 SMEI - allow the delivery history to be reset if selected
		if(!empty($GLOBALS['db__deliveryHistoryReset'])){
			$upRes=processDB("query","UPDATE `_usracts` SET `sends`='',`opens`='',`fails`='' WHERE `id`='".$recordID."' LIMIT 1");
		}
		unset($GLOBALS['type__deliveryHistoryReset']);
		unset($GLOBALS['db__deliveryHistoryReset']);

		if($txtMsgs){
			if($GLOBALS['db__txtMsgStatus']=='Not Set'){
				$GLOBALS['db__txtMsgOptIn']='0';$GLOBALS['db__txtMsgOptOut']='0';
			}elseif($GLOBALS['db__txtMsgStatus']=='Opt-In'&&!$GLOBALS['saved_optIn']){#error_log('change to opt in');
				$GLOBALS['db__txtMsgOptIn']=time();$GLOBALS['db__txtMsgOptOut']='0';
			}elseif($GLOBALS['db__txtMsgStatus']=='Opt-Out'&&!$GLOBALS['saved_optOut']){#error_log('change to opt out');
				$GLOBALS['db__txtMsgOptIn']='0';$GLOBALS['db__txtMsgOptOut']=time();
			}
			unset($GLOBALS['type__txtMsgStatus']);
			unset($GLOBALS['db__txtMsgStatus']);
		}
		
		//process checkboxes
		$ckBoxes=array();
		if(!accessData('accountsSubscriptionsOnly')){
			$ckBoxes[]='approved';
         $ckBoxes[]='reqPwdReset';
			if(accessData('accountMemberships') && accessData('accountMembershipApprovalReq')){$ckBoxes[]='memApproved';}
			if(accessData('accountMemberships') && accessData('accountsCorpDirectory')){$ckBoxes[]='directory';$ckBoxes[]='dirNoEmail';}
			if(accessData('accountMemberships') && accessData('accountMembershipEmail')){$ckBoxes[]='memEmails';}
			if(accessData('accountMemberships') && $_SESSION['masterPrefs']['memAcctReqForPurchase']){$ckBoxes[]='memStoreBypass';}
		}
		if(is_array($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])){
			foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){if(strpos($sOpt,'ref|')!==0){$ckBoxes[]=$sOpt;}}
		}
		
		dbCheckboxProcess($ckBoxes);
		
		//process associated item data if in use
		if(accessData('accountEstoreItemAssoc') && table_exists('_estore_items')){dbEstoreAssocProcess();}
		
		//process category if applicable
		if($categorized){dbCategoryProcess($categorized);}	
		
		//process subcats
		if($subCats){
			if($multiSubCats){dbTagsProcess('subcategory');}
			else{dbSelectProcess(array('DBcol'=>'subcategory'));}
		}
		
		//process email address - force to lowercase
		if(!empty($GLOBALS['db__eAdd'])){$GLOBALS['db__eAdd']=encryptData(accessData('encstr'),strtolower(trim($GLOBALS['db__eAdd'])),1);}
		if(!empty($GLOBALS['db__eAdd_alt'])){$GLOBALS['db__eAdd_alt']=encryptData(accessData('encstr'),strtolower(trim($GLOBALS['db__eAdd_alt'])),1);}
		if(!empty($GLOBALS['db__beAdd'])){$GLOBALS['db__beAdd']=encryptData(accessData('encstr'),strtolower(trim($GLOBALS['db__beAdd'])),1);}
			
		//process username if required
		if(accessData('accountsUserName') && !empty($GLOBALS['db__userName'])){$GLOBALS['db__userName']=encryptData(accessData('encstr'),trim($GLOBALS['db__userName']),1);}
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>''));
		
		//if the password is new, then we encode the password and wipe out any saved payment info (since the admin and not the user reset the password)
		if(!empty($GLOBALS['db__new_pswd']) || !empty($GLOBALS['clearPmt'])){
			$GLOBALS['type__pmt']="TEXT"; $GLOBALS['db__pmt']="";
			$GLOBALS['type__apmt']="TEXT"; $GLOBALS['db__apmt']="";
			#if($GLOBALS['db__new_pswd']!=""){$GLOBALS['type__pswd']='VARCHAR(255)';$GLOBALS['db__pswd']=hashValue(strtolower($GLOBALS['db__new_pswd']),1);}
			if($GLOBALS['db__new_pswd']!=""){$GLOBALS['type__pswd']='VARCHAR(255)';$GLOBALS['db__pswd']=hashValue(trim($GLOBALS['db__new_pswd']),1);}
		}
		//make sure the db__new_pswd value is NOT recorded in the database
		unset($GLOBALS['type__new_pswd']);
		unset($GLOBALS['db__new_pswd']);
		
		//process any membership updates if needed
		if(accessData('accountMemberships')){

         if(accessData('accountMembershipTrackStart')){dbDatePickerProcess(array('DBcol'=>'memStartDate'/*,'endOfDay'=>1*/));}

			//if an alternate membership table is in use and no memID was set, reset member values
			if(accessData('accountMembershipOptsDB') && !$GLOBALS['db__memID']){
				$GLOBALS['db__memExpDate']=0;
				$GLOBALS['db__memExpired']=0;
				$GLOBALS['db__memExpAlert']=0;
				if(accessData('accountMembershipApprovalReq')){$GLOBALS['db__memApproved']=0;}
			}elseif(!accessData('accountMembershipTrackMonths')){
				//process account expiration content, either by selected months or hard expiration date
				dbDatePickerProcess(array('DBcol'=>'memExpDate'/*,'endOfDay'=>1*/));
				$GLOBALS['db__memExpired']=$GLOBALS['db__memExpDate']<time()?1:0; //update expired value
				if($GLOBALS['db__memExpDate']!=$_SESSION['oldValues']['memExpDate']){$GLOBALS['db__memExpAlert']=0;} //reset expiration alert if expiration date has changed
			}else{
				//make sure the membership months are clean
				if($GLOBALS['db__memMonths']){
					$origMonths=explode(',',$GLOBALS['db__memMonths']); $GLOBALS['db__memMonths']=""; $memMonths=array();
					foreach($origMonths as $month){if($month=strtotime(trim($month))){$memMonths[]=date("Y-m",$month);}}
					$GLOBALS['db__memMonths']=implode(',',array_unique($memMonths));
				}
				//add membership between specified dates if indicated
				if($GLOBALS['db__addMemMonths']){
					dbDateProcess(array('DBcol'=>'addMemStartMonth','isInt'=>1));			
					dbDateProcess(array('DBcol'=>'addMemEndMonth','isInt'=>1));	
					$newMonths=returnMonths($GLOBALS['db__addMemStartMonth'],$GLOBALS['db__addMemEndMonth'],1);	
					//if any new months were generated, splice them into the existing member access months
					if(count($newMonths)>0){
						if($GLOBALS['db__memMonths']){$newMonths=array_merge(explode(',',$GLOBALS['db__memMonths']),$newMonths);}
						sort($newMonths);
						$GLOBALS['db__memMonths']=implode(',',array_unique($newMonths));
						$GLOBALS['db__memExpAlert']=0; //also reset any expiration alert since new time has been added
					}
				}
				//if the last membership month is LESS THAN the current month, set memExpired to 1, likewise if the last month is EQUAL TO OR GREATER THAN the current month, set memExpired=0
				$GLOBALS['db__memExpired']=1;
				if($GLOBALS['db__memMonths']){
					$memMonths=explode(',',$GLOBALS['db__memMonths']);
					$endMonthTime=strtotime($memMonths[count($memMonths)-1]);
					$curMonthTime=strtotime(date("Y-m",time()));
					if($endMonthTime>=$curMonthTime){$GLOBALS['db__memExpired']=0;}
				}
				//unset any values meant to add membership months
				unset($GLOBALS['type__addMemMonths']);
				unset($GLOBALS['db__addMemMonths']);
				unset($GLOBALS['type__addMemStartMonth']);
				unset($GLOBALS['db__addMemStartMonth']);
				unset($GLOBALS['type__addMemEndMonth']);
				unset($GLOBALS['db__addMemEndMonth']);
			}	
			//send membership approval email if this user has an active membership, and it was just newly marked as approved
			if(accessData('accountMembershipApprovalReq') && $GLOBALS['db__eAdd'] && !$_SESSION['oldValues']['memApproved'] && $GLOBALS['db__memApproved']==1 && $GLOBALS['db__memExpired']!=1){
				//continue if NOT using an alternate table, OR if the current membership type in the alternate table requires approval and thus should trigger an initial approval email
				if(!accessData('accountMembershipOptsDB') || ($GLOBALS['db__memID'] && $memLevels[$GLOBALS['db__memID'].'_']['approvalReq'])){
					#error_log('trigger membership approval email');
					$memTitle=($GLOBALS['db__memID']?$memLevels[$GLOBALS['db__memID'].'_']['title'].' ':'').'Membership';
					$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : ".$memTitle." Approved"/*.date("n/j/y")*/;
					$GLOBALS['Recipient']=decryptData(accessData('encstr'),$GLOBALS['db__eAdd']);
					$GLOBALS['Message'].='Hi'.($GLOBALS['db__firstName']?' '.$GLOBALS['db__firstName']:'').",\n\n";
					$GLOBALS['Message'].='Your '.$_SERVER['HTTP_HOST']." ".$memTitle." account has been approved.\n\nYou can access your account here:\n\n".siteHostURL()."?acctlogin=1";
					$GLOBALS['Message'].="\n\n\nThank you!";
					$mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
				}
			}
		} //CLOSE membership processing
			
		//add processing here to encrypt the credit card number, type and password so that the real password must be entered in order for these to be unencrypted
		//thus we DONT store the actual password, but rather the encrypted version of the password 	
			
		//process file uploads - create an array of sub-arrays with file upload instructions
		if(accessData('accountsProfileImg')){
			$uploadList=array();
			$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
			//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
			$processOK=dbFileProcessSetup($uploadList);
		}
		
		//remove any files that may have been deleted from the documents multi-file column
		removeSingleMultiFileUploads("documents",0);
		
		//see if documents have been altered and an alert should be sent to this user
      documentsUpdateAlert("documents");
		
		/*END CUSTOM CODE*/
		//include any custom processing if requested
		if($customProcess){customRecordEdit($getData);}
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		if($categorized && $showDispOrder && !$subscriptionCats && !$multiCats){dispOrderProcess(array('multiLevel'=>$categorized?1:0));}
		//update remote newsletter subscription
		if($GLOBALS['db__eAdd'] && $GLOBALS['saved_newsletter']!=$GLOBALS['db__newsletter']){#error_log('check newsletter subscription update popup, '.decryptData(accessData('encstr'),$GLOBALS['db__eAdd']));
			subscriptionPostProcess((!$GLOBALS['db__newsletter']?'un':'').'subscribe',decryptData(accessData('encstr'),$GLOBALS['db__eAdd']),$GLOBALS['db__firstName'],$GLOBALS['db__lastName'],'newsletter');
		}
		//include any custom processing if requested
		if($customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; 
		if($onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		if($categorized && ($subscriptionCats || $multiCats)){$returnData.=assocProcess(array('category'));} //process assoc categories
		//include any custom processing if requested
		if($customProcess){
			#$customReturnData.=customRecordEdit($getData);
			$returnData.=customRecordEdit($getData);
			#THIS MOD IS NO LONGER NEEDED AND MAY BREAK OTHER NEEDED RETURN PROCESSES
			#if($customReturnData){
			#	//since we may have multiple assocs to update - remove the 'return' strings from them, so that they all execute
			#	$returnData=str_replace("return","",$returnData.$customReturnData)."\nreturn true;\n";
			#}
		}
	break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $subCats, $multiSubCats, $customProcess; //standard globals
	global $catTitle, $catTitlePlr, $maPswd, $subscriptionsActive, $subscriptionCats, $userData, $memLevels, $assocForms, $fSetupData, $txtMsgs, $memTitle;
	switch($getData){
	
	case 'booleanPostUpdate':
		global $updateBoolean, $bVal, $ckUpRow;
		//complete newsletter subscription processing IF a subscription change has been made (offsite subscription update and signup confirmation email)
		if($bVal[1]=='newsletter'){#error_log('check newsletter subscription update');
			#error_log((!$bVal[2]?'un':'').'subscribe: '.decryptData(accessData('encstr'),$ckUpRow['eAdd']).' - '.$ckUpRow['firstName'].' - '.$ckUpRow['lastName'].' - newsletter');
			subscriptionPostProcess((!$bVal[2]?'un':'').'subscribe',decryptData(accessData('encstr'),$ckUpRow['eAdd']),$ckUpRow['firstName'],$ckUpRow['lastName'],'newsletter');
		}
	break;
	
	case 'title':
		if(!accessData('accountsSubscriptionsOnly')){$returnData=tableStatsDisplay(array('approved'=>1,'title'=>'Inactive'));}
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//provide a mechanism to quickly delete all saved user payment data
		if(accessData('saveUserPmtData')){
			ob_start(); ?>
			<div><a href="javascript:clearSavedPmtData();" class="adminAlertBtn">Clear all saved payment data</a></div>
			<input type="hidden" name="clearAllPmtData" id="clearAllPmtData" value="0" />
			<script type="text/javascript">
				function clearSavedPmtData(){
					if(confirm("Are you sure you want to clear all saved payment data?")){
						$("#clearAllPmtData").val(1);
						document.tableForm.submit();
					}
				}
			</script>
			<?php $returnData.=ob_get_clean();
			if(intval(strip_tags($_REQUEST['clearAllPmtData']))==1){  #clear all saved payment data
				#$cRes=processDB('query',"UPDATE `_usracts` SET `pmt`='' WHERE `pmt`!=''");
				$cRes=processDB('query',"UPDATE `_usracts` SET `pmt`='',`apmt`=''");
				ob_start(); ?><script type="text/javascript">alert("All user payment data has been cleared");</script><?php $returnData.=ob_get_clean(); 
			}
		}
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		if($customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'pageControls':
	break;
	
	
	case 'delete':
		//include any custom processing if requested
		if($customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Acct ID','type'=>'dbField','column'=>'id','exact'=>1,'csv'=>1); //csv allows multiple IDs in a single search - used by MAS
		$returnData[]=array('title'=>'Email Address','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
		$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'firstName');
		$returnData[]=array('title'=>'Last Name','type'=>'dbField','column'=>'lastName');
		if($txtMsgs){
			$returnData[]=array('title'=>'Text Number','type'=>'dbField','column'=>'txtMsgNum');
			$returnData[]=array('title'=>'Text Opt In','type'=>'dbSelect','column'=>'txtMsgOptIn','boolean'=>1,'hasContent'=>1);
			$returnData[]=array('title'=>'Text Opt Out','type'=>'dbSelect','column'=>'txtMsgOptOut','boolean'=>1,'hasContent'=>1);
		}
		if(accessData('accountsUserName')){
			$returnData[]=array('title'=>'Username','type'=>'dbField','column'=>'userName','encryptKey'=>accessData('encstr'));
		}
		if(accessData('accountsCorp')){
         if(accessData('accountsCorpEmail')){$returnData[]=array('title'=>'Business Email','type'=>'dbField','column'=>'beAdd','encryptKey'=>accessData('encstr'));}
         if(!accessData('accountsCorpSkipName')){$returnData[]=array('title'=>'Company','type'=>'dbField','column'=>'company');}
			if(accessData('accountsTaxID')){$returnData[]=array('title'=>'Tax ID','type'=>'dbField','column'=>'taxID');}
		}
		if(!accessData('accountsBasic')){
			#$returnData[]=array('title'=>'Phone','type'=>'dbField','column'=>'phone');
			$returnData[]=array('title'=>'Zip Code','type'=>'dbField','column'=>'zip','encryptKey'=>accessData('encstr'));
			$returnData[]=array('title'=>'State','type'=>'dbSelect','selectList'=>selectLists('state','statesprovincesInt','','retarray',0),'column'=>'state');
			if(accessData('accountsIntl')){
				$returnData[]=array('title'=>'Country','type'=>'dbSelect','column'=>'country');
			}
			#if(accessData('estoreActive') && accessData('txnUserAccts')){
			#	$returnData[]=array('title'=>'Shipping State','type'=>'dbSelect','selectList'=>selectLists('state','statesprovincesInt','','retarray',0),'customPrefix'=>':"','customSuffix'=>'";s:','column'=>'shipping');
			#}
		}
		
		//include any custom processing if requested
		if($customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		//include membership months if available
		if(accessData('accountMemberships')){
         if(accessData('accountMembershipTrackStart')){
            $returnData[]=array('title'=>'Start Date','type'=>'dbDateSpan','column'=>'memStartDate','isInt'=>1);
         }
			if(accessData('accountMembershipOptsDB')){
				$returnData[]=array('title'=>$memTitle,'type'=>'dbSelect','column'=>'memID','checkTable'=>accessData('accountMembershipOptsDB'),'checkCol'=>'id','dispCol'=>'title');
			}else{
				$returnData[]=array('title'=>$memTitle,'type'=>'dbSelect','column'=>!accessData('accountMembershipTrackMonths')?'memExpDate':'memMonths','boolean'=>1,'hasContent'=>1);
			}
         if(strpos(accessData('accountMembershipRenewalType'),'auto')!==false){ //JSD
            $returnData[]=array('title'=>'Member Auto Renew','type'=>'dbSelect','column'=>'memAutoRenewActive','boolean'=>1);
         }
		}

		if(accessData('estoreActive') && accessData('txnUserAccts')){
			if(accessData('accountWishList')){$returnData[]=array('title'=>'Wish List','type'=>'dbSelect','column'=>'wishList','csv'=>1,'checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title','sort'=>1);}
			if(accessData('estoreSetup','promosActive')){$returnData[]=array('title'=>'Used Promos','type'=>'dbSelect','column'=>'usedPromoCodes','csv'=>1,'csvDelimiter'=>'|','sort'=>1);}
			if(accessData('accountEstoreItemAssoc')){$returnData[]=array('title'=>'Product','type'=>'dbSelect','column'=>'estoreItems','assoc'=>1,'checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title','customPrefix'=>':"','customSuffix'=>'";s:','sort'=>1);}
			$returnData[]=array('title'=>'Order&nbsp;Dates','type'=>'customDateSpan','column'=>'purchaseDateRange','isInt'=>1);
		}
		
		#$returnData[]=array('title'=>'Email Address','type'=>'dbField','column'=>'eAdd');
		if($categorized){
			if($subscriptionCats){
				$returnData[]=array('title'=>$catTitle.'&nbsp;&nbsp;<br>Categories','type'=>'dbSelect','column'=>'category','assoc'=>1,'checkTable'=>'_categories','checkCol'=>'id',
				'dispCol'=>'title','condCol'=>'group','condVal'=>$categorized,'sort'=>1/*'checkTableOrderBy'=>'title','checkTableOrderDir'=>'ASC'*/);
			}else{
				$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title');
			}
		}
		if($subCats){
			if($multiSubCats){$returnData[]=array('title'=>'Sub Categories','type'=>'dbSelect','column'=>'subcategory','csv'=>1/*,'selectFilters'=>array('userID'=>$_SESSION['userProfile']['userRecID'])*/);}
			else{$returnData[]=array('title'=>'Sub Category','type'=>'dbSelect','column'=>'subcategory');}
		}
		if($subscriptionsActive){
			foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){
				if(strpos($sOpt,'|')===false){$returnData[]=array('title'=>$sTitle,'type'=>'dbSelect','column'=>$sOpt,'boolean'=>1);}
			}
		}
		$returnData[]=array('title'=>'Signup Dates','type'=>'dbDateSpan','column'=>'joined','isInt'=>1);
		#$returnData[]=array('title'=>'Newsletter','type'=>'dbSelect','column'=>'newsletter','boolean'=>1);
		#$returnData[]=array('title'=>'Blog','type'=>'dbSelect','column'=>'blog','boolean'=>1);
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Oh Snap<br />Active Contestants','type'=>'dbSelect','column'=>'OScontestant','boolean'=>1);
		#$returnData[]=array('title'=>'Oh Snap&nbsp;<br>Submission Date','type'=>'dbDateSpan','column'=>'OSsubmitDate');
		if(!accessData('accountsSubscriptionsOnly')){$returnData[]=array('title'=>'Acct Active','type'=>'dbSelect','column'=>'approved','boolean'=>1);}
		//$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1,'emailOnlyOpt'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData="id";#"joined";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		#$headerList=array('Name'=>'lastName','Email'=>'eAdd','Birthday'=>'birthday','Mailing List'=>'optIn','Approved'=>'approved');
		$headerList=array();
		if(accessData('accountsShowID')||$_SESSION['sitePanels']['_usracts']['accountsShowID']){$headerList['ID']='id';}
		if(!$_SESSION['sitePanels']['_usracts']['hideSignupCol'] && accessData('acctPanelShowSignup')){$headerList['Signup']='joined';}
		#if($categorized && !$subscriptionCats){$headerList['Categor'.($multiCats?'ies':'y')]=0;}
		#if($subCats){$headerList['Subcategor'.($multiCats?'ies':'y')]=0;}
		if($categorized && !$subscriptionCats/*||$multiCats*/){
			$headerList[($multiCats?'Categories':'Category').
			($subCats?'<span class="bodySmallBlue" style="display:block;margin-top:3px;padding-top:1px;border-top:1px solid rgb(210,210,210);">sub&nbsp;categor'.($multiSubCats?'ies':'y').'</span>':'')]=0;
		}
		if(accessData('accountsProfileImg') && accessData('acctPanelShowImg')){$headerList['Image']=0;}
		if($_SESSION['sitePanels']['_usracts']['combineNameEmailDisplay']){
			$headerList['Name / Email'.(accessData('accountsUserName')?'<div style="color:#777;font-weight:normal;">[Username]</div>':'')]='lastName';
		}else{
			$headerList['Name']='lastName';
			$headerList['Email']=0;
		}

		if($txtMsgs){
			$headerList['Text Number']=0;
			$headerList['Text Status']=0;
		}
		
		if(!accessData('accountsBasic')){
			if($_SESSION['sitePanels']['_usracts']['combineContactDisplay']){
				$headerList['Contact<br />Info']=0;
			}else{
				$headerList['Phone'.(accessData('accountsAltPhone')?'<div style="color:#888;font-weight:normal;">Alt Phone</div>':'')]=0;
				if(accessData('acctPanelShowAddress')){$headerList['Address']=0;}
				if(accessData('accountsCorp') && accessData('acctPanelShowBusiness') && (accessData('accountsCorpSeparate') || !accessData('accountsCorpSkipName'))){#error_log('jere');
					if(accessData('accountsCorpSeparate')){$headerList=array_merge($headerList,array('Business'=>''));}
					else{$headerList=array_merge($headerList,array('Company'=>'company'/*,'Tax ID'=>'taxID'*/));}
				}
			}
		}elseif(accessData('accountsCorp')){ //basic accounts can still have a company name
			$headerList=array_merge($headerList,array('Company'=>'company'/*,'Tax ID'=>'taxID'*/));
		}

      if(accessData('accountCustomFields') && accessData('accountCustomFieldsTableShow')){ //6-6-23 DBH optional extra custom fields
         foreach(accessData('accountCustomFields') as $ak => $av){$headerList[$av]=$ak;}
      }
		
		if($userData){$headerList[$userData[1]]=0;}
		
		if($assocForms){$headerList['Online<br />Forms']=0;}
		
		if(accessData('accountsFiles')){$headerList['File<br />Uploads']=0;}
		
		//include any custom processing if requested
		if($customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
		if(accessData('accountMemberships')){$headerList[$memTitle]=0;}
		
		if(accessData('accountWishList') && accessData('txnUserAccts')){$headerList['Wish<br />List']='wishList';}
		if(accessData('accountEstoreItemAssoc') && table_exists('_estore_items')){$headerList['Products']=0;}
		if(table_exists('_estore_transactions') && accessData('txnUserAccts') && !accessData('gatewayTransactionsDisplay')){
			$headerList[(accessData('estoreActive')?'Orders':'').(accessData('eDonationsActive')?(accessData('estoreActive')?'/<br />':'').'Donations':'')]=0;
			if(accessData('estoreSetup','promosActive')&&!$_SESSION['sitePanels']['_usracts']['hidePromoDisplay']){$headerList['Promos<br />Used']=0;/*'usedPromoCodes';*/}
		}
		if($subscriptionCats){
			$headerList[($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['newsletter'].'<br />').$catTitlePlr]=0;
		}
		if(is_array($_SESSION['sitePanels']['enewsletters'])){$headerList['Email<br />Stats']=0;}

		//include any custom processing if requested
		if($customProcess){
         if($headerAddl=customRecordsDisplay('header_boolean_opts')){$headerList=array_merge($headerList,$headerAddl);}
      }

		if($subscriptionsActive){
			foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){$headerList[$sTitle.($sOpt=='newsletter'&&$categorized?'<br />Active':'')]=strpos($sOpt,'|')===false?$sOpt:0;}
		}
		if(!accessData('accountsSubscriptionsOnly')){$headerList['Account<br />Active']='approved';}
		if(accessData('accountApprovalReq')){$headerList['Approve/Deny<br />Email Message<!--<div style="font-size:10px;color:#0e4fd3;font-weight:normal;">(toggles acct active)</div>-->']=0;}
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;

	case 'content':
		#$returnData.=cellDisplay(array('data'=>date("n/j/y - g:i a",$row["joined"])));
		if(accessData('accountsShowID')||$_SESSION['sitePanels']['_usracts']['accountsShowID']){$returnData.=cellDisplay(array('data'=>$row["id"]));}
		if(!$_SESSION['sitePanels']['_usracts']['hideSignupCol'] && accessData('acctPanelShowSignup')){$returnData.=cellDisplay(array('data'=>date("n/j/y",$row["joined"])));}
		
		if($categorized && !$subscriptionCats/*||$multiCats*/){
			$returnData.=categoryDisplay(array('data'=>$row["category"],'addl'=>($subCats&&$row['subcategory']?($multiSubCats?str_replace(",","<br />",$row["subcategory"]):$row["subcategory"]):'')));
		}
		
		if(accessData('accountsProfileImg') && accessData('acctPanelShowImg')){$returnData.=filePreviewDisplay($row["myimg_1"],1);}
		
		if($_SESSION['sitePanels']['_usracts']['combineNameEmailDisplay']){
			$eAdd="";
			if($row["eAdd"]){$eAdd=decryptData(accessData('encstr'),$row['eAdd']); $eAdd='<a href="mailto:'.$eAdd.'" class="bodySmallHot" style="font-weight:normal;text-decoration:none;">'.$eAdd.'</a>';}
			if(accessData('accountsUserName') && $row["userName"]){$usrNm=decryptData(accessData('encstr'),$row['userName']);}

         $uStr=$row["firstName"].' '.$row["lastName"].($eAdd?'<div style="padding-top:3px;">'.$eAdd.'</div>':'').($usrNm?'<div style="padding-top:3px;color:#777;font-weight:normal;">['.$usrNm.']</div>':'').
         (!empty($_SESSION['sitePanels']['_usracts']['nameShowCountry'])&&!empty($row['country'])&&$row['country']!='-- Select One --'?'<div class="bodySmallBlue" style="margin-top:3px;padding-top:3px;border-top:1px solid #ccc;">'.$row['country'].'</div>':''); //6-13-25 SMEI

			$returnData.=cellDisplay(array('data'=>$uStr,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBold'));
		
		}else{
			$returnData.=cellDisplay(array('data'=>$row["firstName"].' '.$row["lastName"],'showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["eAdd"],'decrypt'=>1,'isEmail'=>1,'showNone'=>1,'class'=>'bodySmallHot'));
		}

		if($txtMsgs){
			$returnData.=cellDisplay(array('data'=>$row["txtMsgNum"],'showNone'=>1,'useGray'=>1));
			$txtStatMsg=$row["txtMsgOptOut"]?'Opt-Out<div class="divDivider">'.date("n/j/y",$row["txtMsgOptOut"]).'</div>':($row["txtMsgOptIn"]?'Opt-In<div class="divDivider">'.date("n/j/y",$row["txtMsgOptIn"]).'</div>':'n/a');
			$txtStatClass=$row["txtMsgOptOut"]?"bodySmallRed":($row["txtMsgOptIn"]?'bodySmallGreen':'bodySmallLiteGray');
			$returnData.=cellDisplay(array('data'=>$txtStatMsg,'showNone'=>1,'useGray'=>1,'class'=>$txtStatClass));
		}
		
		if(!accessData('accountsBasic')){
			//prep all possible account contact info here regardless of current display prefs
			$tele=($row["phone"]?($_SESSION['sitePanels']['_usracts']['combineContactDisplay']?'tel: ':'').$row["phone"]:'').
			(accessData('accountsAltPhone')&&$row["altPhone"]?'<div style="border-top:1px solid #ddd;padding-top:4px;margin-top:4px;color:#666;">'.($_SESSION['sitePanels']['_usracts']['combineContactDisplay']?'alt: ':'').$row["altPhone"].'</div>':'');
			#$tele.=$row["fax"];
			
			$addressData=($row['address']?str_replace("\r\n","<br />",$row['address']).'<br />':'').($row['city']?$row['city'].', ':'').($row['state']?$row['state'].' ':'').$row['zip'].($row['country']&&$row['country']!='US'&&$row['country']!='United States'?'<br />'.$row['country']:'');
				
			$beAdd="";
			if($row["beAdd"]){$beAdd=decryptData(accessData('encstr'),$row['beAdd']); $beAdd='<a href="mailto:'.$beAdd.'" class="bodySmallHot" style="font-weight:normal;text-decoration:none;">'.$beAdd.'</a>';}
			
			$corpData1=($row['position']?$row['position'].'<br />':'').($row['company']?$row['company'].'<br />':'');
			$corpData2=($row['website']?$row['website'].'<br />':'').($beAdd?$beAdd.'<br />':'').($row['bPhone']?$row['bPhone'].'<br />':'');
			$corpData3=($row['bAddress']?str_replace("\r\n","<br />",$row['bAddress']).'<br />':'').($row['bCity']?$row['bCity'].', ':'').
			($row['bState']?$row['bState'].' ':'').$row['bZip'].($row['bCountry']&&$row['bCountry']!='US'&&$row['bCountry']!='United States'?'<br />'.$row['bCountry']:'');
			
			$corpData=$corpData1.($corpData1&&$corpData2?'<hr style="border:none;border-top:1px solid #ccc;" />':'').$corpData2.(($corpData1||$corpData2)&&$corpData3?'<hr style="border:none;border-top:1px solid #ccc;" />':'').$corpData3;
			
			$corpDataSimple=$row["company"];
			
			if($row['taxID']){
				$taxID='<br /><span style="font-size:9px;color:#666;">Tax ID: '.$row['taxID'].'</span>';
				$corpData.=$taxID; $corpDataSimple.=$taxID;
			}
		
			//now display contact info as needed
			if($_SESSION['sitePanels']['_usracts']['combineContactDisplay']){
				$combineData="";
				if($tele||$addressData){$combineData.='<div style="background:#eee;font-weight:bold;padding:3px;margin-bottom:5px;text-align:center;">Personal</div>'.$tele.($tele&&$addressData?'<hr style="border:none;border-top:1px solid #ccc;" />':'').$addressData;}
				if($corpData){$combineData.='<div style="background:#eee;font-weight:bold;padding:3px;margin:5px 0px;text-align:center;">Business</div>'.$corpData;}
				$returnData.=cellDisplay(array('data'=>$combineData,'showNone'=>1,'useGray'=>1,'style'=>'white-space:nowrap;','collapsableMenu'=>1));
			}else{
				$returnData.=cellDisplay(array('data'=>$tele,'showNone'=>1,'useGray'=>1,'style'=>'white-space:nowrap;','collapsableMenu'=>accessData('accountsCorpSeparate')?1:0));
				if(accessData('acctPanelShowAddress')){
					//show address data in collapsing div
					$returnData.=cellDisplay(array('data'=>$addressData,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));
				}
				
				if(accessData('accountsCorp') && accessData('acctPanelShowBusiness') && (accessData('accountsCorpSeparate') || !accessData('accountsCorpSkipName'))){
					if(accessData('accountsCorpSeparate')){
						//show corporate data in collapsing div
						$returnData.=cellDisplay(array('data'=>$corpData,'showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));
					}else{
						$returnData.=cellDisplay(array('data'=>$corpDataSimple,'showNone'=>1,'useGray'=>1));
					}
				}
			}
		}elseif(accessData('accountsCorp')){ //basic accounts can still have a company name
			$returnData.=cellDisplay(array('data'=>$row["company"],'showNone'=>1,'useGray'=>1,'collapsableMenu'=>0));
		}
		
      if(accessData('accountCustomFields') && accessData('accountCustomFieldsTableShow')){ //6-6-23 DBH optional extra custom fields
         foreach(accessData('accountCustomFields') as $ak => $av){
            $returnData.=cellDisplay(array('data'=>nl2br($row[$ak]),'showNone'=>0,'useGray'=>1,'collapsableMenu'=>0));
         }
      }
		
		if($userData){$returnData.=cellDisplay(array('data'=>nl2br($row["userData"]),'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
		
		if($assocForms){
			$fList=prepAssocForms($row);
			$returnData.=cellDisplay(array('data'=>$fList,'showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));
		}
		
		
		if(accessData('accountsFiles')){
			$returnData.=multiFileUploadDisplay(array('data'=>$row['documents'],'showDownload'=>1,'showThumbnails'=>0,'showNone'=>0,'useGray'=>1,'collapsableMenu'=>1,'align'=>$row['documents']?'left':'center','smThumb'=>1));
		}
		
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordsDisplay($getData);}
		
		if(accessData('accountMemberships')){
			$memData="";
			//if an alternate membership setup table is being used, also include the name of the current membership
			if(accessData('accountMembershipOptsDB')){
				if($row['memExpDate'] && $row['memID']){
					#$mRow=processDB('queryAssoc',("SELECT * FROM `".accessData('accountMembershipOptsDB')."` WHERE `id`='".$row['memID']."' LIMIT 1")); 
					$memData.=$memLevels[$row['memID'].'_']['title'];
					if($memLevels[$row['memID'].'_']['duration']!='lifetime'){$memData.='<div class="bodySmall'.($row['memExpDate']<time()?'Red':'Green').'" style="border-top:1px dashed #ccc;margin-top:3px;padding-top:2px;">exp: '.date("n/j/y",$row['memExpDate']).'</div>';}
					if(!$row['memApproved']){$memData.='<div class="bodySmallRed" style="border-top:1px dashed #ccc;margin-top:3px;padding-top:2px;">not approved</div>';}
				}
			}elseif(accessData('accountMembershipTrackMonths')){
				if($row['memMonths']){
					$memMonths=explode(',',$row['memMonths']); //make sure the memMonths are sorted in ascending order - with the most recent member month in the first position
					sort($memMonths);
					$memData.=date("M Y",strtotime($memMonths[count($memMonths)-1]));
				}
			}elseif($row['memStartDate']||$row['memExpDate']){
            if($row['memStartDate'] && accessData('accountMembershipTrackStart')){
               $memData.='Start:&nbsp;'.date("n/j/y",$row['memStartDate']);
            }
				if($row['memExpDate']){$memData.='<div class="bodySmall'.($row['memExpDate']<time()?'Red':'Green').($memData?' divDivider':'').'">'.(accessData('accountMembershipTrackStart')?'Exp:&nbsp;':'').date("n/j/y",$row['memExpDate']).'</div>';}
			}
         $memClass='bodySmallBlue';
         if(strpos(accessData('accountMembershipRenewalType'),'auto')!==false && $row['memAutoRenewActive']){
				$memData.='<div style="padding-top:3px;font-weight:normal;">Auto Renewing</div>'; $memClass='bodySmallBoldBlue';
			}
			//now display any membership data
			$returnData.=cellDisplay(array('data'=>$memData,'showNone'=>0,'useGray'=>1,'class'=>$memClass));
		}
		
		if(accessData('accountWishList') && accessData('txnUserAccts')){
			$returnData.=assocListDisplay($row["wishList"],1,array('collapsableMenu'=>1,'csv'=>',','checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title'/*,'checkDB'=>'hfahealth_cms_db'*/));
		}
		
		if(accessData('accountEstoreItemAssoc') && table_exists('_estore_items')){
			$returnData.=estoreAssocItemsSetup();
		}
		
		if(table_exists('_estore_transactions') && accessData('txnUserAccts') && !accessData('gatewayTransactionsDisplay')){
			$oText="";
			$pRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE `acctID`='".$row['id']."' AND `pmtType`='order' AND`deleted`!='1' AND `pmtStatus`!='unconfirmed'");
			$orders=processDB('rowCt',$pRes);
			//also check older format txn_history table if it exists
			$oldOrders=0;
			if(table_exists('txn_history')){
				$ckRes=processDB('query',"SELECT `id` FROM `txn_history` WHERE `user_id`='".$row['id']."'");
				$oldOrders=processDB('rowCt',$ckRes);
			}
			//if new or old orders exist, show an order count
			if($orders>0||$oldOrders>0){$oText.='<div class="bodySmallBlue">'.($orders+$oldOrders).' Order'.($orders+$oldOrders!=1?'s':'').'</div>';}
			//show donation count if available
			$pRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE `acctID`='".$row['id']."' AND `pmtType`='donation' AND`deleted`!='1' AND `pmtStatus`!='unconfirmed'");
			$donations=processDB('rowCt',$pRes);
			if($donations>0){$oText.='<div class="bodySmallBlue">'.$donations.' Donation'.($donations!=1?'s':'').'</div>';}
			if($orders>0||$donations>0){
				#$rLink='/_libs/access_router.php?emlnk=1&accessArea=adminPanels&openNavFS=0&defAdminPanel=_estore_transactions&curPage=1&newFilters=1&filterShowRows=1000&filter__acctID='.$row['id'].'&userID='.$_SESSION['userID'].'&userPswd='.$_SESSION['userPswd'];
				$rLink='/_libs/panel_setup.php?accessArea=adminPanels&newPanel=_estore_transactions&curPage=1&newFilters=1&filterShowRows=1000&filter__acctID='.$row['id'].'&updateTopNav=1';
				$oText.='<div><a class="bodySmallHot" href="'.$rLink.'" style="text-decoration:none;"><span style="text-decoration:underline;">Show</span> &#x203a;</a></div>';
			}
			$returnData.=cellDisplay(array('data'=>$oText,'showNone'=>0,'useGray'=>1/*,'class'=>'bodySmallBold'*/));
		
			if(accessData('estoreSetup','promosActive')&&!$_SESSION['sitePanels']['_usracts']['hidePromoDisplay']){
				$pCodes=implode("<br />",explode("|",$row['usedPromoCodes']));
				$returnData.=cellDisplay(array('data'=>$pCodes,'showNone'=>0,'useGray'=>1,'class'=>'bodySmallBlue','collapsableMenu'=>1));
			}
		}
		
		/*if(accessData('accountMembershipApprovalReq')){
			if($memData){
				$returnData.=booleanToggleDisplay(array('DBcol'=>'memApproved','bkgd'=>0,'reverse'=>0));
			}else{
				$returnData.=cellDisplay(array('data'=>'','showNone'=>1,'useGray'=>1,'class'=>''));
			}
		}*/
		
		if($subscriptionCats){
			$returnData.=assocListDisplay($row["category"],1,array('collapsableMenu'=>accessData('accountsSubscriptionsOnly')?0:1,'checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title'/*,'checkDB'=>'hfahealth_cms_db'*/));
		}
		
		if(is_array($_SESSION['sitePanels']['enewsletters'])){
			$stats="--";
			if($row["sends"]||$row["opens"]||$row["fails"]/*||$row["forwards"]*/){
				$sends=$row["sends"]?explode(',',$row["sends"]):array();
				$opens=$row["opens"]?explode(',',$row["opens"]):array();
				#$forwards=$row["forwards"]?explode(',',$row["forwards"]):array();
				$fails=$row["fails"]?explode(',',$row["fails"]):array();
				$stats='<div class="bodySmallDarkOrange">sends: '.count($sends).'</div><div class="bodySmallGreen">opens: '.count($opens).'</div>';
				#$stats.='<div class="bodySmallGreen">forwards: '.count($forwards).'</div><div class="bodySmallRed">fails: '.count($fails).'</div>';
				$stats.='<div class="bodySmallRed">fails: '.count($fails).'</div>';
				$stats.='<a href="javascript:top.goURL(\'/_panels/admin/_enewsletters_stats.php?tbl='.$curPanel.'&rID='.$row['id'].'\',\'popup\',300,200,1,1);" 
				class="bodySmallHot" style="display:block;margin-top:4px;padding-top:3px;border-top:1px dashed #ccc;font-weight:normal;">show details</a>';
			}
			$returnData.=cellDisplay(array('data'=>'<div style="padding:0px 3px 0px 3px;">'.$stats.'</div>','align'=>$stats=='--'?'center':'left','style'=>'white-space:nowrap;','class'=>$stats=='--'?'bodySmallLiteGray':'',
			'collapsableMenu'=>accessData('accountsSubscriptionsOnly')?0:1));
		}
		
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordsDisplay('content_boolean_opts');}
		
		if($subscriptionsActive){
			foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $sOpt=>$sTitle){
				if(strpos($sOpt,'ref|')===0){ //this is a container for numerous subscriptions to journal entries - initially setup for TRAINING LEADERS INTERNATIONAL
					$sOpt=explode('|',$sOpt); $sOpts=explode('~',$row[$sOpt[1]]); $sDisp="";
					foreach($sOpts as $cOpt){
						$cOpts=explode('.',substr($cOpt,1));
						if($opRow=processDB('queryAssoc',("SELECT * FROM `".$cOpts[0]."` WHERE `id`='".$cOpts[1]."' LIMIT 1"))){
							$sDisp.='<div style="margin-bottom:5px;"><strong>'.ucwords($cOpts[0]).'</strong> : '.($opRow['title']?$opRow['title']:$opRow['name']).'</div>';
						}
					}
					$returnData.=cellDisplay(array('data'=>$sDisp,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));
				}else{
					$returnData.=booleanToggleDisplay(array('DBcol'=>$sOpt,'bkgd'=>1,'reverse'=>0));
				}
			}
		}
				
		if(!accessData('accountsSubscriptionsOnly')){
			$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		}
		
		if(accessData('accountApprovalReq')){
			if(!$row['acctRequested']){
				$emHTML='n/a'; $emClass='bodySmallLiteGray';
			}else{
				$emClass='bodySmallBlue';
				//show sent or not sent message
				$emHTML='<span class="bodySmall'.($row['statusMsgSent']?'Green':'Red').'">-- '.($row['statusMsgSent']?'Sent on '.date('n/j/y',$row['statusMsgSent']):'Never Sent').' --</span>';
					
				$emPop="javascript:top.goURL('/_panels/admin/_email_composer.php?rt=em&tbl=_usracts&id=".$row['id']."&act=approved','subPop',550,400,1,0);";
				$emHTML.='<div style="padding-top:5px;width:100%;clear:both;">
				<a href="'.$emPop.'" class="bodySmallHot" style="font-weight:normal;text-decoration:none;"
				onmouseover="imageSwap(\'enter\',\'emailBtn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'emailBtn_'.$row['id'].'\');"><img 
				src="/_images/shared/icon_emailSm_norm.png" id="emailBtn_'.$row['id'].'" class="handCursor" style="float:left;margin-right:5px;" /><span style="float:left;">Approval Email</span></a></div>';
				
				$emPop="javascript:top.goURL('/_panels/admin/_email_composer.php?rt=em&tbl=_usracts&id=".$row['id']."&act=denied','subPop',550,400,1,0);";
				$emHTML.='<div style="padding-top:5px;width:100%;clear:both;">
				<a href="'.$emPop.'" class="bodySmallHot" style="font-weight:normal;text-decoration:none;"
				onmouseover="imageSwap(\'enter\',\'emailBtn2_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'emailBtn2_'.$row['id'].'\');"><img 
				src="/_images/shared/icon_emailSm_norm.png" id="emailBtn2_'.$row['id'].'" class="handCursor" style="float:left;margin-right:5px;" /><span style="float:left;">Denial Email</span></a></div>';
			}
			$returnData.=cellDisplay(array('data'=>$emHTML,'showNone'=>1,'useGray'=>1,'class'=>$emClass));
		}
		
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