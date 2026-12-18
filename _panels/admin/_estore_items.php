<?php
/* DONT FORGET TO CONSULT THE /_LIBS/_FUNCTION_REFERENCE.PHP FILE FOR HELP USING THE FUNCTION CALLS IN THE FOLLOWING SCRIPTS */

#accessData('setupPrefs','master'); //setup session store pref data - done in _setup.php now

$showInStoreOpt=!$_SESSION['masterPrefs']['storeShowIgnore'] && ($_SESSION['masterPrefs']['shopCollections']||$_SESSION['masterPrefs']['storeShowCheckbox'])?1:0;
$showSaleCatOnlyOpt=$_SESSION['masterPrefs']['showSaleCatOnly'] && array_key_exists('sale',$_SESSION['masterPrefs']['presetCats'])?1:0;
if($showSaleCatOnlyOpt){$showSaleCatOnlyTitle='Sale Area'/*$_SESSION['masterPrefs']['presetCats']['sale'].($_SESSION['masterPrefs']['presetCats']['sale']=='Sale'?' Category':'')*/;}
$showSaleCatPerOpt=$_SESSION['masterPrefs']['showSaleCatPerOpt'] && $_SESSION['masterPrefs']['itemMultiOptionsNums']?1:0;
$secondaryCats=$_SESSION['masterPrefs']['shopSecondaryCats'];
$showSoldOutOpt=!$_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['showSoldOutOpt']?1:0;
$showOutOfStockOpt=!$_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['showInOrOutOfStock']?1:0;
$multiFile=$_SESSION['masterPrefs']['availableItemTypes']['download_multi']?1:0;
$multiStream=$_SESSION['masterPrefs']['availableItemTypes']['stream_multi']?1:0;
$membership=$_SESSION['masterPrefs']['availableItemTypes']['membership'] && accessData('accountsActive') && accessData('accountMemberships')?1:0;

