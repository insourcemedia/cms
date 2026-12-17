<?php ### ON-PAGE FORM TEMPLATE ### calling page will provide $formContent, $formJS, $formFail, $formSucess values for use in standard form setup & processing code below
#error_log('_forms.php');
//reset form alert message
if(!$alert){$alert="";}
//assign a form_tupe value - use the page name as default
$reqVars['form_type']=$reqVars['form_type']?$reqVars['form_type']:($formType?$formType:$page);

$pSend=$_POST['pSend']??'';

## PROCESS FORM if requested and an alert was NOT already thrown earlier (could happen if the calling script has some processing of its own - a file upload or DB update for example)
if(!empty($pSend) && strpos('sub ajx ifm',$pSend)===false){print '<p>Submission error - please reload the form and try again.</p>'; exit;} //if pSend was received but does not have a legit value, exit the script - should always arrive as POST value

if(!empty($pSend) && strpos('sub ajx ifm',$pSend)!==false){
   //set variable to indicate if this is an ajax or iframe based update
   $isAjax=$reqVars['pSend']=='ajx'?1:0;
   $isIframe=$reqVars['pSend']=='ifm'?1:0; 
   //setup special case arrays for db and email content if they are not already created
   if(!is_array($ignoreEmail)){$ignoreEmail=array();} if($updateDB && !is_array($ignoreDB)){$ignoreDB=array();} $updateID=0; $completeOK=0;

   //double check recaptcha if in use - checking the form HTML content for the "captcha" keyword, so NOT relying on anything sent back from the client during submission to trigger this additional check
   if(stripos($formContent,'captcha')!==false){
      $recapRt='post'; require_once($_SERVER['DOCUMENT_ROOT']."/_libs/recaptcha_verify.php");
      if($recapError){$alert=$recapError;} //if the extra testing failed, alert user and exit submission process
   }

   //check to see if any custom pre form processing is required - if any alert value is returned, show that alert and abort the rest of the processing
   if(!$alert && function_exists('formSubmitPreProcess')){$alert=formSubmitPreProcess();}

   //if this is a database update form, and the update must match an existing record - check for that record first, and return an alert if a match cannot be found
   if(!$alert && $updateDB && @is_array($updateMatch)){
      //create check query string
      $ckStr="";
      foreach($updateMatch as $k=>$v){$ckStr.=($ckStr?' OR ':' WHERE ')."`".$k."`='".(strpos($v,'eAdd')===0?encryptData(accessData('encstr'),strtolower(trim($reqVars[$v])),1):$reqVars[$v])."'";}
      $cRes=processDB('query',"SELECT `id` FROM `".$updateDB."`".$ckStr." LIMIT 1");
      if(processDB('rowCt',$cRes)==0){
         //if no match is found, throw an alert
         $alert=$updateMatchFailMsg?$updateMatchFailMsg:"Sorry, no match could be found in the database.  Please try again.";
      }else{
         //if the record match is found, capture the row ID for use below 
         $cRow=processDB('assoc',$cRes);
         $updateID=$cRow['id'];
      }
   }

   if(!$alert){
      #populate subject, sender and recipient variables with custom values if needed
      $GLOBALS['Subject']=convertFromHTML($formSubject?$formSubject:($_SERVER['HTTP_HOST']." : ".($GLOBALS['pgTitle']?$GLOBALS['pgTitle']:$reqVars['form_type'])." form submission"));
      $GLOBALS['Sender']=$formSender?$formSender:clientData("mailFrom_def"); //the default admin email address will be used as the sending address if nothing form specific was specified
      $GLOBALS['NoSenderName']=$formNoSenderName?1:0;
      $GLOBALS['SenderName']=$formSenderName?$formSenderName:($reqVars['name']?$reqVars['name']:'');
      #$GLOBALS['ReplyTo']=$formSender?$formSender:($reqVars['email']?$reqVars['email']:($reqVars['eAdd']?$reqVars['eAdd']:clientData("mailFrom_def")));
      $GLOBALS['ReplyTo']=$reqVars['email']?$reqVars['email']:($reqVars['eAdd']?$reqVars['eAdd']:($formSender?$formSender:clientData("mailFrom_def")));
      $GLOBALS['Recipient']=$formRecipient?$formRecipient:($reqVars['recipient']?$reqVars['recipient']:'');
      //build the message from receieved values - NOTE that these values will already have been cleaned by the enclosing script, so checkSlashes is NOT needed here
      $GLOBALS['Message']=""; $GLOBALS['attachments']="";
      foreach($reqVars as $key => $val){
         if(/*!array_key_exists($key,$reqVars['getArray']) &&*/ $key!='PHPSESSID' && $key!='pSend' && $key!='olpg' && $key!='https' && strtolower($key)!='ga' && strtolower($key)!='_ga' 
         && strlen($key)>1 && strpos($key,'__')!==0 && strpos($key,'utm')===false && strpos($key,'bsau')===false && $key!='s_fid' && $key!='s_pers' && $key!='_gat'
         && strpos($key,'submit')===false && strpos($key,'recaptcha')===false && strpos($key,'myfile_')===false && strpos($key,'libfile_')===false 
         && strpos($key,'form_type')===false && strpos($key,'form_ckst')===false && strpos($key,'form_hash')===false 
         && strpos($key,'getString')===false && strpos($key,'getArray')===false && $key!='id' && strpos($key,'ignore')===false && !$reqVars[$key.'_ignore']){
            #$val=checkSlashes($val,0,0,0,0,1);
            if(!in_array(trim($key),$ignoreEmail)/* && (!@$dbVars || in_array($key,$dbVars)*/){
               if(!empty($val) && is_array($val)){ //1-6-24 unpack array values if var is an array
                  $valArr=$val;$val="";foreach($valArr as $v){$val.="\n- ".$v;}
               }
               $GLOBALS['Message'].=$val?ucwords(str_replace("_"," ",(strpos($key,'eAdd')===0?str_replace('eAdd','Email',$key):$key))).": ".($key=='date'?date("n/j/y g:ia",$val):$val)."\n\n":"";
            }
            //add this data is to be placed in the database as well, prep the value here IF we're not explicitly told to ignore the data for this variable OR if an explicit DB variables list was provided
            if($updateDB && !in_array($key,$ignoreDB) && (!@$dbVars || in_array($key,$dbVars))){
               //if an alternate database field title is requested for this value, set that up here
               if($dbAltColNames[$key]){$key=$dbAltColNames[$key];} $colNames.=($colNames?",":"")."`".$key."`";
               //if the $ke==actionContent, prepare the value for HTML display, if $key==eAdd, encrypt the email address
               $qString.=($qString?",":"").($updateID?("`".$key."`="):"")."'".escapeString(strpos($key,'eAdd')===0?encryptData(accessData('encstr'),strtolower(trim($val)),1):($key=='actionContent'&&$val?('<p>'.nl2br($val).'</p>'):$val))."'";
            }
         }
      }
      //if a file uploads are allowed on this form, unpack the uploaded files and process here - NOTE we don't check the $dbVars array here since we only store uploaded filenames
      if($uploadsOK && $allowedExt){ 
         extract($_FILES);
         foreach($_FILES as $uploadVarName=>$uploadData){
            if($uploadData['name']){
               #error_log($uploadVarName);
               //make sure we have and extension to check, and $allowedExt is an array before continuing
               $ext=strtolower(removeExt($uploadData['name'],0,1));
               if(!@is_array($allowedExt)){$allowedExt=explode(",",$allowedExt);}
               //if we find an extension match, set extOK to 1 here, otherwise add the current extension name the $okFormats error string
               foreach($allowedExt as $curExt){if($ext==strtolower($curExt) || $curExt=='all'){$extOK=1;break;}else{$okFormats.=($okFormats?",":"").$curExt;}}
               if($extOK!=1){ //file does not have an acceptable extension
                  $alert.='Incorrect file upload type.<br />Acceptable types are: '.substr($okFormats,0,strlen($okFormats)-2);
               }else{
                  $GLOBALS['Message'].=($noAttachments?"Uploaded file name: ".$uploadData['name']:"** A file named ".$uploadData['name']." is attached **")."\n\n";
                  if(!$GLOBALS['Attachments'] && !$noAttachments){$GLOBALS['Attachments']=array();}
                  //move the file into the uploads folder if requested - NOTE we don't need to check filetype here since any bad files would have been screened out above - so allow ALL extensions here
                  if(!empty($updateDB) && (empty($dbVars) || in_array($uploadVarName,$dbVars) || !empty($dbAllUploads))){ 
                     $uploadReturn=uploadFile(array('keepName'=>1,'uploadName'=>'','overwriteOK'=>0,'inputName'=>$uploadVarName,'noSuffix'=>1,'uploadFolder'=>$updateDB,'createImages'=>'','allowedExt'=>'all','useSrcFormat'=>1));
                     //return array(1,$newUpload,$showMsg);
                     if($uploadReturn[0]==0){
                        $alert='We were unable to upload your file. Please try again.';
                     }else{
                        $colNames.=($colNames?",":"")."`".$uploadVarName."`";
                        $qString.=($qString?",":"").($updateID?("`".$uploadVarName."`="):"")."'".escapeString($uploadReturn[1])."'";
                        //attach the file at its final uploaded location
                        if(!$noAttachments){$GLOBALS['Attachments'][]=$_SERVER['DOCUMENT_ROOT'].$uploadReturn[1];}
                     }
                  }else{
                     //if no database update is involved, attach this file from the upload temp folder
                     if(!$noAttachments){$GLOBALS['Attachments'][]=$uploadData;}
                  }
               }
            }
         }
      }
   }

   //if no alerts have been thrown, send an alert email to the admin and update the database if requested
   if(!$alert){
      //add any preset message text
      $GLOBALS['Message'].=$formMessage; #error_log($GLOBALS['Message']);
      //send message
      $mRes=sendEmail('generalForm',accessData('liveServer')?0:1);
      //setup success or fail alert - use custom value if provided
      if(!$mRes){
         $alert=$formFailMsg?$formFailMsg:'We&rsquo;re very sorry, we were unable to send your message.<br />Please try again or contact <a href="mailto:'.clientData("mailTo_def").'">'.clientData("mailTo_def").'</a>.';
      }else{
         $alert=$formSuccessMsg?$formSuccessMsg:'Your message was sent <nobr>successfully</nobr>.<br />We will respond as quickly as possible.';
         $completeOK=1;
         //now update the database if needed
         if($updateDB){ #error_log('update db');
            //determine whether or not the current table has a dispOrder column, and set the starting dispOrder value if needed - ONLY used in non-categorized dispOrder situations
            #if(!@$_SESSION['sitePanels'][$updateDB]['categorized'] && !@$_SESSION['sitePanels'][$updateDB]['noDispOrder']){$curDispOrder=processDB('queryRowCt',("SELECT `id` FROM `".$table."`"));}
            if($updateID){ //NOTE that this update functionality was originally setup for a nosejammer contest - hence the 'sharedate' field
                              #error_log("UPDATE `".$updateDB."` SET `sharedate`='".time()."',".$qString." WHERE `id`='".$updateID."' LIMIT 1");
               $uRes=processDB('query',"UPDATE `".$updateDB."` SET `sharedate`='".time()."',".$qString." WHERE `id`='".$updateID."' LIMIT 1");
            }else{
               #$alert.=", INSERT INTO `".$updateDB."` (`id`,`date`,".$colNames.",`tStamp`) VALUES('0','".time()."',".$qString.",'".time()."')";$completeOK=0;
                              #error_log("INSERT INTO `".$updateDB."` (`id`,".$colNames.",`tStamp`) VALUES('0',".$qString.",'".time()."')");
               $uRes=processDB('query',"INSERT INTO `".$updateDB."` (`id`,".$colNames.",`tStamp`) VALUES('0',".$qString.",'".time()."')");
            }
            #if(!$uRes){$completeOK=0;$alert="Sorry - Our server was unable to process your form.<br />Please try again, or contact us directly at ".clientData("mailTo_def").".";}
         }
         //if completedOK==1, check to see if any custom post form processing is required - this may return a custom alert
         if(function_exists('formSubmitPostProcess')){$customAlert=formSubmitPostProcess($completeOK);if($customAlert){$alert=$customAlert;}}
      }
   }

   //if this is an ajax process, return any error or success message here
   if($isAjax||$isIframe){#error_log('<div id="pForm'.($completeOK?'Success':'Fail').'Msg">'.$alert.'</div>');
      $ret='<div id="pForm'.($completeOK?'Success':'Fail').'Msg">'.$alert.'</div>'; 
      if($isAjax){print $ret;}
      else{print '<script>data=\''.str_replace("'","\'",$ret).'\';window.parent.processFormSubmission(3,data);</script>';}
      exit;
   }
}
## END FORM PROCESS ##

