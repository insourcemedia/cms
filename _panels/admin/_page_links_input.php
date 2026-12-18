<?php ## COMBINE WITH _estore_collections_input.php SCRIPT ## - for example usage see _page_setup_custom.php in mlservices.com site
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//route, newRow, rID, rCt, rLn, rRecID
	foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}

//setup variables for use below
$srcTbl='_page_setup';
$dstCol=$pgLinksColumn?$pgLinksColumn:'galleryData';
$ttlCol=$pgLinksTitleCol?$pgLinksTitleCol:''; //could be 'navTitle' if that should be used
$pgLinksTitle=$pgLinksTitle?$pgLinksTitle:'WEBSITE PAGE LINKS';
$myScriptNm='_page_links_input.php'; //set variable to hold name of current script for use below
$pgLinksDivWidth=500; 
$pgLinksSkipDiv=$pgLinksSkipDiv?1:0;

//run search if requested
if($prodCkVal){//error_log('search');
	$retHTML="";
	$ttlCol=$_SESSION[$_SESSION['curPanel'].'_ttlCol'];
	$pgLinksFilters=$_SESSION[$_SESSION['curPanel'].'_pgLinksFilters']; //user filters for this control panel if available
	$pQry="SELECT `id`,`title`".($ttlCol?',`'.$ttlCol.'`':'')." FROM `".$srcTbl."` WHERE `action`!='' AND (`title` LIKE '%".escapeString($prodCkVal)."%'".($ttlCol?" OR `".$ttlCol."` LIKE '%".escapeString($prodCkVal)."%'":'').")".($pgLinksFilters?' AND ('.$pgLinksFilters.')':'');
	$pRes=processDB('query',$pQry);
	while($pRow=processDB('assoc',$pRes)){
		$retHTML.='<li style="list-style-type:none;margin-bottom:6px;"><a href="javascript:void(0);" onclick="colItemAdd('.$pRow['id'].')" style="font-weight:normal;"><strong>Add &#x203a; </strong>'.($ttlCol&&$pRow[$ttlCol]?$pRow[$ttlCol]:$pRow['title']).'</a></li>';
	}
	if($retHTML){$retHTML='<ul style="padding:0px;">'.$retHTML.'</ul>';}
	else{$retHTML='nomatch';}
	print $retHTML;
	exit;
}

//retrieve row data for the current row ID
if($rRecID){#error_log("SELECT `title` FROM `".$srcTbl."` WHERE `id`='".$rRecID."' LIMIT 1");
	$ttlCol=$_SESSION[$_SESSION['curPanel'].'_ttlCol'];
	$rRes=processDB('query',"SELECT `title`".($ttlCol?',`'.$ttlCol.'`':'')." FROM `".$srcTbl."` WHERE `id`='".$rRecID."' LIMIT 1");
	$rRow=processDB('rowCt',$rRes)>0?processDB('assoc',$rRes):array('id'=>$rRecID,'title'=>'<span style="font-style:italic;color:#990000;">* page no-longer available *</span>'); //if item has been deleted, create an empty array with alert text
}

