<!--add required estore action forms, depending on cart type-->
<input type="hidden" name="cartType" id="cartType" value="<?php print accessData('cartType'); ?>" />

<?php if(accessData('cartType')=='pp'){ #setup paypal cart forms ?>
    <form action="<?php print accessData('ppSubmitURL'); ?>" method="post" style="margin:0px;padding:0px;" name="showCartForm" id="showCartForm">
        <input type="hidden" name="cmd" value="_cart" />
        <!--<input type="hidden" name="rm" value="2" />-->
        <input type="hidden" name="return" value="<?php print siteHostURL(); ?>/estore-complete?pp=1" />
        <input type="hidden" name="cancel_return" value="<?php print siteHostURL(); ?>/estore" />
        <input type="hidden" name="notify_url" value="<?php print accessData('ppNotifyURL'); ?>" />
        <input type="hidden" name="display" value="1" />
        <input type="hidden" name="business" value="<?php print accessData('ppMerchantID'); ?>" />
    </form>
    <form action="<?php print accessData('ppSubmitURL'); ?>" method="post" style="margin:0px;padding:0px;" name="addItemForm" id="addItemForm">
        <input type="hidden" name="cmd" value="_cart" />
        <input type="hidden" name="rm" value="1" /><!--return no data-->
        <input type="hidden" name="return" value="<?php print siteHostURL(); ?>/estore-complete?pp=1" />
        <input type="hidden" name="cancel_return" value="<?php print siteHostURL(); ?>/estore" />
        <input type="hidden" name="notify_url" value="<?php print accessData('ppNotifyURL'); ?>" />
        <input type="hidden" name="item_number" id="item_number" value="" />
        <input type="hidden" name="item_name" id="item_name" value="" />
        <input type="hidden" name="amount" id="amount" value="" />
        <?php if($_SESSION['masterPrefs']['weightReq']){ ?><input type="hidden" name="weight" id="weight" value="0" /><?php } ?>
        <input type="hidden" name="xnoship" id="xnoship" value="0" />
        <input type="hidden" name="on0" id="on0" value="" />
        <input type="hidden" name="os0" id="os0" value="" />
        <input type="hidden" name="on1" id="on1" value="" />
        <input type="hidden" name="os1" id="os1" value="" />
        <input type="hidden" name="quantity" value="" />
        <input type="hidden" name="add" value="1" />
        <!--<input type="hidden" name="display" value="1" />-->
        <input type="hidden" name="business" value="<?php print accessData('ppMerchantID'); ?>" />
    </form>
<?php }else{ #setup onsite cart form ?>
    <form action="/estore-cart" method="post" style="margin:0px;padding:0px;" name="addItemForm" id="addItemForm">
    <input type="hidden" name="itmAct" id="itmAct" value="add" />
    <input type="hidden" name="itmID" id="itmID" value="" />
    <input type="hidden" name="itmQty" id="itmQty" value="" />
    <input type="hidden" name="itmOpt" id="itmOpt" value="" />
    <input type="hidden" name="itmNote" id="itmNote" value="" />
    <input type="hidden" name="itmCatID" id="itmCatID" value="" />
    <!--<input type="hidden" name="itmCatTitle" id="itmCatTitle" value="" />-->
    <!--<input type="hidden" name="itmAddlOpt" id="itmAddlOpt" value="" />-->
    <!--<input type="hidden" name="itmAddlOptTitle" id="itmAddlOptTitle" value="" />-->
    </form>
<?php } ?>