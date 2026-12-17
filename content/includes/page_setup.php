<?php
#############################################################################
####################   STANDARD LAYOUT SETUP FUNCTIONS   ####################
#############################################################################

$pgSetupLoaded=1; //set a variable indicating that this script is loaded and its functions are available
#sitePanelSetup(); //make sure site panel data is available for use in the functions below - done in _setup.php now

require_once("page_content.php"); //site specific content and structure setup

//function to retrieve a page ID based on matching the provided page variable against the page URLs or titles found in the page setup database
function pgIdSearch($retApproved=0){
	global $page, $pv, $get;
	//first attempt to find the page based on the saved lookupURL value, REGARDLESS of whether or not the page is currently approved (unapproved redirection will take place elsewhere)
	@$pRes=processDB('query',"SELECT `id`,`approved` FROM `_page_setup` WHERE `lookupURL`='".escapeString($page)."' LIMIT 1");
	if(@processDB('rowCt',$pRes)>0){
		$pRow=processDB('assoc',$pRes); return $retApproved?array($pRow['id'],$pRow['approved']):$pRow['id'];
	}else{ //if a saved page link is not found, do a page title match search
		@$pRes=processDB('query',"SELECT `id`,`approved`,`title`,`pageURL` FROM `_page_setup`");
		while($pRow=processDB('assoc',$pRes)){
			$pCk=urlPrepString($pRow['pageURL']?$pRow['pageURL']:$pRow['title']); if($pCk==$page){return $retApproved?array($pRow['id'],$pRow['approved']):$pRow['id']; break;}
		}
	}
	@processDB('freeRes',$pRes);
	return $retApproved?array(0,0):0;
}