## SET UP FORM HTML ##
ob_start(); //setup form content - add a close link automatically if this is an overlay form - NOT needed for completed forms, since the close button is shown in the completed alert text
if(($pData['overlay'] || $reqVars['olpg'] || $olpg) && $completeOK!=1){ 
	#print '<a href="javascript:void(0);" onclick="top.Shadowbox.close();" id="pFormPopClose"><span class="mobileHide">Close</span><span class="mobileShow">X</span></a>'; 
	#print '<a href="javascript:void(0);" onclick="top.Shadowbox.close();" id="pFormPopClose">X</a>'; //SHADOWBOX ITSELF SHOULD NOW HAVE A CLOSE BUTTON IN THE UPPER LEFT, SO THIS ISN'T NEEDED
}
?>
<?php if($alertOnly==1 && $completeOK==1 && $alert && !@$jsAlert){/*no anchor tag for the form - with only alert displaying, we want the page top*/ }else{ ?>
<a id="frm"></a>
<?php } ?>
<div id="pFormDiv"<?php if($pData['overlay'] || $reqVars['olpg'] || $olpg){?> class="pFormOverlayDiv"<?php } ?>>
	<?php if(($alertAlone==1 || $alertOnly==1) && $completeOK==1 && $alert && !@$jsAlert){
		print '<div id="pFormSuccessMsg">'.$alert;
		if($pData['overlay'] || $reqVars['olpg'] || $olpg){print ' <a href="javascript:void(0);" onclick="top.Shadowbox.close();" id="pFormSuccessClose">Click here to close</a> ';}
		print '</div>';
	}else{ ?>
    <!--add a submission GET variable for analytics tracking of form submissions (s=1) -->
    <form id="pForm" name="pForm" method="post" enctype="multipart/form-data" style="padding:0px;margin:0px;">
		<input type="hidden" name="form_ckst" id="form_ckst" value="<?php print time(); ?>" />
		<input type="hidden" name="form_hash" id="form_hash" value="<?php print hashValue(time()); ?>" />
		<input type="hidden" name="form_type" id="form_type" value="<?php print $reqVars['form_type']; ?>" />
		<input type="hidden" name="olpg" id="olpg" value="<?php print $reqVars['olpg']?$reqVars['olpg']:($pData['overlay']?$pData['overlay']:$olpg); ?>" />
		<?php if($alert && !@$jsAlert){print '<div id="pForm'.($completeOK?'Success':'Fail').'Msg">'.$alert.'</div>';} ?>
		<?php 
		//check for recaptcha placement in the $formContent HTML
      $recapVers=stripos($formContent,'captcha')!==false?'v2':'';//set default as v2 if there is some recaptcha HTML in the supplied formContent (may be a full captcha setup, or dynamic insert ##RECAPTCHA merge tag)
		if(strpos($formContent,'##RECAPTCHA_')!==false){ //setup dynamic recaptcha addition if requested
         $recapVers=explode('##RECAPTCHA_',$formContent,2);
         $recapVers=explode('##',$recapVers[1],2);
         $recapVers=$recapVersMerge=$recapVers[0];#error_log('recapVers: '.$recapVers);
         if(accessData('recaptchaForceVersion')){$recapVers=accessData('recaptchaForceVersion');} //use the force recaptcha version if required regardless of version indicated in the form
         //setup recaptcha HTML
         $capHTML="";
			if($recapVers=='v2'&&(!accessData('noMobileRecaptcha')||!isMobileDevice('',1))){ //DONT use noMobileRecaptcha - should always show recaptcha if configured (left here for possible backward compatability where needed)
				$capHTML=
				'<div id="pFormCaptchaDiv">
					<p>Please complete the visual confirmation</p>
					<div class="pFormCaptcha">
						<div class="g-recaptcha" id="recaptchaWidget" data-sitekey="'.accessData('recaptchaKey',$recapVers).'"></div><!-- data-size="compact"-->
					</div>
				</div>';
			}elseif($recapVers!='v2'){//v2inv and v3
				$capHTML='<div id="fbRecaptchaContainerInv" style="position:relative;z-index:1000;"></div>';
			}
			$formContent=str_replace('##RECAPTCHA_'.$recapVersMerge.'##',$capHTML,$formContent);
			if($capHTML){
				$recapLoadJS='<script type="text/javascript" src="https://www.google.com/recaptcha/api.js?hl=en'.($recapVers!='v2'?'&onload=grecapInit':'').'" async defer"></script>'; //added at the bottom of the page below processing functions
			}
		}
		print $formContent; #print out form content provided by calling page script 
		?>
	</form>
	<?php } ?>
