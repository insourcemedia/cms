<?php ob_start(); ?>

<p>CUSTOM HTML HERE</p>

<?php $pData['actionContent'].=ob_get_clean();
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
?>