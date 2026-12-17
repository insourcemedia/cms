/*PROCESS FUNCTIONS*/

//variable to hold a reference to the row currently open for editing
var bulkOpenID=0;
var bulkCancelContent="";
var bulkCkInputs=new Array();
var bulkCkImages=new Array();
var bulkSetupScript="";

//function to retrieve a reference to the current table tow
function bulkGetTR(rID,retObj){
	tr=$("#bulk_rID_"+rID).parent().parent();
	return retObj==1?tr:tr[0].rowIndex;
}


//function to check if there is any line currently open for editing and alert user to save or cancel the edit on that line
function bulkCheckOpenInput(){
	if(bulkOpenID!=0){
		//alert("Please click Save or Cancel on the input line you are currently editing.");
		//if(confirm("Save changes to the bulkion item you are currently editing?")){
			return bulkSaveEditLine(bulkOpenID,1,0);
		//}else{
		//	return bulkCancelEditLine(bulkOpenID);
		//}
	}
	return true;
}

function bulkVarObject(rID){
	//alert('bulk_items_'+rID+'='+$('#bulk_items_'+rID).val());
	//create the variable holding object and add all input values - start with standard elements
	rVars={rID:rID,/*rLn:$("#bulk_order_"+rID).val(),rSp:$('#bulk_oldOrder_'+rID).val(),*/rCt:($('#bulkTable tr').length-1)}
	//add unique elements for this bulkion setup
	for(i=0;i<bulkCkInputs.length;i++){rVars[bulkCkInputs[i][0]]=$('#bulk_'+bulkCkInputs[i][1]+'_'+rID).val();}
	//return the completed variable holding object
	return rVars;
}

/*function bulkUpdateOrderSelect(elem){
	//make sure this orderSelect has the correct number of lines
	rowCt=$('#bulkTable tr').length-1;
	if($("bulkion:last",elem).val()!=rowCt){
		$(elem).append($("<option></option>").attr("value",rowCt).text(rowCt));
	}
	//make sure the correct line is selected for this input as well
	curRow=$(elem).parent().parent();
	$(elem).val(curRow[0].rowIndex);
}

function bulkChangeOrder(rID){
	//grab a reference to the current row
	curRow=bulkGetTR(rID,0);
	//grab a reference to the newly selected row - NOTE WE CONVERT THE SWAPROW VALUE TO NON-ZERO BASED
	swapRow=$("#bulk_order_"+rID).val();
	//grab a reference to each affected row
	curRowObj=$("#bulkTable tr:eq("+curRow+")");
	//swap the rows HTML
	curRowHTML=curRowObj.html();
	//now remove the old row, and insert its contents into the swaprow position
	$("#bulkTable tr:eq("+(curRow)+")").remove();
	$("#bulkTable tr:eq("+(swapRow-1)+")").after('<tr'+(bulkOpenID==rID?' class="editRow"':'')+'>'+curRowHTML+'</tr>');
	//ripple update all order numbering select lists to reflect new row count
	$(".orderSelect").each(function(index){bulkUpdateOrderSelect(this);});
	bulkUploadInput(bulkOpenID,'move'); //update positioning on any open file upload input
}*/

/*LINE MANIPULATION FUNCTIONS*/

function bulkAddLine(step,data){
	switch(step){
		case 1:
			//default data to 'input' for routing in the ajax setup call below
			if(data==null){data='input';}
			//make sure we are clear to add a line
			if(!bulkCheckOpenInput()){return;}
			//add a new input line and make it the open row ID, then send this ID to the new row inputs
			//bulkOpenID='new_'+new Date().getTime();
			bulkOpenID=new Date().getTime();
			//clear the cancel content variable, since this is a new line and there is no previous content
			bulkCancelContent="";
			//create object to hold variables sent to the input script - NOTE that since length is zero based, this number will actually represent the row count WITH the new row inserted
			rVars={rID:bulkOpenID,rCt:$('#bulkTable tr').length,newRow:1};
			//if adding an existing estore item, setup its row ID here
			//if(data=='estoreItem'){bulkOpenID="";if($("#eStoreItemIDs").val()==""){alert("please select an item");return false;}else{rVars.rRecID=$("#eStoreItemIDs").val();}}
			//now use ajax to retrieve a new input row from the form builder template & force window to scroll to bottom once new input row is loaded
			//$.post("/_panels/admin/"+bulkSetupScript+"?route="+(data=='estoreItem'?"display":"input"),rVars,function(data){bulkAddLine(2,data);/*$('#bulkTable > tbody:last');*/});
			$.post("/_panels/admin/"+bulkSetupScript+"?route=input",rVars,function(data){bulkAddLine(2,data);});
		break;
		case 2:
			$('#bulkTable tr:last').after(data);
			//ripple update all order numbering select lists to reflect new row count
			//$(".orderSelect").each(function(index){bulkUpdateOrderSelect(this);});
			//window.scrollTo(0,9999999);
			//bulkUploadInput(bulkOpenID,'move'); //update positioning on any open file upload input
			//scroll the page to the bottom automatically
			//$.scrollTo('#recordPopBottom',250,{easing:'easeInOutQuad'});
		break;
	}
}


