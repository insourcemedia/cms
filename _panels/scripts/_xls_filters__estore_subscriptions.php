<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function
#$uActs=array();

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'id': 
      case 'txnID':
      case 'txnGateway':
      case 'txnCt':
      case 'item':
      case 'pmtType': 
      case 'trialEndDate':
      case 'failCt':
      case 'failMsg':
      case 'tStamp':
      case 'Last Modified':
			$colName='SkipCol'; 
		break;
      case 'startDate': $colName='Start Date'; break;
      case 'nextDate': $colName='Next Date'; break;
      case 'endDate': $colName='End Date'; break;
      case 'failDate': $colName='Fail Date'; break;
      case 'pmtTotal': $colName="Cost"; break;
      case 'pmtFreq': $colName="Interval"; break;
      case 'title': $colName="Subscription"; break;
		case 'approved': $colName='Active'; break;
	}
	return $colName;
}

function addCustomColHeads(&$colCt,$totalCols,$place='end'){
	#addColumnHeader('Used','usedCt',$colCt++);$totalCols++;
	switch($place){
		case 'start':
			addColumnHeader("First Name",'firstName',$colCt++);$totalCols++;
			addColumnHeader("Last Name",'lastName',$colCt++);$totalCols++;
			addColumnHeader("Email",'eAdd',$colCt++);$totalCols++;
			addColumnHeader("Phone",'phone',$colCt++);$totalCols++;
			addColumnHeader("Address",'address',$colCt++);$totalCols++;
			addColumnHeader("City",'city',$colCt++);$totalCols++;
			addColumnHeader("State",'state',$colCt++);$totalCols++;
			addColumnHeader("Zip",'zip',$colCt++);$totalCols++;
			addColumnHeader("Country",'country',$colCt++);$totalCols++;
		break;
		case 'end':
		break;
	}
	return $totalCols;
}

function customRowContent(&$row){
   if($row['acctID']){
      $uRow=processDB('queryAssoc',"SELECT `firstName`,`lastName`,`eAdd`,`phone`,`address`,`city`,`state`,`zip`,`country` FROM `_usracts` WHERE `id`='".intval($row['acctID'])."' LIMIT 1");
      $row=array_merge($row,$uRow);
   }
}

function customCellContent($curCol,$cData,&$row){
   #if($row['acctID'] && !array_key_exists('_'.$row['acctID'],$uActs)){
   #if($row['acctID'] && !$row['lastName']){#error_log($curCol);
    #  $uRow=processDB('queryAssoc',"SELECT `firstName`,`lastName`,`eAdd`,`phone`,`address`,`city`,`state`,`zip`,`country` FROM `_usracts` WHERE `id`='".intval($row['acctID'])."' LIMIT 1");
     # $row=array_merge($row,$uRow);
   #}
	//process any custom cell content
	switch($curCol){
      #case 'firstName': $cData=$row['firstName']; break;
		#case 'id': $cData='SkipCell'; break; 	
		case 'startDate':
      case 'nextDate':
      case 'endDate':
      case 'failDate':
			$cData=$cData?date("n/j/y",$cData):'';
		break;

	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>