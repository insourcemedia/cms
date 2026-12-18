<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

if(!empty($_GET['qrgen'])){
   require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
   if(!$row=processDB('queryAssoc',"SELECT * FROM `_form_setup` WHERE `id`='".intval($_GET['qrgen'])."' LIMIT 1")){die('Could not find form record.');}
   $qrURL=prepActionLink($row['id'],$row['action'],"hrefAbs",$row['title']);
   $relPath="/_uploads/_imageTemp/formqr_".$row['lookupURL'].".png";
   $savePath=$_SERVER['DOCUMENT_ROOT'].$relPath;
   if(!file_exists($savePath)){
      require_once(accessData('qrcode')."qrlib.php"); //https://phpqrcode.sourceforge.net/examples/index.php?example=006
      QRcode::png($qrURL, $savePath, QR_ECLEVEL_M, 13,3);
   }
   print '<div style="text-align:center;padding:60px 30px;"><h2>'.$row['title'].' QR Code:</h2><img src="'.$relPath.'" alt="form QR code" /></div>';
   exit;
}

$fEmailOnly=$_SESSION['sitePanels'][$curPanel]['emailOnly']?1:0;
$fUserAcctOpt=!$fEmailOnly && accessData('formBuilderUserAcctAssoc') && accessData('accountsActive') && !accessData('accountsSubscriptionsOnly') && !$_SESSION['forcePrefs']['noAcctPrefs']?1:0;
$fUserAcctList=$fUserAcctOpt && !accessData('formBuilderUserAcctAssocNoList')?1:0;
$fUserAcctSubList=$fUserAcctOpt && !accessData('formBuilderUserAcctSubmissionsNoList')?1:0;
$fbMinOptCk=accessData('formBuilderMinOptCk')?accessData('formBuilderMinOptCk'):4;
$showOverlay=accessData('structure','showOverlay')&&$_SESSION['sitePanels'][$curPanel]['showOverlay']?1:0;
$showOverlaySize=$showOverlay&&accessData('structure','hideOverlaySizeOpts')!=1?1:0;
$sectionPagesOpt=accessData('formBuilderSectionPagesOpt')?1:0; //added for MAS 4/3/20
$defThankYouMsg=$_SESSION['sitePanels'][$curPanel]['defThankYouMsg']??"Your form submission has been received. Thank you."; //3-8-24 WWITM
$defIntroMsg=$_SESSION['sitePanels'][$curPanel]['defIntroMsg']??""; //3-8-24 WWITM
$defInputs=$_SESSION['sitePanels'][$curPanel]['defInputs']??""; //3-8-24 WWITM - serialized form setup data array
$fNoImage=$_SESSION['sitePanels'][$curPanel]['noImage']??0; //5-16-25 control image input

$GLOBALS['markDeleted']=accessData('formBuilderMarkDeleted');

#accessData('accountsActive') && (accessData('structure','loginPages')||accessData('formBuilderAcctReq'))

