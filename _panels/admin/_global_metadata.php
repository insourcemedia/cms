<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_panels/scripts/_input_prep.php");
function displaySetup(){
	global $body, $panelData, $curPanel; 
	global $curPageUpdate, $curPageReset, $curPageID, $curPageTbl, $title, $description; #$runPageSearch, $pageSearchVal,
	
	//reset alert and row variables
	$alert=""; $row=""; $updateOK=0; $defAction=array();
	
	#if($runPageSearch){
	#	$curPageID=""; $curPageTbl="";
	/*}else*/
	if($curPageID && $curPageTbl){
		## UPDATE DATABASE ##
		if($curPageUpdate){
			//NOTE that we DO NOT strip_tags on include items
			$include_head_close=$curPageReset?"":checkSlashes($_REQUEST["include_head_close"],0,0,1,1,0,0);
			$include_body_open=$curPageReset?"":checkSlashes($_REQUEST["include_body_open"],0,0,1,1,0,0);
			$include_body_close=$curPageReset?"":checkSlashes($_REQUEST["include_body_close"],0,0,1,1,0,0);
			if($curPageReset){$title="";$description="";}
			//function checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
			//if this row does not yet exist, create it here
			$ckRes=processDB('query',"SELECT `id` FROM `_global_metadata` WHERE `table`='".$curPageTbl."' AND `table_id`='".$curPageID."' LIMIT 1");
			if(processDB('rowCt',$ckRes)==0){
				$addRes=processDB('query',"INSERT INTO `_global_metadata` (`id`,`table`,`table_id`,`tStamp`) VALUES('0','".$curPageTbl."','".$curPageID."','".time()."')");
				if(!$addRes){$alert="Unable to add the current page to the metadata table";}
			}
			//update the row content
			if(!$alert){
				$qStr="UPDATE `_global_metadata` SET `title`='".escapeString($title)."',`description`='".escapeString($description)."',`include_head_close`='".escapeString($include_head_close).
				"',`include_body_open`='".escapeString($include_body_open)."',`include_body_close`='".escapeString($include_body_close)."',`tStamp`='".time()."' WHERE `table`='".$curPageTbl."' AND `table_id`='".$curPageID."' LIMIT 1";
				$upRes=processDB('query',$qStr);
				if(!$upRes){$alert="Unable to update the current page data in the metadata table";}
				else{$updateOK=1;$alert="Page Metadata updated successfully";}
			}
		}
		## RETRIEVE RECORD ##
		if(!$alert||$updateOK==1){
			$res=processDB('query',"SELECT * FROM `_global_metadata` WHERE `table`='".$curPageTbl."' AND `table_id`='".$curPageID."' LIMIT 1");
			if(!$res){$alert="Unable to retrieve current page data from the metadata table";}
			else{
				$row=processDB('assoc',$res);
			}
		}
		//setup defAction values to make the option select lists appear with the current area and page selected
		$defAction=array($_SESSION['sitePanels'][$curPageTbl]['assetOps']['sgl'],$curPageID,$curPageTbl);
	}
	#if($runPageSearch && !$GLOBALS['curRecSelectTitle']){
	#	$alert="Unable to find a page match for &ldquo;".$pageSearchVal."&rdquo;.<br />Please try again.";	
	#}
	## SETUP CONTENT EDITOR ##
	ob_start(); ?>
	<td width="100%" align="center">
    
        <table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="0">
            <tr>
            <td align="center" valign="top">
            <table cellpadding="0" cellspacing="0"  align="center">
                <tr>
                    <td valign="top" align="center" style="padding-bottom:15px;">
                    <?php print dbActionSelectSetup(array('pagesOnly'=>1,'seoPages'=>1,'panelDisp'=>1,'inputName'=>'meta','defAction'=>$defAction)); ?>
                    <div style="padding-top:10px;">
                    <span style="font-weight:bold;color:#555;">Page Search:</span> &nbsp;<input type="text" style="width:216px;background:#fcfcfc;" class="borderAll borderRoundSM" id="pageSearchVal"  name="pageSearchVal" value="" /> 
                    <a class="cssBtn" href="javascript:void(0);" onclick="metaPageSearch();">Go &#x203a;</a>
                    </div>
                    <?php if($alert){print '<div class="panel'.($updateOK?'Success':'Fail').'Msg" style="margin:15px 0px 0px 0px;">'.$alert.'</div>';} ?>
                    </td>
                </tr><tr>
                    <td valign="top" align="center">
                    <?php if(!$curPageID){ ?>
                        <div class="borderAll borderRoundSM rowOdd emColor2" style="text-align:center;font-weight:bold;font-size:12px;margin:15px 0px 0px 0px;padding:10px;">Please select an area and page to edit</div>
                    <?php }else{?>
                        <div class="borderAll borderRoundSM rowOdd" style="background:#f2f6f8;text-align:center;margin:2px 0px 0px 0px;padding:0px;width:626px;">
                            <?php if($GLOBALS['curRecSelectTitle']){ ?><h4 class="tableHeader borderRoundTopSM" style="text-align:center;color:#535853;border-bottom:1px solid #ccc;margin:0px;padding:10px 10px 12px 10px;font-size:12px;">
                            <span id="curPageType"><?php print ucwords(str_replace('_',' ',$_SESSION['sitePanels'][$curPageTbl]['assetOps']['sgl'])); ?></span>:&nbsp;
                            <span id="curPageTitle" style="color:#1d431c;"><?php print $GLOBALS['curRecSelectTitle']; ?></span><br />
                            <span class="bodyBoldGreen" style="padding:12px 0px 0px 0px;font-weight:normal;">* Metatags entered here will replace existing/default metatags for this page *</span>
                            </h4>
                            <?php } ?>
                            <div style="padding:0px 0px 18px 0px;text-align:center;">
                                <h4 style="text-align:left;color:#023b50;padding:20px 15px 5px 15px;margin:0px;">&lt;Title&gt; Metatag</h4>
                                <input type="text" name="title" id="title" style="width:580px;display:block;margin:auto;border:1px solid #798c99;padding:5px;" value="<?php print str_replace('"','&quot;',$row['title']); ?>" />
                                <h4 style="text-align:left;color:#023b50;padding:20px 15px 5px 15px;margin:0px;">&lt;Description&gt; Metatag</h4>
                                <textarea name="description" id="description" style="width:580px;display:block;margin:auto;border:1px solid #798c99;padding:5px;" rows="5"><?php print $row['description']; ?></textarea>
                                <h4 style="text-align:left;color:#023b50;padding:20px 15px 5px 15px;margin:0px;">Code to Precede &lt;/head&gt; Tag</h4>
                                <textarea name="include_head_close" id="include_head_close" style="width:580px;margin:auto;display:block;border:1px solid #798c99;padding:5px;" rows="7"><?php 
                                #convert html entities for editing in the source code editor - for some reason it is rendering html entities, ie - &nbsp; turns into just a space if htmlentities() is not used
                                /*if($editorType=='source'){print htmlentities($row['include_head_close'],ENT_COMPAT,'UTF-8',true);}else{*/print $row['include_head_close'];#}
                                ?></textarea>
                                <h4 style="text-align:left;color:#023b50;padding:20px 15px 5px 15px;margin:0px;">Code to Follow &lt;body&gt; Tag</h4>
                                <textarea name="include_body_open" id="include_body_open" style="width:580px;margin:auto;display:block;border:1px solid #798c99;padding:5px;" rows="7"><?php 
                                #convert html entities for editing in the source code editor - for some reason it is rendering html entities, ie - &nbsp; turns into just a space if htmlentities() is not used
                                /*if($editorType=='source'){print htmlentities($row['include_body_open'],ENT_COMPAT,'UTF-8',true);}else{*/print $row['include_body_open'];#}
                                ?></textarea>
                                <h4 style="text-align:left;color:#023b50;padding:20px 15px 5px 15px;margin:0px;">Code to Precede &lt;/body&gt; Tag</h4>
                                <textarea name="include_body_close" id="include_body_close" style="width:580px;margin:auto;display:block;border:1px solid #798c99;padding:5px;" rows="7"><?php 
                                #convert html entities for editing in the source code editor - for some reason it is rendering html entities, ie - &nbsp; turns into just a space if htmlentities() is not used
                                /*if($editorType=='source'){print htmlentities($row['include_body_close'],ENT_COMPAT,'UTF-8',true);}else{*/print $row['include_body_close'];#}
                                ?></textarea>
                            </div>
                        </div>
                    <?php } ?>
                    <!--<input type="hidden" name="runPageSearch" id="runPageSearch" value="" />-->
                    <input type="hidden" name="curPageReset" id="curPageReset" value="" />
                    <input type="hidden" name="curPageUpdate" id="curPageUpdate" value="" />
                    <input type="hidden" name="curPageTbl" id="curPageTbl" value="<?php print $curPageTbl; ?>" />
                    <input type="hidden" name="curPageID" id="curPageID" value="<?php print $curPageID; ?>" />
                    </td>
                 </tr><tr>
                    <td valign="top" align="center" style="padding:20px 0px 30px 0px;">
                    <?php if($curPageID){ ?>
                        <div align="center" class="cssBtn" style="display:inline;width:100px;margin-right:10px;"><nobr><a 
                        href="javascript:void(0);" onclick="metaPageUpdate(1);" class="cssBtnHot" style="padding:5px 0px 5px 0px;"
                        ><img src="/_images/shared/icon_reset.gif" border="0" alt="" />&nbsp;Reset&nbsp;</a></nobr></div>
                        <div align="center" class="cssBtn" style="display:inline;width:100px;"><nobr><a 
                        href="javascript:void(0);" onclick="metaPageUpdate();" class="cssBtnHot" style="padding:5px 0px 5px 0px;"
                        ><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Save&nbsp;Changes&nbsp;</a></nobr></div>
                    <?php } ?>
                    </td>
                </tr>
            </table>
            </td></tr>
        </table>
        <script language="JavaScript" type="text/javascript">
            function metaPageEdit(actSelect){ //alert(actSelect);
                actSelect=actSelect.split('|');
                if(actSelect.length!=2){alert('Unable to access selected page. Please try again.');return;}
                $("#curPageID").val(actSelect[0]);
                $("#curPageTbl").val(actSelect[1]);
                $("#curPageUpdate").val("");
                document.tableForm.submit();
            }
            function metaPageUpdate(pgReset){
                if($("#curPageID").val()==""||$("#curPageTbl").val()==""){alert('Unable to update the selected page. Please try again.'); return;}
                if(pgReset==1){
                    if(!confirm("Please confirm you wish to reset all metadata values for the current "+$("#curPageType").html()+'.')){return;}
                    $("#curPageReset").val("1");
                }
                $("#curPageUpdate").val("1");
                document.tableForm.submit();
            }
            function metaPageSearch(){
                //reset variables - make search case insensitive
                matchFound=0; searchLists=new Array(); sVal=$("#pageSearchVal").val().toLowerCase();
                //if no search value, return immediately
                if(sVal==""){alert("Please enter some search text");$("#pageSearchVal").focus();return false;}
                //create a search tag list - if an area is already selected, make it the first to be searched
                if($("#meta_select").val()!=""){searchLists.push($("#meta_select").val());}
                $("#meta_select > option").each(function(){
                    if(this.value!="" && this.selected==false){searchLists.push(this.value);} //if($(this).is(':selected'))
                });
                //first check all lists for matches starting at the BEGINNING of the select option titles
                for(i in searchLists){ //alert("#meta_"+searchLists[i]);
                    if(matchFound==0){
                        $("#meta_"+searchLists[i]+" > option").each(function(){ //alert(this.text + ' ' + this.value);
                            if(this.text.toLowerCase().indexOf(sVal)==0){ //alert('text beginning match found');
                                matchFound=1; metaPageEdit(this.value); return false;
                            }
                        });
                    }
                }
                //next check all lists for matches ANYWHERE in the select option titles
                for(i in searchLists){ //alert("#meta_"+searchLists[i]);
                    if(matchFound==0){
                        $("#meta_"+searchLists[i]+" > option").each(function(){ //alert(this.text + ' ' + this.value);
                            if(this.text.toLowerCase().indexOf(sVal)!=-1){ //alert('text within match found');
                                matchFound=1; metaPageEdit(this.value); return false;
                            }
                        });
                    }
                }
                //if still here, no match was found
                if(matchFound==0){
                    alert("Unable to find a page match for \""+sVal+"\"\nPlease try again.");
                }
            }
            //capture return key press on keyword search
            $("#pageSearchVal").keydown(function(e){
                var key_code = e.keyCode || e.which;
                if(key_code == 13){e.preventDefault();metaPageSearch();return false;} 
            });
        </script>
    
	</td>
	<?php $body.=ob_get_contents();ob_end_clean(); 
}
?>