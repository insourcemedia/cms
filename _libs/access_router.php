<?php
$goURL=""; if(!isset($warning)){$warning="";}
//set a variable to indicate whether this script is running in an attempt to reload an active admin session
$adminReload=isset($_REQUEST['admRLO'])?1:0; //admin reload system added during CavCom v2
if($adminReload){
	if(@$rloVars=decryptData(accessData('encstr'),$_REQUEST['admRLO'])){
		$rloVars=explode('||',$rloVars);
		$userID=$rloVars[0]; 
		$userPswd=decryptData(accessData('encstr'),$rloVars[1]);
		$curPanelReload=$rloVars[2];
	}
}else{
	//first see if we were sent any name and password parameters by which to access the site
	//NOTE - THERE ARE 3 LEVELS OF SITE ACCESS THAT MAY USE THIS GATE, CASUAL (NOT IN THE USERS DB), RESTRICTED (USER IS IN USERS DB, BUT IS NOT AN ADMIN), AND ADMIN
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	//make sure all received variables are clean
	foreach($_REQUEST as $key => $val){if($key!='PHPSESSID'){ //do it this way as some systems seem to kill session values when setting particular variable values as in below (eg. burloaks)
      if(strpos($key,'__rmvsfx')!==false){$key=explode('__rmvsfx',$key);$key=$key[0];} //12-4-25 Inspire - remove autofill prevention suffix if needed
		$$key=checkSlashes(strip_tags($val,'<br>'),0,0,0,1); //checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0,$conformLineBreaks=0){
	}} 
   //escape these values here since they may be used in multiple queries below, and really should NOT have any characters needing escape anyway (so this is hack prevention)
	$userID=isset($userID)?escapeString(trim($userID)):'';
	$userPswd=isset($pswd)?trim($pswd):(isset($userPswd)||isset($userPswdEnc)?escapeString(trim(isset($userPswdEnc)?decryptData(accessData('encstr'),$userPswdEnc):$userPswd)):'');
	//if the user had admin access, or was attempting to access the admin area, logout to the admin login page
	$adminLogout=$accessArea=='adminPanels' || $_SESSION['admin']==1?1:0;
	//only grab required files if we are not logging out or handling an error, otherwise we'll end up in an infinite loop
	if($accessArea!="error" && $accessArea!="logout"){require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");}
	//if all is well to here, attempt to empty out the temp images folder for maintenance
	#if($accessArea!="error" && $accessArea!="logout"){removeFiles('imageTemp');}
}

//now route the user to the proper area
if($accessArea=="error" || $accessArea=="logout"){
	//if no warning message was sent with this login area, create one here
	if(!$warning){$warning="You have logged out.";}
	//if there was an error, add error message here
	if($accessArea=="error"){$warning="Sorry - a program error occured.<br>".$warning;}
}elseif(!$userID && !$userID=$_SESSION['userID']){
	//if no user ID was sent, and no userID is stored in SESSION, alert the user here
	$warning="Please enter your ".accessData('userIDTitle').".";
//FIRST TIME SIGN IN PROCESSED HERE - OR FORCED LOGIN REFRESH IF COMING FROM AN EMAIL LINK, SO CURRENT ADMIN ACCESS PRIVILEGES REFLECT THOSE AVAILABLE TO THE LINKING USER
}elseif(empty($_SESSION['userID']) || $_SESSION['userID']!=$userID || (isset($emlnk) && $emlnk==1) || !empty($loginReload)){#error_log('reset');
	if(empty($loginReload)){
      //save the submitted userID and userPswd in session variables
      $_SESSION['userID']=$userID;
      if(accessData('loginFields')==2){$_SESSION['userPswd']=encryptData(accessData('encstr'),$userPswd,1);}
      //include userName in SESSION as well if sent
      if(isset($userName)){$_SESSION['userName']=$userName;}
   }
	
	//clean the imagetemp folders and reset session variables for this user
	removeFiles('imageTemp');
	
	//reset access variables
	$_SESSION['userProfile']=array();
	$_SESSION['admin']=0;
	$_SESSION['maPswd']=isset($_SESSION['maPswd'])?$_SESSION['maPswd']:0; //dont hard reset master password here, since switching between filtered panels can take us back here
	$_SESSION['adminPanels']=array();
	$_SESSION['panelGroups']=array();
	$_SESSION['guestRecords']=array();
	$_SESSION['orderItems']=array();
	$_SESSION['GETvars']=array();
	if($adminReload){
		$_SESSION['accessArea']='adminPanels';
		$_SESSION['curPanel']=$curPanelReload;
	}

	//check to make sure default database tables are in place - NOTE this must come AFTER the sitePanelSetup function call
	checkTableSetup();
	
	//create a grouped array of the sitePanels
	foreach($_SESSION['sitePanels'] as $k=>$v){
		if(isset($v['group'])&&empty($v['noadmin'])&&$v['group']!='noadmin'){#error_log($v['group']);
			if(!isset($_SESSION['panelGroups'][$v['group']])){$_SESSION['panelGroups'][$v['group']]=array();}
			$_SESSION['panelGroups'][$v['group']][$k]=$v;
		}
	}
	
	//NOW PROCESS ANY SPECIAL USERS HERE (GUESTS OR SOME OTHER SPECIAL USER)
	$userPrivies=0; $allPrivies=0; 
   $adminAcctPub=!empty(accessData('adminConfig','adminAcctPubOpt'))?1:0;
   $loginFailDeactivateCt=!empty(accessData('adminConfig','loginFailDeactivateCt'))?accessData('adminConfig','loginFailDeactivateCt'):0;
	//search all guest password enabled database records, and if this userID is found in them, 
	//compile an array of records accessable by this user and redirect to a special access page
	//NOTE THAT IF THE guestRecords ARRAY IS FILLED WITH ANY VALUE HERE, THEN WE WILL NOT BE PASSED ON TO CHECK THE REGULAR _USERS DATABASE, SO USER NAMES APPEARING IN BOTH WILL BE STOPPED HERE
	foreach($_SESSION['sitePanels'] as $tblName => $panelData){
		if(!empty($panelData['pswdAccess'])){
			//NOTE - COULD ADD CODE HERE FOR LOOKING AT OTHER DATABASES IF NEED BE - BUT ADD THAT LATER!!!
			@$pswdRes=processDB('query',"SELECT * FROM `".$tblName."` WHERE `passwords` LIKE '%".$_SESSION['userID']."%'");
			while(@$row=processDB('assoc',$pswdRes)){
				//check for duplicate entries before adding
				if(!in_array(array('table'=>$tblName,'id'=>$row['id']),$_SESSION['guestRecords'])){
					$_SESSION['guestRecords'][]=array('table'=>$tblName,'id'=>$row['id']);
				}
			}
		}elseif($tblName=='_users_temp'){
			//if there is a '_users_temp' table in the database, then check to see if the current user was setup there with guest access to certain records
			//check for any special permissions for this user in the access column
			$search="SELECT * FROM `_users_temp` WHERE (`userID`='".escapeString($_SESSION['userID'])."' OR `userID`='".escapeString(encryptData(accessData('encstr'),$_SESSION['userID'],1))."')".
			(accessData('loginFields')==2?" AND (`userPswd`='".escapeString($_SESSION['userPswd'])."' OR `userPswd`='".escapeString(hashValue(decryptData(accessData('encstr'),$_SESSION['userPswd'],1),1))."'":"").") LIMIT 1";
			@$result=processDB('query',$search);
			@$rows=processDB('rowCt',$result);
			if($rows>0){
				$tUserData=processDB('assoc',$result);
				//if there are tab specific access permissions assigned to this user, set them up here ALSO set the current tab as the default
				if($accessTabs=accessData('tabAccess')){
					foreach($accessTabs as $curTab){
						if(@$tUserData[$curTab[1].'Access']==1){$_SESSION['guestRecords'][$curTab[1].'Access']=1;$_SESSION['guestRecords']['defTab']=$curTab[1];}
					}
				}
				//if there are record specific access permissions assigned to this user, unpack them here (these permissions are stored as a string: tablename|rowID~tableName|rowID...etc
				if($tUserData['recordAccess']){
					$accessPerms=explode("~",$tUserData['recordAccess']);
					//if specific record data exists for this guest, make the guest tab the default tab
					$_SESSION['guestRecords']['defTab']='guestAccess';
					foreach($accessPerms as $curPerm){
						$curPerm=explode("|",$curPerm);
						//check for duplicate entries before adding
						if(!in_array(array('table'=>$curPerm[0],'id'=>$curPerm[1]),$_SESSION['guestRecords'])){
							$_SESSION['guestRecords'][]=array('table'=>$curPerm[0],'id'=>$curPerm[1]);
						}
					}
				}else{
					//record a note that there are no particular records selected fgor this guest, so dont show the guest tab
					$_SESSION['guestRecords']['noRecords']=1;
				}
			}
		}
	}
	//next, check to see if the current user is a special user with special restricted access - IE, quality check or printshop users
	//specialPrivies may be an array of admin privies for the current special user, OR it may be 1, indicating a special user with no admin privies
	//THIS accessData CALL WILL BE USED FOR SETTING UP ANY USER THAT IS NOT A PART OF THE _USERS DATABASE, BUT HAS SOME USER BUSINESS ON THIS SITE
	//return of zero means the current login was not found among the special users, and we should continue searching for the userID below
	if(!$userPrivies=accessData('userProfile',$_SESSION['userID'])){
		//NEXT - NORMAL USERS - only continue here if current user is NOT a guest or special user (!$specialPrivies)
		//see if the user has RESTRICTED area access, ie - the user exists in the users database
		$altDbOpen=accessData('altTableDbCheck','connect','_users'); //connect to alternate database if needed
		$search="SELECT * FROM `_users` WHERE (`userID`='".escapeString($_SESSION['userID'])."' OR `userID`='".escapeString(encryptData(accessData('encstr'),$_SESSION['userID'],1)).
		"' OR `eAdd`='".escapeString($_SESSION['userID'])."' OR `eAdd`='".escapeString(encryptData(accessData('encstr'),$_SESSION['userID'],1))."')".
		(accessData('loginFields')==2?" AND (`userPswd`='".escapeString($_SESSION['userPswd'])."' OR `userPswd`='".escapeString(hashValue(decryptData(accessData('encstr'),$_SESSION['userPswd'],1),1))."'":"").") LIMIT 1";
		#error_log($search);
		@$result=processDB('query',$search);
		if($altDbOpen){connectDB();$altDbOpen=0;}
		@$rows=processDB('rowCt',$result);
		if($rows>0){#error_log("admin record found");
			//if a record for this user was found, create a userProfile here
			$userData=processDB('assoc',$result);
			//if an extra restriction column was named in the _setup.php script, check that column before continuing
			if(accessData('adminDenyColCk') && $userData[accessData('adminDenyColCk')]){unset($userData);}
         elseif($adminAcctPub && empty($userData['approved'])){
            $warning="This account is currently disabled."; unset($userData); $loginFailDeactivateCt=0;
         }else{
				//if an email address was used for the userID login value, set it straight here
				if($row['eAdd'] && $userID && $userID==decryptData(accessData('encstr'),$row['eAdd'])){
					$_SESSION['userID']=$userID=decryptData(accessData('encstr'),$row['userID']);
				}
				$_SESSION['userProfile']=array('type'=>'user','userRecID'=>$userData['id'],'name'=>$_SESSION['userID'],'userID'=>decryptData(accessData('encstr'),$userData['userID']),
				'userName'=>$userData['userName'],'eAdd'=>$userData['eAdd']?decryptData(accessData('encstr'),$userData['eAdd']):'','reqPwdReset'=>$userData['reqPwdReset']);
				//add other data to the user profile if available
				if($profileData=accessData("profileData")){
					foreach($profileData as $curData){if($userData[$curData]){$_SESSION['userProfile'][$curData]=$userData[$curData];}}
				}
            //12-4-25 - if enforcing password reset at specified interval
            if(!empty(accessData('adminConfig','pswdResetInterval')) && ($userData['lastPwdReset']??0)<strtotime('- '.accessData('adminConfig','pswdResetInterval').' days')){
               $_SESSION['userProfile']['reqPwdReset']=1;
            }
				//12-23-21 - check for MFA requirement - MAS
				if(!empty($_SESSION['sitePanels']['_users']['mfaLoginReq'])||!empty(accessData('adminConfig','mfaLoginReq'))){#error_log("mfa req");
					$mfaAccess=$userData['mfaAccess']?unserialize($userData['mfaAccess'],['allowed_classes'=>false]):array(); //retrieve previously saved mfa access data, if any
					$uIP=$_SERVER['REMOTE_ADDR'];
					$mfaTimeout=(accessData('adminConfig','mfaTimeout')?accessData('adminConfig','mfaTimeout'):($_SESSION['sitePanels']['_users']['mfaTimeout']?$_SESSION['sitePanels']['_users']['mfaTimeout']:30))*86400; //default to a 30 day access timeout
					$mfaTimeOnly=!empty($_SESSION['sitePanels']['_users']['mfaTimeOnly'])||!empty(accessData('adminConfig','mfaTimeOnly'))?1:0;
               if(!$mfaTimeOnly||$userData['mfaLastAuth']+$mfaTimeout<time()){ //3-30-22 - if using global auth timeout, rather than IP based, don't continue unless mafaLastAuth date is too old
						if(!array_key_exists($uIP,$mfaAccess)){$mfaAccess[$uIP]=array('pwd'=>"",'tStamp'=>0);} //add an entry for the current IP address if it does not already exist
						if($mfaAccess[$uIP]['tStamp']+$mfaTimeout<time()){ //send new code and alert if we are past the timeout since the last authentication at the current IP for this user
							$_SESSION['userProfile']['reqMfaPwd']=1;
							$mfaPwd=createID(8);
							$mfaAccess[$uIP]['pwd']=encryptData(accessData('encstr'),$mfaPwd);
							processDB('query',"UPDATE `_users` SET `mfaAccess`='".escapeString(serialize($mfaAccess))."' WHERE `id`='".intval($userData['id'])."' LIMIT 1");
							//email code to user
							$GLOBALS['Subject']=$_SERVER['HTTP_HOST']." authentication code";
							$GLOBALS['Recipient']=$_SESSION['userProfile']['eAdd'];#.','.accessData('masterEmail');
							$GLOBALS['Message']="Hi ".$_SESSION['userProfile']['name'].",\n\nYour ".$_SERVER['HTTP_HOST']." admin authentication code is: ".$mfaPwd;
							$mRes=sendEmail('generalForm',accessData('liveServer')?0:1);
						}
					}
				}
				//also see if this user has admin access - update $allPrivies variable for this user
				@$allPrivies=$userData["allPrivies"];
				//now unserialize the current users privileges and check them against the sitePanels list
				@$userPrivies=unserialize($userData["privies"],['allowed_classes'=>false]);
			}
		}
	}
		
	//check for admin access privies for the current user - if user has access to any DB tables, user has admin status (special users may be processed here too)
	if((is_array($userPrivies) && count($userPrivies)>0) || $allPrivies){
		//NOTE that if $userData["allPrivies"]==1 then the current user automatically gets all of the available privilages
		foreach($_SESSION['sitePanels'] as $k => $v){
			if(isset($v['group'])&&empty($v['noadmin'])&&$v['group']!='noadmin'){#error_log($v['group']);
				if(!empty($userPrivies[$k]) || !empty($userData["allPrivies"])){
					$_SESSION['admin']=1;
					$_SESSION['adminPanels'][]=$k;
					//also list the name of the database itself seperately for popup edit window & add/modify/delete record operations to check
					$_SESSION[$k]=1;
					//if this panel has single author access, record that here as well
					if(isset($userPrivies[$k.'-single_author_access']) && !empty($_SESSION['sitePanels'][$k]['single_author_access'])){$_SESSION[$k.'-single_author_access']=1;}
					if(isset($userPrivies[$k.'-no_add']) && !empty($_SESSION['sitePanels'][$k]['no_add_opt'])){$_SESSION[$k.'-no_add']=1;}
					if(isset($userPrivies[$k.'-no_delete']) && !empty($_SESSION['sitePanels'][$k]['no_delete_opt'])){$_SESSION[$k.'-no_delete']=1;}
					if(isset($userPrivies[$k.'-no_reorder']) && !empty($_SESSION['sitePanels'][$k]['no_reorder_opt'])){$_SESSION[$k.'-no_reorder']=1;}
				}
			}
		}
		
		//if the current user has access to more than 1 admin panel, and userType=user, then prepend the welcome panel
		if(!in_array('_welcome',$_SESSION['adminPanels']) && count($_SESSION['adminPanels'])>(accessData('singlePanelDirectAccess')?1:0) && $_SESSION['userProfile']['type']=='user'){
			array_unshift($_SESSION['adminPanels'],'_welcome');
		}
		//now set the first item in the adminPanels array as the default when opening the adminPanels - OR use the $defAdminPanel variable if sent
		//error_log('defAdminPanel='.$defAdminPanel);
		if(isset($defAdminPanel)){
			$_SESSION['defAdminPanel']=$defAdminPanel;
		}else{
			$_SESSION['defAdminPanel']=$_SESSION['adminPanels'][0];
		}
	}
	
	//if the user is an admin user and we are also keeping track of a master account password, record that here if available
	if($_SESSION['admin']==1 && accessData('useMasterPswd') && $maPswd){
		//test to see if the master password is incorrect, warn the user and exit back to the login screen if it is
		if(!sslDecode(file_get_contents($_SERVER['DOCUMENT_ROOT'].'/_admin/_security/_txt/tst.txt'),$maPswd)){
			$warning="Your Master Password is incorrect.<br />Please try again.";
		}else{	
			//$_SESSION['maPswd']=$maPswd;
			$_SESSION['maPswd']=encryptData(accessData('encstr'),$maPswd,1);
		}
	}
}

if(!$adminReload){ //none of this routing or additional checking is needed if processing an admin access reload - any error handling or routing will be done by the enclosing script
	if(isset($openNavFS)){
		//if the nav still needs to be opened, store any query data in a special session variable for use in opening the first content panel
		$_SESSION['loginGETvars']=array('GETstring'=>@$_SERVER["QUERY_STRING"]);
		foreach($_GET as $curName=>$curVal){$_SESSION['loginGETvars'][$curName]=$curVal;}
	}else{
		//if the loginGETvars variable has value, use it, otherwise simply use any received query data
		if($_SESSION['loginGETvars']){
			$_SESSION['GETvars']=$_SESSION['loginGETvars'];
			$_SESSION['loginGETvars']="";
		}else{
			$_SESSION['GETvars']=array('GETstring'=>$_SERVER["QUERY_STRING"]);
			foreach($_GET as $curName=>$curVal){$_SESSION['GETvars'][$curName]=$curVal;}
		}
		//if the orderID variable is empty, and an orderID is available in the GETvars list, use it for the $orderID (may be used by the access_areas script below)
		if(!@$orderID && @$_SESSION['GETvars']['orderID']){@$orderID=$_SESSION['GETvars']['orderID'];}
	}

	//see if every accessArea will require the user to be in the users DB so we can exit here if need be (NOTE, we make an exception for guest access people)
	if(!$warning && accessData('reqUserProfile') && !$_SESSION['userProfile']){$warning='Your login was not found<div style="padding-top:7px;">Please try again, or contact<br>'.clientData('mailTo_adminLockout').'</div>';}
	#print($_SERVER["QUERY_STRING"]);exit;
	//process accessArea specific variables - DONT process here if we are opening the navFS for the first time - the navTop will loop back through here to setup initial nav content
	if(!$warning && empty($openNavFS)){setupRouting($accessArea);}
	
	//if a warning is present, route the user to the appropriate logout page
	if($warning){ //error_log('accessArea: '.$accessArea);
      //12-3-25 Inspire - track login fail attempts and disable account if exceeding max login fails
      if($accessArea=='adminPanels' && $loginFailDeactivateCt){
         if($uRow=processDB('queryAssoc',"SELECT * FROM `_users` WHERE `userID`='".escapeString(encryptData(accessData('encstr'),$_SESSION['userID'],1))."' LIMIT 1")){
            if(isset($uRow['loginFailCt'])){
               $loginFailCt=$uRow['loginFailCt']+1;
               $failDeactivate=$loginFailCt>=$loginFailDeactivateCt?1:0;
               $rq="UPDATE `_users` SET `loginFailCt`=".(/*$failDeactivate?0:*/$loginFailCt).($failDeactivate?",`tStampPwdReset`=0, `reqPwdReset`=1, `userPswd`='".escapeString(hashValue(makePswd(10)))."'":""). //this password will never be known - just a placeholder
               " WHERE `userID`='".escapeString(encryptData(accessData('encstr'),$_SESSION['userID'],1))."' LIMIT 1";
               processDB('query',$rq);
               if($failDeactivate){
                  $warning='After '.$loginFailDeactivateCt.' failed login attempts<br>your account has been suspended<div style="padding-top:7px;">Contact '.clientData('mailTo_adminLockout').'<br>to restore your admin access</div>';
               }
            }
         }
      }
		//grab the correct logout page for either an admin logout or other user logout
		$goURL=accessData('logoutPage',$adminLogout);
		//add the warning
		$goURL.="?warning=".$warning."&";
		//kill the current SESSION
		if(!empty(session_id())){session_destroy();}
	}else{
      //12-3-25 Inspire - reset login fails on successful login
      if($accessArea=='adminPanels' && $loginFailDeactivateCt){
         processDB('query',"UPDATE `_users` SET `loginFailCt`=0 WHERE `userID`='".escapeString($_SESSION['userID'])."'");
      }
		//save the current accessArea and goURL in SESSION variables
		$_SESSION['accessArea']=@$accessArea;
		$_SESSION['goURL']=@$goURL;
	}
	//see if the admin should be accessed via htp or htps
	$httpPrefix='http'.(accessData('adminHttps') && (accessData('liveServer') || accessData('localHttps'))?'s':'');
	//finally, send the user hence
	if(!$warning && @$openNavFS){
		//if we are asked to open the navFS, do it here
		//the default bottomFrame will show using the SESSION['goURL'] variable AND the default topFrame nav will use the SESSION['accessArea'] variable for initial setup
		header("Location: ".$httpPrefix."://".$_SERVER['HTTP_HOST'].'/_nav/navFS.php?'.strip_tags(SID));
	}else{
		//if we are already in the navFS - or if there is a live warning - simply bring up the requested content page
		//NOTE - if this is the initial login of this user, re-attach the GET variables to this location string - NOTE, first check for loginGetVars and use them if present
		if(@$_SESSION['GETvars']['GETstring']){
			#print 'got vars';exit;
			header("Location: ".$httpPrefix."://".$_SERVER['HTTP_HOST'].$goURL.$_SESSION['GETvars']['GETstring']."&".strip_tags(SID));
			//clear stored GETvars
			$_SESSION['GETvars']="";
		}else{
			#print 'no vars';exit;
			header("Location: ".$httpPrefix."://".$_SERVER['HTTP_HOST'].$goURL.strip_tags(SID));
		}
	}
}










?>