<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$imgCol=$imgInputType?$imgInputType:'libimg_1';
$imgDir=$shareImages?'_image_uploads':$curPanel;
$adminOnlyTitle=$_SESSION['sitePanels'][$curPanel]['adminOnlyTitle']?1:0;
$hideTitleOpt=$_SESSION['sitePanels'][$curPanel]['hideTitleOpt']?1:0;
$showWidth=$_SESSION['sitePanels'][$curPanel]['showWidth']?1:0;
$homePageSelect=$_SESSION['sitePanels'][$curPanel]['homePageSelect']?1:0;
$showUseSrcImg=$_SESSION['sitePanels'][$curPanel]['showUseSrcImg']?1:0;
$showUseSrcImgPanel=$_SESSION['sitePanels'][$curPanel]['showUseSrcImgPanel']?1:0;
$mobileImage=$_SESSION['sitePanels'][$curPanel]['mobileImgUpload']?1:0;
$showImgCrop=$_SESSION['sitePanels'][$curPanel]['showImgCrop']?1:0;
$showDelay=$_SESSION['sitePanels'][$curPanel]['showDelay']?1:0;
$showInterval=$_SESSION['sitePanels'][$curPanel]['showInterval']?1:0;
$showArea=$_SESSION['sitePanels'][$curPanel]['showArea']?1:0;
$showPage=$_SESSION['sitePanels'][$curPanel]['showPage']?1:0;
$showImgAfterTitle=$_SESSION['sitePanels'][$curPanel]['showImgAfterTitle']?1:0;
$showSignupForm=$_SESSION['sitePanels'][$curPanel]['signupForm']?1:0;
$directLink=$_SESSION['sitePanels'][$curPanel]['directLink']?1:0;

$intervalSelect=array('none'=>'Do Not Show','always'=>'Show Continuously','1_'=>'Once Per Day','7_'=>'Once Per Week','14_'=>'Every 2 Weeks','30_'=>'Once Per Month','60_'=>'Every 2 Months','182_'=>'Every 6 Months');
$areaSelect=array('all'=>'All Pages','home'=>'Homepage Only','sub'=>'Subpages Only');
if(!empty($_SESSION['sitePanels'][$curPanel]['nlPostSubscribeOpt'])){$areaSelect['nlPost']='Newsletter Post Signup';} //DBH 6-21-25

