<!-- additional panel title controls and info -->
<?php
if(!@$_SESSION['userProfile']['noEdit']){
	//show FTP path if requested
	if(@$_SESSION['sitePanels'][$curPanel]['showPath']){
		$panelFolder=strpos($curPanel,"_folder__")===0?$GLOBALS['tSetupData'][1]:$curPanel;
		$ftpPath=$_SERVER['HTTP_HOST'].'/_uploads/'.$panelFolder.'/_source/';
		$returnData.='<br /><span class="bodyPlain" style="color:rgb(120,120,120);padding:10px 0px 3px 0px;"><em>FTP Path</em> &#x203a; <a target="_blank" href="ftp://'.$ftpPath.'">'.$ftpPath.'</a></span>';
	}
}
?>