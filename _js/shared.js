
//alert('sharedscripts up');

//variables that will only be reset if header-standard.php script has not been loaded
if(typeof headerJSloaded=='undefined'){
	var appleDevice=0;
	var mobileDevice=0;
	var tabletDevice=0;
	var mobileOrTabletDevice=0;
	var isltIE9=0;
	var cufonUsed=0;
	var httpsPg=0;
}
var inAdminCMS=0; //this will be updated by the admin-shared.js script if in the admin
var curTogDiv=0;
var curTogVals=new Array();
var openDivs=new Array();
var curGalleryOL=""; //1-17-24 NFI - track current, or most recent, gallery overlay gRef
var validate=0;
var isIE  = (navigator.appVersion.indexOf("MSIE") != -1||navigator.appVersion.indexOf("Trident") != -1) ? true : false;    // true if we're on ie
var isWin = (navigator.appVersion.toLowerCase().indexOf("win") != -1) ? true : false; // true if we're on windows
//reset popwin variables
var popWin=0, popWin_x=0, popWin_y=0, popWin_h=0, popWin_w=0;
//reset nav variables
var curAccessArea="", navMainData=new Array(), navSubData=new Array();
//var defAdminPanel="";
var availableImgs1=new Array(), availableImgs2=new Array(), availableImgs3=new Array();

//3-5-25 SMEI
async function copyLinkToClipboard(txt) {
   try {
      await navigator.clipboard.writeText(txt);
      alert("Link copied.");
   } catch (error) {
      alert('Unable to copy link.'); //alert(error.message);
   }
}

//1-12-24 - strip_tags eqiuvalent for javascript
function removeHtmlTags(origStr){
   return origStr.replace(/(<([^>]+)>)/gi, "");
}

//11-3-23 - functions to clean values provided by user via javascript before re-using these values in other javascript based actions or output
//https://portswigger.net/web-security/cross-site-scripting/preventing#how-to-prevent-xss-client-side-in-javascript
function jsEscape(str){ //encoding data to be used within a <script> context -> <script>x="'+jsEscape(untrustedValue)+'";<\/script>
   return String(str).replace(/[^\w. ]/gi, function(c){
       return '\\u'+('0000'+c.charCodeAt(0).toString(16)).slice(-4);
   });
}
function jsHtmlEncode(str){ //encoding data to be shown as HTML output via javascript -> <script>document.body.innerHTML = htmlEncode(untrustedValue)</script>
   return String(str).replace(/[^\w. ]/gi, function(c){
       return '&#'+c.charCodeAt(0)+';';
   });
}

//Test for HTML5 video and audio playback capability
function checkHtml5Media(ckType){
	//if(!!document.createElement('video').canPlayType){}
	//if(isltIE9!=1){}
	var ckEle = document.createElement(ckType); //ckVideo.setAttribute('id','ckVid');
	if(!!ckEle.canPlayType){
		if(ckType=='video'){return ckEle.canPlayType('video/mp4')!=""?1:0;}
		if(ckType=='audio'){return ckEle.canPlayType('audio/mpeg')!=""?1:0;}
	}
	//var killVid = document.getElementById('ckVid'); document.removeChild(killVid);
}
var noHTML5Media=0; //this HTML media override value could potentially be set in the header-standard include
var html5Video=checkHtml5Media('video');
var html5Audio=checkHtml5Media('audio');
//alert(html5Video+','+html5Audio);

function toggleBkgdVideoPlay(dir){
	if(typeof dir=='undefined'){dir='stop';}
	if(dir=='stop'){$("video").each(function(){if($(this)[0].hasAttribute('playsinline') && $(this)[0].readyState==4){$(this)[0].pause();/*console.log('pause '+$(this).attr('id'));*/}});}
	if(dir=='play'){$("video").each(function(){if($(this)[0].hasAttribute('playsinline') && $(this)[0].hasAttribute('loop') && $(this)[0].readyState==4){$(this)[0].play();/*console.log('play '+$(this).attr('id'));*/}});}
}

//live top offset calculation - used by _form.php, form.php and init auto scroll below
function topOffsetCalc(offsetPad,ignoreBanner,headerOnly){
   if(typeof headerOnly!='undefined' && ($("#header").length==0||$("#header").css('display')=='none')){return offsetPad;} //2-29-24 TLI
   if(typeof ignoreBanner=='undefined'){ignoreBanner=0;}
	return ($("#header-reference-small").length>0?$("#header-reference-small").height():
   ($("#header-reference").length>0?$("#header-reference").height():
   ($("#header-push").length>0?$("#header-push").height():
   ($(".mobileFixedNavBar").length>0?$(".mobileFixedNavBar").height():
	($("#pFormScrollTopMargin").length>0?$("#pFormScrollTopMargin").height():
   ($("#overlay-top-margin").length>0?$("#overlay-top-margin").height():0))))))
   +(!ignoreBanner && $("#header-banner").length>0?$("#header-banner").height():0) //add banner height if available
   +(typeof offsetPad!='undefined'?offsetPad:15);
}

function updateClickTrack(tbl,rID){//alert('tbl='+tbl+", rID="+rID);
	//$.get("/_clicktrack?tbl="+tbl+"&rID="+rID,{},function(){});
	$.ajax({
			url: "/_clicktrack?tbl="+tbl+"&rID="+rID,
			success: function(data){},
			async: false
		});
	return true;
}

function jqueryFormReset(formID,skipCheckboxes,skipRadioBtns){
	$(':input','#'+formID).not(':button, :submit, :reset, :hidden').val('');
	if(skipCheckboxes!=1){$(':input','#'+formID).prop('checked',false);} //CHANGED FOR JQUERY 1.7.1+ COMPATABILITY
	if(skipRadioBtns!=1){$(':input','#'+formID).prop('selected',false);} //CHANGED FOR JQUERY 1.7.1+ COMPATABILITY
}

//STANDARD SUBSCRIBE, EMAIL AND SEARCH FUNCTIONS
function runSearch(fmName,txtField,txtAlert){
	def=$("#"+(txtField?txtField:"st")+"Def").length>0?$("#"+(txtField?txtField:"st")+"Def").val():'';
	if($("#"+(txtField?txtField:"st")).val()==""||$("#"+(txtField?txtField:"st")).val()=="Search" || $("#"+(txtField?txtField:"st")).val()==def){
		//$("#"+(txtField?txtField:"st")).focus();
		alert(txtAlert?txtAlert:"Please enter search text");return false;
	}else{//alert('submit');
		$("#"+(fmName?fmName:"searchForm")).removeAttr("onsubmit").off("submit").trigger("submit"); //the submission validation has already run, so remove it here to avoid an infinite loop and allow submission
	}
}

function ePersonalShopper(){openOverlay('iframe','Request a Personal Shopper','/content/forms/personal-shopper.php?prc=sub',410,410);}

function eWishList(altTitle){openOverlay('iframe',(altTitle!=null?altTitle:(typeof eRefTitle!='undefined'?eRefTitle:'Email Wish List to a Friend')),'/content/forms/wishlist.php?prc=sub',410,410);}

function eReferral(altTitle){openOverlay('iframe',(altTitle!=null?altTitle:(typeof eRefTitle!='undefined'?eRefTitle:'Email Page Link to a Friend')),'/content/forms/referral.php?prc=sub',410,410);}

//function eReferral(altTitle){openOverlay('iframe',(altTitle!=null?altTitle:(typeof eRefTitle!='undefined'?eRefTitle:'Email Link to a Friend')),'/content/forms/referral.php?p=ref',390,300);}

function enewsForward(mID){openOverlay('iframe','Forward to a friend','/content/forms/enewsletters-forward.php?prc=sub&mID='+mID,410,220);}

function eSubscribe(optType,altTitle,colType,altWidth,altHeight){
	ttl=altTitle?altTitle:(typeof eSubTitle!='undefined'?eSubTitle:'Subscribe To Our Mailing List');
	openOverlay('iframe',ttl,'/content/forms/subscription.php?prc=sub&opt='+(optType?optType:'')+(colType?'&cols='+colType:''),(altWidth?altWidth:440),(altHeight?altHeight:360));
}

function eUnsubscribe(optType,altTitle,colType,altWidth,altHeight){
	ttl=altTitle?altTitle:(typeof eUnsubTitle!='undefined'?eUnsubTitle:'Unsubscribe From Our Mailing List');
	openOverlay('iframe',ttl,'/content/forms/subscription.php?prc=unsub&opt='+(optType?optType:'')+(colType?'&cols='+colType:''),(altWidth?altWidth:440),(altHeight?altHeight:260));
}

function eSubscribeAJAX(step,op,data){
	switch(step){
		case 1:
			//make sure an email address, and name if included, are supplied
			if($("#subName_"+op).length>0 && ($("#subName_"+op).val()=='' || $("#subName_"+op).val()=='name' || $("#subName_"+op).val()=='Name')){alert("Please enter your name");$("#subName_"+op).focus();return false;}
			if($("#subFirstName_"+op).length>0 && ($("#subFirstName_"+op).val()=='' || $("#subFirstName_"+op).val()=='first name' || $("#subFirstName_"+op).val()=='First Name')){alert("Please enter your first name");$("#subFirstName_"+op).focus();return false;}
			if($("#subLastName_"+op).length>0 && ($("#subLastName_"+op).val()=='' || $("#subLastName_"+op).val()=='last name' || $("#subLastName_"+op).val()=='Last Name')){alert("Please enter your last name");$("#subLastName_"+op).focus();return false;}
			//validate the email - validateEmailv2() is found in the validator.js script, so that script must be available for this to work properly
			if($("#subEmail_"+op).length>0 && validateEmailv2($("#subEmail_"+op).val())==false){alert("Please enter a valid email address");$("#subEmail_"+op).focus();return false;}
			//submit the subscription
			if($("#subBtn_"+op).length>0){$("#subBtn_"+op).css('display','none');}
			if($("#subProcess_"+op).length>0){$("#subProcess_"+op).css('display','block');}
			em=$("#subEmail_"+op).length>0?$("#subEmail_"+op).val():'';
			fn=$("#subName_"+op).length>0?$("#subName_"+op).val():($("#subFirstName_"+op).length>0?$("#subFirstName_"+op).val():'');
			ln=$("#subLastName_"+op).length>0?$("#subLastName_"+op).val():'';
			dbOpt=op.split('_')[0].replace("--", "."); //alert('dbOpt='+dbOpt); //replace any double dashes with periods for submission - double dashes separate multiple subscription columns
			if($("#"+op+"_submit").length>0&&$("#"+op+"_submitting").length>0){
				$("#"+op+"_submit").css('display','none');$("#"+op+"_submitting").css('display','');
			}
			$.post("/content/forms/subscription.php",{ajax:1,prc:'subGo',opt:dbOpt,eAdd:em,firstName:fn,lastName:ln,cols:'multi'},function(html){eSubscribeAJAX(2,op,html);});
			return false;
		break;	
		case 2:
			//display the submission process response and reset the subscription form
         if(typeof eSubscribePostCustom == 'function'){eSubscribePostCustom(data);} //6-21-25 DBH - allow a custom post signup process if needed
			else{alert(data);}
			if($("#subBtn_"+op).length>0){$("#subBtn_"+op).css('display','');}
			if($("#subProcess_"+op).length>0){$("#subProcess_"+op).css('display','none');}
			if($("#subEmail_"+op).length>0){$("#subEmail_"+op).val('');}
			if($("#subName_"+op).length>0){$("#subName_"+op).val('');}
			if($("#subFirstName_"+op).length>0){$("#subFirstName_"+op).val('');}
			if($("#subLastName_"+op).length>0){$("#subLastName_"+op).val('');}
			if($("#"+op+"_submit").length>0&&$("#"+op+"_submitting").length>0){
				$("#"+op+"_submit").css('display','');$("#"+op+"_submitting").css('display','none');
			}
			return false;
		break;
	}
}

