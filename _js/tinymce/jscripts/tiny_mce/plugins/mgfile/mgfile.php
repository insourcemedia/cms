<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<title>{#mgfile.title}</title>
	<script type="text/javascript" src="../../tiny_mce_popup.js"></script>
	<script type="text/javascript" src="editor_plugin.js" ></script>
	<script type="text/javascript" src="/_js/jquery/jquery-1.3.2.min.js"></script>
    <script type="text/javascript">
	
		//alert($(this).parent().parent().parent().parent().parent().parent());
	
		var preSelectedTxt=tinyMCE.get(parent.openHTMLeditorRef).selection.getContent();
					
		function fileUploadCH(srcPath,srcName){ //add the newly uploaded file to the select list and select it
			$("#file_list").append('<option value="' + srcPath+ '">' + srcName + '</option>');
			$("#file_list").val(srcPath);
			fileSelectCH();
		}
	
		function fileSelectCH(){ //update the file title input when a new file is selected - IF there is not preselected text in the HTML editor
			if(preSelectedTxt==""){$("#file_title").val($("#file_list option:selected").text());}
		}
		
		//function called when a file has been selected for insertion - process the request and close the popup
		function fileInsertCH(){
			//make sure a file has been selected
			if($("#file_list").val()==""){alert("please select a file");return false;}else{lnkURL=$("#file_list").val();}
			//make sure a file title is available
			if($("#file_title").val()==""){alert("please enter a file link title");return false;}else{lnkTitle=$("#file_title").val();}
			//setup the file link HTML
			lnk='<a href="'+lnkURL+'">'+lnkTitle+'</a>';
			//insert the new file lnk into the HTML content
			tinyMCE.execInstanceCommand(parent.openHTMLeditorRef,"mceInsertContent", false, lnk);	 
			tinyMCEPopup.close(); //close popup window
		}
		
	</script>
</head>
<body id="image" style="display: none;">
<form onsubmit="fileInsertCH();return false;" action="#">
	<div class="tabs">
		<ul>
			<li id="general_tab" class="current"><span><a href="javascript:mcTabs.displayTab('general_tab','general_panel');" onmousedown="return false;">{#mgfile.title}</a></span></li>
		</ul>
	</div>

	<div class="panel_wrapper" style="height:95px;">
		<div id="general_panel" class="panel current" style="height:95px;">
			<table border="0" cellpadding="4" cellspacing="0" width="100%">
             <tr>
                <td class="nowrap" valign="top"><div style="padding-top:3px;"><label for="upload"><span style='color:#742c0c;'>Upload new</span></label></div></td>
                <td valign="top" style="padding-bottom:0px;">
                	<iframe style="height:22px;width:270px;margin:0px;padding:0px;" scrolling="no" frameborder="0" src="/_js/tinymce/jscripts/tiny_mce/plugins/mgshared/uploader.php?mg=file"></iframe>
               	</td>
              </tr>
              <tr>
                <td><label for="file_list"><span style='color:#009700;'>Available</span></label></td>
                <td><select id="file_list" name="file_list" onchange="fileSelectCH();"><option value="">-- Select A File --</option><?php
                //populate the uploaded files list - check for both _media_uploads and _file_uploads, ONLY use non-media files
				require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); sitePanelSetup(); $fileOpts=array(); $fInc=0;
				$ckTbls=array('_file_uploads','_media_uploads');
				foreach($ckTbls as $table){
					if(table_exists($table) && !empty($_SESSION['sitePanels'][$table])){ //12-1-23 - make sure the table AND an admin panel exist before querying, in case an unused empty media or file table exists
						$res=processDB('query',"SELECT `id`,`title` FROM `".$table."` WHERE `approved`='1' AND `isMedia`='0' ORDER BY `title` ASC");
						while($row=processDB('assoc',$res)){
							$fileOpts[strtolower($row['title']).($fInc+=1)]=array($row['title'],prepActionLink(0,'file|'.$row['id'].'|'.$table,"href"));
						}
					}
				}
				ksort($fileOpts); //sort all file links from all tables alphabetically and generate select list options
				foreach($fileOpts as $t => $opt){print '<option value="'.$opt[1].'">'.$opt[0].'</option>';}
				?></select></td>
              </tr>
              <tr>
                <td><label for="file_title">File title</label></td>
                <td><div id="file_title_data"></div>
				<script type="text/javascript">
					//if any text was selected in the editor before opening this plugin, use it as the file link title automatically
					if(preSelectedTxt!=""){$("#file_title_data").html('<span style="font-weight:bold;">'+preSelectedTxt+'</span> <span style="color:#555;">(selected&nbsp;text)</span><input type="hidden" id="file_title" name="file_title" value="'+preSelectedTxt+'" />');}
					else{$("#file_title_data").html('<input type="text" id="file_title" name="file_title" value="" style="width:240px;" />');}
				</script></td>
              </tr>
			</table>
		</div>
	</div>

	<div class="mceActionPanel">
		<input type="submit" id="insert" name="insert" value="{#insert}" />
		<input type="button" id="cancel" name="cancel" value="{#cancel}" onclick="tinyMCEPopup.close();" />
	</div>
</form>
</body>
</html>
