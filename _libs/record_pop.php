<?php
ini_set('session.gc_maxlifetime', 10800); //set admin session lifetime to 3 hours
//throw an error if the user attempted to upload too much data 
if(isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH']>(intval(ini_get('post_max_size'))*1024*1024)){
	print '<html><head><script type="text/javascript">
	window.top.alert("Upload Aborted!\nYou have exceeded the maximum upload size.\nUploads must be under '.ini_get('upload_max_filesize').'B.");
	//remove & reset the loading overlay
	window.top.$("#uploadProg").css({"top":"-1000px"}).height(100);
	//window.top.$("#uploadProg").css({"display":"none"});
	window.top.$("#progPercDiv").css({"top":"-500px"});
	window.top.$("#noProgDiv").css("display","block");
	window.top.$("#uploadProgRemaining").html("&nbsp;");
	</script></head><body></body></html>';
	exit;
}
//load required scripts
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_input_prep.php");
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_process_prep.php");
//put the admin panels under https if required
if(accessData('adminHttps')){accessData('httpsReq');}
adjustMemoryLimit(128);
//check that this person has basic user access AND admin access
checkPanelUser();
checkPanelAdmin();
//extract any sent variables and/or files
extract($_REQUEST); //MUST extract REQUEST for this script, because of variety in variable handling used in this script (all looking for values in the $GLOBALS array)
#errorLogArray($_REQUEST);
extract($_FILES);
//make sure sent variables are clean - if this is a pop reload, then gather all current values from the session variable instead of $_REQUEST
if(!empty($popReload)){
	foreach($_SESSION['curPopData'] as $key=>$val){
		$$key=$GLOBALS[$key]=$val;
	}
}else{
	//NOTE that we ONLY decode certain values here, instead of all REQUEST values, because some record values require special or different processing below 
	$checkList=array('recordID','refRecID','param3','param4','editPanel','updateRecord','addRecord','saveAsRecord','sglName','plrName','recSubmit','showMsg','noResize','previewRecord','keepOpen','showAddedRow');
	foreach($checkList as $key){
		$$key=$GLOBALS[$key]=checkSlashes(strip_tags($_REQUEST[$key]??'','<br>'),0,0,1,1,0,0); #error_log('GLOBALS '.$key.'='.$GLOBALS[$key]);
	}
}
//read site setup prefs into a global array
#accessData('setupPrefs','master'); - done in _setup.php now
//reset the curPopData session array
$_SESSION['curPopData']=array();
//make sure sitePanel definitions are available
#if(!$_SESSION['sitePanels']){sitePanelSetup();} - done in _setup.php now
//tell the browser NOT to cache this page content
#sendNoCacheHeaders();	
//reset variables
$closePop=0;
if(empty($showMsg)){$showMsg="";}
$jscripts="";
$body="";
$queryString="";
$colNames="";
$imgPreviews=array();
$validations="";
$recProcessFail=0;
$curPanel=$_SESSION['curPanel']; //reset the curPanel to the SESSION curPanel variable - this is used by the pagecount script
checkTableSetup($curPanel,1); //make sure the current table exists, also sets tblHasRows for global use
//setup navArea for pagecount script
$navArea="navBottom";
//split curPanel on double dash (if it is present) into a data array - 2nd value would be an alternative panel file to show for the curPanel
$tDisplayData=explode("--",$curPanel);
//split curPanel on double underscore (if it is present) into a data array (used primarily if curPanel references a file folder)
$tSetupData=explode("__",$curPanel);
//if $tDisplayData has more than one value, set the local curPanel=$tDisplayData[0] and displayFile=$tDisplayData[1], otherwise leave curPanel alone and set displayFile=$tSetupData[0]
if(count($tDisplayData)>1){$curPanel=$tDisplayData[0];$displayFile=$tDisplayData[1];}else{$displayFile=$tSetupData[0];}
//get current panel setup data (if any)
$panelData=$_SESSION['sitePanels'][$curPanel];
//if an alternate database is needed for the current panel, make that connection here. NOTE - defaults will be used for any missing values
#if($panelData['altDB']){connectDB($panelData['altDB']['DBhost'],$panelData['altDB']['DBuser'],$panelData['altDB']['DBpswd'],$panelData['altDB']['DBname']);}
if($panelData['altDB']){ #error_log('alt DB');
	if($panelData['altDB']['DBname']){
		connectDB($panelData['altDB']['DBhost'],$panelData['altDB']['DBuser'],$panelData['altDB']['DBpswd'],$panelData['altDB']['DBname']);
	}else{ #error_log('connect alt DB: '.$panelData['altDB'][3]);
		connectDB($panelData['altDB'][0],$panelData['altDB'][1],$panelData['altDB'][2],$panelData['altDB'][3]);
	}
}
//if an alternate panel filename was specified, use it for the displayFile variable
if($panelData['panelFile']){$displayFile=$panelData['panelFile'];}
//get current table title suffix - if a specific record suffix was specified, use it, otherwise use the default suffix associated with the current curPanel type
if($panelData['sfx']){$rType=$panelData['sfx'];}elseif($tSetupData[0]=="_folder"){$rType='File';}else{$rType='Record';}

