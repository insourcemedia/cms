/*PROCESS FUNCTIONS*/

//variable to hold a reference to the row currently open for editing
var optSetup=new Object();

//function to add setup object properties for the current input options
function optSetupAddObject(optInputs,optFiles,optScript,optAutoScrollWindow,optDeleteNoConfirm,optReturnNewLine){
	this.openID=0;
	this.cancelContent="";
	this.ckInputs=optInputs;
	this.ckFiles=optFiles;
	this.setupScript=optScript;
	this.autoScrollWindow=optAutoScrollWindow;
	this.noConfirm=optDeleteNoConfirm;
	this.returnNewLine=optReturnNewLine;
	
	//if using return key to add new lines, prevent return key from submitting this form
	if(optReturnNewLine==1){
		$(window).keydown(function(event){
			if(event.keyCode == 13) {
			  event.preventDefault();
			  return false;
			}
		});
	}
}

//function to add return key function to specified inputs
function optReturnAddLineSetup(opt){
	//add return key function to specified inputs within current opt group
	$('.returnAddLine').each(function(){//alert($(this).attr('id'));
		curOpt=$(this).attr('id').split('_')[0];//alert('curOpt='+curOpt);
		if(curOpt==opt){//alert('add keyup');			  
			$(this).keyup(function(event){
				var keycode=(event.keyCode?event.keyCode:event.which);
				if(keycode=='13'){
					optAddLine(opt,1); //alert('You pressed return'); 
					//event.stopPropagation();
				}
			});
		}
	});
}

//function to retrieve a reference to the current table tow
function optGetTR(opt,rID,retObj){
	tr=$("#"+opt+"_rID_"+rID).parent().parent();
	return retObj==1?tr:tr[0].rowIndex;
}

//function to check if there is any line currently open for editing and alert user to save or cancel the edit on that line
function optCheckOpenInput(opt){
	if(optSetup[opt].openID!=0){
		//alert("Please click Save or Cancel on the input line you are currently editing.");
		//if(confirm("Save changes to the option item you are currently editing?")){
			return optSaveEditLine(opt,optSetup[opt].openID,1,0);
		//}else{
		//	return optCancelEditLine(opt,optSetup[opt].openID);
		//}
	}
	return true;
}

function optVarObject(opt,rID,retType){
	//alert('opt_items_'+rID+'='+$('#opt_items_'+rID).val());
	//create the variable holding object and add all input values - start with standard elements
	rVars={rID:rID,rLn:$("#"+opt+"_order_"+rID).val(),rSp:$("#"+opt+"_oldOrder_"+rID).val(),rCt:($("#"+opt+"Table > tbody > tr").length-1)}
	if(retType!='basic'){//if basic argument was sent, only return the basic row data, otherwise fully populate here
		//add unique elements for this option setup
		for(i=0;i<optSetup[opt].ckInputs.length;i++){
			//first check for radio input
			optRef=opt+"_"+optSetup[opt].ckInputs[i][1]+'_'+rID;
			if($("input[name='"+optRef+"']").length>0 && $("input[name='"+optRef+"']").attr('type')=='radio'){
				rVars[optSetup[opt].ckInputs[i][0]]=$("input[name='"+optRef+"']:checked").val();
			//next check for an action select input, which will be split between 2 values
			}else if($("#"+optRef+'_select').length>0){
				if($("#"+optRef+'_select').val()){
					optSelVal=$("#"+optRef+'_select').val();
					rVars[optSetup[opt].ckInputs[i][0]]=optSelVal+'|'+$("#"+optRef+'_'+optSelVal).val();
				}
			}else{
				if($("#"+optRef).length>0){ //make sure the requested input option exists
					if(retType!='noEditOnly' || $("#"+optRef).hasClass('noEditItem')){ //only return non editable input values if requested
						switch($("#"+optRef).attr('type')){
							case 'checkbox': rVars[optSetup[opt].ckInputs[i][0]]=$("#"+optRef).prop('checked')?1:0; break;
							default: rVars[optSetup[opt].ckInputs[i][0]]=$("#"+optRef).val(); break;
						}
					}
				}
			}
			//if this particular input also controls sub inputs, gather all sub input data here - NOTE - this REQUIRES THE CURRENT VALUE TO BE NUMERIC - added for MAS surveys 4/5/20
			if($("#"+optRef).length>0 && optSetup[opt].ckInputs[i][2] && Array.isArray(optSetup[opt].ckInputs[i][2])){
				ipCt=parseInt($("#"+optRef).val());
				for(i2=1;i2<=ipCt;i2++){
					for(i3 in optSetup[opt].ckInputs[i][2]){ //console.log(optSetup[opt].ckInputs[i][2][i3]);
						rKey=optSetup[opt].ckInputs[i][2][i3]+'_'+i2; //console.log(rKey+' - '+opt+"_"+rKey+'_'+rID+' - '+$('#'+opt+"_"+rKey+'_'+rID).val());
						rVars[rKey]=$('#'+opt+"_"+rKey+'_'+rID).val();
					}
				}
			}
		}
	}
	//return the completed variable holding object
	return rVars;
}

