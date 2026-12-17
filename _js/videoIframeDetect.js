//Find all video iframes - updated 4-17-25 NO PAIN MN - making it easier to update the list of iframe videos for AJAX content by calling resizeAllVids(1);

var allIframeVids = 0;

function getAllIframeVids(){//console.log('getAllIframeVids');
   return $("iframe[src*='player.vimeo.com'], iframe[src*='youtube.com'], iframe[src*='youtube-nocookie.com'], iframe[src*='media_embed.php'], iframe[src*='subsplash.com'], iframe[src*='facebook.com/plugins/video.php'], iframe[src*='wistia.net'], iframe[src*='boxcast.tv/view-embed']");
   //return $("iframe[src^='http://player.vimeo.com'], iframe[src^='http://www.youtube.com']");
}

function resizeAllVids(reloadVids){//console.log('resize, reloadVids: '+reloadVids+', allIframeVids: ');console.log(allIframeVids);
   if(reloadVids==1){allIframeVids = getAllIframeVids();}
   //Figure out and save aspect ratio for each video and update css maxwidth value
   if(allIframeVids!=0){
      allIframeVids.each(function(){//console.log('found one, id: '+$(this).attr('id')+', width: '+$(this).width()+', height: '+$(this).height());
         if(!$(this).data('aspectRatio')){
            $(this).data('aspectRatio', $(this).height() / $(this).width()).css({maxWidth:'100%'});
         }
         //add 10px for control bar for media_embed.php videos (control bar is always 20px high)
         newHeight=(($(this).width() * $(this).data('aspectRatio'))+10); //console.log('newHeight: '+newHeight);
         $(this).height(newHeight);
      });
   }
}

//When the window is resized
$(window).on("resize",function(){resizeAllVids(0);});
$(document).ready(function(){resizeAllVids(1);}); //Kick off one resize to fix all videos on page load