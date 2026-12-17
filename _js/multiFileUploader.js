
/*** admin multi-file uploader setup script ***/

/*** https://github.com/blueimp/jQuery-File-Upload ***/
/*** https://github.com/blueimp/jQuery-File-Upload/wiki/API ***/
/*** https://github.com/blueimp/jQuery-File-Upload/wiki/Options ***/
/*** https://github.com/blueimp/jQuery-File-Upload/wiki/Options#processing-callback-options ***/

$(document).on('drop dragover', function (e) {e.preventDefault();}); //prevent the browser window from showing a file dropped outside the drop zone

var multiFileUploadsFailed=0;

//NFI 1-17-24 - upload trigger must be called by reference so it can be REMOVED during upload reset to avoid re-uploading any previously uploaded files
mfUploadStart=function(e){//console.log("#"+e.data.pfx+"_uploadTrigger clicked");
   e.data.mfu.submit(); //data.abort(); return false;
}

function initMultiFileUpload(pfx,reinit,customSubmit){ //console.log('initMultiFileUpload, pfx: '+pfx+', reinit: '+reinit);
	multiFileUploadsFailed=0;
	subURL=typeof customSubmit!='undefined'&&customSubmit!=''?(customSubmit=='self'?'':customSubmit):'/_libs/file_upload_multi.php';
	$('#'+pfx+'_files').fileupload({
		url: subURL, //leave empty to use the form URL
		dataType: 'json', //'text',
      //type:  'PUT',
		//acceptFileTypes: /(\.|\/)(gif|jpe?g|png|pdf|docx?|xlsx?|rtf)$/i,
		//maxFileSize: 5000000, // 5 MB
      //multipart: false, //forces PUT stream to server for XHR uploads
      // limitMultiFileUploads
      //maxChunkSize: 
		dropZone: $('#'+pfx+'_dropzone'), //if not set, entire window will accept file drops
		autoUpload: false,
		sequentialUploads: false, //true
      limitConcurrentUploads: 8, //no limit default
      loadImageFileTypes: /^image\/(gif|jpeg|png|svg|heic\+xml)$/, //heic doesnt work on High Sierra - maybe others?
      loadImageMaxFileSize: 12000000, // 12MB - 10MB default
      disableImagePreview: $("#"+pfx+"PreviewThumbs").val()=='1'?0:1, //dont generate thumbnails if not showing them in interface
      previewMaxWidth: 80,
      previewMaxHeight: 80,
      previewMinWidth: 80,
      previewMinHeight: 80,
      previewCrop: true

	}).on('fileuploadadd', function (e, data) {//console.log(data);
			//show currentl file upload list
         $("#"+pfx+"_uploadFiles").css('display','block');
			$.each(data.files, function (index, file) {//console.log('upload add: '+file.name);
            if($("#"+pfx+"PreviewThumbs").val()=='1'){ //only use thumbnail layout if showing thumbs instead of filenames alone
               data.files[index].pvClass='pv_'+(Math.floor(Math.random()*10000000)); //console.log(data.files[index]);
               $("#"+pfx+"_uploadFileGrid").append('<div class="mfu_filenames'+(pfx!='mfu'?' '+pfx+'_filenames':'')+' '+data.files[index].pvClass+'"><span>'+file.name+'</span></div>'); 
            }else{
               $("#"+pfx+"_uploadFileList").append('<li class="mfu_filenames'+(pfx!='mfu'?' '+pfx+'_filenames':'')+'">'+file.name+'</li>'); 
            }
			});

         //add the submission process handler for the current image selection (uploading one image per XHR call this way)
         $("#"+pfx+"_uploadTrigger").on('click',{pfx:pfx,mfu:data},mfUploadStart);
            
			//check popup size for any record or gallery record window
			if($("#"+pfx+"Type").val()=='record'||$("#"+pfx+"Type").val()=='gallery'){
				opener.checkPopSize();
				//scroll the page to the bottom automatically only on gallery records - not sure where the multifile upload will appear on other records
				if($("#"+pfx+"Type").val()=='gallery'){$.scrollTo('#recordPopBottom',250,{easing:'easeInOutQuad'});}
			}

         if(typeof multiFileUploadAddCustom =='function'){multiFileUploadAddCustom();} //1-13-24 NFI portal

	}).on('fileuploadprocessalways', function (e, data) { //console.log('process always'); console.log(data.files[data.index]);
      if(data.files[data.index].pvClass){ //update the upload file display if a class for this upload has been set
         if(data.files[data.index].preview){//add the canvas image preview if available console.log('add canvas');
            $("."+data.files[data.index].pvClass).prepend(data.files[data.index].preview);
         }else{ //if no preview is available, add noPreview class so filename is shown
            $("."+data.files[data.index].pvClass).addClass(pfx+'_noPreview');
         }
      }
	//}).on('fileuploadprocessdone', function (e, data) { console.log('process done'); console.log(data.files[data.index].name+', '+data.files[data.index].pvClass);	
   //  if(data.files[data.index].pvClass){console.log('add canvas');
   //      $("."+data.files[data.index].pvClass).prepend(data.files[data.index].preview);
   //   }
   //}).on('fileuploadprocessstart', function (e, data) { console.log('process start');
   //}).on('fileuploadprocess', function (e, data) { console.log('individual process start');
   //}).on('fileuploadprocessfail', function (e, data) {console.log('process fail');
   //}).on('fileuploadprocessstop', function (e) {console.log('process stop');
	}).on('fileuploadprogressall', function (e, data) {
		var progress = parseInt(data.loaded / data.total * 100, 10);//alert(progress);
			$("#"+pfx+"_overallProgress #"+pfx+"_overallProgressBar").css('width', progress+'%');
			//alert('activeUploads:'+$('#fileupload').fileupload('active').length);
	}).on('fileuploaddone', function (e, data) {
		//alert('in done, data.result='+data.result+', data.result.filename='+data.result.filename);
		//alert('data.result.success='+data.result.success);
		//update the filename display
		if(data.result.filename){
			$("."+pfx+"_filenames").each(function(){ //alert($(this).html());
				if($(this).html()==data.result.filename){
					$(this).addClass(data.result.success==false?pfx+'_file_fail':pfx+'_file_success');
				}
			});
		}
		//if a single upload failed, alert the user and continue uploading other files
		if(data.result.success==false){alert(data.result.reason); /*resetMultiFileUpload(pfx);*/}
		//if we're on the last upload, the process is complete, so send a closing call to the upload script
		if($('#'+pfx+'_files').fileupload('active')<=1){
			//alert('last file uploaded successfully');
         postObj={mfuComplete:1,mfuID:$("#"+pfx+"ID").val(),mfuTbl:$("#"+pfx+"Tbl").val(),mfuCol:$("#"+pfx+"Col").val(),mfuEncrypt:$("#"+pfx+"Encrypt").val(),mfuPostProcess:$("#"+pfx+"PostProcess").val(),mfuNoCompress:$("#"+pfx+"NoCompress").val()};
			$.post("/_libs/file_upload_multi.php",postObj,function(data){//console.log('upload complete data: '+data);
				if(data=="" || data.indexOf('Error')!=-1){ //if an error happens here, the uploaded file list was not returned, so simply reset the form
					alert(data?data:'Error: no filenames found, please try again.'); resetMultiFileUpload(pfx,'fail');
				}else if($("#"+pfx+"Type").val()=='panel'){ //for panel updates, show alert for success and reload the panel - ignore the returned file list
					alert("Files uploaded successfully."); top.refreshPanel(); return;
				//}else if($("#"+pfx+"Type").val()=='gallery'){ //for gallery updates, the current record will have already been processed, so simply reload the popup window (or load new to be like other records)
				//	refreshOpenerOK=0; top.location="/_libs/record_pop.php?popReload=1&rand="+Math.random(); return;
				}else{ //continue for regular record type and category type uploads
					nodeNm=multiFileGetInputNode(pfx); $(nodeNm).val($(nodeNm).val()+($(nodeNm).val()?'|':'')+data); //update uploaded files variable for parent record or category update
               if($("#"+pfx+"MultiFileUploadComplete").length>0){$("#"+pfx+"MultiFileUploadComplete").val('1');}//set the upload complete indicator rather than clearing the uploadFileList if available
               else{$("#"+pfx+"_uploadFileList").html('');$("#"+pfx+"_uploadFileGrid").html('');}//clear uploadFileList and uploadFileGrid in order to allow the record processing to continue, otherwise we create an infinite loop
					if($("#"+pfx+"Type").val()=='formbuilder'||$("#"+pfx+"Type").val()=='filearchive'||$("#"+pfx+"Type").val()=='category'){toggleMultiFileUploadOverlay(pfx,'hide',0,1);}
               if($("#"+pfx+"Type").val()=='formbuilder'){  
                  fbMultiFileUploadPrep(2,''); //complete the submission process via the fbMultiFileUploadPrep() function in the form.php script
               }else if($("#"+pfx+"Type").val()=='filearchive'){  
                  aruMultiFileUploadPrep(2,''); //complete the submission process via the aruMultiFileUploadPrep() function in the file archive script (NFI em-archive.php)
               }else if($("#"+pfx+"Type").val()=='category'){ //save the current category
                  catSaveEditLine(catOpenID,1);
               }else if($("#"+pfx+"Type").val()=='record'||$("#"+pfx+"Type").val()=='gallery'){ //process the current record update
                  $("#"+pfx+"_uploadingOverlay").css({display:'none'}); //immediately hide the uploading overlay - the fadeout will not complete because of the immediate form submission
                  if($("#"+pfx+"Type").val()=='gallery'){refreshOpenerOK=0;$("#keepOpen").val(1);$("#showAddedRow").val(1);}//for gallery image updates, KEEP the current record open after update or insert
                  uploadSetup(1);
					}
				}
			});
		}
	}).on('fileuploadfail', function (e, data) {
		alert('One or more uploads failed, please try again.'); 
		$.post("/_libs/file_upload_multi.php",{mfuDeleteAll:1,mfuID:$("#"+pfx+"ID").val()},function(){});
		resetMultiFileUpload(pfx,'fail'); 
		//alert($(data.context.children()[index]));
		//if(multiFileUploadsFailed!=1){alert('file upload failed, please try again');multiFileUploadsFailed=1;}
		//THIS DATA CONTEXT DEAL DOESN'T SEEM TO BE WORKING
		/*$.each(data.files, function (index, file) {
			var error = $('<span class="text-danger"/>').text('File upload failed.');
			$(data.context.children()[index]).append('<br>').append(error);
			//$(data.context.children()[index]).addClass('mfu_file_fail');
		});*/
	}).prop('disabled', !$.support.fileInput).parent().addClass($.support.fileInput ? undefined : 'disabled');
	
   if(reinit!=1){ //only set these configurations the first time through
      //hilight the dropzone
      $("#"+pfx+"_dropzone").on('dragover', function (e) {
         var dropZone = $("#"+pfx+"_dropzone"),
            timeout = window.dropZoneTimeout;
         if (!timeout) {
            dropZone.addClass('in');
         } else {
            clearTimeout(timeout);
         }
         var found = false,
            node = e.target;
         do {
            if (node === dropZone[0]) {
               found = true;
               break;
            }
            node = node.parentNode;
         } while (node != null);
         if (found) {
            dropZone.addClass('hover');
         } else {
            dropZone.removeClass('hover');
         }
         window.dropZoneTimeout = setTimeout(function () {
            window.dropZoneTimeout = null;
            dropZone.removeClass('in hover');
         }, 100);
      });
      
      //uploader reset
      $("#"+pfx+"_uploadCancel").on('click',function () {//console.log('cancel click');
         resetMultiFileUpload(pfx);
      });
   }
}