/*function validateEmail(email) { //https://stackoverflow.com/questions/46155/how-to-validate-email-address-in-javascript
	//var re = /^(([^<>()\[\]\.,;:\s@\"]+(\.[^<>()\[\]\.,;:\s@\"]+)*)|(\".+\"))@(([^<>()[\]\.,;:\s@\"]+\.)+[^<>()[\]\.,;:\s@\"]{2,})$/i;
    var re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
    return re.test(email);
}*/
	
//function to calculate new image dimensions ## MOVE THIS TO SHARED.JS ##
function resizeRect(curW,curH,maxW,maxH){
	newSize=new Array(0,0);
	hRatio=curH/maxH;
	wRatio=curW/maxW;
	if(hRatio>wRatio){
		newSize[0]=Math.round(curW*(maxH/curH));
		newSize[1]=parseInt(maxH);
	}else{
		newSize[0]=parseInt(maxW);
		newSize[1]=Math.round(curH*(maxW/curW));
	}
	return newSize;
}

//generate an image and display it in a shadowbox overlay
function generateOverlayImg(imgPath,imgMaxW,imgMaxH,imgFolder,imgQual,imgCropW,imgCropH,noEnlarge){
	$.get("/_libs/image_output.php?output=printData&outputFolder="+imgFolder+"&maxW="+imgMaxW+"&maxH="+imgMaxH+"&quality="+imgQual+"&cropToW="+imgCropW+"&cropToH="+imgCropH+"&src="+imgPath+(noEnlarge==1?'&noEnlarge=1':''),{},
		function(html){
			iData=html.split('|');
			openOverlay('iframe','',iData[3],iData[1],iData[2],'');
		} 
	);
}

//cross browser safe mouse coordinates - basically to cover IE<9
function getMouseCoords(ev){  
	if(ev.pageX || ev.pageY){  
		return {x:ev.pageX, y:ev.pageY};  
	} else {  
		return {  
		x:ev.clientX + document.documentElement.scrollLeft,  
		y:ev.clientY + document.documentElement.scrollTop  
		};  
	}  
}

//COMMENTS CONTROL - updated 9-29-25 MOORE sites to use modern captcha, adapted from _form.php
//recapVers and recapKey used below are set in comments.php
function commentsRecapInit(){//console.log('grecapInit');
   grecapEle=$('#fbRecaptchaContainerInv')[0];
   grecaptcha.render(grecapEle, {
      'sitekey' : recapKey,
      'size' : 'invisible',
      //'badge' : 'inline',
      'callback' : function(token){
         if(!token){submitComments('Sorry, your submission has expired. Please try again',2);}
         else{commentsRecapValidate(token);}
      }
   });
}
function commentsRecapValidate(grtoken){ console.log('commentsRecapValidate');
   hashStr=typeof recapStr!='undefined'?recapStr:'123321';
   $.post('/_libs/recaptcha_verify.php?rcv='+recapVers,{gresponse:grtoken,hashret:1,ghash:hashStr},
      function(ret){console.log('validate ret: '+ret);
         ret=ret.split('|'); recapHsh=ret[1]; console.log('recapHsh: '+recapHsh);
         submitComments(ret[0],2);
      }
   );
}
var cmtData={};
function submitComments(data,step,table,cID,ckCaptcha,toggleInput){console.log('submitComments, data: '+data+', step: '+step);
	//alert('submit comments, step '+step);	
   if(step==1){
      ckCaptcha=ckCaptcha==1&&typeof recapKey!='undefined' && typeof recapVers!='undefined'?1:0;
      cmtData.table=table;
      cmtData.cID=cID;
      cmtData.ckCaptcha=ckCaptcha;
      cmtData.toggleInput=toggleInput;
   }else{
      cID=cmtData.cID;
      table=cmtData.table;
      ckCaptcha=cmtData.ckCaptcha;
      toggleInput=cmtData.toggleInput;
   }
	switch(step){
		case 1:
			$("#subBtn"+cID).css('display','none');
			$("#subProcess"+cID).css('display','block');
         if(ckCaptcha==1){ console.log('ckCaptcha');
            //if using recaptcha, validate captcha data
            if(recapVers!='v2'){ console.log('captcha execute');
               grecaptcha.execute();
            }else if(recapVers=='v2' && $("#pFormCaptchaDiv").css('display')!='none'){ //do we need to check v2 display?
               if($("#g-recaptcha-response").length==0){submitComments("Captcha failed to load. Please reload the form and try again.",2);return;}
               recaptchaResponse=grecaptcha.getResponse(); //alert('recaptchaResponse: '+recaptchaResponse);
               if(recaptchaResponse==""){submitComments("Please complete the visual confirmation",2);return;}
               else{commentsRecapValidate(recaptchaResponse);}
            }
			}else{
            submitComments('valid',2,table,cID,ckCaptcha,toggleInput);
         }
			return false;
		break;	
		case 2:
			//if captcha entry is incorrect, display the error, reset the submit button and load a new captcha
			if(data!='valid'){
				alert(data); //alert("The visual confirmation was not completed correctly. Please try again.");
				$("#subBtn"+cID).css('display','block');
				$("#subProcess"+cID).css('display','none');
				if(ckCaptcha==1){grecaptcha.reset();}
			}else{
            ckObj={uc:1,tbl:table,rID:cID,cDo:'post',em:$("#em"+cID).val(),nm:$("#nm"+cID).val(),cmt:$("#cmt"+cID).val(),ttl:$("#ttl"+cID).val()};
            if(ckCaptcha==1){ckObj.capHash=recapHsh;ckObj.capStck=recapStr;}
				$.post("/_panels/admin/_comments_process.php",ckObj,
               function(retData){submitComments(retData,3);}
            );
			}
			return false;
		break;
		case 3:
			$("#subBtn"+cID).css('display','block');
			$("#subProcess"+cID).css('display','none');
			if(parseInt(data)>0){
				alert("Thank you for your comments."+(parseInt(data)==1?"\n They have been received and will be reviewed shortly.":""));
				//route differently for immediately approved comments, and moderated comments
				if(parseInt(data)==2){ //if the comment is immediately live, reload the page to show it
					//tmp=window.location.href.split('#'); window.location=tmp[0]+"#comments"; window.location.reload();
					tpl=$("#cmtTpl"+cID).clone(false).attr('id','cmt'+(new Date().getTime()));
					tpl.html(tpl.html().replace('%NAME%',$("#nm"+cID).val()));
					tpl.html(tpl.html().replace('%DATE%',(new Date().toLocaleDateString())));
					tpl.html(tpl.html().replace('%COMMENTS%',$("#cmt"+cID).val().replace(/\n/g, '<br />')));
					tpl.appendTo($('#cmtAdd'+cID));
					$("#curCmtCt"+cID).html(parseInt($("#curCmtCt"+cID).html())+1); //update the comment count
					if($("#bblCmtCt"+cID).length!=0){$("#bblCmtCt"+cID).html(parseInt($("#bblCmtCt"+cID).html())+1);} //update the bubble comment count if available
				}//else{ //if the comments require review, simply clear the form and hide it if requested
				$("#em"+cID).val(''); $("#nm"+cID).val(''); $("#cmt"+cID).val('');
				if(ckCaptcha==1){grecaptcha.reset();} 
				if(toggleInput==1){toggleContDiv('ac'+cID,'ADD COMMENT','','CANCEL COMMENT','','',300,0);}
			}else{
            err=data!='0'?data:"Sorry, your comments could not be submitted. Please try again.";
				alert(err);
			}
		break;
	}
}

//SHADOWBOX OVERLAY CONTROL
var sbContent=""; //variable to hold current shadowbox content path

