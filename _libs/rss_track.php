<?php
//update blogLastUpdate fields
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
 $varList=array('tb','rt');
//clean any provided variables
foreach($varList as $curItem){$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1);}
//grab rss parser includes
if($simplePie=accessData('simplepie')){
   require_once($simplePie.'/simplepie.inc');
	$cacheLoc=$simplePie.'/cache/';
   //route as requested
   switch($rt){
      case 'lastupdate':									
         #@$res=processDB('query',"SELECT `id`,`rssURL` FROM `".$tb."` WHERE `rssURL`!='' AND `approved`='1'");
         @$res=processDB('query',"SELECT `id`,`rssURL` FROM `".$tb."` WHERE `rssURL`!=''");
         while(@$row=processDB('assoc',$res)){
            #get the last update date for each of these blogs from its RSS feed	
            $feed = new SimplePie();
            //set feed URL - modify provided URLs to access RSS feeds if needed
            $feedURL=trim($row['rssURL']);
            if(strpos($feedURL,'feed')!==0){
               $feedURL.=(strpos($feedURL,'http://')===false?'http://':'');
               $feedURL.=(substr($feedURL,-1,1)!='/'?'/':'');
               $feedURL.=(strpos($feedURL,'.live.com')!==false?'feed.rss':'');
               $feedURL.=(strpos($feedURL,'.blogspot.com')!==false?'feeds/posts/default':'');
            }
            #print $feedURL.'<br />';
            $feed->set_feed_url($feedURL);
            //set the cache location
            $feed->set_cache_location($cacheLoc);
            //instantiate the feed
            $feed->init();
            //This makes sure that the content is sent to the browser as text/html and the UTF-8 character set (since we didn't change it).
            $feed->handle_content_type();
            //now, get the most recent entry
            $item=$feed->get_item(0);
            #echo $item->get_permalink(); $item->get_title();$item->get_description(); 
            //get the date as a timestamp
            $pTime=strtotime($item->get_date());
            @$uRes=processDB('query',"UPDATE `".$tb."` SET `rssLastUpdate`='".$pTime."' WHERE `id`='".$row['id']."'");
         }
      break;
   }
}
?>