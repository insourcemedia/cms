<?php  #GALLERY accessData('onPageGalleries');

#$_SESSION['mediaDef']['galleries']=array('maxW'=>850,'maxH'=>650,'quality'=>$imgQ,'imgBkgd'=>'','pgDisp'=>'onpage',//pgDisp is onpage or overlay
#'tMaxW'=>220,'tMaxH'=>165,'tBorder'=>1,'tBorderColor'=>'8e8e8e','tMargin'=>4,'tRowMax'=>3,'tSelBorder'=>3,'tSelColor'=>'4988c6',
#'dMaxW'=>674,'dMaxH'=>506,'dCrop'=>1,'dCropW'=>1,'dCropH'=>1,'dBorder'=>3,'dBorderColor'=>'4988c6','dPad'=>3);

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//setup media def values
#mediaDefSetup(); - done in _setup.php now
$qual=$_SESSION['mediaDef']['galleries']['quality']; 
$pgDisp=$_SESSION['mediaDef']['galleries']['pgDisp'];
//thumbnails
$tMaxW=$_SESSION['mediaDef']['galleries']['tMaxW'];
$tMaxH=$_SESSION['mediaDef']['galleries']['tMaxH'];
#$tCrop=$_SESSION['mediaDef']['galleries']['tCrop'];
$tBorder=$_SESSION['mediaDef']['galleries']['tBorder']; 
$tBorderColor=$_SESSION['mediaDef']['galleries']['tBorderColor'];
//$tMargin=$_SESSION['mediaDef']['galleries']['tMargin'];  //set in CSS now
$tRowMax=$_SESSION['mediaDef']['galleries']['tRowMax'];
$tSelBorder=$_SESSION['mediaDef']['galleries']['tSelBorder'];
$tSelColor=$_SESSION['mediaDef']['galleries']['tSelColor'];
//slideshow
$fadeImgMaxW=$_SESSION['mediaDef']['galleries']['dMaxW']; 
$fadeImgMaxH=$_SESSION['mediaDef']['galleries']['dMaxH'];  
$dCropW=$_SESSION['mediaDef']['galleries']['dCrop']||$_SESSION['mediaDef']['galleries']['dCropW']?1:0;
$dCropH=$_SESSION['mediaDef']['galleries']['dCrop']||$_SESSION['mediaDef']['galleries']['dCropH']?1:0;
$dBorder=$_SESSION['mediaDef']['galleries']['dBorder'];
$dBorderColor=$_SESSION['mediaDef']['galleries']['dBorderColor']; 
$dBorderStatic=$_SESSION['mediaDef']['galleries']['dBorderStatic'];
$dPad=$_SESSION['mediaDef']['galleries']['dPad']; 
$imgBkgd=$_SESSION['mediaDef']['galleries']['imgBkgd']; 
$noDownload=$_SESSION['mediaDef']['galleries']['noDownload']; 
$noPinterest=$_SESSION['mediaDef']['galleries']['noPinterest']; 
$gDisplayRatio=$fadeImgMaxH/$fadeImgMaxW;

$gType=$_REQUEST['gtp']??'page';
$gAjax=$_REQUEST['ajx']??0;
$gOverlay=$_REQUEST['ol']??0;

$tSizeReduce=$_SESSION['mediaDef']['galleries']['tBorderExpand']?0:$tBorder*2; 
$dSizeReduce=$_SESSION['mediaDef']['galleries']['dBorderExpand']?0:($dBorder+$dPad)*2; 
$dSizeEnlarge=$_SESSION['mediaDef']['galleries']['dBorderExpand']?($dBorder+$dPad)*2:0;

$ordByTitle=intval($_REQUEST['ordByTitle']??0);

