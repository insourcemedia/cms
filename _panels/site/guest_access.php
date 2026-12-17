<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
//check to be sure the current user is a guest, and that there are records for this guest to see.  If not, shoot back to the login screen
if($_SESSION['userProfile']['type']!='guest' || empty($_SESSION['guestRecords'])){
	$warning="There are no files available<br />under your login.";
	header("Location: http://".$_SERVER['HTTP_HOST']."/_libs/access_router.php?accessArea=error&warning=".$warning);
	exit;
}
//otherwise, create a table to present the records available to this user
?>
<html>
<head>
<title>Guest Access</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<link href="/_css/site.css" rel="stylesheet" type="text/css" />
</head>
<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">	
<table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0">
<tr>
<td align="center" valign="top">
	<table id="contentTable" width="760" border="0" cellpadding="0" cellspacing="4" style="padding:10px 5px 10px 5px;">
	<tr>
	<td width="100%" align="center"><!--<h1>Records for <?php //print $_SESSION['userProfile']['name'] ?></h1>-->
		<table width="100%" border="1" cellpadding="4" cellspacing="0" class="tableSetup">
		<tr class="tableHeader">
		<td align="center">Database</td>
		<td align="center">Category</td>
		<td align="center">Title</td>
		<td align="center">Image</td>
		<td align="center">Available&nbsp;Formats<br /><span style="font-size:10;color:rgb(90,90,90);">(click to download)</span></td>
		<?php 
		//run through the guestRecords array and create needed table rows
		#NOTE - LOOKING ONLY FOR LIBIMG_1 IMAGE COLUMN, WHIC MAY NOT ALWAYS BE THE CASE, SO WE MAY NEED A SWITCH STATEMENT DEPENDING ON CURRENT TABLE TO DISPLAY CORRECT DATA
		$rowInc=0;
		//print(count($_SESSION['guestRecords']))."<br>";
		//print_r($_SESSION['guestRecords'][4])."<br>";
		foreach($_SESSION['guestRecords'] as $curPos=>$curRecord){
			//make sure the current guest record isnt the name of a tab
			//error_log($curPos);
			if(is_int($curPos)){
				$returnData="";
				$rowInc++;
				$returnData.="\n<tr class=\"";
				//alternate the row colors
				if($rowInc&1){$returnData.="rowOdd\">";}else{$returnData.="rowEven\">";}
				//get the dispImg from the sitePanels setup for the current table
				$imgCol=$_SESSION['sitePanels'][$curRecord['table']]['dispImg'];
				//do the mysql query for this record
				@$result=processDB('query',"SELECT * FROM ".$curRecord['table']." WHERE id='".$curRecord['id']."'");
				@$row=processDB('assoc',$result);
				$returnData.='<td align="center">'.$_SESSION['sitePanels'][$curRecord['table']]['plr'].'</td>';
				$returnData.='<td align="center">';if(!@$row["category"]){$returnData.='N/A';}else{$returnData.=$row["category"];}$returnData.='&nbsp;</td>';
				//if no title or name column exists, use the image filename itself
				$returnData.='<td align="center" class="bodySmallBold">';
				$dispTxt=@$row["title"];
				if(!$dispTxt){$dispTxt=@$row["name"];}
				if(!$dispTxt){$dispTxt=str_replace("_"," ",removeExt(basename($row["libimg_1"]),1,0));}
				if(!$dispTxt){$dispTxt=str_replace("_"," ",removeExt(basename($row["libfile_1"]),1,0));}
				$returnData.=$dispTxt.'&nbsp;</td>';
				$returnData.='<td align="center">';
				//if this is a libfile column, and there is not an image column, show /_images/shared/_xc_file_icon.gif image
				if(strpos($imgCol,'libFile')===0){
					$returnData.=imageOutput(array('src'=>$row[$imgCol],'output'=>'thumbImg','dispW'=>50,'dispH'=>50));
				}else{
					$returnData.='<a href="'.imageOutput(array('src'=>@$row[$imgCol],'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>@$row[$imgCol],'output'=>'thumbImg')).'</a>';
				}
				$returnData.='&nbsp;</td>';
				//display formats for either images of files - preferring images
				$returnData.=formatsDisplay($row[$imgCol],1,$curRecord['table']);
				print $returnData."</tr>";
			}
		}
		?>
		</tr>
		</table>
	</td>
	</tr>
	</table>
</td>
</tr>
</table>
</body>
</html>

