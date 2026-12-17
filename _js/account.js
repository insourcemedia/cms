// user account variables and functions

var acctAjax=0;
var acctFocus="";
var acctOptBtn="";
var acctSendVals="";
var acctLoadingTimeout=0;

var openOptID="";

function acctShowOrderDetail(oID,altTitle){
	isOpening=toggleContDiv(oID,(altTitle?'':'-&nbsp; ')+'hide details','',(altTitle?'':'&#x203a;&nbsp; ')+'show details','','',250,0);
	sendEleID=isOpening==1?'id_'+oID:'';
	setTimeout(function(){updateAcctScroll(sendEleID);},300); //update the scroll area after open/close animation is complete
}

function acctShowRecurring(oID,oName){
	toggleContDiv(oID,'cancel '+oName+' modifications','','modify recurring '+oName,'','',250,0);
	setTimeout(function(){updateAcctScroll();},300); //update the scroll area after open/close animation is complete
}

function acctModifyRecurring(oID,oName,noAmtMod,act){
	if(act=='end'){
		confMsg="Please confirm you wish to END this recurring "+oName;
	}else{
		selVal=$("#rpFreq"+oID+" option:selected").text();	
		if(noAmtMod==1){
			confMsg="Please confirm your new "+oName+" frequency of \n* "+selVal+" *";
		}else{
			confMsg="Please confirm your new "+selVal+" "+oName+" of $"+$("#rpAmt"+oID).val();
		}
	}
	if(confirm(confMsg)==true){ //if confirmed, process the recurring update or cancellation
		$("#updateBtns"+oID).css('display','none');
		$("#updatingBtns"+oID).css('display','block');
		//ajax update for this recurring payment, then reload the orders section once the process is complete to update the data display
		modGetStr="rt=recurMod&rID="+oID+"&recurAct="+act+"&pmtFrequency="+$("#rpFreq"+oID).val()+"&pmtFreqTitle="+($("#rpFreqTitle"+oID).length>0?$("#rpFreqTitle"+oID).val():$("#rpFreq"+oID+" option:selected").text())+"&orderTotal="+$("#rpAmt"+oID).val()+"&p=1&ajax=1";
		$.get("/content/pages/account.php?"+modGetStr,{},function(html){
			retData=html.split('|');
			$("#acctAlertMsg").stop().css({'display':'none'}).html(retData[1]).animate({opacity:'show',height:'show'},250,'easeInOutQuad'); 
			openAcctOption('orders',1);
		});
	}
}

function wishListAction(wAct,itmID,itmOpt,wQty){
	itmOpt=itmOpt||""; //set default for itmOpt if not provided
	//wQty=wQty||1; //set default for wQty if not provided
	//check for itmOpt selection and alert the user if no option is selected
	if(itmOpt=="ckOpts"){itmOpt="";
		if($("#item_opt").length>0){if($("#item_opt").val()==''){alert("Please select a "+$("#itemOptsTitle").html()); $("#item_opt").focus(); return;}else{itmOpt=$("#item_opt").val();}}
	}
	if(wQty=='select'){wQty=$("#itmQtyAlertSelect_"+itmID).val();}
	//$.get("/content/pages/account.php?rt=wishList&rID="+itmID+"&rOpt="+itmOpt+"&act="+wAct+"&qty="+wQty+"&p=1&ajax=1",{},function(html){
	$.get("/content/pages/account.php",{rt:'wishList',rID:itmID,rOpt:itmOpt,act:wAct,qty:wQty,p:1,ajax:1},function(html){ //first update the account via ajax, then update the page & cart
		switch(wAct){
			case 'alert-from-item': showPopDiv('ac','','acct','wishList','upr',0); break;
			case 'alert-from-list': $("#wishListStatusBar").removeClass('acctStatusBar').addClass('acctStatusBarAlert').html('Email Alert Preferences Updated'); break;
			case 'add-to-cart': addToCart(itmID,itmOpt,1); break;
			case 'remove-from-list': openAcctOption('wishList',1); break;
			case 'add-from-cart': updateCart('remove',itmID,itmOpt);
			case 'add-from-item': showPopDiv('ac','','acct','wishList','upr',0); break;
		}
	});
}

function acctAjaxLogout(){ //NOTE - no need to update the acctActive variable, since we are reloading the page
	$.get("/content/pages/account.php?ajax=1&p=1&rt=logout",{},function(data){retData=data.split('|'); alert(retData[1]); top.location.href=top.location.pathname+top.location.search; /*window.location.reload(true);*/});
}

function acctLoadingAnim(animShow){//console.log('acctLoadingAnim, animShow: '+animShow);
	if(animShow){
		$("#acPopContentDiv").addClass('acPopContentLoading');
	}else{
		$("#acPopContentDiv").removeClass('acPopContentLoading');
	}
}

