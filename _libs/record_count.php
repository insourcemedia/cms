<?php

function pageCount(){
	global $curPage, $pageCount;
	global $curPanel, $filterString, $totalRows, $showRows;
	global $dirFiles, $showFiles, $showItems, $sortBy, $sortDir;
	global $result, $xlsOutput;
	//setup the sort variables
	//if($sortBy){$sortString=' ORDER BY '.$sortBy;if($sortDir){$sortString.=' '.$sortDir;}}else{$sortString='';}
	//if no sort variables were sent, see if a unique default is set for this table, if not, default to sort on id DESC
	if(!$sortBy){if(!@$sortBy=recordsDisplay('defSortBy')){$sortBy="id";}}
	//if the sortBy string is already a complete sortBy query, process the sorting no further
	if(strpos($curPanel,"_folder__")===false){
      if(strpos($sortBy,'`')!==false){
         $sortString=' ORDER BY '.$sortBy;
      }else{
         if(!$sortDir){if(!@$sortDir=recordsDisplay('defSortDir')){$sortDir="DESC";}}
         //if sortBy is NOT _clicktrack(2), we setup a default sortString here - the actual sorting will be setup below - for on screen record display only (NOT xls output)
         if($sortBy!='_clicktrack'&&$sortBy!='_clicktrack2'){
            //if sortBy is a comma separated string, add correct slashes
            $sortCols=explode(",",$sortBy);$sortColsStr="";
            #foreach($sortCols as $curCol){if($sortColsStr!=""){$sortColsStr.=",";}$sortColsStr.="`".$curCol."`";}
            foreach($sortCols as $curCol){
               $colEnclose=substr($curCol,-2)=='+0'?"":"`";
               $sortColsStr.=($sortColsStr!=""?",":"").$colEnclose.$curCol.$colEnclose;
            } 
            #$sortString=' ORDER BY '.$sortColsStr.' '.$sortDir;
            //check the type of the current column if only quering one column
            $addStr=' ';
            if(strpos($sortColsStr,',')===false){
               $colCheck=processDB('query',"SELECT * FROM `".$curPanel."` LIMIT 1");
               while($curColObj=processDB('field',$colCheck)){
                  if("`".$curColObj->name."`"==$sortColsStr){
                     //make sure integer columns, as well as display order and page order columns always evaluate as integers for proper ordering
                     if(strval($curColObj->type)=='int' || $curColObj->name=='dispOrder' || $curColObj->name=='pageOrder'){$addStr=' + 0 ';}
                     break;
                  }
               }
            }
            $sortString=' ORDER BY '.$sortColsStr.$addStr.$sortDir;
         }
      }
   }
	#error_log($sortString);
	#print $sortString;
	//AREA and TABLE SPECIFIC CODE - set showRows and find totalRows available
	//create a special case for just navigating through a folder full of files - these will always start with _folder__
	if(strpos($curPanel,"_folder__")===0){
		$folderName=explode("__",$curPanel);
		//get the path to the requested folder
		$dirFiles=fileArray($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$folderName[1].'/_source',"PNG,JPG",1);
		//if any search names were setup in the $filterString variable, use those to narrow the returned filenames
		if(@$filterString){
			//first remove all the mysql query extras (prefix ' WHERE ', suffix ' ' and any ' AND ' text)
			$filterString=substr($filterString,7,strlen($filterString)-8);
			$filterString=explode(" AND ",$filterString);
			//now winnow down the filenames based upon the search strings - NOTE, THIS WILL INCLUDE THE CUMULATIVE OF ALL THE SEARCH NAMES
			$filteredFiles=array();
			foreach($filterString as $curString){
				$curString=strtolower($curString);
				foreach($dirFiles as $curFile){
					//make this search case insensitive - NOTE stripos only works for php5
					//if(stripos($curFile,$curString)!==false){
					if(strpos(strtolower($curFile),$curString)!==false){
						$filteredFiles[]=$curFile;
					}
				}
			}
			//print_r($filteredFiles);
			//now replace dirFiles with the filteredFiles array and return it
			$dirFiles=$filteredFiles;
		}
		$totalRows=count($dirFiles);
		if(!$showRows){if(!$showRows=accessData("defRecordRows",$curPanel)){$showRows=8;}}
		//print_r($dirFiles);exit;
	}elseif(strstr($_SESSION['curPanel'],'order_submit')){
		//if we are on the order_submit screen, use whatever values we have for the curPanel in the $_SESSION['orderItems'] array, if any
		//print 'rows='.count($_SESSION['orderItems'][$curPanel]).'<br>';
		if(!@$totalRows=count($_SESSION['orderItems'][$curPanel])){$totalRows=0;}
		if(!$showRows){if(!$showRows=accessData("defOrderRows",$curPanel)){$showRows=6;}}
	}else{
		//otherwise, setup records based on curPanel name
		switch($curPanel){
			default:
											  #error_log("SELECT id FROM `".$curPanel."`".$filterString);
				$totalRows=processDB('queryRowCt',"SELECT id FROM `".$curPanel."`".$filterString);
				if(!$showRows){if(!$showRows=accessData("defRecordRows",$curPanel)){$showRows=8;}}
			break;
		}
	}
	//print $showRows;
	
	//COMMON CODE
	$pageCount=@ceil($totalRows/$showRows);
	$curPage=intval(strip_tags($curPage));
	if(!$curPage){$curPage=1;}
	//now make sure that we really can display the requested curPage - ie if records have been removed, this page may not exist
	if($curPage>1 && $curPage>$pageCount){$curPage=$pageCount;}
	//now figure out where we start to search for records
	$startRow=($curPage*$showRows)-$showRows;
	//print 'curPage='. $curPage; print ' pageCount='.$pageCount;print 'startRow='. $startRow; print ' showRows='.$showRows;
	
	//AREA and TABLE SPECIFIC CODE - retrieve only the showRecords for the current page
	//create a special case for just navigating through a folder full of files - these will always start with _folder__
	if(strpos($curPanel,"_folder__")===0){
		//usort($dirFiles,'isort');
		#natcasesort($dirFiles);
		$showFiles=array_slice($dirFiles,$startRow,$showRows);
	/*}elseif(strstr($_SESSION['curPanel'],'order_submit')){
		//if we are on the order_submit screen, use whatever values we have for the curPanel in the $_SESSION['orderItems'] array, if any
		if(!empty($_SESSION['orderItems'][$curPanel])){
			//print 'in here<br>'.print_r($_SESSION['orderItems'][$curPanel]);
			$showItems=array_slice($_SESSION['orderItems'][$curPanel],$startRow,$showRows);
			#print_r($showItems);
		}*/
	}elseif($xlsOutput){
		//if $xlsOutput ws sent, return all filtered results from the curPanel, not just showRows
		@$result=processDB('query',"SELECT * FROM `".$curPanel."`".$filterString.$sortString);
	}elseif($sortBy=='_clicktrack2'){
		//for clicktrack2 record ordering, first filter all records by the filterString, then order the resulting records by their appearance in the _clicktrack2 table, showing only startrow - showrows
		#error_log('filterString='.$filterString);
		$qry="SELECT ".$curPanel.".*, _clicktrack2.total as hitcount FROM ".$curPanel." LEFT JOIN _clicktrack2 on (_clicktrack2.rowID=".$curPanel.".id AND _clicktrack2.tbl='".$curPanel."') ".
		($filterString?str_replace('`','',str_replace('OR ','OR '.$curPanel.'.',str_replace('AND ','AND '.$curPanel.'.',str_replace('WHERE ','WHERE '.$curPanel.'.',$filterString)))):'').
		" GROUP BY ".$curPanel.".id ORDER BY hitcount ".$sortDir." LIMIT ".$startRow.",".$showRows;
		#error_log($qry);
		@$result=processDB('query',$qry);
	}elseif($sortBy=='_clicktrack'){
		//for clicktrack record ordering, first filter all records by the filterString, then order the resulting records by their appearance in the _clicktrack table, showing only startrow - showrows
		#error_log('filterString='.$filterString);
		$qry="SELECT ".$curPanel.".*, count(_clicktrack.rowID) as hitcount FROM ".$curPanel." LEFT JOIN _clicktrack on (_clicktrack.rowID=".$curPanel.".id AND _clicktrack.tbl='".$curPanel."') ".
		($filterString?str_replace('`','',str_replace('OR ','OR '.$curPanel.'.',str_replace('AND ','AND '.$curPanel.'.',str_replace('WHERE ','WHERE '.$curPanel.'.',$filterString)))):'').
		" GROUP BY ".$curPanel.".id ORDER BY hitcount ".$sortDir." LIMIT ".$startRow.",".$showRows;
		#error_log($qry);
		@$result=processDB('query',$qry);
	}else{
		//otherwise, setup records based on curPanel name
		#switch($curPanel){
		#	default:
				                 #error_log("SELECT * FROM `".$curPanel."`".$filterString.$sortString.' LIMIT '.$startRow.','.$showRows);
				@$result=processDB('query',"SELECT * FROM `".$curPanel."`".$filterString.$sortString.' LIMIT '.$startRow.','.$showRows);
		#	break;
		#}
	}
	//return the hidden sort and showRow variables - NOTE we do this here because not all pages use the pageNav function below, but may still need these values
	//print 'recordCount='.$sortDir.' ';
	$body.='<input type="hidden" name="sortBy" id="sortBy" value="'.$sortBy.'" />';
	$body.='<input type="hidden" name="sortDir" id="sortDir" value="'.$sortDir.'" />';
	$body.='<input type="hidden" name="showRows" id="showRows" value="'.$showRows.'" />';
	return $body;
}


