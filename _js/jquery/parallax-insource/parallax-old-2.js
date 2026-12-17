
/* InSource Media parallax - setup for CavCom v2 */

//javascript calls that force a browser reflow: https://gist.github.com/paulirish/5d52fb081b3570c81e3a

//at some point, experiment with the direct canvas draw ideas found in parallax-canvas.js file - see if this works better on Safari 11 
	
if(typeof mobileOrTabletDevice === 'undefined'){mobileOrTabletDevice=0;} //set in header script
if(typeof prlxDefType === 'undefined'){var prlxDefType=mobileOrTabletDevice?'relative':'fixed';} //may be set in enclosing script
if(typeof prlxDefIndex === 'undefined'){var prlxDefIndex=0;} //may be set in enclosing script - set the default z-index:-1 for divs

var prlxAlwaysResize=0;
var prlxActive=0;
var noPrlx=0;//mobileOrTabletDevice?1:0;
var prlxDev=1;
var prlxUpdating=0;
var prlxCurScrollTop=0;
var prlxCurWinWidth=0;
var prlxCurWinHeight=0;
var prlxFixed=prlxDefType.indexOf('fixed')!=-1?1:0; //default to fixed position parallax type
var prlxFixedBkgd=prlxDefType=='fixedbkgd'?1:0; //NOTE - currently using the background fixed parallax images DOES NOT WORK for callout fader, since the callout fade code is NOT tied to these fixed divs
//var prlxCanvas=0; //https://www.html5rocks.com/en/tutorials/speed/parallax/ & https://www.html5rocks.com/static/demos/parallax/demo-3/demo.html - THIS WOULD NOT WORK FOR FADING DIVS SINCE WE'RE CREATING A SINGLE CANVAS WITH ALL ELEMENTS				
	
function prlxConfig(pxParent,pxImg,pxScale,pxHorizPos,pxVertPos,pxClass,pxAddDiv,pxAltSize,prlxType,prlxIndex,prlxMobileForce){ //console.log('setup for: '+pxParent+', '+pxImg);
	if(typeof pxScale !== 'number'||pxScale<1){pxScale=1.3;}
	if(typeof pxVertPos !== 'number'){pxVertPos=50;}
	if(typeof pxHorizPos !== 'number'){pxHorizPos=50;} //console.log(pxVertPos+', '+pxHorizPos);
	if(typeof prlxType === 'undefined' || prlxType==''){prlxType=prlxFixed?'fixed'+(prlxFixedBkgd?'bkgd':''):'relative';} //console.log(pxVertPos+', '+pxHorizPos);
	if(typeof prlxIndex !== 'number'){ //possible custom per-parallax option for z-indexing
		prlxIndex=prlxType.indexOf('fixed')==-1?0:(prlxDefIndex?prlxDefIndex:((prlxType=='fixedbkgd' || (prlxType=='fixed' && prlxDefIndex))?-1:0));
	}
	if(typeof prlxMobileForce !== 'number'){prlxMobileForce=0;}
	
	prlxIsFixed=prlxType.indexOf('fixed')!=-1?1:0;
	if(prlxIsFixed && mobileOrTabletDevice){prlxType='relative';}
	if(noPrlx||pxScale==1||(mobileOrTabletDevice && !prlxMobileForce)){pxScale=1;prlxIsFixed=0;prlxType='relative';}
	
	//console.log(prlxType);
	
	pxBkgdSize=pxAltSize=='fullheight'||pxAltSize=='fullHeight'||pxAltSize=='full-height'?'auto 100%':(pxAltSize=='fullwidth'||pxAltSize=='fullWidth'||pxAltSize=='full-width'?'100% auto':'cover');//console.log(pxBkgdSize);
	
	//make sure we're dealing with a jquery object
	if(typeof pxParent !== 'object'){pxParent=$(pxParent);}
	//make sure the parent div will hide the parallax div expansion
	pxParent.css({overflow:'hidden'});
	//only set parent position to relative if it isn't already absolute
	if(pxParent.css('position')!='absolute'){pxParent.css({position:'relative'});} 
	if(!pxParent.data('prlxref')){//console.log('set prlxref parent data');
		pxParent.data('prlxref',parseInt(Math.random()*99999999999));
		pxParent.addClass('prlxParent_'+pxParent.data('prlxref'));
	}
	pxParentRef=pxParent.data('prlxref');
	//get rid of any previously configured parallax image div in this parent div UNLESS asked explicity to add another div
	if(!pxAddDiv){//console.log('remove: '+'.prlxChild_'+pxParentRef);
		$('.prlxChild_'+pxParentRef).remove();
		if(prlxFixedBkgd){$('.prlxFixedParent_'+pxParentRef).remove();}
	}
	pxChildCt=$('.prlxChild_'+pxParentRef).length+1;
	//add the parallax image div
	pxDiv="";
	if(prlxIsFixed){pxDiv+='<div class="prlxFixedParent_'+pxParentRef+'" style="position:fixed;overflow:hidden;'+(prlxIndex?'z-index:'+prlxIndex+';':'')+'">';}
	//if(prlxDev&&!pxAddDiv){pxDiv+='<div style="position:absolute;top:0px;left:0px;bottom:0px;right:0px;background-color:#006633;"></div>';}
	pxDiv+='<div class="prlxChild_'+pxParentRef+' prlxImgDiv_'+pxParentRef+'_'+pxChildCt+(pxScale>1?' prlxImgDiv':'')+(pxClass?' '+pxClass:'')+'" data-prlxfixed="'+prlxIsFixed+'" data-prlxtype="'+prlxType+'" data-prlxref="'+pxParentRef+'" data-scale="'+pxScale+'" '+
	'style="background-repeat:no-repeat;background-image:url('+pxImg+');background-position:'+pxHorizPos+'% '+pxVertPos+'%;background-size:'+pxBkgdSize+';'+(prlxIndex?'z-index:'+prlxIndex+';':'')+
	'position:absolute;top:0px;left:0px;bottom:0px;right:0px;'+(noPrlx?'':'transform-origin:'+pxHorizPos+'% 50%;transform:scale('+pxScale+');')+'"></div>';
	if(prlxIsFixed){pxDiv+='</div>';}
	//attach new parallax div to the DOM
	if(prlxType=='fixedbkgd'){
		$('body').prepend(pxDiv);
	}else{
		pxParent.append(pxDiv);
	}
	
	//position the newly added parallax image div
	if(pxScale>1){
		prlxUpdate($('.prlxImgDiv_'+pxParentRef+'_'+pxChildCt),1);
	}
}

