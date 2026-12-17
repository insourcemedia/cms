<?php
require($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//extract($_REQUEST);
//make sure sent variables are clean
$checkList=array('recordID','myTable','myCol','checkFolder','checkSelectList','selectArray','checkDB','checkTable','groupCol','itemCol','dispCol','exclude','tempDelim','useDelim','distinctItems','selectAll','indentCol','dispColStrRm',
'assocCol','myAssoc','myAssocOnly','reverse','dispImg','hideItem','thumbSize', 'orderBy','orderDir','prependCols','appendCols','skipID','skipGrpVal','gColNote','groupColTable','groupColName','appendDispCols','prependDispCols',
'condCol','condLike','condNot','condVal','condString');
//use the checkSlashes to remove any automatic escaping, but dont add new escaping (3rd parameter=0)
foreach($checkList as $curItem){
	if($curItem=='selectArray'){$checkSelectList=json_decode($_REQUEST[$curItem],1);} //2-1-22 add ability to receive and decode a custom select list for use below
	else{$$curItem=checkSlashes(strip_tags($_REQUEST[$curItem]),0,0);}
}

//if prependCols and/or appendCols arguments were sent, convert them to arrays
if($prependCols){$prependCols=explode('|',$prependCols);}
if($prependDispCols){$prependDispCols=explode('|',$prependDispCols);}
if($appendCols){$appendCols=explode('|',$appendCols);}
if($appendDispCols){$appendDispCols=explode('|',$appendDispCols);}

#if thumbSize was passed, use that image sizing, otherwise default to 50x50
if($thumbSize){$maxW=$thumbSize;$maxH=$thumbSize;}else{$maxW=50;$maxH=50;}
	
//IF myAssoc was sent AND the tempDelim and useDelim values were sent, then we need to update the delimiter in the myAssoc value - 
//NOTE that this is simply a stupid workaround for Dreamhost because of trouble with a myAssoc string with 2 pipe delimiters and more than 2 words in the strings between the pipes
if($myAssoc && $tempDelim && $useDelim){$myAssoc=str_replace($tempDelim,$useDelim,$myAssoc);}

//first gather any records/files associated with the current record
//NOTE that a record need not have been approved to appear in this list, since this association itself will not impact availability of either this photo or the associated product 
$assocGroup=array();$myGroup=array();

if($myCol && $recordID && $myTable){
	//if we are looking at an existing record, create an array of the records/files that are currently associated with the open record
	@$result=processDB('query',"SELECT `".$myCol."` FROM `".$myTable."` WHERE id='".$recordID."'");
	@$row=processDB('assoc',$result);
	if($row && $row[$myCol]){$assocGroup=explode("~",$row[$myCol]);}
	if($reverse){$myGroup=$assocGroup;}
}

//if the checkDB value was sent, switch to the specified DB to create options lists below
if($checkDB){processDB('selectDB',$checkDB);}
	
$body="";
//if the selectAll argument was sent, create an option to select/deselect all
if($selectAll){
	$body.='<div style="padding:2px 2px 6px 2px;margin-bottom:2px;border-bottom:1px dashed #999;"><a href="javascript:toggleSelectAll(\'all\');" class="bodySmallHot"
	>Select All</a>&nbsp;<strong>|</strong>&nbsp;<a href="javascript:toggleSelectAll(\'none\');" class="bodySmallHot">Deselect All</a></div>';
}
//if checkSelectList was sent, get values from the selectLists() function in shared_lib.php
if($checkSelectList){
	//selectLists($selectName,$type,$liveVal="",$onChange="",$urlEncode=1,$style="",$class="",$selectShort=0);
	$listVals=selectLists("",$checkSelectList,"","retarray",0,"","",0);
	//now setup the select list
	foreach($listVals as $listKey => $listVal){
		if(strpos($listVal,'Select One')===false){
			if(strpos($listVal,'--')===0){
				$body.='<div class="bodySmallBold" style="padding:6px 2px 2px 2px;">'.$listVal.'</div>';
			}else{
				$body.='<div style="padding:2px 2px 2px 6px;"><input type="checkbox" name="'.$listKey.'" id="'.$listKey.'"'.(in_array($listKey,$assocGroup)?' checked':'').'>&nbsp;&nbsp;<label for="'.$listKey.'">'.$listVal.'</label></div>';
			}
		}
	}
}
//if we are dealing with a folder of files, create a list of all the available files
if($checkFolder){
	if($checkFolder=='root'){
		$fileFolder='/';
	}else{
		$fileFolder='/_uploads/'.$checkFolder.'/_source/';
	}
	$fullPath=$_SERVER['DOCUMENT_ROOT'].$fileFolder;
	//now make sure the requested folder path exists, and attemp to create it if it does not
	if(!is_dir($fullPath)){@mkdir($fullPath,accessData('uploadPerms'));}
	//create an array of all the files in this image folder - favoring PNGs over JPGs - ALSO remove any excluded filenames if requested
	#$dirFiles=fileArray($fullPath,"PNG,JPG",$args['exclude']);
	$dirFiles=fileArray($fullPath,"PNG,JPG",$exclude);
	//make sure the files in this directory appear in alphabetical order, regardless of caps, using the isort callback function found in the shared_lib
	//usort($dirFiles,'isort');
	natsort($dirFiles);
	//now setup the folder file select list
	foreach($dirFiles as $curFile){
		//if we find the file that is already attached to this record, make it selected - ALSO remove any excluded filenames if requested
		//NOTE, this if statement may be redundant, as this file gate should have been dealt with above
		//remove underscores and extension for display in the list
		#$showName=removeExt($curFile,1,0);
		$body.='<div style="padding:6px 4px 6px 6px;"><table border="0" cellpadding="0" cellspacing="0"><tr>';
		//if an image was called for, place it here - DONT resize, just squish thumb size to fit 
		if($dispImg){
			$body.='<td width="'.$maxW.'" align="center" valign="middle" style="padding-right:12px;">
			<a href="'.imageOutput(array('src'=>$fileFolder.$curFile,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">';
			$showImg=imageOutput(array('src'=>$fileFolder.$curFile,'output'=>'thumbImg','natDispSize'=>1,'style'=>'width:100%;height:auto;'/*'dispW'=>$maxW,'dispH'=>$maxH*/));
			$body.=str_replace('alt=""','alt="" align="middle"',$showImg);
			$body.='</a></td>';
		}
		$body.='<td style="padding-right:10px;" valign="middle"><input type="checkbox" style="margin:0;" name="'.$fileFolder.$curFile.'" id="'.$fileFolder.$curFile.'"';
		if(in_array($fileFolder.$curFile,$assocGroup)){$body.=' checked';}
		$body.=' /></td><td align="left" valign="middle" class="bodySmallPlain"><label for="'.$fileFolder.$curFile.'" style="display:block;">'.$curFile.'</label>';
		$body.='</td></tr></table></div>';
	}
}
//if we are dealing with another database table, create a list of al the possible categories and records within those categories, from the products database
if($checkTable){
	if($groupCol){
      $condQ="SELECT DISTINCT `".$groupCol."` FROM `".$checkTable."` ".
      ($condCol||$condString?"WHERE ".($condString?convertFromHTML($condString):'').($condCol?($condString?" AND ":"")."`".$condCol."`".($condLike?($condNot?' NOT':'')." LIKE '%":"='").($condVal?$condVal:1).($condLike?"%'":"'"):''):'').
      " ORDER BY `".$groupCol."` ASC"; 
		@$result=processDB('query',$condQ);
		#@$result=processDB('query',"SELECT DISTINCT `".$groupCol."` FROM `".$checkTable."` ".($condCol?"WHERE `".$condCol."`".
		#($condLike?($condNot?' NOT':'')." LIKE '%":"='").($condVal?$condVal:1).($condLike?"%'":"'"):($condString?"WHERE ".$condString:''))." ORDER BY `".$groupCol."` ASC");
	}else{
		@$result=processDB('query',"SELECT * FROM `".$checkTable."` LIMIT 1");
	}
	while(@$row=processDB('assoc',$result)){
		//if the title for the group col comes from another table, figure that here - NOTE that if these are sent, we ASSUME the groupCol value is a row ID value in the group table
		if($groupCol){
			if(@$groupColTable && $groupColName){
            $condQ="SELECT `".$groupColName."`".($gColNote?",`".$gColNote."`":"")." FROM `".$groupColTable."` WHERE `id`='".$row[$groupCol]."' ".
				($condCol||$condString?"AND ".($condString?convertFromHTML($condString):'').($condCol?($condString?" AND ":"")."`".$condCol."`".($condLike?($condNot?' NOT':'')." LIKE '%":"='").($condVal?$condVal:1).($condLike?"%'":"'"):''):'').
            " LIMIT 1";
				$gcRes=processDB('query',$condQ);
				#$gcRes=processDB('query',"SELECT `".$groupColName."`".($gColNote?",`".$gColNote."`":"")." FROM `".$groupColTable."` WHERE `id`='".$row[$groupCol]."' ".
				#($condCol?"AND `".$condCol."`".($condLike?($condNot?' NOT':'')." LIKE '%":"='").($condVal?$condVal:1).($condLike?"%'":"'"):($condString?"AND ".$condString:''))." LIMIT 1");
				$gcRow=processDB('assoc',$gcRes);
				$gcTitle=$gcRow[$groupColName].($gColNote&&$gcRow[$gColNote]?" (".$gcRow[$gColNote].")":"");
			}else{
				$gcTitle=$row[$groupCol];
			}
			if($groupCol && $gcTitle){$body.='<div class="bodySmallBold" style="padding:6px 2px 2px 2px;">-- '.$gcTitle.' --</div>';}
		}
		//if we are using groupCol, but the current groupCol is not available (no gcTitle) dont continue
		if(($groupCol && $gcTitle) || !$groupCol){
			//setup base querystring
			$queryString="`".$itemCol."`";
			//if not explicitly told to skip the id column, include that next
			if(!$skipID && $itemCol!='id'){$queryString.=",`id`";}
			//add any prependCols and appendCols to the querystring
			if($prependCols){foreach($prependCols as $curCol){$queryString.=",`".$curCol."`";}}
			if($prependDispCols){foreach($prependDispCols as $curCol){$queryString.=",`".$curCol."`";}}
			if($appendCols){foreach($appendCols as $curCol){$queryString.=",`".$curCol."`";}}
			if($appendDispCols){foreach($appendDispCols as $curCol){$queryString.=",`".$curCol."`";}}
			//also fetch the display column and/or image info from this table if requested
			if($dispCol){$queryString.=",`".$dispCol."`";}
			if($dispImg){$queryString.=",`".$dispImg."`";}
			if($reverse && $assocCol){$queryString.=",`".$assocCol."`";}
			if($groupCol){
				$condQ="SELECT DISTINCT ".$queryString." FROM `".$checkTable."` WHERE `".$groupCol."`='".$row[$groupCol]."' ".
            ($condCol||$condString?"AND ".($condString?convertFromHTML($condString):'').($condCol?($condString?" AND ":"")."`".$condCol."`".($condLike?($condNot?' NOT':'')." LIKE '%":"='").($condVal?$condVal:1).($condLike?"%'":"'"):''):'').
            " ORDER BY `".$itemCol."` ASC";
				$result=processDB('query',$condQ);
            #@$result2=processDB('query',"SELECT DISTINCT ".$queryString." FROM `".$checkTable."` WHERE `".$groupCol."`='".$row[$groupCol]."' ".($condCol?"AND `".$condCol."`".($condLike?($condNot?' NOT':'')." LIKE '%":"='").
				#($condVal?$condVal:1).($condLike?"%'":"'"):($condString?"AND ".$condString:''))." ORDER BY `".$itemCol."` ASC");
			}else{
				//if the distinctItems argument was sent, only select distinct items
				$selDist="";if($distinctItems){$selDist="DISTINCT ";}
				if($indentCol){$queryString.=",`".$indentCol."`";}
				//again, if no groupCol was sent, then simply grab all of the itemCol records - if orderBy was sent, use that for ordering
				$condQ="SELECT ".$selDist.$queryString." FROM `".$checkTable."` ".
            ($condCol||$condString?"WHERE ".($condString?convertFromHTML($condString):'').($condCol?($condString?" AND ":"")."`".$condCol."`".($condLike?($condNot?' NOT':'')." LIKE '%":"='").($condVal?$condVal:1).($condLike?"%'":"'"):''):'').
				" ORDER BY ".($orderBy && $orderDir?"`".$orderBy."`".($orderBy=='dispOrder'?'+0':'')." ".$orderDir:"`".$itemCol."` ASC"); #error_log($condQ);
				#$condQ="SELECT ".$selDist.$queryString." FROM `".$checkTable."` ".($condCol?"WHERE `".$condCol."`".($condLike?($condNot?' NOT':'')." LIKE '%":"='").($condVal?$condVal:1).($condLike?"%'":"'"):($condString?"WHERE ".convertFromHTML($condString):'')).
				#" ORDER BY ".($orderBy && $orderDir?"`".$orderBy."`".($orderBy=='dispOrder'?'+0':'')." ".$orderDir:"`".$itemCol."` ASC");
				$result2=processDB('query',$condQ);
			}
			while(@$row2=processDB('assoc',$result2)){
				//$checkAssoc=array_intersect($assocGroup,array($row["category"]."|".$row2["name"]));
				//if myCol=recordAccess, then we are setting up restricted user record access, so we track table name and row ID here
				if($myCol=='recordAccess'){
					$itemValue=$checkTable.'|'.$row2['id'];
				}else{
					//setup the base itemValue with the group and item info
					$itemValue=($skipGrpVal?"":$row[$groupCol].'|').$row2[$itemCol];
					//if any prepend or append cols were requested, add them to the itemValue string here
					#if($prependCols){foreach($prependCols as $curCol){$itemValue=$row2[$curCol].'|'.$itemValue;}}
					if($prependCols){for($i=count($prependCols)-1;$i>=0;$i--){$itemValue=$row2[$prependCols[$i]].'|'.$itemValue;}}
					#if($appendCols){foreach($appendCols as $curCol){$itemValue.='|'.$row2[$curCol];}}
					if($appendCols){for($i=count($appendCols)-1;$i>=0;$i--){$itemValue.='|'.$row2[$prependCols[$i]];}}
				}
				//begin the list entry html
				$listEntry='<div style="padding:6px 4px 6px 6px;"><table border="0" cellpadding="0" cellspacing="0"><tr>';
				//if an image was called for, place it here - DONT resize, just squish thumb size to fit
				if($dispImg){
					$listEntry.='<td width="'.$maxW.'" align="center" valign="middle" style="padding-right:12px;">
               <a href="'.imageOutput(array('src'=>$row2[$dispImg],'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">';
               $showImg=imageOutput(array('src'=>$row2[$dispImg],'output'=>'thumbImg','natDispSize'=>1,'style'=>'width:100%;height:auto;'/*'dispW'=>$maxW,'dispH'=>$maxH*/));
					$listEntry.=str_replace('alt=""','alt="" align="middle"',$showImg);
					$listEntry.='</a></td>';
				}
				$listEntry.='<td style="padding-right:10px;" valign="middle"><input type="checkbox" style="margin:0;" name="'.$itemValue.'" id="'.$itemValue.'"';
				if(!$reverse){
					if(in_array($itemValue,$assocGroup)){$listEntry.=' checked';}
				}else{
					//if the reverse variable was sent, then we want to check the assocCol column in the checkTable to see if the current table record's group and item cols appear 
					$assocGroup=explode("~",$row2[$assocCol]);
					//now, if the current product appears in the assocCol, mark as checked - NOTE that if $myAssocOnly was sent, then we are only showing items associated already, so no check marks
					if(!$myAssocOnly && in_array($myAssoc,$assocGroup)){$listEntry.=' checked';}
					//do check the box if the current item is found in the current rows assoc column
					if($myAssocOnly && in_array($itemValue,$myGroup)){$listEntry.=' checked';}
				}
				$listEntry.=' /></td><td align="left" valign="middle" class="bodySmallPlain"><label for="'.$itemValue.'" style="display:block;">';
				//lastly, if dispCol was sent, then use the data in that column for the user to see, while actually tracking relationships via the itemCol data
				$itemTitle="";
				if($prependDispCols){foreach($prependDispCols as $prependDispCol){if($row2[$prependDispCol]){$itemTitle.=($itemTitle?', ':'').$row2[$prependDispCol];}}}
				if($dispCol && $hideItem){
					$itemTitle.=($itemTitle?"&nbsp;&nbsp;":"").(!$indentCol?'':($row2[$indentCol]?'&#x203a;&nbsp;':'<span style="font-weight:bold;">')).($dispColStrRm?str_replace($dispColStrRm,'',$row2[$dispCol]):$row2[$dispCol]).(!$indentCol?'':(!$row2[$indentCol]?'</span>':''));
				}elseif($dispCol && !$hideItem){
					$itemTitle.=($itemTitle?"&nbsp;&nbsp;":"").($row2[$indentCol]?'&#x203a;&nbsp;':'').$row2[$itemCol]." - ".($dispColStrRm?str_replace($dispColStrRm,'',$row2[$dispCol]):$row2[$dispCol]);
				}else{
					$itemTitle.=($itemTitle?"&nbsp;&nbsp;":"").($row2[$indentCol]?'&#x203a;&nbsp;':'').$row2[$itemCol];
				}
				if($appendDispCols){foreach($appendDispCols as $appendDispCol){if($row2[$appendDispCol]){$itemTitle.=($itemTitle?', ':'').$row2[$appendDispCol];}}}
				$listEntry.=$itemTitle.'</label>';
            $listEntry.='</td></tr></table></div>';
				//if myAssocOnly was sent, only display results that include the myAssoc string
				if(!$myAssocOnly || (in_array($myAssoc,$assocGroup))){$body.=$listEntry;}
			}
		}
			
	}
}
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
<title>Group List</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<script language="JavaScript" type="text/javascript">
function toggleSelectAll(dir){
	items=document.getElementsByTagName('input');
	for(i=0;i<items.length;i++){
		switch(dir){
			case 'all':
				items[i].checked=1;
			break;
			case 'none':
				items[i].checked=0;
			break;
		}
	}
}
</script>
</head>
<body bgcolor="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
<table id="bodyTable" border="0" cellpadding="0" cellspacing="0" style="margin:2px 0px 10px 0px;">
	<tr><td class="bodySmallPlain" style="color:rgb(70,70,70);padding-left:5px;">
	<?php print $body; ?>
  </td></tr>
  </table>
</body>
</html>