<?php //4-23-24 SMEI - updated to include Google Tag Manager & GDPR alts
//https://developers.google.com/tag-platform/tag-manager/templates/consent-apis
if(!empty(accessData('GDPR')) && $_SESSION['masterPrefs']['GDPR_show']=='yes'){ //make sure GDPR is generally in use in _setup.php ?>
   <script>
      // Define dataLayer and the gtag function.
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      // Set current permission values 
      function updateGoogleGDPR(gact,gval){//console.log('updateGoogleGDPR gact: '+gact+', gval: '+gval);
         if(typeof gval=='undefined'){gval='';}
         defAccept=!defDenyGD&&!gval?1:0; //defDenyGD set in GDPR.php
         gtag('consent', gact, {
            'ad_storage': (defAccept||gval=='acceptall'||gval.indexOf('target|yes')!=-1?'granted':'denied'),
            'ad_user_data': (defAccept||gval=='acceptall'||gval.indexOf('target|yes')!=-1?'granted':'denied'),
            'ad_personalization': (defAccept||gval=='acceptall'||gval.indexOf('target|yes')!=-1?'granted':'denied'),
            'analytics_storage': (defAccept||gval=='acceptall'||gval.indexOf('stats|yes')!=-1?'granted':'denied'),
            'personalization_storage': (defAccept||gval=='acceptall'||gval.indexOf('perform|yes')!=-1?'granted':'denied'),
            'functionality_storage': (defAccept||gval=='acceptall'||gval.indexOf('perform|yes')!=-1?'granted':'denied')
         });
         //console.log(window.dataLayer);
      }
      updateGoogleGDPR('default',currentGDPR()); // this function also called by GDPR.php script when user updates choices
      if(typeof customGoogleGDPR ==='function'){customGoogleGDPR('default',currentGDPR());} //9-13-24 Moore/Brad - added here to specifically run AFTER gtag consent call and BEFORE gtag/manager is loaded - controlled in admin > <head> include editor
   </script>
<?php } // close GDPR init setup
$gTags=explode(",",($_SESSION['masterPrefs']['gaCode']??"")); //NOTE - Google Tag Manager setup assumes only ONE tag, since multiple tags should be combined in Google Tag Manager itself
if(!empty($gTags[0])){
   if(empty($_SESSION['masterPrefs']['gaType']) || $_SESSION['masterPrefs']['gaType']=='combined'){ //new combined gtag & tag manager installation - launched October 2026 by Google ?>
      <!-- Google GTag / Tag Manager Combined -->
      <script async src="https://www.googletagmanager.com/gtm.js?id=<?php print trim($gTags[0]); ?>"></script>
      <script>
         window.dataLayer = window.dataLayer || [];
         function gtag(){dataLayer.push(arguments);}
         gtag('js', new Date());
      </script>
<?php }elseif($_SESSION['masterPrefs']['gaType']=='gtag'){ ?>
      <!-- Google Site Tag -->
      <script async src="https://www.googletagmanager.com/gtag/js?id=<?php print trim($gTags[0]); ?>"></script>
      <script>
         window.dataLayer = window.dataLayer || [];
         function gtag(){dataLayer.push(arguments);}
         gtag('js', new Date());
         <?php foreach($gTags as $gTag){print "gtag('config', '".trim($gTag)."'); ";} ?>
      </script>
<?php }elseif($_SESSION['masterPrefs']['gaType']=='manager'){ ?>
      <!-- Google Tag Manager -->
      <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
      new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
      j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
      'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
      })(window,document,'script','dataLayer','<?php print trim($gTags[0]); ?>');</script>
      <!-- End Google Tag Manager -->
      <?php ob_start(); ?>
      <!-- Google Tag Manager (noscript) -->
      <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php print trim($gTags[0]); ?>"
      height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
      <!-- End Google Tag Manager (noscript) -->
      <?php $pgMetaData['include_body_open'].=ob_get_clean(); ?>
   <?php }
   } ?>


