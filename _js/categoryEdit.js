/*PROCESS FUNCTIONS*/

//variable to hold a reference to the row currently open for editing
var catOpenID=0;
var catCancelContent="";
var catImages=0; //this variable may be updated by enclosing scripts if category images are used

//function to retrieve a reference to the current table tow
function catGetTR(rID,retObj){
	tr=$("#cat_rID_"+rID).parent().parent();
	return retObj==1?tr:tr[0].rowIndex;
}


//function to check if there is any line currently open for editing and alert user to save or cancel the edit on that line
function catCheckOpenInput(){
	if(catOpenID!=0){
		//alert("Please click Save or Cancel on the input line you are currently editing.");
		//if(confirm("Save changes to the category you are currently editing?")){
			return catSaveEditLine(catOpenID,1,0);
		//}else{
		//	return catCancelEditLine(catOpenID);
		//}
	}
	return true;
}

function catVarObject(rID){
	//alert('cat_items_'+rID+'='+$('#cat_items_'+rID).val());
	//create the variable holding object and add all input values
	rVars={rID:rID,rLn:$("#cat_order_"+rID).val(),rTl:$("#cat_title_"+rID).val(),rIt:$('#cat_items_'+rID).val(),rSp:$('#cat_oldOrder_'+rID).val(),rCt:($('#catTable tr').length-1),rPb:$('#cat_pub_'+rID).val()};
	//include category description if needed
	if($("#cat_desc_"+rID).length>0){
		rVars.rDs=$("#cat_desc_"+rID).val();
		rVars.showDesc=1;
	}
	//include category description if needed
	if($("#cat_desc2_"+rID).length>0){
		rVars.rDs2=$("#cat_desc2_"+rID).val();
		rVars.showDesc2=1;
	}
	//include toggle if needed
	if($("#cat_tog_"+rID).length>0){
		rVars.rTg=$("#cat_tog_"+rID).val();
		rVars.showToggle=1;
	}
	//include toggle if needed
	if($("#cat_tog2_"+rID).length>0){
		rVars.rTg2=$("#cat_tog2_"+rID).val();
		rVars.showToggle2=1;
	}
	//include field if needed
	if($("#cat_field_"+rID).length>0){
		rVars.rFd=$("#cat_field_"+rID).val();
		rVars.showField=1;
	}
	//include link if needed
	if($("#cat_lnk_"+rID).length>0){
		//rVars.rLk=$("#cat_lnk_"+rID).val();
		rVars.showLink=1;
	}
	//include image if needed
	if($("#gal_image_"+rID).length>0){
		rVars.rIm=$("#gal_image_"+rID).val();
		rVars.showImage=1;
	}
	//include image2 if needed
	if($("#gal_image2_"+rID).length>0){
		rVars.rIm=$("#gal_image2_"+rID).val();
		rVars.showImage2=1;
	}
	//include multi image if needed
	if($("#cat_gallery_"+rID).length>0){
		rVars.rGl=$("#cat_gallery_"+rID).val();
		rVars.showMultiImage=1;
	}
	//include subcat designation if needed
	if($("#cat_subcat_"+rID).length>0){//alert($("#cat_subcat_"+rID).val()); // attr(checked) CHANGED TO prop(checked) FOR JQUERY 1.7.1+ COMPATABILITY
		rVars.rSb=($("#cat_subcat_"+rID).attr('type')=='checkbox' && $("#cat_subcat_"+rID).prop('checked')==true) || ($("#cat_subcat_"+rID).attr('type')=='hidden' && $("#cat_subcat_"+rID).val()==1)?1:0;
		rVars.showSubcat=1;
	}
	//include non-nav if needed
	if($("#cat_nav_"+rID).length>0){
		rVars.rNv=$("#cat_nav_"+rID).val();
		rVars.showNonNav=1;
	}
	//include secondary cat items if needed
	if($("#cat_addlItems_"+rID).length>0){
		rVars.rIt2=$("#cat_addlItems_"+rID).val();
	}
	//return the completed variable holding object
	return rVars;
}

function catUpdateOrderSelect(elem){
	//make sure this orderSelect has the correct number of lines
	rowCt=$('#catTable tr').length-1;
	if($("option:last",elem).val()!=rowCt){
		$(elem).append($("<option></option>").attr("value",rowCt).text(rowCt));
	}
	//make sure the correct line is selected for this input as well
	curRow=$(elem).parent().parent();
	$(elem).val(curRow[0].rowIndex);
}