//function to create and return the currently needed record set
function setupRecordRange($level,$table,$showRows,$addFilters="",$retFilters=0,$dontCkDB=0){ #error_log('setup record range');
	global $reqVars, $pData, $pg, $pageCt, $startRow, $dispRows, $totalRows, $categorized, $pv; 
	//setup variable array for creating the current record set
	$rVals=array('setup'=>"recordRange",'level'=>$level,'table'=>$table,'tableCk'=>$table,'orderBy'=>"",'filters'=>($addFilters?$addFilters:$pData['addFilters']),'approvedCk'=>1,'showRows'=>$showRows);
	#errorLogArray($rVals);
	//retrieve any customized values for the current table
	$rVals=setupRecordVals($rVals);
	#errorLogArray($rVals);
	//if the current table is categorized, setup special variable values here for categorized records
	if($categorized){
		//if level==1 and the current table has a category column, get all approved categories - if addFilters were provided, use those to return correct categories for this table, otherwise assume all cats
		//if an addFilters was provided, and it does NOT have the word OR or IN in it, then we are looking for a single category of records, so SKIP the categorization
		//if a filterString was provided and it contains the word IN - this implies MULTIPLE CATEGORIES, with specific category IDs contained in the IN query
		if($rVals['level']==1){ //NOTE that for tables allowing multiple category selections, if only one category is selected, there will still be a single OR in the filter string
			$filterHasCatFields=$rVals['filters'] && (strpos($rVals['filters'],'IN')!==false || strpos($rVals['filters'],'subcat')!==false || strpos($rVals['filters'],'toggle')!==false)?1:0; //12-8-21 - CGA - added subcat filter check
			if(!$reqVars['alwaysShowCat'] && !$_SESSION['sitePanels'][$rVals['table']]['alwaysShowCat'] && $rVals['filters'] && !$filterHasCatFields && (strpos($rVals['filters'],'OR')===false || ($_SESSION['sitePanels'][$rVals['table']]['multiCats'] && substr_count($rVals['filters'],'OR')<2))){
				$rVals['filters']=str_replace("id","category",$rVals['filters']);
				$categorized=0; //we are only looking at records for a specific category, so this is NOT categorized (the current categories records are L1 content on this page)
			}elseif(!$rVals['filters'] || $reqVars['alwaysShowCat'] || $filterHasCatFields || $_SESSION['sitePanels'][$rVals['table']]['alwaysShowCat']){
				if($_SESSION['sitePanels'][$rVals['table']]['multiCats']){
					$tmp=explode('~%',$rVals['filters']); $rVals['filters']=""; for($i=0;$i<count($tmp)-1;$i++){$rVals['filters'].=($rVals['filters']?" OR ":"")."`id`='".substr($tmp[$i],-1,1)."'";}
					if($rVals['filters']){$rVals['filters']="(".$rVals['filters'].")";}
				}elseif($rVals['filters']){
					$rVals['filters']=str_replace("category","id",$rVals['filters']);
				}
				$rVals['filters'].=($rVals['filters']?" AND":"")." `group`='".$rVals['table']."'";
				$rVals['tableCk']='_categories';
			}
		//on level 2, retrieve any approved records associated with the current category ID - works for single and multi-cat records
		}elseif($rVals['level']==2){
         $catCk=escapeString($categorized);
			//include extra filters for additional category column if needed - added for CavCom v2
			$rVals['filters'].=($rVals['filters']?" AND":"")." (`category` LIKE '%|".$catCk."' OR `category`='".$catCk."' OR `category` LIKE '%|".$catCk."~%'".
			($_SESSION['sitePanels'][$rVals['tableCk']]['addCats']?" OR `addCats` LIKE '%|".$catCk."' OR `addCats`='".$catCk."' OR `addCats` LIKE '%|".$catCk."~%'":'').
			")";
		}
	} 
	//add approved record check to the filters if requested
	$rVals['filters'].=$rVals['approvedCk']&&!$pv?(($rVals['filters']?" AND":"")." `approved`='1'"):""; 
	//add loginReq if requested for the current table
	if($rVals['tableCk']!='_categories'){
		@$loginCk=$_SESSION['sitePanels'][$rVals['tableCk']]['searchOps'][1] && !$_SESSION['sitePanels'][$rVals['tableCk']]['threadOps']['skipLoginCk'] && !@$_SESSION['usract']['id']?1:0;
		if($loginCk){$rVals['filters'].=($rVals['filters']?" AND":"")." `".(intval($loginCk)==0?$loginCk:"loginReq")."`!='1'";}
		if($_SESSION['sitePanels'][$rVals['tableCk']]['showInThread'] && strpos($rVals['filters'],'threadShow')===false){$rVals['filters'].=($rVals['filters']?" AND":"")." `threadShow`='1'";} //add threadshow if needed
	}
	//connect to alternate DB if needed
	#if($_SESSION['sitePanels'][$table]['altDB']){connectDB($_SESSION['sitePanels'][$table]['altDB']);}
	if(!$dontCkDB){$altDbOpen=accessData('altTableDbCheck','connect',$table);}
		
	//setup query suffix for use below - if addCats are being used, make sure to favor records with the primary category first, then add addtional category records - setup for CavCom v2	
	if($rVals['tableCk']!='_categories' && $categorized && $_SESSION['sitePanels'][$rVals['tableCk']]['addCats']){//error_log('addcat chk');
      $catCk=escapeString($categorized);
		$rVals['orderBy']="(`category` LIKE '%|".$catCk."' OR `category`='".$catCk."' OR `category` LIKE '%|".$catCk."~%') DESC".($rVals['orderBy']?', ':'').$rVals['orderBy'];
	}
	$qSuffix=" FROM `".$rVals['tableCk']."`".($rVals['filters']?" WHERE ".$rVals['filters']:'').($rVals['orderBy']?" ORDER BY ".($rVals['tableCk']=='_categories'?'`dispOrder`+0 ASC':$rVals['orderBy']):'');				
						
	//only check for display row count if a subset of results will be requested - assume showRows=1000 or higher means show all
	if(!$rVals['showRows'] || strval($rVals['showRows'])=='all' || $rVals['showRows']>=1000){#error_log('skip ck rows');
		$startRow=0; $dispRows=10000; $pg=1;
	}else{#error_log('run ck rows');
						 #error_log("SELECT `id` ".$qSuffix);
		$res=processDB('query',"SELECT `id` ".$qSuffix);
		//figure total page count - save these values in reqVars for possible use in page nav setup scripts in page_content.php
		$totalRows=processDB('rowCt',$res);
		$pageCt=ceil($totalRows/$rVals['showRows']);
		//make sure we have a current page variable, so set to 1 if not present, or set to the page maximum if higher than current max, otherwise leave it alone
		if(!$pg || $pg<1){$pg=1;}elseif($pageCt && $pg>$pageCt){$pg=$pageCt;}
		//now set the segment of items we want
		$startRow=($pg*$rVals['showRows'])-$rVals['showRows'];
		$dispRows=$rVals['showRows'];
	}
	//grab the results for this page- ALWAYS ORDER BY DISPORDER when working with the _categories table
					 #error_log("SELECT * ".$qSuffix." LIMIT ".$startRow.",".$dispRows);
	$res=processDB('query',"SELECT * ".$qSuffix." LIMIT ".$startRow.",".$dispRows);
	#$dbRow=processDB('queryAssoc',("SELECT DATABASE()")); error_log('table: '.$table.', inner 2. '.$dbRow['DATABASE()']);
	
	//reconnect to current DB if needed
	#if($_SESSION['sitePanels'][$table]['altDB']){connectDB();}
	if(!$dontCkDB && $altDbOpen){connectDB();$altDbOpen=0;}
	#$dbRow=processDB('queryAssoc',("SELECT DATABASE()")); error_log('table: '.$table.', inner 3. '.$dbRow['DATABASE()']);
	return $res;
}


//function to create single record display
function setupSingleRecord($table,$row,$comments=0,$rss=0,$share=0,$showAllName="",$showAllLink=""){
	global $reqVars;
	//setup individual record content based on table - first run any table specific init setup to set global values and/or one-time page content
	setupRecordVals(array('setup'=>"initSetup",'pgType'=>'single','table'=>$table,'row'=>$row,'pageType'=>'single','rss'=>$rss));
	//set default content values array
	$rVals=array('setup'=>"singleContent",'title'=>'','content'=>'','table'=>$table,'row'=>$row,'id'=>$row['id'],'showAllName'=>$showAllName,'showAllLink'=>$showAllLink);
	$rVals=setupRecordVals($rVals);
	$sVals=array('setup'=>'singleStructure','rVals'=>$rVals,'comments'=>$comments,'share'=>$share,'showAllName'=>$showAllName,'showAllLink'=>$showAllLink);
	$html=setupRecordVals($sVals);
	//add page nav if available
	if(!$_SESSION['sitePanels'][$table]['nextPrevNavAboveComments']){
		$html.=setupRecordVals(array('setup'=>"pageNav",'pgType'=>'single','table'=>$table,'row'=>$row,'id'=>$row['id'],'showAllName'=>$showAllName,'showAllLink'=>$showAllLink));
	}
	//return completed HTML
	return $html;
}


