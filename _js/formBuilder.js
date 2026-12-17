/*PROCESS FUNCTIONS*/

//variable to hold a reference to the row currently open for editing
var fbOpenID=0;
var fbCancelContent="";
if(typeof fbMinOptCk == null){fbMinOptCk=4;}
var fbPostSaveResume={}; //object to hold action that should resumed if a separate save action is required first by fbCheckOpenInput()
var fbAjaxProcessing=0;

//function to retrieve a reference to the current table tow
function fbGetTR(rID,retObj){
	tr=$("#rID_"+rID).parent().parent();
	return retObj==1?tr:tr[0].rowIndex;
}

function fbVarObject(rID){//alert(fbMinOptCk);
	//create the variable holding object and add all input values
	rTp=$("#type_"+rID).val();
	rVars={rID:rID,rLn:$("#order_"+rID).val(),rDt:$("#dispType_"+rID).val(),rQu:$("#question_"+rID).val(),rTp:rTp,rRq:$("#req_"+rID).val(),rCt:($('#fbTable tr').length-1)};
	
   //add display condition if available - 6/13/23 NFI updated for multi-conditional selection
   rVars['rDc']='';
   if($("#dispCond_"+rID).length>0){
      if($("#dispCond_"+rID).is('select')){$("#dispCond_"+rID+" option:selected").each(function(){rVars['rDc']+=(rVars['rDc']?'~':'')+this.value});}
      else{rVars['rDc']=$("#dispCond_"+rID).val();}
   }

   //add replication group if available
	rVars['rGp']=$("#repGroup_"+rID).length>0?$("#repGroup_"+rID).val():'';
	//add prefix and suffix if available
	rVars['rPx']=$("#prefix_"+rID).length>0?$("#prefix_"+rID).val():'';
	rVars['rSx']=$("#suffix_"+rID).length>0?$("#suffix_"+rID).val():'';
	//add file title if available
	rVars['rFt']=$("#fileTitle_"+rID).length>0 && $("#fileTitle_"+rID).attr('type')!='checkbox'||$("#fileTitle_"+rID).prop('checked')==true?$("#fileTitle_"+rID).val():'';
	//add natural width checkbox if available
	rVars['rNw']=$("#natWidth_"+rID).length>0 && $("#natWidth_"+rID).attr('type')!='checkbox'||$("#natWidth_"+rID).prop('checked')==true?$("#natWidth_"+rID).val():'';
	//add layout option selection if available - for now only used to indicate linear layout for checkboxes and radio buttons
	rVars['rLo']=$("#layoutOpts_"+rID).length>0 && $("#layoutOpts_"+rID).attr('type')!='checkbox'||$("#layoutOpts_"+rID).prop('checked')==true?$("#layoutOpts_"+rID).val():''; //console.log('lo: '+rVars['rLo']);
	//add whether or not the current input is being used as a scored survey question
	rVars['rSc']=$("#scored_"+rID).length>0 && $("#scored_"+rID).attr('type')!='checkbox'||$("#scored_"+rID).prop('checked')==true?$("#scored_"+rID).val():''; //console.log(rVars['rSc']);
	//add scoring group value if available
	rVars['rSg']=$("#scoreGroup_"+rID).length>0?$("#scoreGroup_"+rID).val():'';
	//add whether or not the current input includes payment values
	rVars['rPm']=$("#payments_"+rID).length>0 && $("#payments_"+rID).attr('type')!='checkbox'||$("#payments_"+rID).prop('checked')==true?$("#payments_"+rID).val():''; 
	//add whether or not to append the payment values to the option titles
	rVars['rPs']=$("#pmtShow_"+rID).length>0 && $("#pmtShow_"+rID).attr('type')!='checkbox'||$("#pmtShow_"+rID).prop('checked')==true?$("#pmtShow_"+rID).val():''; 
	//add whether or not to offer a quantity multiplier when item with payment value is selected - 1/4/22 HODAG
	rVars['rPq']=$("#pmtQty_"+rID).length>0 && $("#pmtQty_"+rID).attr('type')!='checkbox'||$("#pmtQty_"+rID).prop('checked')==true?$("#pmtQty_"+rID).val():''; 
	//add quantity input option title - 1/7/23 HODAG
	rVars['rQt']=$("#qtyTtl_"+rID).length>0?$("#qtyTtl_"+rID).val():''; 
	//add whether or not to allow this input to be broken into separate column in XLS output - 11-14-23 HHA
	rVars['rOc']=$("#optsAsCols_"+rID).length>0 && $("#optsAsCols_"+rID).attr('type')!='checkbox'||$("#optsAsCols_"+rID).prop('checked')==true?$("#optsAsCols_"+rID).val():''; 
	//add whether or not a number must be given a non-zero value by the user - 1-30-24 NFI
	rVars['rNz']=$("#nonZero_"+rID).length>0 && $("#nonZero_"+rID).attr('type')!='checkbox'||$("#nonZero_"+rID).prop('checked')==true?$("#nonZero_"+rID).val():''; 
	//add hide rep group initial item
	rVars['rHd']=$("#repHide_"+rID).length>0 && $("#repHide_"+rID).attr('type')!='checkbox'||$("#repHide_"+rID).prop('checked')==true?$("#repHide_"+rID).val():'';
	//add button styling checkbox if available
	//rVars['rBt']=$("#cssBtn_"+rID).length>0 && $("#cssBtn_"+rID).attr('type')!='checkbox'||$("#cssBtn_"+rID).prop('checked')==true?$("#cssBtn_"+rID).val():'';

	//grab any option data
	optCt=0; optCk=1;
	while(optCk==1){
		optCt++; //alert("#opt_"+optCt+"_"+rID+" - length: "+($("#opt_"+optCt+"_"+rID).length));
		if($("#opt_"+optCt+"_"+rID).length>0){
			if($("#opt_"+optCt+"_"+rID).attr('type')!='checkbox'||$("#opt_"+optCt+"_"+rID).prop('checked')==true){
				rVars['rOp'+optCt+rID]=$("#opt_"+optCt+"_"+rID).val();
			} 
			//add answer checkbox value if this is a quiz item OR the answer score value if this is a scored survey item
			if($("#opt_"+optCt+"ans_"+rID).length>0){//console.log('found');
				//rVars['rOp'+optCt+'ans'+rID]=$("#opt_"+optCt+"ans_"+rID).attr('type')!='checkbox'?$("#opt_"+optCt+"ans_"+rID).val():($("#opt_"+optCt+"ans_"+rID).prop('checked')==true?1:0);
				rVars['rOp'+optCt+'ans'+rID]=$("#opt_"+optCt+"ans_"+rID).attr('type')!='checkbox'||$("#opt_"+optCt+"ans_"+rID).prop('checked')==true?$("#opt_"+optCt+"ans_"+rID).val():'';
			} 
		}else if(optCt>fbMinOptCk){optCk=0;} //always check for up to 4 options - some inputs have a few options that may not be sequential and all filled like the radio buttons are - ie, unique check and/or encrypt data for line inputs
	}
	//add the current merge tag visibility state if available
	if(typeof fbMergeTogState !== 'undefined'){rVars['mergeState']=fbMergeTogState;}
	//add quiz and survey alternate form type indicators - fbAltConfigOpts and fbAltConfigType are set in _form_input.php
	if(fbAltConfigOpts !== 'undefined'){ //console.log('fbAltConfigType: '+fbAltConfigType);
		for(i in fbAltConfigOpts){
			rVars['fb'+fbAltConfigOpts[i]]=fbAltConfigType==fbAltConfigOpts[i]?1:0;
			//console.log('fb'+fbAltConfigOpts[i]]+': '+rVars['fb'+fbAltConfigOpts[i]]);
		}
	}
	//return the completed variable holding object
	return rVars;
}

