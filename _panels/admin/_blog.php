<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#accessData('setupPrefs','master'); //setup session master pref data - checking for blog categories enabled - done in _setup.php now

$imgDir=$shareImages?'_image_uploads':$curPanel;
$showSummary=/*!accessData('globalMetaData') && */$_SESSION['sitePanels'][$curPanel]['showSummary']?1:0;
$showKeywords=0;#$$_SESSION['sitePanels'][$curPanel]['showKeywords']?1:0; #NEVER USE KEYWORDS ANYMORE
$noEmailOpt=!empty($_SESSION['sitePanels']['_usracts']['cronSubscriptions']) && (in_array('blog',$_SESSION['sitePanels']['_usracts']['cronSubscriptions'])||in_array($curPanel,$_SESSION['sitePanels']['_usracts']['cronSubscriptions']))?1:0;
if($noEmailOpt && !empty($_SESSION['sitePanels'][$table]['threadOps']['noEmail'])){$noEmailOpt=0;}
$showHitCount=/*$_SESSION['sitePanels'][$curPanel]['threadOps']['showHitCount'] &&*/ is_array(accessData('trackPageVisits')) && in_array($curPanel,accessData('trackPageVisits'))?1:0;

	
$categorized=$_SESSION['sitePanels'][$curPanel]['noCategories']/* && $_SESSION['masterPrefs']['enableBlogCats']=='yes'*/?0:$curPanel; 
$tags=$_SESSION['sitePanels'][$curPanel]['noTags']/* && $_SESSION['masterPrefs']['enableBlogTags']=='yes'*/?0:1;  
$featured=$_SESSION['sitePanels'][$curPanel]['noFeatured']/* && $_SESSION['masterPrefs']['enableBlogFeatured']=='yes'*/?0:1; 
$sticky=$_SESSION['sitePanels'][$curPanel]['noSticky']/* && $_SESSION['masterPrefs']['blogFeaturedSticky']=='yes'*/?0:1; 
$authors=$_SESSION['sitePanels'][$curPanel]['noAuthors']?0:1;
$multiAuthors=$_SESSION['sitePanels'][$curPanel]['multiAuthors'] && !$_SESSION[$curPanel.'-single_author_access']?$_SESSION['sitePanels'][$curPanel]['multiAuthors']:0;
$defAuthor=$_SESSION['sitePanels'][$curPanel]['noDefAuthor']?0:1;
$authorField=$_SESSION['sitePanels'][$curPanel]['authorField']?1:0;

$enableComments=$_SESSION['masterPrefs']['enableComments']=='yes'?1:0;
$noComments=$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments'];
$pdfSave=$_SESSION['sitePanels'][$curPanel]['threadOps']['pdfSave'];
$htmlDownload=$_SESSION['sitePanels'][$curPanel]['htmlDownload'];
$emailPreview=$_SESSION['sitePanels'][$curPanel]['emailPreview'];
$contentTitle=!empty($_SESSION['sitePanels'][$curPanel]['contentTitle'])?$_SESSION['sitePanels'][$curPanel]['contentTitle']:'Content';

