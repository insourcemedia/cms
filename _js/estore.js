//********************************************************//
//*********** eSTORE VARIABLES AND FUNCTIONS *************//
//********************************************************//

/**** show/hide of the shop overlay is done via the showPopDiv/hidePopDiv functions in the site.js code ****/

///// ITEM CATEGORY/ALL DISPLAY FUNCTIONS AND VARIABLES /////

var itemPrevID=0;
var showItemPrev=0;
var prevPosX=0;
var prevPosY=0;

function shopSubcatGroupFilter(primarySubFilter){
	//rebuild the URL based on all current subgroup Select list values, if one is marked as the UrlSubCat, use it to update the URL itself - the others will be GET arguments
	estoreArgs="";
	//create argument and subcat URL values from all available subcatgroup lists
	$(".shopSubcatGroupSelect").each(function(){
		argName=$("#"+$(this).attr('id')+'_lookupURL').val();
		//if the curent group select list is the main URL based subcat for this area, update the sSubCatURL
		if($(this).hasClass('shopSubcatUrlGroup')){sSubCatGroupURL=argName; sSubCatURL=$(this).val();}
		else if($(this).val()!=""){estoreArgs+=((estoreArgs?'&':'?')+argName+"="+$(this).val());}
	});
	//create a new estore URL based on collected values - NOTE that here we DO NOT show the subCatGroup alone - if there is a sSubCatGroupURL available but no sSubCatURL, skip both
	//if this function was called by the primary subCatGroup, we DO NOT add any of the estoreArgs - they will be reset
	top.location.href='/estore'+(scType=='PromoPage'?'/sale':'')+(sCatURL?'/'+sCatURL:'')+(sSubCatGroupURL&&sSubCatURL?'/'+sSubCatGroupURL:'')+(sSubCatURL?'/'+sSubCatURL:'')+(primarySubFilter?'':estoreArgs);//+(sItemURL?'/'+sItemURL:'')+(sPg?'?pg='+sPg:'');
	return;
}

function prepItemPrevPop(itmID){
	if(itemPrevID!=itmID){ 
		clearTimeout(showItemPrev);
		itemPrevID=itmID;
		showItemPrev=setTimeout(function(){setItemPrevPop(itmID)},150);	
	}
}

function setItemPrevPop(itmID){
	if(itemPrevID==itmID){ 
		$("#shopItemPrevDiv").stop().css({'display':'none'});
		$("#shopItemPrevTxt").html($("#shopItemText"+itmID).html());
		$("#shopItemPrevImg").stop().attr('src',"/_images/shared/spacer.gif"); //must set this spacer here so current image will always trigger onload function
		$.get("/_libs/image_output.php?output=printData&outputFolder=itemPreview&maxW=320&maxH=430&quality=90&cropToW=1&cropToH=0&src="+$("#shopItemImgSrc"+itmID).val(),{},
			function(html){ if(itemPrevID==itmID){
				iData=html.split('|');
				//first update the preview overlay position based on the size of the returned image
				prevPosX=parseInt(iData[1])+30;
				prevPosY=parseInt(iData[2]/2)+15;
				newX=posX-prevPosX; newY=posY-prevPosY;
				$("#shopItemPrevDiv").css('left',newX>0?newX:posX+35);
				$("#shopItemPrevDiv").css('top',newY>10?newY:10);
				//$("#shopItemPrevDiv").css('left',posX-prevPosX);
				//$("#shopItemPrevDiv").css('top',posY-prevPosY);
				//next, load the new image
				$("#shopItemPrevImg").attr('src',iData[3]);
			} }
		);
	}
}

function showItemPrevPop(){
	if($("#shopItemPrevImg").attr('src')!="/_images/shared/spacer.gif" && itemPrevID!=0){
		$("#shopItemPrevDiv").stop().css({'display':'none','opacity':1}).fadeIn(200);	
	}
}

function hideItemPrevPop(itmID){
	if(itemPrevID==itmID){ itemPrevID=0;
		$("#shopItemPrevDiv").stop().fadeOut(150);
	}
}

//function to retrieve mouse x-y pos and position the preview div overlay
function moveItemPreview(e){
	if(!e){e = window.event;}
	//tg = (window.event) ? e.srcElement : e.target;
	//if(tg.id!=null){alert('in mouseDiv, event='+e+"event.tg.id="+tg.id);}
	posX = 0; posY = 0;
	if(e.pageX || e.pageY){
		posX = e.pageX;
		posY = e.pageY;
	}else if(e.clientX || e.clientY){
		posX = e.clientX + document.body.scrollLeft + document.documentElement.scrollLeft;
		posY = e.clientY + document.body.scrollTop + document.documentElement.scrollTop;
	}
	//posX and posY contain the mouse position relative to the document - apply the new positioning to the popup div
	newX=posX-prevPosX; newY=posY-prevPosY;
	$("#shopItemPrevDiv").css('left',newX>0?newX:posX+30);
	$("#shopItemPrevDiv").css('top',newY>10?newY:10);
	return true;
}

///// ITEM DETAIL FUNCTIONS AND VARIABLES /////

var curShopPopImg=0;
var curShopPopImgSlideStart=0;
var shopPopImgLoadInt=0;
var shopPopInit=0;
var shopPopShowGalleryOverlay=1; //this may be overridden in the estore-detail.php script IF the current store does NOT allow gallery overlays on item detail pages

function shopPopTarget(inPopDiv){
	return "#"+(inPopDiv?"stPopScrollDiv":"shopPopContainer")+" ";
}

function switchShopPopTab(inPopDiv,newTab){
	shopDiv=shopPopTarget(inPopDiv);
	$(shopDiv+"#shopPopTabs a").each(function(){
		$(this).removeClass('liveTab');
		if($(this).attr('id')==newTab+'Tab'){$(this).addClass('liveTab');}						
	});
	$(shopDiv+"#shopPopTabsContent div").each(function(){ //alert($(this).attr('id').indexOf('tabContent'));
		ckID=String($(this).attr('id')); //alert(ckID);
		if(ckID.indexOf('TabContent')!==-1){   
			$(this).css('display',ckID==newTab+'TabContent'?'block':'none');
		}
	});
}

