<?php 
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	#$usrCkVal=checkSlashes($_REQUEST['usrCkVal'],0,0,0,0,1,0);
	//route, newRow, rID, rCt, rLn, rRecID
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}
#error_log('cur panel: '.$_SESSION['curPanel']);
$acctCorpEmail=$_SESSION['sitePanels'][$_SESSION['curPanel']]['showCorpEmail']&&accessData('accountsCorp')&&accessData('accountsCorpEmail')?1:0; //setup for MAS events

if($acctCreate){
   if(!$acctEmail||!$acctFirstName||!$acctLastName){print 'Error: not enough information provided to setup an account.';exit;}
   $eAdd=strtolower(trim($acctEmail)); 
   $eAddSave=escapeString(encryptData(accessData('encstr'),$eAdd,1));
   if(processDB('queryRowCt',"SELECT `id` FROM `_usracts` WHERE `eAdd`='".$eAddSave."'")){print 'Error: an account already exists with this email address.';exit;}
   $newPswd=makePswd(10);
   if(!processDB('query',"INSERT INTO `_usracts` (`id`,`firstName`,`lastName`,`eAdd`,`pswd`,`reqPwdReset`,`approved`) VALUES (0,'".escapeString($acctFirstName)."','".escapeString($acctLastName)."','".$eAddSave."','".escapeString(hashValue($newPswd,1))."','1','1')")){
      print 'Error: Unable to add new account - database update failed.';exit;
   }
   $insertID=processDB('insertID');
   if($acctAlert){
      $GLOBALS['Subject']=$_SERVER['HTTP_HOST']." : New User Account Created";
      $GLOBALS['Sender']=clientData("mailTo_accountAlerts");
      $GLOBALS['Recipient']=$eAdd;
      $GLOBALS['Message'].='Hello '.$acctFirstName.",\n\nA new user account has been created for you at ".$_SERVER['HTTP_HOST'].".".
      "\n\nYour temporary password is: ".$newPswd.".\n\nYou will be asked to create a new password the first time you log in.".
      "\n\nIf you have any questions about this new account, please contact us at ".clientData("mailTo_accountAlerts").".\n";
      $mRes=sendEmail("generalForm",accessData('liveSite')?0:1);
   }
   print $insertID.'|'.$acctFirstName.' '.$acctLastName.' - '.$eAdd;
   exit;
}

if($acctFetch){ //return JSON encoded object with all account data for requested user ID
	$retArray=array();
	@$pRow=processDB('queryAssoc',"SELECT * FROM `_usracts` WHERE `id`='".intval($acctFetch)."' LIMIT 1");
	//7-30-21 - if specific fields are requested, prep the values here - setup for Greensworld and _estore_transactions.php
	if($acctFields){
		$shipData=$pRow['shipping']?unserialize($pRow['shipping'],['allowed_classes'=>false]):array(); //unpack the shipping data
		$billData=$pRow['billing']?unserialize($pRow['billing'],['allowed_classes'=>false]):array(); //unpack the billing data
		$acctFields=checkSlashes($_REQUEST['acctFields'],0,0,0,1,1,0);//need to re-read the acctFields value WITHOUT HTML encoding added above
		$acctFields=json_decode($acctFields,1);
		foreach($acctFields as $k => $v){
			$pfx=substr($k,0,2);
			if($pfx=='s_' && $shipData[$v]){$retArray[$k]=$shipData[$v];}
			elseif($pfx=='b_' && $billData[$v]){$retArray[$k]=$billData[$v];}
			else{$retArray[$k]=$pRow[$v=='email'?'eAdd':$v];}
			if($v=='email'||$v=='eAdd'){$retArray[$k]=decryptData(accessData('encstr'),$retArray[$k]);}
		}
	}else{
		$retArray=$pRow;
		if($retArray['eAdd']){$retArray['eAdd']=decryptData(accessData('encstr'),$retArray['eAdd']);}
		if($retArray['beAdd']){$retArray['beAdd']=decryptData(accessData('encstr'),$retArray['beAdd']);}
		if($retArray['eAdd_alt']){$retArray['eAdd_alt']=decryptData(accessData('encstr'),$retArray['eAdd_alt']);}
		if($retArray['cart']){unset($retArray['cart']);}//could be a LOT of info in the saved cart - cant imagine needing this here
	}
	foreach($retArray as $k => $v){
		$retArray[$k]=html_entity_decode($v,ENT_COMPAT,'UTF-8');
	} 
	print json_encode($retArray); #error_log(json_encode($retArray));
	exit;		
}

