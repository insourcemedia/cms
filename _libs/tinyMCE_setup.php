<?php //set a javascript variable to indicate if we should initialize tinyMCE 
print '<script type="text/javascript">var doTinyInit='.(isset($GLOBALS['htmlEditors'])?1:0).';</script>';
//if we do not need tinyMCE, then don't output this code
if(isset($GLOBALS['htmlEditors'])){
	//check to see if there are special HTML editor setup parameters for this record, or if general _setup parameters should be used
	if(!$HTMLeditorPlugins=recordEdit('HTMLeditorPlugins')){$HTMLeditorPlugins=accessData('HTMLeditorPlugins');}
	if(!$HTMLeditorBtns1=recordEdit('HTMLeditorBtns1')){$HTMLeditorBtns1=accessData('HTMLeditorBtns1');}
	if(!$HTMLeditorBtns2=recordEdit('HTMLeditorBtns2')){$HTMLeditorBtns2=accessData('HTMLeditorBtns2');}
	if(!$HTMLeditorBtns3=recordEdit('HTMLeditorBtns3')){$HTMLeditorBtns3=accessData('HTMLeditorBtns3');}
	if(!$HTMLeditorCSS=recordEdit('HTMLeditorCSS')){$HTMLeditorCSS=accessData('HTMLeditorCSS');}
	//add any webfonts
	if($webFontURLs=accessData('webFontURLs')){
		$fURLs=array();
		foreach($webFontURLs as $fURL){
			$fName=""; if(is_array($fURL)){$fName=$fURL[0];$fURL=$fURL[1];} //split up array values if needed - if using webfontloader, entries should ALWAYS be an array -> array(font-name,font-link) see TLI site for example
			switch($fName){
				case 'google': $fURLs[]='https://fonts.googleapis.com/css?family='.$fURL; break;
				case 'monotype': $fURLs[]='https://fast.fonts.net/cssapi/'.$fURL.'.css'; break;
				case 'custom':
				default: $fURLs[]=$fURL; break;
			}
		}
		//if any font URLs are available, update them if needed and add them to the tinyMCE CSS string
		foreach($fURLs as $fURL){
			if($_SERVER['HTTPS']&&strpos($fURL,'http:')!==false){$fURL=str_replace('http:','https:',$fURL);} //change http to https if needed
			$fURL=str_replace('.js','.css',str_replace('/jsapi','/cssapi',$fURL)); //force convert any javascript links to css links - should only affect fonts.com links
         if(strpos($fURL,'?')!==false){ //url encode any query string elements
            $fURL=explode('?',$fURL,2);
            $fURL=$fURL[0].'?'.urlencode($fURL[1]);
         }
			$HTMLeditorCSS.=($HTMLeditorCSS?',':'').$fURL; //add the font URL
		}
	}
   $HTMLeditorExactW=recordEdit('HTMLeditorExactW');
   $HTMLeditorExactH=recordEdit('HTMLeditorExactH');
	if(!$HTMLeditorW=recordEdit('HTMLeditorW')){$HTMLeditorW=accessData('HTMLeditorW');}
	if(!$HTMLeditorH=recordEdit('HTMLeditorH')){$HTMLeditorH=accessData('HTMLeditorH');}
	$HTMLeditorShowGuides=recordEdit('HTMLeditorShowGuides')?(recordEdit('HTMLeditorShowGuides')!='no'?'true':'false'):(accessData('HTMLeditorShowGuides')?'true':'false');
	$HTMLeditorVerifyHTML=recordEdit('HTMLeditorVerifyHTML')?(recordEdit('HTMLeditorVerifyHTML')!='no'?'true':'false'):(accessData('HTMLeditorVerifyHTML')?'true':'false');
	$setupRootBlock=accessData('HTMLeditorRootBlock',$curPanel);
	$HTMLeditorRootBlock=recordEdit('HTMLeditorRootBlock')?(recordEdit('HTMLeditorRootBlock')=='no'||recordEdit('HTMLeditorRootBlock')=='none'?'false':"'".recordEdit('HTMLeditorRootBlock')."'"):($setupRootBlock?"'".$setupRootBlock."'":'false');
	?>
	<!--The gzip compression required mod_gzip.c or mod_deflate.c module installed on the server-->
	<?php if(empty(accessData('php_gzip_unavailable'))){ ?>
      <!--use the timy mce compressor for faster initial download-->
      <script type="text/javascript" src="/_js/tinymce/jscripts/tiny_mce/tiny_mce_gzip.js"></script>
      <script type="text/javascript">
         tinyMCE_GZ.init({
            <?php if($HTMLeditorPlugins){print 'plugins : "'.$HTMLeditorPlugins.'",';} ?>
            themes : "advanced",
            languages : "en",
            disk_cache : true,
            debug : false
         });
      </script>
	<?php }else{ ?>
	   <script type="text/javascript" src="/_js/tinymce/jscripts/tiny_mce/tiny_mce.js"></script>
	<?php } ?>
	<script type="text/javascript">
	
	var mcePosBookmark=0; 
	
	/*function mceCaptureCaretPos(){//alert('capture caret pos');
		mcePosBookmark = tinyMCE.activeEditor.selection.getBookmark(2);
	}*/
	
	//<!-- Needs to be seperate script tags! -->
	//initialize any HTML editors down here at the page bottom to give the page time to load before attempting to initialize the textareas
	//NOTE this is now encapsulated in a function so it can be called again when return data is moved from the upload iframe into the popup window root
	function tinyMCEinit(){ //alert('init tinyMCE'); //console.log(tinyMCE);
		tinyMCE.init({
			mode : "exact",
			elements : "<?php print $GLOBALS['htmlEditors']; ?>",
			theme : "advanced",
			skin : "o2k7",
			skin_variant : "black",
			//entity_encoding : "named",
			// ALL PLUGIN AND THEME OPTIONS
			//plugins : "safari,pagebreak,style,layer,table,save,advhr,advimage,advlink,emotions,iespell,insertdatetime,preview,media,searchreplace,print,contextmenu,paste,directionality,fullscreen,noneditable,visualchars,nonbreaking,xhtmlxtras,template,inlinepopups",
			//theme_advanced_buttons1 : "save,|,bold,italic,underline,strikethrough,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect,fontselect,fontsizeselect",
			//theme_advanced_buttons2 : "cut,copy,paste,pastetext,pasteword,|,search,replace,|,bullist,numlist,|,outdent,indent,blockquote,|,undo,redo,|,link,unlink,anchor,image,cleanup,help,code,|,insertdate,inserttime,preview,|,forecolor,backcolor",
			//theme_advanced_buttons3 : "tablecontrols,|,hr,removeformat,visualaid,|,sub,sup,|,charmap,emotions,iespell,media,advhr,|,print,|,ltr,rtl,|,fullscreen",
			//theme_advanced_buttons4 : "insertlayer,moveforward,movebackward,absolute,|,styleprops,|,cite,abbr,acronym,del,ins,attribs,|,visualchars,nonbreaking,template,pagebreak",
			//USED PLUGIN AND THEME OPTIONS
			<?php if($HTMLeditorPlugins){print 'plugins : "'.$HTMLeditorPlugins.'",'."\n";} ?>
			theme_advanced_buttons1 : "<?php if($HTMLeditorBtns1 && $HTMLeditorBtns1!='none'){print $HTMLeditorBtns1;} ?>",
			theme_advanced_buttons2 : "<?php if($HTMLeditorBtns2 && $HTMLeditorBtns2!='none'){print $HTMLeditorBtns2;} ?>",
			theme_advanced_buttons3 : "<?php if($HTMLeditorBtns3 && $HTMLeditorBtns3!='none'){print $HTMLeditorBtns3;} ?>",
			theme_advanced_toolbar_location : "bottom",
			theme_advanced_toolbar_align : "center",
			external_image_list_url : "/_js/tinymce/jscripts/tiny_mce/plugins/mgshared/uploaded_imglist.php",
			//media_external_list_url : "/_js/tinymce/jscripts/tiny_mce/plugins/media/uploaded_medialist.php",
			
			valid_elements : '@[id|class|style|title|dir<ltr?rtl|lang|xml::lang|onclick|ondblclick|onmousedown|onmouseup|onmouseover|onmousemove|onmouseout|onkeypress|onkeydown|onkeyup|alt|rel|data-original|data-src|data-src-mobile|data-bkgd|data-bkgd-mobile|data-parallax|data-image-src|data-px-vert|data-px-horiz|data-px-scale|data-form-id|data*],a[rel|rev|charset|hreflang|tabindex|accesskey|type|name|href|target|title|class|onfocus|onblur],strong/b,em/i,strike,u,#p[align],-ol[type|compact],-ul[type|compact],-li,br,img[longdesc|usemap|src|border|alt=|title|hspace|vspace|width|height|align|valign],-sub,-sup,-blockquote[cite],-table[border=0|cellspacing|cellpadding|width|frame|rules|height|align|summary|bgcolor|background|bordercolor],-tr[rowspan|width|height|align|valign|bgcolor|background|bordercolor],tbody,thead,tfoot,#td[colspan|rowspan|width|height|align|valign|bgcolor|background|bordercolor|scope],#th[colspan|rowspan|width|height|align|valign|scope],caption,-div,-span,-code,-pre,address,-h1,-h2,-h3,-h4,-h5,-h6,hr[size|noshade],-font[face|size|color],dd,dl,dt,cite,abbr,acronym,del[datetime|cite],ins[datetime|cite],object[classid|width|height|codebase|*],param[name|value],embed[type|width|height|src|*],cite,script[src|type|async|defer],section[id|class|style],header[id|class|style],footer[id|class|style],map[name],area[shape|coords|href|alt|target],bdo,button,col[align|char|charoff|span|valign|width],colgroup[align|char|charoff|span|valign|width],dfn,fieldset,form[action|accept|accept-charset|enctype|method|onsubmit|target],input[accept|alt|checked|disabled|maxlength|name|readonly|size|src|type|value|tabindex|accesskey|onfocus|onblur|onchange|onclick],kbd,label[for],legend,noscript,optgroup[label|disabled],option[disabled|label|selected|value],q[cite],samp,select[disabled|multiple|name|size],small,textarea[cols|rows|disabled|name|readonly],tt,var,big,article,svg[viewBox|fill],path[d|stroke|stroke-width|stroke-linejoin],rect[x|y|width|height|rx|stroke|stroke-width]',
	
			extended_valid_elements : "link[rel|href|type],object[classid|codebase|width|height|align],param[name|value],embed[quality|type|pluginspage|width|height|src|align],iframe[align<bottom?left?middle?right?top|class|frameborder|allowfullscreen|height|id|longdesc|marginheight|marginwidth|name|scrolling<auto?no?yes|src|style|title|width|allow],table[align<center?left?right|bgcolor|border|cellpadding|cellspacing|class|dir<ltr?rtl|frame|height|id|lang|onclick|ondblclick|onkeydown|onkeypress|onkeyup|onmousedown|onmousemove|onmouseout|onmouseover|onmouseup|rules|style|summary|title|width],video[style|tabindex|id|class|preload|controls|poster|width|height|autoplay|data-src|data-src-mobile|playsinline|muted|loop],source[src|type|codecs],style[type],script[src|type|async|defer|data-view|data-height]",
			
			//external_image_list_url : "/_js/tinymce/jscripts/tiny_mce/plugins/advimage/imglist.php",
			//theme_advanced_statusbar_location : "bottom",
			//theme_advanced_resizing : true,
			// Drop lists for link/image/media/template dialogs
			//template_external_list_url : "lists/template_list.js",
			//external_link_list_url : "lists/link_list.js",
			//external_image_list_url : "lists/image_list.js",
			//media_external_list_url : "lists/media_list.js",
			//onchange_callback : "mceCaptureCaretPos",
			
			paste_auto_cleanup_on_paste : true,
			paste_remove_styles: true,
			paste_remove_styles_if_webkit: true,
			paste_strip_class_attributes: true,
			paste_text_sticky : true,
			
			//suggested init addition for saving caret position in IE9 for correctly inserting content
			//http://stackoverflow.com/questions/13849115/insert-text-at-current-position-tinymce-ie9
			setup: function (ed) {
            <?php if(accessData('isIE')){ //only track tinyMCE insert position if requested and working in Internet Explorer - not needed otherwise ?>
               ed.onKeyUp.add(function (ed, e) {
                  mcePosBookmark = tinyMCE.activeEditor.selection.getBookmark(2);
               });
               ed.onClick.add(function (ed, e) {
                  mcePosBookmark = tinyMCE.activeEditor.selection.getBookmark(2);
               }); 
            <?php } if(accessData('HTMLeditorPasteAsPlainText')){ //default to adding any pasted content as plain text ?>
               ed.onInit.add(function(ed) {
               ed.pasteAsPlainText = true;
               });
            <?php } ?>
				
				/*ed.onInit.add(function(ed,evt) {
					var dom = ed.dom;
					var doc = ed.getWin();
               tinyMCE.dom.Event.add(doc, 'blur', function(e) {//alert('blurring');alert('activeEditor='+tinyMCE.activeEditor);
                  // onBlur you save your caret position
                  //alert('selection='+tinyMCE.activeEditor.selection);
                  //alert('getBookmark='+tinyMCE.activeEditor.selection.getBookmark(1));
                  //mceCaretPositionBookmark = tinyMCE.activeEditor.selection.getBookmark(2, true);
                  mceCaretPositionBookmark = tinyMCE.activeEditor.selection.getBookmark();
                  //mceCaretPositionBookmark = tinyMCE.activeEditor.selection.getBookmark();
                  alert('captured caret position, mceCaretPositionBookmark='+mceCaretPositionBookmark);
					});
				});*/
			},
			
			verify_html : <?php print $HTMLeditorVerifyHTML; ?>,
			visual : <?php print $HTMLeditorShowGuides; ?>,
			convert_urls : false,
			//inline_styles : false,
			relative_urls : false,
			remove_linebreaks : false,
			force_p_newlines : <?php print accessData('HTMLeditorNewLine',$curPanel,'<p>'); #use of <p> or <br> determined in setup file ?>,
			force_br_newlines : <?php print accessData('HTMLeditorNewLine',$curPanel,'<br>'); #use of <p> or <br> determined in setup file ?>,
			forced_root_block : <?php print $HTMLeditorRootBlock; #all root elements without block tags will be placed inside declaired block element, or false if no element specified ?>,
			width : "<?php print !empty($HTMLeditorExactW)?$HTMLeditorExactW:($HTMLeditorW+10+15); #add 5px per side input body padding, and 15px for scrollbars ?>",
			height : "<?php print !empty($HTMLeditorExactH)?$HTMLeditorExactH:($HTMLeditorH+10); ?>",
			content_css : "<?php print $HTMLeditorCSS; ?>",
			body_class : "editor_body"<?php if(empty($noEditorInitCallback)){ ?>,
			init_instance_callback : <?php print !empty($customEditorInitCallback)?$customEditorInitCallback:"resizeNow"; } ?>
		});  
	}
	</script>
<?php } ?>