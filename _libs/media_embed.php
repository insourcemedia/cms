<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); 

//unpack any provided request variables
if(strpos($_SERVER['PHP_SELF'],'media_embed.php')){//error_log('unpack');
   $ckVars=array('tp','src','autostart','S3','html5player','wt','ht','ret','ttl','pop','enc','dp');
   foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key) && $val){
      $$key=checkSlashes($val,0,0,0,0,1,1); //error_log($key.'='.$$key);
      //checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
   }}
}

function resetOpenStream($src="",$S3=0){//error_log('resetOpenStream, src: '.$src.', S3: '.$S3);
   $_SESSION['openVideoStream']=$src; 
   $_SESSION['S3VideoURL']=$S3?processS3FileAction('retURL',$src,array('mins'=>1440)):""; //1 day access URL
	$dpSrc=urlencode(base64_encode('enc|'.encryptData(accessData('encstr'),time().'|'.$src.($S3?'|S3':''))));
   return $dpSrc;
}
#error_log('media_embed loaded'); errorLogArray($_REQUEST);
//if called to specifically clear the openVideoStream session value, process here and exit - should be called via ajax in hidePopDiv() function
if($_GET['vsclose']||$vsclose){unset($_SESSION['openVideoStream']); /*error_log('unset openVideoStream');*/}
else{
	//setup variables
	$html=""; $mRow=array(); $qData=array(); #mediaDefSetup(); - done in _setup.php now
	//provide html5 playback if requested
	if($html5player){ #error_log('html5player requested');
		//if a portion of the media is decimial encoded, unencode it here
		if(strpos($src,';')!==false){
			$src2=explode('&',$src);
			$srcStart=array_shift($src2);
			$src2='&'.implode('&',$src2);
			$src2=stringFromDecimals($src2);
			$src=$srcStart.$src2;
		}
		//decrypt the media path if needed
		if(strpos($src,'enc|')===0){$src=decryptData(accessData('encstr'),str_replace('enc|','',$src));}
		#error_log('media_embed, src: '.$src.', tp: '.$tp);

		//add the media path prefix if needed
		#if(strpos($src,'/')!==0 && strpos($src,'http')!==0){$src='/_uploads/_media_uploads/'.$src;}
		//force the source to not be relative
		#if(strpos($src,'/')===0){$src=siteHostURL().$src;}
		$wt=intval($wt);
		$ht=intval($ht);
		$isHD=($wt/$ht)>1.6?1:0;
		$isPortrait=$wt<$ht?1:0;
		$htRatio=$isPortrait?1.77:($isHD?.5625:.75);
		$animDur=450;
		$pop=!empty($pop)?$pop:'fl';
		if($ret=='doc'){print '<!DOCTYPE HTML><html lang="en"><head></head><body><table border="0" cellpadding="0" cellspacing="0" width="100%"'.($tp=='audio'&&$ht?' height="'.$ht.'"':'').'><tr><td align="center" valign="middle">';}
		if($ret=='overlay'){print '<a class="'.$pop.'PopClose mediaPopClose" href="javascript:void(0);" style="opacity:0;" onclick="hidePopDiv(\''.$pop.'\');"><span></span><span></span></a>';}
      //ret==pg setup option added for SMEI 2-15-24
      if($ret=='pg'){$mediaEmbedPg=1; require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/".(strval(accessData('mediaPlaybackAsPage'))=='embed'?'':'ol_')."header.php");}
		if($ttl && ($ret=='overlay'||$ret=='pg')){
         print ($ret=='pg'?'<div class="flex-container mediaPageTitle" onclick="top.location.href=\'/\';"><div><div class="flex-container flex-vert">':'').'<div'.($ret=='overlay'?' class="mediaOverlayTitle" style="opacity:0;"':'').'>'.$ttl.'</div>'.($ret=='pg'?'</div></div><div>'./*logo css controlled (SMEI)*/'</div></div>':'');
      }
		if($tp=='audio'){print '<audio controls controlsList="nodownload"'.($apl?' autoplay="autoplay"':'').' style="width:100%;"><source src="'.$src.'" type="audio/mpeg">Sorry, your browser does not support the audio element.</audio>';}
		if($tp=='video'){ #error_log('return video src: '.$src);
			//attempt to lookup poster frame if this is a library video - check _media_uploads table for a filename match
			$poster="";
			if(table_exists('_media_uploads')){
				$altDbOpen=accessData('altTableDbCheck','connect','_media_uploads');
				$ckRes=processDB('query',"SELECT * FROM `_media_uploads` WHERE `libfile_1` LIKE '%".escapeString($src)."%' LIMIT 1");
				if(processDB('rowCt',$ckRes)){
					$ckRow=processDB('assoc',$ckRes);
					if($ckRow['myimg_src']){
						$poster=generateAssetImg($ckRow['myimg_src'],"","/_images/shared/_playback/round2/play-shad.png",'media',($wt?$wt:800),($ht?$ht:450),1,1,1,0,"overlay_poster");
					}
				}
				if($altDbOpen){connectDB();$altDbOpen=0;}
			}
			//if no table record is found, generate a generic poster frame
			if(!$poster){
				$poster=imageOutput(array('src'=>'/_images/shared/_playback/round2/play-shad.png','output'=>'returnRelURL','outputFolder'=>'media_overlay','maxW'=>($wt?$wt:800),'maxH'=>($ht?$ht:450),'format'=>'jpg','noEnlarge'=>1,'fillToSize'=>1,'fillColor'=>'0|0|0'));
			}
			//convert the source to a direct play media_embed URL so the actual video source path is never seen AND set a session variable to disallow passing this URL around
			$dpSrc=resetOpenStream($src,$S3); #error_log('dpSrc ret: '.$dpSrc);
         $hidePoster=isMobileDevice() && isAppleDevice()?1:0;  //4-22-24 - there is an issue in iOS 17 where videos with a poster image assigned play back all black when clicked, so remove for now (TEST AGAIN IN THE FUTURE)
         print '<video controls controlsList="nodownload"'.($autostart?' autoplay="autoplay"':'').($wt?' width="'.$wt.'"':'').($ht?' height="'.$ht.'"':''). // muted="muted"
			' style="width:100%;height:auto;display:block;"'.($hidePoster?'':' poster="'.$poster.'"').' id="olVid"><source src="/_libs/media_embed.php?dp='.$dpSrc.'" type="video/mp4" />Your browser does not support video playback</video>';
		}
		if($tp=='youtube'){print '<a id="vidEmbedAnchor"></a>';}
		if($tp=='youtube'||($tp=='video' && ($ret=='overlay'||$ret=='pg'))){ ob_start(); ?>
			<script type="text/javascript">
				<?php if($wt){ print '$("#flPopDiv.popMedia").width('.$wt.');'; } # 10-21-20 make sure the video player overlay has a width that matches the current $wt value - NOTE that the max-width for the overlay is set in css, so this value will be overriden if needed ?>
				var videoRatioResizeActive=0;
				var htRatio=<?php print $htRatio; ?>;
				var animDur=<?php print $animDur; ?>;
				var isPortrait=<?php print $isPortrait; ?>;
				var titleTopPos=$(".mediaOverlayTitle").length>0?Math.abs(parseInt($(".mediaOverlayTitle").css('height'))):0;
				var vidMarginH=Math.abs(titleTopPos*2)+12;
				var vidSrc="<?php print $src; ?>";
            var vidPg=<?php print $ret=='pg'?1:0; ?>;
				var watermark='<?php print customVarSetup('mediaOverlayWatermark'); //setup for SMEI - 3/26/20 ?>';
				var vidWrapper=
				'<div id="olVidContainer" style="width:100%;height:auto;position:relative;">'+
					'<div id="olVidInner" style="height:200px;width:200px;margin:auto;background:#191919 url(/_images/shared/_loading/blue-circle-2.gif) center no-repeat;background-size:400px 300px;border-radius:8px;overflow:hidden;max-height:calc(100vh - '+vidMarginH+'px);"></div>'+
				'</div>';
				function videoInitZoom(leftAdjust){//console.log('videoInitZoom, leftAdjust: '+leftAdjust);
					if(vidPg==1){return;}
               overlayOuterID='#'+$("#olVidContainer").parent().parent().attr('id');
					olIsFixed=$(overlayOuterID).css('position')=='absolute'?0:1;
					overlayTopPos=(olIsFixed?0:$(window).scrollTop())+parseInt(($(window).height()-$(overlayOuterID).height())/2); 
					//console.log('overlayOuterID: '+overlayOuterID+', overlayTopPos: '+overlayTopPos+', window height: '+$(window).height()+', overlayOuter height: '+$(overlayOuterID).height());
					$(overlayOuterID).css({top:overlayTopPos});
					if(leftAdjust==1){
						overlayLeftPos=parseInt(($(window).width()-$(overlayOuterID).width())/2); //console.log(overlayLeftPos);
						$(overlayOuterID).css({left:overlayLeftPos});
					}
				}
				
				function videoRatioResize(init){
					if(init==1){videoRatioResizeActive=1;}
					if(videoRatioResizeActive==1 && $("#olVid").length>0){
						$("#olVid").height($("#olVid").width()*htRatio);
						$("#olVidInner").height($("#olVidInner").width()*htRatio); //if olVid exists, olVidInner will also be available
					}
				}

            function videoInitSetup(){ //console.log($("#olVidContainer").width());
               $("#olVid")[0].pause(); 
               if($("#olVidContainer").width()==0){setTimeout(function(){videoInitSetup();},100);return;} //if this functionis called before entire page is loaded and olVidContainer has a calculated width, try again in 100 milliseconds
               $("#olVidInner").animate({height:$("#olVidContainer").width()*htRatio,width:'100%','border-radius':0},{duration:animDur,step:function(){videoInitZoom(0);},easing:'easeOutQuart',complete:function(){}});
               $("#olVideoInner2").animate({opacity:1},{duration:animDur,easing:'easeOutQuart',complete:function(){
                  videoRatioResize(1); //make sure video has arrived at correct final playback size
                  if(vidPg!=1){
                     $(".mediaOverlayTitle, .mediaPopClose").animate({opacity:1},200);
                     $("#olVid")[0].play();
                  }
                  //remove the watermark before adding as this may be called multiple times if the user seeks within the video, and we don't want duplicate watermarks piling up
                  if(watermark!=''){$("#olVideoInner2 .popMediaWatermark").remove();$("#olVideoInner2").append('<div class="popMediaWatermark">'+watermark+'</div>');}
               }});
            }
				
				$(window).on("resize",function(){videoRatioResize();});
					
				<?php if($tp=='video' && ($ret=='overlay'||$ret=='pg')){ ?>
					$("#olVid").css('max-height','calc(100vh - '+vidMarginH+'px)').wrap(vidWrapper).wrap('<div id="olVideoInner2" style="opacity:0;position:relative;"></div>');
					$("#olVid")[0].oncanplay=function(){videoInitSetup();}
					/* added for MAS 5-12-21 - if videoPlaybackCustomAction() function is used, place it in the site.js script */
					if(typeof videoPlaybackCustomAction == "function"){
						$("#olVid")[0].onplay=function(){videoPlaybackCustomAction('play',$("#olVid")[0]);}
						$("#olVid")[0].onpause=function(){videoPlaybackCustomAction('pause',$("#olVid")[0]);}
						$("#olVid")[0].onended=function(){videoPlaybackCustomAction('end',$("#olVid")[0]);}
						$("#olVid")[0].onseeking=function(){videoPlaybackCustomAction('seeking',$("#olVid")[0]);}
						$("#olVid")[0].onseeked=function(){videoPlaybackCustomAction('seeked',$("#olVid")[0]);}
					}
					//https://www.w3schools.com/jsref/event_fullscreenchange.asp
					//document.addEventListener("webkitfullscreenchange", function() {console.log('full screen change');});

				<?php }elseif($tp=='youtube'){ #https://developers.google.com/youtube/iframe_api_reference
               #https://developers.google.com/youtube/player_parameters?playerVersion=HTML5 
               /*<iframe frameborder="0" src="<?php print $src; #&ytp-pause-overlay=0 - this does NOT work ?>?rel=0&autoplay=1&modestbranding=1" width="100%" allow="autoplay" id="olVid"></iframe>*/ 
               /*
               $src=explode('?',$src);
               $src=explode('embed/',$src[0]);
               $src=$src[count($src)-1];
               $src='KVZHakC1SlU';
               ?>
               <!-- 1. The <iframe> (and video player) will replace this <div> tag. -->
               <div id="player"></div>
               <script>
                  // 2. This code loads the IFrame Player API code asynchronously.
                  var tag = document.createElement('script');
                  
                  tag.src = "https://www.youtube.com/iframe_api";
                  var firstScriptTag = document.getElementsByTagName('script')[0];
                  firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
                  
                  // 3. This function creates an <iframe> (and YouTube player)
                  //    after the API code downloads.
                  var player;
                  function onYouTubeIframeAPIReady() {
                  player = new YT.Player('player', {
                  height: '390',
                  width: '640',
                  videoId: '<?php print $src; ?>',
                  events: {
                     'onReady': onPlayerReady,
                     'onStateChange': onPlayerStateChange
                  }
                  });
                  }
                  
                  // 4. The API will call this function when the video player is ready.
                  function onPlayerReady(event) {
                  event.target.playVideo();
                  }
                  
                  // 5. The API calls this function when the player's state changes.
                  //    The function indicates that when playing a video (state=1),
                  //    the player should play for six seconds and then stop.
                  var done = false;
                  function onPlayerStateChange(event) {
                  if (event.data == YT.PlayerState.PLAYING && !done) {
                  setTimeout(stopVideo, 6000);
                  done = true;
                  }
                  }
                  function stopVideo() {
                  player.stopVideo();
                  }
               </script> */ ?>
					$("#vidEmbedAnchor").after(vidWrapper);
					//console.log($("#olVidContainer").width()+', '+$("#olVidContainer").width()*htRatio);
					$("#olVidInner").animate({height:$("#olVidContainer").width()*htRatio,width:'100%',opacity:1,'border-radius':0},{duration:animDur,step:function(){videoInitZoom(1);},easing:'easeOutQuart',complete:function(){
						$("#olVidInner").html('<iframe frameborder="0" src="'+vidSrc+'?rel=0&autoplay=1&modestbranding=1" allow="autoplay" id="olVid" style="width:100%;max-height:calc(100vh - '+vidMarginH+'px);"></iframe>');
						videoRatioResize(1);
						$(".mediaOverlayTitle, .mediaPopClose").animate({opacity:1},200);
					}});
				<?php } ?>
			</script>
			<?php print ob_get_clean();
		}
		if($ret=='doc'){print '</td></tr></table></body></html>';}
      if($ret=='pg'){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/".(strval(accessData('mediaPlaybackAsPage'))=='embed'?'':'ol_')."footer.php");}
		exit;
	}
	//if a video path decryption/encryption was requested, process here - NOTE this should only ever be used as a direct play GET argument in the mp() function for a video, so mirror timestamped setup used for html5player calls above
	if($src=$enc){ #error_log('decode requested');
		if(strpos($src,'enc|')===0){$src=decryptData(accessData('encstr'),str_replace('enc|','',$src));}
      $dpSrc=resetOpenStream($src);
		print $dpSrc; exit;
	//if a video direct play was requested, process here
	}elseif($dpSrc=strip_tags($_REQUEST['dp'])){
		//error_log('dpSrc: '.$dpSrc.', openVideoStream: '.$_SESSION['openVideoStream'].', referrer: '.$_SERVER['HTTP_REFERER']);
		//dont allow the video stream to be directly accessed via the URL bar unless first set as openStream below (needed for mobile access)
		#if(!$_SERVER['HTTP_REFERER'] || (strpos($_SERVER['HTTP_REFERER'],$dpSrc)!==false && $_SESSION['openVideoStream']!=$dpSrc)){error_log('directplay fail - direct file access attempt');die();} 
		#$dp=trim(base64_decode($dpSrc)); 
		$dp=base64_decode($dpSrc); //NOTE - DO NOT USE urldecode() HERE - this is automatically done by PHP for all $_GET and $_REQUEST super global values 
      //error_log('dp: '.$dp);
		if(strpos($dp,'enc|')===0){ //decrypt media URL if needed - check for timestamp and exit if older than 10 seconds and this stream is not already set as the current active stream
			$dpInit=decryptData(accessData('encstr'),str_replace('enc|','',$dp)); //error_log('dpInit: '.$dpInit);
			$dpArgs=explode('|',$dpInit);
			if(count($dpArgs)<2){/*error_log('directplay fail - no timestamp');*/die();}
			#if(intval($dpArgs[0])<(time()-10) && $_SESSION['openVideoStream']!=$dpSrc){
			#	error_log('directplay fail - link too old: '.intval($dpArgs[0]).' < '.(time()-10));die(); //if this is the currently playing stream, must allow it to be queried multiple times by the HTML5 video player for seeking and buffering
			#}
			$dp=$dpArgs[1]; #error_log($dp);
         $S3=$dpArgs[2]=='S3'?1:0; //indicates this is an S3 hosted file - this will always use the openVideoStream session check
			$sesCk=$S3||!$dpArgs[2]; //for unprotected embeds, this will be set to 1 (otherwise SESSSION['openVideoStream'] rule will apply, which can be trickier with embeds, especially multiple on a page)
		}
		if(strpos($dp,"&#")!==false){ //found unicode decimal values to be decoded in the current media file path (used to obscure filepaths that appear on site pages)
			$dpCk=explode("&#",$dp,2); 
			$dp=$dpCk[0].stringFromDecimals("&#".$dpCk[1]);
		}
		if($sesCk && $_SESSION['openVideoStream']!=$dp){/*error_log('directplay fail - media request does not match session, dp: '.$dp.', session: '.$_SESSION['openVideoStream']);*/die();} 
		if($S3){//error_log('Location: '.$_SESSION['S3VideoURL']);
         header('Location: '.$_SESSION['S3VideoURL']); exit; //use the S3 video URL generated above
      }else{
         if(strpos($dp,'/')!==0){$dp='/_uploads/_media_uploads/'.$dp;} //add the media path prefix if needed
         #error_log('local direct play dp: '.$dp);
         #$_SESSION['openVideoStream']=$dpSrc; //set or reset a session variable allowing this URL to be re-hit - HTML5 video player does re-query the URL when seeking and buffering the stream
         generateVideoStream($dp);
      }
	//otherwise look for a media item to embed
	}elseif($_SERVER['QUERY_STRING']){#error_log($_SERVER['QUERY_STRING']);
		#$qData=explode('|',strpos($_SERVER['QUERY_STRING'],'%')!==false?urldecode($_SERVER['QUERY_STRING']):$_SERVER['QUERY_STRING']); //1-23-21 - remove URL encoding if present
		$qData=explode('|',urldecode($_SERVER['QUERY_STRING'])); //9/13/24 - remove any url encoding - using urldecode will not harm unencoded strings (decodes %## strings and + to space)
		$mData=base64_decode($qData[0]."=");#error_log($mData);
		$mDataBits=explode('|',$mData); //mData MAY include a pipe character, separating the record ID from an alternate table name
		//mData will either be an integer ID in the media uploads table, or a media file path
		if($mID=intval($mDataBits[0])){
			@$mRes=processDB('query',"SELECT * FROM `".($mDataBits[1]?$mDataBits[1]:"_media_uploads")."` WHERE `approved`='1' AND `id`='".$mID."' LIMIT 1");
			if(@processDB('rowCt',$mRes)>0){@$mRow=processDB('assoc',$mRes);}
		}else{
			$mRow=array("libfile_1"=>$mData,"embedCode"=>"");
		}
		//setup appropriate embed playback code
		if(@$mRow["embedCode"]){
			$html=@$mRow["embedCode"];
		}elseif($mRow["libfile_1"]){
         $useS3=$mDataBits[1]&&$_SESSION['sitePanels'][$mDataBits[1]]['useS3']?1:0;
			#embedMedia($src="",$mWidth=0,$mHeight=0,$auto=0,$abs=0,$rowID=0,$codeDisp=0,$poster="",$wmode="",$noControls=0)
			$html=embedMedia($mRow["libfile_1"],$qData[1]?$qData[1]:0,$qData[2]?$qData[2]:0,@$mRow['autostart']?1:0,0,0,'playback',@$mRow["myimg_src"],$qData[3]?$qData[3]:"",$qData[4]?$qData[4]:0,$useS3);
			#$html='<pre>'.$mRow["libfile_1"].','.($qData[1]?$qData[1]:0).','.($qData[2]?$qData[2]:0).','.(@$mRow['autostart']?1:0).',0,0,<br />playback'.','.@$mRow["myimg_src"].','.($qData[3]?$qData[3]:0).','.($qData[4]?$qData[4]:0).'</pre>';
		}
		#error_log($html);
	}
	//if no embed was found, print out an error
	if(!$html){$html="We're sorry, the media file you've requested is not currently available.";}
	?>
	<!DOCTYPE HTML>
	<html lang="en">
	<!--<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
	<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">-->
	<head>
	<title><?php print strip_tags(str_replace('"',"'",(@$mRow['title']?$mRow['title']:'media embed'))); ?></title>
	<meta name="description" content="<?php print strip_tags(str_replace('"',"'",(@$mRow['description']?$mRow['description']:''))); ?>" />
	<meta name="keywords" content="<?php print strip_tags(str_replace('"',"'",(@$mRow['keywords']?$mRow['keywords']:''))); ?>" />
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<script type="text/javascript" src="/_js/shared.js"></script>
	<?php if($qData[1] && $qData[2]){ ?>
	<style type="text/css">
	/*html,body{margin:0px;padding:0px;width:<?php #print $qData[1]; ?>px;height:<?php #print $qData[2]; ?>px;}*/
	html,body{margin:0px;padding:0px;/*width:100%;height:100%;*/}
	</style>
	<?php } ?>
	</head>
	<body leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" style="background-color:000;">
		<?php if($qData[1] && $qData[2]){ ?><div id="mediaEncloseDiv" style="width:<?php print $qData[1]; ?>px;height:<?php print $qData[2]+(!$qData[4]?20:0); ?>px;overflow:hidden;"><?php } ?>
		<noscript><div style="color:#CC0000;font-size:13px;font-weight:bold;padding:7px;background-color:#CCCCCC;">PLEASE NOTE: You must enable JavaScript to view this media.</div></noscript>
		<?php print $html; ?>
		<?php if($qData[1] && $qData[2]){ ?></div>
		<script type="text/javascript" src="/_js/jquery/jquery-1.7.1.min.js"></script>
		<script type="text/javascript">
			controlHeight=<?php print !$qData[4]?20:0; ?>;
			function mediaRsrcResize(){//console.log($("#mediaEncloseDiv").height()+', '+$(window).width()+', '+$("#mediaEncloseDiv").width());
				//update media enclosing div
				if($(window).width()>0){ //iframe in collapsed divs has zero for $(window).width() value
					vidRatio=($("#mediaEncloseDiv").height()-controlHeight)/$("#mediaEncloseDiv").width(); //alert(vidRatio);
					$("#mediaEncloseDiv").width($(window).width());
					$("#mediaEncloseDiv").height(($("#mediaEncloseDiv").width()*vidRatio/*.5625*/)+controlHeight);
					//update any media elements
					$("#mediaEncloseDiv").find('object').width($("#mediaEncloseDiv").width()).height($("#mediaEncloseDiv").height());
					$("#mediaEncloseDiv").find('embed').width($("#mediaEncloseDiv").width()).height($("#mediaEncloseDiv").height());
					$("#mediaEncloseDiv").find('video').width($("#mediaEncloseDiv").width()).height($("#mediaEncloseDiv").height());
					//alert('mediaEncloseDiv width:'+$("#mediaEncloseDiv").width()+', height:'+$("#mediaEncloseDiv").height());
				}
			}
			$(window).on("resize",function(){mediaRsrcResize();});
			$(document).ready(function(){mediaRsrcResize();});
		</script>
		<?php } ?>
	</body>
	</html>
<?php } //end vsclose toggle check ?>