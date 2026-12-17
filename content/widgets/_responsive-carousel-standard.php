<?php #carousel setup script for Southdale Eye Clinic - originally setup for Lord + Heinlein - replies on setup in enclosing scripts - see LH or SEC sites for examples

if(strpos($_SERVER['PHP_SELF'],'_responsive-carousel-standard.php')!==false){
	require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
	$checkList=array('ccDiv','ccInitCt','ccDir','ccPvID','ccArea','ccCatID','ccPgID');
	foreach($checkList as $curItem){$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);/*error_log($curItem.': '.$$curItem);*/}
	$retHTML='';#error_log($ccArea.', '.$ccCatID.', '.$pType);
	//route according to ccDiv value
	switch($ccDiv){
		case 'physicians': $pRowCt=processDB('queryRowCt',"SELECT `id` FROM `physicians` WHERE `myimg_1`!='' AND `approved`='1' AND `noCarousel`!='1' ORDER BY `dispOrder`+0 ASC"); break; //SEC
		case 'practice': $pRowCt=processDB('queryRowCt',"SELECT `id` FROM `_categories` WHERE `group`='practice' and `approved`='1' ORDER BY `dispOrder`+0 ASC"); break;
		case 'bios': $pRowCt=processDB('queryRowCt',"SELECT `id` FROM `bios` WHERE `myimg_1`!='' AND `actionContent`!='' AND `homeIntro`!='' AND `approved`='1' ORDER BY `dispOrder`+0 ASC"); break;	
		case 'blog': $pRowCt=processDB('queryRowCt',"SELECT `id` FROM `blog` WHERE `title`!='' AND `actionContent`!='' AND `approved`='1' AND `date`<='".time()."' ORDER BY `date` DESC"); break;
		case 'testimonials': //testimonials may be homepage or practice area page
			if($ccArea=='practice'&&$pType=='item'){
				$q="SELECT testimonials.id FROM _table_relations JOIN testimonials WHERE _table_relations.tbl1='".$ccArea."' AND _table_relations.row1='".$ccPgID."' AND _table_relations.tbl2='testimonials' AND _table_relations.row2=testimonials.id ".
				"AND testimonials.title!='' AND testimonials.actionContent!='' AND testimonials.approved='1' ORDER BY testimonials.dispOrder+0 ASC";
				$pRowCt=processDB('queryRowCt',($q)); #error_log($q);
			}else{
				$tFilter="";
				if($ccArea=='home'){$tFilter="`homepage`='1'";}
				elseif($ccArea=='practice'&&intval($ccCatID)==1){$tFilter="`personal_injury`='1'";}
				elseif($ccArea=='practice'&&intval($ccCatID)==2){$tFilter="`license_defense`='1'";}
				$pRowCt=processDB('queryRowCt',"SELECT `id` FROM `testimonials` WHERE `title`!='' AND `actionContent`!='' AND `approved`='1'".($tFilter?" AND ".$tFilter:"")." ORDER BY `dispOrder`+0 ASC"); 
			}
		break;
	}
	//now check for appropriate records to return for current div	
	$pCt=$ccPvID=='init'?$ccInitCt:1;
	//hide carousel nav controls if not needed
	if($ccPvID=='init' && $pRowCt<=$pCt){$retHTML.='<script>$(".carousel-'.$ccDiv.' .carousel-nav").addClass("carousel-nav-hide");</script>';}
	//error_log($ccPvID.', '.$pRowCt);
	for($i=1;$i<=$pCt;$i++){
		if($ccPvID=='init'){$ccPvID=0;}
		if($ccDir=='prev'){
			$ccPvID=$ccPvID==1?$pRowCt:$ccPvID-1;
		}elseif($ccDir=='next'){
			$ccPvID=$ccPvID==$pRowCt?1:$ccPvID+1;
		}
		switch($ccDiv){
			case 'physicians': //SEC
				$cWidth=290; $cHeight=260; //make sure carousel-img.png default image matches these dimensions
				$bRow=processDB('queryAssoc',("SELECT * FROM `physicians` WHERE `myimg_1`!='' AND `approved`='1' ORDER BY `dispOrder`+0 ASC LIMIT ".($ccPvID-1).",1"));
				$thumbData=imageOutput(array('src'=>$bRow['myimg_1'],'output'=>'array','outputFolder'=>'carousel','maxW'=>$cWidth,'maxH'=>$cHeight,'format'=>'jpg','noEnlarge'=>0,'forceSize'=>0,'cropToW'=>1,'cropToH'=>1/*,'cropDirW'=>'0%'*/,'cropDirH'=>'0%'));
                $linkHref=prepActionLink($bRow['id'],$bRow['action'],"href");
				$linkJS=prepActionLink($bRow['id'],$bRow['action'],"js");
				$retHTML.='
				<div id="_'.$ccPvID.'_'.$ccDiv.'_'.rand(100000,999999).'" class="cc_'.$ccDiv.'_item" onclick="'.$linkJS.'">
            		<div class="cc_'.$ccDiv.'_item_inner">
						<img class="cc_'.$ccDiv.'_item_img_placeholder" alt="carousel-placeholder" src="/_uploads/_defaults/_source/carousel-img.png" />
						<img class="cc_'.$ccDiv.'_item_img" id="cc_'.$ccDiv.'_item_img_'.$bRow['id'].'" alt="'.str_replace('"','',$bRow["myimg_1_cap"]?$bRow["myimg_1_cap"]:$bRow['firstName'].' ' .$bRow['lastName']).'" src="/_uploads/_defaults/_source/carousel-img.png" />
						<script>
                     $("#cc_'.$ccDiv.'_item_img_'.$bRow['id'].'").one("load",function(){$(this).addClass("cc_'.$ccDiv.'_item_img_loaded");}) //fade up bkgd finishes loading - using .one() ensures the load event will only be triggered ONCE
                     .attr("src","'.$thumbData[0].'") //Set the source so it begins fetching
                     .each(function(){if(this.complete){$(this).triggerHandler("load");}}); //Cache fix for browsers that dont trigger .load() - using .triggerHandler() so the event does NOT bubble up the DOM
						</script>
						<div class="cc_'.$ccDiv.'_item_title"><span>'.$bRow['firstName'].' ' .$bRow['lastName'].'</span><div>'.$bRow['position'].'</div></div>
					</div>
                </div>';
			break;
			case 'practice': //LH
				$bRow=processDB('queryAssoc',("SELECT * FROM `_categories` WHERE `group`='practice' and `approved`='1' ORDER BY `dispOrder`+0 ASC LIMIT ".($ccPvID-1).",1"));
				$linkHref=$_SESSION['sitePanels']['practice']['catLink'].$bRow['lookupURL'];
				$linkJS="javascript:top.location.href='".$linkHref."';";
				$retHTML.='<div id="_'.$ccPvID.'_'.$ccDiv.'_'.rand(100000,999999).'" class="cc_'.$ccDiv.'_item" onclick="'.$linkJS.'"><h3>'.$bRow['title'].'</h3><p>'.($bRow['description']?$bRow['description'].'<br />':'').
				'<a href="'.$linkHref.'" class="carousel-more-link">Learn More &#x203a;</a></p></div>';
			break;
			case 'bios': //LH
				$bRow=processDB('queryAssoc',("SELECT * FROM `bios` WHERE `myimg_1`!='' AND `actionContent`!='' AND `homeIntro`!='' AND `approved`='1' ORDER BY `dispOrder`+0 ASC LIMIT ".($ccPvID-1).",1"));
				$linkHref=prepActionLink($bRow['id'],$bRow['action'],"href",($bRow['title']?$bRow['title']:''));
				$linkJS=prepActionLink($bRow['id'],$bRow['action'],"js",($bRow['title']?$bRow['title']:''));
				$retHTML.='
				<div id="_'.$ccPvID.'_'.$ccDiv.'_'.rand(100000,999999).'" class="cc_'.$ccDiv.'_item" onclick="'.$linkJS.'">
            		<table border="0" cellpadding="0" cellspacing="0">
                    	<tr><td width="45%" valign="top">
                        	<div class="bio-img-div">'.imageOutput(array('outputFolder'=>'carousel_cropped','src'=>$bRow['myimg_1'],'maxW'=>230,'maxH'=>230,'format'=>'jpg','output'=>"img",'noEnlarge'=>0,'forceSize'=>0,'cropToH'=>1,'cropToW'=>1,'class'=>'bio-img')).'</div>
                        </td><td class="bio-td-right" valign="top">
                        	<h3>'.$bRow['firstName'].' '.$bRow['lastName'].' <span>'.str_replace('/Managing','/<br class="show767" />Managing',$bRow['position']).'</span></h3>'.
                            ($bRow['homeIntro']?'<p class="bio-intro">'.$bRow['homeIntro'].'</p>':'').'<p><a href="'.$linkHref.'" class="carousel-more-link">View Profile &#x203a;</a></p>'.
                            '<div class="bios-icons">'.
								($bRow['eAdd']?'<a class="icon-sprite icon-email" href="mailto:'.decryptData(accessData('encstr'),$bRow['eAdd']).'"></a>':'').
								($bRow['linkedIn']?'<a href="'.$bRow['linkedIn'].'" class="icon-sprite icon-linkedin" target="_blank" rel="noopener"></a>':'').
								'<a href="tel:612-333-5673" class="icon-sprite icon-phone" target="_blank"></a>
								<a href="/content/templates/vcard.php?id='.$bRow['id'].'" class="icon-sprite icon-vcard"></a>
                        	</div>'.'
                        </td></tr>
                    </table>
                </div>';
			break;
			case 'testimonials': //LH #error_log($ccArea.', '.$ccCatID.', '.$pType);
				if($ccArea=='practice'&&$pType=='item'){
					$q="SELECT testimonials.* FROM _table_relations JOIN testimonials WHERE _table_relations.tbl1='".$ccArea."' AND _table_relations.row1='".$ccPgID."' AND _table_relations.tbl2='testimonials' AND _table_relations.row2=testimonials.id ".
					"AND testimonials.title!='' AND testimonials.actionContent!='' AND testimonials.approved='1' ORDER BY testimonials.dispOrder+0 ASC LIMIT ".($ccPvID-1).",1"; #error_log($q);
					$bRow=processDB('queryAssoc',($q)); 
				}else{
					$tFilter="";
					if($ccArea=='home'){$tFilter="`homepage`='1'";}
					elseif($ccArea=='practice'&&intval($ccCatID)==1){$tFilter="`personal_injury`='1'";}
					elseif($ccArea=='practice'&&intval($ccCatID)==2){$tFilter="`license_defense`='1'";}
					$bRow=processDB('queryAssoc',("SELECT * FROM `testimonials` WHERE `title`!='' AND `actionContent`!='' AND `approved`='1'".($tFilter?" AND ".$tFilter:"")." ORDER BY `dispOrder`+0 ASC LIMIT ".($ccPvID-1).",1"));
				}
				$retHTML.='<div id="_'.$ccPvID.'_'.$ccDiv.'_'.rand(100000,999999).'" class="cc_'.$ccDiv.'_item practice-area-testimonial"><h3>'.$bRow['title'].'</h3>'.$bRow['actionContent'].($bRow['credit']?'<div class="testimonial-credit">&ndash; '.$bRow['credit'].'</div>':'').'</div>';
			break;
			case 'blog': //LH
				$bRow=processDB('queryAssoc',("SELECT * FROM `blog` WHERE `title`!='' AND `actionContent`!='' AND `approved`='1' AND `date`<='".time()."' ORDER BY `date` DESC LIMIT ".($ccPvID-1).",1"));
				#$linkHref=prepActionLink($bRow['id'],$bRow['action'],"href",$bRow['title']);
                $linkJS=prepActionLink($bRow['id'],$bRow['action'],"js",$bRow['title']);
				$bThumb="";
				$bSrc=$bRow['libimg_1'];
				if(!$bSrc){
					$tCk=explode('<img',$bRow['actionContent'],2);
					if(count($tCk)>1){
						$tCk=explode('src="',$tCk[1],2);
						$tCk=explode('"',$tCk[1],2);
						$bSrc=$tCk[0];
					}
				}
				if($bSrc && file_exists($_SERVER['DOCUMENT_ROOT'].$bSrc)){
					$bThumb=imageOutput(array('outputFolder'=>'footer','src'=>$bSrc,'maxW'=>360,'maxH'=>200,'format'=>'jpg','output'=>"returnRelURL",'noEnlarge'=>0,'forceSize'=>0,'cropToH'=>1,'cropToW'=>1));
				}else{
					$bThumb='/_uploads/_defaults/_source/blog.jpg';
				}
				$retHTML.='
				<div id="_'.$ccPvID.'_'.$ccDiv.'_'.rand(100000,999999).'" class="cc_'.$ccDiv.'_item" onclick="'.$linkJS.'">
					<div class="related-posts">
						<div class="related-posts-img-container" onclick="'.$linkJS.'">
							<img src="/_images/site/roll-plus.png" class="related-posts-plus" alt="click for more" />
							<img class="related-posts-img handCursor mouseTogOpacity" src="'.$bThumb.'" alt="'.str_replace('"','',$bRow['title']).'" width="360" height="200" />
						</div>
						<div class="related-posts-title">'.$bRow['title'].'</div>'.
						#<div class="related-posts-date">'.($bRow['author']?$bRow['author'].'<span>|</span>':'').($bRow['date']?date("M. j, Y",$bRow['date']):'').'</div>
						'<div class="related-posts-content">'.trimToWords($bRow['actionContent'],12,array('id'=>$bRow['id'],'action'=>$bRow['action'],'title'=>$bRow['title']),1,'threadReadMore').'</div>
					</div>
				</div>';
			break;
		}
	}
	//return whatever content was generated
	header("Content-Type: text/plain"); 
	print $ccDiv.'||'.$retHTML;
}else{ //if called as an include, setup carousel javascript functions and variables - NOTE that the actual carousel containers are setup in the including script as there can be multiple container setups - see mnlordlaw for examples ?>

<script type="text/javascript">

	var carouselItems=new Object();
	
	function moveCarousel(cDiv,cDir){
		//add the current carousel item to the carousel items object if needed
		if(!carouselItems.hasOwnProperty(cDiv)){carouselItems[cDiv]={'active':0};}
		//only continue if animation is not already in progress for this item
		if(carouselItems[cDiv]['active']!=1){
			carouselItems[cDiv]['active']=1;
			//set static width and margin values
			statWidth=parseFloat($("#cc_"+cDiv+" > div > div").first().css("width"));
			statMargin=parseFloat($("#cc_"+cDiv+" > div > div").first().css('margin-right'));
			$("#cc_"+cDiv+" > div > div").css({float:'left'}); //need to set float here for animating when we have a single content div which may not be set to float anymore
			statContainerWidth=parseFloat($("#cc_"+cDiv+" > div").css("width"));
			statContainerHeight=parseFloat($("#cc_"+cDiv+" > div").css("height"));
			//statOuterWidth=parseFloat($("#cc_"+cDiv).css('width'));
         //dispSlides=Math.floor(parseFloat(statOuterWidth)/parseFloat(statWidth));
         //explicity set the width and right margin of each carousel item
			$("#cc_"+cDiv+" > div > div").css({width:statWidth,marginRight:statMargin,clear:'none'});
			//expand the width of the carousel container div to accommodate adding item and animation 
			$("#cc_"+cDiv+" > div").css({width:(statContainerWidth*2.5),height:statContainerHeight,position:'relative'});
			//$("#cc_"+cDiv+" > div").css({width:(statContainerWidth*2.5),position:'relative'}); //DONT SET STATIC HEIGHT HERE - need to measure it below for height animation
			//get the ID value of the item preceeding the new item to fetch
			//alert($("#cc_"+cDiv+" > div > div").last().attr('id'));
			if(cDir=='next'){
				cPvID=$("#cc_"+cDiv+" > div > div").last().attr('id').split('_')[1];
			}else if(cDir=='prev'){
				cPvID=$("#cc_"+cDiv+" > div > div").first().attr('id').split('_')[1];
			}
			//retrieve and append new carousel item
         ajaxObj={'ccDiv':cDiv,'ccDir':cDir,'ccPvID':cPvID,'ccArea':'<?php print $area; ?>','ccCatID':'<?php print $pData['catID']; ?>','ccPgID':<?php print $pData['id']; ?>,'pType':'<?php print $pType; ?>'};
			$.get('/content/widgets/_responsive-carousel-standard.php',ajaxObj,function(content){
				content=content.split('||')[1];
				
            //check container height without the slide being animated away
				rmvSlide=$("#cc_"+cDiv+" > div > div:"+(cDir=='next'?"first-child":"last-child")).remove();
            
            tmpSlide='<div id="sizeTmpDiv" style="width:'+statWidth+'px;float:left;">'+content+'</div>';
            if(cDir=='next'){$("#cc_"+cDiv+" > div").append(tmpSlide);}else{$("#cc_"+cDiv+" > div").prepend(tmpSlide);} 

				animContainerHeight=0;
            $("#cc_"+cDiv+" > div > div").each(function(){ //
               curSlideHeight=parseFloat($(this).css("height")); 
               if(curSlideHeight>animContainerHeight){animContainerHeight=curSlideHeight;}
            });
            
            $("#sizeTmpDiv").remove();
            if(cDir=='next'){$("#cc_"+cDiv+" > div").prepend(rmvSlide);}else{$("#cc_"+cDiv+" > div").append(rmvSlide);}
			
				//add new item and set css
				if(cDir=='next'){
					$("#cc_"+cDiv+" > div").append(content);
					$("#cc_"+cDiv+" > div > div").last().css({width:statWidth,clear:'none',float:'left'});
					//animate the carousel
					$("#cc_"+cDiv+" > div").animate({left:-(statWidth+statMargin),height:animContainerHeight},500,'easeInOutQuad',function(){
						//remove the first item which has been moved off screen and reset carousel values
						$("#cc_"+cDiv+" > div > div").first().remove(); 
						resetCarousel(cDiv);
					});
				}else if(cDir=='prev'){
					$("#cc_"+cDiv+" > div").prepend(content);
					$("#cc_"+cDiv+" > div > div").first().css({width:statWidth,marginRight:statMargin,clear:'none',float:'left'});
					//animate the carousel
					$("#cc_"+cDiv+" > div").css({left:-(statWidth+statMargin)}).animate({left:0,height:animContainerHeight},500,'easeInOutQuad',function(){
						//remove the last item which has been moved off screen and reset carousel values
						$("#cc_"+cDiv+" > div > div").last().remove(); 
						$("#cc_"+cDiv+" > div > div").last().css({marginRight:0});
						resetCarousel(cDiv);
					});
				}
			});
		}
	}
	
	function resetCarousel(cDiv){
		//reset dynamic widths by clearing any explicit with value so parent div class has control again
		$("#cc_"+cDiv+" > div > div").each(function(){$(this).css({width:'',marginRight:'',clear:'',float:''});});
		$("#cc_"+cDiv+" > div").css({left:0,width:'',height:''});
		carouselItems[cDiv]['active']=0; //reset the active state of the current carousel in the carouselItems object
	}
	
	<?php if(@$initCarouselItems){ //setup any carousels that have been created ?>
		//carousel data array
		var initCarouselItems=new Array("<?php print implode('","',$initCarouselItems); ?>");
		//function to load carousels
		function loadCarouselItems(){//alert('loadCarouselItems');
			for(i=0;i<initCarouselItems.length;i++){//console.log(initCarouselItems[i]);
				//if there are no carousel item divs yet, add one to use for calculating current available items
				initCarouselItem=initCarouselItems[i].split('|');
				
				if($("#cc_"+initCarouselItem[0]+" > div > div").length==0){$("#cc_"+initCarouselItem[0]+" > div").append('<div></div>');}
				//calculate available carousel item slots
				//ccParentWidth=$("#cc_"+initCarouselItems[i]).parent().width();
				ccParentWidth=$("#cc_"+initCarouselItem[0]+" > div").width();
				ccWidth=$("#cc_"+initCarouselItem[0]+" > div > div").width();
				//check for a provided FIXED item count, otherwise use available width calcs
				ccItems=initCarouselItem[1]?initCarouselItem[1]:Math.floor(ccParentWidth/ccWidth);
				//alert(initCarouselItems[i]+', '+ccParentWidth+', '+ccWidth+', '+ccItems+', '+(ccParentWidth/ccWidth));
				//retrieve carousel items
				ajaxObj={'ccDiv':initCarouselItem[0],'ccInitCt':ccItems,'ccDir':'next','ccPvID':'init','ccArea':'<?php print $area; ?>','ccCatID':'<?php print $pData['catID']; ?>','ccPgID':<?php print $pData['id']; ?>,'pType':'<?php print $pType; ?>'};
				$.get('/content/widgets/_responsive-carousel-standard.php',ajaxObj,function(content){
					content=content.split('||');
               $("#cc_"+content[0]+" > div").html(content[1]);
				});
			}
		}
		//load up carousels
      $(document).ready(function(){loadCarouselItems();});
		//repopulate the carousels when viewport width changes
		$(window).on('load', function(){$(window).resize(function(){loadCarouselItems();});});
	<?php } ?>

</script>

<?php }












?>