function fbUpdateOrderSelect(elem){
	//make sure this orderSelect has the correct number of lines
	rowCt=$('#fbTable tr').length-1;
	if($("option:last",elem).val()!=rowCt){
		$(elem).append($("<option></option>").attr("value",rowCt).text(rowCt));
	}
	//make sure the correct line is selected for this input as well
	curRow=$(elem).parent().parent();
	$(elem).val(curRow[0].rowIndex);
}

function fbDispTypeUpdate(rID){
	//if conditional is selected, setup all conditional options as a sublist, otherwise hide the sublist
	if($("#dispType_"+rID).val()!='Conditional'){
		$("#dispCondDiv_"+rID).html('');
	}else{
		radioOpts=""; //console.log($("#dispCondSaved_"+rID).val());
		dispCondSaved=$("#dispCondSaved_"+rID).length>0?$("#dispCondSaved_"+rID).val().split('~'):[]; //console.log(dispCondSaved);
		//check for option rows
		$(".rowID","#fbTable").each(function(){
			ckID=$(this).attr('id').split('_')[1];	//console.log($("#type_"+ckID).val());  
			if(ckID!=rID && ($("#type_"+ckID).val().indexOf('Radio')!=-1||$("#type_"+ckID).val().indexOf('List')!=-1||$("#type_"+ckID).val().indexOf('Checkbox')!=-1/*$("#type_"+ckID).val()=='1 Checkbox'*/)){
				radioOpts+='<optgroup label="'+($("#order_"+ckID).val()+". "+$("#question_"+ckID).val().replace('"',''))+'">';
				radioCt=$("#type_"+ckID).val().split(' ')[0];
				for(i=1;i<=radioCt;i++){
					ckOptVal=ckID+"||"+i+"||"+$("#order_"+ckID).val(); //console.log(ckOptVal);
					optText=$("#type_"+ckID).val()=='1 Checkbox'&&($("#opt_2_"+ckID).val()=='questionAsLabel'||$("#opt_"+i+"_"+ckID).val()=='')?'Checked':$("#opt_"+i+"_"+ckID).val();
					radioOpts+='<option value="'+ckOptVal+'"'+(dispCondSaved.includes(ckOptVal)?' selected':'')+'>'+i+'. '+optText+'</option>';
				}
				radioOpts+='</optgroup>';
			}
		});
		if(radioOpts!=""){
         radioOpts='<select name="dispCond_'+rID+'" id="dispCond_'+rID+'" '+(fbMultiConditionals?'multiple size="10" style="width:auto;"':'style="width:100px;"')+'><option value="">&#x203a;&nbsp;Show If...</option>'+radioOpts+'</select>';
         if(fbMultiConditionals){
            radioOpts='<div class="fbMultiSelectContainer" style="max-width:400px;position:absolute;z-index:300;"><div style="padding-bottom:5px;"><a href="javascript:void(0);" onclick="toggleConditionalDiv('+rID+');" class="bodySmallHot" id="condOptsTitle'+rID+'">+ Show Select</a></div><div style="padding:5px;background:#94b09f;border-radius:3px;display:none;" id="condOptsDisp'+rID+'">'+radioOpts+'</div>';
         }
      }
		$("#dispCondDiv_"+rID).html(radioOpts);
	}
	//update options - may change for in-line and conditional display types
	fbChangeType(rID,3,'',1);
}

