<?php #error_log('loaded');
//print processDB('rowCt',$result)."<br>";
			
function prepColData($curCol,$cData){
   global $curPanel;
	if((strpos($curCol,'eAdd')===0||strpos($curCol,'beAdd')===0)&&!accessData('eAddNoEncrypt')){$cData=decryptData(accessData('encstr'),$cData);}
	elseif($curCol=='tStamp' || $curCol=='date' || $curCol=='submitDate' || $curCol=='submit_date'){$cData=$cData?date("n/j/y",$cData):'';}
	elseif($curCol=='submitDateTime' || $curCol=='submit_date_time'){$cData=$cData?date("n/j/y g:i:a",$cData):'';}
	elseif($curCol=='dispOrder'){if($cData=='999999'){$cData="";}else{
		if(!$slotSize=$_SESSION['sitePanels'][$curPanel]['dispOrderSlotSize']){$slotSize=2;}
		$cData=processOrderPos($cData,'decode',0,0,$slotSize);
	}}
	elseif($curPanel=='_users'){
      if($curCol=='userID'){$cData=decryptData(accessData('encstr'),$cData);}
      elseif($curCol=='lastPwdReset' || $curCol=='tStampPwdReset'){$cData=$cData?date("n/j/y",$cData):'';}
	   elseif($curCol=='privies'){
         $prv=unserialize($cData,['allowed_classes'=>false]); $cData=array();
         foreach($prv as $pk => $pv){
            if($pk=='_welcome'){continue;}
            $cData[]=$pk.': '.(intval($pv)==1?'yes':'no');
         }
         $cData=implode(", ",$cData);
      }
   }
   $cData=str_replace("\r\n","\n",$cData);
	return $cData;
}

//if this script was called on its own, grab needed includes and process provided variables to get requested database records
if(basename($_SERVER['PHP_SELF'])=='_xls_filters.php'){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
	$qString=""; $qOrder="";
	//clean any provided values
	//foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key)){
	foreach($_GET as $key => $val){if($key!='PHPSESSID' && !intval($key)){ //using GET to ENSURE that only variables in the GET string are used in creating the query
		//now use any provided values to fetch requested records, skipping certain variables used for other purposes | customXLS IS DETERMINED AUTOMATICALLY BELOW NOW
		if(strpos('curPanel xlsOutput xlsName customFile fExt submit fData skipCols xlsDataColsOnly forceHTML PHPSESSID customXLS altDB pgBtns pgTitle pgSubTitle admLnk',$key)===false && strpos($key,'utm')===false && strpos($key,'bsau')===false && strpos($key,'__')!==0){
			$$key=$val=checkSlashes($val,0,0,1,1,1,0); //saving the value here as well as it may be needed by custom processing script (saving this value as $$key is NOT needed for non-custom output)
			if(strpos($val,'assoc_')===0){
				$val=substr($val,6);
				$qString.=($qString?' AND ':'')."(`".$key."` LIKE '%|".$val."~%' OR `".$key."` LIKE '%|".$val."')";
			}elseif($key=='xlsOrderBy'){
				$qOrder=$val;
			}else{
				#error_log($key.': '.$val);
				$qNot=strpos($val,'not_')===0?'!':''; if($qNot){$val=substr($val,4);}
				$qString.=($qString?' AND ':'')."`".$key."`".$qNot."='".$val."'";
			}
		}else{
			$$key=checkSlashes($_REQUEST[$key],0,0,1,1,1,0);
		}
	}}
	//function checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
	//NOTE THAT WE ASSUME curPanel WILL HAVE BEEN PROVIDED - EXIT IMMEDIATELY IF IT HAS NOT
	if(!$curPanel){exit;}
	//if an alternate database was specified, connect here
	if($altDB){#error_log('altDB='.base64_decode($altDB));
		$altDB=explode('|',base64_decode($altDB));
		connectDB($altDB[0],$altDB[1],$altDB[2],$altDB[3]);
	}
			         #error_log("SELECT * FROM `".$curPanel."`".($qString?" WHERE ".$qString:'').($qOrder?" ORDER BY ".$qOrder:''));
	$result=processDB('query',"SELECT * FROM `".$curPanel."`".($qString?" WHERE ".$qString:'').($qOrder?" ORDER BY ".$qOrder:''));
}

