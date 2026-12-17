<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//get any site structure data from the _site_setup database - read the preferences into global variables
accessData('setupPrefs','structure');
//clean any provided variables
$varList=array('pAct','pgID','placeOpt','pageOpt','topNav','subLocked','savedPageOrder','subPgCt','savedDepth','subDepth','maxDepth');
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
//reset variables
$pageArray=array(); $pageOpts=""; $placeArray=array('BEFORE','AFTER','UNDER','STAND ALONE'); $placeOpts="";
//if pageOpt was sent, it trumps savedPageOrder - which is from the database for existing page records
$p=$pageOpt?explode(".",$pageOpt):($savedPageOrder?explode(".",$savedPageOrder):array());
$curDepth=count($p); $maxDepth=intval($maxDepth); $topNav=intval($topNav); $selectedPageID=0;

//if we are in init mode, and this is an existing record ($pgID will have value) use the stored page data to setup the pageOpt and placeOpt values for this record
//NOTE that we are also modifying the value of $p and $curDepth to reflect this page's relationship to other pages, which is what the user input data will look like
if($pAct=='init' && @$pgID){
	//first determine if this is a stand alone page
	if($p[0]=='STAND ALONE'||$p[0]==''){
		$placeOpt='STAND ALONE'; $pageOpt="";
	//next see if this page comes AFTER any sibling, which will be true if the last number in the pageOrder is greater than 1
	}elseif($p[$curDepth-1]>1){
		$p[$curDepth-1]=($p[$curDepth-1]-=1);
		$placeOpt='AFTER'; $pageOpt=implode(".",$p);
	//next see if this page comes BEFORE any sibling, which will be true if there is another page entry with the last digit 1 higher than this record's last digit
	}else{
		$p[$curDepth-1]=($p[$curDepth-1]+=1);
		$pRes=processDB('query',"SELECT `pageOrder` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder`='".processOrderPos(implode(".",$p),'encode',0,1)."' LIMIT 1");
		if(processDB('rowCt',$pRes)>0){
			$placeOpt='BEFORE'; $pageOpt=implode(".",$p);
		//next see if this page come UNDER any parent, which will be true if it has more than one digit in the pageOrder
		}elseif($curDepth>1){
			$tmp=array_pop($p); $curDepth--;
			$placeOpt='UNDER'; $pageOpt=implode(".",$p);
		}
	}
}

