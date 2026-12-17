<?php
//add preload images
#$preloadItems=array("/_images/site/buttons/submit_over.gif"); 
$bodyMargin=15; $jsAlert=0; $alertAlone=1; $alertOnly=1; #error_log('p='.$reqVars['p']);
//reset standard form setup variables for population below
$formContent=""; $formJS=""; $formSubject=""; $formSender=""; $formRecipient="";
$formSuccessMsg="Your review has been received, thank you!"; $formFailMsg=""; 
$formMessage="\nLogin to your site admin tool to review this testimonial.";
$updateDB='testimonials'; $uploadsOK=0; #$allowedExt=$_SESSION['mediaDef']['imageFormats']; #$allowedExt='all';
//setup special case processing
$dbAltColNames=array('review'=>'actionContent','name'=>'credit');
$ignoreDB=array('form_type','product');
$ignoreEmail=array('action','form_type','assocProds');
ob_start(); //setup form content 
//if a current product ID was provided, get product details here
$sRow=array();
if($reqVars['p']){
	@$sRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `id`='".$reqVars['p']."' LIMIT 1");
	@$sRow=processDB('assoc',$sRes);
}
?>
<!--START custom form content-->
<div class="pFormSetupDiv">
	<div id="pForm_estore-item-review">
        <input type="hidden" name="action" id="action" value="html|testimonials" />
        <input type="hidden" name="date" id="date" value="<?php print time(); ?>" />
        <input type="hidden" name="assocProds" id="assocProds" value="|<?php print $sRow['id']; ?>" />
        <input type="hidden" name="product" id="product" value="<?php print ($sRow['itemNum']?$sRow['itemNum'].' - ':'').$sRow['title']; ?>" />
        <table class="pFormSetupTable" border="0" cellpadding="0" cellspacing="0" width="100%">
            <tr>
            <td align="right" width="20%">Name:</td>
            <td align="left" width="80%"><input type="text" name="name" id="name" value="" /></td>
            </tr><tr>
            <td align="right">Email:&nbsp;</td>
            <td align="left"><input type="text" name="eAdd" id="eAdd" value="" /></td>
            </tr><?php if(!isMobileDevice()){ ?><tr>
            <td align="right">Review Title:&nbsp;</td>
            <td align="left"><input type="text" name="title" id="title" value="" /></td>
            </tr><?php } ?><tr>
            <td valign="top" align="right">Review:&nbsp;</td>
            <td align="left"><textarea name="review" id="review" style="height:<?php print isMobileDevice()?60:100; ?>px;"></textarea></td>
            </tr><?php /* <tr>
            <td valign="top" align="right"><span style="line-height:normal;">Photo:<!--<br /><span style="font-size:11px;color:#BA713B;">(optional)</span>--></span></td>
            <td><!--<input type="hidden" name="MAX_FILE_SIZE" value=5400000>--><input type="file" name="myimg_1" id="myimg_1" /></td>
            </tr>
            <div id="pFormCaptchaDiv">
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
            <td align="center" colspan="2">
                <div id="pFormSubmitDiv">
                    <div id="pFormSubmit"><input type="submit" class="cssBtn1" value="Submit Review &#x203a;" /></div>
                    <!--<div id="pFormProcess" class="pFormSubmitDiv2"><span>Submitting...</span></div>-->
                    <div id="pFormProcess"><div>Submitting...</div></div>
                </div>
            </td>
            </tr>
        </table>
    </div>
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
      <?php if(!isMobileDevice()){ ?>frmvalidator.addValidation("title","req","Please give your review a title");<?php } ?>
      frmvalidator.addValidation("review","req","Please enter your review");
      //frmvalidator.addValidation("myfile_1","req","Please select a file to upload");
      frmvalidator.setAddnlValidationFunction(formSubmitCK);
   });
	//add any final scripting or testing before form submission
	function formSubmitCK(){
		processFormSubmission(1); return false; //form will be submitted after captcha check (if required) - function is in the _form.php file
	}
</script>
<!--END custom form javascript-->
<?php $formJS=ob_get_clean(); //save form javascript and include page form template - the form template will take care of adding the form to the current page data
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_form.php");
?>