function shopPopImgLoadAnim(inPopDiv,dir){
	shopDiv=shopPopTarget(inPopDiv);
	clearTimeout(shopPopImgLoadInt);
	if(dir=='show'){
		$(shopDiv+"#shopPopImgLoading").stop().css({'display':'none','opacity':1}).fadeIn(150);
	}else{
		$(shopDiv+"#shopPopImgLoading").stop().css('display','none');
	}
}

function updateShopPopImg(inPopDiv,imgInc){
	shopDiv=shopPopTarget(inPopDiv);
	imgSlide=0;//if imgInc is back or next, this will trigger left/right slide of images
	//9-2-21 add prev/next functionality for mobile nav arrows - HODAG
	switch(imgInc){
		case 'back': imgInc=curShopPopImg-1; imgSlide=20;
			if(imgInc<0){imgInc=$("#shopPopThumbsDiv img").length-1;}
		break;
		case 'next': imgInc=curShopPopImg+1; imgSlide=-20;
			if(imgInc>=$("#shopPopThumbsDiv img").length){imgInc=0;}
		break;
	}
   if(curShopPopImg==imgInc){return;} //9-27-25 - dont reload current image
	curShopPopImg=imgInc; //console.log('imgInc: '+imgInc);
	//add thumb hilight class - HODAG
	$(shopDiv+'.shopPopThumbImg, '+shopDiv+'.shopPopThumbImgFirst').removeClass('shopPopThumbImgActive');
	$(shopDiv+'#shopPopThumbImg'+curShopPopImg).addClass('shopPopThumbImgActive');
	shopPopImgLoadAnim(inPopDiv,'hide');
	$(shopDiv+"#shopPopImgDiv").height($(shopDiv+"#shopPopImgDiv").height()).stop().animate({opacity:0,left:imgSlide},250,'easeInOutQuad',
		function(){
			$(shopDiv+"#shopPopImgDiv").css({left:-imgSlide});//reset img left for slide in if needed
			iData=$(shopDiv+"#shopPopImgData"+curShopPopImg).val().split('|');
			shopPopImgLoadInt=setTimeout(function(){shopPopImgLoadAnim(inPopDiv,'show');},750);	
			$.post("/content/pages/estore-detail.php",{inc:curShopPopImg,src:iData[0],txt:iData[1],alt:iData[2],pop:inPopDiv},
				function(data){$(shopDiv+"#shopPopImgDiv").html(data);}
			);
		}
	);
}

function showShopPopImg(inPopDiv,loadCloudZoom){
	shopDiv=shopPopTarget(inPopDiv);
	clearTimeout(shopPopImgLoadInt);
	if(shopPopInit==0){ //only show the magnifier on the initial page load
		shopPopInit=1;
		if((loadCloudZoom==1||shopPopShowGalleryOverlay==1)&&$(shopDiv+"#shopPopImgMagnify").length>0){$(shopDiv+"#shopPopImgMagnify").fadeIn(300,function(){setTimeout(function(){$(".shopPopImgMagnify").fadeOut(900);},300);});}
	}
	//$(shopDiv+"#shopPopImgDiv").css({display:'none',opacity:1,height:''}).fadeIn(200);
	$(shopDiv+"#shopPopImgDiv").stop().css({display:'block',opacity:0,height:''}).animate({opacity:1,left:0},250,'easeInOutQuad'); //9-2-21 added animate for possible left/right img slide 
	if(loadCloudZoom==1){$(shopDiv+'.cloud-zoom').CloudZoom();}
}

function cloudZoomClicked(inPopDiv){
	shopDiv=shopPopTarget(inPopDiv);
	if(shopPopShowGalleryOverlay==1&&($(shopDiv+"#shopPopImgMagnify").length==0||$(shopDiv+"#shopPopImgMagnify").css('visibility')!='hidden')){ //2-3-22 DBH - if magnifier is set to visibility hidden via css, then we DONT want to offer overlays
		top.Shadowbox.open(top['gc__gallery_shopPop'][curShopPopImg]);
	}
}	

/*function loadStoreCat(step,id){
	switch(step){
		case 1:
			//update the title links
			$("#shopCatsDiv").children().removeClass('shopCatItemLive');
			$("#catTitle"+id).addClass('shopCatItemLive');
			//$("#updatingDiv").css("display","block");
			$("#updatingDiv").fadeIn(250,function(){
				$.get("/content/pages/estore-content.php?c="+id,{},function(html){loadStoreCat(2,id,html);});
			});
		break;
		case 2:
			$("#catItemsDiv").html(data);
			$("#catDescription").html('').html($("#catDesc"+id).val());
			//$("#updatingDiv").css("display","none");
			$("#updatingDiv").fadeOut(250);
		break;
	}
}*/