//get panel variable setup
//retrieve the pop data for the current table - make displayFile root relative to match displayFile usage in panel_setup.php
$displayFile="/_panels/admin/".$displayFile; 
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_variable_prep.php");
require_once($_SERVER['DOCUMENT_ROOT'].$displayFile.".php");
//if we are dealing with a record update popup, there will be a recordID sent
//if we recieve the $editPanel variable, that means we are being asked to edit a table
//ADD or UPDATE table operations are processed here
//if there is a mismatch between command specified table and the saved $_SESSON curPanel, alert here
if(!$showMsg){
	if($editPanel && $editPanel!=$curPanel){
		#error_log('<span class="bodyBoldWarning">You have switched active databases.<br />Please close this popup and try again.</span>');
		$showMsg.='<span class="bodyBoldWarning">You have switched active databases.<br />Switch back, or close this popup and try again.</span>';
	//if the current user does not have permission to edit the current table, alert here
	}elseif($editPanel && $_SESSION[$curPanel]!=1){
		#error_log('<span class="bodyBoldWarning">You do not have permission to modify this table.</span>');
		$showMsg.='<span class="bodyBoldWarning">You do not have permission to modify this table.</span>';
	}
}
if($showMsg){$recProcessFail=1;}
//process this record if there is no showMsg, if the recSubmit variable has value (showing submission by top form), editPanel has value, and if an add or update processing was requested
elseif(!$showMsg && $recSubmit && $editPanel && ($updateRecord||$addRecord)){require_once($_SERVER['DOCUMENT_ROOT']."/_libs/record_process.php");}
//setup opening HTML ?>
<!DOCTYPE HTML>
<html>
<head>
<title>Modify Records</title>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<?php
//if this was a record submission to the iframe, then take appropriate action here - no matter what, the HTML ends at this point if this is an iframe submission
if($recSubmit){
	#error_log('recSubmit');
	print '<script type="text/javascript">';
	if($recProcessFail==1){#error_log('in record_pop, recProcessFail==1, showMsg='.$showMsg);
		if($showMsg){$showMsg=strip_tags(str_replace('<p>','\n',str_replace('<br />','\n',str_replace("\n",' ',$showMsg))));}
		print 'window.top.alert("'.str_replace('"',"'",($showMsg?$showMsg:'Record '.($updateRecord?'update':'addition').' failed. Please try again.')).'");window.top.clearUploadSetup();';
	}elseif($sendRecord){ #error_log('sendRecord');
		print "window.top.goURL('/_panels/admin/_".$sendRecord."_send.php?mAct=review&mID=".($insertID?$insertID:$recordID)."','subPop','".($sendRecord=='enewsletters'?'980':'500')."','750','1','1');window.top.close();";
	}elseif($previewRecord==1){ #error_log('insertID='.$insertID);
		//open a popup window to show the page preview
      #error_log("SELECT * FROM `".$curPanel."` WHERE `id`='".$insertID."' LIMIT 1");
		$row=processDB('queryAssoc',"SELECT * FROM `".$curPanel."` WHERE `id`='".$insertID."' LIMIT 1"); #error_log('row: '); errorLogArray($row);
		#if($curPanel=="_page_setup"){$lnk='/'.$insertID.'?pv=1';}else{$lnk=recordLinkDisplay(0,1,'returnLinkOnly');}
		$lnk=recordLinkDisplay(0,1,'returnLinkOnly');
      $lnk.=(strpos($lnk,'?')===false?'?':'').(strpos($lnk,'?pv')!==false?'=1':'').($processArgs?'&'.$processArgs:'');
		#error_log('processAction: '.$processAction.', processArgs: '.$processArgs.', lnk: '.$lnk);
		print "window.top.goURL('".$lnk."','subPop',".(accessData('siteWidth')+20).",700,1,1);window.top.clearUploadSetup();";
	}elseif($saveAsRecord==1 || $closePop==1){
		#error_log('closePop');
		//simply close the popup from within the submission iframe
		print 'window.top.refreshOpenerOK=1;window.top.close();';
	}elseif($showMsg){//error_log('showMsg: '.$showMsg);
		//if there is a showMsg, immediately reload the popup and display the showMsg - place all important variables in $_SESSION and have them picked back up on reload
		$_SESSION['curPopData']=array('showMsg'=>$showMsg,'sglName'=>$sglName,'plrName'=>$plrName,'recordID'=>$recordID,'editPanel'=>$editPanel,'updateRecord'=>$updateRecord,'addRecord'=>$addRecord);
		print 'window.top.location="/_libs/record_pop.php?popReload=1&rand='.createID(8).'";';
	}
	print '</script>';
	print '</head><body></body></html>';exit;
}
#### CREATE ARRAYS OF CSS AND JS SCRIPTS FOR RECORD POP ####	
$fLoads=array(); 
 
