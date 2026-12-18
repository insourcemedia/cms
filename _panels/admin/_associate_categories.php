<?php $catAlert=""; //reset alert var

//process setup if called as an include, otherwise unpack variables if this page is called independently
if(strpos($_SERVER['PHP_SELF'],'_associate_categories')===false){ #error_log('reset');
	//when this script is first being included in enclosing script, look for an estoreItems value for the current record
	$catAssocCol=$catAssocCol?$catAssocCol:'assocCats';
	$_SESSION[$_SESSION['curPanel'].'AssocCats']=($row[$catAssocCol]?unserialize($row[$catAssocCol],['allowed_classes'=>false]):array());
	$_SESSION[$_SESSION['curPanel'].'AssocGroup']=$catAssocGroup; //$catAssocGroup should be provided by the enclosing script
	//next setup enclosing HTML if being included in an enclosing script ?>
    <tr <?php if($catAssocClass){print $catAssocClass;} ?>> 
    <td class="bodyPlain" align="right" valign="top" style="padding-left:12px;white-space:nowrap;text-align:right;"><?php print $catAssocTitle?$catAssocTitle:'Associated Categories'; ?>:<?php 
	if($catAssocNote){print '<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;">'.$catAssocNote.'</span>';} 
	?></td>
    <td align="left">
    <div style="position:relative;min-width:390px;padding-bottom:5px;">
        <div id="catUpdatingDiv" class="updatingOverlay" style="padding-top:10px;"><img src="/_images/shared/loading3.gif" style="margin-top:10px;" /><h4 style="margin-top:10px;color:#000;">UPDATING<br />CATEGORIES</h4></div> 
        <div id="catsDispDiv">
<?php }else{ //unpack & prep variables when script is called on its own
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	$varList=array('catAct','catID'); //clean possible sent variables, but DONT escape
	foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
}

//process updates if an item ID & item action were provided
if($catID && $catAct){
	//create an item key for use in the cart items array
	$catKey='cat'.$catID; //include the item option in the item key if an option value has been provided
	if($catAct=='remove'){
		if($_SESSION[$_SESSION['curPanel'].'AssocCats'][$catKey]){unset($_SESSION[$_SESSION['curPanel'].'AssocCats'][$catKey]);}
	}
	if($catAct=='add' && !$_SESSION[$_SESSION['curPanel'].'AssocCats'][$catKey]){
		$tempArray=array_reverse($_SESSION[$_SESSION['curPanel'].'AssocCats']); 
		$tempArray[$catKey]=array('date'=>time(),'id'=>$catID); 
		$_SESSION[$_SESSION['curPanel'].'AssocCats']=array_reverse($tempArray);
	}
}

	//if an alert was generated, show it here
	if($catAlert){print '<div style="color:#ff0000;margin-bottom:10px;font-size:13px;">'.$catAlert."</div>";} ?>
    
   <table class="formTable" style="min-width:390px;" cellpadding="6" cellspacing="0" width="98%">
   <?php if(!empty($_SESSION[$_SESSION['curPanel'].'AssocCats'])){ ?>
      <tr class="bodyBold tableHeaderAjax nohide">
      <td align="center" valign="middle" width="1%">Remove</td>
      <td align="center" valign="middle">Category Title</td>
      </tr> <?php 
      $catIDs=array(); $catRecords=array(); 
      foreach($_SESSION[$_SESSION['curPanel'].'AssocCats'] as $k => $v){$catIDs[]=$v['id'];}
      $iRes=processDB('query',"SELECT * FROM `_categories` WHERE `id` IN ('".implode("','",$catIDs)."')");
      while($iRow=processDB('assoc',$iRes)){$catRecords['_'.$iRow['id']]=$iRow;}
      $rowCt=0; $totalCt=count($_SESSION[$_SESSION['curPanel'].'AssocCats']);
      foreach($_SESSION[$_SESSION['curPanel'].'AssocCats'] as $catKey => $catVals){
         if(!$catRecords['_'.$catVals['id']]){ //continue only if the current record is still available in the estore items
            unset($_SESSION[$_SESSION['curPanel'].'AssocCats'][$catKey]); //remove any saved records that no-longer exist
         }else{
            $catRecord=$catRecords['_'.$catVals['id']]; $rowCt++;
            #print '<tr class="row'.($rowCt%2==0?'Even':'Odd').'">
            print '<tr style="background:#fff;">
            <td align="center" valign="middle"><img src="/_images/shared/icon_removeLg_norm.png" id="rmvBtn'.$catVals['date'].'" class="handCursor" 
            onclick="updateAssocCategories('."'remove','".$catVals['id']."'".');"
            onmouseover="opener.imageSwap(\'enter\',\'rmvBtn'.$catVals['date'].'\',\'popWin\');" onmouseout="opener.imageSwap(\'leave\',\'rmvBtn'.$catVals['date'].'\',\'popWin\');" /></td>';
            print '<td align="left" valign="middle">'.$catRecord['title'].'</td>';
            print '</tr>';
         }
      }
   } ?>
   </table>  
<?php if(strpos($_SERVER['PHP_SELF'],'_associate_categories')===false){ #setup enclosing HTML if being included in an enclosing script ?>
        </div><!--close itemsTblDiv-->
        <div style="clear:both;"></div>
        <table border="0" cellpadding="0" cellspacing="0" class="formTable barYellow" style="min-width:390px;" width="98%">
            <tr>
            <td align="center"><div style="padding:3px 9px 3px 9px;white-space:nowrap;">
            <select name="catSelect" id="catSelect" style="width:238px;"><option value="">-- Select Category To Add --</option>
            <?php
            @$iRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$_SESSION[$_SESSION['curPanel'].'AssocGroup']."' ORDER BY `title` ASC");
            while($iRow=processDB('assoc',$iRes)){
                print '<option value="'.$iRow['id'].'">'.$iRow['title'].'</option>'."\n";
            }
            ?>
            </select>&nbsp;&nbsp;
            <a href="javascript:void(0);" onclick="updateAssocCategories('add','select');" class="cssBtn"><img src="/_images/shared/icon_add.gif" />&nbsp;Add&nbsp;Category</a>
            <script type="text/javascript">
                function updateAssocCategories(catAct,catID){
                    if(catID=='select'){
                        catID=$("#catSelect").val();
                        if(catID==''){return;}
                    }
                    sendVals=new Object();
                    sendVals.catID=catID;
                    sendVals.catAct=catAct;
                    $("#catUpdatingDiv").stop().css({'display':'block','opacity':0}).fadeTo(150,.9);
                    $.post("/_panels/admin/_associate_categories.php",sendVals,function(html){$("#catsDispDiv").html(html);$("#catUpdatingDiv").stop().fadeOut(150);});
                }
            </script>
            </div></td>
            </tr>
        </table>
        <div style="clear:both;"></div>
    </div>
    </td></tr>
<?php } ?>