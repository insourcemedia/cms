<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

//include the page order functions
require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/admin/_page_order.php');
$pgRecTitle=!empty($_SESSION['sitePanels']['_page_setup']['pgRecAltTitle'])?$_SESSION['sitePanels']['_page_setup']['pgRecAltTitle']:'Page';
$pgAltGroupTitle=$_SESSION['sitePanels']['_page_setup']['pgAltGroupTitle']??'';
$sitemapImages=$_SESSION['sitePanels']['_page_setup']['sitemapImages']??0;//3-30-26 cavcom

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $customProcess, $pgRecTitle, $pgAltGroupTitle, $sitemapImages;
	
	switch($getData){
	
	case 'input':
		ob_start(); 
		
		ob_start();
		
		global $sublistHTML, $subPgCt; $pgOrderSelectHTML=pageOrderSelect(); //setup page order data here for possible use by custom setup script as well as below
		
		?>
		<input type="hidden" name="isHomePg" id="isHomePg" value="<?php print $row['homePg']; ?>" />
		<input type="hidden" name="urlLocked" id="urlLocked" value="<?php print $row['urlLocked']; ?>" />
		<input type="hidden" name="contentLocked" id="contentLocked" value="<?php print $row['contentLocked']; ?>" />
		<input type="hidden" name="posLocked" id="posLocked" value="<?php print $row['urlLocked']; ?>" />
		<?php

		if($row['homePg']==1){ ?>
			<tr><td colspan="2" style="font-weight:bold;color:#990000;font-size:15px;background:#efd7d7;" align="center">** HOMEPAGE CONTENT **</td></tr>
		<?php }
		print dbFieldSetup(array('title'=>$pgRecTitle.' Title','DBcol'=>'title','width'=>300,'validate'=>($row['homePg']?0:1),'disabled'=>($recordID&&$row['titleLocked']==1?1:0)/*,'uniqueCheck'=>accessData('reservedNames')*/));
		if($_SESSION['sitePanels']['_page_setup']['pageSubtitle']){
			print dbFieldSetup(array('title'=>$pgRecTitle.' Subtitle','DBcol'=>'subtitle','width'=>300,'validate'=>0,'disabled'=>($recordID&&$row['titleLocked']==1?1:0)/*,'uniqueCheck'=>accessData('reservedNames')*/));
		}
		print dbFieldSetup(array('title'=>'Nav Title','note'=>'optional','DBcol'=>'navTitle','width'=>300,'validate'=>0,'disabled'=>($recordID&&($row['titleLocked']==1/*||$row['homePg']*/)?1:0)));
		if($_SESSION['sitePanels']['_page_setup']['tabletNavTitle']){
			print dbFieldSetup(array('title'=>'Tablet Nav Title','note'=>'optional','DBcol'=>'navTitleTablet','width'=>300,'validate'=>0,'disabled'=>($recordID&&($row['titleLocked']==1/*||$row['homePg']*/)?1:0)));
		}
		//title used when the link for this page in the nav needs to be automaticaly moved to the subnav so that a top nav item does not have a link - ONLY NEEDED FOR TABLETS TO MAKE NORMAL NAV DROPDOWNS ACCESSIBLE
		//saveRawNavData is required for this to work
		if(accessData('structure','saveRawNavData') && !$_SESSION['sitePanels']['_page_setup']['noTabletSubnavOpt']){
			print dbFieldSetup(array('title'=>'Tablet Auto&nbsp; <br/>Subnav Title','note'=>'if applicable','DBcol'=>'subnavTitleTablet','width'=>300,'validate'=>0,'disabled'=>($recordID&&($row['titleLocked']==1/*||$row['homePg']*/)?1:0)));
		}
		print dbFieldSetup(array('title'=>$pgRecTitle.' URL','note'=>'optional','DBcol'=>'pageURL','width'=>300,'validate'=>0,/*'uniqueCheck'=>1,*/'disabled'=>($recordID&&($row['urlLocked']==1||$row['homePg'])?1:0)));
		/*if($row['urlLocked']==1||$row['homePg']){ ?><input type="hidden" name="lockedURL" id="lockedURL" value="<?php print $row['homePg']?'home':$row['pageURL']; ?>" /><?php }*/
		

		if($customProcess && !$row['contentLocked']){
			print customRecordEdit('inputPreEditor'); //if this extra group exists, its content is specifically meant to be shown above the HTML editor
		}

		//if there is an actionNote, display it here:
		if($row['threadTable']){$tblNm=$row['threadTable'];
			#$tblTitle=$_SESSION['sitePanels'][$tblNm]['sgl'];
			$tblTitle=$_SESSION['sitePanels'][$tblNm]['ctl']?$_SESSION['sitePanels'][$tblNm]['ctl']:($_SESSION['sitePanels'][$tblNm]['ptl']?$_SESSION['sitePanels'][$tblNm]['ptl']:$_SESSION['sitePanels'][$tblNm]['plr']);
			$row['actionNotes'].=($row['actionNotes']?'<br />':'').'Content entered here will be followed by '.$tblTitle;#.' records';
		}
		if($row['actionNotes']){
			if($row['lookupURL']=='estore' && $_SESSION['masterPrefs']['defaultShopCat']=='txt'){$row['actionNotes']='Content entered here will be shown ONLY when the shop is initially opened.';}
			print dbDisplayOnlySetup(array('title'=>'Page Notes','defText'=>$row['actionNotes'],'class'=>'bodyBoldRed'));
		}
		
		//page action may be locked
		if($recordID&&$row['contentLocked']==1){
			print dbDisplayOnlySetup(array('title'=>$pgRecTitle.' Action','DBcol'=>'dummy','defText'=>'<span style="font-weight:bold;color:#777;">Preset Content - Not User Editable</span>','class'=>'bodyBold')); 
		}else{
			//NOTE that if this is a mixed content page (part html here, part database content from elsewhere) only allow html page action
			print dbActionSelectSetup(array('title'=>$pgRecTitle.' Action','DBcol'=>'action','defAction'=>!$recordID?$_SESSION['sitePanels']['_page_setup']['defAction']:'','showLinkRef'=>1,'useContentfiles'=>1,'hideTemplates'=>(strpos($row['action'],'mixed')===0||$row['templateLocked']==1?1:0),
			/*'curTemplate'=>($recordID?$row['actionTemplate']:''),*/'templateGroup'=>'page','htmlOnly'=>($recordID&&($row['htmlOnly']||strpos($row['action'],'mixed')===0)?1:0),'showInstructions'=>1,'TRcolor'=>'#f6f8fa','tdStyle'=>'padding-top:9px;padding-bottom:6px;',
			'showOverlay'=>accessData('structure','showOverlay')&&!$row['homePg']?1:0,'pswdAccess'=>accessData('structure','pswdPages')/*&&!$row['homePg']*/?1:0));
		}
		
		if(!$row['homePg'] && $pgRecTitle=='Page'){print dbSelectSetup(array('title'=>'Page Target','DBcol'=>'target','selectList'=>array("_self"=>"Same Window","_blank"=>"New Window"),'tdStyle'=>'padding-top:8px;'));}

		if($sitemapImages){//3-30-26 cavcom
         print dbTextAreaSetup(array('title'=>'Sitemap Images','note'=>'filenames only&nbsp;<br />one per line','DBcol'=>'sitemapImages','width'=>300,'rows'=>3));
      }

		//include login required checkbox if this site has login pages
		if(accessData('structure','loginPages')){
			if($recordID&&$row['loginLocked']==1){
				$acctReqTitle=$_SESSION['sitePanels']['_page_setup']['acctReqRecTitle']?$_SESSION['sitePanels']['_page_setup']['acctReqRecTitle']:'User Act Req';
				print dbDisplayOnlySetup(array('title'=>'<span style="font-weight:normal;color:#990000;">'.$acctReqTitle.'</span>','DBcol'=>'dummy',
				'defText'=>'<span style="font-weight:bold;color:#777;">'.(($row['loginReq']?'Yes':'No').' - Not User Editable</span>'),'class'=>'bodyBold'));
			}else{
				$acctReqTitle=$_SESSION['sitePanels']['_page_setup']['acctReqRecTitle']?$_SESSION['sitePanels']['_page_setup']['acctReqRecTitle']:'User Account&nbsp;<br />Required';
				print dbCheckBoxSetup(array('title'=>$acctReqTitle,'redTitle'=>1,'noBold'=>1,'tdVert'=>'middle','DBcol'=>'loginReq','checked'=>0));
			}
			if(accessData('accountLoginPagesUnlistedOpt')||accessData('accountLoginPagesCustomTitle')){
				print dbFieldSetup(array('title'=>'Account Page Title','note'=>'shown in acct pg list','DBcol'=>'acctTitle','width'=>300,'validate'=>0,'notePostInput'=>accessData('accountLoginPagesUnlistedOpt')?' A title is required for link to appear in account':''));
			}
		}
		
		//include SSL required checkbox if this site has SSL pages
		if(accessData('structure','sslPages') && $_SESSION['masterPrefs']['sitewideSSL']!='yes'){
			if($recordID&&$row['sslLocked']==1){
				print dbDisplayOnlySetup(array('title'=>'<span style="font-weight:normal;color:#990000;">SSL Req</span>','DBcol'=>'dummy',
				'defText'=>'<span style="font-weight:bold;color:#777;">'.(($row['sslReq']?'Yes':'No').' - Not User Editable</span>'),'class'=>'bodyBold'));
			}else{
				print dbCheckBoxSetup(array('title'=>'Secure Page&nbsp;<br />(ssl/https)','redTitle'=>1,'noBold'=>1,'tdVert'=>'middle','DBcol'=>'sslReq','checked'=>0));
			}
		}
		
		//include any custom processing if requested - if it is not set in its own group div, add it to the page content group div
		if($customProcess){
			print customRecordEdit('inputTopGroup'); //if this extra group exists, its content is specifically meant to be shown in the top level input group
			$HTMLinput_custom=customRecordEdit($getData); 
			if($HTMLinput_custom && strpos($HTMLinput_custom,'inputGroupEnclose')===false){print $HTMLinput_custom; $HTMLinput_custom="";}
		}
		
		//publish checkbox may be locked
		if($recordID&&$row['pubLocked']==1){
			print dbDisplayOnlySetup(array('title'=>'<span style="font-weight:bold;color:#990000;">Publish</span>','DBcol'=>'dummy',
			'defText'=>'<span style="font-weight:bold;color:#777;">'.(($row['approved']?'Yes':'No').' - Not User Editable</span>'),'class'=>'bodyBold'));
		}else{
			print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		}
		
		if($_SESSION['sitePanels']['_page_setup']['noAdvancedConfig'] && $recordID){
			print dbDisplayOnlySetup(array('title'=>'Page ID','DBcol'=>'dummy','defText'=>$recordID,'class'=>'bodyPlain'/*,'trColor'=>'#eaeaea'*/));
		}
		
		$HTMLinput_pgContent=ob_get_clean();
		
		print dbInputGroupSetup(array('title'=>$pgAltGroupTitle?$pgAltGroupTitle:strtoupper($pgRecTitle).' CONTENT','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput_pgContent));

		if($customProcess){print $HTMLinput_custom;} //print any custom inputs here - NOTE we separate like this in case custom elements should be placed in the $HTMLinput_pgContent area instead of a new custom area
		
		//page location is NOT applicable to the homepage
		if(!$row['homePg'] && !$_SESSION[$curPanel.'-no_reorder'] && $row['title']!='Style Guide'){
			ob_start();
			if($row['posLocked']==1){
				print dbDisplayOnlySetup(array('title'=>$pgRecTitle.' Location','DBcol'=>'dummy','defText'=>'<span style="font-weight:bold;color:#777;">Preset Location - Not User Editable</span>','class'=>'bodyBold'));
			}else{ ?>
				<tr>
				<td class="bodyPlain" align="right" valign="middle">Select&nbsp;Location:</td>
				<td class="bodyBold" align="left" valign="middle">
				<?php /*global $sublistHTML; print pageOrderSelect(); #SET UP ABOVE NOW */ print $pgOrderSelectHTML; ?>
				</td>
				</tr>
				<tr>
				<td class="bodyPlain" align="right" valign="top"><span id="locIDtag">Current&nbsp;Location</span>:</td>
				<td class="bodyPlain" align="left" valign="top"><div style="font-weight:bold;margin:0px 0px 4px 5px;color:#003366;" id="curPageOrderDisp"></div></td>
				</tr>
				<?php if(accessData('structure','navDepth')>1){ ?><tr>
				<td class="bodyPlain" align="right" valign="top">Subpages:<br /></td>
				<td class="bodySmall" align="left" valign="top"><?php print $sublistHTML; ?></td>
				</tr>
			<?php }
			}
			if(!$row['homePg'] && accessData('structure','showNavHide')){print dbCheckBoxSetup(array('title'=>'Hide From Site Nav','note'=>'non stand-alone pgs','DBcol'=>'navHide','checked'=>0));}
			$HTMLinput=ob_get_clean();
			if($recordID && $row['pageOrder']){$_SESSION['oldValues']['pageOrder']=$row['pageOrder'];} //record the current page order in the old values array
			print dbInputGroupSetup(array('title'=>strtoupper($pgRecTitle).' LOCATION','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		}
		
		//setup sharing image inputs if required
		$shareImgInputs="";
		//add hero image preload input, used in shard_lib page metadata setup - 2-27-24 DBH
      ob_start();
      print dbFieldSetup(array('title'=>'Hero Image Preload','note'=>'relative image path','DBcol'=>'preloadImg','width'=>400));
		$shareImgInputs.=ob_get_clean();
		if(!$_SESSION['sitePanels'][$curPanel]['noShareImage']){
			ob_start();
			print dbFileSetup(array('title'=>'Sharing Image','note'=>' - optional - 1200 x 630 optimal size','DBcol'=>'libimg_share','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,
			'fileType'=>'image','hideFiles'=>0,'cropSelect'=>1,'uploadFolder'=>'_page_setup_share'));
			print dbSelectSetup(array('title'=>'Share Image Style','noteClass'=>'','DBcol'=>'share_img_style','selectList'=>array('rectangle','square'),'selectOneDef'=>0));
			$shareImgInputs.=ob_get_clean();	
		}	
      
		//page metadata inputs - for content pages only
		if(!accessData('globalMetaData') && $pgRecTitle=='Page' && (!$recordID || strpos($row['action'],'preset')===0 || strpos($row['action'],'mixed')===0 || strpos($row['action'],'html')===0)){
			ob_start(); 
			print dbTextAreaSetup(array('title'=>'Page Description','note'=>'search engine use,<br />1-2 sentences','DBcol'=>'description','width'=>400,'rows'=>5));
			print dbFieldSetup(array('title'=>'Alternate Meta Title','note'=>'optional - metatag only,&nbsp;<br />defaults to page title','DBcol'=>'metaTitle','width'=>400));
			print dbTextAreaSetup(array('title'=>'Page Specific Header <br />Schema or Javascript','note'=>'added to &lt;head&gt; tag','DBcol'=>'include_head_close','width'=>400,'rows'=>6,'isHTML'=>1,'noStripTags'=>1));
			
			print $shareImgInputs; unset($shareImgInputs); //add sharing image inputs here if this section exists, and clear so they are not duplicated below
			
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'PAGE METADATA','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput)); 
		}
		if(!$_SESSION['sitePanels']['_page_setup']['noAdvancedConfig']){
			ob_start(); //advanced config controls
			?>
			<tr><td class="bodySmallBold" align="center" colspan="2"><div style="padding:5px 0px 5px 0px;color:#990000;" class="borderRoundSM barRed">
			<img src="/_images/shared/icon_alert.png" align="absbottom" style="position:relative" /><span style="position:relative;top:-2px;margin-left:10px;">WEBMASTER USE ONLY</span></div></td></tr>
			<?php 
			
			if(isset($shareImgInputs)){print $shareImgInputs;} //if sharing inputs exist and weren't added above, add them here
			
			if($row['prefsLocked']!=1){
				print dbFieldSetup(array('title'=>$pgRecTitle.' Setup Data','noteClass'=>'bodySmallRed','DBcol'=>'prefs','width'=>300,'validate'=>0/*,'trColor'=>'#eaeaea'*/));
			}
			print dbFieldSetup(array('title'=>'Thread Replace Txt','noteClass'=>'bodySmallRed','DBcol'=>'replaceText','width'=>300,'validate'=>0/*,'trColor'=>'#eaeaea'*/));
			print dbSelectSetup(array('title'=>'Show Table Thread','noteClass'=>'bodySmallRed','DBcol'=>'threadTable','selectList'=>accessData('assetOptions','tableNames'),'selectOneDef'=>1/*,'trColor'=>'#eaeaea'*/));
			print dbCheckBoxSetup(array('title'=>'Hide Table Thread','noBold'=>1,'DBcol'=>'threadHide','checked'=>0));
			
			print dbDisplayOnlySetup(array('title'=>'<span style="color:#990000;">NOTE:</span>', 'note'=>'', 'DBcol'=>'noCol', 
			'defText'=>'<span style="color:#990000;">Auto record pages/subpages <strong>require</strong> a content page with<br />the <strong>table name or sitePanels &#x203a; linkPage URL</strong> to exist<br />for subpage $page and $area values to correctly populate.'.
			'<br />This table reference page does not have to be published.</span>'));
	
			print dbSelectSetup(array('title'=>'Auto Record Pages','noteClass'=>'bodySmallRed','DBcol'=>'curPgTbl','selectList'=>accessData('assetOptions','tableNames'),'selectOneDef'=>1/*,'trColor'=>'#eaeaea'*/));
			print dbSelectSetup(array('title'=>'Auto Record Subpages','noteClass'=>'bodySmallRed','DBcol'=>'subPgTbl','selectList'=>accessData('assetOptions','tableNames'),'selectOneDef'=>1/*,'trColor'=>'#eaeaea'*/));
			print dbCheckBoxSetup(array('title'=>'Have Auto Subpages&nbsp;<br />Use Current Page URL','noBold'=>1,'tdStyle'=>'font-style:italic;','tdVert'=>'middle','DBcol'=>'subPgTblUseCurPg','checked'=>0,'notePostInput'=>'current page URL replaces table name in subpage URL'));
			print dbSelectSetup(array('title'=>'Auto Category Pages','noteClass'=>'bodySmallRed','DBcol'=>'subPgCatsTbl','selectList'=>accessData('assetOptions','catTableNames'),'selectOneDef'=>1/*,'trColor'=>'#eaeaea'*/));
			print dbSelectSetup(array('title'=>'Empty Cats Display','DBcol'=>'subPgCatsShowEmpty','selectList'=>array('hide'=>"Hide Empty Cats",'top'=>'Show Top Level','all'=>'Show All Cats'),'selectOneDef'=>0/*,'trColor'=>'#eaeaea'*/));
			print dbCheckBoxSetup(array('title'=>'Categorized Records <br />As Cat Nav Subpages','noBold'=>1,'tdStyle'=>'','tdVert'=>'middle','DBcol'=>'subPgCatsTblRecs','checked'=>0));
			print dbFieldSetup(array('title'=>'Auto Record Filters','noteClass'=>'bodySmallRed','DBcol'=>'subPgFilters','width'=>300,'validate'=>0));
			print dbCheckBoxSetup(array('title'=>'No Nav Action','note'=>'nav href = #','noBold'=>1,'tdStyle'=>'','tdVert'=>'middle','DBcol'=>'noNavAction','checked'=>0));//setup for mnlordlaw.com practice parent page
			
			#if(accessData('structure','loginPages')){
				print dbCheckBoxSetup(array('title'=>'Acct Login Reload','DBcol'=>'loginReload','note'=>'reload page on login','checked'=>0));
			#}
			if(!empty($_SESSION['sitePanels']['_page_setup']['noSitemapOpt'])){
            print dbCheckBoxSetup(array('title'=>'Hide From Sitemap','DBcol'=>'noSitemap','note'=>'hide from sitemap.xml','checked'=>0));
         }
			
			if($recordID){print dbDisplayOnlySetup(array('title'=>'Page ID','DBcol'=>'dummy','defText'=>$recordID,'class'=>'bodyPlain'/*,'trColor'=>'#eaeaea'*/));}
			$HTMLinput=ob_get_clean();
			print dbInputGroupSetup(array('title'=>'ADVANCED CONFIG','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		}
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
		$ckBoxes=array();
		if($GLOBALS['type__navHide']){$ckBoxes[]='navHide';}
		if($GLOBALS['type__approved']){$ckBoxes[]='approved';}
		if($GLOBALS['type__loginReq']){$ckBoxes[]='loginReq';}
		if($GLOBALS['type__sslReq']){$ckBoxes[]='sslReq';}
		if($GLOBALS['type__threadHide']){$ckBoxes[]='threadHide';}
		if($GLOBALS['type__subPgTblUseCurPg']){$ckBoxes[]='subPgTblUseCurPg';}
		if($GLOBALS['type__subPgCatsTblRecs']){$ckBoxes[]='subPgCatsTblRecs';}
		if($GLOBALS['type__noNavAction']){$ckBoxes[]='noNavAction';}
		if($GLOBALS['type__loginReload']){$ckBoxes[]='loginReload';} #if(accessData('structure','loginPages')){}
      if(!empty($_SESSION['sitePanels']['_page_setup']['noSitemapOpt'])){$ckBoxes[]='noSitemap';}
		#if($GLOBALS['type__overlay']){$ckBoxes[]='overlay';}//now processed as part of dbActionSelectProcess below
		dbCheckboxProcess($ckBoxes);
		
		//conform page URL if available
		if($GLOBALS['db__pageURL']){$GLOBALS['db__pageURL']=urlPrepString($GLOBALS['db__pageURL']);}
		
		//process action select - preserve all HTML & PHP tags in action content (since some php code could possibly have been used, etc)
		if(!$GLOBALS['contentLocked']){dbActionSelectProcess(array('DBcol'=>'action','noStripTags'=>1));}
		
		//if curPgTbl or subPgCatsTbl has value, set the action to preset
		if($GLOBALS['db__subPgCatsTbl']||$GLOBALS['db__curPgTbl']){$GLOBALS['db__action']='preset|_page_setup';}
		
		//save direct lookup URL
		if(!$GLOBALS['urlLocked']||$GLOBALS['previewRecord']){generateLookupURL();}
		
		//process pageOrder if applicable (this function lives in the _page_order.php script)
		#if(!$GLOBALS['posLocked']){pageOrderProcess();}
		
		//if this page action is NOT preset, mixed or html, then it CANNOT be login Required or SSL required because it is pointing to a non-page action
		//NOTE that for preset and mixed, we DONT mess with these settings, since the user already cannot change the action type
		if(strpos($GLOBALS['db__action'],'preset')!==0 && strpos($GLOBALS['db__action'],'mixed')!==0){
			if(strpos($GLOBALS['db__action'],'html')!==0){
				$GLOBALS['db__sslReq']=0; $GLOBALS['db__sslLocked']=1; /*$GLOBALS['db__loginReq']=0; $GLOBALS['db__loginLocked']=1; - may want non-content pages to ONLY be available when users are logged in*/ 
			}else{
				$GLOBALS['db__loginLocked']=0; $GLOBALS['db__sslLocked']=0;
			}
		}
		
		#$GLOBALS['db__pageOrder']='999999';
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
		if(!$_SESSION['sitePanels'][$curPanel]['noShareImage']){
			$uploadList[]=array('DBcol'=>'libimg_share','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>'_page_setup_share');
		}
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
		
		//include any custom processing if requested
		if($customProcess){customRecordEdit($getData);}
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//process pageOrder if applicable (this function lives in the _page_order.php script)
		if(!$GLOBALS['posLocked']){pageOrderProcess(0,1);}
		//include any custom processing if requested
		if($customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if($onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	case 'HTMLeditorH': if($customProcess){return customRecordEdit($getData);} break;
	case 'HTMLeditorW': if($customProcess){return customRecordEdit($getData);} break;
	case 'HTMLeditorBtns1':if($customProcess){return customRecordEdit($getData);} break;
	case 'HTMLeditorBtns2':if($customProcess){return customRecordEdit($getData);} break;
	#case 'HTMLeditorBtns3':return ""; break;
	/*case 'HTMLeditorCSS': return "/_css/content.css"; break;
	//case 'HTMLeditorBtns':return 'bold,italic,underline,bullist,numlist,forecolor,formatselect,styleselect,removeformat,link,unlink,undo,cleanup,code'; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns2':return "bullist,numlist,|,outdent,indent,blockquote,|,link,unlink,|,cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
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
	global $row, $curPanel, $filterString, $showRows, $headerList, $customProcess, $isPage, $pgRecTitle;
	
	#error_log('custom process='.$customProcess);
	
	switch($getData){
	
	case 'title':
		$returnData.=pageOrderPanelScript(); //this function lives in the _page_order.php script
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if($customProcess){ //updated for YTS 10/27/21 - allow adding to primary control set
			if($custData=customRecordsDisplay($getData)){
				if(strpos($custData,'groupDiv_')!==false){
					$returnData=str_replace('<!--close-controls--></div>',$custData,$returnData);
				}else{
					$returnData.=$custData;
				}
			}
		}
	break;
	
	
	case 'pageControls':
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted - NOTE, do NOT delete the thumbnails, since OTHER DATA TABLES may be using these thumbnail images
		#$delCols=array('libimg_thumb'=>'image_thumbs');
		#removeReorderProcess($delCols,0);
		//process pageOrderDelete - this function lives in the _page_order.php script
		pageOrderDelete();
		//include any custom processing if requested
		if($customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id','exact'=>1);
		$returnData[]=array('title'=>$pgRecTitle.' Title','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Content','type'=>'dbField','column'=>'actionContent');
		
		//include any custom processing if requested
		if($customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		if(accessData('structure','showNavHide')){$returnData[]=array('title'=>'Nav Hide','type'=>'dbSelect','column'=>'navHide','boolean'=>1);}
		if(accessData('structure','showOverlay')){$returnData[]=array('title'=>'Overlay Page','type'=>'dbSelect','column'=>'overlay','boolean'=>1);}
		$returnData[]=array('title'=>'Page Target','type'=>'dbSelect','column'=>'target');
		if(accessData('structure','loginPages')){$returnData[]=array('title'=>'Acct Required','type'=>'dbSelect','column'=>'loginReq','boolean'=>1);}
		if(accessData('structure','sslPages') && $_SESSION['masterPrefs']['sitewideSSL']!='yes'){$returnData[]=array('title'=>'SSL Required','type'=>'dbSelect','column'=>'sslReq','boolean'=>1);}
		if(accessData('structure','loginPages')){$returnData[]=array('title'=>'Login Reload','type'=>'dbSelect','column'=>'loginReload','boolean'=>1);}
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		$showRows=1000;
		//filter the visible site branch if requested
		if(!$filterString || trim($filterString)=="WHERE `tmpPg`='0'"){
			if($_SESSION['pBranch'.$curPanel] && $_SESSION['pBranch'.$curPanel]!='all'){
				if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
				if($_SESSION['pBranch'.$curPanel]=='L1'){
					$sfx=(accessData('structure','navDepth')*2)-2;
					$filterString.="(pageOrder='STAND ALONE' OR pageOrder LIKE '%".str_pad('0',$sfx,'0')."') ";
				}elseif($_SESSION['pBranch'.$curPanel]=='L2'){
					$sfx=(accessData('structure','navDepth')*2)-4;
					$filterString.="pageOrder LIKE '%".str_pad('0',$sfx,'0')."' ";
				}else{
					$filterString.="pageOrder LIKE '".$_SESSION['pBranch'.$curPanel]."%' ";
				}
			}
		}
	break;
	
	
	case 'defSortBy':
		#$returnData="pageOrder";
		$returnData="`title`!='Style Guide', `pageOrder`='STAND ALONE', `pageOrder`+0 ASC, `title` ASC";
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		$headerList=array();
		if(!$_SESSION[$curPanel.'-no_reorder']){$headerList['Reorder']=0;}
		$headerList=array_merge($headerList,array($pgRecTitle.' Structure'=>'pageOrder',$pgRecTitle.' Action'=>0));
		//include any custom processing if requested
		if($customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		if(accessData('structure','pswdPages')){$headerList[$pgRecTitle.'<br />Pswd']=0;}
		//return to standard display
		if(!accessData('globalMetaData') && $pgRecTitle=='Page'){$headerList['SEO']=0;}
		if(accessData('structure','showPreviewLink')){$headerList['Preview']=0;}
		if(accessData('structure','showDirectLink')){$headerList['Direct<br />URL']=0;}
		if(accessData('structure','showOverlay')){$headerList['Overlay<br />Page']='overlay';}
		if(accessData('structure','showNavHide')){$headerList['Nav<br />Hide']='navHide';}
		$acctReqTitle=$_SESSION['sitePanels']['_page_setup']['acctReqTblTitle']?$_SESSION['sitePanels']['_page_setup']['acctReqTblTitle']:'Acct<br />Req';
		if(accessData('structure','loginPages')){$headerList[$acctReqTitle]='loginReq';}
		if(accessData('structure','sslPages') && $_SESSION['masterPrefs']['sitewideSSL']!='yes'){$headerList['SSL<br />Req']='sslReq';}
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		//set convenience variable to indicate whether or not this is a content page - or a link to some other resource
		$isPage=(strpos($row['action'],'preset')!==0 && strpos($row['action'],'mixed')!==0 && strpos($row['action'],'html')!==0)?0:1;
	
		//setup page reordering
		if(!$_SESSION[$curPanel.'-no_reorder']){
			if(!$row['posLocked']&&!$row['homePg']&&$row['title']!='Style Guide'){
				$id=createID(10); $poID=$row["id"].'_'.$id;
				$tmp=createCollapsingDiv('<div id="poDiv_'.$row["id"].'" style="white-space:nowrap;position:relative;">Loading Options ...</div>',$id,0,2);
				$tmp1=explode('<a',$tmp,2); $tmp2=explode('</a>',$tmp,2);
				$returnData.='<td align="center">'.$tmp1[0].'<a href="javascript:loadPageOrderOpts('.$row["id"].',\''.$poID.'\');" style="text-decoration:none;"><img 
				src="/_images/shared/icon_reorder_norm.png" id="divTogSign_'.$poID.'" onmouseover="imageSwap(\'enter\',\'divTogSign_'.$poID.'\');" onmouseout="imageSwap(\'leave\',\'divTogSign_'.$poID.'\');" /></a>'.$tmp2[1].'</td>';
			}else{
				$returnData.='<td align="center" class="crosshatchBkgd"><img  src="/_images/shared/icon_reorder_dead.png" /></td>';
			}
		}
		//prep combined title and location information
		$p=processOrderPos($row['pageOrder'],'decode',1);
		$pOrderDisp=processOrderPos($row['pageOrder'],'decode');
		$class=$row['action']=='custom|_page_setup'||$row['curPgTbl']||$row['subPgTbl']||$row['subPgCatsTbl']?'bodySmallBlue italic':($row["pageOrder"]=='STAND ALONE'?'bodySmallItalic bodySmallDarkBrown2':(count($p)==1?'bodySmallBold':(count($p)>2?'bodySmallDarkBrown':'')));
		if($row['homePg']){$class='bodySmallDarkRedBold';}
		$pTitle=$row['title']=='Style Guide'&&$row["pageOrder"]=='STAND ALONE'?'<span class="bodySmallDarkBrown" style="font-weight:bold;font-style:normal;">** Style Guide **</span>':
		($row["homePg"]?'** HOMEPAGE **':'&nbsp;'.($row["pageOrder"]?($row["pageOrder"]!='STAND ALONE'?'<span style="color:#000;">'.$pOrderDisp.'</span>':ucwords(strtolower($row["pageOrder"]))):'n/a').'&nbsp;&#x203a;&nbsp;'.$row["title"].'&nbsp;');
		//add a new line to indicate non-nav and/or alternate nav title if available
		#if(($row['navHide'] && $row["pageOrder"]!='STAND ALONE') || (!$row['navHide'] && $row['navTitle'] && $row['navTitle']!=$row['title'])){
			#$pTitle.='<br />';
			if($row['navTitle'] && $row['navTitle']!=$row['title']){$pTitle.='<div class="bodySmallLiteGray" style="white-space:nowrap;">&nbsp;&bull;</span> <span style="color:#002562;font-weight:normal;font-style:italic;">nav title: '.$row['navTitle'].' &nbsp; </div>';}
			if($row['navHide'] && $row["pageOrder"]!='STAND ALONE'){$pTitle.='<div class="bodySmallLiteGray" style="white-space:nowrap;">&nbsp;&bull;</span> <span style="color:#990000;font-weight:normal;font-style:italic;">non-nav &nbsp; </div>';}
			if($row['threadHide']){$pTitle.='<div class="bodySmallLiteGray" style="white-space:nowrap;">&nbsp;&bull;</span> <span style="font-weight:normal;font-style:italic;">hide thread &nbsp; </div>';}
		#}
		//if subpages are automatically being generated from a database table show that here
		if($row['threadTable'] || (($row['curPgTbl'] || $row['subPgTbl'] || $row['subPgCatsTbl']) && $row["pageOrder"]!='STAND ALONE')){
			$tblNm=$row['threadTable']?$row['threadTable']:($row['subPgCatsTbl']?$row['subPgCatsTbl']:($row['curPgTbl']?$row['curPgTbl']:$row['subPgTbl']));
			$tblTitle=$_SESSION['sitePanels'][$tblNm]['ctl']?$_SESSION['sitePanels'][$tblNm]['ctl']:($_SESSION['sitePanels'][$tblNm]['ptl']?$_SESSION['sitePanels'][$tblNm]['ptl']:$_SESSION['sitePanels'][$tblNm]['plr']);
			$pTitle.='<div style="white-space:nowrap;"><span class="bodySmallLiteGray">&nbsp;&bull;</span> <span style="color:#803000;white-space:nowrap;font-weight:normal;font-style:italic;">'.
			($row['threadTable']?'show '.$tblTitle:'auto '.($row['subPgCatsTbl']?'category pages':($row['subPgTbl']?'sub':'').'pages').' from '.$tblTitle).' &nbsp; </span></div>';
		}
			
		//button to show only the current branch if clicked
		if(intval($pOrderDisp)==$pOrderDisp && $row['pageOrder']!='STAND ALONE' && $row['homePg']!=1){
			if(($_SESSION['pBranch'.$curPanel]=='L1' || $_SESSION['pBranch'.$curPanel]=='L2') && $_SESSION['pBranch'.$curPanel]!=substr($row['pageOrder'],0,2)){
				$pTitle.='<div style="padding:5px 3px 0px 3px;border-top:1px dashed #ccc;margin-top:6px;"><a href="javascript:void(0);" onclick="filterSiteBranch(\''.substr($row['pageOrder'],0,2).'\');" 
				class="bodySmallHot" style="text-decoration:none;font-weight:normal;white-space:nowrap;display:inline-block;">&#9656; open branch</a></div>';#border:1px solid #ccc;border-radius:3px;padding:2px 5px;background:url(/_images/shared/_bkgds/white-40.png);
			}elseif($_SESSION['pBranch'.$curPanel]==substr($row['pageOrder'],0,2)){
				$defBranch=$_SESSION['sitePanels'][$curPanel]['defBranchSelect'];
				if($defBranch!='L1'&&$defBranch!='L2'){$defBranch='all';}
				$pTitle.='<div style="padding:2px 3px 0px 3px;border-top:1px dashed #ccc;margin-top:6px;"><a href="javascript:void(0);" onclick="filterSiteBranch(\''.$defBranch.'\');" 
				class="bodySmallHot" style="text-decoration:none;font-weight:normal;white-space:nowrap;display:inline-block;"><span style="font-size:14px;position:relative;top:2px;">&#9666;</span> '.
				($defBranch=='L1'?'back to level 1':($defBranch=='L2'?'back to level 1&amp;2':'show all')).'</a></div>';
			}
		}
		//add any custom page title content
		if($customProcess){$pTitle.=customRecordsDisplay('pageTitle');}
		
		$returnData.=cellDisplay(array('data'=>$pTitle,'class'=>$class,'nobr'=>0,'align'=>'left','style'=>(count($p)==1 && $row["pageOrder"]!='STAND ALONE'?'font-weight:bold;':''),'max-width'=>400));
		
		$returnData.=actionDisplay(array('data'=>$row["action"],'showNone'=>1,'useGray'=>1,'width'=>150,'skipNoContentAlert'=>$_SESSION['sitePanels']['_page_setup']['skipNoContentAlert']));
		
		//include any custom processing if requested
		if($customProcess){$returnData.=customRecordsDisplay($getData);}
		
		if(accessData('structure','pswdPages')){
			$returnData.=cellDisplay(array('data'=>$row['pswdAccess'],'class'=>'bodySmallBlue','nobr'=>1,'showNone'=>0,'useGray'=>1,'decrypt'=>1));
		}
					
		//show no, partial, or yes for SEO completion
		if(!accessData('globalMetaData') && $pgRecTitle=='Page'){
			if(!$isPage/*||$row['homePg']*/||$row['subPgCatsTbl']||$row['curPgTbl']){
				$returnData.=cellDisplay(array('data'=>'<span class="bodySmallLiteGray">n/a</span>','class'=>'crosshatchBkgd'));
			}else{
				if(/*$row['keywords']&&*/$row['description']){$data='yes';$class='bodySmallGreen';}
				#elseif($row['keywords']||$row['description']){$data='partial';$class='bodySmallOrange';}
				elseif(/*!$row['keywords']&&*/!$row['description']){$data='no';$class='bodySmallRed';}
				$returnData.=cellDisplay(array('data'=>$data,'class'=>$class,'nobr'=>1));
			}
		}
		
		//show page link, unless this is a standin for automatic category pages
		if($row['subPgCatsTbl']||$row['curPgTbl']){
			if(accessData('structure','showDirectLink')){$returnData.=cellDisplay(array('data'=>'','showNone'=>1, 'useGray'=>1));}
			if(accessData('structure','showPreviewLink')){$returnData.=cellDisplay(array('data'=>'','showNone'=>1, 'useGray'=>1));}
		}else{
			//recordLinkDisplay($showDirectLink=0,$showPreviewLink=0,$title="",$hash=0,$catURL="",$retPageURL=0)
			$returnData.=recordLinkDisplay(accessData('structure','showDirectLink'),accessData('structure','showPreviewLink'),'',0,'',1);
		}
		
		if(accessData('structure','showOverlay')){
			$returnData.=$isPage&&!$row['homePg']?booleanToggleDisplay(array('DBcol'=>'overlay','bkgd'=>1,'reverse'=>1,'alt'=>'Show in Overlay')):cellDisplay(array('data'=>'<span class="bodySmallLiteGray">n/a</span>','class'=>'crosshatchBkgd','style'=>'background-color:#eee;'));
		}
		
		if(accessData('structure','showNavHide')){
			$navHideNA=$row["pageOrder"]=='STAND ALONE'&&(!$row['homePg']||accessData('structure','homeInNav'))?1:0;
			//if the navDepth is deeper than the nav depth displayed in the front-end navigation, set the nav hide to NA
			if($navHideNA==0 && accessData('structure','navDisplayDepth')){
				$depthCutoff=(accessData('structure','navDepth')-accessData('structure','navDisplayDepth'))*2;
				if(substr($row["pageOrder"],-$depthCutoff,$depthCutoff)!=str_pad('',$depthCutoff,'0')){$navHideNA=1;}
			}
			$returnData.=$navHideNA?cellDisplay(array('data'=>'<span class="bodySmallLiteGray">n/a</span>','class'=>'crosshatchBkgd')):booleanToggleDisplay(array('DBcol'=>'navHide','bkgd'=>1,'reverse'=>1,'alt'=>'Nav Hide'));
		}
		
		if(accessData('structure','loginPages')){
			if($row['loginLocked']){
				$returnData.=cellDisplay(array('data'=>'<span class="bodySmall'.($row['loginReq']?'Red':'Green').'">'.($row['loginReq']?'yes':'no').'</span>','class'=>'crosshatchBkgd',/*'style'=>'background-color:#eee;'*/'style'=>'background-color:#'.($row['loginReq']?'f0dede':'e7efe1').';'));
			}else{
				$acctReqTitle=$_SESSION['sitePanels']['_page_setup']['acctReqRecTitle']?str_replace('<br />',' ',$_SESSION['sitePanels']['_page_setup']['acctReqRecTitle']):'Acct Req';
				$returnData.=booleanToggleDisplay(array('DBcol'=>'loginReq','bkgd'=>1,'reverse'=>1,'alt'=>$acctReqTitle));
			}
		}
		
		if(accessData('structure','sslPages') && $_SESSION['masterPrefs']['sitewideSSL']!='yes'){
			if($row['sslLocked']){
				$returnData.=cellDisplay(array('data'=>'<span class="bodySmall'.($row['sslReq']?'Red':'Green').'">'.($row['sslReq']?'yes':'no').'</span>','class'=>'crosshatchBkgd',/*'style'=>'background-color:#eee;',*/'style'=>'background-color:#'.($row['sslReq']?'f0dede':'e7efe1').';'));
			}else{
				$returnData.=booleanToggleDisplay(array('DBcol'=>'sslReq','bkgd'=>1,'reverse'=>1,'alt'=>'SSL Req'));
			}
		}
		
		if($row['pubLocked']){
			$returnData.=cellDisplay(array('data'=>'<span class="bodySmall'.($row['approved']?'Green':'Red').'">'.($row['approved']?'yes':'no').'</span>','class'=>'crosshatchBkgd',/*'style'=>'background-color:#eee;',*/'style'=>'background-color:#'.($row['approved']?'e7efe1':'f0dede').';'));
		}else{
			$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		}
	break;
	
	case 'noDelete':
		return $row['rmLocked']||$row['homePg']?1:0;
	break;
	
	case 'noEdit':
		return $row['editLocked']?1:0;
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