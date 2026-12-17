<?php
//add preload images
$preloadItems=array();
//use the thread setup script - access only the teacher FAQs category from the FAQs database and display it here
$rTable='faqs'; $addFilters=" `category`='15'";
#$pData['actionContent'].=setupThreadRecords('faqs',$showRows,$comments,$rss,$share,$permalink,$addFilters);
require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_thread.php"); 
?>