function openAcctOption(opt,noReset,args,step){ //console.log('openAcctOption, opt: '+opt+', noReset: '+noReset+', args: '+args+', step: '+step+', openOptID: '+openOptID);
	if(typeof args=='undefined'){args='';}
	if(typeof step=='undefined'){step=1;}
	switch(step){
		case 1:
			//if opening the pmtData account panel, and we're not under SSL, reload here
			if(opt=='pmtData' && liveSite==1 && httpsPg!=1){
				goURL=curURL.split('http').join('https')+(curURL.indexOf('?')==-1?'?':'&')+'https=1'+'#ac.0.acct.'+opt;
				//alert(goURL);
				top.location.href=goURL; return;
			}
			//skip the alert and sync if only a partial update
			if(noReset!=1){
				//reset alert message
				$("#acctAlertMsg").stop().animate({opacity:'hide',height:'hide'},250,'easeInOutQuad'); 
				//sync the signup and login email and password fields
				if(opt=='login'||opt=='signup'){
					$(opt=='signup'?"#signup_eAdd":"#login_eAdd").val($(opt=='signup'?"#login_eAdd":"#signup_eAdd").val());
					$(opt=='signup'?"#signup_pswd":"#login_pswd").val($(opt=='signup'?"#login_pswd":"#signup_pswd").val());
				}
			}
			//close all account control divs except current opt group
			openOptID="";
			$(".acctGroup").each(function(){
				if($(this).css('display')=='block'){openOptID=$(this).attr('id');}
				//$(this).css('display',(opt+'Group')==$(this).attr('id')?'block':'none');
			});
			if(!openOptID||openOptID==opt+"Group"){openAcctOption(opt,noReset,args,2);return;}
			//openOptHeight=$("#"+openOptID).height(); console.log('openOptHeight: '+openOptHeight);
			$("#"+openOptID).animate({'opacity':0},250,function(){openAcctOption(opt,noReset,args,2);});
		break;
		case 2:
			//show loading animation if taking too long to load
         clearTimeout(acctLoadingTimeout);
			acctLoadingTimeout=setTimeout(function(){acctLoadingAnim(1);},1000);
			//clear all form values & load new content
			jqueryFormReset('acctForm',1,0);
			$("#"+opt+"Group").load("/content/pages/account.php?ajax=1&rt="+opt+"&args="+args,function(){openAcctOption(opt,noReset,args,3);});
		break;
		case 3: //console.log('acPopScrollDiv min-height: '+$("#acPopScrollDiv").css('min-height')); //console.log('openAcctOption usractRLO: '+$("#usractRLO").val());
			clearTimeout(acctLoadingTimeout);
			acctLoadingAnim(0);
			if(typeof inputCustomStyle === 'function'){inputCustomStyle('#acPopDiv');} //update input styling if input.js is being used and inputCustomStyle() function is available
			//update account page title - found in newly loaded ajax data
			if($("#"+opt+"Title").length>0){$("#acctGroupTitle").html($("#"+opt+"Title").val());}
			//check for any init content config (setup for TLI)
			if(typeof contentInitSetup!='undefined'){contentInitSetup("#"+opt+"Group");}
			if(openOptID==opt+"Group"){openAcctOption(opt,noReset,args,4);return;}
			$("#"+opt+"Group").css({display:'block',opacity:0});
			startHeight=openOptID?$("#"+openOptID).height():0;
			endHeight=$("#"+opt+"Group").height();
			if(openOptID){$("#"+openOptID).css({display:'none',opacity:1});}
			optContainerMinHeight=parseInt($("#acPopScrollDiv").css('min-height'));
			//console.log('startHeight: '+startHeight+', endHeight: '+endHeight+', optContainerMinHeight: '+optContainerMinHeight);
			if(startHeight<optContainerMinHeight && endHeight<optContainerMinHeight){startHeight=endHeight;} //dont animate height if both start and end heights are already less than the container height
			$("#"+opt+"Group").height(startHeight).animate({opacity:1,height:endHeight},250,'easeInOutQuad',function(){
				if(openOptID){$("#"+openOptID).html('');} //remove HTML from previously open account section
				$("#"+opt+"Group").height('');
				openAcctOption(opt,noReset,args,4);
			});
		break;
		case 4://set input focus
			if(mobileOrTabletDevice!=1){
				switch(opt){
					case 'login': $("#login_eAdd").focus(); break;
					case "signup": $("#signup_firstName").focus(); break;
					case 'reminder': $("#reminder_eAdd").focus(); break;
					case 'profile': $("#profile_firstName").focus(); break;
					case 'corp': 
						if($("#corp_position").length>0){$("#corp_position").focus();}
						else if($("#corp_company").length>0){$("#corp_company").focus();} 
						else if($("#corp_website").length>0){$("#corp_website").focus();} 
						else if($("#corp_bPhone").length>0){$("#corp_bPhone").focus();} 
					break;
				}
			}	
			switch(opt){
				case 'fileDownload':
					$("#fileDownload_fileLink").attr('href',args);
				break;
				case 'pdfFormOutput':
					$("#pdfFormOutput_fileLink").attr('href',args);
				break;
			}
			//update the account logout button visibility if available
			if($("#acHeaderLogout").length>0){
				if("logout login signup reminder".indexOf(opt)==-1){$("#acHeaderLogout").addClass("acLogoutVisible");/*console.log('add');*/}
				else{$("#acHeaderLogout").removeClass("acLogoutVisible");/*console.log('remove');*/}
			}
			//updateAcctScroll(); //scroll & cufon refresh calls are made by the account.php script once the new content fully loaded
			//if(typeof inputCustomStyle === 'function'){inputCustomStyle('#acPopDiv');} //update input styling if input.js is being used and inputCustomStyle() function is available
         if(typeof openAcctOptionCustom === "function"){openAcctOptionCustom(opt,noReset,args,step);} //4-16-23 DBH - custom account option processing if requested
		break;
	}
}

function updateAcctScroll(scrollToID,doScroll){//console.log('updateAcctScroll');
	//if(doScroll!=1){setTimeout(function(){updateAcctScroll(scrollToID,1);},300);return;}
	//update the scroller to accomodate the current account content div if needed
	if(jScrollPaneUsed){
		if($("#acPopScrollDiv").length>0){
			var jScrollPaneObj=$("#acPopScrollDiv").jScrollPane({showArrows:false, animateScroll: true, animateDuration:220, hideFocus:true/*, animateEase:'easeOutQuad'*/});
		}
		//scroll to an anchor if requested 
		if(typeof scrollToID=='undefined' || scrollToID==''){//no scrolling
		}else{
			newTop=parseInt($("#"+scrollToID).position().top);
			var jScrollPaneAPI = jScrollPaneObj.data('jsp'); 
			jScrollPaneAPI.scrollTo(0, newTop); 
		}
	}else{//console.log($("#acPopDiv").offset().top+", "+$(window).scrollTop()+', '+($("#acPopDiv").offset().top-$(window).scrollTop())); //alert($("#acPopDiv").css('display'));
		topOffset=findStaticPopTop(); if(topOffset==0){topOffset=30;} //NOTE that findStaticPopTop() is found in the site.js file along with the other overlay setup functions
		//if overlay has a negative offset top value or is not visible, it may be init animating - so autoscroll based on provided values - 9-16-20
		if($("#acPopDiv").css('display')!='none' && $("#acPopDiv").css('opacity')>0 && $("#acPopDiv").offset().top>=0 && ($("#acPopDiv").offset().top-$(window).scrollTop())<(topOffset-10)){ //if there is LESS than topOffset-10 of space above the account overlay div, scroll up
			$.scrollTo(($("#acPopDiv").offset().top-topOffset),200,{easing:'easeInOutQuad'}); //console.log('scroll');
		}
	}
}

//5-3-23 added for DBH to inject custom handling of account errors for GA tracking
function processAcctOptionError(opt,msg,focus){//console.log('processAcctOptionError');
   alert(msg);
   if(focus){$(focus).focus();}
   if(typeof customProcessAcctOptionError === 'function'){customProcessAcctOptionError(opt,msg,focus);}
   return false;
}

