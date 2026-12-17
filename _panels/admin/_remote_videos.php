<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

if($_GET['v']){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	if($_GET['rid']){
		if(!$rID=intval($_GET['rid'])){die('error');}
		$row=processDB('queryAssoc',"SELECT * FROM `remote_videos` WHERE `id`='".$rID."' LIMIT 1");
		if($_GET['dir']=='2'){ //10-27-21 - create direct authenticated link to the AWS resource - NOT a redirected link
			$ttl=$row['title']." UNRESTRICTED link - no expiration";
			$src=str_replace('.mp4','-direct.mp4',$row['url']); 
		}elseif($_GET['dir']=='1'){ //10-27-21 - create direct authenticated link to the AWS resource - NOT a redirected link
			$mins=60*24*7; //link good for 1 week
			$ttl=$row['title']." DIRECT link - expires ".date("n/j/y",time()+$mins);
			$src=processS3FileAction('retURL',$row['url'],array('mins'=>$mins)); 
		}else{
			$dlDays=$_SESSION['masterPrefs']['downloadAccessDays']?$_SESSION['masterPrefs']['downloadAccessDays']:30;
			$expDate=strtotime(date("n/j/y",time()))+86399+($dlDays*86400); //set expiration date to end of day on date of purchase plus however many access days
			$ttl=$row['title']." link - expires ".date("n/j/y",$expDate);
			$src=siteHostURL().'/vdl/?v='.createID(4).'&'.str_replace('=','',urlencode(base64_encode(createID(6).'|'.$rID.'|'.$expDate.'|'.createIncID('',8,1,0))));
		}
		print $ttl.'||'.$src; 
	}else{
		$qstr=explode('&',urldecode($_SERVER['QUERY_STRING']),2); //urldecode decodes %## strings and + to space
		$qstr=base64_decode($qstr[1]);
		if(!$qstr){die('Sorry, the video link appears to be broken.');}
		$qstr=explode('|',$qstr);
		if(count($qstr)!=4){die('Sorry, the requested video could not be found.');}
		if(!intval($qstr[1]) || intval($qstr[2])<999999999 || intval($qstr[2])>9999999999){die('Sorry, the requested video ID could not be found.');}
		//check timeout
		if(intval($qstr[2])<time()){die('Sorry, your access to this video has expired.');}
		//create link and open video file
		$row=processDB('queryAssoc',"SELECT * FROM `remote_videos` WHERE `id`='".intval($qstr[1])."' LIMIT 1");
		$src=processS3FileAction('retURL',$row['url']);
		header("Location: ".$src);
	}
	exit;
}

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

