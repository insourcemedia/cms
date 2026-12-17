/*PROCESS FUNCTIONS*/

//variable to hold a reference to the row currently open for editing
var galOpenID=0;
var galCancelContent="";
var galCkInputs=new Array();
var galCkImages=new Array();
var galSetupScript="";

//function to retrieve a reference to the current table tow
function galGetTR(rID,retObj){
	tr=$("#gal_rID_"+rID).parent().parent();
	return retObj==1?tr:tr[0].rowIndex;
}


//function to check if there is any line currently open for editing and alert user to save or cancel the edit on that line
function galCheckOpenInput(){
	if(galOpenID!=0){
		//alert("Please click Save or Cancel on the input line you are currently editing.");
		//if(confirm("Save changes to the gallery item you are currently editing?")){
			return galSaveEditLine(galOpenID,1,0);
		//}else{
		//	return galCancelEditLine(galOpenID);
		//}
	}
	return true;
}

function galVarObject(rID){
	//alert('gal_items_'+rID+'='+$('#gal_items_'+rID).val());
	//create the variable holding object and add all input values - start with standard elements
	//rVars={rID:rID,rLn:$("#gal_order_"+rID).val(),rSp:$('#gal_oldOrder_'+rID).val(),rCt:($('#galTable tr').length-1)}
	rVars={rID:rID,rCt:($('#galTable tr').length-1)}
	if($("#gal_order_"+rID).length>0){rVars.rLn=$("#gal_order_"+rID).val();}
	if($("#gal_order_"+rID).length>0){rVars.rSp=$("#gal_oldOrder_"+rID).val();}
	
	//add unique elements for this gallery setup
	for(i=0;i<galCkInputs.length;i++){rVars[galCkInputs[i][0]]=$('#gal_'+galCkInputs[i][1]+'_'+rID).val();}
	//return the completed variable holding object
	return rVars;
}

function galUploadInput(rID,dir,imgType,btnClick){//console.log('galUploadInput, rID='+rID+', dir='+dir+', imgType='+imgType);
	if(imgType==null){ //console.log('galCkImages.length: '+galCkImages.length);
		for(i=0;i<galCkImages.length;i++){//console.log(galCkImages[i]);
			galUploadInput(rID,dir,galCkImages[i]);
		}
	}
	
	//create a reference to the file upload dialog, and create a new one if needed
	if(rID!=0){
		ckName='gal_'+imgType+'_'+rID+'__new';
		switch(dir){
			case 'show':
				if($("#"+ckName).length<=0){ //console.log('create new '+imgType+' input for '+ckName);
					$("#inputsDispDiv").append('<input type="file" name="'+ckName+'" id="'+ckName+'" onchange="galUploadSelected(\''+rID+'\',\''+imgType+'\');" size="1" style="width:90px;" />');
				}
				//find the relative position of the current row's upload TD and move the newly created upload input to show over that td
				divPos=$("#"+imgType+"UploadDiv_"+rID).position();
				//alert('top: '+Math.round(divPos.top)+', left: '+Math.round(divPos.left));
				$("#"+ckName).css({'display':'block','position':'absolute','top':Math.round(divPos.top),'left':Math.round(divPos.left)+10});
				//simulate clicking on the button if requested - CHECK OUT ALTERNATIVE WAYS OF HIDING THE UPLOAD BUTTON BEHIND CSS STYLING SO NO FAKE CLICK IS NEEDED
				if(btnClick==1){opener.doFakeClick(ckName,'popWin');}
			break;
			case 'move': //NOTE that here we DONT update the visibility, so if this input exists, but is currently invisible, moving it wont disturb the layout
				if($("#"+ckName).length>0){
					divPos=$("#"+imgType+"UploadDiv_"+rID).position();
					$("#"+ckName).css({'top':Math.round(divPos.top),'left':Math.round(divPos.left)+10});
				}
			break;
			case 'hide':
				if($("#"+ckName).length>0){$("#"+ckName).css({'display':'none'});}
			break;
			case 'remove':
				if($("#"+ckName).length>0){$("#"+ckName).remove();}
			break;
			/*case 'removeExisting':
				if($("#"+ckName).length>0){$("#"+ckName).remove();}
				$('#gal_'+imgType+'_'+rID).val('');
				$("#"+imgType+"UploadOpts_"+rID).html('');
			break;*/
		}
	}
}

function galUploadNew(rID,imgType,removeOld){//console.log('galUploadNew rID:'+rID+', imgType:'+imgType+', removeOld:'+removeOld);
	$("#gal_"+imgType+"_new_"+rID).css('display','none');
	if($("#imageUploadOpts_"+rID).length>0){$("#imageUploadOpts_"+rID).css('display','none');}
	$("#"+imgType+"UploadDiv_"+rID).html('');
	if(removeOld==1){$('#gal_'+imgType+'_'+rID).val('');}
	galUploadInput(rID,'show',imgType,1);
}