function addToCart(curItemID,curItemOpt,useForm,inPopDiv,wlSite){//alert('add to cart - id:'+curItemID); wlSite is JSD
	//reset variables
	curItemQty=1; //curItemAddlOpt="";
	curItemOpt=curItemOpt||""; //set default for curItemOpt if not provided
	useForm=useForm||0; //set default for useForm if not provided
   inPopDiv=inPopDiv||0;
   wlSite=wlSite||0; //wlSite is JSD
	shopDiv=shopPopTarget(inPopDiv);
	
	//check for item option selection IF one was not provided AND is available on the current page
	if(curItemOpt=="" && $(shopDiv+"#item_opt").length>0){
		if($(shopDiv+"#item_opt").val()=='unavailable'){alert('Sorry, this item is currently unavailable. Please check back soon.');return;}
		else if($(shopDiv+"#item_opt").val()==''){alert("Please select a "+removeHtmlTags($(shopDiv+"#itemOptsTitle").html())); $(shopDiv+"#item_opt").focus(); return;}
		else{curItemOpt=$(shopDiv+"#item_opt").val();}
	}
	/*//check for additional option
	if($("#item_addlOpt").length>0){
		if($("#item_addlOpt").val()==''){alert("Please select a "+$("#item_addlOptsTitle").val()); $("#item_addlOpt").focus(); return;}
		else{curItemAddlOpt=$("#item_addlOpt").val();}
	}*/
	//check for quantity selection - cannot be less than one
	if($(shopDiv+"#item_qty").length>0){
		if($(shopDiv+"#item_qty").val()=='unavailable'){alert('Sorry, this item is currently unavailable. Please check back soon.');return;}
		else{curItemQty=parseInt($(shopDiv+"#item_qty").val());}
		if(Number.isNaN(curItemQty)||curItemQty<=0){curItemQty=1;$(shopDiv+"#item_qty").val(curItemQty);}//make sure the quantity is at least 1
	}
	//check for customer note - 11-20-20 BLC
	curItemNote=$(shopDiv+"#item_note").length>0?$(shopDiv+"#item_note").val():'';

   //save current category title - useful for multi-cat stores to save accurate cat title rather than attempting cat title lookup during add-to-cart process - 5-1-24 MOORE
   curItemCatID=$("#item_catID").length>0?$("#item_catID").val():''; //this value is NOT inside shopDiv
   //curItemCatTitle=$("#item_catTitle").length>0?$("#item_catTitle").val():'';

	//route submission and variable setup according to cart type
	switch($("#cartType").val()){
		case 'pp'://convert and prepare item values for paypal usage
			$("#item_number").val($(shopDiv+"#item_num").val());
			$("#item_name").val($(shopDiv+"#item_title").val()+($(shopDiv+"#item_pickupOnly").val()=='1'?' (Pick-up Only)':'')+(curItemNote?' - '+$(shopDiv+"#shopPopNoteTitle").html()+' '+curItemNote:''));
			$("#amount").val($(shopDiv+"#item_price").val());
			$("#quantity").val(curItemQty);
			//$wt=parseInt($("#item_weight").val())/16; //convert weight to pounds
			//alert($("#item_weight").val());
			$("#weight").val($(shopDiv+"#item_weight").val());
			//add item option selection if needed
			if(curItemOpt!=""){$("#on0").val(removeHtmlTags($(shopDiv+"#itemOptsTitle").html()));$("#os0").val(curItemOpt);}
			//add item additional option if needed
			//if(curItemAddlOpt!=""){$("#on"+(curItemOpt!==""?1:0)).val($("#item_addlOptsTitle").val());$("#os"+(curItemOpt!==""?1:0)).val(curItemAddlOpt);}
			//check for free/no shipping for this item - also applies to pick-up only items
			if($(shopDiv+"#item_freeShip").val()=='1'||$(shopDiv+"#item_pickupOnly").val()=='1'){$("#xnoship").attr('name','shipping').attr('id','shipping');} //indicate no-shipping cost for this item
			$("#addItemForm").trigger("submit"); //submit form
			if($(shopDiv+"#item_freeShip").val()=='1'||$(shopDiv+"#item_pickupOnly").val()=='1'){$("#shipping").attr('name','xnoship').attr('id','xnoship');} //reset no-shipping input
		break;
		case 'onsite': //for onsite checkout, just grab the item ID and any user editable item parameters, any fixed item parameters will be read from the database in the cart script
			if($(shopDiv+"#shopPopCartNavAdd").length>0){$(shopDiv+"#shopPopCartNavAdd").css('display','none');}
			if($(shopDiv+"#shopPopCartNavAdding").length>0){$(shopDiv+"#shopPopCartNavAdding").css('display',(wlSite==1?'block':'inline-block'));}
			if(useForm==1){
				$("#itmID").val(curItemID);
				$("#itmQty").val(curItemQty);
				$("#itmOpt").val(curItemOpt);
				if($("#itmNote").length>0){$("#itmNote").val(curItemNote);}
				if($("#itmCatID").length>0){$("#itmCatID").val(curItemCatID);}
				//if($("#itmCatTitle").length>0){$("#itmCatTitle").val(curItemCatTitle);}
				//$("#itmAddlOpt").val(curItemAddlOpt);
				//$("#itmAddlOptTitle").val($("#item_addlOptsTitle").val());
				$("#addItemForm").trigger("submit");
			}else{
				var subVars=new Object();
				subVars["itmAct"]='add';
				subVars["itmID"]=curItemID;
				subVars["itmQty"]=curItemQty;
				subVars["itmOpt"]=curItemOpt;
				subVars["itmNote"]=curItemNote;
				subVars["itmCatID"]=curItemCatID; 
				//subVars["itmCatTitle"]=curItemCatTitle;
				//subVars["itmAddlOpt"]=curItemAddlOpt;
				//subVars["itmAddlOptTitle"]=$("#item_addlOptsTitle").val();
				//alert('itmAct='+subVars["itmAct"]+', itmID='+subVars["itmID"]+', itmQty='+subVars["itmQty"]+', itmOpt='+subVars["itmOpt"]);
				$.post("/content/pages/estore-cart-content.php?ajaxUpdate=1",subVars,function(data){
					$(shopDiv+"#shopPopCartNavAdd").css('display',(wlSite==1?'block':'inline-block')); 
					$(shopDiv+"#shopPopCartNavAdding").css('display','none'); 
					$(shopDiv+"#shopPopAddedAlert").html(data);
					$(shopDiv+"#shopPopAddedAlert").stop().fadeIn(150,
						//if on a mobile device, scroll up to make sure the item-added overlay is completely visible
						function(){if(mobileOrTabletDevice==1){
							topOffset=window.parent.topOffsetCalc(); //topOffsetCalc() is in shared.js
							//topOffset=($(".mobileFixedNavBar").length>0?$(".mobileFixedNavBar").height():($("#header-reference").length>0?$("#header-reference").height():0))+30;
							$.scrollTo(($(shopDiv+"#shopPopAddedAlert").offset().top-topOffset),300,{easing:'easeInOutQuad','axis':'y',onAfter:function(){}});
						}}
					);
				});
			}
		break;
	}
}