$showDate=$_SESSION['sitePanels'][$curPanel]['date']||$_SESSION['sitePanels'][$curPanel]['showDate']?1:0;

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $customProcess, $showImage, $showTitle, $showDescription, $showDate; //standard globals
	switch($getData){
	
	case 'input':
		ob_start(); 

		#print dbOrderAndCatsSetup(array('height'=>$_SESSION['sitePanels'][$curPanel]['multicatSelectHeight']));
		
		#if($showDate){print dbDatePickerSetup(array('title'=>($altDateTitle?$altDateTitle:'Date'),'note'=>'','DBcol'=>'date','validate'=>0,'hideReset'=>0,'showDef'=>0));}
		print dbFieldSetup(array('title'=>'Title','note'=>'','width'=>350,'DBcol'=>'title','validate'=>1));
		#if($showDescription){print dbTextAreaSetup(array('title'=>'Description','DBcol'=>'description','width'=>350,'rows'=>4));}
		print dbFieldSetup(array('title'=>'URL','DBcol'=>'url','width'=>350,'validate'=>1));
		#print dbSelectSetup(array('title'=>'Link Target','DBcol'=>'target','selectList'=>array("_self"=>"Same Window","_blank"=>"New Window")));
		#print dbFieldSetup(array('title'=>'Description','DBcol'=>'description','size'=>50,'validate'=>0));
		#if($showImage){print dbFileSetup(array('title'=>'Weblink Image','DBcol'=>'myimg_1','allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'hideFiles'=>1,'fileType'=>'Image','caption'=>'Alt Tag'));}
		
		//include any custom processing if requested
		#if(@$customProcess){print customRecordEdit($getData);}
		
		#if($_SESSION['sitePanels'][$curPanel]['separateThumb']==1){
		#print dbFieldSetup(array('title'=>'Copy Pos H','note'=>'(horiz offset)','DBcol'=>'copyH','size'=>10,'validate'=>1,'isInt'=>1,'defText'=>'665'));
		#print dbActionSelectSetup(array('title'=>'Link','DBcol'=>'action','noHTML'=>1,/*'defAction'=>'page',*/'showLinkRef'=>1,'hideTemplates'=>1));
		#print dbFieldSetup(array('title'=>'Copy Pos V','note'=>'(vert offset)','DBcol'=>'copyV','size'=>10,'validate'=>1,'isInt'=>1,'defText'=>'30'));
		#print dbSelectSetup(array('title'=>'Category','DBcol'=>'category','selectList'=>'DBcol','sort'=>1,'allowNew'=>1,'selectOneDef'=>1,'firstOption'=>'[Direct Access Only]'));
		#print dbTextAreaSetup(array('title'=>'Subtitle:','DBcol'=>'subtitle','cols'=>50,'rows'=>5));
		#print dbCheckBoxSetup(array('title'=>'Show in Library','DBcol'=>'libShow','checked'=>1));
		#print dbCheckBoxSetup(array('title'=>'<strong>Publish</strong>','DBcol'=>'approved','checked'=>1));
		?>
		
		<!--END CUSTOM CONTENT-->
		<?php $returnData.= ob_get_clean();ob_start(); ?>
		</table>
		<?php ob_end_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//add any extra validations here for custom input above (for input not run through the standard functions, or requiring extra validations)
		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/
		
		//process checkboxes
		#dbCheckboxProcess(array('approved'/*,'libShow'*/));
		 
		//process category if applicable
		#if(@$categorized){dbCategoryProcess($categorized);}
		
		//process action select
		#dbActionSelectProcess(array('DBcol'=>'action'));

		$GLOBALS['db__url']=trim($GLOBALS['db__url']);

		
		//process select setups that have an alternate field entry
		#dbSelectProcess(array('DBcol'=>'page'));
		#dbSelectProcess(array('DBcol'=>'category'));
		
		//process the date variables
		#dbDateProcess(array('DBcol'=>'eventDate'));;			
		#if($showDate){dbDatePickerProcess(array('DBcol'=>'date'));}
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		#$uploadList=array();
		#$uploadList[]=array('DBcol'=>'libimg_thumb','createImages'=>'thumb,screen','allowedExt'=>array('PNG','JPG'),'overwriteOK'=>1,'uploadFolder'=>'file_thumbs');
		#$uploadList[]=array('DBcol'=>'libfile_1','allowedExt'=>array('PDF','DOC','RTF','TXT','PUB'),'overwriteOK'=>1);
		#if($showImage){$uploadList[]=array('DBcol'=>'myimg_1','allowedExt'=>array('JPG','JPEG','PNG','GIF'),'overwriteOK'=>0);}
		#$uploadList[]=array('DBcol'=>'myimg_thumb','allowedExt'=>array('JPG','JPEG','PNG'),'overwriteOK'=>0);
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		#$processOK=dbFileProcessSetup($uploadList);

		//include any custom processing if requested
		#if(@$customProcess){customRecordEdit($getData);}	
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	
	case "postProcess":
		//update record display ordering
		#if($showDispOrder){dispOrderProcess(array('multiLevel'=>@$categorized?1:0));}
		//include any custom processing if requested
		#if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
		#if($multiCats){$returnData.=assocProcess(array('category'));} //process multiple category relationships if needed
		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	/*//HTML editor options
	case 'HTMLeditorW': return @$customProcess&&customRecordEdit($getData)?customRecordEdit($getData):$editorWidth; break;
	case 'HTMLeditorH': return @$customProcess&&customRecordEdit($getData)?customRecordEdit($getData):$editorHeight; break;
	case 'HTMLeditorCSS': return "/_css/input.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,|,link,unlink"; break;
	case 'HTMLeditorBtns2':return "cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,code"; break;
	case 'HTMLeditorBtns3':return ""; break;
	case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions"; break;
	*/
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $customProcess, $showImage, $showTitle, $showDescription, $showDate; //standard globals
	switch($getData){
	
	case 'title':
		//show applicable panel title controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
		#ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
		ob_start(); ?>
		<script>
			function generateLink(rID,dir){
				$.get("/_panels/admin/_remote_videos.php?v=1&rid="+rID+"&dir="+dir,{},
					function(data){
						if(!data||data=='error'){
							alert('Sorry, there was an error generating the download link.  Please try again.');
						}else{
							data=data.split('||');
							prompt(data[0],data[1]);//"Hold Conditioning link - expires 10/19/21", "https://dogbonehunter.com/?234mfk234mkef345"
						}
					}
				);
			}
		</script>
		<?php $returnData.=ob_get_clean();
	break;
	
	
	case 'delete':
		//reorder records if needed
		#if($showDispOrder){removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));}
		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		$returnData[]=array('title'=>'URL','type'=>'dbField','column'=>'url');
		#if(@$categorized||$multiCats){
		#	$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title',
		#	'assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'');
		#}
		#$returnData[]=array('title'=>'Subtitle','type'=>'dbField','column'=>'subtitle');
		#$returnData[]=array('title'=>'Page','type'=>'dbSelect','column'=>'page');
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#if($showDate){$returnData[]=array('title'=>'Date','type'=>'dbDateSpan','column'=>'date','isInt'=>1);}

		//include any custom processing if requested
		#if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}

		#$returnData[]=array('title'=>'Show in Library','type'=>'dbSelect','column'=>'libShow','boolean'=>1);
		#$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		#$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Publish Date','type'=>'dbDateSpan','column'=>'pubDate');
		#$returnData[]=array('title'=>'Archive Date','type'=>'dbDateSpan','column'=>'archiveDate');
		#$returnData[]=array('title'=>'Author','type'=>'dbSelect','column'=>'author');
		#$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','column'=>'assocProds','checkTable'=>'products');
		//$returnData[]=array('title'=>'Category','type'=>'dbSelect','column'=>'category');
		#$returnData[]=array('title'=>'Display Order','type'=>'dbSelect','column'=>'dispOrder');
		#$returnData[]=array('title'=>'Image Filename','type'=>'dbField','column'=>'libimg_1');
		#$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelect','column'=>'passwords','csv'=>1);
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
	break;
	
	
	case 'defSortBy':
		#$returnData=$showDispOrder?"dispOrder":($showTitle?"title":"id");
		$returnData='id';#($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder?"dispOrder":($showDate?"date":($showTitle?"title":"id"));
	break;
	
	
	case 'defSortDir':
		#$returnData=$showDispOrder||$showTitle?"ASC":"DESC";
		$returnData='DESC';#($categorized&&!$_SESSION['sitePanels'][$curPanel]['noCatThread'])||$showDispOrder||$showDate||$showTitle?"ASC":"DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		#if($showDispOrder){$headerList['Display<br />Order']='dispOrder';}
		#if(@$categorized||$multiCats){$headerList[$multiCats?'Categories':'Category']=0;}
		#if($showDate){$headerList['Date']='date';}
		$headerList['Title']='title';
		#if($showDescription){$headerList['Description']=0;}

		//include any custom processing if requested
		#if(@$customProcess){$headerList=array_merge($headerList,customRecordsDisplay($getData));}

		#if($showImage){$headerList['Image']=0;}
		$headerList=array_merge($headerList,array('URL'=>0,'Generate Link'=>0/*,'Published'=>'approved'*/));
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		#if($showDispOrder){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		#if(@$categorized){$returnData.=categoryDisplay(array('data'=>$row["category"]));}
		#if($showDate){$returnData.=cellDisplay(array('data'=>$row["date"]?date("n/j/y",$row["date"]):'','nobr'=>1,'showNone'=>1,'useGray'=>1));}
		$returnData.=cellDisplay(array('data'=>$row["title"],'showNone'=>1,'useGray'=>1/*,'style'=>'max-width:200px;'*/));
		#$returnData.=filePreviewDisplay($row["myimg_thumb"],1);
		#$returnData.=hasContentDisplay($row["description"]);
		#if($showDescription){$returnData.=cellDisplay(array('data'=>$row["description"],'showNone'=>1,'useGray'=>1,'style'=>'max-width:200px;'));}

		//include any custom processing if requested
		#if(@$customProcess){$returnData.=customRecordsDisplay($getData);}

		#if($showImage){$returnData.=filePreviewDisplay($row["myimg_1"],1);}
		$returnData.=cellDisplay(array('data'=>$row["url"],'class'=>'bodySmallHot','isLink'=>1,'showNone'=>1,'useGray'=>1,'collapsableMenu'=>1));

		$lnk='<a href="javascript:void(0);" onclick="generateLink('.$row['id'].');" class="cssBtn">Standard</a> &nbsp;&nbsp; <a href="javascript:void(0);" onclick="generateLink('.$row['id'].',1);" class="cssBtn">Direct</a>
		&nbsp;&nbsp; <a href="javascript:void(0);" onclick="generateLink('.$row['id'].',2);" class="cssBtn">Unrestricted</a>';
		$returnData.=cellDisplay(array('data'=>$lnk,'showNone'=>1,'useGray'=>1/*,'style'=>'max-width:200px;'*/));

		#$returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup(1,1,1);
	}
}


?>