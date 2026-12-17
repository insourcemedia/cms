<?php #script to process and display built-in overlay content, NOT shadowbox overlay content

//unpack and reset variables if this script is being called on its own
if(strpos($_SERVER['REQUEST_URI'],'/overlay.php')!==false){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	//clean any provided variables
	#$varList=array('tp','id','tbl','rt','act');
	//unpack any provided request variables
	foreach($_REQUEST as $key => $val){if($key!='PHPSESSID' && !intval($key)){
		$$key=$reqVars[$key]=checkSlashes($val,0,0,0,0,1,0); #error_log($key.' : '.$reqVars[$key]);
	}}
	//reset variables
	$title=""; $content=""; $header=""; $footer=""; $showClose=1;
}
//set some site specific identifiers as needed for very specific alts below
//11-26-23 - _setup.php provided pointers for extra or alternative overlay content layout setup for the current site
$olAlts=!empty(accessData('overlayAlts'))?accessData('overlayAlts'):array();
$olNavExtras=in_array('navExtras',$olAlts)?1:0;
$olNavCloseTitle=in_array('navCloseTitle',$olAlts)?1:0;
$olPageTitle=in_array('pageTitle',$olAlts)?1:0;

$customOverlayFile=0;
if(file_exists($_SERVER['DOCUMENT_ROOT']."/content/pages/overlay-custom.php")){ //if an overlay custom script is available, require it here (added for MAS)
	$customOverlayFile=1; require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/overlay-custom.php");
}