#array for standard css files to be loaded
$fLoads['css-rec']=array('time'=>0,'type'=>'text/css; charset: UTF-8','files'=>array(
	#'/_js/jquery/farbtastic/farbtastic.css', //load this separately so the layout image links in the css work
	#'/_js/jquery/jquery-ui/css/start/jquery-ui-1.7.3.admin.css',
	'/_js/jquery/jquery-ui-start-theme-1.11.4/jquery-ui.css',
	#'/_js/jquery/jquery-ui/css/custom-gray/jquery-ui-1.9.2.cal-fixed-size.css',
	'/_css/standard.css',
	'/_css/shared_site.css',
	'/_css/shared.css',
	'/_css/uploader_admin.css' //jquery multi-file upload			
));

#array for standard js files to be loaded in header
$fLoads['js-rec']=array('time'=>0,'type'=>'application/x-javascript','files'=>array(
	#"/_js/jquery/jquery-1.7.1.min.js",
	"/_js/jquery/jquery-1.8.3.min.js",
	#"/_js/jquery/jquery-1.10.1.min.js", 			//jquery 1.10 seems to mess up superfish functionality
	#"/_js/jquery/jquery-migrate-1.2.1.min.js",	
	#"/_js/jquery/jquery-ui/jquery-ui-1.7.3.admin.js",
	"/_js/jquery/jquery-ui-start-theme-1.11.4/jquery-ui.js",
	#"/_js/jquery/jquery-ui/jquery-ui-cal-only.js",
	"/_js/jquery/farbtastic/farbtastic.js",
	"/_js/jquery/jquery.scrollTo-1.4.3.1-min.js",
	"/_js/jquery/jq-progressctrl/jquery.progressctrl.packed.js",
	"/_js/anchorPos.js",
	"/_js/PopupWindow.js",
	"/_js/validator.js",
	"/_js/sharedTableBuilderOpts.js",
	"/_js/jquery/jquery-file-upload-9.7.0/js/vendor/jquery.ui.widget.js", //jquery multi-file upload
	"/_js/jquery/jquery-file-upload-9.7.0/js/jquery.iframe-transport.js", //jquery multi-file upload
	"/_js/jquery/jquery-file-upload-9.7.0/js/jquery.fileupload.js", //jquery multi-file upload
	"/_js/multiFileUploader.js", //jquery multi-file upload
	"/_js/admin-shared.js"
));

//determine the most recent date a file was modified in each file load group, and use that modification date as the filename to fetch
foreach($fLoads as $fType=>$fData){foreach($fData['files'] as $file){if(filemtime($_SERVER['DOCUMENT_ROOT'].$file)>$fLoads[$fType]['time']){$fLoads[$fType]['time']=filemtime($_SERVER['DOCUMENT_ROOT'].$file);}}}

