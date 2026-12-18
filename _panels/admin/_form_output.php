<?php
//CREATE FORM SUBMISSIONS DATA SPREADSHEET
//create xls output of all available form submission data.  first, count the array entries for each of the data collections, and use the highest count to determine the number of columns to show
//NOTE we do this to compensate for the possibility that the form has been changed over the course of the submissions.  use the array titles as the column headers.  With each new row, compare the headers.
//if they have changed, make a new headline row above the current row to start headlines for the new row.	

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

## GET CURRENT FORM ID - EXIT IF NOT FOUND ##
$pgTitleL2="";
$fID=intval($_REQUEST['fID']??0);
if(!$fID){print 'no form ID provided.'; exit;}
$sID=intval($_REQUEST['sID']??0); //filter for a particular form submission ID if provided
$dft=intval($_REQUEST['dft']??0); //include draft submissions 
$fnm=strip_tags($_REQUEST['fnm']); //possible custom filename
$fusr=intval($_REQUEST['fusr']??0); //include form username and email in output xls or csv
$fSortLastName=($_REQUEST['srt']??'')=='lastname'?1:0; //5-16-23 BFC - allow auto sorting by last name 
$fSort=$fSortLastName?'lastName ASC':strip_tags($_REQUEST['srt']); //5-16-23 BFC possible sort data
$flt="";
if($fltTmp=strip_tags($_REQUEST['flt'])){//include any custom filters - base64 encoded and setup with pipes and tildes to avoid any possible misuse
	$fltTmp=base64_decode($fltTmp);
	$fltTmp=explode('~',$fltTmp); #errorLogArray($fltTmp);
	foreach($fltTmp as $f){
		$f=explode('|',$f);
		if(count($f)>1){
			$flt.=' AND `'.escapeString($f[0]).'`'.($f[2]?$f[2].' ':'=').($f[2]=='IN'?'':"'").escapeString($f[1]).($f[2]=='IN'?'':"'");
         $pgTitleL2.=($pgTitleL2?'<br />':'').($f[3]??$f[0]).($f[2]?($f[2]=='IN'?' ':'').$f[2]:':').' <span>'.$f[1].'</span>';
		}
	}
}
if($fdts=$_REQUEST['fdts']){ //specific submission date range - format: 2 digit day, 2 digit month, 4 digit year > fdts=10-12-2018|31-12-2018
	$fdts=explode('|',$fdts);
	if($fdts[0] && (strpos($fdts[0],'-')!==false||strpos($fdts[0],'/')!==false)){$fdts[0]=strtotime($fdts[0]);}
	if($fdts[1] && (strpos($fdts[1],'-')!==false||strpos($fdts[1],'/')!==false)){$fdts[1]=strtotime($fdts[1])+86399;}
	$flt.=($fdts[0]?" AND `tStamp`>='".escapeString($fdts[0])."'":"").($fdts[1]?" AND `tStamp`<='".escapeString($fdts[1])."'":"");
}
$fatp=$_REQUEST['fatp']=='val'?'val':'txt'; //added for surveys, whether to show score values OR answer text - 4-10-20

$fsoc=intval($_REQUEST['fsoc']??0); //10-16-23 HBB - organize spreadsheet by separating indvidivual input options into columns

$fldsp=intval($_REQUEST['fldsp']??0); //5-9-25 SMEI - show saved answer selections on quiz forms which failed to submit because the minimum % correct was not met

$sumRow=intval($_REQUEST['smrw']??0); //9-3-26 SMEI - add optional automatic summary row

//5-1-23 create filters subtitle if applicable
if($fdts){$pgTitleL2.=($pgTitleL2?'<br />':'').'Date Range: <span>'.($fdts[0]&&!$fdts[1]?'Beginning ':(!$fdts[0]&&$fdts[1]?'Ending ':'')).prepDateRangeString($fdts[0],$fdts[1],0,0,0,0,0,0,($fExt=='html'||$fExt=='pg'?0:1)).'</span>';} 
if($dft){$pgTitleL2.=($pgTitleL2?'<br />':'').'Include Drafts: <span>Yes</span>';}
if($sID){$pgTitleL2.=($pgTitleL2?'<br />':'').'Submission ID: <span>'.$sID.'</span>';}

#error_log('flt: '.$flt);

$phpVers=getPhpVersion(); //used to route for php8+ excel writer

## CUSTOM PROCESSING SETUP ## 
//5-4-22 if a custom processing is available for this form, or all form builder forms, include that script here - check $customProcess value below to trigger functions in custom script
$customProcess=0;
$customFiles=array($_SERVER['DOCUMENT_ROOT']."/content/forms/_fb_custom_".$fID.".php",$_SERVER['DOCUMENT_ROOT']."/content/forms/_fb_custom.php");
foreach($customFiles as $customFile){
	if(file_exists($customFile)){
		require_once($customFile); if(function_exists('fb_custom_process')){$customProcess=1;}
		break;
	}
}

## RESET SHARED SETUP VARIABLES ##
$body=""; $cols4MaxWidth=array(); $xlsOut=""; $totalCols=0; $rowCt=0; // $updateHeaders=0; 
$tableHeaders=array(); 
$surveyGroupHeaders=array(); //survey group headers
$svGroups=array(); //survey groups
$reportData=array(); //save all retrieved form data in this array for use below
$optsAsCols=array(); //array to track checkbox answers that should be showin in individual columns
$noOptsAsCols=array(); //array of optsAsCols exceptions
$headerRows=array(); //this should now only have ONE row in it - first row - but keeping this here as an option

## RETRIEVE FORM SETUP DATA ##
$altDbOpen=accessData('altTableDbCheck','connect','_form_setup');
$fRow=processDB('queryAssoc',"SELECT * FROM `_form_setup` WHERE `id`='".$fID."'");
if($altDbOpen){connectDB();$altDbOpen=0;}
if($fRow['hideFormUser']&&$fusr!=2){$fusr=0;} //3-22-19 - force hide the form user data if requested, regardless of variables (unless fusr==2) - setup for MAS course evaluations
if($fRow['showFormUser']){$fusr=1;} //5-9-22 - force show the form user data if requested - setup for MAS	
$pgTitle=$pgTitle?$pgTitle:$fRow['title']; //5-1-23 move title to its own variable
$fExt=$fExt?$fExt:($_REQUEST['fExt']?$_REQUEST['fExt']:'xls'); 
$hasOptsAsCols=strpos($fRow['formInputs'],'"optsAsCols";i:1;')!==false?1:0;
if(!empty($fldsp) && empty($fRow['quiz'])){$fldsp=0;}//fail display is only applicable to quiz forms

//5-1-23 - setup spreadsheet export filters subtitle if needed
if($fExt=='csv' && $pgTitleL2 && !$noExportTitle){ //only show a CSV title if filters were applied, since this DOES NOT span columns nicely
   $GLOBALS['expTitle']=$pgTitle.(!$pgTitleL2?'':":\n".strip_tags(str_replace('<br />',"\n",$pgTitleL2))); #error_log($GLOBALS['expTitle']);
}elseif($fExt=='xls' && $pgTitleL2 && !$noExportTitle){
   $GLOBALS['expTitle']=$pgTitle.(!$pgTitleL2?'':" || ".strip_tags(str_replace('<br />'," || ",$pgTitleL2))); #error_log($GLOBALS['expTitle']);
}

