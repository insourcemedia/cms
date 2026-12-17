
var popWin=0;
var panelScrollPos=0;

function returnPanel(){
	return window.top.topFrame.document.navForm.panelList.options[window.top.topFrame.document.navForm.panelList.selectedIndex].value;
}

function updatePanelPageOrder(rID){
	//window.bottomFrame.updatingDiv.style.display='block';
	window.bottomFrame.captureScrollTop();
	panelName=returnPanel();
	window.bottomFrame.document.tableForm.action='/_libs/panel_setup.php?editPanel='+panelName+'&updatePageOrder='+rID;
	window.bottomFrame.document.tableForm.submit();
}

function updatePanelBoolean(rID,rField,rVal,promptMsg){//console.log('promptMsg');
	//window.bottomFrame.updatingDiv.style.display='block';
	
	//if a prompt should be shown to gather text field input, display here - added for MAS event cancellations 3/25/20
	fieldUpdate="";
	if(promptMsg!='undefined'&&promptMsg!=''){
		promptMsg=promptMsg.split('|');
		promptNote=window.prompt(promptMsg[1],""); //console.log(promptNote);
		if(promptNote==null){return;}
		fieldUpdate=promptMsg[0]+'|'+promptNote;
	}
	
	var cellREF = window.bottomFrame.document.getElementById('td_boolToggle_'+rID+'_'+rField);
	//$(cellREF).css('backgroundColor','#f7e868');
	//$(cellREF).addClass('crosshatchBkgd');
	$(cellREF).html('<span style="color:#555;font-size:10px;">updating</span>');
	
	window.bottomFrame.captureScrollTop();
	panelName=returnPanel();
	window.bottomFrame.document.tableForm.action='/_libs/panel_setup.php?editPanel='+panelName+'&updateBoolean='+rID+'|'+rField+'|'+rVal+(fieldUpdate?"&updateField="+encodeURI(fieldUpdate):"");
	window.bottomFrame.document.tableForm.submit();
}

function updatePanelDispOrder(rID,oldOrder,newOrder){
	//window.bottomFrame.updatingDiv.style.display='block';
	//if the newOrder value includes a tilda charcter, that is the category ID of the display position - so separate and send that value
	newOrderData=newOrder.split("~"); catID=0;
	if(newOrderData.length>1){newOrder=newOrderData[0];catID=newOrderData[1];}
	window.bottomFrame.captureScrollTop();
	panelName=returnPanel();
	window.bottomFrame.document.tableForm.action='/_libs/panel_setup.php?editPanel='+panelName+'&updateDispOrder='+rID+'|'+oldOrder+'|'+newOrder+'|'+catID;
	window.bottomFrame.document.tableForm.submit();
}

function recordAccessUpdate(area,varName){
	//update all special record access permissions for the current user
	///alert ('in record access update');
	pathPrefix=getPathPrefix(area,1);
	framePrefix=getPathPrefix(area,0);
	accessString="";
	//now check every iFrame list for associated records
	for(x=0;x<framePrefix.frames.length;x++){
		///alert(framePrefix.frames[x].name);
		curRecords=framePrefix.frames[x].document.getElementsByTagName('input');
		for(i=0;i<curRecords.length;i++){
			if(curRecords[i].checked){
				//tilda separate values
				if(accessString!=""){accessString+="~";}
				accessString+=curRecords[i].name;
			}
		}
	}
	//alert(assocProdString);
	//alert(pathPrefix.tableForm.db__assocProds);
	//now attach any value found for associated records to the hidden input element 'db__recordAccess'
	if(varName!=null){
		pathPrefix.tableForm['db__'+varName].value=accessString;
	}else{
		pathPrefix.tableForm.db__recordAccess.value=accessString;
	}
	//alert(pathPrefix.tableForm.db__recordAccess.value);
	return true;
}

function emailConfirm(returnAddress,area){
	if(area==null){area='navBottomEmailer';}
	//alert('area='+area);
	//if(area=='window'){area='';}
	//check for a subject
	subject=findObjectPath('subject',area);
	if(subject.value==""){alert('Please enter a subject for your email message');subject.focus();return false;}
	//confirm send
	decision=confirm('Are you sure you want to send this email?');
	if(decision){
		if(returnAddress!=null){
			//make sure the from and replyto values include the specified return address
			from=findObjectPath('from',area);
			//alert(from);
			replyto=findObjectPath('replyto',area);
			//alert(from.value);
			if(from.value!=returnAddress){from.value+='<'+returnAddress+'>';}
			//replyto.value=from.value;
		}
		//put up the warning div
		if(area=='navBottomEmailer'){
			window.bottomFrame.iframe_emailer.uploadWarning();
		}else if(area=="" || area=='window'){
			//alert('calling upload warning');
			window.uploadWarning();
		}
		return true;
	}else{
		//alert('email not sent');
		return false;
	}
}

