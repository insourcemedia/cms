<?php
function cleanHTMLtext($curTxt){
	if($curTxt){
		$txtArray=explode("mce_",$curTxt);
		//simply place the first txtArray value back into the curTxt variable, since the first entry should be BEFORE any mce_ attributes
		$curTxt=$txtArray[0];
		for($i=1;$i<count($txtArray);$i++){
			$tempTxt=$txtArray[$i];
			//now remove any text that occurs up to the second quote value (limit the explode to 3 array entries) - this is the extra mce_ attribute value that we want to get rid of
			$tempTxt=explode('"',$tempTxt,3);
			$curTxt.=$tempTxt[2];
		}
		$killStrings=array('<p></p>','<p>&nbsp;</p>',"\r\n");
		//first make sure the content is enclosed in paragraphs
		if($curTxt && substr($curTxt,0,3)!='<p>'){$curTxt='<p>'.$curTxt.'</p>';}
		//next make sure there is no &nbsp; after the opening <p> tag
		if($curTxt && substr($curTxt,0,9)=='<p>&nbsp;'){$curTxt='<p>'.substr($curTxt,9);}
		//next, kill all instances of the kill strings
		foreach($killStrings as $curString){$curTxt=str_replace($curString,'',$curTxt);}
		//now remove any illegal tags and encode the string 
		$curTxt=checkSlashes(strip_tags($curTxt,safeTags()),0,1,0,1);
		//now return the cleaned text
		return $curTxt;
	}
}
function displaySetup(){
	global $body, $panelData, $curPanel;
	//grab any sent variables
	$svTxt=intval($_REQUEST["svTxt"]??0);
	#$cabinReset=checkSlashes($_REQUEST["cabinReset"],0,0);
	$editorWidth=660; #accessData('HTMLeditorW')+10+15; // - add 5px per side input body padding, and 15px for scrollbars
	$editorHeight=460; #accessData('HTMLeditorH');
	//reset alert variable
	$alert=""; $recAlts=""; $name=$curPanel;
	//make sure a preferences row exists for this information, and create it if it does not
	$prevRes=processDB('query',"SELECT * FROM `_site_setup` WHERE `name`='".$name."' LIMIT 1");
	if(processDB('rowCt',$prevRes)==0){$addRes=processDB('query',"INSERT INTO `_site_setup` (`id`,`name`,`prefs`,`tStamp`) VALUES('0','".$name."','".serialize(array())."','".time()."')");}
	//proceed here only if a curCabinID variable was recieved
	if($svTxt){
		//update the preference record	
		$res2=processDB('query',"UPDATE `_site_setup` SET `prefs`='".escapeString(cleanHTMLtext($_REQUEST["content"]))."' WHERE `name`='".$name."' LIMIT 1");
		if(!$res2){
			$alert='Sorry, unable to save your updates - please try again';
		}else{
			$alert='Your updates have been saved'; $emSuccess=1;
			//update the admin log
			updateAdminLog('_site_setup',0,'Site Preferences','Updated Prefs',$recAlts); 
			#updateAdminLog($name,0,$panelData['sgl'],'Updated '.ucfirst($name)); //update the admin log
		}
	}
	//now extract the current text from the database
	$pRes=processDB('query',"SELECT `prefs` FROM `_site_setup` WHERE `name`='".$name."' LIMIT 1");
	$row=processDB('assoc',$pRes);
	$content=$row['prefs'];
	//now create the page editor HTML
	ob_start(); ?>
	<td width="100%" align="center"><h1><?php print !empty($_SESSION['sitePanels'][$curPanel]['ptl'])?$_SESSION['sitePanels'][$curPanel]['ptl']:$_SESSION['sitePanels'][$curPanel]['sgl']; ?></h1>
    <?php $body.=ob_get_contents();ob_end_clean(); ob_start();
	#if($alert){print '<div align="center" style="color:#FF0000;font-weight:bold;margin-bottom:10px;font-size:13px;">'.$alert.'</div>';}
    #if($alert){print '<div align="center" class="'.($emSuccess?'panelSuccessMsg':'panelFailMsg').'">'.$alert.'</div>';} ?>
    <table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top:10px;">
        <tr>
        <td align="center" valign="top">
        <table cellpadding="0" cellspacing="0" align="center">
        	<?php if($alert){ ?><tr>
        	<!--<td></td>-->
            <td align="left" style="padding-bottom:10px;"><?php print '<div align="center" class="'.($emSuccess?'panelSuccessMsg':'panelFailMsg').'">'.$alert.'</div>'; ?></td>
        	</tr><?php } ?><tr>
            <!--<td valign="top" align="right" class="bodyBoldRed" style="padding-right:10px;">Current<br />Updates:</td>-->
            <td align="left"><textarea name="content" id="content"><?php print $content;?></textarea>
            <div style="padding:5px 0px 20px 0px;color:rgb(100,100,100);font-size:10;font-family:Verdana, Arial, Helvetica, sans-serif;" align="center">(RETURN = new paragraph, SHIFT + RETURN = new line)</div>
           <div align="center">
                <div align="center" class="cssBtn" style="position:relative;width:100px;"><nobr><a 
                href="javascript:document.tableForm.svTxt.value=1;document.tableForm.submit();" class="cssBtnHot"><img 
                src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Save&nbsp;Changes&nbsp;</a></nobr></div>
            </div> 
            </td></tr>
        </table>
    	</td></tr>
    </table>
	<input type="hidden" name="svTxt" id="svTxt" value="0" />
   <!--The gzip compression required mod_gzip.c or mod_deflate.c module installed on the server-->
	<?php if(!@accessData('php_gzip_unavailable')){ ?>
        <!--use the timy mce compressor for faster initial download-->
        <script type="text/javascript" src="/_js/tinymce/jscripts/tiny_mce/tiny_mce_gzip.js"></script>
        <script type="text/javascript">
        <!--
        tinyMCE_GZ.init({
            plugins : "<?php print accessData('HTMLeditorPlugins'); if($contentFolder!=''){print ',fullpage';} ?>",
            themes : "advanced",
            languages : "en",
            disk_cache : true,
            debug : false
        });
        -->
        </script>
    <?php }else{ ?>
        <script type="text/javascript" src="/_js/tinymce/jscripts/tiny_mce/tiny_mce.js"></script>
    <?php } ?>
    <!--<script type="text/javascript" src="/_js/tinymce/jscripts/tiny_mce/tiny_mce.js"></script>-->
    <script language="JavaScript" type="text/javascript">
        <!--//initialize any HTML editors down here at the page bottom to give the page time to load before attempting to initialize the textareas
        tinyMCE.init({
            mode : "exact",
            elements: "content",
            theme : "advanced",
            skin : "o2k7",
            skin_variant : "black",
            // ALL PLUGIN AND THEME OPTIONS
            //plugins : "safari,pagebreak,style,layer,table,save,advhr,advimage,advlink,emotions,iespell,insertdatetime,preview,media,searchreplace,print,contextmenu,paste,directionality,fullscreen,noneditable,visualchars,nonbreaking,xhtmlxtras,template,inlinepopups",
            //theme_advanced_buttons1 : "save,|,bold,italic,underline,strikethrough,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect,fontselect,fontsizeselect",
            //theme_advanced_buttons2 : "cut,copy,paste,pastetext,pasteword,|,search,replace,|,bullist,numlist,|,outdent,indent,blockquote,|,undo,redo,|,link,unlink,anchor,image,cleanup,help,code,|,insertdate,inserttime,preview,|,forecolor,backcolor",
            //theme_advanced_buttons3 : "tablecontrols,|,hr,removeformat,visualaid,|,sub,sup,|,charmap,emotions,iespell,media,advhr,|,print,|,ltr,rtl,|,fullscreen",
            //theme_advanced_buttons4 : "insertlayer,moveforward,movebackward,absolute,|,styleprops,|,cite,abbr,acronym,del,ins,attribs,|,visualchars,nonbreaking,template,pagebreak",
            //USED PLUGIN AND THEME OPTIONS
            plugins : "<?php print str_replace(',codemirror','',accessData('HTMLeditorPlugins')); if($contentFolder!=''){print ',fullpage';} ?>",
            theme_advanced_buttons1 : "bold,italic,underline,strikethrough,|,bullist,numlist,|,justifyleft,justifycenter,justifyright,justifyfull,|,hr",//,|,image,mgmedia", //"bold,italic,underline,|,forecolor,backcolor,|,formatselect,|,hr,|,image,mgmedia,code",
			theme_advanced_buttons2 : "formatselect,|,forecolor,|,pasteword,pastetext,|,undo,redo,|,code,spellchecker",
			theme_advanced_buttons3 : "",
			//theme_advanced_buttons1 : "<?php #if(!$row['noControls']){print accessData('HTMLeditorBtns1');}else{print 'code';} $editorHeight+=15; ?>", //at least show code editor if no controls are to be displayed
            //theme_advanced_buttons2 : "<?php #if(!$row['noControls']){print accessData('HTMLeditorBtns2').',code'; $editorHeight+=15;} ?>", //add code here since we no-longer include it in the standard button set - replaced by codemirror which isn't available here
            //theme_advanced_buttons3 : "<?php #if(!$row['noControls']){print accessData('HTMLeditorBtns3'); $editorHeight+=15;} ?>",
           	theme_advanced_toolbar_location : "bottom",
            theme_advanced_toolbar_align : "center",
            external_image_list_url : "/_js/tinymce/jscripts/tiny_mce/plugins/advimage/uploaded_imglist.php",
            media_external_list_url : "/_js/tinymce/jscripts/tiny_mce/plugins/media/uploaded_medialist.php",
            //extended_valid_elements : "object[width|height|classid|codebase],param[name|value],embed[src|type|width|height|flashvars|wmode]",
            //extended_valid_elements : "a[name|href|target|title|onclick],iframe[src|width|height|name|align]",
            extended_valid_elements : "iframe[src|width|height|name|align|style|allowtransparency|frameborder|scrolling],sup[style|class]",
            //external_image_list_url : "/_js/tinymce/jscripts/tiny_mce/plugins/advimage/imglist.php",
            //theme_advanced_statusbar_location : "bottom",
            //theme_advanced_resizing : true,
            // Drop lists for link/image/media/template dialogs
            //template_external_list_url : "lists/template_list.js",
            //external_link_list_url : "lists/link_list.js",
            //external_image_list_url : "lists/image_list.js",
            //media_external_list_url : "lists/media_list.js",
            
            paste_auto_cleanup_on_paste : true,
            paste_remove_styles: true,
            paste_remove_styles_if_webkit: true,
            paste_strip_class_attributes: true,
            paste_text_sticky : true,
            /*setup : function(ed) {
                ed.onInit.add(function(ed) {
                  ed.pasteAsPlainText = true;
                });
              },
            */
            
            visual : false,
            convert_urls : false,
            //inline_styles : false,
            relative_urls : false,
            remove_linebreaks : false,
            force_p_newlines : <?php print accessData('HTMLeditorNewLine',$curPanel,'<p>'); #use of <p> or <br> determined in setup file ?>,
            force_br_newlines : <?php print accessData('HTMLeditorNewLine',$curPanel,'<br>'); #use of <p> or <br> determined in setup file ?>,
            forced_root_block : <?php $rBlk=accessData('HTMLeditorRootBlock',$curPanel); print $rBlk?"'".$rBlk."'":'false'; #all root elements without block tags will be placed inside declaired block element, or false if no element specified ?>,
            width : "<?php print $editorWidth; ?>",
            height : "<?php print $editorHeight; ?>",
            content_css : "<?php print accessData('HTMLeditorCSS'); ?>",
            body_class : "editor_body"//,
            //init_instance_callback : "resizeNow"
        });
        -->
    </script>
    </td>
	<?php $body.=ob_get_contents();ob_end_clean(); 
}
?>