//function for popup edit window
function recordEdit($getData){ $returnData=''; #error_log('recordEdit: '.$getData); 
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $orderByDate; //standard globals
	global $fEmailOnly, $fUserAcctOpt, $fUserAcctList, $fUserAcctSubList, $showInThread, $fbMinOptCk, $editorWidth, $showOverlay, $showOverlaySize, $sectionPagesOpt, $defThankYouMsg, $defIntroMsg, $defInputs, $fNoImage; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); ?>
		
       	<!--<input type="hidden" name="db__clinicID" id="db__clinicID" value="<?php #print ($recordID && @$row['clinicID'])?$row['clinicID']:$_SESSION['userProfile']['clinicID']; ?>" />
        <input type="hidden" name="type__clinicID" id="type__clinicID" value="INT(20)" />-->
        
		<input type="hidden" name="db__action" id="db__action" value="form|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(100)" />
		
		<input type="hidden" name="db__deleted" id="db__deleted" value="<?php print $row['deleted']?1:0; ?>" />
		<input type="hidden" name="type__deleted" id="type__deleted" value="TINYINT(1)" />
		
		<input type="hidden" name="db__noDelete" id="db__noDelete" value="<?php print $row['noDelete']?1:0; ?>" />
		<input type="hidden" name="type__noDelete" id="type__noDelete" value="TINYINT(1)" />
        
      <input type="hidden" name="db__urlLocked" id="db__urlLocked" value="<?php print $row['urlLocked']; ?>" />
		<input type="hidden" name="type__urlLocked" id="type__urlLocked" value="TINYINT(1)" />
        
      <input type="hidden" name="db__pmtPswd" id="db__pmtPswd" value="<?php print $row['pmtPswd']?$row['pmtPswd']:createID(16,1); ?>" />
		<input type="hidden" name="type__pmtPswd" id="type__pmtPswd" value="VARCHAR(20)" />
        
		<?php 
		
		#$fWidth=accessData('HTMLeditorW')+18;
		$fWidth=recordEdit('HTMLeditorW')+18;

      //include top custom inputs if required, and in their own group if required - 3/8/24 WWITM
      $customTopHTML=!$customProcess?"":customRecordEdit('input_top'); $customTopGroup=0;
      if($customTopHTML && strpos($customTopHTML,'inputGroupEnclose')!==false){$customTopGroup=1; print $customTopHTML; $customTopHTML="";} //ASSUME this group will be open by default
      
		ob_start();
      
         print $customTopHTML; //include any custom top HTML if it exists
			
         //show displayOrder numbers for the current row's clinic ID, or the users clinicID if not master
			#$fString="`clinicID`='".(($recordID && @$row['clinicID'])?$row['clinicID']:$_SESSION['userProfile']['clinicID'])."'";
			#print dbSelectSetup(array('title'=>'Display Order','DBcol'=>'dispOrder','selectList'=>'dispOrder','descOrder'=>1,'filterString'=>$fString));
			print dbFieldSetup(array('title'=>'Form Title','DBcol'=>'title','width'=>$fWidth,'uniqueCheck'=>0,'validate'=>1));
			print dbFieldSetup(array('title'=>'Page URL','note'=>$row['urlLocked']?'(locked)':'auto-generated&nbsp;<br />if left blank','DBcol'=>'lookupURL','size'=>50,'uniqueCheck'=>1,'validate'=>0,'disabled'=>$row['urlLocked']?1:0));
			
			print dbOrderAndCatsSetup(array('title'=>$_SESSION['sitePanels'][$curPanel]['catTypeTitleExact'],'height'=>$_SESSION['sitePanels'][$curPanel]['multicatSelectHeight']));
         
         if($orderByDate){print dbDatePickerSetup(array('title'=>'Date','note'=>'','DBcol'=>'date','validate'=>0,'hideReset'=>0,'showDef'=>0));} //3-8-24 - WWITM
			
			print dbHTMLeditorSetup(array('title'=>'Form Intro','DBcol'=>'introTxt','defText'=>'<p>'.$defIntroMsg.'</p>','showLinkRef'=>(accessData('formBuilderShowLinkRef')?1:0)));
			if(!$fNoImage){print dbFileSetup(array('title'=>'Image','note'=>'optional','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>1,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image'));}
			#print dbTextAreaSetup(array('title'=>'Form Intro Text','DBcol'=>'introTxt','rows'=>4,'cols'=>60));
			//print dbFieldSetup(array('title'=>'Submit Btn Title','DBcol'=>'submitBtnTxt','size'=>40,'defText'=>'Submit', 'validate'=>1));
			
			/*if($_SESSION['sitePanels'][$curPanel]['pswdAccess']){*/print dbFieldSetup(array('title'=>'Form Access&nbsp;<br />Password','DBcol'=>'pswdAccess',
			'tdStyle'=>'vertical-align:bottom;','width'=>ceil($fWidth/3),'uniqueCheck'=>0,'validate'=>0,'encryptKey'=>accessData('encstr')));#}
			
			print dbFieldSetup(array('title'=>'Submit Button&nbsp;<br />Custom Title','DBcol'=>'submitTitle','tdStyle'=>'vertical-align:bottom;','uniqueCheck'=>0,'validate'=>0,'width'=>ceil($fWidth/3)));
			
			print dbFieldSetup(array('title'=>'Alt Form CSS','DBcol'=>'altCSS','width'=>150,'uniqueCheck'=>0,'validate'=>0,'notePostInput'=>' No suffix, used for print &amp; PDF output'));
         
			#if(accessData('formBuilderAllowReplicateGroups')){
			#	print dbFieldSetup(array('title'=>'Replicate Button Title','note'=>'comma separate for <br />multiple groups titles','DBcol'=>'repGroupBtnTitle','tdStyle'=>'vertical-align:bottom;','uniqueCheck'=>0,'validate'=>0,'width'=>ceil($fWidth/3)));
			#}
			
			print dbCheckBoxSetup(array('title'=>'Show Submit/Save&nbsp;<br />Buttons at Form Top','DBcol'=>'buttonsAtTop','checked'=>0,'tdVert'=>'middle'));
         
			print dbCheckBoxSetup(array('title'=>'Show ReCAPTCHA&nbsp;<br />Visual Confirmation','DBcol'=>'recaptcha','checked'=>1,'tdVert'=>'middle'));
			
			if($sectionPagesOpt){print dbCheckBoxSetup(array('title'=>'Break Sections into <br />Pages on Screen','DBcol'=>'sectionsAsPages','checked'=>0));}

			if(accessData('structure','sslPages') && @$_SESSION['masterPrefs']['sitewideSSL']!='yes'){
				print dbCheckBoxSetup(array('title'=>'Display Form on a&nbsp;<br />Secure Page (https)','redTitle'=>1,'noBold'=>1,'tdVert'=>'middle','DBcol'=>'sslReq','checked'=>0));
			}
				
			//include any custom processing if requested - if it is not set in its own group div, add it to the page content group div
			if($customProcess){
				$HTMLinput_custom=customRecordEdit($getData); 
				if($HTMLinput_custom && strpos($HTMLinput_custom,'inputGroupEnclose')===false){print $HTMLinput_custom; $HTMLinput_custom="";}
			}
			
			//user account relation options
			if($fUserAcctOpt){
				print dbCheckBoxSetup(array('title'=>'User Acct Required','redTitle'=>1,'noBold'=>1,'tdVert'=>'middle','DBcol'=>'loginReq','checked'=>0));
				if($fUserAcctList){print dbCheckBoxSetup(array('title'=>'Show Form Link <br />in User Accts:','DBcol'=>'userAcctShow','checked'=>0,'tdVert'=>'middle'/*,'notePostInput'=>' (form link appears in user accounts)'*/));}
				print dbCheckBoxSetup(array('title'=>'Show Submissions <br />in User Accounts','redTitle'=>1,'noBold'=>1,'tdVert'=>'middle','DBcol'=>'userAcctSubShow','checked'=>1));
			}
			
			if($showOverlay){
				print dbCheckBoxSetup(array('title'=>'Show in Overlay','DBcol'=>'overlay','checked'=>0,'onchange'=>($showOverlaySize?'toggleOverlayWidthInput();':'')));
				if($showOverlaySize){
					print dbFieldSetup(array('title'=>'Overlay Width','DBcol'=>'overlayW','isInt'=>1,'width'=>35,'class'=>'overlayWidthInput','suffixHTML'=>' (optional, default is used if blank)','trStyle'=>$row['overlay']?'':'display:none;'));
					ob_start(); ?>
					<script>
						function toggleOverlayWidthInput(){
							$("#tr_overlayW").css('display',$("#db__overlay").prop('checked')?'':'none');
						}
					</script>
					<?php print ob_get_clean();
				}
			}
			
			if($showInThread){print dbCheckBoxSetup(array('title'=>'Show in Library','DBcol'=>'threadShow','checked'=>1));}
			print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
		
		$HTMLinput=ob_get_clean();
		print dbInputGroupSetup(array('title'=>'Display Setup','closed'=>$customTopGroup?1:0,'groupToggle'=>1,'html'=>$HTMLinput));
		
		if(@$customProcess){print $HTMLinput_custom;} //print any custom inputs here - NOTE we separate like this in case custom elements should be placed in the $HTMLinput_pgContent area instead of a new custom area
		
		ob_start();
			
			?><tr><td colspan="2"><div style="margin:0px 0px 5px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">Submission Process Options</div></td></tr><?php

			if(accessData('formBuilderSubmitRedirectURL')){
				print dbFieldSetup(array('title'=>'Submit Complete&nbsp;<br />Redirect To URL','notePostInput'=>' Overrides all display options below','DBcol'=>'submitOKGoURL','checked'=>0,'tdVert'=>'middle','width'=>350));
			}

			if(accessData('formBuilderHtmlConfMsg')){
				print dbHTMLeditorSetup(array('title'=>'On-Site Submission&nbsp;<br />Confirmation Text','note'=>(accessData('formBuilderMergeTags')?'<br />You may also add <br />form input merge <br />tags if desired':''),'DBcol'=>'submitOKtxt','validate'=>1,
				'showLinkRef'=>(accessData('formBuilderShowLinkRef')?1:0),'defText'=>"<p>".$defThankYouMsg."</p>"));
			}else{
				print dbTextAreaSetup(array('title'=>'On-Site Submission&nbsp;<br />Confirmation Text','note'=>(accessData('formBuilderMergeTags')?'You may also add <br />form input merge <br />tags if desired':'shown post submission'),
				'DBcol'=>'submitOKtxt','rows'=>10,'width'=>$fWidth,'validate'=>1,'defText'=>strip_tags($defThankYouMsg),'isHTML'=>0)); //3-18-25 SHOULD we allow HTML tags to be added here by setting isHTML=1 ?
			}
			
			if(accessData('formBuilderHtmlConfMsg')){ //if showing an HTML onsite confirmation message, always show it on a new page ?>
            <input type="hidden" name="db__alertAlone" id="db__alertAlone" value="1" />
				<input type="hidden" name="type__alertAlone" id="type__alertAlone" value="TINYINT(1)" /><?php
			}else{
				print dbCheckBoxSetup(array('title'=>'Display Submission&nbsp;<br />Result On New Page','DBcol'=>'alertAlone','checked'=>accessData('formBuilderSubmitResNewPageDef')?1:0,'tdVert'=>'middle'));
			}

			print dbCheckBoxSetup(array('title'=>'Submit via iFrame','note'=>'prevents page reload','DBcol'=>'iframeSubmit','checked'=>0,'tdVert'=>'middle'));
			
			if(!$fEmailOnly){
				print dbCheckBoxSetup(array('title'=>'Save Submission&nbsp;<br />Data to Database','DBcol'=>'saveContent','checked'=>1,'tdVert'=>'middle'));
				print dbCheckBoxSetup(array('title'=>'Allow Users to&nbsp;<br />Save as Draft','DBcol'=>'saveAsDraft','checked'=>0,'tdVert'=>'middle'));

            //4-15-26 TLC - add option for saved draft reminder emails
            if(accessData('formBuilderDraftNotice')){
               if(accessData('formBuilderHtmlConfMsg')){
                  print dbHTMLeditorSetup(array('title'=>'Optional Draft <br />Reminder Message','note'=>'<br />You may also add <br />form input merge <br />tags if desired <br /><br />MERGE TAG LINK <br />FOR CURRENT USER <br />DRAFT SUBMISSION: <br /><strong>%%draftform%%</strong>','DBcol'=>'draftReminderTxt','showLinkRef'=>accessData('formBuilderShowLinkRef')?1:0,'trClass'=>'tr_draft barOrange','tdStyle'=>'padding-top:12px;'));
               }else{
                  print dbTextAreaSetup(array('title'=>'Optional Draft <br />Reminder Message','note'=>'<br />You may also add <br />form input merge  <br />tags if desired <br /><br />MERGE TAG LINK <br />FOR CURRENT USER <br />DRAFT SUBMISSION: <br /><strong>%%draftform%%</strong>','DBcol'=>'draftReminderTxt','rows'=>10,'width'=>$fWidth,'isHTML'=>0,'trClass'=>'tr_draft barOrange','tdStyle'=>'padding-top:12px;'));
               }
               print dbFieldSetup(array('title'=>'Optional Draft <br />Reminder Autosend','notePostInput'=>' Days after initial draft save','DBcol'=>'draftReminderSend','checked'=>0,'tdVert'=>'middle','width'=>30,'isInt'=>1,'trClass'=>'tr_draft barOrangeBottom','tdStyle'=>'padding-bottom:8px;'));
               ?>
               <script>
                  function toggleDraftMsg(){//console.log('toggleDraftMsg');
                     draftOpt=$("#db__saveAsDraft").prop('checked'); if(!draftOpt){draftOpt='none';}
                     $(".tr_draft").css({display:draftOpt=='none'?'none':'table-row'});
                  }
                  $("#db__saveAsDraft").on('change',function(){toggleDraftMsg();});
                  $(document).ready(function(){toggleDraftMsg();});
               </script>
               <?php
            }

				print dbCheckBoxSetup(array('title'=>'Allow Users to Edit&nbsp;<br />Submitted Forms','DBcol'=>'editPostSubmit','checked'=>0,'tdVert'=>'middle'));
				print dbCheckBoxSetup(array('title'=>'Allow Users to Delete&nbsp;<br />Draft/Submitted Forms','DBcol'=>'deletePostSubmit','checked'=>0,'tdVert'=>'middle'));
				print dbCheckBoxSetup(array('title'=>'Update Timestamp For&nbsp;<br />Edits &amp; Re-Submissions','DBcol'=>'tStampUpdate','checked'=>0,'tdVert'=>'middle'));
				
				if(accessData('formBuilderAutosave')){
               $notDef=accessData('formBuilderAutosaveNotDefault')?1:0;
					print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">'.($notDef?'Enable':'Disable').' Autosave:</span>',
               'DBcol'=>($notDef?'do':'no').'Autosave','checked'=>0,'tdVert'=>'middle'));
				}

				if(accessData('formBuilderEncryptAll')){
					print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">Encrypt All User <br />Submission Data:</span>','DBcol'=>'encryptAll','checked'=>0,'tdVert'=>'middle'));
               if(accessData('formBuilderCustomCiphers')){//3-27-26 SMEI
                  print dbFieldSetup(array('title'=>'<span style="color:#990000;">Optional Custom <br />Encyption Cipher:</span>','DBcol'=>'encryptCipher','checked'=>0,'tdVert'=>'middle','width'=>100));
               }
				}
				if($fUserAcctOpt && accessData('formBuilderSubAccessLoginReq')){
					print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">Require Account Login <br />To Access Submissions:</span>','DBcol'=>'subLoginReq','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
				}
				
				if(!accessData('formBuilderHidePDF')){
					/*?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><?php*/
					?><tr><td colspan="2"><div style="margin:10px 0px 7px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">PDF Output Options</div></td></tr><?php
					print dbCheckBoxSetup(array('title'=>'Allow Users to&nbsp;<br />Save Form as PDF','DBcol'=>'saveAsPDF','checked'=>1,'tdVert'=>'middle'));
					print dbCheckBoxSetup(array('title'=>'Remove Intro Text&nbsp;<br />From PDF Output','DBcol'=>'noIntroOutput','checked'=>0,'tdVert'=>'middle'));
					print dbCheckBoxSetup(array('title'=>'Remove Empty Inputs&nbsp;<br />From PDF Output','DBcol'=>'noEmptyOutput','checked'=>0,'tdVert'=>'middle'));
					print dbCheckBoxSetup(array('title'=>'Display Radio/Checkbox&nbsp;<br />Selection as Text in PDF','DBcol'=>'radioAsTxtPDF','checked'=>0,'tdVert'=>'middle','tdStyle'=>'padding-bottom:10px;'));
					print dbCheckBoxSetup(array('title'=>'Offer PDF Download&nbsp;<br />After Submission','DBcol'=>'pdfOnSubmit','checked'=>0,'tdVert'=>'middle','tdStyle'=>'border-top:1px solid #ccc;padding-top:10px;',
               'notePostInput'=>accessData('formBuilderPayments')?'NOTE: A PDF download is ALWAYS offered when a payment is made':''));
					#print dbCheckBoxSetup(array('title'=>'Include Submission&nbsp;<br />Confirmation Text','DBcol'=>'pdfAddConfMsg','checked'=>0,'tdVert'=>'middle'));
					print dbCheckBoxSetup(array('title'=>'PDF Output Inline&nbsp;<br />(show in browser)','DBcol'=>'pdfInline','checked'=>0,'tdVert'=>'middle'));
					print dbCheckBoxSetup(array('title'=>'Add User Name To&nbsp;<br />PDF Output Title','DBcol'=>'userInOutputTitle','checked'=>0,'tdVert'=>'middle'));
					print dbTextAreaSetup(array('title'=>'Post Submission PDF&nbsp;<br />Download Link Title','DBcol'=>'pdfOnSubmitTitle','width'=>ceil($fWidth/3),'rows'=>3,'validate'=>0,'defText'=>'','tdStyle'=>'vertical-align:middle;'));
					if(accessData('formBuilderAllowFileTitleInputs')){
						print dbFieldSetup(array('title'=>'Custom PDF Filename','note'=>'filename prefix only if <br />inputs selected below','DBcol'=>'pdfFileTitle','width'=>ceil($fWidth/3),'validate'=>0,'defText'=>''));
					}
					/*?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><?php*/
				}
				?><tr><td colspan="2"><div style="margin:10px 0px 7px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">Submission Restrictions</div></td></tr><?php
			
				if(accessData('formBuilderAllowMaxSubmit')){print dbFieldSetup(array('title'=>'Maximum Number&nbsp;<br />of Submissions','DBcol'=>'submitMax','isInt'=>1,'tdStyle'=>'vertical-align:bottom;','width'=>50,'notePostInput'=>' (blank or 0 = no limit)'));}
				if(accessData('formBuilderAllowDateRange')){
					print dbDatePickerSetup(array('title'=>'Start Date','note'=>'','DBcol'=>'startDate','validate'=>0,'hideReset'=>0,'showDef'=>0));
					print dbDatePickerSetup(array('title'=>'End Date','note'=>'','DBcol'=>'endDate','validate'=>0,'hideReset'=>0,'showDef'=>0));
				}
				if(accessData('formBuilderAltDbOpt')){
					print dbFieldSetup(array('title'=>'Alternate Database','note'=>'for submission capture','DBcol'=>'altDB','width'=>ceil($fWidth/3),'validate'=>0,'defText'=>''));
				}
				if(!accessData('formBuilderHidePrint')){
					print dbCheckBoxSetup(array('title'=>'Hide Print Button','DBcol'=>'hidePrint','checked'=>0,'tdVert'=>'middle'));
				}
				if(!accessData('formBuilderNoReloadButton')){
				   print dbCheckBoxSetup(array('title'=>'Hide Post-Submit <br />Form Reload Button','DBcol'=>'noReload','checked'=>0,'tdVert'=>'middle'));
            }
            //if no name or email is captured with the form submission data, use any available user account data as the default - setup for MAS quizzes
				if($fUserAcctOpt || !empty($_SESSION['sitePanels'][$curPanel]['usrAcctNoDef'])){ //updated for NFI 12-3-24
					print dbCheckBoxSetup(array('title'=>'Form Submissions Don\'t <br />Use Acct User as Default','DBcol'=>'usrAcctNoDef','checked'=>0,'tdVert'=>'middle'));
            }
            if($fUserAcctOpt){
					print dbCheckBoxSetup(array('title'=>'Hide Form Submission <br />User in Account Listing','DBcol'=>'usrAcctNoDispName','checked'=>0,'tdVert'=>'middle'));
					print dbCheckBoxSetup(array('title'=>'Only One Submission <br />Allowed Per Account','DBcol'=>'usrAcctOneSubmission','checked'=>0,'tdVert'=>'middle'));
					print dbCheckBoxSetup(array('title'=>'Auto Open Previous <br />Single Submission','DBcol'=>'usrAcctOneSubAutoOpen','checked'=>0,'tdVert'=>'middle','notePostInput'=>'submitted forms will be editable'));
				}
			}
		
		
		$HTMLinput=ob_get_clean();
		print dbInputGroupSetup(array('title'=>'On-Site Submission Setup','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		ob_start();
		
			?><tr><td colspan="2"><div style="margin:0px 0px 5px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">User Email Setup</div></td></tr><?php
			
			if(!$fEmailOnly){
				print dbCheckBoxSetup(array('title'=>'Send a Submission&nbsp;<br />Confirmation Email','DBcol'=>'confirmationEmail','checked'=>1,'tdVert'=>'middle'));
				print dbCheckBoxSetup(array('title'=>'Send a Saved Draft&nbsp;<br />Confirmation Email','DBcol'=>'draftConfEmail','checked'=>0,'tdVert'=>'middle'));
				#if(!accessData('formBuilderHtmlEmailMsg')){
					print dbCheckBoxSetup(array('title'=>'Include Submission&nbsp;<br />Data In User Email','DBcol'=>'contentInUserEmail','checked'=>0,'tdVert'=>'middle'));
				#}
			}
			
			if(accessData('formBuilderSenderEmail')){
				print dbFieldSetup(array('title'=>'Email Sender','note'=>'optional','DBcol'=>'senderEmail','width'=>$fWidth, 'validate'=>0,
				'defText'=>'','encryptKey'=>accessData('encstr'),'tdStyle'=>'vertical-align:middle;'));
			}
			if(accessData('formBuilderReplyToEmail')){
				print dbFieldSetup(array('title'=>'Email Reply-To','note'=>'optional','DBcol'=>'replyToEmail','width'=>$fWidth, 'validate'=>0,
				'defText'=>'','encryptKey'=>accessData('encstr'),'tdStyle'=>'vertical-align:middle;'));
			}
			if(accessData('formBuilderSharedEmailMsg')){
				print dbDisplayOnlySetup(array('title'=>'Email Message', 'DBcol'=>'blahnope', 'defText'=>'<strong>On-site submission confirmation text will be used</strong>'));
			}elseif(accessData('formBuilderHtmlEmailMsg')){
				print dbHTMLeditorSetup(array('title'=>'Confirmation&nbsp;<br />Email Text',
				'note'=>'<br />if left blank, on-site <br />confirmation text <br />will be used'.(accessData('formBuilderMergeTags')?' <br /><br />you may also add <br />form input merge <br />tags if desired&nbsp;':'').
				'<div style="padding-top:15px;"><a href="javascript:document.tableForm.submit();" onclick="$(\'#processAction\').val(\'preview\');$(\'#processArgs\').val(\'fPrc=emconfmsg&pv=1\');return document.tableForm.onsubmit();" class="cssBtn">Preview Email &#x203a;</a></div>',
				'DBcol'=>'submitOKtxtEm','showLinkRef'=>(accessData('formBuilderShowLinkRef')?1:0),'defText'=>"<p>".$defThankYouMsg."</p>"));
				//only show HTML formatting options if a preset template is not in use
				if(!accessData('formBuilderHtmlEmailTemplatePath') || !@file_exists($_SERVER['DOCUMENT_ROOT'].accessData('formBuilderHtmlEmailTemplatePath'))){
					print dbFieldSetup(array('title'=>'Email Width',/*'note'=>'default is '.(accessData('formBuilderHtmlWidth')?accessData('formBuilderHtmlWidth'):'600').'px',*/
					'defText'=>600,'notePostInput'=>'px','DBcol'=>'custEmWidth','width'=>55,'validate'=>0,'tdStyle'=>'vertical-align:middle;'));
					print dbFieldSetup(array('title'=>'Email Bkgd Color','note'=>'outside content area','DBcol'=>'custEmBkgd','notePreInput'=>'','notePostInput'=>'(hex value)','width'=>55,'validate'=>0,'tdStyle'=>'vertical-align:middle;'));
				}
			}else{
				print dbTextAreaSetup(array('title'=>'Email Submission&nbsp;<br />Confirmation Text',
				'note'=>'if left blank, on-site <br />confirmation text <br />will be used'.(accessData('formBuilderMergeTags')?' <br /><br />you may also add <br />form input merge <br />tags if desired':''),
				'DBcol'=>'submitOKtxtEm','rows'=>10,'width'=>$fWidth,'validate'=>0,'defText'=>strip_tags($defThankYouMsg)));
			}
			
			?><tr><td colspan="2"><div style="margin:10px 0px 7px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">Admin Email Setup</div></td></tr><?php
			
			if(!$fEmailOnly){
				print dbCheckBoxSetup(array('title'=>'DO NOT Send&nbsp;<br />Admin Alert Email','redTitle'=>1,'noBold'=>1,'DBcol'=>'noAdminEmail','checked'=>0,'tdVert'=>'middle'));
			}
			
			print dbTextAreaSetup(array('title'=>'Admin Submission&nbsp;<br />Alert Recipient(s)','note'=>'comma separate','DBcol'=>'submitEmail','width'=>$fWidth, 'validate'=>0,'rows'=>2,
			'defText'=>(!$recordID?@decryptData(accessData('encstr'),$_SESSION['masterPrefs']['adminEmail']):''),'encryptKey'=>accessData('encstr'),'tdStyle'=>'vertical-align:middle;'));
			
			if($_SESSION['masterPrefs']['leadMailboxActive']){ #setup for MLS website - leadMailboxActive is a custom site setup pref in MLS site
				print dbFieldSetup(array('title'=>'LeadMailbox URL','note'=>'submission tracking','DBcol'=>'leadMailboxURL','width'=>$fWidth,'uniqueCheck'=>0,'validate'=>0));
			}
		
			if(!$fEmailOnly){
				print dbCheckBoxSetup(array('title'=>'Send Admin Alert&nbsp;<br />When Saved As Draft','DBcol'=>'draftAdminEmail','checked'=>0,'tdVert'=>'middle'));
				print dbCheckBoxSetup(array('title'=>'Include Submission&nbsp;<br />Data In Alert Email','DBcol'=>'contentInEmail','checked'=>$_SESSION['sitePanels'][$curPanel]['defContentInAdminEmail']?1:0,'tdVert'=>'middle'));
				if(!accessData('formBuilderHidePDF')){
					print dbCheckBoxSetup(array('title'=>'Show PDF Download&nbsp;<br />Link In Alert Email','DBcol'=>'accessLinksInEmail','checked'=>0,'tdVert'=>'middle','onchange'=>'togDownloadPswd();'));
               //9-22-25 NFI - optional PDF download password protection
               print dbFieldSetup(array('title'=>'PDF Access Password','DBcol'=>'accessLinksPswd','notePreInput'=>'','notePostInput'=>'Optional. If provided, this password will be required to download a PDF via the email link.','width'=>100,'validate'=>0,
               'trClass'=>'trDownloadPswd','trStyle'=>"display:".($recordID && !empty($row['accessLinksInEmail'])?"table-row":"none").";",'encryptKey'=>accessData('encstr'))); ?>
               <script>
                  function togDownloadPswd(){
                     $(".trDownloadPswd").css('display',$("#db__accessLinksInEmail").prop('checked')==true?'table-row':'none');
                  }
               </script>
               <?php
					print dbCheckBoxSetup(array('title'=>'Show All Submissions&nbsp;<br />Link In Alert Email','DBcol'=>'downloadAllInEmail','checked'=>0,'tdVert'=>'middle'));
				} 
				print dbCheckBoxSetup(array('title'=>'Show Edit Link&nbsp;<br />In Alert Email','DBcol'=>'editLinkInEmail','checked'=>0,'tdVert'=>'middle'));
				print dbCheckBoxSetup(array('title'=>'Show Empty Inputs&nbsp;<br />In '.(!accessData('formBuilderHtmlEmailMsg')?'User/':'').'Alert Email','DBcol'=>'showEmptyInEmail','checked'=>0,'tdVert'=>'middle'));
			}else{ #set some preset values for email only forms ?>
            <input type="hidden" name="db__contentInEmail" id="db__contentInEmail" value="1" />
            <input type="hidden" name="type__contentInEmail" id="type__contentInEmail" value="TINYINT(1)" />
            <?php }

      if(@$customProcess){print customRecordEdit('email_input');} 
			
		$HTMLinput=ob_get_clean();
		print dbInputGroupSetup(array('title'=>'Email Submission Setup','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		
		if(accessData('formBuilderQuizOpts')){
			ob_start();
			print dbCheckBoxSetup(array('title'=>'Configure Form as a Quiz','DBcol'=>'quiz','checked'=>0,'tdVert'=>'middle','onchange'=>'fbAltConfigToggle(\'Quiz\');','redTitle'=>1));
			#print dbCheckBoxSetup(array('title'=>'Require All Correct <br />Answers to Submit','DBcol'=>'qAllCorrect','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
			print dbSelectSetup(array('title'=>'Correct Answer Percentage <br />Required to Submit Form','DBcol'=>'qCorrectReq','selectList'=>array('0','10','20','30','40','50','60','70','80','90','100'),'tdVert'=>'middle','suffixHTML'=>' %'));
			print dbSelectSetup(array('title'=>'Highlight Incorrect <br />Answers on Form','DBcol'=>'qFailHilight','selectList'=>array('Never','On Answer Selection','On Submission Failure'),'tdVert'=>'middle','suffixHTML'=>''));
			#print dbCheckBoxSetup(array('title'=>'Highlight Incorrect Answers <br />on Answer Selection','DBcol'=>'qHilightAnswer','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
			#print dbCheckBoxSetup(array('title'=>'Highlight Incorrect Answers <br />on Submission Failure','DBcol'=>'qHilightSubmit','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
			print dbTextAreaSetup(array('title'=>'Custom Submission <br />Fail Alert Message','note'=>'shown if correct answers <br />fall below percent required','DBcol'=>'qFailMessage','rows'=>4,'width'=>300));
			print dbCheckBoxSetup(array('title'=>'Track and Report <br />Incorrect Answers','DBcol'=>'qTrackIncorrect','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
			print dbCheckBoxSetup(array('title'=>'Highlight Incorrect <br />Answers in PDF','DBcol'=>'qFailHilightPDF','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
			print dbCheckBoxSetup(array('title'=>'Highlight Correct <br />Answers in PDF','DBcol'=>'qCorrectHilightPDF','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
			print dbCheckBoxSetup(array('title'=>'Note % Correct <br />Answers in PDF','DBcol'=>'qCorrectNotePDF','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));
			print dbCheckBoxSetup(array('title'=>'Show Correct/Incorrect <br />Selections in PDF','DBcol'=>'qHilightUserPDF','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1));

			
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'Quiz Format Setup','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		} //end formBuilderQuizOpts

		//add a quiz or pre-form video input if allowed
		if((accessData('formBuilderQuizOpts') && accessData('formBuilderQuizVideo'))||accessData('formBuilderVideo')){
			$vidPfx=accessData('formBuilderVideo')?'Form'.(accessData('formBuilderQuizOpts')?'/Quiz':''):'Quiz';
			ob_start();
			print dbCheckBoxSetup(array('title'=>'Include '.$vidPfx.' Video','DBcol'=>'qVideo','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1,'onchange'=>'toggleQuizVidOpts();'));
			/*?><tr class="quizVideo_TR"><td colspan="2"><div style="margin:10px 0px 7px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">Pre-Quiz Video Setup</div></td></tr><?php*/
			print dbFileSetup(array('title'=>$vidPfx.' Video','DBcol'=>'myfile_media','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'noThumbnails'=>0,'noAltImage'=>1,
			'fileType'=>'file','hideFiles'=>0,'noCompress'=>0,'showPostMax'=>1,'trColor'=>'#e3e7ed','trClass'=>'quizVideo_TR'));
			print dbCheckBoxSetup(array('title'=>'Video Viewing Required <br />For '.$vidPfx.' Access','DBcol'=>'qVideoViewingReq','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1,'trClass'=>'quizVideo_TR'));
			print dbCheckBoxSetup(array('title'=>'Video Viewing Required <br />When Re-opening Saved','DBcol'=>'qVideoAlwaysReq','checked'=>0,'tdVert'=>'middle','noRedTitle'=>1,'trClass'=>'quizVideo_TR'));

			print dbFieldSetup(array('title'=>'Video Reference Title','note'=>'','DBcol'=>'qVidTitle','width'=>240,'note'=>'Default: Pre-Quiz Video','trClass'=>'quizVideo_TR'));
			print dbFieldSetup(array('title'=>'Post Video Button Title','note'=>'','DBcol'=>'qFormTitle','width'=>240,'note'=>'Default: Take The Quiz','trClass'=>'quizVideo_TR'));

			#print dbHTMLeditorSetup(array('title'=>'Quiz Video Intro','DBcol'=>'qVideoIntroTxt','defText'=>'<p></p>','showLinkRef'=>(accessData('formBuilderShowLinkRef')?1:0),'trClass'=>'quizVideo_TR',
			#'note'=>'<br />Replaces form intro <br />text while pre-quiz <br />video is visible <br /><br />Leave blank to <br />use form intro <br />for both video <br />&amp; form display'));
			
			?>
			<script type="text/javascript">
			function toggleQuizVidOpts(){
				$(".quizVideo_TR").css({display:$("#db__qVideo").prop('checked')?'table-row':'none'});
			}
			toggleQuizVidOpts();
			</script>
			<?php
			
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>$vidPfx.' Video Setup','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		} //end pre-form video opts
		
		if(accessData('formBuilderSurveyOpts')){ //added for MAS 4/3/20
			ob_start();
			/*?><tr><td colspan="2" style="padding:10px 0 0 20px;"><table width="100%"><?php*/
			
			print dbCheckBoxSetup(array('title'=>'Configure Form <br />as a Survey','DBcol'=>'survey','checked'=>0,'tdVert'=>'middle','onchange'=>'fbAltConfigToggle(\'Survey\');','redTitle'=>1));
			print dbCheckBoxSetup(array('title'=>'Show Survey <br />Results to User','DBcol'=>'surveyResShow','checked'=>0,'tdVert'=>'middle'));
			print dbCheckBoxSetup(array('title'=>'Offer Results PDF <br />Download to User','DBcol'=>'surveyResPDF','checked'=>0,'tdVert'=>'middle'));
			#print dbCheckBoxSetup(array('title'=>'Include Results Graph','DBcol'=>'surveyResGraph','checked'=>0,'tdVert'=>'middle'));
			
			/*?></table></td></tr><?php*/
			
			print dbTextAreaSetup(array('title'=>'Survey Results <br />Intro Message','note'=>'appended to submit <br />confirmation text set <br />in Submission Setup','isHTML'=>1,
			'DBcol'=>'surveyResIntro','rows'=>5,'width'=>900,'validate'=>0,'defText'=>"Thank you for completing our survey."));
			
			print dbFieldSetup(array('title'=>'Survey Results <br />Button Link Title','note'=>'','DBcol'=>'surveyResBtn','width'=>200,'uniqueCheck'=>0,'validate'=>0,'tdVert'=>'middle'));
			
			print dbSelectSetup(array('title'=>'Results Graph','DBcol'=>'surveyResGraph','selectList'=>array('No Graph','Show Before Results Text','Show After Results Text')));
			print dbFieldSetup(array('title'=>'Results Graph Title','note'=>'','DBcol'=>'surveyResGraphTitle','width'=>200,'validate'=>0,'defText'=>'','notePostInput'=>''));
			
			
			print dbTextAreaSetup(array('title'=>'Survey Results <br />Conclusion Message','note'=>'shown after results','isHTML'=>1,
			'DBcol'=>'surveyResConclude','rows'=>7,'width'=>900,'validate'=>0,'defText'=>""));
			
			$route='setup'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_survey_input.php"); 
		
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'Survey Format Setup','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		} //end formBuilderSurveyOpts

		if(accessData('formBuilderPayments')){ //added for BLC 11/21/20
			ob_start();
			print dbCheckBoxSetup(array('title'=>'Configure Form to <br />Collect Payment','DBcol'=>'payments','checked'=>0,'tdVert'=>'middle','onchange'=>'fbAltConfigToggle(\'Payments\');','redTitle'=>1));

         if(accessData('formBuilderPaymentTypeOpt')){print dbSelectSetup(array('title'=>'Payment Type','DBcol'=>'pmtType','selectList'=>array('Purchase','Donation')));} //2-22-23 BFC

         if(accessData('formBuilderPaymentAcctSelect')){print dbSelectSetup(array('title'=>'Payment Account','DBcol'=>'pmtAcct','selectList'=>accessData('formBuilderPaymentAcctSelect')));} //9-3-25 BLC

			print dbFieldSetup(array('title'=>'Payment Due Title','note'=>'','DBcol'=>'pmtDueTitle','width'=>280,'validate'=>0,'defText'=>'','notePostInput'=>''));
			
			print dbTextAreaSetup(array('title'=>'General Payment Note'/*,'note'=>'(optional)'*/,'isHTML'=>1, 'DBcol'=>'generalPmtNote','rows'=>5,'width'=>280,'validate'=>0,'defText'=>"",'notePostInput'=>''));
			
         print dbFieldSetup(array('title'=>'Payment Checkout Title','note'=>'','DBcol'=>'pmtCheckoutTitle','width'=>280,'isInt'=>0,'validate'=>0,'defText'=>''/*,'notePostInput'=>'(if applicable)'*/)); //2-21-23 BFC

			print dbCheckBoxSetup(array('title'=>'Confirmation Text in PDF','note'=>'','DBcol'=>'pmtShowConfMsgInPDF','checked'=>0,'tdVert'=>'middle','notePostInput'=>'Include form submission confirmation text in PDF ouput when payment has been completed')); //1-4-22 HODAG
			
			?><tr><td colspan="2"><div style="margin:10px 0px 7px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">Payment Options</div></td></tr><?php

			print dbCheckBoxSetup(array('title'=>'Allow Offline Payment','DBcol'=>'offlinePmtOpt','checked'=>0,'tdVert'=>'middle'));
			#if(accessData('formBuilderPaymentOptions')){
				print dbFieldSetup(array('title'=>'Offline Payment Title'/*,'note'=>'(optional)'*/,'DBcol'=>'offlinePmtTitle','width'=>280,'validate'=>0,'defText'=>'','notePostInput'=>''));
			#}
			print dbTextAreaSetup(array('title'=>'Offline Payment Note'/*,'note'=>'(optional)'*/,'isHTML'=>1, 'DBcol'=>'offlinePmtNote','rows'=>5,'width'=>280,'validate'=>0,'defText'=>"",'notePostInput'=>''));
			
			print dbFieldSetup(array('title'=>'Payment Total Multiplier','note'=>'','DBcol'=>'pmtMultiplier','width'=>30,'isInt'=>1,'validate'=>0,'defText'=>'','notePostInput'=>'Total calculated cost will be multiplied by this value (whole numbers only)'));

			print dbCheckBoxSetup(array('title'=>'Payment Total Discount','note'=>'','DBcol'=>'pmtDiscount','checked'=>0,'tdVert'=>'middle','notePostInput'=>'Show a total cost percentage discount input field')); //1-4-22 HODAG

         if(accessData('formBuilderPaymentInstallments')){ //9-3-25 BLC
            ?><tr><td colspan="2" style="border-bottom:1px solid #ccc;"></td></tr><?php
            print dbSelectSetup(array('title'=>'Payment Installments','DBcol'=>'pmtInstallments','selectList'=>array('exact'=>'Specific Number of Installments',/*'min'=>'Minimum Amount Per Installment',*/'max'=>'Max Amount Per Installment (before fees)'),
            'selectOneDef'=>1,'selectOneDefTitle'=>'Single Full Payment &bull; No Installments','selectOneDefExact'=>1,'onchange'=>'toggleInstallmentOpts();','tdStyle'=>'padding-top:14px;'));
            ?>
            <script>
               function toggleInstallmentOpts(){
                  pmtOpt=$("#db__pmtInstallments").val(); if(!pmtOpt){pmtOpt='none';}
                  $(".tr_installments").css({display:pmtOpt=='none'?'none':'table-row'});
                  //$("#tr_pmtInstallmentVal").css({display:pmtOpt=='none'?'none':'table-row'});
                  $("#tspan_pmtInstallmentVal").html(pmtOpt=='max'?'Maximum Per Installment:':(pmtOpt=='min'?'Minimum Per Intallment:':'Number of Installments:'));
                  $("#notepost_pmtInstallmentVal").html(pmtOpt=='max'||pmtOpt=='min'?"Each installment will be this amount or "+(pmtOpt=='min'?'greater':'less')+' (before any fees are applied). Total installments auto calculated.':"Total cost will be split into this number of installments");
               }
               $(document).ready(function(){toggleInstallmentOpts();});
            </script>
            <?php
            print dbSelectSetup(array('title'=>'Installment Interval','DBcol'=>'pmtInstallmentInterval','selectList'=>array(/*'year'=>'Annually',*/'month'=>'Monthly','week'=>'Weekly'/*,'day'=>'Daily'*/),'trClass'=>'tr_installments'));
            print dbFieldSetup(array('title'=>'Installment Count','note'=>'','DBcol'=>'pmtInstallmentVal','width'=>40,'isInt'=>1,'validate'=>0,'defText'=>'','notePostInput'=>'Whole numbers only, no dollar sign or period','trClass'=>'tr_installments'));
            if(accessData('formBuilderPaymentInstallmentsFuture')){
               print dbDatePickerSetup(array('title'=>'Installment Start Date','note'=>'If selected, payments <br />begin on/after this date','DBcol'=>'pmtIntallmentStart','validate'=>0,'hideReset'=>0,'showDef'=>0,'trClass'=>'tr_installments'));
            }
            print dbCheckBoxSetup(array('title'=>'Allow Single Full Payment','DBcol'=>'pmtInstallFullOpt','checked'=>0,'tdVert'=>'middle'/*,'redTitle'=>1*/,'notePostInput'=>'User may choose to immediately pay in full rather than use installments','trClass'=>'tr_installments'));
         }

			?><tr><td colspan="2"><div style="margin:10px 0px 7px 0px;padding:4px 10px;background:#ccc;color:#550000;font-size:11px;">Processing Fees</div></td></tr><?php

			print dbFieldSetup(array('title'=>'Processing Percent Fee','note'=>'','DBcol'=>'pmtFeeAmount','width'=>30,'isFloat'=>1,'tdVert'=>'middle','notePostInput'=>'Percent fee charged by payment gateway','suffixHTML'=>' %')); //11-14-23 HHA
         print dbFieldSetup(array('title'=>'Processing Flat Fee','note'=>'','DBcol'=>'pmtFeeFlat','width'=>30,'isFloat'=>1,'tdVert'=>'middle','notePostInput'=>'flat fee charged by payment gateway','suffixHTML'=>' ¢')); //9-25-24 RG
         
			print dbSelectSetup(array('title'=>'Processing Fee Action','DBcol'=>'pmtFeeAction','selectList'=>array('none'=>'Merchant covers fees','ask'=>'Ask user to cover fees','req'=>'Require user to cover fees')));
			
         print dbTextAreaSetup(array('title'=>'Processing Fee Title','note'=>'add <strong>%amt%</strong> to your text <br />to display calculated total','DBcol'=>'pmtFeeTitle','width'=>280,'rows'=>4,'isInt'=>0,'validate'=>0,'defText'=>''/*,'notePostInput'=>'(if applicable)'*/));

			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'Payment Form Setup','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		} //end formBuilderSurveyOpts
		
		ob_start();
		//setup form builder inputs
      if($row['inputsLocked']){
         print dbDisplayOnlySetup(array('title'=>'INPUTS LOCKED', 'DBcol'=>'noinputs4u', 'defText'=>'<strong style="color:#990000;">The inputs on this form are currently locked and not editable.</strong>'));
      }else{
         if(accessData('formBuilderAllowReplicateGroups')){
            print dbTextAreaSetup(array('title'=>'Replicate Button Titles','note'=>'comma separate multiple <br /> replication group titles','isHTML'=>0, 'DBcol'=>'repGroupBtnTitle','rows'=>3,'width'=>800,'validate'=>0,'defText'=>"",'notePostInput'=>''));
         }
         $route='setup'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_input.php"); 
      }
		$HTMLinput=ob_get_clean();
		print dbInputGroupSetup(array('title'=>'Form Builder Inputs','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		 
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
		$ckBoxes=array('approved','alertAlone','recaptcha','iframeSubmit');
      if(!accessData('formBuilderNoReloadButton')){$ckBoxes[]='noReload';}
		if(!$fEmailOnly){
			$ckBoxes=array_merge($ckBoxes,array('saveContent','saveAsDraft','editPostSubmit','deletePostSubmit','tStampUpdate','buttonsAtTop','confirmationEmail','draftConfEmail','contentInEmail','showEmptyInEmail','noAdminEmail','draftAdminEmail','editLinkInEmail'));
			if(accessData('formBuilderEncryptAll')){$ckBoxes[]='encryptAll';}
         if(!accessData('formBuilderHidePDF')){$ckBoxes=array_merge($ckBoxes,array('pdfInline','pdfOnSubmit','noIntroOutput','noEmptyOutput','saveAsPDF','accessLinksInEmail','userInOutputTitle','downloadAllInEmail','radioAsTxtPDF'/*,'pdfAddConfMsg'*/));}
			/*if(!accessData('formBuilderHtmlEmailMsg')){*/$ckBoxes[]='contentInUserEmail';/*}*/
			if(!accessData('formBuilderHidePrint')){$ckBoxes[]='hidePrint';}
         if($fUserAcctOpt || !empty($_SESSION['sitePanels'][$curPanel]['usrAcctNoDef'])){$ckBoxes[]='usrAcctNoDef';} //NFI updated 12-3-24
			if($fUserAcctOpt){$ckBoxes=array_merge($ckBoxes,array('usrAcctNoDispName','usrAcctOneSubmission','usrAcctOneSubAutoOpen'));} //setup for MAS quizzes
			if(accessData('formBuilderAutosave')){
            $notDef=accessData('formBuilderAutosaveNotDefault')?1:0;
            $ckBoxes[]=($notDef?'do':'no').'Autosave';
         }
		}
		if($fUserAcctOpt){$ckBoxes[]='loginReq';}
		if($fUserAcctOpt && accessData('formBuilderSubAccessLoginReq')){$ckBoxes[]='subLoginReq';}
		if($fUserAcctList){$ckBoxes[]='userAcctShow';}
		if($fUserAcctOpt){$ckBoxes[]='userAcctSubShow';}
		if($sectionPagesOpt){$ckBoxes[]='sectionsAsPages';}
		if(@$GLOBALS['type__sslReq']){$ckBoxes[]='sslReq';}
		if($showInThread){$ckBoxes[]='threadShow';}
		if(accessData('formBuilderQuizOpts')){
			$ckBoxes=array_merge($ckBoxes,array('quiz','qFailHilightPDF','qCorrectHilightPDF','qCorrectNotePDF','qHilightUserPDF','qTrackIncorrect'));#,'qFailHilight'
		}
		if((accessData('formBuilderQuizOpts') && accessData('formBuilderQuizVideo'))||accessData('formBuilderVideo')){
			$ckBoxes=array_merge($ckBoxes,array('qVideoViewingReq','qVideoAlwaysReq','qVideo'));
		}
		if($showOverlay){$ckBoxes[]='overlay';}
		if(accessData('formBuilderSurveyOpts')){$ckBoxes=array_merge($ckBoxes,array('survey','surveyResShow','surveyResPDF'));} //added for MAS
		if(accessData('formBuilderPayments')){ //added for BLC 11/21/20 - updated for HODAG 1/4/22
         $ckBoxes=array_merge($ckBoxes,array('payments','offlinePmtOpt','pmtDiscount','pmtShowConfMsgInPDF'));
         if(accessData('formBuilderPaymentInstallments')){$ckBoxes=array_merge($ckBoxes,array('pmtInstallFullOpt'));} //9-22-25 BLC
      } 
		#$ckBoxes=array_merge($ckBoxes,array('separateOptCols'));
		//now process available checkboxes
		dbCheckboxProcess($ckBoxes);

      //9-22-25 NFI
		if(!empty($GLOBALS['db__accessLinksPswd'])){$GLOBALS['db__accessLinksPswd']=encryptData(accessData('encstr'),trim($GLOBALS['db__accessLinksPswd']),1);}
		
		if(accessData('formBuilderSurveyOpts')){ //process survey setup -- added for MAS 4/3/20
			$route='process'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_survey_input.php");
		}
		
		//process form builder inputs
		$route='process'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_form_input.php");	
		
		if(accessData('formBuilderAllowDateRange')){
			//process the date variables
			dbDatePickerProcess(array('DBcol'=>'startDate'/*,'timeCol'=>'time'*/));
			dbDatePickerProcess(array('DBcol'=>'endDate'/*,'timeCol'=>'time'*/));
		}

      if(accessData('formBuilderPaymentInstallments') && accessData('formBuilderPaymentInstallmentsFuture')){
         dbDatePickerProcess(array('DBcol'=>'pmtIntallmentStart'));
      }

      if($orderByDate){dbDatePickerProcess(array('DBcol'=>'date'));} //3-8-24 - WWITM
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}	

      if(accessData('formBuilderNoReloadButton')){$GLOBALS['db__noReload']=1;$GLOBALS['type__noReload']='TINYINT(1)';}
		
		if($GLOBALS['db__custEmWidth']){$GLOBALS['db__custEmWidth']=intval($GLOBALS['db__custEmWidth']);if(!$GLOBALS['db__custEmWidth']){$GLOBALS['db__custEmWidth']='';}}
		
		//encrypt submission email address
		$GLOBALS['db__submitEmail']=encryptData(accessData('encstr'),$GLOBALS['db__submitEmail'],1);
		if(accessData('formBuilderSenderEmail')){$GLOBALS['db__senderEmail']=encryptData(accessData('encstr'),$GLOBALS['db__senderEmail']);}
		if(accessData('formBuilderReplyToEmail')){$GLOBALS['db__replyToEmail']=encryptData(accessData('encstr'),$GLOBALS['db__replyToEmail']);}
		
		//save direct lookup URL
		if(!$GLOBALS['db__urlLocked']||!empty($GLOBALS['previewRecord'])){generateLookupURL();}
		
		//process form access pswd
		if($GLOBALS['db__pswdAccess']){$GLOBALS['db__pswdAccess']=encryptData(accessData('encstr'),$GLOBALS['db__pswdAccess']);}
		
		//process HTML editors
	 	dbHTMLprocess(array('introTxt'));
		if(accessData('formBuilderHtmlConfMsg')){dbHTMLprocess(array('submitOKtxt'));}
		if(accessData('formBuilderHtmlEmailMsg')&&!accessData('formBuilderSharedEmailMsg')){dbHTMLprocess(array('submitOKtxtEm')); $GLOBALS['noStripTags__submitOKtxtEm']=1;}

      if(accessData('formBuilderDraftNotice') && accessData('formBuilderHtmlConfMsg')){dbHTMLprocess(array('draftReminderTxt'));}
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		if(!$fNoImage){$uploadList[]=array('DBcol'=>'myimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);}
		
		//process quiz video upload if allowed and available
		if((accessData('formBuilderQuizOpts') && accessData('formBuilderQuizVideo'))||accessData('formBuilderVideo')){
			$uploadList[]=array('DBcol'=>'myfile_media','allowedExt'=>$_SESSION['mediaDef']['mediaFormats'],'overwriteOK'=>0);
		}
		
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		if((accessData('formBuilderQuizOpts') && accessData('formBuilderQuizVideo'))||accessData('formBuilderVideo')){
			//if there was a previous libfile, and it is different from current, remove all of the image thumbnails for that file
			if($GLOBALS['myfile_media__saved'] && $GLOBALS['myfile_media__saved']!=$GLOBALS['db__myfile_media']){
				$baseNm="/_uploads/_media_images/_source/".removeExt(basename($GLOBALS['myfile_media__saved']),1,0)."-";
				$fGrabs=array_merge($_SESSION['mediaDef']['frameGrabs'],array(0));
				foreach($fGrabs as $fSec){ #error_log('delete: '.$baseNm.$fSec.".jpg");
					removeFiles('fileSearch',$baseNm.$fSec.".jpg",0,1);
				}
				//also remove the media file itself
				@unlink($_SERVER['DOCUMENT_ROOT'].$GLOBALS['myfile_media__saved']);
			}
			
			//save frame selection
			$GLOBALS['db__mediaThumbSelect']=$GLOBALS['myfile_media__mediaThumbSelect'];
			
			$GLOBALS['type__myimg_media']='VARCHAR(150)';
			$GLOBALS['db__myimg_media']=$GLOBALS['db__myfile_media'] && $GLOBALS['db__mediaThumbSelect']!='' && $GLOBALS['db__mediaThumbSelect']!='none'?"/_uploads/_media_images/_source/".removeExt(basename($GLOBALS['db__myfile_media']),1,0)."-".$GLOBALS['db__mediaThumbSelect'].".jpg":"";
		
			//create the play image if needed (only needed for media records)
			$GLOBALS['type__myimg_play']='VARCHAR(150)';
			$GLOBALS['db__myimg_play']=generateAssetImg($GLOBALS['db__myimg_media'],'','','media');
		
		}
		
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}	
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		if($showDispOrder){dispOrderProcess(array('multiLevel'=>@$categorized?1:0));}
		#dispOrderProcess(array('filterString'=>"`clinicID`='".$GLOBALS['db__clinicID']."'"));
		//alert HFA admin that a new form has been added
		/*if(@$GLOBALS['addRecord']){
			$GLOBALS['Subject']="Clinic Module Update - Form added";
			$GLOBALS['Recipient']=$_SESSION["client_data"]['mailTo_admin'];
			$GLOBALS['Sender']='admin@hfahealth.com';
			$GLOBALS['Message'].="A new form has been added.\n\nClinic: ".$_SESSION['userProfile']['clinicName']."\nMade by: ".$_SESSION['userID'];
			$result=sendEmail("generalForm",0);
		}*/
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		if($multiCats){$returnData.=assocProcess(array('category'));} //process multiple category relationships if needed
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return accessData('formBuilderHtmlHeight')?accessData('formBuilderHtmlHeight'):380; break;
	case 'HTMLeditorW': return /*$row['custEmWidth']?$row['custEmWidth']:*/(accessData('formBuilderHtmlWidth')?accessData('formBuilderHtmlWidth'):$editorWidth); break; //if this value is zero, default sidewide width will be used
	#case 'HTMLeditorCSS': return accessData('formBuilderHtmlEmailMsg')?"none":false; break;
	case 'HTMLeditorCSS': return accessData('formBuilderEditorCSS'); break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,|,formatselect"; break;
	case 'HTMLeditorBtns2':return "bullist,numlist,|,outdent,indent,blockquote,hr,|,link,unlink,|,image,|,undo,redo,|,pastetext,removeformat,cleanup,code"; break;
	#case 'HTMLeditorBtns3':return ""; break;
	#case 'HTMLeditorVerifyHTML': return accessData('formBuilderHtmlEmailMsg')?'no':false; break;
	#case 'HTMLeditorRootBlock': return accessData('formBuilderHtmlEmailMsg')?'none':false; break;
	case 'HTMLeditorShowGuides': return false; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

function deleteFormSubmissions($pID){ #error_log('delete form submissions for form ID: '.$pID);
	//find and delete any uploaded files
	if(accessData('formBuilderAllowUpload')){
		$lRes=processDB('query',"SELECT * FROM `_form_data` WHERE `formID`='".$pID."'");
		while($lRow=processDB('assoc',$lRes)){
			$savedData=unserialize($lRow['data'],['allowed_classes'=>false]);
			foreach($savedData as $fbID => $fb){
				if(strpos($fb['tp'],'Upload')!==false && $fb['a'][0]){#error_log('filesearch for: '.$fb['a'][0]);
					removeFiles('fileSearch',$fb['a'][0],$curPanel,1);
				}
			}
		}
	}
	//now delete submission record itself
	$dRes=processDB('query',"DELETE FROM `_form_data` WHERE `formID`='".$pID."'");
	return $dRes?true:false;
}

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess, $orderByDate; //standard globals
	global $fEmailOnly, $fUserAcctOpt, $fUserAcctList, $fUserAcctSubList, $showInThread, $showOverlay, $showOverlaySize, $sectionPagesOpt, $fNoImage; //panel globals
	switch($getData){
	
	case 'update':
		//process location record deletion if requested
		if($pID=strip_tags($_REQUEST['formSubsDelete'])){$GLOBALS['formSubsDeletedMsg']=deleteFormSubmissions($pID)?"Form Submissions Deleted Successfully":"Unable to delete form submissions";}
	break;
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		
		$returnData.='<input type="hidden" name="updateRecords" id="updateRecords" value="0" />';
		$returnData.='<input type="hidden" name="editPanel" id="editPanel" value="'.urlencode($curPanel).'" />';
		$returnData.='<input type="hidden" name="formSubsDelete" id="formSubsDelete" value="" />';
		if(@$GLOBALS['formSubsDeletedMsg']){$returnData.='<div class="panel'.(strpos($GLOBALS['formSubsDeletedMsg'],'Success')!==false?'Success':'Fail').'Msg">'.$GLOBALS['formSubsDeletedMsg'].'</div>';}
		#if(@$GLOBALS['formSubsDeletedMsg']){$returnData.='<br /><span class="bodyBold" style="color:#FF0000;line-height:16px;">* '.$GLOBALS['formSubsDeletedMsg'].' *</span>';}
		
		ob_start(); ?>
		<script type="text/javascript">
			optsOpenID=0;
			function toggleDownloadOpts(fID,dir){//transition:all 0.2s ease 0s;
				if(optsOpenID){$("#saveOpts"+optsOpenID).css('display','none');}
				if(dir==1){
					optsOpenID=fID;
					$("#saveOpts"+optsOpenID).css('display','block');
				}
			}
         function toggleProcessBtn(fID,pDone,noTimeout){
            pDone=pDone==1?1:0;
            noTimeout=noTimeout==1?1:0;
            $("#fbOutput_"+fID).css('display',pDone?'inline':'none');
            $("#fbOutputProcessing_"+fID).css('display',pDone?'none':'inline');
            if(!pDone&&!noTimeout){setTimeout(function(){$("#fbOutput_"+fID).css('display','inline');$("#fbOutputProcessing_"+fID).css('display','none');},2000);}
         }
			function deleteFormSubmissions(fID){
				if(confirm("Are you sure you want to DELETE ALL submissions associated with this form?")){
					$("#formSubsDel"+fID).html('<span style="color:#444;">processing</span>');
					$("#formSubsDelete").val(fID);
					$("#updateRecords").val(1);
					document.tableForm.submit();
				}
			}
			function submissionDataOutput(fID,ttl){
            fExt=$("#fFormat"+fID).val();
            toggleProcessBtn(fID,0,(fExt=='pdfprintadm'?1:0));
            fArgs=($("#fDraft"+fID).length>0 && $("#fDraft"+fID).prop('checked')==true?'&dft=1':'')+
            ($("#fStart"+fID).val()||$("#fEnd"+fID).val()?'&fdts='+$("#fStart"+fID).val()+'|'+$("#fEnd"+fID).val():'')+
            ($("#fAnsType"+fID).length>0?'&fatp='+$("#fAnsType"+fID).val():'')+
            ($("#fSepOptCols"+fID).length>0 && $("#fSepOptCols"+fID).prop('checked')==true?'&fsoc=1':'');
            pUrl='/_panels/admin/_form_output.php?fID='+fID+'&fExt='+fExt+fArgs; //console.log('pUrl: '+pUrl);
            if(fExt=='pdf'||fExt=='pdfprintadm'){
               submissionDocsOutput(fID,fExt,'Res',ttl,fArgs);
            }else if(fExt=='pg'){
               $('#batchOutputForm').attr('action',pUrl).attr('target','_blank').submit();
				}else{
               top.location.href=pUrl;
            }
			}
			function submissionDocsOutput(fID,tp,gp,ttl,args){
				if(tp!='pdf'||confirm("PLEASE NOTE: Creating this PDF file may take a few minutes depending on the number of submissions being processed.")){
					pUrl='/content/pages/forms.php?fID='+fID+'&fPrc='+tp+'&pv=1&fPwd=aSubs'+gp+'&formTitle='+ttl+args;
					if(tp=='pdf'/*||tp=='pdfprintadm'*/){
					   $('#batchOutputForm').attr('action',pUrl).attr('target','_blank').submit(); //4-27-23 TLC HR batchOutputForm was added to panel_setup outside of the panel tableForm
               }else{
                  $('#batchPrintIframe').attr('src',pUrl); //any print type output goes here
               }
				}
			}
         function formOutputSelection(fID){
            curFormat=$("#fFormat"+fID).val();
            $("#fbOutput_"+fID).text((curFormat=='pdfprintadm'?'Print':(curFormat=='pg'?'Display':'Download'))+' Now');
         }
        </script>
        <!--hidden iframe target for batch printing or PDF saving - NOTE that this cannot be invisible or it wont print, so just have it off screen-->
        <div style="position:fixed;top:-400px;height:200px;">
            <iframe id="batchPrintIframe" name="batchPrintIframe" width="120" height="120"></iframe>
         </div>
        <?php 
		/*//function for thumbnail selection for quiz videos ?>
        <script type="text/javascript">
			function updateThumbSelect(rID,fSec){
				$("#"+rID+'imgPrev').load("/_libs/panel_process.php?route=updateMediaThumb&rID="+rID+"&tbl=<?php print $curPanel; ?>&fSec="+fSec);
			}
		</script>
		<?php*/
		$returnData.=ob_get_clean();
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//setup ajax div for monitoring encoding progress/status
		$returnData='<div id="ajaxStatus" style="height:1px;">&nbsp;</div>';
		//show applicable panel subtitle controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('myimg_1'=>$curPanel);
		if($showDispOrder){removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));}
		//DELETE ALL SUBMISSION RECORDS AND ANY UPLOADED FILES ASSOCIATED WITH THE DELETED SUBMISSION RECORDS - UNLESS 'markDeleted' IS SET
		if(!$GLOBALS['markDeleted']){
			global $result; @processDB('seek',$result,0); //reset the internal DB pointer to the first row
			while(@$row=processDB('assoc',$result)){
				deleteFormSubmissions($row['id']);
				//remove all frame thumbnails for quiz video if available
				if($row['myfile_media']){
					$baseNm="/_uploads/_media_images/_source/".removeExt(basename($row['myfile_media']),1,0)."-";
					$fGrabs=array_merge($_SESSION['mediaDef']['frameGrabs'],array(0));
					foreach($fGrabs as $fSec){ #error_log('tbl delete: '.$baseNm.$fSec.".jpg");
						removeFiles('fileSearch',$baseNm.$fSec.".jpg",0,1);
					}
				}
			}
		}
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	case 'deleteXtraMsg':
		return $GLOBALS['markDeleted']?'':'ALL SUBMISSIONS FOR THIS FORM WILL BE DELETED AS WELL';
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'faq_categories','checkCol'=>'id','dispCol'=>'category');
		#if($_SESSION['userProfile']['clinicID']=='MASTER'){
		#	$returnData[]=array('title'=>'Clinic','type'=>'dbSelect','column'=>'clinicID','checkDB'=>'hfahealth_cms_db','checkTable'=>'hfa_clinics','checkCol'=>'clinicID','dispCol'=>'clinicName');
		#}
		#$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id');
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id','exact'=>1,'csv'=>1); //csv allows multiple IDs in a single search 
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		
		#if(@$categorized||$multiCats){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>$multiCats?1:0);}
		if(@$categorized||$multiCats){
			$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title',
			'assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'','orderCol'=>'dispOrder+0');
		}

		if(accessData('formBuilderQuizOpts')){
			$returnData[]=array('title'=>'Quiz Form','type'=>'dbSelect','column'=>'quiz','boolean'=>1);
		}
		if(accessData('formBuilderSurveyOpts')){ 
			$returnData[]=array('title'=>'Survey Form','type'=>'dbSelect','column'=>'survey','boolean'=>1);
		}

		$returnData[]=array('title'=>'Recipient','type'=>'dbSelect','column'=>'submitEmail','encryptKey'=>accessData('encstr'));
		if(!$fEmailOnly){
			$returnData[]=array('title'=>'Email Form Data','type'=>'dbSelect','column'=>'contentInEmail','boolean'=>1);
			$returnData[]=array('title'=>'Save Form Data','type'=>'dbSelect','column'=>'saveContent','boolean'=>1);
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		if($fUserAcctOpt){$returnData[]=array('title'=>'User Acct Req','type'=>'dbSelect','column'=>'loginReq','boolean'=>1);}
		if($fUserAcctList){$returnData[]=array('title'=>'User Acct Form Show','type'=>'dbSelect','column'=>'userAcctShow','boolean'=>1);}
		if($fUserAcctOpt){$returnData[]=array('title'=>'User Acct Submissions','type'=>'dbSelect','column'=>'userAcctSubShow','boolean'=>1);}
		
		if(accessData('structure','sslPages') && @$_SESSION['masterPrefs']['sitewideSSL']!='yes'){
			$returnData[]=array('title'=>'SSL Required','type'=>'dbSelect','column'=>'sslReq','boolean'=>1);
		}
		if($showInThread){
			$returnData[]=array('title'=>'Show in Thread','type'=>'dbSelect','column'=>'threadShow','boolean'=>1);
		}
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		if($GLOBALS['markDeleted']){$filterString.=(@$filterString?" AND ":" WHERE ")."`deleted`!='1' ";}
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		#$returnData="clinicID,approved,dispOrder";
		if($customProcess){$returnData=customRecordsDisplay($getData);}
      if(!$returnData){$returnData=$showDispOrder?"dispOrder":($orderByDate?"date":"id");}
	break;
	
	
	case 'defSortDir':
		if($customProcess){$returnData=customRecordsDisplay($getData);}
      if(!$returnData){$returnData=$showDispOrder?"ASC":"DESC";}
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if(accessData('formBuilderShowRecID')){$headerList['ID']='id';}
		if($customProcess){if($customList=customRecordsDisplay('header_first')){$headerList=$customList;}}
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
      if($orderByDate){$headerList['Date']='date';} //3-8-24 - WWITM
		if(@$categorized||$multiCats){$headerList[$_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']?nl2br($_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']):($multiCats?'Categories':'Category')]=0;}
		$headerList=array_merge($headerList,array('Title'=>0,'Submission<br />Alerts'=>0));
		
		if((accessData('formBuilderQuizOpts') && accessData('formBuilderQuizVideo'))||accessData('formBuilderVideo')){
			$headerList=array_merge($headerList,array((accessData('formBuilderVideo')?'Form':'Quiz').'<br />Video'=>0));
		}
		
		if(!$fEmailOnly){
			$headerList=array_merge($headerList,array('Email<br />Data'=>'contentInEmail','Save<br />Data'=>'saveContent','Submissions'=>0/*,'Group<br />Email'=>0/*,'Form<br />Inputs'=>0*/));
			#if(accessData('formBuilderHtmlEmailMsg')){$headerList['html Msg<br />Preview']=0;}
			if(!$_SESSION['sitePanels'][$curPanel]['noGroupEmail']){$headerList['Group<br />Email']=0;}
		}
		if(!accessData('formBuilderHidePDF')){$headerList['Save<br />PDF']=0;}
		if($_SESSION['masterPrefs']['leadMailboxActive']){$headerList['LM<br />URL']=0;}
		$headerList['Direct<br />URL']=0;
      if(accessData('formBuilderGenerateQR')){$headerList['QR<br />Code']=0;}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		#if(!$_SESSION['sitePanels'][$curPanel]['hidePreview']){$headerList['Preview']=0;}
		$headerList=array_merge($headerList,array('Access<br />Pswd'=>'pswdAccess'));
		#if(accessData('structure','loginPages')){$headerList['Acct<br />Req']='loginReq';}
		if($fUserAcctOpt){
			#$headerList=array_merge($headerList,array('Acct<br />Req'=>'loginReq','Acct<br />Disp'=>'userAcctShow','1 Per<br />Acct'=>'usrAcctOneSubmission'));}
			$headerList['Acct<br />Req']='loginReq';
			if($fUserAcctList){$headerList['Acct<br />Disp']='userAcctShow';}
			if($fUserAcctSubList){$headerList['Acct<br />Subs']='userAcctSubShow';}
			$headerList['1 Per<br />Acct']='usrAcctOneSubmission';
		}
		if(accessData('structure','sslPages') && @$_SESSION['masterPrefs']['sitewideSSL']!='yes'){$headerList['SSL<br />Req']='sslReq';}
		
		if($showOverlay){$headerList['Show in<br />Overlay']='overlay';}
		
		if($showInThread){$headerList['Library<br />Display']='threadShow';}
		
		$headerList['Published']='approved';
		#if($_SESSION['userProfile']['clinicID']=='MASTER'){$headerList['Clinic']=0;}
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if(accessData('formBuilderShowRecID')){$returnData.=cellDisplay(array('data'=>$row["id"]));}
		if($customProcess){$returnData.=customRecordsDisplay('content_first');}
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
      if($orderByDate){$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'','nobr'=>1,'showNone'=>1,'userGray'=>1));} //3-8-24 - WWITM
		#if(@$categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"],'useGray'=>$_SESSION['sitePanels'][$curPanel]['catNoneUseGray']));}
		if(@$categorized||$multiCats){
			$returnData.=categoryDisplay(array('data'=>$row['category'],'useGray'=>$_SESSION['sitePanels'][$curPanel]['catNoneUseGray'],'collapsableMenu'=>$multiCats&&!$_SESSION['sitePanels'][$curPanel]['multicatTableShow']?1:0));
		}
		
		$titleContent=$row["title"];
		if(accessData('formBuilderAllowDateRange')){
			if($row["startDate"]||$row["endDate"]){$titleContent.='<div style="border-top:1px solid #ccc;margin-top:3px;">';}
			if($row["startDate"]){$titleContent.='<div style="padding-top:3px;color:#4a4a4a;">Start: '.date("n/j/y",$row["startDate"]).'</div>';}
			if($row["endDate"]){$titleContent.='<div style="padding-top:3px;color:#4a4a4a;">End: '.date("n/j/y",$row["endDate"]).'</div>';}
			if($row["startDate"]||$row["endDate"]){$titleContent.='</div>';}
		}
		if($row["quiz"]){$titleContent.='<div style="border-top:1px dashed #ccc;margin-top:3px;padding-top:3px;color:#008800;">Quiz Form</div>';}
		if($row["quiz"] && $row['qTrackIncorrect']){$titleContent.='<div style="color:#9d610c;">Track Incorrect</div>';}
      
		
		if($row["encryptAll"]){$titleContent.='<div style="border-top:1px dashed #ccc;margin-top:3px;padding-top:3px;color:#990000;">Encrypt Submissions</div>';}
		
		if($row["subLoginReq"]){$titleContent.='<div style="border-top:1px dashed #ccc;margin-top:3px;padding-top:3px;color:#990000;">Submission Login Req</div>';}
		
		$returnData.=cellDisplay(array('data'=>'<div style="width:130px;">'.$titleContent.'</div>'));
		
      $emCollapse=!$row['noAdminEmail']&&$_SESSION['sitePanels'][$curPanel]['recipientsCollapse']?1:0;
		if($row['noAdminEmail']){$emData='<span style="color:#666;font-style:italic;">no submission alert</span>';}
      else{
         $emData=$row["submitEmail"]?str_replace(',','<br />',trim(decryptData(accessData('encstr'),$row["submitEmail"]))):decryptData(accessData('encstr'),$_SESSION["masterPrefs"]['adminEmail']);
      }
		$returnData.=cellDisplay(array('data'=>$emData,'align'=>!$emData||$emCollapse?'center':'left','collapsableMenu'=>$emCollapse,'showNone'=>1,'useGray'=>1));
		
		
		if((accessData('formBuilderQuizOpts') && accessData('formBuilderQuizVideo'))||accessData('formBuilderVideo')){
			//COMP TRACKING VARIABLES
			//reset variables for use below
			$trackProg=0; $srcExt=@$row["myfile_media"]?strtolower(removeExt($row["myfile_media"],0,1)):"";
			//if all of the following criteria are met, then the current file is in process of being compressed, so indicate that we need to track that progress
			if(@$row["myfile_media"] && @$_SESSION['mediaComps'] && array_key_exists($row["myfile_media"],$_SESSION['mediaComps'])){
				#error_log('current file may be compressing');
				//so far it appears that this media item is still being compressed, so get the current completion state and see if it is less than 100
				$encodeProg=checkCompProg($row["myfile_media"],$_SESSION['mediaComps'][$row["myfile_media"]]['compData'],$_SESSION['mediaComps'][$row["myfile_media"]]['srcDuration']);
				//if $encodeProg<100 then continue to track the progress
				if($encodeProg<100){$trackProg=1;}
			}
			$returnData.='<td align="center" id="mediaStatus_'.$row['id'].'" style="white-space:nowrap;padding-right:7px;'.($trackProg==1?'background-color:#ff3c3c':/*'background-color:#e5e9eb'*/'').'">';
			if($trackProg==1){
				//if currently tracking encoding process for this record, show encoding progress and setup javascript to monitor progress
				$returnData.='<div style="position:relative;top:3px;"><nobr><img src="/_images/shared/icon_encoding.png" align="texttop" style="position:relative;top:-3px;margin-right:1px;" />
				<span class="bodySmallBold"><strong>Encoding</strong></span></nobr></div>
				<div align="center">
					<div style="width:80px;text-align:center;position:relative;"><div id="uploadProgBar_'.$row['id'].'"></div></div>
					<div class="bodySmallPlain" style="margin-top:3px;" align="center"><span id="uploadProgBar_'.$row['id'].'-label">0%</span> Complete</div>
				</div>
				<script type="text/javascript">
					$(document).ready(function(){$("#uploadProgBar_'.$row['id'].'").progressCtrl('.$encodeProg.',{skin:\'/_js/jquery/jq-progressctrl/images/pbskin1.png\',width:80});});
					compUpdate_'.$row['id'].'=setInterval(function(){$.get("/_libs/progress_check.php?ck=comp&compFile='.urlencode($row["myfile_media"]).'&compData='.
					urlencode($_SESSION['mediaComps'][$row["myfile_media"]]['compData']).'&srcDuration='.$_SESSION['mediaComps'][$row["myfile_media"]]['srcDuration'].'&id='.$row['id'].'",function(data){updateCompProgBar(data);});},2000);
				</script>';
			}else{
				//if we're not tracking progress, assume the file is ready to view and show the link to it here
				if($row['qVideo'] && $srcExt && strpos($_SESSION['mediaDef']['vPlayFormats'],$srcExt)!==false){
					if($row['myimg_play']){
						$fIcon='<img src="'.$row['myimg_play'].'" align="absbottom" style="width:90px;height:auto;" />';
					}else{
						$fIcon='<img src="/_images/shared/icon_video.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Video</span>';
					}
					$returnData.='<a style="text-decoration:none;" href="'.prepActionLink($row['id'],'media|'.$row['id'].'|'.$curPanel,'hrefWin').'" class="bodySmallHot">'.$fIcon.'</a>';
				}else{
					$returnData.='<div align="center" class="bodySmallLiteGray">n/a</div>';
				}
			}
			$returnData.='</td>';
		}
		
		if(!$fEmailOnly){
			$returnData.=booleanToggleDisplay(array('DBcol'=>'contentInEmail','bkgd'=>0,'reverse'=>0));
			#$returnData.=booleanToggleDisplay(array('DBcol'=>'saveContent','bkgd'=>1,'reverse'=>0));
			$returnData.=booleanDisplay($row['saveContent']);
			
			//show download link if any data has been submitted for this form - SKIP if alternate database table is used
         $fRowLink="";
         if(!empty($row['altDB'])){
            $fRowLink='<span class="bodySmallBlue" style="font-style:italic;">Alternate<br />Database<!--<br />Assigned--></span>';
         }else{
            if($row['submitMax']){$fRowLink.='<div style="padding-bottom:3px;color:#4a4a4a;">- '.$row['submitMax'].' Maximum -</div>';}
            
            $altFormDataDbOpen=accessData('altTableDbCheck','connect','_form_data'); //connect to alternate DB for the forms thread if needed

            $hasOptsAsCols=strpos($row['formInputs'],'"optsAsCols";i:1;')!==false?1:0;
            
            $fRows=processDB('queryRowCt',"SELECT `id` FROM `_form_data` WHERE `formID`='".$row['id']."' AND `draft`!=1");
            if($fRows){
               $rLink='/_libs/panel_setup.php?accessArea=adminPanels&newPanel=_form_data&curPage=1&newFilters=1&filter__formID='.$row['id'].'&updateTopNav=1';#&filterShowRows=1000
               $fRowLink.='<div class="bodySmallDarkGreen" style="font-weight:bold;padding-botttom:2px;">'.$fRows.'&nbsp;Submissions</div>';

               if(!$_SESSION['sitePanels'][$curPanel]['noSpreadsheets']||$_SESSION['sitePanels'][$curPanel]['allowPanelPrint']||$_SESSION['sitePanels'][$curPanel]['allowPanelSubsPDF']){
                  $fRowLink.='<div class="barBlue" style="border:1px solid #bbb;padding:4px 6px;margin-top:5px;text-align:left;">'.

                     ($_SESSION['sitePanels'][$curPanel]['noSpreadsheets']?"":
                     '<div id="saveOpts'.$row['id'].'" style="position:absolute;z-index:1000;margin:-5px 0px 0px -5px;padding-bottom:20px;display:none;"><div 
                        style="background:#fff;border:1px solid #ccc;padding:8px 9px;white-space:nowrap;text-align:center;border-radius:3px;box-shadow:3px 3px 3px rgba(0, 0, 0, 0.4);">
                        <img src="/_images/shared/icon_removeLg_norm.png" style="position:absolute;left:8px;top:9px;cursor:pointer;" id="fmsaveclose_'.$row['id'].'" onclick="toggleDownloadOpts('.$row['id'].',0);"
                        onMouseOver="top.imageSwap(\'enter\',\'fmsaveclose_'.$row['id'].'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'fmsaveclose_'.$row['id'].'\',\'navBottom\')" />
                        <div style="border-bottom:1px dashed #ccc;padding-bottom:8px;padding-left:2px;"><strong>Output Options</strong></div>
                        <div style="font-style:italic;color:#555;padding-top:7px;">submission dates optional</div>
                        <div style="text-align:right;padding-top:8px;">start date: <input type="text" style="width:70px;" placeholder="mm/dd/yyyy" id="fStart'.$row['id'].'" /></div>
                        <div style="text-align:right;padding-top:7px;">end date: <input type="text" style="width:70px;" placeholder="mm/dd/yyyy" id="fEnd'.$row['id'].'" /></div>
                        <div style="text-align:right;padding-top:7px;">output format: 
                           <select id="fFormat'.$row['id'].'" onchange="formOutputSelection('.$row['id'].');">'.
                           #(!$row['survey']&&$_SESSION['sitePanels'][$curPanel]['defPageOutput']?'<option value="pg">Page</option>':'').
                           '<option value="pg">Page</option>'.
                           '<option value="xls">XLS</option><option value="csv">CSV</option>'.
                           (!$row['survey']&&$_SESSION['sitePanels'][$curPanel]['allowPanelOutputPDF']?'<option value="pdf">PDF</option>':''). //4-27-23 TLC HR added combined PDF file output option
                           #($row['survey']||!$_SESSION['sitePanels'][$curPanel]['defPageOutput']?'<option value="pg">Page</option>':'').
                           (!$row['survey']&&$_SESSION['sitePanels'][$curPanel]['allowPanelOutputPrint']?'<option value="pdfprintadm">Print</option>':''). //4-27-23 TLC HR added combined Print (with PDF output type content setup) output option
                           '</select>
                        </div>'.
                        (!$row['survey']&&$hasOptsAsCols?'<div style="text-align:right;padding:7px 0 '.(!$row['saveAsDraft']?'7px':'0').' 0;"><input type="checkbox" id="fSepOptCols'.$row['id'].'" style="float:right;line-height:1em;" checked /><label 
                        for="fSepOptCols'.$row['id'].'" style="display:inline-block;float:right;margin-right:5px;">display selected&nbsp;<br />items as columns:</label> <div style="clear:both;"></div></div>':'').
                        ($row['survey']?'<div style="text-align:right;padding:7px 0 '.(!$row['saveAsDraft']?'7px':'0').' 0;">show: <select id="fAnsType'.$row['id'].'"><option value="txt">Answer Text</option><option value="val">Score Values</option></select></div>':'').
                        ($row['saveAsDraft']?'<div style="text-align:right;padding:7px 0 5px 0;">include saved drafts: <input type="checkbox" id="fDraft'.$row['id'].'" /></div>':'').'
                        <div style="border-top:1px dashed #ccc;padding:13px 6px 5px 6px;">
                           <a id="fbOutput_'.$row['id'].'" href="javascript:void(0);" onclick="submissionDataOutput('.$row['id'].',\''.urlencode(str_replace('"','',$row['title'])).'\');" class="cssBtn">'.
                           'Display Now</a>'.
                           #(!$row['survey']&&$_SESSION['sitePanels'][$curPanel]['defPageOutput']?'Display':'Download').' Now</a>'.
                           '<span id="fbOutputProcessing_'.$row['id'].'" class="cssBtn cssBtnLoading" style="display:none;">Processing</span>
                        </div>
                     </div></div>
                     
                     <div style="position:relative;text-align:center;"><a href="javascript:void(0);" onclick="toggleDownloadOpts('.$row['id'].',1);" style="text-decoration:none;" class="bodySmallHot">'.
                     #'<img src="/_images/shared/btnDownload_norm.png" width="16" height="16" align="absmiddle" style="margin-right:4px;position:relative;left:-1px;" /><span style="position:relative;top:1px;">'.
                     #(!$row['survey']&&$_SESSION['sitePanels'][$curPanel]['allowPanelOutputPrint']?'save/print':'download').'</span></a></div>').
                     '<span style="position:relative;top:1px;">View All</span></a></div>').
                     
                     (!$_SESSION['sitePanels'][$curPanel]['allowPanelPrint']?'':'<div style="padding-top:10px;"><a class="bodySmallHot" style="text-decoration:none;"
                     href="javascript:void(0);" onclick="submissionDocsOutput('.$row['id'].',\'print\',\'New\',\''.urlencode(str_replace('"','',$row['title'])).'\');"><img 
                     src="/_images/shared/icon_printer3.gif" style="margin-right:4px;" align="absmiddle" />new</a><a class="bodySmallHot" style="margin-left:10px;text-decoration:none;"
                     href="javascript:void(0);" onclick="submissionDocsOutput('.$row['id'].',\'print\',\'All\',\''.urlencode(str_replace('"','',$row['title'])).'\');"><img 
                     src="/_images/shared/icon_printer3.gif" style="margin-right:4px;" align="absmiddle" />all</a></div>').

                     (!$_SESSION['sitePanels'][$curPanel]['allowPanelSubsPDF']?'':'<div style="padding-top:10px;"><a class="bodySmallHot" style="text-decoration:none;"
                     href="javascript:void(0);" onclick="submissionDocsOutput('.$row['id'].',\'pdf\',\'New\',\''.urlencode(str_replace('"','',$row['title'])).'\');"><img 
                     src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" style="margin-right:4px;width:16px;height:auto;" align="absmiddle" />new</a><a class="bodySmallHot" style="margin-left:10px;text-decoration:none"
                     href="javascript:void(0);" onclick="submissionDocsOutput('.$row['id'].',\'pdf\',\'All\',\''.urlencode(str_replace('"','',$row['title'])).'\');"><img 
                     src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" style="margin-right:4px;width:16px;height:auto;" align="absmiddle" />all</a></div>').
                  
                  '</div>';
               }
               if(!empty($_SESSION['sitePanels']['_form_data'])){$fRowLink.='<div style="padding:11px 0px 3px 0px;"><a class="cssBtn" href="'.$rLink.'">individuals &#x203a;</a></div>';}
               if(accessData('formBuilderDeleteAll')){
                  $fRowLink.='<div id="formSubsDel'.$row['id'].'" style="padding:11px 0px 3px 0px;"><a href="javascript:deleteFormSubmissions('.$row['id'].');" class="cssBtn"><img 
                  id="iconRemove_all" name="iconRemove_all" src="/_images/shared/icon_remove_norm.gif" border="0" alt="" style="margin-right:5px;position:relative;top:1px;" />Delete All</a></div>';
               }
               
               $fRowLink.='</div>';
            }
         }
			$returnData.=cellDisplay(array('data'=>$fRowLink,'nobr'=>1,'showNone'=>1,'useGray'=>1));
		
			if($altFormDataDbOpen){
				if(!accessData('altTableDbCheck','connect','_form_setup')){connectDB();}
			}
		
			//send email - show email form link IF there is an email address input in this current form
			if(!$_SESSION['sitePanels'][$curPanel]['noGroupEmail']){
				$emLink='<span class="bodySmallLiteGray">n/a</span>';
				if($fRows>0 && (strpos($row['formInputs'],'s:4:"type";s:13:"Email Address"')!==false || strpos($row['formInputs'],'s:4:"type";s:19:"Email &amp; Confirm"')!==false)){
					$lnk="javascript:top.goURL('/_panels/admin/_form_contact.php?p=em&fID=".$row['id']."','subPop',600,420,1,0);";
					$emLink='<a href="'.$lnk.'"><img src="/_images/shared/icon_email_norm.png" id="emailBtn_'.$row['id'].'" class="handCursor" 
					onmouseover="imageSwap(\'enter\',\'emailBtn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'emailBtn_'.$row['id'].'\');" /></a>';
				}
				//javascript:openDateDetails('email',16,45,'confirmed');
				$returnData.=cellDisplay(array('data'=>$emLink,'isLink'=>0,'collapsableMenu'=>0));
			}
			
		}
		
		//make PDF 
		if(!accessData('formBuilderHidePDF')){
			#$pdfLink='<a href="/content/pages/forms.php?fID='.$row['id'].'&fPrc=pdf&pv=1&ftl='.urlencode(str_replace('"','',$row['title'])).'" style="text-decoration:none;" target="_self"><img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" /></a>';
			$pdfLink='<a href="/frmpdf?'.urlencode(base64_encode($row['id'].'|||'.str_replace('"','',$row['title']).'||1||1')).'" style="text-decoration:none;" target="_top"><img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" /></a>';
			if($row['quiz']){
				$pdfLink.='<div style="padding-top:4px;margin-top:5px;border-top:1px solid #ccc;"><a href="/frmpdf?'.urlencode(base64_encode($row['id'].'|||'.str_replace('"','',$row['title']).'|1|1||1')).
				'" class="bodySmallHot" style="text-decoration:none;font-weight:normal;" target="_top">Answer Key</a></div>';
			}
			$returnData.=cellDisplay(array('data'=>$pdfLink,'isLink'=>0,'collapsableMenu'=>0));
		}
		
		//LeadMailbox URL
		if($_SESSION['masterPrefs']['leadMailboxActive']){$returnData.=cellDisplay(array('data'=>$row['leadMailboxURL'],'isLink'=>1,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
		
		//SETUP DIRECT ACCESS - include payment bypass link for forms requesting payment processing
		if($row['payments']&&$row['pmtPswd']){
			$noPaySfx=urlencode(base64_encode($row['pmtPswd']));
			$fLink=recordLinkDisplay(1,0,'returnLinkOnly',0,'',1);
			$ret='<a href="'.$fLink.'" target="_blank">'.$fLink.'</a><div style="padding:5px 5px 6px 5px;margin-top:8px;background:#f4f3f3;">Payment Bypass Link:<br /><a href="'.
			$fLink.'?'.$noPaySfx.'" style="font-weight:normal;" target="_blank">'.$fLink.'?'.$noPaySfx.'</a></div>';
			$returnData.=cellDisplay(array('data'=>$ret,'collapsableMenu'=>1,'isLink'=>0));
		}else{
			$returnData.=recordLinkDisplay(1);
		}

      if(accessData('formBuilderGenerateQR')){
			$returnData.=cellDisplay(array('data'=>'<a href="/_panels/admin/_form_setup.php?qrgen='.$row['id'].'" target="_blank" class="bodySmallHot">Show</a>','isLink'=>0,'collapsableMenu'=>0));
      }

		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		//SETUP PREVIEW LINKS
		#$returnData.=recordLinkDisplay(1,/*$_SESSION['sitePanels'][$curPanel]['hidePreview']?0:1*/0);
			
		#$urlLink=prepActionLink($row['id'],'form|'.$row['id'].'|'.$curPanel,"hrefAbs");
		#$returnData.=cellDisplay(array('data'=>$urlLink,'isLink'=>1,'collapsableMenu'=>1));
		
		//preview URL
		#$urlLink=prepActionLink($row['id'],'form|'.$row['id'].'|'.$curPanel,"hrefAbsPrev");
		#$lnkData='<a href="'.$urlLink.'" target="_blank"><img src="/_images/shared/icon_preview_norm.png" id="previewBtn_'.$row['id'].'" class="handCursor" 
		#onmouseover="imageSwap(\'enter\',\'previewBtn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'previewBtn_'.$row['id'].'\');" /></a>';
		#$returnData.=cellDisplay(array('data'=>$lnkData));
		
		#$returnData.=cellDisplay(array('data'=>count(unserialize($row["formInputs"],['allowed_classes'=>false])),'showNone'=>1));
		//$returnData.=hasContentDisplay($row["pswdAccess"]);
		$returnData.=cellDisplay(array('data'=>decryptData(accessData('encstr'),$row["pswdAccess"]),'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBlue'));
		
		#if(accessData('structure','loginPages')){$returnData.=booleanToggleDisplay(array('DBcol'=>'loginReq','bkgd'=>1,'reverse'=>1,'alt'=>'Acct Req'));}
		if($fUserAcctOpt){
			$returnData.=booleanToggleDisplay(array('DBcol'=>'loginReq','bkgd'=>1,'reverse'=>0,'alt'=>'Acct Req'));
			if($fUserAcctList){$returnData.=booleanToggleDisplay(array('DBcol'=>'userAcctShow','bkgd'=>1,'reverse'=>0));}
			if($fUserAcctSubList){$returnData.=booleanToggleDisplay(array('DBcol'=>'userAcctSubShow','bkgd'=>1,'reverse'=>0));}
			$returnData.=booleanToggleDisplay(array('DBcol'=>'usrAcctOneSubmission','bkgd'=>1,'reverse'=>0));
		}
		if(accessData('structure','sslPages') && @$_SESSION['masterPrefs']['sitewideSSL']!='yes'){$returnData.=booleanToggleDisplay(array('DBcol'=>'sslReq','bkgd'=>1,'reverse'=>0,'alt'=>'SSL Req'));}
		
		if($showOverlay){$returnData.=booleanToggleDisplay(array('DBcol'=>'overlay','bkgd'=>1,'reverse'=>1,'alt'=>'Show in Overlay'));}
		
		if($showInThread){$returnData.=booleanToggleDisplay(array('DBcol'=>'threadShow','bkgd'=>1,'reverse'=>0));}
		
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
	
	break;
	
	case 'noDelete':
		return $row['rmLocked']||@$_SESSION['userProfile']['noRemove']==1?1:0;
	break;
	
	case 'noEdit':
		return $row['editLocked']||@$_SESSION['userProfile']['noEdit']==1?1:0;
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