if($showPage){
   $areaSelect['-']='---------';
   $pgRes=processDB('query',"SELECT * FROM `_page_setup` WHERE `action` LIKE '%html|%' OR `action` LIKE 'mixed|%' OR `action` LIKE 'preset|%' ORDER BY `title` ASC");
   while($pgRow=processDB('assoc',$pgRes)){
      $areaSelect['p_'.$pgRow['id']]=$pgRow['title'];
   }
}
//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $showImage, $mobileImage, $showTicker, $showTitle, $showSubTitle, $showDescription, $showPosition, $showAction, $showLinkTitle, $imgInputType, $shareImages, $showDateRange, 
	$imgCol, $imgDir, $adminOnlyTitle, $showDescHTML, $showPgSelect, $showSglPgSelect, $hideImage, $showUseSrcImg, $showImgCrop; //panel globals
	global $showWidth, $homePageSelect, $showDelay, $showInterval, $showArea, $intervalSelect, $areaSelect, $showImgAfterTitle, $showSignupForm, $hideTitleOpt, $directLink;
	switch($getData){
	
	case 'input':
		ob_start();

		ob_start();
		if(!$hideImage){
			print dbFileSetup(array('title'=>'Image','DBcol'=>$imgCol,'uploadFolder'=>$imgDir,'allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'Image','hideFiles'=>strpos($imgCol,'lib')!==false?0:1,'cropSelect'=>$showImgCrop));
			if($mobileImage){
				print dbFileSetup(array('title'=>'Mobile Image','DBcol'=>$imgCol.'_mobile','uploadFolder'=>$imgDir.'_mobile','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'Image','hideFiles'=>strpos($imgCol,'lib')!==false?0:1/*,'cropSelect'=>$showImgCrop*/));
			}
		}
		if($showUseSrcImg){
			print dbCheckBoxSetup(array('title'=>'Use Source Image','notePostInput'=>'Uploaded image is already optimized','DBcol'=>'useSrcImg','checked'=>$_SESSION['sitePanels'][$curPanel]['showUseSrcImgDefYes']?1:0));
		}
		$imgInputs=ob_get_clean();
        
		print dbOrderAndCatsSetup();
		
		#print dbFieldSetup(array('title'=>'Weblink','note'=>'(optional)','DBcol'=>'weblink','width'=>250,'validate'=>0));
		#print dbSelectSetup(array('title'=>'Link Target','DBcol'=>'target','selectList'=>array("_self"=>"Same Window","_blank"=>"New Window")));
		#print dbFieldSetup(array('title'=>'Image Title','note'=>'(admin use only)','DBcol'=>'title','width'=>250,'validate'=>0));
		#print dbSelectSetup(array('title'=>'Category','DBcol'=>'category','selectList'=>'DBcol','sort'=>1,'allowNew'=>1,'selectOneDef'=>1,'firstOption'=>'[Direct Access Only]'));
		if($showTitle){
         $titleLabel=$_SESSION['sitePanels'][$curPanel]['titleLabel']?$_SESSION['sitePanels'][$curPanel]['titleLabel']:'Title';
			if($_SESSION['sitePanels'][$curPanel]['titleOneLine']){
				print dbFieldSetup(array('title'=>$titleLabel,'DBcol'=>'title','note'=>$adminOnlyTitle?'(admin only)':'','width'=>$_SESSION['sitePanels'][$curPanel]['descWidth']?$_SESSION['sitePanels'][$curPanel]['descWidth']:300,
				'validate'=>0,'maxLength'=>$_SESSION['sitePanels'][$curPanel]['titleMaxLength']?$_SESSION['sitePanels'][$curPanel]['titleMaxLength']:'','isHTML'=>$_SESSION['sitePanels'][$curPanel]['titleHTML']));
			}else{
				print dbTextAreaSetup(array('title'=>$titleLabel,'DBcol'=>'title','note'=>$adminOnlyTitle?'(admin only)':'','width'=>$_SESSION['sitePanels'][$curPanel]['descWidth']?$_SESSION['sitePanels'][$curPanel]['descWidth']:300,
				'rows'=>3,'validate'=>0,'maxLength'=>$_SESSION['sitePanels'][$curPanel]['titleMaxLength']?$_SESSION['sitePanels'][$curPanel]['titleMaxLength']:'','isHTML'=>$_SESSION['sitePanels'][$curPanel]['titleHTML']));
			}
			if($_SESSION['sitePanels'][$curPanel]['titleColor']){print dbColorPickerSetup(array('title'=>'Title Color','DBcol'=>'titleColor','defColor'=>'#000000'));}
         if($hideTitleOpt){
            print dbCheckBoxSetup(array('title'=>"Hide Title",'DBcol'=>'hideTitle','checked'=>0));
         }
		}
		if($showSubTitle){
			if($_SESSION['sitePanels'][$curPanel]['subtitleOneLine']){
				print dbFieldSetup(array('title'=>'Subtitle','DBcol'=>'subtitle','width'=>$_SESSION['sitePanels'][$curPanel]['descWidth']?$_SESSION['sitePanels'][$curPanel]['descWidth']:300,
				'validate'=>0,'maxLength'=>$_SESSION['sitePanels'][$curPanel]['subtitleMaxLength']?$_SESSION['sitePanels'][$curPanel]['subtitleMaxLength']:''));
			}else{
				print dbTextAreaSetup(array('title'=>'Subtitle','DBcol'=>'subtitle','width'=>$_SESSION['sitePanels'][$curPanel]['descWidth']?$_SESSION['sitePanels'][$curPanel]['descWidth']:300,
				'rows'=>3,'validate'=>0,'maxLength'=>$_SESSION['sitePanels'][$curPanel]['subtitleMaxLength']?$_SESSION['sitePanels'][$curPanel]['subtitleMaxLength']:''));
			}
			if($_SESSION['sitePanels'][$curPanel]['subtitleColor']){print dbColorPickerSetup(array('title'=>'Subtitle Color','DBcol'=>'subtitleColor','defColor'=>'#000000'));}
		}
		if($showImgAfterTitle){print $imgInputs;}
		if($showDescription){
         $descLabel=$_SESSION['sitePanels'][$curPanel]['descLabel']?$_SESSION['sitePanels'][$curPanel]['descLabel']:'Description';
			if($showDescHTML){
				print dbHTMLeditorSetup(array('title'=>$descLabel,'DBcol'=>'actionContent','showLinkRef'=>1,'defText'=>'<p></p>'));
			}else{
				print dbTextAreaSetup(array('title'=>$descLabel,'DBcol'=>'description','width'=>$_SESSION['sitePanels'][$curPanel]['descWidth']?$_SESSION['sitePanels'][$curPanel]['descWidth']:300,
				'rows'=>$_SESSION['sitePanels'][$curPanel]['descRows']?$_SESSION['sitePanels'][$curPanel]['descRows']:4,'maxLength'=>$_SESSION['sitePanels'][$curPanel]['descMaxLength']?$_SESSION['sitePanels'][$curPanel]['descMaxLength']:''));
			}
		}
		if($showPosition){
			print dbFieldSetup(array('title'=>'Copy Pos H','note'=>'(horiz offset)','DBcol'=>'copyH','width'=>60,'validate'=>0,'isInt'=>1,'defText'=>''));
			print dbFieldSetup(array('title'=>'Copy Pos V','note'=>'(vert offset)','DBcol'=>'copyV','width'=>60,'validate'=>0,'isInt'=>1,'defText'=>''));
		}
		if(!$showImgAfterTitle){print $imgInputs;}
		
		if($showSignupForm){
			print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">Signup Form:</span>','DBcol'=>'signupForm','checked'=>0,'notePostInput'=>'Include newsletter '.($_SESSION['sitePanels']['_usracts']['txtMsgMarketing']?'&amp; text messaging':'').' subscription form'));
		}

		if($showAction){
			print dbActionSelectSetup(array('title'=>'Link Action','DBcol'=>'action','defAction'=>'','showLinkRef'=>1,'noAlias'=>1,'noHTML'=>1/*,'refLinkType'=>'hrefAbs','TRcolor'=>'#e5ebee'*/));
			print dbSelectSetup(array('title'=>'Link Target','DBcol'=>'target','selectList'=>array("_self"=>"Same Window","_blank"=>"New Window")));
		}
		#print dbSelectSetup(array('title'=>'Category','DBcol'=>'category','selectList'=>'DBcol','sort'=>1,'allowNew'=>1,'selectOneDef'=>1,'firstOption'=>'[Direct Access Only]'));
		if($showLinkTitle){
			print dbFieldSetup(array('title'=>'Link Title','DBcol'=>'linkTitle','width'=>300,'validate'=>0));
		}
		if($showWidth){
			print dbFieldSetup(array('title'=>'Custom Width'/*,'note'=>'(optional)'*/,'DBcol'=>'dispWidth','width'=>60,'validate'=>0,'isInt'=>1,'validate'=>0,'defText'=>$_SESSION['sitePanels'][$curPanel]['defWidth'],'notePostInput'=>'px'));
		}
		if($showArea){
			print dbSelectSetup(array('title'=>'Display Area','DBcol'=>'dispArea','selectList'=>$areaSelect,'onchange'=>!empty($_SESSION['sitePanels'][$curPanel]['nlPostSubscribeOpt'])?'checkDispAreaTog();':''));
		}
		if($showInterval){
			print dbSelectSetup(array('title'=>'Display Interval','DBcol'=>'dispInt','selectList'=>$intervalSelect,'trClass'=>'standardOpts'));   
		}
		if($showDelay){
			print dbFieldSetup(array('title'=>'Display Delay'/*,'note'=>'(optional)'*/,'DBcol'=>'dispDelay','width'=>60,'validate'=>0,'isInt'=>1,'validate'=>0,'defText'=>$_SESSION['sitePanels'][$curPanel]['defDelay'],'notePostInput'=>'seconds','trClass'=>'standardOpts'));
		}
		if($showDateRange){
			#print dbDatePickerSetup(array('title'=>'Start Date','note'=>'','DBcol'=>'startDate','validate'=>1,'hideReset'=>0,'showDef'=>0));
			#print dbDatePickerSetup(array('title'=>'End Date','note'=>'','DBcol'=>'stopDate','validate'=>1,'hideReset'=>0,'showDef'=>0));
			print dbDateSelectSetup(array('title'=>'Start Date','DBcol'=>'startDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1,'trClass'=>'standardOpts'));
			print dbDateSelectSetup(array('title'=>'End Date','DBcol'=>'stopDate','useHour'=>0,'useMin'=>0,'hideDate'=>0,'isInt'=>1,'allowNoDate'=>1,'trClass'=>'standardOpts'));
		}
		if($homePageSelect){
			print dbCheckBoxSetup(array('title'=>'Homepage Display','DBcol'=>'homepage','checked'=>0,'trClass'=>'standardOpts'));
		}
		if($showPgSelect){
			print dbAssocIframeSetup(array('title'=>($homePageSelect?'Subpage Display':'Display Pages'),'DBcol'=>'assocPages','height'=>138,'width'=>300,
			'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=assocPages&checkTable=_page_setup&itemCol=id&dispCol=title&hideItem=1&selectAll=1&condString='.($homePageSelect?"`homePg`!='1' AND ":'').'(`action` LIKE \'html|%\' OR `action` LIKE \'mixed|%\' OR `action` LIKE \'alias|%\' OR `action` LIKE \'preset|%\')&orderBy=title&orderDir=ASC'.($recordID?'&recordID='.$recordID:'')));
		}elseif($showSglPgSelect){
			print dbSelectSetup(array('title'=>($homePageSelect?'Subpage Display':'Display Page'),'DBcol'=>'dispPage','selectOneDef'=>1,'selectList'=>'otherDBcol','otherDB'=>'_page_setup','otherDBcol'=>'id','otherDBdisp'=>'title','filterString'=>'(`action` LIKE \'html|%\' OR `action` LIKE \'mixed|%\' OR `action` LIKE \'alias|%\' OR `action` LIKE \'preset|%\')', 'orderBy'=>'pageOrder','orderDir'=>'ASC','trClass'=>'standardOpts'));
		}
		#if($directLink){
		#	print dbCheckBoxSetup(array('title'=>'Direct Link Only','DBcol'=>'directLink','checked'=>0,'notePostInput'=>'Only display if the direct link URL is used'));
		#}
      if($_SESSION['sitePanels'][$curPanel]['showOverlayType']){
			print dbSelectSetup(array('title'=>'Overlay Type','DBcol'=>'overlayType','selectList'=>array('fl'=>'Full Screen Modal','ft'=>'Floating Modal')));
      }

		//include any custom processing if requested
		if(@$customProcess){print customRecordEdit($getData);}
		
		#print dbCheckBoxSetup(array('title'=>'Show in Library','DBcol'=>'libShow','checked'=>1));
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));

      ?>
      <script>
         function checkDispAreaTog(){ //alert($("#db__dispArea").val());
            dispAreaSel=$("#db__dispArea").val();
            $(".standardOpts").css({display:dispAreaSel=='nlPost'?'none':'table-row'});
         }
      </script>
      <?php
		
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
	 	dbCheckboxProcess(array('approved'/*,'libShow'*/));
		if($homePageSelect){dbCheckboxProcess(array('homepage'));}
		if($showUseSrcImg){dbCheckboxProcess(array('useSrcImg'));}
		if($showSignupForm){dbCheckboxProcess(array('signupForm'));}
      if($hideTitleOpt){dbCheckboxProcess(array('hideTitle'));}
      #if($directLink){dbCheckboxProcess(array('directLink'));}
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}
		
		//process HTML editors
	 	if($showDescHTML){dbHTMLprocess(array('actionContent'));}
		
		//process action select
		if($showAction){dbActionSelectProcess(array('DBcol'=>'action'));}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		
		if($showWidth){$GLOBALS['db__dispWidth']=intval($GLOBALS['db__dispWidth']);}
		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		#dbSelectProcess(array('DBcol'=>'category'));
		
		//process the date variables
		if($showDateRange){
			#dbDatePickerProcess(array('DBcol'=>'startDate'));
			#dbDatePickerProcess(array('DBcol'=>'stopDate','endOfDay'=>1));
			dbDateProcess(array('DBcol'=>'startDate','isInt'=>1));
			dbDateProcess(array('DBcol'=>'stopDate','isInt'=>1,'endOfDay'=>1));
		}

      //6-21-25 DBH - if being used as a post newsletter signup callout, clear start/stop dates, delay, and interval
      if(!empty($GLOBALS['db__dispArea']) && $GLOBALS['db__dispArea']=='nlPost'){
         $GLOBALS['db__dispInt']=$GLOBALS['db__dispDelay']=$GLOBALS['db__startDate']=$GLOBALS['db__stopDate']=0;
      }

		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));;			
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		if(!$hideImage){
			$uploadList=array();
			#$uploadList[]=array('DBcol'=>'libimg_thumb','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>1,'uploadFolder'=>'file_thumbs');
			#$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>array('PDF','DOC','RTF','TXT','PUB'),'overwriteOK'=>1);
			#$uploadList[]=array('DBcol'=>'libimg_1','allowedExt'=>array('JPG','JPEG','PNG'),'overwriteOK'=>0);
			$uploadList[]=array('DBcol'=>$imgCol,'uploadFolder'=>$imgDir,'createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
			if($mobileImage){
				$uploadList[]=array('DBcol'=>$imgCol.'_mobile','uploadFolder'=>$imgDir.'_mobile','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0);
			}
		}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
		//include the associations capture function
		if($multiCats){$returnData.=assocProcess(array('category'));}
		if($showPgSelect){$returnData.=assocProcess(array('assocPages'));}
		//since we have multiple assocs to update - remove the 'return' strings from them, so that they all execute
		if($multiCats && $showPgSelect){$returnData=str_replace("return","",$returnData)."\nreturn true;\n";}
	break;
	
	//HTML editor options
	case 'HTMLeditorH': return $_SESSION['sitePanels'][$curPanel]['editorHeight']?$_SESSION['sitePanels'][$curPanel]['editorHeight']:($customProcess?customRecordEdit($getData):0); break;
	case 'HTMLeditorW': return $_SESSION['sitePanels'][$curPanel]['editorWidth']?$_SESSION['sitePanels'][$curPanel]['editorWidth']:($customProcess?customRecordEdit($getData):0); break;
	/*case 'HTMLeditorCSS': return "/_css/content.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,|,link,unlink"; break;
	case 'HTMLeditorBtns2':return "cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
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
	global $showImage, $mobileImage, $showTicker, $showTitle, $showSubTitle, $showDescription, $showPosition, $showAction, $showLinkTitle, $imgInputType, $shareImages, $showDateRange, $imgCol, $imgDir, $adminOnlyTitle, $showDescHTML, $showPgSelect, $showSglPgSelect, $hideImage, $showUseSrcImgPanel;
	global $showWidth, $homePageSelect, $showDelay, $showInterval, $showArea, $intervalSelect, $areaSelect, $showSignupForm, $hideTitleOpt, $directLink;
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted - if the image column is a lib type and we are not using shared images, add that image column to the delete list
		$delCols=strpos($imgCol,'lib')!==false&&!$shareImages?array($imgCol=>$curPanel):array();
		removeReorderProcess($delCols,1,array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		if($showTitle){$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');}
		if(@$categorized){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title');}
		#$returnData[]=array('title'=>'Subtitle','type'=>'dbField','column'=>'subtitle');
		#$returnData[]=array('title'=>'Page','type'=>'dbSelect','column'=>'page');
		if($showDateRange){
			$returnData[]=array('title'=>'Start Date','type'=>'dbDateSpan','column'=>'startDate','isInt'=>1);
			$returnData[]=array('title'=>'End Date','type'=>'dbDateSpan','column'=>'stopDate','isInt'=>1);
		}
      if($showArea){
         $returnData[]=array('title'=>'Display Area','type'=>'dbSelect','column'=>'dispArea','selectList'=>$areaSelect);
      }
		if($homePageSelect){
			$returnData[]=array('title'=>'Homepage Display','type'=>'dbSelect','column'=>'homepage','boolean'=>1);
		}
		if($showPgSelect){
			$returnData[]=array('title'=>'Display Pages','type'=>'dbSelect','column'=>'assocPages','assoc'=>1,'checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title'/*,'condCol'=>'action','condVal'=>'html|_page_setup'*/,'sort'=>1);
		}elseif($showSglPgSelect){
			$returnData[]=array('title'=>'Display Page','type'=>'dbSelect','column'=>'dispPage','checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title');
		}
		if($showSignupForm){
			$returnData[]=array('title'=>'Signup Form','type'=>'dbSelect','column'=>'signupForm','boolean'=>1);
		}
		#if($directLink){
		#	$returnData[]=array('title'=>'Direct Link Only','type'=>'dbSelect','column'=>'directLink','boolean'=>1);
		#}
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Show in Library','type'=>'dbSelect','column'=>'libShow','boolean'=>1);
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		#$returnData="id";
		$returnData=$showDispOrder?"dispOrder":($showTitle?"title":"id");
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		if(@$categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
      if($showDelay){$headerList['Display<br />Delay']=0;}
      if($showArea){$headerList['Display<br />Area']=0;}
		if($homePageSelect){$headerList['Homepage<br />Display']=0;}
		if($showPgSelect){$headerList[$homePageSelect?'Subpage<br />Display':'Display<br />Pages']=0;}
		elseif($showSglPgSelect){$headerList[$homePageSelect?'Subpage<br />Display':'Display<br />Page']=0;}
		if($showTitle){
			$headerList['Title'.($adminOnlyTitle||$showSubTitle?'<div style="border-top:1px solid #ccc;margin-top:3px;padding-top:3px;color:#666;font-weight:normal;">'.($showSubTitle?'Subtitle':'(admin only)').'</div>':'')]=0;
			if(@$_SESSION['sitePanels'][$curPanel]['titleColor']){$headerList['Title<br />Color']=0;}
		}
      if($hideTitleOpt){$headerList['Hide Title']='hideTitle';}
		if($showSubTitle){
			if(!$showTitle){$headerList['Subtitle']=0;}
			if(@$_SESSION['sitePanels'][$curPanel]['subtitleColor']){$headerList['Subtitle<br />Color']=0;}
		}
		if($showDescription){$headerList['Description']=0;}
		if(!$hideImage){$headerList['Callout<br />Image']=0;if($mobileImage){$headerList['Mobile<br />Image']=0;}}
		if($showUseSrcImgPanel){$headerList['Use<br />Source']=0;}
		if($showLinkTitle||$showAction){$headerList['Link']=0;}
		if($showSignupForm){$headerList['Signup<br />Form']='signupForm';}
	
		#if($showAction){$headerList['Link Action']=0;}
		#if($showDelay){$headerList['Display Delay']=0;}
		#if($showWidth){$headerList['Custom Width']=0;}
		if($showDateRange){$headerList=array_merge($headerList,array('Start Date'=>'startDate','End Date'=>'stopDate'));}
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
      if($directLink){$headerList['Direct Link']=0;}
		if($_SESSION['sitePanels'][$curPanel]['previewLink']){$headerList['Preview']=0;}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
      $titleColWidth=$_SESSION['sitePanels'][$curPanel]['titleColWidth']??0;
      $descColWidth=$_SESSION['sitePanels'][$curPanel]['descColWidth']??0;
		if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		if(@$categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"],'collapsableMenu'=>$multiCats?1:0));}
      if($showDelay){
         $returnData.=cellDisplay(array('data'=>!empty($row['dispArea'])&&$row['dispArea']=='nlPost'?'n/a':$row['dispDelay'].'s','showNone'=>1,'useGray'=>1,'class'=>'bodySmallDarkOrange'));
      }
		if($showArea){$returnData.=cellDisplay(array('data'=>$row['dispArea']?$areaSelect[$row['dispArea']]:'','showNone'=>1,'useGray'=>1,'max-width'=>70));}
		if($homePageSelect){$returnData.=booleanToggleDisplay(array('DBcol'=>'homepage','bkgd'=>0,'reverse'=>0));}
		if($showPgSelect){$returnData.=assocListDisplay($row["assocPages"],($homePageSelect?1:0),array('collapsableMenu'=>$_SESSION['sitePanels'][$curPanel]['pgSelectNoCollapse']?0:1,'checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title'));}
		elseif($showSglPgSelect){
			$returnData.=cellDisplay(array('data'=>$row["dispPage"],'showNone'=>1,'useGray'=>1,'checkTable'=>'_page_setup','checkCol'=>'id','dispCol'=>'title'));
		}
		if($showTitle){
			$ttl=nl2br($row["title"]).($showSubTitle&&$row["subtitle"]?'<div style="border-top:1px solid #ccc;margin-top:3px;padding-top:3px;color:#666;">'.nl2br($row["subtitle"]).'</div>':'');
			$returnData.=cellDisplay(array('data'=>$ttl,'showNone'=>1,'useGray'=>1,'class'=>$showSubTitle||$showDescription?'bodySmallBold':'','max-width'=>$titleColWidth?$titleColWidth:($showDescription?150:200)));
			if(@$_SESSION['sitePanels'][$curPanel]['titleColor']){$returnData.=cellDisplay(array('data'=>'<div style="background-color:'.$row['titleColor'].';">&nbsp;<br />&nbsp;</div>','nobr'=>0));}
		}

      if($hideTitleOpt){$returnData.=booleanToggleDisplay(array('DBcol'=>'hideTitle','bkgd'=>0,'reverse'=>1));}
		if($showSubTitle){
			if(!$showTitle){$returnData.=cellDisplay(array('data'=>nl2br($row["subtitle"]),'showNone'=>1,'useGray'=>1,'max-width'=>$titleColWidth?$titleColWidth:200));}
			if(@$_SESSION['sitePanels'][$curPanel]['subtitleColor']){$returnData.=cellDisplay(array('data'=>'<div style="background-color:'.$row['subtitleColor'].';">&nbsp;<br />&nbsp;</div>','nobr'=>0));}
		}
		if($showDescription){
			if($showDescHTML){$returnData.=hasContentDisplay($row["actionContent"]);}
			else{$returnData.=cellDisplay(array('data'=>$row["description"],'align'=>$row["description"]?'left':'center','showNone'=>1,'useGray'=>1,'max-width'=>$descColWidth?$descColWidth:($showTitle?150:200)));}
		}
		#$returnData.=cellDisplay(array('data'=>nl2br($row["subtitle"]),'align'=>'left'));
		if(!$hideImage){
			$returnData.=filePreviewDisplay($row[$imgCol],1);
			if($mobileImage){$returnData.=filePreviewDisplay($row[$imgCol.'_mobile'],1);}
		}
		if($showUseSrcImgPanel){$returnData.=booleanToggleDisplay(array('DBcol'=>'useSrcImg','bkgd'=>1,'reverse'=>0));}
		if($showLinkTitle||$showAction){
			$lnk=$row["linkTitle"].($showAction&&$row["action"]?'<div'.($row["linkTitle"]?' style="border-top:1px solid #ccc;margin-top:3px;padding-top:3px;"':'').' class="bodySmallDarkRed">'.actionDisplay(array('data'=>$row["action"],'showLink'=>1,'retTxtOnly'=>1)).'</div>':'');
			$returnData.=cellDisplay(array('data'=>$lnk,'showNone'=>1,'useGray'=>1,'max-width'=>$showDescription?100:150));
		}
		if($showSignupForm){$returnData.=booleanToggleDisplay(array('DBcol'=>'signupForm','bkgd'=>0,'reverse'=>1));}
		#if($showAction){$returnData.=actionDisplay(array('data'=>$row["action"],'showNone'=>1,'useGray'=>1,'showLink'=>1,'max-width'=>$showDescription?100:150));}
		#if($showDelay){$returnData.=cellDisplay(array('data'=>$row["dispDelay"],'showNone'=>1,'useGray'=>1));}
		#if($showWidth){$returnData.=cellDisplay(array('data'=>$row["dispWidth"],'showNone'=>1,'useGray'=>1));}
		#$returnData.=cellDisplay(array('data'=>$row["weblink"],'class'=>'bodySmallHot','isLink'=>1,'showNone'=>1,'useGray'=>1));
		if($showDateRange){
			$returnData.=cellDisplay(array('data'=>$row["startDate"]?date("n/j/y",$row["startDate"]):'','showNone'=>1,'useGray'=>1));
			$returnData.=cellDisplay(array('data'=>$row["stopDate"]?date("n/j/y",$row["stopDate"]):'','showNone'=>1,'useGray'=>1));
		}
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}

      if($directLink){
         $lnkURL=siteHostURL();
         if($row["dispPage"]){$lnkURL=prepActionLink($row["dispPage"],'page','hrefAbs');}
         elseif($row["dispArea"]&&strpos($row["dispArea"],'p_')===0){$lnkURL=prepActionLink(substr($row["dispArea"],2),'page','hrefAbs');}
			$returnData.=cellDisplay(array('data'=>$lnkURL.'/?acdsp='.$row['id'],'showNone'=>1,'useGray'=>1,'isLink'=>1,'collapsableMenu'=>1));
      }

		if($_SESSION['sitePanels'][$curPanel]['previewLink']){
			$returnData.=cellDisplay(array('data'=>'<a href="/?alertpv='.$row['id'].'" target="_blank" class="cssBtn">Show</a>','showNone'=>1,'useGray'=>1));
		}

		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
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