function catChangeOrder(rID){
	//grab a reference to the current row
	curRow=catGetTR(rID,0);
	//grab a reference to the newly selected row - NOTE WE CONVERT THE SWAPROW VALUE TO NON-ZERO BASED
	swapRow=$("#cat_order_"+rID).val();
	//grab a reference to each affected row
	curRowObj=$("#catTable tr:eq("+curRow+")");
	//swap the rows HTML
	curRowHTML=curRowObj.html();
	//now remove the old row, and insert its contents into the swaprow position
	$("#catTable tr:eq("+(curRow)+")").remove();
	$("#catTable tr:eq("+(swapRow-1)+")").after('<tr'+(catOpenID==rID?' class="editRow"':'')+'>'+curRowHTML+'</tr>');
	//ripple update all order numbering select lists to reflect new row count
	$(".orderSelect").each(function(index){catUpdateOrderSelect(this);});
	if(catImages==1){
		galUploadInput(catOpenID,'move','image'); //update positioning on any open file upload input
		galUploadInput(catOpenID,'move','image2'); //update positioning on any open file upload input
	}
}

function catPropToggle(rID,prop,def){
	//toggle the indicated value and update indicators
	if(typeof def=='undefined'){def=1;}
	propVal=parseInt($("#cat_"+prop+"_"+rID).val())>0?0:1;
	$("#cat_"+prop+"_"+rID).val(propVal);
	$("#cat_"+prop+"_txt_"+rID).removeClass('bodySmallRed bodySmallGreen').addClass(propVal==def?'bodySmallGreen':'bodySmallRed').html(propVal==1?'yes':'no');
	$newSrc=$("#cat_"+prop+"_img_"+rID).attr('src').replace((propVal==def?'Red':'Green'),(propVal==def?'Green':'Red'));
	$("#cat_"+prop+"_img_"+rID).attr('src',$newSrc);
	//alert($newSrc);
}

/*LINE MANIPULATION FUNCTIONS*/

function catAddLine(step,html){
	switch(step){
		case 1:
			//make sure we are clear to add a line
			if(!catCheckOpenInput()){return;}
			//add a new input line and make it the open row ID, then send this ID to the new row inputs
			catOpenID='new_'+new Date().getTime();
			//clear the cancel content variable, since this is a new line and there is no previous content
			catCancelContent="";
			//create object to hold variables sent to the input script - NOTE that since length is zero based, this number will actually represent the row count WITH the new row inserted
			rVars={rID:catOpenID,rCt:$('#catTable tr').length,newRow:1};
			//now use ajax to retrieve a new input row from the form builder template & force window to scroll to bottom once new input row is loaded
			$.post("/_panels/admin/_category_input.php?route=input",rVars,function(html){catAddLine(2,html);/*$('#catTable > tbody:last');*/});
		break;
		case 2:
			$('#catTable tr:last').after(html);
			//ripple update all order numbering select lists to reflect new row count
			$(".orderSelect").each(function(index){catUpdateOrderSelect(this);});
			if(catImages==1){
				galUploadInput(catOpenID,'move','image'); //update positioning on any open file upload input
				galUploadInput(catOpenID,'move','image2'); //update positioning on any open file upload input
			}
			//window.scrollTo(0,9999999);
		break;
	}
}


function catRemoveLine(rID,noConfirm){
	//grab a reference to the row to remove
	rmRow=catGetTR(rID,0);
	if(noConfirm==1 || confirm('Are you sure you want to delete this '+(typeof catTypeTitle=='undefined'?'category':catTypeTitle)+'?')){
		//ripple update all order numbering select lists to reflect new row count - change the selected order number below this line
		$(".orderSelect").each(function(index){
			//first see if the current select list row is greater than the row we are removing
			tr=$(this).parent().parent();
			curRow=tr[0].rowIndex;
			if(curRow>rmRow){
				//de-increment this row's selection to compensate for the removed row - remember that selectedIndex is zero based
				curIndex=$(this)[0].selectedIndex; //alert(curIndex);
				$(this).val(curIndex);
			}
			//remove the last option from the current order select list
			$("option:last",this).remove();
		});
		//finally ,remove the dead line - but record its cat_rID value for actual database deletion
		if($("#cat_rID_"+rID).val().indexOf('new_')==-1){
			//alert('removing existing cat');
			$("#cat_deleted").val($("#cat_deleted").val()+($("#cat_deleted").val()!=""?",":"")+rID);
		}
		$("#catTable tr:eq("+(rmRow)+")").remove();
		if(catImages==1){
			galUploadInput(rID,'remove'); //remove the file upload if one exists
			galUploadInput(catOpenID,'move','image'); //update positioning on any open file upload input
			galUploadInput(catOpenID,'move','image2'); //update positioning on any open file upload input
		}
	}
}


