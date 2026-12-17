<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

//include the page order functions
require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/admin/_page_order.php');
$pgRecTitle=$_SESSION['sitePanels'][$curPanel]['pgRecAltTitle']?$_SESSION['sitePanels'][$curPanel]['pgRecAltTitle']:'Page';
$pgAltGroupTitle=$_SESSION['sitePanels'][$curPanel]['pgAltGroupTitle'];
$pgNavTitle=$_SESSION['sitePanels'][$curPanel]['navTitle'];
$pgSubtitle=$_SESSION['sitePanels'][$curPanel]['pgSubtitle'];

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $customProcess, $pgRecTitle, $pgAltGroupTitle, $pgSubtitle, $pgNavTitle, $showPgLink, $htmlOnly;
	
	switch($getData){
	
	case 'input':
		ob_start(); ?>
		<!--BEGIN CUSTOM CONTENT-->
		<input type="hidden" name="db__homePg" id="db__homePg" value="<?php print $row['homePg']; ?>" />
		<input type="hidden" name="type__homePg" id="type__homePg" value="TINYINT(1)" />
		<input type="hidden" name="db__topNav" id="db__topNav" value="<?php print $row['topNav']; ?>" />
		<input type="hidden" name="type__topNav" id="type__topNav" value="TINYINT(1)" />
		<?php
		#ob_start();
		
		global $sublistHTML, $subPgCt; $pgOrderSelectHTML=pageOrderSelect(); //setup page order data here for possible use by custom setup script as well as below
		
		if($row['homePg']==1){ ?>
			<tr><td colspan="2" style="font-weight:bold;color:#990000;font-size:15px;background:#efd7d7;" align="center">** FIRST PAGE CONTENT **</td></tr>
		<?php }
		
		print dbFieldSetup(array('title'=>$pgRecTitle.' Title','DBcol'=>'title','width'=>300,'validate'=>($row['homePg']?0:1),'disabled'=>0));
		
		if($pgSubtitle){
			print dbFieldSetup(array('title'=>($pgSubtitle!=1?$pgSubtitle:$pgRecTitle.' Subtitle'),'DBcol'=>'subtitle','width'=>300,'validate'=>0,'disabled'=>0));
		}
		
		if($pgNavTitle){
			print dbFieldSetup(array('title'=>'Nav Title','note'=>'optional','DBcol'=>'navTitle','width'=>300,'validate'=>0));
		}
		
		print dbActionSelectSetup(array('title'=>$pgRecTitle.' '.(!$htmlOnly?'Action':'Content'),'DBcol'=>'action','defAction'=>'html','showLinkRef'=>1,'htmlOnly'=>$htmlOnly?1:0,'hideTemplates'=>1,'noAlias'=>1/*,'noHTML'=>$actionNoHTML?1:0*/));
		
		#print dbActionSelectSetup(array('title'=>$htmlOnly?'Content':'Action','DBcol'=>'action','defAction'=>'html','showLinkRef'=>1,'useContentfiles'=>1,'hideTemplates'=>0,/*'curTemplate'=>($recordID?$row['actionTemplate']:''),*/
		#'templateGroup'=>'page','htmlOnly'=>($_SESSION['sitePanels'][$curPanel]['htmlOnly']?1:0),'showInstructions'=>1,'TRcolor'=>'#f6f8fa','tdStyle'=>'padding-top:9px;padding-bottom:6px;',
		#'showOverlay'=>0,'pswdAccess'=>0));
		
		print dbSelectSetup(array('title'=>'Page Target','DBcol'=>'target','selectList'=>array("_self"=>"Same Window","_blank"=>"New Window"),'tdStyle'=>'padding-top:8px;'));
		
		if(@$customProcess){print customRecordEdit($getData);}
		
		#$HTMLinput=ob_get_clean();
		#print dbInputGroupSetup(array('title'=>$pgAltGroupTitle?$pgAltGroupTitle:strtoupper($pgRecTitle).' CONTENT','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
		#ob_start();
		if($row['homePg']!=1){
			?><tr><td colspan="2" style="padding-top:8px;padding-bottom:9px;border-top:1px solid rgb(200,200,200);"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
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
		if($recordID && $row['pageOrder']){$_SESSION['oldValues']['pageOrder']=$row['pageOrder'];} //record the current page order in the old values array
		
		print dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		
		#$HTMLinput=ob_get_clean();
		#print dbInputGroupSetup(array('title'=>strtoupper($pgRecTitle).' ORDER','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
	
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
		$ckBoxes=array();
		$ckBoxes[]='approved';
		dbCheckboxProcess($ckBoxes);
		
		//save direct lookup URL
		generateLookupURL();
		
		//process action select
		dbActionSelectProcess(array('DBcol'=>'action'));
		
		//process pageOrder if applicable (this function lives in the _page_order.php script)
		#if(!@$GLOBALS['posLocked']){pageOrderProcess();}
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_share','createImages'=>'thumb,screen','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>'');
		#//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		#$processOK=dbFileProcessSetup($uploadList);
		
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//process pageOrder if applicable (this function lives in the _page_order.php script)
		pageOrderProcess(0,1);
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		global $onSubmitJS; if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	case 'HTMLeditorH': if(@$customProcess){return customRecordEdit($getData);} break;
	case 'HTMLeditorW': if(@$customProcess){return customRecordEdit($getData);} break;
	case 'HTMLeditorBtns1':if(@$customProcess){return customRecordEdit($getData);} break;
	case 'HTMLeditorBtns2':if(@$customProcess){return customRecordEdit($getData);} break;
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
	global $row, $curPanel, $filterString, $showRows, $headerList, $customProcess, $isPage, $pgRecTitle, $showPgLink, $htmlOnly;
	
	#error_log('custom process='.$customProcess);
	
	switch($getData){
	
	case 'title':
		$returnData.=pageOrderPanelScript(); //this function lives in the _page_order.php script
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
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
		if(@$customProcess){customRecordsDisplay($getData);}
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
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		$returnData[]=array('title'=>'Page Target','type'=>'dbSelect','column'=>'target');
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#$showRows=1000;
		//filter the visible site branch if requested
		if(!$filterString/* || trim($filterString)=="WHERE `tmpPg`='0'"*/){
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
		$returnData="`pageOrder`='STAND ALONE', `pageOrder`+0 ASC, `title` ASC";
	break;
	
	
	case 'defSortDir':
		$returnData="ASC";
	break;


	case 'header':
		$headerList=array();
		$headerList['Reorder']=0;
		$headerList=array_merge($headerList,array($pgRecTitle.' Structure'=>'pageOrder',$pgRecTitle.' Action'=>0));
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		$headerList['Direct<br />URL']=0;
		#$headerList['Overlay<br />Page']='overlay';
		#$headerList['Nav<br />Hide']='navHide';
		$headerList['Published']='approved';
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		//set convenience variable to indicate whether or not this is a content page - or a link to some other resource
		$isPage=strpos($row['action'],'html')!==0?0:1;
	
		//record reordering
		if(!$row['homePg']){
			$id=createID(10); $poID=$row["id"].'_'.$id;
			$tmp=createCollapsingDiv('<div id="poDiv_'.$row["id"].'" style="white-space:nowrap;position:relative;">Loading Options ...</div>',$id,0,2);
			$tmp1=explode('<a',$tmp,2); $tmp2=explode('</a>',$tmp,2);
			$returnData.='<td align="center">'.$tmp1[0].'<a href="javascript:loadPageOrderOpts('.$row["id"].',\''.$poID.'\');" style="text-decoration:none;"><img 
			src="/_images/shared/icon_reorder_norm.png" id="divTogSign_'.$poID.'" onmouseover="imageSwap(\'enter\',\'divTogSign_'.$poID.'\');" onmouseout="imageSwap(\'leave\',\'divTogSign_'.$poID.'\');" /></a>'.$tmp2[1].'</td>';
		}else{
			$returnData.='<td align="center" class="crosshatchBkgd"><img  src="/_images/shared/icon_reorder_dead.png" /></td>';
		}
		//prep combined title and location information
		$p=processOrderPos($row['pageOrder'],'decode',1);
		$pOrderDisp=processOrderPos($row['pageOrder'],'decode');
		$class=$row["pageOrder"]=='STAND ALONE'?'bodySmallItalic bodySmallDarkBrown2':(count($p)==1?'bodySmallBold':(count($p)>2?'bodySmallDarkBrown':''));
		if($row['homePg']){$class='bodySmallDarkRedBold';}
		$pTitle=($row["pageOrder"]?($row["pageOrder"]!='STAND ALONE'?'<span style="color:#000;">'.$pOrderDisp.'</span>':ucwords(strtolower($row["pageOrder"]))):'n/a').'&nbsp;&#x203a;&nbsp;'.$row["title"].'&nbsp;';
		if($row['subtitle'] && $row['subtitle']!=$row['title']){$pTitle.='<div class="bodySmallLiteGray" style="white-space:nowrap;">&nbsp;&bull;</span> <span style="color:#002562;font-weight:normal;font-style:italic;">'.$row['subtitle'].'</div>';}	
		if($row['navTitle'] && $row['navTitle']!=$row['title']){$pTitle.='<div class="bodySmallLiteGray" style="white-space:nowrap;">&nbsp;&bull;</span> <span style="color:#002562;font-weight:normal;font-style:italic;">'.$row['navTitle'].'</div>';}
			
			
		//button to show only the current branch if clicked
		if(intval($pOrderDisp)==$pOrderDisp && $row['pageOrder']!='STAND ALONE'){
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
		#if(@$customProcess){$pTitle.=customRecordsDisplay('pageTitle');}
		
		$returnData.=cellDisplay(array('data'=>$pTitle,'class'=>$class,'nobr'=>0,'align'=>'left','style'=>(count($p)==1 && $row["pageOrder"]!='STAND ALONE'?'font-weight:bold;':'')/*,'max-width'=>300*/));
		
		$returnData.=actionDisplay(array('data'=>$row["action"],'showNone'=>1,'useGray'=>1,'width'=>150));
		
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		
		#if(accessData('structure','showOverlay')){
		#	$returnData.=$isPage&&!$row['homePg']?booleanToggleDisplay(array('DBcol'=>'overlay','bkgd'=>1,'reverse'=>1,'alt'=>'Show in Overlay')):cellDisplay(array('data'=>'<span class="bodySmallLiteGray">n/a</span>','class'=>'crosshatchBkgd','style'=>'background-color:#eee;'));
		#}
		if($showPgLink){$returnData.=recordLinkDisplay(1,0);}
		
		$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
		
	break;
	
	case 'noDelete':
		return 0; #$row['rmLocked']?1:0;
	break;
	
	case 'noEdit':
		return 0; #$row['editLocked']?1:0;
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