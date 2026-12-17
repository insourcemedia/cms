/*PROCESS FUNCTIONS*/
/********************************
 * 
 * REPLACED BY sharedTableBuilderOpts.js SCRIPT ON 8/29/21 - THIS SCRIPT IS NO LONGER USED
 * 
 */


//variable to hold a reference to the row currently open for editing
var optOpenID=0;
var optCancelContent="";
var optCkInputs=new Array();
var optCkImages=new Array();
var optSetupScript="";

//function to retrieve a reference to the current table tow
function optGetTR(rID,retObj){
	tr=$("#opt_rID_"+rID).parent().parent();
	return retObj==1?tr:tr[0].rowIndex;
}


//function to check if there is any line currently open for editing and alert user to save or cancel the edit on that line
function optCheckOpenInput(){
	if(optOpenID!=0){
		//alert("Please click Save or Cancel on the input line you are currently editing.");
		//if(confirm("Save changes to the option item you are currently editing?")){
			return optSaveEditLine(optOpenID,1,0);
		//}else{
		//	return optCancelEditLine(optOpenID);
		//}
	}
	return true;
}

function optVarObject(rID){
	//alert('opt_items_'+rID+'='+$('#opt_items_'+rID).val());
	//create the variable holding object and add all input values - start with standard elements
	rVars={rID:rID,rLn:$("#opt_order_"+rID).val(),rSp:$('#opt_oldOrder_'+rID).val(),rCt:($('#optTable tr').length-1)}
	//add unique elements for this option setup
	for(i=0;i<optCkInputs.length;i++){rVars[optCkInputs[i][0]]=$('#opt_'+optCkInputs[i][1]+'_'+rID).val();}
	//return the completed variable holding object
	return rVars;
}
function optUploadInput(rID,dir,imgType,btnClick){
	/*if(imgType==null){
		for(i=0;i<optCkImages.length;i++){
			optUploadInput(rID,dir,optCkImages[i]);
		}
	}
	//alert('optUploadInput, rID='+rID+', dir='+dir+', imgType='+imgType);
	//create a reference to the file upload dialog, and create a new one if needed
	if(rID!=0){
		ckName='opt_'+imgType+'_'+rID+'__new';
		switch(dir){
			case 'show':
				if($("#"+ckName).length<=0){
					//alert('create new '+imgType+' input');
					$("#inputsDispDiv").append('<input type="file" name="'+ckName+'" id="'+ckName+'" onchange="optUploadSelected(\''+rID+'\',\''+imgType+'\');" size="1" style="width:80px;" />');
				}
				//find the relative position of the current row's upload TD and move the newly created upload input to show over that td
				divPos=$("#"+imgType+"UploadDiv_"+rID).position();
				//alert('top: '+Math.round(divPos.top)+', left: '+Math.round(divPos.left));
				$("#"+ckName).css({'display':'block','position':'absolute','top':Math.round(divPos.top),'left':Math.round(divPos.left)+10});
				//simulate clicking on the button if requested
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
			//case 'removeExisting':
			//	if($("#"+ckName).length>0){$("#"+ckName).remove();}
			//	$('#opt_'+imgType+'_'+rID).val('');
			//	$("#"+imgType+"UploadOpts_"+rID).html('');
			//break;
		}
	}*/
}

function optUploadNew(rID,imgType,removeOld){
	$("#opt_"+imgType+"_new_"+rID).css('display','none');
	$("#"+imgType+"UploadDiv_"+rID).html('');
	if(removeOld==1){$('#opt_'+imgType+'_'+rID).val('');}
	optUploadInput(rID,'show',imgType,1);
}

function optUploadSelected(rID,imgType){
	//alert('imgType='+imgType);
	if(imgType==null){imgType="image";}
	//hide the file upload if one exists
	optUploadInput(rID,'hide',imgType);
	//set the new image variable to indicate new upload
	$("#opt_"+imgType+"_"+rID).val('New Upload');
	//get the filename (remove any path info)
	imgName=$('#opt_'+imgType+"_"+rID+'__new').val().split("/");
	imgName=imgName[imgName.length-1].split("\\");
	//show the new upload notice
	$("#"+imgType+"UploadDiv_"+rID).html('<span class="bodySmallGreen">New Upload:<br /><span style="font-weight:bold;">'+imgName[imgName.length-1]+'</span></span>');
}

