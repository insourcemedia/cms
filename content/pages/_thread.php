<?php #error_log('in _thread, recHtmlOnly='.$recHtmlOnly.', rTable='.$rTable);

//setup variables - run the panel setup function so we can get setup data stored within it
#sitePanelSetup(); - done in _setup.php now
//reroute to homepage if for whatever reason the current page's thread is not meant to be displayed - ex. newsletter direct links OK onsite, but NOT showing all in a thread
if(!$recHtmlOnly && $rType!='item' && $pData['threadHide']){header("Location: ".siteHostURL()); exit;}

//using the rTable variable allows for a temporary change to the $page value for setting up records from one page's database on another page 
//using a single category of one page/table's records on another page for example
$rTable=$rTable?$rTable:accessData('pageTableCheck',$aPage?$aPage:$page); 
$prefTbl=$rTable;

//if the current database table is set to never use the thread layout system, skip right to the standard page setup (TLI v2)
if($_SESSION['sitePanels'][$prefTbl]['threadOps']['noThread']){
	require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
}else{
	//get thread options
	//determine showRows by first looking for a preset showRows value for this table, next, if there is no master showRows value OR the current table is categorized, set infinite showRows, otherwise use the masterPrefs showRows value
	$mShowRows=$_SESSION['masterPrefs']['showRows']?$_SESSION['masterPrefs']['showRows']:($_SESSION['masterPrefs']['dispRows']?$_SESSION['masterPrefs']['dispRows']:0);
	$showRows=@$_SESSION['sitePanels'][$prefTbl]['threadOps']['showRows']?$_SESSION['sitePanels'][$prefTbl]['threadOps']['showRows']:
	((($_SESSION['sitePanels'][$prefTbl]['categorized'] && !$_SESSION['sitePanels'][$prefTbl]['noCatThread']) || !$mShowRows)?10000:$mShowRows);
	
	//get other record setup values
	if(!$_SESSION['sitePanels'][$prefTbl]){
		$permalink=0; $comments=0; $rss=0; $share=0; //disable the sharing and commenting options if the current table doesnt have sitePanel values setup (could happen if some page is accessing another DB table)
	}else{
		$permalink=($_SESSION['masterPrefs']['permalinkBtn']=='yes' && !@$_SESSION['sitePanels'][$prefTbl]['threadOps']['noPermalink'])?1:0;
		$comments=($_SESSION['masterPrefs']['enableComments']=='yes' && !@$_SESSION['sitePanels'][$prefTbl]['threadOps']['noComments'])?1:0;
		#$validateComments=($_SESSION['masterPrefs']['validateComments']=='yes' && !@$_SESSION['sitePanels'][$prefTbl]['threadOps']['noValidate'])?1:0;
		$rss=($_SESSION['masterPrefs']['enableRSS']=='yes' && !@$_SESSION['sitePanels'][$prefTbl]['threadOps']['noRSS'])?1:0;
		$share=($_SESSION['masterPrefs']['enableShare']=='yes' && !@$_SESSION['sitePanels'][$prefTbl]['threadOps']['noShare'])?1:0;
	}
	//8-20-26 - setup showAll name and link BEFORE possible switching databases
   if($rType=='item'){
      $showAllName=!empty($pData['navTitle'])?$pData['navTitle']:$pData['title'];
      $showAllLink=prepActionLink($pID,'page','href'); #error_log('pID: '.$pID.', showAllLink: '.$showAllLink);
   }
	//switch databases if needed
	$altDbOpen=accessData('altTableDbCheck','connect',$rTable);
	//show the direct linked item content (this fully replaces any default page setup content for this page)
	if($rType=='item'){ //NOTE - currently using the nav title as the prefered showAllName title if available
		 $pData['actionContent']=setupSingleRecord($rTable,$rData,$comments,$rss,$share,$showAllName,$showAllLink);
	}else{
		//ADD any available items for display (this is in addition to any default page setup content for this page)
		#error_log(convertFromHTML($pData['replaceText']));
		if($pData['replaceText'] && strpos($pData['actionContent'],convertFromHTML($pData['replaceText']))!==false){
			$pData['actionContent']=str_replace(convertFromHTML($pData['replaceText']),setupThreadRecords($rTable,$showRows,$comments,$rss,$share,$permalink,$addFilters,$pData['title']),$pData['actionContent']);
		}else{
			$pData['actionContent'].=setupThreadRecords($rTable,$showRows,$comments,$rss,$share,$permalink,$addFilters,$pData['title']);
		}
	}
	
	//if an alternate database was used for this thread, reconnect to the standard db here
	if($altDbOpen){connectDB();$altDbOpen=0;}
	
	//fetch _page.php for final display of thread items, unless specifically requested to skip (if this thread is included in another page setup and setupThreadRecords() is not called directly)
	if($recHtmlOnly){print $pData['actionContent'];} 
	else/*if(!$skipPageSetup)*/{require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");}
}
?>