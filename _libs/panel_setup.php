<?php
ini_set('session.gc_maxlifetime', 10800); //set admin session lifetime to 3 hours
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//1-23-25 Inspire - check for header host injection
validHostCheck();
//put the admin panels under https if required
if(accessData('adminHttps')){accessData('httpsReq');}
adjustMemoryLimit(192);
//grab panel helper scripts
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_process_prep.php");
//check user permissions
checkPanelUser(); $GLOBALS['adminPanels']=1;
//if in admin Panels, make sure user has admin status
if($_SESSION['accessArea']=="adminPanels"){checkPanelAdmin();}
//grab any passed variables
extract($_FILES);
#extract($_REQUEST);
#print_r($_REQUEST);
#print $_SERVER["QUERY_STRING"];
//make sure sent variables are clean
foreach($_REQUEST as $key => $val){if($key!='PHPSESSID'/* && !intval($key) && $val*/){
  # $noHTMLencode=is_array($val)||$key=='rTl'||$key=='rDs'||$key=='rDs2'||$key=='rFd'||strpos($val,"/_uploads/")!==false?1:0;
   #$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,$noHTMLencode,0,0);
	$$key=$GLOBALS[$key]=is_array($val)?$val:checkSlashes($val,0,0,1,1,1,1); #error_log($key.': '.$$key);
}} 

#error_log('panel_setup, curPanel: '.$_SESSION['curPanel']);
if(!empty($_SESSION['userProfile']['reqMfaPwd']) && !empty($newPanel)){$newPanel=$_SESSION['curPanel']='_welcome';} #12-23-21 - MAS - if multi-factor authentication is required, ONLY allow the welcome panel to display

/*//function checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
//tell the browser NOT to cache this page content IF the current panel is a folder - DOESNT SEEM TO BE WORKING...
#if(($newPanel && strpos($newPanel,"_folder__")===0) || (!$newPanel && strpos($_SESSION['curPanel'],"_folder__")===0)){sendNoCacheHeaders();}
//read site setup prefs into a global array
#accessData('setupPrefs','master'); - done in _setup.php now
//make sure sitePanel definitions are available
#if(!$_SESSION['sitePanels']){sitePanelSetup();} - done in _setup.php now*/
ob_start(); 
//setup opening HTML ?>
<!DOCTYPE HTML>
<html>
<head>
<title>Panel Display</title>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<?php
//check for navigation update if needed (if browser back/forward buttons were clicked)
print checkFrameset('navFrameUpdateNav');

#### CREATE ARRAYS OF CSS AND JS SCRIPTS FOR RECORD POP ####	
$fLoads=array(); 
 
#array for standard css files to be loaded
$fLoads['css-panel']=array('time'=>0,'type'=>'text/css; charset: UTF-8','files'=>array(
	'/_js/jquery/farbtastic/farbtastic.css',
	#'/_js/jquery/jquery-ui/css/start/jquery-ui-1.7.3.admin.css',
	'/_js/jquery/jquery-ui-start-theme-1.11.4/jquery-ui.css',
	'/_css/standard.css',
	'/_css/shared_site.css',
	'/_css/shared.css',
	'/_css/filters.css',
	'/_js/jquery/shadowbox/insource2/skin-fullpaths.css' //include directly now to reduce server round-trips	
));
#if(@$useSiteCSS){$fLoads['css-rec']['files']="/_css/content.css";}

#array for standard js files to be loaded in header
$fLoads['js-panel']=array('time'=>0,'type'=>'application/x-javascript','files'=>array(
	#"/_js/jquery/jquery-1.7.1.min.js",
	"/_js/jquery/jquery-1.8.3.min.js",
	#"/_js/jquery/jquery-1.10.1.min.js", 			//jquery 1.10 seems to mess up superfish functionality
	#"/_js/jquery/jquery-1.12.4.min.js" 							//1.12.4 is last v1 release
	#"/_js/jquery/jquery-migrate-1.2.1.min.js",		
	#"/_js/jquery/jquery-ui/jquery-ui-1.7.3.admin.js",
	#"/_js/jquery/jquery.lazyload.min.js",						//used in plaidhatbrand.com
	"/_js/jquery/jquery.lazy/jquery.lazy.min.js",				//new lazy load script
	"/_js/jquery/jquery-ui-start-theme-1.11.4/jquery-ui.js",
	"/_js/jquery/farbtastic/farbtastic.js",
	"/_js/jquery/jquery.scrollTo-1.4.2-min.js",
	"/_js/jquery/jq-progressctrl/jquery.progressctrl.packed.js",
	"/_js/jquery/shadowbox/jquery.shadowbox.manual.load.js", 	//use this shadowbox script to allow manual loading of the skin css and js files - include them here for better load optimization
	"/_js/jquery/shadowbox/insource/skin.js",					//use this shadowbox script to allow manual loading of the skin css and js files - include them here for better load optimization
	"/_js/jquery/jquery.qtip-1.0.0-rc3.min.js",
	"/_js/sharedTableBuilderOpts.js",
	"/_js/validator.js",
	"/_js/shared.js",
	"/_js/site.js",
	"/_js/admin-shared.js"
));

//determine the most recent date a file was modified in each file load group, and use that modification date as the filename to fetch
foreach($fLoads as $fType=>$fData){foreach($fData['files'] as $file){if(@filemtime($_SERVER['DOCUMENT_ROOT'].$file)>$fLoads[$fType]['time']){$fLoads[$fType]['time']=filemtime($_SERVER['DOCUMENT_ROOT'].$file);}}}