adjustMemoryLimit(192); //add more memory for spreadsheet output operations
#ini_set('memory_limit','192M');
ini_set('max_execution_time',200); //add more time for spreadsheet output operations
$phpVers=getPhpVersion(); //used to route for php8+ excel writer

use PhpOffice\PhpSpreadsheet\Spreadsheet; //used for php8+ excel output - use statements must appear in the outermost scope and shouldnt hurt if not used
use PhpOffice\PhpSpreadsheet\Writer\Xlsx; //used for php8+ excel output - use statements must appear in the outermost scope and shouldnt hurt if not used

//RESET SHARED VARIABLES
global $xlsOut, $objExcel, $objSheet, $colNames, $cols4MaxWidth, $xtraRows; //set globals for variables used in the addColumn to addCell functions
$body=''; $colNames=array(); $cols4MaxWidth=array(); $xlsOut=""; $totalRows=processDB('rowCt',$result);
if($xlsDataColsOnly){$skipCols.=($skipCols?"|":"").'id|tStamp';} //dont include standard columns if requested (row ID or tStamp)

//include the custom process file for this panel if available
if(!$customFile&&$_SESSION['sitePanels'][$curPanel]['customXLS']){$customFile=$_SESSION['sitePanels'][$curPanel]['customXLS'];}
$customFile=$_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_xls_filters_".($customFile?$customFile:$curPanel).".php"; #error_log($customFile);
if(file_exists($customFile)){require_once($customFile);$customXLS=1;}else{$customXLS=0;}

$pgTitle=$pgTitle?$pgTitle:($panelData['plr']?$panelData['plr']:ucwords(str_replace('_',' ',$curPanel)));
	
//SETUP FILENAME & XLS OBJECT IF REQUIRED
//set filename WITHOUT extension
if(!$xlsName){$xlsName=date("n-j-y")."_".str_replace(" ","_",($panelData['plr']?$panelData['plr']:ucfirst($curPanel)));}
//set extension
#error_log('fExt: '.$GLOBALS['fExt']);
$fExt=$fExt?$fExt:($GLOBALS['fExt']?$GLOBALS['fExt']:'xls'); 

