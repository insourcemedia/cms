<?php
function displaySetup(){
	global $body, $alert;
	ob_start(); ?>
    <td align="center" valign="top" style="padding:10px 20px 40px 20px;">
		<div class="borderAll2 borderRoundLG rowOdd">
			<table width="730" border="0" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
				<tr>
				<td align="center" valign="top" class="bodyBold"><?php
                    if($_SESSION['userProfile']['reqMfaPwd']){ ?>
						<h1 style="padding:15px 10px 15px 10px;margin:0px;border-bottom:1px solid #ccc;" class="borderRoundTop welcomeHeader">
                        Login Authentication Required<br /><span style="display:block;padding-top:10px;line-height:18px;font-size:12px;color:#9a2f39;">An authentication code has been sent to <?php //from clientData("mailFrom_def")
                        print $_SESSION['userProfile']['eAdd']; ?>.<br />Please enter that code below to proceed.</span><div style="padding-top:8px;"><a class="cssBtn" href="/_libs/access_router.php?accessArea=adminPanels&openNavFS=1&loginReload=1" target="_top">Resend Code</a></div></h1>
                        <div style="padding-top:10px;background:url(/_images/shared/crosshatch-lite.png);">
                            <div style="padding:5px 20px 20px 20px;">
                                <table border="0" cellpadding="5" cellspacing="0" style="border-collapse:collapse;">
                                    <tr>
                                    <td align="right" width="45%">Authentication Code:</td>
                                    <td align="left" width="55%"><input name="mfaCode" id="mfaCode" value="" type="text" style="width:150px;" /></td>
                                    </tr><tr>
                                    <td align="right">Remember This Device:</td>
                                    <td align="left">
                                        <input type="radio" value="yes" name="mfaRemember" id="mfaRemember_yes" /> <label for="mfaRemember_yes">Yes</label> &nbsp; &nbsp;
                                        <input type="radio" value="no" name="mfaRemember" id="mfaRemember_no" /> <label for="mfaRemember_no">No</label>
                                    </td>
                                    </tr><tr>
                                    <td align="center" colspan="2" style="padding-top:19px;">
                                        <a id="mfaProcessBtn" href="javascript:void(0);" onclick="processMFA();" class="cssBtn">Submit Code</a>
                                        <a id="mfaProcessingBtn" href="javascript:void(0);" class="cssBtn" style="display:none;"><span style="color:#444;">Submitting...</span></a>
                                    </td>
                                    </tr>
                                </table>
                                <script type="text/javascript">
                                    function processMFA(){
                                        if($("#mfaCode").val()==""){alert("Please enter an access code");$("#mfaCode").focus();return;}
                                        $("#mfaProcessBtn").css('display','none');
                                        $("#mfaProcessingBtn").css('display','');
                                        $.post("/_panels/admin/_users.php",{'mfa':1,'uid':<?php print $_SESSION['userProfile']['userRecID']; ?>,'mcd':$("#mfaCode").val(),'mrm':$('input[name="mfaRemember"]:checked').val()},function(data){
                                            data=data.split('|');
                                            alert(data[1]);
                                            if(data[0]=='success'){
                                                window.top.location.reload();
                                            }else{
                                                $("#mfaProcessBtn").css('display','');
                                                $("#mfaProcessingBtn").css('display','none');
                                            }											 
                                        });
                                    }
                                </script>
                            </div>
                        </div>
                    <?php
					}else{
                  if($_SESSION['userProfile']['reqPwdReset']){ ?>
						<h1 style="padding:15px 10px 15px 10px;margin:0px;border-bottom:1px solid #ccc;" class="borderRoundTop welcomeHeader">
                        Admin Password Reset Required<br /><span style="line-height:30px;font-size:12px;color:#9a2f39;">Please create a new admin password and click <em>Update Password</em></span></h1>
                   		<div style="padding-top:10px;background:url(/_images/shared/crosshatch-lite.png);">
                        <?php 
                        }else{ ?>
                            <h1 style="padding:15px 10px 15px 10px;margin:0px;border-bottom:1px solid #ccc;" class="borderRoundTop welcomeHeader"><nobr>Welcome to the <span class="emColor1">
                            <?php print $_SERVER['HTTP_HOST']; ?></span> Admin Control Panel</nobr>
                            <br /><span class="emColor2" style="line-height:30px;font-size:12px;">Please select an area from the dropdown menu above</span></h1>
                            <img src="/_images/logos/<?php print accessData('adminLogoSmallAlt')?accessData('adminLogoSmallAlt'):'small.jpg'; ?>" alt="" border="0" style="margin:15px 0px 15px 0px;border:1px solid rgb(190,190,190);">
                            <?php if(accessData('welcomePagePswdReset') && accessData('loginFields')>1){ ?>
                            <div style="border-top:1px solid #ccc;padding-top:10px;background:url(/_images/shared/crosshatch-lite.png);">
                                <h3>Admin access password reset</h3>
                                <p style="font-weight:normal;">You may update your admin password at any time using the form below</p>
                            <?php } ?>
                        <?php }
                        if($_SESSION['userProfile']['reqPwdReset'] || (accessData('welcomePagePswdReset') && accessData('loginFields')>1)){ ?>
                            <div style="padding:5px 20px 20px 20px;">
                                <!--<form action="#" method="post" enctype="multipart/form-data" name="pswdReset" id="pswdReset" style="margin:0px;padding:0px;" onsubmit="checkAdminPwdUpdate();return false;">-->
                                <table border="0" cellpadding="5" cellspacing="0" style="border-collapse:collapse;">
                                    <tr>
                                    <td align="right" width="45%">New Password:</td>
                                    <td align="left" width="55%"><input name="newPswd" id="newPswd" value="" type="password" style="width:150px;" /></td>
                                    </tr><tr>
                                    <td align="right">New Password Again:</td>
                                    <td align="left"><input name="newPswd2" id="newPswd2" value="" type="password" style="width:150px;" /></td>
                                    </tr><?php if(!empty($_SESSION['sitePanels']['_users']['strongPswdReq']) || !empty(accessData('adminConfig','strongPswdReq'))){ ?><tr>
                                    <td align="center" colspan="2" style="padding-top:19px;">
                                    <div style="background:#fefefe;border:1px solid #bbb;border-radius:6px;padding:10px 15px;text-align:left;box-sizing:border-box;color:#446633;font-style:italic;">
                                    Password Requirements:<ul>
                                    <li><?php $minChars=!empty(accessData('adminConfig','pswdMinChars'))?accessData('adminConfig','pswdMinChars'):10; print $minChars; ?> characters minimum</li>
                                    <li>1 lowercase character</li>
                                    <li>1 uppercase character</li>
                                    <li>1 number</li>
                                    <li>1 symbol</li>
                                    </ul>
                                    </div>
                                    </td>
                                    </tr><?php } ?><tr>
                                    <td align="center" colspan="2" style="padding-top:19px;">
                                        <!--<input type="submit" class="cssBtn" value="Update Password" />-->
                                        <a id="pwdUpdateBtn" href="javascript:void(0);" onclick="checkAdminPwdUpdate();" class="cssBtn">Update Password</a>
                                        <a id="pwdUpdatingBtn" href="javascript:void(0);" class="cssBtn" style="display:none;"><span style="color:#444;">Updating...</span></a>
                                    </td>
                                    </tr>
                                </table>
                                <!--</form>-->
                                <script type="text/javascript">
                                    function checkAdminPwdUpdate(){
                                        if($("#newPswd").val()==""){alert("Please enter a new password");$("#newPswd2").focus();return;}
                                        if($("#newPswd2").val()==""){alert("Please re-enter your new password");$("#newPswd2").focus();return;}
                                        if($("#newPswd").val()!=$("#newPswd2").val()){alert("Your new passwords do not match");$("#newPswd").focus();return;}
                                        $("#pwdUpdateBtn").css('display','none');
                                        $("#pwdUpdatingBtn").css('display','');
                                        $.post("/_panels/admin/_users.php",{'upd':1,'uid':<?php print $_SESSION['userProfile']['userRecID']; ?>,'npw':$("#newPswd").val()},function(data){
                                            data=data.split('|');
                                            alert(data[1]);
                                            if(data[0]=='success'){
                                                window.top.location.reload();
                                            }else{
                                                $("#pwdUpdateBtn").css('display','');
                                                $("#pwdUpdatingBtn").css('display','none');
                                            }											 
                                        });
                                    }
                                </script>
                            </div>
                        </div>
                    <?php }
                    } ?>
    			</td>
				</tr>
			</table>
		</div>
    </td>
    <?php
	$body.=ob_get_contents();ob_end_clean();
	//now check to see if the current user needs to change his or her name and password!
	if(!@$_SESSION['adminRenameWarning'] && $_SESSION['userID']=='admin'){
		$alert.="<script language='JavaScript' type=\"text/javascript\">alert('Please change your login information. \\n The word \"admin\" should not be used.');</script>";
		//only show this alert once per session
		$_SESSION['adminRenameWarning']=1;
	}
}
?>