function prlxUpdate(pxEle,setDimensions){
	if(noPrlx){return;} //no parallax on mobile devices
	prlxCk=[]; prlxMv=[]; 
	prlxScrollTop=$(window).scrollTop();
	prlxWinHeight=$(window).height();
	//prlxScrollTop=window.pageYOffset;//$(window).scrollTop();
	//prlxWinHeight=window.innerHeight;//$(window).height();
	
	if(typeof pxEle === 'undefined'||pxEle==0){
		$('.prlxImgDiv').each(function(){prlxCk.push($(this));});
	}else{ 
		prlxCk.push(pxEle);
	}
	for(i=0;i<prlxCk.length;i++){ //first get all rects and offsets before creating new paints
		pxEle=prlxCk[i]; 
		pxParent=$(".prlxParent_"+pxEle.data('prlxref'));
		
		dispNone=pxParent.css('display')=='none'?1:0;
		if(dispNone){pxParent.css('display','block');}
		
		if(setDimensions || prlxAlwaysResize /*|| pxEle.data('parentTop')!=pxParent.offset().top*/){//console.log('set dimensions');
			
			pxEle.data('parentTop',pxParent.offset().top);
			pxEle.data('parentHeight',pxParent.height());
			
			if(pxEle.data('prlxfixed')){
				pxFixedContainer=$(".prlxFixedParent_"+pxEle.data('prlxref'));
				pxFixedContainer.css({
					height:pxEle.data('parentHeight'),
					width:pxParent.width(),
					left:pxParent.offset().left
				});
			}
			
			//pxEleRect=pxEle[0].getBoundingClientRect()
			//pxEle.data('scaledHeight',pxEleRect.height);
			pxEle.data('scaledHeight',pxEle.height()*pxEle.data('scale'));
		}
		//this method of checking visibility may be CPU heavy
		pxParentRect=pxParent[0].getBoundingClientRect();
		pxVisible=(pxParentRect.height > 0 || pxParentRect.width > 0) &&
		pxParentRect.bottom >= 0 &&
		pxParentRect.right >= 0 &&
		pxParentRect.top <= (window.innerHeight || document.documentElement.clientHeight) &&
		pxParentRect.left <= (window.innerWidth || document.documentElement.clientWidth)?1:0;
		if(pxVisible){ //console.log('visible');*/
		//this method doesn't work well on mobile devices
		//if(prlxScrollTop>=(pxEle.data('parentTop')-prlxWinHeight) && prlxScrollTop<= pxEle.data('parentTop')+pxEle.data('parentHeight')){
			
			pxHeight=pxEle.data('scaledHeight');
			pxMotionLimit=(pxHeight-pxEle.data('parentHeight'))/pxEle.data('scale');
			pxPartialTravel=pxEle.data('parentTop')<prlxWinHeight?1:0;
			pxTravelHeight=pxPartialTravel?pxEle.data('parentTop'):prlxWinHeight;
			
			pxActiveDistance=pxTravelHeight+pxEle.data('parentHeight');
			//pxHeightRatio=prlxWinHeight/(pxActiveDistance-pxHeight);
			pxHeightRatio=prlxWinHeight/(pxActiveDistance); //console.log(pxHeightRatio);
			
			//need to make sure there will be at least .5 ratio at the screen edges naturally - if not, use the first code group
			
			pxSizeSafe=pxHeightRatio>.56?1:0;
			
			if(pxPartialTravel || pxSizeSafe){//console.log('safe');
				//this method only allows the parallax image to reach .5 ratio as it hits the screen edge
				//this allows more of the image to be on screen, requiring less zoom for the same movement
				//HOWEVER, this creates unpredictable results at smaller screen sizes, when the image fills a large part of the screen
				//this seems to work OK for partial travel images, as they dont ever disappear off the bottom of the screen, and thus dont need extra image for that travel
				pxActiveDistance=pxPartialTravel?pxTravelHeight+pxEle.data('parentHeight'):pxTravelHeight-pxEle.data('parentHeight');
				pxActiveDistanceSplit=pxActiveDistance/2;
				
				pxScrollPosCenter=prlxScrollTop+(pxTravelHeight/2);
				pxParentPosCenter=pxEle.data('parentTop')+(pxEle.data('parentHeight')/2);
				
				pxStart=pxParentPosCenter-pxActiveDistanceSplit;
				pxEnd=pxParentPosCenter+pxActiveDistanceSplit;
				pxRelStart=pxScrollPosCenter-pxStart;
				pxRatio=(-1+(pxRelStart/pxActiveDistanceSplit))/2;
			}else{//console.log('limit');
				//pxActiveDistance=pxTravelHeight+pxEle.data('parentHeight');
				curRelPos=prlxScrollTop-(pxEle.data('parentTop')-prlxWinHeight);
				pxRatio=-.5+(curRelPos/pxActiveDistance);
			}
			
			pxTranslate=(pxMotionLimit*pxRatio);
			
			//console.log(pxRatio+', '+pxTranslate+', '+pxHeight);
			
			//#### TRYING TO SOLVE THE ISSUE OF PRLX IMAGES GOING IN REVERSE IF THEIR HEIGHT AND SCALE ARE A CERTAIN SIZE #### //
			
			//THIS REVOLVES AROUND THE FACT THAT I SET THE RATIO TO = .5 OR -.5 AT THE SCREEN EDGES, AND THEN CONTINUE FROM THERE.. BUT THIS CAN CAUSE ISSUES BECAUSE THE RATIO AND TOTAL MOVEMENT IS NOW DEPENDENT ON VIEWPORT HEIGHT
			
			/*
			pxRatioTmp=(-1+(pxTravelHeight/pxActiveDistanceSplit))/2;
			pxTranslateTmp=(pxMotionLimit*pxRatioTmp);
			
			pxTranslateTop=(pxEle.data('parentTop')-pxEle.data('parentHeight'))+pxTranslateTmp;
			
			pxTranslateBottom=(pxEle.data('parentTop')+(!pxPartialTravel?prlxWinHeight:0))-pxTranslateTmp;
			
			//pxTranslateBottom=((pxEle.data('parentTop')+pxTravelHeight)-(pxMotionLimit/2))-pxTranslateTmp;
			//pxTranslateTop=(pxEle.data('parentTop')-pxEle.data('parentHeight'))+(pxMotionLimit/2)+pxTranslateTmp
			
			//finalTop=pxTranslateTmp
			$("#devtxt").val(pxRatio+', '+pxRatioTmp+', '+pxTranslateTmp+', '+pxTranslateTop+', '+pxTranslateBottom).css({display:'block',position:'fixed',width:'100%',maxWidth:'100%',height:'100px',zIndex:30000});
			*/
			
			
			//$("#devtxt").val(pxHeight+', '+).css({display:'block',position:'fixed',width:'100%',maxWidth:'100%',height:'100px',zIndex:30000});
			//$("#devtxt").val(((pxHeight*2)+pxActiveDistance)+', '+(prlxWinHeight*2)).css({display:'block',position:'fixed',width:'100%',maxWidth:'100%',height:'100px',zIndex:30000});
			//$("#devtxt").val(pxRatio+', '+(pxEle.data('parentTop')+pxTranslate)).css({display:'block',position:'fixed',width:'100%',maxWidth:'100%',height:'100px',zIndex:30000});
			//$("#devtxt").val(pxHeight+', '+prlxWinHeight).css({display:'block',position:'fixed',width:'100%',maxWidth:'100%',height:'100px',zIndex:30000});
			//if(prlxWinHeight<=pxHeight){continue;}  //doesnt solve it
			//if(pxTravelHeight<=pxHeight){continue;}  //doesnt solve it
			
			//$("#devtxt").val(pxRatio+', '+pxRatioTmp+', '+pxTranslateTmp).css({display:'block',position:'fixed',width:'100%',maxWidth:'100%',height:'100px',zIndex:30000});
			//console.log(pxMotionLimit+', '+pxRelStart+', '+pxActiveDistanceSplit+', '+pxRatio+', '+pxTranslate/*+', '+pxEle.data('parentHeight')*/);
			//$("#devtxt").val(prlxWinHeight+' / '+pxHeight+', '+pxTravelHeight+', '+pxActiveDistance+', '+pxActiveDistanceSplit+', '+pxRatio+', '+pxTranslate).css({display:'block',position:'fixed',width:'100%',maxWidth:'100%',height:'100px',zIndex:30000});
			
			//pxEle.css({"transform":"scale("+pxEle.data('scale')+") translate3d(0px,"+pxTranslate+"px,0px)"});
			prlxMv.push({
				'pxEle':pxEle,
				'pxTranslate':pxTranslate
			});
		}else{
			if(pxEle.data('prlxfixed')){pxEle.css('display','none');}
		}
		if(dispNone){pxParent.css('display','none');}
	}
	for(i=0;i<prlxMv.length;i++){ //next process all currently animating divs
		$(prlxMv[i].pxEle).css({
			display:'block',
			//transform:"scale("+prlxMv[i].pxEle.data('scale')+") translate(0px,"+prlxMv[i].pxTranslate+"px)"
			transform:"scale("+prlxMv[i].pxEle.data('scale')+") translate3d(0px,"+prlxMv[i].pxTranslate+"px,0px)"
		});
		if(prlxMv[i].pxEle.data('prlxfixed')){
			$(prlxMv[i].pxEle).parent().css({
				top:prlxMv[i].pxEle.data('parentTop')-prlxScrollTop
			});
		}
	}
	//clear prlxUpdating variable, allowing another cycle
	prlxUpdating=0;
	if(prlxMv.length>0){prlxActivate();}
}

