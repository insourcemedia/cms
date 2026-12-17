<?php
//function for creating filter search options
function prepFilters($filterList,$filterName="",$retInputsOnly=0,$dateRangeOnly=0){
   #if(!is_array($filterList)&&$filterList=='retQueryFilters'){return $queryFilters;}
   global $customProcess;
   $postFilterListProcess=array(); $GLOBALS['filterSelections']=array(); 
   $filterWidth=accessData('panelFilterVariableWidths')?0:(accessData('panelFilterWidths')?accessData('panelFilterWidths'):250); //8-17-24 Orton - assume fixed filter input widths unless explicitly disabled
   $filterWidthSelect=!$filterWidth?0:$filterWidth+9;
	//first make sure there are requested filters to set up
	if(!empty($filterList)){
		//declare globals on variables that are set or used elsewhere
		global $navArea, $curPanel, $newFilters, $useSavedFilters, $filterString, $showRows, $filterShowRows, $xlsOutput, $queryFilters; //2-18-23 TLC HR - put queryFilters in global scope in case it is needed for customization by customFilter or customFilterPost processing 
		$queryFilters=array(); $outputBtns="";$filterHTML=""; $saveSelections=$_SESSION['sitePanels'][$curPanel]['saveFilterSelections'];
		if(!$retInputsOnly){
			$dwnldOpt=0;
			foreach($filterList as $curFilter){if($curFilter['type']=='xlsOutput'){$dwnldOpt=1;break;}}
			$filterHTML.='<table width="100%" border="0" cellpadding="0" cellspacing="0" class="filterPlain"><tr><td align="left">
			<h4 class="filterTitle filterTitleBkgd borderRoundSM handCursor" name="filterOpts" id="filterOpts" onclick="toggleContDiv(\'filters\',\'image\',\'\',\'\',\'\',\'\',300);"><a 
			href="javascript:void(0);" class="filterTitle" style="text-decoration:none;"><img 
			id="" src="/_images/shared/_magnifier2.png" title="Click to show filter options" style="position:relative;top:0px;margin-right:4px;height:18px;width:18px;" align="absmiddle"
			 /><img id="divTogSign_filters" src="/_images/shared/icon_arrowRedSmall_closed.png" style="position:relative;margin-right:5px;top:1px;" /><span style="position:relative;top:1px;">Search'.($dwnldOpt?'/Download':'').' '.$filterName.'</span></a>';
			//if the records are currently being filtered, alert the user
			if($newFilters || $useSavedFilters){$filterHTML.='&nbsp;&nbsp;&nbsp;<span class="filterBoldRed">[Showing&nbsp;Search&nbsp;Results]</span>
			&nbsp;&nbsp;<a href="javascript:void(0);" onclick="top.clearFilter(\''.$navArea.'\');var event = arguments[0] || window.event; event.stopPropagation();" class="filterTitle">Reset Search</a>';}
			//now finish the enclosing div
			$filterHTML.='</h4>
			<div class="filterContainer" name="contDiv_filters" id="contDiv_filters"><div class="filterResource">
			<table width="100%" border="0" cellpadding="0" cellspacing="0"><tr><td>
			<table width="100%" cellpadding="3" cellspacing="0">';
		}
		//now loop through the filterList and set up individual filters
		foreach($filterList as $curFilter){//errorLogArray($curFilter);
			//reset variables
			$curCol=""; $liveValTxt="";
			if($curFilter['column']){$curCol=$curFilter['column'];}
			//if groupCol and itemCol were sent, and column was not, combine groupCol and itemCol to create curCol
			if(($curFilter['groupCol'] && @$curFilter['itemCol']) && !@$curFilter['column']){$curCol=$curFilter['groupCol']."_".$curFilter['itemCol'];}
			//if a specific filter variable was sent, use that, otherwise default to the column name as the filter name
			if($curFilter['filterName']){$curVar='filter__'.$curFilter['filterName'];}
			elseif($curFilter["type"]=='dbSelectRecordRelations'||$curFilter["type"]=='dbSelectRecordRelations2'){$curVar='filter__'.$curFilter['table'];}
			elseif($curFilter["type"]=='dbSelectTableIDs'){$curVar='filter__'.alphaNumOnly($curFilter['checkTable'].$curFilter['checkCol'].($curFilter['checkTable2']?$curFilter['checkTable2'].($curFilter['checkCol2']?$curFilter['checkCol2']:$curFilter['checkCol']):''),0,1,1);}
			else{$curVar='filter__'.$curCol;}
			//declare current variable as a global (this doesn't apply to all situations)
			global $$curVar;
			//setup the filter title -UNLESS the current input is a new button
			if(!$dateRangeOnly && $curFilter["column"]!='newButton'){
				$filterTitle="&nbsp;".$curFilter["title"].":&nbsp;";
				if($curFilter['newSection']){$filterHTML.='<tr><td colspan="2"><div style="border-top:1px dashed #c8c8c8;margin-top:2px;height:2px;width:100%;"></div></td></tr>';}
            $filterHTML.='<tr><td class="filterBold" valign="middle" align="right" width="1" style="white-space:nowrap;">'.$filterTitle.($curFilter['subtitle']?'<div style="font-size:.9em;color:#9f7857;padding-right:5px;">'.$curFilter['subtitle'].'</div>':'').'</td>';
				//process the current filter by type
			}
			//apply any requested select filters
			$selectFilters="";
			if($curFilter["selectFilters"]){
				foreach($curFilter["selectFilters"] as $fCol=>$fValue){
					if($selectFilters){$selectFilters.=" AND ";}else{$selectFilters=" WHERE ";}
					$selectFilters.="`".$fCol."`='".$fValue."'";
				}
			}
			//add any 'approved required' filtering here as well
			if($curFilter["approvedReq"]){
				if($selectFilters){$selectFilters.=" AND ";}else{$selectFilters=" WHERE ";}
				$selectFilters.="`approved`='1'";
			}
			//now create a selectFilters variable where the WHERE is replaced with an AND - for use in queries that already have a WHERE statement
			$selectFilters2=str_replace(' WHERE ',' AND ',$selectFilters);
			//now switch to setup the current filter type
			switch($curFilter["type"]){

			case 'dbUserSelect':
				//return users that meet the specified criteria
				//sample setup: 
				//array('title'=>'Territory','type'=>'dbUsersSelect','column'=>'territory')
				//see if the current variable was sent to this page - signifying which option below (if any) has been selected
				$checkVar=$$curVar;
				$filterSelect='<select name="'.$curVar.'" id="'.$curVar.'"'.($filterWidthSelect?' style="width:'.$filterWidthSelect.'px;"':'').'><option>All</option>';
				//now fetch the data for the select list from the users database
				$search="SELECT DISTINCT `".$curCol."` FROM `_users`".$selectFilters." ORDER BY `".$curCol."` ASC";
				#print $search;exit;
				@$result=processDB('query',$search);
				while(@$row=processDB('assoc',$result)){
					//if the current record set is reflecting any of the possible list selections, signify that here
					if(isset($checkVar) && $checkVar==$row[$curCol]){
						$filterSelect.='<option selected>'.$row[$curCol].'</option>';
                  $liveValTxt=$row[$curCol]; //save live text for use below
						//if we've found a match in the DB with the current filter selection, add it to the filter list
						//note that here the records matches are made with userIDs drawn from the users database.
						$search2="SELECT DISTINCT `userID` FROM `_users` WHERE `".$curCol."`='".$checkVar."'".$selectFilters2;
						//print $search;
						@$result2=processDB('query',$search2);
						@$totalRows=processDB('rowCt',$result2);
						$queryFilters[]="userID IN('";
						$queryPos=count($queryFilters)-1;
						$rowInc=1;
						while(@$row2=processDB('assoc',$result2)){
							if($rowInc==$totalRows){
								$queryFilters[$queryPos].=$row2['userID'];
							}else{
								$queryFilters[$queryPos].=$row2['userID']."','";
							}
							$rowInc++;
						}
						$queryFilters[$queryPos].="')";
					}else{
						$filterSelect.='<option>'.$row[$curCol].'</option>';
					}
				}
				$filterSelect.='</select>';
				//add the html for this filter
				$filterHTML.='<td class="filterBold" valign="middle" align="left" >'.$filterSelect.'</td></tr>';
			break;
				
			case "dbGroupSelect":
				//THIS IS A TWO TIERED PRODUCT SELECT LIST, SHOWING CATEGORIES SORTED WITH THEIR RELATED PRODUCTS
				//sample setup: array('title'=>'Product groupCol/Name','type'=>'dbProdSelect','groupCol'=>'category','itemCol'=>'name','dispCol'=>'name','column'='assocProds')
				$checkVar=$$curVar;
				//encode any special characters in the filter string
				if(isset($checkVar)){
					//fix and encode any special characters in the filter string
					$checkVar=checkSlashes($checkVar,0,0);
				}
				$filterSelect='<select name="'.$curVar.'" id="'.$curVar.'"'.($filterWidthSelect?' style="width:'.$filterWidthSelect.'px;"':'').'><option>All</option>';
				//use checkTable as the DB table to reference, if not sent, use curPanel
				if(!$ckTable=$curFilter['checkTable']){$ckTable=$curPanel;}
				//create a hierarchical dropdown menu for each product groupCol and its associated products
				$query="SELECT DISTINCT `".$curFilter['groupCol']."` FROM `".$ckTable."`".$selectFilters." ORDER BY `".$curFilter['groupCol']."` ASC";
				@$result=processDB('query',$query);
				
				while(@$row=processDB('assoc',$result)){
					//print 'run';
					$filterSelect.='<option style="font-weight:bold;"';
					if(isset($checkVar) && $checkVar==$row[$curFilter['groupCol']]){
						//if we've found a match in the DB with the current filter selection, add it to the filter list
						$filterSelect.=' selected';
						//if $curFilter['checkTable'] was sent, assume this is a relational filter, where the product database are associated with the current database 
						if(@$curFilter['checkTable']){
							$queryFilters[]=$curFilter['column']." LIKE '%".escapeString($checkVar)."%'";
						}else{
							$queryFilters[]=$curFilter['groupCol']."='".escapeString($checkVar)."'";
						}
					}
					$filterSelect.=' value="'.convertToHTML($row[$curFilter['groupCol']]).'">'.$row[$curFilter['groupCol']].'</option>';
					//now fetch all of the items that go with the current group
					$query2="SELECT DISTINCT `".$curFilter['itemCol']."` FROM `".$ckTable."` WHERE `".$curFilter['groupCol']."`='".$row[$curFilter['groupCol']]."'".$selectFilters2." ORDER BY `".$curFilter['itemCol']."` ASC";
					//if a dispCol argument was sent, then alter the query string to include that data as well
					if($curFilter['dispCol']){$query2=str_replace('DISTINCT','DISTINCT `'.$curFilter['dispCol'].'`,',$query2);}
					//check approved column if requested (NOTE in this case we do this here since there is already WHERE conditions in this query, so the selectFilters string is not correctly formatted)
					if($curFilter["approvedReq"]){$query2=str_replace(" ORDER"," AND `approved`='1' ORDER",$query2);}
					@$result2=processDB('query',$query2);
					while(@$row2=processDB('assoc',$result2)){
						$filterSelect.='<option';
						if(isset($checkVar) && $checkVar==$row[$curFilter['groupCol']]."|".$row2[$curFilter['itemCol']]){
							//if we've found a match in the DB with the current filter selection, add it to the filter list
							$filterSelect.=' selected';
                     #$liveValTxt='checked'; NOT IMPLEMENTED HERE CURRENTLY //save live val for use below
							//if $curFilter['checkTable'] was sent, assume this is a relational filter, where the checkTable is associated with the current table 
							if(@$curFilter['checkTable']){
								$queryFilters[]=$curFilter['column']." LIKE '%".escapeString($checkVar)."%'";
							}else{
								$checkVar=explode('|',$checkVar);
								$queryFilters[]=$curFilter['groupCol']."='".escapeString($checkVar[0])."' AND ".$curFilter['itemCol']."='".escapeString($checkVar[1])."'";
							}
						}
						$filterSelect.=' value="'.convertToHTML($row[$curFilter['groupCol']]."|".$row2[$curFilter['itemCol']]).'">&nbsp;&#8226;&nbsp;';
						//use the disCol argument for display if requested, otherwise use the itemCol argument
						if($curFilter['dispCol']){$filterSelect.=$row2[$curFilter['dispCol']];}else{$filterSelect.=$row2[$curFilter['itemCol']];}
						$filterSelect.='</option>';
					}
				}
				//print $queryFilters[count($queryFilters)-1];
				$filterSelect.='</select>';
				//add the html for this filter
				$filterHTML.='<td class="filterBold" valign="middle" align="left">'.$filterSelect.'</td></tr>';
			break;
				
			case 'dbFilter': //setup for estore transaction script - to select pmtStatus == sale, auth or nocharge
				$checkVar=$$curVar; 
				#error_log($checkVar);
				if(isset($checkVar)){$queryFilters[]=checkSlashes($curFilter["filterVal"],0,0);}
				$filterSelect='<input type="checkbox" value="1" name="'.$curVar.'" id="'.$curVar.'"'.(isset($checkVar)?' checked':'').' />';
            if(isset($checkVar)){$liveValTxt='checked';} //save live val for use below
				//add the html for this filter
				$filterHTML.='<td class="filterBold" valign="middle" align="left" >'.$filterSelect.'</td></tr>';
			break;
			
         ## TLC HR - custom filter or custom filter post filtering is setup in dbSelect filter type ##
			case 'dbSelect':
			case 'dbSelectByResCt':
				//sample setup: 
				//array('title'=>'Division Name','type'=>'dbSelect','column'=>'name')
				//see if the current variable was sent to this page - signifying which option below (if any) has been selected
				$checkVar=$$curVar;
				//set the query for this search if it is set, even if this particular entry does not appear in the database
				if(isset($checkVar) && $checkVar!='All'){
					//fix and encode any special characters in the filter string
					$checkVar=checkSlashes($checkVar,0,0);
               //remove count if this is a dbSelectByResCt
					if($curFilter["type"]=='dbSelectByResCt'){$resCtPieces=explode('[',$checkVar); $checkVar=$resCtPieces[0];}
					//convert 1 and 0 to yes and no if this is a boolean select list
					if($curFilter['boolean']==1){if($checkVar=="Yes"){$checkVar='1';}else{$checkVar='0';}}
					//1-13-23 TLCHR personnel checklist items - ability for a custom filter select list to also create a custom filter query entry if selected - the customFilterSetup value should be an entry in the recordsDisplay function of the current panel
               if($curFilter["customFilterPostAdditional"]){$postFilterListProcess[]=$curFilter["customFilterPostAdditional"];}//2-18-23 TLC HR - add additional filter processing in addition to normal processing here  
               if($curFilter["customFilterPost"]){//this will be processed below after standard filters are all added to queryFilters array
                  $postFilterListProcess[]=$curFilter["customFilterPost"];
               }elseif($curFilter["customFilter"]){
                  if($addFilter=$customProcess?customRecordsDisplay($curFilter["customFilter"]):recordsDisplay($curFilter["customFilter"])){$queryFilters[]=$addFilter;}
               }elseif(isset($curFilter['customPrefix'])||isset($curFilter['customSuffix'])){ //add the current filter selection to the filter list - if CSV, use 'LIKE'
						$queryFilters[]="`".$curCol."` LIKE '%".(isset($curFilter['customPrefix'])?$curFilter['customPrefix']:'').escapeString($checkVar).(isset($curFilter['customSuffix'])?$curFilter['customSuffix']:'')."%'";
					}elseif($curFilter['assoc'] && $curFilter['selectList']){
						$queryFilters[]="(`".$curCol."`='".escapeString($checkVar)."' OR `".$curCol."` LIKE '".escapeString($checkVar)."~%' OR `".$curCol."` LIKE '%~".escapeString($checkVar)."~%' OR `".$curCol."` LIKE '%~".escapeString($checkVar)."')";
					}elseif($curFilter['assoc']){
						$queryFilters[]="(`".$curCol."` LIKE '%|".escapeString($checkVar)."' OR `".$curCol."` LIKE '%|".escapeString($checkVar)."~%')";
					}elseif($curFilter['csv']){
						//if a delimiter was provided, use it, otherwise assume commas
						$delimiter=$curFilter['csvDelimiter']?$curFilter['csvDelimiter']:',';
						$ckVal=escapeString($checkVar);
						$queryFilters[]="(`".$curCol."`='".$ckVal."' OR `".$curCol."` LIKE '".$ckVal.$delimiter."%' OR `".$curCol."` LIKE '%".$delimiter.$ckVal."' OR `".$curCol."` LIKE '%".$delimiter.$ckVal.$delimiter."%')";
						#$queryFilters[]="`".$curCol."` LIKE '%".escapeString($checkVar)."%'";
					}elseif($checkVar=="_EMPTY_"){
						#if checkVar=_EMPTY_ then we WANT to display any rows in which the current column is empty
                  $exp=$_REQUEST[$curCol.'_exception']; //2-24-23 TLC HR - to retain newly account associated application submission
						$queryFilters[]=($exp?'(':'')."`".$curCol."`=''".($exp?" OR `".$curCol."`='".escapeString(checkSlashes($exp))."')":'');
					}else{
						if($curFilter['encryptKey']){
							//if an encryptKey was passed, use it to encrypt the passed value for database seaching
							$queryFilters[]="`".$curCol."`='".escapeString(encryptData($curFilter['encryptKey'],$checkVar,1))."'";
							//setup boolean type filtering for whether or not the current column has any content
						}elseif($curFilter['boolean']==1 && $curFilter['hasContent']==1){
							if($checkVar=='1'){$queryFilters[]="(`".$curCol."`!='' AND `".$curCol."`!='0')";}
							elseif($checkVar=='0'){$queryFilters[]="`".$curCol."`=''";}
						}else{
							//if __hasContent__ was sent, filter for this column having any data vs being empty
							$queryFilters[]="`".$curCol."`".($curFilter['hasContent']==1&&$checkVar=='__hasContent__'?"!=''":"='".escapeString($curFilter['customStringRemove']?str_replace($curFilter['customStringRemove'],'',$checkVar):$checkVar)."'");
						}
					}
				}
				//CREATE HTML FOR DISPLAY
				if(!$xlsOutput||$saveSelections){#error_log('here: '.$curVar);
					$showList=array();
					//reconstitute the original checkVar value if it was altered by a dbSelectByResCt search type
					if($curFilter["type"]=='dbSelectByResCt' && !empty($resCtPieces)){$checkVar=implode('[',$resCtPieces);}
					$filterSelect='<select name="'.$curVar.'" id="'.$curVar.'"'.(!$curFilter['boolean']&&$filterWidthSelect?' style="width:'.$filterWidthSelect.'px;"':'').
               ($curFilter['onchange']?' onchange="'.$curFilter['onchange'].'"':'').'><option value="All">All</option>';
					if($curFilter['boolean']!=1 && $curFilter['hasContent']==1){
                  $filterSelect.='<option value="__hasContent__"'.($checkVar=='__hasContent__'?' selected':'').'>All '.$curFilter['title'].'s</option>';
                  if($checkVar=='__hasContent__'){$liveValTxt='All '.$curFilter['title'].'s';}
               }
					if($curFilter['boolean']!=1 && $curFilter['noContent']==1){
                  $filterSelect.='<option value="__EMPTY__"'.($checkVar=='__EMPTY__'?' selected':'').'>No '.$curFilter['title'].'s</option>';
                  if($checkVar=='__EMPTY__'){$liveValTxt='No '.$curFilter['title'].'s';}
               }
					//convert 1 and 0 to yes and no if this is a boolean select list
					if($curFilter['boolean']==1){
						if(!isset($checkVar) || $checkVar=='All'){
							$filterSelect.='<option value="Yes">Yes</option><option value="No">No</option>';
						}elseif(isset($checkVar) && $checkVar=='1'){$liveValTxt='Yes';
							$filterSelect.='<option value="Yes" selected>Yes</option><option value="No">No</option>';
						}elseif(isset($checkVar) && $checkVar=='0'){$liveValTxt='No';
							$filterSelect.='<option value="Yes">Yes</option><option value="No" selected>No</option>';
						}
					}elseif($curFilter['selectList']){#error_log('here 1: '.$curVar);
						//if a select list was sent, simply set showList=selectList
						if(is_array($curFilter['selectList'])){
							$showList=$curFilter['selectList'];
						}else{
							$showList=selectLists("",$curFilter['selectList'],"","retarray",0,"","",0); $curFilter['sort']=0;
						}
					}elseif(($curFilter['assoc'] || $curFilter['showAll'] || $curFilter['showUsed'] /*|| $curFilter['checkTable']=='_categories'*/) && $curFilter['checkTable'] && $curFilter['checkCol'] && $curFilter['dispCol']){
						$altQ="SELECT `".(is_array($curFilter['dispCol'])?implode("`,`",$curFilter['dispCol']):$curFilter['dispCol'])."`,`".$curFilter['checkCol']."` ".
                  ($curFilter['checkTable']=='_categories'?",`subcat` ".(!empty($curFilter['showCatToggleTitles'])?",`toggle`,`toggle2` ":''):'').
						"FROM `".$curFilter['checkTable']."`".(!empty($curFilter['condCol'])&&!empty($curFilter['condVal'])?" WHERE `".$curFilter['condCol']."`='".$curFilter['condVal']."'":"");
						if($curFilter['checkTableOrderBy'] && $curFilter['checkTableOrderDir']){$altQ.=" ORDER BY `".$curFilter['checkTableOrderBy']."` ".$curFilter['checkTableOrderDir'];}
						else{$altQ.=" ORDER BY `".(is_array($curFilter['dispCol'])?$curFilter['dispCol'][count($curFilter['dispCol'])-1]:$curFilter['dispCol'])."` ASC";}
						#error_log($altQ);
						if($curFilter['showUsed']){
							$usedIDs=processDB("queryAssoc","SELECT GROUP_CONCAT(DISTINCT `".$curCol."`) AS usedIDs FROM `".$curPanel."`".$selectFilters.
                     ($selectFilters?" AND ":" WHERE ")."`".$curCol."`!='' ORDER BY `".$curCol."`".($curFilter['checkTableOrderAsInt']?"+0":"")." ASC");
							$usedIDs=$usedIDs&&$usedIDs['usedIDs']?explode(",",$usedIDs['usedIDs']):array();
						}
						$resAlt=processDB('query',$altQ);
						while($rowAlt=processDB('assoc',$resAlt)){
                     $dispTxt="";
                     $dispCols=is_array($curFilter['dispCol'])?$curFilter['dispCol']:array($curFilter['dispCol']);
                     foreach($dispCols as $dispCol){$dispTxt.=($dispTxt?' ':'').$rowAlt[$dispCol];}
							if($dispTxt && !in_array($dispTxt,$showList) &&(!$curFilter['showUsed'] || in_array($rowAlt[$curFilter['checkCol']],$usedIDs))){
                        if($curFilter['checkTable']=='_categories'){
                           if($rowAlt['subcat']){$dispTxt='&nbsp;&#x203a;&nbsp;'.$dispTxt;}
                           if(!empty($curFilter['showCatToggleTitles'])){//3-25-26 - Inspire
                              $tog=[];
                              if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle']) && !empty($rowAlt['toggle'])){$tog[]=$_SESSION['sitePanels'][$curPanel]['catToggle'];}
                              if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle2']) && !empty($rowAlt['toggle2'])){$tog[]=$_SESSION['sitePanels'][$curPanel]['catToggle2'];}
                              if(!empty($tog)){
                                 $dispTxt.='&nbsp;('.implode('&nbsp;&amp;&nbsp;',$tog).')';
                              }
                           }
                        }

                        $showList[$rowAlt[$curFilter['checkCol']]." "]=$dispTxt;
                     }
						}
					}else{#error_log('here 3: '.$curVar);
						//never show empty options in the select list
						if($curFilter["type"]=='dbSelectByResCt'){
							$query="SELECT N.`".$curCol."`, COUNT(N.`".$curCol."`) AS `resCt` FROM `".$curPanel."` AS N ".$selectFilters.($selectFilters?" AND ":" WHERE ")."`".$curCol."`!='' GROUP BY N.`".$curCol."` ORDER BY `resCt` DESC";
						}else{
							$query="SELECT DISTINCT `".$curCol."` FROM `".$curPanel."`".$selectFilters.($selectFilters?" AND ":" WHERE ")."`".$curCol."`!='' ORDER BY `".$curCol."`".($curFilter['checkTableOrderAsInt']?"+0":"")." ASC"; #error_log($query);
						}
						//print $search;
						#error_log($query);
						@$result=processDB('query',$query); $resColData=array(); $resRows=array();
						if($curFilter['checkDB']){processDB('selectDB',$curFilter['checkDB']);} //switch DB if requested
						while($row=processDB('assoc',$result)){$resRows[]=$row; $resColData[]=$row[$curCol];}

                  if(@$curFilter['checkTable'] && $curFilter['checkCol'] && @$curFilter['dispCol']){
                     //if checkTable, checkCol and dispCol values were sent, this indicates that the curCol value is a reference ID to the dispValue in the checkTable
                     //so use the curCol as the hidden select option value, and the dispCol result from the checkTable as the visible title of the option
                     #$altQ="SELECT `".$curFilter['dispCol']."` ".($curFilter['checkTable']=='_categories'?",`subcat` ":'')."FROM `".$curFilter['checkTable']."` WHERE `".$curFilter['checkCol']."`='".$row[$curCol]."'";
                     $altQ="SELECT `".$curFilter['checkCol']."`,`".(is_array($curFilter['dispCol'])?implode("`,`",$curFilter['dispCol']):$curFilter['dispCol'])."` ".#($curFilter['checkTable']=='_categories'?",`subcat` ":'').
                     ($curFilter['checkTable']=='_categories'?",`subcat` ".(!empty($curFilter['showCatToggleTitles'])?",`toggle`,`toggle2` ":''):'').
                     "FROM `".$curFilter['checkTable']."` WHERE `".$curFilter['checkCol']."` IN ('".implode("','",$resColData)."')";#$curFilter['checkCol']."`='".$row[$curCol]."'";
                     if($curFilter['checkTableOrderBy'] && $curFilter['checkTableOrderDir']){$altQ.=" ORDER BY `".$curFilter['checkTableOrderBy']."`"." ".$curFilter['checkTableOrderDir'];}
                     #error_log($altQ);
                     $resAlt=processDB('query',$altQ);
                     while($rowAlt=processDB('assoc',$resAlt)){
                        $dispTxt="";
                        $dispCols=is_array($curFilter['dispCol'])?$curFilter['dispCol']:array($curFilter['dispCol']);
                        foreach($dispCols as $dispCol){$dispTxt.=($dispTxt?' ':'').$rowAlt[$dispCol];} #error_log($rowAlt[$curFilter['checkCol']].' -- '.$dispTxt);
                        if($curFilter['checkTable']=='_categories'){
                           if($rowAlt['subcat']){$dispTxt='&nbsp;&#x203a;&nbsp;'.$dispTxt;}
                           if(!empty($curFilter['showCatToggleTitles'])){//3-25-26 - Inspire
                              $tog=[];
                              if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle']) && !empty($rowAlt['toggle'])){$tog[]=$_SESSION['sitePanels'][$curPanel]['catToggle'];}
                              if(!empty($_SESSION['sitePanels'][$curPanel]['catToggle2']) && !empty($rowAlt['toggle2'])){$tog[]=$_SESSION['sitePanels'][$curPanel]['catToggle2'];}
                              if(!empty($tog)){
                                 $dispTxt.='&nbsp;('.implode('&nbsp;&amp;&nbsp;',$tog).')';
                              }
                           }
                        }
                        if($dispTxt && !in_array($dispTxt,$showList)){$showList[$rowAlt[$curFilter['checkCol']]." "]=$dispTxt;}
                        #if($dispTxt && !in_array($dispTxt,$showList)){$showList[$row[$curCol]." "]=($curFilter['checkTable']=='_categories'&&$rowAlt['subcat']?'&nbsp;&#x203a;&nbsp;':'').$dispTxt;}
                     }
                  }else{
                     foreach($resRows as $row){
                        //if csv, break up the select list further here
                        if($curFilter['csv']){
                           if(@$curFilter['csvDelimiter']){$csvDelimiter=$curFilter['csvDelimiter'];}else{$csvDelimiter=',';}
                           $csvVals=explode($csvDelimiter,$row[$curCol]);
                           foreach($csvVals as $curVal){
                              $curVal=trim($curVal);
                              if($curVal!="" && !in_array($curVal,$showList)){$showList[]=$curVal;}
                           }
                        }else{
                           //if not csv or cellRefID, just add the the showList
                           $showList[]=$row[$curCol].($curFilter["type"]=='dbSelectByResCt'?' ['.$row['resCt'].']':'');
                        }
                     }
                  }
						
						//if this was a CSV field and check table was provided, convert the values from the field into values from the check table
						if($curFilter['csv'] && @$curFilter['checkTable'] && $curFilter['checkCol'] && @$curFilter['dispCol']){
							$keyList=$showList; $showList=array();
							foreach($keyList as $curVal){
								//so use the curCol as the hidden select option value, and the dispCol result from the checkTable as the visible title of the option
								#$resAlt=processDB('query',"SELECT `".$curFilter['dispCol']."` FROM `".$curFilter['checkTable']."` WHERE `".$curFilter['checkCol']."`='".$curVal."'");
								$resAlt=processDB('query',"SELECT `".(is_array($curFilter['dispCol'])?implode("`,`",$curFilter['dispCol']):$curFilter['dispCol'])."` FROM `".$curFilter['checkTable']."` WHERE `".$curFilter['checkCol']."`='".$curVal."'");
								while($rowAlt=processDB('assoc',$resAlt)){
                           $dispTxt="";
                           $dispCols=is_array($curFilter['dispCol'])?$curFilter['dispCol']:array($curFilter['dispCol']);
                           foreach($dispCols as $dispCol){$dispTxt.=($dispTxt?' ':'').$rowAlt[$dispCol];}
									//make sure the key is a string, as integer values will be ignored
									#if(@$rowAlt[$curFilter['dispCol']] && !in_array($rowAlt[$curFilter['dispCol']],$showList)){$showList[$curVal." "]=$rowAlt[$curFilter['dispCol']];}
									if(@$rowAlt[$curFilter['dispCol']] && !in_array($rowAlt[$curFilter['dispCol']],$showList)){$showList[$curVal." "]=$rowAlt[$curFilter['dispCol']];}
								}
							}
						}
						//switch DB back if needed
						if($curFilter['checkDB']){
							$dbNm=$_SESSION['sitePanels'][$curPanel]['altDB']?($_SESSION['sitePanels'][$curPanel]['altDB']['DBname']?$_SESSION['sitePanels'][$curPanel]['altDB']['DBname']:$_SESSION['sitePanels'][$curPanel]['altDB'][3]):accessData('DBname');
							processDB('selectDB',$dbNm);
						}
					}
					//if count($showList)>0, create the final select list here
					if(count($showList)>0){
						//sort the list if requested - use different sort techniques for associative and regular arrays
						if($curFilter['sort']){
							$showKeys=array_keys($showList);
							//if(is_int($showKeys[0])){sort($showList);}else{asort($showList);}
							if(is_int($showKeys[0])){natcasesort($showList);}else{asort($showList,(SORT_NATURAL | SORT_FLAG_CASE));}
						}
						foreach($showList as $curKey => $curVal){
							//setup key option value - if key is an integer, use the current value as the key
							$curKey=(!is_int($curKey)?trim($curKey):$curVal);
							//switch key and value placements if requested
							$optKey=$curFilter['reverseKeyVals']?$curVal:$curKey;
							$optVal=$curFilter['reverseKeyVals']?$curKey:$curVal;
							//if an encryptKey was passed, then decode the value before placing it in the select list
							if($curFilter['encryptKey']){$optVal=decryptData($curFilter['encryptKey'],$optVal);}
							//if the basename value was sent, only display the basename of the database string
							if($curFilter['basename']==1){$optVal=basename($optVal);}
							//if the noExt value was sent, remove the file extension from the string
							if($curFilter['noExt']==1){$optVal=removeExt($optVal,1,0);}
							if($curFilter['strRemove']){$optVal=str_replace($curFilter['strRemove'],'',$optVal);}
							//setup the filter options - check for previously selected options
							$filterSelect.='<option value="'.(convertToHTML($optKey)).'"';
							if(isset($checkVar) && $checkVar==$optKey){$filterSelect.=' selected';$liveValTxt=$optVal;}
							$filterSelect.=' >'.$optVal.'</option>';
						}
					}
               //4-21-23 TLC HR - custom additional options at end of list
               if($curFilter['suffixOpts']){
                  foreach($curFilter['suffixOpts'] as $sOpt){
                     $filterSelect.='<option value="'.$sOpt.'"'.(isset($checkVar) && $checkVar==$sOpt?' selected':'').'>'.$sOpt.'</option>';
                     if(isset($checkVar) && $checkVar==$sOpt){$liveValTxt=$sOpt;}
                  }
               }
					
					$filterSelect.='</select>';
					//add the html for this filter
					$filterHTML.='<td class="filterBold" valign="middle" align="left" >'.$filterSelect.'</td></tr>';
				}
			break;
			
			case 'dbSelectTableIDs': //setup for MAS registrations - 12/18/17
				$checkVar=$$curVar; $opSelected="";
				if(isset($checkVar) && $checkVar!='All'){
					$checkVar=explode(',',checkSlashes($checkVar,0,0));
					$opSelected=array_shift($checkVar); //remove the select list name value that was prepended to the list of associated IDs
					$checkVar=implode(',',$checkVar);#error_log('opSelected: '.$opSelected.', '.$curVar.'_selected_op');
					$GLOBALS[$curVar.'_selected_op']=$opSelected; //save the actual column name that was selected for possible use in custom xls filter scripts - setup for MAS registrations 12-18-17
					#error_log("`".$curCol."` IN (".escapeString($checkVar).")");
					$queryFilters[]="`".$curCol."` IN (".escapeString($checkVar).")";
				}
				//CREATE HTML FOR DISPLAY
				if(!$xlsOutput||$saveSelections){ 
					#error_log('dbSelectTableIDs - not XLS output');
					$selOpts=array(); $selOptsHTML=""; $optCol='col'.($curFilter['checkTable2']?'2':'1'); $idCol='id1';
					$selQ="SELECT ".$curFilter['checkTable'].".id AS id1,".$curFilter['checkTable'].'.'.$curFilter['checkCol']." AS col1".
					($curFilter['checkTable2']?','.$curFilter['checkTable2'].".id AS id2,".$curFilter['checkTable2'].'.'.($curFilter['checkCol2']?$curFilter['checkCol2']:$curFilter['checkCol'])." AS col2":'').
					" FROM ".$curFilter['checkTable'].($curFilter['checkTable2']?' JOIN '.$curFilter['checkTable2']:'').
					($curFilter['approvedReq']||$curFilter['checkTable2']?" WHERE ":'').
					($curFilter['checkTable2']?$curFilter['checkTable2'].".id=".$curFilter['checkTable'].'.'.($curFilter['checkCol']):'').
					($curFilter['approvedReq']&&$curFilter['checkTable2']?" AND ":'').
					($curFilter['approvedReq']?$curFilter['checkTable'].".approved='1'".($curFilter['checkTable2']?" AND ".$curFilter['checkTable'].".approved='1'":''):'');
					#error_log($selQ);
					$ckRes=processDB('query',$selQ);
					while($ckRow=processDB('assoc',$ckRes)){
						$optTitle=!$curFilter['boolean']?ucwords($ckRow[$optCol]):($ckRow[$optCol]==1?'Yes':'No');
						if(!$selOpts[$optTitle]){$selOpts[$optTitle]=array();}
						$selOpts[$optTitle][]=$ckRow[$idCol];
					}
					if($curFilter['boolean']){krsort($selOpts,SORT_STRING);}else{ksort($selOpts,SORT_STRING);}
					if(count($selOpts)>0){
						foreach($selOpts as $op => $ids){#error_log($op.': '.count($ids));
							$opIDs=implode(',',$ids);
							#$selOptsHTML.='<option value="'.$opIDs.'"'.($checkVar==$opIDs?' selected':'').'>'.$op.'</option>';
							$selOptsHTML.='<option value="'.str_replace(',','',$op).','.$opIDs.'"'.($opSelected && $opSelected==$op?' selected':'').'>'.$op.'</option>';
                     if($opSelected && $opSelected==$op){$liveValTxt=$op;} //save live val for use below
						}
					}
					$filterSelect='<select name="'.$curVar.'" id="'.$curVar.'"'.(!$curFilter['boolean']&&$filterWidthSelect?' style="width:'.$filterWidthSelect.'px;"':'').'><option value="All">All</option>'.$selOptsHTML.'</select>';
					//add the html for this filter
					$filterHTML.='<td class="filterBold" valign="middle" align="left">'.$filterSelect.'</td></tr>';
				}
			break;
			
			#$returnData[]=array('title'=>'Course Instructors','type'=>'dbSelectRecordRelations','table'=>'_usracts'); //the rest of the needed setup data for this will be pulled from the $relData array setup at the top of this script 
			case 'dbSelectRecordRelations': //setup for MAS instructors & events setup - 8/30/18 - ABANDONED NOW FOR BETTER dbSelectRecordRelations2 PROCESS BELOW, kept for backward compatability
				global $relData; #$relData=array('_usracts'=>array('ttl'=>'Course Instructors','rel'=>array(),'src'=>array(),'cols'=>array('firstName','lastName'),'filters'=>array("MNRI_Instructor='1'"),'order'=>'firstName ASC','tablePos'=>2));
				if($relData && $relData[$curFilter['table']]){
					$checkVar=$$curVar; $opSelected=""; 
					if(isset($checkVar) && $checkVar!='All'){
						$checkVar=explode(',',checkSlashes($checkVar,0,0));
						$opSelected=array_shift($checkVar); //remove the select list name value that was prepended to the list of associated IDs
						$checkVar=implode(',',$checkVar);#error_log('opSelected: '.$opSelected.', '.$curVar.'_selected_op');
						$GLOBALS[$curVar.'_selected_op']=$opSelected; //save the actual column name that was selected for possible use in custom xls filter scripts - setup for MAS registrations 12-18-17
						$queryFilters[]="`id` IN (".escapeString($checkVar).")"; //_table_relation searches are always based on record IDs 
					}
					//CREATE HTML FOR DISPLAY
					if(!$xlsOutput||$saveSelections){ #error_log('dbSelectRecordRelations - not XLS output');
						$selOpts=array(); $selOptsHTML=""; 
						//create a select list of all specified table records in the record_relations table, and the record IDs they are associated with in the current table
                  processDB('query',"SET SESSION group_concat_max_len=4096");
						$tblCols=array(); foreach($relData[$curFilter['table']]['cols'] as $relCol){$tblCols[]=$curFilter['table'].'.'.$relCol;} $ckTblPos=$relData[$curFilter['table']]['tablePos']; $myTblPos=$ckTblPos==1?2:1;
						$selQ="SELECT ".implode(", ",$tblCols).", GROUP_CONCAT(_table_relations.row".$myTblPos.") AS filterIDs FROM ".$curFilter['table']." JOIN _table_relations ON _table_relations.row".$ckTblPos."=".$curFilter['table'].".id ".
						"WHERE _table_relations.tbl".$myTblPos."='".$curPanel."' AND _table_relations.tbl".$ckTblPos."='".$curFilter['table']."' GROUP BY _table_relations.row".$ckTblPos.($relData[$curFilter['table']]['order']?" ORDER BY ".$relData[$curFilter['table']]['order']:''); 
						#error_log($selQ);
						$ckRes=processDB('query',$selQ);
						while($ckRow=processDB('assoc',$ckRes)){
							$optTitle=""; foreach($relData[$curFilter['table']]['cols'] as $relCol){$optTitle.=($optTitle?" ":"").($relCol=='date'?date("n/j/y",$ckRow[$relCol]).' -':$ckRow[$relCol]);}
							$selOpts[$optTitle]=$ckRow['filterIDs'];
						}
						if(count($selOpts)>0){
							if(!$relData[$curFilter['table']]['order']){ksort($selOpts,SORT_STRING);}
							foreach($selOpts as $op => $ids){ //prepend the op name in case there are multiple select options with the same ID list
								$selOptsHTML.='<option value="'.str_replace(',','',$op).','.$ids.'"'.($opSelected && str_replace(',','',$opSelected)==str_replace(',','',$op)?' selected':'').'>'.$op.'</option>';
                        if($opSelected && str_replace(',','',$opSelected)==str_replace(',','',$op)){$liveValTxt=$op;} //save live val for use below
						
							}
						}
						$filterSelect='<select name="'.$curVar.'" id="'.$curVar.'"'.($filterWidthSelect?' style="width:'.$filterWidthSelect.'px;"':'').'><option value="All">All</option>'.$selOptsHTML.'</select>';
						//add the html for this filter
						$filterHTML.='<td class="filterBold" valign="middle" align="left">'.$filterSelect.'</td></tr>';
					}
				}
			break;
			
			case 'dbSelectRecordRelations2': //2-3-21 setup for NO PAIN MN - SIMPLER version of setup above that DOES NOT attempt to include ALL related IDs in the select HTML options (could be HUGE) and also includes ALL records from related table, even if no match exists in current table
				global $relData;
				//return select options that reflect record_relations table entries for this table
				//see if the current variable was sent to this page - signifying which option below (if any) has been selected
				$checkVar=$$curVar; #error_log('checkVar: '.$checkVar);
				$filterSelect='<select name="'.$curVar.'" id="'.$curVar.'"'.($filterWidthSelect?' style="width:'.$filterWidthSelect.'px;"':'').'><option>All</option>';
				$ckArr=$relData[$curFilter['table']];
				foreach($ckArr['src'] as $relKey => $relItm){
					$itmTitle=""; foreach($ckArr['cols'] as $relCol){$itmTitle.=($itmTitle?($ckArr['colDivider']?$ckArr['colDivider']:" "):"").$relItm[$relCol];}
					$itmSelected=isset($checkVar) && $checkVar==$relKey?1:0;
					$filterSelect.='<option value="'.$relKey.'"'.($itmSelected?' selected':'').'>'.$itmTitle.'</option>';
               if($itmSelected){ #error_log('selected val: '.$relKey);
                  $liveValTxt=$itmTitle;//save live val for use below
						$relAssocTablePos=$ckArr['tablePos']; $relPanelTablePos=$relAssocTablePos==1?2:1; 
                  #processDB('query',"SET SESSION group_concat_max_len=2192");
						#$relIDs=processDB('queryAssoc',"SELECT GROUP_CONCAT(`row".$relPanelTablePos."`) AS `recIDs` FROM `_table_relations` WHERE `tbl".$relPanelTablePos."`='".$curPanel."' AND `row".$relAssocTablePos."`='".intval(substr($relKey,1))."'");
						#$queryFilters[]="`id` IN(".$relIDs['recIDs'].")";
                  //5-1-25 - UPDATED to remove secondary query to return a ridiculous list of record IDs
                  $queryFilters[]="(SELECT COUNT(r.id) AS rCt FROM _table_relations AS r WHERE r.tbl".$relPanelTablePos."='".$curPanel."' AND r.row".$relPanelTablePos."=".$curPanel.".id AND r.tbl".$relAssocTablePos."='".$curFilter['table']."' AND r.row".$relAssocTablePos."=".intval(substr($relKey,1)).")!=0";
					}
				}
				$filterSelect.='</select>';
				//add the html for this filter
				$filterHTML.='<td class="filterBold" valign="middle" align="left" >'.$filterSelect.'</td></tr>';
			break;
				
			case "dbBoolColSelect":
				//sample setup: 
				//array('title'=>'Menu Part','type'=>'dbColumnSelect','columns'=>array('breakfast','salad','sandwich','appetizer','entree'));
				//see if the current variable was sent to this page - signifying which option below (if any) has been selected
				$checkVar=$$curVar;
				//set the query for this search if it is set, even if this particular entry does not appear in the database
				if(isset($checkVar) && $checkVar!='All'){
					//fix and encode any special characters in the filter string
					$checkVar=checkSlashes($checkVar,0,0);
					$queryFilters[]="`".$checkVar."`='1'";
				}
				//CREATE HTML FOR DISPLAY
				if(!$xlsOutput||$saveSelections){
					$showList=array();
					$filterSelect='<select name="'.$curVar.'" id="'.$curVar.'"><option>All</option>';
					//if count($curFilter['columns']>0, create the final select list here
					if(count($curFilter['columns'])>0){
						foreach($curFilter['columns'] as $curName=>$curCol){
							$filterSelect.='<option value="'.convertToHTML($curCol).'"'.(isset($checkVar) && $checkVar==$curCol?' selected':'').' >'.$curName.'</option>';
                     if(isset($checkVar) && $checkVar==$curCol){$liveValTxt=$checkVar;} //save live val for use below
						}
					}
					$filterSelect.='</select>';
					//add the html for this filter
					$filterHTML.='<td class="filterBold" valign="middle" align="left" >'.$filterSelect.'</td></tr>';
				}
			break;
				
			case "dbDateSpan":
         case "presetDateSpan":
         case "customDateSpan":
				//reset variables
				$dateList=array();
				$dateVars=array('month'=>'n','day'=>'j','year'=>'Y');
				//first setup default start and end dates based on today
				foreach($dateVars as $name => $code){
					for($i=1;$i<=2;$i++){$dateList[$name.$i]=intval(date($code));}
				}
				//now look for start and end dates based on DB records - DONT look at zero starting dates!
				if($selectFilters){$selectFilters.=" AND ";}else{$selectFilters=" WHERE ";}
				//10-25-24 WWPFR - preset custom date span provided in filter
            if($curFilter["type"]=="presetDateSpan"){
               foreach($dateVars as $name => $code){
                  $dateList[$name.'1']=intval(date($code,$curFilter["startDate"]));
                  $dateList[$name.'2']=intval(date($code,$curFilter["endDate"]));
               }
               #errorLogArray($dateList);
            //if this is a custom datespan, generate the select query using the custom script
				}elseif($curFilter["type"]=="customDateSpan"){
					$filterStep='input'; include($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_custom_record_filters.php');
				}else{
					$selectFilters.="`".$curCol."`!='".($curFilter["isInt"]?"0":"0000-00-00 00:00:00")."'";
					@$query="SELECT `".$curCol."` FROM `".$curPanel."`".$selectFilters." ORDER BY `".$curCol."` ASC LIMIT 1";
					@$startResult=processDB('query',$query);
					@$query2="SELECT `".$curCol."` FROM `".$curPanel."`".$selectFilters." ORDER BY `".$curCol."` DESC LIMIT 1";
					@$endResult=processDB('query',$query2);
					//NOTE - if a startDate is returned, an endDate will be as well
					if(@processDB('rowCt',$startResult)>0){
						@$startRow=processDB('assoc',$startResult);
						foreach($dateVars as $name => $code){$dateList[$name.'1']=intval(date($code,($curFilter["isInt"]?@$startRow[$curCol]:strtotime(@$startRow[$curCol]))));}
						@$endRow=processDB('assoc',$endResult);
						foreach($dateVars as $name => $code){$dateList[$name.'2']=intval(date($code,($curFilter["isInt"]?@$endRow[$curCol]:strtotime(@$endRow[$curCol]))));}
					}
				}
				//save the year span in separate array for use in setting up the select list below
				$yearSpan=array($dateList['year1'],$dateList['year2']); $dtVars=array();
				//next see if any date variables were passed and use them in the select lists if found
				foreach($dateVars as $name => $code){
					for($i=1;$i<=2;$i++){
						//see if date values for this filter were sent
						$liveVal=$GLOBALS["filter__".$curCol."__".$name.$i];
						if($liveVal){$dateList[$name.$i]=$liveVal;}
						//turn the values back into generic date variables without the leading 'filter__' and column name
                  $dtVars[$name.$i]=$liveVal;
					}
				}
				//if the dateRange variable was sent and is set to 'range', then look at submitDate to find the specified date range
				$dateRange=$GLOBALS["filter__".$curCol."__dateRange"]??"";
				//the year, month and day variables will also have been sent for use here and below
				if($dateRange=="range"){
					$startDateString=$dtVars['year1']."-".$dtVars['month1']."-".$dtVars['day1']." 00:00:00";
					$endDateString=$dtVars['year2']."-".$dtVars['month2']."-".$dtVars['day2']." 23:59:59";
					if($curFilter["customFilter"]){
                  $GLOBALS['customDateRangeVals']=array($startDateString,$endDateString); //set global here so values can be accessed by custom filter script
                  if($addFilter=$customProcess?customRecordsDisplay($curFilter["customFilter"]):recordsDisplay($curFilter["customFilter"])){$queryFilters[]=$addFilter;}
               //if this is a custom datespan, generate the filter query using the custom script
               }elseif($curFilter["type"]=="customDateSpan"){
						$filterStep='query'; include($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_custom_record_filters.php');
					}else{
						$queryFilters[]="`".$curCol."`>='".($curFilter["isInt"]?strtotime($startDateString):$startDateString)."'";
						$queryFilters[]="`".$curCol."`<='".($curFilter["isInt"]?strtotime($endDateString):$endDateString)."'";
					}
				}
				//now set up values for the date select boxes
            $dtVars=array();
				foreach($dateVars as $name => $code){
					if(strpos($name,'month')===0){$numList=array(1,12);}
					if(strpos($name,'day')===0){$numList=array(1,31);}
					if(strpos($name,'year')===0){$numList=array($yearSpan[0],$yearSpan[1]);}
					for($i=1;$i<=2;$i++){
						//now set up each date select list
						$filterSelect='<select name="filter__'.$curCol.'__'.$name.$i.'" id="filter__'.$curCol.'__'.$name.$i.'" onchange="javascript:top.triggerDateFilter(\''.$curCol.'\',\'navBottom\')">';
						for($ii=$numList[0];$ii<=$numList[1];$ii++){
							$filterSelect.='<option value="'.$ii.'"'.($dateList[$name.$i]==$ii?' selected':'').'>'.$ii.'</option>';
						}
						$filterSelect.='</select>';
						//now use the name variable to hold the select data for this specific select list
                  $dtVars[$name.$i]=$filterSelect;
					}
				}
				//add the html for this filter
				if(!$dateRangeOnly){
					$filterHTML.='<td class="filterBold" valign="middle" align="left">
					<input type="radio" name="filter__'.$curCol.'__dateRange" id="filter__'.$curCol.'__dateRange" value="all"';if(!$dateRange||$dateRange=="all"){$filterHTML.=' checked';}$filterHTML.='>
					<span class="filterPlain">All Dates</span><br />
					<input type="radio" name="filter__'.$curCol.'__dateRange" id="filter__'.$curCol.'__dateRange" value="range"';if($dateRange=="range"){$filterHTML.=' checked';}$filterHTML.='>
					<span class="filterPlain">Date Range:</span>&nbsp;';
				}
				$filterHTML.='<nobr>'.$dtVars['month1']."/".$dtVars['day1']."/".$dtVars['year1']."&nbsp;&nbsp;to&nbsp;&nbsp;".$dtVars['month2']."/".$dtVars['day2']."/".$dtVars['year2'].'</nobr>';
				if(!$dateRangeOnly){$filterHTML.='</td></tr>';}
            #$liveValTxt=$checkVar; //LIVE VAL NOT CURRENTLY INCORPORATED HERE - save any live value for use below
			break;

			case "dbDatePicker":
            if($liveVal=$GLOBALS["filter__".$curCol."__dateSelect"]){
               if($curFilter["customFilterPostAdditional"]){$postFilterListProcess[]=$curFilter["customFilterPostAdditional"];}//4-20-23 TLC HR - add additional filter processing in addition to normal processing here  
               if($curFilter["customFilterPost"]){
                  $postFilterListProcess[]=$curFilter["customFilterPost"]; //this will be processed below after standard filters are all added to queryFilters array
               }elseif($curFilter["customFilter"]){
                  if($addFilter=$customProcess?customRecordsDisplay($curFilter["customFilter"]):recordsDisplay($curFilter["customFilter"])){$queryFilters[]=$addFilter;}
               }else{
					   $queryFilters[]="`".$curCol."`".($curFilter['searchDir']=='future'?'>':($curFilter['searchDir']=='past'?'<':'')).'='/*(!$curFilter['searchDir']||$curFilter['searchDir']=='exact'?'=':'')*/."'".strtotime($liveVal)."'";
               }
               $liveValTxt=$liveVal; //save any live value for use below
            }
				//add the html for this filter
            $filterHTML.='<td class="filterBold" valign="middle" align="left">
               <input type="hidden" name="filter__'.$curCol.'__dateSelect" id="filter__'.$curCol.'__dateSelect" value="'.$liveVal.'" />
               <span class="bodyBold" style="color:#0b4806;margin-left:8px;position:relative;top:-7px;" id="dateDisp_'.$curCol.'">'.$liveVal.'</span>
               <span id="dateReset_'.$curCol.'" style="visibility:'.($liveVal?'visible':'hidden').';position:relative;top:-7px;margin-left:6px;"><a 
               href="javascript:void(0);" onclick="$(\'#filter__'.$curCol.'__dateSelect\').val(\'\');$(\'#dateDisp_'.$curCol.'\').html(\'\');$(\'#dateReset_'.$curCol.'\').css(\'visibility\',\'hidden\');">clear date</a></span>
               <script>
               $(document).ready(function(){//console.log("load date picker");
                  $("#filter__'.$curCol.'__dateSelect").datepicker({
                     showOn: "button",
                     //buttonImage: "/_images/shared/icon-calendar.gif",
                     buttonImage: "/_images/shared/calendar-24.png",
                     buttonImageOnly: true,
                     onSelect: function(dateText, inst){$("#dateDisp_'.$curCol.'").html(dateText);$("#dateReset_'.$curCol.'").css("visibility","visible");'.($curFilter['onchange']?$curFilter['onchange']:'').'},
                     //buttonText: "Select Date",
                     showAnim: "fadeIn",
                     autoSize: true,
                     changeYear: true,
                     yearRange: "-'.($curFilter['noPastDates']?0:($curFilter['yearRange']?$curFilter['yearRange']:20)).':+'.($curFilter['noFutureDates']?'0':($curFilter['yearRange']?$curFilter['yearRange']:20)).'"
                  });
               });
               </script>			
            </td>
            </tr>';
         break;
				
			case "dbField":
				//sample setup: 
				//array('title'=>'Order Name','type'=>'dbField','column'=>'orderName')
				//see if the current variable was sent to this page and if it was, then add it to the queryFilters array
				$checkVar=$$curVar; $qFilter="";
				$checkVar=$curFilter['forceLowercase']||strpos($curCol,'eAdd')===0?strtolower($checkVar):($curFilter['forceUppercase']?strtoupper($checkVar):$checkVar);
				$checkVarQ=escapeString($curFilter['encryptKey']?encryptData($curFilter['encryptKey'],trim($checkVar),1):convertToHTML(trim($checkVar)));
				if(isset($checkVar) && $checkVar!=""){
               if($curFilter["customFilterPostAdditional"]){$postFilterListProcess[]=$curFilter["customFilterPostAdditional"];}//4-20-23 TLC HR - add additional filter processing in addition to normal processing here  
               if($curFilter["customFilterPost"]){
                  $postFilterListProcess[]=$curFilter["customFilterPost"]; //this will be processed below after standard filters are all added to queryFilters array
               }elseif($curFilter["customFilter"]){
                  $qFilter=$customProcess?customRecordsDisplay($curFilter["customFilter"]):recordsDisplay($curFilter["customFilter"]);
               #if checkVar=_EMPTY_ then we WANT to display any rows in which the current column is empty
               }elseif($checkVar=="_EMPTY_"){ #$qFilter="`".$curCol."`=''";
                  $exp=$_REQUEST[$curCol.'_exception']; //2-24-23 TLC HR - to retain newly account associated application submission
                  $qFilter=($exp?'(':'')."`".$curCol."`=''".($exp?" OR `".$curCol."`='".escapeString(checkSlashes($exp))."')":'');
					#check the alternate table for the correct value to search for in the current table
					}elseif(@$curFilter['checkTable'] && $curFilter['checkCol'] && @$curFilter['dispCol']){
						$altQ="SELECT `".$curFilter['dispCol']."`,`".$curFilter['checkCol']."` FROM `".$curFilter['checkTable']."` WHERE `".$curFilter['dispCol']."` LIKE '%".$checkVarQ."%'";
						if($curFilter['checkTableOrderBy'] && $curFilter['checkTableOrderDir']){$altQ.=" ORDER BY `".$curFilter['checkTableOrderBy']."` ".$curFilter['checkTableOrderDir'];}
						$resAlt=processDB('query',$altQ); $showList=array();
						while($rowAlt=processDB('assoc',$resAlt)){
							if(@$rowAlt[$curFilter['checkCol']] && !in_array($rowAlt[$curFilter['checkCol']],$showList)){$showList[]=$rowAlt[$curFilter['checkCol']];}
						}
						$qFilter="`".$curCol."` IN (".implode(',',$showList).")";
					//if we're allowing multiple comma separated values to be used in the search field to bring up a group of records, process that here
					}elseif($curFilter['csv']){#error_log('checkVar='.$checkVarQ);
						$qFilter="`".$curCol."` IN ('".str_replace(',',"','",$checkVarQ)."')";
					//setup normal query based on field input
					}else{ 
						$qstr="`".$curCol."`".($curFilter['exact']?"='":" LIKE '%").($curFilter['customPrefix']?$curFilter['customPrefix']:'');
						$qstr.=$checkVarQ;
						$qstr.=($curFilter['customSuffix']?$curFilter['customSuffix']:'').($curFilter['exact']?"'":"%'");
						$qFilter=$qstr;
					}
					//if an additional column should be queried, add that here (added for estore items to query both main itemNum col and invArray for sub-option item numbers)
					if($curFilter['additionalCols']){
						foreach($curFilter['additionalCols'] as $addColFilter){
							$qstr=" OR `".$addColFilter['column']."`".($addColFilter['exact']?"='":" LIKE '%").($addColFilter['customPrefix']?$addColFilter['customPrefix']:'');
							$qstr.=$checkVarQ;
							$qstr.=($addColFilter['customSuffix']?$addColFilter['customSuffix']:'').($addColFilter['exact']?"'":"%'");
							$qFilter.=$qstr;
						}
						$qFilter='('.$qFilter.')'; //enclose this entire query string section in parenthesis since we have added OR queries with the additional columns
					}
					if($qFilter){$queryFilters[]=$qFilter;}
				}
				//add the html for this filter
				$filterHTML.='<td class="filterBold" valign="middle" align="left" >
				<nobr><input type="text" name="'.$curVar.'" id="'.$curVar.'" style="width:'.($filterWidth?$filterWidth:180).'px;" value="'.$checkVar.'" '.
            ($curFilter['onchange']?' onkeyup="'.$curFilter['onchange'].'"':'').'class="recFilterField" />&nbsp;
				<a href="javascript:top.clearText(\''.$curVar.'\',\''.$navArea.'\')" class="filterHot">clear&nbsp;field</a></nobr></td></tr>';
            if($checkVar){$liveValTxt=$checkVar;} //save any live value for use below
			break;
						
			case 'fileSearch':
				//sample setup: 
				//array('title'=>'Image Name','type'=>'folderFile','column'=>'filePath')
				//see if the current variable was sent to this page and if it was, then add it to the queryFilters array
				#eval("\$checkVar=strip_tags(\$".$curVar.");");
            $checkVar=strip_tags($$curVar);
				if(isset($checkVar) && $checkVar!=""){$queryFilters[]=escapeString($checkVar);}
				//add the html for this filter
				$filterHTML.='<td class="filterBold" valign="middle" align="left">
				<nobr><input type="text" name="'.$curVar.'" id="'.$curVar.'" style="width:'.($filterWidth?$filterWidth:180).'px;" value="'.$checkVar.'" class="recFilterField" />&nbsp;
				<a href="javascript:top.clearText(\''.$curVar.'\',\''.$navArea.'\')" class="filterHot">clear&nbsp;field</a></nobr></td></tr>';
            if($checkVar){$liveValTxt=$checkVar;} //save live val for use below
			break;
			
			case 'xlsFilter': //setup a user defined variable that will be passed to the xls output script and used for some custom processing - MAS 12/18/17
				$filterSelect="";
				$checkVar=$GLOBALS[$curFilter['name']]; #error_log($curFilter['name'].': '.$checkVar);
				if($curFilter['select']){
					$filterSelect='<select name="'.$curFilter['name'].'" id="'.$curFilter['name'].'"'.($filterWidthSelect?' style="width:'.$filterWidthSelect.'px;"':'').'>';#<option>All</option>
					$isAssoc=isArrayAssoc($curFilter['select']);
					foreach($curFilter['select'] as $selKey => $selVal){
                  $filterSelect.='<option value="'.$selVal.'"'.($checkVar==$selVal?' selected':'').'>'.($isAssoc?$selKey:$selVal).'</option>';
                  if($checkVar==$selVal){$liveValTxt=$checkVar;} //save live val for use below
               }
					$filterSelect.='</select>';
               
				}
				//add the html for this filter
				$filterHTML.='<td class="filterBold" valign="middle" align="left" >'.$filterSelect.'</td></tr>';
			break;
				
			case 'xlsOutput':
            $noXLS=!empty(accessData('noXLS'))||!empty($curFilter["noXLS"])?1:0;
            $noCSV=!empty(accessData('noCSV'))||!empty($curFilter["noCSV"])?1:0;
				//add a button for invoking xls output of the filtered results - if this xls should be processed by a custom xls output file, include that argument here
				$outputBtns.='<div class="cssBtnBlock" style="float:left;margin-right:10px;"><a href="javascript:top.filterRecords(\''.$navArea.'\',1,'.($curFilter["customXLS"]?1:0).','.($curFilter["xlsDataColsOnly"]?1:0).');"
				class="cssBtnHot"><img src="/_images/shared/'.($curFilter['pageDispOpt']?"icon_go3.gif":"icon_down2.gif").'" border="0" alt="" />&nbsp;'.($curFilter["title"]?$curFilter["title"]:($curFilter['pageDispOpt']?"View":"Download")." Results As ..").'&nbsp;</a></div>
				<div style="float:left;margin-right:10px;">'.($noXLS?'':'
				<input type="radio" name="fExt" id="fExt_xls" value="xls"'.($curFilter["defCSV"]?'':' checked').' /> <label for="fExt_xls">XLS</label>').($noCSV?'':($noXLS?'':' &nbsp; ').'
				<input type="radio" name="fExt" id="fExt_csv" value="csv"'.($noXLS||$curFilter["defCSV"]?' checked':'').' /> <label for="fExt_csv">CSV</label>');
				if($curFilter['pageDispOpt']){$outputBtns.=' &nbsp; <input type="radio" name="fExt" id="fExt_pg" value="pg" /> <label for="fExt_pg">Web Page</label>';}
				if($curFilter['userTotalOpt']){$outputBtns.=' &nbsp; <input type="radio" name="fExt" id="fExt_userTotals" value="userTotals" /> <label for="fExt_userTotals">Totals By User</label>';}
				#if($curFilter['dailyTotalOpt']){$outputBtns.=' &nbsp; <input type="radio" name="fExt" id="fExt_dailyTotals" value="dailyTotals" /> <label for="fExt_dailyTotals">Totals By Date</label>';}
				if($curFilter['emailOnlyOpt']){$outputBtns.=' &nbsp; <input type="radio" name="fExt" id="fExt_email" value="email" /> <label for="fExt_email">Email List</label>';}
			break;

         case 'customOutput':
            $outputBtns.=$curFilter['customHTML'];
         break;
				
			}
         //4-24-23 TLC HR - save the current live filter item title for use in report display if needed
         if($saveSelections && $liveValTxt){
            $GLOBALS['filterSelections'][$curVar]=array('title'=>substr(trim(str_replace('&nbsp;',' ',$filterTitle)),0,-1),'value'=>$liveValTxt,'type'=>$curFilter["type"]);} 
		}
      //1-15-23 - TLCHR - custom post process filters here - used when the custom filters need access to the completed queryFilters array created with normal filters above
      if($postFilterListProcess){ global $queryFilters; //put the $queryFilters in global scope in case they are needed by the custom processing
         foreach($postFilterListProcess as $custProcess){//error_log('run '.$custProcess);errorLogArray($queryFilters);
            if($addFilter=recordsDisplay($custProcess)){$queryFilters[]=$addFilter;}
         }
      }
		
		if(!$retInputsOnly){
			//add the standard option to alter the number of visible rows shown in the result
			$filterHTML.='<tr><td class="filterBold" valign="middle" align="right" width="1">&nbsp;Display&nbsp;Rows:&nbsp;</td>
			<td class="filterBold" valign="middle" align="left" >
			<input type="text" name="filterShowRows" id="filterShowRows" value="'.(@$filterShowRows?$filterShowRows:accessData('defRecordRows')).'" class="recFilterField" size="6" />';
			$filterHTML.='</td></tr>';
			
			//now add the closing filter HTML 
			$filterHTML.='<tr>
			<td class="filterBold" valign="middle" align="right" width="1" >&nbsp;</td>
			<td class="filterBold" valign="middle" align="left" style="padding:8px 0px 4px 3px;white-space:nowrap;">
            <div id="filterLoadingContainer" style="display:none;">
               <div class="cssBtnBlock cssBtnLoading" style="float:left;">Loading Results</div>
            </div>
            <div id="filterActionContainer">
               <div class="cssBtnBlock" style="float:left;margin-right:10px;">
                  <a href="javascript:top.filterRecords(\''.$navArea.'\');" class="cssBtnHot"><img src="/_images/shared/icon_go.gif" border="0" alt="Run Search" />&nbsp;Run Search&nbsp;</a>
               </div>
               <div class="cssBtnBlock" style="float:left;margin-right:10px;">
                  <a href="javascript:top.clearFilter(\''.$navArea.'\')" class="cssBtnHot"><img src="/_images/shared/icon_reset.gif" border="0" alt="Reset" />&nbsp;Reset&nbsp;</a>
               </div>'.
               $outputBtns.'
            </div>
         </td>
			</tr></table>
			</td></tr></table>
			</div></div></td></tr>
			</table>';
			ob_start(); #add return key submit trigger functionality to filter fields ?>
			<script type="text/javascript">
				$(document).ready(function(){
					$('.recFilterField').each(function(){
						$(this).keyup(function(event){
							var keycode=(event.keyCode?event.keyCode:event.which);
							if(keycode=='13'){
								top.filterRecords('<?php print $navArea; ?>'); //alert('You pressed return');	
							}
						});
					});
				});
			</script> <?php $filterHTML.=ob_get_clean();
			//now set up the 'WHERE' search filter string based on the results of the above possible select variables
			//if the user has requested to use a new set of filters, then set savedFilters to queryFilters, otherwise just use the savedFilters
			//note that if no filters are to be used (or no filters are available), then queryFilters will be an empty array AND/OR newFilters will not be passed
			#print '$queryFilters=';print_r($queryFilters);print"<br>";
			if($newFilters){ //print 'use new';
				//check for filters which are NOT tied to inputs - the first is ONLY used for _estore_transactions records currently # MOVED TO cuPanel SCRIPT since this is referencing specific table columns - 11-15-23
				#if($GLOBALS['filter__notDead'] && $curPanel=='_estore_transactions'){$queryFilters[]="(`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='pending' OR `pmtStatus`='echeck')"; $filterShowRows=100;}
            if($GLOBALS['filter__notDead']){recordsDisplay('panelFilters');}
				if($GLOBALS['filter__isEmpty']){$queryFilters[]="(`".$GLOBALS['filter__isEmpty']."`='' OR `".$GLOBALS['filter__isEmpty']."`='0')"; $filterShowRows=100;}
				if($GLOBALS['filter__notDeleted']){$queryFilters[]="`deleted`!='1' ";}
				//set the showRows variable to use the filterShowRows number
				$showRows=$filterShowRows;
				//create a hidden input object to signify that there are now savedFilters to use on this record set when new filtering is not selected
				$_SESSION['savedFilters']=$queryFilters;
				$filterHTML.='<input type="hidden" name="useSavedFilters" id="useSavedFilters" value="1">';
			//}elseif($useSavedFilters && ($_SESSION['savedFilters'] || $filterShowRows)){
			}elseif($useSavedFilters){
				//print 'use saved';
				//if new filters were not selected, but useSavedFilters variable was sent, then use the savedFilters
				$queryFilters=$_SESSION['savedFilters'];
				$filterHTML.='<input type="hidden" name="useSavedFilters" id="useSavedFilters" value="1">';
			}else{
				//if new filters were not selected and useSavedFilters variable was not sent, then reset the queryFilters and savedFilters to empty arrays
				$_SESSION['savedFilters']=array();
				$queryFilters=array();
			}
			//add temp page exemption if available
			if(@$curPanel){
				#sitePanelSetup(); - done in _setup.php now
				if(@$_SESSION['sitePanels'][$curPanel]['allowPreview']){$queryFilters[]="`tmpPg`='0'";}
			}
			//now create the actual mysql filter string - if there is any
			$filterString=count($queryFilters)>0?" WHERE ".implode(" AND ",$queryFilters):"";
			//check approved column if requested
			if($curFilter["approvedReq"]){$query=str_replace(" ORDER"," WHERE `approved`='1' ORDER",$query);}
			//encode any special characters in the filter string we missed earlier (but DONT add escaping!)
			//checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
			$filterString=checkSlashes($filterString,0,0,1,1,0,0);
			#error_log($filterString);
			//finally return the completed filter html setup
		} //close inputsOnly check
		return $filterHTML;
	}
}





?>