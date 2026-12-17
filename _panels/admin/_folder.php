<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

$useS3=!empty($_SESSION['sitePanels'][$curPanel]['useS3'])?1:0; //9-25-25

function dirCheckFileUsed($curPanel='',$curFile='',$act='dsp'){
   $imgUsed=array();
   if($ckUse=$_SESSION['sitePanels'][$curPanel]['useCheck']??''){
      $curFileBits=removeExt($curFile,1,1);
      foreach($ckUse as $tbl => $cols){
         $qry=array();
         for($i=1;$i<count($cols);$i++){#error_log($curFileBits[0]);
            $qry[]="(`".$cols[$i]."` LIKE '%/".$curFileBits[0].".%' OR `".$cols[$i]."` LIKE '%/".$curFileBits[0]."\_\_\_%')"; //underscores in a LIKE query MUST BE ESCAPED, otherwise they wildcard match for one character
         }
         if(count($qry)>0){
            $rsCt=processDB('queryRowCt',"SELECT `id` FROM `".$tbl."` WHERE ".implode(" OR ",$qry)); #error_log("SELECT `id` FROM `".$tbl."` WHERE ".implode(" OR ",$qry));
            if($rsCt>0){
               $imgUsed[]=$cols[0].': '.$rsCt;
            }
         }
      }
   }
   if($act=='rmv' && empty($imgUsed)){ 
      $ckDir=explode('_folder__',$curPanel);
      $ckFile='/'.$ckDir[1].'/_source/'.$curFile; #error_log('remove '.$ckFile);
      removeFiles('fileSearch',$curFile,$ckDir[1],1); 
   }
   return $imgUsed;
}