function toggleConditionalDiv(rID){
   isOpening=$("#condOptsDisp"+rID).css('display')=='none'?1:0;
   $("#condOptsTitle"+rID).html(isOpening?'- Hide Select':'+ Show Select');
	$("#condOptsDisp"+rID).animate({opacity:(isOpening?'show':'hide'),height:(isOpening?'show':'hide')},100); 
}

function fbUpdateConditionals(){//console.log('fbUpdateConditionals'); //this is called whenever row orders are changed OR whenever a Radio Button question is edited or deleted - to update any possibly linked conditional questions
	//first create an updated list of all radio button and select list options 
	curRadioOpts={};
	$(".rowID","#fbTable").each(function(){
		ckID=$(this).attr('id').split('_')[1];		  
		if($("#type_"+ckID).length>0 && ($("#type_"+ckID).val().indexOf('Radio')!=-1 || $("#type_"+ckID).val().indexOf('List')!=-1||$("#type_"+ckID).val().indexOf('Checkbox')!=-1/*$("#type_"+ckID).val()=='1 Checkbox'*/)){
			curRadioOpts[ckID]={};
			radioCt=$("#type_"+ckID).val().split(' ')[0];
			for(i=1;i<=radioCt;i++){
				ckOptIndex=ckID+"||"+i;
				ckOptVal=ckID+"||"+i+"||"+$("#order_"+ckID).val();
				curRadioOpts[ckID][ckOptIndex]=ckOptVal;
			}
		}
	}); //console.log(curRadioOpts);
	//now run through all conditional questions and update with current radio option indexes
	$(".rowID","#fbTable").each(function(){
		ckID=$(this).attr('id').split('_')[1]; //alert($("#dispType_"+ckID).val());	  
		//only update conditionals where an associated question has been selected
		if($("#dispType_"+ckID).val()=='Conditional' && $("#dispCond_"+ckID).val()!=""){ //console.log(ckID+' 1: '+$("#dispCond_"+ckID).val());
			matchQAs=[]; matchConds=[]; ckOptVals=$("#dispCond_"+ckID).val().split('~'); //console.log('ckOptVals: '); console.log(ckOptVals); //6-13-23-NFI - this split process and alterations below accommodates possible multiple select entries, but doesn't require them
			for(key in curRadioOpts){
				var radioObj=curRadioOpts[key]; //console.log('radioObj: '); //console.log(radioObj);
				for(ckOptIndex in radioObj){ //console.log('ckOptIndex: '+ckOptIndex);
               for(ckMatch in ckOptVals){ //console.log('ckMatch: '+ckMatch); //console.log('ckOptVals[ckMatch]: '+ckOptVals[ckMatch]);
                  if(ckOptVals[ckMatch].indexOf(ckOptIndex+'||')==0){//console.log('MATCH FOUND');
                     ckOptDisp=radioObj[ckOptIndex].split('||'); 
                     matchQAs.push('if Q'+ckOptDisp[2]+' &ndash; A'+ckOptDisp[1]);
                     matchConds.push(radioObj[ckOptIndex]);
                     break;
                  }
               }
            }
			}
         if(matchConds.length>0){
            $("#dispCondShow_"+ckID).html(matchQAs.join('<br />')); 
            $("#dispCond_"+ckID).val(matchConds.join('~')); //console.log(ckID+' 2: '+$("#dispCond_"+ckID).val());
         }else{ //if no radio match is found, change the current line from Conditional to New Line - or perhaps DELETE this conditional line - DONT CREATE AN INFINITE LOOP THOUGH, since this function is called on line deletion as well
				alert('NOTE: Changing Question '+$("#order_"+ckID).val()+' from "Conditional" to "New Line"');	
				$("#dispType_"+ckID).val('New Line');
				$("#dispTypeShow_"+ckID).html('New Line').css('color','#2b7d24');
				$("#dispCond_"+ckID).val('');
				$("#dispCondShow_"+ckID).remove();
			}
		}
	});
}

