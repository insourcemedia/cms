<?php ## COMBINE WITH _estore_collections_input.php SCRIPT ## - for example usage see _page_setup_custom.php in mlservices.com site
//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//route, newRow, rID, rCt, rLn, rRecID
   foreach($_REQUEST as $key => $val){@$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);/*error_log($key.': '.$val);*/}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!@$rLn){$rLn=$rCt;}	
}

//setup variables for use below
$optPfx=$relRecPfx?$relRecPfx:($opt?$opt:'pglnk'); //$opt is provided by ajax calls #$_SESSION[$optPfx.'OptPfx']=$optPfx; 
$optCol=$relRecCol?$relRecCol:($_SESSION[$optPfx.'OptCol']?$_SESSION[$optPfx.'OptCol']:$optPfx.'RelData'); #$_SESSION[$optPfx.'OptCol']=$optCol;
$srcTbl=$relRecSrcTbl?$relRecSrcTbl:($_SESSION[$optPfx.'SrcTbl']?$_SESSION[$optPfx.'SrcTbl']:'_page_setup'); #$_SESSION[$optPfx.'SrcTbl']=$srcTbl;
$ttlCol=$relRecTtlCol?$relRecTtlCol:($_SESSION[$optPfx.'TtlCol']?$_SESSION[$optPfx.'TtlCol']:'title'); #$_SESSION[$optPfx.'TtlCol']=$ttlCol;
$optColDesc=$relRecDescCol?$relRecDescCol:($_SESSION[$optPfx.'OptColDesc']?$_SESSION[$optPfx.'OptColDesc']:'');
$optColTitle=$relRecColTitle?$relRecColTitle:($_SESSION[$optPfx.'RecTitle']?$_SESSION[$optPfx.'RecTitle']:'Record'); #$_SESSION[$optPfx.'RecTitle']=$optColTitle;
$optColGroup=$relRecGroupCol?$relRecGroupCol:($_SESSION[$optPfx.'OptColGroup']?$_SESSION[$optPfx.'OptColGroup']:''); //group added for Cavcom 7-28-26
$optColGroupMax=$relRecGroupMax?$relRecGroupMax:($_SESSION[$optPfx.'OptColGroupMax']?$_SESSION[$optPfx.'OptColGroupMax']:9); //group added for Cavcom 7-28-26
$optTitle=$relRecTitle?$relRecTitle:'Related Record Links';
$optAddTitle=$relRecAddTitle?$relRecAddTitle:'Add Record Link';
$optDoc='_page_related_records_input.php'; //set variable to hold name of current script for use below
$optDivWidth=660; 
$optSkipDiv=$relRecSkipDiv??0;
$optTblColCt=$relRecTblColCt??2; //setting this to 3 columns pushes any other inputs to the correct left align
$optUseDispOrder=$relRecUseDispOrder?$relRecUseDispOrder:($_SESSION[$optPfx.'UseDispOrd']?$_SESSION[$optPfx.'UseDispOrd']:0);
$optFilters=$relRecFilters??"";
if($route=='setup'){
	$_SESSION[$optPfx.'OptCol']=$optCol;
	$_SESSION[$optPfx.'SrcTbl']=$srcTbl;
	$_SESSION[$optPfx.'TtlCol']=$ttlCol;
	$_SESSION[$optPfx.'OptColDesc']=$optColDesc;
   $_SESSION[$optPfx.'RecTitle']=$optColTitle;
	$_SESSION[$optPfx.'OptColGroup']=$optColGroup;
	$_SESSION[$optPfx.'OptColGroupMax']=$optColGroupMax;
   $_SESSION[$optPfx.'UseDispOrd']=$optUseDispOrder;
}
if($route=='setup'||$route=='panelDisplay'){
   $_SESSION[$optPfx.'AllRows']=array();
   $altDbOpen=accessData('altTableDbCheck','connect',$srcTbl); //connect to alternate database if needed
   $apRes=processDB('query',"SELECT * FROM `".$srcTbl."` ".$optFilters." ORDER BY ".($optUseDispOrder?($srcTbl=='_page_setup'?'`pageOrder`+0':'`dispOrder`+0'):'`'.$ttlCol.'`')." ASC");
   if($altDbOpen){connectDB();$altDbOpen=0;}
   while($apRow=processDB('assoc',$apRes)){$_SESSION[$optPfx.'AllRows']['_'.$apRow['id']]=$apRow;}
}
//process according to route
switch($route){
	case 'process': //error_log('here!');
		//process related page data
		$GLOBALS['db__'.$optCol]=array();
		$GLOBALS['type__'.$optCol]="TEXT";
		//cycle through all variables looking for form input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,$optPfx.'_rID_')===0){//error_log($curName.': '.$curContent);
				//get the ID value for this group
				$rID=strip_tags($curContent);
				$oID=strip_tags($GLOBALS[$optPfx.'_order_'.$rID]);
				//now capture all inputs related to this ID
				$GLOBALS['db__'.$optCol][$oID.'_']=array(
					'rID'=>$rID,
					'recID'=>checkSlashes($GLOBALS[$optPfx.'_recID_'.$rID],0,0,0,0,1,1),
					'description'=>checkSlashes($GLOBALS[$optPfx.'_description_'.$rID],0,0,0,0,1,1),
               'group'=>intval(($GLOBALS[$optPfx.'_group_'.$rID]??0))
				);
			}
		}
		//finally, sort and serialize the eventVideos for database insertion
		ksort($GLOBALS['db__'.$optCol],SORT_NUMERIC);
		$GLOBALS['db__'.$optCol]=serialize($GLOBALS['db__'.$optCol]); 
	break;
	case 'setup':
		ob_start();
      if(!$optSkipDiv){ ?><tr><td colspan="<?php print $optTblColCt; ?>"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$optSkipDiv){ ?>border-top:1px solid rgb(150,150,150);<?php } ?>"><?php print $optTitle; ?></td></tr>
      <tr>
        <td colspan="<?php print $optTblColCt; ?>" class="bodyPlain divTableAjaxBkgd" align="center">
        	<div id="<?php print $optPfx; ?>InputsDispDiv" style="position:relative;width:<?php print $optDivWidth; ?>px;"><!--this div needed for positioning upload buttons-->
           <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:<?php print $optDivWidth; ?>px;">
               <tr class="tableHeaderAjax">
                  <td class="bodyBold" align="center" style="width:30px;">Rmv</td>
                  <td class="bodyBold" align="center" style="width:30px;">Edit</td>
                  <td class="bodyBold" align="center" style="width:50px;">Order</td>
                  <td class="bodyBold" align="left" style="width:50px;white-space:nowrap;<?php if(empty($optColGroup)){print 'display:none;';} ?>"><?php print $optColGroup; ?></td>
                  <td class="bodyBold" align="left" style="width:300px;white-space:nowrap;"><?php print $optColTitle; ?></td>
                  <td class="bodyBold" align="left" style="width:300px;white-space:nowrap;<?php if(empty($optColDesc)){print 'display:none;';} ?>"><?php print $optColDesc; ?></td>
               </tr>
               <!--form input lines will be added here-->
               <?php
               $_SESSION[$curPanel.'_pgLinksFilters']=$pgLinksFilters; //save any collection filters for use in search processing above
               $_SESSION[$curPanel.'_ttlCol']=$ttlCol; //save any alternate title column for processing above
               //read in any current records
               if($recordID){
                  $rLn=0;
                  $invOpts=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array();
                  $rCt=count($invOpts);
                  foreach($invOpts as $item){
                     $rLn++;
                     $rID=$item['rID'];
                     $rRecID=$item['recID'];
                     $rDs=$item['description'];
                     $rGp=$item['group'];
                     $newRow=1;
                     $route='display';
                     include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc);
                  }
               }
               ?>
            </table>
            <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:100%;table-layout:fixed;">
               <tr>
               <td align="center"><div style="padding:2px 9px 2px 9px;white-space:nowrap;">
               <a href="javascript:void(0);" onclick="optAddLine('<?php print $optPfx; ?>',1);" style="font-size:12px;"><img 
               id='msgEdit_' name='msgEdit_' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; <?php print $optAddTitle; ?></a></div></td>
               </tr>
            </table>
         </div>
         <script type="text/javascript">
            optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
               [['rRecID','recID'],['rDs','description'],['rGp','group']], //content inputs array
               [], //file inputs array
               '<?php print $optDoc; ?>', //processing script
               1, //whether or not we're auto scrolling the page when new lines are added
               1, //whether or not we're SKIPPING confirming item deletion
               0 //whether or not we're using return key for add-new-line functionality
            );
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
            <input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
            <img onmouseover="opener.imageSwap('enter','<?php print $optPfx.'Remove_'.$rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','<?php print $optPfx.'Remove_'.$rID; ?>','popWin')" class="pointer" 
            id="<?php print $optPfx.'Remove_'.$rID; ?>" src="/_images/shared/icon_removeLg_norm.png" alt="delete" onclick="optRemoveLine('<?php print $optPfx; ?>','<?php print $rID; ?>');" />
         </td>
         <td align="center">
            <img onmouseover="opener.imageSwap('enter','<?php print $optPfx.'Edit_'.$rID; ?>','popWin')" onmouseout="opener.imageSwap('leave','<?php print $optPfx.'Edit_'.$rID; ?>','popWin')" class="pointer" 
            id="<?php print $optPfx.'Edit_'.$rID; ?>" src="/_images/shared/icon_editLg_norm.png" alt="edit" onclick="optEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);" />
         </td>
         <td align="center">
            <select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
               <?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
            </select>
         </td>
         <td align="center" class="bodyPlain" style="color:#41556c;overflow:hidden;<?php if(empty($optColGroup)){ print 'display:none;';} ?>">
            <?php print $rGp?$rGp:'&mdash;'; ?>
            <input type="hidden" name="<?php print $optPfx.'_group_'.$rID; ?>" id="<?php print $optPfx.'_group_'.$rID; ?>" value="<?php print $rGp ?>" />
         </td>
         <td align="left" class="bodyPlain" style="color:#41556c;overflow:hidden;text-overflow:ellipsis;">
            <?php
            if(!$rRecID){print '* no '.strtolower($optColTitle).' selected *';}
            elseif(empty($_SESSION[$optPfx.'AllRows']['_'.$rRecID][$ttlCol])){print '* '.strtolower($optColTitle).' no longer available *';}
            else{print $_SESSION[$optPfx.'AllRows']['_'.$rRecID][$ttlCol].(empty($_SESSION[$optPfx.'AllRows']['_'.$rRecID]['approved'])?' <span style="color:#990000;">(unpublished)</span>':'');}
            ?>
            <input type="hidden" name="<?php print $optPfx.'_recID_'.$rID; ?>" id="<?php print $optPfx.'_recID_'.$rID; ?>" value="<?php print $rRecID ?>" />
         </td>
         <td align="left" class="bodyPlain" style="color:#41556c;overflow:hidden;text-overflow:ellipsis;<?php if(empty($optColDesc)){ print 'display:none;';} ?>">
            <?php print $rDs?$rDs:'&mdash;'; ?>
            <textarea name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rDs; ?></textarea>
         </td>
    	<?php if(@$newRow){print '</tr>';}
	break;
	case 'input':
		if(@$newRow){print '<tr class="editRow">';} ?>
		<td align="center" colspan="2" valign="top">
			<input type="hidden" class="rowID" name="<?php print $optPfx.'_rID_'.$rID; ?>" id="<?php print $optPfx.'_rID_'.$rID; ?>" value="<?php print $rID; ?>" />
			<div style="white-space:nowrap;padding:5px 5px 0px 5px;"><a href="javascript:void(0);" onclick="optSaveEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',1,0);"><img 
			id="<?php print $optPfx.'Save_'.$rID; ?>" src="/_images/shared/icon_checkGreen.gif" border="0" alt="save" />&nbsp;Save&nbsp;&nbsp;</a></div>
			<div style="white-space:nowrap;padding:5px;"><a href="javascript:void(0);" onclick="optCancelEditLine('<?php print $optPfx; ?>','<?php print $rID; ?>',<?php print $newRow?'1':'0'; ?>);"><img 
			id="<?php print $optPfx.'Cancel_'.$rID; ?>" src="/_images/shared/icon_closeThin.gif" border="0" alt="cancel" />&nbsp;Cancel</a></div>
		</td>
		<td align="center" valign="top">
			<div class="fbTitles <?php print $rID; ?>_order_caption">Order:</div>
			<select class="orderSelect" name="<?php print $optPfx.'_order_'.$rID; ?>" id="<?php print $optPfx.'_order_'.$rID; ?>" onchange="optChangeOrder('<?php print $optPfx; ?>','<?php print $rID; ?>');">
				<?php if(!@$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
		<td align="center" valign="top"<?php if(empty($optColGroup)){ print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_group_caption"><?php print $optColGroup; ?>:</div>
			<select name="<?php print $optPfx.'_group_'.$rID; ?>" id="<?php print $optPfx.'_group_'.$rID; ?>">
				<?php for($ii=1;$ii<=$optColGroupMax;$ii++){print '<option value="'.$ii.'"'.($ii==$rGp?' selected':'').'>'.$ii.'</option>';} ?>
			</select>
		</td>
      <td align="left" valign="top">
			<div class="fbTitles <?php print $rID; ?>_rec_caption"><?php print $optColTitle; ?>:</div>
         <select name="<?php print $optPfx.'_recID_'.$rID; ?>" id="<?php print $optPfx.'_recID_'.$rID; ?>" style="max-width:320px;">
            <option value="">-- Select <?php print $optColTitle; ?> --</option>
            <?php 
            foreach($_SESSION[$optPfx.'AllRows'] as $rk => $rv){
               $dspTitle=$rv[$ttlCol];
               if($optUseDispOrder){
                  if($srcTbl!='_page_setup'||(!$rv['homePg']&&$rv['pageOrder']!='STAND ALONE')){
                     $dspTitle=processOrderPos($rv[$srcTbl!='_page_setup'?'dispOrder':'pageOrder'],'decode').'. &#x203a; '.$dspTitle;
                  }
               }
               print '<option value="'.$rv['id'].'"'.($rRecID==$rv['id']?' selected':'').'>'.$dspTitle.'</option>';
            }
            ?>
         </select>
      </td>
		<td align="center" valign="top"<?php if(empty($optColDesc)){ print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_order_caption"><?php print $optColDesc; ?>:</div>
			<textarea name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="width:100%;" rows="3"><?php print $rDs; ?></textarea>
		</td>
      <?php if(@$newRow){print '</tr>';}
	break;
	case 'panel': //used for control panel display
   case 'panelDisplay':
		$optHTML=""; $tbPages=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array(); 
		foreach($tbPages as $tbPage){
			if($_SESSION[$optPfx.'AllRows']['_'.$tbPage['recID']]){
            $optHTML.='<li style="margin-bottom:8px;">'.$_SESSION[$optPfx.'AllRows']['_'.$tbPage['recID']][$ttlCol].
            (empty($_SESSION[$optPfx.'AllRows']['_'.$tbPage['recID']]['approved'])?' <span style="color:#990000;">(unpublished)</span>':'').'</li>';
			}
		}
		return $returnData.=cellDisplay(array('data'=>($optHTML?'<ol style="margin-left:8px;padding-left:8px;">'.$optHTML.'</ol>':''),'collapsableMenu'=>1,'showNone'=>0,'useGray'=>1));#,'align'=>'center','class'=>''
	break;
}

















?>