//function to setup threaded records page
function setupThreadRecords($table,$showRows,$comments=0,$rss=0,$share=0,$permalink=0,$addFilters="",$showAllName=""){#error_log('setupThreadRecords');
	global $reqVars, $pData, $categorized, $firstThreadID, $recHtmlOnly; $html=""; #$recHtmlOnly=0;
	//determine if the current table is categorized for use below - this may be altered in the initSetup - 7/28/26 Cavcom added alwaysShowCat to force processing of categories in an ajax content call
	$categorized=(!$recHtmlOnly||$_SESSION['sitePanels'][$table]['alwaysShowCat']) && $_SESSION['sitePanels'][$table]['categorized'] && !$_SESSION['sitePanels'][$table]['noCatThread']?1:0; #error_log('categorized: '.$categorized);
	//run any table specific init setup to set global values and/or one-time page content
	if(!$recHtmlOnly){setupRecordVals(array('setup'=>"initSetup",'pgType'=>'thread','table'=>$table,'pageType'=>'thread','rss'=>$rss));}
   $altDbOpen=accessData('altTableDbCheck','connect',$table);
	///return reference to available records for display
	$res=setupRecordRange(1,$table,$showRows,$addFilters,0,1);
	//if records were found, continue here
	if(!$res || processDB('rowCt',$res)==0){
		//no records found alert
		$html.=$recHtmlOnly?"":setupRecordVals(array('setup'=>"noRecordsFound",'table'=>$table));
	}else{
		//add any available items for display
		$totalL1=processDB('rowCt',$res); $ctL1=0; $contentL1=""; #error_log('categorized: '.$categorized.', totalL1: '.$totalL1);
		while(@$row=processDB('assoc',$res)){
			if(!@$row['tmpPg']){ #make sure this isnt a temp page
				$ctL1++; if($ctL1==1){$firstThreadID=$row['id'];}
				//set default content values array
				$rVals=array('setup'=>"threadContent",'level'=>1,'title'=>'','content'=>'','itemLink'=>'','table'=>$table,'row'=>$row,'id'=>$row['id']);
				//individual title and content setup - if categorized, this row holds _category table data only, so just setup the standard category title, possible description and enclosing div link
				if($categorized){#error_log('noUpdateURL: '.$reqVars['noUpdateURL']);
					$rVals['itemLink']="updateDivGroup('i".$row['id']."','',0,".(!empty(accessData('structure','noAutoToggleCollapsed'))?"0":"1").",1".($reqVars['noUpdateURL']?',1':'').");";
					$rVals['title']=$row['title']; 
					$rVals['description']=$row['description']; 
					//$rVals=$row;
				}else{$rVals=setupRecordVals($rVals);}
				//if categorized, first setup L2 content for insertion into L1 content div
				if($categorized){
					//get the categorized item records - use the current record ID as the categorized argument in the setupRecordRange function call
					$categorized=$row['id']; #error_log('setup record range for '.$categorized);
					$res2=setupRecordRange(2,$table,$showRows,$addFilters,0,1);
					$totalL2=processDB('rowCt',$res2); $ctL2=0; $contentL2="";
					while(@$row2=processDB('assoc',$res2)){
						$ctL2++;
						//get title and content values for this item
						$rVals2=array('setup'=>'threadContent','level'=>2,'title'=>'','content'=>'','itemLink'=>'','table'=>$table,'catRow'=>$row,'row'=>$row2,'id'=>($_SESSION['sitePanels'][$table]['noCatCollapse']?'':$row['id'].'_').$row2['id'],'showAllName'=>$showAllName);
						$rVals2=setupRecordVals($rVals2);
						//setup structure for this item
						$sVals2=array('setup'=>'threadStructure','rVals'=>$rVals2,'ct'=>$ctL2,'total'=>$totalL2,'comments'=>$comments,'share'=>$share,'permalink'=>$permalink);
						$contentL2.=setupRecordVals($sVals2);
					}
					//now set the L1 content to the L2 content if L1 is a category enclosure
					$rVals['content']=$contentL2;
					
					#### START SUBCATS SETUP ####
					//if the current record set is categorized, and the current record type includes subcategories, check for any subcats under the current category - regardless of previously generated content
					//if subcats are found, they would be represented as L2 (sub) records, and sent through the L2 setup process in the same manner as individual records - NOTE we'll need custom L3 content setup for L2 subcats
					if($_SESSION['sitePanels'][$table]['showSubcat'] /*&& (strpos($addFilters,'subcat')!==false)*/ && !$_SESSION['sitePanels'][$table]['noSubcatThreadSetup']){
						//Go back and check top level filter setup - this should ONLY be run IF subcats were filtered out during the top level thread setup, otherwise they may already be included in the categories being set up
						$subCkVals=setupRecordVals(array('setup'=>"recordRange",'level'=>1,'table'=>$table,'tableCk'=>$table,'orderBy'=>"",'filters'=>($addFilters?$addFilters:$pData['addFilters']),'approvedCk'=>1,'showRows'=>$showRows));
						if(strpos($subCkVals['filters'],'subcat')!==false){ 
							//connect to alternate DB if needed
							#if($_SESSION['sitePanels'][$rVals['tableCk']]['altDB']){connectDB($_SESSION['sitePanels'][$rVals['tableCk']]['altDB']);}
							#$altDbOpen=accessData('altTableDbCheck','connect',$rVals['tableCk']);
							$scIDs=array(); 
							#$scResCk=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$table."' AND `approved`='1' AND `dispOrder`+0>'".$rVals['row']['dispOrder']."' ORDER BY `dispOrder`+0 ASC");
										##error_log("subcat thread setup: SELECT * FROM `_categories` WHERE `group`='".$table."' AND `dispOrder`+0>'".$rVals['row']['dispOrder']."' ORDER BY `dispOrder`+0 ASC");
							$scResCk=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$table."' AND `dispOrder`+0>'".$rVals['row']['dispOrder']."' ORDER BY `dispOrder`+0 ASC");
							while($scRowCk=processDB('assoc',$scResCk)){if(!$scRowCk['subcat']){break;}elseif($scRowCk['approved']){$scIDs[]=$scRowCk['id'];}}
							if(count($scIDs)>0){ //if subcats were found, process them each here
										##error_log("subcat thread setup: SELECT * FROM `_categories` WHERE `approved`='1' AND `id` IN (".implode(',',$scIDs).") ORDER BY `dispOrder`+0 ASC");
								$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `approved`='1' AND `id` IN (".implode(',',$scIDs).") ORDER BY `dispOrder`+0 ASC");
								$scTotalL2=processDB('rowCt',$scRes); $scCtL2=0; $scContentL2="";
								while($scRow=processDB('assoc',$scRes)){
									$ctSubcatL2++;
									//get title and content values for this item
									$scrVals2=array('setup'=>'threadContent','subcat'=>1,'level'=>2,'title'=>'','content'=>'','itemLink'=>'','table'=>$table,'catRow'=>$scRow,'id'=>$row['id'].'_sc'.$scRow['id']/*,'showAllName'=>$showAllName,'showAllLink'=>$showAllLink*/);
									$scrVals2=setupRecordVals($scrVals2);
									
									//get the sub-categorized item records - use the current subcat record ID as the categorized argument in the setupRecordRange function call
									$categorized=$scRow['id'];
									$subAddFilters=$addFilters; //12-9-21 - CGA - if the original AddFilters contains a specific category search, REMOVE it so that the subcategory search will function
									if(strpos($subAddFilters,"`category`")!==false){
										$subAddFilters=explode("`category`",2);
										$subAddFilters2=explode("'",3,$subAddFilters[1]);
										$subAddFilters=str_replace('AND AND','AND ',$subAddFilters[0].' '.$subAddFilters2[2]);
									}
									$res3=setupRecordRange(2,$table,$showRows,$subAddFilters,0,1);
									$totalL3=processDB('rowCt',$res3); $ctL3=0; $contentL3="";
									while(@$row3=processDB('assoc',$res3)){
										$ctL3++;
										//get title and content values for this item
										$rVals3=array('setup'=>'threadContent','level'=>2,'title'=>'','content'=>'','itemLink'=>'','table'=>$table,'catRow'=>$scRow,'row'=>$row3,'id'=>$row['id'].'_sc'.$scRow['id'].'_'.$row3['id'],'showAllName'=>$showAllName,'showAllLink'=>$showAllLink);
										$rVals3=setupRecordVals($rVals3);
										//setup structure for this item
										$sVals3=array('setup'=>'threadStructure','rVals'=>$rVals3,'ct'=>$ctL3,'total'=>$totalL3,'comments'=>$comments,'share'=>$share,'permalink'=>$permalink);
										$contentL3.=setupRecordVals($sVals3);
									}
									//if any content was generated for this subcat, add this subcat to the output display
									if($contentL3){
										$scrVals2['content']=$contentL3;
										//setup structure for this subcat
										$scsVals2=array('setup'=>'threadStructure','rVals'=>$scrVals2,'ct'=>$scCtL2,'total'=>$scTotalL2,'comments'=>0,'share'=>0,'permalink'=>0);
										$scContentL2.=setupRecordVals($scsVals2);
									}
								}
								//now add any generated subcat content to the main level content
								$rVals['content'].=$scContentL2;
							}
							//reconnect to current DB if needed
							#if($_SESSION['sitePanels'][$rVals['tableCk']]['altDB']){connectDB();}
							#if($altDbOpen){connectDB();$altDbOpen=0;}
						} //end subcat filter check
					}
					#### END SUBCATS SETUP ####
				}
				//only add L1 content if this is not a categorized thread OR if it IS categorized, and there is sub-content available
				if(!$categorized || $rVals['content']!=''){#error_log('totalL1: '.$totalL1);
					//setup L1 content
					$sVals=array('setup'=>'threadStructure','rVals'=>$rVals,'ct'=>$ctL1,'total'=>$totalL1,'comments'=>$comments,'share'=>$share,'permalink'=>$permalink);
					$contentL1.=setupRecordVals($sVals); #error_log('contentL1: '.$contentL1);
				}
			}
		} 
		$html.=($contentL1?$contentL1.(accessData('clearThreads')?'<div style="clear:both;"></div>':''):''); //add all created content, and clear any lingering floaters (precautionary only) - 12/7/21 - DO NOT USE CLEAR DIV BY DEFAULT - new sites use flexbox
		//add page nav if available
		if(!$recHtmlOnly){$html.=setupRecordVals(array('setup'=>"pageNav",'pgType'=>'thread','table'=>$table,'showRows'=>$showRows,'showAllName'=>$showAllName));}
	}
	if($altDbOpen){connectDB();$altDbOpen=0;}
	//return completed HTML
	return $html;
}