function openOverlay(oPlayer,oTitle,oContent,oWidth,oHeight,pgHash){
	//set defaults for any missing arguments
	if(typeof oPlayer=='undefined' || oPlayer==0){oPlayer='iframe';}
	if(typeof oTitle=='undefined' || oTitle==0){oTitle='';}
	if(typeof oContent=='undefined' || oContent==0){oContent='';}
	if(typeof oWidth=='undefined' || oWidth==0){oWidth=700;}
	if(typeof oHeight=='undefined' || oHeight==0){oHeight=525;}

	//if the current page is under https and we're opening an iframe, make sure the iframe is also under https
	if(oPlayer=='iframe' && httpsPg==1 && oContent.indexOf('https')==-1){oContent+=(oContent.indexOf('?')==-1?'?':'&')+'https=1';}
	//indicate that this is an overlay page
	if(oPlayer=='iframe' && oContent.indexOf('/')==0){oContent+=(oContent.indexOf('?')==-1?'?':'&')+'olpg=1';}
	//update browser URL has if required
	if(typeof top.curURL!='undefined' && typeof pgHash!='undefined' && pgHash!='' && pgHash!=0 && (typeof alwaysSkipGoPage=='undefined'||alwaysSkipGoPage==0)){
		if(pgHash==1){pgHash=encodeURIComponent(oContent).replace(/\./g, '%2E')+'.'+oWidth+'.'+oHeight;}
		top.goPage(top.curURL+'#ol.'+pgHash);
	}

	//redirect YouTube videos to use new inline overlay system, which allows greater control and autoplay on desktop 
	//if(mobileOrTabletDevice!=1 && inAdminCMS!=1 && oPlayer=='iframe' && oContent.indexOf('youtube.com/embed')!==-1){
   if(mobileOrTabletDevice!=1 && inAdminCMS!=1 && oPlayer=='iframe' && oContent.indexOf('youtu')!==-1){
		ytLink=oContent.split('?'); //only send the bare URL - parameters will be managed in the media_embed script
		mWidth=oWidth?oWidth:(vWidthHD?vWidthHD:960);
		mHeight=mWidth*.5625; //use youtube standard aspect ratio regardless of supplied height
		$("#flPopDiv").addClass("popMedia");
		flPad=parseInt($("#flPopDiv #flPopContentDiv").css('paddingLeft'))*2; //include any content padding in the total width value for the overlay window - css 'padding' DOES NOT WORK in FIREFOX, must be side contextual
		flPopWidth=flPad+mWidth; //console.log('showPopDiv');
		showPopDiv('fl','','','','',1,(mobileOrTabletDevice==1?0:1),'',1,'/_libs/media_embed.php?ret=overlay&html5player=1&autostart=1&src='+encodeURIComponent(ytLink[0])+'&tp=youtube&ht='+mHeight+'&wt='+mWidth+'&pop=fl&ttl='+encodeURIComponent(oTitle),flPopWidth);
		return;
	}
		
	toggleBkgdVideoPlay('stop');
	
	//if the current player is swf, and the file is an MP3 file, AND we're on a mobile device, play the media directly
	if(oPlayer=='swf' && mobileOrTabletDevice==1 && oContent.indexOf('.mp3')!=-1 /*oContent.indexOf('dewplayer')!=-1 appleDevice==1*/){
		mp3PathStart=oContent.indexOf('mp3=');
		mp3PathEnd=oContent.indexOf('.mp3');
		var mp3Path=oContent.substring(mp3PathStart+4,mp3PathEnd+4);
		top.location.href=mp3Path;
		return;
	}

	//if this is a Youtube or Video video, attempt to maintain the requested aspect ratio if the window is smaller than the provided width or height
	if(oContent.indexOf('youtu')!=-1||oContent.indexOf('vimeo')!=-1){
		//https://developers.google.com/youtube/iframe_api_reference - NO WAY TO AUTOSTART ON MOBILE
		//if(oContent.indexOf('youtu')!=-1){oContent=oContent.replace('/embed/','/watch?v=');/*console.log(oContent);return;*/}
		//if(mobileOrTabletDevice==1){top.location.href=oContent;return;} //directly play the video if on a mobile device and do not open the overlay
		if($(window).width()<oWidth||$(window).height()<oHeight){ //RESIZING UPDATED 2-3-22 - DBH
			hRatio=oHeight/$(window).height();
			wRatio=oWidth/$(window).width();
			if(hRatio>wRatio){
				oWidth=Math.round(oWidth*($(window).height()/oHeight));
				oHeight=$(window).height();
			}else{
				oHeight=Math.round(oHeight*($(window).width()/oWidth));
				oWidth=$(window).width();
			}
			//console.log(oHeight+','+oWidth);
		}
		/*if($(window).width()<oWidth||$(window).height()<oHeight){ //DOESN'T WORK CORRECTLY
			largestDimension=oWidth>oHeight?'w':'h';
			ratio=largestDimension=='w'?oHeight/oWidth:oWidth/oHeight;
			oWidth=largestDimension=='w'?$(window).width():$(window).height()*ratio;
			oHeight=largestDimension=='h'?$(window).height():$(window).width()*ratio;
		}*/
	}
   
	//save the currently loading content in the sbContent variable for use below
	sbContent=oContent; 
	//open overlay
	Shadowbox.open({
        player:     oPlayer,
		title:      oTitle,
		content:    oContent,
		width:      oWidth,
		height:     oHeight,
		options:	{onOpen:sbOpening,onClose:sbClosing}
	});
}

//functions to check that shadowbox content was successfully loaded, and force it to load if not - NEEDED FOR CHROME AND SHADOWBOX CONTENT THAT LOADS ON PAGE LOAD
function sbOpening(ele){setTimeout(sbOpenedCk,2000);}

function sbClosing(ele){toggleBkgdVideoPlay('play');/*console.log('shadowbox closing');*/}

function sbOpenedCk(){
	//alert($("#shadowbox_content").contents().find('html').html());
	if(sbContent.indexOf('youtu')!=-1||sbContent.indexOf('vimeo')!=-1){return;} //do not attempt to check youtube or vimeo content - cross domain restriction error
	if($("#shadowbox_content").contents().find('html').html()=='<head></head><body marginwidth="0" marginheight="0"></body>'){$("#shadowbox_content").attr('src',sbContent);}
}
	
//function to automatically close the shadowbox overlay when the playing video is completed
function closeShadowboxVid(){
	if(top.closeShadowboxInt==null || top.closeShadowboxInt==0){top.closeShadowboxInt=setInterval('closeShadowboxVid();',500);}
	vidState=shadowbox_content.getConfig().state;
	//alert('vid state='+vidState);
	if(vidState=='COMPLETED'){clearInterval(top.closeShadowboxInt);top.Shadowbox.close();}
}


//FULLY AJAX SYSTEM FOR LOADING DYNAMIC GALLERY OVERLAYS 
function lg(gID,gTable,gImg,updateURL,generateImages,sglTitle,gReset,ordByTitle){
   if(typeof gReset =='undefined'){gReset=0;}
   if(typeof ordByTitle =='undefined'){ordByTitle=0;}
   Shadowbox.clearCache();//1-17-24 NFI - always clear the cache! helps avoid unintended reopening overlay BLANK if clicking through too fast
	//load the selected gallery if needed
	gRef="gal_"+gTable+gID; gClass=$("."+gRef);
   if(gReset){//console.log('sb reset'); //1-14-24 - added for NFI em-archive to reload gallery div when new images are added via ajax
      if($('#'+gRef+'Div').length>0){$('#'+gRef+'Div').remove();/*Shadowbox.clearCache();*/}
      return;
	}else if($('#'+gRef+'Div').length>0){ //load the gallery HTML if already retrieved by ajax and available
		if(typeof gSlidePause=='undefined' || gSlidePause==0){gSlidePause=4;}
		if(gClass.length){//console.log('sb setup');
			Shadowbox.setup(gClass,{gallery:gRef,slideshowDelay:gSlidePause,continuous:true});
			gCurImages=$('#'+gRef+'Div a'); //console.log($(gCurImages).length);
			top.Shadowbox.open(gCurImages[gImg?gImg:0]);
			if(updateURL==1){goPage(top.curURL+'#gc.'+gTable+'.'+gID);}
		}
	}else{ //if gallery HTML is not yet available, load it here via ajax
      //console.log('sb generate');
		$.get("/content/pages/gallery.php?ol=1&id="+gID+"&tbl="+gTable+"&genImgs="+generateImages+(ordByTitle?"&ordByTitle=1":"")+(sglTitle?"&sglTitle="+encodeURIComponent(sglTitle):""),{},function(data){//alert('data='+data);
			if(data==""||data.indexOf('<div')!==0){
				alert('Sorry, the gallery could not be loaded.');return;
			}else{//alert(data);
				if($('#'+gRef+'Div').length>0){$('#'+gRef+'Div').remove();} //remove gallery data if it already exists 
				$("body").append(data); lg(gID,gTable,gImg); return;
			}
		});
	}
   curGalleryOL=gRef; //1-17-24 NFI - track the current or most recently opened gallery overlay ref
}

function doFakeClick(eleID,area){
	anchorObj = area=='popWin'?popWin.document.getElementById(eleID):document.getElementById(eleID);
	var evt = area=='popWin'?popWin.document.createEvent("MouseEvents"):document.createEvent("MouseEvents"); 
	evt.initMouseEvent("click", true, true, window, 0, 0, 0, 0, 0, false, false, false, false, 0, null); 
	var allowDefault = anchorObj.dispatchEvent(evt);
}

//media play function	
function mp(mFile,mTitle,mWidth,mHeight,mType,pgHash,S3,forceIframe){ //console.log('mp mFile: '+mFile+', mType: '+mType); //alert('in mp, Shadowbox='+Shadowbox);
	// ## mType KEY: 0-> SD video, 1-> HD video, 2-> audio ## //
	mType=parseInt(mType);
	if(mTitle==null){mTitle="";}
   if(S3==null){S3=0;}
	//if medida height and/or width were not sent, use the default values for audio, SD or HD content
	if(mHeight==null||mHeight==0){mHeight=(mType==2?(html5Audio==1&&noHTML5Media!=1?60:20):(mType==1||mType==3?(vHeightHD?vHeightHD:540):(vHeightSD?vHeightSD:480)));}
	if(mWidth==null||mWidth==0){mWidth=(mType==2?(html5Audio==1&&noHTML5Media!=1?360:200):(mType==3?parseInt((mHeight/16)*9):(mType==1?(vWidthHD?vWidthHD:960):(vWidthSD?vWidthSD:640))));}
   //console.log('mHeight: '+mHeight+', mWidth: '+mWidth);
	//add the standard video filepath to the mFile variable if it does not already have a path included - NOTE this is only used for non-encrypted plain text media files
	mPath=(mFile.indexOf('enc|')!=0 && mFile.indexOf('/')!=0?'/_uploads/_media_uploads/':'')+mFile; //console.log(mPath);
	//create a direct video stream if this is an apple mobile device - NOTE - DIRECT PLAY ON ANDROID DEVICES OPENS A NEW BROWSER PAGE TO PLACE AND OFFERS DOWNLOAD OPTION
	//if(mType!=2 && appleDevice==1 && mobileDevice==1 /*mobileOrTabletDevice==1)*/){ //console.log('direct play'); 
	//	$.get("/_libs/media_embed.php?",{'enc':mPath},function(dPath){top.location.href='/_libs/media_embed.php?dp='+dPath;/*console.log('/_libs/media_embed.php?dp='+data);*/});
	//	return;
	//generate HTML5 playback if available (and not disallowed)
	//}else if(noHTML5Media!=1 && ((mType!=2 && html5Video==1) || (mType==2 && html5Audio==1))){
		if(inAdminCMS==1||forceIframe==1){
			Shadowbox.open({player:'iframe',title:mTitle,content:'/_libs/media_embed.php?ret=doc&html5player=1&autostart=1&src='+encodeURIComponent(mPath)+'&S3='+S3+'&tp='+(mType==2?'audio':'video')+'&ht='+mHeight+'&wt='+mWidth,height:mHeight,width:mWidth});
		}else{ //console.log('showPopDiv');
			$("#flPopDiv").addClass("popMedia");
			flPad=parseInt($("#flPopDiv #flPopContentDiv").css('paddingLeft'))*2; //include any content padding in the total width value for the overlay window - NOTE that "padding" DOES NOT WORK IN FIREFOX - so using just one side, which does
			flPopWidth=flPad+mWidth; //console.log('mWidth: '+mWidth+', flPad: '+flPad+', flPopWidth: '+flPopWidth);
         //flPopHeight=mType==3?mHeight:0;
         showPopDiv('fl','','','','',1,(mobileOrTabletDevice==1?0:1),'',1,'/_libs/media_embed.php?ret=overlay&html5player=1&autostart=1&src='+encodeURIComponent(mPath)+'&S3='+S3+'&tp='+(mType==2?'audio':'video')+'&ht='+mHeight+'&wt='+mWidth+'&pop=fl&ttl='+encodeURIComponent(mTitle),flPopWidth);
		}
   //}
	//if pgHash was sent, then we update the Hash in the browser URL as well
	if(typeof top.curURL!='undefined' && typeof pgHash!='undefined' && pgHash!='' && pgHash!=0 && (typeof alwaysSkipGoPage=='undefined'||alwaysSkipGoPage==0)){
		top.goPage(top.curURL+'#ov.'+mType+'.'+encodeURIComponent(mFile));
	}
}

