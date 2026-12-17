<?php
## return accessData values that may need to be ioncube encoded on remote server ##
function accessDataEnc($req='',$arg='',$arg2=''){
	global $subDomain;
	switch($req){
		//database connection values
		case 'DBname': return ''.($subDomain[0]=='dev'?'_dev':''); break;
		case 'DBuser': return ''; break;
		case 'DBpswd': return ''; break;
		//live and dev site address values - DONT USE SAME URL FOR BOTH DEV AND LIVE SITE
		case 'devURL': return ''; break;
		case 'liveURL': return ''; break;
		case 'liveIP': return ''; break;
      case 'allowedHosts': //added for host header injection protection 1-23-25
         return array(); 
      break;
		//return a salt string for encryption purposes - DO NOT CHANGE ONCE A SITE IS LIVE!
		case 'getSalt': return ""; break;
		//general purpose encryption value 16 or 32 charcter for openSSL ecryption - DO NOT CHANGE ONCE A SITE IS LIVE!
		case 'encstr': return ''.($arg=='32'?'':''); break;
		//return an 16 character encryption value if automatic file encryption is being offered on this site - DO NOT CHANGE ONCE A SITE IS LIVE!
		case 'fileEncstr': return ''.($arg=='32'?'':''); break;
		//setup master admin access - this exists outside of any database entries to allow hard coded admin access via hash match - generate these using the hash_gen.php admin script
		case 'masterUser': return ''; break;
		case 'masterPswd': return ''; break;
		case 'accountsMasterPswd': return ''; break;
		//details for master user (plain text)
		case 'masterName': return ''; break;
		case 'masterEmail': return ''; break;
		//google services
		case 'googleApiKeyIP': return ''; break; #shared API key - IP restricted (for server side API connections)
		case 'googleApiKey': return ''; break; #shared API key - http referrer restricted (client side connections)
		case 'recaptchaKey': return $arg=='v2inv'?'':''; break;
		case 'recaptchaPrivKey': return $arg=='v2inv'?'':''; break;
		//twilio
		case 'twilioSID': return ''; break;
		case 'twilioToken': return ''; break;
		case 'txtMsgScript': return '/content/includes/plugins/twilio.php'; break;
		//PayPal API
		case 'ppAPI_username': return urlencode(accessData('ppAPI_sandbox')?'':''); break;
		case 'ppAPI_password': return urlencode(accessData('ppAPI_sandbox')?'':''); break;
		case 'ppAPI_signature': return urlencode(accessData('ppAPI_sandbox')?'':''); break;
		//PayPal PDT and IPN
		case 'ppMerchantID': return accessData('ppSandbox')?'':''; break;
		case 'ppAuthToken': return accessData('ppSandbox')?'':''; break; //NOTE - PDT is currently disabled
		//Payment Gateway
		case 'gatewayMerchID': return accessData('gatewaySandbox')?'':''; break;
		case 'gatewayKey': return accessData('gatewaySandbox')?'':''; break;
		case 'gatewaySubmitURL': return accessData('gatewaySandbox')?'':''; break; 
		#case 'gatewaySandboxURL': return ''; break;
		case 'gatewayProcessScript': return ''; break; #/content/includes/estore/_pmt/anet/cms_interface.php #/content/includes/estore/_pmt/paypal/cms_interface.php'
		//UPS
		case 'UPS_username': return accessData('UPS_insource')?'':''; break;
		case 'UPS_pswd': return accessData('UPS_insource')?'':''; break;
		case 'UPS_shipper': return accessData('UPS_insource')?'':''; break;
		case 'UPS_access': return accessData('UPS_insource')?'':''; break;
		case 'UPS_shipper_freight': return accessData('UPS_insource')?'':''; break;
		case 'UPS_access_freight': return accessData('UPS_insource')?'':''; break;
		//USPS 
		case 'USPS_username': return accessData('USPS_insource')?'':''; break;
		case 'USPS_pswd': return accessData('USPS_insource')?'':''; break; //apparently this field is NO LONGER NEEDED - it is included in the API only for backward compatibilty
		case 'USPS_key': return accessData('USPS_insource')?'':''; break; //API v3
      case 'USPS_secret': return accessData('USPS_insource')?'':''; break; //API v3
		//Unishippers (getting requested UPS rates via UniShippers API)
		case 'UniShippers_acct': return ''; break;
		case 'UniShippersAPI_username': return ''; break;
		case 'UniShippersAPI_pswd': return ''; break;
		//MailChimp
		case 'mailChimpAPI': return accessData('mailChimpSandbox')?'':($_SESSION['masterPrefs']['mailchimpAPI']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['mailchimpAPI']):''); break;
		case 'mailChimpListID': return accessData('mailChimpSandbox')?'':($_SESSION['masterPrefs']['mailchimpListID']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['mailchimpListID']):''); break;
		//Disqus
		case 'disqusUser': return !accessData('disqusActive')?'':(accessData('disqusSandbox')?'':($_SESSION['masterPrefs']['disqusUser']?decryptData(accessData('encstr'),$_SESSION['masterPrefs']['disqusUser']):'')); break;
		//facebook 
		case 'facebookAppID': return $_SESSION['masterPrefs']['facebookAppID']?$_SESSION['masterPrefs']['facebookAppID']:''; break;  //SDK App ID - online@insourcemedia share dialog app ID = 301809703348258, TLI= 127864321224888
		case 'fbAppAdminIDs': return $_SESSION['masterPrefs']['fbAppAdminIDs']?$_SESSION['masterPrefs']['fbAppAdminIDs']:''; break; //comma separated list of FB account IDs allowed to administer site comments (working?)
		//zip2tax
		case 'zip2taxUser': return ''; break;
		case 'zip2taxPswd': return ''; break;
		//AWS access credentials
		case 'awsKey': return ''; break;
		case 'awsSecret': return ''; break;
      //Amazon Pay
		case 'amz_merchID': return ""; break;
		case 'amz_storeID': return ""; break;
		case 'amz_pubKey': return  accessData('amz_sandbox')?"":""; break;
		case 'amz_prvKey': return $_SERVER['DOCUMENT_ROOT']."/content/includes/estore/_pmt/amazon/keys/".(accessData('amz_sandbox')?"":"").".pem"; break;
		case 'amz_signature':
			$sg=array(
				'sandbox'=>array(
					'NOSHIP'=>"",
				   'GLOBAL'=>"",
				   'USCONT'=>"",
				   'USCONTNOTERR'=>"",
				   'USNOTERR'=>"",
				   'USALL'=>"",
				   'USCA'=>""
				),
				'live'=>array(
					'NOSHIP'=>"",
				   'GLOBAL'=>"",
				   'USCONT'=>"",
				   'USCONTNOTERR'=>"",
				   'USNOTERR'=>"",
				   'USALL'=>"",
				   'USCA'=>""
				)
			);
			$gp=accessData('amz_sandbox')?'sandbox':'live';
			return $sg[$gp][$arg]?$sg[$gp][$arg]:'';
		break;
	}
}
?>