if($acctCkVal){#error_log('here');
	$retHTML=""; $qStr="";
	$acctCkVal=trim($acctCkVal);
	//check for entire string in names and email
	$qStr.=($qStr?" OR ":"")."`firstName` LIKE '%".escapeString($acctCkVal)."%' OR `lastName` LIKE '%".escapeString($acctCkVal)."%' OR `eAdd` LIKE '%".escapeString(encryptData(accessData('encstr'),$acctCkVal,1))."%'";
	if($acctCorpEmail){$qStr.=" OR `beAdd` LIKE '%".escapeString(encryptData(accessData('encstr'),$acctCkVal,1))."%'";}
	//if multiple words were provided, assume first name and last name
	$nameVals=explode(" ",$acctCkVal);
	if(count($nameVals)>1){
		$qStr.=" OR (`firstName` LIKE '%".escapeString(array_shift($nameVals))."%' AND `lastName` LIKE '%".escapeString(implode(" ",$nameVals))."%')";
	}
	$pRes=processDB('query',"SELECT `id`,`firstName`,`lastName`,`eAdd`".($acctCorpEmail?",`beAdd`":"")." FROM `_usracts` WHERE ".$qStr." ORDER BY `lastName` ASC");
	while($pRow=processDB('assoc',$pRes)){
		$eAddStr=$pRow['eAdd']||$pRow['beAdd']?' - '.decryptData(accessData('encstr'),($pRow['beAdd']?$pRow['beAdd']:$pRow['eAdd'])):'';
		$uNm=trim($pRow['firstName']).' '.trim($pRow['lastName']).$eAddStr; $uNmArg=str_replace('"','',str_replace("'",'',$uNm));
		$retHTML.='<li style="list-style-type:none;margin-bottom:6px;"><a href="javascript:void(0);" onclick="usractSelect('.$pRow['id'].($acctStaticNm?',\''.$uNmArg.'\'':'').');" style="font-weight:normal;text-decoration:none;"><strong>Select &#x203a; </strong>'.$uNm.'</a></li>';
	}
	if($retHTML){$retHTML='<ul style="padding:0px;margin:0px;">'.$retHTML.'</ul>';}
	else{$retHTML='nomatch';}
	print $retHTML;
	exit;
}

