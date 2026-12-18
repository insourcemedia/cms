<!--BEGIN CALLOUT FADER-->
<?php
################
### 12-07-23 ###
##########################################################################################################################################################
#### THIS IS THE MASTER TEMPLATE FOR ALL FADING IMAGE CALLOUTS - CONFIGURE AS NEEDED FOR CURRENT SITE AND UPDATE MASTER SCRIPT WITH UNIVERSAL CHANGES ####
### STYLING FOR THE CALLOUT CONTAINERS SHOULD BE CONFIGURED IN THE STRUCTURE.CSS FILE - However title and subtitle coloring is indicated in setup.php  ###
##########################################################################################################################################################
//function to generate the hidden image inputs
function setupImageHTML($img, $iRow=array()){//errorLogArray($iRow);
	global $fadeImgTbl, $fadeImgCt, $curFadeData, $tallestImg, $fadeImgMaxW, $fadeImgMaxH, $copyH, $copyV, $titleColor, $subtitleColor, $subtitle2Color, $useSrcImg, $fadeImgCol, $cropOptions, $fadeImgShowOverlay, $fadeImgNoMobileResize, $fadeImgMobileSize, $fadeImgMobileSizeExact;
	global $fadeImgWebp;#, $fadeImgSrcWebp; //added for CavCom - 12-7-26 updated for NOPAIN
   //10-9-25 - make sure image crop as well as placement crop is obeyed below
   $cropHoriz=$iRow[$fadeImgCol.'_cropSelectW']?$iRow[$fadeImgCol.'_cropSelectW']:($iRow['cropW']?$iRow['cropW']:($iRow['cropOpt']=='Center'?'50%':''));
   $cropVert=$iRow[$fadeImgCol.'_cropSelectH']?$iRow[$fadeImgCol.'_cropSelectH']:($iRow['cropH']?$iRow['cropH']:($iRow['cropOpt']=='Center'?'50%':''));
   #error_log('cropHoriz: '.$cropHoriz.', cropVert: '.$cropVert); 

	if($img){
		$fadeImgCt++; $curFadeData=$iRow?$iRow:array($fadeImgCol=>$img);
      //UPDATED 12-7-26 NOPAIN - if auto webp conversion is requested, always output a new image UNLESS the source is webp in the first place
		$fadeUseSrcImg=(empty($fadeImgWebp) || stripos($img,'.webp')!==false) && ($iRow['useSrc'] || (!empty($useSrcImg) && strtolower(strval($useSrcImg))!='no'))?1:0;
		/*$fadeUseSrcImg=$iRow['useSrc']||(!empty($useSrcImg)&&strtolower(strval($useSrcImg))!='no')?1:0;
      //4-6-22 - create webp versions of the callout images if requested - CavCom
      //used if we want to force webp source images even if reszing below, OR if set to use source images but webp conversion was requested (in which case conversion will happen here and NOT in resize step below)
		if($fadeImgSrcWebp || ($fadeUseSrcImg && $fadeImgWebp)){
			$fadeUseSrcImg=$fadeUseSrcImg||!function_exists('imagewebp')?1:0;
			$ckImgs=array('desktop'=>$img,'mobile'=>$iRow['thumb']);
			foreach($ckImgs as $k => $ckImg){
				if(!$ckImg){continue;}
            $ckImg=webpConvertImg($ckImg); //webpConvertImg() in image_output.php - 2-27-24
            if($k=='desktop'){$img=$ckImg;}else{$iRow['thumb']=$ckImg;}
			}
		}*/
		if($fadeUseSrcImg){#error_log('use source, fadeImgMaxH: '.$fadeImgMaxH);
			$imgData=array($img,$fadeImgMaxW,$fadeImgMaxH,$img);
			$tallestImg=$fadeImgMaxH;
		}else{#error_log('dont use source, fadeImgMaxH: '.$fadeImgMaxH);
			$imgData=imageOutput(array('src'=>$img,'output'=>'array','outputFolder'=>'callouts','maxW'=>$fadeImgMaxW,'maxH'=>$fadeImgMaxH,'format'=>$fadeImgWebp?'webp':'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1,'cropDirW'=>$cropHoriz,'cropDirH'=>$cropVert));
			if($imgData[2]>$tallestImg){$tallestImg=$imgData[2];}
		}
		if(!empty($iRow['cropOpt']) && is_array($cropOptions) && !in_array($iRow['cropOpt'],$cropOptions)){$cropOptions[]=$iRow['cropOpt'];} #errorLogArray($cropOptions);
		#$contactLink=prepActionLink(15,'page','href');
		$fadeImgLink=!empty($iRow["linkURL"])?$iRow["linkURL"]:(!empty($iRow["action"])?prepActionLink($iRow['id'],$iRow["action"],'href'):(!empty($iRow["actionCTA"])?prepActionLink($iRow['id'],$iRow["actionCTA"],'href'):'#'));
		$fadeImgLinkTitle=$iRow['linkTitle']??($iRow['linkTitleCTA']??"");
		if(isMobileDevice() && strpos($fadeImgLink,'contact')!==false){
			$fadeImgLink='tel:'.$_SESSION['masterPrefs']['orgPhone'];
			$fadeImgLinkTitle=str_replace('Contact','Call',$fadeImgLinkTitle);
		}
		//create smaller callout version for mobile devices at specified width - updated 11/11/21 CGA
      $mobileImgSrc=!empty($iRow[$fadeImgCol.'_mobile'])?$iRow[$fadeImgCol.'_mobile']:(!empty($iRow['thumb'])?$iRow['thumb']:$img);
		if(!$fadeImgNoMobileResize&&!$fadeUseSrcImg){#errorLogArray($fadeImgMobileSize);
			if(!$fadeImgMobileSize){$fadeImgMobileSize=array(800,$fadeImgMaxH);} //if no moblie size array was provided, set default
			if(!$fadeImgMobileSize[0]){$fadeImgMobileSize[0]=800;}//if only a height was preset, use the standard 800px value for width
			if(!$fadeImgMobileSize[1]){$fadeImgMobileSize[1]=$fadeImgMaxH;}//if only a width was preset, use the fadeImgMaxH value for height
			if($fadeImgMobileSizeExact){ //TO DO -> need to UPDATE THE BACKGROUND IMAGE if changing the aspect ratio of the mobile header image (10/29/20)
				$imgSizeSm=$fadeImgMobileSize;
			}else{
				$mobileImgData=getimagesize($_SERVER['DOCUMENT_ROOT'].$mobileImgSrc); #error_log('mobileImgSrc: '.$mobileImgSrc); errorLogArray($mobileImgData);
				$imgSizeSm=resizeRect($mobileImgData[0],$mobileImgData[1],$fadeImgMobileSize[0],$fadeImgMobileSize[1],0,0,0); #errorLogArray($imgSizeSm);
			} #error_log('mobile size: '.$imgSizeSm[0].' x '.$imgSizeSm[1]);
			$mobileImgSrc=imageOutput(array('src'=>$mobileImgSrc,'output'=>'returnRelURL','outputFolder'=>'callouts_mobile','maxW'=>$imgSizeSm[0],'maxH'=>$imgSizeSm[1],'format'=>$fadeImgWebp?'webp':'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1,'cropDirW'=>$cropHoriz,'cropDirH'=>$cropVert));
		}
		//output all callout parameters
		$fadeSub2=($fadeImgTbl=='column' && $iRow['subtitle'] && $iRow['description']) || ($_SESSION['sitePanels'][$fadeImgTbl]['showSubtitle'] && $_SESSION['sitePanels'][$fadeImgTbl]['descriptionInCallout'])?1:0; #error_log('fadeSub2: '.$fadeSub2); errorLogArray($iRow);
      print '<input type="hidden" id="fadeImgCropOpt_'.$fadeImgCt.'" value="'.$iRow['cropOpt'].'" />'."\n";
		print '<input type="hidden" id="fadeImgCropHoriz_'.$fadeImgCt.'" value="'.intval($cropHoriz).'" />'."\n";
		print '<input type="hidden" id="fadeImgCropVert_'.$fadeImgCt.'" value="'.intval($cropVert).'" />'."\n";
		print '<input type="hidden" id="fadeImgUrl_'.$fadeImgCt.'" value="'.$imgData[3].'" class="fadeImgURLs" />'."\n";
		print '<input type="hidden" id="fadeImgMobileUrl_'.$fadeImgCt.'" value="'.$mobileImgSrc.'" />'."\n"; #error_log($mobileImgSrc);
		print '<input type="hidden" id="fadeImgAlt_'.$fadeImgCt.'" value="'.($iRow[$fadeImgCol.'_cap']?alphaNumOnly($iRow[$fadeImgCol.'_cap'],0,0,1):'').'" />'."\n";
		print '<input type="hidden" id="fadeImgCopyH_'.$fadeImgCt.'" value="'.($iRow['copyH']?$iRow['copyH']:$copyH).'" />'."\n";
		print '<input type="hidden" id="fadeImgCopyV_'.$fadeImgCt.'" value="'.($iRow['copyV']?$iRow['copyV']:$copyV).'" />'."\n";
		print '<input type="hidden" id="fadeImgTitle_'.$fadeImgCt.'" value="'.($iRow['title']?str_replace('"','&quot;',str_replace("\r\n","",str_replace('<br />','<br /> ',nl2br($iRow['title'])))):"").'" />'."\n";
		print '<input type="hidden" id="fadeImgTitleColor_'.$fadeImgCt.'" value="'.($iRow['titleColor']?$iRow['titleColor']:$titleColor).'" />'."\n";
		print '<input type="hidden" id="fadeImgTitleShadow_'.$fadeImgCt.'" value="'.($iRow['calloutTextShadow']?$iRow['calloutTextShadow']:"textShadowNone").'" />'."\n";
		print '<input type="hidden" id="fadeImgSubtitle_'.$fadeImgCt.'" value="'.($iRow['subtitle']||$iRow['description']?str_replace('"','&quot;',str_replace("\r\n","",str_replace('<br />','<br /> ',nl2br($iRow['subtitle']?$iRow['subtitle']:$iRow['description'])))):"").'" />'."\n";
		print '<input type="hidden" id="fadeImgSubtitleColor_'.$fadeImgCt.'" value="'.($iRow['subtitleColor']?$iRow['subtitleColor']:$subtitleColor).'" />'."\n";
		print '<input type="hidden" id="fadeImgSubtitle2_'.$fadeImgCt.'" value="'.($fadeSub2 && $iRow['description']?str_replace('"','&quot;',str_replace("\r\n","",str_replace('<br />','<br /> ',nl2br($iRow['description'])))):"").'" />'."\n";
		print '<input type="hidden" id="fadeImgSubtitle2Color_'.$fadeImgCt.'" value="'.($fadeSub2&& $iRow['descriptionColor']?$iRow['descriptionColor']:$subtitle2Color).'" />'."\n";
		print '<input type="hidden" id="fadeImgLink_'.$fadeImgCt.'" value="'.$fadeImgLink.'" />'."\n"; 
		print '<input type="hidden" id="fadeImgTarget_'.$fadeImgCt.'" value="'.($iRow['target']?$iRow['target']:"_self").'" />'."\n";
		print '<input type="hidden" id="fadeImgLinkTitle_'.$fadeImgCt.'" value="'.$fadeImgLinkTitle.'" />'."\n";
		print '<input type="hidden" id="fadeImgMediaOverlay_'.$fadeImgCt.'" value="'.(strpos($iRow["action"],'media_overlay')!==false?1:0).'" />'."\n";
		if($iRow['lookupURL']){
			print '<input type="hidden" id="fadeImgLookupURL_'.$fadeImgCt.'" value="'.$iRow['lookupURL'].'" />'."\n";
			print '<input type="hidden" id="'.$iRow['lookupURL'].'" value="'.$fadeImgCt.'" />'."\n";
		}
		if($fadeImgShowOverlay && $iRow['overlay']){ //overlay option setup for CavCom v2 - don't manipulate the overlay
			print '<input type="hidden" id="fadeImgOverlayUrl_'.$fadeImgCt.'" value="'.$iRow['overlay'].'" />'."\n";
		}
	}
}
//reset all config variables
$fadeImgCt=0; $curFadeImgNum=0; $curFadeData=array(); $tallestImg=0; $cropOptions=array();
//get setup variables from mediaDef, UNLESS they have already been set by the enclosing script
#if(empty($fadeImgAsDivBkgd)){$fadeImgAsDivBkgd=$_SESSION['mediaDef']['callouts']['imgAsDivBkgd'];}
if(empty($fadeImgNav)){$fadeImgNav=$_SESSION['mediaDef']['callouts']['showNav'];}
if(empty($fadeDivPresetSize)){$fadeDivPresetSize=$_SESSION['mediaDef']['callouts']['presetDivSize'];}
if(empty($fadeImgParallax)){$fadeImgParallax=$_SESSION['mediaDef']['callouts']['parallax'];} //parallax option setup for CavCom v2
if(empty($fadeImgBkgdImg)){$fadeImgBkgdImg=$_SESSION['mediaDef']['callouts']['bkgdImg'];}
if(empty($fadeImgDefault)){$fadeImgDefault=$_SESSION['mediaDef']['callouts']['defImg']?$_SESSION['mediaDef']['callouts']['defImg']:'/_images/shared/spacer.gif';}
if(empty($fadeImgZoomOut)){$fadeImgZoomOut=$_SESSION['mediaDef']['callouts']['zoomOutTrans'];}
if(empty($fadeImgAutoSize)){$fadeImgAutoSize=$_SESSION['mediaDef']['callouts']['imgAutoSize'];}
if(empty($fadeImgNoLinks)){$fadeImgNoLinks=$_SESSION['mediaDef']['callouts']['noImgLinks'];}
if(empty($fadeImgTbl)){$fadeImgTbl=$_SESSION['mediaDef']['callouts']['tbl'];}
if(empty($fadeImgCol)){$fadeImgCol=$_SESSION['mediaDef']['callouts']['imgCol'];}
if(empty($fadeImgMaxW)){$fadeImgMaxW=$_SESSION['mediaDef']['callouts']['maxW'];} 
if(empty($fadeImgMaxH)){$fadeImgMaxH=$_SESSION['mediaDef']['callouts']['maxH'];}
if(empty($copyH)){$copyH=$_SESSION['mediaDef']['callouts']['copyH'];}
if(empty($copyV)){$copyV=$_SESSION['mediaDef']['callouts']['copyV'];}
if(empty($titleColor)){$titleColor='#'.$_SESSION['mediaDef']['callouts']['titleColor'];}
if(empty($subtitleColor)){$subtitleColor='#'.$_SESSION['mediaDef']['callouts']['subtitleColor'];} 
if(empty($subtitle2Color)){$subtitle2Color='#'.$_SESSION['mediaDef']['callouts']['subtitle2Color'];} 
if(empty($useSrcImg)){$useSrcImg=$_SESSION['mediaDef']['callouts']['useSrcImg'];}
if(empty($showTitleDiv)){$showTitleDiv=!$_SESSION['sitePanels'][$fadeImgTbl]['adminOnlyText']&&($_SESSION['sitePanels'][$fadeImgTbl]['showTitle']||$_SESSION['sitePanels'][$fadeImgTbl]['showSubTitle']||$_SESSION['sitePanels'][$fadeImgTbl]['showLinkTitle'])?1:0;}
if(empty($titleFixedContent)){$titleFixedContent=$_SESSION['sitePanels'][$fadeImgTbl]['titleFixedContent'];}
if(empty($subtitleFixedContent)){$subtitleFixedContent=$_SESSION['sitePanels'][$fadeImgTbl]['subtitleFixedContent'];}
if(!isset($fadeImgSingleCallout)){$fadeImgSingleCallout=$_SESSION['sitePanels'][$fadeImgTbl]['singleCallout'];}
if(empty($fadeImgAutoplay)){$fadeImgAutoplay=$_SESSION['masterPrefs']['galleryAutoplay'];}
if(empty($fadeImgLoop)){$fadeImgLoop=$_SESSION['masterPrefs']['galleryLoop']=='yes'?1:0;}
if(empty($ctaFixedLink)&&!empty($linkFixedAction)){$ctaFixedLink=$linkFixedAction;}
if(empty($ctaFixedContent)&&!empty($linkFixedTitle)){$ctaFixedContent=$linkFixedTitle;}
if(empty($fadeImgContainerClass)&&!empty($fadeImgFixedClass)){$fadeImgContainerClass=$fadeImgFixedClass;}
if(empty($ctaBtnClass)&&!empty($fadeImgBtnClass)){$ctaBtnClass=$fadeImgBtnClass;}
if(empty($fadeImgTitleOutside)){$fadeImgTitleOutside=0;}//9-29-25 TLC
if(empty($fadeImgNoSubtitle)){$fadeImgNoSubtitle=0;}//12-7-26 NOPAIN
if(empty($fadeImgNoSubtitle2)){$fadeImgNoSubtitle2=0;}//12-7-26 NOPAIN
// ## LORD + HEINLEIN - check for per-callout calloutTitle shadow - options could be set in admin panel per callout
$titleShadOpts=array('textShadowNone'=>'No Shadow','textShadowWhite'=>'White Shadow','textShadowBlack'=>'Black Shadow');
$fadeImgTitleShadOpts=array(); foreach($titleShadOpts as $k => $v){$fadeImgTitleShadOpts[]="'".$k."'";}

#$calloutCkID=$pData['pgSetupData']?$pData['pgSetupData']['id']:$pData['id'];
$fadeImgResID=$fadeImgCkID?$fadeImgCkID:$pData['id'];
//generate list of all fading images
if(!$imgRows){$imgRows=array();
	//if fadeImgTbl=='column' then this is a gallery collection and not a database lookup - setup for ipoint
	if($fadeImgTbl=='column'){
		$galleryData=is_array($fadeImgCol)?$fadeImgCol:($pData[$fadeImgCol]?unserialize($pData[$fadeImgCol],['allowed_classes'=>false]):array());
		foreach($galleryData as $gD){
			if($gD['image'] && empty($gD['hide'])){
				#$imgSetup=array('galImg'=>$gD['image'],'galImg_cap'=>$gD['alt'],'title'=>$gD['title'],'subtitle'=>$gD['subtitle']?$gD['subtitle']:$gD['description'],'cropW'=>$gD['cropW'],'cropH'=>$gD['cropH'],'thumb'=>$gD['thumb'],'overlay'=>$gD['overlay']);#error_log($gD['cropW']);
				$gD['cropOpt']=$gD['cropW']=='0%'||$gD['cropW']=='25%'?'Right':($gD['cropW']=='75%'||$gD['cropW']=='100%'?'Left':'Center');
				$imgRows[]=$gD;
			}
		}
		$fadeImgCol='image'; //reset fadeImgCol value for use in setupImageHTML function
	}else{
		$cQueryStr="SELECT * FROM `".$fadeImgTbl."` WHERE `approved`='1'".
      (!empty($_SESSION['sitePanels'][$fadeImgTbl]['heroExcludeCol'])?" AND `".$_SESSION['sitePanels'][$fadeImgTbl]['heroExcludeCol']."`!='1'":""). ## AIC QUERY ADDITION ##
		(!empty($_SESSION['sitePanels'][$fadeImgTbl]['heroCategory'])?" AND `category`='".$_SESSION['sitePanels'][$fadeImgTbl]['heroCategory']."'":""). ## ZUBAZ QUERY ADDITION - only center display callouts ##
		(!empty($_SESSION['sitePanels'][$fadeImgTbl]['homePageSelect'])&&$homePg?" AND `homepage`='1'":'').
		(!empty($_SESSION['sitePanels'][$fadeImgTbl]['showDateRange'])?" AND (`startDate`='' OR `startDate`<='".time()."') AND (`stopDate`='' OR `stopDate`>'".time()."')":"").
		(!empty($_SESSION['sitePanels'][$fadeImgTbl]['pgSelect'])&&(empty($_SESSION['sitePanels'][$fadeImgTbl]['homePageSelect'])||!$homePg)?" AND (`assocPages` LIKE '%|".$fadeImgResID."' OR `assocPages` LIKE '%|".$fadeImgResID."~%')":"").
		(!empty($_SESSION['mediaDef']['callouts']['filter'])?" AND ".$_SESSION['mediaDef']['callouts']['filter']:"")." ORDER BY ".(!empty($_SESSION['mediaDef']['callouts']['random'])?"RAND()":"`dispOrder`+0 ASC");
		$iRes=processDB('query',$cQueryStr); #error_log($cQueryStr);
		while($iRow=processDB('assoc',$iRes)){
         $imgRows[]=$iRow;
         if(!empty($iRow['containerClass'])){$fadeImgContainerClass.=" ".$iRow['containerClass'];}//4-17-26 CGA add any containerClass values to the existing container class - rely on the css to modify content as needed
      }
      //if only showing a single image and using single callout, setup fixed data here assuming we're styling the animation via CSS - CGA 11-11-21
      if($fadeImgSingleCallout && $imgRows){ #error_log('single callout');
			$titleFixedContent=nl2br($imgRows[0]['title']);
			$titleColor=$imgRows[0]['titleColor'];
			$subtitleFixedContent=nl2br($imgRows[0]['subtitle']);
			$subtitleColor=$imgRows[0]['subtitleColor'];
			$ctaFixedContent=$imgRows[0]['linkTitle'];
			$ctaFixedLink=$imgRows[0]["action"]?prepActionLink($imgRows[0]['id'],$imgRows[0]["action"],'href'):'#';
			if(!empty($imgRows[0]['containerClass'])){$fadeImgContainerClass.=" ".$imgRows[0]['containerClass'];} 
		}
	}
   if(function_exists('customCalloutSlides')){$imgRows=customCalloutSlides($imgRows);} //added for CSC school sponsorship which adds an initial slide to the callouts if available or requested.  Function lives in site-functions.php
}

//setup fading image html IF any images are available
if($imgRows || $fadeImgShowEmpty){
	if(!$imgRows && is_string($fadeImgShowEmpty)){$imgRows[]=array($fadeImgCol=>$fadeImgShowEmpty);}
	foreach($imgRows as $imgRow){setupImageHTML($imgRow[$fadeImgCol],$imgRow);}
   #error_log('fadeImgCt: '.$fadeImgCt);
	//setup callout nav for use below if requested
	if($fadeImgNav && $fadeImgCt>1){ ob_start(); ?>
		<div id="calloutNav"><?php for($i=1;$i<=$fadeImgCt;$i++){
			print '<div id="calloutNav'.$i.'" class="calloutNavDot" onclick="switchFadeImage('.$i.',1,1);"></div>';
		} ?></div>
		<script>
			$(".calloutNavDot").on("mouseenter",function(){fadeImgPaused=1;});
			$(".calloutNavDot").on("mouseleave",function(){fadeImgPaused=0;});
		</script>
		<?php $fadeImgNavHTML=ob_get_clean(); 
	} ?> 
	<div id="calloutFadeDivContainer"<?php if($fadeImgContainerClass){print ' class="'.$fadeImgContainerClass.'"';} #setup for ipoint ?>>
    	<div id="calloutFadeDivBkgd"></div><!--extra div for possible background use - setup for ipoint-->
      <div id="calloutFadeDivOuter">
         <?php print $fadeImgOuterHTML??''; //added for SMEI event calendar ?>
         <div id="calloutFadeDivInner"<?php if(!$fadeDivPresetSize){ ?> style="width:<?php print $fadeImgMaxW; ?>px;height:<?php print $tallestImg; ?>px;"<?php } ?> class="top-section<?php print $fadeImgMobileFullHeight?' mobile-hero-full-height':''; ?>">
            <?php if($fadeImgBkgdImg){ #error_log('fadeImgBkgdImg: '.$fadeImgBkgdImg);
               if($fadeImgAutoSize){ #if autosizing, put background image in immediately as it is needed to push the display space to the current proper dimensions ?>
                  <img id="calloutFadeImgBkgd" src="<?php print $fadeImgBkgdImg; ?>" alt="callout background" style="position:relative;display:block;" fetchpriority="high" width="<?php print $fadeImgMaxW; ?>" height="<?php print $tallestImg; ?>" />
               <?php }else{ ?>
                  <img id="calloutFadeImgBkgd" src="/_images/shared/spacer.gif" alt="callout background" style="position:relative;display:block;" fetchpriority="high" width="<?php print $fadeImgMaxW; ?>" height="<?php print $tallestImg; ?>" />
                  <script> 
                     $(document).ready(function(){
                        $("#calloutFadeImgBkgd").one("load",function(){$(this)<?php if($fadeImgAutoSize){ ?>.css({'width':'100%','height':'auto'})<?php } ?>.fadeIn(250);}) //fade up bkgd finishes loading - using .one() ensures the load event will only be triggered ONCE
                        .attr("src","<?php print $fadeImgBkgdImg; ?>") //Set the source so it begins fetching
                        .each(function(){if(this.complete){$(this).triggerHandler("load");}}); //Cache fix for browsers that dont trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
                     });	
                  </script><?php 
               }
            }
            if($fadeImgVideo){ //11-6-25 NOPAIN - if a jpg of the first video frame is available, use it as the background while the video loads
               $fadeVidBkgd='/_uploads/_media_images/_source/'.removeExt(basename($fadeImgVideo),1).'-0.jpg'; #error_log($fadeVidBkgd);
               $fadeVidBkgdPath=file_exists($_SERVER['DOCUMENT_ROOT'].$fadeVidBkgd)?$fadeVidBkgd:'';
               print '<div id="calloutFadeVideoContainer"'.(!empty($fadeVidBkgdPath)&&!isMobileDevice()/*12-8-26 DONT add bkgd image for mobile devices since we're only showing a fade image*/?' style="background-image:url('.$fadeVidBkgdPath.');background-size:cover;background-position:50% 50%;"':'').'><video 
               id="calloutFadeVideo" data-src="'.$fadeImgVideo.'" playsinline muted loop></video></div><div id="calloutFadeVideoMask"'.(!empty($fadeVidBkgdPath)?' style="background:none;"':'').'></div>';
            }
            #setup fading only if there is 2 images or more
            $defImgSrc=$fadeImgDefault; #error_log('titleFixedContent: '.$titleFixedContent);
            for($i=1;$i<=2;$i++){
               ob_start(); ?>
               <div class="calloutCopy" id="calloutCopy<?php print $i; ?>"<?php if($fadeImgVideo&&empty($fadeImgVideoShowCopy)){ ?> style="display:none;"<?php } ?>>
                  <div class="calloutCopyInner">
                     <div class="calloutCopyInner2">
								<div class="calloutCopyInner3">
                           <?php if($i==1 || $fadeImgCt>1){ //6-16-26 - ONLY include the actual title tags IF more than one title is present and needed ?>
                           <h1 class="calloutTitle<?php print !empty($titleFixedContent)&&(!empty($ctaFixedLink)||!empty($subtitleFixedContent))?' calloutHasSub':''; ?>" id="calloutTitle<?php print $i; ?>"><?php print $titleFixedContent??""; ?></h1>
                           <?php if(empty($fadeImgNoSubtitle)){?><h3 class="calloutSubtitle" id="calloutSubtitle<?php print $i; ?>"><?php print $subtitleFixedContent??""; ?></h3><?php } ?>
                           <?php if(empty($fadeImgNoSubtitle2)){?><h5 class="calloutSubtitle2" id="calloutSubtitle2<?php print $i; ?>"><?php print $subtitle2FixedContent??""; ?></h5><?php } ?>
                           <div class="calloutLinkBtnEnclose"<?php if(!empty($titleFixedContent)&&empty($ctaFixedLink)){ ?> style="display:none;"<?php } ?>>
                              <a href="<?php print $ctaFixedLink??"#"; ?>" target="_self" id="calloutLinkBtn<?php print $i; ?>" class="calloutLinkBtn <?php print $ctaBtnClass??'cssBtn1'; ?>"<?php 
                              if(empty($ctaFixedContent)){ ?> style="display:none;"<?php } ?>><?php print $ctaFixedContent??""; ?></a>
                              <?php if(!empty($ctaFixedContent) && $pData['ctaLink2'] && $pData['ctaTitle2']){ ?>
                                 <a href="<?php print $pData['ctaLink2']; ?>" target="_self" id="calloutLinkBtn<?php print $i; ?>" class="calloutLinkBtn <?php print $ctaBtnClass??'cssBtn1'; ?>"><?php print $pData['ctaTitle2']; ?></a>
                              <?php } ?>
                           </div>
                           <?php if(!empty($titleFixedContent) && !empty($fadeImgNavInsideCallout) && !empty($fadeImgNavHTML)){print $fadeImgNavHTML;unset($fadeImgNavHTML);} //include callout nav here if requested & clear so it doesnt also appear below ?>
                           <?php print $fadeImgCalloutTitleExtra??""; // added for NOPAIN ?>
                           <?php } ?>
                        </div>
                     </div>
                  </div>
               </div>
               <a href="#" target="_self" id="calloutPlayBtn<?php print $i; ?>" class="calloutPlayBtn" style="display:none;"></a>
               <?php $calloutCopyHTML=ob_get_clean(); ?>
               <div class="calloutFadeDiv" id="calloutFadeDiv<?php print $i; ?>"><?php 
                  print ($fadeImgNoLinks?'':'<a href="'.($fadeImgCt==1&&$curFadeData["action"]?prepActionLink($curFadeData['id'],$curFadeData["action"],'href'):"#").'" target="_self" class="calloutLink" id="calloutLink'.$i.'">').
                  '<img id="calloutFadeImg'.$i.'" src="'.$defImgSrc.'" class="calloutFadeImg" fetchpriority="high"'. // fetchpriority="high" - 2-12-26 pagespeed suggested
                  # width="'.$fadeImgMaxW.'" height="'.$tallestImg.'" //explicit width/height here makes CGA callout mobile img too big, rendering larger than original mobile img - others?
                  ' alt="'.($fadeImgCt==1&&$curFadeData[$fadeImgCol.'_cap']?alphaNumOnly($curFadeData[$fadeImgCol.'_cap'],0,0,1):'Callout Image '.$i).'" />'.($fadeImgNoLinks?'':'</a>');
                  //add GA click tracking if callout images are clickable
                  if(accessData("liveSite") && $_SESSION['masterPrefs']['gaCode']){
                     $onLoadJS.="\n".'$(".calloutLink").on("click",function(){ga("send","event","button","click","hero callout image clicked",1);});'."\n";
                  }
                  if($showTitleDiv && strpos($fadeImgTransitionStyle,'outside')===false && empty($fadeImgTitleOutside)){print $calloutCopyHTML;} ?>
               </div>
               <?php //9-29-25 TLC - $fadeImgTitleOutside and #calloutFadeDivStaticText added - if ALL callouts have the SAME text, move it OUTSIDE of the fade containers if requested, so it remains consistent visible during slideshow
               if($showTitleDiv && !empty($fadeImgTitleOutside) && $i==1){print '<div class="calloutFadeDiv" id="calloutFadeDivStaticText">'.$calloutCopyHTML.'</div>';}
               elseif($showTitleDiv && strpos($fadeImgTransitionStyle,'outside')!==false && empty($fadeImgTitleOutside) && ($i==1||empty($titleFixedContent))){print $calloutCopyHTML;} 
            } //close for loop ?>
            <div id="calloutImgLoadingAnim"></div>
            <?php print $fadeImgInnerHTML??""; //<div id="calloutFadeDivFlourish"></div> -- added for CavCom ?>
         </div><!--close calloutFadeDivInner-->
         <?php if(empty($fadeImgNoSubtitle) && !empty($subtitleFixedContent) && !empty($subtitleOutsideFadeDiv)){ //TLC Rentals - to have the subtitle appear below the callout video ?>
         <div class="calloutSubtitleEnclose">
            <h3 class="calloutSubtitle"><?php print $subtitleFixedContent; ?></h3>
         </div>
         <?php } ?>
         <?php if($fadeImgPrevNextBtns && $_SESSION['masterPrefs']['galleryLoop']!='no' && $fadeImgCt>1){ ?>
            <div id="calloutNavArrows">
               <div id="calloutNavArrowsInner">
                  <div id="calloutNavPrev" class="handCursor calloutNavControls" onclick="switchFadeImage('back',1,1);"><div></div></div>
                  <div id="calloutNavNext" class="handCursor calloutNavControls" onclick="switchFadeImage('next',1,1);"><div></div></div>
               </div>
            </div>
            <script>
               $(document).ready(function(){
                  //setup previous - next controls
                  fadeImgNavPrevStartX=parseInt($("#calloutNavPrev").css('left'));
                  fadeImgNavNextStartX=parseInt($("#calloutNavNext").css('right'));
                  $(".calloutNavControls").on("mouseenter",function(){fadeImgPaused=1;});
                  $(".calloutNavControls").on("mouseleave",function(){fadeImgPaused=0;});
                  if(!mobileOrTabletDevice && !isltIE9){
                     $("#calloutNavPrev").css('opacity',fadeImgBtnAnimOpacity);
                     $("#calloutNavPrev").on('mouseenter',function(){$(this).stop().css({'display':'block'}).animate({opacity:1,left:fadeImgNavPrevStartX-fadeImgBtnAnimDistance},fadeImgBtnAnimSpeed,'easeInOutQuad');});
                     $("#calloutNavPrev").on('mouseleave',function(){$(this).stop().animate({opacity:fadeImgBtnAnimOpacity,left:fadeImgNavPrevStartX},fadeImgBtnAnimSpeed,'easeInOutQuad');});
                     $("#calloutNavNext").css('opacity',fadeImgBtnAnimOpacity);
                     $("#calloutNavNext").on('mouseenter',function(){$(this).stop().css({'display':'block'}).animate({opacity:1,right:fadeImgNavNextStartX-fadeImgBtnAnimDistance},fadeImgBtnAnimSpeed,'easeInOutQuad');});
                     $("#calloutNavNext").on('mouseleave',function(){$(this).stop().animate({opacity:fadeImgBtnAnimOpacity,right:fadeImgNavNextStartX},fadeImgBtnAnimSpeed,'easeInOutQuad');});
                  }
               });
            </script>
         <?php } //close nav buttons check ?>
         <script>
            $(document).ready(function(){
               //add touchswipe for mobile devices
               if(mobileOrTabletDevice && typeof $.fn.touchwipe === 'function'){//console.log('here');
                  $("#calloutFadeDivInner").touchwipe({
                     wipeLeft: function() {switchFadeImage('next',1,1);},
                     wipeRight: function() {switchFadeImage('back',1,1);},
                     //min_move_x: 20,
                     //min_move_y: 20,
                     preventDefaultEvents: false
                  });
               }
            });
         </script>
      </div><!--close calloutFadeDivOuter-->
      
      <?php print $fadeImgNavHTML??""; //if callout nav HTML exists at this point, print it ?>

      <div id="callout-nav-bkgd"></div><?php //not sure who uses this? ?>

      <?php if(!empty($fadeImgScrollDownNav)){ //add scroll down arrow code if requested ?>
         <div id="calloutDownArrow" onclick="calloutScrollDown();"><div></div><div></div></div>
      <?php } ?>
	</div><!--close calloutFadeDivContainer-->
	<div style="clear:both;"></div>
	<script>
		//FADING IMAGE CALLOUT SETUP
		//variables to control fading images
		var fadeImgInt=0; //display interval variable
		var fadeImgWait=<?php print ($_SESSION['masterPrefs']['galleryPause']??6)*1000; ?>; //time to linger on a callout image
		var fadeImgDissolve=<?php print ($_SESSION['masterPrefs']['galleryDissolve']??1)*100; ?>;//length of image dissolve
		var fadeImgNum=0; //current displaying img number
		var fadeImgPrevNum=0; //previously displayed img number
		var fadeImgRef=0; //current display image - 1 or 2
		var fadeImgCt=<?php print $fadeImgCt; ?>; //total available fading images for this page
		var fadeImgLoop=<?php print $fadeImgCt>1 && $fadeImgLoop?1:0; ?>; //whether or not to loop the animation
		var fadeImgPaused=<?php print $_SESSION['mediaDef']['callouts']['startPaused']??0; ?>; //whether or not the animation plays on mouse over or mouse out
		var fadeImgCallCt=0;
      var fadeImgAnimDir='<?php print $fadeImgAnimDir?$fadeImgAnimDir:'top'; //added for CSC, text animation left-right rather than top-bottom ?>';
     //var fadeImgLoadTime=0;
		var fadeImgLastSlideExtrasVisible=0;
		var fadeImgBtnAnimOpacity=.75;
		var fadeImgBtnAnimSpeed=150;
		var fadeImgBtnAnimDistance=2;
		var fadeImgTransitionStyle='<?php print $fadeImgTransitionStyle; ?>';
		var fadeImgAutoplay=<?php print $fadeImgAutoplay=='no'?0:1; ?>;
		var fadeImgStartPaused=<?php print $_SESSION['mediaDef']['callouts']['startPaused']??0; ?>;
		var fadeImgLoadingInt=0;
		var fadeImgLoadingWait=1400;
		var fadeImgTitleFixedContent=<?php print $titleFixedContent?1:0; ?>;
      var fadeImgFixedCTA=<?php print $ctaFixedContent?1:0; ?>;
      var fadeImgShowTitleDiv=<?php print $showTitleDiv?1:0; ?>;
      var fadeImgNoLinks=<?php print $fadeImgNoLinks?1:0; ?>;
      var fadeImgTitleShads=new Array(<?php print !$fadeImgTitleShadOpts?'':implode(',',$fadeImgTitleShadOpts); ?>);
		
		var fadeImgVideoLayout='';
		var fadeImgVideoLayoutPrev='';
		var fadeImgVideo=<?php print !empty($fadeImgVideo)?1:0; //whether or not this callout has a video to display ?>;
		var fadeImgVideoShowCopy=<?php print !empty($fadeImgVideoShowCopy)?1:0; //whether or callout text should be shown over a video (TLC rentals) ?>;
      var fadeImgVideoMobileOK=<?php print $fadeImgVideoMobileOK??0; //whether or not the video callout should also be used on mobile devices (TLC rentals) ?>;
		var fadeImgVideoDisplay=0;
		
		var fadeImgDivScrollTop=0;

      var fadeImgSubtitleAvail=<?php print empty($fadeImgNoSubtitle)?1:0; ?>;
      var fadeImgSubtitle2Avail=<?php print empty($fadeImgNoSubtitle2)?1:0; ?>;
		
		function calloutScrollDown(){
			scrollToNavAware("content-inner",900);
		}
		
		function fadeImgResizeUpdate(init){//console.log('fadeImgResizeUpdate');
	 		fadeImgDivScrollTop=$("#calloutFadeDivContainer").offset().top;
		 	fadeImgDivHeight=$("#calloutFadeDivContainer").height();
			if(fadeImgVideo){fadeImgMediaCheck(init);}
         else if(init){ //only start up the fading divs if no video AND this is the init call
            $('#calloutFadeDiv2').fadeOut(1,function(){
               //if a slide hash was sent, bring up the requested slide immediately
               goFadeImg='next';
               if(window.location.hash!=""){
                  winHash=window.location.hash.substr(1).split('.'); //alert(winHash);
                  if(winHash[0]=='slide' && $("#"+winHash[1]).length>0){goFadeImg=$("#"+winHash).val();}
               }
               switchFadeImage(goFadeImg,1,1,1);
            });
         }
		}
		
		function fadeImgMediaCheck(init){console.log('fadeImgMediaCheck, init: '+init); //fadeImgVideoMobileOK
			fadeImgVideoLayoutPrev=fadeImgVideoLayout;
			fadeImgVideoLayout=!fadeImgVideoMobileOK && (mobileOrTabletDevice==1 || window.matchMedia("(max-width:800px)").matches)?'hide':'show';
			fadeImgVideoDisplay=fadeImgVideoLayout=='show'?1:0;
			if(fadeImgVideoLayout!=fadeImgVideoLayoutPrev){//console.log('fadeImgVideoLayout: '+fadeImgVideoLayout+', fadeImgVideoLayoutPrev: '+fadeImgVideoLayoutPrev);
				if(fadeImgVideoLayout=='hide'){//console.log('fadeImgVideoLayout hide');
               $("#calloutFadeDivContainer").removeClass('calloutVideoDisplay');
					//fade out background video if loaded
					if($("#calloutFadeVideo").data('videoInit')==1){
						$("#calloutFadeVideo").data('videoLooping',0);
						$("#calloutFadeVideoMask").stop().css({opacity:1,display:'none'}).fadeIn(fadeImgDissolve,function(){$("#calloutFadeVideo")[0].src='';});
					}
               //8-2-25 TLC - if a single fixed title is set, check to see if that was for video purposes - if there is more than one title available for slides, switch to dynamic titles
               if(fadeImgTitleFixedContent==1){
                  imgTitleCt=0;
                  for(ii=1;ii<=fadeImgCt;ii++){
                     if($("#fadeImgTitle_"+ii).length>0 && $("#fadeImgTitle_"+ii).val()!=""){imgTitleCt++;}
                  }//console.log('title count: '+imgTitleCt);
                  if(imgTitleCt>1){fadeImgTitleFixedContent=0;}
               }
					if(fadeImgTitleFixedContent && !fadeImgVideoShowCopy){$(".calloutCopy").stop().css({opacity:0,display:'block'}).animate({'opacity':1},fadeImgDissolve);}
					if(!fadeImgVideoShowCopy){$("#calloutFadeDivContainer").addClass('calloutInitAnimate');} //calloutInitAnimate is added below if copy is always shown over video
					switchFadeImage('reset',1,0,init);
				}else if(fadeImgVideoLayout=='show'){//console.log('fadeImgVideoLayout show');
               if(fadeImgInt!=0){return;}//8-2-25 TLC - if a slideshow is already playing DO NOT attempt to start or restart the video
					//if(fadeImgInt!=0){clearInterval(fadeImgInt);} //clear the image fade interval if previously set
               $("#calloutFadeDivContainer").addClass('calloutVideoDisplay');
               //8-2-25 TLC - if there is static title content available for the video, show it - borrowing calloutFadeDiv code from fade cycle below
               if(fadeImgTitleFixedContent && fadeImgVideoShowCopy){
                  setTimeout(function(){
                     if($("#calloutFadeDivStaticText").length>0){$("#calloutFadeDivStaticText").addClass('calloutAnimate');}
                     else{$("#calloutFadeDiv1").addClass('calloutAnimate');}
                  },20);
                  $("#calloutFadeDiv1").stop().css({'opacity':1,'display':'none'}).fadeIn(fadeImgDissolve);
               }
					//if the video has not yet been loaded, do it here, otherwise reset the src below
					if($("#calloutFadeVideo").data('videoInit')!=1){//console.log('load video');
						$("#calloutFadeVideo").data('videoInit',1);
						//COMMENT OUT THIS oncanplay() SETUP IF IT CAUSES ISSUES - AND USE THE setTimout() BELOW INSTEAD
						//videoPlayDelayTimer=new Date().getTime()+animDelay;
						$("#calloutFadeVideo")[0].oncanplay=function(){//console.log('canplay'); //NOTE - oncanplay is called on each loop of the video 
							if($("#calloutFadeVideo").data('videoLooping')!=1){//console.log('setTimeout');
								$("#calloutFadeVideo")[0].pause();
								jsTimeout=10; //videoPlayDelayTimer-new Date().getTime(); if(jsTimeout<0){jsTimeout=1;}
								setTimeout(
									function(){if(fadeImgVideoLayout=='show'){ //check to make sure a source is available - will not be if viewport was changed from video show to hide BEFORE video started playing
										$("#calloutFadeVideo").data('videoLooping',1);
										$("#calloutFadeVideo")[0].play();
										$("#calloutFadeVideoMask").stop().animate({'opacity':0},fadeImgDissolve,function(){$(this).css('display','none');});
                              if(!fadeImgVideoShowCopy){//console.log('fade out');
                                 $("#calloutFadeDiv1, #calloutFadeDiv2").stop().animate({'opacity':0},fadeImgDissolve,function(){$(this).css('display','none');});
                              }
                              if(fadeImgTitleFixedContent && !fadeImgVideoShowCopy){$(".calloutCopy").stop().animate({'opacity':0},fadeImgDissolve,function(){$(this).css('display','none');});}
										if(!fadeImgVideoShowCopy){$("#calloutFadeDivContainer").removeClass('calloutInitAnimate');} //calloutInitAnimate is added below if copy is always shown over video
									}},
									jsTimeout
								);
							}
						}
						//const bkgdVideoVar = new BackgroundVideo('#calloutFadeVideo',{src:[''],parallax:{effect:2},preventContextMenu:1}); //add the video below for consistency for init and post-init operations
					}
					$("#calloutFadeVideo")[0].src=$("#calloutFadeVideo").attr('data-src'); //NOTE - the mask and bkgd fadeout will be triggered by the video oncanplay event set above
				}
			}
			if(fadeImgVideoShowCopy && init){$("#calloutFadeDivContainer").addClass('calloutInitAnimate');} //add calloutInitAnimate here if copy is always shown over video
		}
		
		function fadeImgLoadingAnim(animShow){
			//init setup
			if($("#calloutImgLoadingAnim").css('display')!='block'){$("#calloutImgLoadingAnim").css({'display':'block','opacity':0});}
			//animate opacity
			$("#calloutImgLoadingAnim").stop().animate({'opacity':(animShow==1?.9:0)},200);
		}
		
		function switchFadeImage(newImg,step,force,init){//console.log('switchFadeImage, newImg: '+newImg+', step: '+step+', force: '+force+', init: '+init);
			if(typeof newImg=='undefined' || newImg==0){newImg='next';}
			if(typeof step=='undefined' || step==0){step=1;}
			if(typeof init=='undefined'){init=0;}
			if(typeof force=='undefined'){force=0;}
			if(init==1){force=1;}
         if(newImg=='reset'){
            $('.calloutFadeImg').attr('src','<?php print $defImgSrc; ?>');
            fadeImgNum=0; newImg='next'; step=1;
         }
			//dont run animation if the callout is not visible
			wnScrollTop=$(window).scrollTop();
			if(!init && (wnScrollTop>fadeImgDivScrollTop+fadeImgDivHeight || wnScrollTop<fadeImgDivScrollTop-$(window).height())){ //console.log('no callout animate');
				return;
			}
			switch(step){
				case 'start':
				case 1:
					//return here if animations are currently paused
					if((pauseAnims==1 || fadeImgPaused==1) && force!=1){return;}
					//dont proceed if the image being called is already the displaying image
					if(newImg==fadeImgNum){return;}
					//clear the image fade interval
					clearInterval(fadeImgInt);
					//record the current (now previous) fade img number
					fadeImgPrevNum=fadeImgNum;
					//set the dispImg image value according to provided newImg value
					switch(newImg){
						case 'back': fadeImgNum--; break;
						case 'next': fadeImgNum++; break;
						default: fadeImgNum=newImg; break;
					}
					//now update the newImg if needed to accomodate looping - if the animation is NOT to loop, and is on the last slide, return here and end the animation
					if(fadeImgNum>fadeImgCt){if(fadeImgLoop==1){fadeImgNum=1;}else{return;}}
					if(fadeImgNum<=0){fadeImgNum=fadeImgCt;}
					//determine if we're working on first or second fade div
					fadeImgRef=(fadeImgRef==1?2:1); //console.log('fadeImgNum: '+fadeImgNum+', fadeImgRef: '+fadeImgRef);
					if(!fadeImgNoLinks){
						//load link data
						$("#calloutLink"+fadeImgRef).attr('href',$("#fadeImgLink_"+fadeImgNum).val()).attr('target',$("#fadeImgTarget_"+fadeImgNum).val());
					} 
               if(fadeImgShowTitleDiv){ //only show titling div if any titling is available
						//setup media play button if this is a media overlay
						$("#calloutPlayBtn"+fadeImgRef).attr('href',$("#fadeImgMediaOverlay_"+fadeImgNum).val()=='1'?$("#fadeImgLink_"+fadeImgNum).val():'#').css('display','none');
						
						if(!fadeImgFixedCTA){ //if ctaFixedContent is set, the link does not change from a preset string 
                     //setup button if available
                     $lnkBtnTitle=$("#fadeImgLinkTitle_"+fadeImgNum).val();
                     if($lnkBtnTitle==""){$("#calloutLinkBtn"+fadeImgRef).css('display','none');}
                     else{$("#calloutLinkBtn"+fadeImgRef).attr('href',$("#fadeImgLink_"+fadeImgNum).val()).attr('target',$("#fadeImgTarget_"+fadeImgNum).val()).css('display','inline-block').html($lnkBtnTitle);}
                  }
                  if(!fadeImgTitleFixedContent){ //if titleFixedContent is set, the title does not change from a preset string
							//load text
							$("#calloutTitle"+fadeImgRef).html($("#fadeImgTitle_"+fadeImgNum).val()).css('color',$("#fadeImgTitleColor_"+fadeImgNum).val());
							if(fadeImgSubtitleAvail){$("#calloutSubtitle"+fadeImgRef).html($("#fadeImgSubtitle_"+fadeImgNum).val()).css('color',$("#fadeImgSubtitleColor_"+fadeImgNum).val());}
							if(fadeImgSubtitle2Avail){$("#calloutSubtitle2"+fadeImgRef).html($("#fadeImgSubtitle2_"+fadeImgNum).val()).css('color',$("#fadeImgSubtitle2Color_"+fadeImgNum).val());}
							//L+H - check for preset title shadows
							for(i=0;i<fadeImgTitleShads.length;i++){
								$("#calloutTitle"+fadeImgRef).removeClass(fadeImgTitleShads[i]);
								if($("#fadeImgTitleShadow_"+fadeImgNum).length>0 && $("#fadeImgTitleShadow_"+fadeImgNum).val()==fadeImgTitleShads[i]){
									$("#calloutTitle"+fadeImgRef).addClass(fadeImgTitleShads[i]);
								}
							}
							//set text positioning
							cH=parseInt($("#fadeImgCopyH_"+fadeImgNum).val());
							cV=parseInt($("#fadeImgCopyV_"+fadeImgNum).val());
							if(cH!=0 && cV!=0){
								$("#calloutCopy"+fadeImgRef).css({'left':cH,'top':cV/*,'display':(init!=1?'block':'none')*/}); //display css value should already always be set regardless of positioning
							}
						}
               } // close fadeImgShowTitleDiv
					//show loading animation if taking too long to load
					fadeImgLoadingInt=setTimeout(function(){fadeImgLoadingAnim(1);},fadeImgLoadingWait);
					//set the new image URL variable, using mobile or desktop image version
					mobileWin=window.matchMedia("(max-width:800px)").matches?1:0;
					fadeImgSrc=$("#fadeImg"+(mobileWin?"Mobile":"")+"Url_"+fadeImgNum).val(); //console.log(fadeImgSrc);
					<?php if($fadeImgParallax){ //for parallax images, make sure the image tag used to load the images is not visible ?>
					$("#calloutFadeImg"+fadeImgRef).css({visibility:'hidden',position:'absolute',zIndex:-10,display:'none'});
					<?php }else{ ?>
					//update callout alt tag
					$("#calloutFadeImg"+fadeImgRef).attr('alt',$("#fadeImgAlt_"+fadeImgNum).val());//alert($("#calloutFadeImg"+fadeImgRef).attr('alt'));
					<?php } ?>
					//load the new image - once it is loaded, the onload will be triggered and move to the next step
					//NOTE - this longer image setup code is needed to prevent FireFox from prematurely assuming the image is loaded and proceeding with the animation - the former code below was having that problem (with load being added via .one())
					$("#calloutFadeImg"+fadeImgRef).stop()<?php /*if($fadeImgAutoSize){ ?>.css({'width':'100%','height':'auto'})<?php }*/ ?>;
					if($("#calloutFadeImg"+fadeImgRef).attr('src')==fadeImgSrc){
						switchFadeImage(0,2,force,init);
					}else{
						$("#calloutFadeImg"+fadeImgRef).off('load')
						.on("load",function(){<?php /*if($fadeImgAutoSize){ ?>$(this).css({'width':'100%','height':'auto'});<?php }*/ ?>switchFadeImage(0,2,force,init);}).attr('src',fadeImgSrc);
					}
				break;
				case 2:
					clearInterval(fadeImgInt);
					clearTimeout(fadeImgLoadingInt);
					fadeImgLoadingAnim(0);
				  /*###########################################################################################################################################################
					#### NOTE - trying to compensate for load time is just making a mess - the pause block needs to happen ONLY in the first step above, 
					#### whatever image is in process of loading MUST be allowed to fadeup, which means display delay MUST happen BEFORE calling a new image, not after 
					#### BUT we have to delay after loading if we want to compensat for load time.  However, when we do that restarting, switching images, etc. gets crazy
					#### see load compensation test version of this script for more reminders ####
					############################################################################################################################################################
					fadeImgCurTime = new Date().getTime(); elapsedTime=fadeImgCurTime-fadeImgLoadTime; //alert(fadeImgWait+','+elapsedTime);
					if(pauseAnims!=1 && fadeImgPaused!=1 && force!=1 && fadeImgWait>elapsedTime){
						extraWaitTime=fadeImgWait-elapsedTime;
						//alert('set new interval, extraWaitTime='+extraWaitTime);
						fadeImgInt=setInterval(function(){switchFadeImage(0,2);},extraWaitTime); return;
					}
					############################################################################################################################################################*/
					
					<?php if(count($cropOptions)>0){ //remove all crop options and add appropriate crop option CSS class to the current slide if any are available
						foreach($cropOptions as $cropOpt){ ?>
							$("#calloutFadeDiv"+fadeImgRef).removeClass("calloutCrop<?php print $cropOpt; ?>");
						<?php } ?>
						if($("#fadeImgCropOpt_"+fadeImgNum).val()!=''){$("#calloutFadeDiv"+fadeImgRef).addClass('calloutCrop'+$("#fadeImgCropOpt_"+fadeImgNum).val());}
					<?php } ?>
					
					//trigger any potential init animations needed for the callout container & content - setup for CavCom v2
					if(init){$("#calloutFadeDivContainer").addClass('calloutInitAnimate');}
					
					<?php if($fadeImgParallax){ //if this is a parallax callout system, load the current image into the parallax background for the enclosing callout div - using /_js/jquery/parallax-insource.js - setup for CavCom v2 
						$pxScale=isset($fadeImgParallaxScale)?$fadeImgParallaxScale:"''";
						$ovScale=isset($fadeImgOverlayScale)?$fadeImgOverlayScale:"''";
						$pxType=$fadeImgParallaxType?$fadeImgParallaxType:'relative';
						?>
                  //$(document).ready(function(){
                     prlxConfig("#calloutFadeDiv"+fadeImgRef,$("#calloutFadeImg"+fadeImgRef).attr('src'),<?php print $pxScale; ?>,parseInt($("#fadeImgCropHoriz_"+fadeImgNum).val()),parseInt($("#fadeImgCropVert_"+fadeImgNum).val()),'pxCalloutImg',0,'','<?php print $pxType; ?>',0,1);
                     if($("#fadeImgOverlayUrl_"+fadeImgNum).length>0 && $("#fadeImgOverlayUrl_"+fadeImgNum).val()!=''){//console.log($("#fadeImgOverlayUrl_"+fadeImgNum).val());
                        prlxConfig("#calloutFadeDiv"+fadeImgRef,$("#fadeImgOverlayUrl_"+fadeImgNum).val(),<?php print $ovScale; ?>,parseInt($("#fadeImgCropHoriz_"+fadeImgNum).val()),parseInt($("#fadeImgCropVert_"+fadeImgNum).val()),'pxCalloutImgOverlay',1,'','<?php print $pxType; ?>',0,1);
                        //$("#calloutFadeDiv"+fadeImgRef+" .pxCalloutImgOverlay").addClass('pxCalloutImgOverlayAnimate'); - CSS animations don't work well here since css is manipulated by parallax code,pxAltSize,prlxType,prlxIndex,prlxMobileForce
                        $("#calloutFadeDiv"+fadeImgRef+" .pxCalloutImgOverlay").delay(init?2100:850).animate({opacity:1},800); 
                     }
                  //});
					<?php } ?>

					//animate according to curTranStyle
					curTranStyle=<?php if($fadeImgDissolveMobile){ ?>$(window).width()<=599?'dissolve-inside':<?php } ?>fadeImgTransitionStyle;
					switch(curTranStyle){
						case 'css-animate':
                  case 'css-animate-inside': <?php # ADDED FOR CAVCOM ?>
                     //console.log('titleStatic: '+titleStatic);
							if(typeof cssBtnCustomStyle === "function"){cssBtnCustomStyle("#calloutFadeDiv"+fadeImgRef);}
                     //switch up content after container dissolve
                     setTimeout(function(){
                        $("#calloutFadeDiv"+(fadeImgRef==1?2:1)).removeClass('calloutAnimate'); 
                        $("#calloutFadeDiv"+fadeImgRef).addClass('calloutAnimate');
                        if(init && $("#calloutFadeDivStaticText").length>0){$("#calloutFadeDivStaticText").addClass('calloutAnimate');}
                     },init?20:fadeImgDissolve);
                     //dissolve main image containers
							$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':1,'display':'none'}).fadeIn(fadeImgDissolve);
							$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block'}).fadeOut(fadeImgDissolve);
							
                  break;
						case 'scroll-inside':
							//STYLE 3 - LEFT/RIGHT SCROLLING WITH TEXT INSIDE SCROLLING DIVS
							curImgWidth=init?0:$("#calloutFadeImg"+(fadeImgRef==1?2:1)).width();
							//curImgWidth=fadeImgPrevNum<fadeImgNum?-curImgWidth:curImgWidth;
							//curImgWidth=(fadeImgPrevNum<fadeImgNum && fadeImgNum==fadeImgCt)||(fadeImgPrevNum==fadeImgCt && fadeImgNum==1)?-curImgWidth:curImgWidth;
							curImgStartPos='pos';
							if(fadeImgPrevNum<fadeImgNum){curImgStartPos='neg';}
							if(fadeImgPrevNum==fadeImgCt && fadeImgNum==1){curImgStartPos='neg';} //continue forward scroll when moving from last slide to first
							if(fadeImgPrevNum==1 && fadeImgNum==fadeImgCt){curImgStartPos='pos';} //continue backward scroll when moving from first slide to last
							//if(curImgStartPos=='neg'){curImgWidth=-curImgWidth;} //modify the curImgWidth value if needed for starting anim positions
							//$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block','left':0}).animate({'opacity':0,'left':curImgWidth},fadeImgDissolve,'easeInOutQuart',function(){$(this).css('display','none');});
							//$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':0,'display':'block','left':-curImgWidth}).animate({'opacity':1,'left':0},fadeImgDissolve,'easeInOutQuart');
							if(init){
								$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':1,'display':'none'/*,'left':0*/}).fadeIn(fadeImgDissolve);
								$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block'/*,'left':0*/}).fadeOut(fadeImgDissolve);
							}else{
								$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block','left':'50%'}).animate({'opacity':0,'left':(curImgStartPos=='neg'?'-50%':'150%')},fadeImgDissolve,'easeInOutQuart',function(){$(this).css('display','none');});
								$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':0,'display':'block','left':(curImgStartPos=='neg'?'150%':'-50%')}).animate({'opacity':1,'left':'50%'},fadeImgDissolve,'easeInOutQuart');
							}
						break;
						case 'scroll-outside':
							//STYLE 4 - LEFT/RIGHT SCROLLING WITH TEXT OUTSIDE SCROLLING DIVS
							curImgWidth=init?0:$("#calloutFadeImg"+(fadeImgRef==1?2:1)).width();
							curImgWidth=fadeImgPrevNum>fadeImgNum?-curImgWidth:curImgWidth;
							//$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block','left':0}).animate({'opacity':0,'left':curImgWidth},fadeImgDissolve,'easeInOutQuart',function(){$(this).css('display','none');});
							//$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':0,'display':'block','left':-curImgWidth}).animate({'opacity':1,'left':0},fadeImgDissolve,'easeInOutQuart');
							$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block','left':'50%'}).animate({'opacity':0,'left':'150%'},fadeImgDissolve,'easeInOutQuart',function(){$(this).css('display','none');});
							$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':0,'display':'block','left':'-50%'}).animate({'opacity':1,'left':'50%'},fadeImgDissolve,'easeInOutQuart');
							<?php if(!$titleFixedContent){ //dont animate text if the title content is fixed ?>
							$("#calloutCopy"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block'}).fadeOut((fadeImgDissolve/2));
							$("#calloutCopy"+fadeImgRef).stop().css({'opacity':1,'display':'none'}).delay((fadeImgDissolve/2)).fadeIn((fadeImgDissolve/2));
							<?php } ?>
						break;
						case 'fade-outside':
							//STYLE 2 - DIP TO BLACK WITH TEXT OUTSIDE FADING DIVS
							$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block','left':0}).animate({'opacity':0,'left':25},(fadeImgDissolve/2),function(){$(this).css('display','none');});
							$("#calloutFadeDiv"+fadeImgRef).stop().delay((fadeImgDissolve/2)).css({'opacity':0,'display':'block','left':-25}).animate({'opacity':1,'left':0},(fadeImgDissolve/2));
							<?php if(!$titleFixedContent){ //dont animate text if the title content is fixed ?>
							$("#calloutCopy"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block'}).fadeOut((fadeImgDissolve/2));
							$("#calloutCopy"+fadeImgRef).stop().css({'opacity':1,'display':'none'}).delay((fadeImgDissolve/2)).fadeIn((fadeImgDissolve/2));
							<?php } ?>
						break;
						case 'dissolve-inside-multistep':
						case 'dissolve-outside-multistep':
						case 'dissolve-inside-multistep-right':
						case 'dissolve-outside-multistep-right':
							//CROSS-DISSOLVE IMAGES AND ANIMATE TEXT SEPARATELY - first setup text animations
							cTtl=$("#calloutTitle"+fadeImgRef).html()!='' && $("#calloutTitle"+fadeImgRef).html()!='&nbsp;'?1:0;
							cSubTtl=fadeImgSubtitleAvail && $("#calloutSubtitle"+fadeImgRef).html()!='' && $("#calloutSubtitle"+fadeImgRef).html()!='&nbsp;'?1:0;
							cSubTtl2=fadeImgSubtitle2Avail && $("#calloutSubtitle2"+fadeImgRef).html()!='' && $("#calloutSubtitle2"+fadeImgRef).html()!='&nbsp;'?1:0;
							cBtn=$("#fadeImgLinkTitle_"+fadeImgNum).val()!='' && $("#fadeImgLinkTitle_"+fadeImgNum).val()!='&nbsp;'?1:0;
							<?php if(!$titleFixedContent){ //dont animate text if the title content is fixed ?>
							//only run calloutCopy dissolve if there is any copy content for this slide
							if(cTtl || cSubTtl || cSubTtl2 || cBtn){
								if(isltIE9){$("#calloutCopy"+fadeImgRef).stop().css({'opacity':1,'display':'none'}).delay((fadeImgDissolve/2)).css({'display':'block'});}
								else{$("#calloutCopy"+fadeImgRef).stop().css({'opacity':1,'display':'none'}).delay((fadeImgDissolve/2)).fadeIn(fadeImgDissolve);}
								if(curTranStyle.indexOf('-right')==-1){
                           if(cTtl){$("#calloutTitle"+fadeImgRef).stop().css({'opacity':0,'display':'block','position':'relative','top':16}).delay(fadeImgDissolve).animate({top:0,opacity:1},fadeImgDissolve,'easeOutQuart');}
                           if(cSubTtl){$("#calloutSubtitle"+fadeImgRef).stop().css({'opacity':0,'display':'block','position':'relative','top':16}).delay(fadeImgDissolve+(fadeImgDissolve/2)).animate({top:0,opacity:1},fadeImgDissolve,'easeOutQuart');}
                           if(cSubTtl2){$("#calloutSubtitle2"+fadeImgRef).stop().css({'opacity':0,'display':'block','position':'relative','top':16}).delay(fadeImgDissolve+(fadeImgDissolve)).animate({top:0,opacity:1},fadeImgDissolve,'easeOutQuart');}
                           if(cBtn){$("#calloutLinkBtn"+fadeImgRef).stop().css({'opacity':0,'display':'inline-block','margin-bottom':-6}).delay(fadeImgDissolve+(fadeImgDissolve/2)).animate({opacity:1,'margin-bottom':10},fadeImgDissolve,'easeOutQuart');}
                        }else{
                           if(cTtl){$("#calloutTitle"+fadeImgRef).stop().css({'opacity':0,'display':'block','position':'relative','right':16}).delay(fadeImgDissolve).animate({right:0,opacity:1},fadeImgDissolve,'easeOutQuart');}
                           if(cSubTtl){$("#calloutSubtitle"+fadeImgRef).stop().css({'opacity':0,'display':'block','position':'relative','right':16}).delay(fadeImgDissolve+(fadeImgDissolve/2)).animate({right:0,opacity:1},fadeImgDissolve,'easeOutQuart');}
                           if(cSubTtl2){$("#calloutSubtitle2"+fadeImgRef).stop().css({'opacity':0,'display':'block','position':'relative','right':16}).delay(fadeImgDissolve+(fadeImgDissolve)).animate({right:0,opacity:1},fadeImgDissolve,'easeOutQuart');}
                           if(cBtn){$("#calloutLinkBtn"+fadeImgRef).stop().css({'opacity':0,'display':'inline-block','margin-bottom':-6}).delay(fadeImgDissolve+(fadeImgDissolve)).animate({opacity:1,'margin-bottom':10},fadeImgDissolve,'easeOutQuart');}
                        }
							}
							<?php } ?>
							//dissolve media play overlay if needed
							if($("#fadeImgMediaOverlay_"+fadeImgNum).val()=='1'){$("#calloutPlayBtn"+fadeImgRef).stop().css({'opacity':0,'display':'block'}).animate({opacity:1},fadeImgDissolve,'easeOutQuart');}
							//dissolve main image containers
							$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':1,'display':'none'/*,'left':0*/}).fadeIn(fadeImgDissolve);
							$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block'/*,'left':0*/}).fadeOut(fadeImgDissolve);
							<?php if(!$titleFixedContent){ //dont animate text if the title content is fixed ?>
							if(init!=1 && (curTranStyle=='dissolve-outside-multistep'||curTranStyle=='dissolve-outside-multistep-right') && (cTtl || cSubTtl || cSubTtl2 || cBtn)){$("#calloutCopy"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block'/*,'left':0*/}).fadeOut(fadeImgDissolve);}
							<?php } ?>
						break;
						case 'dissolve-inside':
						default:
							//STYLE 1 - CROSS-DISSOLVE WITH TEXT INSIDE DISOLVING DIVS
							$("#calloutFadeDiv"+fadeImgRef).stop().css({'opacity':1,'display':'none','left':0}).fadeIn(fadeImgDissolve/*,function(){switchFadeImage('next',1);}*/);
							$("#calloutFadeDiv"+(fadeImgRef==1?2:1)).stop().css({'opacity':1,'display':'block','left':0}).fadeOut(fadeImgDissolve);
						break;
					}
					//only setup new interval if callouts are set to autoplay
					if(fadeImgAutoplay==1&&$(".fadeImgURLs").length>1){fadeImgInt=setInterval(switchFadeImage,(fadeImgDissolve+fadeImgWait));}
					//fade up controls on init
					if(init){
                  if(typeof bkgdVideoLoadAfterHero!='undefined' && bkgdVideoLoadAfterHero==1){updateBkgdVideo(3);} // 11-21-25 TLC - once the first hero image is loaded, THEN load any content videos
               <?php if($fadeImgPrevNextBtns && $_SESSION['masterPrefs']['galleryLoop']!='no'/*&& $_SESSION['masterPrefs']['galleryControls']=='yes'*/){ ?>
						$("#calloutNavPrev").fadeIn(500);
						$("#calloutNavNext").fadeIn(500);
					<?php } if($fadeImgNav){ //control this via CSS now for better individual site control over animation timing and effect ?>
						//$("#calloutNav").css({'opacity':0,'visibility':'visible'}).animate({'opacity':1},500);
						$("#calloutNav").addClass('calloutNavLive');
					<?php } ?>
					}
					<?php if($fadeImgNav){ ?>
						//hilight new nav 
						$("#calloutNav").children().each(function(){$(this).removeClass('calloutNavDotLive');});
						$("#calloutNav"+fadeImgNum).addClass('calloutNavDotLive');
					<?php } if($fadeImgZoomOut){ ?>
						if($("#calloutFadeImg"+(fadeImgRef==1?2:1)).attr('src')!='' && $("#calloutFadeImg"+(fadeImgRef==1?2:1)).attr('src')!='/_images/shared/spacer.gif'){
							<?php if($fadeImgAutoSize){ ?>$("#calloutFadeImg"+(fadeImgRef==1?2:1)).css({'width':'100%','height':'auto'});<?php } ?>
							//add image zoom back transition
							$scale=.6;
							$w=$("#calloutFadeImg"+(fadeImgRef==1?2:1)).width();
							//$h=$("#calloutFadeImg"+(fadeImgRef==1?2:1)).height();
							$("#calloutFadeImg"+(fadeImgRef==1?2:1)).animate({
								width: $w*$scale,
								//height: $h*$scale,
								left: -((($w*$scale) - $w)/2),
								//top: -((($h*$scale) - $h)/2)
							}, fadeImgDissolve,'easeInQuad');
						}
					<?php } ?>
					if($("#fadeImgLookupURL_"+fadeImgNum).length>0){
						top.goPage(top.curURL+'#'+$("#fadeImgLookupURL_"+fadeImgNum).val());
					}
				break;
			}
		}
		
      <?php if(empty($fadeImgNoPause)){ //pause the image fader when the mouse is over the slideshow area unless prohibited ?>
         $("#calloutFadeDivInner").on("mouseenter",function(){
            fadeImgPaused=fadeImgStartPaused?0:1;
            if(fadeImgStartPaused && fadeImgAutoplay){clearInterval(fadeImgInt);switchFadeImage('next',1,1);}
         });
         $("#calloutFadeDivInner").on("mouseleave",function(){fadeImgPaused=fadeImgStartPaused?1:0;});
		<?php } ?> 
		
      <?php //if an ajax call, dont use the document ready function OR onload
      if($fAjax!=1){ if($fadeImgStartOnLoad){ ob_start(); }else{ ?>$(document).ready(function(){<?php } } ?>
			fadeImgResizeUpdate(1);
		<?php if($fAjax!=1){ if($fadeImgStartOnLoad){ $onLoadJS.="\n".ob_get_clean(); }else{ ?>});<?php } } ?>

      //recheck callout setup and animation whenever the screen is resized
      $(document).ready(function(){
         $(window).on("resize",function(){fadeImgResizeUpdate();});
      });
			
	</script>
<?php } ?>
<!--END CALLOUT FADER-->