function galUploadSelected(rID,imgType){//console.log('galUploadSelected rID:'+rID+', imgType:'+imgType);
	//alert('imgType='+imgType);
	if(imgType==null){imgType="image";}
	//hide the file upload if one exists
	galUploadInput(rID,'hide',imgType);
	//set the new image variable to indicate new upload
	$("#gal_"+imgType+"_"+rID).val('New Upload');
	//get the filename (remove any path info)
	imgName=$('#gal_'+imgType+"_"+rID+'__new').val().split("/");
	imgName=imgName[imgName.length-1].split("\\");
	//show the new upload notice
	$("#"+imgType+"UploadDiv_"+rID).html('<span class="bodySmallGreen">New Upload:<br /><span style="font-weight:bold;">'+imgName[imgName.length-1]+'</span></span>');
}

function galUpdateOrderSelect(elem){//console.log('galUpdateOrderSelect, elem: '+elem+', elem val: '+$(elem).val()+', has class orderSelect: '+$(elem).hasClass('orderSelect'));
	//make sure this orderSelect has the correct number of lines
	rowCt=$('#galTable tr').length-1;
	if($("option:last",elem).val()!=rowCt){//console.log('update row count');
		$(elem).append($("<option></option>").attr("value",rowCt).text(rowCt));
	}
	//make sure the correct line is selected for this input as well
	curRow=$(elem).parent().parent();//console.log(curRow+', '+$(elem).val());
	$(elem).val(curRow[0].rowIndex);
}

function galChangeOrder(rID){//console.log('galChangeOrder, rID='+rID);
	//grab a reference to the current row
	curRow=galGetTR(rID,0);
	//grab a reference to the newly selected row - NOTE WE CONVERT THE SWAPROW VALUE TO NON-ZERO BASED
	swapRow=$("#gal_order_"+rID).val();
	//grab a reference to each affected row
	curRowObj=$("#galTable tr:eq("+curRow+")");
	//swap the rows HTML
	curRowHTML=curRowObj.html();
	//now remove the old row, and insert its contents into the swaprow position
	$("#galTable tr:eq("+(curRow)+")").remove();
	$("#galTable tr:eq("+(swapRow-1)+")").after('<tr'+(galOpenID==rID?' class="editRow"':'')+'>'+curRowHTML+'</tr>');
	//ripple update all order numbering select lists to reflect new row count
	$("#galTable .orderSelect").each(function(index){galUpdateOrderSelect(this);});
	galUploadInput(galOpenID,'move'); //update positioning on any open file upload input
}

/*LINE MANIPULATION FUNCTIONS*/

function galAddLine(step,data){//console.log('galAddLine, step='+step+', data='+data);
	switch(step){
		case 1:
			//default data to 'input' for routing in the ajax setup call below
			if(data==null){data='input';}
			//make sure we are clear to add a line
			if(!galCheckOpenInput()){return;}
			//add a new input line and make it the open row ID, then send this ID to the new row inputs
			//galOpenID='new_'+new Date().getTime();
			galOpenID=new Date().getTime();
			//clear the cancel content variable, since this is a new line and there is no previous content
			galCancelContent="";
			//create object to hold variables sent to the input script - NOTE that since length is zero based, this number will actually represent the row count WITH the new row inserted
			rVars={rID:galOpenID,rCt:$('#galTable tr').length,newRow:1};
			//if adding an existing estore item, setup its row ID here
			if(data=='estoreItem'){ galOpenID="";
				if($("#eStoreItemIDs").val()==""){alert("Please select an item");return false;}
				else if($("#gal_recIDCk_"+$("#eStoreItemIDs").val()).length>0){alert("This item has already been added");return false;}
				else{rVars.rRecID=$("#eStoreItemIDs").val();}
			}
			//now use ajax to retrieve a new input row from the form builder template & force window to scroll to bottom once new input row is loaded
			$.post("/_panels/admin/"+galSetupScript+"?route="+(data=='estoreItem'?"display":"input"),rVars,function(data){galAddLine(2,data);/*$('#galTable > tbody:last');*/});
		break;
		case 2:
			$('#galTable tr:last').after(data);
			//ripple update all order numbering select lists to reflect new row count
			$("#galTable .orderSelect").each(function(index){galUpdateOrderSelect(this);});
			//window.scrollTo(0,9999999);
			galUploadInput(galOpenID,'move'); //update positioning on any open file upload input
			//scroll the page to the bottom automatically
			$.scrollTo('#recordPopBottom',250,{easing:'easeInOutQuad'});
		break;
	}
}


