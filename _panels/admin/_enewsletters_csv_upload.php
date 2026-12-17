<?php
//grab php includes
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//reset shared variables
$alert=""; $fPath=$_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/"; $fProcess=strip_tags($_REQUEST['fProcess']); $fProcess=$fProcess?$fProcess:'setup';

//error_log('fProcess='.$fProcess);

switch($fProcess){
	case "upload": //upload the selected csv file 
		#extract($_FILES);
		$ext=strtolower(removeExt($_FILES['fUpload']['name'],0,1));
		if($ext!='csv'){
			$alert="Error: not a .csv file";
		}else{
			$fName='csv_'.rand(1000000,99999999).'.csv';
			if(!move_uploaded_file($_FILES['fUpload']['tmp_name'],$fPath.$fName)){
				$alert="Unable to upload file";
			}
		}
		//return either the error or fpath to the parent script
		print '<!DOCTYPE HTML><html><head>
		<script type="text/javascript">window.onload=function(){window.parent.fUploadComplete('.($alert?'0':'1').',"'.($alert?$alert:$fName).'");}</script>
		</head><body><p>file loaded</p></body></html>'; exit;
	break;
	case "read": //this step takes place in an ajax call - print out the resulting HTML or !ERROR:<error message>
		$fName=strip_tags($_REQUEST['fName']); 
		if(!$fName||strpos($fName,'.csv')===false){$alert="No filename provided";}
		else{ //error_log('got a filename');
			$fPath.=$fName; $csvColTitles=array(); $fHTML=""; //reset content variables
			ini_set('auto_detect_line_endings',TRUE); //needed to read csv files output from the mac version of xcel
			if((@$handle=fopen($fPath,"r"))!==false){ //error_log('getting into the file');
				$totalRowCt=0; $rowCt=0; $rowCkCt=0; $maxCells=0; $titleRow=1; $copyRowPrev=0; $csvData=array(); //reset table variables
				while(($r=fgetcsv($handle,0,","))!==false){ //get row data - KEEP empty rows
					$cellCt=0; $cData=""; $rData=array(); $rowCkCt++; //reset row variables
					foreach($r as $c){$rData[]=$c;if($c!=""||$rowCkCt==1){$cData=$c;$cellCt++;}} //check each cell for content - save current cell data in cData : record all cells in rData array : increment cellCt only if data is found
					if($maxCells<$cellCt){$maxCells=$cellCt;} //if the current row has the most cells found so far, increment the maxCells count to match
					//place any found data in the csvData array - first item is current cellCt, if only one cell of content was found, the second entry will be that content, 3rd entry is rData
					$csvData[]=array('cellCt'=>$cellCt,'cData'=>$cellCt==1?$cData:'','rData'=>$rData); 
				}
				fclose($handle); //close the csv link
				if(count($csvData)>0){ //if any data was captured, begin table setup here
					foreach($csvData as $rData){ //now parse through the rows
						if($rData['cellCt']<=1){$titleRow=1;$rowCt=0;} //reset the title row and row count variables for any rows that have 1 or 0 cells of content
						if($rData['cellCt']==1){ //populate a copy row
							$fHTML.='<tr class="enews-data-table-copy"><td class="enews-data-table-copy-td'.($copyRowPrev?'-2':'').'" colspan="'.$maxCells.'"><p class="enews-data-table-copy-p">'.convertToHTML(trim($rData['cData'])).'</p></td></tr>'; 
							$copyRowPrev=1;
						}elseif($rData['cellCt']>1){ //populate a full row of cells
							if($titleRow&&$totalRowCt>0){$fHTML.='<tr class="enews-data-table-spacer"><td class="enews-data-table-spacer-td'.($copyRowPrev?'-2':'').'" colspan="'.$maxCells.'"><p class="enews-data-table-nopad-p">&nbsp;</p></td></tr>';}
							$fHTML.='<tr class="enews-data-table-'.($titleRow?'head':($rowCt%2==0?'even':'odd')).'">';
							for($i=0;$i<$maxCells;$i++){
								$cellData=convertToHTML(trim($rData['rData'][$i]));
								$fHTML.='<td class="enews-data-table-'.($titleRow?'head':($rowCt%2==0?'even':'odd')).'-td'.($i==0?'-first-child':($i==($maxCells-1)?'-last-child':'')).'"><p class="enews-data-table'.($titleRow?'-head':'').'-nopad-p">'.($cellData?$cellData:'&nbsp;').'</p></td>';
							}
							$fHTML.='</tr>';
							$titleRow=0; $copyRowPrev=0; $rowCt++; $totalRowCt++; //reset the title row and increment the row count
						}
					}
					if($fHTML){$fHTML='<table class="enews-data-table'.($copyRowPrev?'-2':'').'" cellspacing="0" cellpadding="0" border="0" width="100%">'.$fHTML.'</table>';}
				}
			}
			@unlink($fPath); //delete the csv file
		}	
		//print out the resulting HTML or !ERROR:<error message>
		#print '!ERROR:Test error message'; exit;
		//error_log($alert||!$fHTML?'!ERROR:'.($alert?$alert:'No HTML generated'):$fHTML);
		print $alert||!$fHTML?'!ERROR:'.($alert?$alert:'No HTML generated'):$fHTML; exit;
	break;	
	case 'setup': ?>
		<script language="JavaScript" type="text/javascript">
			
			var alertTimeout=0;
		
			//function to process file upload
			function fUploadStart(){//alert('fUploadStart');
				fUploadName=$("#iframeUploadFile").contents().find("#fUpload").val();//alert(fUploadName);
				if(fUploadName==""){alert("Please select a .csv file to upload");return;}
				if(fUploadName.substring(fUploadName.length-3)!='csv'){alert("You must upload a .csv file");return;}
				//this step covers a safari issue with hanging onto server connections, and not allowing a form to be submitted
				$.ajax({async:false, url:"/_libs/close_connection.php", success:function(){/*alert('connection reset complete');*/}, error: function(){/*alert('Sorry, unable to process selection');*/}});
				fUploadStatus('progress','Uploading File ...',1);
				$("#iframeUploadFile").contents().find("#fProcess").val('upload');
				$("#iframeUploadFile").contents().find("#uploadFileForm").trigger("submit");
			}
			
			//function to process the uploaded file
			function fUploadComplete(statusOK,data){//alert('fUploadComplete');
				//update the alert status
				fUploadStatus((statusOK==1?'progress':'alert'),(statusOK==1?"Reading File ...":data),(statusOK==1?1:0));
				//if status is OK, read the content of the uploaded file via ajax call
				if(statusOK==1){ 
					$.get("/_panels/admin/_enewsletters_csv_upload.php?fProcess=read&fName="+data,{},function(html){//alert('returned: '+html);
						if(html.indexOf('!ERROR:')!=-1){ //if error, display the alert
							msg=html.split('!ERROR:')[1]; fUploadStatus('alert',msg);
						}else{ //if all is well, insert the returned HTML into the editor
							//tinyMCE.get('action_html').focus();
							if(typeof(mcePosBookmark)!='undefined' && mcePosBookmark!=0){tinyMCE.get("action_html").selection.moveToBookmark(mcePosBookmark);}
							//tinyMCE.execInstanceCommand("action_html","mceInsertContent", false, html);
							tinyMCE.get("action_html").selection.setContent(html);
							fUploadStatus('success','File Insert Complete');
						}
					});
				}
			}
			
			//function to update the alert overlay
			function fUploadStatus(status,msg,noFade){
				//no matter what has happened above, set the alert content and fadeout timeout
				clearTimeout(alertTimeout);
				if(status=="clear"||msg==""){$("#uploadAlert").fadeOut(600);}
				else{ //otherwise update the status message and reset display timer
					$("#uploadAlertImg").attr('src','/_images/shared/'+(status=='progress'?'_loading/circle-arrows.gif':'icon_'+status+'.png'));
					$("#uploadAlertMsg").css('color',(status=='progress'?'#6a5000':(status=='success'?'#005b02':'#ff0000'))).html(msg);
					$("#uploadAlert").css('display','block');
					if(noFade!=1){alertTimeout=setTimeout(function(){$("#uploadAlert").fadeOut(600);},2500);}
				}
				if(status!='progress'){ //reset the file upload value if not currently in progress
					$("#iframeUploadFile").attr("src","/_panels/admin/_enewsletters_csv_upload.php?fProcess=iframe");
					//$("#uploadFileForm")[0].reset();
				} 
			}
			
		</script>
			
		<div style="position:relative;height:25px;margin:0px;padding:7px;">
        	<div style="position:relative;width:270px;">
			
                <!--upload alert div-->
                <div name="uploadAlert" id="uploadAlert" 
                style="background-color:#fff;display:none;position:absolute;left:0px;right:0px;z-index:4;padding-top:3px;padding-left:2px;height:21px;width:268px;-moz-border-radius:2px;-webkit-border-radius:2px;border-radius:2px;cursor:pointer;" 
                onclick="$('#uploadAlert').css('display','none');">
                    <img id="uploadAlertImg" src="/_images/shared/spacer.gif" style="float:left;margin-left:5px;" align="middle"><div id="uploadAlertMsg"
                    style="float:left;white-space:nowrap;margin-left:28px;height:14px;overflow:hidden;position:relative;top:2px;font-size:11px;font-family:Verdana, Arial, Helvetica, sans-serif;font-weight:bold;"><!--alert message--></div>
                </div>
                <!--content div-->
                <div name="contentDiv" id="contentDiv" style="position:absolute;width:250px;height:23px;">
                    <iframe id="iframeUploadFile" name="iframeUploadFile" width="250" height="23" allowtransparency="1" scrolling="no" frameborder="0" src="/_panels/admin/_enewsletters_csv_upload.php?fProcess=iframe"></iframe>
                </div>
                
            </div>
		</div><?php
	break;
	case 'iframe': ?>
    	<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
        <html xmlns="http://www.w3.org/1999/xhtml">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
            <title>File Upload</title>
            <link href="/_css/shared.css" rel="stylesheet" type="text/css" />
            <style type="text/css">
				form,input,select{margin:0px;}
			</style>
		</head>
		<body style="margin:0px;">
            <form action="/_panels/admin/_enewsletters_csv_upload.php" method="post" enctype="multipart/form-data" name="uploadFileForm" id="uploadFileForm" style="margin-top:1px;">
                <input type="hidden" name="MAX_FILE_SIZE" value="<?php print intval(ini_get('upload_max_filesize'))*1024*1024; ?>" />
                <input type="hidden" name="fProcess" id="fProcess" value="" />
                <span class="bodySmallBold" style="color:#fff;">CSV Upload:</span> <input type="file" name="fUpload" id="fUpload" onChange="window.parent.fUploadStart();" style="width:165px;" />
            </form>
		</body></html><?php
	break;
}


?>