//move all of the fLoad data into session for use by the _file_loader.php script
$_SESSION['fLoads']=$fLoads;
?>
<!--load type css data-->
<link href="/fileloader_css-panel_<?php print $fLoads['css-panel']['time'].'_'.count($fLoads['css-panel']['files']); ?>" rel="stylesheet" type="text/css" />
<!--load panel javascript data-->
<?php print sharedJSvars(1); //retrieve standard JS setup variables from shared_lib.php ?>
<script type="text/javascript" src="/fileloader_js-panel_<?php print $fLoads['js-panel']['time'].'_'.count($fLoads['js-panel']['files']); ?>"></script>
<?php 
$ckPanel=!empty($newPanel)?$newPanel:$_SESSION['curPanel']; 
//add multifile uploader code if used on this page
if(!empty($_SESSION['sitePanels'][$ckPanel]['catMultiImage']) || !empty($_SESSION['sitePanels'][$ckPanel]['showUpload'])){ ?>
    <link href="/_css/uploader_admin.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="/_js/jquery/jquery-file-upload-9.7.0/js/vendor/jquery.ui.widget.js"></script>
    <script type="text/javascript" src="/_js/jquery/jquery-file-upload-9.7.0/js/jquery.iframe-transport.js"></script>
    <script type="text/javascript" src="/_js/jquery/jquery-file-upload-9.7.0/js/jquery.fileupload.js"></script>
<?php } 
//add code mirror setup ONLY if we're using the content editor or global_metadata control panels
if((isset($_SESSION['sitePanels'][$ckPanel]['panelFile']) && $_SESSION['sitePanels'][$ckPanel]['panelFile']=='_content_editor') || $ckPanel=='_global_metadata'){ ?>
	<script src="/_js/codemirror-2.16/lib/codemirror.js"></script>
    <link rel="stylesheet" href="/_js/codemirror-2.16/lib/codemirror.css">
    <script src="/_js/codemirror-2.16/mode/clike/clike.js"></script>
    <script src="/_js/codemirror-2.16/mode/javascript/javascript.js"></script>
    <script src="/_js/codemirror-2.16/mode/css/css.js"></script>
    <script src="/_js/codemirror-2.16/mode/xml/xml.js"></script>
    <script src="/_js/codemirror-2.16/mode/htmlmixed/htmlmixed.js"></script>
    <script src="/_js/codemirror-2.16/mode/php/php.js"></script>
    <link rel="stylesheet" href="/_js/codemirror-2.16/theme/default.css">
    <script src="/_js/codemirror-ui/js/codemirror-ui.js" type="text/javascript"></script>
    <link rel="stylesheet" href="/_js/codemirror-ui/css/codemirror-ui.css" type="text/css" media="screen" />
<?php } 
//4-21-23 adjust system checkbox and radio button input elements for chrome
if(accessData('isChrome')){ print '<style>.formTable input[type=checkbox],.formTable input[type=radio],#panelContentDiv input[type=checkbox],#panelContentDiv input[type=radio]{position:relative;top:2px;}</style>';}
?>
<!--local variable and function setup-->
<script type="text/javascript">
	//setup jQuery init functions
	$(document).ready(function(){
		//PNG FIX FOR IE 6
		//$(document).pngFix(); 	
	   // Use the each() method to gain access to each elements attributes
	   $('.qTipDisp').each(function(){
		  $(this).qtip({
			 content: $(this).attr('alt'), // Use the ALT attribute of the area map
			 position:{
				target:'mouse',
				corner:{
					target:'topMiddle',
					tooltip:'bottomMiddle'
				}
				//adjust:{x:0,y:(isIE?-1:-6),screen:true}
			 },
			 style: {
				fontSize:'11px',
				//lineHeight:'15px',
				fontWeight:'normal',
				padding: 4,
				background: '#f1f7fa',
				color: '#3a3f48',
				textAlign: 'center',
				border: {
					width: 0,
					radius: 4,
					color: '#3a3f48'
					},
				tip: {
					corner: 'bottomMiddle',
					//size: isIE?{x:8,y:6}:{x:10,y:0}
					size: {x:9,y:7}
				},
				name: 'light', // Inherit the rest of the attributes from this preset style
				classes: {
					//tooltip: isIE?'':'dropShad'
				}
			 }
		  });
	   });
		/*//lazy load any assigned images - http://www.appelsiini.net/projects/lazyload
		//alert($.isFunction($.fn.lazyload));
		if($.isFunction($.fn.lazyload)){
			$("img.lazy").show().lazyload({ //include show() here if starting with the .lazy class set to display:none
				skip_invisible : false, //load hidden images that are within the viewport - some may be hidden in collapsing divs
				//container: $("#container"),
				//event : "click", //trigger load on some event, rather than when appearing in the viewport
				//threshold : 200, //distance above the bottom of the viewport before loading
				effect : "fadeIn"
			});
		}*/
	});
	//setup refresh code
	//if(isIE==true && isWin==true){window.onbeforeunload=function(){refreshSetup();}}else{window.onunload=function(){refreshSetup();}}
	//set the panelScrollPos value when requested
	function captureScrollTop(){top.panelScrollPos=$(window).scrollTop();}	
	//load shadowbox skin
	Shadowbox.loadSkin('insource2','/_js/jquery/shadowbox');
	//onload functions
	window.onload=function(){
		$("#loadingPanelDiv").css("display","none");
		//$("#loadingPanelDiv").fadeOut(100);
		//$("#panelContentDiv").css('visibility','visible');
		//open any divs that were recorded as open
		showOpenDivs('navBottom');
		//scroll to the last position and reset panelScrollPos if it has value
		if(top.panelScrollPos>0){$(window).scrollTop(top.panelScrollPos); top.panelScrollPos=0;}
		//INITIALIZE SHADOWBOX
		Shadowbox.init({
			//skipSetup: true,
			//onOpen:shadowBoxOpen,
			//onClose:shadowBoxClose,
			displayCounter:true,
			animSequence:'sync',
			/*overlayColor:'#fff',*/
			resizeDuration:.35,
			fadeDuration:.35,
			initialHeight:200,
			initialWidth:300/*,
			animate:false,
			viewportPadding:10,
			overlayOpacity:.9*/
		});
	}
</script>
<style>
	.summaryTableWidth{
		min-width:760px;
		width:760px;
		width:auto !important;
	}
	#shadowbox_container{/*make sure shadowbox appears above any collapsing div layers*/
	  z-index: 100002;
	}
</style>
</head>
<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
<!--<div style="height:20px;width:2000px;background:url(/_images/shared/_nav/white-gradient.png) top left repeat-x;position:fixed;top:0px;left:0px;z-index:200;"></div>-->
<!--updating div-->
<div id="updatingDiv" class="updatingOverlay"><img src="/_images/shared/_loading/standard.gif" /><h3 id="updatingText">Updating Record</h3></div>
<div id="loadingPanelDiv" class="updatingOverlay" style="display:block;"><img src="/_images/shared/_loading/standard.gif" /><h3>Loading Panel</h3></div>
<!--display div-->
<div id="panelContentDiv" style="position:relative;">
<!--<div id="testDiv">test div</div>-->
<form action="#" id="batchOutputForm" method="post" target="_blank" style="position:fixed;top:-200px;left:-200px;"></form><?php //4-27-23 TLC HR added for use with any action within admin tables that need to process or submit via a secondary form (form_setup combined PDF output) ?>
<form action="/_libs/panel_setup.php" method="post" enctype="multipart/form-data" name="tableForm" id="tableForm" style="margin:0px;">	
<input type="hidden" name="useSiteCSS" id="useSiteCSS" value="<?php print !empty($useSiteCSS)?1:0; ?>" />
<table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0" <?php #if($_SESSION['accessArea']=="adminPanels"){print 'style="padding:10px;"';} ?>>
<tr>
<td align="center" valign="top">
<table id="contentTable" border="0" cellpadding="0" cellspacing="4" class="summaryTableWidth">
    <!--this first TD with the DIV forces the minimum width to take effect-->
    <tr><td><div class="summaryTableWidth"></div></td></tr><tr>
<?php $header=ob_get_clean();

