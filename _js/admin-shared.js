
//admin javascript functions that are attached directly to BOTH panel_setup.php and record_pop.php scripts
//var noHTML5Media=1; //admin is not currently setup to display video and audio clips via HTML5 - need to incorporate overlay css, html and js from front-end
var inAdminCMS=1; //admin is not currently setup to display video and audio clips via HTML5 - need to incorporate overlay css, html and js from front-end
//var noHTML5Media=1;

//function to update uploads based database table with all current files in the specified folder
function scanUploadFolder(fl,tl,db){
	if(db!=1){
		//if this is just an uploads folder, there is no database, so simply refresh the screen to catch anything new in the current upload folder
		top.refreshPanel();
	}else{
		if(confirm("The directory /_uploads/"+fl+"/_source/ will be scanned, and any new files will be added to the "+tl+" database.")){
			$("#divTogTitle_scanOpts").html('Scanning Folder...');
			$.post("/_libs/panel_process.php",{route:'addFileRecords',folder:fl,table:fl,fileCol:'libfile_1'},
				function(data){ alert(data);
					$("#divTogTitle_scanOpts").html('Scan Upload Folder');
					if(data.indexOf('No')!=0){top.refreshPanel();}
				}
			);
		}
	}
}

//function to search and replace specified table and cell with specified content
function tblFindAndReplace(tbl,cl,pfx,csv,forceLower){
	if(typeof pfx=='undefined'){pfx='fr';}
	if(typeof csv=='undefined'){csv=0;}
	findVal=$("#"+pfx+"_find").val()?$("#"+pfx+"_find").val():$("#"+pfx+"_find_list").length>0?$("#"+pfx+"_find_list").val():"";
	if(findVal==""){alert("Please enter the content you would like to find.");$("#"+pfx+"_find").focus();return;}
	replaceVal=$("#"+pfx+"_replace").val();
	if(forceLower==1){findVal=findVal.toLowerCase(); replaceVal=replaceVal.toLowerCase();} //alert(findVal);
	//if(confirm("All instances of the found text will be replaced with the replacement text.")){
	$("#"+pfx+"_findReplaceBtnTxt").html('Processing...');
	$.post("/_libs/panel_process.php",{route:'findReplace',table:tbl,ckCol:cl,findTxt:findVal,replaceTxt:replaceVal,csvCol:csv},
		function(html){
			alert(html+" records have been updated.");$("#"+pfx+"_findReplaceBtnTxt").html('Submit');if(html!='0'){top.refreshPanel();}
		}
	);
	//}
}

function galleryBatchUpload(skipAlert){
	if(skipAlert!=1 && $("#db__title").length>0 && $("#db__title").val()==""){alert("Please enter a title for this gallery before batch uploading images."); $("#db__title").focus(); return;}	
	$('#multiUploadDiv').css('display','block'); //$('#inputsDispDiv').css('display','none'); /*$("#updateControlsDiv").css("display","none");*/
	$('#galleryBatchUploadShow').css('display','none');
	$('#galleryBatchUploadHide').css('display','inline');
	opener.checkPopSize();
}

function galleryBatchUploadDiscard(pfx){
	resetMultiFileUpload(pfx);
	$('#multiUploadDiv').css('display','none'); //$('#inputsDispDiv').css('display','block'); /*$('#updateControlsDiv').css('display','block');*/
	$('#galleryBatchUploadShow').css('display','inline');
	$('#galleryBatchUploadHide').css('display','none');
}

function removeAcctUpload(fname,fpath,rID){
	if(confirm("Are you sure you want to permanently delete\n"+fname+"?")){
		//remove file via ajax
		$.get("/_libs/file_remove.php",{route:'fileSearch',checkFile:fpath},function(html){$("#fRow"+rID).remove();});
	}
}