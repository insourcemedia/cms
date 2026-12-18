<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

if($_GET['multicode_download'] && intval($_GET['multicode_download'])>0){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	if(@$row=processDB('queryAssoc',("SELECT * FROM `_estore_promotions` WHERE `id`='".intval($_GET['multicode_download'])."' LIMIT 1"))){
		//output the email list
		header("Content-type: text/plain");
		header("Expires: 0");
		header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
		header("content-disposition: attachment;filename=".$row['code'].'-code-list.txt');
		//alter some headers if under SSL
		if(@isset($_SERVER['HTTPS'])){
			header('Pragma: ');
			header('Cache-Control: ');
		}
		print implode("\r\n",explode(', ',$row['multiCodes'])); exit;
		#print $row['multiCodes']; exit;
	}
}

$freeShipOpts=array('No'=>0,'Yes'=>1);
for($i=2;$i<=10;$i++){$freeShipOpts['With '.$i.'&nbsp;Items']=$i;}

$showIcon=$_SESSION['sitePanels'][$curPanel]['icon']?1:0;

$canadaAdmin=$_SESSION['userProfile']['canadaAdmin']?1:0;

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $freeShipOpts, $showIcon, $canadaAdmin; //panel globals
	switch($getData){
	
	case 'input':
		ob_start(); 
		
		//print dbFieldSetup(array('title'=>'Title','DBcol'=>'title','size'=>30)); ?>
        <tr>
            <td class="bodyPlain" align="right" valign="top" style="white-space:nowrap;">Promo Type:</td>
            <td align="left" valign="top" style="white-space:nowrap;" >
                <input type="hidden" name="type__pType" id="type__pType" value="VARCHAR(20)" />
                <select name="db__pType" id="db__pType" onchange="promoTypeSelectUpdate();" style="width:300px;">
                	<?php $promoTypes=array('standard'=>'Standard Promo (code entry required)',
                  'multicode'=>'Multi-Code Promo (code entry required)',
                  'automatic'=>'Automatic Promo (code applied automatically)',
                  'storewide'=>'Storewide'.($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized']/* && ($_SESSION['masterPrefs']['shopSubCatGroups'] || !$_SESSION['masterPrefs']['shopMultiCats'])*/?' or Category':'').' Discount (not code based)');
					if(!$_SESSION['masterPrefs']['autoPromosActive']){unset($promoTypes['automatic']);} //hide auto promo options if not enabled for the current store
               //6-9-23 DBH - membership trial promo code
               if(accessData('accountsActive') && accessData('accountMemberships') && accessData('accountMembershipFreeTrialDays')){$promoTypes['trial']='Free Trial Membership';}
					$curPromoType=$row['pType']?$row['pType']:'standard';
					foreach($promoTypes as $k => $v){
						print '<option value="'.$k.'"'.($curPromoType==$k?' selected':'').'>'.$v.'</option>';
					}
                    ?>
                </select>
				<script type="text/javascript">
					function promoTypeSelectUpdate(skipSizeCk){
						val=$("#db__pType").val();
						$("#modifyTable > tbody > tr:not(.modifySetupTR)").each(function(){ // UPDATED FOR JQUERY 1.7.1 - USING prop() INSTEAD OF attr() FOR CHECKING CLASS
							//alert($(this).prop('class'));
							//$("#tableForm").find("> tbody > tr").each(function(){
							if($(this).prop('class')!=''){
								//alert($(this).prop('class'));
								$(this).css('display',($(this).prop('class').indexOf(val)==-1&&$(this).prop('class').indexOf('nohide')==-1?'none':''));
								//if($(this).prop('class').indexOf('nohide')==-1){
								//	$(this).css('display',($(this).prop('class').indexOf(val)==-1?'none':''));
								//}
							}
						});
						$("#tspan_code").html('Promo '+(val=='standard'?'Code':'Title'));
						$("#tspan_amount").html('Discount '+(val=='storewide'?'Percent':'Amount'));
						<?php if($_SESSION['masterPrefs']['promosProdSpecific']){ ?>$('.estore_assoc_items').css('display',val=='storewide'?'none':'');<?php } ?>
						<?php if($_SESSION['masterPrefs']['promosAsPages']){ ?>$("#tr_salePageIntro").css('display',val=='storewide' && $("#db__salePage").prop('checked')?'table-row':'none');<?php } ?>
						<?php if($_SESSION['masterPrefs']['promosAsPages'] && $showIcon){ ?>$("#tr_myimg_icon").css('display',val=='storewide' && $("#db__salePage").prop('checked')?'table-row':'none');<?php } ?>
						if(skipSizeCk!=1){opener.checkPopSize();}
					}
					//do initial item option visibility setup
					$(document).ready(function(){promoTypeSelectUpdate(1);});
				</script>
            </td>
        </tr>
           <tr class="automatic"><td>&nbsp;</td><td class="bodySmallRed" style="white-space:nowrap;">*<strong>NOTE</strong> that automatic promos will be added<?php if($_SESSION['masterPrefs']['autoAndCodePromoOK']!='yes'){ ?><br /><?php } ?> after any 
		   <?php if($_SESSION['masterPrefs']['autoAndCodePromoOK']=='yes'){ ?>code-based promos and<br /><?php } ?>bulk discounts are calculated.<?php
		   if($_SESSION['masterPrefs']['autoAndCodePromoOK']=='yes'){ ?> Auto promos <strong>STILL ALLOW</strong> code-based promos.<?php } ?></td></tr> 
           <tr class="storewide"><td>&nbsp;</td><td class="bodySmallRed" style="white-space:nowrap;">*<strong>NOTE</strong> the discount will be automatically applied to regular priced items.<br />The discounted price will be shown for every applicable item in the store.<br /><strong>*Discount will apply to ALL OPTIONS for any selected products</strong></td></tr> 
        <?php
		print dbFieldSetup(array('title'=>'Promo Code','DBcol'=>'code','width'=>290,'validate'=>1,'uniqueCheck'=>1));
		//if codes have not been generated, show the generator option
		if(!$recordID || !$row['multiCodes']){
			?><input type="hidden" name="type__multiCodes" id="type__multiCodes" value="MEDIUMTEXT" /><input type="hidden" name="db__multiCodes" id="db__multiCodes" value="" /><?php
			print dbFieldSetup(array('title'=>'Multi-Code Generator','note'=>"enter total number of <br />codes to generate <br />(5000 codes max)",'DBcol'=>'multiCodeGen','size'=>10,'validate'=>0,'isInt'=>1,'defText'=>'0','trClass'=>'tr_multicode barRedColor'));
		}
		print dbTextAreaSetup(array('title'=>'Multiple Codes','DBcol'=>'multiCodes','note'=>'comma separated <br />list of codes for <br />this promotion','width'=>290,'rows'=>5,'trClass'=>'tr_multicode'));
		
		print dbFieldSetup(array('title'=>'Trial Length','notePostInput'=>'Days','note'=>"",'DBcol'=>'trialDays','size'=>10,'validate'=>0,'isInt'=>0,'defText'=>'','trClass'=>'tr_trial','width'=>30));
		
      $discountTypes=array('Percent','Dollars'); if($_SESSION['masterPrefs']['creditPromosActive']){$discountTypes[]='Merchandise Credit';}
		print dbSelectSetup(array('title'=>'Discount Type','DBcol'=>'type','selectList'=>$discountTypes,'trClass'=>'tr_standard_automatic_multicode','width'=>140));
		print dbFieldSetup(array('title'=>'Discount Amount','note'=>"don't include $ or %",'DBcol'=>'amount','size'=>10,'validate'=>1,'isFloat'=>1,'defText'=>'0','trClass'=>'tr_standard_automatic_multicode_storewide','width'=>130));
		//include free shipping option if shipping is available in current store
		if(!$_SESSION['masterPrefs']['noShip'] && $_SESSION['masterPrefs']['freeShip']){
			#print dbCheckBoxSetup(array('title'=>'Free Shipping','DBcol'=>'shipping','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_standard_automatic_multicode'));
			print dbSelectSetup(array('title'=>'Free Shipping','DBcol'=>'shipping','selectList'=>$freeShipOpts,'reverseKeyVals'=>1,'trClass'=>'tr_standard_automatic_multicode','width'=>140));
		}
		#print dbFieldSetup(array('title'=>'Taxable Amount:<br /><span style="font-size:10px;color:#BA713B;">only used for dollar<br />value promo codes</span>','DBcol'=>'taxableAmt','size'=>10,'validate'=>0,'isFloat'=>1));
		print dbFieldSetup(array('title'=>'Minimum Purchase','note'=>"don't include $",'DBcol'=>'minPurchase','size'=>10,'validate'=>0,'isFloat'=>1,'defText'=>'0','trClass'=>'tr_standard_automatic_multicode','width'=>130));
		print dbFieldSetup(array('title'=>'Maximum Value','note'=>"for percent discounts",'DBcol'=>'maxValue','size'=>10,'validate'=>0,'isFloat'=>1,'defText'=>'','trClass'=>'tr_standard_automatic_multicode','width'=>130));
		
		print dbCheckBoxSetup(array('title'=>'ALWAYS usable','note'=>"override all promo&nbsp;<br />usage restrictions",'DBcol'=>'alwaysUsable','tdVert'=>'top','checked'=>0,'trClass'=>'tr_standard_automatic_multicode'));
		
		if($_SESSION['masterPrefs']['showSalePricing']){
			print dbCheckBoxSetup(array('title'=>'Regular Priced&nbsp;<br />Items Only','DBcol'=>'regPriceOnly','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_standard_automatic_multicode'));
		}else{ //default to NOT regular priced only if not using sale pricing - simply to setup & populate this column in the database
			print '<input type="hidden" name="db__regPriceOnly" id="db__regPriceOnly" value="0" /><input type="hidden" name="type__regPriceOnly" id="type__regPriceOnly" value="TINYINT(1)" />';
		}
		
		if(accessData('accountMemberships')){
			print dbCheckBoxSetup(array('title'=>'Members Only','DBcol'=>'membersOnly','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_standard_automatic_multicode'));
		}else{ //default to NOT members only - simply to setup & populate this column in the database
			print '<input type="hidden" name="db__membersOnly" id="db__membersOnly" value="0" /><input type="hidden" name="type__membersOnly" id="type__membersOnly" value="TINYINT(1)" />';
		}
		
		$promoUseOpts=array('No Limit','Exact Use Count','One Use Only');
		if(accessData('txnUserAccts')){$promoUseOpts[]='Once Per User';$promoUseOpts[]='Specific Accounts';}
		if($_SESSION['masterPrefs']['promosOncePerIP']){$promoUseOpts[]='Once Per IP Address';}
		#if(accessData('accountMemberships')){$promoUseOpts[]='Members Only';$promoUseOpts[]='Members Only - Exact Use Count';}
		ob_start();
		?>
        <div id="usageCtDiv" style="padding-top:4px;display:<?php print $row['usage']=='Exact Use Count'?'block':'none'; ?>;">
        	<span class="bodySmallBold">Use&nbsp;Count:&nbsp;&nbsp;</span><input type="text" size="5" name="db__usageCt" id="db__usageCt" style="background-color:#F5ECDD;" value="<?php print $row['usage']=='Exact Use Count'?$row['usageCt']:0; ?>" />
            <input type="hidden" name="type__usageCt" id="type__usageCt" value="INT" />
        </div>
		<?php
		print str_replace('</td></tr>',ob_get_clean().'</td></tr>',dbSelectSetup(array('title'=>'Promo Usage','DBcol'=>'usage','selectList'=>$promoUseOpts,'onchange'=>'promoUsageSelect();','trClass'=>'tr_standard','width'=>140)));
		
      print dbTextAreaSetup(array('title'=>'Specific Account IDs','DBcol'=>'usageAcctIDs','note'=>'comma separated list <br />of account IDs allowed <br />to use this promo','width'=>290,'rows'=>3,'trClass'=>'',
      'trStyle'=>$row['usage']=='Specific Accounts'?'':'display:none;'));
		
		#print dbDateSelectSetup(array('title'=>'Start Date','DBcol'=>'startDate','useHour'=>0,'useMin'=>0));
		#print dbDateSelectSetup(array('title'=>'End Date','DBcol'=>'endDate','useHour'=>0,'useMin'=>0));
		print dbDatePickerSetup(array('title'=>'Start Date','note'=>'','DBcol'=>'startDate','hideReset'=>0,'validate'=>1,'showDef'=>1));
		print dbDatePickerSetup(array('title'=>'End Date','note'=>'optional','DBcol'=>'endDate','hideReset'=>0,'validate'=>0,'showDef'=>0));
		
		if($_SESSION['masterPrefs']['promosAltValue']){
			print dbFieldSetup(array('title'=>'Alternate Amount','note'=>"don't include $ or %",'DBcol'=>'amountAlt','size'=>10,'validate'=>0,'isFloat'=>1,'defText'=>'0','class'=>'barGrayColor','width'=>130,'tdStyle'=>'padding-top:12px;','trClass'=>'tr_standard_multicode'));
			print dbDatePickerSetup(array('title'=>'Alt Amt Start Date','DBcol'=>'startDateAlt','hideReset'=>0,'validate'=>0,'showDef'=>0,'class'=>'barGrayColor','trClass'=>'tr_standard_multicode'));
			print dbDatePickerSetup(array('title'=>'Alt Amt End Date','DBcol'=>'endDateAlt','hideReset'=>0,'validate'=>0,'showDef'=>0,'class'=>'barGrayColor','tdStyle'=>'padding-bottom:10px;','trClass'=>'tr_standard_multicode'));
		}
		
		//include free product selection if available in the current store
		if($_SESSION['masterPrefs']['promosFreeProducts']){
			//this same query is used in _estore_associate_items.php to set up option specific select list
			/* ## 10-15-20 - create free product sub options list - NOT SURE THIS IS THE WAY TO GO
			$optList=array();
			@$iRes=processDB('query',"SELECT `itemNum`,`title`,`id`,`invType`,`invArray`,`inventory` FROM `_estore_items` WHERE `approved`='1' ORDER BY `title` ASC");
			while($iRow=processDB('assoc',$iRes)){
				//break out all item options as well
				if($iRow['invType']=='multiple' && $iRow['invArray']){
					$itemOpts=unserialize($iRow['invArray'],['allowed_classes'=>false]);
					foreach($itemOpts as $t=>$i){$optList[$iRow['id'].'|'.$t]=($_SESSION['masterPrefs']['itemNums']?($i['itemNum']?$i['itemNum']:$iRow['itemNum']).' - ':'').$iRow['title'].($t?' : '.$t:'');}
				}else{
					$optList[$iRow['id'].'|']=($_SESSION['masterPrefs']['itemNums']?$iRow['itemNum'].' - ':'').$iRow['title'];
				}
			}
			print dbSelectSetup(array('title'=>'Offer Free Item','note'=>'auto added to cart','DBcol'=>'freeItems','selectList'=>$optList,'selectOneDef'=>1,'selectOneDefTitle'=>'No Item Selected',
			'tdStyle'=>$_SESSION['masterPrefs']['promosAltValue']?'padding-top:17px;':'','trClass'=>'tr_standard_automatic_multicode'));
			*/
			print dbSelectSetup(array('title'=>'Offer Free Item','note'=>'auto added to cart','DBcol'=>'freeItems','selectList'=>'otherDBcol','selectOneDef'=>1,'selectOneDefTitle'=>'No Item Selected',
			'otherDB'=>'_estore_items','otherDBcol'=>'id','otherDBdisp'=>'title','orderBy'=>'title','orderDir'=>'ASC','tdStyle'=>$_SESSION['masterPrefs']['promosAltValue']?'padding-top:17px;':'','trClass'=>'tr_standard_automatic_multicode'));
		}else{ //default to NO free items - simply to setup & populate this column in the database
			print '<input type="hidden" name="db__freeItems" id="db__freeItems" value="" /><input type="hidden" name="type__freeItems" id="type__freeItems" value="VARCHAR(250)" />';
		}
		
		//include category select tool
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized']/* && !$_SESSION['masterPrefs']['shopMultiCats']*/){
			#print dbAssocIframeSetup(array('title'=>"Available Only For&nbsp;<br />Selected Categories",'DBcol'=>'assocCats','height'=>138,'width'=>257,
			#'src'=>'/_libs/group_list.php?myTable=_estore_items&myCol=assocCats&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&selectAll=0&condCol=group&condVal=_estore_items&orderBy=title&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
			$catAssocCol='assocCats'; $catAssocGroup='_estore_items'; $catAssocTitle="Available Only For&nbsp;<br />Selected Categories"; $catAssocNote="empty = all categories"; $catAssocClass='tr_standard_automatic_multicode_storewide';
			require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_associate_categories.php"); 
		}
		
		//include sub category select tool
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized'] && $_SESSION['masterPrefs']['shopSubCatGroups']){
			$subcatAssocCol='assocSubCatGroups'; $subcatAssocGroup='_estore_items'; $subcatAssocTitle="Available Only For&nbsp;<br />Selected Subcategories"; $subcatAssocNote="empty = all subcategories"; $subcatAssocClass='tr_standard_automatic_multicode_storewide';
			require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_associate_subcatgroups.php"); 
		}
		
		//include product select tool
		if($_SESSION['masterPrefs']['promosProdSpecific']){
       		/*if($_SESSION['masterPrefs']['itemNums']){
				print dbTextAreaSetup(array('title'=>'Available Only For&nbsp;<br />Product SKUs','note'=>'comma separated','DBcol'=>'promoSKUs','style'=>'width:calc(98% - 10px)','rows'=>3)); 
			}*/
			$estoreAssocTitle="Available Only For&nbsp;<br />Selected Products"; $estoreAssocNote="empty = all products"; $estoreAssocNoAction=1; $estoreAssocClass='tr_standard_automatic_multicode_storewide';
			require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_associate_items.php"); 
		
         if($_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals']){
            print dbCheckBoxSetup(array('title'=>'Cart Must Include&nbsp;<br />Autoship Item(s)','DBcol'=>'autoshipReq','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_standard_automatic_multicode_storewide'));
         }
      
      }
		
		if($_SESSION['masterPrefs']['promosAsPages']){
			print dbCheckBoxSetup(array('title'=>'Show as Sale Page','note'=>'show all applicable <br />items on a new page','DBcol'=>'salePage','checked'=>0,'trClass'=>'tr_storewide','onclick'=>"promoTypeSelectUpdate();"));
			print dbHTMLeditorSetup(array('title'=>'Sale Page Intro','DBcol'=>'salePageIntro','note'=>'optional - appears <br />above promo items <br />on new sale page','showLinkRef'=>0,'defText'=>'<p></p>','tdStyle'=>'padding-bottom:15px;','trClass'=>'tr_storewide'));
			if($showIcon){
				print dbFileSetup(array('title'=>'Sale Page Icon','DBcol'=>'myimg_icon','note'=>'(optional)','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'uploadFolder'=>'_estore_promotions_icons','allowRename'=>0,'hideFiles'=>0,'fileType'=>'Image','trClass'=>'tr_storewide'));
			}
		}
		
		#if(accessData('accountMemberships') && accessData('accountMembershipStoreDiscounts')){
		#	print dbCheckBoxSetup(array('title'=>'No Member Discount','note'=>'not cumulative with <br />membership discounts','DBcol'=>'noMemDiscount','checked'=>0/*,'trClass'=>'tr_storewide'*/));
		#}
		
		
		print dbTextAreaSetup(array('title'=>'Promo Notes','note'=>!$_SESSION['masterPrefs']['promosNotesInCart']?'admin use only':'','DBcol'=>'notes','width'=>290,'rows'=>3));
		
		if($_SESSION['masterPrefs']['promosNotesInCart']){
			print dbCheckBoxSetup(array('title'=>'Show notes in&nbsp;<br />cart &amp; receipt','DBcol'=>'showNotes','checked'=>0));
		}
		
		#print dbTextAreaSetup(array('title'=>'User Notes','note'=>'appears in cart&nbsp;<br />after code entered','DBcol'=>'usrNotes','width'=>230,'rows'=>3));
		
		//display how many times this code has been used - only applies to standard codes
		if($recordID && $row['code'] && $row['pType']=='standard'){
			$usedCt=0;
			@$ckRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE (`promoCode`='".escapeString($row['code'])."' OR `autoPromoCode`='".escapeString($row['code'])."') AND `deleted`!='1' AND `pmtStatus`!='unconfirmed'");
			$usedCt=@processDB('rowCt',$ckRes); if(!$usedCt){$usedCt=0;}
			//also check older format txn_history table if it exists
			if(table_exists('txn_history')){
				@$ckRes=processDB('query',"SELECT `id` FROM `txn_history` WHERE `promo_code`='".escapeString($row['code'])."'");
				$usedCt+=@processDB('rowCt',$ckRes); if(!$usedCt){$usedCt=0;}
			}
			print dbDisplayOnlySetup(array('title'=>'<span class="bodyPlainWarning">Used</span>','DBcol'=>'usedCt','defText'=>$usedCt.' time'.($usedCt!=1?'s':''),'class'=>'bodyBoldRed','trClass'=>'tr_standard'));
		}
		if(!$canadaAdmin){print dbCheckBoxSetup(array('title'=>'Active','DBcol'=>'approved','checked'=>1));}
      if(!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])){print dbCheckBoxSetup(array('title'=>'Canada Active','DBcol'=>'approvedCA','checked'=>1));}
		?>
        <script type="text/javascript">
			function promoUsageSelect(){//console.log('promoUsageSelect');
				$("#usageCtDiv").css('display',$("#db__usage").val()=='Exact Use Count'?'block':'none'); //console.log($("#db__usage").val());
				$("#tr_usageAcctIDs").css('display',$("#db__usage").val()=='Specific Accounts'?'table-row':'none');
			}
		</script>
		<?php 
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//add any extra validations here for custom input above (for input not run through the standard functions, or requiring extra validations)
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		//print $GLOBALS['db__topic'];exit;
		if($canadaAdmin){$GLOBALS['db__canadaAdmin']='1';} //7-16-24 HODAG
		//process checkboxes
		$ckBoxes=array('alwaysUsable');
		if(!$canadaAdmin){$ckBoxes[]='approved';}
		if(!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])){$ckBoxes[]='approvedCA';}
		if($_SESSION['masterPrefs']['promosNotesInCart']){$ckBoxes[]='showNotes';}
		if(!$_SESSION['masterPrefs']['noShip'] && $_SESSION['masterPrefs']['freeShip']){$ckBoxes[]='shipping';}
		if($_SESSION['masterPrefs']['showSalePricing']){$ckBoxes[]='regPriceOnly';}
		if(accessData('accountMemberships')){$ckBoxes[]='membersOnly';}
		#if(accessData('accountMemberships') && accessData('accountMembershipStoreDiscounts')){$ckBoxes[]='noMemDiscount';}
		if($_SESSION['masterPrefs']['promosAsPages']){$ckBoxes[]='salePage';}
      if($_SESSION['masterPrefs']['promosProdSpecific'] && $_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals']){$ckBoxes[]='autoshipReq';}

		dbCheckboxProcess($ckBoxes);
		
		//process HTML editors
	 	if($_SESSION['masterPrefs']['promosAsPages']){
			dbHTMLprocess(array('salePageIntro'));
			//generateLookupURL(1,1);
			generateLookupURL(0,1,"","","","code",0,0);
		}
		
		//force codes to all uppercase and remove any leading or trailing spaces
		if($GLOBALS['db__pType']!='storewide' && $GLOBALS['db__pType']!='automatic'){
			#$GLOBALS['db__code']=strtoupper(trim(str_replace(" ","",$GLOBALS['db__code'])));
			$GLOBALS['db__code']=strtoupper(trim(alphaNumOnly($GLOBALS['db__code'],'\-',1,1,0)));
		}
		//check to see if this code already exists
		@$ckRes=processDB('query',"SELECT `id` FROM `".$curPanel."` WHERE `code`='".$GLOBALS['db__code']."'".($recordID?" AND `id`!='".$recordID."'":'')." LIMIT 1");
		if(@processDB('rowCt',$ckRes)>0){$returnData=array(0,'<span class="bodyBoldWarning">Record Not Added:<br />The promo code you created already exists.</span>'); break;}
		
		//process usage - ALWAYS no limit for non-standard promo types
		if($GLOBALS['db__pType']=='standard'){dbSelectProcess(array('DBcol'=>'usage'));}else{$GLOBALS['db__usage']='No Limit';}
		
		//force some values for storewide discount
		if($GLOBALS['db__pType']=='storewide'){
			$GLOBALS['db__type']='Percent';$GLOBALS['db__freeItems']='';$GLOBALS['db__minPurchase']='';$GLOBALS['db__maxValue']='';$GLOBALS['db__regPriceOnly']='';$GLOBALS['db__membersOnly']='';
		}
      //force values for membership free trial
		if($GLOBALS['db__pType']=='trial'){
         $GLOBALS['db__type']='Free Trial';$GLOBALS['db__freeItems']='';$GLOBALS['db__minPurchase']='';$GLOBALS['db__maxValue']='';$GLOBALS['db__regPriceOnly']='';$GLOBALS['db__membersOnly']='';
      }
		
		//prod or cat restrictions not allowed on storewide promo types
		//process associated category restrictions
		$GLOBALS['type__assocCats']='TEXT';
		if($GLOBALS['db__pType']!='trial' && $_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized']/* && !$_SESSION['masterPrefs']['shopMultiCats']*/){dbCategoryAssocProcess('assocCats');}else{$GLOBALS['db__assocCats']="a:0:{}";}
		//process subcategory restrictions
		$GLOBALS['type__assocSubCatGroups']='TEXT';
		if($GLOBALS['db__pType']!='trial' && $_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized'] && $_SESSION['masterPrefs']['shopSubCatGroups']){dbSubCatGroupAssocProcess('assocSubCatGroups');}else{$GLOBALS['db__assocSubCatGroups']="a:0:{}";}
		//process product specific restrictions
		$GLOBALS['type__estoreItems']='TEXT';
		if($GLOBALS['db__pType']!='trial'/* && $GLOBALS['db__pType']!='storewide'*/ && $_SESSION['masterPrefs']['promosProdSpecific']){dbEstoreAssocProcess('estoreItems');}else{$GLOBALS['db__estoreItems']="a:0:{}";}
		
		//if we are generating multiple new codes, process here - NOTE we will also save the multiCodeGen value to the databsae for possible future reference
		if(isset($GLOBALS['db__multiCodeGen'])){
			//process if multiCodeGen has an integer value
			if(intval($GLOBALS['db__multiCodeGen'])>0){
				//first get a list of all current codes in the system
				$oldCodes=array();
				$cdRes=processDB('query',"SELECT * FROM `".$curPanel."`");
				while($cdRow=processDB('assoc',$cdRes)){
					if($cdRow['code']){$oldCodes[]=$cdRow['code'];}
					if($cdRow['multiCodes']){
						$multiCodes=explode(',',$cdRow['multiCodes']);
						foreach($multiCodes as $mCode){
							if($mCode){$oldCodes[]=$mCode;}
						}
					}
				}
				//now generate new codes
				$codeTotal=intval($GLOBALS['db__multiCodeGen']);
				if($codeTotal>5000){$GLOBALS['db__multiCodeGen']=$codeTotal=5000;}
				$newCodes=array();
				while(count($newCodes)<$codeTotal){
					$newCode=strtoupper(createID(12));
					//replace potentially confusing characters and numbers
					$newCode=str_replace('I','A',str_replace('1','B',str_replace('O','C',str_replace('0','D',$newCode))));
					if(!in_array($newCode,$oldCodes)){$newCodes[]=$newCode;}
				}
				$GLOBALS['db__multiCodes']=implode(",",$newCodes);
			}
			//dont save multiCodeGen values to the database
			unset($GLOBALS['db__multiCodeGen']);
			unset($GLOBALS['type__multiCodeGen']);
		}
		
		//if multiCode content exists, make sure there are no spaces EXCEPT after the commas separating the codes (makes line wraps more readable)
		if($GLOBALS['db__multiCodes']){
			$GLOBALS['db__multiCodes']=strtoupper(trim(str_replace(",",", ",str_replace(" ","",str_replace("\n"," ",str_replace("\r\n"," ",$GLOBALS['db__multiCodes']))))));
		}
		$GLOBALS['type__multiCodes']='MEDIUMTEXT';
		
		//if pType==multicode, usage is automatically Once Per Code
		if($GLOBALS['db__pType']=='multicode'){
			$GLOBALS['db__usage']='Once Per Code';
		}
		
		//process select setups that have an alternate field entry
		//dbSelectProcess(array('DBcol'=>'specialty'));
		//dbSelectProcess(array('DBcol'=>'type'));
		//process the date variables
			
		if($_SESSION['masterPrefs']['promosAltValue']){
			//if an alternate end date has been selected, make SURE there is an alternate start date
			if($GLOBALS['db__endDateAlt']&&!$GLOBALS['db__startDateAlt']){$GLOBALS['db__startDateAlt']=$GLOBALS['db__startDate'];}
		
			dbDatePickerProcess(array('DBcol'=>'startDateAlt'));
			dbDatePickerProcess(array('DBcol'=>'endDateAlt','endOfDay'=>1));
		}
		
		dbDatePickerProcess(array('DBcol'=>'startDate'));
		dbDatePickerProcess(array('DBcol'=>'endDate','endOfDay'=>1));
		
		//now do image uploads
		$uploadList=array();
		if($_SESSION['masterPrefs']['promosAsPages'] && $showIcon){$uploadList[]=array('DBcol'=>'myimg_icon','allowedExt'=>array('JPG','JPEG','PNG'),'uploadFolder'=>'_estore_promotions_icons','overwriteOK'=>1);}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		//print $GLOBALS['db__'.$inputName];exit;
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//nothing needed here for this panel
	break;
	
	case "onSubmitJS":
		//include the imgLibSubmit function
		#$returnData.="\nreturn opener.assocProdUpdate('popWin');\n";
	break;
	
	
	//HTML editor options
	case 'HTMLeditorH': return 250; break;
	case 'HTMLeditorW': return 550; break;
	//case 'HTMLeditorCSS': return "/_css/input.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	#case 'HTMLeditorBtns1':return 'bold,italic,underline,bullist,forecolor,link,unlink,undo'; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $freeShipOpts, $canadaAdmin, $usedCt, $cartTotals, $subTotals;
	switch($getData){
	
	case 'title':
		#IF BATCH UPLOAD IS NEEDED - see trout lake camps site for sample csv upload scripts
		#$returnData.='<br /><iframe name="promoCodeUpload" id="promoCodeUpload" src="/_panels/admin/promo_codes_upload.php" frameborder="0" width="600" height="55" scrolling="no"></iframe>';
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run if this record is being deleted
		global $result;
		//reset the internal DB pointer to the first row
		/*@processDB('seek',$result,0);
		$delCol='libimg_1';
		while(@$row=processDB('assoc',$result)){
			//delete the associated image, even though they are libimg files, UNLESS it is used by another record
			@$resultCK=processDB('query',"SELECT * FROM ".$curPanel." WHERE ".$delCol."='".$row[$delCol]."'");
			if(!@processDB('rowCt',$resultCK) || @processDB('rowCt',$resultCK)<=1){removeFiles('fileSearch',$row[$delCol],$curPanel,1);}
		}*/
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		//$returnData[]=array('title'=>'Title','type'=>'dbSelect','column'=>'title');
		$returnData[]=array('title'=>'Promotion','type'=>'dbField','column'=>'code');
		$returnData[]=array('title'=>'Promo Type','type'=>'dbSelect','column'=>'pType');
		$returnData[]=array('title'=>'Discount Type','type'=>'dbSelect','column'=>'type');
		#if($_SESSION['masterPrefs']['promosFreeProducts']){$returnData[]=array('title'=>'Free Items','type'=>'dbSelect','column'=>'freeItems','checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title');}
		$returnData[]=array('title'=>'Minimum Purchase','type'=>'dbSelect','column'=>'minPurchase');
		$returnData[]=array('title'=>'Maximun Value','type'=>'dbSelect','column'=>'maxValue');
		$returnData[]=array('title'=>'Promo Usage','type'=>'dbSelect','column'=>'usage');
		$returnData[]=array('title'=>'Notes','type'=>'dbField','column'=>'notes');
		if($_SESSION['masterPrefs']['promosNotesInCart']){$returnData[]=array('title'=>'Show Notes in Cart','type'=>'dbSelect','column'=>'showNotes','boolean'=>1);}
		if(!$_SESSION['masterPrefs']['noShip'] && $_SESSION['masterPrefs']['freeShip']){
			#$returnData[]=array('title'=>'Free Shipping','type'=>'dbSelect','column'=>'shipping','boolean'=>1);
			$returnData[]=array('title'=>'Free Shipping','type'=>'dbSelect','column'=>'shipping','selectList'=>$freeShipOpts,'reverseKeyVals'=>1);
		}
		if($_SESSION['masterPrefs']['showSalePricing']){$returnData[]=array('title'=>'Reg Priced Only','type'=>'dbSelect','column'=>'regPriceOnly','boolean'=>1);}
		if(accessData('accountMemberships')){$returnData[]=array('title'=>'Members Only','type'=>'dbSelect','column'=>'membersOnly','boolean'=>1);}
		if($_SESSION['masterPrefs']['promosAsPages']){$returnData[]=array('title'=>'Show as New Page','type'=>'dbSelect','column'=>'salePage','boolean'=>1);}
		$returnData[]=array('title'=>'Active','type'=>'dbSelect','column'=>'approved','boolean'=>1);
      if(!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])){$returnData[]=array('title'=>'Canada Active','type'=>'dbSelect','column'=>'approvedCA','boolean'=>1);}
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
      if($canadaAdmin){$filterString.=($filterString?' AND ':' WHERE ')."canadaAdmin='1'";} //7-16-24 HODAG - canadaAdmin will need to be added to the _estore_promotions table
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		$returnData="id";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerList=array(column title => database column or 0 if not a sortable column)
		
		$headerList=array('Promotion<div class="bodySmallLiteGray divDivider" style="color:#6b6b6b;">Promo&nbsp;Type</div>'=>0,'Discount<br />Type'=>'type','Discount<br />Amount'=>'amount');
		if(!$_SESSION['masterPrefs']['noShip'] && $_SESSION['masterPrefs']['freeShip']){$headerList['Free<br />Shipping']='shipping';}
		$headerList=array_merge($headerList,array('Minimum<br />Purchase'=>'minPurchase','Max<br />Value'=>'maxValue'/*'Taxable<br />Amount'=>0,*/));
		if($_SESSION['masterPrefs']['showSalePricing']){$headerList['Reg Price<br />Itms Only']='regPriceOnly';}
		if(accessData('accountMemberships')){$headerList['Members<br />Only']='membersOnly';}
		$headerList=array_merge($headerList,array('Usage<br />Limits'=>'usage','Start<br />Date'=>'startDate','End<br />Date'=>'endDate'));
		if($_SESSION['masterPrefs']['promosFreeProducts']){$headerList['Free<br />Item']=0;}
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized']/* && !$_SESSION['masterPrefs']['shopMultiCats']*/){$headerList['Specific<br />Categories']=0;}
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized'] && $_SESSION['masterPrefs']['shopSubCatGroups']){$headerList['Specific<br />Subcats']=0;}
		if($_SESSION['masterPrefs']['promosProdSpecific']){$headerList['Specific<br />Items']=0;}
		$headerList['Notes']=0;
		if($_SESSION['masterPrefs']['promosNotesInCart']){$headerList['Show<br />Notes']='showNotes';}
		
		$headerList['Used<span class="bodySmallBlue divDivider">Cart&nbsp;Total</span><span class="bodySmallGreen divDivider">Final&nbsp;Total</span>']=0;
		if($_SESSION['masterPrefs']['promosDirectAddURL']){$headerList['Direct<br />URL']=0;}
		if(!$canadaAdmin){$headerList[(!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])?'US<br />':'').'Active']='approved';}
      if(!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])){$headerList['Canada<br />Active']='approvedCA';}
		
		#$headerList=array_merge($headerList,array('Used'=>0,'Active'=>'approved'));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		//convert the startDate column into a friendlier format
		$pType=$row["code"].'<div class="bodySmallLiteGray" style="padding-top:1px;">'.$row['pType'].'</div>';
      if($row['autoshipReq']){
			$pType.='<div class="bodySmallRed" style="padding-top:1px;">Autoship Req</div>';
      }
      if(!$canadaAdmin && !empty($row['canadaAdmin'])){$pType.='<div class="bodySmallOrange" style="padding-top:1px;">[CA Admin]</div>';}
		if($_SESSION['masterPrefs']['promosAsPages'] && $row['salePage']){
			$pType.='<div class="bodySmallRed" style="padding-top:1px;">&bull; sale page &bull;</div>';
		}
		if($row['pType']=='multicode'){
			$pType.='<div style="padding-top:3px;margin-top:3px;border-top:1px dashed #ccc;font-weight:normal;" class="bodySmallBlue">Total Codes: '.(!trim($row['multiCodes'])?'0':count(explode(',',$row['multiCodes']))).'</div>';
			#$pType.='<div style="padding:7px 0px 2px 0px;"><a href="#" class="cssBtn">Download Codes</a></div>';
			$pType.='<div style="padding-top:3px;margin-top:3px;border-top:1px dashed #ccc;color:#990000;font-weight:normal;"><a href="/_panels/admin/_estore_promotions.php?multicode_download='.$row['id'].'" class="bodySmallHot2"
			onmouseover="imageSwap(\'enter\',\'codeDwn_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'codeDwn_'.$row['id'].'\');"><img 
			src="/_images/shared/icon_arrowDown_norm.png" id="codeDwn_'.$row['id'].'" style="position:relative;margin-right:4px;top:1px;" />Download Codes</a></div>';
		}
		#if($row['noMemDiscount']){
		#	$pType.='<div style="padding-top:3px;margin-top:3px;border-top:1px dashed #ccc;font-weight:normal;" class="bodySmallRed">No Member Discount</div>';
		#}
		$returnData.=cellDisplay(array('data'=>$pType,'showNone'=>1,'useGray'=>0/*,'align'=>'left'*/,'class'=>'bodySmallBold'));
		$returnData.=cellDisplay(array('data'=>$row["type"],'showNone'=>1,'useGray'=>1/*,'align'=>'left'*/));
		
		$pValue=$row["type"]=='Dollars'||$row["type"]=='Merchandise Credit'?'$'.number_format($row["amount"],2,'.',''):$row["amount"].'%';
		if($_SESSION['masterPrefs']['promosAltValue']&&$row["amountAlt"]&&($row["endDateAlt"]||$row["startDateAlt"])){
			$pValue.='<div style="padding-top:3px;margin-top:3px;border-top:1px dashed #ccc;color:#ad4c05;">'.($row["type"]=='Dollars'||$row["type"]=='Merchandise Credit'?'$'.number_format($row["amountAlt"],2,'.',''):$row["amountAlt"].'%').'</div>';
		}
		$returnData.=cellDisplay(array('data'=>$row['pType']=='trial'?$row['trialDays'].' days':$pValue,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBlue'/*,'align'=>'left'*/));
		
		if(!$_SESSION['masterPrefs']['noShip'] && $_SESSION['masterPrefs']['freeShip']){
			#$returnData.=booleanToggleDisplay(array('DBcol'=>'shipping','bkgd'=>0,'reverse'=>1));
			$freeShipVal="No";
			foreach($freeShipOpts as $k => $v){if($row['shipping']==$v){$freeShipVal=$k;break;}}
			$returnData.=cellDisplay(array('data'=>$row['pType']=='trial'||$row['pType']=='storewide'?'n/a':$freeShipVal,'showNone'=>1,'useGray'=>1,'class'=>$row['pType']=='trial'||$row['pType']=='storewide'?'bodySmallLiteGray':'bodySmallBlue'/*,'align'=>'left'*/));
		}
		
		$returnData.=cellDisplay(array('data'=>($row['pType']=='trial'||$row['pType']=='storewide'?'n/a':($row["minPurchase"]?'$'.number_format($row["minPurchase"],2,'.',''):'')),'showNone'=>1,'useGray'=>1,'class'=>$row['pType']=='trial'||$row['pType']=='storewide'?'bodySmallLiteGray':''));
		$returnData.=cellDisplay(array('data'=>($row['pType']=='trial'||$row['pType']=='storewide'?'n/a':($row["maxValue"]?'$'.number_format($row["maxValue"],2,'.',''):'')),'showNone'=>1,'useGray'=>1,'class'=>$row['pType']=='trial'||$row['pType']=='storewide'?'bodySmallLiteGray':''));
		if($_SESSION['masterPrefs']['showSalePricing']){$returnData.=$row['pType']=='trial'||$row['pType']=='storewide'?cellDisplay(array('data'=>'n/a','class'=>'bodySmallLiteGray')):booleanToggleDisplay(array('DBcol'=>'regPriceOnly','bkgd'=>0,'reverse'=>1));}
		if(accessData('accountMemberships')){$returnData.=$row['pType']=='trial'||$row['pType']=='storewide'?cellDisplay(array('data'=>'n/a','class'=>'bodySmallLiteGray')):booleanToggleDisplay(array('DBcol'=>'membersOnly','bkgd'=>0,'reverse'=>1));}
		
		$returnData.=cellDisplay(array('data'=>$row["usage"]=='Exact Use Count'?$row['usageCt'].' Uses':$row["usage"],'showNone'=>1,'useGray'=>1/*,'align'=>'left'*/));
		
		$pStartDate=date("n/j/y",$row["startDate"]);
		if($_SESSION['masterPrefs']['promosAltValue']&&$row["amountAlt"]&&($row["endDateAlt"]||$row["startDateAlt"])){
			$pStartDate.='<div style="padding-top:3px;margin-top:3px;border-top:1px dashed #ccc;color:#ad4c05;">'.date("n/j/y",($row["startDateAlt"]?$row["startDateAlt"]:$row["startDate"])).'</div>';
		}
		$returnData.=cellDisplay(array('data'=>$pStartDate,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBlue'/*,'align'=>'left'*/));
		
		$pEndDate=$row["endDate"]?date("n/j/y",$row["endDate"]):'<span class="bodySmallWarning">no-expire</span>';
		if($_SESSION['masterPrefs']['promosAltValue']&&$row["amountAlt"]&&($row["endDateAlt"]||$row["startDateAlt"])){
			$pEndDate.='<div style="padding-top:3px;margin-top:3px;border-top:1px dashed #ccc;color:#ad4c05;">'.($row["endDateAlt"]?date("n/j/y",$row["endDateAlt"]):'no-expire').'</div>';
		}
		$returnData.=cellDisplay(array('data'=>$pEndDate,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBlue'/*,'align'=>'left'*/));
		
		if($_SESSION['masterPrefs']['promosFreeProducts']){
			$prod=""; if($row['freeItems']){$pRow=processDB('queryAssoc',("SELECT `title` FROM `_estore_items` WHERE `id`='".$row['freeItems']."'")); $prod='&bull;&nbsp;'.$pRow['title'];}
			$returnData.=cellDisplay(array('data'=>$row['pType']=='trial'||$row['pType']=='storewide'?'n/a':$prod,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>$row['pType']=='trial'||$row['pType']=='storewide'?0:1,'class'=>$row['pType']=='trial'||$row['pType']=='storewide'?'bodySmallLiteGray':''));
		}
		
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized']/* && !$_SESSION['masterPrefs']['shopMultiCats']*/){$returnData.=assocCatsSetup(1,'assocCats');}
		if($_SESSION['masterPrefs']['promosCatSpecific'] && $_SESSION['masterPrefs']['shopCategorized'] && $_SESSION['masterPrefs']['shopSubCatGroups']){$returnData.=assocSubCatGroupsSetup(1,'assocSubCatGroups');}
		if($_SESSION['masterPrefs']['promosProdSpecific']){$returnData.=$row['pType']=='trial'/*||$row['pType']=='storewide'*/?cellDisplay(array('data'=>'n/a','class'=>'bodySmallLiteGray')):estoreAssocItemsSetup(1,'',1,1);}
		
		$returnData.=cellDisplay(array('data'=>($row["notes"]?$row["notes"]:'--'),'max-width'=>165,'showNone'=>0,'useGray'=>1,'align'=>$row["notes"]?'left':'center','class'=>$row["notes"]?'':'bodySmallLiteGray'));
		if($_SESSION['masterPrefs']['promosNotesInCart']){$returnData.=booleanToggleDisplay(array('DBcol'=>'showNotes','bkgd'=>0,'reverse'=>1));}
	
		//display how many times this code has been used - values setup in noDelete step below
		if($row['pType']=='storewide'){
			$returnData.=cellDisplay(array('data'=>'n/a','showNone'=>1,'useGray'=>1,'class'=>'bodySmallLiteGray'));
		}else{
			$returnData.='<td align="center" class="bodySmall'.($usedCt>0?'Warning':'LiteGray').'">'.
			($usedCt>0?($usedCt.' time'.($usedCt!=1?'s':'')):'--').
			($cartTotals>0?'<div class="divDivider bodySmallBlue">$'.number_format($cartTotals,2,'.',',').'</div>'.'<div class="divDivider bodySmallGreen">'.($subTotals==0?'no cost':'$'.number_format($subTotals,($subTotals==0?0:2),'.',',')).'</div>':'').
			'</td>';
		}
		
		if($_SESSION['masterPrefs']['promosDirectAddURL']){
			$dURL=$row['pType']=='standard'||$row['pType']=='trial'?1:0;
			$returnData.=cellDisplay(array('data'=>$dURL?generatePromoCodeURL($row,0):'<span class="bodySmallLiteGray">n/a</span>','isLink'=>$dURL?1:0,'collapsableMenu'=>$dURL?1:0));
		}
		
		#$returnData.=booleanDisplay($row["approved"]);
		if(!$canadaAdmin){$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));}
      if(!empty($_SESSION['masterPrefs']['canadaSeparateProcessing'])){$returnData.=booleanToggleDisplay(array('DBcol'=>'approvedCA','bkgd'=>1,'reverse'=>0));}
	break;
	
   case 'noDelete': 
      //figure out how many times this code has been used - if more than zero, dont allow record deletion
		$usedCt=0; 
		if($row['pType']!='storewide'){
         if($row['pType']=='multicode'){
            $mCodes=explode(', ',$row['multiCodes']);
            $mCodeSearch=array();
            foreach($mCodes as $mCode){$mCodeSearch[]="`promoCode`='".$mCode."'";}
            if(count($mCodeSearch)>0/* && accessData('liveServer')*/){
               @$ckRes=processDB('query',"SELECT `id`,`costs` FROM `_estore_transactions` WHERE (".implode(" OR ",$mCodeSearch).") AND `deleted`!='1' AND `pmtStatus`!='unconfirmed'");
               $usedCt+=@processDB('rowCt',$ckRes);
            }
         }else{
            @$ckRes=processDB('query',"SELECT `id`,`costs` FROM `_estore_transactions` WHERE (`promoCode`='".escapeString($row['code'])."' OR `autoPromoCode`='".escapeString($row['code'])."') AND `deleted`!='1' AND `pmtStatus`!='unconfirmed'");
            $usedCt+=@processDB('rowCt',$ckRes);
            //also check older format txn_history table if it exists - NO COSTS WILL BE TAKEN FROM THIS
            if(table_exists('txn_history')){
               @$ckResOld=processDB('query',"SELECT `id` FROM `txn_history` WHERE `promo_code`='".escapeString($row['code'])."'");
               $usedCt+=@processDB('rowCt',$ckResOld);
            }
         }
         $cartTotals=0; $subTotals=0;
         while($ckRow=processDB('assoc',$ckRes)){
            $txnCosts=unserialize($ckRow['costs'],['allowed_classes'=>false]);
            $cartTotals+=$txnCosts['cartTotal'];
            $subTotals+=$txnCosts['subTotal'];
         }
      }
      return ($usedCt??0)>0?1:0;
   break;
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup(1,1,1);
	}
}


?>