function shopAddAjaxClose(){
	$(".shopPopAddedAlert").stop().fadeOut(150);
}

/*//DONT THINK WE'RE USING THIS ANYMORE...
function swapShopImgDetail(imgURL,imgW,imgH){
	//alert('in swapImgDetail');
	//$("#shopPopImgDiv").html('loading image...');
	$("#shopPopLoadingAnim").stop().css('display','block');
	$.get("/_libs/image_output.php?output=printPath&outputFolder=detail&maxW="+imgW+"&maxH="+imgH+"&quality=70&cropToW=1&cropToH=1&format=jpg&src="+imgURL,{},function(html){$("#shopPopDetailPic").attr('src',html);$("#shopPopLoadingAnim").stop().fadeOut(200);});
}*/

//*****************************************************************//
//*********** CART & CHECKOUT VARIABLES AND FUNCTIONS *************//
//*****************************************************************//

//cart vars
var cartAltsOpen=0;
var autoUpdateCart=0;
var autoUpdateWait=500;
var curCartNavAct="";
//shipping vars
var shipToInputs=new Array('address','address2','city','state','zip','country'); 
var autoUpdateShip=0;
var autoUpdateShipWait=700;

function incrementItemQty(itmID,itmOpt,cID,dir){ //1/28/26 - moore
   q=parseInt($("#qty_"+cID).val());
   if(dir=='-'){q-=1;}
   if(dir=='+'){q+=1;}
   if(q<=0){
      updateCart('remove',itmID,itmOpt,cID);
   }else{
      $("#qty_"+cID+"Disp").html(q).css('backgroundColor','#fff047');
      $("#qty_"+cID).val(q);
      alertQtyAlt(itmID,itmOpt,cID,0);
   }
}

function alertReorderAlt(itmID,cID,admin){
	cartAltsOpen=1; clearInterval(autoUpdateCart);
	itmOpt=$("#reorder_"+cID).val();
	autoUpdateCart=setInterval("updateCart('itmAutoReorder','"+itmID+"','"+itmOpt+"','"+cID+"',"+admin+")",autoUpdateWait);
	$("#reorder_"+cID).css('backgroundColor','#fff047');
	//$("#reorderUpdateDiv_"+cID).css('display','block');
}

function alertQtyAlt(itmID,itmOpt,cID,admin){
	cartAltsOpen=1; clearInterval(autoUpdateCart);
	autoUpdateCart=setInterval("updateCart('qty','"+itmID+"','"+itmOpt+"','"+cID+"',"+admin+")",autoUpdateWait);
	$("#qty_"+cID).css('backgroundColor','#fff047');
	//$("#qtyUpdateDiv_"+cID).css('display','block');
}

function alertOptAlt(itmID,cID,admin){//alert('alertOptAlt, '+$("#opt_"+cID).val());
	clearInterval(autoUpdateCart);
	if($("#opt_"+cID).length==0 ||$("#opt_"+cID).val()==''){return;}
	cartAltsOpen=1; 
	itmOpt=$("#opt_"+cID).val();
	autoUpdateCart=setInterval("updateCart('optAdd','"+itmID+"','"+itmOpt+"','"+cID+"',"+admin+")",autoUpdateWait);
	$("#opt_"+cID).css('backgroundColor','#fff047');
	//$("#optUpdateDiv_"+cID).css('display','block');
}

function enteringCode(type){
	//cartAltsOpen=1; - promo/credit codes will be automatically checked when proceeding to shipping
	$("#"+type+"Code").css('backgroundColor','#fff047');
	$("#"+type+"CodeApply").css('visibility','visible');	
}

function itemFormReqCheck(){
   if($(".itmFormReq").length>0){
      fmReq=$(".itmFormReq").first().val()+'|1'; //console.log('fmReq: '+fmReq);
      showPopDiv('fl',fmReq,'store-item-form-req','','',1,30,'',1,'',900);
      return false;
   }
   return true;
}

//showPopDiv(popType,rID,tbl,rt,act,noPgUpdate,vertPos,content,step,altURL,altWidth,addPopMedia,ajaxContent)
function membershipTermsReq(ckout){
   act=$("#memTermsReq").length>0?$("#memTermsReq").val():'';
   showPopDiv('fl',0,'membership-trial-terms',ckout,act,1,0,'',1,'',600);
} 

function membershipTermsAccepted(ckout){
   $.get("/content/pages/overlay.php?tbl=membership-trial-terms-accepted",{},function(ret){
      if($("#memTermsReq").length>0){$("#memTermsReq").remove();}
      if(ckout){cartNav('shipping');}
      else{updateCart('refresh');hidePopDiv('fl',1);}
   });
}

function membershipOfferDeclined(){ //remove membership from cart
   updateCart('remove','999999','');hidePopDiv('fl',1);
}

