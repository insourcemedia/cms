<?php $alert=""; //reset alert var

//process setup if called as an include, otherwise unpack variables if this page is called independently
if(strpos($_SERVER['PHP_SELF'],'_estore_associate_items')===false){ #error_log('reset');
	//when this script is first being included in enclosing script, setup initial estoreAssocItems array - if a custom $estoreAssocItems value was provided, use it, otherwise look for an estoreItems value for the current record
	#error_log('set values'.$row['estoreItems']);
	$_SESSION['estoreAssocItems']=$estoreAssocItems?(is_array($estoreAssocItems)?$estoreAssocItems:unserialize($estoreAssocItems,['allowed_classes'=>false])):($row['estoreItems']?unserialize($row['estoreItems'],['allowed_classes'=>false]):array());
	$_SESSION['estoreAssocShowAction']=$estoreAssocNoAction?0:1;
	$_SESSION['estoreAssocShowOrder']=$estoreAssocShowOrder?1:0;
	//next setup enclosing HTML if being included in an enclosing script ?>
    <tr class="estore_assoc_items<?php if($estoreAssocClass){print $estoreAssocClass;} ?>"> 
    <td class="bodyPlain" align="right" valign="top" style="padding-left:12px;white-space:nowrap;text-align:right;"><?php print $estoreAssocTitle?$estoreAssocTitle:'Store Items'; ?>:<?php 
	if($estoreAssocNote){print '<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;">'.$estoreAssocNote.'</span>';} 
	?></td>
    <td align="left">
    <div style="position:relative;min-width:<?php print $_SESSION['estoreAssocShowAction']?490:390; ?>px;padding-bottom:5px;">
        <div id="updatingDiv" class="updatingOverlay" style="padding-top:10px;"><img src="/_images/shared/loading3.gif" style="margin-top:10px;" /><h4 style="margin-top:10px;color:#000;">UPDATING<br />PRODUCTS</h4></div> 
        <div id="itemsDispDiv">
<?php 
}else{ //unpack & prep variables when script is called on its own
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	$varList=array('itmAct','itmID','itmOpt','itmOrder','usrAct'); #,'itmAutoship' //clean possible sent variables, but DONT escape
	foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
}

//process updates if an item ID & item action were provided
if($itmID && $itmAct){
	if($itmAct=='addItemNums'){ //setup for zubaz - find any provided item numbers and add each item to the assoc items array
		$itmNums=explode(',',$itmID);
		foreach($itmNums as $itmNum){
			if($itmNum=trim($itmNum)){ #error_log("SELECT * FROM `_estore_items` WHERE `itemNum`='".escapeString($itmNum)."' OR `invArray` LIKE '%:\"".escapeString($itmNum)."\";s:%'");
				if($iRow=processDB('queryAssoc',"SELECT * FROM `_estore_items` WHERE `itemNum`='".escapeString($itmNum)."' OR `invArray` LIKE '%:\"".escapeString($itmNum)."\";s:%'")){
					$itmKey='item'.$iRow['id']; $itmOpt="";
					if($iRow['invType']=='multiple' && $iRow['invArray']){
						$itemOpts=unserialize($iRow['invArray'],['allowed_classes'=>false]);
						foreach($itemOpts as $t=>$i){
							if($i['itemNum']==$itmNum){$itmOpt=$t; $itmKey.=' '.$itmOpt;break;}
						}
					} #error_log('itmKey: '.$itmKey);
					if(!$_SESSION['estoreAssocItems'][$itmKey]){#error_log('add itmKey: '.$itmKey);
						$tempArray=array_reverse($_SESSION['estoreAssocItems']); 
						$tempArray[$itmKey]=array('date'=>time(),'id'=>$iRow['id'],'opt'=>$itmOpt,'downloads'=>0,'views'=>0); 
						$_SESSION['estoreAssocItems']=array_reverse($tempArray);
					}
				}
			}
		}
	}else{
		//create an item key for use in the cart items array
		$itmKey='item'.$itmID.($itmOpt?' '.$itmOpt:''); //include the item option in the item key if an option value has been provided
		if($itmAct=='remove'){
			if($_SESSION['estoreAssocItems'][$itmKey]){unset($_SESSION['estoreAssocItems'][$itmKey]);}
			elseif($_SESSION['estoreAssocItems']['promoItem'.$itmID]){unset($_SESSION['estoreAssocItems']['promoItem'.$itmID]);} //check for promo added item to remove if normal key comes up empty
		}
		if($itmAct=='add' && !$_SESSION['estoreAssocItems'][$itmKey]){
			$tempArray=array_reverse($_SESSION['estoreAssocItems']); 
			$tempArray[$itmKey]=array('date'=>time(),'id'=>$itmID,'opt'=>$itmOpt,'downloads'=>0,'views'=>0); 
			$_SESSION['estoreAssocItems']=array_reverse($tempArray);
		}
		if($itmAct=='reorder' && $itmOrder && $_SESSION['estoreAssocItems'][$itmKey]){
			$itmVals=$_SESSION['estoreAssocItems'][$itmKey]; unset($_SESSION['estoreAssocItems'][$itmKey]);
			$_SESSION['estoreAssocItems'] = array_slice($_SESSION['estoreAssocItems'], 0, ($itmOrder-1), true) +
			array($itmKey => $itmVals) +
			array_slice($_SESSION['estoreAssocItems'], ($itmOrder-1), NULL, true);
		}
	}
}

