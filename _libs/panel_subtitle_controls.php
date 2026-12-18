<!-- additional panel subtitle controls and info -->
<?php 
global $tblHasRows;
if(empty($_SESSION['userProfile']['noEdit'])/* && $tblHasRows*/){ //tblHasRows global setup in checkTableSetup() function call
	
	//setup default values
	$panelFolder=strpos($curPanel,"_folder__")===0?$GLOBALS['tSetupData'][1]:$curPanel; 
	$pControlTotal=!empty($pControlTotalInit)?$pControlTotalInit:0; //will show the total controls currently available
	$pControlInc=!empty($pControlIncInit)?$pControlIncInit:0; //this will increment each time an option link is added
	$pControlDivAlt=""; //possible alt css class to use for the panel options container
	$dID=createID(6); //setup a random ID value for any divs that we do NOT want reopened on page reload
	$panelSgl=$_SESSION['sitePanels'][$curPanel]['sgl']; //shortcut for current panel single title
	$panelPlr=$_SESSION['sitePanels'][$curPanel]['plr']; //shortcut for current panel plural title
	
	//check for required controls
	if(!$_SESSION['sitePanels'][$curPanel]['noTags']&&$_SESSION['sitePanels'][$curPanel]['tagFindReplace']){$showTagFindReplace=1;$pControlTotal++;}
	if($_SESSION['sitePanels'][$curPanel]['subCats']&&$_SESSION['sitePanels'][$curPanel]['subCatFindReplace']){$showSubCatFindReplace=1;$pControlTotal++;}
	if($_SESSION['sitePanels'][$curPanel]['subCatGroups']){$showSubcatGroupList=1;$pControlTotal++;}
	if($curPanel=='_page_setup'||$_SESSION['sitePanels'][$curPanel]['panelFile']=='_ordered_content'){$showEditorOpts=1;$pControlTotal++;$pControlDivAlt=3;}
	if($curPanel=='_page_setup' && accessData('structure','showFooterPagelistSetup')){$pControlTotal++;}
	if($curPanel=='enewsletters'){$showOneTimeMsg=1;$pControlTotal++;$pControlDivAlt=2;}
	if($curPanel=='_usracts' && !empty($_SESSION['sitePanels'][$curPanel]['subscriptionOpts']) && !accessData('accountsSubscriptionsOffsite')){$showBulkUnsubscribe=1;$pControlTotal++;}
	if($curPanel=='_estore_items' && $_SESSION['sitePanels'][$curPanel]['showItemImageSync']){$showItemImageSync=1;$pControlTotal++;}
	if($curPanel=='_estore_items' && accessData('estoreSetup','trackInventory')){$showInventoryReport=1;$pControlTotal++;}
	if($curPanel=='_estore_items' && $_SESSION['sitePanels'][$curPanel]['showRemoteInventorySyncOpt']){$showInventorySync=1;$pControlTotal++;}
	if(($curPanel=='_estore_transactions' && accessData('estoreActive') && !$_SESSION['sitePanels'][$curPanel]['hideOrderTotalsReport']) || $_SESSION['sitePanels'][$curPanel]['showOrderTotalsReport']){$showEstoreTxnOpts=1;$pControlTotal+=2;}
	if(($categorized || $multiCats) && !$noEditCats){$showCats=1;$pControlTotal++;$secondaryCats=$_SESSION['sitePanels'][$curPanel]['secondaryCats'];}
	if(file_exists($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".($_SESSION['sitePanels'][$curPanel]['csvScript']?$_SESSION['sitePanels'][$curPanel]['csvScript']:$curPanel."_csv.php"))){$showCSV=1;$pControlTotal++;}
	if($_SESSION['sitePanels'][$curPanel]['iframeScript'] && file_exists($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$_SESSION['sitePanels'][$curPanel]['iframeScript'])){
      $showCSV=1;$customIframe=$_SESSION['sitePanels'][$curPanel]['iframeScript'];$pControlTotal++; //7-18-23 CMDI members - allow totally custom iframe script at table top
   }
	if($_SESSION['sitePanels'][$curPanel]['showScan']){$showScan=1;$pControlTotal++;}
	if($_SESSION['sitePanels'][$curPanel]['showUpload'] && !isMobileDevice()){$showUpload=1;$pControlTotal++;}
	$GLOBALS['pControlTotal']=$pControlTotal; #error_log('pControlTotal='.$GLOBALS['pControlTotal']);
	//check for comment alerts
	if(($curPanel=='blog'||$curPanel=='news') && $_SESSION['sitePanels'][$curPanel]['threadOps']['noComments']!=1){
		@$cmRes=processDB('query',"SELECT DISTINCT `link` FROM `_comments` WHERE `link` LIKE 'blog|%' AND `approved`='0'");
		if(@processDB('rowCt',$cmRes)>0){
			$subtitleTop.='<span class="bodyBold" style="line-height:18px;">Posts with unapproved comments: 
			<span class="bodyBoldWarning">'.processDB('rowCt',$cmRes).'</span></span><a href="'.$_SERVER['PHP_SELF'].'?curPage=1&newFilters=1&unapproved_comments=1" class="filterTitle" style="text-decoration:none;">&#x203a;&nbsp;Show</a>';
			#$returnData.='<br /><a href="'.$_SERVER['PHP_SELF'].'?curPage=1&newFilters=1&unapproved_comments=1" class="bodyBoldHot">Show posts with unapproved comments ('.processDB('rowCt',$cmRes).' posts)</a>';
			$pControlInc++;
		}
	}
	if($subtitleTop){$pControlTotal++;}
    if($_SESSION['sitePanels'][$curPanel]['pControlDivAltForce']){$pControlDivAlt=$_SESSION['sitePanels'][$curPanel]['pControlDivAltForce'];}
    if($_SESSION['sitePanels'][$curPanel]['pControlTotalForce']){$pControlTotal=$_SESSION['sitePanels'][$curPanel]['pControlTotalForce'];}
    //show inputs if any are available
	if($pControlTotal>0){
		if(!$skipTitleOptsDiv){ #setup links & div containers ?><div class="panelOptionsDiv<?php print $pControlDivAlt; ?>"><div class="panelOptionsLinks<?php print $pControlDivAlt; ?>"><?php }
		
		## INSERT ANY PRESET OR ALERT CONTENT ##
		if($subtitleTop){print $subtitleTop;}
		
		## SETUP CONTROL LINKS ##
		//setup page editor controls
		if($showEditorOpts){
			if(!@$_SESSION['sitePanels'][$curPanel]['noBranchSelect'] && accessData('structure','navDepth')>1){ $pControlInc++;
				$defBranch=$_SESSION['sitePanels'][$curPanel]['defBranchSelect']?$_SESSION['sitePanels'][$curPanel]['defBranchSelect']:'all';
				$curBranch=$_SESSION['pBranch'.$curPanel]=$GLOBALS['pBranch']?$GLOBALS['pBranch']:($_SESSION['pBranch'.$curPanel]?$_SESSION['pBranch'.$curPanel]:$defBranch);
				if($GLOBALS['newFilters']||$GLOBALS['useSavedFilters']){
					$sel='<em>search results</em>';
				}else{
					//create select list of branch options
					$sel='<select onchange="filterSiteBranch(this.value);"><option value="all">All</option>
					<option value="L1"'.($curBranch=='L1'?' selected':'').'>Top Level Only</option>'.
					($_SESSION['sitePanels'][$curPanel]['includeBranchSelectL2']?'<option value="L2"'.($curBranch=='L2'?' selected':'').'>Level 1 &amp; 2 Only</option>':'');
					@$pRes=processDB('query',"SELECT `id`,`title`,`navTitle`,`pageOrder` FROM  `".escapeString($curPanel)."` WHERE `topNav`='1' ORDER BY `pageOrder` ASC");
					while(@$pRow=processDB('assoc',$pRes)){
						#$pOrderDisp=processOrderPos($pRow['pageOrder'],'decode');
						$sel.='<option value="'.substr($pRow['pageOrder'],0,2).'"'.($curBranch==substr($pRow['pageOrder'],0,2)?' selected':'').'>'./*$pOrderDisp.'. &#x203a; '.*/($pRow['navTitle']?$pRow['navTitle']:$pRow['title']).'</option>';
					}
					$sel.='<option value="STAND"'.($curBranch=='STAND'?' selected':'').'>Stand Alone Pages</option></select>'; 
				} ?>
                <span id="groupDiv_showBranch">
                    <span class="bodyBold" style="margin-right:5px;">Branch/Page Display:</span><?php print $sel; ?>
                    <script type="text/javascript">
                        function filterSiteBranch(showBranch){
                            randomNum=Math.floor(Math.random()*1001);
                            $("#pBranch").val(showBranch);
                            $("#tableForm").attr('action','/_libs/panel_setup.php?rand='+randomNum).trigger("submit");
                        }
                    </script>
                    <input type="hidden" name="pBranch" id="pBranch" value="<?php print $curBranch; ?>" />
                </span>
                <!--<span class="panelOptsDivider">&nbsp;&nbsp;</span>-->
            <?php } 
			if($curPanel=='_page_setup' && accessData('structure','showFooterPagelistSetup')){ $pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
                <span id="groupDiv_footerPages" class="handCursor">
               		<a href="javascript:void(0);" onclick="toggleContDiv('footerPages','Hide Footer Page Links|1','','Show Footer Page Links','','',250,1);" 
                    style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_footerPages"><img id="divTogSign_footerPages" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="footer pages"  
                    onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                    id="divTogTitle_footerPages">Show Footer Page Links</span></a>
                </span>
            <?php #require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_txn_purchases.php"); 
			}
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
			<span id="groupDiv_findReplace" class="handCursor">
                <a href="javascript:void(0);" onclick="toggleContDiv('findReplace','image','','','','',250,1);" style="text-decoration:none;font-size:1<?php 
				print $pControlTotal>1 || (!$_SESSION['sitePanels'][$curPanel]['noBranchSelect'] && accessData('structure','navDepth')>1)?1:2; ?>px;" id="title_findReplace"><img 
                id="divTogSign_findReplace" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="find and replace"  
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_findReplace">Find &amp; Replace</span></a>
            </span>
            <?php
		}
		//setup one-time message send
		if($showOneTimeMsg){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_msgOpts" class="handCursor">
                <a href="javascript:void(0);" onclick="goURL('/_panels/admin/_enewsletters_send.php?mAct=edit&mID=0&mOneTime=1','popup','980','<?php print accessData('HTMLnewsletterEditorH')+310; ?>','1','1');" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_msgOpts"><img 
                id="divTogSign_msgOpts" src="/_images/shared/icon_email_norm.png" alt="send one-time message" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;position:relative;" align="absbottom" /><span 
                id="divTogTitle_msgOpts" style="position:relative;top:-<?php print $pControlTotal>1?1:0; ?>px;">Compose One-Time Message</span></a>
            </span>
		<?php }
		//setup categories link
		if($showCats){ 
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php }
			$catTogTitle=$_SESSION['sitePanels'][$curPanel]['catTitleExact']?$_SESSION['sitePanels'][$curPanel]['catTitleExact']:
			(ucwords(@$_SESSION['sitePanels'][$curPanel]['catTitle']?$_SESSION['sitePanels'][$curPanel]['catTitle']:$panelSgl).' Categories'); ?>
            <span id="groupDiv_catOpts" class="handCursor">
                <a href="javascript:void(0);" onclick="toggleContDiv('catOpts','Hide <?php print $catTogTitle; ?>|1','','Show <?php print $catTogTitle; ?>','','',250,1);" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_catOpts"><img 
                id="divTogSign_catOpts" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="organize categories"  
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_catOpts">Show <?php print $catTogTitle; ?></span></a>
            </span>
		<?php }
		//setup subcat group titles
		if($showSubcatGroupList){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } 
			$subcatTogTitle=$_SESSION['sitePanels'][$curPanel]['subcatTitleExact']?$_SESSION['sitePanels'][$curPanel]['subcatTitleExact']:
			(ucwords(@$_SESSION['sitePanels'][$curPanel]['subcatTitle']?$_SESSION['sitePanels'][$curPanel]['subcatTitle']:$panelSgl).' Subcategories'); ?>
            <span id="groupDiv_subcatGroupTitles" class="handCursor">
                <a href="javascript:void(0);" onclick="toggleContDiv('subcatGroupTitles','Hide <?php print $subcatTogTitle; ?>|1','','Show <?php print $subcatTogTitle; ?>','','',250,1);" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_subcatGroupTitles"><img 
                id="divTogSign_subcatGroupTitles" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="subcat group titles"  
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_subcatGroupTitles">Show <?php print $subcatTogTitle; ?></span></a>
            </span>
		<?php }
		//setup subcat find replace
		if($showSubCatFindReplace){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_subcatFindReplace" class="handCursor">
                <a href="javascript:void(0);" onclick="toggleContDiv('subcatFindReplace','image','','','','',250,1);" style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_subcatFindReplace"><img 
                id="divTogSign_subcatFindReplace" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="subcat find and replace"  
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_subcatFindReplace"><?php print $_SESSION['sitePanels'][$curPanel]['subcatTitleExact']?$_SESSION['sitePanels'][$curPanel]['subcatTitleExact']:'Subcategory'; ?> Find-Replace</span></a>
            </span>
		<?php }
		//setup tag find replace
		if($showTagFindReplace){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_tagFindReplace" class="handCursor">
                <a href="javascript:void(0);" onclick="toggleContDiv('tagFindReplace','image','','','','',250,1);" style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_tagFindReplace"><img 
                id="divTogSign_tagFindReplace" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="tag find and replace"  
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_tagFindReplace">Tag Find-Replace</span></a>
            </span>
		<?php }
		//setup CSV upload link
		if($showCSV){ 
			$csvTitle=$_SESSION['sitePanels'][$curPanel]['csvTitle']?$_SESSION['sitePanels'][$curPanel]['csvTitle']:ucwords($panelSgl).' Records';
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
			<span id="groupDiv_csvOpts<?php print $dID; ?>" class="handCursor">
                <a href="javascript:void(0);" onclick="toggleContDiv('csvOpts<?php print $dID; ?>','Hide <?php print ucwords($csvTitle); ?>|1','','Upload <?php print ucwords($csvTitle); ?>','','',250,1);" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_csvOpts<?php print $dID; ?>"><img 
                id="divTogSign_csvOpts<?php print $dID; ?>" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="upload records"  
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_csvOpts<?php print $dID; ?>">Upload <?php print ucwords($csvTitle); ?></span></a>
			</span>
		<?php }
		//show subscriber bulk unsubscribe
		if($showBulkUnsubscribe){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
			<span id="groupDiv_bulkSubOpts<?php print $dID; ?>" class="handCursor">
                <a href="javascript:void(0);" onclick="toggleContDiv('bulkSubOpts<?php print $dID; ?>','Hide Bulk Unsubscribe|1','','Bulk Unsubscribe','','',250,1);" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_bulkSubOpts<?php print $dID; ?>"><img 
                id="divTogSign_bulkSubOpts<?php print $dID; ?>" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="upload records"  
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_bulkSubOpts<?php print $dID; ?>">Bulk Unsubscribe</span></a>
			</span>
		<?php }
		//setup mult-upload link
		if($showUpload){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php }
			//if showing uploader, setup upload folder and post-processing variables - custom values provided in showUpload array if avaialble
			$uploadArgs=is_array($_SESSION['sitePanels'][$curPanel]['showUpload'])?$_SESSION['sitePanels'][$curPanel]['showUpload']:array('File',$panelFolder,'',1,0); //array(displayName, uploadDir, fileCol, updateTable, allowOverwrite) ?>
			<span id="groupDiv_uploaderOpts<?php print $dID; ?>" class="handCursor">
				<a href="javascript:void(0);" onclick="toggleContDiv('uploaderOpts<?php print $dID; ?>','Hide Batch Upload|1','','Batch <?php print $uploadArgs[0]; ?> Upload','','',250,1);" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_uploaderOpts<?php print $dID; ?>"><img 
				id="divTogSign_uploaderOpts<?php print $dID; ?>" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="batch file upload" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_uploaderOpts<?php print $dID; ?>">Batch <?php print $uploadArgs[0]; ?> Upload</span></a>
			</span>
		<?php } 
		//setup scan link
		if($showScan){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_scanOpts" class="handCursor">
			    <a href="javascript:void(0);" onclick="scanUploadFolder('<?php print $panelFolder; ?>','<?php print $panelPlr; ?>',<?php print strpos($curPanel,"_folder__")===0?0:1; ?>);" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_scanOpts"><img 
                id="divTogSign_scanOpts" src="/_images/shared/icon_reloadGreen_norm.png" alt="scan upload folder" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_scanOpts">Scan Upload Folder</span></a>
			</span>
		<?php }
		//setup estore item image scan link
		if($showItemImageSync){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_scanStoreImgOpts" class="handCursor">
			    <a href="javascript:void(0);" onclick="syncStoreItemImages();" 
                style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_scanStoreImgOpts"><img 
                id="divTogSign_scanStoreImgOpts" src="/_images/shared/icon_reloadGray_over.png" alt="scan for item images" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><span 
                id="divTogTitle_scanStoreImgOpts">Image Scan</span></a><a href="/_panels/admin/_estore_items_image_scan.php" target="_blank" style="position:relative;left:4px;"><img src="/_images/shared/icon_smGo.gif" alt="scan page" /></a>
			</span>
            <script type="text/javascript">
				function syncStoreItemImages(){
					if(confirm("Please confirm you wish to scan the estore images directory for unmatched item images.")){
						$("#divTogTitle_scanStoreImgOpts").html('<span class="bodySmallLiteGrayBold">..Sync in progress..</span>');
						$.get("/_panels/admin/_estore_items_image_scan.php?ajax=1",{},function(data){
							alert(data);
							$("#divTogTitle_scanStoreImgOpts").html('Image Scan');
							if(data.indexOf('Error')==-1){top.refreshPanel();}
						});
					}
				}
			</script>
		<?php }
		//setup inventory sync link - currently just for zubaz.com
		if($showInventorySync){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_invSync" class="handCursor">
                <a href="javascript:void(0);" onclick="remoteInventorySync();" style="text-decoration:none;font-size:11px;" id="title_invSync"><img 
                id="divTogSign_invSync" src="/_images/shared/icon_reloadGray_over.png" alt="inventory sync" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:7px;position:relative;" /><span 
                id="divTogTitle_invSync">Remote Inventory Sync</span></a>
            </span>
            <script type="text/javascript">
                function remoteInventorySync(){
					if(confirm("Please confirm you wish to immediately sync store inventory with Distributor. This will overwrite all local inventory values.")){
						$("#divTogTitle_invSync").html('<span class="bodySmallLiteGrayBold">..Sync in progress..</span>');
						$.get("/content/includes/_estore/inventory-sync.php?invOnly=1&ajax=1&isDev=0",{},function(data){
							data=data.split('|');
							if(data[0]=='success'){
								alert("Inventory sync successful.\n"+(data[1]?" "+data[1]+".":""));
								top.refreshPanel();
							}else{ //if(data[0]==""||data[0]=='error'){
								alert('Sync Error: '+(data[1]?data[1]:"no data returned"));
								$("#divTogTitle_invSync").html('Inventory Sync');
							}
						});
					}
                }
            </script>
		<?php }
		//setup inventory reporting link 
		if($showInventoryReport){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_invReport" class="handCursor">
			    <a href="/_inventoryreport?tp=html" target="_blank" style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_invReport"><img 
                id="divTogSign_invReport" src="/_images/shared/icon_document_sm.png" alt="low inventory report" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;position:relative;top:2px;" /><span 
                id="divTogTitle_invReport">Low Inventory Report</span></a>
			</span>
		<?php }
		//setup order totals reporting link 
		if($showEstoreTxnOpts){
			$pControlInc++; if($pControlInc>1){ ?><span class="panelOptsDivider">&nbsp;&nbsp;</span><?php } ?>
            <span id="groupDiv_ordTotReport<?php print $dID; ?>" class="handCursor">
				<a href="javascript:void(0);" onclick="toggleContDiv('ordTotReport<?php print $dID; ?>','Order Totals Report|1','','Order Totals Report','','',250,1);" 
			    style="text-decoration:none;font-size:1<?php print $pControlTotal>1?1:2; ?>px;" id="title_ordTotReport<?php print $dID; ?>"><img 
				id="divTogSign_ordTotReport<?php print $dID; ?>" src="/_images/shared/icon_arrowRedSmall_closed.png" alt="Order totals report" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;" /><!--<img 
                id="divTogSign_ordTotReport<?php print $dID; ?>" src="/_images/shared/icon_document_sm.png" alt="order totals report" 
                onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" style="margin-right:5px;position:relative;top:2px;" />--><span 
                id="divTogTitle_ordTotReport<?php print $dID; ?>">Order Totals Report</span></a>
			</span>
            <?php //setup any additional process or shipment alerts
            if(empty($canadaAdmin)){
               print str_replace('<br />','<span class="panelOptsDivider">&nbsp;&nbsp;</span>&nbsp;',tableStatsDisplay(array('processPending'=>1,'notDeleted'=>1))).'&nbsp;';
               if(accessData('txnShowShipping')){print str_replace('<br />','<span class="panelOptsDivider">&nbsp;&nbsp;</span>&nbsp;',tableStatsDisplay(array('shipPending'=>1,'notDeleted'=>1))).'&nbsp;';}
            }
		}
		if(!$skipTitleOptsDiv){ #close links container ?><!--close-controls--></div><?php }
		
		#############################
		## NEXT SETUP CONTROL DIVS ##
		#############################
		
		//setup order totals reporting opts 
		if($showEstoreTxnOpts){ #error_log($canadaAdmin); ?>
            <div id="contDiv_ordTotReport<?php print $dID; ?>" style="display:none;" class="barBlue">
            	<div style="padding:15px;"><?php
					//generate start and stop date select lists - based on date select setup in record_filters.php
					#$fHTML=prepFilters(array(array('title'=>'Transaction&nbsp;<br>Dates','type'=>'dbDateSpan','column'=>'submitDate','filterName'=>'ordTotDates','isInt'=>1)),"",1,1);
					$dateVars=array('month'=>'n','day'=>'j','year'=>'Y'); $dInputs=array(); $dCurDate=array('day'=>date('j',time()),'month'=>date('n',time()),'year'=>date('Y',time()));
					@$ckStartRow=processDB('queryAssoc',("SELECT `submitDate` FROM `_estore_transactions` ORDER by `submitDate` ASC LIMIT 1"));
					$yrStart=date("Y",@$ckStartRow['submitDate']?$ckStartRow['submitDate']:time()); #error_log('first submitDate='.$ckStartRow['submitDate']);
					$yrEnd=date("Y",time());
					//now set up values for the date select boxes
					foreach($dateVars as $name => $code){
						if(strpos($name,'month')===0){$numList=array(1,12);}
						if(strpos($name,'day')===0){$numList=array(1,31);}
						if(strpos($name,'year')===0){$numList=array($yrStart,$yrEnd);}
						for($i=1;$i<=2;$i++){
							//now set up each date select list
							$fSelect='<select name="ordTotReport_'.$name.$i.'" id="ordTotReport_'.$name.$i.'">';
							for($ii=$numList[0];$ii<=$numList[1];$ii++){
								$fSelect.='<option value="'.$ii.'"'.($ii==$dCurDate[$name]?' selected':'').'>'.$ii.'</option>';
							}
							$fSelect.='</select>';
							//now use the name variable to hold the select data for this specific select list
							$dInputs[$name.$i]=$fSelect;
						}
					}
               $countrySelect=array();
               if(!empty($canadaAdmin)){
                  $cName='Canada'; $cLen=strlen($cName);
                  $cVal='(shipping LIKE \'%;s:'.$cLen.':"'.$cName.'";%\' OR billing LIKE \'%;s:'.$cLen.':"'.$cName.'";%\')';
                  print '<input type="hidden" id="repCountry" value="'.urlencode(encryptData(accessData('encstr'),base64_encode($cVal),1)).'" />';}
               else{
                  if($_SESSION['masterPrefs']['canadaShipping']||$_SESSION['masterPrefs']['globalShipping']){
                     #function selectLists($selectName,$type,$liveVal="",$onChange="",$urlEncode=1,$style="",$class="",$selectDef="",$args=array(),$wcag=""){
                     $cList=selectLists('country',($_SESSION['masterPrefs']['globalShipping']?'countries':'usCanada'),'','retarray',0,'','','All Countries');
                     foreach($cList as $cName){
                        $cLen=strlen($cName);
                        $cVal='(shipping LIKE \'%;s:'.$cLen.':"'.$cName.'";%\' OR billing LIKE \'%;s:'.$cLen.':"'.$cName.'";%\')';
                        $countrySelect[]='<option value="'.urlencode(encryptData(accessData('encstr'),base64_encode($cVal),1)).'">'.$cName.'</option>'; 
                     }
                  }
               }
					print '<table border="0" cellpadding="6" cellspacing="0">
					<tr><td align="right">Report Start Date:</td><td align="left"><nobr>'.$dInputs['month1']." / ".$dInputs['day1']." / ".$dInputs['year1'].'</nobr></td></tr>
					<tr><td align="right">Report End Date:</td><td align="left"><nobr>'.$dInputs['month2']." / ".$dInputs['day2']." / ".$dInputs['year2'].'</nobr></td></tr>
					<tr><td align="right">Report Content:</td><td align="left"><select id="repContent"><option value="all">Daily Totals &amp; Item Details</option><option value="shiptotals">Daily Totals &amp; Ship Details</option>
					<option value="totals">Daily Totals Only</option><option value="items">Item Details Only</option></select></td></tr>
					<tr><td align="right">Report Only Item&nbsp;<br />Name or Number:</td><td align="left"><input type="text" id="orderTotItemSearch" value="" style="width:150px;" /></td></tr>'.
               ($countrySelect?'<tr><td align="right">Country:</td><td align="left"><select id="repCountry">'.implode(' ',$countrySelect).'</select></td></tr>':'').
					'<tr><td align="right"><label for="orderTotPaidOnly">Sale or Auth Only:</label><div style="font-size:.9em;color:#999;">(no eCheck/pending)</div></td><td align="left"><input type="checkbox" id="orderTotPaidOnly" value="1" /></td></tr>
					</table>';
					?>
               <div style="padding-top:15px;">
                  <a href="javascript:void(0);" onClick="orderTotalsReport();" id="OrderTotalsGoBtn" target="_blank" class="cssBtn" style="margin-left:15px;"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Show Report</a> 
               </div>
					<script type="text/javascript">
                  function orderTotalsReport(){//alert(encodeURIComponent($("#orderTotItemSearch").val())); return;
							stDt=$("#ordTotReport_year1").val()+'-'+$("#ordTotReport_month1").val()+'-'+$("#ordTotReport_day1").val();
							spDt=$("#ordTotReport_year2").val()+'-'+$("#ordTotReport_month2").val()+'-'+$("#ordTotReport_day2").val();
							repURL='/_ordertotalsreport?tp=html&st='+stDt+'&sp='+spDt+'&rc='+encodeURIComponent($("#repContent").val())+'&ft='+encodeURIComponent($("#orderTotItemSearch").val())+'&pd='+($("#orderTotPaidOnly").prop('checked')?1:0);
                     if($("#repCountry").length>0){repURL+='&fl='+$("#repCountry").val();}
							$("#OrderTotalsGoBtn").attr('href',repURL).trigger('click');
                  }
               </script>
               <div style="clear:both;"></div>
            </div>
         </div>
      <?php }
		//show page editor opts
		if($showEditorOpts){ 
			if($curPanel=='_page_setup' && accessData('structure','showFooterPagelistSetup')){ ?>
           	<div id="contDiv_footerPages" style="display:none;">
				<script language="JavaScript" type="text/javascript" src="/_js/footerPageEdit.js"></script>
                <div style="padding-top:2px;">
                    <table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td>
                        <div id="inputsDispDiv" style="position:relative;"><!--this div needed for positioning upload buttons-->
                            <table border="0" cellpadding="0" cellspacing="0" id="catTable" class="formTable" style="background:#fff;width:100%;">
                                <tr class="tableHeaderAjax">
                                <td class="bodyBold" align="center" width="5%">Remove</td>
                                <td class="bodyBold" align="center" width="5%">Edit</td>
                                <td class="bodyBold" align="center" width="5%">Order</td>
                                <td class="bodyBold" align="left" width="25%" style="white-space:nowrap;">Footer Page Link</td>
                                <td class="bodyBold" align="left" width="20%" style="white-space:nowrap;">Alternate Title</td>
                                <td class="bodyBold" align="left" width="20%" style="white-space:nowrap;">Alt Mobile Title</td>
                                <td class="bodyBold" align="left" width="5%" style="white-space:nowrap;">Mobile Show</td>
                                <td class="bodyBold" align="left" width="5%">Published</td>
                                </tr>
                                <!--footer page lines will be added here-->
                                <?php
                                @$ftRes=processDB('query',"SELECT * FROM `_site_setup` WHERE `name`='footer_pages' LIMIT 1");
                               	@$ftRow=processDB('assoc',$ftRes);
							   	@$ftPages=$ftRow['prefs']?unserialize($ftRow['prefs'],['allowed_classes'=>false]):array();
							    @$rCt=count($ftPages);
                                $newRow=1;
                                $route='display';
                               	foreach($ftPages as $ftPg){
                                    $rID=$ftPg['id']; 
                                    $rLn=$ftPg['order'];
                                    $rPg=$ftPg['pID']; 
									$rTl=$ftPg['altTitle'];
									$rMt=$ftPg['altMobTitle'];
									$rMb=$ftPg['mobile'];
                                    $rPb=$ftPg['approved'];
                                    include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_page_setup_footer_input.php");
                                } ?>
                            </table>
                        </div>
                        <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:100%;">
                            <tr>
                            <td align="center"><div style="padding:3px 0px 4px 0px;white-space:nowrap;"><a href="javascript:void(0);" onclick="catAddLine(1);" style="font-size:12px;"><img 
                            id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; Add Footer Page</a>&nbsp;&nbsp;<span style="font-weight:bold;">|</span>&nbsp;&nbsp;<span id="saveCatsBtn"><a 
                            href="javascript:void(0);" onclick="catSaveChanges(1);" style="font-size:12px;"><img id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_checkLg.png" border="0" alt="" />&nbsp; Save Changes</a></span>&nbsp;&nbsp;<span 
                            style="font-weight:bold;">|</span>&nbsp;&nbsp;<span id="saveCatsBtn"><a href="javascript:void(0);" onclick="top.refreshPanel();" style="font-size:12px;"><img 
                            id='msgCancel_' name='msgCancel_' src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp; Cancel Changes</a></span></div></td>
                            </tr>
                        </table>
                    </td></tr></table>
                </div>
            </div>
            <?php } ?>
        	<div id="contDiv_findReplace" style="display:none;width:500px;">
                <table border="0" cellpadding="3" cellspacing="0" class="rowOdd" style="width:100%;margin-bottom:5px;border:1px solid #a2a2a2;">
                    <tr>
                    <td align="left" colspan="2" class="bodyBold tableHeader" style="border-bottom:1px solid #a2a2a2;padding:8px;">Find and replace page content 
                    <!--&nbsp;<span style="float:right;color:#666;"><a href="javascript:void(0);" onclick="toggleContDiv('findReplace','image','','','','',250,0);">close</a></span>--></td>
                    </tr><tr>
                    <td align="right" class="bodyBold" style="padding-top:6px;">Find:</td>
                    <td align="left" style="padding-top:6px;"><textarea id="fr_find" name="fr_find" rows="5" cols="50"><?php print $GLOBALS['fr_find']; ?></textarea></td>
                    </tr><tr>
                    <td align="right" class="bodyBold">Replace:</td>
                    <td align="left"><textarea id="fr_replace" name="fr_replace" rows="5" cols="50"><?php print $GLOBALS['fr_replace']; ?></textarea>
                    	<div style="white-space:nowrap;font-style:italic;color:#000066;padding-top:5px;font-size:11px;">(leave blank to delete "find" content)</div></td>
                    </tr><tr>
                    <td align="right">&nbsp;</td>
                    <td align="left">
                    <div class="cssBtn" style="display:block;float:left;margin:5px 10px 5px 0px;">
                        <nobr><a href="javascript:void(0);" onclick="tblFindAndReplace('<?php print $curPanel; ?>','actionContent','fr');" class="cssBtnHot">
                        <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;<span id="fr_findReplaceBtnTxt">Submit</span>&nbsp;</a></nobr>
                    </div>
                    <div class="cssBtn" style="display:block;float:left;margin:5px 0px 5px 0px;">
                        <a href="javascript:void(0);" onclick="$('#fr_find').val('');$('#fr_replace').val('');" class="cssBtnHot">
                        <img src="/_images/shared/icon_reset.gif" border="0" alt="" />&nbsp;Reset&nbsp;</a>
                    </div>
                    </td>
                    </tr>
                </table>
            </div>
        <?php }
		//setup subcat find replace
		if($showSubCatFindReplace){ ?>
			<div id="contDiv_subcatFindReplace" style="display:none;width:500px;">
                <table border="0" cellpadding="3" cellspacing="0" class="rowOdd" style="width:100%;margin-bottom:5px;border:1px solid #a2a2a2;">
                    <tr>
                    <td align="left" colspan="2" class="bodyBold tableHeader" style="border-bottom:1px solid #a2a2a2;padding:8px;">
                     Find and replace <?php print strtolower($_SESSION['sitePanels'][$curPanel]['subcatTypeTitleExact']?$_SESSION['sitePanels'][$curPanel]['subcatTypeTitleExact']:($_SESSION['sitePanels'][$curPanel]['subcatTitleExact']?$_SESSION['sitePanels'][$curPanel]['subcatTitleExact']:'a subcategory')); ?> value 
                    <!--&nbsp;<span style="float:right;color:#666;"><a href="javascript:void(0);" onclick="toggleContDiv('tagFindReplace','image','','','','',250,0);">close</a></span>--></td>
                    </tr><tr>
                    <td align="right" class="bodyBold" style="padding-top:6px;">Find:</td>
                    <td align="left" style="padding-top:6px;"><input type="text" id="sfr_find" name="sfr_find" style="width:150px;" value="<?php print $GLOBALS['sfr_find']; ?>" /> <?php
                    if(!$_SESSION['sitePanels'][$curPanel]['subCatGroups']){ ?>&nbsp;or&nbsp;
                    <select id="sfr_find_list" name="sfr_find_list" style="width:170px;"><option value="">-- Select Subcategory --</option><?php
                    $allSubCats=array();
					@$cRes=processDB('query',"SELECT DISTINCT `subcategory` FROM `".$curPanel."`");
					if(@processDB('rowCt',$cRes)>0){
						while(@$cRow=processDB('assoc',$cRes)){
							$curSubCats=explode(',',$cRow['subcategory']);
							foreach($curSubCats as $curSubCat){
								$curSubCat=trim($curSubCat);
								if($curSubCat && !in_array($curSubCat,$allSubCats)){$allSubCats[]=$curSubCat;}
							}
						}
						natsort($allSubCats);
						foreach($allSubCats as $curSubCat){
							print '<option value="'.str_replace('"','',$curSubCat).'">'.$curSubCat.'</option>';
						}
					}
					?></select><?php } ?></td>
                    </tr><tr>
                    <td align="right" class="bodyBold">Replace:</td>
                    <td align="left"><input type="text" id="sfr_replace" name="sfr_replace" style="width:150px;" value="<?php print $GLOBALS['sfr_replace']; ?>" />&nbsp; 
                    <span style="white-space:nowrap;font-style:italic;color:#000066;">(leave blank to delete "find" subcategory)</span></td>
                    </tr><tr>
                    <td align="right">&nbsp;</td>
                    <td align="left">
                    <div class="cssBtn" style="display:block;float:left;margin:5px 10px 5px 0px;">
                        <nobr><a href="javascript:void(0);" onclick="tblFindAndReplace('<?php print $curPanel; ?>','subcategory','sfr','<?php print $_SESSION['sitePanels'][$curPanel]['multiSubCats']?',':''; ?>',0);" class="cssBtnHot">
                        <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;<span id="sfr_findReplaceBtnTxt">Submit</span>&nbsp;</a></nobr>
                    </div>
                    <div class="cssBtn" style="display:block;float:left;margin:5px 0px 5px 0px;">
                        <a href="javascript:void(0);" onclick="$('#sfr_find').val('');$('#sfr_replace').val('');" class="cssBtnHot">
                        <img src="/_images/shared/icon_reset.gif" border="0" alt="" />&nbsp;Reset&nbsp;</a>
                    </div>
                    </td>
                    </tr>
                </table>
            </div>
		<?php }
		//setup tag find replace
		if($showTagFindReplace){ ?>
			<div id="contDiv_tagFindReplace" style="display:none;width:500px;">
                <table border="0" cellpadding="3" cellspacing="0" class="rowOdd" style="width:100%;margin-bottom:5px;border:1px solid #a2a2a2;">
                    <tr>
                    <td align="left" colspan="2" class="bodyBold tableHeader" style="border-bottom:1px solid #a2a2a2;padding:8px;">Find and replace a content tag 
                    <!--&nbsp;<span style="float:right;color:#666;"><a href="javascript:void(0);" onclick="toggleContDiv('tagFindReplace','image','','','','',250,0);">close</a></span>--></td>
                    </tr><tr>
                    <td align="right" class="bodyBold" style="padding-top:10px;">Find:</td>
                    <td align="left" style="padding-top:10px;"><input type="text" id="tfr_find" name="tfr_find" style="width:150px;" value="<?php print $GLOBALS['tfr_find']; ?>" /> &nbsp;or&nbsp;
                    <select id="tfr_find_list" name="tfr_find_list" style="width:156px;"><option value="">-- Select Tag --</option><?php
                    $allTags=array();
					@$tRes=processDB('query',"SELECT `tags` FROM `".$curPanel."`");
					if(@processDB('rowCt',$tRes)>0){
						while(@$tRow=processDB('assoc',$tRes)){
							$curTags=explode(',',$tRow['tags']);
							foreach($curTags as $tag){
								$tag=strtolower(trim($tag));
								if($tag!=""){
									if(!array_key_exists($tag,$allTags)){$allTags[$tag]=0;}
									$allTags[$tag]+=1;
								}
							}
						}
						ksort($allTags); $sortedTags=array();
						foreach($allTags as $t => $c){
							$c=str_pad($c,3,"0",STR_PAD_LEFT);
							if(!array_key_exists('_'.$c,$sortedTags)){$sortedTags['_'.$c]=array();}
							$sortedTags['_'.$c][]=$t;
						}
						krsort($sortedTags);
						foreach($sortedTags as $c => $tags){
							natsort($tags);
							foreach($tags as $t){
								print '<option value="'.str_replace('"','',$t).'">'.intval(substr($c,1)).' &#x203a; '.$t.'</option>';
							}
						}
					}
					?></select></td>
                    </tr><tr>
                    <td align="right" style="padding-top:6px;" class="bodyBold">Replace:</td>
                    <td align="left" style="padding-top:6px;"><input type="text" id="tfr_replace" name="tfr_replace" style="width:150px;" value="<?php print $GLOBALS['tfr_replace']; ?>" />&nbsp; 
                    <span style="white-space:nowrap;font-style:italic;color:#000066;">(leave blank to delete "find" tag)</span></td>
                    </tr><tr>
                    <td align="right">&nbsp;</td>
                    <td align="left">
                    <div class="cssBtn" style="display:block;float:left;margin:5px 10px 8px 0px;">
                        <nobr><a href="javascript:void(0);" onclick="tblFindAndReplace('<?php print $curPanel; ?>','tags','tfr',',',1);" class="cssBtnHot">
                        <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;<span id="tfr_findReplaceBtnTxt">Submit</span>&nbsp;</a></nobr>
                    </div>
                    <div class="cssBtn" style="display:block;float:left;margin:5px 0px 8px 0px;">
                        <a href="javascript:void(0);" onclick="$('#tfr_find').val('');$('#tfr_replace').val('');" class="cssBtnHot">
                        <img src="/_images/shared/icon_reset.gif" border="0" alt="" />&nbsp;Reset&nbsp;</a>
                    </div>
                    </td>
                    </tr>
                </table>
            </div>
		<?php }
		//setup mult-upload div
		if($showUpload){ ?>
			<script language="JavaScript" type="text/javascript" src="/_js/multiFileUploader.js"></script>
            <div id="mfu_uploadingOverlay" class="mfu_uploadingOverlay">
               <div id="mfu_uploadingTitle" class="mfu_uploadingTitle">Uploading Images/Files</div>
               <div id="mfu_overallProgress" class="mfu_overallProgress">
                  <div id="mfu_overallProgressBar" class="mfu_overallProgressBar"></div>
               </div>
            </div>
            <div id="contDiv_uploaderOpts<?php print $dID; ?>" style="display:none;width:500px;position:relative;">
				<div id="imageUploadDiv_<?php print $rID; ?>" style="position:relative;padding:10px 0px 10px 0px;">
                    <div id="mfu_enclose" class="mfu_enclose">
                        <form action="#" enctype="multipart/form-data">
                            <div id="mfu_results" class="mfu_results">
                                <div id="mfu_uploadFiles" class="mfu_uploadFiles">
                                    <div style="font-weight:bold;border-bottom:1px solid #ccc;padding-bottom:8px;">
                                        Selected <?php print $uploadArgs[0]; ?>s
                                        <a id="mfu_uploadCancel" class="mfu_uploadCancel" href="javascript:void(0);" onmouseover="top.imageSwap('enter','mfu_uploadCancelImg','navBottom');" onmouseout="top.imageSwap('leave','mfu_uploadCancelImg','navBottom');"
                                        style="text-decoration:none;"><img id="mfu_uploadCancelImg" class="mfu_uploadCancelImg" src="/_images/shared/icon_removeLg_norm.png" border="0" alt="cancel" style="margin-right:3px;" /><span 
                                        style="position:relative;top:-2px;">Cancel</span></a> <a href="javascript:void(0);" onclick="triggerMultiFileUpload('mfu');" class="cssBtn" 
                                        style="float:right;margin-right:10px;position:relative;top:-3px;"><img src="/_images/shared/icon_up.gif" border="0" alt="" /> Upload Now</a>
                                    </div>
                                    <div id="mfu_uploadFileList" class="mfu_uploadFileList"></div>
                                </div>
                            </div>
                            <div id="mfu_inputs" class="mfu_inputs">
                                <!-- The fileinput-button span is used to style the file input field as button -->
                                <?php if(accessData('isIE<9')){ ?>
                                    <input id="mfu_files" class="mfu_files" type="file" name="files[]" multiple>
                                <?php }else{ ?>
                                <div class="cssBtn mfu_select" id="mfu_select">Select <?php print $uploadArgs[0]; ?>s
                                    <!-- The file input field used as target for the file upload widget -->
                                    <input id="mfu_files" class="mfu_files" type="file" name="files[]" multiple>
                                </div>
                                <?php } if(!accessData('isIE9')&&!accessData('isIE<9')){ ?>
                                <div id="mfu_dropzone" class="mfu_dropzone">Or Drag &amp; Drop<br /><?php print $uploadArgs[0]; ?>s Here</div>
                                <?php } ?>
                                <div style="clear:both;"></div>
                            </div>
                            <input type="button" id="mfu_uploadTrigger" value="upload" style="position:absolute;right:10000px;" />
                            <input type="hidden" name="mfuID" id="mfuID" value="<?php print createID(10); ?>" />
                            <input type="hidden" name="mfuType" id="mfuType" value="panel" />
                            <input type="hidden" name="mfuDir" id="mfuDir" value="<?php print !$uploadArgs[1]||$uploadArgs[1]=='default'?'_image_uploads':$uploadArgs[1]; ?>" />
                            <input type="hidden" name="mfuTbl" id="mfuTbl" value="<?php print $curPanel; ?>" />
                            <input type="hidden" name="mfuCol" id="mfuCol" value="<?php print $uploadArgs[2]; ?>" />
                            <input type="hidden" name="mfuPostProcess" id="mfuPostProcess" value="<?php print strpos($curPanel,"_folder__")===0||$uploadArgs[3]==0?'':'addFileRecords'; ?>" />
                            <input type="hidden" name="mfuOverwriteOK" id="mfuOverwriteOK" value="<?php print $uploadArgs[4]!=1?0:1; ?>" />
                            <input type="hidden" name="mfuNoCompress" id="mfuNoCompress" value="<?php print $uploadArgs[5]!=1?0:1; ?>" />
                        </form>
                    </div>
                    <script type="text/javascript">
                        initMultiFileUpload('mfu'); //create initial multifile uploader instance
                    </script>
                </div>
            </div>
		<?php } 
		//setup CSV upload div
		if($showCSV){ ?>
         <div id="contDiv_csvOpts<?php print $dID; ?>" style="display:none;" class="barBlue">
               <iframe name="csvUploadIframe" id="csvUploadIframe" src="/_panels/admin/<?php print $customIframe?$customIframe:'_csv_upload.php'; ?>" frameborder="0" width="630" height="50" allowtransparency="yes" scrolling="no"></iframe>
         </div>
		<?php }
		//show subscriber bulk unsubscribe
		if($showBulkUnsubscribe){ ?>
            <div id="contDiv_bulkSubOpts<?php print $dID; ?>" style="display:none;">
                <div style="text-align:center;padding:10px;"><!--<div style="font-size:1.1em;font-weight:bold;padding-bottom:4px;">Bulk Unsubscribe</div>-->
                    <table border="0" cellpadding="5" cellspacing="0" width="100%"><tr>
                        <td valign="middle" align="right" width="40%">Email Addresses:<br /><span style="font-size:.9em;color:#996600;">(comma separated)</span></td>
                        <td valign="middle" align="center" width="20%"><textarea id="bulkUnsubList" style="width:300px;" rows="3"></textarea></td>  
                        <td valign="middle" align="left" width="40%"><div class="cssBtn" style="display:inline-block;" id="bulkUnsubBtnDiv"><a id="bulkUnsubBtn"
                        href="javascript:void(0);" onclick="bulkUnsubscribe();" class="cssBtnHot" style="padding-left:1px;"><!--<img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;-->Unsubscribe All&nbsp;</a></div>
                        <!--<br />
                        <div class="cssBtn" style="display:inline-block;margin-top:4px;" id="bulkSubBtnDiv"><a id="bulkSubBtn"
                        href="javascript:void(0);" onclick="bulkSubscribe();" class="cssBtnHot" style="padding-left:1px;">Subscribe All&nbsp;</a></div>--></td>
                    </tr></table>
                </div>
                <script type="text/javascript">
                    function bulkUnsubscribe(){
                        if($("#bulkUnsubList").val()==""){alert("Please enter a comma separated list of email addresses.");return;}
                        //$("#bulkUnsubBtn").css('display','none');
                        $("#bulkUnsubBtnDiv").html('processing...');
                        $.post("/_panels/admin/_usracts.php",{doBulkUnsubList:$("#bulkUnsubList").val()},function(data){
                            alert(data); top.refreshPanel();
                        });
                    }
                </script>
            </div>
		<?php }
		//setup categories div
		if($showCats){ 
			$catTypeTitle=$_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']?$_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']:
			($_SESSION['sitePanels'][$curPanel]['catTypeTitle']?$_SESSION['sitePanels'][$curPanel]['catTypeTitle']:'Category');
			?>
			<script type="text/javascript">
                var catTypeTitle='<?php print $_SESSION['sitePanels'][$curPanel]['catAddBtnTitle']?$_SESSION['sitePanels'][$curPanel]['catAddBtnTitle']:$catTypeTitle; ?>';
            </script>
			<script language="JavaScript" type="text/javascript" src="/_js/categoryEdit.js"></script>
			<?php if($_SESSION['sitePanels'][$curPanel]['catMultiImage']){ ?>
				<script language="JavaScript" type="text/javascript" src="/_js/multiFileUploader.js"></script>
           	<?php } ?>
            <div id="contDiv_catOpts" style="display:none;">
            	<?php if($_SESSION['sitePanels'][$curPanel]['catMultiImage']){ ?>
               <div id="mfu_uploadingOverlay" class="mfu_uploadingOverlay">
               <div id="mfu_uploadingTitle" class="mfu_uploadingTitle">Uploading Images/Files</div>
                  <div id="mfu_overallProgress" class="mfu_overallProgress">
                     <div id="mfu_overallProgressBar" class="mfu_overallProgressBar"></div>
                  </div>
               </div>
               <?php } ?>
               <div style="padding-top:2px;">
                    <input type="hidden" name="cat_deleted" id="cat_deleted" value="" />
                    <table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td>
                        <div id="inputsDispDiv" style="position:relative;"><!--this div needed for positioning upload buttons-->
                            <table border="0" cellpadding="0" cellspacing="0" id="catTable" class="formTable" style="background:#fff;width:100%;">
                                <tr class="tableHeaderAjax">
                                <td class="bodyBold" align="center" width="5%">Delete</td>
                                <td class="bodyBold" align="center" width="5%">Edit</td>
                                <td class="bodyBold" align="center" width="5%">Order</td>
                                <td class="bodyBold" align="left" width="30%" style="white-space:nowrap;"><?php 
								         print $catTypeTitle;
                                if($_SESSION['sitePanels'][$curPanel]['showSubcat']){ ?> <span style="color:#555;font-weight:normal;"><?php print $_SESSION['sitePanels'][$curPanel]['subcatTitle']?$_SESSION['sitePanels'][$curPanel]['subcatTitle']:'(Sub-'.$catTypeTitle.')'; ?></span><?php } 
								        if(!$_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']){?> Title<?php }
                                /*if($_SESSION['sitePanels'][$curPanel]['nestedCats']){ ?> &amp; Level<?php }*/ ?></td>
                                <?php /*if($_SESSION['sitePanels'][$curPanel]['nestedCats']){ ?>
                                <td class="bodyBold" align="left" style="width:120px;">Parent</td>
                                <?php }*/ ?>
                                <?php if($_SESSION['sitePanels'][$curPanel]['catDesc']){ ?>
                                <td class="bodyBold" align="<?php print $_SESSION['sitePanels'][$curPanel]['catDescToggle']?'center':'left'; ?>" width="30%"><?php print is_string($_SESSION['sitePanels'][$curPanel]['catDesc'])?$_SESSION['sitePanels'][$curPanel]['catDesc']:'Description'; ?></td>
                                <?php } if($_SESSION['sitePanels'][$curPanel]['catDesc2']){ ?>
                                <td class="bodyBold" align="<?php print $_SESSION['sitePanels'][$curPanel]['catDescToggle']?'center':'left'; ?>" width="30%"><?php print is_string($_SESSION['sitePanels'][$curPanel]['catDesc2'])?$_SESSION['sitePanels'][$curPanel]['catDesc2']:'Description'; ?></td>
                                <?php } ?>
                                <?php if($_SESSION['sitePanels'][$curPanel]['catField']){ ?>
                                <td class="bodyBold" align="center" width="15%"><?php print $_SESSION['sitePanels'][$curPanel]['catField']; ?></td>
                                <?php } ?>
                                <?php if($_SESSION['sitePanels'][$curPanel]['catImage']){ ?>
                                <td class="bodyBold" align="<?php print $_SESSION['sitePanels'][$curPanel]['catMultiImage']?'left':'center'; ?>" width="1%"><?php 
								print $_SESSION['sitePanels'][$curPanel]['catImage']!=1?$_SESSION['sitePanels'][$curPanel]['catImage']:'Image'; ?></td>
                                <?php } ?>
                                <?php if($_SESSION['sitePanels'][$curPanel]['catToggle']){ ?>
                                <td class="bodyBold" align="center" width="5%"><?php print $_SESSION['sitePanels'][$curPanel]['catToggle']; ?></td>
                                <?php } ?>
                                <?php if($_SESSION['sitePanels'][$curPanel]['catToggle2']){ ?>
                                <td class="bodyBold" align="center" width="5%"><?php print $_SESSION['sitePanels'][$curPanel]['catToggle2']; ?></td>
                                <?php } ?>
                                <td class="bodyBold" align="center" width="5%"><?php print $_SESSION['sitePanels'][$curPanel]['catItemsTitle']?$_SESSION['sitePanels'][$curPanel]['catItemsTitle']:
								($secondaryCats?'Primary ':'').'Items'; ?></td>
                                <?php if($secondaryCats){ ?><td class="bodyBold" align="center" width="5%"><?php print $_SESSION['sitePanels'][$curPanel]['catSecondaryItemsTitle']?$_SESSION['sitePanels'][$curPanel]['catSecondaryItemsTitle']:
								'Secondary Items'; ?></td>
                                <?php } if($_SESSION['sitePanels'][$curPanel]['catLink']){ ?>
                                <td class="bodyBold" align="center" width="10%"><?php print $_SESSION['sitePanels'][$curPanel]['catLinkTitle']?$_SESSION['sitePanels'][$curPanel]['catLinkTitle']:'URL'; ?></td>
                                <?php } if($_SESSION['sitePanels'][$curPanel]['catNonNav']){ ?>
                                <td class="bodyBold" align="center" width="10%">Non-Nav</td>
                                <?php } /*if($_SESSION['sitePanels'][$curPanel]['catReset']){ ?>
                                <td class="bodyBold" align="center" width="10%">Reset</td>
                                <?php }*/ ?>
                                <td class="bodyBold" align="center" width="5%"><?php print $_SESSION['sitePanels'][$curPanel]['catPubTitle']?$_SESSION['sitePanels'][$curPanel]['catPubTitle']:'Published'; ?></td>
                                </tr>
                                <!--category lines will be added here-->
                                <?php 
                                @$cRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".($categorized?$categorized:$curPanel)."' ORDER BY `dispOrder`+0 ASC");
                                @$rCt=processDB('rowCt',$cRes);
                                $newRow=1;
                                $route='display';
                                $catCol=$_SESSION['sitePanels'][$curPanel]['altCatCol']?$_SESSION['sitePanels'][$curPanel]['altCatCol']:'category'; #error_log('catCol: '.$catCol);
                                //first create an array of all data from the categories - needed to designate parent categories if that option is being used
                                #$_SESSION['catRecords']=array();
                                #while(@$cRow=processDB('assoc',$cRes)){$_SESSION['catRecords']['_'.$cRow['id']]=$cRow;}
                                //the following are always set in the _category_input script whenever a new input row is called for
                                #$showDesc=$_SESSION['sitePanels'][$curPanel]['catDesc'];
                                #$showLink=$_SESSION['sitePanels'][$curPanel]['catLink'];
                                #$showToggle=$_SESSION['sitePanels'][$curPanel]['catToggle']?1:0;
                                while(@$cRow=processDB('assoc',$cRes)){
                                #foreach($_SESSION['catRecords'] as $cRow){
                                    $rID=$cRow['id']; 
                                    $rLn=$cRow['dispOrder'];
                                    $rSp=$cRow['dispOrder'];
                                    $rPb=$cRow['approved'];
                                    $rTl=$cRow['title'];
                                    $rDs=$cRow['description'];
                                    $rDs2=$cRow['description2'];
                                    $rTg=$cRow['toggle'];
                                    $rTg2=$cRow['toggle2'];
                                    $rFd=$cRow['field'];
                                    $rIm=$cRow['image'];
                                    $rGl=$cRow['gallery'];
                                    $rSb=$cRow['subcat'];
                                    $rNv=$cRow['nonNav'];
                                    $rIt=!$tblHasRows?0:processDB('queryRowCt',"SELECT `id` FROM `".$curPanel."` WHERE (`".$catCol."`='".$rID."' OR `".$catCol."` LIKE '%|".$rID."~%' OR `".$catCol."` LIKE '%|".$rID."')".($GLOBALS['markDeleted']?" AND `deleted`!='1'":''));
                                    $rIt2=!$tblHasRows||!$secondaryCats?0:processDB('queryRowCt',"SELECT `id` FROM `".$curPanel."` WHERE (`addlCats`='".$rID."' OR `addlCats` LIKE '%|".$rID."~%' OR `addlCats` LIKE '%|".$rID."')".($GLOBALS['markDeleted']?" AND `deleted`!='1'":''));
                                    include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_category_input.php");
                                } ?>
                            </table>
                        </div>
                        <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:100%;">
                            <tr>
                            <td align="center"><div style="padding:3px 0px 4px 0px;white-space:nowrap;"><a href="javascript:void(0);" onclick="catAddLine(1);" style="font-size:12px;"><img 
                            id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; Add <?php 
							print $_SESSION['sitePanels'][$curPanel]['catAddBtnTitle']?$_SESSION['sitePanels'][$curPanel]['catAddBtnTitle']:$catTypeTitle; 
							?></a>&nbsp;&nbsp;<span style="font-weight:bold;">|</span>&nbsp;&nbsp;<span id="saveCatsBtn"><a 
                            href="javascript:void(0);" onclick="catSaveChanges(1);" style="font-size:12px;"><img src="/_images/shared/icon_checkLg.png" border="0" alt="" />&nbsp; Save Changes</a></span>&nbsp;&nbsp;<span 
                            style="font-weight:bold;">|</span>&nbsp;&nbsp;<a href="javascript:void(0);" onclick="top.refreshPanel();" style="font-size:12px;"><img 
                            src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp; Cancel Changes</a></span></div></td>
                            </tr>
                        </table>
                        <?php #set up category image manipulation scripts - use gallery builder scripts for managing image inputs 
						if($_SESSION['sitePanels'][$curPanel]['catImage']&&!$_SESSION['sitePanels'][$curPanel]['catMultiImage']){ ?>
                            <script type="text/javascript" src="/_js/galleryBuilder.js"></script>
                            <script type="text/javascript">var catImages=1;</script>
                        <?php } #if we're on the user accounts control panel, and subscription categories are available, allow adding email addresses to categories 
						#if($curPanel=='_usracts'/* && $_SESSION['sitePanels'][$curPanel]['multiCats']*/ && @$rCt>0){
						if($curPanel=='_usracts' && @$rCt>0 && $_SESSION['sitePanels']['_usracts']['catTitle']=='Subscription' && @is_array($_SESSION['sitePanels']['_usracts']['subscriptionOpts']) && count($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])>0){
							$catTitle=$_SESSION['sitePanels'][$curPanel]['catTitle']?$_SESSION['sitePanels'][$curPanel]['catTitle']:$_SESSION['sitePanels'][$curPanel]['sgl'];
                            $catTitleSgl=$_SESSION['sitePanels'][$curPanel]['sgl'];
                            $catTitlePlr=$_SESSION['sitePanels'][$curPanel]['catTitlePlr']?$_SESSION['sitePanels'][$curPanel]['catTitlePlr']:$_SESSION['sitePanels'][$curPanel]['plr']; ?>
                            <div class="barGray" style="position:relative;margin-bottom:0px;padding:6px 0px 5px 0px;">
                                <a href="javascript:void(0);" onclick="toggleContDiv('usrCatOpts<?php print $dID; ?>','- Hide Bulk Edit Category <?php print $catTitlePlr; ?>','','+ Bulk Edit Category <?php print $catTitlePlr; ?>','','',300);" id="divTogSign_usrCatOpts<?php print $dID; ?>" 
                                style="font-size:11px;display:block;padding:2px 0px 3px 0px;text-decoration:none;text-align:center;">+ Bulk Edit Category <?php print $catTitlePlr; ?></a>
                                <div id="contDiv_usrCatOpts<?php print $dID; ?>" style="display:none;">
                                    <div style="padding:8px 0px 6px 0px;text-align:center;">
                                       <table cellpadding="3" cellspacing="0" border="0" width="100%">
                                       <!---------------------------------------------------------------------------------------------------------------------------------------------------------------------------->
                                       <!--	ALLOWING BULK EDIT OF CATEGORY RECORDS VIA RECORD SELECTION IFRAME IN DEVELOPMENT - WHEN FINISHED, MAKE THIS AVAILABLE TO ALL CATEGORY SYSTEMS, NOT JUST USER ACCOUNTS -->
                                       <!---------------------------------------------------------------------------------------------------------------------------------------------------------------------------->
                                       <!--<tr>
                                       <td align="right" style="padding-left:40px;">Bulk Edit Method:</td><td align="left"><select id="bulkEditType" onchange="updateBulkEditType();" style="width:294px;">
                                       <option value="">-- Select One --</option>
                                       <option value="emailList">Paste <?php print ucwords($catTitleSgl); ?> Email List</option>
                                       <option value="records">Select <?php print ucwords($catTitleSgl); ?> Records</option></select>
                                       </td></tr>-->
                                       <tr id="cat_select">
                                       <td align="right"><?php print $catTitle; ?> Category:</td><td align="left"><select name="recCat" id="recCat" style="width:294px;"><option value="">-- Select One --</option><?php
                                       processDB('seek',$cRes,0); while(@$cRow=processDB('assoc',$cRes)){print '<option value="'.$cRow['id'].'">'.$cRow['title'].'</option>';}
                                       ?></select></td>
                                       </tr><tr id="cat_emailList">
                                       <td align="right" valign="top" style="padding-left:40px;"><?php print $catTitleSgl; ?> Email List:<br /><span 
                                       style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;"><span style="font-weight:bold;">comma separated list</span>&nbsp;<br />* if 
                                       names are included&nbsp;<br />separate name &amp; email&nbsp;<br />with a colon, example:&nbsp;<br /><span style="font-style:italic;">Jon Doe:jon@doe.com,</span></span></td><td align="left"><textarea 
                                       style="width:287px;" rows="5" name="recList" id="recList"></textarea></td>
                                       </tr><!--<tr id="cat_records">
                                       <td align="right" valign="top" style="padding-left:40px;"><?php print $catTitleSgl; ?> Records:<br /><span 
                                       style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;">select the records&nbsp;<br />you wish to associate&nbsp;<br />with the current category</span></td><td align="left">
                                       <?php # NEED TO UPDATE THE GROUP LIST SCRIPT TO WORK IN REVERSE - TO SHOW ALL RECORDS IN THE CURRENT DATABASE WHO ARE CURRENTLY ASSOCIATED WITH A SELECTED CATEGORY ID ?>
                                       <iframe src="/_libs/group_list.php?myTable=<?php print $curPanel; ?>&myCol=category&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&condCol=group&condVal=_usracts&selectAll=1&orderBy=title&orderDir=ASC" 
                                       name="cat_iframe" id="cat_iframe" marginwidth="4" marginheight="4" frameborder="0" scrolling="yes" height="115" width="290" class="borderAll"></iframe>
                                       </td>
                                       </tr>--><tr id="cat_action">
                                       <td align="right" valign="top">&nbsp;</td><td align="left">
                                       <div id="catAssocUpdateBtns" style="padding:6px 0px 6px 0px;">
                                            <div class="cssBtn" style="display:inline-block;">
                                                <a href="javascript:void(0);" onclick="updateCategoryAssocs('add');" style="text-decoration:none;font-size:10px;" class="cssBtnHot"><img 
                                                src="/_images/shared/icon_reloadGreen_norm.png" alt="scan upload folder" onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" 
                                                onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" /> ADD To Category&nbsp;</a>
                                            </div>
                                            <div class="cssBtn" style="display:inline-block;margin-left:10px;">
                                                <a href="javascript:void(0);" onclick="updateCategoryAssocs('rm');" style="text-decoration:none;font-size:10px;" class="cssBtnHot"><img 
                                                src="/_images/shared/icon_reloadGreen_norm.png" alt="scan upload folder" onmouseover="$(this).animate({opacity:.7},150,'easeOutQuad')" 
                                                onmouseout="$(this).animate({opacity:1},150,'easeOutQuad')" /> REMOVE From Category&nbsp;</a>
                                            </div>
                                       </div>
                                       <div id="catAssocUpdating" style="padding:6px 0px 6px 0px;font-weight:bold;font-size:12px;color:#336600;display:none;">Updating...</div>
                                       </td>
                                       </tr></table>
                                    </div>
                                </div>
                            </div>
                            <script type="text/javascript">
                                /*function updateBulkEditType(){
                                    curType=$("#bulkEditType").val();
                                    $("#cat_select").css('display',curType==''?'none':'');
                                    $("#cat_emailList").css('display',curType!='emailList'?'none':'');
                                    $("#cat_records").css('display',curType!='records'?'none':'');
                                    $("#cat_action").css('display',curType==''?'none':'');
                                }
                                updateBulkEditType();*/
                                
                                function updateCategoryAssocs(assocAct){ 
                                    //if(confirm("Are you sure you want to update these <?php #print $catTitle; ?> categories?")){
                                        if($("#recCat").val()==""){alert("Please select a "+catTypeTitle+""); return;}
                                        if($("#recList").val()==""){alert("Please enter a comma separated email list"); return;}
                                        $("#catAssocUpdateBtns").css('display','none');
                                        $("#catAssocUpdating").css('display','block'); 
                                        $.post("/_panels/admin/_usracts_to_category_process.php",
                                            {act:assocAct,multiCats:'<?php print $multiCats; ?>',curPanel:'<?php print $curPanel; ?>',catCol:'<?php print $catCol; ?>',catVal:$("#recCat").val(),recCol:'eAdd',recVals:$("#recList").val()},
                                            function(stat){
                                                alert(stat);
                                                top.refreshPanel();
                                            }
                                        );
                                    //}
                                }
                                //function to begin category associations reset
                                function categoryAssocReset(catID){
                                    if(confirm("Are you sure you want to remove all records from this "+catTypeTitle+"?")){
                                        $("#catReset"+catID).html('---');
                                        $.post("/_panels/admin/_usracts_to_category_process.php",
                                            {act:'reset',multiCats:'<?php print $multiCats; ?>',curPanel:'<?php print $curPanel; ?>',catCol:'<?php print $catCol; ?>',catVal:catID},
                                            function(stat){
                                                alert(stat);
                                                top.refreshPanel();
                                            }
                                        );
                                    }
                                }
                            </script>
                        <?php } ?>
                    </td></tr></table>
                </div>
            </div>
		<?php } //close category edit div
		
		//setup subcat group titles div
		if($showSubcatGroupList){ ?>
			<div id="contDiv_subcatGroupTitles" style="display:none;">
                <!--<script language="JavaScript" type="text/javascript" src="/_js/sharedTableBuilderOpts.js"></script> << INCLUDED IN panel_setup.php -->
                <div style="padding-top:2px;">
					<?php $route='setup'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_category_sub_input.php"); ?>
                </div>
            </div>
			<?php
		}
		
		if(!$skipTitleOptsDiv){ #close divs container ?><!--close-options--></div><?php }
	} //close opts available check
} // close user edits allowed check ?>