function cartNav(goto,arg,force){//alert('cartNav, goto: '+goto+', arg: '+arg+', force: '+force);
	//if no argument was provided, use the previously supplied argument, otherwise save the current argument for possible use (used in post-account-login checkout routing)
	if(typeof goto=='undefined' || goto==''){goto=curCartNavAct;}else{curCartNavAct=goto;} //alert(goto);
   if(typeof arg=='undefined'){arg='';}
	if(typeof force=='undefined'){force=0;}

   //4-30-24 MOORE - if facebook pixel store tracking is in use, also run the fbPixelUpdate() function when beginningt the checkout process
   if(arg=='init' && typeof fbPixelUpdate === 'function'){fbPixelUpdate('InitiateCheckout');};

	//if any option selections are required, alert the user
	if(force!=1 && $(".shopCartItemOptsSelect").length>0){
		stopNav=0;
		$(".shopCartItemOptsSelect").each(function(){
			if($('select',this).val()==""){
				alert($('.shopCartItemOptsAlertTitle',this).val());
				//alert('Please select an Item '+$('.shopCartItemOptsTitle span',this).html()+' to continue.');
				$('select',this).focus(); stopNav=1;
			}
		});
		if(stopNav==1){return;}
	}
	//if there are any unsaved changes, alert the user
	if(force==1 || cartAltsOpen==0 || confirm("It appears you have unsaved changes in your order.\nAre you sure you want to continue?")){
		//show the processing nav buttons and hide other nav options
		$(".shopNavBtnsDiv").css("display","none");
		$(".shopNavSubmittingDiv").css("display","block");
		if(arg=='back'&&$(".shopNavProcessBack").length>0&&$(".shopNavProcessSubmit").length>0){
			$(".shopNavProcessBack").css("display","inline-block"); $(".shopNavProcessSubmit").css("display","none");
		}
		//route according to requested action
		switch(goto){
			case 'shop': top.location='/estore'; return; break;
			case 'cart': top.location='/estore-cart'; return; break;
			case 'acct': showPopDiv('ac','','acct','cart'); break;
			case 'ppxpress':
			case 'ppcheckout':
			case 'shipping':
			case 'billing':
			case 'review':
            //6-14-23 DBH - if memTermsReq element exists, the user MUST agree to the membership terms before continuing
            if($("#memTermsReq").length>0){membershipTermsReq(1);
				//if a promo or credit code input exists and is different from the saved promo or credit value, alert the user that the cart must be updated
            }else if(force!=1 && $("#cCode").length>0 && $("#cCode").val()!=$("#cCodeSaved").val()){
					codeAct=$("#cCode").val()!=''?'codeAdd':'codeRemove'; updateCart(codeAct,'c'); alert("Your Merchandise Credit Code value has been changed.\nPlease review your subtotal before proceeding.");
				}else if(force!=1 && $("#pCode").length>0 && $("#pCode").val()!=$("#pCodeSaved").val()){
					codeAct=$("#pCode").val()!=''?'codeAdd':'codeRemove'; updateCart(codeAct,'p'); alert("Your Promo Code value has been changed.\nPlease review your subtotal before proceeding.");
				//if we're moving forward from the cart page, and transactions involve user accounts, and the current user is not logged in, show the account login overlay before continuing
				}else if(force!=1 && curPage.indexOf('cart')!=-1 && txnUsrAccts==1 && txnUsrAcctsPostPurchase!=1 && acctActive==0 && arg!='guest-checkout'){
					showPopDiv('ac','','acct','cart');
				//if selecting to setup a recurring payment, a user account is required
				}else if(force!=1 && curPage.indexOf('cart')!=-1 && txnUsrAccts==1 && txnUsrAcctsPostPurchase!=1 && acctActive==0 && arg=='guest-checkout' && $("#pmtFrequency").length>0 && $("#pmtFrequency").val()!='none'){
					alert("You must log in or create an account to setup automatic reordering");
				//if user accounts are being used, check to see if a) a user is logged in, b) we are tracking purchased items in the user accounts, c) if we are checking for dups, and d) if dups need to be removed
				}else if(force!=1 && curPage.indexOf('cart')!=-1 && txnUsrAccts==1 && acctActive==1 /*&& (txnMemOnlyAutoPromos==1 || txnUsrDupCheck==1)*/){
					//$.get("/content/pages/estore-cart-content.php?sessionUpdate=1",{},function(html){ //reload the cart via ajax to check for any account auto promos
					//	if(txnUsrDupCheck==1){
							$.get("/content/pages/account.php?rt=checkoutUpdates&p=1&ajax=1",{},function(data){
								if(data=='ok'){cartNav(goto,arg,1);}else{updateCart('refresh'); alert(data); hidePopDiv('ac');} //if cart changes were made, show an alert and refresh the cart before continuing
							});
						//}else{
						//	cartNav(goto,arg,1);
						//}
					//});
					return; //dont proceed after setting up the ajax call - final routing will be handled after the ajax call is complete
            }else if(!itemFormReqCheck()){ //11-22-24 SMEI - check for form submission requirements for any items in the cart (after user login above)
               $(".shopNavBtnsDiv").css("display","block");
               $(".shopNavSubmittingDiv").css("display","none");
               return false;
				}else{	
					args=""; //args=$("#cartSessID").length>0?'?cartSessID='+$("#cartSessID").val():'';
					switch(goto){
						case 'ppcheckout': top.location='/estore-process'+args; return; break; //NOTE that the estore-process script will include and process the estore-ppcheckout.php script
						case 'ppxpress': top.location='/estore-ppxpress'+args; return; break;
						case 'shipping': top.location='/estore-shipping'+args; return; break;
						case 'billing': top.location='/estore-billing'+args; return; break;
						case 'review':  top.location='/estore-review'+args; return; break;
					}
				}
			break;
		}
		//revert to showing nav options if user was not re-routed somewhere above
		$(".shopNavBtnsDiv").css("display","block");
		$(".shopNavSubmittingDiv").css("display","none");
	}
}

