<?php  ### UPDATED FOR JQUERY 1.7.1 - MAY NOT WORK WITH EARLIER VERSIONS ### 
#error_log('load init');
## site to test serialized array errors: https://www.functions-online.com/unserialize.html ##
#error_log('form data received: ');errorLogArray($_REQUEST);
//dont run this code if this form is setup as an include in another page
if(empty($fbInclude)){
	//if called independently OR creating a PDF output, fetch includes and any supplied variables
	if(strpos($_SERVER['PHP_SELF'],'forms.php')!==false || strip_tags($_REQUEST['fPrc'])=='pdf'){
		require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
		$reqVars=array(); //reset array to hold received variables
		//process any incoming variables (dont escape) - NOTE we also unpack variables for print and PDF output, even though we do NOT update the database below
		foreach($_REQUEST as $key => $val){@$$key=$reqVars[$key]=checkSlashes($val,0,0,0,0,1,0);/*error_log($key.': '.$reqVars[$key]);*/}
		//if a base64 encoded querystring was provided, decode its values here - its values will override any other provided values
		if(!empty($_SERVER['QUERY_STRING'])){
			if($vals=base64_decode(urldecode($_SERVER['QUERY_STRING']))){
            $vals=explode('&',$vals);
            foreach($vals as $curVal){
               $cVal=explode("=",$curVal);
               if(count($cVal)>1){
                  #$$cVal[0]=checkSlashes($cVal[1],0,0,0,0,1,0); - this no longer works in PHP7
                  $tmp=$cVal[0];
                  $reqVars[$tmp]=$$tmp=checkSlashes($cVal[1],0,0,0,0,1,0);
               }
            }
			}
		}
	}
   #errorLogArray($_REQUEST);

	#error_log('form setup loaded'); #errorLogArray($reqVars);
   #error_log('formSubPage: '.$_SESSION['formSubPage']);
   #$_SESSION['formSubPage']=$fPrc=='submit' || $fPrc=='draft'?1:0;

	//make sure fID is an integer
	if($fID){$fID=intval($fID);} //fID will be set in /content/index.php script when accessing a form via its CMS URL
	if($acctID){$acctID=intval($acctID);}
   #error_log('fID: '.$fID.', acctID: '.$acctID.', fPwd: '.$fPwd);
	
	$altDbOpen=accessData('altTableDbCheck','connect','_form_setup'); //connect to alternate DB for the forms thread if needed
	
	//if a form submission delete request is being made, process here
	if($fPrc=='delete'){
		if(!$rID){print 'Error: No submission ID found';}
		else{
			$dRes=processDB('query',"DELETE FROM `_form_data` WHERE `id`='".escapeString($rID)."' LIMIT 1");
			if(!$dRes){print 'Error: Unable to delete submission data';}
			else{print 'Form submission data has been deleted';}
		}
		exit;
	}
	//if no form ID was provided, list any available forms
	if(!$fID){
		if($pData['threadHide'] || !accessData('formBuilderShowAll')){ //taken from _thread.php
			header("Location: ".siteHostURL()); exit; 
		}else{ //setup available forms thread
			#$altDbOpen=accessData('altTableDbCheck','connect','_form_setup'); //connect to alternate DB for the forms thread if needed
			$pData['actionContent'].=setupThreadRecords('_form_setup',10000,0,0,0,0);
			if($altDbOpen){connectDB();$altDbOpen=0;} //reconnect to site DB if needed since we are leaving here to show a form thread page
			require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
			exit;
		}
	}
}
#foreach($reqVars as $k => $v){error_log($k.': '.$v);}
#error_log('qzkey: '.$reqVars['qzkey']);

#error_log('fID: '.$fID.', acctID: '.$acctID.', fPwd: '.$fPwd);
//make sure $pData is available to the fb_custom_process function below during PDF output
#if($fPrc=='pdf'){global $pData, $rData, $fInputs, $siteRoot, $noIntroTitle, $noIntroContent, $uniqueData;}

//reset shared variables and set convenience variables
$pData=array(); $rData=array(); $savedData=array(); $alert=""; $pdfOrPrint=$fPrc=='print'||$fPrc=='pdf'||$fPrc=='pdfprint'||$fPrc=='pdfprintadm'?1:0; $fPrcRt=''; $fbSv=0; $siteRoot=siteHostURL();
$pTable="_form_setup"; $fSubmitDB='_form_data'; $customProcess=0; $formTypeTitle='form'; $formSubmitOK=0; $pdfPg=intval($_GET['pdfPg']); $fbSavedRow=array(); $fbRepeatSubmit=0; $curTime=time(); //2-23-23 set a time() value here to use throughout script
if($fPrc=='pdfprint'){$fPrc='pdf';$pdfPg=3;} //4-27-23 TLC HR - if fPrc==pdfprint, prep all data for PDF output but then trigger a print rather than final pdf - better printing results since formatted as final PDF
if($fPrc=='pdfprintadm'){$fPrc='pdf';$pdfPg=4;} //4-27-23 TLC HR - if fPrc==pdfprintadm, prep all data for PDF output but then trigger a print rather than final pdf - better printing results since formatted as final PDF - this is panel only - code added to update panel layout after printing (below)
$fbPmtRound=accessData('formBuilderPaymentsRound'); //1-4-22 HODAG - optional rounding of payment values

//if a custom processing is available for this form, or all form builder forms, include that script here - check $customProcess value below to trigger functions in custom script - include AFTER $pData has been set
$customFiles=array($_SERVER['DOCUMENT_ROOT']."/content/forms/_fb_custom_".$fID.".php",$_SERVER['DOCUMENT_ROOT']."/content/forms/_fb_custom.php");
foreach($customFiles as $customFile){
	if(file_exists($customFile)){
		require_once($customFile); if(function_exists('fb_custom_process')){$customProcess=1;fb_custom_process('formInitSetup');}
		break;
	}
}

//if this is a PDF output process and the supplied result password contains a tilda, then there are additional PDF instructions for use below - added for survey results output 4-10-20
if($pdfOrPrint && $fPwd && strpos($fPwd,'~')!==false){$fSplit=explode('~',$fPwd); $fPwd=$fSplit[0]; $fPrcRt=$fSplit[1];}

$fSvResPDF=$fPrcRt=='svresonly'||$fPrcRt=='svresall'?1:0; //shortcut variable for survey res output
$fSvRes=$fSvResPDF||$fPrc=='svres'?1:0;

//now setup the form page - always allow access for admin previewing
if(strpos($_SERVER['HTTP_REFERER'],$_SERVER['HTTP_HOST'].'/_libs/')!==false){$adm=1;$pv=1;}

@$res=processDB('query',"SELECT * FROM `_form_setup` WHERE `id`='".intval($fID)."'".($pv?"":" AND `approved`='1'")." LIMIT 1");
if(@processDB('rowCt',$res)==0){ //alert if form is not found
	$alert='<h2>We&rsquo;re Sorry -</h2><h3>The specified form is not available or could not be found.</h3>';
}else{ #error_log('pv='.$pv);
	//grab setup pData for this form record and set default array for possibly holding submitted form or saved draft form data
	$pData=processDB('assoc',$res);
   $pmtType=!empty($pData['pmtType'])&&$pData['pmtType']=='Donation'?$pData['pmtType']:'Payment'; //5-16-25 SHAM - capture payment title prefix for use below if needed
   if(!empty($fbInOverlay) && $fbInOverlay!='pg'){$pData['recaptcha']=0;} //DONT include recaptcha for floating overlays - 3/8/24 WWITM
   if($customProcess){fb_custom_process('pDataInitTop');} //pDataInitSetup should maybe go here, but since its already in use below, create a new custom checkpoint to avoid messing up existing integrations
	if(accessData('formBuilderHtmlConfMsg')){$pData['alertAlone']=1;} //10-4-22 - force alertAlone value for HTML based submission confirmations - done in form setup control panel as well
	//setup a generic form type variable to be used below
	$formTypeTitle=$pData['quiz']?'quiz':($pData['survey']?'survey':'form');
   $formTitle=$pData["title"]; //$formTitle is also supplied by submission variables - is that needed anymore?
	//allow iframe submission if designated by form setup record - these values may also be set by an enclosing script (form in overlay or embedded on another page)
	if($pData['iframeSubmit']){$fbIframeSubmit=1; $fbIframeAnimateDivs=1; $fbIframeNoReload=$pData['noReload'];/*error_log('iframeSubmit');*/}
	#if($pData['iframeAnimate']){$fbIframeAnimateDivs=1;}
	//override the payment requirement
	if($pData['payments']&&(/*$_GET['nopmt'] ||*/ ($pData['pmtPswd'] && $getBase64 && $pData['pmtPswd']==$getBase64[0]))){$pData['payments']=0;}
	//use an alternate submission database TABLE for this form if requested - setup for NFI timesheets and expeneses
	if($pData['altDB']&&accessData('formBuilderAltDbOpt')){$fSubmitDB=$pData['altDB'];} 
	//connect to alternate DB for form submission data if needed
	$altFormDataDbOpen=accessData('altTableDbCheck','connect','_form_data'); 
	//check for form availability start and end dates, but NOT if this is a preview or a form submission password was sent
	if(!$pv && !$fPwd){
		if($pData['startDate'] && $curTime<$pData['startDate']){
			$alert='<h2>The '.$pData['title'].' will be available beginning '.date("F j, Y",$pData['startDate']).'.</h2>';
		}elseif($pData['endDate'] && $curTime>$pData['endDate']){
			$alert='<h2>We&rsquo;re Sorry</h2><h3>The '.$pData['title'].' is no longer available.</h3>';
		}elseif($pData['submitMax']){#error_log($pData['submitMax']); //check for maximum submission count restriction
         #error_log("SELECT `id` FROM `".$fSubmitDB."` WHERE `formID`=".intval($fID));
			$subRes=processDB('query',"SELECT `id` FROM `".$fSubmitDB."` WHERE `formID`=".intval($fID)." AND `draft`!=1");
			if(processDB('rowCt',$subRes)>=$pData['submitMax']){
				$alert='<h2>We&rsquo;re Sorry</h2><h3>The '.$pData['title'].' cannot accept any more submissions</h3>';
			}
		}elseif(!$pdfOrPrint && $pData['usrAcctOneSubmission'] && $_SESSION['usract']['id']){ #error_log('onesub check'); //check for single submission per account restriction
			$subRes=processDB('query',"SELECT `id`,`draft`,`pswd` FROM `".$fSubmitDB."` WHERE `formID`='".$fID."' AND `acctID`='".$_SESSION['usract']['id']."'".$pData['usrAcctOneSubmissionFilters']." LIMIT 1");
			if(processDB('rowCt',$subRes)>0){
				$subRow=processDB('assoc',$subRes);
				if($subRow['draft']){
					$alert='<h2>You have already saved this '.$formTypeTitle.' as a draft.</h2>
					<h3><a href="/forms/'.$pData['lookupURL'].'?pv=1&frPwd='.$subRow['pswd'].'&acctID='.$_SESSION['usract']['id'].'">Click here</a> to edit your draft '.$formTypeTitle.'.</h3>';
				}else{
					if($pData['usrAcctOneSubAutoOpen']){ //4-12-22 auto open the previous single submission if requested - MAS
						$fPwd=$subRow['pswd']; $pData['editPostSubmit']=1; //force allow editing previous submissions
					}else{ //$pData['editPostSubmitHideOpts'] - 4-18-23 for TLC HR
						$alert='<h2>You have already '.($pData['quiz']?'completed':'submitted').' this '.$formTypeTitle.'.</h2>';
						if($pData['editPostSubmit']&&!$pData['editPostSubmitHideOpts']){
                     $alert.='<h3><a href="/forms/'.$pData['lookupURL'].'?pv=1&frPwd='.$subRow['pswd'].'&acctID='.$_SESSION['usract']['id'].'">Click here</a> to update and resubmit '.$formTypeTitle.'.</h3>';
                  }
					}
				}
			}
		}
	}
	//if an alternate form submission database is open, revert to the form setup database - either its own alternate or the default
	#if($altFormDataDbOpen){if($altDbOpen){accessData('altTableDbCheck','connect','_form_setup');}else{connectDB();}}
}

//11-16-21 BLC - allow payment bybass if this form collects payments and the pmtPswd value was provided in the URL
#if($pData['payments'] && $pData['pmtPswd'] && $getBase64 && $pData['pmtPswd']==$getBase64[0]){$fbPmtBypass=1;}

//increase memory, could potentially be needed for complex forms - make sure this follows the fbInclude if/then above for _libs_inc to be included, also used below in DOMPDF output
if(!$pData['pdfMaxMemory']){$pData['pdfMaxMemory']=128;} adjustMemoryLimit($pData['pdfMaxMemory']); 

//variable controlling whether or not radio and checkbox items can be associated by their position in the answer list when reading saved forms or quizzes back into the live form layout - used in fbSetupReqVars function
$fbRadioPosAssoc=accessData('formBuilderRadioPosAssoc')&&(!accessData('formBuilderRadioPosAssocQuizOnly')||$pData['quiz'])?1:0;

//11-23-20 array to manage conversion of on-page payment form input names with related database names
$fbPmtInputs=array('fbPmtForm'=>'pmtForm','fbPmtDiscount'=>'pmtDiscount','fbPmtSubtotal'=>'pmtSubtotal','fbPmtTotal'=>'pmtTotal','fbPmtMethod'=>'pmtMethod','fbPmtStatus'=>'pmtStatus','fbTxnID'=>'txnID','fbTxnGateway'=>'txnGateway','fbOrderID'=>'orderID'); 
if(!empty(accessData('formBuilderPaymentInstallments'))){ //9-16-25 BLC
   $fbPmtInputs=array_merge($fbPmtInputs,array('fbPmtInstallType'=>'pmtInstallType','fbPmtInstallCt'=>'pmtInstallCt','fbPmtInstallInt'=>'pmtInstallInt','fbPmtInstallAmt'=>'pmtInstallAmt','fbPmtInstallStart'=>'pmtInstallStart','fbPmtInstallMinMax'=>'pmtInstallMinMax'));
}

//setup a variable for the current page URL - if a custom URL is provided, use it, if this is an iframe submit form, or has been reached using the basic form URL, then use the basic form URL, otherwise use the current page URL - include AFTER $pData has been set
$standardFormURL=siteHostURL().'/forms/'.$pData['lookupURL'];
if($fbFormURL){
	$curRelURLNoVars=$fbFormURL;
	$curURLNoVars=siteHostURL().$curRelURLNoVars;
}elseif($fbIframeSubmit||$fbIframeAutoSaving||strpos($_SERVER['REQUEST_URI'],'/forms?fID=')!==false||strpos($_SERVER['REQUEST_URI'],'/forms/?fID=')!==false){
	$curRelURLNoVars='/forms/'.$pData['id'];
	$curURLNoVars=siteHostURL().$curRelURLNoVars;
   $curURLNoVarsFull=$standardFormURL;
}else{
	$curRelURLNoVars=explode('?',$_SERVER['REQUEST_URI']); $curRelURLNoVars=$curRelURLNoVars[0];
	$curURLNoVars=explode('?',siteHostURL().$_SERVER['REQUEST_URI']); $curURLNoVars=$curURLNoVars[0];
}

//4-28-22 BFC - after payment has been submitted, it must be verified via javascript, so setup an intermediate page to validate payment and redirect to final pmtpostok process, or show alert
if($fPrc=='pmtpostcheck'&&$reqVars['txnGateway']=='stripe'){ #error_log('pmtpostcheck'); errorLogArray($reqVars);
	$gwTitle='<h3>Payment Processing</h3><h5>One Moment Please</h5>'; 
   //2-22-23 gwPmtType added for BFC / 9-3-25 gwPmtAcct added for BLC / 9-17-25 gwPmtSub added for BLC
   $submitData=fbRetrieveSubmission('retData'); //read saved form submission data back into the reqVars array - 9/18/25 BLC needed currently for installment payment values
   $gwAction='pmt_post'; $gwPmtPath='form'; $gwTbl=$fSubmitDB; $gwRec=$frPwd; $gwCol='pswd'; $gwPmtCt=intval($reqVars['fbPmtInstallCt']??1); $gwCostCol=!empty($reqVars['fbPmtInstallAmt'])&&$gwPmtCt>1?'pmtInstallAmt':'pmtTotal';
   $gwPmtType=$pData['pmtType']??""; $gwPmtAcct=$pData['pmtAcct']??""; $gwPmtInt=$reqVars['fbPmtInstallInt']??""; $gwPmtSt=$gwPmtCt==1?"":($reqVars['fbPmtInstallStart']??"");
   $gwRetURL=siteHostURL()."/forms/".$pData['lookupURL']."?pv=1&fPrc=pmtpostok&txnGateway=stripe&pmtRep=form&pmtStatus=sale&frPwd=".$frPwd;
	ob_start(); require($_SERVER['DOCUMENT_ROOT'].accessData('formBuilderProcessCC')); $pData['actionContent']=ob_get_clean(); //pick up the javascript setup code and payment form HTML for the stripe checkout 
	require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); exit;
}

//2-7-22 MAS - if an account login is required to access submitted form data, exit here if an acceptable account is not available
$subPwd=!empty($fPwd)?$fPwd:($frPwd??"");
$subPwdArr=empty($subPwd)?array():explode('-',$subPwd);
$subAcctID=!empty($acctID)?$acctID:intval(count($subPwdArr)==2?$subPwdArr[1]:0); //extract the account ID from the password if available and $acctID was not provided
if($subPwd && $fPrc!='pmtpostok' && !empty($pData['subLoginReq'])){
	if(!empty($_SESSION['usract']['id']) && !empty($subAcctID) && $_SESSION['usract']['id']==$subAcctID){$pData['subLoginReq']=0;} //allow access to the account that submitted this form if $subAcctID has value
	elseif(!empty($_SESSION['admin']) && in_array('_form_data',$_SESSION['adminPanels'])){$pData['subLoginReq']=0;} //allow access to form submission panel admin users 
	elseif($customProcess){fb_custom_process('submissionAccessCheck');} //if custom processing is available for this form, include that processing step here - would need to set pData['subLoginReq']=0
	if(!empty($pData['subLoginReq'])||!empty($reqVars['fmacok'])){
		if($reqVars['fmacld']){
			$acctReq=1; unset($_SESSION['usract']); # $acctReqTitle="Please sign in to your account to access this ".$formTypeTitle." submission.";
			$_SERVER['REQUEST_URI']=str_replace('&fmacld=1','',str_replace('&fmacok=1','',$_SERVER['REQUEST_URI']));
			if($fPrc=='pdf'){$_SERVER['REQUEST_URI'].='&fmacok=1';}
      }elseif(empty($_SESSION['usract']['id'])){
         $acctReq=1; validatePageURL();
      }else{
			#if($fPrc=='pdf'&&$pdfPg=='screenonly'){header("Location: "); exit;}
			$pData['actionContent']=$pData['subLoginReq']?'<p class="fbAlert">You do not have access to this '.$formTypeTitle.' submission. 
			<br />Please <a href="'.siteHostURL().$_SERVER['REQUEST_URI'].'&fmacld=1">log in to the correct account</a> for access.</p>':
			'<p class="fbSuccessAlert">Your '.$formTypeTitle.' submission will '.($pdfPg=='screenonly'?'open':($fPrc=='print'?'print':'download')).' momentarily.</p>
			<script>setTimeout(function(){top.location.href="'.str_replace('&fmacok=1','',$_SERVER['REQUEST_URI']).'"},600);</script>';
		}
		require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); exit;
	}
}
//9-2-25 NFI - require a form record password to access - logged in admin and form submission user can always access
#unset($_SESSION['fmpwd'.$pData['id']]);
if($subPwd && $fPrc=='pdf' && !empty($pData['accessLinksPswd']) && ($_SESSION['fmpwd'.$pData['id']]??"")!=$pData['accessLinksPswd']){
	if(!empty($_SESSION['usract']['id']) && !empty($subAcctID) && $_SESSION['usract']['id']==$subAcctID){$pData['accessLinksPswd']="";} //allow access to the account that submitted this form if $subAcctID has value
	elseif(!empty($_SESSION['admin']) /*&& in_array('_form_data',$_SESSION['adminPanels'])*/){$pData['accessLinksPswd']="";} //allow access to active admin users 
   if(!empty($pData['accessLinksPswd'])){
      ob_start(); ?>
      <div class="passwordPageLogin">
         <?php 
         $fmAccessPwdCk=!empty($_REQUEST['pgPswdAccess'])?encryptData(accessData('encstr'),trim($_REQUEST['pgPswdAccess']),1):"";
         if($fmAccessPwdCk==$pData['accessLinksPswd']){
            $_SESSION['fmpwd'.$pData['id']]=$fmAccessPwdCk;
            print '<p class="fbSuccessAlert">The form submission will download momentarily.</p>
            <script>setTimeout(function(){top.location.href="'.$_SERVER['REQUEST_URI'].'"},600);</script>';
         }else{
            if($fmAccessPwdCk){print '<div><div id="pFormFailMsg" style="display:inline-block;">The password you entered was incorrect. Please try again.</div></div>';} ?>
            <h4>Enter the password for this form</h4>
            <form action="<?php print /*siteHostURL().*/$_SERVER['REQUEST_URI']; ?>" method="post" name="pgPswdAccessForm" id="pgPswdAccessForm" >
               <div>
                  <span class="mobileHide">Password:</span><input type="password" name="pgPswdAccess" id="pgPswdAccess" value="" autocomplete="off" /><a 
                        href="javascript:void(0);" onclick="$('#pgPswdAccessForm').trigger('submit');" class="cssBtn1 cssBtnInline">Log In &#x00bb;</a>
               </div>
            </form>
         <?php } ?>
      </div>
      <?php
      $pData['actionContent']=ob_get_clean();
      require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); exit;
   }
}

if($customProcess){fb_custom_process('pDataInitSetup');} //if custom processing is available for this form, include that processing step here

//include finger signature image conversion script if needed - 8/29/25 NFI added sketch
if(accessData('formBuilderAllowFingerSign')||accessData('formBuilderAllowSketch')){require_once($_SERVER['DOCUMENT_ROOT'].'/_js/jquery/jSignature/php/convert.php');}

function fbCurUserID(){
	global $acctID, $fbRecAcctID; //fbRecAcctID will override if available - NFI
	return !empty($fbRecAcctID)?$fbRecAcctID:($_SESSION['usract']['id']?$_SESSION['usract']['id']:(!empty($acctID)?$acctID:0));
}

function fbGeneratePassword($uID=0){ #error_log('fbGeneratePassword, uID: '.$uID);
	if(!$uID){$uID=fbCurUserID();}
	return strtoupper(createID(15)).$pData['id'].($uID?'-'.$uID:'');
}

function fbCheckItemVisible($fInputs=array(),$fbID=0,&$fbRepCondItems){ #error_log('fbCheckItemVisible');
	global $pdfOrPrint, $reqVars; #error_log('ck fbID: '.$fbID);
	if($fInputs[$fbID]['dispType']!='In-Line' && $fInputs[$fbID]['dispCond']){ #error_log($fbID.', dispCond: '.$fInputs[$fbID]['dispCond']);
      $fbCondValMulti=explode('~',$fInputs[$fbID]['dispCond']); //9-4-23 NFI - introducing multiple conditionals
      foreach($fbCondValMulti as $dispCondItem){ #error_log('dispCondItem: '.$dispCondItem);
         #$fbCondVals=explode("||",$fInputs[$fbID]['dispCond']); //get current item display conditional info
         $fbCondVals=explode("||",$dispCondItem); //get current item display conditional info
         $repGpID=strpos($fbID,'r')!==false?explode('r',$fbID):"";
         $fbCondParent=$fbCondVals[2].'_'.($repGpID?'r'.$repGpID[1]:''); //setup a reference to the parent item
         if($repGpID&&!$fInputs[$fbCondParent]){$fbCondParent=$fbCondVals[2].'_';}//NOTE - the conditional parent of a replicated item is NOT NECESSARILY also in the rep group - so if a replicated parent ID doesnt exist, assume the rep parent is OUTSIDE the current rep group
         $fbCondType=explode(' ',$fInputs[$fbCondParent]['type']); #error_log($fbCondType[1]);
         $isCheckbox=strpos($fbCondType[1],'Checkbox')===0?1:0;
         $fbMatchVal=$fbCondType[1]=='Radio'||$isCheckbox?$fbCondVals[1]:$fInputs[$fbCondParent]['opt_'.$fbCondVals[1]]; //radio & checkbox reqVar match values are opt placement integers while lists are actual opt text value
         if(strpos($fbMatchVal,'||')!==false){$fbMatchVal=explode('||',$fbMatchVal);$fbMatchVal=$fbMatchVal[$pdfOrPrint?1:0];}
         $reqVarsCk='_'.$fbCondParent.($isCheckbox?$fbMatchVal:''); #error_log('reqVarsCk: '.$reqVarsCk.', '.'_'.$fbID.'condVisible'); //checkbox values are always integers following their position in the total checkbox count, so add the checkbox position
         $forceVisible=$reqVars[$reqVarsCk.'_condVisible']||$reqVars['_'.$fbID.'condVisible2']; //10-13-20 updated 12/11/23 NFI - added to force conditionals that rely on this input as a toggle to appear regardless of value match - needed for conditionals based on custom employee select lists
         #if($forceVisible){error_log('forceVisible');}
         #error_log('fbID: '.$fbID.', fbCondParent: '.$fbCondParent.', reqVars parent: '.$reqVarsCk.', fbMatchVal: '.$fbMatchVal.', reqVars[reqVarsCk]: '.$reqVars[$reqVarsCk].', opt: '.'opt_'.$fbCondVals[1]); 
         if($forceVisible || ($reqVars[$reqVarsCk] && $fbMatchVal && $reqVars[$reqVarsCk]==$fbMatchVal)){ //mark the item as visible if the reqVars value matches the value required for item visibility
            $fbRepCondItems['condVisible'][]='_'.$fbID; #error_log('Visible: '.$fbID.', fbCondParent: '.$fbCondParent.', reqVars parent: '.$reqVarsCk.', fbMatchVal: '.$fbMatchVal); 
         } 
      }
	}
}

function fbSetupRepCondData($fInputs=array(),$reqVars=array(),$repGroupSetupOnly=0){ #error_log('fbSetupRepCondData, repGroupSetupOnly: '.$repGroupSetupOnly);
	global $pdfOrPrint; #errorLogArray($fInputs);
	#if(count($reqVars)>0){ob_start();print_r($reqVars);$tmp=ob_get_clean();error_log($tmp); exit;}
	//reset function variables
	$fbRepCondItems=array('condVisible'=>array(),'repGroups'=>array()); $fbCurBlockData=array();
	//create array of conditional inputs that should be visible or not based on parent selections - making sure nested conditionals are properly shown or hidden
	//also create array of items that are part of replication groups
	foreach($fInputs as $fbID => $fb){#error_log('rep item fbID: '.$fbID);
		if($fb['dispType']!='In-Line'){ //in-line items will always follow the preceding block element display condition and replication group
			#if(!$repGroupSetupOnly){fbCheckItemVisible($fInputs,$fbID,$fbRepCondItems);} //check for conditional item visibility
			$fbCurBlockData=array_merge(array('fbID'=>$fbID),$fb); //set fbCurBlockData for repGroup checking below - needed for inline items
		} #errorLogArray($fbCurBlockData);
		//make sure to include in-line items that belong in a preceeding repGroup, that's why we use the fbCurBlockData array here, in case the last item in a repGroup is in-line and thus doesn't have its own repGroup value
		//ONLY original non-replicated inputs are checked for repGroup
		if($fbCurBlockData['repGroup'] && strpos($fbID,'r')===false){#error_log('rep fbID: '.$fbID);
			$fbRepCondItems['repGroups'][$fbCurBlockData['repGroup'].'_']['fbIDs'][]=$fbID;
			$fbRepCondItems['repGroups'][$fbCurBlockData['repGroup'].'_']['rIDs'][]=$fb['rID'];
			#if($fb['dispCond']){$fbRepCondItems['repGroups'][$fbCurBlockData['repGroup'].'_']['dispCond'][]=$fbID;}
			if($fbCurBlockData['dispCond']){$fbRepCondItems['repGroups'][$fbCurBlockData['repGroup'].'_']['dispCond'][]=$fbID;} //again, use fbCurBlockData when checking repGroup to include any in-line items which dont have their own dispCond value
		}
	}
	if(!$repGroupSetupOnly){
		//if replicated values have been supplied, update the fInputs array to place those values in the proper location in the form - after the last item in the current repGroup
		foreach($fbRepCondItems['repGroups'] as $rpGpID => $rpGps){
			$fbInsert=array();
			//7-30-21 updated for NFI - CUSTOM FORM SUBMISSION DATA MAY NOT CONTAIN ALL INPUTS SPECIFIED IN FORM SETUP - so can't rely on just the LAST input for the repGroup set in the admin setup. 
			//example - OT2 is REMOVED for NFI reports, whereas it exists for DOCC reports - this is the last repGroup input, but it won't exist in NFI submissions - SO must loop through to find the last CURRENTLY USED input for the form
			$kOffset=false; #errorLogArray($rpGps['fbIDs']);
			for($ix=count($rpGps['fbIDs'])-1;$ix>=0;$ix--){#error_log($ix);
				$rpGpLastItm=$rpGps['fbIDs'][$ix];#error_log($rpGps['fbIDs'][$ix]);
				if(array_key_exists('rID_'.$rpGps['fbIDs'][$ix],$reqVars)){
					if($kOffset=array_search($rpGpLastItm,array_keys($fInputs))){#error_log('key offset found: '.$kOffset);
						break;
					}
				}
			}
			#$rpGpLastItm=$rpGps['fbIDs'][count($rpGps['fbIDs'])-1]; error_log('1 - rpGpLastItm: '.$rpGpLastItm);
			#if($kOffset=array_search($rpGpLastItm,array_keys($fInputs))){ #error_log('2 - fInputs offset: '.$kOffset);
			if($kOffset!==false){	
				for($rpInc=1;$rpInc<=99;$rpInc++){ #error_log('3 - looking for: rID_'.$rpGpLastItm.'r'.$rpGpID.$rpInc.'_'); //check for up to 99 replications
					if(isset($reqVars['rID_'.$rpGpLastItm.'r'.$rpGpID.$rpInc.'_'])){ #error_log('4 - reqVars val found: rID_'.$rpGpLastItm.'r'.$rpGpID.$rpInc); //check for hidden rID_x value, which will always be set for replicate groups, even if no inputs were used 
						foreach($rpGps['fbIDs'] as $rpGp){ #error_log('5 - '.$rpGp.'r'.$rpGpID.$rpInc.'_ is using setup from: '.$rpGp);
							if(!array_key_exists($rpGp.'r'.$rpGpID.$rpInc.'_',$fInputs)){ #error_log('6 - key doesnt already exist so add it'); //only add to fInputs if this key does not already exist there
								$fbInsert[$rpGp.'r'.$rpGpID.$rpInc.'_']=$fInputs[$rpGp]; #error_log('adding for '.$rpGp);
								if($reqVars['rID_'.$rpGp.'r'.$rpGpID.$rpInc.'_']){ //insert modified rID into the fbInsert data if available in reqVars
									$fbInsert[$rpGp.'r'.$rpGpID.$rpInc.'_']['rID']=$reqVars['rID_'.$rpGp.'r'.$rpGpID.$rpInc.'_'];
								} 
                        //2-12-26 NFI mileage add-stop -> if a .fbRepInc DOM element exists in a replicated item question, increment that element
                        if(!empty($fbInsert[$rpGp.'r'.$rpGpID.$rpInc.'_']['question']) && strpos($fbInsert[$rpGp.'r'.$rpGpID.$rpInc.'_']['question'],"fbRepInc")!==false){
                           $qs1=explode('fbRepInc">',$fbInsert[$rpGp.'r'.$rpGpID.$rpInc.'_']['question'],2);
                           $qs2=explode('<',$qs1[1],2);
                           $fbInsert[$rpGp.'r'.$rpGpID.$rpInc.'_']['question']=$qs1[0].'fbRepInc">'.(intval($qs2[0])+$rpInc).'<'.$qs2[1];
                           #error_log($fbInsert[$rpGp.'r'.$rpGpID.$rpInc.'_']['question']);error_log($rpInc);
                        }
							}
						}
					}
				}
				//if new replication values were found for the current rep group, splice them into the fInputs array
				if(count($fbInsert)>0){
					$fInputs=array_merge(array_slice($fInputs, 0, $kOffset+1), $fbInsert, array_slice($fInputs, $kOffset+1));
				}
			}
		}
		//check for conditional item visibility, including any added replicated sections
      #errorLogArray($fInputs);
		foreach($fInputs as $fbID => $fb){
			fbCheckItemVisible($fInputs,$fbID,$fbRepCondItems);
		}
	}
	//return whatever repGroup and conditionalVisible data was generated
	return $repGroupSetupOnly?$fbRepCondItems['repGroups']:array($fInputs,$fbRepCondItems); 	
}

function fbRetrieveSubmission($rt='edit'){#error_log('fbRetrieveSubmission, rt: '.$rt);
	global $pData, $rData, $savedData, $submitData, $savedAssocByID, $reqVars, $fInputs, $fbPmtInputs, $alert, $formTypeTitle, $fPwd, $frPwd, $acctID, $fbRecAcctID, $pv, $submitTitle, $fSubmitDB, $customProcess;
	//get saved submission record, reset reqVars, and unserialize saved data for repopulating reqVars 
	$savedAssocByID=array(); $reqVars=array();
	//if a frPwd value was provided, there should only be one record retrieved, so set fPwd=$frPwd for use in additional scripts below
	//NOTE this should be set AFTER processing any code that controls record updates, since frPwd should NEVER be accidentally used for updating - only fPwd
	if($frPwd){$fPwd=$frPwd;}
   $fmQ="SELECT * FROM `".$fSubmitDB."` WHERE `pswd`='".escapeString($fPwd?$fPwd:$frPwd)."'".(!$acctID&&!$fbRecAcctID?"":" AND (".($acctID?"`acctID`='".$acctID."'":"").($acctID&&$fbRecAcctID?" OR ":"").($fbRecAcctID?"`acctID`='".$fbRecAcctID."'":"").")")." LIMIT 1"; #error_log($fmQ);
	if(!$rData=processDB('queryAssoc',$fmQ)){
		$alert.='<p class="fbAlert">Sorry, the '.$formTypeTitle.' access code <strong>'.$fPwd.'</strong> was not found.</p>'; $frPwd=$fPwd=""; $rData=array(); //also clear the fPwd
      if($customProcess){fb_custom_process('rDataInitSetup');} //10-30-23 MAS - run the rDataInitSetup step even without retrieving any rData, as there may be other customizations needed for a blank form happening in this step
	}else{
		if($rData['draft']&&$submitTitle=='Resubmit'){$submitTitle='Submit';} //submit button title - update if needed for draft saved forms
		if($customProcess){fb_custom_process('rDataInitSetup');} //if custom processing is available for this form, include that processing step here
		//dont allow editing submitted posts if not draft or post draft edit not enabled
		if($rt=='edit' && !$rData['draft'] && !$pData['editPostSubmit'] && !$pv){
			$alert.='<p class="fbAlert">Sorry, this '.$formTypeTitle.' has already been submitted and cannot be edited.</p>'; $frPwd=$fPwd=""; //also clear the fPwd
		}else{
			//unpack saved values and move then into reqVars
			//11-23-20 prepopulate the $reqVars array with any exisitng payment data for use below
			foreach($fbPmtInputs as $fbVar => $dbCol){$reqVars[$fbVar]=$rData[$dbCol];} 
			//unserialize rData[data] after possible custom processing on rData array
			if(accessData('formBuilderEncryptAll') && /*$pData['encryptAll'] &&*/ $rData['data']!='' && substr($rData['data'],0,2)!='a:'){#error_log('decrypt data, encryptCipher: '.$pData['encryptCipher']);
            $rData['data']=decryptData(accessData('encstr'),$rData['data'],0,($pData['encryptCipher']??"")); //3-27-26 SMEI - added for custom (not sitewide) encryption cipher usage
         }
			//create an array of answer data based NOT on the current form ordering ($fbID) BUT rather on the individual input rID so we're sure to match data with inputs
			$savedData=unserialize($rData['data'],['allowed_classes'=>false]); if(empty($savedData)){$savedData=array();}
         if($rt=='retData'){return $savedData;}
			//populate the $submitData array for post submission payment setup - needed to populate the receipt and alert emails
			if($rt=='pmtpost' && !$submitData){$submitData=unserialize($rData['data'],['allowed_classes'=>false]);}
			foreach($savedData as $fbID => $fbSaved){ #error_log('saved fbID: '.$fbID.', saved rID: '.$fbSaved['rID'].', saved ans: '.$fbSaved['a'][0]);
				$savedAssocByID[$fbSaved['rID'].'_']=$fbSaved;
				$savedAssocByID[$fbSaved['rID'].'_']['fbID']=$fbID;//retain original fbID for possible use below in finding and setting up replicated content
			} 
			//get the current replication groups for this form, if any
			$fbCurRepGroups=fbSetupRepCondData($fInputs,array(),1); #errorLogArray($savedAssocByID);
			//setup array to hold repGroups that have already been proceed below, so we only go once through the setup
			$repGroupsSet=array();
			//cycle through all $fInputs entries and look for saved values for each input - creating new ordering fbID values if needed for saved items if their placement has been rearranged in the current admin form setup
			foreach($fInputs as $fbID => $fb){
				fbSetupReqVars($fbID,$fb,$savedAssocByID,$reqVars);
				//check to see if the current fbID is the end of a repGroup - checking by rID since order could have changed
				foreach($fbCurRepGroups as $rpGpID => $rpGps){
					#if($fb['rID']==$rpGps['rIDs'][count($rpGps['rIDs'])-1] && $savedAssocByID[$fb['rID'].'_']){ //THIS IS UNRELIABLE since last item MAY NOT APPEAR IN $savedAssocByID, so look for first match instead
					if(in_array($fb['rID'],$rpGps['rIDs']) && $savedAssocByID[$fb['rID'].'_'] && !in_array($rpGpID,$repGroupsSet)){
						$repGroupsSet[]=$rpGpID; //add the current repGroupID to the repGroupsSet array so we ONLY process this particular repGroup ONCE
						#error_log('found read-in setup for repGroup: '.$rpGpID.', checking rID: '.$fb['rID'].', using saved fbID: '.$savedAssocByID[$fb['rID'].'_']['fbID']);
						#error_log('first savedAssocByID key: '.$fb['rID'].'_r'.intval($rpGpID).'_'.$rpInc.'_');
						for($rpInc=1;$rpInc<=99;$rpInc++){
							if($savedAssocByID[$fb['rID'].'_r'.intval($rpGpID).'_'.$rpInc.'_']){
								#error_log('found replicated group: '.$fb['rID'].'_r'.intval($rpGpID).'_'.$rpInc.'_, with saved fbID: '.$savedAssocByID[$fb['rID'].'_r'.intval($rpGpID).'_'.$rpInc.'_']['fbID'].', current fbID: '.$fbID);
								for($rpSubInc=0;$rpSubInc<count($rpGps['rIDs']);$rpSubInc++){ //run through setup for each assigned input, even if empty, to set rID tracking variable
									$cRpSfx='r'.intval($rpGpID).'_'.$rpInc;
									$cRpRID=$rpGps['rIDs'][$rpSubInc].'_'.$cRpSfx;
									$cRpFbID=$rpGps['fbIDs'][$rpSubInc].$cRpSfx.'_';
									$cRpFbData=$fInputs[$rpGps['fbIDs'][$rpSubInc]];
									$cRpFbData['rID']=$cRpRID;
									#error_log('setup reqVar for cRpRID: '.$cRpRID.', cRpFbID: '.$cRpFbID.', cRpFbData[type]: '.$cRpFbData['type'].', cRpFbData[rID]: '.$cRpFbData['rID']);
									fbSetupReqVars($cRpFbID,$cRpFbData,$savedAssocByID,$reqVars);
								}
							}
						}
						break;
					}
				}
			}
			//lastly set up alerts for reloaded content
			if($frPwd){
				if($_GET['pmtcancel']){
					if(!$reqVars['fbTxnID']){
						$dRes=processDB('query',"DELETE FROM `_form_data` WHERE `id`='".escapeString($rData['id'])."' LIMIT 1"); //DONT save submissions where payment was canceled AND there is not previous txnID available (saved data will be loaded and user should re-submit)
					}
					$alert.='<p class="fbNoticeAlert">'.ucwords($formTypeTitle).' submission and payment have been canceled.</p>';
				}elseif($rt=='edit'){
					$alert.='<p class="fbSuccessAlert">Saved '.$formTypeTitle.' data loaded successfully.</p>';
				}
			}
		}
	}
}

function fbSetupInputsByID($fInputs=array()){
   global $pData;
   $formInputs=!empty($fInputs)?$fInputs:unserialize($pData['formInputs'],['allowed_classes'=>false]);
   $fInputsByID=array(); foreach($formInputs as $k => $v){$fInputsByID['_'.$v['rID']]=$v;}
   return $fInputsByID;
}

function fbSetupReqVars($fbID,$fb,&$savedAssocByID,&$reqVars){//error_log('fbSetupReqVars for '.$fb['type']);
	global $pData, $fbRadioPosAssoc, $fbPmtRound, $pdfOrPrint, $fInputs;
	$ckID='_'.$fbID; $ckRID=$fb['rID'].'_'; $type=explode(" ",$fb['type']);
	#error_log('tracking: rID_'.$fbID.': '.$fb['rID'].', ckRID: '.$ckRID.', ckID: '.$ckID.' ans: '.$savedAssocByID[$ckRID]['a'][0]);
	$reqVars['rID_'.$fbID]=$fb['rID'];//setup rID tracking variable for this input
   #if($type[0]=='Finger'){errorLogArray($savedAssocByID[$ckRID]);}

   //5-9-25 SMEI - if this is a quiz and we're keeping track of wrong answers, add answer history input for this element if its a checkbox, radio or list type
   if(!empty($savedAssocByID[$ckRID]['atk'])){$reqVars[$ckID.'_atk']=$savedAssocByID[$ckRID]['atk'];}

	if($savedAssocByID[$ckRID]['a'][0] && $savedAssocByID[$ckRID]['a'][0]!='--'){ //only repopulate reqVars if there is some saved value for this item
		//reconstruct reqVars values based on save data type
		if($type[0]=='Credit'){
			//decode and display only non-card data
			$pmtD=explode('||',$savedAssocByID[$ckRID]['a'][0]);
			$pmtD=explode('<br />',$pmtD[0]);
			foreach($pmtD as $pdt){
				if(strpos($pdt,'Amount: $')===0){$reqVars[$ckID.'_amt']=str_replace("Amount: $","",$pdt);}
				elseif(strpos($pdt,'Card: ')===0){$reqVars[$ckID.'_type']=str_replace("Card: ","",$pdt);}
				elseif(strpos($pdt,'Card Holder: ')===0){$reqVars[$ckID.'_name']=str_replace("Card Holder: ","",$pdt);}
				elseif(strpos($pdt,'Billing Addr: ')===0){$reqVars[$ckID.'_address']=str_replace("Billing Addr: ","",$pdt);}
				elseif(strpos($pdt,'Billing Zip: ')===0){$reqVars[$ckID.'_zip']=str_replace("Billing Zip: ","",$pdt);}
			}
		}elseif(strpos($type[1],'Checkbox')===0 || $type[1]=='Radio'){ #error_log('type: '.$fb['type'].', ckRID: '.$ckRID);
			//search for the selected radio button or checkbox labels in the saved data answer array, and assign when match is found
         #errorLogArray($savedAssocByID[$ckRID]);
			$selectedInc=0; $savedPosArray=$fbRadioPosAssoc && is_array($savedAssocByID[$ckRID]['apos'])?$savedAssocByID[$ckRID]['apos']:array(); 
			$txtMatches=array(); $selectMatches=array();
         for($i=1;$i<=intval($type[0]);$i++){#error_log('opt_'.$i.' val: '.$fb['opt_'.$i]);
				$optValCk=$fb['opt_'.$i]?$fb['opt_'.$i]:$i; //use opt integer placement for options that do not have a label, such as single option checkboxes
				//allow association by checkbox or radio location if allowed - useful to maintain answer association for submitted forms & quizzes if form builder titles are changed 
				$txtMatchKey=array_search($optValCk,$savedAssocByID[$ckRID]['a']); //PREFER a text match if one is found, even if checkbox/radio buttom position has changed - NOTE no convertToHTML() used here since radio/checkbox option text is NOT actually used in the form submission inputs
				$posMatchKey=array_search($i,$savedPosArray); //check for a position match - used if no text match is found
				if($txtMatchKey!==false||$posMatchKey!==false){
					if($txtMatchKey!==false){
						$txtMatchAPos=$savedPosArray[$txtMatchKey];#if($fb['rID']=='1585949522318'){error_log('txtMatchKey: '.$txtMatchKey.', txtMatchAPos: '.$txtMatchAPos);}
						if($txtMatchAPos!==false){#error_log($reqVars[$ckID.($type[1]=='Radio'?'':$txtMatchAPos)]);
							unset($reqVars[$ckID.($type[1]=='Radio'?'':$txtMatchAPos)]);
							unset($selectMatches['_'.$txtMatchAPos]);
							//array_splice($savedPosArray,$txtMatchKey,1); //remove the apos for this answer from the savedPosArray so that any later match attempt will fail
                     $savedPosArray[$txtMatchKey]=999999; //2-24-23 set current pos to an unused value - dont REMOVE the key which will mess up the 'inc' value for this answer used below
						}
					}
					#elseif($posMatchKey!==false){if($fb['rID']=='1585949522318'){error_log('posMatchKey: '.$posMatchKey);}}
					$selectMatches['_'.$i]=array('inc'=>$txtMatchKey?$txtMatchKey:$posMatchKey,'match'=>$txtMatchKey?'txt':'pos','pos'=>$i);
					$reqVars[$ckID.($type[1]=='Radio'?'':$i)]=$i;
				}
			}
			//for PDF or print output, use saved selected option title if no title text match was found
			if($pdfOrPrint){
				foreach($selectMatches as $sk => $sv){
					if($sv['match']=='pos'){//1-7-22 - if original option title has changed, use the original title on PDF output
                  $origID=explode('_'.(strpos($fbID,'_r')!==false?'r':''),$fbID); //10-14-23 make SURE to update the ORIGINAL input value, NOT any replicated value, which should rely on the original values to keep the order correct (adding replicated values here will mess up display order)
                  $fInputs[$origID[0].'_']['opt_'.$sv['pos']]=$savedAssocByID[$ckRID]['a'][$sv['inc']];
               } 
					if($fb['payments']){ //use SAVED payment value for current selection if available - THIS IS ONLY USED FOR PDF OUTPUT to keep historic pricing for selected items in place
						$reqVars[$ckID.$sv['pos'].'_pmt']=$savedAssocByID[$ckRID]['pmt'][$sv['inc']]; 
						if(!$fbPmtRound){$reqVars[$ckID.$sv['pos'].'_pmt']=number_format($reqVars[$ckID.$sv['pos'].'_pmt'],2,'.','');}
					}
				}
			}
		}elseif($type[0]=='Time'){
			//split time values into appropriate separate variables - this must come BEFORE general selector setup below
			if($fb['opt_2']=='singleList'){
				$reqVars[$ckID]=$savedAssocByID[$ckRID]['a'][0];
			}else{
				$tVars=explode(":",$savedAssocByID[$ckRID]['a'][0]);
				$reqVars[$ckID]=$tVars[0];
				$reqVars[$ckID."2"]=$tVars[1];
				if($fb['opt_1']!='hour_24'){
					$tVars=explode(" ",$tVars[1]);
					$reqVars[$ckID."2"]=$tVars[0];
					$reqVars[$ckID."3"]=$tVars[1];
				}
			}
		}elseif($type[0]=='Email'){ 
			//decrypt saved email address for display
			$reqVars[$ckID]=decryptData(accessData('encstr'),$savedAssocByID[$ckRID]['a'][0]);
      }elseif($type[0]=='Finger'){
			$reqVars[$ckID]=$savedAssocByID[$ckRID]['a'][0];
			$reqVars['fSign'.$ckID.'Size']=$savedAssocByID[$ckRID]['size']; #error_log('saved size: '.$reqVars['fSign'.$ckID.'Size']);
		}elseif($type[0]=='Phone' || $type[1]=='Line' || $type[1]=='Textbox' || $type[1]=='List' || $type[1]=='Upload' || $type[count($type)-1]=='Selector'){
			//setup all other single input values
			$reqVars[$ckID]=$savedAssocByID[$ckRID]['a'][0];
			if($savedAssocByID[$ckRID]['enc']){$reqVars[$ckID]=decryptData(accessData('encstr'),$reqVars[$ckID]);}
			if($fb['payments']){ //use SAVED payment value for current selection if available - THIS WILL ONLY BE APPLIED IF THE CURRENT SELECT OPTION TITLE IS NO LONGER AVAILABLE otherwise current option pricing will be used
				$reqVars[$ckID.'_pmt']=$savedAssocByID[$ckRID]['pmt'][0];
				if(!$fbPmtRound){$reqVars[$ckID.'_pmt']=number_format($reqVars[$ckID.'_pmt'],2,'.','');}
			} 
		}
	}
}
function fbMergeProcess($fbTxt="",$isHTML=0,$isEmail=0,$isEmailWebpage=0){#error_log('fbMergeProcess, fbTxt: '.$fbTxt.', isHTML: '.$isHTML);
	global $fPwd, $ccNonEncStr, $submitData, $pData, $reqVars, $pmtMade, $fPrc, $rData, $curTime, $customProcess, $fEditableAlertMsg, $fInputs, $fbInputsByID, $pmtType;
   if(!$fbInputsByID){$fbInputsByID=fbSetupInputsByID($fInputs);} #errorLogArray($fbInputsByID);
	$emailDisp=$isEmail||$isEmailWebpage?1:0;
   $mergeTag=accessData('formBuilderMergeTags'); 
	$fbConfMsgLink=siteHostURL().'/forms/'.$pData['id'].'?fPwd='.$fPwd.'&fPrc='.(strpos($fPrc,'emdraftmsg')!==false?'emdraftmsg':'emconfmsg');
	if(!$fbTxt){$fbTxt=($isHTML?'<p>':'').'* Your form '.(!$reqVars['fSavedAsDraft'] && $reqVars['fbSubmissionEdit']?'re-':'').'submission has been received. Thank you. *'.($isHTML?'</p>':'');}
	//replace the password stand in if needed
	$fbTxt=str_replace("#PSWD#",$fPwd,$fbTxt);
	if($customProcess){if($fbTxtTmp=fb_custom_process('mergeProcess',array('txt'=>$fbTxt))){$fbTxt=$fbTxtTmp;}}
   $contentInUserEmail=$pData['contentInUserEmail']&&$fPrc!='draft'&&empty($rData['draft'])?1:0; //4-15-26 - never include submission data in a draft save message

   if($pData['editPostSubmit']&&!$pData['editPostSubmitHideOpts']&&$fEditableAlertMsg){$fbTxt.=($isHTML||!$isEmail?'<br /><br />'.$fEditableAlertMsg:"\n\n".str_replace("<br />","\n",strip_tags($fEditableAlertMsg)));} 
   //process merge tags and/or full submission content if needed		
	if($submitData && ($mergeTag || ($contentInUserEmail && $emailDisp))){
      if($contentInUserEmail && $emailDisp){
         $fbTxt.=($isHTML?'<p class="submissionContentTitle">':"------ ").($pData['contentInUserEmailTitle']?$pData['contentInUserEmailTitle']:'Submission Information').':'.($isHTML?'</p><div class="submissionContent">':" ------\n\n");
      }
		foreach($submitData as $fbCt => $cData){//errorLogArray($cData);
			$answer=""; $origID=explode('_r',$cData['rID']); 
			//dont include credit card data
			if(strpos($cData['tp'],'Email')===0){
				$answer=$cData['a'][0]&&$cData['a'][0]!='--'?decryptData(accessData('encstr'),$cData['a'][0]):'--';
         }elseif($cData['tp']=='Finger Signature'){
				$answer='Signature Provided';
         }elseif($cData['tp']=='Finger Sketch'){
				$answer='Drawing Provided';
         }elseif(strpos($cData['tp'],'Upload')!==false){
				#$answer=$cData['a'][0]?siteHostURL().$cData['a'][0]:'';
            $answer=''; $uFiles=explode(',',$cData['a'][0]??"");
            foreach($uFiles as $uf){
               $answer.=(count($uFiles)>1?($isHTML?"<br />&bull;":"\n-").' ':'').basename($uf);
            }
         }elseif($cData['enc']==1){
				$answer='[hidden]';
			}elseif(strpos($cData['tp'],'Credit')===0){
				$answer=$ccNonEncStr?$ccNonEncStr:'[hidden]'; //show any non-sensitive (unencrypted) credit card data
			}elseif($cData['a']){#error_log($cData['rID']); #error_log($origID[0]); errorLogArray($fbInputsByID['_'.$origID[0]]);
            for($i=0;$i<count($cData['a']);$i++){
               $aData=$cData['a'][$i];
               if((!empty($aData)&&$aData!='--')||($pData['showEmptyInEmail']&&!$pData['noEmptyOutput'])){
                  $answer.=($answer||count($cData['a'])>1||strpos($cData['tp'],'Text')!==false?($isHTML?"<br />":"\n"):'').(count($cData['a'])>1?'- ':'').
                  (!empty(accessData('formBuilderItemCostFirst'))&&$fbInputsByID['_'.$origID[0]]['payments']&&$fbInputsByID['_'.$origID[0]]['pmtShow']&&$cData['pmt'][$i]?'<br /><span class="inline-pmt-amt">$'.$cData['pmt'][$i].'</span> &rsaquo; ':'').
                  ($fbInputsByID['_'.$origID[0]]['payments']&&strpos($cData['tp'],'Line')!==false?'$':'').($cData['tp']=='1 Checkbox'&&$aData=='1'?'Selected':($isHTML?nl2br($aData):$aData)).
                  (empty(accessData('formBuilderItemCostFirst'))&&$fbInputsByID['_'.$origID[0]]['payments']&&$fbInputsByID['_'.$origID[0]]['pmtShow']&&$cData['pmt'][$i]?' &rsaquo; <span class="inline-pmt-amt">$'.$cData['pmt'][$i].'</span>':'');
               }
            }
			}
         //now replace any merge tags with current answer content, even if empty - check for injected tags as well
			if($mergeTag){
            $mergeCks=array('','<span>','<em>','<strong>','<font>');
            foreach($mergeCks as $mCk){
               $fbTxt=str_replace($mergeTag.$mCk.$cData['rID'].str_replace('<','</',$mCk).$mergeTag,trim($answer),$fbTxt);
            }
         }
         //insert all submission data if requested (could be in addition to merge tags)
         if($contentInUserEmail && $emailDisp && ((!empty($answer)&&$answer!='--')||($pData['showEmptyInEmail']&&!$pData['noEmptyOutput']))){
            $fbTxt.=($isHTML?'<p class="rID_'.$origID[0].'"><strong>':'').$cData['q'].':'.($isHTML?'</strong>':'').' '.trim($answer).($isHTML?'</p>':"\n\n");
         }
		}
      if($contentInUserEmail && $emailDisp){$fbTxt.=($isHTML?'</div>':"-----------------");}//close submissionContent div container
	}
	//add payment values to email alert
	if(($pmtMade || ($rData && $rData['pmtTotal']) || ($reqVars && $reqVars['fbPmtTotal'])) && $emailDisp){
		//set appropriate variables for initial submission vs existing record lookup
      $installPmts=!empty($reqVars['fbPmtInstallType']) && !empty($reqVars['fbPmtInstallAmt']) && intval($reqVars['fbPmtInstallCt']??0)>1?1:0;
		$pSubtotal=$rData?$rData['pmtSubtotal']:$reqVars['fbPmtSubtotal'];
		$pTotal=$rData?$rData['pmtTotal']:$reqVars['fbPmtTotal'];
		$pMethod=$rData?$rData['pmtMethod']:$reqVars['fbPmtMethod'];
		#$pDate=$rData?(!empty($rData['pmtInstallStart'])&&$rData['pmtInstallStart']>$rData['pmtDate']?$rData['pmtInstallStart']:$rData['pmtDate']):$curTime;
		$pDate=$rData?($reqVars['fbPmtInstallStart']??0>$rData['pmtDate']?$reqVars['fbPmtInstallStart']:$rData['pmtDate']):$curTime;
		$pmtMethodTitle=$pMethod=='offline'&&$pData['offlinePmtTitle']?$pData['offlinePmtTitle']:accessData('pmtKeys',$pMethod);
      $fbTxt.=($isHTML?'<p class="fm_pmt_details">':"\n\n").
      (!$pSubtotal||$pTotal==$pSubtotal?'':'Subtotal: $'.$pSubtotal.($isHTML?'<br />':"\n").
      (($pData['pmtFeeAmount'] || $pData['pmtFeeFlat']) && $pData['pmtFeeAction']!='none' && empty($pData['pmtFeeHide'])?
         ($pData['pmtFeeTitle']?trim(str_replace("%amt%","",str_replace(":","",$pData['pmtFeeTitle']))):"Processing Fee").": $".number_format(floatval($pTotal)-floatval($pSubtotal),2,'.','').($isHTML?'<br />':"\n"):'')).
		($isHTML?'<strong class="fm_pmt_total">':"\n\n").$pmtType.' Total: $'.$pTotal.($isHTML?'</strong>':'').
		(!$pmtMethodTitle?'':($isHTML?'<br />':"\n").'Payment Method: '.$pmtMethodTitle).
		(!$pDate||$pMethod=='offline'?'':($isHTML?'<br />':"\n").'Payment'.($rData['pmtInstallCt']??0>1?' Installments Start':'').' Date: '.date("n/j/y",$pDate)).
      //add installment payment information
      (!$installPmts?'':($isHTML?'<br /><strong>':"\n").'Paid in '.(intval($reqVars['fbPmtInstallCt'])!=999?$reqVars['fbPmtInstallCt'].' ':'').
      $reqVars['fbPmtInstallInt'].'ly installment'.(intval($reqVars['fbPmtInstallCt'])>1?'s':'').' of $'.$reqVars['fbPmtInstallAmt'].'</strong>').
      //add Stripe user account login if available for updating payment settings - only show this in HTML based output
      ($installPmts&&$pMethod=='stripe'&&!empty($_SESSION['masterPrefs']['stripeUserAcctURL']&&$isHTML)?
         '</p><p style="padding:6px 10px;margin:0;border:1px solid #ccc;"><strong><a href="'.$_SESSION['masterPrefs']['stripeUserAcctURL'].'">&#9656; Click here</a></strong> to update your payment method or view past payments.':'').
      ($isHTML?'</p>':"\n\n");
	}
	//extra processing for HTML messages (NOT if just the confirmation message is requested, without full email container)
	if($isHTML&&$fPrc!='confmsg'){ 
		//remove any possible HTML outside of the <body> tags if this is not an email
		if(!$isEmail){
			$fbTxt=explode('<body',$fbTxt,2);
			if(count($fbTxt)>1){
				$fbTxt=explode('>',$fbTxt[1],2);
				$fbTxt=explode('</body',$fbTxt[1],2);
			}
			$fbTxt=$fbTxt[0];
		}else{ //if this is an HTML email, process enclosing HTML
			$dLinkNeeded=1;
			//check for existing direct link placeholder, and update if available
			if(strpos($fbTxt,'view_email_url')!==false){$dLinkNeeded=0;
				$fbTxt=str_replace($mergeTag.'view_email_url'.$mergeTag,$fbConfMsgLink,$fbTxt);
			}
			//wrap the message in a template if requested
         if($emTemplate=htmlEmailTemplateAvailable(accessData('formBuilderHtmlEmailTemplatePath'))){
				#$receiptTemplate=file_get_contents($_SERVER['DOCUMENT_ROOT'].accessData('formBuilderHtmlEmailTemplatePath'));
				ob_start(); include($_SERVER['DOCUMENT_ROOT'].$emTemplate); $receiptTemplate=ob_get_clean(); 
				$fbTxt=str_replace('#CONTENT#',$fbTxt,$receiptTemplate);
				$fbTxt=str_replace('#DIRECTLINK#',$fbConfMsgLink,$fbTxt);
				$fbTxt=str_replace('#TITLE#',$pData['title'],$fbTxt);
				$fbTxt=str_replace('#GRAPHIC#',$pData['myimg_1'],$fbTxt);
				#$fbTxt=str_replace('#GRAPHIC#',($pData['myimg_1']?'<img src="'.$pData['myimg_1'].'" />':''),$fbTxt);
				#$fbTxt=str_replace('</head>','<meta name="format-detection" content="telephone=no" /></head>',$fbTxt);
			}
			if(strpos($fbTxt,'<html')===false){ //if not a complete HTML page, add enclosing header and html wrapper tags
				//add a direct link if one has not been added yet
				ob_start(); #$pData['custEmBkgd']='#ccc'; ?>
				<!DOCTYPE html>
				<html>
					<head>
						<meta charset="utf-8">
						<meta name="viewport" content="width=device-width, initial-scale=1.0">
                  <meta name="format-detection" content="telephone=no" />
						<style type="text/css">
							<?php include($_SERVER['DOCUMENT_ROOT'].(accessData('formBuilderEditorCSS',1)?accessData('formBuilderEditorCSS',1):accessData('HTMLcontentCSS'))); ?>
							<?php if($pData['custEmBkgd']){ ?>html,body{background:<?php print (strpos($pData['custEmBkgd'],'#')===false?'#':'').$pData['custEmBkgd']; ?>;}<?php } ?>
						</style>
					</head>
					<body>
						<?php if($dLinkNeeded&&accessData('formBuilderEmailViewAsPageLink')){print "\n".'<div class="emailwebviewlink" style="text-align:center;font-size:9px;line-height:1em;padding:5px 0px 5px 0px;">'.
						($isEmailWebpage?'&nbsp;':'<a href="'.$fbConfMsgLink.'" style="text-decoration:none;">view as a webpage</a>').'</div>'."\n";} ?>
						<div class="editor_body" style="max-width:<?php print ($pData['custEmWidth']?$pData['custEmWidth']:(accessData('formBuilderHtmlWidth')?accessData('formBuilderHtmlWidth'):600)); ?>px;margin:0 auto 15px auto;padding:15px;">
							<?php print $fbTxt; ?>
						</div>
					</body>
				</html>
				<?php $fbTxt=ob_get_clean(); #print $fbTxt;exit;
			}
		}
		//finally, remove any linebreaks if this is HTML - they will be converted to <br /> in other places if we dont
		if(!$isEmail){$fbTxt=str_replace("\n","",str_replace("\r\n","",trim($fbTxt)));}
		else{$fbTxt=prepEmailContent($fbTxt,0);}
	}
	//return processed content
	return $fbTxt; 
}
			
function fbEmailDataSetup(){
   global $pData;
   #$adminEm=accessData('liveServer')?($pData['submitEmail']?decryptData(accessData('encstr'),$pData['submitEmail']):clientData("mailTo_admin")):accessData('masterEmail'); - this reroute is handled in email_setup.php script
   $adminEm=$pData['submitEmail']?decryptData(accessData('encstr'),$pData['submitEmail']):clientData("mailTo_admin"); #error_log('admin recip: '.$adminEm);
   $senderEm=$pData['senderEmail']?decryptData(accessData('encstr'),$pData['senderEmail']):clientData("mailFrom_def");
   $replyToEm=$pData['replyToEmail']?decryptData(accessData('encstr'),$pData['replyToEmail']):$senderEm;
   $emTitle=trim(convertFromHTML($pData["title"],'UTF-8')); //force UTF-8 for this title conversion
   return array('admin'=>$adminEm,'sender'=>$senderEm,'replyto'=>$replyToEm,'title'=>$emTitle);
}		

function fbDraftText($isHTML=0){
   global $pData, $fPwd, $fPrc, $standardFormURL, $formTypeTitle;
   $br=!$isHTML?"\n\n":"<br /><br />";
   $draftURL=$standardFormURL."?pv=1&frPwd=".$fPwd.($pData['usrAcctOneSubmission']&&!empty($_SESSION['usract']['id'])?"&acctID=".$_SESSION['usract']['id']:"");
   if($isHTML){$draftURL='<a href="'.$draftURL.'">'.$draftURL.'</a>';}
   $draftLink=$br."You can access your saved ".$formTypeTitle." anytime here: ".$br.$draftURL;
   if(strpos($fPrc,'emdraftmsg')!==false && !empty($pData['draftReminderTxt'])){
      $ret=$pData['draftReminderTxt'];
      if(strpos($ret,'%%draftform%%')!==false){$ret=str_replace('%%draftform%%',$draftURL,$ret);}else{$ret.=$draftLink;}
   }else{
      $ret="This is a courtesy reminder that you have saved the ".$pData["title"].(!$pData['quiz'] && !$pData['survey'] && stripos($pData["title"],' form')===false?' '.$formTypeTitle:'')." on ".$_SERVER['HTTP_HOST']." as a draft.".$draftLink;
      /*if($pData['usrAcctOneSubmission']&&!empty($_SESSION['usract']['id'])){
         $ret.=$br."You may access your saved ".$formTypeTitle." anytime here: ".$standardFormURL."?pv=1&frPwd=".$fPwd."&acctID=".$_SESSION['usract']['id'].$br;
      }else{
         $ret.=$br."You may access your saved ".$formTypeTitle." anytime by entering the following code in the \"Saved ".ucwords($formTypeTitle)." Access Code\" field on the ".
         $pData["title"].(!$pData['quiz'] && !$pData['survey'] && strpos($pData["title"],' form')===false?' form':'')." page.\n\nAccess Code: ".$fPwd."\n\nForm URL: ".$standardFormURL.$br;
      }*/
   }

   return $ret;
}
//4-15-26 - updated for TLC HR -- 9-15-36 added submit & draft fPrc to trigger send - this absence was a mistake from 4-15-26 TLC update, preventing normal submission user alerts
function fbSendUserConfEmail($fUsrEmail=""){ #error_log('fbSendUserConfEmail called');
   global $pData, $rData, $pmtMade, $fPrc, $fPwd, $standardFormURL, $curURLNoVars, $curURLNoVarsFull, $fmContent, $formTypeTitle, $fbUserEmailPrepend, $fbUserEmailAppend, $customProcess, $pmtType;
   #error_log('rData:');errorLogArray($rData);
   $msgSend=strpos($fPrc,'send')!==false||$fPrc=='submit'||$fPrc=='draft'||$fPrc=='pmtpostok'?1:0; #error_log('fPrc: '.$fPrc.', msgSend: '.$msgSend); //9-15-26 UPDATED msgSend value 
   $isHTML=accessData('formBuilderHtmlEmailMsg')||strpos($fPrc,'msg')!==false?1:0;
   $draftMsg=strpos($fPrc,'emdraftmsg')!==false||$fPrc=='draft'||!empty($rData['draft'])?1:0;
   $msgTxt=$draftMsg?fbDraftText($isHTML):($pData['submitOKtxtEm']?$pData['submitOKtxtEm']:$pData['submitOKtxt']);
   $confEmMsg=fbMergeProcess($msgTxt,$isHTML,1,!$msgSend);
   if(!$msgSend){return $confEmMsg;}
   
   if(!$fUsrEmail){$fUsrEmail=$rData['eAdd']?decryptData(accessData('encstr'),$rData['eAdd']):"";if(!$fUsrEmail){return false;}}
   $altRecipEmail=!$customProcess?"":fb_custom_process('userEmailRecip',array('recip'=>$fUsrEmail)); //check for any changes to the user recipient email address or list - 2-15-23 - TLC HR
	$fbEmSetup=fbEmailDataSetup(); //setup general email reply and admin recipient data
   //send a submission alert to the specified email address - 9-15-26 Cavcom added $pData['customConfTitle']
   $GLOBALS['Subject']=!empty($pData['customConfTitle'])?$pData['customConfTitle']:($fbEmSetup['title']." : ".($pmtMade?$pmtType.($rData['pmtInstallCt']??0>0?' Setup':''):($fPrc=='draft'||!empty($rData['draft'])?"Saved Draft":"Submission"))." ".(strpos($fPrc,'emdraftmsg')!==false?"Reminder":"Confirmation"));
   $GLOBALS['Sender']=$fbEmSetup['sender'];
   $GLOBALS['ReplyTo']=$fbEmSetup['replyto'];
   $GLOBALS['Recipient']=$altRecipEmail?$altRecipEmail:$fUsrEmail; #error_log('conf recipients: '.$GLOBALS['Recipient']);

   $GLOBALS['htmlMsg']=$isHTML?$confEmMsg:"";
   $GLOBALS['Message']=$isHTML?html2PlainText($confEmMsg,1):$confEmMsg;
   if($fbUserEmailPrepend){$GLOBALS['Message']=$fbUserEmailPrepend."\n".$GLOBALS['Message'];} //add extra email content if available - setup for NFI portal
   if($fbUserEmailAppend){$GLOBALS['Message'].=$fbUserEmailAppend;} //add extra email content if available - setup for NFI portal
   /*$GLOBALS['Message']="";$GLOBALS['htmlMsg']=""; //reset message values for user confirmation
   if($fPrc=='draft'||!empty($rData['draft'])){ //draft messages are entirely preset
      $GLOBALS['htmlMsg']=fbDraftText();
      $GLOBALS['Message']=html2PlainText($GLOBALS['htmlMsg'],1);
   }else{
      //process email confirmation content
      $confEmMsg=fbMergeProcess(($pData['submitOKtxtEm']?$pData['submitOKtxtEm']:$pData['submitOKtxt']),(accessData('formBuilderHtmlEmailMsg')?1:0),1);
      //if the confirmation email is HTML, assume we should NOT add to its content
      if(accessData('formBuilderHtmlEmailMsg')){
         $GLOBALS['htmlMsg']=$confEmMsg;
         $GLOBALS['Message']=html2PlainText($confEmMsg,1);
      }else{
         $GLOBALS['Message']=($pmtMade||!$pData['submitOKtxtEm']?"This is a confirmation of your ".$fbEmSetup['title']." ".($pmtMade?strtolower($pmtType):'form submission').".\n\n":"").$confEmMsg;
      }
      if($fbUserEmailPrepend){$GLOBALS['Message']=$fbUserEmailPrepend."\n".$GLOBALS['Message'];} //add extra email content if available - setup for NFI portal
      if($fbUserEmailAppend){$GLOBALS['Message'].=$fbUserEmailAppend;} //add extra email content if available - setup for NFI portal
   }*/
   #error_log('subject: '.$GLOBALS['Subject']."\n\nSender: ".$GLOBALS['Sender']."\n\nReplyTo: ".$GLOBALS['ReplyTo']."\n\nRecipient: ".$GLOBALS['Recipient']."\n\nHTML Message: ".$GLOBALS['htmlMsg']."\n\nTXT Message: ".$GLOBALS['Message']);
   $msgSent=sendEmail("generalForm",accessData('liveServer')?0:1);
   if($msgSent && accessData('formBuilderDraftSendLog') && ($fPrc=='draft'||!empty($rData['draft'])) && (!empty($rData['id'])||!empty($fPwd))){
      $dftQ="UPDATE `_form_data` SET `draftRemindDate`=".time()." WHERE ".(!empty($rData['id'])?"`id`=".$rData['id']:"`pswd`='".escapeString($fPwd)."'"); error_log($dftQ);
      processDB('query',$dftQ);
   }
   return $msgSent;
}	

function fbSurveyResultsHTML($isPDF=0){#error_log('fbSurveyResultsHTML'); ## SIMILAR CODE IN _form_output.php FOR SURVEY SUBMISSIONS SPREADSHEET  # 7-5-22 MAS - added results graphing
	global $pData, $rData, $submitData;
	#error_log('pData ct: '.count($pData).', rData ct: '.count($rData).', submitData ct: '.count($submitData));
	//reset variables
	$scoreData=array(); $gpHTML=""; $gpCt=0; $gpTotal=0; $grData=array();
	$svGraph=!$pData['surveyResGraph']?'':(stripos($pData['surveyResGraph'],'Before')!==false?'before':(stripos($pData['surveyResGraph'],'After')!==false?'after':''));
	if($svGraph=='before'){$gpCt++;} //increment the group count if a graph will be prepended to the front-end of the results divs - graph will be set up below
	//create array of all scored survey questions and the answers given - both text and weight. 
	$svGroups=unserialize($pData['surveyGroups'],['allowed_classes'=>false]); 
	$gpTotal=count($svGroups);
	//NOTE - we are only going on SAVED DATA for answer values AND score groups, not current fInputs, in case the survey has been modified since this submission
	foreach($submitData as $sd){
		if(isset($sd['av'])){ //if av (answer value) exists, this is a scored item
			$scoreData[$sd['rID'].'_']=array('sg'=>$sd['sg'],'at'=>$sd['a'][0],'av'=>$sd['av'],'ts'=>$sd['ts']);
		}
	}
	//now create result groups
	foreach($svGroups as $gp){ $gpCt++;
		//reset variables
		$gpDivs=array(); $resTitle=""; $resMsg=""; $userScore=0; $topScore=0;
		//setup group scoring divs for use below
		for($i=1;$i<=intval($gp['divs']);$i++){
			$gpDivs[]=array('min'=>intval($gp['rMin_'.$i]),'max'=>intval($gp['rMax_'.$i]),'ttl'=>$gp['rTtl_'.$i],'msg'=>$gp['rMsg_'.$i]);
		}
		//calculate scores 
		switch($gp['type']){
			case 'sts': //'Survey Total Score'
			case 'gts': //'Group Total Score'
				foreach($scoreData as $sd){
					if($gp['type']=='sts' || $sd['sg']==$gp['rID']){
						$userScore+=$sd['av'];
						$topScore+=$sd['ts'];
					}
				}
			break;
			case 'svc': //'Survey Value Count'
         case 'stc': //'Survey Text Count'
				$topScore=count($scoreData); #error_log('topScore: '.$topScore);
				$avCk=trim(strval($gp['ctVal'])); //always compare string values
				foreach($scoreData as $sd){
					if(strval($sd[$gp['type']=='stc'?'at':'av'])===$avCk){$userScore++;}
				}
			break;
		}
		#error_log($gp['type'].': '.$topScore.' - '.$userScore);
		//find matching group score range content
		$userScore=ceil(100*($userScore/$topScore));
		foreach($gpDivs as $gpDiv){
			if($userScore>=$gpDiv['min'] && $userScore<=$gpDiv['max']){
				$resTitle=$gpDiv['ttl']; $resMsg=$gpDiv['msg'];
				break;
			}
		}
		//update the graphing array if needed
		if($gp['color']){
			$grData['_'.$gp['rID']]=array('color'=>$gp['color'],'title'=>$gp['title'],'userScore'=>$userScore,'topScore'=>$topScore);
		}
		//populate score display
		$gpHTML.='<div id="fbSvResGroup_'.$gpCt.'" class="fbSvResGroup"'.($gpCt>1&&!$isPDF?' style="display:none;"':'').'>'.
		'<div class="fbSvResIntro">'.($gp['title']?'<h3>'.str_replace('#score#',$userScore.'%',nl2br($gp['title'])).'</h3>':'').($gp['desc']?'<p>'.str_replace('#score#',$userScore.'%',nl2br($gp['desc'])).'</p>':'').'</div>'.
		'<div class="fbSvResScore">'.($resTitle?'<div>'.str_replace('#score#',$userScore.'%',nl2br($resTitle)).'</div>':'').($resMsg?'<p>'.str_replace('#score#',$userScore.'%',nl2br($resMsg)).'</p>':'').'</div>'.
		'</div>';
	}

	//add a results graph if requested
	if($svGraph){$gpTotal++;
		//BAR LENGTH CALC -> current score percent minus lowest display percent shown divided by total percent spread shown + 1 additional division length (since divs go past highest display div by 1)
		//calculate bar graph range
		$grMin=100; $grMax=0; $grDivs=0; $grHTML=""; $uMin=100; $uMax=0;
		foreach($grData as $gr){
			if($gr['userScore']<$uMin){$uMin=$gr['userScore'];}
			if($gr['userScore']>$uMax){$uMax=$gr['userScore'];}
			if($gr['userScore']<$grMin){$grMin=floor($gr['userScore']/5)*5;}
			if($gr['userScore']>$grMax){$grMax=ceil($gr['userScore']/5)*5;}
		}
		if($grMin>5 && $uMin-$grMin<3){$grMin-=5;}
		$grDivs=(($grMax-$grMin)/5)+1;
		if($grDivs<4 && $grMin>5){$grMin-=5;$grDivs++;}
		if($grDivs<4 && $grMax<100){$grMax+=5;$grDivs++;}
		foreach($grData as $gr){
			$grHTML.='<tr>
				<td valign="middle" class="fbSvGraphRowTtl">'.$gr['title'].'</td>
				<td valign="middle" class="fbSvGraphRowBar"><div style="background:#'.$gr['color'].';width:'.((($gr['userScore']-$grMin)/($grDivs*5))*100).'%;"></div><span>'.$gr['userScore'].'%</span></td>
			</tr>';
		}	
		$grHTML.='<tr>
			<td valign="middle" class="fbSvGraphCountL">&nbsp;</td>
			<td valign="middle" class="fbSvGraphCountR">
				<table style="width:100%;">
					<tr>';
					for($i=0;$i<$grDivs;$i++){
						$grHTML.='<td class="fbSvGraphCountTD" style="width:'.(100/$grDivs).'%;">'.($grMin+($i*5)).'%</td>';
					}
					$grHTML.='
					</tr>
				</table>
			</td>
		</tr>';

		$grHTML='<div id="fbSvResGroup_'.($svGraph=='before'?'1':$gpTotal).'" class="fbSvResGroup"'.(!$isPDF&&$svGraph!='before'?' style="display:none;"':'').'>'.
		($pData['surveyResGraphTitle']?'<div class="fbSvResIntro"><h3>'.$pData['surveyResGraphTitle'].'</h3></div>':'').'<div class="fbSvGraphDiv"><table cellspacing="0" border="0" style="width:100%;">'.$grHTML.'</table></div></div>';
		if($svGraph=='before'){$gpHTML=$grHTML.$gpHTML;}else{$gpHTML.=$grHTML;} //prepend or append graph
	}

	//if a closing statement was included for this survey, add an additional group frame for its display
	if($pData['surveyResConclude']){$gpTotal++;
		$gpHTML.='<div id="fbSvResGroup_'.$gpTotal.'" class="fbSvResGroup"'.(!$isPDF?' style="display:none;"':'').'><div>'.nl2br($pData['surveyResConclude']).'</div></div>';
	}
	return array($gpHTML, $gpTotal);
}
 
//generate either an email confirmation message preview with no user data, or show a specific message for a specific user submission
if(!$alert && ($fPrc=='emconfmsgsend'||$fPrc=='emconfmsg'||$fPrc=='confmsg'||$fPrc=='emdraftmsgsend'||$fPrc=='emdraftmsg'||$fSvRes)){ //also use this to pick up submission data for survey results display or PDF/print output
   $emNoticePfx=strpos($fPrc,'confmsg')!==false?'confirmation':'draft completion reminder';
	$submitData=fbRetrieveSubmission('retData');
   $msgRet=fbSendUserConfEmail();
   print strpos($fPrc,'send')===false?$msgRet:(!empty($msgRet)?ucfirst($emNoticePfx).' email sent successfully.':'Error - unable to send '.$emNoticePfx.' email, please try again.');
   exit;
	//output email confirmation message if needed and exit
	#if($fPrc=='emconfmsg'||$fPrc=='confmsg'||$fPrc=='emdraftmsg'){print fbMergeProcess((!empty($rData['draft'])?fbDraftText():($pData['submitOKtxtEm']?$pData['submitOKtxtEm']:$pData['submitOKtxt'])),1,1,1); exit;}
	#if($fPrc=='emconfmsg'||$fPrc=='confmsg'||$fPrc=='emdraftmsg'){print fbSendUserConfEmail(); exit;}
	//output and resend the confirmation message for a specific submission - 4-15-26 TLC HR - output and send draft completion reminder message for a specific submission
   #if($fPrc=='emconfmsgsend'||$fPrc=='emdraftmsgsend'){
   #   $emNotice=$fPrc=='emconfmsgsend'?'confirmation':'draft completion reminder';
   #   print fbSendUserConfEmail()?ucfirst($emNoticePfx).' email sent successfully.':'Error - unable to send '.$emNotice.' email, please try again.';exit;
   #}
}

//begin output buffering for main form page display, pdf or print output
ob_start();

//if an alert has been generated, print it here and do not continue with the form setup below
if($alert){print $alert;}
else{

	//if we are outputting the current form to print or PDF, setup output header and styling
	if($pdfOrPrint){
      $pdfInputMaxW=720; 
    	 ?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
		<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
    	<head><title><?php print html_entity_decode($formTitle?$formTitle:$_SESSION['masterPrefs']['siteTitle'], ENT_COMPAT, 'UTF-8'); ?></title>
		<meta http-equiv="X-UA-Compatible" content="IE=7" />
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    	<base href="<?php print $siteRoot; ?>/" />
		<script type="text/javascript" src="/_js/jquery/jquery-1.8.3.min.js"></script>
		<link href="<?php print $siteRoot; ?>/_css/_content.css" rel="stylesheet" type="text/css" />
		<?php if($fPrc=='pdf'){ //need to remove all media queries from the form.css file 
			$formCSS=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/_css/'.($pData['altCSS']?$pData['altCSS']:'form').'.css'); //read in form css file - use altCSS value if provided - 5/6/22 MAS
			$formCSS=explode('@media',$formCSS,2);		
			print '<style type="text/css">'.$formCSS[0].'</style>';
		}else{ //only include jquery for print operations - not sure its needed there either
			print '<link href="'.$siteRoot.'/_css/'.($pData['altCSS']?$pData['altCSS']:'form').'.css" rel="stylesheet" type="text/css" />'; //read in form css file - use altCSS value if provided - 5/6/22 MAS
      } ?>
		<style type="text/css">
			<?php /*if($fPrc=='print' && accessData('isChrome')){ ?> @media print{body{width:576px;}} <?php }*/ #chrome seems to need a fixed width or the font sizes get bonkers when printing ?>
			html,body{background:#fff;margin:0;}
			body *{font-family: Helvetica, Arial, sans-serif !important;letter-spacing:normal!important;}
			body{padding:0px;margin:20px;background:#fff;}
			sup{font-size:.75em!important;}
			#fbPageContainerDiv{padding:0!important;margin:0!important;background:#fff;box-shadow:none!important;}
			.fbDiv{margin-bottom:12px;page-break-inside:avoid!important;}
			.fbDiv.fbDivBreak{page-break-inside:auto!important;}
			.fbInfoTxt,.fbInfoTxtBold,.fbInfoTxtItalic{padding-bottom:5px;page-break-after:avoid;}
			.fbTitle,.fbOptsEnclose{page-break-after:avoid;}
			.fbPageSplit{page-break-after:always;padding:0!important;margin:0!important;border:none!important;}
			.fbLineOutput{display:inline-block;}
			<?php if($fPrc=='pdf'||accessData('formBuilderPrintUsePdfStyles')){ 
				if($fPrc=='pdf'){print 'body{margin:36px 48px 72px 48px;}';} #setup additional PDF specific styling - BASE ON DPI=96 ?>
				
				body,div,p,.fbDiv,.fbOpts,.fbTitle,.fbInfoTxt,.fbInfoTxtBold,.fbInfoTxtItalic,.fbInfoTxtBold-Italic,.fbOptsPdf,.fbOptsPdfNoTitle,p.fbIntro,p.fbIntro span,#fbRequiredFieldsNote,
				a,span,strong,em,.fbHead,h1.fbInfoH1,h2.fbInfoH2,h3.fbInfoH3{
					line-height:normal;
					background:none;
				}
				body, div, p, a, .fbDiv, .fbOpts, .fbTitle, .fbInfoTxt, .fbInfoTxtBold, .fbInfoTxtItalic, .fbInfoTxtBold-Italic, .fbOptsPdf, p.fbIntro, p.fbIntro span, #fbRequiredFieldsNote, .fbAnsDisp, .fbPmtDisp{
					font-size:13.3px !important;
					line-height:1.26em !important;
					text-transform:none !important;
				}
				.fbAnsDisp, .fbPmtDisp{line-height:1.1em !important;}
				.fbInfoTxt, .fbInfoTxtBold, .fbInfoTxtItalic, .fbInfoTxtBold-Italic{
					font-size:.94rem !important;
				}
				.fbTitle{display:inline!important;padding-bottom:0!important;}
				.fbDiv{padding:0px !important;margin:8px 0 4px 0 !important;border:none !important;}
				.fbAnsDisp{font-style:italic !important;color:#836060 !important; margin-left:4px !important;}
				.fbCheckbox{color:#836060 !important;}
				.fbTextarea{margin-top:5px;}
				.bold,strong,.fbInfoTxtBold,.fbInfoTxtBold-Italic{font-weight:bold !important;}
				.italic,em,.fbInfoTxtItalic,.fbInfoTxtBold-Italic{font-style:italic !important;}
				.fbOptsPdf{font-size:.9rem!important;line-height:1.1rem!important;}
				.fbSelectLineBreakSpan{display:none;}
				
				.fbOptsTable{page-break-inside:avoid;}
            .fbOptsTable.fbOptsTableVertLayout{width:100%;}
				.fbOptsTable td{padding:4px 22px 4px 0px;width:218px;position:relative;}
            .fbOptsTable.fbOptsTableVertLayout td{width:100%;}
				.fbOptsTable td.lastCol{padding-right:0px;width:240px;}
				.fbOptsTable td > div{padding-left:24px;}
				.fbOptsTable td .fbCheckbox{position:absolute;left:0px;top:4px;}

				.fbOptsTable.4tblCols td{padding:4px 20px 4px 0px;width:160px;}
				.fbOptsTable.4tblCols td.lastCol{padding-right:0px;width:180px;}

            .fbRepInputHide{display:none;} /*7-15-24 - make sure PDF output obeys rep group input hide when requested
				
				#fbRequiredFieldsNote{padding-bottom:12px;}
				#fbRequiredFieldsNote span{font-size:.97rem;position:static;top:auto;margin-left:0px;line-height:normal;}
				<?php if($fPwd||$pData['hideReqNote']){ #dont include the required field notes when outputting a completed form ?>
				.fbReq, #fbRequiredFieldsNote{display:none;margin:0;pading:0;}
				<?php } ?>
				
				.fbInput{height:16px;}
				.fbSection{margin:0;padding:0;border-bottom:1px solid #aaa;height:10px;margin-bottom:11px;}
				.fbSectionReplicate{margin:0;padding:0;border-bottom:1px dotted #ccc;height:10px;margin-bottom:11px;background:none;}
				/*.fbSectionReplicate{display:none !important;}*/
				.fbBorderBottom{border-bottom:1px solid #555;}
				.fbBorderAll{border:1px solid #555;}
				
				/*base sized on PDF page width of 720px @ 96ppi*/
				.fbFull-WidthLine{width:<?php print $pdfInputMaxW; ?>px;}
				.fbLongLine{width:364px;}/*70% = 500*/
				.fbMediumLine{width:208px;}/*40% = 288*/
				.fbShortLine{width:104px;}/*20% = 144*/
				.fbTinyLine{width:42px;}/*8% = 57*/
				.fbX-LargeText, textarea.fbX-LargeText{width:<?php print $pdfInputMaxW; ?>px;height:380px;}
				.fbLargeText, textarea.fbLargeText{width:<?php print $pdfInputMaxW; ?>px;height:240px;}
				.fbMediumText, textarea.fbMediumText{width:<?php print $pdfInputMaxW; ?>px;height:120px;}
				.fbSmallText, textarea.fbSmallText{width:<?php print $pdfInputMaxW; ?>px;height:65px;}
				.fbTinyText, textarea.fbTinyText{width:<?php print $pdfInputMaxW; ?>px;height:35px;}
				
				h1.fbHead{display:block;font-size:1.8rem!important;line-height:1.3em!important;}
				h1.fbInfoH1,h2.fbInfoH2,h3.fbInfoH3,h4.fbInfoH4{padding-bottom:7px;/*page-break-after:avoid;*/}
				div.fbDivHeading1,div.fbDivHeading2,div.fbDivHeading3,div.fbDivHeading4{page-break-after:avoid;}

				h1.fbInfoH1,.fbHead{font-size:1.6rem!important;line-height:1.3em!important;background:none!important;padding:0!important;}
				h2.fbInfoH2{font-size:1.4rem!important;line-height:1.3em!important;background:none!important;padding:0!important;}
				h3.fbInfoH3{font-size:1.3rem!important;line-height:1.3em!important;background:none!important;padding:0!important;}
				h4.fbInfoH4{font-size:1.1rem!important;line-height:1.3em!important;background:none!important;padding:0!important;}
				.fbPdfHide, .fbRepRemove{display:none!important;}
				/*.fbPrefix,.fbSuffix{font-size:.9em;margin:0;color:#009900;}*/
				<?php //if a PDF output specific custom css file exists, import here - use altCSS if provided - MAS 5/6/22
				$pdfCSS=$pdfCSS?$pdfCSS:$_SERVER['DOCUMENT_ROOT'].'/_css/'.($pData['altCSS']?$pData['altCSS']:'form').'-pdf.css'; if(file_exists($pdfCSS)){print file_get_contents($pdfCSS);} 
			} //close PDF output classes ?>
			<?php if($customProcess){fb_custom_process('outputStyles');} //9-29-21 NFI - add custom header or footer HTML setup here - meant for static headers/footers ?>
        </style>
        <?php if($fPrc=='print'){ #this code fixes the iframe print output on IE browsers ?>
        <script type="text/javascript">function resizeFormFonts(){return;} // This is for non-IE 7 browsers </script>
		<!--[if gte IE 7]> 
        <style> @media print{body{zoom:100%;margin:0px;}} </style>
        <script type="text/javascript">
        //alert('IE javascript');
        function resizeFormFonts(){
        	//alert('font load');
            var myRatio=parseInt((parseInt(parent.document.body.offsetWidth)/640)*100);
            myRatio=(myRatio > 100 ? myRatio : 100);
            document.styleSheets[document.styleSheets.length-1].rules[0].style.zoom=myRatio+"%";
        }
        </script>
        <![endif]-->
      <?php } ?>
      </head>
		<body class="body_<?php print $fPrc; ?> fbID_<?php print $pData['id']; ?>"><main>
	<?php
	}else{ ### NOT GENERATING PRINT OR PDF OUTPUT - SETUP FORM DISPLAY OR SUBMISSION PROCESSING ###
		//connect to main DB or alt DB for _page_setup query
		if(!$altPgDbOpen=accessData('altTableDbCheck','connect','_page_setup')){if($altDbOpen||$altFormDataDbOpen){connectDB();}}
		$GLOBALS['formPg']=1; //make sure enclosing scripts know we're seeing a form page
		//if this form is linked from any page in the _page_setup database, then make it appear in the context of the site tree at that location
		$lRes=processDB('query',"SELECT * FROM `_page_setup` WHERE `action`='form|".$pData['id']."|_form_setup' LIMIT 1");
		if(processDB('rowCt',$lRes)>0){ //THIS AREA CHECK CODE WAS ADAPTED FROM shared_lib.php, function prepActionLink, line 1152
			$pRow=processDB('assoc',$lRes);
			$p=processOrderPos($pRow['pageOrder'],'decode',1);
			$pL1=addTrailingZeros($p[0],(accessData('structure','navDepth')*2));
			//if we are on a tier 2 or deeper page, find the parent (group) record
			if(count($p)>1){
				@$pRow2=processDB('queryAssoc',"SELECT `title`,`pageURL`,`lookupURL` FROM `_page_setup` WHERE `pageOrder`='".$pL1."'");
				$area=$pRow2['lookupURL']?$pRow2['lookupURL']:(urlPrepString($pRow2['pageURL']?$pRow2['pageURL']:$pRow2['title']));
			}
		}elseif(!@$pRow2){ //if the area was not updated above, setup page title for the current form
			$pPageTitle=$pData['title'];
			$pNavAction=$curRelURLNoVars;
		}
		//check to see if a password is required for form access
		pswdReqPgCheck('forms',$pData);
		//if we are not creating a pdf or print document, setup ssl requirements and grab the header here - if this is a payment form FORCE SSL
		if($pData['payments']||strpos($pData['formInputs'],'s:4:"type";s:18:"Credit Card Inputs";')!==false){$pData['sslReq']=1;}
		$httpsReq=$pData['sslReq']; 
		$acctReq=@$pData['loginReq']&&!$adm; //NOTE - the $adm indicates that this was opened via the admin, so do NOT require account login to view
		//connect back to current active database
		if($altFormDataDbOpen){accessData('altTableDbCheck','connect','_form_data');}
		elseif($altDbOpen){accessData('altTableDbCheck','connect','_form_setup');}
		elseif($altPgDbOpen){connectDB();}$altPgDbOpen=0;
	}

	$fInputs=!$pData['formInputs']?array():unserialize($pData['formInputs'],['allowed_classes'=>false]); //unserialize the form input data
   #error_log('frPwd: '.$frPwd.', fPwd: '.$fPwd);
	$submitTitle=$fbSubmitTitle?$fbSubmitTitle:($pData['submitTitle']?$pData['submitTitle']:($frPwd||$fPwd?($pData['resubmitTitle']?$pData['resubmitTitle']:'Resubmit'):'Submit')); //submit button title - may be updated when draft saved forms are reloaded below
	//reset the submitData and uniqueData arrays for populating below - these arrays may be pre-populated above in some cases during the pDataInitSetup step in _fb_custom.php scripts - setup for NFI employee portal
	$submitData=$submitData?$submitData:array(); 
	$uniqueData=$uniqueData?$uniqueData:array(); 
	$fUsrEmail=""; $fsvEmail=""; $fsvName=""; $fsvNameGuess=""; $fsvBizNameGuess=""; $pmtMade=0; $pmtMethod=""; //reset some string variables
   $uID=fbCurUserID(); //capture user ID if available
	#$ccNonEncStr=""; $ccEncStr=""; $pmtCkID=0; 11-23-20 NO LONGER USED - formBuilderPayments
	#error_log('fPrc: '.$fPrc.', fbInitPwd: '.$fbInitPwd);

	## 4-6-21 - DO NOT allow form re-submission via page reloads - ie, without any new information being submitted ##
   //2-23-23 REMOVED THIS in favor of ALLOWING resubmissions to proceed, and simply processing them as a record UPDATE below, since they COULD contain new data if browser back button was used to reaccess the form, and then resubmit (Chrome, perhaps others)
	#if($fPrc=='submit' /*|| $fPrc=='draft'*/){ //allowing draft resubmission to keep the draft access code visible (otherwise code would disappear and be replaced by resubmission alert)
		//NOTE if the fbInitPwd value exists AND this is an incomplete 2 step payment form, DONT SHOW the submission complete message here
	#	if($fbInitPwd){
	#		$ckSubRow=processDB('queryAssoc',"SELECT * FROM `".$fSubmitDB."` WHERE `pswd`='".escapeString($fbInitPwd)."'");
	#		if($ckSubRow && (!$ckSubRow['pmtForm']||$ckSubRow['txnID']||$ckSubRow['pmtStatus']=='sale')){$formSubmitOK=1;} //initial form submission (has $fbInitPwd value) - DONT consider pmtForm submissions complete UNLESS there is a txnID or pmtStatus==sale, meaning its done
	#	}
		//need to allow submission of previously submitted forms that are allowed resubmission 
      #if($fPwd && $fbRecTS && processDB('queryRowCt',"SELECT * FROM `".$fSubmitDB."` WHERE `pswd`='".escapeString($fPwd)."' AND `tStamp`!='".$fbRecTS."'")>0){$formSubmitOK=1;} //saved draft final submission (draft has $fbRecTS value, final submission does NOT)
		#if($fPwd && processDB('queryRowCt',"SELECT * FROM `".$fSubmitDB."` WHERE `pswd`='".escapeString($fPwd)."' AND `draft`!='1'")>0){$formSubmitOK=1;} //saved draft final submission (draft has $fbRecTS value, final submission does NOT)
	#	if($formSubmitOK){$alert.='<p class="fbSuccessAlert">This submission has already been processed.</p>';$fPrc="";}
	#}
   ###########################
	## SUBMISSION PROCESSING ##
   ###########################
   //only run the recaptch doublecheck on for first-time final submissions
   if($fPrc=='submit' && !$reqVars['fbSubmissionEdit'] && $pData['recaptcha'] && !$alert){ 
      $recapRt='post'; require_once($_SERVER['DOCUMENT_ROOT']."/_libs/recaptcha_verify.php");
      if($recapError){$alert='<p class="fbAlert">'.$recapError.'</p>';} //if the extra testing failed, alert user and exit submission process
   }

	//if the form was submitted for database entry, no alert has been thrown, and its not to print or output PDF, parse and record the data below
	if(($fPrc=='submit' || $fPrc=='draft' || $fPrc=='pmtpostok') && !$alert){
		#error_log('acctRLO: '.$reqVars['acctRLO']);
		//if the acctRLO value was provided and there is no open user account, re-login to the provided account ID for FIRST TIME submissions - setup for NFI employee portal
		if($reqVars['acctRLO'] && !$_SESSION['usract']['id']){
			$rldID=explode('||',decryptData(accessData('encstr'),$reqVars['acctRLO'])); $rldEm=trim($rldID[0]); $rldID=intval($rldID[1]);
			if($rldID && $rldEm){
				if($customProcess){$rldOK=fb_custom_process('reloginProcess',array('rldID'=>$rldID,'rldEm'=>$rldEm));} //if custom processing is available for this form, include that processing step here
				if(!$rldOK && function_exists('sessionAcctSetup')){ //if a custom account login was not used, attempt to log into a normal _usracts account
					//connect to main DB or alt DB for _usracts query
					if(!$altAcctDbOpen=accessData('altTableDbCheck','connect','_usracts')){if($altDbOpen||$altFormDataDbOpen){connectDB();}}
					if(@$rldRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".$rldID."' AND `eAdd`='".escapeString($rldEm)."' LIMIT 1")){
						sessionAcctSetup($rldRow,'',0,'');
					}
					//connect back to current active database
					if($altFormDataDbOpen){accessData('altTableDbCheck','connect','_form_data');}
					elseif($altDbOpen){accessData('altTableDbCheck','connect','_form_setup');}
					elseif($altAcctDbOpen){connectDB();}$altAcctDbOpen=0;
				}
			}
		}
		## POST FORM SUBMISSION PAYMENT COMPLETION UPDATE ##
		//11-24-20 if returning from a post-submission payment process, DO NOT attempt to submit any new form data - the form was already submitted and need only be updated
		//the paypal_PDT_IPN.php script will send the user back here once returning from payment and PDT values are verified
		//the STRIPE integration will be sent here once payment form is submitted - NOTE we ASSUME payment success first, but may update later since client side javascript has to be involved in verification process
		//header("Location: ".siteHostURL()."/forms/".$fRow['lookupURL']."?pv=1&fPrc=pmtpostok&frPwd=".$frPwd.'&txnID='.$ppArray['txn_id'].'&txnGateway=paypal&pmtStatus='.$retPmtStatus.'&pmtRep='.($tx?'PDT':'IPN'));
		if($fPrc=='pmtpostok'){#error_log("fPrc: pmtpostok");errorLogArray($reqVars);
			if(!$frPwd){$alert='<p class="fbAlert">Could not update database with with form payment - no form ID provided.</p>';}
			else{
				$reqVars['fbTxnID']=alphaNumOnly($_GET['txnID'],"\_\-",0,1,0);
				$reqVars['fbTxnGateway']=alphaNumOnly($_GET['txnGateway'],"\_\-",0,1,0);
				$reqVars['fbPmtStatus']=alphaNumOnly($_GET['pmtStatus'],"\_\-",0,1,0);
				#error_log('fb post pmt update - pmtRep: '.$_GET['pmtRep'].', txnID: '.$_GET['txnID'].', frPwd: '.$frPwd.', pmtStatus: '.$_GET['pmtStatus'].', time: '.date("n.j.y g:ia",$curTime));
            //4-12-23 BLC - check to see if this is a repeat post payment data submission - used to supress admin alert email below and skip table update since no data has changed, but HTML will still be generated in case this is a webpage reload
            $fbRepeatSubmit=0;
            if($reqVars['fbTxnID']&&$reqVars['fbPmtStatus']){ 
                                            #error_log("SELECT `id` FROM `".$fSubmitDB."` WHERE `pswd`='".escapeString($frPwd)."' AND `txnID`='".escapeString($reqVars['fbTxnID'])."' AND `pmtStatus`='".escapeString($reqVars['fbPmtStatus'])."' LIMIT 1");
               $fbRepeatSubmit=processDB('queryRowCt',"SELECT `id` FROM `".$fSubmitDB."` WHERE `pswd`='".escapeString($frPwd)."' AND `txnID`='".escapeString($reqVars['fbTxnID'])."' AND `pmtStatus`='".escapeString($reqVars['fbPmtStatus'])."' LIMIT 1");
               #error_log('fbRepeatSubmit: '.$fbRepeatSubmit);
            }
            if($fbRepeatSubmit){$subRes=1;} //4-16-23 BLC for repeat submissions, set subRes=1 to mimmick original database update with payment data
            else{ #errorLogArray($reqVars);
               //run this DB update for either PDT or IPN if using PayPal
               #$pmtDate=(intval($rData['pmtInstallStart']??0)>$curTime?intval($rData['pmtInstallStart']):$curTime);
               $qStr="UPDATE `".$fSubmitDB."` SET `txnHide`='0',`draft`='0'".#,`pmtDate`=".$pmtDate.
               ($reqVars['fbPmtStatus']?",`pmtStatus`='".escapeString($reqVars['fbPmtStatus'])."'":"").
               ($reqVars['fbTxnID']?",`txnID`='".escapeString($reqVars['fbTxnID'])."'":"").
               ($reqVars['fbTxnGateway']?",`txnGateway`='".escapeString($reqVars['fbTxnGateway'])."'":"").
               " WHERE `pswd`='".escapeString($frPwd)."' LIMIT 1"; #error_log($qStr);
               if(!$subRes=processDB('query',$qStr)){$alert='<p class="fbAlert">Could not update database with form payment.</p>';}
               else{
                  fbRetrieveSubmission('pmtpost');//unpack saved values and move then into reqVars - needed to populate the alert emails below
                  $pmtDate=($rData['pmtInstallStart']??0)>$curTime?intval($rData['pmtInstallStart']):$curTime; #error_log('start date: '.date("n/j/y",$pmtDate));
                  processDB('query',"UPDATE `".$fSubmitDB."` SET `pmtDate`=".$pmtDate); //add pmtDate here rather than above so we can use the install start date if needed (retrieved from rData via fbRetrieveSubmission function)
                  $pmtMade=1;#$pmtDate<=$curTime?1:0; //set this value if payment was successful - used below
                  $fUsrEmail=decryptData(accessData('encstr'),$rData['eAdd']);
                  $fsvName=$rData['name']; //used in the form submission alert email below
                  ## record payment in estore txn database if requested - NOTE - fbOrderID will be set the FIRST TIME THROUGH HERE and saved wtih the form data so order recording won't be triggered by a repeat visit via either IPN or PDT
                  if(!$alert && accessData('formBuilderRecordTxn') && table_exists('_estore_transactions') && !$reqVars['fbOrderID']){ 
                     $fOrderID=$_SESSION['masterPrefs']['incOrderID']?createTableIncID('_estore_transactions',8642,7,4,'F'):createIncID('F');
                     $reqVars['orderTotal']=number_format($reqVars['fbPmtTotal'],2,'.',''); //$_SESSION['masterPrefs']['wholeDollarOnly']?0:2
                     $reqVars['email']=$rData['eAdd'];
                     $fmNm=explode(' ',$rData['name'],2);
                     $reqVars['firstName']=$fmNm[0];
                     $reqVars['lastName']=$fmNm[1];
                     $reqVars['items']=array('formPmt'=>array('title'=>'Form Payment: '.$pData['title'],'itmOptID'=>'ID '.$rData['id'],'qty'=>1,'price'=>$reqVars['orderTotal'],'itemTotal'=>$reqVars['orderTotal'],'itemFinalTotal'=>$reqVars['orderTotal'],'itemNum'=>'form_'.$pData['id']));
                     $processRes=recordTransaction($reqVars['fbTxnID'],$fOrderID,$reqVars['fbPmtMethod'],"payment","form",$reqVars['fbPmtStatus']);
                     if($processRes[0]=='success'){
                        processDB('query',"UPDATE `".$fSubmitDB."` SET `orderID`='".escapeString($fOrderID)."' WHERE `pswd`='".escapeString($frPwd)."' LIMIT 1");
                     }
                     ## at this point, we'll ignore transaction recording errors since payment will have been made, and the data will be saved to the form submissions database ##
                     ## perhaps this should just trigger an admin alert email ##
                     ## if($processRes[0]!='success'){$alert='<p class="fbAlert">* '.$processRes[1].' *</p>';}
                  }
                  //at this point if this is a PayPal IPN or STRIPE webhooks update, exit the script since no HTML output is needed
                  ## 7-10-23 UPDATE - MOVE THIS EXIT FURTHER DOWN SO THAT ALERT EMAILS CAN BE GENERATED AND SENT AS NEEDED (Hudson Raiders site with IPN notification calls) ##
                  #if($_GET['pmtRep']=='IPN'||$_GET['pmtRep']=='webhook'){/*error_log('fb post pmt update pmtRep==IPN so exit');*/exit;}
               }
            }
			}
		}else{
			if(accessData('formBuilderAllowUpload')){extract($_FILES);} //ONLY extract file uploads if uploads are currently allowed in the form builder
			if($customProcess){fb_custom_process('preProcess');} //if custom processing is available for this form, include that processing step here
			
			//setup replication and conditional input data, along with any fInputs alterations to accomodate replicated data
			$fbRepCondData=fbSetupRepCondData($fInputs,$reqVars);
			$fInputs=$fbRepCondData[0];
			$fbRepCondItems=$fbRepCondData[1];
			//make SURE the inputs that were just submitted match up against the current ordering of inputs from the form setup
			//this check is needed to avoid having submitted answers flow into the wrong containers IF the form setup was modified between the time the user opens and submits the form
			$reqVarsOrig=$reqVars;
			$reqVarsNew=array();
			$ckAnswerRIDs=array();
			//get submitted order IDs for each recordID item submitted
			foreach($reqVars as $reqVarK => $reqVarV){
				if(strpos($reqVarK,'rID_')===0){$ckAnswerRIDs[$reqVarV]=str_replace('rID_','',$reqVarK);}
			}
			//now go through the current fInput order IDs and if there is a mismatch between the record IDs and order IDs from the current form setup and the submitted form inputs, reorder here
			foreach($fInputs as $fbID => $fb){
				if(array_key_exists($fb['rID'],$ckAnswerRIDs) && $ckAnswerRIDs[$fb['rID']]!=$fbID){ //error_log('order shift');
					foreach($reqVarsOrig as $reqVarK => $reqVarV){
						if(strpos($reqVarK,'_'.$ckAnswerRIDs[$fb['rID']])!==false){//error_log('update '.$reqVarK.' from '.$ckAnswerRIDs[$fb['rID']].' to '.$fbID);
							unset($reqVars[$reqVarK]);//REMOVE old value from reqVars (needed for checkbox changes where the number of answers may change)
							$newReqVarK=str_replace($ckAnswerRIDs[$fb['rID']],$fbID,$reqVarK);
							$reqVarsNew[$newReqVarK]=$reqVarV;
						}
					}
				}
			}
			//now remove the temp arrays and put any modified form data back into the reqVars array
			unset($reqVarsOrig); unset($ckAnswerRID);
			if(count($reqVarsNew)>0){$reqVars=array_merge($reqVars,$reqVarsNew);}	
			
			//cycle through all $fInputs entries and look for matching submission variables
			foreach($fInputs as $fbID => $fb){ #error_log('fbID: '.$fbID);
				//set variable to indicate if the current content is information only, or includes inputs
				$dispOnly=strpos($fb['type'],'Paragraph')!==false || strpos($fb['type'],'Heading')!==false || strpos($fb['type'],'HTML')!==false?1:0;
				//setup the submitData array info for this question and answer data - but DONT include entries that are information display only
				if(!$dispOnly){
					$submitData[$fbID]=array('q'=>$fb['question'],'a'=>array(),'apos'=>array(),'dt'=>$fb['dispType'],'tp'=>$fb['type'],'rID'=>$fb['rID']);
					$type=explode(" ",$fb['type']);
					$ckID='_'.$fbID;
					//gather received data according to input type
					/* 11-23-20 THESE CREDIT CARD INPUTS SHOULD NO LONGER BE USED - formBuilderPayments WILL be used to process payment going forward
					if($type[0]=='Credit' && $reqVars[$ckID.'_amt'] && $reqVars[$ckID.'_type'] && $reqVars[$ckID.'_num'] && $fPrc!='draft' && (!$fPwd || $fSavedAsDraft)){ 
						### HOW TO SAVE PAYMENT DATA ALREADY SUBMITTED IF EDITING A PREVIOUSLY SUBMITTED FORM?  RIGHT NOW THAT DATA IS LOST UPON RESUBMISSION ###
						//if this is a first-time full submission of this form and there is a payment to be processed, set a variable here to process the payment below once all form variables are collected
						$pmtCkID=$ckID; $pmtMethod='cc'; $pmtFbID=$fbID;
					}else*/
					if(strpos($type[1],'Checkbox')===0){
						//checkbox groups may return a number of values, depending on what was checked - so record all possible option submissions here
						for($i=1;$i<=intval($type[0]);$i++){#error_log('checkbox ckID: '.$ckID.', ct: '.$i.', reqvar: '.$reqVars[$ckID.$i].', val: '.$fb['opt_'.$reqVars[$ckID.$i]]);
							if(!empty($reqVars[$ckID.$i])){
								$svOptVal=!empty($fb['opt_'.$reqVars[$ckID.$i]])?$fb['opt_'.$reqVars[$ckID.$i]]:$reqVars[$ckID.$i]; //use actual input value if no label has been created for this checkbox item in the form setup
								$submitData[$fbID]['a'][]=$svOptVal;
								$submitData[$fbID]['apos'][]=$i;
								if($fb['payments']){$submitData[$fbID]['pmt'][]=!empty($reqVars[$ckID.$i.'_pmt'])?$reqVars[$ckID.$i.'_pmt']:$fb['opt_'.$i.'ans'];} //if a pmt input value was sent with the submission use it, otherwise default value 
							}
						}
					}elseif($type[1]=='Radio'){
						//for radio buttons, only one value will be received - use the received numeric value to find the appropriate option title for this radio button choice
						if(!empty($reqVars[$ckID])){
							$submitData[$fbID]['a'][]=$fb['opt_'.$reqVars[$ckID]];
							$submitData[$fbID]['apos'][]=intval($reqVars[$ckID]);#error_log($reqVars[$ckID]);
							if($fb['payments']){$submitData[$fbID]['pmt'][]=$reqVars[$ckID.$reqVars[$ckID].'_pmt']?$reqVars[$ckID.$reqVars[$ckID].'_pmt']:$fb['opt_'.$reqVars[$ckID].'ans'];} //if a pmt input value was sent with the submission use it, otherwise default value 
						}
					}elseif($type[0]=='Time'){
						//for time values, combine the 3 input fields into a single value - this must come BEFORE general selector setup below
						if(!empty($reqVars[$ckID])){$submitData[$fbID]['a'][]=$reqVars[$ckID].($fb['opt_2']=='singleList'?'':(':'.$reqVars[$ckID."2"].($fb['opt_1']=='hour_24'?'':' '.$reqVars[$ckID."3"])));}
					}elseif($type[count($type)-1]=='Selector'){
						//remove url encoding from select list entries - urldecode should be automatic for $_REQUEST variables
						#if(!empty($reqVars[$ckID])){$submitData[$fbID]['a'][]=urldecode($reqVars[$ckID]);}
						if(!empty($reqVars[$ckID])){$submitData[$fbID]['a'][]=$reqVars[$ckID];}
					}elseif($type[1]=='Upload'){
                  $uploadOK=1; $uploadedFiles=$reqVars[$ckID]; $newFiles=""; //setup any previously uploaded files & assume successful upload by default
                  if($type[0]=='Drag-Drop' && $reqVars['fbuMultiFileUploadsID']==$ckID && $reqVars['fbuMultiFileUploads']){ #error_log('processing uploaded files for fbID: '.$fbID.' = '.$reqVars['fbuMultiFileUploads']);
                     $newFiles=str_replace('|',',',$reqVars['fbuMultiFileUploads']); //all upload processing was handled BEFORE this point, so we know it was successful
                  }else{
                     //if a file was uploaded for the current input, process it here - possible upload types -> 'File Upload','Image Upload','Media Upload, Multiple Upload' - use site specific form upload formats if found
                     $allowedExt=$type[0]=='Image'?$_SESSION['mediaDef']['imageFormats']:($type[0]=='Media'?$_SESSION['mediaDef']['mediaFormats']:($_SESSION['mediaDef']['formUploadFormats']?$_SESSION['mediaDef']['formUploadFormats']:$_SESSION['mediaDef']['allFormats']));
                     $uploadDir=$pData['customUploadDir']?$pData['customUploadDir']:'_fm_'.($pData['lookupURL']?str_replace('-','_',$pData['lookupURL']):$pData['id']);
                     //5-17-23 MAS - added global noFileEncrypt and item noEncrypt options to prevent image uploads from being encrypted
                     $fileEnc=$pData['encryptAll']&&!$pData['noFileEncrypt']&&!$fb['noEncrypt']&&accessData('fileEncstr')?1:0; 
                     //only compress the file upload if requested
                     $GLOBALS[$ckID.'_upload__noCompress']=!accessData('formBuilderMediaCompress')&&!$pData['mediaCompress']?1:0; #error_log($ckID.', '.$ckID."__noCompress: ".$GLOBALS[$ckID."__noCompress"]);
                     #if($reqVars[$ckID]){$reqVars[$ckID.'_upload__saved']=$reqVars[$ckID];} //setup _upload__saved value for use in uploadFile function
                     //create an output version of the uploaded image if optmization is requested (will keep the image used in the layout from being too large if a really large image was uploaded)
                     $uploadReturn=uploadFile(array('keepName'=>1,'uploadName'=>0,'overwriteOK'=>0,'inputName'=>$ckID.'_upload','uploadFolder'=>$uploadDir,'createImages'=>'','allowedExt'=>$allowedExt,'useSrcFormat'=>0,'noEnlarge'=>0,'noColumnClear'=>1,'encryptFile'=>$fileEnc));
                     //if the upload was unsuccessful, show the error message aling with the upload form
                     if($uploadReturn[0]==0 && $uploadReturn[2]){$uploadOK=0; $alert.='<p class="fbAlert">File Upload Failed: '.strip_tags($uploadReturn[2],'<br>').'</p>';}
                     elseif($uploadReturn[0]==1){$newFiles=$uploadReturn[1];} //otherwise add new uploads
                  }
                  //1-21-23 NFI - if current upload process did not flag an alert, process any previous upload file deletions and prep the file list submission string
                  if($uploadOK){
                     if($uploadedFiles && ($reqVars[$ckID.'_rmv_files'] || $reqVars[$ckID.'_rmv_saved'])){
                        $svFiles=array(); $ckFiles=explode(',',$uploadedFiles); $rmFiles=explode('|',$reqVars[$ckID.'_rmv_files']); $ckInc=0;
                        foreach($ckFiles as $fl){$ckInc++;
                           if(!$reqVars[$ckID.'_rmv_saved'] && !in_array($ckInc,$rmFiles)){$svFiles[]=$fl;}
                           elseif(!$pData['noFileDelete']){removeFiles('fileSearch',$fl,0,1);/*unlink($_SERVER['DOCUMENT_ROOT'].$fl);/*error_log('remove: '.$_SERVER['DOCUMENT_ROOT'].$fl);*/}
                        }
                        $uploadedFiles=implode(',',$svFiles);
                     }
                     //set the file submission value to the combined new and existing upload strings - PREPEND any new file additions
                     $submitData[$fbID]['a'][]=$newFiles.($newFiles&&$uploadedFiles?',':'').$uploadedFiles;
                  }
					}elseif($type[0]=='Email'){
						//encrypt email addresses AND save it for separate use in the table
						if(!empty($reqVars[$ckID])){$submitData[$fbID]['a'][]=encryptData(accessData('encstr'),trim(strtolower($reqVars[$ckID])),1);} $submitData[$fbID]['enc']=1;
						//use the first email found as the form user email address, but always defer to an email input marked with "userEmail" option - also setup a variable with the unencrypted version for use in email below
						if(!$fsvEmail||$fb['opt_4']=='userEmail'){$fsvEmail=$submitData[$fbID]['a'][0];$fUsrEmail=trim(strtolower($reqVars[$ckID]));}
					#}elseif($type[0]=='Phone'){
               }elseif($type[0]=='Finger'){ //finger signature and sketch - save current drawing canvas dimensions
                  $submitData[$fbID]['a'][]=$reqVars[$ckID];
                  $submitData[$fbID]['size']=$reqVars['fSign'.$ckID.'Size']; #error_log('dimensions: '.$reqVars['fSign'.$ckID.'Size']);
               }else{
                  #if($fb['opt_3']=='numReq'){error_log($fb['rID'].":  ".$reqVars[$ckID]);}
						//for other single inputs, grab the received input value here - encrypt if requested
						if(!empty($reqVars[$ckID])){#error_log($fbID.': '.$reqVars[$ckID]);
							if($type[1]=='List'&&$fb['payments']){//1-7-22 - HODAG - save the payment value of a list selection if available
								if($reqVars[$ckID.'_pmt']){//if a pmt input value was sent with the submission use it, otherwise default value
									$submitData[$fbID]['pmt'][]=$reqVars[$ckID.'_pmt'];
								}else{
									for($i=1;$i<=intval($type[0]);$i++){
										$optVs=explode('||',$fb['opt_'.$i]);//if a select item has double pipe characters, assume the content to the left is the value and the right is for display
										if(convertFromHTML($reqVars[$ckID])==$optVs[0]){#error_log('match found');
											$submitData[$fbID]['pmt'][]=$fb['opt_'.$i.'ans'];break;
										}
									}
								}
							}
							$submitData[$fbID]['a'][]=$fb['opt_2']=='encryptReq'?encryptData(accessData('encstr'),$reqVars[$ckID]):$reqVars[$ckID];
							if($fb['opt_2']=='encryptReq'){$submitData[$fbID]['enc']=1;}
						}
						//add the current answer value to the form user name variable if required
						if($fb['opt_4']=='userName'&&strpos($fsvName,$reqVars[$ckID])===false){$fsvName.=($fsvName?" ":"").trim($reqVars[$ckID]);}
						if(!$fsvName){ //if a $fsvName value is found using the userName option above, skip this fuzzy logic 
							//if a name is found, attempt to use it - or to construct a full name from parts
							$txtCk=strtolower(trim($submitData[$fbID]['q']));
							if($txtCk){
								$isFirstLastName=strpos('name:, full name:, first:, first name:, legal first name:, first & last name:, first &amp; last name:, first and last name:, primary contact:, contact:',$txtCk);
								$isMidLastName=strpos('middle:, middle name:, middle initial:, last:, last name:, legal last name:',$txtCk);
								if(!$fsvNameGuess && $isFirstLastName!==false && $reqVars[$ckID]){$fsvNameGuess=trim($reqVars[$ckID]);}
								if($fsvNameGuess && ($isFirstLastName===false || strpos($txtCk,'last')!==false) && $isMidLastName!==false && $reqVars[$ckID]){$fsvNameGuess.=($fsvNameGuess?' ':'').trim($reqVars[$ckID]);}
								//also check for a business name, in case this is used and a personal name is not
								$isBizName=strpos('business:, business name:, business title:, title:',$txtCk);
								if($isBizName){$fsvBizNameGuess=$reqVars[$ckID];}
							}
						}
					}
					//if no answer data was added, insert a skipped symbol - NOTE THIS WILL HAVE TO BE OVERWRITTEN FOR ANY CREDIT CARD SUBMISSION DATA to be added below
					if(count($submitData[$fbID]['a'])==0){$submitData[$fbID]['a'][]='--';}
					//if this data is tagged to be unique, add it to the unique data array
					if($fb['opt_1']=='uniqueReq'){$uniqueData[$fbID]=$submitData[$fbID];}
					//if this is a scored question, record the answer score value - this ASSUMES a positional value from radio, checkboxes or select list answers
					if($fb['scored']){
						$submitData[$fbID]['av']=!$submitData[$fbID]['apos'][0]?'':$fb['opt_'.$submitData[$fbID]['apos'][0].'ans'];
						if($fb['scoreGroup']){$submitData[$fbID]['sg']=$fb['scoreGroup'];} //save score group as well if available
						//also include the highest possible score for comparison
						$topScore=0;
						for($i=1;$i<=intval($type[0]);$i++){
							$curScore=$fb['opt_'.$i.'ans']?intval($fb['opt_'.$i.'ans']):0;
							if($curScore>$topScore){$topScore=$curScore;}
						}
						$submitData[$fbID]['ts']=$topScore;
					}
               //5-9-25 SMEI - save any answer tracking data available for checkbox, radio and list items
               if(!empty($reqVars[$ckID.'_atk'])){$submitData[$fbID]['atk']=$reqVars[$ckID.'_atk'];}
				}
			}
			//after looping through all inputs, if no save name was found but a guessed name or business name was found, use that value 
			if(!$fsvName&&$fsvNameGuess){$fsvName=$fsvNameGuess;}
			if(!$fsvName&&$fsvBizNameGuess){$fsvName=$fsvBizNameGuess;}
			//if still no save name and a user account is open, use the account holder's name - IF not blocked in _form_setup -> $pData['usrAcctNoDef']
			if(!$fsvName&&!$pData['usrAcctNoDef']&&$_SESSION['usract']['id']&&$_SESSION['usract']['firstName']){$fsvName=$_SESSION['usract']['firstName'].($_SESSION['usract']['lastName']?' '.$_SESSION['usract']['lastName']:'');}
			if(!$fsvEmail&&!$pData['usrAcctNoDef']&&$_SESSION['usract']['id']&&$_SESSION['usract']['eAdd']){$fsvEmail=$_SESSION['usract']['eAdd'];$fUsrEmail=decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']);}
			//if a payment must be processed, do it here
			$subRes=0; $postProcessPmt=0; //if set to 1, payment will be processed after DB update - used for PayPal Standard & Stripe payments
			if(!$alert && $fPrc!='draft' && $reqVars['fbPmtForm'] && !$reqVars['fbTxnID']){ //continue if this is a payment form and a payment transaction ID is NOT already recorded (that would indicate payment has already been processed)
				$reqVars['fbPmtTotal']=number_format($reqVars['fbPmtTotal'],2,'.','');
				if(!floatval($reqVars['fbPmtTotal'])){ #error_log('not a number'); //if no amount is due, clear the method, status and subtotal inputs
					$reqVars['fbPmtMethod']=$reqVars['fbPmtStatus']=$reqVars['fbPmtSubtotal']=$reqVars['fbPmtTotal']=$reqVars['fbPmtDiscount']="";
				}elseif($reqVars['fbPmtMethod']=='pp'||$reqVars['fbPmtMethod']=='stripe'){ //PayPal Standard payments AND Stripe payments are processed AFTER initial database update
					$postProcessPmt=1; 
				}elseif($reqVars['fbPmtMethod']=='cc'||$reqVars['fbPmtMethod']=='eft'){ //if a live in-form gateway based payment method was selected, process here
					#############################################################################
					###### GATEWAY BASED PAYMEMT WITH FORM PAYMENT INPUTS - UPDATE NEEDED #######
					#############################################################################
					/* 11-23-20 - NO LONGER USING THE OLD FREESTANDING CC INPUTS PAYMENT SYSTEM - update this code for use with the new payment processing system
					if(!$alert && $pmtCkID && $pmtMethod){ 
						#require_once($_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/txn_functions.php'); - in _libs_inc now
						$pmtPath='form';
						$pmtStatus='sale';
						$processRes=array('success','',0); //setup default processRes values - needed if recording transaction, but no live transaction processing takes place
						$fOrderID=createIncID('F'); //create a form order ID for possible use below
						formBuilderPrepPmt($pmtCkID,$pmtMethod,$formTitle,$fsvEmail,$fsvName); //move form payment values into $reqVars for processing
						//validate payment input integrity if needed - validateCC($pmtPath="",$ckAddress=0,$ckCVV=0,$ckAmount=0)
						if($pmtMethod=='cc'){$processRes=validateCC($pmtPath,0,0,1);} //NOT validating the extra values here - if required, these will have been checked before submission
						if($processRes[0]!='success'){ //if error (returned false), return alert for bad paymet data
							$alert='<p class="fbAlert">* '.$processRes[1].' *</p>';
						}else{ //if card is OK, continue processing
							//process locally or via gateway
							if(accessData($pmtMethod.'Process')=='gateway' && accessData('formBuilderProcess'.strtoupper($pmtMethod))){
								//gatewayPmtProcess($pmtPath,$pmtMethod,$pmtStatus="",$orderID="",$txnID="",$custID="",$gwAction="",$uActID="",$args=array())
								$processRes=gatewayPmtProcess($pmtPath,$pmtMethod,$pmtStatus,$fOrderID,'','','pmtProcess',''); //should return -> array(success or error, message string, TransactionID)
								//if card process was not successful, set the alert error, otherwise set the credit card info to show a note about amount paid
								if($processRes[0]!='success'){
									$alert='<p class="fbAlert">* '.$processRes[1].' *</p>';
								}else{
									$ccNonEncStr=urldecode($reqVars[$pmtCkID.'_type'])." Pmt Processed<br />Txn ID: ".$processRes[2].(accessData('formBuilderRecordTxn')?"<br />Pmt ID: ".$fOrderID:"").
									"<br />Amount: $".$reqVars[$pmtCkID.'_amt']."<br />Card Holder: ".$reqVars[$pmtCkID.'_name'];
									$submitData[$pmtFbID]['a'][0]=$ccNonEncStr.'||'; #.sslEncode($ccEncStr) //nothing here is sensitive, so dont encode
									$pmtMade=$reqVars[$pmtCkID.'_amt']; //pmtMade variable used below
								}
							}elseif(accessData('formBuilderAllow'.strtoupper($pmtMethod)) && accessData('sslPubKeyCheck')){
								//no external script is processing this payment data, so encrypt with ssl and save if a public ssl key is available
								//NOTE that with local encrypted storage, we do allow draft or re-submitted forms to update payment data - since no live transaction is taking place
								//ALSO NOTE THAT ONLY SHORT STRINGS CAN BE SSL ENCODED - so only encode actual card data
								$ccNonEncStr=(accessData('formBuilderRecordTxn')?"Pmt ID: ".$fOrderID.'<br />':'').
								"Amount: $".$reqVars[$pmtCkID.'_amt']."<br />Card Holder: ".$reqVars[$pmtCkID.'_name']."<br />Billing Addr: ".$reqVars[$pmtCkID.'_address']."<br />Billing Zip: ".$reqVars[$pmtCkID.'_zip'];
								$ccEncStr="Card: ".urldecode($reqVars[$pmtCkID.'_type'])."<br />Num: ".$reqVars[$pmtCkID.'_num']."<br />Exp: ".$reqVars[$pmtCkID.'_expM'].'/'.$reqVars[$pmtCkID.'_expY'];
								$submitData[$pmtFbID]['a'][0]=$ccNonEncStr.'||'.sslEncode($ccEncStr); //separate non-encoded and encoded string portions with double pipes for use in decoding on output
								$pmtMade=$reqVars[$pmtCkID.'_amt']; //pmtMade variable used below
							}else{	
								//IF NO SSL PUBLIC KEY IS AVAILABLE, SIMPLY DISCARD THE CREDIT CARD INFO - TOO INSECURE TO STORE IT ANY OTHER WAY
								$submitData[$pmtFbID]['a'][0]=sslEncode('NOTE: payment data was supplied, but could not be stored securely and was discarded.');
								$alert.='<p class="fbAlert">Please note: your payment data could not be submitted.</p>';
							}
						}
						//record this transaction in the placed orders database if requested no alert was thrown
						if(!$alert && accessData('formBuilderRecordTxn') && table_exists('_estore_transactions')){
							$processRes=recordTransaction($processRes[2],$fOrderID,$pmtMethod,"payment",$pmtPath,$pmtStatus);
							## at this point, we'll ignore transaction recording errors since payment will have been made, and the data will be saved to the form submissions database ##
							## perhaps this should just trigger an admin alert email ##
							## if($processRes[0]!='success'){$alert='<p class="fbAlert">* '.$processRes[1].' *</p>';}
						}

						$pmtMade=1; //set this value if payment was successful - used below

					}*/
				}
			}
			if(!$alert && $customProcess){fb_custom_process('preUpdateDB');} //if custom processing is available for this form, include that processing step here
			//now insert the data into the database if no alert has been thrown (credit card processing is one possible source of alert error)
			if(!$alert){
				//create a $fSubmitDB table if it does not yet exist
				if(!table_exists($fSubmitDB)){
					$result=@processDB('query',"CREATE TABLE `".$fSubmitDB."` (
					`id` int(10) unsigned NOT NULL auto_increment,
					`formID` int(11) NOT NULL,
					`acctID` int(11) NOT NULL,
					`pswd` varchar(30) NOT NULL,
					`draft` tinyint(1) NOT NULL,
					`eAdd` varchar(255) NOT NULL,
					`name` varchar(255) NOT NULL,
					`inputCt` int(11) NOT NULL,
					`data` text NOT NULL,
					`unique` text NOT NULL,
					`pmtForm` tinyint(1) NOT NULL,
					`pmtDiscount` int(10) NOT NULL,
					`pmtSubtotal` varchar(10) NOT NULL,
					`pmtTotal` varchar(10) NOT NULL,
					`pmtRefund` varchar(10) NOT NULL,
					`pmtMethod` varchar(20) NOT NULL,
					`pmtStatus` varchar(40) NOT NULL,
					`pmtDate` int(11) NOT NULL,
               `processDate` int(11) NOT NULL,
					`txnID` varchar(50) NOT NULL,
					`txnGateway` varchar(30) NOT NULL,
               `pmtInstallType` VARCHAR(20) NOT NULL,
               `pmtInstallCt` int(11) NOT NULL,
               `pmtInstallInt` varchar(30) NOT NULL, 
               `pmtInstallAmt` varchar(10) NOT NULL,
               `pmtInstallStart` int(11) NOT NULL,
               `pmtInstallMinMax` INT(11) NOT NULL,
               `pmtInstallHistory` TEXT NOT NULL,
					`txnHide` tinyint(1) NOT NULL,
					`orderID` varchar(20) NOT NULL,
					`pDate` int(11) NOT NULL,
					`subDate` int(11) NOT NULL,
					`draftRemindDate` int(11) NOT NULL,
					`userIP` varchar(20) NOT NULL,
					`userAgent` varchar(255) NOT NULL,
					`tStamp` int(11) NOT NULL,
					PRIMARY KEY  (`id`)
					) ENGINE=MyISAM DEFAULT CHARSET=utf8;");
					#NOTE - if this fails, the insert operation below will also fail and the user will receive a warning
					#if(!$result){$alert='<p class="fbAlert">* We&rsquo;re sorry, your form could not be submitted at this time.<br />Please try again later.</p> *';}
				}
				//update the forms database - IF requested
				if(!$pData['saveContent'] && $fPrc!='draft'){
					$subRes=1;
				}else{
					//save quiz score data if available
					if($reqVars['fbQuizScore']){$uniqueData['quizScore']=$reqVars['fbQuizScore'];}
					//prep submission content data
					$saveSubmitData=serialize($submitData); $saveUniqueData=serialize($uniqueData);
					if($pData['encryptAll']){
						$saveSubmitData=encryptData(accessData('encstr'),$saveSubmitData,0,($pData['encryptCipher']??"")); //3-27-26 SMEI - added for custom (not sitewide) encryption cipher usage
						#$saveUniqueData=encryptData(accessData('encstr'),$saveUniqueData);
					}

					#error_log('christest fPwd: '.$fPwd.', fbInitPwd: '.$fbInitPwd.', fPrc: '.$fPrc);
               // 2-23-23 - setup insert or update routing here, which can happen for either fPwd or fbInitPwd if form is re-submitted - first check for a previously saved row
               $fbSavedRow=!$fPwd&&!$fbInitPwd?array():processDB('queryAssoc',"SELECT `id`,`draft`,`tStamp`".($reqVars['fbPmtForm']?",`txnID`":"").(accessData('formBuilderTrackSubmitDate')?",`subDate`":"")." FROM `".$fSubmitDB."` WHERE `pswd`='".escapeString($fPwd?$fPwd:$fbInitPwd)."' LIMIT 1");
               #errorLogArray($fbSavedRow);
               if(!$fbSavedRow && $fPwd){$fPwd="";} //if no row is found for the fPwd value, clear it and treat as a new submission 
					if($fbSavedRow && !$fPwd && $fbInitPwd){$fPwd=$fbInitPwd;} //if a row is found using the initPwd value, convert it to fPwd (if somehow both values exist, original fPwd is already used)
               if($fbSavedRow && $fPwd && $fPrc=='draft' && !$fbSavedRow['draft']){ //dont allow previously submitted forms to be resubmitted as draft
                  $alert.='<p class="fbAlert">This form has already been submitted, and cannot be saved as a draft.</p>';
               }else{
                  //test for repeat submissions to control email alert generation below - subDate is best test, but not available in older setups
                  #error_log('check for repeat submission, fbSavedRow: '.$fbSavedRow.',fPrc: '.$fPrc.', fbInitPwd: '.$fbInitPwd.', fbSavedRow[tStamp]: '.$fbSavedRow['tStamp'].', reqVars[fbRecTS]: '.$reqVars['fbRecTS'].', fbSavedRow[subDate]: '.$fbSavedRow['subDate']); 
                  #errorLogArray($reqVars); errorLogArray($fbSavedRow); //NFI 3-22-24 - added !$fbSavedRow['draft'] as a repeat submission condition
                  $fbRepeatDraft=$fbSavedRow && (($fPrc=='draft' && $fbSavedRow['draft'] && ($fbInitPwd || ($reqVars['fSavedAsDraft'] && $fbSavedRow['tStamp']!=$reqVars['fbRecTS']))) || ($fbSavedRow['subDate'] && $fbSavedRow['subDate']!=$reqVars['fbRecTS']))?1:0; 
                  $fbRepeatSubmit=$fbSavedRow && (($fPrc=='submit' && !$fbSavedRow['draft'] && ($fbInitPwd || ($reqVars['fSavedAsDraft'] && $fbSavedRow['tStamp']!=$reqVars['fbRecTS']))) || ($fbSavedRow['subDate'] && $fbSavedRow['subDate']!=$reqVars['fbRecTS']))?1:0; 
                  #error_log('fbRepeatDraft: '.$fbRepeatDraft.', fbRepeatSubmit: '.$fbRepeatSubmit);
                  #if($fbRepeatSubmit){error_log($_SERVER['HTTP_HOST'].' repeat submission, fPwd: '.$fPwd.', fbInitPwd: '.$fbInitPwd.', txnID: '.$fbSavedRow['txnID']);}
                  if($fbRepeatSubmit && $fbSavedRow['txnID']){ //5-25-23 BLC - if a txnID already exists, then DO NOT resubmit this form or continue on to payment (can still be reopened and updated later when not a repeat submission)
                     $subRes=1; $postProcessPmt=0; #error_log('no resubmit');
                  }else{
                     if($customProcess){fb_custom_process('preUpdateDB2');} //4-18-24 SMEI - need to have a pre update custom option AFTER fbRepeatDraft & fbRepeatSubmit are set
                     //if fPwd is set, this is a record UPDATE
                     if($fPwd){ //NOTE - we DO NOT update acctID OR tStamp (use `subDate` for this in the future) when updating a form submission UNLESS it is a draft, or going from draft to submit - only update email and name if values are available
                        $qStr="UPDATE `".$fSubmitDB."` SET ".($fsvEmail?"`eAdd`='".escapeString($fsvEmail)."',":"").($fsvName?"`name`='".escapeString($fsvName)."',":"")."`draft`='".($fPrc=='draft'||$postProcessPmt?1:0)."',";
                        $qStr.="`inputCt`='".count($submitData)."',`data`='".escapeString($saveSubmitData)."',`unique`='".escapeString($saveUniqueData)."'".($fPrc=='draft'||$reqVars['fSavedAsDraft']||$pData['tStampUpdate']?", `tStamp`='".$curTime."'":"").
                        (accessData('formBuilderCaptureUserIP')?", `userIP`='".$_SERVER['REMOTE_ADDR']."'":"").(accessData('formBuilderCaptureUserAgent')?", `userAgent`='".escapeString($_SERVER['HTTP_USER_AGENT'])."'":""). //2-23-23 TLC HR 
                        (accessData('formBuilderTrackSubmitDate')?", `subDate`='".$curTime."'":""); //2-23-23 TLC HR
                        if($reqVars['fbPmtForm'] && !$reqVars['fbTxnID']){ //add payment inputs - BUT NOT IF A txnID IS ALREADY SET FOR THIS RECORD - THAT MEANS PAYMENT HAS BEEN MADE AND IS FIXED
                           foreach($fbPmtInputs as $fbVar => $dbCol){$qStr.=",`".$dbCol."`='".escapeString($reqVars[$fbVar])."'";}
                           if($postProcessPmt){$qStr.=",`txnHide`='1'";} //hide submissions that are waiting for a transaction completion
                        }
                        $qStr.=" WHERE `pswd`='".escapeString($fPwd)."' LIMIT 1";
                     }else{ //if no fPwd value, this is a new submission
                        #$uID=fbCurUserID(); //capture user ID if available - SET ABOVE
                        $fPwd=$fbInitPwd?$fbInitPwd:fbGeneratePassword($uID); //use provided fbInitPwd value (should always be sent) or create a new password for new submissions
                        $qStr="INSERT INTO `".$fSubmitDB."` (`id`,`acctID`,`formID`,`pswd`,`eAdd`,`name`,`draft`,`inputCt`,`data`,`unique`,`tStamp`".
                        (accessData('formBuilderCaptureUserIP')?",`userIP`":"").(accessData('formBuilderCaptureUserAgent')?",`userAgent`":""). //2-23-23 TLC HR - additional data to capture for duplicate checking or troubleshooting
                        (accessData('formBuilderTrackSubmitDate')?",`subDate`":""); //2-23-23 TLC HR 
                        if($reqVars['fbPmtForm']){
                           foreach($fbPmtInputs as $fbVar => $dbCol){$qStr.=",`".$dbCol."`";}
                           if($postProcessPmt){$qStr.=",`txnHide`";} //hide submissions that are waiting for a transaction completion
                        }
                        $qStr.=") "; #`subDate`
                        $qStr.="VALUES('0','".$uID."','".$fID."','".escapeString($fPwd)."','".escapeString($fsvEmail)."','".escapeString($fsvName)."','".($fPrc=='draft'||$postProcessPmt?1:0)."','".
                        count($submitData)."','".escapeString($saveSubmitData)."','".escapeString($saveUniqueData)."','".$curTime."'".
                        (accessData('formBuilderCaptureUserIP')?",'".$_SERVER['REMOTE_ADDR']."'":"").(accessData('formBuilderCaptureUserAgent')?",'".escapeString($_SERVER['HTTP_USER_AGENT'])."'":""). //2-23-23 TLC HR 
                        (accessData('formBuilderTrackSubmitDate')?",'".$curTime."'":""); //2-23-23 TLC HR 
                        if($reqVars['fbPmtForm']){
                           foreach($fbPmtInputs as $fbVar => $dbCol){$qStr.=",'".escapeString($reqVars[$fbVar])."'";}
                           if($postProcessPmt){$qStr.=",'1'";} //hide submissions that are waiting for a transaction completion
                        }
                        $qStr.=")"; 
                        $fbInsertID=1;
                     } #error_log($qStr);
                     $subRes=processDB('query',$qStr);
                     $fbInsertID=$fbInsertID?processDB('insertID'):0; //added for MAS 11/12/18 - form 56 #error_log('fbInsertID: '.$fbInsertID);
                     //reload the user account after database update if requested - setup for MAS 10/12/18
                     if($_SESSION['usract']['id'] && accessData('formBuilderSubmitUserAcctReload')){sessionAcctSetup('reload');}
                     $fbInitPwd=""; //clear the fbInitPwd so it isn't reused on a blank form below once the submission is processed
                  }
               }
            }
			} 
		}//CLOSE the pmtpostok fPrc check for separate update processing of post-submission form payments
			
		if(!$alert){ 
			$fEditableAlertMsg=""; //reset the alert message here as this may be manipulated in the postUpdateDB custom step
			if($customProcess){fb_custom_process('postUpdateDB');} //if custom processing is available for this form, include that processing step here
			//setup some shared form submission alert text - shared by both save-as-draft and final submission but editable after submit success alerts
			//NOTE THAT DRAFT SAVE MESSAGES ARE ALWAYS SHOWN ON THE FORM PAGE AND NOT ON A NEW PAGE
			#$fEditableAlertMsg.='<p class="fbSuccessAlert fbEditableAlert">'.
			$fEditableAlertMsg.=
			($fPrc=='draft'?'Your '.$formTypeTitle.' has been saved as a draft. ':'').
			'<span class="fbSavedFormAccessNote">You may '.
			($fPrc=='draft'&&!$pData['survey']/*&&!$pData['alertAlone']*/?'continue working on your form, <br class="mobileHide" />or access':'edit or update').
			' your '.
			($fPrc=='draft'?'saved '.$formTypeTitle:'submission').
			($fPrc=='draft'/*&&!$pData['alertAlone']*/?' later':'').
			($pData['usrAcctOneSubmission']&&$uID?' here:<br /><a href="'.$curURLNoVars."?pv=1&frPwd=".$fPwd."&acctID=".$uID.'">'.$curURLNoVars."?pv=1&frPwd=".$fPwd."&acctID=".$uID.'</a><br />':
			' by entering the following code <br class="mobileHide" />in the <span style="text-decoration:underline;">Saved '.ucwords($formTypeTitle).' Access Code</span> field '.
			(!$pData['survey']&&($fPrc=='draft'||!$pData['alertAlone'])?'below: ':'on the <span style="font-style:italic;">'.$formTitle.'</span>'.(!$pData['quiz'] && !$pData['survey'] && strpos($formTitle,' form')===false?' form':'').' page.').' '.
			'<br /><span style="display:block;font-size:110%;padding:12px 0px 12px 0px;margin:0px;">Access Code: '.$fPwd.'</span>').
			(accessData('accountsActive')&&accessData('formBuilderUserAcctAssoc')&&$pData['userAcctSubShow']?'You can also access this form again via your <a href="javascript:void(0);" onclick="showPopDiv(\'ac\',\'\',\'acct\',\'overview\');">user account</a>':'').
			'</span>';#</p>
			if($customProcess){fb_custom_process('postSubmissionAlert');} //if custom processing is available for this form, include that processing step here
			#error_log('subRes: '.$subRes.', fEditableAlertMsg: '.$fEditableAlertMsg);
			//route according to submission
			if(!$subRes){
				if(!$alert){$alert.='<p class="fbAlert">We&rsquo;re sorry, your form could not be '.($fPrc=='draft'?'saved':'submitted').' at this time.<br />Please try again later.</p>';}
			}elseif($fPrc=='draft'){
				$alert.='<p class="fbSuccessAlert fbEditableAlert">'.$fEditableAlertMsg.'</p>';
			}
		}
		//send email alerts for final submission, and for draft saves as well if required - NOT if processing a post DB update payment (that is handled below)
		if(!$postProcessPmt && $subRes && ($fPrc!='draft' || $pData['draftAdminEmail'] || $pData['draftConfEmail'])){ #error_log('step 1, fbRepeatSubmit : '.$fbRepeatSubmit);
			$fUsrEmailSent=0; //reset the variable up here so it can be manipulated if needed in preEmail custom code - for SMEI
			#error_log('submitEmail init: '.decryptData(accessData('encstr'),$pData['submitEmail']));
			if($customProcess){fb_custom_process('preEmail');} //if custom processing is available for this form, include that processing step here
			//setup form sender and admin recipients 
         $fUsrEmailSend=$fUsrEmail?$fUsrEmail:($fsvEmail?decryptData(accessData('encstr'),$fsvEmail):(!empty($_SESSION['usract']['eAdd'])?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):"")); #error_log('step 2, fbRepeatSubmit : '.$fbRepeatSubmit);
			$fbEmSetup=fbEmailDataSetup(); #error_log('step 3, fbRepeatSubmit : '.$fbRepeatSubmit);
         //setup the form admin email
			if(!$fbRepeatSubmit && ($fPrc!='draft' || $pData['draftAdminEmail'])){ #error_log('step 4');
            //$uID=fbCurUserID(); SET ABOVE
				$formSubject=(accessData('formBuilderEmailSubjHideHost')?'':$_SERVER['HTTP_HOST']." : ").
				($fsvName && accessData('formBuilderEmailSubjNameFirst')?$fsvName.' - ':'').
				$fbEmSetup['title']." ".($fPrc=='draft'?"Draft Save":(!$fSavedAsDraft && $fbSubmissionEdit?'Re-':'')."Submission").
				($fsvName && !accessData('formBuilderEmailSubjNameFirst')?' - '.$fsvName:'');
            if(!empty($formSubjectCustom)){$formSubject=$formSubjectCustom;} //5-7-25 NOPAIN, add ability to setup a custom admin subject
				$GLOBALS['Subject']=$formSubject;
				$GLOBALS['Sender']=$fbEmSetup['sender'];
				$GLOBALS['ReplyTo']=$fUsrEmailSend;
				$GLOBALS['Recipient']=$fbEmSetup['admin'];
				$GLOBALS['Message']="";$GLOBALS['htmlMsg']="";
				$GLOBALS['Message']="A ".($fbSubmissionEdit?'previously '.($fSavedAsDraft || $fPrc=='draft'?'saved':'submitted'):'new')." ".$formTypeTitle." has been ".($fPrc=='draft'?"saved as a draft":(!$fSavedAsDraft && $fbSubmissionEdit?'re-':'')."submitted").".".
				"\n\n".ucwords($formTypeTitle)." Name: ".$fbEmSetup['title']."\n\n".($fPrc=='draft'?"Draft Saved":"Submitted").": ".date("n/j/y g:ia",$curTime)."\n\n".
				(!accessData('formBuilderPwdInAdminEmail')?'':(accessData('formBuilderPasswordTitle')?accessData('formBuilderPasswordTitle'):'Access Code').": ".$fPwd."\n\n").
				(/*accessData('formBuilderUserAcctAssoc')&&*/$uID?"User Acct ID: ".$uID."\n\n":"").($fsvName?"User Name: ".$fsvName."\n\n":"").
            ($fUsrEmailSend?"User Email: ".$fUsrEmailSend."\n\n":"");

            if($customProcess){$GLOBALS['Message'].=fb_custom_process('adminEmailMsg');} //3-9-24 WWITM - add extra admin messaging if needed

				//6-1-22 show score in the alert email
				if($pData['quiz'] && ($reqVars['fbQuizScore']||$uniqueData['quizScore'])){
					$quizScore=explode('|',($reqVars['fbQuizScore']?$reqVars['fbQuizScore']:$uniqueData['quizScore']));
					$GLOBALS['Message'].=ucwords($formTypeTitle).' Score: '.$quizScore[2].'% ('.$quizScore[1].' of '.$quizScore[0]." correct)\n\n";
				}
				//send a link to the PDF download version of this form
				if($pData['accessLinksInEmail']){
					$GLOBALS['Message'].="Download this ".$formTypeTitle." ".($fPrc=='draft'?"draft":"submission")." as a PDF here:\n".siteHostURL()."/frmpdf?".urlencode(base64_encode($fID."|".$fPwd))."\n\n";
				}
				//send a link to the XLS download version of this ALL submissions to this 
				if($pData['downloadAllInEmail']&&$fPrc!='draft'){
					$GLOBALS['Message'].="View all submissions here:\n".siteHostURL()."/_panels/admin/_form_output.php?fID=".$fID."&fExt=pg"."\n\n";
				}

				//setup form data for admin and/or user email alerts
				$fmContent=""; $fmPmtContent="";

				//11-23-20 if this is a payment form, include payment information ABOVE any form data - setup fmPmtContent separately since fmContent may be added to user alert email, and payment data is also added separately to those alert email in fbMergeProcess() function 
				if($reqVars['fbPmtForm']&&floatval($reqVars['fbPmtTotal'])>0){
					$pmtMethodTitle=$reqVars['fbPmtMethod']=='offline'&&$pData['offlinePmtTitle']?$pData['offlinePmtTitle']:accessData('pmtKeys',$reqVars['fbPmtMethod']);
					$fmPmtContent.="---------------------------------------\n-------------- ".ucwords($formTypeTitle)." Payment -----------\n---------------------------------------\n\n".
					$pmtType." Total: $".$reqVars['fbPmtTotal']."\n\n".
					($pmtMethodTitle?"Payment Method: ".$pmtMethodTitle."\n\n":"").
					($reqVars['fbPmtStatus']?"Payment Status: ".accessData('pmtStatus',$reqVars['fbPmtStatus'])."\n\n":"").
					($reqVars['fbTxnID']?"Transaction ID: ".$reqVars['fbTxnID']."\n\n":"").
					($_GET['pmtRep']?"Pmt Alert: ".$_GET['pmtRep']."\n\n":"");
				}

				if($pData['contentInEmail']||$pData['contentInUserEmail']){
					$fmContent.="---------------------------------------\n-------------- ".ucwords($formTypeTitle)." Data --------------\n---------------------------------------\n\n";
					## --------------------------------------- _______________________________________ ======================================= ## 
					//insert all submitted form data
					foreach($fInputs as $fbID => $fb){
                  if(strpos($fb['type'],'HTML')!==false){continue;} //nothing to report for custom HTML section
						if($fb['dispType']=='New Section'){$fmContent.="=======================================\n\n";}
						if(strpos($fb['type'],'Paragraph')!==false){//ignore paragraph data - this doesn't go in email submissions - UNLESS it begins a new section, in which case it may be intro info
							if($fb['dispType']=='New Section'){$fmContent.="## ".strip_tags($fb['question'])." ##\n\n";}
						}elseif(strpos($fb['type'],'Heading')!==false){ //INCLUDE SECTION TITLES IN EMAIL CONTENT
							$fmContent.="### ".strip_tags($fb['question'])." ###\n\n";
						}else{
							$answer="";
							$cData=$submitData[$fbID]; #$origID=explode('_r',$cData['rID']);
							//dont include credit card data
							if(strpos($cData['tp'],'Email')===0){
								$answer=$cData['a'][0]&&$cData['a'][0]!='--'?decryptData(accessData('encstr'),$cData['a'][0]):'--';
							}elseif($cData['enc']==1){
								$answer='-- not available via email --';
							}elseif(strpos($cData['tp'],'Credit')===0){
								//show any non-sensitive (unencrypted) credit card data
								$answer=$ccNonEncStr?"\n".str_replace('<br />',"\n",$ccNonEncStr):": -- not available via email --";
							}elseif(strpos($cData['tp'],'Upload')!==false){
                        #error_log('pData[showEmailUploadLinks]: '.$pData['showEmailUploadLinks']);
                        $cData['q']=str_ireplace('upload ','',str_ireplace('add ','',$cData['q'])); //remove "upload" from upload input description for email alert
								$fbUploads=$cData['a'][0]&&$cData['a'][0]!='--'?explode(',',$cData['a'][0]):array(); #error_log('uploads: '.$cData['a'][0]);
                        if(accessData('formBuilderUploadCountOnly') && !$pData['showEmailUploadLinks']){//NFI - 11-11-22 want NO file links in most emails, 1-31-23 - but allow an override via pData when desired
                           $answer=count($fbUploads).' File'.(count($fbUploads)!=1?'s':'').' Uploaded';
                        }else{
                           $allUploads=[]; $uploadPfx="";
                           foreach($fbUploads as $fbUpload){
                              if(empty($uploadPfx)){$uploadPfx=dirname($fbUpload);}
                              $allUploads[]=basename($fbUpload);
                              $answer.=$fbUpload&&$fbUpload!='--'?/*(count($fbUploads)>1?*/"\n• "/*:"")*/.siteHostURL().
                              (substr($fbUpload,strlen($fbUpload)-4)=='.enc'?'/_libs/file_download.php?src='.urlencode($fbUpload):$fbUpload):'';
                           }
                           if(count($allUploads)>1){
                              $answer.="\n\nDOWNLOAD ALL:\n• ".siteHostURL().'/_libs/file_download.php?prefix='.$uploadPfx.'/&srcList='.implode('|',$allUploads);
                           }
                        }
							}elseif($fb['type']=='Finger Signature'){
								$answer=$cData['a'][0]&&$cData['a'][0]!='--'?"** Signature Provided **":'';
							}elseif($fb['type']=='Finger Sketch'){
								$answer=$cData['a'][0]&&$cData['a'][0]!='--'?"** Drawing Provided **":'';
							}elseif($cData['a']){
								#foreach($cData['a'] as $aData){$answer.=($answer?', ':'').$aData;}
								#foreach($cData['a'] as $aData){$answer.=(count($cData['a'])>1?"\n- ":"").$aData;}
                        for($i=0;$i<count($cData['a']);$i++){
                           $aData=$cData['a'][$i];
                           if((!empty($aData)&&$aData!='--')||($pData['showEmptyInEmail']&&!$pData['noEmptyOutput'])){
                              $answer.=(count($cData['a'])>1?"\n- ":"").
                              /*($fbInputsByID['_'.$origID[0]]['payments']&&strpos($cData['tp'],'Line')!==false?'$':'').*/($cData['tp']=='1 Checkbox'&&$aData=='1'?'Selected':$aData)/*.
                              ($fbInputsByID['_'.$origID[0]]['payments']&&$fbInputsByID['_'.$origID[0]]['pmtShow']&&$cData['pmt'][$i]?' - $'.$cData['pmt'][$i]:'')*/;
                           }
                        }
							}
							//AUTOMATICALLY ONLY SHOW CONDITIONAL INPUTS THAT HAVE CONTENT - OTHERWISE OBEY $pData['showEmptyInEmail'] DIRECTIVE FOR WHETHER OR NOT TO SHOW EMPTY INPUTS
							if(($answer&&$answer!='--')||($pData['showEmptyInEmail']&&!$fb['dispCond'])){
								$fmContent.=/*($cData['dt']=='In-Line'?'-> ':'').*/($cData['q']?trim(strip_tags($cData['q'])).(strpos($cData['tp'],'Credit')===0?"":": "):""); 
								$fmContent.=($fb['prefix']?$fb['prefix'].' ':'').(strpos($cData['tp'],'Textbox')!==false?"\n\n":"").$answer.($fb['suffix']?' '.$fb['suffix']:'')."\n\n";
							}
						}
					}
				}
				//remove all HTML and prep for plain text usage ## convertFromHTML($text="",$encoding="",$convertAll=0,$conformLineBreaks=0,$removeLineBreaks=0
				$fmContent=convertFromHTML(str_replace('<div','<br><div',$fmContent),'UTF-8');
				//setup admin email content
				if($pData['contentInEmail']){$GLOBALS['Message'].=$fmPmtContent.$fmContent;} 
				if($pData['saveContent']){
					if(!$pData['noAccessNotesInEmail']){ //added for MAS instructor responses on 9/20/18
						$GLOBALS['Message'].=!$pData['contentInEmail']?"\nPlease login to the website admin to access this ".$formTypeTitle." ".($fPrc=='draft'?"draft":"submission").".\n":
						"\n---------------------------------------\n\nYou can access this and other form submissions in the website admin.\n";
						if($pData['editLinkInEmail']){
							$GLOBALS['Message'].="\nYou can also EDIT this ".$formTypeTitle." ".($fPrc=='draft'?"draft":"submission")." here:\n".
							siteHostURL().'/forms/'.$pData['lookupURL'].'?pv=1&frPwd='.$fPwd.'&acctID='.$uID.'&adm=1'."\n";
						}
					}
				}
				$GLOBALS['Message'].="\n\n"; //add a final extra line feed
				//prevent the admin email from going out if requested - NOTE we don't block above since some of the message setup may be used by the user confirmation email as well
				if(!$pData['noAdminEmail']){
					if(!empty($fbAdminEmailSubject)){$GLOBALS['Subject']=$fbAdminEmailSubject;} //alternate admin alert subject option - setup for NFI portal
					if(!empty($fbAdminEmailPrepend)){$GLOBALS['Message']=$fbAdminEmailPrepend."\n".$GLOBALS['Message'];} //add extra email content if available - setup for NFI portal
					if(!empty($fbAdminEmailAppend)){$GLOBALS['Message'].=$fbAdminEmailAppend;} //add extra email content if available - setup for NFI portal
               if(!empty($fbAdminEmailHTML)||!empty(accessData('formBuilderHtmlEmailAdmin'))){$GLOBALS['htmlMsg']='<p>'.nl2br($GLOBALS['Message']).'</p>';} //12-10-24 added for NFI
					$result=sendEmail("generalForm",accessData('liveServer')?0:1); #error_log('admin email sent');
				}
			}
			//send a confirmation email to the user - if a payment was made, send a receipt to the user if an email is available - first look for an email input type, then look for any field that was labeled email
         #error_log('fbRepeatSubmit: '.$fbRepeatSubmit.', fUsrEmailSend: '.$fUsrEmailSend.', fPrc: '.$fPrc.', draftConfEmail: '.$pData['draftConfEmail']);
         #error_log('fbIframeAutoSaving: '.$fbIframeAutoSaving);
         if(!$fbRepeatSubmit && $fUsrEmailSend && ($pmtMade || ($fPrc=='submit' && $pData['confirmationEmail']) || ($fPrc=='draft' && $pData['draftConfEmail'] && !$fbIframeAutoSaving))){ #error_log('send confirmation email'); // && !$pData['editPostSubmit']
            $fUsrEmailSent=fbSendUserConfEmail($fUsrEmailSend);
			}

         //7-10-23 - MOVED FROM ABOVE allow IPN & webhook notifications to get this far so any email alerts are triggered, but exit before output of HTML since these are backend server to server notifications
         if($_GET['pmtRep']=='IPN'||$_GET['pmtRep']=='webhook'){/*error_log('fb post pmt update pmtRep==IPN so exit');*/exit;}

			## COMPLETE SUBMISSION ALERT SETUP ##
			//if this is a full submission, regardless of whether the admin alert email was sent successfully, if the database insert was successful, alert the user
			if($fPrc!='draft'){
				//process any merge tags, password replacements, etc
				$submitOKtxtDisp=fbMergeProcess($pData['submitOKtxt'],(accessData('formBuilderHtmlConfMsg')?1:0),0); #error_log('submitOKtxtDisp: '.$submitOKtxtDisp);
				//update the alert variable
				$alert.=(accessData('formBuilderHtmlConfMsg')?'<div class="fbSuccessAlertCustomHTML">':'<p class="fbSuccessAlert">').str_replace('<br /><br />','<br />',$submitOKtxtDisp).(accessData('formBuilderHtmlConfMsg')?'</div>':'</p>');
				//if quiz form, and score percentage should be shown on confirmation screen, add it here
				if($reqVars['fbQuizScore'] && $pData['qCorrectNotePDF'] && $pData['qHilightUserPDF']){
					$quizScore=explode('|',$reqVars['fbQuizScore']);
					$alert.='<p class="fbSuccessAlert"><strong>Your score: '.$quizScore[2].'% ('.$quizScore[1].' of '.$quizScore[0].' correct)</strong></p>';
				}
				#$quizScore=unserialize($rData['unique'],['allowed_classes'=>false]); $quizScore=explode('|',$quizScore['quizScore']);
				#$introHTML.='<h3 class="fbQuizScore">Quiz Score: '.$quizScore[2].'% ('.$quizScore[1].' of '.$quizScore[0].' correct)</h3>';
				
				//if the user is allowed to modify this submission later, show the access code
				#if($pData['editPostSubmit']&&!$pData['editPostSubmitHideOpts']){$alert.=$fEditableAlertMsg;} //ADDED IN fbMergeProcess
				//if an email confirmation was sent, alert the user
				if($fUsrEmail&&$fUsrEmailSent&&empty($fHideEmailSentAlert)){//9-15-26 CavCom added $fHideEmailSentAlert
					$emAlrtMsg='A '.($pmtMade?strtolower($pmtType).' '.(intval($reqVars['fbPmtInstallCt']??0)>0?'setup confirmation':'receipt'):'submission confirmation').' has been emailed to you as well.'; 
					$alert=strpos($alert,'<p class="fbSuccessAlert">')!==false?str_replace('</p>','<br />'.$emAlrtMsg.'</p>',$alert):$alert.'<p class="fbSuccessAlert">'.$emAlrtMsg.'</p>';
					#if(strpos($alert,'<p class="fbSuccessAlert">')!==false){
					#	$alert=explode('</p>',$alert);
					#	$alert[count($alert)-1].='<br />'.$emAlrtMsg;
					#	$alert=implode('</p>',$alert);
					#}else{$alert.='<p class="fbSuccessAlert">'.$emAlrtMsg.'</p>';}
				}
				//if a return page was included in the URL, show link back to that page as well
				if($reqVars['rtpg']){$rtpg=explode('||',base64_decode($reqVars['rtpg'])); 
					#$submitOKtxtDisp.='<br /><a href="'.$rtpg[0].'">Click here</a> to return to the '.$rtpg[1].' page.';
					$rtPgLink='<span class="fbPageReturnLink"><a href="'.$rtpg[0].'">Click here</a> to return to the '.$rtpg[1].' page.</span>';
					$alert=strpos($alert,'class="fbSuccessAlert">')!==0?str_replace('</p>','<br /><br />'.$rtPgLink.'</p>',$alert):$alert.'<p class="fbSuccessAlert">'.$rtPgLink.'</p>';
				}
				//if a post-submission PDF download is offered, show the link here - ALWAYS offer PDF download when a payment is made
				if($pmtMade||$pData['pdfOnSubmit']||$pData['postSubmitAlertLink']){
					if($pmtMade||$pData['pdfOnSubmit']){
                  $pdfTitle=urlPrepString($pData['title'],1).'-submission-'.date("n.j.y",$curTime);
                  $pdfDocLink='/content/pages/forms.php?fID='.$pData['id'].'&fPrc=pdf&pv=1&fPwd='.$fPwd.'&ftl='.$pdfTitle;
                  $postSubmitPDF='<a class="fbSuccessAlertLink noPageFade" href="'.$pdfDocLink.'">'.
                  ($pData['pdfOnSubmitTitle']?str_replace("#PSWD#",$fPwd,$pData['pdfOnSubmitTitle']):'Download a PDF of this submission for your records').'</a>';
               } 
					$alert.='<div class="fbSuccessAlertLinkDiv">'.$pData['postSubmitAlertLink'].$postSubmitPDF.'</div>';
				}
				//4-9-20 - if this is a survey and it has scoring groups, and the scoring groups should be shown to the user, divert here into the scoring section
				$surveyResDisp=$pData['survey'] && $pData['surveyGroups'] && $pData['surveyResShow']?1:0;
				if($surveyResDisp){
					//add survey results intro text if available
					$sResTxt="";
					if($pData['surveyResIntro']){$sResTxt.=fbMergeProcess($pData['surveyResIntro'],(accessData('formBuilderHtmlConfMsg')?1:0),0);}
					$sResTxt.='<br /><br /><a href="'.$curRelURLNoVars.'?fPrc=svres&fID='.$pData['id'].'&fPwd='.$fPwd.'" class="cssBtn1 noPageFade">'.($pData['surveyResBtn']?$pData['surveyResBtn']:'View Survey Results').'</a>';
					$alert=strpos($alert,'class="fbSuccessAlert">')!==0?str_replace('</p>','<br />'.$sResTxt.'</p>',$alert):$alert.'<p class="fbSuccessAlert">'.$sResTxt.'</p>';
				}
				$formSubmitOK=1; //set a form submission complete variable for possible use below - THIS INDICATES A NON-DRAFT FORM SUBMISSION COMPLETION (## IS THIS REALLY NEEDED? ##)
				if($fPrc=='submit'){$fPwdSaved=$fPwd;$fPwd='';} //clear the submitted form password IF this was a standard submission, since the form will be blank now - retain it for use below when saving as draft and set fPwdSaved for potential use below as well post submit
				//also clear the global values, since they have been successfully saved, and are not needed for pdf or print output below
				$reqVars=array(); #foreach($reqVars as $gName=>$gVal){unset($reqVars[$gName]);}
				//also remove any replication entries that may have been added to the fInputs array
				$fInputsKeys=array_keys($fInputs);
				foreach($fInputsKeys as $fbID){if(strpos($fbID,'r')!==false){unset($fInputs[$fbID]);}} 
				unset($fInputsKeys); #error_log('alert: '.$alert);
			}
		}
	}

	if($formSubmitOK && $customProcess){fb_custom_process('postProcess');} //if custom processing is available for this form, include that processing step here (not triggered for draft saves - formSubmitOK will not = 1)
	
	//if this is an iframe submission, send results to parent javascript and exit the script
	if(!$postProcessPmt && !$pData['submitOKGoURL'] && ($fbIframeSubmit || $fbIframeAutoSaving) && ($fPrc=='submit' || $fPrc=='draft')){ header("Content-Type: text/html"); ob_start(); ?>
		<!DOCTYPE HTML><html><meta http-equiv="Content-Type" content="text/html; charset=UTF-8"><body>
		<script type="text/javascript">
			//set submitted form variables
			var fbIframeSubmitOK="<?php print $formSubmitOK||($fPrc=='draft' && $subRes)?1:0; ?>";
			var fbIframeSubmitType="<?php print $fPrc; ?>";
			var fbIframePswd="<?php print !empty($fPwdSaved)?$fPwdSaved:$fPwd; ?>";
			var fbIframeFormID="<?php print $pData['id'] ?>";
			var fbIframeFormTitle="<?php print str_replace('"',"'",$pData['title']); ?>";
			var fbIframeFormReloadURL="<?php print $fbIframeReloadURL?$fbIframeReloadURL:'/forms/'.$pData['lookupURL']; #$curRelURLNoVars ?>";
			var fbIframeFormReloadShow=<?php print $fbIframeNoReload?0:1; ?>;
			var fbIframeResAlert="<?php print preg_replace( "/\r|\n/","",str_replace('"','\"',nl2br($alert))); ?>";
			var fbIframeAnimateDivs=<?php print $fbIframeAnimateDivs?1:0; ?>;
			var fbIframeAnimSpeed=<?php print $fbIframeAnimSpeed?$fbIframeAnimSpeed:500; ?>;
			var fbIframeNoScroll=<?php print $fbIframeNoScroll?1:0; ?>;
			var fbIframeNoControlToggle=<?php print $fbIframeNoControlToggle?1:0; ?>;
			var fbIframeAutoSaving=<?php print $fbIframeAutoSaving?1:0; ?>;

         <?php 
         //11-24-24 SMEI - if form is showing in overlay and iframe submitting, DONT allow the overlay to update via popWinPosAdjust() after submission
         //2-26-25 SMEI - iframe submissions do NOT trigger the ajaxComplete callback, so this is should have no impact - it also would come too late if this were reached & loaded by ajax call 
         /*if($fbInOverlay){ ?>window.parent.popDivNoAjaxAdjust=1;<?php }*/
         ?>

			function processFbIframeSubmission(){//console.log('processFbIframeSubmission');
            window.parent.fbActiveProcess('clear'); //reset active processing
				//reset fbUnsavedEdits variable even if not in use - may be used by enclosing scripts to alert user to incomplete form data - setup for NFI portal
				window.parent.fbUnsavedEdits=0; //console.log('clear unsaved edits: '+window.parent.fbUnsavedEdits);
				//if a draft was saved, update the form variables so the saved draft record will be used if final submission is immediately done after draft save while form is still open
				if(fbIframeSubmitOK==1 && fbIframeSubmitType=='draft'){ 
					window.parent.$("#fSavedAsDraft").val('1');
					window.parent.$("#fPwd").val(fbIframePswd);
					window.parent.$("#fbInitPwd").val('');
					window.parent.$("#fbRecTS").val(<?php print $curTime; ?>); //update fbRecTS which is used to check for form reload re-submissions
				}
				//dont toggle submission controls if requested - setup for SMEI expense system
				if(!fbIframeNoControlToggle){window.parent.toggleSubmissionIndicators('hide');}
            //return here if autosaving a draft
				if(fbIframeAutoSaving){return;} 
				//now check for a custom function in the parent script to process the alert data
				if(typeof window.parent.fbIframeResultProcessCustom === "function"){ 
					window.parent.fbIframeResultProcessCustom(fbIframeSubmitOK,fbIframeSubmitType,fbIframeFormID,fbIframePswd,fbIframeFormTitle,fbIframeResAlert);
				}else{ //if no custom function was found, put the alert content at the top of the form
					//if the formSubmission was a success and this was a final submission, hide the form and add a reload button (which can be hidden by setting fbIframeFormReload class to display:none)
					//console.log('fbIframeSubmitOK: '+fbIframeSubmitOK+', fbIframeSubmitType: '+fbIframeSubmitType+', fbIframeFormReloadShow: '+fbIframeFormReloadShow+', fbIframeNoScroll: '+fbIframeNoScroll);
               fbIframeResAlert='<div id="fbIframeAlertInner">'+fbIframeResAlert+'</div>'; //3-14-23 add an inner container for padding if needed so animation transition is smooth
               
               if(fbIframeSubmitOK==1 && fbIframeSubmitType=='submit'){
						if(fbIframeAnimateDivs){ //setup for CavCom v2 overlay forms
							window.parent.$("#fbPageContainerDiv").animate({opacity:'hide',height:'hide'},fbIframeAnimSpeed,'');
						}else{
							window.parent.$("#fbPageContainerDiv").css({'display':'none'});
						}
						if(fbIframeFormReloadShow==1){fbIframeResAlert+='<div class="fbIframeFormReload"><a href="'+fbIframeFormReloadURL+'" class="cssBtn1">Load A New <br class="show599" /><em>'+fbIframeFormTitle+'</em></a></div>';}
					}

               if(fbIframeAnimateDivs){ //setup for CavCom v2 overlay forms
						window.parent.$(".fbNoticeAlert").animate({opacity:'hide',height:'hide'},fbIframeAnimSpeed,'');
						window.parent.$("#fbIframeAlertContainer").html(fbIframeResAlert).css({'display':'none','visibility':'visible'}).animate({opacity:'show',height:'show'},fbIframeAnimSpeed,'');
					}else{
						window.parent.$(".fbNoticeAlert").css({'display':'none'}); //get rid of any possible open notification alert messages (NFI)
						window.parent.$("#fbIframeAlertContainer").html(fbIframeResAlert).css({'display':'block','visibility':'visible'});
					}
               window.parent.$(".fbAlertContainer").css({'display':'none'}); //make sure any previous alert text is hidden
					
               //auto scroll back to top unless prohibited
					if(!fbIframeNoScroll){
						//offset for auto scroll to top of form
						if(typeof window.parent.topOffset !='undefined'){
							topOffset=window.parent.topOffset; 
						}else{
							topOffset=window.parent.topOffsetCalc(); //topOffsetCalc() in shared.js
						}
						topScroll=window.parent.$("#fbIframeAlertContainer").offset().top-topOffset;
						window.parent.$.scrollTo(topScroll,300,{easing:'easeInOutQuad','axis':'y',onAfter:function(){}});
					}
					//check for a custom form post processing function (NFI)
					if(typeof window.parent.fbIframeResultPostProcessCustom === "function"){window.parent.fbIframeResultPostProcessCustom(fbIframeSubmitOK,fbIframeSubmitType,fbIframeFormID,fbIframePswd,fbIframeFormTitle,fbIframeResAlert);}
				}
			}
			processFbIframeSubmission();
		</script></body></html><?php
		print ob_get_clean();
		exit;
	}

	### STAND ALONE FORM SUBMISSION DISPLAY ###
	### POST-SUBMISSION PAYMENT PROCESSING (PayPal Standard / Stripe) ###
	if($postProcessPmt){ ob_start();
		if($reqVars['fbPmtMethod']=='pp'){ ?>
			<form action="<?php print accessData('ppSubmitURL'); ?>" name="ppSendForm" id="ppSendForm" method="post" target="_top">
				<div id="fbPageContainerDiv">
					<div class="fbAlertAloneContainer">
						<div class="fbCompleteAlert">
                     <?php if(accessData('ppShowInstructions')){ //9-22-23 Hudson Football - adding more instructions on checking out without an account - PayPal is making this DIFFICULT ?>
                     <h5>To pay with a CREDIT CARD and not a PayPal account</h5>
                     <div style="max-width:600px;text-align:left;margin:15px auto 20px auto;background:#eee;padding:16px 14px 6px 14px;border-radius:6px;">
                        <ol style="margin-bottom:0;"><li>Once at PayPal, click on &ldquo;Pay with Debit or Credit Card&rdquo;.</li>
                        <li>A &ldquo;Pay with PayPal&rdquo; screen may appear again, simply enter your email address.</li>
                        <li>Proceed with payment using your credit or debit card.</li>
                        <li>Uncheck &ldquo;Save info & create your PayPal account&rdquo;.</li></ol>
                     </div>
                     <a href="javascript:document.ppSendForm.submit();" class="cssBtn1">Continue To PayPal</a>
                     <?php }else{ ?>
                     Processing Submission <img src="/_images/shared/_loading/standard.gif" style="position:relative;top:7px;margin-left:10px;" />
                     <div style="padding:20px 0 25px 0;"><a href="javascript:document.ppSendForm.submit();">Click here if the screen does not refresh in a few moments</a></div>
                     <?php } ?>
						</div>
					</div>
				</div>
				<input type="hidden" name="cmd" value="_xclick" /><!--_xclick-subscriptions or _donations set below-->
				<input type="hidden" name="return" value="<?php print accessData('ppNotifyURL').'?ppAlt=form'; ?>" />
				<input type="hidden" name="cancel_return" value="<?php print siteHostURL().$curRelURLNoVars.'?pv=1&pmtcancel=1&frPwd='.$fPwd; ?>" />
				<input type="hidden" name="notify_url" value="<?php print accessData('ppNotifyURL').'?ppAlt=form'; ?>" />
				<input type="hidden" name="quantity" value="1" />
				<input type="hidden" name="item_name" id="item_name" value="<?php print $pData['title']; ?>" />
				<input type="hidden" name="amount" id="amount" value="<?php print $reqVars['fbPmtTotal']; ?>" />
				<input type="hidden" name="custom" value="<?php print $fPwd; ?>" />
				<input type="hidden" name="business" value="<?php print accessData('ppMerchantID'); ?>" />
				<?php if(!accessData('ppShowInstructions')){ ?>
            <script type="text/javascript">
					//function submitToPP(){$("#ppSendForm").trigger("submit");}
					//setTimeout(function(){submitToPP();},300);
					$(document).ready(function(){$("#ppSendForm").trigger("submit");});
				</script>
            <?php } ?>
			</form>
		<?php
		}elseif($reqVars['fbPmtMethod']=='stripe'){ //POST SUBMISSION STRIPE PMT PROCESSING
			$gwTitle='<h3>'.($pData['pmtCheckoutTitle']?str_replace('Continue to','',$pData['pmtCheckoutTitle']):$pData['title'].' Submission').'</h3><h5>Payment Total: $'.$reqVars['fbPmtTotal'].'</h5>';
         $installPmts=!empty($reqVars['fbPmtInstallType']) && !empty($reqVars['fbPmtInstallAmt']) && intval($reqVars['fbPmtInstallCt']??0)>1?1:0;
         if($installPmts){
            $gwTitle.='<p>Paid in '.(intval($reqVars['fbPmtInstallCt'])!=999?$reqVars['fbPmtInstallCt'].' ':'').$reqVars['fbPmtInstallInt'].'ly installment'.(intval($reqVars['fbPmtInstallCt'])>1?'s':'').' of $'.$reqVars['fbPmtInstallAmt']; 
            if(!empty($reqVars['fbPmtInstallStart']) && intval($reqVars['fbPmtInstallStart'])>time()){$gwTitle.=', beginning '.date("n/j/y",intval($reqVars['fbPmtInstallStart']));}
            $gwTitle.='</p>';
         }
         //2-22-23 gwPmtType added for BFC / 9-3-25 gwPmtAcct added for BLC / 9-17-25 gwPmtSub added for BLC
         $gwAction='pmt_client'; $gwPmtPath='form'; $gwTbl=$fSubmitDB; $gwRec=$fPwd; $gwCol='pswd'; $gwPmtCt=intval($reqVars['fbPmtInstallCt']??1); $gwCostCol=!empty($reqVars['fbPmtInstallAmt'])&&$gwPmtCt>1?'pmtInstallAmt':'pmtTotal';
         $gwPmtType=$pData['pmtType']??""; $gwPmtAcct=$pData['pmtAcct']??""; $gwPmtInt=$reqVars['fbPmtInstallInt']??""; $gwPmtSt=$gwPmtCt==1?"":($reqVars['fbPmtInstallStart']??""); $gwPmtVar=!empty($reqVars['fbPmtUseACH'])?'ach':''; #error_log("load stripe");

			$gwRetURL=siteHostURL()."/forms/".$pData['lookupURL']."?pv=1&fPrc=pmtpostcheck&txnGateway=stripe&pmtRep=form&pmtStatus=sale&frPwd=".$fPwd; //pmtStatus will be immediate sale (capture) NOT authorize for form payments
			require($_SERVER['DOCUMENT_ROOT'].accessData('formBuilderProcessCC')); //pick up the javascript setup code and payment form HTML for the stripe checkout 
		} print ob_get_clean();
	//if the alertOnly column has value, and a form was just submitted, show the results here - NOTE that draft quizzes and surveys will ALSO ALWAYS appear on a new page
	## FORM SUBMISSION COMPLETION OUTPUT ##
	}elseif($formSubmitOK && $pData['submitOKGoURL']){
		header("Location: ".trim(str_replace('#FPWD#',($fPwd?$fPwd:$fPwdSaved),$pData['submitOKGoURL']))); exit; //string replace setup here for TLC post submit page reroute back to main TLC site 12-15-22
	}elseif(($fPrc=='draft' && ($pData['quiz']||$pData['survey']||$pData['payments'])) || ($formSubmitOK && ($pData['alertAlone']||$pData['quiz']||$pData['survey']||$pData['payments']))){
		$formReloadURL=!empty($pData['formReloadURL'])?$pData['formReloadURL']:$curRelURLNoVars;
      print '
		<div id="fbPageContainerDiv" class="fbContainerID_'.$pData['id'].($formSubmitOK?' fbPageContainerPostSubmit':'').'">
			<div class="fbAlertAloneContainer">'.
				nl2br($alert).
				($fPrc!='draft'?'':'<p class="fbAlertFormReload"><a href="'.$formReloadURL.'"><img src="/_images/shared/_icons_20px/reload_norm.png" alt="reload" />&nbsp&nbsp;Reload '.$formTitle.' <span>').
				($pData['noReload']||$pData['quiz']||$pData['survey']||($pData['usrAcctOneSubmission']&&$_SESSION['usract']['id'])?'':
				'<p class="fbAlertFormReload"><a href="'.$formReloadURL.'"><img src="/_images/shared/_icons_20px/reload_norm.png" alt="reload" />&nbsp&nbsp;Load a blank <span>'.
				'<em>'.trim($pData['title']).'</em>'.(!$pData['quiz'] && !$pData['survey'] && strpos(strtolower($pData['title']),'form')===false?' form':'').'</span></a></p>').
			'</div>
		</div>';
	## SURVEY RESULTS SCREEN OUTPUT ##
	}elseif($fPrc=='svres'){ 
		$pAltPageTitle=$pData['title'].' - Results';
		if(!$fID||!$fPwd||!$pData['survey']||!$pData['surveyGroups']||!$pData['surveyResShow']){
			print '<p class="fbAlert">Sorry, the requested survey results could not be loaded.</p>';
		}elseif(!$rData){
			print '<p class="fbAlert">Sorry, the requested survey results could not be found.</p>';
		}else{
			$svGpData=fbSurveyResultsHTML(0);
			$pdfLink='/frmpdf?'.urlencode(base64_encode($rData['formID'].'|'.$rData['pswd'].'~svresonly'.'|'.$rData['acctID'].'|'.$pData['title'].'-'.date("n.j.y",$rData['tStamp'])));
			print '<div id="fbEncloseDiv" class="fbSvResEnclose">'.$svGpData[0].
			'<div class="fbSvResNavDiv">'.
				($svGpData[1]>1?'<a href="javascript:void();" class="cssBtn1 cssBtnDead cssBtnBack" onclick="fbSvResNav(\'prev\');" id="fbSvGpNavPrev">&#x2039; Previous</a><a href="javascript:void();" class="cssBtn1" onclick="fbSvResNav(\'next\');" id="fbSvGpNavNext">Next &rsaquo;</a>':'').
				($pData['surveyResPDF']?'<a href="javascript:void(0);" class="cssBtn3" onclick="fbSvResPDF();" id="fbSvResPdfBtn">Save As PDF</a>':'').
			'</div></div>'; ?>
			<script>
			var fbSvGpTotal=<?php print $svGpData[1]; ?>;
			var fbSvGpDisp=1;
			var fbSvGpPrev=0;
			var fbSvGpAnim=0;
			
			function fbSvResNav(dir){
				if(fbSvGpAnim==1){return;}
				fbSvGpPrev=fbSvGpDisp;
				switch(dir){
					case 'prev': if(fbSvGpDisp>1){fbSvGpDisp--;} break;
					case 'next': if(fbSvGpDisp<fbSvGpTotal){fbSvGpDisp++;} break;
				}
				if(fbSvGpDisp!=fbSvGpPrev){
					fbSvGpAnim=1;
					startHeight=$("#fbSvResGroup_"+fbSvGpPrev).height();
					$("#fbSvResGroup_"+fbSvGpDisp).stop().css({display:'block',opacity:0,position:'relative'});//,position:'absolute',right:10000
					endHeight=$("#fbSvResGroup_"+fbSvGpDisp).height();
					$("#fbSvResGroup_"+fbSvGpDisp).css({display:'none',height:startHeight});//,position:'relative',right:0
					//console.log(startHeight+', '+endHeight);
					$("#fbSvResGroup_"+fbSvGpPrev).stop().css({display:'block',opacity:1}).animate({opacity:0},300,
						function(){
							$("#fbSvResGroup_"+fbSvGpPrev).css({display:'none'});
							$("#fbSvResGroup_"+fbSvGpDisp).css({display:'block'}).animate({opacity:1,height:endHeight},300,
								function(){fbSvGpAnim=0;}
							);
						}
					);
				}
				$("#fbSvGpNavPrev").removeClass('cssBtn1 cssBtnDead').addClass(fbSvGpDisp<=1?'cssBtnDead':'cssBtn1');
				$("#fbSvGpNavNext").removeClass('cssBtn1 cssBtnDead').addClass(fbSvGpDisp==fbSvGpTotal?'cssBtnDead':'cssBtn1');
			}
			
			function fbSvResPDF(){
				//if(confirm("Please note: the PDF output process can take up to a minute.  Please be patient.")){
					$("#fbSvResPdfBtn").html('Processing').addClass('cssBtnDead').removeClass('cssBtn3');
					setTimeout(function(){$("#fbSvResPdfBtn").html('Save As PDF').removeClass('cssBtnDead').addClass('cssBtn3');},6000);
					window.location.href="<?php print $pdfLink; ?>";
				//}
			}
			</script><?php 
		}
	}else{
      ################################
      ###### FORM DISPLAY SETUP ######
      ################################
		//setup variable to control whether or not the intro content is shown for the current output
		$noIntroContent=($pdfOrPrint && /*$fPwd && */$pData['noIntroOutput']) || (($fPwd=='aSubsNew' || $fPwd=='aSubsAll' || $fPwd=='aSubsRes') && $pv==1)?1:0;
		#$noIntroContent=$formPgs[0] && strpos('print pdf aSubsNew aSubsAll',$fPrc)!==false && ($pData['noIntroOutput'] || $pv==1)?1:0;
		//either generate a single form, or if requested, generate HTML for all selected submissions of the current form
		$formPgs=array($fPwd); //setup default formPgs array
		$fmSubIDs=strpos($fPwd,'|')!==false?explode('|',$fPwd):array();//5-6-22 MAS - check for a provided group of form submission record IDs to ouput
		if(($fPwd=='aSubsNew' || $fPwd=='aSubsAll' || $fPwd=='aSubsRes' || $fmSubIDs) && $pv==1){ $formPgs=array(); //reset formPgs for filling below
			if($fmSubIDs){
				$gpRes=processDB('query',"SELECT `id`,`pswd` FROM `".$fSubmitDB."` WHERE `id` IN (".implode(',',$fmSubIDs).")");
				while($gpRow=processDB('assoc',$gpRes)){$formPgs[]=$gpRow['pswd'];}
         }else{
				if($fPwd=='aSubsNew'){ //if only showing newest entries, get the most recent print date, which will be the most recent ID since forms are submitted sequentially
					@$gCkRow=processDB('queryAssoc',("SELECT `pDate` FROM `".$fSubmitDB."` WHERE `formID`='".$fID."' AND `draft`!='1'".(accessData('formBuilderPayments')?" AND `txnHide`!='1'":"")." ORDER BY `id` DESC LIMIT 1"));
				}
				//either show all submissions or only the newest OR all specified submission IDs - 4-27-23 TLC HR or results of provided search criteria (used in _form_setup.php panel submission data output options)
				$qSfx=($fPwd!='aSubsRes'||!$_REQUEST['dft']?" AND `draft`!='1'":"").(accessData('formBuilderPayments')?" AND `txnHide`!='1'":"").($fPwd=='aSubsNew'?" AND `pDate`='".$gCkRow['pDate']."'":"");
            //4-27-23 use submission date range if provided
            if($fPwd=='aSubsRes'&&$_REQUEST['fdts']){
               $fDts=explode("|",$_REQUEST['fdts']); $qSfx.=($fDts[0]?" AND `tStamp`>='".strtotime($fDts[0])."'":"").($fDts[1]?" AND `tStamp`<='".(strtotime($fDts[1])+86400)."'":"");
            }             #error_log("SELECT `id`,`pswd` FROM `".$fSubmitDB."` WHERE `formID`='".$fID."'".$qSfx." ORDER BY `id` DESC");
				$gpRes=processDB('query',"SELECT `id`,`pswd` FROM `".$fSubmitDB."` WHERE `formID`='".$fID."'".$qSfx." ORDER BY `id` DESC");
				while($gpRow=processDB('assoc',$gpRes)){$formPgs[]=$gpRow['pswd'];}
				//update the print date for every submission shown
				$gpRes2=processDB('query',"UPDATE `".$fSubmitDB."` SET `pDate`='".$curTime."' WHERE `formID`='".$fID."'".$qSfx);
			}
		}
		$fPgTotal=count($formPgs); $fPgCt=0; unset($fPwd); //clear the form password variable since it is reset in the foreach loop below and setup page count variables
		foreach($formPgs as $fPwd){ $fPgCt++; if($fPgCt>1){print '<div class="fbPageSplit"></div>';} //add a page divider between form submissions if showing multiple
         if($fPgTotal>1){$acctID=0;} //4-27-23 TLC HR - make sure there's no acctID holdover when outputting several submissions
         #error_log('fPrc: '.$fPrc.', fPwd: '.$fPwd.', frPwd: '.$frPwd.' count formPgs: '.count($formPgs));
			#error_log('fpwd in foreach: '.$fPwd);
			//if a form record password is available, look for a corresponding record and open it - otherwise flag an alert
			if(($fPwd || $frPwd) && ($pv==1 || $fPrc=='pdf' || $pData['saveAsDraft'] || $pData['editPostSubmit'])){#error_log('get saved content');errorLogArray($pData);
				fbRetrieveSubmission('edit');  
			}
			## BEGIN FORM PAGE OR PDF OUTPUT HTML LAYOUT ##
			if(!$pdfOrPrint && $fbIframeSubmit){print '<div id="fbIframeAlertContainer"></div>';} //setup an alert div for use with iframe submissions - must be above the fbPageContainerDiv ?>
			<div id="fbPageContainerDiv" class="fbContainerID_<?php print $pData['id'].($pData['quiz']?' fbQuizContainer':'').' fbContainer'.($fPrc=='pdf'?'PDF':'Screen').($fbOverlayForm?' fbPageOverlay':''); //fbPageOverlay may be added via the overlay.php script (MAS) ?>">
            <div id="fbPageContainerInner"><?php //3-14-23 inner container holds padding for smooth iframe submission animation
			//setup any form intro content
			//11-24-20 - if this is a payment form reload and payment has already been processed, show a large alert noting that payment values cannot be altered
			$fbPmtAlert=!$pdfOrPrint && $pData['payments'] && $reqVars['fbTxnID']?'<div class="fbAlert"><strong>PLEASE NOTE:</strong> Payment has been processed for this submission, so payment values cannot be altered.</div>':'';
			if($alert||$fbPmtAlert){print '<div class="fbAlertContainer">'.nl2br($alert).$fbPmtAlert.'</div>';} //print out any generated alert text
			
			$introHTML="";
			if($customProcess){
				if($fPrc=='pdf'){$fbOutputHeadFoot=fb_custom_process('outputHeadFoot');} //NFI - 9-29-21 setup for custom static page headers/footers for PDF output - https://github.com/dompdf/dompdf/issues/1190
				$introHTML.=fb_custom_process('formIntro'); //if custom processing is available for this form, include that processing step here
			}
			#if($pdfOrPrint && file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/logos/form.jpg')){ //add header logo to print or PDF output if available - assume this is already optimized to TWICE desired size
			$logoFilePfx='form'.($pData["logo"]?'-'.$pData["logo"]:'');
			if(file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/logos/'.$logoFilePfx.'.png')){ //add header logo to print or PDF output if available - assume this is already optimized to TWICE desired size
				$logoFileName=$logoFilePfx.'.png';
			}elseif(file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/logos/'.$logoFilePfx.'.jpg')){ //add header logo to print or PDF output if available - assume this is already optimized to TWICE desired size
				$logoFileName=$logoFilePfx.'.jpg';
			}
			if($logoFileName){
				$logoData=getimagesize($_SERVER['DOCUMENT_ROOT'].'/_images/logos/'.$logoFileName);
				$introHTML.='<div class="fbHeaderLogo"><img src="/_images/logos/'.$logoFileName.'" width="'.round($logoData[0]/2).'" height="'.round($logoData[1]/2).'" alt="'.alphaNumOnly($pData['title'],0,0,1).'" /></div>';
			}
			if($pData["title"] && !$noIntroTitle){
				//add user name and email to PDF and print header if requested
            $subTitle="";
				if($pdfOrPrint && $pData['userInOutputTitle'] && ($rData['name'] || ($_SESSION['usract']['id'] && $_SESSION['usract']['id']==$rData['acctID']))){
					$nm=$rData['name']?$rData['name']:($_SESSION['usract']['id'] && $_SESSION['usract']['id']==$rData['acctID']?$_SESSION['usract']['firstName'].' '.$_SESSION['usract']['lastName']:'');
					$em=$rData['eAdd']?decryptData(accessData('encstr'),$rData['eAdd']):($_SESSION['usract']['id'] && $_SESSION['usract']['id']==$rData['acctID']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):'');
					$subTitle.=$nm.($em?' • '.$em:'');
				}
				if($fSvResPDF){$subTitle.=($subTitle?' • ':'').'Completed on '.date("n/j/y",$rData['tStamp']);}
				$introHTML.='<h1 class="fbHead">'.str_replace('&reg;','<sup>&reg;</sup>',str_replace('®','<sup>®</sup>',$pData["title"])).($fSvResPDF?' - Results':'').($subTitle?'<div class="fbHeadUser">'.$subTitle.'</div>':'').'</h1>';
			}
			
			//include correct answer percentage in header for submitted quiz forms if requested - NOTE this is ONLY INCLUDED when PDF is saved from SUBMISSIONS control panel
			if($pdfOrPrint && ($adm || $pData['qHilightUserPDF']) && $rData && !$rData['draft'] && $pData['quiz'] && $pData['qCorrectNotePDF'] && $rData['unique'] && strpos($rData['unique'],'quizScore')!==false){
				$quizScore=unserialize($rData['unique'],['allowed_classes'=>false]); $quizScore=explode('|',$quizScore['quizScore']);
				$introHTML.='<h3 class="fbQuizScore">Score: '.$quizScore[2].'% ('.$quizScore[1].' of '.$quizScore[0].' correct)</h3>';
			}
			
			if(!$noIntroContent){ //DONT show intro info if outputting multiple form pages OR form is set to not include intro in PDF or print output
				//prep intro image
				$introImg=@$pData["myimg_1"]?('<img src="'.imageOutput(array('outputFolder'=>'form','src'=>$pData["myimg_1"],'format'=>'jpg','output'=>"returnURL",
				'maxW'=>$_SESSION['mediaDef']['formBuilder']['maxW']?$_SESSION['mediaDef']['formBuilder']['maxW']:250,'maxH'=>$_SESSION['mediaDef']['formBuilder']['maxH']?$_SESSION['mediaDef']['formBuilder']['maxH']:200)).'" class="fbHeadImg" />'):'';
				//prep intro text
				$introTxt=$pData["introTxt"]; #$pData['quiz'] && $pData['qVideo'] && $pData['qVideoIntroTxt']?$pData['qVideoIntroTxt']:$pData["introTxt"];
				if($introTxt){$introTxt='<div class="fbIntroDiv">'.(strpos($introTxt,'<p class="')!==false?str_replace('<p class="','<p class="fbIntro ',$introTxt):str_replace('<p','<p class="fbIntro"',$introTxt)).'</div>';}
				//proceed with intro layout - different for PDF output vs normal page/print display
				if($fPrc=='pdf'){
					if(!$introTxt && $introImg){$introHTML.=$introImg;}
					elseif($introTxt && !$introImg){$introHTML.=$introTxt;}
					else{$introHTML.='<table class="fbIntroTable" cellspacing="0" cellpadding="5" border="0" width="100%" style="margin:0px;"><tr><td width="5%" align="left" valign="top">'. $introImg.'</td><td align="left" valign="top">'.$introTxt.'</td></tr></table>';}
				}else{
					$intro2Col=$introImg&&$introTxt?1:0;
					$introHTML.=($intro2Col?'<div class="fbIntro2Col"><div>':'').$introImg.($intro2Col?'</div><div>':'').$introTxt.($intro2Col?'</div></div>':''); //enclose image and text in nested divs - allowing a flexbox setup if desired - setup for CSC 3/5/19
				}
			}
			print $introHTML;

			## IF THIS IS A QUIZ WITH A VIDEO - SETUP VIDEO HERE AND EXIT THE FORM SETUP SCRIPT
			$formVidDisp=($pData['quiz'] || accessData('formBuilderVideo')) && $pData['qVideo'] && $pData['myfile_media'] && $fPgTotal==1 && $fPrc!='print' && $fPrc!='pdf'?1:0;
			
			$fmVidHide=($adm||!$pData['qVideoAlwaysReq'])&&($frPwd||$fPrc=='qzshw')?1:0;
			
			if(!$pdfOrPrint && !$pData['hideLookupForm'] && ($pData['saveAsDraft'] || ($pData['editPostSubmit']&&!$pData['editPostSubmitHideOpts']) && (!$pData['loginReq']||!$pData['usrAcctOneSubmission']))){ #if users are allowed to edit saved drafts or submitted forms, supply a login field here ?>
			<form action="<?php print $curRelURLNoVars; ?>" target="_self" method="post" name="fbFormLookup" id="fbFormLookup" style="margin:0px;padding:0px;<?php if($formVidDisp||$pData['buttonsAtTop']){ ?>margin-bottom:20px;<?php } ?>">
				<div class="fbDraftAccess"><span>Saved<span class="hide479"> <?php print ucwords($formTypeTitle); ?></span><span class="hide374"> Access</span> Code:</span> 
				<input type="text" name="frPwd" id="frPwd" class="fbInput" value="" /> <a href="javascript:openSavedForm();">OPEN &#x00bb;</a></div>
			</form>
			<script type="text/javascript">
				function openSavedForm(){if($("#frPwd").val()==''){alert("please enter a saved form access code");return;}else{$("#fbFormLookup").trigger("submit");}}
			</script>
			<?php }
			
			#error_log('fPrc: '.$fPrc.', fPwd: '.$fPwd.', frPwd: '.$frPwd.' count formPgs: '.count($formPgs).', formVidDisp: '.$formVidDisp);
			#if($pData['quiz'] && $pData['qVideo'] && $pData['myfile_media'] && $fPgTotal==1 && $fPrc!='qzshw' && ($fPrc=='vdshw' || (!$fPrc && !$frPwd))){
			if($formVidDisp){
				//get the video duration
				@$ffmpegObj = new ffMpegProbe($_SERVER['DOCUMENT_ROOT'].$pData['myfile_media']);
				//get info about media source if available
				if(@$ffmpegObj){
					$srcDuration = $ffmpegObj->getDuration();
					#$srcFPS = $srcHasVideo?$ffmpegObj->getFrameRate():1;
					#$isHD=$GLOBALS[$inputName."__forceHD"]?1:$ffmpegObj->isHD();
					#$vWidth=$_SESSION['mediaDef']['video'.($isHD?'HD':'')]['maxW'];
					#$vHeight=$_SESSION['mediaDef']['video'.($isHD?'HD':'')]['maxH'];
				}
				$vBtnTitle=$pData['qVidTitle']?$pData['qVidTitle']:'Pre-Quiz Video';
				$fBtnTitle=$pData['qFormTitle']?$pData['qFormTitle']:($frPwd?'Show':'Take').' The Quiz';
				print '
               <div class="fbVideoContainer" style="display:'.($fmVidHide?'none':'block').';">
					<video controls poster="'.$pData['myimg_media'].'" controlsList="nodownload" style="width:100%;height:auto;display:block;" id="fbVideoPlayer">
						<source src="'.$pData['myfile_media'].'" type="video/mp4">Your browser does not support video playback
					</video>
					<div class="fbVideoGutter">&nbsp;</div>
					<div class="fbVideoQuizOpen">'.($fmVidHide?'':'<a id="fbVideoQuizBtn" href="javascript:void(0);" onclick="updateQuizDisp(\'qz\');" class="'.
					($fmVidHide||!$pData['qVideoViewingReq']?'cssBtn1':'cssBtnDead').'">'.$fBtnTitle.'</a>').'</div>
                </div>
					<div class="fbVideoContainerReopen" style="display:'.($fmVidHide?'block':'none').';"><a href="javascript:void(0);" onclick="updateQuizDisp(\'vd\');">'.($fmVidHide?'Open':'Reopen').' The '.$vBtnTitle.'</a></div>
					<div class="fbVideoContainerClose" style="display:none;"><a href="javascript:void(0);" onclick="updateQuizDisp(\'qz\');">Close The '.$vBtnTitle.' Video</a></div>';
					?>
               <script type="text/javascript">
						var quizVidStartTime=0;
						var quizVidRunTime=0;
						var quizVidEndHit=0;
						var quizVidDuration=<?php print intval($srcDuration); ?>;
						var quizVidAccessDelay=<?php print intval($srcDuration/3); ?>;
						var quizAvailable=<?php print $fmVidHide||!$pData['qVideoViewingReq']?1:0; ?>;
						
						$("#fbVideoPlayer").on('play',function(){ //console.log('playing');
							var d = new Date(); quizVidStartTime = d.getTime();
						});
						$("#fbVideoPlayer").on('pause',function(){ //console.log('paused');
							quizLinkActivate();
						});
						$("#fbVideoPlayer").on('ended',function(){ //console.log('video ended');
							quizLinkActivate(1);
						});
						/*$("#fbVideoPlayer").on('timeupdate',function(){//console.log('video timeupdate');
							quizLinkActivate();
						});*/
						
						function quizLinkActivate(endHit){
							if(endHit==1){quizVidEndHit=1;}
							if(quizVidStartTime>0){
								var d = new Date(); curTime = d.getTime();
								quizVidRunTime+=Math.ceil((curTime-quizVidStartTime)/1000); //console.log(quizVidRunTime);
								quizVidStartTime=0;
							}
							if(quizVidEndHit==1 && quizVidRunTime>=quizVidAccessDelay){
								$("#fbVideoQuizBtn").removeClass("cssBtnDead").addClass("cssBtn1");
								quizAvailable=1;
							}
						}
					
						function updateQuizDisp(dr){
							if(dr=='vd'){
								$(".fbVideoContainer").animate({height:'show',opacity:'show'},450,'easeInOutQuad');
								$(".fbVideoContainerReopen").animate({height:'hide',opacity:'hide'},450,'easeInOutQuad');
								$(".fbVideoContainerClose").animate({height:'show',opacity:'show'},450,'easeInOutQuad');
							}
							if(dr=='qz'){
								if(!quizAvailable){
									alert('Please watch the entire video before <?php print $pData['qFormTitle']?'continuing':'taking the quiz'; ?>.');
								}else{
									$(".fbQuizContainer").animate({height:'show',opacity:'show'},450,'easeInOutQuad');
									$(".fbVideoQuizOpen").animate({height:'hide',opacity:'hide'},450,'easeInOutQuad');
									$(".fbVideoContainer").animate({height:'hide',opacity:'hide'},450,'easeInOutQuad');
									$(".fbVideoContainerReopen").animate({height:'show',opacity:'show'},450,'easeInOutQuad');
									$(".fbVideoContainerClose").animate({height:'hide',opacity:'hide'},450,'easeInOutQuad');
									setTimeout(function(){resizeFbOptGroups();},200); //resize inputs and instantiate jSignature (if available) once they are all visible
									if(typeof jSignInit==='function'){setTimeout(function(){jSignInit();},300);}
								}
							}
						}
					</script>
				<?php
				print '<div class="fbQuizContainer" style="display:'.($fmVidHide?'block':'none').';">';
				#print '</div><!--close fbPageContainerDiv-->';
				#$fbContent=ob_get_clean();
				//close the content - dependent on current action (display, print or pdf)
				#if($altDbOpen){connectDB();$altDbOpen=0;} //reconnect to site DB if needed (assume correct DB is already connected if this is acccessed as an include)
				#$pData['actionContent']=$fbContent; require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); exit;
			}
			
			//only show the form input area if inputs are available AND this is not a survey results ONLY output ## SKIP IF OUTPUTING SURVEY RESULTS ONLY ##
			if($fPrcRt!='svresonly' && $fInputs && count($fInputs)>0){ ?>
			<?php if(!$pdfOrPrint){ //setup form HTML if not printing or creating PDF ?> 
				<?php if($pData['buttonsAtTop'] && !$pData['sectionsAsPages']){ #show save and submit buttons at top of form as well if requested (good for long forms) ?>
				<div id="cSubmitTop" class="cSubmit fbSubmitTop"><?php 
					if($fbExtraBtns){print $fbExtraBtns;} //add custom buttons if requested - setup for NFI portal
				   if(accessData('formBuilderSubmitBtnFirst')){ ?><a href="javascript:void(0);" onClick="processOpenForm('submit');" class="cssBtn1 fbSubmitBtn"><?php print $submitTitle; if(!accessData('formBuilderHideSubmitArrow')){ ?> <span>&#x00bb;</span><?php } ?></a><?php } 
					if(!accessData('formBuilderHidePDF') && $pData['saveAsPDF']){ ?><a href="javascript:void(0);" onClick="processOpenForm('pdf');" class="cssBtn3 mobileHide fbSavePdfBtn">Save As PDF</a><!-- &nbsp;|&nbsp;--><?php } 
					if(!accessData('formBuilderHidePrint') && !$pData['hidePrint']){ ?><a href="javascript:void(0);" onClick="processOpenForm('print');" class="cssBtn3 mobileHide fbPrintBtn">Print</a><!-- &nbsp;|&nbsp;--><?php } 
					if($pData['deletePostSubmit'] && $rData['id']){ ?><a href="javascript:void(0);" onClick="processOpenForm('delete');" class="cssBtn3 fbSaveDraftBtn">Delete</a><!-- &nbsp;|&nbsp;--><?php } 
					if($pData['saveAsDraft'] && (!$fPwd || $rData['draft']==1) && (!$fbSavedRow || $fbSavedRow['draft'])){ ?><a href="javascript:void(0);" onClick="processOpenForm('draft');" class="cssBtn3 fbSaveDraftBtn">Save As Draft</a><!-- &nbsp;|&nbsp;--><?php } 
					if(!accessData('formBuilderSubmitBtnFirst')){ ?><a href="javascript:void(0);" onClick="processOpenForm('submit');" class="cssBtn1 fbSubmitBtn"><?php print $submitTitle; if(!accessData('formBuilderHideSubmitArrow')){ ?> <span>&#x00bb;</span><?php } ?></a><?php } ?>
				</div>
				<div id="cSubmittingTop" class="cSubmitting fbSubmitTop" style="display:none;"><div class="fbSubmitting"><div>Submitting</div></div></div>
				<div id="cSavingTop" class="cSaving fbSubmitTop" style="display:none;"><div class="fbSubmitting"><div>Saving Draft</div></div></div>
            <?php } ?>
				<?php /*if($pData['saveAsDraft'] || $pData['editPostSubmit']){ #if users are allowed to edit saved drafts or submitted forms, supply a login field here ?>
				<form action="<?php print $curRelURLNoVars; ?>" target="_self" method="post" name="fbFormLookup" id="fbFormLookup" style="margin:0px;padding:0px;">
					<div class="fbDraftAccess"><span>Saved<span class="hide479"> <?php print ucwords($formTypeTitle); ?></span><span class="hide374"> Access</span> Code:</span> 
               <input type="text" name="frPwd" id="frPwd" class="fbInput" value="" /> <a href="javascript:openSavedForm();">OPEN &#x00bb;</a></div>
				</form>
				<script type="text/javascript">
					function openSavedForm(){if($("#frPwd").val()==''){alert("please enter a saved form access code");return;}else{$("#fbFormLookup").trigger("submit");}}
				</script>
				<?php }*/ ?>
				<div id="fbEncloseDiv">
               <div id="fbu_uploadingFormCover"></div>
            <?php } if(!$pData['hideReqNote']&&!$pData['hideReqTitle']){ ?>
                	<div id="fbRequiredFieldsNote"><!--Note: --><span>*</span> : required</div>
			<?php } if(!$pdfOrPrint){ //setup form HTML if not printing or creating PDF ?> 
					<form action="<?php print $curRelURLNoVars; ?>?s=1<?php print ($adm?'&adm=1':'').($customProcess?fb_custom_process('submitUrlVars'):''); ?>" target="<?php print $fbIframeSubmit?'fbFormIframe':'_self'; ?>" method="post" name="fbForm" id="fbForm" enctype="multipart/form-data" style="margin:0px;padding:0px;">
               <?php if(accessData('formBuilderAllowUpload')){
                  print '<input type="hidden" name="MAX_FILE_SIZE" value='.(accessData('formBuilderUploadCustomMaxSize')?intval(accessData('formBuilderUploadCustomMaxSize'))*1024*1024:90000000).' />';
               } ?>
			<?php } ?>
			<div class="fbFirstLine"></div>
			<?php 
			
			//setup replication and conditional input data, along with any fInputs alterations to accomodate replicated data
			$fbRepCondData=fbSetupRepCondData($fInputs,$reqVars);
			$fInputs=$fbRepCondData[0];
			$fbRepCondItems=$fbRepCondData[1];
			
			//reset form input/setup variables
			$reqPostTitle=accessData('formBuilderReqFollowTitle')?1:0;
			$validations=""; $postValidations=""; $pDataCt=0; $inputCt=0; $quizQCt=0; $formDispPageCt=0; $inputTotal=count($fInputs); $formHTML=""; $pDataHTML=""; $uniqueAll=array(); $fInputsKeys=array_keys($fInputs); 
			$fbCurBlockData=array(); $fbCurBlockCloseHTML=""; $fbCurBlockTypes=array();
			$fbAnswerValues=array(); //array to hold correct answers for quiz forms
			$fbPaymentValues=array(); //array to hold payment values for payment forms
         #error_log('reqVars: ');errorLogArray($reqVars);
			//setup form inputs
			foreach($fInputs as $fbID => $fb){ #error_log($fbID);
            #error_log($reqVars[$fbID]);
            //immediate layout/content alterations for print or PDF output

            //3-2-22 MAS reg agreement output - skip finger signature input and/or display altogether if specified
				if($pdfOrPrint && $reqVars['skipSignature'] && $fb['type']=='Finger Signature' && !$reqVars['_'.$fbID]){continue;} 

            //12-3-24 NFI - add ability to inject preset values to any input if available
            if(!empty($fbDefaults) && !empty($fbDefaults['_'.$fb['rID']])){$fb['preset']=$fbDefaults['_'.$fb['rID']];}
               
				$inputCt++; $itemHTML=""; 
				//setup extra enclosing divs if displaying sections or pages as discreet screens
				if(!$pdfOrPrint && ($pData['sectionsAsPages'] && ($inputCt==1 || $fb['dispType']=='New Section' || $fb['dispType']=='New Page'))){ 
					$formDispPageCt+=1; $formHTML.=($formDispPageCt>1?'</div>':'').'<div class="fbDispPage" id="fbDispPage_'.$formDispPageCt.'"'.(!$pdfOrPrint && $formDispPageCt>1?' style="display:none;"':'').'>';
				}
				if($forceNewLine){$fb['dispType']='New Line';$forceNewLine=0;} //2-10-22 force the current input to be a new line if setup below (used during PDF output)
				#error_log('dispType: '.$fb['dispType'].' - '.$fb['question']);
				
				//setup extra enclosing divs for replicated content
				if(strpos($fbID,'r')!==false){ #error_log('replicated input: '.$fbID);
					$repGpCk=explode('r',$fbID);
					$repFbID=$repGpCk[0];
					$repGp=explode('_',$repGpCk[1]);
					$repGpID='r'.$repGp[0].'_'.$repGp[1];
					if($fbRepCondItems['repGroups'][$repGp[0].'_']['fbIDs'][0]==$repFbID){#error_log('first rep item');
						$formHTML.='<div id="'.$repGpID.'" class="fbRepResult"><div class="fbSectionReplicate"></div><div onclick="fbRemoveRepSection(\''.$repGpID.'\');" class="fbRepRemove">X</div>';
						$fb['dispType']='New Line'; //first item in a replicate group should always be New Line #if($fb['dispType']=='New Section'){$fb['dispType']='New Line';}
					}
			 		#error_log($fbRepCondItems['repGroups'][$repGp[0].'_']['fbIDs'][count($fbRepCondItems['repGroups'][$repGp[0].'_']['fbIDs'])-1].' - '.$repFbID);
					if($fbRepCondItems['repGroups'][$repGp[0].'_']['fbIDs'][count($fbRepCondItems['repGroups'][$repGp[0].'_']['fbIDs'])-1]==$repFbID){#error_log('last rep item');
						$fbCurBlockCloseHTML.='</div><!--REP'.$repGp[0].'-->'; //add this HTML to the blockCloseHTML variable so it will appear at the end of the current block
					}
				}
				
				$fbID='_'.$fbID; #error_log('setup for '.$fbID);
				
            //11-22-22 NFI - display checkbox/radio button selects as comma separated text if radioAsTxtPDF is set in pData
            if($pdfOrPrint && $pData['radioAsTxtPDF'] && !$reqVars['qzkey'] && (strpos($fb['type'],'Radio')!==false||strpos($fb['type'],'Checkbox')!==false) && ($fb['type']!='1 Checkbox'||$fb['opt_2']!='questionAsLabel')){ 
               $nwTxtVal=array();
               for($i=1;$i<=intval($fb['type']);$i++){
                  if($reqVars[$fbID]==$i||@$reqVars[$fbID.$i]==$i){ //NOTE - some of this label processing code is repeated below in regular radio/checkbox setup area
                     $optVs=strpos($fb['opt_'.$i],'||')!==false?explode('||',$fb['opt_'.$i]):0; //if a select item has double pipe characters, assume the content to the left is the value and the right is for display
                     $optLabel=$optVs?$optVs[1]:$fb['opt_'.$i]; #error_log($optLabel);
                     if(substr($optLabel,-1,1)==':'){$optLabel=substr($optLabel,0,-1);} //remove any colon added by user to the label
                     if($fb['payments']&&$fb['pmtShow']){ //1-4-22 HODAG - add the payment value if available and specified
                        $optLabel.=' &rsaquo; <span class="inline-pmt-amt">$'.($reqVars[$fbID.$i.'_pmt']?(!$fbPmtRound?number_format($reqVars[$fbID.$i.'_pmt'],2,'.',''):$reqVars[$fbID.$i.'_pmt']):($fb['opt_'.$i.'ans']?$fb['opt_'.$i.'ans']:'0')).'</span>';
                     } 
                     $nwTxtVal[]=$optLabel;
                  }
               }
               if(count($nwTxtVal)>0){
                  $fb['type']=count($nwTxtVal)<2?'Medium Line':'Tiny Textbox'; #Full-Width Line
                  $reqVars[$fbID]=implode(', ',$nwTxtVal);
               }
            }

				//break type down into individual words for use below
            $type=explode(" ",$fb['type']); //finger sketch uses finger signature class
            $typeTitle=strpos($type[1],'Checkbox')===0||$type[1]=='Radio'?'CheckboxRadio':($type[0]=='Phone'?'MediumLine':($type[1]=='Sketch'?'FingerSignature':alphaNumOnly(str_replace(" ","",$fb['type']),0,1,1)));
            
            //add the current typeTitle to the open row input types array for possible use below when setting up the item row div - 12-19-22 - ONLY ADD if this line is VISIBLE
            if(!$fb['dispCond'] || in_array($fbID,$fbRepCondItems['condVisible'])){$fbCurBlockTypes[]=$typeTitle;}
            #error_log($fb['question'].' -- '.($fb['dispCond']).' -- '.(in_array($fbID,$fbRepCondItems['condVisible'])?'yes':'no'));

            //set variable to indicate if the current content is information only, or includes inputs
				$dispOnly=strpos($fb['type'],'Paragraph')!==false || strpos($fb['type'],'Heading')!==false || strpos($fb['type'],'HTML')!==false?1:0;
				$emptyInput=$dispOnly||$reqVars[$fbID]?0:1; #error_log('emptyInput: '.$emptyInput.', fbID: '.$fbID);
				#error_log($typeTitle);
				//if the current input is a new section, add the section divider here - forceNewSection added for NFI, for conditional items
				if(($fb['dispType']=='New Section' || $fb['forceNewSection']) && !$pData['sectionsAsPages']){$formHTML.="\n".'<div class="fbSection'.($fb['encloseClass']?' '.$fb['encloseClass']:'').'" id="fbSection_'.$fb['rID'].'"'.($fb['encloseStyle']?' style="'.$fb['encloseStyle'].'"':'').'></div>';}
				//if the current input is a new page, add the force page break divider here
				if($fb['dispType']=='New Page'){$formHTML.="\n".'<div class="fbPageSplit"></div>'.($pData['newPageRepeatIntro']?$introHTML:'');} //3-15-26 NFI - currently newPageRepeatIntro is only set in a custom form processing script, rather than via the _form_setup.php script
				//12/5/19 - extra prefix HTML may be injected 
				if($fb['prefixHTML']){$itemHTML.=$fb['prefixHTML'];} 

				//setup spans for spacing inline items, extra enclosing span for inline conditionals, showing required asterisk, and stylizing title content
				$inlineCt=count($fbCurBlockTypes)-1;
				$itemHTML.=(($fb['dispType']=='In-Line'||($pdfOrPrint && $fb['dispType']=='PDF In-Line'))?($pdfOrPrint?'':'<span class="fbMobileLineBreak"></span>').
				'<span class="fbInLine fbInLine'.($inlineCt).($inlineCt%2==0?' fbInLine2n':'').($inlineCt%3==0?' fbInLine3n':'').($inlineCt%4==0?' fbInLine4n':'').'"></span>':''); //2-10-22 - adding interval based inline spacer markers for CSS styling
				//add an enclosing span around each complete Q/A item
				/*if(!$dispOnly){*/$itemHTML.='<span class="fbItemContainer'.(strpos($typeTitle,'ListItem')!==false?' fbListContainer':'').($fb['class']?' '.$fb['class'].'Container':'').
				((strpos($typeTitle,'ListItem')!==false||($type[count($type)-1]=='Selector'&&$typeTitle!='DateSelector'))?' fbListOrSelectContainer':'').' fbItem'.$typeTitle.($typeTitle=='TimeSelector'?($fb['opt_2']=='singleList'?' fbSingleTimeSelect':' fbMultTimeSelect'):'').
				(strpos($typeTitle,'Upload')!==false&&accessData('formBuilderUploadAsBtn')&&$fb['opt_1']?' fbUploadBtnContainer':''). //10-19-22 NFI - add a container class for upload setup that should be styled as a button
				($typeTitle=='CheckboxRadio'?' fb'.($type[1]=='Radio'?'Radio':'Check').'Ct_'.intval($type[0]):''). //add opt ct for CSS use
				($fb['natWidth']?' fbNatW':'').($fb['prefix']||$fb['suffix']?' fbItemHas'.($fb['prefix']?'Prefix':'').($fb['suffix']?'Suffix':''):'').'" id="fbItemContainer_'.$fb['rID'].'"'.
				($fb['encloseStyle']?' style="'.$fb['encloseStyle'].'"':'').'>';//} 
            if($fb['forceNewSectionInner']){$itemHTML.="\n".'<div class="fbSection'.($fb['encloseClass']?' '.$fb['encloseClass']:'').'" id="fbSection_'.$fb['rID'].'"'.($fb['encloseStyle']?' style="'.$fb['encloseStyle'].'"':'').'></div>';} //11-22-22 NFI - add a section inside enclosing fbContainer - allows section divider in conditionals
				//setup a hidden input to associate the rID value for this form item with its fbID ordering value
				$itemHTML.=$pdfOrPrint?'':'<input type="hidden" name="rID'.$fbID.'" id="rID'.$fbID.'" value="'.$fb['rID'].'" class="item_rID" /><input type="hidden" name="_'.$fb['rID'].'" id="_'.$fb['rID'].'" value="'.$fbID.'" class="item_rID_order" />';
				//add line breaks to the questions UNLESS there are HTML tags present - then assume any desired HTML is already applied - MAS- NO MODS to HTML CODE input
				$fbQuestion=nl2br(trim($fb['question']));
				if(strpos($fb['type'],'HTML')===false && $fbQuestion){
					$fbqHTML=0;
					$htmlCk=array('<li','<ul','<ol','<div','<p','<h1','<h2','<h3','<h4','<h5','<h6');#'<strong>','<em>','<span>', - DONT remove line breaks around inline elements
					foreach($htmlCk as $hCk){ $hCk2=str_replace('<','</',$hCk);
						if(!$fbqHTML && strpos($fbQuestion,$hCk)!==false){$fbqHTML=1;}
						$fbQuestion=str_replace('<br />'.$hCk,$hCk,str_replace("\r\n<br />".$hCk,$hCk,str_replace("<br />\r\n".$hCk,$hCk,$fbQuestion)));
						$fbQuestion=str_replace($hCk2.'<br />',$hCk2,str_replace($hCk2."\r\n<br />",$hCk2,str_replace($hCk2."<br />\r\n",$hCk2,$fbQuestion)));
					}
					$fbQuestion=str_replace('®','<sup>®</sup>',str_replace('&reg;','<sup>&reg;</sup>',$fbQuestion));//added for MNRI
					//REMOVE HTML entities that don't render correctly in dompdf
					if($fPrc=='pdf'){ #$fbQuestion=convertFromHTML($fbQuestion); //this function doesnt work during PDF output
						$rmStrings=array("&rsquo;"=>"'","&rdquo;"=>'"',"&lsquo;"=>"'","&ldquo;"=>'"',"&amp;"=>"&","&bull;"=>"•");
						foreach($rmStrings as $f=>$r){$fbQuestion=str_replace($f,$r,$fbQuestion);} #error_log($fbQuestion);
					}
				}
				if(strpos($fb['type'],'HTML')!==false){
					$itemHTML.=$fb['question'];//since this is already custom HTML, any mods should be handled via fb_custom script #'<div class="fbHTML"'.($fb['style']?' style="'.$fb['style'].'"':'').'>'.$fbQuestion.'</div>';
            }elseif(strpos($fb['type'],'Heading')!==false){
					$itemHTML.='<h'.$type[1].' class="fbInfoH'.$type[1].($fb['class']?' '.$fb['class']:'').'"'.($fb['style']?' style="'.$fb['style'].'"':'').'>'.$fbQuestion.'</h'.$type[1].'>';
				}elseif(strpos($fb['type'],'Paragraph')!==false){
					$itemHTML.='<'.($fbqHTML?'div':'p').' class="fbInfoTxt'.(count($type)>1?$type[0]:'').($fb['class']?' '.$fb['class']:'').'"'.($fb['style']?' style="'.$fb['style'].'"':'').'>'.$fbQuestion.'</'.($fbqHTML?'div':'p').'>';
				}elseif($fbQuestion||$fb['req']=='yes'){ 
					$quizQCt++; //increment quiz question numbering
					$showQuestion=$fbQuestion && ($fb['type']!='1 Checkbox'||$fb['opt_2']!='questionAsLabel')?1:0; //if question is being used as label, we still may need to show the fbReq indicator
					if($showQuestion && substr($fbQuestion,-1,1)==':'){$fbQuestion=substr($fbQuestion,0,-1);} //remove any colon added by user to the title
					if($showQuestion && $pdfOrPrint){
                  $fbQuestion=str_replace('upload ',(/*$reqVars[$fbID]||*/$type[1]!='Upload'?' ':'provide '),str_replace('Upload ',(/*$reqVars[$fbID]||*/$type[1]!='Upload'?' ':'Provide '),$fbQuestion));
               } //change upload to provide for print or pdf 
					$itemHTML.=($showQuestion||$pData['quiz']?'<span class="fbTitle" id="label'.$fbID.'">':'').($pData['quiz']?'<span class="fbQuizInc">'.$quizQCt.'.</span> <span>':'').
					($fb['req']=='yes'&&!$reqPostTitle&&!$pData['hideReqNote']?'<span class="fbReq">*</span>':'').
					($showQuestion?trim($fbQuestion).(substr($fbQuestion,-1,1)=='?'/*||substr($fbQuestion,-1,1)==')'*/?'':'<span class="fbColon">:'.($fPrc=='pdf'?' ':'').
					($type[1]=='Upload'&&$reqVars[$fbID]&&!$pdfOrPrint?'<span class="fbUploadsClickToView">[click to '.(strpos($reqVars[$fbID],'.enc')!==false?'download':'view').']</span>':'').
					'</span>').($fb['req']=='yes'&&$reqPostTitle&&!$pData['hideReqNote']?'<span class="fbReq">*</span>':'').($pData['quiz']?'</span>':'').'</span>':'');
				}
				//setup user inputs IF this is not an information display only entry
				if(!$dispOnly){#error_log('type: '.$fb['type'].', id: '.$fbID.' -> '.$reqVars[$fbID]);

               //2-21-23 BFC - if a line input is set as a user payment input, configure all values here (test with replicated inputs)
               if($pData['payments'] && $type[1]=='Line' && $fb['payments']){
                  $fb['prefix']='$'; $fb['opt_3']='numReq'; $fb['js']='fbPmtUpdateTotal();'; $fbPaymentValues[$fbID]['type']='variable';
               }
					
					//11-23-20 setup answer or payment value arrays if needed (moved up from below & processed regardless of output type) - WE DO NOT TRACK THIS FOR REPLICATED INPUTS - original input group data is always referenced - 1-4-22 HODAG
					if(($pData['quiz']||$pData['payments']) && ($type[1]=='List'||strpos($type[1],'Checkbox')===0||$type[1]=='Radio') && strpos($fbID,'r')===false){
						for($i=1;$i<=intval($type[0]);$i++){
							if($iptVal=$fb['opt_'.$i.'ans']){#error_log('answer found');
								$iptType=$type[1]=='List'?'select':($type[1]=='Radio'?'radio':'checkbox');
								if($pData['quiz']){
									$fbAnswerValues[$fbID]['_'.$i]=1; $fbAnswerValues[$fbID]['type']=$iptType;
									$fbAnswerValues[$fbID]['txt'][]=convertToHTML($fb['opt_'.$i]); //7-5-22 MAS - selectList() setup function uses convertToHTML for all option values, so mirror here (this is only used for select list option comparison below)
								}
								if($fb['payments']){
									$fbPaymentValues[$fbID]['type']=$iptType;
									$fbPaymentValues[$fbID]['_'.$i]=$iptVal;
								}
							}
						}
						#error_log($fbID); errorLogArray($fbPaymentValues[$fbID]);
					}
					//if the current form already has a transaction ID set, then no payment value can be altered as payment has already been captured
					#$disabledInput=!$pdfOrPrint&&$reqVars['fbTxnID']&&$fbPaymentValues[$fbID]?1:0;

					//6-2-22 MAS - if this is a quiz pdf output and correct/incorrect highlights are visible, set up the list item highlight
					$ansHighlight="";
					if($type[1]=='List'&&$pData['quiz']&&$fPrc=='pdf'&&$fbAnswerValues[$fbID]){
						$ansHighlight=(!$adm&&!$reqVars['qzkey']&&!$pData['qHilightUserPDF']?'':
						(($reqVars['qzkey']||($pData['qCorrectHilightPDF']&&$fPwd&&!$rData['draft']&&in_array($reqVars[$fbID],$fbAnswerValues[$fbID]['txt'])))?' fbQuizCorrect':
						($reqVars[$fbID]&&!in_array($reqVars[$fbID],$fbAnswerValues[$fbID]['txt'])&&$pData['qFailHilightPDF']&&$fPwd&&!$rData['draft']?' fbQuizIncorrect':'')));
						//set default answer for answer key - NOTE!  We are ONLY using the first
						if($adm&&$reqVars['qzkey']){$reqVars[$fbID]=count($fbAnswerValues[$fbID]['txt'])>1?'<li>'.implode("</li><li>",$fbAnswerValues[$fbID]['txt']).'</li>':$fbAnswerValues[$fbID]['txt'][0];}
					}
					//first, if this is a print or pdf output, setup alternate display of completed fields, or input fields - NOTE that display data for checkboxes and radio groups are setup below with the actual input elements
					if(@$reqVars[$fbID] && strpos($fb['type'],'Checkbox')===false && $type[1]!='Radio' && $pdfOrPrint){
						$dispHTML=''; 
						//generate a signature or sketch image for output
						if($type[0]=='Finger'){#error_log('type: '.$fb['type'].' - '.$reqVars[$fbID]);
                     #error_log($fbID.', '.$reqVars['fSign'.$fbID.'Size']);
                     #$jSize=explode('|',$reqVars['fSign'.$fbID.'Size']??"");
                     $jCanvSize=$reqVars['fSign'.$fbID.'Size'];
                     $jImgArgs=explode(',',$reqVars[$fbID]);
							$jSketch=$fb['type']=='Finger Sketch'?1:0; #error_log('opt_2: '.$fb['opt_2']);
                     $jImgW=$jSketch?720*(intval($fb['opt_2'])/100):360;
                     $jImgH=$jSketch?720*(intval($fb['opt_2'])/100):60; #error_log($fb['opt_1'].','.$fb['opt_2']);
                     $jBkgd=$jSketch&&!empty($fb['opt_3'])?$fb['opt_3']:'';
							$jImgPath=jSignImageConvert($jImgArgs[1],'jpg',$jImgW,$jImgH,$jCanvSize,$jBkgd,$jSketch);
							$jImgData=getimagesize($_SERVER['DOCUMENT_ROOT'].$jImgPath);
							$jDispSize=resizeRect($jImgData[0],$jImgData[1],$jImgW,$jImgH); #error_log('jImgW: '.$jImgW.', jImgH: '.$jImgH.', image resize ret: '); errorLogArray($jDispSize);
							#$dispHTML='<br /><img src="'.$siteRoot.$jImgPath.'" alt="signature" width="'.$jDispSize[0].'" height="'.$jDispSize[1].'" style="width:'.$jDispSize[0].'px;height:'.$jDispSize[1].'px;margin:10px 0 0 6px;" />';
							$dispHTML='<br /><img src="'.$siteRoot.$jImgPath.'" alt="signature" width="'.$jDispSize[0].'" height="auto" style="width:'.$jDispSize[0].'px;height:auto;max-width:100%;margin:10px 6px 6px 6px;" />';
							if(!$jImgArgs[1]){$emptyInput=1;}
						}
						elseif($fb['type']=='Time Selector'){ //time select values are not currently urlencoded
							$dispHTML=$reqVars[$fbID].($fb['opt_2']=='singleList'?'':(':'.$reqVars[$fbID."2"].($fb['opt_1']=='hour_24'?'':' '.$reqVars[$fbID."3"])));
						}
						elseif($type[count($type)-1]=='Selector'){
                     #$dispHTML=urldecode($reqVars[$fbID]); - urldecode should be automatic for $_REQUEST variables
                     $dispHTML=$reqVars[$fbID];
                     if($fb['type']=='Date Selector' && $fb['altFormat']){$dispHTML=date($fb['altFormat'],strtotime($dispHTML));}
                  }
						elseif($type[1]=='Upload'){ //NFI - 11-11-22 - thumb grid layout setup shared with on-site editable gallery display below above - USE SAME THUMB SIZE so thumb images can be shared
							$fbUploads=explode(',',$reqVars[$fbID]); 
                     $fbTileDisp=accessData('formBuilderUploadsAsTiles')&&$fb['opt_2']?1:0;
                     if(accessData('formBuilderUploadCountOnly')&&!$fbTileDisp){
                        $dispHTML.=count($fbUploads).' File'.(count($fbUploads)!=1?'s':'').' Uploaded';
                     }else{
                        if($fbTileDisp){$dispHTML.='<div style="padding-top:10px;" class="fbFileUploadTilesPDF">';}
                        $imgSize=$dSize=accessData('formBuilderUploadsTileSize')?accessData('formBuilderUploadsTileSize'):100; $dBreak=6; $dCt=0; //7-17-23 MAS - allow custom sizing of file thumbnails
                        foreach($fbUploads as $fbUpload){ $dCt++;
                           $isEncrypted=substr($fbUpload,strlen($fbUpload)-4)=='.enc'?1:0;
                           $fbBasename=basename($isEncrypted?substr($fbUpload,0,strlen($fbUpload)-4):$fbUpload);
                           if($fbTileDisp){
                              $fbFileExt=strtolower(removeExt($fbBasename,0,1));
                              if(strpos($_SESSION['mediaDef']['imageFormats'],$fbFileExt)!==false){$imgType='image';}
                              elseif(strpos($_SESSION['mediaDef']['fileFormats'],$fbFileExt)!==false){$imgType='file';}
                              elseif(strpos($_SESSION['mediaDef']['mediaFormats'],$fbFileExt)!==false){$imgType='media';}
                              //create thumbnail
                              $imgData=imageOutput(array('mediaImg'=>1,'src'=>$fbUpload,'output'=>'array','outputFolder'=>(accessData('formBuilderUploadsThumbDir')?accessData('formBuilderUploadsThumbDir'):'form_thumb'),'maxW'=>$imgSize,'maxH'=>$imgSize,'format'=>'jpg','noSearch'=>1,'decrypt'=>$isEncrypted));
                             //setup display HTML - 7-17-23 MAS - allow custom CSS for PDF thumbnail styling - would be added via form.css
                             $imgDispRect=resizeRect($imgData[1],$imgData[2],$dSize,$dSize); //11-11-22 - display sizing may be different from actual image sizing
                             $imgDispWidth=strpos($imgData[3],'_file_icons')!==false?37:$imgDispRect[0]; 
                             $imgDispHeight=strpos($imgData[3],'_file_icons')!==false?37:$imgDispRect[1];
                             $dispHTML.='<div'.(accessData('formBuilderUploadsTileCustomCSS')?'':' style="height:'.$dSize.'px;width:'.$dSize.'px;border:1px solid #ccc;background:url('.siteHostURL().'/_images/shared/crosshatch-wide.png);float:left;padding:3;margin-bottom:10px;margin-right:10px;"').'>
                              <a href="'.siteHostURL().'/_libs/file_download.php?src='.urlencode($fbUpload).'" target="_blank"><img src="'.siteHostURL().$imgData[3].'" width="'.$imgDispWidth.'" height="'.$imgDispHeight.'"  
                              '.(accessData('formBuilderUploadsTileCustomCSS')?'':'style="'.'margin-top:'.($imgType!='image'?'10px;':round(($dSize-$imgDispHeight)/2)).'px;'.'margin-left:'.round(($dSize-$imgDispWidth)/2).'px;"').' />';
                              if($imgType!='image'){ //add file title if not an image
                                 $dispHTML.='<span'.(accessData('formBuilderUploadsTileCustomCSS')?'':' style="font-size:10px!important;display:block;overflow:hidden;text-overflow:ellipsis;text-align:center;padding:0 3px 6px 3px;max-width:'.($dSize-6).'px;"').'>'.$fbBasename.'</span>';
                              } 
                              $dispHTML.='</a></div>';
                              if($dCt==$dBreak){$dispHTML.='<div style="clear:both;"></div>';$dCt=0;}
                           }else{
                              $dispHTML.='<div>'.#(count($fbUploads)>1?'<br />':'').//<BR> TAGS CAUSE DOMPDF TO CHOKE WHEN NUMBER OF FILES IS LONGER THAN A SINGLE PAGE - USE <DIV> INSTEAD OF <BR>
                              ($fPrc=='pdf' && accessData('formBuilderUploadLinksInPDF')?'<a class="fbDownloadLinkPDF" target="_blank" href="'.siteHostURL().'/_libs/file_download.php?src='.urlencode($fbUpload).'">':'').'&bull; '.$fbBasename.
                              ($fPrc=='pdf' && accessData('formBuilderUploadLinksInPDF')?(accessData('formBuilderClickToDownloadTxt')?' (click to download)':'').'</a>':'').
                              '</div>';
                           }
                        }
                        if($fbTileDisp){$dispHTML.='<div style="clear:both;"></div></div>';}
                     }
                  }
						#else{$dispHTML=$type[0]=='Email'?$reqVars[$fbID]:nl2br(trim(alphaNumOnly($reqVars[$fbID],0,0,0)));} #this was removing characters like commas and perhaps not needed with the newer version of DOMPDF
						#else{$dispHTML=$type[0]=='Email'?$reqVars[$fbID]:nl2br(trim($reqVars[$fbID]));} //alphaNumOnly($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0)
						#else{$dispHTML=$type[0]=='Email'?$reqVars[$fbID]:'<div>'.str_replace("\n","</div><div>",html_entity_decode(trim($reqVars[$fbID]), ENT_COMPAT, 'UTF-8')).'</div>';} //alphaNumOnly($str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0)
						else{
							$dispHTML=$type[0]=='Email'?$reqVars[$fbID]:
							(strpos($fb['type'],'Textbox')===false?str_replace("\n","<br />",trim($reqVars[$fbID].
								($fb['payments']&&$fb['pmtShow']&&$reqVars[$fbID.'_pmt']?' &rsaquo; <span class="inline-pmt-amt">$'.(!$fbPmtRound?number_format($reqVars[$fbID.'_pmt'],2,'.',''):$reqVars[$fbID.'_pmt']).'</span>':'') //1-7-22 HODAG - include payment value in output display if selected and available
							)): //CONTINUE USING <BR> FOR NON TEXTBOX CONTENT SO SUFFIX HTML & INLINE DISPLAY WILL APPEAR CORRECTLY
							'<div>'.str_replace("\n","&nbsp;</div><div>",trim($reqVars[$fbID])).'</div>'); //<BR> TAGS IN LONG TEXT BLOCKS CAUSE DOMPDF TO CHOKE - USE <DIV> INSTEAD OF <BR> FOR TEXTBOXES
						} 
						//if any display HTML was generated, add it to pDataHTML here along with any prefix or suffix content
						if($dispHTML){#error_log($dispHTML);
							$itemHTML.=(strpos($fb['type'],'Textbox')!==false?'<div class="fbTextBoxTitleSpacer" style="height:2px;"></div>':'').
							#($fb['prefix']?'<span class="fbPrefix">'.$fb['prefix'].'</span>':'').
							'<span class="fbAnsDisp'.(strpos($fb['type'],'Textbox')===false?' fbAnsDispLine':'').$ansHighlight.'">'.//12-2-22 LTAP - put prefix/suffix with answer text on PDF output
                     ($fb['prefix']?'<span class="fbPrefixPDF">'.$fb['prefix'].'</span>':'').$dispHTML.'</span>'.($fb['suffix']?'<span class="fbSuffixPDF">'.$fb['suffix'].'</span>':'');
							#($fb['suffix']?'<span class="fbSuffix">'.$fb['suffix'].'</span>':'');
                     if($fb['suffixHTML']){$itemHTML.=$fb['suffixHTML'];}  //4-14-23 NFI - extra suffix HTML may be injected
						}
					}else{
						//setup unique check for email, phone and line inputs
						if(!$pdfOrPrint && ($type[1]=='Line'||$type[0]=='Email'||$type[0]=='Phone') && $fb['opt_1']=='uniqueReq'){#error_log('unique req setup');
							//if uniqueReq was provided, setup an array of all available unique comparison data from previous submissions if this array has not already been created
							if(count($uniqueAll)==0){
								@$ckRes=processDB('query',"SELECT `unique` FROM `".$fSubmitDB."` WHERE `formID`='".$pData['id']."'".($fPwd?" AND `pswd`!='".escapeString($fPwd)."'":""));
								while(@$ckRow=processDB('assoc',$ckRes)){
									if($ckRow['unique']){
										$uniqueAll[]=unserialize($ckRow['unique'],['allowed_classes'=>false]);
									}
								}
							}
							//now generate the reserved text array for the current input
							$reservedTxt=array();
							foreach($uniqueAll as $uniqueCur){
								foreach($uniqueCur as $uniqueCurIn){
									if(is_array($uniqueCurIn) && $fb['rID']==$uniqueCurIn['rID']){
										$uniqueVal=(strpos($uniqueCurIn['tp'],'Email')===0||$uniqueCurIn['enc'])?decryptData(accessData('encstr'),$uniqueCurIn['a'][0]):$uniqueCurIn['a'][0];
										$reservedTxt[]=trim(strtolower(str_replace('"','',$uniqueVal))); #error_log('answer='.$uniqueVal);
										break;
									}
								}
							}
							$reservedTxt=array_unique($reservedTxt);
							//if this is an existing record, make sure its name does not appear in the list (as a backup to the pswd check above)
							if($reqVars[$fbID]){if($rPos=array_search(trim(strtolower($reqVars[$fbID])),$reservedTxt)){unset($reservedTxt[$rPos]);}}
							//now setup the javascript to validate unique input for this field
							if(count($reservedTxt)>0){
								$postValidations.="\n"."ckVal".$fbID."=$('#".$fbID."').val(); ckTitle".$fbID.'="'.str_replace('"','',$fb['question']).'";'."
								if(ckVal".$fbID."!=''){
									uCk".$fbID.'=new Array("'.implode('","',$reservedTxt).'"); matchFound=0;'."
									for(i=0;i<=uCk".$fbID.".length;i++){if(String(uCk".$fbID."[i]).toLowerCase()==String(ckVal".$fbID.").toLowerCase()){
										//alert('"."Sorry, the text \"'+ckVal".$fbID."+'\" has already been used, and must be unique for every submission. Please enter alternate text."."');
										alert('"."Sorry, your answer for \"'+ckTitle".$fbID."+'\" has already been used, and must be unique for every submission. Please enter a different answer."."');
										//$('#".$fbID."').val('');
										$('#".$fbID."').focus();
										return false;
									}}
								}";
								/*$html.='<script type="text/javascript">'."$('#db__".$inputName."').blur(function(){".$curSubmitJS."});</script>";*/ #using this causes infinite loops when clicking the alert popup, which blurs the text, etc
							}
						}
						//add answer prefix if available
						if($fb['prefix']){
                     $itemHTML.=(!accessData('formBuilderNoAutoLineBreaks')&&!$fb['nobreak']&&$fb['type']!='Tiny Line'?'<br class="'.($fb['breakclass']?$fb['breakclass']:'show479').'" />':'').'<span class="fbPrefix">'.$fb['prefix'].'</span>';
                  }
						//setup appropriate inputs
						if($type[1]=='Line'||$type[0]=='Phone'){#error_log('line/phone: '.$reqVars[$fbID]);
							//add line input and validation code if required - insert blank line for print and pdf output
							$lineType=$type[0]=='Phone'?'Medium':$type[0];#error_log($lineType);
							#if($fb['pmtQtyInput']){error_log('fbID: '.$fbID.', pmQty for '.$fb['pmtQtyInput'].': '.$reqVars[$fbID]);}
							#if($pdfOrPrint){$itemHTML.='<img src="'.$siteRoot.'/_images/spacer.gif" class="fbInput fb'.$lineType.'Line fbBorderBottom" />';}
							if($pdfOrPrint){$itemHTML.='<span class="fbInput fb'.$lineType.'Line fbBorderBottom fbLineOutput">&nbsp;</span>';}
							else{$itemHTML.='<input aria-labelledby="label'.$fbID.'" type="'.($fb['opt_3']=='numReq'/*||$type[0]=='Phone'*/?'number':'text').'" name="'.$fbID.'" id="'.$fbID.'" '.($fb['preset']?' data-preset="'.$fb['preset'].'"':'').
                        ($fb['nonZero']?' data-nonzero="1"':'').($fb['minVal']?' min="'.$fb['minVal'].'"':'').($fb['maxVal']?' max="'.$fb['maxVal'].'"':'').
								($fb['js']||$type[0]=='Phone'?' onkeyup="'.($type[0]=='Phone'?'fbPhoneInputWatch(\''.$fbID.'\');':'').$fb['js'].'" ':'').
                        ($fb['opt_3']=='numReq'?' onchange="'.$fb['js'].'" ':'').#' onkeypress="fbNumInputWatch(event);"':''). //11-14-23 - keypress not needed now that this is a number input, but run js onchange since increment arrows on input may be used
								'class="fbInput fb'.$lineType.'Line'.($fb['pmtQtyInput']?' pmtQty pmtQty_'.$fb['pmtQtyInput']:'').'"'.($fb['style']?' style="'.$fb['style'].'"':'').($fb['readonly']?' readonly':'').' value="'.
								($reqVars[$fbID]?$reqVars[$fbID]:
                           ($fPwd&&!$pData['presetForce']?'': //DONT add a default value when opening an existing form submission UNLESS force is set - NFI 4-21-25
                              ($fb['preset']?$fb['preset']:
                                 #($fb['opt_4']=='userName'&&!$pData['usrAcctNoDef']&&$_SESSION['usract']['firstName']?$_SESSION['usract']['firstName'].($_SESSION['usract']['lastName']?' '.$_SESSION['usract']['lastName']:''):''))).'" />';}
                                 ($fb['opt_4']=='userName'&&!$pData['usrAcctNoDef']?
                                    (stripos($fb['question'],'Last')===false&&$_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']:'').
                                    (stripos($fb['question'],'First')===false&&$_SESSION['usract']['lastName']?(stripos($fb['question'],'Last')===false?' ':'').$_SESSION['usract']['lastName']:''):
                                 '')
                              )
                           )
                        ).
                        '" />';
                     }
							if($fb['req']=='yes'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","req","Please complete all required information",'.$fb['repGroup'].');';}
							if($fb['opt_3']=='numReq'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","float","A number is required",'.$fb['repGroup'].');';}//Only digits and periods allowed
							if($type[0]=='Phone'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","phone","Please enter a complete 10 digit phone number \\nbeginning with area code",'.$fb['repGroup'].');';}//check for a complete phone number
							//if a name is found, attempt to use it - or to construct a full name from parts
							#if(strpos('name, full name, preferred name, first, first name',strtolower(trim($fb['question'])))!==false && $reqVars[$fbID]){$fsvName=$reqVars[$fbID];}
							#if(strpos('middle, middle name, middle initial, last, last name',strtolower(trim($fb['question'])))!==false && $reqVars[$fbID]){$fsvName.=($fsvName?' ':'').$reqVars[$fbID];}
						}elseif($type[0]=='Email'){
							//add input and email validation code if required - insert blank line for print and pdf output
							#if($pdfOrPrint){$itemHTML.='<img src="'.$siteRoot.'/_images/spacer.gif"  class="fbInput fbMediumLine fbBorderBottom" />';}
							if($pdfOrPrint){$itemHTML.='<span class="fbInput fbMediumLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
							else{$itemHTML.='<input aria-labelledby="label'.$fbID.'" type="email" name="'.$fbID.'" id="'.$fbID.'" '.($fb['preset']?' data-preset="'.$fb['preset'].'"':'').
								($fb['js']?' onkeyup="'.$fb['js'].'" ':'').'class="fbInput fbMediumLine"'.($fb['style']?' style="'.$fb['style'].'"':'').' value="'.
								($reqVars[$fbID]?$reqVars[$fbID]:($fPwd&&!$pData['presetForce']?'':($fb['preset']?$fb['preset']:($fb['opt_4']=='userEmail'&&!$pData['usrAcctNoDef']&&$_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):'')))).'" />';}
							if($fb['req']=='yes'){
								$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","req","Please enter an email address",'.$fb['repGroup'].');'."\n".
								'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","email","The email address must be valid",'.$fb['repGroup'].');';
							}
							if(strpos($fb['type'],'Confirm')!==false && !$pdfOrPrint){ //this email input also includes an additional confirmation input - DONT SHOW for PDF and PRINT output
								//close the previous email input and create a new confirmation input and add a dummy fbDiv to push the inputs apart (hacky!)
								$itemHTML.='</span>'./*<div class="fbDiv"></div>*/'<span class="fbInLine"></span><span class="fbItemContainer fbItem'.$typeTitle.'">'.
								($fb['req']=='yes'&&!$reqPostTitle&&!$pData['hideReqNote']?'<span class="fbReq">*</span>':'').'<span class="fbTitle" id="label_confirm'.$fbID.'">Confirm '.nl2br($fb['question']).'<span class="fbColon">:</span>'.
								($fb['req']=='yes'&&$reqPostTitle&&!$pData['hideReqNote']?'<span class="fbReq">*</span>':'').'</span>';
								$itemHTML.='<input aria-labelledby="label_confirm'.$fbID.'" type="email" name="'.$fbID.'_confirm" id="'.$fbID.'_confirm" class="fbInput fbMediumLine" value="'.$reqVars[$fbID].'" />';
								if($fb['req']=='yes'){
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_confirm","req","Please confirm your email address",'.$fb['repGroup'].');'."\n".
									'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_confirm","email","The confirmation email address must be valid",'.$fb['repGroup'].');';
								}
								$postValidations.="\n".'if($("#'.$fbID.'").val()!=$("#'.$fbID.'_confirm").val()){alert("Your email addresses do not match.");$("#'.$fbID.'_confirm").focus();return false;}';
							}
						}elseif($type[1]=='Textbox'){
							//add textarea input and validation code if required - insert blank box for print and pdf output
							#if($pdfOrPrint){$itemHTML.='<br /><img src="'.$siteRoot.'/_images/spacer.gif" class="fbPrintImg fbTextarea fb'.$type[0].'Text fbBorderAll" />';}
							if($pdfOrPrint){$itemHTML.='<div class="fbPrintImg fbTextarea fb'.$type[0].'Text fbBorderAll"></div>';}
							else{ 
                        $itemHTML.='<br class="fbTitleBR" /><textarea aria-labelledby="label'.$fbID.'" name="'.$fbID.'" id="'.$fbID.'"'.($fb['preset']?' data-preset="'.$fb['preset'].'"':'').
								($fb['style']?' style="'.$fb['style'].'"':'').($fb['readonly']?' readonly':'').' class="fbTextarea fb'.$type[0].'Text">'.($reqVars[$fbID]?$reqVars[$fbID]:($fPwd&&!$pData['presetForce']?'':($fb['preset']??''))).'</textarea>';
                     }
							if($fb['req']=='yes'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","req","Please complete all required information",'.$fb['repGroup'].');';}
						}elseif($type[0]=='Credit'){
							//11-21-20 - THIS SHOULD NO LONGER BE USED - payment will be triggered by formBuilderPayments and formBuilderPaymentOptions in setup.php 
							/*
							//check for a preset payment value
							$pmtPreset=$fb['opt_1']?number_format(floatval($fb['opt_1']),2,'.',','):0;
							$pmtDisp=$reqVars[$fbID.'_amt']?$reqVars[$fbID.'_amt']:($pmtPreset?$pmtPreset:'');
							//add credit card fields and validation code if required
							$itemHTML.='<div style="position:relative;" class="fbPmtInputsDiv"><div class="fbOpts">Payment Amount: <span class="fbPmtDisp">$&nbsp;</span>';
							#if($pdfOrPrint){$itemHTML.=$pmtDisp?'<span class="fbPmtDisp">'.$pmtDisp.'</span>':'<img src="'.$siteRoot.'/_images/spacer.gif"  class="fbInput fbTinyLine fbBorderBottom" />';}
							if($pdfOrPrint){$itemHTML.=$pmtDisp?'<span class="fbPmtDisp">'.$pmtDisp.'</span>':'<span class="fbInput fbTinyLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
							else{$itemHTML.=($pmtPreset?'<span class="fbPmtDisp">'.$pmtDisp.'</span>':'').'<input type="'.($pmtPreset?'hidden':'text').'" name="'.$fbID.'_amt" id="'.$fbID.'_amt"'.($pmtPreset?'':' class="fbInput fbTinyLine"').' value="'.$pmtDisp.'" />';}
							$itemHTML.='</div><div class="fbOpts">Name on Card: ';
							if($pdfOrPrint){$itemHTML.=$reqVars[$fbID.'_name']?'<span class="fbAnsDisp">'.$reqVars[$fbID.'_name'].'</span>':'<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
							else{$itemHTML.='<input type="text" name="'.$fbID.'_name" id="'.$fbID.'_name" class="fbInput fbShortLine" value="'.$reqVars[$fbID.'_name'].'" />';}
							if($fPgTotal==1 && (!$pv || !$reqVars[$fbID.'_amt'])){//only show these inputs if we're outputting or generating a single form record, and are NOT in the admin OR there is no amount already saved
								$itemHTML.='</div><div class="fbOpts">Card Type: ';
								if($pdfOrPrint){$itemHTML.=$reqVars[$fbID.'_type']?'<span class="fbAnsDisp">'.$reqVars[$fbID.'_type'].'</span>':'<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
								else{$itemHTML.=selectLists($fbID.'_type','cc',$reqVars[$fbID.'_type']);}
								$itemHTML.='</div><div class="fbOpts">Card Number: ';
								#if($pdfOrPrint){$itemHTML.='<img src="'.$siteRoot.'/_images/spacer.gif" class="fbInput fbShortLine fbBorderBottom" />';}
								if($pdfOrPrint){$itemHTML.='<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
								else{$itemHTML.='<input type="text" name="'.$fbID.'_num" id="'.$fbID.'_num" class="fbInput fbShortLine" value="" />';} //NEVER re-show the credit card number - user must always re-enter
								$itemHTML.='</div><div class="fbOpts">Card Exp: ';
								#if($pdfOrPrint){$itemHTML.='<img src="'.$siteRoot.'/_images/spacer.gif"  class="fbInput fbShortLine fbBorderBottom" />';}
								if($pdfOrPrint){$itemHTML.='<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
								else{$itemHTML.=selectLists($fbID.'_expM','numMonth').' / '.selectLists($fbID.'_expY','numYear2');} //NEVER re-show the expiration date, user must always re-enter
								//only ask for the CVV code if we are processing a live transaction, and also NOT printing or saving to pdf, since the CVV code CANNOT be stored
								if(accessData('formBuilderProcessCC') && !$pdfOrPrint){
									$itemHTML.='</div><div class="fbOpts">CVV Code: <input type="text" name="'.$fbID.'_cvv" id="'.$fbID.'_cvv" class="fbInput fbTinyLine" value="" />
									<a href="javascript:void(0);" onmouseover="$(\'#cvv2_help\').css(\'display\',\'block\');" onmouseout="$(\'#cvv2_help\').css(\'display\',\'none\');">What is this?</a>
									<img src="/_images/estore/cvv2help.jpg" id="cvv2_help" class="fbCVV" style="display:none;position:absolute;"/>';
								}
								$itemHTML.='</div><div class="fbOpts">Billing Address: ';
								if($pdfOrPrint){$itemHTML.=$reqVars[$fbID.'_address']?'<span class="fbAnsDisp">'.$reqVars[$fbID.'_address'].'</span>':'<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
								else{$itemHTML.='<input type="text" name="'.$fbID.'_address" id="'.$fbID.'_address" class="fbInput fbShortLine" value="'.$reqVars[$fbID.'_address'].'" />';}
								$itemHTML.='</div><div class="fbOpts">Billing Zip Code: ';
								if($pdfOrPrint){$itemHTML.=$reqVars[$fbID.'_zip']?'<span class="fbAnsDisp">'.$reqVars[$fbID.'_zip'].'</span>':'<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';}
								else{$itemHTML.='<input type="text" name="'.$fbID.'_zip" id="'.$fbID.'_zip" class="fbInput fbShortLine" value="'.$reqVars[$fbID.'_zip'].'" />';}
								if($fb['req']=='yes'){
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_amt","req","Please enter the the payment amount you are authorizing",'.$fb['repGroup'].');';
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_name","req","Please enter the name on your credit card",'.$fb['repGroup'].');';
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_type","req","Please enter your credit card type",'.$fb['repGroup'].');';
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_num","req","Please enter your credit card number",'.$fb['repGroup'].');';
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_expM","req","Please enter your credit card expiration month",'.$fb['repGroup'].');';
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_expY","req","Please enter your credit card expiration year",'.$fb['repGroup'].');';
									if(accessData('formBuilderProcessCC')){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_cvv","req","Please enter your credit card CVV code",'.$fb['repGroup'].');';}
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'_zip","req","Please enter your billing zip code",'.$fb['repGroup'].');';
								}
							}
							$itemHTML.='</div></div>'; //close the payment inputs
							*/
						}elseif($type[1]=='List'){
							if($pdfOrPrint){	//insert blank line for print and pdf output
								$itemHTML.='<span class="fbInput fbMediumLine fbBorderBottom fbLineOutput">&nbsp;</span>';
							}else{
								$itemListHasKeys=0; $itemListArray=array(); $itemListLiveCkArray=array(); 
								for($i=1;$i<=intval($type[0]);$i++){
									//if a select item has double pipe characters, assume the content to the left is the value and the right is for display
									//NOTE that ALL items in the list setup MUST either have this double pipe or NOT
									if($fb['payments']&&$fb['pmtShow']){ //IF we're showing the price of payment items, ONLY display it, but DONT include in the saved value
										$fb['opt_'.$i]=$fb['opt_'.$i].'||'.$fb['opt_'.$i].' &rsaquo; <span class="inline-pmt-amt">$'.($fb['opt_'.$i.'ans']?$fb['opt_'.$i.'ans']:'0').'</span>';
									}
									$optVs=explode('||',$fb['opt_'.$i]);
									$itemListHasKeys=count($optVs)>1?1:0;
									if($itemListHasKeys){$itemListArray[$optVs[0].($optVs[0]==intval($optVs[0])?' ':'')]=$optVs[count($optVs)-1];}else{$itemListArray[]=$optVs[0];} //10-13-23 - if optVs[0] is an integer, add a space after it to make sure its not interpreted as an integer key
                           $itemListLiveCkArray[]=convertToHTML($optVs[0]); //7-5-22 MAS - create a separate array to match previous selections against convertToHTML() processed values since any saved select values will have been converted
								}#errorLogArray($itemListLiveCkArray);
								//add the "select one" value to the top of the array, either with a key or without depending on whether the list values added above have keys
								$selectDefTitle=$fb['selectDefTitle']?$fb['selectDefTitle']:'-- Select One --';
								$itemListArray=$itemListHasKeys?array_merge(array(''=>$selectDefTitle),$itemListArray):array_merge(array($selectDefTitle),$itemListArray); #errorLogArray($itemListArray);
								$itemListSelect=$reqVars[$fbID]?$reqVars[$fbID]:($fPwd&&!$pData['presetForce']?'':($fb['preset']??'')); #error_log($itemListSelect);
								//1-7-22 HODAG - if saved selection isnt found ADD the item to the list
								if($itemListSelect && !in_array($itemListSelect,$itemListLiveCkArray)){ #error_log('selection not found: '.$itemListSelect);
									$keyedItemTitle=$itemListSelect.($itemListHasKeys&&$fb['payments']&&$fb['pmtShow']&&$reqVars[$fbID.'_pmt']?' &rsaquo; <span class="inline-pmt-amt">$'.$reqVars[$fbID.'_pmt'].'</span>':'');
									$itemListArray=$itemListHasKeys?array_merge($itemListArray,array($itemListSelect=>$keyedItemTitle)):array_merge($itemListArray,array($itemListSelect));
									if($fb['payments']){  //if this is a payment form, add an additional entry for this item's value - also add a flag in the array key if this is a replicated group item so it doesn't interfere with other selections
										$pmtFbID=explode('r',$fbID);//remove any replication group identifiers so we are working with the original input payment values array
										$fbPaymentValues[$pmtFbID[0]]['_'.(intval($type[0])+1).$pmtFbID[1]]=$reqVars[$fbID.'_pmt']?$reqVars[$fbID.'_pmt']:'0'; #error_log($fbID); errorLogArray($fbPaymentValues[$pmtFbID[0]]);
									}
								}
								#error_log($itemListSelect);
								//create the layout select list HTML
								$selHTML=selectLists($fbID,$itemListArray,$itemListSelect,$fb['js'],0,$fb['style'],$fb['class'],'0',array(),'label'.$fbID);
								#if($disabledInput){$selHTML=str_replace('<select','<select disabled',$selHTML);} //VALUES FROM DISABLED INPUTS WONT BE SUBMITTED
								$itemHTML.=$selHTML;
								//setup payment save input
								if($fb['payments']){$itemHTML.='<input type="hidden" name="'.$fbID.'_pmt" id="'.$fbID.'_pmt" value="'.$reqVars[$fbID.'_pmt'].'" />';}

								//add validation if needed
								if($fb['req']=='yes'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","req","Please complete all required questions",'.$fb['repGroup'].');';}
							}
						}elseif(strpos($type[1],'Checkbox')===0||$type[1]=='Radio'){
							//insert a line break OPTION (controlled by CSS file) if the display of this checkbox/radio group is NOT inline, AND this is NOT a single checkbox
							if($fb['dispType']!='In-Line' && (!$pdfOrPrint || $fb['dispType']!='PDF In-Line') && $fb['type']!='1 Checkbox'){
								$itemHTML.='<span class="fbSelectLineBreakSpan'.($fb['type']!='1 Checkbox' && strlen($fb['question'])>100?' fbOptLongTitleBreak':'').'"></span>';
							}
							//if this is a PDF/Print output of more than 2 checkboxes or radio options, create a 3 column table to display
							#$fbOptTable=$fPrc=='pdf' && $fb['dispType']!='In-Line' && intval($fb['type'])>2?1:0;
							#error_log('layoutOpts: '.$fb['layoutOpts']);
							$fbVertLayout=$fb['layoutOpts']=='vertical layout'?1:0; //vertical layout option - added for MAS quiz 3-13-18
							$fbOptTable=$pdfOrPrint && $fb['dispType']!='In-Line' && intval($fb['type'])>2?1:0;
							if($fbOptTable){
                        $tblCols=intval($fb['pdfOptCols']?$fb['pdfOptCols']:($pData['pdfOptCols']?$pData['pdfOptCols']:(accessData('formBuilderPdfOptCols')?accessData('formBuilderPdfOptCols'):3)));
								$itemHTML.='<table cellpadding="0" cellspacing="0" border="0" class="fbOptsTable '.$tblCols.'tblCols'.($fbVertLayout?" fbOptsTableVertLayout":"").'"><tr>';
							}else{
								$itemHTML.='<span class="fbOptsEnclose'.($fb['type']=='1 Checkbox'?'Single'.($fb['opt_2']=='questionAsLabel'?' fbOptsEncloseNoTitle':''):'').'" id="fbOptsEnclose'.$fbID.'">'; 
								if(!$fbOptsEncloseGroups){$fbOptsEncloseGroups=array();} //make sure the fbOptsEncloseGroups array exists
								if(!$fbVertLayout&&$fb['type']!='1 Checkbox'){$fbOptsEncloseGroups[]='fbOptsEnclose'.$fbID;} //add this group to the fbOptsEncloseGroups array for use below in opt resizing
							}
							
							//setup individual checkbox or radio inputs and labels
							for($i=1;$i<=intval($type[0]);$i++){
								//setup table cell if needed
								if($fbOptTable){$itemHTML.='<td valign="top" align="left"'.($i%$tblCols==0?' class="lastCol"':'').'><div>';}
								//if a select item has double pipe characters, assume the content to the left is the value and the right is for display
								$optVs=strpos($fb['opt_'.$i],'||')!==false?explode('||',$fb['opt_'.$i]):0;
								$optVal=$optVs?$optVs[0]:$i; //NOTE that we do NOT do convertToHTML() processing, so if double pipe values are in use, they must NOT contain double quotes already
								//setup option label - may be question for 1 checkbox types
								$optLabel=($fb['type']=='1 Checkbox'&&$fb['opt_2']=='questionAsLabel'?$fb['question']:($optVs?$optVs[1]:$fb['opt_'.$i]));
								if(substr($optLabel,-1,1)==':'){$optLabel=substr($optLabel,0,-1);} //remove any colon added by user to the label
								//1-4-22 HODAG - add the payment value if available and specified
								#error_log($fbID.$i.'_pmt, '.$reqVars[$fbID.$i.'_pmt']);
								if($fb['payments']&&$fb['pmtShow']/*&&$fb['opt_'.$i.'ans']*/){
                           $optLabel.=' &rsaquo; <span class="inline-pmt-amt">$'.($reqVars[$fbID.$i.'_pmt']?(!$fbPmtRound?number_format($reqVars[$fbID.$i.'_pmt'],2,'.',''):$reqVars[$fbID.$i.'_pmt']):($fb['opt_'.$i.'ans']?$fb['opt_'.$i.'ans']:'0')).'</span>';
                        }
								
								//shortcut for option selected
								$optChecked=$reqVars[$fbID]==$i||@$reqVars[$fbID.$i]==$i||($adm&&$reqVars['qzkey']&&$fb['opt_'.$i.'ans'])?1:0;
								//note that for the radio buttons, the name remains the same across all buttons, but the ID changes - ALSO display checked items IF there is data and we are printing or creating a PDF
								//$noTitle=!$fb['question']||($fb['type']=='1 Checkbox'&&$fb['opt_2']=='questionAsLabel');
								$noTitle=((!$fb['question']&&strpos($fb['type'],'Checkbox')===false)||($fb['type']=='1 Checkbox'&&$fb['opt_2']=='questionAsLabel'));
								
								$itemHTML.='<span tabindex="0" class="fbOpts'.($fPrc=='pdf'?'Pdf'.($noTitle?'NoTitle':''):(!$optLabel?' fbNoLabel':($noTitle?' fbNoTitle':''))).($fbVertLayout?' vertLayout':'').' fbOpt'.($type[1]=='Radio'?'Rd':'Ck').'Ct_'.intval($type[0]).'">'; //add opt ct for CSS use
								if($fPrc=='pdf'){ #error_log($adm.', '.$reqVars['qzkey'].', '.$pData['qHilightUserPDF'].', '.$fbAnswerValues[$fbID]); -- $adm links will always show correct/incorrect highlights if available
									$ansHighlight=((!$adm&&!$reqVars['qzkey']&&!$pData['qHilightUserPDF'])||!$fbAnswerValues[$fbID]?'':
									($fb['opt_'.$i.'ans']&&($reqVars['qzkey']||($pData['qCorrectHilightPDF']&&$fPwd&&!$rData['draft']))?' fbQuizCorrect':
									($optChecked&&!$fb['opt_'.$i.'ans']&&$pData['qFailHilightPDF']&&$fPwd&&!$rData['draft']?' fbQuizIncorrect':'')));
									$itemHTML.=' <span class="fbBorderBottom fbCheckbox'.$ansHighlight.'">&nbsp;&nbsp;'.($optChecked?'X':'&nbsp;&nbsp;').'&nbsp;&nbsp;</span>';
								}else{
									#if($reqVars[$fbID]==$i||$reqVars[$fbID.$i]==$i){error_log('correct answer: '.($reqVars[$fbID]==$i?$reqVars[$fbID]:$reqVars[$fbID.$i]));}
									$itemHTML.='<input type="'.($type[1]=='Radio'?'radio':'checkbox').'"'.($fPrc!='print'?' name="'.$fbID.($type[1]=='Radio'?'':$i).'" id="'.$fbID.$i.'"'.($fb['js']?' onchange="'.$fb['js'].'"':''):'').
									' class="fbCkBtn" value="'.$optVal.'" '.($reqVars[$fbID]==$optVal||$reqVars[$fbID.$i]==$optVal||($fb['opt_'.$i.'chk']&&!$fPwd)?' checked':'').' />'; //NOTE - checkboxes can be marked checked by default with $fb['opt_'.$i.'chk']=1
								}
								//if any checkbox or radio option is selected, make sure all the options are shown in PDF output
								if($emptyInput && (@$reqVars[$fbID]==$optVal||@$reqVars[$fbID.$i]==$optVal)){$emptyInput=0;}
								//only add labeling if designated in the admin (single checkboxes, for instance, may not have labeling) - include required asterisk at end of label if needed
								if($optLabel){
									$optReq=($fb['req']=='yes'&&$fb['type']=='1 Checkbox'&&$fb['opt_2']=='questionAsLabel'&&$reqPostTitle&&!$pData['hideReqNote']?'<span class="fbReq">*</span>':'');
									$itemHTML.=/*'&nbsp;'*/' '.($fPrc=='pdf'?'<span class="fbLabelPDF">'.$optLabel.$optReq.'</span>':'<label id="label'.$fbID.$i.'" for="'.$fbID.$i.'"'.($fb['labelStyle']?' style="'.$fb['labelStyle'].'"':'').'>'.$optLabel.$optReq.'</label>');
								}
								if($fb['payments']){$itemHTML.='<input type="hidden" name="'.$fbID.$i.'_pmt" id="'.$fbID.$i.'_pmt" value="'.$reqVars[$fbID.$i.'_pmt'].'" />';}
								$itemHTML.='</span>';
								//12/3/19 - extra HTML may be injected for each checkbox - added for MAS exam recording forms and populated by custom form processing script
								if($fb['opt_'.$i.'html']){$itemHTML.=$fb['opt_'.$i.'html'];}
								
								//close table cell if needed.  Also close/open table rows as needed
								if($fbOptTable){
									$itemHTML.='</div></td>';
									if($fbVertLayout || $i%$tblCols==0){
										$itemHTML.='</tr>';
										if(intval($type[0])>$i){$itemHTML.='<tr>';}
									}
								}
							}
							//close table if needed - adding cells as needed to ensure 3 cells per row
							if($fbOptTable){
								$fbOptInc=intval($type[0]);
								while($fbOptInc%$tblCols!=0){$itemHTML.='<td></td>';$fbOptInc++;}
								$itemHTML.='</tr></table> ';
							}else{
								$itemHTML.='</span>'; # no following space - better css placement control
							}
							//add validation code if required (RADIO, LIST, OR SINGLE CHECKBOX ONLY)
							if($fb['req']=='yes'){
								if($fb['type']=='1 Checkbox'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'1","checked","You are required to check this box",'.$fb['repGroup'].');';}
								if($type[1]=='Radio'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","radioGroup","Please complete all required questions",'.$fb['repGroup'].');';}
							}
						}elseif($type[count($type)-1]=='Selector'){
							//this is some sort of selector input, so setup accordingly here 
							if($pdfOrPrint){ //insert blank line for print and pdf output
								#$itemHTML.='<img src="'.$siteRoot.'/_images/spacer.gif" class="fbInput fbShortLine fbBorderBottom" />';
								$itemHTML.='<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';
							}else{;
								//otherwise, setup selection input 
								switch($fb['type']){
									case 'Time Selector': 
										$itemHTML.='<span style="white-space:nowrap;">';
										$hourInc=strpos($fb['opt_1'],'hour')!==false?intval(str_replace('hour_','',$fb['opt_1'])):12;
										$minInc=strpos($fb['opt_3'],'min')!==false?intval(str_replace('min_','',$fb['opt_3'])):5;
                              $nowDef=$fb['opt_5']?1:0; #error_log('nowDef: '.$nowDef); THIS NEEDS TO BE WORKED OUT so its compatible with the minInc and hourInc options below
										if($fb['opt_2']=='singleList'){
											$itemHTML.=selectLists($fbID,'hour_min_num',$reqVars[$fbID],$fb['js'],1,$fb['style'],$fb['class'],'0',array('hour'=>$hourInc,'min'=>$minInc,'includeZero'=>1),'label'.$fbID);
											//add validation if needed
											if($fb['req']=='yes'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","req","Please select a time value",'.$fb['repGroup'].');';}
										}else{
											#selectLists($selectName,$type,$liveVal="",$onChange="",$urlEncode=1,$style="",$class="",$selectDef="",$args=array()){
											$itemHTML.=selectLists($fbID,'hour',$reqVars[$fbID],$fb['js'],1,$fb['style'],$fb['class'],'Hour',array('inc'=>$hourInc),'label'.$fbID).'&nbsp;:&nbsp;'.
											selectLists($fbID."2",'min',$reqVars[$fbID."2"],$fb['js'],1,$fb['style'],$fb['class'],'Min',array('inc'=>$minInc),'label'.$fbID);
											if($fb['req']=='yes'){ //validate hour and min select
												$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","req","Please select an hour value",'.$fb['repGroup'].');';
												$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID."2".'","req","Please select a minute value",'.$fb['repGroup'].');';
											}
											if($hourInc!='hour_24'){
												$itemHTML.='&nbsp;'.selectLists($fbID."3",'ampm',($reqVars[$fbID."3"]?$reqVars[$fbID."3"]:($fb['opt_4']=='pmDef'?'pm':'')),$fb['js'],0,$fb['style'],$fb['class'],'',array(),'label'.$fbID);
												//add am/pm validation if needed
												if($fb['req']=='yes'){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID."3".'","req","Please select AM or PM",'.$fb['repGroup'].');';}
											}
										}
										$itemHTML.='</span>'; 
									break;
									case 'Date Selector':
										$dspDate=$reqVars[$fbID]?$reqVars[$fbID]:(!empty($fb['preset'])?$fb['preset']:($fb['opt_2']=='cur_date_def'?date("m/d/Y",$curTime):'')); #error_log('dspDate: '.$dspDate.', preset: '.$fb['preset']);errorLogArray($fb);
										#$itemHTML.='<input type="text" name="'.$fbID.'" id="'.$fbID.'" value="" />'; #NOTE - the date input cannot be hidden if it needs to be validated 
										$itemHTML.='<input type="text" readonly="1" 
										class="fbDateInput" style="padding:0px;margin:0px;width:1px;height:1px;opacity:0;" name="'.$fbID.'" id="'.$fbID.'" value="'.$dspDate.'" /><span 
										class="fbDateDisplay" style="color:#0b4806;display:inline-block;margin-top:4px;" id="dateDisp_'.$fbID.'">'.$dspDate.'</span>';
										if(empty($fb['noEdit'])){ //added 3-18-25 SMEI
                                 $itemHTML.='<script type="text/javascript">
                                 $(function(){
                                    $("#'.$fbID.'").datepicker({
                                       showOn: "button",
                                       buttonImage: "/_images/shared/calendar-80.png",
                                       buttonImageOnly: true,
                                       onSelect: function(dateText,inst){$("#dateDisp_'.$fbID.'").html(dateText);'.$fb['js'].'},
                                       //buttonText: "Select Date",
                                       showAnim: "fadeIn",
                                       autoSize: true,
                                       changeYear: true,
                                       yearRange: "-90:+10"';
                                       //add a future date cutoff if specified
                                       if($fb['opt_1']){
                                          $itemHTML.=', maxDate: "';
                                          if(intval($fb['opt_1'])>0){$itemHTML.='+'.intval($fb['opt_1']).'d';}
                                          elseif(intval($fb['opt_1'])<0){$itemHTML.='-'.intval($fb['opt_1']).'d';}
                                          else{
                                             switch($fb['opt_1']){
                                                case 'no_future_dates':
                                                case 'none': $itemHTML.='0'; break;
                                                case '2 Weeks': $itemHTML.='+2w'; break;
                                                case '1 Week': $itemHTML.='+1w'; break;
                                                case '2 Months': $itemHTML.='+2m'; break;
                                                case '1 Month': $itemHTML.='+1m'; break;
                                                case '2 Years': $itemHTML.='+2y'; break;
                                                case '1 Year': $itemHTML.='+1y'; break;
                                             }
                                          }
                                          $itemHTML.='"';
                                       }
                                       //add a past date cutoff if specified
                                       if($fb['opt_2']){
                                          $itemHTML.=', minDate: "';
                                          if(intval($fb['opt_2'])>0){$itemHTML.='-'.intval($fb['opt_2']).'d';}
                                          elseif(intval($fb['opt_2'])<0){$itemHTML.='+'.intval($fb['opt_2']).'d';}
                                          else{
                                             switch($fb['opt_2']){
                                                case 'none': $itemHTML.='0'; break;
                                                case '2 Weeks': $itemHTML.='-2w'; break;
                                                case '1 Week': $itemHTML.='-1w'; break;
                                                case '2 Months': $itemHTML.='-2m'; break;
                                                case '1 Month': $itemHTML.='-1m'; break;
                                                case '2 Years': $itemHTML.='-2y'; break;
                                                case '1 Year': $itemHTML.='-1y'; break;
                                             }
                                          }
                                          $itemHTML.='"';
                                       }
                                       $itemHTML.='		
                                    });
                                    $(".ui-datepicker").addClass("notranslate"); //prevent Chrome translator from messing up the calendar widget - added for MAS 1/3/19
                                 });
                                 </script>';
                              } //close noEdit check
										$fb['reqAlert']="Please select a date";
									break;
									case 'US State Selector': 
                              $selName=$fb['useCodes']?'states':'stateNames'; //5-19-25 NFI - add useCodes toggle to use either state/country names or codes
                              $itemHTML.=selectLists($fbID,$selName,($reqVars[$fbID]?$reqVars[$fbID]:($fPwd&&!$pData['presetForce']?'':($fb['preset']??''))),$fb['js'],0,$fb['style'],$fb['class'],'',array(),'label'.$fbID); 
                              $fb['reqAlert']="Please select a state"; 
                           break;
									case 'State/Prov Selector': 
                              $selName=$fb['useCodes']?'statesprovincesInt':'stateProvinceIntNames';
                              $itemHTML.=selectLists($fbID,$selName,($reqVars[$fbID]?$reqVars[$fbID]:($fPwd&&!$pData['presetForce']?'':($fb['preset']??''))),$fb['js'],0,$fb['style'],$fb['class'],'',array(),'label'.$fbID); 
                              $fb['reqAlert']="Please select a state or province"; 
                              break;
									case 'Country Selector': 
                              $selName=$fb['useCodes']?'countryCodes':'countries';
                              $itemHTML.=selectLists($fbID,$selName,($reqVars[$fbID]?$reqVars[$fbID]:($fPwd&&!$pData['presetForce']?'':($fb['preset']??''))),$fb['js'],0,$fb['style'],$fb['class'],'',array(),'label'.$fbID); 
                              $fb['reqAlert']="Please select a country"; 
                           break;
								}
								//add validation code if required - time validations will be added above since they can vary depending on time select setup
								if($fb['req']=='yes' && strpos(strtolower($fb['type']),'time')===false){
									$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.$fbID.'","req","'.($fb['reqAlert']?$fb['reqAlert']:'Please complete all required information').'",'.$fb['repGroup'].');';
								}
							}
						}elseif($type[1]=='Upload'){ ## possible upload types -> 'File Upload','Image Upload','Media Upload','Multiple Upload'
							if($pdfOrPrint){ //insert blank line for print and pdf output
								#$itemHTML.='<img src="'.$siteRoot.'/_images/spacer.gif" class="fbInput fbShortLine fbBorderBottom" />';
								$itemHTML.='<span class="fbInput fbShortLine fbBorderBottom fbLineOutput">&nbsp;</span>';
							}else{
                        $fbMulti=$type[0]=='Multiple'||$type[0]=='Drag-Drop'?1:0;
                        $fbDragDrop=$type[0]=='Drag-Drop' && !$fbDragDropUsed?1:0;
                        if($fbDragDrop){$fbDragDropUsed=1;} //currently drag and drop inputs can only be used ONCE per form - this could be updated
                        if($reqVars[$fbID]){$flCt=0; //SHOW previously uploaded files
                           #$itemHTML.='<span class="fbUploadsClickToView">[click to '.(strpos($reqVars[$fbID],'.enc')!==false?'download':'view').']</span> <br class="fbUploadsBR '.$fbID.'_uploaded" />';
                           #$itemHTML.='<br class="fbUploadsBR '.$fbID.'_uploaded" />';
                           $fbTileDisp=accessData('formBuilderUploadsAsTiles')&&$fb['opt_2']?1:0;
                           $itemHTML.=$fbTileDisp?'<div class="fbFileUploadTiles flex-container flex-wrap '.$fbID.'_uploaded">':'<br class="fbUploadsBR '.$fbID.'_uploaded" />';
                           $fbUploads=explode(',',$reqVars[$fbID]); 
                           $imgSize=accessData('formBuilderUploadsTileSize')?accessData('formBuilderUploadsTileSize'):100; 
                           $dSize=accessData('formBuilderUploadsTileSize')?accessData('formBuilderUploadsTileSize')-6:94; $galRecCt=0; $galImgCt=0; //values here setup for NFI portal viewing width
                           foreach($fbUploads as $fbUpload){$flCt++;#error_log(substr($fbUpload,strlen($fbUpload)-4));
                              $isEncrypted=substr($fbUpload,strlen($fbUpload)-4)=='.enc'?1:0; 
                              $fbBasename=basename($isEncrypted?substr($fbUpload,0,strlen($fbUpload)-4):$fbUpload);
                              $fbFileExt=strtolower(removeExt($fbBasename,0,1));
                              $isImg=strpos($_SESSION['mediaDef']['imageFormats'],$fbFileExt)!==false?1:0;
                              if($fbTileDisp){ //10-20-22 adapted from NFI em-archive.php thumb grid layout - used above for PDF output as well
                                 if($isImg){$imgType='image';}
                                 elseif(strpos($_SESSION['mediaDef']['fileFormats'],$fbFileExt)!==false){$imgType='file';}
                                 elseif(strpos($_SESSION['mediaDef']['mediaFormats'],$fbFileExt)!==false){$imgType='media';}
                                 //create thumbnail
                                 $imgData=imageOutput(array('mediaImg'=>1,'src'=>$fbUpload,'output'=>'array','outputFolder'=>(accessData('formBuilderUploadsThumbDir')?accessData('formBuilderUploadsThumbDir'):'form_thumb'),
                                 'maxW'=>$imgSize,'maxH'=>$imgSize,'format'=>'jpg','noSearch'=>1,'decrypt'=>$isEncrypted));
                                //setup output link - images will be generated only upon request
                                 if($imgType!='image'){
                                    $imgLink=imageOutput(array('src'=>$fbUpload,'output'=>'returnRelURL'));
                                 }else{
                                    #$imgLink="/_libs/image_output.php?output=direct&outputFolder=page_large&maxW=900&maxH=700&quality=80&format=jpg&src=".$fbUpload;
                                    #$imgLink="javascript:generateOverlayImg('".$fbUpload."',".$_SESSION['mediaDef']['screen']['maxW'].",".$_SESSION['mediaDef']['screen']['maxH'].",'page_overlay',80,0,0,1);";
                                    //WE NOW KNOW THAT THE SOURCE IMAGES WILL NEVER BE LARGER THAN THE MEDIADEF OUTPUT SIZE, SO JUST SHOW THE SOURCE IMAGE DIRECTLY
                                    $imgLink=$fbUpload;
                                 }
                                 //setup display HTML
                                 $imgDispRect=resizeRect($imgData[1],$imgData[2],$dSize,$dSize); //11-11-22 - display sizing may be different from actual image sizing
                                 $imgDispWidth=strpos($imgData[3],'_file_icons')!==false?37:$imgDispRect[0]; 
                                 $imgDispHeight=strpos($imgData[3],'_file_icons')!==false?37:$imgDispRect[1];
                                 $hrefLink=$imgType=='image'?"javascript:showPopDiv('fl','".$fbUpload."','image_overlay','','',1,'','',1,'','auto',1);":$imgLink; 
                                 $itemHTML.='<div class="fbFileUploadTile" id="'.$fbID.'_'.$flCt.'">'.($pData['noFileDelete']||$fb['noFileDelete']?'':
                                 '<div class="fbFileUploadDelete"><img src="/_images/shared/icon_delete.svg" onclick="fbFileUploadOpts(\'remove\',\''.$fbID.'|'.$flCt.'\');" /></div>').
                                 '<a href="'.$hrefLink.'" style="height:'.$dSize.'px;width:'.$dSize.'px;" class="handCursor">'.
                                 '<img src="'.$imgData[3].'" width="'.$imgDispWidth.'" height="'.$imgDispHeight.'" 
                                 style="'.'margin-top:'.($imgType!='image'?'10px;':round(($dSize-$imgDispHeight)/2)).'px;'.'margin-left:'.round(($dSize-$imgDispWidth)/2).'px;" />';
                                 //add file title if not an image
                                 if($imgType!='image'){$itemHTML.='<span class="fbFileUploadTitle">'.$fbBasename.'</span>';}
                                 $itemHTML.='</a>';
                                 //add buttons div
                                 $itemHTML.='<div class="fbFileUploadBtns">';
                                    $itemHTML.='<a href="'.($imgType=='file'?$fbUpload:$hrefLink).'"'.($imgType=='file'?' target="_blank"':'').'>'.
                                    ($imgType=='image'?'VIEW':($imgType=='file'?'OPEN':'PLAY')).'</a>  &nbsp;/&nbsp; <a href="/_libs/file_download.php?fcdwn=1&src='.$fbUpload.'">SAVE</a>';
                                 $itemHTML.='</div>';
                                 $itemHTML.='</div>';
                                 if($imgType=='image'){$galImgCt++;}
                                 $galRecCt++;
                              }else{
                                 $itemHTML.='<a class="fbFileUploadedNote '.$fbID.'_uploaded fbFileUploaded'.($isImg?'Image':'File').'" '.
                                 ($isImg&&!$isEncrypted?'href="javascript:void(0);" onclick="'."showPopDiv('fl','".$fbUpload."','image_overlay','','',1,'','',1,'','auto',1);".'"':
                                 'href="/_libs/file_download.php?src='.urlencode($fbUpload).'" '.(!$isEncrypted?'target="_blank"':'')).'>'.$fbBasename.'</a>';
                              }
                           }
                           if($fbTileDisp){$itemHTML.='</div>';}
                           #$itemHTML.='<input type="hidden" name="'.$fbID.'_upload__saved" id="'.$fbID.'_upload__saved" value="'.$reqVars[$fbID].'" />';
                           $itemHTML.='<input type="hidden" name="'.$fbID.'" id="'.$fbID.'" value="'.$reqVars[$fbID].'" />';
                           $itemHTML.='<input type="hidden" name="'.$fbID.'_rmv_saved" id="'.$fbID.'_rmv_saved" value="" />';
                           $itemHTML.='<input type="hidden" name="'.$fbID.'_rmv_files" id="'.$fbID.'_rmv_files" value="" />';
                           if(!$fbDragDrop){ //the add/replace options ONLY apply to the non drag & drop upload setup
                              $itemHTML.='<span style="white-space:nowrap;">'.($fb['replaceFileBtnHide']?'':'<a class="fbFileUploadedReplace fbFileUploadedReplaceBtn '.$fbID.'_add_replace" id="'.$fbID.'_upload_replace" href="javascript:void(0);" onclick="fbFileUploadOpts(\'replace\',\''.$fbID.'\');">'.
                              ($fb['replaceFileBtnTitle']?$fb['replaceFileBtnTitle']:'Replace').'</a>').
                              (!$fbMulti||$fb['addFileBtnHide']?'':'<a class="fbFileUploadedReplace fbFileUploadedAddBtn '.$fbID.'_add_replace" id="'.$fbID.'_upload_add" href="javascript:void(0);" onclick="fbFileUploadOpts(\'add\',\''.$fbID.'\');">'.
                              ($fb['addFileBtnTitle']?$fb['addFileBtnTitle']:'Add').'</a>').'</span>';
                           }
                        } //close previously uploaded file preview tiles
                        $fmBtn=accessData('formBuilderUploadAsBtn')&&$fb['opt_1']?accessData('formBuilderUploadAsBtn'):0; //custom upload button styling if requested
                        if(!$fbDragDrop){
                           //10-19-22 NFI - add a button styled enclosure to file upload IF specified in setup.php AND assigned in _form_setup for this input, modeled after NFI employee portal reference materials section - formBuilderUploadAsBtn may contain a cssBtn class
                           //11-8-22 NFI - add ability to HIDE multi-file upload ADD / REPLACE buttons AND force the custom upload-as-button to always be visible (fbUploadBtnAlwaysVisible)
                           if($fmBtn){$fb['js']="fbFileUploadNewCt('".$fbID."');".$fb['js'];}
                           $itemHTML.=($fmBtn?'<div id="'.$fbID.'_fbFileUploadBtnEnclose"  class="fbFileUploadBtnEnclose"'.($reqVars[$fbID]&&!$fb['fbUploadBtnAlwaysVisible']?'style="display:none;"':'').'><div><div class="fbFileUploadBtn'.(strval($fmBtn)?' '.$fmBtn:'').'"><span>'.$fbQuestion.'</span>':'').
                           '<input aria-labelledby="label'.$fbID.'" type="file"'.($fbMulti?' multiple="multiple"':'').' name="'.$fbID.'_upload__new'.($fbMulti?'[]':'').'" id="'.$fbID.'_upload__new" '.($fb['js']?'onchange="'.$fb['js'].'" ':'').
                           ($reqVars[$fbID]&&!$fmBtn?'style="display:none;" class="fbFileUploadMore"':'').' />'.($fmBtn?'</div></div><div><span class="fbFileUploadCt '.$fbID.'_fbNewFileCt"></span></div></div>':'');
                        }else{ //8-30-23 adding drag & drop inputs
                           ob_start(); ?>
                           <div id="fbu_enclose">
                              <!--<form action="#" enctype="multipart/form-data">-->
                                 <div id="fbu_results">
                                       <div id="fbu_uploadFiles">
                                          <div id="fbu_resultsTitle">Selected Files<a id="fbu_uploadCancel" href="javascript:void(0);"><span>&times;</span><span>Cancel</span></a></div>
                                          <div <?php if(accessData('formBuilderUploadPreviewThumbs')){?>id="fbu_uploadFileGrid" class="flex-container"<?php }else{ ?>id="fbu_uploadFileList"<?php } ?>></div>
                                       </div>
                                 </div>
                                 <div id="fbu_inputs_container">
                                    <div id="fbu_inputs">
                                          <!-- The fbu_select div is used to style the file input field as button -->
                                          <div id="fbu_select"<?php if($fmBtn){print ' class="'.$fmBtn.'"';} ?>>
                                             <!-- The file input field used as target for the file upload widget -->
                                          <div><div><?php print !empty($fb['uploadBtnTitle'])?$fb['uploadBtnTitle']:($reqVars[$fbID]?'Add':'Select').'&nbsp;Photos/Files'; //TLC cottage reservation added uploadBtnTitle 1-21-26 ?></div></div>
                                          <input id="fbu_files" type="file" name="files[]" multiple>
                                          </div>
                                          <div id="fbu_dropzone">Or Drop<br />Files Here</div>
                                    </div>
                                 </div>
                                 <input type="button" id="fbu_uploadTrigger" value="upload" style="position:absolute;right:10000px;" />
                                 <input type="hidden" name="fbuID" id="fbuID" value="<?php print createID(10); ?>" />
                                 <input type="hidden" name="fbuType" id="fbuType" value="formbuilder" />
                                 <input type="hidden" name="fbuDir" id="fbuDir" value="<?php print $pData['customUploadDir']?$pData['customUploadDir']:'_fm_'.($pData['lookupURL']?str_replace('-','_',$pData['lookupURL']):$pData['id']); ?>" />
                                 <input type="hidden" name="fbuTbl" id="fbuTbl" value="" />
                                 <input type="hidden" name="fbuCol" id="fbuCol" value="" />
                                 <input type="hidden" name="fbuFormats" id="fbuFormats" value="<?php print $_SESSION['mediaDef']['formUploadFormats']?$_SESSION['mediaDef']['formUploadFormats']:$_SESSION['mediaDef']['allFormats']; ?>" />
                                 <input type="hidden" name="fbuEncrypt" id="fbuEncrypt" value="<?php print $pData['encryptAll']&&!$pData['noFileEncrypt']&&!$fb['noEncrypt']&&accessData('fileEncstr')?1:0; ?>" />
                                 <input type="hidden" name="fbuPostProcess" id="fbuPostProcess" value="" />
                                 <input type="hidden" name="fbuOverwriteOK" id="fbuOverwriteOK" value="0" />
                                 <input type="hidden" name="fbuPreviewThumbs" id="fbuPreviewThumbs" value="<?php print accessData('formBuilderUploadPreviewThumbs')?1:0; ?>" />
                              <!--</form>-->
                              <input type="hidden" name="fbuMultiFileUploads" id="fbuMultiFileUploads" value="" /><!--new multi-uploaded file names will be kept here for DB update processing-->
                              <input type="hidden" name="fbuMultiFileUploadsID" id="fbuMultiFileUploadsID" value="<?php print $fbID; ?>" />
                              <input type="hidden" name="fbuMultiFileUploadComplete" id="fbuMultiFileUploadComplete" value="0" />
                           </div>
                           <script type="text/javascript">
                              $(document).ready(function(){
                                 initMultiFileUpload('fbu'); //create initial multifile uploader instance
                              });
                           </script>

                           <?php $itemHTML.=ob_get_clean();
                        }
                        if($fb['req']=='yes' && !$reqVars[$fbID]){$validations.="\n".'fbValidateConfig.fbValidateAdd('.$formDispPageCt.',"'.($fbDragDrop?'fbuMultiFileUploads':$fbID.'_upload__new').'","req","Please upload the required files",'.$fb['repGroup'].');';}
							}
						}elseif($fb['type']=='Finger Signature'||$fb['type']=='Finger Sketch'){ ## https://github.com/brinley/jSignature/ ##
                     $jSketch=$fb['type']=='Finger Sketch'?1:0;
							//add finger signature input and validation code if required - insert blank box or line for print and pdf output
							if($pdfOrPrint){
                        #$itemHTML.='<img src="'.$siteRoot.'/_images/spacer.gif" class="fbPrintImg fbTextarea fbSmallText fbBorderAll" />';
                        $itemHTML.=$jSketch?'<div class="fbPrintImg fbTextarea fbMediumText fbBorderAll"></div>':'<span class="fbInput fbMediumLine fbBorderBottom fbLineOutput">&nbsp;</span>';
                     }else{
								$fSignID='fSign'.$fbID;
                        $fSignTitle=($jSketch?'Sketch':'Signature');
                        $fResetStyles=""; $fSignStyles="";
                        if($jSketch){
                           $fResetStyles=$fSignStyles='max-width:'.intval($fb['opt_1']).'%;';
                           $fSignStyles.='aspect-ratio:'.intval($fb['opt_1']).'/'.intval($fb['opt_2']).';';
                           if($fb['opt_3']){$fSignStyles.='background-image:url('.$fb['opt_3'].');background-position:center;background-size:100% 100%;';}
                           #if($reqVars[$fSignID.'Size']){
                           #   $fSz=explode('|',$reqVars[$fSignID.'Size']);
                           #   $fSignStyles.='width:'.$fSz[0].'px;';//position:fixed;';#height:'.$fSz[1].'px;'; #error_log('fSignStyles: '.$fSignStyles); //HEIGHT is always controlled by aspect ratio
                           #   $itemHTML.='<div class="fbFingerSignature" name="'.$fSignID.'SketchTmp" id="'.$fSignID.'SketchTmp" style="'.$fSignStyles.'width:'.$fSz[0].'px;position:fixed;z-index:100;"></div>';
                           #}
                        }
								$itemHTML.='<br class="fbTitleBR" />
								<div class="fbFingerSignatureEnclose" id="'.$fSignID.'Enclose">
                           <input type="hidden" id="'.$fbID.'" name="'.$fbID.'" value="'.$reqVars[$fbID].'" />
                           <input type="hidden" id="'.$fSignID.'Type" name="'.$fSignID.'Type" value="'.$fSignTitle.'" />
                           <input type="hidden" id="'.$fSignID.'Bkgd" name="'.$fSignID.'Bkgd" value="'.($jSketch?$fb['opt_3']:'').'" />
                           <input type="hidden" id="'.$fSignID.'Size" name="'.$fSignID.'Size" value="" />
                           <input type="hidden" id="'.$fSignID.'SzSv" name="'.$fSignID.'SzSv" value="'.($reqVars[$fSignID.'Size']??"").'" />
									<div class="fbFingerSignature" name="'.$fSignID.'" id="'.$fSignID.'"'.($fSignStyles?' style="'.$fSignStyles.'"':'').'></div>
									<div class="fbFingerSignatureReset"'.($fResetStyles?' style="'.$fResetStyles.'"':'').'>
                              <a href="javascript:void(0);" onclick="jSignProcess(\'reset\',\''.$fSignID.'\');">[ Reset '.$fSignTitle.' ]</a>'.
									   #'<a href="javascript:void(0);" onclick="jSignProcess(\'save\',\''.$fSignID.'\')">save</a><a href="javascript:void(0);" onclick="jSignProcess(\'load\',\''.$fSignID.'\');">load saved</a>'.
									'</div>
								</div>';
								//add values to jSignInitArgs array for use in initializing below
								if(!$jSignInitArgs){$jSignInitArgs=array();} 
								$jSignInitArgs[]=array($fbID,$reqVars[$fbID],$fb['req']=='yes'?1:0);
							}
						}
						//add answer suffix if available
						if($fb['suffix']){$itemHTML.='<span class="fbSuffix">'.$fb['suffix'].'</span>';}
						//12/5/19 - extra suffix HTML may be injected 
						if($fb['suffixHTML']){$itemHTML.=$fb['suffixHTML'];} 
					}
				}

            //5-9-25 SMEI - if this is a quiz and we're keeping track of wrong answers, add answer history input for this element if its a checkbox, radio or list type
            if(!empty($pData['quiz']) && !empty($pData['qTrackIncorrect']) && ($type[1]=='List'||strpos($type[1],'Checkbox')===0||$type[1]=='Radio')){
               $itemHTML.='<input type="hidden" class="ansTrack" id="'.$fbID.'_atk" name="'.$fbID.'_atk" value="'.($reqVars[$fbID.'_atk']??"").'" />';
            }

				//add closing fbItemContainer span tag to any input Q/A item
				/*if(!$dispOnly){*/$itemHTML.='</span>';//} 
				
				//if this is a non-inline element, save its conditional display and replication group data for possible use when closing the current display div IF it is followed by in-line elements
				if($fb['dispType']!='In-Line' && (!$pdfOrPrint || $fb['dispType']!='PDF In-Line')){$fbCurBlockData=array_merge(array('fbID'=>$fbID),$fb);}
				
				//if user submission PDF output should exclude empty inputs and this is an empty input, do not add its HTML to the pData HTML
				if(!$fPwd || $fPrc!='pdf' || !$pData['noEmptyOutput'] || !$emptyInput){$pDataHTML.=$itemHTML;} 

				$nxInpt=$fInputs[$fInputsKeys[$inputCt]]; //shortcut variable for the next item

				//2-10-22 - for PDF output, make SURE no in-line display goes further than 100% of the page width 
				//inline inputs will NOT WRAP WELL IN DOMPDF because it doesn't recognize the css selectors used for clean inline wrapping, so force new sections when needed
				if($pdfOrPrint && $nxInpt && ($nxInpt['dispType']=='In-Line'||$nxInpt['dispType']=='PDF In-Line')){ 
               $tmpBlockTypes=$fbCurBlockTypes; $tmpBlockTypes[]=str_replace(" ","",str_replace("/","",$nxInpt['type']));
					$bVals=array_count_values($tmpBlockTypes);#errorLogArray($bVals);
					//4-26-22 - set state/province/country selector wrap length based on the types of inputs around it - default to medium.  The assumption being if short fields are inline with these selectors, the selectors are probably set to match widths in form.css
					$variableLenSelectors=$bVals['USStateSelector']+$bVals['StateProvSelector']+$bVals['CountrySelector'];
					$bVals['ShortLine']+=($bVals['DateSelector']+$bVals['TimeSelector']);
					$bVals['MediumLine']=count($tmpBlockTypes)-($bVals['TinyLine']+$bVals['ShortLine']+$bVals['LongLine']+$variableLenSelectors);
					$bVals[($bVals['ShortLine']>0?'ShortLine':'MediumLine')]+=$variableSelectors;
					$curLen=($bVals['TinyLine']*16)+($bVals['ShortLine']*33)+($bVals['MediumLine']*50)+($bVals['LongLine']*66); #error_log($curLen);
					if($curLen>100){$forceNewLine=1;/*error_log('force new line: '.$fb['question'].', '.$nxInpt['question'].', '.$curLen);*/}
				}
				
				//if this is the last entry, OR the next form entry is NOT in-line then enclose the current row data in a div and add to the formHTML variable
				//error_log($fInputs[($inputCt+1).'_']['question'].": ".$fInputs[($inputCt+1).'_']['dispType']);
				if($pDataHTML && (!$nxInpt || $forceNewLine || ($nxInpt['dispType']!='In-Line' && (!$pdfOrPrint || $nxInpt['dispType']!='PDF In-Line')))){ #error_log('close inline section after '.$fb['question']);

					//setup additional repGroup and conditional data
					$repGpID=strpos($fbCurBlockData['fbID'],'r')!==false?explode('_',$fbCurBlockData['fbID']):"";
					if($repGpID){#error_log('fbID: '.$fbCurBlockData['fbID']);
						$repGpID=$repGpID[2].'_'.$repGpID[3];
						unset($fbCurBlockData['repGroup']);  //dont allow replicated inputs to have repGroup or dispCond values ?
						#unset($fbCurBlockData['dispCond']); /*error_log('replicated input at bottom: '.$fbCurBlockData['fbID']);*/
					}
					
					//get display conditional and replication group data from the last block item data array (in case we've just had an in-line item)
					$fbDispRepGroup=$fbCurBlockData['repGroup'];
               $fbDispRepGroupHide=$fbCurBlockData['repHide'];
					$fbDispCondVal=$fbCurBlockData['dispCond']; $fbDispCondVals=array();
					//if a display condition value is found, prep it for use below (change data dividers and get rid of question order data used for editor display)
					if($fbDispCondVal){ //dispCond value => rID || optNumToTriggerConditionalDisplay || ConditionalTriggerItemDispOrder
                  #########################################################
                  ### 6-13-23 NFI - attempting to create conditional display for multiple selections ###
                  //also need to update fbCheckItemVisible() and JS execution
                  $fbDispCondValOpts=explode("~",$fbDispCondVal); 
                  foreach($fbDispCondValOpts as $fbDispCondOpt){
                     $fbDispCondValBits=explode("||",$fbDispCondOpt);
                     $fbDispCondVals[]='fbCond__'.$fbDispCondValBits[0].'__'.$fbDispCondValBits[1];
                  }
                  #########################################################
                  #$fbDispCondVal=explode("||",$fbDispCondVal);
                  #$fbDispCondVal=$fbDispCondVal[0].'__'.$fbDispCondVal[1];
					}
               
					if(strpos($pDataHTML,'fbInLine')!==false){$pDataHTML=str_replace('class="fbItemContainer','class="fbItemContainer fbItemContainerInline',$pDataHTML);}
               #error_log('type: '.$fb['type']);
					//setup row container - create an ID for this row based on the most recent input for the row (which may contain more than one input if inline inputs are in use)
					$formHTML.="\n".'<div id="fbRowContainer_'.$fb['rID'].'" class="fbDiv'./*($pDataCt==3?' fbDivAlert':'').*/' fbRow'.($pDataCt%2==0?'Even':'Odd').
					//if there are more than 3000 characters in the current item, or it includes <br /> tags, it may be longer than a single page, so don't attempt to avoid a page break
					(strlen($pDataHTML)>3000||strpos($pDataHTML,'<br')!==false?' fbDivBreak':'').
					//additional class setup
               (empty($fb['type'])?' fbEmptyLine':'').
					(strpos($pDataHTML,'fbInLine')!==false?' fbDivHasInLine':'').
					($repGpID?' fbRep fbRep_'.$repGpID:''). //these classes are for PREVIOUSLY added replicated sections
					($fbDispRepGroup?' fbRepGroup fbGroup__'.$fbDispRepGroup:''). //these classes are for inputs used to create NEW replicated sections
               ($fbDispRepGroupHide && !$repGpID?' fbRepInputHide':''). //7-15-24 NFI - if a replicate group item should initially ONLY show the replicate button, hide the input -> .fbRepInputHide class must be setup as display:none
					#($fbDispCondVal?' fbConditional fbCond__'.$fbDispCondVal:'').
					($fbDispCondVal?' fbConditional '.implode(' ',$fbDispCondVals):'').
               ($fb['containerClass']?' '.$fb['containerClass'].' ':'').
					(count($fbCurBlockTypes)==1?' fbDiv'.$fbCurBlockTypes[0]:''). //if there is only one input item in this row, add its type to the row container
               (count($fbCurBlockTypes)==1 && $type[1]=='Upload' && $fbTileDisp?' fbDivUploadThumbs':''). //7-17-23 MAS - add an additional identifier if this block contains file thubmnails display
					'" style="'.($fb['containerStyle']?$fb['containerStyle']:'').
					//additional style setup - 12-16-22 added showRowContainer to force row display even if supposed to be hidden by conditional - NFI old form compatibility
					($fb['hideRowContainer'] || ($fbDispCondVal && !in_array($fbCurBlockData['fbID'],$fbRepCondItems['condVisible']) && !$fb['showRowContainer'])?'display:none!important;':'').'">'.$pDataHTML.'</div>'; //the !important is needed here to override pdf output display styles
					//now check to see if this also includes a replication group - add a placeholder if it does - divs and buttons will be added below
					if($fbDispRepGroup && $fbID=='_'.$fbRepCondItems['repGroups'][$fbDispRepGroup.'_']['fbIDs'][count($fbRepCondItems['repGroups'][$fbDispRepGroup.'_']['fbIDs'])-1]){ #error_log('rep group');
						#errorLogArray($fbCurBlockData);
						$formHTML.='<!--REP'.$fbDispRepGroup.'-->';
						if($fbDispCondVal && $fbRepCondItems['repGroups'][$fbDispRepGroup.'_']['dispCond'] && count($fbRepCondItems['repGroups'][$fbDispRepGroup.'_']['fbIDs']) == count($fbRepCondItems['repGroups'][$fbDispRepGroup.'_']['dispCond'])){
							#$formHTML.='<!--REPCOND'.(!in_array($fbCurBlockData['fbID'],$fbRepCondItems['condVisible'])?'HIDE':'').$fbDispCondVal.'-->'; //also add an indicator for processing below if ALL of the inputs in this replicate group are conditional
							$formHTML.='<!--REPCOND'.(!in_array($fbCurBlockData['fbID'],$fbRepCondItems['condVisible'])?'HIDE':'').implode(' ',$fbDispCondVals).'-->'; //also add an indicator for processing below if ALL of the inputs in this replicate group are conditional
						}
					}

					//add any possible HTML that is meant to appear after any setup for the current item is complete - setup for last replication group items
					if($fbCurBlockCloseHTML){$formHTML.=$fbCurBlockCloseHTML;}
						
					//reset pDataHTML and fbCurBlockData and increment the row count
					$pDataHTML=""; $pDataCt++; $fbCurBlockData=array(); $fbCurBlockCloseHTML=""; $fbCurBlockTypes=array();
				}
			}
			
			//now insert the replication addition div and button into the appropriate place in the formHTML - may be right after original inputs, or after already added replicated inputs
			if(!$pdfOrPrint){
				foreach($fbRepCondItems['repGroups'] as $rpGpID => $rpGps){
					$rpGpID=substr($rpGpID,0,-1);
					$formHTML=explode('<!--REP'.$rpGpID.'-->',$formHTML);
					if(count($formHTML)>1){ //error_log('setup repGroup container for '.$rpGpID);
						$repGroupTitle=$pData['repGroupBtnTitle']?explode(',',$pData['repGroupBtnTitle']):array();//multiple repGroupTitles could be indicated in the admin by separating them with pipe characters in the button input field
						$repGroupTitle=$repGroupTitle[$rpGpID-1]?trim($repGroupTitle[$rpGpID-1]):'Add +';
						//check to see if this replication button is part of a conditional group
						$condClass=""; $condStyle="";
						if(strpos($formHTML[count($formHTML)-1],'<!--REPCOND')===0){
							$condClass=explode('-->',$formHTML[count($formHTML)-1],2);
							$condStyle=strpos($condClass[0],'HIDE')!==false?' style="display:none;"':'';
							#$condClass=' fbConditional fbCond__'.str_replace('<!--REPCOND','',str_replace('HIDE','',$condClass[0])).' ';#error_log('condClass: '.$condClass);
							$condClass=' fbConditional '.str_replace('<!--REPCOND','',str_replace('HIDE','',$condClass[0])).' ';#error_log('condClass: '.$condClass);
						}
						$formHTML[count($formHTML)-2].='<div id="fbGroup__'.$rpGpID.'__add" class="fbRepResult'.$condClass.'"'.$condStyle.'></div>
						<div id="fbGroup__'.$rpGpID.'__buttonDiv" class="fbRepGroupBtnDiv'.$condClass.'"'.$condStyle.'><a href="javascript:void(0);" onclick="fbReplicateGroup(\''.$rpGpID.'\');" class="cssBtn2 cssBtnNoArrows fbRepGroupBtn fbRepGroupBtn'.$rpGpID.'">'.$repGroupTitle.'</a></div>';
					}
					$formHTML=implode('',$formHTML);
				}
			}

			### FORM PAYMENT INPUTS ###
			if($pData['payments'] && $fbPaymentValues){ ob_start(); 
				$fbSubtotalLive=$reqVars['fbPmtSubtotal']&&$reqVars['fbPmtSubtotal']!=$reqVars['fbPmtTotal']&&((!$pData['pmtFeeAmount'] && !$pData['pmtFeeFlat']) || $pData['pmtFeeAction']=='none')?1:0; ?>
				<div id="fbPaymentsContainer"<?php if($reqVars['fbPmtTotal']){ ?> class="fbTotalLive"<?php } //2-18-23 TLC - added this class in case we want payment container to be invisible until there is a total value ?>>
					<?php if($pData['pmtDiscount'] && (!$pdfOrPrint || $reqVars['fbPmtDiscount'])){ ?>
						<div id="fbPaymentsDiscount">Order Discount: <?php if($pdfOrPrint){print '<span>'.$reqVars['fbPmtDiscount'].'%</span>';}else{ ?><input type="number" value="<?php print $reqVars['fbPmtDiscount']; ?>" 
							style="width:60px;" name="fbPmtDiscount" id="fbPmtDiscount" onkeyup="fbPmtUpdateTotal();" onchange="fbPmtUpdateTotal();" /> %<?php } ?>
						</div>
					<?php } if(($pData['pmtFeeAmount'] || $pData['pmtFeeFlat']) && ($pData['pmtFeeAction']=='ask'||$pData['pmtFeeAction']=='req')){ 
                  $pdfDisp=$fPrc=='pdf' && $reqVars['fbPmtSubtotal'] && $reqVars['fbPmtTotal'] && $reqVars['fbPmtSubtotal']!=$reqVars['fbPmtTotal']?1:0; //only show fees in PDF if they have been paid
                  $feeTitle=$pData['pmtFeeTitle']?str_replace('"',"'",$pData['pmtFeeTitle']):($pData['pmtFeeAction']=='ask'?'I will cover the %amt% payment processing fee':'%amt% payment processing fee'); ?>
						<div id="fbPaymentFees" class="fbPaymentFees<?php print ucwords($pData['pmtFeeAction']); ?>"<?php if($pdfDisp){print ' style="display:block;"';} ?>>
                     <input type="hidden" name="fbPmtFeeAmt" id="fbPmtFeeAmt" value="<?php print !empty($pData['pmtFeeAmount'])?$pData['pmtFeeAmount']:0; ?>" />
                     <input type="hidden" name="fbPmtFeeFlat" id="fbPmtFeeFlat" value="<?php print !empty($pData['pmtFeeFlat'])?$pData['pmtFeeFlat']:0; ?>" />
                     <input type="hidden" name="fbPmtFeesTitle" id="fbPmtFeesTitle" value="<?php print $feeTitle; ?>" />
                     <div id="fbPaymentFeeDispContainer"<?php if(accessData('formBuilderPaymentAchOnlyOpt') && $fPrc!='pdf'){print ' style="margin-bottom:6px;"';}?>>
                        <?php /*<input type="hidden" name="fbPmtFeeTotal" id="fbPmtFeeTotal" value="<?php print $reqVars['fbPmtFeeTotal']?$reqVars['fbPmtFeeTotal']:0; ?>" /> # UNUSED # */ 
                        if($pData['pmtFeeAction']=='ask'){ ?><table><tr><td style="padding-right:10px;" width="1" valign="top"><?php 
                           if($fPrc=='pdf'){if($pdfDisp){ ?>
                              <span class="fbBorderBottom fbCheckbox">&nbsp;&nbsp;X&nbsp;&nbsp;</span>
                           <?php }}else{ ?>
                              <input type="checkbox" value="1" name="fbPmtIncludeFees" id="fbPmtIncludeFees"<?php if($reqVars['fbPmtIncludeFees']){print ' checked';} ?> />
                           <?php } ?></td><td> 
                           <label for="fbPmtIncludeFees"><?php 
                        } ?><span id="fbPmtFeesTitleDisp"><?php
                        if($pdfDisp){
                           print ($pData['pmtFeeTitle']?trim(str_replace("%amt%","",str_replace(":","",$pData['pmtFeeTitle']))):"Processing Fee").": $".number_format(floatval($reqVars['fbPmtTotal'])-floatval($reqVars['fbPmtSubtotal']),2,'.','');
                        }
                        ?></span><?php 
                        if($pData['pmtFeeAction']=='ask'){ 
                           ?></label></td></tr></table><?php 
                        } ?>
                     </div><?php
                     //12-9-26 BLC - ask if user will pay via ACH to remove all fees 
                     if(accessData('formBuilderPaymentAchOnlyOpt') && $fPrc!='pdf'){ ?>
                        <table><tr><td style="padding-right:10px;" width="1" valign="top">
                           <input type="checkbox" value="1" name="fbPmtUseACH" id="fbPmtUseACH"<?php if($reqVars['fbPmtUseACH']){print ' checked';} ?> onchange="fbPmtUpdateTotal();" />
                        </td><td> 
                           <label for="fbPmtUseACH">Pay with checking or savings (no&nbsp;processing&nbsp;fee)</label>
                        </td></tr></table>
                     <?php } ?>
						</div>
					<?php } ?>
					<div id="fbPaymentsDiv"<?php if($fbSubtotalLive){ ?> class="fbSubtotalLive"<?php } ?>>
                  <input type="hidden" name="fbPmtSubtotal" id="fbPmtSubtotal" value="<?php print $reqVars['fbPmtSubtotal']; ?>" />
                  <input type="hidden" name="fbPmtTotal" id="fbPmtTotal" value="<?php print $reqVars['fbPmtTotal']; ?>" />
						<div id="fbPaymentTotals">
							<span id="fbPmtTotalTitle"><?php print $pData['pmtDueTitle']?$pData['pmtDueTitle']:'Total Due'; 
							?>:</span><span id="fbPmtSubtotalDisp"><?php if($fbSubtotalLive){print '$'.$reqVars['fbPmtSubtotal'];}
							?></span><span id="fbPmtTotalDisp">$<?php print $reqVars['fbPmtTotal']?$reqVars['fbPmtTotal']:0; ?></span>
                     <?php #errorLogArray($reqVars);
                     if(!empty($reqVars['fbPmtInstallType']) || !empty($pData['pmtInstallments'])){ //9-16-25 BLC - add installment display 
                        $installDef="";
                        $installPmts=(!$pdfOrPrint || $reqVars['fbTxnID']) && (!empty($reqVars['fbPmtOptInstall']) || !empty($reqVars['fbPmtInstallAmt']) && intval($reqVars['fbPmtInstallCt']??0)>1)?1:0; #error_log('installPmts '.$reqVars['fbPmtInstallType'].', '.$reqVars['fbPmtInstallAmt'].', '.$reqVars['fbPmtInstallCt']);
                        if($installPmts){
                           $installDef='Paid in '.(intval($reqVars['fbPmtInstallCt'])!=999?$reqVars['fbPmtInstallCt'].' ':'').$reqVars['fbPmtInstallInt'].'ly installment'.(intval($reqVars['fbPmtInstallCt'])>1?'s':'').' of $'.$reqVars['fbPmtInstallAmt']; 
                           if(!empty($reqVars['fbPmtInstallStart']) && intval($reqVars['fbPmtInstallStart'])>time()){$installDef.=', beginning '.date("n/j/y",intval($reqVars['fbPmtInstallStart']));}
                        } ?>
                        <input type="hidden" name="fbPmtInstallType" id="fbPmtInstallType" value="<?php print !empty($reqVars['fbPmtInstallType'])?$reqVars['fbPmtInstallType']:$pData['pmtInstallments']; ?>" />
                        <input type="hidden" name="fbPmtInstallStart" id="fbPmtInstallStart" value="<?php print !empty($reqVars['fbPmtInstallStart'])?$reqVars['fbPmtInstallStart']:($pData['pmtIntallmentStart']??""); ?>" />
                        <input type="hidden" name="fbPmtInstallStartDisp" id="fbPmtInstallStartDisp" value="<?php print date("n/j/y",!empty($reqVars['fbPmtInstallStart'])?$reqVars['fbPmtInstallStart']:($pData['pmtIntallmentStart']??"")); ?>" />
                        <input type="hidden" name="fbPmtInstallCt" id="fbPmtInstallCt" value="<?php print !empty($reqVars['fbPmtInstallCt'])?$reqVars['fbPmtInstallCt']:($pData['pmtInstallments']=='exact'?$pData['pmtInstallmentVal']:1); ?>" />
                        <input type="hidden" name="fbPmtInstallMinMax" id="fbPmtInstallMinMax" value="<?php print !empty($reqVars['fbPmtInstallMinMax'])?$reqVars['fbPmtInstallMinMax']:($pData['pmtInstallments']!='exact'?$pData['pmtInstallmentVal']:0); ?>" />
                        <input type="hidden" name="fbPmtInstallInt" id="fbPmtInstallInt" value="<?php print !empty($reqVars['fbPmtInstallInt'])?$reqVars['fbPmtInstallInt']:$pData['pmtInstallmentInterval']; ?>" />
                        <input type="hidden" name="fbPmtInstallAmt" id="fbPmtInstallAmt" value="<?php print $reqVars['fbPmtInstallAmt']??""; ?>" />
                        <div id="fbPmtInstallDisp"<?php if($installDef){ print ' style="display:block;"';} ?>>
                           <?php print $installDef; ?>
                        </div>
                        <?php if(!empty($pData['pmtInstallFullOpt'])){ //NOTE - this is ONLY shown during initial form setup OR if alterations are made - previous submissions ONLY show the fbPmtInstallDisp message ?>
                           <div id="fbPaymentIntallOpts" style="display:none;">
                              <table>
                                 <tr><td width="1" valign="top"><input type="checkbox" id="fbPmtOptFull" onclick="fbPmtInstallTog('full');" /></td><td><label id="fbPmtOptFullTitle" for="fbPmtOptFull">&nbsp;</label></td></tr>
                                 <tr><td width="1" valign="top"><input type="checkbox" id="fbPmtOptInstall" onclick="fbPmtInstallTog('install');" /></td><td><label id="fbPmtOptInstallTitle" for="fbPmtOptInstall">&nbsp;</label></td></tr>
                              </table>
                           </div>
                        <?php }
                     } ?>
						</div>
						<?php 
						$pmtOpts=accessData('formBuilderPaymentOptions');
						$pmtMethodTitle=$reqVars['fbPmtMethod']=='offline'&&$pData['offlinePmtTitle']?$pData['offlinePmtTitle']:accessData('pmtKeys',$reqVars['fbPmtMethod']);
						if(!$pmtOpts){$pmtOpts=array('offline');}
						elseif($pData['offlinePmtOpt']){$pmtOpts[]='offline';}
						if($reqVars['fbTxnID'] ||($pdfOrPrint && $reqVars['fbPmtMethod'])){
							print '<div id="fbPmtMethodDisp">'.
                        #(($pData['pmtFeeAmount'] || $pData['pmtFeeFlat']) && $pData['pmtFeeAction']!='none' && empty($pData['pmtFeeHide'])?
                        #($pData['pmtFeeTitle']?trim(str_replace("%amt%","",str_replace(":","",$pData['pmtFeeTitle']))):"Processing Fee").": $".number_format(floatval($pTotal)-floatval($pSubtotal),2,'.','').($isHTML?'<br />':"\n"):'')).
                        ($pmtMethodTitle?'Payment Method: '.$pmtMethodTitle:'');
                        if($installPmts){
                           print '<br /><span>Installments ID: '.$reqVars['fbTxnID'].'</span>';
                        }else{
                           print ($reqVars['fbPmtStatus']&&$reqVars['fbPmtMethod']!='offline'?'<br /><span>Payment Status: '.accessData('pmtStatus',$reqVars['fbPmtStatus']):'').
                           ($reqVars['fbTxnID']?'</span><br /><span>Transaction ID: '.$reqVars['fbTxnID'].'</span>':'');
                        }
                     print '</div>
							<input type="hidden" name="fbPmtMethod" id="fbPmtMethod" value="'.$reqVars['fbPmtMethod'].'" />';
						}else{
							if(count($pmtOpts)==1){ 
								print '<input type="hidden" name="fbPmtMethod" id="fbPmtMethod" value="'.$pmtOpts[0].'" />';
							}else{ ?>
								<div id="fbPmtOptions" style="display:none;">
									<span>Payment Options:</span><select name="fbPmtMethod" id="fbPmtMethod" onchange="fbPmtUpdateOptions();"><option value="">-- Select One --</option><?php
									foreach($pmtOpts as $pOpt){
										print '<option value="'.$pOpt.'"'.($reqVars['fbPmtMethod']==$pOpt?' selected':'').'>'.($pOpt=='offline'&&$pData['offlinePmtTitle']?$pData['offlinePmtTitle']:accessData('pmtKeys',$pOpt)).'</option>';
									}
									?></select>
								</div><?php
							}
						}
						?>
					</div>
					<?php 
               //2-22-23 BFC - include on-site submission confirmation text in footer of PDF output if requested (used for receipts)
               if($pdfOrPrint && $reqVars['fbPmtTotal'] && $reqVars['fbTxnID'] && $pData['pmtShowConfMsgInPDF']){
                  $submitData=fbRetrieveSubmission('retData');
                  $submitOKtxtDisp=fbMergeProcess($pData['submitOKtxt'/*.(accessData('formBuilderSharedEmailMsg')?'':'Em')*/],(accessData('formBuilderHtmlConfMsg')?1:0),0);
                  print '<div class="fbPmtConfMsgPDF">'.(accessData('formBuilderHtmlConfMsg')?$submitOKtxtDisp:nl2br($submitOKtxtDisp)).'</div>';
               }
               if($pData['offlinePmtNote']){ ?>
						<div class="fbPmtOptNote" id="fbPmtOptNote_offline" style="display:none<?php #print ($reqVars['fbPmtMethod']=='offline'||(count($pmtOpts)==1&&$pmtOpts[0]=='offline')?'block':'none'); ?>;"><?php print nl2br($pData['offlinePmtNote']); ?></div>
					<?php } ?>
					<div class="fbPmtOptNote" id="fbPmtOptNote_pp" style="display:none;">
						Payment will be completed at PayPal. <span>A PayPal account is NOT required.</span><br />Use the "<span>Check Out As Guest</span>" option to pay using a credit or debit card.
					</div>
					<?php if($pData['generalPmtNote']){ print '<div id="fbPmtGeneralNote">'.nl2br($pData['generalPmtNote']).'</div>';} ?>
					<input type="hidden" name="fbPmtForm" id="fbPmtForm" value="1" />
					<input type="hidden" name="fbPmtStatus" id="fbPmtStatus" value="<?php print $reqVars['fbPmtStatus']; ?>" />
					<input type="hidden" name="fbTxnID" id="fbTxnID" value="<?php print $reqVars['fbTxnID']; ?>" />
					<input type="hidden" name="fbTxnGateway" id="fbTxnGateway" value="<?php print $reqVars['fbTxnGateway']; ?>" />
				</div><?php //close fbPaymentsContainer
				$formHTML.=ob_get_clean(); 
			} ### CLOSE FORM PAYMENT INPUTS ###

			### CAPTCHA VALIDATION ###
			if(!$pdfOrPrint && $pData['recaptcha'] && ($formDispPageCt<=1 || !$fPwd || $rData['draft']==1)){ ## DONT require recaptcha for multipage form resubmissions
				$recapVers=accessData('recaptchaForceVersion')?accessData('recaptchaForceVersion'):($pData['recaptchaVersion']?$pData['recaptchaVersion']:(accessData('recaptchaVersion')?accessData('recaptchaVersion'):'v2'));
				$recapLoadJS='<script type="text/javascript" src="https://www.google.com/recaptcha/api.js?hl=en'.($recapVers!='v2'?'&onload=fbRecapInit':'').'" async defer"></script>'; //added at the bottom of the page below processing functions
				ob_start(); 
            if($recapVers!='v2'){ //recap invisible or v3 setup ?>
				<div id="fbRecaptchaContainerInv" style="position:relative;z-index:1000;"></div>
				<?php }else{ //recap v2 setup ?>
				<div id="fbRecaptchaContent">
					<div class="fbSection"></div>
					<div class="fbDiv fbRow<?php print $pDataCt%2==0?'Even':'Odd'; ?>">
						<p class="fbInfoTxt" style="padding-bottom:5px;"><?php if(!$reqPostTitle&&!$pData['hideReqNote']){ ?><span class="fbReq">*</span><?php } ?>Please complete the visual confirmation<?php if($reqPostTitle&&!$pData['hideReqNote']){ ?><span class="fbReq">*</span><?php } ?></p>
						<div class="fbCaptcha">
                     <div class="g-recaptcha" id="recaptchaWidget" data-sitekey="<?php print accessData('recaptchaKey',$recapVers); ?>"></div><!-- data-size="compact"-->
						</div>
					</div>
				</div>
            <?php } $formHTML.=ob_get_clean(); 
			} ###CLOSE CAPTCHA VALIDATION ###
			
			//setup extra enclosing divs if displaying sections or pages as discreet screens
			if(!$pdfOrPrint && $formDispPageCt){$formHTML.='</div>';}
			//add any customization processing to the completed form HTML
			if($customProcess){fb_custom_process('formHTML');}
			//output completed form HTML
			print $formHTML;
		} //close formPgs foreach
		
		//add form controls if not creating a pdf or printing
		if(!$pdfOrPrint && $fInputs && count($fInputs)>0){ ?>
			<div class="fbTopLine fbFormCloseDivider"></div><?php
			if($formDispPageCt>1){ //if more than one display page, show page navigation on all but the last page, where the submit options will be shown 
            $startProgPerc=ceil(100/$formDispPageCt); ?>
            <div id="formDispPageNav">
               <div class="cSubmit fbSubmit">
                     <a href="javascript:void(0);" onClick="fbDispPageNav('prev');" class="formDispPageNavPrev cssBtn1 cssBtnDead">&#x2039; Previous</a>
                     <?php if($pData['saveAsDraft'] && (!$fPwd || $rData['draft']==1)){ ?><a href="javascript:void(0);" onClick="fbDispPageNav('save');" class="cssBtn3 fbSaveDraftBtn">Save Draft</a><?php }
                     elseif($fPwd && $rData['draft']!=1){ ?><a href="javascript:void(0);" onClick="processOpenForm('submit');" class="cssBtn1 fbSubmitBtn"><?php print $submitTitle; ?></a><?php } ?>
                     <a href="javascript:void(0);" onClick="fbDispPageNav('next');" class="formDispPageNavNext cssBtn1">Next &rsaquo;</a>
                  </div>
            </div>
            <div id="formDispPageSubmit" style="display:none;">
			<?php } ?>
         <div id="cSubmitBottomContainer" style="position:relative;">
            <?php if(accessData('formBuilderAllowDragDropUpload')){ ?>
            <div id="fbu_uploadingOverlay"><?php //8-28-23 NFI - cSubmitBottomContainer added to allow this upload progress bar to fill submission buttons area ?>
               <div id="fbu_uploadingTitle">Uploading Files</div>
               <div id="fbu_overallProgress">
                     <div id="fbu_overallProgressBar"></div>
               </div>
            </div>
            <?php } ?>
            
            <div id="cSubmitBottom" class="cSubmit fbSubmit">
               <?php 
               if($fbExtraBtns){print $fbExtraBtns;} //add custom buttons if requested - setup for NFI portal
               if($formDispPageCt>1){ ?><a href="javascript:void(0);" onClick="fbDispPageNav('prev');" class="formDispPageNavPrev cssBtn1">&#x2039; Previous</a><?php }
               if(accessData('formBuilderSubmitBtnFirst') && $formDispPageCt<=1){ ?><a href="javascript:void(0);" onClick="processOpenForm('submit');" class="cssBtn1 fbSubmitBtn"><?php print $submitTitle; if(!accessData('formBuilderHideSubmitArrow')){ ?> <span>&#x00bb;</span><?php } ?></a><?php } 
               if(!accessData('formBuilderHidePDF') && $pData['saveAsPDF']){ ?><a href="javascript:void(0);" onClick="processOpenForm('pdf');" class="cssBtn3 mobileHide fbSavePdfBtn">Save As PDF</a><!-- &nbsp;|&nbsp;--><?php } 
               if(!accessData('formBuilderHidePrint') && !$pData['hidePrint']){ ?><a href="javascript:void(0);" onClick="processOpenForm('print');" class="cssBtn3 mobileHide fbPrintBtn">Print</a><!-- &nbsp;|&nbsp;--><?php } 
               if($pData['deletePostSubmit'] && $rData['id']){ ?><a href="javascript:void(0);" onClick="processOpenForm('delete');" class="cssBtn3 fbSaveDraftBtn">Delete</a><!-- &nbsp;|&nbsp;--><?php } 
               if($pData['saveAsDraft'] && (!$fPwd || $rData['draft']==1) && (!$fbSavedRow || $fbSavedRow['draft'])){ ?><a href="javascript:void(0);" onClick="processOpenForm('draft');" class="cssBtn3 fbSaveDraftBtn">Save <?php print $formDispPageCt<=1?'As ':''; ?>Draft</a><!-- &nbsp;|&nbsp;--><?php } 
               if(!accessData('formBuilderSubmitBtnFirst') || $formDispPageCt>1){ ?><a href="javascript:void(0);" onClick="processOpenForm('submit');" class="cssBtn1 fbSubmitBtn"><?php print $submitTitle; if(!accessData('formBuilderHideSubmitArrow')){ ?> <span>&#x00bb;</span><?php } ?></a><?php } ?>
            </div>
            <!--<div id="fbPmtOptNote_pp" class="fbPmtOptNote" style="display:none;">Payment will be completed at PayPal. A PayPal account is NOT required.<br />Use the "Check Out As Guest" option to pay using a credit or debit card.</div>-->
            <div id="cSubmittingBottom" class="cSubmitting fbSubmit" style="display:none;"><div class="fbSubmitting"><div>Submitting</div></div></div>
            <div id="cSavingBottom" class="cSaving fbSubmit" style="display:none;"><div class="fbSubmitting"><div>Saving Draft</div></div></div>
         </div><!-- //cSubmitBottomContainer -->
         <?php if($formDispPageCt>1){ ?></div>
         <div id="fbProgressContainer" class="cSubmit">
               <div id="fbProgressMeter">
                  <div id="fbProgressBar" style="width:<?php print $startProgPerc; ?>%;"></div>
               </div>
               <div id="fbProgressTextContainer">
                  <div id="fbProgressText" style="width:<?php print $startProgPerc; ?>%;"><?php print $startProgPerc; ?>%</div>
               </div>
         </div><?php } ?>
         <!--<input type="hidden" id="formReloadWatch" value="" />-->
         <script>
             //$("#fbEncloseDiv").on('change', ':input', function() {$("#formReloadWatch").val('activeform');}); // :input should return all input elements
         </script>
         <input type="hidden" name="form_ckst" id="form_ckst" value="<?php print time(); ?>" />
         <input type="hidden" name="form_hash" id="form_hash" value="<?php print hashValue(time()); ?>" />

			<input type="hidden" name="fPrc" id="fPrc" value="" />
			<input type="hidden" name="pv" id="pv" value="<?php print $pv; ?>" />
			<input type="hidden" name="fID" id="fID" value="<?php print $fID; ?>" />
			<input type="hidden" name="fPwd" id="fPwd" value="<?php print $fPwd; ?>" />
         <input type="hidden" name="fbRecTS" id="fbRecTS" value="<?php print $rData['subDate']?$rData['subDate']:($rData['tStamp']?$rData['tStamp']:0); //4-6-21 - used to prevent duplicate re-submissions ?>" />
			<input type="text" name="fbInitPwd" id="fbInitPwd" style="position:fixed;top:-1000px;left:-1000px;visibility:hidden;" tabindex="-1" value="" /><?php //This MUST be a text input in order for the assigned value to stick if user RETURNS to the form via the back button after submitting ?>
         
         <input type="hidden" name="fbInOverlay" id="fbInOverlay" value="<?php print $fbInOverlay?1:0; ?>" />
         <input type="hidden" name="fbIframeSubmit" id="fbIframeSubmit" value="<?php print $fbIframeSubmit?1:0; ?>" />
			<input type="hidden" name="fbIframeNoReload" id="fbIframeNoReload" value="<?php print $fbIframeNoReload; ?>" />
			<input type="hidden" name="fbIframeNoScroll" id="fbIframeNoScroll" value="<?php print $fbIframeNoScroll; ?>" />
			<input type="hidden" name="fbIframeReloadURL" id="fbIframeReloadURL" value="<?php print $fbIframeReloadURL; ?>" />
			<input type="hidden" name="fbIframeAnimSpeed" id="fbIframeAnimSpeed" value="<?php print $fbIframeAnimSpeed; ?>" />
			<input type="hidden" name="fbIframeAnimateDivs" id="fbIframeAnimateDivs" value="<?php print $fbIframeAnimateDivs; ?>" />
			<input type="hidden" name="fbIframeAutoSaving" id="fbIframeAutoSaving" value="0" />
			
         <input type="hidden" name="fbUsrActReq" id="fbUsrActReq" value="<?php print $fbUsrActReq?1:0; ## NOTE - THIS IS NOT IMPLEMENTED YET, BUT COULD BE VERY HELPFUL IN AVOIDING SUBMISSIONS AFTER SESSION TIMEOUT ## ?>" />
			<input type="hidden" name="fSavedAsDraft" id="fSavedAsDraft" value="<?php print $rData['draft']?1:0; #if working on a saved draft, indicate that here ?>" />
			<input type="hidden" name="fbSubmissionEdit" id="fbSubmissionEdit" value="<?php print /*$frPwd||*/$savedData?1:0; #if editing a previously submitted form, indicate that here ?>" />
			<input type="hidden" name="formTitle" id="formTitle" value="<?php print str_replace('"','',/*($fsvName?$fsvName.' - ':'').*/$pData["title"]); ?>" />
         <input type="hidden" name="rtpg" id="rtpg" value="<?php print $rtpg&&!is_array($rtpg)?$rtpg:$reqVars['rtpg']; #possible return page value sent with the original form lookup to display after form submission ?>" />
         <?php if($_SESSION['usract']['id'] && accessData('formBuilderAcctReload')/* && !$frPwd*/){ //provide account re-login data for first time submissions to compensate for potential session timeouts ?>
            <input type="hidden" name="acctRLO" id="acctRLO" value="<?php print encryptData(accessData('encstr'),$_SESSION['usract']['eAdd'].'||'.$_SESSION['usract']['id']); ?>" />
			<?php } if($pData['quiz'] && $fbAnswerValues){ ?>
            <input type="hidden" name="fbQuizScore" id="fbQuizScore" value="" />
			<?php } if($customProcess){fb_custom_process('hiddenVarSetup');} //if custom processing is available for this form, include that processing step here ?>
			<input type="submit" name="submitBtn" id="submitBtn" value="submit" style="position:fixed;top:-1000px;left:-1000px;visibility:hidden;" tabindex="-1" />
			</form>
			</div><!--close fbEncloseDiv-->
			<!--hidden iframe target for form submission - NOTE that this cannot be invisible or it wont print, so just have it off screen-->
			<div id="fbIframeDiv" style="position:fixed;top:-400px;"><iframe id="fbFormIframe" name="fbFormIframe" width="120" height="120" title="form submission iframe"></iframe></div>
		<?php } 
		if($formVidDisp){
			print '</div><!--close fbQuizContainer-->';	
		} 
		?>
		</div><!--close fbPageContainerInner-->
		</div><!--close fbPageContainerDiv-->

		<?php ########################################
		## SETUP JAVASCRIPT VARIABLES AND FUNCTIONS ##
		########################################### ?>

		<?php if(!$pdfOrPrint && $jSignInitArgs){?><script src="/_js/jquery/jSignature/jSignature.min.noconflict.js"></script><?php } //load jsignature script if used ?>
		
		<script type="text/javascript">
        	<?php if($customProcess){fb_custom_process('formSetupJS');} //if custom processing is available for this form, include that processing step here ?>
			<?php if($fPrc=='pdf'){ //nothing more for PDF ?>
			<?php }elseif($fPrc=='print'){ //setup print process ?>
			window.onload=function(){ //console.log(typeof window.parent.fbActiveProcess);
            if(typeof window.parent.fbActiveProcess!=='undefined'){window.parent.fbActiveProcess('clear');} //reset active processing
				//resizeFormFonts();
            <?php if($pv==1){ ?>
					window.print();
				<?php }else{ ?>
					window.parent.frames['fbFormIframe'].focus(); 
					window.parent.frames['fbFormIframe'].print();
				<?php } ?>
			}
			<?php }else{ //setup form interface and processing functions ?>
			
			//#############################################
			//### general setup and interface functions ###
			//#############################################

      <?php 
      //11-24-24 SMEI - if form is showing in overlay and iframe submitting, DONT allow the overlay to update via popWinPosAdjust() after submission
      //2-26-25 SMEI - having this here prevents the pg overlay from ever appearing SO popDivNoAjaxAdust should be set below only when an ajax call is happening during submission - which is ONLY in recaptcha validation
      /*if($fbInOverlay && $fbIframeSubmit){ ?>var popDivNoAjaxAdjust=1;<?php }*/  
      ?>

		<?php if($fbInclude){ //input style processing is only needed here when the form is accessed as an ajax include, as the inputCustomStyle function is called on init page load in the input.js script ?>
			$(document).ready(function(){ //process input styling prior to the opt group resizing or other interface javascript processing
				if(typeof inputCustomStyle == 'function'){inputCustomStyle("#fbEncloseDiv");} 
			});
		<?php } ?>
			
			function fbFileUploadOpts(opt,fbID){
				switch(opt){
					case 'add':
					case 'replace':
						$('.'+fbID+'_add_replace').css('display','none'); 
						if(opt=='replace'){$('.'+fbID+'_uploaded').css('display','none');$('#'+fbID+'_rmv_saved').val('1');}
						if($('#'+fbID+'_fbFileUploadBtnEnclose').length>0){
							$('#'+fbID+'_fbFileUploadBtnEnclose').css('display','flex');
						}else{
							$('#'+fbID+'_upload__new').css('display','inline-block');
						}
					break;
               case 'remove':
                  ckIDs=fbID.split('|'); curRmv=$('#'+ckIDs[0]+'_rmv_files').val();
                  $('#'+ckIDs[0]+'_rmv_files').val(curRmv+(curRmv?'|':'')+ckIDs[1]);
                  $('#'+ckIDs[0]+'_'+ckIDs[1]).fadeOut(200); //console.log($('#'+ckIDs[0]+'_rmv_files').val());
               break;
				}
			}

			function fbFileUploadNewCt(fbID){
				var flCt = $("#"+fbID+"_upload__new")[0].files.length; 
				$('.'+fbID+'_fbNewFileCt').html(flCt+' File'+(flCt>1?'s':'')).css('display',(flCt==0?'none':'inline-block'));
				//$("#mf_step1").animate({opacity:'hide',height:'hide'},250);
				//$("#mf_step2").animate({opacity:'show',height:'show'},250);
			}

			//##########################################
			//### jSignature functions and variables ###
			//##########################################

		<?php if($jSignInitArgs){ //add jsignature setup and processing functions if needed ?>

			var jSignData=new Object();

			function jSignProcess(jSignArg,jSignID,jSignArg3){ //console.log('jSignProcess: '+jSignArg+', '+jSignID+', '+jSignArg3);
				switch(jSignArg){
					case "init":
						//$("#"+jSignID).jSignature("init");
                  jConf={'cssclass':'fbFingerSignatureCanvas','width':'100%'}; //console.log($("#"+jSignID+'Type').val());
                  if($("#"+jSignID+'Type').val()=='Sketch'){jConf['height']='100%';}
                  if($("#"+jSignID+'Bkgd').val()!=''){jConf['background-color']='transparent';} //lineWidth
						$("#"+jSignID).jSignature(jConf);
						//$("#"+jSignID).jSignature('updateSetting','background-color','transparent',1);
						//$("#"+jSignID).jSignature('updateSetting','decor-color','rgb(200,0,0)',0);
						//$("#"+jSignID).jSignature('updateSetting','signatureLine',1,0);
						//list all settings properties
						//p=$("#"+jSignID).jSignature('getSettings');
						//for (var key in p) {if (p.hasOwnProperty(key)) {console.log(key + " -> " + p[key]);}}
						if(typeof jSignArg3=="undefined"){jSignData[jSignID]=new Array("","");}
						else{
                     jSignData[jSignID]=jSignArg3.split(","); 
                     jSignProcess("load",jSignID);
                     //setTimeout(function(){jSignProcess("load",jSignID);},2000);
                  }
					break;
					case "load": //alert("data:"+jSignData[jSignID][0]+","+jSignData[jSignID][1]);
						if(jSignData[jSignID][1]!=""){
                     if($("#"+jSignID+'Type').val()!='Sketch'||$("#"+jSignID+'SzSv').val()==''){
                        $("#"+jSignID).jSignature("importData","data:" + jSignData[jSignID].join(","));
                     }else{ //sketch will be resized to match current display - could do this with signatures too, though different automatic aspect ratio rules (4/1 I believe)
                        //$("#"+jSignID).jSignature("importData","data:" + jSignData[jSignID].join(","));
                        //var nativeData = $("#"+jSignID).jSignature('getData', 'native');
                        //console.log(nativeData);
                        savedSz=$("#"+jSignID+'SzSv').val().split('|');
                        jObj={
                           'ajx':'resize',
                           'orig':savedSz[0],
                           'new':$("#"+jSignID+'Enclose .fbFingerSignatureCanvas').width(),
                           'img':jSignData[jSignID][1]
                        }
                        $.post("/_js/jquery/jSignature/php/convert.php",jObj,function(imgData){
                           newImgData=JSON.parse(imgData);
                           //console.log(newImgData);
                           //$("#"+jSignID).jSignature('clear');
                           $("#"+jSignID).jSignature('importData', newImgData, 'native');
                        });
                     }
                  }else{
                     jSignProcess("reset",jSignID);
                  }
					break;
					case "save": 
                  jSignData[jSignID]=$("#"+jSignID).jSignature("getData","base30"); 
               break;
					case "strokesave": 
						$("#"+jSignArg3).val("");
						jTmp=$("#"+jSignID).jSignature("getData","base30");
						if(jTmp[1]!=""){$("#"+jSignArg3).val(jTmp.join(","));} //alert("#"+jSignArg3+":, "+$("#"+jSignArg3).val()); 
					break;
					case "reset": 
                  $("#"+jSignID).jSignature("reset"); 
               break;
               case 'submit':
                  jfID=jSignID.replace('fSign','');
                  jrID=$("#rID"+jfID).val();
                  //jW=$("#fbItemContainer_"+jrID+" .fbFingerSignature").width();
                  //jH=$("#fbItemContainer_"+jrID+" .fbFingerSignature").height();
                  jcW=$("#fbItemContainer_"+jrID+" .fbFingerSignatureCanvas").width();
                  jcH=$("#fbItemContainer_"+jrID+" .fbFingerSignatureCanvas").height();
                  $("#"+jSignID+'Size').val(jcW+'|'+jcH);
                  //console.log(jfID+', '+jrID+', '+/*jW+', '+jH+', '+*/jcW+', '+jcH);
               break;
				}
			}

         var jSignElements={<?php $jInitCt=0;
            foreach($jSignInitArgs as $jSignInit){ $jInitCt++;
               //add jquery sign element to jSignElements object
               print 'fSign'.$jSignInit[0].':[0,"'.$jSignInit[1].'"]'.($jInitCt<count($jSignInitArgs)?',':'');
					//validate current signature if requested
					if($jSignInit[2]==1){ //http://davidwalsh.name/offsetheight-visibility
                  $postValidations.="\n".'if($("#fSign'.$jSignInit[0].'")[0].offsetHeight>0 && $("#'.$jSignInit[0].'").val()==""){alert("Please complete the signature field.");return false;}'; 
               }
            }
         ?>};

			function jSignInit(jSignID){//console.log('jSignInit jSignID: '+jSignID); //console.log(jSignElements);
            for(i in jSignElements){
               if((typeof jSignID=='undefined'||jSignID==i) && jSignElements[i][0]==0){ //console.log(jSignElements[i]);
                  //if($("#"+i)[0].getBoundingClientRect()["width"]>0){console.log('process '+i);
                  if($("#"+i)[0].offsetHeight>0){//console.log('process '+i);
                     jSignElements[i][0]=1;
                     jSignProcess("init",i,jSignElements[i][1]);
                     $("#"+i).on("change", function(e){jSignProcess("strokesave",$(this).attr('id'),$(this).attr('id').replace('fSign',''));});
                  }
               }
            }
         }
			
			<?php
			if(!$formVidDisp||$fmVidHide){print '$(document).ready(function(){jSignInit();});';}
         ?>
			
		<?php } //close jsignature function setup ?>
			
			//#######################################
			//### payment functions and variables ###
			//#######################################

		<?php if($pData['payments'] && $fbPaymentValues){ #errorLogArray($fbPaymentValues); //setup payment processing ?>

			var fbTxnID="<?php print $reqVars['fbTxnID']; ?>";
			var fbPmtValues=JSON.parse('<?php print json_encode($pData['payments'] && $fbPaymentValues?$fbPaymentValues:array()); ?>');
			var fbPmtMultiplier=<?php print intval($pData['pmtMultiplier']); ?>;
         var fbPmtCurTime=<?php print time(); ?>;

			function fbPmtUpdateItem(pItmID){//console.log('fbPmtUpdateItem, pItmID: '+pItmID+', itmType: '+fbPmtValues[pItmID]['type']);
				itmVal=0; valCk="";
				//check for selection based on input type
				switch(fbPmtValues[pItmID]['type']){
               case 'variable':
                  if($("input[name^="+pItmID+"]").val()){itmVal+=parseFloat($("input[name^="+pItmID+"]").val());}
               break;
					case 'radio':
					case 'checkbox':
						$("input[name^="+pItmID+"]:checked").each(function(){//console.log($(this).attr('id'));
							//if($("#"+$(this).attr('id')+"_pmt").length>0 && $("#"+$(this).attr('id')+"_pmt").val()!=''){ //if a payment value has been saved for this input then use it - keeps old values available after form updates when reopening saved forms
							//	selVal=parseFloat($("#"+$(this).attr('id')+"_pmt").val());//console.log(selVal);
							//}else{
								valCk='_'+$(this).val();
								selVal=fbPmtValues[pItmID].hasOwnProperty(valCk)?parseFloat(fbPmtValues[pItmID][valCk]):0;
								if($("#"+$(this).attr('id')+"_pmt").length>0){$("#"+$(this).attr('id')+"_pmt").val(selVal);}//1-7-22 - save the currently selected value for future reference
							//}
							itmVal+=selVal; //currently no individual quantity multiplier for checkbox and radio button payment items
						});
					break;
					case 'select'://console.log(pItmID);
						$("select[name^="+pItmID+"]").each(function(){//console.log('name: '+pItmID); console.log('val: '+$(this).val());
							if($(this).prop('selectedIndex')){//console.log('selection found for: '+pItmID);
                        valCk='_'+$(this).prop('selectedIndex'); 
                        //1-7-23 - HODAG - if a value exists for a replicated input that is NO LONGER available in the form setup, its value will appear in the fbPaymentValues with its replication suffix (ex, 1_1_) so first check for a saved value with the rep suffix
                        ckSfx=$(this).attr('id').indexOf('_r')!=-1?$(this).attr('id').split('r')[1]:"";
								selVal=ckSfx&&fbPmtValues[pItmID].hasOwnProperty(valCk+ckSfx)?parseFloat(fbPmtValues[pItmID][valCk+ckSfx]):(fbPmtValues[pItmID].hasOwnProperty(valCk)?parseFloat(fbPmtValues[pItmID][valCk]):0); 
                        //console.log('id: '+$(this).attr('id')+' -- sel index: '+$(this).prop('selectedIndex')+' -- valCk: '+valCk+' -- ckSfx: '+ckSfx+' -- selVal: '+selVal)
								//selVal=fbPmtValues[pItmID].hasOwnProperty(valCk)?parseFloat(fbPmtValues[pItmID][valCk]):0;
								//1-7-22 HODAG - if no value was found, check to see if this was an additional list item added in a replicated group (if the original value in the form builder for a previously selected item has been modified or removed)
								if(!selVal&&$(this).attr('id').indexOf('r')!=-1){ 
									ckv=$(this).attr('id').split('r')[1];
									selVal=fbPmtValues[pItmID].hasOwnProperty(valCk+ckv)?parseFloat(fbPmtValues[pItmID][valCk+ckv]):0;
								} //console.log(selVal);
								if($("#"+$(this).attr('id')+"_pmt").length>0){$("#"+$(this).attr('id')+"_pmt").val(selVal);}//1-7-22 - save the currently selected value
								itmQty=1;
								ckInID=$("#rID"+pItmID).val();//select list options can have a quantity multiplier - INITIALLY WE ONLY VERIFY THE ORIGINAL QTY INPUT - find possible replicated value below
								if($(".pmtQty_"+ckInID).length>0){ //console.log('qty found');
									parentEle=""; 
									repGrpCk=$("#rID"+$(this).attr('id')).val().split('_');
									if(repGrpCk.length>1){repGrpCk.shift();parentEle='#'+repGrpCk.join('_')+" ";}
									itmQty=parseInt($(parentEle+".pmtQty_"+ckInID).val()?$(parentEle+".pmtQty_"+ckInID).val():0); //console.log(itmQty);
								}
								itmVal+=(selVal*itmQty);
							}
						});
					break;
				}
				return itmVal;
			}

			function fbPmtUpdateTotal(){//console.log('fbPmtUpdateTotal'); //console.log(fbPmtValues);
				if(fbTxnID){return;}
				pmtSubtotal=0; pmtTotalNoFees=0;
				$.each(fbPmtValues,function(pItmID,pItmVals){ //console.log(pItmID);console.log(fbPmtUpdateItem(pItmID));
					pmtSubtotal+=fbPmtUpdateItem(pItmID);
				});
				if(fbPmtMultiplier){pmtSubtotal*=fbPmtMultiplier;}
				if(parseInt(pmtSubtotal)!=pmtSubtotal){pmtSubtotal=pmtSubtotal.toFixed(2);} //add cents if not .00
				pmtTotal=pmtSubtotal; //initially set pmt total and subtotal as equivalent
            //1-4-22 HODAG - check for order total discount input
				if($("#fbPmtDiscount").length>0&&$("#fbPmtDiscount").val()!=''){ 
					pmtTotal*=(1-(parseFloat($("#fbPmtDiscount").val())*.01));
					if(parseInt(pmtTotal)!=pmtTotal){pmtTotal=pmtTotal.toFixed(2);}
				}
            //9-22-25 - custom function to manipulate payment total and subtotal (unused currently)
				if(typeof fbPmtUpdateTotalsCustom == 'function'){
               retVals=fbPmtUpdateTotalsCustom(pmtTotal,pmtSubtotal);
               pmtSubtotal=retVals[0]??pmtSubtotal; pmtTotal=retVals[1]??pmtTotal;
            } 
            pmtTotalNoFees=pmtTotal;
				//11-14-23 - add pmt fees if requested //12-9-26 - add ACH no-fee option
            if($("#fbPmtFeeAmt").length>0||$("#fbPmtFeeFlat").length>0){
               showFees=(parseInt(pmtTotal)>0||$("#fbPmtMethod").val()!='')&&$("#fbPmtMethod").val()!='offline'?1:0;
               //console.log('showFees: '+showFees+', pmtTotal: '+parseInt(pmtTotal)+', fbPmtMethod: '+$("#fbPmtMethod").val());
               if(showFees){
                  feePerc=$("#fbPmtFeeAmt").length>0 && $("#fbPmtFeeAmt").val()!=""?parseFloat($("#fbPmtFeeAmt").val())/100:0;
                  feeFlat=$("#fbPmtFeeFlat").length>0 && $("#fbPmtFeeFlat").val()!=""?parseFloat($("#fbPmtFeeFlat").val())/100:0; //console.log(feePerc+', '+feeFlat);
                  pmtFee=pmtTotal==0?0:((feePerc*pmtTotal)+feeFlat).toFixed(2);
                  if(parseFloat(pmtFee)==0){pmtFee=0;}
                  if(($("#fbPmtIncludeFees").length==0||$("#fbPmtIncludeFees").prop('checked')==true)&&($("#fbPmtUseACH").length==0||!$("#fbPmtUseACH").prop('checked'))){
                     pmtSubtotal=(parseFloat(pmtSubtotal)+parseFloat(pmtFee));
                     if(parseInt(pmtSubtotal)!=pmtSubtotal){pmtSubtotal=pmtSubtotal.toFixed(2);}//add cents if not .00
                     pmtTotal=(parseFloat(pmtTotal)+parseFloat(pmtFee));
                     if(parseInt(pmtTotal)!=pmtTotal){pmtTotal=pmtTotal.toFixed(2);}//add cents if not .00
                  }
                  $("#fbPmtFeesTitleDisp").html($("#fbPmtFeesTitle").val().replace('%amt%',(pmtFee>0?'$'+pmtFee:'')));
               }
               $("#fbPaymentFees").css('display',showFees&&pmtFee>0?'block':'none');
               if($("#fbPmtUseACH").length>0){
                  $("#fbPaymentFeeDispContainer").css('display',$("#fbPmtUseACH").prop('checked')==true?'none':'block');
               }
            }
				$("#fbPmtSubtotal").val(pmtSubtotal);
            $("#fbPmtTotal").val(pmtTotal);
				$("#fbPmtTotalDisp").html("$"+pmtTotal);
				if(pmtTotal!=pmtSubtotal){
					$("#fbPmtSubtotalDisp").html('$'+pmtSubtotal);
					$("#fbPaymentsDiv").addClass("fbSubtotalLive");
				}else{
					$("#fbPmtSubtotalDisp").html('');
					$("#fbPaymentsDiv").removeClass("fbSubtotalLive");
				}
            if(pmtTotal>0){
               $("#fbPaymentsContainer").addClass('fbTotalLive');
            }else{
               $("#fbPaymentsContainer").removeClass('fbTotalLive');
            }
            //9-16-25 BLC - installment payments
            if($("#fbPmtInstallDisp").length>0){
               $("#fbPmtInstallAmt").val("");
               $("#fbPmtInstallDisp").html("").css({display:'none'});
               if($("#fbPaymentIntallOpts").length>0){$("#fbPaymentIntallOpts").css({display:'none'});}
               if(pmtTotal>0 /*&& $("#fbPmtMethod").val()!='offline'*/){
                  switch($("#fbPmtInstallType").val()){
                     case 'ongoing': break; //full subscriptions
                     case 'exact':
                        $("#fbPmtInstallAmt").val((pmtTotal/parseInt($("#fbPmtInstallCt").val())).toFixed(2));
                     break;
                     case 'max':
                     case 'min': //min unused - confusing
                        initInstallCt=pmtTotalNoFees/parseInt($("#fbPmtInstallMinMax").val());
                        installCt=$("#fbPmtInstallType").val()=='max'?Math.ceil(initInstallCt):Math.floor(initInstallCt);
                        $("#fbPmtInstallAmt").val((pmtTotal/installCt).toFixed(2));
                        $("#fbPmtInstallCt").val(installCt);
                     break;
                  }
                  installCt=parseInt($("#fbPmtInstallCt").val());
                  if(installCt>1 /*|| fbPmtCurTime < parseInt($("#fbPmtInstallStart").val())*/){ //single installment payments are always immediate 
                     installNoteStub=' in '+(installCt!=999?+installCt+' ':'')+$("#fbPmtInstallInt").val()+'ly installment'+(installCt>1?'s':'')+' of $'+$("#fbPmtInstallAmt").val()+
                     (fbPmtCurTime < parseInt($("#fbPmtInstallStart").val())?', beginning '+$("#fbPmtInstallStartDisp").val():'');
                     if($("#fbPaymentIntallOpts").length>0){
                        $("#fbPmtOptFullTitle").html('Immediate full payment of $'+pmtTotal);
                        $("#fbPmtOptInstallTitle").html('Pay'+installNoteStub);
                        $("#fbPaymentIntallOpts").css({display:'block'});
                     }else{
                        $("#fbPmtInstallDisp").html('Paid '+installNoteStub).css({display:'block'});
                     }
                  }
               }
            }
				//once totals are updated, update the payment options
				fbPmtUpdateOptions();
			}

         function fbPmtInstallTog(tog){
            swch=tog=='full'?'Install':'Full';
            $("#fbPmtOpt"+swch).prop('checked',false);
         }

			function fbPmtUpdateOptions(){
				if(fbTxnID){return;}
				pmtDue=$("#fbPmtTotal").val()>0?1:0;
				curPmtMethod=!pmtDue?'none':$("#fbPmtMethod").val(); //console.log('curPmtMethod: '+curPmtMethod);
				if($("#fbPmtOptions").length>0){
					$("#fbPmtOptions").css('display',pmtTotal>0?'block':'none');
				}
				if($("#fbPmtOfflineDesc").length>0){
					$("#fbPmtOfflineDesc").css('display',pmtDue>0&&curPmtMethod=='offline'?'block':'none');
				}
				$(".fbPmtOptNote").css('display','none');
				if(curPmtMethod && $("#fbPmtOptNote_"+curPmtMethod).length>0){$("#fbPmtOptNote_"+curPmtMethod).css('display','block');}
				statVal=!pmtDue?"":(curPmtMethod=='offline'?"offline":"pending");//console.log(statVal);
				$("#fbPmtStatus").val(statVal);//console.log($("#fbPmtStatus").val());
				//update submit and process buttons
				switch(curPmtMethod){
					case 'pp': submitBtnHTML="Continue to <?php print accessData('ppAltTitle')?accessData('ppAltTitle'):'PayPal'; ?>"; break;
					case 'stripe': submitBtnHTML="Continue to Payment"; break;
					default:  submitBtnHTML="<?php print $submitTitle; ?>"; break; //NOTE for any payment other than PayPal standard, payment values will be completed IN THE FORM, so regular submission btn title is fine
				}
				//now apply the updated submit button titling
				<?php if(!accessData('formBuilderHideSubmitArrow')){ ?>submitBtnHTML+=' <span>&#x00bb;</span>';<?php } ?>
				if(typeof cssBtnCustomStyle == 'function'){cssBtnCustomStyle('#fbPageContainerDiv',".fbSubmitBtn",submitBtnHTML);}
				else{$(".fbSubmitBtn").html(submitBtnHTML);}
			}

			function fbPmtToggleDisabled(dir){
				//add onchange processing for payment inputs - if a transaction ID exists the DISABLE all cost creating inputs
				$.each(fbPmtValues,function(pItmID,pItmVals){
					switch(pItmVals['type']){
						case 'radio':
							$("input[name^="+pItmID+"]:radio").prop('disabled',dir?true:false);
							if(dir){$("input[name^="+pItmID+"]:radio").parent().addClass('optDisabled');}
							else{$("input[name^="+pItmID+"]:radio").parent().removeClass('optDisabled');}
						break;
						case 'checkbox':
							$("input[name^="+pItmID+"]:checkbox").prop('disabled',dir?true:false);
							if(dir){$("input[name^="+pItmID+"]:checkbox").parent().addClass('optDisabled');}
							else{$("input[name^="+pItmID+"]:checkbox").parent().removeClass('optDisabled');}
						break;
						case 'select':
							$("select[name^="+pItmID+"]").prop('disabled',dir?true:false);
							ckInID=$("#rID"+pItmID).val();//select list options can have a quantity multiplier - disable this input as well
							if($(".pmtQty_"+ckInID).length>0){$(".pmtQty_"+ckInID).prop('disabled',dir?true:false);} //this will target all qty inputs, even replicated because the class name does not change
						break;
					}
				});
			}

			function fbPmtSetSelectAction(parentEle){
				parentEle=typeof parentEle == 'undefined'?'':parentEle+' ';
				$.each(fbPmtValues,function(pItmID,pItmVals){
					switch(pItmVals['type']){
						case 'radio':
							$(parentEle+"input[name^="+pItmID+"]:radio").on('change',function(){fbPmtUpdateTotal();});
						break;
						case 'checkbox':
							//$(parentEle+"#fbOptsEnclose"+pItmID+" input:checkbox").on('change',function(){fbPmtUpdateTotal();});
							$(parentEle+"input[name^="+pItmID+"]:checkbox").on('change',function(){fbPmtUpdateTotal();});
						break;
						case 'select':
							//$(parentEle+"select[name^="+pItmID+"]").on('change',function(){fbPmtUpdateTotal();});
							$(parentEle+"select[name^="+pItmID+"]").each(function(){
								$(this).on('change',function(){fbPmtUpdateTotal();});
								ckInID=$("#rID"+$(this).attr('id')).val().split('_')[0];//select list options can have a quantity multiplier
								if($(parentEle+".pmtQty_"+ckInID).length>0){$(parentEle+".pmtQty_"+ckInID).on('change',function(){fbPmtUpdateTotal();}).on('keyup',function(){fbPmtUpdateTotal();});}
							});
						break;
					}
				});
			}

			//add onchange processing for payment inputs - if a transaction ID exists then DISABLE all cost creating inputs
			if(fbTxnID){
				fbPmtToggleDisabled(1);
			}else{
				fbPmtSetSelectAction();
			}
			//console.log('fbTxnID: '+fbTxnID);
			//run the payment total update immediately after loading a payment form - used by saved form reloads and potentially any default payment amounts
			$(window).on('load',function(){setTimeout(function(){fbPmtUpdateTotal();},200);}); //NOTE the payment does not reliably update when using document.ready OR without a setTimeout delay - seems input values are not yet available
			//$(document).ready(function(){setTimeout(function(){fbPmtUpdateTotal();},200);}); //NOTE the payment does not reliably update when using document.ready OR without a setTimeout delay - seems input values are not yet available

		<?php } //close payment processing functions and variables ?>

			//##############################################
			//### group resizing functions and variables ###
			//##############################################

		<?php if(!$fbOptsEncloseGroups){ //setup a dummy function if no resizing in this form ?>
			function resizeFbOptGroups(){} 
		<?php }else{ //add auto opt group item resizing so all checkbox or radio button inputs have the same height ?>
			var fbOptsEncloseGroups=new Array("<?php print implode('","',$fbOptsEncloseGroups); ?>");
			//alert(fbOptsEncloseGroups.length);
			function resizeFbOptGroups(fbGp){//console.log('resizeFbOptGroups, fbGp: '+fbGp);
				fullWidthOpts=$(".fbOpts").outerWidth(true)==$("#fbEncloseDiv").width(); //check to see if fbOpts elements are now full width (for mobile devices)
				if(typeof fbGp!='undefined' && fbGp!='init'){
					fbOptCkGroups=[];
					$(fbGp).find('.fbOptsEnclose').each(function(){//console.log('opt group found');
						fbOptCkGroups.push($(this).attr('id'));
					});
				}else{
					fbOptCkGroups=fbOptsEncloseGroups;
				}
				//if(mobileOrTabletDevice!=1){}
				for(i in fbOptCkGroups){ //console.log('group: #'+fbOptCkGroups[i]+', parent display: '+$("#"+fbOptCkGroups[i]).parent().css("display"));
					if($("#"+fbOptCkGroups[i]).parent().css("display")!="none"){
						fbOptsMaxHeight=0;
						$("#"+fbOptCkGroups[i]+" .fbOpts").each(function(){$(this).css({height:"auto"});/*console.log($(this).css('width'));*/});
						if(!fullWidthOpts){ //if opts are currently full width, allow their height to be natural since there is no multi column grid to consider
							$("#"+fbOptCkGroups[i]+" .fbOpts").each(function(){ //console.log($(this).height());
								fbOptHeight=$(this).height()+parseInt($(this).css("padding-top"))+parseInt($(this).css("padding-bottom")); //alert(fbOptHeight);
								if(fbOptHeight>fbOptsMaxHeight){fbOptsMaxHeight=fbOptHeight;}
							});//console.log('fbOptsMaxHeight: '+fbOptsMaxHeight);
							$("#"+fbOptCkGroups[i]+" .fbOpts").each(function(){$(this).css({height:fbOptsMaxHeight+"px"});});
						}
					}
				}
				//set recurring resize of fbOpts on window resize if this is the first time through the resizeFbOptsGroups function
				if(fbGp=='init'){$(window).on("resize",function(){/*alert('win resize');*/resizeFbOptGroups();});}
			}
			<?php //trigger fbOptGroup resizing in onload for normal form pages, and in doc ready if form is being loaded as an include or ajax
			if(!$fbInclude){ ?> $(window).on('load',function(){setTimeout(function(){resizeFbOptGroups('init');},200);});<?php } //11-30-23 - adding a short timeout to make sure HTML is ready to be resized
                       else{ ?>$(document).ready(function(){setTimeout(function(){resizeFbOptGroups('init');},200);}); <?php } ?>
		<?php } //end enclosing group resize functions ?>
			
			//#######################################
			//### multi-page display & validation ###
			//#######################################

			var fbDispPageTotal=<?php print $formDispPageCt; #need a default value for fbDispPageTotal for use in submissionCompletion processing below ?>;

		<?php if($formDispPageCt>1){ //add form display page controls if more than one display page available ?>
			
			//disable return key for form submission, since we DONT want to submit the form before reaching the last page
			//$(document).keypress(function(event){if(event.which=='13'){event.preventDefault();}});
         $(document).ready(function(){
            $(document).on("keydown", ":input:not(textarea)", function(event) {
               if(event.key == "Enter"||event.which=='13'){
                  event.preventDefault();
                  return false;
               }
            });
         });
			
			var fbCurDispPage=1;
			var fbPrevDispPage=1;
			var fbDispPageAnim=0;
			var fbDispPageProgress=<?php print $startProgPerc; ?>;
			
			function fbDispPageNav(dir){
				if(fbDispPageAnim==1){return;}
				if(dir=='next' && !fbDispPageValidate(fbCurDispPage)){return;} //validate if needed when moving past current page
				fbPrevDispPage=fbCurDispPage;
				switch(dir){
					case 'save': if(confirm('Are you sure you want to save your answers and complete the <?php print $formTypeTitle; ?> at a later time?')){processOpenForm('draft');} break;
					case 'prev': if(fbCurDispPage>1){fbCurDispPage--;} break;
					case 'next': if(fbCurDispPage<fbDispPageTotal){fbCurDispPage++;} break;
				}
				if(fbCurDispPage!=fbPrevDispPage){
					fbDispPageAnim=1;
					startHeight=$("#fbDispPage_"+fbPrevDispPage).height();
					$("#fbDispPage_"+fbCurDispPage).stop().css({display:'block',opacity:0,position:'relative'});//,position:'absolute',right:10000
					resizeFbOptGroups("#fbDispPage_"+fbCurDispPage);
					endHeight=$("#fbDispPage_"+fbCurDispPage).height();
					$("#fbDispPage_"+fbCurDispPage).css({display:'none',height:startHeight});//,position:'relative',right:0
					//console.log(startHeight+', '+endHeight);
					$("#fbDispPage_"+fbPrevDispPage).stop().css({display:'block',opacity:1}).animate({opacity:0},250,
						function(){
							$("#fbDispPage_"+fbPrevDispPage).css({display:'none'});
							$("#fbDispPage_"+fbCurDispPage).css({display:'block'}).animate({opacity:1,height:endHeight},250,
								function(){
									fbDispPageAnim=0;
									fbDispPageProgress=Math.ceil(100*(fbCurDispPage/fbDispPageTotal));
									$("#fbProgressBar").animate({width:fbDispPageProgress+'%'},250);
									//$("#fbProgressText").html(fbDispPageProgress+'%').animate({width:fbDispPageProgress+'%'},200);
									$("#fbProgressText").animate({width:fbDispPageProgress+'%'},{duration:250,step:function(){$(this).html(Math.ceil(100*($(this).width()/$(this).parent().width()))+'%');}});
                           $("#fbDispPage_"+fbCurDispPage).css('height',''); //reset the current section height to auto rather than fixed
								}
							);
						}
					);
               scrollToNavAware("fbEncloseDiv");
				}
				$("#formDispPageSubmit").css('display',fbCurDispPage==fbDispPageTotal?'block':'none');
				$("#formDispPageNav").css('display',fbCurDispPage<fbDispPageTotal?'block':'none');
				$(".formDispPageNavPrev").removeClass('cssBtn1 cssBtnDead').addClass(fbCurDispPage<=1?'cssBtnDead':'cssBtn1');
				$(".formDispPageNavNext").removeClass('cssBtn1 cssBtnDead').addClass(fbCurDispPage==fbDispPageTotal?'cssBtnDead':'cssBtn1');
			}
		<?php } //close multipage form nav and validation ?>
			
			//#####################################
			//### replication display functions ###
			//#####################################
			
			function fbReplicateGroup(rpGpID){ //console.log('fbReplicateGroup rpGpID: '+rpGpID);
				// ### NOTE - ADD FILE INPUT REPLICATION AS WELL [REPLICATE EMPTY INPUTS] ###
				//reset rpSignatureInit array for possible use below
				rpSignatureInit=new Array();
				//setup a record identifier for the current repGroup of inputs - make sure this group does not already exist (can be up to 100 clones per repGroup)
				rpGpNewID=""; rpSubInc=0;
				for(rpGpInc=1;rpGpInc<=99;rpGpInc++){
					if($("#r"+rpGpID+'_'+rpGpInc).length==0){
						rpGpNewID="r"+rpGpID+'_'+rpGpInc; break;
					}
				}
				//now start populating
				$('#fbGroup__'+rpGpID+'__add').append('<div id="'+rpGpNewID+'" class="fbRepResult"><div class="fbSectionReplicate"></div><div onclick="fbRemoveRepSection(\''+rpGpNewID+'\');" class="fbRepRemove">X</div></div>');
				//cycle through all input groups for this repGroup and add them to the repGroup add div
				$('.fbGroup__'+rpGpID).not('#fbGroup__'+rpGpID+'__add .fbGroup__'+rpGpID).each(function(){ //alert($(this).html());
					rpSubInc++; rpDivInner=rpGpNewID+'_'+rpSubInc;
					$('#'+rpGpNewID).append('<div id="'+rpDivInner+'"></div>');
					fbTmp=$(this).clone(); 
               //if($(fbTmp).css('display')=='none'){$(fbTmp).css('display','block');} //7-15-24 NFI - make sure duplicated sections are not hidden if initial section is
					$(fbTmp).removeClass('fbRepInputHide');
               //manipulate input names and IDs for this new group
					$(fbTmp).find('.item_rID').each(function(){ //alert($(this).attr('id'));
						//add the current replication group number to the rID for this input setup
						$(fbTmp).find('#'+$(this).attr('id')).val($(this).val()+'_'+rpGpNewID); 
						//get the order number of the current item, used to identify all inputs for this input rID
						origID='_'+$(this).attr('id').split('_')[1]+'_';
						repID=origID+rpGpNewID+'_'; //alert(origID+' - '+repID);
						origID = new RegExp(origID, 'g');
						$(fbTmp).html($(fbTmp).html().replace(origID,repID));
					});
               //also update the replication rID ordering hidden input
               $(fbTmp).find('.item_rID_order').each(function(){
                  $(this).attr('id',$(this).attr('id')+'_'+rpGpNewID);
                  $(this).attr('name',$(this).attr('name')+'_'+rpGpNewID);
               });
					//clear any input values in the newly cloned inputs - if there is preset text, use that as default (1/4/22 HODAG)
					//$(fbTmp).find(':input')/*.removeClass('condCheckBound')*/.not(':button, [type=hidden]').prop('checked',false).not(':radio, :checkbox').val('');//.prop('selected',false)
					$(fbTmp).find(':input')/*.removeClass('condCheckBound')*/.not(':button, [type=hidden]').prop('checked',false).not(':radio, :checkbox').each(function(){
						$(this).val($(this).data('preset')?$(this).data('preset'):'');
					});
               //3-12-26 NFI mileage add-stops -> if a DOM element within the .fbTitle is found with the .fbRepInc class, assume this should be an incrementing value
               $(fbTmp).find('.fbTitle .fbRepInc').each(function(){
                  curVal=parseInt($(this).html())+rpGpInc;
                  $(this).html(curVal);
               });
					//reset any conditionals - these will be hidden since all selections/options have been reset
					//ONLY do this IF the conditional control is ALSO part of this replication group - otherwise assume the visibility is controlled OUTSIDE the replication and follow whatever the display settings are on the original elements
					if($(fbTmp).hasClass('fbConditional')){
						myRepGroup='fbGroup__'+($(fbTmp).attr('class').split('fbGroup__')[1].split(' ')[0]);
						condControlID='fbRowContainer_'+($(fbTmp).attr('class').split('fbCond__')[1].split('__')[0]);
						if($("#"+condControlID).hasClass(myRepGroup)){$(fbTmp).css({display:'none'});} //console.log(condControlID+', '+myRepGroup+', '+controlInRep);
					}
					//update row and item container IDs - add fbRep classes to indentify these elements as replicated and which replication group
					//if($(fbTmp).attr('id').indexOf('fbRowContainer_')!=-1){$(fbTmp).attr('id',$(fbTmp).attr('id')+'_'+rpGpNewID);$(fbTmp).addClass('fbRep').addClass('fbRep_'+rpGpNewID+'_');}
					$(fbTmp).attr('id',$(fbTmp).attr('id')+'_'+rpGpNewID).addClass('fbRep').addClass('fbRep_'+rpGpNewID);
					//$(fbTmp).attr('id',$(fbTmp).attr('id')+'_'+rpGpNewID).addClass('fbRep').addClass('fbRep_'+rpGpNewID+'_');
					//$(fbTmp).attr('id',$(fbTmp).attr('id')+'_'+rpGpNewID).addClass('fbRep').data('fbRepGp',rpGpNewID); console.log('id: '+$(fbTmp).attr('id')+', fbRepGp: '+$(fbTmp).data('fbRepGp'));
					$(fbTmp).find('.fbItemContainer').each(function(){$(this).attr('id',$(this).attr('id')+'_'+rpGpNewID);});
					//if the current replicated item is a finger signature, clear its content and capture its ID for instantiation below
					if($(fbTmp).html().indexOf('fSign_')!==-1){ //console.log(repID+',fSign'+repID);
						rpSignatureInit.push(repID);
						$(fbTmp).find("#fSign"+repID).html('');
					}
					//add the newly replicated content to the replicate display div
					$('#'+rpDivInner).append(fbTmp);
					//instantiate any finger signatures or sketches
					while(rpSignatureInit.length>0){
						newVal=rpSignatureInit.pop();
						jSignProcess("init","fSign"+newVal,"");
						$("#fSign"+newVal).on("change", function(e){ //console.log($(this).attr('id'));
							mID=$(this).attr('id');
							pID=mID.replace('fSign',''); //console.log(mID+', '+pID);
							jSignProcess("strokesave",mID,pID);
						});
					}
					//update selection actions for any replicated payment inputs - 1/4/22 HODAG
					if($("#fbPmtTotal").length>0/*typeof fbPmtUpdateTotal == 'function'*/){fbPmtSetSelectAction('#'+rpDivInner);}
				});
				setConditionalChecks(rpGpNewID); //add conditional trigger checks for the newly cloned inputs
			}
			
			function fbRemoveRepSection(rpGpRemoveID){//console.log('fbRemoveRepSection rpGpRemoveID: '+rpGpRemoveID);
				if(confirm("Are you sure you want to remove these inputs?")){
					$("#"+rpGpRemoveID).remove();
					//update order total to account for any removed payment inputs - 1/4/22 HODAG
					if($("#fbPmtTotal").length>0/*typeof fbPmtUpdateTotal == 'function'*/){fbPmtUpdateTotal();}
               //allow possible custom functions to run - 10-13-26 NOPAIN
               if(typeof fbRemoveRepSectionCustom == 'function'){fbRemoveRepSectionCustom(rpGpRemoveID);}
				}
			}
			
			//#####################################
			//### conditional display functions ###
			//#####################################
		
			function updateConditionalElements(curRecID,curRepGp,curOptStart,curOptEnd,curSelect){ //console.log('updateConditionalElements, '+curRecID+', '+curRepGp+', '+curOptStart+', '+curOptEnd+', '+curSelect);
				//reset local array to hold any additional sub conditional checks
				var subConditionalChecksToDo=new Array(); var conditionalResizeToDo=new Array(); 
				classItemVisible=0; refClassTemplate=".fbCond__"+curRecID+"__[INC]"+(curRepGp?'.fbRep_'+curRepGp:':not(.fbRep)'); //if(curRepGp){console.log(refClass);}
				//iterate over all options for this radio group or select list and update any conditional display classes
				for(i=curOptStart;i<=curOptEnd;i++){ //console.log("checking .fbCond__"+curRecID+"__"+i);
					refClass=refClassTemplate.replace('[INC]',i);//".fbCond__"+curRecID+"__"+i+(curRepGp?'.fbRep_'+curRepGp:':not(.fbRep)'); //if(curRepGp){console.log(refClass);}
					if($(refClass).length>0){ //console.log('found: '+refClass+', i: '+i+', curSelect: '+curSelect); //update the display if any elements with this class are found
                  //9-4-23 NFI - multi-conditional display opts
                  $(refClass).each(function(){ 
                     eleDisp='none'; //default to hidden unless some conditional display match is found
                     ckCondClasses=$(this).attr('class').split(' '); //console.log(ckCondClasses); //gather ALL conditionals attached to the current input and test to see if any match for visibility
                     for(cls in ckCondClasses){
                        if(ckCondClasses[cls].indexOf('fbCond__')==0){ //console.log(ckCondClasses[cls]);
                        clsCk=ckCondClasses[cls].split('__'); //console.log(clsCk[1]+' - '+clsCk[2]);
                        if(clsCk[1]==curRecID && curSelect==clsCk[2]){eleDisp='';classItemVisible=1;} //match against the current checkbox or radio selection if it is visible
                        else{//otherwise search for the current conditional input item to see if it is selected, and this item should be visible
                           refCk='#'+$("#_"+clsCk[1]).val()+(curRepGp?curRepGp+'_':''); refCk2=refCk+clsCk[2]; //console.log(refCk); console.log(refCk2);
                           if($(refCk).is("select") && $(refCk)[0].selectedIndex==clsCk[2]){eleDisp='';}
                           if(($(refCk2).is("input:radio") || $(refCk2).is("input:checkbox")) && $(refCk2).prop('checked')==true){eleDisp='';}
                        }
                     }}
                     //console.log('eleDisp: '+eleDisp+' for item: '+$(this).attr('id'));
                     //update element enclosing conditional div display
                     //$(refClass).css('display',(curSelect==i?'':'none')); //don't need to indicate 'block' here since display:none is set inline above - this way both block and inline elements can be conditional
                     $(this).css('display',eleDisp); //don't need to indicate 'block' here since display:none is set inline above - this way both block and inline elements can be conditional
                     //reset the conditional input values if this conditional div is being hidden - will only apply to visible elements (must do this first before hiding the div)
                     if(eleDisp=='none'){
                        //$(refClass).find(':input:not([type=hidden])').each(function(){ //alert($(this).get(0).tagName+', '+$(this).attr('id'));
                        $(this).find(':input').not(':button, [type=hidden]').each(function(){ //console.log($(this).get(0).tagName+', '+$(this).attr('id'));
                           subOptStart=0;subOptEnd=0;
                           if($(this).is("input:radio")||$(this).is("input:checkbox")){ //explicit type checking for checked items
                              $(this).prop('checked',false);
                              subOptStart=subOptEnd=$(this).attr('id').split('_').pop();//[2]; //check to see if there are any sub conditionals for this particular radio button or checkbox
                           }else{ //assume all other inputs have user added or selected values
                              $(this).val($(this).data('preset')?$(this).data('preset'):'');
                              if($(this).is("select")){subOptStart=1;subOptEnd=$("#"+$(this).attr('id')+" > option").length-1;}
                           } 
                           //if this input element may have its own conditional children, hide and reset all of them as well as needed
                           if(subOptStart>0 && subOptEnd>0){ //console.log('recordID: #rID_'+$(this).attr('id').split('_')[1]+'_');
                              subRecID=$('#rID_'+$(this).attr('id').split('_')[1]+'_').val(); 
                              subRepGrp=$(this).attr('id').indexOf('_r')!=-1?'r'+$(this).attr('id').split('_r')[1].split('_',2).join('_'):'';
                              //console.log('subConditionalChecksToDo: '+subRecID+' - '+subRepGrp+' - '+subOptStart+' - '+subOptEnd+' - 0');
                              subConditionalChecksToDo.push([subRecID,subRepGrp,subOptStart,subOptEnd,0]);
                           }
                        });
                     }else{
                        //classItemVisible=1; //if there items that are now visible 
                        $(this).find('.fbFingerSignature').each(function(){jSignInit($(this).attr('id'));});
                     }
                  });//close refClass each loop
                  //if(classItemVisible){conditionalResizeToDo.push(refClass);} //add this element group for resize checking below IF there is at least one visible input group found above with this class 
					}
				}
				//check for any potential resize elements (actual check for element candidates for resizing will be done in the resizeFbOptGroups function)
				//if(conditionalResizeToDo.length>0){
            //   for(rsz in conditionalResizeToDo){resizeFbOptGroups(conditionalResizeToDo[rsz]);}
				//}
            //NOTE - we should ONLY need to resize THE ACTUAL CURRENT ACTIVE SELECTION FOR THIS LOOP - I dont think this needs to be updated/checked for every other class found in the refClass loop above
            if(classItemVisible){resizeFbOptGroups(refClassTemplate.replace('[INC]',curSelect));}
				//return any additional sub conditional checks that need to be performed
				return subConditionalChecksToDo; 
			}
		
			function updateConditionalDisplay(ref){//console.log('updateConditionalDisplay, ref.id: '+ref.attr('id'));
				//first update the current select immediate conditional children
				curRecID=$('#rID_'+ref.attr('id').split('_')[1]+'_').val(); //checkboxes have sub-order value in the ID as well as overall input group order
				curRepGrp=ref.attr('id').indexOf('_r')!=-1?'r'+ref.attr('id').split('_r')[1].split('_',2).join('_'):'';
				//console.log('updateConditionalDisplay: '+curRecID+', '+curRepGrp+", #rID"+ref.attr('name')+', '+ref.attr('id')+', '+'#rID_'+ref.attr('id').split('_')[1]+'_');
				curSelect=''; curOptStart=1; curOptEnd=1; //get the record ID reference for this select list or radio group and reset curSelect and curOptCt variables
				//route according to current input type
				if(ref.is("input:radio")){//alert('radio button');
					//curSelect=ref.attr('id').split('_')[2]; //only selected radio buttons will ever get here, so just grab the ID if the current element 
					curSelect=$("[name='"+ref.attr('name')+"']:checked").attr('id').split('_').pop();//[2];
					curOptEnd=$("[name='"+ref.attr('name')+"']").length;
				}else if(ref.is("input:checkbox")){//alert('checkbox'); 
					curSelect=ref.prop('checked')==false?0:ref.attr('id').split('_').pop();//[2]; //checkboxes only toggle themselves since each checkbox is independent
					curOptStart=curOptEnd=ref.attr('id').split('_').pop();//[2];
				}else if(ref.is("select")){//alert('select list');
					curSelect=ref[0].selectedIndex;
					curOptEnd=$("#"+ref.attr('id')+" > option").length-1;
				}
				//setup array to hold all conditional checks to do - this may be updated to check for sub conditionals as well
				//console.log(curRecID+' - '+curRepGrp+' - '+curOptStart+' - '+curOptEnd+' - '+curSelect);
				var allConditionalChecksToDo=new Array([curRecID,curRepGrp,curOptStart,curOptEnd,curSelect]);
				//iterate over the allConditionalChecksToDo array until it is empty
				while(allConditionalChecksToDo.length>0){
					curCondVars=allConditionalChecksToDo.pop();
					newCondChecks=updateConditionalElements(curCondVars[0],curCondVars[1],curCondVars[2],curCondVars[3],curCondVars[4]);
					allConditionalChecksToDo=allConditionalChecksToDo.concat(newCondChecks); //add any possible newly returned sub conditional checks to the array
				}
				//update payments if needed - total might have changed with hiding/clearing of some options
				if($("#fbPmtTotal").length>0/*typeof fbPmtUpdateTotal == 'function'*/){fbPmtUpdateTotal();}
			}
			
			function setConditionalChecks(rpGpID){//console.log('setConditionalChecks, rpGpID: '+rpGpID);
				//add conditional trigger checks for radio groups and select lists and single checkbox opts under the specified parent element
				parentEle=typeof rpGpID=='undefined'?"#fbPageContainerDiv":"#"+rpGpID;
				$(parentEle+" input:radio, "+parentEle+" select, "+parentEle+" input:checkbox").on("change",function(){updateConditionalDisplay($(this));});
			}
			setConditionalChecks(); //set initial conditional trigger checks for all input elements
		
         <?php 
         $notDef=accessData('formBuilderAutosaveNotDefault')?1:0;
         $fmUseAutosave=accessData('formBuilderAutosave') && (($notDef && $pData['doAutosave']) || (!$notDef && !$pData['noAutosave']))?1:0; #error_log('fmUseAutosave: '.$fmUseAutosave);
         $fmAutoSaveActive=$fmUseAutosave && !$pData['altDB'] && (!$rData || $rData['draft'])?1:0; #error_log('fmAutoSaveActive: '.$fmAutoSaveActive); ?>
			var fbUnsavedEdits=0; //used in some situations where the user should be alerted to unsaved form alterations when attempting to leave the form - setup for NFI employee portal
			var fbTrackUnsavedEdits=<?php print $fbUnsavedAlert||$pData['unsavedAlert']||$fmAutoSaveActive?1:0; //include the unsaved changes setup code if specifically requested for an enclosing script - NFI Portal ?>;
         if(fbTrackUnsavedEdits){
            //$("#fbEncloseDiv").on('change', ':input', function() { 
            $("#fbEncloseDiv :input").not('.empJobSearchInput').on('change', function() { // :input should return all input elements
               fbUnsavedEdits=1;//console.log("input changed, fbUnsavedEdits=1");
            }).on('keyup', function() { // :input should return all input elements
               fbUnsavedEdits=1;//console.log("input keyup, fbUnsavedEdits=1"); 
            }); 
         }

			<?php
			//setup autosave for new or previously saved-as-draft forms - this is NOT AVAILABLE for editing previously submitted forms - 2-14-22 NFI
			if($fmAutoSaveActive){ //error_log('allow autosave'); ?>
			function fbRunAutoSave(){//console.log('fbRunAutoSave called, fbUnsavedEdits: '+fbUnsavedEdits);
            if($('#fbForm').length==0){clearInterval(fbAutoSaveInt);/*console.log('form is gone');*/}
            else if(fbActiveProcess('check')){/*console.log('no autosave');*/return;} //if a form process is already running don't continue
				else if(!fbTrackUnsavedEdits||fbUnsavedEdits==1){/*console.log('continue to autosave');*/fbUnsavedEdits=0;processOpenForm('autosave');} //auto save if unsaved edits exist
			}
			if(typeof fbAutoSaveInt !='undefined'){clearInterval(fbAutoSaveInt);}
			var fbAutoSaveInt=setInterval(fbRunAutoSave,<?php print (floatval(accessData('formBuilderAutosave'))*60)*1000; //convert minutes to milliseconds ?>);
			<?php } ?>
			
			//####################################
			//### quiz functions and variables ###
			//####################################
			
			<?php //6-16-22 - remove the txt entries from the fbAnswerValues array - the txt value is not needed for javascript, and could mess up the JSON encoding with single quote characters or line breaks
			$fbAnswerValuesJS=array();
			if($pData['quiz'] && $fbAnswerValues){foreach($fbAnswerValues as $k => $v){unset($v['txt']);$fbAnswerValuesJS[$k]=$v;}}
			?>
			
			var fbIsQuiz=<?php print $pData['quiz'] && $fbAnswerValuesJS?1:0; ?>;
			var fbQuizCorRatio=<?php print $pData['qCorrectReq']?$pData['qCorrectReq']:0; ?>;
			var fbQuizFailHilight='<?php print !$pData['qFailHilight']?'':(strpos($pData['qFailHilight'],'Selection')!==false?'select':(strpos($pData['qFailHilight'],'Submission')!==false?'submit':'never')); #'Never','On Answer Selection','On Submission Failure' ?>';
			var fbQuizCorAns=JSON.parse('<?php print json_encode($fbAnswerValuesJS); ?>');
			var fbQuizRatioTrack=0; //per-answer tracking of correct answer ratio - may be used at some point
			var fbQuizFailMsg="<?php print !$pData['qFailMessage']?'':str_replace('"','',nl2br($pData['qFailMessage'])); ?>";
         var fbQuizAnsTrack={};
			
			function fbQuizItemProcess(qRt,qCurItm,qHilightItm){
				itmCor=0; itmAnsTrack=[];
				//check for selection based on input type
				switch(fbQuizCorAns[qCurItm]['type']){
					case 'radio':
						itmCor=fbQuizCorAns[qCurItm].hasOwnProperty('_'+$("input[name="+qCurItm+"]:checked").val())?1:0;
                  itmAnsTrack.push($("input[name="+qCurItm+"]:checked").val());
					break;
					case 'checkbox':
                  //this will be incorrect until all applicable checkboxes have been checked
						itmCheckTotal=0; itmCorCt=0;
						$("#fbOptsEnclose"+qCurItm+" input:checked").each(function(){itmCheckTotal++; //console.log('checked: _'+$(this).val());
							if(fbQuizCorAns[qCurItm].hasOwnProperty('_'+$(this).val())){itmCorCt++; /*console.log('correct: _'+$(this).val());*/}
                     itmAnsTrack.push($(this).val());
						});
                  //corAnsCt=(Object.keys(fbQuizCorAns[qCurItm]).length)-1; //DONT simply use the length of the resultant object - this could be changed if other entries are added for some reason - use a key identifier instead
                  corAnsCt=0; ansKeys=Object.keys(fbQuizCorAns[qCurItm]); 
                  for(ck in ansKeys){if(ansKeys[ck].indexOf('_')!=-1){corAnsCt+=1;}} 
                  itmCor=itmCorCt==itmCheckTotal && itmCorCt==corAnsCt?1:0; 
						//console.log('itmCheckTotal: '+itmCheckTotal+', corAnsCt: '+corAnsCt+', itmCorCt: '+itmCorCt+', itmCor: '+itmCor);
                  if(!itmCor && qRt!='submit'){qRt='nohilight';} //only show highlight on submit, since we dont want to hilight an error if more than one checkbox should be checked, making it seem like the current one is wrong
					break;
					case 'select':
						itmCor=fbQuizCorAns[qCurItm].hasOwnProperty('_'+$("select[name="+qCurItm+"]").prop('selectedIndex'))?1:0;
                  itmAnsTrack.push($("select[name="+qCurItm+"]").prop('selectedIndex'));
					break;
				}
				//process hilight if requested
				if(fbQuizFailHilight!='' && fbQuizFailHilight!='never'){
					fbDivRef=$("#rID"+qCurItm).parent().parent();
					fbDivRef.removeClass('fbDivAlert');
					if(!itmCor && (qRt=='submit' || (qRt=='select' && fbQuizFailHilight=='select' && qHilightItm==1))){
						fbDivRef.addClass('fbDivAlert');
					}
				}
            //add answer tracking if processing a submission
            if(qRt=='submit'){fbQuizAnsTrack[qCurItm]=itmAnsTrack;}
				return itmCor;
			}
			
			function fbQuizProcess(qRt,qCurItm){
				if(fbIsQuiz==0){return true;}
				if(typeof qCurItm=='undefined'){qCurItm=0;}
				if(qCurItm){fbQuizItemProcess(qRt,qCurItm,1);}
				//process all hilights and/or ratio tracking
				if(qRt=='submit'||fbQuizRatioTrack==1){
					allQs=Object.keys(fbQuizCorAns).length; //console.log('allQs: '+allQs);
					if(allQs==0){return true;} correctQs=0;
					$.each(fbQuizCorAns,function(qItmID,qItmAns){
						correctQs+=fbQuizItemProcess(qRt,qItmID);
					});
					qAnsRatio=Math.ceil((correctQs/allQs)*100); //console.log('correct: '+correctQs+', cur ratio: '+qAnsRatio+', req ratio: '+fbQuizCorRatio);
					if(qRt=='submit' && fbQuizCorRatio>0 && qAnsRatio<fbQuizCorRatio){ //alert the user if not enough correct answers
						alert(fbQuizFailMsg?fbQuizFailMsg:"You must have "+fbQuizCorRatio+"% correct answers before submitting this quiz.\nYou currently have "+qAnsRatio+"% correct. Please review your answers.");
                  //save failed submission answers if tracking
                  for(i in fbQuizAnsTrack){ //console.log(i); console.log(fbQuizAnsTrack[i]);
                     if($("#"+i+"_atk").length>0){
                        initVal=$("#"+i+"_atk").val();
                        $("#"+i+"_atk").val(initVal+(initVal?'|':'')+fbQuizAnsTrack[i].join(','));
                     }
                  }
						return false;
					}else{
						$("#fbQuizScore").val(allQs+'|'+correctQs+'|'+qAnsRatio);
					}
				}
				return true;
			}
			
			//add onchange processing for test inputs
			$.each(fbQuizCorAns,function(qItmID,qItmAns){ //console.log(qItmID+': '+Object.keys(qItmAns)); //$("input[name=inputName]:radio")
				switch(qItmAns['type']){
					case 'radio':
						$("input[name="+qItmID+"]:radio").on('change',function(){ //console.log('changed item: '+qItmID+', select val: '+$(this).val()+', answer is: '+(fbQuizCorAns[qItmID].hasOwnProperty('_'+$(this).val())?'correct':'incorrect'));
							fbQuizProcess('select',qItmID);
						});
					break;
					case 'checkbox':
						$("#fbOptsEnclose"+qItmID+" input:checkbox").on('change',function(){ //console.log('changed item: '+qItmID+', select val: '+$(this).val()+', answer is: '+(fbQuizCorAns[qItmID].hasOwnProperty('_'+$(this).val())?'correct':'incorrect'));
							fbQuizProcess('select',qItmID);
						});
					break;
					case 'select':
						$("select[name="+qItmID+"]").on('change',function(){ //console.log('changed item: '+qItmID+', select val: '+$(this).val()+', answer is: '+(fbQuizCorAns[qItmID].hasOwnProperty('_'+$(this).prop('selectedIndex'))?'correct':'incorrect'));
							fbQuizProcess('select',qItmID);
						});
					break;
				}
			});

			//##########################################
			//### validation functions and variables ###
			//##########################################
			
			var phPrevStrs={};
			var phDashLocs=[3,6];

         //11-14-23 - number inputs are now type=number, so this test is not needed
         function fbNumInputWatch(e){
            e = e || window.event;
            var charCode = (typeof e.which == "undefined") ? e.keyCode : e.which;
            var charStr = String.fromCharCode(charCode);
            if(charStr!='-' && !charStr.match(/^[0-9]*\.?[0-9]*$/)){e.preventDefault();} //9-11-23 - allow negative numbers
         }

			function fbPhoneInputWatch(itmID){ //console.log($("#"+itmID).val());
				if(!phPrevStrs[itmID]){phPrevStrs[itmID]="";}
				phCurStr=phVal=$("#"+itmID).val();
				phVal = phVal.replace(/\D/g,'').split(""); //console.log(phVal);
				phNewStr=""; 
				for(i=0;i<phVal.length;i++){
					if(i>9){break;}
					phNewStr+=phVal[i];
					if((phDashLocs.indexOf(i+1)!=-1) && ((i+1)<phVal.length||phPrevStrs[itmID].length<=phCurStr.length)){phNewStr+='-';}
				} 
				$("#"+itmID).val(phNewStr);
				phPrevStrs[itmID]=phNewStr;
			}

			function fbPhoneValidate(phone){//console.log(phone);
				pNum=phone.split('-');//console.log(pNum);
				return pNum!="" && pNum.length==3 && pNum[0].length==3 && pNum[1].length==3 && pNum[2].length==4?true:false;
			}
			
			function fbEmailValidate(email){ 
				//updated 9-25-21 for HODAG
				//https://www.simplilearn.com/tutorials/javascript-tutorial/email-validation-in-javascript
				if(email.indexOf('.')==-1){return false;}
				if(email.indexOf('@')==-1){return false;}
				var validRegex = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$/;
				return validRegex.test(email);
				//https://www.w3resource.com/javascript/form/email-validation.php
				//if (/^\w+([\.-]?\w+)*@\w+([\.-]?\w+)*(\.\w{1,40})+$/.test(email)){return true;}
				//return false;
			}
			
			function fbDispPageValidate(curPg){//console.log('fbDispPageValidate'); console.log(fbValidateConfig.fbValidateGroups['gp'+curPg]);
				if(fbValidateConfig.fbValidateGroups['gp'+curPg]){
					for(i in fbValidateConfig.fbValidateGroups['gp'+curPg]){//console.log(fbValidateConfig.fbValidateGroups['gp'+curPg][i]);
						curValidation=fbValidateConfig.fbValidateGroups['gp'+curPg][i]; validateFail=0; focusID=''; //console.log(curValidation['ck']);
						ckLoop=curValidation['rep']?30:0; //if this input is part of a repGroup, loop through 30 potential replications of this input - break the loop if a match isnt found
						for(ii=0;ii<=ckLoop;ii++){ 
							//only add replication values to the ID reference when ii > 0 (0==original input)
							ckRep=(ii==0?'':'r'+curValidation['rep']+'_'+ii+'_');//replication ID additional value
							ckRef=(curValidation['ck']=='radioGroup'?'input[name="':'#')+curValidation['id']+ckRep+(curValidation['ck']=='radioGroup'?'"]':'');
							//console.log('ckRef: '+ckRef); if($(ckRef).length==0){console.log('input doesnt exist');}else{console.log('offsetHeight: '+$(ckRef)[0].offsetHeight);}
							if($(ckRef).length==0||$(ckRef)[0].offsetHeight==0){break;} //exit the for loop and skip validation on missing or hidden inputs - http://davidwalsh.name/offsetheight-visibility
							//if item is visible, validate per type
							switch(curValidation['ck']){
								case 'req':
                           nonZeroReq=/*$(ckRef).attr('type')=='number' && */$(ckRef).data('nonzero')?1:0;
									if(!$(ckRef).val()||(nonZeroReq && parseFloat($(ckRef).val())==0)){validateFail=1;focusID=ckRef;}
								break;
								case "int":
								case 'float':
								case "alpha":
									if(ckVal=$(ckRef).val()){
										if((curValidation['ck']=='int'&&ckVal.search("[^0-9]")>=0) || (curValidation['ck']=='float'&&ckVal.search("[^0-9\.\-]")>=0) || (curValidation['ck']=='alpha'&&ckVal.search("[^A-Za-z]")>=0)){validateFail=1;focusID=ckRef;}
									}
								break;
								case 'checked':
									if(!$(ckRef).prop('checked')){validateFail=1;focusID=/*$(ckRef+'-wrap').length>0?ckRef+'-wrap':*/ckRef;}
								break;
								case 'radioGroup':
									if(!$(ckRef+':checked').val()){validateFail=1;focusID='#'+curValidation['id']+ckRep+'1';}//need to construct a focus ID value for radioGroups since validation is done via name attribute
								break;
								case 'email': 
									ckVal=$(ckRef).val();
									if(ckVal && !fbEmailValidate(ckVal)){ 
										validateFail=1;focusID=ckRef;
									}else if(ckRef.indexOf('_confirm')!=-1){
										ckVal2=$(ckRef.replace('_confirm','')).val();
										if(ckVal!=ckVal2){
											validateFail=1;focusID=ckRef;curValidation['msg']='Your email addresses do not match';
										}
									}
								break;
								case 'phone': 
									ckVal=$(ckRef).val();
									if(ckVal && !fbPhoneValidate(ckVal)){validateFail=1;focusID=ckRef;}
								break;
							}
							if(validateFail){//console.log('focusID: '+focusID);
								alert(curValidation['msg']); $(focusID).focus(); return false;
							}
						} //close replicate check loop
					}
				}
				return true;
			}

			$(document).ready(function(){
				//make sure all necessary fields have been completed
				function fbValidConfigProto(){
					this.fbValidateGroups=new Object();
					this.fbValidateAdd=fbAddValidation;
				}
				function fbAddValidation(pgGroup,itmID,valCk,errMsg,rpGrp){//console.log(itmID);
					if(!this.fbValidateGroups['gp'+pgGroup]){this.fbValidateGroups['gp'+pgGroup]=new Array();}
					this.fbValidateGroups['gp'+pgGroup].push({'id':itmID,'ck':valCk,'msg':errMsg,'rep':rpGrp});
				}
				fbValidateConfig=new fbValidConfigProto();
				<?php print $validations; //add validation for required inputs ?>
				
				//$("#fbForm")[0].onsubmit=function(){return completeSubmission();} //add validation processing 
				$("#fbForm")[0].onsubmit=function(){return processOpenForm('submit');} //force return key use to take the same process as clicking the submit button, starting with processOpenForm()

			});

			//##########################################
			//### submission functions and variables ###
			//##########################################
			
			var iFrameSubmit=<?php print $fbIframeSubmit?1:0; ?>; //whether or not to always submit via the iframe
			var onSub=0;
			var fbSaveDir=''; //fbSaveDir used in drag and drop uploads processing
         var fbProcessing=0; //set below by fbActiveProcess()
         var recapVers='<?php print $recapVers; ?>';
			
			function toggleSubmissionIndicators(dir,altSave){//console.log('toggleSubmissionIndicators, dir: '+dir);
				if(dir=='show'){ //if saving as draft and submitting via the iframe, update the submission buttons
               if(altSave){$(".cSaving .fbSubmitting div").html(altSave=='autosave'?'Autosaving':'Saving Draft');} //cSaving fbSubmit" style="display:none;"><div class="fbSubmitting"><div>
					$(".cSubmit").css('display','none'); $("."+(altSave?'cSaving':'cSubmitting')).css('display','block');
				}else{
					$(".cSubmit").css('display','block'); $(".cSubmitting").css('display','none'); $(".cSaving").css('display','none');
				}
			}

         function fbActiveProcess(dir){ //console.log('fbActiveProcess, dir: '+dir+', fbProcessing: '+fbProcessing);
            switch(dir){
               case 'set': fbProcessing=1; break;
               case 'clear': fbProcessing=0; break;
               case 'check': return fbProcessing; break;
            }
         }

         function fbMultiFileUploadPrep(step,dir){//console.log('fbMultiFileUploadPrep, step: '+step+', dir: '+dir);
            if($("#fbu_enclose").length==0){return false;} //retun immediately if no multifile upload available
            //if(fbActiveProcess('check')){return false;} //dont continue if an active process exists - DONT CHECK HERE - this will already be set by the time this function is called
            switch(step){
               case 1: 
                  //if no multifile uploading required or it is complete, return false 
                  if((dir!='draft' && dir!='submit') || $("#fbuMultiFileUploadComplete").val()=="1"){return false;} 
                  if(($("#fbu_uploadFileList").length==0 || $("#fbu_uploadFileList").html()=="") && ($("#fbu_uploadFileGrid").length==0 || $("#fbu_uploadFileGrid").html()=="")){return false;} 
                  fbSaveDir=dir; //save the current dir argument for reuse when we return from the multi-file upload process
                  triggerMultiFileUpload('fbu'); //console.log('upload process started, return true');
                  return true;
               break;
               case 2: //console.log('fbSaveDir: '+fbSaveDir);console.log('fbuMultiFileUploads: '+$("#fbuMultiFileUploads").val());
                  if(dir=='fail'){
                     fbActiveProcess('clear'); toggleSubmissionIndicators('hide');
							if(fbSaveDir=='submit' && recapVers!=''/*typeof grecaptcha!="undefined"*/){grecaptcha.reset();} 
                     fbSaveDir="";
                  }else{
                     if(fbSaveDir=='submit'){completeSubmission(3,'valid');}
                     else{processOpenForm(fbSaveDir,1);}
                  }
               break;
            } 
         }
			
			function processOpenForm(dir,noActiveCk){ //console.log('processOpenForm, dir: '+dir);  // ### UPDATED FOR JQUERY 3.5 ### //
            activeCk=typeof noActiveCk=='undefined'||noActiveCk!=1?1:0;
            if(activeCk && fbActiveProcess('check')){return false;} //dont continue if an active process exists
				<?php if($customProcess){fb_custom_process('processOpenFormJS');} //used by NFI ?>
				if(dir=='delete'){
					if(confirm("Are you sure you want to delete this form?")){
						$.post("/content/pages/forms.php",{fPrc:'delete',rID:<?php print $rData['id']?$rData['id']:0; ?>},function(retMsg){
							if(retMsg.indexOf('Error')!=-1){
								alert(retMsg); 
							}else{
								$(".fbNoticeAlert").css({'display':'none'}); //remove any possible notice alerts outside the fbPageContainerDiv (NFI)
								$("#fbIframeAlertContainer").css({'display':'none'}); 
								$("#fbPageContainerDiv").html('<div class="fbSuccessAlert">'+retMsg+'</div>'); 
								//check for custom post process function - setup for NFI, also used in iFrame submission
								if(typeof fbIframeResultPostProcessCustom === "function"){fbIframeResultPostProcessCustom(1,'delete','<?php print $rData['formID']; ?>','<?php print $rData['pswd']; ?>','','');}
							}
						});
					}
					return false;
				}
                               
            //1-14-24 - this step covers a safari issue with hanging onto server connections, and not allowing a form to be submitted - NEEDED?
            //if(dir=='submit'||dir=='draft'){
            //   $.ajax({async:false, url:"/_libs/close_connection.php", success:function(){}, error: function(){}});
            //}

            //8-31-25 NFI - capture and finger signature or sketch canvas dimensions
            $('.fbFingerSignature').each(function(){jSignProcess("submit",$(this).attr('id'));});
            
            //2-23-23 add an initial form password value if one is not already set done here to prevent new init passwords being generated after a form is submitted and the user clicks the browser back button
            //The fbInitPwd input value should persist in this case IF the browser is retaining user input data generally when back button is used (Chrome)
            if($("#fbInitPwd").val()==""){$("#fbInitPwd").val('<?php print $fPwd?'':($fbInitPwd?$fbInitPwd:fbGeneratePassword());?>');}

				//4-26-22 - don't allow iframe form submission if this is a PayPal or Stripe payment form - because iFrameSubmit==1 the default action should be iframe submission
				if(dir=='submit' && iFrameSubmit==1 && $("#fbPmtForm").length>0){
					noIframe=$("#fbPmtMethod").val()=="pp"||$("#fbPmtMethod").val()=="stripe"?1:0;
					$("#fbForm").attr({"target":noIframe?"_self":"fbFormIframe"});
					$("#fbIframeSubmit").val(noIframe?0:1);
				}
				$("#fbIframeAutoSaving").val(dir=='autosave'?1:0); //update the fbIframeAutoSaving value, used in the receiving script iframe processing - 2-14-22
				$("#fPrc").val(dir=='autosave'?'draft':dir); //set appropriate processing value - autosave processing saves as a draft - ONLY IF working on a new form, but NOT a previous submission edit
				if((dir=='submit'||dir=='draft') && iFrameSubmit==1){$("#fbIframeAlertContainer").css('visibility','hidden');} //dont change this to display:none or the form may jerk upwards if previously populated by iframe form submissions
				if(dir=='submit'){completeSubmission();return false;/*$("#fbForm").trigger("submit");return;*/} //for regular submission move onto the completeSubmission function to process validations, recaptcha, and submit
				if(dir=='print'||dir=='pdf'||dir=='autosave'){ 
					if(dir!='autosave'){savePswd=$("#fPwd").val(); $("#fPwd").val('');} //remove password so live values are used for pdf and print output
               if(dir=='autosave'){$("#fbForm input[type=file]").each(function(){$(this).prop('disabled',true);/*console.log('disabled '+$(this).attr('id'));*/})} //DONT include any file uploads in autosave
					saveTarget=$("#fbForm").attr("target"); $("#fbForm").attr({"target":"fbFormIframe"}); //divert and submit the form to the iframe
				}
            if(dir=='pdf'){ //for pdf output, setup a timeout for the save as PDF button to animate for a couple seconds while the PDF is being generated by the server
					$(".fbSavePdfBtn").html('Processing').addClass('cssBtnDead').removeClass('cssBtn3');
					setTimeout(function(){$(".fbSavePdfBtn").html('Save As PDF').removeClass('cssBtnDead').addClass('cssBtn3');fbActiveProcess('clear');},2500); //also clear active process after timeout period, even though PDF may not actually be complete
				}
            fbActiveProcess('set'); //set the submission process to active - will be reset in completion iframe or pdf timeout
				if(dir=='draft'||dir=='autosave'){toggleSubmissionIndicators('show',dir);} //update the submission buttons - will be reset in completion iframe
				if(dir=='draft'&&fbMultiFileUploadPrep(1,dir)){return false;} //if processing a draft save and a fbMultiFileUploadPrep process has started, there is upload processing happening so exit the submission processing here
				$("#submitBtn").remove(); //remove submit button to help avoid double submissions using return keys - most important for payment forms (regular submissions remove this button AFTER validation below)
				$("#fbForm")[0].submit(); //directly calls the form DOM element, bypassing the onsubmit (for pdf, print and draft operations)
				if(dir=='print'||dir=='pdf'||dir=='autosave'){ 
					$("#fbForm").attr({"target":saveTarget}); //reset default target
					if(dir!='autosave'){$("#fPwd").val(savePswd);} //reattach form password
               if(dir=='autosave'){
                  $("#fbForm input[type=file]").each(function(){$(this).prop('disabled',false);/*console.log('enabled '+$(this).attr('id'));*/}); //re-enable file uploads after autosave
                  setTimeout(function(){autosaveReset();},8000); //reset active processing if needed after several seconds (if iframe submission fails for some reason)
               } 
				} 
				$("#fPrc").val(''); //reset default processing value 
				$("#fbForm").append('<input type="submit" name="submitBtn" id="submitBtn" value="submit" style="position:fixed;top:-500px;left:-200px;" />'); //re-add submit button
			}

         function autosaveReset(){ //console.log('autosaveReset'); //called after autosave, meant to allow normal submissions if iframe submission stalls
            if(fbActiveProcess('check')){ //console.log('autosaveReset - reset stuff'); //only continue if activeProcess has not been cleared, probably meaning the iframe submission failed
               fbActiveProcess('clear');
               toggleSubmissionIndicators('hide');
            }
         }
			
			//form submission completion function
			function completeSubmission(step,data){
			   if(typeof step=='undefined'){step=1;} //console.log('completeSubmission, step: '+step+', data: '+data);
				switch(step){
					case 1:
                  if(fbActiveProcess('check')){return false;} //dont continue if an active process exists
				      if(!fbDispPageValidate(fbDispPageTotal)){return false;}
						<?php if($customProcess){fb_custom_process('completeSubmissionJS');} ?>
						//run any final validation steps
						<?php print $postValidations; ?>
						//process quiz validation if applicable
						if(!fbQuizProcess('submit')){return false;}
						//check for payment processing if required
						if($("#fbPmtTotal").length>0){
							fbPmtUpdateTotal(); //make sure the payment total is up-to-date before submitting - THIS IS NEEDED WHEN RETURNING TO FORM USING BROWSER BACK BUTTON some browsers seem to auto-submit at that point, bypassing the pmt calc code otherwise performed above on document ready
							if($("#fbPmtTotal").val()>0 && !$("#fbPmtMethod").val()){alert("Please select a payment option");$("#fbPmtMethod").focus();return false;} //if a payment is due and no payment option has been selected, alert here
							fbPmtToggleDisabled(); //re-enable any disabled payment inputs so their values will submit
                     //9-22-25 BLC, if a full or installment payment option is available, make sure a selection is made
                     if($("#fbPaymentIntallOpts").length>0&&$("#fbPaymentIntallOpts").css('display')=='block'){
                        if($("#fbPmtOptFull").prop('checked')==false&&$("#fbPmtOptInstall").prop('checked')==false){alert("Please select full payment or installment payments");$("#fbPmtOptFull").focus();return false;}
                        if($("#fbPmtOptFull").prop('checked')!=false&&$("#fbPmtOptInstall").prop('checked')!=false){alert("Please select either full payment or installment payments");$("#fbPmtOptFull").focus();return false;}
                        if($("#fbPmtOptFull").prop('checked')!=false){//if pay in full was selected, CLEAR ALL installment payment values
                           installInputs=['fbPmtInstallType','fbPmtInstallStart','fbPmtInstallStartDisp','fbPmtInstallCt','fbPmtInstallMinMax','fbPmtInstallInt','fbPmtInstallAmt'];
                           for(inp in installInputs){$("#"+installInputs[inp]).val('');}
                        }
                     }
						}
						//set submission active value and toggle submission buttons
						fbActiveProcess('set'); toggleSubmissionIndicators('show');
						//if using recaptcha, validate the captcha data - v2 inline OR v2 invisible
						if(recapVers!=''&&recapVers!='v2'){//console.log('captcha execute, recapVers: '+recapVers);
							grecaptcha.execute();
						}else if(recapVers=='v2' && $("#fbRecaptchaContent").css('display')!='none'){//console.log('captcha v2 execute, recapVers: '+recapVers);
							recaptchaResponse=grecaptcha.getResponse(); //alert(recaptchaResponse);
                     if(recaptchaResponse==""){completeSubmission(2,"Please complete the visual confirmation");}
					      else{fbRecapValidate(recaptchaResponse);}
						}else{
							completeSubmission(2,'valid');
						}
						return false;
					break;
					case 2:
						//if captcha entry is incorrect, display the error, reset the submit button and load a new captcha
						if(data!='valid'){
							alert(data);
                     //clear the active process value and reset submission buttons
                     fbActiveProcess('clear'); toggleSubmissionIndicators('hide');
							if(typeof grecaptcha!="undefined"){grecaptcha.reset();} 
						}else{
                     if(!fbMultiFileUploadPrep(1,'submit')){completeSubmission(3,'valid');} //if false is returned from fbMultiFileUploadPrep, then there is NO upload processing happening so complete the submission here (otherwise completed after upload is finished)
						}
					break;
               case 3: 
						if(typeof fbAutoSaveInt !='undefined'){clearInterval(fbAutoSaveInt);} //if the current form is using autosave, clear the interval so it does not continue after submission (shouldnt matter since fbProcessing=1 stops all other processes)
                  if($("#fPrc").val()==""){$("#fPrc").val('submit');} //if no processing value has been assigned (if the processOpenForm function was bypassed), use 'submit' as the default
                  $("#submitBtn").remove();
                  $("#fbForm")[0].submit(); //directly calls the form DOM element, bypassing the onsubmit
               break;
				}
				return false; //only submit the form via javascript - never here
			}
			
			//captcha v2 invisible
			function fbRecapInit(){
				grecapEle=$("#fbRecaptchaContainerInv")[0];
				grecaptcha.render(grecapEle, {
               'sitekey' : '<?php print accessData('recaptchaKey',$recapVers); ?>',
               'size' : 'invisible',
               //'badge' : 'inline',
               'callback' : function(token){
                  if(!token){completeSubmission(2,"Sorry, your submission has expired. Please try again");}
                  else{fbRecapValidate(token);}
               }//,
               //'expired-callback' : function(token){completeSubmission(2,"Sorry, your submission has expired. Please try again.");}//,
               //'error-callback' : function(token){completeSubmission(2,"Sorry, a network error was encountered. Please try again.");}
				});
			}

         function fbRecapValidate(grtoken){
            <?php if($fbInOverlay){ ?>popDivNoAjaxAdjust=1;<?php } //2-26-25 SMEI - set popDivNoAjaxAdjust here so that the recaptcha verify process does not disturb the overlay window ?>
            $.post("/_libs/recaptcha_verify.php?rcv="+recapVers,{gresponse:grtoken,hashret:1,ghash:$('#fbForm #form_ckst').val()},
               function(ret){
                  ret=ret.split('|'); $('#fbForm #form_hash').val(ret[1]);
                  completeSubmission(2,ret[0]);
               }
            );
         }

			<?php } //close standard form interface function setup (non print or PDF output) ?>
			</script>
			<?php
			if($recapLoadJS){print $recapLoadJS;} //load recaptcha api script, setup above
		} //close both of the above if/then statements (db row exists & form inputs available)
	} //close both of the above if/then statements (db row exists & form inputs available)
}

//if an alert was thrown, make sure the alert is visible
if(!$pdfOrPrint/* && $alert*/){ ?>
	<script type="text/javascript">
		//make sure success or fail alerts are visible on a mobile device - autoscroll will be handled by footer-standard.php onload script
		if($(".fbAlert").length>0 || $(".fbSuccessAlert").length>0){var initAutoScrollTarget='fbPageContainerDiv';}
	</script>
<?php }

## SURVEY RESULTS PDF/PRINT OUTPUT ##
if($pdfOrPrint && $fSvResPDF){
	$fbSvResData=fbSurveyResultsHTML(1);
	print ($fPrcRt=='svresall'?'<div class="fbPageSplit"></div>':'').
	#'<div class="fbSvResOutputIntro">'.fbMergeProcess($pData['submitOKtxt'],(accessData('formBuilderHtmlConfMsg')?1:0),0).'</div>'.
	'<div class="fbSvResOutputContainer">'.$fbSvResData[0].'</div>';
}

//setup final output depending on current operation - add a hidden font style reset div to ensure footer text is not bold or italic
if($pdfOrPrint){ ?><div style="font-style:normal;font-weight:normal;height:1px;width:1px;">&nbsp;</div></main></body></html><?php } //simply close the body and html for print or pdf output

//capture all generated form page HTML
$fbContent=ob_get_clean();

//9-29-21 NFI - if generating a PDF, check for static header/footer elements for each page (this will work for print output) - $fbOutputHeadFoot value is set above next to the formIntro custom processing
if($fPrc=='pdf' && $customProcess && $fbOutputHeadFoot){$fbContent=str_replace('<main',$fbOutputHeadFoot.'<main',$fbContent);}

//create pdf output if requested
#if($fPrc=='pdf'){$pdfPg=1;} //DEV USE ONLY
if($fPrc=='pdf' && !$pdfPg){ #error_log($formTitle.', '.$reqVars['fPwd'].', '.$reqVars['frPwd'].', '.$fPwd.', '.$frPwd);
	#print $fbContent; exit;
	//if form inputs have been tagged for use in file titling, setup the alternate title here
	$svTitle="";
	if($customProcess){fb_custom_process('prePdfOutput');} //if custom processing is available for this form, include that processing step here
	if(accessData('formBuilderAllowFileTitleInputs') && $fInputs && $savedData){
		if($pData['pdfFileTitle']){$svTitle=$pData['pdfFileTitle'];}
		foreach($fInputs as $fbID => $fb){#error_log($fbID); errorLogArray($fb);
			if($fb['fileTitle']=='fileTitle'){
				if(strpos($fb['type'],'Heading')!==false){
					$svTitle.=($svTitle?'-':'').$fb['question'];
				}else{
					foreach($savedData as $svSub){
						if($svSub['rID']==$fb['rID']){
							if($svSub['a'][0]!=''&&$svSub['a'][0]!='--'){#error_log($svSub['a'][0]);
								$svTitle.=($svTitle?'-':'').(strpos($svSub['tp'],'Email')===0?decryptData(accessData('encstr'),$svSub['a'][0]):str_replace('/','.',$svSub['a'][0]));
							}
							break;
						}
					}
				}
			}
		}
	}
	#print $fbContent; exit;
	//if no custom title was built here, use provided title
   #error_log('formTitle: '.$formTitle.', ftl: '.$ftl); - ## 5-11-26 TLC HR - $ftl IS SENT TO CREATE SPECIFIC OUTPUT TITLE - SO IT SHOULD COME FIRST
	if(!$svTitle){$svTitle=!empty($ftl)?$ftl:(!empty($formTitle)?$formTitle:(!empty($pData['title'])?($rData['name']?$rData['name'].'-':'').$pData['title']:'form'));}
	//add file title suffix if specified - setup for NFI
	if($pData['pdfFileTitleSuffix']){$svTitle.=($svTitle?' ':'').$pData['pdfFileTitleSuffix'];}
	//generate final pdf output 
	$fSaveDir=$fSaveDir?$fSaveDir:($reqVars['fSaveDir']?$reqVars['fSaveDir']:'');
	$pdfTitle=$fSaveDir.($fSaveTitle?$fSaveTitle:($reqVars['fSaveTitle']?$reqVars['fSaveTitle']:urlPrepString(convertFromHTML(str_replace(" ","-",$svTitle)),1,1,0,0,1))).".pdf";
   $pdfOutputOpt=($fSaveDir?(/*$pData['encryptAll']||*/$fEncFile||$reqVars['fEncFile']?'encrypt':'').'file':(($pData['pdfInline']||!empty($pdfOutputInline))&&empty($pdfNoInline)?'inline':'stream'));
	outputDOMPDF($fbContent,$pdfTitle,$pdfOutputOpt,"",$pData['pdfFooter'],$pData['pdfOrientation'],$pData['pdfMaxExecTime'],$pData['pdfMaxMemory']);
}elseif($fbInclude || $fPrc=='print' || $pdfPg){ //simply output the content of the form if it is being printed or included on another page
	if($pdfPg&&(intval($pdfPg)==2||$pdfPg=='screenonly')){//2-8-22 MAS - if showing a PDF output as a page and this form is marked as un-printable, show an alert and prevent print visibility
		$noPrintAlert='<div><div style="border:1px solid #ccc;border-radius:3px;padding:4px 8px 3px 8px;color:#883333;display:inline-block;line-height:1em;margin-bottom:14px;background:url(/_images/shared/crosshatch-med.png);">This submission cannot be printed</div></div>';
		$fbContent=str_replace('</head>','<style>@media print{#fbPageContainerDiv{display:none!important;}</style></head>',str_replace('<main>','<main>'.$noPrintAlert,$fbContent));
	}
   if($pdfPg&&intval($pdfPg)==3){$fbContent=str_replace('</body>','<script>window.print();setTimeout(function(){window.close();},2000);</script></body>',$fbContent);}
   if($pdfPg&&intval($pdfPg)==4){$fbContent=str_replace('</body>','<script>parent.toggleProcessBtn('.$fID.',1,1);window.print();</script></body>',$fbContent);} //this is only called via admin for printing submissions with PDF formatting
	print $fbContent; 
}else{ //close the content - dependent on current action (display, print or pdf)
	if($altDbOpen||$altFormDataDbOpen){connectDB();$altDbOpen=0;} //reconnect to site DB if needed (assume correct DB is already connected if this is acccessed as an include)
	$pData['actionContent']=$fbContent; require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
}
?>