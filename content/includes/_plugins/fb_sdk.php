<!--FaceBook SDK-->
<div id="fb-root"></div>
   <script>
   window.fbAsyncInit = function() {
   FB.init({
      appId      : '<?php print accessData("facebookAppID"); ?>',
      xfbml      : true,
      version    : 'v2.3'
   });
   };
   (function(d, s, id){
      var js, fjs = d.getElementsByTagName(s)[0];
      if (d.getElementById(id)) {return;}
      js = d.createElement(s); js.id = id;
      js.src = "//connect.facebook.net/<?php print accessData('fbAltLanguage')?accessData('fbAltLanguage'):'en_US'; ?>/sdk.js";
      fjs.parentNode.insertBefore(js, fjs);
   }(document, 'script', 'facebook-jssdk'));
</script>