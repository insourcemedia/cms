<?php #error_log('here');
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'id': 
		case 'action':
		case 'actionContent':
		case 'actionRevert':
		case 'actionTemplate':
		case 'lookupURL':
		case 'textOnly':
		case 'statusMsgSent':
		case 'approved':
		case 'tStamp':
		case 'Last Modified': $colName='SkipCol'; break;
		case 'oneTime': $colName='One-Time Msg'; break;
		case 'firstSent': $colName='First Sent'; break;
		case 'lastSent': $colName='Last Sent'; break;
		case 'yearSent': $colName='Year Sent'; break;
		case 'recTitle': $colName='Admin Title'; break;
		case 'title': $colName='Subject Title'; break;
		case 'sends':
		case 'opens':
		case 'forwards':
		case 'fails': $colName='SkipCol'; break;
	}
	return $colName;
}

function addCustomColHeads(&$colCt,$totalCols,$place='end'){
	#addColumnHeader('Used','usedCt',$colCt++);$totalCols++;
	switch($place){
		case 'start':
		break;
		case 'end':
			//make SURE the send stat columns are added at the END of the table
			#if(@is_array($_SESSION['sitePanels']['enewsletters'])){
				$addArr=array('sends','opens','forwards','fails');
				foreach($addArr as $ac){addColumnHeader('msg '.$ac,$ac,$colCt++);$totalCols++;}
			#}
		break;
	}
	return $totalCols;
}

function customCellContent($curCol,$cData,$row){ #error_log($curCol);
	//process any custom cell content
	switch($curCol){
		case 'firstSent':
		case 'lastSent': $cData=$cData?date("n/j/y",$cData):''; break;
		case 'yearSent': $cData=$cData?$cData:'';
		case 'sends':
		case 'opens':
		case 'forwards':
		case 'fails':
			$cData="";
			if($_SESSION['sitePanels']['_usracts']['enewsReportCt']){
				$cData=$row[$curCol]?explode(',',$row[$curCol]):array();
				$cData=$cData?count($cData):'';
			}else{
				@$res2=processDB('query',"SELECT * FROM `_usracts` WHERE `id` IN (".$row[$curCol].") AND `eAdd`!=''");
				while(@$row2=processDB('assoc',$res2)){$cData.=($cData?"\n":"")."".decryptData(accessData('encstr'),$row2['eAdd']);}
			}
		break;
		default: $cData=$cData?$cData:''; break;
		/*default:
			//if exporting useract categories as individual columns, setup the column data here
			if($_SESSION['sitePanels']['_usracts']['categorized']&&$_SESSION['sitePanels']['_usracts']['catExportCols']&&strpos($curCol,'catid_')!==false){
				$curCol=explode('_',$curCol); $curCat=$curCol[1]; $cats=explode("~",$row['category']);
				$cData=(in_array('|'.$curCat,$cats))?'1':'0';
			}
		break;*/
	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>