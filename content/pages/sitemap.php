<?php ob_start(); 
$pData['title']='Sitemap';
require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/navsetup.php"); ?>
	<div id="sitemap-enclose">
        <div id="sitemap-enclose-inner">
            <h2 id="sitemap-title">Sitemap</h2>
           <?php print setupNav('pg'); unset($navArray); ?>
       </div>
   </div>
<?php $pData['actionContent'].=ob_get_clean();
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
?>