</div>
<!--hidden iframe target for form submission - NOTE that this cannot be invisible or it wont print, so just have it off screen-->
<div id="pFormIframeDiv" style="position:fixed;top:-400px;visibility:hidden;"><iframe id="pFormIframe" name="pFormIframe" width="120" height="120" title="form submission iframe"></iframe></div>
<!--<script type="text/javascript" src="/_js/validator.js"></script>-->
<script type="text/javascript">
   var recapVers='<?php print $recapVers; ?>';
	var formAnimSpeed=<?php print !empty($formAnimSpeed)?$formAnimSpeed:500; ?>;
	var formNoScrollDesktop=<?php print !empty($formNoScrollDesktop)?1:0; ?>;
	$(document).ready(function(){
		top.formAlertTopOffset=topOffsetCalc(); //topOffsetCalc() in shared.js
	});	
	<?php ob_start(); #make sure success or fail alerts are visible on a mobile device - SCROLL IF THE SUCCESS ALERT IS IN THE BOTTOM HALF OF THE WINDOW OR LOWER ?>
		if($("#pFormSuccessMsg").length>0 || $("#pFormFailMsg").length>0){
			msgTop=$("#pFormDiv").offset().top;
			curScrollTop=$(window).scrollTop();
			winTopHalf=$(window).height()*.5;
         //console.log('msgTop: '+msgTop+', curScrollTop: '+curScrollTop+', winTopHalf: '+winTopHalf);
			if(msgTop>(curScrollTop+winTopHalf)){//console.log('scrollit');
				setTimeout(function(){
					$.scrollTo(($("#pFormDiv").offset().top-formAlertTopOffset),formAnimSpeed,{easing:'easeInOutQuad','axis':'y',onAfter:function(){}});
				},0);
			}
			//reset recaptcha
         if(recapVers && (recapVers!='v2' || $("#pFormCaptchaDiv").css('display')!='none')){grecaptcha.reset();} //do we need to check v2 display?
		}
	<?php $onLoadJS.=ob_get_clean(); ?>

	<?php if($alert && @$jsAlert){print 'alert("'.str_replace('"',"'",str_replace("<br />",'\n',$alert)).'");'."\n";} ?>
	//standard function to process captcha validation and submit form (this may or may not be used depending on the custom form setup)
	function processFormSumbission(step,data){return processFormSubmission(step,data);} //function re-route from old incorrectly spelled function which may still linger in older scripts
	function processFormSubmission(step,data){//console.log('processFormSubmission, step '+step+', formAlertTopOffset: '+formAlertTopOffset);
		switch(step){
			case 1:
				$("#pFormSubmit").css('display','none');
				$("#pFormProcess").css('display','block');
				//if using recaptcha, validate captcha data
				if(recapVers!=''&&recapVers!='v2'){//console.log('captcha execute');
					grecaptcha.execute();
				}else if(recapVers=='v2' && $("#pFormCaptchaDiv").css('display')!='none'){ //do we need to check v2 display?
               if($("#g-recaptcha-response").length==0){processFormSubmission(2,'Captcha failed to load. Please reload the form and try again.');return;}
					recaptchaResponse=grecaptcha.getResponse(); //alert('recaptchaResponse: '+recaptchaResponse);
					if(recaptchaResponse==""){processFormSubmission(2,"Please complete the visual confirmation");return;}
					else{grecapValidate(recaptchaResponse);}
				}else{
					processFormSubmission(2,'valid');
				}
				return false;
			break;	
			case 2:
				//if captcha entry is incorrect, display the error, reset the submit button and load a new captcha
				if(data!='valid'){
					alert(data);
					$("#pFormSubmit").css('display','block');
					$("#pFormProcess").css('display','none');
					grecaptcha.reset();
				}else{
               submitURL='<?php print $formSubmitURL?$formSubmitURL:$_SERVER['REQUEST_URI'].(strpos($_SERVER['REQUEST_URI'],"s=1")===false?(strpos($_SERVER['REQUEST_URI'],"?")===false?'?':'&').'s=1':'').($scrollToForm?'#frm':''); ?>';
					ajx=$("#pFormAjaxResultDiv").length>0?1:0; ifm=$("#pFormAjaxResultDiv.pFormIframeSubmit").length>0?1:0; //if the pFormAjaxResultDiv element is present, trigger ajax form processing
					$("#pSend").remove();
					$("#pForm").append('<input type="hidden" name="pSend" id="pSend" value="'+(ifm?'ifm':(ajx?'ajx':'sub'))+'" />');
               if(ajx&&!ifm){ //console.log('ajax submit');
						$("#pFormAjaxResultDiv").css({display:'none'}).html('');
						$.post(submitURL,$("#pForm").serialize(),function(data){processFormSubmission(3,data);});
               }else{
                  //1-20-23 NoseJammer customer stories - add iFrame submission option to accommodate image/file uploads -> <div id="pFormAjaxResultDiv" class="pFormIframeSubmit"></div>
                  $("#pForm").attr({'action':submitURL,'target':ifm?'pFormIframe':'_self'});
						$("#pForm")[0].submit();  //directly calls the form DOM element, bypassing the onsubmit
					}
				}
				return false;
			break;
         case 3:
            //if the pFormAjaxHidePostSubmit class is found, make this div invisible after submitting the form
            if($(".pFormAjaxHidePostSubmit").length>0||$(".pFormAjaxClosePostSubmit").length>0||$(".pFormAjaxTogglePostSubmit").length>0){
               if($(".pFormAjaxNoReloadBtn").length==0){data+='<div id="pFormAjaxResultReloadBtn"><a href="javascript:resetAjaxFormDivs();" class="cssBtn1">Reload Form</a></div>';}
               if($(".pFormAjaxClosePostSubmit").length>0){
                  $(".pFormAjaxClosePostSubmit").animate({opacity:'hide',height:'hide'},formAnimSpeed,'');
               }else{
                  fmClass=$(".pFormAjaxTogglePostSubmit").length>0?".pFormAjaxTogglePostSubmit":".pFormAjaxHidePostSubmit";
                  $(fmClass).animate({opacity:0},formAnimSpeed,function(){
                     if($(".pFormAjaxTogglePostSubmit").length>0){
                        $("#pFormDiv").height($("#pFormDiv").height());
                        $(this).css({display:'none'});
                        $("#pFormAjaxResultDiv").html('<div id="pFormAjaxResultDivInner">'+data+'</div>').animate({opacity:'show'},formAnimSpeed,'');
                        processFormSubmission(4,data);
                     }
                  });
               }
            }
            if($(".pFormAjaxTogglePostSubmit").length==0){
               $("#pFormAjaxResultDiv").html('<div id="pFormAjaxResultDivInner">'+data+'</div>').animate({opacity:'show',height:'show'},formAnimSpeed,'');
               processFormSubmission(4,data);
            }
         break;
			case 4:
				//scroll the page to the form results message 
				if($("#pFormAjaxResultAnchor").length>0&&(mobileOrTabletDevice||!formNoScrollDesktop)){//console.log('scroll up');
					scrollToNavAware("pFormAjaxResultAnchor",formAnimSpeed,60,1); //use 60px additional padding to make sure enough space exists when top nav expands to full height on scroll up
				}
				$('#pForm')[0].reset(); //reset the form after submission
				if(recapVers && (recapVers!='v2' || $("#pFormCaptchaDiv").css('display')!='none')){grecaptcha.reset();} //do we need to check v2 display?
				if(typeof top.curURL!='undefined' && typeof top.goPage!='undefined'){top.goPage(top.curURL+'#submit');}
				$("#pFormSubmit").css('display','block');
				$("#pFormProcess").css('display','none');
			break;
		}
	}
	function resetAjaxFormDivs(){ 
		//NOTE - currently the page must be reloaded as the form itself is manipulated on submission - to reload just the form it will need to be completely reloaded via ajax
		//NEED some variable to indicate whether or not the form can just be shown, or if the page needs to be fully reloaded
		top.location.href=top.curURL;
		//$("#pFormAjaxResultDiv").animate({opacity:'hide',height:'hide'},250,'');
		//$(".pFormAjaxHidePostSubmit").animate({opacity:1},250,'');
	}
	//captcha v2 invisible
	function grecapInit(){//console.log('grecapInit');
		grecapEle=$("#fbRecaptchaContainerInv")[0];
		grecaptcha.render(grecapEle, {
         'sitekey' : '<?php print accessData('recaptchaKey',$recapVers); ?>',
         'size' : 'invisible',
         //'badge' : 'inline',
         'callback' : function(token){
            if(!token){processFormSubmission(2,"Sorry, your submission has expired. Please try again");}
            else{grecapValidate(token);}
         }//,
         //'expired-callback' : function(token){processFormSubmission(2,"Sorry, your submission has expired. Please try again.");}//,
         //'error-callback' : function(token){processFormSubmission(2,"Sorry, a network error was encountered. Please try again.");}
		});
	}
   function grecapValidate(grtoken){
      $.post("/_libs/recaptcha_verify.php?rcv="+recapVers,{gresponse:grtoken,hashret:1,ghash:$('#pForm #form_ckst').val()},
         function(ret){
            ret=ret.split('|'); $('#pForm #form_hash').val(ret[1]);
            processFormSubmission(2,ret[0]);
         }
      );
   }
   //function ckCaptchaObj(){
   //   return typeof grecaptcha==='object'&&grecaptcha!==null&&!Array.isArray(grecaptcha)?1:0;/*console.log('isreal: '+isreal);*/
   //}
