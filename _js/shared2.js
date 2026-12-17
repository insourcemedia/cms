//newer shared functions and setup - may not be used by some older sites

//SETUP VARIABLES MAY BE OVERWRITTEN OR UPDATED in site.js

//page setup/animation variables
var pageAnimProps={animDelay:400,delayInc:40,animFast2:250,animFast:300,animSlow:700} //other timing properties may be added to this object below

var skrollrActive=0;//$(".parallax-parent").length>0/*||$(".split-static-slides").length>0*/?1:0; //check for all classes that use skrollr
var skrollrObj=0;

var shadowBoxNoTouchEvents=1; //10-23-25 TLC

var waypointAnimations={};
var waypointAnimOffset='90%';

var lazyLoaderInstances={};
var lazyLoaderNoGroupLoad=1; //added 8-2-24 Orton - not sure when we would NOT want this 
var lazyLoaderNoFade=0; //added 9-29-5 TLC
var lazyLoaderGroupDelay=300;
var lazyLoaderThreshold=300;
var lazyLoaderFadeTime=600;

var bkgdVideoMobileShow=0; //whether or not to show background video on mobile
var bkgdVideoAnimDelayCustom=0;
var bkgdVideoLoadCustom=0; //11-21-25 TLC - delay background video loading until after first callout image has loaded
var bkgdVideoLoadAfterHero=0;
var bkgdVideoLoadReady=0;

//nav control variables
var noNavUpdate=0;
var navInitHeight=0;
var mobileNavActive=0;
var mobileNavNoToggle=0;
var mobileNavPosChangeSensitivity=13;
var mobileNavSavedScrollTop=-1; //setting to -1 will serve to stop the navBarUpdate function from running on page load
var mobileNavOpenNonFixedHeader=0; //set to 1 if the mobile nav header will NOT be in a fixed position when the mobile nav is open
var mobileNavCollapseUL=0; //for TLI - collapsing ul instead of div on top level mobile nav
var mobileNavItemAnimSpeed=50;
var mobileNavFullScreen=1;
var mobileNavSubTogCSS=0;

var mobileNavForceShowDistance=1.1;
var mobileNavAnimResizeDistance=.5;
var mobileNavForceShowOffset=0;
var mobileNavAnimResizeOffset=0;

var headerActive=0;
var headerFullHeight=0;
var headerSmallHeight=0;

//autoscroll variables
var autoScrollTimeoutInt=0;
var autoScrolling=0;
var autoScrollDisabled=0;
var autoScrollActive=!mobileOrTabletDevice && $(".autoScrollDiv").length>0 && !window.matchMedia("(max-width:800px)").matches?1:0;// at 800px wide we abandon some of the viewport full height divs so do not use auto scroll as it could pass by some content //console.log('autoScrollActive: '+autoScrollActive);
//var autoScrollActiveSave=0; //used to retain original autoScrollActive value when disbled during non-pg overlay visibility
var autoScrollAnimSpeed=900;
var autoScrollTimeoutWait=300;
var autoScrollMouseDownScrollTop=0;
var autoScrollSensitivity=10; //px of movement required by track pad or wheel to trigger auto scrolling
var autoScrollTriggered=0;
var autoScrollFullBlock=0;
var autoScrollPartialHeightPerc=0; //any element smaller than this percentage of window height will scroll up to align with window bottom instead of top

//page layout variables
var pageLayoutSizePrev='';
var pageLayoutSize=''; 
var pageLayout800=0;
var pageLayout600=0;
var pageLayoutOrient='';
var pageLayoutOrientChange=0;
var pageLimitedViewport=0;
var pageFadeBlockCustom=typeof pageFadeBlockCustom!='undefined'?pageFadeBlockCustom:0; //this may be set by an enclosing script
if(typeof disablePageFade=='undefined'){var disablePageFade=0;} //may be set in header-standard.php by site prefs
if(typeof pageFadeSpeed=='undefined'){var pageFadeSpeed=300;} //may be set in header-standard.php by site prefs
var pageLayoutNoResizeUpdate=0;
var pageFadeColorizeBkgd=0; //TLI
var pageInitScrollTop=0;

//overlay toggle variables
var overlayDivFreezePos=0;
var overlayDivScrollTopSaved=0;
var overlayDivFadeSpeed=300;
var popDivLoadingTimeout=0;
var popDivID=0; //NEED to convert this to track individial pop IDs in case multiple overlays are open
var popDivNoAjaxAdjust=0; //this may be set prior to an ajax call to prevent window adjustment once ajax process is complete - will be reset every time an ajax call is made
var popDivVertPos=0;

var noHashUpdate=0;
var prevWinHash=window.location.hash;

//setting staticPopTop will make all overlay popDivs top align relative the top of the window instead of centered in the window
var staticPopTop=0;
var curWindowWidth=0;
var curWindowHeight=0;
var popPosAdjustDelay=0; //7-25-24 NFI - add a slight delay for overlay display if requested (setup in site.js)

//function to open or close overlay windows when browser back/forward buttons are pushed - requires hash updates on overlay open
$(window).on('hashchange', function() { //console.log('hash change! '+window.location.hash);
   if(noHashUpdate){noHashUpdate=0;return;} //10-28-22 DONT process any hash actions if explicitly requested to skip
	var prevHashArgs=prevWinHash!=""?prevWinHash./*replace("#","").*/split('.'):[""];
	var newHashArgs=window.location.hash!=""?window.location.hash./*replace("#","").*/split('.'):[""];
	hashVal=newHashArgs.length>1?newHashArgs[0]:"#";
	//console.log(prevHashArgs[0]+', '+newHashArgs[0]);
	//CLOSE overlay
	if(popDivID!=0 && prevHashArgs[0].length==3 && (window.location.hash=="" || window.location.hash=="#-")){
		if(popDivID.indexOf(prevHashArgs[0].substr(1))!=-1 && $(prevHashArgs[0]+'PopDiv').length>0 && $(prevHashArgs[0]+'PopDiv').hasClass('popDivOpened')){
	 		hidePopDiv(prevHashArgs[0].substr(1),0);
		}
	}
	//OPEN overlay
	if(popDivID==0 && window.location.hash!="" && (prevWinHash=="" || prevWinHash=="#-")){//console.log('check open');
		if($(newHashArgs[0]+'PopDiv').length>0 && !$(newHashArgs[0]+'PopDiv').hasClass('popDivOpened')){//console.log('processHashAction: '+newHashArgs[0]);
	 		processHashAction(newHashArgs,0);
		}
	}
	//UPDATE overlay
	if(popDivID!=0 && prevHashArgs[0].length==3 && prevWinHash!=window.location.hash && $(newHashArgs[0]+'PopDiv').length>0){
		processHashAction(newHashArgs,0);
	}
	
	prevWinHash=window.location.hash;
});
//$(window).on('popstate'),function(){console.log('window popstate!');}

function generateRandomString(length){
   return Math.random().toString(36).substring(2, length + 2);
 }

function toggleMediaShare(mID){
	opening=$("#mediashare"+mID).css('display')=='none'?1:0;
	$("#mediashareBtn"+mID).css('display',(opening?'none':'block'));
	$("#mediashare"+mID).css('display',(opening?'block':'none'));
}

function addThisTog(divID,dir){
	if(dir=='show'){$("#addThisTogEnclose"+divID).addClass('addThisTogVisible');}
	if(dir=='hide'){$("#addThisTogEnclose"+divID).removeClass('addThisTogVisible');}
	//$("#addThisTogEnclose"+divID).animate({opacity:(dir=='show'?'show':'hide')},200);
}

function processHashAction(hashArgs,init){ //console.log('processHashAction');
	switch(hashArgs[0]){
		case '#dv':
			if($("#encloseDiv_"+hashArgs[1]).length>0){
				if(init==1){ openItem=0; openItemSub=0; //make sure NO previous openItem or openItemSub values are set, as this is an INIT call - everything should be closed
					//open the requested group and possibly sub group
					isSub=typeof hashArgs[2]!='undefined' && $("#encloseDiv_"+hashArgs[1]+"_"+hashArgs[2]).length>0?1:0;
					switchOpenGroup(hashArgs[1]+(isSub?'_'+hashArgs[2]:''),1,1,0,0,1,(isSub?'sub':''),init);
					//scroll the window to this item - set a timeout to give the div time to open (open time is set to 1 millisecond)
					setTimeout(
                  function(){
                     scrollToNavAware(openItemSub?openItemSub:openItem);
                     //window.location.hash=(openItemSub?openItemSub:openItem);
                  },100
               );
				}else{ //if this is not an initializing call, then run the updateDivGroup function
					updateDivGroup(hashArgs[1],(typeof hashArgs[2]!='undefined' && $("#encloseDiv_"+openItem+"_"+hashArgs[2]).length>0?'sub':''),0,1,1,0);
				}
			}
		break;
		case '#st'://store item detail
		case '#ac'://account item detail
		case '#ft'://floating item detail
		case '#fl'://full cover item detail
		case '#pg'://full page item detail
			showPopDiv(hashVal.substr(1),hashArgs[1],hashArgs[2],hashArgs[3],hashArgs[4],1); //open pop div overlay and DONT update the page URL	
		break;
		case '#ov': top.mp(decodeURIComponent(window.location.hash.substr(6)),'',0,0,parseInt(hashArgs[1])); break; //overlay video
		case '#ol': openOverlay('iframe','',(hashArgs[1].indexOf('http')==-1?'/'+hashArgs[1]:decodeURIComponent(hashArgs[1])),hashArgs[2],hashArgs[3]); break; //overlay page - width and height values will be sent as well
		case '#ts': openOverlay('iframe','','/forms/testimonial',460,380); break; //overlay testimonial form
		case '#gl': loadNewGallery(1,hashArgs[1]); break; //on-page gallery collection
		case '#gc': top.lg(hashArgs[2],hashArgs[1]); break; //overlay gallery collection
		case '#cr': showCareer(1,hashArgs[1]); break; //load career
		//case '#pr': showProject(1,hashArgs[1]); break; //load project
		case '#gh': toggleGridDetails(hashArgs[1]); break; //show grid item details
		case '#sl': loadNewSlide(1,hashArgs[1]); break; //load on-page slide
		case '#sc': //scroll to indicated hash
         if(typeof closeNavShowHash =='function'){closeNavShowHash(hashArgs[1]);}
         else if(typeof scrollToNavAware =='function'){scrollToNavAware(hashArgs[1]);}
			else{jqueryScroll(hashArgs[1]);}
		break; 
		default: if(init!=1 && hashArgs[0].indexOf("#")!=-1){goPage(hashArgs[0]);} break;
	}
}

function switchOpenGroup(groupID,togSign,togFade,closeOld,closeIfOpen,animDur,group,init){//alert("#contDiv_"+groupID+", display="+$("#contDiv_"+groupID).css('display'));
	if($("#"+groupID).length==0){return;/*element not found*/}
	//set variable defaults
	if(togSign==1){togSign='image';}
   togSignClose=togSign=='-'?'+':''; 
	if(animDur==null){animDur=300;}
	//if we are NOT closing previously open divs, simply proceed here to toggle the current div selection
	if(closeOld!=1 && init!=1){
		if($("#encloseDiv_"+groupID).hasClass('noCollapse')==false){
			curDivDisp=$("#contDiv_"+groupID).css('display'); //alert(curDivDisp);
			if(curDivDisp=='none'){
				$("#encloseDiv_"+groupID).addClass('encloseDiv'+($("#encloseDiv_"+groupID).hasClass('divSubEnclose')?'Sub':'')+'Live');
			}else{
				$("#encloseDiv_"+groupID).removeClass('encloseDiv'+($("#encloseDiv_"+groupID).hasClass('divSubEnclose')?'Sub':'')+'Live');
			}
			toggleContDiv(groupID,togSign,'',togSignClose,'',0,animDur);
		}
	}else{ //proceed here if closing previous divs and tracking open divs
		//if a top group, and a subgroup is open, close the subgroup as well (using most of the same function arguments as the top category)
		if(group!='sub' && openItemSub!=0){switchOpenGroup(openItemSub,1,1,1,1,animDur,'sub',init);}
		//if a subgroup is being opened, but the top group is NOT open, open the top group as well
		if(group=='sub'){
			topID=groupID.split('_');
			if(openItem!=topID[0]){switchOpenGroup(topID[0],1,1,1,1,animDur,'',init);}
		}
		//set oItem val
		if(group=='sub'){oItem=openItemSub;}else{oItem=openItem;} 
		//doOpen MUST be set here, after possible sub group updates above
		doOpen=1;
		//alert('group='+group+', groupID='+groupID+', oItem='+oItem+', openItemSub='+openItemSub+', openItem='+openItem);
		//if there is an open item, and it is the current item, or we are requested to close open items, close it here
		if(closeIfOpen==1 || groupID!=oItem){
			if(oItem!=0 && (groupID==oItem || closeOld==1) && $("#encloseDiv_"+oItem).hasClass('noCollapse')==false/* && $("#"+oItem).length>0*/){
				toggleContDiv(oItem,togSign,'',togSignClose,'',0,animDur);
				//reset the open item styling
				$("#encloseDiv_"+oItem).removeClass('encloseDiv'+($("#encloseDiv_"+oItem).hasClass('divSubEnclose')?'Sub':'')+'Live');
				//if we are simply closing an openItem, clear the openItem variable and stop any further group toggling
				if(groupID==oItem){ //alert('groupID==oItem, group='+group);
					if(group=='sub'){openItemSub=0;}else{openItem=0;}
					doOpen=0;
				}
				//alert('group='+group+', groupID='+groupID+', oItem='+oItem+', openItemSub='+openItemSub+', openItem='+openItem);
			}
			//now do the openening toggle if requested
			if(doOpen==1){//alert('do open, groupID='+groupID);
				if($("#contDiv_"+groupID).css('display')=='none'){
					toggleContDiv(groupID,togSign,'',togSignClose,'',0,animDur);
					$("#encloseDiv_"+groupID).addClass('encloseDiv'+($("#encloseDiv_"+groupID).hasClass('divSubEnclose')?'Sub':'')+'Live');
				}
				//set the openItem variable
				if(group=='sub'){openItemSub=groupID;}else{openItem=groupID;}
			}
		}
	}
}