function processAcctOption(opt,args){//console.log('processAcctOption - opt: '+opt+', args: '+args);
	if(typeof args=='undefined'){args='';}
	//reset alert message
	//$("#acctAlertMsg").stop().animate({opacity:'hide',height:'hide'},250,'easeInOutQuad'); 
	$("#acctAlertMsg").stop().animate({opacity:0},250,'easeInOutQuad'); 
	//process according to selected option
	acctSendVals=new Object();
	switch(opt){
      case 'logout':
         //no checks needed to logout
      break;
      case 'login':
         if($("#login_eAdd").val()==""){return processAcctOptionError(opt,"Please enter an email address","#login_eAdd");}else{acctSendVals['login_eAdd']=$("#login_eAdd").val();}
         if($("#login_pswd").val()==""){return processAcctOptionError(opt,"Please enter a password","#login_pswd");}else{acctSendVals['login_pswd']=$("#login_pswd").val();}
      break;
      case 'pwdReset':
         if($("#pwdReset_pswd").val()==""){return processAcctOptionError(opt,"Please enter a new password","#pwdReset_pswd");}
         if($("#pwdReset_pswd2").val()==""){return processAcctOptionError(opt,"Please re-enter your new password","#pwdReset_pswd2");}
         if($("#pwdReset_pswd").val()!=$("#pwdReset_pswd2").val()){return processAcctOptionError(opt,"Your new passwords do not match","#pwdReset_pswd");}
         if($("#pwdReset_saved").val()!="" && $("#pwdReset_saved").val()==$("#pwdReset_pswd").val()){return processAcctOptionError(opt,"You cannot reuse your old password","#pwdReset_pswd");}
         acctSendVals['pwdReset_pswd']=$("#pwdReset_pswd").val();
      break;
      case "signup":
         isCorp=$("#signup_company").length>0?1:0;
         if($("#signup_firstName").val()==""){return processAcctOptionError(opt,"Please enter your first name","#signup_firstName");}else{acctSendVals['signup_firstName']=$("#signup_firstName").val();}
         if($("#signup_lastName").val()==""){return processAcctOptionError(opt,"Please enter your last name","#signup_lastName");}else{acctSendVals['signup_lastName']=$("#signup_lastName").val();}
         if($("#signup_userName").length>0){
            if($("#signup_userName").val()==""){return processAcctOptionError(opt,"Please enter an account username","#signup_userName");}
            else if($("#signup_userName").val().length<7){return processAcctOptionError(opt,"Your username must be at least 7 characters","#signup_userName");}
            else{acctSendVals['signup_userName']=$("#signup_userName").val();}
         }
         if($("#signup_eAdd").val()==""){return processAcctOptionError(opt,"Please enter an email address","#signup_eAdd");}else{acctSendVals['signup_eAdd']=$("#signup_eAdd").val();}
         if($("#signup_company").length>0){if($("#signup_company").val()==""){return processAcctOptionError(opt,"Please enter your company name","#signup_company");}else{acctSendVals['signup_company']=$("#signup_company").val();}}
         if($("#signup_position").length>0){if($("#signup_position").val()==""){return processAcctOptionError(opt,"Please enter your position or title","#signup_position");}else{acctSendVals['signup_position']=$("#signup_position").val();}}
         if($("#signup_phone").length>0){if($("#signup_phone").val()==""){return processAcctOptionError(opt,"Please enter a phone number","#signup_phone");}else{acctSendVals['signup_phone']=$("#signup_phone").val();}}
         if($("#signup_phone_type").length>0){if($("#signup_phone_type").val()==""){return processAcctOptionError(opt,"Please select phone type","#signup_phone_type");}else{acctSendVals['signup_phone_type']=$("#signup_phone_type").val();}}
         if($("#signup_address").length>0){
            if($("#signup_address").val()==""){return processAcctOptionError(opt,"Please enter your"+(isCorp?" company":"")+" address","#signup_address");}
            else{acctSendVals['signup_address']=$("#signup_address").val()+($("#signup_address2").length>0&&$("#signup_address2").val()!=""?"\r\n"+$("#signup_address2").val():"");}
         }
         if($("#signup_city").length>0){if($("#signup_city").val()==""){return processAcctOptionError(opt,"Please enter your"+(isCorp?" company":"")+" city","#signup_city");}else{acctSendVals['signup_city']=$("#signup_city").val();}}
         if($("#signup_state").length>0){if($("#signup_state").val()==""){return processAcctOptionError(opt,"Please select your"+(isCorp?" company":"")+" state/province","#signup_state");}else{acctSendVals['signup_state']=$("#signup_state").val();}}
         if($("#signup_zip").length>0){if($("#signup_zip").val()==""){return processAcctOptionError(opt,"Please enter your"+(isCorp?" company":"")+" zip/postal code","#signup_zip");}else{acctSendVals['signup_zip']=$("#signup_zip").val();}}
         if($("#signup_country").length>0){if($("#signup_country").val()==""){return processAcctOptionError(opt,"Please select your"+(isCorp?" company":"")+" country","#signup_country");}else{acctSendVals['signup_country']=$("#signup_country").val();}}
         if($(".signup_custom").length>0){ //6-6-23 DBH - allow any number of custom inputs
            subOK=1;
            $(".signup_custom").each(function(){
               if(subOK!=0 && $(this).val()==""){subOK=0; return processAcctOptionError(opt,"Please complete all fields","#"+$(this).attr('id'));}else{acctSendVals[$(this).attr('id')]=$("#"+$(this).attr('id')).val();}
            });
            if(!subOK){return;}
         }
         if($("#signup_pswd").val()==""){return processAcctOptionError(opt,"Please enter a password","#signup_pswd");}else{acctSendVals['signup_pswd']=$("#signup_pswd").val();}
         if($("#signup_pswd2").val()==""){return processAcctOptionError(opt,"Please confirm your password","#signup_pswd2");}else{acctSendVals['signup_pswd2']=$("#signup_pswd2").val();}
         if($("#signup_pswd").val()!=$("#signup_pswd2").val()){return processAcctOptionError(opt,"Your passwords do not match","#signup_pswd");}
         if($("#signup_pswd").val().length<7){return processAcctOptionError(opt,"Your password must be at least 7 characters","#signup_pswd");}
         if($("#signup_howFoundUs").length>0){acctSendVals['signup_howFoundUs']=$("#signup_howFoundUs").val();}
         //process subscription selections using subscriptionOpts array if available
         if(typeof subscriptionOpts!='undefined'){
            for(i=0;i<subscriptionOpts.length;i++){
               if($("#signup_"+subscriptionOpts[i]).length>0){acctSendVals["signup_"+subscriptionOpts[i]]=$("#signup_"+subscriptionOpts[i]).prop('checked')==true?1:0;}
            }
         }else{
            if($("#signup_newsletter").length>0){acctSendVals['signup_newsletter']=$("#signup_newsletter").prop('checked')==true?1:0;}
            if($("#signup_blog").length>0){acctSendVals['signup_blog']=$("#signup_blog").prop('checked')==true?1:0;}
         }
         //exisitng customer radio btns
         if($("#signup_existingCustomer_yes").length>0 && $("#signup_existingCustomer_yes").prop('checked')==true){acctSendVals['signup_existingCustomer']='1';}
         if($("#signup_existingCustomer_no").length>0 && $("#signup_existingCustomer_no").prop('checked')==true){acctSendVals['signup_existingCustomer']='0';}
         //make sure an account type is selected, if available
         if($("#acctTypeSelectNew").length>0){
            if($("#acctTypeSelectNew").val()==""){return processAcctOptionError(opt,"Please select a membership level","#acctTypeSelectNew");}else{acctSendVals['acctTypeSelect']=$("#acctTypeSelectNew").val();}
         }
      break;
      case 'reminder':
         if($("#reminder_eAdd").val()==""){return processAcctOptionError(opt,"Please provide an account email address.","#reminder_eAdd");}else{acctSendVals['reminder_eAdd']=$("#reminder_eAdd").val();}
      break;
      case 'profile':
         if($("#profile_firstName").val()==""){return processAcctOptionError(opt,"Please enter your first name","#profile_firstName");}else{acctSendVals['profile_firstName']=$("#profile_firstName").val();}
         if($("#profile_lastName").val()==""){return processAcctOptionError(opt,"Please enter your last name","#profile_lastName");}else{acctSendVals['profile_lastName']=$("#profile_lastName").val();}
         if($("#profile_eAdd").val()==""){return processAcctOptionError(opt,"Please enter an email address","#profile_eAdd");}else{acctSendVals['profile_eAdd']=$("#profile_eAdd").val();}
         if($("#profile_eAdd_alt").length>0){acctSendVals['profile_eAdd_alt']=$("#profile_eAdd_alt").val();}
         if($("#profile_userName").length>0){
            if($("#profile_userName").val()==""){return processAcctOptionError(opt,"Please enter an account username","#profile_userName");}
            else if($("#profile_userName").val().length<7){return processAcctOptionError(opt,"Your username must be at least 7 characters","#profile_userName");}
            else{acctSendVals['profile_userName']=$("#profile_userName").val();}
         }
         if($("#profile_company").length>0){acctSendVals['profile_company']=$("#profile_company").val();}
         if($("#profile_position").length>0){acctSendVals['profile_position']=$("#profile_position").val();}
         if($("#profile_taxID").length>0){acctSendVals['profile_taxID']=$("#profile_taxID").val();}
         if($("#profile_phone").length>0){acctSendVals['profile_phone']=$("#profile_phone").val();}
         if($("#profile_phone_type").length>0){acctSendVals['profile_phone_type']=$("#profile_phone_type").val();}
         if($("#profile_altPhone").length>0){acctSendVals['profile_altPhone']=$("#profile_altPhone").val();}
         if($("#profile_altPhone_type").length>0){acctSendVals['profile_altPhone_type']=$("#profile_altPhone_type").val();}
         //if($("#profile_fax").length>0){acctSendVals['profile_fax']=$("#profile_fax").val();}
         if($("#profile_address").length>0){acctSendVals['profile_address']=$("#profile_address").val()+($("#profile_address2").length>0&&$("#profile_address2").val()!=""?"\r\n"+$("#profile_address2").val():"");}
         if($("#profile_city").length>0){acctSendVals['profile_city']=$("#profile_city").val();}
         if($("#profile_state").length>0){acctSendVals['profile_state']=$("#profile_state").val();}
         if($("#profile_zip").length>0){acctSendVals['profile_zip']=$("#profile_zip").val();}
         if($("#profile_country").length>0){acctSendVals['profile_country']=$("#profile_country").val();}
         if($(".profile_custom").length>0){ //6-6-23 DBH - allow any number of custom inputs
            subOK=1;
            $(".profile_custom").each(function(){
               if(subOK!=0 && $(this).val()==""){subOK=0; return processAcctOptionError(opt,"Please complete all fields","#"+$(this).attr('id'));}else{acctSendVals[$(this).attr('id')]=$("#"+$(this).attr('id')).val();}
            });
            if(!subOK){return;}
         }
         if($("#profile_pswd").val()==""){return processAcctOptionError(opt,"Please enter a password","#profile_pswd");}else{acctSendVals['profile_pswd']=$("#profile_pswd").val();}
         if($("#profile_pswd2").val()==""){return processAcctOptionError(opt,"Please confirm your password","#profile_pswd2");}else{acctSendVals['profile_pswd2']=$("#profile_pswd2").val();}
         if($("#profile_pswd").val()!=$("#profile_pswd2").val()){return processAcctOptionError(opt,"Your passwords do not match","#profile_pswd");}
         if($("#profile_pswd").val().length<7){return processAcctOptionError(opt,"Your password must be at least 7 characters","#profile_pswd");}
         if($("#profile_myimg_1").length>0){acctSendVals['profile_myimg_1']=$("#profile_myimg_1").val();}
         if($("#profile_memEmails").length>0){acctSendVals['profile_memEmails']=$("#profile_memEmails").prop('checked')==true?1:0;}
         
         if($("#profile_ASHA").length>0){acctSendVals['profile_ASHA']=$("#profile_ASHA").val();}
         if($("#profile_HPCSA").length>0){acctSendVals['profile_HPCSA']=$("#profile_HPCSA").val();}
         if($("#profile_AHNA").length>0){acctSendVals['profile_AHNA']=$("#profile_AHNA").val();}
         
         //process subscription selections using subscriptionOpts array if available
         if(typeof subscriptionOpts!='undefined'){
            for(i=0;i<subscriptionOpts.length;i++){
               if($("#profile_"+subscriptionOpts[i]).length>0){acctSendVals["profile_"+subscriptionOpts[i]]=$("#profile_"+subscriptionOpts[i]).prop('checked')==true?1:0;}
            }
         }else{
            if($("#profile_newsletter").length>0){acctSendVals['profile_newsletter']=$("#profile_newsletter").prop('checked')==true?1:0;}
            if($("#profile_blog").length>0){acctSendVals['profile_blog']=$("#profile_blog").prop('checked')==true?1:0;}
         }
      break;
      case 'corp':
         ckLst=new Array('company','position','website','bPhone','beAdd','bAddress','bAddress2','bCity','bState','bZip','bCountry','bio');
         for(i=0;i<ckLst.length;i++){
            if($("#corp_"+ckLst[i]).length>0){acctSendVals["corp_"+ckLst[i]]=$("#corp_"+ckLst[i]).val();}
         }
         if($("#corp_myimg_1").length>0){acctSendVals['corp_myimg_1']=$("#corp_myimg_1").val();}
         if($("#corp_directory").length>0){acctSendVals['corp_directory']=$("#corp_directory").prop('checked')==true?1:0;}
         if($("#corp_memEmails").length>0){acctSendVals['corp_memEmails']=$("#corp_memEmails").prop('checked')==true?1:0;}
      break;
      case 'pmtData':
         if($("#pmtData_pmtMethod").val()==""){return processAcctOptionError(opt,"Please select a payment method");}else{acctSendVals['pmtMethod']=$("#pmtData_pmtMethod").val();}
         //if simply deleting the current payment data, no need to check values below
         if(($("#pmtData_delete").length>0 && $("#pmtData_delete").prop('checked')==true) || ($("#pmtData_memAutoEnd").length>0 && $("#pmtData_memAutoEnd").prop('checked')==true)){ 
            if($("#pmtData_delete").length>0 && $("#pmtData_delete").prop('checked')==true){
               if(confirm("Are you sure you want to permanently delete this payment information?")==false){return false;}
               acctSendVals['pmtDelete']=1;
            }
            if($("#pmtData_memAutoEnd").length>0 && $("#pmtData_memAutoEnd").prop('checked')==true){
               if(confirm("Are you sure you want to cancel your subscription?")==false){return false;}
               acctSendVals['pmtMemAutoEnd']=1;
            }
         }else{
            switch($("#pmtData_pmtMethod").val()){
               case 'ppxpress':
                  top.location.href="https://paypal.com"; return false;
               break;
               case "cc":
                  if($("#pmtData_ccName").length>0){if($("#pmtData_ccName").val()==""){return processAcctOptionError(opt,"Please enter the name on your credit card","#pmtData_ccName");}else{acctSendVals['ccName']=$("#pmtData_ccName").val();}}
                  if($("#pmtData_ccNum").val()==""){return processAcctOptionError(opt,"Please enter your credit card number","#pmtData_ccNum");}
                  if($("#pmtData_ccType").val()==""){return processAcctOptionError(opt,"Please select your credit card type","#pmtData_ccType");}else{acctSendVals['ccType']=$("#pmtData_ccType").val();}
                  if($("#pmtData_ccExpM").val()==""){return processAcctOptionError(opt,"Please enter your credit card expiration month","#pmtData_ccExpM");}else{acctSendVals['ccExpM']=$("#pmtData_ccExpM").val();}
                  if($("#pmtData_ccExpY").val()==""){return processAcctOptionError(opt,"Please enter your credit card expiration year","#pmtData_ccExpY");}else{acctSendVals['ccExpY']=$("#pmtData_ccExpY").val();}
                  if($("#pmtData_ccCVV").length>0){if($("#pmtData_ccCVV").val()==""){return processAcctOptionError(opt,"Please enter your credit card CVV Code","#pmtData_ccCVV");}else{acctSendVals['ccCVV']=$("#pmtData_ccCVV").val();}}
                  if($("#pmtData_ccZip").length>0){if($("#pmtData_ccZip").val()==""){return processAcctOptionError(opt,"Please enter your billing zip code","#pmtData_ccZip");}else{acctSendVals['ccZip']=$("#pmtData_ccZip").val();}}
                  //remove any * or - characters from the credit card number before testing it
                  ccNum=$("#pmtData_ccNum").val().split('*').join('').split('-').join(''); badChars = ccNum.search("[^0-9]");
                  if(badChars>=0){return processAcctOptionError(opt,"please enter a numeric credit card number \n(no spaces)","#pmtData_ccNum");}else{acctSendVals['ccNum']=$("#pmtData_ccNum").val();}
               break;
               case "eft":
                  if($("#pmtData_eftAccount").val()==""){return processAcctOptionError(opt,"Please enter your bank account number","#pmtData_eftAccount");}
                  if($("#pmtData_eftAccount").val().indexOf('*')==-1 && $("#pmtData_eftAccount").val().search("[^0-9]")>=0){ //allow to pass if there are asterisks - assume we're keeping existing number
                     return processAcctOptionError(opt,"Please remove any dashes or spaces in your bank account number","#pmtData_eftAccount");}else{acctSendVals['eftAccount']=$("#pmtData_eftAccount").val();}
                  if($("#pmtData_eftRouting").val()==""){return processAcctOptionError(opt,"Please enter your bank routing number","#pmtData_eftRouting");}
                  if($("#pmtData_eftRouting").val().indexOf('*')==-1 && $("#pmtData_eftRouting").val().search("[^0-9]")>=0){ //allow to pass if there are asterisks - assume we're keeping existing number
                     return processAcctOptionError(opt,"Please remove any dashes or spaces in your bank routing number","#pmtData_eftRouting");}else{acctSendVals['eftRouting']=$("#pmtData_eftRouting").val();}
               break;
            }
         }
      break;
      case 'membership':
         //make sure an account type is selected, if available, or if provided as an argument
         memSel=args!=''?args:'def';
         //if a membership type select list is available, it must have a selection
         if($("#membership_typeSelect").length>0){
            if($("#membership_typeSelect").val()==""){return processAcctOptionError(opt,"Please select a membership level","#membership_typeSelect");}else{memSel=$("#membership_typeSelect").val();}
         }
         //update the account via ajax, then update the page
         $.get("/content/pages/account.php",{rt:opt,memTypeSelect:memSel,p:1,ajax:1},
            function(html){//console.log('post mem: '+html);return;
               goActCk=html.split('|'); goAct=goActCk[0]?goActCk[0]:'payment';
               if(goAct=='page'){top.location.href=goActCk[1];} //if a page is returned, redirect immediately (1-2-24 DBH)
               else{showPopDiv('ac','','acct',goAct,'upr',0);}
            }
         );
         return;
      break;
      case 'memCredOptSelect':
         //update the account via ajax, then update the page
         $.get("/content/pages/account.php",{rt:opt,useCred:args,p:1,ajax:1},
            function(html){
               goActCk=html.split('|'); goAct=goActCk[0]?goActCk[0]:'payment';
               showPopDiv('ac','','acct',goAct,'upr',0);
            }
         );
         return;
      break;
      case 'subscriptions':
         if(!args){alert('Please select a current subscripion record');return;}
         if($("#sbEndNow"+args).prop('checked') && !confirm('Please confirm you wish to cancel this subscription')){return;}
         $("#sbUpdateBtns"+args).css('display','none');
         $("#sbUpdatingBtns"+args).css('display','block');
         acctSendVals['subscriptions_recID']=args;
         acctSendVals['subscriptions_newFreq']=$("#sbEndNow"+args).prop('checked')?'end_':$("#sbFreq"+args).val();
      break;
      case 'messages':
         if(!$("#messages_question").val()){return processAcctOptionError(opt,"Please enter a question.","#messages_question");}else{acctSendVals['messages_question']=$("#messages_question").val();}
      break;
      case 'workingGroups':
         acctSendVals['subscriptionIDs']="";
         if(subscriptionInputIDs.length>0){
            for(i=0;i<subscriptionInputIDs.length;i++){
               if($("#"+subscriptionInputIDs[i]).prop('checked')){acctSendVals['subscriptionIDs']+=(acctSendVals['subscriptionIDs']?"~":"")+subscriptionInputIDs[i];}
            }
         }
      break;
      case 'tripinfo':
         inpVals=new Array('arrival','departure','insurer','policy');
         for(ii=0;ii<inpVals.length;ii++){acctSendVals[inpVals[ii]]=$("#tripinfo_"+inpVals[ii]).val();}
         acctSendVals['formerRes']=$("#tripinfo_formerRes").prop('checked')==true?1:0;
         acctSendVals['weekPlus']=$("#tripinfo_weekPlus").prop('checked')==true?1:0;
         if($("#tripinfo_cscContactCk").prop('checked')==true&&$("#tripinfo_cscContact").val()==""){
            return processAcctOptionError(opt,"Please enter the name of the CSC employee you've been in contact with.","#tripinfo_cscContact");
         }
         acctSendVals['cscContact']=$("#tripinfo_cscContactCk").prop('checked')==true?$("#tripinfo_cscContact").val():"";
      break;
      case 'infopages':
         acctSendVals['rID']=$("#infopages_rID").val();
      break;
      case 'orderStatus':
         if($("#orderStatus_num").val()==""){return processAcctOptionError(opt,"Please enter an order number","#orderStatus_num");}else{acctSendVals['orderStatus_num']=$("#orderStatus_num").val();}
      break;
      case 'masClient':
         argVals=args.split('|');
         acctSendVals['masClientAction']=argVals[0]?argVals[0]:($("#masClient_action").length>0?$("#masClient_action").val():'');
         acctSendVals['masClientID']=argVals[1]?argVals[1]:($("#masClient_id").length>0?$("#masClient_id").val():'');
         if(acctSendVals['masClientAction']=='add'||acctSendVals['masClientAction']=='update'){
            if($("#masClient_firstName").val()==""){return processAcctOptionError(opt,"Please enter a first name","#masClient_firstName");}else{acctSendVals['masClientFirstName']=$("#masClient_firstName").val();}
            if($("#masClient_lastName").val()==""){return processAcctOptionError(opt,"Please enter a last name","#masClient_lastName");}else{acctSendVals['masClientLastName']=$("#masClient_lastName").val();}
            if($("#masClient_gender").val()==""){return processAcctOptionError(opt,"Please select a gender","#masClient_gender");}else{acctSendVals['masClientGender']=$("#masClient_gender").val();}
            if($("#masClient_dob").val()==""){return processAcctOptionError(opt,"Please enter a birthdate","#masClient_dob");}else{acctSendVals['masClientDob']=$("#masClient_dob").val();}
            if($("#masClient_photo").val()==""){return processAcctOptionError(opt,"Please upload a current photo","#masClient_photo");}else{acctSendVals['masClientPhoto']=$("#masClient_photo").val();}
            if($("#masClient_reloadpg").length>0){acctSendVals['masClientReloadPg']=$("#masClient_reloadpg").val();}
         }
      break;
      case 'masWaitList':
         if($("#masWaitList_regType").val()=='select'){return processAcctOptionError(opt,"Please select a registration type.","#masWaitList_regType");}else{acctSendVals['masWaitListRegType']=$("#masWaitList_regType").val();}
         if($("#masWaitList_eventID").val()==''){return processAcctOptionError(opt,"Unable to find event ID. Please try again.");}else{acctSendVals['masWaitListEventID']=$("#masWaitList_eventID").val();}
         if($("#masWaitList_phone").length>0){
            if($("#masWaitList_phone").val()==''){return processAcctOptionError(opt,"Please enter your phone number.");}else{acctSendVals['masWaitListPhone']=$("#masWaitList_phone").val();}
            if($("#masWaitList_phone_type").val()==''){return processAcctOptionError(opt,"Please select your phone type.");}else{acctSendVals['masWaitListPhoneType']=$("#masWaitList_phone_type").val();}
         }
         acctSendVals['masWaitListPrereqBypass']=$("#masWaitList_prereqBypass").val();
      break;
      case 'masAssessUpload':
         //DUE TO FILE UPLOAD, this must be processed differently using the FormData constructor and completely processed here
         acctSendVals = new FormData();
         if($("#asmt_date").val()==''){return processAcctOptionError(opt,"Please select an assessment date.");}else{acctSendVals.append('asmtDate',$("#asmt_date").val());}
         if($("#asmt_event").val()==''){return processAcctOptionError(opt,"Please select an event name.","#asmt_event");}else{acctSendVals.append('asmtEvent',$("#asmt_event").val());}
         if($("#asmt_event").val()=='offline'&&$("#asmt_eventOffline").val()==''){return processAcctOptionError(opt,"Please enter an 'Offline Event' title.","#asmt_eventOffline");}else{acctSendVals.append('asmtEventOffline',$("#asmt_eventOffline").val());}
         if($("#asmt_client").val()==''){return processAcctOptionError(opt,"Please enter a client name.","#asmt_client");}else{acctSendVals.append('asmtClient',$("#asmt_client").val());}
         /*if($("#asmt_gender").val()==''){return processAcctOptionError(opt,"Please enter the client gender.","#asmt_eAdd");}else{*/acctSendVals.append('asmtGender',$("#asmt_gender").val());//}
         /*if($("#asmt_dob").val()==''){return processAcctOptionError(opt,"Please enter the client date of birth.","#asmt_dob");}else{*/acctSendVals.append('asmtDOB',$("#asmt_dob").val());//}
         if($("#asmt_parent").val()==''){return processAcctOptionError(opt,"Please enter a parent or guardian name.","#asmt_parent");}else{acctSendVals.append('asmtParent',$("#asmt_parent").val());}
         /*if($("#asmt_eAdd").val()==''){return processAcctOptionError(opt,"Please enter a parent or guardian email.","#asmt_eAdd");}else{*/acctSendVals.append('asmtEmail',$("#asmt_eAdd").val());//}
         if($("#asmt_uploadType").val()==''){return processAcctOptionError(opt,"Please select a video source.","#asmt_uploadType");}else{acctSendVals.append('asmtUploadType',$("#asmt_uploadType").val());}
         if($("#asmt_uploadType").val()=='zoom'&&$("#asmt_zoomMtgID").val()==""){return processAcctOptionError(opt,"Please enter a Zoom meeting ID.",'#asmt_zoomMtgID');}else{acctSendVals.append('asmtZoomMtgID',$("#asmt_zoomMtgID").val());}
         if($("#asmt_uploadType").val()=='upload'&&$("#asmt_upload__new").val()==""){return processAcctOptionError(opt,"Please select a video file to upload.",'#asmt_upload__new');}else{acctSendVals.append('asmtUpload__new',$("#asmt_upload__new")[0].files[0]);}
         acctSendVals.append('ajax',1);
         acctSendVals.append('p',1);
         acctSendVals.append('rt',opt);
         //$.post("/content/pages/account.php",acctSendVals,function(data){alert(data);}); //using $.post generates an error
         acctOptBtn=$("#"+opt+"Btn").html(); $("#"+opt+"Btn").html('<div class="acctProcessingBtn">Processing...</div>');
         $.ajax({
            url: "/content/pages/account.php",
            type: 'POST',
            data: acctSendVals,
            success: function(data){
               retData=data.split('|'); 
               populateAlertMsg(retData[0],retData[1]);
               $("#"+opt+"Btn").html(acctOptBtn);
               if(retData[1]){ //reset upload form if success
                  $("#acctForm")[0].reset();
                  $("#asmt_dateDisp").html('');
                  $("#asmt_date").val('');
                  asmtUploadTypeSelect();
               }
            },
            cache: false,
            contentType: false,
            processData: false
        });
         return; //do not continue below for the assessment video upload system
      break;
      case 'masLearningPods':
         argVals=args.split('|');
        switch(argVals[0]){
            case 'rmv':
               if(!confirm("Please confirm you wish to unsubscribe from the "+argVals[2]+" Learning Pod.")){return;} // This cannot be undone.
               acctSendVals['lpAct']=argVals[0];
               acctSendVals['lpID']=argVals[1];
            break;
        }
      break;
		case 'whitelabel': //JSD
			acctSendVals['whiteLabelURL']=$("#whitelabel_url").val();
			acctSendVals['whiteLabelImg']=$("#whitelabel_img").val();
			acctSendVals['whiteLabelEml']=$("#whitelabel_email").val();
			acctSendVals['whiteLabelCats']="";
			if($("#whiteLabel_cats").val()=='select'){//alert('here');
				for(c=1;c<40;c++){
					if($("#ucat_"+c).length==0){break;}
					//alert($("#ucat_"+c).prop('checked'));
					if($("#ucat_"+c).prop('checked')==true){//alert($("#ucat_"+c).val());
						acctSendVals['whiteLabelCats']+=(acctSendVals['whiteLabelCats']?',':'')+$("#ucat_"+c).val();
						$("#ucat_"+c+"_subs").find(':checkbox').each(function(){
							if($(this).prop('checked')){
								acctSendVals['whiteLabelCats']+='|'+$(this).val();
							}
						});
					}
				}
			} //alert(acctSendVals['whiteLabelCats']);
			acctSendVals['whiteLabelProds']=$("#whitelabel_prods").val();
		break;
   }
	//if still here, set display, input and variable values and submit the form
	acctOptBtn=$("#"+opt+"Btn").html(); $("#"+opt+"Btn").html('<div class="acctProcessingBtn">Processing...</div>'); $("#p").val(1); $('#rt').val(opt);
	//5-3-23 DBH - check for a custom pre process script is meant to be run
   if(typeof customPreProcessAcctOption === 'function'){customPreProcessAcctOption(opt,args);}
   //process the account action via ajax if requested 
	if(acctAjax==1){
		//add action values to the accSendVals object for ajax submission
		acctSendVals['ajax']=1; acctSendVals['p']=1; acctSendVals['rt']=opt; acctSendVals['usractRLO']=$("#usractRLO").val(); //console.log('acctSendVals: ');console.log(acctSendVals);
		//NOTE that the acctSendVals object should be fully populated from above
		$.post("/content/pages/account.php",acctSendVals,
		function(data){//console.log('data: '+data+', opt: '+opt+', curURL: '+curURL);
         //console.log('processAcctOption return, usractRLO: '+$("#usractRLO").val());
			//parse returned data into an array
			retData=data.split('|'); 
			//if a custom post process script is meant to be run, process that here instead of standard post processing
			if(typeof customPostProcessAcctOption === 'function'){retData=customPostProcessAcctOption(1,opt,retData);if(retData[0]=="exit"){return;}}
			//if an href was returned, go immediately to that page
			if(retData[1]=='href'){
				if(retData[2].indexOf('file_download')!=-1){openAcctOption('fileDownload',1,retData[2]);} //show file download message since window will remain open
				else if(retData[2].indexOf('frmpdf')!=-1){openAcctOption('pdfFormOutput',1,retData[2]);} //show PDF output message since window will remain open
				else{hidePopDiv('ac',1);top.location=retData[2]=='reload'?curURL:retData[2];}
				return;
			}
			//if a login or logout was just processed, update the acctActive variable (in header-standard include)
			if((opt=='login'&&retData[0]!='login')||(opt=='signup'&&retData[0]!='signup'&&retData[0]!='acctPending')){acctActive=1;} if(opt=='logout'){acctActive=0;}//&&retData[2]=='1'
			 //console.log('data: '+data+', opt: '+opt+', retData[0]: '+retData[0]+', acctActive: '+acctActive);
			//update the cart quantity count if needed - similar code exists in the estore content script, which runs when an item is added to the cart via the store
			if(opt=='login'&&data.indexOf('placed back into your cart')!=1&&$(".cart-item-ct").length>0){
				//cartCt=parseInt(data.split('<br />')[1]); if(cartCt>0){$(".cart-item-ct").html('<span>('+cartCt+' item'+(cartCt>1?'s':'')+')</span>');}
				cartCt=parseInt(data.split('<br />')[1]); if(cartCt>0){$(".cart-item-ct").html(cartCt+'<span class="shopAcctCartCtSuffix"> item'+(cartCt>1?'s':'')+'</span>');}
			}
			//if a custom post process script is meant to be run, process that here instead of standard post processing
			if(typeof customPostProcessAcctOption === 'function'){retData=customPostProcessAcctOption(2,opt,retData);if(retData[0]=="exit"){return;}}
			//now act according to route
			//console.log('retData[0]: '+retData[0]);
			switch(retData[0]){
				case 'overview'://alert($("#initRt").val());
					//if this is an initial login, check to see if the loginReloadImmediate variable is set - this would be custom, as the loginReload variable currently only reloads when closing the account window (why again?)
					if($("#initRt").val()=='login' && typeof loginReload!='undefined' && loginReload==1){top.location.href=top.location.pathname+top.location.search;/*top.location.reload();*/ return;}
					//if($("#initRt").val()=='login' && typeof loginReloadImmediate!='undefined' && loginReloadImmediate==1){top.location.href=top.location.pathname+top.location.search;/*top.location.reload();*/ return;}
					//if initial route was cart, exit here - calling cartNav with no arguments will use the previously called argument, which in this case should be the post-login checkout routing
					if($("#initRt").val()=='cart'){cartNav(); return;}
					openAcctOption('overview',1); 
					//also refresh the cart contents IF we're on the cart page
					if(curPage=='estore-cart'){updateCart('refresh');}
				break;
				case 'logout': 
				case 'reminderBack': openAcctOption('login',1); break; /*show the login page*/ 
				case 'pmtData': 
					//if pmt data was successfully deleted, clear input fields 
					//if((($("#pmtData_delete").length>0 && $("#pmtData_delete").prop('checked')==true) || ($("#pmtData_memAutoEnd").length>0 && $("#pmtData_memAutoEnd").prop('checked')==true)) && retData[2]=='1'/*retData[1].indexOf('success')!=-1*/){ 
               //3-11-23 DBH - ALWAYS clear fields on success UNLESS locally storing CC data
               if(retData[2]=='1' && retData[3]=='1'){ 
						switch($("#pmtData_pmtMethod").val()){
							case "cc": pmtClear=new Array('pmtData_ccName','pmtData_ccType','pmtData_ccNum','pmtData_ccExpM','pmtData_ccExpY','pmtData_ccCVV','pmtData_ccZip'); break;
							case "eft":pmtClear=new Array('pmtData_eftAccount','pmtData_eftRouting'); break;
							default: pmtClear=new Array();
						}
						for(i=0;i<pmtClear.length;i++){if($("#"+pmtClear[i]).length>0){$("#"+pmtClear[i]).val('');}}
						if($("#pmtData_delete").length>0 && $("#pmtData_delete").prop('checked')==true){
							$("#pmtDeleteNote").css('display','none'); $("#pmtData_delete").prop('checked',false);
						}
						if($("#pmtData_memAutoEnd").length>0 && $("#pmtData_memAutoEnd").prop('checked')==true){
							$("#pmtMemAutoEndNote").css('display','none'); $("#pmtData_memAutoEnd").prop('checked',false);
						}
					}
				break;
				case 'tripinfo': //CSC - if an args value was sent while processing a tripinfo, then assume the args is an infopage record ID  and direct to info pages
					if(args!=''){retData[0]='infopages';retData[1]='';} openAcctOption(retData[0],1,args); 
				break; 
				case 'masWaitList':
					if(opt=='login'){ //reroute to the masWaitList screen if just coming off the login screen
						openAcctOption(retData[0],1,args);
					}else if(retData[2]=='1'){
						$("#masWaitListDynamic").html('<a href="javascript:void(0);" onclick="hidePopDiv(\'ac\');" class="cssBtn2">Close</a>');
						//alert(retData[1]); hidePopDiv('ac',1);
					}
				break;
            case 'masLearningPods':
               if(retData[2]=='1'){
                  switch(argVals[0]){
                     case 'rmv':
                        $("#container_lp"+argVals[1]).css('display','none');
                     break;
                  } 
               }
            break;
				case 'whitelabel': //JSD
					$("#whitelabel_url").val(retData[3]?retData[3]:$("#whitelabelDefURL").val());
					toggleWhiteLabelURL('display',0);
				break;
				case 'orderStatus':
					//if the above ajax order number search was successful, the order record ID will be returned in retData[3] - send that ID as the args to the openAcctOption function to load the requested order details
					//if the search was not successful, break here so no order detail page is loaded in the openAcctOption function and the alert message will be shown
					if(!retData[3]){break;}else{args=retData[3];}
            case 'pwdReset':
            case 'subscriptions': 
				case 'wishList':
				case 'orders':
				case 'infopages':
            case 'payment': 
            case 'memCredOpt':
            case 'messages': 
				case 'acctPending':
            case 'acctError':  
				case 'masReg':  
				case 'masVids':
            case 'masStats':
            case 'masAppts':
				case 'masYumpu': 
				case 'masAsync':
				case 'masClients':
            case 'masExpenses':
				case 'masAttendees':
            case 'masCoursework':
            case 'masCourseAlerts':
            case 'masAssessUpload':
            case 'masInstructorsNeeded':
               //CURRENTLY DEFAULT IS TO NOT HAVE THE CONTENT OF THE OPEN CONTROL PANEL REFRESH AT ALL - EXCEPT TO SHOW THE ALERT
               /*default:*/ openAcctOption(retData[0],1,args); /*show the requested account page - note we are NOT clearing the alert message (second argument == 1) */ 
            break; 
			}
			//show any returned message and reset the form processing variables
         populateAlertMsg(retData[1],retData[2]);
			//show the alert as an alert dialog as well on mobile devices since the alert text area may be offscreen
			if(mobileOrTabletDevice==1&&retData[1]&&retData[0]!='overview'){alrt=retData[1].replaceAll('<br />',"\n"); alert(alrt);}
			$('#p').val(''); $('#rt').val(''); $("#"+opt+"Btn").html(acctOptBtn); acctOptBtn=""; acctSendVals="";
			//reload cufon if needed since button HTML was removed and replaced
			if(cufonUsed==1){Cufon.refresh();}
			//reload the header account status include if available
			if($("#acct-access").length>0){$("#acct-access").load("/content/includes/acct-access.php?page="+curPage);}
			//alert("/content/includes/header-acct.php?page="+curPage);
			//$.get("/content/includes/header-acct.php?page="+curPage,{},function(data){alert(data);$("#headerAcctDiv").html(data);});
		});
	}else{
		$('#acctForm').attr("action","/account");
		$('#acctForm').trigger("submit");
	}
}

function populateAlertMsg(actMsg='',actOK=''){
   if(actOK){$("#acctAlertMsg").addClass('acctAlertOK');}else{$("#acctAlertMsg").removeClass('acctAlertOK');}//console.log(actMsg);
   $("#acctAlertMsg").html(actMsg).stop().css({opacity:'',height:''}).animate({opacity:actMsg?'show':'hide',height:actMsg?'show':'hide'},250,'easeInOutQuad');
}
