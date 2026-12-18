<?php #error_log($_SERVER['REQUEST_URI']);
//if we landed here, an actual filematch was not found so we determine proper page routing in this script
if(strpos($_SERVER['REQUEST_URI'],'/admin/upload/')!==false){die;} //5-16-25 - CXS watch flagging malicious files going to /index.php?s=/admin/upload/uploadfile
//11-26-23 - estore and plugins directories have been renamed, so redirect any offsite script calling a URL within these directories
if(strpos($_SERVER['REQUEST_URI'],'/includes/estore/')!==false){header("HTTP/1.1 301 Moved Permanently");header("Location: ".str_replace('/estore/','/_estore/',$_SERVER['REQUEST_URI']));exit;}
if(strpos($_SERVER['REQUEST_URI'],'/includes/plugins/')!==false){header("HTTP/1.1 301 Moved Permanently");header("Location: ".str_replace('/plugins/','/_plugins/',$_SERVER['REQUEST_URI']));exit;}
//if this is a paypal PDT or IPN return with forced lowercase filename, include the proper process file - THIS IS A PAYPAL BUG - http://stackoverflow.com/questions/20781504/paypal-payment-data-transferpdt-error-4002
if(strpos($_SERVER['REQUEST_URI'],'/paypal_pdt_ipn')!==false){header("HTTP/1.1 301 Moved Permanently");header("Location: ".str_replace('paypal_pdt_ipn','paypal_PDT_IPN',$_SERVER['REQUEST_URI']));exit;}
//if this is a dynamic image request, process here
if(strpos($_SERVER['REQUEST_URI'],'/_generateImage')!==false){require_once($_SERVER['DOCUMENT_ROOT']."/_libs/image_output.php");exit;}
//if this is a call to the admin HTML editor css, process here
if(strpos($_SERVER['REQUEST_URI'],'/__editor')!==false && strpos($_SERVER['REQUEST_URI'],'.css')!==false){require_once($_SERVER['DOCUMENT_ROOT']."/_css/".basename($_SERVER['REQUEST_URI']).".php");exit;}
//if this is a tracking pixel call OR tracking script call, process here
if(strpos($_SERVER['REQUEST_URI'],'/emtrk')!==false){require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_enewsletters_track.php");exit;}
//if this is a form PDF output, process here
if(strpos($_SERVER['REQUEST_URI'],'/frmpdf?')!==false){ $vars=explode("|",base64_decode(urldecode($_SERVER['QUERY_STRING'])));
	$pdfGET="fID=".urlencode($vars[0])."&fPrc=pdf&pv=1&fPwd=".urlencode($vars[1]??'').'&acctID='.urlencode($vars[2]??'').(!empty($vars[3])?'&ftl='.urlencode($vars[3]):'').(!empty($vars[4])?'&qzkey='.urlencode($vars[4]):'').
   (!empty($vars[5])?'&adm='.urlencode($vars[5]):'').(!empty($vars[6])?'&pdfOutputInline=1':'').(!empty($vars[7])?'&blank=1':''); //6-16-26 SMEI added blank to indicate direct output of template from form builder #error_log($pdfGET);
	header("Location: http".(!empty($_SERVER['HTTPS'])?'s':'')."://".$_SERVER['HTTP_HOST']."/content/pages/forms.php?".$pdfGET); exit;
}
//DONT allow the init setup function to run automatically here since we may be redirected - the init setup function will be called below
$GLOBALS['noInitSetup']=1; require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//1-23-25 Inspire - add host injection protection if available
validHostCheck();
//6-7-22 MOORE - order ship tracking shortcut URL - shipShortcutUseRecID controls whether this shortcut is using order record ID or orderID values in the URL - orderIDs are more secure but longer
if(strpos($_SERVER['REQUEST_URI'],'/otk')!==false){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/txn_functions.php"); shipTrackRedirect(accessData('estorePrefs','shipShortcutUseRecID')?base64_decode($_SERVER['QUERY_STRING']):$_SERVER['QUERY_STRING']);exit;}
//if this is an msend call, get the mail send script and process here
if(strpos($_SERVER['REQUEST_URI'],'/msend')!==false){require_once(accessData('mailerScript','include'));exit;}
//remove any GET variables and get file extension, if any  
$reqPath=explode("?",$_SERVER['REQUEST_URI']); $reqExt=removeExt($reqPath[0],0,1);
//if this is an image request, simply exit (may happen for missing images)
#foreach(array('png','jpg','jpeg','gif','tif','tiff','bmp') as $tExt){if(strpos($reqPath[0],$tExt)!==false){exit;}}
if($reqExt && strpos('png jpg jpeg gif tif tiff bmp',$reqExt)!==false){/*error_log('img exiting');*/exit;}
//if this is a file loader request, process here
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/fileloader_')!==false){require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_file_loader.php");exit;}
//if this is a purchased media stream viewing request, process here
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/estoremedia/')!==false){$estoreMediaCk=1;require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_file_loader.php");exit;}

//if still here, run the init function to refresh session data and database connection
setupInitContent();
//if a user base font size change has been sent, process here
if(!empty($reqPath[1]) && strpos($reqPath[1],'altBaseFontSize')===0){$_SESSION['altBaseFontSize']=intval(str_replace('altBaseFontSize=','',$reqPath[1]));exit;}
//setup a default robots.txt file if one doesn't exist - DISALLOW ALL crawling for dev sites - DO ALLOW indexing of URLs with query strings so video and file URLs can be indexed
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/robots.txt')!==false){
	header('Content-Type:text/plain');
   if(($_SESSION['masterPrefs']['robotsOverwrite']??'no')=='yes' && !empty($_SESSION['masterPrefs']['robotsTxt'])){
      print $_SESSION['masterPrefs']['robotsTxt'];
   }else{
      print "User-agent: *\nDisallow: /".(!empty(accessData('noRobots'))||!empty(accessData('devSite'))||$_SESSION['masterPrefs']['enableSiteDevMode']=='yes'?"":"_js/\nDisallow: /_admin/\nDisallow: /_libs/\nDisallow: /_nav/\nDisallow: /_panels/".
      (!empty($_SESSION['masterPrefs']['robotsTxt'])?"\n".$_SESSION['masterPrefs']['robotsTxt']:'').//6-2-26 NJ
      "\n\nUser-agent: Googlebot \nDisallow: /_js/\nDisallow: /_admin/\nDisallow: /_libs/\nDisallow: /_nav/\nDisallow: /_panels/".
      "\n\nUser-agent: Googlebot-image \nDisallow: /_js/\nDisallow: /_admin/\nDisallow: /_libs/\nDisallow: /_nav/\nDisallow: /_panels/".
      "\n\nSitemap: http".(!empty($_SERVER['HTTPS'])?'s':'')."://".$_SERVER['HTTP_HOST']."/sitemap.xml");
   }
   exit;
}
//6-2-26 NJ - add custom llms.txt content if available
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/llms.txt')!==false){
	header('Content-Type:text/plain');
   print $_SESSION['masterPrefs']['llmsTxt']??"";
   exit;
}
//if this is a sitemap.xml request, redirect to the sitemap.xml generator
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/sitemap.xml')!==false){if(!accessData('noSitemapXML')&&$_SESSION['masterPrefs']['enableSiteDevMode']!='yes'){generateSitemapXML();}exit;}
//if this is a sitemap.csv request, redirect to the sitemap.csv generator - setup for CGA 3/23/21
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/sitemap.csv')!==false){if(!accessData('noSitemapXML')&&$_SESSION['masterPrefs']['enableSiteDevMode']!='yes'){generateSitemapXML(1);}exit;}
//if this is a google shopping product feed request, generate the xml feed here
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/google-shop-feed.xml')!==false){if(accessData('estoreActive') && accessData('googleShopXML')){include($_SERVER['DOCUMENT_ROOT'].accessData('googleShopXML'));}exit;}
//if this is an inventory report call, process here
if(strpos($_SERVER['REQUEST_URI'],'/_inventoryreport')!==false){lowInventoryReport($_REQUEST['tp']?alphaNumOnly($_REQUEST['tp'],0,1):'html',0);exit;}
//if this is an order total report call, process here
if(strpos($_SERVER['REQUEST_URI'],'/_ordertotalsreport')!==false){orderTotalsReport($_REQUEST['tp']?alphaNumOnly($_REQUEST['tp'],0,1):'html',0,$_REQUEST['st'],$_REQUEST['sp'],$_REQUEST['rc'],$_REQUEST['ft'],$_REQUEST['pd'],$_REQUEST['fl']);exit;}
//if the current client IP address is in the noTrackIPs list, don't track any visits to the site from this IP AND don't track google analytics as well
if($_SESSION['masterPrefs']['noTrackIPs'] && $_SERVER['REMOTE_ADDR'] && strpos($_SESSION['masterPrefs']['noTrackIPs'],$_SERVER['REMOTE_ADDR'])!==false){$GLOBALS['noClickTrack']=1;unset($_SESSION['masterPrefs']['gaCode']);}
//if updating a click track, process here
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/_clicktrack')!==false){updateClickTrack(alphaNumOnly($_REQUEST['tbl']),intval($_REQUEST['rID']));exit;}
//if this is a PDF output request, process here
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/_pdf')!==false){require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_pdf.php");exit;}
//if this is an email preview output request, process here
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/_emailprev')!==false){$em=sendToSubscribers(alphaNumOnly($_REQUEST['tbl'],0,1),intval($_REQUEST['id']),3,"",1);print $em[1]; exit;}
//if this is a javscript or css file with a path to the _js or _css folders, see if the missing file exists in the database
if(($reqExt=='js' || $reqExt=='css') && strpos('/_js /_css',dirname($_SERVER['REQUEST_URI']))!==false){require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_db_content_fetch.php");exit;}
//if the URL has an extension and its an allowed file extension, and the current site allows file upload matching, check here for the availability of the current file in the _file_uploads or _media_uploads source folders
if($reqExt && strpos($_SESSION['mediaDef']['fileFormats'],$reqExt)!==false && accessData('checkForFileUploads')){checkForFileUpload(basename($reqPath[0]));}
//ONLY continue if the requested file has no extension (presumably part of the CMS) or is either php or html - any other missing file request should be ignored (so not processing for missing graphics, etc)
if($reqExt && strpos('php html',$reqExt)===false){/*error_log('exiting');*/exit;}

//1-26-22 NO PAIN - check to see if a sitewide password login is required
pswdReqPgCheck('swPswdReq');
//check to see if we should reload the page with a hash value
directAccessCk('hash');
//check to see if an immediate file download was requested
directAccessCk('file');
//check to see if a mediaStream should be generated - 2-23-26, i believe this is only used for mediaPlaybackAsPage pages, otherwise footer-standard.php directAccessCk('media'); will open media item
directAccessCk('mediaStream');
//check to see if a form should be displayed - NOTE that forms are now usually accesed via form title URL
#directAccessCk('form');

//grab page setup functions
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/page_setup.php");
//reset variables
$httpsReq=0; $https=0; $acctReq=0; $pType=""; $pID=0; $aID=0; $pTable=""; $pData=array(); $page=""; $area=""; $reqVars=array(); $get=array(); $getBase64=array();

//unpack the query string as both a single entity, exploded by pipes (periods dont work) AND as normal key/val pairs (if available)
if(!empty($_SERVER['QUERY_STRING'])){
	$reqVars['getString']=urldecode(checkSlashes($_SERVER['QUERY_STRING'],0,0,1,1,1,0));
	@$get=$reqVars['getArray']=explode((strpos($reqVars['getString'],'|')!==false?'|':'&'),$reqVars['getString']);
	@$getBase64=explode('|',base64_decode($reqVars['getString'])); //create a base64 decoded version of the get string as well - any base64 encoded values will always be pipe delimited
}

//setup array of possible REQUEST vars that should be placed in the SESSION
$sessVarsCk=array();
if(accessData('mailChimpAPI')){$sessVarsCk=array_merge($sessVarsCk,array('mc_eid','mc_cid','mc_tc'));}

//unpack any provided request variables
foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key) && $val){
	$$key=$reqVars[$key]=checkSlashes($val,0,0,0,0,1,0); #error_log($key.'='.$reqVars[$key]);
	//checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
	if(in_array($key,$sessVarsCk)){$_SESSION[$key]=$reqVars[$key];} //if the current key appears in the sessVarsCk array, put its value into the session
}}