function updateDivGroup(rID,group,altHash,closeOld,closeIfOpen,skipGoPage,togPlusMinus){
	//alert('updateDivGroup');
	if(mobileOrTabletDevice==1||(typeof openItemNeverClose!='undefined'&&openItemNeverClose==1)){closeOld=0;} //DONT close old in mobile (content may scroll too much) OR if globally prohibited (in header-standard.php)
	if(typeof closeOld=='undefined'){closeOld=1;}
	if(typeof closeIfOpen=='undefined'){closeIfOpen=1;}
	if(typeof togPlusMinus=='undefined'){togPlusMinus=0;}
	if(typeof alwaysSkipGoPage!='undefined'&&alwaysSkipGoPage==1){skipGoPage=1;}
	rID=String(rID);//must conver the rID value to a string for the split/join operation below
	switchOpenGroup(rID,(togPlusMinus?'-':1),1,closeOld,closeIfOpen,300,group,0);
	//if(group=='blog'){updateIframe();}
	if(skipGoPage!=1){
		//goPage(curURL+'#'+((typeof altHash!='undefined'&&altHash!=0)?altHash:'dv')+'.'+(group=='nosplit'?rID:rID.split('_').join('.')));
	}
}

function updateDivGroupMobile(rID,group,altHash,closeOld,closeIfOpen,animSpeed){ //rID=String(rID);
	//capture current scroll pos and window height
	winHeight=$(window).height();
	curScrollTop=$(document).scrollTop(); 
	//get final body height after accordion animations would be complete
	$('#contDiv_'+rID).css('display',openItem==rID?'none':'block');
	if(openItem!=0 && openItem!=rID){$('#contDiv_'+openItem).css('display','none');}
	finalHeight=$('body').height(); //finalHeight=$(document).height(); <- USE THIS?
	finalScrollTop=$("#"+rID).offset().top;
	//now put everything back
	$('#contDiv_'+rID).css('display',openItem==rID?'block':'none');
	if(openItem!=0 && openItem!=rID){$('#contDiv_'+openItem).css('display','block');}
	//if the scrolltop wont leave enough room left for the page to fill the window, move the scroll top immediately
	if(finalHeight-finalScrollTop<winHeight){
		finalScrollTop=finalHeight-winHeight-35; //NOTE - this 35px pad seems to be needed when testing on iPod - not sure what that's about...
		if(finalScrollTop<0){finalScrollTop=0;}
		$('body').scrollTop(finalScrollTop);
	}
	//if(finalScrollTop!=curScrollTop){$('html, body').animate({scrollTop:finalScrollTop},Math.round(animSpeed/2));}
	else if(rID!=openItem){setTimeout(function(){jqueryScroll(rID,200);},(animSpeed+100));} //IDEALLY THIS WOULD SIMPLY BE RUN AFTER THE ANIMATION IS COMPLETE
	//now animate the divs
	updateDivGroup(rID,group,altHash,closeOld,closeIfOpen,1,animSpeed);
}

function olPgOrNavOpen(overlayDiv){
   pgOL='pgPopDiv'; navOL='header-nav-mobile-container'; 
   if(overlayDiv=='openck'){ //return true if NEITHER page overlay or nav is open
      return $("#"+navOL).css('display')=='none'&&$("#"+pgOL).css('display')=='none'?0:1;
   }else{ //return true if the requested overlay is NOT already open
      return (overlayDiv==pgOL && $("#"+navOL).css('display')=='none')||(overlayDiv==navOL && $("#"+pgOL).css('display')=='none')?1:0;
   }
}

//function to toggle overlay divs - also collapse the page content so no background scrolling can take place if requested
//updated 7-15-21 NOPAIN - to only process toggle if no force open/close argument was sent
function toggleOverlayDiv(overlayDiv,freezePagePos,forceDisp,clearContainer){//console.log('toggleOverlayDiv: '+overlayDiv+', freezePagePos: '+freezePagePos+', forceDisp: '+forceDisp+', overlayDivScrollTopSaved: '+overlayDivScrollTopSaved);
   if(typeof forceDisp=="undefined"){forceDisp=0;}
   if(typeof clearContainer=="undefined"){clearContainer="";}
	newDispState='';
	if($("#"+overlayDiv).css('display')=='none'&&forceDisp=='hide'){return 'none';} //7-15-21
	if($("#"+overlayDiv).css('display')=='block'&&forceDisp=='show'){$(document).stop().scrollTop(0);return 'block';} //7-15-21
	pgOL='pgPopDiv'; navOL='header-nav-mobile-container'; //1-24-22 - ONLY process the body alterations for overlay setup IF there is not already one of the full page overlays open
	olProcess=olPgOrNavOpen(overlayDiv);
	if($("#"+overlayDiv).css('display')!='block'){ newDispState='block';
      $("body").addClass('overlay-div-opening');

      //7-31-25 - TLC v2 (and TWRP) if there is a header top banner that is NOT part of the header itself, and we use a fixed nav during mobile nav overlay open, 
      //then move the header-outer div up to the top of the viewport to cover the banner so there is no jump when the header goes from relative or absolute position to fixed
      if(overlayDiv==navOL && !mobileNavOpenNonFixedHeader && $("#header-top-banner").length>0 && $(document).scrollTop()<$("#header-top-banner").outerHeight()){
         if($("#header-outer").length>0 && $("#header-outer").css('position')=='relative' && $('#header').offset().top>0 && $('#header').css('position')!='fixed'){
            $("#header-outer").data('headerMoved',$("#header-top-banner").outerHeight()-$(document).scrollTop()); //console.log('move '+$("#header-outer").data('headerMoved'));
            $("#header-outer").animate({top:-$("#header-outer").data('headerMoved')},overlayDivFadeSpeed);
         }
      }

      if(olProcess){//console.log('save pos'); //1-20-22 DONT process this if opening an overlay while the mobile nav is also open
			if(freezePagePos==1){
				overlayDivFreezePos=1; 
				overlayDivScrollTopSaved=$(document).scrollTop();
			}
		}
		if($('body').height() > $(window).height()){
			$("#"+overlayDiv).addClass('overlay-with-scrollbars');
		}

      //run fade in animation
		$("#"+overlayDiv).stop().fadeIn(overlayDivFadeSpeed,function(){
			$("body").addClass('overlay-div-open');//$('#header').css({top:0});
			if(freezePagePos==1){
				$('.mobile-nav-collapse').addClass('content-collapse');
				$(document).stop().scrollTop(0);
				if(overlayDiv==pgOL && $("#"+navOL).css('display')!='none' && typeof toggleMobileNav=='function'){toggleMobileNav();} //1-24-22 - if opening a page overlay and the nav is open, close the nav
			}
		});
	}else{ 
		newDispState='none';
      $("body").removeClass('overlay-div-opening');

      //7-31-25 TLC/TWRP - if the header-outer div has been moved to accommodate a header top banner when opening the nav overlay, move it back to normal position
      if(overlayDiv==navOL && $("#header-outer").length>0 && $("#header-outer").data('headerMoved')){//console.log('move back');
         $("#header-outer").data('headerMoved',0);
         $('#header-outer').animate({top:0},overlayDivFadeSpeed);
      }

		//1-24-22 - switch the overlay to fixed position during fadeout so that it will retain its current scrolltop position - then revert to normal positioning once fadeout is complete
		olPos=$("#"+overlayDiv).css('position');
		$("#"+overlayDiv).css({position:'fixed',top:-$(document).scrollTop()}).stop().removeClass('overlay-with-scrollbars').fadeOut(overlayDivFadeSpeed,
         function(){
            $("#"+overlayDiv).css({position:'',top:0});
            if(clearContainer!=""){$(clearContainer).html('');}
         }
      );
		if(olProcess){//console.log('reset'); //1-20-22 DONT process this if closing an overlay while the mobile nav is also open
			$("body").removeClass('overlay-div-open');
			overlayDivFreezePos=0;
			if(freezePagePos==1){
				$('.mobile-nav-collapse').removeClass('content-collapse');
				$(document).scrollTop(overlayDivScrollTopSaved);
				if(typeof autoScrollTimeout=='function'){autoScrollTimeout();} //TLI autoscroll function
			}
		}
	}//console.log('toggleOverlayDiv end, olProcess: '+olProcess+', newDispState: '+newDispState+', overlayDivScrollTopSaved: '+overlayDivScrollTopSaved);
	return newDispState;
}

function hidePopDiv(popType,noPgUpdate,forceClose){ //console.log('hidePopDiv: '+popType);
   if(typeof popType=="undefined"){popType='pg';}
   if(popType=='all'){ //close any open standard overlay
      ckPops=['ac','pg','fl','ft','st'];
      for(i in ckPops){hidePopDiv(ckPops[i],noPgUpdate,forceClose);}
      return;
   }
   if(typeof forceClose=="undefined"){forceClose=0;}
   if(typeof pauseAnims!="undefined"){pauseAnims=0;}
   overlayDivFreezePos=0; //TLI
   //alert(popType);
   popDivID='#'+popType+'PopDiv';
   //if this popup has the popDivOpened class, assume it needs to be shut down
   if($(popDivID).hasClass('popDivOpened')||forceClose){
      //clear the hash from the URL
      if(window.location.hash!="" && noPgUpdate!=1){goPage(curURL+"#-");}
      //remove the popDivOpened class
      $(popDivID).removeClass('popDivOpened');
      //restart any inline (always playing) video as needed
      toggleBkgdVideoPlay('play');
      //process full page or modal overlays
      if(popDivID.indexOf('pg')!=-1){ //use the toggleOverlayDiv function for full page overlays
         toggleOverlayDiv(popDivID.substr(1),1,'hide',"#"+popType+"PopContentDiv");//7-15-21 added "hide" force action
      }else{
			if($("body").hasClass('overlay-div-open') && !olPgOrNavOpen('openck')){ //added for TLC facilities site, remove overlay-div-open if it exists but #pg overlay or nav is NOT open, assuming fl overlay uses overlayDivScrollTopSaved
				setTimeout(function(){
               $("body").removeClass('overlay-div-open');
               if(overlayDivScrollTopSaved){$(document).scrollTop(overlayDivScrollTopSaved);overlayDivScrollTopSaved=0;}
               hidePopDiv(popType,1,1);
            },overlayDivFadeSpeed); return;
			}
         $(popDivID).delay(overlayDivFadeSpeed).animate({top:-50,height:0},0,
            function(){ //DONT use popDivID variable here as it will have been cleared by the enclosing script
               //make sure to properly unload a playing video before closing the overlay - https://stackoverflow.com/questions/3258587/how-to-properly-unload-destroy-a-video-element
               if($("#"+popType+"PopDiv").hasClass("popMedia") && $("#"+popType+"PopDiv video").length>0){ //"#olVid"
                  vidObj=$("#"+popType+"PopDiv video");
                  vidEle=vidObj[0];
                  vidEle.pause();
                  vidEle.removeAttribute('src');
                  //vidObj.prop('src','');
                  vidObj.children('source').prop('src', '');
                  vidEle.load();
                  $.get("/_libs/media_embed.php?vsclose=1",{},function(){}); //5-12-21 MAS - ALSO unset open vid session value
               }
               $("#"+popType+"PopDiv").removeClass("popMedia");
               $("#"+popType+"PopContentDiv").html('');
            }
         );
      }
      //if overlay has a full cover div, fade that out too
      if($('#'+popType+'CoverDiv').length>0){$('#'+popType+'CoverDiv').stop().fadeOut(isltIE9?0:overlayDivFadeSpeed);}
   }
   popDivID=0;
}