//if an alert was generated, show it here
if($alert){print '<div style="color:#ff0000;margin-bottom:10px;font-size:13px;">'.$alert."</div>";} ?>
<table class="formTable" id="testing" style="min-width:<?php print $_SESSION['estoreAssocShowAction']?490:390; ?>px;" cellpadding="6" cellspacing="0" width="98%">
   <?php if(count($_SESSION['estoreAssocItems'])>0){ ?>
      <tr class="bodyBold tableHeaderAjax estore_assoc_items">
      <td align="center" valign="middle"<?php if($_SESSION['estoreAssocShowOrder']){ ?> width="1%"<?php } ?>>Remove</td>
      <?php if($_SESSION['estoreAssocShowOrder']){ ?><td align="center" style="min-width:20px;" width="1%">Order</td><?php } ?>
      <td align="center" valign="middle">Item Title</td>
      <?php if($_SESSION['estoreAssocShowAction']){ ?><td align="center" valign="middle">Download/Open</td><?php } ?>
      </tr>
   <?php }
   $fileWatermark=accessData('accountEstoreItemWatermark');
   $fileAcctTrack=accessData('accountEstoreItemAssoc')&&accessData('txnUserAccts')/*&&$row['acctID']*/?1:0;
   $itemIDs=array(); $itemRecords=array(); 
   foreach($_SESSION['estoreAssocItems'] as $k => $v){$itemIDs[]=$v['id'];}
   $iRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `id` IN ('".implode("','",$itemIDs)."')");
   while($iRow=processDB('assoc',$iRes)){$itemRecords['_'.$iRow['id']]=$iRow;}
   $rowCt=0; $totalCt=count($_SESSION['estoreAssocItems']);
   foreach($_SESSION['estoreAssocItems'] as $itmKey => $itemVals){ //error_log($itmKey);
      if(!$itemRecords['_'.$itemVals['id']]){ //continue only if the current record is still available in the estore items
         unset($_SESSION['estoreAssocItems'][$itmKey]); //remove any saved records that no-longer exist
      }else{
         $itemRecord=$itemRecords['_'.$itemVals['id']]; $rowCt++;
         
         $itemOpts=$itemRecord['invType']=='multiple'&&$itemRecord['invArray']?unserialize($itemRecord['invArray'],['allowed_classes'=>false]):array();
         
         $itemNum=!$_SESSION['masterPrefs']['itemNums']?'':($itemOpts[$itemVals['opt']]['itemNum']?$itemOpts[$itemVals['opt']]['itemNum']:$itemRecord['itemNum']);
            
         #print '<tr class="row'.($rowCt%2==0?'Even':'Odd').'">
         print '<tr style="background:#fff;">
         <td align="center" valign="middle"><img src="/_images/shared/icon_removeLg_norm.png" id="rmvBtn'.$itemVals['date'].'" class="handCursor" 
         onclick="updateAssocItems('."'remove','".$itemVals['id']."','".$itemVals['opt']."'".');"
         onmouseover="opener.imageSwap(\'enter\',\'rmvBtn'.$itemVals['date'].'\',\'popWin\');" onmouseout="opener.imageSwap(\'leave\',\'rmvBtn'.$itemVals['date'].'\',\'popWin\');" /></td>';
         #if($_SESSION['masterPrefs']['itemNums']){ print '<td align="center" valign="middle">'.$itemVals['itemNum'].'</td>';}
         if($_SESSION['estoreAssocShowOrder']){ print '
            <td align="center"><select class="orderSelect" onchange="updateAssocItems('."'reorder','".$itemVals['id']."','".$itemVals['opt']."',$(this).val()".');">';
               for($i=1;$i<=$totalCt;$i++){print '<option value="'.$i.'"'.($i==$rowCt?' selected':'').'>'.$i.'</option>';}
            print '</select></td>';
         }
         print '<td align="left" valign="middle">'.($itemNum?$itemNum.' - ':'').$itemRecord['title'].($itemVals['opt']&&$itemRecord['itemType']!='custom'?'<br />'.$itemRecord['optsTitle'].': '.$itemVals['opt']:'').'</td>';

         if($_SESSION['curPanel']!='_estore_promotions' && $_SESSION['estoreAssocShowAction']){ 
            print '<td align="center" valign="middle">';
            if($itemRecord['itemType']=='download' && $itemRecord['libfile_file']){ //show download count and download button for downloadable items
               //setup download link - add watermark processing if needed - 1/7/21- MGS
               if($fileAcctTrack||$fileWatermark){
                  $dLnk="top.location.href='/?".urlencode(base64_encode('ftk|'.$itemRecord['id'].'|'.($recordID?$recordID:$usrAct).'|||1'))."'"; //see file_download.php
               }else{
                  $dLnk="top.location.href='/_libs/file_download.php?fcdwn=1&src=".str_replace("'","\'",$itemRecord['libfile_file'])."'";
               }
               $dwnlds=intval($itemVals['downloads']);
               print $dwnlds.' download'.($dwnlds!=1?'s':'').'<span style="margin:0px 4px 0px 7px;">|</span><img src="/_images/shared/icon_dwnldLg_norm.png" id="dwnBtn'.$itemVals['date'].'" class="handCursor" align="absbottom"
               onclick="'.$dLnk.';" onmouseover="opener.imageSwap(\'enter\',\'dwnBtn'.$itemVals['date'].'\',\'popWin\');" onmouseout="opener.imageSwap(\'leave\',\'dwnBtn'.$itemVals['date'].'\',\'popWin\');" />';
            }elseif($itemRecord['itemType']=='stream' && $itemRecord['libfile_media']){ //show media play button for media stream items
               $popURL="/_libs/image_output.php?src=".$itemRecord['libfile_media']."&output=doc&closeBtn=1";
               $srcExt=strtolower(removeExt($itemRecord["libfile_media"],0,1));
               #$isMedia=strpos($_SESSION['mediaDef']['mediaPlayFormats'],$srcExt)!==false?1:0;
               if($srcExt && strpos($_SESSION['mediaDef']['aPlayFormats'],$srcExt)!==false){
                  $fIcon='<img src="/_images/shared/icon_audio.png" align="middle" style="margin-right:6px;" />';
                  $fLink="JavaScript:top.goURL('".$popURL."','previewPop','200','160','1','1')";
               }elseif($srcExt && strpos($_SESSION['mediaDef']['vPlayFormats'],$srcExt)!==false){
                  $fIcon='<img src="/_images/shared/icon_video.png" align="middle" style="margin-right:6px;" />';
                  $fLink="JavaScript:top.goURL('".$popURL."','previewPop','".($_SESSION['mediaDef']['videoHD']['dispW']+80)."','".($_SESSION['mediaDef']['videoHD']['dispH']+110)."','1','1')";
               }
               #$fIcon='<img src="/_images/shared/icon_video.png" align="middle" />';
               #print '<a style="text-decoration:none;" href="'.prepActionLink($itemRecord['id'],($isMedia?'media':'file').'|'.$itemRecord['id'].'|_estore_items',(/*$row['isMedia']?*/"hrefWin"/*:"hrefDownload"*/)).'" 
               print '<a style="text-decoration:none;" href="'.$fLink.'" class="bodySmallHot">'.$fIcon.'<span style="position:relative;top:3px;text-decoration:underline;font-weight:normal;">open media</span></a>';
               #$returnData.='<a href="'.prepActionLink($itemRecord['id'],'media|'.$itemRecord['id'].'|_estore_items','hrefAbsPrev','').
               #'" class="cssBtn" target="_blank" style="display:block;margin-top:8px;text-decoration:none;padding:2px 4px 3px 4px;color:#141443;">preview</a>';
            }else{ //no further action available for physical items
               print '<span class="bodySmallLiteGray">n/a</span>';
            }
            print '</td>';
         }
         print '</tr>';
      }
   } ?>