//function to setup comments html
function setupComments($table,$row,$comments=0,$share=0,$permalink=0,$pgType='thread'){
	global $reqVars, $reqURL;
	#dont show any of this content when in preview mode
	if($row['tmpPg']==1){return '<div style="font-size:11px;font-style:italic;">-- comments &amp; sharing links are not shown in preview mode --</div>';}
	
	#social network sharing icons and/or user comments input & display include
	if($comments || $share || $permalink){
		
      $linkPage=$_SESSION['sitePanels'][$table]['linkPage']??$table;
		#setup direct page link - use provided link if available
		$dpLink=$reqVars['pgDirectLink']?$reqVars['pgDirectLink']:prepActionLink($row['id'],$row['action'],"hrefAbs",@$row['title']);
		$dpID=$table.'.'.$row['id']; //unique identifier for the current record in the current table
		//setup variable to determine whether or not comments and comment input is shown on thread pages as well as individual post pages
		//ONLY show comments on single pages if using the disqus system, facebook system, OR if comments are being recaptcha validated (be sure disqus is both active and has a user value)
		$showComments=$comments && ((!accessData('disqusActive') && !accessData('fbCommentsActive') && $_SESSION['masterPrefs']['validateComments']!='yes') || 
		($pgType=='single' && (!accessData('disqusActive') || accessData('disqusUser')) && (!accessData('fbCommentsActive') || accessData('fbCommentsAppID'))))?1:0;
		#error_log('showComments: '.$showComments);
		$showCommentLinks=0;
		#setup enclosing section div
		$html.='<div class="threadFooter">';
	
		//comment toggle controls & tag links table
		if(($comments && $pgType!='single') || (@$row['tags'] && @$_SESSION['masterPrefs']['enableBlogTags']=='yes') || (@$row['category']/* && $_SESSION['sitePanels'][$table]['multiCats']*/ && @$_SESSION['masterPrefs']['enableBlogCats']=='yes')){
			//comments & tags links table
			$html.='<table class="threadCommentsTags" border="0" cellpadding="0" cellspacing="0"><tr>';
			if($comments && $pgType!='single' && ($_SESSION['masterPrefs']['toggleComments']=='yes' || !$showComments)){
				$showCommentLinks=1;
				//setup comment links for either local comments, or disqus comments
				$reqVars['disqusCountActive']=accessData('disqusActive')&&accessData('disqusUser')?1:0; //set a variable indicating that the disqus count is active - this is used in the footer-standard.php script
				$bubbleCount=accessData('disqusActive')?'<a href="'.$dpLink.'#disqus_thread" data-disqus-identifier="'.$dpID.'"></a>':@processDB('queryRowCt',("SELECT `id` FROM `_comments` WHERE `link`='".$table."|".$row['id']."' AND `approved`='1' ORDER BY `date` DESC"));
				$commentsList=!$showComments?"top.location='".$dpLink."#comments".$row['id']."'":"toggleContDiv('hc".$row['id']."','Show Comments','','Hide Comments','','',300,0);if($('#divTogSign_hc".$row['id']."').html()=='Hide Comments'){jqueryScroll('comments".$row['id']."',350);}";
				$commentInput=!$showComments?"top.location='".$dpLink."#commentform".$row['id']."'":"$('#contDiv_hc".$row['id']."').css('display','block');$('#divTogSign_hc".$row['id']."').html('Hide Comments');jqueryScroll('commentform".$row['id']."',350);";
				//create comment links HTML
				$html.='
				<td valign="top" width="1" align="center"><div class="threadCommentBubble handCursor mouseTogOpacity" id="bblCmtCt'.$row['id'].'" onclick="'.$commentsList.'">'.$bubbleCount.'</div></td>
				<td valign="top" width="1" class="threadShowCommentsLink"><a style="white-space:nowrap;" id="divTogSign_hc'.$row['id'].'" href="javascript:void(0);" onclick="'.$commentsList.'">Show Comments</a></td>
				<td valign="top" width="1" class="threadLeaveCommentLink"><span class="threadCommentDivider">|</span></td>
				<td valign="top" width="1" class="threadLeaveCommentLink"><a href="javascript:void(0);" onclick="'.$commentInput.'">Leave&nbsp;a&nbsp;Comment</a></td>';
			}
			//tags will supercede categories - we don't list both if both are active
			if(@$row['tags'] && @$_SESSION['masterPrefs']['enableBlogTags']=='yes' && !$_SESSION['sitePanels'][$table]['noTagFooterDisp']){
				if($showCommentLinks){$html.='<td valign="top" width="1" class="threadTagList"><span class="threadTagListDivider">|</span></td>';}
				$html.='<td valign="top" width="1" class="threadTagList"><span>Tags:</span>&nbsp;</td>
				<td valign="top" width="100%" class="threadTagList">';
				$tagLinks=""; $curTags=explode(",",$row['tags']);
				foreach($curTags as $curTag){
					$curTag=trim($curTag);
					//use pgLink reqVar if provided, otherwise assume table is page
					$tagLinks.=($tagLinks?", ":"").'<a href="'.($reqVars['pgLink']?$reqVars['pgLink']:'/'.$linkPage).'?t='.urlencode($curTag).'" class="'.($reqVars['t']==$curTag?' blogLinksLive':'').'">'.$curTag.'</a>';
				}
				$html.=$tagLinks.'</td>';
			//show categories if available
			}elseif(@$row['category']/* && $_SESSION['sitePanels'][$table]['multiCats']*/ && @$_SESSION['masterPrefs']['enableBlogCats']=='yes' && !$_SESSION['sitePanels'][$table]['noCatFooterDisp']){
				//round up all categories for this table
				$allCats=array(); $parentCat="";
				$cRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$table."' AND `approved`='1' ORDER BY `dispOrder`+0");
				while($cRow=processDB('assoc',$cRes)){
					if(!$cRow['subcat']){$parentCat=$cRow['lookupURL'];}else{$cRow['lookupURL']=$parentCat.'/'.$cRow['lookupURL'];}
					$allCats['_'.$cRow['id']]=$cRow;
				}
				//round up categories for this post
				$postCatLinks=array();
				$postCats=explode('~',$row['category']);
				foreach($postCats as $postCat){
					$postCat=explode('|',$postCat); $postCat=$postCat[count($postCat)-1];
					if(array_key_exists('_'.$postCat,$allCats)){
						if($_SESSION['sitePanels'][$table]['threadOps']['catGetVarLink']){ //use GET variable category URL if requested - could be needed to avoid category lookupURL collisions if using 2 cats with same lookupURL
							$postCatLinks[]='<a href="/'.$linkPage.'/?c='.$allCats['_'.$postCat]['lookupURL'].'">'.$allCats['_'.$postCat]['title'].'</a>';
						}else{
							$postCatLinks[]='<a href="/'.$allCats['_'.$postCat]['lookupURL'].'">'.$allCats['_'.$postCat]['title'].'</a>';
						}
					}
				}
				//if any categories are available, list here
				if(count($postCatLinks)>0){
					if($showCommentLinks){$html.='<td valign="top" width="1" class="threadCategoryList"><span class="threadCategoryListDivider">|</span></td>';}
					$html.='<td valign="top" width="1" class="threadCategoryList"><span class="threadCategoryListTitle">Categor'.(count($postCatLinks)>1?'ies':'y').':</span></td>
					<td valign="top" width="100%" class="threadCategoryList">'.implode(', ',$postCatLinks).'</td>';
				}
			}else{
				$html.='<td valign="top" width="100%"></td>';
			}
			$html.='</tr></table>';
		}
		
		//new save as PDF option - not part of current setupComments parameters, so check the sitePanels array for this option
		$pdfSave=$_SESSION['sitePanels'][$table]['threadOps']['pdfSave']&&$_SESSION['masterPrefs']['enablePDFsave']=='yes'?1:0;
		
		#sharing, permalink & pdf save div
		if($share||$permalink||$pdfSave){$html.='<div class="divShareLinks noPrint">';}
		#setup sharing if available
		if($share){ //7-12-23 - addThis IS DEAD - updated similar to estore-detail.php sharing - ONLY SETUP FOR CUSTOM SHARE BARS since default addThis no longer exists
         $smCustomIcons=accessData('customShareImages')||$_SESSION['sitePanels'][$table]['customShareImages']||$_SESSION['sitePanels'][$table]['threadOps']['customShareImages']?1:0;
         ob_start(); ?>
         <div class="divSocialToolbar">
            <span class="addThisTitle">Share:</span>
            <a href="javascript:void(0);" onclick="goURL('https://www.facebook.com/sharer/sharer.php?u=<?php print urlencode($dpLink); ?>','popup',700,400,1,1,'');" class="addThisFB"><img 
            src="<?php print $smCustomIcons?'/_images/site/link_facebook_norm.gif':'/_images/shared/_socialNetwork/black-facebook.png'; ?>" 
            width="24" height="19" alt="Share to Facebook" class="mouseTogOpacity2 addThisIcon" /></a>
            <span class="addthis_separator">&nbsp;&nbsp;</span>
            <a href="javascript:void(0);" onclick="goURL('https://twitter.com/intent/tweet?text=<?php print str_replace('"',"",str_replace("'","",$row['title'])).' : '.urlencode($dpLink); ?>','popup',700,400,1,1,'');" class="addthis_button_twitter"><img 
            src="<?php print $smCustomIcons?'/_images/site/link_twitter_norm.gif':'/_images/shared/_socialNetwork/black-twitter.png'; ?>" 
            width="24" height="19" border="0" alt="Share to Twitter" class="mouseTogOpacity2 addThisIcon" /></a>
            <?php /*if($_SESSION['masterPrefs']['enableImagePins']=='yes'){ #$smImage ?>
               <span class="addthis_separator">&nbsp;&nbsp;</span>
               <a class="addthis_button_pinterest_share"><img src="/_images/shared/_socialNetwork/black-pinterest.png" width="24" height="19" border="0" alt="Share on Pinterest" class="mouseTogOpacity2 addThisIcon" /></a>
            <?php }*/ ?>
         </div>
         <?php $html.=ob_get_clean(); 
		}
		//DON'T show permalink for certain tables if we're using postMaxWords, as there will most likely already be a 'Read More' direct link in the content
		if($permalink && (!@$_SESSION['masterPrefs']['postMaxWords'] || strpos('blog news testimonials',$table)===false)){ 
			$html.='<a href="'.$dpLink.'" class="divDirectLink">'.($pdfSave?'&nbsp;| ':'').'<span>Direct Link<span> &#x00bb;</span></span></a>';
		}
		if($pdfSave){
			$html.='<a href="/_pdf.php?'.urlencode(base64_encode($table.'|'.$row['id'].'|'.$row['title'])).'" class="divPdfLink"><img src="/_images/shared/icon_pdf4.png" width="20" height="20" alt="download as pdf" align="middle" /><span>Save as PDF</span></a>';
		}
		if($share||$permalink||$pdfSave){$html.='<div style="clear:both;"></div></div><div style="clear:both;"></div>';} //close sharing/permalink div
		
		if($pgType=='single' && $_SESSION['sitePanels'][$table]['nextPrevNavAboveComments']){
			$html.=setupRecordVals(array('setup'=>"pageNav",'pgType'=>'single','table'=>$table,'row'=>$row,'id'=>$row['id'],'showAllName'=>$showAllName,'showAllLink'=>$showAllLink));
		}
		if($showComments){
         $html.='<a id="comments'.$row['id'].'"></a>'; 
         $html.='<div id="contDiv_hc'.$row['id'].'" style="clear:both;display:'.($pgType=='single'||$_SESSION['masterPrefs']['toggleComments']!='yes'?'block':'none').';">';
         //setup disqus, facebook or onsite comments display and input
         if(accessData('fbCommentsActive')){ 
            if(accessData('fbCommentsAppID')){ ob_start(); ?>
               <div class="fb-comments" data-href="<?php print $dpLink; ?>" data-width="100%" data-numposts="<?php print accessData('fbCommentsDispCt')?accessData('fbCommentsDispCt'):5; ?>" data-colorscheme="light"></div>
               <?php $html.=ob_get_clean();
            }
         }elseif(accessData('disqusActive')){ #error_log('here');
            if(accessData('disqusUser')){ ob_start(); ?>
               <script type="text/javascript">
                        var disqus_shortname = '<?php print accessData('disqusUser'); ?>';
                        var disqus_identifier ="<?php print $dpID; ?>";
                        var disqus_url ="<?php print $dpLink; ?>";
                        var disqus_title="<?php print $row['title']; ?>";
                        var disqus_developer = 0;
                        //var disqus_category_id="";
                  </script>
                  <div class="commentDisplayDiv">
                        <div id="disqus_thread"></div>
                  </div>
                  <script type="text/javascript">
                        /* * * DON'T EDIT BELOW THIS LINE * * */
                        (function() {
                           var dsq = document.createElement('script'); dsq.type = 'text/javascript'; dsq.async = true;
                           dsq.src = 'http<?php print $_SERVER['HTTPS']?'s':''; ?>://' + disqus_shortname + '.disqus.com/embed.js';
                           (document.getElementsByTagName('head')[0] || document.getElementsByTagName('body')[0]).appendChild(dsq);
                        })();
                  </script>
                  <noscript>Please enable JavaScript to view the <a href="http://disqus.com/?ref_noscript">comments powered by Disqus.</a></noscript>
                  <a href="http://disqus.com" class="dsq-brlink">comments powered by <span class="logo-disqus">Disqus</span></a>
                  <?php $html.=ob_get_clean();
            }
         }else{ //setup onsite comment system
            $cRes=processDB('query',"SELECT * FROM `_comments` WHERE `link`='".$table."|".$row['id']."' AND `approved`='1' ORDER BY `date` ASC");
            #open and setup current comments if available - show most recent 2, and toggle div to show all
            $comCt=processDB('rowCt',$cRes);
            if($comCt>0){ 
               #open comments display div and title
               $html.='<div class="commentDisplayDiv">
               <h4 class="commentDisplayTitle"><span id="curCmtCt'.$row['id'].'">'.$comCt.'</span> Comment'.($comCt>1?'s':'').'</h4>';
               $cct=0; $commentRows=array('orig'=>array(),'reply'=>array(),'all'=>array());
               while($cRow=processDB('assoc',$cRes)){
                  $commentRows[$cRow['replyto']?'reply':'orig'][$cRow['replyto']?'_'.$cRow['replyto']:'cmts'][]=$cRow;
               }
               foreach($commentRows['orig']['cmts'] as $cRow){
                  $commentRows['all'][]=$cRow;
                  if(array_key_exists('_'.$cRow['id'],$commentRows['reply'])){
                     foreach($commentRows['reply']['_'.$cRow['id']] as $cRow2){$commentRows['all'][]=$cRow2;}
                  }
               }
               foreach($commentRows['all'] as $cRow){
                  $cct++;
                  if($cct==($_SESSION['masterPrefs']['showCommentRows']+1)){$html.='<div id="contDiv_sc'.$row['id'].'" style="display:none;">';} //hide any entries over 2
                  $html.='
                  <div class="commentContainer'.($cRow['admin']?' commentAdmin':'').($cRow['replyto']?' commentResponse':'').'">
                     <span style="float:left;" class="commentName">'.$cRow['name'].'</span>
                     <span style="float:right;" class="commentDate">'.date("M. j, Y",$cRow["date"]).'</span>
                     <div style="clear:both;"></div>
                     <p class="commentBody">'.nl2br($cRow['comments']).'</p>
                  </div>';
               }
               //if over x entries. close the hiding div
               if($cct>$_SESSION['masterPrefs']['showCommentRows']){$html.='</div>';} 
               #close comment display div
               $html.='</div>'; 
            }

            //add hook div for placement of new comments REGARDLESS of existence of previous comments (dynamically added comments appear regardless of whether all previous comments are visible or not)
            #comment template for dynamic comment addition
            $html.='<div style="display:none;">
               <div id="cmtTpl'.$row['id'].'" class="commentContainer">
                  <span style="float:left;" class="commentName">%NAME%</span>
                  <span style="float:right;" class="commentDate">%DATE%</span>
                  <div style="clear:both;"></div>
                  <p class="commentBody;">%COMMENTS%</p>
               </div>
            </div>';
            #div element for new comments to be appended to
            $html.='<div id="cmtAdd'.$row['id'].'"></div>';
            
            //return to code only shown if comments already exist
            if(processDB('rowCt',$cRes)){
               //add view all button if there are comments hidden
               if($cct>$_SESSION['masterPrefs']['showCommentRows']){
                  $html.='<div class="cmtViewAllBtn"><a href="'."javascript:toggleContDiv('sc".$row['id']."','- Hide Comments','','+ View All Comments','','',300,0);".'" id="divTogSign_sc'.$row['id'].'">+ View All Comments</a></div>';
               } 
            }
            
            #setup comment input
            $html.='<a id="commentform'.$row['id'].'"></a>
            <div class="cmtInputDiv">
               <h4 class="cmtInputTitle">Leave a Comment</h4>
               <form action="'.$reqURL[0].'" method="post" name="cmtForm'.$row['id'].'" id="cmtForm'.$row['id'].'">
                  <input type="hidden" name="ttl'.$row['id'].'" id="ttl'.$row['id'].'" value="'.str_replace('"','',$row['title']).'" />
                  <div class="cmtInputInnerDiv">
                     <div class="cmtInputName">
                        Name<br /><input type="text" name="nm'.$row['id'].'" id="nm'.$row['id'].'" value="" />
                     </div>
                     <div class="cmtInputEmail">
                        Email <span class="mobileHide">(we never share this)</span><br /><input type="text" name="em'.$row['id'].'" id="em'.$row['id'].'" value="" />
                     </div>
                     <div class="cmtInputContent">
                        Comments<br /><textarea rows="5" name="cmt'.$row['id'].'" id="cmt'.$row['id'].'"></textarea>
                     </div>';
                     //add CAPTCHA input validation if requested - MODIFIED FROM _form.php SCRIPT
                     if($_SESSION['masterPrefs']['validateComments']=='yes'){
                        $recapVers=accessData('recaptchaVersion');
                        //setup recaptcha HTML
                        $capHTML="";
                        if($recapVers=='v2'&&(!accessData('noMobileRecaptcha')||!isMobileDevice('',1))){ //DONT use noMobileRecaptcha - should always show recaptcha if configured (left here for possible backward compatability where needed)
                           $capHTML=
                           '<div id="pFormCaptchaDiv">
                              <p>Please complete the visual confirmation</p>
                              <div class="pFormCaptcha">
                                 <div class="g-recaptcha" id="recaptchaWidget" data-sitekey="'.accessData('recaptchaKey',$recapVers).'"></div><!-- data-size="compact"-->
                              </div>
                           </div>';
                        }elseif($recapVers!='v2'){//v2inv and v3
                           $capHTML='<div id="fbRecaptchaContainerInv" style="position:relative;z-index:1000;"></div>';
                        }
                        if($capHTML){
                           $html.=$capHTML;
                           $recapLoadJS='<script type="text/javascript" src="https://www.google.com/recaptcha/api.js?hl=en'.($recapVers!='v2'?'&onload=commentsRecapInit':'').'" async defer"></script>'; //added at the bottom of the page below processing functions
                        }
                     }
                     //submit button div
                     $html.='<div class="cmtSubmitBtnDiv">
                        <div id="subBtn'.$row['id'].'">
                           <a class="cmtSubmitBtn cssBtn1" href="javascript:void(0);" onclick="javascript:return document.cmtForm'.$row['id'].'.onsubmit();">Submit Comment<!-- &#x00bb;--></a>
                        </div>
                        <div class="cmtSubmitBtnProcess" id="subProcess'.$row['id'].'">Posting...</div>
                     </div>
                  </div>
               </form>
               <script type="text/javascript">
                  //make sure all necessary fields have been completed
                  $(document).ready(function(){
                     frmvalidator'.$row['id'].' = new Validator("cmtForm'.$row['id'].'");
                     frmvalidator'.$row['id'].'.addValidation("nm'.$row['id'].'","req","Please enter your name");
                     frmvalidator'.$row['id'].'.addValidation("em'.$row['id'].'","req","Please enter your email address");
                     frmvalidator'.$row['id'].'.addValidation("em'.$row['id'].'","email","Please enter a valid email address");
                     frmvalidator'.$row['id'].'.addValidation("cmt'.$row['id'].'","req","Please enter your comments");
                     frmvalidator'.$row['id'].'.setAddnlValidationFunction(cmtFinalValidation'.$row['id'].');
                     function cmtFinalValidation'.$row['id'].'(){
                        submitComments(\'\',1,\''.$table.'\','.$row['id'].','.($_SESSION['masterPrefs']['validateComments']=='yes'?'1':'0').',0);
                        return false;
                     }
                  });
                  ';
                  //9-29-25 adapted from _form.php
                  if($_SESSION['masterPrefs']['validateComments']=='yes'){ $html.="
                     var recapVers='".$recapVers."';
                     var recapKey='".accessData('recaptchaKey',$recapVers)."';
                     var recapStr='".time()."';
                     var recapHsh='".hashValue(time())."';";
                  }
                  $html.='
               </script>'.(!empty($recapLoadJS)?$recapLoadJS:'').'
            </div>'; //close comment input div
         }
         $html.='</div>'; //close comments display and input container div
		}
		$html.='<div style="clear:both;"></div></div>'; //close the threadFooter div
	}
	$html.='<div style="clear:both;"></div>'; //clear any lingering floats
	return $html;
}




?>