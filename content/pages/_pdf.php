<?php # 7-26-23 see CavCom pdf.css for added styling options ##
//if a base64 encoded querystring was provided, decode its values here - its values will override any other provided values
if(!$_SERVER['QUERY_STRING']){print 'Sorry, no PDF content provided. Please try again.';exit;}
else{
	$vals=base64_decode(urldecode($_SERVER['QUERY_STRING']));
	$vals=explode('|',$vals);
	$t=$vals[0];
	$i=$vals[1];
	$n=$vals[2];
	$p=$vals[3];
}

//grab standard php includes
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

#error_log('t='.$t.', i='.$i.', n='.$n);

//if table and ID were not provided, return an alert
if(!$t || !$i){print 'Sorry, PDF content variables not provided. Please try again.';exit;}

//set a convenience variable pointing to the site root
$siteRoot=siteHostURL(); 

$contentWidth=accessData('HTMLeditorW');

//get content - using email subscription system to clean up and simplify the content
$pContent=sendToSubscribers($t,$i,1,"",1,0,1);
if(!$pContent){print 'Sorry, this content is not currently available.';exit;}

//don't allow images to be surrounded by <strong> tag - messes with floating images
$pCon=explode('<strong><img',$pContent[1]);
if(count($pCon)>1) {
    for($x=1;$x<count($pCon);$x++) {
        $pCon2=explode('>', $pCon[$x], 2);
        $pCon[$x]=$pCon2[0].'><strong>'.$pCon2[1];
    }
    $pContent[1]=implode('<img', $pCon);
}

//to avoid having domPDF crash or display images poorly, do NOT allow any images to include "display:block;" ### IS THIS STILL NEEDED WITH LATEST DOMPDF? ###
$pCon=explode('<img',$pContent[1]); #error_log(count($pCon));
if(count($pCon)>1) {
    for($x=1;$x<count($pCon);$x++) {
        $pCon2=explode('>', $pCon[$x], 2); #error_log( $pCon2[0]);
        #$pCon2[0]=str_replace('display: block;', '', str_replace('display:block;', '', $pCon2[0])); //remove any display:block styling
        #$pCon2[0]=str_replace('auto;', '0;', $pCon2[0]); //remove any auto styling (margins)
        //4-14-22 - if an image width="" px value exists, change it to a percentage width based on 720px wide page
        if($contentWidth && strpos($pCon2[0], 'width="')!==false) {#error_log($pCon2[0]);
            $wCk=explode('width="', $pCon2[0], 2);
            $wCk=explode('"', $wCk[1]);#error_log($wCk[0]);
            $wPerc=round((intval($wCk[0])/$contentWidth)*100);#error_log($wPerc.'%');
            $pCon2[0]=str_replace('width="'.$wCk[0].'"', 'width="'.$wPerc.'%"', $pCon2[0]);
            //set height to auto
            $hCk=explode('height="', $pCon2[0], 2);
            $hCk=explode('"', $hCk[1]);#error_log($hCk[0]);
            $pCon2[0]=str_replace('height="'.$hCk[0].'"', 'height="auto"', $pCon2[0]);
        }
        //put it back together
        $pCon[$x]=$pCon2[0].'><br class="pdf_post_img_br" />'.$pCon2[1];
    }
    $pContent[1]=implode('<br class="pdf_pre_img_br" /><img', $pCon);
}
#$pContent[1]=str_replace('margin: 10px auto;','margin: 10px;',$pContent[1]);
#$pContent[1]=str_replace('auto;',';',$pContent[1]);
#error_log('title='.$pContent[0]); error_log('body='.$pContent[1]); 
#$pContent=array($pContent[0],"Sorry, save-as-pdf is not currently available");
#$pContent[1]=str_replace("&rsquo;","'",$pContent[1]);
#$pContent[1]=convertFromHTML($pContent[1],'UTF-8',0,0,0);
$pContent[1]=htmlForSwf($pContent[1]);

$pContent[1]=str_replace('<div class="email_header_div"><br />','<div class="email_header_div">',$pContent[1]);
$pContent[1]=str_replace('<p><br />','<p>',$pContent[1]);

