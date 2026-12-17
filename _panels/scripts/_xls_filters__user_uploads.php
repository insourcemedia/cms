<?php
//setup custom column head and cell data - DONT rely on declairing global variables (other than $body if needed), as these are functions within a function

function customColHead($colName){
	//prep any custom column headers
	switch($colName){
		case 'id':
		case 'Last Modified': $colName='SkipCol'; break;
		case 'date': $colName='Submitted'; break;
		case 'userIP': $colName='User IP'; break;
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
	return;
}

function customCellContent($curCol,$cData,$row){
	//process any custom cell content
	switch($curCol){
		#case 'date':
		#case 'Submitted On': $cData=$cData?date("n/j/y g:ia",$cData):''; break;
		case 'category':
			if($cData){
				#$cData=!$cData?'':assocListSetup($cData,1,array('checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','noStyle'=>1));
				$eRes=processDB('query',"SELECT `title` FROM `_categories` WHERE `id`='".$cData."' LIMIT 1");
				$eRow=processDB('assoc',$eRes);
				$cData=$eRow['title'];
			}
		break;
		case 'uploads':
			if($cData){
				$files=explode('|',$cData); $cData="";
				foreach($files as $file){
					$cData.=($cData?"\n":"").basename($file);
				}
			}
		break;
	}
	return $cData;
}

function addCustomCellContent(){
	#addCellContent($cData,$curType);
	return;
}


?>