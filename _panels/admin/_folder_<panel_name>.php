<?php

/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR CUSTOM FOLDER RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function customFolderEdit($getData){
	global $curPanel, $recordID, $row;
	switch($getData){
	
	case 'input':
	break;


	case 'validation':
	break;
	
	
	case 'process':
		/*//track down any associated databases and update the records that contain any reference to this image record
		if($newName=$GLOBALS['folderFile__rename']){
			//also make sure the new name is safe - replace any bad characters with underscores
			$newName=alphaNumOnly($newName,"\_\-\."); #$newName=fixFileChars($newName,0);
			$oldPath=$GLOBALS['folderFile__saved'];
			//get the current file extension WITHOUT the dot
			$curExt=removeExt($oldPath,0,1);
			$newPath=dirname($oldPath)."/".$newName.".".$curExt;
			//print $oldPath."<br>".$newPath;
			@$resCk=processDB('query',"SELECT * FROM ".$GLOBALS['tSetupData'][1]." WHERE libimg_1='".$oldPath."'");
			while(@$rowCk=processDB('assoc',$resCk)){
				@$resCk2=processDB('query',"UPDATE `".$GLOBALS['tSetupData'][1]."` SET `libimg_1`='".$newPath."' WHERE `id`='".$rowCk['id']."' LIMIT 1");
			}
		}*/
	break;
	
	
	case "postProcess":
	break;
	
	case "onSubmitJS":
	break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR CUSTOM FOLDER RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function customFolderDisplay($getData){
	global $row, $curPanel, $filterString;
	@$curFile=$GLOBALS['curFile'];
	@$filePath='/_uploads/'.$GLOBALS['tSetupData'][1].'/_source/'.$curFile;
	//print $filePath;
	switch($getData){
	
	case 'title':
	break;
	
	
	case 'subtitle':
	break;
	
	
	case 'delete':
		//code here to run if this file is being deleted
		/*global $removeList;
		foreach($removeList as $curFile){
			//remove this image record from any database entry which contains it
			@$resCk=processDB('query',"SELECT * FROM ".$GLOBALS['tSetupData'][1]." WHERE libimg_1='".$curFile."'");
			while(@$rowCk=processDB('assoc',$resCk)){
				@$resCk2=processDB('query',"UPDATE `".$GLOBALS['tSetupData'][1]."` SET `libimg_1`='' WHERE `id`='".$rowCk['id']."' LIMIT 1");
			}
		}*/
	break;
	
	
	case 'filters':
		//add custom filter data
		$returnData=array();
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
	break;
	
	
	case 'defSortBy':
		$returnData="";
	break;
	
	
	case 'defSortDir':
		$returnData="";
	break;


	case 'header':
		//add custom filter data
		$returnData=array('Database<br />Record Links'=>0);
	break;


	case 'content':
		//create a list of relavent associations for the current file
		$assoc=array();
		@$resCk=processDB('query',"SELECT * FROM `products`");
		while(@$rowCk=processDB('assoc',$resCk)){
			if(removeExt($rowCk["libimg_1"],1,0)==removeExt($filePath,1,0)){$assoc[]="<strong>".$_SESSION['sitePanels']['products']['plr']."</strong>: ".$rowCk["item"];break;}
		}
		//now display the association names (if any)
		if(count($assoc)==0){
			$returnData.='<td align="center"><div class="bodySmallWarning">None</div></td>';
		}else{
			$returnData.='<td align="center" style="padding:8px;">';
			$ainc=1;
			foreach($assoc as $curAssoc){$returnData.="<nobr>".$curAssoc;if(count($assoc)>$ainc){$returnData.='</nobr><br />';}$ainc++;}
			$returnData.='&nbsp;</td>';
		}
	break;
	
	}
	//return whatever data was created
	return $returnData;
}


?>