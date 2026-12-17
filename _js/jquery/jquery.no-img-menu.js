//DISABLE RIGHT CLICK context menu over images

$(document).ready(function(){
	$('img').bind('contextmenu',function(e){
		return false;
	});
});