<?php 
## membership account status alerts and subscription options ##
//NOTE memSignupDisabled is currently not implemented anywhere else - memDevMode is implemented and used in the enclosing account.php script 
if(accessData('accountMemberships') && (!empty($acctMemForceDisp) || $_SESSION['masterPrefs']['memDevMode']!='yes' || $_SESSION['showDevSite']==1)){ 
	$membershipPrefs=$_SESSION['masterPrefs']; //put masterPrefs in a local variable so it can be manipulated if needed

   ob_start(); 
   $masSite=$GLOBALS['masSite'];#strpos($_SERVER['HTTP_HOST'],'masgutova')!==false||strpos($_SERVER['HTTP_HOST'],'masfound')!==false?1:0; //setup shorthand var for MAS sites since this check is reused in multiple places below
   if($masSite){
      $membershipPrefs=$GLOBALS['methodMasterPrefs']; //for MAS foundation site, link to the method master prefs for in account setup
      $masUserLevel=$_SESSION['usract']['MNRI_class'];
      if(strpos($_SESSION['usract']['MNRI_class'],'Level')!==false){$masUserLevel="Core In Training";}
      $masUserPro=(strpos($_SESSION['usract']['MNRI_class'],'Level')!==false || $_SESSION['usract']['MNRI_class']=='Core Specialist')?1:0;
   } 
   
   //reset shared variables
   $memExpStatus='na'; $memStatHTML=""; $memStatHTML2="";

   $memShortTitle=accessData('accountMembershipTitleShort')?accessData('accountMembershipTitleShort'):"Membership";
   $memTitle=accessData('accountMembershipTitle').(strpos(strtolower(accessData('accountMembershipTitle')),'member')===false?' Membership':(strpos(strtolower(accessData('accountMembershipTitle')),'subscription')===false?' Subscription':""));

   #$autoRenew=$_SESSION['usract']['memAutoRenewID']?1:0;
   #$manualRenew=$autoRenew?0:1;
   $autoRenew=strpos((accessData('accountMembershipRenewalType')??''),'auto')!==false?1:0;
   $manualRenew=empty(accessData('accountMembershipRenewalType')) || accessData('accountMembershipRenewalType')=='manual'?1:0;
   //reset non-alt table membership values
   if(!accessData('accountMembershipOptsDB')){
      $btnStandard=$membershipPrefs['memBtnSignup']?$membershipPrefs['memBtnSignup']:$membershipPrefs['memBtnMonthly'];
      $btnAnnual=$membershipPrefs['memBtnAnnual'];
      $costStandard=intval($membershipPrefs['memCost']?$membershipPrefs['memCost']:$membershipPrefs['memCostMonthly']);
      $costAnnual=intval($membershipPrefs['memCostAnnual']);
   }
   //show membership status if user currently has (or had) membership
   $showMemStatus=($_SESSION['usract']['memEndMonthTime']||$_SESSION['usract']['memExpDate']) && (!accessData('accountMembershipOptsDB')||$_SESSION['usract']['memID'])?1:0; #error_log('showMemStatus: '.$showMemStatus);
   //alternatively, show membership signup if required and there is no current status to show - $ckRow is created by enclosing account.php script
   $showMemSignup=accessData('accountMembershipSignupInAcct') && (!$masSite || $_SESSION['usract']['acctStats']['studentAttend']>0)?1:0;  //MAS acctStats populated during login via usractLoginCustomSetup() function in site-functions.php
   
   if($showMemStatus||$showMemSignup){
      //SHARED VARIABLE SETUP
      if($showMemStatus){
         //setup display for manual membership reminders & renewals
         $memExpStatus='Green'; //default to green warning - more than 2 months remaining in membership
         $expAlertTime=strtotime(date("Y-m-d",time())." +2 months");
         $memExpTime=$_SESSION['usract']['memEndMonthTime']?$_SESSION['usract']['memEndMonthTime']:$_SESSION['usract']['memExpDate'];
         $memCurTime=$_SESSION['usract']['memCurMonthTime']?$_SESSION['usract']['memCurMonthTime']:$_SESSION['usract']['memExpDate'];
         $memExpDisplayDate=$_SESSION['usract']['memEndDateDisplay']?$_SESSION['usract']['memEndDateDisplay']:date("n/j/y",$_SESSION['usract']['memExpDate']);
         $memExpired=$memExpTime<time()?1:0;
         #error_log(date("n/j/y",$expAlertTime).", ".date("n/j/y",$memExpTime).", ".date("n/j/y",$memCurTime));
         //if expiration is passed, show red warning, else if expiration is within 2 months of the current time, show yellow warning
         if(!$_SESSION['usract']['memActive']||$memExpired){$memExpStatus='Red';}
         elseif(!$autoRenew && $memExpTime<$expAlertTime){$memExpStatus='Yellow';}
      }
      //PROCESS STANDARD NON-TABLE BASED MEMBERSHIP CONTENT (DBH)
      if(!accessData('accountMembershipOptsDB')){
         //only show remaining membership time for manual renewal membership types
         if($showMemStatus){
            if(($manualRenew && $memExpStatus!='Green') || ($autoRenew && $memExpStatus=='Red')){
            
               //if expiration is passed, but this is an auto recurring transaction, then give a grace period of 5 days before alerting that something may be wrong
               if($memExpStatus=='Red' && $_SESSION['usract']['memAutoRenewID'] && $_SESSION['usract']['memAutoRenewActive'] && !$_SESSION['usract']['memExpAlert'] && $memCurTime+(86400*5) > time()){$memExpStatus='Yellow';}
               
               //route for auto renewal vs manual renewal
               if($_SESSION['usract']['memAutoRenewID'] && $_SESSION['usract']['memAutoRenewActive']){
                  $showMemSignup=0;
                  $memTitle.=' &nbsp;&rsaquo;&nbsp; Auto Renewal Pending';
                  //if we're more than a week into waiting on an auto renewal, alert the user that perhaps his or her payment info needs updating
                  if($_SESSION['usract']['memExpAlert'] || $memCurTime+(86400*5) <= time()){
                     $memStatHTML.='<div class="acctMembershipSubscribeBtns"><a href="javascript:void(0);" onclick="'.($inAcctWin?"openAcctOption('pmtData');":"showPopDiv('ac','','acct','pmtData');" ).'"
                     class="cssBtn1 acctMembershipRenewalBtn">Update '.strtolower($memShortTitle).' payment information</a></div>';
                  }
               }else{
                  #$showMemSignup=1;
                  $memTitle.=($_SESSION['usract']['memActive']?' Expires '.$memExpDisplayDate:' Expired');
                  #if($memExpStatus!='Green'){$memStatHTML2='<span id="acctMembershipStatusBullet">&bull;</span>';}
               }
            }else{ //if renewal status is good, just show a note that membership is active and show the next renewal date - DBH
               $memTitle.=' Active';
               if($manualRenew){
                  #$memStatHTML.='Renew by '.$memExpDisplayDate; -- show a note on renewal date for manual renewals?
               }elseif($autoRenew && accessData('pmtFreqLocalAutoTxn') && accessData('pmtFreqUseGatewayPmtData')/* && table_exists('_estore_subscriptions')*/){ //auto renewal note for locally controlled auto renewals - DBH
                  if($sbRow=processDB('queryAssoc',"SELECT * FROM `_estore_subscriptions` WHERE `acctID`='".intval($_SESSION['usract']['id'])."' AND `item` LIKE '%\"itemType\";s:10:\"membership\"%' ORDER BY `id` DESC LIMIT 1")){
                     $memStatHTML.='<div class="acctMembershipActiveNote acctMembershipActive'.($sbRow['endDate']?'Ending':'Renew').'Note">'.($sbRow['endDate']?'Active until':'Renews on').' '.($sbRow['endDate']?$memExpDisplayDate:date("n/j/y",$sbRow['nextDate'])).'</div>';
                     if($sbRow['endDate']){$showMemSignup=1;$memExpStatus=$sbRow['nextDate']>time()?'Yellow':'Red';}
                  }
               }
            }
         }

         //show membership signup/renewal buttons if appropriate
         if($showMemSignup && ($memExpStatus=='na' || $memExpStatus!='Green')){	
            $memStatHTML.='<div class="acctMembershipSubscribeBtns">';
            //if using locally controlled subscriptions, and a membership subscription exists but has NOT been cancelled, point to subscription management
            $showSubUpdate=0;
            if(accessData('pmtFreqLocalAutoTxn') && accessData('pmtFreqUseGatewayPmtData')/* && table_exists('_estore_subscriptions')*/){
               if($sbCt=processDB('queryRowCt',"SELECT `id` FROM `_estore_subscriptions` WHERE `acctID`='".intval($_SESSION['usract']['id'])."' AND `item` LIKE '%\"itemType\";s:10:\"membership\"%' AND `pmtType`='renewal' AND `endDate`=0 ORDER BY `id` DESC LIMIT 1")){
                  $memStatHTML.='<a href="javascript:void(0);" onclick="openAcctOption(\'subscriptions\');" class="cssBtn1 acctMembershipRenewalBtn"> Manage Subscriptions <span class="cssBtnArrow">&#x203a;</span></a>';
                  $showSubUpdate=1;
               }
            }
            //if now pointing user to subscription management, show new subscription buttons
            if(!$showSubUpdate){
               //show standard or monthly renewal if available
               if($costStandard){
                  $memStatHTML.='<a href="javascript:void(0);" onclick="processAcctOption(\'membership\''.($membershipPrefs['memBtnMonthly']?",'monthly'":'').');" class="cssBtn1 acctMembershipRenewalBtn">'.
                  ($btnStandard?($memExpStatus=='na'?$btnStandard:str_replace('Subscribe','Renew',$btnStandard)):($memExpStatus=='na'?'Subscribe':'Renew').' Now').' <span class="cssBtnArrow">&#x203a;</span></a>';
               }
               //show annual renewal if available
               if($costAnnual){
                  if($costStandard){$memStatHTML.='<span class="acctMembershipRenewalOR">OR</span>';}
                  //check for any annual subscription savings
                  $memSave=!empty(accessData('accountMembershipHideSavingsNote'))||!$costStandard?0:round(100*(1-floatval($costAnnual/($costStandard*12))));
                  $memStatHTML.='<a class="cssBtn1 acctMembershipRenewalBtn" onclick="processAcctOption(\'membership\',\'annual\');" href="javascript:void(0);">'.
                  ($memExpStatus=='na'?$btnAnnual:str_replace('Subscribe','Renew',$btnAnnual)).($memSave>0?' &amp; Save '.$memSave.'%':'').' <span class="cssBtnArrow">&#x203a;</span></a>';
                  #<!--this input could be a select list for multiple option membership systems - see membership value formatting specified in account.php script -->
                  #<!--<input type="hidden" name="membership_typeSelect" id="membership_typeSelect" value="def" />-->
               }
            }
            $memStatHTML.='</div>';
         }
         #error_log('showMemStatus: '.$showMemStatus.', memAcctPromoMsg: '.$_SESSION['masterPrefs']['memAcctPromoMsg']);
         if(!$showMemStatus){
            $memPromo="";
            if($_SESSION['masterPrefs']['memAcctPromoMsg']){$memPromo.=nl2br($_SESSION['masterPrefs']['memAcctPromoMsg']);}
            if(accessData('accountMembershipLandingPage')){$memPromo.=' <a href="'.accessData('accountMembershipLandingPage').'">Learn More</a>'.($memPromo?'.':'');}
            if($memPromo){$memTitle.='<div class="acctMembershipPromo">'.$memPromo.'</div>';}
         }
         if($memStatHTML){print '<div id="acctMembershipStatusText" class="acctMembershipStatus'.$memExpStatus.'"><div class="acctMembershipAlert">'.$memTitle.'</div>'.$memStatHTML.'</div>';}
      }else{ //PROCESS TABLE BASED MEMBERSHIP CONTENT (MAS)
         if($showMemStatus){$mRow=processDB('queryAssoc',("SELECT * FROM `".accessData('accountMembershipOptsDB')."` WHERE `id`='".intval($_SESSION['usract']['memID'])."' LIMIT 1"));}
         //if the membership has expired, check to see if the current membership is still available and should be shown
         if($showMemStatus && $memExpired && ($mRow['deleted'] || !$mRow['approved'])){$showMemStatus=0;}
         //generate appropriate HTML
         if($showMemStatus||$showMemSignup){ 
            ### MAS - if NOT a CIT, show ALL STEPS to becoming a CIT HERE - with membership signup as the LAST step - DO NOT advertise COURSE PARTICIPANT level membership here ###
            ?>
            <div id="acctMembershipTitle"><?php 
               print $masSite && $masUserPro?"Professional":"Current"; ?> Membership<?php print $masSite && $masUserPro?" / Licensing":""; ?> Info<span class="hide479">rmation</span>
               <?php  	
               if($masSite){
                  //show alert to complete contract forms for CITs and CSs if needed
                  $ctFm=customVarSetup('reqElements','ctAgmtReq'); 
                  @$ctFmOK=array_intersect($_SESSION['usract']['formSubmissions']['complete']['fIDs'],customVarSetup('onlineForms','ct_agmt',1));
                  $csFm=customVarSetup('reqElements','csAgmtReq'); 
                  @$csFmOK=array_intersect($_SESSION['usract']['formSubmissions']['complete']['fIDs'],customVarSetup('onlineForms','cs_agmt',1));
                  #if($_SESSION['usract']['MNRI_class']=='Core Specialist'/*$_SESSION['usract']['MNRI_cert_date']*/ && ($csFm && !$_SESSION['usract']['formSubmissions']['complete']['_'.customVarSetup('onlineForms','cs_agmt')])){ 
                  if($_SESSION['usract']['MNRI_class']=='Core Specialist' && $csFm && !$csFmOK){ ?>
                     <div class="acctMembershipTitleAlert">A signed license agreement is required to maintain Core Specialist Status &#x203a;  
                     <a href="<?php print prepActionLink(customVarSetup('onlineForms','cs_agmt'),"form|_form_setup","href",""); ?>">Complete now</a></div><?php
                  #}elseif(strpos($_SESSION['usract']['MNRI_class'],'Level')!==false && ($ctFm && !@$_SESSION['usract']['formSubmissions']['complete']['_'.customVarSetup('onlineForms','ct_agmt')])){
                  }elseif(strpos($_SESSION['usract']['MNRI_class'],'Level')!==false && $ctFm && !$ctFmOK){ ?>
                     <div class="acctMembershipTitleAlert">A signed license agreement is required to maintain Core In Training Status &#x203a;  
                     <a href="<?php print prepActionLink(customVarSetup('onlineForms','ct_agmt'),"form|_form_setup","href",""); ?>">Complete now</a></div><?php
                  }
                  if($memExpStatus!='Green' && $masUserPro){ ?>
                  <div class="acctMembershipTitleAlert">
                     An active professional membership is required to maintain <?php print $_SESSION['usract']['MNRI_class']=='Core Specialist'?"Core Specialist":"Core In Training"; ?> status &#x203a;  
                     <a href="<?php print prepActionLink(150,'page','href'); ?>">Learn more</a>
                     <?php if($_SESSION['usract']['MNRI_LAC']=='Approved' && $_SESSION['usract']['regCredit']>0){ ?>
                        <div class="acctMembershipCreditAlert">You may also apply your account credit toward the membership renewal cost</div>
                     <?php } ?>
                  </div>
               <?php }elseif(/*!$showMemStatus &&*/ !$masUserPro){ //always show the CIT/CS call to action for any account that is not currently a CIT or CS (non-pro account) ?>
                  <div class="acctMembershipTitleAlert">Join our professional community and become a Core In Training &#x203a;  
                  <a href="<?php print prepActionLink(/*($showMemStatus?*/147/*:150)*/,'page','href'); ?>">Learn more</a></div>
               <?php } 
               } ?>
            </div>
            <?php if(!$showMemStatus && $masSite && $masUserPro){ ?>
               <div style="padding-top:10px;"><a href="javascript:void(0);" onclick="processAcctOption('membership',6);" class="cssBtn1">Sign Up Now <span class="cssBtnArrow">&#x203a;</span></a></div><?php } ?>
            <?php if(!$showMemStatus && $masSite && !$masUserPro){ ?>
                  <div style="text-align:left;">
                     <div style="padding:9px 0 10px 10px;">Complete these 3 steps to become a Core In Training:</div>
                     <ol>
                        <li style="margin-bottom:7px;"><a href="<?php print prepActionLink(customVarSetup('onlineForms','ed_bkgd'),'form','href'); ?>">Submit the Background Education Form</a></li>
                        <li style="margin-bottom:7px;"><a href="<?php print prepActionLink(customVarSetup('onlineForms','ct_agmt'),'form','href'); ?>">Submit the Trainee Licensing Agreement Form</a></li>
                        <li style="margin-bottom:7px;"><a href="javascript:void(0);" onclick="processAcctOption('membership',6);">Sign up for Professional Licensing Membership</a></li>
                     </ol>
                     <div style="padding:13px 10px 10px 10px;border-top:1px solid #eee;color:#666;font-style:italic;font-size:.9em;">
                        Not interested in becoming a Core In Training? You can still join at the <a href="javascript:void(0);" onclick="processAcctOption('membership',5);">course participant level</a>.
                     </div>
                  </div>
            <?php } ?>
            <?php if($showMemStatus){ ?>
               <table border="0" cellpadding="0" cellspacing="8" width="100%" style="font-weight:normal;">
                  <tr>
                  <td align="left">Type: <span class="bold acctMembershipStatus<?php print $memExpStatus; ?>"><?php print $mRow['title']?$mRow['title']:$_SESSION['usract']['memTitle'].
                  ($_SESSION['usract']['memApproved']&&$memExpired?' - Expired':''); ?></span></td>
                  </tr><?php if(!$_SESSION['usract']['memApproved']){ ?><tr>
                  <td align="left">Status: <span class="bold acctMembershipStatus<?php print $memExpStatus; ?>">
                     <?php print $memExpired?'Expired':($_SESSION['usract']['memApproved']!=1?'Waiting for admin approval. You will be notified when approved.':'Active'); ?></span></td>
                  </tr><?php } if($mRow['duration']!='lifetime'){ ?><tr>
                  <td align="left">Expiration: <span class="bold acctMembershipStatus<?php print $memExpStatus; ?>"><?php print $memExpDisplayDate.($memExpired?' (expired)':''); ?></span></td>
                  </tr><?php }  
                  if(!$memExpired && $_SESSION['usract']['memActive']){
                     if(!$masSite && $mRow['freeStreams']>0 && $_SESSION['usract']['memFreeStreams']>0){ ?><tr>
                     <td align="left">Store Videos: <span class="bold acctMembershipStatus<?php print $memExpStatus; ?>"><?php print $_SESSION['usract']['memFreeStreams']; ?></span></td>
                     </tr><?php } if($_SESSION['usract']['memDiscount']>0){ ?><tr>
                     <td align="left">Store Discount: <span class="bold acctMembershipStatus<?php print $memExpStatus; ?>"><?php print $_SESSION['usract']['memDiscount'].'%'; ?></span></td>
                     </tr><?php } if($_SESSION['usract']['memRegDiscount']>0 && customVarSetup('reqElements','memRepeatPricingLive')){ ?><tr>
                     <td align="left">Repeat Course Discount: <span class="bold acctMembershipStatus<?php print $memExpStatus; ?>"><?php print $_SESSION['usract']['memRegDiscount'].'%'; ?></span></td>
                     </tr><?php } if($mRow['myfile_branding']||$mRow['myimg_logo']){ ?><tr>
                     <td align="left">SMEI Branding: <?php print ($mRow['myfile_branding']?'<a href="'.$mRow['myfile_branding'].'" target="_blank">Logo Guidelines</a>':'').
                        ($mRow['myfile_branding']||$mRow['myimg_logo']?' / ':'').($mRow['myimg_logo']?'<a href="'.$mRow['myimg_logo'].'" target="_blank">Logo Image</a>':''); ?></td>
                     </tr><?php }
                  } ?>
               </table>
               <?php if($showMemStatus && $memExpStatus!='Green' && !accessData('accountMembershipRenewalDisabled')){ //dont allow renewal of deleted membership levels ?>
                  <div id="acctMembershipRenewal"><a href="javascript:void(0);" onclick="processAcctOption('membership',<?php print $_SESSION['usract']['memID']; ?>);" class="cssBtn1">Renew Membership Now <span class="cssBtnArrow">&#x203a;</span></a></div>
               <?php } 
            }
         }
      }
   } 
   //output any generated membership status HTML
   $memStatHTML=ob_get_clean();
   if($memStatHTML){print '<div id="acctMembershipStatusBar">'.$memStatHTML.'</div>';}
	#}
}
?>