//process according to route
switch($route){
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
		ob_start(); ?>
     	<!--begin image inputs-->
        <?php if(!$pgLinksSkipDiv){ ?><tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$pgLinksSkipDiv){ ?>border-top:1px solid rgb(150,150,150);<?php } ?>"><?php print $pgLinksTitle; ?></td></tr>
       	<tr>
        <td colspan="2" class="bodyPlain divTableAjaxBkgd" align="center">
        	<div id="inputsDispDiv" style="position:relative;width:<?php print $pgLinksDivWidth; ?>px;"><!--this div needed for positioning upload buttons-->
                <table border="0" cellpadding="0" cellspacing="0" id="galTable" class="formTable" style="background:#fff;width:<?php print $pgLinksDivWidth; ?>px;">
                    <tr class="bodyBold tableHeaderAjax">
                        <td align="center" width="15%">Remove</td>
                        <td align="center" width="15%">Order</td>
                        <td align="left" width="70%" style="white-space:nowrap;">Page Link</td>
                        <!--<td align="left" width="20%" style="white-space:nowrap;">Alternate Title</td>
                        <td align="left" width="5%" style="white-space:nowrap;">Mobile Show</td>-->
                    </tr>
                    <!--form input lines will be added here-->
                    <?php
					$_SESSION[$curPanel.'_pgLinksFilters']=$pgLinksFilters; //save any collection filters for use in search processing above
					$_SESSION[$curPanel.'_ttlCol']=$ttlCol; //save any alternate title column for processing above
                    //read in any current records
					if($recordID && @$row[$dstCol] && $row[$dstCol]!='a:0:{}'){
                        $gallery=unserialize($row[$dstCol],['allowed_classes'=>false]);
                        $rCt=count($gallery);
                        $newRow=1;
                        $route='display';
                        foreach($gallery as $item){
                            $rID=$item['rID'];
                            $rLn=$item['order'];
                            $rRecID=$item['recID'];
                            $rTl=$item['altTitle'];
                            $rMb=$item['mobileShow'];
                            include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$myScriptNm);
                        }
                    }
                    ?>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:<?php print $pgLinksDivWidth; ?>px;">
                    <tr>
                    <td align="center">
                        <div style="padding:5px 10px;">
                            <select id="eStoreItemIDs" name="eStoreItemIDs" style="width:280px;"><option value="">-- Select Page To Add --</option><?php
								//setup possible special page ordering if working with _page_setup records
								$pDispOrder=$srcTbl=='_page_setup'&&$_SESSION['sitePanels']['_page_setup']['assetOps']['listByDispOrder']?1:0;
								$pRes=processDB('query',"SELECT `id`,`title`".($ttlCol?',`'.$ttlCol.'`':'').($pDispOrder?',`pageOrder`,`homePg`':'').
								" FROM `".$srcTbl."` WHERE `action`!=''".($pgLinksFilters?" AND ".$pgLinksFilters:'')." ORDER BY ".($pDispOrder?"`pageOrder`='STAND ALONE', `pageOrder`+0 ASC, `title`":"`title`")." ASC"); #`dispOrder`+0 ASC ");
                                while($pRow=processDB('assoc',$pRes)){
                                    print '<option value="'.$pRow['id'].'"'.($rRecID && $pRow['id']==$rRecID?' selected':'').'>'.
									($pDispOrder&&!$pRow['homePg']&&$pRow['pageOrder']!='STAND ALONE'?processOrderPos($pRow['pageOrder'],'decode').'. &#x203a; ':'').($ttlCol&&$pRow[$ttlCol]?$pRow[$ttlCol]:$pRow['title']).'</option>';
                                }
                                ?>
                            </select>&nbsp;&nbsp;
                            <a href="javascript:void(0);" onclick="galAddLine(1,'estoreItem');" class="cssBtn"><img id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" />&nbsp;Add&nbsp;Page</a>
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
				galCkInputs=[['rRecID','recID']/*,['rTl','altTitle'],['rMb','mobileShow']*/];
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
        <td align="left" class="bodyPlain" style="color:#41556c;"><?php print $ttlCol&&$rRow[$ttlCol]?$rRow[$ttlCol]:$rRow['title']; ?></td>
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'panel': //used for control panel display
   case 'panelDisplay':
		if(!$GLOBALS['allPages']){ #error_log('setup all pages!');
			$GLOBALS['allPages']=array();
			$apRes=processDB('query',"SELECT `id`,`title`".($ttlCol?',`'.$ttlCol.'`':'')." FROM `".$srcTbl."`");
			#while($apRow=processDB('assoc',$apRes)){$GLOBALS['allPages']['_'.$apRow['id']]=$ttlCol&&$apRow[$ttlCol]?$apRow[$ttlCol]:($apRow['navTitle']?$apRow['navTitle']:$apRow['title']);}
			while($apRow=processDB('assoc',$apRes)){$GLOBALS['allPages']['_'.$apRow['id']]=$ttlCol&&$apRow[$ttlCol]?$apRow[$ttlCol]:$apRow['title'];}
		}
		$tbPageHTML=""; $tbPages=$row[$dstCol]?unserialize($row[$dstCol],['allowed_classes'=>false]):array(); 
		foreach($tbPages as $tbPage){#error_log($tbPage['recID']);
			if($GLOBALS['allPages']['_'.$tbPage['recID']]){
				$tbPageHTML.='<li style="padding:3px;"><a class="bodySmallHot" style="text-decoration:none;font-weight:normal;" target="_blank" href="'.prepActionLink($tbPage['recID'],'page','href').'">'.$GLOBALS['allPages']['_'.$tbPage['recID']].'</a></li>';
			}
		}
		#return $tbPageHTML;
		$returnData.=cellDisplay(array('data'=>$tbPageHTML,'showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));
      if($route=='panelDisplay'){return $returnData;}
	break;
}

















?>