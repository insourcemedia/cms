<?php //PODCAST FEED - setup direct XML feed for podcast subscription services OR page for website (DBH, Rdeemer, CGA)
//NOTE the xml feed is only triggered if the current calling URL path matches the path set in the master prefs, so this script can be included in a podcast site page script (DBH), or stand alone at some unique URL

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
$mkFeed=$_GET['buildfeed']?intval($_GET['buildfeed']):0;
$svFeed=$_SESSION['masterPrefs']['podcastNoPreBuild']!='no'?1:0;
$pathCk=parse_url($_SERVER['REQUEST_URI']); #print_r($urlCk);exit;
$fPathCk=$_SESSION['masterPrefs']['podcastFeedURL']?parse_url($_SESSION['masterPrefs']['podcastFeedURL']):array();
$p=$pathCk['path'];
$p1=substr($p,-1,1)!='/'?$p.'/':$p;
$p2=substr($p,-1,1)=='/'?substr($p,0,-1):$p; #print $_SESSION['masterPrefs']['podcastFeedURL'].'<br>'.$p1.'<br>'.$p2; exit;
//if a build was requested, or the current URL path matches the path specified in the admin for the XML feed, generate the feed here
if($mkFeed || ($fPathCk && ($fPathCk['path']==$p1 || $fPathCk['path']==$p2))){
	//if feed file is available and we're not making a new feed, use the saved file if available
	if(!$mkFeed && $svFeed && file_exists($_SERVER['DOCUMENT_ROOT'].'/_uploads/rss/podcast.xml')){
		ob_start();
		print file_get_contents($_SERVER['DOCUMENT_ROOT'].'/_uploads/rss/podcast.xml');
		$xml=ob_get_clean();
	}else{ //generate a new XML file - 9-3-21 template taken from DogBone podcast via blubrry.com
		require_once($_SERVER['DOCUMENT_ROOT']."/_libs/mp3_duration.php");
		$pTable=$_SESSION['masterPrefs']['podcastTable']?$_SESSION['masterPrefs']['podcastTable']:'podcast'; //used to point the XML podcast feed script to the correct database
		$siteURL=siteHostURL();
		$feedURL=$_SESSION['masterPrefs']['podcastFeedURL']&&strpos($_SESSION['masterPrefs']['podcastFeedURL'],'http')!==false?$_SESSION['masterPrefs']['podcastFeedURL']:$siteURL.($_SESSION['masterPrefs']['podcastFeedURL']?$_SESSION['masterPrefs']['podcastFeedURL']:$pathCk['path']);
		$imgURL=!$_SESSION['masterPrefs']['podcastImage']?$siteURL.(file_exists($_SERVER['DOCUMENT_ROOT'].'/_images/logos/podcast.jpg')?'/_images/logos/podcast.jpg':'/_images/logos/share.jpg'):
		(strpos($_SESSION['masterPrefs']['podcastImage'],'http')!==false?$_SESSION['masterPrefs']['podcastImage']:$siteURL.$_SESSION['masterPrefs']['podcastImage']);
		$appleCats=$_SESSION['masterPrefs']['podcastAppleCat']?explode('&gt;',$_SESSION['masterPrefs']['podcastAppleCat']):array();
		$googleCat=$_SESSION['masterPrefs']['podcastGoogleCat'];
		$xml='<?xml version="1.0" encoding="UTF-8"?>
		<rss version="2.0"
			xmlns:content="http://purl.org/rss/1.0/modules/content/"
			xmlns:wfw="http://wellformedweb.org/CommentAPI/"
			xmlns:dc="http://purl.org/dc/elements/1.1/"
			xmlns:atom="http://www.w3.org/2005/Atom"
			xmlns:sy="http://purl.org/rss/1.0/modules/syndication/"
			xmlns:slash="http://purl.org/rss/1.0/modules/slash/"
			xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"
			xmlns:podcast="https://github.com/Podcastindex-org/podcast-namespace/blob/main/docs/1.0.md"
			xmlns:rawvoice="http://www.rawvoice.com/rawvoiceRssModule/"
			xmlns:googleplay="http://www.google.com/schemas/play-podcasts/1.0"
		>
		<channel>
			<title>'.podcastTextPrep($_SESSION['masterPrefs']['podcastTitle']).'</title>
			<itunes:subtitle>'.podcastTextPrep($_SESSION['masterPrefs']['podcastSubtitle']).'</itunes:subtitle>
			<atom:link href="'.$feedURL.'" rel="self" type="application/rss+xml" />
			<link>'.$siteURL.'</link>
			<lastBuildDate>'.date("r",time()).'</lastBuildDate>
			<language>en-US</language>
			<copyright>Copyright © '.$_SESSION['masterPrefs']['orgTitle'].'</copyright>
			<itunes:new-feed-url>'.$feedURL.'</itunes:new-feed-url>
			<atom:link rel="hub" href="https://pubsubhubbub.appspot.com/" />
			<description>'.podcastTextPrep(strip_tags($_SESSION['masterPrefs']['podcastDescription'])).'</description>
			<itunes:author>'.podcastTextPrep($_SESSION['masterPrefs']['podcastAuthor']).'</itunes:author>
			<itunes:explicit>no</itunes:explicit>
			<itunes:image href="'.$imgURL.'" />
			<itunes:type>'.$_SESSION['masterPrefs']['podcastType'].'</itunes:type>
			<itunes:owner>
				<itunes:name>'.podcastTextPrep($_SESSION['masterPrefs']['podcastAuthor']).'</itunes:name>
				<itunes:email>'.decryptData(accessData('encstr'),$_SESSION['masterPrefs']['podcastEmail']).'</itunes:email>
			</itunes:owner>
			<image>
				<title>'.podcastTextPrep($_SESSION['masterPrefs']['podcastTitle']).'</title>
				<url>'.$imgURL.'</url>
				<link>'.$siteURL.'</link>
			</image>
			'.(!$appleCats?'':'<itunes:category text="'.podcastTextPrep(trim($appleCats[0])).'">'.(!$appleCats[1]?'':'<itunes:category text="'.podcastTextPrep(trim($appleCats[1])).'" />').'</itunes:category>').'
			'.(!$googleCat?'':'<googleplay:category text="'.podcastTextPrep($googleCat).'"/>').'
			<rawvoice:subscribe feed="'.$feedURL.'" itunes="'.$_SESSION['masterPrefs']['podcastAppleURL'].'"></rawvoice:subscribe>';
			$pRes=processDB("query","SELECT * FROM `".$pTable."` WHERE `approved`='1' AND `libfile_media`!='' AND `date`<='".time()."' ORDER BY `date` DESC".($_SESSION['masterPrefs']['podcastFeedMax']?' LIMIT '.intval($_SESSION['masterPrefs']['podcastFeedMax']):''));
			while($pRow=processDB("assoc",$pRes)){
				$fURL=$pRow['libfile_media']?$pRow['libfile_media']:($pRow['audioURL']?$pRow['audioURL']:$pRow['mediaURL']);
				$fExt=removeExt($fURL,0,1);
				//generate local audio file stats if not available - note filesize and duration should have been entered manually in the admin for a remote audio URL
				if($pRow['libfile_media'] && (!$pRow['filesize']||!$pRow['duration'])){
					$pRow['filesize']=filesize($_SERVER['DOCUMENT_ROOT'].$pRow['libfile_media']);
					//get duration value for mp3 files
					if($fExt=='mp3'){
						$mp3file = new MP3File($_SERVER['DOCUMENT_ROOT'].$pRow["libfile_media"]);
						$pRow['duration'] = $mp3file->getDurationEstimate();//for CBR only - much faster
						#$pRow['duration'] = $mp3file->getDuration();//for VBR or CBR - WAY slower
						if($pRow['duration']){$pRow['duration']=MP3File::formatTime($pRow['duration']);}
					#}else{ //for now non-mp3 files won't have a duration value since ffmpegprobe may be causing high server loads - COULD TRY USING http://www.getid3.org/
					#	if(@$ffmpegObj = new ffMpegProbe($_SERVER['DOCUMENT_ROOT'].$pRow['libfile_media'])){
					#		$pRow['duration']=sec2hms(round($ffmpegObj->getDuration()));
					#	}
					}
					processDB("query","UPDATE `".$pTable."` SET `duration`='".escapeString($pRow['duration'])."', `filesize`='".escapeString($pRow['filesize'])."' WHERE `id`='".$pRow['id']."' LIMIT 1");
				}
				//once set, the guid MUST be unique AND permanent, even if podcast location or URL changes
				if(!$pRow['guid']){ 
					$pRow['guid']=siteHostURL().'/'.$pTable.'/'.$pRow['id'].'/'; 
					processDB("query","UPDATE `".$pTable."` SET `guid`='".escapeString($pRow['guid'])."' WHERE `id`='".$pRow['id']."' LIMIT 1");
				}
				$pURL=prepActionLink($pRow['id'],$pRow['action'],"hrefAbs",$pRow['title']);
				$desc=$pRow['summary']?$pRow['summary']:($pRow['description']?$pRow['description']:($pRow['actionContent']?trimToWords($pRow['actionContent'],80,1,1,'',0):'')); //trimToWords($wContent,$wMaxCt,$wRecData=array(),$noTags=0,$class='',$forceProcess=0)
				//generate XML item
				$xml.="\n".'
				<item>
					<title>'.podcastTextPrep($pRow['title']).'</title>
					<guid isPermaLink="false">'.podcastTextPrep($pRow['guid'],0,1,1,1).'</guid>
					<link>'.$pURL.($_SESSION['masterPrefs']['podcastTrackingSuffix']/*DBH*/?'?utm_source=rss&#038;utm_medium=rss&#038;utm_campaign='.$pRow['lookupURL']:'').'</link>
					<pubDate>'.date("r",$pRow['date']).'</pubDate>
					<itunes:title>'.podcastTextPrep($pRow['title']).'</itunes:title>
					<itunes:explicit>no</itunes:explicit>
					<itunes:author>'.podcastTextPrep($_SESSION['masterPrefs']['podcastAuthor']).'</itunes:author>
					'.($pRow['duration']?'<itunes:duration>'.$pRow['duration'].'</itunes:duration>':'').'
					<enclosure url="'.$siteURL.$fURL.'" length="'.$pRow['filesize'].'" type="'.($fExt=='mp4'?'audio/x-m4a':'audio/mpeg').'" />
					'.($desc?'<description>'.podcastTextPrep($desc)."</description>":'').'
				</item>';
				#\n<itunes:summary>".podcastTextPrep($desc).'</itunes:summary>'
			}
		$xml.='
		</channel>
		</rss>';
		//save the newly constructed feed XML to a file unless prevented
		if($mkFeed || $svFeed){
			if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/_uploads/rss/')){mkdir($_SERVER['DOCUMENT_ROOT'].'/_uploads/rss/',accessData('uploadPerms'));}
			file_put_contents($_SERVER['DOCUMENT_ROOT'].'/_uploads/rss/podcast.xml',$xml);
		}
	}
	//output the generated XML
	header("Content-Type: application/xml"); print $xml; exit;
}
?>