//showPopDiv(hashVal.substr(1),hashArgs[1],hashArgs[2],hashArgs[3],hashArgs[4])
function showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,step,altURL,altWidth,addPopMedia,ajaxContent){//console.log('showPopDiv - popType: '+popType+', rID: '+rID+', tbl: '+tbl+', rt: '+rt+', act: '+act+', step: '+step);
   if(typeof pauseAnims!="undefined"){pauseAnims=1;}
   if(typeof step=="undefined"){step=1;}
   overlayDivFreezePos=1; //TLI
   //pause any inline (always playing) video as needed
   if(step==1){toggleBkgdVideoPlay('stop');}
   //setup argument variables - NOTE, if popType includes pipe characters, it is being used as a shorthand to include altWidth and addPopMedia info in the first argument
   if(popType.indexOf('|')!=-1){
      popBits=popType.split('|');   
      popType=popBits[0];
      altWidth=popBits[1];
      addPopMedia=popBits[2];
   }
   if(typeof rID=="undefined"){rID="";}
   if(typeof tbl=="undefined"){tbl="";}
   if(typeof rt=="undefined"){rt="";}
   if(typeof act=="undefined"){act="";}
   if(typeof noPgUpdate=="undefined"){noPgUpdate=0;}//default to updating URL bar
   if(typeof vertPos=="undefined"){vertPos=0;}
   if(vertPos==0 && typeof fixedTopOverlays!=='undefined' && fixedTopOverlays.includes(popType)){vertPos=9999;} //5-1-25 NOPAIN - if fixedTopOverlays array exists and the current overlay type is in it, always force this overlay to top align
   if(vertPos==9999){vertPos=findStaticPopTop();} //5-1-25 : 9999 is code for find the staticPopTop value
   popDivVertPos=vertPos;
   if(typeof content=="undefined"){content="";}
   if(typeof step=="undefined"){step=1;}
   if(typeof altURL=="undefined"){altURL="";}
   if(typeof ajaxContent=="undefined"){ajaxContent=0;}
	if(step==1){ //7-16-21 - if the requested overlay div is already open and only having its contents updated, fade out the content opacity first so the transition to the new content is smooth
		popAlreadyOpen=popDivID=='#'+popType+'PopDiv'?1:0;
		popDivID='#'+popType+'PopDiv';
		if(popAlreadyOpen){
			popDivID=0; //empty popDivID so it can be reset next time through to prevent a continuous loop here
         //5-1-25 popFadeDiv may be set in site.js if wanting to fade the popScrollDiv instead, or some other nested div
			$("#"+popType+(typeof popFadeDiv !=='undefined'?popFadeDiv:"PopContentDiv")).animate({opacity:0},150,function(){showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,step,altURL,altWidth,addPopMedia,ajaxContent);});return;
		}
	}
   switch(step){
      case 1:
         //if we are attempting to load the acct popup, make sure the current page is under SSL
         if(tbl=='acct' && acctHttps==1 && liveSite==1 && httpsPg!=1 /*curURL.indexOf('https')==-1*/){
            goURL=curURL.split('http').join('https')+(curURL.indexOf('?')==-1?'?':'&')+'https=1'+'#'+popType+'.'+rID+'.'+tbl+'.'+rt+'.'+act;
            //alert(goURL);
            window.top.location=goURL; return;
         }
			//fade up background cover if available 
			popDivCoverCK=popDivID.replace('Pop','Cover');
			if($(popDivCoverCK).length>0 && $(popDivCoverCK).css('display')!='block'){
				$(popDivCoverCK).fadeIn(isltIE9?0:overlayDivFadeSpeed);
			}
         //set a timeout for the loading animation if available
         if($(popDivID+'Loading').length>0){
            popDivLoadingTimeout=setTimeout(function(){$(popDivID+'Loading').stop().css({display:'none',opacity:1}).fadeIn(isltIE9?0:overlayDivFadeSpeed);},1000);
         }
         //if content is already available in step 1, proceed immediately to step 2
         if(content!=""){
            if(content.indexOf("#")==0){contentID=content; content=$(content).html();} //if content is an HTML element ID reference, get the content of that element
            if((popType=='fl'||popType=='ft') && content.indexOf(popType+'PopClose')==-1){ //if the content does not include a close button, add one here
               content+='<a class="'+popType+'PopClose" href="javascript:void(0);" onclick="hidePopDiv(\''+popType+
               '\');" aria-label="Close Window" tabindex="0"><span></span><span></span>'+/*<div>CLOSE</div>*/'</a>';
               //content+='<a class="'+popType+'PopClose" href="javascript:void(0);" onclick="hidePopDiv(\''+popType+
               //'\');"><img src="/_images/shared/pop-close-lg.png" width="33" height="33" align="absbottom" class="mouseTogOpacity" id="'+popType+'PopCloseImg" /></a>';
            }
            showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,2,altURL,altWidth,addPopMedia,0);
         }else{ //otherwise load content based on popType
            switch(popType){
               case 'ac':
               case 'pg':
               case 'fl':
               case 'ft':
                  curPopWidth=altWidth&&altWidth!='auto'?altWidth:parseInt($("#"+popType+"PopDiv").css('width')); //alert(curPopWidth);
                  $.get((altURL?altURL:"/content/pages/overlay.php?tp="+popType+"&id="+rID+"&tbl="+tbl+"&rt="+rt+"&act="+act+"&popWidth="+curPopWidth),{},function(content){
                     showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,2,altURL,altWidth,addPopMedia,1);  
                  });
               break;
               case 'st': //vertPos=1;
                  $.get("/content/pages/estore-detail.php?id="+rID,{},function(content){
                     showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,2,altURL,altWidth,addPopMedia,1);                                    
                  });
               break;
            }
         }
      break;
      case 2:
         //remove any loading indicator
         clearTimeout(popDivLoadingTimeout);
         //12-8-23 NJ - don't continue if no content was generated for some reason
         if(!content){alert('content unavailable'); hidePopDiv(popType,noPgUpdate,1);return;}
         //update the page URL
         if(noPgUpdate!=1){
				prevWinHash='#'+popType+'.'+rID+(tbl?'.'+tbl:'')+(rt?'.'+rt:'')+(rt&&act?'.'+act:''); //7-15-21 NOPAIN - set the prevWinHash value here to stop the onhashchange handler from reading this new hash and reprocessing this showPopDiv function call
				goPage(curURL+prevWinHash);
			}
         if($(popDivID+'Loading').length>0){$(popDivID+'Loading').stop().fadeOut(isltIE9?0:100);}
         //populate the selected overlay with the provided content
         $("#"+popType+"PopContentDiv").html(content).animate({opacity:1},150);
         //make other overlay adjustments UNLESS this is a full page overlay
         if(popType!='pg'){
				//add popMedia class if requested
				if(addPopMedia==1){$("#"+popType+"PopDiv").addClass("popMedia");}
				hasPopMedia=$("#"+popType+"PopDiv").hasClass("popMedia");//console.log('hasPopMedia: '+hasPopMedia);
				//change positioning from fixed to absolute for mobile devices where the screen may be zoomed, OR if jScrollPane is not available - vertPos==1 means center vertically
				//if((mobileOrTabletDevice!=1||hasPopMedia)&&vertPos==1){$(popDivID).css({'position':'fixed'});} //popMedia overlays are ALWAYS fixed position - centered on viewport
				if(hasPopMedia){$(popDivID).css({'position':'fixed'});} //popMedia overlays are ALWAYS fixed position - centered on viewport
				else if(staticPopTop>0||mobileOrTabletDevice==1||!jScrollPaneUsed){$(popDivID).css({'position':'absolute'});}
				//change the width of the current overlay if requested, otherwise will use class defined width
				$("#"+popType+"PopDiv").css('width',(altWidth?(altWidth=='auto'?'auto':altWidth+'px'):''));
			}
         //run initial window position adjust unless waiting for ajax content to finish loading
         if(!ajaxContent){popWinPosAdjust(vertPos,1);}
      break;
   }
}

//http://api.jquery.com/ajaxcomplete/ - THIS IS TRIGGERED AFTER ANY AJAX CALL!
$(document).on('ajaxComplete',function(){ //console.log("Triggered ajaxComplete handler");
   if(!popDivNoAjaxAdjust){ //this value may be set by function initiating an ajax call if pop win adjustment is not desired after a specific ajax process
      setTimeout(function(){popWinPosAdjust(popDivVertPos,1);},popPosAdjustDelay); //give action just a bit of time to complete if requested - 7-24-24 NFI expense image overlays
   }
   popDivNoAjaxAdjust=0; //reset
});

function popWinPosAdjust(vertPos,init){ //console.log('popwinAdjust, vertPos: '+vertPos);
   if(popDivID!=0 && (init==1||$(popDivID).hasClass('popDivOpened'))){//console.log('popWinPosAdjust width:'+$(popDivID).width());
      //set popOpening value based on popDivOpened class presence
      popOpening=!$(popDivID).hasClass('popDivOpened')?1:0;
      popProcess=init||popOpening?1:0;
      //console.log('popOpening: '+popOpening+', popProcess: '+popProcess);
      if(popProcess){
         $(popDivID).css({height:'auto'});
         //run init functions over newly loaded content for any HTML mods that are needed - NOTE that the account overlay runs these separately via account.js script
         //noContentInitSetup added 9-29-25 for TLC staff bio overlays
         if(popDivID.indexOf('ac')==-1 && typeof contentInitSetup == 'function' && (typeof noContentInitSetup == 'undefined'||noContentInitSetup==0)){contentInitSetup(popDivID);}
         if(popDivID.indexOf('ac')==-1 && typeof inputCustomStyle == 'function'){inputCustomStyle(popDivID);}
         if(popDivID.indexOf('ac')==-1 && typeof inputsConfig == 'function'){inputsConfig(popDivID);}
         if($(popDivID+' #fbPageContainerDiv').length>0 && typeof resizeFbOptGroups == 'function'){resizeFbOptGroups();}
      }
      //always position full page overlays at the top of the current viewport area - any content padding will be handled internally
      if(popDivID.indexOf('pg')!=-1){
         if(popOpening){toggleOverlayDiv(popDivID.substr(1),1);} //no adjustment to pg overlays after opening since they are fullscreen - TLI
      }else{ //console.log('$(window).height(): '+$(window).height()+', $(document).height(): '+$(document).height()+', window.innerHeight: '+window.innerHeight);
         //update the current window size variables for use in auto resize function below
         widthMinMargin=20;
         heightMinMargin=60;
         curScrollTop=$(window).scrollTop(); if(curScrollTop<0){curScrollTop=0;} //scrollTop() can be NEGATIVE on mobile safari - elastic scrolling
         curWindowWidth=$(window).width();
         curWindowHeight=window.innerHeight;//$(window).height(); - this is somehow being set to $(document).height() on store category pages by something in Brad's GA4 tracking code
         wSize=new Object();
         wSize.x=curWindowWidth/2;
         wSize.y=curWindowHeight/2;
         //2-14-25 - if this is a fixed position overlay make sure it is not too tall to be fully viewable (currently only adjusting for media overlays which have flexible heights)
         if(vertPos==0 && $(popDivID).hasClass("popMedia") && $(popDivID).css('position')=='fixed' && ($(popDivID).width()+widthMinMargin > curWindowWidth || $(popDivID).height()+heightMinMargin > curWindowHeight)){//console.log('too big');
            rzMax=100; rzCt=0;
            while($(popDivID).width()+widthMinMargin>curWindowWidth || $(popDivID).height()+heightMinMargin > curWindowHeight){
               rzCt++; if(rzCt==rzMax){break;} //cut off resize after 100 loops if needed to avoid runaway conditions
               $(popDivID).css('width',$(popDivID).width()-20); //console.log('new width: '+$(popDivID).css('width')+', new height: '+$(popDivID).css('height'));
            } 
         }
         xOffset=parseInt($(popDivID).width())/2; 
         yOffset=parseInt($(popDivID).height())/2;
         popLeft=curWindowWidth>$(popDivID).width()+widthMinMargin?wSize.x-xOffset:10; //console.log('curWindowWidth: '+curWindowWidth+', popDivID.width: '+$(popDivID).width()+', xOffset: '+xOffset+', yOffset: '+yOffset+', popLeft: '+popLeft);
         $(popDivID).css('left',popLeft); 
         if(vertPos>1){ //vertPos==1 means center vertically, anything higher is an exact requested vertical position
            //popTop=vertPos;//console.log('vert poptop');
            popTop=curScrollTop+vertPos; //1-25-24 LH - add vertPos to curScrollTop to open overlay relative to current position, rather than top of page (which forces a scroll back to page top)
            $(popDivID).css('transform-origin','50% 5%');//if this popDiv is scaling, start from top
         }else if($(popDivID).css('position')=='absolute'){ //console.log('absolute');//absolutely positioned overlays are always positioned relative to the site top
            if(staticPopTop && responsiveSite){staticPopTop=findStaticPopTop();}
            //center popDiv if its height is less than the window height minus the staticPopTop margin - but not with account overlays (and not on mobile devices for now)
            if(popDivID.indexOf('ac')==-1 && !mobileDevice && curWindowHeight>$(popDivID).outerHeight(false)+(staticPopTop*2)){//console.log('center overlay');
               popTop=curScrollTop+((curWindowHeight-$(popDivID).outerHeight(false))/2); //console.log('curScrollTop: '+curScrollTop+', curWindowHeight: '+curWindowHeight+',$(popDivID).outerHeight(false): '+$(popDivID).outerHeight(false)+', popTop: '+popTop);
               $(popDivID).css('transform-origin','50% 50%'); //if this popDiv is scaling, start from center
               //console.log('scrollTop: '+$(window).scrollTop()+', curWindowHeight: '+curWindowHeight+', popDiv outerHeight: '+$(popDivID).outerHeight(false)+', staticPopTop: '+staticPopTop+', calc popTop: '+popTop);
            }else if(popOpening){//console.log('set top, curScrollTop: '+curScrollTop+', staticPopTop: '+staticPopTop);
               popTop=curScrollTop+staticPopTop; 
               $(popDivID).css('transform-origin','50% 5%');//if this popDiv is scaling, start from top
            }
         }else{ //console.log('vert center');//center vertically - NOTE, if mobile overlay shouldn't be centered, position was set to absolute in showPopDiv() function
            //popTop=(wSize.y-yOffset>15?wSize.y-yOffset:15)+(mobileOrTabletDevice==1||($(popDivID).css('position')=='absolute'&&!jScrollPaneUsed)?$(document).scrollTop():0); //THIS doesn't work with video overlays on mobile - needed for anything else?
            popTop=wSize.y-yOffset>30?wSize.y-yOffset:30; //console.log('popTop: '+popTop);
         }
         //set the pop div top position
         if(popTop>0){
            curPopTop=parseInt($(popDivID).css('top')); 
            curPopContentDiv=popDivID.split('Div')[0]+'ContentDiv';
            //console.log('popDivID: '+popDivID+', curPopContentDiv: '+curPopContentDiv+', popOpening: '+popOpening+', new popTop: '+popTop+', cur pop top: '+curPopTop+', display: '+$(popDivID).css('display')+', content opacity: '+$(curPopContentDiv).css('opacity'));
            if(popOpening||curPopTop<=0||($(curPopContentDiv).length>0&&$(curPopContentDiv).css('opacity')<1)){$(popDivID).css('top',popTop);}
            else{$(popDivID).animate({'top':popTop},250);}
         }
         //fade up pop div if required
         if(popOpening){$(popDivID).stop().css({display:'block'}).fadeIn(isltIE9?0:overlayDivFadeSpeed);}
      }
      //add the popDivOpened class if needed
      if(popOpening){$(popDivID).addClass('popDivOpened');}
   }
}

