<?php

//relative includes since this script may be called from the command line
$libsPath=dirname(__FILE__).'/'; 
require_once($libsPath."mobile_detect".(floatval(getPhpVersion())<7.4?"_php73":"").".php");
require_once($libsPath."html2text.php");
require_once($libsPath."media_probe.php");

function customErrorHandler($errno, $errstr, $errfile, $errline){
   if(!(error_reporting() & $errno)){return false;} //This error code is not included in error_reporting, so let it fall through to the standard PHP error handler
   $tp="";
   switch($errno){
      case E_ERROR:
      case E_USER_ERROR:
         echo "<b>ERROR</b> [".$errno."] ".htmlspecialchars($errstr)."<br /><br />Fatal error on line ".$errline." in file ".$errfile; #", PHP " . PHP_VERSION . " (" . PHP_OS . ")<br />\n";
         exit(1);
      break;
      case E_WARNING:
      case E_USER_WARNING: if(!$tp){$tp="Warn";}
      case E_NOTICE:
      case E_USER_NOTICE:  if(!$tp){$tp="Note";}
      case E_DEPRECATED:   if(!$tp){$tp="Depr";}
      default:
         $skipErrs=array();
         if(!accessData('logUndefinedKeys')){
            $skipErrs[]='Undefined array key';
            $skipErrs[]='Trying to access array offset on value of type null';
            $skipErrs[]='Trying to access array offset on null';
         }
         if(!accessData('logUndefinedVars')){$skipErrs[]='Undefined variable';}
         if(!accessData('logUndefinedGlobals')){$skipErrs[]='Undefined global';}
         if(!accessData('logArrayToString')){$skipErrs[]='Array to string conversion';}
         
         foreach($skipErrs as $skpErr){
            if(strpos($errstr,$skpErr)!==false){return true;} //supress any alert for the particular warnings we want to suppress
         }
         error_log('Err '.($tp?$tp:"Unknown (".$errno.")").": ".basename($errfile).' ('.$errline.') '.$errstr); #return false;
      break;
   }
   return true; //return true to STOP execution of PHPs internal error handler
}
#error_log(getPhpVersion());
if(function_exists('accessData') && !accessData('standardErrorHandler')){$customErrHandle=set_error_handler("customErrorHandler");}

function retCurURL(){
   return accessData('curHttp').$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
}

function retCurURLNoVars(){
   $curURLNoVars=explode('?',retCurURL()); 
   return $curURLNoVars[0];
}

function retCurRelURLNoVars(){
   $curRelURLNoVars=explode('?',$_SERVER['REQUEST_URI']); 
   return $curRelURLNoVars[0];
}

function siteHostURL(){
	return'http'.(httpsURL()?'s':'').'://'.(accessData('wwwPrefix')=='required'?'www.':'').$_SERVER['HTTP_HOST'];
}

function httpsURL($retStr=0){
	global $page;
	//return httpS suffix if live server AND sitewide SSL, OR the current page is HTTPS and is NOT the admin (since admin could be all SSL, but entire site may not be)
   $httpOK=(!accessData('liveServer') && accessData('localHttps')) || (accessData('liveServer') && (accessData('liveSite')||accessData('devHttps')))?1:0;
	return $httpOK && ($_SESSION['masterPrefs']['sitewideSSL']=='yes'||(!empty($_SERVER['HTTPS'])&&($_SESSION['admin']!=1||$page!='')))?($retStr?'s':true):($retStr?'':false);
}

function standardAccessData($req='',$arg='',$arg2=''){ //3-17-25 - moved all standard accessData setup routines here
   global $accessArea, $subDomain;

   switch($req){
		#### COMMAND LINE TOOL PATH VARIABLES #### 12-13-23 - all compiled tools installed via HomeBrew on M1 Mac and symlinked from /opt/homebrew/bin/ to /usr/local/bin/
		case 'php': return accessData('liveServer',$arg)?'/usr/local/bin/php':'/usr/local/bin/php'.(getPhpVersion()<7?'5':'8'); break;
		case 'phpexcel': return accessData('liveServer',$arg)?'/home/tools/phpexcel/Classes/':'/Users/insource/Sites/__tools/phpexcel/Classes/'; break;
		case 'imageMagick': return accessData('liveServer',$arg)?"/usr/bin/":"/usr/local/bin/"; break; #FYI - newer image magick v7 DOESNT WORK WELL with svg!
		case 'ffmpeg': return accessData('liveServer',$arg)?'/usr/bin/ffmpeg':'/usr/local/bin/ffmpeg'; break;
		#case 'mp4box': return accessData('liveServer',$arg)?'/usr/bin/MP4Box':'/usr/local/bin/mp4box'; break; 12-10-25 no longer used
		case 'mailer': return accessData('liveServer',$arg)?'/home/tools/mailer/':'/Users/insource/Sites/__tools/mailer/'; break;
		case 'swiftmailer': return accessData('liveServer',$arg)?'/home/tools/swiftmailer/':'/Users/insource/Sites/__tools/swiftmailer/'; break;
		case 'mailsetup': return accessData('liveServer',$arg)?'/home/tools/mailsetup/':'/Users/insource/Sites/__tools/mailsetup/'; break;
		case 'slk': return accessData('liveServer',$arg)?'/home/tools/slk/':'/Users/insource/Sites/__tools/slk/'; break;
		case 'composer': return accessData('liveServer',$arg)?'/home/tools/composer/':'/Users/insource/Sites/__tools/composer/'; break;
		case 'pdftk': return accessData('liveServer',$arg)?'/usr/bin/pdftk':'/usr/local/bin/pdftk/'; break;
		case 'libheif': return accessData('liveServer',$arg)?'/usr/local/bin/heif-convert':'/usr/local/bin/heif-convert'; break; 
		case 'qrcode': return accessData('liveServer',$arg)?'/home/tools/phpqrcode/':'/Users/insource/Sites/__tools/phpqrcode/'; break;
		case 'cwebp': return accessData('liveServer',$arg)?'/usr/bin/cwebp':'/usr/local/bin/cwebp'; break;
      case 'simplepie':  return accessData('liveServer',$arg)?'/home/tools/simplepie':'/Users/insource/Sites/__tools/simplepie/'; break; //12-10-25 - only used by rss_track, and may not be used anywhere at all
      //return an array of reserved names that cannot be used as titles or pageURLs in the site page setup - exclude all files in the content folder, and add any other names required as well
		case 'reservedNames':
			$reservedNames=array_merge(scandir($_SERVER['DOCUMENT_ROOT'].'/content/'),scandir($_SERVER['DOCUMENT_ROOT'].'/content/pages/'),scandir($_SERVER['DOCUMENT_ROOT'].'/content/forms/'),array('home','content','images','css','js'),table_exists('allTables'));
			//remove any file extensions & return the resulting array
			function removeReservedExt(&$item,$key){if(strpos($item,'.')===0){$item='dir';}else{$item=explode('.',$item);if(count($item)>1){array_pop($item);}$item=implode('.',$item);}} array_walk($reservedNames,'removeReservedExt');
			//remove any duplicates and return
			return array_unique($reservedNames);
		break;
		//return array of available options for action/asset link select lists
		case 'assetOptions':
			$retArray=array(); #sitePanelSetup(); - now setup at top of this script
			foreach($_SESSION['sitePanels'] as $curPanel=>$panelData){
            if(!empty($panelData['altDB'])&&$arg2==1){continue;} //dont search or return data from altDBs - this will only produce errors - TLI 2-29-24 - ONLY do this if specifically requested - TLI 6-12-24
            if(!empty($panelData['assetOps'])&&empty($panelData['assetOps']['linkPage'])&&!empty($panelData['linkPage'])){$panelData['assetOps']['linkPage']=$panelData['linkPage'];} //make sure assetOps has linkPage data if needed
				if($arg=='catTableNames' && $panelData['categorized']==1){$retArray[]=$curPanel;} //for catTableNames, return any categorized records regardless of whether or not they have asset options
				elseif($arg=='tableNames' && $panelData['assetOps']){$retArray[]=$curPanel;} //if tableNames orcatTableNames argument was provided, return an array of table names only
				//return array of custom table page names - used when the page name doesnt match the database table name
				elseif($arg=='pageTableCheck'){$retArray[!empty($panelData['assetOps']['linkPage'])&&$panelData['assetOps']['linkPage']!='/'?$panelData['assetOps']['linkPage']:$curPanel]=$curPanel;} 
				elseif($arg=='tablePageCheck'){$retArray[$curPanel]=!empty($panelData['assetOps']['linkPage'])?$panelData['assetOps']['linkPage']:$curPanel;} //return an array of custom table page names - used when the page name doesnt match the database table name
				elseif($arg=='pageHiddenTableCheck'){ //return an array of custom table page names where the linkPage is HIDDEN from the URL - used to create short URLs that exclude table name and record ID, using only a records lookupURL
					if(!empty($panelData['assetOps']['hideLinkPage'])){$retArray[!empty($panelData['assetOps']['linkPage'])?$panelData['assetOps']['linkPage']:$curPanel]=$curPanel;}}
				elseif($arg=='pagesOnly'){ //return an array of any table whose records each have an individual page
					if($panelData['assetOps'] && (!$panelData['assetOps']['altRefType'] || strpos($panelData['assetOps']['altRefType'],'Hash')===false) && strpos('media_overlay file gallery_overlay',$panelData['assetOps']['sgl'])===false){
						$retArray[$curPanel]=$panelData['assetOps'];$retArray[$curPanel]['noDispOrder']=@$panelData['noDispOrder']?1:0;}}
				elseif(!$arg && $panelData['assetOps']){ //if no argument was sent, simply check to see if the current panel array includes asset options
					$retArray[$curPanel]=$panelData['assetOps'];
					$retArray[$curPanel]['noDispOrder']=@$panelData['noDispOrder']?1:0; //add the noDispOrder value, if available, from the main data array for this table - used in asset list setup
				}
			};
			return $retArray;
		break;
		//return array of available options for table record searching
		case 'searchOptions':
			$retArray=array(); #sitePanelSetup(); - now setup at top of this script
			foreach($_SESSION['sitePanels'] as $curPanel=>$panelData){
				if(!empty($panelData['searchOps'])/*&&empty($panelData['altDB'])*/){$retArray[$curPanel]=$panelData['searchOps'];}//include altDB TLI 6-12-24
			}
			return $retArray;
		break;
		//page table check - if the page portion of the URL is one of the keys below, then check the value as the DB table - this is used when the page2 value is an integer, indicating a thread record
		case 'pageTableCheck': #error_log('pageTableCheck, arg: '.$arg);
			$pageTables=accessData('assetOptions','pageTableCheck'); //get array of custom page names associated with database tables
			$pageTables['estore']='_estore_items'; //add any hard coded / standard page table associations
			if(!$pgVal=$pageTables[$arg]??''){ //if no match was found, check for a page link with values reversed
				$pageTables=accessData('assetOptions','tablePageCheck'); //get array of custom page names associated with database tables
				$pageTables['_estore_items']='estore'; //add any hard coded / standard page table associations
				#if($altTables=accessData('altTableDbCheck','list')){$pageTables=array_merge($pageTables,$altTables);}
				$pgVal=$pageTables[$arg];
			}
			return $pgVal;
		break;
		//if alternate databases are needed for any record threads, set that up here
		case 'altTableDbCheck': #error_log('altTableDbCheck arg: '.$arg.', arg2: '.$arg2);
			$altDbTables=array(); //these tables will NOT appear in this site's database and will NOT appear in the control panel setup area
			if(isset($_SESSION['sitePanels'])){foreach($_SESSION['sitePanels'] as $curPanel=>$panelData){if(isset($panelData['altDB'])){$altDbTables[$curPanel]=$panelData['altDB'];}}}
			if($arg=='list'){$retTbls=array(); foreach($altDbTables as $altTbl=>$altDB){$retTbls[$altTbl]=$altTbl;} return $retTbls;}
			elseif($arg2 && array_key_exists($arg2,$altDbTables)){#error_log('connect to alternate database: '.$altDbTables[$arg2][3]);
				if($arg=='connect'||$arg=='connectActive'){$newConnectStatus=connectDB($altDbTables[$arg2]);/*error_log('newConnectStatus: '.$newConnectStatus);*/} //if DB connection is requested, process here
				return $arg=='connect'?$newConnectStatus:1; //arg=='match' and arg=='connectActive' will both return 1 in all cases, OTHERWISE return value will indicate whether or not a NEW connection was established - 10/28/19 MAS fix
			}
			return 0;
		break;
		//setup global for category data
		case 'categoriesData':
			if(table_exists('_categories')){
				if(!isset($GLOBALS['categoriesData'])){$GLOBALS['categoriesData']=array(); $ctblRes=processDB('query',"SELECT * FROM `_categories`");
					while($ctblRow=processDB('assoc',$ctblRes)){$GLOBALS['categoriesData']['_'.$ctblRow['id']]=$ctblRow;}
				}
			}else{$GLOBALS["categoriesData"]=array();}
			//return either specific option or entire estore prefs array
			return $arg?$GLOBALS["categoriesData"][$arg]:$GLOBALS["categoriesData"];
		break;
		//read requested site setup pref values into a _SESSION array IF that has not already been done in this page call
		case 'setupPrefs':
			if(empty($GLOBALS[$arg."Prefs_set"])){
				$retArray=array();
				//NOTE that the estore prefs have been moved into the master prefs database - the estore prefs should no-longer be called, so this is just for safety if I missed updating any script
				$nRes=processDB('query',"SELECT `prefs` FROM `_site_setup` WHERE `name`='".($arg=='estore'?'master':$arg)."' LIMIT 1");
				if(processDB('rowCt',$nRes)>0){@$nRow=processDB('assoc',$nRes); $retArray=unserialize($nRow['prefs']);}
				//if this is the estore prefs, OR masterPrefs and the estore is active, also add any estoreSetup data
				if($arg=='estore'||($arg=='master'&&(accessData('estoreActive')||accessData('estoreForcePrefs')))){$retArray=array_merge($retArray,accessData('estoreSetup'));}
				//setup session if not a return array request, otherwise immediately return the array
				if($arg2!==0&&$arg2=='retArray'){return $retArray;}else{$_SESSION[$arg.'Prefs']=$retArray;}
				//indicate that this preference has been set
				$GLOBALS[$arg."Prefs_set"]=1;
			}
			//return requested pref if applicable
			if($arg2!==0&&$arg2!='retArray'){return @$_SESSION[$arg.'Prefs'][$arg2];}
		break;
		//check to see if the current user has special site access permissions - ie, printshop and qccheck, etc.
		//we can also alter the current accessArea to direct a special user to a specific area immediately, instead of the usual siteHome
		case 'userProfile':
			$userPrivies=0;
			//first see if the user has special permissions defined by the current user's $_SESSION['userID'] value
			/*switch($_SESSION['userID']){
				case 'blogadmin':
					$_SESSION['userProfile']=array('type'=>'user','name'=>'Blog Admin');
					$userPrivies=array('blog'=>1);
				break;
				## see trainingleadersinternational.org for more examples ##
			}*/
			if(!$userPrivies){
				#error_log(hashValue($_SESSION['userID'],accessData('getSalt'),1,0));
				//if no userPrivies were set above, check the following user type options
				//first see if we have a backend uber user setup that always has access to everything
				if(hashValue($_SESSION['userID'],accessData('getSalt'),1,0)==accessData('masterUser') && hashValue(decryptData(accessData('encstr'),$_SESSION['userPswd']),accessData('getSalt'),1,0)==@accessData('masterPswd')){
					//this is a master user, so grant full admin access here
					$_SESSION['admin']=1; $userPrivies=array();
					#$_SESSION['userProfile']=array('type'=>'user','name'=>$_SESSION['userID']);
					$_SESSION['userProfile']=array('type'=>'user','userRecID'=>9999,'name'=>$_SESSION['userID'],'userID'=>$_SESSION['userID'],'userName'=>accessData('masterName'),'eAdd'=>accessData('masterEmail'),'masterUser'=>1);
					foreach($_SESSION['sitePanels'] as $k => $v){$userPrivies[$k]=1;}
				}elseif(count($_SESSION['guestRecords'])>0){
					//if guest records were found for this user ID, setup this user to just have access to the guestAccess area of the site
					$_SESSION['userProfile']=array('type'=>'guest','name'=>$_SESSION['userID']);
					$userPrivies=1;
					$accessArea='guestAccess';
				}elseif(strip_tags($_REQUEST['emlnk'])==1 && accessData('loginFields')==2){
					//emlnk logins do not carry the user password, so fetch that here if the current userID exists AND accessData('loginFields')==2
					@$usrRes=processDB('query',"SELECT * FROM `_users` WHERE `userID`='".$_SESSION['userID']."' LIMIT 1");
					@$usrRow=processDB('assoc',$usrRes);
					if($usrRow){$_SESSION['userPswd']=encryptData(accessData('encstr'),$usrRow['userPswd'],1);}
				}elseif(strip_tags($_REQUEST['adlnk'])==1){
					//nothing here for now
				}
			}
			//now return the current user access privies
			return $userPrivies;
		break;
		//now do the inverse - send the correct passwords for a given area, defined above, for use in email links, etc.
		case 'accessType': //see jotsmarketing.com _setup.php for more examples
			switch($arg){
				/*case 'imgSubmit': return "imagesqc"; break;*/
			}
		break;
		//setup navigation restrictions for certain users
		case 'navSetup':
			//make curNav global so we can update it here
			$addTab=1; $curNav=$arg;
			//only include the admin tab if the current user has admin access
			if($curNav['areaName']=='adminPanels' && $_SESSION['admin']!=1){$addTab=0;}
			//restrict guests to the guest access area UNLESS a guest has permission for the current tab
			if($_SESSION['userProfile']['type']=='guest' && $curNav['areaName']!="guestAccess" && !isset($_SESSION['guestRecords'][$curNav['areaName'].'Access'])){$addTab=0;}
			//in the guest area, put the guest user's name in the tab - UNLESS there are no specific records available for this user, in which case we hide this tab
			if($_SESSION['userProfile']['type']=='guest' && $curNav['areaName']=="guestAccess"){if(!isset($_SESSION['guestRecords']['noRecords'])){$curNav['tabName']=$_SESSION['userProfile']['name'];}else{$addTab=0;}}
			//only show the guest access area to guest users
			if($_SESSION['userProfile']['type']!='guest' && $curNav['areaName']=="guestAccess"){$addTab=0;}
			//print 'script addTab='.$addTab.'<br>';
			//return the current addTab state, and the curNav with any modifications
			return array($addTab,$curNav); 
      break;
		
		#### BROWSER AND PLATFORM CHECKS ####
		case 'isMac': if(strpos($_SERVER["HTTP_USER_AGENT"],"Macintosh")!==false){return 1;}else{return 0;} break;
		case 'isChrome': if(strpos($_SERVER["HTTP_USER_AGENT"],"Chrome")!==false){return 1;}else{return 0;} break;
		case 'isSafari': if(strpos($_SERVER["HTTP_USER_AGENT"],"Safari")!==false && strpos($_SERVER["HTTP_USER_AGENT"],"Chrome")===false){return 1;}else{return 0;} break;
		case 'isCamino': if(strpos($_SERVER["HTTP_USER_AGENT"],"Camino")!==false){return 1;}else{return 0;} break;
		case 'isFF': if(strpos($_SERVER["HTTP_USER_AGENT"],"Firefox")!==false && strpos($_SERVER["HTTP_USER_AGENT"],"Camino")===false){return 1;}else{return 0;} break;
		case 'isIE': if(strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")!==false||strpos($_SERVER["HTTP_USER_AGENT"],"Trident")!==false){return 1;}else{return 0;} break;
		case 'isIE6': if(strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")!==false && intval(substr($_SERVER["HTTP_USER_AGENT"],strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")+5,2))==6){return 1;}else{return 0;} break;
		case 'isIE7': if(strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")!==false && intval(substr($_SERVER["HTTP_USER_AGENT"],strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")+5,2))==7){return 1;}else{return 0;} break;
		case 'isIE8': if(strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")!==false && intval(substr($_SERVER["HTTP_USER_AGENT"],strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")+5,2))==8){return 1;}else{return 0;} break;
		case 'isIE<8': if(strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")!==false && intval(substr($_SERVER["HTTP_USER_AGENT"],strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")+5,2))<8){return 1;}else{return 0;} break;
		case 'isIE9': if(strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")!==false && intval(substr($_SERVER["HTTP_USER_AGENT"],strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")+5,2))==9){return 1;}else{return 0;} break;
		case 'isIE<9': if(strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")!==false && intval(substr($_SERVER["HTTP_USER_AGENT"],strpos($_SERVER["HTTP_USER_AGENT"],"MSIE")+5,2))<9){return 1;}else{return 0;} break;
		case 'isIE>9': if(strpos($_SERVER["HTTP_USER_AGENT"],"Trident")!==false){return 1;}else{return 0;} break;
		case 'isIE<10': if(accessData('isIE') && !accessData('isIE>9')){return 1;}else{return 0;} break;
		case 'isEdge': if(strpos($_SERVER["HTTP_USER_AGENT"],"Edge")!==false){return 1;}else{return 0;} break;
		case 'isEdge2': if(strpos($_SERVER["HTTP_USER_AGENT"],"Edg/")!==false){return 1;}else{return 0;} break;
   }
   return false;
}

function getPhpVersion(){
	if(!isset($GLOBALS['phpVers'])){$GLOBALS['phpVers']=floatval(phpversion());}
	return $GLOBALS['phpVers'];
}

function adjustMemoryLimit($minMemory=64){
	#error_log('adjustMemoryLimit, minMemory: '.$minMemory.', mem limit pre: '.ini_get('memory_limit'));
	$curMemory=intval(ini_get('memory_limit'));
	if($curMemory<$minMemory){ini_set('memory_limit', $minMemory.'M');}
	#error_log('adjustMemoryLimit, mem limit post: '.ini_get('memory_limit'));
}

//connect to the database
function connectDB($DBhost="",$DBuser="",$DBpswd="",$DBname="",$DBflag=""){
	//if first argument is an array, assume it holds all database connect credentials
	if(is_array($DBhost)){ 
		$DBvals=$DBhost;
		#list($DBhost,$DBuser,$DBpswd,$DBname,$DBflag)=$DBhost; //this should work, but would like to test first
		$DBhost=$DBvals[0];
		$DBuser=$DBvals[1];
		$DBpswd=$DBvals[2];
		$DBname=$DBvals[3];
		$DBflag=$DBvals[4];
	}
	if($DBhost==1){$DBflag=1;$DBhost="";} //if DBhost==1 then we are only setting the DBflag value and clearing all other values - setup for TLI Canada to force alt DB use in _setup_enc.php
	#error_log('connectDB, DBhost='.$DBhost.', DBuser='.$DBuser.', DBpswd='.$DBpswd.', DBname='.$DBname.', DBflag='.$DBflag);
	//if argument was not sent, use the defaults to connect to the database here
	if(!$DBhost){$DBhost=accessData('DBhost',$DBflag);}
	if(!$DBuser){$DBuser=accessData('DBuser',$DBflag);}
	if(!$DBpswd){$DBpswd=accessData('DBpswd',$DBflag);}
	if(!$DBname){$DBname=accessData('DBname',$DBflag);}
	#error_log('connect request: '.$DBname.', activeDB: '.$GLOBALS['activeDB']);
	//connect to the datbase if needed
	if($DBhost && $DBuser && $DBpswd && $DBname && (empty($GLOBALS['activeDB']) || $GLOBALS['activeDB']!=$DBname)){
		if(getPhpVersion()>5.6 || accessData('DBconnect')=='mysqli'){
			if(isset($GLOBALS['sqlObj'])){processDB('closeDB');}
			$GLOBALS['sqlObj']=new mysqli($DBhost, $DBuser, $DBpswd, $DBname);
			if($err=processDB('errorCk')){
				die("Unable to establish database connection. <br>Error:".$err);
			}
			processDB('charSet',(accessData('DBUTF8')?'utf8':'latin1')); //make sure all queries are carried out in designated character set
		}else{ 
			if(!@mysql_connect($DBhost,$DBuser,$DBpswd)){ //if the database cant be found at all, just die here to avoid a redirect loop
				die("Unable to establish database connection. <br>Error:".mysql_error());
			}
			if(!@mysql_select_db($DBname)){ //if the database cant be found at all, just die here to avoid a redirect loop
				die("Unable to open the database.<br>Please try again later.");
			}
			mysql_set_charset(accessData('DBUTF8')?'UTF8':'latin1'); //make sure all queries are carried out in designated character set
		}
		$GLOBALS['activeDB']=$DBname; //save the current database name
		return 1;
	}
	return 0; //return zero if no new connection was made
}

function processDB($req,$arg=0,$val=0){
	//make sure a mysqli object is available
	if(empty($GLOBALS['sqlObj'])){connectDB();}
	//if a query should be run, do that first
	if(strpos($req,'query')===0 && is_string($arg)){ #error_log($arg);
		$arg=$GLOBALS['sqlObj']->query(strval($arg));
	}
	if($req=='query'){return $arg;}
	//run additonal operations if requested 
	switch($req){
		case 'queryRowCt':
		case 'rowCt':
			return is_object($arg)?$arg->num_rows:false;
		break;
		case 'queryAssoc':
		case 'assoc':
			return is_object($arg)?$arg->fetch_assoc():false;
		break;
		case 'array':
			return is_object($arg)?$arg->fetch_array():false;
		break;
		case 'row':
			return is_object($arg)?$arg->fetch_row():false;
		break;
		case 'field':
			return is_object($arg)?$arg->fetch_field():false;
		break;
		case 'seek':
			return is_object($arg)?$arg->data_seek($val):false;
		break;
		case 'affectedRows':
			return $GLOBALS['sqlObj']->affected_rows;
		break;
		case 'insertID':
			return $GLOBALS['sqlObj']->insert_id;
		break;
		case 'escape':
			return $GLOBALS['sqlObj']->escape_string($arg?$arg:''); //real_escape_string()
		break;
		case 'selectDB':
			$GLOBALS['sqlObj']->select_db($arg);
		break;
		case 'charSet':
			return $GLOBALS['sqlObj']->set_charset($arg);
		break;
		case 'errorCk':
			return $GLOBALS['sqlObj']->connect_errno?$GLOBALS['sqlObj']->connect_error:'';
		break;
		case 'freeRes':
			if(is_object($arg)){$arg->free();}
		break;
		case 'closeRes':
			return is_object($arg)?$arg->close():0;
		break;
		case 'closeDB':
			return $GLOBALS['sqlObj']->close();
		break;
	}
}

//1-23-25 - added for Inspire to mitigate potential header host injection threats
function validHostCheck(){
   if(!empty(accessData('allowedHosts'))){
      if(!in_array($_SERVER['HTTP_HOST'],accessData('allowedHosts'))){
         header("HTTP/1.1 400 Bad Request");
         die("<h3>Unauthorized Host Requested</h3>");
      }
   }
}

function setupTrackUserIP($init=0,$ctCode=""){ #error_log('setupTrackUserIP'); //called by index.php and possibly other scripts in the future when needed
   if(isWebBot($_SERVER['HTTP_USER_AGENT'])){return;}
   // Virginia: 199.115.118.123 // California: 103.170.73.52 // MN: 173.165.243.209 // Canada IP sample: 142.161.149.182 // US IP sample: 74.33.198.14
   if($init && (($_GET['resetIP'] || $_GET['clearIP']) && isset($_SESSION['userIP']))){ #error_log('clear IP location data');
      unset($_SESSION['userIP']);unset($_SESSION['regionIP']);unset($_SESSION['countryIP']);unset($_SESSION['canadaIP']);unset($_SESSION['usIP']);
   } 
   if(!$_GET['clearIP'] && (($init && ($ctCode || $_GET['ctcode'] || $_GET['devIP'])) || !isset($_SESSION['userIP']))){# error_log('setup IP location data');
      $_SESSION['userIP']=!empty($_GET['devIP'])?$_GET['devIP']:$_SERVER['REMOTE_ADDR']; //use remote IP or provided dev IP - Canada IP sample: 142.161.149.182, US IP sample: 74.33.198.14
      $geoData=!empty($ctCode)||!empty($_GET['ctcode'])?array('countryCode'=>$ctCode?$ctCode:alphaNumOnly($_GET['ctcode']),'regionCode'=>''):getIpData($_SESSION['userIP']); #errorLogArray($geoData);
      $_SESSION['regionIP']=$geoData['regionCode'];
      $_SESSION['countryIP']=!empty($geoData['countryCode'])?$geoData['countryCode']:'US'; //default to US #error_log('countryIP set: '.$_SESSION['countryIP']);
      $_SESSION['canadaIP']=$_SESSION['countryIP']=='CA'?1:0;
      $_SESSION['usIP']=$_SESSION['countryIP']=='US'?1:0; 
      #error_log('countryIP: '.$_SESSION['countryIP'].', regionIP: '.$_SESSION['regionIP'].', canadaIP: '.$_SESSION['canadaIP'].', usIP: '.$_SESSION['usIP']);
      //reload master and store prefs since they may be affected by these IP updates
      unset($GLOBALS['estorePrefs']); unset($GLOBALS["masterPrefs_set"]); unset($GLOBALS["estorePrefs_set"]); accessData('setupPrefs','master');
      if(accessData('estoreActive')&&accessData('estoreSetup','canadaContentByIP')&&$_SESSION['cart']){unset($_SESSION['cart']);} //reset the cart if switching countries
   }
}

function GDPRrules($ret='country'){ #error_log('GDPRrules, ret: '.$ret);
   $noTrackIP=empty(accessData('trackLocByIP'))?1:0; //do NOT call setupTrackUserIP here, since several scripts may reference this function, and sometimes we don't care if trackIP data is used
   $gCountry=empty($_SESSION['countryIP'])?'US':$_SESSION['countryIP'];
   $gState=empty($_SESSION['regionIP'])?'':$_SESSION['regionIP'];
   $optInReq=$gCountry=='US' && !empty($gState) && in_array($gState,array('VA','CA','CO','CT','DE','IN','MT','OR','TN','TX'))?1:0; //9-13-24 Opt In States
   #error_log('noTrackIP: '.$noTrackIP.', gCountry: '.$gCountry.', gState: '.$gState.', optInReq: '.$optInReq);
   switch($ret){
      case 'country': return $gCountry; break;
      case 'state': return $gState; break;
      case 'optInReq': return $noTrackIP?0:$optInReq; break;
      case 'showOpts': return $noTrackIP || $gCountry!='US' || $optInReq?1:0; break;
      case 'YouTubeNoCookie':
         return !empty($_COOKIE['GDPR_Preferences']) && strpos($_COOKIE['GDPR_Preferences'],'acceptall')===false && strpos($_COOKIE['GDPR_Preferences'],'target|yes')===false?true:false;
      break;
      case 'perform':
      case 'target':
      case 'stats': //called when individual scripts need permission for certain kinds of tracking
         #return !empty(accessData('GDPR')) && $_SESSION['masterPrefs']['GDPR_show']=='yes' && strpos($_COOKIE['GDPR_Preferences']??'','acceptall')===false && strpos($_COOKIE['GDPR_Preferences']??'',$ret.'|yes')===false?false:true;
         return empty($_COOKIE['GDPR_Preferences']) || strpos($_COOKIE['GDPR_Preferences'],'acceptall')!==false || strpos($_COOKIE['GDPR_Preferences'],$ret.'|yes')!==false?true:false;
      break;
      default: return false; break;
   }
}

//created for TLI giving form - function to help prevent runaway abuse of giving forms - block IP addresses from processing transactions after a certain - 7-5-23 xData added for CSC troubleshooting
function queryTxnFailTable($rtMsg='',$eAdd='',$orderID='',$amount='',$retFail=0,$xData='',$showReferrer=0){
	if($rtMsg=='checkCartVals'){ //check the email address against known scam addresses and kill here if a match is found - 9-14-22 Moore sites
		if($_SESSION['masterPrefs']['orderScamEmail']&&($_SESSION['cart']['billing']['email']||$_SESSION['cart']['shipping']['email']||$_SESSION['usract']['eAdd'])){
			$eAdd=decryptData(accessData('encstr'),$_SESSION['cart']['billing']['email']?$_SESSION['cart']['billing']['email']:($_SESSION['cart']['shipping']['email']?$_SESSION['cart']['shipping']['email']:$_SESSION['usract']['eAdd']));
			$emCkList=explode("\n",$_SESSION['masterPrefs']['orderScamEmail']);
			foreach($emCkList as $emCk){
				$emCk=trim($emCk);
				if(strpos($eAdd,$emCk)!==false){error_log('queryTxnFailTable killed txn on email match: '.$eAdd.' - '.$emCk);die;}
			}
		}
		return; //dont continue below, as this step is not meant to update the txnFailTable
	}
	if(!table_exists('_txn_failures')){return;} //make sure the txn failures table exists, otherwise exit
	if($rtMsg=='check'){
		//if the number of failures at this IP address in the past exceeds the amount specified in $failHourSpan, OR fail velocity exceeds set limit, kill the script here
		$failDieCt=accessData('txnFailDieCt')?accessData('txnFailDieCt'):6;
		$failHourSpan=accessData('txnFailHourSpan')?accessData('txnFailHourSpan'):20;
		$failVelocity=accessData('txnFailVelocity')?accessData('txnFailVelocity'):8;
		//test velocity and frequency
		$q="SELECT `id` FROM `_txn_failures` WHERE (`IP`='".$_SERVER['REMOTE_ADDR']."'".
		(!$eAdd?"":" OR `eAdd`='".escapeString(encryptData(accessData('encstr'),$eAdd,1))."'").
		(!$orderID?"":" OR `orderID`='".escapeString($orderID)."'").")"; //DONT test amount at the moment unless used as an "AND" criteria, since its totally conceivable that the same amount would exist in separate failures within 20 hours
		$failTime=processDB('queryRowCt',$q." AND `tStamp`>'".(time()-$failVelocity)."'");
		$failCt=$failTime?0:processDB('queryRowCt',$q." AND `tStamp`>'".(time()-($failHourSpan*3600))."'");
		if($failTime>0||$failCt>=$failDieCt){
			error_log('queryTxnFailTable killed txn: '.($failTime?'velocity':'frequency').' fail - IP: '.$_SERVER['REMOTE_ADDR'].', eAdd: '.$eAdd.', failCt: '.$failCt.', failDieCt: '.$failDieCt.', failVelocity: '.$failVelocity.', failTimeframe: '.round($failHourSpan*3600));
			if($retFail){return 1;}else{die;}
		}
	}else{
		$q="INSERT INTO `_txn_failures` (`id`,`IP`,`eAdd`,`orderID`,`amount`,`error`,`tStamp`".($xData?",`data`":"").($showReferrer?",`referrer`":"").") ".
		"VALUES('0','".$_SERVER['REMOTE_ADDR']."','".escapeString(encryptData(accessData('encstr'),$eAdd,1))."','".escapeString($orderID)."','".escapeString($amount)."','".escapeString($rtMsg)."','".time()."'".
      ($xData?",'".escapeString($xData)."'":"").($showReferrer?",'".escapeString($_SERVER['HTTP_REFERER'])."'":"").")";
		processDB('query',$q);
	}
}

//javascript variable setup shared by frontend and admin
function sharedJSvars($isAdmin=0){ ob_start(); ?>
	<script type="text/javascript">
		var adminPanel=<?php print $isAdmin?1:0; ?>;
		//live or dev site
		var liveSite=<?php print accessData('liveSite')?1:0; ?>;
		//set variables for video size
		var vWidthSD=<?php print $_SESSION['mediaDef']['video']['dispW']; ?>;
		var vHeightSD=<?php print $_SESSION['mediaDef']['video']['dispH']; ?>;
		var vWidthHD=<?php print $_SESSION['mediaDef']['videoHD']['dispW']; ?>;
		var vHeightHD=<?php print $_SESSION['mediaDef']['videoHD']['dispH']; ?>;
      var noPgUpdateDef=<?php print accessData('noPgUpdateDef')?1:0; #3-18-23 DBH ?>;
      //browser type
      //2-13-24 - Safari on iPad does NOT indicate a tablet device
      //https://stackoverflow.com/questions/25241932/detect-if-the-user-is-navigating-through-the-safari-mobile-browser-on-iphone
      //https://forums.developer.apple.com/forums/thread/119186?page=2
		var mobileSafari = !!navigator.userAgent.match(/Version\/[\d\.]+.*Safari/) && "ontouchend" in document?1:0; //need to set this first for possible iPad detection below
		var isSafari=<?php print accessData('isSafari')?1:0; ?>;
		var isFirefox=<?php print accessData('isFF')?1:0; ?>;
		var isChrome=<?php print accessData('isChrome')?1:0; ?>;
		var isIE=<?php print accessData('isIE')?1:0; ?>;
		var isIE6=<?php print accessData('isIE6')?1:0; ?>;
		var isIE7=<?php print accessData('isIE7')?1:0; ?>;
		var isIE8=<?php print accessData('isIE8')?1:0; ?>;
		var isltIE8=<?php print accessData('isIE<8')?1:0; ?>;
		var isIE9=<?php print accessData('isIE9')?1:0; ?>;
		var isltIE9=<?php print accessData('isIE<9')?1:0; ?>;
		var isgtIE9=<?php print accessData('isIE>9')?1:0; ?>;
		var isEdge=<?php print accessData('isEdge')?1:0; ?>;
		//device type
		var appleDevice=<?php print isAppleDevice(); ?>;
		var mobileDevice=<?php print isMobileDevice(); ?>;
		var tabletDevice=appleDevice&&mobileSafari&&!mobileDevice?1:<?php print isTabletDevice(); //2-13-24 Safari on iPad does NOT reveal that it is a tablet browser, so get around that here with javascript ?>;
		var mobileOrTabletDevice=tabletDevice||mobileDevice||mobileSafari?1:0;<?php #print isMobileDevice('',1); //2-13-24 - Safari on iPad does NOT indicate a tablet device ?> 
		<?php #print '"'.$_SERVER["HTTP_USER_AGENT"].'"'; ?>
		<?php #print '"'.$_SERVER["HTTP_USER_AGENT"].'"'; ?>
	</script>
	<?php return ob_get_clean();
}

function webfontHeaderSetup(&$fLoads,$fLoadGroup='head',$fPreConnect=0){ #error_log('webfontHeaderSetup, loadgroup: '.$fLoadGroup);
	$retHTML=""; $webFontLoader=array(); $useWebfontLoader=!empty(accessData('webFontLoader'))?1:0;
	//add remote OR local webfonts - configured via _setup.php
	if($webFontURLs=accessData('webFontURLs')){
      //add preconnect (like rel="dns-prefetch") for webfont hosts if being used - suggested by LightHouse audit
      if($fPreConnect){
         $fontCheck=implode(",",$webFontURLs);
         if(strpos($fontCheck,'fast.fonts.net')!==false){$retHTML.='<link rel="preconnect" href="https://fast.fonts.net" crossorigin />';}
         if(strpos($fontCheck,'fonts.googleapis.com')!==false){$retHTML.='<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin /><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />';}
         if(strpos($fontCheck,'use.typekit.net')!==false){$retHTML.='<link rel="preconnect" href="https://use.typekit.net" crossorigin /><link rel="preconnect" href="https://p.typekit.net" crossorigin />';}
      }
		//setup webfont loading
		foreach($webFontURLs as $fURL){
			$fName=""; if(is_array($fURL)){$fName=$fURL[0];$fURL=$fURL[1];} //split up array values if needed - if using webfontloader, entries should ALWAYS be an array -> array(font-name,font-link) see TLI site for example
			if(strpos($fURL,'/')===0&&strpos($fURL,'//')!==0){ //add local font files to the file loading script
				if($useWebfontLoader && $fName!=""){
					$webFontLoader['custom']['urls'][]=$fURL; $webFontLoader['custom']['families'][]=$fName;
				}else{
					$fLoads[(strpos($fURL,'.js')!==false?'js':'css').'-'.$fLoadGroup]['files'][]=$fURL;
				}
			}else{
				if($useWebfontLoader && $fName!=""){
					$webFontLoader[$fName][]=$fURL;
				}else{
					if(strpos($fURL,'http')!==false){$fURL=str_replace('http:','',str_replace('https:','',$fURL));} //remove the URL prefix altogether
					$fURLparts=explode('?',$fURL);
					if(substr($fURLparts[0],-3,3)=='.js'){
						$retHTML.='<script type="text/javascript" src="'.$fURL.'"></script>';
					}else{
                  //12/8/26 REMOVED - this is apparently redundant when placed right next to the stylesheet in the header - only useful if loading stylesheets asynchronously (Google this) which has its own LCP and CLS dangers
						#$retHTML.='<link rel="preload" as="style" href="'.$fURL.'" />'; //add font preload - suggested by Google PageSpeed Insights 
						$retHTML.='<link type="text/css" rel="stylesheet" href="'.$fURL.'" />';
					}
				}
			}
		}
		//add fonts via webfont loader if specified
		if(count($webFontLoader)>0){
			$fLoads['js-'.$fLoadGroup]['files'][]="/_js/webfontloader-1.6.28.js"; //add the webfontloader script to the header JS files array
         #errorLogArray($fLoads['js-'.$fLoadGroup]['files']);
         //add font preload - suggested by Google PageSpeed Insights
		    if(!empty($webFontLoader['custom']['urls'])){foreach($webFontLoader['custom']['urls'] as $url){if(strpos($url,'.css')!==false){$retHTML.='<link rel="preload" as="style" href="'.$url.'">'."\n";}}}
		    if(!empty($webFontLoader[$fName])){foreach($webFontLoader[$fName] as $url){if(strpos($url,'.css')!==false){$retHTML.='<link rel="preload" as="style" href="'.$url.'">'."\n";}}}
			ob_start(); 
			#if($fLoadGroup=='head'){ ?><script type="text/javascript"><?php #} ?>
				WebFontConfig = {
					loading: function() {},
					active: function() {if(typeof fixedTextResize==="function"){fixedTextResize();}}, //TLI - recheck text sizing once these fonts are fully loaded
					inactive: function() {},
					timeout: 4000,
					<?php $wlLoaders="";
					foreach($webFontLoader as $wlType => $wlFonts){
						$wlLoaders.=($wlLoaders?",\n":"").$wlType.': {';
						switch($wlType){
							case 'custom': $wlLoaders.="families: ['".implode("','",$wlFonts['families'])."'], urls: ['".implode("','",$wlFonts['urls'])."']"; break;
							case 'google': $wlLoaders.="families: ['".implode("','",$wlFonts)."']"; break;
							case 'monotype': $wlLoaders.="projectId: '".$wlFonts[0]."'"; break;
						}
						$wlLoaders.='}';
					}
					print $wlLoaders;
					?>
				};
				WebFont.load(WebFontConfig);
			<?php #if($fLoadGroup=='head'){ ?></script><?php $GLOBALS['headHTML'].=ob_get_clean();#}else{$GLOBALS['footerJS'].=ob_get_clean();} //headHTML will be added AFTER head-js scripts, so WebFont.load() function will be available
		}
	}
   return $retHTML;
}

function strongAcctPswdCheck($pwd){
   $msg="";
   $minChars=!empty(accessData('adminConfig','pswdMinChars'))?accessData('adminConfig','pswdMinChars'):10;
	if(strlen(trim($pwd))<$minChars){
		$msg.=($msg?"<br />":"")."Your password must be at least ".$minChars." characters long";
	} if(!preg_match('/[A-Z]/', $pwd)){
		$msg.=($msg?"<br />":"")."Your password must contain at least 1 uppercase character";
	} if(!preg_match('/[a-z]/', $pwd)){
		$msg.=($msg?"<br />":"")."Your password must contain at least 1 lowercase character";
	} if(!preg_match('/[0-9]/', $pwd)){
		$msg.=($msg?"<br />":"")."Your password must contain at least 1 number";
	} if(preg_replace("/[^a-zA-Z0-9\s]/","",$pwd) == $pwd){
		$msg.=($msg?"<br />":"")."Your password must contain at least 1 symbol";
	}
	return $msg;
}

function htmlEmailTemplateAvailable($altTemplate=""){ //form email template is used generically - used by forms.php, acct-functions.pgp, txn_functions.php and possibly other scripts
   $emTemplate=$altTemplate?$altTemplate:(accessData('formBuilderHtmlEmailTemplatePath')?accessData('formBuilderHtmlEmailTemplatePath'):'/content/templates/form_email_template.php');
   return $emTemplate && file_exists($_SERVER['DOCUMENT_ROOT'].$emTemplate)?$emTemplate:false;
}

function addHTMLEmailTemplate($msg="",$title="",$rt="",$retNonTemplate=0,$altTemplate="",$noAddHTML=0,$unsubLink=""){ //generate HTML email if a template is available - $unsubLink added 5-19-25 DBH, used in template
   if($emTemplate=htmlEmailTemplateAvailable($altTemplate)){
      if(!$noAddHTML){$msg='<p>'.nl2br($msg).'<p>';}
      $noDirectLink=1; ob_start(); include($_SERVER['DOCUMENT_ROOT'].$emTemplate); $receiptTemplate=ob_get_clean(); 
      $msg=str_replace('#CONTENT#',$msg,$receiptTemplate);
      $msg=str_replace('#TITLE#',$title,$msg);
      if($rt!='web'){$msg=prepEmailContent($msg,0);}
   }
   return $emTemplate||$retNonTemplate?$msg:''; 
}

function errorLogArray($arr,$pgDisp=0){
	if($arr){
      ob_start();print_r($arr);$tmp=ob_get_clean();
      if($pgDisp){print '<pre>'.$tmp.'</pre>';exit;}
      else{error_log($tmp);}
   }
}

function recordPageNotFound(){
   if(table_exists('_page_not_found')){ //only record missing URLs ONCE per IP address, and only one missing URL per 2 minutes per IP address (avoid random robot URL searches)
      #if(processDB('queryRowCt',"SELECT * FROM `_page_not_found` WHERE `IP`='".escapeString($_SERVER['REMOTE_ADDR'])."' AND `URL`='".escapeString($_SERVER['REQUEST_URI'])."'")==0){
      if(processDB('queryRowCt',"SELECT * FROM `_page_not_found` WHERE `IP`='".escapeString($_SERVER['REMOTE_ADDR'])."' AND (`URL`='".escapeString($_SERVER['REQUEST_URI'])."' OR `tStamp`>".(time()-120).")")==0){
         processDB('query',"INSERT INTO `_page_not_found` (`id`,`IP`,`URL`,`tStamp`) VALUES('0','".escapeString($_SERVER['REMOTE_ADDR'])."','".escapeString($_SERVER['REQUEST_URI'])."','".time()."')");
      }
   }
}

function getIpData($ipCheck){//10-4-23 HODAG //CA IP: 142.161.149.182, US IP: 74.33.198.14
   #error_log('new geo lookup, IP: '.$ipCheck.', UserAgent: '.$_SERVER['HTTP_USER_AGENT'].', Referrer: '.$_SERVER['HTTP_REFERER']); #errorLogArray($ret);
   $retArr=array();
   //8-23-24 - check for database entries to save geo calls
   $geoTbl=table_exists('_geolocations')?1:0;
   if($geoTbl){
      if($gCk=processDB('queryAssoc',"SELECT * FROM `_geolocations` WHERE `IP`='".escapeString($ipCheck)."' ORDER BY `tStamp` DESC LIMIT 1")){ #error_log('old geo for '.$ipCheck);
         #$retArr=json_decode($gCk['data'],1); #errorLogArray($retArr);
         $retArr=unserialize($gCk['data']); #errorLogArray($retArr);
      }
   }
   //if still here, no table row was found so run full query
   if(!$retArr){#error_log('new geo lookup');
      $ipLookupKey=accessData('trackLocByIPkey')??"";#!empty(accessData('trackLocByIPkey'))?accessData('trackLocByIPkey'):'free';
      #if($retRaw=basicCurlCall('http://www.geoplugin.net/json.gp?ip='.$ipCheck,1,0)){ //9-11-25 MOORE - geoplugin is no longer free
      #if($retRaw=basicCurlCall('https://free.freeipapi.com/api/json/'.$ipCheck,1,0)){ #error_log('new geo for '.$ipCheck); //unreliable
      #if($retRaw=basicCurlCall('https://api.db-ip.com/v2/'.$ipLookupKey.'/'.$ipCheck,1,0)){ //more expensive
      if($retRaw=basicCurlCall('https://api.ipapi.is/?q='.$ipCheck.'&key='.$ipLookupKey,1,0)){#error_log('call successful for IP '.$ipCheck);
         $ret=json_decode($retRaw,1); #error_log($retRaw);
         if($ret && is_array($ret)){
            $retArr=array('countryCode'=>$ret['location']['country_code']??"",'regionCode'=>'');
             if(!empty($ret['location']['state'])){
               $regCodes=array_flip(selectLists('','statesprovinces','','retarray',0));
               $retArr['regionCode']=$regCodes[$ret['location']['state']]??'';
            }
            if($geoTbl && !empty($retArr['countryCode'])){
               processDB('query',"INSERT INTO `_geolocations` (`id`,`IP`,`data`,`tStamp`) VALUES('0','".escapeString($ipCheck)."','".escapeString(serialize($retArr))."','".time()."')");
            }
         }
         if(accessData('trackLocPushToGA')){ #error_log('trackLocPushToGA'); //9-15-25 HODAG - added for Brad to track
            global $footHTML; 
            $footHTML=($footHTML??"").'<script>
            window.dataLayer = window.dataLayer || []; 
            window.dataLayer.push({
               event: "userLocation",
               Country: "'.$retArr['countryCode'].'",
               Region: "'.$retArr['regionCode'].'"
             });
            </script>';
         }
      }
   } #errorLogArray($retArr);
   if(empty($retArr['countryCode']) && accessData('trackLocByIPalert')){ //send admin alert that the geolocation check could not identify a country (may have hit quota)
      $GLOBALS['Recipient']=accessData('masterEmail');	
      $GLOBALS['Subject']='ALERT: IP Geo Location Lookup Failed - '.date("n/j/y",time());
      $GLOBALS['Message']='Site: '.siteHostURL()."\n\nDate/Time: ".date("n/j/y g:ia",time())."\n\nRaw Data from IP lookup API: \n\n".$retRaw;
      $mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
   }
   return $retArr;
}

function isWebBot($usrAgent){ //https://deviceatlas.com/blog/most-active-crawlers-list
   if(!isset($GLOBALS['isWebBot'])){
      $isBot=0;
      $bot_list = array( 
         'Googlebot', 'Baiduspider', 'ia_archiver', 'okhttp', 'adsbot', //'HeadlessChrome',
         'R6_FeedFetcher', 'NetcraftSurveyAgent', 'Nessus', 'SemrushBot', 'AhrefsBot', 'petalbot',
         'Sogou web spider', 'bingbot', 'Yahoo! Slurp', 'YandexBot', 'DuckDuckBot', 'LinkedInBot', 
         'facebookexternalhit', 'PrintfulBot', 'msnbot', 'Twitterbot', 'UnwindFetchor', 'urlresolver'
      ); 
      foreach($bot_list as $bot){
         if(stripos($usrAgent,$bot)!==false){/*error_log('FOUND BOT');*/$isBot=1;break;}
      }
      #$GLOBALS['isWebBot']=in_array(strtolower($uAgent),array_map('strtolower',$bot_list))?1:0;
      $GLOBALS['isWebBot']=$isBot;
   }
   return $GLOBALS['isWebBot'];
}

function awsUploadDirs(){ //8-28-24 - MAS/NFI
   if(isset($GLOBALS['awsUploadDirs'])){return;}
   $GLOBALS['awsUploadDirs']=array();
   if(!accessData('awsBucketURL')){return;}
   foreach($_SESSION['sitePanels'] as $pk => $pd){
      if(!empty($pd['useS3'])){
         if(empty($pd['dirS3'])){$GLOBALS['awsUploadDirs'][]=$pk;}
         elseif(is_array($pd['dirS3'])){$GLOBALS['awsUploadDirs']=array_merge($GLOBALS['awsUploadDirs'],$pd['dirS3']);}
         else{$GLOBALS['awsUploadDirs'][]=$pd['dirS3'];}
      }
   }
}

function processS3FileAction($rt="",$src="",$args=array()){
   //figure the bucket and key strings based on provded src string and system setup (using awsBucketURL for relative src strings)
	$bucket=explode('.',(strpos($src,'/')===0 && accessData('awsBucketURL')?accessData('awsBucketURL'):$src)); 
   $bucket=explode('://',$bucket[0]); $bucket=$bucket[1];
   $key=explode('://',$src); $key=$key[count($key)-1];
   $key=explode('/',$key,2); $key=$key[count($key)-1]; #error_log($bucket.', '.$key); //this approach allows for pseudo sub directory files
   if(!$bucket||!$key){return;}
   //modify src and key a bit more for use with upload specific calls
   $localSrc=strpos($src,$_SERVER['DOCUMENT_ROOT'])===false?$_SERVER['DOCUMENT_ROOT'].$src:$src; //make sure the src path is complete
   $uploadKey=explode('_uploads/',$key); $uploadKey='_uploads/'.$uploadKey[count($uploadKey)-1]; //make sure the uploadKey reflects the full _uploads directory path, so S3 URL can simply be prepended to saved relative path
   #if(substr($key,0,1)=='/'){$key=substr($key,1);} leading slash doesn't matter per testing #error_log('key: '.$key);
   
   //load the S3 client
   require_once(accessData('composer').'vendor/autoload.php');
	#use Aws\S3\S3Client;
	#use Aws\Exception\AwsException;
	$s3Client = new Aws\S3\S3Client([
		'region' => 'US',
		'version' => '2006-03-01',
		'endpoint' => 'https://objects.liquidweb.services',
		'credentials' => [
			'key'    => accessData('awsKey'),
			'secret' => accessData('awsSecret'),
		],
	]);
   //process according to $rt
   switch($rt){
      case 'retURL': //create authenticated file URL
         $cmd = $s3Client->getCommand('GetObject',[
            'Bucket' => $bucket,
            'Key' => $key
         ]);
         $accessLength=$args['mins']?$args['mins']:(accessData('awsAuthMins')?accessData('awsAuthMins'):'2'); //2 minutes default access length
         $request = $s3Client->createPresignedRequest($cmd, '+'.$accessLength.' minutes');
         $src=(string)$request->getUri();
         return $src;
      break;
      case 'deleteFile': #error_log('Bucket: '.$bucket.', Key: '.$key);
         $res = $s3Client->deleteObject([
            'Bucket' => $bucket,
            'Key' => $key
        ]);
      break;
      case 'checkFile': //https://docs.aws.amazon.com/aws-sdk-php/v2/api/class-Aws.S3.S3Client.html#_doesObjectExist
         return $s3Client->doesObjectExist($bucket,$uploadKey);
      break;
      case 'putFile': //https://docs.aws.amazon.com/aws-sdk-php/v3/api/api-s3-2006-03-01.html#putobject //https://docs.aws.amazon.com/aws-sdk-php/v3/api/api-s3-2006-03-01.html#putobject-example-1
         $res = $s3Client->putObject([
            'Bucket' => $bucket,
            'Key' => $uploadKey,
            'SourceFile'=>$localSrc
            #'AddContentMD5'=>false
         ]);
         if($res['ETag'] && $args['rmvSrc']){
            unlink($localSrc); #exec('rm -f '.escapeshellarg($localSrc));
         }
         return $res['ETag']; #error_log($res['ETag']);
      break;
      case 'putDirectory': //https://docs.aws.amazon.com/sdk-for-php/v3/developer-guide/s3-transfer.html
         //Create a transfer object
         $manager = new \Aws\S3\Transfer($s3Client, $localSrc, 's3://'.$bucket.'/'.$uploadKey);
         //Perform the transfer synchronously
         $manager->transfer();
      break;
   }
}

function getDistanceData($fmAddr,$toAddr){ //OLDER method - getRouteData() below is newer and preferred
   //https://developers.google.com/maps/documentation/distance-matrix/start#maps_http_distancematrix_start-sh
   if(!accessData('googleApiKeyIP')){return array('error'=>"Missing API Key");}
   $fm=urlencode(str_replace("\r"," ",str_replace("\n",", ",$fmAddr)));
   $to=urlencode(str_replace("\r"," ",str_replace("\n",", ",$toAddr)));
   $curlURL='https://maps.googleapis.com/maps/api/distancematrix/json?destinations='.$to.'&origins='.$fm.'&units=imperial&key='.accessData('googleApiKeyIP');
   $ch = curl_init();
   curl_setopt($ch, CURLOPT_URL, $curlURL);
   curl_setopt($ch, CURLOPT_HEADER, 1);
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
   curl_setopt($ch,CURLOPT_TIMEOUT, 60); 
   $response = curl_exec($ch);
   $info = curl_getinfo($ch);
   curl_close($ch);
   $actualResponse = (isset($info["header_size"]))?substr($response,$info["header_size"]):"";
   $jsonData = json_decode($actualResponse,1); #errorLogArray($jsonData);
   if($jsonData['status']=='REQUEST_DENIED'){return array('error'=>'Lookup request denied');}
   elseif($jsonData['rows'][0]['elements'][0]['status']!='OK'){return array('error'=>$jsonData['rows'][0]['elements'][0]['status']);}
   elseif(!$dst=floatval(str_replace(',','',$jsonData['rows'][0]['elements'][0]['distance']['text']))){return array('error'=>'No distance found');}
   else{return array('distance'=>array('exact'=>$dst,'round'=>round($dst)),'duration'=>intval($jsonData['rows'][0]['elements'][0]['duration']['text']));} //duration here is a string: 'xx hours xx minutes'
}

function getRouteData($fmData=array(),$toData=array(),$addData=array()){
   //https://developers.google.com/maps/documentation/routes/compute-route-over
   //https://developers.google.com/maps/documentation/routes/compute_route_matrix
   //https://developers.google.com/maps/documentation/routes/reference/rest/v2/TopLevel/computeRouteMatrix
   if(!accessData('googleApiKeyIP')){return array('error'=>"Missing API Key");}
   if(!empty($fmData['addr'])){//3-13-26 - use address data rather than lat/long data if provided
      $apiEndpoint='https://routes.googleapis.com/directions/v2:computeRoutes';
      $rt=array(
         'origin'=>array(
            'address'=>str_replace("\r"," ",str_replace("\n",", ",$fmData['addr']))
         ),
         'destination'=>array(
            'address'=>str_replace("\r"," ",str_replace("\n",", ",$toData['addr']))
         )
      );
      if(!empty($addData)){
         $rt["intermediates"]=array();
         foreach($addData as $addr){
            $rt["intermediates"][]=array('address'=>str_replace("\r"," ",str_replace("\n",", ",$addr)));
         }
      }
   }else{ //if no addr array entry, assume we're using lat/long data
      $apiEndpoint='https://routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix';
      if($fmData['latitude']||$fmData['longitude']||$toData['latitude']||$toData['longitude']){return array('error'=>"Missing Latutide/Longitude Coordinates");}
      $rt=array(
         'origins'=>array(
            'waypoint'=>array(
               'location'=>array(
                  'latLng'=>array('latitude'=>$fmData['latitude'],'longitude'=>$fmData['longitude'])
               )
            )
         ),
         'destinations'=>array(
            'waypoint'=>array(
               'location'=>array(
                  'latLng'=>array('latitude'=>$toData['latitude'],'longitude'=>$toData['longitude'])
               )
            )
         )
      );
   }
   $rt['travelMode']="DRIVE";
   $rt['languageCode']="en-US";
   #errorLogArray($rt);
   $ch = curl_init();
   curl_setopt($ch, CURLOPT_URL, $apiEndpoint);
   curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','X-Goog-FieldMask: routes.distanceMeters,routes.duration','X-Goog-Api-Key:'.accessData('googleApiKeyIP')));
   curl_setopt($ch, CURLOPT_HEADER, 1);
   curl_setopt($ch, CURLOPT_POST, 1);
   curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($rt));
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
   curl_setopt($ch,CURLOPT_TIMEOUT, 60); 
   $response = curl_exec($ch);
   $info = curl_getinfo($ch);
   curl_close($ch);
   $actualResponse = (isset($info["header_size"]))?substr($response,$info["header_size"]):"";
   $jsonData = json_decode($actualResponse,1); #errorLogArray($jsonData);
   if(!$jsonData){return array('error'=>'No data returned');}
   elseif(!$dst=intval($jsonData['routes'][0]['distanceMeters']??0)*0.000621371){return array('error'=>"No distance found");}
   else{return array('distance'=>array('exact'=>$dst,'round'=>round($dst)),'duration'=>round(intval($jsonData['routes'][0]['duration']??0)/60/60,2));} //duration here is decimal based total hours, ex: 8.22
}

function getGeoLocation($latLongOnly=1,$args=array(),$allowCityOnly=0){#error_log('getGeoLocation, latLongOnly: '.$latLongOnly.', '.floatval($args['latitude']).', '.floatval($args['longitude']));
	$ret=array(); #$ret=!$latLongOnly?array():array('latitude'=>$args['latitude'],'longitude'=>$args['longitude']);
	if($latLongOnly && !empty(floatval($args['latitude']??0))){$ret['latitude']=$args['latitude'];}
	if($latLongOnly && !empty(floatval($args['longitude']??0))){$ret['longitude']=$args['longitude'];}
   //attempt to populate latitude and longitude if missing AND full address is available - NOTE if "search" text is provided, this is used ALONE - no specific address data is used
	if(accessData('googleApiKeyIP') && (empty(floatval($args['latitude']))||empty(floatval($args['longitude']))) && ($args['search'] || (($args['address'] || $allowCityOnly==1) && $args['city'] && $args['state']/* && $args['zip']*/))){
		$srch=$args['search']?urlencode(str_replace("\r","",str_replace("\n",", ",$args['search']))):'';
		$stAdd=$args['address']?urlencode(str_replace("\r","",str_replace("\n",", ",$args['address']))):'';
		$addr=$srch?$srch:($stAdd?$stAdd.',+':'').($args['city']?urlencode($args['city']).',+':'').($args['state']?urlencode($args['state']).',+':'').($args['zip']?urlencode($args['zip']):'').($args['country']?',+'.urlencode($args['country']):'');
		$curlURL='https://maps.googleapis.com/maps/api/geocode/json?address='.$addr.'&key='.accessData('googleApiKeyIP');
		#error_log('getGeoLocation URL: '.$curlURL);
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $curlURL);
		curl_setopt($ch, CURLOPT_HEADER, 1);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch,CURLOPT_TIMEOUT, 60); 
		$response = curl_exec($ch); #error_log('response: '.$response);
		$info = curl_getinfo($ch);
		curl_close($ch);
		$actualResponse = (isset($info["header_size"]))?substr($response,$info["header_size"]):"";
		$jsonData = json_decode($actualResponse,1);
		if(is_array($jsonData)){
			if($latLongOnly){
				if($jsonData['results'][0]['geometry']['location']){
					$ret['latitude']=$jsonData['results'][0]['geometry']['location']['lat'];
					$ret['longitude']=$jsonData['results'][0]['geometry']['location']['lng'];
				}
			}else{
				$ret=$jsonData['results'][0];
			}
		}
	} #errorLogArray($ret);
	return $ret;
}

function validateMailingAddress($addrVals=array()){//6-29-26 use Google Address Validation API to check and validate provided address - currently ONLY US but could be others in the future - https://developers.google.com/maps/documentation/address-validation/coverage
   $ret=array();
   /*if(strlen(trim($addrVals['zip']))>5){
      $addrVals['zip']=substr(trim($addrVals['zip']),0,5);
      $addrVals['zip4']=substr(trim($addrVals['zip']),5);
      if(substr($addrVals['zip4'],0,1)=='-'){$addrVals['zip4']=substr($addrVals['zip4'],1);}//remove dash
   }*/
   if(strlen(trim($addrVals['state']))>2){
      $stList=array_flip(selectLists('','state','','retarray'));
      $addrVals['state']=$stList[trim($addrVals['state'])];
   }
   if(strlen(trim($addrVals['country']))>2){
      $ctList=array_flip(selectLists('','countryCodes','','retarray'));
      $addrVals['country']=$ctList[trim($addrVals['country'])];
   }
   $addrCk=array(
      'address'=>array(
         'regionCode'=>$addrVals['country'],
         "addressLines"=>array(
            trim($addrVals['address']??"").(!empty($addrVals['address2'])?", ".trim($addrVals['address2']):""),
            trim($addrVals['city']??"").(!empty($addrVals['state'])?", ".trim($addrVals['state']):"").(!empty($addrVals['zip'])?", ".trim($addrVals['zip']):"")
         )
      )
   );
   $addrCkJson=json_encode($addrCk);
   $curlURL='https://addressvalidation.googleapis.com/v1:validateAddress?key='.accessData('googleApiKeyIP');
   $ch = curl_init();
   curl_setopt($ch, CURLOPT_URL, $curlURL);
   curl_setopt($ch, CURLOPT_HEADER, 1);
   curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
   curl_setopt($ch,CURLOPT_TIMEOUT, 60); 
   curl_setopt($ch, CURLOPT_POST, 1);                
   curl_setopt($ch, CURLOPT_POSTFIELDS, $addrCkJson); 
   curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/json',
      'Content-Length: ' . strlen($addrCkJson)
  ]);
   $response = curl_exec($ch); #error_log('response: '.$response);
   $info = curl_getinfo($ch);
   curl_close($ch);
   $actualResponse = (isset($info["header_size"]))?substr($response,$info["header_size"]):""; #error_log('raw response: '.$actualResponse);
   $jsonData = json_decode($actualResponse,1);
   if(is_array($jsonData)){#errorLogArray($jsonData);#error_log('got json data'); error_log("next action: ".$jsonData['result']['verdict']['possibleNextAction']);
      $ret['action']=$jsonData['result']['verdict']['possibleNextAction']??"";
      $ret['formattedAddress']=$jsonData['result']['address']['formattedAddress']??"";
      $ret['address']=$jsonData['result']['address']['postalAddress']['addressLines'][0]??"";
      $ret['address2']=$jsonData['result']['address']['postalAddress']['addressLines'][1]??"";
      $ret['city']=$jsonData['result']['address']['postalAddress']['locality']??"";
      $ret['state']=$jsonData['result']['address']['postalAddress']['administrativeArea']??"";
      $ret['zip']=$jsonData['result']['address']['postalAddress']['postalCode']??"";
   } #error_log('return:');errorLogArray($ret);
   return $ret;  
}

function conformURL($url="",$useHTTPS=0){
	$url=strtolower(trim($url)); if(!empty($url)&&substr($url,0,4)!='http'){$url='http'.($useHTTPS?'s':'').'://'.$url;}
	return $url;
}

function javascriptStringPrep($str,$removeLineBreaks=0,$removeEmptyParagraphs=0){
	if($removeEmptyParagraphs){$str=str_replace('<p>&nbsp;</p>','',$str);}
	$lbReplace=$removeLineBreaks?'':'<br />';
	return nl2br(trim(str_replace('"','&quot;',str_replace("\n",$lbReplace,str_replace("\r",$lbReplace,str_replace("\r\n",$lbReplace,$str))))));
}

function is_base64_encoded($data){
   return preg_match('%^[a-zA-Z0-9/+]*={0,2}$%',$data)||preg_match('%^[a-zA-Z0-9/+]*={0,2}$%',urldecode($data))?true:false;
}

function numberSuffix($num,$sfxAlone=0){
    $ends = array('th','st','nd','rd','th','th','th','th','th','th');
    if((($num % 100) >= 11) && (($num%100) <= 13)){
        return $num.'th';
    }else{
        return (!$sfxAlone?$num:'').$ends[$num % 10];
	}
}

//count the number of subpages under the current page if any
function pageChildCt($pData,$retChildPages=0){#error_log('pageChildCt');
	$pgChildren=0;
	if(!empty($pData['pageOrder']) && $pData['pageOrder']!='STAND ALONE'){
		$savedPageOrder=processOrderPos($pData['pageOrder'],'decode',0,0);
		$curPanel=$GLOBALS['adminPanels']&&$_SESSION['curPanel']?$_SESSION['curPanel']:'_page_setup';//11-9-23 - always assume _page_setup if NOT in an admin panel
		$qry="SELECT ".($retChildPages?"*":"`id`,`title`,`pageOrder`")." FROM `".escapeString($curPanel)."` WHERE `pageOrder` LIKE '".processOrderPos($savedPageOrder,'encode',0,0)."%' AND `id`!='".$pData['id']."'".($curPanel=='_page_setup'?" AND `homePg`!='1'":"")." ORDER BY `pageOrder`+0 ASC";
		$ckRes=processDB('query',$qry);
		$pgChildren=processDB('rowCt',$ckRes);
		if($retChildPages){$pgChildren=array();
			while($ckRow=processDB('assoc',$ckRes)){$pgChildren[]=$ckRow;}
		}
	}
	return $pgChildren;	
}

//check to see if the current admin user is still valid - ONLY USED BY panel_setup and record_pop and some old _panels files
function checkPanelUser(){
	global $swf, $userID;
	//if the admin relogin value was provided, attempt to log the user back in - needed if the admin user takes too long to edit a record, and the admin access times out
	if(!isset($_SESSION['userID']) && $_REQUEST['admRLO']){include($_SERVER['DOCUMENT_ROOT'].'/_libs/access_router.php');} 
	//if the userID still isnt set, proceed with logout
	if(!isset($_SESSION['userID'])){
		$warning="Your access has timed out.";
		if($swf){print "warning=".$warning;}else{header("Location: ".siteHostURL()."/_libs/access_router.php?accessArea=error&warning=".$warning);}
		exit;	
	}
	$userID=$_SESSION['userID']; //set the local userID variable if still here (NOTE - all functions should be using the SESSION['userID'] so there is no mixup - this is for backwards compatability ONLY)
}

//only allow a user that has the proper permissions access the admin page - ONLY USED BY panel_setup and record_pop
function checkPanelAdmin(){
	global $swf;
	if($_SESSION['admin']!=1){
		$warning="You do not have access to the admin control panel.";
		if($swf){print "warning=".$warning;}else{header("Location: http://" .$_SERVER ['HTTP_HOST'] . "/_libs/access_router.php?accessArea=error&warning=" . $warning);}
		exit;
	}
}

function mobileDetectObj(){
   if(class_exists('Mobile_Detect')){
      return new Mobile_Detect();
   }else{
      return new \Detection\MobileDetect;
   }
}

//detect apple mobile device ## use Mobile_Detect.php for more mobile detection options!
function isAppleDevice(){
   $mDetect = mobileDetectObj();
	return $mDetect->is('iOS')?1:0;
	#return strpos($_SERVER['HTTP_USER_AGENT'],"iPod")!==false || strpos($_SERVER['HTTP_USER_AGENT'],"iPhone")!==false || strpos($_SERVER['HTTP_USER_AGENT'],"iPad")!==false?1:0;
}

//detecet android mobile device ## use Mobile_Detect.php for more mobile detection options!
function isAndroidDevice(){
   $mDetect = mobileDetectObj();
	return $mDetect->is('AndroidOS')?1:0;
	#return strpos($_SERVER['HTTP_USER_AGENT'],"iPod")!==false || strpos($_SERVER['HTTP_USER_AGENT'],"iPhone")!==false || strpos($_SERVER['HTTP_USER_AGENT'],"iPad")!==false?1:0;
}

//detect any tablet device
function isTabletDevice(){
   $mDetect = mobileDetectObj();
	return $mDetect->isTablet()?1:0; 
}

//detect mobile device ## use Mobile_Detect.php for more mobile detection options!
function isMobileDevice($typeCk='',$includeTablets=0){
   $mDetect = mobileDetectObj();
	//NOTE that we assume tablets should NOT be counted as mobile devices, unless specifically requested in the function arguments
	return $typeCk?($mDetect->is($typeCk)?1:0):($mDetect->isMobile() && ($includeTablets || !$mDetect->isTablet())?1:0); 
}

function processAutoCollapse(&$pData,$collapseTxt="",$collapseTag="",$altToggle=0){//updated 7-1-25 DRP - UPDATED TLC v2 10-14-25, titleToggle &plus; action and styling from TLC
	//PROCESS USER CREATED COLLAPSING CONTENT - add collapsing divs if requested - create new collapsing div for each section beginning with an <h3>
   $modTxt=!empty($collapseTxt)?$collapseTxt:$pData['actionContent'];
   $modTag=!empty($collapseTag)?$collapseTag:(!empty($pData['collapseH4'])?'<h4>':(!empty($pData['collapseH3'])?'<h3>':''));
   if(!empty($modTag) && strpos($modTxt,$modTag)!==false){ #error_log('modTag: '.$modTag.', modTxt: '.$modTxt);
		$sub=accessData('structure','singleLevelThreadsSubStyling')?'Sub':''; //use the SUB styling for single level threads if requested
		$hType=$pData['collapseH4']?'4':'3';
		$expStart=!empty($modTag)?$modTag:'<!--collapse-start-->'; //THIS IS WRONG - since we dont get here unless a modTag was set - FIX
		$incStart=!empty($modTag)?0:1;
		$tmp=explode($expStart,$modTxt,2);
		$tmp2=explode('<!--collapse-end-->',$tmp[1],2);
		$tmp3=explode($modTag,$tmp2[0]); $tmp5="";
		for($i=$incStart;$i<count($tmp3);$i++){
			$tmp4=explode(str_replace('<','</',$modTag),$tmp3[$i],2);
			$d='a'.$i;
			$tmp5.='
			<a id="i'.$d.'"></a>
			<div id="encloseDiv_i'.$d.'" class="div'.$sub.'Enclose'.($i==count($tmp3)-1?' div'.$sub.'LastItem':'').'">
			<div id="groupDiv_i'.$d.'" class="div'.$sub.'Group" onclick="updateDivGroup(\'i'.$d.'\',\'\',0,1,1);">'.
            ($altToggle?'<span class="div'.$sub.'TitleToggle">&plus;</span>':'<img id="divTogSign_i'.$d.'" src="/_images/site/div_closed.png" alt="Open Item" class="div'.$sub.'TitleToggle mouseTogOpacity"
            />').'<h3 class="div'.$sub.'Title">'.$tmp4[0].'</h3>
         </div>
			<div id="contDiv_i'.$d.'" class="div'.$sub.'Content" style="display:none;"><div class="div'.$sub.'ContentContainer">'.$tmp4[1].'</div><div style="clear:both;"></div><div style="clear:both;"></div></div></div>
			<script type="text/javascript">
				$("#encloseDiv_i'.$d.'").on("mouseenter",function(){$(this).addClass("encloseDiv'.$sub.'Roll");});
				$("#encloseDiv_i'.$d.'").on("mouseleave",function(){$(this).removeClass("encloseDiv'.$sub.'Roll");});
				$("#groupDiv_i'.$d.'").on("mouseenter",function(){$(this).addClass("groupDiv'.$sub.'Roll");});
				$("#groupDiv_i'.$d.'").on("mouseleave",function(){$(this).removeClass("groupDiv'.$sub.'Roll");});
			</script>';
		}
		$modTxt=$tmp[0].$tmp5.$tmp2[1];
	}
	//PROCESS 2 TIER COLLAPSING CONTENT (troutlakecamps.org) - add collapsing divs if requested - create new collapsing div for each section beginning with an <h2> and <h3>
	if($pData['collapseH23']){
		$hOuter=2; $hInner=3;
		$tmpSavePrefix="";
		$tmpSaveSuffix="";
		$tmpHTML="";
		$tmp=$modTxt;
		//only work with content between collapse start and end markers if found
		if(strpos($modTxt,'<!--collapse-start-->')!==false){
			$tmp=explode('<!--collapse-start-->',$tmp,2);
			$tmpSavePrefix=$tmp[0];  $tmp=$tmp[1];
		}
		if(strpos($modTxt,'<!--collapse-end-->')!==false){
			$tmp=explode('<!--collapse-end-->',$tmp,2);
			$tmpSaveSuffix=$tmp[1];  $tmp=$tmp[0];
		}
		//split into H2 sections
		$tmp=explode('<h'.$hOuter.'>',$tmp);
		#$outerStart=count($tmp)==1?0:1;error_log('oterstart: '.$outerStart);
		for($i=0;$i<count($tmp);$i++){
			$tmpOuter=array('',$tmp[$i]);
			if($i>0){
				$tmpOuter=explode('</h'.$hOuter.'>',$tmp[$i],2);
				$d='a'.$i;
				$tmpHTML.='
				<a id="i'.$d.'"></a>
				<div id="encloseDiv_i'.$d.'" class="divEnclose'.($i==count($tmp)-1?' divLastItem':'').' noCollapse">
				<div id="groupDiv_i'.$d.'" class="divGroup" ><div class="divTitle">'.$tmpOuter[0].'</div><div style="clear:both;"></div></div>
				<div id="contDiv_i'.$d.'" class="divContent" style="display:block;"><div class="divContentContainer">';
			}
			//check for H3 inner sections - this could exist WITHOUT an H2 enclosing if no H2 was found ($i==0)
			$tmpInner=explode('<h'.$hInner.'>',$tmpOuter[1]);
			if(count($tmpInner)==1){
				$tmpHTML.=$tmpInner[0];
			}else{
				for($ii=1;$ii<count($tmpInner);$ii++){//error_log($ii.', '.(count($tmpInner)-1));
					$tmpInner2=explode('</h'.$hInner.'>',$tmpInner[$ii],2);
					$d2=$d.'_'.$ii;
					$tmpHTML.='
					<a id="i'.$d2.'"></a>
					<div id="encloseDiv_i'.$d2.'" class="divSubEnclose'.($ii==(count($tmpInner)-1)?' divSubLastItem':'').'">
					<div id="groupDiv_i'.$d2.'" class="divSubGroup" onclick="updateDivGroup(\'i'.$d2.'\',\'sub\',0,1,1);">'.
               ($altToggle?'<span class="divSubTitleToggle">&plus;</span>':'<img id="divTogSign_i'.$d.'" src="/_images/site/divSub_closed.png" alt="Open Item" class="divSubTitleToggle mouseTogOpacity"
               />').'<div class="divSubTitle">'.$tmpInner2[0].'</div>
               </div>
					<div id="contDiv_i'.$d2.'" class="divSubContent" style="display:none;"><div class="divSubContentContainer">'.$tmpInner2[1].'</div><div style="clear:both;"></div><div style="clear:both;"></div></div></div>
					<script type="text/javascript">
						$("#encloseDiv_i'.$d2.'").on("mouseenter",function(){$(this).addClass("encloseDivSubRoll");});
						$("#encloseDiv_i'.$d2.'").on("mouseleave",function(){$(this).removeClass("encloseDivSubRoll");});
						$("#groupDiv_i'.$d2.'").on("mouseenter",function(){$(this).addClass("groupDivSubRoll");});
						$("#groupDiv_i'.$d2.'").on("mouseleave",function(){$(this).removeClass("groupDivSubRoll");});
					</script>';
				}
			}
			if($i>0){ //only set this up if H2 was found ($i>0)
				$tmpHTML.='</div><div style="clear:both;"></div></div></div>';
			}
		}
		//finally recombine all HTML for page display
		$modTxt=$tmpSavePrefix.'<div class="collapseH23">'.$tmpHTML.'</div>'.$tmpSaveSuffix;
	}
   //If collapseTxt was provided, assume we are just returning the provided text, otherwise we are updating the pData actionContent
   if(!empty($collapseTxt)){return $modTxt;}
   else{$pData['actionContent']=$modTxt;}
}

//http://php.net/manual/en/function.array-splice.php
function array_splice_assoc($input, $offset, $length, $replacement){
	$replacement = (array) $replacement;
	$key_indices = array_flip(array_keys($input));
	if (isset($input[$offset]) && is_string($offset)) {
			$offset = $key_indices[$offset];
	}
	if (isset($input[$length]) && is_string($length)) {
			$length = $key_indices[$length] - $offset;
	}

	$input = array_slice($input, 0, $offset, TRUE)
			+ $replacement
			+ array_slice($input, $offset + $length, NULL, TRUE);
	return $input;
}

function removeLineBreaks($str){
	$str = str_replace(array("\r\n", "\r"), "\n", $str);
	$lines = explode("\n", $str);
	$new_lines = array();
	foreach ($lines as $i => $line) {
		if(!empty($line)){$new_lines[] = trim($line);}
	}
	return implode(' ',$new_lines);
}

//if global MetaData is being used, check the global SEO table for title, description, and code include values - THESE WILL OVERRIDE ANY OTHER SEO CONTENT 
function pgMetaDataSetup(){
	global $area, $page, $pData, $pTable, $rData, $rTable, $get, $pgMetaTitle, $pgTitle, $pgMetaDesc, $description, $smImage, $curURLNoVars, $pgPreloadImg;
	global $estoreCheckoutPg, $shopPg, $sCat, $scTitle, $c, $scType, $sPresetCat, $sSubCat, $sSubCatGroup, $subCatGroups, $subCatGroup, $sItem, $sRow, $shopItemURL;
	$meta=array('include_head_close'=>'','include_body_open'=>'','include_body_close'=>''); $dQry=0; 
   $ttlAppend=$_SESSION['masterPrefs']['pageTitles']=='append'?1:0;
   $ttlPrepend=$_SESSION['masterPrefs']['pageTitles']=='prepend'?1:0;
   $ttlReplace=$_SESSION['masterPrefs']['pageTitles']=='replace'?1:0;

   //7-23-25 NJ - check for page specific includes - could be overwritten by global metadata if it exists
   if(!empty($pData)){
      if(!empty($pData['include_head_close'])){$meta['include_head_close']=$pData['include_head_close'];}
      #if(!empty($pData['include_body_open'])){$meta['include_body_open']=$pData['include_body_open'];}
      #if(!empty($pData['include_body_close'])){$meta['include_body_close']=$pData['include_body_close'];}
   }

	//check for global metadata
	if(accessData('globalMetaData')){ #error_log($pData['id'].', '.$pTable.', '.$rData['id'].', '.$rTable.', '.$pgCkTbl.', '.$pData['catID'].', '.$pData['catPage']);
		if($estoreCheckoutPg){ //estore checkout process page
			#error_log('estore checkout process page, pg='.$page);
			$dQry="SELECT * FROM `_global_metadata` WHERE `table`='_page_setup' AND `table_id`='".$page."' LIMIT 1";
			//get the specific page - possible pages: estore-cart, estore-shipping, estore-billing, estore-review, estore-complete, estore-ppcheckout, estore-ppxpress
		}elseif($sItem){ //store item - $sRow will have already been populated based on sItem
			#error_log('in an estore item, '.$sRow['id']);
			$dQry="SELECT * FROM `_global_metadata` WHERE `table`='_estore_items' AND `table_id`='".$sRow['id']."' LIMIT 1";
		}elseif($sCat && $sCat!='all'){ //in the store somewhere OTHER than the root store page, which is handled as a normal site page below
			if($sPresetCat || $scType=='Category'){ //only use global metadata for preset categories, admin controlled categories or collections - NOT store subcat pages
				#error_log('in an estore '.($sPresetCat?'preset':$scType).' view, sCat='.$sCat.', c='.$c);
				$dQry="SELECT * FROM `_global_metadata` WHERE `table`='_page_setup' AND `table_id`='".$c."-".($sPresetCat?'presetcat':'category')."' LIMIT 1";
			}elseif($scType=='Collection'){
				$dQry="SELECT * FROM `_global_metadata` WHERE `table`='_estore_collections' AND `table_id`='".$c."' LIMIT 1";
			}
		}elseif($pData['catID'] && $pData['catPage']){ //this is a standard non-store category level page
			#error_log($rTable.' cat page');
			$dQry="SELECT * FROM `_global_metadata` WHERE `table`='_page_setup' AND `table_id`='".$pData['catID']."-category' LIMIT 1";
		}elseif($rData['id'] && $rTable){ //this is an individual thread record (a thread record may also have page record values, so this trumps $pData['id'] && $pTable)
			#error_log($rTable.' thread page');
			$dQry="SELECT * FROM `_global_metadata` WHERE `table`='".$rTable."' AND `table_id`='".$rData['id']."' LIMIT 1";
		}elseif($pData['id'] && $pTable){ //this is a page record (page editor, form builder, possibly others)
			#error_log($pTable.' page'.(in_array('s=1',$get)?' submission complete':'')); #$_SERVER['QUERY_STRING']=='s=1'
			$dQry="SELECT * FROM `_global_metadata` WHERE `table`='".$pTable."' AND `table_id`='".$pData['id'].(!empty($get) && is_array($get) && in_array('s=1',$get)?'-complete':'')."' LIMIT 1";
		}
		if($dQry){
			$dRes=processDB('query',$dQry);
			if(@processDB('rowCt',$dRes)>0){$meta=processDB('assoc',$dRes);} #error_log('metadata record found');
			elseif($pData['catID'] && $pData['catPage']){ //if this is a category page and has no metadata of its own, try to get the parent page metadata 
				$meta=array('title'=>$pData['catTitle'],'description'=>$pData['description']); //default to any category supplied data
				if($pgTbl=accessData('pageTableCheck',$pData['group'])){
					$dQry="SELECT * FROM `_global_metadata` WHERE `table`='_page_setup' AND `table_id`=(SELECT `id` FROM `_page_setup` WHERE `lookupURL`='".$pgTbl."') LIMIT 1";
					if($metaParent=processDB('queryAssoc',($dQry))){
						if($metaParent['title']){$mTitle=explode(' | ',$metaParent['title']); array_splice($mTitle,1,0,$pData['catTitle']);$mTitle=implode(' | ',$mTitle);}
						if($mTitle){$meta['title']=$mTitle;}
					}elseif($metaParent=$pData['pgSetupData']){ //parent page (area) content for this category should be available in the pgSetupData - setup in the index.php script
					#}elseif($metaParent=processDB('queryAssoc',("SELECT `title` FROM `_page_setup` WHERE `lookupURL`='".$pgTbl."' LIMIT 1"))){
					//if no metadata available for the parent page in the global_metadata table, check the main page editor for page title
						if($metaParent['title']){$mTitle=explode(' | ',$metaParent['title']); array_splice($mTitle,1,0,$pData['catTitle']);$mTitle=implode(' | ',$mTitle);}
						if($mTitle){$meta['title']=$mTitle;}
					}
				}
			}
		}
	}
	//now modify meta title if needed
	if($page=='home'){#error_log('pgTitle: '.$pgTitle.', pgMetaTitle: '.$pgMetaTitle);
      $meta['title']=trim(str_replace("\r\n"," ",$pgMetaTitle?$pgMetaTitle:($pgTitle&&$pgTitle!='Home'?$pgTitle:$_SESSION['masterPrefs']['siteTitle'])));
      if(empty($pgMetaTitle) && $meta['title']!=$_SESSION['masterPrefs']['siteTitle']){
         $meta['title']=($ttlPrepend||$ttlReplace?$meta['title'].(!$ttlReplace?' | ':''):'').(!$ttlReplace?$_SESSION['masterPrefs']['siteTitle']:'').($ttlAppend&&!$ttlReplace?' | '.$meta['title']:'');
      }
   }else{
      if(empty($pgTitle)&&!empty($pData['title'])){$pgTitle=$pData['title'];}
      $pgTitle2=!empty($pData['title']) && !empty($rData['title']) && $pgTitle==$rData['title']?(accessData('recordTitlesIncludeArea')?$pData['title']:''):$pgTitle;
      #error_log("meta['title']: ".$meta['title'].', pgMetaTitle: '.$pgMetaTitle.", pData['title']: ".$pData['title'].", rData['title']: ".$rData['title'].', pgTitle: '.$pgTitle);
      $meta['title']=trim(str_replace("\r\n"," ",$meta['title']?$meta['title']:($pgMetaTitle&&empty($rData['title'])?$pgMetaTitle:
      ($pgTitle2?(($ttlPrepend||$ttlReplace?$pgTitle2.(!$ttlReplace?' | ':''):'').(!$ttlReplace?$_SESSION['masterPrefs']['siteTitle']:'').($ttlAppend&&!$ttlReplace?' | '.$pgTitle2:'')):$_SESSION['masterPrefs']['siteTitle']))));
	   if(!empty($rData['title'])){
         $meta['title']=($ttlPrepend||!empty(accessData('recordTitlesPrepend'))||$ttlReplace?$rData['title'].(!$ttlReplace?' | ':''):'').(!$ttlReplace?$meta['title']:'').($ttlAppend&&empty(accessData('recordTitlesPrepend'))&&!$ttlReplace?' | '.$rData['title']:'');
      }
   }
	//estore category and subcategory pages
	if($shopPg && !$sItem){#error_log('cat page, sCat: '.$sCat);
      //6-16-26 TWRP UPDATED - REMOVING complex titling structure setup for Zubaz below
      if($sCat && $scTitle){$meta['title']=alphaNumOnly($scTitle,1,0,1,1);}
      if($sSubCat){$meta['title'].=($meta['title']?' | ':'').$sSubCat;}
      if(count($subCatGroups??[])>0){
        foreach($subCatGroups as $sbCol => $sbGroup){ //add any additional subcat group value filters passed as URL arguments (setup in index.php)
            if($sbGroup['filterVal']){	#error_log('found filter val: '.$sbGroup['filterVal']);
               if($sbGroup['primarySubCat']&&!$sSubCat){$meta['title'].=($meta['title']?' | ':'').$sbGroup['filterVal'];}
            }
         }
      }
      $meta['title']=($ttlPrepend||$ttlReplace?$meta['title'].(!$ttlReplace?' | ':''):'').(!$ttlReplace?$_SESSION['masterPrefs']['siteTitle']:'').($ttlAppend&&!$ttlReplace?' | '.$meta['title']:'');
      ## OLD complicated Zubaz store titling scheme ##
      /*if($sSubCat || ($subCatGroups && count($subCatGroups)>0)){ //construct a unique page title based on the organization title and subcat value and/or search params (Zubaz)
         $useSubCatTitle=0;
         $subCatSearchTitle=$_SESSION['masterPrefs']['orgTitle']; if(!$subCatSearchTitle){$subCatSearchTitle=$_SERVER['HTTP_HOST'];} $subCatSearchTitleInit=$subCatSearchTitle;
         //ZUBAZ - if the main sub cat is a department, have it appear after the site title, otherwise have it appear before
         if($sSubCat){$useSubCatTitle=1; $sCatSfx=$sSubCatGroup=='Department'?1:0; $subCatSearchTitle=($sCatSfx?'':$sSubCat.' ').$subCatSearchTitle.($sCatSfx?' '.$sSubCat:'');} 
         //add the main subcat as a prefix if available (won't be repeated below as the primary subcat)
         if($sCat!='all' && $scTitle && !$sSubCat){$subCatSearchTitle=$scTitle.' '.$subCatSearchTitle;} //add the main subcat as a prefix if available (won't be repeated below as the primary subcat)
         if($subCatGroups){foreach($subCatGroups as $sbCol => $sbGroup){ //add any additional subcat group value filters passed as URL arguments (setup in index.php)
            if($sbGroup['filterVal']){	#error_log('found filter val: '.$sbGroup['filterVal']);
               if($sbGroup['primarySubCat']&&!$sSubCat){$subCatSearchTitle=$sbGroup['filterVal'].' '.$subCatSearchTitle;}
               else{$subCatSearchTitle.=' '.$sbGroup['filterVal']; $useSubCatTitle=1;}
            }
         }}
         //use the current dynamic store title if subcat values were added, or this is a primary category page and no specific globalMetaData category level title has been created
         if($useSubCatTitle || ($scTitle && !$meta['title'])){$meta['title']=str_replace($subCatSearchTitleInit.' '.$subCatSearchTitleInit,$subCatSearchTitleInit,$subCatSearchTitle);}
      }elseif($sCat && $scTitle){ //otherwise use the category title if available
         $meta['title']=($ttlAppend?$_SESSION['masterPrefs']['siteTitle'].' | ':'').alphaNumOnly($scTitle,1,0,1,1).(!$ttlAppend?' | '.$_SESSION['masterPrefs']['siteTitle']:'');
      }*/ 
   }
	//final title decoding prep
	$meta['title']=html_entity_decode($meta['title'],ENT_COMPAT,'UTF-8');
	//add admin controlled standard page suffix if needed
	if($_SESSION['masterPrefs']['pgTitleSuffix']){
		$pgTitleSuffix=html_entity_decode($_SESSION['masterPrefs']['pgTitleSuffix'],ENT_COMPAT,'UTF-8'); #error_log($meta['title'].', '.$pgTitleSuffix.', '.strpos($meta['title'],$pgTitleSuffix));
		if($shopPg && strpos($pgTitleSuffix,'Store')===false){$pgTitleSuffix.=' Store';} //add the Store suffix to the pgTitleSuffix if on a store page
		if(strpos($meta['title'],$pgTitleSuffix)===false){$meta['title'].=' '.(strpos($pgTitleSuffix,'|')!==0?'| ':'').$pgTitleSuffix;}
	}
	//modify additional meta tags if needed
	#$meta['keywords']=trim(str_replace("\r\n"," ",str_replace('"',"",@$keywords?$keywords:(!$page||$page=="home"?$_SESSION['masterPrefs']['keywords']:""))));
	$meta['description']=trim(str_replace("\r\n"," ",str_replace('"',"",$meta['description']?$meta['description']:($pgMetaDesc?$pgMetaDesc:($description?$description:(!$page||$page=="home"?$_SESSION['masterPrefs']['description']:""))))));
	$meta['description']=html_entity_decode($meta['description'],ENT_COMPAT,'UTF-8');
   //share and preload images
	$meta['preloadImg']=!empty($pgPreloadImg)?$pgPreloadImg:(!empty($pData['preloadImg'])?$pData['preloadImg']:'');
   if(!$smImage && ($pData['libimg_share']||$pData['myimg_src']||$pData['myimg_1']||$pData['libimg_1']||$pData['galleryData'])){
      if(!$imgSrc=$pData['libimg_share']?$pData['libimg_share']:($pData['myimg_src']?$pData['myimg_src']:($pData['myimg_1']?$pData['myimg_1']:$pData['libimg_1']))){
         $galData=$pData['galleryData']!='a:0:{}'?unserialize($pData['galleryData']):array();
         foreach($galData as $gD){
            if($gD['image']){
               $imgSrc=$gD['image'];
               //preload the first gallery image, assuming it will be the hero image for the current page - ONLY if the source image will be used, or webp force conversion on source image - DBH 2-27-24
               if(empty($meta['preloadImg'])&&empty($pData['noGalleryPreload'])&&!empty($pData['calloutUseSource'])&&!isMobileDevice()){
                  $meta['preloadImg']=accessData('webpForceFormat')?webpConvertImg($imgSrc,'callouts'):$imgSrc;
               }
               break;
            }
         }
      }
      if($imgSrc){ //create sharing image if an image source has been set above
         $smImage=imageOutput(array('src'=>$imgSrc,'output'=>'returnURL','outputFolder'=>'share','maxW'=>($pData['share_img_style']=='square'?630:1200),'maxH'=>630,
		   'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1,'cropDirW'=>$pData['share_img_style_cropSelectW'],'cropDirH'=>$pData['share_img_style_cropSelectH']));
      }
   }
	$meta['image']=$smImage?$smImage:siteHostURL().'/_images/logos/'.(accessData('defaultShareImg')?accessData('defaultShareImg'):'share.jpg');
  
   if(!empty($meta['preloadImg'])){
       //if webp conversion will be forced on all page images, make sure the preload image is also webp
      if(accessData('webpForceFormat') && strpos($meta['preloadImg'],'.webp')===false){$meta['preloadImg']=removeExt($meta['preloadImg'],1).'.webp';}
      //give the preload image a complete URL (needed?)
      #if(substr($meta['preloadImg'],0,1)=='/'){$meta['preloadImg']=siteHostURL().$meta['preloadImg'];}
   } 
   
   //setup canonical URL - shop item page canonical display is controlled by shopItemSetCanonical estoreSetup preference
	if($pData&&(!$sItem||$_SESSION['masterPrefs']['shopItemSetCanonical'])){
		if($GLOBALS['canonicalURL']){$canonURL=$GLOBALS['canonicalURL'];}
		elseif($shopPg&&!$sItem){$canonURL=$curURLNoVars;}
		elseif($sItem){$canonURL=$shopItemURL?$shopItemURL:prepActionLink($sRow['id'],$sRow['action'],"hrefAbs",($sRow['lookupURL']?$sRow['lookupURL']:$sRow['title']),"",$sRow['catURL']);} //shop item pages
		elseif($rData['id'] && $rTable){$canonURL=prepActionLink($rData['id'],$rData['action'],"hrefAbs",($rData['lookupURL']?$rData['lookupURL']:$rData['title']),""/*,$pData['catURL']*/);} //individual record pages (blog posts, etc)
		elseif($pData['catID'] && $pData['catPage']){$canonURL=$curURLNoVars;} //category specific landing pages
		else{$canonURL=prepActionLink($pData['id'],$pData['action'],"hrefAbs",($pData['lookupURL']?$pData['lookupURL']:$pData['title']),"",$pData['catURL']);} //page editor pages
		if($canonURL){$meta['canonical']=$canonURL;} #error_log('cannonical: '.$canonURL);
	}
	//remove any double quotes, which aren't compatible with the meta tags - THIS WILL MESS UP CODE INCLUDES WHICH ARE NOT ACTUALLY PLACED IN META TAGS and description is already processed above
	#foreach($meta as $k => $v){$meta[$k]=str_replace('"',"",$v);}
	//finally return meta data array
	return $meta;
}

function checkForFileUpload($ckPath,$srch='folders'){
	$ckAreas=array('_file_uploads','_media_uploads'); global $libsPath;
	if($srch=='db'){
		### search databases for file references ###
	}elseif($srch=='folders'){
		$pathVars=removeExt($ckPath,1,1);
		$ckExts=$pathVars[1]?array($pathVars[1]):explode(',',$_SESSION['mediaDef']['fileFormats']);
		foreach($ckAreas as $ckArea){ //if a file match is found, download the file
			if(is_dir($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$ckArea)){
				foreach($ckExts as $ckExt){//error_log('ckExt='.$ckExt);
					if(is_file($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$ckArea.'/_source/'.$pathVars[0].'.'.$ckExt)){
						#require_once($_SERVER['DOCUMENT_ROOT']."/_libs/file_download.php");
						require_once($libsPath."file_download.php"); #error_log('/_uploads/'.$ckArea.'/_source/'.$pathVars[0].'.'.$ckExt);
						downloadFile('/_uploads/'.$ckArea.'/_source/'.$pathVars[0].'.'.$ckExt,0,0,"","",1,""); exit;
					}
					//check for encrypted files if an automatic file encryption string is available
					if(accessData('fileEncstr') && is_file($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$ckArea.'/_source/'.$pathVars[0].'.'.$ckExt.'.enc')){
						#require_once($_SERVER['DOCUMENT_ROOT']."/_libs/file_download.php");
						require_once($libsPath."file_download.php"); #error_log('/_uploads/'.$ckArea.'/_source/'.$pathVars[0].'.'.$ckExt.'.enc');
						downloadFile('/_uploads/'.$ckArea.'/_source/'.$pathVars[0].'.'.$ckExt.'.enc',0,0,"","",1,""); exit;
					}
				}
			}
		}
	}
}

function updateClickTrack($tbl="",$rID=0,$retNewCt=0){#error_log('updateClickTrack, tbl='.$tbl.', rID='.$rID); #NOTE that repeat page visits from the same IP address will be ignored
	if(empty($GLOBALS['noClickTrack']) && $tbl && $rID){
		$ckRes=processDB('query',"SELECT `id` FROM `_clicktrack2` WHERE `tbl`='".$tbl."' AND `rowID`='".$rID."' AND `IPs` LIKE '%|".$_SERVER['REMOTE_ADDR']."|%' LIMIT 1");
		if(processDB('rowCt',$ckRes)==0){#error_log('not found, add'); //ON DUPLICATE KEY UPDATE will update an existing row with same tbl and rowID values
			processDB('query',"INSERT INTO `_clicktrack2` (`date`,`tbl`,`rowID`,`total`,`IPs`) VALUES ('".time()."','".$tbl."','".$rID."','1','|".$_SERVER['REMOTE_ADDR']."|') ON DUPLICATE KEY UPDATE `date`='".time()."', `total`=total+1, `IPs`=CONCAT('|".$_SERVER['REMOTE_ADDR']."',IPs)");
         if(!empty($retNewCt)){#error_log('return count'); //added for TLC FAQ click count
            $ckRow=processDB('queryAssoc',"SELECT `total` FROM `_clicktrack2` WHERE `tbl`='".$tbl."' AND `rowID`='".$rID."' LIMIT 1");
            return $ckRow['total'];
         }
		}
	}
}

function addImgPinClass($content=""){
	if(!$content){return "";}
	$content=explode("<img",$content);
	for($i=1;$i<count($content);$i++){
		$subC=explode("/>",$content[$i],2);
		if(strpos($subC[0],'class')!==false){
			$subC[0]=str_replace('class="','class="pin-img ',$subC[0]);
		}else{
			$subC[0]=' class="pin-img" '.$subC[0];
		}
		//now place the updated code back into the content array
		$content[$i]=implode("/>",$subC);
	}
	return implode("<img",$content);
}

function trimToWords($wContent,$wMaxCt,$wRecData=array(),$noTags=0,$class='',$forceProcess=0){ //if noTags==2, we keep <a> tags only
	$saveTags=$noTags==2?'<a>':($noTags?'':'<a><img><iframe><p><strong><em><br><h2><h3><h4>');
	$initContent=strip_tags(str_replace("\r\n"," ",$wContent),$saveTags);
	//error_log('initContent='.$initContent);
	$initWords=explode(" ",str_replace('><','> <',$initContent)); 
	if($wMaxCt<count($initWords) || $forceProcess){
		$wContent=""; $openTag="";
		#for($i=0;$i<=$wMaxCt;$i++){
		for($i=0;$i<count($initWords);$i++){
			$curWord=$initWords[$i]; #error_log($curWord);
			if($i>$wMaxCt){
				if($openTag){#error_log($openTag);
					if($openTag=='<h2'){$wContent.='</h2>';$openTag='';}
					if($openTag=='<h3'){$wContent.='</h3>';$openTag='';}
					if($openTag=='<h4'){$wContent.='</h4>';$openTag='';}
					if($openTag=='<em'){$wContent.='</em>';$openTag='';}
					if($openTag=='<a '){$wContent.='</a>';$openTag='';}
					if($openTag=='<st'){$wContent.='</strong>';$openTag='';}
					if($openTag=='<if' && strpos($curWord,'</iframe>')!==false){$openTag='';}
					if($openTag=='<im' && strpos($curWord,'/>')!==false){$openTag='';}
				}else{//if we're over the max word count and there is no open tag, then exit the for loop
					break;
				}
			}
			#error_log($i.' - '.$curWord.' - '.$openTag);
			//if the current item is an opening tag make note of it - skip paragraph and break tags
			#if(substr($curWord,0,1)=='<' && substr($curWord,0,2)!='</' && strpos($curWord,'/>')!==false && substr($curWord,0,2)!='<p' && substr($curWord,0,3)!='<br'){$openTag=trim(substr($curWord,0,3));}	
			if(substr($curWord,0,1)=='<' && substr($curWord,0,2)!='</' && substr($curWord,0,2)!='<p' && substr($curWord,0,3)!='<br'){$openTag=trim(substr($curWord,0,3));/*error_log('openTag='.$openTag);*/}	
			#if(strpos($curWord,'/>')!==false||substr($curWord,0,2)=='</'){$openTag="";}
			if(strpos($curWord,'/>')!==false||strpos($curWord,'</')!==false){$openTag="";}
			//add the current word to the display content
			$wContent.=($wContent?" ":"").$curWord;
		}
		if(trim(substr($wContent,-4))=='</p>'){$wContent=trim(substr($wContent,0,-4));} //remove closing </p> tag if it should happen to exist
		if(!is_array($wRecData) && is_int($wRecData) && $wRecData==1){
			$wContent.=' &nbsp; [&hellip;]';
		}elseif(count($wRecData)>0){ //add the link to the full content if provided
			$wContent.=(!$forceProcess||$wMaxCt<count($initWords)?' &nbsp; [&hellip;]':'').'&nbsp;&nbsp;&nbsp;<a href="'.prepActionLink($wRecData['id'],$wRecData['action'],"hrefAbs",($wRecData['lookupURL']?$wRecData['lookupURL']:$wRecData['title']),0,"",($wRecData['lookupURL']?1:0)).
			'"'.($class?' class="'.$class.'"':'').' style="white-space:nowrap;">'.prepActionLink($wRecData['id'],$wRecData['action'],"txt").' &#x00bb;</a>';
		}
		if(strpos($wContent,'<p')===0){$wContent.='</p>';} #if the content opens with a paragraph tag, add a closing paragraph tag
	}else{
		$wContent=$initContent;
	}
	#error_log($wContent);
	return $wContent;
}

//function to generate and return YYYY-MM date values between specified start and end dates
function returnMonths($startTime,$endTime,$includeEnd=1){
	//start may be a string date or a timestamp - convert to timestamp if needed
	if(intval($startTime)==0){$startTime=strtotime($startTime);}
	//end may be a number of years, a string date, or a timestamp - convert to timestamp if needed
	if(intval($endTime)==0){$endTime=strtotime($endTime);}
	elseif(intval($endTime)<100){$endTime=strtotime(date((intval(date("Y",$startTime))+$endTime)."-m",$startTime));}
	//create an array to hold months data to return
	$months=array();
	while($startTime<$endTime){
		if(date('Y-m',$startTime)!=$endDate && ($startTime<$endTime)){$months[]=date('Y-m', $startTime);}
		$startTime=strtotime(date('Y-m',$startTime).' +1 month'); 
	}
	//include the month in the provided endTime if requested (the month will already have been incremented)
	if($includeEnd){$months[]=date('Y-m', $startTime);}
	return $months;
}

//function to redirect URL if needed
function validatePageURL(){
	global $httpsReq, $https, $acctReq; 
   $redirectURL=$curURL=retCurURL(); $redirectPermanent=0;
	//check for account requirement - this will redirect immediately from within the account check function if available and required
	if(function_exists('checkAcctLogin')){checkAcctLogin($acctReq);} //NOTE - sites without accounts may not include this function
	//check for SSL requirement
	if(($httpsReq || $https || @$_SESSION['masterPrefs']['sitewideSSL']=='yes') && !$_SERVER['HTTPS'] && accessData('liveSite')){
		$redirectURL=str_replace("http","https",$redirectURL);
		if($_SESSION['masterPrefs']['sitewideSSL']=='yes'){$redirectPermanent=1;} //only make this redirect permanent if under site-wide SSL, otherwise it could be a custom redirect just for user account access, etc
	}
	if(!$httpsReq && !$https && @$_SESSION['masterPrefs']['sitewideSSL']!='yes' && $_SERVER['HTTPS']){$redirectURL=str_replace("https","http",$redirectURL);}
	//check for www. requirement
	if(accessData('wwwPrefix')=='remove' && strpos($_SERVER['HTTP_HOST'],'www.')!==false){$redirectPermanent=1; $redirectURL=str_replace('://www.','://',$redirectURL);}
	if(accessData('wwwPrefix')=='required' && strpos($_SERVER['HTTP_HOST'],'www.')===false){$redirectPermanent=1; $redirectURL=str_replace('://','://www.',$redirectURL);}
	//if the redirectURL does not match the $curURL, then redirect here
	if($curURL != $redirectURL){
		if($redirectPermanent==1){header('HTTP/1.1 301 Moved Permanently');}
		header("Location: ".$redirectURL); exit;
	}
}

function prepFileTitle($srcPath){
	return str_replace("_"," ",removeExt(basename($srcPath),1,0));
}

function generateSitemapXML($sitemapCSV=0){#error_log('generateSitemapXML');## http://en.wikipedia.org/wiki/Sitemaps ##  Updated for CGA 3/23/21 - see CGA navsetup.php updates ##
	global $navArray, $mostRecentMod, $xmlPages, $libsPath;
   validatePageURL();
	$mostRecentMod=0; $xmlPages=array(); $xml="";
	$domainURL=siteHostURL();
	//first create entries for all site pages using the navsetup functions
	#require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/navsetup.php");
	require_once($libsPath."../content/includes/navsetup.php"); $xml=setupNav("xml");
	//use the asset linking system to locate all other pages to be included in the sitemap.xml output
	### adapted from the _input_prep script asset linking code ###
	$selectOpts=accessData('assetOptions');
	foreach($selectOpts as $curTable => $curOpt){#error_log('curTable='.$curTable.', includeInSitemap='.$curOpt['includeInSitemap']);
      //dont include records marked to be excluded, or hash items (unless explicitly told to) - hash records usually have all content in the base URL or have ajax loaded content, which is not indexable
		if(table_exists($curTable) && $curTable!='_page_setup' && !$curOpt['noSitemap'] && (!@$curOpt['altRefType'] || strpos($curOpt['altRefType'],'Hash')===false || $curOpt['includeInSitemap'] || $curOpt['pageLinkInSitemap'])){
			//next check to see if this table has an associated page - if so, and the page is NOT approved, skip this table
			$curTblOK=1; @$pgCkTbl=accessData('pageTableCheck',$curTable);
			if($curTable=='_estore_collections'||$curTable=='_estore_items'){$pgCkTbl='estore';}
			@$pgCk=processDB('query',"SELECT * FROM `_page_setup` WHERE `lookupURL`='".($pgCkTbl?$pgCkTbl:$curTable)."' LIMIT 1");
			if(processDB('rowCt',$pgCk)>0){$pgCk=processDB('assoc',$pgCk);if(($pgCk['approved']!=1||($pgCk['navHide']==1&&!accessData('structure','showNavHiddenInSitemap')))&&!$curOpt['includeInSitemap']){$curTblOK=0;}}
			#error_log("SELECT `approved` FROM `_page_setup` WHERE `lookupURL`='".($pgCkTbl?$pgCkTbl:$curTable)."' LIMIT 1");
			if($curTblOK){
				//CATEGORY PAGES - if this page is categorized and the categories are setup to show a link URL, then we can assume that these are pages to show
				if($_SESSION['sitePanels'][$curTable]['categorized'] && $_SESSION['sitePanels'][$curTable]['catLink'] && !$_SESSION['sitePanels'][$curTable]['catNoSitemap']){
					### THIS USES WHAT IS FOUND IN _category_input.php SCRIPT - NOTE that the lookupURL was already composed upon category save, so only the prefix need be added here ###
					$catLink=$_SESSION['sitePanels'][$curTable]['catLink'];
					$catPathPrefix=$catLink==1?'/':($catLink=='curPanel'?'/'.$curTable.'/':($catLink?$catLink:0));
               $catPathSuffix=!empty($_SESSION['sitePanels'][$curTable]['catLinkSuffix'])?'-ct':'';
					$clRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$curTable."' AND `approved`='1' ORDER BY `dispOrder`+0 DESC");
					while($clRow=processDB('assoc',$clRes)){
						$cLink=$domainURL.(!empty($_SESSION['sitePanels'][$curTable]['catFieldLink'])&&$clRow['field']?$clRow['lookupURL']:$catPathPrefix.$clRow['lookupURL'].$catPathSuffix);
                  if(strpos($xml,$cLink)===false){ //11-1-22 add page URL if not already in xml
                     $xml.='<url>'.($sitemapCSV?'<ttl>'.$clRow['title'].'</ttl><type>Category Page</type>':'').'<loc>'.$cLink.'</loc><lastmod>'.date("Y-m-d",$clRow['tStamp']).'</lastmod><priority>0.40</priority></url>'."\n";
                  }
               }
				}
				//ONLY USE RECORDS THAT HAVE AN ACTION COLUMN AND HAVE A PAGE TYPE ACTION - exit the foreach if no action column is available
            $altDbOpen=accessData('altTableDbCheck','connect',$curTable); //check for alt database for current table 
            $colCkRow=processDB('queryAssoc',"SELECT * FROM `".$curTable."` LIMIT 1");
            if($altDbOpen){connectDB();$altDbOpen=0;} //close alt database if needed
            if(empty($colCkRow) || !is_array($colCkRow) || !array_key_exists('action',$colCkRow)){continue;}
            
				//if the table is categorized, and NOT multi-categorized, then only show records with approved category or no category selection
				$catApprovedReq=$_SESSION['sitePanels'][$curTable]['categorized'] && !$_SESSION['sitePanels'][$curTable]['multiCats']?1:0;
				$catInURL=$catApprovedReq && $_SESSION['sitePanels'][$curTable]['useCatInItemURL']?1:0;
				
				//if there are title columns specified in the sitePanels array, include them in the query
				$qTitleCols=""; $titleCols=array();
				if(@$curOpt['titleCol']){
					$titleCols=explode(",",$curOpt['titleCol']);
					foreach($titleCols as $tCol){$qTitleCols.=", `".$curTable."`.".$tCol;} #$rTitle.=($rTitle?" ":"").$pRow[$tCol];}
				}
				
				$qString="SELECT DISTINCT `".$curTable."`.id, `".$curTable."`.tStamp, `".$curTable."`.action".($qTitleCols?$qTitleCols:'').($curOpt['lookupURL']?", `".$curTable."`.lookupURL":"").
				($catInURL?", _categories.lookupURL as catURL":"").(!empty($_SESSION['sitePanels'][$curTable]['noSitemapOpt'])?", `".$curTable."`.noSitemap":"").
            #(!empty($_SESSION['sitePanels'][$curTable]['sitemapImages'])?", `".$curTable."`.sitemapImages":"").//3-30-26 sitemapImages - cavcom
            " FROM `".$curTable."`".($catApprovedReq?" JOIN _categories":"")." WHERE `".$curTable."`.approved='1'".
				($catApprovedReq?" AND _categories.group='".$curTable."' AND (`".$curTable."`.category='' OR (`".$curTable."`.category=_categories.id AND _categories.approved='1'))":"").
				" AND (`action` LIKE 'html|%' OR `action` LIKE 'form|%' OR `action` LIKE 'mixed|%' OR `action` LIKE 'alias|%' OR `action` LIKE 'preset|%')";
            if(!empty($curOpt['filter'])){//8-21-26 CavCom (EarzON) make sure any hardcoded filters are included
               $curOpt['filter']="`".$curTable."`.".$curOpt['filter'];
               $curOpt['filter']=str_replace(" AND "," AND `".$curTable."`.",$curOpt['filter']);
               $curOpt['filter']=str_replace(" OR "," OR `".$curTable."`.",$curOpt['filter']);
               $qString.=" AND ".$curOpt['filter'];
            }
				//ADDITIONAL RESTRICTIONS ADAPTED FROM THE SEARCH.PHP SCRIPT
				//dont show restricted pages if applicable
				if(@$_SESSION['sitePanels'][$curTable]['searchOps'][1]){$qString.=" AND `loginReq`!='1'";}
				//only show pages with assoc value if applicable
				if(@$_SESSION['sitePanels'][$curTable]['searchOps'][2]){$qString.=" AND `assocPages`!=''";}
				//only show store items that are currently visible in the store
				if($curTable=='_estore_collections'||$curTable=='_estore_items'){$qString.=" AND `storeShow`='1'";}
				//11-29-21 - add any additional custom filters for record inclusion in the sitemap
				if(@$_SESSION['sitePanels'][$curTable]['assetOps']['sitemapFilter']){$qString.=" AND ".$_SESSION['sitePanels'][$curTable]['assetOps']['sitemapFilter'];}
				//close the query string
				$qString.=" ORDER BY `id` DESC"; #error_log($qString);
				#if($curTable=='_estore_items'){error_log('catApprovedReq='.$catApprovedReq.', useCatInItemURL='.$_SESSION['sitePanels'][$curTable]['useCatInItemURL'].', catInURL='.$catInURL.', '.$qString);exit;}
				//process results
				$altDbOpen=accessData('altTableDbCheck','connect',$curTable); //check for alt database for current table 
            $fRes=processDB('query',$qString);
				while($fRow=processDB('assoc',$fRes)){
					if($fRow['noSitemap']){continue;} //2-16-22 don't include a specific record if marked as noSitemap
					if($fRow['tStamp']>$mostRecentMod){$mostRecentMod=$fRow['tStamp'];}
					### NOTE that similar link setup code is also used in the _display_prep.php in the recordLinkDisplay() function - keep these in sync ### 
					//setup recordID
					$lnkID=$fRow['id'];
					//setup action
					$lnkAct=$fRow['action']?$fRow['action']:($curOpt['actPfx']||$curOpt['sgl']?($curOpt['actPfx']?$curOpt['actPfx']:$curOpt['sgl']).'|'.$fRow['id'].'|'.$curTable:'');
					//setup title - default to lookupURL if available
					$lnkTitle=$fRow['lookupURL']?$fRow['lookupURL']:'';
					if(!$lnkTitle && count($titleCols)>0){
						foreach($titleCols as $tCol){$lnkTitle.=($lnkTitle?" ":"").$fRow[$tCol];}
					}
					//generate link
					$cLink=prepActionLink($lnkID,$lnkAct,"hrefAbs",$lnkTitle,$curOpt['pageLinkInSitemap'],$fRow['catURL']);
					#$cLink=prepActionLink(0,$act,"hrefAbs",$fRow[$tCols[0]],$curOpt['pageLinkInSitemap'],$fRow['catURL']);
						  #prepActionLink($rID=0,$action="",$ret="",$title="",$ignoreAltRef=0,$catURL="")
					if(strpos($cLink,'/')===0){$cLink=$domainURL.$cLink;}
               if(strpos($xml,$cLink)===false){ //11-1-22 add page URL if not already in xml
                  $xml.='<url>'.($sitemapCSV?'<ttl>'.convertFromHTML($lnkTitle,"",1,0,1,1).'</ttl><type>'.$curOpt['sgl'].'</type>'.($curOpt['authCol']&&$fRow[$curOpt['authCol']]?'<auth>'.convertFromHTML($fRow[$curOpt['authCol']],"",1,0,1,1).'</auth>':''):'').
                  '<loc>'.$cLink.'</loc><lastmod>'.date("Y-m-d",$fRow['tStamp']).'</lastmod><priority>0.25</priority></url>'."\n";
               }
            }
            if($altDbOpen){connectDB();$altDbOpen=0;} //close alt database if needed
			}
		}
	}
	//setup direct page access for image galleries, so these images can be indexed by crawlers
	if($selectOpts['_gallery_uploads'] && !$selectOpts['_gallery_uploads']['noSitemap']){
		@$fRes=processDB('query',"SELECT `id`,`tStamp` FROM `_gallery_uploads` WHERE `approved`='1' ORDER BY `id` DESC");
		while(@$fRow=processDB('assoc',$fRes)){
			$xml.='<url>'.($sitemapCSV?'<ttl>'.convertFromHTML($fRow['title'],"",1,0,1,1).'</ttl><type>Image Gallery</type>':'').'<loc>'.$domainURL.'/content/pages/gallery.php?pg=1&amp;id='.$fRow['id'].'</loc><lastmod>'.date("Y-m-d",$fRow['tStamp']).'</lastmod><priority>0.2</priority></url>'."\n";
		}
	}
   //6-2-26 NJ - add any custom sitemap text
   if(!$sitemapCSV && !empty($_SESSION['masterPrefs']['sitemapTxt'])){
      if(($_SESSION['masterPrefs']['sitemapOverwrite']??'no')=='yes'){$xml="";}
      $xml.="\n".$_SESSION['masterPrefs']['sitemapTxt'];
   }
	//finally wrap the XML text
	$xml='<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'.
   (!empty($_SESSION['sitePanels']['_page_setup']['sitemapImages'])?' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"':'').'>'."\n".$xml.'</urlset>'; //3-30-26 sitemap-image for cavcom
	//if a csv file was requested, construct it here from the XML generated above
	if($sitemapCSV){
		header("Content-type: application/csv");
		header("Expires: 0");
		header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
		header("Content-Disposition: attachment;filename=".date("n-j-y",time())."_".$_SERVER['HTTP_HOST']."_sitemap.csv");
		if(@isset($_SERVER['HTTPS'])){
			header('Pragma: ');
			header('Cache-Control: ');
		}
		print '"Nav Pos","Title","URL","Type","Last Modified","Author"'."\r\n";
		$xml=simplexml_load_string($xml);
		foreach($xml->url as $pg){
			print '"'.str_replace('"','""',$pg->pos).'","'.str_replace('"','""',$pg->ttl).'","'.str_replace('"','""',$pg->loc).'","'.str_replace('"','""',ucwords($pg->type?str_replace('_',' ',$pg->type):'Page')).
			'","'.str_replace('"','""',$pg->lastmod).'","'.str_replace('"','""',($pg->auth?$pg->auth:'Admin')).'"'."\r\n";
		}
	}else{
		//set the content header to indicate that this is a UTF-8 encoded XML document
		header('Content-Type: text/xml; charset=UTF-8'); 
		print $xml;
	}
	exit;
}

function generateLookupURL($noCompare=0,$noSearch=0,$searchPrefix="",$urlPrefix="",$urlSrc="",$ttlCol="",$returnURL=0,$forceArgTtlCol=0){
	global $curPanel, $recordID, $previewRecord, $saveAsRecord; $usedURLs=array(); $savedURL="";
	//set initial lookup URL values - default to the titleCol values from the _setup.php script if available
	$titleCols==array();
	if(!$forceArgTtlCol && $_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol']){
		$titleCols=explode(",",$_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol']);
	}elseif($ttlCol){
		$titleCols=explode(',',$ttlCol);
	}else{
		$titleCols=array($GLOBALS['db__title']?'title':'name');
	}
	//prep lookupURL for evaluation
	if($returnURL){ //if returnURL was provided, assume we are simply using the supplied $urlSrc argument
		$lookupURL=$urlPrefix.urlPrepString($urlSrc);
	}else{
		$curUrlTitle=""; foreach($titleCols as $tCol){$curUrlTitle.=($curUrlTitle?" ":"").$GLOBALS['db__'.$tCol];} //setup URL source title for the current record - this will be made URL friendly below
		//clear lookupURL and/or pageURL if processing a save-as-copy and these values exist for the old record but have not been updated - use the save-as record title instead
		if($saveAsRecord && $GLOBALS['db__lookupURL'] && $_SESSION['oldValues']['lookupURL'] && $GLOBALS['db__lookupURL']==$_SESSION['oldValues']['lookupURL']){$GLOBALS['db__lookupURL']='';$GLOBALS['lockedURL']='';}
		if($saveAsRecord && $GLOBALS['db__pageURL'] && $_SESSION['oldValues']['pageURL'] && $GLOBALS['db__pageURL']==$_SESSION['oldValues']['pageURL']){$GLOBALS['db__pageURL']='';$GLOBALS['lockedURL']='';}
		$lookupURL=$urlPrefix.(urlPrepString(trim($GLOBALS['lockedURL'])?$GLOBALS['lockedURL']:(trim($GLOBALS['db__pageURL'])?$GLOBALS['db__pageURL']:(trim($GLOBALS['db__lookupURL'])?$GLOBALS['db__lookupURL']:$curUrlTitle)))).($previewRecord?'-pvw':''); //add suffix to preview lookupURLs
	} 
	/*if(strlen($lookupURL)>150){*/$lookupURL=substr($lookupURL,0,150);#} //dont allow the lookupURL to be longer than 150 characters (matches restriction in prepActionLink function)
	//if this is an existing record, get any saved lookupURL for comparison below
	if($recordID){
		$oRow=processDB('queryAssoc',"SELECT `lookupURL`,`".implode('`,`',$titleCols)."`".($curPanel=='_page_setup'?",`pageURL`":"")." FROM `".$curPanel."` WHERE `id`='".$recordID."' LIMIT 1");
		$savedURL=$oRow['lookupURL']?$oRow['lookupURL']:($oRow['pageURL']?urlPrepString($oRow['pageURL']):'');
		if(!$savedURL){
			foreach($titleCols as $tCol){$savedURL.=($savedURL?" ":"").$oRow[$tCol];}
			$savedURL=urlPrepString($savedURL);
		}
	}
	if(!$noCompare){
		//check to see if the current lookupURL conflicts with any reserved or used URLs, and modify it to make it unique if needed
		@$ckRes=processDB('query',"SELECT `lookupURL`,`".implode('`,`',$titleCols)."`".($curPanel=='_page_setup'?",`pageURL`":"")." FROM `".$curPanel."`".($recordID?" WHERE `id`!='".$recordID."'":''));
		//use the record's lookupURL if available, otherwise use the pageURL or title as needed to generate the comparison URL
		while(@$ckRow=processDB('assoc',$ckRes)){
			$usedURL=$ckRow['lookupURL']?$ckRow['lookupURL']:($ckRow['pageURL']?urlPrepString($ckRow['pageURL']):'');
			if(!$usedURL){
				foreach($titleCols as $tCol){$usedURL.=($usedURL?" ":"").$ckRow[$tCol];}
				$usedURL=urlPrepString($usedURL);
			}
			$usedURLs[]=$usedURL;
		}
		//combine used page URLs with any reserved URLs IF this is the page editor
		if($curPanel=='_page_setup'){$usedURLs=array_unique(array_merge($usedURLs,accessData('reservedNames')));}
		//if there is an old lookupURL available for this record, remove it from the list since it was already established that this lookupURL was OK (this will remove reserved names if needed)
		if($savedURL && $rPos=array_search($savedURL,$usedURLs)){unset($usedURLs[$rPos]);}
		//if any duplicate lookupURL is found, add characters to this record's lookupURL to make it unique
		while(in_array($lookupURL,$usedURLs)==true){$lookupURL='-'.$lookupURL;}
	}
	//if this is not a preview page, an old lookup URL for this page exists AND has been changed, find and replace it in the content of any other site page
	//NOTE - include the preceding path slash to avoid changing URLs that have a portion of their URL the same as the current (still could change URLs with same prefix)
	if(!$previewRecord && !$noSearch && @$savedURL && $lookupURL!=$savedURL){
		$route='findReplace'; $ckCol='actionContent'; $findTxt=(!$searchPrefix?'/':$searchPrefix).$savedURL; $replaceTxt=(!$searchPrefix?'/':$searchPrefix).$lookupURL; $noprint=1;
		$table='_page_setup'; require($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_process.php'); //update main page content
		if(table_exists('blog',0,1)){$table='blog'; require($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_process.php');} //update blog content if available
	}	
	if($returnURL){return $lookupURL;}
	else{ //set global lookupURL values if not returning the lookupURL directly
		$GLOBALS['db__lookupURL']=$lookupURL;
		$GLOBALS['type__lookupURL']='VARCHAR(150)';
	}
}


function pswdReqPgCheck($pTable='',$pData=array()){ #error_log('pswdReqPgCheck, pTable: '.$pTable); //1-26-22 updated for sitewide passwords - NOPAIN
	global $area, $page, $libsPath;
	//if the entire site OR current page has a password requirement, check that here and show password form if needed
	$swPswdReq=$pTable=='swPswdReq' && empty($_SESSION['swPswd']) && accessData('structure','sitePswds') && ($_SESSION['masterPrefs']['swPswdReq']??"")=='yes'?1:0;
	if($swPswdReq||($pData['pswdAccess'] && (empty($_SESSION[$pTable.'_'.$pData['id']]) || $_SESSION[$pTable.'_'.$pData['id']]!=$pData['pswdAccess']))){ 
		//check for submitted password
		if($uPswd=strip_tags($_REQUEST['pgPswdAccess'])){
			if($swPswdReq){
				$swQ="SELECT * FROM `_site_pswds` WHERE `pswd`='".encryptData(accessData('encstr'),$uPswd,1)."' AND (`startDate`='' OR `startDate`<='".time()."') AND (`stopDate`='' OR `stopDate`>'".time()."') AND `approved`='1'";
				if($swRow=processDB('queryAssoc',$swQ)){$_SESSION['swPswd']=$swRow['pswd'];$swPswdReq=0;}
				else{$pgPswdAlert="The password you've entered is incorrect or has expired.";}
			}else{
				$pgPswdSaved=decryptData(accessData('encstr'),$pData['pswdAccess']);
				if($pgPswdSaved==$uPswd){$_SESSION[$pTable.'_'.$pData['id']]=$pData['pswdAccess'];}
				else{$pgPswdAlert="The password you've entered is incorrect.";}
			}
		}
		//if no password sent, or it was incorrect, show the password form
		if($swPswdReq||($_SESSION[$pTable.'_'.$pData['id']]!=$pData['pswdAccess'])){$pswdPageLogin=1;
			require_once($libsPath."../content/includes/header.php"); ?>
			<div class="passwordPageLogin">
				<?php if($pgPswdAlert){print '<div><div id="pFormFailMsg" style="display:inline-block;">'.$pgPswdAlert.'</div></div>';} ?>
				<h4>This <?php print $pTable=='swPswdReq'?'site':'page'; ?> requires a password.<br />Please enter your password below.</h4>
				<form action="<?php print siteHostURL().$_SERVER['REQUEST_URI']; ?>" method="post" name="pgPswdAccessForm" id="pgPswdAccessForm" >
					<div>
						<span class="mobileHide">Password:</span><input type="password" name="pgPswdAccess" id="pgPswdAccess" value="" autocomplete="off" /><a 
                        href="javascript:void(0);" onclick="$('#pgPswdAccessForm').trigger('submit');" class="cssBtn1 cssBtnInline">Log In</a>
					</div>
				 </form>
			</div>
			<?php
			require_once($libsPath."../content/includes/footer.php");
			exit;
		}
	}
}

function membershipAlerts(){
	if(accessData('accountMembershipRenewalDisabled')){return;} //dont proceed if membership renewal is currently disabled
	//setup variables and array data
	$todayBaseTime=strtotime(date("n/j/y",time()));//set the basetime to the first second of the current day to ensure consistency
	$memTitle=accessData('accountMembershipTitle').
	(strpos(strtolower(accessData('accountMembershipTitle')),'member')===false?' Membership':"").
	(strpos(strtolower(accessData('accountMembershipTitle')),'subscription')===false?' Subscription':"");
	$reminderInts=explode(',',$_SESSION['masterPrefs']['memReminderInt']);
	$reminderInts[]=0; rsort($reminderInts); //make sure reminder intervals are organized in descending order
	$emAlerts=array(); #errorLogArray($reminderInts);
	$lastReminder=$todayBaseTime+$reminderInts[count($reminderInts)-1]*86400*7; //lastReminder will be zero unless a negative number was added in the admin for post expiration alerts error_log('lastReminder: '.$lastReminder);
	$firstReminder=$todayBaseTime+$reminderInts[0]*86400*7; //firstReminder will be highest value
	foreach($reminderInts as $rInt){
		$rInt=intval(trim($rInt));
		$subj=$memTitle.' '.($rInt<0?'has expired':($rInt==0?'is expiring':'will expire in '.$rInt.' weeks'));
		$emAlerts['alert'.$rInt]=array('uEmails'=>array(),'uIDs'=>array(),'wks'=>$rInt,'subject'=>$subj);
	}
	
	//NEED TO ONLY SEND ALERTS FOR MEMBERSHIPS THAT ARE NOT DELETED FOR TABLE BASED MEMBERSHIPS - setup for MAS 12/22/18
	if(accessData('accountMembershipOptsDB')){
		$liveMemIDs=array();
		$mIDsRes=processDB('query',"SELECT `id` FROM `membership` WHERE `approved`='1' AND `deleted`!='1'");
		while($mIDsRow=processDB('assoc',$mIDsRes)){$liveMemIDs[]=$mIDsRow['id'];}
	}
	
	//fetch participants who are approved members with member months or a future membership expiration date
	$mQstr="SELECT * FROM `_usracts` WHERE ".(accessData('accountMembershipTrackMonths')?"`memMonths`!=''":"`memExpDate`<='".($firstReminder)."' AND `memExpDate`>='".($lastReminder)."'").
	" AND `approved`='1'".($reminderInts[count($reminderInts)-1]>=0?" AND `memExpired`!='1'":"")." AND `memAutoRenewID`=''".(accessData('accountMembershipApprovalReq')?" AND `memApproved`='1'":""); //allow memExpired results if alerts have negative intervals #error_log($mQstr);
	if(accessData('accountMembershipOptsDB')){$mQstr.=" AND `memID` IN ('".implode("','",$liveMemIDs)."')";}
	$pRes=processDB('query',$mQstr);
	while($pRow=processDB('assoc',$pRes)){
		//decrypt current member email address
		$eAdd=decryptData(accessData('encstr'),$pRow['eAdd']); $emAlert="";
		if($eAdd){
			if(accessData('accountMembershipTrackMonths')){
				$memMonths=explode(',',$pRow['memMonths']); sort($memMonths); //make sure the memMonths are sorted in ascending order - with the most recent member month in the first position
				$memEndTime=strtotime($memMonths[count($memMonths)-1]." +1 month");
			}else{
				$memEndTime=$pRow['memExpDate'];
			}
			#error_log('basetime:'.$todayBaseTime.', saved alert time:'.$pRow['memExpAlert']);
			$emAlert="";
			//see if any expiration alerts should be sent for this user - check to see if member will expire within X weeks, and if reminder has not been sent out within X weeks
			foreach($reminderInts as $rInt){
				$alertTime=$memEndTime-(86400*7*$rInt); 
				#error_log('check int:'.$rInt.', check alert time:'.$alertTime);
				if($todayBaseTime >= $alertTime && $pRow['memExpAlert'] < $alertTime && (!$pRow['memExpired']||$rInt<0)){$emAlert='alert'.$rInt;} //negative reminder intervals will always happen after membership expiration
			}
			//if an alert group was flagged, add this email to that group
			if($emAlert){
				$emAlerts[$emAlert]['uEmails'][]=$eAdd;
				$emAlerts[$emAlert]['uIDs'][]=$pRow['id'];
			}
		}
	}
	//send any alert emails - update participants database with alert sent time
	foreach($emAlerts as $aName=>$aData){#error_log($aName);
		if(count($aData['uEmails'])>0){
	      if(function_exists('customMembershipAlerts')){customMembershipAlerts($aName,$aData);} //10-25-23 MAS - send custom messages if required for the current site
         else{
            $GLOBALS['Subject']=$aData['subject'];
            $GLOBALS['bccList']=implode(',',$aData['uEmails']); 
            $msg=$_SESSION['masterPrefs']['memReminderMsg'];
            $GLOBALS['Message']=strpos($aName,'-')!==false?str_replace("expires in ## weeks","has expired",$msg):($aName=='alert0'?str_replace("expires in ## weeks","is expiring",$msg):str_replace("##",$aData['wks'],$msg));
            #print '<br />alert '.$aName.',<br />recipients='.$GLOBALS['bccList'].'<br />'.$GLOBALS['Subject'].'<br />'.$GLOBALS['Message'].'<br />';
            #error_log('alert '.$aName.', recipients='.$GLOBALS['bccList']);
            $mRes=sendEmail("generalForm",accessData('liveServer')?0:1);
         }
			//now update the events database to show these events have been emailed - if any expired emails were sent, mark those accounts as memExpired=1
			@$mRes2=processDB('query',"UPDATE `_usracts` SET `memExpAlert`='".time()."'".($aName=='alert0'?",`memExpired`='1'":"")." WHERE `id` IN (".implode(',',$aData['uIDs']).")");
			if(!@$mRes2){print '<br />unable to update memExpAlert and/or memExpired value in participants table.<br />';}
		}	
	}
}

//create a version of the supplied image that has a play button centered on it
function generateAssetImg($srcPath="",$newName="",$altOverlay="",$assetType='media',$altWidth=0,$altHeight=0,$forceCrop=0,$forceCropW=0,$forceCropH=0,$retFullPath=0,$altOutputDir=""){
	if($srcPath){
		//create a version of this image width a play arrow, if one doesn't already exist OR if the source image has been modified since the asset image was created
		$imgOutputDir=$altOutputDir?$altOutputDir:'assetLinks';
		$sourceImgPath=(strpos($srcPath,$_SERVER['DOCUMENT_ROOT'])===false?$_SERVER['DOCUMENT_ROOT']:'').$srcPath;
		$srcPath=str_replace($_SERVER['DOCUMENT_ROOT'],'',$srcPath);
		$assetImgPath=str_replace('_source',$imgOutputDir,str_replace('.png','.jpg',$sourceImgPath));
		if($newName){$assetImgPath=dirname($assetImgPath);$assetImgPath.=$newName.'.jpg';}
		if($altWidth||$altHeight){$assetImgPath=str_replace('.jpg',($altWidth?'_w'.$altWidth:'').($altHeight?'_h'.$altHeight:'').'.jpg',$assetImgPath);}
		if(!file_exists($sourceImgPath)){return "";}//return an empty string if the source file doesnt exist
		if(!file_exists($assetImgPath) || @filemtime($sourceImgPath)>@filemtime($assetImgPath)){ //create a new asset link image if needed
			#mediaDefSetup(); - done in _setup.php now
			#error_log('create new asset image');
			//first create a resized PNG of the image
			$imgData=imageOutput(array('outputFolder'=>$imgOutputDir,'src'=>$srcPath,'noWebp'=>1,
			'maxW'=>($altWidth?$altWidth:$_SESSION['mediaDef']['assetLink']['maxW']),'maxH'=>($altHeight?$altHeight:$_SESSION['mediaDef']['assetLink']['maxH']),'format'=>'png','output'=>"array",'forceSize'=>0,
			'cropToH'=>($forceCrop||$forceCropH?1:$_SESSION['mediaDef']['assetLink']['cropToH']),'cropToW'=>($forceCrop||$forceCropW?1:$_SESSION['mediaDef']['assetLink']['cropToW'])));
			if(strpos($imgData[3],'_xc_image_')!==false){
				return "";
			}else{
				//read the new PNG back into memory
				$destImage=@imagecreatefrompng($_SERVER['DOCUMENT_ROOT'].$imgData[3]);
				//destrop the temp resized png image
				unlink($_SERVER['DOCUMENT_ROOT'].$imgData[3]);
				//read in the overlay image
				if($altOverlay!='none'){
					$overlayImgPath=$_SERVER['DOCUMENT_ROOT'].($altOverlay?$altOverlay:
					($_SESSION['mediaDef']['assetLink'][($assetType=='media'?'play':'download').'Overlay']?$_SESSION['mediaDef']['assetLink'][($assetType=='media'?'play':'download').'Overlay']:'/_images/shared/_playback/'.($assetType=='media'?'play':'download').'.png'));
					$overlayData=getimagesize($overlayImgPath);
					$overlayImage=@imagecreatefrompng($overlayImgPath);
					//generate the composite image
					@imagecopyresampled($destImage,$overlayImage,($imgData[1]/2)-($overlayData[0]/2),($imgData[2]/2)-($overlayData[0]/2),0,0,$overlayData[0],$overlayData[1],$overlayData[0],$overlayData[1]);
				}
				//output final image to disk
				imagejpeg($destImage,$assetImgPath,$_SESSION['mediaDef']['assetLink']['quality']);
			}
		}
		//return a siteroot relative path to the new or previously generated asset image
		$retPath=$assetImgPath?($retFullPath?$assetImgPath:str_replace($_SERVER['DOCUMENT_ROOT'],'',$assetImgPath)):'';
		return $retPath;
	}
	return ''; //return empty string if still in this function at this point
}

//if the uploaded file is a video file that requires conversion, do that here (this assumes ffmpeg and ffmpeg-php are available on the server)
function mediaProcessSetup($inputName,$uploadRelPath,$ext="",$curPanel="",$recordID="",$useSrcDir=0,$queID="",$custFrames=array(),$returnArray=0,$addPlayBtn=0,$customImgDir=""){ //addPlayBtn is used by _blog_email_contrib.php
	//make sure media defaults are available and get the uploaded file extension if not provided
	#mediaDefSetup(); - done in _setup.php now
	if(!$ext){$ext=removeExt($uploadRelPath,0,1,0,1);} if($returnArray){$retArray=array();} 
	//NOTE that we check against the media formats defined in the setup.php file AND we also skip this step if this file is flagged as noCompress
	#if(strpos($_SESSION['mediaDef']['mediaFormats'],$ext)===false || strpos($_SESSION['mediaDef']['mediaNoProcessFormats'],$ext)!==false || !accessData('ffmpeg') || !empty($GLOBALS[$inputName."__noCompress"])){return 0;}
	if(strpos(($_SESSION['mediaDef']['mediaFormats']??''),$ext)===false || strpos(($_SESSION['mediaDef']['mediaNoProcessFormats']??''),$ext)!==false || ($_SESSION['mediaDef']['mediaNoProcessFormats']??'')=='all' || !accessData('ffmpeg')){return 0;}
	//make sure the we have full system and relative paths setup
	$uploadRelPath=str_replace($_SERVER['DOCUMENT_ROOT'],'',$uploadRelPath);
	$compName=removeExt(basename($uploadRelPath),1,0).(!empty($GLOBALS[$inputName."__noCompress"])?'':'_'.createID(4));
	$uploadSysPath=$_SERVER['DOCUMENT_ROOT'].$uploadRelPath;
	$compRelDir=$useSrcDir==1?dirname($uploadRelPath).'/':dirname(dirname($uploadRelPath)).'/comps/';
	$compSysDir=$useSrcDir==1?dirname($uploadSysPath).'/':dirname(dirname($uploadSysPath)).'/comps/';
	$tempSysDir=$_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/";
	//make sure the _imageTemp and comps directories exist
	if(!is_dir($compSysDir)){@mkdir($compSysDir,accessData('uploadPerms'));}
	if(!is_dir($tempSysDir)){@mkdir($tempSysDir,accessData('uploadPerms'));}
	
	//get info about media source if available
	$ffmpegObj = new ffMpegProbe($uploadSysPath);
	if(!empty($ffmpegObj)){
		$srcChannels = $ffmpegObj->getAudioChannels(); if(!$srcChannels){$srcChannels=$_SESSION['mediaDef']['audio']['channels'];} //if unable to get source audio channels, use default
		$srcHasVideo = $ffmpegObj->hasVideo();
		#$srcFrameCt = $srcHasVideo?$ffmpegObj->getFrameCount():$ffmpegObj->getDuration();
		$srcDuration = $ffmpegObj->getDuration();
		$srcFPS = $srcHasVideo?$ffmpegObj->getFrameRate():1; #error_log('srcFPS: '.$srcFPS);
		$compType=($srcHasVideo?'video':'audio');
		$isPortrait = $srcHasVideo?$ffmpegObj->isPortrait():0; #error_log('isPortrait: '.$isPortrait);
		$isHD=$GLOBALS[$inputName."__forceHD"]||$isPortrait?1:($isPortrait?0:$ffmpegObj->isHD());
		//setup frame size - if media is audio, this will simply be discarded in the compression step
      $vWidth=(!empty($GLOBALS[$inputName."__vWidth"])?$GLOBALS[$inputName."__vWidth"]:$_SESSION['mediaDef']['video'.($isHD?'HD':'')]['maxW']);
      $vHeight=(!empty($GLOBALS[$inputName."__vHeight"])?$GLOBALS[$inputName."__vHeight"]:$_SESSION['mediaDef']['video'.($isHD?'HD':'')]['maxH']);
      if($isPortrait){$vhTmp=$vHeight;$vHeight=$vWidth;$vWidth=$vhTmp;} //switch height and width for portrait clips
      //create images of designated video frames - SKIP if setting up a que
		if($srcHasVideo && !$queID && !$GLOBALS[$inputName."__noThumbs"]){
			$srcDir=$_SERVER['DOCUMENT_ROOT'].'/_uploads/'.($customImgDir?$customImgDir:'_media_images').'/'; $uploadDir=$srcDir.'_source/';
			if(!is_dir($srcDir)){@mkdir($srcDir,accessData('uploadPerms'));}
			if(!is_dir($uploadDir)){@mkdir($uploadDir,accessData('uploadPerms'));}
			//save stills at their native resolution - this will be reduced as needed for additional image generations
			$fWidth=$vWidth;
			$fHeight=$vHeight;
			$fGrabs=$custFrames&&count($custFrames)>0?$custFrames:array_merge($_SESSION['mediaDef']['frameGrabs'],array(0));
			$ffmpeg=accessData('ffmpeg');
			foreach($fGrabs as $fSec){
				$imgSysPath=$uploadDir.$compName.'-'.$fSec.'.jpg';
				$getSec=$fSec>($srcDuration-1)?($srcDuration-1):$fSec; //dont try to get frames past the last available frame of the video
				$execStr=$ffmpeg." -ss ".$getSec." -i ".$uploadSysPath." -vframes 1 -q:v 4 -s ".$fWidth."x".$fHeight." ".$imgSysPath." > /dev/null 2>&1"; 
				exec($execStr);
				//create a version with the play button composed if requested
				if($addPlayBtn==1 && file_exists($imgSysPath)){ #error_log('generate asset img');
					$imgSysPath=generateAssetImg($imgSysPath,"","","media",0,0,0,0,0,1);
				}
				#if($returnArray){$retArray[]=$imgSysPath;} //add this thumbnail to the return array if requested
				if($returnArray && file_exists($imgSysPath)){$retArray[]=str_replace($_SERVER['DOCUMENT_ROOT'],'',$imgSysPath);}
			}
		}
	}
   //10-24-24 - not compressing, return here after framegrabs are generated
   if(!empty($GLOBALS[$inputName."__noCompress"])){return 0;}
	//determine video bitrate
	if(@isset($GLOBALS[$inputName."__vBitrate"])){$vBitrate=$GLOBALS[$inputName."__vBitrate"];}else{$vBitrate=$_SESSION['mediaDef']['video']['bitrate'];}
	//determine video framerate
	if(@isset($GLOBALS[$inputName."__FPS"])){
      $vFPS=$GLOBALS[$inputName."__FPS"]; #error_log("preset FPS: ".$GLOBALS[$inputName."__FPS"]);
   }else{
      $vFPS=$srcFPS?$srcFPS:$_SESSION['mediaDef']['video']['framerate']; #error_log("srcFPS: ".$srcFPS.', def framerate: '.$_SESSION['mediaDef']['video']['framerate'].', vFPS: '.$vFPS);
   }
   if(!$vFPS||intval($vFPS)>60){$vFPS=30;}//2-14-25 make sure the FPS doesnt somehow get crazy high
	//determine audio bitrate, channels & freq - use either audio quality presets, exact values if provided, or system defaults
	$aChannels=@isset($GLOBALS[$inputName."__aChannels"])?$GLOBALS[$inputName."__aChannels"]:($srcChannels>=2?2:($srcChannels>0?1:0)); //always default to the source audio channel count - 1 or 2
	$aQuality=@isset($GLOBALS[$inputName."__aQuality"])?$GLOBALS[$inputName."__aQuality"]:'NA';
	switch($aQuality){
		case 'HQ': $aFreq=48000; $aBitrate=($aChannels==1)?64000:96000; break;
		case 'MQ': $aFreq=22050; $aBitrate=($aChannels==1)?42000:64000; break;
		case 'LQ': $aFreq=11025; $aChannels=1; $aBitrate=24000; break;
		case 'NA':
			if(@isset($GLOBALS[$inputName."__aFreq"])){$aFreq=$GLOBALS[$inputName."__aFreq"];}else{$aFreq=$_SESSION['mediaDef']['audio']['freq'];}
			if(@isset($GLOBALS[$inputName."__aBitrate"])){$aBitrate=$GLOBALS[$inputName."__aBitrate"];}else{$aBitrate=$_SESSION['mediaDef']['audio']['bitrate'];}
			#if(@isset($GLOBALS[$inputName."__aChannels"])){$aChannels=$GLOBALS[$inputName."__aChannels"];}else{$aChannels=$_SESSION['mediaDef']['audio']['channels'];}
			if(@isset($GLOBALS[$inputName."__aChannels"])){$aChannels=$GLOBALS[$inputName."__aChannels"];}
		break;
	}
	
	//create the final comp filename variable
	$compName.=($srcHasVideo?'.mp4':'.mp3');
	//save relevant info in the mediaComps session array
	if(session_id()){
		if(!@$_SESSION['mediaComps']){$_SESSION['mediaComps']=array();}
		$_SESSION['mediaComps'][$compRelDir.$compName]=array(/*'srcFrameCt'=>$srcFrameCt,*/'srcDuration'=>$srcDuration,'compPath'=>$compSysDir.$compName,'compData'=>$tempSysDir.$compName.'.txt','compType'=>$compType,'queID'=>$queID);
	}
	
	//preserve the media source if requested, OR if another database record is referencing the source
	$preserveSrc=@$GLOBALS[$inputName."__preserveSrc"]?1:0;
	if(!$preserveSrc && $curPanel!=""){
		@$ckRes=processDB('query',"SELECT `id` FROM `".$curPanel."` WHERE `".$inputName."`='".$uploadRelPath."'".($recordID?" AND `id`!='".$recordID."'":""));
		if(@processDB('rowCt',$ckRes)>0){$preserveSrc=1;}
	}
   //4-11-23 MAS - whether or not the completed comp will be moved to S3 object storage
   $useS3=$curPanel&&$_SESSION['sitePanels'][$curPanel]['useS3']?1:0;

	//compress the media, using alternate PHP if available - NOTE also that we are running the compression as a completely detached process, so we wont know here if it worked or not
	$convertCMD=accessData('php').' '.escapeshellarg($_SERVER['DOCUMENT_ROOT'].'/_libs/media_process.php').' '.escapeshellarg($_SERVER['DOCUMENT_ROOT']).' '.$compType.' '.$vFPS.' '.$vWidth.'x'.$vHeight.' '.$vBitrate;
	$convertCMD.=' '.$aBitrate.' '.$aFreq.' '.$aChannels.' '.escapeshellarg($uploadSysPath).' '.escapeshellarg($compSysDir.$compName).' '.escapeshellarg($tempSysDir.$compName.'.txt').' '.$preserveSrc.' '.$useS3;
	#error_log('convert command= '.$convertCMD);
	#error_log('ffmpeg encode command= '.accessData('ffmpeg').' -i '.escapeshellarg($uploadSysPath).' -acodec libmp3lame -ab '.$aBitrate.' -ar '.$aFreq.' -ac '.$aChannels.' -y '.escapeshellarg($compSysDir.$compName).' 2>'.escapeshellarg($tempSysDir.$compName.'.txt'));
	if($queID){//add this compression job to the que instead of immediately compressing if requested
		file_put_contents($_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/que_'.$queID.'.txt',$compName.'||'.$convertCMD."\n",FILE_APPEND); 
	}else{ //otherwise process immediately
		#error_log("%s > %s 2>&1 & echo $! >> %s".','.$convertCMD.','.escapeshellarg($tempSysDir.$compName.'_.txt').','.escapeshellarg($tempSysDir.$compName.'_.pid.txt'));
		exec(sprintf("%s > %s 2>&1 & echo $! >> %s",$convertCMD,escapeshellarg($tempSysDir.$compName.'_.txt'),escapeshellarg($tempSysDir.$compName.'_.pid.txt')));
		#exec($convertCMD.' >> '.escapeshellarg($tempSysDir.$compName.'_.txt'));
	}
	//if compression has been initiated, return the relative path to the converted file for DB storage
	if($returnArray){array_unshift($retArray,$compRelDir.$compName,$isHD,$imgResize[0],$imgResize[1]);}
	return $returnArray?$retArray:$compRelDir.$compName;
}

function mediaQueStart($queID){
	$tempSysDir=$_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/";
	$queCMD=accessData('php').' '.$_SERVER['DOCUMENT_ROOT'].'/_libs/media_process.php que_'.$queID.' '.$_SERVER['DOCUMENT_ROOT'];
	exec(sprintf("%s > %s 2>&1 & echo $! >> %s",$queCMD,escapeshellarg($tempSysDir.'que_'.$queID.'_.txt'),escapeshellarg($tempSysDir.'que_'.$queID.'_.pid.txt')));
}

//update the admin log
function updateAdminLog($table="",$recID=0,$recTitle="",$action="",$recAlts=""){
	if(accessData('adminLogUpdate')){
		$admUID=escapeString(encryptData(accessData('encstr'),($_SESSION['userID']?$_SESSION['userID']:$_SESSION['userProfile']['userID']),1));
		$admName=escapeString($_SESSION['userName']?$_SESSION['userName']:$_SESSION['userProfile']['userName']);
		$tableTitle=escapeString($_SESSION['sitePanels'][$table]['ptl']??($_SESSION['sitePanels'][$table]['plr']??$table));
		//only log details if requested - skipping this will keep the log data table smaller 
		if(accessData('adminLogSkipDetails')){$recAlts="";}
		$admVals="('0','".time()."','".escapeString($table)."','".$tableTitle."','".escapeString($recTitle)."','".escapeString($recAlts)."','".
		intval($recID)."','".escapeString($action)."','".$admName."','".$admUID."','".@$_SERVER['REMOTE_ADDR']."')";
		$admRes=processDB('query',"INSERT INTO `_admin_log` (`id`,`time`,`table`,`tableTitle`,`rowTitle`,`rowAlts`,`rowID`,`action`,`userName`,`userID`,`userIP`) VALUES".$admVals);
	}
}				

//functions to add or remove leading or trailing zeros
function removeLeadingZeros(&$val,$key){$val=ltrim($val,"0");}
function addLeadingZeros(&$val,$key,$slotSize=2){$val=str_pad($val,$slotSize,"0",STR_PAD_LEFT);}
function removeTrailingZeros($val,$slotSize=2){$slotZeros=str_pad("",$slotSize,"0"); while(substr($val,-$slotSize)==$slotZeros){$val=substr($val,0,-$slotSize);} return $val;}
function addTrailingZeros($val,$depth,$slotSize=2){$slotZeros=str_pad("",$slotSize,"0"); if(is_array($val)){while(count($val)<$depth){$val[]=$slotZeros;}}else{$val=str_pad($val,($depth*$slotSize),"0");} return $val;}
//function to process page or item order position information
function processOrderPos($orderStr,$dir,$returnArray=0,$forceNavDepth=0,$slotSize=2){
	//if orderStr=="STAND ALONE", simply return the string
	if($orderStr=="STAND ALONE"){return $returnArray?array($orderStr):$orderStr;}
	//returnArray==1 is for returning the unprocessed array, and returnArray==2 returns the processed array, no returnArray returns the processed and imploded string
	switch($dir){
		case 'decode': 
			//remove any trailing double zeros & create array
			$orderArr=str_split(removeTrailingZeros($orderStr,$slotSize),$slotSize); 
			if($returnArray==1){
				return $orderArr;
			}else{
				array_walk($orderArr,'removeLeadingZeros'); 
				//return array or imploded string
				return $returnArray==2?$orderArr:implode('.',$orderArr);
			} 
		break;
		case 'encode': 
			//create array
			$orderArr=explode('.',$orderStr); 
			if($returnArray==1){
				return $orderArr;
			}else{
				array_walk($orderArr,'addLeadingZeros',$slotSize); 
				#error_log($orderArr[0].', '.implode('',$orderArr));
				//attach trailing zeros if required
				if($forceNavDepth==1){$orderArr=addTrailingZeros($orderArr,accessData('structure','navDepth'),$slotSize);}
				//return array or imploded string
				return $returnArray==2?$orderArr:implode('',$orderArr);
			} 
		break;
	}
}

//check for any record posts whose publish date has passed, are set to approved, and have not yet been emailed IF there are email subscribers available
function sendToSubscribers($table,$id=0,$returnHTML=0,$altRecipients="",$onsiteDisp=0,$defStyles=1,$ckApproved=0){
   if(table_exists($table) && ($returnHTML>0 || (table_exists('_usracts') && !@$_SESSION['sitePanels'][$table]['threadOps']['noEmail']))){ #only send posts from within the past week
		//if a record ID was provided, send the email regardless of other variables
      $altDbOpen=accessData('altTableDbCheck','connect',$table); //check for an alternate DB connection for the current table
		if($id){
			@$sRes=processDB('query',"SELECT * FROM `".$table."` WHERE `id`='".$id."'".($ckApproved==1?" AND `approved`='1'":""));
		}else{
         $ckStart=customVarSetup('postMaxAgeForEmail');
			@$sRes=processDB('query',"SELECT * FROM `".$table."` WHERE `date`<='".time()."' AND `date`>'".(time()-(86400*(!empty($ckStart)?$ckStart:7)))."' AND `approved`='1' AND `emailSkip`!='1' AND (`emailSent`='0' OR `emailSent`='')");
		}
      if($altDbOpen){connectDB();$altDbOpen=0;} //close altDB connection
		while(@$sRow=processDB('assoc',$sRes)){
			if(!@$sRow['tmpPg']){ #make sure this isnt a temp page
				
				//check to see if this is alternate table and ID reference based content, meaning it may hold records for other tables and IDs, and subscriptions will be based on those tables & IDs - THIS IS FOR TLI JOURNALS SYSTEM
				if($sRow['ref_table'] && $sRow['ref_id']){
					@$rRow=processDB('queryAssoc',("SELECT * FROM `".$sRow['ref_table']."` WHERE `id`='".$sRow['ref_id']."' LIMIT 1"));
					if(!@$rRow){return;}//exit the function if no reference record was found
					$subscriberLookup="(`".$table."` LIKE '%|".$sRow['ref_table'].'.'.$sRow['ref_id']."' OR `".$table."` LIKE '%|".$sRow['ref_table'].'.'.$sRow['ref_id']."~%')";
					$pgLink=prepActionLink($sRow['ref_id'],$rRow['action'],"hrefAbs",(@$rRow['title']?$rRow['title']:$rRow['name'])).'?p='.$sRow['id'];
					$unsubLink=$table.'.'.$sRow['ref_table'].'.'.$sRow['ref_id'];
					$recName='post';
					#$emSubject=(@$rRow['title']?$rRow['title']:$rRow['name']).' : '.convertFromHTML($sRow['title']);
					$emSubject=(@$rRow['title']?$rRow['title']:$rRow['name']).' : '.$sRow['title'];
				}else{ //setup details for a standard blog type email
					$subscriberLookup="`".$table."`='1'";
					$pgLink=prepActionLink($sRow['id'],$sRow['action'],"hrefAbs",$sRow['title']);
					$unsubLink=$table;
					$recName=strtolower($_SESSION['sitePanels'][$table]['sgl']);
					#$emSubject=/*$_SERVER['HTTP_HOST'].' : '.*/convertFromHTML($sRow['title'], ENT_COMPAT, 'UTF-8');
					$emSubject=/*$_SERVER['HTTP_HOST'].' : '.*/$sRow['title'];
				}
				
				//build content
				$emContent="";
				//dont include site link and unsubscribe if just setting up HTML OR if we'll be using a newsletter email template  - which should already contain page and unsubscribe links
				if((!$returnHTML || $returnHTML==3) && (!accessData('newsletterTemplate') || !accessData('newsletterTemplateGlobal'))){ 
					$emContent.='<a class="email_util_view_online" '.($defStyles?'style="font-size:11px;line-height:normal;text-decoration:none;white-space:nowrap;"':'').' href="'.$pgLink.'">Click here to view this '.$recName.' online</a>';
					$emContent.=' &nbsp;<span class="email_util_view_unsub_pipe" '.($defStyles?'style="color:#bbb;font-size:12px;"':'').'>|</span>&nbsp; ';
					$emContent.='<a class="email_util_unsubscribe" '.($defStyles?'style="font-size:11px;line-height:normal;text-decoration:none;white-space:nowrap;"':'').' href="'.siteHostURL().'?unsubscribe=1&opt='.$unsubLink.'"
					>Click here to unsubscribe</a><hr class="email_util_hr" '.($defStyles?'style="border:none;border-top:1px solid #d7d7d7;width:100%;height:1px;margin:5px 0px 0px 0px;padding:0px;background:none;"':'').' /><!--END AUTO HEADER-->'."\n";
				}
				//add the title, author and date to the content *** NOTE THAT we run the title through the fixOddChars function to convert any funky or UTF-* characters into HTML entities ***
				#$emContent.='<h2 style="margin:10px 0px 10px 0px;font-size:24px;line-height:28px;"><a href="'.$pgLink.'" style="text-decoration:none;line-height:normal;">'.fixOddChars($sRow['title'],0).
				#'</a><br /><span style="font-size:18px;line-height:28px;">';
				//NOTE - these email_ classes should be set in the _content.css file
				$emContent.='<div class="email_header_div"><h2 class="email_headline" '.($defStyles?'style="margin:10px 0px 10px 0px;font-size:24px;line-height:28px;"':'').'>'.
				'<a href="'.$pgLink.'" class="email_headline_link" style="text-decoration:none;line-height:normal;">'.fixOddChars($sRow['title'],0).'</a>';
				if($sRow['author']||$sRow['date']){
					$emContent.='<br class="email_author_date_br" /><span class="email_author_date"'.($defStyles?' style="font-size:18px;line-height:28px;"':'').'>';
					if($sRow['author']){$emContent.=$sRow['author'];}
					if($sRow['author']&&$sRow['date']){$emContent.=' &nbsp;&nbsp; &bull; &nbsp;&nbsp; ';}
					if($sRow['date']){$emContent.=date("M. j, Y",$sRow['date']);}
					$emContent.="</span>";
				}
				$emContent.='</h2><hr class="email_hr" /></div>'."\n";
				
				//if a freestanding image is available, put the image inside the content if the content begins with a parapgraph, otherwise place it before the content
				if(/*!$skipImageSetup && */(@$sRow['myimg_1'] || @$sRow['libimg_1'])){ 
					$emImgW=$_SESSION['mediaDef']['email']['maxW']?$_SESSION['mediaDef']['email']['maxW']:$_SESSION['mediaDef']['screen']['maxW'];
					$emImgH=$_SESSION['mediaDef']['email']['maxH']?$_SESSION['mediaDef']['email']['maxH']:$_SESSION['mediaDef']['screen']['maxH'];
					$emImgCropW=$_SESSION['mediaDef']['email']['cropW']??0;
					$emImgCropH=$_SESSION['mediaDef']['email']['cropH']??0;
					$emEnlarge=$_SESSION['mediaDef']['email']['enlargeOK']??0;
					$imgHTML='<img src="'.
					imageOutput(array('outputFolder'=>'email','src'=>$sRow['myimg_1']?$sRow['myimg_1']:$sRow['libimg_1'],'maxW'=>$emImgW,'maxH'=>$emImgH,'format'=>'jpg','output'=>"returnBase64",'noEnlarge'=>$emEnlarge?0:1,'forceSize'=>0,'cropToH'=>$emImgCropH,'cropToW'=>$emImgCropW,'noWebp'=>1)).
					'" style="margin-bottom:10px;max-width:100%;height:auto;" class="email_header_image" />';
					#$sRow['actionContent']=(strpos($sRow['actionContent'],'<p>')===0?substr_replace($sRow['actionContent'],$imgHTML,3,0):$imgHTML.$sRow['actionContent']);
					$emContent.=$imgHTML;
				}
				
				//now add the record content, and prep all the content as an email page
				$emContent.=$sRow['actionContent']?$sRow['actionContent']:$sRow['content'];

            //dont include footer if just setting up HTML OR if we'll be using a newsletter email template  - which should already contain page and unsubscribe links
				if((!$returnHTML || $returnHTML==3) && (!accessData('newsletterTemplate') || !accessData('newsletterTemplateGlobal'))){ 
					$emContent.='<div class="email_footer"'.($defStyles?' style="border-top:1px solid #d7d7d7;width:100%;height:1px;margin:10px 0px 0px 0px;padding:13px 0 0 0;font-size:12px;"':'').'>'.
               $_SESSION['masterPrefs']['orgTitle'].' &nbsp;/&nbsp; '.clientData("mailTo_def").
               ($_SESSION['masterPrefs']['orgAddress']?'<br />'.nl2br($_SESSION['masterPrefs']['orgAddress']):'').($_SESSION['masterPrefs']['orgPhone']?'<br />'.$_SESSION['masterPrefs']['orgPhone']:'').'</div>';
				}
				
				//return the generated HTML here if requested as basic email prepped content (this assumes we are only lookng up a single record)
				if($returnHTML==1){return array($emSubject,prepEmailContent($emContent,$onsiteDisp));}
				
				//create complete enclosing page HTML
				$emContent=prepEmailPage($emContent,0,0,"",$sRow['title'],$pgLink,$unsubLink);
				
				//return the generated HTML here if requested as full email prepped page (this assumes we are only lookng up a single record)
				if($returnHTML==2||$returnHTML==3){return array($emSubject,$emContent);}
					
				//build the recipients list
				if($altRecipients){
					$emailList=$altRecipients;
				}else{
					$emailList=array();
					//if the current site has accounts for more than just subscriptions, and those accounts require approval, SKIP the approved check, assuming this has to do only with account access, not subscriptions
					@$eRes=processDB('query',"SELECT `eAdd` FROM `_usracts` WHERE ".$subscriberLookup." AND `eAdd`!=''".(!accessData('accountsSubscriptionsOnly') && accessData('accountApprovalReq')?"":" AND `approved`='1'"));
					while(@$eRow=processDB('assoc',$eRes)){
						//decrypt the current email address and add it to the list
						$eAdd=decryptData(accessData('encstr'),$eRow["eAdd"]);
						if(!in_array($eAdd,$emailList)){$emailList[]=$eAdd;}
					}
					$emailList=implode(",",$emailList);
					
					//include admin specified CC recipients if any
					if($_SESSION['masterPrefs']['postAutoCC']){
						$adminRecips=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['postAutoCC']);
						$adminRecips=implode(',',explode("\n",str_replace(",","\n",$adminRecips)));
						$emailList.=','.$adminRecips;
					}
				}
					
				//build and send the email
				#$GLOBALS['Subject']=$_SERVER['HTTP_HOST'].' : New '.$recName.($sRow['author']?' by '.$sRow['author']:'');
				$GLOBALS['Subject']=$emSubject;
				$GLOBALS['Sender']=clientData("mailFrom_".$table); #if(!$GLOBALS['Sender']){$GLOBALS['Sender']=$clientData("mailFrom_def");}
				$GLOBALS['SenderName']=""; //may populate this based on the current mail type in the future
				$GLOBALS['Recipient']=$emailList;
				$GLOBALS['htmlMsg']=$emContent;
				//prep text-only version - NOTE this should match the HTML content as closely as possible to avoid a Spam Assassin red flag
				#$GLOBALS['Message']="A new ".$recName.' titled "'.convertFromHTML($sRow['title']).'" is available here: '.prepActionLink($sRow['id'],$sRow['action'],"hrefAbs",$sRow['title']);
				$GLOBALS['Message']=html2PlainText($emContent);
				$GLOBALS['Message'].="\n\n\n".'Follow this link to unsubscribe from these updates: '.siteHostURL().'?unsubscribe=1&opt='.$unsubLink."\n";
				//now attempt to deliver the message
				$mRes=sendEmail('generalForm',1);
				//update the table to show that this record has been emailed
				@$sRes2=processDB('query',"UPDATE `".$table."` SET `emailSent`='".time()."' WHERE `id`='".$sRow['id']."' LIMIT 1");
			}
		}
	}
}

//convert an html message to plain text - same function in msend2.php as htmlMsg2PlainText()
function html2PlainText($msg,$utf8=0){#error_log($msg);
	if(strpos($msg,'<!--END TEXTONLY-->')!==false){$msg=explode('<!--END TEXTONLY-->',$msg,2);$msg=$msg[0];}
	if(strpos($msg,'<!--START TEXTONLY-->')!==false){$msg=explode('<!--START TEXTONLY-->',$msg,2);$msg=$msg[1];}
	if(strpos($msg,'<!--END AUTO HEADER-->')!==false){$msg=explode('<!--END AUTO HEADER-->',$msg,2);$msg=$msg[1];}
	$msg=convertFromHTML($msg,($utf8?'UTF-8':'ISO-8859-1'),1,1);	//using UTF=8 made ugly characters in MLservices.com form builder email conversion
	//remove any possible message header and footer links - these get spam scored since they are not actually links
	if(strpos($msg,'see this email? Click here to view online.')!==false){$msg=explode('see this email? Click here to view online.',$msg,2); $msg=trim($msg[1]);}
	if(strpos($msg,'Click here to unsubscribe')!==false){$msg=explode('Click here to unsubscribe',$msg,2); $msg=trim($msg[0]);}
	//this is imperfect, but remove any language referring to a hotlink since plain text does not have hotlinks and this may look spammy
	if(strpos($msg,'Click here')!==false){$msg=str_replace('Click here','Visit the site',$msg);}
	if(strpos($msg,'click here')!==false){$msg=str_replace('click here','visit the site',$msg);}
	return $msg;
}

function prepEmailPage($content,$isNewsletter=0,$onsiteDisp=0,$pgTemplate="",$pgTitle="",$pgLink="",$unsubLink="",$recID=0,$utf8=0,$responsiveHeader=0){
	$nlTemplate=""; $nlTemplateHasBodyTag=0; //reset newletter template variables
	//if a newsletter template is available and is meant to be used, retrieve it here for use below
	if($pgTemplate || (accessData('newsletterTemplate') && accessData('newsletterTemplateGlobal'))){
		/*if($pgTemplate=='database' || accessData('newsletterTemplate')=='database'){
			@$nlTemplate=processDB('queryAssoc',("SELECT * FROM `_text_blocks` WHERE `group`='enewsletters` AND `title`='Email Template' LIMIT 1"));
		}else*/
		if($pgTemplate && file_exists($_SERVER['DOCUMENT_ROOT'].$pgTemplate)){
			@$nlTemplate=file_get_contents($_SERVER['DOCUMENT_ROOT'].$pgTemplate);
		}elseif(file_exists($_SERVER['DOCUMENT_ROOT'].accessData('newsletterTemplate'))){
			@$nlTemplate=file_get_contents($_SERVER['DOCUMENT_ROOT'].accessData('newsletterTemplate'));
		}
	}
	//remove <head> HTML from the template file if it exists
	if($nlTemplate && strpos($nlTemplate,'</head>')!==false){
		$nlTemplateHasBodyTag=1;
		$nlTemplate=explode('</head>',$nlTemplate,2); $nlTemplate=explode('</html>',$nlTemplate[1],2); $nlTemplate=$nlTemplate[0];
	}
	/*if($nlTemplate){$nlTemplate=eval(" ?>".$nlTemplate."<?php ");}*/
	$pWidth=accessData('HTMLnewsletterEditorW')?accessData('HTMLnewsletterEditorW'):accessData('HTMLeditorW');
	#$doc='<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
   #<html class="email_html" xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
	$doc='<!DOCTYPE HTML>
	<html class="email_html" lang="en">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset='.($utf8?'UTF-8':'iso-8859-1').'" />
		'.($onsiteDisp&&$pgTitle?'<title>'.$_SESSION['masterPrefs']['siteTitle'].' - '.$pgTitle.'</title>':'').
		'<link href="/_css/standard.css" rel="stylesheet" type="text/css" />
		<link href="'.($nlTemplate&&accessData('HTMLnewsletterCSS')?accessData('HTMLnewsletterCSS'):accessData('HTMLcontentCSS')).'" rel="stylesheet" type="text/css" />'.
		(!$nlTemplate&&accessData('HTMLnewsletterCSS')&&accessData('HTMLnewsletterCSSGlobal')?'<link href="'.accessData('HTMLnewsletterCSS').'" rel="stylesheet" type="text/css" />':'');
		if($onsiteDisp&&$isNewsletter){ //add some javascript for onsite newsletter page display - mainly for the forward to a friend overlay functionality
			$doc.='<script type="text/javascript" src="/_js/jquery/jquery-1.7.1.min.js"></script>
			<script type="text/javascript" src="/_js/shared.js"></script>
			<script type="text/javascript" src="/_js/jquery/shadowbox/jquery.shadowbox.js"></script>
			<script type="text/javascript">
				Shadowbox.loadSkin("conceptblack","/_js/jquery/shadowbox");
				window.onload=function(){
					Shadowbox.init({
						displayCounter:true,
						animSequence:"sync",
						resizeDuration:.35,
						fadeDuration:.35,
						initialHeight:200,
						initialWidth:300,
						overlayColor:"#000000",
						overlayOpacity:0.75
					});
					//ONLOAD-ADDITIONS//
				}
			</script>';
		} $doc.='
	</head>';
	if($nlTemplate){ //if using the newsletter template, setup content, return link & unsubscribe link - check for a couple different content replacement tag types
		$pgLinkStr=$onsiteDisp?'<a id="enews-pglink" class="enews-include-link" href="/">Click here for website homepage</a>':($pgLink?'Trouble seeing this email? &nbsp;<a id="enews-pglink" class="enews-include-link" href="'.$pgLink.'">Click here to view online</a>':'');
		$unsubLink='<a id="enews-unsublink" class="enews-include-link" href="'.siteHostURL().(!$onsiteDisp&&$unsubLink?'?unsubscribe=1&opt='.$unsubLink:'').'">'.(!$onsiteDisp&&$unsubLink?'Click here to unsubscribe':'Go to Homepage').'</a>';
		$fwdLink=$isNewsletter&&$recID?'<a href="'.($onsiteDisp?'javascript:enewsForward('.$recID.');':'/enewsletters/?'.urlencode(base64_encode($recID.'|pv|fwd'))).'" class="enews-include-link">Forward to a friend</a>':'';
		//add markers for automatic text only conversion
		$nlTemplate=str_replace('<!--START CONTENT-->','<!--START TEXTONLY--><!--START CONTENT-->',$nlTemplate);
		$nlTemplate=str_replace('<!--END CONTENT-->','<!--END CONTENT--><!--END TEXTONLY-->',$nlTemplate);
		//replace markers with content
		$rpStrings=array('CONTENT'=>$content,'PAGELINK'=>$pgLinkStr,'UNSUBLINK'=>$unsubLink,'FORWARDLINK'=>$fwdLink,'COPYRIGHT'=>date('Y',time()));
		foreach($rpStrings as $strCk =>$rpStr){
			if(strpos($nlTemplate,'<!--START '.$strCk.'-->')!==false){
				$nlTemplate=explode('<!--START '.$strCk.'-->',$nlTemplate);
				$nlTemplate[1]=explode('<!--END '.$strCk.'-->',$nlTemplate[1]);
				$nlTemplate=$nlTemplate[0].$rpStr.$nlTemplate[1][1];
			}else{
				$nlTemplate=str_replace('##'.$strCk.'##',$rpStr,$nlTemplate);
			}
		}
		$doc.=(!$nlTemplateHasBodyTag?'<body style="margin:0px;padding:0px;"':'').$nlTemplate.(!$nlTemplateHasBodyTag?'</body>':'');
	}else{ //if not using the newsletter template, setup a generic email table layout
		$doc.='
		<body class="email_body" style="margin:0px;padding:0px;">
			<table border="0" cellspacing="0" cellpadding="0" width="100%">
				<tr><td align="center" valign="top" width="100%">
					<table border="0" cellpadding="5" cellspacing="0" style="width:100%;max-width:'.$pWidth.'px;">
						<tr><td align="left" style="width:100%;max-width:'.$pWidth.'px;padding-bottom:30px;"> '.$content.'</td></tr>
					</table>
				</td></tr>
			</table>
		</body>';
	}
	$doc.='
	</html>';
	//prep the content for email delivery here unless instructed otherwise
	if(!$onsiteDisp){$doc=prepEmailContent($doc,0,$utf8,$responsiveHeader);}
	return $doc;
}

function prepEmailContent($content,$onsiteDisp=0,$utf8=0,$responsiveHeader=0){
	$rootBlock=accessData('HTMLeditorRootBlock'); //setup variable to let us know if the content has a root block tag specified (all iFrames and objects will already be enclosed in this block if specified)
	$urlPfx=siteHostURL();
	//convert all relative image URLs to absolute URLs
	$content=str_replace('url(/','url('.$urlPfx.'/',$content);
	$content=str_replace("url('/","url('".$urlPfx.'/',$content);
	$content=str_replace('src="/','src="'.$urlPfx.'/',$content);
	$content=str_replace('href="/','href="'.$urlPfx.'/',$content);
	//convert all relative javascript links to absolute links
	$content=str_replace(".location='/",".location='".$urlPfx.'/',$content);
	$content=str_replace(".href='/",".href='".$urlPfx.'/',$content);
	
	//convert any regular overlay links to site links - javascript:top.openOverlay('swf','Any YouTube Video','https://www.youtube.com/v/T4Igb5Yors4&amp;hl=en_US&amp;fs=1',475,380,'');
	$content=explode("javascript:top.openOverlay('",$content);
	for($i=1;$i<count($content);$i++){
		$subC=explode(");",$content[$i],2);
		$subURL=explode("'",$subC[0]);
		$subURL=$subURL[4];
		//make link non-relative if needed
		if(strpos($subURL,'/')===0){$subURL=siteHostURL().$subURL;}
		//if this is a youtube or vimeo overlay embed link, convert to a normal site link
		if(strpos($subURL,'youtube.com/embed')!==false){
			$subURL=explode('embed/',$subURL);
			$subURL="https://www.youtube.com/watch?v=".$subURL[1];
		}elseif(strpos($subURL,'vimeo.com')!==false){
			$subURL=explode('vimeo.com/video/',$subURL);
			$subURL="https://vimeo.com/".$subURL[1];
		}
		$content[$i]=$subURL.$subC[1];
	}
	$content=implode("",$content);
	
	//convert any gallery links to site links - "javascript:top.lg(3,'_gallery_uploads');"
	$content=explode("javascript:top.lg(",$content);
	for($i=1;$i<count($content);$i++){
		$subC=explode(");",$content[$i],2);
		$galLnks=explode(",",$subC[0]);
		$gEleID=$galLnks[0];
		$galTbl=substr($galLnks[1],1,-1);
		//now place the updated code back into the content array
		$content[$i]=prepActionLink($gEleID,'gallery|'.$gEleID.'|'.$galTbl,'hrefAbs').$subC[1];
	}
	$content=implode("",$content);
	
	//convert any video overlay links to site links
	$content=explode("javascript:top.mp('",$content);
	for($i=1;$i<count($content);$i++){
		$subC=explode(");",$content[$i],2);
		$fileNm=explode("'",$subC[0]);
		//decrypt the filepath if needed
		if(strpos($fileNm[0],'enc|')===0){$fileNm[0]=decryptData(accessData('encstr'),str_replace('enc|','',$fileNm[0]));}
		//now find the referenced video clips row ID
		@$mRes=processDB('query',"SELECT `id` FROM `_media_uploads` WHERE `libfile_1`='/_uploads/_media_uploads/".$fileNm[0]."' LIMIT 1");
		//if no row was returned, assume this is a video not present in the media uploads database, and just use its path
		if(@processDB('rowCt',$mRes)>0){
			@$mRow=processDB('assoc',$mRes); $mID=$mRow['id']; $mAction='media|'.$mRow['id'].'|_media_uploads';
		}else{
			$mID=$fileNm[0]; $mAction='media|'.$fileNm[0];
		}
		//now place the updated code back into the content array
		$content[$i]=prepActionLink($mID,$mAction,'hrefAbs').$subC[1];
	}
	$content=implode("",$content);	
	
	//convert any store item overlay links to site links - "javascript:showPopDiv('st',47);"
	$content=explode("javascript:showPopDiv('st',",$content);
	for($i=1;$i<count($content);$i++){
		$subC=explode(");",$content[$i],2);
		//now place the updated code back into the content array
		$content[$i]=prepActionLink($subC[0],'html|_estore_items','estoreItemAbs').$subC[1];
	}
	$content=implode("",$content);
	
	//next, convert any youtube or vimeo iframe links
	$content=explode('<iframe',$content);
	for($i=1;$i<count($content);$i++){
		//process here onsite media iframes
		if(strpos($content[$i],'/_libs/media_embed.php')!==false){
			$subC=explode("/_libs/media_embed.php",$content[$i],2);
			if(count($subC)>1){
				//now extract the video file path (it will be subC2[0])
				$subC2=explode('|',$subC[1],2);
				$fPath=$subC2[0];
				//now place the updated code back into the content array - BUT FIRST REMOVE THE REST OF THE DEAD OBJECT & EMBED CODE
				$nSubC=explode("</iframe>",$content[$i],2);
				$mID=intval(base64_decode($fPath."="));
				$content[$i]=($rootBlock?'':'<p>').'<a href="'.siteHostURL().'/?'.urlencode(base64_encode('m|'.$mID)).'">Open Video</a>'.($rootBlock?'':'</p>').$nSubC[1];
			}
		//process here for youtube iframes
		}elseif(strpos($content[$i],'youtube.com/embed/')!==false){
			$subC=explode("youtube.com/embed/",$content[$i],2);
			if(count($subC)>1){
				//now extract the video file path (it will be subC2[0])
				$subC2=explode('"',$subC[1],2);
				$fPath=$subC2[0];
				//now place the updated code back into the content array - BUT FIRST REMOVE THE REST OF THE DEAD OBJECT & EMBED CODE
				$nSubC=explode("</iframe>",$content[$i],2);
				$content[$i]=($rootBlock?'':'<p>').'<a href="https://www.youtube.com/watch?v='.$fPath.'">Open YouTube Video</a>'.($rootBlock?'':'</p>').$nSubC[1];
			}
		//process here for vimeo iframes
		}elseif(strpos($content[$i],'vimeo.com/video/')!==false){
			$subC=explode("vimeo.com/video/",$content[$i],2);
			if(count($subC)>1){
				//now extract the video file path (it will be subC2[0])
				$subC2=explode('"',$subC[1],2);
				$fPath=$subC2[0];
				//now place the updated code back into the content array - BUT FIRST REMOVE THE REST OF THE DEAD OBJECT & EMBED CODE
				$nSubC=explode("</iframe>",$content[$i],2);
				$content[$i]=($rootBlock?'':'<p>').'<a href="https://vimeo.com/'.$fPath.'">Open Vimeo Video</a>'.($rootBlock?'':'</p>').$nSubC[1];
			}
		//if no match was found, simply remove the iframe
		}else{
			$nSubC=explode("</iframe>",$content[$i],2);
			$content[$i]=$nSubC[1];
		}	
	}
	//implode the content array back into a string
	$content=implode("",$content);
	
	//next, convert any on-site video embeds to site links - SWF OPTIONS HAVE BEEN REMOVED
	$content=explode('<object',$content);
	for($i=1;$i<count($content);$i++){
		//process youtube embeds
		if(strpos($content[$i],'youtube.com/v/')!==false){
			$subC=explode("youtube.com/v/",$content[$i],2);
			if(count($subC)>1){
				//now extract the video file path (it will be subC2[0])
				$subC2=explode('"',$subC[1],2);
				$fPath=$subC2[0];
				//now place the updated code back into the content array - BUT FIRST REMOVE THE REST OF THE DEAD OBJECT & EMBED CODE
				$nSubC=explode("</object>",$content[$i],2);
				$content[$i]=($rootBlock?'':'<p>').'<a href="https://www.youtube.com/watch?v='.$fPath.'">Open YouTube Video</a>'.($rootBlock?'':'</p>').$nSubC[1];
			}
		//if no match was found, simply remove the object
		}else{
			$nSubC=explode("</object>",$content[$i],2);
			$content[$i]=$nSubC[1];
		}
	}
	//implode the content array back into a string
	$content=implode("",$content);

   //next, replace flex-gallery div sets with a TABLE - 11/6/24
	$content=explode('<div class="flex-gallery ',$content);
	for($i=1;$i<count($content);$i++){
		$c2=explode("</div>\r\n</div>",$content[$i],2);
      if(count($c2)>1){
         $c3=explode(">",$c2[0],2);
         $c4='<table style="width:100%;"><tr>'.str_replace('<div>','<td>',str_replace('</div>','</td>',str_replace('<img style="','<img style="width:100%;height:auto;',$c3[1]))).'</td></tr></table>';
         $content[$i]=$c4.$c2[1];
      }
   }
	//implode the content array back into a string
	$content=implode("",$content);
	
	//now, if this content is NOT being displayed onsite, and is destined for email delivery, also make ALL STYLES happen inline AND REMOVE the <head> section completely
	if(!$onsiteDisp){
		//check for any <link> stylesheets and move their contents into a single <style> container - should be formatted: <link href="/_css/standard.css" rel="stylesheet" type="text/css" />
		if(strpos($content,'</head>')!==false && strpos($content,'<link href="')!==false){ #error_log('found link tags');
			$cssStyles="";
			$content1=explode('<link href="',$content);
			for($ii=1;$ii<count($content1);$ii++){ #error_log('looking for linked styles');
				$c1=explode('"',$content1[$ii],2); #error_log('c1[0]='.$c1[0]);
				if(count($c1)>1 && strpos($c1[1],' rel="stylesheet"')===0){ #error_log('found style link');
					$cssImport=file_get_contents($_SERVER['DOCUMENT_ROOT'].str_replace('http://'.$_SERVER['HTTP_HOST'],'',str_replace(siteHostURL(),'',$c1[0]))); //read in linked css file
					//split out and individually import any stylesheets being imported into the input CSS file
					$cssArray=explode('@import "',$cssImport);
					for($i=0;$i<count($cssArray);$i++){
						if(strpos($cssArray[$i],'@import')===0){
							$cssPath=explode('";',$cssArray[$i]);
							$cssStyles.=file_get_contents($_SERVER['DOCUMENT_ROOT'].$cssPath[0]);
						}else{
							$cssStyles.=$cssArray[$i];
						}
					}
				}
			}
			unset($content1);
			//if any styles were imported, add them to any existing style section, or the end of the head section
			if($cssStyles){
				if(strpos($content,'<style type="text/css">')!==false){
					$content=explode('<style type="text/css">',$content,2);
					$content=$content[0].'<style type="text/css">'.$cssStyles.$content[1];
				}else{
					$content=str_replace('</head>','<style type="text/css">'.$cssStyles.'</style></head>',$content);
				}
			}
		}
		//convert all style data to inline styles - this ASSUMES ONLY ONE <style> section
		if(strpos($content,'<style')!==false){
			//remove the style data completely from the content
			$content1=explode('<style',$content,2);
			$content2=explode('</style>',$content1[1],2);
			$content=$content1[0].$content2[1];
			//NOW - work with the style data - first remove all commented out items
			#$styleData1=str_replace((strpos($content2[0],'type="text/css">')!==false?'type="text/css">':'>'),'',$content2[0]);
			$styleData1=explode('>',$content2[0],2); $styleData1=$styleData1[1];
			$styleData1=explode("/*",$styleData1);
			$styleData=$styleData1[0];
			for($i=1;$i<count($styleData1);$i++){
				$styleData2=explode("*/",$styleData1[$i]);
				$styleData.=$styleData2[1];
			}
			//next remove all line breaks
			$styleData=str_replace("\t","",str_replace("\r","",str_replace("\n","",$styleData)));
			#$styleData=preg_replace('/(?:(?:\r\n|\r|\n)\s*){2}/s','',$styleData);
			
			//remove any @media classes
			$styleData1=explode("@",$styleData);
			for($i=1;$i<count($styleData1);$i++){
				$styleData2=explode("}}",$styleData1[$i],2);
				$styleData1[$i]=count($styleData2)==1?$styleData2[0]:$styleData2[1];
			}
			$styleData=implode("",$styleData1);
			
			#$styleData=preg_replace('/\s*/m','',$styleData);
			$styleData1=explode("}",$styleData); $styleData=array();
			for($i=0;$i<count($styleData1);$i++){
				//need to convert regular tag type classes (body, p, div), hash classes (#content) regular classes (.content) and sub classes (#content a) as well as multiple class definitions (body, p, div)
				//DO NOT remove any class=" "or id="" - there is no need, and these may be needed for multiple class definition situations
				$subStyle=explode("{",$styleData1[$i]);
				#$styles=preg_replace('/\s*/m','',$subStyle[1]);
				#while(strpos($subStyle[1],"  ")!==false){$subStyle[1]=str_replace("  "," ",$subStyle[1]);}
				$styles=$subStyle[1];
				$styles=str_replace('"',"'",$styles);
				$names=explode(",",$subStyle[0]);
				foreach($names as $name){
					$name=trim($name);
					//skip @media names and psuedo styles (:) since they have no inline equivalent
					if($name && strpos($name,'@')===false && strpos($name,':')===false && $styles){
						#$subName=explode(" ",$name);
						#$name=$subName[count($subName)-1];
						$styleData[$name].=$styles;
					}
				}
			}
			//now that all styles and names have been  condensed, find the appropriate elements to update
			$styleData=array_reverse($styleData,1);
			foreach($styleData as $name=>$styles){
				$content=createInlineCSS($name,$styles,$content);
			}
			//test style output 
			#foreach($styleData as $name=>$style){$styleStr.=$name.' = '.$style."\n\n";} return $content."\n\n\n\n".$styleStr;
		}	
		//next, remove the head section completely, then replace with a very small and generic head section
		if(strpos($content,'<head')!==false){
			$content1=explode('<head',$content,2);
			$content2=explode('</head>',$content1[1],2);
			$content=$content1[0].'<head><meta http-equiv="Content-Type" content="text/html; charset='.($utf8?'UTF-8':'iso-8859-1').'" />'.
			($responsiveHeader?'<meta name="viewport" content="width=device-width, initial-scale=1.0" />':'').'</head>'.$content2[1];
		}
	}
	//finally return the processed content
	return $content;
}

function createInlineCSS($name,$styles,$content){
	//recurse as needed to get at the root element for each css name, ie, if the original name is #table tfoot em - we need to recurse down any #table element until we get to the em element
	//we check for recursion by splitting the provided name on spaces
	$nm=explode(" ",$name);
	$curName=trim(array_shift($nm));
	$type=substr($curName,0,1);
	if($curName){ #if($curName=='br'){error_log($curName);}
		//explode the current content based on style type
		switch($type){
			case '.': $subCont=explode('class="'.substr($curName,1).'"',$content); break;
			case '#': $subCont=explode('id="'.substr($curName,1).'"',$content); break;
			default: $subCont=explode('<'.$curName,$content); break;
		}
		//continue if there is at least 2 entries in the array - meaning there is at least one element matching the current style
		if(count($subCont)>1){
			//if there are sub elements to the current style name, then the styles should really be applied to a subset of elements within the current element, so process that here
			if(count($nm)>0 && trim($nm[0])!=""){
				for($i=1;$i<count($subCont);$i++){
					if($type=='.' || $type=='#'){
						$tagCk=explode('<',$subCont[$i-1]); $tagName=explode(' ',$tagCk[count($tagCk)-1]); $tagName=$tagName[0];
					}else{
						$tagName=$curName;
					}
					$subCont2=explode('</'.$tagName.'>',$subCont[$i],2);
					$subCont2[0]=createInlineCSS(implode(" ",$nm),$styles,$subCont2[0]);
					$subCont[$i]=count($subCont2)==1?$subCont2[0]:implode('</'.$tagName.'>',$subCont2);
				}
			//here we actually add or update the style within the current tag.  NOTE THAT WE ASSUME THE STYLE="" ATTRIBUTE WILL ALWAYS APPEAR AFTER THE ID OR CLASS ATTRIBUTE
			}else{
				for($i=1;$i<count($subCont);$i++){
					$subCont2=explode(">",$subCont[$i],2);
					if($curName=='b' && substr($subCont2[0],0,1)=='r'){/*error_log('br found, skip it');*/}
					else{
						if(substr($subCont2[0],-1,1)=='/'){$selfClosedTag=1;$subCont2[0]=substr($subCont2[0],0,-1);/*error_log($subCont2.' - '.$subCont2[0]);*/}
						if(strpos($subCont2[0],'style="')===false){$subCont2[0].=' style=""';}
						$subCont2[0]=str_replace('style="','style="'.$styles,$subCont2[0]);
						$subCont[$i]=$selfClosedTag?implode(" />",$subCont2):implode(">",$subCont2);
					}
				}
			}
		}
		//implode the sub content array back into content string
		switch($type){
			case '.': $content=implode('class="'.substr($curName,1).'"',$subCont); break;
			case '#': $content=implode('id="'.substr($curName,1).'"',$subCont); break;
			default: $content=implode('<'.$curName,$subCont); break;
		}
		
	}
	//return the modified content string
	return $content;
}

//create rss feed linkage html
function setupRssLinks($table,$route="",$mx=0,$title="",$orderBy="",$refTbl="",$refID="",$filters=""){
	//create a feed title if none was provided
	if(!$title){$title=($_SESSION['masterPrefs']['rssTitle']?$_SESSION['masterPrefs']['rssTitle']:$_SESSION['masterPrefs']['siteTitle']).' - '.ucfirst($table);}
	if(!$route){$$route=$table;}
	$feedLoc='/_libs/rss_feed.php?rt='.$route.'&tb='.$table.'&tl='.urlencode($title).($refTbl?"&rtb=".$refTbl:'').($refID?"&rid=".$refID:'').($mx?"&mx=".$mx:'').($orderBy?"&ob=".$orderBy:'').($filters?"&fl=".urlencode($filters):'');
	$rss=array(siteHostURL().$feedLoc);
	$rss[]='<link rel="alternate" type="application/rss+xml" title="'.$title.'" href="'.$rss[0].'">';
	//direct podcast linkage
	$rss[]=(isMobileDevice('',1)?'feed':'itpc').'://'.$_SERVER['HTTP_HOST'].$feedLoc;
	//xml output location
	$rss[]=siteHostURL().'/_uploads/rss/'.$table.'.xml';
	return $rss;
}

function dstAdjust($ckDST=0,$tStamp=0){
	//apply daylight savings time correction if needed
	if($tStamp!=0 && date("I",$tStamp)!=$ckDST){
		#error_log($eData['title'].', dst update, tStamp='.date("n/j/y g:ia",$tStamp));
		$tStamp+=$ckDST>date("I",$tStamp)?3600:-3600;
		#error_log('updated tStamp='.date("n/j/y g:ia",$tStamp));
	}
	return $tStamp;
}

function findFirstDayOfWeek($month=0,$year=0,$day="",$offset=1){ // supply the month, year, day and offset 
    $tStamp=mktime(0,0,0,$month,1,$year); // start with the first day of the month in question 
    $resCt=0; //set the number of results (for use with the offset argument) 
    while($resCt<$offset){ //while the number of results does not equal the offset we are looking for 
       if(date("l",$tStamp)==$day || date("w",$tStamp)==$day){$resCt++;/*error_log('day found, resCt='.$resCt.', tStamp='.$tStamp.' date='.date("n/j/y g:ia",$tStamp));*/} // if we have a day name match, increment the resCt value by 1
       if($resCt<$offset){// if resCt < correct offset, increment 1 day and continue the loop - adjusting for daylight savings time as needed
		   if(date("I",$tStamp)>date("I",$tStamp+86400)){$tStamp+=3600;}
		   if(date("I",$tStamp)<date("I",$tStamp+86400)){$tStamp-=3600;}
		   $tStamp+=86400;
	   } 
    } 
	//if the resulting tStamp is outside of the current month, then there was no matching weekday found in this month, so return zero, otherwise return the found tStamp
    return date("n",$tStamp)==$month?$tStamp:0; 
}

function sec2hms($sec,$padHours=false){
    $hms = "";
    // there are 3600 seconds in an hour, so if we divide total seconds by 3600 and throw away he remainder, we've got the number of hours
    $hours = intval(intval($sec) / 3600); 
 	// add to $hms, with a leading 0 if asked for
    $hms .= ($padHours)  ? str_pad($hours, 2, "0", STR_PAD_LEFT). ':' : $hours. ':';
 	// dividing the total seconds by 60 will give us The number of minutes, but we're interested in minutes past the hour: to get that, we need to divide by 60 again and keep the remainder
    $minutes = intval(($sec / 60) % 60); 
  	// then add to $hms (with a leading 0 if needed)
    $hms .= str_pad($minutes, 2, "0", STR_PAD_LEFT). ':';
    // seconds are simple - just divide the total Seconds by 60 and keep the remainder
    $seconds = intval($sec % 60); 
    // add to $hms, again with a leading 0 if needed
    $hms .= str_pad($seconds, 2, "0", STR_PAD_LEFT);
 	//return completed HMS string
    return $hms;
}

//prep date range string
function prepDateRangeString($startDate=0,$stopDate=0,$shortDate=0,$useTime=0,$useBR=0,$noYear=0,$dashSpace=0,$moDaysBR=0,$noHTML=0,$daySfx=0){ //5-18-23 $yearWrap added for BCO / 10-16-25 moDaysBR added TLC
   $yrBR=$useBR>1?1:0; //5-18-23 BCO
   $allBR=$useBR>2?1:0; //5-18-23 BCO 
   $br=$noHTML?"\n":"\\<\\b\\r\\> ";
   $nobr=$noHTML?" ":"\\&\\n\\b\\s\\p\\;"; //5-29-26 TLC
	if(!$startDate){return;} if(!$stopDate){$stopDate=$startDate;}#error_log('startDate: '.$startDate.', intval: '.intval($startDate));
	if(strval(intval($startDate))!=strval($startDate)){$startDate=strtotime($startDate);}
	if(strval(intval($stopDate))!=strval($stopDate)){$stopDate=strtotime($stopDate);}
	//if the start and stop date are the same day, or there is only one or the other, just display one date
	if(($startDate && !$stopDate) || (!$startDate && $stopDate) || (date("n/j/y",$startDate)==date("n/j/y",$stopDate))){
		return date(($shortDate?"M":"F").$nobr."j".($daySfx?"S":"").($noYear?'':($yrBR?$br:", ")."Y").($useTime?($useBR?$br:" ")."g:ia":""),$startDate);
	}elseif(!$startDate && $stopDate){
		return date(($shortDate?"M":"F").$nobr."j".($daySfx?"S":"").($noYear?'':($yrBR?$br:", ")."Y").($useTime?($useBR?$br:" ")."g:ia":""),$stopDate);
	//if the date is the same, and we're using time, but the time is different - display month, day and a timespan
	}elseif(date("z",$startDate)==date("z",$stopDate) && ($useTime && date("g:ia",$startDate)!=date("g:ia",$stopDate))){
		return date(($shortDate?"M":"F").$nobr."j".($daySfx?"S":"").($noYear?'':($yrBR?$br:", ")."Y"),$startDate).($useBR?'<br> ':' ').date("g:ia",$startDate).' - '.date("g:ia",$stopDate);
	//if the years change, OR we are using the time, and the day changes and is a later day then show a year and month on both dates
	}elseif(date("Y",$startDate)!=date("Y",$stopDate) || ($useTime && date("z",$startDate)!=date("z",$stopDate) && $startDate<$stopDate)){
		return date(($shortDate?"M":"F").$nobr."j".($daySfx?"S":"").(/*$noYear?'':*/($yrBR?$br:", ")."Y").($useTime?" g:ia":""),$startDate).' - '.($useBR?'<br> ':'').date(($shortDate?"M":"F").$nobr."j".($daySfx?"S":"").($yrBR?$br:", ")."Y".($useTime?" g:ia":""),$stopDate);
	//if the months change, show second month on second date - NOTE that we DONT need to calculate time here, that should have been caught above
	}elseif(date("F",$startDate)!=date("F",$stopDate)){
		#return date(($shortDate?"n/j":"F j"),$startDate).' - '.date(($shortDate?"n/j/y":"F j, Y"),$stopDate);
		return date(($shortDate?"M":"F").$nobr."j".($daySfx?"S":""),$startDate).' -'.($allBR?'<br> ':' ').date(($shortDate?"M":"F").$nobr."j".($daySfx?"S":"").($noYear?'':($yrBR?$br:", ")."Y"),$stopDate);
	//if both the start and stop months and years are the same, only print the day from both dates - NOTE that same date with different times should have been caught above
	}elseif(date("F Y",$startDate)==date("F Y",$stopDate)){
		return date(($shortDate?"M":"F").($allBR||$moDaysBR?$br:" ")."j".($daySfx?"S":""),$startDate).
      ($dashSpace?($moDaysBR?'<span style="white-space:nowrap;">':' '):'').'-'.($dashSpace?($moDaysBR?'</span>':' '):'').date("j".($daySfx?"S":""),$stopDate).($noYear?'':($yrBR?'<br> ':', ').date("Y",$stopDate));
	}
}

//prepare a string for use in a URL - removing all funky characters
function urlPrepString($str,$allowUppercase=0,$allowUnderscore=0,$allowPipe=0,$allowTrailingDashes=0,$allowPeriods=0){
	if(!$str){return;}
	$newStr=trim(html_entity_decode($str,ENT_COMPAT,'UTF-8'));
	if(!$allowUppercase){$newStr=strtolower($newStr);}
	if(!$allowUnderscore){$newStr=str_replace('_','-',$newStr);}
	if(!$allowPipe){$newStr=str_replace('|','-',$newStr);}
	if(!$allowPeriods){$newStr=str_replace('.','-',$newStr);}
	$newStr=preg_replace("/[^A-Za-z0-9\.|_-]/","",str_replace("@","-at-",str_replace(' ','-',str_replace('/','-',str_replace("\n"," ",str_replace("\r\n"," ",$newStr)))))); #http://us.php.net/manual/en/regexp.reference.delimiters.php
	
	#"/[^A-Za-z0-9\s\s+]/"
	while(strpos($newStr,'--')!==false){$newStr=str_replace('--','-',$newStr);}
	//remove any trailing dashes if requested
	if(!$allowTrailingDashes){while(substr($newStr,-1,1)=='-'){$newStr=substr($newStr,0,-1);}}
	//return converted string
	return $newStr;
	
}

//process the provided content string
function processContent($pgContent){
	global $onLoadJS;
	//encode all mailto: links to protect email addresses
	$encStrings=array('mailto');
	$pgContent=explode('href="mailto:',$pgContent);
	for($i=1;$i<count($pgContent);$i++){
		$chunk=explode('"',$pgContent[$i],2);#error_log($chunk[0]);
		$encStrings[]=$chunk[0];
		$chunk[0]=stringToDecimals($chunk[0]);
		$pgContent[$i]=implode('"',$chunk);
	}
	$pgContent=implode('href="mailto:',$pgContent);
	//encode the mailto address if found elsewhere (ex, in the text of the mailto link)
	foreach($encStrings as $encStr){
		$pgContent=str_replace($encStr,stringToDecimals($encStr),$pgContent);
	}
	//replace any displayed items source link from http:// with https:// if needed
	if(httpsURL()){str_replace('src="http://','src="https://',$pgContent);}
	//add embedded image gallery if needed
	#<div class='galleryEmbedSetup'><span>Gallery Embed - ".$slideCt." Image".($slideCt!=1?'s':'')."</span><img src='".$gRow['myimg_play']."' alt='galID_".$actions[1]."' /></div>";
	if(strpos($pgContent,'galleryEmbedSetup')!==false){
		$pgContent=explode('galleryEmbedSetup',$pgContent);
		for($i=1;$i<count($pgContent);$i++){
			//find the current gallery ID
			$galID=explode('galID_',$pgContent[$i],2);
			$galID=explode('"',$galID[1],2); $galID=intval($galID[0]);
			$curContent=explode('</div>',$pgContent[$i],2);
			//reset variables and create the gallery embed HTML if record is available
			$galEmbed=""; $gNoScriptHTML=""; $gImgHTML=""; $gImgCt=0;
			if(@$gRow=processDB('queryAssoc',("SELECT * FROM `_gallery_uploads` WHERE `id`='".$galID."' LIMIT 1"))){
				//include the gallery_embed.php code ONCE, even if multiple gallery embed instances appear on the current page
				#error_log($libsPath."../content/includes/gallery_embed.php");
				ob_start(); require($libsPath."../content/includes/gallery_embed.php"); $galEmbed=ob_get_clean();
				//loop through images
				$gallery=unserialize($gRow['galleryData']);
				$maxWidth=$_SESSION['mediaDef']['galleries']['embedMaxW']; if(!$maxWidth){$maxWidth=600;} 
				$maxHeight=$_SESSION['mediaDef']['galleries']['embedMaxH']; if(!$maxHeight){$maxHeight=400;}
				foreach($gallery as $item){if($item['image']){$gImgCt++;
					$imgAlt=($item['alt']?alphaNumOnly($item['alt'],1,0,1):str_replace("_"," ",basename(removeExt($item['image'],1,0))));
					$gImgData=imageOutput(array('src'=>$item['image'],'output'=>'array','outputFolder'=>'galleryEmbed','maxW'=>$maxWidth,'maxH'=>$maxHeight,'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0));
					$gImgHTML.='<input type="hidden" id="galleryEmbed_slide_'.$galID.'_'.$gImgCt.'" value="'.$gImgData[3].'" />';
					$gImgHTML.='<input type="hidden" id="galleryEmbed_slide_width_'.$galID.'_'.$gImgCt.'" value="'.$gImgData[1].'" />';
					$gImgHTML.='<input type="hidden" id="galleryEmbed_slide_height_'.$galID.'_'.$gImgCt.'" value="'.$gImgData[2].'" />';
					$gImgHTML.='<input type="hidden" id="galleryEmbed_slide_title_'.$galID.'_'.$gImgCt.'" value="'.alphaNumOnly($item['title'],1,0,1).'" />';
					$gImgHTML.='<input type="hidden" id="galleryEmbed_slide_alt_'.$galID.'_'.$gImgCt.'" value="'.$imgAlt.'" />';
					//setup basic noscript version for google indexing
					$gNoScriptHTML.='<img src="'.$item['image'].'" alt="'.$imgAlt.'" />';
				}}
				$galEmbed.='
				<div class="galleryEmbed" id="galleryEmbed_'.$galID.'">
					<div class="galleryEmbed-inner">'.
						//gallery title if available
						($gRow['title']?'<h3>'.$gRow['title'].'</h3>':'').
						//no script slides for crawlers
						'<noscript>'.$gNoScriptHTML.'</noscript>'.
						//slideshow number nav
						'<div class="galleryEmbed-links">';//NOTE - include a space before the <a> tag to accomodate number line breaking if needed on small viewports
							if($gImgCt>1){for($ii=1;$ii<=$gImgCt;$ii++){$galEmbed.=' <a href="javascript:void(0);" onclick="gEmbedAdvanceSlides('.$galID.','.$ii.',1);" id="galleryEmbed_link_'.$galID.'_'.$ii.'" class="galleryEmbed-numbers">'.$ii.'</a>';}}
							$galEmbed.='
						</div>
						<div style="clear:both;"></div>'.
						//slides display
						'<div class="galleryEmbed-slides-outer">
							<div class="galleryEmbed-slides'.($gImgCt>1?' galleryEmbed-slides-advance':'').'" id="galleryEmbed_slides_'.$galID.'">
								<div class="galleryEmbed-slides-anim" id="galleryEmbed_scroll_'.$galID.'"></div>
							</div>
							<div style="display:none;" id="galleryEmbed_slide_storage_'.$galID.'">'.$gImgHTML.'</div>'.
							//update the slideData javascript object and add arrow navigation
							'<script type="text/javascript">gEmbedData.slides'.$galID.'=new Array('.$gImgCt.',0,0);</script>
							<img class="handCursor galleryEmbed-arrows galleryEmbed-left" id="galleryEmbed_left_'.$galID.'" src="/_images/gallery/embed-left.png" 
							alt="previous image"'.(/*$slideLoop!=1||*/$gImgCt<=1?' style="display:none;"':'').' onclick="gEmbedAdvanceSlides('.$galID.',\'back\',1);" />
							<img class="handCursor galleryEmbed-arrows galleryEmbed-right" id="galleryEmbed_right_'.$galID.'" src="/_images/gallery/embed-right.png" 
							alt="next image"'.($gImgCt<=1?' style="display:none;"':'').' onclick="gEmbedAdvanceSlides('.$galID.',\'next\',1);" />
						</div>'.
						//slide title content
						'<div class="galleryEmbed-title" id="galleryEmbed_title_outer_'.$galID.'"><div id="galleryEmbed_title_'.$galID.'"></div></div>
					</div>
				</div>
				<script type="text/javascript">gEmbedInitSlides('.$galID.');/*$(window).on("resize",function(){gEmbedInitSlides('.$galID.',1,1);});*/</script>';
				#$onLoadJS.="\n".'gEmbedInitSlides('.$gRow['id'].');'."\n";
			}
			//now insert the constructed gallery into the content
			$pgContent[$i]='galleryEmbed-outer">'.$galEmbed.'</div>'.$curContent[1];
		}
		//reassemble the page content
		$pgContent=implode('',$pgContent);
	}
	//return processed content
	return $pgContent;
}

//convert a provided string into unicode decimal values and return (useful for obscuring a string in source code, like email addresses)
function stringToDecimals($str,$noEncChars=""){
	$retStr="";
	#for($i=0;$i<strlen($str);$i++){$retStr.=strpos('<>/"'.$noEncChars,$str{$i})===false?'&#'.ord($str{$i}).";":$str{$i};}
	for($i=0;$i<strlen($str);$i++){$retStr.=strpos('<>/"'.$noEncChars,$str[$i])===false?'&#'.ord($str[$i]).";":$str[$i];}
	return $retStr;	
}

//convert string back out of unicode decimal values
function stringFromDecimals($str){
	$retStr="";
	$str=explode(';',$str);
	foreach($str as $char){
		if(substr($char,0,1)=='/'){$retStr.='/';$char=substr($char,1);}
		if(trim($char)){$retStr.=chr(substr(trim($char),2));}
	}
	return $retStr;
}

function validateEmail($address){
    return (preg_match(
	'/^[-!#$%&\'*+\\.\/0-9=?A-Z^_`{|}~]+'.   // the user name
	'@'.                                     // the ubiquitous at-sign
	'([-0-9A-Z]+\.)+' .                      // host, sub-, and domain names
	'([0-9A-Z]){2,4}$/i',                    // top-level domain (TLD)
	trim($address)));
} 

//function to get correct central time timestamp (GMT -0500)
function getCentralTime($retTime=0,$retOffset=0){
	$offset=((intval(date("O")/100)+6-intval(date("I")))*3600);
	if($retTime){return time()-$offset;}
	if($retOffset){return $offset;}
}

//function to return the size of a directory
function getDirSize($dirPath){
	#$dirPath=$_SERVER['DOCUMENT_ROOT'].'/_uploads/user_images/_source/';
	$io=popen('/usr/bin/du -sk '.$dirPath,'r');
	$size=fgets($io,4096);
	pclose($io);
	return round($size/1024).'MB';
}

//function to return filename with underscores and extension removed 
function filenameDisplay($filePath){
	return str_replace('_',' ',removeExt(basename($filePath),1,0));
}

//function to return a random filename from a given folder
function getRandFile($filePath){
	if(@is_dir($filePath)){
		$files=fileArray($filePath);
		$file=array_slice($files,rand(0,count($files)-1));
		return $file[0];
	}
}

function checkVideoHD($mFile=""){ //2-14-25 - added portrait orientation check option
	$isHD=0; $isPortrait=0;
   if(empty($mFile)){return 0;} //assume no file if no filename provided
	//make sure the mFile value is the absolute system filepath for this video file
	if(strpos($mFile,$_SERVER['DOCUMENT_ROOT'])===false){
		$mFile=str_replace('http://'.$_SERVER['HTTP_HOST'],'',str_replace(siteHostURL(),'',$mFile));//remove site URL if needed
		$mFile=$_SERVER['DOCUMENT_ROOT'].$mFile;//add the system filepath
	}
   if(!file_exists($mFile)){return 1;} //assume HD if this video path doesnt exist - may be an S3 stored video (3-17-25 SMEI)
	//first check for a frame grab of this video to use in checking aspect ratio.  This is useful if a video is still being compressed when this function is called and also doesnt require ffmpeg extension
	$mImg=$_SERVER['DOCUMENT_ROOT']."/_uploads/_media_images/_source/".basename(removeExt($mFile,1,0))."-0.jpg";
	if(file_exists($mImg)){
		$imgData=@getimagesize($mImg);
		if(($imgData[0]/$imgData[1])>1.6){$isHD=1;}
		if(($imgData[0]<$imgData[1])){$isPortrait=1;}
	//if this media is a video file, then check to see what the display ratios should be - NOT CHECKING file_exists() because some files may live on S3 server rather than locally
	}elseif(strpos($_SESSION['mediaDef']['videoFormats'],removeExt($mFile,0,1))!==false){
      #$isHD=1; $isPortrait=0;
      $ffmpegObj = new ffMpegProbe($mFile); 
      $isPortrait=$ffmpegObj->isPortrait();
      $isHD=$isPortrait?0:$ffmpegObj->isHD();
	}
	#return $ckPortrait?array($isHD,$isPortrait):$isHD;
	return $isPortrait?3:$isHD; //return 3: portrait, 1: HD, 0: SD - NOTE, mp() uses 2 for audio and 1 for HD, so must use 3 for portrait
}

function mediaLink2embed($url="",$retURL=0,$retThumb=0,$retArray=0,$altWidth=0,$altHeight=0,$autoPlay=0,$altImgDir=""){
	global $curPanel;
	$cpFiles=array(); $mArray=array(); if($retThumb){$retArray=1;} //force array return if also looking for a thumbnail
	//NOTE - ASSUME any video embeds are HD - NOT CHECKING FOR SD ASPECT RATIOS 
	$embWidth=$altWidth?$altWidth:($_SESSION['mediaDef']['videoEmbedHD']['maxW']?$_SESSION['mediaDef']['videoEmbedHD']['maxW']:560);
	$embHeight=$altHeight?$altHeight:($_SESSION['mediaDef']['videoEmbedHD']['maxH']?$_SESSION['mediaDef']['videoEmbedHD']['maxH']:315);
   $url=str_replace('&amp;','&',$url); //remove any ampersand HTML encoding
   //12-7-23 - pre-process YouTube shorts videos for use below
   if(strpos($url,'youtube.com/shorts/')!==false){$url=str_replace('youtube.com/shorts/','youtu.be/',$url);}
	//if embed code was sent, first extract the URL from the embed
	if(strpos($url,'<iframe')!==false || strpos($url,'<object')!==false || strpos($url,'<embed')!==false){
		$url=explode('src=',$url);
		$url=explode(' ',$url[1]);
		$url=str_replace('&quot;','',str_replace('"','',$url[0]));
		if(strpos($url,'youtu')!==false){
			$url=explode('embed/',$url);$url=$url[count($url)-1];
			$url=explode('?',$url);$url=$url[0];
			$url="https://youtu.be/".$url;
		}
	} #error_log('url='.$url);
	//process youtube or vimeo
	if(strpos($url,'youtu.be')!==false || strpos($url,'watch?v')!==false){#error_log('base URL: '.$url);
		$vClip=explode((strpos($url,'youtu.be')!==false?'.be/':'v='),$url);
      //10-10-25, extract a start time from the URL if specified
      $vStart="";
		$vArgs=explode('?',$vClip[1]);
      $vArgs=explode('&',$vArgs[1]);
      foreach($vArgs as $vArg){
         $vArg=explode('=',$vArg);
         if($vArg[0]=='t'){$vStart='&start='.$vArg[1];}
      }
		$vClip=explode('&',$vClip[1]);
		$vidURL='https://www.youtube'.(GDPRrules('YouTubeNoCookie')?'-nocookie':'').'.com/embed/'.$vClip[0].(strpos($vClip[0],'?')===false?'?':'&').'rel=0&modestbranding=1&autoplay='.($autoPlay?'1':'0').$vStart; #&showinfo=0&ytp-pause-overlay=0 #https://developers.google.com/youtube/player_parameters
		#error_log('vidURL: '.$vidURL);
      $mArray[]=$retURL?$vidURL:'<iframe width="'.$embWidth.'" height="'.$embHeight.'" src="'.$vidURL.'" frameborder="0" allow="autoplay" allowfullscreen></iframe>';
		if($retThumb){
			$vClipThumb=explode('?',$vClip[0]);
			#$cpFiles=array('youtube',"http://img.youtube.com/vi/".$vClipThumb[0]."/0.jpg",'yt_'.$vClipThumb[0].'.jpg');
			$cpFiles=array('youtube',"http://img.youtube.com/vi/".$vClipThumb[0]."/maxresdefault.jpg",'yt_'.$vClipThumb[0].'.jpg');//8-13-26 Redeemer - get best rez thumbnail to copy
			## NOTE - THIS API ACCESS TO YOUTUBE IS NO LONGER AVAILABLE
			## NEW API STUFF - https://developers.google.com/youtube/v3/docs/videos/list#examples - mqdefault.jpg, etc
			#error_log('http://gdata.youtube.com/feeds/api/videos/'.$vClipThumb[0].'?v=2&alt=jsonc');
			#error_log('youtube thumb: '."http://img.youtube.com/vi/".$vClipThumb[0]."/0.jpg");
			#@$clipData=json_decode(file_get_contents('http://gdata.youtube.com/feeds/api/videos/'.$vClipThumb[0].'?v=2&alt=jsonc'),true);
			#error_log('aspect ratio:'.$clipData['data']['aspectRatio']); //widescreen
			#@$cpFiles[]=$clipData['data']['aspectRatio'];
			$cpFiles[]='widescreen';
		}
	}elseif(strpos($url,'vimeo.com')!==false){ //NOTE - protected vimeo.com URLs have an EXTRA set of numbers at the end of the path, so we CAN'T just assume the end of the URL will be the video ID
		$vClip=explode('/',$url);
		$vClipID=$vClip[count($vClip)-1];
		foreach($vClip as $cPath){#error_log($cPath);
			if(intval($cPath)>0){$vClipID=$cPath;break;}
		}
		$vClip=explode('&',$vClipID);
		$vClip=explode('?',$vClip[0]); 
		#error_log($vClip[0]);
		$vidURL='https://player.vimeo.com/video/'.$vClip[0].'?title=0&amp;byline=0&amp;portrait=0&amp;autoplay='.($autoPlay?'1':'0');
		$mArray[]=$retURL?$vidURL:'<iframe src="'.$vidURL.'" width="'.$embWidth.'" height="'.$embHeight.'" frameborder="0" allowFullScreen="1"></iframe>';
		if($retThumb){ #error_log("http://vimeo.com/api/v2/video/".$vClip[0].".php");
			if(@$vimData=file_get_contents("http://vimeo.com/api/v2/video/".$vClip[0].".php")){
				$hash = unserialize($vimData);
				#error_log('vimeo thumb: '.$hash[0]["thumbnail_large"]);
            if(strpos($hash[0]["thumbnail_large"],'.jpg')===false){$hash[0]["thumbnail_large"].='.jpg';}
				$cpFiles=array('vimeo',$hash[0]["thumbnail_large"],'vm_'.basename($hash[0]["thumbnail_large"]));
			}
		}
	}elseif(strpos($url,'facebook.com')!==false){ //THIS NEEDS TO BE WORKED OUT
		if($retThumb){
			#error_log('facebook thumb: '."https://graph.facebook.com".substr($image_url['path'], 2)."/picture");
			#$mArray[]="https://graph.facebook.com".substr($image_url['path'], 2)."/picture";
		}
	}
	//if a remote file was selected, copy it locally here
	if($cpFiles){
		#error_log($cpFiles[0].', '.$cpFiles[1].', '.$cpFiles[2].', '.$cpFiles[3]);
		$relDir='/_uploads/'.(!$curPanel||$curPanel=='_media_uploads'?'_media_images':$curPanel.'_images').'/_source/';
		$uploadDir=$_SERVER['DOCUMENT_ROOT'].$relDir;
		$savePath=$relDir.$cpFiles[2];
		if(!is_dir(dirname($uploadDir))){mkdir(dirname($uploadDir),accessData('uploadPerms'));}
		if(!is_dir($uploadDir)){mkdir($uploadDir,accessData('uploadPerms'));}
		#error_log($cpFiles[1].', '.$uploadDir.$cpFiles[2]);
      if(copy($cpFiles[1],$uploadDir.$cpFiles[2])){
			//if this is a youtube clip and its widescreen, convert the provided image to a 16x9 dimension, removing the letterboxing
			if($cpFiles[0]=='youtube'&&$cpFiles[3]=='widescreen'){
				$imageData=@getimagesize($uploadDir.$cpFiles[2]); #error_log($relDir.$cpFiles[2]); errorLogArray($imageData); error_log('yt_hd_'.removeExt($cpFiles[2],1));
				$savePath=imageOutput(array('src'=>$relDir.$cpFiles[2],'output'=>'returnRelURL','outputName'=>'yt_hd_'.removeExt($cpFiles[2],1),'outputFolder'=>'_source',
				'maxW'=>$imageData[0],'maxH'=>round(($imageData[0]/16)*9),'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1,'quality'=>98,'noWebp'=>1));
				unlink($uploadDir.$cpFiles[2]); #error_log($savePath);
			}
			//save the thumbnail path for return
			$mArray[]=$savePath;
		}
	}
	return $retArray?$mArray:$mArray[0]; //if not returning an array, only return the first item in the array
}

function prepActionLink($rID=0,$action="",$ret="",$title="",$ignoreAltRef=0,$catURL="",$titleIsLookupURL=0,$retPageURL=0,$forcePgHash=""){ //error_log('ignoreHash='.$ignoreHash);
	#error_log($action);
	$domainURL='http'.(httpsURL()?'s':'').'://'.($_SESSION['masterPrefs']['wwwPrefix']=='required'?'www.':'').$_SERVER['HTTP_HOST'];
	$actions=$action?explode('|',$action):array();
	$actID=(@$actions[1] && intval($actions[1])>0)?$actions[1]:$rID;
	if(!$actions[2] && intval($actions[1])==0){$actions[2]=$actions[1];}//put the current table into the 3rd action array slot if it also appears in the second slot
	if($actions[0]=='site_page'){$actions[0]='page';}//7-29-25 TLC - make sure site_page = page prefix
   $actCheck=explode('_',$actions[0]);//the action check will always be the first word if the actions[0] value includes underscores
	#error_log($actions[0].','.$actCheck[0]);
	#if($catURL){error_log($action.', '.$ret.', '.$catURL.', '.$actions[0].','.$actCheck[0]);exit;}
	switch($actCheck[0]){
		#case 'overlay':
		case 'html': 
		case 'mixed': 
			//if the current table is the _page_setup table, then we actually want a site page link for this, so re-route if needed
			if(!$actions[1]||$actions[1]=='_page_setup'){return prepActionLink($rID,'pageContent|'.$rID.'|'.$actions[1],$ret,$title,$ignoreAltRef,$catURL,$titleIsLookupURL,$retPageURL);}
			//if ret contains href, check to see if this table SHOULD be returned as a hash or something else
			@$assetOptions=accessData('assetOptions');
			#if(strpos($ret,'href')!==false && @$assetOptions[$actions[1]]['altRefType']){$ret=$assetOptions[$actions[1]]['altRefType'];}
			if(strpos($ret,'txt')===false && @$assetOptions[$actions[1]]['altRefType'] && !$ignoreAltRef){$origRet=$ret; $ret=$assetOptions[$actions[1]]['altRefType'];}
			#process any hash setup - create a hash based link to the appropriate div or categorized div on the parent page - page name will be current DB name
			if(strpos($ret,"Hash")!==false && !$ignoreAltRef){
				#error_log($ret.' for '.$actions[1]);
				if($actions[1]){ $cRow=0;
					//grab the category ID if this is a categorized div hash (ONLY applies to div hash setups, since both the category and item divs must be opened, and therefore more hash data is needed)
					if($ret=='catHash'){
						$cRow=processDB('queryAssoc',"SELECT `category` FROM `".$actions[1]."` WHERE `id`='".$rID."' LIMIT 1");
					}
					//setup the various possible hash types
					switch($ret){
						case 'titleHash': $retURL=$title?urlPrepString($title):$rID; break;
						case 'titleIdHash': $retURL=urlPrepString($title.'-'.$rID); break;
						case 'catHash':
						case 'divHash': $retURL='dv.i'; break;
						case 'pageHash': $retURL='i'; break;
						case 'itemHash': $retURL='i.'; break;
						case 'fullHash': $retURL='fl.'; break;
						case 'fullHashDirect': //force overlay to show on whatever current page if not an absolute link - added for CavCom v2
							if($origRet=='hrefAbs'){$retURL='fl.';}
							else{return "javascript:showPopDiv('fl',".$rID.",'".$actions[1]."')";}
						break;
						case 'floatHash': $retURL='ft.'; break;
						case 'floatHashDirect': 
							if($origRet=='hrefAbs'){$retURL='ft.';}
							else{return "javascript:showPopDiv('ft',".$rID.",'".$actions[1]."')";}
						break;
						case 'estoreHash': $retURL='st.'; break;
						case 'galleryHash': $retURL='gl.'; break;
						case 'careerHash': $retURL='cr.'; break;
						case 'projectHash': $retURL='pr.'; break;
						case 'slideHash': $retURL='sl.'; break;
						case 'gridHash': $retURL='gh.'; break;
						default: $retURL=""; break;
					}
					#error_log($origRet);
					//include the relative site path in the return URL string - if a hardcoded link page was specified in the current table's assetOptions, use that in the URL instead of the table name
					#$retURL=(strpos($origRet,'js')!==false?"window.location='":'').'/'.(@$assetOptions[$actions[1]]['linkPage']?$assetOptions[$actions[1]]['linkPage']:$actions[1]).'/#'.$retURL;
					$retURL=(strpos($origRet,'js')!==false?"window.location='":'').($assetOptions[$actions[1]]['linkPage']=='/'?'':('/'.(@$assetOptions[$actions[1]]['linkPage']?$assetOptions[$actions[1]]['linkPage']:$actions[1]))).'/#'.$retURL;
					//add category id if needed
					if(!empty($cRow)){$retURL.=$cRow['category'].'.';}
					//if there is an alternate id to be used with the current hash, use it, otherwise default to item ID
					if($ret!='titleHash'){$retURL.=$rID.($assetOptions[$actions[1]]['hashUseTitle']&&$title?'.'.urlPrepString($title):'');}
					//add table name value to full and float hash, since both of these overlays may show content from multiple tables
					if(strpos($ret,'fullHash')!==false||strpos($ret,'floatHash')!==false){$retURL.='.'.$actions[1];}
					//close with semicolon if used by javascript
					if(strpos($origRet,'js')!==false){$retURL.="';";}
					#error_log($retURL);
					return $retURL;
				}
			#process estore page links - NOTE that estoreHash will have been caught above
			}elseif(strpos($ret,"estore")!==false){
				if(strpos($origRet,"estore")!==false){$ret=$origRet;} //switch back to origRet because the estore item overlay altRef gets switched back to the estore default above
				$pfx=($origRet=='hrefAbs'||$ret=='estoreItemAbs')?$domainURL:'';//set href abs prefix if needed 
				switch($ret){
					case 'estoreItem':
					case 'estoreItemAbs':
						if($rID && !$title){ //get the title for this item if it was not provided
							@$itmRow=processDB('queryAssoc',"SELECT `title`,`lookupURL` FROM `_estore_items` WHERE `id`='".$rID."' LIMIT 1");
							$title=$itmRow['title'];
						}
						#error_log($catURL);exit;
						return (strpos($origRet,'js')!==false?"window.location='":'').$pfx."/estore/".($catURL?$catURL:'all')."/".urlPrepString($title).(strpos($origRet,'js')!==false?"';":'');
					break;
					case 'estoreCategory': 
						return (strpos($origRet,'js')!==false?"window.location='":'').$pfx."/estore/".urlPrepString($title).(strpos($origRet,'js')!==false?"';":'');
					break;
					case 'estoreOverlay':
						return "javascript:showPopDiv('st',".$rID.");";
					break;
				}
			}elseif(strpos($ret,"media")!==false){
				 return prepActionLink($actID,('media|'.$actID.'|'.$actions[1]),($ret!='media'?$ret:$origRet),$title,$ignoreAltRef,$catURL,$titleIsLookupURL,$retPageURL); break;
			}else{
				//process non-hash setup
				switch($ret){	
					case 'hrefAbs':
					case 'hrefAbsPrev':
					case 'hrefWin':
					case 'href':
					case 'js': 
					case 'jsAbs':
						//if a hardcoded link page was specified in the current table's assetOptions, use that in the URL instead of the table name
						$retURL="/".($assetOptions[$actions[1]]['linkPage']=="/"||$assetOptions[$actions[1]]['hideLinkPage']?"":(($assetOptions[$actions[1]]['linkPage']?$assetOptions[$actions[1]]['linkPage']:$actions[1])."/")); #error_log('ret: '.$retURL);
						//if the title is a hash value, prepend it to the record ID to complete the URL
						if($title && strpos($title,'#')===0 && !$titleIsLookupURL && !$assetOptions[$actions[1]]['noHashLinks']){
							$retURL.=$title.$rID;
						}else{ 
							$urlTitle="";
							//if the provided title argument is already the lookupURL for this item, don't bother looking it up again
							if($titleIsLookupURL==1){$urlTitle=$title;}
							//check for a lookupURL value for the urlTitle and use it if available
							//if lookupURL column is not explicity declaired in the assetOptions for this table, DON'T attempt to look it up - just create a URL based on the title
							if(!$urlTitle && $assetOptions[$actions[1]]['lookupURL'] && $rID/* && table_exists($actions[1])*/){
                        $altDbOpen=accessData('altTableDbCheck','connect',$actions[1]);
								$loCk=processDB('queryAssoc',"SELECT `lookupURL` FROM `".$actions[1]."` WHERE `id`='".$rID."' LIMIT 1");
								$urlTitle=$loCk['lookupURL'];
                        if($altDbOpen){connectDB();$altDbOpen=0;}
							}
                     #error_log('urlTitle: '.$urlTitle.'; title: '.$title);
							//if no lookupURL was found, generate one here - don't allow generated lookupURL values to be longer than 150 characters (matches restriction in generateLookupURL function)
							if(!$urlTitle && $title){$urlTitle=substr(urlPrepString($title),0,150);}
							//use the urlTitle if available, otherwise just use the record ID in the query string
							//if lookupURL column is declaired in the assetOptions array, assume this table is using unique lookupURLs and DO NOT include the recordID in the URL, unless explicitly instructed to do so with showPageID
							$retURL.=$urlTitle?($assetOptions[$actions[1]]['hideLinkPage']||$assetOptions[$actions[1]]['hidePageID']||($assetOptions[$actions[1]]['lookupURL']&&!$assetOptions[$actions[1]]['showPageID'])?'':$rID.'/').$urlTitle:'?'.$rID;
						}
						#error_log('retURL: '.$retURL);
						//if this is an overlay, process link to trigger an overlay
						#if($actions[0]=='overlay'){return (strpos($ret,'href')!==false?'javascript:':'')."openOverlay('iframe','".($title?$title:'')."','".$retURL."',".accessData('overlayW').",".accessData('overlayH').");";}else{
						return (strpos($ret,'js')!==false?"window.location='":'').(strpos($ret,'Abs')!==false?$domainURL:'').$retURL.($ret=='hrefAbsPrev'?(strpos($retURL,'?')===false?'?':'&').'pv':'').(strpos($ret,'js')!==false?"';":''); 
					break;
					case 'txt': return 'Read More'; break;
				}
			}
		break;
		case 'page': 
			if($ret!='txt'){ 
				//page actions need to be checked for actual action type - this is an action lookup, or a page crosslink, so the actual link type may NOT be 'page'
            $itmTbl=$actions[2]?$actions[2]:'_page_setup';
            $altDbOpen=accessData('altTableDbCheck','connect',$itmTbl);
				$pRow=processDB('queryAssoc',"SELECT `action` FROM `".$itmTbl."` WHERE `id`=".intval($actID));
            if($altDbOpen){connectDB();$altDbOpen=0;}
				return prepActionLink($actID,(str_replace('page|','pageContent|',$pRow['action'])),$ret,$title,$ignoreAltRef,$catURL,$titleIsLookupURL,$retPageURL);
				break;
			}
		case 'alias':
		case 'pageContent':
		case 'preset': 
		case 'custom': 
		case 'contentfile':
			switch($ret){	
				case 'hrefAbs':
				case 'hrefAbsPrev':
				case 'hrefWin':
				case 'href':
				case 'js': 
				case 'jsAbs':
				case 'pathVals':
					//find both the title and the group for the given page if available - add overlay info to query if needed
					$pPage="";$pGroup=""; 
					$itmTbl=$actions[2]?$actions[2]:'_page_setup';
               $altDbOpen=accessData('altTableDbCheck','connect',$itmTbl);
               $pRes=processDB('query',"SELECT * FROM `".$itmTbl."` WHERE `id`='".($actions[0]=='contentfile'||$actions[0]=='alias'?$rID:$actID)."'");
					if(processDB('rowCt',$pRes)==0){
						return '#';
					}else{
						@$pRow=processDB('assoc',$pRes);
						$pPage=$pRow['lookupURL']?$pRow['lookupURL']:(urlPrepString($pRow['pageURL']?$pRow['pageURL']:$pRow['title']));
						$p=processOrderPos($pRow['pageOrder'],'decode',1);
						if(!$slotSize=$_SESSION['sitePanels'][$actions[2]]['dispOrderSlotSize']){$slotSize=2;}
						$pL1=addTrailingZeros($p[0],accessData('structure','navDepth'),$slotSize);
						//if we are on a tier 2 or deeper page, and this is NOT designated as a SINGLE LEVEL URLs website, find the parent (group) record
						if(count($p)>1 && (!accessData('structure','singleLevelURLs') || $ret=='pathVals')){ //singleLevelURLs added 11-16-20 for Hudson BLC
							$pRes2=processDB('query',"SELECT `title`,`pageURL`,`lookupURL` FROM `".$itmTbl."` WHERE `pageOrder`='".$pL1."'");
							$pRow2=processDB('assoc',$pRes2);
							$pGroup=$pRow2['lookupURL']?$pRow2['lookupURL']:(urlPrepString($pRow2['pageURL']?$pRow2['pageURL']:$pRow2['title']));
						}
						if($ret=='pathVals'){return array($pGroup,$pPage);}
						//return the completed URL for this page - if this is an overlay, process link to trigger an overlay unless direct page URLs are explicitly requested
						if(accessData('structure','showOverlay') && $pRow['overlay'] && !$retPageURL && strpos($ret,'Abs')===false){
							$pageOverlayW=!empty($pRow['overlayW'])?$pRow['overlayW']:($_SESSION['sitePanels']['_page_setup']['overlayWidth']??0); //dont use accessData overlayW here - only applies to iFrame overlays below
							$pageOverlayH=!empty($pRow['overlayH'])?$pRow['overlayH']:($_SESSION['sitePanels']['_page_setup']['overlayHeight']??0); //dont use accessData overlayH here - only applies to iFrame overlays below
							$pageOverlayTop=!empty($pRow['overlayTop'])?9999:0;
                     if(is_string(accessData('structure','showOverlay'))){ //if showOverlay value is a string, it identifies a particular HTML based overlay to use for page display rather than an iframe
								//showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,step,altURL,altWidth,addPopMedia)
								return (strpos($ret,'href')!==false?'javascript:':'')."showPopDiv('".accessData('structure','showOverlay')."','".($actions[0]=='contentfile'||$actions[0]=='alias'?$rID:$actID)."','".($actions[2]?$actions[2]:'_page_setup')."'".
								($pageOverlayW||$pageOverlayTop?",'','',0,".$pageOverlayTop.",'',1,'','".$pageOverlayW."'":'').");";
							}else{ //openOverlay(oPlayer,oTitle,oContent,oWidth,oHeight,pgHash)
								return (strpos($ret,'href')!==false?'javascript:':'')."openOverlay('iframe','".(!$actions[2]||$actions[2]=='_page_setup'?str_replace("'",'&rsquo;',$pRow['title']):'')."','".
								'/'.($pGroup?$pGroup.'/':'').$pPage.($ret=='hrefAbsPrev'?'?pv':'')."',".($pageOverlayW?$pageOverlayW:accessData('overlayW')).",".($pageOverlayH?$pageOverlayH:accessData('overlayH')).(!$forcePgHash?'':','.($forcePgHash=='yes'?1:0)).");";
							}
						}else{
							return (strpos($ret,'js')!==false?"window.location='":'').(strpos($ret,'Abs')!==false?$domainURL:'').'/'.($pGroup?$pGroup.'/':'').$pPage.($ret=='hrefAbsPrev'?'?pv':'').(strpos($ret,'js')!==false?"';":'');
						}
					}
               if($altDbOpen){connectDB();$altDbOpen=0;} 
				break;
				case 'txt': return 'Read More'; break; #'Open Page'; break;
			}
		break;
		case 'weblink':
			switch($ret){	
				case 'hrefAbs':
				case 'hrefAbsPrev':
				case 'hrefWin':
				case 'href': 
				case 'js': 
					//if actions[1] is an integer, assume it is a weblinks table ID, otherwise assume it is itself a weblink
					if(!intval($actions[1])){ 
						return ($ret=='js'&&strpos($actions[1],'javascript')===false?"window.location='":'').$actions[1].($ret=='js'&&strpos($actions[1],'javascript')===false?"';":''); break;
					}else{
                  $itmTbl=$actions[2]?$actions[2]:'weblinks';
                  $altDbOpen=accessData('altTableDbCheck','connect',$itmTbl);
						$pRow=processDB('queryAssoc',"SELECT * FROM `".$itmTbl."` WHERE `id`='".$actions[1]."'");
                  if($altDbOpen){connectDB();$altDbOpen=0;} 
						return ($ret=='js'?"window.location='":'').($pRow['weblink']?$pRow['weblink']:$pRow['link']).($ret=='js'?"';":''); 
					}
				break;
				case 'txt': return 'More Info'; break;
			}
		break;
		case 'file': 
			switch($ret){	
				case 'hrefAbs':
				case 'hrefAbsPrev':
				case 'hrefAbsDownload':
				case 'hrefWin':
				case 'hrefDownload':
				case 'hrefDownloadForce':
				case 'href':
				#also include the table name in the download link if it was supplied ($actions[2])
				case 'js': 
					#$lnk=$actions[2]=='_media_uploads'?'m'.($ret=='hrefDownload'?'d':'').'|'.$actID:('f'.($ret=='hrefDownload'?'d':'').'|'.$actID.($actions[2]!='_file_uploads'?'|'.$actions[2]:''));
					//UPDATED 10-30-20 - if hrefDownloadForce is requested, treat all _media_uploads items as FILES so they will be downloaded rather than shown (if a video or audio resource)
					#$lnk=$actions[2]=='_media_uploads'&&$ret!='hrefDownloadForce'?'m'.($ret=='hrefDownload'?'d':'').'|'.$actID:('f'.($ret=='hrefDownload'?'d':'').'|'.$actID.($actions[2]!='_file_uploads'?'|'.$actions[2]:''));
					$dlReq=strpos($ret,'Download')!==false?1:0;
					$lnk=$actions[2]=='_media_uploads'&&$ret!='hrefDownloadForce'?'m'.($dlReq?'d':'').'|'.$actID:('f'.($dlReq?'d':'').'|'.$actID.($actions[2]!='_file_uploads'?'|'.$actions[2]:'').($actions[3]?'|'.$actions[3]:''));//8-28-21 DBH - added actions[3]
					return (strpos($ret,'js')!==false?"window.location='":'').(strpos($ret,'Abs')!==false?$domainURL:'').'/?'.urlencode(base64_encode($lnk)).(strpos($ret,'js')!==false?"';":''); 
				break; 
				case 'txt': 
				case 'icontxt':
				case 'icontxtSM':
					return $fIcon.'Download File'; 
				break;
			}
		break;
		case 'media':
			#mediaDefSetup(); - done in _setup.php now //make sure media definitions are available
			switch($ret){	
				case 'hrefAbs': 
				case 'hrefAbsPrev': return $domainURL.'/?'.urlencode(base64_encode('m'.($ret=='hrefAbsPrev'?'pv':'').'|'.$actID.($actions[2]!='_media_uploads'?'|'.$actions[2]:''))); break;
				case 'hrefWin':
				case 'href': 
				case 'js': 
				case 'mediaEmbed': 
				case 'txt':
				case 'icontxt':
				case 'icontxtSM':
					//get the current media item record
					$mTbl=($actions[2]?$actions[2]:'_media_uploads');
					$altDbOpen=accessData('altTableDbCheck','connect',$mTbl);
					$mRes=processDB('query',"SELECT * FROM `".$mTbl."` WHERE `id`='".$actID."'");
					$mRow=processDB('assoc',$mRes);
					if($altDbOpen){connectDB();$altDbOpen=0;}
					#$mTitle=stringToDecimals(str_replace("'","",str_replace('"',"",$mRow['title']))); #error_log($mTitle); - WHY USE convertFromHTML? - messes up special symbols like ®
					#$mTitle=stringToDecimals(str_replace("'","",str_replace('"',"",convertFromHTML($mRow['title'],'UTF-8'))));//assume media titles are always UTF-8
					//11-25-24 SMEI - adding multi-streams check for store purchases
               if(!empty($mRow['multiStreams']) && intval($actions[3]??0)>0){
                  $mStreams=unserialize($mRow['multiStreams']);
                  foreach($mStreams as $mStream){
                     if($mStream['rID']==$actions[3]){
                        $mTitle=str_replace("'","",str_replace('"',"",$mStream['title'])); //WHY USE convertFromHTML? - messes up special symbols like ®
                        $mFileSrc=$mStream['url']; 
                        break;
                     }
                  }
               }else{
                  $mTitle=stringToDecimals(str_replace("'","",str_replace('"',"",$mRow['title']))); #error_log($mTitle); - WHY USE convertFromHTML? - messes up special symbols like ®
                  $mFileSrc=$mRow["libfile_media"]?$mRow["libfile_media"]:($mRow["myfile_media"]?$mRow["myfile_media"]:($mRow["libfile_1"]?$mRow["libfile_1"]:($mRow["myfile_1"]?$mRow["myfile_1"]:'')));
               }
               $srcExt=@$mFileSrc?strtolower(removeExt($mFileSrc,0,1)):"";
					$mHDW=$_SESSION['mediaDef']['videoHD']['dispW'];
					$mHDH=$_SESSION['mediaDef']['videoHD']['dispH'];
               $mPgHash=(!$forcePgHash?($_SESSION['mediaDef']['videoHashURL']?1:0):($forcePgHash=='yes'?1:0));
					//if embed, create and return the embed code here
					if($ret=='mediaEmbed'){
						if($mRow["embedCode"]){
							$embCode=$mRow["embedCode"];
						}elseif($mFileSrc){
							$embCode=embedMedia($mFileSrc,0,0,0,0,$actID,'iframe',$mRow["myimg_src"],''); //default width and height will be added in embedMedia()
						}
						return '__EMBED__'.str_replace('"',"'",str_replace("\n","",html_entity_decode($embCode)));
					}elseif($srcExt && strpos($_SESSION['mediaDef']['aPlayFormats'],$srcExt)!==false){
						return $ret=='txt'||$ret=='icontxt'?($ret=='icontxt'?'<img src="/_images/shared/icon_audio.png" />':'').'Play Audio':
						((strpos($ret,'href')!==false?'javascript:':'').($ret=='hrefWin'?'':'top.')."mp('".$mFileSrc."','".$mTitle."',0,0,2,".$mPgHash.");");
					}elseif($srcExt && strpos($_SESSION['mediaDef']['vPlayFormats'],$srcExt)!==false){
						$vHD=checkVideoHD($mFileSrc);
						//create decimal encoded filepath and title
						#$mLink=stringToDecimals(strpos($mFileSrc,'_media_uploads')===false?$mFileSrc:basename(dirname($mFileSrc)).'/'.basename($mFileSrc));
						//create encrypted filepath
						$mLink='enc|'.encryptData(accessData('encstr'),strpos($mFileSrc,'_media_uploads')===false?$mFileSrc:basename(dirname($mFileSrc)).'/'.basename($mFileSrc),1);
						return $ret=='txt'||$ret=='icontxt'?($ret=='icontxt'?'<img src="/_images/shared/_playback/play.png" alt="play" align="middle" />':'').'Play Video':
						((strpos($ret,'href')!==false?'javascript:':'').($ret=='hrefWin'?'':'top.')."mp('".$mLink."','".$mTitle."',0,0,".$vHD.",".$mPgHash.($_SESSION['sitePanels'][$mTbl]['useS3']?',1':'').");");
					}elseif($srcExt=="swf"){
						//if this is a swf file, play it directly
						return $ret=='txt'||$ret=='icontxt'?($ret=='icontxt'?'<img src="/_images/shared/_playback/play.png" alt="play" align="middle" />':'').'Play Media':
						((strpos($ret,'href')!==false?'javascript:':'').($ret=='hrefWin'?'':'top.')."openOverlay('swf','".$mTitle."','".$mFileSrc."',"."',".$mHDW.','.($mHDH+40).",".$mPgHash.");");
					}elseif($srcExt!=""){
						//if there is a file, but its not a media file, reroute to access a file
						if($ret=='icontxt'||$ret=='icontxtSM'){
							$iconExt=file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons/_xc_icon_'.$srcExt.'.png')?$srcExt:'ico';
							$fIcon='<img src="/_images/shared/_file_icons/_xc_icon_'.$iconExt.'.png" alt="file icon" style="width:'.($ret=='icontxtSM'?24:48).'px;height:'.($ret=='icontxtSM'?24:48).'px;" align="middle" />';
						}else{$fIcon="";}
						return $fIcon.prepActionLink($rID,str_replace($actions[0].'|','file|',$action),$ret,$title,$ignoreAltRef,$catURL,$titleIsLookupURL,$retPageURL);
					}elseif(@$mRow["embedCode"]){
						//prep the embeded URL for display below
						$mediaURL=explode('src=',$mRow["embedCode"]);
						$mediaURL=explode(' ',$mediaURL[1]);
						$mediaURL=str_replace('&quot;','',str_replace('"','',$mediaURL[0]));
						//make sure the video is set to autoplay in the overlay
						$mediaURL=str_replace('autoplay=0','autoplay=1',$mediaURL);
						$mediaURL=str_replace('pauseFirstStep=1','pauseFirstStep=0',$mediaURL); //remove start paused code for understand.com media items (tristatebrainspine.com site)
						//do any youtube, vimeo or facebook video specific code tweaks
						if(strpos($mediaURL,'youtu')!==false||strpos($mediaURL,'vimeo')!==false||strpos($mediaURL,'facebook')!==false){
							//double check for autoplay argument
							if(strpos($mediaURL,'autoplay=1')===false){$mediaURL.=(strpos($mediaURL,'?')===false?'?':'&'.(strpos($mediaURL,'vimeo')!==false?'amp;':'')).'autoplay=1';}
							//add cookie privacy if needed - MAS 10/29/19
							if(GDPRrules('YouTubeNoCookie')){$mediaURL=str_replace('youtube.com','youtube-nocookie.com',$mediaURL);}
							//add control height for youtube overlays
							#if(strpos($mediaURL,'youtu')!==false){$mHDH+=30;}
						}else{ //if not a youtube, vimeo or facebook video, and if the embed code has its own width and height values, use those for overlay sizing
							if(strpos($mRow["embedCode"],'width="')!==false && strpos($mRow["embedCode"],'height="')!==false){
								$emWidth=explode('width="',$mRow["embedCode"],2); $emWidth=explode('"',$emWidth[1],2); $mHDW=$emWidth[0];
								$emHeight=explode('height="',$mRow["embedCode"],2); $emHeight=explode('"',$emHeight[1],2); $mHDH=$emHeight[0];
							}
						}
						//make sure the embed URL is https if the current page is https, otherwise it wont load
						if(httpsURL()){$mediaURL=str_replace('http:','https:',$mediaURL);}
						//prepare return string
						return $ret=='txt'||$ret=='icontxt'?($ret=='icontxt'?'<img src="/_images/shared/_playback/play.png" alt="play" align="middle" />':'').'Play Media':
						((strpos($ret,'href')!==false?'javascript:':'').($ret=='hrefWin'?'':'top.')."openOverlay('".(strpos(strtolower($mRow["embedCode"]),'iframe')!==false?'iframe':'swf')."','".
						$mTitle."','".$mediaURL."',".$mHDW.','.$mHDH.",".$mPgHash.");");
					}
				break;
			}
		break;
		case 'gallery':
			switch($ret){	
				case 'galleryEmbed': #error_log($ret.', '.$actions[1]);
					#return "__EMBED__<iframe frameborder='0' height='290' scrolling='no' src='/_libs/gallery_embed.php?gID=".$actions[1]."' style='max-width:100%;' width='480'></iframe>";
               $altDbOpen=accessData('altTableDbCheck','connect','_gallery_uploads');
					$gRow=processDB('queryAssoc',"SELECT * FROM `_gallery_uploads` WHERE `id`='".$actions[1]."' LIMIT 1");
					if($altDbOpen){connectDB();$altDbOpen=0;}
					return "__EMBED__<div class='galleryEmbedSetup'><span>Gallery Images</span><a href='".$domainURL.'/?'.urlencode(base64_encode('g|'.$actID.($actions[2]!='_gallery_uploads'?'|'.$actions[2]:'')))."'><img 
					src='".$gRow['myimg_play']."' alt='galID_".$actions[1]."' /></a></div>";
				break;
				case 'galleryPage': return '/gallery#gl.'.$actions[1]; break;
				case 'hrefAbs':
				case 'hrefAbsPrev': return $domainURL.'/?'.urlencode(base64_encode('g|'.$actID.($actions[2]!='_gallery_uploads'?'|'.$actions[2]:''))); break;
				case 'hrefWin':
				case 'href':
				case 'js': return (strpos($ret,'href')!==false?'javascript:':'').($ret=='hrefWin'?'':'top.')."lg(".$actID.",'".($actions[2]?$actions[2]:'_gallery_uploads')."');";
				case 'txt': return 'Open Gallery'; break;
			}
		break;
		case 'form':
			switch($ret){	
				case 'hrefAbs':
				case 'hrefAbsPrev':
				case 'hrefWin':
				case 'href':
				#also include the table name in the download link if it was supplied ($actions[2])
				#case 'js': return ($ret=='js'?"window.location='":'').(strpos($ret,'hrefAbs')===0?$domainURL:'').'/?'.urlencode(base64_encode(($ret=='hrefAbsPrev'?'fp':'fm').'|'.$actID)).($ret=='js'?"';":''); break; 
				case 'js': 
					//NOTE - if we are currently in the admin _form_setup control panel, then assume the correct database or alternate database is already open
					#error_log('curPanel: '.$GLOBALS['curPanel']);
					if($GLOBALS['curPanel']!='_form_setup'){$altDbOpen=accessData('altTableDbCheck','connect','_form_setup');}
					$fRow=processDB('queryAssoc',"SELECT * FROM `_form_setup` WHERE `id`='".$actID."'");
					if($GLOBALS['curPanel']!='_form_setup' && $altDbOpen){connectDB();$altDbOpen=0;}
					//return the completed URL for this form - if this is an overlay, process link to trigger an overlay unless direct page URLs are explicitly requested
					if(accessData('structure','showOverlay') && $fRow['overlay'] && !$retPageURL && strpos($ret,'Abs')===false){ // && $_SESSION['sitePanels']['_form_setup']['showOverlay']
						$formOverlayW=/*accessData('structure','hideOverlaySizeOpts')?0:*/($fRow['overlayW']?$fRow['overlayW']:$_SESSION['sitePanels']['_form_setup']['overlayWidth']); //dont use accessData overlayW here - only applies to iFrame overlays below
						$formOverlayH=/*accessData('structure','hideOverlaySizeOpts')?0:*/($fRow['overlayH']?$fRow['overlayH']:$_SESSION['sitePanels']['_form_setup']['overlayHeight']); //dont use accessData overlayH here - only applies to iFrame overlays below
						if(is_string(accessData('structure','showOverlay'))){ //if showOverlay value is a string, it identifies a particular HTML based overlay to use for form display rather than an iframe
							//showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,step,altURL,altWidth,addPopMedia)
							return (strpos($ret,'href')!==false?'javascript:':'')."showPopDiv('".accessData('structure','showOverlay')."','".$actID."','_form_setup'".($formOverlayW?",'','',0,'','',1,'','".$formOverlayW."'":'').");";
						}else{ //openOverlay(oPlayer,oTitle,oContent,oWidth,oHeight,pgHash)
							return (strpos($ret,'href')!==false?'javascript:':'')."openOverlay('iframe','".str_replace("'",'&rsquo;',$pRow['title'])."','".
							'/forms/'.$fRow['lookupURL'].($ret=='hrefAbsPrev'?'?pv':'')."',".($formOverlayW?$formOverlayW:accessData('overlayW')).",".($formOverlayH?$formOverlayH:accessData('overlayH')).(!$forcePgHash?'':','.($forcePgHash=='yes'?1:0)).");";
						}
					}else{
						#return ($ret=='js'?"window.location='":'').(strpos($ret,'hrefAbs')===0?$domainURL:'').'/forms/'.$fRow['lookupURL'].($ret=='hrefAbsPrev'?'?pv':'').($ret=='js'?"';":''); 
						return ($ret=='js'?"window.location='":'').(strpos($ret,'hrefAbs')===0?$domainURL:'').($_SESSION['sitePanels']['_form_setup']['assetOps']['hideLinkPage']?'':'/forms').'/'.$fRow['lookupURL'].($ret=='hrefAbsPrev'?'?pv':'').($ret=='js'?"';":''); 
					}
				break; 
				case 'txt': return 'Open Form'; break;
			}
		break;
		/*case 'event':
		case 'news':
		case 'blog':
		case 'testimonials':*/
		default: 
			#error_log('looking for table '.$actions[2]);
			//if nothing was found above, attempt to re-route through the 'html' action prep, as it may be a content direct link
			if(table_exists($actions[2])){
				$altDbOpen=accessData('altTableDbCheck','connect',$actions[2]);
				@$pRow=processDB('queryAssoc',"SELECT * FROM `".$actions[2]."` WHERE `id`='".$actID."'");
				if($altDbOpen){connectDB();$altDbOpen=0;}
				//if this is a category base page, return link here
				if($actions[2]=='_categories'){
					@$catLink=$_SESSION['sitePanels'][$actions[0]]['catLink'];
					$cLink=$catLink==1?'/':($catLink=='curPanel'?'/'.$actions[0].'/':($catLink?$catLink:'')).$pRow['lookupURL'];
					return $cLink;
				}	
            //if this is a promo code direct add URL, return link here
            if($actions[2]=='_estore_promotions'){
               return generatePromoCodeURL($pRow,1);
            }
				//if a lookupURL is available, return that in the title field
				if($pRow['lookupURL']){
					$rTitle=$pRow['lookupURL'];
				//if there are title columns specified in the sitePanels array, use those, otherwise default to title or name
				}elseif(isset($_SESSION['sitePanels'][$actions[2]]['assetOps']['titleCol'])){
					$rTitle=""; $titleCols=explode(",",$_SESSION['sitePanels'][$actions[2]]['assetOps']['titleCol']);
					foreach($titleCols as $tCol){if($tCol){$rTitle.=($rTitle?" ":"").$pRow[$tCol];}}
				}else{
					$rTitle=$pRow['title']?$pRow['title']:($pRow['name']?$pRow['name']:'');
				}
				$action='html|'.$actions[2];
				#error_log($action.', '.$ret);
				return prepActionLink($actID,$action,$ret,$rTitle,$ignoreAltRef,$catURL,$titleIsLookupURL,$retPageURL);
			}else{
				switch($ret){	
					case 'txt': return ''; break;
					case 'js': return ''; break;
					#default: return "javascript:void(0);"; break;
					default: return "#"; break;
				}
			}
		break;
	}
}

function generatePromoCodeURL($pRow,$relURL=0){
   return ($relURL?'':siteHostURL()).'/estore/?'.($pRow['pType']=='trial'?'ptrl':'pcad').'='.$pRow['code'];
}

//see if the passed querystring is a media or file reference for immediate access (to play or download)
function directAccessCk($ckType,$table="",$skipApproved=0,$altColumn=0){//error_log('directAccessCk: '.$ckType.', QUERY_STRING: '.$_SERVER['QUERY_STRING'].', '.$_SERVER['REDIRECT_QUERY_STRING']);
	global $libsPath;
	$domainURL=siteHostURL();
   if(!empty($table)){$table=alphaNumOnly($table,"\_",1,1);}//could the table argument be sourced from a GET variable in a URL?
	//continue if some query value was provided
	if(!empty($_SERVER['QUERY_STRING'])){
		$qstr=explode('&',urldecode($_SERVER['QUERY_STRING']),2); //urldecode decodes %## strings and + to space
		$qstr=strip_tags(base64_decode($qstr[0]));
		if(!$qstr){$qstr="";} //make sure $qstr is a string
		//error_log($ckType.','.$qstr);
		switch($ckType){
			case 'gallery':
			   //see if passed query string is asking to open a gallery - NOTE that a table name MAY be passed in the query string as well
				if(strpos($qstr,'g|')===0){
					$gID=substr($qstr,2);
					//fetch table name if sent in query
					if(strpos($gID,'|')!==false){$gData=explode("|",$gID);$gID=intval($gData[0]);$table=alphaNumOnly($gData[1],"\_",1,1);}
					if(!$table){$table='_gallery_uploads';}
					$gRes=processDB('query',"SELECT * FROM `".$table."` WHERE ".($skipApproved?'':"`approved`=1 AND ")."`id`=".$gID." LIMIT 1");
					if(processDB('rowCt',$gRes)>0){
						return "\n top.lg(".$gID.",'".$table."');\n"; 
					}
				}
			break;
			### NOTE THAT DYNAMIC GALLERY OVERLAY SETUP IS NOW HANDLED VIA AJAX AND THIS GALLERY SETUP CODE IS NO LONGER USED ###
			/*case 'galleryJS':
			case 'galleryHTML':
				//see if passed query string is asking to open a gallery - NOTE that a table name MAY be passed in the query string as well
				if(strpos($qstr,'g|')===0){
					$gID=substr($qstr,2);
					//fetch table name if sent in query
					if(strpos($gID,'|')!==false){$gData=explode("|",$gID);$gID=$gData[0];$table=$gData[1];}
					if(!$table){$table='_gallery_uploads';}
					@$gRes=processDB('query',"SELECT * FROM `".$table."` WHERE ".($skipApproved?'':"`approved`='1' AND ")."`id`='".$gID."' LIMIT 1");
					if(@processDB('rowCt',$gRes)>0){
						switch($ckType){
							case 'galleryJS': return "\n top.lg.open(gal[0]);}\n"; break;
							### THESE TWO ARE UNUSED NOW - GALLERIES ARE NOW SETUP DYNAMICALLY ###
							case 'galleryJS': return "\n lnks=$(\".dirLnkGallery\");if(lnks.length){Shadowbox.setup(lnks,{gallery:'directLinkGallery',slideshowDelay:".(@$_SESSION['masterPrefs']['galleryPause']?$_SESSION['masterPrefs']['galleryPause']:4).",continuous:true});gal=$('#dirLnkGalleryDiv a');Shadowbox.open(gal[0]);}\n"; break;
							case 'galleryHTML':
								@$gRow=processDB('assoc',$gRes);
								$gallery=unserialize($gRow["galleryData"]);
								//setup gallery items - get all of the images for the photo gallery
								$gHTML='<div style="display:none;" id="dirLnkGalleryDiv">'."\n";
								foreach($gallery as $item){
									if(@$item['image']){
										$gHTML.='<a title="<span style=\'font-size:80%\'>'.str_replace('"',"'",$item['title']).'</span>" class="dirLnkGallery"
										href="'.imageOutput(array('src'=>$item['image'],'output'=>'returnURL','outputFolder'=>'screenLG','maxW'=>$_SESSION['mediaDef']['galleries']['maxW'],'maxH'=>$_SESSION['mediaDef']['galleries']['maxH'],'quality'=>$_SESSION['mediaDef']['galleries']['quality'])).'">image</a>'."\n";
									}
								}
								return $gHTML.'</div>'."\n";
							break;
						}
					}
				}
			break;*/
			case 'hash':
				//see if passed query string is asking to open a page hash - if so, reload the page with the 'h|' value represented as a hash value
				//NOTE that for hash links, the query string is NOT encoded as we need to do a find and replace on the actual query string & the final hash needs to be URL visible
				if(strip_tags($_SERVER['QUERY_STRING'])){
					if(strpos(strip_tags($_SERVER['QUERY_STRING']),'h|')===0){
						header("Location: ".str_replace("h|","#",$domainURL.$_SERVER['REQUEST_URI']));
					}elseif(strip_tags($_REQUEST['h'])){
						header("Location: ".str_replace("h=","#",$domainURL.$_SERVER['REQUEST_URI']));
					}
				}
			break;
			case 'media':
         case 'mediaFile':
			case 'mediaStream'://errorLogArray($qstr);
				#mediaDefSetup(); - done in _setup.php now //make sure media definitions are available
				//see if passed query string is asking to open a media file
				if(strpos($qstr,'m|')===0 || strpos($qstr,'md|')===0 || strpos($qstr,'mpd|')===0 || strpos($qstr,'mpv|')===0){
					$qstr=explode("|",$qstr); $mID=intval($qstr[1]);
					//route according to normal media link, or purchased media link
					if($qstr[0]=='mpv'){$skipApproved=1; $qstr[0]='m';}
					if($qstr[0]=='m'||$qstr[0]=='md'){
						if($qstr[2]){$table=alphaNumOnly($qstr[2],"\_",1,1);}elseif(!$table){$table='_media_uploads';} //set the correct table
					}elseif($qstr[0]=='mpd'){ #error_log('check access');
						$skipApproved=1;
						//check to make sure the requested order exists
						$mpRes=processDB('query',"SELECT * FROM `_estore_transactions` WHERE `id`=".intval($qstr[2])." LIMIT 1");
						if(processDB('rowCt',$mpRes)==0){return "\nalert('Sorry, the requested order was not found.');";}else{$mpRow=processDB('assoc',$mpRes);}
						if(accessData('accountMediaBlockOption') && intval($mpRow['acctID']) && @processDB('queryRowCt',"SELECT `id` FROM `_usracts` WHERE `id`=".intval($mpRow['acctID'])." AND `".escapeString(accessData('accountMediaBlockOption'))."`=1")>0){
							return "\nalert('Sorry, the requested media could not be played.');";
						}
						//next, make sure the requested video actually appears in this order
						$mpItems=unserialize($mpRow['items']); $mpFound=0; $mpAccessDays=$_SESSION['masterPrefs']['streamAccessDays'];
						foreach($mpItems as $mpItem){
                     if($mpItem['id']==$mID){$mpFound=1;$mpAccessDays=$mpItem['streamAccessDays'];break;}
                  }
						if($mpFound!=1){return "\nalert('Sorry, the requested media link was not found.');";} #error_log('access length: '.$mpAccessDays);
						//make sure the requested link has not expired
						if($mpAccessDays){
							$endActive=strtotime(date("n/j/y",$mpRow['submitDate']))+($mpAccessDays*86400)+86399; //round to the END of the purchase day
							#$endActive=time()-30;//testing expiration
							$remainingDays=floor(($endActive-time())/86400); #error_log('remainingDays: '.$remainingDays);
							if($endActive<time()){return "\nalert('Sorry, this media link has expired.');";}
						}
						//if still here, set the $table and fetch the video
						$table='_estore_items'; 
                  //check if account login is required to see purchased media items - SMEI 11-25-24
                  if($_SESSION['sitePanels'][$table]['loginReq'] && $mpRow['acctID']){if(!acctFileAccessCheck($mpRow['acctID'],"media")){return;}}
					}
					//attempt to locate the media - either by id, or if mID is NOT in integer, assume its a path to a video file
					if(intval($mID)==0){
						$mRow=array('title'=>'','libfile_media'=>$mID);
					}else{
						$altDbOpen=accessData('altTableDbCheck','connect',$table); //connect to alternate database if needed
						$mRes=processDB('query',"SELECT * FROM `".$table."` WHERE ".($skipApproved?'':"`approved`='1' AND ")."`id`=".$mID." LIMIT 1");
						if(processDB('rowCt',$mRes)>0){$mRow=processDB('assoc',$mRes);}else{$mRow=0;}
						if($altDbOpen){connectDB();$altDbOpen=0;}
					}
					if($mRow){#errorLogArray($mRow);
                  //4-3-26 NFI - if ckType==mediaStream, we are checking for file downloads or full page media items from the /content/index.php script, so if this is a media item, and mediaPlaybackAsPage is not set, return here
                  if($ckType=='mediaStream' && !empty($mRow['isMedia']) && empty(accessData('mediaPlaybackAsPage'))){return;}
                  //4-14-23 MAS & 11-1-22 CGA - if this file is marked as loginRequired, and this table has login requirement option - 5-23-23 MAS - added $qstr[3]!='bps' to allow login bypass links
                  if($_SESSION['sitePanels'][$table]['loginReq'] && ($mRow['loginReq']||$mRow['acctID']) && $qstr[3]!='bps'){if(!acctFileAccessCheck($mRow['acctID'],"media")){return;}}
						#$mTitle=str_replace("'","",str_replace('"',"",convertFromHTML($mRow['title'],'UTF-8'))); //assume media titles are always UTF-8
						if(!empty($mRow['multiStreams']) && intval($qstr[3]??0)>0){
                     $mStreams=unserialize($mRow['multiStreams']);
                     foreach($mStreams as $mStream){
                        if($mStream['rID']==$qstr[3]){
                           $mTitle=str_replace("'","",str_replace('"',"",$mStream['title'])); //WHY USE convertFromHTML? - messes up special symbols like ®
                           $mFileSrc=$mStream['url']; 
                           break;
                        }
                     }
                  }else{
                     $mTitle=str_replace("'","",str_replace('"',"",$mRow['title'])); //WHY USE convertFromHTML? - messes up special symbols like ®
                     $mFileSrc=$mRow["libfile_media"]?$mRow["libfile_media"]:($mRow["myfile_media"]?$mRow["myfile_media"]:($mRow["libfile_1"]?$mRow["libfile_1"]:($mRow["myfile_1"]?$mRow["myfile_1"]:'')));
                  }
                  #if($qstr[0]=='mpd'){$mTitle=stringToDecimals(convertFromHTML($mTitle).($remainingDays?' ('.$remainingDays.' days remaining)':''));}
						$srcExt=!empty($mFileSrc)?strtolower(removeExt($mFileSrc,0,1)):"";
						$mHDW=$_SESSION['mediaDef']['videoHD']['dispW'];
						$mHDH=$_SESSION['mediaDef']['videoHD']['dispH'];
                  $S3=$_SESSION['sitePanels'][$table]['useS3']?1:0;
                  //4-15-26 TLC - update the media direct access count if requested
                  if($srcExt && strpos($_SESSION['mediaDef']['mediaPlayFormats'],$srcExt)!==false && $table=='_media_uploads' && !empty($_SESSION['sitePanels'][$table]['accessTrack']) && !empty($mRow['id'])){
                     processDB('query',"UPDATE `_media_uploads` SET `accessTrack`=`accessTrack`+1 WHERE `id`=".intval($mRow['id']));
                  }
						if($srcExt && strpos($_SESSION['mediaDef']['aPlayFormats'],$srcExt)!==false){
                     if(!empty(accessData('mediaPlaybackAsPage'))){
                        $src=$mFileSrc; $autostart=1; $html5player=1; $ret='pg'; $tp='audio'; $ttl=$mTitle;
                        require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/media_embed.php');exit;
                     }else{
							   return "\ntop.mp('".$mFileSrc."','".str_replace("'","&rsquo;",$mTitle)."',0,0,2,0,".$S3.");"; 
                     }
						}elseif($srcExt && strpos($_SESSION['mediaDef']['vPlayFormats'],$srcExt)!==false){
							#if(isAppleDevice() || isAndroidDevice()){generateVideoStream($mFileSrc);} //if NOT ckType=='media', and this is a mobile device, begin direct playback here - DONT USE - always run through media_embed for access control
                     $vHD=checkVideoHD($mFileSrc);
                     if(!empty(accessData('mediaPlaybackAsPage'))){
                        $src=$mFileSrc; $autostart=1; $html5player=1; $ret='pg'; $tp='video'; $ttl=$mTitle; $wt=$mHDW; $ht=$mHDH;
                        require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/media_embed.php');exit;
                     }else{
                        //create encoded filepath and open overlay
                        $mLink=strpos($mFileSrc,'_media_uploads')===false?$mFileSrc:basename(dirname($mFileSrc)).'/'.basename($mFileSrc); #$mLink=stringToDecimals($mLink);
                        $mLink='enc|'.encryptData(accessData('encstr'),$mLink,1);
                        if($qstr[0]=='mpd'){$mTitle=stringToDecimals(convertFromHTML($mTitle).($remainingDays?' ('.$remainingDays.' days remaining)':''));}
                        return "\ntop.mp('".$mLink."','".str_replace("'","&rsquo;",$mTitle)."',0,0,".$vHD.",0,".$S3.");"; //auto-setting the last parameter to 0 to disallow page hash update
                     }
						}elseif($srcExt!=""){
							//if there is a file, but its not a media file, reroute to access a file
							$_SERVER['QUERY_STRING']=urlencode(base64_encode('f'.($qstr[0]=='md'?'d':'').'|'.$mID.'|'.$table));
							return directAccessCk('file');
						}elseif(!empty($mRow["embedCode"]) && $ckType=='media'){
							//prep the embeded URL for display below
							$mediaURL=explode('src=',$mRow["embedCode"]);
							$mediaURL=explode(' ',$mediaURL[1]);
							$mediaURL=str_replace('&quot;','',str_replace('"','',$mediaURL[0]));
							//make sure the video is set to autoplay in the overlay
							$mediaURL=str_replace('autoplay=0','autoplay=1',$mediaURL);
							$mediaURL=str_replace('pauseFirstStep=1','pauseFirstStep=0',$mediaURL); //remove start paused code for understand.com media items (tristatebrainspine.com site)
							//do any youtube, vimeo or facebook video specific code tweaks
							if(strpos($mediaURL,'youtu')!==false||strpos($mediaURL,'vimeo')!==false||strpos($mediaURL,'facebook')!==false){
								//double check for autoplay argument
								if(strpos($mediaURL,'autoplay=1')===false){$mediaURL.=(strpos($mediaURL,'?')===false?'?':'&'.(strpos($mediaURL,'vimeo')!==false?'amp;':'')).'autoplay=1';}
								//add cookie privacy if needed - MAS 10/29/19
								if(GDPRrules('YouTubeNoCookie')){$mediaURL=str_replace('youtube.com','youtube-nocookie.com',$mediaURL);}
								//add control height for youtube overlays
								#if(strpos($mediaURL,'youtu')!==false){$mHDH+=30;}
							}else{ //if not a youtube, vimeo or facebook video, and if the embed code has its own width and height values, use those for overlay sizing
								if(strpos($mRow["embedCode"],'width="')!==false && strpos($mRow["embedCode"],'height="')!==false){
									$emWidth=explode('width="',$mRow["embedCode"],2); $emWidth=explode('"',$emWidth[1],2); $mHDW=$emWidth[0];
									$emHeight=explode('height="',$mRow["embedCode"],2); $emHeight=explode('"',$emHeight[1],2); $mHDH=$emHeight[0];
								}
							}
                     if(!empty(accessData('mediaPlaybackAsPage'))){ //wait for footer-standard.php directAccessCk('media',0) call - media page setup is not configured for embed code based media records
                        //$src=$mFileSrc; $autostart=1; $html5player=1; $ret='pg'; $tp='video'; $ttl=$mTitle; $wt=$mHDW; $ht=$mHDH;
                        //require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/media_embed.php');exit;
                     }else{
                        return "\ntop.openOverlay('".(strpos(strtolower($mRow["embedCode"]),'iframe')!==false?'iframe':'swf')."','".$mTitle."','".$mediaURL."',".$mHDW.','.$mHDH.",'');";
                     }
                  }
					}
				}
			break;
			case 'file': 
				//see if passed query string is asking to download a file
				if(strpos($qstr,'f|')===0 || strpos($qstr,'fd|')===0 || strpos($qstr,'ftk|')===0){ #error_log('file download');
					#require_once($_SERVER['DOCUMENT_ROOT']."/_libs/file_download.php");
					require_once($libsPath."file_download.php");
					if(strpos($qstr,'ftk|')===0){downloadFile($qstr); exit;} //if a tracked download was requested, immediately pass the entire query string to the downloadFile function and exit
					#$fID=substr($qstr,2);
					$qstr=explode("|",$qstr);
					$fID=intval($qstr[1]);
					//set the correct table - default to file_uploads if it exists, otherwise assume media_uploads
					if(!empty($qstr[2]) && table_exists(alphaNumOnly(trim($qstr[2]),"\_",1,1))){$table=alphaNumOnly(trim($qstr[2]),"\_",1,1);}
               if(empty($table)){$table=table_exists('_file_uploads')?'_file_uploads':'_media_uploads';}
					
					//check to see if access tracking is setup for this table - NOTE WE ASSUME THE FILE IS IN THE libfile_1 COLUMN
					#### 9-15-21 THIS NEEDS TO BE UPDATED TO ALSO OBEY THE DOWNLOAD ACCESS DAYS BELOW, RATHER THAN BYPASS HERE ####
					if($table && @$_SESSION['sitePanels'][$table]['accessTrack']){
						downloadFile('tbfl|'.$table.'|'.intval($fID).'|'.($qstr[3]?$qstr[3]:'libfile_1').'|accessTrack',0,0,'','',($qstr[0]=='fd'?1:0)); exit;
					}
					
					//connect to alternate database if needed
					$altDbOpen=accessData('altTableDbCheck','connect',$table);
					$fRes=processDB('query',"SELECT * FROM `".$table."` WHERE ".(($skipApproved||$table=='_newsletters')?'':"`approved`=1 AND ")."`id`=".$fID." LIMIT 1");
					if(processDB('rowCt',$fRes)>0){@$fRow=processDB('assoc',$fRes);}else{$fRow=0;}
					if($altDbOpen){connectDB();$altDbOpen=0;}
					if($fRow){
                  //4-14-23 check for account only file access
                  if($_SESSION['sitePanels'][$table]['loginReq'] && ($fRow['loginReq']||$fRow['acctID'])){if(!acctFileAccessCheck($fRow['acctID'],"file")){return;}}
                  //9-15-21 DBH - retrieve extra tilda separated parameters if available - if only a single value was provided, it will be an alternate column value and be the first item in the array
						$fSrcData=$qstr[3]?explode('~',$qstr[3]):array(); #errorLogArray($fSrcData); exit;
						//9-17-21 DBH - if a 4th parameter is available in the fSrcData array, and the current table is _estore_items, assume this parameter is an order record ID and look for a custom expire in this order
						if($fSrcData[3] && intval($fSrcData[3])>0 && $table=='_estore_items'){
							$oRow=processDB('queryAssoc',"SELECT * FROM `_estore_transactions` WHERE `id`=".intval($fSrcData[3])." LIMIT 1");
							if($oRow['accessDays']){$fRow['accessDays']=$oRow['accessDays'];}//any particular access day length set in this order itself - if available - supercedes global timing
						}
						//set acessDays variable here, using either access days value stored with this item row if available, or master access days
						$masterAccessDays=$_SESSION['masterPrefs']['downloadAccessDays']?intval($_SESSION['masterPrefs']['downloadAccessDays']):0;
						$accessDays=$fRow['accessDays']?intval($fRow['accessDays']):$masterAccessDays;
						//always use the longest download window if specified
						if(accessData('useGreatestAccessDays') && $masterAccessDays > $accessDays){$accessDays=$masterAccessDays;}
						//if a timestamp was provided and we are restricting download access to a certain number of days, check for access expiration here
						if($fSrcData[2] && $accessDays && (intval($fSrcData[2])+($accessDays*86400))<time()){
							die('<h3 style="text-align:center;padding-top:80px;font-family:sans-serif;color:#770000;">Sorry, your access to this download has expired.</h3>');
						}
						//8-28-21 DBH - check for record with multiple remote files and select the appropriate file
						if($fSrcData[1]){//tilda separates the rID value for the file we want from the column name in a multiple file column
							$dl=unserialize($fRow[$fSrcData[0]?$fSrcData[0]:'multiFiles']);//assume the column name is multiFiles if no col name was provided
							foreach($dl as $d){#errorLogArray($d);
								if($d['rID']==$fSrcData[1]){
									$dlSrc=trim($d['url']);
									$altName=str_replace(" ","_",trim($d['title']));
									break;
								}
							}
						}else{
							//determine the source - use the provided column if available - otherwise check for standard columns
							$fSrcCol=$altColumn?$altColumn:($fSrcData[0]?$fSrcData[0]:"");
							if(!$fSrcCol){
								$ckCols=array('libfile_file','myfile_file','libfile_1','myfile_1','libfile_media');
								foreach($ckCols as $cCol){if($fRow[$cCol]){$fSrcCol=$cCol;break;}}
							}
							if(!$fSrcCol){die('<h3 style="text-align:center;padding-top:80px;font-family:sans-serif;color:#770000;">Sorry, the requested file could not be found.</h3>');}
							$dlSrc=$fRow[$fSrcCol];
							$altName="";
						}
						downloadFile($dlSrc,0,0,'',$altName,($qstr[0]=='fd'?1:0)); exit;
					}
				}
			break;
			case 'form':
				//see if passed query string is asking to display a form (or a form preview) - NOTE that forms are now usually accesed via form title URL, though this method will still work as well
				if(strpos($qstr,'fm|')===0||strpos($qstr,'fp|')===0){
					$fID=substr($qstr,3);
					header('Location: '.$domainURL.'/forms/?'.urlencode(base64_encode('fID='.$fID.(strpos($qstr,'fp|')===0?'&pv':''))));
				}
			break;
			case 'userID':
				//see if we were sent a user row ID value - simply return the rowID or 0 if not found
				if(strpos($qstr,'uID|')===0){
					$uID=intval(substr($qstr,4));
					if(!$table){$table='_users';}
					@$uRes=processDB('query',"SELECT * FROM `".$table."` WHERE ".($skipApproved?'':"`approved`=1 AND ")."`id`=".$uID." LIMIT 1");
					if(@processDB('rowCt',$uRes)>0){return $uID;} //we've verified that this user account exists, so return the userID
				}
				//if we failed to return a userID above, return 0 here
				return 0;
			break;
		}
	}
}

function acctFileAccessCheck($acctID=0,$type="file"){
   if(!$_SESSION['usract']['id']){ //no account - the ope message here is just in case the checkAcctLogin doesn't redirect as expected to the account login page
      checkAcctLogin(1); $ope='<h4>You must be logged in to access this '.$type.'.</h4><p>Please <a href="javascript:void(0);" onclick="showPopDiv(\'ac\',\'\',\'acct\',\'overview\');">click here</a> to log into your account.</p></div>';
   }elseif($acctID && $acctID!=$_SESSION['usract']['id'] && (!customVarSetup('allAccessAcct') || $_SESSION['usract']['id']!=customVarSetup('allAccessAcct'))){ //wrong account - allAccessAcct added for MAS 4-14-23
      $ope='<h4>The current account does not have permission to acccess this '.$type.'.</h4><p>Please <a href="javascript:void(0);" onclick="fileAccessLoAcctReload();">click here</a> to log into the correct account.</p>
      <script>function fileAccessLoAcctReload(){$.get("/content/pages/account.php",{p:1,ajax:1,rt:\'logout\'},function(){top.location.reload();});}</script>';
   }
   if($ope){#error_log($type.'AccessChecked: '.$GLOBALS[$type.'AccessChecked']);
      if($GLOBALS[$type.'AccessChecked']){return 0;} $GLOBALS[$type.'AccessChecked']=1;  //set this value to stop the file check function from running again via call from the footer include below if applicable
      require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/header.php"); 
      print '<div id="fileAccessAcctReqAlert" style="padding:20px 10px;margin:20px auto;max-width:550px;background:#fcfcfc url(/_images/shared/crosshatch-med-2.png);border:2px solid #ddd;border-radius:5px;text-align:center;">'.$ope.'</div>';
      require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/footer.php"); 
      exit;
   }
   return 1; //file is OK to use
}

//function to immediately output a video stream directly to the browser
function generateVideoStream($relPath){
	if(strpos($relPath,'/_uploads/')!==false){ //ONLY allow output of files from the _uploads folder
		#$domainURL='http'.(httpsURL()?'s':'').'://'.(accessData('wwwPrefix')=='required'?'www.':'').$_SERVER['HTTP_HOST'];
		$file = $_SERVER['DOCUMENT_ROOT'].$relPath;
		if(file_exists($file)){ //make sure the file exists before continuing
			//generate a direct output of the requested video ONLY if the hideMediaSource variable is set
			if(!@accessData('hideMediaSource')){
				header('Location: '.siteHostURL().$relPath);
			}else{
				if(ini_get('zlib.output_compression')){ini_set('zlib.output_compression', 0);} //make sure this outut isnt compressed... not sure if this matters here
				$fp 	  = fopen($file, 'rb');
				$size   = filesize($file); // File size
				$length = $size;           // Content length
				$start  = 0;               // Start byte
				$end    = $size - 1;       // End byte
				header('Content-type: video/mp4');
				header("Accept-Ranges: 0-$length");
				if (isset($_SERVER['HTTP_RANGE'])) {
					$c_start = $start;
					$c_end   = $end;
					list(, $range) = explode('=', $_SERVER['HTTP_RANGE'], 2);
					if (strpos($range, ',') !== false) {
						header('HTTP/1.1 416 Requested Range Not Satisfiable');
						header("Content-Range: bytes $start-$end/$size");
						exit;
					}
					if ($range == '-') {
						$c_start = $size - substr($range, 1);
					}else{
						$range  = explode('-', $range);
						$c_start = $range[0];
						$c_end   = (isset($range[1]) && is_numeric($range[1])) ? $range[1] : $size;
					}
					$c_end = ($c_end > $end) ? $end : $c_end;
					if ($c_start > $c_end || $c_start > $size - 1 || $c_end >= $size) {
						header('HTTP/1.1 416 Requested Range Not Satisfiable');
						header("Content-Range: bytes $start-$end/$size");
						exit;
					}
					$start  = $c_start;
					$end    = $c_end;
					$length = $end - $start + 1;
					fseek($fp, $start);
					header('HTTP/1.1 206 Partial Content');
				}
				header("Content-Range: bytes $start-$end/$size");
				header("Content-Length: ".$length);
				$buffer = 1024 * 8;
				set_time_limit(0);
				while(!feof($fp) && ($p = ftell($fp)) <= $end) {
					if ($p + $buffer > $end) {
						$buffer = $end - $p + 1;
					}
					echo fread($fp, $buffer);
					flush();
				}
				fclose($fp);
			}
		}
	}
	exit; //always exit the script here - this is expected if functioning correctly, and may help avoid issues if not functioning correctly
}

//created for NFI 3-3-25
function gallerySortByTitle($imgGal){
   $gallery=array(); $gallerySort=array(); $keySfx=rand(1009000,9999999);
   foreach($imgGal as $ik => $i){
      $i['ordKey']=$ik.'_'.$keySfx;
      $gKey=removeExt(basename($i['image']??"99999999"),1).'_';
      while(array_key_exists($gKey,$gallery)){$gKey.='_';}
      $gallerySort[$gKey]=$i;
   }
   ksort($gallerySort,SORT_NATURAL); #errorLogArray($gallerySort); #SORT_NUMERIC
   foreach($gallerySort as $i){
      $gallery[$i['ordKey']]=$i;
   }
   return $gallery;
}

//function to setup various galleries
function setupGalleries($step=0,$table='_gallery_uploads',$gID=0,$genImgs=0,$sglTitle="",$ordByTitle=0){ #error_log('setupGalleries');
 	$gHTML=''; $tblVars=explode('_col_',$table);
	$gAllRecs=(intval($gID)==0&&strlen($gID)>0)||count($tblVars)>1?1:0; //set a variable indicating whether or not all records in this table are part of a single gallery (or all records with a certain column value)
	$altDbOpen=accessData('altTableDbCheck','connect',alphaNumOnly($tblVars[0],"\_",1,1));
	//setup hidden divs for all approved galleries
	$gRes=processDB('query',"SELECT * FROM `".alphaNumOnly($tblVars[0],"\_",1,1)."` WHERE ".(intval($gID)>0?"`".($tblVars[1]?alphaNumOnly($tblVars[1],"\_",1,1):"id")."`=".intval($gID)." AND ":"").($gAllRecs?"`myimg_1`!='' AND ":'')."`approved`=1".($gAllRecs?" ORDER BY `dispOrder` ASC":''));
	if($altDbOpen){connectDB();$altDbOpen=0;}
	$gTotalRows=processDB('rowCt',$gRes); $gRowCt=0; #error_log('gTotalRows='.$gTotalRows);
	//route according to setup step
	switch($step){
		case 'JS': 
			while($gRow=processDB('assoc',$gRes)){
				$gEleID=$table.(!$gAllRecs?$gRow['id']:$gID);
				$gHTML.='lk_'.$gEleID.'=$(".gal_'.$gEleID.'");'." if(lk_".$gEleID.".length){Shadowbox.setup(lk_".$gEleID.
				",{gallery:'gal_".$gEleID."',slideshowDelay:".(@$_SESSION['masterPrefs']['galleryPause']?$_SESSION['masterPrefs']['galleryPause']:4).",continuous:true});\n";
				$gHTML.="gc_".$gEleID."=$('#gal_".$gEleID."Div a');/*Shadowbox.open(gc_".$gEleID."[0]);*/}\n";
				if($gID=='table'){break;} //only ONE link setup is required if this is a single gallery comprised of all records in this table
			}
		break;
		case 'HTML':
			while($gRow=processDB('assoc',$gRes)){$gRowCt++;
				$gEleID=$table.(!$gAllRecs?$gRow['id']:$gID);
				if(!$gAllRecs||$gRowCt==1){$gHTML.='<div style="display:none;" id="gal_'.$gEleID.'Div">'."\n";}
				#if(!$gAllRecs){$gallery=unserialize($gRow["galleryData"]);}else{$gallery=array(array('image'=>$gRow['myimg_1'],'title'=>($gRow['title']?$gRow['title']:$gRow['description'])));}
				$gallery=!$gAllRecs?unserialize($gRow["galleryData"]):array(array('image'=>$gRow['myimg_1'],'title'=>($gRow['title']?$gRow['title']:$gRow['description'])));
            if($ordByTitle){$gallery=gallerySortByTitle($gallery);} //added 3-3-25 for NFI
            //setup gallery items - get all of the images for the photo gallery
				foreach($gallery as $item){
					//make sure an actual image file is available
					if(!empty($item['image'])){
						if(strpos($_SESSION['mediaDef']['imageFormats'],strtolower(removeExt($item['image'],0,1)))!==false){
							$gQual=$_SESSION['mediaDef']['galleries']['quality']??85;
							$gMaxW=$_SESSION['mediaDef']['galleries']['maxW']??1200;
							$gMaxH=$_SESSION['mediaDef']['galleries']['maxH']??860;
							$gUseSrc=$_SESSION['mediaDef']['galleries']['usesrc']??0; #error_log('genImgs: '.$genImgs.', gUseSrc: '.$gUseSrc); //7-24-24 NFI - use source images if requested
							//only generate the overlay images now if requested, otherwise they will be generated dynamically as needed
							if($gUseSrc==1){ //7-24-24 NFI - allow source images for overlay use
                        $gImgURL=$item['image'];
                     }elseif($genImgs==1){
								$gImgURL=imageOutput(array('src'=>$item['image'],'output'=>'returnURL','outputFolder'=>'overlay','maxW'=>$gMaxW,'maxH'=>$gMaxH,'quality'=>$gQual));
							}else{
								$gImgURL="/_generateImage.jpg?output=saveDirect&outputFolder=overlay&maxW=".$gMaxW."&maxH=".$gMaxH."&quality=".$gQual."&cropToW=0&cropToH=0&noEnlarge=1&src=".$item['image'];
							}
							$gHTML.='<a title="<span style=\'font-size:13px;\'>'.str_replace('"',"'",($sglTitle?$sglTitle:$item['title'])).'</span>" class="gal_'.$gEleID.'" href="'.$gImgURL.'">image</a>'."\n";
						}
					}
				}
				if(!$gAllRecs||$gRowCt==$gTotalRows){$gHTML.='</div>'."\n";}
			}
		break;
	}
	//return all generated gallery JS or HTML code
	return $gHTML;
}

function array_push_before($src,$in,$pos){
	$R=array();
    if(is_int($pos)) $R=array_merge(array_slice($src,0,$pos), $in, array_slice($src,$pos));
    else{
        foreach($src as $k=>$v){
            if($k==$pos)$R=array_merge($R,$in);
            $R[$k]=$v;
        }
    }return $R;
}

function array_push_after($src,$in,$pos){
	$R=array();
    if(is_int($pos)) $R=array_merge(array_slice($src,0,$pos+1), $in, array_slice($src,$pos+1));
    else{
        foreach($src as $k=>$v){
            $R[$k]=$v;
            if($k==$pos)$R=array_merge($R,$in);
        }
    }return $R;
}

//create an array of email parts - used for reading and parsing email content
function em_create_part_array($struct) {
   if ($struct->parts && sizeof($struct->parts) > 0) {    // There some sub parts
       foreach ($struct->parts as $count => $part) {#errorLogArray($part);
         em_add_part_to_array($part, ($count+1), $part_array);
       }
   }else{    // Email does not have a seperate mime attachment for text
       $part_array[] = array('part_number' => '1', 'part_object' => $struct);
   }
  return $part_array;
}

//sub function for em_create_part_array(). Only called by em_create_part_array() and itself. 
function em_add_part_to_array($obj, $partno, & $part_array) {# errorLogArray($obj);
   $part_array[] = array('part_number' => $partno, 'part_object' => $obj);
   if ($obj->type == 2) { // Check to see if the part is an attached email message, as in the RFC-822 type
       //print_r($obj);
       if ($obj->parts && sizeof($obj->parts) > 0) {    // Check to see if the email has parts
           foreach ($obj->parts as $count => $part) {
               // Iterate here again to compensate for the broken way that imap_fetchbody() handles attachments
               if (sizeof($part->parts) > 0) {
                   foreach ($part->parts as $count2 => $part2) {
                     em_add_part_to_array($part2, $partno.".".($count2+1), $part_array);
                   }
               }else{    // Attached email does not have a seperate mime attachment for text
                   $part_array[] = array('part_number' => $partno.'.'.($count+1), 'part_object' => $obj);
               }
           }
       }else{    // Not sure if this is possible
           $part_array[] = array('part_number' => $prefix.'.1', 'part_object' => $obj);
       }
   }else{    // If there are more sub-parts, expand them out.
       if ($obj->parts && sizeof($obj->parts) > 0) {
           foreach ($obj->parts as $count => $p) {
            em_add_part_to_array($p, $partno.".".($count+1), $part_array);
           }
       }
   }
}

/*function basicCurlCall($goURL){
	$ch = curl_init(); // create a new cURL resource
	curl_setopt($ch, CURLOPT_URL, $goURL); // set URL and other appropriate options
	curl_setopt($ch, CURLOPT_HEADER, 0);
	curl_exec($ch); // grab URL and pass it to the browser
	curl_close($ch); // close cURL resource, and free up system resources
}*/

function basicCurlCall($goURL,$retString=0,$noWait=0){
	$ch = curl_init(); // create a new cURL resource
	curl_setopt($ch, CURLOPT_URL, $goURL); // set URL and other appropriate options
	curl_setopt($ch, CURLOPT_HEADER, 0);
	if($noWait){curl_setopt($ch, CURLOPT_TIMEOUT_MS, 10);} //this is intended to make this call asyncronous by timing out instead of waiting for a response - 1/13/23 TLCHR
	if($retString){curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);} //call data will be returned as a string rather than direct output
   $response = curl_exec($ch); // grab URL and pass it to the browser
	curl_close($ch); // close cURL resource, and free up system resources
	if($retString){return $response;}
}


//server side variable post
#$optional_headers is a string containing additional HTTP headers that you would like to send in your request.
#data variables can be prepared using http_build_query( array $formdata [, string $numeric_prefix [, string $arg_separator ]] )
function do_post_request($url, $data, $optional_headers=0){
     $params = array('http' => array('method' => 'POST','content' => $data));
     if($optional_headers!==0){$params['http']['header'] = $optional_headers;}
	  $ctx = stream_context_create($params);
     $fp = @fopen($url, 'rb', false, $ctx);
     #if(!$fp){throw new Exception("Problem with $url, $php_errormsg");}
     $response = @stream_get_contents($fp);
     #if($response === false){throw new Exception("Problem reading data from $url, $php_errormsg");}
     return $response;
}

//output a PDF file using dompdf - https://github.com/dompdf/dompdf/wiki - updated to dompdf .08
function outputDOMPDF($getHTML,$outputName="",$outputType="stream",$basePath="",$footer="all",$orientation="portrait",$maxExecTime=30,$maxMemory=96,$footerFontSize=7,$altPaperSize=""){ 
	#error_log('outputDOMPDF, outputName: '.$outputName.', outputType: '.$outputType.', basePath: '.$basePath);
   if(!$footer){$footer='all';}
   if(!$orientation){$orientation='portrait';}
	//reduce php execution times in case this PDF output has problems - this will *hopefully* help avoid big fat server loads that drag on
	if(intval($maxExecTime)==0){$maxExecTime=30;}
	ini_set('max_execution_time',$maxExecTime);
	if(intval($maxMemory)==0){$maxMemory=96;}
	adjustMemoryLimit($maxMemory);//ini_set('memory_limit',$maxMemory.'M');
	error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED); //this will supress the annoying DOMPDF 'continue' vs 'break' error messages
	#ini_set('max_input_time','260');
	$_SESSION['buildingPDF']=1;
	//import and evaluate script content if getHTML is a filepath
	if(strpos($getHTML,'/')===0){
		//$html = basicCurlCall($getHTML);
		ob_start();
		/*eval(" ?>".file_get_contents($_SERVER['DOCUMENT_ROOT'].$getHTML)."<?php ");*/ # eval() is bad for security, so really only completed HTML should be provided
		file_get_contents($_SERVER['DOCUMENT_ROOT'].$getHTML);
		$html=ob_get_clean();
	}else{
		$html=$getHTML;
	}
	$html = preg_replace( '/>\s+</', '><', $html ); //seems to fix a new bug with space in <head> tag -> https://github.com/barryvdh/laravel-dompdf/issues/389
   //instantiate DOMPDF and generate document
	#require_once(accessData('composer').'vendor/dompdf/dompdf/autoload.inc.php');
	require_once(accessData('composer').'vendor/dompdf/dompdf-2.0.3/autoload.inc.php'); //note - this version is not actually managed by composer
	$dompdf = new \Dompdf\Dompdf();
	$dompdf->setBasePath($_SERVER['DOCUMENT_ROOT'].$basePath);
	$dompdf->setPaper($altPaperSize?$altPaperSize:'letter',$orientation);
	$dompdf->set_option('isPhpEnabled',0); //use code below to add page footer info instead of inline PHP - reduces security risks
	$dompdf->set_option('isRemoteEnabled',1); //needed to retrieve PDF images via their URLs
	$dompdf->set_option('defaultFont','sans-serif'); //serif is default
	#$dompdf->set_option('chroot',$_SERVER['DOCUMENT_ROOT'].'/_uploads/');
	//$dompdf->set_option('logOutputFile',$_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/dompdflog.html'); //needed to retrieve PDF images via their URLs
   //$dompdf->set_option('isHtml5ParserEnabled',1);
	//$dompdf->set_option('isJavascriptEnabled',0);
	//$dompdf->set_option('dpi',96); //96 is the default
	$dompdf->set_option('tempDir',$_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp');
	$dompdf->loadHtml($html);
	$dompdf->render();

/*$options = new Options();
$options->set('defaultFont', 'Courier');
$dompdf = new Dompdf($options);

$options = $dompdf->getOptions();
$options->setDefaultFont('Courier');
$dompdf->setOptions($options);

   /*
   $pdf->setOptions(new Dompdf\Options([
      // runtime options
      "isRemoteEnabled" => true,
      // debug options
      "logOutputFile" => "log.html",
      "debugPng" => false, // extra messaging
      "debugKeepTemp" => false, // don't delete temp files
      'debugCss' => false, // output Style parsing information and frame details for every frame in the document
      'debugLayout' => false, // draw boxes around frames
      'debugLayoutLines' => false, // line boxes
      'debugLayoutBlocks' => false, // block frames
      'debugLayoutInline' => false, // inline frames
      'debugLayoutPaddingBox' => false // padding box
  ]));
  */

	if($footer!='none'){
		//add page footer data here to avoid need for inline PHP rendering
		#$fontMetrics=new \Dompdf\FontMetrics();
		#$font = Font_Metrics::get_font("helvetica", "bold");
		#$font = $dompdf->get_canvas()->fontMetrics->getFont('helvetica','normal');
		#$font = $fontMetrics->getFont('helvetica','normal');
		$font=""; //cant figure out how to access Font Metrics from here, but appears to work with empty $font variable
		//setup footer text
		$footerText="";
		$footerData=explode('|',$footer);
		$footer=strtolower($footerData[0]);
		#if($footer=='custom'){$footerText=$footerData[1];}
		if(strpos($footer,'custom')!==false){$footerText=$footerData[1];}
		else{
			$ftTitle=$_SESSION['masterPrefs']['pdfFooterTitle']?$_SESSION['masterPrefs']['pdfFooterTitle']:($_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle']);
			$footerText=(strpos($footer,'nocopy')!==false?"":"© ".@date("Y",time())." ".$ftTitle.", All Rights Reserved.").
			(strpos($footer,'nocreate')!==false?"":"  ".($footer=='page_download'?"Downloaded from ".$_SERVER['HTTP_HOST']." on":"Created on")." ".date("n/j/y",time()).(strpos($footer,'nocopy')!==false?'':'.'));
		}
		//output the footer - page numbering and text
		if(strpos($footer,'nopage')===false||$footer=='pagenumonly'){$dompdf->get_canvas()->page_text(552, 760, "page {PAGE_NUM}", $font, $footerFontSize, array(0,0,0));}
		if($footer!='pagenumonly'){$dompdf->get_canvas()->page_text(34, 760, $footerText, $font, $footerFontSize, array(0,0,0));}
	}
	
	//route the generated PDF content
	switch($outputType){
		case 'stream': //force download as an attachment
			$dompdf->stream($outputName); #stream($outputName,array("Attachment"=>1,"compress"=>0));
		break;
		case 'inline': //allow browser to open inline
			$dompdf->stream($outputName,array("Attachment"=>0));
		break;
		case 'file': //save as a local file if the outputName is a path string
      case 'encryptfile': //encryptfile and directory processing added 1/13/23 - TLCHR
			$pdfDocString=$dompdf->output();
			$pdfSavePath=strpos($outputName,'/')!==false?str_replace('/RT/',$_SERVER['DOCUMENT_ROOT'].'/',$outputName):$_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/'.$outputName; #error_log('output file and save: '.$pdfSavePath);
         if(strpos($pdfSavePath,'/_uploads/')!==false){ //ONLY save files into the /_uploads/ directory
            if(strpos($pdfSavePath,'/_source/')!==false && !is_dir(dirname(dirname($pdfSavePath)))){mkdir(dirname(dirname($pdfSavePath)),accessData('uploadPerms'));}
            if(!is_dir(dirname($pdfSavePath))){mkdir(dirname($pdfSavePath),accessData('uploadPerms'));}
            file_put_contents($pdfSavePath, $pdfDocString);
            if($outputType=='encryptfile'&&(accessData('fileEncstr')||$_SESSION['maPswd'])){ #error_log('encrypt output file'); //1-13-23 TLCHR - add option to encrypt resulting PDF file
               adjustMemoryLimit(256); //increase memory size for encryption process
               $encryptKey = accessData('fileEncstr')?accessData('fileEncstr'):$_SESSION['maPswd'];
               if(encryptFile($pdfSavePath, $encryptKey, $pdfSavePath.'.enc')){
                  chmod($pdfSavePath.'.enc',0644); //setup correct permissions on the uploaded file
                  unlink($pdfSavePath); //remove the temp file
               }
            }
         }
		break;
	}
	$_SESSION['buildingPDF']=0;
}

function makeMultipleTwo($value){
	if($value % 2){return $value-1;}else{return $value;}
}

function return_bytes($val) {
    $val = trim($val);
    $last = strtolower($val[strlen($val)-1]);
    switch($last) {
        // The 'G' modifier is available since PHP 5.1.0
        case 'g':
            $val *= 1024;
        case 'm':
            $val *= 1024;
        case 'k':
            $val *= 1024;
    }
    return $val;
}

## RESOURCES & DISCUSSIONS FOR SETTING UP STRONG DATA & FILE ENCRYPTION  ##

//https://github.com/defuse/php-encryption - POSSIBLY EVENUALLY USE THIS LIBRARY FOR SERVER SIDE AT-REST ENCRYPTION - REQUIRES PHP 5.6 +
//https://paragonie.com/white-paper/2015-secure-php-data-encryption
//https://paragonie.com/blog/2015/05/if-you-re-typing-word-mcrypt-into-your-code-you-re-doing-it-wrong
//https://paragonie.com/blog/2015/05/using-encryption-and-authentication-correctly
//https://paragonie.com/blog/2015/04/secure-authentication-php-with-long-term-persistence

//OPENSSL ENCRYPT/DECRYPT FUNCTIONS

function sslEncode($startVal){
	$sslDir=accessData('sslKeysDir')?accessData('sslKeysDir'):$_SERVER['DOCUMENT_ROOT'].'/_admin/_security/_txt/';
	//check to see that ssl encode files are available
	if(!file_exists($sslDir."pub.txt")){return 0;}
	//setup the openSSL public key, encrypt the string, and release the key
	$pubKey = openssl_get_publickey(file_get_contents($sslDir."pub.txt"));
	openssl_public_encrypt($startVal,$endVal,$pubKey);
	openssl_free_key($pubKey);
	//base64 encode the result for easier transmission if needed
	return base64_encode($endVal);
}

function sslDecode($startVal,$pswd){
	$sslDir=accessData('sslKeysDir')?accessData('sslKeysDir'):$_SERVER['DOCUMENT_ROOT'].'/_admin/_security/_txt/';
	//check to see that ssl decode files are available
	if(!file_exists($sslDir."pme.txt")||!file_exists($sslDir."slt.txt")){return 0;}
	$hashPswd=hashValue($pswd,file_get_contents($sslDir."slt.txt"));
	//retrieve the encrypted pkey
	if(!$pKey=decryptData($hashPswd,file_get_contents($sslDir."pme.txt"))){return 0;}
	//setup the openSSL pkey
	if(!$privateKey=openssl_get_privatekey($pKey)){return 0;}
	//attempt to decode a test encryption, and if it works then get all info from database
	//$dTest=file_get_contents($sslDir."tst.txt");
	@openssl_private_decrypt(base64_decode($startVal),$endVal,$privateKey);
	@openssl_free_key($privateKey);
	return $endVal;
}

//ENCRYPTION/DECRYPTION functions
//https://security.stackexchange.com/questions/184305/why-would-i-ever-use-aes-256-cbc-if-aes-256-gcm-is-more-secure
//https://www.zimuel.it/blog/authenticated-encrypt-with-openssl-and-php-7-1 -> WHY to use AES GCM encryption - encryption plus authentication - update to this method once all sites are on PHP 7.1 or higher, GCM is ONLY available with php 7.1
function encryptDecrypt($dir,$key,$value,$useFixedIV=0,$useCypher=""){ //'aes-256-gcm' may be specified by the $useCypher argument
	if(!$value){return false;} 
	$resValue="";
	$phpVers=getPhpVersion();
   $cryptKey = openssl_digest($key, 'SHA256', TRUE);
   #$cipher = !empty($useCypher)?$useCypher:($phpVers<7.1||$forceOpenSSL==3?'aes-256-cbc':'aes-128-gcm'); //NEVER use a fixed IV value with a "-ctr" cipher, causes cipher to fail! - if $forceOpenSSL==3, then use OLDER cbc cipher - used in php7 update script for encryption conversions
   $cipher = !empty($useCypher)?$useCypher:(accessData('useAdvancedCipher')?'aes-256-gcm':'aes-128-gcm'); //3-27-26 - REMOVED compatability with php <7.1
   $cipherSfx = substr($cipher,-3,3);
   $fixedIV=substr(base64_encode(accessData('getSalt',16).accessData('getSalt',16)),0,$cipherSfx=='gcm'?12:16); //GCM likes a 12 byte IV, CBC likes 16
   if($dir=='encrypt'){
      $iv = $useFixedIV?$fixedIV:openssl_random_pseudo_bytes(openssl_cipher_iv_length($cipher)); //NOTE - fixed IVs are way less secure - only use for circumstances where you need to validate an encrypted email address, etc, against what is stored in a database
      if($cipherSfx=='gcm'){
         $resValue=openssl_encrypt($value, $cipher, $cryptKey, 0, $iv, $tag); #error_log('encrypted: '.$resValue);
         $resValue=base64_encode($resValue). "~" . base64_encode($iv) . "~" . base64_encode($tag);
      }else{
         $resValue=base64_encode(openssl_encrypt($value, $cipher, $cryptKey, 0, $iv)) . "~" . base64_encode($iv); 
      }
   }else{
      list($cryptValue, $iv, $tag) = explode("~", $value);
      if($cipherSfx=='gcm'){
         @$resValue=openssl_decrypt(base64_decode($cryptValue), $cipher, $cryptKey, 0, base64_decode($iv), base64_decode($tag));
      }else{
         @$resValue=openssl_decrypt(base64_decode($cryptValue), $cipher, $cryptKey, 0, base64_decode($iv));
      }
   }
   unset($cipher,$cipherSfx,$iv,$tag);
	#error_log('return resValue: '.$resValue);
	return $resValue;
}

function encryptData($key,$value,$useFixedIV=0,$useCypher=""){#error_log('encrypt: '.$value);
	return encryptDecrypt('encrypt',$key,$value,$useFixedIV,$useCypher);
}

function decryptData($key,$value,$useFixedIV=0,$useCypher=""){#error_log('decrypt: '.$value);
	return encryptDecrypt('decrypt',$key,$value,$useFixedIV,$useCypher);
}

## FILE ENCRYPT/DECRYPT - taken from comments section on : https://www.php.net/manual/en/function.openssl-encrypt.php ##

function encryptFile($source, $key, $dest){
   $file_enc_blocks=10000; //number of blocks that should be read from the source file for each chunk. For 'AES-128-CBC' each block consist of 16 bytes - 10,000 blocks == 160kb loaded into memory.
   $key=substr(sha1($key, true), 0, 16);
   $iv=openssl_random_pseudo_bytes(16);
   $error = false;
   if(!$fpOut=fopen($dest,'w')){return false;}
   //Put the initialzation vector to the beginning of the file
   fwrite($fpOut, $iv);
   if(!$fpIn=fopen($source,'rb')){return false;}
   while(!feof($fpIn)){
      $plaintext = fread($fpIn, 16 * $file_enc_blocks);
      $ciphertext = openssl_encrypt($plaintext, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);
      // Use the first 16 bytes of the ciphertext as the next initialization vector
      $iv = substr($ciphertext, 0, 16);
      fwrite($fpOut, $ciphertext);
   }
   fclose($fpIn);
   fclose($fpOut);
   return $dest;
}

function decryptFile($source, $key, $dest){ //5-17-23 updated for MAS encrypted photo direct output
	$file_enc_blocks=10000; //number of blocks that should be read from the source file for each chunk. For 'AES-128-CBC' each block consist of 16 bytes - 10,000 blocks == 160kb loaded into memory.
   $key=substr(sha1($key, true), 0, 16);
   $stream=is_int($dest) && $dest==1?1:0;
   if(!$fpIn=fopen($source,'rb')){return false;}
   if(!$stream && !$fpOut=fopen($dest,'w')){return false;}
	if($stream){
      header("Content-Length: ".filesize($source)); //get local file filesize
      $fExt=removeExt($source,0,1,1,1); #error_log($fExt);
      if(in_array($fExt,explode(',',$_SESSION['mediaDef']['imageFormats']))){
         header("Content-type: image/".($fExt=='jpg'?'jpeg':$fExt));
      }elseif($fExt=='pdf'){
         header("Content-type:application/pdf");
      }else{
         header("Content-type: application/octet-stream");
      }
   }
   // Get the initialzation vector from the beginning of the file
	$iv = fread($fpIn, 16);
	while(!feof($fpIn)){
		//we have to read one block more for decrypting than for encrypting
		$ciphertext=fread($fpIn, 16 * ($file_enc_blocks + 1)); 
		$plaintext=openssl_decrypt($ciphertext, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);
		//Use the first 16 bytes of the ciphertext as the next initialization vector
		$iv=substr($ciphertext, 0, 16);
		if(!$stream){fwrite($fpOut, $plaintext);}
      else{print $plaintext; flush();}
	}
	fclose($fpIn);
   if(!$stream){
      fclose($fpOut);
      return $dest;
   }
}

function hashValue($value,$addSalt=0,$use160=0,$base64encode=0){
	//hash the value argument and return
	if($addSalt){ //if addSalt==1, then use the default salt value, otherwise assume that the addSalt argument itself is the salt value
		if($addSalt==1){$value.=accessData('getSalt');}else{$value.=$addSalt;}
	}
	//if this hash is being used as a key for further encryption, then the 160 WONT work - too long
	//NOTE that we always double hash the value, starting with an md5 hash
	$value=md5($value);
	if($use160){$value=hash('ripemd160',$value);}else{$value=hash('ripemd128',$value);}
	if($base64encode){$value=base64_encode($value);}
	return trim($value);
}

//NOTE - this function requires direct comparison of a new string and a hashed string - its not just a string comparison tool, but tests the salt, etc. - requires PHP 5.5+
function hashPswd($str,$hash){
	if($hash){
		return password_verify($str, $hash)?1:0;
	}else{
		return password_hash($str,PASSWORD_BCRYPT); //PASSWORD_ARGON2I algorithm available in PHP 7.2
	}
}

//in PHP 5.6 hash_equals() is available for comparing hash values
//http://php.net/manual/en/function.hash-hmac.php

//random password generator function
function makePswd($length=8,$useMD5=0){
	if(!$userMD5){
		//generate a random password based on the following letters and numbers
		$chars="abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789";
		for($i=0;$i<$length;$i++){
			$x=rand(0,strlen($chars)-1);
			$password.=$chars[$x];
		}
	}else{
		//use the md5 algorithm to generate a randow password
		srand((double)microtime()*1000000);
		$UniqID=md5(uniqid(rand()));
		$password=substr(md5(uniqid(rand())),0,$length);
	}
	return $password;
}

function decodeRequestVars($noHTMLencode=1){
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	foreach($_REQUEST as $key => $val){if($key!='PHPSESSID'){$GLOBALS[$key]=checkSlashes($_REQUEST[$key],0,0,$noHTMLencode,$noHTMLencode,1,0);}}
}
function buildMessage($decode=0,$noHTMLencode=1){
	//build an email message from all of the available REQUEST variables
	$GLOBALS['message']="";
	foreach($_REQUEST as $key => $val){
		if($key!='formData' && $key!='submit' && $key!='PHPSESSID' && strpos($key,'utm')===false && @$val){
			#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
			if($decode==1){$val=checkSlashes($val,0,0,$noHTMLencode,$noHTMLencode,1,0);}
			$GLOBALS['message'].=str_replace("_"," ",$key).": ".$val."\n";
		}
	}
}

//function to alter some HTML characters for better use by shockwave
function fixShockChars($value){
	//encode or alter characters for posasap shockwave content
	$checkChars=array('"'=>'&quot;','&amp;'=>'&');
	foreach($checkChars as $badChar => $goodChar){$value=str_replace($badChar,$goodChar,$value);}
	return $value;
}

//function to setup shared phone type selection
function phoneTypeSelect($pInputID,$pDataID,$usrData=array()){
	#$ret='<select class="phoneTypeSelect" name="'.$pInputID.'" id="'.$pInputID.'"><option value="">&nbsp;Phone Type&nbsp;</option>';
	$ret='<select class="phoneTypeSelect" name="'.$pInputID.'" id="'.$pInputID.'"><option value="">- Type -</option>';
	$phoneTypes=array('Home','Work','Cell');
	foreach($phoneTypes as $phoneType){$ret.='<option value="'.$phoneType.'"'.($phoneType==$usrData[$pDataID]?' selected':'').'>'.$phoneType.'</option>';}
	$ret.='</select>';
	if(strpos($pInputID,'db__')===0){$ret.='<input type="hidden" name="'.str_replace('db__','type__',$pInputID).'" id="'.str_replace('db__','type__',$pInputID).'" value="VARCHAR(40)" />';}
	return $ret;
}

function selectLists($selectName,$type,$liveVal="",$onChange="",$urlEncode=1,$style="",$class="",$selectDef="",$args=array(),$wcag=""){
	$selectDef=!$selectDef||intval($selectDef)==1?"-- Select ".(intval($selectDef)==1?'':'One ')."--":$selectDef;
	if(is_array($type)){
		$selectList=$type;
		$noEmptyVal=1;
	}else{
		$selectList=array();
		switch($type){
			case 'usCanada':
				$selectList=array($selectDef,"United States","Canada");
			break;
			case 'countries':
				$selectList=array($selectDef,"United States","Canada","------------","Afghanistan","Albania","Algeria","American Samoa","Andorra","Angola","Anguilla","Antarctica","Antigua and Barbuda","Argentina","Armenia","Aruba","Australia","Austria","Azerbaijan","Bahamas","Bahrain","Bangladesh","Barbados","Belarus","Belgium","Belize","Benin","Bermuda","Bhutan","Bolivia","Bosnia and Herzegovina","Botswana","Bouvet Island","Brazil","British Indian Ocean Territory","Brunei Darussalam","Bulgaria","Burkina Faso","Burundi","Cambodia","Cameroon","Cape Verde","Cayman Islands","Central African Republic","Chad","Chile","China","Christmas Island","Cocos (Keeling) Islands","Colombia","Comoros","Congo","Congo, The Democratic Republic of The","Cook Islands","Costa Rica","Cote D'ivoire","Croatia","Cuba","Cyprus","Czech Republic","Denmark","Djibouti","Dominica","Dominican Republic","Ecuador","Egypt","El Salvador","Equatorial Guinea","Eritrea","Estonia","Ethiopia",
				"Falkland Islands (Malvinas)","Faroe Islands","Fiji","Finland","France","French Guiana","French Polynesia","French Southern Territories","Gabon","Gambia","Georgia","Germany","Ghana","Gibraltar","Greece","Greenland","Grenada","Guadeloupe","Guam","Guatemala","Guinea","Guinea-bissau","Guyana","Haiti","Heard Island and Mcdonald Islands","Holy See (Vatican City State)","Honduras","Hong Kong","Hungary","Iceland","India","Indonesia","Iran, Islamic Republic of","Iraq","Ireland","Israel","Italy","Jamaica","Japan","Jordan","Kazakhstan","Kenya","Kiribati","Korea, Democratic People's Republic of","Korea, Republic of","Kosovo","Kuwait","Kyrgyzstan","Lao People's Democratic Republic","Latvia","Lebanon","Lesotho","Liberia","Libyan Arab Jamahiriya","Liechtenstein","Lithuania","Luxembourg","Macao","Macedonia","Madagascar","Malawi","Malaysia","Maldives","Mali","Malta","Marshall Islands","Martinique","Mauritania","Mauritius","Mayotte",
				"Mexico","Micronesia, Federated States of","Moldova, Republic of","Monaco","Mongolia","Montserrat","Morocco","Mozambique","Myanmar","Namibia","Nauru","Nepal","Netherlands","Netherlands Antilles","New Caledonia","New Zealand","Nicaragua","Niger","Nigeria","Niue","Norfolk Island","Northern Mariana Islands","Norway","Oman","Pakistan","Palau","Palestinian Territory, Occupied","Panama","Papua New Guinea","Paraguay","Peru","Philippines","Pitcairn","Poland","Portugal"/*,"Puerto Rico"*/,"Qatar","Reunion","Romania","Russian Federation","Rwanda","Saint Helena","Saint Kitts and Nevis","Saint Lucia","Saint Pierre and Miquelon","Saint Vincent and The Grenadines","Samoa","San Marino","Sao Tome and Principe","Saudi Arabia","Senegal","Serbia","Seychelles","Sierra Leone","Singapore","Slovakia","Slovenia","Solomon Islands","Somalia","South Africa","South Georgia and Sandwich Islands","Spain","Sri Lanka","Sudan","Suriname",
				"Svalbard and Jan Mayen","Swaziland","Sweden","Switzerland","Syrian Arab Republic","Taiwan","Tajikistan","Tanzania, United Republic of","Thailand","Timor-leste","Togo","Tokelau","Tonga","Trinidad and Tobago","Tunisia","Turkey","Turkmenistan","Turks and Caicos Islands","Tuvalu","Uganda","Ukraine","United Arab Emirates","United Kingdom","United States Minor Outlying Islands","Uruguay","Uzbekistan","Vanuatu","Venezuela","Viet Nam","Virgin Islands, British","Virgin Islands, U.S.","Wallis and Futuna","Western Sahara","Yemen","Zambia","Zimbabwe");
			break;
			case 'usCanadaCodes':
				$selectList=array(""=>$selectDef,"US"=>"United States","CA"=>"Canada");
			break;
			case 'countryCodes':
				$selectList=array(""=>$selectDef,"US"=>"United States","CA"=>"Canada"," "=>"------------",
				"AF"=>"Afghanistan","AL"=>"Albania","DZ"=>"Algeria","AS"=>"American Samoa","AD"=>"Andorra","AO"=>"Angola","AI"=>"Anguilla","AQ"=>"Antarctica","AG"=>"Antigua and Barbuda","AR"=>"Argentina","AM"=>"Armenia","AW"=>"Aruba","AU"=>"Australia","AT"=>"Austria","AZ"=>"Azerbaidjan","BS"=>"Bahamas","BH"=>"Bahrain","BD"=>"Bangladesh","BB"=>"Barbados","BY"=>"Belarus","BE"=>"Belgium","BZ"=>"Belize","BJ"=>"Benin","BM"=>"Bermuda","BT"=>"Bhutan","BO"=>"Bolivia","BA"=>"Bosnia-Herzegovina","BW"=>"Botswana","BV"=>"Bouvet Island","BR"=>"Brazil","IO"=>"British Indian Ocean Territory","BN"=>"Brunei Darussalam","BG"=>"Bulgaria","BF"=>"Burkina Faso","BI"=>"Burundi","KH"=>"Cambodia","CM"=>"Cameroon","CV"=>"Cape Verde","KY"=>"Cayman Islands","CF"=>"Central African Republic","TD"=>"Chad","CL"=>"Chile","CN"=>"China","CX"=>"Christmas Island","CC"=>"Cocos (Keeling) Islands","CO"=>"Colombia","KM"=>"Comoros","CG"=>"Congo",
				"CK"=>"Cook Islands","CR"=>"Costa Rica","HR"=>"Croatia","CU"=>"Cuba","CY"=>"Cyprus","CZ"=>"Czech Republic","DK"=>"Denmark","DJ"=>"Djibouti","DM"=>"Dominica","DO"=>"Dominican Republic","TP"=>"East Timor","EC"=>"Ecuador","EG"=>"Egypt","SV"=>"El Salvador","GQ"=>"Equatorial Guinea","ER"=>"Eritrea","EE"=>"Estonia","ET"=>"Ethiopia","FK"=>"Falkland Islands","FO"=>"Faroe Islands","FJ"=>"Fiji","FI"=>"Finland","FR"=>"France","FX"=>"France (European Territory)","GF"=>"French Guyana","TF"=>"French Southern Territories","GA"=>"Gabon","GM"=>"Gambia","GE"=>"Georgia","DE"=>"Germany","GH"=>"Ghana","GI"=>"Gibraltar","GB"=>"Great Britain","GR"=>"Greece","GL"=>"Greenland","GD"=>"Grenada","GP"=>"Guadeloupe (French)","GU"=>"Guam (USA)","GT"=>"Guatemala","GN"=>"Guinea","GW"=>"Guinea Bissau","GY"=>"Guyana","HT"=>"Haiti","HM"=>"Heard and McDonald Islands","HN"=>"Honduras","HK"=>"Hong Kong","HU"=>"Hungary","IS"=>"Iceland",
				"IN"=>"India","ID"=>"Indonesia","INT"=>"International","IR"=>"Iran","IQ"=>"Iraq","IE"=>"Ireland","IL"=>"Israel","IT"=>"Italy","CI"=>"Ivory Coast (Cote D&#39;Ivoire)","JM"=>"Jamaica","JP"=>"Japan","JO"=>"Jordan","KZ"=>"Kazakhstan","KE"=>"Kenya","KI"=>"Kiribati","XK"=>"Kosovo","KW"=>"Kuwait","KG"=>"Kyrgyzstan","LA"=>"Laos","LV"=>"Latvia","LB"=>"Lebanon","LS"=>"Lesotho","LR"=>"Liberia","LY"=>"Libya","LI"=>"Liechtenstein","LT"=>"Lithuania","LU"=>"Luxembourg","MO"=>"Macau","MK"=>"Macedonia","MG"=>"Madagascar","MW"=>"Malawi","MY"=>"Malaysia","MV"=>"Maldives","ML"=>"Mali","MT"=>"Malta","MH"=>"Marshall Islands","MQ"=>"Martinique (French)","MR"=>"Mauritania","MU"=>"Mauritius","YT"=>"Mayotte","MX"=>"Mexico","FM"=>"Micronesia","MD"=>"Moldavia","MC"=>"Monaco","MN"=>"Mongolia","MS"=>"Montserrat","MA"=>"Morocco","MZ"=>"Mozambique","MM"=>"Myanmar","NA"=>"Namibia","NR"=>"Nauru","NP"=>"Nepal","NL"=>"Netherlands","AN"=>"Netherlands Antilles","NT"=>"Neutral Zone",
				"NC"=>"New Caledonia (French)","NZ"=>"New Zealand","NI"=>"Nicaragua","NE"=>"Niger","NG"=>"Nigeria","NU"=>"Niue","NF"=>"Norfolk Island","KP"=>"North Korea","MP"=>"Northern Mariana Islands","NO"=>"Norway","OM"=>"Oman","PK"=>"Pakistan","PW"=>"Palau","PA"=>"Panama","PG"=>"Papua New Guinea","PY"=>"Paraguay","PE"=>"Peru","PH"=>"Philippines","PN"=>"Pitcairn Island","PL"=>"Poland","PF"=>"Polynesia (French)","PT"=>"Portugal"/*,"PR"=>"Puerto Rico"*/,"QA"=>"Qatar","RE"=>"Reunion (French)","RO"=>"Romania","RU"=>"Russian Federation","RW"=>"Rwanda","GS"=>"S. Georgia & S. Sandwich Isls.","SH"=>"Saint Helena","KN"=>"Saint Kitts & Nevis Anguilla","LC"=>"Saint Lucia","PM"=>"Saint Pierre and Miquelon","ST"=>"Saint Tome (Sao Tome) and Principe","VC"=>"Saint Vincent & Grenadines","WS"=>"Samoa","SM"=>"San Marino","SA"=>"Saudi Arabia","SN"=>"Senegal","RS"=>"Serbia","SC"=>"Seychelles","SL"=>"Sierra Leone","SG"=>"Singapore","SK"=>"Slovakia","SI"=>"Slovenia","SB"=>"Solomon Islands",
				"SO"=>"Somalia","ZA"=>"South Africa","KR"=>"South Korea","ES"=>"Spain","LK"=>"Sri Lanka","SD"=>"Sudan","SR"=>"Suriname","SJ"=>"Svalbard and Jan Mayen Islands","SZ"=>"Swaziland","SE"=>"Sweden","CH"=>"Switzerland","SY"=>"Syria","TJ"=>"Tadjikistan","TW"=>"Taiwan","TZ"=>"Tanzania","TH"=>"Thailand","TG"=>"Togo","TK"=>"Tokelau","TO"=>"Tonga","TT"=>"Trinidad and Tobago","TN"=>"Tunisia","TR"=>"Turkey","TM"=>"Turkmenistan","TC"=>"Turks and Caicos Islands","TV"=>"Tuvalu","UG"=>"Uganda","UA"=>"Ukraine","AE"=>"United Arab Emirates","GB"=>"United Kingdom","UY"=>"Uruguay","MIL"=>"USA Military","UM"=>"USA Minor Outlying Islands","UZ"=>"Uzbekistan","VU"=>"Vanuatu","VA"=>"Vatican City State","VE"=>"Venezuela","VN"=>"Vietnam","VG"=>"Virgin Islands (British)","VI"=>"Virgin Islands (USA)","WF"=>"Wallis and Futuna Islands","EH"=>"Western Sahara","YE"=>"Yemen","YU"=>"Yugoslavia","ZR"=>"Zaire","ZM"=>"Zambia","ZW"=>"Zimbabwe");
			break;
			case 'states':
			case 'canada':
			case 'statesContiguous':
			case 'statesTerritories':
			case 'statesNoTerritories':
			case 'statesprovinces':
			case 'statesprovincesInt':
         case 'statesConvertFromCode':
         case 'statesConvertToCode':
				$selectList=array(""=>$selectDef);
				if($type!='canada'){
					if($type=='statesprovincesInt'){$selectList["international"]="Outside US or Canada";}
					if(strpos($type,'province')!==false){$selectList["states"]="-- US States --";}
					$selectList=array_merge($selectList,array("AL"=>"Alabama","AK"=>"Alaska","AZ"=>"Arizona","AR"=>"Arkansas","CA"=>"California","CO"=>"Colorado","CT"=>"Connecticut","DE"=>"Delaware","DC"=>"District Of Columbia","FL"=>"Florida","GA"=>"Georgia","HI"=>"Hawaii","ID"=>"Idaho","IL"=>"Illinois","IN"=>"Indiana","IA"=>"Iowa","KS"=>"Kansas","KY"=>"Kentucky","LA"=>"Louisiana","ME"=>"Maine","MD"=>"Maryland","MA"=>"Massachusetts","MI"=>"Michigan","MN"=>"Minnesota","MS"=>"Mississippi","MO"=>"Missouri","MT"=>"Montana","NE"=>"Nebraska","NV"=>"Nevada","NH"=>"New Hampshire","NJ"=>"New Jersey","NM"=>"New Mexico","NY"=>"New York","NC"=>"North Carolina","ND"=>"North Dakota","OH"=>"Ohio","OK"=>"Oklahoma","OR"=>"Oregon","PA"=>"Pennsylvania","PR"=>"Puerto Rico","RI"=>"Rhode Island","SC"=>"South Carolina","SD"=>"South Dakota","TN"=>"Tennessee","TX"=>"Texas","UT"=>"Utah","VT"=>"Vermont","VA"=>"Virginia","WA"=>"Washington","WV"=>"West Virginia","WI"=>"Wisconsin","WY"=>"Wyoming"));
					if($type=='statesContiguous'){unset($selectList['AK']); unset($selectList['HI']); unset($selectList['PR']);} //remove non contiguous states/territories
					if($type=='statesNoTerritories'){unset($selectList['PR']);}  //remove US territories
					#if($type=='statesTerritories'){$selectList=array_merge($selectList,array("PR"=>"Puerto Rico")); ksort($selectList);}  //add US territories
				}
				if($type=='canada' || $type=='statesprovinces' || $type=='statesprovincesInt'){$selectList=array_merge($selectList,array("provinces"=>"-- Canadian Provinces --","AB"=>"Alberta","BC"=>"British Columbia","MB"=>"Manitoba","NB"=>"New Brunswick","NL"=>"Newfoundland and Labrador","NS"=>"Nova Scotia","NT"=>"Northwest Territories","NU"=>"Nunavut","ON"=>"Ontario","PE"=>"Prince Edward Island","QC"=>"Quebec","SK"=>"Saskatchewan","YT"=>"Yukon"));}
			break;
			case 'provinces':
				$selectList=array(""=>$selectDef,"AB"=>"Alberta","BC"=>"British Columbia","MB"=>"Manitoba","NB"=>"New Brunswick","NL"=>"Newfoundland and Labrador","NS"=>"Nova Scotia","NT"=>"Northwest Territories","NU"=>"Nunavut","ON"=>"Ontario","PE"=>"Prince Edward Island","QC"=>"Quebec","SK"=>"Saskatchewan","YT"=>"Yukon");
			break;
			case 'statenames':
			case 'stateNames':
			case 'canadaNames':
			case 'statesContiguousNames':
			case 'statesTerritoriesNames':
			case 'statesNoTerritoriesNames':
			case 'stateProvinceNames':
			case 'stateProvinceIntNames':
				$selectList=array($selectDef);
				if($type!='canadaNames'){
					if($type=='stateProvinceIntNames'){$selectList[]="Outside US or Canada";}
					if(strpos($type,'Province')!==false){$selectList[]="-- US States --";}
					$selectList=array_merge($selectList,array("Alabama","Alaska","Arizona","Arkansas","California","Colorado","Connecticut","Delaware","District Of Columbia","Florida","Georgia","Hawaii","Idaho","Illinois","Indiana","Iowa","Kansas","Kentucky","Louisiana","Maine","Maryland","Massachusetts","Michigan","Minnesota","Mississippi","Missouri","Montana","Nebraska","Nevada","New Hampshire","New Jersey","New Mexico","New York","North Carolina","North Dakota","Ohio","Oklahoma","Oregon","Pennsylvania","Puerto Rico","Rhode Island","South Carolina","South Dakota","Tennessee","Texas","Utah","Vermont","Virginia","Washington","West Virginia","Wisconsin","Wyoming"));
					if($type=='statesContiguousNames'){unset($selectList['Alaska']); unset($selectList['Hawaii']); unset($selectList['Puerto Rico']);} //remove non contiguous states/territories
					if($type=='statesNoTerritoriesNames'){unset($selectList['Puerto Rico']);} //remove US territories
					#if($type=='statesTerritoriesNames'){$selectList[]="Puerto Rico"; natsort($selectList);} //add US territories
				}
				if($type=='canadaNames' || $type=='stateProvinceNames' || $type=='stateProvinceIntNames'){$selectList=array_merge($selectList,array("-- Canadian Provinces --","Alberta","British Columbia","Manitoba","New Brunswick","Newfoundland and Labrador","Nova Scotia","Northwest Territories","Nunavut","Ontario","Prince Edward Island","Quebec","Saskatchewan","Yukon"));}
			break;
			case 'provinceNames':
				$selectList=array($selectDef,"Alberta","British Columbia","Manitoba","New Brunswick","Newfoundland and Labrador","Nova Scotia","Northwest Territories","Nunavut","Ontario","Prince Edward Island","Quebec","Saskatchewan","Yukon");
			break;
			case 'stateCodes':
				$selectList=array('','AL','LA','OH','AK','ME','OK','AZ','MD','OR','AR','MA','PA','CA','MI','RI','CO','MN','SC','CT','MS','SD','DE','MO','TN','FL','MT','TX','GA','NE','UT','HI','NV','VT','ID','NH','VA','IL','NJ','WA','IN','NM','DC','IA','NY','WV','KS','NC','WI','KY','ND','WY');
				natsort($selectList);
			break;
			case 'mnCounties': //2-3-21 NO PAIN
				$selectList=array('Aitkin','Anoka','Becker','Beltrami','Benton','Big Stone','Blue Earth','Brown','Carlton','Carver','Cass','Chippewa','Chisago','Clay','Clearwater','Cook','Cottonwood','Crow Wing','Dakota','Dodge','Douglas','Faribault','Fillmore','Freeborn',
				'Goodhue','Grant','Hennepin','Houston','Hubbard','Isanti','Itasca','Jackson','Kanabec','Kandiyohi','Kittson','Koochiching','Lac Qui Parle','Lake','Lake Of The Wood','Le Sueur','Lincoln','Lyon','Mahnomen','Marshall','Martin','McLeod','Meeker','Mille Lacs','Morrison',
				'Mower','Murray','Nicollet','Nobles','Norman','Olmsted','Otter Tail','Pennington','Pine','Pipestone','Polk','Pope','Ramsey','Red Lake','Redwood','Renville','Rice','Rock','Roseau','St. Louis','Scott','Sherburne','Sibley','Stearns','Steele','Stevens','Swift','Todd',
				'Traverse','Wabasha','Wadena','Waseca','Washington','Watonwan','Wilkin','Winona','Wright','Yellow Medicine');
			break;
			case 'txtMonth':
				$selectList=array('Month','January','February','March','April','May','June','July','August','September','October','November','December');
			break;
			case 'numMonth':
				$selectList=array(($selectDef?$selectDef:'mm'),'01','02','03','04','05','06','07','08','09','10','11','12');
			break;
			case 'numDay':
				$selectList=array(($selectDef?$selectDef:'dd'),'01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18','19','20','21','22','23','24','25','26','27','28','29','30','31');
			break;
			case 'numYear':
				//have the year select extend 10 years past the current year
				$selectList=array(($selectDef?$selectDef:'yyyy'));
				$startDate=date("Y");$endDate=date("Y")+10;
				for($i=$startDate;$i<=$endDate;$i++){$selectList[]=$i;}
			break;
			case 'numYear2':
				//have the year select extend 10 years past the current year
				$selectList=array(($selectDef?$selectDef:'yy'));
				$startDate=date("y");$endDate=date("y")+10;
				for($i=$startDate;$i<=$endDate;$i++){$selectList[]=$i;}
			break;
			case 'hour_min': //single hour and minute combo select list - used by form builder
			case 'hour_min_num': //single hour and minute combo select list - used by form builder
				$urlEncode=0; //dont want to url encode the colon
				#$selectList=$type=='hour_min_num'?array('hr/mn'):array('hh:mm');
				$selectList=array(($selectDef?$selectDef:($type=='hour_min_num'?'hr/mn':'hh:mm')));
				$hoursList=selectLists('','hour','','retarray',0,'','','Hour',array('inc'=>$args['hour']));
				$minList=selectLists('','min','','retarray',0,'','','Min',array('inc'=>$args['min'])); #errorLogArray($minList);
				for($i=0;$i<count($hoursList);$i++){
					$hrItm=str_pad(($hoursList[$i]=='hh'||$hoursList[$i]=='Hour'?'':$hoursList[$i]),2,'0',STR_PAD_LEFT); #error_log($hrItm);
					for($ii=1;$ii<count($minList);$ii++){
						if($hrItm!='00'||$minList[$ii]!='00'||$args['includeZero']){
							if($type=='hour_min_num'){$selectList[]=number_format(intval($hoursList[$i])+intval($minList[$ii])/60,2,'.','');}
							else{$selectList[]=$hrItm.':'.$minList[$ii];}
							if($i==$args['hour']){break;}
						}
					}
				}
			break;
			case 'hour':
			#case 'hour_num':
				$selectList=array(($selectDef?$selectDef:'hh'));#,'1','2','3','4','5','6','7','8','9','10','11','12');
				if(!$args['inc']){$args=array('inc'=>12);}
				$intMax=intval($args['inc']);
				for($ii=1;$ii<=$intMax;$ii++){
					$selectList[]=$ii;
					#$selectList[]=$type=='hour_num'?$ii:str_pad(strval($ii),2,'0',STR_PAD_LEFT);
				}
			break;
			case 'min':
			#case 'min_num':
				$selectList=array(($selectDef?$selectDef:'mm'));//'00','05','10','15','20','25','30','35','40','45','50','55');
				if(!$args['inc']){$args=array('inc'=>5);}
				$intInc=intval($args['inc']);
				for($ii=0;$ii<=55;$ii++){
					$selectList[]=str_pad(strval($ii),2,'0',STR_PAD_LEFT);
					#$selectList[]=$type=='min_num'?$ii:str_pad(strval($ii),2,'0',STR_PAD_LEFT);
					$ii+=($intInc-1);
				}
			break;
			case 'ampm':
				$selectList=array('am','pm');
				$noEmptyVal=1;
			break;
			case 'cc':
				$selectList=array_merge(array(''=>$selectDef),accessData('acceptedCards'));
			break;
		}
	}
   //3-12-26 NFI - this assumes a state value was supplied and will be converted to either a full name or a code depending on request
   if($type=='statesConvertFromCode'||$type=='statesConvertToCode'){
      if($type=='statesConvertToCode'){$selectList=array_flip($selectList);} //swap the name as key, code as value
      return array_key_exists($liveVal,$selectList)?$selectList[$liveVal]:$liveVal;
   }
	//if just the array was requested, return that here
	if($onChange=='retarray'){return $selectList;}
	//now create thte select list - wcag added 10-21-20 for accessability
	$selectHTML='<select'.($wcag?' aria-labelledby="'.$wcag.'"':'').' name="'.$selectName.'" id="'.$selectName.'"'.($onChange?' onchange="'.$onChange.'"':'').($class?' class="'.$class.'"':'').($style?' style="'.$style.'"':'').'>';
	$rInc=0; $isAssoc=isArrayAssoc($selectList);
	foreach($selectList as $curIndex=>$curOpt){ //7-5-22 MAS - foreach process here updated and streamlined to compare html converted and non-converted option values against the provided liveVal
		$optValInit=$rInc==0 && !$noEmptyVal?'':($isAssoc!==false?$curIndex:$curOpt);
		$optVal=trim(convertToHTML($optValInit));
      if(strpos($optVal,'--')!==false && $optVal!=$selectDef && $optValInit!=$selectDef){$optVal='';}//5-19-25 NFI - DONT include list placeholder names as values - these should not be selectable
      //2-26-26 NFI - added optdisabled option for expense items list
		$selectHTML.='<option '.($optVal=='optdisabled'?'disabled ':'').'value="'.(($optVal=='optdisabled' || $optVal==$selectDef || $optValInit==$selectDef)?'':($urlEncode?urlencode($optVal):$optVal)).'"'.
		($liveVal && ($optVal==$liveVal || $optValInit==$liveVal)?' selected':'').'>'.$curOpt.'</option>';
		$rInc++;
	}
	$selectHTML.='</select>';
	//return the new select list
	return $selectHTML;
}

//function to test whether or not the supplied array has string keys
function isArrayAssoc($array=array()) {
  return (bool)count(array_filter(array_keys($array), 'is_string'));
}

//function to encode/alter html editor saved tags for use in flash - NOTE this is also used by the _pdf.php PDF conversion script
function htmlForSwf($value){
	$checkChars=array(
	#convert html tags to flash friendly versions
	"<strong>"=>"<b>","</strong>"=>"</b>","<em>"=>"<i>","</em>"=>"</i>",
	"<ul>"=>"<br><ul>","</ul>"=>"</ul><br>","<ol>"=>"<br><ol>","</ol>"=>"</ol><br>","<br /></li>"=>"</li>","<li><br />"=>"<li>",
	#convert or dumb down html encoded characters
	"&nbsp;"=>" ","&ndash;"=>"-","&mdash;"=>"--","&lsquo;"=>"'","&rsquo;"=>"'","&ldquo;"=>"&quot;","&rdquo;"=>"&quot;","“"=>"&quot;","”"=>"&quot;","‘"=>"'","’"=>"'",
	'&hellip;'=>'...','&ouml;'=>'o','&#333;'=>'o','&#8242;'=>"'",'&prime;'=>"'",'&ccedil;'=>"c",'&eacute;'=>'e','&quot;'=>'"',
	#look for and remove random microsoft tags, and remove empty paragraphs
	'<p>&nbsp;</p><p class="MsoNormal">&nbsp;</p> '=>'<p>&nbsp;</p>','<p class="MsoNormal">&nbsp;</p>'=>'<p>&nbsp;</p>',
	'<p class="MsoNormal"></p>'=>'','<p class="MsoNormal">'=>'<p>','<p>&nbsp;</p>'=>'',' class="MsoNormal"'=>''#,"%"=>"%25"
	);
	#'<span style="text-decoration: underline;">'=>'<u>','</span>'=>'</u>');
	foreach($checkChars as $badChar => $goodChar){$value=str_replace($badChar,$goodChar,$value);}
	return $value;
}

//attempt to find png or jpg versions of the given source, returning whatever is found first
function findPngOrJpg($src){
	#$pathNoExt=strtolower(removeExt($src,1,0));
	$pathNoExt=removeExt($src,1,0);
	$src="";
	$searchExt=array('png','PNG','jpg','JPG');
	foreach($searchExt as $ckExt){
		#error_log($_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt);
		#print $_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt.'<br>';
		if(file_exists($_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt)){$src=$pathNoExt.".".$ckExt;break;}
	}
	return $src;
}
//attempt to find png or jpg versions of the given source, returning whatever is found first
function findPngTifBmpOrJpg($src){
	#$pathNoExt=strtolower(removeExt($src,1,0));
	$pathNoExt=removeExt($src,1,0);
	$src="";
	$searchExt=array('png','PNG','jpg','JPG','tif','TIF','bmp','BMP');
	foreach($searchExt as $ckExt){
		#error_log($_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt);
		#print $_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt.'<br>';
		if(file_exists($_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt)){$src=$pathNoExt.".".$ckExt;break;}
	}
	return $src;
}
//attempt to find png, jpg, tif, bmp or gif versions of the given source, returning whatever is found first
function findPngTifBmpJpgGif($src){
	#$pathNoExt=strtolower(removeExt($src,1,0));
	$pathNoExt=removeExt($src,1,0);
	$src="";
	$searchExt=array('png','PNG','jpg','JPG','tif','TIF','bmp','BMP','gif','GIF');
	foreach($searchExt as $ckExt){
		#error_log($_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt);
		#print $_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt.'<br>';
		if(file_exists($_SERVER['DOCUMENT_ROOT'].$pathNoExt.".".$ckExt)){$src=$pathNoExt.".".$ckExt;break;}
	}
	return $src;
}

//function to create a javascript block for inserting an encoded email address into a webpage
function jsEmail($address){
	//split the address into 5 sections
	$sectionLength=ceil(strlen($address)/5);
	$returnString="";
	for($i=1;$i<=5;$i++){
		if($returnString!=""){$returnString.="+";}
		$returnString.="'".substr($address,$sectionLength*($i-1),$sectionLength)."'";
	}
	//returns a string like: 'onlin'+'e@insour'+'cemedia.com'
	return stringToDecimals($returnString,"'+");
}

//code to make sure pages that are meant to appear in frames do, and those that should not don't
function checkFrameset($frameState){
	$jsCode="";
	switch($frameState){
		
		case 'navFrameUpdateNav':
			//NOTE that this option is used to allow users to click the back and forward browser buttons and have the topnav update accordingly
			//make sure the session accessArea matches the current accessArea variable - and if there is no current accessArea variable, use the default
			#print $_SESSION['accessArea'].'<br>'.$GLOBALS['accessArea'];
			//only do this nav check IF the current accessArea stored in session DOES NOT match the accessArea global
			if($GLOBALS['accessArea'] && $_SESSION['accessArea']!=$GLOBALS['accessArea']){
				$_SESSION['accessArea']=$GLOBALS['accessArea'];
				$jsCode.='<script language="JavaScript" type="text/javascript">top.goNavFrame(\''.$_SESSION['accessArea']."','none',1);</script>\n";
			}
		case 'navFrame':
			$jsCode.='<script language="JavaScript" type="text/javascript"> 
			if(top.location==location){top.location.href="/_nav/navFS.php";}
			</script>';
		break;
		
		case 'noFrame':
			$jsCode.='<script language="javascript" type="text/javascript">
			if(top.location!=location){top.location.href=location.href}
			</script>';
		break;
		
		
	}
	return $jsCode;
}	

//remove filename extension
function removeExt($fileName,$returnName=0,$returnExt=0,$removeEnc=0,$extToLower=0){
	$fileExt="";
	$fileArray=explode('.',$fileName);
	if(count($fileArray)>1){
		//return extension WITHOUT the dot
		$fileExt=$fileArray[count($fileArray)-1];
		//return without enc extra extension if encrypted and real extension is requested
		if($fileExt=='enc'&&$removeEnc==1&&count($fileArray)>2){$fileExt=$fileArray[count($fileArray)-2];}
		//remove any trailing path indicators or variables from the extension - 9-21-21 DBH
		$fileExt=explode('?',$fileExt);
		$fileExt=explode('/',$fileExt[0]);
		$fileExt=$fileExt[0];
		//force the extension to lowercase if requested
		if($extToLower==1){$fileExt=strtolower($fileExt);}
		//return filename without extension - remove the last entry in the file name array
		$toss=array_pop($fileArray);
		//remove real extension if encrypted file and removing both enc and file extension is requested
		if($toss=='enc'&&$removeEnc==1){$toss=array_pop($fileArray);}
		$fileName=implode('.',$fileArray);
	}
	//return the modified filename and/or extension
	if($returnName && $returnExt){
		return array($fileName,$fileExt);
	}elseif($returnName){
		return $fileName;
	}elseif($returnExt){
		return $fileExt;
	}
}

//check to see if a mysql table exists
function table_exists($tbl="",$force=0,$localTblOnly=0){
	if(!$tbl){return false;}
	if($localTblOnly!=1 && accessData('altTableDbCheck','match',$tbl)){return true;}
   if(empty($GLOBALS['dbTablesExist'])||$force==1||!empty(accessData('noTablesExistCache'))){ //may be needed for sites using alternate databases - DOCC
      $tables = array();
      $q = processDB('query',"SHOW TABLES");
      while($r = processDB('array',$q)){$tables[] = $r[0];}
      processDB('freeRes',$q);
      $GLOBALS['dbTablesExist']=$tables;
   }
	if($tbl=='allTables'){
		return $GLOBALS['dbTablesExist'];
	}else{
		return in_array($tbl,$GLOBALS['dbTablesExist'])?true:false;
	}
}

function phpSubVersion(){
	return substr(phpversion(),0,3);
}

function podcastTextPrep($pTxt,$addCData=0,$noHTML=0,$noLineBreaks=0,$isURL=0,$noCharConvert=0){
	if($noHTML){$pTxt=strip_tags($pTxt);}
	if($noLineBreaks){$pTxt=str_replace("  "," ",str_replace("\n",'',str_replace("\r",' ',$pTxt)));}
	$ret=htmlspecialchars(html_entity_decode($pTxt,ENT_COMPAT,'UTF-8'),ENT_COMPAT,'UTF-8',false);
   if(!$noCharConvert){
      $ckHTML=array('&copy;'=>'&#xA9;','&trade;'=>'&#x2122;','&ldquo;'=>'&quot;','&rdquo;'=>'&quot;','"'=>'&quot;','&lsquo;'=>'&apos;','&rsquo;'=>'&apos;',"'"=>'&apos;','|'=>'&#124;');
      $ckUTF=array('©'=>'&#xA9;','™'=>'&#x2122;','“'=>'&quot;','”'=>'&quot;','‘'=>'&apos;','’'=>'&apos;'); //NOTE - not sure if the unicode versions of these symbols are OK on their own, so swapping them here
      $ck=array_merge($ckHTML,$ckUTF);
      foreach($ck as $k => $v){$ret=str_replace($k,$v,$ret);}
   }
	if($isURL){$ret=str_replace('&amp;','&#038;',$ret);}
	return ($addCData?'<![CDATA[':'').$ret.($addCData?']]>':'');
}

function jsonTextPrep($text="",$encoding=""){ //11-9-22 TLC - prep text for use in JSON objects - specifically for schema markup
   if(!is_string($text)){return $text;}
	if(!$encoding){$encoding=accessData('DBUTF8')?'UTF-8':'ISO-8859-1';} //should this just be UTF-8?
   $text=!$text?'':trim(str_replace("  "," ",str_replace("\n",'',str_replace("\r",' ',convertFromHTML(strip_tags(str_replace('</p>','</p>\n',str_replace('<br','\n<br',str_replace('<pre','\t<pre',str_replace("\t",'\t',str_replace('"','',$text)))))),$encoding,1,1,0,0)))));
   if(substr($text,0,2)=='\n'){$text=substr($text,2);}
   if(substr($text,-2,2)=='\n'){$text=substr($text,0,-2);}
   return $text;
}

//functions for output data from database into html
function convertToHTMLBR($text=""){
   if(!is_string($text)){return $text;}
	#return nl2br(str_replace("\r","<br />",convertToHTML($text)));
	return str_replace("\n","<br />",str_replace("\r","",convertToHTML($text)));
}

function convertToHTML($text=""){
   if(!is_string($text)){return $text;}
	#error_log('convertToHTML: '.$text);
	//encode all characters that have equivalent html entities - make sure that existing HTML entities are NOT re-encoded (last parameter=false)
	if(phpSubVersion()>=5.2){
		return htmlentities($text,ENT_COMPAT,'UTF-8',false); //last parameter was added 5.2.3 //htmlspecialchars
	}else{
		return htmlentities($text,ENT_COMPAT,'UTF-8');
	}
}

function convertFromHTML($text="",$encoding="",$convertAll=0,$conformLineBreaks=0,$removeLineBreaks=0,$escapeSpecialChars=0,$noBullets=0){  
   if(!is_string($text)){return $text;}
	if(!$encoding){$encoding=accessData('DBUTF8')?'UTF-8':'ISO-8859-1';} //should this just be UTF-8?
	//process main entity decoding
   $text=str_replace('&bull;','•',$text); //2-20-25 - manually add this
   if($noBullets){$text=str_replace('•','-',$text);} //7-7-25 SMEI - need to remove all bullets from subject line 
	$str=html_entity_decode(preg_replace_callback('/&([a-zA-Z][a-zA-Z0-9]+);/', 'convert_entity', $text), ENT_COMPAT, $encoding);
	//remove other encoded strings that don't seem to be decoded with the html_entity_decode funciton - could be an encoding setting issue?
	#$rmStrings=array("&rsquo;"=>"'","&rdquo;"=>'"',"&lsquo;"=>"'","&ldquo;"=>'"',"&amp;"=>"&","&bull;"=>"•","<br />"=>"\n","<br>"=>"\n");
	#foreach($rmStrings as $f=>$r){$str=str_replace($f,$r,$str);}
	//if $convertAll==1, make sure all original hard line returns are removed, add double hard line returns for block elements, then remove all HTML tags
	if($convertAll==1){$str=str_replace("\r\n"," ",str_replace("\n"," ",$str));}
	$rmStrings=array("<br />"=>"\r\n","<br>"=>"\r\n","&nbsp;"=>" "); foreach($rmStrings as $f=>$r){$str=str_replace($f,$r,$str);} //convert <br> tags regardless of convertAll status
	if($convertAll==1){
      $str=str_replace('<hr />'," \r\n",$str);
		$tagNewLines=array("\t","\n\t",'</p>','</h1>','</h2>','</h3>','</h4>','</h5>','</h6>','</div>','</td>','</li>');
		foreach($tagNewLines as $tg){$str=str_replace($tg," \r\n\r\n".$tg,$str);}
		$str=str_replace("   ","",$str);
		$str=trim(strip_tags($str));
	}
	if($conformLineBreaks==1){$str=conformLineBreaks($str);}
	if($removeLineBreaks==1){$str=str_replace("\n"," ",$str);}
	if($escapeSpecialChars==1){$str=htmlspecialchars($str);}
   //remove extra line breaks created when HTML tags were exchanged for new lines 
   $brStr=(!$conformLineBreaks?"\r":"")."\n";
   $strCk=explode($brStr,$str); $str="";
   foreach($strCk as $st){$str.=trim($st).$brStr;}
   $ct=1; //make sure we don't end up in an infinite loop for some reason
   while(strpos($str,$brStr.$brStr.$brStr)!==false){$ct++;if($ct==100){break;}
      $str=str_replace($brStr.$brStr.$brStr,$brStr.$brStr,$str);
   }  #error_log(str_replace("\n","|n",$str));
	//return the modified string
	return trim($str);
}
/**
 * Helper function for convertFromHTML()
 * This contains the full HTML 4 Recommendation listing of entities, so the default to discard  
 * entities not in the table is generally good. Pass false to the second argument to return 
 * the faulty entity unmodified, if you're ill or something.
 * Per: http://www.lazycat.org/software/html_entity_decode_full.phps
 */
function convert_entity($matches, $destroy = true) {
  static $table = array('quot' => '&#34;','amp' => '&#38;','lt' => '&#60;','gt' => '&#62;','OElig' => '&#338;','oelig' => '&#339;','Scaron' => '&#352;','scaron' => '&#353;','Yuml' => '&#376;','circ' => '&#710;','tilde' => '&#732;','ensp' => '&#8194;','emsp' => '&#8195;','thinsp' => '&#8201;','zwnj' => '&#8204;','zwj' => '&#8205;','lrm' => '&#8206;','rlm' => '&#8207;','ndash' => '&#8211;','mdash' => '&#8212;','lsquo' => '&#8216;','rsquo' => '&#8217;','sbquo' => '&#8218;','ldquo' => '&#8220;','rdquo' => '&#8221;','bdquo' => '&#8222;','dagger' => '&#8224;','Dagger' => '&#8225;','permil' => '&#8240;','lsaquo' => '&#8249;','rsaquo' => '&#8250;','euro' => '&#8364;','fnof' => '&#402;','Alpha' => '&#913;','Beta' => '&#914;','Gamma' => '&#915;','Delta' => '&#916;','Epsilon' => '&#917;','Zeta' => '&#918;','Eta' => '&#919;','Theta' => '&#920;','Iota' => '&#921;','Kappa' => '&#922;','Lambda' => '&#923;','Mu' => '&#924;','Nu' => '&#925;','Xi' => '&#926;','Omicron' => '&#927;','Pi' => '&#928;','Rho' => '&#929;','Sigma' => '&#931;','Tau' => '&#932;','Upsilon' => '&#933;','Phi' => '&#934;','Chi' => '&#935;','Psi' => '&#936;','Omega' => '&#937;','alpha' => '&#945;','beta' => '&#946;','gamma' => '&#947;','delta' => '&#948;','epsilon' => '&#949;','zeta' => '&#950;','eta' => '&#951;','theta' => '&#952;','iota' => '&#953;','kappa' => '&#954;','lambda' => '&#955;','mu' => '&#956;','nu' => '&#957;','xi' => '&#958;','omicron' => '&#959;','pi' => '&#960;','rho' => '&#961;','sigmaf' => '&#962;','sigma' => '&#963;','tau' => '&#964;','upsilon' => '&#965;','phi' => '&#966;','chi' => '&#967;','psi' => '&#968;','omega' => '&#969;','thetasym' => '&#977;','upsih' => '&#978;','piv' => '&#982;','bull' => '&#8226;','hellip' => '&#8230;','prime' => '&#8242;','Prime' => '&#8243;','oline' => '&#8254;','frasl' => '&#8260;','weierp' => '&#8472;','image' => '&#8465;','real' => '&#8476;','trade' => '&#8482;','alefsym' => '&#8501;','larr' => '&#8592;','uarr' => '&#8593;','rarr' => '&#8594;','darr' => '&#8595;','harr' => '&#8596;','crarr' => '&#8629;','lArr' => '&#8656;','uArr' => '&#8657;','rArr' => '&#8658;','dArr' => '&#8659;','hArr' => '&#8660;','forall' => '&#8704;','part' => '&#8706;','exist' => '&#8707;','empty' => '&#8709;','nabla' => '&#8711;','isin' => '&#8712;','notin' => '&#8713;','ni' => '&#8715;','prod' => '&#8719;','sum' => '&#8721;','minus' => '&#8722;','lowast' => '&#8727;','radic' => '&#8730;','prop' => '&#8733;','infin' => '&#8734;','ang' => '&#8736;','and' => '&#8743;','or' => '&#8744;','cap' => '&#8745;','cup' => '&#8746;','int' => '&#8747;','there4' => '&#8756;','sim' => '&#8764;','cong' => '&#8773;','asymp' => '&#8776;','ne' => '&#8800;','equiv' => '&#8801;','le' => '&#8804;','ge' => '&#8805;','sub' => '&#8834;','sup' => '&#8835;','nsub' => '&#8836;','sube' => '&#8838;','supe' => '&#8839;','oplus' => '&#8853;','otimes' => '&#8855;','perp' => '&#8869;','sdot' => '&#8901;','lceil' => '&#8968;','rceil' => '&#8969;','lfloor' => '&#8970;','rfloor' => '&#8971;','lang' => '&#9001;','rang' => '&#9002;','loz' => '&#9674;','spades' => '&#9824;','clubs' => '&#9827;','hearts' => '&#9829;','diams' => '&#9830;','nbsp' => '&#160;','iexcl' => '&#161;','cent' => '&#162;','pound' => '&#163;','curren' => '&#164;','yen' => '&#165;','brvbar' => '&#166;','sect' => '&#167;','uml' => '&#168;','copy' => '&#169;','ordf' => '&#170;','laquo' => '&#171;','not' => '&#172;','shy' => '&#173;','reg' => '&#174;','macr' => '&#175;','deg' => '&#176;','plusmn' => '&#177;','sup2' => '&#178;','sup3' => '&#179;','acute' => '&#180;','micro' => '&#181;','para' => '&#182;','middot' => '&#183;','cedil' => '&#184;','sup1' => '&#185;','ordm' => '&#186;','raquo' => '&#187;','frac14' => '&#188;','frac12' => '&#189;','frac34' => '&#190;','iquest' => '&#191;','Agrave' => '&#192;','Aacute' => '&#193;','Acirc' => '&#194;','Atilde' => '&#195;','Auml' => '&#196;','Aring' => '&#197;','AElig' => '&#198;','Ccedil' => '&#199;','Egrave' => '&#200;','Eacute' => '&#201;','Ecirc' => '&#202;','Euml' => '&#203;','Igrave' => '&#204;','Iacute' => '&#205;','Icirc' => '&#206;','Iuml' => '&#207;','ETH' => '&#208;','Ntilde' => '&#209;','Ograve' => '&#210;','Oacute' => '&#211;','Ocirc' => '&#212;','Otilde' => '&#213;','Ouml' => '&#214;','times' => '&#215;','Oslash' => '&#216;','Ugrave' => '&#217;','Uacute' => '&#218;','Ucirc' => '&#219;','Uuml' => '&#220;','Yacute' => '&#221;','THORN' => '&#222;','szlig' => '&#223;','agrave' => '&#224;','aacute' => '&#225;','acirc' => '&#226;','atilde' => '&#227;','auml' => '&#228;','aring' => '&#229;','aelig' => '&#230;','ccedil' => '&#231;','egrave' => '&#232;','eacute' => '&#233;','ecirc' => '&#234;','euml' => '&#235;','igrave' => '&#236;','iacute' => '&#237;','icirc' => '&#238;','iuml' => '&#239;','eth' => '&#240;','ntilde' => '&#241;','ograve' => '&#242;','oacute' => '&#243;','ocirc' => '&#244;','otilde' => '&#245;','ouml' => '&#246;','divide' => '&#247;','oslash' => '&#248;','ugrave' => '&#249;','uacute' => '&#250;','ucirc' => '&#251;','uuml' => '&#252;','yacute' => '&#253;','thorn' => '&#254;','yuml' => '&#255;');
  if (isset($table[$matches[1]])) return $table[$matches[1]];
  // else 
  return $destroy ? '' : $matches[0];
}

//Use this function in pages if you want to not cache it.
function sendNoCacheHeaders(){
	header("Cache-Control: no-cache, must-revalidate");
	header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
	header("Pragma: no-cache");
}

function conformLineBreaks($val){
	return str_replace("\r\n","\n",$val);
}

//function to check or set value escape status
function checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0,$conformLineBreaks=0){
	#error_log($value);
	if($conformLineBreaks==1){$value=conformLineBreaks($value);}
	if($stripTags && is_string($value)){ //keep safe tags is requested
		if($keepSafeTags){$value=strip_tags($value,safeTags());}else{$value=strip_tags($value);}
	}
	//stripslashes
	#if(get_magic_quotes_gpc()){$value=stripslashes($value);} //get_magic_quotes_gpc() WAS REMOVED as of php8
	//encode any special characters, unless requested to skip
	if(!$dontFixChars&&!accessData('DBUTF8')){$value=fixOddChars($value,$noHTMLencode);}
	elseif(!$noHTMLencode){$value=convertToHTML($value);}
	//now do proper escaping - NOTE - only use processDB('escape',) if php v4.3 or greater is running
	if($escapeMe){$value=escapeString($value);}
	//now quote if not an integer, and if requested
	if(!is_numeric($value) && @$quoteMe){$value="'".$value."'";}
	#error_log('checkSlashes complete: '.$value);
	//finally, return the completed value
	return $value;
}

function safeTags(){
	return '<sub><sup><object><embed><param><img><style><address><pre><h1><h2><h3><h4><h5><h6><hr><p><br><em><u><i><b><strong><strike><font><blockquote><cite><section><a><ul><ol><li><span><div><table><thead><tbody><tfooter><tr><td><form><input><textarea><nobr><iframe>';
}

function fixOddChars($value,$noHTMLencode=0){
	#error_log('fixOddChars: '.$value);
	//if(strpos($value,'®')!==false){error_log('found ® in fixOddChars');}
	//encode HTML entities if this string is not already HTML
	//NOTE, we have this designation so strings created using HTML editors that have HTML tags (ie. <bold>) and tag atributes enclosed with quotes ARE NOT encoded
	//we also may not want to encode serialized arrays, or other non-HTML entities
	if(!$noHTMLencode){$value=convertToHTML($value);}
	//fix any other known possible messed up characters
	$checkChars=array('ÎÂ'=>'&reg;','Î Â'=>'&reg;','Â'=>'&reg;','Âå'=>'&reg;','Õþëå'=>'&reg;','ëå'=>'&reg;','å'=>'&reg;',
	'$reg;'=>'&reg;','Â®'=>'&reg;','Â ®'=>'&reg;','®¨'=>'&reg;','Ìâå¨'=>'&reg;','¨'=>'&reg;',
	'ª'=>'&#8482;',' &<'=>' &amp;<',' &>'=>' &amp;>','Õ'=>"'","ý"=>"",""=>"\r");
	/*$checkChars=array('ÎÂ'=>'&reg;','Î Â'=>'&reg;','Â'=>'&reg;','Âå'=>'&reg;','Õþëå'=>'&reg;','ëå'=>'&reg;','å'=>'&reg;',
	'$reg;'=>'&reg;','Â®'=>'&reg;','Â ®'=>'&reg;','®'=>'&reg;','®¨'=>'&reg;','Ìâå¨'=>'&reg;','¨'=>'&reg;',
	'ª'=>'&#8482;','™'=>'&#8482;','&trade;'=>'&#8482;','é'=>'&#8482;',
	'¥'=>'&#8226;','Ç'=>'&#8226;','•'=>'&#8226;','&bull;'=>'&#8226;','©'=>'&copy;',
	' & '=>' &amp; ',' &<'=>' &amp;<','Õ'=>"'","ý"=>"","…"=>"...",""=>"\r");*/
	foreach($checkChars as $badChar => $goodChar){$value=str_replace($badChar,$goodChar,$value);}
	return $value;
}

function alphaNumOnly($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0,$allowPunctuation=0){ //if allOkChars=1 use preset string of acceptable characters, otherwise use whatever was provided
	if(!$str){return;} //dont continue if string is empty
	#$retStr=preg_replace("/[^a-zA-Z0-9\s".(!empty($allOkChars)?($allOkChars==1?"\+\(\)\:\_\-\;\[\]\/\|\#".($allowCommas?"\,":"").($allowPunctuation?"\.\?\!":""):$allOkChars):"")."]/","",html_entity_decode(trim($str),ENT_COMPAT,'UTF-8')); #http://us.php.net/manual/en/regexp.reference.delimiters.php
	$retStr=preg_replace("/[^a-zA-Z0-9\s".(!empty($allOkChars)?($allOkChars==1?"\+\(\)\:\_\-\;\[\]\/\|\#":$allOkChars):"").($allowCommas?"\,":"").($allowPunctuation?"\.\?\!\'":"")."]/","",html_entity_decode(trim($str),ENT_COMPAT,'UTF-8')); #http://us.php.net/manual/en/regexp.reference.delimiters.php
	if($noLineBreaks){$retStr=removeLineBreaks($retStr);}
	if($noSpaces){$retStr=str_replace(" ",$noSpaces==2?"":"_",$retStr);}
	return $retStr;
}

//function just for php version appropriate escaping
function escapeString($value='',$trim=0){
	if(!$value){return '';}
	if($trim&&$value){$value=trim($value);}
	if(phpSubVersion()<4.3){$value=addslashes($value);}else{$value=processDB('escape',$value);}
	return $value;
}

//remove www. if exists
function removeWWW($value){
   if(!empty($value) && substr($value,0,4)=="www."){$value=substr($value,4,strlen($value));}
	return $value;
}


//function for checking to see that DB transactions happed OK
function checkConnection($result){
	global $swf;
	if(!$result){
		//if we cant access the DB, then bail
		$warning="Unable to access the database.<br>Please try again later.";
		if($swf){print "warning=".$warning;}else{header("Location: http://" .$_SERVER ['HTTP_HOST'] . "/_libs/access_router.php?accessArea=error&warning=".$warning);}
		exit;
	}
}

//function for use in forcing a case insensitive alphabetical sort with a call like: usort($dirFiles,'isort');
function isort($a,$b){
	if(ord(substr(strtolower($a),0,1)) == ord(substr(strtolower($b),0,1))) return 0;
	return (ord(substr(strtolower($a),0,1)) < ord(substr(strtolower($b),0,1))) ? -1 : 1;
}

//recursively detect all files in a directory tree and return as an associative array
function getDirectoryTree($outerDir="",$singleLevel=0,$fullPaths=0,$trimPath=""){ 
    $dirs=array_diff( scandir($outerDir), array(".","..",".DS_Store","Thumbs.db",".ftpquota")); 
    $dir_array=array(); 
    foreach($dirs as $d){ 
        if(is_dir($outerDir."/".$d)){$dir_array[$d]=getDirectoryTree( $outerDir."/".$d,$singleLevel,$fullPaths,$trimPath);}
        else{$dir_array[$d]=($fullPaths?($trimPath?str_replace($trimPath,"",$outerDir):$outerDir)."/":"").$d;}
    } 
	//if singleLevel argument was passed, convert this array to a single level array, not a nested array
	if($singleLevel){$dir_array=createSingleLevelArray($dir_array,1);}
	//return resulting array
    return $dir_array; 
}

function createSingleLevelArray($arr,$filePaths=0){
	global $recArrObj;
	$recArrObj=array();
	######  HOW DO WE PRESERVE THE SUBFOLDER FILE PATHS - IF $filePaths IS PASSED, NEED TO ADD THE KEYS TO THE RETURNED FILENAMES TO CREATE FULL PATHS  ###########
	#array_walk_recursive($arr, create_function('$val, $key, &$obj', 'array_push($obj[0], $val);'),array(&$ret));
	array_walk_recursive($arr, 'addToSingleLevelArray');
	return $recArrObj;
}
//function used by the createSingleLevelArray function above to populate the recArrObj recursively
function addToSingleLevelArray($val, $key){
	global $recArrObj;
	array_push($recArrObj, $val);
}

//function returning an array of all the files in a given folder (does NOT return any files beginning with '.' or 'Thumbs.db')
function fileArray($checkDir,$extList="",$excludeStr=""){
	$dirFiles=array();
	//only proceed if the requested directory exists
	if(is_dir($checkDir)){
		//$test=explode("PHP/",$_SERVER["SERVER_SOFTWARE"]);
		//PHP5 SCANDIR
		//if(substr($test[1],0,3)>=5.0){
		//	$dirFiles=scandir($checkDir);
		//}else{
		//PHP4 COMPLIANT WAY TO ACHIEVE THE SCANDIR RESULTS - use always to remove the .filename or Thumbs.db filenames
		@$dir=opendir($checkDir);
		while((@$file=readdir($dir))!==false){
			@$fileExt=strtolower(removeExt($file,0,1));
			@$fileNoExt=strtolower(removeExt($file,1,0));
			#error_log('fileExt='.$fileExt);
			//return all files if requested (EXCEPT any files starting with a period - never return these), otherwise filter out certain extensions (DONT REMEMBER WHY THIS IS DONE??) - also skip the excludeName if a string was sent
			#if(strpos($file,".")!==0 && ($extList==1 || ($file!="Thumbs.db" && @strpos("xml txt ico gif",$fileExt)===false)) && (!$excludeFiles || strpos($file,$excludeFiles)===false) && !is_dir($checkDir.'/'.$file)){
			if(strpos($file,".")!==0 && ($extList==1 || ($file!="Thumbs.db")) && (!$excludeStr || (strpos($excludeStr,$fileNoExt)===false && (!$fileExt || strpos($excludeStr,$fileExt)===false))) && !is_dir($checkDir.'/'.$file)){
				#print '<br>has ext in list: '.strpos("xml txt ico gif",$fileExt).'<br>add file: '.$file;
				array_push($dirFiles,$file);
			}
		}
		@closedir($dir);
		//}
		//if $extList was sent, return ONLY unique filenames, regardless of extensions, AND favor whatever extensions were sent in the $extList array
		if($extList){
			$newFiles=array();
			foreach($dirFiles as $curFile){
				//remove any file extension
				//if(substr($curFile,strlen($curFile)-4,1)=="."){
					//grab the extension WITHOUT the dot
					$curExt=removeExt($curFile,0,1);
					//reset curFile without the extension
					$curFile=removeExt($curFile,1,0);
				//}
				if(!array_key_exists($curFile,$newFiles)){
					//this filename is not already in the new array, so add it here as fileName => fileExtension
					$newFiles[$curFile]=$curExt;
				}else{
					//if this filename is already in the list, see if the current file has an extension from the extList, and if it does, replace the current file extension with the preferred extension 
					$savedExt=$newFiles[$curFile];
					//make sure the extList an array and not a comma speparated string
					if(!is_array($extList)){$extList=explode(',',$extList);}
					foreach($extList as $preferedExt){
						//always favor the earlier extensions in the extList (keep the saved extension if it appears earlier in the extList than the current extension)
						if(strtolower($savedExt)==strtolower($preferedExt)){
							break;
						}elseif(strtolower($curExt)==strtolower($preferedExt)){
							$newFiles[$curFile]=$curExt;break;
						}	
					}
				}
			}
			//now convert the newFiles list back into a dirFiles list
			$dirFiles=array();
			foreach($newFiles as $curFile => $curExt){$dirFiles[]=$curFile.($curExt?'.'.$curExt:'');}
		}
	}
	//sort the dirFiles array so that it appears in a natural, case insensative order
	natcasesort($dirFiles);
	//finally, return whatever files were found	
	return $dirFiles;
}

function findFiles($filePath,$extOnly){
	//setup default parameters if they are missing
	$folderPath=dirname($filePath);
	$fileName=basename($filePath);
	//remove any file extension
	$fileName=removeExt($fileName,1,0);
	//create an array of all the files in the directory were checking
	$dirFiles=fileArray($_SERVER['DOCUMENT_ROOT'].$folderPath,0);
	//if the fileName argument has an extension, simpy check for its existence and return true or false
	$foundFiles=array();
	foreach($dirFiles as $curFile){
		//grab the extension WITHOUT the dot
		$curExt=removeExt($curFile,0,1);
		//reset curFile without the extension
		$curFile=removeExt($curFile,1,0);
		if($curFile==$fileName){
			//if a match is found, place either the full file name, or just the extension in the $foundFiles array
			if($extOnly){$foundFiles[]=strtolower($curExt);}else{$foundFiles[]=$fileName.".".$curExt;}
		}
	}
	//the calling script will use the foundFiles array 
	return $foundFiles;
}

//function for string character cleanup - either a string, a single file or all files in a folder
function fixFileChars($curPath,$makeLower){
	$badChars=array(" ","(",")","\\","/",":","'","\"",";",",","&","%","?","^","~","|","#","@","^","`","{","}","[","]","+","=","<",">","*","!");
	$renameFile=1;
	if(is_dir($curPath)){
		//if curPath is a directory, operate on all legitimate files within it
		$dirFiles=fileArray($curPath,0);
	}elseif(is_file($curPath)){
		//if curPath is a file, operate on it only - break the full path into filename and folder path
		$dirFiles=array(basename($curPath));
		$curPath=dirname($curPath);
	}else{
		//if curPath is just a string, set that up here
		$dirFiles=array($curPath);
		$renameFile=0;
	}
	//now operate on all found files
	foreach($dirFiles as $curName){
		$startName=$curName;
		//replace any bad characters
		foreach($badChars as $curChar){$curName=str_replace($curChar,"_",$curName);}
		//make all file characters lower case
		if($lowerCase){$curName=strtolower($curName);}
		//now rename the actual file or return modified string
		if($renameFile){
			rename($curPath.'/'.$startName,$curPath.'/'.$curName);
		}else{
			return $curName;
		}
	}
}

//create a base64 encoded string with a multiple of 3 to avoid having the equal signs appended to the resulting string
function base64PaddedStr($tVal='',$enc=1,$padChar='|'){
	if($enc==1){ //encode if requested
		$t1=strval($tVal); //make sure provided value is a string
		$t2=strlen($t1); //charcter length of the provided string
		$t3=300-$t2; //subtract from a sufficiently high multple of 3 
		$tLen=$t2+($t3%3); //figure out the remainder required to be an even multiple of 3
		$t4=str_pad($t1,$tLen,$padChar); //add pipes to the end of the id string to create even multiple of 3
		$tRet=base64_encode($t4); //create final base64 encoded string
	}else{//assume decode
		$t1=explode($padChar,base64_decode($tVal));
		$tRet=$t1[0];
	}
	return $tRet; //return base64 string
}

//function to generate UUIDv4 unique identifier - https://stackoverflow.com/questions/2040240/php-function-to-generate-v4-uuid
function uuidv4(){
  $data = random_bytes(16);
  $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
  $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function implodeWithKeysVals($retArray=array(),$implodeChar=','){
   return implode($implodeChar,array_map(function ($a, $b) { return "$a: $b"; }, 
   array_keys($retArray),array_values($retArray)));
}

//function to generate a unique ID
function createID($maxLen=0,$allCaps=0){
	$newID=md5(microtime().rand());
	//limit the length of the returned ID if requested
	if($maxLen>0){$newID=substr($newID,0,$maxLen);}
	if($allCaps){$newID=strtoupper($newID);}
	return $newID;
}

//generate an incrementing ID based on time and microtime, so the value always increments - unique to 1/100 of a second
function createIncID($prefix="",$maxLen=0,$noDash=0,$noRand=0){
	$newID=(implode(($noDash?'':'-'),str_split(time().substr(microtime(),2,2),4)));
	if(!$noRand){$newID=strtoupper(createID(2)).substr($newID,2);} //change first 2 numbers for 2 random characters just to MAKE SURE we don't have a collision within the 1/100 second unique window
	if($prefix){$newID=$prefix.$newID;}
	if($maxLen){$newID=substr($newID,0,$maxLen);}
	return $newID;
}

//generate an incrementing ID based on the number of records in the current table - used for ecommerce
function createTableIncID($tbl="",$startVal=0,$numLen=4,$prefixLen=0,$prefixStr=""){
	$retID="";
	if($tbl){$retID=str_pad(processDB('queryRowCt',("SELECT `id` FROM `".$tbl."`"))+$startVal,$numLen,'0',STR_PAD_LEFT);}
	if($prefixLen>0){$retID=substr(strval(rand(0,9999999)),0,$prefixLen).'-'.$retID;}
	if($prefixStr){$retID=$prefixStr.'-'.$retID;}
	return $retID;
}

function returnSize($filePath="",$sizeFormat='MB'){
	@$filesize=intval(filesize($_SERVER['DOCUMENT_ROOT'].$filePath));
	if($filesize<1024){return $filesize." bytes";}
	$filesize=intval($filesize/1024);
	if($filesize<1024){return $filesize."KB";}
	$filesize=sprintf("%3.1f",($filesize/1024));
	return $filesize."MB";
}

function textMsgNumPrep($num="",$ret="",$country="",$retErr=0){
	$txtMsgCountries=accessData('txtMsgCountries');
	if(!$num=strval(preg_replace('/\D/','',trim($num)))){return "";} //digits only
	if($ret=='ckPfx'||$ret=='ckPfxAddPlus'){ //check to see if the provided number's prefix matches allowed country prefixes
		$numOK=0;
		foreach($txtMsgCountries as $c => $v){
			if(strpos($num,$v)===0){
				$numOK=1; if($ret=='ckPfx'){return 1;} break;
			}
		}
		if(!$numOK){return 0;} //if a prefix match wasnt found, the country for this number is not supported
	} 
	if($ret=='rmvPfx'){
		foreach($txtMsgCountries as $c => $v){
			if(strpos($num,$v)===0){
				$num=substr($num,strlen($v)); break; //once a match is found remove the prefix and exit the loop
			}
		}
	} 
	if($ret=='addPfx'||$ret=='addPfxPlus'||$ret=='addPfxSearch'){
      if(!$country&&$ret=='addPfxSearch'){
         $cCode=file_get_contents('http://api.hostip.info/country.php?ip='.$_SERVER['REMOTE_ADDR']); //https://stackoverflow.com/questions/12553160/getting-visitors-country-from-their-ip
         if(!$cCode||$cCode=='XX'){$cCode='US';}
      }else{
		   $cCode=$country?$country:'US';
      }
		if(strlen($cCode)>2){
			$cCodes=array_flip(selectLists('','countryCodes','','retarray',0));
			$cCode=$cCodes[$country]?$cCodes[$country]:'US';
		}
		$numPfx=$txtMsgCountries[$cCode];
		if(!$numPfx && $retErr){error_log('txtmsg no texts to specified country'); return "";}
		elseif($numPfx && strpos($num,$numPfx)!==0){$num=$numPfx.$num;} //add country code prefix if needed
	} 
	if($ret=='addPlus'||$ret=='addPfxPlus'||$ret=='ckPfxAddPlus'){
		$num=(strpos($num,'+')!==0?'+':'').$num;
	}
	return $num;
}

//3-2-23 DBH - centralized function for interacting with text messaging subscription script - used by subscription.php, account.php and txn_functions.php
function textMsgSubscription($msg="",$txtNum=""){
   if($msg && $txtNum && $_SESSION['masterPrefs']['txtMsgActive']=='yes'){ #&& $_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] <- not checking this here since this process could be independent of user accounts
      $relURL=accessData('txtMsgScript');
      #$msg='subscribe';
      #$head="X_INS_SEND: ".hashValue($msg,1)."\r\n"; ## ADD VALIDATION HEADER - NOT WORKING ##
      $data=http_build_query(array('twMsg'=>$msg,'twRecip'=>'+'.$txtNum,'rt'=>'send','X_INS_SEND'=>hashValue($msg,1)));//opt out not needed as these are just a couple one-off messages, not ongoing marketing messages
      #error_log('url: '.siteHostURL().$relURL.', data: '.$data.', head: '.$head); 
      do_post_request(siteHostURL().$relURL,$data/*,$head*/);
   }
} 

function hideSubscriptionOffers($dir='clear'){#error_log('hideSubscriptionOffers, dir: '.$dir);
   //6-21-22 DBH - set a cookie to note that subscription was a success and keep other subscription offerings from appearing
   if(!$_SESSION['noCookies']){setcookie('usrsub','yes',$dir=='clear'?1:time()+(86400*1280),'/',$_SERVER['HTTP_HOST'],accessData('liveSever')?1:0,1);}	
}


function subscriptionPostProcess($action="",$uEmail="",$uFirstName="",$uLastName="",$subscription="newsletter",$offsiteListID=""){
 	#error_log('subscriptionPostProcess, action='.$action.', email='.$uEmail.', subscription='.$subscription.', offsiteListID: '.$offsiteListID);
	//if a first name value was provide but no last name, attempt to split the first name value
	if($uFirstName && !$uLastName && strpos($uFirstName," ")!==false){$uName=explode(" ",$uFirstName,2); $uFirstName=$uName[0]; $uLastName=$uName[1];}
	//multiple subscription types may be period separated in $subscription argument
	$subscription=explode('.',$subscription);
	$isNewsletter=in_array('newsletter',$subscription)?1:0;
	
	//if the user selected to subscribe to newsletters, and there is an admin controlled email confirmation message and possibly file, send it here
	if(accessData('accountsSubscriptionsSendEmail') && $isNewsletter && $_SESSION['masterPrefs']['acctSignupEmailSend']!='no' && $_SESSION['masterPrefs']['acctSignupEmailMsg']){
		$GLOBALS['Subject']=$_SESSION['masterPrefs']['acctSignupSubject']?$_SESSION['masterPrefs']['acctSignupSubject']:$_SERVER['HTTP_HOST'].' - signup confirmation';
		$GLOBALS['Sender']=clientData("mailTo_accountAlerts"); 
		$GLOBALS['Recipient']=$uEmail;
		$GLOBALS['Message']=$_SESSION['masterPrefs']['acctSignupEmailMsg'];
		//if a file attachment is available for this email, add it here
		if(accessData('accountsSubscriptionsSendFile') && $_SESSION['masterPrefs']['acctSignupSendFile']){
			$GLOBALS['Attachments'][]=$_SERVER['DOCUMENT_ROOT'].$_SESSION['masterPrefs']['acctSignupSendFile'];
		}
		//send message - not tracking error here - this is a secondary function in this account signup
		$mRes=sendEmail('generalForm',accessData('liveServer')?0:1);
	}
	
	//if there is an offsite subscription service in use, process that as well - 3/13/23 - $offsiteListID added to accommodate member only signup list
	if(accessData('accountsSubscriptionsOffsite') && ($isNewsletter || $offsiteListID)){#error_log('process accountsSubscriptionsOffsite');
      if(!empty(accessData('accountsSubscriptionsOffsiteNoProcess'))){return;} //6-22-25 DBH - do not process on dev server if requested
		//route according to current offsite subscription service
		switch(accessData('accountsSubscriptionsOffsite')){
			case 'mailchimp': ## USING MailChimp API v3.0 ##
				$mailChimpAPI=accessData('mailChimpAPI');
				$mailChimpListID=$offsiteListID?$offsiteListID:accessData('mailChimpListID');
				$mailChimpTags=$subscription; //8-18-21 - send subscription types to the MailChimp list as tags
				if($_SESSION['masterPrefs']['mailchimpTag']){array_unshift($mailChimpTags,$_SESSION['masterPrefs']['mailchimpTag']);} //add additional general site tag if defined
				#error_log('action: '.$action.', mailChimpListID='.$mailChimpListID.', mailChimpAPI='.$mailChimpAPI);
				require_once(accessData('composer')."vendor/drewm/mailchimp-api/src/MailChimp.php"); //https://github.com/drewm/mailchimp-api
				$MailChimp = new \Drewm\MailChimp\MailChimp($mailChimpAPI);
				switch($action){
					case 'list': /*$result = $MailChimp->get('lists');print_r($result);*/ break;
					case 'subscribe':
						#error_log('mc subscribe: lists/'.$mailChimpListID.'/members, email: '.$uEmail.', FNAME: '.$uFirstName.', LNAME: '.$uLastName);
						$res = $MailChimp->post("lists/".$mailChimpListID."/members", [
							'email_address' => $uEmail,
							'merge_fields' => ['FNAME'=>$uFirstName, 'LNAME'=>$uLastName],
							'status' => 'subscribed',
							'tags'  => $mailChimpTags
						]);
						#ob_start(); print_r($res); $tmp=ob_get_clean(); error_log('mc res: '.$tmp);
					break;
					case 'unsubscribe':
						$subscriberHash = $MailChimp->subscriberHash($uEmail);
						$MailChimp->delete("lists/".$mailChimpListID."/members/".$subscriberHash);
					break;
				}
			break;
			case 'madmini': break;
			case 'constantcontact': break;
		}
	}
}

function linkTargetCheck($txt,$tgt="_blank",$includeLocal=0){ //4-24-25 NOPAIN - force any links in the provided content to open with the specified target
   
   $allTargets=array("_self","_top","_blank");
   $txt2=explode('<a ',$txt); 
   $inc=substr($txt,0,3)=='<a '?0:1;
   $ret=$inc==1?$txt2[0]:"";
   for($i=$inc;$i<count($txt2);$i++){
      $txt3=explode('>',$txt2[$i],2);
      if(stripos($txt3[0],'javascript')===false && ($includeLocal==1||(stripos($txt3[0],'"/')==false&&stripos($txt3[0],$_SERVER['HTTP_HOST'])==false))){
         if(stripos($txt3[0],'target=')!==false){
            foreach($allTargets as $curTgt){
               if($curTgt==$tgt){continue;}
               $txt3[0]=str_replace($curTgt,$tgt,$txt3[0]);
            }
         }else{
            $txt3[0].=' target="'.$tgt.'"';
         }
      }
      $ret.='<a '.$txt3[0].'>'.$txt3[1];
   }
   return $ret;
}

function checkValidURL($url,$altCk=0){ //NO PAIN used to validate all record URLs
   if($altCk){
      $handle = curl_init($url);
      curl_setopt($ch, CURLOPT_NOBODY, true);// Set the CURLOPT_NOBODY option to send a HEAD request
      curl_setopt($handle, CURLOPT_RETURNTRANSFER, TRUE);
      $response = curl_exec($handle);
      $httpCode = curl_getinfo($handle, CURLINFO_HTTP_CODE);
      curl_close($handle);
      return $httpCode!=404?1:0;
   }else{
      //Create a stream context with "ignore_errors" set to true
      $context = stream_context_create(['http' => ['ignore_errors' => true]]);
      $headers = get_headers($url, 0, $context);
      return strpos($headers[0],'404')===false?1:0;
   }
}

?>