<?php #error_log('in _page'); 
if(strpos($_SERVER['REQUEST_URI'],'/overlay.php')!==false){$content.=$pData['actionContent'];}
else{
	//check for mobile device and use mobile header/footer if requested and available, or use overlay header/footer if requested
	//this is for non-responsive sites that have particular mobile pages or mobile specific setup
	#error_log($page.', '.$pData['lookupURL']);
	$includePrefix=@$mobilePage==1 && !@$_SESSION['noMobile'] && isMobileDevice()?'mb_':($olpg || ($pData['overlay']&&$page!=$pData['lookupURL'])?'ol_':'');
	if($includePrefix!='mb_'){$mobilePage=0;}
	//make sure we are connected to default database at this point regardless of the $altDbOpen variable value
	connectDB(); $altDbOpen=0; 
	#ckActiveDB(1); if($altDbOpen){connectDB();$altDbOpen=0;} //if an alternate DB is open, reconnect to the primary DB to complete page setup
	//include header
	require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/".$includePrefix."header.php");
	//10-29-19 limit YouTube cookies if requested (for GDPR)
	if(GDPRrules('YouTubeNoCookie')){
		$pData['actionContent']=str_replace('https://www.youtube.com/embed','https://www.youtube-nocookie.com/embed',$pData['actionContent']);
	}
	//output whatever page content is available
	#if(@$skipContentProcess){
	#	print $pData['actionContent'];
	#}else{
		print eval(" ?>".processContent($pData['actionContent'])."<?php ");
	#}
	if($postProcessContent){print $postProcessContent;} //print out any content that is meant to skip the content processing step
	//include footer
	require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/".$includePrefix."footer.php"); 
}
?>