function findStaticPopTop(){//alert('stat');
	return $("#overlay-top-margin").length>0?$("#overlay-top-margin").height():($("#header").height()+10);
}

function lazyLoader(parentEle,lazyClass,lazyNoFade,noGroupLoad){ //console.log('lazyLoader parentEle: '+parentEle);//console.log('loading laziness, parentEle: '+parentEle+', lazyNoFade: '+lazyNoFade+', noGroupLoad: '+noGroupLoad);
   //1-21-24 ROSANN K - MAKE SURE THE .lazy CLASS IS NOT SET TO display:none; IN _layout.css - THIS WAS USED FOR OLD LAZY LOADER AND WILL FORCE ALL IMAGES TO LOAD AT ONCE IF PRESENT WITH NEW LOADER >> img.lazy{display:none;}
   //8-21-24 ORTON - MAKE SURE TARGET IMAGE IS NOT SET TO transition:all - this will disallow the fade up of loaded images, set to transition:transform or something else specific so that opacity is NOT part of the transform
	if(typeof $.fn.lazy !=="function"){return;}
	if(typeof lazyClass=='undefined'){lazyClass='lazy';}
	if(typeof lazyNoFade=='undefined'){lazyNoFade=lazyLoaderNoFade;} //9-29-25 - use global preset if not designated
   if(typeof noGroupLoad=='undefined'){noGroupLoad=lazyLoaderNoGroupLoad;} //8-21-24 - use global preset if not specifically designated
	if(typeof pageLayout800 == 'undefined'){pageLayout800=0;}//currently pageLayout800 is set in site.js 
	parentEle=typeof parentEle=='undefined'?'':(parentEle?parentEle.trim()+' ':''); //console.log(parentEle+"."+lazyClass+', ct: '+$(parentEle+"."+lazyClass).length);
   //noThreshold=$(parentEle+"."+lazyClass).hasClass('lazy-load-in-viewport')?1:0; //global, NOT PER ITEM
   //noEffect=$(parentEle+"."+lazyClass).hasClass('lazy-load-no-fade')||$(parentEle+"."+lazyClass).hasClass('parallax-parent')?1:0; //global, NOT PER ITEM
   $(parentEle+"."+lazyClass).not('.lazy-loaded').each(function(){ //.lazy-img elements should also have lazy class added in site-functions when processed
      if(typeof($(this).attr('id'))=='undefined'){$(this).attr('id','id_'+Math.floor(Math.random() * 100001));} //CGA - generate an element ID if one does not exist
		$(this).attr('data-src-show',$(this).data(pageLayout800&&$(this).data('src-mobile')?'src-mobile':'src')); //set alternate mobile image source if needed and available
		lazyLoaderInstances[$(this).attr('id')]=$(this).lazy({
         chainable: false,
         visibleOnly: false,
         removeAttribute:false,
         attribute: 'data-src-show', //7-24-22 cannot use any code here to return the proper attribute name string, data-src-show value must be set above before lazy instantiation
         threshold: $(this).hasClass('lazy-load-in-viewport')?0:lazyLoaderThreshold, //pixels below viewport at which images are loaded - BCO tested $(this) works here
         effect: lazyNoFade||$(this).hasClass('split-static-slide')||$(this).hasClass('lazy-load-no-fade')||$(this).hasClass('parallax-parent')?'show':'fadeIn', //BCO tested $(this) works here
         effectTime: lazyNoFade||$(this).hasClass('split-static-slide')||$(this).hasClass('lazy-load-no-fade')||$(this).hasClass('parallax-parent')?0:lazyLoaderFadeTime, //BCO tested $(this) works here
         delay:parentEle&&!noGroupLoad?lazyLoaderGroupDelay:-1, //if a value is set here, ALL images in the current group will load together after this delay in miliseconds - http://jquery.eisbehr.de/lazy/example_delayed-loading
         afterLoad: function(element){ //console.log('lazy loaded '+element.attr('id'));//console.log(element.hasClass('lazy-load-no-fade'));
            element.addClass('lazy-loaded');
            if(element.hasClass('lazy-title-anim')){slideTitleAnim('.lazy-title-anim',1);} //TLI extra action
            if(element.hasClass('lazy-title-animate')){slideTitleAnim('.lazy-title-animate',1);} //TLI/EFCB extra action
				if(element.hasClass('split-static-slide')){element.addClass('slide-loaded');} //TLI/EFCB
            if(element.hasClass('parallax-parent')){ //TLI/EFCB - transfer the loaded background image from the parallax parent container to the skrollr display container
               element.data('bkgd-loaded',element.css('background-image'));
               if(skrollrObj){ //update the pximg element if skrollr is active
                  $('#pximg_'+element.attr('id')).css({backgroundImage:element.css('background-image'),backgroundPosition:element.css('background-position')}).addClass('pximg-loaded');
                  element.css('background-image','');
               }
            }
            //this.destroy(); console.log('destroyed');
         }
		});
	});
}

function waypointAnimSetup(parentEle){ //console.log('waypointAnimSetup parentEle: '+parentEle+', waypointAnimOffset: '+waypointAnimOffset);
	//setup waypoint controlled element animation - exact animation setup in CSS
	$(parentEle+".animate-item").not('.animated-item').each(function(){
      if(typeof($(this).attr('id'))=='undefined'){$(this).attr('id','id_'+Math.floor(Math.random() * 100001));} //CGA - generate an element ID if one does not exist
      waypointAnimations[$(this).attr('id')]=new Waypoint({
         element: $(this)[0], 
         handler: function(direction){ //console.log('waypoint triggered: #'+this.element.id); this.destroy();
            $("#"+this.element.id).addClass('animated-item'); //Waypoint.refreshAll();
         },
         offset: waypointAnimOffset//'85%'//'98%' //"bottom-in-view"//'95%'//
      });
	});
}

function returnPageOrientation(){//alert($(window).width()+'x'+$(window).height()+', '+window.innerWidth+'x'+window.innerHeight);
	//innerWidth and innerHeight are more accurate in mobile browsers, especially when the device is being flipped, causing a resize event
	return (mobileOrTabletDevice?window.innerWidth:$(window).width())>(mobileOrTabletDevice?window.innerHeight:$(window).height())?'landscape':'portrait';	
}

function pageFade(pgLink){
	if(pgLink=="#"){return;}
   if($("#fade-block").length==0){if(typeof pgLink!='undefined'){top.location.href=pgLink;}return;} //process here if no fade-block element
	if(typeof pgLink=='undefined'){//page fadein
      if(pageFadeColorizeBkgd){$('html').css('background',$("#content-inner").css('background-color'));} //TLI
		if(disablePageFade){$("#fade-block").css('display','none');} 
      else{$("#fade-block").delay(100).fadeOut(pageFadeSpeed);}
	}else{//page fadeout
		if(disablePageFade){top.location.href=pgLink;}
      else{
         $("#sidebar-flyout").removeClass("sidebar-flyout-open"); //TLI/EFCB close the sidebar menu if needed
         $("#fade-block").fadeIn((pageFadeSpeed-100),function(){
            top.location.href=pgLink;
            /*if(isSafari){*/$("#fade-block").delay(500).fadeOut(pageFadeSpeed);/*}*/ //4-3-25 Chrome now needs this as well when using back button
         }); 
      }
	}
}

function pageFadeConfig(parentEle){
   parentEle=typeof parentEle == 'undefined'?'':parentEle+' ';
   if(disablePageFade){return;}
   //capture all on-site page href links to first trigger fade-block fadeout before loading new page
   $(parentEle+"a:not(.noPageFade)").not('.initLink').each(function(){
		lnk=$(this).attr('href');
		if(typeof lnk!='undefined' && lnk.indexOf('/')===0 && lnk.indexOf('_uploads')==-1 && lnk.indexOf('/?')==-1 && lnk.indexOf('/_pdf')==-1 && $(this).attr('target')!='_blank'){ //console.log('page link found: '+lnk);
			//$(this).attr('href',"javascript:pageFade('"+lnk+"');").addClass('initLink');
			$(this).addClass('initLink').on('click',function(){pageFade($(this).attr('href'));return false;});
		}
	});
	//capture any onsite page links triggered by element onclick attributes
	$(parentEle+"[onclick]").each(function(){
		lnk=$(this).attr('onclick');
		if(typeof lnk!='undefined' && lnk.indexOf("window.location='/")===0 && lnk.indexOf('_uploads')==-1 && lnk.indexOf('/?')==-1 && $(this).attr('target')!='_blank'){ //console.log('onclick link found: '+lnk);
			$(this).attr('onclick',"javascript:pageFade("+lnk.replace('window.location=','').replace(';','')+");").addClass('initLink');
		}
	});
}

//mobile nav setup
function closeNavShowHash(hashArg){
	if($("#header-nav-mobile-container").css('display')=='block'){toggleMobileNav();}
   if(typeof scrollToNavAware =='function'){scrollToNavAware(hashArg);}
	else{jqueryScroll(hashArg);}
}

function toggleMobileNav(hashArg,navPfx){//console.log('toggleMobileNav, hashArg: '+hashArg+', navPfx: '+navPfx);
   if($("#mobile-nav-icon").length>0){toggleMobileNavAlt();return;}//rerout to older mobile nav toggle
	if(typeof navPfx=='undefined'){navPfx='mobi-menu';}
	$("#nav-toggle").toggleClass('mobile-nav-open');
	$("body").toggleClass('mobile-nav-open');
	if(!mobileNavFullScreen){ //TLC Rentals is NOT a full-screen nav
      newDispState=$("#nav-toggle").hasClass('mobile-nav-open')?'block':'none';
   }else{
      newDispState=toggleOverlayDiv('header-nav-mobile-container',mobileNavFullScreen);
   }
   if(newDispState=='block'){//console.log('open');
      //$('#header').stop().css({top:0}); console.log('top zeo');
      //10-24-20 added for HODAG - header-nav-mobile-container padding top set here - mobile nav overlay will always be 100vh and nav bar should remain fixed position so nav scrolls under - this makes sure the content of the mobilenav is not obscured by the navbar
      //this cant be done via CSS for HODAG because the banner bar within the header may have variable height depending on its content
      //$("#header-nav-mobile-container").css('padding-top',$("#header").css('position')=='fixed'?$("#header").outerHeight():0); //this DOES NOT WORK because header css position change from absolute to relative triggered in toggleOverlayDiv is not reflected here immediately
      if(!mobileNavOpenNonFixedHeader){$("#header-nav-mobile-content").css('padding-top',$("#header").outerHeight());} //this should ONLY BE USED if the header is to remain fixed position during mobile nav display
      navCt=0;
      $(window).clearQueue().delay(overlayDivFadeSpeed).queue(function(next){ 
         //console.log($("#header").css('position'));
         $("."+navPfx+" .topnav_a").each(function(){
            $(this).delay(navCt*mobileNavItemAnimSpeed).queue(function(next){ 
               $(this).addClass('navAnimated');
               if($(this).next().hasClass(navPfx+'-subtoggle')){$(this).next().addClass('navAnimated');}
               next(); 
            });
            navCt++;
         });
         next(); 
      });
   }else{//console.log('close');
      if(mobileNavCollapseUL){$("."+navPfx+" ul").each(function(){$(this).css('display','none');});} //TLI collapses UL
      else{$("."+navPfx+" div").each(function(){$(this).css('display','none');});}
      $("."+navPfx+" a").each(function(){
         $(this).clearQueue().removeClass('navAnimated').removeClass('subNavOpen');
      });
      $("."+navPfx+" ."+navPfx+"-subtoggle").html('+');
   }
   if(typeof toggleMobileNavCustom == 'function'){toggleMobileNavCustom();}//additional nav toggle actions - iPoint
	if(hashArg){jqueryScroll(hashArg);}
}

function toggleMobileNavAlt(inlineDisplay,skipNavAnim,animVert){ //older mobile nav toggle
   if(skipNavAnim!=1){skipNavAnim=0;}
	if(inlineDisplay!=1){inlineDisplay=0;}
	if(animVert!=1){animVert=0;}
	switch($("#header-nav-mobile").css('display')){
		case 'block':
			if(!skipNavAnim){$("#mobile-nav-icon").animate({'top':-17,'opacity':1},200);}
			$("#header-nav-mobile-container").removeClass('nav-mobile-enclose-shadow');
			if(animVert==1){$("#header-nav-mobile").animate({opacity:'hide',height:'hide'},200);}
			else{$("#header-nav-mobile").fadeOut(200);}
		break;
		case 'none': 
			if(!skipNavAnim){$("#mobile-nav-icon").animate({'top':0,'opacity':.6},200);}
			if(!inlineDisplay){$("#header-nav-mobile-container").css({'position':'fixed'});}
			$("#header-nav-mobile-container").addClass('nav-mobile-enclose-shadow');
			if(animVert==1){$("#header-nav-mobile").animate({opacity:'show',height:'show'},200);}
			else{
				$("#header-nav-mobile").fadeIn(200,
					function(){if(!inlineDisplay){
						if($(window).scrollTop()>0){$(window).scrollTop(0);} 
						$("#header-nav-mobile-container").css('position','absolute');
					}}
				);
			}
		break;
	}
}