//update parallax image positions on scroll
//$(window).scroll(function(){prlxUpdate();});
//$(window).resize(function(){
	/*plrxResizeUpdate=1;
	if(typeof returnPageOrientation == 'function'){ //on mobile devices, only run resize code when changing orientation, since vertical size changes quite a bit with browser nav bar movement
		if(mobileOrTabletDevice && pageLayoutOrient==returnPageOrientation()){
			plrxResizeUpdate=0;
		}
	}
	if(plrxResizeUpdate){console.log('resize update');prlxUpdate(0,1);}
	*/
	//console.log('resize update');prlxUpdate(0,1);	
	
//});
/*
$(window).scroll(function(){prlxScrollTrigger();});

function prlxScrollTrigger(){
	if(!prlxUpdating){ //could this gate possibly leave an unadjusted parallax frame if final scroll position value is set while a parallax animation is in process?
		requestAnimationFrame(function(){prlxUpdate();}); //forces the parallax animation to happen once per animation frame, and optimizes its execution timing
	}
	prlxUpdating=1;
}
*/

//update parallax image positions on scroll using requestAnimationFrame - //https://www.html5rocks.com/en/tutorials/speed/animations/

function prlxActivate(){
	if(prlxActive){return;}
	prlxActive=1;
	prlxUpdateCheck();
}