function resetEmailer(){
	if(selectObj=findObjectPath('emailTemplates','navBottom')){
		templateName=selectObj.options[selectObj.selectedIndex].value;
		window.bottomFrame.frames['iframe_emailer'].location="/_panels/admin/_email_composer"+(templateName?"_":"")+templateName+".php";
	}else{
		window.bottomFrame.frames['iframe_emailer'].location="/_panels/admin/_email_composer.php";
	}
}

function switchEmailTemplate(){
	if(selectObj=findObjectPath('emailTemplates','navBottom')){
		templateName=selectObj.options[selectObj.selectedIndex].value;
		window.bottomFrame.frames['iframe_emailer'].location="/_panels/admin/_email_composer"+(templateName?"_":"")+templateName+".php";
	}
}

function createPDFspecSheets(){
	//alert('in createSpecSheets');
	prodIDs="";
	allProds=window.bottomFrame.frames['iframeProds'].document.getElementsByTagName('input');
	//alert('allprods length= '+allProds.length);
	for(i=0;i<allProds.length;i++){
		if(allProds[i].checked){
			//alert('found checked, allProds[i].name='+allProds[i].name);
			if(prodIDs==""){
				prodIDs+=allProds[i].name;
			}else{
				prodIDs+=","+allProds[i].name;
			}
		}
	}
	//alert('/_libs/pdf_output.php?type=specsheets&url='+prodIDs+'&format=.pdf');
	//window.bottomFrame.location='/_libs/pdf_output.php?type=specsheets&url='+prodIDs+'&format=.pdf';
	window.location='/_libs/pdf_output.php?type=specsheets&url='+prodIDs+'&format=.pdf';
}

/*function fileUploadWarning(){
	popWin.scrollTo(0,0);
	//alert('in fileUploadWarning');
	warnDiv=popWin.document.getElementById('uploadWarn');
	warnDiv.style.display='block';
}*/

function switchPanels(updateDisplay,setSelectVal){
	//alert('updateDisplay='+updateDisplay)
	if(selectObj=findObjectPath('panelList','navTop')){
		//if a setSelectVal argument was provided, first update the value of the select list
		if(setSelectVal){selectObj.value=setSelectVal;}
		//reset the panelScrollPos value since we're leaving the current panel
		//alert('reset panelScrollPos');
		//panelScrollPos=0;
		//get the new panel value
		panelName=selectObj.options[selectObj.selectedIndex].value;
		//find the hidden value to disable the DB controls for the current table - if it exists
		obj=findObjectPath(panelName+"_mod",'navTop');
		modVal=obj.value;
		//now set the add and delete button names
		obj=findObjectPath(panelName+"_btn",'navTop');
		btnName=obj.value;
		if(btnName=="" || btnName==null){btnName="Records";}
		obj=findObjectPath('addText','navTop');
		obj.innerHTML="Add "+btnName;
		//now either display or hide the buttons
		obj=findObjectPath('addRecords','navTop');
		showDiv=(modVal == 1) ? 'block' : 'none';
		obj.style.display=showDiv;
		//either display or hide the refresh button
		obj=findObjectPath(panelName+"_rfs",'navTop');
		modVal=obj.value;
		obj=findObjectPath('refreshBtn','navTop');
		showDiv=(modVal == 1) ? 'block' : 'none';
		obj.style.display=showDiv;
		//check for possible alternative source file path for the current panel
		obj=findObjectPath(panelName+"_src",'navTop');
		srcPath=obj.value;
		if(updateDisplay){
			//alert('in updatedisplay');
			//now open the new table	
			window.bottomFrame.location=srcPath?srcPath:'/_libs/panel_setup.php?accessArea=adminPanels&newPanel='+panelName;
			//give focus to refresh button AFTER switching bottom frame location - why? ONE computer out there seems to not work unless we do it in this order!!!
			selectObj.blur();
			refreshBtn=findObjectPath('refreshBtn','navTop');
			refreshBtn.focus();
		}
	}
}