function toggleMobileSubNav(jqThis,checkNext,navPfx){ //console.log($(jqThis).next().hasClass('mobi-menu-subtoggle')+', '+$(jqThis).next().css('display'));
   //if($("#mobile-nav-icon").length>0){toggleMobileSubNavAlt(jqThis,checkNext,navPfx);return;}//reroute to older mobile subnav toggle
	jqInit=checkNext==1?jqThis:jqThis.prev(); //console.log(jqInit.attr('id'));
	if(typeof navPfx=='undefined'){navPfx='mobi-menu';}
   jqTarget=jqThis.next();
	if(checkNext==1 && jqTarget.hasClass(navPfx+'-subtoggle')){jqTarget=jqTarget.next();}
	isOpening=jqTarget.css('display')=='none'?1:0; //console.log('isOpening: '+isOpening);
	jqTarget.animate({height:(isOpening?'show':'hide')},250,'easeOutQuad');
	if(isOpening){jqInit.addClass('subNavOpen');}
	else{jqInit.removeClass('subNavOpen');}
	//toggle subnav item visibility animation
	navCt=0; 
   jqTarget.children("ul").children("li").children(".subnav_a").each(function(){ //restrict to the current sublevel
		//console.log($(this).attr('id')+' / '+$(this).attr('class'));
		if(isOpening){
			$(this).delay(navCt*65).queue(function(next){ 
				$(this).addClass('navAnimated'); //console.log($(this).attr('id')+' - '+"."+navPfx+"subtoggle: "+$(this).siblings("."+navPfx+"-subtoggle").length);
				$(this).siblings("."+navPfx+"-subtoggle").addClass('navAnimated');
				next(); 
			});
			navCt++;
		}else{
			$(this).clearQueue().removeClass('navAnimated');
			$(this).siblings("."+navPfx+"-subtoggle").removeClass('navAnimated');
		}
	});
	//toggle the subnav open/close indiactor
   if(mobileNavSubTogCSS!=1){
	   jqInit.siblings("."+navPfx+"-subtoggle").html(isOpening?'&ndash;':'+');
   }else if(isOpening){
      jqInit.siblings("."+navPfx+"-subtoggle").addClass('subToggleOpen');
   }else{
      jqInit.siblings("."+navPfx+"-subtoggle").removeClass('subToggleOpen');
   }
}

function scrollToNavAware(anchorID,animSpeed,addOffset,noInterrupt){ //console.log('scrollToNavAware');
	if(typeof animSpeed=='undefined'){animSpeed=400;}
	if(typeof addOffset=='undefined'){addOffset=0;}
	if(typeof noInterrupt=='undefined'){noInterrupt=0;}
   scrTarget=anchorID.indexOf('.')===0?anchorID:"#"+anchorID; //console.log(topOffsetCalc(addOffset));
   scrollOffset=topOffsetCalc(addOffset,0,1); //console.log('scrollOffset: '+scrollOffset);
	gotoScrollTop=$(scrTarget).offset().top-scrollOffset; //console.log(scrTarget); //console.log(gotoScrollTop); - topOffsetCalc() is nav aware
   autoScrolling=1; setTimeout(function(){autoScrolling=0;},animSpeed); //added autoScrolling indicator timeout so mobile nav will NOT hide during this auto-scroll - 2-29-24 TLI
	$.scrollTo(gotoScrollTop,animSpeed,{easing:'easeInOutQuart',interrupt:(mobileOrTabletDevice||noInterrupt==1?false:true)/*,onAfter:function(){autoScrolling=0;}*/}); //onAfter doesnt seem to fire if scroll is interrupted
}

function navBarUpdate(forceDir,navOnly,init){ //console.log('navBarUpdate, navOnly: '+navOnly+', init: '+init); 
	//update variables and full height divs when called during init or resize operations (skipped for calls during scrolling)
	if(noNavUpdate){return;}
   navBarChanged='';
   if(init){pageInitScrollTop=$(document).scrollTop();}
   if(init||!navOnly){//console.log('update divs');
      mobileNavForceShowOffset=$(window).height()*mobileNavForceShowDistance; 
      mobileNavAnimResizeOffset=$(window).height()*mobileNavAnimResizeDistance;
		headerActive=$("#header").css('display')=='block'?1:0; //needed for TLI/EFCB where sidenav is used on desktop
      mobileNavActive=$("#header-nav-mobile-toggle-container").css('display')=='block'?1:0; //window.matchMedia("(max-width:959px)").matches?1:0;
		headerBannerHeight=$("#header-banner").length>0?$("#header-banner").outerHeight():0;
		headerFullHeight=$("#header-reference").outerHeight()+headerBannerHeight;
		headerSmallHeight=($("#header-reference-small").length==0?headerFullHeight:$("#header-reference-small").outerHeight())+headerBannerHeight;//console.log('headerSmallHeight: '+headerSmallHeight);
		$("#header-push").height(headerFullHeight); //header reference is always the initial full nav height
      $("#header").css('position','fixed'); //10-18-22 - only make the header fixed AFTER the header-push height is set to avoid page shift down while loading and waiting for header-push to have an assigned height
      //MOORE, BCO - change heights for flex full height and full page divs 
      if(pageInitScrollTop==0){ //4-2-24 - DO NOT RESIZE DIVS if NOT at top of page when it loads - THIS WILL REALLY HURT CLS SCORE if everything shifts around above the current location on the page (HODAG home)
         $('.flex-full-height, .flex-full-page').each(function(){
            if((!pageLayout800||!$(this).hasClass('flex-nat-height-800'))&&(!pageLayout600||!$(this).hasClass('flex-nat-height-600'))){
               //top div uses the full nav height (same height as header-push) any subsequent divs use the small header height - on mobile where nav show/hide is used, small header height should be zero, assuming total full height with hidden nav
               fixedHeight=$(window).height()-($(this).offset().top<=mobileNavAnimResizeOffset?headerFullHeight:headerSmallHeight);
               $(this).css({height:fixedHeight+'px'});
            }
         });
         // ### 12-06-23 NOT SURE IF THIS IS STILL USED ON SOME SITES - was commented out for most recent sites ###
         //fix height of designated divs - CANT USE 100vh on mobile browsers because viewport height changes dynamically and some (chrome) will change the alerted viewport height on that change - SHOULD USE 100dvh instead
         if(mobileOrTabletDevice && pageLayoutOrientChange){//console.log('full height fix');
            $('.mobile-restricted-full-height, .mobile-hero-full-height').each(function(){
               //## show fullscreen as long as the width is not less than 1/2 the screen height, otherwise the image is too tall and cropped - this could also be set to exclude iPads
               useFixed=$(window).height()*.5<$(window).width() && $(window).height()< 1000?1:0;
               fixedHeight=$(window).height()-(headerFullHeight?headerFullHeight:headerSmallHeight);
               //apply the fixed div height
               $(this).css({height:useFixed?fixedHeight+'px':'',maxHeight:useFixed?'none':''});
            });
         }
      }	
   }

   //12-16-24 TWRP/CavCom - allow for a promo banner above nav
   if($("#header-top-banner").length>0){
      headRelPos=$(document).scrollTop()-$("#header-top-banner").height(); //console.log(headRelPos);
      $("#header").css('position',headRelPos>0?'fixed':'absolute');
   }

	//update header drop shadow
	if($(document).scrollTop()>0 && !$("#header").hasClass('header-dropshad')){$("#header").addClass('header-dropshad');}
	else if($(document).scrollTop()<=0 && $("#header").hasClass('header-dropshad')){$("#header").removeClass('header-dropshad');}
	
	//resize header navbar if needed - skip this if an overlay is open
	if(!$("body").hasClass("overlay-div-open")){
      headerRef=$("#header-outer").length>0?$("#header-outer"):$("#header"); //TLI/EFCB don't use header-outer
		//added 10-22-20 to avoid jerky flashing on iOS browsers when going negative top scroll - CSS header-static class REMOVED 12-16-21 - created flash during initial scroll down
		if(!init){
			if($(document).scrollTop()<=0 && headerRef.hasClass('header-static')==false){headerRef.addClass('header-static');}
			else if($(document).scrollTop()>0 && headerRef.hasClass('header-static')!=false){headerRef.removeClass('header-static');}
		}
		//display standard or small header
		if($(window).scrollTop()>mobileNavAnimResizeOffset){ 
			if(headerRef.hasClass('header-small')==false){
				headerRef.addClass('header-small'); navBarChanged+='height';
			}
		}else if(headerRef.hasClass('header-small')==true){
			headerRef.removeClass('header-small'); navBarChanged+='height';
		}
	}
	
	//update nav show/hide on mobile 
	if(mobileDevice && mobileNavActive==1 && (mobileNavNoToggle!=1 || $(document).scrollTop()<=0)){ //continue only if mobile nav is active and nav toggle is currently available
		if(typeof forceDir=='undefined'){forceDir='';}
      curScrollTop=$(document).scrollTop();
		
      posChange=init?0:curScrollTop-mobileNavSavedScrollTop;
      
		mobileNavSavedScrollTop=curScrollTop;//save current scrolltop for future show/hide checks
		
      //force the mobile navbar to display if the scrolltop is less than the mobileNavForceShowOffset and another forceDir has not already been set
		if(!forceDir && (curScrollTop<=mobileNavForceShowOffset)){forceDir='show';} //console.log('forceDir: '+forceDir);
		//show or hide the nav bar if needed
		if(forceDir!='' || (mobileNavNoToggle==0 && autoScrolling==0)){ //console.log('navBarUpdate proceed, autoScrolling: '+autoScrolling);
			if($("#header").hasClass('header-hide') && (forceDir=='show' || curScrollTop<mobileNavForceShowOffset || posChange<-mobileNavPosChangeSensitivity)){//console.log('show nav');
				$("#header").removeClass('header-hide'); navBarChanged+='disp';
			}else if(!$("#header").hasClass('header-hide') && (forceDir=='hide' || (curScrollTop>=mobileNavForceShowOffset && posChange>mobileNavPosChangeSensitivity))){//console.log('hide nav');
				$("#header").addClass('header-hide'); navBarChanged+='disp';
			}
		}
	}

   //needed by TLI/EFCB for additional div sizing
   if(typeof navBarUpdateCustom=='function'){navBarUpdateCustom(forceDir,navOnly,init,navBarChanged);} 
}

function navbarSubnavCenter(){ //MGS - desktop subnav centering
	$(".topnav_li > ul").on('centerSubNav',function(){//console.log('triggered');
		//adjust drop menu LI placement based on parent LI location
		parentWidth=$(this).parent().width(); 
		//have the drop nav be at least as wide as the parent div
		if($(this).width()<parentWidth){ 
			$(this).width(parentWidth);
			//also adjust any submenus offset
			$(this).find('ul').each(function(){$(this).css('left',(parentWidth-5));});
		}
		//center the dropdown menu under the parent li
		myLeftOffset=Math.floor((parentWidth-$(this).width())/2);
		if(myLeftOffset!=0){$(this).css('left',myLeftOffset);}
	});
	$(".topnav_li").on('mouseenter',function(){//console.log('entered');
		$(this).children("ul").trigger('centerSubNav');
	});
}

function pageLayoutVarSetup(init){
	//if these variables are already set and this is a page init call, don't reset them - this function may be called more than once on initial page load
	if(init && pageLayoutSize!=''){return;} 
	//setup device and viewport variables that help control layout
	pageLayout800=window.matchMedia("(max-width:800px)").matches?1:0;
	pageLayout600=window.matchMedia("(max-width:600px)").matches?1:0;
	pageLayoutSizePrev=pageLayoutSize;
	pageLayoutSize=(mobileOrTabletDevice==1 || pageLayout800)?'mobile':'desktop';
	pageLayoutOrientPrev=pageLayoutOrient; 
	pageLayoutOrient=returnPageOrientation();
	pageLayoutOrientChange=pageLayoutOrient!=pageLayoutOrientPrev?1:0;
	pageLimitedViewport=(pageLayoutSize=='mobile' && pageLayoutOrient=='landscape')||($(window).width()<360||$(window).height()<620)?1:0;
	//console.log('pageLayout800: '+pageLayout800+', pageLayoutSize: '+pageLayoutSize+', pageLayoutOrient: '+pageLayoutOrient+', pageLimitedViewport: '+pageLimitedViewport);
}

