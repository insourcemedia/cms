<?php ## STANDARD HEADER SETUP - CMS v3 ##
header('Content-Type: text/html; charset=utf-8'); //setting character set in header helps speed up page load time 
## 7-24-24 - some of these headers are setup globally in WHM > Apache Configuration > Include Editor > Pre Main Include ##
if($_SERVER['HTTPS']){header('strict-transport-security: max-age=31536000');} #; includeSubdomains //1-27-21 - make sure ALL URLs for this site are ONLY accessible via https - https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Strict-Transport-Security
header("X-Frame-Options: SAMEORIGIN"); //1-27-21 - dont allow this site to be rendered in an iFrame - https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/X-Frame-Options
header("X-Content-Type-Options: nosniff"); //1-27-21 - dont allow mime type sniffing - https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/X-Content-Type-Options
header('Referrer-Policy: no-referrer-when-downgrade'); //7-4-22 - dont send referrer data when following a link from https to http
header("X-XSS-Protection: 1; mode=block"); //1-27-21 - help prevent XSS attacks - largely replaced by CSP - https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/X-XSS-Protection
## https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP - Content Security Policy - SETTING THIS UP HAS IMPLICATIONS FOR INLINE JAVASCRIPT/JQUERY AND CSS RENDERING - https://content-security-policy.com/examples/

print accessData('includes-init'); //1-9-24 add any extra pre HTML output processing code - CavCom headers

require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/datafetch.php"); //retrieve general data setup include
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/navsetup.php"); //retrieve navigation setup include

if($reqVars['clearAlertInt']){unset($_COOKIE["siteAlertIntCookie"]);setcookie('siteAlertIntCookie','',time()-3600,'/');} //cookie based alert overlay timing - setup for MAS - 6/29/18 - UPDATED 4/15/20
if($_SESSION['masterPrefs']['siteAlertInt'] && $_SESSION['masterPrefs']['siteAlertInt']!='none' && !$_COOKIE['siteAlertInt']){setcookie('siteAlertIntCookie',time(),time()+(intval($_SESSION['masterPrefs']['siteAlertInt'])*360),'/');$siteAlertIntCookieSet=1;}

//setup general page and area indicators
if(!isset($page)){$page="";}
if(!isset($area)){$area="";}
if(!empty($fID)){$area='forms';} //$fID value indicates we're on a form page
$homePg=$pData['homePg'];//||((!$area||$area=='home') && $page=='home')?1:0; //homepage indicator variable
$formPg=$area=='forms'||$GLOBALS['formPg']==1?1:0; //form page indicator variable
$blogPg=strpos($page,'blog')!==false?1:0; //variable indicating whether or not we're on a blog page
$newsPg=strpos($page,'news')!==false?1:0; //variable indicating whether or not we're on a news page
$enewsPg=$page=='enewsletters'?1:0; //variable indicating whether or not we're on an enewsletter page
$shopPg=strpos($_SERVER['REQUEST_URI'],'/estore')!==false && $page!='estore-storefinder' && $page!='estore-item-review'?1:0; //variable indicating whether or not we're on a store page 
$shopDetailPg=$sItem?1:0; //variable indicating whether or not we're on a store item detail page
$shopCatPg=$shopPg&&!$shopDetailPg&&$c&&$c!='all'?1:0; //variable indicating whether or not we're on a store category page
$shopCheckoutPg=$page!='estore' && strpos($page,'estore')!==false && strpos('estore-review estore-billing estore-shipping estore-cart estore-complete estore-ppcheckout',$page)!==false?1:0; //variable indicating store checkout pages
$pgOverlay=!empty($pData['overlay'])?1:0;
$pgSingle=!empty($pData['pageOrder']) && $pData['pageOrder']=='STAND ALONE'?1:0;
if(accessData('structure','trackPageDepth')){
   $pgDepth=count(processOrderPos($pData['pageOrder'],'decode',2,0)); 
   $pgIsParent=pageChildCt($pData)>0?1:0;
   $pgIsSub=!$pData['homePg']&&!$pgIsParent?1:0;
} 

