<?php  ### 11-20-23 - setup for CavCom to allow full callout content setup for each slide in multi-slide hero ###

//if this script is being called NOT as an include, but as an individual page, then the session_id will not yet be set and we should clean and unpack any sent variables.
if(!session_id()){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_input_prep.php'); 
	require_once($_SERVER['DOCUMENT_ROOT'].'/_panels/scripts/_display_prep.php'); 
	//route, newRow, rID, rCt, rLn, rNm, rSw, rBk, rRn, rTl
	#foreach($_REQUEST as $key => $val){eval("\$".$key."=@checkSlashes(\$_REQUEST['".$key."'],0,0,0,0,1,0);\$GLOBALS['".$key."']=\$".$key.";/*error_log('".$key."='.\$".$key.");*/");}
	foreach($_REQUEST as $key => $val){$$key=$GLOBALS[$key]=checkSlashes($val,0,0,0,0,1,0);}
	#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
	if(!$rLn){$rLn=$rCt;}	 
}
 //set the option prefix variable for use below to make sure operation functions always target this table and its inputs


//setup variables for use below
$optPfx=$coPfx?$coPfx:($opt?$opt:'co'); #error_log('optPfx: '.$optPfx);
$optDivWidth=1100;
$optImgNote=$coImgNote?$coImgNote:'';
$optDoc='_callouts_gallery_input.php';
$optCol=$coColumn?$coColumn:$optPfx.'GalleryData';
$optTitle=$coTitle?$coTitle:'Callout Slides';
$optAddTitle=$coAddTitle?$coAddTitle:'Add Callout Slide';
$optSkipDiv=$coSkipDiv?$coSkipDiv:0;
$optTblColCt=$coTblColCt?$coTblColCt:2; //setting this to 3 columns pushes any other inputs to the correct left align
$optImgDir=$coImgDir?$coImgDir:$curPanel.'_'.$optPfx.'_content';
if($route=='setup'){
	$_SESSION[$optPfx.'optNoImg']=$coNoImg?1:0;
	$_SESSION[$optPfx.'optNoMobile']=$coNoMobile?1:0;
   $_SESSION[$optPfx.'optImgOverlay']=$coImgOverlay?1:0;
   $_SESSION[$optPfx.'optImgTitle']=$coImgTitle?$coImgTitle:'Image';
	$_SESSION[$optPfx.'optNoTitle']=$coNoTitle?1:0;
   $_SESSION[$optPfx.'optTitleTxt']=$coTitleTxt?$coTitleTxt:'Title';
	$_SESSION[$optPfx.'optShowSubtitle']=$coShowSubtitle?1:0;//cavcom
   $_SESSION[$optPfx.'optSubtitleTxt']=$coSubtitleTxt?$coSubtitleTxt:'Subtitle';
	$_SESSION[$optPfx.'optDescTxt']=$coDescTxt?$coDescTxt:'Description';
	$_SESSION[$optPfx.'optNoDesc']=$coNoDesc?1:0;
	$_SESSION[$optPfx.'optNoLink']=$coNoLink?1:0;
	$_SESSION[$optPfx.'optShowHide']=$coShowHide?1:0;
}
$optNoImg=$_SESSION[$optPfx.'optNoImg'];
$optNoMobile=$_SESSION[$optPfx.'optNoMobile'];
$optImgOverlay=$_SESSION[$optPfx.'optImgOverlay']; //cavcom
$optImgTitle=$_SESSION[$optPfx.'optImgTitle'];
$optNoTitle=$_SESSION[$optPfx.'optNoTitle'];
$optSubTitle=$_SESSION[$optPfx.'optShowSubtitle'];
$optNoDesc=$_SESSION[$optPfx.'optNoDesc'];
$optNoLink=$_SESSION[$optPfx.'optNoLink'];
$optShowHide=$_SESSION[$optPfx.'optShowHide'];
$optTitleTxt=$_SESSION[$optPfx.'optTitleTxt'];
$optSubtitleTxt=$_SESSION[$optPfx.'optSubtitleTxt'];
$optDescTxt=$_SESSION[$optPfx.'optDescTxt'];
//matching crop opts in _input_prep.php script unless otherwise specified - setup for ipoint
$cropOptsW=$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsW']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsW']:array('0%'=>'Left','25%'=>'Center-Left','50%'=>'Center','75%'=>'Center-Right','100%'=>'Right');
$cropOptsH=$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsH']?$_SESSION['sitePanels'][$_SESSION['curPanel']]['cropOptsH']:array('0%'=>'Top','25%'=>'Center-Top','50%'=>'Center','75%'=>'Center-Bottom','100%'=>'Bottom');
//process according to route
switch($route){
	case 'panel': //used for control panel display - SEE _page_links_input.php usage in _page_setup on trustonehomemortgage.com as example
		/*if(!$GLOBALS['allPages']){ #error_log('setup all pages!');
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
		$returnData.=cellDisplay(array('data'=>$tbPageHTML,'showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));*/
	break;
	case 'process':
		//IF this is an existing record edit, create an array of existing images for this gallery record
		$rmImages=array();
		if($recordID){
			$dRes=processDB('query',"SELECT `".$optCol."` FROM `".$curPanel."` WHERE `id`='".$recordID."' LIMIT 1");
			$dRow=processDB('assoc',$dRes);
			$optData=$dRow[$optCol]?unserialize($dRow[$optCol],['allowed_classes'=>false]):array();
			foreach($optData as $item){ //only add images & thumbs to the deletion list IF they are NOT coming from the shared images folder
				if($item['thumb'] && strpos($item['thumb'],'_image_uploads')==false){$rmImages[$item['thumb']]=1;}
				if($item['image'] && strpos($item['image'],'_image_uploads')==false){$rmImages[$item['image']]=1;}
				if($item['overlay'] && strpos($item['overlay'],'_image_uploads')==false){$rmImages[$item['overlay']]=1;}
			}
		}
		//process related page data
		$GLOBALS['db__'.$optCol]=array();
		$GLOBALS['type__'.$optCol]="TEXT";
		//cycle through all variables looking for input groups
		foreach($GLOBALS as $curName => $curContent){
			if(strpos($curName,$optPfx.'_rID_')===0){#error_log($curName.': '.$curContent);
				//get the ID value for this group
				$rID=strip_tags($curContent);
				$oID=strip_tags($GLOBALS[$optPfx.'_order_'.$rID]);
				//now capture all inputs related to this ID
				$GLOBALS['db__'.$optCol][$oID.'_']=array(
					'rID'=>$rID,
					'order'=>checkSlashes($GLOBALS[$optPfx.'_order_'.$rID],0,0,0,0,1,1),
					'image'=>checkSlashes($GLOBALS[$optPfx.'_image_'.$rID],0,0,0,0,1,1),
					'thumb'=>checkSlashes($GLOBALS[$optPfx.'_thumb_'.$rID],0,0,0,0,1,1),
					'overlay'=>checkSlashes($GLOBALS[$optPfx.'_overlay_'.$rID],0,0,0,0,1,1),
					'title'=>checkSlashes($GLOBALS[$optPfx.'_title_'.$rID],0,0,0,0,1,1),
					'subtitle'=>checkSlashes($GLOBALS[$optPfx.'_subtitle_'.$rID],0,0,0,0,1,1),
					'description'=>checkSlashes($GLOBALS[$optPfx.'_description_'.$rID],0,0,0,0,1,1),
					'linkTitle'=>checkSlashes($GLOBALS[$optPfx.'_linkTitle_'.$rID],0,0,0,0,1,1),
					'action'=>checkSlashes($GLOBALS[$optPfx.'_action_'.$rID],0,0,0,0,1,1),
					'target'=>checkSlashes($GLOBALS[$optPfx.'_target_'.$rID],0,0,0,0,1,1),
					'cropW'=>checkSlashes($GLOBALS[$optPfx.'_cropW_'.$rID],0,0,0,0,1,1),
					'cropH'=>checkSlashes($GLOBALS[$optPfx.'_cropH_'.$rID],0,0,0,0,1,1),
					'hide'=>checkSlashes($GLOBALS[$optPfx.'_hide_'.$rID],0,0,0,0,1,1)
				);
				//process the image uploads if required
            $imgCks=array('image','thumb','overlay');
            foreach($imgCks as $imgCk){
               $imgKey=$optPfx.'_'.$imgCk.'_'.$rID;
               if($GLOBALS[$imgKey.'__new']){
                  dbFileProcess(array('DBcol'=>$imgKey,/*'createImages'=>'thumb,screen',*/'allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>$optImgDir));
                  //if the file upload was successful, remove the generated db field variable and update the current gallery item array with this new image upload
                  $GLOBALS['db__'.$optCol][$oID.'_'][$imgCk]=$GLOBALS['db__'.$imgKey];
                  unset($GLOBALS['db__'.$imgKey]);
               //if this item already has an image, and we're just passing its value back through, remove it from the image deletion list
               }elseif($GLOBALS[$imgKey]!="" && array_key_exists($GLOBALS[$imgKey],$rmImages)){
                  unset($rmImages[$GLOBALS[$imgKey]]);
               }
            }
			}
		}
		//if there are images left in the rmImages array, remove them from the server here
		if(count($rmImages)>0){
			foreach($rmImages as $imgName => $blah){#error_log('remove image: '.$imgName);
				//if any other gallery in the current data table also references the current image, DO NOT remove the image from the server
				$shareCk=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `".$optCol."` LIKE '%:\"".$imgName."\";%' AND `id`!='".$recordID."'");
				if(processDB('rowCt',$shareCk)==0){removeFiles('fileSearch',$imgName,0,1);/*error_log('remove image: '.$imgName);}else{error_log('dont remove image: '.$imgName);*/}
			}
		}
		//finally, sort and serialize the array for database insertion
		ksort($GLOBALS['db__'.$optCol],SORT_NUMERIC);#errorLogArray($GLOBALS['db__'.$optCol]);
		$GLOBALS['db__'.$optCol]=serialize($GLOBALS['db__'.$optCol]);
	break;
	case 'setup': 
		 ob_start(); ?>
        <!--begin image inputs-->
        <?php if(!$optSkipDiv){ ?><tr><td colspan="<?php print $optTblColCt; ?>"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr><?php } ?>
		<tr><td class="bodyBold divTableAjaxBkgd" align="center" colspan="2" style="padding-top:9px;padding-bottom:6px;<?php 
		if(!$optSkipDiv){ ?>border-top:1px solid #aaa;<?php } ?>"><?php print $optTitle; ?></td></tr>
      <tr>
      <td colspan="<?php print $optTblColCt; ?>" class="bodyPlain divTableAjaxBkgd" align="center">
         <div id="<?php print $optPfx; ?>InputsDispDiv" style="position:relative;width:<?php print $optDivWidth; ?>px;"><!--this div needed for positioning upload buttons-->
            <table border="0" cellpadding="0" cellspacing="0" id="<?php print $optPfx; ?>Table" class="formTable" style="background:#fff;width:<?php print $optDivWidth; ?>px;">
               <tr class="tableHeaderAjax">
                  <td class="bodyBold" align="center" style="width:20px;">Rmv</td>
                  <td class="bodyBold" align="center" style="width:20px;">Edit</td>
                  <td class="bodyBold" align="center" style="width:20px;">Order</td>
                  <td class="bodyBold" align="center" style="width:120px;<?php if($optNoImg){print 'display:none;';} ?>"><?php print $optImgTitle.($optImgNote?' '.$optImgNote:''); ?></td>
                  <td class="bodyBold" align="center" style="width:120px;<?php if($optNoMobile){print 'display:none;';} ?>">Mobile Alt</td>
                  <td class="bodyBold" align="center" style="width:120px;<?php if(!$optImgOverlay){print 'display:none;';} ?>">Overlay</td>
                  <td class="bodyBold" align="center" style="width:120px;<?php if($optNoImg){print 'display:none;';} ?>">Crop Focus</td>
                  <td class="bodyBold" align="center" style="width:270px;<?php if($optNoDesc&&$optNoTitle){print 'display:none;';} ?>"><?php 
                  print $optNoTitle?'':$optTitleTxt.(!$optSubTitle?'':(!$optNoTitle?'/':'').$optSubtitleTxt).($optNoDesc?'':(!$optNoTitle||$optSubTitle?'/':'').$optDescTxt); ?></td>
                  <td class="bodyBold" align="center" style="width:120px;<?php if($optNoLink){print 'display:none;';} ?>">Link Title</td>
                  <td class="bodyBold" align="center" style="width:150px;<?php if($optNoLink){print 'display:none;';} ?>">Link Action</td>
                  <td class="bodyBold" align="center" style="width:150px;<?php if(!$optShowHide){print 'display:none;';} ?>">Hide</td>
               </tr>
               <!--form input lines will be added here-->
               <?php
               if($recordID){
                  $rLn=0;
                  $invOpts=$row[$optCol]?unserialize($row[$optCol],['allowed_classes'=>false]):array();
                  $rCt=count($invOpts);
                  foreach($invOpts as $item){
                     $rLn++;
                     $rID=$item['rID'];
                     $rIm=$item['image'];
                     $rTm=$item['thumb'];
                     $rOl=$item['overlay'];
                     $rTl=$item['title'];
                     $rSb=$item['subtitle'];
                     $rDs=$item['description'];
                     $rLt=$item['linkTitle'];
                     $rAc=$item['action'];
                     $rTg=$item['target'];
                     $rCw=$item['cropW'];
                     $rCh=$item['cropH'];
                     $rHd=$item['hide'];
                     $newRow=1;
                     $route='display';
                     include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/".$optDoc);
                  }
               }
					?>
                </table>
                <table border="0" cellpadding="0" cellspacing="0" id="fbControls" class="formTable barYellow" style="width:<?php print $optDivWidth; ?>px;">
                    <tr>
                    <td align="center"><div style="padding:2px 9px 2px 9px;white-space:nowrap;">
                    <a href="javascript:void(0);" onclick="optAddLine('<?php print $optPfx; #error_log('setup optPfx: '.$optPfx); ?>',1);" style="font-size:12px;"><img 
                    id='msgEdit_<?php print $optPfx; ?>' name='msgEdit_<?php print $optPfx; ?>' src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp; <?php print $optAddTitle; ?></a></div></td>
                    </tr>
                </table>
            </div>
            <!--<script type="text/javascript" src="/_js/sharedTableBuilderOpts.js"></script> - included in record_pop.php-->
            <script type="text/javascript">
                optSetup.<?php print $optPfx; ?>=new optSetupAddObject(
                    [['rIm','image'],['rTm','thumb'],['rOl','overlay'],['rCw','cropW'],['rCh','cropH'],['rTl','title'],['rSb','subtitle'],['rDs','description'],['rLt','linkTitle'],['rAc','action'],['rTg','target'],['rHd','hide']], //content inputs array
                    ['image','thumb','overlay'], //file inputs array
                    '<?php print $optDoc; ?>', //processing script
                    1, //whether or not we're auto scrolling the page when new lines are added
                    1, //whether or not we're SKIPPING confirming item deletion
                    0 //whether or not we're using return key for add-new-line functionality
                );
            </script>
        </td> 
        </tr>
        <tr><td colspan="<?php print $optTblColCt; ?>" class="divTableAjaxBkgd"><img src="/_images/spacer.gif" heigh="1" width="1" />&nbsp;</td></tr>
        <!--end option inputs-->
        <?php $optSetupHTML=ob_get_clean(); print $optSetupHTML;
	break;
	case 'display':
		if($newRow){print '<tr>';} ?>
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
               <?php if(!$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
         </select>
      </td>
      <td align="center" class="bodyBold"<?php if($optNoImg){print ' style="display:none;"';} ?>>
         <div id="imageUploadDiv_<?php print $rID; ?>">
            <?php 
            //if an image has been uploaded, or a new upload has been selected, show a thumbnail - otherwise show none
            //for new uploads, rIm will be the path to the upload ready icon
            if($rIm){ #error_log('rIm: '.$rIm);
               if($rIm=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'image\');</script>';}
               else{print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
            }else{
               print '<span class="bodySmallLiteGray">none</span>';
            } 
            ?>
         </div>
         <input type="hidden" name="<?php print $optPfx.'_image_'.$rID; ?>" id="<?php print $optPfx.'_image_'.$rID; ?>" value="<?php print $rIm; ?>" />
      </td>
      <td align="center" class="bodyBold"<?php if($optNoMobile){print ' style="display:none;"';} ?>>
         <div id="thumbUploadDiv_<?php print $rID; ?>">
            <?php 
            if($rTm){ #error_log('rIm: '.$rIm);
               if($rTm=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'thumb\');</script>';}
               else{print '<a href="'.imageOutput(array('src'=>$rTm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rTm,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
            }else{
               print '<span class="bodySmallLiteGray">none</span>';
            } 
            ?>
         </div>
         <input type="hidden" name="<?php print $optPfx.'_thumb_'.$rID; ?>" id="<?php print $optPfx.'_thumb_'.$rID; ?>" value="<?php print $rTm; ?>" />
      </td>
      <td align="center" class="bodyBold"<?php if(!$optImgOverlay){print ' style="display:none;"';} ?>>
         <div id="overlayUploadDiv_<?php print $rID; ?>"<?php if(!$optImgOverlay){print ' style="display:none;"';} ?>>
            <?php 
            if($rOl){ #error_log('rIm: '.$rIm);
               if($rOl=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'overlay\');</script>';}
               else{print '<a href="'.imageOutput(array('src'=>$rOl,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rOl,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
            }
            ?>
         </div>
         <input type="hidden" name="<?php print $optPfx.'_overlay_'.$rID; ?>" id="<?php print $optPfx.'_overlay_'.$rID; ?>" value="<?php print $rOl; ?>" />
      </td>
      <td align="center" class="bodyPlain" style="color:#41556c;<?php if($optNoImg){print 'display:none;';} ?>">
         <?php
         if($rIm){ //show crop selections if image is available
            print '<div>'.($rCw?$cropOptsW[$rCw]:'Center').'</div>
            <div style="margin-top:3px;padding-top:3px;border-top:1px solid #eee;">'.($rCh?$cropOptsH[$rCh]:'Center').'</div>';
         }
         ?>
         <input type="hidden" name="<?php print $optPfx.'_cropW_'.$rID; ?>" id="<?php print $optPfx.'_cropW_'.$rID; ?>" value="<?php print $rCw; ?>" />
         <input type="hidden" name="<?php print $optPfx.'_cropH_'.$rID; ?>" id="<?php print $optPfx.'_cropH_'.$rID; ?>" value="<?php print $rCh; ?>" />
      </td>
      <td align="left" class="bodyPlain" style="color:#41556c;<?php if($optNoDesc&&$optNoTitle){print 'display:none;';} ?>"><?php 
         print ($rTl?'<div style="font-weight:bold;'.($rSb||$rDs?'margin-bottom:5px;':'').'">'.nl2br($rTl).'</div>':'').
         ($rSb?'<div style="font-style:italic;'.($rDs?'margin-bottom:5px;':'').'">'.nl2br($rSb).'</div>':'').
         ($rDs?nl2br($rDs):''); ?>
         <textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rTl; ?></textarea>
         <textarea name="<?php print $optPfx.'_subtitle_'.$rID; ?>" id="<?php print $optPfx.'_subtitle_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rSb; ?></textarea>
         <textarea name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="position:absolute;right:3000px;"><?php print $rDs; ?></textarea>
      </td>
      <td align="left" class="bodyPlain" style="color:#41556c;<?php if($optNoLink){print 'display:none;';} ?>"><?php 
         if(!$rLt&&!$rAc){
            print '<div class="bodySmallLiteGray" style="text-align:center;">&mdash;</div>';
         }else{
            $dspTxt=$rLt?$rLt:($rAc?prepActionLink(0,$rAc,"txt"):''); 
            $dspTxt.='<div style="'.($dspTxt?'padding-top:6px;border-top:1px solid #ddd;margin-top:8px;':'').'color:#888;"><!--Target:<br />-->'.($rTg=='_blank'?'New':'Same').'&nbsp;Window</div>';
            print $dspTxt;
         } ?>
         <input type="hidden" name="<?php print $optPfx.'_linkTitle_'.$rID; ?>" id="<?php print $optPfx.'_linkTitle_'.$rID; ?>" value="<?php print $rLt; ?>" />
         <input type="hidden" name="<?php print $optPfx.'_target_'.$rID; ?>" id="<?php print $optPfx.'_target_'.$rID; ?>" value="<?php print $rTg; ?>" />
      </td>
      <td align="left" class="bodyPlain" style="color:#622f2f;<?php if($optNoLink){print 'display:none;';} ?>"><?php 
         print $rAc?actionDisplay(array('data'=>$rAc,'retTxtOnly'=>1)):'<div class="bodySmallLiteGray" style="text-align:center;">&mdash;</div>';#'<span class="bodySmallLiteGray">none</span>'; ?>
         <input type="hidden" name="<?php print $optPfx.'_action_'.$rID; ?>" id="<?php print $optPfx.'_action_'.$rID; ?>" value="<?php print $rAc; ?>" />
      </td>
      <td align="left" class="bodyPlain" style="color:#622f2f;<?php if(!$optShowHide){print 'display:none;';} ?>"><?php 
         print '<div style="text-align:center;color:#'.($rHd?'990000':'009900').';">'.($rHd?'Yes':'No').'</div>'; ?>
         <input type="hidden" name="<?php print $optPfx.'_hide_'.$rID; ?>" id="<?php print $optPfx.'_hide_'.$rID; ?>" value="<?php print $rHd; ?>" />
      </td>
    	<?php if($newRow){print '</tr>';}
	break;
	case 'input':
		if($newRow){print '<tr class="editRow">';} ?>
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
				<?php if(!$rCt){$rCt=1;} for($i=1;$i<=$rCt;$i++){print '<option value="'.$i.'"'.($i==$rLn?' selected':'').'>'.$i.'</option>';} ?>
			</select>
		</td>
      <td align="center" valign="top"<?php if($optNoImg){print ' style="display:none;"';} ?>>
			<div class="fbTitles" id="<?php print $rID; ?>_image_caption"><?php print $optImgTitle; ?>:</div>
        	<div id="imageUploadDiv_<?php print $rID; ?>" style="position:relative;">
			   <?php 
            //if an image has been uploaded, or a new upload has been selected, show a thumbnail, otherwise show upload inputs - for new uploads, rIm will be the path to the upload ready icon
            if($rIm){ 
               if($rIm=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'image\');</script>';}
               else{print '<a href="'.imageOutput(array('src'=>$rIm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rIm,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
            }else{ 
				   print '<script type="text/javascript">optUploadInput(\''.$optPfx.'\',\''.$rID.'\',\'show\',\'image\');</script>';
            }
            ?>
         </div>
         <?php if($rIm){ print '<div id="'.$optPfx.'_image_new_'.$rID.'" style="padding-top:4px"><a href="javascript:optUploadNew(\''.$optPfx.'\',\''.$rID.'\',\'image\');">+ Upload New</a></div>'; } ?>
         <input type="hidden" name="<?php print $optPfx.'_image_'.$rID; ?>" id="<?php print $optPfx.'_image_'.$rID; ?>" value="<?php print $rIm?$rIm:""; ?>" />
      </td>
      <td align="center" valign="top"<?php if($optNoMobile){print ' style="display:none;"';} ?>>
         <div class="fbTitles" id="<?php print $rID; ?>_thumb_caption">Mobile Alt:</div>
        	<div id="thumbUploadDiv_<?php print $rID; ?>" style="position:relative;">
			   <?php 
            //if an image has been uploaded, or a new upload has been selected, show a thumbnail, otherwise show upload inputs - for new uploads, rIm will be the path to the upload ready icon
            if($rTm){ 
               if($rTm=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'thumb\');</script>';}
               else{print '<a href="'.imageOutput(array('src'=>$rTm,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rTm,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
            }else{ 
				   print '<script type="text/javascript">optUploadInput(\''.$optPfx.'\',\''.$rID.'\',\'show\',\'thumb\',0,\'Mobile\');</script>';
            }
            ?>
         </div>
         <?php if($rTm){ print '<div id="'.$optPfx.'_thumn_new_'.$rID.'" style="padding-top:4px"><a href="javascript:optUploadNew(\''.$optPfx.'\',\''.$rID.'\',\'thumb\');">+ Upload New</a></div>'; } ?>
         <input type="hidden" name="<?php print $optPfx.'_thumb_'.$rID; ?>" id="<?php print $optPfx.'_thumb_'.$rID; ?>" value="<?php print $rTm?$rTm:""; ?>" />
      </td>
      <td align="center" valign="top"<?php if(!$optImgOverlay){print ' style="display:none;"';} ?>>
         <div class="fbTitles" id="<?php print $rID; ?>_overlay_caption">Overlay:</div>
         <div id="overlayUploadDiv_<?php print $rID; ?>" style="position:relative;">
            <?php 
            //if an image has been uploaded, or a new upload has been selected, show a thumbnail, otherwise show upload inputs - for new uploads, rIm will be the path to the upload ready icon
            if($rOl){ 
               if($rOl=='New Upload'){print '<script type="text/javascript">optUploadSelected(\''.$optPfx.'\',\''.$rID.'\',\'overlay\');</script>';}
               else{print '<a href="'.imageOutput(array('src'=>$rOl,'output'=>'screenPop','closeBtn'=>1)).'" class="bodySmallHot">'.imageOutput(array('src'=>$rOl,'output'=>'thumbImg','noSearch'=>1)).'</a>';}
            }else{ 
               print '<script type="text/javascript">optUploadInput(\''.$optPfx.'\',\''.$rID.'\',\'show\',\'overlay\');</script>';
            }
            ?>
         </div>
         <?php if($rOl){ print '<div id="'.$optPfx.'_overlay_new_'.$rID.'" style="padding-top:4px"><a href="javascript:optUploadNew(\''.$optPfx.'\',\''.$rID.'\',\'overlay\');">+ Upload New</a></div>'; } ?>
         <input type="hidden" name="<?php print $optPfx.'_overlay_'.$rID; ?>" id="<?php print $optPfx.'_overlay_'.$rID; ?>" value="<?php print $rOl?$rOl:""; ?>" />
      </td>
      <td align="center" valign="top"<?php if($optNoImg){print ' style="display:none;"';} ?>>
			<div class="fbTitles">Crop Focus:</div>
         <div style="padding-top:3px;"><div style="padding-bottom:2px;">Width Crop:</div><select name="<?php print $optPfx.'_cropW_'.$rID; ?>" id="<?php print $optPfx.'_cropW_'.$rID; ?>" style="width:96%;"><?php #error_log('rCw: '.$rCw);
            foreach($cropOptsW as $cropPerc => $cropTitle){print '<option value="'.$cropPerc.'"'.($rCw==$cropPerc||(!$rCw && $cropPerc=='50%')?' selected':'').'>'.$cropTitle.'</option>';}
            ?></select>
         </div>
         <div style="padding-top:5px;"><div style="padding-bottom:2px;">Height Crop:</div><select name="<?php print $optPfx.'_cropH_'.$rID; ?>" id="<?php print $optPfx.'_cropH_'.$rID; ?>" style="width:96%;"><?php 
            foreach($cropOptsH as $cropPerc => $cropTitle){print '<option value="'.$cropPerc.'"'.($rCh==$cropPerc||(!$rCh && $cropPerc=='50%')?' selected':'').'>'.$cropTitle.'</option>';}
            ?></select>
         </div>
      </td>
      <td align="left" valign="top"<?php if($optNoTitle&&$optNoDesc){print ' style="display:none;"';} ?>>
			<?php if(!$optNoTitle){ ?>
				<div class="fbTitles <?php print $rID; ?>_title_caption"><?php print $optTitleTxt; ?>:</div>
				<textarea name="<?php print $optPfx.'_title_'.$rID; ?>" id="<?php print $optPfx.'_title_'.$rID; ?>" style="width:96%;<?php print !$optNoDesc?'margin-bottom:5px;':''; ?>" rows="3"><?php print $rTl; ?></textarea>
			<?php } if($optSubTitle){ ?>
				<div class="fbTitles <?php print $rID; ?>_subtitle_caption"><?php print $optSubtitleTxt; ?>:</div>
				<textarea name="<?php print $optPfx.'_subtitle_'.$rID; ?>" id="<?php print $optPfx.'_subtitle_'.$rID; ?>" style="width:96%;" rows="<?php print $rDs?'5':'7'; ?>"><?php print $rSb; ?></textarea>
			<?php } if(!$optNoDesc){ ?>
				<div class="fbTitles <?php print $rID; ?>_description_caption"><?php print $optDescTxt; ?>:</div>
				<textarea name="<?php print $optPfx.'_description_'.$rID; ?>" id="<?php print $optPfx.'_description_'.$rID; ?>" style="width:96%;" rows="<?php print $rSb?'9':'7'; ?>"><?php print $rDs; ?></textarea>
			<?php } ?>
      </td>
      <td align="left" valign="top"<?php if($optNoLink){print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_linkTitle_caption">Custom Link Title:</div>
         <input type="text" name="<?php print $optPfx.'_linkTitle_'.$rID; ?>" id="<?php print $optPfx.'_linkTitle_'.$rID; ?>" style="width:96%;" value="<?php print str_replace('"',"'",$rLt); ?>" />
         <div style="color:#666;font-size:10px;padding-top:4px;font-style:italic;white-space:nowrap;">* Auto title used if blank</div>
         <div style="padding-top:13px;">
            <div class="fbTitles">Link Window:</div>
            <input type="radio" value="_self" name="<?php print $optPfx.'_target_'.$rID; ?>" id="targetSelf" style="margin:0px 6px 0px 0px;"<?php print !$rTg||$rTg=='_self'?' checked':''; ?> /><label for="targetSelf">Same</label>
            <input type="radio" value="_blank" name="<?php print $optPfx.'_target_'.$rID; ?>" id="targetBlank" style="margin:0px 6px 0px 12px;"<?php print $rTg=='_blank'?' checked':''; ?> /><label for="targetBlank">New</label>
         </div>
      </td>
		<td align="left" valign="top"<?php if($optNoLink){print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_action_caption">Link Action:</div><?php #error_log('input rAc: '.$rAc);
			print dbActionSelectSetup(array('title'=>'','DBcol'=>$optPfx.'_action_'.$rID,'defAction'=>$rAc,'noHTML'=>1,'trSkip'=>1,'blockTitles'=>1,'noAlias'=>1,'selectStyle'=>'width:96%;max-width:240px;')); ?>
      </td>
      <td align="center" valign="top"<?php if(!$optShowHide){print ' style="display:none;"';} ?>>
			<div class="fbTitles <?php print $rID; ?>_hide_caption">Hide:</div>
         <input type="checkbox" name="<?php print $optPfx.'_hide_'.$rID; ?>" id="<?php print $optPfx.'_hide_'.$rID; ?>" value="yes"<?php print $rHd?' checked':''; ?> />
      </td>
      <?php if($newRow){print '</tr>';}
	break;
	case 'panelDisplay':
		$optHTML="";
		if($row[$optCol]){
			$optData=unserialize($row[$optCol],['allowed_classes'=>false]);
			foreach($optData as $optItem){if($optItem['action']){
				$optHTML.='<li style="margin-bottom:8px;">'.actionDisplay(array('data'=>$optItem['action'],'retTxtOnly'=>1)).'</li>';
			}}
		}
		return $returnData.=cellDisplay(array('data'=>($optHTML?'<ol style="margin-left:8px;padding-left:8px;">'.$optHTML.'</ol>':''),'collapsableMenu'=>1,'showNone'=>0,'useGray'=>1));#,'align'=>'center','class'=>''
	break;
}

















?>