function prlxUpdateCheck() {
	if(!prlxActive){return;}
	prlxResize=prlxCurWinWidth != window.innerWidth/*||prlxCurWinHeight != window.innerHeight*/?1:0;
	if(prlxCurScrollTop == window.pageYOffset && !prlxResize){ // Avoid overcalculations
		requestAnimationFrame(prlxUpdateCheck);
	}else{
		prlxCurScrollTop = window.pageYOffset;
		prlxCurWinWidth = window.innerWidth;//console.log(prlxCurScrollTop+' - '+prlxCurWinWidth);
		prlxCurWinHeight = window.innerHeight;//console.log(prlxCurScrollTop+' - '+prlxCurWinWidth);
		prlxUpdate(0,prlxResize);
		requestAnimationFrame(prlxUpdateCheck);
	}
}

/*$(window).resize(function(){
	plrxResizeUpdate=1;
	if(typeof returnPageOrientation == 'function'){ //on mobile devices, only run resize code when changing orientation, since vertical size changes quite a bit with browser nav bar movement
		if(mobileOrTabletDevice && pageLayoutOrient==returnPageOrientation()){
			plrxResizeUpdate=0;
		}
	}
	if(plrxResizeUpdate){console.log('resize update');prlxUpdate(0,1);}
	//console.log('resize update');prlxUpdate(0,1);	
});*/

//$(document).ready(function(){prlxUpdateCheck();});





