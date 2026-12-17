<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//put the admin panels under https if required
if(accessData('adminHttps')){accessData('httpsReq');}
//check that this person has basic user access AND admin access
checkPanelUser();
checkPanelAdmin();

//if a mailkey was requested (via ajax call), provide it here
if(strip_tags($_REQUEST['mAct'])=='mKey'){print accessData('mailerKey'); exit;}

//if a request was sent for a specific category group, generate and return the email list here
if($cat=strip_tags($_REQUEST['catgroup'])){
	$emailList=array();
	if($cat=='adminonly'){
		print clientData("mailFrom_newsletter");
	}else{
		#error_log("SELECT `eAdd` FROM `_usracts` WHERE `newsletter`='1' AND `eAdd`!=''".($cat&&$cat!='all'?" AND `category` LIKE '%|".$cat."' OR `category` LIKE '%|".$cat."~%'":''));
		@$res=processDB('query',"SELECT `eAdd` FROM `_usracts` WHERE `newsletter`='1' AND `eAdd`!=''".($cat&&$cat!='all'?" AND (`category` LIKE '%|".$cat."' OR `category` LIKE '%|".$cat."~%')":''));
		while(@$row=processDB('assoc',$res)){
			//decrypt the current email address and add it to the list
			$eAdd=decryptData(accessData('encstr'),$row["eAdd"]);
			if(!in_array($eAdd,$emailList)){$emailList[]=$eAdd;}
		}
		print implode(",",$emailList); 
	}
	exit;
}

require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_input_prep.php");
#require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_process_prep.php");
//make sure the client data is available in session variables
#clientDataSetup(); - done in _setup.php now
//setup function needed for email message editing (mirrors the _newsletters.php recordEdit values)
function recordEdit($getData){ $returnData='';
	switch($getData){
		//HTML editor options
		case 'HTMLeditorW': return accessData('HTMLnewsletterEditorW'); break;
		case 'HTMLeditorH': return accessData('HTMLnewsletterEditorH'); break;
		case 'HTMLeditorCSS': return accessData('HTMLnewsletterCSS'); break;
		#case 'HTMLeditorBtns1': return accessData('HTMLnewsletterEditorBtns1'); break;
		#case 'HTMLeditorBtns2': return accessData('HTMLnewsletterEditorBtns2'); break;
		#case 'HTMLeditorBtns3': return accessData('HTMLnewsletterEditorBtns3'); break;
	}
}
$mRt="email"; //$mRt will always be 'email' in this context
$row=array(); //rest the $row value for use when no data is available
//make sure other sent variables are clean
$varList=array('mAct','mID','mOneTime','mSentCt','mFailCt','mAlert','pv');
//use the checkSlashes to remove any automatic escaping, but dont add new escaping (3rd parameter=0)
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
 
if($mAct=='results' && $mID && intval($mSentCt)>1){ //if at least one message was sent successfully, update the database and display results message below
	@$mRow=processDB('queryAssoc',("SELECT * FROM `enewsletters` WHERE `id`='".$mID."' LIMIT 1"));
	//only set the yearSent and firstSent values if this is the first time this particular newsletter has been sent out
	$res2=processDB('query',"UPDATE `enewsletters` SET `lastSent`='".time()."'".(!$mRow['firstSent']?",`firstSent`='".time()."',`yearSent`='".date("Y",time())."'":'')." WHERE `id`='".$mID."' LIMIT 1");
} 