function adminXlsOutput(xlsBuildPath){
	//alert('in adminXlsOutput, xlsBuildPath='+xlsBuildPath);
	saveAction=window.bottomFrame.document.tableForm.action;
	window.bottomFrame.document.tableForm.action=xlsBuildPath;
	window.bottomFrame.document.tableForm.submit();
	window.bottomFrame.document.tableForm.action=saveAction;
}

function refreshPanel(anchorParam,extraVars,reloadOnly){
	//alert('refreshPanel');
	//capture open divs and the panel scroll top position
	captureOpenDivs("navBottom"); //alert(window.bottomFrame.panelReloadOnly);
	if(typeof window.bottomFrame.panelReloadOnly != 'undefined'){if(window.bottomFrame.panelReloadOnly==1){reloadOnly=1;}}
	if(reloadOnly==1 || String(window.bottomFrame.location).indexOf('panel_setup.php')==-1){
		window.bottomFrame.location.reload(true); //this works as well if there is an error in the bottom panel - BUT it will lose any current filters, so DONT use as default
	}else{
		//alert('submit reload');
		window.bottomFrame.captureScrollTop();
		//use random numbers to force a complete refresh
		randomNum=Math.floor(Math.random()*1001);
		//update the tableForm action, adding the random value and the anchorParam if provided, and submit
		window.bottomFrame.document.tableForm.action='/_libs/panel_setup.php?rand='+randomNum+(extraVars?'&'+extraVars:'')+(anchorParam?'#'+anchorParam:'');
		window.bottomFrame.document.tableForm.submit();
	}
}	

function popupGate(whichUpdate,recordID,param3,param4){
	//alert('in popupGate, whichUpdate='+whichUpdate+', recordID='+recordID+', param3='+param3+', param4='+param4);
	//get panelName
	panelName=returnPanel();
	//get the singular and plural names of the current DB
	plrName=window.topFrame.document.navForm[panelName+"_plr"].value;
	//alert(plrName);
	if(plrName=="" || plrName==null){plrName="Records";}
	sglName=window.topFrame.document.navForm[panelName+"_sgl"].value;
	if(sglName=="" || sglName==null){sglName="Record";}
	//create a new popup window & reset popwin size variables
	popWinH=200; popWinW=400;
	//route according to popWin purpose
	goString="";
	switch(whichUpdate){
		case 'addRecords':
         //1-22-26 TLC cottage res system - allow alternate action for record add btn
         addAlt=window.topFrame.document.navForm[panelName+"_add"].value;
         if(addAlt!=null&&addAlt!=""){
            addAlt=addAlt.split('|');
            goString=addAlt[0];
            if(addAlt.length>1){popWinW=addAlt[1];}
            if(addAlt.length>2){popWinH=addAlt[2];}
         }else{
			   goString='/_libs/record_pop.php?sglName='+encodeURIComponent(sglName)+'&plrName='+encodeURIComponent(plrName);//+(switchContent==1?'&noResize=1':'');
         }
			if(recordID!==undefined){goString+='&refRecID='+recordID;} //if a record ID was sent, assume it is a reference to an existing record for some purpose
		break;
		case 'editRecords':
			goString='/_libs/record_pop.php?sglName='+encodeURIComponent(sglName)+'&plrName='+encodeURIComponent(plrName)+'&recordID='+recordID;//+(switchContent==1?'&noResize=1':'');
		break;
	}
	//now call the record popup a goString was generated
	if(goString!=""){
      //popwin positioning
      var winLeft = Math.round((screen.width - popWinW)/2);
      var winTop = Math.round((screen.height - popWinH)/2);
      openArgs='left=' + winLeft + ',top=' + winTop + ',width='+popWinW+',height='+popWinH+',resizable=1,scrollbars=1'; //console.log(openArgs);
		popWin=window.open('','',openArgs);
		//send the extra parameters if requested
		if(param3!==undefined){goString+='&param3='+param3;}
		if(param4!==undefined){goString+='&param4='+param4;}
		popWin.location=goString;
		popWin.focus();
	}
}

function returnPopID() {
//alert('in returnPopID')
	if(popWin){
		//alert('popWin has value')
		return popWin;
	}else{
		//alert('popWin has no value')
		return null;
	}
}

