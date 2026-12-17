<?php $preloadItems=array(); #ob_start(); #CONTACT 

$pData['actionContent'].=setupThreadRecords('bios',1000,0,0,0,0,'');

#$rTable='bios'; #$addFilters=" `category`='15'";
#require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_thread.php"); 

$pData['actionContent'].='<hr class="hr-tall" style="margin-top:0px;" />';

ob_start(); ?>
<tr>
<td align="right" width="20%">Direct To:</td>
<td align="left" width="80%"><select name="recipient" id="recipient"><option value="">-- Select Sales Rep --</option><?php
$sRes=processDB('query',"SELECT * FROM `bios` WHERE `approved`='1' AND `eAdd`!='' ORDER BY `dispOrder`+0 ASC");
while($sRow=processDB('assoc',$sRes)){
	print '<option value="'.decryptData(accessData('encstr'),$sRow['eAdd']).'">'.$sRow['firstName'].' '.$sRow['lastName'].'</option>';
}
?></select></td>
</tr>
<?php $formExtraContent=ob_get_clean();

$formSkipAddress=1;
require_once($_SERVER['DOCUMENT_ROOT']."/content/forms/contact-us.php"); 

#$pData['actionContent'].=ob_get_clean();
//display the rest of the page info normally
#require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
?>