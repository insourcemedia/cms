<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); //customer-review.php script FIRST SETUP FOR MOORE SITES
//add preload images
#$preloadItems=array("/_images/site/buttons/submit_over.gif"); 
$bodyMargin=15; $jsAlert=0; $alertAlone=1; 
//reset standard form setup variables for population below
$formContent=""; $formJS=""; $formSubject=""; $formSender=""; $formRecipient=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['testimonialEmail']);
$formSuccessMsg='Your review has been received. <br class="show479" />Thank you!'; $formFailMsg=""; 
$formMessage="\nLogin to your site admin tool to access this review.";
$updateDB='testimonials'; $uploadsOK=1; $allowedExt=$_SESSION['mediaDef']['imageFormats']; 
//setup special case processing
$dbAltColNames=array('message'=>'actionContent','name'=>'credit');
$ignoreDB=array('form_type','pid');
$ignoreEmail=array('action','form_type','pid');
function formSubmitPostProcess(){
    global $pid; $insID=processDB('insertID'); #error_log('insertID: '.$insID.', pid: '.$pid);
    if($pid && $insID){ #error_log("INSERT INTO _table_relations (`id`,`tbl1`,`row1`,`tbl2`,`row2`,`tStamp`) VALUES('0','testimonials','".intval($insID)."','_estore_items','".intval($pid)."','".time()."')");
        processDB('query',"INSERT INTO _table_relations (`id`,`tbl1`,`row1`,`tbl2`,`row2`,`tStamp`) VALUES('0','testimonials','".intval($insID)."','_estore_items','".intval($pid)."','".time()."')");
    }
}
ob_start(); //setup form content ?>
<!--START custom form content-->
<div class="pFormSetupDiv customer-review">
	<input type="hidden" name="action" id="action" value="html|testimonials" />
	<input type="hidden" name="date" id="date" value="<?php print time(); ?>" />
    <table border="0" cellpadding="2" cellspacing="0" style="width:100%;">
        <tr>
        <td valign="top" align="right">Name:</td>
        <td><input type="text" name="name" id="name" value="" style="width:100%;max-width:400px;" /></td>
        </tr><tr>
        <td valign="top" align="right">Email:</td>
        <td><input type="text" name="eAdd" id="eAdd" value="" style="width:100%;max-width:400px;" /></td>
        </tr><tr>
        <td valign="top" align="right">Review:</td>
        <td><textarea name="message" id="message" style="width:100%;max-width:400px;height:160px;"></textarea></td>
        </tr><?php if($_SESSION['masterPrefs']['reviewImgUpload']=='yes'){ ?><tr>
        <td valign="top" align="right">Photo:<div style="font-size:12px;line-height:1.2em;color:#888;position:relative;top:-2px;">(optional)</div></td>
        <td><!--<input type="hidden" name="MAX_FILE_SIZE" value=5400000>--><input type="file" name="myimg_1" id="myimg_1" style="width:100%;max-width:400px;" /></td>
        </tr>
    	<?php } /* <div id="pFormCaptchaDiv">
		<?php require_once($_SERVER['DOCUMENT_ROOT']."/_libs/recaptchalib.php"); //add CAPTCHA input validation ?>
        <script type="text/javascript">var RecaptchaOptions={theme:'clean'};//set recaptcha theme</script>
        Please complete the following visual confirmation:
        <div style="background:#fff;"><?php print recaptcha_get_html(accessData('recaptchaKey'),'',($_SERVER['HTTPS']?1:0)); ?></div>
    	</div> <!--customize the recaptcha display using jquery-->
		<script language="JavaScript" type="text/javascript">
			$("#recaptcha_table tr:eq(0) td:eq(1)").css({'padding':'0px 3px 0px 1px'});
			$("#recaptcha_table tr:eq(0) td:last").css('display','none');
			$("#recaptcha_table tr:eq(1) td:last").css('display','none');
		</script> */ ?>
    	<tr>
        <td style="padding-top:5px;" colspan="2">
        <div id="pFormSubmitDiv">
            <div id="pFormSubmit"><input type="submit" class="cssBtn1" value="submit" /></div>
            <div id="pFormProcess" style="display:none;font-weight:bold;">Submitting...</div>
        </div></td>
        </tr>
    </table>
</div>
<!--END custom form content-->
<?php $formContent=ob_get_clean(); ob_start(); //save form content and setup form javascript ?>
<!--START custom form javascript-->
<script type="text/javascript">
	//make sure all necessary fields have been completed
	$(document).ready(function(){
      frmvalidator = new Validator("pForm");
      frmvalidator.addValidation("name","req","Please enter your name");
      frmvalidator.addValidation("eAdd","req","Please enter an email address");
      frmvalidator.addValidation("eAdd","email","Your email must be valid");
      frmvalidator.addValidation("message","req","Please enter your review");
      //frmvalidator.addValidation("message","req","A message is required");
      //frmvalidator.addValidation("myfile_1","req","Please select a file to upload");
      frmvalidator.setAddnlValidationFunction(formSubmitCK);
   });
	//add any final scripting or testing before form submission
	function formSubmitCK(){
		processFormSumbission(1); return false; //form will be submitted after captcha check (if required) - function is in the _form.php file
	}
</script>
<!--END custom form javascript-->
<?php $formJS=ob_get_clean(); //save form javascript and include page form template - the form template will take care of adding the form to the current page data
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_form.php");
?>