<?php
//include site specific inventory sync script - Zubaz
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
if($invscript=accessData('estoreSetup','inventorySyncScript')){
   require_once($_SERVER['DOCUMENT_ROOT'].$invscript);
}
?>