function bulkRemoveLine(rID,noConfirm){
	//grab a reference to the row to remove
	rmRow=bulkGetTR(rID,0);
	if(noConfirm==1 || confirm('Are you sure you want to delete this discount?')){
		/*//ripple update all order numbering select lists to reflect new row count - change the selected order number below this line
		$(".orderSelect").each(function(index){
			//first see if the current select list row is greater than the row we are removing
			tr=$(this).parent().parent();
			curRow=tr[0].rowIndex;
			if(curRow>rmRow){
				//de-increment this row's selection to compensate for the removed row - remember that selectedIndex is zero based
				curIndex=$(this).attr('selectedIndex');
				$(this).val(curIndex);
			}
			//remove the last bulkion from the current order select list
			$("option:last",this).remove();
		});*/
		//finally ,remove the dead line - but record its bulk_rID value for actual database deletion
		//if($("#bulk_rID_"+rID).val().indexOf('new_')==-1){
			//alert('removing existing bulkion');
		//	$("#bulk_deleted").val($("#bulk_deleted").val()+($("#bulk_deleted").val()!=""?",":"")+rID);
		//}
		$("#bulkTable tr:eq("+(rmRow)+")").remove();
		//bulkUploadInput(rID,'remove'); //remove the file upload if one exists
		//bulkUploadInput(bulkOpenID,'move'); //update positioning on any open file upload input
	}
}


function bulkEditLine(rID,step,html){
	//alert(rID+","+step+","+html);
	switch(step){
		case 1:
			//make sure we are clear to edit the current line
			if(!bulkCheckOpenInput()){return;}
			//set bulkOpenID to the current row ID
			bulkOpenID=rID;
			//get a reference to the open line OBJECT
			rowObj=bulkGetTR(rID,1);
			//place the current HTML for this row into the bulkCancelContent variable in case the edit is canceled
			bulkCancelContent=rowObj.html();
			//send input data to the line bulkions script
			rVars=bulkVarObject(rID);
			$.post("/_panels/admin/"+bulkSetupScript+"?route=input",rVars,function(html){bulkEditLine(rID,2,html);});
		break;
		case 2:
			//grab a reference to the current row, and the bulkions table cell
			rowObj=bulkGetTR(rID,1);
			//insert the edit HTML
			rowObj.html(html);
			//assign the new edit class
			rowObj.addClass("editRow");
			//bulkUploadInput(bulkOpenID,'move'); //update positioning on any open file upload input
		break;
	}
}


function bulkSaveEditLine(rID,step,html){
	switch(step){
		case 1:
			//continue if there is an open line to save AND it is the currently selected line
			if(bulkOpenID!=0 && bulkOpenID==rID){
				//send input data to the line display script
				rVars=bulkVarObject(rID);
				$.post("/_panels/admin/"+bulkSetupScript+"?route=display",rVars,function(html){bulkSaveEditLine(rID,2,html);});
			}
		break;
		case 2:
			//grab a reference to the current row object
			curRow=bulkGetTR(rID,0);
			rowObj=$("#bulkTable tr:eq("+curRow+")");
			//insert the new HTML
			rowObj.html(html);
			//remove the edit class from this row
			rowObj.removeClass("editRow");
			//make sure the order select list is the correct length, since its possible a new row was added while this row was updating
			//bulkUpdateOrderSelect($(".orderSelect",rowObj));
			//reset the bulkOpenID to 0 IF it still represents the current rID
			if(bulkOpenID==rID){bulkOpenID=0;}
			//bulkUploadInput(rID,'hide'); //hide the file upload if one exists
			//bulkUploadInput(bulkOpenID,'move'); //update positioning on any open file upload input
		break;
	}
	return true;
}


function bulkCancelEditLine(rID){
	//continue if there is an open line to cancel
	if(bulkOpenID!=0){
		//if this is a new line, cancel will simply remove it
		if(bulkCancelContent==""){bulkRemoveLine(rID,1);bulkOpenID=0;return true;}
		//get a reference to the open line OBJECT
		rowObj=bulkGetTR(rID,1);
		//place the current HTML for this row into the bulkCancelContent variable in case the edit is canceled
		rowObj.html(bulkCancelContent.split('icon_editLg_over').join('icon_editLg_norm'));
		//reset the bulkOpenID to 0
		rowObj.removeClass("editRow");
		//verify that this line's order selection reflects its actual order in the input table
		//bulkUpdateOrderSelect($(".orderSelect",rowObj));
		//clear the bulkOpenID variable
		bulkOpenID=0;
		//bulkUploadInput(rID,'hide'); //hide the file upload if one exists
		//bulkUploadInput(bulkOpenID,'move'); //update positioning on any open file upload input
	}
	return true;
}