</table>  
<?php if(strpos($_SERVER['PHP_SELF'],'_estore_associate_items')===false){ #setup enclosing HTML if being included in an enclosing script ?>
        </div><!--close itemsTblDiv-->
        <div style="clear:both;"></div>
        <table border="0" cellpadding="0" cellspacing="0" class="formTable barYellow" style="min-width:<?php print $_SESSION['estoreAssocShowAction']?490:390; ?>px;" width="98%">
            <tr>
            <td align="center"><div style="padding:3px 9px 3px 9px;white-space:nowrap;">
            <select name="prodSelect" id="prodSelect" style="width:260px;"><option value="">-- Select Item To Add --</option>
            <?php
            #@$iRes=processDB('query',"SELECT `itemNum`,`title`,`id`,`invType`,`invArray`,`inventory` FROM `_estore_items` WHERE `approved`='1' ORDER BY `title` ASC");
            $iRes=processDB('query',"SELECT * FROM `_estore_items` WHERE `approved`='1' ORDER BY `title` ASC");
            while($iRow=processDB('assoc',$iRes)){
               if($iRow['itemType'] && $iRow['itemType']=='membership'){continue;} //2-3-25 DBH membership cannot be used with promos - setup in site prefs
               //break out all item options as well
               if($iRow['invType']=='multiple' && $iRow['invArray']){
                  $itemOpts=unserialize($iRow['invArray'],['allowed_classes'=>false]);
                  foreach($itemOpts as $t=>$i){
                     print '<option value="'.$iRow['id'].'|'.$t.'">'.($_SESSION['masterPrefs']['itemNums']?($i['itemNum']?$i['itemNum']:$iRow['itemNum']).' - ':'').$iRow['title'].($t?' : '.$t:'').'</option>'."\n";
                     #if($_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals'] && !empty($iRow['autoReorder'])){ //added 1-23-26 for DBH
                     #   print '<option value="'.$iRow['id'].'|'.$t.'|autoship">'.($_SESSION['masterPrefs']['itemNums']?($i['itemNum']?$i['itemNum']:$iRow['itemNum']).' - ':'').$iRow['title'].($t?' : '.$t:'').' &rsaquo; Autoship Only</option>'."\n";
                     #}
                  }
               }elseif($iRow['itemType']=='custom'&&!empty($iRow['customOpt'])){ //3-11-26 SMEI
                  print '<option value="'.$iRow['id'].'|'.$iRow['customOpt'].'">'.($_SESSION['masterPrefs']['itemNums']?$iRow['itemNum'].' - ':'').$iRow['title'].'</option>'."\n";
               }else{
                  print '<option value="'.$iRow['id'].'|">'.($_SESSION['masterPrefs']['itemNums']?$iRow['itemNum'].' - ':'').$iRow['title'].'</option>'."\n";
                  #if($_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals'] && !empty($iRow['autoReorder'])){ //added 1-23-26 for DBH
                  #   print '<option value="'.$iRow['id'].'||autoship">'.($_SESSION['masterPrefs']['itemNums']?$iRow['itemNum'].' - ':'').$iRow['title'].' &rsaquo; Autoship Only</option>'."\n";
                  #}
               }
            }
            ?>
            </select>&nbsp;&nbsp;
            <a href="javascript:void(0);" onclick="updateAssocItems('add','select','');" class="cssBtn"><img src="/_images/shared/icon_add.gif" />&nbsp;Add&nbsp;Item</a>
            <script type="text/javascript">
               function updateAssocItems(itmAct,itmID,itmOpt,itmOrder){//console.log('updateAssocItems');
                  if(itmID=='select'){
                     selectVals=$("#prodSelect").val();
                     if(selectVals==''){return;}
                     selectVals=selectVals.split('|');
                     itmID=selectVals[0];itmOpt=selectVals[1];//itmAutoship=selectVals[2];
                  }else if(itmAct=='addItemNums'){
                     itmID=$("#assocItemNums").val();
                     if(itmID==''){return;}
                     itmOpt=0;
                     $("#assocItemNums").val('');
                  }
                  sendVals=new Object();
                  sendVals.itmID=itmID;
                  sendVals.itmOpt=itmOpt;
                  //sendVals.itmAutoship=itmAutoship;
                  sendVals.itmAct=itmAct;
                  sendVals.usrAct='<?php print $recordID; ?>';
                  if(itmAct=='reorder'){sendVals.itmOrder=itmOrder;}
                  $("#updatingDiv").stop().css({'display':'block','opacity':0}).fadeTo(150,.9);
                  $.post("/_panels/admin/_estore_associate_items.php",sendVals,function(html){$("#itemsDispDiv").html(html);$("#updatingDiv").stop().fadeOut(150);});
               }
            </script>
            </div></td>
            </tr>
            <?php if($_SESSION['masterPrefs']['itemNums']){ ?>
            <tr>
            <td align="center"><div style="padding:3px 9px 3px 9px;white-space:nowrap;"><!-- style="background:#ededed;"-->
            Or Enter Item Numbers: <input type="text" style="width:128px;" id="assocItemNums" />&nbsp;&nbsp;
            <a href="javascript:void(0);" onclick="updateAssocItems('addItemNums','input','');" class="cssBtn"><img src="/_images/shared/icon_add.gif" />&nbsp;Add&nbsp;Items</a>
            <script type="text/javascript">
                
            </script>
            </div></td>
            </tr>
            <?php } ?>
        </table>
        <div style="clear:both;"></div>
    </div>
    </td></tr>
<?php } ?>