//route according to file extention
if($fExt=='html'||$fExt=='pg'){$xlsOut='HTML';}
if($fExt=='xls'){
   if($forceHTML || $totalRows>12000){$xlsOut='HTML';} //use HTML output if specifically specified- IF there are more than 12000 rows to show, using the PHP object output will choke - so force HTML output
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

#if(strpos($xlsName,'.')===false){$xlsName.=".".($fExt=='email'?'txt':$fExt);} //extension will be added during output

//ORDER TOTAL BY CUSTOMER - for estore transactions
if($fExt=='userTotals'){
	$uTotals=array(); $uRanked=array();
	processDB('seek',$result,0);
	while($row=processDB('assoc',$result)){
		if($row['eAdd']){
			$eAdd=accessData('eAddNoEncrypt')?$row['eAdd']:decryptData(accessData('encstr'),$row['eAdd']);
			if(!$uTotals[$eAdd]){
				$uTotals[$eAdd]=array('total'=>0,'eAdd'=>$eAdd,'firstName'=>$row['firstName'],'lastName'=>$row['lastName']);
				$addrData=$row['billing']&&$row['billing']!='a:0:{}'?unserialize($row['billing'],['allowed_classes'=>false]):unserialize($row['shipping'],['allowed_classes'=>false]);
				$uTotals[$eAdd]['address']=$addrData['address'];
				$uTotals[$eAdd]['city']=$addrData['city'];
				$uTotals[$eAdd]['state']=$addrData['state'];
				$uTotals[$eAdd]['zip']=$addrData['zip'];
				#$uTotals[$eAdd]['country']=$addrData['country'];
			}
			$uTotals[$eAdd]['total']+=$row['pmtTotal'];
		}
	}
	foreach($uTotals as $uEm => $uDt){
		$keyTotal=$uDt['total'].'_';
		while(array_key_exists($keyTotal,$uRanked)){$keyTotal.='_';}
		$uRanked[$keyTotal]=$uDt;
	}
	krsort($uRanked,SORT_NUMERIC);
	header("Content-type: application/csv");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("Content-Disposition: attachment;filename=".date("n-j-y",time())."-estore-totals-by-user.csv");
	//alter some headers if under SSL
	if(isset($_SERVER['HTTPS'])){
		header('Pragma: ');
		header('Cache-Control: ');
	}
	print '"Combined Total","Email Address","First Name","Last Name","Street Address","City","State","Zip"'."\r\n";
	foreach($uRanked as $u){
		print '"'.str_replace('"','""',number_format($u['total'],2,'.','')).'","'.str_replace('"','""',$u['eAdd']).'","'.str_replace('"','""',$u['firstName']).'","'.str_replace('"','""',$u['lastName']).'","'.
		str_replace('"','""',$u['address']).'","'.str_replace('"','""',$u['city']).'","'.str_replace('"','""',$u['state']).'","'.str_replace('"','""',$u['zip'])/*.'","'.str_replace('"','""',$u['country'])*/.'"'."\r\n";
	}
//EMAIL LIST OUTPUT
}elseif($fExt=='email'){
	$emails=""; processDB('seek',$result,0);
	while($row=processDB('assoc',$result)){
		if($row['eAdd']){
			$eAddCk=accessData('eAddNoEncrypt')?$row['eAdd']:decryptData(accessData('encstr'),$row['eAdd']);
			if(strpos($eAddCk,'')!==false && strpos($eAddCk,'.')!==false){
				$emails.=($emails?', ':'').$eAddCk;
			}
		}
	}
	//output the email list
	header("Content-type: text/plain");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("content-disposition: attachment;filename=".$xlsName.'.txt');
	//alter some headers if under SSL
	if(isset($_SERVER['HTTPS'])){
		header('Pragma: ');
		header('Cache-Control: ');
	}
	print $emails; exit;
}else{
	//FUNCTIONS FOR SPREADSHEET DATA PREP
	function addColumnHeader($colName,$curField,$colCt){ #error_log($colName.', '.$colCt);
		global $body, $objExcel, $objSheet, $colNames, $curPanel, $fExt, $xlsOut;
		//prep column title
		$content=ucwords(str_replace("_"," ",$colName)); //replace underscores in titles with spaces
      //ONLY preserve HTML in the content IF this is an HTML based XLS output - for HTML display, convert line breaks to <br> tags ONLY IF there is no actual HTML in the cData content
		$content=$xlsOut=='HTML'?(strpos($cData,'</')===false?str_replace("\n","<br />",$content):$content):convertFromHTML($content,'UTF-8',1/*($curPanel=='_admin_log'?1:0)*/); 
		//process according to output type
		if($fExt=='csv'){$body.='"'.strtoupper(str_replace('"','""',$content)).'",';} //add an extra quote next to all double quotes in CSV output content - this escapes the quote (apparently)
		else{
			if($xlsOut=='PHP'){$objSheet->setCellValue($colCt.($GLOBALS['expTitle']?'2':'1'),$content);}
			elseif($xlsOut=='HTML'){$body.='<td align="center"><font face="Arial, Helvetica, sans-serif"><strong>'.$content.'</strong></font></td>';}
		}
		//set the column type for use when setting up row data below
		if($curField=='na'){return;}
      $colName=is_object($curField)?$curField->name:$curField;
		$colNames[$colName]=(is_object($curField) && $curField->max_length==1 && $curField->type=='int' && $curField->primary_key==0)?'boolean':'normal';
		//if marked as boolean, verify that there are no values above 1 in this column - if all values are below 9, a column will show as boolean (integer & 1 character current max length)
		if($colNames[$colName]=='boolean'){
			$bCkRes=processDB('query',"SELECT `id` FROM `".$curPanel."` WHERE `".$colName."`>'1' LIMIT 1");
			if(processDB('rowCt',$bCkRes)>0){$colNames[$colName]='normal';}
		}
	}
	function addCellContent($cData,$curType,$rowCt,$colCt){
		global $body, $objExcel, $objSheet, $fExt, $xlsOut, $cols4MaxWidth, $xtraRows, $curPanel;
		$content=$cData;
      //ONLY preserve HTML in the content IF this is an HTML based XLS output - for HTML display, convert line breaks to <br> tags ONLY IF there is no actual HTML in the cData content
      $content=$xlsOut=='HTML'?(strpos($cData,'</')===false?str_replace("\n","<br />",$content):$content):convertFromHTML($content,'UTF-8',1/*($curPanel=='_admin_log'?1:0)*/); 
		//process according to output type
		if($fExt=='csv'){$body.='"'.str_replace('"','""',$content).'",';} //add an extra quote next to all double quotes in CSV output content - this escapes the quote (apparently)
		else{
			if($xlsOut=='PHP'){$objSheet->setCellValue($colCt.$rowCt,str_replace('==','=',$content)); //dont allow double equal signs - causes xls generator fail - MAS 8/29/19
            $widthCheck=explode("\n",$content); 
            rsort($widthCheck);
            if(strlen($widthCheck[0])>50){$cols4MaxWidth[]=$colCt;}
			}
			elseif($xlsOut=='HTML'){$body.='<td align="left" valign="top">'.$content.'</td>';}
		}
	}
	
	//SETUP COLUMN HEADER DATA FOR DISPLAY
	//reset query and variables
	processDB('seek',$result,0); $totalRows=$totalRows+1;/*ADD header row to totalRows*/ $totalCols=0; $colCt=$xlsOut=='PHP'?'A':0; $rowCt=$xlsOut=='PHP'?($GLOBALS['expTitle']?3:2):1;
	//open the table and header row if outputing HTML
	if($xlsOut=='HTML'){$body.='<table border="1" cellspacing="0" cellpadding="2" id="recsDispTbl"><thead><tr bgcolor="#e1e7ef">';}

	//4-28-23 TLC HR - add export table title if set in custom xls
   if($GLOBALS['expTitle']){
      if($fExt=='csv'){$body.='"'.strtoupper(str_replace('"','""',$GLOBALS['expTitle'])).'"'."\r\n";} //add an extra quote next to all double quotes in CSV output content - this escapes the quote (apparently)
		else{
			if($xlsOut=='PHP'){$objSheet->setCellValue($colCt.'1',$GLOBALS['expTitle']);}
			elseif($xlsOut=='HTML'){$body.='<td align="center"><font face="Arial, Helvetica, sans-serif"><strong>'.$GLOBALS['expTitle'].'</strong></font></td></tr><tr bgcolor="#e1e7ef">';}
		}
      $totalRows++; 
   }

	//prepend any additional custom column heads 
	if($customXLS){$newTotalCols=addCustomColHeads($colCt,$totalCols,'start'); if($newTotalCols>0){$totalCols=$newTotalCols;}}
	//generate the header row
	while($curField=processDB('field',$result)){
		//create column titles - modify the titles for a few standard columns
		$colName=$curField->name; 
		//if skipCols has value and matches the current colname, then skip this column
		if($skipCols && ($skipCols==$colName || strpos($skipCols,$colName.'|')!==false || strpos($skipCols,'|'.$colName)!==false)){$colName='SkipCol';}
		elseif(strpos($colName,'eAdd')===0){$colName=ucfirst(str_replace("eAdd","Email",str_replace("_"," ",$colName)));}
		elseif(strpos($colName,'userID')===0){$colName=ucfirst(str_replace("userID","User ID",str_replace("_"," ",$colName)));}
		elseif(strpos($colName,'beAdd')===0){$colName=ucfirst(str_replace("beAdd","Business Email",str_replace("_"," ",$colName)));}
		elseif($colName=='tStamp'){$colName=$curPanel=='_page_not_found'?"Date":"Last Modified";}
		elseif($colName=='dispOrder'){$colName="Display Order";}
      elseif($colName=='URL'&&$curPanel=='_page_not_found'){$colName="Page Not Found URL";}
      elseif($curPanel=='_users'){
         if($colName=='userPswd'||$colName=='userType'||$colName=='hasPrivies'||$colName=='allPrivies'||$colName=='loginFailCt'){$colName="SkipCol";}
         if($colName=='lastPwdReset'){$colName="Last Pswd Reset";}
         elseif($colName=='tStampPwdReset'){$colName="Initial Pswd Reset";}
         elseif($colName=='privies'){$colName="Admin Access";}
         elseif($colName=='reqPwdReset'){$colName="Pswd Reset Required";}
      }
		//if custom XLS output was requested, process possible custom column header here
		if($customXLS&&$colName!='SkipCol'){$colName=customColHead($colName);}
		//output the column title - if the colName is 'SkipCol' then we do NOT add this column
		if($colName!='SkipCol'){addColumnHeader($colName,$curField,$colCt++);$totalCols++;}
      //4-29-25 NOPAIN - add option to inject a new column after any existing column
      if($customXLS){$newTotalCols=addCustomColHeads($colCt,$totalCols,$colName); if($newTotalCols>0){$totalCols=$newTotalCols;}}
	}
	//add any additional custom column heads 
	if($customXLS){$newTotalCols=addCustomColHeads($colCt,$totalCols,'end'); if($newTotalCols>0){$totalCols=$newTotalCols;}}

	//close the header row for csv or HTML output types
	$body.=$fExt=='csv'?"\r\n":($xlsOut=='HTML'?'</thead></tr>':'');
	
	//SETUP INDIVIDUAL CELL DATA FOR DISPLAY
	//print out all of the table data
	processDB('seek',$result,0); 
	while($row=processDB('assoc',$result)){ $colCt=$xlsOut=='PHP'?'A':0; $xtraRows=array(); #error_log($row['title'].', '.$GLOBALS['healthSystems']['_1']['title']);
      //add custom entries to the $row array if requested (pass row by reference -> customRowContent(&$row){}) - 8-23-23 DBH
      if($customXLS && function_exists('customRowContent')){customRowContent($row);}
		//alternate content row colors here for HTML output
		if($xlsOut=='HTML'){$body.='<tr bgcolor="#'.($rowCt%2==0?'f4f4f4':'ffffff').'" id="tr_'.$row['id'].'">';} 
		foreach($colNames as $curCol=>$curType){
			//now insert the column data
			$cData=prepColData($curCol,$row[$curCol]);
			#if($curType=='boolean'){$cData=intval($cData);} //THIS MESSES THINGS UP!
			//if custom XLS output was requested, process possible custom content here
			if($customXLS){$cData=customCellContent($curCol,$cData,$row);}
			//output the cell data - if cData=='SkipCell', then we do NOT add this cell
			if($cData!='SkipCell'){addCellContent($cData,$curType,$rowCt,$colCt++);}
		}
		//add any additional custom cell content 
		#if($customXLS){addCustomCellContent();} - NOTE THAT THIS SHOULD NOT BE NEEDED, AS THE COLUMN FOR THIS WAS SETUP IN THE HEADER SETUP, SO THIS CUSTOM CONTENT SHOULD NOW BE HANDLED BY THE CUSTOM SCRIPT FOR THE NORMAL DATA ABOVE
		//close the current row for csv or HTML output types
		$body.=$fExt=='csv'?"\r\n":($xlsOut=='HTML'?'</tr>':''); $rowCt++;
		
		//IF EXTRA ROWS WERE INDICATED - add them here (created initially for showing ordered products in separate rows)
		if(count($xtraRows)>0){ $xtraRowCt=0;
			foreach($xtraRows as $xtraKey => $xtraRow){ $colCt=$xlsOut=='PHP'?'A':0; $xtraRowCt++;
				//alternate content row colors here for HTML output
				if($xlsOut=='HTML'){$body.='<tr bgcolor="#'.($rowCt%2==0?'f4f4f4':'ffffff').'" id="tr_'.$row['id'].'_'.$xtraRowCt.'">';} 
				foreach($colNames as $curCol=>$curType){
					#$cData=array_key_exists($curCol,$xtraRow)?$xtraRow[$curCol]:"";
					if(!isset($xtraRow[$curCol])&&(accessData('txnRepeatAllDetailsXLS')||$txnRepeatAllDetailsXLS||$_SESSION['sitePanels'][$curPanel]['rowsRepeatAllDetailsXLS'])){ //if all rows should include repeated information from the primary row data, add that here
						$cData=prepColData($curCol,$row[$curCol]);
						if($customXLS){$cData=customCellContent($curCol,$cData,$row,1);}
					}else{
						$cData=$xtraRow[$curCol];
					}
					addCellContent($cData,$curType,$rowCt,$colCt++);
				}
				//close the current row for csv or HTML output types
				$body.=$fExt=='csv'?"\r\n":($xlsOut=='HTML'?'</tr>':''); $rowCt++; $totalRows++;
			}
		}
		
		/*#everytime we reach 10000 records, cache the output into an external file so the php process doesn't get overwhelmed and quit
		//NOTE that adding xtraRows above would mess up this count
		error_log($rowCt);
		if($rowCt%10000)==0){
			if(!$cacheFileName){$cacheFileName='_tmpSheet_'.microtime();}
			$tempPath=$_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/";
			if(!is_dir($tempPath)){mkdir($tempPath,accessData('uploadPerms'));}
			file_put_contents($tempPath.$cacheFileName,$body,FILE_APPEND);
			$body="";
		}*/
	}
	//close the table for HTML output
	if($xlsOut=='HTML'){$body.='</table>';}
	//CREATE FINAL OUTPUT
	if($xlsOut=='PHP'){
		//set active sheet index to the first sheet, so Excel opens this as the first sheet
		$objExcel->setActiveSheetIndex(0);
		//cell styles
		for($i=1;$i<=$totalRows;$i++){$curCol="A"; for($ii=1;$ii<=$totalCols;$ii++){if($ii>1){$curCol++;} 
			$objSheet->getStyle($curCol.$i)->applyFromArray(
				array(
					'font'=>array('size'=>$i==1&&$GLOBALS['expTitle']?13:11),
					'alignment'=>array(
                  'vertical'=>($phpVers>=8?\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP:PHPExcel_Style_Alignment::VERTICAL_TOP),
                  //'horizontal'=>($phpVers>=8?\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT:PHPExcel_Style_Alignment::HORIZONTAL_LEFT),
						'wrap'=>true
					)
				)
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
      $curCol="A"; 
      for($ii=1;$ii<=$totalCols;$ii++){
         if($ii>1){$curCol++;} 
			if(in_array($curCol,$cols4MaxWidth)){$objSheet->getColumnDimension($curCol)->setWidth(43);}else{$objSheet->getColumnDimension($curCol)->setAutoSize(true);}
		}
		//row styles
		for($i=1;$i<=$totalRows;$i++){
			$objSheet->getRowDimension($i)->setRowHeight(-1);
			if($i==1||($i==2&&$GLOBALS['expTitle'])){ //header styles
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
		//either save locally on the server or download directly
      if($phpVers>=8){$objWriter = new Xlsx($objExcel);}
      else{$objWriter = PHPExcel_IOFactory::createWriter($objExcel, 'Excel5');}
		if($fLocal){
			$objWriter->save(str_replace(__FILE__,$_SERVER['DOCUMENT_ROOT'].'/_uploads/_imageTemp/'.$xlsName.'.'.$fExt,__FILE__));
		}else{
			//redirect output to web browser (Excel5)
			header('Content-Type: application/vnd.ms-excel');
			header("Content-Disposition: attachment;filename=".$xlsName.'.'.$fExt.($fExt=='xls'&&$phpVers>=8?'x':''));
			header('Cache-Control: max-age=0');
			//alter some headers if under SSL
			if(isset($_SERVER['HTTPS'])){
				header('Pragma: ');
				header('Cache-Control: ');
			}
			$objWriter->save('php://output'); exit;
		}
	}else{
		if($fExt=='html'||$fExt=='pg'){ ?>
        	<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
			<html xmlns="http://www.w3.org/1999/xhtml"> <?php
		}else{
			//output the xls headers and table content
			header("Content-type: application/".($fExt=='csv'?"csv":"vnd.ms-excel"));
			header("Expires: 0");
			header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
			header("Content-Disposition: attachment;filename=".$xlsName.'.'.$fExt.($fExt=='xls'&&$phpVers>=8?'x':''));
			//alter some headers if under SSL
			if(isset($_SERVER['HTTPS'])){
				header('Pragma: ');
				header('Cache-Control: ');
			}
		}
		if($fExt=='csv'){print trim(str_replace(",\r\n","\r\n",$body));} //2-4-21 get rid of extra commas at line endings - HOPEFULLY this will only affect actual line endings and not content
		else{
			if($fExt!='html'&&$fExt!='pg'){print '<html>';} ?>
			<head>
			<title><?php print $xlsName; ?></title>
			   <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
            <?php if($fExt=='html'||$fExt=='pg'){ //setup for MAS registrations ?>
               <!--<script type="text/javascript" src="/_js/jquery/jquery-1.8.3.min.js"></script>-->
               <script type="text/javascript" src="/_js/jquery/jquery-3.5.1.min.js"></script>
               <script type="text/javascript" src="/_js/shared.js"></script>
               <!--<script type="text/javascript" src="/_js/shared2.js"></script>-->
               <?php if($_SESSION['sitePanels'][$curPanel]['xlsOutputUseSiteJS']){ ?><script type="text/javascript" src="/_js/site.js"></script><?php } ?>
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
                  .tableTitle a.tableBtn, a.tableBtn{border:1px solid #ccc;border-radius:3px;display:inline-block;padding:4px 8px;background:#fff;color:#990000;text-decoration:none;transition:all 0.2s ease 0s;}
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
                  media print{.noPrint{display:none !important;}}
               </style>
            <?php print $pgCustomHead??'';
            } ?>
			</head>
			<body>
            <div class="tableTitle">
				   <?php print '<h1>'.$pgTitle.($pgTitleL2?'<div class="h1L2"><div>'.$pgTitleL2.'</div></div>':'').'</h1>'; ?>
               <?php if($pgSubTitle){print '<h3>'.$pgSubTitle.'</h3>';} ?>
               <?php if($pgContent){print '<div id="pgContent">'.$pgContent.'</div>';} ?>
               <div id="pgBtns" class="noPrint">
                  <?php #4-26-23 TLC HR - if this spreadsheet is generated via the current panel in the admin using POST filter values, rather than a direct call to _xls_filters using only GET values, make sure the saved SESSION filter string is used for spreadsheet export 
                  if(!$hidePgBtns){ ?>
                  <a href="<?php print $_SERVER['REQUEST_URI'].'&fExt=csv'.(strpos($_SERVER['REQUEST_URI'],'panel_setup.php')!==false?'&sessfilters=1':''); ?>" class="tableBtn">Save as CSV</a>
                  <a href="<?php print $_SERVER['REQUEST_URI'].'&fExt=xls'.(strpos($_SERVER['REQUEST_URI'],'panel_setup.php')!==false?'&sessfilters=1':''); ?>" class="tableBtn">Save as XLS</a> <?php 
                  if($pgBtnsPrint){ ?><a href="javascript:window.print();" class="tableBtn">Print</a> <?php } ?>
                  <?php } if($pgBtnsExtra){print $pgBtnsExtra;} ?>
               </div>
			   </div>
            <div id="tableDisplayDiv">
			<?php print $body; ?>
            </div>
            <?php if($fExt=='html'||$fExt=='pg'){ //setup for MAS registrations ?>
            <script>
				//FUNCTIONS TO ADD A STATIC TABLE HEADER WHEN SCROLLING DOWN THE PAGE
				function staticHeaderSetup(){
					hd='<div style="position:relative;z-index:90000;"><table id="recsDispTblStatic" width="100%" border="1" cellspacing="0" cellpadding="2" class="tableSetup" style="margin-bottom:11px;position:fixed;top:0;display:none;">'+
					'<thead>'+$("#recsDispTbl thead").html()+'</thead></table></div>';
					$("#tableDisplayDiv").prepend(hd);
					staticHeaderResize();
					staticHeaderScroll();
					$(window).on("resize",function(){staticHeaderResize();});
					$(window).scroll(function(){staticHeaderScroll();});
				}
				function staticHeaderResize(){
					lf=0;//(($(window).width()-$("#recsDispTbl").width())/2)-1; //THIS SPREADSHEET IS LEFT-ALIGNED so dont center the fixed header bar
					$("#recsDispTblStatic").css({width:$("#recsDispTbl").width()+2,left:(lf<10?10:lf),zIndex:20000});
					wd=[];
					$("#recsDispTbl thead td").each(function(){wd.push($(this).width());});
					$("#recsDispTblStatic thead td").each(function(){$(this).css({width:wd.shift()+1,position:'relative'});});
					staticHeaderScroll();
				}
				function staticHeaderScroll(){
					$("#recsDispTblStatic").css({display:$(window).scrollTop()>$("#recsDispTbl").offset().top?'table':'none'});
					if($(window).scrollLeft()>0||parseInt($("#recsDispTblStatic").css('left'))<10){
						$("#recsDispTblStatic").css({left:-$(window).scrollLeft()+10});
					}
				}
				if($("#recsDispTbl thead").length>0){
					staticHeaderSetup();
				}
			</script>
            <?php } ?>
			</body>
			</html>
	<?php }
	}
} ?>