//move all of the fLoad data into session for use by the _file_loader.php script
$_SESSION['fLoads']=$fLoads;
//4-21-23 adjust system checkbox and radio button input elements for chrome
if(accessData('isChrome')){ print '<style>.formTable input[type=checkbox],.formTable input[type=radio],#panelContentDiv input[type=checkbox],#panelContentDiv input[type=radio]{position:relative;top:2px;}</style>';}
?>
<!--load type css data-->
<link href="/_js/jquery/farbtastic/farbtastic.css" rel="stylesheet" type="text/css" />
<link href="/fileloader_css-rec_<?php print $fLoads['css-rec']['time'].'_'.count($fLoads['css-rec']['files']); ?>" rel="stylesheet" type="text/css" />
<!--load panel javascript data-->
<?php print sharedJSvars(1); //retrieve standard JS setup variables from shared_lib.php ?>
<script type="text/javascript" src="/fileloader_js-rec_<?php print $fLoads['js-rec']['time'].'_'.count($fLoads['js-rec']['files']); ?>"></script>
<!--local variable and function setup-->
<script type="text/javascript">
	//place a surrogate goURL function here to pass data back to the real goURL function in the shared.js script.  This one will be called to open a media preview window
	function goURL(url,target,popWidth,popHeight,resize,scrollbars){opener.goURL(url,target,popWidth,popHeight,resize,scrollbars);}
	//5-15-26 - moved away from unload to pagehide or visibilitychange for wide/modern browser compatibility
   window.addEventListener('pagehide', () => {refreshOpener();/*opener.console.log('pagehide trigger');*/});//this ONLY triggers when the popup actually closes, unlike visibilityState==='hidden'
   /*document.addEventListener('visibilitychange', (event) => {
      //visibilityState==='hidden' is triggered whenever the record popup window is not visible, whether by switching programs or hiding behind main browser, or preview window or by closing
      if(document.visibilityState==='hidden'){refreshOpener();opener.console.log('visibility is hidden');}
   });*/
	//function to switch between records in the current table from the popup window itself
	function switchPopContent(switchID){refreshOpenerOK=0;window.location='/_libs/record_pop.php?sglName=<?php print $sglName; ?>&plrName=<?php print $plrName; ?>&recordID='+switchID;}
	//function and variable to control refresh of panel screen
	var refreshOpenerOK=1;
	function refreshOpener(){//opener.alert('refreshOpener, refreshOpenerOK: '+refreshOpenerOK); 
      if(refreshOpenerOK==1){opener.popWin=0;opener.popWin_h=0;opener.popWin_w=0;opener.refreshPanel();}
   }
	//function and variable to control display of upload progress bar
	var uploadID=0;
	function updateProgressBar(progData){
		if(uploadID!=0){
			if(progData!='noData' && progData!='' && progData!=null){
				//upload data was returned, so hide the animated gif, show the upload progress bar and update it's information
				progData=progData.split('|');
				$("#noProgDiv").css("display","none");
				$("#uploadProgBar").progressCtrl(parseInt(progData[0]));
				$("#uploadProgRemaining").html("Estimated Time Remaining &nbsp; "+progData[1]);
				$("#progPercDiv").css("top",'0px');
			}else{
				//if no data is available, show the animated gif instead of the loading progress bar
				$("#progPercDiv").css("top",'-500px');
				$("#noProgDiv").css("display","block");
			}
		}
	}
	
	//function and variables to control whether or not the popup window will attempt to resize itself
	<?php /*dont resize after record add or update*/ if(($editPanel && ($updateRecord||$addRecord))||$noResize==1){print 'var resizeVal=0;';}else{print 'var resizeVal=1;';} ?>
	var resizeWidth=resizeVal; var resizeHeight=resizeVal; var forceWidth=0; var forceHeight=0;
	function resizeNow(){
		$("#recordLoadingDiv").css("display","none");
		//$("#recordLoadingDiv").fadeOut(100);
		window.opener.resizePopup(resizeHeight,resizeWidth,0,0,'modifyTable');
		$('#tableForm').find('input[type=text],select,textarea').filter(':visible:first').focus(); //auto focusing here seems to help refresh the resized popup window on Chrome browsers
	}
	
	//reset toggle values that are tracked by the main page shared.js
	window.opener.curTogDiv=0;
	window.opener.curTogVals=new Array();
	
	//display a warning during record upload, and dont refresh main screen
	var uploadInt=0;
	function uploadSetup(triggerUploadHere){ //alert("in uploadSetup"); //run any extra javascript requested by the current panel - if the panelScript returns false, stop the update here
		if($('#processAction').val()=='preview' && $("#action_select").length>0 && $("#action_select").val()!='html'){alert('Only content pages can be previewed.');return false;} //if action select is present, only allow preview for content pages
		if($('#processAction').val()!='preview'){psOK=panelScript();}else{psOK=1;} //only execute the panel scripts if this NOT a preview
		if(!psOK){
			return false;
		}else{
			window.scrollTo(0,0);
			//if there are any multi file uploads waiting to be processed, do that first - the upload script will return here after successful upload to complete the category item update
			//4-14-25 UPDATED to allow multiple multi-file upload inputs
         if($(".mfu_uploadFileList").length>0){
            mfUploading=0;
            $(".mfu_uploadFileList").each(function(){
               mfuPfx=$(this).attr('id').split('_uploadFileList')[0];//alert(mfuPfx);
               if(mfUploading==0 && $(this).html()!=""){ //process file uploads if needed
                  mfUploading=1;
                  //dynamically add the multifile upload progress overlay here so the ID can be updated to whatever current multifile set is being uploaded - allows multiple upload inputs
                  mfuProg='<div id="'+mfuPfx+'_uploadingOverlay" class="mfu_uploadingOverlay"><div id="'+mfuPfx+'_uploadingTitle" class="mfu_uploadingTitle">Uploading Images/Files</div><div id="'+mfuPfx+'_overallProgress" class="mfu_overallProgress"><div id="'+mfuPfx+'_overallProgressBar" class="mfu_overallProgressBar"></div></div></div>';
                  $(".mfu_progContainer").html(mfuProg);
                  triggerMultiFileUpload(mfuPfx);//,mfuDelete:($("#"+pfx+"Delete").length>0?$("#"+pfx+"Delete").val():'')
               }
               //4-14-25 - process any multi-file upload deletions as well - add something similar to category manager multi-upload
               if($("#"+mfuPfx+"Delete").length>0 && $("#"+mfuPfx+"Delete").val()!=""){//alert('has delete');
                  delFiles=$("#"+mfuPfx+"Delete").val().split('|'); //alert(delFiles);
                  for(fl=0;fl<delFiles.length;fl++){//alert('rm : '+delFiles[fl]);
                     $.get("/_libs/file_remove.php",{route:'fileSearch',checkFile:delFiles[fl],pathPrefix:'',defFolders:1},function(content){});
                  }
               }
            });
            if(mfUploading!=0){return false;} //if multifile upload is in process, return false - multiFileUploader.js script will return to uploadSetup() after batch upload is complete
			}

         //prep variables as needed for the current record operation
         $("#recordID").val($("#processAction").val()=='update'?$("#recordID_saved").val():0);
         $("#updateRecord").val($("#processAction").val()=='update'?1:0);
         $("#addRecord").val($("#processAction").val()!='update'?1:0);
         $("#saveAsRecord").val($("#processAction").val()=='copy'?1:0);
         $("#previewRecord").val($("#processAction").val()=='preview'?1:0);
         $("#progressTitle").html($("#processAction").val()=='preview'?'Processing Preview':'Record Update in Progress');
         //now prepare the popup for the record update - set loading variables and bring up the progress overlay
         //disable the submit button so hitting the return key doesnt start an upload
         $("#submitBtn").attr("disabled",1);
         refreshOpenerOK=0;
         uploadID=document.tableForm.UPLOAD_IDENTIFIER.value;
         $("#uploadProgBar").progressCtrl(0);
         $("#uploadProg").height($("#contentDiv").height()+40).width($("#contentDiv").width()).css({"top":"0px","display":"block"});
         //this step covers a safari issue with hanging onto server connections, and not allowing a form to be submitted
         $.ajax({async:false, url:"/_libs/close_connection.php", success:function(){/*alert('connection reset complete');*/}, error: function(){/*alert('Sorry, unable to process selection');*/}});
         //start the upload progress monitoring at 2 second intervals
         window.top.uploadInt=setInterval(function(){$.get("/_libs/progress_check.php?ck=upload&uploadID="+uploadID,function(data){updateProgressBar(data);});},2000);
         if(triggerUploadHere==1){ //this argument is sent when multi file upload process is complete
            $("#tableForm").removeAttr("onsubmit").off("submit").trigger("submit"); //JQuery 1.7.1 - the submission validations have already run, so remove it here to avoid an infinite loop and allow submission
         }else{
            return true;
         }
		}
	}
	
	function clearUploadSetup(){
		if(window.top.uploadInt!=0){clearInterval(window.top.uploadInt);}
		$("#submitBtn").attr("disabled",0);
		$("#uploadProg").css({"height":10,"top":-1000});
		refreshOpenerOK=1;
		//$("#recordID").val($("#recordID_saved").val());
	}
	
	//setup jQuery init functions
	$(document).ready(function(){
		//initialize progress bar
		$("#uploadProgBar").progressCtrl(0,{skin:'/_js/jquery/jq-progressctrl/images/pbskin2.png',width:300});	
		//make sure the loading div fills the popup window
		$("#recordLoadingDiv").height($("#contentDiv").height()+40).width($("#contentDiv").width()).css({"top":"0px","display":"block"});
	<?php if(isMobileDevice()){ #mobile browsers do NOT currently support the HTML editor -> http://www.tinymce.com/forum/viewtopic.php?id=21314 ?>
		resizeNow();
	<?php }else{ ?>
		//initialize tinyMCE if needed (doTinyInit variable is set in the tinyMCE_setup.php script, included below) otherwise resize the window immediately. If tinyMCE initi is required, it will resize the window when init is complete
		//pause a moment to make sure all raw DOM data has loaded before initializing tinyMCE (otherwise tinyMCE sometimes fails to initialize in PC FF3)
		if(doTinyInit!=1){setTimeout(function(){resizeNow();},100);}else{setTimeout(function(){tinyMCEinit();},100);}
	<?php } ?>
	});
	
	window.onload=function(){
		if($("#ui-datepicker-div").length>0){$("#ui-datepicker-div").css('display','none');} //get rid of random date picker display in popup - seems to be a new chrome issue
	}