function updateCart(action,itmID,itmOpt,cID,admin){
	itmOpt=itmOpt||""; //set default value for itmOpt
	cID=cID||0; //set default value for cID
	admin=admin||0; //set default value for admin
	itmNote=$("#itmNote"+cID).length>0?$("#itmNote"+cID).val():""; //set value for user note
	clearInterval(autoUpdateCart);
	sendVals=new Object();
	switch(action){
		case 'remove':
			//if(!confirm("Are you sure you want to permanently remove this item from "+(admin==1?"this order":"your cart")+"?")){return;}
			sendVals.itmID=itmID;
			sendVals.itmOpt=itmOpt;
			sendVals.itmAct='remove';
		break;
		case 'add':
			sendVals.itmID=itmID;
			sendVals.itmOpt=itmOpt;
			sendVals.itmNote=itmNote;
			sendVals.itmAct='add';
		break;
		case 'qty':
			if(!parseInt($("#qty_"+cID).val())||$("#qty_"+cID).val()==0){alert('Quantity cannot be less than 1. Click the remove button to delete an item from your order.');$("#qty_"+cID).attr('value','1');}
			sendVals.itmID=itmID;
			sendVals.itmOpt=itmOpt;
			sendVals.itmNote=itmNote;
			sendVals.itmQty=parseInt($("#qty_"+cID).val());
			sendVals.itmAct='update';
		break;
      case 'notes':
			sendVals.itmID=itmID;
			sendVals.itmOpt=itmOpt;
			sendVals.itmNote=itmNote;
			sendVals.itmAct='notes';
      break;
		case 'optAdd':
			//if($("#opt_"+cID).length==0){alert('No additional options are available for this item.');return;}
			//if($("#opt_"+cID).val()==''){alert('Please select an item option to continue.');$("#opt_"+cID).focus();return;}
			sendVals.itmID=itmID;
			sendVals.itmOpt=itmOpt;
			sendVals.itmNote=itmNote;
			sendVals.itmAct='optAdd';
		break;
		case 'optReset':
			sendVals.itmOptReset=cID;
		break;
		case 'codeAdd':
			if($("#"+itmID+"Code").val()==""){alert('Please enter a '+(itmID=='p'?'promo':'merchandise credit')+' code');return;}
			//sendVals.pCode=$("#pCode").val();
			sendVals[itmID+"Code"]=$("#"+itmID+"Code").val();
			sendVals.itmAct='codeAdd';
		break;
		case 'codeRemove':
			//sendVals.pCode='remove';
			sendVals[itmID+"Code"]='remove';
		break;
      case 'itmAutoReorder':
			sendVals.itmID=itmID;
			sendVals.itmOpt=itmOpt;
			sendVals.itmAct='itmPmtFreq';
      break;
		case 'autoReorder':
			sendVals.newFreq=$("#pmtFrequency").val();
		break;
		case 'refresh':
			//nothing needed, just refreshing the cart to 
		break;
	}
	//now show the loading alert, retrieve the new cart data, and display it
	cartAltsOpen=0; //console.log(sendVals);
	$("#updatingDiv").stop().css({'display':'block','opacity':0}).fadeTo(150,.9);
	$.post(admin==1?"/_panels/admin/_estore_txn_purchases.php":"/content/pages/estore-cart-content.php",sendVals,
		function(html){//console.log('html: '+html);
         goActCk=html.split('|');
         if(goActCk[0]=='page'&&goActCk[1].length>0){top.location.href=goActCk[1]; return;} //if a page is returned, redirect immediately (2-16-26 DBH)
			$("#shopCartDiv").html(html);$("#updatingDiv").stop().fadeOut(150);
			if(typeof contentInitSetup == 'function'){contentInitSetup("#shopCartDiv");}
			if(typeof inputCustomStyle == 'function'){inputCustomStyle("#shopCartDiv");}
			if(typeof inputsConfig == 'function'){inputsConfig("#shopCartDiv");}
		}
	);
}

//JSD whitelabel
function saveCartItemNotes(itmID,itmOpt,cID,admin){
	/*cartAltsOpen=1;*/ clearInterval(autoUpdateCart);
	autoUpdateCart=setInterval("updateCart('notes','"+itmID+"','"+itmOpt+"','"+cID+"',"+admin+")",1000);
   $("#itmNote"+cID).css('backgroundColor','#fefdef');
	//$("#notes_"+cID).css('backgroundColor','#fefdef');
}

//JSD whitelabel
function emailDesignSelections(){
	openOverlay('iframe','Email Design Selections','/content/forms/estore-design-selections.php?prc=sub',600,450);
}

function emailProductSelections(){
	openOverlay('iframe','Submit Product Selections','/content/forms/estore-product-selections.php?prc=sub',700,530);
}
	
//this function is only used when country selection is available
function updateStateSelect(suffix){
	//alert($("#country"+suffix).val());
	//update the state select list if needed depending on the newly selected country
	switch($("#country"+suffix).val()){
		//case 'United+States': $("#state"+suffix).val('states'); break;
		//case 'Canada': $("#state"+suffix).val('provinces'); break;
		case '': $("#state"+suffix).val(''); break;
		case 'US': case 'USA': case 'United States': $("#state"+suffix).val('states'); break;
		case 'CA': case 'CAD': case 'Canada': $("#state"+suffix).val('provinces'); break;
		default: $("#state"+suffix).val('international'); break;
	}
}

function updateCountrySelect(suffix){
	//toggle country select between US, Canada, and 'select one' for international state select
	stateVal=$("#state").val();
	if(stateVal=='international'){
		$("#country"+suffix)[0].selectedIndex=0;
	}else{
		provinces="AB BC MB NB NL NS NT NU ON PE QC SK YT";
		$("#country"+suffix).val($("#state").val()!="" && provinces.indexOf($("#state").val())!=-1?'Canada':'United States');
	}
}

function offerShippingUpdate(iRef){//console.log('offerShippingUpdate');
	if(noShippingOpts==0){
		clearInterval(autoUpdateShip);
		ckRes=shipToCheck(iRef); //console.log(ckRes);
		//simply return if there are empty address fields
		if(ckRes=='empty'){return;}
		///auto update the shipping value if requested
		if(ckRes=='changed'||ckRes=='auto'){
			$("#shipOptsUpdate").removeClass('shopOptBtnRefresh').addClass('shopOptBtnLive');
			if(ckRes=='auto'){autoUpdateShip=setInterval("updateShippingOpts()",autoUpdateShipWait);}
		}
	}
}