//if this page was called on its own, attempt to return requested gallery images
if(strpos($_SERVER['PHP_SELF'],'gallery.php')!==false || !empty($gInitID)){
	if(empty($tbl)){$tbl=$gTable??($_REQUEST['tbl']??'_gallery_uploads');}
	if(empty($id)){$id=$gInitID??alphaNumOnly($_REQUEST['id']);}
	if($id){ 
		if($gOverlay){ //return HTML for creating a dynamic overlay gallery
			$genImgs=intval($_REQUEST['genImgs']??0);
			$sglTitle=alphaNumOnly($_REQUEST['sglTitle']??'');
			print setupGalleries('HTML',$tbl,$id,$genImgs,$sglTitle,$ordByTitle); exit; #directAccessCk('galleryHTML',0);
		}else{
			//retrieve current gallery record and setup content
         $altDbOpen=accessData('altTableDbCheck','connect',$tbl);
			$tRow=processDB('queryAssoc',"SELECT * FROM `".escapeString($tbl)."` WHERE `id`='".intval($id)."' LIMIT 1");
         if($altDbOpen){connectDB();$altDbOpen=0;}
			$gallery=!empty($tRow["galleryData"])?unserialize($tRow["galleryData"],['allowed_classes'=>false]):array(); $tInc=0;

         //JSD MODS - if a video clip is avialable add it to the gallery items
			if(!empty($tRow['libfile_media_thumb']) && !empty($tRow['myimg_media_thumb_src'])){
				$vThumbSm=generateAssetImg($tRow['myimg_media_thumb_src'],"","/_images/site/thumb_play_sm.png",'media',$tMaxW,$tMaxH,1,0,0,0); //ON PAGE IMAGE SETUP IS HANDLED IN GALLERY.PHP SCRIPT FOR JSD
				$gallery[]=array('image'=>$tRow['myimg_media_thumb_src'],'thumb'=>$vThumbSm,'video'=>$tRow['libfile_media_thumb']);
				$tRow['whiteLabelSgl']=1; //DONT allow selection per thumbnail on whitelabel site if a video thumb is in use 
				$galleryHasVideo=1; //DONT allow the gallery to loop once it reaches the video thumbnail
			}
         if(accessData('estoreSelectOnly')){$noDownload=1;} //force no thumbnail download on whitelabel sites
			$wlAddByThumb=accessData('estoreSelectOnly')&&empty($tRow['whiteLabelSgl'])&&count($gallery)>1?1:0; #error_log('wlAddByThumb: '.$wlAddByThumb);
         //END JSD

         if($gType=='mason'){ $imgCt=0; $ret=""; //setup ajax mason gallery - BCO
            foreach($gallery as $item){$imgCt++;
               if($item['image']){
                  if($imgData=imageOutput(array('src'=>$item['image'],'output'=>'array','outputFolder'=>'grid','maxW'=>310,'maxH'=>1000,'format'=>'png','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>0))){
                     $overlayLink="javascript:top.lg('".$tRow['id']."','_gallery_uploads',".($imgCt-1).");";
                     $ret.='<div class="masonItem" onclick="'.$overlayLink.'"><div class="masonSizer" style="padding-top:'.intval(($imgData[2]/$imgData[1])*100).'%;"><img
                     class="masonImg lazy" src="/_images/shared/spacer.gif" data-src="'.$imgData[3].'" /><div 
                     class="masonHover"></div></div></div>';
                  }
               }
            }
            print '<div class="masonCols">'.$ret.'<div class="clear"></div></div>
            <script type="text/javascript">'.
            ($gAjax?'':'$(document).ready(function(){').'$(".masonCols").masonry({
            itemSelector: ".masonItem",
            transitionDuration:".2s"
            //columnWidth: ".masonColSizeItem"
            //isFitWidth: true
            //gutter: 5
            });
            lazyLoader(".masonCols","lazy",0,1);'.($gAjax?'':'});').'
            </script>'; 
            /* MASON CSS NOTES - 1-21-24 BCO - DONT use transition:all here - interferes with smooth fade in with lazy loading
            .masonCols .masonItem img{transition:transform .3s ease 0s,opacity .3s ease 0s;opacity:1;transform:scale(1.01);}
            .masonCols .masonItem:hover img{opacity:.7;transform:scale(1.04);}*/
            exit;
         }else{
            if($ordByTitle){$gallery=gallerySortByTitle($gallery);} //added 3-3-25 for NFI
            foreach($gallery as $item){
               if(@$item['image']){
                  $tInc++; 	
                  $altTag=$item['alt']?str_replace('"','',$item['alt']):($item['title']?str_replace('"','',$item['title']):'gallery image '.$tInc);
                  $tSrc=imageOutput(array('src'=>($item['thumb']?$item['thumb']:$item['image']),'output'=>'returnRelURL','outputFolder'=>'galPgThumb','maxW'=>$tMaxW-$tSizeReduce,'maxH'=>$tMaxH-$tSizeReduce,'cropToW'=>1,'cropToH'=>1,'quality'=>$qual));
                  $gHTML.='
                  <div id="thumbDiv'.$tInc.'" class="galleryThumb'.($tInc%$tRowMax==0?'End':'').'" style="width:'.$tMaxW.'px;height:'.$tMaxH.'px;">
                     <div style="position:relative;" class="handCursor" onclick="'.($pgDisp=='onpage'?'updateGalleryDisp(1,'.$tInc.',1,1);':'top.lg('.$tRow['id'].',\'_gallery_uploads\','.($tInc-1).');').'">
                        <img src="" id="thumbImg'.$tInc.'" width="'.($tMaxW-$tSizeReduce).'" height="'.($tMaxH-$tSizeReduce).'" border="0" alt="'.$altTag.'" style="display:none;'.($tBorder?'border:'.$tBorder.'px solid #'.$tBorderColor.';':'').'" />'.
                        ($pgDisp=='onpage'?'<div id="thumbBorder'.$tInc.'" 
                        style="position:absolute;top:0px;left:0px;width:'.($tMaxW-($tSelBorder*2)).'px;height:'.($tMaxH-($tSelBorder*2)).'px;border:'.$tSelBorder.'px solid #'.$tSelColor.';display:none;"></div>':'').'
                     </div>'.($noDownload?'':'
                     <div id="gOpts'.$tInc.'" class="galleryImageOpts" style="bottom:'.$tSelBorder.'px;left:'.$tSelBorder.'px;width:'.($tMaxW-($tSelBorder*2)).'px;">
                        <a href="/_libs/file_download.php?fcdwn=1&src='.$item['image'].'"><img src="/_images/shared/btnDownloadSM_norm.png" align="absmiddle" /><span>Download</span></a>
                     </div>').
                     //JSD - white label add-to-cart per thumbnail
                     (!$wlAddByThumb?'':'
                     <div id="gOpts'.$tInc.'" class="galleryImageOpts" style="bottom:'.$tSelBorder.'px;left:'.$tSelBorder.'px;width:'.($tMaxW-($tSelBorder*2)).'px;">
                        <a href="javascript:addToCart('.$tRow['id'].',\''.$tInc.'\',0,0,1);"><img src="/_images/shared/btnOpenSM_norm.png" align="absmiddle" /><span>Add Selection</span></a>
                     </div>').'
                  </div>';
                  $gHTML.='
                  <script type="text/javascript">
                     $("#thumbDiv'.$tInc.'").on("mouseenter",function(){'.($noDownload&&!$wlAddByThumb?'':'$("#gOpts'.$tInc.'").stop().css({"display":"block"}).fadeTo(250,1);').($pgDisp=='onpage'?'galleryPaused=1;if(galleryImgLive!='.$tInc.'){$("#thumbBorder'.$tInc.'").stop().fadeTo(250,1);':'').'$("#thumbImg'.$tInc.'").stop().fadeTo(250,.75);'.($pgDisp=='onpage'?'}':'').'});
                     $("#thumbDiv'.$tInc.'").on("mouseleave",function(){'.($noDownload&&!$wlAddByThumb?'':'$("#gOpts'.$tInc.'").stop().fadeTo(250,0);').($pgDisp=='onpage'?'galleryPaused=0;if(galleryImgLive!='.$tInc.'){$("#thumbBorder'.$tInc.'").stop().fadeTo(250,0);':'').'$("#thumbImg'.$tInc.'").stop().fadeTo(250,1);'.($pgDisp=='onpage'?'}':'').'});
                     '.($noDownload?'':'$("#gOpts'.$tInc.'").click(function(event){event.stopPropagation();});').'
                     $("#thumbBorder'.$tInc.'").css({\'display\':\'block\',\'opacity\':0});
                     $("#thumbImg'.$tInc.'").one("load",function(){$(this).fadeIn(250);}) //Set something to run when it finishes loading - using .one() ensures the load event will only be triggered ONCE
                     .attr("src","'.$tSrc.'") //Set the source so it begins fetching
                     .each(function(){if(this.complete){$(this).triggerHandler("load");}}); //Cache fix for browsers that dont trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
                  </script>';
                  #setup hidden inputs with image display info - this allows images of different sizes to be used
                  if($_SESSION['masterPrefs']['galleryOrig']=='yes'){
                     $imgData=getimagesize($_SERVER['DOCUMENT_ROOT'].$item['image']);
                     $imgData=array($item['image'],$imgData[0],$imgData[1],$item['image']);
                  }else{
                     $imgData=imageOutput(array('src'=>$item['image'],'output'=>'array','outputFolder'=>'monitor','maxW'=>$fadeImgMaxW-$dSizeReduce,'maxH'=>$fadeImgMaxH-$dSizeReduce,'noEnlarge'=>0,'cropToW'=>$dCropW,'cropToH'=>$dCropH,'quality'=>$qual));
                  }
                  #$imgData[4]=floor(($fadeImgMaxW-$dSizeReduce-$imgData[1])/2);
                  #$imgData[5]=floor(($fadeImgMaxH-$dSizeReduce-$imgData[2])/2);
                  $imgData[4]=floor(($fadeImgMaxW-$dSizeReduce-$imgData[1])/2);
                  $imgData[5]=floor(($fadeImgMaxH-$dSizeReduce-$imgData[2])/2);
                  $imgData[6]=ceil(($fadeImgMaxW-$dSizeReduce-$imgData[1])/2);
                  $imgData[7]=ceil(($fadeImgMaxH-$dSizeReduce-$imgData[2])/2); 
                  $imgData[8]=$item['video']; //JSD add video path for the current item if it exists
                  $gHTML.='<input type="hidden" name="imgData'.$tInc.'" id="imgData'.$tInc.'" 
                  value="'.$imgData[3].'|'.$imgData[1].'|'.$imgData[2].'|'.str_replace('"','&quot;',$item['title']).'|'.$imgData[4].'|'.$imgData[5].'|'.$imgData[6].'|'.$imgData[7].'|'.$imgData[8].'" />'."\n";
                  #if($tInc%$tRowMax==0){$gHTML.='<div style="clear:both;"></div>';}
               }
            }
            $gHTML.='<div style="clear:both;"></div><script type="text/javascript">var galleryImgCt='.$tInc.'; //total available images for the current gallery</script>';
         }
		}
	}
	//create a page structure if this is called as a standalone page - used primarily for making images accessible for SEO via sitemap.xml links
	if(strip_tags($_REQUEST['pg'])==1){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/header.php");}
	print $gHTML;
	if(strip_tags($_REQUEST['pg'])==1){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/footer.php");}
}else{ //IF NOT CALLED STAND-ALONE, setup gallery page here
	//add preload images
	$preloadItems=array();
	ob_start(); ?>
   <div id="galleryPageDiv">
		<?php 
      if(!$gRes&&!$gRow){ //if a gRow is not already provided, search gallery table
         $galAltDbOpen=accessData('altTableDbCheck','connect','_gallery_uploads');
         $gRes=processDB('query',"SELECT * FROM `_gallery_uploads` WHERE `approved`='1' AND `title`!='' AND `galleryData`!='' ORDER BY `dispOrder`+0 ASC");
      }
		if(!$gRow && processDB('rowCt',$gRes)<=0){ ?><h3>No image galleries are currently available</h3><?php }
		else{ ?>
			<div style="position:relative;">
				<?php
            $gNav=''; $id=0; $galIDs=""; $gInc=0;
            if($gRow){$gInc=1; $id=$galIDs=$gRow['id'];}
            else{
                #$gOpenIndex=0; $defDesc="";
               while($gRow=processDB('assoc',$gRes)){
                  if(!$id){$id=$gRow['id'];} #if($id==$gRow['id']){$gOpenIndex=$gInc;$defDesc=$gRow['description'];} 
                  $galIDs.=($galIDs?",":"").$gRow['id'];
                  $gNav.='<option id="'.$gRow['id'].'" value="'.$gRow['id'].'"'.($id==$gRow['id']?' selected':'').'>'.$gRow['title'].'</option>';
                  print '<textarea style="display:none;" id="galDesc'.$gRow['id'].'">'.(!$gSkipDesc?$gRow['description']:'').'</textarea>';
                  $gInc++;
               }
            }
				if($gInc>0){
               //if($pgDisp=='onpage'){
                  //START UP FADING IMAGES
                  //$('#gal_img1').load(function(){if($(this).attr('src')!='/_images/shared/spacer.gif'){updateGalleryDisp(2);}});//$('#gal_content1').fadeOut(1);
                  //$('#gal_img2').load(function(){if($(this).attr('src')!='/_images/shared/spacer.gif'){updateGalleryDisp(2);}});$('#gal_content2').fadeOut(1);
                  //$onLoadJS.="\n
                  //$('#gal_img1').load(function(){updateGalleryDisp(2);});//$('#gal_content1').fadeOut(1);
                  //$('#gal_img2').load(function(){updateGalleryDisp(2);});//$('#gal_content2').fadeOut(1);";
               //}
               //if initLoad was NOT provided, load the initial gallery via javascript once the gallery page has loaded
               //only load the default gallery if no other gallery is currently being requested
               $onLoadJS.="\n".($gInitLoad?"loadNewGallery(3,".$id.");":'if(window.location.hash==""){loadNewGallery(1,'.$id.');}'); 
            }
            if($gInc>1 && $gNav){ ?>
               <div id="galleryNav">
                  <div id="gallerySelectTitle"><!--Select A -->Gallery:</div><select name="gallerySelect" id="gallerySelect" onchange="loadNewGallery(1,$(this).val());" /><?php print $gNav; ?></select>
                  <div id="galleryPrevNext"><a id="galleryPrev" href="javascript:loadNewGallery('prev');">&#x00ab;&nbsp;<span>Previous</span></a><a id="galleryNext" href="javascript:loadNewGallery('next');"><span>Next</span>&nbsp;&#x00bb;</a></div>
                  <!--<textarea style="width:200px;" rows="10" id="statusmsg"></textarea>-->
                  <div style="clear:both;"></div>
               </div>
				<?php } if($pgDisp=='onpage'){ #if the current site is showing galleries on page instead of overlay, setup for on-page display ?>
                
               <div id="galleryDescriptionContainer"><?php #print $defDesc; ?></div>
               
               <div id="gallerySlideshow" style="width:<?php print $fadeImgMaxW+$dSizeEnlarge; ?>px;height:<?php print $fadeImgMaxH+$dSizeEnlarge; ?>px;<?php if($imgBkgd){print 'background:url('.$imgBkgd.') no-repeat;';} ?>">
                    
                  <?php for($i=1;$i<=2;$i++){ #setup both fading content divs ?>
                  <!--<div id="gal_content<?php print $i; ?>" class="galleryImgContainer" style="position:absolute;display:none;top:0px;left:0px;width:<?php #print $fadeImgMaxW+$dSizeEnlarge-($dBorderStatic?$dSizeReduce:0); ?>px;height:<?php 
                  #print $fadeImgMaxH+$dSizeEnlarge-($dBorderStatic?$dSizeReduce:0); ?>px;<?php #if($dBorderStatic){print 'border:'.$dBorder.'px solid #'.$dBorderColor.';padding:'.$dPad.'px;';} ?>">-->
                  <div id="gal_content<?php print $i; ?>" class="galleryImgContainer">
                     <div id="gal_imgBkgd<?php print $i; ?>" class="galleryImgBkgd" style="border:<?php print $dBorderStatic?0:$dBorder; ?>px solid #<?php print $dBorderColor; ?>;padding:<?php print $dBorderStatic?0:$dPad; ?>px;">
                           <img id="gal_img<?php print $i; ?>" class="galleryImgTag" src="/_images/shared/spacer.gif" alt="Gallery Image <?php print $i; ?>" />
                           <div id="gal_overlay<?php print $i; ?>" class="galleryOverlay">
                              <div id="gal_txt<?php print $i; ?>" class="galleryOverlayText"></div>
                           </div>
                     </div>
                  </div>
                  <?php } ?>

                  <!--JSD-->
                  <div id="galleryImgVideoDiv" class="galleryImgContainer" style="display:none;">
                    	<video id="galleryImgVideoDiv_video" style="width:100%;height:auto;position:relative;" controls loop><!--autoplay-->
                        <source id="galleryImgVideoDiv_source" src="" type="video/mp4">
                     </video>
                  </div>
                    
                  <div id="gal_controls" class="galleryControls">
                     <img id="gal_prev" src="/_images/shared/_playback/rewind.<?php print accessData('isIE<9')?'gif':'png'; ?>" style="display:inline;" onclick="updateGalleryDisp(1,'back',1);" 
                     onmouseover="galleryPaused=1;$(this).stop().animate({opacity:.7},300,'easeOutQuad');" onmouseout="galleryPaused=0;$(this).stop().animate({opacity:1},300,'easeOutQuad');" class="handCursor" />&nbsp;&nbsp;<img 
                     id="gal_pp" src="/_images/shared/_playback/<?php print $_SESSION['masterPrefs']['galleryAutoplay']=='yes'?'pause':'play'; ?>.<?php 
                     print accessData('isIE<9')?'gif':'png'; ?>" style="display:inline;" onclick="toggleAutoplay();" 
                     onmouseover="galleryPaused=1;$(this).stop().animate({opacity:.7},300,'easeOutQuad');" onmouseout="galleryPaused=0;$(this).stop().animate({opacity:1},300,'easeOutQuad');" class="handCursor" />&nbsp;&nbsp;<img 
                     id="gal_next" src="/_images/shared/_playback/ff.<?php print accessData('isIE<9')?'gif':'png'; ?>" style="display:inline;" onclick="updateGalleryDisp(1,'next',1);" 
                     onmouseover="galleryPaused=1;$(this).stop().animate({opacity:.7},300,'easeOutQuad');" onmouseout="galleryPaused=0;$(this).stop().animate({opacity:1},300,'easeOutQuad');" class="handCursor" />
                     <div style="text-align:center;"><a href="#" id="galleryShowAsOverlay" class="borderRound">Show as Overlay</a></div>
                     <?php if(!$noPinterest){ ?><div class="galleryControlsPinterest"><a href="#" onclick="" id="galleryPinBtn" target="_blank"><img src="/_images/shared/_socialNetwork/pin_btn_trans.png" class="mouseTogOpacity" /></a></div><?php } ?>
                  </div>
                    
                  <div id="slideLoadingDiv">
                     <div><img src="/_images/shared/_loading/circle-arrows.gif" /></div>
                  </div>
                    
               </div><!--/gallerySlideshow-->
				
				<?php } #end on-page galleries setup ?>
                
            <div id="galleryThumbsDiv">
					<?php if($gInitLoad && $id){$gInitID=$id; require($_SERVER['DOCUMENT_ROOT'].'/content/pages/gallery.php');} //load the gallery content BEFORE page load if requested (instead of via javascript AFTER page load) ?>
				</div>
                
            <div id="galUpdatingDiv" class="updatingOverlay">
               <img src="/_images/shared/_loading/circle-arrows.gif" border="0" /><h3>Loading Collection</h3>
            </div> 
                
			</div>
			
			<script language="JavaScript" type="text/javascript">
			
			var galDisplayRatio=<?php print $gDisplayRatio; ?>;
			var galTable='<?php print $gTable?$gTable:'_gallery_uploads'; ?>';
			var galDispType='<?php print $pgDisp; ?>';
			var galCollections=[<?php print $galIDs; ?>];
			var galOpenIndex=0<?php #print $gOpenIndex; ?>;
			var galMaxIndex=<?php print $gInc-1; ?>;
			//var galleryImgCt=0; //total available images for the gallery - will be set when a new gallery is loaded
			var galleryInit=0; //variable indicating that the first initializing runthrough has been done
			var galleryInt=0; //display interval for project image display
			var slideLoadCkInt=0; //timeout variable for slide loading timing check
			var galleryImgLive=0; //currently visible image 
			var galleryPaused=0; //toggle whether or not the auto play is paused or playing
			var galleryImgTog=0; //current display image div - 1 or 2
			var galleryWait=<?php print !empty($_SESSION['masterPrefs']['galleryWait'])?$_SESSION['masterPrefs']['galleryWait']*500:$_SESSION['masterPrefs']['galleryPause']*1000; ?>; //time to linger on a project image
			var galleryDissolve=<?php print $_SESSION['masterPrefs']['galleryDissolve']*100; ?>;//length of image dissolve
			var galleryNoLoop=<?php print !empty($_SESSION['masterPrefs']['galleryNoLoop'])||!empty($galleryHasVideo)?1:0; ?>;//whether or not to stop the gallery auto play from looping once reaching the end of the thumbnails
        
			function loadNewGallery(step,id,data){ //alert('loadNewGallery='+step+','+id);
				if(galDispType=='onpage'){clearInterval(galleryInt);}
				//$("#statusmsg").val("loadNewGallery: "+step+','+id+','+data+"\n"+$("#statusmsg").val());
				//javascript:top.lg(1,'_gallery_uploads');
				switch(step){
					case 'next':
						newIndex=galOpenIndex+1>galMaxIndex?0:galOpenIndex+1;
						loadNewGallery(1,galCollections[newIndex]);
					break;
					case 'prev':
						newIndex=galOpenIndex-1<0?galMaxIndex:galOpenIndex-1;
						loadNewGallery(1,galCollections[newIndex]);
					break;
					case 1:
                  $("#galUpdatingDiv").stop().css({'display':'block','opacity':0}).fadeTo(250,.90,function(){});
						//set the open index
						for(i=0;i<galCollections.length;i++){
							if(galCollections[i]==id){galOpenIndex=i;break;}
						}
						//DONT update the URL on the first time through - this causes a double load since the onload hash eval will attempt to reload the gallery indicated in the URL
						if(galleryInit!=0){goPage(curURL+'#gl.'+galCollections[galOpenIndex]);} 
						//$("#galUpdatingDiv").fadeIn(250,function(){ //MUST USE THIS (OR WRITE NEW CODE) IF USING AN OVERLAY STYLE DEFAULT GALLERY SETUP
						$("#gallerySlideshow").fadeOut(200,function(){ //THIS WONT WORK IF WE HAVE AN OVERLAY STYLE DEFAULT GALLERY SETUP!
							toggleSlideLoadAlert('loading'); //update the gallery loading anim timeout
						    //additional setup for onpage display
							if(galDispType=='onpage'){
								galleryImgLive=0;
								galleryImgTog=0
								$("#gal_content1").css({display:'none'});
								$("#gal_content2").css({display:'none'});
								$("#gallerySlideshow").css({display:'block',opacity:1}); //now that gal_content divs are all invisible, make the slideshow container div visible again
								//update the description for the loading gallery
								$("#galleryDescriptionContainer").html('');
								if($("#galDesc"+id).length>0 && $("#galDesc"+id).val()!=""){$("#galleryDescriptionContainer").html('<div id="galleryDescription">'+$("#galDesc"+id).val()+'</div>');}
							}
							//setup new gallery content
							$.get("/content/pages/gallery.php?id="+id+"&tbl="+galTable,{},function(html){loadNewGallery(2,id,html);});
						});
					break;
					case 2:
						$("#galleryThumbsDiv").html(data);
						$("#galUpdatingDiv").fadeOut(250,0);//use fadeOut here so the updatingDiv layer is not left invisibly blocking cursor access to the images behind it
						toggleSlideLoadAlert('remove'); //take down loading anim if needed
						loadNewGallery(3,id);
					break;
					case 3:
						if($("#gallerySelect").length>0){$("#gallerySelect").val(galCollections[galOpenIndex]);}
						//additional setup for onpage display
						if(galDispType=='onpage'){
							$("#galleryShowAsOverlay").attr('href',"javascript:top.lg("+id+",'"+galTable+"');");
							toggleSlideLoadAlert('loading');
							galleryInit=0;//reset gallery init so controls will show again over newly loaded gallery images
							updateGalleryDisp(1,1,1); //force new gallery to load, even if gallery play is paused
						}
					break;
				}
			}
			
			function toggleSlideLoadAlert(act){//alert('remove loading act='+act); //$("#statusmsg").val('loadNewGallery: '+step+','+id+','+data);//alert('toggleSlideLoadAlert, galleryImgLoading='+galleryImgLoading+',galleryImgLive='+galleryImgLive);
				clearTimeout(slideLoadCkInt);
				if(act=='loading'){
					slideLoadCkInt=setTimeout(toggleSlideLoadAlert,300);
				}else if(act=='remove'){
					$("#slideLoadingDiv").stop().fadeTo(150,0);
				}else{
					//$("#slideLoadingDiv").stop().css({display:'block',opacity:0}).fadeTo(300,.80,function(){});
					$("#slideLoadingDiv").stop().css({'display':'block'}).fadeTo(300,.8);
				}
			}
			
			function updateGalleryDisp(step,newDisp,force,scrollToTop){ //alert('updateGalleryDisp, step='+step+',newDisp='+newDisp+',force='+force+', scrollToTop='+scrollToTop);
				if(typeof step=='undefined' || step==0){step=1;} //for some reason, step==0 even when no parameters are passed
				if(typeof newDisp=='undefined'){newDisp='next';}
				if(scrollToTop==1){ //alert($('body').scrollTop()+','+$('#galleryPageDiv').offset().top)
					//### NOTE! ### - this $.scrollTo call REQUIRES /_js/jquery/jquery.scrollTo-1.4.2-min.js TO BE INCLUDED IN THE HEADER! ###
					if($('body').scrollTop()>$('#galleryPageDiv').offset().top){$.scrollTo($('#galleryPageDiv'),400,{easing:'easeInOutQuad'});} 
				}
				//$("#statusmsg").val("updateGalleryDisp: "+step+','+newDisp+','+force+"\n"+$("#statusmsg").val());
				switch(step){
					case 1:
						//dont continue if this image is already showing
						if((/*galleryImgLive==newDisp || */galleryPaused==1 || pauseAnims==1) && force!=1){return;}
                  //JSD MOD to stop looping 
						if(newDisp=='next' && force!=1 && galleryImgLive>=galleryImgCt && galleryNoLoop==1){
							clearInterval(galleryInt);
							$("#gal_pp").attr('src','/_images/shared/_playback/play.'+(isltIE9?'gif':'png'));
							return;
						}
						//first save the galleryImgLive value for fade down (if it has value yet)
						oldDisp=galleryImgLive;
						//set the galleryImgLive image according to provided newDisp value - update the galleryImgLive if needed to accomodate looping
						switch(newDisp){
							case 'back': if(galleryImgLive<=1){galleryImgLive=galleryImgCt;}else{galleryImgLive--;} break;
							case 'next': if(galleryImgLive>=galleryImgCt){galleryImgLive=1;}else{galleryImgLive++;} break;
							default: galleryImgLive=newDisp; break;
						}
						//exit if the image we've landed on is already displaying
						if(galleryImgLive==oldDisp){return;}
						//no more returns, so safe to kill the interval now
						clearInterval(galleryInt);
						//update the slide loading anim timeout
						toggleSlideLoadAlert('loading');
						//update the thumbnails
						if(oldDisp!=0){$("#thumbBorder"+oldDisp).stop().fadeTo(250,0);$("#thumbImg"+oldDisp).stop().css({'display':'block'}).fadeTo(250,1);}
						//determine if we're working on first or second fade div
						galleryImgTog=(galleryImgTog==1?2:1);
						//load the new image into either the first or second disp image - once loaded, the image will call the next step here 
						galleryImgSrc=$("#imgData"+galleryImgLive).val().split('|')[0];
						//if the newImg is already loaded into the disp image, skip to step 2 (if the image is already loaded, then it wont automatically trigger the image onLoad function, hense the manual advance here)
						if($("#gal_img"+galleryImgTog).attr('src')==galleryImgSrc){updateGalleryDisp(2);return;}
						//otherwise begin the image load
						//$("#gal_img"+galleryImgTog).attr('src',galleryImgSrc);
						//load the new image - once it is loaded, the onload will be triggered and move to the next step
						$("#gal_imgBkgd"+galleryImgTog).css({margin:0});
						$("#gal_img"+galleryImgTog).one('load',function(){updateGalleryDisp(2);}) //Set something to run when it finishes loading - using .one() ensures the load event will only be triggered ONCE
						.attr('src',galleryImgSrc) //Set the source so it begins fetching
						.each(function(){if(this.complete){$(this).triggerHandler('load');}}); //Cache fix for browsers that don't trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
					break;
					case 2: //alert('step2');
						//take down loading anim if needed
						toggleSlideLoadAlert('remove'); //take down loading anim if needed
						//update the thumbnails
						//if(oldDisp!=0){$("#thumbBorder"+oldDisp).fadeOut(250);$("#thumbImg"+oldDisp).stop().animate({opacity:1},250);}
						//$("#thumbBorder"+galleryImgLive).stop().css({display:'block',opacity:0}).fadeTo(250,1); $("#thumbImg"+galleryImgLive).stop().fadeTo(250,.8);
						$("#thumbBorder"+galleryImgLive).stop().css({'display':'block'}).fadeTo(250,1); $("#thumbImg"+galleryImgLive).stop().css({'display':'block'}).fadeTo(250,.75);
						//new image should be loaded, so fade it up, and fade the old image down - but first setup text content in the fadeup content
						imgData=$("#imgData"+galleryImgLive).val().split('|');
						galleryImgVideo=imgData[8]; //console.log('galleryImgVideo: '+galleryImgVideo);
						//alert('left:'+parseInt(imgData[1])+',bottom:'+parseInt(imgData[2]));
						//$("#gal_img"+galleryImgTog).css({bottom:parseInt(imgData[2]),left:parseInt(imgData[1])});
						//$("#gal_img"+galleryImgTog).css({marginTop:parseInt(imgData[2]),marginLeft:parseInt(imgData[1])});
						//$("#gal_content"+galleryImgTog).css({'left':parseInt(imgData[1]),'height':parseInt(imgData[5]),'top':parseInt(imgData[2])}).fadeIn(galleryDissolve);
						//$("#statusmsg").val("#gal_content"+galleryImgTog+" fade up for "+galleryDissolve+"\n"+$("#statusmsg").val());
						//$("#statusmsg").val("#gal_img"+galleryImgTog+" src="+$("#gal_img"+galleryImgTog).attr('src')+"\n"+$("#statusmsg").val());
						
						$("#gal_content"+galleryImgTog).stop().css({/*'height':parseInt(imgData[5]),*/'display':'block'}); //set display to block here so we can get element size
						
						//alert($("#gallerySlideshow").width()+','+$("#gal_img"+galleryImgTog).width()+' - '+$("#gallerySlideshow").height()+','+$("#gal_img"+galleryImgTog).height());
						marginW=Math.floor(($("#gallerySlideshow").width()-$("#gal_img"+galleryImgTog).width())/2);
						marginH=Math.floor(($("#gallerySlideshow").height()-$("#gal_img"+galleryImgTog).height())/2);
						
						//$("#gal_imgBkgd"+galleryImgTog).css({marginLeft:parseInt(imgData[4]),marginTop:parseInt(imgData[5]),marginRight:parseInt(imgData[6]),marginBottom:parseInt(imgData[7])/*,height:parseInt(imgData[5])*/});
						$("#gal_imgBkgd"+galleryImgTog).css({marginLeft:marginW,marginTop:marginH/*,marginRight:marginW,marginBottom:marginH,height:parseInt(imgData[5])*/});
						$("#gal_txt"+galleryImgTog).html(imgData[3]);
						$("#gal_overlay"+galleryImgTog).css({width:$("#gal_img"+galleryImgTog).width(),display:(imgData[3]?'block':'none')});
						
						$("#gal_content"+galleryImgTog).fadeTo(galleryDissolve,1);
						$("#gal_content"+(galleryImgTog==1?2:1)).stop().fadeTo(galleryDissolve,0);
                  //JSD - if the current gallery image is a video poster frame, make sure the gallery overlay controls are hidden
						if(galleryImgVideo){//console.log('galleryImgVideo: '+galleryImgVideo);
							$("#gal_controls").stop().css({'display':'none'});
                     $("#galleryImgVideoDiv_video")[0].oncanplaythrough = function(){$("#galleryImgVideoDiv_video")[0].play();}
							$("#galleryImgVideoDiv_source").attr('src',galleryImgVideo);
							$("#galleryImgVideoDiv_video").attr('poster',$("#gal_img"+galleryImgTog).attr('src'));
							$("#galleryImgVideoDiv_video")[0].load();
							hdMargin=($("#galleryImgVideoDiv").height()-($("#galleryImgVideoDiv").width()/16)*9)/2;
							$("#galleryImgVideoDiv_video").css('top',hdMargin);
							//$("#galleryImgVideoDiv").css('display','block');
							$("#galleryImgVideoDiv").stop().css({'opacity':1}).fadeIn(galleryDissolve);
						}else if($("#galleryImgVideoDiv").css('display')!='none'){
							$("#galleryImgVideoDiv").stop().fadeOut(galleryDissolve,function(){
								$("#galleryImgVideoDiv").css('display','none');
								$("#galleryImgVideoDiv_source").attr('src','');
							});
						}
						if(galleryInit==0){ galleryInit=1; //do any initialize step setup
							<?php if($_SESSION['masterPrefs']['galleryControls']=='yes'){ #DO THIS BEFORE the setInterval call below - having it after setInterval messes with the autoplay ?>
							$("#gal_controls").stop().css({'display':'block'}).fadeTo(300,1,function(){$("#gal_controls").fadeTo(1600,0,'easeInQuad');}); //on init, fadeout the controls after showing them briefly with the first image fadeup
							<?php } ?>
						}
						//add pinterest button image link
						pinPage=location.protocol+'//'+location.host+location.pathname;
						pinImgURL=imgData[0].indexOf('http')==-1?location.protocol+'//'+location.host+imgData[0]:imgData[0];
						pinURL="http://pinterest.com/pin/create/button/?url="+encodeURIComponent(pinPage)+"&media="+encodeURIComponent(pinImgURL)+"&description="+encodeURIComponent(imgData[3]);
						pinTrack="<?php if(accessData("liveSite") && $_SESSION['masterPrefs']['gaCode']){ ?>_gaq.push(['_trackEvent','outbound-article','http://pinterest.com']);<?php } ?>";
						//alert('galleryPinBtn='+$("#galleryPinBtn"));//.attr('href'));
						$("#galleryPinBtn").attr({'href':pinURL,'onclick':pinTrack});
						//only startup the interval if the play button is visible and we're in the project overlay
						if($("#gal_pp").attr('src').indexOf('pause')!=-1){
							clearInterval(galleryInt);//this should already be cleared, just doing it again here to be safe
							galleryInt=setInterval(updateGalleryDisp,(galleryWait+galleryDissolve));
						}
					break;
				}
				return;
			}
			
			function toggleAutoplay(){
				//alert('toggle autoplay');	
				ppImg=$("#gal_pp").attr('src').split('/');
				ppImg=ppImg[ppImg.length-1];
				switch(ppImg){
					case 'pause.png':
					case 'pause.gif':
						clearInterval(galleryInt);
						$("#gal_pp").attr('src','/_images/shared/_playback/play.'+(isltIE9?'gif':'png'));
					break;
					case 'play.png':
					case 'play.gif':
						updateGalleryDisp(1,'next',1);
						$("#gal_pp").attr('src','/_images/shared/_playback/pause.'+(isltIE9?'gif':'png'));
					break;
				}
			}
			
			function adjustGalDispArea(){
				//alert($("#gallerySlideshow").width());
				//galDisplayRatio
				galHeight=parseInt($("#gallerySlideshow").width()*galDisplayRatio);
				//alert(galHeight);
				$("#gallerySlideshow").css('height',galHeight);
				$(".galleryImgContainer").css('max-height',galHeight);
				$(".galleryImgTag").css('max-height',galHeight);
			}
			adjustGalDispArea();
			if(mobileOrTabletDevice!=1){
				$(window).on("resize",function(){adjustGalDispArea();});
			}
			
			$(document).ready(function(){
			   <?php if($pgDisp=='onpage'){ ?>
				$("#gal_content1").css({'display':'block','opacity':0});
				$("#gal_content2").css({'display':'block','opacity':0});
				<?php if($_SESSION['masterPrefs']['galleryControls']=='yes'){ ?>
					$("#gal_controls").css({'display':'block','opacity':0});
					$("#gallerySlideshow").on("mouseenter",function(){galleryPaused=1;$("#gal_controls").stop().css({'display':'block'}).fadeTo(250,1);});
					$("#gallerySlideshow").on("mouseleave",function(){galleryPaused=0;$("#gal_controls").stop().fadeTo(250,0);});
				<?php } 
			   } ?>
			});
			
			</script>
		   <?php
	   } ?>
		</div> <!--/ galleryPageDiv -->
   <?php
	$pHTML=ob_get_clean(); 
   if($galAltDbOpen){connectDB();$galAltDbOpen=0;} //possibly set above
	if($gInclude){ //if this gallery is being included on another page or in another script, output here, otherwise process as a stand-alone page
		print $pHTML;
	}else{
		$pData['actionContent'].=$pHTML;
		require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
	}
}
?>