function updateBkgdVideo(init){ // NOTE WE ASSUME ONLY ONE OF THESE PER PAGE - NOT TARGETING ANY UNIQUE IDs
	if($(".bkgd-video-slide").length==0){return;} //dont continue if no background video is available
	if(init==3){ //video source load
      if(bkgdVideoLoadReady==0&&(pageLayoutSize=='desktop'||bkgdVideoMobileShow)){setTimeout(function(){updateBkgdVideo(3);},100);}
      bkgdSrc=$(".bkgd-video-slide-video").attr('data-src'+(pageLayoutSize=='mobile'?'-mobile':''));
      if(bkgdSrc!==undefined){$(".bkgd-video-slide-video")[0].src=bkgdSrc;} //NOTE - the mask and bkgd fadeout will be triggered by the video oncanplay event set above
   }else if(init==2){ //play/pause check
		if($(".bkgd-video-slide-video").data('videoActive')==1){//console.log('active');
			docScrollTop=$(document).scrollTop();
			//viewHeightCut=($(window).height()-$("#header-push").height())/2;
			vidTop=$(".bkgd-video-slide").offset().top;//console.log('vidTop: '+vidTop);
			vidHeight=$(".bkgd-video-slide").height();
			vidViewStart=parseInt(vidTop-($(window).height()/*-$("#header-push").height()*/)/*viewHeightCut*/);
			vidViewStop=parseInt(vidTop+vidHeight-($("#header").height()+10)/*-viewHeightCut*/);
			//console.log(docScrollTop+': '+vidViewStart+', '+vidViewStop+', '/*+viewHeightCut+', '*/+vidTop);
			if(docScrollTop>=vidViewStart && docScrollTop<=vidViewStop){ 
				if($(".bkgd-video-slide-video").data('videoLooping')==0){//console.log('play');
					$(".bkgd-video-slide-video").data('videoLooping',1);
					$(".bkgd-video-slide-video")[0].play();
				}
			}else if($(".bkgd-video-slide-video").data('videoLooping')==1){//console.log('pause');
				$(".bkgd-video-slide-video").data('videoLooping',0);
				$(".bkgd-video-slide-video")[0].pause();
			}
		}
	}else if(init || pageLayoutSizePrev!=pageLayoutSize){ //check for background videos which cannot play on mobile devices
		bkgdVideoMobileShow=bkgdVideoMobileShow&&$(".bkgd-video-slide-video").attr('data-src-mobile')?1:0;
		bkgdVideoAnimDelay=pageAnimProps.animDelay; //set initial convenience animation delay variable for use below
		if(typeof bkgdVideoAnimDelayCustom!=='undefined'){bkgdVideoAnimDelay=bkgdVideoAnimDelayCustom;}
		if(pageLayoutSize=='mobile' && !bkgdVideoMobileShow){
			//fade out background video if loaded
			if($(".bkgd-video-slide-video").data('videoInit')==1){
				$(".bkgd-video-slide-video").data('videoActive',0);
				$(".bkgd-video-slide-video").data('videoLooping',0);
				$(".bkgd-video-slide-mask").stop().css({opacity:1,display:'none'}).fadeIn(pageAnimProps.animSlow,function(){$(".bkgd-video-slide-video")[0].src='';/*console.log('kill src');/*$("#home1video")[0].pause();*/});
			}
			//load and fade up background image if needed - preload before fading
			$(".bkgd-video-slide-bkgd").stop().css({opacity:1,display:'none'});
			if($(".bkgd-video-slide-bkgd").css('background-image').indexOf('spacer.png')!=-1){
				pageAnimProps['bkgd-video-slide-preloader']=Date.now();
				$('body').append('<img src="" id="bkgd-video-slide-preloader" style="display:none;" />');
				$("#bkgd-video-slide-preloader").on('load',function(){
					myAnimDelay=bkgdVideoAnimDelay-(Date.now()-pageAnimProps['bkgd-video-slide-preloader']); 
               if(myAnimDelay<0||$(".bkgd-video-slide-video").data('videoInit')==1){myAnimDelay=0;}
					$(".bkgd-video-slide-bkgd").css({backgroundImage:"url('"+$(this).attr('src')+"')"}).delay(myAnimDelay).fadeIn(pageAnimProps.animSlow);
					$(this).remove();
				}).attr('src',$(".bkgd-video-slide-bkgd").attr('data-src'));
			}else{
				$(".bkgd-video-slide-bkgd").fadeIn(pageAnimProps.animSlow); //no delay here since the image would have already been loaded previously, so initial animation would be complete
			}	
		}else if(pageLayoutSize=='desktop'||bkgdVideoMobileShow){//console.log('desktop');
			//if the video has not yet been loaded, do it here, otherwise reset the src below
			if($(".bkgd-video-slide-video").data('videoInit')!=1){//console.log('load video');
				$(".bkgd-video-slide-video").data('videoInit',1);
				//COMMENT OUT THIS oncanplay() SETUP IF IT CAUSES ISSUES - AND USE THE setTimout() BELOW INSTEAD
				videoPlayDelayTimer=new Date().getTime()+bkgdVideoAnimDelay;
				$(".bkgd-video-slide-video")[0].oncanplay=function(){//console.log('canplay'); //NOTE - oncanplay is called on each loop of the video 
					if($(".bkgd-video-slide-video").data('videoActive')!=1){//console.log('setTimeout');
						$(".bkgd-video-slide-video").data('videoLooping',0);
						$(".bkgd-video-slide-video")[0].pause();
						jsTimeout=videoPlayDelayTimer-new Date().getTime(); if(jsTimeout<0){jsTimeout=1;}
						setTimeout(
							function(){if(pageLayoutSize=='desktop'||bkgdVideoMobileShow){ //check to make sure a source is available - will not be if viewport was changed from desktop to mobile size BEFORE video started playing
								$(".bkgd-video-slide-video").data('videoActive',1);
								//$(".bkgd-video-slide-video").data('videoLooping',1);
								//$(".bkgd-video-slide-video")[0].play();
                        updateBkgdVideo(2); //8-14-25 TLC - use the scroll callback to initiate play rather than assuming immediate play - this way background videos not currently in the viewport will not play until visible
								$(".bkgd-video-slide-mask, .bkgd-video-slide-bkgd").stop().animate({'opacity':0},pageAnimProps.animSlow,function(){$(this).css('display','none');});
								window.addEventListener('scroll',function(){updateBkgdVideo(2)});
							}},
							jsTimeout
						);
					}
				}
				bkgdVidOpts={src:[''],autoplayFallback:$(".bkgd-video-slide-bkgd").attr('data-src')};//bkgdVidOpts.parallax={effect:1.4};
				//bkgdVidOpts.parallax={};//bkgdVidOpts.parallax={effect:1.5}; is default value. set parallax object to empty to eliminate parallax effect
				const bkgdVideoVar = new BackgroundVideo('.bkgd-video-slide-video',bkgdVidOpts); //add the video below for consistency for init and post-init operations
            bkgdVideoLoadReady=1;
			}//console.log($(".bkgd-video-slide-video").attr('data-src'+(pageLayoutSize=='mobile'?'-mobile':'')));
         if(bkgdVideoLoadCustom==0&&bkgdVideoLoadAfterHero==0){
            updateBkgdVideo(3); //11-21-25 TLC - actually attach the video via an additional function call so it can be delayed if desired
         } 
			/*//USE THIS - IF SKIPPING THE oncanplay() SETUP ABOVE FOR WHATEVER REASON
			setTimeout(
				function(){if(pageLayoutSize=='desktop'){ //check to make sure a source is available - will not be if viewport was changed from desktop to mobile size BEFORE video started playing
					$(".bkgd-video-slide-video").data('videoActive',1);
					$(".bkgd-video-slide-video").data('videoLooping',1);
					$(".bkgd-video-slide-mask, .bkgd-video-slide-bkgd").stop().fadeOut(pageAnimProps.animSlow);
				}},
				animDelay
			);*/
		}
	}
}

//autoscroll initial setup
function autoScrollInit(){
	//autoscroll window events - if the current page uses auto scrolling to content divs, setup additional event listeners here
	if(autoScrollActive==1){
		//cancel autoscrolling on user input
		$(window).on('mousedown keydown touchstart', function(e){ //console.log('ACTION: '+e.type);   $(window).on('mousedown keydown touchstart wheel DOMMouseScroll mousewheel
			$(window).stop(); $("html,body").stop(); autoScrolling=0;
			//prevent any autoscrolling if the mouse is down - user may be manually scrolling the page - this does NOT work on IE 10 & 11
			if((e.type=='mousedown'||e.type=='touchstart')&&isIE!=1&&overlayDivFreezePos!=1){autoScrollMouseDownScrollTop=$(document).scrollTop(); autoScrollDisabled=1;/*console.log('autoScrollDisabled');*/} 
		});
		//once the user releases the mouse, check immediately for autoscroll
		$(window).on('mouseup', function(e){ //console.log('mouseup ACTION: '+e.type);
			autoScrollDisabled=0;  
			//only run autoscroll process if the page has been moved since the mousedown event
			if(autoScrollMouseDownScrollTop!=$(document).scrollTop()&&overlayDivFreezePos!=1){autoScrollToNearestDiv();} 
		});
		$(window).on('touchend', function(e){ //console.log('mouseup ACTION: '+e.type);
			autoScrollDisabled=0;  
			//only run autoscroll process if the page has been moved since the mousedown event
			//if(autoScrollMouseDownScrollTop!=$(document).scrollTop()&&overlayDivFreezePos!=1){autoScrollToNearestDiv();} 
		});
		//ONLY add this if autoscroll is meant to force scroll wheel to move full auto-scroll blocks at a time (HODAG), vs free scrolling and then snapping (TLI/EFCB)
		if(autoScrollFullBlock){
			jQuery.fn.reverse = [].reverse; //tiny jquery core plugin to add reversal of returned selectors - used by mouse wheel tracking for div navigation
			window.addEventListener('wheel', function(event){ //console.log(event.deltaY); 
				d=new Date();curTime=d.getTime(); //console.log(autoScrollTriggered+', '+curTime);
				tmCk=(curTime-100)-autoScrollTriggered; //console.log(tmCk+', '+Math.abs(event.deltaY));
				if(!autoScrolling && tmCk>0){ //console.log('trigger'); //only trigger scroll if the wheel rolled at least the specified minimum distance - DOESNT WORK WITH FIREFOX
					if(event.deltaY<0 && $(document).scrollTop()>0){autoScrollRun('prev');}
					else if(event.deltaY>0 && $(document).scrollTop() < ($(document).height()-$(window).height())){autoScrollRun('next');}
				}
				if(Math.abs(event.deltaY)<autoScrollSensitivity){autoScrollTriggered=curTime;}
				event.preventDefault();
				event.stopPropagation();
			},{passive:false});
		}
		//add listener to track auto scroll action
		window.addEventListener('scroll',function(){autoScrollTimeout()});
	}
}

//start scroll position check timer
function autoScrollTimeout(){ //console.log('autoScrollTimeout, autoScrolling: '+autoScrolling+', autoScrollActive: '+autoScrollActive+', autoScrollDisabled: '+autoScrollDisabled);
	if(autoScrollActive!=1 || isIE==1){return;} 
	clearTimeout(autoScrollTimeoutInt);
	if(autoScrolling!=1 && autoScrollDisabled!=1){ //console.log('autoScrollTimeout set autoScrollTimeoutInt');
		autoScrollTimeoutInt=setTimeout(function(){autoScrollToNearestDiv();},autoScrollTimeoutWait);
	}
}

//run autoscrolling action
function autoScrollRun(scrollToID,animSpeed,parentDiv){ //console.log('autoScrollRun, scrollToID:'+scrollToID+', autoScrolling: '+autoScrolling);
	if(autoScrolling==1){return;}
	if(typeof scrollToID=='undefined'||!scrollToID){scrollToID='next';}
	if(typeof animSpeed=='undefined'||!animSpeed){animSpeed=autoScrollAnimSpeed;}
   addHeaderShim=$("#header").length>0&&headerActive&&!$("#header").hasClass('header-hide')?1:0;//headerActive set in navBarUpdate
	//find div if moving between autoscroll target elements
	if(scrollToID=='prev'||scrollToID=='next'){ 
		divGroup=typeof parentDiv=='undefined'||!parentDiv?'.autoScrollDiv':"#"+parentDiv+" > div";
		scrollDir=scrollToID; scrollToID=''; foundID=0;
		divData=findClosestDiv(parentDiv,scrollDir); //console.log('closest: '+divData[0].id+', lastID: '+divData[1]);
		if(scrollDir=='next'){
			$(divGroup).each(function(){
				//if(!scrollToID && $(this).offset().top>$(document).scrollTop() && $(document).scrollTop()<($(document).height()-$(window).height())){scrollToID=$(this).attr('id');} //DOESNT COMPENSATE FOR NAV HEIGHT (PUSH)
				if(foundID==1){scrollToID=$(this).attr('id');foundID++;}
				else if(!foundID && divData[0].id == $(this).attr('id')){foundID=1;}
			});
         //console.log('scrollToID: '+scrollToID);
		} 
		if(scrollDir=='prev'){
         //NOTE - the reverse() function is a custom add-on to the jquery core, setup in autoScrollInit function
			$(divGroup).reverse().each(function(){ //console.log(divData[0].id +' / '+ $(this).attr('id')); 
				if(!scrollToID){	
					gotoScrollTop=$(this).offset().top;
               scrollTopShim=!addHeaderShim?0:(gotoScrollTop<=mobileNavAnimResizeOffset?headerFullHeight:headerSmallHeight); //headerFullHeight and headerSmallHeight are set in navBarUpdate
					if(gotoScrollTop-($(document).scrollTop()+(scrollTopShim-2))<0){scrollToID=$(this).attr('id');} 
               //add -2 to the scrollTopShim because sometimes there is a very small negative fractional value returned for top position of currently visible div when it is not set to be exactly full viewport height, like -0.01, so just using 0 doesn't work reliably
				}
			});
		} //console.log('scrollToID: '+scrollToID);
	} //console.log('scrollToID: '+scrollToID);
	if(scrollToID!=''){ //console.log('scrollto: '+scrollToID); //continue if a scrollToID value is available
		initScrollTop=gotoScrollTop=$('#'+scrollToID).offset().top; //console.log('init gotoScrollTop: '+gotoScrollTop+', document scrolltop: '+$(document).scrollTop());
      scrollTopShim=!addHeaderShim?0:(gotoScrollTop<=mobileNavAnimResizeOffset?headerFullHeight:headerSmallHeight); //headerFullHeight and headerSmallHeight are set in navBarUpdate
      usePartialOffset=$('#'+scrollToID).hasClass('partialScroll')||(autoScrollPartialHeightPerc && !$('#'+scrollToID).hasClass('fullScroll') && $('#'+scrollToID).outerHeight()<=($(window).height()*autoScrollPartialHeightPerc))?1:0;
      partialHeightOffset=usePartialOffset?$(window).height()-$('#'+scrollToID).outerHeight():0; //use partial offset 
      //partialHeightOffset=!autoScrollPartialHeightPerc?0:(!$('#'+scrollToID).hasClass('fullScroll') && $('#'+scrollToID).outerHeight()<=($(window).height()*autoScrollPartialHeightPerc)?$(window).height()-$('#'+scrollToID).outerHeight():0); //use partial offset if the current div is less than specified percent of the window height	
		gotoScrollTop-=(partialHeightOffset?partialHeightOffset:scrollTopShim);

		scrollMax=$(document).height()-$(window).height();
		if(gotoScrollTop>scrollMax){gotoScrollTop=scrollMax;} //autoscroll to the bottom of the page
      //run scroll only if there is a change in scroll position - OR if the current scrollto div is not already at the top if usually setup for partial scroll
		if($(document).scrollTop()!=gotoScrollTop && (!usePartialOffset||$(document).scrollTop()!=initScrollTop)){ //console.log('animate scrolltop from: '+$(document).scrollTop()+' to '+gotoScrollTop);
			autoScrolling=1;
			$.scrollTo(gotoScrollTop,animSpeed,{easing:'easeInOutQuart',interrupt:(mobileOrTabletDevice?false:true),onAfter:function(){autoScrolling=0;},fail:function(){autoScrolling=0;}}); //slight delay after scroll is complete before allowing scroll again
		}
      if(typeof autoScrollRunCustom == 'function'){autoScrollRunCustom(scrollToID,animSpeed,parentDiv);} //TLI/EFCB
	}
}