if($mAct=='edit2review'){ //if coming from edit to review, either update or add to the newsletters database
	$colNames=""; $qString=""; $checkList=array('title'=>'subject','textOnly'=>'message','actionContent'=>'action_html','actionTemplate'=>'db__actionTemplate','oneTime'=>'mOneTime');
	//clean variables and buld query string
	foreach($checkList as $col=>$var){
		$colNames.=($colNames?",":"")."`".$col."`";
		$qString.=($qString?",":"").($mID?"`".$col."`=":"")."'".checkSlashes($_REQUEST[$var],0,1,0,1,1,1)."'"; #checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
	}
	#error_log('qString='.$qString);
	//generate an updated, or new, lookupURL for the current eNewsletter - NOTE that we leave the lookupURL value BLANK for one-time messages
	if($mOneTime){$GLOBALS['db__lookupURL']="";}else{generateLookupURL(1,1,"","",checkSlashes($_REQUEST['subject'],0,1,0,1,1,1));}
	//now do the actual database insert/update
	if($mID){
		$res=processDB('query',"UPDATE `enewsletters` SET ".$qString.",`lookupURL`='".$GLOBALS['db__lookupURL']."',`approved`='".($mOneTime?0:1)."',`tStamp`='".time()."' WHERE `id`='".$mID."' LIMIT 1");
	}else{ //NOTE that new one-time messages are NOT marked as approved
		$res=processDB('query',"INSERT INTO `enewsletters` (`id`,".$colNames.",`action`,`lookupURL`,`approved`,`tStamp`) VALUES('0',".$qString.",'html|enewsletters','".$GLOBALS['db__lookupURL']."','".($mOneTime?0:1)."','".time()."')");
		if($res){$mID=processDB('insertID');} //if insert succeeded, set mID to the new row ID
	}
} 

if(strpos($mAct,'review')!==false){ //if in review mode, create a recipient list from the usracts database
	$emailList=array();
	@$res=processDB('query',"SELECT `eAdd` FROM `_usracts` WHERE `newsletter`='1' AND `eAdd`!=''");
	while(@$row=processDB('assoc',$res)){
		//decrypt the current email address and add it to the list
		$eAdd=decryptData(accessData('encstr'),$row["eAdd"]);
		if(!in_array($eAdd,$emailList)){$emailList[]=$eAdd;}
	}
	$emailList=implode(",",$emailList);
}

if($mID){ //if an mID value was provided, fetch the corresponding data here
	@$res=processDB('query',"SELECT * FROM `enewsletters` WHERE id='".$mID."' LIMIT 1");
	@$row=processDB('assoc',$res);
}

ob_start(); //begin capture of HTML generated below
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<!--<html>-->
<head>
    <title>Email <?php print $mAct=='edit'?'Compose':'Send'; ?></title>
    <meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
    <!--<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />-->
    <link href="/_css/shared.css" rel="stylesheet" type="text/css" />
	<link href="/_css/standard.css" rel="stylesheet" type="text/css" />
    <!--<script type="text/javascript" src="/_js/jquery/jquery-1.3.2.min.js"></script>-->
    <script type="text/javascript" src="/_js/jquery/jquery-1.7.1.min.js"></script>
    <script language="javascript" type="text/javascript" src="/_js/shared.js"></script>
    <script language="javascript" type="text/javascript" src="/_js/admin.js"></script>
    <script language="javascript" type="text/javascript">
	<?php if($mAct=='results'){ ?>
		//if(opener.isIE==true && opener.isWin==true){window.onbeforeunload=function(){refreshOpener();}}else{window.onunload=function(){refreshOpener();}}
		<?php if(accessData('isFF')){ ?>
		window.onbeforeunload=function(){opener.top.popWin=0;opener.top.refreshPanel();}
		<?php }else{ ?>
		$(window).unload(function(){opener.top.popWin=0;opener.top.refreshPanel();});
		<?php } ?>
	<?php } ?>
    //display a warning during record upload, and dont refresh main screen
    function uploadWarning(){
        //window.scrollTo(0,0);
        //alert(warnDiv);
        warnDiv=top.findObjectPath('uploadWarn');
        contDiv=top.findObjectPath('contentDiv');
        warnDiv.style.height=contDiv.offsetHeight+40;
        warnDiv.style.width=contDiv.offsetWidth;
        warnDiv.style.display="block";
    }
	window.onload=function(){
		//make sure the loading div fills the popup window
		//$("#recordLoadingDiv").height($("#contentDiv").height()+40).width($("#contentDiv").width()).css({"top":"0px","display":"block"});
		//initialize tinyMCE if needed (doTinyInit variable is set below) otherwise resize the window immediately. If tinyMCE initi is required, it will resize the window when init is complete
		//pause a moment to make sure all raw DOM data has loaded before initializing tinyMCE (otherwise tinyMCE sometimes fails to initialize in PC FF3)
		if(doTinyInit==1){setTimeout(function(){tinyMCEinit();},100);}
	}
	function resizeNow(){/*$("#recordLoadingDiv").css("display","none");*//*no resizing needed*/}
    </script>
    
