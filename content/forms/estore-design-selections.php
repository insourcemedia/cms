<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/ol_header.php"); ?>
<?php 
//this script may be called on its own, or included in another script, so grab the lib_inc files just in case
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//reset variables
$alert=""; $res=0; $varList=array('prc','senderName','eSender','eRecip','msg');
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
	$GLOBALS['Subject']=$senderName." sent you ".$_SERVER['HTTP_HOST']." design selections";
	#$GLOBALS['Sender']=$eSender;
	$GLOBALS['SenderName']=$senderName;
	$GLOBALS['ReplyTo']=$eSender;
	$GLOBALS['Recipient']=$eRecip;
	$GLOBALS['htmlMsg']='
   <!DOCTYPE HTML>
	<html class="email_html" lang="en">
   <head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <style>body{font-family:Arial,Verdana,sans-serif;}</style>
   </head>
   <body>
   <div style="margin:0px auto 0px auto;padding:15px 0px 35px 0px;text-align:left;width:620px;color:#5c5a58;font-size:14px;"><p style="padding-bottom:10px;"><strong>'.$senderName."</strong> (".$eSender.") sent you ".$_SERVER['HTTP_HOST']." design selections:</p>";
	//setup design selection HTML table
	$GLOBALS['htmlMsg'].='<table id="shopCartTable" border="0" cellpadding="8" cellspacing="0" width="600" style="width:600px;font-size:13px;margin:0px;background:#fff;border-collapse:collapse;empty-cells:show;border:1px solid #d3d3d3;">
	<thead>
	<tr style="background:#efefef;">
	<td align="left" valign="middle" colspan="2" style="font-weight:normal;text-transform:uppercase;color:#333;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding-left:11px;">Selections</td>
	<td align="left" valign="middle" style="font-weight:normal;text-transform:uppercase;color:#333;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding-left:16px;">Notes</td>
	</tr>
	</thead>
	<tbody>';
	foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){ //generate the HTML table row for each item
		$itmLink=str_replace('/estore',$_SESSION['whiteLabelRoot'].'/estore',prepActionLink($itemVals['id'],'html|_estore_items',"hrefAbs",urlPrepString($itemVals['title'])));
		$trHTML='<tr>';
		/*<td align="center" valign="middle"><img src="/_images/estore/remove_norm.png" id="rmvBtn'.$itemVals['cID'].'" class="handCursor" onclick="updateCart('."'remove','".$itemVals['id']."','".$itemVals['itmOpt']."','".$itemVals['cID']."'".');"
		onmouseover="imageSwap(\'enter\',\'rmvBtn'.$itemVals['cID'].'\');" onmouseout="imageSwap(\'leave\',\'rmvBtn'.$itemVals['cID'].'\');" /></td>*/
		 $trHTML.='<td align="center" valign="middle" width="1%" style="border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;">';
		//show preview if available
		if($itemVals['myimg_main']){
			$trHTML.='<a href="'.$itmLink.'" style="text-decoration:none;">'.imageOutput(array('outputFolder'=>'shopCart','src'=>$itemVals['myimg_main'],'format'=>'jpg','output'=>'img','cropToW'=>0,'cropToH'=>0,'style'=>'display:block;border:none;',
			'maxW'=>$_SESSION['mediaDef']['shopCart']['maxW'],'maxH'=>$_SESSION['mediaDef']['shopCart']['maxH'],'quality'=>$_SESSION['mediaDef']['shopCart']['quality'])).'</a>';
		}else{
			$trHTML.='--';
		}
		$trHTML.='</td>
		<td align="left" valign="middle" width="44%" style="border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;"><a href="'.$itmLink.'" style="color:#509ba2;text-decoration:none;">'.nl2br($itemVals['title']).($itemVals['itmOpt']?'<br />'.$itemVals['optsTitle'].': '.$itemVals['itmOpt']:'').'</a>'.
		($itemVals['category']?('<div style="font-size:12px;margin-top:3px;color:#5c5a58;">('.$itemVals['category'].')</div>'):'');
		$trHTML.='</td>';
		$trHTML.='<td align="left" valign="middle" width="55%" style="color:#5c5a58;font-size:12px;border-bottom:1px solid #d3d3d3;border-collapse:collapse;empty-cells:show;padding:8px 16px 8px 16px;background:#fcfcfc;">'.($itemVals['notes']?$itemVals['notes']:'').'</td>';
		$trHTML.='</tr>';
		$GLOBALS['htmlMsg'].=$trHTML;
	}
	 $GLOBALS['htmlMsg'].='</tbody><tfoot></tfoot></table></body></html>';
	$GLOBALS['htmlMsg'].=($msg?'<p style="padding-top:10px;">An additional message from '.$senderName.':</p><p>'.nl2br($msg).'</p>':"");
	$GLOBALS['htmlMsg'].='</div>';
   $GLOBALS['Message']=html2PlainText($GLOBALS['htmlMsg'],1);
	$res=sendEmail('htmlForm',accessData('liveServer')?0:1);
	$alert=!$res?"We're very sorry, we were unable to send your email.<br />Please try again.":"Your email was sent successfully.";
	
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
			<?php print $alert?'<span style="color:#'.(strpos($alert,'success')!==false?'009900':'990000').';">'.$alert.'</span>':'Send your design selections to your photographer'; # or a friend ?>
			<div style="padding-top:10px;border-top:1px solid #ccc;margin-top:10px;">
            	<table border="0" cellpadding="7" cellspacing="0">
                <tr>
                <td align="right" style="font-weight:bold;" width="20%">Your&nbsp;Name:</td>
            	<td align="left" width="80%"><input type="text" id="senderName" name="senderName" style="width:95%;margin-left:10px;" 
                value="<?php print @$senderName; ?>" /></td>
                </tr><tr>
                <td align="right" style="font-weight:bold;">Your&nbsp;Email:</td>
                <td align="left"><input type="text" id="eSender" name="eSender" style="width:95%;margin-left:10px;" 
                value="<?php print @$eSender; ?>" /></td>
                </tr><!--<tr>
               	<td align="right" style="font-weight:bold;">Recipient's&nbsp;Email:</td>
                <td align="left">--><input type="hidden" id="eRecip" name="eRecip" style="width:95%;margin-left:10px;" value="<?php 
				      print @$eRecip?$eRecip:($_SESSION['whiteLabelUser']?decryptData(accessData('encstr'),($_SESSION['whiteLabelUser']['whiteLabelEml']?$_SESSION['whiteLabelUser']['whiteLabelEml']:$_SESSION['whiteLabelUser']['eAdd'])):''); ?>" /><!--</td>
              	</tr>--><tr>
               	<td align="right" valign="top" style="font-weight:bold;padding-top:5px;">Your Message:
                <div style="line-height:normal;color:#666;padding-top:8px;white-space:nowrap;">NOTE - your design<br />selections and notes<br />will be automatically<br />added to this message</div></td>
                <td align="left"><textarea style="width:95%;margin-left:10px;" rows="8" id="msg" name="msg"><?php print @$msg; ?></textarea></td>
                </tr>
                </table>
            </div>
            <div style="margin-top:10px;">
                <div id="subFormSubmit"><input type="submit" class="cssBtn1" value="Send Selections" /></div>
                <div id="subFormProcess" style="display:none;font-weight:bold;">Submitting...</div>
            </div>
		</div>
	</form>
	<!--<script type="text/javascript" src="/_js/validator.js"></script>-->
	<script language="JavaScript" type="text/javascript">
	//make sure all necessary fields have been completed
	frmvalidator = new Validator("pForm");
	//frmvalidator.addValidation("firstName","req","Your first name is required");
	frmvalidator.addValidation("senderName","req","Your name is required");
	frmvalidator.addValidation("eSender","req","Your email address is required");
	frmvalidator.addValidation("eSender","email","Your email must be valid");
	//frmvalidator.addValidation("eRecip","req","Your recipients's email address is required");
	//frmvalidator.addValidation("eRecip","email","Your recipients's email must be valid");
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