$pgMetaData=pgMetaDataSetup(); //setup metatag data - SEE REDEEMER SITE FOR SETUP OF CUSTOM METADATA - using setupSharingGlobals() custom function in site-functions.php

## CREATE ARRAYS OF CSS AND JS SCRIPTS THAT ARE REQUIRED FOR EVERY PAGE OF THE CURRENT SITE - THESE SHOULD NOT INCLUDE ANY FILES WHICH ARE REQUIRED ONLY ON CERTAIN PAGES ##	
$fLoads=array(
	'js-head'=>array('time'=>0,'type'=>'text/javascript; charset: UTF-8','files'=>array()),
	'js-foot'=>array('time'=>0,'type'=>'text/javascript; charset: UTF-8','files'=>array()),
	'js-asyc'=>array('time'=>0,'type'=>'text/javascript; charset: UTF-8','files'=>array()),
	'css-head'=>array('time'=>0,'type'=>'text/css; charset: UTF-8','files'=>array()),
	'css-foot'=>array('time'=>0,'type'=>'text/css; charset: UTF-8','files'=>array())
); 
//array for header css files
$fLoads['css-head']['files']=accessData('includes-css-head');
//array for header js files
$fLoads['js-head']['files']=accessData('includes-js-head');
//array for footer js files
$fLoads['js-foot']['files']=accessData('includes-js-foot');

//add account css and js if user accounts are in use
if(accessData('accountsActive')){
	$fLoads['css-head']['files'][]="/_css/account.css"; 
	$fLoads['js-foot']['files'][]="/_js/account.js";
}
	
//add estore css and js if this is an ecommerce site
if(accessData('estoreActive')){
	//load the alternate estore CSS file if requested
	$fLoads['css-head']['files'][]="/_css/estore".(accessData('estoreCssTemplate')?'-'.accessData('estoreCssTemplate'):'').".css";
	$fLoads['js-foot']['files'][]="/_js/estore.js";
	#Cloud Zoom for shop image zoom previews if requested
	if(accessData('estoreSetup','showItemCloudZoom')){
		$fLoads['css-head']['files'][]="/_js/jquery/cloud-zoom/cloud-zoom.css";
		$fLoads['js-foot']['files'][]="/_js/jquery/cloud-zoom/cloud-zoom.1.0.2.chris.js"; 
	}
}

//_media.css MUST come last, since it may modify any of the site css setup above
$fLoads['css-head']['files'][]='/_css/_media.css';

//determine the most recent date a file was modified in each file load group, and use that modification date as the filename to fetch
foreach($fLoads as $fType=>$fData){
	foreach($fData['files'] as $file){if(filemtime($_SERVER['DOCUMENT_ROOT'].$file)>$fLoads[$fType]['time']){$fLoads[$fType]['time']=filemtime($_SERVER['DOCUMENT_ROOT'].$file);}}
}
//check for remote fonts here so if font loader script it used it can be added to the fLoad before session population, and fontload js will be added to headHTML global for insertion below - 2/29/24
$fontLinks=webfontHeaderSetup($fLoads,'head',1); 

//move all of the fLoad data into session for use by the _file_loader.php script
$_SESSION['fLoads']=$fLoads;