if(!empty($_GET['ajx'])){
   if(!empty($_GET['act']) && $_GET['act']=='rmvall' && !empty($_GET['pnl']) && strpos($_GET['pnl'],'_folder__')===0){#error_log('remove all unused images in '.$_GET['pnl']);
      require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
      ini_set('max_execution_time',600);
	   adjustMemoryLimit(256);
      $folderName=explode("_folder__",$_GET['pnl']);
		//get the path to the requested folder
		$dirFiles=fileArray($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$folderName[1].'/_source',"PNG,JPG",1);
		foreach($dirFiles as $dirFile){ #error_log($dirFile);
         dirCheckFileUsed($_GET['pnl'],$dirFile,'rmv');
      }
   }
   exit;
}

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$sglFormat=$_SESSION['sitePanels'][$curPanel]['singleFormat'];
$showExt=$_SESSION['sitePanels'][$curPanel]['showExtension'];

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $customProcess, $sglFormat, $showExt, $useS3;
	switch($getData){
	
	case 'input':
		ob_start(); 
		
		//current folder file
		//print dbFileSetup(array('title'=>$recordID,'inputName'=>'folderFile','uploadFolder'=>$GLOBALS['tSetupData'][1],'allowUpload'=>1,'allowDownload'=>1,'previewOpen'=>1));
		print dbFileSetup(array('title'=>str_replace("_"," ",substr($recordID,0,strlen($recordID)-4)),'inputName'=>'folderFile','uploadFolder'=>$GLOBALS['tSetupData'][1],'allowUpload'=>1,'allowDownload'=>1,'previewOpen'=>1,
		'allowRename'=>$_SESSION['sitePanels'][$curPanel]['allowRename']?1:0));
		//include any custom folder processing if requested
		if(@$customProcess){customFolderEdit($getData);}
		
		$returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//add any extra validations here for custom input above (for input not run through the standard functions, or requiring extra validations)
		//$returnData.="\n".'frmvalidator.addValidation("folderFile__new","req","Please select a file to upload");';
		//include any custom folder processing if requested
		if(@$customProcess){customFolderEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//now do image uploads - NOTE, if there is any value to $folderFile__rename, then the uploaded image will be renamed to that name, otherwise it will default to keeping its original name
		$uploadList=array();
		$uploadList[]=array('inputName'=>'folderFile','uploadFolder'=>$GLOBALS['tSetupData'][1],'createImages'=>'thumb,screen','useSrcFormat'=>1,'allowedExt'=>'all','noEnlarge'=>1);
		//if zero is returned, there was some error and we quit the sequence here, showMsg will have been updated by the dbImageProcess function
		foreach($uploadList as $curUpload){if(!dbFileProcess($curUpload)){$processOK=0; break;}}
			
		/*END CUSTOM CODE*/
		//include any custom folder processing if requested (only if processOK==1)
		if(@$customProcess && $processOK!=0){$showMsg=customFolderEdit($getData);}
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break;
	
	
	case "postProcess":
		//include any custom folder processing if requested
		if(@$customProcess){customFolderEdit($getData);}
	break;
	
	case "onSubmitJS":
		if(@$customProcess){$returnData.=customFolderEdit($getData);}
	break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $row, $curPanel, $filterString, $customProcess, $sglFormat, $showExt, $useS3;
	
	switch($getData){
	
	case 'title':
		//show note that this is a folder view
		#$returnData='&nbsp;<span style="color:rgb(120,120,120);font-size:90%;">&#x203a; '.$GLOBALS['rType'].' Uploads</span>';
		$returnData='&nbsp;<span style="color:rgb(120,120,120);font-size:90%;">&#x203a; Upload Folder</span>';
		#'<div style="padding:8px 0;font-size:12px;color:#195572;font-weight:normal;">URL Prefix: '.siteHostURL().'/_uploads/'.$GLOBALS['tSetupData'][1].'/_source/'.'</div>';
		if(!empty($_SESSION['sitePanels'][$curPanel]['deleteAllOpt']) && !empty($_SESSION['sitePanels'][$curPanel]['useCheck'])){ ob_start(); ?>
         <div style="padding:8px 0;font-size:12px;color:#195572;font-weight:normal;">
            <a id="deleteUnused" href="javascript:void(0);" onclick="admDeleteUnusedFiles();" style="display:inline-block;padding:4px 9px 5px 9px;background:#990000;color:#fff;text-decoration:none;border-radius:3px;line-height:1em;">Delete All Unused Files</a>
            <div id="deletingNow" style="display:none;padding:4px 9px;background:#eee;color:#990000;text-decoration:none;border-radius:3px;line-height:1em;font-weight:bold;">
            <span style="position:relative;top:-2px;">Deleting ...</span> <img src="/_images/shared/_loading/circle-small.gif" /></div>
         </div>
         <script>
            function admDeleteUnusedFiles(){
               if(confirm("Are you sure you want to delete all unused files? \nThis action cannot be undone.")){
                  $("#deleteUnused").css('display','none');
                  $("#deletingNow").css('display','inline-block');
                  $.get("/_panels/admin/_folder.php?ajx=1&act=rmvall&pnl=<?php print $curPanel; ?>",{},function(){
                     top.refreshPanel();
                  });
               }
            }
         </script>
         <?php $returnData.=ob_get_clean();
      }
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customFolderDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customFolderDisplay($getData);}
	break;
	
	
	case 'delete':
		//code here to run if this file is being deleted
		global $removeList;
		//include any custom folder processing if requested
		if(@$customProcess){customFolderDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		#$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'Filename','type'=>'fileSearch','column'=>'fileSearchText');
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customFolderDisplay($getData));}
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
	break;
	
	
	case 'defSortBy':
		$returnData="";
	break;
	
	
	case 'defSortDir':
		$returnData="";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('Filename'=>0,'Filepath'=>0,'Preview'=>0,'Available&nbsp;Formats<br /><nobr><span class="tableHeadComment">(click to download)</span></nobr>'=>0/*,'Uploaded File URL'=>0*/);
		#if($_SESSION['sitePanels'][$curPanel]['showPath']){$headerList[]='Uploaded File URL';}
      if($_SESSION['sitePanels'][$curPanel]['useCheck']){$headerList['Current<br />Usage']=0;} //added for CavCom 4-15-24
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customFolderDisplay($getData));}
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		$curFile=$GLOBALS['curFile'];
      $curFileBits=removeExt($curFile,1,1);
		$filePath='/_uploads/'.$GLOBALS['tSetupData'][1].'/_source/'.$curFile;
      $fileData=$useS3||strpos($_SESSION['mediaDef']['imageFormats'],$curFileBits[1])===false?array():getimagesize($_SERVER['DOCUMENT_ROOT'].$filePath);
      
		$returnData.=cellDisplay(array('data'=>($showExt?$curFile:$curFileBits[0]).(empty($fileData)?'':'<div style="color:#555;font-weight:normal;padding-top:2px;">'.$fileData[0].' x '.$fileData[1].'</div>'),'class'=>'bodySmallBold'));
      $returnData.=cellDisplay(array('data'=>siteHostURL().$filePath,'isLink'=>1,'showNone'=>1,'userGray'=>1,'collapsableMenu'=>1));

		//folder image preview
		#imageOutput(array('src'=>'', 'output'=>'', 'maxW'=>(0 for default), 'maxH'=>(0 for default), 'format'=>(0 for default), 'quality'=>(0 for default), 'closeBtn'=>(1 or 0), 'outputFolder'=>(0 for default), 'db'=>(0 for default)))
		$returnData.='<td align="center">';
		$returnData.='<a href="'.imageOutput(array('src'=>$filePath,'output'=>'screenPop','closeBtn'=>1,'noEnlarge'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$filePath,'output'=>'thumbImg','noEnlarge'=>1)).'</a>';
		$returnData.='</td>';
		$returnData.=formatsDisplay($filePath);
		/*if($_SESSION['sitePanels'][$curPanel]['showPath']){
			$returnData.='<td align="center">';
			$link='https://'.$_SERVER['HTTP_HOST'].($_SESSION['sitePanels'][$curPanel]['shortLink']?'/'.$_SESSION['sitePanels'][$curPanel]['shortLink'].'/'.removeExt(basename($curFile),1,0):$filePath);
			$returnData.='<a href="'.$link.'" class="bodySmallHot" target="_blank">'.$link.'</a>';
			$returnData.='</td>';
		}*/
		//include any custom folder processing if requested
		if(@$customProcess){$returnData.=customFolderDisplay($getData);}
      //4-9-24 CavCom - check indicated table cels for use of this image -> array('actionContent'=>array('_page_setup'=>'Page Editor','news'=>'News')
      //4-9-24 CavCom - check indicated table cels for use of this image -> 'useCheck'=>array('_page_setup'=>array('Page Editor','actionContent'),'news'=>array('News','actionContent')
      if($_SESSION['sitePanels'][$curPanel]['useCheck']){ //added for CavCom 4-15-24
         $returnData.=cellDisplay(array('data'=>implode('<br />',dirCheckFileUsed($curPanel,$curFile)),'showNone'=>1,'useGray'=>1,'collapsableMenu'=>0));
      }
	break;
	
	case 'noDelete':
		return @$customProcess?customFolderDisplay($getData):0;
	break;
	
	case 'noEdit':
		//return @$customProcess?customFolderDisplay($getData):0;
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



