<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'id': 
      case 'tStamp': 
      case 'Last Modified': 
      case 'used': 
      case 'approved':
			$colName='SkipCol'; 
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
			addColumnHeader("Used Ct",'usedCt',$colCt++);$totalCols++;
			addColumnHeader("Used By Names",'usedBy',$colCt++);$totalCols++;
			addColumnHeader("Used By Emails",'usedEm',$colCt++);$totalCols++;
			addColumnHeader("Active",'active',$colCt++);$totalCols++;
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
		#case 'startDate':
		#case 'endDate':
		#	$cData=$cData?date("n/j/y",$cData):'--';
		#break;
      case 'product':
         $prod=explode('|',$row['product']);
         $pRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `id`='".intval(substr($prod[0],1))."' LIMIT 1");
         $pTitle=$pRow['title'];
         if($prod[1]){
            $itemOpts=unserialize($pRow['invArray'],['allowed_classes'=>false]);
            $pTitle.=' : '.$itemOpts[$prod[1]]['title'];
         }
         $cData=$pTitle;
      break;
		case 'usedCt':
			$cData=$row['used']?count(explode(',',$row['used'])):'0';
         //$cData=$usedCt.' time'.($usedCt!=1?'s':'');
		break;
      case 'usedBy':
      case 'usedEm':
         $useAccts=array();
         if($row['used']){
            $uRes=processDB('query',"SELECT `id`,`firstName`,`lastName`,`eAdd` FROM `_usracts` WHERE `id` IN (".$row['used'].")");
            while($uRow=processDB('assoc',$uRes)){$useAccts[]=$curCol=='usedBy'?$uRow['firstName'].' '.$uRow['lastName']:decryptData(accessData('encstr'),$uRow['eAdd']);}
            $cData=!$useAccts?'':implode("\n",$useAccts);
         }
      break;
      case 'usedBy':
         $useAccts=array();
         if($row['used']){
            $uRes=processDB('query',"SELECT `id`,`firstName`,`lastName`,`eAdd` FROM `_usracts` WHERE `id` IN (".$row['used'].")");
            while($uRow=processDB('assoc',$uRes)){$useAccts[]=$uRow['firstName'].' '.$uRow['lastName'].' - '.decryptData(accessData('encstr'),$uRow['eAdd']);}
            $cData=implode("\n",$useAccts);
         }
      break;
      case 'active':
         $cData=$row['approved']?'yes':'no';
      break;
	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>