function optUpdateOrderSelect(elem){
	//make sure this orderSelect has the correct number of lines
	rowCt=$('#optTable tr').length-1;
	if($("option:last",elem).val()!=rowCt){
		$(elem).append($("<option></option>").attr("value",rowCt).text(rowCt));
	}
	//make sure the correct line is selected for this input as well
	curRow=$(elem).parent().parent();
	$(elem).val(curRow[0].rowIndex);
}

function optChangeOrder(rID){
	//grab a reference to the current row
	curRow=optGetTR(rID,0);
	//grab a reference to the newly selected row - NOTE WE CONVERT THE SWAPROW VALUE TO NON-ZERO BASED
	swapRow=$("#opt_order_"+rID).val();
	//grab a reference to each affected row
	curRowObj=$("#optTable tr:eq("+curRow+")");
	//swap the rows HTML
	curRowHTML=curRowObj.html();
	//now remove the old row, and insert its contents into the swaprow position
	$("#optTable tr:eq("+(curRow)+")").remove();
	$("#optTable tr:eq("+(swapRow-1)+")").after('<tr'+(optOpenID==rID?' class="editRow"':'')+'>'+curRowHTML+'</tr>');
	//ripple update all order numbering select lists to reflect new row count
	$("#optTable .orderSelect").each(function(index){optUpdateOrderSelect(this);});
	optUploadInput(optOpenID,'move'); //update positioning on any open file upload input
}

/*LINE MANIPULATION FUNCTIONS*/

function optAddLine(step,data){
	switch(step){
		case 1:
			//default data to 'input' for routing in the ajax setup call below
			if(data==null){data='input';}
			//make sure we are clear to add a line
			if(!optCheckOpenInput()){return;}
			//add a new input line and make it the open row ID, then send this ID to the new row inputs
			//optOpenID='new_'+new Date().getTime();
			optOpenID=new Date().getTime();
			//clear the cancel content variable, since this is a new line and there is no previous content
			optCancelContent="";
			//create object to hold variables sent to the input script - NOTE that since length is zero based, this number will actually represent the row count WITH the new row inserted
			rVars={rID:optOpenID,rCt:$('#optTable tr').length,newRow:1};
			//if adding an existing estore item, setup its row ID here
			if(data=='estoreItem'){optOpenID="";if($("#eStoreItemIDs").val()==""){alert("please select an item");return false;}else{rVars.rRecID=$("#eStoreItemIDs").val();}}
			//now use ajax to retrieve a new input row from the form builder template & force window to scroll to bottom once new input row is loaded
			$.post("/_panels/admin/"+optSetupScript+"?route="+(data=='estoreItem'?"display":"input"),rVars,function(data){optAddLine(2,data);/*$('#optTable > tbody:last');*/});
		break;
		case 2:
			$('#optTable tr:last').after(data);
			//ripple update all order numbering select lists to reflect new row count
			$("#optTable .orderSelect").each(function(index){optUpdateOrderSelect(this);});
			//window.scrollTo(0,9999999);
			optUploadInput(optOpenID,'move'); //update positioning on any open file upload input
			//scroll the page to the bottom automatically
			//$.scrollTo('#recordPopBottom',250,{easing:'easeInOutQuad'});
		break;
	}
}


