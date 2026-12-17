<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/ol_header.php"); ?>
<?php 
//this script may be called on its own, or included in another script, so grab the lib_inc files just in case
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//reset variables
$alert=""; $res=0; $varList=array('prc','senderName','eSender','eRecip','msg','refPg');
//clean any provided variables
foreach($varList as $curItem){
	$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);
}
 ?>
<div align="center" style="padding:10px;">
<?php
//SHOW PROCESS RESULT IF NEEDED
if($prc=='subGo'){
	
	## GENERATE THE EMAIL ##
	$GLOBALS['Subject']=$senderName." has sent you a link to ".$_SERVER['HTTP_HOST'];
	$GLOBALS['Sender']=$eSender;#clientData("mailFrom_def");
	$GLOBALS['Recipient']=$eRecip;
	$GLOBALS['Message']=$senderName." sent you this link to a page on ".$_SERVER['HTTP_HOST'].":\n\n".$refPg.($msg?"\n\nA message from ".$senderName.":\n\n".$msg:"");
	
	$res=sendEmail('generalForm',accessData('liveSite'?0:1));
	$alert=!$res?"We're very sorry, we were unable to send your email.<br />Please try again.":"Your email was sent successfully.";
	
	//if the operation succeeded, alert the user and skip the form
	if($res){ ?>
		<div style="color:#<?php print @strpos($alert,'success')!==false?'009900':'990000'; ?>;padding-top:40px;font-weight:bold;"><?php print $alert; ?></div>
        <div style="margin-top:20px;">
			<input type="button" class="cssBtn1" onclick="top.Shadowbox.close();" value="Close Window" />
        </div>
        <!--<a href="javascript:top.Shadowbox.close();" style="font-weight:bold;">X Close Window</a>--> <?php
	}else{
		//if the operation failed, reroute back to the form setup
		$prc=substr($prc,0,-2);
	}
}
//SETUP INPUT FORM IF NEEDED
if($prc=='sub'){ ?>
	<form action="<?php print $_SERVER['REQUEST_URI']; ?>" method="post" enctype="multipart/form-data" name="pForm" id="pForm" style="margin:0px;">	
		<input type="hidden" id="prc" name="prc" value="subGo" />
        <input type="hidden" name="refPg" id="refPg" value="" />
		<div class="bold" style="text-align:center;">
			<?php print $alert?'<span style="color:#'.(strpos($alert,'success')!==false?'009900':'990000').';">'.$alert.'</span>':'Email this page to a friend'; ?>
			<div style="width:310px;">
                <div style="margin-top:15px;text-align:right;">Your Name:<input type="text" id="senderName" name="senderName" style="width:200px;margin-left:10px;" 
                value="<?php print @$senderName?$senderName:($_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']:''); ?>" /></div>
                <div style="margin-top:10px;text-align:right;">Your Email:<input type="text" id="eSender" name="eSender" style="width:200px;margin-left:10px;" 
                value="<?php print @$eSender?$eSender:($_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):''); ?>" /></div>
               	<div style="margin-top:10px;text-align:right;">Friend's Email:<input type="text" id="eRecip" name="eRecip" style="width:200px;margin-left:10px;" value="<?php print @$eRecip?$eRecip:''; ?>" /></div>
              	<div style="margin-top:10px;text-align:right;"><textarea style="width:200px;margin-left:10px;float:right;" rows="4" id="msg" name="msg"><?php print @$msg?$msg:''; ?></textarea><span style="float:right;">Message:</span></div>
            	<div style="clear:both;"></div>
            </div>
            <div style="margin-top:20px;">
                <div id="subFormSubmit"><input type="submit" class="cssBtn1" value="Send Page Link" /></div>
                <div id="subFormProcess" style="display:none;font-weight:bold;">Submitting...</div>
            </div>
		</div>
	</form>
	<!--<script type="text/javascript" src="/_js/validator.js"></script>-->
	<script language="JavaScript" type="text/javascript">
	//make sure all necessary fields have been completed
	$(document).ready(function(){
      frmvalidator = new Validator("pForm");
      //frmvalidator.addValidation("firstName","req","Your first name is required");
      frmvalidator.addValidation("senderName","req","Your name is required");
      frmvalidator.addValidation("eSender","req","Your email address is required");
      frmvalidator.addValidation("eSender","email","Your email must be valid");
      frmvalidator.addValidation("eRecip","req","Your friend's email address is required");
      frmvalidator.addValidation("eRecip","email","Your friend's email must be valid");
      frmvalidator.setAddnlValidationFunction(formSubmitCK);
   });
	//add any final scripting or testing before form submission
	function formSubmitCK(){
		$("#refPg").val(window.top.location);
		$("#subFormSubmit").css('display','none');
		$("#subFormProcess").css('display','block');
		return true;
	}
	inputsConfig(); //configure input styling - function setup in site.js script
	</script>
<?php } ?>
</div>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/ol_footer.php"); ?>