//PANEL VARIABLES
//reset output variables
$alert="";$body="";$lazyImgs=1;
//reset result pages variables
$pageCount=0;$startRecord=0;$showRecords=0;
//if a new table is being called for ($newPanel=1), make sure this user has access to it.  if they don't, then default to the welcome screen
//NOTE that $_SESSION['curPanel'] is set to 'welcome' by the navFS.php frameset that calls this page for the first time
if(!empty($newPanel)){
	#NOTE that newPanel could be a panel area name and alternate file path.  admin permissions are always based on the first value of this type of newPanel, so split it and check here
	//check to see if $newPanel is available to the current user (if we are in the admin area), and if not, default to the welcome panel
	$newPanelData=explode("--",$newPanel);
	if($_SESSION['accessArea']=="adminPanels" && isset($_SESSION[$newPanelData[0]]) && $_SESSION[$newPanelData[0]]!=1){$_SESSION['curPanel']="_welcome";}else{$_SESSION['curPanel']=$newPanel;}
	//reset the curPage to 1 when we go to a new table
	$_SESSION['curPage']=1;
}
//curPage keeps track of multipage table displays, if a new curPage variable was sent, set the SESSSION to match, otherwise use the existing SESSION variable as the curPage
if(!empty($curPage)){$_SESSION['curPage']=$curPage;}else{$curPage=$_SESSION['curPage'];}
//reset the curPanel to the SESSION curPanel variable - this is used by the pagecount script
$curPanel=$_SESSION['curPanel']??'';
//setup navArea for pagecount script
$navArea="navBottom";
//split curPanel on double dash (if it is present) into a data array - 2nd value would be an alternative panel file to show for the curPanel
$tDisplayData=explode("--",$curPanel);
//split curPanel on double underscore (if it is present) into a data array (used primarily if curPanel references a file folder)
$tSetupData=explode("__",$curPanel);
//if $tDisplayData has more than one value, set the local curPanel=$tDisplayData[0] and use the second value as the absolute site path of the display file
if(count($tDisplayData)>1){
	$curPanel=$tDisplayData[0];$displayFile=$tDisplayData[1];
}else{
	//if $tDisplayData has only one value, setup default panel display (depending on access area) and leave curPanel alone
	if($_SESSION['accessArea']=="adminPanels"){$displayFile="/_panels/admin/".$tSetupData[0];}else{$displayFile="/_panels/site/".$tSetupData[0];}
}
//get current panel setup data (if any)
@$panelData=$_SESSION['sitePanels'][$curPanel];
//if an alternate database is needed for the current panel, make that connection here. NOTE - defaults will be used for any missing values
#if(@$panelData['altDB']){connectDB(@$panelData['altDB']['DBhost'],@$panelData['altDB']['DBuser'],@$panelData['altDB']['DBpswd'],@$panelData['altDB']['DBname']);}
if(@$panelData['altDB']){
	if($panelData['altDB']['DBname']){
		connectDB(@$panelData['altDB']['DBhost'],@$panelData['altDB']['DBuser'],@$panelData['altDB']['DBpswd'],@$panelData['altDB']['DBname']);
	}else{
		connectDB($panelData['altDB'][0],$panelData['altDB'][1],$panelData['altDB'][2],$panelData['altDB'][3]);
	}
}
//if we allow preview pages for this panel, check to see if any tmpPg records exist and delete them before continuing
if(@$panelData['allowPreview']){@$dTmpRes=processDB('query',"DELETE FROM `".$curPanel."` WHERE `tmpPg`='1'");}
//if an alternate panel filename was specified, use it for the displayFile variable
if(@$panelData['panelFile']){$displayFile="/_panels/admin/".$panelData['panelFile'];}
//setup panel to appear under http or https
#if($_SESSION['sitePanels'][$curPanel]['https']){accessData('httpsReq');}else{accessData('httpReq');}
//get current table title suffix - if a specific record suffix was specified, use it, otherwise use the default suffix associated with the current curPanel type
if(@$panelData['sfx']){$rType=$panelData['sfx'];}elseif($tSetupData[0]=="_folder"){$rType='File';}else{$rType='Record';}
#print_r($panelData);
//retrieve the panel data for the current panel
#print $curPanel.'<br>';
#print $_SERVER['DOCUMENT_ROOT'].$displayFile.".php";
if(@$displayFile){
	require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_variable_prep.php");
	require_once($_SERVER['DOCUMENT_ROOT'].$displayFile.".php");
}
//check to see if this particular panel should show up under https or not - NOTE we skip this if the entire admin section is to show up under https
//this requirement can be set in the _setup site panel definitions, or it can be set in the panel itself (useful for panels that dont appear in the site panels list, ie - order details)
if(!accessData('adminHttps')){
	if(@$panelData['https'] || (@function_exists('recordsDisplay') && @recordsDisplay('https'))){
		accessData('httpsReq');
	}else{
		accessData('httpReq');
	}
}

