<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//clean any provided variables
$varList=array('ajax','prc','firstName','lastName','eAdd','phone','opt','cols','formName','msg','spg');
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1);}

//reset variables
$alert=""; $customAlert=""; $completeOK=0;
if(!$prc){$prc='sub';} 
if(!$opt){$opt='newsletter';} 
$optVals=explode('.',$opt); //convert the opt value to an array - in some cases it may hold multiple subscription values
if($spg&&!$pData['title']){$pData['title']=(strpos($prc,'unsub')!==false?'Uns':'S').'ubscribe';}

//process sub or unsub as needed
if($prc=='subGo'||$prc=='unsubGo'){
	$altDbOpen=accessData('altTableDbCheck','connect','_usracts'); //connect to alternate database if needed
	//if there is an email address, standardize and encrypt it here for comparison to the database
	if(!$eAdd){$alert='Sorry, no email address received.<br />Please try again.';}
	else{
		$eAdd=strtolower(trim($eAdd));
		$eAddEnc=escapeString(encryptData(accessData('encstr'),$eAdd,1));
		//first check to see if this user exists
		@$res=processDB('query',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".$eAddEnc."' LIMIT 1");
		if(@processDB('rowCt',$res)==0){
			if($prc=='subGo'){ //add a new basic user record if this is a new subscription (subscription values will be added below)
				$qStr="INSERT INTO `_usracts` (`id`,`firstName`,`lastName`,`eAdd`,`joined`,`confirmed`,`userIP`,`tStamp`,`approved`)";
				$qStr.=" VALUES('0','".escapeString($firstName)."','".escapeString($lastName)."','".$eAddEnc."','".time()."','".time()."','".$_SERVER['REMOTE_ADDR']."','".time()."','".(accessData('accountApprovalReq')?0:1)."')";
				$addRes=processDB('query',$qStr);
				if(!$addRes){
					$alert='Sorry, we were unable to update the subscriptions database.<br />Please try again.';
				}
			}else{//flag an alert that the account was not found if this is an unsubscribe
				$alert='Sorry, we were unable to find your email address.<br />Please try again.';
			}
		}
	}
	if(!$alert){
		$updateStr="";
		//now modify this record - if the current subscription is part of a multiple subscription column, setup the update here
		if(count($optVals)>0 && $cols=='multi'){ //multiple columns, single values
			foreach($optVals as $optCol){
				if($optCol!='txtmsg'){
               $setVal=strpos($optCol,'no')===0?($prc=='subGo'?0:1):($prc=='subGo'?1:0);
					$updateStr.=($updateStr?',':'')."`".$optCol."`='".$setVal."'";
				}elseif($phone){//3-2-23 DBH updated - optCol=='txtmsg' & phone available - prep the text number & update the user account before subscribe/unsubscribe processing below
					$txtNum=textMsgNumPrep($phone,'addPfxSearch','',0); #error_log('txtNum: '.$txtNum);
					$updateStr.=($updateStr?',':'')."`txtMsgNum`='".$txtNum."',`txtMsgOptIn`='".($prc=='subGo'?time():'0')."',`txtMsgOptOut`='".($prc=='subGo'?'0':time())."'";
				}
			}
		}else{ //single column update, with single or multiple option values stored in the specified column
			$optCol=array_shift($optVals); 
			if(count($optVals)>0){ //single column, multiple values
				$uRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `eAdd`='".$eAddEnc."' LIMIT 1");
				$optVals='|'.implode('.',$optVals); $curOpts=$uRow[$optCol]?explode('~',$uRow[$optCol]):array(); 
				if($prc=='subGo' && !in_array($optVals,$curOpts)){$curOpts[]=$optVals;} 
				if($prc=='unsubGo'){$pos=array_search($optVals,$curOpts); if($pos!==false){unset($curOpts[$pos]);}}
				$updateStr="`".$optCol."`='".escapeString(implode('~',$curOpts))."'";
			}else{ //single column, single value 
            $setVal=strpos($optCol,'no')===0?($prc=='subGo'?0:1):($prc=='subGo'?1:0);
				$updateStr="`".$optCol."`='".$setVal."'";
			}
		}
		//run the record update
                     #error_log("UPDATE `_usracts` SET ".$updateStr." WHERE `eAdd`='".$eAddEnc."' LIMIT 1");
		$upRes=processDB('query',"UPDATE `_usracts` SET ".$updateStr." WHERE `eAdd`='".$eAddEnc."' LIMIT 1"); 
      //3-2-23 DBH - if recording a phone number for text messaging, send the welcome message (or process unsubscribe) - account.php, subscription.php, txn_functions.php
		if($upRes && $txtNum){textMsgSubscription(($prc=='unsubGo'?"un":"")."subscribe",$txtNum);} # && $_SESSION['sitePanels']['_usracts']['txtMsgMarketing'] <- this may be called independently of user accounts
      //complete subscription processing (offsite subscription update and signup confirmation email)
		subscriptionPostProcess(($prc=='unsubGo'?"un":"")."subscribe",$eAdd,$firstName,$lastName,$opt);
		//3-2-23 DBH - set a cookie to note that subscription was a success and keep other subscription offerings from appearing
		if(function_exists('hideSubscriptionOffers')){hideSubscriptionOffers($upRes?'set':'clear');}
		//set user alert
		$alert=$upRes?"You have ".($prc=='subGo'?'':'un')."subscribed successfully.":"Sorry, we were unable to process your request.<br />Please try again.";
		$completeOK=$upRes?1:0;
		//if a custom successful signup message is available, use it
		if($prc=='subGo' && $upRes && $_SESSION['masterPrefs']['acctSignupAlertMsg']){
			$customAlert=str_replace("\n","<br />",convertFromHTML($_SESSION['masterPrefs']['acctSignupAlertMsg'],'UTF-8',0,1));
			if($_SESSION['sitePanels']['_usracts']['subscriptionOpts'][$opt]){$customAlert=str_replace("#LIST#",strtolower($_SESSION['sitePanels']['_usracts']['subscriptionOpts'][$opt]),$customAlert);}
		}
      //send an email to the admin with the current signup info if requested
		if(accessData('accountsSubscriptionsOnly') && $_SESSION['masterPrefs']['acctAlertEmail']){#error_log('send admin alert');
			unset($GLOBALS['Attachments']);
			$GLOBALS['Subject']=$formName?$formName.' form submission':$_SERVER['HTTP_HOST'].' - '.($prc=='subGo'?'':'un').'subscribe confirmation';
			$GLOBALS['Sender']=clientData("mailTo_accountAlerts"); 
			$GLOBALS['Recipient']=clientData("mailTo_accountAlerts"); 
			$GLOBALS['Message']=$GLOBALS['Subject']."\n-----------------------------------------------\n\n";
			$GLOBALS['Message'].=$firstName?"First Name: ".$firstName."\n\n":"";
			$GLOBALS['Message'].=$lastName?"Last Name: ".$lastName."\n\n":"";
			$GLOBALS['Message'].=$eAdd?"Email Address: ".$eAdd."\n\n":"";
			#$GLOBALS['Message'].=$phone?"Phone Number: ".$phone."\n\n":"";
			$GLOBALS['Message'].=$msg?"Message: ".$msg."\n\n":"";
			$mRes=sendEmail('generalForm',accessData('liveServer')?0:1);
		}
	}
	if($altDbOpen){connectDB();$altDbOpen=0;} //reconnect to main DB if needed
}

//if this script was called on its own, print the alert message
if($ajax){print strip_tags(str_replace('<br />',"\n",($customAlert?$customAlert:$alert)));exit;}

//if not an ajax call, continue with HTML setup
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/".($spg?'':'ol_')."header.php"); ?>
<!--<a id="frm"></a>-->
<div id="pFormDiv" class="pFormOverlayDiv">
    <div id="pForm_subscription">
	<?php
    //SHOW PROCESS RESULT IF NEEDED
    if($prc=='subGo'||$prc=='unsubGo'){
        if($completeOK){ //if the operation succeeded, alert the user and skip the form
            print '<div id="pForm'.($completeOK?'Success':'Fail').'Msg">'.($customAlert?$customAlert:$alert);
            print '<div><a href="javascript:void(0);" onclick="top.Shadowbox.close();" id="pFormSuccessClose">Click here to close</a></div>';
            print '</div>';
        }else{ //if the operation failed, reroute back to the form setup
            $prc=substr($prc,0,-2);
        }
    }
    //SETUP INPUT FORM IF NEEDED
    if($prc=='sub'||$prc=='unsub'){ ?>
        <form action="<?php print $_SERVER['REQUEST_URI']; ?>" method="post" enctype="multipart/form-data" name="pForm" id="pForm" style="margin:0px;">	
            <input type="hidden" id="opt" name="opt" value="<?php print $opt; ?>" />
            <input type="hidden" id="prc" name="prc" value="<?php print $prc=='unsub'?'un':''; ?>subGo" />
            <?php if($alert||$customAlert){ print '<div id="pForm'.($completeOK?'Success':'Fail').'Msg">'.($customAlert?$customAlert:$alert).'</div>'; }
            else{ print '<div id="pFormIntroMsg">'.($prc=='sub'?'Enter your name &amp; email and click subscribe':'Enter your email and click unsubscribe').'</div>'; } ?>
             <table class="pFormSetupTable" border="0" cellpadding="0" cellspacing="0" width="100%">
                <?php if($prc=='sub'){ ?>
                <tr>
                <td align="right" width="20%">First Name:</td>
                <td align="left" width="80%"><input type="text" name="firstName" id="firstName" value="<?php print @$firstName?$firstName:''; ?>" /></td>
                </tr><tr>
                <td align="right">Last Name:</td>
                <td align="left"><input type="text" name="lastName" id="lastName" value="<?php print @$lastName?$lastName:''; ?>" /></td>
                </tr><?php } ?><tr>
                <td align="right">Email:</td>
                <td align="left"><input type="text" name="eAdd" id="eAdd" value="<?php print @$eAdd?$eAdd:''; ?>" /></td>
                </tr>
            </table>
            <div id="pFormSubmitDiv">
                <div id="pFormSubmit"><input type="submit" class="cssBtn1" value="<?php print $prc=='unsub'?'Uns':'S'; ?>ubscribe" /></div>
                <!--<div id="pFormProcess" class="pFormSubmitDiv2"><span>Submitting...</span></div>-->
                <div id="pFormProcess"><div>Submitting...</div></div>
            </div>
        </form>
        <!--<script type="text/javascript" src="/_js/validator.js"></script>-->
        <script>
	         $(document).ready(function(){
               //make sure all necessary fields have been completed
               frmvalidator = new Validator("pForm");
               <?php if($prc=='sub'){ ?>
               frmvalidator.addValidation("firstName","req","Your first name is required");
               frmvalidator.addValidation("lastName","req","Your last name is required");
               <?php } ?>
               frmvalidator.addValidation("eAdd","req","Your email address is required");
               frmvalidator.addValidation("eAdd","email","Your email must be valid");
               frmvalidator.setAddnlValidationFunction(formSubmitCK);
	         });
            //add any final scripting or testing before form submission
            function formSubmitCK(){
               $("#pFormSubmit").css('display','none');
               $("#pFormProcess").css('display','block');
               return true;
            }
        </script>
    <?php } ?>
    </div>
</div>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/".($spg?'':'ol_')."footer.php"); 


?>