//if this is an abandoned cart return, redirect here - UPDATED 12-8-22 NoseJammer - all estoreDataTracking scripts will now use function based processing
if(strpos($_SERVER['REQUEST_URI'],'/cartreturn')!==false && accessData('estoreDataTracking')){
   #require_once($_SERVER['DOCUMENT_ROOT'].'/content/includes/_estore/_track/'.accessData('estoreDataTracking').'.php');exit;
   header("Location: ".siteHostURL().'/content/includes/_estore/_track/'.accessData('estoreDataTracking').'.php?'.$_SERVER['QUERY_STRING']);exit;
}

//check for direct ajax thread record call - if called, generate HTML for selected records and print HTML for ajax pickup
if(strpos(strtolower($_SERVER['REQUEST_URI']),'/threadrecords')!==false){
	$pData=array(); $GLOBALS['recHtmlOnly']=1; require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_thread.php"); exit;
}

//setup preview links - always add the preview code for page links coming from the admin or if 'pv' is found in the GET string
$pv=$reqVars['pv']?$reqVars['pv']:(strpos($_SERVER['HTTP_REFERER'],$_SERVER['HTTP_HOST'].'/_libs/')!==false||in_array('pv',$get)||in_array('pv',$getBase64)?1:0);

//CHECK DEV MODE - if the query string is EVER ?dev, setup the showDevSite session variable - this may also be used to show hidden live-site content during development
if($reqVars['getString']=='dev'){$_SESSION['showDevSite']=1;}
if($reqVars['getString']=='devhide'||$reqVars['getString']=='nodev'){unset($_SESSION['showDevSite']);}
//if the site is in dev mode, this is not a preview page, and we are not se to show the dev site, redirect to admin specified dev URL
if($_SESSION['masterPrefs']['enableSiteDevMode']=='yes' && !$pv && $_SESSION['showDevSite']!=1){
	header("Location: ".($_SESSION['masterPrefs']['siteDevModeAltURL']?$_SESSION['masterPrefs']['siteDevModeAltURL']:"https://google.com")); exit;
}

//4-30-26 Cavcom - if somehow the URL is using /content/index.php before the normal page path, remove this portion and reroute to the correct URL 
if(strpos($_SERVER['REQUEST_URI'],'/content/index.php')!==false){
   $cleanURL=explode('index.php',$_SERVER['REQUEST_URI']);
   $cleanURL=$cleanURL[1];
   header('HTTP/1.1 301 Moved Permanently');
	header("Location: ".siteHostURL().$cleanURL); exit;
}

