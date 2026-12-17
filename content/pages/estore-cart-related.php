<!--additional product or service suggestions/offers-->
<?php
//look for associated products from within the current cart products.  
//create a list of ALL associated products first - including duplicates referenced by different products in the cart (which makes it more likely those will be shown), 
//then remove any products that are already in the cart, next randomly select items to show - stopping when the array is empty, or we've reached the max allowed
if(count($_SESSION['cart']['items'])>0 && $_SESSION['masterPrefs']['relatedItemsCart'] && $_SESSION['masterPrefs']['maxRelatedItems']>0){ #show related items if required and available 

	$ckStr=""; $cartItemIDs=array(); 
   $assocItems=array(); $assocTitle=(intval($_SESSION['masterPrefs']['relatedItemsCart'])==0?$_SESSION['masterPrefs']['relatedItemsCart']:"Related Items").':'; 
	foreach($_SESSION['cart']['items'] as $itmKey => $itemVals){$cartItemIDs[]=$itemVals['id'];}

   //first check for items that MUST be included in the related items - these should ALWAYS be the FIRST items related, before further options below
   if($_SESSION['masterPrefs']['itemNums'] && $_SESSION['masterPrefs']['relatedItemsIncludeExclude']){
      $ckCol=!empty($_SESSION['masterPrefs']['relatedItemsCartSpecific'])?'related_checkout':'related_include';//6-23-24 HODAG - add cart specific related items if required
      $relItems=array(); $relUsed=array(); $relOrder=""; 
      $tRes=processDB('query',"SELECT `".$ckCol."` FROM `_estore_items` WHERE `".$ckCol."`!='' AND `id` IN (".implode(',',$cartItemIDs).")");
      while($tRow=processDB('assoc',$tRes)){
         $includeNums=explode(",",$tRow[$ckCol]); $relInc=0; 
         foreach($includeNums as $includeNum){
            if(in_array($includeNum,$relUsed)){continue;}
            $relUsed[]=$includeNum; $relInc++;
            $relItems['_'.$relInc]['_'.trim($includeNum)]="`itemNum` LIKE '".escapeString(trim($includeNum))."%'".($_SESSION['masterPrefs']['itemMultiOptions']?" OR `invArray` LIKE '%:\"".escapeString(trim($includeNum))."%'":"");
         }
      }#errorLogArray($relUsed);
      //if related items were found, split display between all products in cart, pulling one related item from each cart item and then circling back until max items or out of related items
      if(count($relItems)){#errorLogArray($relItems);
         foreach($relItems as $rInc => $rItems){
            foreach($rItems as $rKey => $rSearch){
               $relOrder.=(!$relOrder?"FIELD(`itemNum`":"").",'".escapeString(substr($rKey,1))."'";
               $ckStr.=($ckStr?" OR ":"").$rSearch;
            }
         }
         if($relOrder){$relOrder.=')';}
      }
   }
   //if no explicitly related items were found, check for items related by tags if available
   if(!$ckStr && !$_SESSION['masterPrefs']['hideTagsInput']){
      $allTags=array();
      $tRes=processDB('query',"SELECT `tags` FROM `_estore_items` WHERE `tags`!='' AND `id` IN (".implode(',',$cartItemIDs).")");
      while($tRow=processDB('assoc',$tRes)){#error_log($tRow['tags']);
         $tags=explode(",",$tRow['tags']);
         //check for tags alone, first, last, or in between other tags
         foreach($tags as $tag){ $tag=trim($tag);
            if($tag && !in_array($tag,$allTags)){ 
               $allTags[]=$tag; 
               $ckStr.=($ckStr?" OR ":"")."`tags`='".$tag."' OR `tags` LIKE '".$tag.",%' OR `tags` LIKE '%,".$tag."' OR `tags` LIKE '%,".$tag.",%'";
            } 
         }
      }
   }

	//now search for related items
	if($ckStr){
		$ckStr="SELECT * FROM `_estore_items` WHERE `approved`='1' AND `myimg_main`!='' AND `storeShow`='1' AND `saleCatOnly`!='1' AND `id` NOT IN(".implode(',',$cartItemIDs).") AND (".$ckStr.')'.
		($_SESSION['masterPrefs']['trackInventory']?" AND `inventory`>'".intval($_SESSION['masterPrefs']['inventoryHideGlobal'])."' OR `itemType`!='physical'":"").
		#($_SESSION['masterPrefs']['showBackordered']?" AND `backordered`!='1'":"").
		($_SESSION['masterPrefs']['usrAcctReqForViewing']&&!$_SESSION['usract']['id']?" AND `userAcctReq`!='1'":"").
		($_SESSION['masterPrefs']['memAcctReqForViewing']&&!$_SESSION['usract']['memStoreAccess']?" AND `memAcctReq`!='1'":"").
		(!$_SESSION['masterPrefs']['relatedSaleItems']?" AND `onSale`!='1'":"").
      ($_SESSION['masterPrefs']['canadaContentByIP'] && $_SESSION['canadaIP']?" AND `noShipCanada`!='1'":""). //7-11-24 HODAG - only Canada products on Canada site
		" ORDER BY ".(!empty($relOrder)?$relOrder:'RAND()')." LIMIT ".$_SESSION['masterPrefs']['maxRelatedItems'];
		#error_log($ckStr);
		$ascRes=processDB('query',$ckStr); while($ascRow=processDB('assoc',$ascRes)){$assocItems[]=$ascRow;}
	}	
	//if any associated items were found, continue 
	if(count($assocItems)>0){ ?>
		<div id="shopPopRelatedElements">
			<div id="shopPopRelatedTitle"><?php print $assocTitle; ?></div>
			<div id="shopPopRelatedItems">
				<?php
				//rset thumbnail setup variables
				$pInc=1; $pBreak=$_SESSION['masterPrefs']['itemsPerRow']; $thumbRows=0; $thumbsTotal=0; $mainFeatureUsed=0; $useItemDefURL=1;
            $skipSubCatURL=1; $relatedItemsSetup=1; //$relatedItemsSetup may be used in estore-content-thumbs for any related items specific setup
				//setup each item thumbnail
				foreach($assocItems as $sRow){require('estore-content-thumbs.php');}
				?>
            <div class="clearBoth" style="clear:both;"></div><!--for backward compatability-->
			</div>
	   </div><?php 
	}
} //close related items
?>
