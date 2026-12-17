<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'id': 
			$colName='SkipCol'; 
		break;
		case 'approved':$colName='Active'; break;
	}
	return $colName;
}

function addCustomColHeads(&$colCt,$totalCols,$place='end'){
	#addColumnHeader('Used','usedCt',$colCt++);$totalCols++;
	switch($place){
		case 'start':
		break;
		case 'end':
			addColumnHeader("Used",'usedCt',$colCt++);$totalCols++;
		break;
	}
	return $totalCols;
}

function customCellContent($curCol,$cData,$row){
	//process any custom cell content
	switch($curCol){
		case 'id': 
			$cData='SkipCell';
		break; 	
		case 'startDate':
		case 'endDate':
			$cData=$cData?date("n/j/y",$cData):'--';
		break;
		case 'usedCt':
			$usedCt=0;
			@$ckRes=processDB('query',"SELECT `id` FROM `_estore_transactions` WHERE (`promoCode`='".$row['code']."' OR `autoPromoCode`='".$row['code']."') AND `deleted`!='1' AND `pmtStatus`!='unconfirmed'");
			$usedCt=@processDB('rowCt',$ckRes); if(!$usedCt){$usedCt=0;}
			$cData=$usedCt.' time'.($usedCt!=1?'s':'');
		break;
	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>