//setup page select
if($pAct=='init'||$pAct=='page'){
	//create an array of all existing pages that appear in the current site hierarchy - excluding unassigned pages, stand alone pages, and the current page and its subpages
	$qry="SELECT `id`,`title`,`pageOrder`".($_SESSION['curPanel']=='_page_setup'?",`subLocked`,`sibLocked`":"")." FROM  `".escapeString($_SESSION['curPanel']).
	"` WHERE `pageOrder`!='' AND `pageOrder`!='STAND ALONE'".($savedPageOrder?" AND `pageOrder` NOT LIKE '".processOrderPos($savedPageOrder,'encode',0,0)."%'":"")." AND `homePg`!='1' ORDER BY `pageOrder`+0 ASC";
	#error_log($qry);
	$pRes=processDB('query',$qry);
	while($pRow=processDB('assoc',$pRes)){
		$pTitle="";
		$p1=processOrderPos($pRow['pageOrder'],'decode',1,0); $pDepth=count($p1);
		$pTitle.=processOrderPos($pRow['pageOrder'],'decode',0,0).'.&nbsp;&nbsp;&#x203a;&nbsp;&nbsp;'.$pRow['title'];
		$pageArray[]=array(processOrderPos($pRow['pageOrder'],'decode',0,0),$pTitle,$pDepth,$pRow['id'],$pRow['subLocked'],$pRow['sibLocked']);
	}
	@processDB('freeRes',$pRes);
	//error_log($subDepth.','.$savedDepth.','.$curDepth.','.$maxDepth);
	//now build the select list, making certain options disabled
	foreach($pageArray as $curPage){
		$pageOpts.='<option value="'.$curPage[0].'"';
		//determine if this option should be disabled or flagged
		$disabled=0; $flagged=0;
		//for topNav pages, disable all non-topNav pages IF topNavLocked structure preference = 1
		if($topNav==1 && $curPage[2]>1 && accessData('structure','topNavLock')){$disabled=1;}
		//if the current page has subLocked = 1, then it cannot have any pages placed under it
		if(@$curPage[4]==1 && $placeOpt=='UNDER'){$flagged=1;}
		//if the current page has sibLocked = 1, then it cannot have any pages placed directly before or after it
		if(@$curPage[5]==1 && ($placeOpt=='BEFORE'||$placeOpt=='AFTER')){$flagged=1;}
		//if stand alone is selected, flag every entry here
		if($placeOpt=='STAND ALONE'){$flagged=1;}
		//if before or after is selected, the current page is NOT a topNav page, but a topNav page is selected, flag it UNLESS topNavLocked structure preference = 0
		if($topNav!=1 && $curPage[2]==1 && accessData('structure','topNavLock') && ($placeOpt=='BEFORE'||$placeOpt=='AFTER')){$flagged=1;}
		//max depth pages should always be unavailable when UNDER is selected
		if($curPage[2]>=$maxDepth && $placeOpt=='UNDER'){$flagged=1;}
		//pages that already have subpages whose cumulative depth is greater than the maxDepth allowed for this site cannot be moved to a tier lower than will allow their subpage tree to stay intact within the maxDepth boundries
		if($subDepth>0 && (($subDepth-$savedDepth)+$curPage[2]-1)>$maxDepth && ($placeOpt=='BEFORE'||$placeOpt=='AFTER')){$flagged=1;}
		if($subDepth>0 && (($subDepth-$savedDepth)+$curPage[2])>=$maxDepth && $placeOpt=='UNDER'){$flagged=1;}
		if($subDepth>0 && (($subDepth-$savedDepth)+$curPage[2])>$maxDepth){$disabled=1;}
	
		//add the disabled flag if required
		if($disabled==1){$pageOpts.=' disabled';}
		//also have the correct list item selected if provided and current page selection hasn't disabled it - OR stand alone isn't selected
		if($pageOpt===$curPage[0] && $disabled!=1 && $flagged!=1 && $placeOpt!='STAND ALONE'){$pageOpts.=' selected'; $selectedPageID=$curPage[3]; /*error_log('pageOpt='.$pageOpt.', selected='.$curPage[0]);*/ /*error_log($curPage[3]);*/}
		//close the option - add flag if requested
		$pageOpts.='>'.$curPage[1].' '.($flagged==1&&$disabled!=1?'(x)':'').'</option>';
	}
}