function deleteRecords(recordNum,xtraAlert) {
   if(typeof(recordNum)=='undefined'){recordNum="";}
   if(typeof(xtraAlert)=='undefined'){xtraAlert="";}
	//alert('in deleteRecords, recordNum='+recordNum);
	//get panelName
	panelName=returnPanel();
	//get the singular and plural names of the current DB
	plrName=window.topFrame.document.navForm[panelName+"_plr"].value;
	if(plrName=="" || plrName==null){plrName="Records";}
	sglName=window.topFrame.document.navForm[panelName+"_sgl"].value;
	if(sglName=="" || sglName==null){sglName="Record";}
	//if a record number was sent, just delete it here
	if(recordNum.length>0 && recordNum!='all'){
		decision=confirm('Are you sure you want to delete this '+sglName+"?"+(xtraAlert!=""?"\n"+xtraAlert:""));
		if(decision==true){
			captureOpenDivs("navBottom");
			window.bottomFrame.captureScrollTop();
			window.bottomFrame.document.tableForm.action='/_libs/panel_setup.php?editPanel='+panelName+'&removeRecords='+recordNum;
			window.bottomFrame.document.tableForm.submit();
		}
	}else{
		//if no specific record number was sent, see how many items are selected for deletion
		deleteRows=new Array();
		arrayInc=0;
		searchLength=window.bottomFrame.document.tableForm.length;
		for(tableInc=0;tableInc<searchLength;tableInc++){
			//alert('tableInc='+tableInc);
			inputName=window.bottomFrame.document.tableForm[tableInc].name
			if(inputName.search('deleteBtn_')!=-1){
				if(recordNum=='all' || window.bottomFrame.document.tableForm[tableInc].checked==true){
					deleteRows[arrayInc]=window.bottomFrame.document.tableForm[tableInc].value;
					arrayInc++;
				}
			}
		}
		//make sure some items have been selected for deletion before proceeding
		if(deleteRows.length==0){
			alert("You must first select the "+plrName+"\nyou wish to delete.");
		}else{
			if(deleteRows.length==1){
				singleOrPlural=sglName;
			}else{
				singleOrPlural=plrName;
			}
			decision=confirm('Are you sure you want to delete '+deleteRows.length+" "+singleOrPlural+"?");
			if(decision==true){
				for(tableInc=0;tableInc<deleteRows.length;tableInc++){
					if(tableInc==0){
						idString= deleteRows[tableInc];
					}else{
						idString= idString + ',' + deleteRows[tableInc];
					}
				}
				captureOpenDivs("navBottom");
				window.bottomFrame.captureScrollTop();
				window.bottomFrame.document.tableForm.action='/_libs/panel_setup.php?editPanel='+panelName+'&removeRecords='+idString;
				window.bottomFrame.document.tableForm.submit();
			}
		}
	}
}

function logOut() {
	//alert('in logOut');
	//if(confirm("DAN - THINK ABOUT IT!\n Are you SURE you want to logout??")){
		window.location='/_libs/access_router.php?accessArea=logout';
	//}
}

function holdImage(imgObj) {
	//alert('in holdImage')
	if ((imgObjPath=findObjectPath(imgObj,popWin))!=null) {
		imgObjPath.holdSrc=imgObjPath.src;
		//alert('imgObjPath.holdSrc= ' + imgObjPath.holdSrc)
	}
}

function prepPreview() {
	previewImage('inputImage');
}

function previewImage(imgObj) {
	//alert('in previewImage');
	localPath=popWin.tableForm.newImage.value;
	//alert('localPath= ' + localPath);
	//TEST to see if a jpeg was chosen
	if ((imgObjPath=findObjectPath(imgObj,popWin))!=null) {
		if(testFileType(localPath,'jpg')==0&&testFileType(localPath,'JPG')==0&&testFileType(localPath,'png')==0&&testFileType(localPath,'PNG')==0) {
			alert('You must select a new JPG or PNG file for upload.');
			imgObjPath.src=imgObjPath.holdSrc;
			popWin.focus();
		}else{
			//if(testFileType(localPath,'jpg')!=0||testFileType(localPath,'JPG')!=0){
				//alert('found jpg file= ' + localPath);
				imgObjPath.src='file://' + localPath;
			//}else if(testFileType(localPath,'pdf')!=0||testFileType(localPath,'PDF')!=0){
				//alert('found pdf file= ' + localPath);
				//imgObjPath.src='/_images/shared/nopreview.jpg';
			//}
			popWin.focus();
		}
	}
}

function testFileType(path,type) {
	//alert('in testFileType')
	var returnValue=0;
	fileExt=path.substring(path.length-3,path.length);
	if (fileExt.toUpperCase()==type) {
		returnValue=1;
	}else{
		returnValue=0;
	}
	return returnValue;
}
