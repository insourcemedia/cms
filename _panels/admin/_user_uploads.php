<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

/*
CREATE TABLE IF NOT EXISTS `_user_uploads` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `date` int(11) unsigned zerofill NOT NULL,
  `category` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `eAdd` varchar(255) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `notes` text NOT NULL,
  `uploads` text NOT NULL,
  `userIP` varchar(30) NOT NULL,
  `tStamp` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 ;

*/

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $result, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess; //standard globals
	global $showThumbnails, $showDescription, $showInThread; //panel globals
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted
		@processDB('seek',$result,0);
		while(@$row=processDB('assoc',$result)){
			$delFiles=explode('|',$row['uploads']);
			foreach($delFiles as $delFile){//error_log('delFile='.$delFile);
				//delete the associated images, even though they are libimg files, UNLESS it is used by another record
				//@$resultCK=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `".$delCol."`='".$row[$delCol]."'");
				//if(!@processDB('rowCt',$resultCK) || @processDB('rowCt',$resultCK)<=1){removeFiles('fileSearch',$row[$delCol],$imgFolder,1);}
				removeFiles('fileSearch',$delFile,dirname($delFile),1);
			}
		}
		
		#removeReorderProcess($delCols,1,array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id');
		$returnData[]=array('title'=>'Name','type'=>'dbField','column'=>'name');
		$returnData[]=array('title'=>'Email','type'=>'dbField','column'=>'eAdd','encryptKey'=>accessData('encstr'));
		if(@$categorized||$multiCats){$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>$multiCats?1:0);}
		$returnData[]=array('title'=>'User IP','type'=>'dbField','column'=>'userIP');
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>1,'emailOnlyOpt'=>0);
		
		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		$returnData="id";
	break;
	
	
	case 'defSortDir':
		$returnData="DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array('ID'=>'id','Date'=>'date','User'=>0);
		if($categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
		$headerList=array_merge($headerList,array(/*User'=>0,*/'Notes'=>0,'Uploads'=>0,'User IP'=>0));
		//include any custom processing if requested
		if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		$returnData.=cellDisplay(array('data'=>$row["id"]));
		$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y\\<\\b\\r \\>g:ia",$row['date']):'','class'=>'bodySmallBlue'));
		
		$eAdd=$row["eAdd"]?decryptData(accessData('encstr'),$row['eAdd']):'';
		$returnData.=cellDisplay(array('data'=>'<div class="bodySmallBold">'.$row["name"].'</div>'.
		($eAdd?'<div style="margin-top:2px;"><a href="mailto:'.$eAdd.'" class="bodySmallHot2">'.$eAdd.'</a></div>':'').
		($row['phone']?'<div style="margin-top:2px;">'.$row['phone'].'</div>':'')/*,'class'=>'bodySmallBold'*/,'align'=>'left'));
		
		if($categorized||$multiCats){$returnData.=categoryDisplay(array('data'=>$row["category"],'showNone'=>1,'useGray'=>1,'style'=>'max-width:150px;'/*,'align'=>'left'*/,'collapsableMenu'=>0,'class'=>'bodySmallDarkOrange'));}
		
		#$returnData.=cellDisplay(array('data'=>$row["eAdd"],'decrypt'=>1,'isEmail'=>1,'showNone'=>1,'class'=>'bodySmallHot'));
		#$returnData.=cellDisplay(array('data'=>$row["phone"]));
		$returnData.=cellDisplay(array('data'=>nl2br($row["notes"]),'showNone'=>1,'useGray'=>1,'style'=>'max-width:200px;','align'=>'left','collapsableMenu'=>0));
		
		#$returnData.=assocListDisplay($row["uploads"],1,array('collapsableMenu'=>1,'checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title'/*,'checkDB'=>'hfahealth_cms_db'*/));
		$fileData="";
		if($row['uploads']){
			$files=explode('|',$row['uploads']); $fInc=0; $srcList=""; $srcPrefix="";
			foreach($files as $file){ $fInc++; 
				if(is_file($_SERVER['DOCUMENT_ROOT'].$file)){
					if(!$srcPrefix){$srcPrefix=dirname($file).'/';}
					$srcList.=($srcList?'|':'').basename($file);
					$fSize=number_format(((filesize($_SERVER['DOCUMENT_ROOT'].$file)/1024)/1024),2,'.',''); 
					if($fSize>=1){$fSize.="MB";}else{$fSize=round(filesize($_SERVER['DOCUMENT_ROOT'].$file)/1024)."KB";}
					$fileData.='<div style="display:block;margin:4px 0px 5px 0px;white-space:nowrap;"><a class="bodySmallHot2"
					href="/_libs/file_download.php?fcdwn=1&src='.$file.'"><img id="imgDwn_'.$row['id'].'_'.$fInc.'" src="/_images/shared/icon_arrowDownSM.png" border="0" alt="download" 
					style="position:relative;top:1px;margin-right:4px;" />'.basename($file).'</a><span class="bodySmallLiteGray"> - '.$fSize.'</span></div>';
				}
			}
         $fileData.='<div style="margin-top:4px;"><a class="cssBtn" href="/_libs/file_download.php?fcdwn=1'.(count($files)>1?'&altName=user_uploads_ID_'.$row['id'].'&dir=user_uploads_ID_'.$row['id']:'').'&prefix='.$srcPrefix.'&srcList='.$srcList.'" 
         style="display:block;text-align:center;padding-right:14px;"><img id="imgDwn_'.$row['id'].'_all" 
         src="/_images/shared/icon_arrowDownSM.png" border="0" alt="download" style="position:relative;top:1px;margin-right:4px;" />Download All</a></div>';
		}	
		$returnData.=cellDisplay(array('data'=>$fileData,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>0,'align'=>'left','style'=>'background:#eef8ed;'));
		
		$returnData.=cellDisplay(array('data'=>$row["userIP"],'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		#$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
	break;
	
	case 'noDelete':
		#return !@$row['userUploaded']&&(@$row['rmLocked']||@$_SESSION['userProfile']['noRemove']==1)?1:0;
	break;
	
	case 'noEdit':
		#return !@$row['userUploaded']&&(@$row['editLocked']||@$_SESSION['userProfile']['noEdit']==1)?1:0;
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup(1,0,1);
	}
}


?>