//setup placement select
if($pAct=='init'||$pAct=='place'){
	foreach($placeArray as $curPlace){
		$placeOpts.='<option value="'.$curPlace.'"';
		//determine if this option should be disabled or flagged
		$disabled=0; $flagged=0;
		switch($curPlace){
			case 'STAND ALONE':
				//topNav pages cannot stand alone if accessData('structure','topNavLock')
				if($topNav==1 && accessData('structure','topNavLock')){$disabled=1;}
				//if the current page has any subpages, it cannot stand alone
				if($subPgCt>0){$disabled=1;}
			break;
			case 'UNDER':
				//topNav pages cannot be under another page if accessData('structure','topNavLock')
				if($topNav==1 && accessData('structure','topNavLock')){$disabled=1;}
				//if the current page has the subpagesLocked field = 1, then it cannot have any pages placed under it
				if($_SESSION['curPanel']=='_page_setup'){
					@$pRes=processDB('query',"SELECT `subLocked` FROM  `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder`='".processOrderPos($pageOpt,'encode',0,1)."' AND `homePg`!='1' LIMIT 1");
					@$pRow=processDB('assoc',$pRes); if(@$pRow['subLocked']==1){$flagged=1;}
				}
				//flag if the current depth = max depth
				if($curDepth>=$maxDepth){$flagged=1;}
				//disable if the current page has subpages that will create a tree deeper than the maxDepth allowed for this site
				if($subDepth>0 && (($subDepth-$savedDepth)+$curDepth)>=$maxDepth){$flagged=1;}
			break;
			case 'BEFORE':
			case 'AFTER':
				//non-topNav pages cannot go before or after topNav pages if accessData('structure','topNavLock')
				if($topNav!=1 && $curDepth==1 && accessData('structure','topNavLock')){$flagged=1;}
				//if the current page has the subpagesLocked field = 1, then it cannot have any pages placed under it
				if($_SESSION['curPanel']=='_page_setup'){
					@$pRes=processDB('query',"SELECT `sibLocked` FROM  `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder`='".processOrderPos($pageOpt,'encode',0,1)."' AND `homePg`!='1' LIMIT 1");
					@$pRow=processDB('assoc',$pRes); if(@$pRow['sibLocked']==1){$flagged=1;}
				}
			break;
		}
		//add the disabled flag if required
		if($disabled==1){$placeOpts.=' disabled';}
		//also have the correct list item selected if provided and current page selection hasn't disabled it - OR if the selection is stand alone and a relative page is selected
		if($placeOpt==$curPlace && $disabled!=1 && $flagged!=1 && !($curPlace=='STAND ALONE' && $pageOpt!="")){
			$placeOpts.=' selected';
		}
		//close the option - add flag if requested
		$placeOpts.='>'.$curPlace.' '.($flagged==1&&$disabled!=1?'(x)':'').'</option>';
	}
	//also get the rowID of the currently selected page, if one is available (any new selections in the page list trigger this list update, so there SHOULD be a page selected)
	if($pAct!='init' && $pageOpt!=""){ //dont run this code on init, since the current ID will have been retrieved in the page setup code above
		@$pRes=processDB('query',"SELECT `id` FROM `".escapeString($_SESSION['curPanel'])."` WHERE `pageOrder`='".processOrderPos($pageOpt,'encode',0,1)."' LIMIT 1");
		if(processDB('rowCt',$pRes)>0){$pRow=processDB('assoc',$pRes); $selectedPageID=$pRow['id']; /*error_log($pRow['id']);*/}
	}
}

//output results - NOTE we're creating and printing a variable HTML value to avoid adding any unwanted whitespace - which freaks out internet explorer... of COURSE.
$retHTML="";
if($pAct=='init'){$retHTML.='<div id="placeSelectDiv" style="display:inline;">';}
if($pAct=='init'||$pAct=='place'){
    $retHTML.='<select name="placeSelect" id="placeSelect" onchange="updatePageOpts(\'page\');"><option value="">-- Select Placement --</option>'.$placeOpts.'</select>';
    $retHTML.='<script type="text/javascript">var selectedPageID='.($selectedPageID?$selectedPageID:0).';</script>';
}
if($pAct=='init'){$retHTML.='</div>&nbsp;:&nbsp;<div id="pageSelectDiv" style="display:inline;">';}
if($pAct=='init'||$pAct=='page'){
	$retHTML.='<select name="pageSelect" id="pageSelect" onchange="updatePageOpts(\'place\');"><option value="">-- Select Relative Page --</option>'.$pageOpts.'</select>';
    $retHTML.='<script type="text/javascript">var selectedPageID='.($selectedPageID?$selectedPageID:0).';</script>';
}
if($pAct=='init'){$retHTML.='</div>';/*<!-- &nbsp;<a id="selectedPageEditLink" href="#" class="underlineHover" style="font-size:10px;font-weight:normal;display:none;">(edit)</a>-->*/}
print $retHTML;


 ?>