</script>
</head>
<body bgcolor="#e4e4e4" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" scroll="auto" id="recordPopBody">
<!--initial content loading alert-->
<div id="recordLoadingDiv" class="updatingOverlayOpaque" style="display:<?php print isMobileDevice()?'none':'block'; ?>;"><img src="/_images/shared/_loading/standard.gif" /><h3>Loading Record</h3></div>
<!--multifile upload progress alert - dynamically added for multiple multifile upload inputs 4-14-25-->
<div class="mfu_progContainer"></div>
<!--upload progress alert-->
<div name="uploadProg" id="uploadProg" align="center" style="background-color:#fff;display:block;position:absolute;top:-1000px;left:0px;right:0px;z-index:10001;">
    <table width="100%" height="100%"><tr><td width="100%" height="100%" valign="top" style="padding-top:40px;padding-bottom:40px;" align="center">
    <p align="center" class="bodyBold" style="text-align:center;font-size:14px;" id="progressTitle"><?php print !empty($loadDivTitle)?$loadDivTitle:'Record Update in Progress'; ?></p>
    <div id="noProgDiv" align="center" style="margin-top:15px;display:block;"><img src="/_images/shared/_loading/standard.gif" alt="loading" /></div>
    <div id="progPercDiv" style="display:block;position:relative;top:-500px;">
        <div style="width:300px;text-align:center;position:relative;">
            <div id="uploadProgBar"></div>
        </div>
        <div class="bodyBold" style="margin-top:10px;font-size:14px;" align="center">
            <span class="bodyBold" style="font-size:14px;" id="uploadProgBar-label">0%</span> Complete
        </div>
        <p align="center" id="uploadProgRemaining" class="bodyBold">&nbsp;</p>
    </div>
    </td></tr></table>