//scroll to nearest content block
function autoScrollToNearestDiv(parentDiv){ //console.log('autoScrollToNearestDiv, parentDiv: '+parentDiv);
	if(overlayDivFreezePos!=1){
		curScrollTop=$(document).scrollTop(); 
		if(curScrollTop==$(document).height()-$(window).height()){return;} //dont auto scroll if at the bottom of the document
		divData=findClosestDiv(parentDiv); //console.log('divData[0].id: '+divData[0].id);
		if(divData[0].id!='' && (pageLimitedViewport!=1 || !$('#'+divData[0].id).hasClass('mobile-landscape-natural-height'))){//console.log('#'+divData[0].id);
			//DONT run the auto scroll IF ...
			//1. the top of the scrollto element is below the viewport midline
			//2. the bottom of the scrollto element is above the viewport midline 
			//3. the bottom of the scrollto element is above the top of the viewport, but there is not more than half a viewport of height left below the scrollto item - meaning the content below could never be seen as the document would always scroll back up
			halfHeight=$(window).height()/2;
			//setup autoscroll min and max - compensate for half-height-div half-height divs
			autoScrollMin=$('#'+divData[0].id).offset().top-($('#'+divData[0].id).hasClass('half-height-div')?halfHeight:0);
			autoScrollMax=$('#'+divData[0].id).offset().top+$('#'+divData[0].id).outerHeight();
			autoScrollMaxCk=halfHeight>$('#'+divData[0].id).outerHeight()?autoScrollMax:autoScrollMax-halfHeight;
			if(curScrollTop+halfHeight > autoScrollMin && curScrollTop < autoScrollMaxCk && (curScrollTop < autoScrollMin || $(document).height() > autoScrollMax+halfHeight+10)){ //console.log('divData[0].id: '+divData[0].id);
				autoScrollRun(divData[0].id); 
			}
		}
	}
}

//find closest child div under the specified parent div OR among all available autoScrollDivs
function findClosestDiv(parentDiv,scrollDir){ //console.log('findClosestDiv for parentDiv: '+parentDiv+', scrollDir: '+scrollDir);
	divGroup=typeof parentDiv=='undefined'||!parentDiv?'.autoScrollDiv':"#"+parentDiv+" > div";
	lastDivID=""; curScrollTop=$(document).scrollTop(); closestDiv={'id':'','pos':0}; curOffset=0; absOffset=0; //console.log('curScrollTop: '+curScrollTop);
	$(divGroup).each(function(){//autoScrollDiv - DONT adjust fixed divs or divs that are over 1.3x the window height (1.3x to accomodate divs that may still be be animating height adjustment after a screen resize)
		//if(typeof $(this).attr('id')!='undefined' && $(this).css('position')!='fixed' && $(this).height()<=$(window).height()+($(window).height()/3)){ 
		if(typeof $(this).attr('id')!='undefined' && $(this).css('position')!='fixed'){ 
			lastDivID=$(this).attr('id'); //console.log('cur div ID: '+lastDivID+', position: '+$(this).css('position'));
			//compensate for half-height-div half-height divs
			curOffset=$(this).offset().top-($(this).hasClass('half-height-div')?$(window).height()/2:0)-curScrollTop;
			//compensate for the height of the header if visible
			if($("#header").length>0&&headerActive&&!$("#header").hasClass('header-hide')){curOffset-=($(this).offset().top<=mobileNavAnimResizeOffset?headerFullHeight:headerSmallHeight);} //headerFullHeight and headerSmallHeight are set in navBarUpdate

			//console.log('cur div ID: '+lastDivID+', curOffset: '+curOffset);
			//only continue if the current div is less than 1.3x the size of the window OR we are above that div
			if(curOffset>0 || $(this).height()<=$(window).height()+($(window).height()/3)){
				absOffset=Math.abs(curOffset); //console.log($(this).attr('id')+', '+closestDiv.pos+', '+curOffset+', '+absOffset);
				//if(closestDiv.id=='' || closestDiv.pos>=absOffset){
				if(closestDiv.id=='' || closestDiv.pos>absOffset || (scrollDir=='next' && Math.round($(this).offset().top) < Math.round(curScrollTop+($(window).height()/2)))){
					closestDiv.pos=absOffset; closestDiv.id=$(this).attr('id'); //console.log('cur closestDiv: '+closestDiv.id+', pos: '+closestDiv.pos);
				} 
			}
		}
	}); 
	return [closestDiv,lastDivID];
}

//animate specified characters or words - TLI
function textAnim(txtBlock,animType,animDelay,delayInc){
	txtBlockObj=typeof txtBlock=='object'?txtBlock:$(txtBlock); //console.log(txtBlockObj.html());
	if(typeof animType=='undefined'){animType='block';}
	if(typeof animDelay=='undefined'){animDelay=pageAnimProps.animDelay;}
	if(typeof delayInc=='undefined'){delayInc=pageAnimProps.delayInc;}
	txtNew=""; typeDelayInc=delayInc;
	switch(animType){
		case 'char':
			txtChars=txtBlockObj.html().split('<br>').join('~').split(' ').join('^').split('&nbsp;').join('`');
			for(i=0,len=txtChars.length;i<len;i++){txtNew+='<span>'+txtChars[i]+'</span>';}
			$(txtBlock).html(txtNew.split('<span>~</span>').join('</span><br><span>').split('<span>^</span>').join('</span> <span>').split('`').join('&nbsp;'));
		break;
		case 'word':
		case 'line': typeDelayInc+=(typeDelayInc*(animType=='line'?5:4));
			txtNew=txtBlockObj.html();
			wordSplits=animType=='line'?['<br>']:['<br>','&nbsp;',' ']; 
			for(i in wordSplits){
				txtSplit=txtNew.split(wordSplits[i]); txtNew="";
				for(ii in txtSplit){
					txtNew+=(txtNew!=''?'</span>'+wordSplits[i]+'<span>':'')+'<span>'+txtSplit[ii]+'</span>';
				}
			}
			txtBlockObj.html(txtNew);
		break;
		case 'block': break; //nothing more needed for full block animation
	}
	txtBlockObj.html('<span class="txtAnim-'+animType+'">'+txtBlockObj.html()+'</span>');
	txtBlockObj.find("span > span").each(function(){
		$(this).delay(animDelay).queue(function(next){ 
			$(this).addClass('txtAnimated');
			next(); 
		});
		animDelay+=typeDelayInc;
	});
	txtBlockObj.css({visibility:'visible'});
	return animDelay;
}

//function to update variables and layout on page init and viewport resize
function updatePageLayout(init){ //console.log('update page layout'); //console.log('updatePageLayout');
	//set current page layout size and orientation variables - this will already have been done 
	pageLayoutVarSetup(init);
	//make sure mobile nav height and variables are accurate
	navBarUpdate('',0,init);	
	//update background video or image as needed
	updateBkgdVideo(init); 
   //run any special page animations setup in site.js - CavCom
   if(typeof updatePageLayoutCustom=='function'){updatePageLayoutCustom(init);}
   //run any special page animations setup in site.js - CavCom
   if(typeof pageAnimation=='function'){pageAnimation();}
	//check for autoscroll realignment after page resize
	autoScrollTimeout();
   //mobileImageInsertion(init);
}

function updatePageScroll(init){ //console.log('updatePageScroll, init: '+init);
	//add scrolling event listener on init	
	if(init){window.addEventListener('scroll',function(){updatePageScroll()});}
	//make no scrolling adjustments to the main page content if an overlay window is open
	if(!init && overlayDivFreezePos!=0){return;} 
	//make sure mobile nav height and variables are accurate
	navBarUpdate('',1,init);
   if(typeof updatePageScrollCustom == 'function'){updatePageScrollCustom(init);} //TLI/EFCB
	//check if the footer CTA should be fixed
	fixedFooterCheck(init);
}

//control fixed footer call-to-action div placement - CavCom v2
function fixedFooterCheck(init){ 
	if(!mobileOrTabletDevice && $("#page").hasClass('fixed-footer') && !$("body").hasClass('overlay-div-open')){//console.log('fixedFooterCheck');
		triggerPos=$("#footer").offset().top-$(window).height();
		//console.log($(document).scrollTop()+' '+triggerPos);
		if(triggerPos>0&&$(document).scrollTop()<triggerPos){//console.log('add fixed');
			$("#footer-cta-fixed-spacer").height($("#footer-cta").outerHeight()); //console.log($("#footer-cta-fixed-spacer").height());
			$("#footer-cta").addClass('footer-cta-fixed');
			if(init){
				$("#footer-cta").css({bottom:-$("#footer-cta").outerHeight()}).delay(4000).animate({bottom:0},500);
			}
		}else{//console.log('remove fixed');
			$("#footer-cta-fixed-spacer").height(0);
			$("#footer-cta").stop().css({bottom:0}).removeClass('footer-cta-fixed');
		}
	}
}

//autoscroll page if an autoscroll target has been set - values set in admin, called in footer-standard.php onload setup
function initAutoScrollCheck(){//console.log('initAutoScrollTarget: '+initAutoScrollTarget);
	if(typeof initAutoScrollTarget=='undefined'||typeof initAutoScrollMobileOnly=='undefined'||typeof mobileOrTabletDevice=='undefined'){return;}
   if(initAutoScrollTarget!="" && $("#"+initAutoScrollTarget).length>0 && (initAutoScrollMobileOnly==0 || mobileOrTabletDevice==1)){
      scrollTargetTop=$("#"+initAutoScrollTarget).offset().top;
      winScrollTop=$(window).scrollTop();
      winScrollThreshold=$(window).height()*initAutoScrollThreshold;
      //alert(scrollTargetTop+','+winScrollTop+','+winScrollThreshold);
      if(scrollTargetTop>(winScrollTop+winScrollThreshold)){//alert('adjust');
         setTimeout (function(){
            topOffset=topOffsetCalc(); //topOffsetCalc() in shared.js
            $.scrollTo(($("#"+initAutoScrollTarget).offset().top-topOffset),300,{easing:'easeInOutQuad','axis':'y',onAfter:function(){}});
         },0);
      }	
   }
}

function parallaxBkgdSetup(parentEle){
   $(parentEle+".parallax-bkgd").each(function(){
		$(this).parallax({imageSrc: $(this).data('parallax-src'),speed:.7});
	});
}

//2-29-24 TLI/EFCB - function triggered on window init and resize to make sure the specified text block font sizes are resized to fit the viewport
function fixedTextResize(fixedTextCk,init){//console.log('fixedTextResize, fixedTextCk:'+fixedTextCk);
	if(typeof fixedTextCk=='undefined'||fixedTextCk==''){fixedTextCk=".fixedSizeContent, .fixedSizeChildren";}//fixedSizeContent uses its parent as the target size, fixedSizeChildren uses itself as the target size
	$(fixedTextCk).each(function(){ 
		//capture container height and reset content height	
		noParent=$(this).hasClass('fixedSizeChildren')?1:0;																		
		containerHeight=(noParent?$(this).height():$(this).parent().height())+1; //+1 is to accommodate div size rounding errors
      containerWidth=(noParent?$(this).width():$(this).parent().width())+1; //console.log(containerWidth+', '+containerHeight);
		parentEle=noParent?'':$(this);
      $(this).data('displaySaved',$(this).css('display'));
		$(this).css('display','inline-block');
		//reset each text block to its original font size and height, then save its original font size and any transition data
		$(this).find(".fixedSizeText, .fixedSizeTextHalf, .fixedSizeTextMobile").each(function(){
			$(this).addClass('resizeItem'); //ths class is used below to quickly identify targets for resize loop below
         $(this).data('resizeDone',0); //reset resize done indicator
			$(this).data('transition',$(this).css('transition')); //save transition data
			$(this).css('transition','none'); //REMOVE any transition css so font-size changes are instantly reflected
			$(this).css('font-size',''); //reset to default font size
			$(this).data('origSize',parseFloat($(this).css('font-size'))); //save original size for reduction below
		});
		//reduce text block font sizes until overall content size is within the container size or the font simply can't go smaller
		for(i=99;i>=1;i--){ 
         reduceMore=0;
			$(this).find(".resizeItem").each(function(){
				if(!$(this).hasClass('fixedSizeTextMobile') || pageLimitedViewport==1){
					if((!$(this).data('resizeDone'))){ 
						newFontSize=parseFloat($(this).data('origSize')*(.01*i)).toFixed(2); //console.log('newFontSize: '+newFontSize);
						//reduce the font size half as much if requested
						if($(this).hasClass('fixedSizeTextHalf') && pageLimitedViewport!=1){newFontSize=(($(this).data('origSize')-newFontSize)/2)+newFontSize;}
						$(this).css('font-size',newFontSize+'px');
					}
					compareEle=parentEle?parentEle:$(this);
               //console.log(compareEle.width() +' <= '+ containerWidth  +', '+ compareEle.height()  +' <= '+ containerHeight);
               if(compareEle.width() <= containerWidth && compareEle.height() <= containerHeight){
                  $(this).data('resizeDone',1); $(this).css('transition',$(this).data('transition'));
               }else{
                  reduceMore=1;//console.log('reduce more');
               }
				}
			});
			if(!reduceMore){//console.log('breaking');
				break;
			}
		}
		$(this).css('display',$(this).data('displaySaved'));
	});
}

