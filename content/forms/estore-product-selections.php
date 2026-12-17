<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/ol_header.php"); ?>
<?php 
//this script may be called on its own, or included in another script, so grab the lib_inc files just in case
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//reset variables
$alert=""; $res=0; $varList=array('prc','customer','eAdd','phone','message');
//clean any provided variables
foreach($varList as $curItem){
	$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);
}
 ?>
<div align="center" class="prodSelectOverlayForm">
<?php
//SHOW PROCESS RESULT IF NEEDED
if($prc=='subGo'){
	
	## GENERATE THE EMAIL ##
	$GLOBALS['Subject']=$_SESSION['masterPrefs']['orgTitle']." ORDER REQUEST from ".$customer;
	$GLOBALS['SenderName']=$customer;
	$GLOBALS['ReplyTo']=$eAdd;
	$GLOBALS['Recipient']=clientData('mailTo_storeAlerts');
	$GLOBALS['htmlMsg']='
   <!DOCTYPE HTML>
	<html class="email_html" lang="en">
   <head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <style>body{font-family:Arial,Verdana,sans-serif;}</style>
   </head>
   <body>
   <div style="margin:0px auto 0px auto;padding:15px 0px 35px 0px;text-align:left;width:620px;color:#5c5a58;font-size:14px;">
   <p style="padding-bottom:10px;"><strong>'.$customer.'</strong> sent you the following product selections.<br /><strong>Customer Email:</strong> '.$eAdd.'<br /><strong>Customer Phone:</strong> '.$phone.'</p>
	<table border="0" cellpadding="8" cellspacing="0" width="100%" style="font-size:13px;margin:0px;background:#fff;border-collapse:collapse;empty-cells:show;border:1px solid #d3d3d3;margin-bottom:10px;">
	<thead>
	<tr style="background:#efefef;">
	<td align="left" valign="middle" colspan="2" style="font-weight:normal;text-transform:uppercase;color:#333;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding-left:11px;">Selections</td>
   <td align="center" valign="middle" style="font-weight:normal;text-transform:uppercase;color:#333;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding-left:16px;">Qty</td>'.
	(!empty(accessData('estoreSelectHideCost'))?'':'<td align="left" valign="middle" style="font-weight:normal;text-transform:uppercase;color:#333;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding-left:16px;">Cost</td>').
	(empty(accessData('estoreSelectUserNotes'))?'':'<td align="left" valign="middle" style="font-weight:normal;text-transform:uppercase;color:#333;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding-left:16px;">Notes</td>').
	'</tr>
	</thead>
	<tbody>';
	foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){ //generate the HTML table row for each item
		$itmLink=str_replace('/estore',($_SESSION['whiteLabelRoot']??"").'/estore',prepActionLink($itemVals['id'],'html|_estore_items',"hrefAbs",urlPrepString($itemVals['title'])));
		$trHTML='<tr><td align="center" valign="middle" width="1%" style="border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;">';
		//show preview if available
		if($itemVals['myimg_main']){
         $itemImg=imageOutput(array('outputFolder'=>'shopCart','src'=>$itemVals['myimg_main'],'format'=>'jpg','output'=>'returnRelURL','cropToW'=>0,'cropToH'=>0,
			'maxW'=>$_SESSION['mediaDef']['shopCart']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopCart']['maxH'],'quality'=>$_SESSION['mediaDef']['shopCart']['quality']));
			$trHTML.='<a href="'.$itmLink.'" style="text-decoration:none;"><img src="data:image/'.removeExt($itemImg,0,1).';base64, '.base64_encode(file_get_contents($_SERVER['DOCUMENT_ROOT'].$itemImg)).'" style="display:block;border:none;" /></a>';
		}else{
			$trHTML.='--';
		}
		$trHTML.='</td>
		<td align="left" valign="middle" style="border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;"><a href="'.$itmLink.'" style="color:#0c5681;text-decoration:none;">'.
      nl2br($itemVals['title']).($itemVals['itmOpt']?'<br />'.$itemVals['optsTitle'].': '.$itemVals['itmOpt']:'').'</a>'.($itemVals['category']?('<div style="font-size:12px;margin-top:3px;color:#5c5a58;">('.$itemVals['category'].')</div>'):'').'</td>
      <td align="center" valign="middle" width="1%" style="border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;">'.$itemVals['qty'].'</td>'.
		(!empty(accessData('estoreSelectHideCost'))?'':'<td align="left" valign="middle" style="color:#5c5a58;font-size:12px;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding:8px 16px 8px 16px;background:#fcfcfc;">'.
      (/*$itemVals['itemFinalTotal']<*/!empty($itemVals['itemTotal'])?($itemVals['onSale']?'<span style="color:#990000;">':'').'$'.number_format($itemVals['itemTotal'],2,'.',',').
      
         ($itemVals['itemTotal']>($itemVals[$itemVals['onSale']?'salePrice':'price'])?'<br /><span style="color:#999;">$'.number_format($itemVals[$itemVals['onSale']?'salePrice':'price'],2,'.',',').'/ea</span>':'').

         ($itemVals['onSale']?'<br />(Sale)</span>':''):'--').'</td>').
      (empty(accessData('estoreSelectUserNotes'))?'':'<td align="left" valign="middle" style="color:#5c5a58;font-size:12px;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding:8px 16px 8px 16px;background:#fcfcfc;">'.($itemVals['notes']??"").'</td>').
      '</tr>';
		$GLOBALS['htmlMsg'].=$trHTML;
	}
	$GLOBALS['htmlMsg'].='</tbody><tfoot></tfoot></table>'.
   (!empty(accessData('estoreSelectHideCost'))?'':
   (empty($_SESSION['cart']['promoCode']['value'])?'':'<div style="background:#cae6cd;border:1px solid #9fcea4;color:#0b6716;padding:8px;text-align:right;font-weight:bold;margin-bottom:10px;">PROMO DISCOUNT ('.
   $_SESSION['cart']['promoCode']['code'].'):&nbsp; $'.number_format($_SESSION['cart']['promoCode']['value'],2,'.',',').'</div>').
   '<div style="background:#efefef;border:1px solid #d3d3d3;padding:8px;text-align:right;font-weight:bold;">SUBTOTAL:&nbsp; $'.number_format($_SESSION['cart']['subTotal'],2,'.',',').'</div>').
   ($message?'<p style="padding-top:10px;">An additional message from '.$customer.':</p><p>'.nl2br($message).'</p>':"").'</div></body></html>';
   $GLOBALS['Message']=html2PlainText($GLOBALS['htmlMsg'],1);
	$res=sendEmail('generalForm',accessData('liveServer')?0:1);
   $successMsg=!empty($_SESSION['masterPrefs']['orderSelectSubmitThanks'])?nl2br($_SESSION['masterPrefs']['orderSelectSubmitThanks']):"Your product selections were submitted successfully.<br />We will contact you as soon as possible.";
	$alert=!$res?"We're very sorry, we were unable to submit your selections.<br />Please try again.":$successMsg;
	
	//if the operation succeeded, alert the user and skip the form
	if($res){ ?>
		<div style="color:#<?php print strpos($alert,'success')!==false?'009900':'990000'; ?>;padding-top:40px;font-weight:bold;"><?php print $alert; ?></div>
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
		<div class="bold" style="text-align:center;">
			<?php print $alert?'<span style="color:#'.(strpos($alert,'success')!==false?'009900':'990000').';">'.$alert.'</span>':'Submit Product Selections'; ?>
			<div style="padding-top:10px;border-top:1px solid #ccc;margin-top:10px;">
            	<table border="0" cellpadding="7" cellspacing="0" style="width:100%;">
                <tr>
                <td align="right" style="font-weight:bold;line-height:1.2em;padding-right:10px;" width="30%">Your&nbsp;Name:</td>
            	<td align="left" width="70%"><input type="text" id="customer" name="customer" style="width:100%;" value="<?php print $customer; ?>" /></td>
                </tr><tr>
                <td align="right" style="font-weight:bold;line-height:1.2em;padding-right:10px;">Email:</td>
                <td align="left"><input type="text" id="eAdd" name="eAdd" style="width:100%;" value="<?php print $eAdd; ?>" /></td>
                </tr><tr>
                <td align="right" style="font-weight:bold;line-height:1.2em;padding-right:10px;">Phone:</td>
                <td align="left"><input type="text" id="phone" name="phone" style="width:100%;" value="<?php print $phone; ?>" /></td>
                </tr><tr>
               	<td align="right" valign="top" style="font-weight:bold;line-height:1.2em;padding-top:5px;padding-right:10px;">Additional <br />Notes:
                     <div style="line-height:normal;color:#666;padding-top:8px;max-width:150px;min-width:105px;font-size:.9em;line-height:1.2em;">Your product selections will be added to this message</div></td>
                  <td align="left"><textarea style="width:100%;" rows="8" id="message" name="message"><?php print $message; ?></textarea></td>
                </tr>
                </table>
            </div>
            <div style="padding-top:10px;">
                <div id="subFormSubmit"><input type="submit" class="cssBtn1" value="Send Selections" /></div>
                <div id="subFormProcess" style="display:none;font-weight:bold;">Submitting...</div>
            </div>
		</div>
	</form>
	<!--<script type="text/javascript" src="/_js/validator.js"></script>-->
	<script language="JavaScript" type="text/javascript">
	//make sure all necessary fields have been completed
	frmvalidator = new Validator("pForm");
	frmvalidator.addValidation("customer","req","Your name is required");
	frmvalidator.addValidation("eAdd","req","Your email address is required");
	frmvalidator.addValidation("eAdd","email","Your email must be valid");
	frmvalidator.addValidation("phone","req","Your phone number is required");
	frmvalidator.setAddnlValidationFunction(formSubmitCK);
	//add any final scripting or testing before form submission
	function formSubmitCK(){
		$("#subFormSubmit").css('display','none');
		$("#subFormProcess").css('display','block');
		return true;
	}
	inputsConfig(); //configure input styling - function setup in site.js script
	</script>
<?php } ?>
</div>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/ol_footer.php"); ?>