function setMultiFileUploadFormVars(pfx){//console.log('setMultiFileUploadFormVars, pfx: '+pfx);
	fm={ 
		mfuID: $("#"+pfx+"ID").val(),
		mfuType: $("#"+pfx+"Type").val(),
		mfuDir: $("#"+pfx+"Dir").val(),
		mfuTbl: $("#"+pfx+"Tbl").length>0?$("#"+pfx+"Tbl").val():"",
		mfuCol: $("#"+pfx+"Col").length>0?$("#"+pfx+"Col").val():"",
		mfuFormats: $("#"+pfx+"Formats").length>0?$("#"+pfx+"Formats").val():"",
		mfuEncrypt: $("#"+pfx+"Encrypt").length>0?$("#"+pfx+"Encrypt").val():"",
		mfuPostProcess: $("#"+pfx+"PostProcess").length>0?$("#"+pfx+"PostProcess").val():"",
		mfuOverwriteOK: $("#"+pfx+"OverwriteOK").length>0?$("#"+pfx+"OverwriteOK").val():"",
      mfuNoCompress: $("#"+pfx+"NoCompress").length>0?$("#"+pfx+"NoCompress").val():"",
      mfuAcctReq: $("#"+pfx+"AcctReq").length>0?$("#"+pfx+"AcctReq").val():0, //added for NFI archive
      mfuIgnore: $("#"+pfx+"Ignore").length>0?$("#"+pfx+"Ignore").val():0 //added for SMEI to remove errant image.png from MacOS clipboard
	}; //console.log(fm);
	$("#"+pfx+"_files").fileupload('option','formData',fm);
}