function optUploadInput(opt,rID,dir,flType,btnClick,btnTitle){//alert('optUploadInput');//alert('flType='+flType);
	if(flType==undefined){
		for(i=0;i<optSetup[opt].ckFiles.length;i++){//alert(optSetup[opt].ckFiles[i]);
			optUploadInput(opt,rID,dir,optSetup[opt].ckFiles[i]);
		}
	}
	//alert('optUploadInput, opt='+opt+', rID='+rID+', dir='+dir+', flType='+flType+', btnClick='+btnClick);
	//create a reference to the file upload dialog, and create a new one if needed
	if(rID!=0){//alert($("#"+opt+"_"+flType+'_'+rID).val());
		ckName=opt+'_'+flType+'_'+rID+'__new';//alert(ckName);
		switch(dir){
			case 'show': //alert('show');
				if($("#"+ckName).length<=0){
					//alert('create new '+flType+' input');
					//$("#"+opt+"InputsDispDiv").append('<input type="file" name="'+ckName+'" id="'+ckName+'" onchange="optUploadSelected(\''+opt+'\',\''+rID+'\',\''+flType+'\');" size="1" style="width:80px;" />');
					$("#"+flType+"UploadDiv_"+rID,"#"+opt+"InputsDispDiv").
					append('<div class="optFileSelect cssBtn cssBtnExtraPad" id="'+ckName+'_btn">Select '+(btnTitle?btnTitle:flType.charAt(0).toUpperCase()+flType.slice(1))+'<input type="file" name="'+ckName+'" id="'+ckName+'" onchange="optUploadSelected(\''+opt+'\',\''+rID+'\',\''+flType+'\');" /></div>');
				}else if($("#"+ckName+'_btn').parent().attr('id')==opt+"InputsDispDiv"){//alert('doc parent');
					$("#"+ckName+'_btn').appendTo($("#"+flType+"UploadDiv_"+rID,"#"+opt+"InputsDispDiv"));
				}
				$("#"+ckName+'_btn').css({'display':'inline-block'});
				if(btnClick==1){opener.doFakeClick(ckName,'popWin');}
			break;
			case 'move': //NOTE that here we DONT update the visibility, so if this input exists, but is currently invisible, moving it wont disturb the layout
				/*if($("#"+ckName).length>0){
					divPos=$("#"+flType+"UploadDiv_"+rID).position();
					$("#"+ckName).css({'top':Math.round(divPos.top),'left':Math.round(divPos.left)+10});
				}*/
			break;
			case 'cancel': //if canceling an edit, but a new file has already been selected, the new file will be used unless the entire record edit is aborted
				//NOTE that if the pre-cancel content did NOT have a new upload, the previously uploaded file will be used, as the previous content will have been reloaded now, and the val() will NOT be 'New Upload'
				//however, if a new upload was previously selected, and now another new upload was selected to replace it in the same record, then the upload input will retain the newly selected upload file - even if the line update was canceled
				if($("#"+opt+"_"+flType+'_'+rID).val()=="New Upload"){optUploadSelected(opt,rID,flType);break;}
			//break;
			case 'hide': //alert('hide');
				//if($("#"+ckName).length>0){$("#"+ckName).css({'display':'none'});}
				if($("#"+ckName+'_btn').length>0){
					$("#"+ckName+'_btn').css({'display':'none'}).appendTo($("#"+opt+"InputsDispDiv"));
					
				}
			break;
			case 'remove':
				//if($("#"+ckName).length>0){$("#"+ckName).remove();}
				if($("#"+ckName+'_btn').length>0){$("#"+ckName+'_btn').remove();}
			break;
			//case 'removeExisting':
			//	if($("#"+ckName).length>0){$("#"+ckName).remove();}
			//	$('#opt_'+flType+'_'+rID).val('');
			//	$("#"+flType+"UploadOpts_"+rID).html('');
			//break;
		}
	}
}

