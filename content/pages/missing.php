<?php 
recordPageNotFound(); //9-12-25 MOORE - record page not found URLs

//if a wildcard redirect is in use, setup here - created for AIC 1/15/19
if($msg=trim($_SESSION['masterPrefs']['missingMsg'])){
	if(strpos($msg,'wildcard redirect')===0){
		$wcURL=explode("\n",$msg); $wcURL[1]=trim($wcURL[1]);
		if(strpos($wcURL[1],'http')===false){$wcURL[1]='https://'.$wcURL[1];} #print $wcURL[1].$_SERVER['REQUEST_URI']; exit;
		header('HTTP/1.1 301 Moved Permanently');
		header("Location: ".$wcURL[1].$_SERVER['REQUEST_URI']); exit;
	}
}

//otherwise show a page not found message
header("HTTP/1.0 404 Not Found");
$pgTitle="Page Not Found"; $pData=array(); $page=""; $area=""; ?>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/header.php"); ?>
    <div class="page-unavailable-container">
    	<div><?php 
			$msg=$msg?$msg:'Sorry, the page you requested could not be found.';
			if(strpos($msg,'</')!==false){print $msg;}else{print '<h2>'.$pgTitle.'</h2>'.nl2br($msg);} ?>
        </div>
    </div>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/footer.php"); ?>