function updateCompProgBar(progData){
	//alert('updateCompProgBar, progData= '+progData);
	progData=progData.split('|');
	//if compData[0]>=100 then reload the page - but ONLY if a popWin is not open
	if(parseInt(progData[0])>=100 && popWin==0){
		//alert('refresh panel');
		top.refreshPanel(); //setTimeout("top.refreshPanel()",1500);
	}else{
		//otherwise update the progress bar
		$("#uploadProgBar_"+progData[1]).progressCtrl(parseInt(progData[0]));
	}
}

function firstCharUpper(txt){
	return txt.substr(0,1).toUpperCase()+txt.substr(1);
}

function addCommas(nStr){
	nStr += '';
	x = nStr.split('.');
	x1 = x[0];
	x2 = x.length > 1 ? '.' + x[1] : '';
	var rgx = /(\d+)(\d{3})/;
	while (rgx.test(x1)) {
		x1 = x1.replace(rgx, '$1' + ',' + '$2');
	}
	return x1 + x2;
}

function addInputField(col){
	if(popWin.$('#'+col+'Inputs')!=null){
		popWin[col+'Ct']++;
		addHTML='<div style="padding:3px 0px 3px 30px;"><nobr><span class="bodySmallPlain">'+popWin[col+'Label']+' '+popWin[col+'Ct']+':</span> ';
		addHTML+='<input type="text" name="'+col+'_'+popWin[col+'Ct']+'" id="'+col+'_'+popWin[col+'Ct']+'" value="" style="width:440px;" /></nobr></div>';
		popWin.$('#'+col+'Inputs').append(addHTML);
		//also increment the input line count tracking hidden input variable
		//alert(popWin.$('#inputCt__'+col).attr('value'));
		popWin.$('#inputCt__'+col).attr('value',popWin[col+'Ct']);
		//alert(popWin.$('#inputCt__'+col).attr('value'));
	}
}

function jqueryScroll(anchorID,speed,showPageHash){
	if(speed==null){speed=800;}
	$.scrollTo('#'+anchorID,speed,{easing:'easeInOutQuart',axis:'y',onAfter:function(){if(showPageHash==1){goPage('#'+anchorID);}}});
}

function goPage(page){
	//window.top.location=page;
	window.location=page;
}

function assocUpdate(frameID,inputID,area){ //console.log('assocUpdate, area: '+area+', inputID:'+inputID+', frameID: '+frameID);
	pathPrefix=getPathPrefix(area,1);
	framePrefix=getPathPrefix(area,0);
   //console.log('frameID: '+frameID); console.log(framePrefix.frames[frameID]);
   //if(document.getElementById('myIframeId')!== null){
   if(framePrefix.frames[frameID]){//console.log('frame exists, continue');
	   assocString="";
      items=framePrefix.frames[frameID].document.getElementsByTagName('input');
      for(i=0;i<items.length;i++){
         if(items[i].checked){
            if(assocString!=""){assocString+="~";} //tilda separate values
            assocString+=items[i].name;
         }
      }
      //now attach any value found for associated items to the database input variable
      pathPrefix.tableForm[inputID].value=assocString; //console.log(assocString);
   }
	return true;
}

function leaveDiv(e,divName) {
if (!e) var e = window.event;
var tg = (window.event) ? e.srcElement : e.target;
if (tg.nodeName != 'DIV'){return;}
//now work backwards from the current target to make sure we arent in a sub object from the actual target div
var reltg = (e.relatedTarget) ? e.relatedTarget : e.toElement;
while (reltg != tg && reltg.nodeName != 'BODY'){
	reltg= reltg.parentNode;
	if (reltg== tg){return;}
}
// Mouseout took place when mouse actually left layer
// Handle event
//alert('mouse out of div');
//hidediv("dropdown_menu");//another fx that works fine
toggleDivVisible(divName,0)
}


function toggleDivShow(divName,animDur){
	//alert('in toggleDivShow'); 
	if(divObj=findObjectPath(divName)){
		displayChange = (divObj.style.display == 'none') ? 'block' : 'none';
		divObj.style.display=displayChange;
		fixIEBug();
	}
}	

function toggleDivVisible(divName,direction){
	//alert('in toggleDivVisible'); 
	if(divObj=findObjectPath(divName)){
		//alert(divObj);
		if(direction=='1'){divObj.style.display='block';}
		if(direction=='0'){divObj.style.display='none';}
		fixIEBug();
	}
}


function toggleTransp(objName,direction){
	if(obj=findObjectPath(objName)){
		//alert(obj.name);
		if(direction=='1'){ 
			obj.setAttribute("class", "semiTransparent");
			obj.setAttribute("className", "semiTransparent");
		}
		if(direction=='0'){
			obj.setAttribute("class", "opaque");
			obj.setAttribute("className", "opaque");
		}
	}
}


function assocListUpdate(colName,area){
	//alert('in assocListUpdate');
	pathPrefix=getPathPrefix(area,1);
	framePrefix=getPathPrefix(area,0);
	assocString="";
	//assocList=framePrefix.frames['iframeList_'+colName].document.getElementsByTagName('input');
	alert(framePrefix.frames[colName+'_iframe'].document);
	assocList=framePrefix.frames[colName+'_iframe'].document.getElementsByTagName('input');
	for(i=0;i<assocList.length;i++){
		if(assocList[i].checked){
			//tilda separate values
			if(assocString!=""){assocString+="~";}
			assocString+=assocList[i].name;
		}
	}
	//alert(assocString);
	//alert(pathPrefix.tableForm['db__'+colName]);
	//now attach any value found for associated items to the hidden input element for this variable
	pathPrefix.tableForm['db__'+colName].value=assocString;
	//alert(pathPrefix.tableForm['db__'+colName].value);
	return true;
}


function toggleOpenNavFS(togVal){
	openFSobj=findObjectPath('openNavFS');
	//alert(openFSobj);
	if(openFSobj!=null){openFSobj.value=togVal;}
}


function updateTabState(navTab,newFlag,updateNav){
	//alert('in updateTabState, navTab='+navTab+" newFlag="+newFlag);
	//this function allows javascript to update the tabFlag entry in the navMainData array
	navTabs=navTab.split("__");
	for(i=0;i<navMainData.length;i++){
		if((navObj=findObjectPath(navMainData[i][1],'navTop')) && (navMainData[i][1]==navTabs[0])){
			//the nav tab was found, so update the tabFlag
			navMainData[i][4]=newFlag;
			//now update the nav bar, and exit the function
			if(updateNav){
				if(navObj && navMainData[i][4]=='dead'){
					navObj.className='headerNavDead';
				}else if(navObj && navMainData[i][4]=='done'){
					navObj.className='headerNavDone';
				}
			}
			break;
		}
	}
}


function goNavFrame(navTab,filePath,updateNav,linkVars){
	//alert('in goNavFrame');
	//navMainData and navSubData are arrays created by the navTop.php script - curAccessArea holds the current accessArea name
	decision=true;
	//first see if there are any warnings or pre-processing required for the area we are GOING TO
	switch(navTab){
		case "adminPanels":
			//reset the default admin panel for initial display
			//if(defAdminPanel==null){defAdminPanel=0;}
			if(defAdminObj=findObjectPath("defAdminPanel",'navTop')){parseInt(defAdminPos=defAdminObj.value);}else{defAdminPos=0;}
			//if(selectObj=findObjectPath('panelList','navTop')){selectObj.options[defAdminPanel].selected=1;}
			if(selectObj=findObjectPath('panelList','navTop')){selectObj.options[defAdminPos].selected=1;}
			if(addRecsObj=findObjectPath('addRecords','navTop')){addRecsObj.style.display='none';}
			//update the default top panel controls for this new admin panel
			//top.switchPanels(1);
		break;
	}
	//alert('next step');
	//next see if there are any warnings or pre-processing required for the area we are LEAVING (curAccessArea is the CURRENTLY LIVE TAB)
	//alert(curAccessArea.indexOf('cciModules'));
	switch(curAccessArea){
		case "posasap":
		case "marketingMaterials__posasap":
			decision=confirm('Are you sure you want to leave P.O.S. ASAP?\nAny unsaved changes will be lost.');
		break;
	}
	if(curAccessArea.indexOf('cciModules')==0){
		decision=confirm('Are you sure you want to leave the current training module?');
	}
	//if the user didnt click cancel on an option dialog above, continue here
	if(decision==true){
		navArrayLoc=0;
		navTabs=navTab.split("__");
		//reset main and sub nav
		if(updateNav==1){
			titleObj=findObjectPath('navTitle','navTop');
			titleObj.innerHTML="";
			//subTitleObj=findObjectPath('navSubTitle','navTop');
			//subTitleObj.innerHTML="";
			//alert(navTabs[0]);
			//alert(navMainData.length);
			for(i=0;i<navMainData.length;i++){
				//toggle the sub nav if it exists
				if((subObj=findObjectPath(navMainData[i][1]+"_sub",'navTop')) && (navMainData[i][1]+"_sub"==navTabs[0]+"_sub")){
					subObj.style.display='block';
					subObj.className='headerSubMenu';
					//also set the correct sub menu link hilighting
					for(ii=0;ii<navSubData[navArrayLoc].length;ii++){
						if((subLinkObj=findObjectPath(navSubData[i][ii],'navTop')) && (navTab==navSubData[i][ii])){
							//alert('found sub');
							subLinkObj.className='headerSubLive';
							//update the sub title as well
							//subTitleObj.innerHTML='&nbsp;&#x203a; '+subLinkObj.innerHTML;
						}else if(subLinkObj){
							subLinkObj.className='headerSub';
						}
					}
				}else if(subObj){
					subObj.style.display='none';
					subObj.className='offScreen';
				}
				//toggle the main nav if it exists
				if((navObj=findObjectPath(navMainData[i][1],'navTop')) && (navMainData[i][1]==navTabs[0])){
					//capture the array position of this nav item
					navArrayLoc=i;
					//insert the correct title 
					titleObj.innerHTML=navMainData[navArrayLoc][3];
					//setup the correct CSS class
					navObj.className='headerNavLive';
				}else if(navObj && navMainData[i][4]=='dead'){
					navObj.className='headerNavDead';
				}else if(navObj && navMainData[i][4]=='done'){
					navObj.className='headerNavDone';
				}else if(navObj){
					navObj.className='headerNavLink';
				}
			}
		}
		//save the new accessArea variable
		curAccessArea=navTab; goString="";
		//now go to the requested nav frame
		if(filePath=='useRouter'){
			goString='/_libs/access_router.php?accessArea='+navTab+"&";
		}else if(filePath!=null && filePath!=''){
			goString=filePath+"?";
		}
		//add any GET link variables we need to pass along (mm_index uses this)
		if(linkVars!=null){goString+=linkVars;}
		//finally GO FORTH!.. unless filePath==none, in which case we simply wanted to update the nav
		//alert('goString='+goString);
		if(filePath!='none'){window.top.bottomFrame.location=goString;}
	}
}