## SETUP FILENAME & XLS OBJECT IF REQUIRED ##
//set filename WITHOUT extension
$xlsName=$fnm?alphaNumOnly(str_replace('-',' ',str_replace('_',' ',$fnm)),0,1,1):date("n-j-y")."_".alphaNumOnly($pgTitle,0,1,1);

use PhpOffice\PhpSpreadsheet\Spreadsheet; //used for php8+ excel output - use statements must appear in the outermost scope and shouldnt hurt if not used
use PhpOffice\PhpSpreadsheet\Writer\Xlsx; //used for php8+ excel output - use statements must appear in the outermost scope and shouldnt hurt if not used

//route according to file extention
if($fExt=='html'||$fExt=='pg'){$xlsOut='HTML';}
if($fExt=='xls'){
	if($forceHTML){$xlsOut='HTML';} //use HTML output if specifically specified
   else{$xlsOut='PHP';
      if($phpVers>=8){ //use php 8+ excel writer
         require_once(accessData('composer')."vendor/autoload.php"); $objExcel = new Spreadsheet();
      }else{
         require_once(accessData('phpexcel').'PHPExcel.php'); $objExcel = new PHPExcel();
      }
      $objExcel->getProperties()
         ->setCreator($_SERVER['HTTP_HOST'])
         ->setLastModifiedBy($_SERVER['HTTP_HOST'])
         ->setTitle($xlsName)
         ->setSubject($xlsName)
         ->setDescription($xlsName)
         ->setKeywords("")
         ->setCategory("");
		$objExcel->setActiveSheetIndex(0);
		$objSheet = $objExcel->getActiveSheet();
	}
}

## RETRIEVE SUBMISSION DATA ##
//use an alternate submission database TABLE for this form if requested - setup for NFI timesheets and expeneses
$fSubmitDB=!empty($fRow['altDB'])&&accessData('formBuilderAltDbOpt')?$fRow['altDB']:'_form_data';
if($customProcess){fb_custom_process('formOutputQuerySetup');} //custom script could update $flt value to change query
$altDbOpen=accessData('altTableDbCheck','connect',$fSubmitDB);
//first get the highest number of columns that need to display
$row=processDB('queryAssoc',"SELECT `inputCt` FROM `".$fSubmitDB."` WHERE `formID`='".$fID."' ORDER BY `inputCt` DESC LIMIT 1");
//now select all of the form data - 7-29-23 BFC - control record output if needed for incomplete online payments
$fQ="SELECT * ".($fSortLastName?", SUBSTRING_INDEX(name,' ',-1) AS lastName":"")." FROM `".$fSubmitDB."` WHERE `formID`='".$fID."'".($sID?" AND `id`='".$sID."'":"").(!$sID&&!$dft?" AND `draft`!='1'":"").
(accessData('formBuilderPayments')&&(!accessData('formBuilderShowIncompletePmts')||!accessData('formBuilderShowIncompletePmtsXLS'))?" AND `txnHide`!='1'":'').($flt?$flt:'')." ORDER BY ".($fSort?$fSort:"`id` DESC"); #error_log($fQ);
$res=processDB('query',$fQ);
if($altDbOpen){connectDB();$altDbOpen=0;}
//decode master password for use below if available
$maPswd=@$_SESSION['maPswd']?decryptData(accessData('encstr'),$_SESSION['maPswd']):'';

## SETUP TABLE HEADER DATA ##
if($customProcess){fb_custom_process('formOutputPreHeaderSetup');}
$tableHeaders['_id'][]='Rec ID';$totalCols++;
$tableHeaders['_tStamp'][]='Submit Date';$totalCols++; //NOTE the titles here are MATCHED below, so update both places if needed
if(!empty($fldsp)){$tableHeaders['_passfail'][]='Pass/Fail';$totalCols++;}
if($customProcess){fb_custom_process('formOutputPreInputsHeaderSetup');} //2-19-23 TLC HR
//add form user table headers if requested 
if($fusr){$tableHeaders['_name'][]='User Name';$tableHeaders['_eAdd'][]='User Email';$totalCols+=2;} //NOTE the titles here are MATCHED below, so update both places if needed
//create initial set of table headers based on current form setup data

$fRow['separateOptCols']=$fsoc?1:0;
#$fRow['separateOptCols']=1; //10-13-23 HBB - if any replication data exists, it will be grouped under each option column - will NOT have multiple sets of option columns for each rep group
$pmtQtyInputs=array();
$fInputs=unserialize($fRow['formInputs'],['allowed_classes'=>false]); 
$fbInputsByID=array(); foreach($fInputs as $k => $v){$fbInputsByID['_'.$v['rID']]=$v;}
$quizTotals=array();
$sumTotals=array();
$sumOptItems=0;

