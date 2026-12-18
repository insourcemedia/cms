<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

$adminPswdHash=accessData('adminPswdHash');
$adminAcctPub=!empty(accessData('adminConfig','adminAcctPubOpt'))?1:0;

if(!empty($_POST['upd'])){ //process ajax user password update
	if(empty($_POST['uid']) || intval($_POST['uid'])<1){print 'error|No user ID provided';exit;}
	if(empty($_POST['npw'])){print 'error|No new password provided';exit;}
	//check password strength if needed
   if(!empty($_SESSION['sitePanels']['_users']['strongPswdReq']) || !empty(accessData('adminConfig','strongPswdReq'))){
		$showMsg=strongAcctPswdCheck($_POST['npw']);
		if($showMsg){print 'error|'.str_replace('<br />',"\n",$showMsg);exit;} //exit here if password is too weak
	}
   $nPwdHash=hashValue(trim($_POST['npw']),1);
   if($nPwdHash==hashValue(decryptData(accessData('encstr'),($_SESSION['userPswd']??""),1),1)){
      print 'error|Your new password cannot be the same as your old password';exit;
   }
	$nPwdSave=$adminPswdHash?$nPwdHash:encryptData(accessData('encstr'),trim($_POST['npw']),1);
	$qStr="UPDATE `_users` SET `userPswd`='".escapeString($nPwdSave)."',`reqPwdReset`=0".
   ((!empty($_SESSION['sitePanels']['_users']['firstLoginPswdResetReq']) || !empty(accessData('adminConfig','firstLoginPswdResetReq')))?",`tStampPwdReset`=".time():"").
   (!empty(accessData('adminConfig','pswdResetInterval'))?",`lastPwdReset`=".time():"").
   " WHERE `id`=".intval($_POST['uid'])." LIMIT 1";
	#error_log($qStr);
	$q=processDB('query',$qStr);
	if(!$q){print 'error|Unable to update user password';exit;}
	else{
      $_SESSION['userPswd']=$nPwdSave;
		$_SESSION['userProfile']['reqPwdReset']=0;
		print 'success|Password updated successfully';exit;
	}
}

if(!empty($_POST['mfa'])){ //12-23-21 - MAS - process Multi-factor authentication update
	if(empty($_POST['uid']) || intval($_POST['uid'])<1){print 'error|No user ID provided';exit;}
	if(empty($_POST['mcd'])){print 'error|No authentication code provided';exit;}
	$uRow=processDB('queryAssoc',"SELECT * FROM `_users` WHERE `id`='".intval($_POST['uid'])."' LIMIT 1");
	$mfaAccess=$uRow['mfaAccess']?unserialize($uRow['mfaAccess'],['allowed_classes'=>false]):array(); //retrieve previously saved mfa access data, if any
	$uIP=$_SERVER['REMOTE_ADDR'];
	if(!array_key_exists($uIP,$mfaAccess)){print 'error|Authentication code not found';exit;}
	if(decryptData(accessData('encstr'),$mfaAccess[$uIP]['pwd'])!=alphaNumOnly($_POST['mcd'])){print 'error|Authentication code is incorrect';exit;}			
	//if still here, code match was found so update account
	unset($_SESSION['userProfile']['reqMfaPwd']);
	if(alphaNumOnly($_POST['mrm'])=='yes'){
		$mfaAccess[$uIP]['tStamp']=time();
		processDB('query',"UPDATE `_users` SET `mfaAccess`='".escapeString(serialize($mfaAccess))."',`mfaLastAuth`='".time()."' WHERE `id`='".intval($_POST['uid'])."' LIMIT 1");
	}
	print 'success|Thank you for authenticating';exit;
}