//next determine appropriate values for area and page variables - FORCE the URL path to all lowercase at this point
$reqURL=explode('?',$_SERVER['REQUEST_URI']); $urlPath=explode("/",strtolower($reqURL[0])); $pathCt=count($urlPath); // break URL apart for parsing below
if($urlPath[$pathCt-1]==''){array_pop($urlPath);$pathCt--;} //remove trailing slash dead space (if a trainling slash was included and nothing comes after it)
$area=$pathCt>1?$urlPath[$pathCt-2]:""; $pgVals=removeExt($urlPath[$pathCt-1],1,1); $page=$pgVals[0]; $pageExt=$pgVals[1]; //setup initial page and area values
if(@!in_array('estore',$urlPath) && $_SESSION['estoreFilters']){unset($_SESSION['estoreFilters']);/*error_log('unset estoreFilters');*/} //clear estoreFilters if not in the store area

//5-16-24 JSD - check for custom routing function (white label for JSD)
if(function_exists('customIndexRouting')){customIndexRouting();}

//check to see if this URL is in the _redirects table and reroute if found - this will OVERRIDE any existing page with a URL that matches an 'oldURL' value in the redirects table 
if($_SESSION['sitePanels']['_redirects'] && table_exists('_redirects')){
	$rdCkURL=explode('?',$_SERVER['REQUEST_URI']); $rdCkURL=$rdCkURL[0]; $rdCkInitURL=$rdCkURL;
	//remove all leading and trailing slashes
	if(substr($rdCkURL,-1,1)=='/'){$rdCkURL=substr($rdCkURL,0,-1);$hasTrailingSlash=1;} 
	if(substr($rdCkURL,0,1)=='/'){$rdCkURL=substr($rdCkURL,1);} 
	//setup the query with all possible slash combinations
   $rdCkURL=escapeString($rdCkURL);
	$redirQ="SELECT * FROM `_redirects` WHERE `newURL`!='".escapeString($rdCkInitURL)."' AND ".(!empty($hasTrailingSlash)?"(`newURL`!='".$rdCkURL."/') AND ":"")."(`oldURL`='".$rdCkURL."' OR `oldURL`='/".$rdCkURL."' OR `oldURL`='".$rdCkURL."/' OR `oldURL`='/".$rdCkURL."/'".
	" OR `oldURL`='".siteHostURL()."/".$rdCkURL."' OR `oldURL`='".siteHostURL()."/".$rdCkURL."/' OR `oldURL`='".escapeString($_SERVER['REQUEST_URI'])."') AND `approved`='1' LIMIT 1"; #error_log('check redirect table for: '.$rdCkURL.' query: '.$redirQ);
	#error_log($redirQ);
	$rdRow=array(); if(!$rdRow=processDB('queryAssoc',$redirQ)){$rdRow=array();}
	if(!empty($rdRow['newURL'])){
      header('HTTP/1.1 '.(!empty($rdRow['type'])&&$rdRow['type']=='Temporary'?'302 Found':'301 Moved Permanently'));
      header("Location: ".siteHostURL().$rdRow['newURL'].($_SERVER['QUERY_STRING']?'?'.$_SERVER['QUERY_STRING']:'')); 
      exit;
   }
}

#error_log('REFERED: '.$_SERVER['HTTP_REFERER']);
//10-3-23 HODAG - set an indicator for Canadian IP address if requested using the geoplugin.net service
if(accessData('trackLocByIP')||(accessData('estoreActive')&&accessData('estoreSetup','canadaContentByIP'))){setupTrackUserIP(1);}

//get all content blocks from database for use in following scripts
if(accessData('setupContentBlocksArray')){
	$altDbOpen=accessData('altTableDbCheck','connect','_text_blocks');
	$cbRes=processDB('query',"SELECT * FROM `_text_blocks`");
	$contentBlocks=array();
	while($cbRow=processDB('assoc',$cbRes)){$contentBlocks[$cbRow['block']]=$cbRow;}
	//reconnect to site DB if needed
	if($altDbOpen){connectDB();$altDbOpen=0;}
}

#error_log('init area='.$area.', init page='.$page);

//if $page is empty, assume we are looking for the homepage, and check the page_setup database for a homepage
if(!$page){
	@$res=processDB('query',"SELECT `id` FROM `_page_setup` WHERE `homePg`='1'".(!$pv?" AND `approved`='1'":"")." LIMIT 1");
	if(processDB('rowCt',$res)>0){$row=processDB('assoc',$res); $ckType='page'; $page=$row['id']; require($_SERVER['DOCUMENT_ROOT']."/content/includes/page_locate.php");}
}

//check for forms & show requested form if needed (area will always be 'forms') - NOTE that approved or unapproved display will be handled within the form page
//9-12-24 - added ability to use hideLinkPage with forms - this COULD CONFLICT with other page URLs
if(($area=='forms' || !empty($_SESSION['sitePanels']['_form_setup']['assetOps']['hideLinkPage'])) && table_exists('_form_setup')){
	$altDbOpen=accessData('altTableDbCheck','connect','_form_setup'); //connect to alternate database if needed
	#$fRes=processDB('query',"SELECT `id`,`tmpPg` FROM `_form_setup` WHERE ".(intval($page)>0?"`id`='".$page."'":"`lookupURL`='".$page."'")." LIMIT 1"); 
   $pageIsID=strlen(strval(intval($page)))==strlen($page)?1:0;
	$fRes=processDB('query',"SELECT `id`,`tmpPg` FROM `_form_setup` WHERE ".($pageIsID?"`id`='".intval($page)."'":"`lookupURL`='".escapeString($page)."'")." LIMIT 1"); 
	if($altDbOpen){connectDB();$altDbOpen=0;} //reconnect to main DB if needed
	if(processDB('rowCt',$fRes)>0){
		@$fRow=processDB('assoc',$fRes);
		$fID=@$fRow['id']; if($fRow['tmpPg']){$pv=1;}
		require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/forms.php"); exit;
	}
}