if($_SESSION['sitePanels'][$curPanel]['noCustom']){$customProcess=0;}

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $contentSetupContainer, $showMultiImage; //standard globals
	global $showDate, $tags, $featured, $authors, $multiAuthors, $defAuthor, $authorField, $sticky, $editorWidth, $editorHeight, $editorAltCSS, $showTicker, $showPgLink, $showImage, $shareImages, $imgDir, $showSummary, $showKeywords, $noEmailOpt, $showHitCount, $contentTitle; //panel globals
	
	switch($getData){
	
	case 'input':
		ob_start(); 
		if($contentSetupContainer){ob_start();}
		?>
        <!--userID and email used to identify single author access posts, and direct comments to author if author specific email available -->
		<input type="hidden" name="db__userID" id="db__userID" value="<?php print $_SESSION['userProfile']['userRecID']; ?>" />
        <input type="hidden" name="type__userID" id="type__userID" value="INT(10)" />
		<input type="hidden" name="db__userEmail" id="db__userEmail" value="<?php print $_SESSION['userProfile']['eAdd']?encryptData(accessData('encstr'),$_SESSION['userProfile']['eAdd'],1):''; ?>" />
        <input type="hidden" name="type__userEmail" id="type__userEmail" value="VARCHAR(200)" />
		<input type="hidden" name="db__emailSent" id="db__emailSent" value="<?php print @$row['emailSent']; ?>" />
        <input type="hidden" name="type__emailSent" id="type__emailSent" value="INT(11)" />
		
		<?php
		#if(@$categorized){print dbCategorySetup(array('title'=>'Category','group'=>$categorized,'allowNew'=>1,'selectOneDef'=>1));}else{print dbSelectSetup(array('title'=>'Display Order','DBcol'=>'dispOrder','selectList'=>'dispOrder'));}
		if($showDate){
         print dbDatePickerSetup(array('title'=>'Post Date','note'=>'','DBcol'=>'date','validate'=>1,'hideReset'=>0,'showDef'=>1));
         if($_SESSION['sitePanels'][$curPanel]['postTime']){print dbDateSelectSetup(array('title'=>'Post Time', 'DBcol'=>'time', 'validate'=>1, 'useHour'=>1, 'useMin'=>1, 'hideDate'=>0, 
         'minInc'=>15, 'hideDay'=>1, 'hideMonth'=>1, 'hideYear'=>1, 'isInt'=>1, 'allowNoDate'=>0,'defDate'=>@$row['date']));}
      }
		if($_SESSION['sitePanels'][$curPanel]['pageTitle']){print dbFieldSetup(array('title'=>'Page Title','DBcol'=>'pgTitle','width'=>$editorWidth+18,'validate'=>0));}
		print dbFieldSetup(array('title'=>($_SESSION['sitePanels'][$curPanel]['pageTitle']?'Post ':'').'Title','DBcol'=>'title','width'=>$editorWidth+18,'validate'=>1));
		
		if($authors){
         if($authorField){
            print dbFieldSetup(array('title'=>'Author','DBcol'=>'author','width'=>400,'validate'=>0));
         }else{
            print dbSelectSetup(array('title'=>'Author','DBcol'=>'author','defSelect'=>$defAuthor?$_SESSION['userProfile']['userName']:'','allowNew'=>$_SESSION[$curPanel.'-single_author_access']?0:1,'selectOneDef'=>1,
            'filterString'=>($_SESSION[$curPanel.'-single_author_access']?"`userID`='".$_SESSION['userProfile']['userRecID']."'":""),'sort'=>1));
            //added for TLI 7-10-20, $multiAuthors is the total number of author designations allowed
            if($multiAuthors){
               for($i=2;$i<=$multiAuthors;$i++){
                  print dbSelectSetup(array('title'=>'Author '.$i,'DBcol'=>'author'.$i,'defSelect'=>'','allowNew'=>1,'selectOneDef'=>1,'sort'=>1));
               }
            }
         }
		}else{
			print '<input type="hidden" name="type__author" id="type__author" value="VARCHAR(255)" />'; #if not showing authors, make sure there is still a column defined as the search system references the author column
		}
		#print dbActionSelectSetup(array('title'=>'Author Bio Link','DBcol'=>'action','defAction'=>'html','showLinkRef'=>1,'noAlias'=>1,'htmlOnly'=>1,'showInstructions'=>1,'hideTemplates'=>1/*,'refLinkType'=>'hrefAbs','TRcolor'=>'#e5ebee'*/));
		#print dbFieldSetup(array('title'=>'Notify Email','DBcol'=>'eAdd','size'=>80,'validate'=>1,'defText'=>$_SESSION['userProfile']['eAdd']));
		#print dbFieldSetup(array('title'=>'Tags','DBcol'=>'tags','size'=>80,'validate'=>0));
		if($tags){
			print dbTagsSetup(array('title'=>'Content Tags','note'=>'comma separate','DBcol'=>'tags','defText'=>'','width'=>$editorWidth+18,'validate'=>0));
		}else{
			print '<input type="hidden" name="type__tags" id="type__tags" value="VARCHAR(255)" />'; #if not showing tags, make sure there is still a column defined as the search system references the tags column
		}
		print dbOrderAndCatsSetup();
		
		//include any custom processing if requested
		if(!$contentSetupContainer && @$customProcess){print customRecordEdit($getData);}
		
		if($showSummary){print dbTextAreaSetup(array('title'=>'SEO Summary','note'=>'','DBcol'=>'summary','width'=>$editorWidth+18,'rows'=>3));}
		if($showKeywords){print dbFieldSetup(array('title'=>'SEO Keywords','note'=>'comma separate','DBcol'=>'keywords','width'=>$editorWidth+18));}
		#print dbDateSelectSetup(array('title'=>'Item Date','DBcol'=>'date','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1));
		#print dbDatePickerSetup(array('title'=>'Item Date','DBcol'=>'date','validate'=>1));
		#print dbFileSetup(array('title'=>'Image','note'=>'(optional)','DBcol'=>'libimg_1','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image','hideFiles'=>1));
		print dbActionSelectSetup(array('title'=>$contentTitle,'DBcol'=>'action','defAction'=>'html','showLinkRef'=>1,'noAlias'=>1,'htmlOnly'=>1,'showInstructions'=>1,'hideTemplates'=>1,'noRevert'=>1/*,'refLinkType'=>'hrefAbs','TRcolor'=>'#e5ebee'*/));
		#if(@$_SESSION['sitePanels'][$curPanel]['ticker']){print dbCheckBoxSetup(array('title'=>'Featured Post','note'=>'(show in ticker)','DBcol'=>'featured','checked'=>0));}
		#if(!@$_SESSION['sitePanels'][$curPanel]['threadOps']['noEmail']){
		#	print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;font-weight:bold;">Send as Email</span>:','note'=>'to all subscribers','DBcol'=>'emailPublish','checked'=>1));
		#}
		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData.'_content');}
		
		if($showImage){
			if($showMultiImage){
				$route='setup'; $gInputsTitle=$_SESSION['sitePanels'][$curPanel]['sgl']." Images"; $gBtnTitle="Image"; $gUploadFolder=$imgDir; $gMultiUploadOK=1;
				include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_gallery_input.php");
			}
			if(!$showMultiImage||$_SESSION['sitePanels']['separateCalloutImg']){
				print dbFileSetup(array('title'=>'Callout Image',/*'note'=>'(optional)',*/'DBcol'=>'libimg_1','allowUpload'=>1,'allowRemove'=>1,
				'closed'=>0,'previewOpen'=>0,'allowRename'=>0,'fileType'=>'image','hideFiles'=>$_SESSION['sitePanels'][$curPanel]['imgHideFiles'],
				'uploadFolder'=>$imgDir,'cropSelect'=>$_SESSION['sitePanels'][$curPanel]['imgCropSelect'],'caption'=>$_SESSION['sitePanels'][$curPanel]['showAltTag']?(!is_int($_SESSION['sitePanels'][$curPanel]['showAltTag'])?$_SESSION['sitePanels'][$curPanel]['showAltTag']:'Img Alt Tag'):'','size'=>40));
			}
		}
		
		if($noEmailOpt){
			print dbCheckBoxSetup(array('title'=>'Don&rsquo;t Email','note'=>'subscribers','DBcol'=>'emailSkip','checked'=>($_SESSION['sitePanels'][$curPanel]['defDontEmail']?1:0),'trStyle'=>$row['emailSent']?'display:none;':''));
		}
		if(@$row['emailSent']){
			print dbDisplayOnlySetup(array('title'=>'Subscribers','defText'=>'<span class="bodyBoldGreen">Emailed to subscribers on '.date("n/j/y",$row['emailSent']).'</span>'));
         print dbCheckBoxSetup(array('title'=>'Resend',/*'note'=>'(stick to top)',*/'DBcol'=>'resendPost','checked'=>0,'notePostInput'=>'Check to resend this post to subscribers'));
		}
		if($sticky){print dbCheckBoxSetup(array('title'=>'Sticky Post',/*'note'=>'(stick to top)',*/'DBcol'=>'sticky','checked'=>0,'notePostInput'=>'(stick to top)'));}
		if($featured){print dbCheckBoxSetup(array('title'=>'Featured Post','DBcol'=>'featured','checked'=>0));}

		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData.'_bottom');}

		if($showTicker){print dbCheckBoxSetup(array('title'=>'Ticker Publish','DBcol'=>'ticker','checked'=>1));}

		if($_SESSION['sitePanels'][$curPanel]['noSitemapOpt']){
			print dbCheckBoxSetup(array('title'=>'No Index','DBcol'=>'noSitemap','checked'=>0,'notePostInput'=>'Exclude from search engine sitemap and indexing'));
		}

		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1)); //DONT CALL THIS PUBLISH - since we set a publish date above
		if($_SESSION['masterPrefs']['enableComments']=='yes' && !$_SESSION['sitePanels'][$curPanel]['threadOps']['noComments'] && !accessData('disqusActive') && !accessData('fbCommentsActive')){print dbCommentModSetup(array('type'=>'popup','height'=>400));}
		
		if($contentSetupContainer){
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'Content Setup','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
			//include any custom processing if requested
			if(@$customProcess){print customRecordEdit($getData);}
		}
		
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
		$ckboxes=array('approved');
		if($showTicker){$ckboxes[]='ticker';}
		if($featured){$ckboxes[]='featured';}
		if($noEmailOpt){$ckboxes[]='emailSkip';}
		if($sticky){$ckboxes[]='sticky';}
		if($_SESSION['sitePanels'][$curPanel]['noSitemapOpt']){$ckboxes[]='noSitemap';}
	 	dbCheckboxProcess($ckboxes);

      if(isset($GLOBALS['type__resendPost'])){
         if($GLOBALS['db__resendPost']=='1'){
            $GLOBALS['db__emailSent']='';
         }
         unset($GLOBALS['db__resendPost']);
         unset($GLOBALS['type__resendPost']);
      }
		
		//process action select
		dbActionSelectProcess(array('DBcol'=>'action'));
		#dbActionSelectProcess(array('DBcol'=>'action2'));
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}
		
		//process tags to make sure the string is standardized
		if($tags){dbTagsProcess();}
		
		//process HTML editors
	 	#dbHTMLprocess(array('content'));	
		
		//process select setups that have an alternate field entry
		if($authors){
			dbSelectProcess(array('DBcol'=>'author'));
			if($multiAuthors){
				for($i=2;$i<=$multiAuthors;$i++){dbSelectProcess(array('DBcol'=>'author'.$i));}
			}
		}
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'date','isInt'=>1));	
		if($showDate){dbDatePickerProcess(array('DBcol'=>'date','timeCol'=>'time'));}
		
		//save direct lookup URL - dont bother updating any site links as the record ID for this post in the URL controls the direct link, not the post title
		//UNLESS $_SESSION['sitePanels'][$curPanel]['assetOps']['hidePageID'] = 1
		//ONLY generate a new lookupURL if this post is NOT yet live or does not yet have a lookupURL - this will prevent losing social media shares once a post is live
		if(!$recordID || ($showDate && $GLOBALS['db__date']>time())){ #error_log('update lookupURL OK');
			if($_SESSION['sitePanels'][$curPanel]['assetOps']['hidePageID']==1||$_SESSION['sitePanels'][$curPanel]['assetOps']['lookupURL']==1){
				generateLookupURL();
			}else{
				generateLookupURL(1,1);
			}
		}
				
		#ob_start(); var_dump($_SESSION['oldValues']); error_log(ob_get_clean());
		
		$uploadList=array();
		if($showImage){
			if($showMultiImage){
				//process gallery data
				$processRes=galleryProcess($imgDir); if($processRes!=1){$processOK=0; $showMsg=$processRes[1];}
			}else{
				$uploadList[]=array('DBcol'=>'libimg_1','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>$imgDir);
			}
		}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}	
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		if($showDispOrder){dispOrderProcess(array('multiLevel'=>@$categorized?1:0));}
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		if($multiCats){$returnData.=assocProcess(array('category'));} //process multiple category relationships if needed
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return empty($customProcess)||!customRecordEdit($getData)?'':customRecordEdit($getData); break;
	case 'HTMLeditorW': return empty($customProcess)||!customRecordEdit($getData)?$editorWidth:customRecordEdit($getData); break;
	case 'HTMLeditorCSS':return $editorAltCSS; break;
	/*//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,blockquote"; break;
	case 'HTMLeditorBtns2':return "link,unlink,|,image,|,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	case 'HTMLeditorBtns3':return ""; break;
	case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;
	*/
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $showDate, $tags, $featured, $authors, $multiAuthors, $sticky, $showTicker, $showPgLink, $showImage, $showMultiImage, $shareImages, $imgDir, $showSummary, $showKeywords, $showHitCount, $enableComments, $noComments, $pdfSave, $htmlDownload,$emailPreview; //panel globals
	
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info - IF the current user is NOT only granted single author access to the blog
		if(!$_SESSION[$curPanel.'-single_author_access']){
			ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'delete':
		global $result;
		//delete any comments associated with the current blog post & remove gallery images if needed
		@processDB('seek',$result,0);
		while(@$row=processDB('assoc',$result)){
			@$cmRes=processDB('query',"DELETE FROM `_comments` WHERE `link`='blog|".$row['id']."'");
			if($showImage && $showMultiImage){galleryRemove($row["galleryData"]);}
		}
		//reorder records if needed
		if($showDispOrder){removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));}
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id','exact'=>1);
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		if(!$_SESSION[$curPanel.'-single_author_access']){
			if($authors){
				$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
				if($multiAuthors){
					for($i=2;$i<=$multiAuthors;$i++){$returnData[]=array('title'=>'Author '.$i,'type'=>'dbSelect','column'=>'author'.$i);}
				}
			}
			$returnData[]=array('title'=>'User ID','type'=>'dbSelect','column'=>'userID','checkTable'=>'_users','checkCol'=>'id','dispCol'=>'userID','encryptKey'=>accessData('encstr'));
			if($tags){$returnData[]=array('title'=>'Tag','type'=>'dbSelect','column'=>'tags','csv'=>1,'sort'=>1);}
		}else{
			if($tags){$returnData[]=array('title'=>'Tag','type'=>'dbSelect','column'=>'tags','csv'=>1,'sort'=>1,'selectFilters'=>array('userID'=>$_SESSION['userProfile']['userRecID']));}
		}
		if(@$categorized||$multiCats){
			$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title',
			'assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'');
		}
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		if($showDate){$returnData[]=array('title'=>'Post Date','type'=>'dbDateSpan','column'=>'date','isInt'=>1);}
		if($sticky){$returnData[]=array('title'=>'Sticky Posts','type'=>'dbSelect','column'=>'sticky','boolean'=>1);}
		if($featured){$returnData[]=array('title'=>'Featured','type'=>'dbSelect','column'=>'featured','boolean'=>1);}
		if($showTicker){$returnData[]=array('title'=>'Ticker Publish','type'=>'dbSelect','column'=>'ticker','boolean'=>1);}
		#$returnData[]=array('title'=>($showTicker?ucfirst($curPanel).' Page<br />':'').'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		$returnData[]=array('title'=>'Publish','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		#$returnData[]=array('title'=>'Event Date','type'=>'dbDateSpan','column'=>'eventDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		//if the unapproved_comments variable was provided, filter to only show these rows, and make sure they all appear on one page
		if(@$_REQUEST['unapproved_comments']){
			$cmRes=processDB('query',"SELECT DISTINCT `link` FROM `_comments` WHERE `link` LIKE 'blog|%' AND `approved`='0'");
			if(processDB('rowCt',$cmRes)>0){
				$showIDs="";
				while($cmRow=processDB('assoc',$cmRes)){
					$bID=explode("|",$cmRow['link']);
					$showIDs.=($showIDs?",":"").$bID[1];	
				}
				if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
				$filterString.="`id` IN (".$showIDs.") ";
				$showRows=10000;
			}
		}
		//if the current user is only granted single author access to the blog - set that hardcoded filter here
		if($_SESSION[$curPanel.'-single_author_access']){
			$filterString.=($filterString?" AND ":" WHERE ")."`userID`='".$_SESSION['userProfile']['userRecID']."'";
		}
		/*
		//add any unchangable filters here - ONLY SHOW PAST JOURNAL ENTRIES FOR THE CURRENT REF TABLE AND REF ID
		if(@$_SESSION['userProfile']['ref_table'] && @$_SESSION['userProfile']['ref_id']){
			if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
			$filterString.="`ref_table`='".$_SESSION['userProfile']['ref_table']."' AND `ref_id`='".$_SESSION['userProfile']['ref_id']."'";
		}*/
	break;
	
	
	case 'defSortBy':
		#$returnData="approved,title";
		#$returnData="dispOrder";
		//$returnData=$showDispOrder?"dispOrder":"date";
		#$returnData=($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder?"dispOrder":($showDate?"date":($showDateRange?"startDate":"id"));
		#$returnData=($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder?"dispOrder":"date";
		$returnData=($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder?"dispOrder":($showDate?"date":"id");
	break;
	
	
	case 'defSortDir':
		//$returnData=$showDispOrder?"ASC":"DESC";
		#$returnData=($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder||(!$showDate&&!$showDateRange)?"ASC":"DESC";
		#$returnData=((($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder)&&!$_SESSION['sitePanels'][$curPanel]['sortByDate'])||!$showDate?"ASC":"DESC";
		$returnData=($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder?"ASC":"DESC";
	break;
	

	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		if($showDate){$headerList['Post<br />Date']='date';}
		if($authors){$headerList['Author'.($multiAuthors?'(s)':'')]='author';}
		$headerList['Title']=0;
		if($showImage){$headerList['Callout<br />Image'.($showMultiImage?'s':'')]=0;}
		if($tags){$headerList['Tags']=0;}
		if(@$categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
		if($showSummary){$headerList['Has<br />Summary']='summary';}
		if($showKeywords){$headerList['Has<br />Keywords']='keywords';}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		//comments
		if($enableComments && !$noComments && !accessData('disqusActive') && !accessData('fbCommentsActive')){$headerList['Comments']=0;}
		if($showPgLink){$headerList['Direct<br />URL']=0;}
		if($pdfSave){$headerList['Save<br />PDF']=0;}
		if($htmlDownload){$headerList['Save<br />HTML']=0;}
      if($emailPreview){$headerList['Email<br />Prev']=0;}
		if($showHitCount){$headerList['Hit Count']='_clicktrack2';}
		if(@$customProcess){
			if($headBool=customRecordsDisplay('header_booleans')){$headerList=array_merge($headerList,$headBool);}//12-9-21 - CGA - may not exist for other sites so only add if found
		}
		if($showTicker){$headerList['Ticker<br />Published']='ticker';}
		if($sticky){$headerList['Sticky']='sticky';}
		if($featured){$headerList['Featured']='featured';}
		#$headerList=array_merge($headerList,array(($showTicker?ucfirst($curPanel).' Page<br />':'').'Published'=>'approved'));
		$headerList=array_merge($headerList,array('Publish'=>'approved'));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if($showDate){$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y".($_SESSION['sitePanels'][$curPanel]['postTime']?"\\<\\b\\r\\>g:ia":""),$row["date"]):'','nobr'=>1,'showNone'=>1,'userGray'=>1));}
		if($authors){
			$auth=$row["author"];
			if($multiAuthors){
				for($i=2;$i<=$multiAuthors;$i++){if($row["author".$i]){$auth.=($auth?'<br />':'').$row["author".$i];}}
			}
			$returnData.=cellDisplay(array('data'=>$auth,'showNone'=>1,'useGray'=>1,'style'=>'max-width:170px;'));
		}
		$returnData.=cellDisplay(array('data'=>'<div style="max-width:200px;font-weight:bold;">'.$row["title"].'</div>'));
		if($showImage){
			if($showMultiImage){
				$returnData.=galleryDataDisp($row['galleryData'],1,1);
			}else{
				$returnData.=filePreviewDisplay($row["libimg_1"],1);
			}
		}
		#$returnData.=actionDisplay(array('data'=>$row["action"],'showNone'=>1,'useGray'=>1));
		if($tags){$returnData.=cellDisplay(array('data'=>str_replace(",","<br />",$row["tags"]),'align'=>'center','class'=>'bodySmallBlue','showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));}
		#if(@$categorized){$returnData.=categoryDisplay(array('data'=>$row["category"],'useGray'=>1));}
		if(@$categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"],'collapsableMenu'=>$multiCats?1:0));}
		if($showSummary){$returnData.=hasContentDisplay($row["summary"],0,1);}
		#if($showSummary){$returnData.=hasContentDisplay($row["summary"],0);}
		if($showKeywords){$returnData.=hasContentDisplay($row["keywords"],0);}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		#$returnData.=filePreviewDisplay($row["libimg_1"],1);
		#comments status display
		if($enableComments && !$noComments && !accessData('disqusActive') && !accessData('fbCommentsActive')){$returnData.=commentsDisplay();}
		#directy link display
		if($showPgLink){$returnData.=recordLinkDisplay(1,0);}
		//make PDF 
		if($pdfSave){
			$pdfLink='<a href="/_pdf.php?'.urlencode(base64_encode($curPanel.'|'.$row['id'].'|'.$row['title'])).'" style="text-decoration:none;" target="_self"><img src="/_images/shared/icon_pdf.png" /></a>';
			$returnData.=cellDisplay(array('data'=>$pdfLink,'isLink'=>0,'collapsableMenu'=>0));
		}
		//HTML download
		if($htmlDownload){
			$htmlLink='<a href="'.siteHostURL().'/_libs/file_download.php?fcdwn=1&src=emhtml|'.$curPanel.'|'.$row["id"].'" class="bodySmallHot"><img src="/_images/shared/icon_html.png" title="download"
			id="download_'.$row['id'].'" onmouseover="imageSwap(\'enter\',\'download_'.$row['id'].'\');" onmouseout="imageSwap(\'leave\',\'download_'.$row['id'].'\');" /></a>';
			$returnData.=cellDisplay(array('data'=>$htmlLink,'isLink'=>0,'collapsableMenu'=>0));
		}
      //email preview
      if($emailPreview){
         #$emPrev='<a href="#" class="bodySmallHot" style="background:url(/_images/shared/icon_email_norm.png) right bottom no-repeat;display:block;width:25px;height:25px;"><img 
         #src="/_images/shared/_magnifier4.png" style="width:15px;height:auto;position:relative;top:0px;left:-5px;" title="preview" /></a>';
         $emPrev='<a href="/_emailprev?tbl='.$curPanel.'&id='.$row['id'].'" class="bodySmallHot" target="_blank"><img src="/_images/shared/icon_email_norm.png" title="preview" /></a>';
			$returnData.=cellDisplay(array('data'=>$emPrev,'isLink'=>0,'collapsableMenu'=>0));
      }
		#hit count
		if($showHitCount){$returnData.=clickTrackDisplay();}
		#approvals
		if(@$customProcess){$returnData.=customRecordsDisplay('content_booleans');}
		if($showTicker){$returnData.=booleanToggleDisplay(array('DBcol'=>'ticker','bkgd'=>1,'reverse'=>0));}
		if($sticky){$returnData.=booleanToggleDisplay(array('DBcol'=>'sticky','bkgd'=>1,'reverse'=>1));}
		if($featured){$returnData.=booleanToggleDisplay(array('DBcol'=>'featured','bkgd'=>1,'reverse'=>1));}
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		#$returnData.='<td align="center" >'.$row["dispOrder"].'&nbsp;</td>';
		#$returnData.='<td align="left" class="bodySmallBold" style="padding-left:20px;">'.$row["title"].'&nbsp;</td>';
		#$returnData.='<td align="center">'.convertToHTML($row["description"]).'&nbsp;</td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["eventDate"])).'</nobr></td>';
		#$returnData.='<td align="center"><nobr>'.date("n/j/y",strtotime($row["archiveDate"])).'</nobr></td>';
		#$returnData.='<td align="center">'.$row["author"].'&nbsp;</td>';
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
		recordsSetup(1,1,1);
	}
}


?>