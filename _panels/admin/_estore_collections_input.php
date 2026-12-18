<?php ## COMBINE WITH _page_links_input.php SCRIPT ##
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//route, newRow, rID, rCt, rLn, rRecID
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}

//setup variables for use below
$useItemNums=accessData('estoreSetup','itemNums');
$srcTbl=$_SESSION['sitePanels'][$_SESSION['curPanel']]['gallerySrcTbl']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['gallerySrcTbl']:'_estore_items';
$srcCol=$_SESSION['sitePanels'][$_SESSION['curPanel']]['gallerySrcCol']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['gallerySrcCol']:'galleryData';
$dstCol=$collectColumn?$collectColumn:($_SESSION['sitePanels'][$_SESSION['curPanel']]['galleryDstCol']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['galleryDstCol']:'galleryData');
$myScriptNm='_estore_collections_input.php';//set variable to hold name of current script for use below

if($prodCkVal){#error_log('here');
	$retHTML="";
	@$cFilters=$_SESSION[$_SESSION['curPanel'].'_collectionFilters']; //user filters for this control panel if available
	$pRes=processDB('query',"SELECT id,title,itemNum FROM `".$srcTbl."` WHERE ".($useItemNums?"`itemNum` LIKE '%".escapeString($prodCkVal)."%' OR ":"")."`title` LIKE '%".escapeString($prodCkVal)."%'".($cFilters?' AND ('.$cFilters.')':''));
	while($pRow=processDB('assoc',$pRes)){
		$retHTML.='<li style="list-style-type:none;margin-bottom:6px;"><a href="javascript:void(0);" onclick="colItemAdd('.$pRow['id'].')" style="font-weight:normal;"><strong>Add &#x203a; </strong>'.($useItemNums&&$pRow['itemNum']?$pRow['itemNum']." : ":"").$pRow['title'].'</a></li>';
	}
	if($retHTML){$retHTML='<ul style="padding:0px;">'.$retHTML.'</ul>';}
	else{$retHTML='nomatch';}
	print $retHTML;
	exit;
}

//get the item row info for the current store item
if($rRecID){
	$rRes=processDB('query',"SELECT `itemNum`,`title`,`".$srcCol."` FROM `".$srcTbl."` WHERE `id`='".$rRecID."' LIMIT 1");
	$rRow=processDB('rowCt',$rRes)>0?processDB('assoc',$rRes):array('id'=>$rRecID,'title'=>'<span style="font-style:italic;color:#990000;">* item no-longer available *</span>'); //if item has been deleted, create an empty array with alert text
}