function optUploadNew(opt,rID,flType,removeOld){
	$("#"+opt+"_"+flType+"_new_"+rID).css('display','none');
	//if($("#imageUploadOpts_"+rID).length>0){$("#imageUploadOpts_"+rID).css('display','none');}
	$("#"+flType+"UploadDiv_"+rID).html('');
	if(removeOld==1){$("#"+opt+"_"+flType+'_'+rID).val('');}
	optUploadInput(opt,rID,'show',flType,1);
}

function optUploadSelected(opt,rID,flType){//alert('optUploadSelected');
	//alert('flType='+flType);
	if(flType==null){flType="file";}
	//hide the file upload if one exists
	optUploadInput(opt,rID,'hide',flType);
	//set the new image variable to indicate new upload
	$("#"+opt+"_"+flType+"_"+rID).val('New Upload');
	//get the filename (remove any path info)
	//alert($("#"+opt+"_"+flType+"_"+rID+'__new').val());
	fileName=$("#"+opt+"_"+flType+"_"+rID+'__new').val().split("/");
	fileName=fileName[fileName.length-1].split("\\");
	//show the new upload notice
	$("#"+flType+"UploadDiv_"+rID,"#"+opt+"InputsDispDiv").html('<span class="bodySmallGreen">New Upload:<br /><span style="font-weight:bold;">'+fileName[fileName.length-1]+'</span></span>');
}

function optUpdateOrderSelect(opt,elem){
	//make sure an order select is available for this data set
	if($("option:last",elem).val()!=undefined){//alert('order available');
		//make sure this orderSelect has the correct number of lines
		rowCt=$('#'+opt+'Table > tbody > tr').length-1;
		if($("option:last",elem).val()!=rowCt){
			$(elem).append($("<option></option>").attr("value",rowCt).text(rowCt));
		}
		//make sure the correct line is selected for this input as well
		curRow=$(elem).parent().parent(); //alert(curRow[0]);
		$(elem).val(curRow[0].rowIndex);
	}
}

function optChangeOrder(opt,rID){
	//grab a reference to the current row
	curRow=optGetTR(opt,rID,0);
	//grab a reference to the newly selected row - NOTE WE CONVERT THE SWAPROW VALUE TO NON-ZERO BASED
	swapRow=$("#"+opt+"_order_"+rID).val(); //console.log("#"+opt+"_order_"+rID+" - "+swapRow);
	//grab a reference to each affected row
	curRowObj=$("#"+opt+"Table > tbody > tr:eq("+curRow+")");
	//swap the rows HTML
	curRowHTML=curRowObj.html(); //console.log(opt+', '+curRow+', '+swapRow); //console.log(curRowHTML);
	//now remove the old row, and insert its contents into the swaprow position
	$("#"+opt+"Table > tbody > tr:eq("+(curRow)+")").remove();
	$("#"+opt+"Table > tbody > tr:eq("+(swapRow-1)+")").after('<tr'+(optSetup[opt].openID==rID?' class="editRow"':'')+'>'+curRowHTML+'</tr>');
	//ripple update all order numbering select lists to reflect new row count
	$(".orderSelect","#"+opt+"Table").each(function(index){optUpdateOrderSelect(opt,this);});
	//optUploadInput(opt,optSetup[opt].openID,'move'); //update positioning on any open file upload input
}

