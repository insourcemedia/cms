<?php
if(empty($receiptHTML)){ //fetch transaction content if not provided
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/txn_functions.php");
	#accessData('setupPrefs','master'); - done in _setup.php now
	$orderID=$_REQUEST['p']?base64_decode($_REQUEST['p']):base64_decode(urldecode($_SERVER['QUERY_STRING'])); #error_log('orderID: '.$orderID);
	$orderID=explode('|',$orderID); @$receiptAction=$orderID[1]; $orderID=$orderID[0]; 
	$ckTable=$_REQUEST['t']?base64_decode($_REQUEST['t']):'_estore_transactions';
	if(!$orderID){die("Sorry, no payment ID provided");}
	$oRes=processDB('query',"SELECT * FROM `".$ckTable."` WHERE `orderID`='".$orderID."' LIMIT 1");
	if(processDB('rowCt',$oRes)<=0){die("Sorry, no payment record found");}
	$oRow=processDB('assoc',$oRes);
	$pmtType=ucfirst($oRow['pmtType']);
	if($_SESSION['sitePanels']['_estore_transactions']['altTitle'.$pmtType]){$pmtType=$_SESSION['sitePanels']['_estore_transactions']['altTitle'.$pmtType];} //custom payment type title
}
?>
<!DOCTYPE HTML>
<html lang="en">
   <head>
      <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
      <title>Online <?php print $pmtType; ?> Receipt</title>
      <link href="/_css/standard.css" rel="stylesheet" type="text/css" />
      <link href="/_css/receipt.css" rel="stylesheet" type="text/css" />
   </head>
   <body>
      <table width="100%" border="0" cellpadding="0" cellspacing="0">
         <tr><td width="100%" align="center" style="padding:0px 20px 0px 20px;">
            <div class="divContainer"><?php if($receiptAction!='email'){ ?>
               <div class="printDiv">
                  <a href="javascript:window.print();"><img src="/_images/shared/icon_printer3.gif" style="float:left;margin-right:6px;position:relative;top:3px;" border="0" /><span style="float:left;">Print Receipt</span></a>
                  <div style="clear:both;"></div>
               </div><?php }/*else{ ?>
               <span class="receiptWebLink">Can&rsquo;t see this email? &nbsp;<a href="#RECEIPTLINK#">Click here to view online</a></span>
               <?php }*/ ?>
               <div class="divHeader">
                  <table width="100%" border="0" cellpadding="0" cellspacing="0">
                     <tr><td align="left" valign="middle">
                        <h1> 
                           <?php print $_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle']; 
                           ?><span class="subtitle"> <span>/</span> <?php print $pmtType; ?>&nbsp;Receipt</span>
                        </h1>
                     </td><td align="right" valign="top">
                     <?php 
                     $receiptImg=accessData('txnReceiptImg')?accessData('txnReceiptImg'):'/_images/logos/receipt.png';
                     if(file_exists($_SERVER['DOCUMENT_ROOT'].$receiptImg)){
                        #print '<img src="'.$receiptImg.'" class="titleLogo" align="absbottom" />';
                        print '<img src="data:image/'.removeExt($receiptImg,0,1).';base64, '.base64_encode(file_get_contents($_SERVER['DOCUMENT_ROOT'].$receiptImg)).'" class="titleLogo" align="absbottom" />';
                     }
                     if($receiptAction!='email'){ //do not include print logo in email messages
                        $receiptPrintImg=accessData('txnReceiptPrintImg')?accessData('txnReceiptPrintImg'):'/_images/logos/receipt-print.png';
                        if(file_exists($_SERVER['DOCUMENT_ROOT'].$receiptPrintImg)){print '<img src="'.$receiptPrintImg.'" class="titleLogoPrint" align="absbottom" />';}
                     }
                     ?>
                     </td></tr>
                  </table>
               </div>
               <div class="divBody">
                  <?php print $receiptHTML?$receiptHTML:generateTxnEmail('receipt','id',$oRow['id'],array('success','',0),3); ?>
               </div>
               <div class="divFooter">
                  <?php
                  if(!empty($_SESSION['masterPrefs']['canadaSeparateProcessing']) && !empty($oRow['shipping']) && strpos($oRow['shipping'],'s:7:"country";s:6:"Canada";')!==false && !empty($_SESSION['masterPrefs']['caShipAddress'])){ //HODAG 7-10-24
                     print '<div class="divFooterAddress">'.$_SESSION['masterPrefs']['caShipAddress'].', '.$_SESSION['masterPrefs']['caShipCity'].', '.$_SESSION['masterPrefs']['caShipProvince'].' '.$_SESSION['masterPrefs']['caShipPostal'].'</div>'; ?>
                     <a class="divFooterLink" href="<?php print siteHostURL(); ?>"><?php print siteHostURL(); ?></a> 
                     <?php if($_SESSION['masterPrefs']['estoreEmailCanada']){ $em=explode(',',decryptData(accessData('encstr'),$_SESSION['masterPrefs']['estoreEmailCanada']),2); ?>
                        &nbsp;&nbsp;/&nbsp;&nbsp;
                        <a class="divFooterLink" href="mailto:<?php print trim($em[0]); ?>"><?php print trim($em[0]); ?></a>
                     <?php } 
                     if($_SESSION['masterPrefs']['caShipPhone']){ ?>
                        &nbsp;&nbsp;/&nbsp;&nbsp; 
                        <a class="divFooterLink" href="tel:<?php print $_SESSION['masterPrefs']['caShipPhone']; ?>"><?php print $_SESSION['masterPrefs']['caShipPhone']; ?></a>
                     <?php }
                  }else{
                     if($_SESSION['masterPrefs']['orgAddress']){print '<div class="divFooterAddress">'.$_SESSION['masterPrefs']['orgAddress'].'</div>'; } ?>
                     <a class="divFooterLink" href="<?php print siteHostURL(); ?>"><?php print siteHostURL(); ?></a> 
                     &nbsp;&nbsp;/&nbsp;&nbsp; 
                     <?php $em=explode(',',clientData("mailTo_storeAlerts"),2); ?>
                     <a class="divFooterLink" href="mailto:<?php print trim($em[0]); ?>"><?php print trim($em[0]); ?></a>
                     <?php if($_SESSION['masterPrefs']['orgPhone']){ ?>
                     &nbsp;&nbsp;/&nbsp;&nbsp; 
                     <a class="divFooterLink" href="tel:<?php print $_SESSION['masterPrefs']['orgPhone']; ?>"><?php print $_SESSION['masterPrefs']['orgPhone']; ?></a>
                     <?php }
                  } //close canada fulfillment ?>
               </div>
            </div>
         </td></tr>
      </table>
      <?php if($receiptAction=='print'){ ?><script type="text/javascript">window.print();</script><?php } ?>
	</body>
</html>