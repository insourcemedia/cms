<?php $pgTitle="Page Not Available"; $pData=array(); $page=""; $area=""; ?>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/header.php"); ?>
    <div class="page-unavailable-container">
    	<div><?php 
			//extra event hack - added for MAS 8/16/18
			if(strpos($_SERVER['REQUEST_URI'],'/events/?')!==false){$_SESSION['masterPrefs']['unavailableMsg']='Sorry, this event is no longer available.';$pgTitle='Event Unavailable';}
			$srcTxt=trim($_SESSION['masterPrefs']['unavailableMsg']?$_SESSION['masterPrefs']['unavailableMsg']:'Sorry, this page is currently unavailable.');
			if(strpos($srcTxt,'</')!==false){print $srcTxt;}else{print '<h2>'.$pgTitle.'</h2>'.nl2br($srcTxt);} ?>
        </div>
    </div>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/footer.php"); ?>