//RECORD OR FILE - PROCESS OR REMOVE (only allow admin users to do this)
if($_SESSION['accessArea']=="adminPanels" && !empty($editPanel)){
	//if we recieve and $editPanel variable, that means we are being asked to edit a table - do that here
	if($editPanel!=$curPanel){
		//there is a mismatch between command specified table and the saved $SESSON curPanel
		$alert.="<script language='JavaScript' type=\"text/javascript\">alert('Please re-select your table from the dropdown menu and try again.');</script>";
	}elseif($_SESSION[$curPanel]!=1){
		//the current user does not have permission to modify this table
		$alert.="<script language='JavaScript' type=\"text/javascript\">alert('You do not have permission to modify this table.');</script>";
	}elseif($updateDispOrder){
		#updateDispOrder='+rID+'|'+oldOrder+'|'+$("#dispOrderNew_"+rID).val()+'|'+catID;
		$oVals=explode("|",$updateDispOrder);
		//setup values to emulate the variable setup in the record pop where the dispOrderProcess function is usually called
		$GLOBALS['recordID']=intval($oVals[0]);
		$_SESSION['oldValues']['dispOrder']=$oVals[1];
		$GLOBALS['db__dispOrder']=$oVals[2];
		//update the orders of surrounding records - if there is a catID value provided, then this is a multi-level display order
		dispOrderProcess(array('multiLevel'=>$oVals[3]?1:0,'updateRecord'=>1,'updateCat'=>$oVals[3]));
		//clear the recordID so as not to potentially confuse any other scripts since this is panel view and no one record ID is active
		unset($GLOBALS['recordID']);
      recordsDisplay('dispOrderPostUpdate'); //7-22-25 SMEI added for reflexes table being used as categories for reflexqs table
	}elseif($updateBoolean){
		//update the provided boolean value
		$bVal=explode("|",$updateBoolean);
		if(count($bVal)==3){
         $recordID=intval($bVal[0]);
			@$res=processDB('query',"UPDATE `".$curPanel."` SET `".$bVal[1]."`='".($bVal[2]?1:0)."' WHERE `id`='".$recordID."' LIMIT 1");
			//see if a field should be updated as well - SETUP FOR MAS event cancellation notes 3/25/20
			if(!empty($updateField)){
				$fVal=explode("|",$updateField);
				@$res=processDB('query',"UPDATE `".$curPanel."` SET `".$fVal[0]."`='".escapeString($fVal[1])."' WHERE `id`='".$recordID."' LIMIT 1");
			}
			//get the record title for admin log recording if available
			$ckUpRes=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `id`='".$recordID."' LIMIT 1");
			$ckUpRow=processDB('assoc',$ckUpRes);
         $titleCol=$curPanel=='_users'?'userName':(isset($_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol'])?$_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol']:'title');
         $recTitle=$ckUpRow[$titleCol]?$ckUpRow[$titleCol]:(isset($ckUpRow['title'])?$ckUpRow['title']:(isset($ckUpRow['name'])?$ckUpRow['name']:'n/a')); //try to find a title for the current record for admin log update
			//update the admin log
			updateAdminLog($curPanel,$recordID,$recTitle,('Set '.$bVal[1].' to '.($bVal[2]?1:0)),('Change '.$bVal[1].' from '.($bVal[2]?0:1).' to '.($bVal[2]?1:0)/*.' on<br />'.$recTitle*/)); //update the admin log
			//now run any special post boolean update processing
			recordsDisplay('booleanPostUpdate');
		}
	}elseif($updatePageOrder){
		//update the pageOrder using sent variables
		require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/admin/_page_order.php');
		pageOrderProcess(1);
	}elseif($processFooterPages){
		//process footer page selections
		$footerPgData=array();
		foreach($GLOBALS as $catVar => $catID){
			if(strpos($catVar,'cat_rID_')===0){#error_log('here, catID='.$catID);
				//get the values for the current footer page link and update the footerPgData array
				$rID=strip_tags($catID);
				$oID=strip_tags($GLOBALS['cat_order_'.$rID]);
				$footerPgData[$oID.'_']=array(
					'id'=>$rID,
					'order'=>checkSlashes($GLOBALS['cat_order_'.$rID],0,0,0,0,1,1),
					'pID'=>checkSlashes($GLOBALS['cat_pID_'.$rID],0,0,0,0,1,1),
					'altTitle'=>checkSlashes($GLOBALS['cat_title_'.$rID],0,0,0,0,1,1),
					'altMobTitle'=>checkSlashes($GLOBALS['cat_mobTitle_'.$rID],0,0,0,0,1,1),
					'mobile'=>checkSlashes($GLOBALS['cat_mob_'.$rID],0,0,0,0,1,1),
					'approved'=>checkSlashes($GLOBALS['cat_pub_'.$rID],0,0,0,0,1,1)
				);
			}
		}
		//finally, sort and serialize the footerPgData for database insertion
		if(count($footerPgData)>0){ksort($footerPgData,SORT_NUMERIC);}
		//NOTE -- in order for this REPLACE action to work, the "name" column in _site_setup must be setup as a UNIQUE index - this will either insert or updated as needed
		processDB('query',"REPLACE INTO `_site_setup` (`name`,`prefs`,`tStamp`) VALUES('footer_pages','".escapeString(serialize($footerPgData))."','".time()."')");
	}elseif($processCats){
		//first retrieve data for any existing category records for this panel - create an array of current images
		$catsData=array();
		$catsRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".escapeString($curPanel)."'");
		while($catsRow=processDB('assoc',$catsRes)){$catsData['_'.$catsRow['id']]=$catsRow;}
      //shared category setup variables
      $catLogName=$_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']??'Category Name';
      $catLogTable=$_SESSION['sitePanels'][$curPanel]['ptl']??($_SESSION['sitePanels'][$curPanel]['plr']??ucwords($curPanel)).' : '.($_SESSION['sitePanels'][$curPanel]['catTitleExact']??'Categories');
      $catDesc2=$_SESSION['sitePanels'][$curPanel]['catDesc2']??0;
      $catFieldLink=$_SESSION['sitePanels'][$curPanel]['catFieldLink']?1:0;
      $catEncLink=$_SESSION['sitePanels'][$curPanel]['catEncLink']?1:0;
      $catLinkSuffix=$_SESSION['sitePanels'][$curTable]['catLinkSuffix']?'-ct':'';
		#remove any deleted categories from the database
		if(!empty($GLOBALS['cat_deleted'])){
         $dRes=processDB('query',"SELECT * FROM `_categories` WHERE `id` IN (".$GLOBALS['cat_deleted'].")");
         while($dRow=processDB('assoc',$dRes)){
            updateAdminLog($catLogTable,$dRow['id'],/*$catLogName.': '.*/$dRow['title'],'Delete Record',''); //update the admin log
         }
         $dRes2=processDB('query',"DELETE FROM `_categories` WHERE `id` IN (".$GLOBALS['cat_deleted'].")");
      }
		//now process any incoming category records
		foreach($GLOBALS as $catVar => $catID){
			//if we've found a category ID variable, update the categories table
			if(strpos($catVar,'cat_rID_')===0){#error_log('here, catID='.$catID);         
            //process the image upload if required
				if($GLOBALS['gal_image_'.$catID.'__new']){
					if(dbFileProcess(array('DBcol'=>'gal_image_'.$catID,/*'allowedExt'=>$okFormats,*/'overwriteOK'=>0,'uploadFolder'=>'_category_images'))){
						//if the file upload was successful, remove the generated db field variable and update the gal image variable with the uploaded image path
						$GLOBALS['gal_image_'.$catID]=$GLOBALS['db__gal_image_'.$catID]; unset($GLOBALS['db__gal_image_'.$catID]);
					}
				//remove image if it was deleted - NOTE DELETING THESE IMAGES FOR NOW
				#}elseif($GLOBALS['gal_image_'.$rID]!="" && in_array($GLOBALS['gal_image_'.$rID],$rmImages)){
				#	unset($rmImages[$GLOBALS['gal_image_'.$rID]]);
				}
				//prepare the category lookupURL //7-16-24 updated - if catFieldLink is available, DO NOT modify, assume it is already complete
            $useCatFieldLink=$catFieldLink&&$GLOBALS['cat_field_'.$catID]?1:0;
				$cLink=$useCatFieldLink?$GLOBALS['cat_field_'.$catID]:$GLOBALS['cat_title_'.$catID];
				$cLink=$catEncLink?urlencode(base64_encode($cLink)):(!$useCatFieldLink?urlPrepString($cLink).$catLinkSuffix:$cLink); 
				//determine if this is an existing category, or a new category
				if(!$GLOBALS['cat_oldOrder_'.$catID]||!array_key_exists('_'.$catID,$catsData)){#error_log('add NEW, catID: '.$catID);
					$qStr="INSERT INTO `_categories` (`group`,`title`,`description`,".($catDesc2?"`description2`,":"")."`dispOrder`,`lookupURL`,`toggle`,`toggle2`,`field`,`image`,".
               (!empty($GLOBALS['gal_image2_'.$catID])?"`image2`,":"")."`gallery`,`subcat`,`nonNav`,`approved`,`tStamp`)";
					$qStr.=" VALUES('".$curPanel."','".escapeString($GLOBALS['cat_title_'.$catID])."','".escapeString(@$GLOBALS['cat_desc_'.$catID]).($catDesc2?"','".escapeString($GLOBALS['cat_desc2_'.$catID]):"")."','".
               $GLOBALS['cat_order_'.$catID]."','".escapeString($cLink)."','".intval($GLOBALS['cat_tog_'.$catID])."','".intval($GLOBALS['cat_tog2_'.$catID])."','".escapeString($GLOBALS['cat_field_'.$catID])."','".
               escapeString($GLOBALS['gal_image_'.$catID])."','".(!empty($GLOBALS['gal_image2_'.$catID])?escapeString($GLOBALS['gal_image2_'.$catID])."','":"").
               $GLOBALS['cat_gallery_'.$catID]."','".intval($GLOBALS['cat_subcat_'.$catID])."','".intval($GLOBALS['cat_nav_'.$catID])."','".intval($GLOBALS['cat_pub_'.$catID])."','".time()."')"; #error_log($qStr);
					$uRes=processDB('query',$qStr);
               $newRecID=processDB('insertID',$uRes);
               $recAlts="";
               if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle'])){$recAlts.=($recAlts?'<hr />':'').'<strong>'.$_SESSION['sitePanels'][$curPanel]['catToggle'].' set to:</strong> '.$GLOBALS['cat_tog_'.$catID];}
               if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle2'])){$recAlts.=($recAlts?'<hr />':'').'<strong>'.$_SESSION['sitePanels'][$curPanel]['catToggle2'].' set to:</strong> '.$GLOBALS['cat_tog2_'.$catID];}
               $recAlts.=($recAlts?'<hr />':'').'<strong>Published set to:</strong> '.$GLOBALS['cat_pub_'.$catID];
               updateAdminLog($catLogTable,$newRecID,/*$catLogName.': '.*/$GLOBALS['cat_title_'.$catID],'New Record',$recAlts); //update the admin log
            }else{
					$qStr="UPDATE `_categories` SET `title`='".escapeString(convertToHTML($GLOBALS['cat_title_'.$catID]))."',`description`='".escapeString($GLOBALS['cat_desc_'.$catID]??"").//9-16-26 - allow desc1 to be HTML #escapeString(convertToHTML($GLOBALS['cat_desc_'.$catID]??"")).
               ($catDesc2?"',`description2`='".escapeString($GLOBALS['cat_desc2_'.$catID]):""). //10-10-24 TWRP - allow description2 to be HTML - DO NOT HTML ENCODE
					"',`lookupURL`='".escapeString($cLink)."',`toggle`='".intval($GLOBALS['cat_tog_'.$catID])."',`toggle2`='".intval($GLOBALS['cat_tog2_'.$catID])."',`field`='".escapeString($GLOBALS['cat_field_'.$catID]).
               "',`image`='".escapeString($GLOBALS['gal_image_'.$catID])."',".(!empty($GLOBALS['gal_image2_'.$catID])?"`image2`='".escapeString($GLOBALS['gal_image2_'.$catID])."',":"").
               "`gallery`='".$GLOBALS['cat_gallery_'.$catID]."',`subcat`='".intval($GLOBALS['cat_subcat_'.$catID]).
               "',`nonNav`='".intval($GLOBALS['cat_nav_'.$catID])."',`approved`='".intval($GLOBALS['cat_pub_'.$catID])."',`dispOrder`='".$GLOBALS['cat_order_'.$catID]."' WHERE `id`=".intval($catID)." LIMIT 1";
					#error_log($qStr);
					$uRes=processDB('query',$qStr);
               $catComp=processDB('queryAssoc',"SELECT * FROM `_categories` WHERE `id`=".intval($catID));
               $ignoreVals=['dispOrder','tStamp','lookupURL'];
               foreach($ignoreVals as $ign){unset($catComp[$ign]);unset($catsData['_'.$catID][$ign]);}
               if($catComp!=$catsData['_'.$catID]){#error_log('LOG CHANGE for '.$catID);
                  $recAlts="";
                  foreach($catComp as $cK => $cV){
                     if($cV!=$catsData['_'.$catID][$cK]){
                        if($cK=='toggle'&&!empty($_SESSION['sitePanels'][$curPanel]['catToggle'])){$logColName=$_SESSION['sitePanels'][$curPanel]['catToggle'];}
                        elseif($cK=='toggle2'&&!empty($_SESSION['sitePanels'][$curPanel]['catToggle2'])){$logColName=$_SESSION['sitePanels'][$curPanel]['catToggle2'];}
                        elseif($cK=='title'){$logColName=$catLogName;}
                        elseif($cK=='approved'){$logColName='Published';}
                        else{$logColName=ucwords(str_replace('_',' ',$cK));}
                        $recAlts.=($recAlts?'<hr />':'').'<strong>'.$logColName.' changed to:</strong> '.$cV.' <strong>from:</strong> '.$catsData['_'.$catID][$cK];
                     }
                  } #error_log('recAlts: '.$recAlts);
                  updateAdminLog($catLogTable,$catID,/*$catLogName.': '.*/$GLOBALS['cat_title_'.$catID],'Update Record',$recAlts); //update the admin log
               }
					//if there are item records assigned to this category in the current table, AND the order has changed, update the dispOrder and category fields in those matching table records
					if(intval($GLOBALS['cat_items_'.$catID])>0 && $GLOBALS['cat_oldOrder_'.$catID]!=$GLOBALS['cat_order_'.$catID] && empty($_SESSION['sitePanels'][$curPanel]['nonCatDispOrder'])){
						$tRes=processDB('query',"SELECT `id`,`dispOrder` FROM `".$curPanel."` WHERE `category`='".$catID."'");
						while($tRow=processDB('assoc',$tRes)){
							if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
							$orderArr=str_split($tRow['dispOrder'],$slotSize); 
							$catLevel=count($orderArr)-2;
							$orderArr[$catLevel]=str_pad($GLOBALS['cat_order_'.$catID],$slotSize,"0",STR_PAD_LEFT); 
							$newDispOrder=implode('',$orderArr);
							$uRes=processDB('query',"UPDATE `".$curPanel."` SET `dispOrder`='".$newDispOrder."' WHERE `id`='".$tRow['id']."' LIMIT 1");
						}
					}
				}
			}
		}
	}elseif($process_subcat){#error_log('here');
		$optPfx='subcat';
		//first retrieve data for any existing category records for this panel - create an array of current images
		#remove any deleted categories from the database
		if(@$GLOBALS[$optPfx.'_deleted']!=""){@$dRes=processDB('query',"DELETE FROM `_categories` WHERE `id` IN (".$GLOBALS[$optPfx.'_deleted'].")");}
		//get a list if all columns in the current curPanel table
		$checkCols=array(); 
		$colCheck=processDB('query',"SELECT * FROM `".$curPanel."` LIMIT 1");
		while($curColObj=processDB('field',$colCheck)){array_push($checkCols,$curColObj->name);}
		//now process any incoming category records
		foreach($GLOBALS as $subcatVar => $subcatID){
			//if we've found a subcategory ID variable, update the categories table
			if(strpos($subcatVar,$optPfx.'_rID_')===0){#error_log('here, subcatID='.$subcatID);
            //6-30-25 DRP - adding ordering data if available for subcat filter groups
            $ordData=($GLOBALS[$optPfx.'_gpOrder_'.$subcatID]??'').'|'.($GLOBALS[$optPfx.'_gpOrderFirst_'.$subcatID]??'').'|'.($GLOBALS[$optPfx.'_gpOrderLast_'.$subcatID]??'');
				//determine if this is an existing subcategory, or a new subcategory
				if(!$GLOBALS[$optPfx.'_oldOrder_'.$subcatID]){
					$qStr="INSERT INTO `_categories` (`group`,`title`,`gallery`,`dispOrder`,`lookupURL`,`toggle`,`toggle2`,`approved`,`tStamp`)";
					$qStr.=" VALUES('".$curPanel."_".$optPfx."','".escapeString($GLOBALS[$optPfx.'_title_'.$subcatID])."','".escapeString($ordData)."','".$GLOBALS[$optPfx.'_order_'.$subcatID]."','".
					escapeString(urlPrepString($GLOBALS[$optPfx.'_title_'.$subcatID]))."','".$GLOBALS[$optPfx.'_relMatch_'.$subcatID]."','".$GLOBALS[$optPfx.'_hide_'.$subcatID]."','".$GLOBALS[$optPfx.'_pub_'.$subcatID]."','".time()."')";
					$uRes=processDB('query',$qStr); 
					$subcatID=processDB('insertID');
				}else{
					$qStr="UPDATE `_categories` SET `title`='".escapeString(convertToHTML($GLOBALS[$optPfx.'_title_'.$subcatID]))."',`gallery`='".escapeString($ordData)."',`dispOrder`='".$GLOBALS[$optPfx.'_order_'.$subcatID].
					"',`lookupURL`='".escapeString(urlPrepString($GLOBALS[$optPfx.'_title_'.$subcatID]))."',`toggle`='".$GLOBALS[$optPfx.'_relMatch_'.$subcatID]."',`toggle2`='".$GLOBALS[$optPfx.'_hide_'.$subcatID].
					"',`approved`='".$GLOBALS[$optPfx.'_pub_'.$subcatID]."' WHERE `id`='".$subcatID."' LIMIT 1";
					#error_log($qStr);
					$uRes=processDB('query',$qStr);
					updateAdminLog('_categories',$catID,'Subcategory Name: '.$GLOBALS[$optPfx.'_title_'.$catID],'Update Record'); //update the admin log
				}
				//check for the presence of a column in the curPanel table for this subcat option, and create if needed
				if(!in_array('subcat_'.$subcatID, $checkCols)){
					$makeCol=@processDB('query',"ALTER TABLE `".$curPanel."` ADD `subcat_".$subcatID."` varchar(250) NOT NULL");
				}
			}
		}
	}elseif($removeRecords){ #error_log('removeRecords: '.$removeRecords);
      if(!table_exists($curPanel)){ //if not updating a table, directly remove indicated files
         $fileCkDir=strpos($curPanel,"_folder__")===0?$tSetupData[1]:$curPanel;
         $removeList=explode(",",$removeRecords);
         foreach($removeList as $curFile){removeFiles('fileSearch',$curFile,$fileCkDir,1);}
			updateAdminLog($curPanel,0,'-- update from panel view --',('Deleted Data: '.$removeRecords)); //update the admin log
			//now run any special deletion processes for these files
			@recordsDisplay('delete');
		}else{
         $delRows=[];
         $dRes=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `id` IN (".$removeRecords.")");
         while($dRow=processDB('assoc',$dRes)){$delRows[]=$dRow;}
			//if the global markDeleted=1, then we are simply marking these records as deleted, and NOT actually deleting anything
			if(@$GLOBALS['markDeleted']){
				//first run any special deletion processes for this panel for (both regular and marked deletions)
				@recordsDisplay('delete');
				//then mark all records as deleted
				$result=processDB('query',"UPDATE `".$curPanel."` SET `deleted`='1' WHERE `id` IN (".$removeRecords.")");
				@recordsDisplay('postDelete');
			}else{ 
            $result=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `id` IN (".$removeRecords.")");
				//if database records were found, create an array of column names which START WITH 'myfile' or 'myimg' (ignore shared file columns which START WITH 'libfile' or 'libimg')
				$deleteCols=array();
				while($curField=processDB('field',$result)){#error_log($curField->name);
					if(strpos($curField->name,'myfile')===0||strpos($curField->name,'myimg')===0){array_push($deleteCols,$curField->name);}
				}
				//now, if any myfilexx or myimgxx columns were found, delete their file content here
				if(count($deleteCols)>0){
					//reset the internal DB pointer to the first row
					@processDB('seek',$result,0);
					//$allDeleted=1;
					while(@$row=processDB('assoc',$result)){
						//check each record's file column for a filename entry
						foreach($deleteCols as $delCol){#error_log('delCol: '.$delCol);
							if($row[$delCol]){#error_log('file value found: '.$row[$delCol]);
								//if the current column contains any filename data, use it to remove files from the server
								//HOWEVER, if any other record in the current data table also references the current image, DO NOT remove the image from the server
                                          #error_log("SELECT * FROM `".$curPanel."` WHERE `".$delCol."`='".escapeString($row[$delCol])."'");
								@$resultCK=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `".$delCol."`='".escapeString($row[$delCol])."'");
								if(!@processDB('rowCt',$resultCK) || @processDB('rowCt',$resultCK)<=1){removeFiles('fileSearch',$row[$delCol],$curPanel,1);}
								/*//if any other entries in this table use this file, delete those entries as well
								$result2=processDB('query',"DELETE FROM `".$curPanel."` WHERE `".$delCol."`='" .$row[$delCol]."'");
								if(!$result2){$alert.="<script language='JavaScript' type=\"text/javascript\">alert('Unable to delete some related records.');</script>";}
								*/
							}
						}
					}
					//alert user if not all files were deleted
					/*if($allDeleted!=1){$alert.="<script language='JavaScript' type=\"text/javascript\">alert('Unable to remove all of the selected files from the server.');</script>";}*/
				}
				//now run any special deletion processes for this panel for (both regular and marked deletions)
				@recordsDisplay('delete');
				//now do actual database record deletions
				$result=processDB('query',"DELETE FROM `".$curPanel."` WHERE `id` IN (".$removeRecords.")");
				@recordsDisplay('postDelete');
			}
			//if unable to complete record deletion, alert the user
			if(!$result){$alert.="<script language='JavaScript' type=\"text/javascript\">alert('Unable to delete the specified records.');</script>";}
			else{
            #updateAdminLog($curPanel,0,'-- update from panel view --',('Deleted Rows: '.$removeRecords));} //update the admin log
            foreach($delRows as $dRow){
               $titleCol=$curPanel=='_users'?'userName':($_SESSION['sitePanels'][$curPanel]['assetOps']['titleCol']??'title');
               $recTitle=$dRow[$titleCol]??($dRow['title']??($dRow['name']??(!empty($dRow['firstName'])?$dRow['firstName'].' '.$dRow['lastName']:$curPanel.' record')));
               updateAdminLog($curPanel,$dRow['id'],$recTitle,'Deleted Record',''); //update the admin log
            }
         }
            
		}
	}elseif($updateRecords){
		//if the updateRecords variable was sent, call the particular update function for this panel
		@recordsDisplay('update');
	}
}

