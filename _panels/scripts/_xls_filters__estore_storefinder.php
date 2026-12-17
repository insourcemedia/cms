<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

function customColHead($colName){
   global $curPanel;
	//prep any custom column headers
	switch($colName){
		case 'id': 
		case 'approved':
		case 'tStamp':
		case 'Last Modified':
			$colName='SkipCol'; 
		break;
      case 'website':
         if(!empty($_SESSION['sitePanels'][$curPanel]['noWebsite'])){$colName='SkipCol';} //added for Cavcom 6-8-26
      break;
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
		case 'id': 
		case 'approved':
		case 'tStamp':
		case 'Last Modified':
			$cData='SkipCell';
		break; 	
	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>