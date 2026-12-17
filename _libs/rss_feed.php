<?php
#generate the requested RSS feed - use the most recent tStamp in the selected data table as the last updated timestamp
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
#error_log($_SERVER['QUERY_STRING']);
//clean incoming variables
$checkList=array('mx','rt','tb','ob','tl','pg','mf','rtb','rid','fl','nodesc');
foreach($checkList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1,0);}
//function checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
if(@table_exists($tb)){
	#sitePanelSetup(); - done in _setup.php now 
	@$loginCk=$_SESSION['sitePanels'][$tb]['searchOps'][1]; $loginCk=intval($loginCk)==0?$loginCk:"loginReq"; //some RSS feeds may have login only content that should NOT be part of the feed
	//build query string
	$qry="SELECT * FROM `".$tb."` WHERE `approved`='1'".($rtb?" AND `ref_table`='".$rtb."'":'').($rid?" AND `ref_id`='".$rid."'":'').($ob=='date'||$ob=='pubDate'?" AND `".$ob."`<='".time()."'":'');
	//add any provided filters
	if($fl){$qry.=$fl;}
	//include login check if specified AND it does not already appear in the provided filter string
	if(@$loginCk && (!$fl || strpos($fl,$loginCk)===false)){$qry.=" AND `".$loginCk."`!='1'";}
	//ordering and records
	$qry.=" ORDER BY `".($ob?$ob:'id')."` DESC".($mx?" LIMIT ".$mx:'');
	#error_log($qry);
	$res=processDB('query',$qry);
	#error_log('rows='.processDB('rowCt',$res));
	#if(processDB('rowCt',$res)>0){
		//we've found records, so setup variables and create the rss feed for this table
		#accessData('setupPrefs','master'); - done in _setup.php now
		$fData=""; $feedDesc=""; $extraTags=""; $lastBuild=0; $copyright='&#xA9; '.$_SESSION['masterPrefs']['siteTitle'];
		while(@$row=processDB('assoc',$res)){
			if(!@$row['tmpPg']){ #make sure this isnt a temp page
				//check current record date - set lastBuild to the most recent tStamp update
				if($row['tStamp']>$lastBuild){$lastBuild=$row['tStamp'];}
				//build RSS data based on route
				switch($rt){
					case 'testimonials':
						//build a $row['title'] value for testimonial entries, since they don't have one in the database
						$title=explode('. ',strip_tags($row['actionContent']),2); $row['title']=$title[0];
					case 'iwec':
					case 'news':
					case 'blog':
					case 'updates':
					case 'journals':
						if($rt=='journals'){
							//journal entries are shown using variables attached to the reference table & id page
							@$rpRes=processDB('query',"SELECT * FROM `".$rtb."` WHERE `id`='".$rid."' LIMIT 1");
							@$rpRow=processDB('assoc',$rpRes);
							$pgURL=prepActionLink($rpRow['id'],$rpRow['action'],"hrefAbs",$rpRow['title']).'?p='.$row['id'];
						}else{
							$pgURL=prepActionLink($row['id'],$row['action'],"hrefAbs",$row['title']);
						}
						//if this is a regular content page, fill the description tag with its HTML contents, otherwise use the link title provided for the action type as the description
						if(strpos($row['action'],'html')===0){
							//if a freestanding image is available, put the image inside the content if the content begins with a parapgraph, otherwise place it before the content
							if(@$row['myimg_1']){ 
								$imgHTML='<img style="margin-top:10px;"
								src="'.imageOutput(array('outputFolder'=>'page','src'=>$row['myimg_1'],'maxW'=>$_SESSION['mediaDef']['screen']['maxW'],'maxH'=>$_SESSION['mediaDef']['screen']['maxH'],
								'format'=>'jpg','output'=>"returnRelURL",'noEnlarge'=>1,'forceSize'=>0,'cropToH'=>0,'cropToW'=>0)).'" />';
								#$row['actionContent']=(strpos($row['actionContent'],'<p>')===0?substr_replace($row['actionContent'],$imgHTML,3,0):$imgHTML.$row['actionContent']);
								$row['actionContent']=$imgHTML.$row['actionContent'];
							}
							$pgDesc=prepEmailContent($row['actionContent']); //prep action content for rss usage
						}else{
							$pgDesc='<p><a href="'.$pgURL.'">'.prepActionLink($row['id'],$row['action'],"txt").' &#x00bb;</a></p>';
						}
						//now build the rss item entry
						$fData.="\n".'<item>
							<title>'.podcastTextPrep($row['title']).'</title>';
							if($row['author']){$fData.="\n".'<dc:creator>'.podcastTextPrep($row['author']).'</dc:creator>';}
							$fData.="\n".'<link>'.$pgURL.'</link>
							<guid isPermaLink="true">'.$pgURL.'</guid>
							<pubDate>'.date("r",$row['date']).'</pubDate>
							<description>'.(!$nodesc?podcastTextPrep($pgDesc):'').'</description>
						</item>';
					break;
					case 'media':
					case '_media_uploads':
						$pgURL=prepActionLink($row['id'],'media|'.$row['id'].'|'.$tb,"hrefAbs");
						$pgDesc=($row['description']?'<p>'.$row['description'].'</p>':'').'<p><a href="'.$pgURL.'">'.prepActionLink($row['id'],'media|'.$row['id'].'|'.$tb,"txt").' &#x00bb;</a></p>';
						//build the rss item entry
						$fData.="\n".'<item>
							<title>'.podcastTextPrep($row['title']).'</title>';
							#if($row['author']){$fData.="\n".'<author>'.podcastTextPrep($row['author']).'</author>';}
							$fData.="\n".'<link>'.$pgURL.'</link>
							<guid isPermaLink="true">'.$pgURL.'</guid>
							<pubDate>'.date("r",$row['tStamp']).'</pubDate>
							<description>'.(!$nodesc?podcastTextPrep($pgDesc):'').'</description>
						</item>';
					
					break;
				case 'podcast':
				case 'audcast':
				case 'vidcast':
					//create podcast specific extra tags and add a feed description here (only do it the first time through)
					if(!$feedDesc){$feedDesc=podcastTextPrep($_SESSION['masterPrefs']['podcastDescription']);}
					if(!$extraTags){
						$tl=podcastTextPrep($_SESSION['masterPrefs']['podcastTitle']); //update the feed title to use the podcast title
						$extraTags=
						'<itunes:subtitle>'.podcastTextPrep($_SESSION['masterPrefs']['podcastSubtitle']).'</itunes:subtitle>
						<itunes:author>'.podcastTextPrep($_SESSION['masterPrefs']['podcastAuthor']).'</itunes:author>
						<itunes:summary>'.podcastTextPrep($_SESSION['masterPrefs']['podcastDescription']).'</itunes:summary>
						<itunes:owner>
							<itunes:name>'.podcastTextPrep($_SESSION['masterPrefs']['podcastAuthor']).'</itunes:name>
							<itunes:email>'.decryptData(accessData('encstr'),$_SESSION['masterPrefs']['podcastEmail']).'</itunes:email>
						</itunes:owner>
						<itunes:explicit>no</itunes:explicit>';
						$coverArt=file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/podcast/cover-art.png')?'/_images/podcast/cover-art.png':'/_images/logos/share.jpg';
						$extraTags.="\n".'<itunes:image href="'.siteHostURL().$coverArt.'" />';
						$cats=explode(',',$_SESSION['masterPrefs']['podcastCategories']);
						foreach($cats as $cat){$extraTags.="\n".'<itunes:category text="'.podcastTextPrep($cat).'" />';}
					}
					//setup the current record IF a file is available AND this entry is marked to include in the podcast
					if($row['libfile_1'] && file_exists($_SERVER['DOCUMENT_ROOT'].$row['libfile_1']) && $row['approved']==1){
						//if ffProbe is available, use it to retrieve duration, audio and video information - SKIP FFMPEGPROBE - THIS MAY BE CONTRIBUTING TO HIGH SERVER LOADS
						/*$duration=0; $video=0; $audio=0;
						if(@$ffmpegObj = new ffMpegProbe($_SERVER['DOCUMENT_ROOT'].$row['libfile_1'])){
							$duration=sec2hms(round($ffmpegObj->getDuration()));
							$video=$ffmpegObj->hasVideo();
							$audio=$ffmpegObj->hasAudio();
						}*/
						$srcExt=strtolower(removeExt($row["libfile_1"],0,1));
						$audio=$srcExt && strpos($_SESSION['mediaDef']['aPlayFormats'],$srcExt)!==false?1:0;
						$video=$srcExt && strpos($_SESSION['mediaDef']['vPlayFormats'],$srcExt)!==false?1:0;
						$duration='';
						//get duration value for mp3 files
						if($srcExt=='mp3'){
							$mp3file = new MP3File($_SERVER['DOCUMENT_ROOT'].$row["libfile_1"]);
							$duration = $mp3file->getDurationEstimate();//for CBR only - much faster
							#$duration = $mp3file->getDuration();//for VBR (or CBR) - WAY slower
							if($duration){$duration=MP3File::formatTime($duration);}
						/*}else{ //for now non-mp3 files won't have a duration value since ffmpegprobe may be causing high server loads - COULD TRY USING http://www.getid3.org/
							if(@$ffmpegObj = new ffMpegProbe($_SERVER['DOCUMENT_ROOT'].$row['libfile_1'])){
								$duration=sec2hms(round($ffmpegObj->getDuration()));
							}*/
						}
						
						//add another filter if this is specified as an audio or video podcast only
						if($rt=='podcast' || ($rt=='audcast' && $audio) || ($rt=='vidcast' && $video)){
							//build the rss item entry
							$fData.="\n".'<item>
								<title>'.podcastTextPrep($row['title']).'</title>
								<description>'.podcastTextPrep($row['description']/*?$row['description']:$_SESSION['masterPrefs']['podcastDescription']*/).'</description>
								<enclosure url="'.siteHostURL().$row['libfile_1'].'" length="'.filesize($_SERVER['DOCUMENT_ROOT'].$row['libfile_1']).'" type="'.($video?'video/mp4':'audio/mpeg').'" />
								<guid isPermaLink="true">'.siteHostURL().$row['libfile_1'].'</guid>
								<pubDate>'.date("r",$row['date']).'</pubDate>
								<itunes:author>'.podcastTextPrep(($row['author']?$row['author']:($row['credit']?$row['credit']:($row['speaker']?$row['speaker']:$_SESSION['masterPrefs']['podcastAuthor'])))).'</itunes:author>
								<itunes:subtitle>'.podcastTextPrep($row['description']).($row['reference']?" (Reference: ".podcastTextPrep($row['reference']).')':"").'</itunes:subtitle>
								<itunes:summary>'.podcastTextPrep($row['description']).($row['reference']?" (Reference: ".podcastTextPrep($row['reference']).')':"").'</itunes:summary>
								<itunes:duration>'.$duration.'</itunes:duration>
								<itunes:keywords>'.podcastTextPrep($row['keywords']?$row['keywords']:$_SESSION['masterPrefs']['podcastKeywords']).'</itunes:keywords>
							</item>';
						}
					}
				break;
			}
			#OTHER POSSIBLE ITEM TAGS
			#<category></category>
			}
		}
		//now output the completed rss feed - IF data was generated above
		#print $fData; exit; - //WHY WAS THIS ADDED ON 11/29/16 ??
		#if($fData){
			$rssData="";
			#header("Content-Type: application/rss+xml"); #IE, Firefox, and Safari 1.x don't recognize this content-type, though it is the most accurate
			#<atom:link href="http://path-to-rss-feed.xml" rel="self" type="application/rss+xml" />
			$rssData.='<?xml version="1.0" encoding="utf-8"?>
			<rss'.($rt=='podcast'?' xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"':' xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/"').' version="2.0">
			<channel>
			'.($rt!='podcast'?'<atom:link href="'.siteHostURL().podcastTextPrep($_SERVER['REQUEST_URI']).'" rel="self" type="application/rss+xml" />':'').'
			<language>en-us</language>
			<title>'.podcastTextPrep($tl).'</title>
			<link>'.siteHostURL().($pg?$pg:'').'</link>
			<description>'.podcastTextPrep($feedDesc?$feedDesc:$tl).'</description>';
			if(@$lastBuild){$rssData.='<lastBuildDate>'.date("r",$lastBuild).'</lastBuildDate>';}
			if(@$copyright){$rssData.='<copyright>'.$copyright.'</copyright>';}
			if($extraTags){$rssData.=$extraTags;}
			$rssData.=$fData."\n</channel>
			</rss>";
			$rssData=html_entity_decode($rssData,ENT_COMPAT,'UTF-8');
			$rssData=preg_replace('/&(?!#?[a-z0-9]+;)/', '&amp;', $rssData); //re-encode any ampersands
			//either directly output the xml, or write it to a file if provided
			if(@$mf){
				$rssFolder=$_SERVER['DOCUMENT_ROOT'].'/_uploads/rss/';
				if(!is_dir($rssFolder)){@mkdir($rssFolder,accessData('uploadPerms'));}
				file_put_contents($rssFolder.$tb.'.xml',$rssData);
			}else{ #error_log($rssData);
				header("Content-Type: application/xml");
				print $rssData;
			}
		#}
	#}
}




















?>