function optPropToggle(opt,rID,prop,def){
	//toggle the indicated value and update indicators
	if(typeof def=='undefined'){def=1;}
	propVal=parseInt($("#"+opt+"_"+prop+"_"+rID).val())>0?0:1;
	$("#"+opt+"_"+prop+"_"+rID).val(propVal);
	$("#"+opt+"_"+prop+"_txt_"+rID).removeClass('bodySmallRed bodySmallGreen').addClass(propVal==def?'bodySmallGreen':'bodySmallRed').html(propVal==1?'yes':'no');
	$newSrc=$("#"+opt+"_"+prop+"_img_"+rID).attr('src').replace((propVal==def?'Red':'Green'),(propVal==def?'Green':'Red'));
	$("#"+opt+"_"+prop+"_img_"+rID).attr('src',$newSrc);
	//alert($newSrc);
}

function optSaveSelectValue(opt,rID,ttl){
	$("#"+opt+"_"+ttl+"_"+rID).val($("#"+opt+"_"+ttl+"_select_"+rID).val());
	//selVal=$("#"+opt+"_"+ttl+"_select_"+rID).val();
	//if(selVal!=""){$("#"+opt+"_"+ttl+"_"+rID).val(selVal);}
}

/*LINE MANIPULATION FUNCTIONS*/

function optToggleLineActive(opt,rID,togCk,doTog){
	//grab a reference to the row to toggle
	rowObj=optGetTR(opt,rID,1);
	togChecked=$("#"+opt+"_"+togCk+"_"+rID).prop('checked')?1:0;
	//if the toggle should be performed programmatically, do that first
	if(doTog==1){$("#"+opt+"_"+togCk+"_"+rID).prop('checked',(togChecked?false:true)); togChecked=togChecked?0:1;}
	//change the current line's active state
	if(togChecked!=1){//if making a previously inactive line active again, reset its content
		rowObj.removeClass("noEditRow");
		optLineReset(opt,rID,1,togCk);
	}else{ //deactivate the current line
		rowObj.addClass("noEditRow");
		$(".noEditHide_"+rID).css('display','none');
		$(".noEditShow_"+rID).css('display','block');
	}
	//if(togChecked){rowObj.addClass("noEditRow");}else{rowObj.removeClass("noEditRow");}
	//$(".noEditHide_"+rID).css('display',(togChecked?'none':'block'));
	//$(".noEditShow_"+rID).css('display',(togChecked?'block':'none'));
}

function optLineReset(opt,rID,force){
	//grab a reference to the row to reset
	rowObj=optGetTR(opt,rID,1);
	//dont reset any row that has the "noEditRow" class
	if(force==1 || !rowObj.hasClass('noEditRow')){
		rVars=optVarObject(opt,rID,'noEditOnly');
		$.post("/_panels/admin/"+optSetup[opt].setupScript+"?opt="+opt+"&route=display",rVars,function(html){rowObj.html(html);});
	}
}