//RECORD SET OR FOLDER FILES TABLE SETUP FUNCTION
function recordsSetup($showDelete,$showEdit,$rowSpan){#error_log('recordsSetup');
	global $curPanel, $body, $tblHasRows, $totalRows, $showRows, $result, $row, $dirFiles, $showFiles, $showItems, $curFile, $tSetupData, $panelData, $rType, $hideTitle, $hideH1;
	global $itemID, $itemQty, $warning, $xlsOutput, $customXLS, $xlsDataColsOnly, $rowInc;
   checkTableSetup($curPanel,1); //make sure the current table exists, also sets tblHasRows for global use
	//if the noDel=1 or noEdit=1 in _setup for this table was specified, automatically set showDelete and showEdit=0
	if(@$_SESSION['sitePanels'][$curPanel]['noDel']==1){$showDelete=0;}
	if(@$_SESSION['sitePanels'][$curPanel]['noEdit']==1){$showEdit=0;}
	//first - for order areas, process quantity removals here
	if(strpos($_SESSION['curPanel'],'order_')===0){if(@$itemID && $itemQty=='remove'){unset($_SESSION['orderItems'][$curPanel][$itemID]);$itemID="";$itemQty="";}}
	//prep record filters - if requested
	$filterHTML=!$tblHasRows?"":prepFilters(recordsDisplay('filters'),$panelData['plr']);
	//setup subtitle HTML if not generating XLS - this needs to come before the hardcodeFilters step - _page_setup branch variable setup here used in hardcodeFilters below
   $subtitle=!$xlsOutput?recordsDisplay('subtitle'):"";
   if($tblHasRows){
      //add any hard coded filters for this panel
      recordsDisplay('hardcodeFilters');
      //4-26-23 TLC HR - if generating spreadsheet output, save the complete filterstring in a session variable in case the current output is a page and later csv or xls output needs to reuse the initial filterstring used to generate the page
      //sessfilters value is setup in _xls_filters.php when output is viewed as a page and CSV and XLS output buttons are displayed (only when _xls_filters.php is called indirectly as a panel_setup.php include during initial filtering using POST values)
      #error_log($GLOBALS['filterString']);
      if($xlsOutput){#error_log($_REQUEST['fExt']);
         if($_REQUEST['sessfilters']&&$_SESSION['xlsOutputFilterString']){$GLOBALS['filterString']=$_SESSION['xlsOutputFilterString'];$GLOBALS['filterSelections']=$_SESSION['xlsOutputFilterSelections'];}
         else{$_SESSION['xlsOutputFilterString']=$GLOBALS['filterString'];$_SESSION['xlsOutputFilterSelections']=$GLOBALS['filterSelections'];}
      }
      //create page count hidden variables
      $body.=pageCount();
      //now, if the xlsOutput variable was sent, the filtered content of this data table is meant for xls output, so set that up here
      if($xlsOutput){require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_xls_filters.php");exit;}
   }
	//setup current table title 
	$body.='<td width="100%" align="center">';
	//hide the title if requested
	if(empty($hideH1)){
		$body.='<h1 style="margin-bottom:0px;padding-bottom:10px;">';
		if(empty($hideTitle)){$body.=$panelData['ptl']??$panelData['plr'];}
		//now add any custom sub titling
		$body.=recordsDisplay('title');
		$body.='</h1>';
	}
   
	//get possible subtitles and controls - pgControls will ALWAYS go below warning & page nav
	#if(!$GLOBALS['pControlTotal']){$body.=$subtitle;}
   $subTitleArr=explode('<div class="panelOptionsDiv',$subtitle,2);
   $body.=$subTitleArr[0];
	//display any warnings
	if($warning){$body.='<div class="bodyBoldWarning" style="margin:10px;">'.$warning.'</div>';}
	//create top page flip controls - if needed
	if($tblHasRows){$body.=pageNav();}
	//place control HTML here - if subtitle HTML contained controls, show then here, otherwise check for pageControls
	$body.=count($subTitleArr)>1?'<div class="panelOptionsDiv'.$subTitleArr[1]:recordsDisplay('pageControls');
	//add current filters - if requested
	$body.=$filterHTML;
	//add table opening HTML
	$body.='
	<table id="recsDispTbl" width="100%" border="1" cellpadding="7" cellspacing="0" class="tableSetup" style="margin-bottom:11px;">';
	if(!$tblHasRows||$totalRows==0){
		$body.='<tr><td width="100%" align="center" style="padding:15px;" class="bodyBoldWarning">No '.$rType.'s Found</td></tr>';
	}else{
		$body.='<thead><tr class="tableHeader">';
		//include the edit and delete columns only if requested
		if($showDelete){
         #error_log('newFilters: '.$GLOBALS['newFilters'].', useSavedFilters: '.$GLOBALS['useSavedFilters']);
         $body.='<td width="60" align="center" rowspan="'.$rowSpan.'" colspan="2"><a class="deleteHeaderBtn" href="javascript:top.deleteRecords();" class="tableHeadHot" style="text-decoration:none;"
         onMouseOver="top.imageSwap(\'enter\',\'iconRemove_all\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'iconRemove_all\',\'navBottom\')"><nobr><img 
         id="iconRemove_all" name="iconRemove_all" src="/_images/shared/icon_remove_norm.gif" border="0" alt="remove-all" style="margin-right:5px;" />Delete</nobr></a>'.
         //11-17-26 NOPAIN practitioners - adding delete all header option
         ($_SESSION['sitePanels'][$curPanel]['deleteAllHeader']||($_SESSION['sitePanels'][$curPanel]['deleteAllFiltered'] && ($GLOBALS['newFilters']||$GLOBALS['useSavedFilters']))?'<a href="javascript:top.deleteRecords(\'all\');" class="tableHeadDeleteAll">Delete All</a>':'').'</td>';
      }
		if($showEdit){$body.='<td width="40" align="center" rowspan="'.$rowSpan.'">'.($_SESSION['sitePanels'][$curPanel]['noUpdate']?'Details':'Edit').'</td>';}
		//get the custom table header titles
		$body.=recordsDisplay('header');
		$body.='</tr></thead>';
		//get record data for display
		$rowInc=0;
		if($tSetupData[0]=="_folder"){
			//if showFIles has a value, we're looking at a folder of files
			//while($curFile=array_unshift($showFiles)){
			foreach($showFiles as $curFile){
				$rowInc++;
				$body.="\n<tr id=\"tr".$rowInc."\" class=\"";
				//alternate the row colors
				if($rowInc&1){$body.="rowOdd\">";}else{$body.="rowEven\">";}
				//add the standard record edit/delete controls if requested - catch any possible record specific cancellation to the delete and edit button availability
				if($showDelete){
					$noDelete=recordsDisplay('noDelete');
					$body.='<td align="center" valign="middle" width="25"'.($noDelete?' class="crosshatchBkgd"':'').'><input type="checkbox" class="panelDeleteBtn" name="deleteBtn_'.$rowInc.'" id="deleteBtn_'.$rowInc.'" value="'.$curFile.'"'.($noDelete?' disabled="disabled"':'').' onclick="updateDeleteHeader();" /></td>';
					$body.='<td align="center" valign="middle" width="25"'.($noDelete?' class="crosshatchBkgd"':'').'>';
					if($noDelete){
						$body.='<img id="iconRemove_'.$rowInc.'" name="iconRemove_'.$rowInc.'" src="/_images/shared/icon_removeLg_dead.png" border="0" alt="" />';
					}else{
						$body.='<a name="deleteOneBtn_'.$rowInc.'" id="deleteOneBtn_'.$rowInc.'" href="javascript:top.deleteRecords(\''.$curFile.'\',\''.recordsDisplay('deleteXtraMsg').'\')" 
						onMouseOver="top.imageSwap(\'enter\',\'iconRemove_'.$rowInc.'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'iconRemove_'.$rowInc.'\',\'navBottom\')"><img 
						id="iconRemove_'.$rowInc.'" name="iconRemove_'.$rowInc.'" src="/_images/shared/icon_removeLg_norm.png" border="0" alt="remove" style="display:block;" /></a>';
					}
					$body.='</td>';
				}
				if($showEdit){
					$body.='<td align="center" valign="middle"'.(recordsDisplay('noEdit')?' class="crosshatchBkgd"':'').'>';
					if(recordsDisplay('noEdit')){
						$body.='<img id="editBtn_'.$rowInc.'" name="editBtn_'.$rowInc.'" src="/_images/shared/icon_edit_dead.gif" border="0" alt="" />';
					}else{
						$body.='<a name="editBtn_'.$rowInc.'" id="editBtn_'.$rowInc.'" href="javascript:top.popupGate(\'editRecords\',\''.$curFile.'\')" 
						onMouseOver="top.imageSwap(\'enter\',\'iconEdit_'.$rowInc.'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'iconEdit_'.$rowInc.'\',\'navBottom\')"><img 
						id="iconEdit_'.$rowInc.'" name="iconEdit_'.$rowInc.'" src="/_images/shared/icon_editLg_norm.png" border="0" alt="edit" style="display:block;" /></a>';
					}
					$body.='</td>';
				}
				//get custom table data
				$body.=recordsDisplay('content');
				//add tr mouse events
				$body.="\n".'<script type="text/javascript">';
					$body.='var tr'.$rowInc.'Clr=$("#tr'.$rowInc.'").css("background-color");';
					$body.='$("#tr'.$rowInc.'").on("mouseenter",function(){$("#tr'.$rowInc.'").css("background-color","#fdfbca");});';
					$body.='$("#tr'.$rowInc.'").on("mouseleave",function(){$("#tr'.$rowInc.'").css("background-color",tr'.$rowInc.'Clr);});';
				$body.="</script>\n";
				$body.='</tr>';
			}
		}elseif(strpos($_SESSION['curPanel'],'order_submit')===0){
			//display the current order items
			foreach($showItems as $row){
				$rowInc++;
				$body.="\n<tr class=\"";
				//alternate the row colors
				if($rowInc&1){$body.="rowOdd\">";}else{$body.="rowEven\">";}
				//get custom table data
				$body.=recordsDisplay('content');
				$body.='</tr>';
			}
		}else{
			//if not a folder of files, assume database records
			while($row=processDB('assoc',$result)){
				$rowInc++;
				$body.="\n".'<tr id="tr'.$row["id"].'" class="';
				//alternate the row colors
				if($TRclass=recordsDisplay('TRclass')){$body.=$TRclass.'">';}
				elseif($rowInc&1){$body.='rowOdd">';}else{$body.='rowEven">';}
				//add the standard record edit/delete controls if requested - catch any possible record specific cancellation to the delete and edit button availability
				if($showDelete){
					$noDelete=@$row['noDelete']||$_SESSION[$curPanel.'-no_delete']?1:recordsDisplay('noDelete');
					$body.='<td align="center" valign="middle" width="25"'.($noDelete?' class="crosshatchBkgd"':'').'><input type="checkbox" class="panelDeleteBtn" name="deleteBtn_'.$rowInc.'" id="deleteBtn_'.$rowInc.'" 
               value="'.$row["id"].'"'.($noDelete?' disabled="disabled"':'').' onclick="updateDeleteHeader();" /></td>'.
					'<td align="center" valign="middle" width="25"'.($noDelete?' class="crosshatchBkgd"':'').'>';
					if($noDelete){
						$body.='<img id="iconRemove_'.$rowInc.'" name="iconRemove_'.$rowInc.'" src="/_images/shared/icon_removeLg_dead.png" border="0" alt="" />';
					}else{
						$body.='<a name="deleteOneBtn_'.$rowInc.'" id="deleteOneBtn_'.$rowInc.'" href="javascript:top.deleteRecords(\''.$row["id"].'\',\''.recordsDisplay('deleteXtraMsg').'\')" 
						onMouseOver="top.imageSwap(\'enter\',\'iconRemove_'.$rowInc.'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'iconRemove_'.$rowInc.'\',\'navBottom\')"><img 
						id="iconRemove_'.$rowInc.'" name="iconRemove_'.$rowInc.'" src="/_images/shared/icon_removeLg_norm.png" border="0" alt="remove" style="display:block;" /></a>';
					}
					$body.='</td>';
				}
				if($showEdit){
					$body.='<td align="center" valign="middle"'.(recordsDisplay('noEdit')?' class="crosshatchBkgd"':'').'>';
					if(recordsDisplay('noEdit')){
						$body.='<img id="editBtn_'.$rowInc.'" name="editBtn_'.$rowInc.'" src="/_images/shared/icon_edit_dead.gif" border="0" alt="" />';
					}else{
						$body.='<a name="editBtn_'.$rowInc.'" id="editBtn_'.$rowInc.'" href="javascript:top.popupGate(\'editRecords\',\''.$row["id"].'\')" 
						onMouseOver="top.imageSwap(\'enter\',\'iconEdit_'.$rowInc.'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'iconEdit_'.$rowInc.'\',\'navBottom\')"><img 
						id="iconEdit_'.$rowInc.'" name="iconEdit_'.$rowInc.'" src="/_images/shared/icon_editLg_norm.png" border="0" alt="edit" style="display:block;" /></a>';
					}
					$body.='</td>';
				}
				//get custom table data
				$body.=recordsDisplay('content');
				//add tr mouse events
				$body.="\n".'<script type="text/javascript">';
					$body.='var tr'.$row["id"].'Clr=$("#tr'.$row["id"].'").css("background-color");';
					$body.='$("#tr'.$row["id"].'").on("mouseenter",function(){$("#tr'.$row["id"].'").css("background-color","#fdfbca");});';
					$body.='$("#tr'.$row["id"].'").on("mouseleave",function(){$("#tr'.$row["id"].'").css("background-color",tr'.$row["id"].'Clr);});';
				$body.="</script>\n";
				$body.='</tr>';
			}
		}
	}
	//close the records table
	$body.="</table>";
	//create bottom page flip controls - if needed
	$body.=pageNav();
	$body.=@recordsDisplay('footer');
	$body.="</td>";
}

//get the display content for the current area
displaySetup();

//setup footer data
ob_start(); ?>
    </tr>
    </table>
</td>
</tr>
</table>
</form>
<div style="height:40px;">&nbsp;</div>
<!--IE bug div-->
<div name="defeatIEBug" id="defeatIEBug"></div>
</div>
<script type="text/javascript">
	function updateDeleteHeader(){
		totalChecks=$("form input.panelDeleteBtn[type=checkbox]:checked").length;
		if(totalChecks>0){$(".deleteHeaderBtn").addClass("cssBtn");}else{$(".deleteHeaderBtn").removeClass("cssBtn");}
	}
	//FUNCTIONS TO ADD A STATIC TABLE HEADER WHEN SCROLLING DOWN THE PAGE
	function staticHeaderSetup(){
		hd='<div style="position:relative;z-index:90000;"><table id="recsDispTblStatic" width="100%" border="1" cellpadding="7" cellspacing="0" class="tableSetup" style="margin-bottom:11px;position:fixed;display:none;"><thead>'+$("#recsDispTbl thead").html()+'</thead></table></div>';
		$("#panelContentDiv").prepend(hd);
		staticHeaderResize();
		staticHeaderScroll();
		$(window).on("resize",function(){staticHeaderResize();});
		$(window).scroll(function(){staticHeaderScroll();});
	}
	function staticHeaderResize(){
		lf=(($(window).width()-$("#recsDispTbl").width())/2)-1;
		$("#recsDispTblStatic").css({width:$("#recsDispTbl").width()+2,left:(lf<4?4:lf),zIndex:20000});
		wd=[];
		$("#recsDispTbl thead td").each(function(){wd.push($(this).width());});
		$("#recsDispTblStatic thead td").each(function(){$(this).css({width:wd.shift()+1,position:'relative'});});
		staticHeaderScroll();
	}
	function staticHeaderScroll(){
		$("#recsDispTblStatic").css({display:$(window).scrollTop()>$("#recsDispTbl").offset().top?'table':'none'});
		if($(window).scrollLeft()>0||parseInt($("#recsDispTblStatic").css('left'))<4){
			$("#recsDispTblStatic").css({left:-$(window).scrollLeft()+4});
		}
	}
	if($("#recsDispTbl thead").length>0){
		staticHeaderSetup();
	}
	$(document).ready(function(){
		//alternative background image friendly lazy loader - first used in TLI - http://jquery.eisbehr.de/lazy/ - ignore if lazyCustomLoad is set (custom loading of lazy images)
		//alert($.isFunction($.fn.lazy));
		if($.isFunction($.fn.lazy)/* && typeof lazyCustomLoad=='undefined'*/){
			$("img.lazy").lazy({
				chainable: false,
				visibleOnly: false,
				removeAttribute:false,
				attribute: $(this).data('data-src'), //this is the default value
				threshold: 0, //pixels below viewport at which images are loaded
				effect: 'fadeIn',
				effectTime: 200,
				afterLoad: function(element){element.addClass('lazy-loaded');}
			});
		}
	});
</script>
<?php if(!empty($updateTopNav)){ ?><script type="text/javascript">top.switchPanels(0,'<?php print $curPanel; ?>');</script><?php } ?>
</body>
</html>
<?php $footer=ob_get_clean();
//finally print out the results
print $header;
print $alert;
print $body;
print $footer;

?>