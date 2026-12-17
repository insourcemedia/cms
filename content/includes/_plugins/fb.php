<!-- connect to Facebook SDK -->
<script>
	window.fbAsyncInit = function() {
		FB.init({
		  appId      : '<?php print accessData('facebookAppID'); ?>', //share dialog app ID
		  xfbml      : true,
		  version    : 'v2.11'
		});
		//FB.AppEvents.logPageView();
	};
	(function(d, s, id){
		var js, fjs = d.getElementsByTagName(s)[0];
		if (d.getElementById(id)) {return;}
		js = d.createElement(s); js.id = id;
		js.src = "https://connect.facebook.net/en_US/sdk.js";
		fjs.parentNode.insertBefore(js, fjs);
	}(document, 'script', 'facebook-jssdk'));
</script>