function resetMultiFileUpload(pfx,act){//console.log('resetMultiFileUpload for: '+pfx);
   if(typeof act == 'undefined'){act='';}
	multiFileUploadsFailed=0;
   if($("#"+pfx+"MultiFileUploadComplete").length>0){$("#"+pfx+"MultiFileUploadComplete").val('0');}
	$("#"+pfx+"_uploadFileList").html('');
   $("#"+pfx+"_uploadFileGrid").html(''); 
	$("#"+pfx+"_uploadFiles").css('display','none');
   $("#"+pfx+"_uploadTrigger").off('click',mfUploadStart); //NFI 1-17-24 - kill the submission trigger during reset to avoid cumulatively re-uploading previously selected files
	$("#"+pfx+"_files").fileupload('destroy').remove(); //need to completely remove and recreate the pfx_files upload input
	$("#"+pfx+"_select").html((pfx=='fbu'?'<div><div>':'')+'Select Files'+(pfx=='fbu'?'</div></div>':'')+'<input id="'+pfx+'_files" type="file" name="files[]" multiple>');
   if(typeof resetMultiFileUploadCustom =='function'){resetMultiFileUploadCustom(act);} //1-13-24 NFI portal
   initMultiFileUpload(pfx,1); //now re-initialize the new upload
	if(act=='fail'||act=='reset'){
      toggleMultiFileUploadOverlay(pfx,'hide',1,1);
   }
   if(act=='fail'){
      if($("#"+pfx+"Type").val()=='formbuilder'){fbMultiFileUploadPrep(2,'fail');} //if resetting after a failed upload, also reset other form parameters via the fbMultiFileUploadPrep function - form builder
      if($("#"+pfx+"Type").val()=='filearchive'){aruMultiFileUploadPrep(2,'fail');} //if resetting after a failed upload, also reset other form parameters via the aruMultiFileUploadPrep function - NFI archive
   }
}

