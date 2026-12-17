<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); #sitePanelSetup(); mediaDefSetup(); - done in _setup.php now
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<title>{#mgmedia.title}</title>
	<script type="text/javascript" src="../../tiny_mce_popup.js"></script>
	<script type="text/javascript" src="editor_plugin.js" ></script>
	<script type="text/javascript" src="/_js/jquery/jquery-1.3.2.min.js"></script>
    <script type="text/javascript">
	
		//var preSelectedTxt=tinyMCE.get('action_html').selection.getContent();
		var preSelectedTxt=tinyMCE.get(parent.openHTMLeditorRef).selection.getContent();
		
		var fOpts=0;
					
		function fileUploadCH(optval,srcName){ //add the newly uploaded file to the select list and select it
			$("#file_list").append('<option value="'+optval+'">'+srcName+'</option>');
			$("#file_list").val(optval);
			fileSelectCH();
		}
	
		function fileSelectCH(){ //update the file title input when a new file is selected - IF there is not preselected text in the HTML editor
			fileTxt=$("#file_list option:selected").text();
			if(preSelectedTxt==""){$("#file_title").val(fileTxt.indexOf('--')!=-1?'':fileTxt);}
			//setup thumbnail options according to sourceType and image availability
			fOpts=$("#file_list").val().split('|');
			$("#mediaThumbSelect").val('');
			$("#framePreview").html('');
			$("#framePreviewDiv").css('display',(fOpts[2]==null || fOpts[2]=='')?'none':'block');
			$("#noThumbnailDiv").css('display',(fOpts[2]==null || fOpts[2]=='')?'block':'none');
			$("#frameSelectDiv").css('display',(fOpts[2]!=null && fOpts[2]!='' && fOpts[0]=='upload')?'block':'none');
			if(fOpts[2]!=null && fOpts[2]!=''){updateThumbSelectCH(fOpts[0],(fOpts[0]=='upload'?"":fOpts[2]));}
		}
		
		function typeSelectUpdateCH(val){
			//if(preSelectedTxt==""){$("#file_title").val('');}
			ck=new Array('existing','url','embed');
			for(i=0;i<=ck.length;i++){
				//$("#"+ck[i]+"Tbl").css('display',(ck[i]!=val?'none':''));
				$("."+ck[i]+"_TR").css('display',(ck[i]!=val?'none':''));
			}
		}
		
		function updateThumbSelectCH(tType,tSelVal){
			//tSelVal=$("#mediaThumbSelect").val();
			if(tSelVal==""||tSelVal=="none"){
				$("#framePreview").html("<img src='/_images/shared/"+(tType=='upload'?'_xc_image_noImageSelected.jpg':'spacer.gif')+"' width='132' height='100' />"); //clear the frame thumbnail preview if none selected
			}else{
				fPath=(tType=='upload'?"/_uploads/_media_images/_source/"+fOpts[2]+"-"+tSelVal+".jpg":fPath=tSelVal);
				//fName=$("#file_list").val(); fName=fName.substr(0, fName.lastIndexOf('.')) || fName;
				$("#framePreview").load("/_libs/image_output.php?output=printImg&outputFolder=frameThumbs&maxW=200&maxH=100&format=jpg&src="+fPath);
				//alert("/_uploads/_media_images/_source/_source-"+tSelVal+".jpg");
			}
		}
		
		//function called when a file has been selected for insertion - process the request and close the popup
		function fileInsertCH(){
			if($("#file_title").val()==""){alert("please enter a media title");$("#file_title").focus();return false;}else{mTitle=$("#file_title").val();}
			if($("#dispType").val()==""){alert("please select a display type");$("#dispType").focus();return false;}else{dspTp=$("#dispType").val();}
			if($("#sourceType").val()==""){alert("please select a media type");$("#sourceType").focus();return false;}else{srcTp=$("#sourceType").val();}
			switch(srcTp){
				case 'existing':
					if($("#file_list").val()==""){alert("please select a media file");return false;}else{mCode=$("#file_list").val()+'|'+$("#mediaThumbSelect").val();}
				break;
				case 'url':
					if($("#mediaURL").val()==""){alert("please enter a YouTube or Vimeo link");return false;}else{mCode=$("#mediaURL").val();}
				break;
				case 'embed':
					if($("#embedCode").val()==""){alert("please enter media embed code");return false;}else{mCode=$("#embedCode").val();}
				break;
			}
			//if we're still here, update the media database with the selected media information and update the HTML content
			$("#updatingDiv").fadeIn(150,function(){
				$.post("/_js/tinymce/jscripts/tiny_mce/plugins/mgshared/uploader.php",{mg:'mediaSelect',mt:mTitle,ms:srcTp,mc:mCode,md:dspTp,pst:preSelectedTxt==""?0:1},function(html){
					//insert the new file lnk into the HTML content
					tinyMCE.execInstanceCommand(parent.openHTMLeditorRef,"mceInsertContent", false, html);	 
					tinyMCEPopup.close(); //close popup window
				});
			});
		}
		
	</script>
</head>
<body id="image" style="display: none;">
<form onsubmit="fileInsertCH();return false;" action="#">
	<div class="tabs">
		<ul>
			<li id="general_tab" class="current"><span><a href="javascript:mcTabs.displayTab('general_tab','general_panel');" onmousedown="return false;">{#mgmedia.title}</a></span></li>
		</ul>
	</div>

	<div class="panel_wrapper" style="height:275px;">
		<div id="general_panel" class="panel current" style="height:275px;">
        
            <div id="updatingDiv" style="z-index:101;text-align:center;display:none;position:absolute;top:0px;left:0px;right:0px;bottom:0px;height:100%;width:100%;background:#fff;opacity: 0.95;-moz-opacity: 0.95;filter: alpha(opacity=95);">
                <div style="padding-top:100px;font-size:14px;text-align:center;font-weight:bold;">Processing Media</div>
                <div style="padding-top:20px;"><img src="/_images/shared/_loading/standard.gif" alt="loading" /></div>
            </div>
                
            <table border="0" cellpadding="4" cellspacing="0" width="100%" style="margin-bottom:4px;">
              <tr>
                <td class="nowrap">Media title</td>
                <td>
                    <div id="title_data"></div>
                    <script type="text/javascript">
                        //if any text was selected in the editor before opening this plugin, use it as the file link title automatically
                        if(preSelectedTxt!=""){$("#title_data").html('<span style="font-weight:bold;">'+preSelectedTxt+'</span> <span style="color:#555;">(selected&nbsp;text)</span><input type="hidden" id="file_title" name="file_title" value="'+preSelectedTxt+'" />');}
                        else{$("#title_data").html('<input type="text" id="file_title" name="file_title" value="" style="width:240px;" />');}
                    </script>
                </td>
              </tr><tr>
                <td class="nowrap">Display type</td>
                <td>
                    <div id="disp_data"></div>
                    <script type="text/javascript">
                        //if any text was selected in the editor before opening this plugin, use it as the file link title automatically
                        if(preSelectedTxt!=""){$("#disp_data").html('<span>lightbox overlay</span><input type="hidden" id="dispType" name="dispType" value="overlay" />');}
                        else{$("#disp_data").html('<select name="dispType" id="dispType"><!--<option value="">-- Select Display Type --</option>--><option value="embed">On-Page Embed</option><option value="overlay">Lightbox Overlay</option></select>');}
                    </script>
               	</td>
              </tr><tr>
                <td class="nowrap"><label for="typeSelect">Media type</label></td>
                <td>
                    <select name="sourceType" id="sourceType" onchange="typeSelectUpdateCH(this.value);">
                    <?php
                    $eTypes=array(""=>"-- Select Media Type --","existing"=>"File Upload / Existing Media","embed"=>"New Embed Code","url"=>"New YouTube/Vimeo Link");
                    foreach($eTypes as $k=>$v){print '<option value="'.$k.'"'/*.($row['sourceType']==$k?' selected':'')*/.'>'.$v.'</option>';}
                    ?>
                    </select>
               	</td>
              </tr><tr>
              	<td colspan="2"><div style="border-top:1px solid #ccc;height:4px;margin-top:1px;"></div></td>
              </tr><tr class="existing_TR" style="display:none;">
                <td class="nowrap" valign="top"><div style="padding-top:3px;">{#mgmedia.file_upload}</div></td>
                <td valign="top" style="padding-bottom:0px;">
                	<iframe style="height:22px;width:270px;margin:0px;padding:0px;" scrolling="no" frameborder="0" src="/_js/tinymce/jscripts/tiny_mce/plugins/mgshared/uploader.php?mg=media"></iframe>
               	</td>
              </tr><tr class="existing_TR" style="display:none;">
                <td class="nowrap"><span style='color:#009700;'>Available</span></td>
                <td><select id="file_list" name="file_list" onchange="fileSelectCH();"><option value="">-- Select Media --</option><?php
                //populate the uploaded media files list - check _media_uploads and ONLY use media files
				require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); sitePanelSetup(); $fileOpts=array(); $fInc=0;
				$ckTbls=array('_media_uploads');
				foreach($ckTbls as $table){
					if(table_exists($table) && !empty($_SESSION['sitePanels'][$table])){ //12-1-23 - make sure the table AND an admin panel exist before querying, in case an unused empty media or file table exists
						$res=processDB('query',"SELECT `id`,`title`,`sourceType`,`sourceType`,`myimg_src`,`libfile_1` FROM `".$table."` WHERE `approved`='1' AND `isMedia`='1' ORDER BY `title` ASC");
						while($row=processDB('assoc',$res)){
							$optVal=$row['sourceType'].'|'.$row['id'].'|'.($row['sourceType']=='upload'?removeExt(basename($row['libfile_1']),1,0):$row['myimg_src']);
							$fileOpts[strtolower($row['title']).($fInc+=1)]=array($row['title'],$optVal);
						}
					}
				}
				ksort($fileOpts); //sort all file links from all tables alphabetically and generate select list options
				foreach($fileOpts as $t => $opt){print '<option value="'.$opt[1].'">'.$opt[0].'</option>';}
				?></select></td>
             </tr>
             <tr class="existing_TR" style="display:none;">
             	<td class="nowrap" valign="top">Thumbnail:</td>
                <td valign="top">
                	<div id="frameSelectDiv" style="display:none;">
                        <select name="mediaThumbSelect" id="mediaThumbSelect" onchange="updateThumbSelectCH('upload',this.value);">
                            <option value="">-- select frame --</option>
                            <option value="none">no image</option>
                            <option value="0">first frame</option>
                            <?php foreach($_SESSION['mediaDef']['frameGrabs'] as $fSec){
                                print '<option value="'.$fSec.'">'.($fSec.' second'./*(intval($fSec)!=1?'s':'').*/' mark').'</option>';
                            } ?>
                        </select>
                    </div>
                	<div id="noThumbnailDiv" style="display:block;color:#666666;">No thumbnail image</div>
                    <div id="framePreviewDiv" style="padding:8px 0px 0px 0px;"><div id="framePreview" style="width:200px;height:100px;"></div></div>
                </td>
             </tr>
             <tr class="url_TR" style="display:none;">
                <td class="nowrap" valign="top"><div style="padding-top:3px;"><label>YouTube or&nbsp;<br />Vimeo Link</label></div></td>
                <td valign="top" style="padding-bottom:0px;">
                <input type="text" id="mediaURL" name="mediaURL" value="" style="width:240px;" />
               	</td>
              </tr><tr class="embed_TR" style="display:none;">
                <td class="nowrap" valign="top"><div style="padding-top:3px;"><label>Embed Code</label></div></td>
                <td valign="top" style="padding-bottom:0px;">
                <textarea name="embedCode" id="embedCode" style="width:240px;" rows="8"></textarea>
               	</td>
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