function updateNoShipAlert(alertPop){  //10-5-23 HODAG - toggle no ship alert message based on country selection
   if($("#tga").val()=='1' && $("#shopShipRestrictionAlert").length>0){
      $("#shopShipRestrictionAlert").css('display','none');
      if($("#country").val()=='Canada'){if($("#cas").val()!=='1'){$("#shopShipRestrictionAlert").css('display','block');}}
      else if($("#country").val()!='United States'){if($("#gls").val()!=='1'){$("#shopShipRestrictionAlert").css('display','block');}}
      if(alertPop==1 && $("#shopShipRestrictionAlert").css('display')=='block'){alert($("#shopShipRestrictionAlert").html());return false;}
   }
   return true;
}

function shipToCheck(iRef){
	//reset function variables
	shipToChanged=0; emptyFields=0; auto=0;
   //10-5-23 HODAG - check for no shipping alert message update
   updateNoShipAlert();
	//check either ONLY the zip code, or the full address.  
	ckInputs=$("#vsh").val()!='1'?['zip']:shipToInputs;
	//check the input value for indicated ship to fields 
	for(i=0;i<ckInputs.length;i++){
		//return if there is no value for the current ship to input - SKIP address2 since this is optional
		if($("#"+ckInputs[i]).val()==""&&ckInputs[i]!='address2'){//console.log('empty: '+ckInputs[i]);
			emptyFields=1;
			if(iRef==ckInputs[i] && $("#"+ckInputs[i]+"Saved").val()!==""){$("#"+ckInputs[i]).css('backgroundColor','#fff047');}
		//if current and live values are different, do not color the item input
		}else if($("#"+ckInputs[i]+"Saved").val()!=$("#"+ckInputs[i]).val()){
			if($("#"+ckInputs[i]+"Saved").val()!==""){$("#"+ckInputs[i]).css('backgroundColor','#fff047');}
			shipToChanged=1;
			if(iRef=='zip' && $("#"+ckInputs[i]).val().length>=5){auto=1;}
		//if current and live values are the same, do not color the item input
		}else{
			$("#"+ckInputs[i]).css('backgroundColor','#fff');
		}
	}	
	return emptyFields==1?'empty':(shipToChanged==1?(auto==1?'auto':'changed'):'ok');
}

function updateShippingOpts(override){//console.log('updateShippingOpts');
	clearInterval(autoUpdateShip);
	if($("#country").val()==""){alert("Please select a destination country.");return false;}
	ckRes=shipToCheck();
	if(noShippingOpts==0 && (override==1 || ckRes!='ok')){
		//update the saved ship-to values
		for(i=0;i<shipToInputs.length;i++){if($("#"+shipToInputs[i]+"Saved").length>0){$("#"+shipToInputs[i]+"Saved").val($("#"+shipToInputs[i]).val());$("#"+shipToInputs[i]).css('backgroundColor','#fff');}}
		$("#shipOptsUpdate").removeClass('shopOptBtnLive').addClass('shopOptBtnRefresh');
		$("#shipOptsDiv").hide();
		$("#updateShipOptsDiv").show();
		sendVals=new Object();
		sendVals.updateShip=1;
		sendVals.shipSelect=$("#shipSelect").val();
		sendVals.firstName=$("#firstName").val();
		sendVals.lastName=$("#lastName").val();
		sendVals.address=$("#address").val()+($("#address2").length>0&&$("#address2").val()!=""?"\r\n"+$("#address2").val():"");
		sendVals.city=$("#city").val();
		sendVals.state=$("#state").val();
		sendVals.zip=$("#zip").val();
		sendVals.country=$("#country").val();
		$.post("/content/pages/estore-shippingOpts.php",sendVals,function(html){
			$("#shipOptsDiv").html(html).show();$("#updateShipOptsDiv").hide();
			if(typeof inputCustomStyle === 'function'){inputCustomStyle('#shipOptsDiv');} //update input styling if input.js is being used and inputCustomStyle() function is available
		});
		return false;
	}else{
		return true;
	}
}

