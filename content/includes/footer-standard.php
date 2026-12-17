<?php ## STANDARD FOOTER SETUP ## ?>
<!--BEGIN STANDARD FOOTER-->
<?php print $footHTML; //add any HTML that needs to appear outside the normal content area ?>
<!--OVERLAY DIVS-->
<?php if(accessData('estoreActive')){ 
	require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content-forms.php"); //include item submission forms here as item overlays may be called on any page ?>
	<!--standard estore (st) overlay structure-->
	<div id="stCoverDiv"><div id="stPopDivLoading" class="popDivLoading"></div></div><!--UNCOMMENT THIS if wanting the floating div to ALSO have a grayed out background-->
	<div id="stPopDiv"><div id="stPopHandleDiv"><!--ajax content--></div><div id="stPopContentDiv"><!--item details will be ajax populated--></div></div>
<?php } if($pg!='account'){ //dont include the account divs on the account page - they are added in the account script ?>
	<!--standard account div (ac) overlay structure-->
	<div id="acCoverDiv"><div id="acPopDivLoading" class="popDivLoading"></div></div><!--UNCOMMENT THIS if wanting the floating div to ALSO have a grayed out background-->
	<div id="acPopDiv"><div id="acPopHandleDiv"><!--ajax content--></div><div id="acPopContentDiv"><!--ajax content--></div></div>
<?php } ?>
<!--standard floating div (ft) overlay structure-->
<div id="ftCoverDiv"><div  id="ftPopDivLoading" class="popDivLoading"></div></div>
<div id="ftPopDiv"><div id="ftPopHandleDiv"><!--ajax content--></div><div id="ftPopContentDiv"><!--ajax content--></div></div>
<!--standard full cover (fl) overlay structure-->
<div id="flCoverDiv"><div  id="flPopDivLoading" class="popDivLoading"></div></div>
<div id="flPopDiv"><div id="flPopHandleDiv"><!--ajax content--></div><div id="flPopContentDiv"><!--ajax content--></div></div><?php # oncontextmenu="return false" onselectstart="return false" ondragstart="return false" - this makes OL content unselectable ?>
<!--standard full page div (pg) overlay structure-->
<div id="pgCoverDiv"><div  id="pgPopDivLoading" class="popDivLoading"></div></div>
<div id="pgPopDiv"><div id="pgPopContentDiv"><!--ajax content--></div></div>
<?php //if an admin alert was posted, determine if it should be displayed
#if($shopPg){$ignoreAlerts=1;} ## COOKIE TIMING SETUP FOR MAS - 6/29/18 - UPDATED 4/15/20 - requires cookie set in header-standard.php ##
if(empty($ignoreAlerts) && (!empty($reqVars['alertDivDisp']) || (trim($_SESSION['masterPrefs']['siteAlertMsg']) && $_SESSION['masterPrefs']['siteAlertInt']!='none' && 
(!$_COOKIE['siteAlertIntCookie'] || $siteAlertIntCookieSet==1) &&
(!$_COOKIE['siteAlertIntCookie'] && (!$_SESSION['siteAlertMsgShown'] || $_SESSION['siteAlertMsgShown']<time()-(intval($_SESSION['masterPrefs']['siteAlertInt'])*360)))
))){ 
	$_SESSION['siteAlertMsgShown']=time(); ?>
    <div id="onetimeAlertDiv">
       	<div id="onetimeAlertMsg">
            <a id="onetimeAlertPopClose" href="javascript:void(0);"><img src="/_images/shared/pop-close.png" width="33" height="33" /></a>
            <?php $olData=trim($_SESSION['masterPrefs']['siteAlertMsg']); //show content file or admin entered content in overlay
            if(strpos($olData,'fileInclude:')===0){include($_SERVER['DOCUMENT_ROOT'].'/content/pages/'.str_replace('fileInclude:','',$olData));}else{print nl2br($olData);} ?>
        </div>
    </div>
<?php //show alert callout if one is available - 5-18-22 CAVCOM - 10-5-22 - DONT show on checkout pages - 3-27-24 added acdsp to override ignoreAlerts and show immediately on current page - DBH
}elseif(!$shopCheckoutPg && ($reqVars['alertpv'] || $reqVars['acdsp'] || $ignoreAlerts!=1) && ($reqVars['alertpv'] || ($_SESSION['masterPrefs']['alrtDispInt']!='none' && table_exists('alert_callouts')))){ //make sure callouts are in effect
	$globalDispArea=$_SESSION['masterPrefs']['alrtDispArea'];
	if($reqVars['alertpv'] || $reqVars['acdsp'] || !$globalDispArea || $globalDispArea=='all' || ($globalDispArea=='sub' && !$homePg) || ($globalDispArea=='home' && $homePg)){ //check for proper display area
		$alQ="SELECT * FROM `alert_callouts` WHERE ".
      ($reqVars['alertpv']||$reqVars['acdsp']?"`id`='".($reqVars['alertpv']?$reqVars['alertpv']:$reqVars['acdsp'])."'":"").
      ($reqVars['alertpv']?"":($reqVars['acdsp']?" AND ":"")."`approved`='1' AND (`startDate`='' OR `startDate`<='".time()."') AND (`stopDate`='' OR `stopDate`>'".time()."') ORDER BY `dispOrder`+0 ASC"); #error_log($alQ);
      $alRes=processDB('query',$alQ);
		while($alRow=processDB('assoc',$alRes)){
         $ckAlrtPgs=!empty($alRow['assocPages'])?explode('~',$alRow['assocPages']):array();
			if(!$reqVars['alertpv'] && $alRow['signupForm'] && $_COOKIE['usrsub']){continue;} //if this is a subscription overlay and a cookie showing this user has already subscribed is set, skip the overlay
			if(($reqVars['alertpv'] && intval($reqVars['alertpv'])==$alRow['id']) || ($reqVars['acdsp'] && intval($reqVars['acdsp'])==$alRow['id']) || (!$reqVars['alertpv'] && $alRow['dispInt']!='none' && ($_SESSION['masterPrefs']['alrtDispInt']=='always' || $alRow['dispInt']=='always' || (!$_SESSION['alertShown_'.$alRow['id']] && !$_COOKIE['alertShown_'.$alRow['id']])))){
            if($reqVars['alertpv'] || $reqVars['acdsp'] || (empty($alRow['dispArea'])&&empty($ckAlrtPages)) || $alRow['dispArea']=='all' || ($alRow['dispArea']=='sub' && !$homePg) || ($alRow['dispArea']=='home' && $homePg) || $alRow['dispArea']=='p_'.$pID || in_array('|'.$pID,$ckAlrtPgs)){
					$alrtDispDelay=$reqVars['alertpv'] || $reqVars['acdsp']?1:($alRow['dispDelay']?intval($alRow['dispDelay']):($_SESSION['masterPrefs']['alrtDispDelay']?intval($_SESSION['masterPrefs']['alrtDispDelay']):10))*1000;
					?><script>
					$(document).ready(function(){
						setTimeout(function(){showPopDiv('<?php print !empty($alRow['overlayType'])?$alRow['overlayType']:'fl'; ?>',<?php print $alRow['id']; ?>,'alert_callouts','<?php print $reqVars['alertpv'] || $reqVars['acdsp']?'prev':''; ?>','',1,0,'',1,'',<?php print $alRow['dispWidth']; ?>);},<?php print $alrtDispDelay; ?>);
					});
					</script><?php
					break; //only use the first matching alert found
				}
			}
		}
	}
}
//track page visits if requested
if($doPgTrk=accessData('trackPageVisits')??''){ #error_log($pID.' , '.$ckTable.' , '.$rID.' , '.$rTable);
	$trackTable=$rID && $rTable?$rTable:$ckTable;
	$trackID=$rID && $rTable?$rID:$pID; #error_log($trackID.' , '.$trackTable);
	if($trackID && $trackTable && (!is_array($doPgTrk) || in_array($trackTable,$doPgTrk))){
		updateClickTrack($trackTable,$trackID);
	}
}
?>
<!--setup javascript-->
<?php if(!empty($fLoads['js-foot']['files'])){ #errorLogArray($fLoads['js-foot']['files']); //if any javascript includes were designated for end-of-page loading ?>
	<script src="/fileloader_js-foot_<?php print $fLoads['js-foot']['time'].'_'.count($fLoads['js-foot']['files']); ?>.js"></script>
<?php } if(!empty($fLoads['js-async']['files'])){ //if any javascript includes were designated for asynchronous end-of-page loading ?>
	<script src="/fileloader_js-async_<?php print $fLoads['js-async']['time'].'_'.count($fLoads['js-async']['files']); ?>.js" async></script>
<?php } ?>
<?php print accessData('includes-js-foot-variable'); //page or area specific js ?>
<script>
	<?php if(!empty($footerJS)){print $footerJS;} //output any general footer javascript created by enclosing script pages 
	## NOTE - STANDARD FOOTER JAVASCRIPT FUNCTIONS HAVE BEEN MOVED TO AN INDEPENDENT JS FILE ## ?>
	
	//SHADOWBOX SETUP
	shadowboxSlideCt=0;
	function shadowBoxOpen(){ //console.log('shadowBoxOpen'); //NOTE that for some reason, youtube overlays do NOT trigger the shadowBoxOpen function
      pauseAnims=1;shadowboxSlideCt=0;
      if(typeof shadowBoxNoTouchEvents!='undefined' && shadowBoxNoTouchEvents==1){ //10-23-25 TLC, def shadowBoxNoTouchEvents=1 added to shared2.js, set shadowBoxNoTouchEvents=0 in site.js if desired
         olArgs=['shadowbox_overlay','shadowbox_body'];
         for(i in olArgs){
            const shadBkgd = document.getElementById(olArgs[i]);
            shadBkgd.addEventListener('touchmove', (event) => {event.preventDefault();event.stopPropagation();});
            //shadBkgd.addEventListener('touchstart', (event) => {event.preventDefault();event.stopPropagation();});
            //shadBkgd.addEventListener('touchend', (event) => {event.preventDefault();event.stopPropagation();});
            //shadBkgd.addEventListener('touchcancel', (event) => {event.preventDefault();event.stopPropagation();});
         }
      }
      if(typeof shadowBoxCallbacksCustom === 'function'){shadowBoxCallbacksCustom('open');}
   }
	function shadowBoxClose(){ //console.log('shadowBoxClose');//function shadowBoxChange(){}//triggered BEFORE content changes
      pauseAnims=0;
      if(typeof shadowBoxCallbacksCustom === 'function'){shadowBoxCallbacksCustom('close');}
   }
	function shadowBoxFinish(){ //triggered AFTER content changes
		shadowboxSlideCt++; //console.log('shadowBoxFinish, shadowboxSlideCt: '+shadowboxSlideCt);
		<?php if(!empty($_SESSION['mediaDef']['galleries']['overlayStartPaused'])){ //pause gallery as soon as its loaded if requested ?>
		if(shadowboxSlideCt==1){setTimeout(function(){Shadowbox.pause();},100);} 
		<?php } /*
		//apply a zoom feature to images in the shadowbox - based on http://www.jacklmoore.com/zoom/
		if($("#shadowbox_body_inner").html().indexOf('<img')==0){
			$("#shadowbox_content").css({position:'relative',width:'100%',height:'auto'}).attr('id','shadowbox_content_img');
			$("#shadowbox_body_inner").html('<div id="shadowbox_content" style="position:relative;">'+$("#shadowbox_body_inner").html()+'<div id="shadow_zoom_icon"></div></div>');
			$('#shadowbox_content').zoom(); //call a dynamically generated larger version of this image
			$("#shadow_zoom_icon").animate({opacity:1},800); //fade up zoom icon
		}
		*/ ?>
      if(typeof shadowBoxCallbacksCustom === 'function'){shadowBoxCallbacksCustom('finish');}
	}
   function shadowBoxChange(){
      if(typeof shadowBoxCallbacksCustom === 'function'){shadowBoxCallbacksCustom('change');}
   }
	function shadowboxInit(){
      if(typeof Shadowbox === 'undefined'){return;}
      //INITIALIZE SHADOWBOX
		Shadowbox.init({
			//skipSetup: true,
			onOpen:shadowBoxOpen,
			onClose:shadowBoxClose,
			onChange:shadowBoxChange,
			onFinish:shadowBoxFinish,
			displayCounter:true,
			animSequence:'sync',
			resizeDuration:.35,
			fadeDuration:.35,
			initialHeight:200,
			initialWidth:300,
			overlayColor:'#000000',
			viewportPadding:(mobileDevice?10:30),//extra padding for side nav arrows on non-mobile devices
			overlayOpacity:0.8/*,
			enableKeys:false/*,
			handleUnsupported:"remove",
			displayNav:false,
			displayCounter:false,
			animate:false,
			continuous:true,
			slideshowDelay:5,
			autoplayMovies:true
			*/
		});
      Shadowbox.loadSkin('insource2','/_js/jquery/shadowbox'); //console.log(typeof $.fn.touchwipe);
		//add shadowbox touchswipe for mobile devices
		if(mobileOrTabletDevice && typeof $.fn.touchwipe === 'function'){ //console.log('touchwipe available');
			$("#shadowbox_body_inner").touchwipe({
				wipeLeft: function() {Shadowbox.next();},
				wipeRight: function() {Shadowbox.previous();},
				//min_move_x: 20,
				//min_move_y: 20,
				//preventDefaultEvents: false //10-23-25 TLC changed to TRUE which is the default behavior
			});
		}
   }
	//ON LOAD SETUP
	window.onload=function(){//console.log('onload');
	   <?php if(!empty($preloadItems)){ ?>preloadImages(new Array(<?php print '"'.implode('","',$preloadItems).'"'; ?>));<?php } //preload images if needed ?>

      if(typeof noShadowboxInit == 'undefined'){shadowboxInit();}
		
		//get rid of random date picker display in popup - seems to be a new chrome issue
		if($("#ui-datepicker-div").length>0){$("#ui-datepicker-div").css('display','none');} 
		if($("#calWidgetDetail").length>0){$("#calWidgetDetail").css('display','none');}

		//add any additional onLoad code to run - make sure this comes BEFORE the hash eval
		<?php print $onLoadJS; ?>

      //autoscroll page if an autoscroll target has been set - values set in admin (in shared2.js)
      initAutoScrollCheck();
		
		//process hash value if available
		if(typeof skipPageHashProcess=='undefined'){skipPageHashProcess=0;} //skipPageHashProcess may be set in enclosing script to prevent processing here - added to prevent double overlay load on account page
		if(skipPageHashProcess!=1 && (window.location.hash!="" || (hashVal!=0 && openItem!=0))){
			//if a hash value was received in the URL, use it to populate the hashVal and openItem variables
			if(window.location.hash!=""){
				var hashArgs=window.location.hash.split('.');
				//update the hashVal & openItem values if there is more than one value in the new hash
				if(hashArgs.length>1){hashVal=hashArgs[0];openItem=hashArgs[1];}else{hashArgs=null;}
			}
			//if a new hashArgs array was not created from provided values, setup default hashArgs here
			if(hashArgs==null){hashArgs=new Array(hashVal,openItem);}
			//add any custom hashVal processing - this will override any received hash values
			<?php print $hashValJS; ?>
			//process according to current hashVal
			processHashAction(hashArgs,1);
		}
		
		//check for direct access media call - make sure this comes AFTER the hash eval
		<?php print directAccessCk('media',0); ?>
		<?php print directAccessCk('gallery',0); ?>

      <?php if($pData['noHeader']||$pData['noNav']){ ?>var noNavUpdate=1;<?php } //stop navBarUpate() function from running in shared2.js ?>
	
		//check for subscribe/unsubscribe
		<?php if(!empty($_REQUEST['subscribe'])){print 'eSubscribe("'.strip_tags($_REQUEST['opt']).'","","",0,410);';} ?>
		<?php if(!empty($_REQUEST['unsubscribe'])){print 'eUnsubscribe("'.strip_tags($_REQUEST['opt']).'");';} ?>
		<?php if(!empty($_REQUEST['acctlogin'])){print "showPopDiv('ac','','acct','overview');";} ?>
		<?php if(!empty($_REQUEST['acctMNRI'])){print "showPopDiv('ac','','acct','masStats');";} // #ac.0.acct.masStats ?>
	}
</script>
<?php //code to track disqus comment counts - NOTE that the disqusActive variable MUST have been set
if(accessData('disqusActive') && accessData('disqusUser') && $reqVars['disqusCountActive']){include($_SERVER['DOCUMENT_ROOT'].'/content/includes/_plugins/disqus.php');} ?>
<div id="defeatIEBug"></div><!--IE bug div-->
<?php if($contentBlocks){print $contentBlocks['body-close']['text'];} if($pgMetaData){print $pgMetaData['include_body_close'];} if($_SESSION['masterPrefs']['bodyCloseContent']){print $_SESSION['masterPrefs']['bodyCloseContent'];} ?>
</body>
</html>