foreach($fInputs as $fInput){
	if(strpos($fInput['type'],'Paragraph')!==false || strpos($fInput['type'],'Heading')!==false){continue;}//skip any display only form builder lines
	//setup here if multiple checkbox options should be shown in their own columns - 10/13/23, separate any multi-opt input into columns if requested (form specific)
   if($fRow['separateOptCols'] && $fInput['optsAsCols'] && $fInput['pmtQtyInput']){$pmtQtyInputs['_'.$fInput['pmtQtyInput']]=$fInput['rID'];continue;} //quantity values are shown UNDER individual option columns when using separateOptCols
   $multiOptItem=strpos($fInput['type'],'Checkboxes')!==false || strpos($fInput['type'],'List')!==false || strpos($fInput['type'],'Radio')!==false?1:0;
   $sumOptItem=$multiOptItem||strpos($fInput['type'],'Checkbox')!==false?1:0; //9-5-26 SMEI - added for summary row display option
   $itmOptsAsCols=(strpos($fInput['type'],'Checkboxes')!==false && accessData('formBuilderSeparateCheckboxCols')) || ($multiOptItem && $fRow['separateOptCols'])?1:0;
   if($itmOptsAsCols && !$fInput['optsAsCols']){$noOptsAsCols[]=$fInput['rID'];}
   if($itmOptsAsCols && $fInput['optsAsCols']){
		$multiOptCt=intval(substr($fInput['type'],0,2)); $optsAsCols['_'.$fInput['rID']]=array();
		for($crOpt=1;$crOpt<=$multiOptCt;$crOpt++){
         $dspOpt=trim((accessData('formBuilderCheckboxColsWithQuestion')||$fRow['optColsShowQuestion']?$fInput['question'].($xlsOut=='HTML'?"<br />":"\r\n"):"").$fInput['opt_'.$crOpt]);
         $optsAsCols['_'.$fInput['rID']][]=$dspOpt;
			$tableHeaders['_'.$fInput['rID']][]=$dspOpt;
			$totalCols++;
		}
	}else{
		$tableHeaders['_'.$fInput['rID']][]=trim($fInput['question']);
		$totalCols++;
	}
   //9-23-24 - track quiz submissions to percent correct row -- 9-3-26 add summary row option as well
   if($sumOptItem){$sumOptItems=1;}
   if(($fRow['quiz']||!empty($sumRow)) && $sumOptItem){
      $type=explode(' ',$fInput['type']);
      #if($type[1]=='List'||strpos($type[1],'Checkbox')===0||$type[1]=='Radio'){ #error_log($fInput['type']); #this is determined above
         $quizTotals['_'.$fInput['rID']]=array('rID'=>$fInput['rID'],'entries'=>0,'correct'=>0,'ans'=>array(),'txt'=>array(),'tp'=>'quizTotals');
         $sumTotals['_'.$fInput['rID']]=array('rID'=>$fInput['rID'],'entries'=>0,'txt'=>array(),'tp'=>'sumTotals');
         for($i=1;$i<=intval($type[0]);$i++){
            if($iptVal=$fInput['opt_'.$i.'ans']){
               $quizTotals['_'.$fInput['rID']]['ans'][]=$i;
               $quizTotals['_'.$fInput['rID']]['txt'][]=$fInput['opt_'.$i]; 
               $sumTotals['_'.$fInput['rID']]['txt'][$fInput['opt_'.$i]]=0;
            }
         }
      #}
   }
} 
#errorLogArray($pmtQtyInputs);
#errorLogArray($quizTotals); 
if($customProcess){fb_custom_process('formOutputPreSubCheckHeaderSetup');} //2-19-23 TLC HR - chance to customize table headers before checking submission rows for additional headers
//next check every submission for entries that are not in the current form setup and add them to the spreadsheet header
while($row=processDB('assoc',$res)){
   $failRows=array();
	//update the $xlsName value if $sID was provided, meaning this is a single submission record 
	if($sID){$xlsName.='-'.($row['name']?str_replace(' ','_',$row['name']):$row['id']);}
	//unserialize this form submission's data - decrypt if needed
	if(accessData('formBuilderEncryptAll') && $row['data']!='' && substr($row['data'],0,2)!='a:'){$row['data']=decryptData(accessData('encstr'),$row['data']);}
	$row['data']=unserialize($row['data'],['allowed_classes'=>false]); $reportData['_'.$row['id']]=$row;
	foreach($row['data'] as $qk => $qa){ #error_log($qa['rID']); error_log(in_array($qa['rID'],$pmtQtyInputs));
      //10-13-23 - IF separateOptCols exists, then DO NOT display separate columns for replication groups here
      $origID=explode('_r',$qa['rID']); //used to check for match against payment quantity inputs
		$multiOptItem=strpos($qa['tp'],'Checkboxes')!==false || strpos($qa['tp'],'List')!==false || strpos($qa['tp'],'Radio')!==false?1:0;
		if($fRow['separateOptCols'] && !in_array($origID[0],$noOptsAsCols) && (in_array($origID[0],$pmtQtyInputs) || ($multiOptItem && strpos($qa['rID'],'_r')!==false))){continue;} //quantity values & rep data are shown UNDER individual option columns when using separateOptCols
      if(!array_key_exists('_'.$qa['rID'],$tableHeaders)){$tableHeaders['_'.$qa['rID']]=array();}
      //if multiple checkbox options and they are to be shown in individual columns, setup here, adding new columns if needed for checkbox options that have changed over time
		if((strpos($qa['tp'],'Checkboxes')!==false && accessData('formBuilderSeparateCheckboxCols')) || ($multiOptItem && $fRow['separateOptCols'] && strpos($qa['rID'],'_r')===false && !in_array($origID[0],$noOptsAsCols))){
			foreach($qa['a'] as $ckQ){ #errorLogArray($tableHeaders['_'.$qa['rID']]);
            if($ckQ=='--'){continue;}
            if(accessData('formBuilderCheckboxColsWithQuestion')||$fRow['optColsShowQuestion']){$ckQ=$qa['q'].($xlsOut=='HTML'?"<br />":"\r\n").$ckQ;}
				if(!in_array(trim($ckQ),$tableHeaders['_'.$qa['rID']])&&!in_array(trim(convertFromHTML($ckQ)),$tableHeaders['_'.$qa['rID']])){ #error_log('not in array: _'.$qa['rID'].' - '.$ckQ.' - '.$row['id']);
					$tableHeaders['_'.$qa['rID']][]=trim($ckQ);
					$totalCols++;
				}
			}
		//if not multiple checkbox options meant for their own columns, check for current question string in table headers and add if not there (would be a question that has changed or been removed since form first use)
		}elseif(!in_array(trim($qa['q']),$tableHeaders['_'.$qa['rID']])){ #error_log($qa['rID'].' add '.$qa['q']);
			#$rIDkey='_'.$qa['rID'];
			#if(strpos($rIDkey,'_r')!==false){
			#	$rIDkeys=explode('_',$rIDkey);$rIDkey=$rIDkeys[0];
			#}
			$tableHeaders['_'.$qa['rID']][]=trim($qa['q']);
			$totalCols++;
		}
      //5-14-25 SMEI - setup failed submission row data if requested
      if(!empty($fldsp) && !empty($qa['atk'])){
         $atk=explode('|',$qa['atk']); $atkCt=0;
         foreach($atk as $aps){$atkCt++;
            $akey='_'.$row['id'].'_'.$atkCt;
            if(empty($reportData[$akey])){$reportData[$akey]=$row;}
            $reportData[$akey]['atkRow']=1;
            $reportData[$akey]['data'][$qk]['a']=array($fInputs[$qk]['opt_'.$aps]);#
            $reportData[$akey]['data'][$qk]['apos']=array($aps);
         }
      }

	}
}
processDB('freeRes',$res); #print '<pre>';print_r($tableHeaders);print '</pre>'; exit;

#errorLogArray($tableHeaders);

//10-13-23 SETUP REPLICATED GROUPS TO APPEAR RIGHT AFTER THE ORIGINAL GROUP, IN THE CORRECT ORDER OF INPUTS AFTER LAST ITEM OF ORIGINAL GROUP
//NOTE - if $fRow['separateOptCols'] is being used, this will have no effect on the reorganization of those headers, already reworked above
$tableHeadersDv=$tableHeaders; $tableHeaders=array();
foreach($tableHeadersDv as $k => $v){#error_log($k);errorLogArray($v);
	if(strpos($k,'_r')===false){#error_log('adding: '.$k);
		$tableHeaders[$k]=$v; 
		foreach($tableHeadersDv as $k2 => $v2){
			if(strpos($k2,'_r')!==false && strpos($k2,$k)===0){
            $repKey=explode('_',$k2,3); $repKey=$repKey[2]; $repKeyCt=0; $repKeyPos=0; #error_log($repKey);
		      foreach($tableHeadersDv as $k3 => $v3){
               if(strpos($k3,'_r')!==false && strpos($k3,$repKey)!==false){$repKeyCt+=1;
                  if(strpos($k3.'_',$k.'_')===0){$repKeyPos=$repKeyCt;}
               }
            } #error_log('repKeyPos: '.$repKeyPos.', repKeyCt: '.$repKeyCt);
            if($repKeyPos==$repKeyCt){ #error_log('add rep '.$repKey.' after '.$k);
               foreach($tableHeadersDv as $k4 => $v4){
                  if(strpos($k4,'_r')!==false && strpos($k4,$repKey)!==false){$tableHeaders[$k4]=$v4;}
               }
            }
			}
		}
	}
}

//4-12-20 - if this is a survey and there are results groups to display, included in the spreadsheet for MAS surveys
if($fRow['survey'] && $fRow['surveyGroups']){
	$svGroups=unserialize($fRow['surveyGroups'],['allowed_classes'=>false]); 
	foreach($svGroups as $gp){
		$surveyGroupHeaders['_sv_'.$gp['rID']][]=$gp['title'];
		$totalCols++;
	}
	//append the survey groups to the table headers array
	$tableHeaders=array_merge($tableHeaders,$surveyGroupHeaders);
}