function fbChangeType(rID,step,html,sgl){//console.log('fbChangeType rID: '+rID+', step: '+step);
	//if(step==1&&fbAjaxProcessing){return;} //DONT stop this data from updating if something else triggered fbAjaxProcessing
	fbAjaxProcessing=1;
	if(step>1 && html){
		//grab a reference to the current row, and the options table cell
		curRow=fbGetTR(rID,0);
		optTD=$("#fbTable tr:eq("+curRow+") td:eq("+step+")");
		//insert the updated option HTML into this row
		optTD.html(html);
	}
	if(sgl==99||step>5){fbAjaxProcessing=0;return;} //if sgl == 99 then the process is complete
	if(sgl==1){sgl=99;}//set sgl to 99 for next time through if this is a single type item update
	
	rVars=fbVarObject(rID);
	switch(step){
		case 1:
			if($("#dispType_"+rID).val()!='Conditional'){
				$.post("/_panels/admin/_form_input.php?route=disp",rVars,function(html){fbChangeType(rID,2,html,sgl);});
			}else{
				fbChangeType(rID,2,'',sgl);
			}
		break;
		case 2: 
			$.post("/_panels/admin/_form_input.php?route=title",rVars,function(html){fbChangeType(rID,3,html,sgl);});
		break;
		case 3:
			$.post("/_panels/admin/_form_input.php?route=opts",rVars,function(html){fbChangeType(rID,5,html,sgl);});
		break; 
		case 5: 
			$.post("/_panels/admin/_form_input.php?route=req",rVars,function(html){fbChangeType(rID,6,html,99);});
		break;
	}
}

function fbChangeOrder(rID){
	//grab a reference to the current row
	curRow=fbGetTR(rID,0);
	//grab a reference to the newly selected row - NOTE WE CONVERT THE SWAPROW VALUE TO NON-ZERO BASED
	swapRow=$("#order_"+rID).val();
	//grab a reference to each affected row
	curRowObj=$("#fbTable tr:eq("+curRow+")");
	//swap the rows HTML
	curRowHTML=curRowObj.html();
	//now remove the old row, and insert its contents into the swaprow position
	$("#fbTable tr:eq("+(curRow)+")").remove();
	$("#fbTable tr:eq("+(swapRow-1)+")").after('<tr'+(fbOpenID==rID?' class="editRow"':'')+'>'+curRowHTML+'</tr>');
	//ripple update all order numbering select lists to reflect new row count
	$(".orderSelect","#fbTable").each(function(index){fbUpdateOrderSelect(this);});
	//make sure any conditional questions are also updated
	fbUpdateConditionals();
}