//SINGLE USER ACCOUNT SELECT
if($route=='single'){
	$gInputCol=$gInputCol??'acctID';
	$gNoAcctTxt=$gNoAcctTxt?$gNoAcctTxt:'No Account Selected';
	if($gStaticName){ //STATIC NAME DISPLAY ONLY WITH HIDDEN $gInputCol INPUT 
		$uNm="";
		if($row[$gInputCol]){
			if(@$pRow=processDB('queryAssoc',("SELECT `id`,`firstName`,`lastName`,`eAdd`".($acctCorpEmail?",`beAdd`":"")." FROM `_usracts` WHERE `id`='".$row[$gInputCol]."' LIMIT 1"))){
				$uNm=trim($pRow['firstName']).' '.trim($pRow['lastName']).($pRow['eAdd']||$pRow['beAdd']?' - '.decryptData(accessData('encstr'),($pRow['beAdd']?$pRow['beAdd']:$pRow['eAdd'])):'');
			}
		}
		print '<tr class="'.($gTrClass?$gTrClass:($gNoTrClass?'':'barBlue')).'"><td align="right" class="bodyPlain" valign="middle" style="padding-top:'.($gNoTrClass?10:17).'px;padding-bottom:9px;padding-left:10px;white-space:nowrap;'.($gTdLeftStyle??'').'">'.
		'<input type="hidden" name="db__'.$gInputCol.'" id="db__'.$gInputCol.'" value="'.$row[$gInputCol].'" /><input type="hidden" name="type__'.$gInputCol.'" id="type__'.$gInputCol.'" value="INT(11)" />'.
		'<input type="hidden" name="usract_disp_def" id="usract_disp_def" value="'.$gNoAcctTxt.'" />'.
		($gInputsTitle?$gInputsTitle:'User Account').':</td><td align="left" valign="top" width="100%" class="bodyPlain acctSelectResult" style="white-space:nowrap;padding-top:'.($gNoTrClass?10:17).'px;padding-bottom:9px;">'.
		'<div style="display:inline-block;position:relative;margin-right:25px;"><span id="disp_'.$gInputCol.'" style="font-weight:bold;color:#'.($uNm?'005500':'666').';">'.($uNm?$uNm:$gNoAcctTxt).'</span>'.
		'<span style="display:'.($uNm?'block':'none').';position:absolute;top:0px;right:-25px;font-weight:bold;color:#990000;margin-left:7px;cursor:pointer;" id="usract_disp_remove" onclick="usractSelectRemove();">X</span></div></td></tr>';
	}else{
		$dspFields=array('firstName','lastName');
		if($acctCorpEmail){$dspFields[]='beAdd';}
		$dspFields[]='eAdd';
	
		$accSelectArgs=array('title'=>($gInputsTitle?$gInputsTitle:'User Account'),'DBcol'=>$gInputCol,'validate'=>0,'allowNew'=>0,'selectOneDef'=>1,'orderBy'=>'lastName','orderDir'=>'ASC','selectList'=>'otherDBcol',
		'trClass'=>($gTrClass?$gTrClass:($gNoTrClass?'':'barBlue')),'tdStyle'=>'padding-top:12px;','otherDB'=>'_usracts','otherDBcol'=>'id','otherDBdisp'=>$dspFields/*,'filterString'=>"`deleted`!='1'"*/);
		if($gSelectWidth){$accSelectArgs['width']=$gSelectWidth;}
		print dbSelectSetup($accSelectArgs);
	}
	ob_start(); ?>
	
	<tr id="tr_usract_search" class="<?php print $gTrClass?$gTrClass.'"':($gNoTrClass?'':'barBlueColor'); ?>">
		<td id="td_usract_search" align="right" class="bodyPlain" valign="middle"  width="1" style="padding-left:12px;white-space:nowrap;text-align:right;"><nobr><span id="tspan_usract_search"><?php print $gSearchTitle?$gSearchTitle:'Acct Search'; ?></span>:</nobr></td>
		<td id="td_input_usract_search" align="left" valign="top" width="100%" style="white-space:nowrap;">
			<input type="text" name="usract_search_val" id="usract_search_val" maxlength="254" style="width:<?php print $gSearchWidth?$gSearchWidth:'235'; ?>px;background:#<?php print $gSearchBkgd?$gSearchBkgd:'f8f6f4'; ?>;" value="" />&nbsp;&nbsp;
			<a class="cssBtn" href="javascript:void(0);" onclick="usractSearch();" id="usrActSearchBtn">Search<!-- &#x203a;--></a><!-- &nbsp; -->
         <a class="cssBtn" href="javascript:void(0);" onclick="usractSearchReset();" id="usrActResetBtn" style="display:none;">Reset</a>
			<script type="text/javascript">
				
				function usractSearch(){
					$("#usractSearchRes").css({display:'none'}).html('');
					if($("#usract_search_val").val()==''){alert("Please enter some search text");return;}
					$.get("/_panels/admin/_usracts_acct_select.php",{acctCkVal:$("#usract_search_val").val(),acctStaticNm:<?php print $gStaticName?1:0; ?>},function(usractSearchHTML){
						if(!usractSearchHTML || usractSearchHTML=='nomatch'){
							alert('Sorry, no matching account was found.');
						}else if(usractSearchHTML.indexOf('Error:')!=-1){
							alert(usractSearchHTML);
						}else{
							$("#usrActSearchBtn").css({display:'none'});
							$("#usrActResetBtn").css({display:'inline'});
							//$("#usractSearchRes").css({display:'block'}).html(usractSearchHTML);
							$("#usractSearchRes").css({display:'none'}).html(usractSearchHTML).animate({height:'show',opacity:'show',paddingTop:11,paddingBottom:6},250);
						}
					});
				}
				function usractSearchReset(){
					$("#usract_search_val").val('');
					$("#usrActSearchBtn").css({display:'inline'});
					$("#usrActResetBtn").css({display:'none'});
					//$("#usractSearchRes").css({display:'none'}).html('');
					$("#usractSearchRes").animate({height:'hide',opacity:'hide',paddingTop:0,paddingBottom:0},250);
				}
				function usractSelect(uAcctID,uNameStr){//console.log('usractSelect, uNameStr: '+uNameStr);
					$("#db__<?php print $gInputCol; ?>").val(uAcctID);
					if(typeof uNameStr!='undefined' && $("#disp_<?php print $gInputCol; ?>").length>0){
						$("#disp_<?php print $gInputCol; ?>").html(uNameStr).css('color','#005500');
						$("#usract_disp_remove").css({display:'block'});
					}
					usractSearchReset();
					<?php if(isset($gUpdateInputs) && is_array($gUpdateInputs)){ //7-30-21 - if $gUpdateInputs exists, attempt to fill all specified fields with current account information ?>
						$.get("/_panels/admin/_usracts_acct_select.php",{acctFetch:uAcctID,acctFields:'<?php print json_encode($gUpdateInputs); ?>'},function(jsonRet){//console.log(jsonVals);
							recVals=jsonRet?JSON.parse(jsonRet):{};
							for(k in recVals){ //console.log(k+', '+recVals[k]);
								if($("#db__"+k).length>0){$("#db__"+k).val(recVals[k]);}
							}
						});
					<?php } ?>
					<?php if($gSelAction){print $gSelAction;} //add additional post select action if provided ?>
				}
				function usractSelectRemove(){
					$("#db__<?php print $gInputCol; ?>").val('');
					if($("#disp_<?php print $gInputCol; ?>").length>0){
						$("#disp_<?php print $gInputCol; ?>").html($("#usract_disp_def").val()).css('color','#666');
						$("#usract_disp_remove").css({display:'none'});
					}
				}
				//stop return key from submitting the form
				/*$("#usract_search_val").focus(function() {
				  $(window).keydown(function(event){
					if(event.keyCode == 13) {
					  event.preventDefault();
					  return false;
					}
				  });
				}); 5-29-24 - updated to the below so ALL textareas on the current page are NOT affected */
            $(window).keydown(function(event){
					var keycode=(event.keyCode?event.keyCode:event.which);
               if((keycode==13) && ($(event.target)[0]==$("#usract_search_val")[0])) {
                  event.preventDefault();
                  return false;
               }
            });
				$("#usract_search_val").keyup(function(event){
					var keycode=(event.keyCode?event.keyCode:event.which);
					if(keycode=='13'){ //event.stopPropagation();
						usractSearch(); //alert('You pressed return'); 
					}
				});
            function usractCreate(step,forceHide=0){
               switch(step){
                  case 1:
                     newActDisp=$(".trNewAcct").css('display')=='none'?1:0;
                     $(".trNewAcct").css('display',newActDisp&&!forceHide?'table-row':'none');
                     $("#createAcctBtn").html((newActDisp&&!forceHide?'x Cancel Account Setup':'+ Create New Account'));
                     if(newActDisp){opener.checkPopSize();}
                  break;
                  case 2:
                     newAcctVals=new Object();
                     newAcctVals['acctCreate']=1;
                     if($("#newAct_firstName").val()==''){alert('Please enter a first name for the account.');$("#newAct_firstName").focus();return;}else{newAcctVals['acctFirstName']=$("#newAct_firstName").val();}
                     if($("#newAct_lastName").val()==''){alert('Please enter a last name for the account.');$("#newAct_lastName").focus();return;}else{newAcctVals['acctLastName']=$("#newAct_lastName").val();}
                     if($("#newAct_eAdd").val()==''){alert('Please enter an email address for the account.');$("#newAct_eAdd").focus();return;}else{newAcctVals['acctEmail']=$("#newAct_eAdd").val();}
                     newAcctVals['acctAlert']=$("#newAct_alert").prop('checked')==true?1:0;
                     $("#acctAddBtn").css('display','none');
                     $("#acctAddingBtn").css('display','');
                     $.get("/_panels/admin/_usracts_acct_select.php",newAcctVals,function(actRes){
                        if(!actRes || actRes.indexOf('Error:')!=-1){
                           alert(actRes?actRes:'New account setup failed.');
                        }else{
                           alert('Account added successfully');
                           $("#newAct_firstName").val('');
                           $("#newAct_lastName").val('');
                           $("#newAct_eAdd").val('');
                           usractCreate(1,1);
                           actRes=actRes.split('|');
                           usractSelect(actRes[0],actRes[1]);
                        }
                        $("#acctAddBtn").css('display','');
                        $("#acctAddingBtn").css('display','none');
                     });
                  break;
               }
            }
			</script>
		</td>
	</tr>
	<tr class="<?php print $gTrClass?$gTrClass:($gNoTrClass?'':' barBlueBottom'); ?>"><td colspan="2">
		<div id="usractSearchRes" style="display:none;text-align:left;background:#fff;margin-top:2px;border-radius:3px;border:1px solid #ddd;margin-bottom:5px;padding:0px 11px 0px 11px;"><!--ajax--></div>
	</td></tr>
   <?php if($gAddAccounts){ ?>
   <tr class="<?php print $gTrClass?$gTrClass.'"':($gNoTrClass?'':'barBlueColor'); ?>"><td style="padding-bottom:10px;">&nbsp;</td><td style="padding-bottom:10px;">
		<a href="javascript:void(0);" onclick="usractCreate(1);" class="cssBtn" id="createAcctBtn">+ Create New Account</a>
	</td></tr>
   <tr class="trNewAcct barRedColor" style="display:none;"><td class="bodyPlain" align="right" style="padding-left:10px;padding-top:8px;">First Name:</td><td style="padding-top:8px;"><input type="text" id="newAct_firstName" value="" style="width:250px;" /></td></tr>
   <tr class="trNewAcct barRedColor" style="display:none;"><td class="bodyPlain" align="right" style="padding-left:10px;">Last Name:</td><td><input type="text" id="newAct_lastName" value="" style="width:250px;" /></td></tr>
   <tr class="trNewAcct barRedColor" style="display:none;"><td class="bodyPlain" align="right" style="padding-left:10px;padding-bottom:8px;">Acct Email:</td><td style="padding-bottom:8px;"><input type="text" id="newAct_eAdd" value="" style="width:250px;" /></td></tr>
   <tr class="trNewAcct barRedColor" style="display:none;"><td class="bodyPlain" align="right" style="padding-left:10px;padding-bottom:8px;">Send Alert:</td><td style="padding-bottom:8px;">
      <input type="checkbox" id="newAct_alert" checked value="1" /> 
      <span style="font-weight:normal;font-size:10px;color:#990000;margin-left:5px;position:relative;top:-2px;">Send login instructions to account email</span></td>
   </tr>
   <tr class="trNewAcct barRedColor" style="display:none;"><td style="padding-bottom:13px;">&nbsp;</td><td style="padding-bottom:13px;">
		<a href="javascript:void(0);" onclick="usractCreate(2);" class="cssBtn" id="acctAddBtn">Add Account &rsaquo;</a>
		<a href="javascript:void(0);" class="cssBtn cssBtnDead" id="acctAddingBtn" style="display:none;">Adding...</a>
	</td></tr>
   <?php } ?>
		
	<?php print ob_get_clean(); 

//MULTIPLE USER ACCOUNT SELECT	
}else{ 
	$acctCorpEmail=0; //for now, make this multi select system ignore the corporate email, which was added for MAS events above
	//get the item row info for the current store item
	if($rRecID){
		$rRes=processDB('query',"SELECT `firstName`,`lastName`,`eAdd`".($acctCorpEmail?",`beAdd`":"")." FROM `_usracts` WHERE `id`='".$rRecID."' LIMIT 1");
		$rRow=processDB('rowCt',$rRes)>0?processDB('assoc',$rRes):array('id'=>$rRecID,'noRec'=>1); //if item has been deleted, create an empty array with alert text
	}
	
	//process according to route
	switch($route){
		case 'setup': 
			$gtWidth=530; ob_start();
			?>
			<!--begin image inputs-->
			<tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
			<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;border-top:1px solid rgb(150,150,150);text-transform:uppercase;"><?php print $gInputsTitle?$gInputsTitle:'User Accounts'; ?></td></tr>
			<tr>
			<td colspan="2" class="bodyPlain divTableAjaxBkgd" align="center">
				<div id="inputsDispDiv" style="position:relative;width:<?php print $gtWidth; ?>px;"><!--this div needed for positioning upload buttons-->
					<table border="0" cellpadding="0" cellspacing="0" id="galTable" class="formTable" style="background:#fff;width:<?php print $gtWidth; ?>px;">
						<tr class="bodyBold tableHeaderAjax">
						<td align="center" style="width:30px;">Rmv</td>
						<td align="left" style="width:250px;">Name</td>
						<td align="center" style="width:250px;">Email</td>
						</tr>
						<!--form input lines will be added here-->
						<?php
						if($recordID && @$row["galleryData"] && $row["galleryData"]!='a:0:{}'){
							$gallery=unserialize($row["galleryData"],['allowed_classes'=>false]);
							$rCt=count($gallery);
							$newRow=1;
							$route='display';
							foreach($gallery as $item){
								$rID=$item['rID'];
								$rRecID=$item['recID'];
								include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_usracts_acct_select.php");
							}
						}
						?>
					</table>
					<table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:<?php print $gtWidth; ?>px;">
						<tr>
						<td align="center">
						<div style="padding:4px 0px 4px 9px;">
							<select id="eStoreItemIDs" name="eStoreItemIDs" style="width:<?php print $gSelectWidth?$gSelectWidth:'260'; ?>px;"><option value="">-- Select an Account To Add --</option><?php
								@$pRes=processDB('query',"SELECT `id`,`firstName`,`lastName`,`eAdd`".($acctCorpEmail?",`beAdd`":"")." FROM `_usracts` ORDER BY `firstName` ASC");
								while(@$pRow=processDB('assoc',$pRes)){
									print '<option value="'.$pRow['id'].'">'.$pRow['firstName'].' '.$pRow['lastName'].($pRow['eAdd']||$pRow['beAdd']?' - '.decryptData(accessData('encstr'),($pRow['beAdd']?$pRow['beAdd']:$pRow['eAdd'])):'').'</option>';
								}
								?>
							</select>&nbsp;&nbsp;
							<a href="javascript:void(0);" onclick="galAddLine(1,'estoreItem');" class="cssBtn"><img id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" />&nbsp;Add&nbsp;Account</a>
						</div>
						<div style="padding:10px 10px 5px 10px;margin-top:5px;border-top:1px solid #ccc;">
							<span style="font-weight:bold;">Search:</span> &nbsp;<input type="text" style="width:210px;background:#fcfcfc;" class="borderAll borderRoundSM" id="prodSearchVal"  name="prodSearchVal" value="" />&nbsp;&nbsp;
							<a class="cssBtn" href="javascript:void(0);" onclick="colItemSearch();">Go &#x203a;</a> &nbsp; <a class="cssBtn" href="javascript:void(0);" onclick="colSearchReset();">Reset</a>
							<div id="colItemSearchRes" style="display:none;text-align:left;background:#fff;padding:10px;margin-top:10px;-moz-border-radius:3px; -webkit-border-radius:3px; border-radius:3px;border:1px solid #ddd;margin-bottom:5px;"><!--ajax--></div>
						</div>
						
						</td>
						</tr>
					</table>
				</div>
				<script type="text/javascript" src="/_js/galleryBuilder.js"></script>
				<script type="text/javascript">
					//setup array of input elements for this gallery
					galCkInputs=[['rRecID','recID']]
					galCkImages=[];
					galSetupScript="_usracts_acct_select.php";
				</script>
				<script type="text/javascript">
					function colItemSearch(){
						$("#colItemSearchRes").html('');
						if($("#prodSearchVal").val()==''){alert("Please enter some search text");return;}
						$.get("/_panels/admin/_usracts_acct_select.php",{acctCkVal:$("#prodSearchVal").val()},function(prodSearchHTML){
							if(!prodSearchHTML || prodSearchHTML=='nomatch'){
								alert('Sorry, no matching records were found.');
							}else if(prodSearchHTML.indexOf('Error:')!==-1){
								alert(prodSearchHTML);
							}else{
								$("#colItemSearchRes").css({display:'block'}).html(prodSearchHTML);
							}
						});
					}
					function colSearchReset(){
						$("#colItemSearchRes").css({display:'none'}).html('');
						$("#prodSearchVal").val('');
					}
					function usractSelect(sItmID){
						$("#eStoreItemIDs").val(sItmID);
						galAddLine(1,'estoreItem');
					}
					//stop return key from submitting the form
					/*$(document).ready(function() {
					  $(window).keydown(function(event){
						if(event.keyCode == 13) {
						  event.preventDefault();
						  return false;
						}
					  });
					});*/
					$("#prodSearchVal").focus(function() {
					  $(window).keydown(function(event){
						if(event.keyCode == 13) {
						  event.preventDefault();
						  return false;
						}
					  });
					});
					$("#prodSearchVal").keyup(function(event){
						var keycode=(event.keyCode?event.keyCode:event.which);
						if(keycode=='13'){ //event.stopPropagation();
							colItemSearch(); //alert('You pressed return'); 
						}
					});
				</script>
			</td>
			</tr>
			<tr><td colspan="2" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
			<!--end image inputs-->
			<?php $gSetupHTML=ob_get_clean(); print $gSetupHTML;
		break;
		case 'display':
			if(@$newRow){print '<tr>';} ?>
			<td align="center">
				<input type="hidden" name="gal_recIDCk_<?php print $rRecID; ?>" id="gal_recIDCk_<?php print $rRecID; ?>" value="<?php print $rRecID ?>" /><!--this input only for tracking whether or not this record ID has been added-->
				<input type="hidden" name="gal_recID_<?php print $rID; ?>" id="gal_recID_<?php print $rID; ?>" value="<?php print $rRecID ?>" />
				<input type="hidden" class="rowID" name="gal_rID_<?php print $rID; ?>" id="gal_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
				<input type="hidden" name="gal_name_<?php print $rID; ?>" id="gal_name_<?php print $rID; ?>" value="<?php print $rRow['noRec']?'':$rRow['firstName'].' '.$rRow['lastName']; ?>" />
				<img onmouseover="opener.imageSwap('enter','galRemove_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','galRemove_<?php print $rID; ?>','popWin')" class="pointer" 
				name='galRemove_<?php print $rID; ?>' id='galRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="galRemoveLine('<?php print $rID; ?>');" />
			</td>
			<td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rRow['noRec']?'<span style="font-style:italic;color:#990000;">* User Account No Longer Available *</span>':$rRow['firstName'].' '.$rRow['lastName']; ?></td>
			<td align="left"><?php print $rRow['eAdd']||$rRow['beAdd']?decryptData(accessData('encstr'),($rRow['beAdd']?$rRow['beAdd']:$rRow['eAdd'])):''; ?></td>
			</td>
			<?php if(@$newRow){print '</tr>';}
		break;
	} 
} 



?>