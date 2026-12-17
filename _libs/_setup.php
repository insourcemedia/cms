<?php
#################################################################
#### Copyright 2024 InsourceMedia, Inc., all rights reserved ####
#################################################################

//startup the session if needed
if(!session_id()){@session_start();} 
//bring in standard shared library - DONT use document root - this script is occasionally called from the command line, where no doc root value is available
#require_once((!@$_SERVER['DOCUMENT_ROOT']?"shared_lib.php":$_SERVER['DOCUMENT_ROOT']."/_libs/shared_lib.php"));
$setupPath=dirname(__FILE__).'/';
require_once($setupPath."shared_lib.php");
//setup subdomain global
$GLOBALS['subDomain']=explode('.',$_SERVER['HTTP_HOST']??''); if($GLOBALS['subDomain'][0]=='www'){array_shift($GLOBALS['subDomain']);}
//if the _setup_enc file exists, require it here - otherwise setup a dummy accessDataEnc() function in case any code below attempts to request data from the missing setup_enc file
#if(file_exists($_SERVER['DOCUMENT_ROOT'].'/_libs/_setup_enc.php')){require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/_setup_enc.php');}else{function accessDataEnc(){return '';}}
if(file_exists($setupPath.'_setup_enc.php')){require_once($setupPath.'_setup_enc.php');}else{function accessDataEnc(){return '';}}

function setupInitContent(){ //this function is called at the bottom of this script
	############################################################################
	#### READ IN _setup.php standard session values used all over the place ####
	if(accessData('DBname')){
		connectDB();
		accessData('setupPrefs','master'); //do this FIRST - some of the values in the following functions rely on master pref values
		sitePanelSetup();
		mediaDefSetup();
		clientDataSetup();
		#customVarSetup();
	}
	############################################################################
}

