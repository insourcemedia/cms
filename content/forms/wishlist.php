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
	$GLOBALS['Subject']=$senderName." has sent you a ".$_SERVER['HTTP_HOST']." wish list";
	$GLOBALS['Sender']=$eSender;
	$GLOBALS['Recipient']=$eRecip;
	$GLOBALS['Message']=$senderName." sent you a ".$_SERVER['HTTP_HOST']." wish list:";
	
	@$uRes=processDB('query',"SELECT `wishList` FROM `_usracts` WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
	@$uRow=processDB('assoc',$uRes);
	$wSv=explode(',',$uRow['wishList']); $wIDs=array(); foreach($wSv as $v){$v=intval($v); if(!in_array($v,$wIDs)){$wIDs[]=$v;}} //generate a list of unique item IDs - there may be multiple wishlist items with options for any ID
	@$wRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1' AND `id` IN (".implode(',',$wIDs).") ORDER BY FIELD(`id`,".implode(',',$wIDs).")");
	$wRows=array(); while($wRow=processDB('assoc',$wRes)){$wRows[$wRow['id'].'_']=$wRow;}										
	//output wishlist selections based on wSv values
	foreach($wSv as $wItm){
		$wItm=explode('|',$wItm); $wItmCkID=$wItm[0].'_'; $wItmOpt=$wItm[1];
		if(array_key_exists($wItmCkID,$wRows)){ //if found, update the layout with this item
			$wRow=$wRows[$wItmCkID]; $wRowCt++; $itmLink=prepActionLink($wRow['id'],'html|_estore_items',"href",urlPrepString($wRow['title']));
			$wItmInv=$wRow['inventory'];
			if($wItmOpt && $wRow['invArray']){
				$itemOpts=unserialize($wRow['invArray'],['allowed_classes'=>false]);
				$wItmInv=intval($itemOpts[$wItmOpt]);
			}
			$GLOBALS['Message'].="\n\n".$wRow['title'].($wItmOpt?' -- '.($wRow['optsTitle']?$wRow['optsTitle']:$_SESSION['masterPrefs']['itemOptsTitle']).': '.$wItmOpt:'');
			if($_SESSION['masterPrefs']['showInventory']){$GLOBALS['Message'].=' ('.$wItmInv.' available)';}
			$GLOBALS['Message'].="\n".prepActionLink($wRow['id'],'html|_estore_items',"hrefAbs",urlPrepString($wRow['title']));
		}
	}
	
	$GLOBALS['Message'].=($msg?"\n\nA message from ".$senderName.":\n\n".$msg:"");
	
	$res=sendEmail('generalForm',accessData('liveSite'?0:1));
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
			<?php print $alert?'<span style="color:#'.(strpos($alert,'success')!==false?'009900':'990000').';">'.$alert.'</span>':'Send your wish list and a message to a friend'; ?>
			<div style="width:310px;padding-top:5px;">
            	<table border="0" cellpadding="0" cellspacing="0">
                <tr>
                <td align="right" style="font-weight:bold;">Your Name:</td>
            	<td><input type="text" id="senderName" name="senderName" style="width:200px;margin-left:10px;" 
                value="<?php print @$senderName?$senderName:($_SESSION['usract']['firstName']?$_SESSION['usract']['firstName']:''); ?>" /></td>
                </tr><tr>
                <td align="right" style="font-weight:bold;">Your Email:</td>
                <td><input type="text" id="eSender" name="eSender" style="width:200px;margin-left:10px;" 
                value="<?php print @$eSender?$eSender:($_SESSION['usract']['eAdd']?decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']):''); ?>" /></td>
                </tr><tr>
               	<td align="right" style="font-weight:bold;">Friend's Email:</td>
                <td><input type="text" id="eRecip" name="eRecip" style="width:200px;margin-left:10px;" value="<?php print @$eRecip?$eRecip:''; ?>" /></td>
              	</tr><tr>
               	<td align="right" valign="top" style="font-weight:bold;padding-top:5px;">Your Message:</td>
                <td><textarea style="width:200px;margin-left:10px;" rows="4" id="msg" name="msg"><?php print @$msg?$msg:''; ?></textarea></td>
                </tr>
                </table>
            </div>
            <div style="margin-top:10px;">
                <div id="subFormSubmit"><input type="submit" class="cssBtn1" value="Send Wish List" /></div>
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
		$("#subFormSubmit").css('display','none');
		$("#subFormProcess").css('display','block');
		return true;
	}
	inputsConfig(); //configure input styling - function setup in site.js script
	</script>
<?php } ?>
</div>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/ol_footer.php"); ?>












