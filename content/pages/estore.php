<?php #eSTORE
#mediaDefSetup(); //make sure media setup data is available - done in _setup.php now
#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now
ob_start();
//include store content setup - may be unique per site
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content".(accessData('estoreContentTemplate')?'-'.accessData('estoreContentTemplate'):'').".php");	
//include the store item action forms - THIS IS NOW ALWAYS INCLUDED IN THE FOOTER-STANDARD.PHP SCRIPT because store item overlays may appear on other pages
//require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/estore-content-forms.php");
$addHTML=ob_get_clean();

//attempt to find and replace the estore standin graphic in the content
$ckRep=array('<p><img src="/_images/estore/standin.gif" alt="" /></p>','<img src="/_images/estore/standin.gif" alt="" />'); $repOK=0;
foreach($ckRep as $rep){if($repOK!=1 && strpos($pData['actionContent'],$rep)!==false){$repOK=1; $pData['actionContent']=str_replace($rep,$addHTML,$pData['actionContent']); break;}}
if($repOK!=1){$pData['actionContent'].=$addHTML;} //if replacement HTML was not found, append this additional content end of the page content

//add the estore pop div HTML to the $footHTML - NOW BUILT INTO THE FOOTER-STANDARD.PHP FILE
/*$footHTML.='<div id="stPopDiv"><div id="stPopHandleDiv"><!--ajax content--></div><div id="stPopContentDiv"><!--item details will be ajax populated--></div></div>';
<script type="text/javascript">$(document).ready(function(){$("#shopPopDiv").easydrag(true);$("#shopPopDiv").setHandler("popDragHandle");});</script>';*/

if(accessData('estoreGoogleTracking')){$pData['actionContent'].=gaDataLayerUpdate('item-view');} //4-14-22 - add GA dataLayer tracking for checkout process
if(accessData('estoreDataTracking')){estoreDataTrackProcess('itemview');} //12-8-22 NoseJammer

//7-18-22 - if a promo code is included in the URL, attempt to process the code
if($reqVars['pcad']||$reqVars['ptrl']){
	$sessionUpdate=1; $pCode=strtoupper(trim(alphaNumOnly(($reqVars['pcad']?$reqVars['pcad']:$reqVars['ptrl']),'\-',1,1,0))); #error_log('add code: '.$pCode);
	require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/estore-cart-content.php'); 
   $footHTML.=$promoAlert && strpos($promoAlert[0],'<script')!==false?$promoAlert[0]:'<script>alert("'.($promoAlert?strip_tags(str_replace('<br />','\n',$promoAlert[0])):'The Promo Code '.$pCode.' will be used in your order').'");</script>';
   #print '<script>alert("'.($promoAlert?strip_tags(str_replace('<br />','\n',$promoAlert[0])):'The Promo Code '.$pCode.' will be used in your order').'");</script>';}
}

//1-28-25 DBH - direct add-to-cart for memberships
if($reqVars['mem']){
   $memAlert=0;
   if(substr($reqVars['mem'],0,5)=='dscLk'){#error_log(base64_decode(substr($reqVars['mem'],5)));exit;
      $memVars=explode('|',base64_decode(substr($reqVars['mem'],5)));
      if(strtotime($memVars[2])<time()){$memAlert='<script>alert("Sorry, this membership discount link has expired");</script>';}
      else{
         $reqVars['mem']=$memVars[0];
         $_SESSION['acctReqVars']['memCostDiscount']=$memVars[1];
      }
   }
   if($memAlert){$footHTML.=$memAlert;}
   else{$rt='membership'; $inline=1; $p=1; $reqVars['memTypeSelect']=alphaNumOnly($reqVars['mem'],'\_',1,1,0); require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/account.php'); exit;}
}

//send this content to the page setup include
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); 
//if an active user account is required to see pricing and the user is not logged in, then simply RELOAD the estore pages when the user logs in - DONT keep the account window open
//this must come AFTER the inclusion of the header, since the user account required check in the header will reset the loginWaitPage value to zero
if($GLOBALS['loginWaitPage'] || ($_SESSION['masterPrefs']['usrAcctReqForPricing'] && !$_SESSION['usract']['id'])){
	$_SESSION['loginWaitPage']=$GLOBALS['loginWaitPage']?$GLOBALS['loginWaitPage']:$curURL;/*error_log('estore loginWaitPage='.$_SESSION['loginWaitPage']);*/
}

?>