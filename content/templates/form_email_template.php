<?php #GENERIC form submission email template #
$urlPfx=siteHostURL(); //setup correct site URL host
//now, start the output buffer so we can capture the generated html for immediate display, or sending as an email
ob_start(); ?>
<!DOCTYPE HTML>
<html lang="en">
<head>
   <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
   <?php if($rte=="web"){print '<title>'.$pData['title'].'</title>';} ?>
   <style type="text/css">
   <?php 
   print file_get_contents($_SERVER['DOCUMENT_ROOT'].'/_css/standard.css');
   print file_get_contents($_SERVER['DOCUMENT_ROOT'].'/_css/receipt.css');
   ?>
   </style>
</head>
<body>
	<?php if(empty($isEmailWebpage) && empty($noDirectLink)){ ?>
   <div style="padding:5px 0px 1px 0px;font-size:11px;text-align:center;"> 
      Can&rsquo;t see this email? <a href="#DIRECTLINK#" style="font-style:italic;">Click here to view online.</a>
   </div>
   <?php } ?>
   <table width="100%" border="0" cellpadding="0" cellspacing="0">
      <tr><td width="100%" align="center" style="padding:0px 20px 0px 20px;">
         <div class="divContainer">
            <div class="divHeader">
               <table class="headerTable" width="100%" border="0" cellpadding="0" cellspacing="0">
                  <tr><td align="left" valign="middle">
                     <h1><?php print $_SESSION['masterPrefs']['orgTitle']?$_SESSION['masterPrefs']['orgTitle']:$_SESSION['masterPrefs']['siteTitle']; ?><br /><span class="subtitle">#TITLE#</span></h1>
                  </td><td align="right" valign="middle">
                     <?php 
                     $receiptImg=accessData('txnReceiptImg')?accessData('txnReceiptImg'):'/_images/logos/receipt.png';
                     if(file_exists($_SERVER['DOCUMENT_ROOT'].$receiptImg)){
                        #print '<img src="'.$receiptImg.'" class="titleLogo" align="absbottom" />';
                        print '<img src="data:image/'.removeExt($receiptImg,0,1).';base64, '.base64_encode(file_get_contents($_SERVER['DOCUMENT_ROOT'].$receiptImg)).'" class="titleLogo" align="absbottom" />';
                     }
                     if(!empty($isEmailWebpage)){ //do not include print logo in email messages
                        $receiptPrintImg=accessData('txnReceiptPrintImg')?accessData('txnReceiptPrintImg'):'/_images/logos/receipt-print.png';
                        if(file_exists($_SERVER['DOCUMENT_ROOT'].$receiptPrintImg)){print '<img src="'.$receiptPrintImg.'" class="titleLogoPrint" align="absbottom" />';}
                     }
                     ?>
                  </td></tr>
               </table>
            </div>
            <div class="divBody">
               #CONTENT#
            </div>
            <div class="divFooter">
               <?php if(!empty($unsubLink)){print $unsubLink;} //5-19-25 DBH vid lib recommendation emails ?>
               <?php if($_SESSION['masterPrefs']['orgAddress']){print '<div class="divFooterAddress">'.$_SESSION['masterPrefs']['orgAddress'].'</div>'; } ?>
               <a class="divFooterLink" href="<?php print siteHostURL(); ?>"><?php print siteHostURL(); ?></a> 
               &nbsp;&nbsp;/&nbsp;&nbsp; 
               <?php $em=explode(',',clientData("mailTo_storeAlerts"),2); ?>
               <a class="divFooterLink" href="mailto:<?php print trim($em[0]); ?>"><?php print trim($em[0]); ?></a>
               <?php if($_SESSION['masterPrefs']['orgPhone']){ ?>
               &nbsp;&nbsp;/&nbsp;&nbsp; 
               <a class="divFooterLink" href="tel:<?php print $_SESSION['masterPrefs']['orgPhone']; ?>"><?php print $_SESSION['masterPrefs']['orgPhone']; ?></a>
               <?php } ?>
            </div>
         </div>
      </td></tr>
   </table>
</body>
</html>