#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $customProcess, $adminPswdHash, $adminAcctPub;
	switch($getData){
	
	case 'input':
		ob_start(); 
		print dbFieldSetup(array('title'=>"Name",'DBcol'=>'userName','maxLength'=>50,'validate'=>1,'width'=>260,'noAutofill'=>1,'uniqueCheck'=>1));
		print dbFieldSetup(array('title'=>'Email','DBcol'=>'eAdd','width'=>260,'validate'=>1,'encryptKey'=>accessData('encstr'),'noAutofill'=>1,'uniqueCheck'=>1));
		print dbFieldSetup(array('title'=>accessData('userIDTitle'),'DBcol'=>'userID','maxLength'=>60,'width'=>260,'validate'=>1,'encryptKey'=>accessData('encstr'),'uniqueCheck'=>1,'noAutofill'=>1));
		if(accessData('loginFields')==2){
			$pwdExists=$recordID && $row['userPswd']?1:0;
			if($adminPswdHash){
				print dbFieldSetup(array('title'=>($pwdExists?'New ':'').accessData('userPswdTitle'),'note'=>$pwdExists?'(password reset)':'','DBcol'=>'new_pswd','maxLength'=>60,'width'=>260,'validate'=>$pwdExists?0:1,'password'=>accessData('hideUserPswd')?1:0,'noAutofill'=>1));
			}else{
				print dbFieldSetup(array('title'=>accessData('userPswdTitle'),'DBcol'=>'userPswd','maxLength'=>60,'width'=>260,'validate'=>1,'encryptKey'=>accessData('encstr'),'password'=>accessData('hideUserPswd')?1:0,'noAutofill'=>1));
			}
			?>
         <input type="hidden" name="nolog__tStampPwdReset" id="nolog__tStampPwdReset" value="1" />
         <input type="hidden" name="db__tStampPwdReset" id="db__tStampPwdReset" value="<?php print $row['tStampPwdReset']; ?>" />
         <input type="hidden" name="type__tStampPwdReset" id="type__tStampPwdReset" value="INT(11)" />
			<?php 
         if(!empty($_SESSION['sitePanels']['_users']['strongPswdReq']) || !empty(accessData('adminConfig','strongPswdReq'))){
            $minChars=!empty(accessData('adminConfig','pswdMinChars'))?accessData('adminConfig','pswdMinChars'):10;
				$pwdReqList='<div id="pwdChars">&bull; '.$minChars.' characters minimum</div>
            <div id="pwdLower">&bull; 1 lowercase character</div><div id="pwdUpper">&bull; 1 uppercase character</div><div id="pwdNum">&bull; 1 number</div><div id="pwdSymbol">&bull; 1 symbol</div>';
				print dbDisplayOnlySetup(array('title'=>'<span class="bodyPlainBlue">Password&nbsp;<br />Requirements:</span>', 'DBcol'=>'blarney2', 
				'defText'=>'<div style="position:relative;top:1px;" class="bodyPlainBlue">'.$pwdReqList.'</div>'));
			}
			if((!empty($_SESSION['sitePanels']['_users']['firstLoginPswdResetReq']) || !empty(accessData('adminConfig','firstLoginPswdResetReq'))) && !$row['tStampPwdReset']){ 
				#print dbDisplayOnlySetup(array('title'=>'<span style="font-weight:normal;">'.accessData('userPswdTitle').' Reset&nbsp;<br />Required on First Login:</span>', 'DBcol'=>'blarney', 'defText'=>'<span style="color:#990000;">YES</span>'));
				print dbDisplayOnlySetup(array('title'=>'<span style="color:#990000;font-weight:bold;">NOTE:</span>', 'DBcol'=>'blarney', 'defText'=>'<span style="color:#990000;font-weight:bold;position:relative;top:1px;">'.
				ucwords(accessData('userPswdTitle')).' reset will be required on first login</span>'));
				?>
            <input type="hidden" name="nolog__reqPwdReset" id="nolog__reqPwdReset" value="1" />
				<input type="hidden" name="db__reqPwdReset" id="db__reqPwdReset" value="1" />
				<input type="hidden" name="type__reqPwdReset" id="type__reqPwdReset" value="INT(11)" />
				<?php 
			}else{
				print dbCheckBoxSetup(array('title'=>'<span style="font-weight:normal;">Require '.accessData('userPswdTitle').'&nbsp;<br />Reset on Login:</span>','DBcol'=>'reqPwdReset','checked'=>0,'tdVert'=>'middle'));
			}
		}

      if(accessData('estoreActive') && accessData('estoreSetup','canadaSeparateProcessing')){ //10-7-23 HODAG
         print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">Canada Admin Access:</span>','DBcol'=>'canadaAdmin','checked'=>0,'tdVert'=>'middle'));
      } 
		
		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
		
		?>
		<tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
		<tr class="barBlue"><td class="bodySmallBold" align="center" colspan="2" style="padding-top:10px;padding-bottom:8px;">
		<?php #if($recordID){print 'Edit Admin Control Panel Access';}else{print 'Add Admin Control Panel Access';} ?>
		Admin Control Panel Access
		<br /><span class="bodySmallBoldRed">(grant admin access carefully)</span>
            <input type="hidden" name="nolog__allPrivies" id="nolog__allPrivies" value="1" />
		<input type="hidden" name="type__allPrivies" id="type__allPrivies" value="TINYINT" />
		<input type="hidden" name="type__privies" id="type__privies" value="TEXT" />
        <script type="text/javascript">
			//make sure individual control panel access and all-access checkboxes react to each other
			function togAllPrivies(ckID){//alert(ckID);
				if(ckID=='db__allPrivies'){
					if($("#db__allPrivies").prop('checked')==true){
						$(".adminPanelAccessOpt").prop('checked',true);
						$("#noPrivies").prop('checked',false);
					}
				}else if(ckID=='noPrivies'){
					if($("#noPrivies").prop('checked')==true){
						$(".adminPanelAccessOpt").prop('checked',false);
						$("#db__allPrivies").prop('checked',false);
					}
				}else if($("#"+ckID).prop('checked')==false){
					$("#db__allPrivies").prop('checked',false);
				}else if($("#"+ckID).prop('checked')==true){
					$("#noPrivies").prop('checked',false);
				}
			}
		</script>
		</td>
		</tr>
		<?php
		//setup various user privileges
		//first unserialize the current users privies so we can see which are already granted
		$userPrivies=unserialize($row["privies"],['allowed_classes'=>false]);
		foreach($_SESSION['panelGroups'] as $groupName=>$groupPanels){
			if($groupName && count($_SESSION['panelGroups'][$groupName])>0){
				print '<tr class="barBlueColor">
				<td class="bodyBold" align="right" style="padding-top:2px;color:#090138;white-space:nowrap;">&nbsp;&nbsp;'.$groupName.'</td>
				<td align="left"style="">&nbsp;</td>
				</tr>';
				foreach($groupPanels as $k => $v){
					print '<tr class="barBlueColor">
					<td class="bodyPlain" align="right" style="padding-top:2px;"><nobr>'.(!empty($v['lst'])?$v['lst']:(!empty($v['ptl'])?$v['ptl']:$v['plr'])).':</nobr></td>
					<td align="left"><input type="checkbox" name="'.$k.'" id="'.$k.'" value="1" class="adminPanelAccessOpt" onclick="togAllPrivies(\''.$k.'\');"';
					if($recordID && (!empty($userPrivies[$k]) || !empty($row["allPrivies"]))){print " checked ";}
					print '/></td>
					</tr>';
					//add single author access permissions for this table if requested
					if(/*($k=='blog' || $k=='_blog' || $v['panelFile']=='_blog') &&*/ @$v['single_author_access']){
						print '<tr style="background:#ddd;">
						<td class="bodySmallRed" align="right" style="padding-top:5px;"><nobr>* Restrict '.$v['plr'].' access to&nbsp;<br />only current user&rsquo;s '.$v['plr'].':</nobr></td>
						<td align="left"><input type="checkbox" name="'.$k.'-single_author_access" id="'.$k.'-single_author_access" value="1"';
						if($recordID && !empty($userPrivies[$k.'-single_author_access'])){print " checked ";}
						print '/></td>';
					}
					//add no-add for this table if requested
					if(@$v['no_add_opt']){
						print '<tr style="background:#ddd;">
						<td class="bodySmallRed" align="right" style="padding-top:5px;"><nobr>* No '.$v['sgl'].' Addition:</nobr></td>
						<td align="left"><input type="checkbox" name="'.$k.'-no_add" id="'.$k.'-no_add" value="1"';
						if($recordID && ($userPrivies[$k.'-no_add'])){print " checked ";}
						print '/></td>';
					}
					//add no-delete for this table if requested
					if(@$v['no_delete_opt']){
						print '<tr style="background:#ddd;">
						<td class="bodySmallRed" align="right" style="padding-top:5px;"><nobr>* No '.$v['sgl'].' Deletion:</nobr></td>
						<td align="left"><input type="checkbox" name="'.$k.'-no_delete" id="'.$k.'-no_delete" value="1"';
						if($recordID && ($userPrivies[$k.'-no_delete'])){print " checked ";}
						print '/></td>';
					}
					//add no-reorder for this table if requested
					if(@$v['no_reorder_opt']){
						print '<tr style="background:#ddd;">
						<td class="bodySmallRed" align="right" style="padding-top:5px;"><nobr>* No '.$v['sgl'].' Reordering:</nobr></td>
						<td align="left"><input type="checkbox" name="'.$k.'-no_reorder" id="'.$k.'-no_reorder" value="1"';
						if($recordID && ($userPrivies[$k.'-no_reorder'])){print " checked ";}
						print '/></td>';
					}
				}
			}
		}
		?>
		<tr class="barOrange">
		<td class="bodyBoldItalic " align="right" style="padding-top:10px;color:rgb(200,0,0);white-space:nowrap;">&nbsp;&nbsp;Full Admin Access:</td>
		<td class="" align="left" style="padding-top:10px;color:rgb(200,0,0);"><input type="checkbox" name="db__allPrivies" id="db__allPrivies" value="1"
        onclick="togAllPrivies('db__allPrivies');" <?php if($recordID && ($row["allPrivies"]==1)){print " checked ";} ?> /></td>
		</tr>
		<tr class="barOrangeColor">
		<td class="bodyBoldItalic barOrangeBottom" align="right" style="color:rgb(50,150,50);padding-top:7px;padding-bottom:10px;white-space:nowrap;">No Admin Access:</td>
		<td class="barOrangeBottom" align="left" style="padding-top:7px;padding-bottom:10px;"><input type="checkbox" name="noPrivies" id="noPrivies" value="1"
        onclick="togAllPrivies('noPrivies');" <?php if($recordID && ($row["hasPrivies"]==0)){print " checked ";} ?> /></td>
		</tr>
        <!--<input type="hidden" name="noPrivies" id="noPrivies" value="" />-->
		<?php
      if($adminAcctPub){
			print dbCheckBoxSetup(array('title'=>'Acct Active','DBcol'=>'approved','checked'=>1));
      }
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
	 	dbCheckboxProcess(array('reqPwdReset'));
      if(accessData('estoreActive') && accessData('estoreSetup','canadaSeparateProcessing')){dbCheckboxProcess(array('canadaAdmin'));}
      if($adminAcctPub){dbCheckboxProcess(array('approved'));}
		
		//process ID & password
      //since these values have extra processing below for encryption or hashing, move the user input value into the expected variable name.  NOT NEEDED for userName since this is not encrypted and var name will be checked in record_process.php script
      //NOTE - since we are using userName as the admin log entry title, we NEED to move the actual userName value into the expected global variable of db_userName for log processing
      if(!empty($GLOBALS['noAutofill__userName'])){$GLOBALS['db__userName']=$GLOBALS['db__userName'.$GLOBALS['noAutofill__userName']];unset($GLOBALS['db__userName'.$GLOBALS['noAutofill__userName']]);}
      if(!empty($GLOBALS['noAutofill__eAdd'])){$GLOBALS['db__eAdd']=$GLOBALS['db__eAdd'.$GLOBALS['noAutofill__eAdd']];unset($GLOBALS['db__eAdd'.$GLOBALS['noAutofill__eAdd']]);}
      if(!empty($GLOBALS['noAutofill__userID'])){$GLOBALS['db__userID']=$GLOBALS['db__userID'.$GLOBALS['noAutofill__userID']];unset($GLOBALS['db__userID'.$GLOBALS['noAutofill__userID']]);}
      if(!empty($GLOBALS['noAutofill__userPswd'])){$GLOBALS['db__userPswd']=$GLOBALS['db__userPswd'.$GLOBALS['noAutofill__userPswd']];unset($GLOBALS['db__userPswd'.$GLOBALS['noAutofill__userPswd']]);}
      if(!empty($GLOBALS['noAutofill__new_pswd'])){$GLOBALS['db__new_pswd']=$GLOBALS['db__new_pswd'.$GLOBALS['noAutofill__new_pswd']];unset($GLOBALS['db__new_pswd'.$GLOBALS['noAutofill__new_pswd']]);}

		if($GLOBALS['db__userID']){$GLOBALS['db__userID']=encryptData(accessData('encstr'),trim($GLOBALS['db__userID']),1);}
		if($adminPswdHash){
			if($GLOBALS['db__new_pswd']){
				//10-21-19 extra password strength check if specified
            if(!empty($_SESSION['sitePanels']['_users']['strongPswdReq']) || !empty(accessData('adminConfig','strongPswdReq'))){
					$showMsg.=strongAcctPswdCheck($GLOBALS['db__new_pswd']);
					if($showMsg){$processOK=0;}
				}
				if($processOK){
					$GLOBALS['type__userPswd']='VARCHAR(255)';
					$GLOBALS['db__userPswd']=hashValue(trim($GLOBALS['db__new_pswd']),1);
					#$GLOBALS['db__userPswd']=hashValue(encryptData(accessData('encstr'),trim($GLOBALS['db__new_pswd']),1),1);
				}
			}
			//make sure the db__new_pswd value is NOT recorded in the database
			unset($GLOBALS['type__new_pswd']);
			unset($GLOBALS['db__new_pswd']);
		}else{
			if($GLOBALS['db__userPswd']){$GLOBALS['db__userPswd']=encryptData(accessData('encstr'),$GLOBALS['db__userPswd'],1);}
		}
      //12-4-25 Inpsire - clear login fail count
      if(!empty($GLOBALS['db__userPswd']) && !empty(accessData('adminConfig','loginFailDeactivateCt'))){ 
         $GLOBALS['nolog__loginFailCt']=1;
         $GLOBALS['db__loginFailCt']=0;
      }
      //12-4-25 Inspire - reset password reset required interval
      if(!empty($GLOBALS['db__userPswd']) && !empty(accessData('adminConfig','pswdResetInterval'))){ 
         $GLOBALS['nolog__lastPwdReset']=1;
         $GLOBALS['db__lastPwdReset']=time();
      }
		//process email address
		#if($GLOBALS['db__eAdd']){$GLOBALS['db__eAdd']=encryptData(accessData('encstr'),$GLOBALS['db__eAdd'],1);}
		if($GLOBALS['db__eAdd']){$GLOBALS['db__eAdd']=encryptData(accessData('encstr'),strtolower(trim($GLOBALS['db__eAdd'])),1);}
		
		//set up the savePrivies as a serialized and escaped array of privies for the current user
		$privies=array();
		$GLOBALS['db__hasPrivies']="0";
		foreach($_SESSION['sitePanels'] as $k => $v){
			//if noPrives checkbox was selected, that overrides everything and this user gets no privies
			if(!empty($GLOBALS['noPrivies'])){
				$GLOBALS['db__allPrivies']='0';
				$privies[$k]='0';
			//next, if the allPrivies checkbox was selected, give the user all privies automatically
			}elseif(!empty($GLOBALS['db__allPrivies'])){
				$privies[$k]='1';
			//otherwise, just check to see if a given privy was checked
			}else{
				$privies[$k]=intval(strip_tags($_REQUEST[$k]));
				//if the current control panel privy has single_author_access, check for that value as well
				if(!empty($v['single_author_access']) && !empty($_REQUEST[$k.'-single_author_access'])){$privies[$k.'-single_author_access']=1;}
				if(!empty($v['no_add_opt']) && !empty($_REQUEST[$k.'-no_add'])){$privies[$k.'-no_add']=1;}
				if(!empty($v['no_delete_opt']) && !empty($_REQUEST[$k.'-no_delete'])){$privies[$k.'-no_delete']=1;}
				if(!empty($v['no_reorder_opt']) && !empty($_REQUEST[$k.'-no_reorder'])){$privies[$k.'-no_reorder']=1;}
			}
			//if this user has any admin privies, set the hasPrivies variable to 1
			if($privies[$k]){$GLOBALS['db__hasPrivies']="1";}
		}
		//see if allPrivies was checked and passed
		if(empty($GLOBALS['db__allPrivies'])){$GLOBALS['db__allPrivies']="0";}
		//}
		//now serialize the privies list for insertion into the database
		$GLOBALS['db__privies']=serialize($privies);
		
		/*END CUSTOM CODE*/
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break;
	
	
	case "postProcess":
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; 
		if($onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

#-----------------------------------------------------------#
#----------- FUNCTIONS FOR RECORDS TABLE DISPLAY -----------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $customProcess; //standard globals
	global $prodFiles, $rowInc, $adminPswdHash, $adminAcctPub; //panel globals
	switch($getData){
	
	case 'title':
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run if this record is being deleted
		global $result;
		//reset the internal DB pointer to the first row
		#@processDB('seek',$result,0);
		#while(@$row=processDB('assoc',$result)){}
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id','isInt'=>1);
		$returnData[]=array('title'=>'Name','type'=>'dbField','column'=>'userName');
		$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
		#$returnData[]=array('title'=>'First Name','type'=>'dbField','column'=>'firstName');
		#$returnData[]=array('title'=>'Last Name','type'=>'dbField','column'=>'lastName');
		$returnData[]=array('title'=>accessData('userIDTitle'),'type'=>'dbField','column'=>'userID','encryptKey'=>accessData('encstr'));
		if(accessData('loginFields')==2 && !$adminPswdHash){
			$returnData[]=array('title'=>accessData('userPswdTitle'),'type'=>'dbField','column'=>'userPswd','encryptKey'=>accessData('encstr'));
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
      if($adminAcctPub){$returnData[]=array('title'=>'Acct Active','type'=>'dbSelect','column'=>'approved','boolean'=>1);}
		
		#$returnData[]=array('title'=>'RBM','type'=>'dbSelect','column'=>'RBM');
		#$returnData[]=array('title'=>'Territory','type'=>'dbSelect','column'=>'territory');
		#$returnData[]=array('title'=>'Admin Access','type'=>'dbSelect','column'=>'hasPrivies','boolean'=>1);
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton');
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		if(accessData('adminDenyColCk')){
			if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
			$filterString.=accessData('adminDenyColCk')."!='1' ";
		}
	break;
	
	
	case 'defSortBy':
		//$returnData="hasPrivies";
		$returnData="id";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Name'=>'userName','Email'=>'eAdd','<nobr>'.accessData('userIDTitle').'</nobr>'=>'userID');
		if(accessData('loginFields')==2){
			if(!$adminPswdHash){
				$headerList['<nobr>'.accessData('userPswdTitle').'</nobr>']='userPswd';
			}
			$headerList['<span style="color:#880000;white-space:nowrap;">'.accessData('userPswdTitle').'<br />Reset Req</span>']='reqPwdReset';
		}
      if(accessData('estoreActive') && accessData('estoreSetup','canadaSeparateProcessing')){$headerList['Canada<br />Admin']='canadaAdmin';}
		
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
		$returnData.=tableHeadSetup($headerList,1);
		#$returnData.=tableHeadSetup(array('<nobr>Admin User</nobr>'=>'hasPrivies'),1,'D21323','FFFFFF');
		$returnData.=tableHeadSetup(array('<nobr>Control Panel Access</nobr>'=>'privies'),1,'D21323','FFFFFF');
      if($adminAcctPub){$returnData.=tableHeadSetup(array('Account<br />Active'=>'approved'));}#$headerList['Account<br />Active']='approved';}
	break;
	
	
	case 'TRclass':
		#if(accessData('adminDenyColCk') && $row[accessData('adminDenyColCk')]==1){$returnData='rowDead';}
	break;
	
	
	case 'content':
		$returnData.=cellDisplay(array('data'=>$row["userName"],'showNone'=>1,'class'=>'bodySmallBold'));
		$returnData.=cellDisplay(array('data'=>$row["eAdd"],'decrypt'=>1,'isEmail'=>1,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallHot'));
		$returnData.=cellDisplay(array('data'=>$row["userID"],'decrypt'=>1,'showNone'=>1));
		if(accessData('loginFields')==2){
			if(!$adminPswdHash){
				$returnData.=cellDisplay(array('data'=>!$row["userPswd"]?'':(accessData('hideUserPswd')?'----':$row["userPswd"]),'decrypt'=>(accessData('hideUserPswd')?0:1),'showNone'=>1));
			}
			if((!empty($_SESSION['sitePanels']['_users']['firstLoginPswdResetReq']) || !empty(accessData('adminConfig','firstLoginPswdResetReq'))) && !$row['tStampPwdReset']){ 
				$returnData.=booleanDisplay($row['reqPwdReset'],1);
			}else{
				$returnData.=booleanToggleDisplay(array('DBcol'=>'reqPwdReset','bkgd'=>0,'reverse'=>1));
			}
		}
      if(accessData('estoreActive') && accessData('estoreSetup','canadaSeparateProcessing')){
         $returnData.=booleanToggleDisplay(array('DBcol'=>'canadaAdmin','bkgd'=>0,'reverse'=>1));
      }
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		//display admin table access
		if(!$row["hasPrivies"]){
			#$returnData.='<td align="center"><span class="bodySmallGreen">no</span></td>';
			$returnData.='<td align="center"><span class="bodySmallLiteGray">none</span></td>';
		}else{
			#$returnData.='<td align="center"><span class="bodySmallWarning">yes</span></td>';
			$id=createID(10);
			$returnData.='<td align="center">';
			$returnData.='<div style="margin-top:5px;position:relative;z-index:'.(($showRows*2)-($rowInc+$rowInc-1)).';"><a 
			href="javascript:void(0);" onclick="'."toggleContDiv('".$row["id"].'_'.$id."','Hide|1','','Show','','',250);".'" style="text-decoration:none;"><nobr><img 
			id="divTogSign_'.$row["id"].'_'.$id.'" src="/_images/shared/arrowB_closed.gif" 
			alt="" border="0" style="margin-right:3px;" align="baseline" /><span style="text-decoration:underline;" id="divTogTitle_'.$row["id"].'_'.$id.'">Show</span></a></nobr></div>';
			$returnData.='<div name="contDiv_'.$row["id"].'_'.$id.'" id="contDiv_'.$row["id"].'_'.$id.'" 
			style="display:none;margin:-15px 0px 0px ';
			if(accessData('isIE')){$returnData.='-45px ';}else{$returnData.='45px ';}
			$returnData.=';background-color:#e3e3e3;border:1px solid rgb(150,150,150);
			border-right:2px solid rgb(90,90,90);border-bottom:2px solid rgb(70,70,70);position:absolute;z-index:'.(($showRows*2)-($rowInc+$rowInc)).';">
			<div class="tableHeader" style="height:20px;width:100%;" align="left">&nbsp;</div><div style="padding:14px;border-top:1px dashed rgb(150,150,150);" align="left">';	
			$userPrivies=unserialize($row["privies"],['allowed_classes'=>false]);
			foreach($_SESSION['panelGroups'] as $groupName=>$groupPanels){
				if($groupName && count($_SESSION['panelGroups'][$groupName])>0){
					$privList="";
					foreach($groupPanels as $k => $v){
						if(@$userPrivies[$k] || $row["allPrivies"]){
							$privList.='<span class="bodySmallPlain"><nobr>&#x203a; '.($v['lst']?$v['lst']:($v['ptl']?$v['ptl']:$v['plr'])).'</nobr></span><br />';
						}
						
						if(@$v['single_author_access'] && $userPrivies[$k.'-single_author_access']){
							$privList.='<span class="bodySmallBlue"><nobr>&nbsp; (restricted access)</nobr></span><br />';
						}
						if(@$v['no_add_opt'] && $userPrivies[$k.'-no_add']){
							$privList.='<span class="bodySmallBlue"><nobr>&nbsp; (no addition)</nobr></span><br />';
						}
						if(@$v['no_delete_opt'] && $userPrivies[$k.'-no_delete']){
							$privList.='<span class="bodySmallBlue"><nobr>&nbsp; (no deletion)</nobr></span><br />';
						}
						if(@$v['no_reorder_opt'] && $userPrivies[$k.'-no_reorder']){
							$privList.='<span class="bodySmallBlue"><nobr>&nbsp; (no reordering)</nobr></span><br />';
						}
					}
					if($privList){$returnData.='<span class="bodySmallBold"><nobr>--'.$groupName.'--</nobr></span><br />'.$privList;}
				}
			}
			$returnData.='</div></div></td>';
		}
      if($adminAcctPub){
			$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
      }
	break;
	
	case 'noDelete': 
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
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