function updateShipping(action){//console.log('updateShipping');
	//get all the updated values
	subTotalVal=parseFloat($("#sbt").val());
	sTaxRates=$("#str").val();
   if(noShipCountries.length>0 && $("#country").val()!='' && noShipCountries.includes($("#country").val())){ //6-5-24 SMEI - ability to exclude certain countries
      alert(noShipCountryMsg);
      $("#country").val(''); return;
   }
	//if we're updating because a state was selected, CLEAR the zip code field and any current shipping options - UNLESS we have Flat Rate Shipping (frs) 
	//CHANGED 2/26/20 for zubaz - options MAY CHANGE PER STATE even with flat rate shipping - possibility of no express delivery service to Alaska and Hawaii
	if(/*$("#frs").val()!=1 && */action=='state'||action=='country'){
		$("#zip").val('');
		$("#zipSaved").val('');
		if($("#shipOptsTable").length>0 && $("#shipSelect").length>0){ //reset and hide the shipping options if available
			//$("#shipOptsTable tr:eq(1)").css('display','none'); //this causes funkiness on IE 8 --> MAKE SURE RENDERING AS IE7
			$("#shipOptsTable #shipSelectTR").css('display','none'); //this causes funkiness on IE 8 --> MAKE SURE RENDERING AS IE7
			$("#shipSelect").val('');
			$("#shipOptsTable #shipAlertTD").html('<img src="/_images/shared/icon_alert.png" align="absbottom" style="position:relative;top:-1px;height:12px;width:14px;margin-right:5px;" />Enter a zip code for shipping options');
			$("#shipOptsTable #shipAlertTR").css('display',isIE?'inline':'table-row');
		}
	}
	//if there is no taxID for the current user, and the current shipping state is in the sales tax string (which means it has a sales tax value) display the calculated sales tax to the user
	st=$("#state").val(); 
	zp=$("#zip").val();
	if($("#utx").val()!='1' && st!="" && zp!="" && $("#stl").val()!=st+zp && sTaxRates.indexOf(st)!=-1){
		sTaxRates=sTaxRates.substr(sTaxRates.indexOf(st)+3).split(";");
		//if current state rate==zipcheck, we do a zip code lookup to determine the local sales tax rate for this user
		if(sTaxRates[0]!='zipcheck'){
			$("#stc").val(parseFloat(sTaxRates[0])/100); //update the current sale tax rate input value
		}else if($("#stl").val().indexOf(zp)==-1){ //ONLY run the zip2tax lookup once the zip code has changed - this is ZIP based, not state based
			//check for zip based sales tax rate - synchronous ajax call
			$.ajax({
				url: "/content/includes/_estore/zip-tax-lookup.php?zip="+zp,
				success: function(data){
					 //display alert if an error was returned, otherwise use the returned value as the current sales tax rate
					 //2-8-22 ONLY show the alert if it includes the word 'Zip', possibly indicating a text entry issue the user can correct
					if(data.indexOf('Error')!==-1){
						alertMsg=data.split('|')[1];
						if(alertMsg.indexOf('Zip')!=-1){
							alert(alertMsg);
						}
					}else{
						$("#stc").val(parseFloat(data)/100); //update the current sale tax rate input value
					}
				},
				async: false
			});
		}
	}else if(st=="" || zp=="" || sTaxRates.indexOf(st)==-1){
		$("#stc").val(0); //update the current sale tax rate input value to show that the current state has no sales tax, OR there is a taxID in use
	}
	//update the sales tax location value so we don't recheck sales tax value unless the state or zip code changes 
	$("#stl").val(st+zp); 
	//update the sales tax due based on current values (which may have just been updated)
	salesTaxVal=parseFloat($("#stc").val())*parseFloat($("#stv").val());
	//separate the shipping name from the cost
	shippingVals=$("#shipSelect").val().split("|"); shippingVal=parseFloat(shippingVals[1]); if(!shippingVal){shippingVal=0;}
	dropShipVal=$("#dropShip").prop('checked')?parseFloat($("#dsc").val()):0; //CHANGED TO prop FOR JQUERY 1.7.1 COMPATABILITY
	//increase the sales tax due if shipping is taxable and there is value in the selected shipping method
	//NOTE that depending on admin selection, the cost will either be added to the shipping cost display, or the sales tax display
   //console.log('country: '+$("#country").val());
   //7-5-24 Moore - update shipping sales tax and sales tax embed values to accommodate Canada shipping if needed
   csfx=$("#country").val()=='Canada'?'c':'';
	if($("#sts"+csfx).val()==1){
		shipTax=(parseFloat($("#stc").val())*shippingVal);
		if($("#ste"+csfx).val()==1){shippingVal+=shipTax;}else{salesTaxVal+=shipTax;}
	}
	//run any sales tax updates
	//$("#shipOptsTable tr:eq(3)").css('display',(salesTaxVal>0?(isIE?'inline':'table-row'):'none'));
	$("#shipOptsTable #shipSalesTaxTR").css('display',(salesTaxVal>0?(isIE?'inline':'table-row'):'none'));
	$("#salesTaxStateSpan").html(st); //$("#salesTaxStateSpan").html(salesTaxVal>0?st:'');
	$("#salesTaxValueSpan").html(salesTaxVal>0?salesTaxVal.toFixed(2):'0.00');
	//do any action specific page updates
	switch(action){
		case 'all':
		case 'state':
		case 'country':  //ONLY refresh shipping if we're NOT using flat-rate shipping - 
			//CHANGED 2/26/20 for zubaz - options MAY CHANGE PER STATE even with flat rate shipping - possibility of no express delivery service to Alaska and Hawaii
			//NOTE - with ZIP cleared above whenever a state or country change takes place - regardless of flat rate shipping - this should never actually offer a shipping update
			if(/*$("#frs").val()!=1 &&*/ action=='state' || action=='country'){offerShippingUpdate(action);break;}
		case 'shipOpt':
			$("#shipTotalTbl").html(shippingVal.toFixed(2));
			//if the pickup option was selected, and there is an alert to show, then display that alert
			$("#shipOptsTable #shipPickupAlertTR").css('display',((shippingVals[1]=='pickup' && $("#pua").val()==1)?(isIE?'inline':'table-row'):'none'));
			//if a no cost shipping option was selected, show free shipping alert
			$("#shipOptsTable #shipFreeAlertTR").css('display',((shippingVals[0]!='' && shippingVal==0 && $("#fsa").val()==1)?(isIE?'inline':'table-row'):'none'));
			if(action=='shipOpt'){break;}
		/*case 'dropShip':
			if(action!='all'){ //DONT include dropShip update when action=all - dropShip is ONLY updated when the drop ship checkbox is actively clicked
				$("#dropShipTbl").css('display',($("#dropShip").prop('checked')?'block':'none'));
				//if the drop ship checkbox was just checked - clear the shipping fields
				if($("#dropShip").prop('checked')){
					clearList=new Array('firstName','lastName','address','city','zip');
					for(i in clearList){$("#"+clearList[i]).attr('value','');}
					$("#state").prop('selectedIndex',0);
					//reset sales tax as well
					salesTaxVal=0; $("#shipOptsTable tr:eq(3)").css('display','none');
				}
			}*/
		break;
	}
	//calculate and update the order total for display
	orderTotalVal=parseFloat(subTotalVal+salesTaxVal+shippingVal+dropShipVal/*+surchargeVal*/);
	if(orderTotalVal<0){orderTotalVal=0;}//dont allow the total to be less than zero
	//$("#orderTotalTbl").html(orderTotalVal.toFixed(2)+($("#ccd").val()?' <span class="shipTotalCurrencyCode">'+$("#ccd").val()+'</span>':'')); //update the order total display & possible currency code suffix
	$("#orderTotalTbl").html(orderTotalVal.toFixed(2)); //update the order total display & possible currency code suffix
	//updateNavOrderDetails('na',orderTotalVal,'na'); //update the order total shown in the header nav area
}

function copySavedAddress(){
	ck=['firstName','lastName','address','address2','city','state','zip','country'];
	for(i=0;i<ck.length;i++){if($("#"+ck[i]).length>0){$("#"+ck[i]).val($("#s_"+ck[i]).val());}}
}
