<?php #error_log('in _item'); 
//if this item is part of a thread, reroute to the threaded display (if there is a page name or page URL in the _page_setup which matches the current $page value)
if($pCkID || $pCkID=pgIdSearch()){
	//save the item specific data, and setup the threaded layout
	$rType=$pType; $rID=$pID; $rTable=$pTable; $rData=$pData;
	$ckType='page'; $page=$pCkID; $fileCheck=0; require($_SERVER['DOCUMENT_ROOT'].'/content/includes/page_locate.php');
	require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_thread.php"); 
}else{
	//if this is not a threaded item, simply display the item content here
	require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/header.php");
	$content=$pData['actionContent'];
	if(@$pData['myimg_1']){
		//if an image is available, put it inside the content if the content begins with a paragraph, otherwise place it before the content
		$imgHTML='<img style="margin:5px 15px 15px 0px;" align="left" 
		src="'.imageOutput(array('outputFolder'=>'page','src'=>$pData['myimg_1'],'maxW'=>$_SESSION['mediaDef']['screen']['maxW'],'maxH'=>$_SESSION['mediaDef']['screen']['maxH'],'format'=>'jpg','output'=>"returnRelURL",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0)).'" />';
		$content=(strpos($content,'<p>')===0?substr_replace($content,$imgHTML,3,0):$imgHTML.$content);
	}
	//now add a return link to previous page if requested
	if($_SESSION['sitePanels']['carousel']['showItemBackBtn']){$pData['actionContent'].='<a class="cssBtn1" href="javascript:history.back();">&#x00ab; Back to Previous Page</a>';}
	//output content and add footer
	print eval(" ?>".processContent($pData['actionContent'])."<?php ").'<div style="clear:both;"></div>';
	require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/footer.php"); 
} 
?>