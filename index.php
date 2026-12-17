<?php 
if($_SERVER['REQUEST_URI']=='/index.php'){header("Location: http".(!empty($_SERVER['HTTPS'])?'s':'')."://".$_SERVER['HTTP_HOST']);exit;}
require_once($_SERVER['DOCUMENT_ROOT']."/content/index.php");  
?>