<?php #form builder custom setup/process script based on form builder record ID => _fb_custom_<recID>.php

## SEE AIC WEBSITE FOR SAMPLE GLOBAL USAGE ##

function fb_custom_process($rt="",$args=array()){#error_log('fb custom processing, rt: '.$rt);
	global $fID, $pv, $pData, $adm, $uID, $acctID, $fInputs, $fInputsByID, $rData, $reqVars, $alert, $fPrc, $pdfOrPrint, $fPwd, $frPwd, $submitData, $uniqueData, $fUsrEmail, $fsvEmail, $fsvName, $formSubmitOK;
	global $siteRoot, $noIntroTitle, $noIntroContent, $fbInclude, $formHTML, $fbAdminEmailPrepend, $fbAdminEmailAppend, $fbUserEmailAppend, $fbIframeReloadURL, $fbIframeNoReload, $fEditableAlertMsg, $subRes;
	switch($rt){
		case 'pDataInitSetup': if(!$reqVars['s']&&($reqVars['fPwd']||$reqVars['frPwd'])){return;} //if reopening a submitted form, do not process form alterations until submission data is avialable in the rDataInitSetup step
		case 'rDataInitSetup':
			if(!$pData['formInputs']){return;} //this will be empty if the current form is unpublished
		break;
		case 'formIntro':
		break;
		case 'formHTML': 
		break;
		case 'processOpenFormJS': 
		break;
		case 'completeSubmissionJS': 
		break;
		case 'formSetupJS':
		break;
		case 'reloginProcess':
		break;
		case 'preProcess':
		break;
		case 'preUpdateDB':
		break;
		case 'postUpdateDB':
		break;
		case 'postSubmissionAlert':
		break;
		case 'preEmail':
		break;
		case 'postProcess':
		break;
		case 'hiddenVarSetup':
		break;
		case 'prePdfOutput':
		break;
      case 'formOutputPreHeaderSetup': //see TLC HR for example usage
      break;
      case 'formOutputPreInputsHeaderSetup':
      break;
      case 'formOutputPreSubCheckHeaderSetup':
      break;
      case 'formOutputPostHeaderSetup': 
      break;
      case 'formOutputCellContent':
      break;
	}
}

?>