//route for content setup - if $content has value anv $customFileFound==1, assume content was already generated and skip this
if(!$customOverlayFile||!$content){
   switch($tbl){ 
      case 'GDPR':
         $reqVars['gd_rt']='options';
         require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_plugins/GDPR.php");
      break;
      case 'store-item-form-complete': #error_log('store-item-form-complete overlay, itmkey: '.$reqVars['itmkey'].', pwd: '.$reqVars['subpwd']); //SMEI - ability to add form submission requirements for individual store items
         $_SESSION['cart']['items'][$reqVars['itmkey']]['formSub']=$reqVars['subpwd']; #fbIframePswd
      break;
      case 'store-item-form-req': //SMEI - ability to add form submission requirements for individual store items
         //error_log($id);
         $itmFmID=explode('|',$id); $itmKey=$itmFmID[0]; $fID=$itmFmID[1]; $fmCheckout=$itmFmID[2]; 
         $fbInclude=1; $fbIframeSubmit=1; $fbIframeNoReload=1; $fbIframeAnimateDivs=1; $fbInOverlay=$tp; #$fbIframeReloadURL=$_SERVER['REQUEST_URI']; 
         ob_start(); ?>
         <script>
            function fbIframeResultPostProcessCustom(fbIframeSubmitOK,fbIframeSubmitType,fbIframeFormID,fbIframePswd,fbIframeFormTitle,fbIframeResAlert){
               if(fbIframeSubmitOK){ //console.log('fbIframeResultProcessCustom, fbIframePswd: '+fbIframePswd+', fbIframeSubmitOK: '+fbIframeSubmitOK);
                  $.get("/content/pages/overlay.php?tbl=store-item-form-complete",{itmkey:'<?php print $itmKey; ?>',subpwd:fbIframePswd},function(ret){});
                  $("#itmFormReq_<?php print alphaNumOnly($itmKey,0,1,1,1); ?>").remove();
                  <?php if(!empty($fmCheckout)){ ?>
                     //hidePopDiv('<?php print $tp; ?>'); //DONT hide pop div here - if a large pop div, screen scrolls unpleasantly
                     $("#<?php print $tp; ?>PopScrollDiv #fbPageContainerDiv").css({display:'none'});
                     $("#<?php print $tp; ?>PopContentDiv").css({opacity:0});
                     $("#fbIframeAlertContainer").css({display:'none',visibility:'hidden'}); 
                     cartNav('shipping');
                  <?php }else{ ?>
                     hidePopDiv('<?php print $tp; ?>');
                  <?php } ?>
               }
            }
         </script>
         <?php
         require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/forms.php');
         $content.=ob_get_clean();
      break;
      case 'membership-trial-terms-accepted': //DBH
         $_SESSION['cart']['items']['itemMembership']['memTermsAccepted']=1; 
         //combine notes (same as in estore-content-functions.php)
         $nts=array(); $ntCk=array('freeTrialNote','pmtStartNote','autoRenewNote');
         foreach($ntCk as $nt){if(!empty($_SESSION['cart']['items']['itemMembership'][$nt])){$nts[]=$_SESSION['cart']['items']['itemMembership'][$nt];}}
         $_SESSION['cart']['items']['itemMembership']['notes']=implode('<br />',$nts);
         checkMemFreeTrialOpts(); //run here to update payment delay if needed - ignore any returned alerts
         exit;
      break;
      case 'membership-trial-terms': #error_log('act: '.$act); //DBH
         $itemVals=$_SESSION['cart']['items']['itemMembership'];
         $content=$_SESSION['masterPrefs']['memFreeTrial'.($act=='offer'?'Offer':'').'Terms'];
         if(empty($content)){
            $content='<h5>Membership Free Trial</h5>
            <p>Your #TRIALDAYS# day free trial membership will begin immediately after checkout. 
            After the trial period ends on #TRIALEND#, you will be charged #MEMCOST#. 
            You may cancel your membership at anytime in your user account.</p>';
         }
         if(strpos($content,'<')===false){$content=nl2br($content);} //if the content is not written as HTML already, add HTML linebreaks to the plain text
         //update merge tags with specific membership info
         $trialDays=intval($_SESSION['cart']['promoCode']['pType']=='trial'?$_SESSION['cart']['promoCode']['trialDays']:(!empty($itemVals['trialDays'])?$itemVals['trialDays']:($_SESSION['masterPrefs']['memFreeTrialDays']??0)));
         $frq=stripos($itemVals['pmtFreq'],'month')!==false?'month':(stripos($itemVals['pmtFreq'],'year')!==false||stripos($itemVals['pmtFreq'],'annual')!==false?'year':$itemVals['pmtFreq']);
         $content=str_replace("#MEMCOST#",'$'.$itemVals['price'].' per '.$frq,$content);
         $content=str_replace("#TRIALDAYS#",$trialDays,$content);
         $content=str_replace("#TRIALEND#",date("n/j/y",strtotime(date("n/j/y",time()).' + '.intval($trialDays).' days')),$content); //membershipTermsAccepted() in estore.js
         if($act=='offer'){
            $content.='<div style="text-align:center;">
            <a href="javascript:void(0);" class="cssBtn2" onclick="membershipOfferDeclined();">No Thanks</a>
            <a href="javascript:void(0);" class="cssBtn1" onclick="membershipTermsAccepted('.intval($rt).');">'.(/*$_SESSION['masterPrefs']['memFreeTrialCheckbox']?$_SESSION['masterPrefs']['memFreeTrialCheckbox']:*/'I Accept').'</a></div>';
         }else{
            $content.='<div class="memTrialAcceptDiv"><table><tr><td><input type="checkbox" id="memTrialAcceptCk" onchange="membershipTermsAccepted('.intval($rt).');" /></td>
            <td><label for="memTrialAcceptCk">'.($_SESSION['masterPrefs']['memFreeTrialCheckbox']?$_SESSION['masterPrefs']['memFreeTrialCheckbox']:'I Accept').'</label></td></tr></table></div>';
         }
      break;
      case '_estore_size_charts': //ouptut the current sizing chart
         @$eRow=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `id`='".$id."' LIMIT 1");
         $srcData=!$eRow['myimg_1']?array():getimagesize($_SERVER['DOCUMENT_ROOT'].$eRow['myimg_1']);
         $content.='<div class="shopItemOptChartOverlay"><h3>'.$eRow['title'].(strpos($eRow['title'],'Size Chart')===false?' Size Chart':'').'</h3><div><img src="'.$eRow['myimg_1'].'" width="'.$srcData[0].'" height="'.$srcData[1].'" /></div></div>';
      break;
      case '_estore_item_options': //7-22-24 HODAG - show item options in overlay for add to cart
         //currently using direct-cart-add-links instead
      break;
      break;
      case 'estore-ship-site-switch': //7-11-24 HODAG - show alert to switch between US and CA sites depending on shipping address
         $switchCountry=$_REQUEST['rt'];
         $content.='<div class="shopCheckoutSiteSwitchAlert" style="text-align:center;"><p>We&rsquo;re sorry, you must use the '.$switchCountry." site when shipping to a ".$switchCountry.' address.</p>
         <a href="/?ctcode='.($switchCountry=='Canadian'?'CA':'US').'" class="cssBtn1">Click here to switch sites</a>
         </div>';
      break;
      case 'estore-ship-address-verify': //9-13-22 added for Moore for estore checkout address validation // 6/30/26 - changing to Google address validation
         #require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/_ship/usps_v3.php"); 
         $err=""; $altOpt="";
         if(!$rt){$err='Incomplete address provided.<br />Please update your address and try again.';}
         elseif(!$addr=json_decode($_REQUEST['rt'],1)){$err='Address data could not be used.<br />Please re-enter your address without any special characters.';}
         elseif($addr['country']=='United States'||$addr['country']=='US'){
            $addrCk=validateMailingAddress($addr);
            if(empty($addrCk)){$err='Unable to validate your address.<br />Please check the address and try again.';}
            elseif(empty($addrCk['action'])||$addrCk['action']=='FIX'){$err='Your address cannot be confirmed.<br />Please check the address and try again.';}
            else{
               $origAddr=$addr['address'].(!empty($addr['address2'])?'<br />'.$addr['address2']:'').'<br />'.$addr['city'].', '.$addr['state'].'<br />'.$addr['zip'];
               $altAddr=$addrCk['address'].(!empty($addrCk['address2'])?'<br />'.$addrCk['address2']:'').'<br />'.$addrCk['city'].', '.$addrCk['state'].'<br />'.$addrCk['zip'];
            }
         }
         if($err){$content='<div class="pFormFailMsg">'.$err.'</div><div style="text-align:center;"><a href="javascript:hidePopDiv(\''.$tp.'\');">Close</a></div>';}
         else{
            ob_start(); ?>
            <h4>Please verify your shipping address:</h4>
            <div class="flex-container flex-2col-full">
               <div style="padding-right:20px;">
                  <table><tr>
                     <td valign="top" style="padding-right:8px;"><input type="radio" name="shipAddrSelect" id="orig_address" value="orig"<?php print strcasecmp($origAddr,$altAddr)==0?' checked="1"':''; ?> /></td>
                     <td valign="top" style="padding-top:7px;"><label for="orig_address"><div class="bold">Entered Address</div><div><?php print $origAddr; ?></div></label></td>
                  </tr></table>
               </div>
               <?php if(strcasecmp($origAddr,$altAddr)!=0){ ?>
               <div>
                  <table><tr>
                     <td valign="top" style="padding-right:8px;"><input type="radio" name="shipAddrSelect" id="new_address" value="new" checked="1" /></td>
                     <td valign="top" style="padding-top:7px;"><label for="new_address"><div class="bold">Suggested Address</div><div><?php print $altAddr; ?></div></label></td>
                  </tr></table>
               </div>
               <?php } ?>
            </div>
            <div style="text-align:right;padding-top:8px;padding-right:4px;">
               <?php if(strcasecmp($origAddr,$altAddr)==0){ ?><a href="javascript:hidePopDiv('<?php print $tp; ?>');" class="bold">Update</a> &nbsp;&nbsp;|&nbsp;&nbsp; <?php } ?>
               <a href="javascript:postAddrValidation();" class="bold">Continue &#x203a;</a>
            </div>
            <script>
               function postAddrValidation(){
                  //update the shipping address fields with suggested address IF selected
                  addSel=$('input[name="shipAddrSelect"]:checked').val();
                  if(addSel=='new'){
                     $("#address").val("<?php print str_replace('"','\"',$addrCk['address']); ?>");
                     $("#address2").val("<?php print !empty($addrCk['address2'])?str_replace('"','\"',$addrCk['address2']):""; ?>");
                     $("#city").val("<?php print str_replace('"','\"',$addrCk['city']); ?>");
                     $("#state").val("<?php print str_replace('"','\"',$addrCk['state']); ?>");
                     $("#zip").val("<?php print str_replace('"','\"',$addrCk['zip']); ?>");
                  }
                  //if all is well, submit the shipping info
                  $(".shopNavBtnsDiv").css("display","none");
                  $(".shopNavSubmittingDiv").css("display","block");
                  $("#fData").val(1);
                  $("#pForm")[0].submit();
               }
            </script>
            <?php	
            $content=ob_get_clean();
         }
      break;
      case 'podcast-subscribe': //setup for DBH
         $content='
         <div class="podcast-subscribe-overlay"><h3>Subscribe to the '.$_SESSION['masterPrefs']['podcastTitle'].'</h3>
         <a href="'.$_SESSION['masterPrefs']['podcastAppleURL'].'" target="_blank" class="apple"><img src="/_images/site/podcast-subscribe-spacer.png" alt="Subscribe via Apple Podcasts" /></a>
         <a href="'.$_SESSION['masterPrefs']['podcastGoogleURL'].'" target="_blank" class="google"><img src="/_images/site/podcast-subscribe-spacer.png" alt="Subscribe via Google Podcasts" /></a>
         <a href="'.$_SESSION['masterPrefs']['podcastAndroidURL'].'" target="_blank" class="android"><img src="/_images/site/podcast-subscribe-spacer.png" alt="Subscribe via Android Podcasts" /></a>
         </div>';
      break;
      case 'podcast': //DBH uses blubrry player - others may use something different
         $pData=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `approved`='1' AND `id`='".intval($id)."' LIMIT 1");
         $content='<h4>'.$pData['title'].'</h4>
         <div class="podcast-blubrry-player-container">
            <iframe src="https://player.blubrry.com/?media_url='.urlencode($pData['mediaURL']).'&amp;podcast_link='.urlencode(prepActionLink($pData['id'],$pData['action'],"hrefAbs",$pData['title'])).'" 
            scrolling="no" width="100%" height="170px" frameborder="0" id="blubrryplayer-1" class="blubrryplayer"></iframe>
         </div>';
      break;
      case 'free-videos':
         $pData=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `approved`='1' AND `id`='".intval($id)."' LIMIT 1");
         $content.='<div class="text-largest bold" style="margin-bottom:.5em;">'.$pData['title']/*' - <span style="text-transform:none;">Playlist Description</span>*/.'</div>'.$pData['description'];
      break;
      case 'site-search': //setup for TLI
         ob_start(); ?>
         <div class="site-search-content">
            <form action="/search" name="searchForm" id="searchForm" method="post" onsubmit="return runSearch('searchForm');">
                  <input type="hidden" name="stDef" id="stDef" value="Search" />
                  <input type="text" name="st" id="st" value="" placeholder="Search" class="site-search-input" 
            onkeydown="if($(this).val()==$('#stDef').val()){$(this).val('');}$(this).addClass('site-search-usr-txt');" 
            onblur="if($(this).val()==''){$(this).val($('#stDef').val()).removeClass('site-search-usr-txt');}" /><img src="/_images/site/go-arrow@2x.png" 
            class="site-search-go" onclick="runSearch('searchForm');" alt="search-go" width="30" height="30" />
            <!--<a href="javascript:void(0);" onclick="runSearch('searchForm');"><span></span></a>-->
            </form>
         </div>
         <script>$("#st").focus();</script><?php $content=ob_get_clean();
      break;
      case 'contact': //LORD HEINLEIN
         $reqVars['form_type']='Contact'; $formExtraContent=""; $pFormOverlay=1;
         require_once($_SERVER['DOCUMENT_ROOT']."/content/forms/contact.php");
      break;
      case 'image_overlay':
      case 'image_overlay_back':
         $id=str_replace('~','.',$id);
         $w=$_SESSION['mediaDef']['overlay']['maxW']??1200;
         $h=$_SESSION['mediaDef']['overlay']['maxH']??860;
         $bkgd=$_SESSION['mediaDef']['overlay']['bkgd']??'#000';
         if(!empty($_SESSION['mediaDef']['overlay']['usesrc']) && strpos($id,'.enc')===false){ //7-24-24 NFI
            $imgSize=getimagesize($_SERVER['DOCUMENT_ROOT'].$id);
            $imgData=array(siteHostURL().$id,$imgSize[0],$imgSize[1],$id);
         }else{
            $imgData=imageOutput(array('src'=>$id,'output'=>'array','outputFolder'=>'image_overlay','maxW'=>$w,'maxH'=>$h,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0,'decrypt'=>1));
         } #errorLogArray($imgData);
         $content.='<div class="single-image-overlay" style="text-align:center;position:relative;width:'.$imgData[1].'px;max-width:100%;background:'.$bkgd.';margin:0 auto;border-radius:4px;overflow:hidden;"
         ><div id="olImageContainer"><img src="'.$imgData[3].'" width="'.$imgData[1].'" height="'.$imgData[2].'" alt="overlay image" id="olDspImgStatic" style="display:block;margin:0 auto;width:'.$imgData[1].'px;height:'.$imgData[2].'px;max-width:100%;height:auto;visibility:hidden;" />
         <img src="'.$imgData[3].'" width="'.$imgData[1].'" height="'.$imgData[2].'" alt="overlay image" id="olDspImg" style="display:block;margin:0 auto;width:'.$imgData[1].'px;height:'.$imgData[2].'px;max-width:100%;height:auto;transition:transform .5s;position:absolute;top:0;left:0;" /></div>';
         if(in_array('imgControls',$olAlts)){ob_start(); ### CREATED FOR NFI - 3-23-24 -  ?>
         <div style="padding-top:15px;text-align:center;background:#fff;position:relative;z-index:10;position:relative;border-bottom:1px solid #fff;">
            <?php if(!isMobileDevice() && !in_array('imgControlsNoSnapshot',$olAlts)){ ?><img src="/_images/shared/icon_camera.png" alt="zoom" style="height:25px;width:auto;display:inline-block;cursor:pointer;margin-right:18px;" onclick="olSnapshot();" /><?php } ?>
            <img src="/_images/shared/icon_zoom_out.png" alt="zoom" style="height:25px;width:auto;display:inline-block;cursor:pointer;margin-right:16px;" onclick="olImgMod('zoom','out');" />
            <img src="/_images/shared/icon_zoom_in.png" alt="zoom" style="height:25px;width:auto;display:inline-block;cursor:pointer;margin-right:16px;" onclick="olImgMod('zoom','in');" />
            <img src="/_images/shared/icon_rotate_left.png" alt="rotate" style="height:25px;width:auto;display:inline-block;cursor:pointer;margin-right:16px;" onclick="olImgMod('rotate','left');" />
            <img src="/_images/shared/icon_rotate_right.png" alt="rotate" style="height:25px;width:auto;display:inline-block;cursor:pointer;" onclick="olImgMod('rotate','right');" />
            <div id="olImgCapDoc" class="flex-container"></div>
         </div>
         <script>
            curRotate=0;
            curZoom=1;
            isTouchDevice=typeof mobileOrTabletDevice!='undefined'&&mobileOrTabletDevice==1?1:0; //console.log('isTouchDevice: '+isTouchDevice);
            function olImgMod(tp,rt){
               if(tp=='rotate'){curRotate+=(rt=='right'?90:-90);}
               if(tp=='zoom'){curZoom+=(rt=='in'?+.4:-.4);} 
               //console.log('curRotate: '+curRotate+', curZoom: '+curZoom);
               $("#olDspImg").css('transform','rotate('+curRotate+'deg) scale('+curZoom+')');
            }

            dragElement($("#olDspImg")[0]); //https://www.w3schools.com/howto/howto_js_draggable.asp

            function dragElement(elmnt) {
               var pos1 = 0, pos2 = 0, pos3 = 0, pos4 = 0;
               if(isTouchDevice){//console.log('use touch');
                  elmnt.addEventListener("touchstart",dragMouseDown,{passive:false});
               }else{
                  elmnt.onmousedown = dragMouseDown;
               }

               function dragMouseDown(e) { //console.log('dragMouseDown');
                  e = e || window.event;
                  e.preventDefault();
                  pos3 = e.clientX;
                  pos4 = e.clientY;
                  if(isTouchDevice){
                     document.addEventListener("touchend",closeDragElement,{passive:false});
                     document.addEventListener("touchmove",elementDrag,{passive:false});
                  }else{
                     document.onmouseup = closeDragElement;
                     document.onmousemove = elementDrag;
                  }
               }

               function elementDrag(e) { //console.log('elementDrag'); console.log(elmnt);
                  e = e || window.event;
                  e.preventDefault(); //console.log(e.touches[0].clientX);
                  clientX = isTouchDevice?e.touches[0].clientX:e.clientX;
                  clientY = isTouchDevice?e.touches[0].clientY:e.clientY;
                  // calculate the new cursor position:
                  pos1 = pos3 - clientX;
                  pos2 = pos4 - clientY;
                  pos3 = clientX;
                  pos4 = clientY;
                  // set the element's new position:
                  elmnt.style.top = (elmnt.offsetTop - pos2) + "px";
                  elmnt.style.left = (elmnt.offsetLeft - pos1) + "px";
               }

               function closeDragElement(){ //console.log('closeDragElement'); // stop moving when mouse button is released:
                  if(isTouchDevice){
                     document.removeEventListener("touchend",closeDragElement);
                     document.removeEventListener("touchmove",elementDrag);
                  }else{
                     document.onmouseup = null;
                     document.onmousemove = null;
                  }
               }
            }

            function olSnapshot(){ //https://html2canvas.hertzen.com/ - requires /_js/html2canvas.min.js
               html2canvas($("#olImageContainer")[0]).then(function(canvas){
                  randID='img_'+parseInt(100000000*Math.random());
                  $("#olImgCapDoc").append('<div id="'+randID+'" onclick="olImgDL(\''+randID+'\')"><div></div></div>');
                  //$("#"+randID)[0].appendChild(canvas);
                  const image = new Image();
                  image.src = canvas.toDataURL();
                  $("#"+randID)[0].appendChild(image);
               });
            }

            function olImgDL(randID){ //https://www.tutorialspoint.com/how-to-convert-canvas-graphics-to-image
               const link = document.createElement('a');
               link.href = $("#"+randID+" > img").attr('src');
               link.download = randID+'.png';
               link.click();
            }

            /* classes for _layout.css to control snapshot thumbnails
            #olImgCapDoc > div{border:2px solid #fff;margin:10px 4px 0 4px;width:100px;height:100px;box-sizing:border-box;overflow:hidden;cursor:pointer;transition:all .25s;}
            #olImgCapDoc > div > div{position:absolute;width:30px;height:30px;left:calc(50% - 15px);top:calc(50% - 30px);background:url(/_images/shared/icon_down_100px.png) center no-repeat;background-size:30px 30px;opacity:0;transition:all .4s;}
            #olImgCapDoc > div > img{width:100%;height:auto;display:block;box-sizing:border-box;}
            #olImgCapDoc > div:hover{border:2px solid #1b519c;}
            #olImgCapDoc > div:hover > div{transform:translateY(10px);opacity:1;} */
         </script>
         <?php $content.=ob_get_clean(); }
         $content.='</div>'; //error_log($content);
         if($tbl=='image_overlay_back'){$closeViaHistoryBack=1;}
      break;
      case 'form': //setup for inspire sleep
         $formSetup=explode('|',$id); $reqVars['form_type']=$rt; $formExtraContent=""; $pFormOverlay=1; #error_log($reqVars['form_type']);
         require_once($_SERVER['DOCUMENT_ROOT']."/content/forms/".$formSetup[0].".php");
      break;
      case '_form_setup': //setup initially for CavCom v2
         $fID=$id; $fbInclude=1; $fbIframeSubmit=1; $fbIframeNoReload=1; $fbIframeAnimateDivs=1; $fbInOverlay=$tp; #$fbIframeReloadURL=$_SERVER['REQUEST_URI']; error_log('fbIframeReloadURL: '.$fbIframeReloadURL);
         $fPwd=$rt??""; $rtpg=$act??""; //added for SMEI 2-26-25
         ob_start();
         require_once($_SERVER['DOCUMENT_ROOT'].'/content/pages/forms.php');
         $content.=ob_get_clean();
      break;
      case 'news':
      case 'faqs':
         @$pData=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
         if(!$pData){
            $content="<h3>Sorry, unable to load content.</h3>";
         }else{#error_log('/_pdf.php?'.base64_encode($tbl.'|'.$id.'|'.$pData['title']));
            if($tbl=='news'){
               $lnk='/_pdf.php?'.urlencode(base64_encode($tbl.'|'.$id.'|'.$pData['title'].'|inline'));
               $content.='<a href="'.$lnk.'" target="_blank" class="overlaySaveAsPDF hide479"><img src="/_images/site/icon-pdf2.png" width="73" height="34" alt="PDF" /></a>';
            }
            //change any overlay links to new page links - SUSAN'S REQUEST on 5/15/19
            $contentFx="";
            $contentCk=explode("javascript:showPopDiv('fl',",$pData['actionContent']);
            $contentFx=$contentCk[0];
            for($i=1;$i<count($contentCk);$i++){
               $contentCk2=explode("')",$contentCk[$i],2);
               $contentCk3=explode(",'",$contentCk2[0]);
               $pg=@$_SESSION['sitePanels'][$contentCk3[1]]['assetOps']['linkPage']?$_SESSION['sitePanels'][$contentCk3[1]]['assetOps']['linkPage']:str_replace("'",'',$contentCk3[1]);
               $contentFx.='/'.$pg.'/'.$contentCk3[0].'/pglink'.$contentCk2[1];
            }
               $content.='<h3 class="overlayTitle olTitle_'.$tbl.'">'.$pData['title'].'</h3><div class="overlayContent">'.$contentFx.'</div>';
         }
      break;
      case '_page_setup':
      case '_page_features':
      case '_page_features_2':
      case '_page_features_3':
      case '_page_features_4':
         $pData=processDB('queryAssoc',"SELECT * FROM `_page_setup` WHERE `approved`='1' AND `id`='".intval($id)."' LIMIT 1");
         if(!$pData){
            $content.="<h3>Sorry, unable to load content.</h3>";
         }elseif(strpos($tbl,'_page_features')===0){
            $featInc=intval(str_replace('_page_features_','',$tbl));
            if($featInc>0){$featInc-=1;}
            $feat=explode('<hr />',$pData['features']); //hack in <hr /> and _page_features_2 as a way to split phantom and classic headset features on headset product page
            $content=$feat[$featInc];
         }else{
            //check for special files in the forms or pages folders setup for this content
            foreach(array('pages','forms') as $dir){
               if($pData['lookupURL'] && file_exists($_SERVER['DOCUMENT_ROOT'].'/content/'.$dir.'/'.$pData['lookupURL'].'.php')){#error_log('pull in');
                  require_once($_SERVER['DOCUMENT_ROOT']."/content/includes/page_setup.php"); //need to also include the page_setup functions as these are loaded by the main index.php file for non-overlay page setup
                  require_once($_SERVER['DOCUMENT_ROOT'].'/content/'.$dir.'/'.$pData['lookupURL'].'.php');
               }
            }
            //if a setup include above was found, the _page.php script may have already populated the $content variable, so only set it here if it is empty
            if(!$content){
               //process any actionContent that has been setup to auto collapse -> $pData['collapseH3']||$pData['collapseH4']||$pData['collapseH23'] - $pData is passed by reference
               processAutoCollapse($pData); //in shared_lib.php
               $content=$pData['actionContent'];
               if(function_exists('processActionContent')){$content=processActionContent($content);}//in site-functions.php if exists
            }
            if($olPageTitle){$content='<h1 class="overlay-head">'.$pData['title'].'</h1>'.$content;}
            //split out any header or footer content that should be rendered separately
            if(strpos($pData['actionContent'],'<!--FOOTER-->')!==false){
               $content=explode('<!--FOOTER-->',$content,2);
               $footer=$content[1]; $content=$content[0];
            }
         }
         //nopain extras
         if($noPainSite&&$tbl=='_page_setup'&&(intval($id)==2||intval($id)==9)){$xtraTopNav='<a href="javascript:showPopDiv('."'fl',5,'_page_setup','','back'".');">See Our FAQs &#x203a;</a>';}
      break;
      case 'alert_callouts': //5-18-22 - updated for CAVCOM - 6-22-22 subscribe form added DBH
         $id=intval($id);
         $aRow=processDB('queryAssoc',"SELECT * FROM `alert_callouts` WHERE `id`='".$id."'");
         $cDays=$aRow['dispInt']?$aRow['dispInt']:($_SESSION['masterPrefs']['alrtDispInt']?$_SESSION['masterPrefs']['alrtDispInt']:30); #error_log('cDays: '.$cDays);
         if($rt=='ckset' && ($cDays=='always'||$cDays=='none')){$rt='ckclr';}
         if($rt=='ckset'){
            $cTime=time()+(86400*intval($cDays=='once'?1:$cDays)); #error_log('set cookie for :'.$cTime.', curTime: '.time());
            setcookie('alertShown_'.$id,"hide",$cTime,'/',$_SERVER['HTTP_HOST']); exit; //set cookie for admin specified days
         }elseif($rt=='ckclr'){#error_log('clear cookie');
            if($_COOKIE['alertShown_'.$id]){setcookie('alertShown_'.$id,'',1,'/',$_SERVER['HTTP_HOST']);} exit;
         }else{
            if($cDays!='always'&&$rt!='prev'){$_SESSION['alertShown_'.$id]=time(); $_SESSION['alertCalloutShown']=time();}
            $content=($aRow['title']?'<h1 class="olAlertTitle">'.nl2br($aRow['title']).'</h1>':'').
            ($aRow['subtitle']?'<h3 class="olAlertSubtitle">'.nl2br($aRow['subtitle']).'</h3>':'').
            ($aRow['libimg_1']?imageOutput(array('src'=>$aRow['libimg_1'],'output'=>'img','outputFolder'=>'page_overlay','maxW'=>700,'maxH'=>400,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0,'class'=>'olAlertImg')):'').
            ($aRow['actionContent']?'<div class="olAlertContent">'.$aRow['actionContent'].'</div>':'');
            if($aRow['signupForm']){ ob_start(); //susbcription form option - DBH 6-21-22 ?>
               <div id="olSignupContainer">
                  <div><input type="text" id="ol_signup_em" value="" placeholder="Email Address" /></div>
                  <div><input type="text" id="ol_signup_ph" value="" placeholder="Mobile Phone" /></div>
                  <div id="olSignupSubscribe"><a href="javascript:void(0);" onclick="olSubProcess();" class="cssBtn1">Subscribe</a></div>
                  <div id="olSignupProcessing" style="display:none;"><a href="javascript:void(0);" class="cssBtnDead">Processing</a></div>
                  <div id="olSignupDisclaimer"><?php print nl2br($_SESSION['masterPrefs']['txtMsgDisclaimer']); ?></div>
               </div>
               <script>
                  function olSubProcess(){
                     if(!$("#ol_signup_em").val()&&!$("#ol_signup_ph").val()){alert("Please enter your email address and/or phone number to subscribe.");return;}
                     $("#olSignupSubscribe").css('display','none');
                     $("#olSignupProcessing").css('display','block');
                     $.post("/content/forms/subscription.php",{ajax:1,prc:'subGo',opt:'newsletter.txtmsg',eAdd:$("#ol_signup_em").val(),phone:$("#ol_signup_ph").val(),cols:'multi'},function(res){
                        postMsg='<div style="padding:20px;color:#'+(res.indexOf('Sorry')==-1?'006600':'660000')+';">'+res+'</div>';
                        $("#olSignupContainer").html(postMsg);
                        $("#olSignupSubscribe").css('display','block');
                        $("#olSignupProcessing").css('display','none');
                     });
                  }
               </script>
               <?php $content.=ob_get_clean();
            }
            $pgLink=!$aRow['signupForm']&&$aRow['action']?prepActionLink(0,$aRow['action'],"href"):'';
            //if link is opening another overlay window using a different overlay type, make sure to close the current overlay
            if(!empty($pgLink) && strpos($pgLink,'showPopDiv')!==false && strpos($pgLink,"'".$tp."'")===false){$pgLink="javascript:hidePopDiv('".$tp."');".str_replace('javascript:','',$pgLink);}
            $content.=(!empty($pgLink)?'<div class="olAlertLink"><a href="'.$pgLink.'" class="cssBtn1"'.($aRow['target']?' target="'.$aRow['target'].'"':'').'>'.
            ($aRow['linkTitle']?$aRow['linkTitle']:'Learn More').'</a></div>':'');
            $content='<div class="olAlertContainer">'.$content.'</div>'.($rt!='prev'?'<script>$.get("/content/pages/overlay.php",{id:"'.$id.'",tbl:"alert_callouts",rt:"ckset"});</script>':'');
         }
      break;
      case 'acct':
      case 'acctPage':
            $title='Account : <span id="acctGroupTitle"></span>'; //title will be updated via javascript
            if(accessData('accountHeaderLogout')){$title.='<a href="javascript:void(0);" onclick="processAcctOption(\'logout\');" id="acHeaderLogout">Logout</a>';}
            //require account login script - UNLESS we're on the account page and this script has been included (content is already prepared)
            #if($tbl!='acctPage'){ob_start(); require_once("account.php"); $content=ob_get_clean();}
            $initAcctLoad=1; //2-4-25 this stops any account container content from loading so we avoid loading it twice via the 
            ob_start(); require_once("account.php"); $content=ob_get_clean();
            if($tbl=='acctPage'){$showClose=0;}
      break;
      case 'calendar':
         if($rt=='evdisp'){ //display a calendar event in the overlay
            $eVals=explode('|',$id);
            $eID=$eVals[0]; $d=$eVals[1]; $ckType='item'; $ol=1;
            ob_start(); require_once("calendar.php"); $content=ob_get_clean();
         }
      break;
      case 'bios': //MGS
      case 'board': //MGS
         $mRow=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
         if(in_array('ipointBio',$olAlts)){ //iPoint
            $content.='<h1 class="overlay bio-overlay-name">'.$mRow['firstName'].' '.$mRow['lastName'].'</h1><h4 class="bio-overlay-position">'.$mRow['position'].'</h4>';
            if($mRow['myimg_1']){
               $crpW=$mRow['myimg_1_cropSelectW']; $crpH=$mRow['myimg_1_cropSelectH'];
               $content.=imageOutput(array('src'=>$mRow['myimg_1'],'output'=>'img','outputFolder'=>'page_overlay','maxW'=>780,'maxH'=>510,'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1,'cropDirW'=>$crpW,'cropDirH'=>$crpH,'class'=>'bio-overlay-img'));
            }
            $content.=$mRow['actionContent'];
            if($mRow['eAdd']){
               $mailTo=stringToDecimals('mailto:'.decryptData(accessData('encstr'),$mRow['eAdd']));
               $content.='<div class="bio-overlay-email"><a href="'.$mailTo.'" class="noPageFade">Email '.$mRow['firstName'].'<span class="span-arrow"></span></a></div>';
            }
         }else{
            $content='<div class="flex-container">';
            if($mRow['myimg_1']){
               $imgMaxWidth=300;
               $content.='<div>'.imageOutput(array('src'=>$mRow['myimg_1'],'output'=>'img','outputFolder'=>'page_overlay','maxW'=>$imgMaxWidth,'maxH'=>$imgMaxWidth,'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1,
               'class'=>'bio-image')).'</div>';
            }
            $content.='<div><h3 class="bio-title">'.$mRow['firstName'].' '.$mRow['lastName'].
            ($mRow['position']?'<span class="bio-position">'.$mRow['position'].'</span>':'').
            ($mRow['credentials']?'<span class="bio-credentials">'.nl2br($mRow['credentials']).'</span>':'').
            '</h3>'.
            ($mRow['phone']||$mRow['eAdd']?'<div class="bio-contact">'.
            ($mRow['phone']?'<div><span>Tel: </span> '.$mRow['phone'].'</div>':'').
            ($mRow['eAdd']?'<div><span>Email: </span> <a href="mailto:'.decryptData(accessData('encstr'),$mRow['eAdd']).'">'.decryptData(accessData('encstr'),$mRow['eAdd']).'</a></div>':'').
            '</div>':'').'</div></div><div class="bio-details">'.$mRow['actionContent']."</div>"; //close bio-details div
            $content='<div class="bio-overlay">'.$content.'</div>';
         }
      break;
      case 'partners':
         $sRow=processDB('queryAssoc',"SELECT * FROM `partners` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
         if(in_array('tbpartners',$olAlts)){ //tom baker sites
            if($sRow['myimg_norm']||$sRow['myimg_over']){
               $bImg=$sRow['myimg_over']?$sRow['myimg_over']:$sRow['myimg_norm'];
               $content.=imageOutput(array('src'=>$bImg,'output'=>'img','outputFolder'=>'page_overlay','maxW'=>600,'maxH'=>320,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0,'style'=>'max-width:100%;display:block;margin:auto;'));
               $content.='<div style="background:url(/_images/shared/dots-horiz.gif) bottom left repeat-x;height:18px;margin-bottom:14px;">&nbsp;</div>';
            }
            $content.='<div style="padding:0px 10px 10px 10px;">
               <div style="font-size:20px;line-height:normal;color:#020202;">'.$sRow['firstName'].' '.$sRow['lastName'].($sRow['title']?', '.$sRow['title']:'').'</div>';
               if($sRow['bio']){$content.='<div style="font-size:16px;line-height:26px;margin-top:3px;margin-top:20px;">'.$sRow['bio'].'</div>';}
               if($sRow['weblinks']){ $wLinkData="";
                  $wLinks=explode("\n",trim($sRow['weblinks']));
                  foreach($wLinks as $wLink){
                     $wLink=explode("::",$wLink);
                     if(count($wLink)==2){
                        $wLinkData.='<a href="'.trim($wLink[1]).'" target="_blank">'.trim($wLink[0]).'</a>';
                     }
                  }
                  $content.='<div class="profile-links">'.$wLinkData.'</div>';
               }
            $content.='</div>';
         }else{
            if($sRow['myimg_1']){
               $imgData=imageOutput(array('outputFolder'=>'overlay','src'=>$sRow['myimg_1'],'maxW'=>250,'maxH'=>250,'format'=>'jpg','output'=>"array",'noEnlarge'=>1,'forceSize'=>0,'cropToH'=>0,'cropToW'=>0));
               $content.='<img class="staff-image" src="'.$imgData[3].'" width="'.$imgData[1].'" height="'.$imgData[2].'" alt="'.str_replace('"','',$sRow['name']).'" />';
            }
            $content.='<h2 class="staff-name">'.$sRow['name'].'</h2>';
            if($sRow['website']){$content.='<div class="staff-website"><span>Website:</span> <a href="'.$sRow['website'].'" target="_blank">'.$sRow['website'].'</a></div>';}
            if($sRow['phone']){$content.='<div class="staff-phone"><span>Phone:</span> '.$sRow['phone'].'</div>';}
            if($sRow['eAdd']){
               $eAdd=decryptData(accessData('encstr'),$sRow['eAdd']);
               $content.='<div class="staff-email"><span>Email:</span> <a href="mailto:'.$eAdd.'">'.$eAdd.'</a></div>';
            }
            if($sRow['actionContent']){$content.='<div class="staff-bio-outer"><div class="staff-bio">'.$sRow['actionContent'].'</div></div>';}
            $content='<div class="staff-enclose">'.$content.'</div>';
         }
      break;
      case 'staff':
      case 'makers': 
         if(in_array('tlcstaff',$olAlts)){ //TLC STAFF - updated 9-29-25
            $mRow=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
            if($mRow['myimg_1']){
               #$content.=imageOutput(array('src'=>$mRow['myimg_1'],'output'=>'img','outputFolder'=>'page_overlay','maxW'=>400,'maxH'=>300,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0,'objID'=>'biosImg'.$mRow['id']));
               $bImg=imageOutput(array('outputFolder'=>'page_overlay','src'=>$mRow['myimg_1'],'maxW'=>400,'maxH'=>300,'format'=>'jpg','output'=>'returnRelURL','forceSize'=>0,'cropToH'=>0,'cropToW'=>0));
               $imgData=getimagesize($_SERVER['DOCUMENT_ROOT'].$bImg); 
               $content.='<img alt="'.$mRow['firstName'].' '.$mRow['lastName'].'" class="lazy" src="/_images/shared/spacer.gif" data-src="'.$bImg.'" 
               width="'.$imgData[0].'" height="'.$imgData[1].'" id="biosImg'.$mRow['id'].'" style="aspect-ratio: '.$imgData[0].' / '.$imgData[1].';" />';
            }
            $content.='<div class="bio-name">'.$mRow['firstName'].' '.$mRow['lastName'].'</div>';
            if($mRow['campName']){$content.='<div class="bio-campname">&ldquo;'.$mRow['campName'].'&rdquo;</div>'; }
            if($mRow['position']){$content.='<div class="bio-position">'.$mRow['position'].'</div>'; }
            $content.='<div class="bio-detail">'.
               ($mRow['eAdd']?'<p><span>Email:</span>&nbsp; '.decryptData(accessData('encstr'),$mRow['eAdd']).'</p>':'').
               ($mRow['memory']?'<p><span>Favorite Camp Memory</span><br />'.$mRow['memory'].'</p>':'').
               ($mRow['fantasy']?'<p><span>Describe the Perfect Day</span><br />'.$mRow['fantasy'].'</p>':'').
               ($mRow['question1']&&$mRow['answer1']?'<p><span>'.$mRow['question1'].'</span><br />'.$mRow['answer1'].'</p>':'').
               ($mRow['question2']&&$mRow['answer2']?'<p><span>'.$mRow['question2'].'</span><br />'.$mRow['answer2'].'</p>':'').
            '</div><div style="clear:both;"></div>';
            $content='<div class="bios-overlay" id="biosOverlay'.$mRow['id'].'">'.$content.'</div>';
            #$content.='<script>setTimeout(function(){$("#biosImg'.$mRow['id'].'").addClass("bioImgVisible");},250);</script>'; //give some load time, though not triggering on load since we don't 
            #$content.='<script>$("#biosImg'.$mRow['id'].'").off("load").on("load",function(){$(this).addClass("imgLoaded");}).attr("src","'.$bImg.'");</script>';
            #$content.='<script>$(document).ready(function(){contentInitSetup("#biosOverlay'.$mRow['id'].'");});</script>';
            //DONT allow default contentInitSetup() call by popWinPosAdjust() scriptnoContentInitSetup=1;
            $content.='<script>lazyLoaderGroupDelay=100;lazyLoaderNoGroupLoad=0;lazyLoaderNoFade=1;</script>';
         }elseif(in_array('cscstaff',$olAlts)||in_array('dwostaff',$olAlts)){ //CSC & DWO STAFF / MAKERS
            $altDbOpen=accessData('altTableDbCheck','connect',$tbl);
            $mRow=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
            $cRow=!in_array('staffcats',$olAlts)?array():processDB('queryAssoc',"SELECT * FROM `_categories` WHERE `id`='".$mRow['category']."' LIMIT 1");
            if($altDbOpen){connectDB();$altDbOpen=0;}
            if($mRow['myimg_1']){
               $content.='<div class="staff-overlay-img">';
               $content.=imageOutput(array('src'=>$mRow['myimg_1'],'output'=>'img','outputFolder'=>'pgOverlay','maxW'=>280,'maxH'=>320,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0,'class'=>'image-shadow'));
               $content.='</div>';
            }
            ob_start(); ?>
            <h3 class="staff-overlay-title"><?php print ucfirst($mRow['firstName']).' '.ucfirst($mRow['lastName']); ?></h3>
            <div class="staff-overlay-creds">
               <?php if($cRow){ ?><span class="bold italic"><?php print $cRow['title']; ?></span><br /><?php } ?>
               <?php if($mRow['position']){ ?>Position: &nbsp;<span class="bold"><?php print $mRow['position']; ?></span><?php } ?>
            </div>
            <?php if($mRow['supportBtn']){ ?>
               <div><a href="/give?p=staff-<?php print $mRow['id']; ?>" class="cssBtn1">Support <?php print ucfirst($mRow['firstName']); ?> &#x00bb;</a></div>
            <?php } if($tbl=='staff' && in_array('prayercard',$olAlts)){ ?>
               <div><a href="javascript:void(0);" onclick="openOverlay('iframe','Prayer Card','/content/widgets/prayer-card.php?staffID=<?php print $mRow['id']; ?>',800,580,'');hidePopDiv('<?php print $tp; ?>');" class="cssBtn1">Create Prayer Card &#x00bb;</a></div>
            <?php } if($mRow['blogURL']){ //OFF-SITE PERSONAL BLOG LINK ?>
            <a href="<?php print trim((strpos($mRow['blogURL'],'http://')===false?'http://':'').$mRow['blogURL']); ?>" target="_blank" class="cssBtn2">Visit <?php print ucfirst($mRow['firstName']).'&rsquo;'.(substr($mRow['firstName'],-1,1)!='s'?'s':''); ?> Personal Blog &#x00bb;</a>
            <?php } ?>
            <div class="staff-overlay-bio"><?php print $mRow['bio']; ?></div>
            <div style="clear:both;"></div>
            <?php $content.=ob_get_clean();
         }else{ //CGA STAFF
            $sRow=processDB('queryAssoc',"SELECT * FROM `staff` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
            if($sRow['myimg_1']){
               $imgData=imageOutput(array('outputFolder'=>'overlay','src'=>$sRow['myimg_1'],'maxW'=>250,'maxH'=>250,'format'=>'jpg','output'=>"array",'noEnlarge'=>1,'forceSize'=>0,'cropToH'=>0,'cropToW'=>0));
               $content.='<img class="staff-image" src="'.$imgData[3].'" width="'.$imgData[1].'" height="'.$imgData[2].'" alt="'.str_replace('"','',$sRow['name']).'" />';
            }
            $content.='<h3 class="staff-name">'.$sRow['name'].'</h3>';
            if($sRow['position']){$content.='<div class="staff-position">'.$sRow['position'].'</div>';}
            if($sRow['phone']){$content.='<div class="staff-phone">'.$sRow['phone'].'</div>';}
            if($sRow['eAdd']){
               $eAdd=decryptData(accessData('encstr'),$sRow['eAdd']);
               $content.='<div class="staff-email"><a href="mailto:'.$eAdd.'">'.$eAdd.'</a></div>';
            }
            if($sRow['bio']||$sRow['blogBio']){$content.='<div class="staff-bio-outer"><div class="staff-bio">'.($sRow['bio']?$sRow['bio']:$sRow['blogBio']).'</div></div>';}
            $content='<div class="staff-enclose">'.$content.'</div>';
         }
      break;
      case 'members': //CGA
         $mRow=processDB('queryAssoc',"SELECT * FROM `members` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
         if($mRow['myimg_1']){
            $content.=imageOutput(array('src'=>$mRow['myimg_1'],'output'=>'img','outputFolder'=>'page_overlay','maxW'=>360,'maxH'=>100,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0));
            $content.='<div style="background:url(/_images/shared/dots-horiz.gif) bottom left repeat-x;height:12px;margin-bottom:14px;">&nbsp;</div>';
         }
         $content.='<div style="padding:0px 10px 10px 10px;">
            <div style="font-size:16px;line-height:normal;color:#020202;">'.$mRow['name'].'</div>';
            if($mRow['weblink']){$content.='<a style="font-size:12px;line-height:normal;display:block;margin-top:2px;" target="_blank" href="'.$mRow['weblink'].'">'.$mRow['weblink'].'</a>';}
            if($mRow['memSince']){$content.='<div style="font-size:12px;line-height:normal;font-weight:bold;color:#020202;margin-top:8px;">Member Since '.$mRow['memSince'].'</div>';}
            if($mRow['profile']){$content.='<div style="font-size:12px;line-height:16px;margin-top:3px;margin-top:8px;">'.$mRow['profile'].'</div>';}
         $content.='</div>';
      break;
      case 'kids': //CSC
         $altDbOpen=accessData('altTableDbCheck','connect',$tbl);
         $mRow=processDB('queryAssoc',"SELECT * FROM `".$tbl."` WHERE `approved`='1' AND `id`='".$id."' LIMIT 1");
         if($altDbOpen){connectDB();$altDbOpen=0;}
         if($mRow['myimg_1']){
            $content.='<div class="staff-overlay-img">';
            $content.=imageOutput(array('src'=>$mRow['myimg_1'],'output'=>'img','outputFolder'=>'pgOverlay','maxW'=>280,'maxH'=>320,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0,'class'=>'image-shadow'));
            $content.='</div>';
         }
         ob_start(); ?>
         <h3 class="staff-overlay-title"><?php print $mRow['title']; ?></h3>
         <?php if($mRow['arrival']){ ?>
            <div class="staff-overlay-creds">
               Arrived On: &nbsp;<span class="bold"><?php print date("n/j/y",$mRow['arrival']); ?></span>
         </div>
         <?php } ?>
            <div><a href="/give?p=kids-<?php print $mRow['id']; ?>" class="cssBtn1">Sponsor Now &#x00bb;</a></div>
            <div class="staff-overlay-bio"><?php print $mRow['bio']; ?></div>
         <?php $content.=ob_get_clean();
      break;
      case 'prod_reviews'://added for MOORE sites - 5/31/22
         $content='<h3>More Customer Reviews</h3>';
         $rTbl='testimonials'; $dispLimit=accessData($_SESSION['masterPrefs']['reviewDispLimit'])?accessData($_SESSION['masterPrefs']['reviewDispLimit']):3;
         if(table_exists('_table_relations')){
            $tq="SELECT ".$rTbl.".* FROM _table_relations JOIN ".$rTbl." WHERE _table_relations.tbl2='_estore_items' AND _table_relations.row2='".intval($id)."' AND _table_relations.tbl1='".$rTbl."' AND _table_relations.row1=".$rTbl.".id ".
            "AND ".$rTbl.".actionContent!='' AND ".$rTbl.".approved='1' ORDER BY `dispOrder`+0 ASC LIMIT ".$dispLimit.",1000";
            $tRes=processDB('query',$tq);
         }else{
            $tRes=processDB('query',"SELECT * FROM `".$rTbl."` WHERE (`assocProds` LIKE '%|".intval($id)."' OR `assocProds` LIKE '%|".intval($id)."~%') AND `approved`='1' ORDER BY `dispOrder`+0 ASC LIMIT ".$dispLimit.",1000");
         }
         $rwCt=0;
         $dWidth=$_SESSION['mediaDef']['shopPopReview']['maxW']?$_SESSION['mediaDef']['shopPopReview']['maxW']:320;
         $dHeight=$_SESSION['mediaDef']['shopPopReview']['maxH']?$_SESSION['mediaDef']['shopPopReview']['maxH']:240;
         while($tRow=processDB('assoc',$tRes)){$rwCt++;
            $tImg=$tRow['myimg_1']&&$_SESSION['masterPrefs']['reviewImgUpload']=='yes'?imageOutput(array('src'=>$tRow['myimg_1'],'output'=>'returnRelURL','outputFolder'=>'pg_thumb','maxW'=>$dWidth,'maxH'=>$dHeight,'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1)):'';
            $content.='<div class="shopPopReview">'.(!$tImg?'':'<div class="flex-container"><div><img src="'.$tImg.'" alt="'.basename($tImg).'" /></div><div>').
            ($tRow['title']?'<p class="shopPopReviewTitle">'.$tRow['title'].($tRow['credit']?'<br /><span>'.$tRow['credit'].'</span>':'').'</p>':'').
            ($tRow['prodContent']?$tRow['prodContent']:$tRow['actionContent']).(!$tRow['title']&&$tRow['credit']?'<p class="shopPopReviewCredit">'.$tRow['credit'].'</p>':'').
            ($tRow['date']&&$_SESSION['masterPrefs']['showReviewDate']=='yes'?'<div class="shopPopReviewDate">'.date("F j, Y",$tRow['date']).'</div>':'').(!$tImg?'':'</div></div>').'</div>';
         }
      break;
      case 'testimonials':
         if(!$mRow=processDB('queryAssoc',"SELECT * FROM `testimonials` WHERE `approved`='1' AND `id`='".intval($id)."' LIMIT 1")){print '';exit;} //12-8-23 return empty string if no record found
         $content.='<div>';
         if($mRow['myimg_1']){
            $imgData=imageOutput(array('src'=>$mRow['myimg_1'],'output'=>'array','outputFolder'=>'page_overlay','maxW'=>520,'maxH'=>320,'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0,'fillToSize'=>1));
            #$content.='<img src="'.$imgData[3].'" width="'.$imgData[1].'" height="'.$imgData[2].'" alt="'.str_replace('"',"",$mRow['name']).'" style="width:'.$imgData[1].'px;height:'.$imgData[2].'px;" />';
            $imgID='tImg_'.rand(100000,9999999);
            $content.='<img src="/_images/shared/spacer.gif" width="520" height="320" alt="'.str_replace('"',"",$mRow['name']).'" style="width:520px;height:320px;visibility:hidden;" id="'.$imgID.'" />
            <script>
            $("#'.$imgID.'").one("load",function(){$("#'.$imgID.'").css({"visibility":"visible","display":"none"}).fadeIn(200);})  
            .attr("src","'.$imgData[3].'") //Set the source so it begins fetching
            .each(function(){if(this.complete){$(this).triggerHandler("load");}}); //Cache fix for browsers that dont trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
            </script>';
         }
         $content.='</div><div>'.trim(str_replace('<p>&nbsp;</p>','',$mRow['actionContent'])).'<div>&mdash; '.ucwords(str_replace("\n",' / ',$mRow['credit'])).'</div></div>';
         if($rt=='ajax'){
            print $content;exit;
         }else{ ob_start(); 
            $mRecs=array();
            $mRes2=processDB('query',"SELECT * FROM `testimonials` WHERE `approved`='1' ORDER BY `dispOrder` ASC");
            while($mRow2=processDB('assoc',$mRes2)){$mRecs[]=$mRow2['id'];}
            ?>
               <div class="show599 testimonials-swipe-note">Swipe left or right for more</div>
               <div class="testimonials-overlay-loading">
                  <div class="testimonials-overlay-container"><?php print $content; ?></div>
                  <div class="testimonials-overlay-nav hide599">
                     <div class="testimonials-overlay-nav-prev handCursor" onclick="updateTestimonial('back');"><div></div></div>
                     <div class="testimonials-overlay-nav-next handCursor" onclick="updateTestimonial('next');"><div></div></div>
                  </div>
               </div>
               <script>
               mRecs=[<?php print implode(',',$mRecs); ?>];
               mRecTotal=mRecs.length;
               mRecPos=<?php print array_search($mRow['id'],$mRecs); ?>;
               testimonialOverlayUpdate=0;
               function updateTestimonial(dir){
                  if(dir=='next'){
                     mRecPos=mRecPos==mRecTotal-1?0:mRecPos+1;
                  }else if(dir=='back'){
                     mRecPos=mRecPos==0?mRecTotal-1:mRecPos-1;
                  }
                  //console.log(mRecPos+', '+mRecs[mRecPos]);
                  $(".testimonials-overlay-container").animate({opacity:0},200,function(){
                     //curHeight=$(".testimonials-overlay-container").height();
                     //$(".testimonials-overlay-container").css('min-height',curHeight);
                     $.get("/content/pages/overlay.php?id="+mRecs[mRecPos]+"&tbl=testimonials&rt=ajax",{},function(content){
                        $(".testimonials-overlay-container").html(content);
                        $(".testimonials-overlay-container").animate({opacity:1},200);
                     });
                  });
               }
               
               $(document).ready(function(){
                  //add touchswipe for mobile devices
                  if(mobileOrTabletDevice){
                     $(".testimonials-overlay-container").touchwipe({
                        wipeLeft: function() {updateTestimonial('next');},
                        wipeRight: function() {updateTestimonial('back');},
                        //min_move_x: 20,
                        //min_move_y: 20,
                        preventDefaultEvents: false
                     });
                  }
               });
            </script>
               
            <?php $content=ob_get_clean();
         }
      break;
   }
}

//NOPAIN - add back button if requested
if($olNavExtras){#error_log('act: '.$act);
   $content='<div class="overlay-back"><a href="javascript:'.($act=='back'?'history.back();':"hidePopDiv('".$tp."');").'" tabindex="0">'.($act=='back'?'&#x2039; Back':(!empty($act)?ucwords($act):'Close')).'</a>'.$xtraTopNav.'</div>'.$content;
}

//output overlay content - start with ADA compliant focus for overlay ?>
<a id="<?php print $tp; ?>PopFocus" style="position:absolute;z-index:-1;text-decoration:none;line-height:1em;font-size:9px;outline:none!important;">&nbsp;</a>
<script>setTimeout(function(){$("#<?php print $tp; ?>PopFocus").focus();},300);</script>
<?php if($showClose){ //setup the overlay close javascript - add loginReload check if we're in an account related overlay - $closeViaHistoryBack used by TLC Rentals
	$closeJS=!empty($closeViaHistoryBack)?'window.history.back();':"hidePopDiv('".$tp."');"; if(strpos($tbl,'acct')!==false){$closeJS="if(loginReload==1){top.location.href=top.location.pathname+top.location.search;}else{".$closeJS."}";} ?>
	<a class="<?php print $tp; ?>PopClose" role="button" onclick="<?php print $closeJS; ?>" aria-label="Close Window" tabindex="0"><span></span><span></span><?php print $olNavCloseTitle?'<div>CLOSE</div>':''; ?></a>
<?php } 
if($header){ ?><div id="<?php print $tp; ?>PopHeaderDiv" class="popHeaderDiv_<?php print $tbl; ?>"><?php print processContent($header); ?></div><?php }
if($title){ ?><div id="<?php print $tp; ?>PopTitle" class="popTitleDiv_<?php print $tbl; ?>"><?php print $title; ?></div><?php } 
if($content){ ?><div id="<?php print $tp; ?>PopScrollDiv" class="popScrollDiv_<?php print $tbl; ?>"><?php print processContent($content); ?></div><?php }
if($footer){ ?><div id="<?php print $tp; ?>PopFooterDiv" class="popFooterDiv_<?php print $tbl; ?>"><div id="<?php print $tp; ?>PopFooterFade"></div><?php print processContent($footer); ?></div><?php } 

?>