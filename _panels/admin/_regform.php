<?php

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

function displaySetup(){
	global $body, $panelData, $curPanel;
	//reset alert variable
	$alert=""; $recAlts=""; $regTable=$GLOBALS['tSetupData'][1]; 
	$dateCol="reg_date"; $dateList=array(); $dateVars=array('month'=>'n','day'=>'j','year'=>'Y');
	
	//PROCESS PREF DATA
	//make sure a preferences row exists for this information, and create it if it does not
	$prevRes=processDB('query',"SELECT * FROM `_site_setup` WHERE `name`='".$regTable."' LIMIT 1");
	if(processDB('rowCt',$prevRes)==0){
		$addRes=processDB('query',"INSERT INTO `_site_setup` (`id`,`name`,`prefs`,`tStamp`) VALUES('0','".$regTable."','".serialize(array())."','".time()."')");
		$prevRes=processDB('query',"SELECT * FROM `_site_setup` WHERE `name`='".$regTable."' LIMIT 1");
		$newRecord=1;
	}
	//update the prefs if requested
	if(strip_tags($_REQUEST["updatePrefs"])){
		//get saved values for the current site setup prefs and setup new pref values array
		$prevRow=processDB('assoc',$prevRes); $prevPrefs=unserialize($prevRow['prefs'],['allowed_classes'=>false]); $prefValues=array();
		//now clean all sent values - NOTE we'll need to make an exception here if we're ever handling any HTML
		#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
		foreach($_REQUEST as $key => $val){
			$prefValues[$key]=@checkSlashes($val,0,0,0,0,1,0);
			//if the current value has changed, record that change here - NOTE that we skip this for new records since the current values are initial and did not replace or update anything
			#if(!$newRecord && $prefValues[$key]!=$prevPrefs[$key]){$recAlts.=($recAlts?'<hr />':'').'<strong>'.$key.' changed to:</strong> '.$prefValues[$key].' <strong>from:</strong> '.$prevPrefs[$key];}
		}
		//convert the start and stop dates to date strings for storage
		$prefValues['startDate']=$prefValues['year3'].'-'.$prefValues['month3'].'-'.$prefValues['day3'].' 00:00:00';
		$prefValues['endDate']=$prefValues['year4'].'-'.$prefValues['month4'].'-'.$prefValues['day4'].' 23:59:59';
		//update the current preference record	
		$res2=processDB('query',"UPDATE `_site_setup` SET `prefs`='".escapeString(serialize($prefValues))."' WHERE `name`='".$regTable."' LIMIT 1");
		$alert=$res2?'Your setup preferences have been saved.':'Sorry, unable to process your changes at this time.';
		#if($res2){updateAdminLog($regTable,0,$panelData['sgl'],($newRecord?'Added ':'Updated ').ucfirst($regTable),$recAlts);}
	}
	//get the existing site setup data - or add this row to the _site_setup if it doesn't yet exist
	$pRes=processDB('query',"SELECT `prefs` FROM `_site_setup` WHERE `name`='".$regTable."' LIMIT 1");
	if(processDB('rowCt',$pRes)>0){$pRow=processDB('assoc',$pRes);$prefs=unserialize($pRow['prefs'],['allowed_classes'=>false]);}else{$prefs=array();}
	//setup start and stop date values - saved dates or today if none are available
	$startDate=$prefs['startDate']?strtotime($prefs['startDate']):time();
	$dateList['month3']=date("n",$startDate);
	$dateList['day3']=date("j",$startDate);
	$dateList['year3']=date("Y",$startDate);
	$endDate=$prefs['endDate']?strtotime($prefs['endDate']):time();
	$dateList['month4']=date("n",$endDate);
	$dateList['day4']=date("j",$endDate);
	$dateList['year4']=date("Y",$endDate);
	
	//now set up values for the date select boxes
	foreach($dateVars as $name => $code){
		if(strpos($name,'month')===0){$numList=array(1,12);}
		if(strpos($name,'day')===0){$numList=array(1,31);}
		if(strpos($name,'year')===0){$numList=array(2011,2016);}
		for($i=3;$i<=4;$i++){
			//now set up each date select list
			$filterSelect='<select name="'.$name.$i.'" id="'.$name.$i.'">';
			for($ii=$numList[0];$ii<=$numList[1];$ii++){
				$filterSelect.='<option';
				if($dateList[$name.$i]==$ii){$filterSelect.=' selected';}
				$filterSelect.='>'.$ii.'</option>';
			}
			$filterSelect.='</select>';
			//now use the name variable to hold the select data for this specific select list
			eval("\$".$name.$i."=\$filterSelect;");
		}
	}

	//PROCESS REG DATA
	//include any custom folder processing if requested
	if(@$_SESSION['sitePanels'][$curPanel]['customProcess']){require_once("_regform_".$GLOBALS['tSetupData'][1].".php");}
	//get a count of all current registrants for display
	$result=processDB('query',"SELECT `id` FROM `".$regTable."`");
	$regToDate=processDB('rowCt',$result);
	//set up the default start date as the earliest date any entry was made (or today if no entries are found), and set the end date to the current date
	foreach($dateVars as $name => $code){
		for($i=1;$i<=2;$i++){$dateList[$name.$i]=intval(date($code));}
	}
	//if any entries are found, use the earliest as the start date
	@$startResult=processDB('query',"SELECT `".$dateCol."` FROM `".$regTable."` ORDER BY `".$dateCol."` ASC LIMIT 1");
	if(@processDB('rowCt',$startResult)>0){
		@$startRow=processDB('array',$startResult);
		foreach($dateVars as $name => $code){$dateList[$name.'1']=intval(date($code,strtotime(@$startRow[$dateCol])));}
	}
	//now set up values for the date select boxes
	foreach($dateVars as $name => $code){
		if(strpos($name,'month')===0){$numList=array(1,12);}
		if(strpos($name,'day')===0){$numList=array(1,31);}
		if(strpos($name,'year')===0){$numList=array($dateList['year1'],$dateList['year2']);}
		for($i=1;$i<=2;$i++){
			//now set up each date select list
			$filterSelect='<select name="'.$name.$i.'" id="'.$name.$i.'">';
			for($ii=$numList[0];$ii<=$numList[1];$ii++){
				$filterSelect.='<option';
				if($dateList[$name.$i]==$ii){$filterSelect.=' selected';}
				$filterSelect.='>'.$ii.'</option>';
			}
			$filterSelect.='</select>';
			//now use the name variable to hold the select data for this specific select list
			eval("\$".$name.$i."=\$filterSelect;");
		}
	}
	ob_start(); ?>
	<td width="100%" align="center"><h1><?php print $panelData['plr']; ?> Results</h1>
        <?php #if($alert){print '<div align="center" style="color:#FF0000;font-weight:bold;margin-bottom:10px;font-size:13px;">'.$alert.'</div>';} ?>
		<?php 
		//include any custom folder processing if requested
		if(@$_SESSION['sitePanels'][$curPanel]['customProcess']){print customReg('subtitle');}
		?>
		<table width="480" border="1" cellspacing="0" cellpadding="7" class="tableSetup" style="margin-top:10px;">
		  <tr class="tableHeader">
			<td colspan="2" align="center" class="bodySmallPlain" height="40">
			<div class="bodySmallBold" style="margin-bottom:5px;">Total Participants:&nbsp;<span class="emColor1"><?php print $regToDate; ?></span></div>
			<div class="bodySmallPlain">Download .xls of <em><?php print $panelData['plr']; ?></em> results aquired between the following dates:</div>
			</td>
		  </tr><tr class="rowEven">
			<td align="center" width="50%" class="bodySmallBold"><div style="padding-bottom:7px;">--- Start Date ---</div>
				<?php print '<nobr>'.$month1."/".$day1."/".$year1.'</nobr>'; ?>
			</td><td align="center" width="50%" class="bodySmallBold"><div style="padding-bottom:7px;">--- End Date ---</div>
				<?php print '<nobr>'.$month2."/".$day2."/".$year2.'</nobr>'; ?>
			</td>
		  </tr><tr>
			<td colspan="2" align="center" valign="middle" width="30%" class="bodySmallPlain" height="40" style="background-color:#dedede;">
			<table width="1" border="0" cellspacing="0" cellpadding="0">
				<tr><td align="center" style="border:0px;">
				<div class="cssBtn" style="display:block;float:right;">
				<!--<nobr><a href="javascript:top.adminXlsOutput('/_panels/scripts/_xls_regform.php?curPanel=<?php #print $curPanel; ?>');" onClick="javascript:return document.tableForm.onsubmit();" class="cssBtnHot">-->
				<nobr><a href="javascript:top.adminXlsOutput('/_panels/scripts/_xls_regform.php?curPanel=<?php print $curPanel; ?>');" class="cssBtnHot">
				<img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Download&nbsp;.xls&nbsp;</a></nobr>
				</div>
				</td></tr>
			</table>
			</td>
		  </tr>
		</table>
	</td>
    </tr><tr>
	<td width="100%" align="center" style="padding-top:30px;"><h1><?php print $panelData['plr']; ?> Setup</h1>
        <table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top:0px;">
            <tr><td align="center" valign="top">
                <?php if($alert){print '<div align="center" style="color:#FF0000;font-weight:bold;margin-bottom:10px;font-size:13px;">'.$alert.'</div>';} ?>
                <table class="tableSetup" cellpadding="8" cellspacing="0">
                    <tr class="bodyBold" style="background-color:#dedede;">
                    <td align="center">Item</td><td align="center">Value</td>
                    </tr><tr>
                    <td align="right" >Start Date:<!--<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">receives store alerts</span>--></td>
                    <td align="left"><?php print '<nobr>'.$month3."/".$day3."/".$year3.'</nobr>'; ?>&nbsp;&nbsp;</td>
            		</tr><tr>
                    <td align="right" >End Date:<!--<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">receives store alerts</span>--></td>
                    <td align="left"><?php print '<nobr>'.$month4."/".$day4."/".$year4.'</nobr>'; ?>&nbsp;&nbsp;</td>
            		</tr><tr>
                    <td align="right" >Admin Email:<!--<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">receives store alerts</span>--></td>
                    <td align="left"><input type="text" name="adminEmail" id="adminEmail" value="<?php print $prefs['adminEmail']; ?>" size="30" style="margin:0px;width:310px;" />&nbsp;&nbsp;</td>
            		</tr><tr>
                    <td align="right">Submit Success Alert:</td>
                    <td align="left"><textarea name="submitSuccess" id="submitSuccess" style="width:310px;" rows="4"><?php print $prefs['submitSuccess']; ?></textarea></td>
                    </tr><tr>
                    <td align="right">Submit Failed Alert:</td>
                    <td align="left"><textarea name="submitFail" id="submitFail" style="width:310px;" rows="4"><?php print $prefs['submitFail']; ?></textarea></td>
                    </tr><tr>
                    <td align="right">Send Thank You Email:</td>
                    <td align="left"><select name="sendEmail" id="sendEmail">
                    <option value="no"<?php print (!$prefs['sendEmail'] || $prefs['sendEmail']=='no')?' selected':''; ?>>No</option>
                    <option value="yes"<?php print $prefs['sendEmail']=='yes'?' selected':''; ?>>Yes</option>
                    </select></td>
                    </tr><tr>
                    <td align="right">Thank You Email Subject:</td>
                    <td align="left"><input type="text" name="emailSubject" id="emailSubject" value="<?php print $prefs['emailSubject']; ?>" size="30" style="margin:0px;width:310px;" />&nbsp;&nbsp;</td>
            		</tr><tr>
                    <td align="right">Thank You Email Message:</td>
                    <td align="left"><textarea name="emailMsg" id="emailMsg" style="width:310px;" rows="10"><?php print $prefs['emailMsg']; ?></textarea></td>
                    </tr><tr>
                    <td colspan="2" style="background-color:#dedede;"><input type="hidden" name="updatePrefs" id="updatePrefs" value="0" />
            <div align="center">
                <div align="center" class="cssBtn" style="display:block;width:100px;">
                <nobr><a href="javascript:document.tableForm.submit();"  onclick="javascript:return document.tableForm.onsubmit();" 
                class="cssBtnHot"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Save&nbsp;Setup&nbsp;</a></nobr>
                </div>
            </div></td>
                    </tr>
                </table>
            </td></tr>
        </table>
        <script type="text/javascript">
		//make sure all necessary fields have been completed
		frmvalidator = new Validator("tableForm");
		frmvalidator.addValidation("adminEmail","email","Please enter a valid admin email address");
		frmvalidator.addValidation("submitSuccess","req","Please enter a submit success message");
		frmvalidator.addValidation("submitFail","req","Please enter a submit failure message");
		 frmvalidator.setAddnlValidationFunction(updatePrefs);
		function updatePrefs(){
            //alert(document.tableForm.bkgdColor1.value);
            decision=confirm("Are you sure you want to update these settings?");
            if(decision){
                $("#updatePrefs").val(1);
                return true;
            }else{
				return false;
			}
        }
        </script>
        
        
        
	</td>
	<?php $body.=ob_get_contents();ob_end_clean(); 
}
?>





