<?php # GDPR functions and includes - standardized version first setup for CAVCOM, added to site footer.php with require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_plugins/GDPR.php"); #
## REMEMBER TO ADD A "Manage Cookies" LINK IN SITE FOOTER using javascript:processGDPR('showopts'); TO OPEN OPTIONS OVERLAY AFTER INITIAL SELECTIONS ARE MADE (see SMEI) ##

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

if(!empty(accessData('GDPR')) && ($_SESSION['masterPrefs']['GDPR_show']=='yes' || !empty($reqVars['gdpr']))){ //make sure GDPR is generally in use in _setup.php

	if(empty($reqVars)){$reqVars=array();}

	if(strpos($_SERVER['PHP_SELF'],'GDPR')!==false){
		$GDPRvars=array('gd_rt','gd_val');
		foreach($GDPRvars as $val){
			$$val=checkSlashes($_REQUEST[$val],0,0,0,0,1,0);
		}
	}else{
		$gd_rt=$reqVars['gd_rt']?$reqVars['gd_rt']:($reqVars['gdpr-reset']?'reset':'setup');
	}

	#error_log('gd_rt: '.$gd_rt);
	switch($gd_rt){	
		case 'setup': 
      case 'reset': //NOTE the processGDPR function is added right after the <head> tag, before JQuery, so only NON-JQuery actions can be called - needed the high to set parameters BEFORE any other script is loaded on init ?>
         <style type="text/css">
            /*default header styles - update per site in _layout.css*/
            .GDPR-container{text-align:center;position:fixed;z-index:900;background:#000;color:#fff;bottom:0px;left:0;width:100vw;box-sizing:border-box;padding:25px;box-shadow:0px 0px 10px rgba(0, 0, 0, 0.5);display:none;}
            .GDPR-container p a{color:#fff;text-decoration:underline;}
            .GDPR-options > p{margin-bottom:5px;font-size:.9em;line-height:1.5em;}
            .GDPR-options > div{font-size: .85em;background: #eee;padding: 5px 5px 7px 10px;margin-bottom: 20px;}
            .GDPR-saveopts{text-align:center;padding-top:15px;}
         </style>
         <script>
            var defDenyGD=<?php print GDPRrules('optInReq')?1:0; //used in ga.php, fb_pixel.php and custom include scripts to control default denial of cookies, before any cookie selection values are stored ?>;
            function currentGDPR(){return '<?php print $_COOKIE['GDPR_Preferences']??''; ?>';}
            function processGDPR(gact,gval){
               if(typeof gval=='undefined'){gval='';}
               if(gval=='current'){gval=currentGDPR();}
               switch(gact){
                  case 'show':
                     $(".GDPR-container").css({bottom:-$(this).innerHeight(),display:'block'}).animate({bottom:0},2000,'easeInOutQuart');
                  break;
                  case 'hide':
                     if($(".GDPR-container").css('display')!='none'){
                        $(".GDPR-container").animate({bottom:-($(this).innerHeight()+30)},2000,'easeInOutQuart',function(){$(this).css({display:'none'});});
                     }
                  break;
                  case 'showopts':
                     showPopDiv('fl',0,'GDPR','manage','',1,0,'',1,'',860,0); //processGDPR('hide');
                  break;
                  case 'saveopts':
                     gstr=[];
                     $(".GDPR-options input").each(function(){
                        gstr.push($(this).attr('id').replace('gdpr_','')+'|'+($(this).prop('checked')?'yes':'no'));
                     });
                     if(gval!=''){hidePopDiv(gval);}
                     processGDPR('update',gstr.join('~'));
                  break;
                  case 'update':
                     $.get("/content/includes/_plugins/GDPR.php",{gd_rt:gact,'gd_val':gval});
                     if(gval=='reset'){gval='';} //clear gval if resetting
                     if(typeof updateGoogleGDPR ==='function'){updateGoogleGDPR(gact,gval);} //update live Google Tag consent
                     if(typeof updateMetaGDPR ==='function'){updateMetaGDPR(gact,gval);} //update live Meta Pixel consent
                     if(typeof customGDPR ==='function'){customGDPR(gact,gval);} //possible custom function added via includes (Brad/Moore)
                     processGDPR(gval=='reset'?'show':'hide');
                  break;
                  case 'init':
                     if(typeof customGDPR ==='function'){customGDPR(gact,gval);} //possible custom function added via includes
                  break;
               }
            }
            processGDPR('init','current');
         </script>
         <?php
         /* CUSTOM PROCESSING FUNCTION - SETUP FOR HODAG / BRAD AND ADDED VIA CMS admin <head> INCLUDE
         <script>
            function customGDPR(gact,gval){
               if(gact=='init'){return;} //no init action - should first trigger by customGoogleGDPR below after google consent
               if(typeof gval=='undefined'){gval='';}
               defAccept=!defDenyGD&&!gval?1:0; //defDenyGD set in GDPR.php
               gOpts="";
               if(defAccept||gval=='acceptall'||gval.indexOf('perform|yes')!=-1){gOpts+=',performance';}
               if(defAccept||gval=='acceptall'||gval.indexOf('stats|yes')!=-1){gOpts+=',statistics';}
               if(defAccept||gval=='acceptall'||gval.indexOf('target|yes')!=-1){gOpts+=',marketing';}
               window.dataLayer = window.dataLayer || [];
               window.dataLayer.push({"event": (gact=='default'?"consentDecision":"consentDecisionUpdated"),"consentGroupsActive": gOpts});
               console.log(window.dataLayer);
            }
            function customGoogleGDPR(gact,gval){
               customGDPR(gact,gval);
            }
         </script> */
         if($gd_rt=='reset'){unset($_COOKIE['GDPR_Preferences']);} //NOTE - this preference unset is ONLY to allow reset functionality below during the current script execution.  Actual cookie must be cleared below with setcookie call
         //these conditional scripts, if available, should be loaded at top of page, NOT in $footerHTML
         $gdDefAccept=empty($_COOKIE['GDPR_Preferences'])&&!GDPRrules('optInReq')?1:0;
         if($gdDefAccept || ($gd_rt!='reset' && !empty($_COOKIE['GDPR_Preferences']))){//add any custom analytics or tracking javascript based on previously selected preferences - these will be printed to the <head> section
            if(!empty($_SESSION['masterPrefs']['GDPR_performance'])&&($gdDefAccept||$_COOKIE['GDPR_Preferences']=='acceptall'||strpos($_COOKIE['GDPR_Preferences'],'perform|yes')!==false)){print $_SESSION['masterPrefs']['GDPR_performance'];}
            if(!empty($_SESSION['masterPrefs']['GDPR_targeting'])&&($gdDefAccept||$_COOKIE['GDPR_Preferences']=='acceptall'||strpos($_COOKIE['GDPR_Preferences'],'target|yes')!==false)){print $_SESSION['masterPrefs']['GDPR_targeting'];}
            if(!empty($_SESSION['masterPrefs']['GDPR_analytics'])&&($gdDefAccept||$_COOKIE['GDPR_Preferences']=='acceptall'||strpos($_COOKIE['GDPR_Preferences'],'stats|yes')!==false)){print $_SESSION['masterPrefs']['GDPR_analytics'];}
         }
         ob_start(); //anything below will be added to site footer
         if($gd_rt=='reset' || empty($_COOKIE['GDPR_Preferences']) || !empty($reqVars['gdpr'])){ //4-26-24 - SMEI is first to use this updated GDPR management system, styles in _layout.css  ?>
				<div class="GDPR-container noPrint">
               <?php if(!empty($_SESSION['masterPrefs']['GDPR_msg'])){print nl2br($_SESSION['masterPrefs']['GDPR_msg']);}else{ ?>
					<p>We use cookies to help us understand how visitors interact with our site and to provide media playback functionality.<?php if(!empty($_SESSION['masterPrefs']['GDPR_page'])){ ?><br />By using <?php 
               print $_SERVER['HTTP_HOST']; ?> you are giving your consent to our <a href="<?php print prepActionLink($_SESSION['masterPrefs']['GDPR_page'],'page','href'); ?>">cookie policy</a>.<?php } } ?></p>
					<div>
                  <?php if($_SESSION['masterPrefs']['gaCode']||$_SESSION['masterPrefs']['gmCode']||$_SESSION['masterPrefs']['fbCode']||$_SESSION['masterPrefs']['GDPR_performance']||$_SESSION['masterPrefs']['GDPR_analytics']||$_SESSION['masterPrefs']['GDPR_targeting']){ ?>
                     <a href="javascript:void(0);" onclick="processGDPR('update','acceptall');" class="cssBtn2">Accept All</a>
                     <a href="javascript:void(0);" onclick="processGDPR('showopts');" class="cssBtn2">Manage</a>
                  <?php }else{ ?>
                     <a href="javascript:void(0);" onclick="processGDPR('update','acceptall');" class="cssBtn2">I Understand</a>
                  <?php } ?>
               </div>
				</div>
            <?php if(!empty($reqVars['gdpr']) || GDPRrules('showOpts')){ ?>
               <script>$(document).ready(function(){setTimeout(function(){processGDPR('show');},2000);});</script>
            <?php } if($gd_rt=='reset'){ ?>
               <script>processGDPR('update','reset');</script>
            <?php }
         }
         $footHTML.=ob_get_clean(); //drop generated code into the site footer area above the closing <body> tag
		break;
		case 'update':
			$gval=$gd_val=='reset'?'':alphaNumOnly($gd_val,"\|\~",0,1); #error_log('gval: '.$gval);
         $glen=$gd_val=='reset'?1:time()+(365*24*60*60);
         setcookie('GDPR_Preferences',$gval,$glen,'/',$_SERVER['HTTP_HOST'],httpsURL(),1);
		break;
      case 'options': //NOTE - this assumes the setup step already happened and processGDPR() function is available 
         $gPrefs=!empty($_COOKIE['GDPR_Preferences'])?explode('~',$_COOKIE['GDPR_Preferences']):array();
         $content.='<div class="GDPR-options"><h3>Cookie and Privacy Preferences</h3>';
         $content.='<h5>Performance Cookies</h5><p>These cookies are used to enhance the functionality and performance of the site. They help us customize the site in order to enhance your experience.</p>
         <div><input type="checkbox" id="gdpr_perform"'.(!in_array('perform|no',$gPrefs)?' checked':'').' /><label for="gdpr_perform">Allow Performance Cookies</label></div>';
         if($_SESSION['masterPrefs']['gaCode']||$_SESSION['masterPrefs']['gmCode']||$_SESSION['masterPrefs']['fbCode']||$_SESSION['masterPrefs']['GDPR_analytics']){
            $content.='<h5>Statistics Cookies</h5><p>These cookies collect information to help us understand how the site is being used or how effective our marketing campaigns are. 
            They help us to know which pages are popular and how visitors move around the site. These cookies may be set by us or by third-party providers whose services we have added to our pages.</p>
            <div><input type="checkbox" id="gdpr_stats"'.(!in_array('stats|no',$gPrefs)?' checked':'').' /><label for="gdpr_stats">Allow Statistics Cookies</label></div>';
         }
         if($_SESSION['masterPrefs']['gaCode']||$_SESSION['masterPrefs']['gmCode']||$_SESSION['masterPrefs']['GDPR_targeting']){
            $content.='<h5>Marketing Cookies</h5><p>These cookies are used to make advertising messages more relevant to you and your interests. 
            They can also prevent the same ad from continuously reappearing, ensure proper ad display, and in some cases select ads based on your interests.</p>
            <div><input type="checkbox" id="gdpr_target"'.(!in_array('target|no',$gPrefs)?' checked':'').' /><label for="gdpr_target">Allow Marketing Cookies</label></div>';
         }
         $content.='</div><div class="GDPR-saveopts"><a href="javascript:void(0);" onclick="processGDPR(\'saveopts\',\''.$tp.'\');" class="cssBtn1">Save Preferences</a></div>';
      break;
	}
}