//SETUP SHARED ESTORE VALUES if IN the shop (not checkout) - estore URL will be nested like so - /estore/category OR /estore/collection OR all OR featured OR sale OR /estore/sale/promo-sale-page OR /category/item (if looking at a particular item)
//ALWAYS work backwards from the end of the URL array - the URL COULD be as long and complex as -> http://website/area/estore/category/subcategory/item
//there should also ALWAYS be a category or collection after /estore/ - even for shops that are not categorized, the category should be 'all'
if(@in_array('estore',$urlPath) && strpos($page,'estore-')===false){ //$page!='estore-storefinder' && $page!='estore-item-review'){

	//if the estore is NOT currently active, show the unavailable page
	if(!accessData('estoreActive')){require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/unavailable.php'); exit;}
	
	//reset shop variables
	$estorePos=array_search('estore',$urlPath); 
	//path and setup variables
	$page='estore'; $c=""; $sCat=""; $sSubCat=""; $sSubCatURL=""; $sSubCatGroup=""; $sSubCatGroupURL=""; $sSubCatGroupID=0; $sItem=""; $sSubCatArgs="";
	//category and subcat content variables
	$scRow=0; $scType=""; $scTitle=""; $scDesc=""; $scBanner=""; $subCatGroups=array(); $sPresetCat=0; $presetCats=$_SESSION['masterPrefs']['presetCats'];
	
	//setup subCatGroups array values - this also may happen navsetup.php to populate store nav
	if($_SESSION['masterPrefs']['shopSubCatGroups']){
		$scgRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items_subcat' ORDER BY `dispOrder`+0 ASC");
		while($scgRow=processDB('assoc',$scgRes)){$subCatGroups['subcat_'.$scgRow['id']]=$scgRow;}
		/*//now populate the subCatGroups array with all possible values for each subcat group - if one of the values has been provided via the URL, mark it as a current filter to use when setting up records for display
		foreach($subCatGroups as $sbCol => $sbGroup){ //NOTE - IF NO MATCHING VALUE IS FOUND ANYWHERE IN THE STORE ITEMS DATABASE, THIS VALUE WILL BE IGNORED - THIS ALSO PROVIDES SOME SAFETY FROM HACKER VALUES
			$subCatOpts=array(); $sSubCatRes=processDB('query',"SELECT DISTINCT `".$sbCol."`,`category` FROM `_estore_items` WHERE `".$sbCol."`!='' AND `approved`='1'");
			while($sSubCatRow=processDB('assoc',$sSubCatRes)){
				//record the current subcat group value in a top category specific array (which may or may NOT be used on the current estore page), as well as an "All" array - for use in populating the subcat group select lists
				$subCatGroups[$sbCol]['cat_'.$sSubCatRow['category']][]=$subCatGroups[$sbCol]['allcats'][]=$sSubCatRow[$sbCol];
				//if a value was provided as a URL argument for the current subcategory - record its value for later query here
				if(!$subCatGroups[$sbCol]['filterVal'] && array_key_exists($subCatGroups[$sbCol]['lookupURL'],$reqVars) && urlPrepString($sSubCatRow[$sbCol])==$reqVars[$subCatGroups[$sbCol]['lookupURL']]){
					$subCatGroups[$sbCol]['filterVal']=$sSubCatRow[$sbCol];
				}
			}
		}*/
	}
	
	//setup main estore area values
	$area=@$urlPath[$estorePos-1]?$urlPath[$estorePos-1]:'estore'; //if estore is not in a sub-area of the site, set $area to estore as well
	$sCat=@$urlPath[$estorePos+1]?$urlPath[$estorePos+1]:($_SESSION['masterPrefs']['defaultShopCat']?$_SESSION['masterPrefs']['defaultShopCat']:'all'); //default to show all if a category parameter was not provided
	$c=$sCat?$sCat:($get[0]?$get[0]:'all'); //setup $c category shortcut value - this may be updated below and may be set to a value other than the sCat value (a row ID in some cases) for database queries
	#error_log('c: '.$c);
	
	//if NOT on a text-only opening shop page, setup additional category, subcat and item values
	if(!empty($c) && $c!='txt'){
      $cCk=escapeString(str_replace('-',' ',$c));
		//first setup TOP LEVEL category or subcategory values, based on $c value - these values will be used in store content queries and page setup
		//start by checking for an admin created category
		@$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items' AND `lookupURL`='".escapeString($c)."'");
		if(@processDB('rowCt',$scRes)>0){
			$scRow=processDB('assoc',$scRes); if($scRow['approved']||$pv){$scType='Category'; $c=$scRow['id']; $scTitle=$scRow['title']; $scDesc=html_entity_decode($scRow['description'],ENT_COMPAT,'UTF-8'); $scBanner=$scRow['image'];}
		//next, if there are shop category groups allowed, check to see if the current category value is a category group - zubaz
		## NOTE - THIS WILL FAIL IF THERE ARE ANY NON-SPACE CHARACTERS IN THE GROUP NAME THAT WOULD HAVE BEEN REMOVED TO CREATE A URL SAFE VERSION OF THE GROUP TITLE ##
		}elseif($_SESSION['masterPrefs']['shopCatGroups'] && (@$cgRes=processDB('query',"SELECT `id` FROM `_categories` WHERE `group`='_estore_items' AND `".$_SESSION['masterPrefs']['shopCatGroups']."`='".$cCk."'")) && @processDB('rowCt',$cgRes)>0){ 
			$scType='CategoryGroup'; $scTitle=($_SESSION['masterPrefs']['shopCatGroupPrefix']?$_SESSION['masterPrefs']['shopCatGroupPrefix'].' ':'').ucwords(str_replace('-',' ',$c));
		}elseif(array_key_exists($c,$presetCats)){ //next look for preset category (admin categories and category groups trump preset cats)
			$scType=$scTitle=$presetCats[$c]; $sPresetCat=1;
		}else{ //next look for admin created collection
			@$scRow=$_SESSION['masterPrefs']['shopCollections']?processDB('queryAssoc',"SELECT * FROM `_estore_collections` WHERE `lookupURL`='".escapeString($c)."'"):array();
			if($scRow){
				if($scRow['approved']||$pv){$scType='Collection'; $c=$scRow['id']; $scTitle=$scRow['title']; $scDesc=html_entity_decode($scRow['description'],ENT_COMPAT,'UTF-8'); $scBanner=$scRow['libimg_banner'];}
			}else{ //next look for a subcategory - if found, any categories containing this subcategory will be shown (similar to collections)
				if(!$_SESSION['masterPrefs']['shopSubCatGroups']){
					$c=str_replace('-',' ',$c);
					@$scRes=processDB('query',"SELECT * FROM `_estore_items` WHERE (`subcategory`='".$cCk."' OR `subcategory` LIKE '".$cCk.",%' OR `subcategory` LIKE '%,".$cCk."' OR `subcategory` LIKE '%,".$cCk.",%') AND `approved`='1' AND `storeShow`='1' AND `myimg_main`!='' LIMIT 1");
					if(@processDB('rowCt',$scRes)>0){
						$scRow=processDB('assoc',$scRes); $scType='SubCategory'; /*$c=$scRow['id'];*/ $scTitle=ucwords($c);
					}
				}else{ //if using sub cat groups, first check to see if the curent $c value is a subcategory group, and if not look for the first group column to have the current subcategory value
					#error_log("SELECT * FROM `_categories` WHERE `group`='_estore_items_subcat' AND `lookupURL`='".$c."'");
					@$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items_subcat' AND `lookupURL`='".escapeString($c)."'");
					if(@processDB('rowCt',$scRes)>0){
						$scRow=processDB('assoc',$scRes); $scType='SubCategoryGroup'; $c=$scRow['id']; $scTitle=$scRow['title'];
					}else{//if not a sub category group, check for a category group value ## NOTE WE SHOULD NEVER GET HERE ## should ALWAYS have a category group and NOT JUST a group value
						$cCk=escapeString(str_replace('-',' ',$c));
						foreach($subCatGroups as $scgCol => $scgRow){
							$scRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `".$scgCol."`='".$cCk."' AND `approved`='1' AND `storeShow`='1' AND `myimg_main`!='' LIMIT 1");
							if(processDB('rowCt',$scRes)>0){
								$scRow=processDB('assoc',$scRes); $scGroupCol=$scgCol['id']; $scType='SubCategoryGroupValue'; $scTitle=$scgCol['title']; #$c=$scRow['id'];
								break;
							}
						}
					}
				}
			}
		}
	
		//if additional URL parameters exist after the category, check for subcategory and/or page
		if($urlPath[$estorePos+2]!=""){ 
			//if sale section and there is a blowoutSalePageOpts are active, check to see if this is the blowout sale page - zubaz
			if($c=='sale' && $_SESSION['masterPrefs']['blowoutSalePageOpts'] && $_SESSION["masterPrefs"]['blowoutSaleAmt'] && $_SESSION['masterPrefs']['blowoutSaleURL'] && $urlPath[$estorePos+2]==$_SESSION['masterPrefs']['blowoutSaleURL']){
				$sp=number_format(floatval($_SESSION["masterPrefs"]['blowoutSaleAmt']),2,'.','');
				/*$c=*/$sCat=$_SESSION['masterPrefs']['blowoutSaleURL']; $scType='PromoPage'; $scTitle=!$_SESSION['masterPrefs']['blowoutSaleNav']?"":str_replace("##",'$'.$sp,$_SESSION['masterPrefs']['blowoutSaleNav']); #$sPresetCat=0;
				$scDesc=!$_SESSION['masterPrefs']['blowoutSaleIntro']?"":html_entity_decode(str_replace("##",'$'.$sp,$_SESSION['masterPrefs']['blowoutSaleIntro']),ENT_COMPAT,'UTF-8');
				$estorePos+=1;
			//if estore promo pages are allowed and we are in the sale area, check for a promo page
			}elseif($c=='sale' && $_SESSION['masterPrefs']['promosAsPages'] && (@$pmRes=processDB('query',"SELECT * FROM `_estore_promotions` WHERE `lookupURL`='".escapeString($urlPath[$estorePos+2])."'")) && @processDB('rowCt',$pmRes)>0){ 
				$pmRow=processDB('assoc',$pmRes);
				$c=$pmRow['id']; $sCat=$pmRow['lookupURL']; $scType='PromoPage'; $scTitle=$pmRow['code']; #$sPresetCat=0;
				$scDesc=html_entity_decode($pmRow['salePageIntro'],ENT_COMPAT,'UTF-8');
				$estorePos+=1;
				#if($urlPath[$estorePos+3]){$sItem=$urlPath[$estorePos+3];}
			}
			if($urlPath[$estorePos+2]){
				//first check for any subcategory matches
				if($_SESSION['masterPrefs']['shopSubCats']){
					//check for a subcategory group if available
					if($_SESSION['masterPrefs']['shopSubCatGroups']){ //check to see if the current parameter is a subcategory group title
						foreach($subCatGroups as $scgCol => $scgRow){
							if($scgRow['lookupURL']==$urlPath[$estorePos+2]){
								$sSubCatGroup=$scgRow['title']; $sSubCatGroupURL=$scgRow['lookupURL']; $sSubCatGroupID=$scgRow['id'];
								break;
							}
						}
					}
					//now check for a subcategory value - NOTE that if we are currently using shopSubCatGroups, but no $sSubCatGroup value was found above, we do NOT look for a subCat value 
					//for shopSubCatGroups sites, the subCat value will ONLY come in the third position - so if no $shopSubCatGroup value was found, third position must represent an item
					if((!$_SESSION['masterPrefs']['shopSubCatGroups'] && $urlPath[$estorePos+2]) || ($sSubCatGroup && $urlPath[$estorePos+3])){
						$sSubColCk=$sSubCatGroup?'subcat_'.$sSubCatGroupID:'subcategory'; $sSubUrlCk=$urlPath[$estorePos+($sSubCatGroup?3:2)]; $subCatOpts=array();
						$sSubCatRes=processDB('query',"SELECT DISTINCT `".escapeString($sSubColCk)."` FROM `_estore_items`");
						while($sSubCatRow=processDB('assoc',$sSubCatRes)){
							$curSubCats=explode(',',$sSubCatRow[$sSubColCk]); foreach($curSubCats as $curSubCat){if(!in_array($curSubCat,$subCatOpts)){$subCatOpts[]=$curSubCat;}}
						}
						foreach($subCatOpts as $subCatOpt){if(urlPrepString($subCatOpt)==$sSubUrlCk){$sSubCat=$subCatOpt; $sSubCatURL=$sSubUrlCk; break;}} //a matching subcategory value was found
					}
				}
				//now setup the current item value, if a value is available at the current item URL position
				$sItemPosCk=$estorePos+2;
				if($sSubCatGroup){$sItemPosCk++;}
				if($sSubCat){$sItemPosCk++;}
				if($urlPath[$sItemPosCk]){$sItem=$urlPath[$sItemPosCk];}
			}
		}
		
		//if no item or category was found, check to see if any supplied get string is actually a product lookup URL (hold-over from old store model)
		if($sCat=='all'&&!$sItem&&$reqVars['getString']&&@processDB('queryRowCt',"SELECT `id` FROM `_estore_items` WHERE `lookupURL`='".escapeString($reqVars['getString'])."'")>0){$sItem=$reqVars['getString'];}
		
		//setup javascript variables to hold any current estore URL path data - store them in the footer JS area
		$footerJS.="\nvar sCatURL='".$sCat."';\nvar sSubCatGroupURL='".$sSubCatGroupURL."';\nvar sSubCatURL='".$sSubCatURL."';\nvar sItemURL='".$sItem."';\nvar sPg='".$reqVars['pg']."';\nvar scType='".$scType."';\n";
		
		//if on an item detail page and session estoreFilters are available, add them back into the reqVars array - ALWAYS reset estoreFilters when on a non-detail store page - new filters may have been created
		if($sItem && $_SESSION['masterPrefs']['shopItemNoQueryString'] && $_SESSION['estoreFilters'] && $_SESSION['estoreFilters']['sCat']==$sCat && $_SESSION['estoreFilters']['sSubCat']==$sSubCat && $_SESSION['estoreFilters']['sSubCatGroup']==$sSubCatGroup){
			foreach($_SESSION['estoreFilters'] as $eFil => $eVal){$reqVars[$eFil]=$eVal;/*error_log('set reqVar['.$eFil.']='.$eVal.' via estoreFilters');*/}
		}
		$_SESSION['estoreFilters']=array('sCat'=>$sCat,'sSubCat'=>$sSubCat,'sSubCatGroup'=>$sSubCatGroup,'pg'=>$reqVars['pg']);#error_log("RESET ESTOREFILTERS"); //reset estoreFilters - secondary cat data will be added below
	
		//now populate the subCatGroups array with all possible values for each subcat group - these values will be used by the estore-categories.php setup script
		//if one of the values has been provided via the URL, mark it as a current filter to use when setting up records for display
		### NOTE - SEVERAL OF THESE QUERY FILTERS MATCH THOSE IN THE ESTORE-CONTENT-QUERY.PHP SCRIPT ###
		if($subCatGroups){
			//first determine current subcat selections which will restrict available additional subcats - immediately restrict to category and subcat group if available
			$sCatFilter=($c!='sale'?" AND `saleCatOnly`!='1'":"")." AND `approved`='1' AND `storeShow`='1' AND `myimg_main`!=''";
			if($_SESSION['masterPrefs']['trackInventory']&&$_SESSION['masterPrefs']['showSoldOut']!='yes'){$sCatFilter.=" AND `inventory`>'".($_SESSION['masterPrefs']['inventoryHideGlobal']?intval($_SESSION['masterPrefs']['inventoryHideGlobal']):0)."'";}
			if($scType=='Category'){
				$sCatFilter.=" AND (`category`='".escapeString($c)."' OR category LIKE '%|".escapeString($c)."' OR category LIKE '%|".escapeString($c)."~%')".
				($_SESSION['masterPrefs']['shopSecondaryCats']?" OR addlCats='".escapeString($c)."' OR addlCats LIKE '%|".escapeString($c)."' OR addlCats LIKE '%|".escapeString($c)."~%'":"");
			}elseif($scType=='CategoryGroup'){
				$cgFilter="";
				//USE $cgRes ALREADY SET above (avoids an additional DB call)
				#$cgRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items' AND `".$_SESSION['masterPrefs']['shopCatGroups']."`='".str_replace('-',' ',$c)."'");
				@processDB('seek',$cgRes,0); //reset cgRes pointer as it may have been used previously
				while($cgRow=processDB('assoc',$cgRes)){
					$cgFilter.=($cgFilter?" OR ":"")."`category`='".$cgRow['id']."' OR category LIKE '%|".$cgRow['id']."' OR category LIKE '%|".$cgRow['id']."~%'".
					($_SESSION['masterPrefs']['shopSecondaryCats']?" OR addlCats='".$cgRow['id']."' OR addlCats LIKE '%|".$cgRow['id']."' OR addlCats LIKE '%|".$cgRow['id']."~%'":"");
				}
				if($cgFilter){$sCatFilter.=" AND (".$cgFilter.")";}
			}elseif($scType=='PromoPage'){ //setup filters to only show subcat groups applicable to the current promo collection OR blowout sale page
				$pmFilter="";
				if($_SESSION['masterPrefs']['blowoutSaleURL'] && $sCat==$_SESSION['masterPrefs']['blowoutSaleURL'] && $_SESSION["masterPrefs"]['blowoutSaleAmt']){
					$pmFilter.=/*AND `onSale`='1' AND `salePrice`!='0' */" AND `salePrice`<='".number_format(floatval($_SESSION["masterPrefs"]['blowoutSaleAmt']),2,'.','')."'";
				}else{
					$pmRow=$GLOBALS["estorePrefs"]['storewidePromos']['_'.$c]; $catQ=array(); $sCatQ=array(); 
					$assocCats=$pmRow['assocCats'] && $pmRow['assocCats']!='a:0:{}'?unserialize($pmRow['assocCats'],['allowed_classes'=>false]):array();
					$assocSubCatGroups=$pmRow['assocSubCatGroups'] && $pmRow['assocSubCatGroups']!='a:0:{}'?unserialize($pmRow['assocSubCatGroups'],['allowed_classes'=>false]):array(); 
					//add any category restrictions
					foreach($assocCats as $pCat){$catQ[]="_estore_items.category='".$pCat['id']."'";}
					if(count($catQ)>0){$pmFilter.=" AND (".implode(' OR ',$catQ).")";}
					//add any subcategory restrictions
					foreach($assocSubCatGroups as $scK => $scV){$sCatQ['subcat_'.$scV['id']][]="_estore_items.subcat_".$scV['id']."='".$scV['txt']."'";}
					foreach($sCatQ as $sK => $sV){$pmFilter.=" AND (".implode(' OR ',$sV).")";}
				}
				$sCatFilter.=$pmFilter;
			}
			if($sPresetCat && $c=='sale'){#$sCatFilter.=" AND `onSale`='1' AND `salePrice`!='0'";
				//include any storewide promo discounts if available - DONT include these if we're on the blowoutSalePage - zubaz
				$pmAllQry="";
				if($_SESSION['masterPrefs']['storewidePromos'] && !$_SESSION['masterPrefs']['storewidePromosHideFromSalePage'] && (!$_SESSION['masterPrefs']['blowoutSaleURL'] || $sCat!=$_SESSION['masterPrefs']['blowoutSaleURL'])){
					foreach($_SESSION['masterPrefs']['storewidePromos'] as $pmRow){
						if($pmRow['amount']>0){ //only include storewide promos with a discount amount set
							$pmQry=""; $catQ=array(); $sCatQ=array();
							$assocCats=$pmRow['assocCats'] && $pmRow['assocCats']!='a:0:{}'?unserialize($pmRow['assocCats'],['allowed_classes'=>false]):array();
							$assocSubCatGroups=$pmRow['assocSubCatGroups'] && $pmRow['assocSubCatGroups']!='a:0:{}'?unserialize($pmRow['assocSubCatGroups'],['allowed_classes'=>false]):array(); 
							//add any category restrictions
							foreach($assocCats as $pCat){$catQ[]="_estore_items.category='".$pCat['id']."'";}
							if(count($catQ)>0){$pmQry.="(".implode(' OR ',$catQ).")";}
							//add any subcategory restrictions
							foreach($assocSubCatGroups as $scK => $scV){$sCatQ['subcat_'.$scV['id']][]="_estore_items.subcat_".$scV['id']."='".$scV['txt']."'";}
							foreach($sCatQ as $sK => $sV){$pmQry.=($pmQry?" AND ":"")."(".implode(' OR ',$sV).")";}
							//add current promo query to all promo query 
							if($pmQry){$pmAllQry.=($pmAllQry?" OR ":"")."(".$pmQry.")";}
						}
					}
				}
				//add onSale, salePrice and any sitewide promo queries to the store items query string
				$saleCatPerOpt=$_SESSION['masterPrefs']['showSaleCatPerOpt'];
				$sCatFilter.=" AND ".($saleCatPerOpt||$pmAllQry?'((':'')."`onSale`='1' AND `salePrice`!='0'".($saleCatPerOpt||$pmAllQry?")":"").
				($saleCatPerOpt?" OR `invArray` LIKE '%\"saleCat\";s:1:\"1\"%'":"").($pmAllQry?" OR ".$pmAllQry:"").($saleCatPerOpt||$pmAllQry?")":""); #OR `saleCatOnly`='1'
			}
			elseif($sPresetCat && $c=='featured'){$sCatFilter.=" AND `featured`='1'";}
			elseif($sPresetCat && $c=='new'){$sCatFilter.=" AND `newUntil`>'".time()."'";}
			elseif($sPresetCat && $c=='web'){$sCatFilter.=" AND `webOnly`='1'";}
			$sSubCatFilter=$sSubCatGroup?" AND `subcat_".$sSubCatGroupID."`".($sSubCat?"='".escapeString($sSubCat)."'":"!=''"):"";
			#$sSubCatFilter=$_SESSION['masterPrefs']['shopMultiSubCats']?"`subcategory`='".$rID."' OR `subcategory` LIKE '%|".$rID."' OR `subcategory` LIKE '%|".$rID."~%'":($sSubCatGroup?" AND `subcat_".$sSubCatGroupID."`".($sSubCat?"='".escapeString($sSubCat)."'":"!=''"):"");
			
			#error_log($sCatFilter);
			//next check for any additional subcat group restrictions based on supplied $reqVars values
			$subCatGroupFoundCt=0;
			foreach($subCatGroups as $sbCol => $sbGroup){ 
				//check to see if the current subcat group is marked as never show (toggle2==1) or is available to any item under the current category - if not, mark it as a noShow subcat so it will NOT be shown in the store
				//NOTE that this check is done apart from any subCatFilter check because a subcat list may be empty due to other subcat selection, but the empty list should still be shown in the frontend
				if($subCatGroups[$sbCol]['toggle2'] || ($sCatFilter!="" && @processDB('queryRowCt',("SELECT DISTINCT `".$sbCol."` FROM `_estore_items` WHERE `".$sbCol."`!=''".$sCatFilter)))==0){$subCatGroups[$sbCol]['noShow']=1;}
				//next populate the current subcat list if it is to be shown on the current page - again, this may result in an empty list due to additional subcat selections, but should still be shown in the frontend
				if(!$subCatGroups[$sbCol]['noShow']){
					$sSubCatRes=processDB('query',"SELECT DISTINCT `".$sbCol."` FROM `_estore_items` WHERE `".$sbCol."`!=''".$sCatFilter.(!$sbGroup['primarySubCat']?$sSubCatFilter:""));
					if(processDB('rowCt',$sSubCatRes)>0){ $subCatGroupFoundCt++;
						if($subCatGroupFoundCt==1){$subCatGroups[$sbCol]['primarySubCat']=1;} //mark the first subCatGroup found with some value as the primary subcat
						if(array_key_exists($subCatGroups[$sbCol]['lookupURL'],$reqVars)){ //if a matching array key was found, find the cooresponding subCat value if available, and update the subcat group filter string
							while($sSubCatRow=processDB('assoc',$sSubCatRes)){
								if(urlPrepString($sSubCatRow[$sbCol])==$reqVars[$subCatGroups[$sbCol]['lookupURL']]){ //a match was found for the current URL argument, so record it here and exit the loop
									$sSubCatArgs.=($sSubCatArgs?'&':'').$subCatGroups[$sbCol]['lookupURL'].'='.$reqVars[$subCatGroups[$sbCol]['lookupURL']]; //this string will only be used at the category page level, NEVER for individual item URLs (SEO)
									#error_log('add '.$subCatGroups[$sbCol]['lookupURL'].': '.$reqVars[$subCatGroups[$sbCol]['lookupURL']].' to estoreFilters');
									$_SESSION['estoreFilters'][$subCatGroups[$sbCol]['lookupURL']]=$reqVars[$subCatGroups[$sbCol]['lookupURL']]; //this array is used in individual item URLs, to restrict back/next/return buttons to proper record results
									$subCatGroups[$sbCol]['filterVal']=$sSubCatRow[$sbCol]; break;
								}
							}
						}
					}
				}
			}
			//now create available group subcat lists, based on current user selected subcat filters
			//NOTE that these restrictions should be PROGRESSIVE as we move along possible additional subcat selections - ie, later subcats are more restricted than earlier ones, based on admin specified subcat ordering
			//all subcats are subject to top level category and MAIN subcategory selection, but as any additional subcats are selected, subsequent subcats are restricted to former subcat selections
			//in the front end, when a user changes a subcategory value, all latter subcategories are reset
			$sSubCatArgsFilter="";
			foreach($subCatGroups as $sbCol => $sbGroup){
				//construct a restriction string based on any other subcat group selection - omitting the current group and the top level group, which is already included
				$sSubCatRes=processDB('query',"SELECT DISTINCT `".$sbCol."` FROM `_estore_items` WHERE `".$sbCol."`!=''".$sCatFilter.(!$sbGroup['primarySubCat']?$sSubCatFilter.$sSubCatArgsFilter:""));
				while($sSubCatRow=processDB('assoc',$sSubCatRes)){$subCatGroups[$sbCol]['subcatOpts'][]=$sSubCatRow[$sbCol];} //populate the array for this subcat selection
				if(!$sbGroup['primarySubCat']&&$sbGroup['filterVal']){
					//if a filterVal was provided for the current subcategory, but there is no match in the available filtered options for this subcat, then reset the filterVal for this cat
					if(!$subCatGroups[$sbCol]['subcatOpts']||!in_array($subCatGroups[$sbCol]['filterVal'],$subCatGroups[$sbCol]['subcatOpts'])){$subCatGroups[$sbCol]['filterVal']="";}
					$sSubCatArgsFilter.=" AND `subcat_".$sbGroup['id']."`='".escapeString($sbGroup['filterVal'])."'"; //add the current subcat's filter AFTER
				}
				/*//construct a restriction string based on any other subcat group selection - omitting the current group and the top level group, which is already included
				$sSubCatArgsFilter="";
				if(!$sbGroup['primarySubCat']){ //the primary subcat will ALWAYS show all options - when any option is selected, all other subCatGroups are automatically reset
					foreach($subCatGroups as $sbCol2 => $sbGroup2){
						if(!$sbGroup2['primarySubCat']&&$sbGroup2['id']!=$sbGroup['id']&&$sbGroup2['filterVal']){$sSubCatArgsFilter.=" AND `subcat_".$sbGroup2['id']."`='".escapeString($sbGroup2['filterVal'])."'";}
					}
				}
				$sSubCatRes=processDB('query',"SELECT DISTINCT `".$sbCol."` FROM `_estore_items` WHERE `".$sbCol."`!='' AND `approved`='1'".$sCatFilter.(!$sbGroup['primarySubCat']?$sSubCatFilter:"").$sSubCatArgsFilter);
				while($sSubCatRow=processDB('assoc',$sSubCatRes)){$subCatGroups[$sbCol]['subcatOpts'][]=$sSubCatRow[$sbCol];}*/
			}
		}
		
		//now if subcat sorting by price is available, add it to the subcat array here
		if($_SESSION['masterPrefs']['shopShowPriceSort']){
			$priceFilterOpts=array('Low to High','High to Low'); $priceFilterVal=""; 
			if(@$_REQUEST['price']){
				foreach($priceFilterOpts as $prOpt){
					if(urlPrepString($prOpt)==$_REQUEST['price']){
						$sSubCatArgs.=($sSubCatArgs?'&':'').'price='.$_REQUEST['price']; //sSubCatArgs is used in ajax store item loading
						$priceFilterVal=$prOpt;
						break;
					}
				}
			}
			$subCatGroups['price_sort']=array('title'=>'Price','lookupURL'=>'price','subcatOptsNoSort'=>1,'altFilter'=>1,'subcatOpts'=>$priceFilterOpts,'filterVal'=>$priceFilterVal);
		}
	}
	
	#error_log('area='.$area.', page='.$page.', c='.$c.', sCat='.$sCat.', scType='.$scType.', scTitle='.$scTitle.', sSubCatGroup='.$sSubCatGroup.', sSubCatGroupURL='.$sSubCatGroupURL.', sSubCatGroupID='.$sSubCatGroupID.', sSubCat='.$sSubCat.', sSubCatURL='.$sSubCatURL.', sItem='.$sItem);
		
}

//next, check for html action links - area will be empty, get[0] will be an integer, and page will be the name of the data table OR linkPage for the current table (specified in the sitePanels asset opts array)
//THESE MAY ALSO BE FORMATTED AS /table/rowID/title - in which case we discard the title element and use the table and rowID elements to find the record
$isHtmlLnk1=(!$area && intval($get[0])>0 && @$page && table_exists(accessData('pageTableCheck',$page)))?1:0; 
$isHtmlLnk2=(intval($area)>0 && $urlPath[$pathCt-3] && table_exists(accessData('pageTableCheck',$urlPath[$pathCt-3])))?1:0;
//default page type for these will be either item or thread, depending on table name
if($isHtmlLnk1 || $isHtmlLnk2){$ckType='item'; $fileCheck=1; require($_SERVER['DOCUMENT_ROOT']."/content/includes/page_locate.php");}

//next, search for a content page - if the current page variable is not an integer, assume it is a page URL and use it to search for a page ID
$ckType='page'.(strlen($page)!=strlen(intval($page))?'ID':''); $fileCheck=1; require($_SERVER['DOCUMENT_ROOT']."/content/includes/page_locate.php");

//next see if the current URL represents a table and a table record lookupURL, WITHOUT including the record ID in the URL, and possibly WITHOUT the table name in the URL either
#$itmCkTbl=accessData('pageTableCheck',$area);
#if($area && table_exists($itmCkTbl) && $page && intval($page)==0){ #error_log('check for thread record by lookupURL');
#	@$tCkRes=processDB('query',"SELECT `id` FROM `".$itmCkTbl."` WHERE `lookupURL`='".escapeString($page)."'".(!$pv?" AND `approved`='1'":"")." LIMIT 1");
#	if(@$tCkRow=processDB('assoc',$tCkRes)){$ckType='item'; $isHtmlLnk1=1; $fileCheck=1; $get[0]=$tCkRow['id']; $page=$area; $area=""; require($_SERVER['DOCUMENT_ROOT']."/content/includes/page_locate.php");}	
#}
if($page && intval($page)==0){
	$selectOpts=accessData('assetOptions');
	foreach($selectOpts as $curTable => $curOpt){//error_log($curTable);errorLogArray($curOpt);
		$itmCkTbl=accessData('pageTableCheck',$area);
		if(table_exists($curTable) && empty($curOpt['catPages']) && ($itmCkTbl==$curTable || $curOpt['lookupURL'])){ //2-23-24 PHB 'work' table - if a table has pages base on CATEGORIES associated with it, DO NOT look for a specific record lookupURL here
			$altDbOpen=accessData('altTableDbCheck','connect',$curTable); //check for alt database for current table 
         $tCkRow=processDB('queryAssoc',"SELECT `id` FROM `".$curTable."` WHERE `lookupURL`='".escapeString($page)."'".(!$pv?" AND `approved`='1'":"")." LIMIT 1");
         if($altDbOpen){connectDB();$altDbOpen=0;} //close alt database if needed
         if(!empty($tCkRow)){
				$ckType='item'; $isHtmlLnk1=1; $fileCheck=1; $get[0]=$tCkRow['id']; $area=""; $urlPage=$page; //save URL page value for possible nav use
				#$page=$_SESSION['sitePanels'][$curTable]['assetOps']['linkPage']?$_SESSION['sitePanels'][$curTable]['assetOps']['linkPage']:$curTable;
				$page=$_SESSION['sitePanels'][$curTable]['assetOps']['linkPage']&&$_SESSION['sitePanels'][$curTable]['assetOps']['linkPage']!='/'?$_SESSION['sitePanels'][$curTable]['assetOps']['linkPage']:$curTable;
				require($_SERVER['DOCUMENT_ROOT']."/content/includes/page_locate.php");
			}
		}
	}
}

//if no match yet, check for an area category with the page value as its lookupURL and use it as the destination for the current URL - WOULD CREATE A SINGLE CATEGORY THREAD LAYOUT
#if(table_exists('_categories') && (($area && table_exists($area)) || substr($page,-3)=='-ct')){
	#@$catCkRes=processDB('query',"SELECT * FROM `_categories` WHERE".(substr($page,-3)=='-ct'?"":" `group`='".$area."' AND")." `lookupURL`='".(substr($page,-3)=='-ct'?substr($page,0,-3):$page)."' AND `approved`='1' LIMIT 1");
if(table_exists('_categories')){
	$areaTable=accessData('pageTableCheck',$area);
	$qStr="SELECT * FROM `_categories` WHERE `lookupURL`='".escapeString((substr($page,-3)=='-ct'?substr($page,0,-3):$page))."'".($area && table_exists($areaTable)?" AND `group`='".escapeString($areaTable)."'":"").(!$pv?" AND `approved`='1'":"")." LIMIT 1";
	$altDbOpen=accessData('altTableDbCheck','connect',$areaTable); //check for alt database for current table categories
	$catCkRow=processDB('queryAssoc',$qStr);
	if($altDbOpen){connectDB();$altDbOpen=0;} //close alt database if needed
	if($catCkRow){
		$pData=$catCkRow; //use the category data as the default pData
		$pData['catPage']=$pData['lookupURL']; 
		$pData['catURL']=$pData['lookupURL']; //setup these variables which may be used dynamically on other pages
		$pData['catTitle']=$pData['title']; //setup these variables which may be used dynamically on other pages
		$pData['catID']=$pData['id']; //setup these variables which may be used dynamically on other pages
		$pData['navDispArea']=$area; //record the area provided in the URL for use in navigation hilighting
		#$pData['parentcat']=$area?$area:$pData['lookupURL']; //add some indicators to the pData array noting that this is a category based page - used in navsetup.php
		//if this is a subcat page, record the parent cat lookup URL as well
		if($pData['subcat']){
			$altDbOpen=accessData('altTableDbCheck','connect',$areaTable); //check for alt database for current table categories
			$catCkRes2=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".escapeString($pData['group'])."' AND `dispOrder`+0<'".$pData['dispOrder']."' ORDER BY `dispOrder`+0 DESC");
			while($catCkRow2=processDB('assoc',$catCkRes2)){if(!$catCkRow2['subcat']){$pData['parentcat']=$catCkRow2['lookupURL'];$pData['parentCatTitle']=$catCkRow2['title'];$pData['parentCatID']=$catCkRow2['id'];break;}}
			if($altDbOpen){connectDB();$altDbOpen=0;} //close alt database if needed
		}
		if($catCkRow['group']){$area=accessData('pageTableCheck',$catCkRow['group']);} //force the area value to be the category group value - this will link up with the correct table referencing the current category
		
		//also check to see if a page exists in the page_setup for this group - if it does, capture its data for possible use in the enclosing pages as well
		$cpCkRes=processDB('query',"SELECT * FROM `_page_setup` WHERE `lookupURL`='".escapeString($area)."'".($areaTable!=$area?" OR `lookupURL`='".escapeString($areaTable)."'":"")." LIMIT 1");
		if(processDB('rowCt',$cpCkRes)){$pData['pgSetupData']=processDB('assoc',$cpCkRes);}
		
		//IF a file exists for the $area, then assume there is a custom file based on the area value/page meant to handle the category display
		if(file_exists($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.$area.'.php')){require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.$area.'.php'); exit;}
		
		//if still here and areaTable != area, update the area value to the areaTable and check again for a filematch
		#if($catCkRow['group']){$area=$catCkRow['group'];} //force the area value to be the category group value - this will link up with the correct table referencing the current category
		if($areaTable!=$area){
			$area=$areaTable; ## NOTE - we are updating the area value regardless of whether or not this page is found - the updated area value will be used in the thread setup below if not exiting here
			if(file_exists($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.$area.'.php')){ require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.$area.'.php'); exit;}
		}
		
		//otherwise use the thread setup script - include only records that reference the current category for display
		$rTable=$catCkRow['group'];
		@$multiCatFilter=$_SESSION['sitePanels'][$rTable]['multiCats']; //add filters for single OR multi-category record setups
		$addFilters=$multiCatFilter?" (`category` LIKE '%|".$catCkRow['id']."' OR `category` LIKE '%|".$catCkRow['id']."~%')":" `category`='".$catCkRow['id']."'";
		#$pData['actionContent'].=setupThreadRecords('faqs',$showRows,$comments,$rss,$share,$permalink,$addFilters);
		require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_thread.php"); exit;
	}
}

