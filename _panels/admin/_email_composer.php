<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
#accessData('setupPrefs','master'); - done in _setup.php now
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=7" />
    <title>Email Composer</title>
    <script type="text/javascript" src="/_js/shared.js"></script>
    <script type="text/javascript" src="/_js/validator.js"></script>
    <script type="text/javascript" src="/_js/jquery/jquery-1.3.2.min.js"></script>
    <script type="text/javascript" src="/_js/jquery/jquery.easing.1.3.js"></script>
    <link href="/_css/shared.css" rel="stylesheet" type="text/css" />
</head>
<body style="background:#f6f6f6;">
	<?php 
    //clean possible sent variables (but DONT escape)
    $varList=array('rt','tbl','act','id','subject','msg','recipients','name','mailertitle');
    foreach($varList as $curItem){@$$curItem.=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
    ?>
    <div align="left" style="margin:15px;">
    <form action="<?php print $_SERVER['REQUEST_URI']; ?>" method="post" enctype="multipart/form-data" name="pForm" id="pForm" style="margin:0px;">	
        <?php
        switch($rt){ 
            case 'em': 
				//if a tbl was provided, do any special setup based on that tbl
				switch($tbl){
					case '_usracts':
						$subject=$_SESSION['masterPrefs']['acct'.ucfirst($act).'Subject'];
						$msg=$_SESSION['masterPrefs']['acct'.ucfirst($act).'Message'];
						$uRes=processDB('query',"SELECT `eAdd` FROM `_usracts` WHERE `id`='".$id."'");
						$uRow=processDB('assoc',$uRes);
						$recipients=decryptData(accessData('encstr'),$uRow['eAdd']);
					break;
               default:
                  $subject=$_SESSION['masterPrefs'][$tbl.ucfirst($act).'Subject']??"";
                  $msg=$_SESSION['masterPrefs'][$tbl.ucfirst($act).'Message']??"";
               break;
				}
				//now setup html inputs
				?>
				<input type="hidden" id="rt" name="rt" value="emGo" />
				<input type="hidden" id="tbl" name="tbl" value="<?php print $tbl; ?>" />
				<input type="hidden" id="act" name="act" value="<?php print $act; ?>" />
				<input type="hidden" id="id" name="id" value="<?php print $id; ?>" />
				<table border="0" cellpadding="0" cellspacing="5" style="margin-top:10px;">
					<tr>
					<td align="right" width="1" valign="top">&nbsp;</td>
					<td align="left"><span style="font-weight:bold;font-size:12px;"><?php print !empty($mailertitle)?$mailertitle:$_SESSION['sitePanels'][$tbl]['sgl'].' Email Composer'; ?></span></td>
					</tr><tr>
					<td align="right" width="1" valign="top">Recipients:&nbsp;</td>
					<td align="right"><textArea id="recipients" name="recipients" style="width:400px;" rows="3"><?php print is_array($recipients)?implode(',',$recipients):$recipients; ?></textArea></td>
					</tr><tr>
					<td align="right" width="1" valign="top">Subject:&nbsp;</td>
					<td align="right"><input type="text" id="subject" name="subject" style="width:400px;" value="<?php print str_replace('"',"'",$subject); ?>" /></td>
					</tr><tr>
					<td align="right" width="1" valign="top">Message:&nbsp;</td>
					<td align="right"><textArea id="msg" name="msg" style="width:400px;height:175px;"><?php print str_replace('#NAME#',($name??""),$msg); ?></textArea></td>
					</tr><tr>
					<td align="right" colspan="2">
					<!--<div class="cssBtn" style="float:right;margin-top:10px;margin-left:10px;"><nobr><a 
					href="javascript:parent.Shadowbox.close();" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr></div>-->
					<div class="cssBtn" style="float:right;margin-top:10px;margin-left:10px;">
						<nobr><a href="javascript:window.top.close();" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
					</div>
					<div class="cssBtn" style="float:right;margin-top:10px;" id="submitBtn">
						<nobr><a href="javascript:document.pForm.submit();" onclick="javascript:return document.pForm.onsubmit();" 
						class="cssBtnHot"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Send&nbsp;Message&nbsp;</a></nobr>
					</div>
					</td>
					</tr>
				</table>
				<script language="JavaScript" type="text/javascript">
				//make sure all necessary fields have been completed
				frmvalidator = new Validator("pForm");
				//frmvalidator.addValidation("name","req","Please enter your name");
				//frmvalidator.addValidation("eAdd","req","Please enter an email address");
				//frmvalidator.addValidation("eAdd","email","The email address must be valid");
				frmvalidator.addValidation("subject","req","Please enter a subject");
				frmvalidator.addValidation("msg","req","Please enter a message");
				frmvalidator.setAddnlValidationFunction(formSubmitCK);
				//add any final scripting or testing before form submission
				function formSubmitCK(){
					//if we got here, send the current URL to the email recipient
					$("#submitBtn").html("submitting...");
					return true;
				}
				</script>
				<?php
            break;
            case 'emGo': 
				switch($tbl){
					case '_usracts':
						$GLOBALS['Sender']=decryptData(accessData('encstr'),$_SESSION['masterPrefs']['acctAlertEmail']);
					break;
               default:
                  if(!empty($_SESSION['masterPrefs'][$tbl.'AlertEmail'])){$GLOBALS['Sender']=decryptData(accessData('encstr'),$_SESSION['masterPrefs'][$tbl.'AlertEmail']);}
               break;
				}
				//build and send the referral email
				$GLOBALS['Subject']=$subject?$subject:'Message from '.$_SERVER['HTTP_HOST'];
				$GLOBALS['Recipient']=$recipients;
				$GLOBALS['Message']=$msg;
            $GLOBALS['htmlMsg']=addHTMLEmailTemplate($msg,$GLOBALS['Subject']); //5-14-26 NOPAIN addHTMLEmailTemplate($msg="",$title="",$rt="",$retNonTemplate=0,$altTemplate="",$noAddHTML=0,$unsubLink="")
				//now attempt to deliver the message
				#$recipCt=count(explode(',',$recipients)); #error_log($recipCt);
				#$mRes=sendEmail('generalForm',$recipCt>20 || !accessData('liveServer')?1:0);
				$mRes=sendEmail('generalForm',accessData('liveServer')?0:1);
				$alert=!$mRes?"Sorry, we were unable to send your email.<br />Please try again.":"Your email was sent successfully.";
				if($mRes){
					//process any table/record specific action if the email was sent successfully
					switch($tbl){
						case '_usracts':
							$uRes=processDB('query',"UPDATE `_usracts` SET `statusMsgSent`='".time()."' WHERE `id`='".$id."'");
						break;
					}
				}
				?>
                <div style="text-align:center;">
                    <div class="bold" style="color:#990000;font-weight:bold;margin-top:70px;text-align:center;"><?php print $alert; ?></div>
                    <div class="cssBtn" style="margin-top:30px;width:66px;margin-left:auto;margin-right:auto;">
                        <nobr><a href="javascript:opener.refreshPanel();window.top.close();" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
                    </div>
                </div>
                <?php
            break;
        }
        ?>
        </form>
    </div>
</body>
</html>