//11-23-20 - if this is a payment form, show payment columns
if($fRow['payments']){
   $totalCols+=4; //increment the column position
	$pmtHeaders=array('_pmtTotal'=>array('Total'));
   if(!empty($fRow['pmtInstallments'])){$pmtHeaders['_pmtInstallments']=array('Installments');}
   $pmtHeaders=array_merge($pmtHeaders,array('_pmtMethod'=>array('Pmt Method'),'_pmtStatus'=>array('Pmt Status'),'_txnID'=>array('Txn ID')));
   if($fRow['pmtFeeAmount'] && $fRow['pmtFeeAction']!='none'){
      $pmtHeaders=array_merge(array('_pmtSubtotal'=>array('Subtotal'),'_pmtFeePaid'=>array('Fee Paid')),$pmtHeaders); $totalCols+=2;
   }
	$tableHeaders=array_merge($tableHeaders,$pmtHeaders); 
}

if($customProcess){fb_custom_process('formOutputPostHeaderSetup');}//5-20-22 - BFC - this may be used by _fb_custom script to alter column header titles or add additional columns 

 //9-23-24 - track quiz submissions to percent correct row - adding quizTotals to reportData here to place these values in the BOTTOM ROW during output - percent correct values will be updated during row output below
 if($fRow['quiz']){$reportData['quizTotals']=array('id'=>'quizTotals','data'=>$quizTotals);}
 elseif($sumRow){$reportData['sumTotals']=array('id'=>'sumTotals','data'=>$sumTotals);}

## OUTPUT TABLE HEADER ## 
//open the table if outputing HTML
if($xlsOut=='HTML'){$body.='<table border="1" cellspacing="0" cellpadding="2"><tr bgcolor="#e1e7ef">';}
//set the current column position and increment the row position
$colCt=$xlsOut=='PHP'?'A':0; $rowCt++; $headerRows[]=$rowCt; 

//5-1-23 BFC - add export title row if requested
if($GLOBALS['expTitle']){ $rowCt++; $headerRows[]=$rowCt;
   if($fExt=='csv'){$body.='"'.strtoupper(str_replace('"','""',$GLOBALS['expTitle'])).'"'."\r\n";} //add an extra quote next to all double quotes in CSV output content - this escapes the quote (apparently)
   else{
      if($xlsOut=='PHP'){$objSheet->setCellValue($colCt.'1',$GLOBALS['expTitle']);}
      elseif($xlsOut=='HTML'){$body.='<td align="center"><font face="Arial, Helvetica, sans-serif"><strong>'.$GLOBALS['expTitle'].'</strong></font></td></tr><tr bgcolor="#e1e7ef">';}
   }
}

//open a header row
if($xlsOut=='HTML'){$body.='<tr bgcolor="#e1e7ef">'.'<td>&nbsp;</td>';}
//add header cells
foreach($tableHeaders as $colKey => $colNames){
	foreach($colNames as $colName){#error_log($colName);
		//prep column title
		$content=ucwords(str_replace("_"," ",$colName)); //replace underscores in titles with spaces
		$content=$xlsOut=='HTML'?str_replace("\n","<br />",$content):convertFromHTML(str_replace("<br />","\n",$content),'UTF-8',1,1); //ONLY preserve HTML in the content IF this is an HTML based XLS output
		if(strpos($colKey,'_r')!==false){ //5-23-22 if this is a replicated group, add the replication increment to the title
			$ck=explode('_',$colKey);#errorLogArray($ck);error_log($colKey);
			#$content.=" ".(intval(substr($ck[2],1))+1);
			$content.=" ".(intval($ck[3])+1);
		}
		//process according to output type
		if($fExt=='csv'){$body.='"'.strtoupper(str_replace('"','""',$content)).'",';} //add an extra quote next to all double quotes in CSV output content - this escapes the quote (apparently)
		else{
			if($xlsOut=='PHP'){$objSheet->setCellValue($colCt.$rowCt,$content);}
			elseif($xlsOut=='HTML'){$body.='<td><strong>'.$content.'</strong></td>';}
		}
		$colCt++; //increment the column position
	}
}
//close the header row for csv or HTML output types
$body.=$fExt=='csv'?"\r\n":($xlsOut=='HTML'?'</tr>':'');

