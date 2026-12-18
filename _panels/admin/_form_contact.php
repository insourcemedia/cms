<?php require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Form Group Email</title>
<script type="text/javascript" src="/_js/shared.js"></script>
<script type="text/javascript" src="/_js/validator.js"></script>
<script type="text/javascript" src="/_js/jquery/jquery-1.3.2.min.js"></script>
<script type="text/javascript" src="/_js/jquery/jquery.easing.1.3.js"></script>
<meta http-equiv="X-UA-Compatible" content="IE=7" />
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
</head>
<body style="background:#f6f6f6;">
	<?php 
    //clean possible sent variables (but DONT escape)
    $varList=array('fID','p','subject','msg','title','recipients');
    foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
    ?>
    <div align="left" style="margin:15px;">
    <form action="<?php print $_SERVER['REQUEST_URI']; ?>" method="post" enctype="multipart/form-data" name="pForm" id="pForm" style="margin:0px;">	
        <?php
        switch($p){ 
            case 'em': 
				//setup email list based on submissions to this formr
				if(!$fID){
					print 'No Form ID Specified,<br />Please Try Again.';
				}else{
					//grab form setup data
					$altDbOpen=accessData('altTableDbCheck','connect','_form_setup');
					$fRes=processDB('query',"SELECT `title` FROM `_form_setup` WHERE `id`='".$fID."' LIMIT 1");
					$fRow=processDB('assoc',$fRes);
					if($altDbOpen){connectDB();$altDbOpen=0;}
					//grab email recipients
					$recipients=array();
					$altDbOpen=accessData('altTableDbCheck','connect','_form_data');
					@$dRes=processDB('query',"SELECT `data` FROM `_form_data` WHERE `formID`='".$fID."' AND `draft`!='1' AND `data` LIKE '%s:2:\"tp\";s:13:\"Email Address\";%'");
					while(@$dRow=processDB('assoc',$dRes)){
						$data=unserialize($dRow['data'],['allowed_classes'=>false]);
						$emFound=0;
						foreach($data as $qa){ 
							if(strpos($qa['tp'],'Email')!==false && $qa['a'][0] && $qa['a'][0]!='--'){
								$recipients[]=decryptData(accessData('encstr'),$qa['a'][0]);
								$emFound==1; break;
							}
							if($emFound==1){break;}
						}
					}
					if($altDbOpen){connectDB();$altDbOpen=0;}
					//now setup html inputs
					?>
					<input type="hidden" id="p" name="p" value="emGo" />
					<!--<input type="hidden" id="fID" name="fID" value="<?php #print $fID; ?>" />-->
					<!--<input type="hidden" id="title" name="title" value="<?php #print str_replace('"',"'",$fRow['title']); ?>" />-->
					<table border="0" cellpadding="0" cellspacing="5" style="margin-top:10px;">
						<tr>
						<td align="left" colspan="2"><span style="font-weight:bold;"><?php print $fRow['title']; ?></span>
						<div style="color:#ff0000;padding-bottom:10px;"><?php print '* Email will be sent to '.count($recipients).' recipient'.(count($recipients)!=1?'s':'').'.'; ?></div></td>
						</tr><tr>
						<td align="right" width="1" valign="top">Recipients:&nbsp;</td>
						<td align="right"><textArea id="recipients" name="recipients" style="width:450px;height:55px;"><?php print implode(', ',$recipients); ?></textArea></td>
						</tr><tr>
						<td align="right" width="1" valign="top">Subject:&nbsp;</td>
						<td align="right"><input type="text" id="subject" name="subject" style="width:450px;" value="<?php print str_replace('"',"'",$fRow['title']); ?>" /></td>
						</tr><tr>
						<td align="right" width="1" valign="top">Message:&nbsp;</td>
						<td align="right"><textArea id="msg" name="msg" style="width:450px;height:175px;"></textArea></td>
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
				}
            break;
            case 'emGo': 
				//build and send the referral email
				$GLOBALS['Subject']=$subject?$subject:'Message from '.$_SERVER['HTTP_HOST'];
				$GLOBALS['Recipient']=$recipients;
				$GLOBALS['Message']=$msg;
				//now attempt to deliver the message
				$mRes=sendEmail('generalForm',accessData('liveServer')?0:1);
				$alert=!$mRes?"Sorry, we were unable to send your email.<br />Please try again.":"Your email was sent successfully.";
				?>
                <div style="text-align:center;">
                    <div class="bold" style="color:#990000;font-weight:bold;margin-top:70px;text-align:center;"><?php print $alert; ?></div>
                    <div class="cssBtn" style="margin-top:30px;width:66px;margin-left:auto;margin-right:auto;">
                        <nobr><a href="javascript:window.top.close();" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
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