/*//THIS VERSION OF THE FUNCTION WILL SWAP LINE PLACEMENT, RATHER THAN RIPPLE MOVE ALL LINES TO ACCOMODATE NEW LINE POSITIONING
function fbChangeOrder(rID){
	//grab a reference to the current row
	curRow=fbGetTR(rID,0);
	//grab a reference to the newly selected row - NOTE WE CONVERT THE SWAPROW VALUE TO NON-ZERO BASED
	swapRow=$("#order_"+rID).val();
	//grab a reference to each affected row
	curRowObj=$("#fbTable tr:eq("+curRow+")");
	swapRowObj=$("#fbTable tr:eq("+swapRow+")");
	//swap the rows HTML
	curRowHTML=curRowObj.html(); swapRowHTML=swapRowObj.html();
	curRowObj.html(swapRowHTML); swapRowObj.html(curRowHTML);
	//update the order select list for the swapped rows
	$(".orderSelect",swapRowObj).val(swapRow);
	$(".orderSelect",curRowObj).val(curRow);
	//if the rID==fbOpenID, then we also must switch the row background color
	if($(".rowID",curRowObj).val()==fbOpenID){curRowObj.addClass('editRow');swapRowObj.removeClass('editRow');}
	if($(".rowID",swapRowObj).val()==fbOpenID){swapRowObj.addClass('editRow');curRowObj.removeClass('editRow');}
}*/

//function to check if there is any line currently open for editing and alert user to save or cancel the edit on that line
function fbCheckOpenInput(act,rID){
	if(fbOpenID!=0){
		fbPostSaveResume={'act':act,'rID':rID};
		fbSaveEditLine(fbOpenID,1,0);
		return false;
	}
	return true;
}

/*LINE MANIPULATION FUNCTIONS*/

function fbAddLine(step,html){//console.log('fbAddLine rID: '+rID+', step: '+step);
	if(step==1&&fbAjaxProcessing){return;}
	switch(step){
		case 1:
			//make sure we are clear to add a line
			if(!fbCheckOpenInput('add')){return;}
			//add a new input line and make it the open row ID, then send this ID to the new row inputs
			fbOpenID=new Date().getTime();
			//clear the cancel content variable, since this is a new line and there is no previous content
			fbCancelContent="";
			//create object to hold variables sent to the input script - NOTE that since length is zero based, this number will actually represent the row count WITH the new row inserted
			rVars={rID:fbOpenID,rCt:$('#fbTable tr').length,newRow:1};
			//now use ajax to retrieve a new input row from the form builder template & force window to scroll to bottom once new input row is loaded
			fbAjaxProcessing=1;
			$.post("/_panels/admin/_form_input.php?route=input",rVars,function(html){fbAjaxProcessing=0;fbAddLine(2,html);/*$('#fbTable > tbody:last');*/});
		break;
		case 2:
			$('#fbTable tr:last').after(html);
			//ripple update all order numbering select lists to reflect new row count
			$(".orderSelect","#fbTable").each(function(index){fbUpdateOrderSelect(this);});
			//window.scrollTo(0,9999999);
			//scroll the page to the bottom automatically
			$.scrollTo('#recordPopBottom',250,{easing:'easeInOutQuad'});
		break;
	}
}