function optRemoveLine(rID,noConfirm){
	//grab a reference to the row to remove
	rmRow=optGetTR(rID,0);
	if(noConfirm==1 || confirm('Are you sure you want to delete this option?')){
		//ripple update all order numbering select lists to reflect new row count - change the selected order number below this line
		$("#optTable .orderSelect").each(function(index){
			//first see if the current select list row is greater than the row we are removing
			tr=$(this).parent().parent();
			curRow=tr[0].rowIndex;
			if(curRow>rmRow){
				//de-increment this row's selection to compensate for the removed row - remember that selectedIndex is zero based
				//curIndex=$(this).attr('selectedIndex');
				//curIndex=$(this)[0].selectedIndex;
				curIndex=$(this).prop('selectedIndex'); //alert(curIndex);
				$(this).val(curIndex);
			}
			//remove the last option from the current order select list
			$("option:last",this).remove();
		});
		//finally ,remove the dead line - but record its opt_rID value for actual database deletion
		//if($("#opt_rID_"+rID).val().indexOf('new_')==-1){
			//alert('removing existing option');
		//	$("#opt_deleted").val($("#opt_deleted").val()+($("#opt_deleted").val()!=""?",":"")+rID);
		//}
		$("#optTable tr:eq("+(rmRow)+")").remove();
		optUploadInput(rID,'remove'); //remove the file upload if one exists
		optUploadInput(optOpenID,'move'); //update positioning on any open file upload input
	}
}


function optEditLine(rID,step,html){
	//alert(rID+","+step+","+html);
	switch(step){
		case 1:
			//make sure we are clear to edit the current line
			if(!optCheckOpenInput()){return;}
			//set optOpenID to the current row ID
			optOpenID=rID;
			//get a reference to the open line OBJECT
			rowObj=optGetTR(rID,1);
			//place the current HTML for this row into the optCancelContent variable in case the edit is canceled
			optCancelContent=rowObj.html();
			//send input data to the line options script
			rVars=optVarObject(rID);
			$.post("/_panels/admin/"+optSetupScript+"?route=input",rVars,function(html){optEditLine(rID,2,html);});
		break;
		case 2:
			//grab a reference to the current row, and the options table cell
			rowObj=optGetTR(rID,1);
			//insert the edit HTML
			rowObj.html(html);
			//assign the new edit class
			rowObj.addClass("editRow");
			optUploadInput(optOpenID,'move'); //update positioning on any open file upload input
		break;
	}
}


function optSaveEditLine(rID,step,html){
	switch(step){
		case 1:
			//continue if there is an open line to save AND it is the currently selected line
			if(optOpenID!=0 && optOpenID==rID){
				//send input data to the line display script
				rVars=optVarObject(rID);
				$.post("/_panels/admin/"+optSetupScript+"?route=display",rVars,function(html){optSaveEditLine(rID,2,html);});
			}
		break;
		case 2:
			//grab a reference to the current row object
			curRow=optGetTR(rID,0);
			rowObj=$("#optTable tr:eq("+curRow+")");
			//insert the new HTML
			rowObj.html(html);
			//remove the edit class from this row
			rowObj.removeClass("editRow");
			//make sure the order select list is the correct length, since its possible a new row was added while this row was updating
			optUpdateOrderSelect($("#optTable .orderSelect",rowObj));
			//reset the optOpenID to 0 IF it still represents the current rID
			if(optOpenID==rID){optOpenID=0;}
			optUploadInput(rID,'hide'); //hide the file upload if one exists
			optUploadInput(optOpenID,'move'); //update positioning on any open file upload input
		break;
	}
	return true;
}


function optCancelEditLine(rID){
	//continue if there is an open line to cancel
	if(optOpenID!=0){
		//if this is a new line, cancel will simply remove it
		if(optCancelContent==""){optRemoveLine(rID,1);optOpenID=0;return true;}
		//get a reference to the open line OBJECT
		rowObj=optGetTR(rID,1);
		//place the current HTML for this row into the optCancelContent variable in case the edit is canceled
		rowObj.html(optCancelContent.split('icon_editLg_over').join('icon_editLg_norm'));
		//reset the optOpenID to 0
		rowObj.removeClass("editRow");
		//verify that this line's order selection reflects its actual order in the input table
		optUpdateOrderSelect($("#optTable .orderSelect",rowObj));
		//clear the optOpenID variable
		optOpenID=0;
		optUploadInput(rID,'hide'); //hide the file upload if one exists
		optUploadInput(optOpenID,'move'); //update positioning on any open file upload input
	}
	return true;
}









