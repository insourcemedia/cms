var ImageDialog = {
	preInit : function() {
		var url;

		tinyMCEPopup.requireLangPack();

		if (url = tinyMCEPopup.getParam("external_image_list_url"))
			document.write('<script language="javascript" type="text/javascript" src="' + tinyMCEPopup.editor.documentBaseURI.toAbsolute(url) + '"></script>');
	},

	init : function() {
		var f = document.forms[0], ed = tinyMCEPopup.editor;

		// Setup browse button
		document.getElementById('srcbrowsercontainer').innerHTML = getBrowserHTML('srcbrowser','src','image','theme_advanced_image');
		if (isVisible('srcbrowser'))
			document.getElementById('src').style.width = '180px';

		e = ed.selection.getNode();

		this.fillFileList('image_list', 'tinyMCEImageList');

		if (e.nodeName == 'IMG') { //alert('existing img');
			f.init_vals.value=ed.dom.getAttrib(e, 'width')+'|'+ed.dom.getAttrib(e, 'height')+'|'+this.getAttrib(e, 'margin-top')+'|'+this.getAttrib(e, 'margin-right')+'|'+this.getAttrib(e, 'margin-bottom')+'|'+this.getAttrib(e, 'margin-left')+'|'+this.getAttrib(e, 'align');
			f.src.value = ed.dom.getAttrib(e, 'src');
			f.alt.value = ed.dom.getAttrib(e, 'alt');
			f.border.value = this.getAttrib(e, 'border');
			//f.vspace.value = this.getAttrib(e, 'vspace');
			//f.hspace.value = this.getAttrib(e, 'hspace');
			f.margin_top.value = this.getAttrib(e, 'margin-top');
			f.margin_right.value = this.getAttrib(e, 'margin-right');
			f.margin_bottom.value = this.getAttrib(e, 'margin-bottom');
			f.margin_left.value = this.getAttrib(e, 'margin-left');
			f.width.value = ed.dom.getAttrib(e, 'width');
			f.height.value = ed.dom.getAttrib(e, 'height');
			f.insert.value = ed.getLang('update');
			this.styleVal = ed.dom.getAttrib(e, 'style');
			//selectByValue(f, 'image_list', f.src.value);
			selectByValue(f, 'align', this.getAttrib(e, 'align'));
			
			//set the uploaded images select list to this image if available
			srcName=f.src.value.split('/'); srcName=srcName[srcName.length-1].split('___')[0];
			$("#image_list option").each(function() {
			   	if(srcName==$(this).text()){
					//if the original image is found, select it in the list, and use it as the image source to display
					$("#image_list").val($(this).val()); 
					srcVars=$(this).val().split('|');
					f.src.value=srcVars[0]; 
					newSize=srcVars[1].split('-');
					setupAspRatio(newSize[0],newSize[1]);
					return;
				}
			});
			//also update the preview if opening an image to edit
			if(f.src.value!=''){imgCreatePreviewCH(f.src.value,1);}
			
			this.updateStyle();
		}
	},

	fillFileList : function(id, l) {
		var dom = tinyMCEPopup.dom, lst = dom.get(id), v, cl;

		l = window[l];

		if (l && l.length > 0) {
			lst.options[lst.options.length] = new Option('-- Select An Image --', '');

			tinymce.each(l, function(o) {
				lst.options[lst.options.length] = new Option(o[0], o[1]);
			});
		} else
			//dom.remove(dom.getParent(id, 'tr'));
			$("#imgListTR").css('display','none');
	},

	update : function() { 
		//if a new image is being created, put up a loading alert and create image before final update
		if($("#src").val().indexOf('_source')!=-1 && $("#image_size").val()!='1' && $("#width").val()!='' && $("#height").val()!=''){//alert('make new');
			$("#updatingDiv").fadeIn(150,function(){ImageDialog.updateImg();});
		}else{
			ImageDialog.updateFinish();
		}
	},
	
	updateImg : function(){
		//alert('create new image');
		imgOutput="/_libs/image_output.php?output=printData&outputFolder=editor&outputSuffix=___"+($("#width").val()+'-'+$("#height").val())+"&maxW="+$("#width").val()+"&maxH="+$("#height").val()+"&format=src&src="+$("#src").val();
		if($("#crop").prop('checked')==true||$("#match").prop('checked')==true){imgOutput+='&cropToW=1&cropToH=1';}
		//alert(imgOutput);
		//do asynchronous ajax call to create the image so it will be available when the image upload overlay closes and the html content refreshes
		//$.ajax({async:false, url:imgOutput, success:function(){/*alert('image created');*/}, error: function(){/*alert('Sorry, unable to process selection');*/}});
		$.get(imgOutput,{},
			  function(data){ //update the input variables with the returned data - http://".$_SERVER['HTTP_HOST'].$outputPath.'|'.$newSize[0].'|'.$newSize[1].'|'.$outputPath;
					data=data.split('|');
					if($("#crop").prop('checked')==true||$("#contrain").prop('checked')==true){
						$("#width").val(data[1]);
						$("#height").val(data[2]);
					}
					$("#src").val(data[3]);
					//now finish the update
					ImageDialog.updateFinish();
			  }
		);
	},

	updateFinish : function() { 
	
		var f = document.forms[0], nl = f.elements, ed = tinyMCEPopup.editor, args = {}, el;
	
		tinyMCEPopup.restoreSelection();

		if (f.src.value === '') {
			if (ed.selection.getNode().nodeName == 'IMG') {
				ed.dom.remove(ed.selection.getNode());
				ed.execCommand('mceRepaint');
			}

			tinyMCEPopup.close();
			return;
		}

		if (!ed.settings.inline_styles) {
			args = tinymce.extend(args, {
				//vspace : nl.vspace.value,
				//hspace : nl.hspace.value,
				border : nl.border.value,
				align : getSelectValue(f, 'align')
			});
		} else
			args.style = this.styleVal;

		tinymce.extend(args, {
			src : f.src.value,
			alt : f.alt.value,
			width : f.width.value,
			height : f.height.value
		});

		el = ed.selection.getNode();

		if (el && el.nodeName == 'IMG') {
			ed.dom.setAttribs(el, args);
		} else {
			ed.execCommand('mceInsertContent', false, '<img id="__mce_tmp" />', {skip_undo : 1});
			ed.dom.setAttribs('__mce_tmp', args);
			ed.dom.setAttrib('__mce_tmp', 'id', '');
			ed.undoManager.add();
		}

		tinyMCEPopup.close();
	},

	updateStyle : function() {
		var dom = tinyMCEPopup.dom, st, v, f = document.forms[0];

		if (tinyMCEPopup.editor.settings.inline_styles) {
			st = tinyMCEPopup.dom.parseStyle(this.styleVal);
			
			// Handle align
			v = getSelectValue(f, 'align');
			if(v){
				//reset relevant styles - reapplied as needed below
				delete st['float'];
				delete st['display'];
				delete st['vertical-align'];
				//reset left and right margins - THIS IS ONLY DONE IN THE IMAGE.HTML SCRIPT imgSizeSelectCH() FUNCTION
				//$("#margin_left").val(v=='left'||$("#image_size").val()=='1'||$("#image_size").val()=='2'?'0':'10');
				//$("#margin_right").val(v=='right'||$("#image_size").val()=='1'||$("#image_size").val()=='2'?'0':'10');
				//update styles and margins as needed for the current alignment
				if(v=='center'){
					$("#margin_left").val('auto');
					$("#margin_right").val('auto');
					st['display']='block';
				}else if(v=='left'||v=='right'){
					st['float'] = v;
				}else{
					st['vertical-align'] = v;
				}
			}

			// Handle border
			v = f.border.value;
			if (v || v == '0') {
				if (v == '0')
					st['border'] = '0';
				else
					st['border'] = v + 'px solid black';
			} else {
				delete st['border'];
			}
			
			//Handle margins
			delete st['margin'];
			ckMargins=['top','right','bottom','left'];
			for(ckM=0;ckM<ckMargins.length;ckM++){
				v=f['margin_'+ckMargins[ckM]].value;
				//alert(ckMargins[ckM]+"="+v);
				st['margin-'+ckMargins[ckM]]=(v?v:0)+(parseInt(v)>0?'px':''); 
			}
			
			/*// Handle hspace
			v = f.hspace.value;
			if (v) {
				delete st['margin'];
				st['margin-left'] = (st['float']=='left'?'0':v) + 'px'; 
				st['margin-right'] = (st['float']=='right'?'0':v) + 'px';
				//st['margin-left'] = v + 'px';
				//st['margin-right'] = v + 'px';
			} else {
				delete st['margin-left'];
				delete st['margin-right'];
			}

			// Handle vspace
			v = f.vspace.value;
			if (v) {
				delete st['margin'];
				st['margin-top'] = '0px'; //SETUP SO IMAGES NEVER HAVE TOP MARGIN
				//st['margin-top'] = v + 'px'; 
				st['margin-bottom'] = v + 'px';
			} else {
				delete st['margin-top'];
				delete st['margin-bottom'];
			}*/

			// Merge
			st = tinyMCEPopup.dom.parseStyle(dom.serializeStyle(st), 'img');
			this.styleVal = dom.serializeStyle(st, 'img');
		}
	},

	getAttrib : function(e, at) {
		var ed = tinyMCEPopup.editor, dom = ed.dom, v, v2;

		if (ed.settings.inline_styles) {
			switch (at) {
				case 'align':
					if (v = dom.getStyle(e, 'float'))
						return v;

					if (v = dom.getStyle(e, 'vertical-align'))
						return v;
					
					if(dom.getStyle(e, 'display')=='block' && (dom.getStyle(e, 'margin-left')=='auto' || dom.getStyle(e, 'margin-right')=='auto'))
						return 'center';
					
					break;
					
				case 'margin-top':
				case 'margin-right':
				case 'margin-bottom':
				case 'margin-left':
					v = dom.getStyle(e, at)
					if(!v){v='0px';}
					return v=='auto'?'auto':parseInt(v.replace(/[^0-9]/g, ''));
					break;

				/*case 'hspace':
					v = dom.getStyle(e, 'margin-left')
					v2 = dom.getStyle(e, 'margin-right');
					if (v && v == v2)
						return parseInt(v.replace(/[^0-9]/g, ''));

					break;

				case 'vspace':
					v = dom.getStyle(e, 'margin-top')
					v2 = dom.getStyle(e, 'margin-bottom');
					if (v && v == v2)
						return parseInt(v.replace(/[^0-9]/g, ''));

					break;*/

				case 'border':
					v = 0;

					tinymce.each(['top', 'right', 'bottom', 'left'], function(sv) {
						sv = dom.getStyle(e, 'border-' + sv + '-width');

						// False or not the same as prev
						if (!sv || (sv != v && v !== 0)) {
							v = 0;
							return false;
						}

						if (sv)
							v = sv;
					});

					if (v)
						return parseInt(v.replace(/[^0-9]/g, ''));

					break;
			}
		}

		if (v = dom.getAttrib(e, at))
			return v;

		return '';
	},

	resetImageData : function() {
		var f = document.forms[0];

		f.width.value = f.height.value = "";	
	},

	updateImageData : function() {
		var f = document.forms[0], t = ImageDialog;

		if (f.width.value == "")
			f.width.value = t.preloadImg.width;

		if (f.height.value == "")
			f.height.value = t.preloadImg.height;
	},

	getImageData : function() {
		var f = document.forms[0];

		this.preloadImg = new Image();
		this.preloadImg.onload = this.updateImageData;
		this.preloadImg.onerror = this.resetImageData;
		this.preloadImg.src = tinyMCEPopup.editor.documentBaseURI.toAbsolute(f.src.value);
	}
};

ImageDialog.preInit();
tinyMCEPopup.onInit.add(ImageDialog.init, ImageDialog);
