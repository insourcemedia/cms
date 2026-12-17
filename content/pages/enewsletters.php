<?php #error_log('in enewsletters'); 
//grab includes and unpack variables if this script is being called directly 
if(strpos($_SERVER['PHP_SELF'],'enewsletters.php')!==false){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
	//make sure sent variables are clean
	$varList=array('mID','mRt','mOneTime','pv','fwd','pdf','emlnk');
	foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1);}
	#@$getBase64=explode('|',base64_decode($_SERVER['QUERY_STRING']));
}

#error_log('ckType='.$ckType.', pID='.$pID.', pData[title]='.$pData['title'].', rID='.$rID.', rData[title]='.$rData['title']);

if($mID){$rID=$mID;} //if mID was provided, convert it to rID for use below ad to match CMS item level conventions
elseif($getBase64 && @intval($getBase64[0])>0){$rID=intval($getBase64[0]);} //record ID may have been sent in a base64 encoded GET string - check for that here (created in main index.php)
#elseif($pID && $pData['oneTime']){$rID=$pID;} //oneTime messages will NOT be approved, so we land here in the ckType==item step. one-time messages are NEVER shown on site pages or in the threads system

//prep PDF output variable
$pdf=$pdf || ($getBase64 && in_array('pdf',$getBase64))?1:0;

//if in the CMS system and looking for a particular newsletter record, proceed here
if(!$rID && $ckType=='item'){require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_item.php"); exit;}

//if no record ID is availble, either show newsletter threaded list or reroute to the homepage
if(!$rID){
	if(($pID && !$pData['approved']) || $pData['threadHide'] || !accessData('newsletterShowAll')){ 
		header("Location: ".siteHostURL()); exit;
	}else{ //setup available newsletters thread
		#$pData['actionContent'].=setupThreadRecords('enewsletters',10000,0,0,0,0);
		#require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php"); exit;
		require($_SERVER['DOCUMENT_ROOT']."/content/pages/_thread.php"); exit;
	}
}

//if still here with a record ID, this newsletter needs to be shown as a stand-alone page - records shown within the site layout will have been setup already
if($rID){ #print 'stand alone';
	//retrieve current newsletter data and generate page
	#@$res=processDB('query',"SELECT * FROM `enewsletters` WHERE `id`='".$rID."'".(!$pv?" AND (`approved`='1' OR `oneTime`='1')":"")." LIMIT 1");
	@$res=processDB('query',"SELECT * FROM `enewsletters` WHERE `id`='".$rID."'".($pv||$mRt=='email'?"":" AND `approved`='1'")." LIMIT 1");
	if(!@$row=processDB('assoc',$res)){$row=array('title'=>'Newsletter Not Found','actionContent'=>"<p><strong>We're sorry.</strong><br />The newsletter you have requested is not available.</p>");}
	
	//if PDF output was requested, prep the page content here - NOTE that dompdf .06 uses a 100px/inch grid system, whereas .05 uses 75px/inch
	if($pdf){
		$siteRoot=siteHostURL();
		$pWidth=accessData('newsletterPdfOutputW')?accessData('newsletterPdfOutputW'):accessData('HTMLnewsletterEditorW');
		$pMargin=floor((850-intval($pWidth))/2);
		$pTitle=str_replace(" ","-",$row['title']);
		$pgHTML=$row['actionContent'];
		//if there is a PDF conversion template available for the current eNewsletter system, include it here to process eNewsletter HTML for safe PDF output
		if(accessData('newsletterTemplatePDF')){require_once($_SERVER['DOCUMENT_ROOT'].accessData('newsletterTemplatePDF'));}
		//wrap the final page HTML code with the standard PDF output header and body tags
		$pgHTML='<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
		<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
		<head>
			<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
			<title>'.$pTitle.'</title>
			<base href="http://'.$siteRoot.'/" />
			<link href="'.$siteRoot.'/_css/standard.css" rel="stylesheet" type="text/css" />
			<link href="'.$siteRoot.(accessData('HTMLnewsletterCSS')?accessData('HTMLnewsletterCSS'):accessData('HTMLeditorCSS')).'" rel="stylesheet" type="text/css" />
			<style type="text/css">body{background:#fff;padding:0px;margin:50px '.$pMargin.'px 50px '.$pMargin.'px;width:'.$pWidth.'px;}</style>
		</head>
		<body>'.$pgHTML.'</body></html>';
		//make sure all relative links are absolute, etc.
		$pgHTML=prepEmailContent($pgHTML,1);
		//generate the PDF output
		#print $pgHTML;
		outputDOMPDF($pgHTML,$pTitle.'.pdf','',0,0,0,'06');
		#outputDOMPDF($pgHTML,$pTitle.'.pdf','',0,0,0,'');
	}else{ #error_log('stand alone');
		//if coming from an email 'view as webpage' link, check to see if this newsletter should be shown onsite rather than alone
		if(($emlnk||($get && in_array('emlnk',$get))||($getBase64 && in_array('emlnk',$getBase64))) && accessData('newsletterShowOnsite') && $row['approved']){
			header("Location: ".prepActionLink($row['id'],$row['action'],"hrefAbs",$row['title'])); exit;
		}
		//one time messages always use the preview link, since theses messages are NOT marked as approved, and should NOT be easily discoverable via URL tweaking
		#$pgLink=$mOneTime||!$row['approved']||!accessData('newsletterShowOnsite')?'/enewsletters/?'.urlencode(base64_encode($row["id"].'|pv')):prepActionLink($row['id'],$row['action'],"hrefAbs",$row['title']); #error_log($pgLink);
		$pgLink='/enewsletters/?'.urlencode(base64_encode($row["id"].'|pv|emlnk')); #error_log($pgLink);
		#prepEmailPage($content,$isNewsletter=0,$onsiteDisp=0,$pgTemplate="",$pgTitle="",$pgLink="",$unsubLink="",$recID=0)
		//if the current newsletter has an action template selected, check to see if this particular template also requires an alternate include wrapper template
		$pgTemplate=accessData('newsletterTemplate');
		if($row['actionTemplate']){
			$tRow=processDB('queryAssoc',("SELECT * FROM `_page_templates` WHERE `id`='".$row['actionTemplate']."' LIMIT 1"));
			if($tRow['include']){$pgTemplate=$tRow['include'];}
		}
		#function prepEmailPage($content,$isNewsletter=0,$onsiteDisp=0,$pgTemplate="",$pgTitle="",$pgLink="",$unsubLink="",$recID=0){ 
		$pgHTML=prepEmailPage($row['actionContent'],1,$mRt!="email"?1:0,$pgTemplate,$row['title'],$pgLink,!$mOneTime||$_SESSION['masterPrefs']['nlOneTimeUnsub']=='yes'?'newsletter':'',$row["id"],accessData('newsletterNonUTF8')?0:1);
      #prepEmailPage($content,$isNewsletter=0,$onsiteDisp=0,$pgTemplate="",$pgTitle="",$pgLink="",$unsubLink="",$recID=0,$utf8=0)
		//if this newsletter is being forwarded, setup javascript here
		//NOTE THAT the forwarding person's email address MAY be included as the last parameter in the getBase64 array - include that if it exists ## ADD THAT CODE IF WANTING TO TRACK REFEREE ##
		if($fwd||($get && in_array('fwd',$get))||($getBase64 && in_array('fwd',$getBase64))){$pgHTML=str_replace("//ONLOAD-ADDITIONS//","\nenewsForward(".$row["id"].");\n",$pgHTML);}
		
		#$pgHTML=prepEmailContent($pgHTML,0);
		print $pgHTML;
	}
}

//add to site page display
#require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");

?>