## GENERATE TABLE ROWS ##
$tblRowCt=0;
foreach($reportData as $repK => $row){$tblRowCt++;#error_log($repK);
	# DATA SETUP # 
   if($repK=='quizTotals'){ //CANNOT USE $row HERE - it will NOT include updated total values - must retrieve directly from array again
      $data=array_merge(array('tStamp'=>array('tp'=>'Medium Line','a'=>array(($xlsOut=='HTML'?'<strong>':'').'Percent Correct'.($xlsOut=='HTML'?'</strong>':'')),'rID'=>'tStamp','q'=>'Submitted On')),$reportData[$repK]['data']); //include title as "q" since we MATCH on the "q" value
      if(!empty($fldsp)){
         $data=array_merge(array('passfail'=>array('tp'=>'Short Line','a'=>array(($xlsOut=='HTML'?'<strong>':'')."Pass:".($xlsOut=='HTML'?'&nbsp;':' ').$passCt.($xlsOut=='HTML'?"<br />":" / ")."Fail:".($xlsOut=='HTML'?'&nbsp;':' ').($tblRowCt-$passCt).($xlsOut=='HTML'?'</strong>':'')),'rID'=>'passfail','q'=>'Pass/Fail')),$data); 
      }
   }elseif($repK=='sumTotals' && empty($fRow['quiz']) && !empty($sumOptItems)){
      $data=array_merge(array('tStamp'=>array('tp'=>'Medium Line','a'=>array(($xlsOut=='HTML'?'<strong>':'').'Selected Answers'.($xlsOut=='HTML'?'</strong>':'')),'rID'=>'tStamp','q'=>'Submitted On')),$reportData[$repK]['data']); //include title as "q" since we MATCH on the "q" value
   }else{
      $data=$row['data'];
      //retrieve data, add user name and email if requested and add submission time
      if($fusr){$data=array_merge(array('name'=>array('tp'=>'Medium Line','a'=>array($row['name']),'rID'=>'name','q'=>'User Name'),'email'=>array('tp'=>'Email Address','a'=>array($row['eAdd']),'rID'=>'eAdd','q'=>'User Email')),$data);} //include title as "q" since we MATCH on the "q" value
      $data=array_merge(array('id'=>array('tp'=>'Short Line','a'=>array($row['id']),'rID'=>'id','q'=>'Rec ID')),array('tStamp'=>array('tp'=>'Medium Line','a'=>array(date("n/j/y g:ia",$row['tStamp'])),'rID'=>'tStamp','q'=>'Submitted On')),$data); //include title as "q" since we MATCH on the "q" value
      
      if(!empty($fldsp)){
         $data=array_merge(array('passfail'=>array('tp'=>'Short Line','a'=>array(!empty($row['atkRow'])?'Fail':'Pass'),'rID'=>'passfail','q'=>'Pass/Fail')),$data); //include title as "q" since we MATCH on the "q" value
      }

      //if survey result groups are included, calculate and add those values here ## SIMILAR CODE IN forms.php FOR SINGLE SUBMISSION RESULTS DISPLAY
      if($svGroups){
         //create array of all scored data in this submission 
         $scoreData=array();
         foreach($data as $sd){
            if(isset($sd['av'])){ //if av (answer value) exists, this is a scored item
               $scoreData[$sd['rID'].'_']=array('sg'=>$sd['sg'],'at'=>$sd['a'][0],'av'=>$sd['av'],'ts'=>$sd['ts']);
            }
         }
         //now create result groups
         foreach($svGroups as $gp){
            //reset variables
            $gpDivs=array(); $userScore=0; $topScore=0;
            //setup group scoring divs for use below
            for($i=1;$i<=intval($gp['divs']);$i++){
               $gpDivs[]=array('min'=>intval($gp['rMin_'.$i]),'max'=>intval($gp['rMax_'.$i]),'ttl'=>$gp['rTtl_'.$i],'msg'=>$gp['rMsg_'.$i]);
            }
            //calculate scores 
            switch($gp['type']){
               case 'sts': //'Survey Total Score'
               case 'gts': //'Group Total Score'
                  foreach($scoreData as $sd){
                     if($gp['type']=='sts' || $sd['sg']==$gp['rID']){
                        $userScore+=$sd['av'];
                        $topScore+=$sd['ts'];
                     }
                  }
               break;
               case 'svc': //'Survey Value Count'
                  $topScore=count($scoreData);
                  $avCk=trim(strval($gp['ctVal'])); //always compare string values
                  foreach($scoreData as $sd){
                     if(strval($sd['av'])===$avCk){$userScore++;}
                  }
               break;
            }
            #error_log($gp['type'].' - top: '.$topScore.' - user: '.$userScore);
            $userScore=ceil(100*($userScore/$topScore));
            $data['sv_'.$gp['rID']]=array('tp'=>'Medium Line','a'=>array($userScore.'%'),'rID'=>'sv_'.$gp['rID'],'q'=>$gp['title']); //include title as "q" since we MATCH on the "q" value
         }
      }
      //11-23-20 - if this is a payment form, embed payment information in data array
      if($fRow['payments']){
         foreach($pmtHeaders as $k => $v){
            $pmtCol=substr($k,1); 
            switch($pmtCol){
               case 'pmtFeePaid':
                  $fee=number_format(floatval($row['pmtTotal'])-floatval($row['pmtSubtotal']),2,'.','');
                  $pmtColVal=($xlsOut=='HTML'?'$':'').(accessData('formBuilderPaymentsRound')&&intval($fee)==floatval($fee)?intval($fee):$fee);
               break;
               case 'pmtSubtotal': 
               case 'pmtTotal': 
                  $pmtColVal=($xlsOut=='HTML'?'$':'').($row['pmtStatus']=='refunded'||empty($row[$pmtCol])?0:(accessData('formBuilderPaymentsRound')&&intval($row[$pmtCol])==floatval($row[$pmtCol])?intval($row[$pmtCol]):$row[$pmtCol])); 
               break;
               case 'pmtMethod': $pmtColVal=!$row[$pmtCol]?'n/a':($row[$pmtCol]=='offline'&&$fRow['offlinePmtTitle']?$fRow['offlinePmtTitle']:(accessData('pmtKeys',$row[$pmtCol])??$row[$pmtCol])); break;
               case 'pmtStatus': $pmtColVal=!$row[$pmtCol]?'n/a':accessData('pmtStatus',$row[$pmtCol]); break;
               case 'pmtInstallments':
                  $installPmts=!empty($row['pmtInstallType']) && !empty($row['pmtInstallAmt']) && !empty($row['pmtInstallCt'])?1:0;
                  $pmtColVal=!$installPmts?'n/a':'Paid in '.($row['pmtInstallCt']!=999?$row['pmtInstallCt'].' ':'').$row['pmtInstallInt'].'ly installment'.(intval($row['pmtInstallCt'])>1?'s':'').' of $'.$row['pmtInstallAmt'].
                  ($row['pmtInstallStart']??0>$row['pmtDate']?' starting '.date("n/j/y",$row['pmtInstallStart']):'');
               break;
               default: $pmtColVal=$row[$pmtCol]; break;
            }
            $data[$pmtCol]=array('tp'=>'Medium Line','a'=>array($pmtColVal),'rID'=>$pmtCol,'q'=>$v[0]);
            #error_log($pmtCol.': '.$pmtColVal.' - '.$v[0]);
         }
      }
   }
   #print '<pre>'; print_r($data); print '</pre>'; exit;
	# ROW OUTPUT #
	//reset the current column position and increment the row position
	$rowCt++; $colCt=$xlsOut=='PHP'?'A':0; $passCt+=empty($row['atkRow'])?1:0; //8/31/26 SMEI - $passCt will be ignored for non quiz answer tracking forms
	//alternate content row colors here for HTML output
	if($xlsOut=='HTML'){$body.='<tr id="tr_'.$row['id'].'" bgcolor="#'.(!empty($row['atkRow'])?'fbe7e9':($rowCt%2==0?'f4f4f4':'ffffff')).'">'.'<td style="color:#888;" valign="top">'.($repK=='quizTotals'||$repK=='sumTotals'?'':$tblRowCt/*($rowCt-1)*/).'</td>';} 
	//now cycle through all available column headers and insert matching submission data when available
	foreach($tableHeaders as $colID => $colNames){ #error_log('colID: '.$colID);
		foreach($colNames as $colName){ #error_log('colName: '.$colName); //every colName value inside a tableHeader rID array needs to be represented as a cell in the spreadsheet
			$cellData="";
			foreach($data as $qa){#error_log($qa['rID']);//error_log($qa['tp']);
            if('_'.$qa['rID']==$colID){ #errorLogArray($qa); //if a column rID match was found, next attempt to 
               $origID=explode('_r',$qa['rID']);
               $multiOptItem=strpos($qa['tp'],'Checkboxes')!==false || strpos($qa['tp'],'List')!==false || strpos($qa['tp'],'Radio')!==false?1:0;
               $itmOptsAsCols=(strpos($qa['tp'],'Checkboxes')!==false && accessData('formBuilderSeparateCheckboxCols')) || ($multiOptItem && $fRow['separateOptCols'])?1:0;
               if($qa['tp']=='quizTotals'){#errorLogArray($qa);
                  $cellData=($xlsOut=='HTML'?'<strong>':'').round(($qa['entries']<=0?0:(floatval($qa['correct']/$qa['entries'])*100))).'%'.($xlsOut=='HTML'?'</strong>':'');
               }elseif($qa['tp']=='sumTotals'){//error_log('show sumTotals row');#errorLogArray($qa);
                  $tmp=[];#errorLogArray($qa['txt']);
                  foreach($qa['txt'] as $txtK=>$txtV){
                     $perc=round(($qa['entries']<=0?0:(floatval($txtV/$qa['entries'])*100)));
                     $tmp[$perc.' ']=$perc.'% : '.$txtK;
                  }
                  krsort($tmp);
                  $cellData=($xlsOut=='HTML'?'<strong style="white-space:nowrap;">':'').implode(($xlsOut=='HTML'?"<br />":" \r"),$tmp).($xlsOut=='HTML'?'</strong>':''); //9-4-26 SMEI - only using \r here which stops an extra space from appearing in XLS and CSV output text - update all other instances as well?
               }elseif($itmOptsAsCols && !in_array($origID[0],$noOptsAsCols)){
                  //10-13-23 if separating options into columns, aggregate any replication data into the original instance of the item so it will all be displayed in the single original column
                  $colDispInt=0;
                  if($multiOptItem && $fRow['separateOptCols']){
                     foreach($data as $qa2){
                        $origID2=explode('_r',$qa2['rID']);
                        if(/*strpos($qa2['rID'],'_r')!==false && */$origID2[0]==$qa['rID']){ //found original or replication of this multi-input
                           foreach($qa2['a'] as $ckQ2){//checking user selection(s)
                              $ckQ2=trim($ckQ2);//7-23-25 TLC HR added trim() - colNames have been trimmed above
                              if($colName==$ckQ2||$colName==convertFromHTML($ckQ2)){ //user selected current column opt
                                 if(array_key_exists('_'.$origID2[0],$pmtQtyInputs)){ //if this is a payment quantity input, increment with any pmt qty available
                                    foreach($data as $qa3){
                                       $origPmtID=explode('_r',$qa3['rID']);
                                       if($origPmtID[0]==$pmtQtyInputs['_'.$origID2[0]] && $origPmtID[1]==$origID2[1]){
                                          $colDispInt+=intval($qa3['a'][0]); #error_log($row['id'].' - '.$colName.': '.$colDispInt[$colName]);
                                          break;
                                       }
                                    }
                                 }else{
                                    $colDispInt+=1; //if not using payment quantities, simply increment the total times this option was selected for display below
                                 }
                              }
                           }
                        }
                     }
                     if($colDispInt && !in_array($colName,$qa['a'])){$qa['a'][]=$colName;}//if a display value was found, make sure the current cycle will show it, even if it was NOT selected on the original, but only in a replicated item
                  }
                  foreach($qa['a'] as $ckQ){
                     if(accessData('formBuilderCheckboxColsWithQuestion')||$fRow['optColsShowQuestion']){$ckQ=$qa['q'].($xlsOut=='HTML'?"<br />":"\r\n").$ckQ;}
                     $ckQ=trim($ckQ);//7-23-25 TLC HR added trim() - colNames have been trimmed above
                     if($colName==$ckQ||$colName==convertFromHTML($ckQ)){$cellData=$colDispInt?$colDispInt:/*($fRow['separateOptCols']?'1':*/'selected'/*)*/;break;} //checkboxes here MUST match colName since there can be several checkbox titles within a single question
                  }
					}elseif($colName==trim($qa['q'])||count($colNames)==1){//7-23-25 TLC HR added trim(q) 5/20/22 BFC check for a title match, but if there is only one title available and we've already matched rID above, assume answer should be shown regardless
                  $aColor=""; //variable to hold potential answer coloring
                  //9-23-24 - if this is a quiz form, track correct answers to show as last row data
                  if($fRow['quiz'] && array_key_exists('_'.$qa['rID'],$reportData['quizTotals']['data'])){ #strpos($qa['rID'],'r')===false
                     //NOTE - WE ARE COMPARING TEXT NOT ANSWER POSITION - since answers could potentially be rearranged, and ALSO CHECKING ['apos'] values, in case text was updated, but correct position was not
                     ## CORRECT ANSWER POSITION SHOULD NEVER BE CHANGED ONCE A QUIZ FORM GOES LIVE ##  
                     $isCorrect=1;
                     for($i=0;$i<count($qa['a']);$i++){ //error_log($qa['a'][$i]); errorLogArray($quizTotals['_'.$qa['rID']]['txt']);
                        #if(!in_array($qa['a'][$i],$reportData['quizTotals']['data']['_'.$qa['rID']]['txt'])){$isCorrect=0;break;}
                        if(!in_array($qa['a'][$i],$reportData['quizTotals']['data']['_'.$qa['rID']]['txt']) && (empty($qa['apos']) || !in_array($qa['apos'][$i],$reportData['quizTotals']['data']['_'.$qa['rID']]['ans']))){$isCorrect=0;break;}
                     }
                     if($xlsOut=='HTML'){$aColor=$isCorrect?'006600':'990000';} //add right/wrong answer coloring
                     $reportData['quizTotals']['data']['_'.$qa['rID']]['entries']+=1;
                     $reportData['quizTotals']['data']['_'.$qa['rID']]['correct']+=$isCorrect;
                  } 
                  //9-3-26 - track summary data
                  if(!empty($reportData['sumTotals']) && !empty($qa['a']) && array_key_exists('_'.$qa['rID'],$reportData['sumTotals']['data'])){ #errorLogArray($qa);
                     $reportData['sumTotals']['data']['_'.$qa['rID']]['entries']+=1;
                     for($i=0;$i<count($qa['a']);$i++){if(!empty($qa['a'][$i])&&$qa['a'][$i]!='--'){ //error_log($qa['a'][$i]); errorLogArray($quizTotals['_'.$qa['rID']]['txt']);
                        $reportData['sumTotals']['data']['_'.$qa['rID']]['txt'][$qa['tp']=='1 Checkbox'?'Selected':trim($qa['a'][$i])]++;
                     }}
                  } 
						if($qa['tp']=='Finger Signature'){
                     $cellData=$qa['a'][0]&&$qa['a'][0]!='--'?'Signature Provided':'No Signature';
                  }elseif($qa['tp']=='Finger Sketch'){
                     $cellData=$qa['a'][0]&&$qa['a'][0]!='--'?'Drawing Provided':'No Drawing';
                  }elseif(strpos($qa['tp'],'Upload')!==false){
                     $cellData=''; 
                     if($qa['a'][0]&&$qa['a'][0]!='--'){
                        $uFiles=explode(',',$qa['a'][0]);
                        foreach($uFiles as $uf){
                           $cellData.=(!empty($cellData)?"<br />":"").(count($uFiles)>1?'&bull; ':'').basename($uf);
                        }
                     }
                  }elseif(strpos($qa['tp'],'Email')===0||$qa['enc']==1){
							$cellData=decryptData(accessData('encstr'),$qa['a'][0]);
						}elseif(strpos($qa['tp'],'Credit')===0){
							$pmtD=explode('||',$qa['a'][0]); //only the actual payment data is encrypted, so split the string and decrypt that portion
							$cellData=$pmtD[0].($maPswd && accessData('sslPubKeyCheck') && ($_SERVER['HTTPS'] || !accessData('liveServer'))?"<br />".sslDecode($pmtD[1],$maPswd):''); #'-- no pmt access --'; #'-- no access --'; //$maPswd is set above
							#}else{$cellData=decryptData(accessData('encstr'),$qa['a'][0]); //not using this - too insecure}
                  }elseif($qa['tp']=='1 Checkbox'&&$qa['a'][0]=='1'){
                     $cellData='Selected';
                  }elseif($fatp=='val'&&isset($qa['av'])){
							$cellData.=$qa['av']; //if asked to show score values instead of text answers, we currently ASSUME only a single value will be provided (radio buttons and lists ONLY) - 4-10-20
						}elseif(is_array($qa['a'])){
                     for($i=0;$i<count($qa['a']);$i++){
                        $a=$qa['a'][$i];
                        $cellData.=(!empty($cellData)?"<br />":'').(count($qa['a'])>1?'&bull; ':'').($a=='--'?'':($xlsOut=='HTML'&&$fbInputsByID['_'.$origID[0]]['payments']&&strpos($qa['tp'],'Line')!==false?'$':'').$a
                        #.($xlsOut=='HTML'&&$fbInputsByID['_'.$origID[0]]['payments']&&$fbInputsByID['_'.$origID[0]]['pmtShow']&&$qa['pmt'][$i]?' &rsaquo; $'.$qa['pmt'][$i]:'') //11-14-23 HHA - do we want to show the prices here?
                        );
                     }
						}
                  //5-9-25 - add color to answer text if requested above (for quiz answers)
                  if(!empty($aColor)){
                     $cellData='<span style="color:#'.$aColor.';">'.$cellData.'</span>';
                  }
					}
					break; //since an rID match was found, exit the $data foreach loop
				}
			}
         if($customProcess){//2-18-23 - TLC HR - add ability to customize content of current table cell
            if($altData=fb_custom_process('formOutputCellContent',array('colID'=>$colID,'colName'=>$colName,'cellData'=>$cellData,'row'=>$row))){$cellData=$altData;}
         }
			//NOW - prep and insert the cell data
         $content=$xlsOut=='HTML'?str_replace("\n","<br />",$cellData):convertFromHTML($cellData,'UTF-8',1,1); //ONLY preserve HTML in the content IF this is an HTML based XLS output
			//process according to output type
			if($fExt=='csv'){$body.='"'.str_replace('"','""',$content).'",';} //add an extra quote next to all double quotes in CSV output content - this escapes the quote (apparently)
			else{
				if($xlsOut=='PHP'){$objSheet->setCellValue($colCt.$rowCt,$content); 
					$widthCheck=explode("\n",$content); 
					rsort($widthCheck);
					if(strlen($widthCheck[0])>50){$cols4MaxWidth[]=$colCt;}
				}
				elseif($xlsOut=='HTML'){$body.='<td align="left" valign="top">'.$content.'</td>';}
			}
			$colCt++;//increment the column position
		}
	}
	//close the current row for csv or HTML output types
	$body.=$fExt=='csv'?"\r\n":($xlsOut=='HTML'?'</tr>':'');
}
//close the table for HTML output
if($xlsOut=='HTML'){$body.='</table>';}