//function to return various site setup & access data
function accessData($req='',$arg='',$arg2=''){
	global $accessArea, $subDomain;
	$curAccess=!empty($accessArea)?$accessArea:(!empty($_SESSION['accessArea'])?$_SESSION['accessArea']:'');
	switch($req){
	
		#### DATABASE ACCESS VARIABLES ####
		case 'DBname': return accessDataEnc($req,$arg,$arg2); break;
		case 'DBuser': return accessDataEnc($req,$arg,$arg2); break;
		case 'DBpswd': return accessDataEnc($req,$arg,$arg2); break;
		case 'DBhost': return accessData('liveServer')?'localhost':'localhost'; break;
		case 'DBUTF8': return true; break; //whether or not all queries to/from the mysql database should be conducted in UTF-8 - needed for special characters - possibly mess up old sites?
		case 'DBconnect': return 'mysqli'; break; 
		
		#### SITE STRUCTURE AND SETUP VARIABLES ####
      case 'logUndefinedKeys': return false; break;
      case 'logUndefinedVars': return false; break; #accessData('liveServer')?false:true; break;
      case 'logUndefinedGlobals': return false; break; #accessData('liveServer')?false:true; break;
      case 'logArrayToString': return false; break; #accessData('liveServer')?false:true; break;
		case 'forceEncryptSSL': return true; break; //force the use of the SSL encrypt/decrypt algorythm in shared_lib.php
		case 'responsiveSite': return true; break; //true or false - whether or not the current site is built on a responsive grid
		case 'pageFadeOption': return true; break; //true or false - whether or not the current site uses page fade transitions - controls setup and preference options
      //return the requested site structure element
		case 'structure': 
			$structure=array('navDepth'=>3,'navDisplayDepth'=>3,'topNavLock'=>0,'pswdPages'=>1,'sitePswds'=>0,'loginPages'=>0,'hideLoginPages'=>0,'sslPages'=>1,'showNavHide'=>1,'showDirectLink'=>1,'showPreviewLink'=>0,'singleLevelURLs'=>0,
			'hideOverlaySizeOpts'=>1,'showOverlay'=>1,#'pg' value used in TLI for non iframe overlay pages - this triggers the use of the showOverlay() function: javascript:showPopDiv('pg','48','_page_setup');
			'showFooterPagelistSetup'=>1,'showNavHiddenInSitemap'=>1,'saveRawNavData'=>1, //saveRawNavData is needed for free footer link setup and breadcrumb setup (see LFC)
			'noAutoMobileTopNavOverview'=>0,'homeInNav'=>0,'reverseTopNav'=>0,'areaInSideNav'=>0,'toggleSideNavL3'=>1,'hideSideNavL3'=>0,'separateSideNavL3'=>0,'showSidenavL3Alone'=>0,'cartInNav'=>0,'cartInNavEmpty'=>0,
			'homeInFooter'=>0,'footerNavDepth'=>2,'footerNavGroups'=>array(/*'1','2,3','4'*/),'footerIncludeNavHide'=>0,'crosslinkNavHilight'=>0,
			'singleLevelThreadsSubStyling'=>0,'noCollapseThreadL1'=>1,'noCollapseThreadL2'=>0,'noAutoToggleCollapsed'=>1,'noActionContentContainer'=>0); 
			return $structure[$arg]?$structure[$arg]:0; 
		break;
		
		#### OTHER SITE SPECIFIC ACCESS VARIABLES ####
      case 'loadTracking': return false; break;
		case 'klaviyoDev': return false; break; //whether or not to use insource credentials - klaviyo setup for nosejammer
      case 'klaviyoApiPubKey': return accessData('klaviyoDev')?'':''; break; 
		case 'klaviyoApiPrivKey': return accessData('klaviyoDev')?'':''; break;
		case 'googleApiKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'googleApiKeyIP': return accessDataEnc($req,$arg,$arg2); break;
		case 'recaptchaKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'recaptchaPrivKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'recaptchaVersion': return 'v2inv'; break;
		case 'recaptchaForceVersion': return ''; break;
		case 'recaptchaScore': return .8; break;
      case 'recaptchaLog': return false; break;
		case 'twilioSID': return accessDataEnc($req,$arg,$arg2); break;
		case 'twilioToken': return accessDataEnc($req,$arg,$arg2); break;
		case 'txtMsgScript': return accessDataEnc($req,$arg,$arg2); break;
		case 'txtMsgCountries': return array('US'=>'1','CA'=>'1','UK'=>'44'); break; //countries to which this site will send text messages
		case 'zip2taxUser': return accessDataEnc($req,$arg,$arg2); break;
		case 'zip2taxPswd': return accessDataEnc($req,$arg,$arg2); break;
		case 'zip2taxInsourceAPI': return false; break; //whether or not to use the salestax.insourcemedia.com zip2tax database or the official Zip2Tax API
		case 'disqusUser': return accessDataEnc($req,$arg,$arg2); break;
		case 'disqusActive': return false; break;
		case 'disqusSandbox': return false; break;
		case 'facebookAppID': return accessDataEnc($req,$arg,$arg2); break;//setup an app in a Facebook developer account - https://developers.facebook.com - then add administrators if needed (for comments)
		case 'fbAppAdminIDs': return accessDataEnc($req,$arg,$arg2); break; //comma separated list of facebook account IDs allowed to administer site comments (not working?)
		case 'fbAltLanguage': return ""; break; //alternate comments language if not english - https://www.facebook.com/translations/FacebookLocales.xml
		case 'fbCommentsActive': return false; break; //https://developers.facebook.com/docs/plugins/comments  AND  http://developers.facebook.com/tools/comments
		case 'fbCommentsDispCt': return 5; break; //default number of comments to show before the 'show more' button
		case 'fbStoreTracking': return false; break; //used by fb_pixel.php script
		case 'mailChimpAPI': return accessDataEnc($req,$arg,$arg2); break;
		case 'mailChimpListID': return accessDataEnc($req,$arg,$arg2); break;
		case 'mailChimpStoreName': return ''; break; //store name for use in MailChimp eCommerce integrations - see zubaz
		case 'mailChimpSandbox': return false; break;
		case 'webFontURLs': return false; break; #array('http://fast.fonts.net/cssapi/8ea2fa25-bf73-4d0b-9ebb-343896d832b4.css') or array('http://fast.fonts.net/jsapi/8ea2fa25-bf73-4d0b-9ebb-343896d832b4.js') or google font link, etc
		#case 'webFontURLs': return array('//fonts.googleapis.com/css?family=Open+Sans+Condensed:700|Raleway:400,500,700&display=swap'); break; 
		#case 'webFontURLs': return array('//fonts.googleapis.com/css?family=Montserrat:400,500,700&display=swap','//fast.fonts.net/cssapi/75475d72-0486-4cf8-a51e-8d2111d43da2.css'); break; 
		#case 'webFontURLs': return array(array('monotype','87cc937f-1fa3-42ce-aae6-54c96a0e9f39'),array('google','Open Sans:400,700')); break; //webfont loader reference: https://github.com/typekit/webfontloader
		//webfont loader reference: https://github.com/typekit/webfontloader
		/*case 'webFontURLs': return array(
			array('monotype','87cc937f-1fa3-42ce-aae6-54c96a0e9f39')#,
			#array('google','Open Sans:400,700')
			); 
		break;*/
      case 'webFontLoader': return false; break; //whether or not to use the webfontloader script
		case 'mobileDisableZoom': return false; break; //whether or not to allow user to zoom mobile layouts
		case 'defaultShareImg': return 'share.jpg'; break; //filename of some image other than the default 'share.jpg' in the logos directory if desired
		case 'eAddNoEncrypt': return false; break; //ADDED for old CPI Calendar site 1-30-21 where email addresses in DB are plain text
		case 'googleStructuredData': //array of Google Structured Data JSON elements to add to the site header (/includes/plugins/ga_structured_data.php) - 5/11/21 CavCom
         return array('logo'=>1,'business'=>1/*,'articles'=>'journal','videos'=>'videos','products'=>'estore'/*,'search'=>1*/); 
		break; 
		case 'googleRemarketing': return false; break; //whether or not to show Google remarketing tag ID input in _site_setup.php
		case 'webpAutoConvert': return $_SESSION['masterPrefs']['webpAutoConvert']=='yes'?true:false; break;
		case 'webpForceFormat': return $_SESSION['masterPrefs']['webpForce']=='yes'?true:false; break;
		case 'awsKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'awsSecret': return accessDataEnc($req,$arg,$arg2); break;
		case 'awsNoAuth': return 0; break;
		case 'awsAuthMins': return 2; break;
      case 'awsBucketURL': return ''; break; #'https://<bucket>.objects.liquidweb.services' //4-11-23 MAS - prefix for files or media stored on AWS - allows for shorter storage strings and video playback strings within the CMS
      case 'GDPR': return true; break; //7-19-21 CavCom - trigger use of GDPR _site_setup.php controls and overlay alert in /content/include/plugins/GDPR.php
		/*case 'limitCookies': //STOPS AUTOPLAY in overlay - value used for GDPR - convert youtube.com embeds to youtube-nocookie.com in shared_lib - setup for MAS 10/29/19 updated 4/29/24 for active GDPR
         $lc=!empty(accessData('GDPR')) && $_SESSION['masterPrefs']['GDPR_show']=='yes' && strpos($_COOKIE['GDPR_Preferences']??'','acceptall')===false && strpos($_COOKIE['GDPR_Preference*/
      case 'limitCookies': return true; break; //value used for GDPR - convert youtube.com embeds to youtube-nocookie.com in shared_lib - setup for MAS 10/29/19
      case 'trackLocByIP': return false; break; //10-3-23 HODAG - trigger checking for the country of the user's IP address in index.php, storing this in SESSION['countryIP'];
      case 'trackLocByIPkey': return ''; break; //9-11-25 HODAG - account key for https://db-ip.com/ IP geo location lookups   
      case 'trackLocByIPalert': return true; break; //9-11-25 HODAGE - send an admin alert email if geo location lookup fails
      case 'trackLocPushToGA': return false; //9-15-25 HODAG - send location data to Google Analytics via dataLayer push - requested from Brad
      case 'overlayAlts': return array(/*'ipointBio','navExtras','navCloseTitle','pageTitle'*/); break; //11-26-23 array of potential additional or alternative display elements for standard overlay.php script to use for this site
      case 'altSiteRootURL': return ''; break; #$_SESSION['whiteLabelRoot']??''; break; //JSD white label site alternate root URL
		case 'whiteLabelSite': return false; break; #!empty($_SESSION['whiteLabelSite'])?true:false; break; //JSD white label site
      case 'crawlerCustomize': return true; break; //6-2-26 NJ - allow customization of robots.txt, sitemap.xml and llms.txt
      case 'recordTitlesPrepend': return false; break; //6-16-26 Cavcom - when showing an individual page record title, always prepend the record title (non page editor pages)
      case 'recordTitlesIncludeArea': return false; break; //6-16-26 Cavcom
		
		#### SITE LOCATION CHECKS ####
		case 'insourceHosted': return true; break; //whether or not this is hosted on the InSource Media VPS - if not, some file paths may change - especially email send includes
		case 'liveServer': return (strpos($arg?$arg:$_SERVER['DOCUMENT_ROOT'],"/Users/")===false && strpos($arg?$arg:$_SERVER['DOCUMENT_ROOT'],"/Sites/")===false)?1:0;
		case 'localHttps': return true; break; //whether or not https is available on the local site
		case 'devHttps': return true; break; //whether or not https is available on the dev site
		case 'devURL': return accessDataEnc($req,$arg,$arg2); break; //if we only want https to operate under a specific live URL and/or IP, enter that here - NOTE: leave liveURL and liveIP EMPTY and set devHttps=true to make ANY remote URL accessing this site require SSL
		case 'devSite': return $subDomain[0]=='dev' || $_SERVER['HTTP_HOST']==accessData('devURL')?1:0; break;
		case 'liveURL': return accessDataEnc($req,$arg,$arg2); break;
		case 'liveIP': return accessDataEnc($req,$arg,$arg2); break;
		case 'liveSite': 
			return 
			(accessData('liveServer') //make sure we're on the live server
			&& (accessData('devHttps') || ($subDomain[0]!='dev' && (!accessData('devURL') || $_SERVER['HTTP_HOST']!=accessData('devURL')))) //check for dev site usage and whether dev site should be treated as live
			&& ((!accessData('liveURL') || accessData('liveURL')==$_SERVER['HTTP_HOST'] || 'www.'.accessData('liveURL')==$_SERVER['HTTP_HOST']) //if a live URL is indicated, make sure we use it for the live site
			&& (!accessData('liveIP') || accessData('liveIP')==$_SERVER['SERVER_ADDR'])))?1:0; //if a live IP address is indicated, make sure we use it for the live site
		break;
		case 'curHttp': return "http".($_SERVER['HTTPS']?'s':'')."://"; break; //return the current http or https prefix
		case 'wwwPrefix': return !accessData('liveServer')?'':accessData('setupPrefs','master','wwwPrefix'); break; //remove, require, or empty - determines whether the www. URL prefix will be removed, added or ignored
      case 'allowedHosts': return accessDataEnc($req,$arg,$arg2); break; //1-23-25 Inspire - added for host header injection protection
		
		### DEV TO LIVE SITE SYNC ### - trustonehomemortgage & Inspire Sleep
		case 'devToLiveSync': return false; break; //offer dev to live site sync if database and upload directory parameters are available
		case 'devToLiveSiteRoot': return dirname($_SERVER['DOCUMENT_ROOT']).'/'.(accessData('liveServer')?'':''); break;
		case 'devToLiveDevAdminOnly': return true; break; //dont allow access to the live site admin if this is true
		case 'devToLiveTables': return array(); break; //database table names to sync
		case 'devToLiveDirs': return array(); break; //_uploads directories to sync

      #### SITE CSS AND JS INCLUDES SETUP ####
      case 'includes-init': return ''; break;
      case 'customViewportMetaTag': return ''; break; //TLC, PHB
      case 'includes-metatags': return ''; break;
      case 'includes-css-head': 
         return array(
            '/_css/standard.css',
            '/_css/_inputs.css', 					
            '/_css/_content.css', 						
            '/_css/_layout.css', 			
            '/_css/_navigation.css',
            '/_css/thread.css',
            '/_css/form.css',
            #'/_css/search.css',
            #'/_css/gallery.css',
            #'/_css/podcast.css',
            #'/_css/calendar.css',
            #'/_css/animate.css',
            #'/_css/reveal.css', 	
            #accessData('HTMLnewsletterCSS'),
            #'/_css/uploader.css', //jquery multi-file upload
            #'/_js/jquery/jquery-ui/css/custom-gray/jquery-ui-1.9.2.cal-fixed-size.css', //include here if calendar widget is needed sitewide
            #'/_js/calendar-widget/_css/calendar-widget.css',	
            #'/_js/jquery/jquery.qtip.3.0.3/jquery.qtip.min.css',
            #'/_js/jquery/tooltipster/css/tooltipster.bundle.min.css',		//qtip replacement for jquery 1.9 +
            #'/_js/jquery/tooltipster/css/plugins/tooltipster/sideTip/themes/tooltipster-sideTip-cavcom.min.css',		//qtip replacement for jquery 1.9 +
            '/_js/jquery/shadowbox/insource2/skin-fullpaths.css' //include directly now to reduce server round-trips				
         );
      break;
      case 'includes-css-variable': return ''; break; //extra page or area specific styles
      case 'includes-js-head': 
         return array(
            #"/_js/jquery/jquery-1.12.4.min.js", 				//last v1 release
            #"/_js/jquery/jquery-migrate-1.4.1.js"				//use unminified version if migrate 1.4.1 to see any compatability issues in the console.log prior to JQuery v3.0
            "/_js/jquery/jquery-3.5.1.min.js"#, 					//current v3 release as of 1-22-21
            #"/_js/jquery/jquery-migrate-3.3.2.min.js"			//use unminified version if migrate 3.3.2 to see any compatability issues in the console.log for JQuery v3+
            #"/_js/jquery/jquery-migrate-3.3.2.js"			//use unminified version if migrate 3.3.2 to see any compatability issues in the console.log for JQuery v3+
         );
      break;
      case 'includes-js-head-variable': return ''; break; //extra page or area specific js
      case 'includes-js-foot': 
         return array(
            "/_js/jquery/jquery.easing.1.4.1.js",			//jquery 3+ compatable easing functions
            "/_js/inputs.js",										//initialize custom input styling - may need to go in the header if used during page setup
            "/_js/jquery/jquery.touchwipe.min.js", 		//used in responsive callout scripts for mobile device image swipe
            "/_js/validator.js",
            "/_js/backgroundVideo.js",
            "/_js/jquery/parallax-insource/parallax.js",							//created for CavCom v2
            #"/_js/jquery/parallax.js-1.5.0/parallax.min.js",
            "/_js/jquery/jquery.scrollTo-2.1.2.min.js",					//needed for gallery.php as well as accounts & estore overlays AND form completion auto-scrolling
            #"/_js/jquery/jquery.slimscroll.min.js", 					//use for scrolling divs - mobile compatible - REPLACES JSCROLLPANE
            "/_js/jquery/jquery.lazy/jquery.lazy.min.js",				//new lazy load script
            "/_js/jquery/waypoints/jquery.waypoints.4.0.1.min.js", 	//http://imakewebthings.com/waypoints/
            #'/_js/jquery/jquery-ui/jquery-ui-cal-only-1.12.1.min.js',	//include here if calendar widget is needed sitewide
	         #"/_js/jquery/qtip2/jquery.qtip.min.js", //MGS
            #"/_js/masonry.pkgd.min.js", //used for photo galleries
            #"/_js/jquery/hoverIntent.js",
            #"/_js/skrollr.0.6.3.min.js",
            #"/_js/jquery/jquery.paroller.min.js",
            #"/_js/velocity.1.5.0.min.js",
            #"/_js/mobile-chrome-vh-fix.js",
            #"/_js/gsap/TweenMax.min.js",
            #"/_js/gsap/TweenLite.min.js",
            #"/_js/gsap/greensockComplete.1.20.2.min.js",
            #"/_js/scrollmagic/ScrollMagic.min.js",
            #"/_js/scrollmagic/plugins/animation.gsap.min.js",
            #"/_js/scrollmagic/plugins/animation.velocity.min.js",
            #"/_js/scrollmagic/plugins/jquery.ScrollMagic.min.js", 		//requires jquery 1.11 +
            #'/_js/jquery/jquery.qtip.3.0.3/jquery.qtip.min.js',
            #"/_js/jquery/tooltipster/js/tooltipster.bundle.min.js",		//qtip replacement for jquery 1.9 +
            #"/_js/jquery/jquery.reveal.js",
            #"/_js/jquery/jquery.easydrag.js",
            #"/_js/webfonts-loader-1.4.2.js",
            #"/_js/jquery/jquery.zoom.min.js",							//simple alternative to cloud-zoom - testing on AIC website with shadowbox image overlays - http://www.jacklmoore.com/zoom/
            #"/_js/jquery/jquery-file-upload-9.7.0/js/vendor/jquery.ui.widget.js", 	//jquery multi-file upload
            #"/_js/jquery/jquery-file-upload-9.7.0/js/jquery.iframe-transport.js", 	//jquery multi-file upload
            #"/_js/jquery/jquery-file-upload-9.7.0/js/jquery.fileupload.js" 		//jquery multi-file upload
            #"/_js/jquery/jquery.rwdImageMaps.min.js", 					//resize image area maps for responsive images
            "/_js/jquery/shadowbox/jquery.shadowbox.manual.load.js", 	//use this shadowbox script to allow manual loading of the skin css and js files - include them here for better load optimization
            "/_js/jquery/shadowbox/insource2/skin.js",					//use this shadowbox script to allow manual loading of the skin css and js files - include them here for better load optimization
            "/_js/vimeo-player-2.18.js", 								//interact with vimeo videos	
            "/_js/videoIframeDetect.js", 								//allow video iframe resizing	
            "/_js/shared.js",
            "/_js/shared2.js",
            "/_js/site.js"
         );
      break;
      case 'includes-js-foot-variable': return ''; break; //extra page or area specific js
      case 'overlay-css': return array(); break; //custom css override for overlay if needed
      case 'overlay-js': return array(); break; //custom js override for overlay if needed
		
		### FORM BUILDER SETUP ###
		//whether or not to show all available forms if a user goes to the forms URL without any specific form selected - may be overrided by page editor 'threadHide' value
		case 'formBuilderShowAll': return false; break; 
		//controls position of form submit button relative to save, print and pdf buttons
		case 'formBuilderSubmitBtnFirst': return false; break; 
		//11-17-20 - hide submit button arrow graphic - helpful if dynamically adding arrow (BLC/HODAG) 
		case 'formBuilderHideSubmitArrow': return true; break;
		//controls whether or not frontend users will see the print form button
		case 'formBuilderHidePrint': return false; break;
		//controls whether or not frontend users will see the save as PDF form button
		case 'formBuilderHidePDF': return false; break; 
		//controls the maximum number of radio, checkbox or select list input options to offer
		case 'formBuilderOptMaxCt': return 15; break;
		//controls whether or not the maximum submission count is offered
		case 'formBuilderAllowMaxSubmit': return false; break;
		//controls whether or not the availability date range is offered
		case 'formBuilderAllowDateRange': return false; break;
		//controls whether or not we allow file upload inputs on the form builder
		case 'formBuilderAllowUpload': return false; break;
		//controls whether or not we allow multiple file upload inputs on the form builder
		case 'formBuilderAllowMultiUpload': return false; break;
		//controls whether or not we allow drag and drop upload on the form builder
		case 'formBuilderAllowDragDropUpload': return false; break;
      //whether or not to show a filename list or preview thumbails for drag/drop files
		case 'formBuilderUploadPreviewThumbs': return true; break;
		//integer for allowing some custom max upload file size - default is 85
		case 'formBuilderUploadCustomMaxSize': return false; break;
		//allow finger signature inputs
		case 'formBuilderAllowFingerSign': return false; break;  
      //8-28-25 NFI - allow a freeform sketchbox
      case 'formBuilderAllowSketch': return false; break;
		//allow input replication grouping
		case 'formBuilderAllowReplicateGroups': return false; break; 
		//allow inputs to be marked as file-title content
		case 'formBuilderAllowFileTitleInputs': return false; break;  
		//11-21-20 BLC - allow individual inputs to be assigned a cost value that will build as options are selected
		case 'formBuilderPayments': return false; break;
		//1-4-22 HODAG - whether or not to automatically round the prices to nearest whole dollar
		case 'formBuilderPaymentsRound': return false; break;
      //2-22-23 BFC - show a select list for Purchase or Donation payment type - used by BFC to point to correct Stripe payment processing account
      case 'formBuilderPaymentTypeOpt': return false; break;
      //9-3-25 BLC - allow different payment accounts, used to specify which stripe account will be used for processing
      case 'formBuilderPaymentAcctSelect': return false; break; #array('main'=>'Primary','alt'=>'Off-Season Training'); break;
      //9-3-25 BLC - allow form payments to be made in installments (stripe setup)
      case 'formBuilderPaymentInstallments': return false; break; 
      //9-3-25 BLC - allow installments to begin on or after some future date (stripe setup)
      case 'formBuilderPaymentInstallmentsFuture': return false; break; 
      //12-9-26 BLC - allow ACH only payment option, which would remove the fees
      case 'formBuilderPaymentAchOnlyOpt': return true; break;
		//11-21-20 BLC - allow separate payment options from the store payment options below - use same pmtKeys as store payment options
		case 'formBuilderPaymentOptions': return array(/*'cc','check','pp','stripe'*/); break;
      //if true, form payments can be refunded using txn refund options setup below (RG 9/24/24) - NOTE _form_data table MUST HAVE pmtRefund and processDate fields
      case 'formBuilderAllowRefunds': return false; break;
		//controls whether or not we allow credit card inputs on the form builder ## 11/21/20 - NO LONGER USED (BLC) ##
		case 'formBuilderAllowCC': return false; break; #accessData('sslPubKeyCheck'); break; ## 11/21/20 - NO LONGER USED (BLC) ##
		//script to process form credit card inputs if available - by default card data will be encrypted for storage on the server
		case 'formBuilderProcessCC': return accessData('gatewayProcessScript'); break; 
		//whether or not to record form based transactions in the transaction history data table, if it exists
		case 'formBuilderRecordTxn': return false; break; 
		//whether or not forms may be associated with a user account (acctID stored in form submissions)
		case 'formBuilderUserAcctAssoc': return false; break; 
		//whether or not to hide the option to list forms in the user account frontend control panels, dependent on formBuilderUserAcctAssoc value
		case 'formBuilderUserAcctAssocNoList': return false; break;
		//whether or not to hide the option to list form submissions in the user account frontend control panels, dependent on formBuilderUserAcctAssoc value - added for MAS 5/18/20
		case 'formBuilderUserAcctSubmissionsNoList': return false; break;
		//whether or not to hide form submissions from admin control panel display
		case 'formBuilderUserAcctNoListAdmin': return false; break;
		//whether or not to automatically reload the user account after form submission - helpful if form associations need to be stored in usract SESSION - added for MAS 10/12/18
		case 'formBuilderSubmitUserAcctReload': return false; break; 
		//whether or not to show a delete all button to allow one-click deletion of all submissions of a given form
		case 'formBuilderDeleteAll': return false; break;  
		//minimum number of options to always check for NOT LOWER THAN 4 - useful to make sure possible non-sequential options are not skipped - for instance, uniqueReq and encryptReq options for lines and email
		case 'formBuilderMinOptCk': return 4; break;  
		//whether or not to show plain text or html editor for on-site submission confirmation message - html messages will always display on a new page
		case 'formBuilderHtmlConfMsg': return false; break;  
		//show HTML confirmation email builder
		case 'formBuilderHtmlEmailMsg': return true; break; 
		//use HTML confirmation email template found at this path
		case 'formBuilderHtmlEmailTemplatePath': return ''; break; #'/content/templates/form_email_template.php'; break;  
		//show merge tags reference with HTML confirmation email builder using this merge tag enclosure
		case 'formBuilderMergeTags': return '%%'; break; 
		//whether or not to show the onsite link ref selector in form builder HTML editors
		case 'formBuilderShowLinkRef': return false; break; 
		//whether or not to show custom sender/reply-to email address input
		case 'formBuilderSenderEmail': return true; break; 
		//whether or not to show custom reply-to email address input
		case 'formBuilderReplyToEmail': return true; break; 
		//specify a different HTML editor width for form builder if needed - mostly important if sending HTML confirmation emails
		case 'formBuilderHtmlWidth': return 960; break;  
		//if a special css file should be used for the form editor, send it here - may be used if sending HTML confirmation emails
		case 'formBuilderEditorCSS': return '/_css/__editor_form_builder_email.css'.($arg?'.php':''); break; //if arg is sent, this is a php include, so full path must be used
		//offer input for alternate database for specific forms - setup for AIC employee portal timesheets and expenses 
		case 'formBuilderAltDbOpt': return false; break;  
		//allow designation of a prefix for input fields 
		case 'formBuilderInputPrefix': return true; break; 
		//allow designation that an input field must be a number (float)
		case 'formBuilderInputNumReq': return true; break; 
		//whether or not the required asterisk comes before or after an input title
		case 'formBuilderReqFollowTitle': return true; break;
		//whether or not to show the natural width checkbox option in builder - helpful if input widths are strictly defined in CSS (TLI)
		case 'formBuilderNatWidthOpt': return true; break;
		//whether or not the form builder can be used to create quizzes (MAS 3-12-18)
		case 'formBuilderQuizOpts': return false; break;
		//whether or not a quiz has an associated video that must be viewed before taking the quiz (MIBC HR 3-29-18)
		case 'formBuilderQuizVideo': return false; break;
		//whether or not the form builder should preserve open user account credentials in hidden inputs so the account can be reopened if the session times out before the form is submitted
		case 'formBuilderAcctReload': return true; break; 
		//whether or not radio and checkbox answers can be associated by radio button placement as well as title - helpful if titles are changed after forms are submitted (MAS 6/11/18)
		case 'formBuilderRadioPosAssoc': return true; break; 
		//whether or not radio and checkbox position answer association should only apply to quiz forms (MAS 6/11/18)
		case 'formBuilderRadioPosAssocQuizOnly': return true; break; 
		//whether or not to allow encryption of entire form submission serialized data (MAS 6/26/18)
		case 'formBuilderEncryptAll': return true; break; 
      //allow input of a custom cipher type for any fully encrypted form (MAS 3/27/26)
      case 'formBuilderCustomCiphers': return false; break;
		//whether or not to include (click to download) text in post submission PDF download buttom
		case 'formBuilderUploadLinksInPDF': return true; break; 
		case 'formBuilderClickToDownloadTxt': return false; break; 
		//title for the "access code" password associated with each form submission (St Croix Title 1/13/20)
		case 'formBuilderPasswordTitle': return ''; break;
		//whether or not to include the form submission password in the admin alert email (St Croix Title 1/13/20)
		case 'formBuilderPwdInAdminEmail': return false; break;
		//customize the admin alert email subject line content (TLC HR 1-13-20)
		case 'formBuilderEmailSubjHideHost': return false; break;
		case 'formBuilderEmailSubjNameFirst': return false; break;
		//whether or not to show the option to display form sections as separate pages in the interface (MAS 4/3/20)
		case 'formBuilderSectionPagesOpt': return true; break; 
		//wheter or not the form builder can be used to create surveys (MAS 4/3/20)
		case 'formBuilderSurveyOpts': return true; break;
		//whether or not to show individual multi-checkbox options as their own columns in submission spreadsheets (ECHO 10-22-20)
		case 'formBuilderSeparateCheckboxCols': return false; break;
      //whether or not to include the question along with the option title in the column header when showing checkbox opts in their own columns (TLC HR 2-18-23)
      case 'formBuilderCheckboxColsWithQuestion': return false; break;
		//whether or not to show the submission confirmation message on a new page by DEFAULT (BLC 11-22-20)
		case 'formBuilderSubmitResNewPageDef': return true; break;
		//whether or not to show form submissions in admin that are in limbo waiting for payment completion (BLC 4-22-21)
		case 'formBuilderShowIncompletePmts': return false; break;
		//whether or not to automatically add line breaks after input labels when inputs have prefix text on mobile display - see "nobreak" in forms.php (NFI 4-23-21)
		case 'formBuilderNoAutoLineBreaks': return false; break;
		//whether or not to use the PDF output CSS styles in the form.php and form-pdf.css when also printing a form (NFI 9-28-21)
		case 'formBuilderPrintUsePdfStyles': return true; break;
		//allows specifying an alternatve URL to send the user once a form submission is complete (TLC HR 11-16-21)
		case 'formBuilderSubmitRedirectURL': return false; break;
		//whether or not to offer account login requirement for accessing previous submissions - download, print OR edit (MAS 2-7-22 for medical form)
		case 'formBuilderSubAccessLoginReq': return true; break;
		//whether or not to actually delete form setup records, or only mark them as deleted (TLC HR 2-9-22)
		case 'formBuilderMarkDeleted': return false; break; 
		//minute interval at which a new or draft form will autosave as draft - if not false or 0 (NFI 2-14-22)
		case 'formBuilderAutosave': return 0; break; 
      //whether or not autosave, if enabled, should be the default or the exception - SMEI 7-21-24
      case 'formBuilderAutosaveNotDefault': return true; break;
		//whether or not a video can be included with a form, including requirement to watch video prior to form access - like quiz req above, but can be any form following video (MAS 4-8-22)
		case 'formBuilderVideo': return false; break;
		//if true, only on-site confirmation text input is shown, and email content will ALWAYS use on-site confirmation content (TLC HR 10-5-22)
		case 'formBuilderSharedEmailMsg': return false; break;
		//whether or not to style the file upload button - if true, styling set in forms.css, if a string (cssBtn1) then use the specified styling class (NFI 10-19-22)
		case 'formBuilderUploadAsBtn': return 'cssBtn1'; break;
		//whether or not to show uploads as image tiles vs text buttons (NFI 10-20-22)
		case 'formBuilderUploadsAsTiles': return true; break;
      //custom sizing and styling options for inline thumbnails (MAS 7-17-23)
      case 'formBuilderUploadsTileSize': return 100; break;
      case 'formBuilderUploadsTileCustomCSS': return false; break;
		//custom directory for form upload thumbnail tiles (NFI 11-11-22)
		case 'formBuilderUploadsThumbDir': return ''; break;
		//option to show a total file upload count in email alert and PDF rather than list of individual files (NFI 11-11-22)
		case 'formBuilderUploadCountOnly': return true; break; 
		//whether or not to have uploaded files live-linked in PDF files (MAS 6/26/18)
		case 'formBuilderUploadLinksInPDF': return true; break; 
		//if true, show a link to the submission confirmation message for each form submission in the admin (TLC HR 12-15-22)
		case 'formBuilderAdminSubMsgLink': return true; break;
      //if true, capture user IP address to help prevent duplicate submissions - DB requires userIP field - making optional for backward compatability (TLC HR 2-23-23)
      case 'formBuilderCaptureUserIP': return true; break;
      //if true, capture user agent data to help troubleshooting - DB requires userAgent field (TLC HR 2-23-23)
      case 'formBuilderCaptureUserAgent': return false; break;
      //if true, always capture subDate for every form submission - DB requires subDate field - making optional for backward compatability (TLC HR 2-23-23)
      case 'formBuilderTrackSubmitDate': return true; break;
      //if true, forms will never show a reload button after submission (TLC HR 2-27-23)
      case 'formBuilderNoReloadButton': return false; break;
      //whether or not to allow multi-conditional selection (NFI 6-13-23)
      case 'formBuilderMultiConditional': return false; break;
      //optional global form memory setting (NFI 3-1-24)
      case 'formBuilderMaxMemory': return 0; break;
      //if true, each form will include a png QR code graphic enerator (RG 9/23/24)
      case 'formBuilderGenerateQR': return true; break;
      //placement of cost in form answers with a price (MOORE 1/17/25)
      case 'formBuilderItemCostFirst': return true; break;
      //if true, automatic saved draft reminder email will be available for any form (TLC HR 4-15-26)
      case 'formBuilderDraftNotice': return false; break;
      //if true, record timestamp whenever a draft notice is sent - requires table column draftRemindDate (TLC HR 4-15-26)
      case 'formBuilderDraftSendLog': return false; break;
		
		### USER ACCOUNT SETUP ###
		//whether or not user accounts are in use (for ecommerce or otherwise)
		case 'accountsActive': return false; break; #table_exists('_usracts'); break;
      //if using something in addition to standard account-access.php script, specify account-access-<suffix>.php suffix here
		case 'accountsAccessTemplate': return ""; break; 
		//site prefs panel accounts tab title if something other than default is desired
		case 'accountsTabTitle': return ""; break; 
		//master password used to access any user account in the front-end
		case 'accountsMasterPswd': return accessDataEnc($req,$arg,$arg2); break;
		//whether or not to put the logout button in the account overlay header vs on the landing page menu - MAS 4/12/19
		case 'accountHeaderLogout': return false; break;
		//whether or not to send alert emails when user accounts are created or renewed
		case 'accountAdminEmailAlerts': return false; break;
		//whether or not user accounts include only subscription information
		case 'accountsSubscriptionsOnly': return true; break;
		//if user account signups should also connect to an offsite membership system, list the name here (ex, mailchimp)
		case 'accountsSubscriptionsOffsite': return false; break;
      //6-22-25 DBH - dont actually process offsite signup if requested
      case 'accountsSubscriptionsOffsiteNoProcess': return !accessData('liveServer')?1:0; break;
		//if new user account signups will be sent a confirmation email (details controlled in accounts tab in site preferences)
		case 'accountsSubscriptionsSendEmail': return false; break;
		//if new user account signups will be sent a file of some kind (details controlled in accounts tab in site preferences)
		case 'accountsSubscriptionsSendFile': return false; break;
		////whether or not the account signup checkboxes are checked by default (false = not checked by default)
		case 'accountsSubscriptionsOptOut': return false; break;
		//whether or not user accounts include only basic information, or whether they include address & contact info
		case 'accountsBasic': return true; break;
		//whether or not to include a username field in account settings, allowing login via username OR email address
		case 'accountsUserName': return false; break;
		//whether or not user accounts include an admin notes input field
		case 'accountsNotes': return false; break;
		//whether or not to hide any subscription options on the account signup screen - added for WOW
		case 'accountSignupSkipSubscriptions': return false; break;
		//whether or not to send an alert email to the website or accounts admin when a user attempts to log in to an inactive user account
		case 'accountsInactiveLoginAlert': return false; break;
		//whether or not the admin can upload files into a user account file library - accessible to the user via the frontend control panel
		case 'accountsFiles': return false; break;
		//whether or not user account files are encrypted
		case 'accountsFilesEncrypt': return true; break;
		//whether or not to default to send user alert email when file uploads have changed
		case 'accountsFileAlerts': return false; break;
		//whether or not account file download URLs require active account login - MAS 11-5-21 - used in file_download.php
		case 'accountFileDownloadLoginReq': return true; break;
		//whether or not user accounts include corporate information (company name, etc)
		case 'accountsCorp': return false; break;
		//whether or not user accounts corporate information is required
		case 'accountsCorpReq': return false; break;
		//whether or not corporate user accounts include corporate email (created for MAS)
		case 'accountsCorpEmail': return false; break; 
		//whether or not to skip account corp business name input (created for MAS)
		case 'accountsCorpSkipName': return false; break;
		//whether or not to skip account corp position input
		case 'accountsCorpSkipPos': return false; break;
		//whether or not to show a separate corporate setup control panel - indicates the account holds both personal AND corporate information, such as addresses (created for MAS)
		case 'accountsCorpSeparate': return false; break;
		//whether or not corporate inputs include option to be listed in a directory - if not false, should be the checkbox title string (created for MAS)
		case 'accountsCorpDirectory': return ''; break;
		//whether or not a membership is required to show corporate inputs (account membership directives are below - created for MAS)
		case 'accountsCorpMemReq': return false; break;
		//whether or not to include a user position/profession input field in account settings REGARDLESS of account corp settings - if string is returned, this will be the input title
		case 'accountsPosition': return false; break; #'<span class="hide479">Title/</span>Profession'; break;
		//whether or not user accounts include a website input
		case 'accountsWebsite': return false; break;
		//whether or not user accounts include a bio input
		case 'accountsBio': return false; break;
		//whether or not an image upload input should be shown in the user account - if text is returned it will be used as the title
		case 'accountsProfileImg': return false; break;
		//whether or not to include an alt phone input
		case 'accountsAltPhone': return false; break;
		//whether or not to include a phone type input
		case 'accountsPhoneType': return false; break;
		//whether or not user accounts include address info
		case 'accountsSkipAddress': return false; break;
		//whether or not user accounts have 2 address lines
		case 'accountsAddress2Line': return true; break;
		//whether or not user accounts include an alternate email input (MAS)
		case 'accountsAltEmail': return true; break;
		//option to make account email address not required
		case 'accountsEmailNotReq': return false; break;
		//whether or not user accounts phone number is required
		case 'accountsPhoneReq': return false; break;
		//whether or not user accounts address info is required
		case 'accountsAddressReq': return false; break;
		//whether or not user accounts city/state info is required (full address may NOT required)
		case 'accountsCityStateReq': return false; break;
		//whether or not user accounts zip code info is required
		case 'accountsZipReq': return false; break;
		//whether or not user accounts country info is required
		case 'accountsCountryReq': return false; break;
		//whether or not user accounts include tax ID information
		case 'accountsTaxID': return false; break;
		//whether or not user accounts are international (affects member address profile - regardless of estore setup)
		case 'accountsIntl': return false; break;
		//whether or not country data is stored as 2 digit codes or full names (TLI)
		case 'accountsCountryCodes': return false; break;
		//whether or not to include the organization title in questions during the account sign up process - added for GreensWorld 7/29/21
		case 'accountSignupHideOrgTitle': return true; break;
		//whether or not the account ID column should be shown in frontend user account control panel
		case 'accountsShowID': return false; break;
		//whether or not to ask if user is existing customer
		case 'accountSignupExistingCustomer': return false; break;
		//whether or not to ask how the customer found us
		case 'accountSignupHowFoundUs': return false; break;
		//whether or not to allow the user to signup for an account
		case 'accountAllowSignup': return true; break;
		//whether or not new account signups require admin approval
		case 'accountApprovalReq': return false; break;
		//whether or not to completely hide the account password input (for accounts without front-end controls)
		case 'accountHidePswd': return false; break;
		//whether or not to allow the user to do a password reset
		case 'accountAllowPswdReset': return true; break;
		//allow login with password only - no email input.  Useful when user accounts are only for accessing login pages and NOT for ecommerce purposes
		case 'accountAllowPswdOnly': return false; break;
		//whether or not the current user account is only meant for login pages - IE, no user preference controls
		case 'accountLoginPagesOnly': return false; break;
		//if login pages are in use this allows a custom title for these pages in the account home screen - MAS 4/29/21
		case 'accountLoginPagesTitle': return "Additional account resources"; break;
		//whether or not to always show acct login pages in a subpage within the account overlay - MAS 4/29/21
		case 'accountLoginPagesForceSubpage': return false; break;
		//whether or not to always show all acct req pages in the account overlay, OR use acctTitle value to determine whether or not to list the pages - MAS 4/29/21
		case 'accountLoginPagesUnlistedOpt': return false; break;
		//whether or not to allow users to add items to a wish list 
		case 'accountWishList': return false; break;
		//whether or not estore Item records are directly associated with user accts - any purchased items will be automatically added to user acct on txn completion & admin may manually add items to the user acct
		case 'accountEstoreItemAssoc': return false; break;
		//if items are associated with the user account, this switch indicates whether or not to check for accidental double purchases by comparing current cart content to user account assoc items
		case 'accountEstoreItemDupCheck': return false; break;
		//whether or not estore Item associated with an account can only be downloaded when that user is logged in - MGS 1/6/21
		case 'accountEstoreItemLoginReq': return true; break;
		//if any downloadable PDF files purchased by a user account should be watermarked before downloading, include the relative path to the watermark template here - MGS 1/6/21
		case 'accountEstoreItemWatermark': return ''; break; #'/content/templates/watermark-template.php'; break;
		//whether or not links to estore streaming media or downloadable product purchases are immediately available on the order complete screen or in the item receipts, or if they are ONLY available from within the user account
		case 'accountFileAccessOnly': return false; break;
		//whether or not transaction history is hidden in user account control panel
		case 'accountHideTxnHistory': return false; break;
		//optional custom title for transactions link in account overview list
		case 'accountTxnTitle': return ''; break;
		//whether or not to show past order receipt data as collapsing divs or in a new window
		case 'acctReceiptsInline': return true; break;
		//whether or not the user is asked to sign-in or sign-up AFTER purchase is complete - 1/2/24 DBH
		case 'accountCheckPostPurchase': return false; break;
		//whether or not the current user account system allows for paid memberships
		case 'accountMemberships': return false; break;
      //dont offer any member signup, renewal or renewing cost variants - always use original cost - 5/21/24 JSD
      case 'accountMembershipFixedPrices': return false; break;
		//whether or not new members require admin approval - setup for MAS
		case 'accountMembershipApprovalReq': return false; break;
		//whether or not the membership system tracks member only emails - this will be the option checkbox title - setup for MAS
		case 'accountMembershipEmail': return ''; break;
		//if the membership system relies on a database to offer different types of memberships, indicate the database here
		case 'accountMembershipOptsDB': return ''; break;
		//whether membership accounts involve media streams - setup for MAS
		case 'accountMembershipStreams': return false; break;
		//whether to track start date of membership as well as expiration date(s) - DBH
		case 'accountMembershipTrackStart': return true; break;
		//whether membership is tracked per month, or only with an expiration date
		case 'accountMembershipTrackMonths': return false; break;
		//whether or not this membership system offers a free trial period - only for auto renew systems - DBH
		case 'accountMembershipFreeTrialDays': return false; break;
		//if a free trial is offered and there are terms which must be accepted, content in site_setup - DBH
      case 'accountMembershipFreeTrialTerms': return false; break;
		//whether or not trial membership days attached to store items may be added to an existing membership account - DBH 10-16-26
		case 'accountMembershipFreeTrialDaysAddToExisting': return true; break;
      //if this is set to a membership type then all free trial promo direct URLs will assume this type and go directly to the cart - DBH 2-16-24
      case 'accountMembershipFreeTrialDefault': return false; break; //monthly
		//membership renewal type can be manual, auto-local or auto-gateway - auto-local will auto-renew using locally stored payment data, auto-gateway will assume auto-renewal is handled via the gateway
		case 'accountMembershipRenewalType': return ''; break;
		//membership renewal interval options - title and associated membership months
		case 'accountMembershipRenewalFreq': $memFreqOpts=array('Lifetime'=>999,'Annual'=>12,'Yearly'=>12,'Semi-Annual'=>6,'Quarterly'=>3,'Monthly'=>1); return $arg?($memFreqOpts[$arg]?$memFreqOpts[$arg]:1):$memFreqOpts;
      //JSD - used in estore-content-functions to control some paramters on when a membership renewal is allowed
      case 'accountMembershipRenewalNoExpDate': return false; break; 
		//if memberships are being used on this site, this switch will HIDE any membership information on the frontend unless ?dev is added to the URL
		//case 'accountMembershipsDevMode': return true; break;- controlled via site prefs panel now
		//if paid memberships are available, this is the membership title
		case 'accountMembershipTitle': return "Member Library"; break; //title used in more descriptive situations
		case 'accountMembershipTitleShort': return "Membership"; break; //shorter title used for buttons or menus
		case 'accountMembershipTitleReceipt': return "Library"; break; //alternative title used in estore completion page and on receipt
		//instructions show to the user once account membership is purchased
		case 'accountMembershipInstructions': return ""; break;
		//if paid memberships are available, this is the membership landing page (if left blank, no membership landing page is offered on the user account overview screen)
		case 'accountMembershipLoginPage': return ""; break; # this MAY be the same as the landing page - like on JSD - but some membership sites like MAS do NOT have a special member login page
		case 'accountMembershipLandingPage': return "/membership"; break;
      //show membership area login page in account ONLY if the current user is an active member - 3-3-23 DBH
      case 'accountMembershipLoginPageActiveOnly': return false; break; 
      case 'accountMembershipSignupInAcct': return true; break;
		//whether or not the current membership system offers store discounts - triggers alert in cart for members to login to use their discounts
		case 'accountMembershipStoreDiscounts': return false; break;
		//whether or not to allow account specific discount for members - DBH
		case 'accountMemberCustomDiscount': return false; break;
      case 'accountMemberRewardsActive': return false; break;
      case 'accountMemberRewardsStartDate': return false; break; #strtotime("11/1/2023"); break;
		//various switches to control admin panel accounts table display
		case 'acctPanelShowSignup': return false; break;
		case 'acctPanelShowImg': return false; break;
		case 'acctPanelShowAddress': return false; break;
		case 'acctPanelShowBusiness': return false; break;
		//return the number of minutes the user account data in session can sit idle before it should be cleared - return zero if not applicable
		case 'acctTimeoutInt': @$int=accessData('setupPrefs','master','acctTimeout'); return $int?$int:0; break;
		//whether or not to always force the page to reload when a user logs in - if set to false, per-page reload requirement may be indicated in _page_editor (structure > loginPages must be set to 1 for this option to appear)
		case 'acctLoginReloadReq': return false; break;
		//whether or not payment data is updatable via user account. Return FALSE if no payment update is available, otherwise return array of payment options and areas to update - options are: usract, gateway, orders
		//example: array('cc'=>array('usract','gateway'),'eft'=>array('orders')); referenced by the account.php script
		case 'accountPmtDataUpdate': $retAr=array(); $ckAr=accessData('paymentOptions');
			foreach($ckAr as $ckP){
				$tmpAr=array();
				//check for possible membership auto renewal if available on this site - ONLY add this if specifically requested ($arg==1)
				if($arg==1 && accessData('accountMemberships') && strpos(accessData('accountMembershipRenewalType'),'gateway')!==false){$tmpAr[]='gatewayMemRenew';} 
				$pProcess=accessData($ckP.'Process');
				if($pProcess && $pProcess!='none'){
					if(accessData('saveUserPmtData')){$tmpAr[]='usract';} //whether or not the user is currently saving payment data in their account will be determined in the account.php script
					if($pProcess=='offline' && accessData('saveOrderPmtData')){$tmpAr[]='orders';}
					if($pProcess=='gateway' && (accessData('saveOrderPmtData') || accessData('gatewayUserPmtData'))){$tmpAr[]='gateway';} //may update local order info AND/OR gateway account info - that is figured in the account.php script
					if(accessData('saveUpdatePmtData') && ($pProcess!='gateway' || !accessData('gatewayUserPmtData')) && accessData('pmtFreqActive') && table_exists('_estore_txn_updates')){$tmpAr[]='txnUpdates';}
				}
				//if anything was added, update the overall account pmt updates array wtih the current payment type info
				if(count($tmpAr)>0){$retAr[$ckP]=$tmpAr;}
			}
			return $retAr;
		break;
		case 'accountAutoCreate': return false; break; //whether or not to always create a local user account during ecommerce checkout, even if the user is not logged in
		case 'accountAutoSubscribe': return ''; break; //name of subscription column, if any, that should be auto subscribed to when a user account is automatically created
		case 'accountLoginTitle': return 'Account Login'; break;
		case 'accountSignupTitle': return 'Account'; break;
		case 'accountLogoutTitle': return 'Logout'; break;
		case 'accountLoggedInTitle': return 'My Account'; break;
		case 'accountShowUserName': return false; break;
		case 'acctPanelShowSignup': return false; break;
		case 'acctAlwaysShowTxnHistory': return false; break; //force display of any transaction history even if store or donation system is currently disabled
		case 'acctOrdersReport': return false; break; #'/content/widgets/donation-report.php'; break; //TLI 9-29-20 - trigger to allow filter and download of donation report in the placed orders acct panel
		case 'accountTrackSignupPage': return false; break; //MAS 5-3-21 - whether or not to keep track of the page a user is attempting to access when first signing up for an account - acctSignupPage column
      //account messaging system - setup for DBH 3-14-23
      case 'accountMessagingSystem': return ''; break; 
      case 'accountMessagingIntro': return ''; break;
      case 'accountMessagingDisabled': return ''; break;
      case 'accountCustomFields': return array(); break; #array('tshirt'=>'T-Shirt Size'); break; //6-6-23 DBH - add optional custom fields to the signup and profile screens
      case 'accountCustomFieldsTableShow': return false; break; //6-6-23 DBH - if custom fields are in use, also show them in the control panel table view
		
		### GATEWAY USER ACCOUNT OPTIONS ###
		case 'gatewayUserAccts': return false; break; //whether or not user accounts are also created/updated on the payment gateway
		case 'gatewayUserPmtData': return false; break; //whether or not gateway user accounts also store payment data for use in new transactions
		case 'gatewayRecurringUpdates': return false; break; //whether or not the gateway allows live API based recurring payment updates
		case 'gatewayTransactionsDisplay': return false; break; //only show the user transactions recorded on the gateway - ignore locally recorded transaction data which could be out of sync
		case 'gatewayUserDataDisplay': return false; break; //only show the user address data recorded on the gateway - ignore locally recorded address data which could be out of sync
		
		#### E-DONATION SYSTEM VARIABLES ####
		case 'eDonationsActive': return false; break; //whether or not the current site processes online donations
		case 'eDonationsUseCart': return false; break; //whether or not donations are processed via standard ecommerce/cart system, or non-cart donations-only system
		case 'eDonationsRecurring': return false; break; //whether or not the user account will be managing recurring donation options - this option only applies if user accounts are in use
		case 'eDonationsPageURL': return '/give'; break; //main landing page for donations - if a value is set here, a link to this page will appear in the user account overview screen if user accounts are in use
		
		#### ECOMMERCE SHOP VARIABLES ####
		case 'estoreActive': return false; break;
		case 'estoreSelectOnly': return false; break;#accessData('whiteLabelSite')?1:0; break; //JSD white label site
      case 'estoreSelectType': return 'products'; break; #designs //DRP & JSD
      case 'estoreSelectSubmitBtn': return 'Submit My Product Selections'; break; //DRP
      case 'estoreSelectSubmitText': return ''; break; #$_SESSION['masterPrefs']['orderSelectSubmitText']; break; //DRP
		case 'estoreSelectWholeProds': return true; break; //DRP
      case 'estoreSelectHideCost': return false; break;
      case 'estoreSelectHideDesc': return false; break;
      case 'estoreSelectUserNotes': return false; break;
		case 'estoreForcePrefs': return false; break; //show estore setup prefs even if estore is not active - setup for Zubaz
		case 'estorePrefsTitle': return ''; break; //possible alternate title for store prefs tab
		case 'estoreCssTemplate': return ''; break; //suffix for alternate shop css files
		case 'estoreContentTemplate': return ''; break; //suffix for alternate shop content scripts
		case 'estoreThumbsTemplate': return ''; break; //suffix for alternate shop thumbnails scripts
		case 'estoreDetailTemplate': return ''; break; //suffix for alternate shop item detail scripts
		case 'estoreDetailLayout': return '2col'; break;  //2col, 3col, tabs, or other possible shop item detail page layout - this will be used on the estore-detail page
		case 'estoreDataTracking': return ''; break; //offsite service used to track estore shopping data, scripts in estore/_track dir - mailchimp setup for Zubaz / emotive and klayvio for nosejammer
		case 'estoreGoogleTracking': return ''; break; #'/content/includes/_plugins/ga_ecommerce_tracking.php'; break; //added for HODAG 3/18/21 - updated 4/14/22
		case 'estoreGoogleTrackConsole': return 0; break; //whether or not to show Google tracking calls in browser console for debugging
      case 'googleShopXML': return ''; break; #"/content/includes/plugins/google-shop-feed.php"; break;//; break; //HODAG - specify path to google shopping product feed if applicable for this site - https://support.google.com/merchants/answer/188494
      case 'googleShopCats': return false; break; #array('Wildlife Attractants'=>8011,'Hats/Caps'=>173.1,'Shirts/Tops'=>212.1,'Pants'=>204.1,'Shorts'=>207.1,'Gift Cards'=>53); break; //Google cats to offer for store products - https://www.google.com/basepages/producttype/taxonomy-with-ids.en-US.txt
		case 'googleShopDefCat': return false; break; #array(8011,0); break; //[google cat ID, isApparel] - HODAG - if no Google category is assigned to a product, default to this category
		case 'googleShopAltTitle': return false; break;
		case 'googleShopAltDesc': return true; break;
		case 'googleShopDefColor': return true; break; //controls some apparel centric inputs in the _estore_items script
      case 'googleShopFeedToggle': return true; break; //4-22-24 - yes/no toggle on whether items should be included in feed
		case 'googleShopInvQty': return false; break; //7-8-25 TWRP - include actual inventory quantity in feed
      case 'estoreSetup':
			//NOTE that these setup preferences are combined with the control panel based store preferences when those preferences are called into session below
			if(empty($GLOBALS["estorePrefs"])){
				$GLOBALS["estorePrefs"]=array(
            'shopItemSetCanonical'=>1, //whether or not to add the canonical metatag for each specific item page - would show item detail page in /estore/all/
				'shopItemNoQueryString'=>1, //whether or not to pass filter variables via query string or session array when going to individual store items - if by querystring, MUST have 'shopItemSetCanonical'=>1 - querystring is better for back buttons
				'presetCats'=>array(/*'txt'=>'Page Text (no products)',*/'featured'=>'Featured Items','new'=>'What&rsquo;s New','sale'=>'On Sale',/*'web'=>'Web Exclusives','price'=>'Price Low To Hi','quantity'=>'Qty Low To Hi',*/'all'=>'Show All'),
				'presetCatsLocation'=>'bottom', //top or bottom - controls whether preset categories are shown above or below admin created categories - NOTE that 'Show All' will ALWAYS be at the bottom
				'displayShowAllTitle'=>'', //whether or not to display the 'All Products' title when viewing all products in the shop - leave EMPTY to hide category title when in show all mode
				'shopNavType'=>'none', //vert or horiz or none - controls what type of category/collection nav is used in the shop - USE NONE if this will appear in a sidebar or other manually setup location
				'shopCategorized'=>1, //whether or not categories are used in the shop
				'shopCatGroups'=>0, #'field', //whether or not categories can be grouped in the category editor - use the _categories column name that will be used to control the groups - setup for zubaz.com
				'shopCatGroupPrefix'=>'All', //if using shopCatGroups, this would be an optional titling prefix for the cat group landing page
				'shopMultiCats'=>0, //whether or not shop items can appear under multiple top level categories
				'shopSecondaryCats'=>0, //whether or not shop items can be assigned to any number of categories as additional secondary categories (no admin control of display order for these)
				'shopCatHeaderImg'=>0, //whether or not categories also include an image upload, to show at the top of the category landing pages
				'shopCatDescription'=>0, //whether or not the shop categories have description text inputs and display
				'shopCatTitle'=>'Shop Categories', //title for category section in shop nav
				'showCatNav'=>1, //show the category navigation in the estore layout - set to 0 to hide category data 
				'shopSaleCatsReverse'=>0, //whether or not shop categories should be shown in REVERSE on the sale page - SETUP FOR ZUBAZ
				'shopSaleCatsCustomOrder'=>0, #'toggle', //if custom freeform ordering is available for shop cats in the sale section, set this to the _categories database COLUMN that will control the ordering - SETUP FOR ZUBAZ
				'shopSubCats'=>0, //allow creation of shop subcategories - NOTE these sub categories function similar to tags - they are not "title:value", just "value"
				'shopMultiSubCats'=>0, //whether or not shop items can appear under multiple sub categories - NOTE these multi sub categories function similar to tags - they are not "title:value", just "value"
				'shopSubCatGroups'=>0, //allow creation of shop subcategory groups, using main category-like setup table outside of individual records, IF shopMultiSubCats==1, then select list of subcat names, OTHERWISE creating an input for each subcategory entry within each item (MAS/Zubaz)
				'showSubCatGroupsNav'=>'none', //select, list, or none - show the subcat group options in the estore shopNav
				'hideSubcatGroupsOpt'=>1, //allow admin to determine if specific subcat groups should not be shown as filters on the frontend - setup for zubaz.com
				'hideSiteSetupSubcatOpts'=>0, //don't show the "collapse sub cats" option in the site setup prefs
				'shopCollections'=>0,//create collections control panel for combining individual products into collections
				'shopColTitle'=>'Shop Collections', //title for collection section in shop nav
				'showColNav'=>0, //show the collections in the estore layout - set to 0 to hide collections data
				'showCatAndColType'=>0, //show "Category" or "Collection" prefix before showing current cat or col group title
				'showCatTitles'=>1, //show admin controlled product category titles in the content area when filtering shop items by preset category types, collections, or subcategories
				'alwaysShowPresetCatTitles'=>0, //always show preset category titles in the content area, even if also showing admin controlled category titles
				'showCatBanners'=>1, //if category images are available, this controls whether or not they are shown at the top of category pages
				'showCatCustomBkgds'=>1, //use admin controlled color hex values for the category title backgrounds if available
				'showSubCatTitlesAlone'=>0, //whether or not the subcategories for the current category are displayed in a separate area away from category options display (cavcom)
				'shopSubCatTitle'=>'Filter By', //title for subcategory section in shop nav, if displayed independently of the cat nav
				'shopSubCatShowAll'=>'All Products', //if the subcategories are being displayed independently, and should include a "Show All" option, put the show all title here
				'shopShowPriceSort'=>1, //show a price sort select list in store navigation - setup for zubaz.com
				'showItemPrevDiv'=>1, //show item image preview overlay on mouseover
				'showItemBadges'=>1, //show item overlay badges for 'sale' or 'new', etc
				'shopItemTitleCatsPrefix'=>array(), //for Zubaz - if using categories (see above) then any category IDs listed here (from _categories table) will be prepended to the item title, and matching words within the item title will be replaced
				'shopItemTitleSubCatsSuffix'=>array(), //for Zubaz - if using shopSubCatGroups (see above) then any subcat group IDs listed here (from _categories table) will be appended to the item title, and matching words within the item title will be replaced
				'showItemCatOnDetailAlways'=>0, //whether or not to ALWAYS show the item category, if available and only using single category per product, when viewing an item detail page
				'showItemBreadcrumbs'=>1, //whether or not to show current item category & subcategory breadcrumbs on item details page
				'showItemAsGallery'=>0, //whether or not to use the gallery display system to show item images on item detail pages - THIS TRUMPS cloudZoom and showItemOverlayGallery options
				'showItemCloudZoom'=>1, //whether or not to use the Cloud Zoom feature on shop item detail pages
				'showItemOverlayGallery'=>1, //whether or not to offer an overlay gallery of all item images on shop item detail pages
				'showNavOnDetail'=>1, //show the shop nav when on the item detail page
				//'scrollDetails'=>0, //determine whether or not the store detail popups will use the scroll-pane scrolling system
				'shopUserNavLocation'=>'sidebar', //header, sidebar, or empty - if user acct, search, etc inputs are to be shown, this controls their display location
				'shopNavShowAcctAccess'=>1, //whether or not user account access is displayed in the shop nav area - set to false if user account access is part of the site header area instead
				'shopNavShowCart'=>1, //show cart contents count in shop nav area
				'shopNavCartTitle'=>'View Cart', //cart title text to use in nav
				'shopNavCartCtDivider'=>'&#x203a;', //&bull; - HTML element used as a separator between the cart link and current item count
				'shopNavShowEmptyCartCt'=>1, //show cart content count even if it is zero
				'shopNavHideCartCtText'=>0, //hide the cart count text, ie ( x items) - without this, just the cart count is shown
				'shopNavShowSearch'=>1, //show search box in the shop nav area
				'shopNavShowPersonalShopper'=>0, //show the personal shopper contact form link in the shop nav area
				'corporateCustomers'=>accessData('accountsCorp'), //determines whether or not user accounts include company name and tax ID fields
				'checkoutAutoScroll'=>1, //determine whether or not javascript should auto-scroll the screen down to the checkout content - useful if site has a large header
				//'checkoutMobileAutoScroll'=>1, //whether or not we're targeting only mobile sites is now controlled via javscript variable in the header-standard.php inlcude
				'checkoutResultText'=>1,
				'howFoundUsList'=>0,
				'howFoundUsReqOpt'=>0,
				'giftCheckbox'=>0,
				'adminAlerts'=>1,
				'wholeDollarOnly'=>1, //set to 1 to HIDE any cents values in shop item pricing
				'zeroPriceAlert'=>'Call for pricing', //if an item's price is zero, and this has value, then the text here will be shown in the shop for the given item, instead of "Add To Cart" (ex. Call for pricing)
				'showSalePricing'=>1,
				'showSaleCatOnly'=>1, //whether or not to show an option to have sale items ONLY appear in the sale category regardless of other category affiliations (setup for zubaz)
				'showSaleCatPerOpt'=>1, //whether or not to show an option to have sale item SUB options (ie, sizes) appear INDIVIDUALLY in the sale category (setup for zubaz)
				'noSalesTaxOpts'=>0,
				'salesTaxExemptDef'=>0, //IF sales tax is in use, setting this to 1 will make the sales tax exempt checkbox CHECKED by default
				'salesTaxOnLowestTotal'=>1, //if for some reason the taxable value of items may be higher than the cart subtotal, set this to zero (keepsake canvas was this way...)
				'overridePayPalTax'=>1, //set to 1 to always override PayPal's sales tax calculator, even if this site is not dealing with sales tax (noSalesTaxOpts=1)
            'perItemShipPrice'=>0, //5-30-23 BCO - individual product specific shipping cost - irrespective of all other shipping options
				'noShippingOpts'=>0,
				'noShip'=>0,
				'freeShip'=>1,
				'pickupOption'=>0,
				'alternateShipping'=>0, //setup for zubaz skateboards, items that shipped separately from normal order items 11/27/17
				'contiguousOnlyShipping'=>0, //only ship to the contiguous 48 states - NOT to alaska or hawaii
				'contiguousOnlyExpressShip'=>0, //anything beyond basic shipping is NOT allowed for alaska or hawaii - setup for Zubaz 2/26/20
				'excludeTerritoryShipping'=>0, //do not ship to US territories - ie, puerto rico - Zubaz 3/23/21
				'contiguousOnlyShipOpt'=>0, //per-item option to only ship to the contiguous 48 states - NOT to alaska or hawaii - added for NoseJammer 8/11/20
            #### 10-7-23 HODAG CANADA UPDATES #####
            'canadaNoShipPostAddressAlert'=>0,
            'canadaShipping'=>0,
            'canadaFreeShip'=>0,
				'canadaPickupOption'=>0,
				'canadaShippingRates'=>0, //separate flat rates for Canada
				'canadaShippingExcludeOpt'=>0,
            'canadaShippingExcludePerSku'=>0, //9-29-23 allow Canada ship restriction at the individual item option level HODAG
				'canadaShippingExcludeMsg'=>'This item is not available in Canada',
            'canadaShippingExcludePerSkuMsg'=>'US Only',
            'canadaSeparateInventory'=>0, //using Canada inventory to control unavailability messaging and checkout alerts
            'canadaNoInventoryMsg'=>'This item is not available in Canada',
            'canadaNoInventoryPerSkuMsg'=>'US Only',
            'canadaSeparatePricing'=>1,
            'canadaSeparateProcessing'=>0,
            'canadaContentByIP'=>0,
            'canadaPostShipLabels'=>0, //HODAG
            'currencyCodeDisp'=>!empty($_SESSION['canadaIP'])?'USD':'',
            #######################################
				'globalShipping'=>0,
				'globalShippingRates'=>1, //11-11-21 added global flat rate options for DBH
				'globalShippingExcludeOpt'=>1,
				'globalShippingExceptions'=>0, //SMEI 6-5-24 - whether or not certain countries can be excluded from global shipping options
				'acctCustomShipOpts'=>0, //allow custom flat rate shipping option PER USER ACCOUNT - setup via user accounts control panel - 7-30-21 GreensWorld
            'showAlertsInShipHeader'=>1,
				'canadaBilling'=>0, //whether or not the billing address can originate in Canada, regardless of shipping restrictions
				'globalBilling'=>0, //whether or not the billing address can originate anywhere globally, regardless of shipping restrictions
            'billingUseShippingDef'=>1, //1/23/26 Moore - assume use of shipping data for billing if true 
				'shipCalcPerPkg'=>0,
				'noShipPOboxes'=>0, //whether or not store purchases can be shipped to PO boxes
				'shipAddressConfirmReqOpt'=>1, //whether or not to show an admin option to require shipping address confirmation dialog after entering shipping information
				'shipEmailPhoneReq'=>0, //10-3-24 TWRP
            'noDisplayOrder'=>0,
				'directLinkRef'=>'estoreItem', // estoreHash: display item overlay on estore page -OR- pageHash: scroll to item on estore page -OR- estoreItem: display item on its own page
				'overlayLinkRef'=>'estoreOverlay', //empty -OR- estoreOverlay: allows direct display of store item in overlay on whatever current page (accessible from asset links list)
				'weight'=>0,
				'weightReq'=>0,
				'weightUnits'=>'oz', //lbs or oz
				'weightTitle'=>'ounces', //ounces or pounds
				'qtyFixed'=>0, //whether or not all store items in the cart will have a fixed, uneditable quantity shown - could be set per item as well
				'trackInventory'=>0,
				'trackAltInventory'=>0,//setup for zubaz.com to allow tracking of kitted vs non-kitted inventory
				'noInventoryOpts'=>0,//whether or not to offer show/hide inventory options in the store preferences control panel
				'inventoryAlert'=>1,
				'inventoryAlertGlobalSetup'=>1,//whether or not to have a global inventory alert level in the store site prefs control panel 
				'inventoryHideLevel'=>1,//whether or not to allow setting some inventory number greater than zero at which an item is hidden
				'inventoryHideGlobalSetup'=>1,//whether or not to have a global inventory hide level in the store site prefs control panel
				'inventorySyncScript'=>"", #"/content/includes/estore/_mvp/mvp_sync.php", //Zubaz
				'showSoldOutOpt'=>1,
				'showInOrOutOfStock'=>0, //if offering ability to show inventory level, this controls whether we display actual inventory number, or simply in-stock/out-of-stock
				'showLowInventoryTxt'=>'Only ## Left!', //if showing a low inventory message to the user, use this text around the amount - use ## as the amount placeholder
				'showBackordered'=>0, //if used, this provides an additional backordered checkbox in the admin - if checked this overrides any current inventory data
				'pricePointAlertOpts'=>1, //whether or not to show price point alert inputs in shop admin and frontend use - zubaz
				'blowoutSalePageOpts'=>0, //whether or not to show special blowout sale page setup opts in _site_setup - zubaz
				'itemNums'=>0,
				'hideItemNums'=>0, //whether or not to hide item numbers in the store and in receipts
				'showItemNumsReceipt'=>0, //TWRP whether or not to show item numbers in receipts even if hidden in store
				'hideItemNumsPackingSlip'=>0, //HODAG - whether or not to hide item numbers in the store and in receipts
				'itemUPCs'=>0, //whether or not store items also have UPC numbers
				'itemDescHTML'=>1, //whether or not to show an HTML editor for the item description input
            'itemDescOneLine'=>0, //5-5-23 BCO - one line description
            'itemAlertCallout'=>0, //7-3-25 TWRP - offer a per-product alert callout input to appear above description
				'itemMultiOptions'=>1, //whether or not to allow multiple item sub-options in the item setup control panel
				'itemMultiOptionsAll'=>0, //2-4-25 SMEI - allow any item type to use multiple items
				'itemMultiOptionColors'=>0, //10-14-20 for HODAG - whether or not options have color hex values
				'itemMultiOptionWeights'=>0, //9-2-21 for DBH - whether or not options have individual weight values
				'itemMultiOptionsNums'=>0, //whether or not the sub-options have their own item numbers
            'itemMultiOptsNoPriceRangeDisp'=>0, //5-5-23 BCO - hide the admin checkbox offering to display full price range with item detail
				'itemTextInputOption'=>0, //11-19-20 for BLC - option to include a user input field with any particular product, used for donation cards for BLC
				'itemTextInputTitleDef'=>"", //10-17-22 MAS - system default title for user input field if nothing is specified
				'collapseAll'=>0, //whether or not to collapse all sections of item inputs in the items admin control panel popup - CavCom 4-17-24
				'collapseItemDetails'=>0, //whether or not to collapse the item details info in the items admin control panel popup
				'storeShowCheckbox'=>1, //whether or not to always show the storeShow checkbox toggle in the items admin - automatically shown if the store has collections, but may be wanted otherwise as well
				'storeShowIgnore'=>0, //whether or not to always OVERRIDE the storeShow option and hide it - could be needed if collections and store items should NEVER show a "Store Show" checkbox (if that is NOT relevant to the current site setup)
				'definedItemTypes'=>array("physical"=>"Physical Item","download"=>"Downloadable File","download_multi"=>"Remote File Download","stream"=>"Streaming Media","stream_multi"=>"Multiple Streaming Media","multi_type"=>"Multiple Item Types","donation"=>"Donation Item","membership"=>"Membership","custom"=>"Custom Item Type"), //array of all defined store item types
				'availableItemTypes'=>array("physical"=>"Physical Item","download"=>"Digital Download","download_multi"=>"Remote File Download","multi_type"=>"Multiple Item Types"), //array of available store item types
				'defaultItemType'=>"physical", //default item type - must be one of the keys from the availableItemTypes array
				'remoteFilesDirectDownload'=>1, //whether or not store (or other) remote file URLs that are fed to the file_download.php script are first read into that script and downloaded via PHP, or simply redirected - DBH 9-14-21 - useful with LW object storage
				'noDownloadAccessTimeout'=>1,//JSD
            'itemsPerRow'=>4, //sets up ie8 compatible initial item spacing and row wraps - will use nth-of-type to rearrange lines in _media.css
				'ajaxPageLoad'=>0, //whether or not catalog view pages are ajax populated infinite scroll or standard paginated
				'mainFeature'=>0,
				'promosActive'=>1,
				'creditPromosActive'=>0,
				'autoPromosActive'=>1, //whether or not automatic (non-code) promotions are in use
            'autoPromosAlertDisp'=>1, //7-3-25 TWRP - show alert if item in cart cannot use auto promo
				'promosProdSpecific'=>1, //whether or not to allow product specific promo code creation
				'promosCatSpecific'=>1, //whether or not to allow category specific promo code creation
				'promosFreeProducts'=>0, //whether or not to allow adding free products to the user's cart as part of a promo code
				'promosFreeProdMinTotalCheck'=>'pre', //pre or post - if the current promo has a minimum purchase requirement, this controls whether the free item availability is based on the PRE-promo cart total or POST-promo cart total
				'promosAltValue'=>0, //whether or not an alternate promo value field is available for a change in the promo value at a certain date - setup for zubaz and groupon use
				'promosNotesInCart'=>0,
				'promosAsPages'=>0, //applies only to storewide promos - setup for zubaz 1/17/18
				'storewidePromosHideFromSalePage'=>0, //whether or not to include storewide promo discounted items on the defaul /sale page - setup for zubaz 1/19/18
				'promosInSaleNav'=>0, //applies only to storewide promos - setup for zubaz 1/17/18
				'promosOncePerIP'=>1, //offer option to create one time use per IP address promo codes - 4/5/22 DBH
				'promosDirectAddURL'=>1, //show a URL that will auto-add the current promo to the cart - 7/18/22 HODAG
				'separateOverviewImg'=>1, //whether or not to have a separate image input for the main product image - if zero, the first gallery image will be used as the main overview image
				'singleImageOnly'=>0, //whether or not to only use the overview image and hide multiple image inputs
				'productFeatures'=>'', #'Features &amp; Benefits', //if this has a value, an additional text input will be included in the store item admin for item features & benefits data - the value here will also be the item title
				'productSpecs'=>'', #'Specifications', //if this has a value, an additional text input will be included in the store item admin for item specification data - the value here will also be the item title
				'productLabel'=>'', #'Health Facts', //if this has a value, an additional image upload input will be included in the store item admin for uploading a product label, or nutrition facts graphic - the value here will also be the item title
				'productReviews'=>'',#'Reviews', //if this has a value, it signified the current store includes product reviews, and this will be the review tab title
				'productReviewsInline'=>0,//whether or not to show the product review inputs inline or as an overlay on prod detail page - 5/27/22 DBH
				'productDescNote'=>'',#if note text should be shown along site the product description input in the admin, enter that text here
				'productDescDB'=>0,//whether or not the product description may be drawn from a central descriptions database, instead of always being unique per product
				'hideTagsInput'=>0, //don't show tag input in admin, even if allowing related items (will only relate on category/sub category)
				'relatedItems'=>1,
				'relatedItemsCart'=>0,
				'relatedItemsIncludeCats'=>0, //whether or not to show related items based soley on matching categories
				'relatedItemsIncludeSubCats'=>0, //NOTE that this value can be 1 even if the relatedItemsIncludeCats==0 - in that case related items under the current cat with matching subcats will be included, but matching cats alone would not
				'relatedItemsIncludeSubCatsAlone'=>0, //check for subcat matches WITHOUT requiring top level category match
				'relatedItemsIncludeExclude'=>0, //whether or not to show admin inputs for itemNums to ALWAYS include or exclude as related items to the current product
				'relatedItemsTitle'=>'', //custom title for the related items section if desired
				'relatedCollectionItemsTitle'=>'', //custom title for the related collection items section if desired
				'thumbCallouts'=>1, //whether or not callout thumbnails will be shown in item thumbnail pages
				'customSharingIcons'=>0, //whether or not default addThis sharing link icons are used, or if custom icons will be used
				'compactSharingIcons'=>0, //whether or not to use compact default sharing icons
				'showCouponNotice'=>1, //whether or not to show an alert that coupon codes cannot be retroactively applied once checkout is complete
				#'bulkDiscountsPerItem'=>0, //whether or not bulk discounts are storewide (separate control panel) OR product specific (setup within each product record)
				'bulkCostDiscounts'=>1, //whether or not to show the cart total bulk discount control panel
				'bulkShipDiscounts'=>0, //whether or not to show the shipping bulk discount control panel
				'bulkDiscountsAdvertise'=>0, //whether or not to advertise any available bulk discounts in the item detail pages, and how many bulk upsell offers to show
				'bulkDiscountAdTitle'=>'eligible items', //default title, if any, to add to discount ad descriptions to help user's understand the scope of bulk discount availability
				'paymentOptions'=>accessData('paymentOptions'), //add payment options here so they are available in the masterPrefs session array
				'paymentOptCt'=>count(accessData('paymentOptions')), //total available payment options - used for special processing when only paypal standard is available
				'incOrderID'=>1, //whether or not to create an existing txn based incrementing order ID (suffix) vs a time-based incrementing order ID
				'allSalePerc'=>0, //storewide discount amount - if an amount is available, it will be updated below
				'usrAcctReqForViewing'=>0, //if true, admin will have option to hide certain store items if user is not logged in (specify per product)
				'usrAcctReqForPricing'=>0, //whether or not an active user account is required to view item pricing - currently applies to ALL PRODUCTS - this will AUTOMATICALLY make user accounts required for checkout in this store
				'usrAcctReqForPurchase'=>0, //whether or not an active user account is required to add certain items to the cart (specify per product)
				'usrAcctReqProdAlertText'=>'', //custom messaging for user account required for purchase/price - CavCom
				'usrAcctReqNoSignup'=>0, //7-1-25 DRP - don't show the account signup button on detail pages if account is required
            'memAcctReqForViewing'=>0, //if true, admin will have option to hide certain store items if user is not a member (specify per product)
				'memAcctReqForPricing'=>0, //whether or not an active membership is required to view item pricing - currently applies to ALL PRODUCTS - this will AUTOMATICALLY make user accounts required for checkout in this store
				'memAcctReqForPurchase'=>0, //whether or not an active membership is required to add certain items to the cart (specify per product)
				'itemHtmlEditorWidth'=>450, //estore item HTML text area width - may be different than full page HTML editor widths
				'csvShipAddressBreakdown'=>1, //whether or not to include shipping address components broken into individual columns in the placed orders csv/xls output
				'reportItemTotals'=>1, //whether or not to include individual item type total pricing on daily sales report output - setup for Southdale Eye Clinic
				'reportPmtData'=>0, //whether or not to include individual payment data for each payment - setup for Southdale Eye Clinic to show last 4 digits of credit cards
				'cartPromoAlignTop'=>1, //vertical align for promo cells in cart - setup for nosejammer v3
				'checkoutEmailNoConfirm'=>1, //11-20-20 do NOT require email input confirmation 
				'checkoutEmailNoValidate'=>1, //10-07-21 HODAG do NOT validate email - only check for @ and .
            'checkoutCaptcha'=>0, //10-28-25 HODAG - require captcha during checkout process
            'checkoutCaptchaLimited'=>1, //10-28-25 HODAG - require captcha ONLY if shipping and billing names don't match
				'itemXlsOutputCols'=>array(), //setup specific columns ONLY to be included in estore_items admin xls download (see Zubaz)
				'pmtCaptureForNoShip'=>1, //10-06-21 DBH - always capture payment rather than authorize for purchases that are not being shipped (ie, digital downloads)
				'noStoreFinderDetailPages'=>1, //5-18-22 RACEGAS - don't show the "find a store" callout on item detail pages
				'txtMsgConfirmations'=>'',#'twilio', //6-3-22 DBH - if offering text message order & ship confirmation, indicate service used here (twilio) DO NOT INCLUDE if not used - could mess up older store order txns with orderPrefs field
				'cartShowCardNameInput'=>0, //7-18-22 HODAG - show separate credit card owner name input - default is to use the billing information name
				'shipAddressValidate'=>1, //9-13-22 HODAG - use USPS shipping address validation during checkout process (via overlay confirm rather than browser alert box)
            'checkoutPhoneOptional'=>1, //5-20-24 JSD
            'shopItemShowAllBtnTitle'=>'Show All',
            'directAddToCart'=>0, //HODAG - add to cart directly from tile
            'shippingTitle'=>'Customer Information', //6-11-26 Cavcom New Balance
            'billingTitle'=>'Customer Information', //6-11-26 Cavcom New Balance
            'paymentTitle'=>'Optional PO / UPS Info', //6-11-26 Cavcom New Balance
            'shippingUseStoreLocations'=>1, //6-11-26 Cavcom New Balance
            'billingUseStoreLocations'=>1, //6-11-26 Cavcom New Balance
            'shippingCheckboxOpts'=>array('cavcom_customer'=>'I&rsquo;m an existing CavCom customer'),  //9-27-24 TWRP - custom checkboxes appearing on shipping page
				'itemFormReqOpt'=>1 #Contract Required //SMEI 11-24-24 - whether or not a form completion requirement can be associated with store products
         );
				//if a storewide discount is active, add that data here as well - use the most recent start-dated promo, but make sure it has either no end date or a future end date
				if(function_exists('checkPromoOptions')){checkPromoOptions();}
         }
         //return either specific option or entire estore prefs array
			return @($arg2?$GLOBALS["estorePrefs"][$arg][$arg2]:($arg?$GLOBALS["estorePrefs"][$arg]:$GLOBALS["estorePrefs"]));
		break;
		//cart and checkout process
		case 'cartType': return 'onsite'; break; #onsite, gateway or pp 
		case 'checkoutType': return 'onsite'; break; #onsite, gateway or pp - NOTE that paypal standard can use onsite checkout - after order review, user will be taken to paypal - USEFUL for calculating tax & shipping data on-site
		case 'orderTrackType': return 'onsite'; break; #onsite, gateway or pp 
		case 'txnUserAccts': return false; break; //whether or not user accounts are associated with and/or required for checkout
		case 'txnDataToGA': return false; break; //whether or not to send completed transaction data to Google Analytics	- https://developers.google.com/analytics/devguides/collection/analyticsjs/ecommerce
		case 'ignoreSavedBilling': return false; break; //whether or not to show saved billing data on billing screen by default 
		case 'ignoreSavedShipping': return false; break; //whether or not to show saved shipping data on shipping screen by default 
		//options to control how sensitive payment method information is or is NOT stored/made available - if any are true, there must also be an SSL public key available
		case 'saveUserPmtData': return false; break; #true or false - whether or not to allow users to save payment data for future use - payment data will be encrypted against the user's account password
		case 'saveAdminPmtData': return false; break; #true or false - whether or not to make user saved pmt data available for admin use in placing new orders for a given user account - encrypted against openSSL key
		case 'saveOrderPmtData': return false; break; #true or false
		case 'dwnldOrderPmtData': return false; break; #true or false
		case 'saveUpdatePmtData': return false; break; #true or false - whether or not to store account payment update and/or recurring payment/schedule updates in the _estore_txn_updates table
		
		#### TRANSACTION SETUP & RECEIPT VARIABLES ####
		case 'txnForceIncludes': return false; //extra variable to force txn_functions.php to be loaded in _libs_inc.php script, regardless of whether or not estoreActive or eDonationsActive are true
		case 'txnTableSetup': return false; break; #true or false - controls automatic setup of a transactions table in the database
		case 'txnAutoProcess': return false; break; //whether or not orders require admin login to process - usually FALSE, but TRUE for Zubaz where order data is automatically processed by DA
		case 'txnAutoProcessCanada': return false; break; //HODAG 7-10-24
      case 'txnReceiptPath': return '/content/includes/estore/receipt.php'; break; #path to the receipt script for the current store
		case 'txnShowFreqOpts': return false; break; #true or false
		case 'txnShowShipping': return true; break; #true or false
		case 'txnShowBilling': return false; break;  #true or false
		case 'txnNoPrintBilling': return false; break;  #true or false - GreensWorld
		case 'txnShowSalesTax': return true; break; #true or false
		case 'txnShowPromoCodes': return true; break; #true or false
		case 'txnShowCreditCodes': return false; break; #true or false
		case 'txnShowPmtType': return false; break; #true or false
		case 'txnShowReceiptLink': return true; break; #true or false
		case 'txnShowProcessLink': return true; break; #true or false
		case 'txnShowProcessInline': return false; break; #true or false
      case 'txnShowShippingAddress': return false; break; #true or false
		case 'txnShowItemsInline': return true; break; #true or false
		case 'txnShowItemsInlineCollapsed': return true; break; #true or false
		case 'txnShowPmtDataInline': return false; break; #true or false
		case 'txnShowBillingInline': return false; break; #true or false
		case 'txnShowHowFoundInline': return true; break; #true or false
		case 'txnShowNewOrderBtnInline': return false; break; #true or false
		case 'txnShowItemsInRowsXLS': return true; break; #true or false - show each purchased item in a new row in place orders xls output
		case 'txnAllowVoid': return false; break; #true or false - depending on gateway integration - exclusion/inclusion for specific payment options is listed below in paymentOptsVoid
		case 'txnAllowRefund': return false; break; #true or false - depending on gateway integration - exclusion/inclusion for specific payment options is listed below in paymentOptsRefund
		case 'txnShowBatchPrint': return true; break; #true or false
		case 'txnRecordUserAgent': return false; break; #10-5-22 MOORE - indicate if USER AGENT data should be saved with each placed order - useful for troubleshooting - placed_orders TABLE MUST HAVE userAgent field
		///failed transaction limits, used by queryTxnFailTable() in shared_lib.php - 9/28/21 DBH
		case 'txnFailDieCt': return 5; break;
		case 'txnFailHourSpan': return 20; break;
		case 'txnFailVelocity': return 8; break;
		
		### PAYMENT SETUP VARIABLES ###
		case 'showPmtProcessOpts': return true; break; #true or false - show authorize/capture/sale options in store prefs
		case 'paymentOptions': return array('cc'); break; #define whichever payment options should be offered during checkout - use pmtKeys from below
		case 'paymentOptsVoid': return array(/*'cc'*/); break; #which of the available payment options offers live transaction voiding
		case 'paymentOptsRefund': return array(/*'cc'*/); break; #which of the available payemtn options offers live transaction refunding
		case 'paymentOptsPartialRefund': return array(/*'cc'*//*'amz'*/); break; #which of the available payemtn options offers live partial transaction refunding
		case 'paymentOptDef': return 'cc'; break; #default payment option selection on billing screen, if left blank and multiple options are available, no default payment option will be selected 
		case 'ccProcess': return accessData('liveServer')?'gateway':'offline'; break; #none, offline or gateway
		case 'eftProcess': return 'none'; break; #none, offline or gateway
		case 'acceptedCards': return array('Visa'=>'Visa','Mastercard'=>'MasterCard','Discover'=>'Discover','American Express'=>'American Express'); break; //array of accepted credit cards as varName=>displayName
		case 'pmtFreqActive': return false; break; //whether or not recurring payments are in use in the current ecommerce system, whether whole order (old) or individual order items
		case 'pmtFreqWholeOrder': return false; break; //3-10-23 DBH - determines whether whole orders (old) or individual items are used for recurring subscriptions
      case 'pmtFreqAdminEditable': return false; //whether or not recurring payments can be modified via the admin
		case 'pmtFreqUseOnsitePmtData': return false; //whether or not recurring payments use, and are dependent on, onsite saved payment data
		case 'pmtFreqUseGatewayPmtData': return false; //3-10-23 DBH - whether or not recurring payments use gateway saved payment data
      case 'pmtFreqLocalAutoTxn': return true; break; //3-10-23 DBH (anet) - whether or not recurring transactions are controlled via the site cron OR a remote recurring subscription 
		case 'pmtFreqOpts': //for WHOLE ORDER reorders - using the word 'Every' in the options text will indicate to the system that these options should alter the payment withdrawal date for a given order
			$freqOpts=array("One-Time"=>'One Time'); for($x=1;$x<=12;$x++){$freqTitle='Every '.$x.' Week'.($x!=1?'s':''); $freqOpts[$freqTitle]=$freqTitle;}
			return $freqOpts;
		break;
		case 'pmtFreqOptDef': return "One-Time"; //applies to optsArray frequency type
		case 'pmtFreqChangeable': return false; #whether or not the current payment gateway allows frequency alterations to recurring payments - authorize.net does NOT allow this
		//payment key types - return either a particular title, or the array of options
		case 'pmtKeys':
			$pmtKeyOpts=array('cc'=>'Credit Card','eft'=>'Checking/Savings','ppxpress'=>'PayPal Express','pp'=>'PayPal','po'=>'Purchase Order','pc'=>'Paper Check','check'=>'Check','cash'=>'Cash','prepaid'=>'Prepaid','nocharge'=>'No Charge','amz'=>'Amazon Pay','offline'=>'Offline Payment','n/a'=>'n/a');//'scholarship'=>'Scholarship'
			return $arg?($pmtKeyOpts[$arg]?$pmtKeyOpts[$arg]:ucwords($arg)):$pmtKeyOpts;
		break;
		//payment status types 
		case 'pmtStatus':
			#$pmtStatusOpts=array('sale'=>'Complete','auth'=>'Authorized','echeck'=>'eCheck','pending'=>'Pending','unconfirmed'=>'Unconfirmed','failed'=>'Failed','rejected'=>'Rejected','refunded'=>'Refunded','nocharge'=>'No Charge','void'=>'VOID');
			$pmtStatusOpts=array('auth'=>'Authorized','sale'=>'Complete','nocharge'=>'No Charge','echeck'=>'eCheck'); //only need to list status items that have an alternate display value
			return $arg?($pmtStatusOpts[$arg]?$pmtStatusOpts[$arg]:ucwords($arg)):$pmtStatusOpts;
		break;
		
		#### PAYMENT GATEWAY VARIABLES ####
		case 'processorName': return ''; break; //used in the estore transactions database to track what gateway was used in a transaction processing
		
      //Stripe config
      case 'stripe_postcheckout': return false; break; // if set to true, stripe payment is collected AFTER order review screen, as the final step in checkout process
      case 'stripe_nameEmailMatch': return false; break; //whether or not to check for stripe user accounts using both name and email address - email only is default
		case 'stripe_orgNameInOrderTitle': return true; break; //whether or not to include the orgTitle value from masterPrefs in the order name sent to stripe
		
		//Amazon Pay credentials
		case 'amz_merchID': return accessDataEnc($req,$arg,$arg2); break;
		case 'amz_storeID': return accessDataEnc($req,$arg,$arg2); break;
		case 'amz_pubKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'amz_prvKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'amz_sandbox': return false; break;
		case 'amz_signature': return accessDataEnc($req,$arg,$arg2); break;
		case 'amz_log': return false; //10-15-22 whether or not to log all amazon pay actions for troubleshooting
		case 'amz_prelog': return false; break; //11-29-22 whether or not to log all amazon pay pre-processing for troubleshooting
		
		//PayPal API credentials
		case 'ppAPI_username': return accessDataEnc($req,$arg,$arg2); break;
		case 'ppAPI_password': return accessDataEnc($req,$arg,$arg2); break;
		case 'ppAPI_signature': return accessDataEnc($req,$arg,$arg2); break;
		case 'ppAPI_endpoint': return accessData('ppAPI_sandbox')?"https://api-3t.sandbox.paypal.com/nvp":"https://api-3t.paypal.com/nvp"; break;
		case 'ppAPI_submitURL': return accessData('ppAPI_sandbox')?"https://www.sandbox.paypal.com/webscr?cmd=_express-checkout&token=":"https://www.paypal.com/cgi-bin/webscr?cmd=_express-checkout&token="; break;
		case 'ppAPI_sandbox': return true; break;
		
		//PayPal PDT and IPN credentials
		case 'ppMerchantID': return accessDataEnc($req,$arg,$arg2); break;
		case 'ppAuthToken': return accessDataEnc($req,$arg,$arg2); break;
		case 'ppSubmitURL': return accessData('ppSandbox')?'https://www.sandbox.paypal.com':'https://www.paypal.com/cgi-bin/webscr'; break;
		case 'ppSubmitSock': return accessData('ppSandbox')||$arg==1?'ssl://www.sandbox.paypal.com':'ssl://www.paypal.com'; break; //$arg==1 may be used by paypal_PDT_IPN.php script to force sandbox usage
		case 'ppNotifyURL': return siteHostURL().'/content/includes/estore/_pmt/paypal_PDT_IPN.php'; break;
		case 'ppSandbox': return true; break;
		case 'ppForceReport': return true; break; //used in paypal_PDT_IPN.php to force admin email for every IPN or PDT process, regardless of sandbox status
		case 'ppAltTitle': return ''; break; #Payment //11-23-20 BLC Alternate title to use for paypal standard checkout - default is "PayPal" - used when only offering PayPal standard checkout and don't want to specify that it is PayPal during checkout process
		case 'ppShowInstructions': return true; break; //9-22-23 Hudson Football - show non-account payment instructions on estore-ppcheckout page

		//other payment gateway credentials
		case 'gatewayMerchID': return accessDataEnc($req,$arg,$arg2); break;
		case 'gatewayKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'gatewayPIN': return accessDataEnc($req,$arg,$arg2); break;
		case 'gatewayWebhookKey': return accessDataEnc($req,$arg,$arg2); break;
		case 'gatewaySubmitURL': return accessDataEnc($req,$arg,$arg2); break;
		case 'gatewayProcessScript': return accessDataEnc($req,$arg,$arg2); break;
		case 'gatewayItemized': return true; break; #true or false - whether or not to send detailed itemized transaction data to the payment gateway
		#case 'gatewayTxnMax': return 10000; break; #maximum currency amount allowed to be processed in a single transaction
		case 'gatewayLiveTest': return false; break; #true/false - if true, use live URL and account, but submissions will be treated as test transactions and not processed (anet)
      case 'gatewaySandboxToggle': return true; break; //whether or not to offer a sandbox mode toggle switch in the site setup prefs
      case 'gatewaySandbox': return ($_SESSION['masterPrefs']['paymentTestMode']??'')=='no'?false:true; break; #true/false - route processing to gateway sandbox account
      case 'gatewayInsourceToggle': return false; break; //whether or not to offer a sandbox mode toggle switch in the site setup prefs
      case 'gatewayInsourceAcct': return ($_SESSION['masterPrefs']['paymentInsourceAcct']??'')!='yes'?false:true; break; #true/false - route processing to gateway sandbox account
		case 'gatewayLocalTest': return accessData('liveServer')?false:true; break; #true/false - return a fake successful process from the gatewayPmtProcess function

		#### SHIPPING VARIABLES ####
		//general shipping setup
		case 'flatRateShipping': return true; break; #true/false - will use flat fees setup in the store settings control panel if true
		case 'flatRateDeliveryEstimates': return false; break;  #true/false - whether or not flat rate selections will include estimated delivery dates (zubaz)
		case 'tableRateShipping': return false; break; #true/false - will use price/weight range table fees setup in the store settings control panel if true (like PayPal)
		case 'liveRateShipping': return false; break; #true/false - will use live quotes from UPS/USPS if true
		case 'canadaLiveRateShipping': return false; break; //10-26-23 HODAG - Canada specific live rating, using Canada Post
		case 'brandedShipping': return true; break; #true/false - show the shipping company being used in the shipping select list
		case 'overrideShipErrors': return false; break; #true/false - true if we still show available shipping opts EVEN IF dynamic shipping rating return errors 
		
		//freight setup
		case 'freightPackagingType': return '04'; break; #02=Box, 03=Carton/Piece, 04=Crate, 05=Drum, 06=Pallet/Skid, 07=Roll, 08=Tube
		case 'freightHandlingTypeCode': return 'LOO'; break; #PLT=pallet, LOO=loose, OTH=other,TOT=totes,SKD=skid, CBY=carboy
		case 'freightBillingCode': return '10'; break; #10 = prepaid, 30 = bill to 3rd party, 40 - freight collect
		case 'freightServiceCode': return '308'; break; #308 = LTL, 309 = LTL Guaranteed
		case 'freightClass': return '300'; break;
		case 'freightNMFCPrimeCode': return '24540'; break;
		case 'freightNMFCSubCode': return '4'; break;

      //Canada Post credentials
      case 'caPost_contract': return false; break; #'123456'; break; //contract number if a contract shipper
      case 'caPost_acct': return accessDataEnc($req,$arg,$arg2); break;
      case 'caPost_user': return accessDataEnc($req,$arg,$arg2); break;
      case 'caPost_pswd': return accessDataEnc($req,$arg,$arg2); break;
      case 'caPost_sandbox': return true; break;
      case 'caPost_insource': return true; break;
      case 'caPost_getRates': return false; break;
		
		//UPS credentials
		case 'UPS_getRates': return false; break;
		case 'UPS_insource': return false; break; //whether or not to use insource acct creds (can be sandbox or production)
		case 'UPS_username': return accessDataEnc($req,$arg,$arg2); break;
		case 'UPS_access': return accessDataEnc($req,$arg,$arg2); break;
		case 'UPS_access_freight': return accessDataEnc($req,$arg,$arg2); break;
		case 'UPS_pswd': return accessDataEnc($req,$arg,$arg2); break;
		case 'UPS_shipper': return accessDataEnc($req,$arg,$arg2); break;
		case 'UPS_shipper_freight': return accessDataEnc($req,$arg,$arg2); break;
		case 'UPS_rates_URL': return accessData("UPS_sandbox")?"https://wwwcie.ups.com/ups.app/xml/":"https://onlinetools.ups.com/ups.app/xml/"; break;
		case 'UPS_freight_URL': return accessData("UPS_sandbox")?"https://wwwcie.ups.com/webservices/FreightRate":"https://onlinetools.ups.com/webservices/FreightRate"; break;
		case 'UPS_codeKey':
			return array('01'=>'Next Day Air','02'=>'2nd Day Air','03'=>'Ground','12'=>'Three-Day Select','07'=>'Worldwide Express','08'=>'Worldwide Expedited','11'=>'Standard International','65'=>'Saver International',
			'308'=>'Ground Freight','309'=>'Freight Guaranteed'); 
		break;
		case 'UPS_sandbox': return false; break;
		
		//USPS credentials
		case 'USPS_getRates': return true; break;
		case 'USPS_insource': return true; break; //whether or not to use insource acct creds (can be sandbox or production)
      case 'USPS_key': return accessDataEnc($req,$arg,$arg2); break;
      case 'USPS_secret': return accessDataEnc($req,$arg,$arg2); break;
		#case 'USPS_username': return accessDataEnc($req,$arg,$arg2); break;
		#case 'USPS_pswd': return accessDataEnc($req,$arg,$arg2); break;
		#case 'USPS_rates_URL': return /*accessData("USPS_sandbox")?"https://testing.shippingapis.com/shippingapitest.dll":*/"https://production.shippingapis.com/shippingapi.dll"; break;
		case 'USPS_showContainerOpts': return false; break;
		case 'USPS_sandbox': return true; break;

		//unishippers credentials (get requested UPS or FEDEX rates via UniShippers API)
		case 'UniShippers_active': return false; break;
		case 'UniShippers_acct': return accessDataEnc($req,$arg,$arg2); break;
		case 'UniShippersAPI_username': return accessDataEnc($req,$arg,$arg2); break;
		case 'UniShippersAPI_pswd': return accessDataEnc($req,$arg,$arg2); break;
		case 'UniShippersUPS_codeKey': 
			return array('ND'=>'Next Day Air','ND4'=>'Next Day Air Saver','ND5'=>'Next Day Air Early A.M.','SC'=>'2nd Day Air','SC25'=>'2nd Day Air A.M.','SC3'=>'3 Day Select',
			'SG'=>'Ground','SGR'=>'Ground (Residential Delivery)','SND'=>'Saturday - Next Day Air','SND5'=>'Saturday - Next Day Air Early A.M.','SSC'=>'Saturday - 2nd Day Air',
			'ZZ1'=>'Worldwide Express','ZZ2'=>'Worldwide Expedited','ZZ90'=>'Worldwide Saver','ZZ11'=>'Standard (Canada)');
		break;

		//XPS credentials (HODAG)
		case 'XPS_dev_mode': return true; break;
		case 'XPS_method': return 'webhooks'; break;
		case 'XPS_key_webhooks': return accessDataEnc($req,$arg,$arg2); break;
		case 'XPS_key_api': return accessDataEnc($req,$arg,$arg2); break;
		
		#### ADMIN LOGIN & SETTINGS ####
      case 'adminConfig'://12-4-25 Inspire admin config opts - 5/7/26 SMEI combined mfa elements previously only set via _users panel session below
         $admConfOpts=array('noOrgAddress'=>0,'noOrgDesc'=>0,'pswdMinChars'=>10,'loginFailDeactivateCt'=>0,'loginDisableAutoPopulate'=>0,'loggedInUserShow'=>1,'adminAcctPubOpt'=>0,
         'pswdResetInterval'=>0,'firstLoginPswdResetReq'=>0,'strongPswdReq'=>0,'mfaLoginReq'=>0,'mfaTimeout'=>0,'mfaTimeOnly'=>1);
         return $arg?$admConfOpts[$arg]:$admConfOpts;
      break;
		#case 'loginTitle': $ret='<span class="emColor1">'.$_SERVER['HTTP_HOST'].'</span>';if(accessData('adminOnly')){$ret.='<br />Admin Login';}else{$ret.='<br />User Login';} return $ret; break;
		case 'loginTitle': $ret='<span class="emColor1">'.$_SERVER['HTTP_HOST'].'</span><br />Admin Login'; return $ret; break;
		//return the logout page for either admin or some other logout page - if $arg has value, it is an admin logout, otherwise return the default logout page here
		case 'logoutPage': return "/_libs/login.php"; break; #if($arg){return "/_libs/login.php";}else{return "/index.php";} break;
		//set the default number of record rows to show in the admin and order summary screens
		case 'defRecordRows': return 16; break;
		case 'defOrderRows': return 16; break;
		//return 1 if anyone passing through the access_router MUST be have had a userProfile definition created (found in some database)
		case 'reqUserProfile': return 1; break;
		//set the frame height of the top nav bar - different for adminOnly nav and full nav
		case 'navHeight': if(accessData('adminOnly')){return 73;}else{return 95;} break;
		//if the nav setup is ONLY for an admin control panel, return 1, otherwise return 0
		case 'adminOnly': return 1; break;
		//set the default navTop headline text
		case 'defNavTitle': return "Welcome"; break;
		//set the default accessArea for non adminPanel logins
		case 'defAccessArea': return "adminPanels"; break;
		//show the homesite URL as a text link in the top nav bar - return 1 or 0
		case 'showHomeLink': return 0; break;
		//add an admin switch link to the admin top bar if another admin should be accessible with the same credentials for the logged in user (setup for MAS)
		case 'adminCrosslink': return ''; break;
		case 'adminCrosslinkTitle': return ''; break;
		//indicate whether or not to force hide the google analytics login link
		case 'noAnalyticsLink': return 0; break;
		//indicate whether to display the google gmail login box on the admin login screen - return 1 or 0
		case 'gmailLogin': return 0; break;
		//show a master password field on the admin login
		case 'useMasterPswd': return accessData('sslPubKeyCheck'); break;
		//designate whether or not to use both name and password for login (return 2), or just userID (return 1)
		case 'loginFields': return 2; break;
		//set the display titles for both the userPswd and userID database columns
		case 'userIDTitle': return "User ID"; break;
		case 'userPswdTitle': return "Password"; break;
		//designate what field type to use for the login password (return 'password' or 'text')
		case 'passwordField': return 'password'; break;
		//whether or not the admin user passwords are stored as encrypted strings or hash (more secure) - added 8-1-19
		case 'adminPswdHash': return false; break;
		//extra HTML to show on the admin login page - setup for AIC/NFI
		case 'adminLoginCustomHTML': return ''; break;
		//indicate whether to hide admin user passwords on the admin user control panel display
		case 'hideUserPswd': return 1; break;
		//indicate an extra admin users database column to check to allow admin access - setup for AIC, checking traxDeleted
		case 'adminDenyColCk': return ''; break;
		//return true if admin landing page should show admin password reset
		case 'welcomePagePswdReset': return 1; break;
		//return true if login screen should display a request userID popup
		case 'requestID': return 0; break;
		//return true if lwe are displaying a help icon
		case 'showHelp': return 1; break;
		//additional user profile columns to save in the user profile session variable for this site
		case "profileData": return array(); break;
		//setup tabs that may or may not be accessable individually to the current user (these reflect the area tab names setup in the navSetup file)
		case 'tabAccess': return array();
		//if any additional query arguments need to be added to check out the current user, add them here
		case 'addlUserQuery': return ""; break;
		//setup master admin access - this exists outside of any database entries to allow hard coded admin access - generate these using the hash_gen.php admin script
		case 'masterUser': return accessDataEnc($req,$arg,$arg2); break;
		case 'masterPswd': return accessDataEnc($req,$arg,$arg2); break;
		case 'masterName': return accessDataEnc($req,$arg,$arg2); break;
		case 'masterEmail': return accessDataEnc($req,$arg,$arg2); break;
		//require the admin login to appear under https
		case 'loginHttps': return true; break;
		//require the admin to appear under https - this will default to true if the $_SESSION['maPswd'] variable has value, otherwise it may be specified here
		case 'adminHttps': return true; break;
		//global allow image grid insert option in admin HTML editors - requires css for flex image grid AND default image in _uploads/_defaults - 11/30/21 CGA
		case 'imageGridInsertOption': return true; break;
      #case 'adminLogoSmallAlt': return $GLOBALS['cscCA']?'small-ca.jpg':''; break;
      #case 'adminLogoNavAlt': return $GLOBALS['cscCA']?'admin-ca.png':''; break;
		
		#### ADMIN DEFAULT PANEL & GROUPING SETUP ####
		//designate the site setup & stats access control panel group
		case 'setupPanelGroup': return 'Setup/Accounts'; break;
		//admin user control panel title
		case 'userPanelGroup': return accessData('setupPanelGroup'); break;
		#case 'userPanelTitle': if(accessData('adminOnly')){return 'Admin Account';}else{return 'User';} break;
		case 'userPanelTitle': return 'Admin Account'; break;
      case 'panelFilterWidths': return 250; break; //4-18-23 TLC specify a particular standard filter input width for admin filters
		//indicate whether to display the site setup control panel - return 1 or 0
		case 'settingsPanelDisplay': return 1; break;
		case 'structurePanelDisplay': return 1; break;
		case 'structurePanelTitle': return 'Includes Editor'; break;
		case 'structurePanelGroup': return 'Setup/Accounts'; break;
		case 'adminLogDisplay': return 0; break;
		//indicate whether or not to record admin alts in the admin log
		case 'adminLogUpdate': return 0; break;
		//indicate whether or not to record admin alt detailed info in the admin log (smaller data table if this detail level is not needed)
		case 'adminLogSkipDetails': return 1; break;
      //12-4-25 Inspire - also record new record details
      case 'adminLogAllDetails': return 0; break;
		//dont show standard site setup inputs: site title, desc, default admin email, etc - return 1 or 0
		case 'disableStandardSetup': return 0; break;
		//dont show the rss, comments & share link options in the site setup - return 1 or 0
		case 'disableAdvancedSetup': return 0; break;
		case 'disableThreadSetup': return 0; break;
		//dont show the option to save thread records as PDF
		case 'disableSavePDF': return 0; break;
		//allow google analytics to track page views including hashtags
		case 'gaHashtagTracking': return 0; break;
		//for admin users with access to only ONE control panel, this controls direct access to that panel - record mod options will NOT be availble
		case 'singlePanelDirectAccess': return 0; break;
		//custom title for General Setup tab in site preferences panel
		case 'generalPrefsTitle': return ''; break;
		
		#### PAGE DIMENSION AND HTML EDITOR SETUP ####
		case 'siteWidth': return 980; break;
		//setup default overlay sizing
		case 'overlayW': return 600; break;
		case 'overlayH': return 500; break;
		//HTML Page editor options
		case 'HTMLeditorW': return 950; break;
		case 'HTMLeditorFullW': return 950; break;
		case 'HTMLeditorH': return 400; break;
		case 'HTMLeditorCSS': return "/__editor".($arg?$arg:"").".css"; break; //rerouted to editor css setup script by content/index.php file
		case 'HTMLcontentCSS': return "/_css/_content.css"; break; //direct link to basic content css without site structure CSS - for use in email styling, etc
		case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
		case 'HTMLeditorBtns2':return "bullist,numlist,|,outdent,indent,blockquote,hr,|,link,unlink,|,image,".
		(isset($_SESSION['sitePanels']['_media_uploads']) && empty($_SESSION['sitePanels']['_media_uploads']['filesOnly'])?"mgmedia,":"").
		((isset($_SESSION['sitePanels']['_media_uploads']) && empty($_SESSION['sitePanels']['_media_uploads']['mediaOnly'])) || isset($_SESSION['sitePanels']['_file_uploads'])?"mgfile,":"")."pasteword,pastetext,|,undo,redo,removeformat,codemirror,spellchecker"; 
		break; #,cleanup,code
		case 'HTMLeditorBtns3':return ""; break;
		case 'HTMLeditorPlugins':return "safari,spellchecker,style,paste,noneditable,codeprotect,inlinepopups,codemirror,mgmedia,mgfile"; break;
		#case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions,codemirror"; break;
		//whether or not the HTML editor should check and clean up HTML syntax - make false if using any empty divs or non-standard element attributes
		case 'HTMLeditorVerifyHTML': return true; break;
		//determine whether the HTML editor should insert a new paragraph or <br> when return key is pressed - if the current panel is found in the exception list, use <br />
		case 'HTMLeditorNewLine': return $arg2=='<br>'?'false':'true'; /*strpos('blog',$arg)!==false?($arg2=='<p>'?'false':'true'):($arg2=='<br>'?'false':'true');*/ break;
		//return root block tag type (p or div), or false for no block
		case 'HTMLeditorRootBlock': return 'p'; /*strpos('blog',$arg)!==false?false:'p';*/ break;
		case 'HTMLeditorShowGuides': return false; break; //whether or not to show visual guides for elements such as table cells
		case 'HTMLeditorPasteAsPlainText': return true; break; //whether or not to have any content pasted in as plain text by default
      case 'HTMLeditorNoTagConvert': return true; break; //whether or not to automatically convert &lt; to < and &gt; to > CavCom 6-10-24
		
		#### NEWSLETTER AND EMAIL TEMPLATE SETUP ####
		//whether or not to allow newsletters to appear onsite at all - if true, approved option is available in admin and eNewsletters are shown in the asset select list
		case 'newsletterShowOnsite': 
			if(!isset($GLOBALS['newsletterShowOnsiteSet'])){
				$enewsPgExists=@processDB('queryRowCt',("SELECT `id` FROM `_page_setup` WHERE `lookupURL`='enewsletters'"));
				$GLOBALS['newsletterShowOnsiteSet']=$enewsPgExists>0?'yes':'no';
			}
			return $GLOBALS['newsletterShowOnsiteSet']=='yes'?1:0; 
		break;
		case 'newsletterShowAll': return false; break; //whether or not to show all newsletters if a user goes to the enewsletters URL without any specific newsletter id - may be overrided by page editor 'threadHide' value
		case 'newsletterTemplate': return ''; break; #/content/templates/TFG-enewsletter.php'; break; //location of the newsletter template - may be a filepath or 'database' if template is stored in the site structure database
		case 'newsletterTemplatePDF': return ''; break; //location of shared newsletter PDF output template - used to wrap content in PDF safe HTML, and convert content if needed
		case 'newsletterTemplateGlobal': return false; //whether or not to use the newsletter template for all subscription based emails
		case 'HTMLnewsletterCSS': return '/_css/enewsletters.css'; break; //location of the newsletter template css - this is just the css for the enclosing template structure, not the content
		case 'HTMLnewsletterCSSGlobal': return true; //whether or not HTMLnewsletterCSS should be used for all emailed content, such as blog posts, regardless of extra HTML template availability
		case 'HTMLnewsletterEditorW': return 680; break;
		case 'HTMLnewsletterEditorH': return 440; break;
		case 'newsletterPdfOutputW': return 680; break;
		case 'newsletterAdminCC': return accessData('masterEmail').($_SESSION['masterPrefs']['nlSenderCC']=='yes'?','.clientData("mailTo_newsletter"):''); break; //CC this email address anytime an eNewsletter is sent
		
		## MAILER SETUP ##
		case 'mailerBounceAddress': return ""; break; //if used, should match the sender email domain, and MUST forward to mailbounce@insourcedns.com if used for newsletter bounce tracking
		case 'mailerLibrary': return ""; break; //alternate mailer library to use - leave blank for default
		case 'mailerTransport': return ""; break; //alternate transport to use - leave blank for default
		case 'mailerDevMode': return false; break; //true/false - when in dev mode, FAKE send email, and ALWAYS use local mailer script
		case 'mailerAutoRemote': return false; break; //true/false - when true, the remote mailer will ALWAYS be used when on local dev server - if false, remote mailer usage is determined per mail call
		case 'mailerKey': return base64_encode('mk'.rand(1000,9999).'|'.time()); break; //return the mailerKey for postMailerScript access
		case 'mailerScript': $mScript="msend2.php"; //this script file may change with updates, but the 'msend' filename prefix and the code below should ALWAYS remain the same
			return $arg=='include'?accessData('mailsetup').$mScript:'https://'.(accessData('liveSite')||accessData('mailerDevMode')?$_SERVER['HTTP_HOST']:'msnd.insourcemedia.com').'/'.$mScript;
		break;
		case 'mailerAltCreds': return ''; break; //optional alternate mcreds file to use for sending SMTP mail - used by inspiration point - useful for sending from a specific cPanel account with its own IP address to protect main server IP
      case 'mailerAltSendDomains': //11-10-22 - setup for SMEI to use DH emailer for AT&T email addresses in attempt to get around blacklist issues
         return array('ameritech.net','att.net','bellsouth.net','currently.com','flash.net','nvbell.net','pacbell.net','prodigy.net','sbcglobal.net','snet.net','swbell.net','wans.net'/*,'insourcemedia.com'*/); 
      break;
		case 'mailerAltLocalSend': return ''; break; //6-17-24 InspireSleep - allow use of specially added local PHPMailer scripts
		
		#### GENERAL STRUCTURE, ACCESS AND INFO VARIABLES ####
      case 'robotsDisallowAll': return false; break; //5-20-24 JSD
      case 'noPgUpdateDef': return false; break; //3-18-23 DBH
      case 'mailerLog': return false; break; //3-1-24 NFI
      case 'mailerLogAll': return false; break;
      case 'mailerLogOnly': return false; break;
      case 'mailerRecordToFile': return false; break;
		//whether or not all outgoing email should automatically reroute to the master admin address - for testing on the live server
		case 'emailToMasterAdminOnly': return accessData('liveServer')?false:true; break;
		//whether or not store (or other) remote file URLs that are fed to the file_download.php script are first read into that script and downloaded via PHP, or simply redirected - DBH 9-14-21 - useful with LW object storage
		case 'remoteFilesDirectDownload': return accessData('estoreSetup','remoteFilesDirectDownload'); break; 	
		//whether or not we show the global SEO inputs control panel - all page SEO titling, description and include code would be added via this control panel
		case 'globalMetaData': return false; break;
		//whether or not to update _clicktrack database with page visits - if a particular table is returned, or array of tables only collect data for pages from that table
		case 'trackPageVisits': return false; break; #array('blog');
		//whether or not to setup an array with all HTML content blocks from the content blocks database in the site index.php script ($contentBlocks array)
		case 'setupContentBlocksArray': return accessData('structurePanelDisplay'); break;
		//whether or not this site has any frontend components at all
		case 'noFrontend': return false; break;
		//whether or not this site uses the frontend InSource CMS system - controls whether or not some options are shown
		case 'noFrontendCMS': return false; break;
		//whether or not to automatically generate a sitemap.xml file - not needed for one-page long scroll sites
		case 'noSitemapXML': return accessData('devSite')?true:false; break;
		//whether or not to allow direct access to thread records if there is a parent page and it is unpublished - ex. direct blog post access when blog page is unpublished
		case 'allowItemAccessWhenParentUnpublished': return false; break;
		//whether or not jScrollPane is being used on this site
		case 'useJScrollPane': return false; break;
		//master override for recieving and processing email submissions to blog or other onsite thread system
		case 'allowEmailSubmissions': return true; break;
		//when no CMS based page is found, this controls whether or not .php and .html will be added to URLs and a filecheck is run to see if standard file versions of the URL can be found
		case 'checkForNonCMSpages': return true; break; 
		//when no CMS based page is found, this controls whether or not the system is allowed to look for a filematch in the _file_uploads or _media_uploads database & folder
		case 'checkForFileUploads': return true; break; 
		//controls whether or not files run through the _file_loader.php script will be minimized on output - usually set to true, but may cause trouble in some circumstances
		case 'minifyOutput': return accessData('liveServer')?true:false; break;
		//controls whether or not on-page gallery preference options are shown in the preferences control panel
		case 'onPageGalleries': return true; break; 
		//control whether the generateVideoStream() function will redirect to a video's URL, or directly read and output video data to the browser, obscuring video source
		case 'hideMediaSource': return true; break; 
		//if true, media embeds must follow session open video stream rule, which could be problematic so not currently in use - SMEI
		case 'protectMediaEmbeds': return false; break;
      //if true, direct link media URLs will play back on a browser page rather than overlay window - 2-15-24 SMEI
      case 'mediaPlaybackAsPage': return false; break; //false: standard overlay playback, true to play in blank page (with title and logo), or 'embed' to play as website page content
		//whether or not php gzip is available - determines type of tinyMCE that is loaded
		case 'php_gzip_unavailable': return false; break;
		//whether or not to show alert overlay input in the site setup panel
		case 'alertOverlayInputs': return true; break;
		//do NOT show global auto overlay setup prefs (when controlled per record in control panel) - 5/18/22 CavCom
		case 'hideGlobalOverlayPrefs': return true; break;
		//custom title for alert overlay site preferences options - 5/18/22 CavCom
		case 'globalOverlayTitle': return 'Marketing Overlay'; break;
		//return ssl encoding keys directory
		case 'sslKeysDir': return $_SERVER['DOCUMENT_ROOT']."/_admin/_security/_txt/"; break; 
		//return whether or not an SSL key has been setup for this website
		case 'sslPubKeyCheck': return file_exists(accessData('sslKeysDir')."pub.txt"); break; 
		//force the current page to appear under https - MAKE SURE TO INCLUDE ANY SENT GET VARIABLES
		case 'httpsReq': if(accessData('liveSite') && empty($_SERVER['HTTPS'])){header("Location: https://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']);} /* error_log('ssl req');*/ break;
      //force the current page to appear under http - MAKE SURE TO INCLUDE ANY SENT GET VARIABLES
      case 'httpReq': if(!empty($_SERVER['HTTPS'])){header("Location: http://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']);} break;
		//return correct permission settings for upload file and folders (755 works on CGI PHP based systems - local required 777)
		case 'uploadPerms': return accessData('liveServer')?0755:0755; break;
		//return a salt string for encryption purposes - DO NOT CHANGE ONCE A SITE IS LIVE!
		case 'getSalt': return accessDataEnc($req,$arg,$arg2); break;
		//general purpose encryption value - DO NOT CHANGE ONCE A SITE IS LIVE!
		case 'encstr': return accessDataEnc($req,$arg,$arg2); break;
		//return an encryption value if automatic file encryption is being offered on this site - DO NOT CHANGE ONCE A SITE IS LIVE!
		case 'fileEncstr': return accessDataEnc($req,$arg,$arg2); break;
		//if file encryption is available, this controls whether or not it is checked by default
		case 'fileEncDefChecked': return false; break;
		//send alerts at this interval -in this case one week (604800 seconds)
		case 'alertInterval': return 604800; break;
		//if calendar system is in use, some setup parameters may be set here
		case 'useCalConsultants': return 0; break;
		//return possible calendar event types
		case 'calEventTypes':
			return array('Single Event : Date Only'=>13,'Single Event : Single Day'=>1,'Single Event : Multi-Day'=>2,'Every Month'=>3,'Every Week'=>4,'Every Other Week'=>5,'Every 1st and 3rd Week'=>6,
			'Every 2nd and 4th Week'=>7,'Every Weekend'=>8,'Every Weekday'=>9,'Every Day'=>10,'Specific Dates'=>11,'CLEAR ALL EVENTS'=>12);
		break;
		//read requested site setup pref values into a _SESSION array IF that has not already been done in this page call
		case 'setupPrefs':
			if(!@$GLOBALS[$arg."Prefs_set"]){
				$retArray=array();
				//NOTE that the estore prefs have been moved into the master prefs database - the estore prefs should no-longer be called, so this is just for safety if I missed updating any script
				@$nRes=processDB('query',"SELECT `prefs` FROM `_site_setup` WHERE `name`='".($arg=='estore'?'master':$arg)."' LIMIT 1");
				if(@processDB('rowCt',$nRes)>0){@$nRow=processDB('assoc',$nRes); $retArray=unserialize($nRow['prefs']);}
				//if this is the estore prefs, OR masterPrefs and the estore is active, also add any estoreSetup data
				if($arg=='estore'||($arg=='master'&&(accessData('estoreActive')||accessData('estoreForcePrefs')))){$retArray=array_merge($retArray,accessData('estoreSetup'));}
				//setup session if not a return array request, otherwise immediately return the array
				if($arg2!==0&&$arg2=='retArray'){return $retArray;}else{$_SESSION[$arg.'Prefs']=$retArray;}
				//indicate that this preference has been set
				$GLOBALS[$arg."Prefs_set"]=1;
			}
			//return requested pref if applicable
			if($arg2!==0&&$arg2!='retArray'){return @$_SESSION[$arg.'Prefs'][$arg2];}
		break;
      default: //3-17-25 - move all standard access setup routines to shared_lib
         return standardAccessData($req,$arg,$arg2);
		break;
	}
}


function setupRouting($accessArea){
	//SPECIFIC ACCESS AREA ROUTING & SETUP
	global $goURL,$warning,$adminLogout;
	//split the accessArea into (possibly) more values to deliniate sub areas (ie - mainArea__subArea)
	$accessSplit=explode("__",$accessArea);
	switch($accessSplit[0]){
			
		case "adminPanels":
			//only allow admin users into this area
			if($_SESSION['admin']==0){
				$warning="You do not have admin access.";$adminLogout=1;
			}else{
				$goURL='/_libs/panel_setup.php?newPanel='.$_SESSION['defAdminPanel']."&";
				//$_SESSION['curPanel']=$_SESSION['defAdminPanel'];
			}
		break;
		
		case "guestAccess":
			//only allow guest users into this area
			if($_SESSION['userProfile']['type']!='guest'){
				$warning="You do not have guest area access.";
			}else{
				$goURL='/_panels/site/guest_access.php?';
			}
		break;
			
		case "siteHome":
			$goURL='/_panels/site/welcome.php?';
		break;
		
	}
}


function clientDataSetup(){clientData();}
function clientData($getData=""){
	if(!@$GLOBALS["clientDataSet"]){
		//set the clientDataSet value so we don't reprocess these values again
		$GLOBALS["clientDataSet"]=1;
		/*SITE SETUP DATA*/
		$clientData=array();
		//homesite URL value - which in some cases could be different than the current base URL
		$clientData["homesite_url"]="http://".$_SERVER['HTTP_HOST'];
		//exclude domains - used for contests or such where users with certain domain addresses must be exempted
		$clientData["exclude_domains"]=array(removeWWW($_SERVER['HTTP_HOST']),'insourcemedia.com');
		//email recipients
		$adminEmail=@$_SESSION['masterPrefs']['adminEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['adminEmail']):(accessData('masterEmail')?accessData('masterEmail'):"admin@".removeWWW($_SERVER['HTTP_HOST']));
		$adminSender=@$_SESSION['masterPrefs']['adminSenderEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['adminSenderEmail']):$adminEmail;
		$clientData["mailTo_help"]=accessData('masterEmail');
		$clientData["mailTo_error"]=accessData('masterEmail');
		$clientData["mailTo_errorPmt"]=accessData('masterEmail').($_SESSION['masterPrefs']['adminErrorEmail']?','.decryptData(accessData('encstr'),$_SESSION['masterPrefs']['adminErrorEmail']):'');
		$clientData["mailFrom_def"]=$adminSender;
		$clientData["mailTo_def"]=$adminEmail;
		$clientData["mailTo_reply"]=$adminEmail;
		$clientData["mailTo_admin"]=$adminEmail;
		$clientData["mailTo_alert"]=$adminEmail;#accessData('masterEmail');
		$clientData["mailTo_reqID"]=$adminEmail;
		$clientData["mailTo_userMsg"]=$adminEmail;
		$clientData["mailTo_bcc"]=@$_SESSION['masterPrefs']['adminBccEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['adminBccEmail']):$adminEmail;
		$clientData["mailTo_accountAlerts"]=@$_SESSION['masterPrefs']['acctAlertEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['acctAlertEmail']):$adminEmail;
		$clientData["mailTo_memberAlerts"]=@$_SESSION['masterPrefs']['memAlertEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['memAlertEmail']):$adminEmail;
		$clientData["mailTo_eventAlerts"]=@$_SESSION['masterPrefs']['eventAlertEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['eventAlertEmail']):$adminEmail;
		$clientData["mailTo_storeAlerts"]=@$_SESSION['masterPrefs']['estoreEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['estoreEmail']):$adminEmail;
		$clientData["mailTo_storeWaitingAlerts"]=@$_SESSION['masterPrefs']['estoreWaitEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['estoreWaitEmail']):$clientData["mailTo_storeAlerts"];
		$clientData["mailTo_storeInventoryAlerts"]=@$_SESSION['masterPrefs']['estoreInvEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['estoreInvEmail']):$clientData["mailTo_storeAlerts"];
		$clientData["mailTo_storeOrderTotalsAlerts"]=@$_SESSION['masterPrefs']['estoreOrdTotEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['estoreOrdTotEmail']):$clientData["mailTo_storeAlerts"];
		#$clientData["mailTo_donationAlerts"]=@$_SESSION['masterPrefs']['donationsEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['donationsEmail']):$adminEmail;
		$clientData["mailTo_blog"]=$clientData["mailFrom_blog"]=@$_SESSION['masterPrefs']['blogAdminEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['blogAdminEmail']):$adminEmail;
		$clientData["mailTo_newsletter"]=$clientData["mailFrom_newsletter"]=@$_SESSION['masterPrefs']['newsletterEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['newsletterEmail']):$adminEmail;
		$clientData["mailTo_calendar"]=$clientData["mailFrom_calendar"]=@$_SESSION['masterPrefs']['calendarEmail']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['calendarEmail']):$adminEmail;
		//put all this setup info into a session variable
		$_SESSION["clientData"]=$clientData;
	}
	//return requested data
	if($getData){
		//if emailToMasterAdminOnly==1, then recipients will be altered in the email_setup script, so always allow real values to be returned in case they are sending values - helpful for testing
		return strpos($getData,'mail')===false||((accessData('liveServer')||accessData('emailToMasterAdminOnly'))&&@$_SESSION["clientData"][$getData])?$_SESSION["clientData"][$getData]:accessData('masterEmail');
	}else{
		//otherwise return the entire clientData array
		return $_SESSION["clientData"];
	}
}


function sitePanelSetup(){
	/*AVAILABLE ADMIN CONTROL PANELS*/
	if(!@$GLOBALS["sitePanelsSet"]){
	
		$_SESSION['sitePanels']=array(); //reset site panels array
		
		## SETUP STANDARD ADMIN SPECIFIC PANELS ##
		$_SESSION['sitePanels']['_welcome']=array('plr'=>'&#x00bb; Select an Area&nbsp;','sgl'=>'Record','btn'=>'Records','mod'=>'0');
		//add the admin users panel (always present and always the first item)
		$_SESSION['sitePanels']['_users']=array('group'=>accessData('userPanelGroup'),'plr'=>accessData('userPanelTitle')."s",'sgl'=>accessData('userPanelTitle'),'btn'=>accessData('userPanelTitle')."s",'mod'=>"1");
		#'firstLoginPswdResetReq'=>0,'strongPswdReq'=>0,'mfaLoginReq'=>0,'mfaTimeout'=>60,'mfaTimeOnly'=>0); - moved to adminConfig above
		//add the setup, structure and log panels if required
		if(accessData('settingsPanelDisplay')){$_SESSION['sitePanels']['_site_setup']=array('group'=>accessData('setupPanelGroup'),'lst'=>"Site Preferences",'plr'=>"Site Preferences",'sgl'=>"Site Preferences",'btn'=>"Site Preferences",'mod'=>"0");}
		//add sitewide password access if requested - 1-26-22 NOPAIN
		if(accessData('structure','sitePswds')){$_SESSION['sitePanels']['_site_pswds']=array('group'=>accessData('setupPanelGroup'),'plr'=>"Site Passwords",'sgl'=>"Site Password",'btn'=>"Site Passwords",'mod'=>1);}
		if(accessData('structurePanelDisplay')){
			$structureTitle=accessData('structurePanelTitle')?accessData('structurePanelTitle'):'Site Structure';
			$structureGroup=accessData('structurePanelGroup')?accessData('structurePanelGroup'):accessData('setupPanelGroup');
			$_SESSION['sitePanels']['_text_blocks']=array('group'=>$structureGroup,'plr'=>"Resource",'sgl'=>"Resource",'btn'=>"Resource",'lst'=>$structureTitle,'ptl'=>'Content Blocks','mod'=>0,'panelFile'=>'_content_editor');
		}	
		if(accessData('globalMetaData')){$_SESSION['sitePanels']['_global_metadata']=array('group'=>accessData('setupPanelGroup'),'plr'=>"Metadata Editor",'sgl'=>"Metadata Editor",'btn'=>"Metadata Editor",'mod'=>0);}
		#$_SESSION['sitePanels']['_redirects']=array('group'=>accessData('setupPanelGroup'),'plr'=>"301 Redirects",'sgl'=>"301 Redirects",'btn'=>"301 Redirects",'mod'=>1);
		if(accessData('adminLogDisplay')){$_SESSION['sitePanels']['_admin_log']=array('group'=>accessData('setupPanelGroup'),'plr'=>"Admin Log",'sgl'=>"Admin Log",'btn'=>"Admin Log",'mod'=>"0");}
		## END STANDARD ADMIN SPECIFIC PANELS ##
		
		#category setup options: 'catDesc'=>1,'catToggle'=>'test toggle title','catLink'=>'/menu/#<CAT>'
		#$_SESSION['forcePrefs']['blog']='news'; //force preference panel appearance - for example, if we're using the blog panel_file and setting up a blog, but it is labeled 'news', this tells the system that the 'news' area is really an alias for the blog
		#$_SESSION['forcePrefs']['ticker']=1;
		#$_SESSION['forcePrefs']['noSlideshowOpts']=1;
		
		####### CURRENT SITE PANEL SETUP DATA (see _function_reference for options) #########
		
		$_SESSION['sitePanels']['_usracts']=array('group'=>accessData('setupPanelGroup'),'plr'=>"User Accounts",'sgl'=>"User Account",'btn'=>"User Accounts",'mod'=>1,'hideSignupCol'=>0,'allowUserUpload'=>0,'enewsReportCt'=>1,'combineContactDisplay'=>0,
		'loginPagesAcctDirectLinks'=>0,
		#'categorized'=>1,'multiCats'=>0,'catItemsTitle'=>'Partners','subCats'=>1,'multiSubCats'=>0,'noDispOrder'=>1, //NON subscription-based user account categorization
		'categorized'=>0,'multiCats'=>0,'catTitle'=>'Subscription','catTitlePlr'=>'Subscriptions','catItemsTitle'=>'Subscribers','catReset'=>'reset','catExportCols'=>1, //categorization here is used to manage newsletter lists
		'userData'=>0,/*'txtMsgMarketing'=>'twilio',*/'subscriptionOpts'=>array('newsletter'=>'Mailing List','blog'=>'Blog Post'/*,'ref|journals'=>'Journals'*/),'cronSubscriptions'=>array('blog'/*,'journals'*/),'hideSubscriptionPrefs'=>0,'hideAcctHttpsPrefs'=>0);
		
		#$_SESSION['sitePanels']['alert_callouts']=array('group'=>accessData('setupPanelGroup'),'plr'=>"Alert Overlays",'sgl'=>"Alert Overlay",'btn'=>"Alert Overlays",'mod'=>1,"categorized"=>0,'panelFile'=>'_callouts',
		#'noDispOrder'=>0,'noImage'=>1,'showDateRange'=>1,'pgLink'=>0,'descOrder'=>0,'description'=>1,'descriptionHTML'=>1,'showWidth'=>1,'defWidth'=>450,'showTitle'=>1,'titleOneLine'=>1);
		
		$_SESSION['sitePanels']['_user_uploads']=array('group'=>accessData('setupPanelGroup'),'plr'=>"User Uploads",'sgl'=>"User Upload",'btn'=>"User Uploads",'mod'=>0,'categorized'=>1,'catTitle'=>'Upload');
		
		$_SESSION['sitePanels']['enewsletters']=array('group'=>'eNewsletters','plr'=>"eNewsletters",'sgl'=>"eNewsletter",'btn'=>"eNewsletters",'mod'=>1,'allowSaveAs'=>1,'csvUpload'=>0,'panelFile'=>'_enewsletters','pdfSave'=>0,'author'=>0,'ticker'=>0);
		if(accessData('newsletterShowOnsite')){
			$_SESSION['sitePanels']['enewsletters']['assetOps']=array('plr'=>'newsletters','sgl'=>'newsletter','title'=>'Link to eNewsletter','titleCol'=>'title','pgActionReq'=>1,'altRefType'=>0/*,'noSitemap'=>1*/);
			$_SESSION['sitePanels']['enewsletters']['threadOps']=array('noComments'=>1,'noRSS'=>0,'noShare'=>0,'noPermalink'=>0,'noEmail'=>0,'pdfSave'=>1);
			$_SESSION['sitePanels']['enewsletters']['searchOps']=array(1,0,0,'title','eNewsletters',array('title','actionContent'));
		}
		
		$_SESSION['sitePanels']['_page_setup']=array('group'=>'Site Content','plr'=>"Site Pages",'sgl'=>"Site Page",'btn'=>"Site Pages",'lst'=>'Page Editor','mod'=>1,"allowSaveAs"=>0,'allowPreview'=>1,'pgRecAltTitle'=>'', //use if records should be called something other than 'page'
		#'imgCropSelect'=>1,'noCaptions'=>1,'noAltTags'=>0, //extra config for mulit-image uploader
		'acctReqRecTitle'=>'Account Required','acctReqTblTitle'=>'Acct<br />Req','no_add_opt'=>0,'no_delete_opt'=>0,'no_reorder_opt'=>0,'tabletNavTitle'=>0,'noTabletSubnavOpt'=>0,'pgAltGroupTitle'=>'','noAdvancedConfig'=>0,'defBranchSelect'=>'','imageGridInsert'=>1,
		/*,'showUpload'=>array(displayName, uploadDir, fileCol, updateTable, allowOverwrite)*/);
		$_SESSION['sitePanels']['_page_setup']['assetOps']=array('plr'=>'site_pages','sgl'=>'site_page','title'=>'Link to Site Page','titleCol'=>'title','pgActionReq'=>1,'altRefType'=>0,'listByDispOrder'=>0); //listByDispOrder controls whether page selects are alphabetical or dispOrdered);
		$_SESSION['sitePanels']['_page_setup']['searchOps']=array(1,0,0,'title','Site Pages',array('title','pageURL','actionContent','description'));
		
		$_SESSION['sitePanels']['special_giving']=array('group'=>'Giving/Buying','plr'=>"Special Giving Pages",'sgl'=>"Special Giving Page",'btn'=>"Special Giving Pages",'mod'=>1);
		$_SESSION['sitePanels']['special_giving']['assetOps']=array('plr'=>'special_giving','sgl'=>'special_giving','title'=>'Link to Special Giving Page','titleCol'=>'title','pgActionReq'=>0,
		'pageLinkInSitemap'=>1,'lookupURL'=>1,'hideLinkPage'=>1,'hidePageID'=>1,'sslReq'=>1,'linkPage'=>'special-giving'); //NOTE - these values allow for SHORT URL's - which do NOT include linkPage or record ID
		#$_SESSION['sitePanels']['special_giving']['threadOps']=array('noComments'=>1,'noRSS'=>0,'noShare'=>0,'noPermalink'=>0,'showRows'=>1000,'pdfSave'=>0);
		$_SESSION['sitePanels']['special_giving']['searchOps']=array(1,0,0,'title','Special Giving Pages',array('title','actionContent','myimg_1'));
		
		$_SESSION['sitePanels']['blog']=array('group'=>'Site Content','plr'=>"Blog Posts",'sgl'=>"Blog Post",'btn'=>"Blog Posts",'lst'=>'Blog Posts','ptl'=>'Blog Posts','mod'=>1,'pgLink'=>1,'ticker'=>0,'panelFile'=>'_blog','nextPrevUseTitle'=>0,'noBlogPrefs'=>0,
		'showSummary'=>1,/*'showKeywords'=>0,*/'showRelatedPosts'=>0,'noAuthors'=>1,'noDefAuthor'=>0,'noDispOrder'=>1,'noTags'=>1,'tagMultiSelect'=>0,'tagFindReplace'=>1,'noCategories'=>1,'multiCats'=>0,'postTime'=>0,'image'=>1,'imgCropSelect'=>0,'noSitemapOpt'=>0,
		'catTitle'=>'Blog','catToggle'=>'','catLink'=>1,'catImage'=>0,'tagDispTitle'=>'Tags','catDispTitle'=>'Categories','single_author_access'=>1,'allowPreview'=>1,'allowEmailContrib'=>0,'pageTitle'=>0,'htmlDownload'=>0,'noFeatured'=>1,'noMonthSelect'=>1,'imageGridInsert'=>1
		/*,'editorWidth'=>680,'showUpload'=>array(displayName, uploadDir, fileCol, updateTable, allowOverwrite)*/);
		$_SESSION['sitePanels']['blog']['assetOps']=array('plr'=>'blog_posts','sgl'=>'blog_post','title'=>'Link to Blog Post','titleCol'=>'title',
		/*'sortCol'=>'date',*/'dateCol'=>'date','sortDir'=>'DESC','pgActionReq'=>0,'altRefType'=>0/*,'pageLinkInSitemap'=>1,'lookupURL'=>1,'hideLinkPage'=>0,'hidePageID'=>1*/);
		$_SESSION['sitePanels']['blog']['threadOps']=array('noComments'=>0,'noRSS'=>0,'noShare'=>0,'noPermalink'=>0,'noEmail'=>0,'pdfSave'=>1,'showHitCount'=>0);
		$_SESSION['sitePanels']['blog']['searchOps']=array(1,0,0,'date','Blog Posts',array('title','tags','actionContent'));
		#$_SESSION['sitePanels']['blog']['altDB']=array("","","","some_dbname"); //value order here reflects argument order for connectDB() function
		
		$_SESSION['sitePanels']['blog_banners']=array('group'=>'Blog Content','plr'=>"Blog Banners",'sgl'=>"Blog Banner",'btn'=>"Blog Banners",'mod'=>1,'categorized'=>1,'noEditCats'=>0,'lgW'=>260,'lgH'=>500,'smW'=>125,'smH'=>125,
		"allowSaveAs"=>0,'showItemBackBtn'=>1,'htmlInput'=>0,'description'=>1,'noImage'=>0,'showDateRange'=>1,'clickTrack'=>1,'panelFile'=>'_carousel');
		
		$_SESSION['sitePanels']['home_callouts']=array('group'=>'Site Content','plr'=>"Home Callouts",'sgl'=>"Home Callouts",'btn'=>"Home Callouts",'mod'=>1,'panelFile'=>'_callouts','noDispOrder'=>0,'shareImages'=>0,
		'showDateRange'=>0,'showPosOpts'=>0,'showPosMove'=>0,'showAction'=>1,'showLinkTitle'=>1,
		'showTitle'=>1,'titleOneLine'=>0,'titleMaxLength'=>0,'titleColor'=>0,'adminOnlyTitle'=>0,
		'showSubtitle'=>1,'subtitleOneLine'=>0,'subtitleMaxLength'=>0,'subtitleColor'=>0,'description'=>1,'descMaxLength'=>0);
		
		$_SESSION['sitePanels']['press']=array('group'=>'Site Content','plr'=>"Press Images",'sgl'=>"Press Image",'btn'=>"Press Images",'mod'=>1,'panelFile'=>'_image_singles');
		
		$_SESSION['sitePanels']['carousel']=array('group'=>'Site Content','plr'=>"Carousel Items",'sgl'=>"Carousel Item",'btn'=>"Carousel Items",'lst'=>"Homepage Carousel",'ptl'=>"Homepage Carousel",'mod'=>1,"allowSaveAs"=>1,
		'showItemBackBtn'=>1/*,'editorWidth'=>540*/,'htmlInput'=>0,'showDateRange'=>1,'description'=>1,'noImage'=>0,'showLinkTitle'=>0,'panelFile'=>'_carousel');
		
		$_SESSION['sitePanels']['news']=array('group'=>'Site Content','plr'=>"News Items",'sgl'=>"News Item",'btn'=>"News Items",'mod'=>1,'pgLink'=>1,'nextPrevUseTitle'=>1,'imageGridInsert'=>1,'noSitemapOpt'=>0,
		"categorized"=>0,"ticker"=>0,"image"=>1,'noDispOrder'=>1,'noDate'=>0,'showDateRange'=>0,'author'=>0,'htmlOnly'=>1,'panelFile'=>'_news');
		$_SESSION['sitePanels']['news']['assetOps']=array('plr'=>'news','sgl'=>'news_item','title'=>'Link to News Item','titleCol'=>'title','dateCol'=>'date','sortDir'=>'DESC','pgActionReq'=>1,'altRefType'=>"divHash");
		$_SESSION['sitePanels']['news']['threadOps']=array('noComments'=>0,'noRSS'=>0,'noShare'=>0,'noPermalink'=>1);
		$_SESSION['sitePanels']['news']['searchOps']=array(1,0,0,'date','News',array('title','actionContent'));
		
		$_SESSION['sitePanels']['testimonials']=array('group'=>'Site Content','plr'=>"Testimonials",'sgl'=>"Testimonial",'btn'=>"Testimonials",'mod'=>1,'pgLink'=>1,'panelFile'=>'_testimonials',
		'noDispOrder'=>0,'pgSelect'=>0,'summary'=>1,'summaryOneLine'=>1,'summaryTitle'=>'Title','image'=>0,'author'=>1,'authorEmail'=>0,'showProdAssoc'=>0,'hideTextNotes'=>0);
		$_SESSION['sitePanels']['testimonials']['assetOps']=array('plr'=>'testimonials','sgl'=>'testimonial','title'=>'Link to Testimonial','titleCol'=>'title'/*'credit'*/,'pgActionReq'=>1,'altRefType'=>'pageHash');
		$_SESSION['sitePanels']['testimonials']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1,'showRows'=>10000);
		$_SESSION['sitePanels']['testimonials']['searchOps']=array(1,0,0,'dispOrder','Testimonials',array('title','actionContent','myimg_1'));
		
		$_SESSION['sitePanels']['faqs']=array('group'=>'Site Content','plr'=>"FAQs",'sgl'=>"FAQ",'btn'=>"FAQs",'mod'=>1,"categorized"=>0,'pgLink'=>1,'descOrder'=>1,'panelFile'=>'_faqs','noDispOrder'=>0);
		$_SESSION['sitePanels']['faqs']['assetOps']=array('plr'=>'faqs','sgl'=>'faq','title'=>'Link to FAQ','titleCol'=>'title','pgActionReq'=>0,'altRefType'=>'divHash'/*'catHash'*/);
		$_SESSION['sitePanels']['faqs']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1,'showRows'=>1000);
		$_SESSION['sitePanels']['faqs']['searchOps']=array(1,0,0,'dispOrder','FAQs',array('title','actionContent'));
		
		$_SESSION['sitePanels']['bios']=array('group'=>'Site Content','plr'=>"Staff Bios",'sgl'=>"Staff Bio",'btn'=>"Staff Bios",'mod'=>1,"categorized"=>0,'noDispOrder'=>0,'catImage'=>0,'panelFile'=>'_bios','position'=>1,'email'=>1,'phone'=>1);
		$_SESSION['sitePanels']['bios']['assetOps']=array('plr'=>'bios','sgl'=>'bio','title'=>'Link to Staff Bio','titleCol'=>'firstName,lastName','pgActionReq'=>0,'altRefType'=>'floatHash'/*,'pageLinkInSitemap'=>1,'lookupURL'=>1,'hideLinkPage'=>1,'hidePageID'=>1*/);
		$_SESSION['sitePanels']['bios']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1,'showRows'=>1000);
		$_SESSION['sitePanels']['bios']['searchOps']=array(1,0,0,'lastName','Staff Bios',array('firstName','lastName','position','bio','myimg_1'));
		
		$_SESSION['sitePanels']['calendar']=array('group'=>'Site Content','plr'=>"Events",'sgl'=>"Event",'btn'=>"Events",'lst'=>"Events Calendar",'ptl'=>"Events Calendar",'mod'=>1,'allowSaveAs'=>1,
		'noDispOrder'=>1,'categorized'=>1,'multiCats'=>1,'catItemTitle'=>'Events','location'=>1,'locFieldInput'=>0,'htmlOnly'=>1,'gridShowCats'=>1,/*'showCalloutOpts'=>1,*/'panelFile'=>'_calendar'/*,'editorWidth'=>540*/);
		$_SESSION['sitePanels']['calendar']['assetOps']=array('plr'=>'events','sgl'=>'event','title'=>'Link to Calendar Event','titleCol'=>'title','pgActionReq'=>0,'altRefType'=>0);
		$_SESSION['sitePanels']['calendar']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>0);
		$_SESSION['sitePanels']['calendar']['searchOps']=array(1,0,0,'startDate','Calendar Events',array('title','actionContent'));
		
		### eStore panels ###
		
		if(accessData('estoreActive')){
			#$_SESSION['sitePanels']['_estore_storefinder']=array('group'=>'Site Content','plr'=>"Retailers",'sgl'=>"Retailer",'btn'=>"Retailers",'autoGeocode'=>1,'mod'=>1,'linkPage'=>'retailers',
			#'autoGeocode'=>0,'country'=>0,'singleAddress'=>0/*,'customColsCSV'=>array('distributor','online')*/);
			
			$_SESSION['sitePanels']['_estore_items']=array('group'=>'Online Store','plr'=>"Store Items",'sgl'=>"Store Item",'btn'=>"Store Items",'mod'=>1,'allowSaveAs'=>0,'customURL'=>0,'listByItemNum'=>0, //listByItemNum controls display in item select lists
			'dispOrderSlotSize'=>3,'customOptsTop'=>1,'noDispOrder'=>accessData('estoreSetup','noDisplayOrder'),'tagFindReplace'=>$_SESSION['masterPrefs']['relatedItems']&&!$_SESSION['masterPrefs']['hideTagsInput']?1:0,
			'categorized'=>accessData('estoreSetup','shopCategorized'),'multiCats'=>accessData('estoreSetup','shopMultiCats'),'secondaryCats'=>accessData('estoreSetup','shopSecondaryCats'),'catTitle'=>'Store','catLink'=>'/estore/',
			'useCatInItemURL'=>0,'titleMultiLine'=>1,/*'catToggle'=>'Show Subnav','catToggle2'=>'Show Mobile',*/'catField'=>$_SESSION['masterPrefs']['shopSaleCatsCustomOrder']?'Sale&nbsp;Area Order':'',
			'catTitleExact'=>'Categories','subcatTitleExact'=>'Subcategories','showItemImageSync'=>($_SESSION['userProfile']['masterUser']?1:0),'showRemoteInventorySyncOpt'=>0,
			'catDesc'=>accessData('estoreSetup','shopCatDescription'),'catImage'=>accessData('estoreSetup','shopCatHeaderImg'),'subcatTitle'=>'Store','subcatLink'=>0,
			'subCatGroups'=>accessData('estoreSetup','shopSubCatGroups'),'subCats'=>accessData('estoreSetup','shopSubCats'),'multiSubCats'=>accessData('estoreSetup','shopMultiSubCats'),'subCatFindReplace'=>1, #accessData('estoreSetup','shopSubCatGroups')?0:1,
			'csvTitle'=>'Item Records'/*,'csvScript'=>($_SESSION['userProfile']['masterUser']?'_estore_items_csv_zubaz.php':''),'csvNoUpdate'=>1,'csvNoAddNew'=>0*/);
			
			$_SESSION['sitePanels']['_estore_items']['assetOps']=array('plr'=>'store_items','sgl'=>'store_item','title'=>'Link to Store Item','titleCol'=>'title',
			'assetImgCol'=>'myimg_play','pgActionReq'=>1,'linkPage'=>'estore','altRefType'=>accessData('estoreSetup','directLinkRef')/*,'hideLinkPage'=>1,'hidePageID'=>1,'sslReq'=>1*/);
			$_SESSION['sitePanels']['_estore_items']['searchOps']=array(1,0,0,'dispOrder','Store Items',array('title','description','myimg_play'));
			
			if(accessData('estoreSetup','productDescDB')){
				$_SESSION['sitePanels']['_estore_item_descriptions']=array('group'=>'Online Store','plr'=>"Item Descriptions",'sgl'=>"Item Description",'btn'=>"Item Descriptions",'ptl'=>"Standard Item Descriptions",'mod'=>1);	
			}
			
			#$_SESSION['sitePanels']['_estore_size_charts']=array('group'=>'Online Store','plr'=>"Sizing Charts",'sgl'=>"Sizing Chart",'btn'=>"Sizing Charts",'mod'=>1);	
			
			if(accessData('estoreSetup','shopCollections')){
				$_SESSION['sitePanels']['_estore_collections']=array('group'=>'Online Store','plr'=>"Collections",'sgl'=>"Collection",'btn'=>"Collections",'mod'=>1,'image'=>1,'noDispOrder'=>0,'icon'=>0);
				$_SESSION['sitePanels']['_estore_collections']['assetOps']=array('plr'=>'store_collections','sgl'=>'store_collection','title'=>'Link to Store Collection','titleCol'=>'title','pgActionReq'=>1,'linkPage'=>'estore','altRefType'=>'estoreCategory');
				$_SESSION['sitePanels']['_estore_collections']['searchOps']=array(1,0,0,'dispOrder','Collections',array('title','description','libimg_banner'));
			} if(accessData('estoreSetup','thumbCallouts')){
				$_SESSION['sitePanels']['_estore_callouts']=array('group'=>'Online Store','plr'=>"Callouts",'sgl'=>"Callout",'btn'=>"Callouts",'lst'=>'Store Callouts','ptl'=>'Callout Thumbnails','mod'=>1,'panelFile'=>'_callouts','noDispOrder'=>1,'showTitle'=>1,'showAction'=>1);
			} if(accessData('estoreSetup','promosActive')){
				$_SESSION['sitePanels']['_estore_promotions']=array('group'=>'Online Store','plr'=>"Promotions",'sgl'=>"Promotion",'btn'=>"Promotions",'mod'=>1);
			} if(/*!accessData('estoreSetup','bulkDiscountsPerItem') && */(accessData('estoreSetup','bulkCostDiscounts') || accessData('estoreSetup','bulkShipDiscounts'))){
				$_SESSION['sitePanels']['_estore_bulk_discounts']=array('group'=>'Online Store','plr'=>"Bulk Discounts",'sgl'=>"Bulk Discounts",'btn'=>"Bulk Discounts",'mod'=>1);
			} if(accessData('pmtFreqActive') && (accessData('saveUpdatePmtData') || (!accessData('gatewayRecurringUpdates') && !accessData('pmtFreqUseOnsitePmtData')))){
				$_SESSION['sitePanels']['_estore_txn_updates']=array('group'=>'Online Store','plr'=>"Order Updates",'sgl'=>"Order Update",'btn'=>"Order Updates",'ptl'=>'Order Payment &amp; Terms Updates','mod'=>0,'noEdit'=>1,'noDel'=>1);
			}
		
			#$_SESSION['sitePanels']['_estore_ship_alerts']=array('group'=>'Online Store','plr'=>"Shipping Alerts",'sgl'=>"Shipping Alert",'btn'=>"Shipping Alerts",'mod'=>1);
			
			$_SESSION['sitePanels']['_estore_transactions']=array('group'=>'Online Store','plr'=>"Placed Orders",'sgl'=>"Placed Order",'btn'=>"Placed Orders",'mod'=>1);
		}
		
		$_SESSION['sitePanels']['text_messages']=array('group'=>'Online Store','lst'=>'Text Messages','ptl'=>'Marketing Text Messages','plr'=>'Text Messages','sgl'=>"Text Message",'btn'=>"Text Message",'mod'=>1,'autoOptOut'=>'Reply STOP to opt out','panelFile'=>'_text_messages');	

		$_SESSION['sitePanels']['_form_setup']=array('group'=>'Site Forms','plr'=>"Site Forms",'sgl'=>"Site Form",'btn'=>"Site Forms",'lst'=>"Form Builder",'ptl'=>"Form Builder",
		'mod'=>1,'allowSaveAs'=>1,'noDispOrder'=>1,'allowPreview'=>1,'emailOnly'=>0,'showInThread'=>1);
		$_SESSION['sitePanels']['_form_setup']['assetOps']=array('plr'=>'forms','sgl'=>'form','title'=>'Link to Form Page','titleCol'=>'title','pgActionReq'=>0,'altRefType'=>0/*,'linkPage'=>'forms'*/);
		$_SESSION['sitePanels']['_form_setup']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1);
		$_SESSION['sitePanels']['_form_setup']['searchOps']=array(1,0,0,'dispOrder','Forms',array('title','introTxt','myimg_1'));
		
		$_SESSION['sitePanels']['_form_data']=array('group'=>'Site Forms','plr'=>"Form Submissions",'sgl'=>"Form Submission",'btn'=>"Form Submissions",'lst'=>"Form Submissions",'mod'=>0,'noEdit'=>1,'noDel'=>0);
		
		### asset library panels ###
		
		$_SESSION['sitePanels']['_file_uploads']=array('group'=>'Asset Libraries','plr'=>"File Resources",'sgl'=>"File Resource",'btn'=>"File Resources",'mod'=>1,'allowSaveAs'=>0,'showPlainLink'=>1,'thumbnails'=>0,'loginReq'=>0,
		"categorized"=>0,'catTitle'=>'File','showPath'=>0,'showUpload'=>0,'showScan'=>0,'description'=>0,'emailAlerts'=>0,'noDispOrder'=>0,'showInThread'=>1,'threadTitle'=>'','descOrder'=>0,'showDateRange'=>0,'showEncryption'=>0);
		$_SESSION['sitePanels']['_file_uploads']['assetOps']=array('plr'=>'files','sgl'=>'file','title'=>'Download File','titleCol'=>'title','sortCol'=>'title'/*'dispOrder'*/,'pgActionReq'=>0,'altRefType'=>0,'linkPage'=>'');
		$_SESSION['sitePanels']['_file_uploads']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1,'showRows'=>10000,'skipLoginCk'=>0);
		$_SESSION['sitePanels']['_file_uploads']['searchOps']=array(1,0,0,'dispOrder','File Library',array('title','description','libfile_1'));
		
		$_SESSION['sitePanels']['_media_uploads']=array('group'=>'Asset Libraries','lst'=>"Files &amp; Media",'ptl'=>"Files &amp; Media Resources",'plr'=>"Files &amp; Media",'sgl'=>"File/Media",'btn'=>"Files &amp; Media",'mod'=>1,'allowSaveAs'=>0,
		'hideFileSelect'=>0,'showEmbedInput'=>1,"categorized"=>1,'catTitle'=>'Resource','showSubcat'=>0,'mediaOnly'=>0,'filesOnly'=>0,'thumbnails'=>1,'description'=>1,'noDispOrder'=>0,'showUpload'=>0,'showScan'=>0,'showInThread'=>0,'descOrder'=>0);
		$_SESSION['sitePanels']['_media_uploads']['assetOps']=array('plr'=>'media_overlay','sgl'=>'media_overlay','title'=>'Overlay Media','titleCol'=>'title'/*,'sortCol'=>'dispOrder'*/,'assetImgCol'=>'myimg_play','pgActionReq'=>0,'altRefType'=>0,'linkPage'=>'');
		$_SESSION['sitePanels']['_media_uploads']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1,'showRows'=>10000);
		$_SESSION['sitePanels']['_media_uploads']['searchOps']=array(1,0,0,'dispOrder','Media Resources',array('title','description','myimg_play'));
		
		$_SESSION['sitePanels']['podcasts']=array('group'=>'Asset Libraries','lst'=>'Audio Podcasts','ptl'=>'Audio Podcasts','plr'=>"Podcasts",'sgl'=>"Podcast",'btn'=>"Podcasts",'mod'=>1,'allowSaveAs'=>0,'panelFile'=>'_podcasts');
		$_SESSION['sitePanels']['podcasts']['assetOps']=array('plr'=>'podcasts','sgl'=>'podcast','title'=>'Link to Podcast','titleCol'=>'title','pgActionReq'=>0,'altRefType'=>'media'/*'pageHash'*/);
		$_SESSION['sitePanels']['podcasts']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1,'showRows'=>10000);
		$_SESSION['sitePanels']['podcasts']['searchOps']=array(1,0,0,'date','Podcasts',array('title','description'));
		
		$_SESSION['sitePanels']['_gallery_uploads']=array('group'=>'Asset Libraries','plr'=>"Image Galleries",'sgl'=>"Image Gallery",'btn'=>"Image Galleries",'mod'=>1,'allowSaveAs'=>0,
		'description'=>0,'separateThumb'=>0,'categorized'=>0,'noDispOrder'=>0,'showInThread'=>0,'shareImages'=>0,'lastImgThumb'=>0,'noGalleryPgLinks'=>0);
		$_SESSION['sitePanels']['_gallery_uploads']['assetOps']=array('plr'=>'gallery_overlay','sgl'=>'gallery_overlay','title'=>'Overlay Gallery','titleCol'=>'title'/*,'sortCol'=>'dispOrder'*/,'assetImgCol'=>'myimg_play','pgActionReq'=>0,'altRefType'=>0);
		$_SESSION['sitePanels']['_gallery_uploads']['threadOps']=array('noComments'=>1,'noRSS'=>1,'noShare'=>1,'noPermalink'=>1,'showRows'=>10000);
		$_SESSION['sitePanels']['_gallery_uploads']['searchOps']=array(1,0,0,'dispOrder','Image Galleries',array('title','description','myimg_play'));
		
		####### UNUSED SITE PANEL SETUP DATA #########
		
		#$_SESSION['sitePanels']['_folder___image_uploads']=array('group'=>'Asset Libraries','plr'=>"Images",'sgl'=>"Image",'btn'=>"Images",'lst'=>"Image Uploads",'mod'=>1,'allowSaveAs'=>0,'showPath'=>0,'shortLink'=>'','showUpload'=>1,'showScan'=>0);
		
		#$_SESSION['sitePanels']['projects']=array('group'=>'Site Content','plr'=>"Project Content Blocks",'sgl'=>"Project Content Block",'btn'=>"Project Content Blocks","ptl"=>"Project Categories &amp; Content Blocks","lst"=>"Project Editor","ctl"=>"projects database",
		#'mod'=>1,'descOrder'=>1,/*'pgLink'=>1,*/'noCaptions'=>1,'categorized'=>1,'catTitle'=>'Project','catDesc'=>1,'catDescToggle'=>1,'catItemsTitle'=>'Blocks','catImage'=>'Thumbnail','catImageToggle'=>1,'showSubcat'=>1,'catLink'=>1,'catLinkSuffix'=>0);
		
		### ACCESS TO THE JOURNAL CONTROL PANEL IS SETUP ONLY FOR CUSTOM TRIP OR MISSIONARY LOGIN DETERMINED ABOVE ###
		#$_SESSION['sitePanels']['journals']=array('group'=>'Blog Content','plr'=>"Journal Posts",'sgl'=>"Journal Post",'btn'=>"Journal Posts",'mod'=>1,'pgLink'=>1);
		#$_SESSION['sitePanels']['journals']['assetOps']=array('plr'=>'journal-posts','sgl'=>'journal-post','title'=>'Link to Journal Post','titleCol'=>'title','pgActionReq'=>0,'altRefType'=>0);
		#$_SESSION['sitePanels']['journals']['threadOps']=array('noComments'=>0,'noRSS'=>0,'noShare'=>0,'noPermalink'=>0);
		#$_SESSION['sitePanels']['journals']['searchOps']=array(1,0,0,'dispOrder','Missions 101 Blog',array('title','summary','actionContent'));
		
		//set the sitePanelsSet value so we don't reprocess these session values again
		$GLOBALS["sitePanelsSet"]=1;	
	}
}


function mediaDefSetup(){	
	//if image def info has not yet been set in the current page call, reset it all
	if(!@$GLOBALS["mediaDefSet"]){
		$imgQ=$_SESSION['masterPrefs']['defImgQuality']?$_SESSION['masterPrefs']['defImgQuality']:85;
		$edW=accessData('HTMLeditorW'); $edH=accessData('HTMLeditorH');
		#error_log('check editor width, curpanel='.$_SESSION['curPanel']);
		$edImgW=isset($_SESSION['curPanel']) && isset($_SESSION['sitePanels'][$_SESSION['curPanel']]['editorWidth'])?$_SESSION['sitePanels'][$_SESSION['curPanel']]['editorWidth']:$edW;#-20;
		//video display size
		$vidSizeOpts=array(
			'sm'=>array('SDw'=>320,'SDh'=>240,'HDw'=>448,'HDh'=>252),
			'md'=>array('SDw'=>480,'SDh'=>360,'HDw'=>640,'HDh'=>360),
			'lg'=>array('SDw'=>640,'SDh'=>480,'HDw'=>960,'HDh'=>540),
			'xl'=>array('SDw'=>800,'SDh'=>600,'HDw'=>1200/*1280*/,'HDh'=>675/*720*/)
		);
		$defVidSize=$_SESSION['masterPrefs']['defVidSize']?$_SESSION['masterPrefs']['defVidSize']:'lg';
		/*DEFAULT IMAGE WIDTH, HEIGHT AND QUALITY*/
		$_SESSION['mediaDef']=array();
		$_SESSION['mediaDef']['imgQuality']=$imgQ;
		$_SESSION['mediaDef']['webpQuality']=$_SESSION['masterPrefs']['defWebpQuality']?$_SESSION['masterPrefs']['defWebpQuality']:$imgQ;
		$_SESSION['mediaDef']['maxsize']=array('maxW'=>180000,'maxH'=>180000,'maxPx'=>216000000);
		$_SESSION['mediaDef']['uploadresize']=array('maxW'=>1600,'maxH'=>1600);
		$_SESSION['mediaDef']['iconsize']=24;//file icon size
		$_SESSION['mediaDef']['editor']=array('maxW'=>$edImgW,'maxH'=>1200,'quality'=>$imgQ);
		$_SESSION['mediaDef']['assetLink']=array('maxW'=>300,'maxH'=>250,'quality'=>$imgQ,'cropToH'=>0,'cropToW'=>0,'playOverlay'=>''/*'/_images/shared/_playback/round2/play.png'*/,'downloadOverlay'=>'');
		$_SESSION['mediaDef']['output']=array('maxW'=>920,'maxH'=>800,'quality'=>$imgQ);
		$_SESSION['mediaDef']['screen']=array('maxW'=>640,'maxH'=>420,'quality'=>$imgQ);
		$_SESSION['mediaDef']['thumb']=array('maxW'=>100,'maxH'=>100,'quality'=>$imgQ);
		$_SESSION['mediaDef']['pdf']=array('maxW'=>200,'maxH'=>50,'quality'=>$imgQ);
		$_SESSION['mediaDef']['email']=array('maxW'=>680,'maxH'=>420,'quality'=>$imgQ);
		$_SESSION['mediaDef']['sharing']=array('maxW'=>800,'maxH'=>420,'quality'=>90); #full size for facebook is 1200x630
		$_SESSION['mediaDef']['formBuilder']=array('maxW'=>350,'maxH'=>350,'quality'=>$imgQ);
		$_SESSION['mediaDef']['calendar']=array('maxW'=>300,'maxH'=>300,'quality'=>$imgQ);
		$_SESSION['mediaDef']['calendarOverlay']=array('maxW'=>230,'maxH'=>230,'quality'=>$imgQ);
		$_SESSION['mediaDef']['galleries']=array('maxW'=>940,'maxH'=>700,'embedMaxW'=>600,'embedMaxH'=>400,'quality'=>$imgQ,'imgBkgd'=>'','pgDisp'=>'onpage',//pgDisp is onpage or overlay
		'tMaxW'=>115,'tMaxH'=>85,'tBorder'=>0,'tBorderColor'=>'8e8e8e','tMargin'=>10,'tRowMax'=>6,'tSelBorder'=>3,'tSelColor'=>'d3d3d3','tBorderExpand'=>0,
		'dMaxW'=>740,'dMaxH'=>450,'dCrop'=>0,'dBorder'=>1,'dBorderColor'=>'e9e9e9','dPad'=>1,'dBorderExpand'=>0,'dBorderStatic'=>1,'noDownload'=>1,'noPinterest'=>0,'overlayStartPaused'=>1);
		#$_SESSION['mediaDef']['galleryThumbs']=array('maxW'=>220,'maxH'=>165,'quality'=>$imgQ);
		$_SESSION['mediaDef']['callouts']=array('maxW'=>1020,'maxH'=>510,'quality'=>$imgQ,'copyH'=>0,'copyV'=>0,'tbl'=>'home_callouts','imgCol'=>'libimg_1',
		'titleColor'=>"fff",'subtitleColor'=>"fff",'useSrcImg'=>0,'imgBkgd'=>'','filter'=>'','random'=>0,'startPaused'=>0);
		$_SESSION['mediaDef']['ticker']=array('tbl'=>'news','tickerColCheck'=>1,'title'=>'News','link'=>'Read More','maxW'=>60,'maxH'=>60);
		$_SESSION['mediaDef']['shopBanner']=array('maxW'=>725,'maxH'=>400,'quality'=>$imgQ);
		$_SESSION['mediaDef']['shopFeature']=array('maxW'=>287,'maxH'=>387,'quality'=>$imgQ);
		$_SESSION['mediaDef']['shopThumb']=array('maxW'=>214,'maxH'=>165,'quality'=>$imgQ,'imgDivW'=>214,'imgDivH'=>165);
		$_SESSION['mediaDef']['shopCallout']=array('maxW'=>214,'maxH'=>165,'quality'=>$imgQ);
		$_SESSION['mediaDef']['shopPop']=array('maxW'=>420,'maxH'=>420,'quality'=>$imgQ,'imgDivW'=>420,'imgDivH'=>420,'crop'=>0,'imgCenter'=>1,'imgBorder'=>'b2b2b2');
		$_SESSION['mediaDef']['shopPopThumb']=array('maxW'=>36,'maxH'=>42,'quality'=>$imgQ);
		$_SESSION['mediaDef']['shopPopZoom']=array('maxW'=>1200,'maxH'=>1200,'quality'=>$imgQ);
		$_SESSION['mediaDef']['shopPopLabel']=array('maxW'=>600,'maxH'=>700,'quality'=>$imgQ,'crop'=>0);
		$_SESSION['mediaDef']['shopPopReview']=array('maxW'=>320,'maxH'=>240,'quality'=>$storeImgQ);
		$_SESSION['mediaDef']['shopCart']=array('maxW'=>140,'maxH'=>105,'quality'=>$imgQ,'crop'=>1);
		$_SESSION['mediaDef']['shopAccountThumbs']=array('maxW'=>110,'maxH'=>90,'quality'=>$imgQ);
		$_SESSION['mediaDef']['audio']=array('bitrate'=>96000,'freq'=>44100,'channels'=>2);
		$_SESSION['mediaDef']['video']=array('maxW'=>640/*544/*480*/,'maxH'=>480/*408/*360*/,'dispW'=>$vidSizeOpts[$defVidSize]['SDw'],'dispH'=>$vidSizeOpts[$defVidSize]['SDh'],'bitrate'=>900000,'framerate'=>30);
		$_SESSION['mediaDef']['videoHD']=array('maxW'=>896/*960 736/*640*/,'maxH'=>504/*540 414/*360*/,'dispW'=>$vidSizeOpts[$defVidSize]['HDw'],'dispH'=>$vidSizeOpts[$defVidSize]['HDh'],'bitrate'=>900000,'framerate'=>30);
		#$_SESSION['mediaDef']['video']=array('maxW'=>640/*544/*480*/,'maxH'=>480/*408/*360*/,'dispW'=>$vidSizeOpts[$defVidSize]['SDw'],'dispH'=>$vidSizeOpts[$defVidSize]['SDh'],'bitrate'=>2000000,'framerate'=>30);
		#$_SESSION['mediaDef']['videoHD']=array('maxW'=>960/*896/*736/*640*/,'maxH'=>540/*504/*414/*360*/,'dispW'=>$vidSizeOpts[$defVidSize]['HDw'],'dispH'=>$vidSizeOpts[$defVidSize]['HDh'],'bitrate'=>2000000,'framerate'=>30);
		$_SESSION['mediaDef']['videoEmbed']=array('maxW'=>608,'maxH'=>456);
		$_SESSION['mediaDef']['videoEmbedHD']=array('maxW'=>608,'maxH'=>342);
		$_SESSION['mediaDef']['videoHashURL']=0; //whether or not opening a video should also update the URL with a direct link hash - used in shared_lib
		#$_SESSION['mediaDef']['frameGrabs']=array(1,2,3,4,5,6,7,8,9,10,15,20,30,60);
		$_SESSION['mediaDef']['frameGrabs']=array(1,2,3,4,5,6,7,8,9,10);//fewer framegrabs means LESS CHANCE that large format video clips will CRASH THE RECORD UPDATE CODE
		//setup to file type strings
		//$_SESSION['mediaDef']['formUploadFormats']='pdf,jpg,jpeg,png,doc,docx,rtf,txt'; //setup for SMEI
		$_SESSION['mediaDef']['compressedFormats']='zip,bzip,bzp,tar,sit,sitx';
		$_SESSION['mediaDef']['fileFormats']='pdf,doc,docx,rtf,txt,ppt,pptx,pps,xls,xlsx,eps,ai,epub,'.$_SESSION['mediaDef']['compressedFormats'];
		$_SESSION['mediaDef']['imageFormats']='png,jpg,jpeg,gif,tif,tiff,bmp,heic';
		$_SESSION['mediaDef']['videoFormats']='mov,mpg,mpeg,avi,wmv,mp4,flv,m4v,vob';
		$_SESSION['mediaDef']['audioFormats']='mp3,aif,aiff,wav,aac,m4a';
		$_SESSION['mediaDef']['mediaFormats']=$_SESSION['mediaDef']['videoFormats'].','.$_SESSION['mediaDef']['audioFormats'].',swf'; //include swf in media formats here, since its NOT an audio or video format
		$_SESSION['mediaDef']['vPlayFormats']='flv,mp4,m4v,ogg';
		$_SESSION['mediaDef']['aPlayFormats']='mp3';
		$_SESSION['mediaDef']['mediaPlayFormats']=$_SESSION['mediaDef']['vPlayFormats'].','.$_SESSION['mediaDef']['aPlayFormats']; 
		$_SESSION['mediaDef']['mediaNoProcessFormats']='mp3,swf'; //media formats which should never be processed
		$_SESSION['mediaDef']['mediaImageFormats']=$_SESSION['mediaDef']['mediaFormats'].','.$_SESSION['mediaDef']['imageFormats'];
		$_SESSION['mediaDef']['allFormats']=$_SESSION['mediaDef']['mediaFormats'].','.$_SESSION['mediaDef']['fileFormats'].','.$_SESSION['mediaDef']['imageFormats'];
		//set the mediaDefSet value so we don't reprocess these session values again
		$GLOBALS["mediaDefSet"]=1;
	}
}


function customVarSetup($arg=""){
	#switch($arg){
		#case 'some string': return ""; break;	
	#}
}

if(empty($GLOBALS['noInitSetup'])){setupInitContent();} //call function to start up standard elements

#print 'read ok';

?>