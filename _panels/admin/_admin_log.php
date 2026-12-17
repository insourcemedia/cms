<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString;
	switch($getData){
	
	case 'title':
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		#$delCols=array('myimg_1'=>$curPanel);
		#removeReorderProcess($delCols,1);
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'User Name','type'=>'dbSelect','column'=>'userName');
		$returnData[]=array('title'=>accessData('userIDTitle'),'type'=>'dbSelect','column'=>'userID');
		$returnData[]=array('title'=>'User IP','type'=>'dbField','column'=>'userIP');
		$returnData[]=array('title'=>'Record Table','type'=>'dbSelect','column'=>'tableTitle');
		$returnData[]=array('title'=>'Record Title','type'=>'dbField','column'=>'rowTitle');
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'rowID');
		$returnData[]=array('title'=>'Update Action','type'=>'dbField','column'=>'action');
		$returnData[]=array('title'=>'Update Details','type'=>'dbField','column'=>'rowAlts');
		$returnData[]=array('title'=>'Date Span','type'=>'dbDateSpan','column'=>'time','isInt'=>1);
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=50;
	break;
	
	
	case 'defSortBy':
		$returnData="time";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Time'=>'time');
		if(!accessData('adminLogSkipDetails')){$headerList['Update<br />Details']=0;}
		$headerList=array_merge($headerList,array('Rec<br />ID'=>0,'Record Table'=>0,'Record Title'=>0,'Action'=>0,'User Name'=>0,accessData('userIDTitle')=>0,'User IP'=>0));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		$returnData.=cellDisplay(array('data'=>$row["time"]?date("n/j/y\\<\\b\\r\\ \\/>g:i a",$row["time"]):'--','nobr'=>1,'showNone'=>1,'userGray'=>1));
		if(!accessData('adminLogSkipDetails')){$returnData.=cellDisplay(array('data'=>$row["rowAlts"],'collapsableMenu'=>$row["rowAlts"]?1:0, 'showNone'=>1,'useGray'=>1));}
		$returnData.=cellDisplay(array('data'=>$row["rowID"]?$row["rowID"]:'--'));
		$returnData.=cellDisplay(array('data'=>$row["tableTitle"]));
		$returnData.=cellDisplay(array('data'=>$row["rowTitle"]));
		$returnData.=cellDisplay(array('data'=>$row["action"]));
		$returnData.=cellDisplay(array('data'=>$row["userName"]));
		$returnData.=cellDisplay(array('data'=>$row["userID"],'decrypt'=>1));
		$returnData.=cellDisplay(array('data'=>$row["userIP"]));
	break;
	
	case 'noDelete':
		return 0;
	break;
	
	case 'noEdit':
		return 0;
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup(0,0,1);
	}
}


?>