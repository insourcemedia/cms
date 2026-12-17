<?php 
function recordEdit($getData,$addWidth=0){
   global $row, $curPanel, $contentFolder, $HTMLeditorH;
   switch($getData){
      case 'HTMLeditorPlugins': 
         return str_replace(',codemirror','',accessData('HTMLeditorPlugins')).($contentFolder?',fullpage':''); 
      break;
      case 'HTMLeditorBtns1':return $row['noControls']?'code':accessData('HTMLeditorBtns1'); break;
      case 'HTMLeditorBtns2':return $row['noControls']?'':accessData('HTMLeditorBtns2').',code'; break;
      case 'HTMLeditorBtns3':return $row['noControls']?'':accessData('HTMLeditorBtns3'); break;
      case 'HTMLeditorCSS': return accessData('HTMLeditorCSS','_content_blocks'); break;
      case 'HTMLeditorW': return ($row['width']?intval($row['width']):740)+($addWidth?25:0); break; //+25 px for padding, scroll and line numbering - mirrors extra width added in tinyMCE_setup.php
      case 'HTMLeditorH': return $row['height']?intval($row['height'])+($row['noControls']?15:45):445; break;
      default: return false; break;
   }
}

function displaySetup(){
	global $body, $row, $panelData, $curPanel, $customProcess, $contentFolder;
	
	//RESET VARIABLES
	//alert and row variables
	$alert=""; $row=array(); 
	//if this panel is indicated as being an FTP folder, setup the contentFolder path
	$contentFolder=@$_SESSION['sitePanels'][$curPanel]['isFolder']?'/'.($_SESSION['sitePanels'][$curPanel]['folderPath']?$_SESSION['sitePanels'][$curPanel]['folderPath']:$curPanel):0;
	//indicate whether we are working from a folder or an alternate table, or the default _text_blocks table
	$editSource=$contentFolder?$curPanel:(@$_SESSION['sitePanels'][$curPanel]['altTable']?$_SESSION['sitePanels'][$curPanel]['altTable']:'_text_blocks');
	//set the content list file path
	$contentList='_content_list'.(strpos($editSource,'_')!==0?'_':'').$editSource.'.php';
	//setup editor defaults - possible editorType values are html,source,text 
	$editorType='html';
	$editorMode='htmlmixed';
	$editGroup=@$_SESSION['sitePanels'][$curPanel]['editGroup']?$_SESSION['sitePanels'][$curPanel]['editGroup']:'';
	
	#UPDATE FILES OR DATABASE WITH RECEIVED VALUES IF AVAILABLE
	if(@$curFile=strip_tags($_REQUEST["curFile"])){
	
		//process other received values
		$revertOriginal=intval(strip_tags($_REQUEST["revertOriginal"]));
		$revertPrevious=intval(strip_tags($_REQUEST["revertPrevious"]));
		$saveAsOriginal=intval(strip_tags($_REQUEST["saveAsOriginal"]));
		$updateFile=intval(strip_tags($_REQUEST["updateFile"]));
		//NOTE that we DO NOT strip_tags on actual site files, since there may be all kinds of tags in the file that we are not accounting for
		#checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
		#$curTxt=checkSlashes($_REQUEST["curTxt"],0,0,0,1,(@strpos($curFile,'.')===false?1:0),1);
		$curTxt=checkSlashes($_REQUEST["curTxt"],0,0,1,1,0,0);
		//if curTxt has value, remove any remaining mce_ attributes that dont belong (seem to appear in protected php code areas - some side effect of codeprotect tinymce plugin)
		if($curTxt && $editorType=='html'){
			$txtArray=explode("mce_",$curTxt);
			//simply place the first txtArray value back into the curTxt variable, since the first entry should be BEFORE any mce_ attributes
			$curTxt=$txtArray[0];
			for($i=1;$i<count($txtArray);$i++){
				$tempTxt=$txtArray[$i];
				//now remove any text that occurs up to the second quote value (limit the explode to 3 array entries) - this is the extra mce_ attribute value that we want to get rid of
				$tempTxt=explode('"',$tempTxt,3);
				$curTxt.=$tempTxt[2];
			}
		}
		
		//if we are not editing a content folder then update the specified database table
		if(!$contentFolder){
			### PROCESS DATABASE RECORD UPDATE ### 
			//for database record, curFile will always be a record ID
			$curFile=intval($curFile); 
			//if this row does not yet exist, create it here
			$res=processDB('query',"SELECT * FROM `".$editSource."` WHERE `id`='".$curFile."' LIMIT 1");
			if(processDB('rowCt',$res)==0){
				#$addRes=processDB('query',"INSERT INTO `".$editSource."` (`id`,`group`,`area`,`block`,`text`,`pgTitle`,`description`,`keywords`,`filename`,`tStamp`) VALUES('0','','','".escapeString($curFile)."','".escapeString($curTxt)."','".escapeString($curTitle)."','".escapeString($curDescription)."','".escapeString($curKeywords)."','','".time()."')");
				$addRes=processDB('query',"INSERT INTO `".$editSource."` (`id`,`group`,`area`,`block`,`text`,`filename`,`tStamp`) VALUES('0','','','".escapeString($curFile)."','".escapeString($curTxt)."','','".time()."')");
				$res=processDB('query',"SELECT * FROM `".$editSource."` WHERE `id`='".processDB('insertID')."' LIMIT 1");
				$newRecord=1;
			}
			//grab the new or existing record content here
			$row=processDB('assoc',$res);
			//run any custom processing if needed
			if($customProcess){customContentEditor('preProcess');}
			//now check for update or revert requests
			if($revertOriginal && $row['textOrig']){
				//revert to the last saved version - get the backup text
				$res2=processDB('query',"UPDATE `".$editSource."` SET `text`='".escapeString($row['textOrig'])."' WHERE `id`='".$curFile."' LIMIT 1");
				$alert='You have reverted to the original version.';
				updateAdminLog($curPanel,@intval($curFile),(@$curTitle?$curTitle:$curFile),'Revert Original',('<strong>New Content:</strong><br />'.$row['textOrig'].'<br /><strong>Old Content:</strong><br />'.$row['text'])); //update the admin log
			}elseif($revertPrevious && $row['textUndo']){
				//revert to the last saved version - get the backup text
				$res2=processDB('query',"UPDATE `".$editSource."` SET `text`='".escapeString($row['textUndo'])."' WHERE `id`='".$curFile."' LIMIT 1");
				$alert='You have reverted to the last saved version.';
				updateAdminLog($curPanel,@intval($curFile),(@$curTitle?$curTitle:$curFile),'Revert Previous',('<strong>New Content:</strong><br />'.$row['textUndo'].'<br /><strong>Old Content:</strong><br />'.$row['text'])); //update the admin log
			}elseif($updateFile || $saveAsOriginal){
				//first prep curTxt - make sure there is no &nbsp; after the opening <p> tag
				if($curTxt && substr($curTxt,0,9)=='<p>&nbsp;'){$curTxt='<p>'.substr($curTxt,9);}
				//setup the killtrings - possible strings in the incoming text to remove
				$killStrings=array('<p></p>','<p>&nbsp;</p>');
				//remove all instances of the kill strings
				foreach($killStrings as $curString){$curTxt=str_replace($curString,'',$curTxt);}
				//if saveAsOriginal, then first clear the textUndo and textOrig fields
				if($saveAsOriginal){
					$res0=processDB('query',"UPDATE `".$editSource."` SET `textOrig`='',`textUndo`='' WHERE `id`='".$curFile."' LIMIT 1"); $row['textOrig']=""; $row['textUndo']=""; $row['text']=$curTxt;
				}else{
					//update the record - first make sure there is a value in the textOrig field, and if not, copy the original text block content to that field
					if(@$row && !$row['textOrig']){$res1=processDB('query',"UPDATE `".$editSource."` SET `textOrig`='".escapeString($row['text'])."' WHERE `id`='".$curFile."' LIMIT 1");}
					//also, ALWAYS move the current text field content into the textUndo colun
					$res2=processDB('query',"UPDATE `".$editSource."` SET `textUndo`='".escapeString($row['text'])."' WHERE `id`='".$curFile."' LIMIT 1");
				}
				//now insert updated text into the database
				$qry="UPDATE `".$editSource."` SET `text`='".escapeString($curTxt);
				$result=processDB('query',$qry.="',`tStamp`='".time()."' WHERE `id`='".$curFile."' LIMIT 1");
				$alert='Your changes have been saved.';
				updateAdminLog($curPanel,@intval($curFile),(@$curTitle?$curTitle:$curFile),($newRecord?'New':'Updated').' Record',('<strong>New Content:</strong><br />'.$curTxt.(!$newRecord?'<br /><strong>Old Content:</strong><br />'.$row['text']:''))); //update the admin log
			}
			//now extract the current text from the database if available
			$result=processDB('query',"SELECT * FROM `".$editSource."` WHERE `id`='".$curFile."' LIMIT 1");
			$row=processDB('assoc',$result);
			//run any custom processing if needed
			if($customProcess){customContentEditor('postProcess');}
			//setup edit variables
			$curTxt=$row['text'];
			//update teditor setup values if available
			if($row['type']){
				$editorMode=$row['type']=='html'?'htmlmixed':$row['type'];
				$editorType=$row['editor']?$row['editor']:(strpos('html php',$row['type'])!==false?'html':'source');
			}
		}else{
			### PROCESS FOLDER FILE UPDATE ### 
			//make sure curFile has a leading slash
			if(strpos($curFile,'/')!==0){$curFile='/'.$curFile;}
			//setup current filepath
			$filePath=$_SERVER['DOCUMENT_ROOT'].$contentFolder.$curFile;
			//setup the backup path, and attempt to create the backup folder if it doesnt exist
			$backupPath=$_SERVER['DOCUMENT_ROOT'].'/_admin/pg_bu/backups';
			if(!is_dir($backupPath)){@mkdir($backupPath,accessData('uploadPerms'));}
			$backupFile=$backupPath.$curFile;
			//also create an originals folder
			$originalsPath=$_SERVER['DOCUMENT_ROOT'].'/_admin/pg_bu/originals';
			if(!is_dir($originalsPath)){@mkdir($originalsPath,accessData('uploadPerms'));}
			$originalFile=$originalsPath.$curFile;
			//now also setup any required subfolders for the current file path
			$curFolder=$curFile;$curFolderArray=array();
			while($curFolder!='.' && $curFolder!='/'){
				$curFolder=dirname($curFolder);
				if($curFolder!='.' && $curFolder!='/'){array_unshift($curFolderArray,basename($curFolder));}
			}
			//now make sure both the originals and backup folders have subfolders for this file if needed
			$backupPathTemp=$backupPath;$originalsPathTemp=$originalsPath;
			foreach($curFolderArray as $curFolder){
				#print $curFolder;
				$backupPathTemp.="/".$curFolder; if(!is_dir($backupPathTemp)){@mkdir($backupPathTemp,accessData('uploadPerms'));}
				$originalsPathTemp.="/".$curFolder; if(!is_dir($originalsPathTemp)){@mkdir($originalsPathTemp,accessData('uploadPerms'));}
			}
			//if there is not yet a backup file for the current document, then it has not yet been altered, so first move a copy of it into the originals folder
			if(!file_exists($backupFile)){file_put_contents($originalsPath.$curFile, file_get_contents($filePath));}
			//if we are asked to revert, do that here
			if($revertOriginal && file_exists($originalFile)){
				//revert to the last saved version - get the backup text
				$revertTxt=file_get_contents($originalFile);
				//put the backup text into the current live file
				file_put_contents($filePath, $revertTxt);
				$alert='You have reverted to the original version.';
				//remove page structure HTML so we only save page content HTML
				$curTxtArr=explode('<body>',$curTxt);
				$curTxtArr=explode('</body>',$curTxtArr[1]);
				$revertTxtArr=explode('<body>',$revertTxt);
				$revertTxtArr=explode('</body>',$revertTxtArr[1]);
				updateAdminLog($curPanel,@intval($curFile),(@$curTitle?$curTitle:$curFile),'Revert Original',('<strong>New Content:</strong><br />'.$revertTxtArr[0].'<br /><strong>Old Content:</strong><br />'.$curTxtArr[0])); //update the admin log
			//if we are asked to revert, do that here
			}elseif($revertPrevious && file_exists($backupFile)){
				//revert to the last saved version - get the backup text
				$revertTxt=file_get_contents($backupFile);
				//put the backup text into the current live file
				file_put_contents($filePath, $revertTxt);
				$alert='You have reverted to the last saved version.';
				//remove page structure HTML so we only save page content HTML
				$curTxtArr=explode('<body>',$curTxt);
				$curTxtArr=explode('</body>',$curTxtArr[1]);
				$revertTxtArr=explode('<body>',$revertTxt);
				$revertTxtArr=explode('</body>',$revertTxtArr[1]);
				updateAdminLog($curPanel,@intval($curFile),(@$curTitle?$curTitle:$curFile),'Revert Previous',('<strong>New Content:</strong><br />'.$revertTxtArr[0].'<br /><strong>Old Content:</strong><br />'.$curTxtArr[0])); //update the admin log
			}elseif($updateFile){
				//if we're updating the current file content, then overwrite the contents of the current file with that variable.
				if(!is_writable($filePath)){
					$alert="Can't write to ".$contentFolder.$curFile.'.  Please contact system administrator.';
				}else{
					$oldTxt=file_get_contents($filePath);
					if(!$oldTxt){
						$alert="Can't open ".$contentFolder.$curFile.'.  Please contact system administrator.';
					}else{
						//first write the old text to the backup file
						file_put_contents($backupFile, $oldTxt);
						//write the new text to the current live file
						file_put_contents($filePath, $curTxt);
						$alert='Your changes have been saved.';
						//remove page structure HTML so we only save page content HTML
						$curTxtArr=explode('<body>',$curTxt);
						$curTxtArr=explode('</body>',$curTxtArr[1]);
						$oldTxtArr=explode('<body>',$oldTxt);
						$oldTxtArr=explode('</body>',$oldTxtArr[1]);
						updateAdminLog($curPanel,@intval($curFile),(@$curTitle?$curTitle:$curFile),'Updated Record',('<strong>New Content:</strong><br />'.$curTxtArr[0].'<br /><strong>Old Content:</strong><br />'.$oldTxtArr[0])); //update the admin log
					}
				}
			}
			//now read the contents of the curFile into the curTxt variable
			if(!$curTxt=file_get_contents($filePath)){$alert="Can't read ".$contentFolder.$curFile.'.  Please contact system administrator.';}
		}
	}

	//ALWAYS set the editorType to text for mobile browsers - fancy javascript editors are not currently functional on mobile devices
	if(isMobileDevice()){$editorType='text';}
   //set editor width and height after above processing (will populate $row array for record edits)
	$editorWidth=recordEdit('HTMLeditorW',1); 
	$editorHeight=recordEdit('HTMLeditorH');
	
	### SETUP CONTENT EDITOR HTML ###
	ob_start(); ?>
	<td width="100%" align="center">
    
    <table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0">
        <tr>
        <td align="center" valign="top">
        <table cellpadding="0" cellspacing="0"  align="center">
            <tr>
                <td valign="top" align="center" style="padding-bottom:15px;">
                <h2><?php $pnlTitle=$panelData['ptl']?$panelData['ptl']:$panelData['sgl']; print $pnlTitle/*.(strpos($pnlTitle,'Editor')===false?' Editor':'')*/; ?> &#x203a;<?php #print $panelData['group'].'&nbsp;<span style="color:rgb(90,90,90);font-size:92%;">&#x203a; '.$panelData['sgl'].'</span>'; ?>
                <select name="pageList" id="pageList" style="font-weight:normal;" onchange="openEditPage(this);"><option value="">Select a <?php print strtolower($panelData['sgl']); ?> to edit</option>
                <?php
                //setup all editable pages here - make the current page selected
                require_once($contentList);
                #natsort($fileList);
                foreach($fileList as $dispName=>$ckFile){
                    print '<option value="'.$ckFile.'" ';
                    if($curFile && ($ckFile==$curFile || '/'.$ckFile==$curFile)){print 'selected';}
                    print '>'.$dispName.'</option>';
                }
                ?>
                </select></h2>
                <?php if($alert){print '<div class="panelSuccessMsg">'.$alert.'</div>';} ?>
           	 	</td>
            </tr><tr>
               <td valign="top" align="<?php print $editorType=='html'?'center':'left'; ?>">
				   <?php if(!$curFile){ ?>
                	<div class="borderAll borderRoundSM rowOdd emColor2" style="font-weight:bold;font-size:12px;margin:15px;padding:10px;">Please select a <?php print strtolower($panelData['sgl']); ?> to edit</div>
               <?php }else{ ?>
					<?php if($editorType=='html'){ ?>
                    	<div style="color:#fff;width:<?php print $editorWidth; ?>px;padding:2px 0px 1px 0px;background:#535353;text-align:center;font-size:10px;" class="borderRoundTopSM"
                        >Note: RETURN = new paragraph, SHIFT + RETURN = new line</div>
						<!--<div style="padding:10px 0 10px 0;color:rgb(100,100,100);font-size:10;font-family:Verdana, Arial, Helvetica, sans-serif;" align="center">(RETURN = new paragraph, SHIFT + RETURN = new line)</div>-->
					<?php } ?>
					<textarea name="curTxt" id="curTxt" style="width:<?php print $editorWidth; ?>px;height:<?php print $editorHeight; ?>px;"><?php 
					#convert html entities for editing in the source code editor - for some reason it is rendering html entities, ie - &nbsp; turns into just a space if htmlentities() is not used
					if($editorType=='source'){print htmlentities($curTxt,ENT_COMPAT,'UTF-8',true);}else{print $curTxt;}
					?></textarea>
               <?php if($editorType=='html'){
						#$args['skipTR']=1; $args['TRcolor']='#535353'; print dbLinkReference($args); ?>
						<div style="width:<?php print $editorWidth; ?>px;height:5px;background-color:#535353;" class="borderRoundBottomSM"></div><?php
					} ?>
					<input type="hidden" name="revertOriginal" id="revertOriginal" value="0" />
					<input type="hidden" name="revertPrevious" id="revertPrevious" value="0" />
					<input type="hidden" name="saveAsOriginal" id="saveAsOriginal" value="0" />
					<input type="hidden" name="updateFile" id="updateFile" value="0" />
					<input type="hidden" name="admRLO" id="admRLO" value="<?php print encryptData(accessData('encstr'),$_SESSION['userID'].'||'.$_SESSION['userPswd'].'||'.$_SESSION['curPanel']); //allow admin re-login if session times out while editing content ?>" />
               <?php } ?>
               <input type="hidden" name="curFile" id="curFile" value="<?php print $curFile; ?>" />
      
               <?php if($customProcess){customContentEditor('display');} //run any custom processing if needed ?>
    
			      </td>
           	</tr><tr>
               <td valign="top" align="center" style="padding:20px 0px 30px 0px;">
				   <?php if($curFile){ $buExists=0;
                    //if an original file for this current live file exists, display a revert to saved button here
                    if((strpos($curFile,'.')!==false && file_exists($originalFile)) || (@$row && $row['textOrig'])){ $buExists=1; ?>
                        <div align="center" class="cssBtn" style="display:inline;width:100px;"><nobr><a 
                        href="javascript:document.tableForm.revertOriginal.value=1;document.tableForm.submit();" 
                        class="cssBtnHot" style="padding:5px 0px 5px 0px;"><img src="/_images/shared/icon_goBack.gif" border="0" alt="" />&nbsp;Revert&nbsp;To&nbsp;Original&nbsp;</a></nobr></div>&nbsp;&nbsp;
                    <?php }
                    //if a backup file for this current live file exists, display a revert to saved button here
                    if((strpos($curFile,'.')!==false && file_exists($backupFile)) || (@$row && $row['textUndo'])){ $buExists=1; ?>
                       <div align="center" class="cssBtn" style="display:inline;width:100px;"><nobr><a 
                        href="javascript:document.tableForm.revertPrevious.value=1;document.tableForm.submit();" 
                        class="cssBtnHot" style="padding:5px 0px 5px 0px;"><img src="/_images/shared/icon_goBack.gif" border="0" alt="" />&nbsp;Revert&nbsp;To&nbsp;Previous&nbsp;</a></nobr></div>&nbsp;&nbsp;
                    <?php } 
					//offer to save the current version as the original version if backups currently exist
					#if($buExists){ ?>
                        <div align="center" class="cssBtn" style="display:inline;width:100px;"><nobr><a 
                        href="javascript:document.tableForm.saveAsOriginal.value=1;document.tableForm.submit();" 
                        class="cssBtnHot" style="padding:5px 0px 5px 0px;"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Save&nbsp;As&nbsp;Original&nbsp;</a></nobr></div>&nbsp;&nbsp;
               		<?php #} ?>
					<div align="center" class="cssBtn" style="display:inline;width:100px;"><nobr><a 
					href="javascript:document.tableForm.updateFile.value=1;document.tableForm.submit();" 
					class="cssBtnHot" style="padding:5px 0px 5px 0px;"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Save&nbsp;Changes&nbsp;</a></nobr></div>
				<?php } ?>
                </td>
            </tr>
		</table>
    	</td></tr>
   </table>
   <script language="JavaScript" type="text/javascript">
      function openEditPage(selectObj){
         document.tableForm.curFile.value=selectObj.options[selectObj.selectedIndex].value;
         document.tableForm.submit();
      }
	</script>
   <?php if($editorType=='source'){ #setup codemirror source code editor ?>
      <script type="text/javascript">
            //var myCodeMirror = CodeMirror.fromTextArea(curTxt);
         //first set up some variables
         var textarea = document.getElementById('curTxt');
         var uiOptions = { path : '/_js/codemirror-ui/js/', searchMode : 'popup' }
         var codeMirrorOptions = { mode:"<?php print $editorMode; ?>",lineNumbers:1,height:200,electricChars:false }
         //then create the editor
         var editor = new CodeMirrorUI(textarea,uiOptions,codeMirrorOptions);
         //adjust the width and height
         //$(".CodeMirror-scroll").css({'width':<?php print strpos('php htmlmixed',$editorMode)!==false?'($(window).width()-80)':$editorWidth; ?>,'height':<?php print $editorHeight; ?>});
         //$(".CodeMirror-scroll").css({'width':($(window).width()-80),'height':<?php #print $editorHeight; ?>});
         $(".CodeMirror-scroll").css({'width':<?php print $row['width']?$row['width']:'($(window).width()-80)'; ?>,'height':<?php print $row['height']?$row['height']:'($(window).height()-195)'; ?>});
      </script>
   <?php }elseif($editorType=='html'){ #setup tinyMCE if this is an HTML editor 
      $GLOBALS['htmlEditors']='curTxt'; $noEditorInitCallback=1; 
      require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/tinyMCE_setup.php');
      print '<script>tinyMCEinit();</script>';
   } #end tinyMCE setup ?>
	</td>
	<?php $body.=ob_get_contents();ob_end_clean(); 
}
?>