function toggleMultiFileUploadOverlay(pfx,dir,prog,overlay){//console.log('toggleMultiFileUploadOverlay, pfx: '+pfx+', dir: '+dir+', prog: '+prog+', overlay: '+overlay);
	if(prog==1){
      $("#"+pfx+"_uploadCancel").css({display:(dir=='show'?'none':'')});
		$("#"+pfx+"_overallProgress").animate({opacity:dir,height:dir},300,'');
      if($("#"+pfx+"Type").val()=='formbuilder'){$("#"+pfx+"_inputs").css({visibility:(dir=='show'?'hidden':'visible')});}
      else{$("#"+pfx+"_inputs").animate({opacity:(dir=='show'?'hide':'show'),height:(dir=='show'?'hide':'show')},300,'');}
	}
	if(overlay==1 && $("#"+pfx+"_uploadingOverlay").length>0){
		if(dir=='show'){$("#"+pfx+"_uploadingOverlay").fadeIn(200);}
		if(dir=='hide'){$("#"+pfx+"_uploadingOverlay").fadeOut(200);}
      if($("#"+pfx+"Type").val()=='formbuilder'){
         if(dir=='show'){$("#"+pfx+"_uploadingFormCover").fadeIn(200);}
         if(dir=='hide'){$("#"+pfx+"_uploadingFormCover").fadeOut(200);}
      }
	}
}

function triggerMultiFileUpload(pfx){//console.log('triggerMultiFileUpload, pfx: '+pfx);
   setMultiFileUploadFormVars(pfx); //capture upload form variables just prior to upload via setMultiFileUploadFormVars() function
   toggleMultiFileUploadOverlay(pfx,'show',1,1);//console.log(data);
	$("#"+pfx+"_uploadTrigger").trigger('click');
}

function multiFileFileDelete(pfx,mfID){
	//alert($("#"+pfx+"FilePath_"+mfID).val());
	if(confirm('Are you sure you want to delete this file?')){
		mfFile=$("#"+pfx+"FilePath_"+mfID).val();
		nodeNm=multiFileGetInputNode(pfx);
		mfFiles=$(nodeNm).val().split('|');
		mfFilesNew=new Array();
		for(i=0;i<mfFiles.length;i++){
			if(mfFiles[i]!=mfFile){mfFilesNew.push(mfFiles[i]);}
		}
		$(nodeNm).val(mfFilesNew.join('|'));
		//alert($(nodeNm).val());
		$("#"+pfx+"FileDisp_"+mfID).remove();
		//remove file ### DONT RUN THIS HERE, SINCE THE REMOVAL COULD STILL BE CANCELED ###
		//$.get("/_libs/file_remove.php",{route:'fileSearch',checkFile:mfFile,pathPrefix:'',defFolders:1},function(content){});
      if($("#"+pfx+"Delete").length>0){ //4-14-25 - create a file deletion list if available for record processing scripts to use to actually delete files (starting with record_pop.php)
         dlt=$("#"+pfx+"Delete").val();
         $("#"+pfx+"Delete").val(dlt+(dlt!=''?'|':'')+mfFile); //console.log($("#"+pfx+"Delete").val());
      }
	}
}

function multiFileGetInputNode(pfx){
	switch($("#"+pfx+"Type").val()){
		case 'category': return "#cat_gallery_"+catOpenID; break;
      case 'formbuilder': 
      case 'filearchive': return "#"+pfx+"MultiFileUploads"; break;
		default: return $('#'+$("#"+pfx+"Col").val()).length>0?'#'+$("#"+pfx+"Col").val():'#db__'+$("#"+pfx+"Col").val(); break;
		//case 'gallery': return '#'+$("#"+pfx+"Col").val(); break;
		//default: return "#db__"+$("#"+pfx+"Col").val(); break;
	}
}











