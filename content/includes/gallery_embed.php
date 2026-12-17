<div id="galleryEmbed_content_setup" style="display:none;"></div><!--SHARED storage div for all galleryEmbed content setups-->
<script type="text/javascript">
	//setup object to hold data for all gallery embed slideshows
	gEmbedData=new Object();
	gEmbedFadeInSpeed=300;
	gEmbedAnimDur=<?php print $_SESSION['masterPrefs']['galleryDissolve']?($_SESSION['masterPrefs']['galleryDissolve']*100):600; ?>;
	gEmbedBtnsAnimSpeed=150;
	gEmbedBtnAnimOpacity=.4;
	gEmbedLoop=1<?php #print $_SESSION['masterPrefs']['gallerySlidesLoop']!='no'?1:0; ?>;
	gEmbedTrans="<?php print $_SESSION['masterPrefs']['gallerySlidesTrans']?$_SESSION['masterPrefs']['gallerySlidesTrans']:'slide'; ?>";
	gEmbedEasing="<?php print $_SESSION['masterPrefs']['gallerySlidesEasing']?$_SESSION['masterPrefs']['gallerySlidesEasing']:'easeInOutQuad'; ?>";
	gEmbedArrowAnimDist=2;
	
	//prep any slideshows
	$(document).ready(function(){
		/*//lazy load slideshows using waypoint method
		$('.galleryEmbed').waypoint(function() { 
				gID=$(this).attr('id').split('_')[1];
				if(gEmbedData['slides'+gID][2]==0){gEmbedData['slides'+gID][2]=1;gEmbedInitSlides(gID,1);}
			}, 
		{ offset: '100%' });*/
		if(mobileOrTabletDevice==1){ //setup mobile/non-mobile specific setup
			$('.galleryEmbed-slides').each(function(){ 
				var $this=$(this);
				$this.touchwipe({
					wipeLeft: function() {gEmbedAdvanceSlides($this.attr('id').split('galleryEmbed_slides_')[1],'next',1);},
					wipeRight: function() {gEmbedAdvanceSlides($this.attr('id').split('galleryEmbed_slides_')[1],'back',1);},
					//min_move_x: 20,
					//min_move_y: 20,
					preventDefaultEvents: false
				});
			});
		}else{
			gEmbedControlsSetup();
		}
	});
	/*//function to update a pinterest link
	function galleryEmbedUpdatePinterestLink(gID,imgSrc,imgDesc){
		pinPage=location.protocol+'//'+location.host+location.pathname;
		pinImgURL=imgSrc.indexOf('http')==-1?location.protocol+'//'+location.host+imgSrc:imgSrc;
		pinURL="http://pinterest.com/pin/create/button/?url="+encodeURIComponent(pinPage)+"&media="+encodeURIComponent(pinImgURL)+"&description="+encodeURIComponent(imgDesc);
		$("#galleryEmbed_"+gID+" .pin-btn").attr('href',pinURL);
	}*/
	
	function gEmbedControlsSetup(){
		//setup slideshow controls
		$(".galleryEmbed-left").each(function(){ //alert($(this).css('left'));
			$(this).data({'origLeft':parseInt($(this).css('left')),'isFull':$(this).attr('src').indexOf('-full')!=-1?1:0}); 
			$(this).css({'opacity':($(this).data('isFull')?0:gEmbedBtnAnimOpacity),'left':$(this).data('origLeft')+gEmbedArrowAnimDist});
			$(this).on('mouseenter',function(){$(this).stop().css({'display':'block'}).animate({opacity:1,left:$(this).data('origLeft')},gEmbedBtnsAnimSpeed,'easeInOutQuad');});
			$(this).on('mouseleave',function(){$(this).stop().animate({opacity:($(this).data('isFull')?1:gEmbedBtnAnimOpacity),left:$(this).data('origLeft')+gEmbedArrowAnimDist},gEmbedBtnsAnimSpeed,'easeInOutQuad');});
		});
		$(".galleryEmbed-right").each(function(){ 
			$(this).data({'origRight':parseInt($(this).css('right')),'isFull':$(this).attr('src').indexOf('-full')!=-1?1:0}); 
			$(this).css({'opacity':($(this).data('isFull')?0:gEmbedBtnAnimOpacity),'right':$(this).data('origRight')+gEmbedArrowAnimDist});
			$(this).on('mouseenter',function(){$(this).stop().css({'display':'block'}).animate({opacity:1,right:$(this).data('origRight')},gEmbedBtnsAnimSpeed,'easeInOutQuad');});
			$(this).on('mouseleave',function(){$(this).stop().animate({opacity:($(this).data('isFull')?1:gEmbedBtnAnimOpacity),right:$(this).data('origRight')+gEmbedArrowAnimDist},gEmbedBtnsAnimSpeed,'easeInOutQuad');});
		});
		/*//control arrow opacity on full-width slideshows
		$(".galleryEmbed-full-advance").each(function(){ 
			$(this).on('mouseenter',function(){$(this).find(".galleryEmbed-arrows").stop().css({'display':'block'}).animate({opacity:1},gEmbedBtnsAnimSpeed,'');});
			$(this).on('mouseleave',function(){$(this).find(".galleryEmbed-arrows").stop().css({'display':'block'}).animate({opacity:0},gEmbedBtnsAnimSpeed,'');});
		});*/
		//advance slideshow on mouseup on slides, and hilight forward arrow
		$(".galleryEmbed-slides-advance").each(function(){ 
			$(this).css({'cursor':'pointer'}).on("mouseup",function(){gEmbedAdvanceSlides($(this).attr('id').split('galleryEmbed_slides_')[1],'next',1);});
			$(this).on('mouseenter',function(){$(this).parent().find(".galleryEmbed-right").animate({opacity:1},gEmbedBtnsAnimSpeed,'');});
			$(this).on('mouseleave',function(){$(this).parent().find(".galleryEmbed-right").animate({opacity:gEmbedBtnAnimOpacity},gEmbedBtnsAnimSpeed,'');});
		});
	}
	
	function gEmbedSlideResize(gID,inc){
		cWidth=Math.floor($("#galleryEmbed_slides_"+gID).width());
		cHeight=Math.floor($("#galleryEmbed_slides_"+gID).height());
		//alert($("#galleryEmbedDisp_slide_"+gID+"_"+inc).width()+', '+$("#galleryEmbedDisp_slide_"+gID+"_"+inc).height()+', '+$("#galleryEmbed_slides_"+gID).width()+', '+$("#galleryEmbed_slides_"+gID).height());
		//resize image to fit available display area
		newSize=resizeRect($("#galleryEmbedDisp_slide_"+gID+"_"+inc).width(),$("#galleryEmbedDisp_slide_"+gID+"_"+inc).height(),cWidth,cHeight); //alert(newSize[0]+','+newSize[1]);
		$("#galleryEmbedDisp_slide_"+gID+"_"+inc).css({width:newSize[0],height:newSize[1]});
		//setup container div padding to center image
		padLeft=newSize[0]<cWidth?Math.floor((cWidth-newSize[0])/2):0;
		padRight=newSize[0]<cWidth?Math.floor(cWidth-(newSize[0]+padLeft)):0;
		padTop=newSize[1]<cHeight?Math.floor((cHeight-newSize[1])/2):0;
		padBottom=newSize[0]<cHeight?Math.floor(cHeight-(newSize[1]+padTop)):0;
		$("#galleryEmbedDisp_slide_div_"+gID+"_"+inc).css({paddingLeft:padLeft,paddingRight:padRight,paddingTop:padTop,paddingBottom:padBottom});
	}
	
	function gEmbedPlayerResize(gID){ //alert($("#galleryEmbed_slides_"+gID).width());
		sHeight=parseInt(($("#galleryEmbed_slides_"+gID).width()/4)*3); //alert(sHeight);
		$("#galleryEmbed_slides_"+gID).height(sHeight);
	}
	
	//function to load images and populate slideshows
	function gEmbedInitSlides(gID,step,winResize){ 
		if(step!=2){step=1;}
		slideID=winResize==1&&gEmbedData['slides'+gID][1]?gEmbedData['slides'+gID][1]:1;
		//alert('init, gID='+gID+', step='+step+', winResize='+winResize+', slideID='+slideID);
		switch(step){
			case 1:
				//initially hide the gallery images scrolling div while first image loads
				$("#galleryEmbed_scroll_"+gID).html('').css('display','none');
				//setup correct height for galleryEmbed-slides to acheive 4x3 dimension
				gEmbedPlayerResize(gID);
				//if(winResize){gEmbedControlsSetup(); gEmbedInitSlides(gID,2,1,slideID);}
				//else{
					<?php /*if(!isMobileDevice('',1)&&$_SESSION['masterPrefs']['projPinterestBtn']!='no'){ ?>
					//setup pinterest icon
					pinTrack="<?php if(accessData("liveSite") && $_SESSION['masterPrefs']['gaCode']){ ?>_gaq.push(['_trackEvent','outbound-article','http://pinterest.com']);<?php } ?>";
					$("#galleryEmbed_"+gID+" .galleryEmbed-slides")
					.wrap('<span class="pin-span">')
					.after('<a href="#" onclick="'+pinTrack+'" class="pin-btn<?php print @$_SESSION['masterPrefs']['projPinterestBtn']=='small'?'-sm':''; ?>" target="_blank" style="display:none;"></a>') //for some reason the display:none in the pin-btn class isn't reliable, so manually adding it here
					.on('mouseenter',function(){ //adjust pin button location dynamically when the user rolls over the image
						pinTop=$(this).position().top+(($(this).css('margin-top')!='' && $(this).css('margin-top')!='auto')?parseInt($(this).css('margin-top'))-<?php print @$_SESSION['masterPrefs']['projPinterestBtn']=='small'?44:60; ?>:0)+$(this).height(); //alert(pinTop);
						pinLeft=$(this).position().left+(($(this).css('margin-left')=='auto')?(($(this).outerWidth(true)-$(this).width())/2):parseInt($(this).css('margin-left')))+$(this).width()-<?php print @$_SESSION['masterPrefs']['projPinterestBtn']=='small'?44:60; ?>; //alert(pinLeft);
						$(this).next().css({'top':pinTop,'left':pinLeft,'display':'block'});
					})
					.parent().on('mouseleave',function(){$(this).children('a').css({'display':'none'});}); //hide the pin button when the user rolls out of the image enclosing SPAN (added above)
					<?php }*/ ?>
					//load slide images into storage div
					for(i=1;i<=gEmbedData['slides'+gID][0];i++){ //alert('i='+i)
						slideImg='<div id="galleryEmbedDisp_slide_div_'+gID+'_'+i+'"><img src="'+(i==1?'':$("#galleryEmbed_slide_"+gID+'_'+i).val())+'" alt="'+$("#galleryEmbed_slide_alt_"+gID+'_'+i).val()+'" id="galleryEmbedDisp_slide_'+gID+'_'+i+'"'+
						' style="width:'+$("#galleryEmbed_slide_width_"+gID+'_'+i).val()+'px;height:'+$("#galleryEmbed_slide_height_"+gID+'_'+i).val()+'px;" /></div>';
						$("#galleryEmbed_slide_storage_"+gID).append(slideImg); //alert(slideImg);
					}
					//load the first image with a callback to fadeup the scrolling display for the current slideshow
					$("#galleryEmbedDisp_slide_"+gID+"_"+slideID).one('load',function(){gEmbedInitSlides(gID,2,slideID);}) //Set something to run when it finishes loading - using .one() ensures the load event will only be triggered ONCE
					.attr('src',$("#galleryEmbed_slide_"+gID+"_"+slideID).val()) //Set the source so it begins fetching
					.each(function(){if(this.complete){$(this).triggerHandler('load');}}); //Cache fix for browsers that don't trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
				//}
			break;
			case 2: //once the first image is loaded, show the image in the slideshow container and fadeup the display
				gEmbedSlideResize(gID,1);
				$("#galleryEmbedDisp_slide_div_"+gID+"_"+slideID).clone(true).attr('id','cOld_'+gID).appendTo("#galleryEmbed_scroll_"+gID);
				$("#galleryEmbed_scroll_"+gID).css('left',0);
				$("#galleryEmbed_scroll_"+gID).fadeIn(gEmbedFadeInSpeed);
				gEmbedData['slides'+gID][1]=slideID;
				$("#galleryEmbed_link_"+gID+"_"+slideID).addClass('galleryEmbed-numbers-live');
				//update slide title
				$("#galleryEmbed_title_outer_"+gID).css('height',0);
				$("#galleryEmbed_title_"+gID).css('display','none').html($("#galleryEmbed_slide_title_"+gID+"_"+slideID).val()).fadeIn(gEmbedFadeInSpeed);
				$("#galleryEmbed_title_outer_"+gID).animate({height:$("#galleryEmbed_title_"+gID).height()},gEmbedFadeInSpeed);
				<?php /*if(!isMobileDevice('',1)&&$_SESSION['masterPrefs']['projPinterestBtn']!='no'){ ?>galleryEmbedUpdatePinterestLink(gID,$("#galleryEmbed_slide_"+gID+"_"+slideID).val(),$("#galleryEmbed_slide_alt_"+gID+"_"+slideID).val());<?php }*/ ?>
			break;
		}
	}
	//function to advance slideshows
	function gEmbedAdvanceSlides(gID,sID,step){ 
		//alert('group ID='+gID+', slide ID='+sID+', step='+step+', group slide count='+gEmbedData['slides'+gID][0]+', group current slide='+gEmbedData['slides'+gID][1]);
		//alert('slide img size='+($("#galleryEmbed_slides_"+gID).width()/2)+" x "+$("#galleryEmbed_slides_"+gID).height());
		if(step!=2){step=1;}
		slideCount=gEmbedData['slides'+gID][0];
		slideLive=gEmbedData['slides'+gID][1];
		sDir=""; slideNew=0; 
		switch(step){
			case 1:
				switch(sID){
					case 'back': sDir='back'; slideNew=(slideLive-1); break;
					case 'next': sDir='next'; slideNew=(slideLive+1); break;
					default: slideNew=parseInt(sID); sDir=slideNew>slideLive?'next':'back'; break;
				}
				//alert('slideNew='+slideNew);
				//now update the slideNew if needed to accomodate looping
				if(slideNew>slideCount){if(gEmbedLoop!=1){return;} slideNew=1;}
				if(slideNew<=0){if(gEmbedLoop!=1){return;} slideNew=slideCount;}
				//if there is a legit slideNew value, update the layout here
				if(slideNew>0 && slideNew!=slideLive){
					if($("#galleryEmbed_scroll_"+gID+" #cNew_"+gID).length>0){$("#galleryEmbed_scroll_"+gID+" #cNew_"+gID).stop();} //stop any existing new image animation (fade and wipe transitions)
					if($("#galleryEmbed_scroll_"+gID+" #cOld_"+gID).length>0){$("#galleryEmbed_scroll_"+gID+" #cOld_"+gID).stop();} //stop any existing old image animation (fade and wipe transitions)
					slideContainerW=$("#galleryEmbed_slides_"+gID).width(); //get the slideshow container width for use below (wipe transitions)
					gEmbedSlideResize(gID,slideLive);
					gEmbedSlideResize(gID,slideNew);
					if(gEmbedTrans=='fade'){ //fading animation - same for next or back slide transitions
						$("#galleryEmbedDisp_slide_div_"+gID+"_"+slideLive).clone(true).attr('id','cOld_'+gID).css({'position':'absolute','top':0,'left':0,'z-index':2,'opacity':1}).appendTo("#galleryEmbed_content_setup");
						$("#galleryEmbedDisp_slide_div_"+gID+"_"+slideNew).clone(true).attr('id','cNew_'+gID).css({'position':'absolute','top':0,'left':0,'z-index':4,'opacity':0}).appendTo("#galleryEmbed_content_setup");
						$("#galleryEmbed_scroll_"+gID+" #cNew_"+gID).animate({opacity:1},gEmbedAnimDur,'',function(){gEmbedAdvanceSlides(gID,sID,2);}); //use linear tween for fades
					}else if(gEmbedTrans=='wipe'){ //setup wipe transition
						$("#galleryEmbedDisp_slide_div_"+gID+"_"+slideNew).clone(true).attr('id','cNew2_'+gID).appendTo("#galleryEmbed_content_setup");
						$("#galleryEmbedDisp_slide_div_"+gID+"_"+slideLive).clone(true).attr('id','cOld2_'+gID).appendTo("#galleryEmbed_content_setup");
						$("#cNew2_"+gID).wrap('<div id="cNew_'+gID+'"></div>'); $("#cNew_"+gID).css({'position':'absolute','top':0,'left':0,'z-index':(sDir=='next'?2:4),'opacity':1,'width':(sDir=='next'?slideContainerW:0)});
						$("#cOld2_"+gID).wrap('<div id="cOld_'+gID+'"></div>'); $("#cOld_"+gID).css({'position':'absolute','top':0,'left':0,'z-index':(sDir=='next'?4:2),'opacity':1,'width':slideContainerW});
						$("#galleryEmbed_scroll_"+gID).html($("#galleryEmbed_content_setup").html());
						$("#galleryEmbed_scroll_"+gID+" #"+(sDir=='next'?'cOld':'cNew')+"_"+gID).animate({width:(sDir=='next'?0:slideContainerW)},gEmbedAnimDur,gEmbedEasing,function(){gEmbedAdvanceSlides(gID,sID,2);}); 			
					}else{ //default to slide transition
						$("#galleryEmbedDisp_slide_div_"+gID+"_"+(sDir=='next'?slideLive:slideNew)).clone(true).attr('id',(sDir=='next'?'cOld_':'cNew_')+gID).appendTo("#galleryEmbed_content_setup");
						$("#galleryEmbedDisp_slide_div_"+gID+"_"+(sDir=='next'?slideNew:slideLive)).clone(true).attr('id',(sDir=='next'?'cNew_':'cOld_')+gID).appendTo("#galleryEmbed_content_setup");
						$("#galleryEmbed_scroll_"+gID).stop().css({left:(sDir=='next'?0:-slideContainerW)}).html($("#galleryEmbed_content_setup").html()).animate({left:(sDir=='next'?-slideContainerW:0)},gEmbedAnimDur,gEmbedEasing,
							function(){gEmbedAdvanceSlides(gID,sID,2);}
						);
					}
					//clear the content setup div - does using this setup div to build the slide animation elements remove occasional flicker issue?
					$("#galleryEmbed_content_setup").html(''); 
					//update slide title and animate height if needed
					$("#galleryEmbed_title_"+gID).animate({opacity:0},(gEmbedFadeInSpeed/2),function(){
					//$("#galleryEmbed_title_"+gID).fadeOut((gEmbedFadeInSpeed/2),function(){
						//$("#galleryEmbed_title_"+gID).html($("#galleryEmbed_slide_title_"+gID+"_"+slideNew).val()).fadeIn((gEmbedFadeInSpeed/2));
						$("#galleryEmbed_title_"+gID).html($("#galleryEmbed_slide_title_"+gID+"_"+slideNew).val()).animate({opacity:1},(gEmbedFadeInSpeed/2));
						$("#galleryEmbed_title_outer_"+gID).animate({height:$("#galleryEmbed_title_"+gID).height()},(gEmbedFadeInSpeed/2));
					});
					
					//update the live image count
					for(i=1;i<=gEmbedData['slides'+gID][0];i++){$("#galleryEmbed_link_"+gID+"_"+i).removeClass('galleryEmbed-numbers-live');}
					$("#galleryEmbed_link_"+gID+"_"+slideNew).addClass('galleryEmbed-numbers-live');
					//update the navigation arrows
					$("#galleryEmbed_left_"+gID).css('display',(gEmbedLoop!=1&&slideNew<=1?'none':'block'));
					$("#galleryEmbed_right_"+gID).css('display',(gEmbedLoop!=1&&slideNew>=slideCount?'none':'block'));
					//update the pinterest link
					<?php /*if(!isMobileDevice('',1)&&$_SESSION['masterPrefs']['projPinterestBtn']!='no'){ ?>updatePinterestLink(gID,$("#galleryEmbedDisp_slide_"+gID+"_"+slideNew).attr('src'),$("#galleryEmbedDisp_slide_"+gID+"_"+slideNew).attr('alt'));<?php }*/ ?>
					//update the live slide value
					gEmbedData['slides'+gID][1]=slideNew;
				}
			break;
			case 2:
				//animation to new slide is complete - remove old slide and reset image position (slide transitions)
				$("#cOld_"+gID).remove();
				$("#galleryEmbed_scroll_"+gID).css({left:0});
			break;		
		}
	}
</script>