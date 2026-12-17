<?php //setup checkout process autoscroll if requested - uses autoscroll code in footer-standard.php onload function - mobile-only check is now handled via javascript in header-standard.php
if(accessData('estoreSetup','checkoutAutoScroll')/* || (accessData('estoreSetup','checkoutMobileAutoScroll') && isMobileDevice('',1))*/){ ?>
<script type="text/javascript">var initAutoScrollTarget="checkoutContainerDiv";//"content";</script>
<?php } ?>