function galRemoveLine(rID,noConfirm){//console.log('galRemoveLine, rID='+rID+', noConfirm='+noConfirm);
	//grab a reference to the row to remove
	rmRow=galGetTR(rID,0);
	if(noConfirm==1 || confirm('Are you sure you want to delete this item?')){
		//ripple update all order numbering select lists to reflect new row count - change the selected order number below this line
		$("#galTable .orderSelect").each(function(index){
			//first see if the current select list row is greater than the row we are removing
			tr=$(this).parent().parent();
			curRow=tr[0].rowIndex;
			if(curRow>rmRow){
				//de-increment this row's selection to compensate for the removed row - remember that selectedIndex is zero based
				//curIndex=$(this).attr('selectedIndex');
				//curIndex=$(this)[0].selectedIndex;
				curIndex=$(this).prop('selectedIndex');
				$(this).val(curIndex);
			}
			//remove the last option from the current order select list
			$("option:last",this).remove();
		});
		//finally ,remove the dead line - but record its gal_rID value for actual database deletion
		//if($("#gal_rID_"+rID).val().indexOf('new_')==-1){
			//alert('removing existing gal');
		//	$("#gal_deleted").val($("#gal_deleted").val()+($("#gal_deleted").val()!=""?",":"")+rID);
		//}
		$("#galTable tr:eq("+(rmRow)+")").remove();
		galUploadInput(rID,'remove'); //remove the file upload if one exists
		galUploadInput(galOpenID,'move'); //update positioning on any open file upload input
	}
}


function galEditLine(rID,step,html){//console.log('galEditLine, rID='+rID+', step='+step/*+', html='+html*/);
	//alert(rID+","+step+","+html);
	switch(step){
		case 1:
			//make sure we are clear to edit the current line
			if(!galCheckOpenInput()){return;}
			//set galOpenID to the current row ID
			galOpenID=rID;
			//get a reference to the open line OBJECT
			rowObj=galGetTR(rID,1);
			//place the current HTML for this row into the galCancelContent variable in case the edit is canceled
			galCancelContent=rowObj.html();
			//send input data to the line options script
			rVars=galVarObject(rID);
			$.post("/_panels/admin/"+galSetupScript+"?route=input",rVars,function(html){galEditLine(rID,2,html);});
		break;
		case 2:
			//grab a reference to the current row, and the options table cell
			rowObj=galGetTR(rID,1);
			//insert the edit HTML
			rowObj.html(html);
			//assign the new edit class
			rowObj.addClass("editRow");
			galUploadInput(galOpenID,'move'); //update positioning on any open file upload input
		break;
	}
}


function galSaveEditLine(rID,step,html){//console.log('galSaveEditLine, rID='+rID+', step='+step/*+', html='+html*/);
	switch(step){
		case 1:
			//continue if there is an open line to save AND it is the currently selected line
			if(galOpenID!=0 && galOpenID==rID){
				//send input data to the line display script
				rVars=galVarObject(rID);
				$.post("/_panels/admin/"+galSetupScript+"?route=display",rVars,function(html){galSaveEditLine(rID,2,html);});
			}
		break;
		case 2:
			//grab a reference to the current row object
			curRow=galGetTR(rID,0);//console.log('curRow: '+curRow);
			rowObj=$("#galTable tr:eq("+curRow+")");
			//insert the new HTML
			rowObj.html(html);
			//remove the edit class from this row
			rowObj.removeClass("editRow");
			//make sure the order select list is the correct length, since its possible a new row was added while this row was updating
			galUpdateOrderSelect($(".orderSelect",rowObj));
			//reset the galOpenID to 0 IF it still represents the current rID
			if(galOpenID==rID){galOpenID=0;}
			galUploadInput(rID,'hide'); //hide the file upload if one exists
			galUploadInput(galOpenID,'move'); //update positioning on any open file upload input
		break;
	}
	return true;
}


function galCancelEditLine(rID){//console.log('galCancelEditLine, rID='+rID);
	//continue if there is an open line to cancel
	if(galOpenID!=0){
		//if this is a new line, cancel will simply remove it
		if(galCancelContent==""){galRemoveLine(rID,1);galOpenID=0;return true;}
		//get a reference to the open line OBJECT
		rowObj=galGetTR(rID,1);
		//place the current HTML for this row into the galCancelContent variable in case the edit is canceled
		rowObj.html(galCancelContent.split('icon_editLg_over').join('icon_editLg_norm'));
		//reset the galOpenID to 0
		rowObj.removeClass("editRow");
		//verify that this line's order selection reflects its actual order in the input table
		galUpdateOrderSelect($("#galTable .orderSelect",rowObj));
		//clear the galOpenID variable
		galOpenID=0;
		galUploadInput(rID,'hide'); //hide the file upload if one exists
		galUploadInput(galOpenID,'move'); //update positioning on any open file upload input
	}
	return true;
}









