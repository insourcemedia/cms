<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

$fRecOrders=accessData('formBuilderRecordTxn');
$fPmts=accessData('formBuilderPayments');
$fInstallPmts=accessData('formBuilderPaymentInstallments')?1:0;
$fShowIncompletePmts=accessData('formBuilderShowIncompletePmts');
$hideTableTxnIDs=$_SESSION['sitePanels'][$curPanel]['hideTableTxnID']?1:0;
	
//create array of all possible form names for use below - not using ALL form setup data since the config portions are enormous and not needed - use asterisk selection since some columns may not be present in all datbases - such as survey and quiz
$fbData=array(); $fbRes=processDB('query',"SELECT * FROM `_form_setup`");
while($fbRow=processDB('assoc',$fbRes)){
   $fbData[$fbRow['id'].'_']=array('title'=>$fbRow['title'],'url'=>$fbRow['lookupURL'],'surveyRes'=>$fbRow['survey']&&$fbRow['surveyGroups']&&$fbRow['surveyResShow']?1:0,'draftReminderTxt'=>$fbRow['draftReminderTxt'],'encryptCipher'=>$fbRow['encryptCipher']);
}

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $showImage, $showTicker, $showDate, $showPgLink, $fbData, $fRecOrders, $fPmts, $fInstallPmts, $fShowIncompletePmts, $hideTableTxnIDs; //panel globals
	
	switch($getData){
	
      case 'update':
         ## ADAPTED FROM _estore_transasctions.php ##
		   $pOK=0;
         //process action on provided transaction record ID if requested
         if($rID=intval($_REQUEST['txnRecord'])){ #error_log('process record: '.$rID);
            global $reqVars;
            $txnRoute=$_REQUEST['txnRoute']?strip_tags($_REQUEST['txnRoute']):'paymentUpdate';
            $txnAction=strip_tags($_REQUEST['txnAction']);
            if($txnAction=='refund'){
               $reqVars['refundTotal']=number_format(floatval(strip_tags($_REQUEST['txnRefund'])),2,'.','');
            }
            $processRes=updateOrderStatus($txnRoute,$txnAction,$rID,$curPanel,array());
            if($processRes[0]!='success'){
               $txnAlertMsg=(strpos(strtolower($processRes[1]),'error')===false?'Error: ':'').$processRes[1];
            }elseif($txnRoute=='paymentUpdate' && ($txnAction=='refund'||$txnAction=='void') && empty($_REQUEST['txnLiveCancel'])){
               $txnAlertMsg='Transaction marked as '.$txnAction.'ed in the Placed Orders database,<br />BUT you must still manually '.$txnAction.' this transaction in your payment gateway.';
            }else{
               $pOK=1;
               switch($txnRoute){
                  case 'paymentUpdate': $txnAlertMsg='Payment '.$txnAction.' completed successfully.'; break;
               }
            }
            #$GLOBALS['txnProcessMsg']='<br /><span class="bodyBold" style="color:#'.$txnAlertColor.';line-height:18px;">* '.$txnAlertMsg.' *</span>';
            $GLOBALS['txnProcessMsg']='<div class="panel'.($pOK?'Success':'Fail').'Msg" style="margin-bottom:10px;">'.$txnAlertMsg.'</div>';
         }
      break;
	
	case 'title':
		//show applicable panel title controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
      
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);} 
      
      ## ADAPTED FROM _estore_transasctions.php ##
		$returnData.='<input type="hidden" name="updateRecords" id="updateRecords" value="0" />';
		$returnData.='<input type="hidden" name="editPanel" id="editPanel" value="'.urlencode($curPanel).'" />';
		
		$returnData.='<input type="hidden" name="txnRecord" id="txnRecord" value="" />';
		$returnData.='<input type="hidden" name="txnAction" id="txnAction" value="" />';
		$returnData.='<input type="hidden" name="txnRoute" id="txnRoute" value="" />';
		$returnData.='<input type="hidden" name="txnRefund" id="txnRefund" value="" />';
		$returnData.='<input type="hidden" name="txnLiveCancel" id="txnLiveCancel" value="" />';
		
		if(@$GLOBALS['txnProcessMsg']){$returnData.=$GLOBALS['txnProcessMsg'];}
      ob_start(); ?>
      <script>
         function fbResendConfEmail(fID,pwd,rID){
            $("#resendEm_"+rID).addClass('bodySmallLiteGray').html('Sending');
            $.get("/forms/"+fID+"?frPwd="+pwd+"&fPrc=emconfmsgsend",{},function(ret){
               $("#resendEm_"+rID).removeClass('bodySmallLiteGray').html('Resend');
               alert(ret?ret:"Sorry, unable to resend confirmation email.");                           
            });
         }
         function fbDraftReminderEmail(fID,pwd,rID){ 
            //if(confirm("Please confirm you wish to send a completion reminder for this draft submission.")){
               $("#draftReminderBtn_"+rID).addClass('bodySmallLiteGray').html('Sending');
               $.get("/forms/"+fID+"?frPwd="+pwd+"&fPrc=emdraftmsgsend",{},function(ret){
               $("#draftReminderBtn_"+rID).removeClass('bodySmallLiteGray').html('Reminder');
                  alert(ret?ret:"Sorry, unable to send completion reminder email.");                           
               });
            //}
         }
         function inlineTxnAction(pID,txnAct,pmtTotal,addlRefund,liveCancel){
				reqSend=0; refundAmt=0;
            if(txnAct=='refund'){
					refundAmt = prompt("Please enter the"+(addlRefund==1?' additional':'')+" amount to be refunded",pmtTotal);
					if(refundAmt==null){return;} //user canceled
					if(isNaN(parseFloat(refundAmt))){alert("You must enter some dollar amount to be refunded.");return;}
					if(parseFloat(refundAmt)==0){alert("You must enter some dollar amount to be refunded.");return;}
               if(parseFloat(refundAmt)>parseFloat(pmtTotal)){alert("The refund cannot be greater than the "+(addlRefund==1?'remaining':'original')+" payment.");return;}
					$("#txnRefund").val(refundAmt); reqSend=1;
				}else{
					reqSend=confirm("Please confirm that you want to "+txnAct+" this transaction.");
				}
				if(reqSend==1){
					$("#"+txnAct+"TxnBtn"+pID).html('<span style="color:#aaa;">process</span>');
					$("#txnRecord").val(pID);
					$("#txnAction").val(txnAct);
					$("#updateRecords").val(1);
					$("#txnLiveCancel").val(liveCancel?1:0);
					//alert($("#txnLiveCancel").val()); return;
					document.tableForm.submit();
				}
			}
      </script>
      <?php $returnData.=ob_get_clean();
		//show applicable panel subtitle controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
		#$delCols=array('libimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		#$returnData[]=array('title'=>'Submission ID','type'=>'dbField','column'=>'id','exact'=>1);
		$returnData[]=array('title'=>'Submission ID','type'=>'dbField','column'=>'id','exact'=>1,'csv'=>1); //csv allows multiple IDs in a single search 
		if(accessData('formBuilderUserAcctAssoc')){$returnData[]=array('title'=>'Acct ID','type'=>'dbField','column'=>'acctID','exact'=>1);}
		if($fPmts){
			if($fRecOrders){$returnData[]=array('title'=>'Order ID','type'=>'dbField','column'=>'orderID','exact'=>0);}
			$returnData[]=array('title'=>'Transaction ID','type'=>'dbField','column'=>'txnID','exact'=>1);
			if($fShowIncompletePmts){$returnData[]=array('title'=>'Incomplete Txn','type'=>'dbSelect','column'=>'txnHide','boolean'=>1);}
		}
		$returnData[]=array('title'=>'Access Code','type'=>'dbField','column'=>'pswd');
		$returnData[]=array('title'=>'Name (if available)','type'=>'dbField','column'=>'name');
		$returnData[]=array('title'=>'Email (if available)','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
		$returnData[]=array('title'=>'Content Search','type'=>'dbField','column'=>'data');
		$returnData[]=array('title'=>'Form','type'=>'dbSelect','column'=>'formID','checkTable'=>'_form_setup','checkCol'=>'id','dispCol'=>'title','sort'=>1);
		$returnData[]=array('title'=>'Submission Date','type'=>'dbDateSpan','column'=>'tStamp','isInt'=>1);
		$returnData[]=array('title'=>'Saved As Draft','type'=>'dbSelect','column'=>'draft','boolean'=>1);
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
	break;
	
	
	case 'hardcodeFilters':
		if($fPmts&&!$fShowIncompletePmts){$filterString.=($filterString?" AND ":" WHERE ")."`txnHide`!='1'";}
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'defSortBy':
		$returnData="tStamp";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Edit'=>0,'Download'=>0);
		if(accessData('formBuilderUserAcctAssoc')){$headerList['User<br />Acct']=0;}
		$headerList=array_merge($headerList,array('Status'=>'draft','Submission<br />Date'=>'tStamp','Form Name'=>0));
		//include any custom processing if requested
		if($customProcess){
         if($customHeader=customRecordsDisplay($getData)){
            $headerList=array_merge($headerList,$customHeader);
         }
      }
		$headerList=array_merge($headerList,array('User Name<br /><span style="font-weight:normal;">(if available)</span>'=>'name','User Email<br /><span style="font-weight:normal;">(if available)</span>'=>0));

		if($customProcess){ //10-31-25 BTM
         if($customHeader=customRecordsDisplay('headerPostUserName')){
            $headerList=array_merge($headerList,$customHeader);
         }
      } 

		if(accessData('formBuilderAllowUpload')){$headerList['Uploaded<br />Files']=0;}
		if($fPmts){
			$headerList['Payment'.($fRecOrders||$hideTableTxnIDs?'':'<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;font-size:9px;color:#585858;font-weight:normal;">Transaction ID</div>')]=0;
			if($fRecOrders){$headerList['Order ID'.($hideTableTxnIDs?'':'<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;font-size:9px;color:#585858;font-weight:normal;">Transaction ID</div>')]=0;}
         elseif(accessData('formBuilderAllowRefunds')){$headerList['Refund']=0;} //if not creating order records for form payments, offer refund processing here
		}
		$accessCodeTitle=accessData('formBuilderPasswordTitle')?accessData('formBuilderPasswordTitle'):'Access'.(accessData('formBuilderCaptureUserIP')?' ':'<br />').'Code'.
      (accessData('formBuilderCaptureUserIP')?'<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;font-weight:bold;" class="bodySmallDarkOrange">User IP</div>':'');
		$headerList[$accessCodeTitle]=0;
      if(accessData('formBuilderCaptureUserAgent')){$headerList['User<br />Agent']=0;}
      if(accessData('formBuilderAdminSubMsgLink')){$headerList['Conf<br />Msg']=0;}
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content': 
		$txnPending=$fPmts&&$row['pmtTotal']&&$row['txnHide']&&(!$row['pmtStatus']||$row['pmtStatus']=='pending')?1:0; 
		#$returnData.=booleanDisplay($row['sponsored'],0);
		$editBtn='<a name="editBtn_'.$row['id'].'" id="editBtn_'.$row['id'].'" href="/forms/'.$fbData[$row['formID'].'_']['url'].'?pv=1&frPwd='.$row['pswd'].'&acctID='.$row['acctID'].'&adm=1" target="_blank" 
		onMouseOver="top.imageSwap(\'enter\',\'iconEdit_'.$row['id'].'\',\'navBottom\')" onMouseOut="top.imageSwap(\'leave\',\'iconEdit_'.$row['id'].'\',\'navBottom\')"><img 
		id="iconEdit_'.$row['id'].'" name="iconEdit_'.$row['id'].'" src="/_images/shared/icon_editLg_norm.png" border="0" alt="" /></a>';
		$returnData.=cellDisplay(array('data'=>$editBtn));
		
      //make PDF 
		#$pdfTitle=urlencode(str_replace('"','',($row['name']?$row['name'].'-':($row['eAdd']?decryptData(accessData('encstr'),$row['eAdd']).'-':'')).$fbData[$row['formID'].'_']['title']).'-'.date("n.j.y",$row['tStamp']));
		#$pdfLink='/content/pages/forms.php?fID='.$row['formID'].'&fPrc=pdf&pv=1&ftl='.$pdfTitle.'&fPwd='.$row['pswd'].'&acctID='.$row['acctID'].'&adm=1';
		$pdfTitle=str_replace('"','',($row['name']?$row['name'].'-':($row['eAdd']?decryptData(accessData('encstr'),$row['eAdd']).'-':'')).$fbData[$row['formID'].'_']['title']).'-'.date("n.j.y",$row['tStamp']); #error_log('pdfTitle: '.$pdfTitle);
		$pdfLink='/frmpdf?'.urlencode(base64_encode($row['formID'].'|'.$row['pswd'].($fbData[$row['formID'].'_']['surveyRes']?'~svresall':'').'|'.$row['acctID'].'|'.$pdfTitle));
		$outputLink='<a href="'.$pdfLink.'" style="text-decoration:none;" target="_top"><img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" /></a>';
		$outputLink.='<a href="/_panels/admin/_form_output.php?fID='.$row['formID'].'&sID='.$row['id'].'&fExt=xls" style="text-decoration:none;margin-left:13px;" target="_top"><img src="/_images/shared/_file_icons_v2/_xc_icon_xls.png" width="18" height="18" /></a>';
		
      //include results-only output for surveys
		if($fbData[$row['formID'].'_']['surveyRes']){
			$pdfLinkRes='/frmpdf?'.urlencode(base64_encode($row['formID'].'|'.$row['pswd'].'~svresonly|'.$row['acctID'].'|'.$pdfTitle));
			$outputLink.='<div style="padding-top:5px;margin-top:4px;border-top:1px solid #ccc;">
				<a href="'.$pdfLinkRes.'" style="text-decoration:none;font-weight:normal;" class="bodySmallHot" target="_top"><!--<img src="/_images/shared/_file_icons_v2/_xc_icon_pdf.png" width="18" height="18" /> 
				<span style="position:relative;top:-5px;left:1px;">-->Results Only<!--</span>--></a>
			</div>';
		}
		$returnData.=cellDisplay(array('data'=>$outputLink));
		
      //user account
		if(accessData('formBuilderUserAcctAssoc')){
			$dSuffix="";
			if($row['acctID']){
				$acctLink='/_libs/panel_setup.php?accessArea=adminPanels&newPanel=_usracts&curPage=1&newFilters=1&filterShowRows=1000&filter__id='.$row['acctID'].'&updateTopNav=1';
				$dSuffix.='<div style="padding-top:4px;margin-top:4px;border-top:1px solid #ccc;"><a class="bodySmallHot" href="'.$acctLink.'" style="text-decoration:none;font-weight:normal;">Show Account &#x00bb;</a></div>';
			}
			$returnData.=cellDisplay(array('data'=>$row['acctID'],'dataSuffix'=>$dSuffix,'showNone'=>1,'useGray'=>1,'checkTable'=>'_usracts','checkCol'=>'id','dispCol'=>array('firstName','lastName')));
		}

		//other data - 4-15-26 TLC HR - added draft reminder
      $draft='Saved Draft';
      if(accessData('formBuilderDraftNotice') && !empty($row['draft']) && !empty($fbData[$row['formID'].'_']['draftReminderTxt']) && !empty($row['eAdd'])){
         #$draft.='<div style="padding-top:3px;"><div class="cssBtn" style="cursor:pointer;" onclick="fbDraftReminderEmail(\''.$row['formID'].'\',\''.$row['pswd'].'\',\''.$row['id'].'\');" id="draftReminderBtn_'.$row['id'].'">Reminder</div></div>';
         $draft.='<div style="margin-top:3px;padding-top:3px;border-top:1px solid #ccc;"><a href="javascript:void(0);" onclick="fbDraftReminderEmail(\''.$row['formID'].'\',\''.$row['pswd'].'\',\''.$row['id'].'\');" class="bodySmallHot" 
         style="text-decoration:none;font-weight:normal;" id="draftReminderBtn_'.$row['id'].'">Reminder</a>';
         //show date of previous reminder if available
         if(!empty($row['draftRemindDate'])){$draft.='<div style="padding-top:2px;" class="bodySmallDarkOrange">Sent: '.date("n/j/y",$row['draftRemindDate']).'</div>';}
         $draft.='</div>';

      }
		$returnData.=cellDisplay(array('data'=>$txnPending?'Transaction<br />Incomplete':($row["draft"]?$draft:'Submitted'),'nobr'=>1,'showNone'=>1,'useGray'=>1,'class'=>'bodySmall'.($txnPending?'Red':($row["draft"]?'Orange':'Green'))));
		$returnData.=cellDisplay(array('data'=>$row["tStamp"]?date("n/j/y",$row["tStamp"]):'','nobr'=>1,'showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>$fbData[$row['formID'].'_']['title'],'nobr'=>1,'showNone'=>1,'useGray'=>1));

		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		$returnData.=cellDisplay(array('data'=>$row['name'],'nobr'=>1,'showNone'=>1,'useGray'=>1));
		$returnData.=cellDisplay(array('data'=>$row["eAdd"],'decrypt'=>1,'isEmail'=>1,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallHot'));

		if(@$customProcess){$returnData.=customRecordsDisplay('contentPostUserName');} //10-31-25 BTM

		//uploads
		if(accessData('formBuilderAllowUpload')){ //check for any uploaded files associated with this submission.  If has any, show title and link in a collapsable div
			if(accessData('formBuilderEncryptAll') && $row['data']!='' && substr($row['data'],0,2)!='a:'){$row['data']=decryptData(accessData('encstr'),$row['data'],0,($fbData[$row['formID'].'_']['encryptCipher']??""));}
			$savedData=unserialize($row['data'],['allowed_classes'=>false]); $uploadData=""; $allUploads=array(); $uploadPfx="";
			//create an array of answer data based NOT on the current form ordering ($fbID) BUT rather on the individual input rID so we're sure to match data with inputs
			foreach($savedData as $fbID => $fb){
				if(strpos($fb['tp'],'Upload')!==false && $fb['a'][0]){
					$curUpload=explode(',',$fb['a'][0]); //split by comma for mulit-file uploads
					foreach($curUpload as $curUploadFile){
                  if(empty($uploadPfx)){$uploadPfx=dirname($curUploadFile);}
                  $allUploads[]=basename($curUploadFile);
						$cf=removeExt($curUploadFile,1,1,1,1); $cf=basename($cf[0].'.'.$cf[1]);
						$uploadData.='<div style="padding:5px 5px 6px 5px;white-space:nowrap;">'.(strlen($fb['q'])>65?substr($fb['q'],0,65).' ...':$fb['q']).'<div style="padding-top:1px;"><!--<span style="color:#8d8d8d;">&#x203a;</span> --><a 
						href="/_libs/file_download.php?fcdwn=1&src='.$curUploadFile.'" class="bodySmallHot" style="font-weight:normal;"><img 
						src="/_images/shared/icon_dwnldLg_norm.png" border="0" alt="download" style="position:relative;top:3px;margin-right:5px;" />'.$cf.'</a></div></div>';
					}
				}
			}
         if(count($allUploads)>1){
            $uploadData='<div style="padding:5px 5px 7px 5px;white-space:nowrap;border-bottom:1px solid #ccc;margin-bottom:3px;"><a 
            href="/_libs/file_download.php?dir='.alphaNumOnly($fbData[$row['formID'].'_']['title'],"\_",1,1,0).'_'.(!empty($row['name'])?$row['name']:$row['id']).'&prefix='.$uploadPfx.'/&srcList='.implode('|',$allUploads).'" class="bodySmallHot" style=""><img 
            src="/_images/shared/icon_dwnldLg_norm.png" border="0" alt="download" style="position:relative;top:3px;margin-right:5px;" />DOWNLOAD ALL</a></div>'.$uploadData;
         }
			$returnData.=cellDisplay(array('data'=>$uploadData,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));
		}
		
      if($fPmts){ //['hideTableTxnIDs']
			$txnID=!$row["txnID"]?"":'<span style="font-size:9px;color:#585858;">'.$row["txnID"].'</span>';
			$pmtData="";
			if($row['pmtForm']&&floatval($row['pmtTotal'])>0){
            $pmtTitle=accessData('pmtKeys',$row['pmtMethod']);
				$pmtData='<strong>$'.$row['pmtTotal'].'</strong>'.
				'<div style="margin-top:4px;padding-top:4px;border-top:1px solid #ccc;">'.($row['pmtMethod']=='offline'&&$pData['offlinePmtTitle']?$pData['offlinePmtTitle']:($pmtTitle?$pmtTitle:$row['pmtMethod'])).'</div>'.

            ($row['pmtInstallCt']??0>1&&!empty($row['pmtInstallAmt'])?'<div style="margin-top:4px;padding-top:4px;border-top:1px solid #ccc;color:#a13008;">'.
            ($row['pmtInstallCt']==999?'':$row['pmtInstallCt'].' payments of<br />').'$'.$row['pmtInstallAmt'].'/'.$row['pmtInstallInt'].
            '<br />starting '.date("n/j/y",(!empty($row['pmtInstallStart'])&&$row['pmtInstallStart']>$row['subDate']??0?$row['pmtInstallStart']:$row['subDate'])).'</div>':'').

				#'<br />'.(!$row['pmtStatus']||$row['pmtMethod']=='offline'?'(offline)':accessData('pmtStatus',$row['pmtStatus'])).
				($txnID&&!$hideTableTxnIDs&&!$fRecOrders?'<div style="padding-top:4px;">'.$txnID.'</div>':'');
			}
			$returnData.=cellDisplay(array('data'=>$pmtData,'nobr'=>0,'showNone'=>0,'useGray'=>1,'class'=>'bodySmallDarkGreen','style'=>''));
			
			if($fRecOrders){
				$ordData=$row['orderID'];
				if($txnID&&!$hideTableTxnIDs){
					$ordData.=($ordData?'<div style="margin-top:2px;padding-top:2px;border-top:1px solid #ccc;">':'').$txnID.($ordData?'</div>':"");
				}
			   $returnData.=cellDisplay(array('data'=>/*$txnPending?'Transaction<br />Incomplete':*/$ordData,'nobr'=>0,'showNone'=>0,'useGray'=>1,'class'=>$txnPending?'bodySmallRed':''/*'bodySmallDarkGreen'*/));
			}elseif(accessData('formBuilderAllowRefunds')){ //if not creating order records for form payments, offer refund processing here
            $refunded=number_format(floatval($row['pmtRefund']??0),2,'.','');
            $pmtRemain=number_format((floatval($row['pmtTotal']??0)-floatval($row['pmtRefund']??0)),2,'.','');
            $refundStatus=$row['pmtStatus']=='refunded'?'<div style="color:#aa0000;"><span style="font-weight:bold;">'.(!empty($refunded)?'$'.$refunded.'</span><br />':'').
            'Refunded'.($row['processDate']?'<br />'.date("n/j/y",$row['processDate']):'').'</div>':'';
            
            if($row['txnID'] && (($row["pmtStatus"]=='sale' && floatval($row["pmtTotal"])>0)||($row['pmtStatus']=='refunded' && floatval($pmtRemain)>0 && in_array($row['pmtMethod'],accessData('paymentOptsPartialRefund')??array())))){
               $refundStatus.='<div style="padding-top:6px;"><a class="cssBtn" href="javascript:void(0);" onclick="inlineTxnAction('.$row['id'].',\'refund\',\''.
               $pmtRemain.'\','.(floatval($refunded)>0?1:0).','.(in_array($row['pmtMethod'],accessData('paymentOptsRefund'))?1:0).');" 
               id="refundTxnBtn'.$row['id'].'" style="display:block;width:45px;">Refund'.($row['pmtStatus']=='refunded' && floatval($pmtRemain)>0?'<br />More':'').'</a></div>';
            }
            $returnData.=cellDisplay(array('data'=>$refundStatus,'class'=>'','showNone'=>0,'style'=>$row['pmtStatus']=='refunded'?'background:#f2dbdb;':''));
         }
		}

      $pwdTxt=$row['pswd'].(accessData('formBuilderCaptureUserIP')&&!empty($row['userIP'])?'<div class="divDivider bodySmallDarkOrange">'.$row['userIP'].'</div>':'');
		$returnData.=cellDisplay(array('data'=>$pwdTxt,'nobr'=>1,'showNone'=>1,'useGray'=>1,'class'=>'bodySmallBlue'));
      if(accessData('formBuilderCaptureUserAgent')){
         $returnData.=cellDisplay(array('data'=>$row['userAgent'],'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));
      }
		#$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
      if(accessData('formBuilderAdminSubMsgLink')){
         if($txnPending){
            $subMsgHTML='<span class="bodySmallLiteGray">n/a</span>';
         }else{
            $subMsgHTML='<a href="/forms/'.$row['formID'].'?frPwd='.$row['pswd'].'&fPrc=emconfmsg" target="_blank" class="bodySmallHot" style="text-decoration:none;font-weight:normal;">View</a>
            <div style="margin-top:3px;padding-top:3px;border-top:1px solid #ccc;"><a href="javascript:void(0);" onclick="fbResendConfEmail(\''.$row['formID'].'\',\''.$row['pswd'].'\',\''.$row['id'].'\');" class="bodySmallHot" 
            style="text-decoration:none;font-weight:normal;" id="resendEm_'.$row['id'].'">Resend</a></div>';
         }
         $returnData.=cellDisplay(array('data'=>$subMsgHTML,'nobr'=>1));
      }
	break;

	case 'TRclass':
		return $fPmts&&$row['txnHide']&&(!$row['pmtStatus']||$row['pmtStatus']=='pending')?'barRedColor':'';
	break;
	
	case 'noDelete':
		return 0;
	break;
	
	case 'noEdit':
		return 1;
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