//if no match yet, check to see if the $page value matches the lookupURL of any table record who has EXPLICITLY hidden its table name from the URL - if found, use that table record and update $area and $aPage values as well
if(!$area){
	$tbls=accessData('assetOptions','pageHiddenTableCheck');
	if(count($tbls)>0){
		foreach($tbls as $tblPg=>$tbl){ #error_log("SHOW COLUMNS FROM `".$tbl."` LIKE 'lookupURL'");
			if(@processDB('queryRowCt',("SHOW COLUMNS FROM `".$tbl."` LIKE 'lookupURL'"))>0){ #error_log("SELECT `id` FROM `".$tbl."` WHERE `lookupURL`='".escapeString($page)."' AND `approved`='1' LIMIT 1");
				if(@$pgRow=processDB('queryAssoc',"SELECT `id` FROM `".$tbl."` WHERE `lookupURL`='".escapeString($page)."' AND `approved`='1' LIMIT 1")){ #error_log('pg found');
					$itemRecID=$pgRow['id'];
					$itemRecTable=$tbl; //this will eventually be used to populate $pTable variable if a match is found
					$itemRecPage=$page;
					$itemRecArea=$area=$aPage=$tblPg;
					$ckType='item';
					$fileCheck=1;
					require($_SERVER['DOCUMENT_ROOT']."/content/includes/page_locate.php");
					break;
				}
			}
		}
	}
}

//if no match yet, and we're allowed to look for non CMS based pages, add the php and html extensions to the current URL and see if a file can be found
if(accessData('checkForNonCMSpages')){
	$ckExts=array('php','html');
	foreach($ckExts as $ckExt){if(file_exists($_SERVER['DOCUMENT_ROOT'].$reqPath[0].'.'.$ckExt)){header("Location: http".($_SERVER['HTTPS']?'s':'')."://".$_SERVER['HTTP_HOST'].$reqPath[0].'.'.$ckExt);exit;}}
}

//if no match yet, see if there is a possible filematch in either the _file_uploads or _media_uploads folders using all of the default allowable file extensions
if(accessData('checkForFileUploads')){checkForFileUpload($page);}

//if no match was found above, the provided URL is not part of the admin site structure setup, nor is it an item record or a special case file defined above
//so simply check to see if the page and area can be used to find a matching file in the current area OR in the content folder (will default to the "missing" page)
$ckType='filematch'; $fileCheck=1; require($_SERVER['DOCUMENT_ROOT']."/content/includes/page_locate.php"); exit;



?>