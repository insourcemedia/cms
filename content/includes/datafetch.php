<?php
//clear the openVideoStream session value by including media_embed script here - called here since this script only loads when a standard site page URL is called - 5/12/21 MAS
$vsclose=1; require_once($_SERVER['DOCUMENT_ROOT']."/_libs/media_embed.php"); 
//if a warning was passed, DONT load the includes
if($warning=strip_tags($_REQUEST['warning'])){print $warning;exit;}
//add any rquested headers
if(@$addHeaders){foreach($addHeaders as $header){header($header);}}
//grab php includes
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//setup the current URL, page and area variables - 6-2-26 NJ - moved to shared_lib functions
$curURL=retCurURL();
$curURLNoVars=retCurURLNoVars();
$curRelURLNoVars=retCurRelURLNoVars();
$urlPath=$_SERVER['HTTP_HOST'].dirname($_SERVER['PHP_SELF']);//6-2-26 - is this used by any custom scripts? $urlPath ARRAY is set in index.php
//ONLY attempt to set the area and page variables if NOT already set (they will have already been set for database managed pages)
if(!isset($area)){$area=substr(dirname($_SERVER['PHP_SELF']),1);}
if(!isset($page)){$page=removeExt(basename($_SERVER['PHP_SELF']),1,0);}
//if the area==home then clear the area variable - the homepage does NOT have an area value
if($area=='home'){$area="";$page="home";} #error_log("area=".$area.", page=".$page);
//check to see if URL requires modification
validatePageURL();
//set variables to hold any additional javascript onLoad code AND HTML that should appear outside content area
if(!$onLoadJS){$onLoadJS="";} if(!$footHTML){$footHTML="";}
//get the current time
$curTime=time(); #$curTime=getCentralTime(1);
//load  setup XML data
?>