function pageNav(){
	global $navArea, $curPage, $pageCount;
	if($pageCount<=1){
		//if there are no page controls, then add a spacer - NOTE: DO NOT DO THIS HERE ANYMORE!! if needed, this spacer will be added by the individual record display pages
	    //$body.='<p style="margin:5px 0px 5px 0px;padding:5px 0px 5px 0px;">&nbsp;</p>';
	}elseif($pageCount>1){
		//if there is more than one page, add page turn controls here
		//first create a select box for jumping straight to a selected page - the random number is to distinguish the top select from the bottom
		$rand=createID(8);
		$select='';
		$select.='<select name="pageList'.$rand.'" id="pageList'.$rand.'" onChange="top.flipPage(\'pageList'.$rand.'\',\''.$navArea.'\')">';
		//fill the select list with the current number of pages, and select the current page
		for($i=1;$i<=$pageCount;$i++){
			if($i==$curPage){
				$select.='<option selected>'.$i.'</option>';
			}else{
				$select.='<option>'.$i.'</option>';
			}
		}
		$select.='</select>';
	//now set up the actual body content and insert the select list
	  $body.='<div class="pageNav" style="margin:0px;padding:0px 0px 10px 0px;">';
	  if($curPage>1){
		$body.='<a class="bodySmallHot" href="javascript:top.flipPage(\'previous\',\''.$navArea.'\',\''.($curPage-1).'\');">Previous Page</a>';
	  }else{	
		$body.='<a class="bodySmallDisabled" href="#">Previous Page</a>';
	  }
	  $body.='&nbsp; &nbsp;<span class="bodySmallItalic">'.$select.' of '. $pageCount.' pages</span>&nbsp; &nbsp;';
	  if($curPage<$pageCount){
		$body.='<a class="bodySmallHot" href="javascript:top.flipPage(\'next\',\''.$navArea.'\',\''.($curPage+1).'\');">Next Page</a>';
	  }else{	
		$body.='<a class="bodySmallDisabled" href="#">Next Page</a>';
	  }
	  $body.='&nbsp;&nbsp;|&nbsp;&nbsp;<a class="bodySmall'.($pageCount>99?'Disabled':'Hot').'" href="'.($pageCount>99?'#':'javascript:$(\'#filterShowRows\').val(10000);top.filterRecords(\''.$navArea.'\');').'">Show All</a>';
	  $body.='</div>';
	}
	return $body;
}

?>