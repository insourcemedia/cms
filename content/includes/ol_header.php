<?php 
header('Content-Type: text/html; charset=utf-8'); //setting character set in header helps speed up page load time 
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/datafetch.php"); //retrieve general data setup include
## CREATE ARRAYS OF CSS AND JS SCRIPTS THAT ARE REQUIRED FOR EVERY PAGE OF THE CURRENT SITE - THESE SHOULD NOT INCLUDE ANY FILES WHICH ARE REQUIRED ONLY ON CERTAIN PAGES ##	
$fLoads=array(
	'js-overlay'=>array('time'=>0,'type'=>'text/css; charset: UTF-8','files'=>array()),
	'css-overlay'=>array('time'=>0,'type'=>'text/css; charset: UTF-8','files'=>array())
); 
//array for header css files
$fLoads['css-overlay']['files']=!empty(accessData('overlay-css'))?accessData('overlay-css'):array(
	'/_css/standard.css',
	'/_css/_content.css', 						
	'/_css/_layout.css', 	
	'/_css/thread.css',
	'/_css/form.css',
	'/_css/overlay.css',
	'/_css/_media.css'		
);
//array for header js files
$fLoads['js-overlay']['files']=!empty(accessData('overlay-js'))?accessData('overlay-js'):array(
	#"/_js/jquery/jquery-1.12.4.min.js",
	#"/_js/jquery/jquery.easing.1.3.js",	
   "/_js/jquery/jquery-3.5.1.min.js",
   "/_js/jquery/jquery.easing.1.4.1.js",
	"/_js/validator.js",				
	"/_js/shared.js",			
	"/_js/shared2.js",
	"/_js/site.js"
);

//add remote OR local webfonts - configured via _setup.php
$pgMetaData=pgMetaDataSetup(); //setup metatag data
	
//determine the most recent date a file was modified in each file load group, and use that modification date as the filename to fetch
foreach($fLoads as $fType=>$fData){
	foreach($fData['files'] as $file){if(@filemtime($_SERVER['DOCUMENT_ROOT'].$file)>$fLoads[$fType]['time']){$fLoads[$fType]['time']=filemtime($_SERVER['DOCUMENT_ROOT'].$file);}}
}

//check for remote fonts here so if font loader script it used it can be added to the fLoad before session population, and fontload js will be added to headHTML global for insertion below - 2/29/24
$fontLinks=webfontHeaderSetup($fLoads,'overlay',0); 

//move all of the fLoad data into session for use by the _file_loader.php script
$_SESSION['fLoads']=$fLoads;	

?>
<!DOCTYPE HTML>
<html lang="en" xmlns:fb="http://ogp.me/ns/fb#">
<head>
	<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<?php #if($contentBlocks){print @$contentBlocks['head-open']['text'];} #if($pgMetaData){print $pgMetaData['include_head_open'];} ?>
	<?php if($pgMetaData['title']){ ?><title><?php print $pgMetaData['title']; ?></title><?php } ?>
	<?php /*if($pgMetaData['keywords']){ ?><meta name="keywords" content="<?php print $pgMetaData['keywords']; ?>" /><?php }*/ ?>
	<?php if($pgMetaData['description']){ ?><meta name="description" content="<?php print $pgMetaData['description']; ?>" /><?php } ?>
   <?php print $fontLinks; //add remote OR local webfonts as high in the loading order as possible - configured via _setup.php - include BEFORE local css loading - 2/27/24 ?>
	<!--overlay standard css-->
	<link href="/fileloader_css-overlay_<?php print $fLoads['css-overlay']['time'].'_'.count($fLoads['css-overlay']['files']); ?>" rel="stylesheet" type="text/css" />
   <?php print accessData('includes-overlay-css-variable'); //page or area specific css - NFI ?>
	<?php if(accessData('isIE<10')){print /*<!--[if lt IE 10]>*/'<link rel="stylesheet" type="text/css" media="all" href="/_css/ie.css"/>'/*<![endif]-->*/;} //include extra CSS styles for Internet Explorer 9 or older ?>
	<?php if(isMobileDevice('',1) && file_exists($_SERVER['DOCUMENT_ROOT'].'/_css/_mobile_alts.css')){print '<link href="/_css/_mobile_alts.css" rel="stylesheet" type="text/css" />';} //load CSS alts that are meant for mobile touch devices only ?>
	<?php if($_SESSION['altBaseFontSize']){print '<style type="text/css">body{font-size:'.intval($_SESSION['altBaseFontSize']).'px;}</style>';} //if a dynamic fontsize change has been set by the user, apply it here ?>
	<?php if(isMobileDevice('',1) && !accessData('mobileDisableZoom')){print '<style type="text/css">select,textarea,input{font-size:16px!important;}</style>';} //if this is a phone or tablet, force inputs to 16px to prevent the auto-zoom on input focus ?>
	<!--overlay standard javascript-->
	<script type="text/javascript">var isOverlay=1;</script>
	<?php print sharedJSvars(); //retrieve standard JS setup variables from shared_lib.php ?>
	<script type="text/javascript" src="/fileloader_js-overlay_<?php print $fLoads['js-overlay']['time'].'_'.count($fLoads['js-overlay']['files']); ?>"></script>
   <?php print accessData('includes-overlay-js-head-variable'); //page or area specific js ?>
	<?php if(!empty($headHTML)){print $headHTML;} //output any additional header HTML AFTER header js load - webFontHeaderSetup may also add to this if webfontLoader is being used - 2/27/24 ?>
	<script type="text/javascript">
	//fade in the overlay content once its ready for display
	window.onload=function(){$("#olContentDiv").fadeIn(250);}
	</script>
	<?php #if($contentBlocks){print @$contentBlocks['head-close']['text'];} if($pgMetaData){print $pgMetaData['include_head_close'];} ?>
</head>
<body id="overlayBody">
	<?php #if($contentBlocks){print @$contentBlocks['body-open']['text'];} if($pgMetaData){print $pgMetaData['include_body_open'];} ?>
	<?php 
   if(accessData("liveSite")||accessData("loadTracking")||!empty($reqVars['gdpr'])){ //5-23-24 added loadTracking to force loading on dev site to avoid dataLayer missing issues - DBH
      if(!empty($_SESSION['masterPrefs']['gaCode'])){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/ga.php');} //include google analytics tracking if the site is live
      if(!empty($_SESSION['masterPrefs']['gmCode'])){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/ga_remarketing.php');} //added for zubaz.com - https://support.google.com/adwords/answer/3103357
      if(!empty($_SESSION['masterPrefs']['fbCode'])){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/fb_pixel.php');} //added for zubaz.com - https://www.facebook.com/business/help/218844828315224
   }
   ?>
   <!--end shared header-->
   <div id="olContentDiv" style="padding:<?php print $bodyMargin??15; ?>px;display:none;">