#file_put_contents($_SERVER['DOCUMENT_ROOT'].'/test/pdf-content-save.php',$pContent[1]);
#$pContent[1]=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/test/pdf-content.php');
#error_log('pContent NOW: '.$pContent[1]);

$pdfCssAvail=file_exists($_SERVER['DOCUMENT_ROOT'].'/_css/pdf.css');
	
//setup page HTML for output
ob_start(); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
   <head>
      <title><?php #print alphaNumOnly($pContent[0],1,0,1); 
		print str_replace('&rsquo;',"'",str_replace('&lsquo;',"'",str_replace('&rdquo;','"',str_replace('&ldquo;','"',$pContent[0]))));
		?></title>
      <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<?php #DONT use the editorCSS IF a separate pdf.css stylesheet is available - editor CSS may have incompatible styles 
      if(!$pdfCssAvail){ ?><link href="<?php print $siteRoot.accessData('HTMLeditorCSS'); ?>" rel="stylesheet" type="text/css" /><?php } ?>
      <base href="<?php print $siteRoot; ?>/" />
      <style type="text/css">
         /*base input widths on max PDF input width of 516px*/
         html{background:#fff;}
         body *{font-family: Helvetica, Arial, sans-serif !important;}
         body{padding:0px;background:#fff;margin:35px 35px 50px 35px;}
         body,p{font-size:14px;line-height:1.2em;font-weight:normal;}
         img{max-width:100%;height:auto;}
         .nopdf,.pdfhide{display:none;}
         <?php if($pdfCssAvail){include($_SERVER['DOCUMENT_ROOT'].'/_css/pdf.css');} ?>
      </style>
   </head>
   <body>
		<?php
      $pdfImg='/_images/logos/'.(file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/logos/pdf.jpg')?'pdf':'small').'.jpg';
      $imageData=getimagesize($_SERVER['DOCUMENT_ROOT'].$pdfImg);
      $pdfImgWidth=$_SESSION['mediaDef']['pdf']['maxW']?$_SESSION['mediaDef']['pdf']['maxW']:300;#error_log('maxW: '.$_SESSION['mediaDef']['pdf']['maxW']);
      $pdfImgHeight=$_SESSION['mediaDef']['pdf']['maxH']?$_SESSION['mediaDef']['pdf']['maxH']:70;
      $_SESSION['pdfHeaderSize']=resizeRect($imageData[0],$imageData[1],$pdfImgWidth,$pdfImgHeight,0,0,0);
      ?>
      <div class="pdf_logo_div"><img src="<?php print $siteRoot.$pdfImg; ?>" style="width:<?php print $_SESSION['pdfHeaderSize'][0]; ?>px;height:<?php print $_SESSION['pdfHeaderSize'][1]; ?>px;" /></div>
      <?php 
		print $pContent[1]; ?>
      <?php /* ### HANDLING THIS VIA THE outputDOMPDF() FUNCTION NOW TO INCREASE SECURITY BY DISALLOWING INLINE PHP RENDERING ###
      <script type="text/php">
      //DOM PDF OUTPUT SPECIFIC CODE - ONLY RUNS DURING PDF OUTPUT PROCESS - ADDING PAGE ELEMENTS DIRECTLY TO PDF CANVAS
      if(isset($pdf)){
         //$font = Font_Metrics::get_font("helvetica","normal");
         $font = $fontMetrics->getFont('helvetica','normal');
         $pdf->page_text(552, 760, "page {PAGE_NUM}", $font, 7, array(0,0,0));
         $pdf->page_text(34, 760, "© ".@date("Y",time())." ".$_SESSION['masterPrefs']['siteTitle'].", All Rights Reserved.", $font, 7, array(0,0,0));
      }
      </script> */ ?>
    </body>
</html>
<?php
//send generated HTML to DOMPDF
$pdfHTML=ob_get_clean();
if(!$_GET['pdfPg']){
	$pdfTitle=urlPrepString(convertFromHTML(str_replace(" ","-",($n?$n:$_SERVER['HTTP_HOST']))),1,1,0,0,0).".pdf";
	if(!$p){$p='stream';}
	outputDOMPDF($pdfHTML,$pdfTitle,$p,"",'page_download');
}else{
	print $pdfHTML;
}
?>