## CREATE FINAL OUTPUT ##
if($xlsOut=='PHP'){
	//set active sheet index to the first sheet, so Excel opens this as the first sheet
	$objExcel->setActiveSheetIndex(0);
	//cell styles - ADD 1 to TOTALCOLS since we add the submission date manually above
	for($i=1;$i<=$rowCt;$i++){$curCol="A"; for($ii=1;$ii<=$totalCols/*+1*/;$ii++){if($ii>1){$curCol++;} 
		$objSheet->getStyle($curCol.$i)->applyFromArray(array(
         'font'=>array('size'=>$i==1&&$GLOBALS['expTitle']?13:11),
         'alignment'=>array(
            'vertical'=>($phpVers>=8?\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP:PHPExcel_Style_Alignment::VERTICAL_TOP),
            //'horizontal'=>($phpVers>=8?\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT:PHPExcel_Style_Alignment::HORIZONTAL_LEFT),
            'wrap'=>true
         ))
      );
      if($phpVers>=8){
         $objSheet->getStyle($curCol.$i)->applyFromArray(array(
            'borders'=>array(
               'top' => [
                  'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                  'color' =>array('argb'=>'ffbec0c2')
               ],'bottom' => [
                  'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                  'color' =>array('argb'=>'ffbec0c2')
               ],'left' => [
                  'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                  'color' =>array('argb'=>'ffbec0c2')
               ],'right' => [
                  'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                  'color' =>array('argb'=>'ffbec0c2')
              ]
            ))
         );
      }else{
         $objSheet->getStyle($curCol.$i)->applyFromArray(array(
            'outline'=>array(
               'style'=>PHPExcel_Style_Border::BORDER_THIN,
               'color'=>array('argb'=>'ffbec0c2')
               )
            )
         );
      }
	}}
	//column styles - set either a max width or auto width
	if(count($cols4MaxWidth)>0){$cols4MaxWidth=array_unique($cols4MaxWidth);}
	$curCol="A"; for($ii=1;$ii<=$totalCols/*+1*/;$ii++){if($ii>1){$curCol++;} 
		if(in_array($curCol,$cols4MaxWidth)){$objSheet->getColumnDimension($curCol)->setWidth(43);}else{$objSheet->getColumnDimension($curCol)->setAutoSize(true);}
	}
	//row styles
	for($i=1;$i<=$rowCt;$i++){
		$objSheet->getRowDimension($i)->setRowHeight(-1);
		if(in_array($i,$headerRows)){ //header styles
			$objSheet->getStyle("A".$i.":".$curCol.$i)->applyFromArray(array('font' => array('bold' => true)));
			$objSheet->getStyle("A".$i.":".$curCol.$i)->getFill()->setFillType(($phpVers>=8?\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID:PHPExcel_Style_Fill::FILL_SOLID));
			$objSheet->getStyle("A".$i.":".$curCol.$i)->getFill()->getStartColor()->setARGB($i==1&&$GLOBALS['expTitle']?'fff7eee8':'ffe1e7ef');
         if($i==1&&$GLOBALS['expTitle']){$objSheet->mergeCells("A1:".$curCol."1");}
		}elseif($i%2==0){ //even row styles
			$objSheet->getStyle("A".$i.":".$curCol.$i)->getFill()->setFillType(($phpVers>=8?\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID:PHPExcel_Style_Fill::FILL_SOLID));
			$objSheet->getStyle("A".$i.":".$curCol.$i)->getFill()->getStartColor()->setARGB('fff7f7f7');
		}else{ //odd row styles
			## NO ODD ROW ONLY STYLING ##
		}
	}
	//freeze top row(s)
   $objSheet->freezePane("A".($GLOBALS['expTitle']?'3':'2')); 
   if($phpVers>=8){$objWriter = new Xlsx($objExcel);}
   else{$objWriter = PHPExcel_IOFactory::createWriter($objExcel, 'Excel5');}
	//redirect output to web browser (Excel5)
	header('Content-Type: application/vnd.ms-excel');
   header("Content-Disposition: attachment;filename=".$xlsName.'.'.$fExt.($phpVers>=8?'x':''));
	header('Cache-Control: max-age=0');
	//alter some headers if under SSL
	if(isset($_SERVER['HTTPS'])){
		header('Pragma: ');
		header('Cache-Control: ');
	}
   $objWriter->save('php://output'); exit;
}else{
	if($fExt=='html'||$fExt=='pg'){ ?>
		<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
		<html xmlns="http://www.w3.org/1999/xhtml"> <?php
	}else{
		//output the xls headers and table content
		header("Content-type: application/".($fExt=='csv'?"csv":"vnd.ms-excel"));
		header("Expires: 0");
		header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
		header("Content-Disposition: attachment;filename=".$xlsName.'.'.$fExt);
		//alter some headers if under SSL
		if(@isset($_SERVER['HTTPS'])){
			header('Pragma: ');
			header('Cache-Control: ');
		}
	}
	if($fExt=='csv'){print $body;}
	else{
		if($fExt!='html'&&$fExt!='pg'){print '<html>';} ?>
		<head>
		<title><?php print $xlsName; ?></title>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
		<?php if($fExt=='html'||$fExt=='pg'){ //setup for MAS & BFC registrations ?>
         <script type="text/javascript" src="/_js/jquery/jquery-1.8.3.min.js"></script>
         <script type="text/javascript" src="/_js/shared.js"></script>
			<?php if($_SESSION['sitePanels']['_form_setup']['xlsOutputUseSiteJS']){ ?><script type="text/javascript" src="/_js/site.js"></script><?php } ?>
         <style>
            html {
               -moz-osx-font-smoothing: grayscale; /**better font smoothing in firefox**/
               -webkit-font-smoothing: antialiased;
               font-smoothing: antialiased;
               -webkit-text-size-adjust: 100%;
               -ms-text-size-adjust: 100%;
            }
            html,body{margin:0px;background:#fff;height:auto;}
            body{margin:10px;font-family:Arial, Helvetica, sans-serif;font-size:13px;}
            table{border-collapse:collapse;border-spacing:0;}
            table:not(.noBorder) td{padding:7px;border-collapse:collapse;empty-cells:show;border:1px solid #ccc;}
            .tableTitle{margin-bottom:8px;}
            .tableTitle h1{font-size:18px;line-height:1.25em;font-weight:bold;margin:0 0 .4em 0;}
            .tableTitle h3{font-size:15px;line-height:1.25em;font-weight:bold;margin:0 0 .6em 0;}
            .tableTitle a.tableBtn, a.tableBtn, span.tableBtn{position:relative;border:1px solid #ccc;border-radius:3px;display:inline-block;padding:4px 8px;background:#fff;color:#990000;text-decoration:none;transition:all 0.2s ease 0s;}
            a{color:#990000;}
            a:hover{color:#ee0000;}
            a.tableBtn{padding:2px 5px;margin-bottom:8px;margin-right:3px;}
            a.tableBtn:hover{background:#e1e7ef;color:#ee0000;}
            a.tableBtn2{margin-top:3px;}
            a.tableBtnBlock{display:block;text-align:center;}
            .tableTitle a.tableBtnRed, a.tableBtnRed{color:#fff;background:#aa0000;font-weight:bold;}
            .tableTitle a.tableBtnRed:hover, a.tableBtnRed:hover{color:#fff;background:#ee0000;}
            .tableTitle a.tableBtnGreen, a.tableBtnGreen{color:#fff;background:#008800;font-weight:bold;}
            .tableTitle a.tableBtnGreen:hover, a.tableBtnGreen:hover{color:#fff;background:#00aa00;}
            .tableTitle div#pgContent{margin-bottom:1.3em;position:relative;}
            .tableTitle div#pgBtns{position:relative;padding-top:3px;}
            a.tableBtnDead{border:1px solid #aaa!important;background:#ccc!important;color:#fff!important;}
            a.tableBtnDead2{border:1px solid #aaa!important;background:#ddd!important;color:#555!important;}
            a.tableBtnGreen2{color:#2c862a;border-color:#9ecd9f;background:#f1f8f1;}
            a.tableBtnGreen2:hover{color:#007700;border-color:#9ecd9f;background:#e0eee0;}
            a.tableBtnRed2{color:#bb0000;border-color:#eac3c3;background:#f8f1f1;}
            a.tableBtnRed2:hover{color:#770000;border-color:#eac3c3;background:#eedbdb;}
            h1 > div.h1L2{padding-top:4px;}
            h1 > div.h1L2 span{font-weight:normal;}
            h1 > div.h1L2 > div{padding-top:4px;font-size:.85em;display:inline-block;border-top:1px solid #ccc;color:#173148;}
            div.correctAnswerPerc{font-size:14px;line-height:1em;margin-bottom:12px;display:inline-block;padding:4px 8px 5px 8px;border-radius:3px;color:#006600;border:1px solid #90c974;background:#edfced;}
            @media print{.noPrint{display:none !important;}}
         </style>
         <?php } ?>
		</head>
		<body>
		<div class="tableTitle">
         <?php print '<h1>'.$pgTitle.($pgTitleL2?'<div class="h1L2"><div>'.$pgTitleL2.'</div></div>':'').'</h1>'; ?>
         <?php if($pgSubTitle||$fnm){print '<h3>'.($pgSubTitle?$pgSubTitle:$fnm).'</h3>';} ?>
         <?php if(!empty($fRow["quiz"]) && !empty($fRow['qCorrectReq'])){print '<div class="correctAnswerPerc">'.$fRow['qCorrectReq'].'% correct answers required</div>';} ?>
         <?php if($pgContent){print '<div id="pgContent">'.$pgContent.'</div>';} ?>
         <div id="pgBtns" class="noPrint">
            <?php if(!$hidePgBtns){ ?>
            <a href="<?php print str_replace('fExt=pg','fExt=csv',$_SERVER['REQUEST_URI']); ?>" class="tableBtn">Save as CSV</a> 
            <a href="<?php print str_replace('fExt=pg','fExt=xls',$_SERVER['REQUEST_URI']); ?>" class="tableBtn">Save as XLS</a>
            <?php if($pgBtnsPrint){ ?> <a href="javascript:window.print();" class="tableBtn">Print</a> <?php } ?>
            <?php if($fRow['qTrackIncorrect']){ ?> <a href="<?php print $fldsp?str_replace('fldsp=1','fldsp=0',$_SERVER['REQUEST_URI']):(strpos($_SERVER['REQUEST_URI'],'fldsp=0')!==false?str_replace('fldsp=0','fldsp=1',$_SERVER['REQUEST_URI']):$_SERVER['REQUEST_URI'].'&fldsp=1');
            ?>" class="tableBtn"><?php print $fldsp?'Hide':'Show'; ?> Failed Submissions</a> <?php } ?>
            <?php } if($pgBtnsExtra||$fbtns){print $pgBtnsExtra.$fbtns;} 
            if($hasOptsAsCols && !accessData('formBuilderHideOptsAsCols')){ ?>
            &nbsp; <span class="tableBtn" style="padding-left:28px;"><input type="checkbox" id="optsAsCols" onchange="toggleOptsAsCols();" style="position:absolute;top:2px;left:4px;cursor:pointer;"<?php if($_GET['fsoc']){print ' checked';} ?>
            /> <label for="optsAsCols" style="cursor:pointer;">Show designated items as columns</label><span>
            <script>
               function toggleOptsAsCols(){//console.log('toggleOptsAsCols');
                  top.location.href='<?php print strpos($_SERVER['REQUEST_URI'],'fsoc=1')!==false?str_replace('fsoc=1','fsoc=0',$_SERVER['REQUEST_URI']):(strpos($_SERVER['REQUEST_URI'],'fsoc=0')!==false?str_replace('fsoc=0','fsoc=1',$_SERVER['REQUEST_URI']):$_SERVER['REQUEST_URI'].'&fsoc=1'); ?>';
               }
            </script>
            <?php } if(empty($fRow['quiz']) && !empty($sumOptItems)){ ?>
            &nbsp; <span class="tableBtn" style="padding-left:28px;"><input type="checkbox" id="sumRowDisp" onchange="toggleSumRow();" style="position:absolute;top:2px;left:4px;cursor:pointer;"<?php if($_GET['smrw']){print ' checked';} ?>
            /> <label for="sumRowDisp" style="cursor:pointer;">Show selections summary row</label><span>
            <script>
               function toggleSumRow(){//console.log('toggleSumRow');
                  top.location.href='<?php print strpos($_SERVER['REQUEST_URI'],'smrw=1')!==false?str_replace('smrw=1','smrw=0',$_SERVER['REQUEST_URI']):(strpos($_SERVER['REQUEST_URI'],'smrw=0')!==false?str_replace('smrw=0','smrw=1',$_SERVER['REQUEST_URI']):$_SERVER['REQUEST_URI'].'&smrw=1'); ?>';
               }
            </script>
            <?php } ?>
		   </div>
		</div>
      <?php if($customProcess){fb_custom_process('formOutputCustomHTML');} ?>
		<?php print $body; ?>
		</body>
		</html>
<?php } 
} ?>