function loadQtip(){ // QTIP v2 - MGS / SMEI
   $('.tipSetup').each(function(){
      $(this).qtip({
         content: $(this).attr('alt'), // Use the ALT attribute as content source
         position: {
            my: 'bottom center',  // Position my top left...
            at: 'top center', // at the bottom right of...
            target: $(this)//'event' // my target
         },
         show:{
            delay:250//,
            //effect:{type:'fade',length:150}
         },
         hide:{
            delay:0//,
            //effect:{type:'fade',length:150}
         },
         style:{ 
            classes: 'qtip-smei qtip-shadow'
         }
      });
   });
   //tool tip setup, will be used if needed (if the tTipSetup array has values)
   if(typeof tTipSetup != "undefined"){
      for(i=0;i<tTipSetup.length;i++){
         $("#"+tTipSetup[i][0]).qtip({
            content:tTipSetup[i][1]
         });
      }
   }
} 

//function to keep an element container, such as a sidenav, onscreen during page scroll - Cavcom 6-29-26
function scrollFixedDomContainer(targetEle,targetContainer,topPad,init){
   if(init==1){
      if(mobileOrTabletDevice==1){return;} //this doesnt work well on mobile browsers
      if(($(targetEle).height()+50)>=$(window).height()){return;} //only allow the nav to have a fixed position IF the window is taller than the nav
      if($(targetEle).closest("#content-inner").length>0 && $(targetEle).width()==$("#content-inner").width()){return;} //dont allow if this dom item is full width
      //console.log($(targetEle).width()+', '+$("#content-inner").width());
      $(targetEle).data('offsetTop',$(targetEle).offset().top);
      $(targetEle).data('origTop',$(targetEle).css('top')); //console.log(origTop+', '+offset.top);
      $(targetEle).data('staticPos',topOffsetCalc(topPad,0,0)); //console.log(staticPos);
      $(window).on('scroll',function(e){//console.log('scrolling this: '+$this);
         scrollFixedDomContainer(targetEle,targetContainer,topPad,0);
      });
   }
   
   fixedPos=$(window).scrollTop()>$(targetEle).data('offsetTop')-$(targetEle).data('staticPos')?1:0;
   contanerOffsetTop=$(targetContainer).offset().top;
   containerHeight=+$(targetContainer).height();
   containerBottom=contanerOffsetTop+containerHeight;
   navOffsetTop=$(window).scrollTop()+$(targetEle).data('staticPos');
   navBottomPos=navOffsetTop+$(targetEle).outerHeight();
   pastBtm=navBottomPos>=containerBottom?1:0;

   $(targetEle).css({
      position: pastBtm?'absolute':(fixedPos?'fixed':'relative'),
      top: pastBtm?'auto':(fixedPos?$(targetEle).data('staticPos'):$(targetEle).data('origTop')),
      bottom: pastBtm?'0px':'auto',
   });
};

$(document).ready(function(){
   //setup lazy load
	if(typeof $.fn.lazy === "function" && (typeof lazyCustomLoad=='undefined'||lazyCustomLoad!=1)){lazyLoader();}
	
   //setup image map dynamic resizing if available
	if(typeof $.fn.rwdImageMaps === "function"){$('img[usemap]').rwdImageMaps();}
	
   //toggle fixed position elements on mobile devices when any inputs are in focus (when the keyboard is present) so they don't interfere with other elements on the page
	//this will add and remove the mobileFixedFix class to the document - make sure any fixed elements that need to be hidden when the keyboard is present include the mobileFixedFix class
	if(mobileOrTabletDevice==1){
		/* cache dom references */ 
		var $body = jQuery('body'); 
		/* bind events */
		$(document)
		.on('focus', 'input, textarea, select', function(e) { //alert($(e.target).hasClass("noMobileFixedFix"));
			if($(e.target).hasClass("noMobileFixedFix")==false && $(e.target).is(":radio")==false && $(e.target).is(":checkbox")==false){ //DONT apply the mobileFixedFix class if explicity told not to by the current input
				$body.addClass('mobileFixedFix');
			}
		})
		.on('blur', 'input, textarea, select', function(e) {
			$body.removeClass('mobileFixedFix');
		});
	}

	//setup overlay behavior
	if($("#onetimeAlertDiv").length>0){
		$("#onetimeAlertDiv").on('click',function(event){event.stopPropagation();$('#onetimeAlertDiv').css('display','none').html('&nbsp;');});
		$("#onetimeAlertPopClose").on('click',function(event){event.stopPropagation();$('#onetimeAlertDiv').css('display','none').html('&nbsp;');});
		$("#onetimeAlertMsg").on('click',function(event){event.stopPropagation();});
	}
	olDivs=['fl','ft','ac','st','pg'];
	for(i in olDivs){//alert(olDivs[i]);
		if($("#"+olDivs[i]+"PopDiv").length>0){$("#"+olDivs[i]+"PopDiv").on('click',function(event){event.stopPropagation();});}
		if($("#"+olDivs[i]+"PopHandleDiv").length>0){$("#"+olDivs[i]+"PopHandleDiv").on('click',function(event){event.stopPropagation();});}
		if($("#"+olDivs[i]+"CoverDiv").length>0){$("#"+olDivs[i]+"CoverDiv").on('click',function(event){event.stopPropagation();hidePopDiv($(this).attr('id').substr(0,2));});}
		//$("#"+olDivs[i]+"PopDiv").easydrag(true);$("##"+olDivs[i]+"PopDiv").setHandler("#"+olDivs[i]+"HandlePopDiv");
	}

	//add standard mouse over actions to designated items
	preloadTogImgs=new Array();
	$(".mouseTogImage").each(function(){ //if the rel attribute has value, use it as the fading target - or situation where rolling over one element triggers fading of another
		//setup over image preload
		imgItem=$(this).attr('rel')?$(this).attr('rel'):$(this).attr('id');
		if($("#"+imgItem).attr('src')){
			newImgPath=stringReplace($("#"+imgItem).attr('src'),'_norm','_over');
			preloadTogImgs[preloadTogImgs.length]=newImgPath;//alert(newImgPath);
		}
		//aply mouse actions
		$(this).on('mouseenter',function(){imageSwap('enter',($(this).attr('rel')?$(this).attr('rel'):$(this).attr('id')));});
		$(this).on('mouseleave',function(){imageSwap('leave',($(this).attr('rel')?$(this).attr('rel'):$(this).attr('id')));});
	});

	if(preloadTogImgs.length>0){preloadImages(preloadTogImgs);} //if over state images were found, preload them here
	
   //setup automatic pinterest sharing overlay for selected images
	$(".pin-img").each(function(){
		if($(this).css('position')!='absolute'&&$(this).css('position')!='fixed'){
			if(typeof(pinterestBtn)=='undefined'){pinterestBtn='small';}//pinterestBtn may be set by header or footer scripts
			//check for lazy loading images, and get the actual image source if needed
			imgSrc=$(this).attr('src').indexOf('spacer.gif')==-1?$(this).attr('src'):(typeof $(this).attr('data-original')!='undefined'?$(this).attr('data-original'):(typeof $(this).attr('data-src')!='undefined'?$(this).attr('data-src'):"")); 
			if(imgSrc!=""){ //continue only if there is a source value for the current image
				$(this).css('position','relative');
				if($(this).css('display')=='block'&&($(this).css('margin-left')=='auto'||$(this).css('margin-right')=='auto')){$(this).css('clear','both');}
				$(this).wrap('<span class="pin-span">');
				pinPage=location.protocol+'//'+location.host+location.pathname;
				pinImgURL=imgSrc.indexOf('http')==-1?location.protocol+'//'+location.host+imgSrc:imgSrc;
				pinURL="http://pinterest.com/pin/create/button/?url="+encodeURIComponent(pinPage)+"&media="+encodeURIComponent(pinImgURL)+"&description="+encodeURIComponent($(this).attr('alt'));
				pinTrack="";//"<?php if(accessData("liveSite") && $_SESSION['masterPrefs']['gaCode']){ ?>_gaq.push(['_trackEvent','outbound-article','http://pinterest.com']);<?php } ?>";
				//for some reason the display:none in the pin-btn class isn't reliable, so manually adding it here
				$(this).after('<a href="'+pinURL+'" onclick="'+pinTrack+'" class="pin-btn'+(pinterestBtn=='small'?'-sm':'')+'" target="_blank" style="display:none;"></a>'); 
				$(this).on('mouseenter',function(){ //adjust pin button location dynamically when the user rolls over the image
					pinTop=$(this).position().top+(($(this).css('margin-top')!='' && $(this).css('margin-top')!='auto')?parseInt($(this).css('margin-top'))-(pinterestBtn=='small'?53:60):0)+$(this).height(); //alert(pinTop);
					pinLeft=$(this).position().left+(($(this).css('margin-left')=='auto')?(($(this).outerWidth(true)-$(this).width())/2):parseInt($(this).css('margin-left')))+$(this).width()-(pinterestBtn=='small'?44:60); //alert(pinLeft);
					$(this).next().css({'top':pinTop,'left':pinLeft,'display':'block'});
				});
				$(this).parent().on('mouseleave',function(){$(this).children('a').css({'display':'none'});}); //hide the pin button when the user rolls out of the image enclosing SPAN (added above)
			}
		}
	});

	$(".presetLowOpacity").each(function(){ //if the rel attribute has value, use it as the fading target - or situation where rolling over one element triggers fading of another
		$($(this).attr('rel')?'#'+$(this).attr('rel'):this).css({opacity:.35});
	});
	$(".mouseTogOpacity").each(function(){ //if the rel attribute has value, use it as the fading target - or situation where rolling over one element triggers fading of another
		$(this).on('mouseenter',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:.75},200,'easeOutQuad');});
		$(this).on('mouseleave',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:1},200,'easeOutQuad');});
	});
	$(".mouseTogOpacity2").each(function(){ //if the rel attribute has value, use it as the fading target - or situation where rolling over one element triggers fading of another
		$(this).on('mouseenter',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:.5},200,'easeOutQuad');});
		$(this).on('mouseleave',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:1},200,'easeOutQuad');});
	});
	$(".mouseTogOpacityUp").each(function(){ //if the rel attribute has value, use it as the fading target - or situation where rolling over one element triggers fading of another
		$($(this).attr('rel')?'#'+$(this).attr('rel'):this).css({opacity:.75});
		$(this).on('mouseenter',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:1},200,'easeOutQuad');});
		$(this).on('mouseleave',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:.75},200,'easeOutQuad');});
	});
	$(".mouseTogOpacityUp2").each(function(){ //if the rel attribute has value, use it as the fading target - or situation where rolling over one element triggers fading of another
		$($(this).attr('rel')?'#'+$(this).attr('rel'):this).css({opacity:.5});
		$(this).on('mouseenter',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:1},200,'easeOutQuad');});
		$(this).on('mouseleave',function(){$($(this).attr('rel')&&$(this).attr('rel')!='shadowbox'?'#'+$(this).attr('rel'):this).stop().animate({opacity:.5},200,'easeOutQuad');});
	});
   
	//add hide parent mouse action where needed
	$(".hideParentDiv").each(function(){
		$(this).on("mouseup",function(){$(this).parent().fadeOut(200);/*$(this).parent().css('display','none')*/;});
	});

	//add media thumbnail play button animation - on mousedown for mobile devices - NOT rollovers
	$(".media-callout").on((mobileOrTabletDevice==1?"mousedown":"mouseenter"),function(){
		tSize=$(this).find('.media-callout-thumb'); tWidth=tSize.width(); tHeight=tSize.height(); bStartSize=52; bEndSize=65;
		$(this).find('.media-callout-play').stop()
		.css({width:bStartSize,top:parseInt((tHeight/2)-(bStartSize/2)),left:parseInt((tWidth/2)-(bStartSize/2)),opacity:.7})
		.animate({width:bEndSize,top:parseInt((tHeight/2)-(bEndSize/2)),left:parseInt((tWidth/2)-(bEndSize/2)),opacity:1},130,'');
		//$(this).find('.media-callout-share-btn').stop().css({display:'block'});
		$(this).find('.media-callout-share-btn').stop().delay((mobileOrTabletDevice==1?500:0)).fadeIn(130);
	});
	if(mobileOrTabletDevice!=1){
		$(".media-callout").on("mouseleave",function(){
			tSize=$(this).find('.media-callout-thumb'); tWidth=tSize.width(); tHeight=tSize.height(); bStartSize=52; bEndSize=65;
			$(this).find('.media-callout-play').stop().
			animate({width:bStartSize,top:parseInt((tHeight/2)-(bStartSize/2)),left:parseInt((tWidth/2)-(bStartSize/2)),opacity:.7},130,'');
			//$(this).find('.media-callout-share-btn').stop().css({display:'none'});
			$(this).find('.media-callout-share-btn').stop().fadeOut(130);
		});
	}

   staticPopTop=findStaticPopTop();

   //when resizing or changing orientation, update page layout elements that may have changed with the resize
   $(window).on("resize",function(){//alert('resize'+', '+pageLayoutOrient+', '+returnPageOrientation()); //console.log(window.innerHeight+"\n"+console.log());
      if(!pageLayoutNoResizeUpdate && (!mobileOrTabletDevice || pageLayoutOrient!=returnPageOrientation())){ //on mobile devices, only run resize code when changing orientation, since vertical size changes quite a bit with browser nav bar movement
         updatePageLayout(0);
      }
      //move the overlay popup div with the window resize if not a mobile device and a popup div is open
      //NOTE that internet explorer will fire this resize event when ANY element on the page is resized, NOT just the window - so only run popWinPosAdjust when the actual window is resized
      if(mobileOrTabletDevice!=1 && popDivID!=0){
         if(curWindowWidth!=$(window).width() || curWindowHeight!=$(window).height()){ //alert(curWindowWidth+','+$(window).width()+','+curWindowHeight+','+$(window).height()); 
            popWinPosAdjust();
         }
      }
   });

   //finally run the default fade-block fadeout if not otherwise configured
   if(pageFadeBlockCustom!=1){pageFade();/*console.log('page fade');*/} 
});