function optAddLine(opt,step,data){
	switch(step){
		case 1:
			//alert(opt+","+optSetup[opt].setupScript+","+optSetup[opt].noConfirm+","+optSetup[opt].returnNewLine);
			//default data to 'input' for routing in the ajax setup call below
			if(data==null){data='input';}
			//make sure we are clear to add a line
			if(!optCheckOpenInput(opt)){return;}
			//add a new input line and make it the open row ID, then send this ID to the new row inputs
			//optSetup[opt].openID='new_'+new Date().getTime();
			optSetup[opt].openID=new Date().getTime();
			//clear the cancel content variable, since this is a new line and there is no previous content
			optSetup[opt].cancelContent="";
			//create object to hold variables sent to the input script - NOTE that since length is zero based, this number will actually represent the row count WITH the new row inserted
			rVars={rID:optSetup[opt].openID,rCt:$('#'+opt+'Table > tbody > tr').length,newRow:1};
			//if adding an existing estore item, setup its row ID here
			if(data=='estoreItem'){optSetup[opt].openID="";if($("#eStoreItemIDs").val()==""){alert("please select an item");return false;}else{rVars.rRecID=$("#eStoreItemIDs").val();}}
			//now use ajax to retrieve a new input row from the form builder template & force window to scroll to bottom once new input row is loaded
			$.post("/_panels/admin/"+optSetup[opt].setupScript+"?opt="+opt+"&route="+(data=='estoreItem'?"display":"input"),rVars,function(data){optAddLine(opt,2,data);/*$('#'+opt+'Table > tbody:last');*/});
		break;
		case 2:
			$('#'+opt+'Table > tbody > tr:last').after(data);
			//ripple update all order numbering select lists to reflect new row count
			$(".orderSelect","#"+opt+"Table").each(function(index){optUpdateOrderSelect(opt,this);});
			//window.scrollTo(0,9999999);
			//optUploadInput(opt,optSetup[opt].openID,'move'); //update positioning on any open file upload input
			//add return key function if requested
			if(optSetup[opt].returnNewLine==1){optReturnAddLineSetup(opt);}
			//give input focus to the first item in the new input line
			$("#"+opt+"_"+optSetup[opt].ckInputs[0][1]+"_"+optSetup[opt].openID).focus(); 
			//scroll the page to the bottom automatically
			if(optSetup[opt].autoScrollWindow==1){$.scrollTo('#recordPopBottom',250,{easing:'easeInOutQuad'});}
		break;
	}
}