</head>
<body style="margin:0px;padding:0px;background:#f8f9fa;">
	<?php /*if($mAct=='edit'){ ?>
    <div id="recordLoadingDiv" style="position:absolute;width:200px;height:200px;text-align:center;background:#fff;">
        <div class="bodyBold" style="padding-top:50px;font-size:14px;text-align:center;">Loading Email Editor</div>
        <div style="padding-top:20px;"><img src="/_images/shared/_loading.gif" alt="" /></div>
    </div>
    <?php }*/ ?>
    <div name="uploadWarn" id="uploadWarn" align="center" class="updatingOverlay">
        <table width="100%" height="100%" align="center"><tr><td width="100%" height="100%" align="center" valign="top" style="padding-top:100px;padding-bottom:40px;">
        <p align="center" class="bodyBoldWarning" style="font-size:14px;">Email in progress.</p>
        <p align="center" class="bodyBoldWarning" style="font-size:14px;">One moment please.</p>
        <img src="/_images/shared/loading3.gif" style="margin-top:20px;">
        </td></tr></table>
    </div>
    <div name="contentDiv" id="contentDiv" style="position:relative;padding-top:7px;">
    	<form action="#" method="POST" name="eNewsletterForm" id="eNewsletterForm">
		
		<?php if($mAct=='results'){ #if message was sent, output alert here ?>
        
        <table id="page" border="0" cellspacing="0" cellpadding="0" width="100%">
            <tr><td align="center" valign="top" height="100%" style="padding-top:100px;">
            <?php if($mAlert){ ?><p align="center" class="bodyBoldWarning" style="padding:20px;font-size:15px;"><?php print $mAlert; ?></p><?php } ?>
            <?php if($mSentCt){ ?><p align="center" class="bodyBoldGreen" style="padding:20px;font-size:15px;">Mail sent successfully to <span style="font-size:18px;"><?php print $mSentCt; ?></span> recipient<?php print $mSentCt!=1?'s':''; ?></p><?php } ?>
            <?php if($mFailCt){ ?><p align="center" class="bodyBoldWarning" style="padding:20px;font-size:15px;">Unable to send mail to <span style="font-size:18px;"><?php print $mFailCt; ?></span> recipient<?php print $mFailCt!=1?'s':''; ?></p><?php } ?>
            <div align="center" class="cssBtn" style="display:block;width:50px;">
            <nobr><a href="javascript:window.close()" class="cssBtnHot">
            <img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
            </div>
            </td></tr>
        </table>
        
        <?php }elseif(strpos($mAct,'review')!==false){ #show message review and send options ?>
        
        <table id="holdingTable" width="100%" border="0" cellpadding="0" cellspacing="0">
            <tr><td align="center" valign="middle">	
            <table id="bodyTable" width="650" border="0" cellpadding="0" cellspacing="7" class="bodySmallPlain">
                <tr><td width="70" align="right" valign="top">&nbsp;
                </td><td width="580" align="left" valign="top">
                <div>Enter comma separated email addresses<!--<span id="recipCtSpan"> &#x203a; <span class="bodySmallRed"><?php print count(explode(",",$emailList)); ?> current recipients</span></span>--> &nbsp;|&nbsp; <a 
                href="javascript:void(0);" onclick="updateRecipSelect('custom');" class="bodySmallHot">Clear All Recipients</a></div>
                <?php #setup subscriber category selection if available
				if($_SESSION['sitePanels']['_usracts']['categorized']){
					$cRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_usracts' AND `approved`='1'");
					if(processDB('rowCt',$cRes)>0){ ?>
						<div  style="margin:7px 0px 1px 0px;">Current recipients: <select name="recipCatSelect" id="recipCatSelect" onchange="updateRecipSelect();">
						<!--<option value="">-- set recipients via subscriber category --</option>-->
                        <option value="all" selected>All Active Subscribers &#x203a; <?php print count(explode(",",$emailList)); ?> recipients</option>
						<?php 
						while($cRow=processDB('assoc',$cRes)){
							@$ckRes=processDB('query',"SELECT `id` FROM `_usracts` WHERE `newsletter`='1' AND `eAdd`!='' AND (`category` LIKE '%|".$cRow['id']."' OR `category` LIKE '%|".$cRow['id']."~%')");
							if(processDB('rowCt',$ckRes)>0){ $rct=processDB('rowCt',$ckRes);
								print '<option value="'.$cRow['id'].'">'.$cRow['title'].' &#x203a; '.$rct.' recipient'.($rct!=1?'s':'').'</option>'."\n";
							}
						}
						?>
                        <option value="adminonly">Admin Only &#x203a; <?php $arct=count(explode(',',clientData("mailFrom_newsletter"))); print $arct.' recipient'.($arct!=1?'s':''); ?></option>
                        <option value="custom">Custom List</option>
						</select></div>
                        <?php
					}
				}
				?>
                </td></tr>
                <!--<tr><td width="70" align="right" valign="top">To:<br /><div class="bodySmallRed" style="padding-top:5px;"><nobr><?php #print count(explode(",",$emailList)); ?> Recipients</nobr></div>-->
                <tr><td width="70" align="right" valign="top" class="bodySmallRed" style="padding-top:3px;">Recipients:
                </td><td width="580" align="left" valign="top">
                <textarea class="rowEven" id="recipients" name="recipients" style="width:822px;border:1px solid #939393;padding:4px;" rows="4" onkeyup="updateRecipSelect('custom',1);"><?php print $emailList; ?></textarea>
                </td></tr>
                <tr><td align="right" valign="middle" class="bodySmallRed">From&nbsp;Name:
                </td><td align="left" valign="top">
                <?php if($_SESSION['masterPrefs']['nlEmailLock']=='yes'){ ?>
                	<strong><?php print $_SESSION['masterPrefs']['nlSenderName']; ?></strong><span class="bodySmallLiteGray"> &nbsp; (The sender name is locked - set in Site Preferences)</span>
                	<input type="hidden" name="senderName" id="senderName" value="<?php print $_SESSION['masterPrefs']['nlSenderName']; ?>" /> 
				<?php }else{ ?>
                	<input class="rowEven" type="text" name="senderName" id="senderName" value="<?php print $_SESSION['masterPrefs']['nlSenderName']; ?>" style="width:413px;border:1px solid #939393;padding:4px;" /> 
                <?php } ?>
                </td></tr>
                <tr><td align="right" valign="middle" class="bodySmallRed">From&nbsp;Email:
                </td><td align="left" valign="top">
                <?php if($_SESSION['masterPrefs']['nlEmailLock']=='yes'){ ?>
					<strong><?php print clientData("mailFrom_newsletter"); ?></strong><span class="bodySmallLiteGray"> &nbsp; (The sender email is locked - set in Site Preferences)</span>
                	<input type="hidden" name="sender" id="sender" value="<?php print clientData("mailFrom_newsletter"); ?>" />
				<?php }else{ ?>
                	<input class="rowEven" type="text" name="sender" id="sender" value="<?php print clientData("mailFrom_newsletter"); ?>" style="width:413px;border:1px solid #939393;padding:4px;" />
				<?php } ?>
                <input type="hidden" name="replyTo" id="replyTo" value="<?php #print clientData("mailFrom_newsletter"); ?>">
                <input type="hidden" name="bounce" id="bounce" value="<?php print accessData("mailerBounceAddress"); ?>">
                </td></tr>
                <tr><td align="right" valign="middle">Subject:
                </td><td align="left" valign="top">
                <input class="rowEven" type="text" name="subject" id="subject" value="<?php print $row['title']; ?>" style="width:822px;border:1px solid #939393;padding:4px;" />
                </td></tr>
                <tr><td align="right" valign="top">Message&nbsp;<br />Preview:
                </td><td align="left" valign="top">
                <!--display the HTML email in an iFrame instead of in an editor since we dont want any modifications done to it here, and this is a more accurate representation of the message-->
                <iframe style="border:1px solid rgb(150,150,150);background:#fff;" marginwidth="0" marginheight="0" frameborder="0" width="830" height="<?php print accessData('HTMLnewsletterEditorH'); ?>" 
                src="/content/pages/enewsletters.php?mRt=email&mID=<?php print $mID; ?>&mOneTime=<?php print $mOneTime; ?>&pv=1"></iframe>
                <!--read message html into a hidden text area for submission to the email blast script-->
                <div style="display:none;">
                    <textarea readonly id="htmlMsg" name="htmlMsg"><?php require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/enewsletters.php"); #all needed variables for content were set above ?></textarea>
                    <textarea readonly id="message" name="message"><?php print strip_tags($row['textOnly']); ?></textarea>    
                </div>
                </td></tr>
                <tr><td align="right" valign="middle">Action:</td>
                <td align="left" valign="middle" style="padding-top:4px;">
                <div class="cssBtn" style="display:block;float:left;margin-right:12px;">
                <a href="javascript:void(0);" onclick="editEmailMessage();" class="cssBtnHot">
                <img src="/_images/shared/icon_edit_norm.gif" border="0" alt="" />&nbsp;Edit Message&nbsp;</a>
                </div>
                <div class="cssBtn" style="display:block;float:left;margin-right:12px;">
                <a href="javascript:void(0);" onclick="sendEmailMessage();" class="cssBtnHot">
                <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Send Email&nbsp;</a>
                </div>
                 <span class="bodySmallWarning" style="font-weight:bold;float:left;margin-top:3px;">Please carefully review your message before sending!</span>
                </td></tr>
            </table>
          	</td></tr>
        </table>
		
        <?php }elseif($mAct=='edit'){ #setup message editor ?>
        
        <table id="holdingTable" width="100%" border="0" cellpadding="0" cellspacing="0">
            <tr><td align="center" valign="middle">	
            <table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="5" class="bodySmallPlain">
                <!--<tr><td width="70" align="right" valign="top">&nbsp;
                </td><td width="580" align="center" valign="top" class="bodyBold" style="padding:8px;background:#e2e5e9;">Compose your email message and click the Review button
                </td></tr>-->
                <tr><td align="right" valign="top" width="14%" style="padding-top:3px;">Subject:
                </td><td align="left" valign="top" width="86%">
                <input class="rowEven" type="text" name="subject" id="subject" value="<?php print $row['title']; ?>" style="width:<?php print accessData('HTMLnewsletterEditorW')+15; ?>px;border:1px solid #939393;padding:4px;" />
                </td></tr>
                <?php 
				$htmlEditor=dbActionSelectSetup(array('title'=>'<span class="bodySmallPlain">Message&nbsp;<br />Content</span>','DBcol'=>'action','defAction'=>'html','htmlOnly'=>1,'showLinkRef'=>1,'templateGroup'=>'enewsletters'));
				//add the CSV uploader if requested
				if($_SESSION['sitePanels']['enewsletters']['csvUpload']){ ob_start(); require($_SERVER['DOCUMENT_ROOT'].'/_panels/admin/_enewsletters_csv_upload.php'); $csvUploadHTML=ob_get_clean();
					$htmlEditor=str_replace('<!--END_ASSET_LINK_INPUTS-->',$csvUploadHTML,$htmlEditor);
				}
				print $htmlEditor;
				?>
                <tr>
                <td align="right" valign="top" style="padding-top:3px;">Text&nbsp;Only&nbsp;<br />Version:
                </td><td align="left" valign="top" style="padding-top:3px;">
                <!--<input type="hidden" name="subject" id="subject" value="<?php #print $row['title']; ?>" />-->
                <textarea class="rowEven" id="message" name="message" style="width:<?php print accessData('HTMLnewsletterEditorW')+15; ?>px;border:1px solid #939393;padding:4px;" rows="4"><?php print strip_tags($row['textOnly']); ?></textarea> 
                </td></tr>
                <tr><td align="right" valign="middle">Action:</td>
                <td align="left" valign="middle" style="padding-top:4px;">
                <div class="cssBtn" style="display:block;float:left;margin-right:12px;">
                <a href="javascript:void(0);" onclick="reviewEmailMessage();" class="cssBtnHot">
                <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Review &amp; Send&nbsp;</a>
                </div>
                </td></tr>
            </table>
          	</td></tr>
        </table>
    
    	<?php } $pgHTML=ob_get_clean(); print $pgHTML; #output whatever HTML was generated and close the page ?>
    
    	<!--send email record ID to the email blast script for tracking successful sending of this email message-->
        <input type="hidden" name="mHost" id="mHost" value="<?php print $_SERVER['HTTP_HOST']; ?>" />
        <input type="hidden" name="mRetURL" id="mRetURL" value="http<?php print $_SERVER['HTTPS']?'s':''; ?>://<?php print $_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF']; ?>" />
        <input type="hidden" name="mPostStats" id="mPostStats" value="1" />
        <input type="hidden" name="mTrackMsg" id="mTrackMsg" value="1" />
       	<input type="hidden" name="mID" id="mID" value="<?php print $mID?$mID:0; ?>" />
        <input type="hidden" name="mOneTime" id="mOneTime" value="<?php print $mOneTime?1:0; ?>" />
        <input type="hidden" name="adminCC" id="adminCC" value="<?php print accessData('newsletterAdminCC'); ?>" />
        <input type="hidden" name="mKey" id="mKey" value="" /><!--generated upon submission-->
        <input type="hidden" name="mAct" id="mAct" value="" />
        <input type="hidden" name="pv" id="pv" value="1" /><!--ALWAYS in preview mode here, so one-time message content will be rendered by the enewsletters.php script-->
        <input type="hidden" name="mDevMode" id="mDevMode" value="<?php print accessData('mailerDevMode')?1:0; ?>" />
        <input type="hidden" name="mLib" id="mLib" value="<?php print accessData('mailerLibrary'); ?>" />
        <input type="hidden" name="mTsp" id="mTsp" value="<?php print accessData('mailerTransport'); ?>" />
		  <input type="hidden" name="mAltCreds" id="mAltCreds" value="<?php print accessData('mailerAltCreds'); ?>" />
		  <input type="hidden" name="mEncoding" id="mEncoding" value="<?php print accessData('newsletterNonUTF8')?'ISO-8859-1':'UTF-8'; ?>" />
        </form>
        
        <!--functions to process message-->
        <script type="text/javascript">
			
			function updateRecipSelect(action,noClear){
				//set the value of the select list if requested (externally set)
				if(action!=null){$("#recipCatSelect").val(action);}
				//set the content of the recipients text area based on current selection
				if(noClear!=1){
					clearText('recipients');
					if($("#recipCatSelect").val()=='custom'){return;} //no need to look in the database for a custom recipient list
					$.post("<?php print $_SERVER['PHP_SELF']; ?>",{catgroup:$("#recipCatSelect").val()},function(html){$("#recipients").val(html);});
				}
			}
			
			function reviewEmailMessage(){//alert('in review');
				$("#mAct").val('edit2review');
				$("#eNewsletterForm").attr('action','<?php print $_SERVER['PHP_SELF']; ?>').trigger("submit"); //set the form destination & submit
			}
			
			function editEmailMessage(){
				$("#mAct").val('edit');
				$("#eNewsletterForm").attr('action','<?php print $_SERVER['PHP_SELF']; ?>').trigger("submit"); //set the form destination & submit
			}
			
			function sendEmailMessage(){
				if($("#subject").val()==""){alert('Please enter a subject for your message');$("#subject").focus();return;}
				if(confirm('Are you sure you want to send this email?')){
					$("#mAct").val('submit');
					$("#replyTo").val($("#sender").val()); //make sure the from and replyTo addresses match
					uploadWarning(); //put up the warning div 
					$.get("<?php print $_SERVER['PHP_SELF']; ?>",{mAct:'mKey'},function(mKeyVal){ //generate mailkey
						$("#mKey").val(mKeyVal);
						while($("#recipients").val().indexOf('\n')!=-1){$("#recipients").val($("#recipients").val().replace('\n',','));} //convert any new lines to commas
						$("#eNewsletterForm").attr('action','<?php print str_replace('http://','https://',accessData('mailerScript')); ?>').trigger("submit"); //set the form destination & submit
					});
				}
			}
			
        </script>
        
        
    </div>
    <!--IE bug div-->
<div name="defeatIEBug" id="defeatIEBug"></div>
<?php require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/tinyMCE_setup.php'); //SETUP TINYMCE EDITOR IF NEEDED - doTinyInit variable will be set ?>
</body>
</html>