function checkPopSize(){resizePopup(1,1,0,0,'modifyTable');}


function resizePopup(resizeHeight,resizeWidth,forceHeight,forceWidth,resizeObj){ 
   //console.log('resizePopup - resizeHeight: '+resizeHeight+',resizeWidth: '+resizeWidth+',forceHeight: '+forceHeight+',forceWidth: '+forceWidth);
	//if height or width force sizing was sent, use that
	if(resizeHeight==1 || resizeWidth==1){
		if(resizeObj!=null){refObj=resizeObj;}else{refObj='contentDiv';}
		divObj=findObjectPath(refObj,'popWin');
		h=divObj.offsetHeight; w=divObj.offsetWidth;
      //console.log('h: '+h+', w: '+w+', divObj:');console.log(divObj);
		//force the width or height if requested
		if(forceHeight!=null && forceHeight!=0){h=forceHeight;}
		if(forceWidth!=null && forceWidth!=0){w=forceWidth;}
		//enlarge the popup size - IE and FF require the large vertical extension - camino and safari could go with half or less of this amount
		//the horizontal extension is mostly for IE, but all benefit visually from a little more horizontal space
		//popWin.alert('popWin_h:'+popWin_h+', h:'+h);
		if(popWin_h>=(h+40)){resizeHeight=0;}else{h+=120;}
		if(popWin_w>=w){resizeWidth=0;}else{w+=40;} 
		//dont let the height get larger than the screen height or width minus 46
		//NOTE that if we have to reduce size in one dimension, enlarge the other dimension a bit to compensate for appearance of the resized dimension's scroll bar
		if(h>(screen.height-40)){h=screen.height-46;w+=35;}
		y=Math.round((screen.height - h)/2);
		if(w>(screen.width-40)){w=screen.width-46;h+=35;}
		x=Math.round((screen.width - w)/2);
		//now resize and reposition the popup window - ONLY continue if the new popwin width or height is different than the saved value
		if(resizeHeight==0){y=popWin_y;h=popWin_h;}
		if(resizeWidth==0){x=popWin_x;w=popWin_w;}
		popWin.moveTo(x,y)
		popWin.resizeTo(w,h);
		//save the current x,y,h & w
		popWin_x=x, popWin_y=y, popWin_h=h, popWin_w=w;
	}
	return
}


function calcHeight(){
  //find the height of the internal page
  var the_height=document.getElementById('the_iframe').contentWindow.document.body.scrollHeight;
 //change the height of the iframe
  document.getElementById('the_iframe').height=the_height;
}


function existingFileDownload(checkName,curFile,area){
	//if there is an image select menu for this checkName, then use its value for download, otherwise
	if(selectList=findObjectPath(checkName+"__select",area)){
		//alert('select list found');
		newFile=selectList.options[selectList.selectedIndex].value;
		//if the selection in the select menu has a value, then use it as the download image
		if(newFile!=""){curFile=newFile;}
	}
	location.href='/_libs/file_download.php?fcdwn=1&src='+curFile;

}


function toggleUnderline(checkName,toggle,area){
	if(textObj=findObjectPath(checkName,area)){
		switch(toggle){
			case 'over':
				textObj.style.textDecoration='underline';
				break;
				
			case 'norm':
				textObj.style.textDecoration='none';
				break;
		}
	}
}


function fileSelectStart(checkName,area){
	//function to automatically move a select list to a given entry based upon text found in the startField - good for moving around in huge select lists
	//alert('in fileSelectStart');
	selectList=findObjectPath(checkName+"__select",area);
	startField=findObjectPath("fileSelectStart",area);
	if(selectList!=null && startField!=null && selectList.selectedIndex==0 && startField.value!=""){
		//NOTE - if startField.value=="useCustomSelectStart", then call the customSelectStart function found in the site.js script
		if(startField.value=="useCustomSelectStart"){
			customSelectStart(checkName,area);
		}else{
			//alert('ok to reposition');
			for(ii=0;ii<selectList.options.length;ii++){
				if(selectList.options[ii].value.indexOf(startField.value)!=-1){
					//alert('found match');
					selectList.selectedIndex=ii-1;
					break;
				}
			}
		}
	}
}


function restrictSelect(checkName,area){
	//function to automatically restrict a list selection to selections whose value includes the value of the startField
	//alert('in fileSelectStart');
	selectList=findObjectPath(checkName+"__select",area);
	startField=findObjectPath("fileSelectStart",area);
	if(selectList && startField && selectList.selectedIndex!=0 && startField.value!=""){
		if(selectList.options[selectList.selectedIndex].value.indexOf(startField.value)==-1){
			selectList.selectedIndex=0;
		}
	}
}


