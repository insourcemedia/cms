<?php //estore item preview overlay - used in at least estore-content page and search results page
if($_SESSION['masterPrefs']['showItemPrevDiv']){
	$footHTML.='
	<div id="shopItemPrevDiv" align="center">
		<div id="shopItemPrevImgDiv"><img name="shopItemPrevImg" id="shopItemPrevImg" src="/_images/shared/spacer.gif" /></div>
		<div id="shopItemPrevTxt">&nbsp;</div>
		<div style="clear:both;"></div>
	</div>';
	$onLoadJS.='
   $("#shopItemPrevImg").on("load",function(){showItemPrevPop();}); //jquery 3+ show the preview overlay once the preview image is loaded
	document.onmousemove=moveItemPreview; //start the product preview overlay div tracking';
    #//$("#shopItemPrevImg").load(function(){showItemPrevPop();}); 
}
?>