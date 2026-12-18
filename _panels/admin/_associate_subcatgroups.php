<?php ## setup for Zubaz - 1/10/18 ##
$subcatAlert=""; //reset alert var 

//process setup if called as an include, otherwise unpack variables if this page is called independently
if(strpos($_SERVER['PHP_SELF'],'_associate_subcatgroups')===false){ #error_log('reset');
	//when this script is first being included in enclosing script, look for an estoreItems value for the current record
	$subcatAssocCol=$subcatAssocCol?$subcatAssocCol:'assocSubCatGroups';
	$_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups']=($row[$subcatAssocCol]?unserialize($row[$subcatAssocCol],['allowed_classes'=>false]):array());
	$_SESSION[$_SESSION['curPanel'].'AssocSubCatGroup']=$subcatAssocGroup; //$subcatAssocGroup should be provided by the enclosing script
	//next setup enclosing HTML if being included in an enclosing script ?>
    <tr <?php if($subcatAssocClass){print $subcatAssocClass;} ?>> 
    <td class="bodyPlain" align="right" valign="top" style="padding-left:12px;white-space:nowrap;text-align:right;"><?php print $subcatAssocTitle?$subcatAssocTitle:'Associated Subcategories'; ?>:<?php 
	if($subcatAssocNote){print '<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;margin-right:3px;">'.$subcatAssocNote.'</span>';} 
	?></td>
    <td align="left">
    <div style="position:relative;min-width:390px;padding-bottom:5px;">
        <div id="subcatUpdatingDiv" class="updatingOverlay" style="padding-top:10px;"><img src="/_images/shared/loading3.gif" style="margin-top:10px;" /><h4 style="margin-top:10px;color:#000;">UPDATING<br />SUBCATEGORIES</h4></div> 
        <div id="subcatsDispDiv">
<?php }else{ //unpack & prep variables when script is called on its own
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	$varList=array('subcatAct','subcatKey'); //clean possible sent variables, but DONT escape
	foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
}

//process updates if an item ID & item action were provided
if($subcatKey && $subcatAct){
	//create an item key for use in the cart items array
	if($subcatAct=='remove'){
		if($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups'][$subcatKey]){unset($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups'][$subcatKey]);}
	}
	if($subcatAct=='add' && !$_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups'][$subcatKey]){
		$subcatData=explode('|',base64_decode($subcatKey));
		$tempArray=array_reverse($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups']); 
		$tempArray[$subcatKey]=array('date'=>time(),'id'=>$subcatData[0],'txt'=>$subcatData[1]); 
		$_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups']=array_reverse($tempArray);
	}
}

	//if an alert was generated, show it here
	if($subcatAlert){print '<div style="color:#ff0000;margin-bottom:10px;font-size:13px;">'.$subcatAlert."</div>";} ?>
    
    <table class="formTable" style="min-width:390px;" cellpadding="6" cellspacing="0" width="98%">
        <?php if(count($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups'])>0){ ?>
        <tr class="bodyBold tableHeaderAjax nohide">
        <td align="center" valign="middle" width="1%">Remove</td>
        <td align="center" valign="middle">Subcategory Title</td>
        </tr>
        <?php }
        $subcatKeys=array(); $subcatRecords=array(); 
        foreach($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups'] as $k => $v){
			if(!in_array($v['id'],$subcatKeys)){$subcatKeys[]=$v['id'];}
		}
		$iRes=processDB('query',"SELECT * FROM `_categories` WHERE `id` IN ('".implode("','",$subcatKeys)."')");
        while($iRow=processDB('assoc',$iRes)){$subcatRecords['_'.$iRow['id']]=$iRow;}
        #$rowCt=0; #$totalCt=count($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups']);
        foreach($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups'] as $subcatKey => $subcatVals){
            if(!$subcatRecords['_'.$subcatVals['id']]){ //continue only if the current record is still available in the estore items
             	unset($_SESSION[$_SESSION['curPanel'].'AssocSubCatGroups'][$subcatKey]); //remove any saved records that no-longer exist
			}else{
			  	#$rowCt++;
			   	#print '<tr class="row'.($rowCt%2==0?'Even':'Odd').'">
                print '<tr style="background:#fff;">
                <td align="center" valign="middle"><img src="/_images/shared/icon_removeLg_norm.png" id="rmvBtn'.$subcatVals['date'].'" class="handCursor" 
                onclick="updateAssocSubCategories('."'remove','".$subcatKey."'".');"
                onmouseover="opener.imageSwap(\'enter\',\'rmvBtn'.$subcatVals['date'].'\',\'popWin\');" onmouseout="opener.imageSwap(\'leave\',\'rmvBtn'.$subcatVals['date'].'\',\'popWin\');" /></td>';
                print '<td align="left" valign="middle">'.$subcatRecords['_'.$subcatVals['id']]['title'].': '.$subcatVals['txt'].'</td>';
                print '</tr>';
            }
        }
        ?>
    </table>  
<?php if(strpos($_SERVER['PHP_SELF'],'_associate_subcatgroups')===false){ #setup enclosing HTML if being included in an enclosing script ?>
        </div><!--close itemsTblDiv-->
        <div style="clear:both;"></div>
        <table border="0" cellpadding="0" cellspacing="0" class="formTable barYellow" style="min-width:390px;" width="98%">
            <tr>
            <td align="center"><div style="padding:3px 9px 3px 9px;white-space:nowrap;">
            <select name="subcatSelect" id="subcatSelect" style="width:218px;"><option value="">-- Select Subcategory To Add --</option>
            <?php
            @$iRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$_SESSION[$_SESSION['curPanel'].'AssocSubCatGroup']."_subcat' ORDER BY `title` ASC");
            while($iRow=processDB('assoc',$iRes)){
				@$iRes2=processDB('query',"SELECT DISTINCT `subcat_".$iRow['id']."` FROM ".$_SESSION[$_SESSION['curPanel'].'AssocSubCatGroup']." WHERE `subcat_".$iRow['id']."`!='' ORDER BY `subcat_".$iRow['id']."` ASC");
				if(@processDB('rowCt',$iRes2)>0){
					print '<optgroup label="'.$iRow['title'].'">'."\n";
					while($iRow2=processDB('assoc',$iRes2)){
						print '<option value="'.base64_encode($iRow['id'].'|'.$iRow2['subcat_'.$iRow['id']]).'">'.$iRow2['subcat_'.$iRow['id']].'</option>'."\n";
					}
					print '</optgroup>';
				}
			}
            ?>
            </select>&nbsp;&nbsp;
            <a href="javascript:void(0);" onclick="updateAssocSubCategories('add','select');" class="cssBtn"><img src="/_images/shared/icon_add.gif" />&nbsp;Add&nbsp;Subcategory</a>
            <script type="text/javascript">
                function updateAssocSubCategories(subcatAct,subcatKey){
                    if(subcatKey=='select'){
                        subcatKey=$("#subcatSelect").val();
                        if(subcatKey==''){return;}
                    }
                    sendVals=new Object();
                    sendVals.subcatKey=subcatKey;
                    sendVals.subcatAct=subcatAct;
                    $("#subcatUpdatingDiv").stop().css({'display':'block','opacity':0}).fadeTo(150,.9);
                    $.post("/_panels/admin/_associate_subcatgroups.php",sendVals,function(html){$("#subcatsDispDiv").html(html);$("#subcatUpdatingDiv").stop().fadeOut(150);});
                }
            </script>
            </div></td>
            </tr>
        </table>
        <div style="clear:both;"></div>
    </div>
    </td></tr>
<?php } ?>