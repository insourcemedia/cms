<?php #5/10/21 for CavCom - GOOGLE Structured Data include - adds structured data JSON-LD to site where applicable

#error_log($area.', '.$page.', '.$pID.', '.$rID.', '.count($rData));
$siteRoot=siteHostURL();
$gsData=accessData('googleStructuredData'); //array of JSON-LD blocks to add

if($homePg){
   if($gsData['logo']||$gsData['organization']||$gsData['business']){ ## COMPANY LOGO updated to ORGANIZATION DATA 7/23/25 NJ - https://developers.google.com/search/docs/appearance/structured-data/organization ##
      $addr=array();
      if(!empty($_SESSION['masterPrefs']['orgAddress'])){
         $addr1=explode("\n",trim($_SESSION['masterPrefs']['orgAddress'])); //ASSUMING orgAddress has been entered as 3 LINES
         $addr2=explode(',',$addr1[1]); $addr=array($addr1[0],$addr2[0],$addr2[1],$addr1[2]);
      }
      print '
      <script type="application/ld+json">
         {
            "@context": "https://schema.org",
            "@type": "Organization",
            "name": "'.$_SESSION['masterPrefs']['orgTitle'].'",'.
            ($_SESSION['masterPrefs']['orgLegalName']?"\n".'"legalName": "'.$_SESSION['masterPrefs']['orgLegalName'].'",':'').'
            "url": "'.$siteRoot.'",'.
            ($_SESSION['masterPrefs']['orgDesc']||$_SESSION['masterPrefs']['description']?"\n".'"description": "'.str_replace('"','&quot;',($_SESSION['masterPrefs']['orgDesc']?$_SESSION['masterPrefs']['orgDesc']:$_SESSION['masterPrefs']['description'])).'",':'').
            ($_SESSION['masterPrefs']['orgSlogan']?"\n".'"slogan": "'.str_replace('"','&quot;',$_SESSION['masterPrefs']['orgSlogan']).'",':'').
            ($_SESSION['masterPrefs']['orgFoundingDate']?"\n".'"foundingDate": "'.date("Y-m-d",strtotime($_SESSION['masterPrefs']['orgFoundingDate'])).'",':'').
            ($_SESSION['masterPrefs']['orgSocialPages']?"\n".'"sameAs": ["'.str_replace("\n",'",'."\n".'"',trim($_SESSION['masterPrefs']['orgSocialPages'])).'"],':'').
            (!empty($addr)?"\n".'"address": {
               "@type": "PostalAddress",
               "streetAddress": "'.trim($addr[0]).'",
               "addressLocality": "'.trim($addr[1]).'",
               "addressRegion": "'.trim($addr[2]).'",
               "postalCode": "'.trim($addr[3]).'",
               "addressCountry": "US"
            },':'').
            (accessData('estoreActive')?//contactPoint and brand are for sites with ecommerce
            ($_SESSION['masterPrefs']['orgPhone']||$_SESSION['masterPrefs']['orgEmail']?'
            "contactPoint": [{
               "@type": "ContactPoint",
               "contactType": "Customer Service",
               '.($_SESSION['masterPrefs']['orgPhone']?'"telephone": "+1-'.str_replace('.','-',trim($_SESSION['masterPrefs']['orgPhone'])).'",':'').'
               '.($_SESSION['masterPrefs']['orgEmail']?'"email": "'.decryptData(accessData('encstr'),$_SESSION['masterPrefs']['orgEmail']).'",':'').'
               "areaServed": "US"
            }],':'').'
            "brand": {
               "@type": "Brand",
               "name": "'.$_SESSION['masterPrefs']['orgTitle'].'",
               "logo": "'.$siteRoot.(empty($gsData['logo'])||$gsData['logo']==1?'/_images/logos/share.jpg':$gsData['logo']).'"
            },': //non-store contact info
            ($_SESSION['masterPrefs']['orgPhone']?"\n".'"telephone": "+1-'.str_replace('.','-',$_SESSION['masterPrefs']['orgPhone']).'",':'').
            ($_SESSION['masterPrefs']['orgEmail']?"\n".'"email": "'.decryptData(accessData('encstr'),$_SESSION['masterPrefs']['orgEmail']).'",':'')
            )/*close estoreActive check*/.'
            "logo": "'.$siteRoot.(empty($gsData['logo'])||$gsData['logo']==1?'/_images/logos/share.jpg':$gsData['logo'])./*close with logo EVEN IF this is a store with a brand schema section that has its own logo entry*/'"
         }
      </script>';
   } 
   /* //7-30-25 - per Google, LocalBusiness is meant mostly for businesses with a physical location, for use with maps, etc.  but physical address can be added to org schema too
   if($gsData['business']){ ## LOCAL COMPANY DATA - https://developers.google.com/search/docs/data-types/local-business ##
      $addr1=explode("\n",trim($_SESSION['masterPrefs']['orgAddress'])); //ASSUMING orgAddress has been entered as 3 LINES
      $addr2=explode(',',$addr1[1]); $addr=array($addr1[0],$addr2[0],$addr2[1],$addr1[2]);
      print '
      <script type="application/ld+json">
         {
            "@context": "https://schema.org",
            "@type": "'.($gsData['business']==1?'LocalBusiness':$gsData['business']).'",
            "@id": "'.$siteRoot.'/jsonld",
            "name": "'.$_SESSION['masterPrefs']['orgTitle'].'",
            "address": {
               "@type": "PostalAddress",
               "streetAddress": "'.trim($addr[0]).'",
               "addressLocality": "'.trim($addr[1]).'",
               "addressRegion": "'.trim($addr[2]).'",
               "postalCode": "'.trim($addr[3]).'",
               "addressCountry": "US"
            },'.($_SESSION['masterPrefs']['orgDesc']||$_SESSION['masterPrefs']['description']?'
            "description": "'.str_replace('"','&quot;',($_SESSION['masterPrefs']['orgDesc']?$_SESSION['masterPrefs']['orgDesc']:$_SESSION['masterPrefs']['description'])).'",':'').'
            "telephone": "+1-'.str_replace('.','-',$_SESSION['masterPrefs']['orgPhone']).'",
            "image": "'.$siteRoot.(empty($gsData['logo'])||$gsData['logo']==1?'/_images/logos/share.jpg':$gsData['logo']).'"
         }
      </script>';
   }*/
   if($gsData['search']){ ## WEBSITE SEARCH ENGINE - https://developers.google.com/search/docs/data-types/sitelinks-searchbox ##
      print '
      <script type="application/ld+json">
         {
            "@context": "https://schema.org",
            "@type": "WebSite",
            "url": "'.$siteRoot.'",
            "potentialAction": {
               "@type": "SearchAction",
               "target": "'.$siteRoot.($gsData['search']==1?'/search?st=':$gsData['search']).'{search_term_string}",
               "query-input": "required name=search_term_string"
            }
         }
      </script>';
   }
}//close homepage JSON-LD
if($gsData['faqs'] && ($page==$gsData['faqs'] || strpos($gsData['faqs'],'catCol__')!==false || !empty($pData['faqCat'])) && !$rID && !$rData){#error_log('faqs'); ## ALL FAQS - setup for TLC Jobs 11-9-22 // faqCat added for NoseJammer estore category page FAQs 9-16-26
   $fCatCol=strpos($gsData['faqs'],'catCol__')!==false?str_replace('catCol__','',$gsData['faqs']):(!empty($pData['faqCat'])?'faqCat':""); #error_log('fCatCol: '.$fCatCol);
   if(!$fCatCol || $pData[$fCatCol]){
      $altDbOpen=accessData('altTableDbCheck','connect','faqs'); //check for an alternate DB connection for the current table
      $fqRes=processDB('query',"SELECT * FROM `faqs` WHERE `approved`='1'".($fCatCol?" AND `category`='".$pData[$fCatCol]."'":"").(!empty($_SESSION['sitePanels']['faqs']['assetOps']['filter'])?' AND '.$_SESSION['sitePanels']['faqs']['assetOps']['filter']:'')." ORDER BY `dispOrder`+0 ASC");
      if($altDbOpen){connectDB();$altDbOpen=0;} //close altDB connection
      if(processDB('rowCt',$fqRes)>0){$schm=array();
         while($fqRow=processDB('assoc',$fqRes)){
            $schm[]='{
            "@type": "Question",
            "name": "'.jsonTextPrep($fqRow['title'],'UTF-8').'",
            "acceptedAnswer": {
               "@type": "Answer",
               "text": "'.jsonTextPrep($fqRow['actionContent'],'UTF-8').'"
            }}';
         }
         print '
         <script type="application/ld+json">
            {
               "@context": "https://schema.org",
               "@type": "FAQPage",
               "mainEntity": [
                  '.implode("\n,\n",$schm).'
               ]
            }
         </script>';
      }
   }
}
if($gsData['faqs'] && $page==$gsData['faqs'] && $rID && $rData){ ## SINGLE FAQ PAGE - https://developers.google.com/search/docs/data-types/faqpage ## 
   print '
   <script type="application/ld+json">
      {
         "@context": "https://schema.org",
         "@type": "FAQPage",
         "mainEntity": [{
            "@type": "Question",
            "name": "'.str_replace('"','&quot;',$rData['title']).'",
            "acceptedAnswer": {
               "@type": "Answer",
               "text": "'.str_replace('"','&quot;',$rData['actionContent']).'"
            }
         }]
      }
   </script>';
}
//https://developers.google.com/search/docs/appearance/structured-data/job-posting
if($gsData['jobs'] && ((is_array($gsData['jobs']) && in_array($page,$gsData['jobs']) || $page==$gsData['jobs'])) /*&& $rID && $rData*/){ ## JOB POSTING - setup for TLC JOBS site 11-1-22 ## schemaSameAs set up for TLC Jobs
   $schemaLogo='/_images/logos/schema.png';if(!file_exists($_SERVER['DOCUMENT_ROOT'].$schemaLogo)){$schemaLogo="";}
   if(!$rData){$rData=$pData;} //TLC Job detail info is in the pData array rather than rData
   if(!empty($rData['title'])){
      $addr1=explode("\n",trim($_SESSION['masterPrefs']['orgAddress'])); //ASSUMING orgAddress has been entered as 3 LINES
      $addr2=explode(',',$addr1[1]); $addr=array($addr1[0],$addr2[0],$addr2[1],$addr1[2]); 
      print '
      <script type="application/ld+json">
         {
            "@context": "http://schema.org/",
            "@type": "JobPosting",
            "title" : "'.str_replace('"','&quot;',str_replace("\n"," ",str_replace("\r\n"," ",$rData['title']))).'",'.
            ($rData['summary']?'"description" : "'.str_replace('"','&quot;',str_replace("\n"," ",str_replace("\r\n"," ",$rData['summary']))).'",':'').'
            "datePosted" : "'.date('Y-m-d',($rData['startDate']?$rData['startDate']:$rData['tStamp'])).'",'.
            ($rData['endDate']?'"validThrough": "'.date('Y-m-d',$rData['endDate']).'",'."\n":'').'
            "hiringOrganization": {
               "@type": "Organization",'.
               ($_SESSION['masterPrefs']['schemaSameAs']?"\n".'"sameAs": "'.$_SESSION['masterPrefs']['schemaSameAs'].'",':'').'
               "name": "'.$_SESSION['masterPrefs']['orgTitle'].'"'.
               ($schemaLogo?",\n".'"logo": "'.siteHostURL().$schemaLogo.'"':'').'
            },
            "employmentType": ["'.($rData['empType']?$rData['empType']:'FULL_TIME').'"],'.
            ($rData['noLocation']?'':'
            "jobLocation": {
               "@type": "Place",
               "address": {
                  "streetAddress": "'.trim($addr[0]).'",
                  "addressLocality": "'.trim($addr[1]).'",
                  "addressRegion": "'.trim($addr[2]).'",
                  "postalCode": "'.trim($addr[3]).'",
                  "addressCountry": "US"
               }
            }').
            ($rData['pay'] && intval($rData['pay'])>0?',
            "baseSalary": {
               "@type": "MonetaryAmount",
               "currency": "USD",
               "value": {
                  "@type": "QuantitativeValue",
                  "value": '.intval($rData['pay']).',
                  "unitText": "'.($rData['payInterval']?$rData['payInterval']:"YEAR").'"
               }
            }':'').
            ($rData['responsibilities']?',
            "responsibilities": "'.str_replace('"','&quot;',str_replace("\n"," ",str_replace("\r\n"," ",$rData['responsibilities']))).'"':'').
            ($rData['qualifications']?',
            "qualifications": "'.str_replace('"','&quot;',str_replace("\n"," ",str_replace("\r\n"," ",$rData['qualifications']))).'"':'').'
         }
      </script>';
   }
} //close job posting
if($gsData['articles'] && $rID && $rData && ((is_array($gsData['articles']) && in_array($page,$gsData['articles'])) || (!is_array($gsData['articles']) && $page==$gsData['articles']))){ ## ARTICLE - https://developers.google.com/search/docs/data-types/article ## 
   //if no discreet article image was provided, attempt to pull one from the content
   $artImg=$rData['libimg_1']?$rData['libimg_1']:$rData['myimg_1'];
   //TLI 11-6-26 - if the meta image is an uploaded image, rather than an _images dir image, assume it may have come from a gallery collection for this page
   if(!$artImg && !empty($pgMetaData['image']) && strpos($pgMetaData['image'],'_uploads')!==false){ 
      $artImg=str_replace($siteRoot,'',$pgMetaData['image']); //make sharing image relative - siteRoot re-added below
   }
   //if no art image, check content for an art image
   if(!$artImg && !empty($rData['actionContent'])){
      $imgCk=explode('/_uploads/_image_uploads/',$rData['actionContent'],2);
      if(count($imgCk)>1){
         $imgCk=explode('"',$imgCk[1],2);
         $artImg='/_uploads/_image_uploads/'.$imgCk[0]; #error_log($artImg);
      }
   }
   print '
   <script type="application/ld+json">
      {
         "@context": "https://schema.org",
         "@type": "'.($page=='blog'||(!empty($gsData['blogPage'])&&$gsData['blogPage']==$page)?'BlogPosting':'NewsArticle').'",
         "headline": "'.str_replace('"','&quot;',$rData['title']).'",'.
         (!empty($rData['author'])?'
         "author": {
            "@type": "Person",
            "name": "'.$rData['author'].'"
          },':'').
         ($artImg?'
         "image": [
            "'.$siteRoot.$artImg.'"
         ],':'').'
         "datePublished": "'.date(DATE_ISO8601,$rData['tStamp']).'",'.
         ($rData['revDate']?'
         "dateModified": "'.date(DATE_ISO8601,$rData['revDate']).'",':'').'
         "publisher": {
            "@type": "Organization",
            "name": "'.$_SESSION['masterPrefs']['orgTitle'].'",
            "logo": {
               "@type": "ImageObject",
               "url": "'.$siteRoot.'/_images/logos/share.jpg"
            }
         }'.
         (!empty($rData['summary'])?',
         "articleBody": "'.str_replace('"','&quot;',$rData['summary']).'"':'').'
      }
   </script>';
} 
if($gsData['videos'] && $page==$gsData['videos']){ ## VIDEO - https://developers.google.com/search/docs/data-types/video ## 
   $vRes=processDB('query',"SELECT * FROM `_media_uploads` WHERE `isMedia`='1' AND `sourceType`='upload' AND `myimg_src`!='' AND `description`!='' AND `libfile_1` LIKE '%.mp4%' AND `approved`='1' ORDER BY `title` ASC");
   while($vRow=processDB('assoc',$vRes)){ 
      print '
      <script type="application/ld+json">
         {
            "@context": "https://schema.org",
            "@type": "VideoObject",
            "name": "'.str_replace('"','&quot;',$vRow['title']).'",
            "description": "'.str_replace('"','&quot;',$vRow['description']).'",
            "thumbnailUrl": [
               "'.$siteRoot.$vRow['myimg_src'].'"
               ],
            "uploadDate": "'.date(DATE_ISO8601,$vRow['tStamp']).'",
            "contentUrl": "'.$siteRoot.$vRow['libfile_1'].'"
         }
      </script>';
   } //close video records while loop
} 
if($gsData['products'] && $shopDetailPg){  ## PRODUCT PAGE - https://developers.google.com/search/docs/data-types/product ## 
   if(!$sRow){$sRow=processDB('queryAssoc',"SELECT _estore_items.* FROM _estore_items WHERE _estore_items.lookupURL='".escapeString($sItem)."' AND _estore_items.approved='1' LIMIT 1");}
   if($sRow['approved']){ //make sure this product is actually published
      $offerType='Offer';
      $saleItem=$sRow['onSale']&&$sRow['salePrice']?1:0;
      if($sRow['invType']=='multiple'){
         $lowPrice=$highPrice=$saleItem?$sRow['salePrice']:$sRow['price']; #$lowPrice=$highPrice=$sRow['price'];
         $itemOpts=unserialize($sRow['invArray'],['allowed_classes'=>false]);
         foreach($itemOpts as $t=>$itm){
            $itmP=$saleItem?$sRow['salePrice']:$sRow['price']; //relative item prices will follow sale price if item is on sale
            if($itm['price'] && $itm['dir']=='more'){$itmP+=floatval($itm['price']);}
            if($itm['price'] && $itm['dir']=='less'){$itmP-=floatval($itm['price']);}
            if($itm['price'] && $itm['dir']=='fixed'){$itmP=floatval($itm['price']);}
            if($itmP<$lowPrice){$lowPrice=$itmP;}
            if($itmP>$highPrice){$highPrice=$itmP;}
         }
         if($lowPrice!=$highPrice){$offerType='AggregateOffer';} //ONLY create aggregate offer type if there are price variations between the selectable options
         ## NOTE - should AggregateOffer be used if item numbers are in use and there are separate item numbers for item options?? ##
      }
      $desc=explode('</p>',trim(str_replace('<p>&nbsp;</p>','',$sRow['description']))); $desc=str_replace('<p>','',$desc[0]); //only use the first paragraph of description content
      //2-20-25 NJ - if flat rate shipping is being used include cost of the first shipping option in schema - also used in google-shop-feed.php
      $fixedShipRate=0; $fixedShipTitle="";
      if(empty($sRow['pickupOnly']) && ($sRow['itemType']='physical' || (accessData('googleShopFeedToggle') && $sRow['itemType']='multi_type'))){ //only include this data for shippable items
         if(accessData('flatRateShipping') && !empty($_SESSION['masterPrefs']['flatShipRates'])){ 
            $rates=explode("\n",trim($_SESSION['masterPrefs']['flatShipRates']));
            if(!empty($rates)){ //use only first shipping option
               $rate=explode('=',$rates[0]); 
               $fixedShipTitle=explode('|',trim($rate[0]??'Standard')); //not currently used in schema below
               $fixedShipTitle=$fixedShipTitle[0]; //remove possible additional delivery time values form title (HODAG)
               $fixedShipRate=trim($rate[1]??'');
            }
         }
      }
      $prodURL=explode('?',$_SERVER['REQUEST_URI']);//remove any query string to get the base product URL for schema use below
      print '
      <script type="application/ld+json">
         {
            "@context": "https://schema.org/",
            "@type": "Product",
            "name": "'.str_replace("\n"," ",str_replace("\r\n"," ",str_replace('"','&quot;',$sRow['title']))).'",
            "image": [
               "'.$siteRoot.$sRow['myimg_main'].'"
               ],
            "description": "'.podcastTextPrep($desc,0,1,1).'",'.
            ($_SESSION['masterPrefs']['itemNums'] && $sRow['itemNum']?"\n".'"sku": "'.$sRow['itemNum'].'",':'').
            ($_SESSION['masterPrefs']['itemUPCs'] && $sRow['itemUPC']?"\n".'"gtin": "'.$sRow['itemUPC'].'",':'').'
            "brand": {
               "@type": "Brand",
               "name": "'.str_replace("\n"," ",str_replace("\r\n"," ",$_SESSION['masterPrefs']['orgTitle'])).'"
            },
            "offers": {
               "@type": "'.$offerType.'",
               "url": "'.$siteRoot.$prodURL[0].'",
               "priceCurrency": "USD",'.
               ($offerType=='Offer'?'
               "price": "'.($saleItem?$sRow['salePrice']:$sRow['price']).'",'.($saleItem?/*'
               "priceValidUntil" : "'.date("Y-m-d",strtotime("+ 2 months")).'",':'') ## IS IT MORE HARMFUL THAN GOOD TO HAVE A RANDOM FUTURE DATE FOR THIS? ##
               "salePrice" : "'.$sRow['salePrice'].'",':'') ## THIS DOES NOT SEEM TO BE IMPLEMENTED ## */'
               "priceSpecification": {
                  "@type": "PriceSpecification",
                  "priceType": "https://schema.org/ListPrice",
                  "price": "'.$sRow['price'].'", 
                  "priceCurrency": "USD"
                },':''):'
               "lowPrice": "'.number_format($lowPrice,2,'.',',').'",
               "highPrice": "'.number_format($highPrice,2,'.',',').'",
               "offerCount": "'.count($itemOpts).'",').'
               "availability": "https://schema.org/'.($sRow['outOfStock']?'OutOfStock':'InStock').'",
               "itemCondition": "https://schema.org/NewCondition"
            }'.
            (!empty($fixedShipRate)?",".'
            "shippingDetails": {
               "@type": "OfferShippingDetails",
               "shippingRate": {
                  "@type": "MonetaryAmount",
                  "value": "'.$fixedShipRate.'",
                  "currency": "USD"
               }
            }':'').'
         }
      </script>';
      /* ADDITIONAL POTENTIAL SHIPPING INFO
      ,
      "deliveryTime": {
      "@type": "ShippingDeliveryTime",
      "handlingTime": {
         "@type": "QuantitativeValue",
         "minValue": 1,
         "maxValue": 2,
         "unitCode": "DAY"
      },
      "transitTime": {
         "@type": "QuantitativeValue",
         "minValue": 3,
         "maxValue": 5,
         "unitCode": "DAY"
      }
      },
      "shippingDestination": {
      "@type": "DefinedRegion",
      "addressCountry": "US"
      }
      */
   } //close product approved if/then
} //close products
if($gsData['breadcrumbs']){ ## BREADCRUMBS - https://developers.google.com/search/docs/data-types/breadcrumb ##
   if($shopPg && ($shopCatPg || $shopDetailPg)){ //create breadcrumb trails for store items, include category level if it exists
      #error_log(prepActionLink($sRow['id'],$sRow['action'],"hrefAbs",$sRow['lookupURL'],"",$sRow['catURL'])); error_log($sRow['catURL']); 
      #errorLogArray($sRow);
      print '
      <script type="application/ld+json">
         {
            "@context": "https://schema.org",
            "@type": "BreadcrumbList",
            "itemListElement": 
            [{
               "@type": "ListItem",
               "position": 1,
               "name": "Store",
               "item": "'.$siteRoot.'/estore"
            }'.
            ($shopCatPg || !empty($sRow['catURL'])?',
            {
               "@type": "ListItem",
               "position": 2,
               "name": "'.($shopCatPg?$scRow['title']:$sRow['catTitle']).'",
               "item": "'.$siteRoot.'/estore/'.($shopCatPg?$scRow['lookupURL']:$sRow['catURL']).'"
            }':'').
            ($shopDetailPg?',
            {
               "@type": "ListItem",
               "position": '.($sRow['catURL']?3:2).',
               "name": "'.str_replace("\n"," ",str_replace("\r\n"," ",str_replace('"','&quot;',$sRow['title']))).'",
               "item": "'.$siteRoot.'/estore/'.(!empty($sRow['catURL'])?$sRow['catURL']:'all').'/'.$sRow['lookupURL'].'"
            }':'').']
         }
      </script>';
   }elseif($gsData['breadcrumbs']=='all' && !empty($area)){ //6-15-26 Cavcom - use only on at least a level 2 page
      setupSidenav(); //setupSidenav() function creates L2 and L3 parent markers, and will not have been run prior to this point
      #error_log('pData[id]: '.$pData['id'].', rData[id]: '.$rData['id']); #error_log($rawNavData['_'.$L2parentID]['pgAction']); #error_log('area: '.$area.', page: '.$page);
      $pInc=1; ## NOTE - top level breadcrumb is NOT NEEDED but used here for cenvenience since exactly which subpages exist is unknown
      print '
      <script type="application/ld+json">
         {
            "@context": "https://schema.org",
            "@type": "BreadcrumbList",
            "itemListElement": 
            [{
               "@type": "ListItem",
               "position": '.($pInc++).',
               "name": "Home",
               "item": "'.$siteRoot.'/"
            }'.
            (!empty($L2parentID) && strpos(($rawNavData['_'.$L2parentID]['pgAction']??""),"#")===false?',
            {
               "@type": "ListItem",
               "position": '.($pInc++).',
               "name": "'.str_replace("\n"," ",str_replace("\r\n"," ",str_replace('"','&quot;',$rawNavData['_'.$L2parentID]['title']))).'",
               "item": "'.$siteRoot.$rawNavData['_'.$L2parentID]['pgAction'].'"
            }':'').
            (!empty($L3parentID) && strpos(($rawNavData['_'.$L3parentID]['pgAction']??""),"#")===false?',
            {
               "@type": "ListItem",
               "position": '.($pInc++).',
               "name": "'.str_replace("\n"," ",str_replace("\r\n"," ",str_replace('"','&quot;',$rawNavData['_'.$L3parentID]['title']))).'",
               "item": "'.$siteRoot.$rawNavData['_'.$L3parentID]['pgAction'].'"
            }':'').
            (!empty($pData['id']) && strpos(($rawNavData['_'.$pData['id']]['pgAction']??""),"#")===false?',
            {
               "@type": "ListItem",
               "position": '.($pInc++).',
               "name": "'.str_replace("\n"," ",str_replace("\r\n"," ",str_replace('"','&quot;',$rawNavData['_'.$pData['id']]['title']))).'",
               "item": "'.$siteRoot.$rawNavData['_'.$pData['id']]['pgAction'].'"
            }':'').
            (!empty($rData) && !empty($rData['id']) && (!empty($rData['title']) || !empty($rData['name']))?',
            {
               "@type": "ListItem",
               "position": '.($pInc++).',
               "name": "'.str_replace("\n"," ",str_replace("\r\n"," ",str_replace('"','&quot;',(!empty($rData['title'])?$rData['title']:$rData['name'])))).'",
               "item": "'.$siteRoot.$curRelURLNoVars.'"
            }':'').
            ']
         }
      </script>';
   }
}
//6-25-26 Redeemer Bozeman
# https://www.google.com/search?q=schema.org+strucutre+for+sermon+records&rlz=1C5CHFA_enUS1087US1088&oq=schema.org+strucutre+for+sermon+records&gs_lcrp=EgZjaHJvbWUyBggAEEUYOTIJCAEQIRgKGKABMgkIAhAhGAoYoAEyCQgDECEYChigATIJCAQQIRgKGKAB0gEIOTQwNWowajeoAgiwAgHxBfMBSzG1huHg8QXzAUsxtYbh4A&sourceid=chrome&ie=UTF-8
if($gsData['sermons'] && $page==$gsData['sermons']){#error_log('here!');  
   if(!$rData){$rData=$pData;} #errorLogArray($rData); //podcastTextPrep($pTxt,$addCData=0,$noHTML=0,$noLineBreaks=0,$isURL=0)
   $vidURL="";$thumbURL="";
   if(!empty($rData['embedCode'])){ //FOR NOW WE ASSUME YOUTUBE VIDEOS
      $vidURL=explode('http',$rData['embedCode'],2);
      $vidURL2=explode('?',$vidURL[1],2);
		$vidURL=explode('embed/',$vidURL2[0]);
      $vidCode=$vidURL[1];
		$vidURL="https://www.youtube.com/watch?v=".$vidCode;
      $thumbURL="https://img.youtube.com/vi/".$vidCode."/maxresdefault.jpg"; //get thumbnail too
   }
   //podcastTextPrep($pTxt,$addCData=0,$noHTML=0,$noLineBreaks=0,$isURL=0,$noCharConvert=0)
   print '
   <script type="application/ld+json">
   {
      "@context": "https://schema.org",
      "@type": "CreativeWork",
      "name": "'.podcastTextPrep($rData['title'],0,1,1,0,1).'",'.(empty($rData['description'])?'':'
      "description": "'.podcastTextPrep($rData['description'],0,1,1,0,1).'",')./*'
      "about": [
        {
          "@type": "Thing",
          "name": "Perseverance"
        },
        {
          "@type": "Thing",
          "name": "Faith"
        }
      ],*/'
      "author": {
        "@type": "Person",
        "name": "'.podcastTextPrep($rData['speaker'],0,1,1,0,1).'"
      },
      "datePublished": "'.date(DATE_ISO8601,$rData['tStamp']).'",
      "publisher": {
        "@type": "Church",
        "name": "'.podcastTextPrep($_SESSION['masterPrefs']['orgTitle'],0,1,1,0,1).'",
        "location": {
          "@type": "Place",
          "name": "'.podcastTextPrep($_SESSION['masterPrefs']['orgAddress'],0,1,1,0,1).'"
        }
      },'.(empty($rData['libfile_media'])&&empty($vidURL)?'':'
      "associatedMedia": [
        {'.(empty($vidURL)?'':'
          "@type": "VideoObject",
          "name": "'.podcastTextPrep($rData['title'],0,1,1,0,1).'",'.(empty($rData['description'])?'':'
          "description": "'.podcastTextPrep($rData['description'],0,1,1,0,1).'",').'
          "contentUrl": "'.$vidURL.'",
          "uploadDate": "'.date(DATE_ISO8601,$vRow['tStamp']).'"'.
          (empty($thumbURL)?'':',
          "thumbnailUrl": "'.$thumbURL.'"')./*,
          "duration": "PT45M"*/'
        }').(empty($rData['libfile_media'])?'':',
        {
          "@type": "AudioObject",
          "name": "'.podcastTextPrep($rData['title'],0,1,1,0,1).'",'.(empty($rData['description'])?'':'
          "description": "'.podcastTextPrep($rData['description'],0,1,1,0,1).'",').'
          "contentUrl": "'.$siteRoot.$rData['libfile_media'].'",
          "uploadDate": "'.date(DATE_ISO8601,$vRow['tStamp']).'"'./*,
          "duration": "PT45M"*/'
        }')).'
      ]'./*,
      "transcript": "Welcome everyone. Today we are looking at..."*/'
    }
   </script>';
} 
?>