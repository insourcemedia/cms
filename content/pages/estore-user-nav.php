<div id="shopAcctContent">
	<?php if($_SESSION['masterPrefs']['shopNavShowAcctAccess'] && accessData('txnUserAccts')){ ?>
        <div id="acct-access" class="shopAcctAccessDiv"><?php require_once($_SERVER['DOCUMENT_ROOT'].'/content/includes/acct-access.php'); ?><div style="clear:both;"></div></div>
    <?php } if($_SESSION['masterPrefs']['shopNavShowCart']){ ?>
    <div id="acct-cart" class="shopAcctCartDiv">
        <a href="<?php print accessData('altSiteRootURL')??''; ?>/estore-cart" id="shopAcctCartLink"><?php print $_SESSION['masterPrefs']['shopNavCartTitle']?$_SESSION['masterPrefs']['shopNavCartTitle']:'Cart'; ?> <span id="shopAcctCartCt" class="cart-item-ct"><?php 
        if($_SESSION['cart']['itemCount']||$_SESSION['masterPrefs']['shopNavShowEmptyCartCt']){ print '('.intval($_SESSION['cart']['itemCount']).' item'.($_SESSION['cart']['itemCount']!=1?'s':'').')';} ?></span></a>
        <?php if(accessData('accountsActive') && accessData('accountWishList')){ ?><a href="javascript:showPopDiv('ac','','acct','wishList');" id="shopAcctWishlistLink">Wish List</a><?php } ?>
        <div style="clear:both;"></div>
    </div>
    <?php } if($_SESSION['masterPrefs']['shopNavShowSearch']){ ?>
    <div id="acct-search" class="shopAcctSearchDiv">
        <form action="/search" name="searchForm" id="searchForm" method="post" style="margin:0px;padding:0px;" onsubmit="return runSearch();">
            <input type="hidden" name="stDef" id="stDef" value="search here &amp; press return" />
            <input type="text" name="st" id="st" value="search here &amp; press return" onfocus="$(this).val('').css({'color':'#000','fontStyle':'normal'});" /><a 
            href="javascript:runSearch();" id="stRunSearch">&#x00bb;</a>
        </form>
        <div style="clear:both;"></div>
    </div>
    <?php } if($_SESSION['masterPrefs']['shopNavShowPersonalShopper']){ ?><a href="javascript:ePersonalShopper();" id="shopPersonalShopperLink">&#x203a; Request a Personal Shopper</a><?php } ?>
    <div style="clear:both;"></div>
</div>