function catEditLine(rID,step,html){
	//alert(rID+","+step+","+html);
	switch(step){
		case 1:
			//make sure we are clear to edit the current line
			if(!catCheckOpenInput()){return;}
			//set catOpenID to the current row ID
			catOpenID=rID;
			//get a reference to the open line OBJECT
			rowObj=catGetTR(rID,1);
			//place the current HTML for this row into the catCancelContent variable in case the edit is canceled
			catCancelContent=rowObj.html();
			//send input data to the line options script
			rVars=catVarObject(rID);
			$.post("/_panels/admin/_category_input.php?route=input",rVars,function(html){catEditLine(rID,2,html);});
		break;
		case 2:
			//grab a reference to the current row, and the options table cell
			rowObj=catGetTR(rID,1);
			//insert the updated option HTML into this row
			rowObj.html(html);
			rowObj.addClass("editRow");
			if(catImages==1){
				galUploadInput(catOpenID,'move','image'); //update positioning on any open file upload input
				galUploadInput(catOpenID,'move','image2'); //update positioning on any open file upload input
			}
		break;
	}
}


function catSaveEditLine(rID,step,html){
	switch(step){
		case 1:
			//continue if there is an open line to save AND it is the currently selected line
			if(catOpenID!=0 && catOpenID==rID){ //alert($("#catImgTD"+rID+" #mfu_uploadFileList").html());
				//if there are any multi file uploads waiting to be processed, do that first - the upload script will return here after successful upload to complete the category item update
				if($("#catImgTD"+rID+" #mfu_uploadFileList").length>0 && $("#catImgTD"+rID+" #mfu_uploadFileList").html()!=""){
					triggerMultiFileUpload('mfu'); return false;
				}
				//send input data to the line display script
				rVars=catVarObject(rID);
				$.post("/_panels/admin/_category_input.php?route=display",rVars,function(html){catSaveEditLine(rID,2,html);});
			}
		break;
		case 2:
			//grab a reference to the current row object
			curRow=catGetTR(rID,0);
			rowObj=$("#catTable tr:eq("+curRow+")");
			//insert the new HTML
			rowObj.html(html);
			//remove the edit class from this row
			rowObj.removeClass("editRow");
			//make sure the order select list is the correct length, since its possible a new row was added while this row was updating
			catUpdateOrderSelect($(".orderSelect",rowObj));
			//reset the catOpenID to 0 IF it still represents the current rID
			if(catOpenID==rID){catOpenID=0;}
			if(catImages==1){
				galUploadInput(rID,'hide','image'); //hide the file upload if one exists
				galUploadInput(catOpenID,'move','image'); //update positioning on any open file upload input
				galUploadInput(rID,'hide','image2'); //hide the file upload if one exists
				galUploadInput(catOpenID,'move','image2'); //update positioning on any open file upload input
			}
		break;
	}
	return true;
}


function catCancelEditLine(rID){
	//continue if there is an open line to cancel
	if(catOpenID!=0){
		if(catImages==1){ //do this BEFORE removing the line below
			galUploadInput(rID,'hide','image'); //hide the file upload if one exists
			galUploadInput(catOpenID,'move','image'); //update positioning on any open file upload input
			galUploadInput(rID,'hide','image2'); //hide the file upload if one exists
			galUploadInput(catOpenID,'move','image2'); //update positioning on any open file upload input
		}
		//if this is a new line, cancel will simply remove it
		if(catCancelContent==""){catRemoveLine(rID,1);catOpenID=0;return true;}
		//get a reference to the open line OBJECT
		rowObj=catGetTR(rID,1);
		//place the current HTML for this row into the catCancelContent variable in case the edit is canceled
		rowObj.html(catCancelContent.split('icon_editLg_over').join('icon_editLg_norm'));
		//reset the catOpenID to 0
		rowObj.removeClass("editRow");
		//verify that this line's order selection reflects its actual order in the input table
		catUpdateOrderSelect($(".orderSelect",rowObj));
		//clear the catOpenID variable
		catOpenID=0;
		
	}
	return true;
}


function catSaveChanges(){
	//make sure we are clear to edit the current line
	if(!catCheckOpenInput()){return;}
	//if(confirm("Are you sure you want to save changes to your categories?")){
	$("#saveCatsBtn").html('<span style="color:#666;font-size:12px;">Saving Changes</span>');
	//top.bottomFrame.captureScrollTop();//this wont be correct since the height upon reopening will be determined before the categories div is reopened - so dont use it
	top.captureOpenDivs("navBottom");
	randomNum=Math.floor(Math.random()*1001);
	panelName=top.returnPanel();
	$("#tableForm").attr('action','/_libs/panel_setup.php?editPanel='+panelName+'&processCats=1&rand='+randomNum).trigger("submit");
}