function optRemoveLine(opt,rID,skipConfirm){
	//grab a reference to the row to remove
	rmRow=optGetTR(opt,rID,0);
	if(skipConfirm==1 || optSetup[opt].noConfirm==1 || confirm('Are you sure you want to delete this item?')){
		//ripple update all order numbering select lists to reflect new row count - change the selected order number below this line
		$(".orderSelect","#"+opt+"Table").each(function(index){ 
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
		//finally ,remove the dead line - but record its opt_rID value for actual database deletion (if required)
		if($("#"+opt+"_deleted").length>0 && $("#"+opt+"_rID_"+rID).val().indexOf('new_')==-1){
			//alert('removing existing option');
			$("#"+opt+"_deleted").val($("#"+opt+"_deleted").val()+($("#"+opt+"_deleted").val()!=""?",":"")+rID);
		}
		$("#"+opt+"Table > tbody > tr:eq("+(rmRow)+")").remove();
		optUploadInput(opt,rID,'remove'); //remove the file upload if one exists
		//optUploadInput(opt,optSetup[opt].openID,'move'); //update positioning on any open file upload input
	}
}


function optEditLine(opt,rID,step,html){
	//alert(rID+","+step+","+html);
	switch(step){
		case 1:
			//make sure we are clear to edit the current line
			if(!optCheckOpenInput(opt)){return;}
			//set optSetup[opt].openID to the current row ID
			optSetup[opt].openID=rID;
			//get a reference to the open line OBJECT
			rowObj=optGetTR(opt,rID,1);
			//place the current HTML for this row into the optSetup[opt].cancelContent variable in case the edit is canceled
			optSetup[opt].cancelContent=rowObj.html();
			//send input data to the line options script
			rVars=optVarObject(opt,rID);
			$.post("/_panels/admin/"+optSetup[opt].setupScript+"?opt="+opt+"&route=input",rVars,function(html){optEditLine(opt,rID,2,html);});
		break;
		case 2:
			//grab a reference to the current row, and the options table cell
			rowObj=optGetTR(opt,rID,1);
			//insert the edit HTML
			rowObj.html(html);
			//add return key function if requested
			if(optSetup[opt].returnNewLine==1){optReturnAddLineSetup(opt);}
			//assign the new edit class
			rowObj.addClass("editRow");
			//optUploadInput(opt,optSetup[opt].openID,'move'); //update positioning on any open file upload input
		break;
	}
}


function optSaveEditLine(opt,rID,step,html){
	//popUnsavedChanges=1;
	switch(step){
		case 1:
			//continue if there is an open line to save AND it is the currently selected line
			if(optSetup[opt].openID!=0 && optSetup[opt].openID==rID){
				saveLineOK=1;
				//check for any required inputs that are empty
				$(".optInputReq","#"+opt+"Table").each(function(){
					if($(this).val()==""){
						iName=$(this).attr('id').split('_')[1];
						alert('Please enter a '+iName.charAt(0).toUpperCase()+iName.slice(1)+' value');
						$(this).focus();
						saveLineOK=0;
					}
				});
				if(saveLineOK!=1){return;} //alert('still here');
				//send input data to the line display script
				rVars=optVarObject(opt,rID);
				$.post("/_panels/admin/"+optSetup[opt].setupScript+"?opt="+opt+"&route=display",rVars,function(html){optSaveEditLine(opt,rID,2,html);});
			}
		break;
		case 2:
			//grab a reference to the current row object
			curRow=optGetTR(opt,rID,0);
			rowObj=$("#"+opt+"Table > tbody > tr:eq("+curRow+")");
			//insert the new HTML
			rowObj.html(html);
			//remove the edit class from this row
			rowObj.removeClass("editRow");
			//make sure the order select list is the correct length, since its possible a new row was added while this row was updating
			optUpdateOrderSelect(opt,$(".orderSelect",rowObj));
			//reset the optSetup[opt].openID to 0 IF it still represents the current rID
			if(optSetup[opt].openID==rID){optSetup[opt].openID=0;}
			optUploadInput(opt,rID,'hide'); //hide the file upload if one exists
			//optUploadInput(opt,optSetup[opt].openID,'move'); //update positioning on any open file upload input
		break;
	}
	return true;
}


function optCancelEditLine(opt,rID){
	//continue if there is an open line to cancel
	if(optSetup[opt].openID!=0){
		//if this is a new line, cancel will simply remove it
		if(optSetup[opt].cancelContent==""){optRemoveLine(opt,rID,1);optSetup[opt].openID=0;return true;}
		//hide the file upload if one exists
		//get a reference to the open line OBJECT
		rowObj=optGetTR(opt,rID,1);
		//place the current HTML for this row into the optSetup[opt].cancelContent variable in case the edit is canceled
		rowObj.html(optSetup[opt].cancelContent.split('icon_editLg_over').join('icon_editLg_norm'));
		//reset the optSetup[opt].openID to 0
		rowObj.removeClass("editRow");
		//verify that this line's order selection reflects its actual order in the input table
		optUpdateOrderSelect(opt,$(".orderSelect",rowObj));
		//clear the optSetup[opt].openID variable
		optSetup[opt].openID=0;
		optUploadInput(opt,rID,'cancel'); //cancel any new file upload - UNLESS a new file upload has already been selected, in which case the upload input will retain the new file selection
		//optUploadInput(opt,rID,'hide'); //hide the file upload if one exists
		//optUploadInput(opt,rID,'remove'); //remove the file upload if one exists
		//optUploadInput(opt,optSetup[opt].openID,'move'); //update positioning on any open file upload input
	}
	return true;
}


function optSaveChanges(opt){
	//make sure we are clear to edit the current line
	if(!optCheckOpenInput(opt)){return;}
	//if(confirm("Are you sure you want to save changes to your categories?")){
	$("#"+opt+"SaveBtn").html('<span style="color:#666;font-size:12px;">Saving Changes</span>');
	//top.bottomFrame.captureScrollTop();//this wont be correct since the height upon reopening will be determined before the categories div is reopened - so dont use it
	top.captureOpenDivs("navBottom");
	randomNum=Math.floor(Math.random()*1001);
	panelName=top.returnPanel();
	$("#tableForm").attr('action','/_libs/panel_setup.php?editPanel='+panelName+'&process_'+$("#"+opt+"_optPfx").val()+'=1&rand='+randomNum).trigger("submit");
}