//HODAG Canada options
$canadaAdmin=$_SESSION['userProfile']['canadaAdmin']?1:0;
$showCanadaInventory=($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['canadaSeparateInventory']?1:0; //9-29-23 HODAG
$showCanadaPricing=($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['canadaSeparatePricing']?1:0; //7-16-24 HODAG
//setup item options, and default item type if only one type is available
$itemTypeOptCt=count($_SESSION['masterPrefs']['availableItemTypes']); 
if($itemTypeOptCt==1){foreach($_SESSION['masterPrefs']['availableItemTypes'] as $k => $v){$_SESSION['masterPrefs']['defaultItemType']=$k; break;}}
$itemUploadOpts=$_SESSION['masterPrefs']['availableItemTypes']['download']||$_SESSION['masterPrefs']['availableItemTypes']['stream']?1:0;

//setup subcategory groups if available
if($subCatGroups){
	$subCatGroups=array();
	$scRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='".$curPanel."_subcat' ORDER BY `dispOrder`+0 ASC");
	while($scRow=processDB('assoc',$scRes)){
		$subCatGroups['subcat_'.$scRow['id']]=$scRow;
	}
}
$catSelectTitle=!empty($_SESSION['sitePanels'][$curPanel]['catTypeTitleExact'])?$_SESSION['sitePanels'][$curPanel]['catTypeTitleExact']:($secondaryCats?'Primary Category':'Categor'.($_SESSION['masterPrefs']['shopMultiCats']?'ies':'y'));
$subcatSelectTitle=!empty($_SESSION['sitePanels'][$curPanel]['subcatTitleExact'])?$_SESSION['sitePanels'][$curPanel]['subcatTitleExact']:'Subcategor'.($multiSubCats||$subCatGroups?'ies':'y');

//items with associated forms (SMEI?)
$formReqOpts=array();
if(!empty($_SESSION['masterPrefs']['itemFormReqOpt'])){
   $cnRes=processDB('query',"SELECT `id`,`title` FROM `_form_setup` WHERE `approved`='1' ORDER BY `title` ASC");
   while($cnRow=processDB('assoc',$cnRes)){$formReqOpts[$cnRow['id'].'_']=$cnRow['title'];}
}

#-----------------------------------------------------------#
#--------- FUNCTIONS FOR INDIVIDUAL RECORD EDITING ---------#
#-----------------------------------------------------------#

//function for popup edit window
function recordEdit($getData){ $returnData='';
	global $curPanel, $recordID, $row, $insertID, $showDispOrder, $categorized, $multiCats, $subCatGroups, $subCats, $multiSubCats, $nonCatDispOrder, $customProcess, $editorWidth; //standard globals
	global $showInStoreOpt, $itemTypeOptCt, $showSaleCatOnlyOpt, $showSaleCatOnlyTitle, $showSaleCatPerOpt, $secondaryCats, $showSoldOutOpt, $showOutOfStockOpt, $itemUploadOpts, 
   $multiFile, $multiStream, $showCanadaInventory, $canadaAdmin, $showCanadaPricing, $formReqOpts, $membership, $catSelectTitle, $subcatSelectTitle; //panel globals
	switch($getData){
	
	case 'input':
		$editorWidth=(recordEdit('HTMLeditorW')?recordEdit('HTMLeditorW'):accessData('HTMLeditorW'))+18; #error_log('editorWidth: '.$editorWidth);
		//setup publish options for use below
		$publishOpts="";

		if($customProcess){$publishOpts.=customRecordEdit('publishOptInputs');}
		if($showSoldOutOpt){$publishOpts.=dbCheckBoxSetup(array('title'=>'Sold Out','DBcol'=>'soldOut','checked'=>0,'redTitle'=>1,'noBold'=>0));}
		if($showOutOfStockOpt){$publishOpts.=dbCheckBoxSetup(array('title'=>'Out Of Stock','DBcol'=>'outOfStock','checked'=>0,'redTitle'=>1,'noBold'=>0));}
		if($showInStoreOpt){$publishOpts.=dbCheckBoxSetup(array('title'=>'Show In Store','DBcol'=>'storeShow','checked'=>1,'redTitle'=>1,'noBold'=>0));}
		$publishOpts.=dbCheckBoxSetup(array('title'=>'Publish','DBcol'=>'approved','checked'=>1));
		ob_start(); ?>
		<input type="hidden" name="db__action" id="db__action" value="html|<?php print $curPanel; ?>" />
		<input type="hidden" name="type__action" id="type__action" value="VARCHAR(255)" />
        <?php
      if($_SESSION['masterPrefs']['collapseAll']){ob_start();}
      if($canadaAdmin){print dbDisplayOnlySetup(array('title'=>'Item Title','DBcol'=>'title_disp','defText'=>'<strong>'.$row['title'].'</strong>','class'=>'tr_canadaAdmin'));}
		//setup standard inputs - NOTE that if no item number is entered here, a value will be automatically added in the process section below
		if($_SESSION['masterPrefs']['itemNums']){
			print dbFieldSetup(array('title'=>'Item Number','note'=>($_SESSION['masterPrefs']['itemMultiOptionsNums']?'enter multi-opt&nbsp;<br />numbers below':''),'DBcol'=>'itemNum','size'=>30,/*'validate'=>1,*/'uniqueCheck'=>1));
		}else{ #if there are no item numbers, create an empty cell in the database so scripts checking for item numbers will not fail ?>
            <input type="hidden" name="db__itemNum" id="db__itemNum" value="<?php print $row['itemNum']?$row['itemNum']:time(); ?>" />
            <input type="hidden" name="type__itemNum" id="type__itemNum" value="VARCHAR(40)" />
        <?php }
		
		if($_SESSION['masterPrefs']['itemUPCs']){
			print dbFieldSetup(array('title'=>'Item UPC','note'=>($_SESSION['masterPrefs']['itemMultiOptionsNums']?'enter multi-opt&nbsp;<br />UPCs below':''),'DBcol'=>'itemUPC','size'=>30,/*'validate'=>1,*/'uniqueCheck'=>0));
		}
		
		if($_SESSION['sitePanels'][$curPanel]['titleMultiLine']){
			$titleRows=$_SESSION['sitePanels'][$curPanel]['titleMultiLineCt']?$_SESSION['sitePanels'][$curPanel]['titleMultiLineCt']:3;
			print dbTextAreaSetup(array('title'=>'Item Title','DBcol'=>'title','width'=>$editorWidth,'rows'=>$titleRows,'maxLength'=>250,'uniqueCheck'=>1,'validate'=>1));
		}else{
			print dbFieldSetup(array('title'=>'Item Title','DBcol'=>'title','width'=>$editorWidth,'uniqueCheck'=>1,'validate'=>1));
		}

		if($_SESSION['sitePanels'][$curPanel]['altNavTitle']){ //7-12-24 HODAG
			print dbFieldSetup(array('title'=>'Nav Title','note'=>'optional','DBcol'=>'navTitle','width'=>$editorWidth,'uniqueCheck'=>0,'validate'=>0));
      }
		
		if($_SESSION['sitePanels'][$curPanel]['customURL']){print dbFieldSetup(array('title'=>'Custom URL','DBcol'=>'lookupURL','uniqueCheck'=>1,'width'=>$editorWidth,'validate'=>0));}

		if(@$customProcess && $_SESSION['sitePanels'][$curPanel]['customOptsTop']=='title'){print customRecordEdit($getData);} //added customOptsTop==title for HODAG to get custom opts at top
		
		//allow store category editing in panel interface ONLY - allows REQUIRING a category selection
		print dbOrderAndCatsSetup(array('title'=>$catSelectTitle,'noEditCats'=>1,'validate'=>1,'onchange'=>$_SESSION['sitePanels'][$curPanel]['categoryOnChange'],'width'=>($editorWidth+5),'catFilter'=>$_SESSION['sitePanels'][$curPanel]['catFilter'])); 
		if($secondaryCats){
			print dbAssocIframeSetup(array('title'=>'Secondary Categories'/*,'note'=>'display order will follow&nbsp;<br />dates items were added'*/,'DBcol'=>'addlCats','height'=>104,'width'=>$editorWidth, #
			'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=addlCats&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&indentCol=subcat&condCol=group&condVal='.$curPanel.'&selectAll=0&orderBy=title&orderDir=ASC'.
         ($recordID?'&recordID='.$recordID:'').($_SESSION['sitePanels'][$curPanel]['secondaryCatsFilter']?'&condString='.urlencode($_SESSION['sitePanels'][$curPanel]['secondaryCatsFilter']):'')));
		}
		if($subCats){
			if($subCatGroups){
				if($multiSubCats){//added for MAS 3-5-21 - allow selection of multiple subcategories similar to multiple primary category select
					print dbAssocIframeSetup(array('title'=>'Subcategories','note'=>$_SESSION['sitePanels'][$curPanel]['subCatNote'],'DBcol'=>'subcategory','height'=>104,'width'=>$editorWidth,
					'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=subcategory&checkTable=_categories&itemCol=id&dispCol=title&hideItem=1&indentCol=subcat&condCol=group&condVal='.$curPanel.'_subcat&selectAll=0&orderBy=title&orderDir=ASC'.
               ($recordID?'&recordID='.$recordID:'').($_SESSION['sitePanels'][$curPanel]['subcatFilter']?'&condString='.urlencode($_SESSION['sitePanels'][$curPanel]['subcatFilter']):'')));
					print dbCheckBoxSetup(array('title'=>'Show Outside Subcats','notePostInput'=>'if subcategories are selected, item will also appear above all subcat groups','DBcol'=>'showOutsideSubcats','checked'=>0,'class'=>'','trStyle'=>''));
				}else{
					foreach($subCatGroups as $k=>$subCatGroup){
						#print dbFieldSetup(array('title'=>$subCatGroup['title'],'DBcol'=>'subcat_'.$subCatGroup['id'],'width'=>$editorWidth,'validate'=>0));
						print dbSelectSetup(array('title'=>$subCatGroup['title'],/*'note'=>'optional',*/'DBcol'=>'subcat_'.$subCatGroup['id'],'size'=>50,'width'=>$_SESSION['sitePanels'][$curPanel]['selectWidth'],'validate'=>0,'allowNew'=>1,'selectOneDef'=>1,'orderBy'=>'subcat_'.$subCatGroup['id'],'orderDir'=>'ASC'));
					}
				}
			}elseif($multiSubCats){print dbTagsSetup(array('title'=>'Subcategories','sgl'=>'Subcategory','note'=>'comma separate','DBcol'=>'subcategory','defText'=>'','width'=>$editorWidth,'validate'=>0));}
			else{print dbSelectSetup(array('title'=>'Subcategory',/*'note'=>'optional',*/'DBcol'=>'subcategory','size'=>40,'validate'=>0,'allowNew'=>1,'selectOneDef'=>1,'orderBy'=>'subcategory','orderDir'=>'ASC'));}
		}
		
		if(table_exists('_estore_size_charts')){
			print dbSelectSetup(array('title'=>'Sizing Chart'/*,'note'=>'if applicable'*/,'DBcol'=>'sizeChart','selectOneDef'=>1,'selectList'=>'otherDBcol','otherDB'=>'_estore_size_charts','otherDBcol'=>'id','otherDBdisp'=>'title','orderBy'=>'title','orderDir'=>'ASC'));
		}
		
		if($_SESSION['masterPrefs']['relatedItems'] && !$_SESSION['masterPrefs']['hideTagsInput']){
			#print dbAssocIframeSetup(array('title'=>'Related Items:','note'=>'','DBcol'=>'assocItems','height'=>170,'width'=>340,
			#'src'=>'/_libs/group_list.php?myTable='.$curPanel.'&myCol=assocItems&checkTable=_estore_items&itemCol=id&dispCol=title&hideItem=1&selectAll=1&orderBy=title&orderDir=ASC&'.($recordID?"&condString=`id`!='".$recordID."'".'&recordID='.$recordID:'')));
			print dbTagsSetup(array('title'=>'Product Tags','sgl'=>'Product Tag','note'=>'comma separate&nbsp;<br />(for relating items)','DBcol'=>'tags','defText'=>'','width'=>$editorWidth,'validate'=>0));
		}
		
		if($_SESSION['masterPrefs']['showOrigin']){print dbFieldSetup(array('title'=>'Origin','DBcol'=>'origin','width'=>$editorWidth,'validate'=>0));}
		if($_SESSION['masterPrefs']['showSubtitle']){print dbFieldSetup(array('title'=>'Subtitle','DBcol'=>'subtitle','width'=>$editorWidth,'validate'=>0));}
		
      //7-3-25 TWRP
		if($_SESSION['masterPrefs']['itemAlertCallout']){
         print dbSelectSetup(array('title'=>'<span style="color:#990000;">Alert Callout</span>','note'=>'','DBcol'=>'itemAlertTxt','selectOneDef'=>1,'selectOneDefTitle'=>'No Alert Callout',/*'class'=>'barBlueColor',*/'allowNew'=>1,'notePostInput'=>'','width'=>$editorWidth));
      }
      
		if($_SESSION['masterPrefs']['productDescDB']){
			print dbSelectSetup(array('title'=>'Standard Description','note'=>'if applicable', 'DBcol'=>'descID', 'selectList'=>'otherDBcol','otherDB'=>'_estore_item_descriptions','otherDBcol'=>'id','otherDBdisp'=>'title','orderBy'=>'title','orderDir'=>'ASC','selectOneDef'=>1));
		}
		if($_SESSION['masterPrefs']['itemDescHTML']){
			print dbHTMLeditorSetup(array('title'=>(accessData('estoreSetup','productDescDB')?'Unique ':'').'Description','DBcol'=>'description','defText'=>'<p></p>','showLinkRef'=>1,'showTemplates'=>1,'templateGroup'=>$curPanel,
			'note'=>$_SESSION['masterPrefs']['productDescNote']?$_SESSION['masterPrefs']['productDescNote']:(accessData('estoreSetup','productDescDB')?'shown in addition to&nbsp;<br />standard description&nbsp;<br />(if any is selected)':'')));
			?><tr><td colspan="2"><div style="width:520px;"></div></td></tr><?php
      }elseif($_SESSION['masterPrefs']['itemDescOneLine']){
			print dbFieldSetup(array('title'=>'Description','DBcol'=>'description','width'=>$editorWidth,'validate'=>0));
      }elseif(!$_SESSION['sitePanels'][$curPanel]['noItemDesc']){
			print dbTextAreaSetup(array('title'=>(accessData('estoreSetup','productDescDB')?'Unique ':'').'Description','DBcol'=>'description','width'=>$editorWidth,'rows'=>7,
			'note'=>$_SESSION['masterPrefs']['productDescNote']?$_SESSION['masterPrefs']['productDescNote']:(accessData('estoreSetup','productDescDB')?'shown in addition to&nbsp;<br />standard description&nbsp;<br />(if any is selected)':'')));
		}

      if($customProcess){print customRecordEdit('postDescriptionInputs');}

		if(accessData('googleShopXML')){ //updated for HODAG 8-2-22
         if(accessData('googleShopFeedToggle')){print dbCheckBoxSetup(array('title'=>'Show in Google Feed'/*,'notePostInput'=>'(non-donation items)'/*'(only physical or mult-type items)'*/,'DBcol'=>'googleFeedShow','checked'=>1,'class'=>'barBlueColor','onchange'=>'toggleGoogleFeedShow();'/*,'trClass'=>'tr_physical tr_multi_type'*/));}
			if(accessData('googleShopAltTitle')){print dbFieldSetup(array('title'=>'Google Shop Title','DBcol'=>'googleFeedTitle','note'=>'optional custom title','width'=>$editorWidth,'uniqueCheck'=>0,'validate'=>0,'class'=>'barBlueColor','trClass'=>'googleFeedInputs'));}
			if(accessData('googleShopAltDesc')){print dbTextAreaSetup(array('title'=>'Google Shop <br />Description','DBcol'=>'googleFeedDesc','note'=>'optional custom <br />description','width'=>$editorWidth,'rows'=>4,'maxLength'=>1000,'uniqueCheck'=>0,'validate'=>0,'class'=>'barBlueColor','trClass'=>'googleFeedInputs'));}
			if($googleCats=accessData('googleShopCats')){
            if(!empty($row['googleCatCode']) && !in_array($row['googleCatCode'],$googleCats)){$googleCats=array_merge(array('Google Cat Number: '.$row['googleCatCode']=>$row['googleCatCode']),$googleCats);}
            print dbSelectSetup(array('title'=>'Google Category','note'=>'','DBcol'=>'googleCatCode','selectList'=>$googleCats,'selectOneDef'=>1,'selectOneDefTitle'=>'Auto Selected','reverseKeyVals'=>1,'class'=>'barBlueColor','trClass'=>'googleFeedInputs','allowNew'=>1,'notePostInput'=>'https://google.com/basepages/producttype/taxonomy-with-ids.en-US.txt'));
         }
			if(accessData('googleShopDefColor')){print dbFieldSetup(array('title'=>'Default Color','notePostInput'=>'for apparel items','DBcol'=>'googleFeedColor','width'=>100,'class'=>'barBlueColor','trClass'=>'googleFeedInputs'));}
         ?><tr class="googleFeedInputs"><td colspan="2" class="barBlueColor"></td></tr><tr><td colspan="2"></td></tr><?php
         #print dbFieldSetup(array('title'=>'Default Size','notePostInput'=>'for apparel items','DBcol'=>'googleFeedSize'));
		}
		
      if($_SESSION['masterPrefs']['collapseAll']){ //4-17-24 CavCom - if collapseAll is requested, collapse the top data 
         print $publishOpts;
         $HTMLinput=ob_get_clean();
         print dbInputGroupSetup(array('title'=>'GENERAL INFORMATION','closed'=>0,'groupToggle'=>1,'html'=>$HTMLinput));
      }

      //4-15-24 CavCom - group any additional item data or custom tab data into its own collapsed inputs group - either based on extra tab data setup OR BOTH specs and features being used (DONT create group if only ONE extra data input)
      $customTabs=$customProcess?customRecordEdit('customTabs'):"";
		if($customTabs||$_SESSION['masterPrefs']['productFeatures']||$_SESSION['masterPrefs']['productSpecs']||$_SESSION['masterPrefs']['productPDF']){
         ob_start();
         if($_SESSION['masterPrefs']['productFeatures']){
            if($_SESSION['masterPrefs']['itemDescHTML']){
               print dbHTMLeditorSetup(array('title'=>str_replace('&amp;','&amp;&nbsp;<br />',$_SESSION['masterPrefs']['productFeatures']),'DBcol'=>'features','defText'=>'<p></p>','showLinkRef'=>0));
               ?><tr><td colspan="2"><div style="width:520px;"></div></td></tr><?php
            }else{
               print dbTextAreaSetup(array('title'=>$_SESSION['masterPrefs']['productFeatures'],'DBcol'=>'features','width'=>$editorWidth,'rows'=>7));
            }
         }
         if($_SESSION['masterPrefs']['productSpecs']){
            if($_SESSION['masterPrefs']['itemDescHTML']){
               print dbHTMLeditorSetup(array('title'=>$_SESSION['masterPrefs']['productSpecs'],'DBcol'=>'specs','defText'=>'<p></p>','showLinkRef'=>0));
               ?><tr><td colspan="2"><div style="width:520px;"></div></td></tr><?php
            }else{
               print dbTextAreaSetup(array('title'=>$_SESSION['masterPrefs']['productSpecs'],'DBcol'=>'specs','width'=>$editorWidth,'rows'=>7));
            }
         }
         print dbSelectSetup(array('title'=>'Auto Collapse','note'=>'','DBcol'=>'collapseTag','selectList'=>array('h3'=>'Heading 3','h4'=>'Heading 4','h5'=>'Heading 5'),'selectOneDef'=>1,'reverseKeyVals'=>0,'selectOneTitle'=>'No Collapse','tdVert'=>'middle',
         'notePostInput'=>'If selected, content will collapse accordion style on selected headings')); //7-1-25 DRP
         if($_SESSION['masterPrefs']['productPDF']){
            print dbFileSetup(array('title'=>'Product PDF File','DBcol'=>'libfile_pdf','allowUpload'=>1,'allowRemove'=>1,'closed'=>1,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'file','hideFiles'=>0,'uploadFolder'=>'estore_prod_data'));
            print dbFieldSetup(array('title'=>'Product PDF Title','note'=>'','DBcol'=>'pdf_title','width'=>250,'uniqueCheck'=>0,'validate'=>0,'notePostInput'=>'Default title: &ldquo;Product PDF&rdquo;'));
         }
         print $customTabs;
         $HTMLinput=ob_get_clean();
         print dbInputGroupSetup(array('title'=>$_SESSION['sitePanels'][$curPanel]['extraDataTitle']?$_SESSION['sitePanels'][$curPanel]['extraDataTitle']:'ADDITIONAL INFORMATION','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
      }
      
      ob_start();
		if($customProcess && $_SESSION['sitePanels'][$curPanel]['customOptsTop']=='images'){print customRecordEdit($getData);} //added customOptsTop==preimages for HODAG to get custom opts at top

		$imgNotes=$_SESSION['sitePanels'][$curPanel]['imageNotes'];//8-25-21 - extra notes to include with the image title - DBH

		//separate overview image input, or single image only input, if requested
		if($_SESSION['masterPrefs']['separateOverviewImg']||$_SESSION['masterPrefs']['singleImageOnly']){
			print dbFileSetup(array('title'=>($_SESSION['masterPrefs']['singleImageOnly']?'Item':'Overview').' Image'.($imgNotes?' '.$imgNotes:''),'DBcol'=>'myimg_main','uploadFolder'=>"estore_images",
			'allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'Image','hideFiles'=>1));
		}
      if($customProcess){print customRecordEdit('postSingleImageInputs');}
		
		//setup item image inputs
		if(!$_SESSION['masterPrefs']['singleImageOnly']){
			$route='setup'; $gInputsTitle=($_SESSION['masterPrefs']['separateOverviewImg']?"Detail":"Item")." Images".($imgNotes?' <span style="font-weight:normal;text-transform:none;">'.$imgNotes.'</span>':''); $gBtnTitle="Image"; $gUploadFolder="estore_images"; $gMultiUploadOK=1;
			include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_gallery_input.php");
		}
		
		//show a product label input if requested
		if($_SESSION['masterPrefs']['productLabel']){
			print dbFileSetup(array('title'=>$_SESSION['masterPrefs']['productLabel'].' Graphic','DBcol'=>'myimg_label','uploadFolder'=>"estore_images",
			'allowUpload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'fileType'=>'Image','hideFiles'=>1));
		}

      if($customProcess){print customRecordEdit('postImageInputs');} 


      $HTMLinput=ob_get_clean();
      if($_SESSION['sitePanels'][$curPanel]['imageGroupTitle']){print dbInputGroupSetup(array('title'=>$_SESSION['sitePanels'][$curPanel]['imageGroupTitle'],'closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));}
      else{print $HTMLinput;}
		
		?><input type="hidden" name="type__itemType" id="type__itemType" value="VARCHAR(40)" /><?php
		if($itemTypeOptCt<=1){ #if only one itemType available, set its value in a hidden input here ?>
        	<input type="hidden" name="db__itemType" id="db__itemType" value="<?php print $_SESSION['masterPrefs']['defaultItemType']; ?>" />
        <?php }elseif($itemTypeOptCt>1){ #IF there is more than one item type available for this store, show options here - otherwise only show inputs for the single item type ?>
            <tr style="background:#dedede;">
            <td class="bodyPlain" align="right" valign="middle" style="white-space:nowrap;padding-top:13px;padding-bottom:13px;"><span style="color:#990000;">*</span>&nbsp;Item Type:</td>
            <td align="left" valign="middle" style="white-space:nowrap;padding-top:13px;padding-bottom:13px;">
                <select name="db__itemType" id="db__itemType" onchange="itemTypeSelectUpdate();">
                	<option value="">-- Select Item Type --</option>
                    <?php
							$curDisplayStates=array();
                    	foreach($_SESSION['masterPrefs']['availableItemTypes'] as $k => $v){
								$selected=$row['itemType']==$k||(!$row['itemType']&&$_SESSION['masterPrefs']['defaultItemType']==$k)?1:0;
								if($selected&&$k=='download'&&$row['multiFiles']&&$row['multiFiles']!='a:0:{}'){$selected=0;}
								if(!$selected&&$k=='download_multi'&&$row['multiFiles']&&$row['multiFiles']!='a:0:{}'){$selected=1;}
								if(!$selected&&$k=='stream_multi'&&$row['multiStreams']&&$row['multiStreams']!='a:0:{}'){$selected=1;}
								print '<option value="'.$k.'"'.($selected?' selected':'').'>'.$v.'</option>';
							}
                    //require an item type to be selected
                    $GLOBALS['validations'].="\n".'frmvalidator.addValidation("db__itemType","req","An Item Type is required to continue");';
                    ?>
                </select>
            </td>
            </tr>
		<?php }

      //SMEI added for screenings post purchase processing April 2026
		print dbFieldSetup(array('title'=>'Custom Item Code','DBcol'=>'customOpt','trClass'=>'tr_custom','width'=>80,'validate'=>0,'notePostInput'=>'Needed for custom post purchase processing','trStyle'=>'display:none;'));

		if($multiFile){
			$route='setup'; $relContTitle=$_SESSION['masterPrefs']['availableItemTypes']['download_multi'].' Titles and URLs';  $relContAddTitle="Add New File"; $relContSkipDiv=1; $relContTblColCt=3; //8-28-21 DBH - added multiple remote file title and URL inputs
			include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_multifile_input.php"); 
		}
      if($multiStream){
			$route='setup'; $relContTitle=$_SESSION['masterPrefs']['availableItemTypes']['stream_multi'].' Titles and Files';  $relContAddTitle="Add New Stream"; $relContSkipDiv=1; $relContTblColCt=3; //8-28-21 DBH - added multiple remote file title and URL inputs
			include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_multistream_input.php"); 
      }
		#print dbFileSetup(array('title'=>'File Upload (compressed)','DBcol'=>'libfile_file','allowUpload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'allowRename'=>0,
		#'fileType'=>'file','hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFileSelect'],'showPostMax'=>1,'uploadFolder'=>'estore_files','trClass'=>'tr_download'));
		print dbFileSetup(array('title'=>'File Upload','DBcol'=>'libfile_file','allowUpload'=>1,'allowDownload'=>1,'allowRemove'=>1,'closed'=>0,'previewOpen'=>0,'allowRename'=>0,'encryptOpts'=>$_SESSION['sitePanels'][$curPanel]['downloadItemsEncryptOpt']?1:0,
		'fileType'=>'file','hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFileSelect'],'showPostMax'=>1,'uploadFolder'=>'estore_files','trClass'=>'tr_download'));
		
		print dbFileSetup(array('title'=>'Media Upload','DBcol'=>'libfile_media','allowUpload'=>1,'allowDownload'=>1,'allowRemove'=>0,'closed'=>0,'previewOpen'=>1,'allowRename'=>0,'uploadFolder'=>'estore_media','noThumbnails'=>1,
		'fileType'=>'file','hideFiles'=>$_SESSION['sitePanels'][$curPanel]['hideFileSelect'],'showPostMax'=>1,'noCompress'=>0,'trClass'=>'tr_stream','tdStyle'=>'padding-top:10px;'/*,'trStyle'=>'background:#e7e7e7;','trColor'=>'#e3e7ed'*/));
		
      if($membership){ //DBH 2-3-25
         $memOpts=array();
         $memFreqOpts=accessData('accountMembershipRenewalFreq');
         if($memFreqOpts['Monthly']){$memOpts['Monthly']='Monthly: $'.$_SESSION['masterPrefs']['memCostMonthly'];}
         if($memFreqOpts['Yearly']||$memFreqOpts['Annual']){$memOpts['Annual']='Annual: $'.$_SESSION['masterPrefs']['memCostAnnual'];}
         print dbSelectSetup(array('title'=>'Membership Type','note'=>'','DBcol'=>'memType','selectList'=>$memOpts,'selectOneDef'=>0,'reverseKeyVals'=>0,'selectOneDef'=>1,'trClass'=>'tr_membership','trStyle'=>'background:#f5efe7;','tdStyle'=>'padding-top:10px;padding-bottom:10px;','validate'=>1));
         //added 2-12-25 DBH - need a specified default membership type for free trials and post checkout account setup
         if(!empty(accessData('accountMembershipFreeTrialDays'))&&!empty(accessData('accountMembershipFreeTrialDefault'))&&!empty(accessData('accountCheckPostPurchase'))){ 
            print dbFieldSetup(array('title'=>'Offer Trial Membership','DBcol'=>'memTrial','note'=>'','width'=>35,'trClass'=>'tr_multi_type','trStyle'=>'background:#f5efe7;','tdStyle'=>'padding-top:8px;padding-bottom:8px;',#'suffixHTML'=>' days',
            'notePostInput'=>'enter days here if you wish to include a '.accessData('accountMembershipFreeTrialDefault').' membership free trial with this item','isInt'=>1));
         }
      }
         
      //if checked, this will prevent shipping from being triggered for this multi_type store item
      print dbCheckBoxSetup(array('title'=>'No Physical Items','DBcol'=>'noPhysical','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_multi_type','notePostInput'=>'This multi-item product does not include any physical components','class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;padding-top:8px;padding-bottom:8px;'));
      
      if(!empty($formReqOpts)){
         $fmTitle=$_SESSION['masterPrefs']['itemFormReqOpt']!=1?$_SESSION['masterPrefs']['itemFormReqOpt']:'Form Required';
         print dbSelectSetup(array('title'=>$fmTitle,'note'=>'','DBcol'=>'formReq','selectOneDef'=>1,'selectOneDefTitle'=>'No '.$fmTitle,'alertTitle'=>1,'noBold'=>1,'allowNew'=>0,'selectList'=>$formReqOpts));
      }

		//include any custom processing if requested
		if(@$customProcess && $_SESSION['sitePanels'][$curPanel]['customOptsTop']==1){print customRecordEdit($getData);}

		//put publish options here if showing details in collapsing div
		#if($_SESSION['masterPrefs']['collapseItemDetails']){print $publishOpts;}
		if(!$_SESSION['masterPrefs']['collapseItemDetails']&&!$_SESSION['masterPrefs']['collapseAll']){?><tr><td colspan="2"><div style="width:520px;"></div></td></tr><?php }
		ob_start(); //start output buffer to capture structure for use in collapsable details div ?>
      <input type="hidden" name="type__invType" id="type__invType" value="VARCHAR(50)" />
      <input type="hidden" name="saved__invType" id="saved__invType" value="<?php print $row['invType']; //may be needed during processing for Canada inventory only users ?>" />
		<?php if(!$_SESSION['masterPrefs']['itemMultiOptions']){ //if sub-options are not allowed, set a hidden variable so invType is set to single by default ?>
        	<input type="hidden" name="db__invType" id="db__invType" value="single">
        <?php }else{ # class="tr_physical tr_donation tr_stream" - allow multiple price options for ANY items ?>
            <tr class="<?php if(array_key_exists('custom',$_SESSION['masterPrefs']['availableItemTypes'])){ ?>tr_nocustomtype <?php } 
            if(!$_SESSION['masterPrefs']['itemMultiOptionsAll']){ ?>tr_physical tr_donation tr_multi_type <?php } //2-4-25 SMEI ?>"><td
            class="bodyPlain" align="right" valign="middle" style="white-space:nowrap;">Item Options:</td>
            <td align="left" valign="middle" style="white-space:nowrap;">
                <select name="db__invType" id="db__invType" onchange="invTypeSelectUpdate();">
                    <?php
                    $eTypes=array("single"=>"Single","multiple"=>"Multiple");
                    foreach($eTypes as $k=>$v){print '<option value="'.$k.'"'.($row['invType']==$k?' selected':'').'>'.$v.'</option>';}
                    ?>
                </select>
            </td>
            </tr><!--<tr>
            <td colspan="2"><div style="border-top:1px solid #ccc;height:1px;margin-top:3px;padding-top:3px;"></div></td>
            </tr>-->
        <?php } //close multiOptions available if-statement
		
		if($_SESSION['masterPrefs']['trackInventory']){
			print dbFieldSetup(array('title'=>'Current Inventory','DBcol'=>'inventory','width'=>50,'isInt'=>1,'validate'=>0,'trColor'=>'','trClass'=>'tr_physical tr_donation tr_multi_type tr_single'));
      }
      if($showCanadaInventory){
			print dbFieldSetup(array('title'=>'Canada Inventory','DBcol'=>'invCanada','width'=>50,'isInt'=>1,'validate'=>0,'trColor'=>'','trClass'=>'tr_physical tr_donation tr_multi_type tr_single tr_canadaAdmin'));
			#print dbCheckBoxSetup(array('title'=>'Canada Exempt','DBcol'=>'noCanada','checked'=>0,'notePostInput'=>"This product is never available in Canada"));
      }

		if($_SESSION['masterPrefs']['itemMultiOptions']){ #tr_physical tr_donation tr_multi_type tr_multiple
			print dbFieldSetup(array('title'=>'Option Select Title','DBcol'=>'optsTitle','width'=>150,'validate'=>0,'trColor'=>'','trClass'=>'tr_all tr_multiple','defText'=>$_SESSION['masterPrefs']['itemOptsTitle'],'isHTML'=>1));
			print dbSelectSetup(array('title'=>'Default Option Select','note'=>'','DBcol'=>'defOptSelect','selectList'=>array('First Option'/*,'Last Option'*/,'Random'),'selectOneDef'=>1,'selectOneDefTitle'=>'None','trClass'=>'tr_all tr_multiple'));
			if(!$_SESSION['masterPrefs']['itemMultiOptsNoPriceRangeDisp']){
            print dbCheckBoxSetup(array('title'=>'Show Price Range','DBcol'=>'showPriceRange','noRedTitle'=>1,'checked'=>0,'notePostInput'=>"Show the options price range (if any) as the default price display",'trClass'=>'tr_all tr_multiple')); //9-4-21 DBH
         }
         $route='setup'; $relContTitle='Individual Option Details';  $relContAddTitle="Add Item Option"; $relContSkipDiv=0; $relContTblColCt=3;
		 	include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_options_input.php");
      }
		
		if($_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['inventoryAlert'] && !$_SESSION['masterPrefs']['inventoryAlertGlobalSetup']){
			print dbFieldSetup(array('title'=>'Low Inventory Alert','note'=>'at or below this amt','DBcol'=>'inventoryAlert','width'=>50,'isInt'=>1,'validate'=>0,'trClass'=>'tr_physical'));
		}
		
		if($_SESSION['masterPrefs']['trackInventory'] && $_SESSION['masterPrefs']['inventoryHideLevel'] && !$_SESSION['masterPrefs']['inventoryHideGlobalSetup']){
			print dbFieldSetup(array('title'=>'Hide Remaining&nbsp;<br />Inventory','note'=>'at or below this amt','DBcol'=>'inventoryHideLevel','width'=>50,'isInt'=>1,'validate'=>0,'trClass'=>'tr_physical'));
		}

		if($_SESSION['masterPrefs']['weight']){
			print dbFieldSetup(array('title'=>'Shipping Weight','DBcol'=>'weight','trClass'=>'tr_physical','note'=>'weight in '.$_SESSION['masterPrefs']['weightTitle'],'width'=>50,'isFloat'=>1,
			'validate'=>($_SESSION['masterPrefs']['weightReq'] && $itemTypeOptCt==1 && $_SESSION['masterPrefs']['defaultItemType']=='physical')?1:0)); 
			//ONLY validate weight here if the only item type option is physical, otherwise the weight may be hidden - in this case a special validation will be added in the onSubmitJS code below
		}
		
		#per-item stream access timeline added 7-9-20 for MAS
		print dbFieldSetup(array('title'=>'Stream Access Days','DBcol'=>'streamAccessDays','trClass'=>'tr_stream tr_stream_multi','notePostInput'=>'0 = '.($_SESSION['masterPrefs']['streamAccessDays']?'default ('.$_SESSION['masterPrefs']['streamAccessDays'].' days)':'no expiration'),'width'=>50,'isInt'=>1)); 
		
		print dbFieldSetup(array('title'=>($_SESSION['masterPrefs']['showSalePricing']?'Regular ':'').'Price $','DBcol'=>'price','width'=>50,'isFloat'=>1,'isCurrency'=>$_SESSION['masterPrefs']['wholeDollarOnly']?0:1,'validate'=>1,
		'notePostInput'=>($_SESSION['masterPrefs']['zeroPriceAlert']?'$0 = '.$_SESSION['masterPrefs']['zeroPriceAlert']:''),'trClass'=>'tr_nonmemtype'));
		
		if($_SESSION['masterPrefs']['showSalePricing']){
			print dbFieldSetup(array('title'=>'Sale Price $','DBcol'=>'salePrice','width'=>50,'isFloat'=>1,'isCurrency'=>$_SESSION['masterPrefs']['wholeDollarOnly']?0:1,'validate'=>0,'tdStyle'=>'color:#ff0000;','trClass'=>'tr_nonmemtype'));
			print dbCheckBoxSetup(array('title'=>'Use Sale Price','DBcol'=>'onSale','checked'=>0,'tdStyle'=>'color:#ff0000;','trClass'=>'tr_nonmemtype'));
			if($showSaleCatOnlyOpt){print dbCheckBoxSetup(array('title'=>'ONLY Show In&nbsp;<br />'./*str_replace('Area','Category',*/$showSaleCatOnlyTitle/*)*/,'DBcol'=>'saleCatOnly','checked'=>0,'tdStyle'=>'color:#ff0000;','trClass'=>'tr_nonmemtype'));}
		}

      if($showCanadaPricing){
         print dbFieldSetup(array('title'=>'Canada '.($_SESSION['masterPrefs']['showSalePricing']?'Reg ':'').'Price $','DBcol'=>'priceCA','width'=>50,'isFloat'=>1,'isCurrency'=>$_SESSION['masterPrefs']['wholeDollarOnly']?0:1,'validate'=>1,
         'notePostInput'=>($_SESSION['masterPrefs']['zeroPriceAlert']?'$0 = '.$_SESSION['masterPrefs']['zeroPriceAlert']:''),'class'=>'barBlueColor','trClass'=>'tr_canadaAdmin tr_nonmemtype'));
         
         if($_SESSION['masterPrefs']['showSalePricing']){
            print dbFieldSetup(array('title'=>'Canada Sale Price $','DBcol'=>'salePriceCA','width'=>50,'isFloat'=>1,'isCurrency'=>$_SESSION['masterPrefs']['wholeDollarOnly']?0:1,'validate'=>0,'tdStyle'=>'color:#ff0000;','class'=>'barBlueColor','trClass'=>'tr_canadaAdmin tr_nonmemtype'));
            print dbCheckBoxSetup(array('title'=>'Canada Use Sale Price','DBcol'=>'onSaleCA','checked'=>0,'tdStyle'=>'color:#ff0000;','class'=>'barBlueColor','trClass'=>'tr_canadaAdmin tr_nonmemtype'));
         }
      }
      
      if($_SESSION['masterPrefs']['perItemShipPrice']){
			print dbFieldSetup(array('title'=>'Ship Price $','DBcol'=>'shipPrice','width'=>50,'isFloat'=>1,'isCurrency'=>$_SESSION['masterPrefs']['wholeDollarOnly']?0:1,'validate'=>0,'trClass'=>'tr_physical'));
		}
		
		if($_SESSION['masterPrefs']['itemTextInputOption']){
			print dbCheckBoxSetup(array('title'=>'User Note Input','DBcol'=>'noteInput','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_donation tr_physical tr_nonmemtype','onchange'=>'toggleNoteTitle();'/*,'class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;'*/));
			print dbTextAreaSetup(array('title'=>'Note Input Title','DBcol'=>'noteTitle','note'=>'','width'=>250,'rows'=>2,'isHTML'=>1,'trStyle'=>$row['noteInput']?'':'display:none;','trClass'=>'tr_nonmemtype')); 
		}

		if(!$_SESSION['masterPrefs']['qtyFixed']&&!$_SESSION['masterPrefs']['qtyFixedOptHide']){ //added 11-20-20 for BLC
			print dbCheckBoxSetup(array('title'=>'Single Qty Only','DBcol'=>'qtyFixed','checked'=>0,'trClass'=>'tr_physical tr_donation','notePostInput'=>'Customer cannot raise quantity higher than one'));
		}

		if($_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals']){ //added 3-6-23 for DBH
			print dbCheckBoxSetup(array('title'=>'Offer Auto Reorder','DBcol'=>'autoReorder','checked'=>0,'trClass'=>'tr_physical','notePostInput'=>'','onclick'=>'toggleReorder(0);'));
			print dbCheckBoxSetup(array('title'=>'Always Process <br />Auto Reorders','DBcol'=>'autoReorderAlways','checked'=>0/*,'trClass'=>'tr_physical'*/,'trStyle'=>empty($row['autoReorder'])?'display:none;':'',
         'tdVert'=>'middle','notePostInput'=>'Process regardless of item inventory or publish settings'));
		}

		/* THIS IS ALL NOW CONTROLLED VIA THE BULK DISCOUNTS CONTROL PANEL
		if($_SESSION['masterPrefs']['bulkCostDiscounts'] || $_SESSION['masterPrefs']['bulkShipDiscounts']){
			print dbCheckBoxSetup(array('title'=>'Bulk Discount Eligible','DBcol'=>'bulkDiscount','checked'=>0));
		}*/
		
		if($_SESSION['masterPrefs']['offerPickup']){print dbCheckBoxSetup(array('title'=>'Store Pick-Up Only','DBcol'=>'pickupOnly','checked'=>0,'trClass'=>'tr_physical'));}
		if(!$_SESSION['masterPrefs']['noShippingOpts'] && !$_SESSION['masterPrefs']['noShip']){
			if($_SESSION['masterPrefs']['freeShip']){
				print dbCheckBoxSetup(array('title'=>'Offer Free Shipping','DBcol'=>'freeShip','checked'=>0,'trClass'=>'tr_physical'));
				print dbCheckBoxSetup(array('title'=>'Free Ship Exempt','DBcol'=>'noFreeShip','checked'=>0,'trClass'=>'tr_physical','class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;'));
			}
			if(!$_SESSION['masterPrefs']['contiguousOnlyShipping'] && $_SESSION['masterPrefs']['contiguousOnlyShipOpt']){
				print dbCheckBoxSetup(array('title'=>'Alaska &amp; Hawaii <br />Shipping Exempt:','DBcol'=>'noShipAlaskaHawaii','checked'=>0,'trClass'=>'tr_physical','class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;'));
			}
			if(($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['canadaShippingExcludeOpt']){
				print dbCheckBoxSetup(array('title'=>'Canada Ship Exempt','DBcol'=>'noShipCanada','checked'=>$_SESSION['masterPrefs']['canadaShippingExcludeDef']?1:0,'trClass'=>'tr_physical','class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;'));
			}
			if(($_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['globalShippingExcludeOpt']){
				print dbCheckBoxSetup(array('title'=>'Global Ship Exempt','DBcol'=>'noShipGlobal','checked'=>0,'trClass'=>'tr_physical','class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;'));
			}
			if($_SESSION['masterPrefs']['alternateShipping']){ //setup for zubaz skateboards - 11/27/17
				print dbCheckBoxSetup(array('title'=>'Alternate Shipping','note'=>'item ships separately','DBcol'=>'altShipItem','checked'=>0,'trClass'=>'tr_physical','class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;'));
			}
		}
		
		if(!$_SESSION['masterPrefs']['noSalesTaxOpts']){print dbCheckBoxSetup(array('title'=>'Sales Tax Exempt','DBcol'=>'noSalesTax','checked'=>$_SESSION['masterPrefs']['salesTaxExemptDef']?1:0,'class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;','trClass'=>'tr_nonmemtype'));}
		if($_SESSION['masterPrefs']['promosActive']){print dbCheckBoxSetup(array('title'=>'Promo Code Exempt','DBcol'=>'noPromo','checked'=>0,'class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;','trClass'=>'tr_nonmemtype'));}
		if($_SESSION['masterPrefs']['bulkCostDiscounts'] || $_SESSION['masterPrefs']['bulkShipDiscounts']){print dbCheckBoxSetup(array('title'=>'Bulk Discount Exempt','DBcol'=>'noBulk','checked'=>0,'class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;','trClass'=>'tr_nonmemtype'));}
		
		if(accessData('accountMemberships') && accessData('accountMembershipStoreDiscounts')){
			print dbCheckBoxSetup(array('title'=>'Member Discount Exempt','DBcol'=>'noMemDiscount','checked'=>0,'class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;','trClass'=>'tr_nonmemtype'));
		}
		if(accessData('accountMemberships') && accessData('accountMembershipStreams')){
			print dbCheckBoxSetup(array('title'=>'Member Free Stream Exempt','DBcol'=>'nonFreeStream','tdVert'=>'middle','checked'=>0,'trClass'=>'tr_stream tr_stream_multi tr_nonmemtype','class'=>'bodyPlainBlue','trStyle'=>'background:#f5efe7;'));
		}
		
		if($_SESSION['masterPrefs']['presetCats']['web']){print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">Web Only Item</span>:','DBcol'=>'webOnly','checked'=>0,'trClass'=>'tr_nonmemtype'));}
		if($_SESSION['masterPrefs']['presetCats']['featured']){print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">Featured Item</span>:','DBcol'=>'featured','checked'=>0));}
		if($_SESSION['masterPrefs']['mainFeature']){print dbCheckBoxSetup(array('title'=>'Main Feature','DBcol'=>'main_feature','checked'=>0));}
		if($_SESSION['masterPrefs']['presetCats']['clearance']){print dbCheckBoxSetup(array('title'=>'<span style="color:#990000;">Clearance Item</span>:','DBcol'=>'clearance','checked'=>0,'trClass'=>'tr_nonmemtype'));}
		
		if($_SESSION['masterPrefs']['presetCats']['new']){
			print dbDatePickerSetup(array('title'=>'Show As New Until','note'=>'','DBcol'=>'newUntil','validate'=>0,'hideReset'=>0,'showDef'=>0));
		}
		#if($_SESSION['masterPrefs']['showBackordered']){print dbCheckBoxSetup(array('title'=>'Backordered','DBcol'=>'backordered','checked'=>0,'class'=>'bodyPlainBlue'));}
		if($_SESSION['masterPrefs']['showBackordered']){
			print dbDatePickerSetup(array('title'=>'Backordered Until','note'=>'','DBcol'=>'backorderedUntil','validate'=>0,'hideReset'=>0,'showDef'=>0,'class'=>'bodyPlainBlue','trClass'=>'tr_physical tr_nonmemtype'));
		}
		if($_SESSION['masterPrefs']['usrAcctReqForViewing']){print dbCheckBoxSetup(array('title'=>'User Acct&nbsp;<br />Req to View','DBcol'=>'userAcctReq','checked'=>0,'class'=>'bodyPlainBlue'));}
		#elseif($_SESSION['masterPrefs']['usrAcctReqForPricing']){print dbCheckBoxSetup(array('title'=>'User Acct&nbsp;<br />Req for Pricing','DBcol'=>'userAcctReq','checked'=>0,'class'=>'bodyPlainBlue'));}
		#elseif($_SESSION['masterPrefs']['usrAcctReqForPurchase']){print dbCheckBoxSetup(array('title'=>'User Acct&nbsp;<br />Req to Purchase','DBcol'=>'userAcctReq','checked'=>0,'class'=>'bodyPlainBlue'));}
		if($_SESSION['masterPrefs']['memAcctReqForViewing']){print dbCheckBoxSetup(array('title'=>'Membership Acct&nbsp;<br />Req to View','DBcol'=>'memAcctReq','checked'=>0,'class'=>'bodyPlainBlue','trClass'=>'tr_nonmemtype'));}
		#elseif($_SESSION['masterPrefs']['memAcctReqForPricing']){print dbCheckBoxSetup(array('title'=>'Membership Acct&nbsp;<br />Req for Pricing','DBcol'=>'memAcctReq','checked'=>0,'class'=>'bodyPlainBlue'));}
		elseif($_SESSION['masterPrefs']['memAcctReqForPurchase']){print dbCheckBoxSetup(array('title'=>'Membership Acct&nbsp;<br />Req to Purchase','DBcol'=>'memAcctReq','checked'=>0,'class'=>'bodyPlainBlue','trClass'=>'tr_nonmemtype'));}
		
		if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['relatedItemsIncludeExclude']){
        	#$estoreAssocTitle="Products"; require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_associate_items.php"); 
			#print dbFieldSetup(array('title'=>'Item Always Related','note'=>'comma separated item #s','DBcol'=>'related_include','width'=>$editorWidth,'uniqueCheck'=>0,'validate'=>0));
			#print dbFieldSetup(array('title'=>'Item Never Related','note'=>'comma separated item #s','DBcol'=>'related_exclude','width'=>$editorWidth,'uniqueCheck'=>0,'validate'=>0));
			print dbTextAreaSetup(array('title'=>'Items Always Related','note'=>'comma separated <br />item numbers','DBcol'=>'related_include','width'=>intval($editorWidth/2),'rows'=>3));
			print dbTextAreaSetup(array('title'=>'Items Never Related','note'=>'comma separated <br />item numbers','DBcol'=>'related_exclude','width'=>intval($editorWidth/2),'rows'=>3));
         if(!empty($_SESSION['masterPrefs']['relatedItemsCart']) && !empty($_SESSION['masterPrefs']['relatedItemsCartSpecific'])){//6-23-24 HODAG - add cart specific related items if required
            print dbTextAreaSetup(array('title'=>'Checkout Upsell Items','note'=>'comma separated <br />item numbers','DBcol'=>'related_checkout','width'=>intval($editorWidth/2),'rows'=>3));
         }
		}
		
		//include any custom processing if requested
		if(@$customProcess && !$_SESSION['sitePanels'][$curPanel]['customOptsTop']){print customRecordEdit($getData);}
		
		$HTMLinput=ob_get_clean();
		
		print !$_SESSION['masterPrefs']['collapseItemDetails']&&!$_SESSION['masterPrefs']['collapseAll']?$HTMLinput:dbInputGroupSetup(array('title'=>'ITEM COST / OPTIONS','closed'=>1,'groupToggle'=>1,'html'=>$HTMLinput));
		
      if(!$_SESSION['masterPrefs']['collapseAll']){print $publishOpts;}
		$returnData.= ob_get_clean();
		//lastly, update visibility of the item inventory options and item type option table rows (inventory inputs will be updated as needed if the itemType is physical)
		ob_start(); ?>
		<!--item type and inventory type selection processing-->
		<script type="text/javascript">
         function toggleReorder(arReset){
            if(arReset==1){
               $("#db__autoReorder").prop('checked',false);
               $("#db__autoReorderAlways").prop('checked',false);
            }
            arLive=$("#db__autoReorder").prop('checked');
            $("#tr_autoReorderAlways").css('display',arLive?'table-row':'none');
         }
			function toggleNoteTitle(){
				$("#tr_noteTitle").css('display',$("#db__noteInput").prop('checked')?'':'none');
			}
			function itemTypeSelectUpdate(skipSizeCk){ 
				itmTp=$("#db__itemType").val(); 
            $(".tr_nonmemtype").css('display',(itmTp=='membership'?'none':''));
            $(".tr_nocustomtype").css('display',(itmTp=='custom'?'none':''));

				ckAll=new Array('<?php print implode("','",array_keys($_SESSION['masterPrefs']['definedItemTypes'])); ?>');
				ckLive=new Array('<?php print implode("','",array_keys($_SESSION['masterPrefs']['availableItemTypes'])); ?>');
				//for(i=0;i<=ck.length;i++){$(".tr_"+ck[i]).css('display',(ck[i]==itmTp?'':'none'));} //not indicating a state will result in default display -> table-row for standards compliant, block for IE
				for(i=0;i<ckAll.length;i++){//console.log('check '+".tr_"+ckAll[i]);
					$(".tr_"+ckAll[i]).each(function(){//console.log(itmTp+' - '+$(this).hasClass("tr_"+itmTp));
                  trDisp=$(this).hasClass("tr_"+itmTp)||(itmTp=='multi_type'&&ckLive.indexOf(ckAll[i])!=-1&&!$(this).hasClass("tr_membership"))?'':'none';
						$(this).css('display',trDisp);
					});
				}
            if($("#db__googleFeedShow").length>0){
               toggleGoogleFeedShow();
            }
            if($("#db__autoReorder").length>0){toggleReorder(itmTp!='physical'?1:0);}
				<?php if($_SESSION['masterPrefs']['itemMultiOptions']){ //if we are now showing a physical item, also update the inventory type input display
               if(!$_SESSION['masterPrefs']['itemMultiOptionsAll']){print "if(itmTp=='physical'||itmTp=='donation'||itmTp=='multi_type'){";}
               print "invTypeSelectUpdate(1);";
               if(!$_SESSION['masterPrefs']['itemMultiOptionsAll']){print "}";}
               print " if(typeof checkMultiOptCols==='function'){checkMultiOptCols();}"; //possibly update multi-inventory columns - 2-4-25 SMEI
            } ?>
				if(skipSizeCk!=1){opener.checkPopSize();}
			}
			function invTypeSelectUpdate(skipSizeCk){//console.log('invTypeSelectUpdate');
				itmTp=$("#db__itemType").val();
				invTp=$("#db__invType").val(); ck=new Array('single','multiple');
				for(i=0;i<=ck.length;i++){
					$(".tr_"+ck[i]).each(function(){
						$(this).css('display',($(this).hasClass("tr_"+invTp)&&($(this).hasClass("tr_"+itmTp)||$(this).hasClass("tr_all"))?'':'none'));
					});
				}
				if(skipSizeCk!=1){opener.checkPopSize();}
			}
         function toggleGoogleFeedShow(){
				itmTp=$("#db__itemType").val(); 
            allowGF=itmTp!='donation'?1:0;//itmTp=='' || itmTp=='physical' || itmTp=='multi_type'?1:0; //7-30-26 - DBH - TEST allowing ALL store item types in the feed, EXCEPT donation
            $("#tr_googleFeedShow").css('display',allowGF?'table-row':'none');
            if(!allowGF){$("#db__googleFeedShow").prop('checked',false);} //ONLY using Google feed inputs for physical or multi-type items
            dsp=$("#db__googleFeedShow").prop('checked')?1:0;
            $(".googleFeedInputs").css('display',dsp?'table-row':'none');
         }
			//do initial item option visibility setup
        	itemTypeSelectUpdate(1);
         <?php if($canadaAdmin){//update display for Canada admin access ?>  
            $("#modifyTable > tbody > tr:not(.modifySetupTR)").each(function(){
               $(this).css('display',$(this).css('display')!='none'&&$(this).hasClass('tr_canadaAdmin')?'table-row':'none');
            });
         <?php } ?>
      </script>
		<?php $returnData.= ob_get_clean();
	break;


	case 'validation':
		//first grab whatever validations have been set to this point
		$returnData=$GLOBALS['validations'];
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	
	case 'process':
		$processOK=1;$showMsg="";
		//REMEMBER to retrieve any needed variables  out of the $GLOBALS['someVarName'] list, and declare any new variables as $GLOBALS['newVarName']
		/*START CUSTOM CODE*/

      //IF this is a Canada Admin user, make sure Canada inventory & price values are updated - AND ELIMINATE ALL OTHER POSSIBLE UPDATES
      if($canadaAdmin){ #error_log('old invtype: '.$GLOBALS['saved__invType']);
         if($GLOBALS['saved__invType']=='multiple'){
            $route='process'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_options_input.php");
         }
         if($_SESSION['masterPrefs']['showSalePricing'] && $showCanadaPricing){dbCheckboxProcess(array('onSaleCA'));}
         foreach($GLOBALS as $gk => $gd){
            if($gk!='db__invCanada'&&$gk!='db__invArray'&&$gk!='db__priceCA'&&$gk!='db__salePriceCA'&&$gk!='db__onSaleCA'&&strpos($gk,'db__')!==false){unset($GLOBALS[$gk]);}
         }
         return array($processOK,$showMsg);
      }

		//include any custom processing if requested - keep this here as the FIRST process item in case any custom processing is needed for values below
		if(@$customProcess){customRecordEdit($getData);}	

		if($GLOBALS['db__itemType']!='multi_type'){ //dont update ANY of this if the current item is multi type
			$GLOBALS['db__noPhysical']=0; //the noPhysical value ONLY pertains to multi_type items
			if($GLOBALS['db__itemType']!='physical'){ //reset values that only pertain to physical items if this item is not physical
				$GLOBALS['db__weight']='';
				if($GLOBALS['db__itemType']!='donation'){
					if(!$_SESSION['masterPrefs']['itemMultiOptionsAll']){$GLOBALS['db__invType']='single';} //DONT reset invType if allowing multi-inv for every item type - 2-4-25 SMEI
					if($_SESSION['masterPrefs']['trackInventory']){
                  $GLOBALS['db__inventory']='';
                  $GLOBALS['db__inventoryAlert']='';
                  $GLOBALS['db__inventoryHideLevel']='';
               }
            }
			}
			if($GLOBALS['db__itemType']!='download'){
				$GLOBALS['libfile_file__remove']=1;
				$GLOBALS['db__libfile_file']='';
			}
			if($GLOBALS['db__itemType']!='download_multi' && $multiFile){$GLOBALS['db__multiFiles']='';}
			if($GLOBALS['db__itemType']!='stream_multi' && $multiStream){$GLOBALS['db__multiFiles']='';}
		}
		//process possible file inputs for multi download and multi type items
		if($GLOBALS['db__itemType']=='download_multi'||$GLOBALS['db__itemType']=='stream_multi'||$GLOBALS['db__itemType']=='multi_type'){
			if($GLOBALS['db__itemType']=='download_multi'){$GLOBALS['db__itemType']='download';} //only update itemType for multi download, not multi type products
			if($GLOBALS['db__itemType']=='stream_multi'){$GLOBALS['db__itemType']='stream';} //only update itemType for multi stream, not multi type products
			if($multiFile){
				$route='process'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_multifile_input.php"); //process remote products
				if($GLOBALS['db__multiFiles']=='a:0:{}'){$GLOBALS['db__multiFiles']='';} //dont keep an empty multiFiles array - could happen in multi_type items
			}
			if($multiStream){
				$route='process'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_multistream_input.php"); //process remote products
				if($GLOBALS['db__multiFiles']=='a:0:{}'){$GLOBALS['db__multiFiles']='';} //dont keep an empty multiFiles array - could happen in multi_type items
			}
		}

		//process HTML editors
		if($_SESSION['masterPrefs']['itemDescHTML']){
			dbHTMLprocess(array('description'));
			if($_SESSION['masterPrefs']['productSpecs']){dbHTMLprocess(array('specs'));}
			if($_SESSION['masterPrefs']['productFeatures']){dbHTMLprocess(array('features'));}
		}
		
		//make SURE there is always an itemNum value so scripts checking for item numbers will not fail
		$GLOBALS['db__itemNum']=$GLOBALS['db__itemNum']?trim($GLOBALS['db__itemNum']):time();
		//if($GLOBALS['db__itemNum']){$GLOBALS['db__itemNum']=alphaNumOnly($GLOBALS['db__itemNum']);}
		//if($GLOBALS['db__itemNum']){$GLOBALS['db__itemNum']=alphaNumOnly($GLOBALS['db__itemNum'],"\/\:\.\-\_");}
		#if($GLOBALS['db__itemNum']){$GLOBALS['db__itemNum']=trim($GLOBALS['db__itemNum']);}
		
		if(!$GLOBALS['db__optsTitle']){$GLOBALS['db__optsTitle']=$_SESSION['masterPrefs']['itemOptsTitle'];}
		
		switch($GLOBALS['db__invType']){
			case 'single': unset($GLOBALS['db__invArray']); break; //make sure invArray is completely empty for single option items
			case 'multiple': //make sure the options are formatted correctly and then update the total inventory
				$route='process'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_options_input.php");
			break;
		}
		
		//process tags to make sure the string is standardized
		if($_SESSION['masterPrefs']['relatedItems'] && !$_SESSION['masterPrefs']['hideTagsInput']){dbTagsProcess('tags');}
		
		//process include and exclude itemNum lists to make sure the string is standardized
		if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['relatedItemsIncludeExclude']){
			dbTagsProcess('related_include',1);
			dbTagsProcess('related_exclude',1);
		}
		
		//process subcats
		if($subCats){
			if($subCatGroups){
				if($multiSubCats){
					//multiple subcat groups processing is handled in the "onSubmitJS" section below
					$ckBoxes[]='showOutsideSubcats';
				}else{
					foreach($subCatGroups as $k=>$subCatGroup){
						dbSelectProcess(array('DBcol'=>'subcat_'.$subCatGroup['id']));
					}
				}
			}elseif($multiSubCats){dbTagsProcess('subcategory');}
			else{dbSelectProcess(array('DBcol'=>'subcategory'));}
		}

      if(accessData('googleShopXML')){
         dbSelectProcess(array('DBcol'=>'googleCatCode'));
      }

      if($_SESSION['masterPrefs']['itemAlertCallout']){
         dbSelectProcess(array('DBcol'=>'itemAlertTxt'));
      }
		
		//process the date variables
		if($_SESSION['masterPrefs']['presetCats']['new']){dbDatePickerProcess(array('DBcol'=>'newUntil'));}
		if($_SESSION['masterPrefs']['showBackordered']){dbDatePickerProcess(array('DBcol'=>'backorderedUntil'));}
		
		#evaluate main feature checkbox - if checked, reset any other column that may be have main_feature==1 - THIS WONT WORK FOR PANEL BASED MAIN FEATURE UPDATING, SO SKIP
		#if($GLOBALS['db__main_feature']){$mfRes=processDB('query',"UPDATE `".$curPanel."` SET `main_feature`='0' WHERE `main_feature`='1'");}
		
		//process checkboxes
		$ckBoxes=array('approved','noPhysical'); //setup ckBoxes array which will be populated below and processed at bottom

      if(accessData('googleShopFeedToggle')){$ckBoxes[]='googleFeedShow';}

      //only allow auto reorder option if allowed by setup AND this is a physical item - added 3-6-23 for DBH
      if($_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals']){
			if($GLOBALS['db__itemType']!='physical'){$GLOBALS['db__autoReorder']=0;}
         else{$ckBoxes[]='autoReorder';$ckBoxes[]='autoReorderAlways';}
		}
		
		if($_SESSION['masterPrefs']['itemMultiOptions']){$ckBoxes[]='showPriceRange';}
		if($_SESSION['masterPrefs']['alternateShipping']){$ckBoxes[]='altShipItem';}
		if($_SESSION['masterPrefs']['showSalePricing']){$ckBoxes[]='onSale';}
		if($_SESSION['masterPrefs']['showSalePricing'] && $showCanadaPricing){$ckBoxes[]='onSaleCA';}
		if($_SESSION['masterPrefs']['freeShip']){$ckBoxes[]='noFreeShip';}
		if($_SESSION['masterPrefs']['presetCats']['web']){$ckBoxes[]='webOnly';}
		if($_SESSION['masterPrefs']['presetCats']['featured']){$ckBoxes[]='featured';}
		if($_SESSION['masterPrefs']['mainFeature']){$ckBoxes[]='main_feature';}
		if($_SESSION['masterPrefs']['presetCats']['clearance']){$ckBoxes[]='clearance';}
		if($_SESSION['masterPrefs']['promosActive']){$ckBoxes[]='noPromo';}
		if($_SESSION['masterPrefs']['bulkCostDiscounts'] || $_SESSION['masterPrefs']['bulkShipDiscounts']){$ckBoxes[]='noBulk';}
		if(!$_SESSION['masterPrefs']['noSalesTaxOpts']){$ckBoxes[]='noSalesTax';}
		#if($_SESSION['masterPrefs']['bulkCostDiscounts'] || $_SESSION['masterPrefs']['bulkShipDiscounts']){$ckBoxes[]='bulkDiscount';} # HANDLED IN THE BULK DISCOUNT CONTROL PANEL NOW
		if(!$_SESSION['masterPrefs']['noShippingOpts'] && !$_SESSION['masterPrefs']['noShip'] && $_SESSION['masterPrefs']['freeShip']){
			$ckBoxes[]='freeShip';
			$ckBoxes[]='noFreeShip';
		}
		if(($_SESSION['masterPrefs']['canadaShipping'] || $_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['canadaShippingExcludeOpt']){$ckBoxes[]='noShipCanada';}
		if(($_SESSION['masterPrefs']['globalShipping']) && $_SESSION['masterPrefs']['globalShippingExcludeOpt']){$ckBoxes[]='noShipGlobal';}
		if($_SESSION['masterPrefs']['offerPickup']){$ckBoxes[]='pickupOnly';}
		if($showInStoreOpt){$ckBoxes[]='storeShow';}else{$GLOBALS['db__storeShow']=1;} //if not showing storeShow checkbox, ALWAYS make it 1
		if($showSoldOutOpt){$ckBoxes[]='soldOut';}
		if($showOutOfStockOpt){$ckBoxes[]='outOfStock';}

		#if($_SESSION['masterPrefs']['showBackordered']){$ckBoxes[]='backordered';}
		
		if($_SESSION['masterPrefs']['usrAcctReqForViewing']){$ckBoxes[]='userAcctReq';}
		#elseif($_SESSION['masterPrefs']['usrAcctReqForPricing']){$ckBoxes[]='userAcctReq';}
		#elseif($_SESSION['masterPrefs']['usrAcctReqForPurchase']){$ckBoxes[]='userAcctReq';}
		if($_SESSION['masterPrefs']['memAcctReqForViewing']){$ckBoxes[]='memAcctReq';}
		#elseif($_SESSION['masterPrefs']['memAcctReqForPricing']){$ckBoxes[]='memAcctReq';}
		elseif($_SESSION['masterPrefs']['memAcctReqForPurchase']){$ckBoxes[]='memAcctReq';}
		
		if($showSaleCatOnlyOpt){$ckBoxes[]='saleCatOnly';}
		
		if(accessData('accountMembershipStreams')){$ckBoxes[]='nonFreeStream';}
		
		if(accessData('accountMemberships') && accessData('accountMembershipStoreDiscounts')){$ckBoxes[]='noMemDiscount';}
		
		if(!$_SESSION['masterPrefs']['noShippingOpts'] && !$_SESSION['masterPrefs']['noShip'] && !$_SESSION['masterPrefs']['contiguousOnlyShipping'] && $_SESSION['masterPrefs']['contiguousOnlyShipOpt']){$ckBoxes[]='noShipAlaskaHawaii';}
		
		if($_SESSION['masterPrefs']['itemTextInputOption']){$ckBoxes[]='noteInput';}

		if(!$_SESSION['masterPrefs']['qtyFixed']){$ckBoxes[]='qtyFixed';}

      #if($showCanadaInventory){$ckBoxes[]='noCanada';}
		
		dbCheckboxProcess($ckBoxes);
		
		//if this item was marked as on sale, but there is no sale price, alert the user
		if($GLOBALS['db__onSale']&&!$GLOBALS['db__salePrice']>0){
			$returnData=array(0,'<span class="bodyBoldWarning">You must enter a sale price for this item to be on sale.</span>'); break;
		}
		
		//process HTML editors
	 	#dbHTMLprocess(array('description'));
		
		//save direct lookup URL - in some cases the user may be allowed to directly modify the lookupURL, so include it if it already exists from an input above
		generateLookupURL(0,0,'/estore/all/','',($GLOBALS['db__lookupURL']?$GLOBALS['db__lookupURL']:''));
		
		//process category if applicable
		if(@$categorized){dbCategoryProcess($categorized);}					
		
		//process file uploads - create an array of sub-arrays with file upload instructions
		$uploadList=array();
      if($_SESSION['masterPrefs']['productPDF']){
         $uploadList[]=array('DBcol'=>'libfile_pdf','allowedExt'=>'pdf','overwriteOK'=>0,'uploadFolder'=>'estore_prod_data');
      }
		if($_SESSION['masterPrefs']['separateOverviewImg']||$_SESSION['masterPrefs']['singleImageOnly']){
			$uploadList[]=array('DBcol'=>'myimg_main','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>'estore_images');
		}
		if($_SESSION['masterPrefs']['productLabel']){
			$uploadList[]=array('DBcol'=>'myimg_label','allowedExt'=>$_SESSION['mediaDef']['imageFormats'],'overwriteOK'=>0,'uploadFolder'=>'estore_images');
		}
		#$uploadList[]=array('DBcol'=>'libfile_file','allowedExt'=>$_SESSION['mediaDef']['compressedFormats'],'overwriteOK'=>1,'uploadFolder'=>'estore_files');
		$uploadList[]=array('DBcol'=>'libfile_file','allowedExt'=>$_SESSION['mediaDef']['allFormats'],'overwriteOK'=>1,'uploadFolder'=>'estore_files');
		$uploadList[]=array('DBcol'=>'libfile_media','allowedExt'=>$_SESSION['mediaDef']['mediaFormats'],'overwriteOK'=>1,'uploadFolder'=>'estore_media');
		
		//if zero is returned, there was some error and showMsg will have been updated by the dbImageProcess function
		$processOK=dbFileProcessSetup($uploadList);
			
		//process gallery images - populate the myimg_main value from the gallery if a separate overview image input is not in use
		//NOTE that if this is a single image only store, this processing does not happen
		if(!$_SESSION['masterPrefs']['singleImageOnly']){
			$processRes=galleryProcess('estore_images'); if($processRes!=1){$processOK=0; $showMsg=$processRes[1];}
			if(!$_SESSION['masterPrefs']['separateOverviewImg'] || !$GLOBALS['db__myimg_main']){
				$GLOBALS['db__myimg_main']=""; $gallery=unserialize($GLOBALS['db__galleryData'],['allowed_classes'=>false]);
				foreach($gallery as $item){if(@$item['image']){
					$GLOBALS['db__myimg_main']=$item['image']; break;
				}}
			}
		}
		
		//setup db type template for asset image column - if an image is available, create the asset image if needed
		$GLOBALS['type__myimg_play']='VARCHAR(255)';
		$GLOBALS['db__myimg_play']=generateAssetImg($GLOBALS['db__myimg_main'],'','none');
		
		//include any custom processing if requested - RUN THIS LAST in case it 
		if(@$customProcess){customRecordEdit($getData.'Last');}	
			
		/*END CUSTOM CODE*/
		//return processOK = zero if an error occured and the update should be aborted, also return any alert message text
		//return array(processOK (0 or 1), string showMsg))
		$returnData=array($processOK,$showMsg);
	break; 
	
	case "postProcess":
      if($canadaAdmin){return;} //HODAG no further processing for Canada inventory only users
		//update record display ordering
		dispOrderProcess(array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){customRecordEdit($getData);}
	break;
	
	case "onSubmitJS":
      if($canadaAdmin){return;} //HODAG no further processing for Canada inventory only users
		global $onSubmitJS; 
		if(@$onSubmitJS){$returnData.=$onSubmitJS;}//add any previously generated $onSubmitJS code
		//validate weight if requested, and not prohibited by other options - when ONLY allowing physical products, the validation will be handled in the weight input above
		if($_SESSION['masterPrefs']['weight'] && $_SESSION['masterPrefs']['weightReq'] && $itemTypeOptCt>1 && array_key_exists('physical',$_SESSION['masterPrefs']['availableItemTypes'])){ ob_start(); ?>
			if($("#db__itemType").val()=='physical' && (isNaN(parseFloat($("#db__weight").val())) || parseFloat($("#db__weight").val())==0)){alert("A shipping weight is required to continue");$("#db__weight").val('').focus();return false;}
		<?php $returnData.=ob_get_clean(); }
		$assocProc=array();
		#if($_SESSION['masterPrefs']['relatedItems']){$assocProc[]='assocItems';} //process assoc items
		if($multiCats){$assocProc[]='category';} //process assoc categories
		if($secondaryCats){$assocProc[]='addlCats';} //process secondary category associations
		if($subCats && $subCatGroups && $multiSubCats){$assocProc[]='subcategory';} //process multiple subcategory associations - MAS 3-5-21
		if($assocProc){$returnData.=assocProcess($assocProc);} //process any associations if needed
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordEdit($getData);}
	break;
	
	//HTML editor options
	#case 'HTMLeditorH': return $_SESSION['masterPrefs']['productSpecs']||$_SESSION['masterPrefs']['productFeatures']?($_SESSION['masterPrefs']['productSpecs']&&$_SESSION['masterPrefs']['productFeatures']?250:320):320; break;
	case 'HTMLeditorH': return $_SESSION['sitePanels'][$curPanel]['customEditorH']?$_SESSION['sitePanels'][$curPanel]['customEditorH']:320; break;
	case 'HTMLeditorW': return $_SESSION['masterPrefs']['itemHtmlEditorWidth']; break;
	#case 'HTMLeditorCSS': return "/_css/input.css"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,justifyleft,justifycenter,justifyright,justifyfull,|,styleselect,formatselect"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,strikethrough,|,forecolor,backcolor,|,bullist,numlist,|,outdent,indent,|,link,unlink"; break;
	#case 'HTMLeditorBtns2':return "cut,copy,paste,pastetext,pasteword,|,undo,redo,|,removeformat,cleanup,codemirror"; break;
	#case 'HTMLeditorBtns1':return "bold,italic,underline,|,forecolor,backcolor,|,styleselect"; break;
	#case 'HTMLeditorBtns2':return "bullist,numlist,link,unlink,|,undo,redo,|,removeformat,cleanup,codemirror"; break;
	case 'HTMLeditorBtns1':return "bold,italic,underline,hr,|,forecolor,backcolor,|,link,unlink,|,bullist,numlist,|,styleselect,formatselect,|,pastetext,undo,redo,|,codemirror"; break;
	case 'HTMLeditorBtns2':return "none"; break;
	case 'HTMLeditorBtns3':return "none"; break;
	case 'HTMLeditorPlugins':return "safari,style,table,save,advhr,advlink,preview,media,searchreplace,contextmenu,paste,noneditable,nonbreaking,codeprotect,emotions,codemirror"; break;
	
	}
	//return whatever data was created
	return $returnData;
	
}

#-----------------------------------------------------------#
#------------ FUNCTIONS FOR RECORD SET DISPLAY -------------#
#-----------------------------------------------------------#

//function for adminPanels display
function recordsDisplay($getData){ $returnData='';
	global $curPanel, $row, $showRows, $filterString, $showDispOrder, $categorized, $multiCats, $subCatGroups, $subCats, $multiSubCats, $nonCatDispOrder, $customProcess; //standard globals
	global $showInStoreOpt, $itemTypeOptCt, $showSaleCatOnlyOpt, $showSaleCatOnlyTitle, $showSaleCatPerOpt, $secondaryCats, $showSoldOutOpt, $showOutOfStockOpt, 
   $itemUploadOpts, $multiFile, $multiStream, $showCanadaInventory, $canadaAdmin, $showCanadaPricing, $formReqOpts, $catSelectTitle, $subcatSelectTitle; //panel globals
	switch($getData){
	
	case 'update':
	break;
	
	case 'title':
		//show applicable panel title controls & info
		ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_title_controls.php');$returnData.=ob_get_clean();
		//include any custom processing if requested
		if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
	break;
	
	
	case 'subtitle':
		//show applicable panel subtitle controls & info
      if(!$canadaAdmin){
         ob_start();require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/panel_subtitle_controls.php');$returnData.=ob_get_clean();
         //include any custom processing if requested
         if(@$customProcess){$returnData.=customRecordsDisplay($getData);}
      }
	break;
	
	
	case 'delete':
		//code here to run when records are being deleted - remove any stored images in this gallery record
		global $result;
		@processDB('seek',$result,0);
		while(@$row=processDB('assoc',$result)){
			$gallery=unserialize($row["galleryData"],['allowed_classes'=>false]);
			foreach($gallery as $item){
				if(@$item['image']){
					//if any other gallery in the current data table also references the current image, DO NOT remove the image from the server
					#error_log("SELECT * FROM `".$curPanel."` WHERE `galleryData` LIKE '%:\"".$item['image']."\";%' AND `id`!='".$row["id"]."'");
					@$shareCk=processDB('query',"SELECT * FROM `".$curPanel."` WHERE `galleryData` LIKE '%:\"".$item['image']."\";%' AND `id`!='".$row["id"]."'");
					if(processDB('rowCt',$shareCk)==0){removeFiles('fileSearch',$item['image'],'estore_images',1);/*error_log('remove gallery image: '.$item['image']);}else{error_log('dont remove gallery image: '.$item['image']);*/}
					//if(@$item['thumb']){removeFiles('fileSearch',$item['thumb'],'estore_images',1);}
				}
			}
		}
		#$delCols=array('myimg_1'=>$curPanel);
		removeReorderProcess(0,1,array('multiLevel'=>@$categorized?1:0));
		//include any custom processing if requested
		if(@$customProcess){customRecordsDisplay($getData);}
	break;
	
	
	case 'filters':
		$returnData=array();
		//title => display title in the filter dropdown
		//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect
		//column => database column to filter
		//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
		$returnData[]=array('title'=>'Record ID','type'=>'dbField','column'=>'id','exact'=>1,'csv'=>1); //csv allows multiple IDs in a single search - used by MAS
		if($_SESSION['masterPrefs']['itemNums']){
			#if($_SESSION['masterPrefs']['itemMultiOptionsNums']){
				$returnData[]=array('title'=>'Item Number','type'=>'dbField','column'=>'itemNum','additionalCols'=>$_SESSION['masterPrefs']['itemMultiOptionsNums']?array(array('column'=>'invArray','customPrefix'=>':"','customSuffix'=>'";')):0);
				#$returnData[]=array('title'=>'<nobr>Item Option Number</nobr>','type'=>'dbField','column'=>'invArray','customPrefix'=>':"','customSuffix'=>'";');
			#}else{
			#	$returnData[]=array('title'=>'Item Number','type'=>'dbField','column'=>'itemNum');
			#}
		}
		if($_SESSION['masterPrefs']['itemUPCs']){
			$returnData[]=array('title'=>'Item UPC','type'=>'dbField','column'=>'itemUPC','additionalCols'=>$_SESSION['masterPrefs']['itemMultiOptionsNums']?array(array('column'=>'invArray','customPrefix'=>':"','customSuffix'=>'";')):0);
		}
		if(@$categorized||$multiCats){
			$returnData[]=array('title'=>$catSelectTitle,'type'=>'dbSelect','column'=>'category','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>$multiCats?1:0,'condCol'=>$multiCats?'group':'','condVal'=>$multiCats?$curPanel:'');
		}
		if($secondaryCats){$returnData[]=array('title'=>'Secondary Category','type'=>'dbSelect','column'=>'addlCats','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>1,'condCol'=>'group','condVal'=>$curPanel);}
		if($subCats){
			if($subCatGroups){
				if($multiSubCats){
					$returnData[]=array('title'=>'Subcategory','type'=>'dbSelect','column'=>'subcategory','checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','assoc'=>1,'condCol'=>'group','condVal'=>$curPanel.'_subcat');
				}else{
					foreach($subCatGroups as $k=>$subCatGroup){
						$returnData[]=array('title'=>$subCatGroup['title'],'type'=>'dbSelect','column'=>'subcat_'.$subCatGroup['id'],'hasContent'=>1);
					}
				}
			}elseif($multiSubCats){$returnData[]=array('title'=>'Subcategories','type'=>'dbSelect','column'=>'subcategory','csv'=>1/*,'selectFilters'=>array('userID'=>$_SESSION['userProfile']['userRecID'])*/);}
			else{$returnData[]=array('title'=>'Subcategory','type'=>'dbSelect','column'=>'subcategory');}
		}
		$returnData[]=array('title'=>'Title','type'=>'dbField','column'=>'title');
		if(accessData('estoreSetup','productDescDB')){$returnData[]=array('title'=>'Standard Description','type'=>'dbSelect','column'=>'descID','checkTable'=>'_estore_item_descriptions','checkCol'=>'id','dispCol'=>'title');}
		$returnData[]=array('title'=>(accessData('estoreSetup','productDescDB')?'Unique ':'').'Description','type'=>'dbField','column'=>'description');
		if($_SESSION['masterPrefs']['weight']){$returnData[]=array('title'=>'Weight','type'=>'dbField','column'=>'weight','exact'=>1);}
		if(table_exists('_estore_size_charts')){$returnData[]=array('title'=>'Size Chart','type'=>'dbSelect','column'=>'sizeChart','checkTable'=>'_estore_size_charts','checkCol'=>'id','dispCol'=>'title');}
      if($_SESSION['masterPrefs']['itemAlertCallout']){$returnData[]=array('title'=>'Alert Text','type'=>'dbSelect','column'=>'itemAlertTxt');} //TWRP 7-7-25
		$returnData[]=array('title'=>'Has An Image','type'=>'dbSelect','column'=>'myimg_main','boolean'=>1,'hasContent'=>1);
		if($itemTypeOptCt>1){$returnData[]=array('title'=>'Item Type','type'=>'dbSelect','column'=>'itemType');}
		if($_SESSION['masterPrefs']['relatedItems'] && !$_SESSION['masterPrefs']['hideTagsInput']){$returnData[]=array('title'=>'Product Tags','type'=>'dbSelect','column'=>'tags','csv'=>1/*,'selectFilters'=>array('userID'=>$_SESSION['userProfile']['userRecID'])*/);}
		if($_SESSION['masterPrefs']['presetCats']['web']){$returnData[]=array('title'=>'Web Exclusive','type'=>'dbSelect','column'=>'webOnly','boolean'=>1);}
		if($_SESSION['masterPrefs']['showSalePricing']){$returnData[]=array('title'=>'On Sale','type'=>'dbSelect','column'=>'onSale','boolean'=>1);}
		if($_SESSION['masterPrefs']['presetCats']['featured']){$returnData[]=array('title'=>'Featured','type'=>'dbSelect','column'=>'featured','boolean'=>1);}
		if($_SESSION['masterPrefs']['mainFeature']){$returnData[]=array('title'=>'Main Feature','type'=>'dbSelect','column'=>'main_feature','boolean'=>1);}
		if($_SESSION['masterPrefs']['presetCats']['clearance']){$returnData[]=array('title'=>'Clearance','type'=>'dbSelect','column'=>'clearance','boolean'=>1);}
      if(accessData('googleShopFeedToggle')){$returnData[]=array('title'=>'Show in Google Feed','type'=>'dbSelect','column'=>'googleFeedShow','boolean'=>1);}
		if($showInStoreOpt){$returnData[]=array('title'=>'Show in Store','type'=>'dbSelect','column'=>'storeShow','boolean'=>1);}
		if($showSoldOutOpt){$returnData[]=array('title'=>'Sold Out','type'=>'dbSelect','column'=>'soldOut','boolean'=>1);}
		if($showOutOfStockOpt){$returnData[]=array('title'=>'Out of Stock','type'=>'dbSelect','column'=>'outOfStock','boolean'=>1);}
		#if($_SESSION['masterPrefs']['bulkCostDiscounts'] || $_SESSION['masterPrefs']['bulkShipDiscounts']){$returnData[]=array('title'=>'Bulk Discount','type'=>'dbSelect','column'=>'bulkDiscount','boolean'=>1);} # HANDLED IN THE BULK DISCOUNT CONTROL PANEL NOW
		if(!$_SESSION['masterPrefs']['noSalesTaxOpts']){$returnData[]=array('title'=>'Tax Exempt','type'=>'dbSelect','column'=>'noSalesTax','boolean'=>1);}
		if($_SESSION['masterPrefs']['promosActive']){$returnData[]=array('title'=>'Promo Exempt','type'=>'dbSelect','column'=>'noPromo','boolean'=>1);}
		if($_SESSION['masterPrefs']['bulkCostDiscounts'] || $_SESSION['masterPrefs']['bulkShipDiscounts']){$returnData[]=array('title'=>'Bulk Exempt','type'=>'dbSelect','column'=>'noBulk','boolean'=>1);}
		
		if(!$_SESSION['masterPrefs']['noShippingOpts'] && !$_SESSION['masterPrefs']['noShip'] && !$_SESSION['masterPrefs']['contiguousOnlyShipping'] && $_SESSION['masterPrefs']['contiguousOnlyShipOpt']){
			$returnData[]=array('title'=>'AK &amp; HI Exempt','type'=>'dbSelect','column'=>'noShipAlaskaHawaii','boolean'=>1);
		}
		
		if(accessData('accountMemberships') && accessData('accountMembershipStoreDiscounts')){$returnData[]=array('title'=>'Member Discount Exempt','type'=>'dbSelect','column'=>'noMemDiscount','boolean'=>1);}
		
		if(accessData('accountMemberships') && accessData('accountMembershipStreams')){$returnData[]=array('title'=>'Member Free Stream Exempt','type'=>'dbSelect','column'=>'nonFreeStream','boolean'=>1);}
		
		#if($_SESSION['masterPrefs']['showBackordered']){$returnData[]=array('title'=>'Back Ordered','type'=>'dbSelect','column'=>'backordered','boolean'=>1);}
		
		if($_SESSION['masterPrefs']['usrAcctReqForViewing']){$returnData[]=array('title'=>'Account Required','type'=>'dbSelect','column'=>'userAcctReq','boolean'=>1);}
		#elseif($_SESSION['masterPrefs']['usrAcctReqForPricing']){$returnData[]=array('title'=>'Account Required','type'=>'dbSelect','column'=>'userAcctReq','boolean'=>1);}
		#elseif($_SESSION['masterPrefs']['usrAcctReqForPurchase']){$returnData[]=array('title'=>'Account Required','type'=>'dbSelect','column'=>'userAcctReq','boolean'=>1);}
		if($_SESSION['masterPrefs']['memAcctReqForViewing']){$returnData[]=array('title'=>'Members Only','type'=>'dbSelect','column'=>'memAcctReq','boolean'=>1);}
		#elseif($_SESSION['masterPrefs']['memAcctReqForPricing']){$returnData[]=array('title'=>'Members Only','type'=>'dbSelect','column'=>'memAcctReq','boolean'=>1);}
		elseif($_SESSION['masterPrefs']['memAcctReqForPurchase']){$returnData[]=array('title'=>'Members Only','type'=>'dbSelect','column'=>'memAcctReq','boolean'=>1);}
		
		if($showSaleCatOnlyOpt){$returnData[]=array('title'=>$showSaleCatOnlyTitle.' Only','type'=>'dbSelect','column'=>'saleCatOnly','boolean'=>1);}
		
		if($_SESSION['masterPrefs']['alternateShipping']){$returnData[]=array('title'=>'Alternative Ship','type'=>'dbSelect','column'=>'altShipItem','boolean'=>1);}
		
		#if($_SESSION['masterPrefs']['freeShip']){$returnData[]=array('title'=>'No Free Shipping','type'=>'dbSelect','column'=>'noFreeShip','boolean'=>1);}
		if($_SESSION['masterPrefs']['offerPickup']){$returnData[]=array('title'=>'Pick-Up Only','type'=>'dbSelect','column'=>'pickupOnly','boolean'=>1);}
      
      if(!empty($formReqOpts)){
         $fmTitle=$_SESSION['masterPrefs']['itemFormReqOpt']!=1?$_SESSION['masterPrefs']['itemFormReqOpt']:'Form Required';
		   $returnData[]=array('title'=>$fmTitle,'type'=>'dbSelect','column'=>'formReq','selectList'=>$formReqOpts);
      }

		//include any custom processing if requested
		if(@$customProcess){$returnData=array_merge($returnData,customRecordsDisplay($getData));}
		
		$returnData[]=array('title'=>'Published','type'=>'dbSelect','column'=>'approved','boolean'=>1);
		
		$returnData[]=array('title'=>'Order&nbsp;Dates','type'=>'customDateSpan','column'=>'purchaseDateRange','isInt'=>1);
		
		#if($_SESSION['masterPrefs']['trackInventory']){$returnData[]=array('title'=>'Qty Available','type'=>'dbField','column'=>'inventory');}
		$returnData[]=array('type'=>'xlsOutput','column'=>'newButton','customXLS'=>'1');
	break;
	
	
	case 'hardcodeFilters':
		//add any unchangable filters here
		#if($filterString){$filterString.=" AND ";}else{$filterString=" WHERE ";}
		#$filterString.="approved='1' ";
		#$showRows=24;
      if($canadaAdmin){$filterString.=($filterString?' AND ':' WHERE ')."noShipCanada!='1'";}
		if(@$customProcess){customRecordsDisplay($getData);} //added for HODAG Canada admin access
	break;
	
	
	case 'defSortBy':
		$returnData=$showDispOrder?"dispOrder":"id";
	break;
	
	
	case 'defSortDir':
		$returnData=$showDispOrder?"ASC":"DESC";
	break;


	case 'header':
		//headerLIst=array(column title => database column or 0 if not a sortable column)
		$headerList=array();
		if($showDispOrder && !$canadaAdmin){$headerList['Display<br />Order']='dispOrder';}
		
		if(@$customProcess && ($_SESSION['sitePanels'][$curPanel]['customOptsTop']=='title'||$_SESSION['sitePanels'][$curPanel]['customOptsTop']=='images')){$headerList=array_merge($headerList,customRecordsDisplay($getData));} //added customOptsTop==title for HODAG to get custom opts at top
		if(@$categorized||$multiCats){$headerList[$catSelectTitle.($subCats?'<span class="bodySmallBlue divDivider">'.$subcatSelectTitle.'</span>':'')]=0;}
		if($secondaryCats){$headerList['Secondary<br />Categories']=0;}
		$headerList['Title'.($itemTypeOptCt>1?'<span class="bodySmallLiteGray divDivider">item type</span>':'')]=0;
		if($_SESSION['masterPrefs']['itemAlertCallout']){$headerList['Alert<br />Text']=0;}
      if($_SESSION['masterPrefs']['itemNums']){$headerList['Item&nbsp;#'.($_SESSION['masterPrefs']['itemMultiOptionsNums']?"s":'')]=0/*'itemNum'*/;}
		if($_SESSION['masterPrefs']['itemUPCs']){$headerList['UPC&nbsp;#'.($_SESSION['masterPrefs']['itemMultiOptionsNums']?"s":'')]=0/*'itemUPC'*/;}

		if($_SESSION['masterPrefs']['trackInventory']||$_SESSION['masterPrefs']['itemMultiOptions']){
			$headerList[($_SESSION['masterPrefs']['trackInventory']?'Inventory'.($_SESSION['masterPrefs']['itemMultiOptionsAll']?'<br />&amp;&nbsp;Options':''). //2-4-25 SMEI
         ($showCanadaInventory?'<div class="bodySmallDarkOrange" style="padding-top:3px;"><span style="background:#fff;display:inline-block;padding:2px 3px;border:1px solid #ccc;border-radius:3px;line-height:1em;">Canada Inv</span></div>':''):'Options')
			.($_SESSION['masterPrefs']['inventoryAlert']&&!$_SESSION['masterPrefs']['inventoryAlertGlobalSetup']?'<div class="bodySmallDarkOrange divDivider">Alert Level</div>':'')
			.($_SESSION['masterPrefs']['inventoryHideLevel']&&!$_SESSION['masterPrefs']['inventoryHideGlobalSetup']?'<div class="bodySmallRed divDivider">Hide Level</div>':'')
			.($showSaleCatPerOpt?'<div class="shRedBox">Sale Area</div>':'')
         .($_SESSION['masterPrefs']['itemAutoReorderOption'] && $_SESSION['masterPrefs']['reorderIntervals']?'<span class="bodySmallBlue divDivider">auto reorder</span>':'')
			]='inventory';
		}
		$headerList['<span style="white-space:nowrap;">Price</span>'.($_SESSION['masterPrefs']['showSalePricing']?'<div class="bodySmallRed divDivider">Sale Price</div>':'').
      ($_SESSION['masterPrefs']['perItemShipPrice']?'<div class="bodySmallBlue divDivider">Ship Price</div>':'').($showCanadaPricing?'<div class="bodySmallDarkOrange" style="padding-top:3px;"><span style="background:#fff;display:inline-block;padding:2px 3px;border:1px solid #ccc;border-radius:3px;line-height:1em;">$&nbsp;Canada</span></div>':'')]='price';
		$headerList['Image'.($_SESSION['masterPrefs']['singleImageOnly']?'':'s<div class="bodySmallLiteGray divDivider">img&nbsp;count</div>')]=0;
		if($_SESSION['masterPrefs']['productLabel']){$headerList[$_SESSION['masterPrefs']['productLabel']]=0;}
      if($_SESSION['masterPrefs']['productPDF']){$headerList['Item<br />PDF']=0;}
		if($itemUploadOpts){$headerList['Item<br />Upload']='';}
		#if($_SESSION['masterPrefs']['defaultItemType']!='physical' || $itemTypeOptCt>1){$headerList['Item<br />Upload']='';}
		#if($_SESSION['masterPrefs']['weight']){$headerList['Ship<br />Weight']='weight';}
		if(!$_SESSION['masterPrefs']['noShippingOpts'] && !$_SESSION['masterPrefs']['noShip']){
			$headerList[$_SESSION['masterPrefs']['weight']?'Ship<br />Weight':'Ship<br />Opts']=$_SESSION['masterPrefs']['weight']?'weight':'';
		}
		#if($_SESSION['masterPrefs']['freeShip']){$headerList['Free<br />Shipping']='freeShip';}
		if($_SESSION['masterPrefs']['offerPickup'] && !$canadaAdmin){$headerList['Pick-Up<br />Only']='pickupOnly';}
		if($_SESSION['masterPrefs']['relatedItems'] && !$_SESSION['masterPrefs']['hideTagsInput']){$headerList['Product<br />Tags']=0;}
		$headerList['Direct<br />URL']=0;
		
		//include any custom processing if requested
		if(@$customProcess && ($_SESSION['sitePanels'][$curPanel]['customOptsTop']!='title'&&$_SESSION['sitePanels'][$curPanel]['customOptsTop']!='images')){$headerList=array_merge($headerList,customRecordsDisplay($getData));}
		
      if(!$canadaAdmin){
         #if($_SESSION['masterPrefs']['showBackordered']){$headerList['Back-<br />ordered']='backordered';}
         if($_SESSION['masterPrefs']['presetCats']['web']){$headerList['Web<br />Exclusive']='webOnly';}
         if($_SESSION['masterPrefs']['showSalePricing']){$headerList['On Sale']='onSale';}
         if($showSaleCatOnlyOpt){$headerList[$showSaleCatOnlyTitle.'<br />Only']='saleCatOnly';}
         if($_SESSION['masterPrefs']['presetCats']['clearance']){$headerList['Clearance']='clearance';}
         
         #if($_SESSION['masterPrefs']['freeShip']){$headerList['Disallow<br />Free Ship']='noFreeShip';}
         if($_SESSION['masterPrefs']['presetCats']['featured']){$headerList['Featured']='featured';}
         if($_SESSION['masterPrefs']['mainFeature']){$headerList['Main<br />Feature']='main_feature';}
         
         if($_SESSION['masterPrefs']['usrAcctReqForViewing']){$headerList['Acct<br />Req']='userAcctReq';}
         #elseif($_SESSION['masterPrefs']['usrAcctReqForPricing']){$headerList['Acct<br />Req']='userAcctReq';}
         #elseif($_SESSION['masterPrefs']['usrAcctReqForPurchase']){$headerList['Acct<br />Req']='userAcctReq';}
         if($_SESSION['masterPrefs']['memAcctReqForViewing']){$headerList['Members<br />Only']='memAcctReq';}
         #elseif($_SESSION['masterPrefs']['memAcctReqForPricing']){$headerList['Members<br />Only']='memAcctReq';}
         elseif($_SESSION['masterPrefs']['memAcctReqForPurchase']){$headerList['Members<br />Only']='memAcctReq';}
         
         if($showSoldOutOpt){$headerList['Sold<br />Out']='soldOut';}
         if($showOutOfStockOpt){$headerList['Out of<br />Stock']='outOfStock';}
         if(accessData('googleShopFeedToggle')){$headerList['Google<br />Feed']='googleFeedShow';}
         if($showInStoreOpt){$headerList['Store<br />Show']='storeShow';}
         $headerList['Published']='approved';
      }
		//END CUSTOM CONTENT
		$returnData.=tableHeadSetup($headerList);
	break;


	case 'content':
		//invArray is used in a couple places below, so setup here - NOTE that if the current item is NOT actually a multi-inventory item, we setup an invArray entry with root item info
		$invArray=$row['invType']=='multiple' && $row['invArray']?unserialize($row['invArray'],['allowed_classes'=>false]):array('inv'=>array('inventory'=>$row['inventory'],'itemNum'=>$row['itemNum'],'itemUPC'=>$row['itemUPC'],'invCanada'=>$row['invCanada']));
		$lowInvAlertLevel=intval($_SESSION['masterPrefs']['inventoryAlertGlobal']?$_SESSION['masterPrefs']['inventoryAlertGlobal']:$row['inventoryAlert']);
		$noInvAlertLevel=intval($_SESSION['masterPrefs']['inventoryHideGlobal']?$_SESSION['masterPrefs']['inventoryHideGlobal']:$row['inventoryHideLevel']);
		if(!$row['itemType']){$row['itemType']='physical';}	
		$showInv=$_SESSION['masterPrefs']['trackInventory']&&($row["itemType"]=='physical'||$row["itemType"]=='donation'||($row["itemType"]=='multi_type'&&!$row["noPhysical"]))?1:0;
		
		if($showDispOrder && !$canadaAdmin){$returnData.=dispOrderDisplay(array('data'=>$row["dispOrder"],'multiLevel'=>@$categorized?1:0));}
		
		if(@$customProcess && ($_SESSION['sitePanels'][$curPanel]['customOptsTop']=='title'||$_SESSION['sitePanels'][$curPanel]['customOptsTop']=='images')){$returnData.=customRecordsDisplay($getData);} //added customOptsTop==title for HODAG to get custom opts at top

		if(@$categorized||$multiCats){
			$addl="";
			if($subCats){
				if($subCatGroups){
					if($multiSubCats){
						$addl=!$row["subcategory"]?'':assocListDisplay($row["subcategory"],1,array('checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','class'=>'bodySmallBlue','noTD'=>1,'altNone'=>1,'collapsableMenu'=>0,'linewrap'=>1));
					}else{
						foreach($subCatGroups as $k=>$subCatGroup){
							if($row['subcat_'.$subCatGroup['id']]){
								$addl.=($addl?'<br />':'').'<span class="bodySmallLiteGray">'.$subCatGroup['title'].':</span> '.$row['subcat_'.$subCatGroup['id']];
							}
						}
					}
				}elseif($row['subcategory']){
					$addl=$multiSubCats?str_replace(",","<br />",$row["subcategory"]):$row["subcategory"];
				}
			} 
			if($addl){$addl='<span class="bodySmallBlue divDivider">'.$addl.'</span>';}
			$returnData.=categoryDisplay(array('data'=>$row["category"],'addl'=>$addl,'style'=>'max-width:200px;'));
		}

		if($secondaryCats){$returnData.=assocListDisplay($row["addlCats"],1,array('checkTable'=>'_categories','checkCol'=>'id','dispCol'=>'title','class'=>'bodySmallDarkGreen'/*,'noStyle'=>1,'align'=>'center'*/));}
		
		$returnData.=cellDisplay(array('class'=>'bodySmallBold','style'=>'max-width:200px;','data'=>(nl2br($row["title"])).
			(accessData('googleShopXML')&&$row['googleFeedTitle']?'<div class="bodySmallLiteGray divDivider">'.$row['googleFeedTitle'].'</div>':'').
			(accessData('googleShopXML')&&$row['googleFeedDesc']?'<div class="bodySmallLiteGray divDivider" style="font-style:italic;">Has Google Description</div>':'').
			($_SESSION['masterPrefs']['presetCats']['new']&&$row['newUntil']&&$row['newUntil']>time()?'<div class="bodySmallGreen" divDividerDash">new until<br />'.date("n/j/y",$row['newUntil']).'</div>':'').
			($_SESSION['masterPrefs']['showBackordered']&&$row['backorderedUntil']&&$row['backorderedUntil']>time()?'<div class="bodySmallRed divDividerDash">backordered until<br />'.date("n/j/y",$row['backorderedUntil']).'</div>':'').
			($itemTypeOptCt>1?'<div class="bodySmallLiteGray divDivider">'.$_SESSION['masterPrefs']['definedItemTypes'][$row['itemType']].'</div>':'').($row['itemType']=='stream'&&$row['nonFreeStream']?'<div style="color:#660000;font-weight:normal;padding-top:3px;">Member Free Stream Exempt</div>':'').
			($row['noteInput']?'<div class="bodySmallBlue" style="padding-top:3px;">User Note Input</div>':'').
			($row['qtyFixed']?'<div class="bodySmallBlue" style="padding-top:3px;">Single Qty Only</div>':'').
			($row['noMemDiscount']?'<div style="color:#660000;font-weight:normal;padding-top:3px;">Member Discount Exempt</div>':'').
			($row['itemType']=='stream'&&($row['streamAccessDays']||$_SESSION['masterPrefs']['streamAccessDays'])?'<div style="color:#660000;font-weight:normal;padding-top:3px;">'.
			($row['streamAccessDays']?$row['streamAccessDays']:$_SESSION['masterPrefs']['streamAccessDays']).' day expiration</div>':'').
         ($row['formReq']?'<div style="font-weight:normal;padding-top:3px;font-style:italic;" class="bodySmallDarkOrange">'.$formReqOpts[$row['formReq']].'</div>':'').
         ($row['memTrial']?'<div style="font-weight:normal;padding-top:3px;font-style:italic;" class="bodySmallDarkOrange divDivider">'.$row['memTrial'].' day trial membership</div>':'')
		));


		if($_SESSION['masterPrefs']['itemAlertCallout']){
         $returnData.=cellDisplay(array('data'=>$row["itemAlertTxt"],'align'=>'center','class'=>'bodySmallDarkRed','showNone'=>0,'useGray'=>1,'collapsableMenu'=>1));
      }
		
		if($_SESSION['masterPrefs']['itemNums']){
			#invArray and alert level values are set above
			$itmNums="";
			foreach($invArray as $t => $i){ #'rID','order','title','inventory','price','dir','saleCat'
				$dspSgl=$row['invType']=='multiple'&&!$_SESSION['masterPrefs']['itemMultiOptionsNums']?1:0;
				$invNum=$row['invType']=='multiple'&&$_SESSION['masterPrefs']['itemMultiOptionsNums']?$i['itemNum']:$row['itemNum'];
				#if(!$invNum){$invNum='--';}
				$invStatus='bodySmallGreen';
				if($showInv){
					if($dspSgl){$invStatus='';}
					elseif($i['inventory']<=$noInvAlertLevel){$invStatus='bodySmallRed';}
					elseif($i['inventory']<=$lowInvAlertLevel){$invStatus='bodySmallDarkOrange';}
				#}elseif($i['color']){
				}
				$itmNums.='<div class="'.$invStatus.($i['saleCat']?' shRedBox':'').'"'.($itmNums&&!$i['saleCat']?' style="padding-top:1px;"':'').'>'.$invNum.'</div>';
				if($row['invType']=='multiple'&&!$_SESSION['masterPrefs']['itemMultiOptionsNums']){break;}
			}
			$returnData.=cellDisplay(array('data'=>$itmNums,'class'=>'','nobr'=>1));
		}
		
		if($_SESSION['masterPrefs']['itemUPCs']){
			#invArray and alert level values are set above
			$itmUPCs="";
			foreach($invArray as $t => $i){ #'rID','order','title','inventory','price','dir','saleCat'
				$invStatus='bodySmallGreen';
				if($showInv){
					if($i['inventory']<=$noInvAlertLevel){$invStatus='bodySmallRed';}
					elseif($i['inventory']<=$lowInvAlertLevel){$invStatus='bodySmallDarkOrange';}
				}
				$itmUPCs.='<div class="'.$invStatus.($i['saleCat']?' shRedBox':'').'"'.($itmUPCs&&!$i['saleCat']?' style="padding-top:1px;"':'').'>'.($i['itemUPC']?$i['itemUPC']:'--').'</div>';
			}
			$returnData.=cellDisplay(array('data'=>$itmUPCs,'class'=>'','nobr'=>1));
		}
		
		if($_SESSION['masterPrefs']['trackInventory']||$_SESSION['masterPrefs']['itemMultiOptions']){
			#check to see if size quantities were specified, and use them instead if available
			$qData=""; 
			if(!$_SESSION['masterPrefs']['itemMultiOptions']&&$row["itemType"]!='physical'&&$row["itemType"]!='donation'&&$row["itemType"]!='multi_type'/*&&count($invArray)<=1*/){ //HOW TO ADDRESS potential future item types that may have MULTIPLE OPTIONS but not necessarily tracking inventory
				$qData='<span class="bodySmallLiteGray">n/a</span>';
			}else{
				#invArray and alert level values are set above
				foreach($invArray as $t => $i){ #error_log('invarray: '.$t.': '.$i); #'rID','order','title','inventory','price','dir','saleCat'
					$invItem="";
               $invStatus='bodySmallGreen';
					if($showInv){
						if($i['inventory']<=$noInvAlertLevel){$invStatus='bodySmallRed';}
						elseif($i['inventory']<=$lowInvAlertLevel){$invStatus='bodySmallDarkOrange';}#<div class="shRedBox">
					}
					$invItem=($i['title']?$i['title'].($showInv?' : ':''):'').($showInv?$i['inventory'].
               ($showCanadaInventory&&$i['invCanada']?' <span style="color:#666;">/</span> <span style="background:#fff;display:inline-block;padding:2px 3px;border:1px solid #ccc;border-radius:3px;line-height:1em;" 
               class="'.($i['invCanada']<=$noInvAlertLevel?"bodySmallRed":($i['invCanada']<=$lowInvAlertLevel?"bodySmallDarkOrange":"bodySmallGreen")).'">'.$i['invCanada'].'</span>':''):'');
					#.($i['price']?' <span style="color:#990000;">('.($i['dir']=='less'?'-':'+').'$'.$i['price'].')</span>':'').'</div>';
					if($i['price']&&$i['dir']){
						$basePrice=$row['onSale']&&$row['salePrice']?$row['salePrice']:$row['price'];
						$optPrice=number_format(($i['dir']=='more'?$basePrice+$i['price']:($i['dir']=='less'?$basePrice-$i['price']:$i['price'])),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','');
						$invItem.=' <span style="color:#aaa;"> | </span><span style="color:#880000;">$'.$optPrice.'</span>';
						#$invItem.=' <span style="color:#880000;"><!--&#x203a; -->($'.$optPrice.')</span>';
						#$invItem.=' <span style="color:#990000;">('.($i['dir']=='more'?'+':'-').'$'.$i['price'].')</span>';
					}
               if(($row['itemType']=='stream'||$row['itemType']=='multi_stream')&&intval($i['streamDays'])>0&&intval($i['streamDays'])!=$row['streamAccessDays']){
                  $invItem.=' <span class="bodySmallDarkOrange">('.$i['streamDays'].' days)</span>';
               }
					$qData.=empty($invItem)?'':'<div class="'.$invStatus.($i['saleCat']?' shRedBox':'').'"'.($itmNums&&!$i['saleCat']?' style="padding-top:1px;"':'').'>'./*($_SESSION['masterPrefs']['itemMultiOptionsNums']&&$i['itemNum']?$i['itemNum'].' | ':'').*/
					$invItem.'</div>';
				}
				if($_SESSION['masterPrefs']['inventoryAlert'] && !$_SESSION['masterPrefs']['inventoryAlertGlobal'] && $row['inventoryAlert']>0){
					$qData.='<div class="bodySmallDarkOrange divDivider">'.$row['inventoryAlert'].'</div>';
				}
				if($_SESSION['masterPrefs']['inventoryHideLevel'] && !$_SESSION['masterPrefs']['inventoryHideGlobal'] && $row['inventoryHideLevel']>0){
					$qData.='<div class="bodySmallRed divDivider">'.$row['inventoryHideLevel'].'</div>';
				}
			}
         //3-6-23 - add note for auto reorder items
         if($row['autoReorder']){
            $qData.='<div class="bodySmallBlue divDivider">auto reorder'.($row['autoReorderAlways']?'<div class="bodySmallDarkOrange">reorder regardless <br />of inventory or <br />publish status</div>':'').'</div>';
         }
         #error_log('qData: '.$qData);
			$returnData.=cellDisplay(array('data'=>$qData,'showNone'=>1,'useGray'=>0,'nobr'=>1));
		}
		if($row['itemType']=='membership'){ //DBH 2-3-25
         if(!$row['memType']){
            $pColData='<span style="color:#ff0000;">Membership Type Selection Needed</span>';
         }else{
            $pColData='$'.$_SESSION['masterPrefs']['memCost'.$row['memType']];
            if(!empty($_SESSION['masterPrefs']['memCostDiscount'])){
               $row['salePrice']=number_format(floatval($_SESSION['masterPrefs']['memCost'.$row['memType']])*((100-intval($_SESSION['masterPrefs']['memCostDiscount']))/100),($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.',',');
               $pColData.='<div class="bodySmallRed divDivider">$'.number_format($row['salePrice'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').'<br />(on&nbsp;sale)';
            }
         }
      }elseif($row["price"]==0 && $_SESSION['masterPrefs']['zeroPriceAlert']){
			$pColData='<span class="bodySmallDarkOrange">'.$_SESSION['masterPrefs']['zeroPriceAlert'].'</span>';
		}else{
			$pColData=($row["price"]==0?'<span class="bodySmallOrange">':'').'$'.number_format($row["price"],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').($row["price"]==0?'</span>':'').
			(@$row['salePrice']?'<div class="bodySmallRed divDivider">$'.number_format($row['salePrice'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').($row['onSale']?'<br />(on&nbsp;sale)':'').'</div>':'').
         ($_SESSION['masterPrefs']['perItemShipPrice']&&$row['shipPrice']?'<div class="bodySmallBlue divDivider">$'.number_format($row['shipPrice'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').'</div>':'');

         if($showCanadaPricing&&!empty($row["priceCA"])){
            $pColData.='<div class="bodySmallDarkOrange" style="background:#fff;margin-top:3px;padding:4px 5px;border:1px solid #ccc;border-radius:3px;line-height:1em;">$'.number_format($row["priceCA"],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').
            (@$row['salePriceCA']?'<div class="bodySmallRed divDivider">$'.number_format($row['salePriceCA'],($_SESSION['masterPrefs']['wholeDollarOnly']?0:2),'.','').($row['onSaleCA']?'<br />(on&nbsp;sale)':'').'</div>':'').
            '</div>';
         }

			$pExtras="";
			if(!$_SESSION['masterPrefs']['noSalesTaxOpts'] && !$_SESSION['masterPrefs']['salesTaxExemptDef'] && $row['noSalesTax']){$pExtras.='<div class="bodySmallItalic" style="color:#5a7e57;">no tax</div>';}
			if(!$_SESSION['masterPrefs']['noSalesTaxOpts'] && $_SESSION['masterPrefs']['salesTaxExemptDef'] && !$row['noSalesTax']){$pExtras.='<div class="bodySmallItalic" style="color:#5a7e57;">taxable</div>';}
			if(($_SESSION['masterPrefs']['bulkCostDiscounts'] || $_SESSION['masterPrefs']['bulkShipDiscounts']) && $row['noBulk']){$pExtras.='<div class="bodySmallItalic" style="color:#5a7e57;">no bulk</div>';}
			if($_SESSION['masterPrefs']['promosActive'] && $row['noPromo']){$pExtras.='<div class="bodySmallItalic" style="color:#5a7e57;">no promos</div>';}
			if($pExtras){$pColData.='<div class="divDivider">'.$pExtras.'</div>';}
		}
		$returnData.=cellDisplay(array('data'=>$pColData/*,'class'=>'bodySmallBold'*/));
		
		#$returnData.=filePreviewDisplay($row["libimg_1"],1);
		#$imgCt=0;
		#for($i=1;$i<=$_SESSION['masterPrefs']['maxImages'];$i++){if($row['libimg_'.$i]){$imgCt++;}}
		#$returnData.=cellDisplay(array('data'=>$imgCt,'showNone'=>1/*,'class'=>'bodySmallBold'*/));
		
		$gallery=unserialize($row['galleryData'],['allowed_classes'=>false]);
		if(($_SESSION['masterPrefs']['separateOverviewImg']||$_SESSION['masterPrefs']['singleImageOnly'])&&$row['myimg_main']){
			$firstImg=$row['myimg_main'];
		}elseif(!$_SESSION['masterPrefs']['singleImageOnly']){
			foreach($gallery as $item){if(@$item['image']){$firstImg=$item['image'];break;}}
		}
		$returnData.=filePreviewDisplay($firstImg,1,array('caption'=>$_SESSION['masterPrefs']['singleImageOnly']?'':'1 of '.(count($gallery)+($_SESSION['masterPrefs']['separateOverviewImg']&&$row['myimg_main']?1:0))));
		#$returnData.=cellDisplay(array('data'=>count($gallery),'showNone'=>1,'class'=>'bodySmallBold','useGray'=>1));
		if($_SESSION['masterPrefs']['productLabel']){
			$returnData.=filePreviewDisplay($row['myimg_label'],1,array('caption'=>''));
		}
      if($_SESSION['masterPrefs']['productPDF']){
			$returnData.=filePreviewDisplay($row['libfile_pdf'],1,array('caption'=>''));
      }
		
		if($itemUploadOpts/*$_SESSION['masterPrefs']['defaultItemType']!='physical' || $itemTypeOptCt>1*/){
			$itmUpload="";
			if($row["itemType"]=='download'||($row["itemType"]=='multi_type'&&($row['multiFiles']||$row["libfile_file"]))){
				if($row['multiFiles']){
					$route='panelDisplay'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_multifile_input.php");
				}
				if($row["libfile_file"]){
					if($row['multiFiles']){
						#$returnData=str_replace('<!--MULTICLOSE-->','<li>'.filePreviewDisplay($row["libfile_file"],0,array('download'=>1,'noTD'=>1)).'</li>',$returnData);
						$returnData=str_replace('<!--MULTICLOSE-->','<li><strong>File Upload</strong>: '.basename($row["libfile_file"]).'</li>',$returnData);
					}else{
						$returnData.=filePreviewDisplay($row["libfile_file"],0,array('download'=>1));
					}
				}
				if(!$row['multiFiles']&&!$row["libfile_file"]){
					$returnData.=cellDisplay(array('data'=>'','showNone'=>1));
				}
         }elseif($row["itemType"]=='stream'&&$row['multiStreams']){
            $route='panelDisplay'; include($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_estore_item_multistream_input.php");
         }elseif($row["itemType"]=='stream'||($row["itemType"]=='multi_type'&&$row["libfile_media"])){
				//COMP TRACKING VARIABLES
				//reset variables for use below
				$trackProg=0; $srcExt=@$row["libfile_media"]?strtolower(removeExt($row["libfile_media"],0,1)):"";
				//if all of the following criteria are met, then the current file is in process of being compressed, so indicate that we need to track that progress
				if(@$row["libfile_media"] && @$_SESSION['mediaComps'] && array_key_exists($row["libfile_media"],$_SESSION['mediaComps'])){
					#error_log('current file may be compressing');
					//so far it appears that this media item is still being compressed, so get the current completion state and see if it is less than 100
					$encodeProg=checkCompProg($row["libfile_media"],$_SESSION['mediaComps'][$row["libfile_media"]]['compData'],$_SESSION['mediaComps'][$row["libfile_media"]]['srcDuration']);
					//if $encodeProg<100 then continue to track the progress
					if($encodeProg<100){$trackProg=1;}
				}
				//DISPLAY SOURCE
				$returnData.='<td align="center" id="mediaStatus_'.$row['id'].'" style="white-space:nowrap;padding-right:7px;'.($trackProg==1?'background-color:#ff3c3c':''/*'background-color:#e5e9eb'*/).'">';
				if($trackProg==1){
					//if currently tracking encoding process for this record, show encoding progress and setup javascript to monitor progress
					$returnData.='<div style="position:relative;top:3px;"><nobr><img src="/_images/shared/icon_encoding.png" align="texttop" style="position:relative;top:-3px;margin-right:1px;" />
					<span class="bodySmallBold"><strong>Encoding</strong></span></nobr></div>
					<div align="center">
						<div style="width:80px;text-align:center;position:relative;"><div id="uploadProgBar_'.$row['id'].'"></div></div>
						<div class="bodySmallPlain" style="margin-top:3px;" align="center"><span id="uploadProgBar_'.$row['id'].'-label">0%</span> Complete</div>
					</div>
					<script type="text/javascript">
						$(document).ready(function(){$("#uploadProgBar_'.$row['id'].'").progressCtrl('.$encodeProg.',{skin:\'/_js/jquery/jq-progressctrl/images/pbskin1.png\',width:80});});
						compUpdate_'.$row['id'].'=setInterval(function(){$.get("/_libs/progress_check.php?ck=comp&compFile='.urlencode($row["libfile_media"]).'&compData='.
						urlencode($_SESSION['mediaComps'][$row["libfile_media"]]['compData']).'&srcDuration='.$_SESSION['mediaComps'][$row["libfile_media"]]['srcDuration'].'&id='.$row['id'].'",function(data){updateCompProgBar(data);});},2000);
					</script>';
				}else{
					//if we're not tracking progress, assume the file is ready to view and show the link to it here
					$fIcon="";
					if($srcExt && strpos($_SESSION['mediaDef']['aPlayFormats'],$srcExt)!==false){
						$fIcon='<img src="/_images/shared/icon_audio.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Audio</span>';
					}elseif($srcExt && strpos($_SESSION['mediaDef']['vPlayFormats'],$srcExt)!==false){
						$fIcon='<img src="/_images/shared/icon_video.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Video</span>';
					}elseif($srcExt!=""){
						//if a file exists, but is not a media file, show a download link
						$iconExt=file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/shared/_file_icons/_xc_icon_'.$srcExt.'.png')?$srcExt:'ico';
						$fIcon.='<img src="/_images/shared/_file_icons/_xc_icon_'.$iconExt.'.png" align="middle" style="margin-right:6px;width:20px;height:20px;" />';
						$fIcon.='<span style="position:relative;top:3px;text-decoration:underline;">'.strtoupper($srcExt).'</span>';
					#}elseif(@$row["embedCode"]){
						//if this record has no file, but does have embed code, show embed link
						#$fIcon.='<img src="/_images/shared/icon_link.png" align="middle" style="margin-right:6px;" /><span style="position:relative;top:3px;text-decoration:underline;">Embed</span>';
					}//if some file or embed was found, show it, otherwise show none
					if($fIcon){
						$returnData.='<a style="text-decoration:none;" href="javascript:void(0);" onclick="'.prepActionLink($row['id'],'media|'.$row['id'].'|'.$curPanel,"hrefWin").'" class="bodySmallHot">'.$fIcon.'</a>';
						//add media preview links if this is a media item
						if(strpos($_SESSION['mediaDef']['mediaPlayFormats'],$srcExt)!==false){
							$returnData.='<a href="'.prepActionLink($row['id'],'media|'.$row['id'].'|'.$curPanel,'hrefAbsPrev','').
							'" class="cssBtnTall" target="_blank" style="display:block;margin-top:8px;text-decoration:none;padding:2px 4px 3px 4px;color:#141443;">preview<br />weblink</a>';
						}
					}else{
						$returnData.='<div align="center" class="bodySmallWarning">none</div>';
					}
				}
				$returnData.='</td>';
			}else{
				$returnData.=cellDisplay(array('data'=>'<span class="bodySmallLiteGray">n/a</span>'));
			}
		}
		
		if(!$_SESSION['masterPrefs']['noShippingOpts'] && !$_SESSION['masterPrefs']['noShip']){ #if($_SESSION['masterPrefs']['weight']){
			if($row["itemType"]!='physical'&&($row["itemType"]!='multi_type'||$row["noPhysical"])){
				$shipTxt='<span class="bodySmallLiteGray">n/a</span>';
			}else{
				$wt=$_SESSION['masterPrefs']['weight']?($row["weight"]?$row["weight"].' '.$_SESSION['masterPrefs']['weightUnits']:'<em style="color:#ad5e00;">Not<br />Specified</em>'):'';
				if($_SESSION['masterPrefs']['itemMultiOptionWeights'] && $invArray){
					foreach($invArray as $k => $v){if($v['weight']){$wt='<em>Various</em>';break;}}
				}
            $noShipCanadaPartial=0; foreach($invArray as $k => $v){if($v['noCanada']){$noShipCanadaPartial=1;break;}} //10-3-23 HODAG
				$shipTxt=$wt;
				$shipTxt.=$row['freeShip']?'<div class="bodySmallItalic'.($shipTxt?' divDivider':'').'" style="color:#5a7e57;">free ship</div>':($row['noFreeShip']?'<div class="bodySmallItalic'.($shipTxt?' divDivider':'').'" style="color:#5a7e57;">free ship<br />exempt</div>':'');
				$shipTxt.=$row['noShipAlaskaHawaii']?'<div class="bodySmallItalic'.($shipTxt?' divDivider':'').'" style="color:#5a7e57;">AK &amp; HI<br />exempt</div>':'';
				$shipTxt.=$row['noShipCanada']||$noShipCanadaPartial?'<div class="bodySmallItalic'.($shipTxt?' divDivider':'').'" style="color:#5a7e57;">'.(!$row['noShipCanada']?'partial<br />':'').'canada<br />exempt</div>':'';
				$shipTxt.=$row['noShipGlobal']?'<div class="bodySmallItalic'.($shipTxt?' divDivider':'').'" style="color:#5a7e57;">global<br />exempt</div>':'';
				$shipTxt.=$row['altShipItem']?'<div class="bodySmallItalic'.($shipTxt?' divDivider':'').'" style="color:#5a7e57;">alt ship</div>':'';
			}
			$returnData.=cellDisplay(array('data'=>$shipTxt/*,'class'=>'bodySmallBold'*/));
		}
		
		#if($_SESSION['masterPrefs']['freeShip']){$returnData.=booleanToggleDisplay(array('DBcol'=>'freeShip','bkgd'=>1,'reverse'=>1));}
		if($_SESSION['masterPrefs']['offerPickup'] && !$canadaAdmin){
			if($row["itemType"]!='physical'&&($row["itemType"]!='multi_type'||$row["noPhysical"])){
				$returnData.=cellDisplay(array('data'=>'<span class="bodySmallLiteGray">n/a</span>'));
			}else{
				$returnData.=booleanToggleDisplay(array('DBcol'=>'pickupOnly','bkgd'=>0,'reverse'=>1));
			}
		}
		
		if($_SESSION['masterPrefs']['relatedItems'] && !$_SESSION['masterPrefs']['hideTagsInput']){
			#$returnData.=assocListDisplay($row["assocItems"],0,array('collapsableMenu'=>1,/*'checkDB'=>'hfahealth_cms_db',*/'checkTable'=>'_estore_items','checkCol'=>'id','dispCol'=>'title'));
			$returnData.=cellDisplay(array('data'=>$row["tags"]?str_replace(",","<br />",$row["tags"]):'','align'=>'center','class'=>'bodySmallBlue','showNone'=>1,'useGray'=>1));
		}
		
		//direct access URL - use category in base URL if requested
		$catURL="";
		if($row['category'] && $_SESSION['masterPrefs']['shopCategorized'] && !$_SESSION['masterPrefs']['shopMultiCats'] && $_SESSION['sitePanels']['_estore_items']['useCatInItemURL']){
			$catData=accessData('categoriesData','_'.$row['category']);if($catData['approved']){$catURL=$catData['lookupURL'];}
		}
		$dLinkData=recordLinkDisplay(1,0,"",0,$catURL);
		#recordLinkDisplay($showDirectLink=0,$showPreviewLink=0,$title="",$hash=0,$catURL="")
		//add a direct add-to-cart link for single option items
		#if($row['invType']=='single'){ 9-16-21 - option select list now available in cart as well so multiple option items can be added direct to cart
			$dirLnk=siteHostURL().'/estore-cart?ia='.urlencode(base64_encode($row['id'].'|add'.($row['itemType']=='custom'&&!empty($row['customOpt'])?'|'.$row['customOpt']:'')));
			$dLinkData=str_replace("<!--endCollapseData-->",'<div style="padding:5px 5px 6px 5px;margin-top:8px;background:#f4f3f3;">Direct add-to-cart link:<br /><a href="'.
			$dirLnk.'" style="font-weight:normal;" target="_blank">'.$dirLnk.'</a></div>',$dLinkData);
		#}
		$returnData.=$dLinkData;
		
		//include any custom processing if requested
		if(@$customProcess && ($_SESSION['sitePanels'][$curPanel]['customOptsTop']!='title'&&$_SESSION['sitePanels'][$curPanel]['customOptsTop']!='images')){$returnData.=customRecordsDisplay($getData);} //added customOptsTop==title for HODAG to get custom opts at top

		#if($_SESSION['masterPrefs']['showBackordered']){$returnData.=booleanToggleDisplay(array('DBcol'=>'backordered','bkgd'=>1,'reverse'=>1));}
		if(!$canadaAdmin){
         #if($_SESSION['masterPrefs']['freeShip']){$returnData.=booleanToggleDisplay(array('DBcol'=>'noFreeShip','bkgd'=>1,'reverse'=>1));}
         if($_SESSION['masterPrefs']['presetCats']['web']){$returnData.=booleanToggleDisplay(array('DBcol'=>'webOnly','bkgd'=>1,'reverse'=>1));}
         if($_SESSION['masterPrefs']['showSalePricing']){
            if($row['salePrice']){$returnData.=booleanToggleDisplay(array('DBcol'=>'onSale','bkgd'=>1,'reverse'=>1));}
            else{$returnData.=cellDisplay(array('data'=>'sale price<br />required','align'=>'center','class'=>'bodySmallLiteGray'));}
         }
         if($showSaleCatOnlyOpt){
            if($row['salePrice'] && $row['onSale']){$returnData.=booleanToggleDisplay(array('DBcol'=>'saleCatOnly','bkgd'=>1,'reverse'=>1));}
            else{$returnData.=cellDisplay(array('data'=>'sale price<br />&amp; on sale<br />required','align'=>'center','class'=>'bodySmallLiteGray'));}
         }
         if($_SESSION['masterPrefs']['presetCats']['clearance']){$returnData.=booleanToggleDisplay(array('DBcol'=>'clearance','bkgd'=>1,'reverse'=>1));}
         if($_SESSION['masterPrefs']['presetCats']['featured']){$returnData.=booleanToggleDisplay(array('DBcol'=>'featured','bkgd'=>1,'reverse'=>1));}
         if($_SESSION['masterPrefs']['mainFeature']){$returnData.=booleanToggleDisplay(array('DBcol'=>'main_feature','bkgd'=>1,'reverse'=>1));}
         
         if($_SESSION['masterPrefs']['usrAcctReqForViewing']){$returnData.=booleanToggleDisplay(array('DBcol'=>'userAcctReq','bkgd'=>1,'reverse'=>1));}
         #elseif($_SESSION['masterPrefs']['usrAcctReqForPricing']){$returnData.=booleanToggleDisplay(array('DBcol'=>'userAcctReq','bkgd'=>1,'reverse'=>1));}
         #elseif($_SESSION['masterPrefs']['usrAcctReqForPurchase']){$returnData.=booleanToggleDisplay(array('DBcol'=>'userAcctReq','bkgd'=>1,'reverse'=>1));}
         if($_SESSION['masterPrefs']['memAcctReqForViewing']){$returnData.=booleanToggleDisplay(array('DBcol'=>'memAcctReq','bkgd'=>1,'reverse'=>1));}
         #elseif($_SESSION['masterPrefs']['memAcctReqForPricing']){$returnData.=booleanToggleDisplay(array('DBcol'=>'memAcctReq','bkgd'=>1,'reverse'=>1));}
         elseif($_SESSION['masterPrefs']['memAcctReqForPurchase']){$returnData.=booleanToggleDisplay(array('DBcol'=>'memAcctReq','bkgd'=>1,'reverse'=>1));}
         
         if($showSoldOutOpt){$returnData.=booleanToggleDisplay(array('DBcol'=>'soldOut','bkgd'=>1,'reverse'=>1));}
         if($showOutOfStockOpt){$returnData.=booleanToggleDisplay(array('DBcol'=>'outOfStock','bkgd'=>1,'reverse'=>1));}
         if(accessData('googleShopFeedToggle')){
            #if($row['itemType']!='physical' && $row['itemType']!='multi_type'){
            if($row['itemType']=='donation'){
               $returnData.=cellDisplay(array('data'=>'n/a','align'=>'center','class'=>'bodySmallLiteGray'));
            }else{
               $returnData.=booleanToggleDisplay(array('DBcol'=>'googleFeedShow','bkgd'=>1,'reverse'=>0));
            }
         }
         if($showInStoreOpt){$returnData.=booleanToggleDisplay(array('DBcol'=>'storeShow','bkgd'=>1,'reverse'=>0));}
         $returnData.=booleanToggleDisplay(array('DBcol'=>'approved','bkgd'=>1,'reverse'=>0));
      }
	break;
	
	}
	//return whatever data was created
	return $returnData;
}

function displaySetup(){
   global $canadaAdmin;
	//call the recordsSetup function to create records display (only in adminPanels)
	if($_SERVER['PHP_SELF']=='/_libs/panel_setup.php'){
		//recordsSetup(showDeleteBtn, showEditBtn, rowSpan (usually set to 1))
		recordsSetup($canadaAdmin?0:1,1,1);
	}
}


?>