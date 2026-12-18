<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//grab any sent variables
#extract($_REQUEST);
if(strip_tags($_REQUEST['find'])){
	//PROCESS PASSWORD RECOVERY IF REQUESTED - NOTE WE ASSUME THIS IS CALLED VIA AJAX AND ONLY THE RESULTING ALERT TEXT WILL BE USED
	$sendPswd=0;
	$sendEmail=checkSlashes(strip_tags($_REQUEST['eAdd']));
	//table data for password checking will be send as a serialized array
	$ckTables=unserialize($_REQUEST['tbls'],['allowed_classes'=>false]);
	//check the specified tables for a matching email address - curCols will be a sub array(user email address column, user password column)
	foreach($ckTables as $curTable=>$ckCols){
		#error_log("SELECT * FROM `".$curTable."` WHERE `".$ckCols[0]."`='".escapeString($sendEmail)."'");
		@$pRes=processDB('query',"SELECT * FROM `".$curTable."` WHERE `".$ckCols[0]."`='".escapeString($sendEmail)."'");
		//if a match is found, set the sendPswd variable and exit the foreach loop
		if(processDB('rowCt',$pRes)>0){$pRow=processDB('assoc',$pRes);$sendPswd=$pRow[$ckCols[1]];break;}
	}
	//if a record for this user was found, email the user's password
	if($sendPswd){
		#global $sendPswd, $sendEmail;
		if(!sendEmail("pswdReminder")){
			$alert="Sorry, we are unable to send your password.<br />Please try again later.";
		}else{
			$alert="Your password reminder has been sent.";
		}
	}else{
		//this email address wasnt found, so alert the user here
		$alert="Sorry, we could not find an account<br />matching your email address.";
	}
	#error_log($alert);
	print $alert;
}else{
	//OTHERWISE SETUP THE RECOVERY FORM - NOTE THAT WE ASSUME THIS WILL BE USED AS A DIV, AND THAT THE CHECK TABLES SERIALIZED DATA WILL ALREADY BE AVAILABLE
	ob_start(); ?>
    
<!--NOTE THIS ASSUMES THE CSSBTN STYLES ARE AVAILABLE-->
<?php if(@$pr_shad){print '<div id="pswdRecoverDiv" align="left" style="background:url(/_images/shared/shadow.png) no-repeat bottom right;position:relative;width:341px;padding-bottom:8px;">';} ?>
<div align="left" <?php if(!@$pr_shad){print 'id="pswdRecoverDiv"';} ?> style="border:1px solid rgb(150,150,150);background:#f4f4f4;width:300px;padding:15px;">
    <div id="alertText" style="font-family:Verdana, Arial, Helvetica, sans-serif;font-weight:bold;font-size:11px;color:#ff0000;" 
    align="center"><?php if($alert){print $alert;} ?></div>
    <div style="padding-bottom:15px;font-family:Verdana, Arial, Helvetica, sans-serif;font-weight:bold;font-size:13px;"><nobr>Password Recover</nobr></div>
    <div style="font-family:Verdana, Arial, Helvetica, sans-serif;font-size:11px;">
        <div style="float:left;position:relative;top:4px;">Email Address:</div>
        <div style="float:right;"><input type="text" name="pr_eAdd" id="pr_eAdd" value="" style="width:180px;" /></div>
    </div>
    <?php 
    //if pr_tbls was not already provided, set it to default to the _users table
    if(!$pr_tbls){$pr_tbls=array('_users'=>array('userID','userPswd'));}
    ?>
    <input type="hidden" name="pr_tbls" id="pr_tbls" value="<?php print urlencode(serialize($pr_tbls)); ?>" />
    <div align="right" style="clear:both;padding-top:15px;">
        <div class="cssBtn" style="display:inline;margin-right:10px;">
            <nobr><a href="javascript:recoverPswd();" class="cssBtnHot"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Send Now&nbsp;</a></nobr>
        </div>
        <div class="cssBtn" style="display:inline;">
            <nobr><a href="javascript:togglePswdRecover('hide');" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></nobr>
        </div>
    </div>
    <div id="pswdRecoverAnim" align="center" style="display:none;position:absolute;left:0px;top:0px;width:100%;height:100%;background-color:#fff;">
        <div style="font-size:16px;font-weight:bold;margin-top:10px;line-height:normal;" align="center">Searching Users</div>
        <div style="font-size:13px;font-weight:bold;margin-top:10px;line-height:normal;" align="center">One Moment Please</div>
        <div align="center" style="margin-top:10px;"><img src="/_images/shared/loading3.gif" alt="" /></div>
    </div>
</div>
<?php if(@$pr_shad){print '</div>';} ?>

<script type="text/javascript">
function togglePswdRecover(dir){
	//alert($("#pswdRecoverDiv:parent"))
	switch(dir){
		case 'show': $("#pswdRecoverDiv").parent().css({display:'block',opacity:0}).fadeTo(150,1); break;
		case 'hide': $("#pswdRecoverDiv").parent().fadeOut(150,function(){$("#alertText").css({marginBottom:'0px'}).html('');$('#pr_eAdd').attr('value','');}); break;
	}
}
//function to initiate ajax call
function recoverPswd(){
	if($("#pswdRecoverAnim").css("display")=="none"){
		//if the loading animation is not up, put it up first and then return to make the ajax call
		$("#pswdRecoverAnim").css({display:'block',opacity:0}).fadeTo(150,1,function(){recoverPswd()});
	}else{
		//NOTE THAT THIS FUNCTION ASSUMES THE PRESENCE OF SHARED.JS AND JQUERY
		//alert('in getPswd');
		//fade up the loading animation
		//first, make sure the ajax object has been initialized (NOTE that this initializing function is in the shared.js script, so that script MUST be accessible)
		if(!xmlHttp){initOK=ajaxInit();}
		//now, make the server script call - first argument is the request send method (GET, POST), then the script path to call, then asynchronous (true) or synchronous (false)
		//xmlHttp.open("GET","/_libs/pswd_recover.php?find=1&eAdd="+$('#pr_eAdd').attr('value')+"&tbls="+$('#pr_tbls').attr('value'),"true");
		xmlHttp.open("POST","/_libs/pswd_recover.php","true");
		xmlHttp.onreadystatechange=function(){
			switch(xmlHttp.readyState){
				case 2:
					//alert('The request has been set up');
				break;
				
				case 4:
					//alert(xmlHttp.responseText);
					//alert('The request is complete'); /*this function will receive the xmlHttp.responseText value*/
					$("#pswdRecoverAnim").fadeOut(150);
					$("#alertText").css({marginBottom:'14px'}).html(xmlHttp.responseText);
				break;
			}
		}
		//xmlHttp.send(null);
		//send the values via post here
		xmlHttp.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
		xmlHttp.send("find=1&eAdd="+$('#pr_eAdd').attr('value')+"&tbls="+$('#pr_tbls').attr('value'));
	}
}
</script>
	<?php $pFormHTML=ob_get_clean();print $pFormHTML;
}
?>