## OUTPUT HEADER HTML ##
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
   <?php
   if($contentBlocks){print $contentBlocks['head-open']['text'];}
   if(accessData('GDPR')){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_plugins/GDPR.php");} //4-23-24 SMEI - always include GDPR plugin here if used for this site (rather than in footer.php)
   if(accessData("liveSite")||accessData("loadTracking")||!empty($reqVars['gdpr'])||!empty($reqVars['gdpr-reset'])){ //5-23-24 added loadTracking to force loading on dev site to avoid dataLayer missing issues - DBH
      if(!empty($_SESSION['masterPrefs']['gaCode'])){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/ga.php');} //include google analytics tracking if the site is live
      if(!empty($_SESSION['masterPrefs']['gmCode'])){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/ga_remarketing.php');} //added for zubaz.com - https://support.google.com/adwords/answer/3103357
      if(!empty($_SESSION['masterPrefs']['fbCode'])||!empty(accessData('fbStoreTracking'))){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/fb_pixel.php');} //8-27-26 udated for NJ / added for zubaz.com - https://www.facebook.com/business/help/218844828315224
   }
   if(accessData('googleStructuredData')){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/ga_structured_data.php');} //5-10-21 CAVCOM - include Google structured data if requested 
   ?>
	<meta name="viewport" content="<?php print !empty(accessData('customViewportMetaTag'))?accessData('customViewportMetaTag'):'width=device-width, initial-scale=1.0'.(accessData('mobileDisableZoom')?', user-scalable=no':''); ?>" />
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
   <?php print accessData('includes-metatags'); //custom metatags ?>
	<meta name="robots" content="<?php print $pData['noSitemap']||($rData&&$rData['noSitemap'])||($pData['pageOrder']=='STAND ALONE'&&$_SESSION['masterPrefs']['standAloneInSitemap']!='yes')?'noindex':'index, follow'; ?>" />
	<?php if($pgMetaData['title']){ ?><title><?php print $pgMetaData['title']; ?></title><?php } ?>
	<?php if($pgMetaData['description']){ ?><meta name="description" content="<?php print $pgMetaData['description']; ?>" /><?php } ?>
	<?php if($pgMetaData['image']){ ?><link href="<?php print $pgMetaData['image']; ?>" rel="image_src" /><?php } #image_src link is used by social media sharing links ?>
	<?php if($pgMetaData['preloadImg']){ ?><link rel="preload" fetchpriority="high" as="image" href="<?php print $pgMetaData['preloadImg']; ?>" type="image/<?php print removeExt($pgMetaData['preloadImg'],0,1); ?>"><?php } ?>
	<?php if($pgMetaData['canonical']||$homePg){ ?><link rel="canonical" href="<?php print $homePg?$curURLNoVars:$pgMetaData['canonical']; ?>" /><?php }
   $fbOgURL=$curURLNoVars; //setup facebook sharing metatags ?>
	<meta property="og:url" content="<?php print $fbOgURL; ?>" />
	<meta property="og:type" content="website" />
	<meta property="og:title" content="<?php print str_replace('"','',str_replace($_SESSION['masterPrefs']['siteTitle'].' | ','',str_replace(' | '.$_SESSION['masterPrefs']['siteTitle'],'',$pgMetaData['title']))); //page title only for facebook sharing - no prefix or suffix ?>" />
	<meta property="og:description" content="<?php print $pgMetaData['description']; ?>" />
	<?php if($pgMetaData['image']){ //TO MAKE SURE FACEBOOK SHARES YOUR IMAGE: https://developers.facebook.com/docs/sharing/best-practices/#precaching
		$imgLocalPath=explode(siteHostURL(),$pgMetaData['image']);
		if($metaImgProps=getimagesize($_SERVER['DOCUMENT_ROOT'].$imgLocalPath[1])){ //will be false if image could not be accessed ?>
		<meta property="og:image" content="<?php print $pgMetaData['image']; ?>" />
		<meta property="og:image:width" content="<?php print $metaImgProps[0]; ?>" />
		<meta property="og:image:height" content="<?php print $metaImgProps[1]; ?>" />
	<?php }} if(accessData("facebookAppID")){ //add facebook comments app ID metatag ?>
		<meta property="fb:app_id" content="<?php print accessData("facebookAppID"); ?>" />
	<?php } if(accessData('fbAppAdminIDs')){ //add facebook comments admins metatag(s) 
		$fbAdmins=explode(',',accessData('fbAppAdminIDs')); foreach($fbAdmins as $fbAdmin){ ?><meta property="fb:admins" content="<?php print trim($fbAdmin); ?>" /><?php }
	} 
	print $fontLinks; //add remote OR local webfonts as high in the loading order as possible - configured via _setup.php - include BEFORE local css loading - 2/27/24
	//include a link to the rss feed for this page if required
	if($rssLinks){print $rssLinks[1]."\n";}
   //allow an alternate favicon prefix - NFI/DOCC
	$faviconPrefix=!empty(accessData('faviconPrefix'))?accessData('faviconPrefix'):'favicon';
	//include multi-resolution favicon.ico on site root and add links to alternate favicons ?>
	<link rel="icon" sizes="32x32" href="/favicons/<?php print $faviconPrefix; ?>-32.png">
	<link rel="icon" sizes="48x48" href="/favicons/<?php print $faviconPrefix; ?>-48.png">
	<link rel="apple-touch-icon" sizes="57x57" href="/favicons/<?php print $faviconPrefix; ?>-57.png">
	<link rel="apple-touch-icon" sizes="114x114" href="/favicons/<?php print $faviconPrefix; ?>-114.png">
	<link rel="apple-touch-icon" sizes="120x120" href="/favicons/<?php print $faviconPrefix; ?>-120.png">
	<link rel="apple-touch-icon" sizes="152x152" href="/favicons/<?php print $faviconPrefix; ?>-152.png">
	<meta name="msapplication-TileColor" content="#FFFFFF">
	<meta name="msapplication-TileImage" content="/favicons/<?php print $faviconPrefix; ?>-144.png">
	<?php 
	//Apple iOS metatags -> https://developer.apple.com/library/safari/documentation/AppleApplications/Reference/SafariHTMLRef/Articles/MetaTags.html
	#<meta name="apple-mobile-web-app-capable" content="yes">
	#<meta name="apple-mobile-web-app-status-bar-style" content="black">
	#<meta name="format-detection" content="telephone=no">
	//progressive web app manifest for mobile app-like functionality -> https://developers.google.com/web/progressive-web-apps/checklist
	#<link rel="manifest" href="/manifest.json"> 
	?>
   <?php  ?>
	<!--header standard css-->
	<link href="/fileloader_css-head_<?php print $fLoads['css-head']['time'].'_'.count($fLoads['css-head']['files']); ?>.css" rel="stylesheet" type="text/css" />
   <?php print accessData('includes-css-variable'); //page or area specific css - NFI ?>
	<?php if(accessData('isIE<10')){print /*<!--[if lt IE 10]>*/'<link rel="stylesheet" type="text/css" media="all" href="/_css/ie.css"/>'/*<![endif]-->*/;} //include extra CSS styles for Internet Explorer 9 or older ?>
	<?php if(isMobileDevice('',1) && file_exists($_SERVER['DOCUMENT_ROOT'].'/_css/_mobile_alts.css')){print '<link href="/_css/_mobile_alts.css" rel="stylesheet" type="text/css" />';} //load CSS alts that are meant for mobile touch devices only ?>
   <?php if($_SESSION['altBaseFontSize']){print '<style type="text/css">body{font-size:'.intval($_SESSION['altBaseFontSize']).'px;}</style>';} //if a dynamic fontsize change has been set by the user, apply it here after all CSS has loaded above ?>
	<?php if(isMobileDevice('',1) && !accessData('mobileDisableZoom')){print '<style type="text/css">select,textarea,input{font-size:16px!important;}</style>';} //if this is a phone or tablet, force inputs to 16px to prevent the auto-zoom on input focus ?>
   <!--header standard javascript-->
   <?php print sharedJSvars(); //retrieve standard JS setup variables from shared_lib.php ?>
	<?php if($fLoads['js-head']['files']){ ?><script src="/fileloader_js-head_<?php print $fLoads['js-head']['time'].'_'.count($fLoads['js-head']['files']); ?>.js"></script><?php } ?>
   <?php print accessData('includes-js-head-variable'); //page or area specific js ?>
	<?php if(!empty($headHTML)){print $headHTML;} //output any additional header HTML AFTER header js load - webFontHeaderSetup may also add to this if webfontLoader is being used - 2/27/24 ?>
   <!--header page conditional css and javascript-->
	<?php 
   if(empty($_SESSION['sitePanels']['_form_setup']['allFormCodeInSetup'])){ //12-7-26 NOPAIN - add option to skip this code checking if all extra form code on this site is added via the _setup includes
      if($formPg||(!empty($aPage)?$aPage:$page)=='calendar'||!empty($GLOBALS['calendarWidget'])||!empty($_SESSION['sitePanels']['_form_setup']['showOverlay'])){ #include extra css and jquery ui elements on form & calendar pages (both use the ui date picker) ?>
         <link href="/_js/jquery/jquery-ui/css/custom-gray/jquery-ui-1.9.2.cal-fixed-size.css" rel="stylesheet" type="text/css" />
         <script src="/_js/jquery/jquery-ui/jquery-ui-cal-only-1.12.1-jquery.3.5.min.js"></script>
      <?php } //close calendar code tags
      if(($formPg&&accessData('formBuilderAllowDragDropUpload'))||!empty($loadDragDropUpload)){ //include drag and drop upload scripts if needed for form builder ## FILE ORDER IS IMPORTANT HERE ## 
         if(accessData('formBuilderUploadPreviewThumbs')){ //only add these scripts if showing preview thumbnails for form uploads ?>
            <script src="/_js/jquery/jquery-file-upload-10/js/canvas-to-blob.min.js"></script>
            <script src="/_js/jquery/jquery-file-upload-10/js/load-image.all.min.js"></script>
         <?php } ?>
            <script src="/_js/jquery/jquery-file-upload-10/js/vendor/jquery.ui.widget.js"></script>
            <script src="/_js/jquery/jquery-file-upload-10/js/jquery.iframe-transport.js"></script>
            <script src="/_js/jquery/jquery-file-upload-10/js/jquery.fileupload.js"></script>
            <script src="/_js/multiFileUploader.js"></script>
         <?php if(accessData('formBuilderUploadPreviewThumbs')){ //only add these scripts if showing preview thumbnails for form uploads ?>
         <script src="/_js/jquery/jquery-file-upload-10/js/jquery.fileupload-process.js"></script>
         <script src="/_js/jquery/jquery-file-upload-10/js/jquery.fileupload-image.js"></script>
      <?php }
      } //close form drag/drop setup 
   } //close all form extra code in _setup includes ?>
	<script>
		//variable to indicate to included javascripts that the standard header JS variables are available and set (shared.js sees this - added set footer)
		var headerJSloaded=1; 
		//reset javascript page navigation/hash elements
		var hashVal=0; var openItem=0; var openItemSub=0; var openItemNeverClose=0; var alwaysSkipGoPage=0; var pauseAnims=0; var fadeImgCt=0; var calloutCt=0; var qlCount=0;
		//variables to control possible autoscroll requests
		var initAutoScrollTarget="<?php print $page!='home' && $_SESSION['masterPrefs']['headerAutoscroll']=='yes'?'content-inner':''; ?>"; //autoscroll target ID - set default if sitewide scroll is required in master prefs
		var initAutoScrollThreshold=.5; //proportional distance from window top beyond which auto scroll is triggered
		var initAutoScrollMobileOnly=1; //whether or not only mobile sites use the autoscroll
		//variable used to determine slide pause for dynamically loaded galleries
		var gSlidePause=<?php print ($_SESSION['masterPrefs']['galleryPause']?$_SESSION['masterPrefs']['galleryPause']:4); ?>;
		//variable to indicate Cufon use
		var cufonUsed=typeof Cufon!='undefined'?1:0;
		//variable to indicate jScrollPane use
		var jScrollPaneUsed=<?php print accessData('useJScrollPane') && !isMobileDevice()?1:0; ?>;
		//reload this page if account login happens here (per-page checkbox in page setup control panel OR globally set in _setup.php)
		var loginReload=<?php print $pData['loginReload'] || $shopCheckoutPg || accessData('acctLoginReloadReq')?1:0; ?>;
		//whether or not we want user account overlays to always require https on this site
		var acctHttps=<?php print $_SESSION['masterPrefs']['acctReqHttps']?1:0; ?>;
		//whether or not a user is currently logged in
		var acctActive=<?php print $_SESSION['usract']['id']?1:0; ?>;
		//whether or not online transactions involve user accounts
		var txnUsrAccts=<?php print accessData('txnUserAccts')?1:0; ?>;
		//whether or not online transactions user accounts are setup after checkout is complete - 1-3-24 DBH
		var txnUsrAcctsPostPurchase=<?php print accessData('txnUserAccts') && accessData('accountCheckPostPurchase')?1:0; ?>;
		//whether or not online transactions involving user accounts should be checked for duplicate purchases
		var txnUsrDupCheck=<?php print accessData('accountEstoreItemDupCheck')?1:0; ?>;
		//https page
		var httpsPg=<?php print $_SERVER['HTTPS']?1:0; ?>;
		//record current URL and area
		var curHost="<?php print removeWWW($_SERVER['HTTP_HOST']); ?>";
		var curURL="<?php print $curURL; ?>";
		var curURLNoVars="<?php print $curURLNoVars; ?>";
		var curArea="<?php print $area; ?>";
		var curPage="<?php print $page; ?>";
		var isHomepage=<?php print !$area&&$page=='home'?1:0; ?>;
		var isFormPg=<?php print !empty($fID)?1:0; ?>;
		var responsiveSite=<?php print accessData('responsiveSite')?1:0; ?>;
		<?php if(!empty($headerJS)){print $headerJS;} //add any header javascript created by enclosing script pages ?>
	</script>
	<?php 
	if($contentBlocks){print $contentBlocks['head-close']['text'];} 
   if($pgMetaData){print $pgMetaData['include_head_close'];} 
	#error_log('area='.$area.', page='.$page);  error_log('pID: '.$pID); ?>
</head>
<body class="page_<?php print $page.' area_'.str_replace('/','_',$area).(!empty($pData['parallaxPg'])?' page-parallax':'').(!empty($rData)?' item-page':'').(!empty($mediaEmbedPg)?' media-embed-page':'').(isMobileDevice()?' is-mobile-device':' non-mobile').(!empty($pData['bodyClass'])?' '.$pData['bodyClass']:''); ?>">
	<?php if($contentBlocks){print $contentBlocks['body-open']['text'];} 
   if($pgMetaData){print $pgMetaData['include_body_open'];}
	if(accessData("facebookAppID")){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/fb_sdk.php');} //connect to facebook javascript SDK - https://developers.facebook.com ?>
   <a id="top"></a>
    <noscript><div id="jsWarnDiv" style="text-align:center;">PLEASE NOTE: You must <a href="http://enable-javascript.com" target="_blank">enable JavaScript</a> to view all of the content on this site.</div></noscript>
    <?php if(accessData('isIE') && accessData('isIE<9') && !accessData('isEdge')){ //minimum IE version check  - IE 9 or greater required ?>
    	<div id="jsWarnDiv" style="text-align:center;">PLEASE NOTE: Your version of Internet Explorer is not supported by this website.
        <div style="margin-top:10px;"><a href="https://www.microsoft.com/en-us/edge" class="cssBtn1">Upgrade to Microsoft Edge</a></div>
		</div>
    <?php } 
    //standardized page fade options
    if(empty(accessData('pageFadeOption')) || !empty($noPageFade) || ($shopCheckoutPg && $page!='estore-cart') || (!empty($_SESSION['masterPrefs']['noPageFade']) && $_SESSION['masterPrefs']['noPageFade']=='yes')){
      print '<script>var disablePageFade=1;</script>';
   }else{
      print '<div id="fade-block"></div>';
      if(!empty($_SESSION['masterPrefs']['pageFadeSpeed'])){print '<script>var pageFadeSpeed='.intval($_SESSION['masterPrefs']['pageFadeSpeed']).';</script>';}
	}?>
   <!--hidden div to adjust form completion autoscroll target-->
	<div id="pFormScrollTopMargin"></div>
    <!--hidden div for overlay top placement-->
	<div id="overlay-top-margin"></div>
    <!--END STANDARD HEADER-->
    
    