</div>
<!--content-->
<div name="contentDiv" id="contentDiv" style="background:#f7f7f7;">
<?php
//EDIT table data operations are setup here
//be sure we have access to this table for editing
if($_SESSION[$curPanel]!=1){
	$showMsg="You do not have permission to modify this data table.";
}else{
	$row=array(); //default $row to an empty array
	//if we are doing an edit popup, fetch the field information for the current recordID in curPanel - NOTE if the recordID is NOT numeric (a folder filename), we skip the DB search 
	if($recordID && is_numeric($recordID)){
		$queryString="SELECT * FROM `".$curPanel."` WHERE `id`='".$recordID."' LIMIT 1";
		$result=processDB('query',$queryString);
		if(!$result || processDB('rowCt',$result)==0){
			$showMsg.='<span class="bodyBoldWarning">Unable to access requested record.<br />Close this popup and try again</span>';
			$recordID=0;
		}else{
			$row=processDB('assoc',$result);
		}
	}	
	$body.=recordEdit('init'); //2-11-22 - add init step to look for any special processing immediately after the record row becomes available - used in NFI to change the sglName value
	//open form and add title
	$body.='<form action="/_libs/record_pop.php?rand='.createID(8).'&" target="iframeUpload" method="post" enctype="multipart/form-data" name="tableForm" id="tableForm" style="margin:0px;padding:0px;">
	<input type="hidden" id="UPLOAD_IDENTIFIER" name="UPLOAD_IDENTIFIER" value="'.createID().'" /> 
	<!--<input type="hidden" name="MAX_FILE_SIZE" value="'.(intval(ini_get('upload_max_filesize'))*1024*1024).'" />-->
	<input type="hidden" name="recSubmit" id="recSubmit" value="1" />
	<input type="hidden" name="keepOpen" id="keepOpen" value="0" />
	<input type="hidden" name="showAddedRow" id="showAddedRow" value="0" />
	<table name="modifyTable" id="modifyTable" border="0" cellspacing="0" cellpadding="5" width="100%" class="bodySmallPlain" style="width:100%;"><!--SHOWMSG-->
  	<tr class="modifySetupTR"><td class="bodyBold" align="center" colspan="2" valign="top" style="padding:8px;background:#e4e4e4 url(/_images/shared/_bkgds/pop_top.gif) bottom left repeat-x;border-bottom:1px solid rgb(170,170,170);">';
	if($recordID){$body.="Edit This ".$sglName;}else if(($addRecord||$updateRecord)&&$result){$body.="Add Another ".$sglName;}else{$body.="Add New ".$sglName;}
	//insert an empty row to add more distance between the title and the content
	$body.='</td></tr><tr class="modifySetupTR"><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>';
	//reset the session variable used to house the current values for this records inputs, for possible use in record processing
	$_SESSION['oldValues']=array();
	//set up the popup for the specific data table we are accessing
	$body.=recordEdit('input');
	//add navigation buttons and hidden variables
	$body.='<tr class="modifySetupTR"><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><tr class="modifySetupTR">
	<td class="bodyBold" align="center" colspan="2" valign="top" style="padding:8px;background:#e4e4e4 url(/_images/shared/_bkgds/pop_btm.gif) top left repeat-x;border-top:1px solid rgb(160,160,160);"><div id="updateControlsDiv" style="padding:5px 0px 40px 0px;">
	
	<input type="hidden" name="processAction" id="processAction" value="'.($recordID?"update":"add").'" />
	<input type="hidden" name="processArgs" id="processArgs" value="" />
	<input type="hidden" name="updateRecord" id="updateRecord" value="'.($recordID?1:0).'" />
	<input type="hidden" name="addRecord" id="addRecord" value="'.($recordID?0:1).'" />
	<input type="hidden" name="saveAsRecord" id="saveAsRecord" value="0" />
	<input type="hidden" name="previewRecord" id="previewRecord" value="0" />
	<input type="hidden" name="sendRecord" id="sendRecord" value="" />
	
	<input type="hidden" name="recordID" id="recordID" value="'.($recordID?$recordID:0).'" />
	<input type="hidden" name="recordID_saved" id="recordID_saved" value="'.($recordID?$recordID:0).'" />
	<input type="hidden" name="editPanel" id="editPanel" value="'.$curPanel.'" />
	<input type="hidden" name="sglName" id="sglName" value="'.$sglName.'" />
	<input type="hidden" name="plrName" id="plrName" value="'.$plrName.'" />
	<input type="hidden" name="admRLO" id="admRLO" value="'.encryptData(accessData('encstr'),$_SESSION['userID'].'||'.$_SESSION['userPswd'].'||'.$_SESSION['curPanel'])./*allow admin re-login if session times out while editing content*/'" />
	
	<table border="0" cellspacing="0" cellpadding="0"><tr>';
	//include preview button if available
	if($_SESSION['sitePanels'][$curPanel]['allowPreview']){
		$body.='<td align="center" valign="middle"><div class="cssBtn" style="display:block;float:right;margin:0px 5px 0px 5px;">
		<nobr><a href="javascript:document.tableForm.submit();" onclick="$(\'#processAction\').val(\'preview\');return document.tableForm.onsubmit();" class="cssBtnHot">
		<img src="/_images/shared/icon_preview.gif" border="0" alt="" />&nbsp;Preview&nbsp;</a></nobr>
		</div></td>';
	}
	//include add or update buttons unless restricted
	if(!$_SESSION['sitePanels'][$curPanel]['noUpdate']){
		$body.='<td align="center" valign="middle"><div class="cssBtn" style="display:block;float:right;margin:0px 5px 0px 5px;">
		<nobr><a href="javascript:document.tableForm.submit();" onclick="$(\'#processAction\').val(\''.($recordID?"update":"add").'\');return document.tableForm.onsubmit();" class="cssBtnHot">
		<img src="/_images/shared/icon_up.gif" border="0" alt="" />&nbsp;'.($recordID?"Update ":"Add ").$sglName.'&nbsp;</a></nobr>
		</div></td>';	
		//if this is an enewsletter, allow update/save AND immediately SEND
		if($curPanel=='enewsletters'||$curPanel=='text_messages'){
			$body.='<td align="center" valign="middle"><div class="cssBtn" style="display:block;float:right;margin:0px 5px 0px 5px;">
			<nobr><a href="javascript:document.tableForm.submit();" onclick="$(\'#processAction\').val(\''.($recordID?"update":"add").'\');$(\'#sendRecord\').val(\''.$curPanel.'\');return document.tableForm.onsubmit();" class="cssBtnHot">
			<img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;'.($recordID?"Update ":"Add ").' &amp; Send&nbsp;</a></nobr>
			</div></td>';
		}	
		//allow user to duplicate this record if requested in the _setup file AND this is not a new record AND this is not a folder item
		if($_SESSION['sitePanels'][$curPanel]['allowSaveAs'] && $recordID && !$row['noSaveAs'] && !$row['urlLocked'] && $tSetupData[0]!="_folder"){
			$body.='<td align="center" valign="middle"><div class="cssBtn" style="display:block;float:right;margin:0px 5px 0px 5px;">
			<nobr><a href="javascript:document.tableForm.submit();" onclick="$(\'#processAction\').val(\'copy\');return document.tableForm.onsubmit();" class="cssBtnHot">
			<img src="/_images/shared/icon_duplicate.gif" border="0" alt="" />&nbsp;Save as Copy&nbsp;</a></nobr>
			</div></td>';
		}
	}		
	//add table cell for close button
	$body.='<td align="center" valign="middle">';
	$body.='<div class="cssBtn" style="display:block;float:left;margin:0px 5px 0px 5px;">
	<nobr><a href="javascript:window.close();" class="cssBtnHot">
	<img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
	</div>';
	
	//add hidden submit button so return key will submit the form
	$body.='<div class="offScreen"><input id="submitBtn" type="submit" value="submit" /></div>';
	//close the tables and the form
	$body.='</td></tr></table></div></td></tr></table></form>';
	//setup validator
	$body.='<script language="JavaScript" type="text/javascript">
	frmvalidator = new top.Validator("tableForm");';
	//retrieve specific validations
	$body.=recordEdit('validation');
	$body.="\n".'//lastly, check other info and set uploadSetup
	frmvalidator.setAddnlValidationFunction(top.uploadSetup);
	</script>';
}
//setup any custom javascript to be executed on record add or update
$jsSubmit=recordEdit('onSubmitJS');
$jscripts.="\n<script language=\"JavaScript\" type=\"text/javascript\">\nfunction panelScript(){\n".($jsSubmit?$jsSubmit:'')."\nreturn true;\n}\n</script>\n";
//now print out the page jscripts
print $jscripts;
//add the show message to the body, if present and resize the popup height
if($showMsg){
	$showMsg='<tr><td colspan="2" class="popAlert" align="center" valign="middle" style="padding:7px;">
	<script language="JavaScript" type="text/javascript">top.resizeHeight=1;</script>'.$showMsg.'</td></tr>'; 
	//if there is body content available, add the showMsg to it, otherwise create a new table for this message
	if($body!=""){$body=str_replace('<!--SHOWMSG-->',$showMsg,$body);}else{$body='<table width="100%" cellpadding="0" cellspacing="0" border="0">'.$showMsg.'</table>';}
}
//print out body HTML and close the content div
print $body;
?>
</div>
<!--hidden iframe target for form submission-->
<div style="display:none;"><iframe id="iframeUpload" name="iframeUpload" width="120px" height="120px"></iframe></div>
<a id="recordPopBottom"></a>
<!--IE bug div-->
<div name="defeatIEBug" id="defeatIEBug"></div>
<?php require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/tinyMCE_setup.php'); //SETUP TINYMCE EDITOR IF NEEDED ?>
</body>
</html>