</script>
<?php 
if($recapLoadJS){print $recapLoadJS;} //load recaptcha api script, setup above
if(($alertAlone==1 || $alertOnly==1) && $completeOK==1 && $alert && !@$jsAlert){/*use no javascript*/}else{print $formJS;} #variable value provided by calling page script 
$addHTML.=ob_get_clean();
if(($alertAlone==1 || $alertOnly==1) && $completeOK==1 && $alert && !@$jsAlert){$pData['actionContent']=$addHTML;} //if the success alert is to be shown without any other content - no form or page content - set that up here
elseif($contentBottomHTML==1){$contentBottomHTML=$addHTML;} //save this form HTML into the contentBottomHTML variable if requested
else{ //attempt to find and replace a form standin graphic in the content
	$ckRep=array('<div>##'.strtoupper($pData['lookupURL']).'-FORM##</div>','<div>##'.strtoupper($pData['lookupURL']).'##</div>','<p>##FORM##</p>','<p>[#FORM#]</p>',
	'<p><img src="/_images/shared/_replacement_graphics/form-replace.png" alt="" /></p>','<p><img src="/_images/shared/_replacement_graphics/form-replace.png" /></p>',
	'<p><img src="/_images/shared/_replacement_graphics/'.$reqVars['form_type'].'-replace.png" alt="" /></p>','<p><img src="/_images/shared/_replacement_graphics/'.$reqVars['form_type'].'-replace.png" /></p>',
	'<img src="/_images/shared/_replacement_graphics/'.$reqVars['form_type'].'-replace.png" alt="" />','<img src="/_images/shared/_replacement_graphics/'.$reqVars['form_type'].'-replace.png" />'); $repOK=0;
	foreach($ckRep as $rep){if($repOK!=1 && strpos($pData['actionContent'],$rep)!==false){$repOK=1; $pData['actionContent']=str_replace($rep,$addHTML,$pData['actionContent']); break;}}
	if($repOK!=1){$pData['actionContent'].=$addHTML;} //if replacement HTML was not found, append this additional content end of the page content
}
if(!$fbInclude){
	//display the rest of the page info normally UNLESS this is being called as an include on another page
	require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
}
?>