function toggleFileDisplay(checkName,toggle,area,arg4,arg5){
	//alert('in toggleFileDisplay, checkName='+checkName);
	//get the file type, if there is one
	//alert('in toggleFileDisplay');
	if(fileType=findObjectPath(checkName+"__fType",area)){fType=fileType.value;}else{fType='file';}
	showFile="";hidePreview=0;
	switch(toggle){
		case "select":
			//reset the file upload, if there is one
			if(fileUpload=findObjectPath(checkName+"__new",area)){fileUpload.value="";}
			//reset remove checkbox if there is one
			if(removeBox=findObjectPath(checkName+'__remove',area)){removeBox.checked=0;}
			//modify the selection if needed
			if(selectList=findObjectPath(checkName+'__select',area)){
				selectFile=selectList.options[selectList.selectedIndex].value;
				if(selectFile==""){
					//if there is no saved image, set status to 'no image', otherwise revert to the saved image
					if(savedFile=findObjectPath(checkName+"__saved",area)){
						toggleFileDisplay(checkName,'saved',area);
						//revertToSaved(checkName,area);
					}else{
						//update the image status if there is one
						changeText('statDiv_'+checkName,'(no&nbsp;'+fType+')','#830000',area);
						showFile='/_images/shared/_xc_image_noUpload.jpg';
						hidePreview=1;
					}
				}else{
					//if the current selected image matches the saved image, say 'image ok', otherwise say 'new selection'
					if((savedFile=findObjectPath(checkName+"__saved",area)) && (savedFile.value==selectFile)){
						toggleFileDisplay(checkName,'saved',area);
					}else{
						//update the image status if there is one
						changeText('statDiv_'+checkName,'(new&nbsp;selection)','#A99228',area);
					}
				}
			}
			break;
		case "new":
			//reset the select list if there is one
			if(selectList=findObjectPath(checkName+"__select",area)){selectList.selectedIndex=0;}
			//reset remove checkbox if there is one
			if(removeBox=findObjectPath(checkName+'__remove',area)){removeBox.checked=0;}
			//update the image status if there is one
			changeText('statDiv_'+checkName,'(new&nbsp;upload)','#A99228',area);
			//show the upload image placeholder in the preview frame
			showFile="/_images/shared/_xc_image_uploadReady.jpg";
			break;
		case "remove":
			if(checkObj=findObjectPath(checkName+'__remove',area)){
				if(checkObj.checked==1){
					//reset the caption, if there is one
					if(fileCaption=findObjectPath("db__"+checkName+"_cap",area)){fileCaption.value="";}
					//reset the file upload, if there is one
					if(fileUpload=findObjectPath(checkName+"__new",area)){fileUpload.value="";}
					//reset file rename, if there is one
					if(fileRename=findObjectPath(checkName+"__rename",area)){fileRename.value="";}
					//reset the select list if there is one
					if(selectList=findObjectPath(checkName+"__select",area)){selectList.selectedIndex=0;}
					//update the image status if there is one
					changeText('statDiv_'+checkName,'(remove&nbsp;'+fType+')','#A99228',area);
					//show the upload image placeholder in the preview frame
					showFile="/_images/shared/_xc_image_remove.jpg";
					hidePreview=1;
				}else{
					//revert to the saved image (remove button wouldn't be available if there wasn't one)
					toggleFileDisplay(checkName,'saved',area);
					//revertToSaved(checkName,area);
				}
			}
			break;
		case "saved":
			//reset the file upload, if there is one
			if(fileUpload=findObjectPath(checkName+"__new",area)){fileUpload.value="";}
			//reset remove checkbox if there is one
			if(removeBox=findObjectPath(checkName+'__remove',area)){removeBox.checked=0;}
			//make sure we havge a saved image before continuing
			if(savedFile=findObjectPath(checkName+"__saved",area)){
				//if there is a select list, move it to the position of the saved image
				selectList=findObjectPath(checkName+"__select",area);
				//there may be a selectList input that IS NOT actually a select list, so determine that here
				if(selectList!=null){
					if(selectList.options!=null){
						//find the saved image in the list - then update the list to reflect that image and break out of the for loop
						for(ii=0;ii<selectList.options.length;ii++){
							if(selectList.options[ii].value==savedFile.value){selectList.selectedIndex=ii;break;}
						}
					}
				}
				//use the saved image in the image preview
				showFile=savedFile.value;
				//update the image status if there is one
				changeText('statDiv_'+checkName,'('+fType+'&nbsp;ok)','#174917',area);
			}
			break;
		case "matchField":
			//NOTE - this is currently incompatible with popups wherein the image list is available as a select list BECAUSE in those cases, the javascript image list is not created
			//alert(checkName+"__array");
			//if(selectList=findObjectPath(checkName+'__select',area)){selectList.value="";}
			fileArray=checkName+"__array";
			//if a file upload is selected, ignore this whole sectiontoggleContDiv
			if((fileUpload=findObjectPath(checkName+"__new",area)) && (fileUpload.value!="")){return;}
			//now search for file matches
			if((fieldObj=findObjectPath(arg4,area)) && (popWin[fileArray]!=null)){
				fieldText=fieldObj.value;
				for(inc in popWin[fileArray]){
					basename=popWin[fileArray][inc].split("/");
					filename=basename[basename.length-1];
					basename=filename.substr(0,filename.length-4);
					//check for a file match - use the arg5 suffix if sent
					if(arg5==null){arg5="";}
					if((fieldText+arg5)==basename){
					 	//alert('found match');
						showFile=popWin[fileArray][inc];
						changeText('statDiv_'+checkName,'('+fType+'&nbsp;ok)','#174917',area);
						changeText('dispFileName_'+checkName,' : '+filename,'#000000',area);
						//reset the file upload, if there is one
						if(fileUpload=findObjectPath(checkName+"__new",area)){fileUpload.value="";}
						if(removeImage=findObjectPath(checkName+"__remove",area)){removeImage.value="0";}
						if(selectList=findObjectPath(checkName+'__select',area)){selectList.value=showFile;}
						break;
					}
				}
				//if no matching file was found, change thte title accordingly
				if(showFile==""){
					changeText('statDiv_'+checkName,'(no&nbsp;'+fType+')','#830000',area);
					changeText('dispFileName_'+checkName,'','#000000',area);
					if(removeImage=findObjectPath(checkName+"__remove",area)){removeImage.value="1";}
					if(selectList=findObjectPath(checkName+'__select',area)){selectList.value="";}
				}
				break;
			}
			break;
	}	
	//now update the image display
	if(showFile==""){
		//only proceed if selectList exists and is in fact a list and not a hidden input
		if((selectList=findObjectPath(checkName+'__select',area)) && (selectList.type!='hidden')){
			showFile=selectList.options[selectList.selectedIndex].value;
		}else{
			showFile="/_images/shared/_xc_image_none.jpg";
		}
	}
	//alert(showFile);
	//toggle image preview visibility
	if(divObj=findObjectPath("filePrevTitle_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(divObj=findObjectPath("filePrevCont_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(divObj=findObjectPath("fileCapTitle_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(divObj=findObjectPath("fileCapCont_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(divObj=findObjectPath("cropSelWidthTitle_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(divObj=findObjectPath("cropSelWidthCont_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(divObj=findObjectPath("cropSelHeightTitle_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(divObj=findObjectPath("cropSelHeightCont_"+checkName,area)){divObj.style.display=(hidePreview==1?'none':'block');}
	if(hidePreview!=1){
		//now see if there is an anchor tag that we should scroll to
		scrollToAnchor("anchor_"+checkName,area);
		//update the preview pane
		if(previewFrame=findObjectPath("iframe_"+checkName,area)){
			//alert('found previewFrame');
			previewFrame.src='/_libs/image_output.php?src='+showFile+'&output=thumbDoc';
		}
	}
}


function openPopPreview(checkName,area){
	//capture the popup link data from the preview iframe and use it to open the media preview popup
	if(lData=top.frames[area]["iframe_"+checkName].document.getElementById('popLink')){
		//alert(lData);
		lData=lData.toString();
		lData=lData.substring(21,lData.length-1).split(',');
		for(x in lData){lData[x]=lData[x].substring(1,lData[x].length-1);}
		goURL(lData[0],lData[1],lData[2],lData[3],lData[4],lData[5]);
	}
}


function changeText(objID,newText,newColor,area){
	//alert('toggleContDiv');
	if(divObj=findObjectPath(objID,area)){
		divObj.innerHTML=newText;
		if(newColor!=0 && newColor!=null){divObj.style.color=newColor;}
	}
}


function toggleContDiv(checkName,openName,openColor,closeName,closeColor,area,animDur,togglePrev,doNudgeScroll){ //alert(checkName+', '+openName+', '+openColor+', '+closeName+', '+closeColor+', '+area+', '+animDur+', '+togglePrev);
	//get toggle div and signal references
	togDivObj=area=='popWin'?popWin.$('#contDiv_'+checkName):$('#contDiv_'+checkName);
	togImgObj=area=='popWin'?popWin.$('#divTogSign_'+checkName):$('#divTogSign_'+checkName);
	togTxtObj=area=='popWin'?popWin.$('#divTogTitle_'+checkName):$('#divTogTitle_'+checkName);
	animDur=animDur=='none'?0:(animDur==null?400:animDur);
	isOpening=togDivObj.css('display')=='none'?1:0;
	openName=openName.split('|'); //openName may contain both a name and instructions to toggle a graphic - 'someTitleTxt|1' or 'image' will invoke toggling an image
	//first switch the signal image and/or button text
	if(togImgObj.length>0){
      if(togImgObj.hasClass('divTogAnimate')){ //added 11-4-24 DAH console.log('animate this');
         if(togDivObj.css('display')=='none'){togImgObj.addClass('divTogOpen');}else{togImgObj.removeClass('divTogOpen');}
      }else{
         //if there is an image to toggle, do that here
         if(openName.length>1 || openName[0]=="image"){//alert('toggle a graphic'); alert('togDivObj.css(display)='+togDivObj.css('display'));
            newImgPath=stringReplace(togImgObj.attr('src'),(togDivObj.css('display')=='none'?'_closed':'_open'),(togDivObj.css('display')=='none'?'_open':'_closed'));
            togImgObj.attr('src',newImgPath);
         }
      }
	}
	//check for text title to update
	if(openName[0]!="" && openName[0]!="image"){
		curTxtObj=togTxtObj.length>0?togTxtObj:togImgObj; //use the divTogTitle_ID object if we also toggled a graphic
		if(isOpening==1){
			curTxtObj.html(openName[0]);
			if(openColor!=""){curTxtObj.css(openColor=='underline'?'text-decoration':'color',openColor=='underline'?'underline':openColor);}
		}else{
			curTxtObj.html(closeName);
			if(closeColor!=""||openColor=='underline'){curTxtObj.css(openColor=='underline'?'text-decoration':'color',openColor=='underline'?'none':closeColor);}
			scrollToAnchor("anchor_"+checkName,area); //now see if there is an anchor tag that we should scroll to
		}
	}
	togDivObj.animate({opacity:(isOpening?'show':'hide'),height:(isOpening?'show':'hide')},animDur,(area=='popWin'||!doNudgeScroll?'':(isOpening?function(){nudgeScroll(checkName);}:nudgeScroll))); //add nudgeScroll callback for non-popWin opening situations
	//if togglePrev argument was sent, then, using the arguments for this item, toggle the previously opened div
	if(togglePrev==1){
		//capture any existing toggle values
		prevTogDiv=curTogDiv;
		prevTogVals=curTogVals;
		//set new toggle values
		curTogDiv=isOpening==1?checkName:0;
		curTogVals=isOpening==1?new Array(checkName,openName.join('|'),openColor,closeName,closeColor,area,animDur):new Array();
		//if previous div needs to be toggled, proceed here
		if(prevTogDiv!=0 && prevTogDiv!=checkName && isOpening==1){//alert("toggle previous");
			if(prevTogVals.length==0){prevTogVals=new Array(prevTogDiv,openName[0],openColor,closeName,closeColor,area,animDur);}
			//if(prevTogVals[0]=='trigger'){$("#title_"+prevTogDiv).trigger('click');}else{
			toggleContDiv(prevTogVals[0],prevTogVals[1],prevTogVals[2],prevTogVals[3],prevTogVals[4],prevTogVals[5],prevTogVals[6],0);//}
		}
	}
	fixIEBug();
	return isOpening; //calling script may want to know whether we are opening or closing the current div
}


function nudgeScroll(checkName){
	//dont use the nudgeScroll on mobile devices
	if(typeof(mobileDevice) !== 'undefined'){if(mobileDevice==1){return;}}
	//get document scroll top position
	docScrollTop=$(window).scrollTop();
	//check for scroll top position of the currently animated object if available
	objScrollTop=0;
	if(checkName){//alert(checkName);
		togDivObjID=$('#encloseDiv_'+checkName).length>0?'#encloseDiv_'+checkName:($('#groupDiv_'+checkName).length>0?'#groupDiv_'+checkName:($('#contDiv_'+checkName).length>0?'#contDiv_'+checkName:''));
		if(togDivObjID){
			togDivObjPos=$(togDivObjID).offset();
			objScrollTop=parseInt(togDivObjPos.top);
		}
	}
	//move page position if needed to show top of newly opened object
	if(objScrollTop>0 && objScrollTop<docScrollTop){
		//alert(objScrollTop+' is less than '+docScrollTop);
		$(window).scrollTo(objScrollTop,300,{easing:'easeInOutQuad','axis':'y',onAfter:function(){}});
	}else{ //moving the vertical scroll position by a pixel helps remove artifacts that sometimes appear when browser needs to scroll up - 4/18/19 - IS THIS NEEDED ANYMORE?
		window.scrollTo(0,docScrollTop-1);
		window.scrollTo(0,docScrollTop);  //can we instantly move back to original position and still have the clean-up effect?
	}
}


//function to scroll document to a given anchor
function scrollToAnchor(anchorName,area){
	//alert(anchorName);
	//if(anchorObj=findObjectPath(anchorName,area)){
	anchorObj=findObjectPath(anchorName,area);
	if(anchorObj!=null && anchorObj!=""){
		//get the correct pathprefix
		pathPrefix=getPathPrefix(area,0);
		//NOTE that the getAnchorPosition script must be directly linked to whatever page is specified in the pathprefix 
		//(ie, popwin must have this script directly attached)
		scrollCoords=pathPrefix.getAnchorPosition(anchorName);
		//find the actual height of the popWin
		if(pathPrefix.innerHeight){
			frameHeight = pathPrefix.innerHeight;
		}else if(pathPrefix.document.documentElement && pathPrefix.document.documentElement.clientHeight){
			frameHeight = pathPrefix.document.documentElement.clientHeight;
		}else if(pathPrefix.document.body){
			frameHeight = pathPrefix.document.body.clientHeight;
		}
		//grab the current scroll position
		//scrollx = (pathPrefix.document.all)?pathPrefix.document.body.scrollLeft:pathPrefix.pageXOffset;
  		scrolly = (pathPrefix.document.all)?pathPrefix.document.body.scrollTop:pathPrefix.pageYOffset; 
		//now, if the desired anchor is below the window height, scroll down just enough to reveal that anchor
		if((frameHeight+scrolly)<scrollCoords.y){
			//alert('scrolly='+scrolly+' frameHeight='+frameHeight+' scrollCoords.y='+scrollCoords.y);
			pathPrefix.scrollTo(0,(scrollCoords.y-frameHeight)+10);
		}
	}
}


function triggerDateFilter(dateName,area){
	pathPrefix=getPathPrefix(area,1);
	radioSet=pathPrefix.forms['tableForm']['filter__'+dateName+'__dateRange'];
	//radioSet=findObjectPath('filter__'+dateName+'__dateRange',area);
	for(inc=0;inc<radioSet.length;inc++){
		if(radioSet[inc].value=='range'){radioSet[inc].checked=1;break;}
	}
}


function resizeOuterTo(w,h) {
 if (parseInt(navigator.appVersion)>3) {
   if (navigator.appName=="Netscape") {
    top.outerWidth=w;
    top.outerHeight=h;
   }
   else top.resizeTo(w,h);
 }
}


function checkChars(checkText,formCall){
//now check for illegal characters
	//charList=Array("~","$","&","?","@","\"","\\","�","�","�","�");
	charList=Array("~","$","&","?","@","\"","\\","�","i","�");
	for(i=0;i<charList.length;i++){
		if(checkText.indexOf(charList[i])!=-1){
			alert("Sorry, your text cannot contain the "+charList[i]+" character.");
			if(formCall){
				return false;
			}else{
				return;
			}
		}
	}
}

function fixIEBug(){
	//alert("in fixIEDbug")
	///Defeat IE6 fixed bug by opening and closing the last div
	if(x = document.getElementById('defeatIEBug')){
		currentStyle = x.style.display;
		newStyle = (currentStyle == 'none') ? 'block' : 'none';
		x.style.display = newStyle;
		x.style.display = currentStyle;
	}
	return;
}

function goURL(url,target,popWidth,popHeight,resize,scrollbars,escapeParams){//console.log('goURL, url: '+url+', popWidth: '+popWidth+', popHeight: '+popHeight);
	if(escapeParams!=null){url+=encodeURIComponent(escapeParams);}
	//create the popup according to indended target
	switch(target){
		case 'top':
			window.location=url;
			break;
		case 'popup':
			//alert('here');
			//only a 'popup' target gets assigned the popWin variable, other popups (media previews, etc) are NOT tracked, as an open popWin may spawn those requests
			closePopup();
			popWin=0; popWin_h=0; popWin_w=0;
		case 'previewPop':
		case 'img_pop':
		case 'subPop':
			//set variable defaults
			if(!resize){resize=1;}
			if(!scrollbars){scrollbars=0;}
			if(!popWidth){popWidth=400;}
			if(!popHeight){popHeight=400;}
			var winLeft=parseInt((screen.width - popWidth)/2);
			var winTop=parseInt((screen.height - popHeight)/2);
			//alert('width=' + popWidth + ',height=' + popHeight + ',left=' + winLeft + ',top=' + winTop + ',resizable=' + resize +',scrollbars=' + scrollbars);
			tempWin=window.open('','','width=' + popWidth + ',height=' + popHeight + ',left=' + winLeft + ',top=' + winTop + ',resizable=' + resize +',scrollbars=' + scrollbars);
			if(target=="img_pop"){
				//img pops have a special setup here
				tempWin.document.write('<html><head><title>Image Window</title><meta http-equiv="Content-Type" content="text/html; charset=UTF-8"></head>');
				tempWin.document.write('<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">');	
				tempWin.document.write('<table id="imageTable" width="100%" height="100%" border="0" cellpadding="0" cellspacing="0"><tr><td align="center" valign="middle">');
				tempWin.document.write('<img src="'+url+'"><br /><img src="/_images/spacer.gif" width="1" height="10"><br />');
				tempWin.document.write('<input type="button" name="close" id="close" value="Close Window" onClick="JavaScript:window.close();" /></td></tr></table></body></html>');
			}else{
				//any other popup type, simply apply the sent URL
				tempWin.location=url;
			}
			tempWin.focus();
			//only set the popWin variable for a popup target
			if(target=="popup"){popWin=tempWin;}
			break;
	}
}


function clearFilter(area){
	//alert("in clearFilter, area="+area);
	//DONT CAPTURE THE OPEN DIVS - WANT THEM TO BE CLOSED WHEN PAGE IS RELOADED
	//openDivList=captureOpenDivs(area);
	pathPrefix=getPathPrefix(area,0);
   if(pathPrefix.document.getElementById('filterLoadingContainer')){
      pathPrefix.document.getElementById('filterLoadingContainer').style.display='block';
      pathPrefix.document.getElementById('filterActionContainer').style.display='none';
   }
	goAction=pathPrefix.document.tableForm.action;
	obj=findObjectPath("useSavedFilters","navBottom");
	if(obj){obj.value=0;}
	//SKIP THE SUBMIT ACTION, AND THUS RESET THE FILTERS
	//pathPrefix.location.href=goAction+"?curPage=1&newFilters=1&openDivs="+openDivList;
	pathPrefix.location.href=goAction+"?curPage=1";
}


function filterRecords(area,xlsOutput,customXLS,xlsDataColsOnly,xlsArgs,forcePage){
	//alert("in filterRecords, area="+area);
	pathPrefix=getPathPrefix(area,1);
   captureOpenDivs(area);
   //show loading button
   if(pathPrefix.getElementById('filterLoadingContainer')){
      pathPrefix.getElementById('filterLoadingContainer').style.display='block';
      pathPrefix.getElementById('filterActionContainer').style.display='none';
   }
	//setup filter tableForm action - add the xlsOutput variables if requested
	saveAction=pathPrefix.tableForm.action;
	saveTarget=pathPrefix.tableForm.target;
   newAction=pathPrefix.tableForm.action+"?curPage=1&newFilters=1"+(xlsOutput?"&xlsOutput="+xlsOutput+"&customXLS="+customXLS+"&xlsDataColsOnly="+xlsDataColsOnly+(xlsArgs?"&xlsArgs="+xlsArgs:""):"");
   //4-26-23 TLC HR - open a new page to show resulting HTML page - NOTE for this to work the current page filters must ALREADY allow viewing XLS output as a webpage
	if(xlsOutput && pathPrefix.getElementById('fExt_pg')!= null && (forcePage==1 || pathPrefix.getElementById('fExt_pg').checked)){
      pathPrefix.getElementById('fExt_pg').checked=1;
      pathPrefix.tableForm.target="_blank";
      //NOTE - adding the fExt DOES NOT mean that a spreadsheet page will be shown for the current panel EVERY TIME - to create a durable URL, the following URL would have to be used with all search criteria in the GET parameters
      //<site>/_panels/scripts/_xls_filters.php?curPanel=<panel>&fExt=pg<filters>
      newAction+='&fExt=pg';
   } 
   //process form submission & reset submit values
   pathPrefix.tableForm.action=newAction;
   pathPrefix.tableForm.submit();
   pathPrefix.tableForm.action=saveAction;
   pathPrefix.tableForm.target=saveTarget
   //reset filter buttons if xls output (no page reload)
   if(xlsOutput && pathPrefix.getElementById('filterLoadingContainer')){
      setTimeout(function(){
      pathPrefix.getElementById('filterLoadingContainer').style.display='none';
      pathPrefix.getElementById('filterActionContainer').style.display='block';
      },2500);
   }
}


function flipPage(selectList,area,goPage){
//alert("in flipPage, area="+area+" selectList="+selectList);
	captureOpenDivs(area);
	pathPrefix=getPathPrefix(area,1);
	//alert(pathPrefix.tableForm.action);
	goAction=pathPrefix.tableForm.action;
	if(!goPage){goPage=pathPrefix.tableForm[selectList].options[pathPrefix.tableForm[selectList].selectedIndex].text;}
	pathPrefix.tableForm.action=goAction+"?curPage="+goPage;
	//alert(pathPrefix.tableForm.action)
	pathPrefix.tableForm.submit();
}


function changeSort(sortBy,sortDir,area){
	//alert("in changeSort, area="+area+" sortBy="+sortBy);
	captureOpenDivs(area);
	pathPrefix=getPathPrefix(area,1);
	//update the sortBy and sortDir hidden inputs
	objBy=findObjectPath("sortBy","navBottom");
	objBy.value=sortBy;
	objToggle=findObjectPath("sortDir","navBottom");
	objToggle.value=sortDir;
	//now add the openDivs list and go!
	goAction=pathPrefix.tableForm.action;
	pathPrefix.tableForm.action=goAction;
	//alert(pathPrefix.tableForm.action)
	pathPrefix.tableForm.submit();
}


function captureOpenDivs(area){
	//alert("in captureOpenDivs");
	//capture a list of all open divs in openDivs array for the current resource page for use when the page reloads after the update
	top.openDivs=new Array();
	pathPrefix=getPathPrefix(area,1);
	/*x=pathPrefix.getElementsByTagName('div');
	for(i=0;i<x.length;i++){//alert(x[i].id+','+x[i].style.display);
		//record any open divs in the current resource so we can reopen these after the resource has ben updated
		//if(x[i].id.indexOf('contDiv_')>=0 && (x[i].style.display=='block')){//alert('open found');
		if(x[i].id.indexOf('contDiv_')>=0 && (x[i].style.display!='none')){alert('open found'); alert(x[i].style.opacity);
			top.openDivs[openDivs.length]=x[i].id;
		}
	}*/
	$("div",pathPrefix).each(function(){
		if(typeof($(this).attr('id'))!='undefined' && $(this).attr('id').indexOf('contDiv_')!=-1 && $(this).css('display')=='block'){
			//alert('found one: '+$(this).attr('id')+" "+$(this).css('display'));
			top.openDivs[openDivs.length]=$(this).attr('id');
		}
	});
}


function showOpenDivs(area){
	//alert('in show open divs, '+top.openDivs.length);
	reopenToggleDivCt=0; reopenToggleDiv=[];
	for(i in top.openDivs){
		//alert(top.openDivs[i]);
		pathPrefix=getPathPrefix(area,1);
		x=pathPrefix.getElementById(top.openDivs[i]);
		if(x!=null){
			//only increment the reopenToggleDivCt if the current div has a title onclick link - only top toggled collapsable content like categories should have this, not the filter div
			togDivCk=top.openDivs[i].replace('contDiv','title');
			if($("#"+togDivCk).length>0){
				reopenToggleDivCt++; reopenToggleDiv=top.openDivs[i];
			}
			x.style.display='block';
			//flip the toggle arrow if available
			togSign=top.openDivs[i].replace('contDiv','divTogSign');
			if(signalObj=findObjectPath(togSign,area)){
				//signalObj.src=stringReplace(signalObj.src,'_closed','_open');
				$(signalObj).attr('src',$("#"+togSign).attr('src').replace('_closed','_open'));
			}
			//switch toggle title text if available
			togTitle=top.openDivs[i].replace('contDiv','divTogTitle'); //alert(togTitle);
			if($("#"+togTitle).length>0){
				$("#"+togTitle).html($("#"+togTitle).html().replace('+ Show','- Hide'));
				$("#"+togTitle).html($("#"+togTitle).html().replace('+ Open','- Close'));
				$("#"+togTitle).html($("#"+togTitle).html().replace('Show','Hide'));
				$("#"+togTitle).html($("#"+togTitle).html().replace('Open','Close'));
			}
		}
	}
	//if there is only one div being opened, set it up as the current open toggle div
	if(reopenToggleDivCt==1){
		curTogDiv=reopenToggleDiv.replace('contDiv_','');
		str=$("#title_"+curTogDiv).attr('onclick').replace(/'/g,"").split(',');//alert(str[1]);
		curTogVals=new Array(curTogDiv,str[1],str[2],str[3],str[4],str[5],str[6]);
	}
	//reset the openDivs
	top.openDivs=new Array();
}


function clearText(objID,area,newClass,newType){//console.log('in clearText');
	if((curObj=findObjectPath(objID,area))!=null){
		curObj.value="";
		//if a newClass value was sent, apply this class to the current input
		if(newClass!=null && newClass!=0){curObj.className=newClass;}
		//if a new Type was sent, replace the current field with a new field of the new type
		if(newType){
		//if(isIE==true){
			//to get around the fact IE can not change the type property of an existing input, we create a new input object with the new type to replace the existing input.
			newClass=curObj.className;
			newSize=curObj.size;
			newWidth=curObj.style.width;
			//create new input object
			newObj = document.createElement('input');
			newObj.name=objID;
			newObj.id=objID;
			newObj.type=newType;
			newObj.value="";
			//now swap out old input, and pass old input class and size props to new input
			curObj.parentNode.replaceChild(newObj, curObj);
			curObj=findObjectPath(objID,area);
			curObj.className=newClass;
			curObj.size=newSize;
			curObj.style.width=newWidth;
			curObj.focus();
		//}else{
			//for non IE browsers, simply change the type property
			//curObj.type=newType;	
		//}
		}
		//run this here again - IE and safari have trouble with this - NOTE that safari does NOT retain focus if this field was reached via TAB... why? got me.
		curObj.focus();
	}
}


function clearAllText(area){
	//alert("in clearAllText");
	windowPrefix=window;
	if(area=='popWin'){windowPrefix=popWin;}else if(area!=null){windowPrefix=window[area];}
	//confirm to clear fields
	decision=windowPrefix.confirm('Are you sure you want clear all input fields?');
	if(decision){
		docForms=windowPrefix.document.forms;
		//alert("total forms="+docForms.length);
		//now walk though all form inputs, find text inputs and set their value=""
		for(i=0;i<docForms.length;i++){
		//alert("current form length="+docForms[i].length);
			for(ii=0;i<docForms[i].length;ii++){
				if(docForms[i][ii].type=="text" && docForms[i][ii].readonly==null){
					//alert("found text input, value="+docForms[i][ii].value);
					docForms[i][ii].value="";
				}
			}
		}
	}
}


function preloadImages(imageList) { 
	if(httpsPg!=1){//dont preload on https pages
		//alert('preloading images')
		var doc=document; //put the document object into a variable for abbreviated handling
		if(doc.images){ //if this browser is capable of finding document images, then proceed
			if(!doc.loadedImages) doc.loadedImages=new Array(); //if the loadedimages array doesn't yet exist, create it & attach it to the document object
			var i,len=doc.loadedImages.length; //set up variables
			for(i=0; i<imageList.length; i++){//cycle through the image paths passed as arguments and preload them
				doc.loadedImages[len]=new Image(); 
				doc.loadedImages[len++].src=imageList[i];//note that putting the ++ after "len" increments "len" AFTER the current expression is evaluated!
				//alert(doc.loadedImages.length + ' images have been preloaded');
			}
		}
	}
}


/*function changeImageURL() { 
	//alert('preloading images')
	var doc=document; //put the document object into a variable for abbreviated handling
	if(doc.images){ //if this browser is capable of finding document images, then proceed
		//alert("there are "+doc.images.length+" images in this document")
		for(i=0;i<doc.images.length;i++){
			startPath=doc.images[i].src
			//alert(startPath)
			if(startPath.indexOf("_images")==-1){
				valueArray=startPath.split("images")
				//alert("subPath= "+valueArray[valueArray.length-1])
				newPath="http://www.jennieoturkeystore.com/images"+valueArray[valueArray.length-1]
				doc.images[i].src=newPath
				//return
			}
			//return
		}
	}
}*/


function closePopup() {
	//alert('in closePopup');
	//make sure the popUp is gone and update the main database display
	if(popWin){popWin.close(); popWin=0; popWin_h=0; popWin_w=0;}
}


//controls images swaping for both mouseEnter & mouseLeave actions
function imageSwap(mouseDir,objID,area) { 
	//alert('in imageSwap')
	imageInfo=null;
	if ((imgObjPath=findObjectPath(objID,area))!=null){
  		switch (mouseDir) {
			case'enter':
  				newImgPath=stringReplace(imgObjPath.src,'_norm','_over');
				imgObjPath.src = newImgPath;
			break;
			case'leave':
  				newImgPath=stringReplace(imgObjPath.src,'_over','_norm');
				imgObjPath.src = newImgPath;
			break;
			case'down':
  				newImgPath=stringReplace(imgObjPath.src,'_over','_down');
				imgObjPath.src = newImgPath;
			break;
			case'up':
  				newImgPath=stringReplace(imgObjPath.src,'_down','_over');
				imgObjPath.src = newImgPath;
			break;
			case'enterLive':
  				newImgPath=stringReplace(imgObjPath.src,'_live','_over');
				imgObjPath.src = newImgPath;
			break;
			case'leaveLive':
  				newImgPath=stringReplace(imgObjPath.src,'_over','_live');
				imgObjPath.src = newImgPath;
			break;
			case'liveToNorm':
  				newImgPath=stringReplace(imgObjPath.src,'_live','_norm');
				imgObjPath.src = newImgPath;
			break;
			case'normToLive':
  				newImgPath=stringReplace(imgObjPath.src,'_norm','_live');
				imgObjPath.src = newImgPath;
			break;
			case'overToLive':
  				newImgPath=stringReplace(imgObjPath.src,'_over','_live');
				imgObjPath.src = newImgPath;
			break;
			default:
				//if the mouseDir argument is none of the above, then just replace the last section of the image path with whatever was sent
				imgSrc=imgObjPath.src.split("_");
				imgSrc.pop();
				imgSrc=imgSrc.join("_");
				imgObjPath.src=(imgSrc+=mouseDir);
			break;
		}
	}
}


//controls images swaping for both mouseEnter & mouseLeave actions
function newImage(imagePath,objID) { 
	//alert('in imageSwap')
	imageInfo=null;
	if ((imgObjPath=findObjectPath(objID))!=null){
  		//newImgPath=stringReplace(imgObjPath.src,'_over','_norm');
		imgObjPath.src = imagePath;
	}
}

//toggle a group of checkboxes
function toggleCheckboxes(togList,area){
	//if the togList argument is not an array, assume it is a single object name and convert it to an array here
	if(!isArray(togList)){togList=new Array(togList);}
	//continue only if there are values in the togList
	if(togList.length>0){
		togBtn=findObjectPath('ckBoxToggle',area);
		if(togBtn.value=="Check All"){
			for(i=0;i<togList.length;i++){
				ckObj=findObjectPath(togList[i],area);
				ckObj.checked = true ;
			}
			togBtn.value="UnCheck All";
		}else if(togBtn.value=="UnCheck All"){
			for(i=0;i<togList.length;i++){
				ckObj=findObjectPath(togList[i],area);
				ckObj.checked = false ;
			}
			togBtn.value="Check All";
		}
	}
}

//chk if an object is an array or not.
function isArray(obj){
	//returns true is it is an array
	if(obj.constructor.toString().indexOf("Array") == -1){return false;}else{return true;}
}

function findObjectPath(objID,area){
	//alert('finding object path')
	//alert('objID='+objID+' area='+area);
	var pathInfo;
	var pathPrefix;
	//first come up with a path prefix depending on where the object is
	pathPrefix=getPathPrefix(area,1);
	//now track down the element using the pathPrefix
	//return the appropriate object path depending on what browser we are using.
	if(pathPrefix.getElementById){
		//alert('found getElementByID, objID= ' + objID)
		pathInfo=pathPrefix.getElementById(objID);
	}else if (pathPrefix.all){
		//alert('found all, objID= ' + objID)
		pathInfo=pathPrefix.all[objID];
	}else if(pathPrefix.layers){
		//alert('found layers, objID= ' + objID)
		pathInfo=pathPrefix.images[objID];
	}else{ 
		//alert('unable to process DHTML on this browser')
		pathInfo=null;
	}
	//alert('pathInfo=' + pathInfo)
	return pathInfo;
}


function getPathPrefix(area,includeDoc){
	var pathPrefix;
	//create the window level path prefix
	if(!area){
		pathPrefix=window;
	}else{
		switch(area){
			
			case(""):
			case(0):
			case(null):
			pathPrefix=window;
			break;
			
			case("popWin"):		
			pathPrefix=popWin;
			break;
			
			case("navBottom"):
			pathPrefix=window.top.bottomFrame;
			break;
			
			case("navTop"):
			pathPrefix=window.top.topFrame;
			break;
			
			case("navBottomEmailer"):
			pathPrefix=window.top.bottomFrame.iframe_emailer;
			break;
			
			default:
			//if another area argument was sent,assume it is the name of the target frame 
			pathPrefix=window.top[area];
			break;
		}
	}
	//add the document element if requested
	if(includeDoc){pathPrefix=pathPrefix.document;}
	return pathPrefix;
}


//this is a script to modify a given string with the given new string info
function stringReplace(modifyString,findString,replaceString) {
	//alert('in stringReplace')
	var pos=0,len=findString.length;
	pos=modifyString.indexOf(findString);
	//using the 'while(pos != -1)' here allows us to escape if the 'findString' we are sending isn't found in the 'modifyString' at all
	while(pos != -1) {
		preString=modifyString.substring(0,pos);
		postString=modifyString.substring(pos+len,modifyString.length);
		modifyString=preString+replaceString+postString;
		pos=modifyString.indexOf(findString);
	}
	return modifyString;
}
