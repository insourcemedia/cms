<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

//unpack any provided request variables if this script is being called on its own
if(strpos($_SERVER['PHP_SELF'],'panel_process')!==false){
	foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key)){$$key=$GLOBALS[$key]=checkSlashes($val,0,0,1,1,1,0);}}
}

switch($route){

	case 'findReplace':
		//reset variables
		$colsUpdated=0;
		//DONT strip tags or alter any characters from the find and replace text, since that may change what is being sought to find and replace
		$findTxt=trim(str_replace("\n","\r\n",($findTxt?$findTxt:$_REQUEST['findTxt']))); $replaceTxt=trim(str_replace("\n","\r\n",($replaceTxt?$replaceTxt:$_REQUEST['replaceTxt'])));
		if($findTxt && $ckCol && table_exists($table)){
			$ckVal=escapeString($findTxt); $ckCols=array(); $subCatGroups=$_SESSION['sitePanels'][$table]['subCatGroups']?1:0;
			//if the request is a subcategory find and replace, and the current table has subCatGroups, then search each sub cat group column instead of the subcategory column
			if($ckCol=='subcategory' && $subCatGroups){
							  #error_log("SELECT * FROM `_categories` WHERE `group`='".$table."_subcat'");
				$subCatsRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$table."_subcat'");
				while($subCatsRow=processDB('assoc',$subCatsRes)){$ckCols[]='subcat_'.$subCatsRow['id'];}
			}else{
				$ckCols[]=$ckCol;
			}
			unset($ckCol);
			foreach($ckCols as $ckCol){
				if($csvCol){$qStr="(`".$ckCol."`='".$ckVal."' OR `".$ckCol."` LIKE '".$ckVal.$csvCol."%' OR `".$ckCol."` LIKE '%".$csvCol.$ckVal."' OR `".$ckCol."` LIKE '%".$csvCol.$ckVal.$csvCol."%')";}
				elseif($subCatGroups){$qStr="`".$ckCol."`='".$ckVal."'";}//only exact matches when replacing subCatGroup text, since we could accidentally alter text across multiple subcategories
				else{$qStr="`".$ckCol."` LIKE '%".$ckVal."%'";}
					   #error_log("SELECT `".$ckCol."`,`id` FROM `".$table."` WHERE ".$qStr);
				$res=processDB('query',"SELECT `".$ckCol."`,`id` FROM `".$table."` WHERE ".$qStr);
				while($row=processDB('assoc',$res)){
					//replace the found text in db matches
					if($csvCol){
						$colVals=explode($csvCol,$row[$ckCol]); $newTxt="";
						foreach($colVals as $val){
							if(trim($val)!=$findTxt){$newTxt.=($newTxt?$csvCol:"").trim($val);}
							elseif(trim($replaceTxt)!=""){$newTxt.=($newTxt?$csvCol:"").trim($replaceTxt);}
						}
					}else{
						$newTxt=str_replace($findTxt,$replaceTxt,$row[$ckCol]);
					}
							#error_log("UPDATE `".$table."` SET `".$ckCol."`='".escapeString($newTxt)."' WHERE `id`='".$row['id']."' LIMIT 1");
					$res2=processDB('query',"UPDATE `".$table."` SET `".$ckCol."`='".escapeString($newTxt)."' WHERE `id`='".$row['id']."' LIMIT 1");
					if($res2){$colsUpdated++;}
				}
			}
		}
		if(!@$noprint){print $colsUpdated;}
	break;
	
	case 'updateMediaThumb':
		#error_log($rID.', '.$fSec);
		require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_display_prep.php");
		$myimg_src="";
		if($rID){
			$tbl=$tbl?$tbl:'_media_uploads';
			$mCol=$mCol?$mCol:'libfile_1';
			$fCol=$fCol?$fCol:'myimg_src';
			$pCol=$pCol?$pCol:'myimg_play';
			$mRes=processDB('query',"SELECT `".$mCol."` FROM `".$tbl."` WHERE `id`='".$rID."' LIMIT 1");
			if(processDB('rowCt',$mRes)>0){
				$mRow=processDB('assoc',$mRes);
				$myimg_src=($fSec=="" || $fSec=="none")?"":"/_uploads/_media_images/_source/".removeExt(basename($mRow[$mCol]),1,0)."-".$fSec.".jpg";
				if(!file_exists($_SERVER['DOCUMENT_ROOT'].$myimg_src)){$myimg_src="";$myimg_play="";}else{$myimg_play=generateAssetImg($myimg_src);}
				#$myimg_play=generateAssetImg($myimg_src);
				$mRes2=processDB('query',"UPDATE `".$tbl."` SET `mediaThumbSelect`='".$fSec."',`".$fCol."`='".$myimg_src."',`".$pCol."`='".$myimg_play."' WHERE `id`='".$rID."' LIMIT 1");
			}
		}
		print filePreviewDisplay($myimg_src,1,array('noTD'=>1));
	break;
	
	## addFileRecords - this script is brought in as an include to the file_upload_multi.php script, and ALSO called directly by the directory scan script ##
	case 'addFileRecords':
		$dbRecordsAdded=0;
		//create an array of input columns to check - if a specific column was provided, put that column at the front of the list
		$insertCols=array('libfile_1','libimg_1','myfile_1','myimg_1');
		if($fileCol){array_unshift($insertCols,$fileCol);$insertCols=array_unique($insertCols);}
		//get a list of all field names in this table
		$tableCols=array(); $tableColsCk=processDB('query',"SELECT * FROM `".$table."` LIMIT 1");
		while($curColObj=processDB('field',$tableColsCk)){array_push($tableCols,$curColObj->name);}
		//determine the file column to update
		foreach($insertCols as $curCol){if(in_array($curCol,$tableCols)){$insertCol=$curCol;break;}}
		//if no insert colunm was found, return a warning and remove all the uploaded files
		if(!$insertCol){
			$mfuMsg="Error: Database could not be updated.\n";
		}else{
			//determine whether or not the current table has a dispOrder column, and set the starting dispOrder value if needed - ONLY used in non-categorized dispOrder situations
			$addDispOrder=$curDispOrder=0; 
			if(in_array('dispOrder',$tableCols) && !@$_SESSION['sitePanels'][$table]['categorized'] && !@$_SESSION['sitePanels'][$table]['noDispOrder']){
				$addDispOrder=1; $curDispOrder=processDB('queryRowCt',("SELECT `id` FROM `".$table."` WHERE `dispOrder`!='' AND `dispOrder`!='0'"));
			}
			//create a list of all files already found in the database table
			$res=processDB('query',"SELECT DISTINCT `".$insertCol."` FROM `".$table."`"); $tableFiles=array();
			while($row=processDB('assoc',$res)){if(@$row[$insertCol]){$tableFiles[]=$row[$insertCol];}}
			//if a $ckFiles array is available, use it, otherwise use the files in the specified directory
			if(!$ckFiles){$ckFiles=getDirectoryTree($_SERVER['DOCUMENT_ROOT'].'/_uploads/'.$folder.'/_source',1,1,$_SERVER['DOCUMENT_ROOT']);}
			//now remove any filepaths currently in the database from the files found array
			$filesToAdd=array_diff($ckFiles,$tableFiles);
			//add any remaining files
			foreach($filesToAdd as $addFile){ #error_log('add file: '.$addFile);
				$isMedia=strpos($_SESSION['mediaDef']['mediaFormats'],removeExt(basename($addFile),0,1))!==false?1:0;
				$qString="INSERT INTO `".$table."` (`id`,".(in_array('isMedia',$tableCols)?"`isMedia`,":"").(in_array('sourceType',$tableCols)?"`sourceType`,":"").
				(in_array('action',$tableCols)?"`action`,":"").(in_array('title',$tableCols)?"`title`,":"")."`".$insertCol."`,".
				($addDispOrder?"`dispOrder`,":"").(in_array('approved',$tableCols)?"`approved`,":"")."`tStamp`)";
				$qString.=" VALUES('0','".(in_array('isMedia',$tableCols)?$isMedia."','":"").(in_array('sourceType',$tableCols)?"upload','":"").
				(in_array('action',$tableCols)?($isMedia?'media':'file')."|".$table."','":"").(in_array('title',$tableCols)?escapeString(prepFileTitle($addFile))."','":"").escapeString($addFile)."','".
				($addDispOrder?($appendOrder?$curDispOrder+=1:0)."','":"").(in_array('approved',$tableCols)?"1','":"").time()."')";
				#error_log($qString);
				$res=processDB('query',$qString);
				//if the DB insertion was successful, increment the filesAdded counter, otherwise flag an error and exit the foreach loop
				if($res){$dbRecordsAdded++;
					//if adding a display order, and not explicitly asked to append the item to the end of the dispOrder, then we prepended the dispORder, and now must increment all records
					if($addDispOrder && !$appendOrder){processDB('query',"UPDATE `".$table."` SET `dispOrder`=`dispOrder`+1");}
				}else{$mfuMsg="Error: Database update failed.\n";break;}
			}
		}
		if(!$mfuMsg){$mfuMsg=($dbRecordsAdded==0?'No':$dbRecordsAdded).' file'.($dbRecordsAdded!=1?'s':'').' added'.($dbRecordsAdded>0?' successfully':'').'.';}
		if(strpos($_SERVER['PHP_SELF'],'panel_process')!==false){print $mfuMsg; exit;} //print resulting message if this script was called directly (for folder scan ajax call, not multi-upload)
	break;
}
?>