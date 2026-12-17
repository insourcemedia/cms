<?php
#run any cron functions for the current site
#require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require_once(dirname(__FILE__)."/_libs_inc.php");
#sitePanelSetup(); - set in _setup.php now
$curTime=date("Gi",time());

$run=!empty($_GET['run'])?alphaNumOnly($_GET['run']):''; //3-14-23 DBH - check if only a specific function should be run - this allows use in the 10 min cron script for only specific functions, like accountMessages()

#run a test email of the most current blog post if requested
if($emTbl=strip_tags($_GET['emtest']??'')){
	@$tRow=processDB('queryAssoc',("SELECT `id` FROM `".$emTbl."` ORDER BY `id` DESC LIMIT 1"));
	sendToSubscribers($emTbl,$tRow['id'],0,"admin@insourcemedia.com");
	echo $emTbl.' post test email processed'; exit;
}

#if the current cron is running on an interval of minutes (rather than day) run these scripts in the 10 minute window from 11:24pm to 11:34pm since they only need processing once per day
if(strip_tags($_GET['int']??'')!='min' || ($curTime>2324 && $curTime<=2334)){ 
	
   #check for geolocation entires - remove any that have existed for more than 24 hours - Moore 3-23-24
   if(table_exists('_geolocations')){processDB('query',"DELETE FROM `_geolocations` WHERE `tStamp`<'".(time()-86400)."'");}

	#check for estore orders that are overdue
	if((!$run||$run=='waitOrdRep') && table_exists('_estore_transactions') && accessData('estoreSetup','adminAlerts') && $_SESSION['masterPrefs']['ordersWaitingInt']){waitingOrdersReport();}
	
	#check for low inventory
	if((!$run||$run=='lowInvRep') && table_exists('_estore_transactions') && accessData('estoreSetup','adminAlerts') && accessData('estoreSetup','trackInventory') && $_SESSION['masterPrefs']['lowInvReports']){lowInventoryReport('email',1);}
	
	#check for daily order totals
	if((!$run||$run=='ordTotRep') && table_exists('_estore_transactions') && accessData('estoreSetup','adminAlerts') && $_SESSION['masterPrefs']['ordTotReports']){orderTotalsReport('email',1);}
	
	#check for auto recurring FULL ORDER transactions
	if((!$run||$run=='autoTxns') && table_exists('_estore_transactions') && accessData('txnUserAccts') && accessData('pmtFreqActive') && accessData('pmtFreqUseOnsitePmtData') && accessData('sslPubKeyCheck')){estoreAutoTxns();}

   #3-12-23 DBH (anet) - check for INDIVIDUAL ITEM subscription transactions - NOTE we ASSUME with this that gateway payment will be used
	if((!$run||$run=='autoSubs') && table_exists('_estore_subscriptions') && accessData('txnUserAccts') && accessData('pmtFreqActive') && accessData('pmtFreqLocalAutoTxn') && accessData('pmtFreqUseGatewayPmtData')){subscriptionAutoTxns();}

   #11-6-23 DBH - check if subscription rewards program is in use and process any automatic rewards as needed
	if((!$run||$run=='rewards') && table_exists('_estore_subscriptions') && table_exists('_estore_sub_rewards') && accessData('accountMemberRewardsActive') && accessData('txnUserAccts')){rewardsAutoTxns();}
	
	#check for membership renewal alerts - only for manual renewals
	if((!$run||$run=='memAlerts') && table_exists('_usracts') && accessData('accountMemberships') && (!accessData('accountMembershipRenewalType') || accessData('accountMembershipRenewalType')=='manual')){membershipAlerts();}
	
	#check for account messaging system and process any possible messages
	if((!$run||$run=='acctMsgs') && table_exists('messages') && accessData('accountMessagingSystem') && $_SESSION['masterPrefs']['acctMsgSendEmail'] && $_SESSION['masterPrefs']['acctMsgSendPwd']){accountMessages();}

   #4-16-26 TLC HR - send any automated draft form reminders
   if((!$run||$run=='formDraft') && table_exists('_form_setup') && table_exists('_form_data') && !empty(accessData('formBuilderDraftNotice'))){
      $fmRes=processDB('query',"SELECT `id`,`draftReminderSend` FROM `_form_setup` WHERE `draftReminderSend`!=0 AND `draftReminderTxt`!=''");
      while($fmRow=processDB('assoc',$fmRes)){
         //limit check to 14 days prior to the specified alert date to avoid having ALL old submissions recieve a reminder if this is added some time after the form system goes live
         $fmQ="SELECT `id`,`pswd` FROM `_form_data` WHERE `formID`=".$fmRow['id']." AND `eAdd`!='' AND `draft`=1 AND `draftRemindDate`='' AND `subDate`<=".strtotime('+ '.$fmRow['draftReminderSend'].' days',time())." AND `subDate`>".strtotime('- '.($fmRow['draftReminderSend']+14).' days',time());#error_log($fmQ);
         $sbRes=processDB('query',$fmQ);
         while($sbRow=processDB('assoc',$sbRes)){#error_log($sbRow['id']);
            $res=basicCurlCall(siteHostURL()."/forms/".$fmRow['id']."?frPwd=".$sbRow['pswd']."&fPrc=emdraftmsgsend",0,1);
            #if(!$res||stripos($res,'success')===false){} //if draft send fails, trigger admin alert
         }
      }
   }
	
	#check for custom daily cron jobs
	if((!$run||$run=='custom') && file_exists($_SERVER['DOCUMENT_ROOT'].'/content/widgets/_cron_daily.php')){require_once($_SERVER['DOCUMENT_ROOT'].'/content/widgets/_cron_daily.php');}
	
}
	
#check for custom 10 min cron jobs
#if(file_exists($_SERVER['DOCUMENT_ROOT'].'/content/widgets/_cron_10min.php')){require_once($_SERVER['DOCUMENT_ROOT'].'/content/widgets/_cron_10min.php');}

#check for email subscriptions that need to be sent out via cron
if((!$run||$run=='cronSubs') && table_exists('_usracts') && !empty($_SESSION['sitePanels']['_usracts']['cronSubscriptions'])){
	foreach($_SESSION['sitePanels']['_usracts']['cronSubscriptions'] as $table){
		if(empty($_SESSION['sitePanels'][$table]['threadOps']['noEmail'])){
			sendToSubscribers($table,0);
		}
	}
}

#check for blog email contribution updates 
#NOTE we do this AFTER the email subscription code above to provide some lag between processing a new email contribution and sending it out to subscribers via email
if((!$run||$run=='blog') && table_exists('blog') && !empty($_SESSION['sitePanels']['blog']['allowEmailContrib'])){include($_SERVER['DOCUMENT_ROOT'].'/_panels/admin/_blog_email_contrib.php');}

echo '<br />cron done';
?>