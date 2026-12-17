<?php 
#load common script libraries - ALL PATHS RELATIVE in case this script is called up from the command line
#$incPath=$_SERVER['DOCUMENT_ROOT']?$_SERVER['DOCUMENT_ROOT'].'/_libs/':'';
$libsPath=dirname(__FILE__).'/'; 
require_once($libsPath."check_tables.php");
require_once($libsPath."_setup.php"); //NOTE shared_lib.php is now included in the _setup.php file -> some functions call only the _setup.php or shared_lib.php includes
require_once($libsPath."record_filters.php");
require_once($libsPath."record_count.php");
require_once($libsPath."file_remove.php");
require_once($libsPath."file_upload.php");
require_once($libsPath."image_output.php");
require_once($libsPath."email_setup.php");
require_once($libsPath."progress_check.php");
#if(accessData('accountsActive') && @$_SERVER['DOCUMENT_ROOT']){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/acct-functions.php");} //include account functions if needed
#if((accessData('estoreActive')||accessData('eDonationsActive')) && @$_SERVER['DOCUMENT_ROOT']){require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/txn_functions.php");} //include transaction functions if needed
#$levelUpPfx=$_SERVER['DOCUMENT_ROOT']?$_SERVER['DOCUMENT_ROOT']:'..';
$levelUpPfx=$libsPath.'..';
if(accessData('accountsActive')){require_once($levelUpPfx."/content/includes/acct-functions.php");} //include account functions if needed
if(accessData('estoreActive')||accessData('eDonationsActive')||accessData('formBuilderPayments')||accessData('acctAlwaysShowTxnHistory')||accessData('txnForceIncludes')){require_once($levelUpPfx."/content/includes/_estore/txn_functions.php");} //include transaction functions if needed
if(accessData('estoreActive')){require_once($levelUpPfx."/content/pages/estore-content-functions.php");}
if(file_exists($levelUpPfx."/content/includes/site-functions.php")){require_once($levelUpPfx."/content/includes/site-functions.php");} //include site specific functions if needed
if(accessData('estoreGoogleTracking')){require_once($levelUpPfx.accessData('estoreGoogleTracking'));} //added 3-18-21 for HODAG - estoreGoogleTracking should specify a script path within content directory
if(accessData('estoreDataTracking')){require_once($levelUpPfx.'/content/includes/_estore/_track/'.accessData('estoreDataTracking').'.php');} //added 12-8-22 for NOSEJAMMER - estoreDataTracking
if(!function_exists('pgIdSearch')){require_once($levelUpPfx."/content/includes/page_setup.php");} //10-21-25 TLC - if calling a script directly this will be missed since its normally added via index.php
?>