//process according to route
switch($route){
	case 'panel': //used for control panel display
		if(!$GLOBALS['allStoreItems']){ #error_log('setup all items!');
			$GLOBALS['allStoreItems']=array();
			$siRes=processDB('query',"SELECT `id`,`title` FROM `_estore_items`"); # WHERE `itemType`='stream' AND `memAcctReq`='0'
			while($siRow=processDB('assoc',$siRes)){$GLOBALS['allStoreItems']['_'.$siRow['id']]=$siRow['title'];}
		}
		$tbStoreHTML=""; $tbStoreItems=$row[$dstCol]?unserialize($row[$dstCol],['allowed_classes'=>false]):array(); 
		foreach($tbStoreItems as $tbStoreItem){
			if($GLOBALS['allStoreItems']['_'.$tbStoreItem['recID']]){
				$tbStoreHTML.='<li style="padding:3px;"><a class="bodySmallHot" style="text-decoration:none;font-weight:normal;" href="javascript:void(0);" onclick="'.
				prepActionLink($tbStoreItem['recID'],'media|'.$tbStoreItem['recID'].'|_estore_items',"hrefWin").'">'.$GLOBALS['allStoreItems']['_'.$tbStoreItem['recID']].'</a></li>';
			}
		}
		#return $tbStoreHTML;
		$returnData.=cellDisplay(array('data'=>$tbStoreHTML,'showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));
	break;
	case 'process':
		//process related page data
		$GLOBALS['db__'.$dstCol]=array();
		$GLOBALS['type__'.$dstCol]="TEXT";
		//cycle through all variables looking for form input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,'gal_rID_')===0){
				//get the ID value for this group
				$rID=strip_tags($curContent);
				$oID=strip_tags($GLOBALS['gal_order_'.$rID]);
				//now capture all inputs related to this ID: rID_, order_, recID_
				$GLOBALS['db__'.$dstCol][$oID.'_']=array(
					'rID'=>$rID,
					'order'=>checkSlashes($GLOBALS['gal_order_'.$rID],0,0,0,0,1,1),
					'recID'=>checkSlashes($GLOBALS['gal_recID_'.$rID],0,0,0,0,1,1)
				);
			}
		}
		//finally, sort and serialize the eventVideos for database insertion
		ksort($GLOBALS['db__'.$dstCol],SORT_NUMERIC);
		$GLOBALS['db__'.$dstCol]=serialize($GLOBALS['db__'.$dstCol]);
	break;
	case 'setup': 
		$gtWidth=$useItemNums==1?560:520; ob_start();
		?>
     	<!--begin image inputs-->
        <?php if(!$collectSkipDiv){ ?><tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$collectSkipDiv){ ?>border-top:1px solid rgb(150,150,150);<?php } if($collectTableStyle){print $collectTableStyle;} ?>"><?php print $collectTitle?$collectTitle:'COLLECTION ITEMS'; ?></td></tr>
       	<tr>
        <td colspan="2" class="bodyPlain divTableAjaxBkgd" align="center">
        	<div id="inputsDispDiv" style="position:relative;width:<?php print $gtWidth; ?>px;"><!--this div needed for positioning upload buttons-->
                <table border="0" cellpadding="0" cellspacing="0" id="galTable" class="formTable" style="background:#fff;width:<?php print $gtWidth; ?>px;">
                    <tr class="bodyBold tableHeaderAjax">
                    <td align="center" style="width:20px;">Rmv</td>
                    <!--<td align="center" style="width:20px;">Edit</td>-->
                    <td align="center" style="width:20px;">Order</td>
                    <?php if($useItemNums){ ?>
                    <td align="center" style="width:40px;">Item #</td>
                    <?php } ?>
                    <td align="left" style="width:280px;">Item Title</td>
                    <td align="center" style="width:160px;">Image</td>
                    </tr>
                    <!--form input lines will be added here-->
                    <?php
                    if($recordID && @$row[$dstCol] && $row[$dstCol]!='a:0:{}'){
                        $gallery=unserialize($row[$dstCol],['allowed_classes'=>false]);
                        $rCt=count($gallery);
                        $newRow=1;
                        $route='display';
                        foreach($gallery as $item){
                            $rID=$item['rID'];
                            $rLn=$item['order'];
                            $rRecID=$item['recID'];
                            include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$myScriptNm);
                        }
                    }
                    ?>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:<?php print $gtWidth; ?>px;">
                    <tr>
                    <td align="center"><div style="padding:5px 10px;">
                    	<select id="eStoreItemIDs" name="eStoreItemIDs" style="width:280px;"><option value="">-- Select Item To Add --</option><?php
							@$pRes=processDB('query',"SELECT `id`,`itemNum`,`title` FROM `".$srcTbl."`".($collectFilters?" WHERE ".$collectFilters:'')." ORDER BY `title` ASC");
							while(@$pRow=processDB('assoc',$pRes)){
								print '<option value="'.$pRow['id'].'">'.($useItemNums&&$pRow['itemNum']?$pRow['itemNum']." : ":"").$pRow['title'].'</option>';
							}
							$_SESSION[$curPanel.'_collectionFilters']=$collectFilters?$collectFilters:''; //save any collection filters for use in search processing above
							?>
                        </select>&nbsp;&nbsp;
                        <a href="javascript:void(0);" onclick="galAddLine(1,'estoreItem');" class="cssBtn"><img id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" />&nbsp;Add&nbsp;Item</a>
                    </div>
                    <div style="padding:10px 10px 5px 10px;margin-top:5px;border-top:1px solid #ccc;">
                        <span style="font-weight:bold;">Search:</span> &nbsp;<input type="text" style="width:210px;background:#fcfcfc;" class="borderAll borderRoundSM" id="prodSearchVal"  name="prodSearchVal" value="" />&nbsp;&nbsp;
                        <a class="cssBtn" href="javascript:void(0);" onclick="colItemSearch();">Go &#x203a;</a> &nbsp; <a class="cssBtn" href="javascript:void(0);" onclick="colSearchReset();">Reset</a>
                     	<div id="colItemSearchRes" style="display:none;text-align:left;background:#fff;padding:10px;margin-top:10px;-moz-border-radius:3px; -webkit-border-radius:3px; border-radius:3px;border:1px solid #ddd;margin-bottom:5px;"><!--ajax--></div>
                    </div>
                    </td>
                    </tr>
                </table>
            </div>
            <script type="text/javascript" src="/_js/galleryBuilder.js"></script>
            <script type="text/javascript">
				//setup array of input elements for this gallery
				galCkInputs=[['rRecID','recID']];
				galCkImages=[];
				galSetupScript="<?php print $myScriptNm; ?>";
            </script>
            <script type="text/javascript">
				function colItemSearch(){
					$("#colItemSearchRes").html('');
					if($("#prodSearchVal").val()==''){alert("Please enter some search criteria");return;}
					$.get("/_panels/admin/"+galSetupScript,{prodCkVal:$("#prodSearchVal").val()},function(prodSearchHTML){
						if(!prodSearchHTML || prodSearchHTML=='nomatch'){
							alert('Sorry, no matching records were found.');
						}else if(prodSearchHTML.indexOf('Error:')!==-1){
							alert(prodSearchHTML);
						}else{
						 	$("#colItemSearchRes").css({display:'block'}).html(prodSearchHTML);
						}
					});
				}
				function colSearchReset(){
					$("#colItemSearchRes").css({display:'none'}).html('');
					$("#prodSearchVal").val('');
				}
				function colItemAdd(sItmID){
					$("#eStoreItemIDs").val(sItmID);
					galAddLine(1,'estoreItem');
				}
				//stop return key from submitting the form
				/*$(document).ready(function() {
				  $(window).keydown(function(event){
					if(event.keyCode == 13) {
					  event.preventDefault();
					  return false;
					}
				  });
				});*/
				$("#prodSearchVal").focus(function() {
				  $(window).keydown(function(event){
					if(event.keyCode == 13) {
					  event.preventDefault();
					  return false;
					}
				  });
				});
				$("#prodSearchVal").keyup(function(event){
					var keycode=(event.keyCode?event.keyCode:event.which);
					if(keycode=='13'){ //event.stopPropagation();
						colItemSearch(); //alert('You pressed return'); 
					}
				});
			</script>
        </td>
        </tr>
        <tr><td colspan="2" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
        <!--end image inputs-->
        <?php $gSetupHTML=ob_get_clean(); print $gSetupHTML;
	break;
	case 'display':
		if(@$newRow){print '<tr>';} ?>
        <td align="center">
            <input type="hidden" name="gal_recIDCk_<?php print $rRecID; ?>" id="gal_recIDCk_<?php print $rRecID; ?>" value="<?php print $rRecID ?>" /><!--this input only for tracking whether or not this record ID has been added-->
            <input type="hidden" name="gal_recID_<?php print $rID; ?>" id="gal_recID_<?php print $rID; ?>" value="<?php print $rRecID ?>" />
            <input type="hidden" class="rowID" name="gal_rID_<?php print $rID; ?>" id="gal_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="gal_oldOrder_<?php print $rID; ?>" id="gal_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />
            <img onmouseover="opener.imageSwap('enter','galRemove_<?php print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','galRemove_<?php print $rID; ?>','popWin')" class="pointer" 
            name='galRemove_<?php print $rID; ?>' id='galRemove_<?php print $rID; ?>' src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="galRemoveLine('<?php print $rID; ?>');" />
        </td>
        <!--<td align="center">
            <img onmouseover="opener.imageSwap('enter','galEdit_<?php #print $rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','galEdit_<?php #print $rID; ?>','popWin')" class="pointer" 
            name='galEdit_<?php #print $rID; ?>' id='galEdit_<?php #print $rID; ?>' src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="galEditLine('<?php #print $rID; ?>',1,0);" />
        </td>-->
        <td align="center">
            <select class="orderSelect" name="gal_order_<?php print $rID; ?>" id="gal_order_<?php print $rID; ?>" onchange="galChangeOrder('<?php print $rID; ?>');">
                <?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
        </td>
        <?php if($useItemNums){ ?>
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rRow['itemNum']; ?></td>
        <?php } ?>
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php print $rRow['title']; ?></td>
        <td align="center">
        	<?php if($rRow[$srcCol]){ //in the source, the gallery is only for image display
				$gallery=unserialize($rRow[$srcCol],['allowed_classes'=>false]);
				foreach($gallery as $item){if(@$item['image']){$firstImg=$item['image'];break;}}
				print $firstImg?'<a href="'.imageOutput(array('src'=>$firstImg,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$firstImg,'output'=>'thumbImg')).'</a>':'--';
			}
			?>
        </td>
    	<?php if(@$newRow){print '</tr>';}
	break;
	/*case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
            <input type="hidden" name="gal_recID_<?php print $rID; ?>" id="gal_recID_<?php print $rID; ?>" value="<?php print $rRecID ?>" />
			<input type="hidden" class="rowID" name="gal_rID_<?php print $rID; ?>" id="gal_rID_<?php print $rID; ?>" value="<?php print $rID; ?>" />
            <input type="hidden" class="rowID" name="gal_oldOrder_<?php print $rID; ?>" id="gal_oldOrder_<?php print $rID; ?>" value="<?php print $rSp; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="galSaveEditLine('<?php print $rID; ?>',1,0);"><img 
			id='galSave_<?php print $rID; ?>' name='galSave_<?php print $rID; ?>' src="/_images/shared/icon_checkGreen.gif" border="0" alt="" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<?php #if(!@$newRow){ ?>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="galCancelEditLine('<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id='galCancel_<?php print $rID; ?>' name='galCancel_<?php print $rID; ?>' src="/_images/shared/icon_closeThin.gif" border="0" alt="" />&nbsp;Cancel</a></div>
			<?php #} ?>
		</td>
        <td align="center" valign="top">
			<div class="fbTitles">Order:</div>
			<select class="orderSelect" name="gal_order_<?php print $rID; ?>" id="gal_order_<?php print $rID; ?>" onchange="galChangeOrder('<?php print $rID; ?>');"><!--<option value="join">join</option>-->
				<?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
        <?php if($useItemNums){ ?>
		<td align="left" valign="top">
			<div class="fbTitles">Item #:</div>
			<select name="gal_itemNum_<?php print $rID; ?>" id="gal_itemNum_<?php print $rID; ?>" style="width:96%;"><?php  ?></select>
		</td>
        <?php } ?>
		<td align="left" valign="top">
			<div class="fbTitles">Item Title:</div>
			<select name="gal_title_<?php print $rID; ?>" id="gal_title_<?php print $rID; ?>" style="width:96%;"><?php  ?></select>
		</td>
        <td align="center" valign="top">
			<div class="fbTitles">Image:</div>
        	<div id="imageUploadDiv_<?php print $rID; ?>" style="position:relative;">
				<?php print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg')).'</a>'; ?>
            </div>
        </td>
        <?php if(@$newRow){print '</tr>';}
	break;*/
}

















?>