function fbRemoveLine(rID,noConfirm){//console.log('fbRemoveLine rID: '+rID);
	if(fbAjaxProcessing){return;}
	//grab a reference to the row to remove
	rmRow=fbGetTR(rID,0);
	if(noConfirm==1 || confirm('Are you sure you want to remove input line '+rmRow+'?')){
		//ripple update all order numbering select lists to reflect new row count - change the selected order number below this line
		$(".orderSelect","#fbTable").each(function(index){
			//first see if the current select list row is greater than the row we are removing
			tr=$(this).parent().parent();
			curRow=tr[0].rowIndex;
			if(curRow>rmRow){ //alert(curRow+','+rmRow);
				//de-increment this row's selection to compensate for the removed row - remember that selectedIndex is zero based
				//curIndex=$(this).attr('selectedIndex');
				//curIndex=$(this)[0].selectedIndex; //USING [0] PROVIDES A REFERENCE TO THE ACTUAL DOM ELEMENT INSTEAD OF REFERENCING THE JQUERY OBJECT
				curIndex=$(this).prop('selectedIndex');
				$(this).val(curIndex);
			}
			//remove the last option from the current order select list
			$("option:last",this).remove();
		});
		//finally ,remove the dead line
		$("#fbTable tr:eq("+(rmRow)+")").remove();
		//update any conditional items
		fbUpdateConditionals();
	}
}


function fbEditLine(rID,step,html){//console.log('fbEditLine rID: '+rID+', step: '+step);
	if(step==1&&fbAjaxProcessing){return;}
	switch(step){
		case 1:
			//make sure we are clear to edit the current line
			if(!fbCheckOpenInput('edit',rID)){return;}
			//set fbOpenID to the current row ID
			fbOpenID=rID;
			//get a reference to the open line OBJECT
			rowObj=fbGetTR(rID,1);
			//place the current HTML for this row into the fbCancelContent variable in case the edit is canceled
			fbCancelContent=rowObj.html();
			//send input data to the line options script
			rVars=fbVarObject(rID);
			fbAjaxProcessing=1;
			$.post("/_panels/admin/_form_input.php?route=input",rVars,function(html){fbAjaxProcessing=0;fbEditLine(rID,2,html);});
		break;
		case 2:
			//grab a reference to the current row, and the options table cell
			rowObj=fbGetTR(rID,1);
			//insert the updated option HTML into this row
			rowObj.html(html);
			//update the conditional display if needed
			fbDispTypeUpdate(rID);
			//add editing row css class
			rowObj.addClass("editRow");
		break;
	}
}


function fbSaveEditLine(rID,step,html){//console.log('fbSaveEditLine rID: '+rID+', step: '+step);
	if(step==1&&fbAjaxProcessing){return;}
	switch(step){
		case 1:
			//continue if there is an open line to save AND it is the currently selected line
			if(fbOpenID!=0 && fbOpenID==rID){
				//send input data to the line display script
				rVars=fbVarObject(rID);
				fbAjaxProcessing=1;
				$.post("/_panels/admin/_form_input.php?route=display",rVars,function(html){fbAjaxProcessing=0;fbSaveEditLine(rID,2,html);});
			}
		break;
		case 2:
			//grab a reference to the current row object
			curRow=fbGetTR(rID,0);
			rowObj=$("#fbTable tr:eq("+curRow+")");
			//insert the new HTML
			rowObj.html(html);
			rowObj.removeClass("editRow");
			//make sure the order select list is the correct length, since its possible a new row was added while this row was updating
			fbUpdateOrderSelect($(".orderSelect",rowObj));
			//reset the fbOpenID to 0 IF it still represents the current rID
			if(fbOpenID==rID){fbOpenID=0;}
			//update any conditional items
			fbUpdateConditionals();
			//if any action was waiting for this save to process, resume that action
			if(fbPostSaveResume.act){
				switch(fbPostSaveResume.act){
					case 'add': fbAddLine(1); break;
					case 'edit': fbEditLine(fbPostSaveResume.rID,1,0); break;
				}
			}
			fbPostSaveResume={};
		break;
	}
	return false;
}


function fbCancelEditLine(rID){//console.log('fbCancelEditLine rID: '+rID);
	if(fbAjaxProcessing){return;}
	//continue if there is an open line to cancel
	if(fbOpenID!=0){
		//if this is a new line, cancel will simply remove it
		if(fbCancelContent==""){fbRemoveLine(rID,1);fbOpenID=0;return true;}
		//get a reference to the open line OBJECT
		rowObj=fbGetTR(rID,1);
		//place the current HTML for this row into the fbCancelContent variable in case the edit is canceled
		rowObj.html(fbCancelContent.split('icon_edit_over').join('icon_edit_norm'));
		//reset the fbOpenID to 0
		rowObj.removeClass("editRow");
		//verify that this line's order selection reflects its actual order in the input table
		fbUpdateOrderSelect($(".orderSelect",rowObj));
		//clear the fbOpenID variable
		fbOpenID=0;
	}
	return true;
}