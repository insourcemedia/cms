<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function
/* SETUP FOR hudson BLC 1-31-22 */

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'id':
		case 'txnLive':
		case 'type':
		case 'freq':
		case 'pmt':
		case 'IP':
		case 'billing':
		case 'result':
		case 'pmtStatus':
		case 'submitDate':			
		case 'tStamp':
		case 'Last Modified':
			$colName='SkipCol'; 
		break;
		/*case 'userID': $colName=accessData('userIDTitle'); break;
		case 'userName': $colName='User Name'; break;
		case 'tableTitle': $colName='Table Title'; break;
		case 'rowTitle': $colName='Record Title'; break;
		case 'rowAlts': $colName='Update Details'; break;
		case 'rowID': $colName='Record ID'; break;
		case 'userIP': $colName='User IP'; break;*/
	}
	return $colName;
}

function addCustomColHeads(&$colCt,$totalCols,$place='end'){
	#addColumnHeader('Used','usedCt',$colCt++);$totalCols++;
	switch($place){
		case 'start':
		break;
		case 'end':
		break;
	}
	return $totalCols;
}

function customCellContent($curCol,$cData,$row){
	//process any custom cell content
	switch($curCol){
		#case 'userID': $cData=decryptData(accessData('encstr'),$cData); break;
		case 'processDate': $cData=$cData?date("n/j/y - g:i a",$cData):'--'; break; 
	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>