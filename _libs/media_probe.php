<?php
$incPath=$_SERVER['DOCUMENT_ROOT']?$_SERVER['DOCUMENT_ROOT'].'/_libs/':'';
#require_once($incPath."/_setup.php");
require_once($incPath."_libs_inc.php");

## class to get basic media metadata info 

class ffMpegProbe{

	var $mdata=array(); //class variable to hold any retrieved media data

    public function __construct($filename,$pretty=true){
        if(!file_exists($filename)){
            #throw new Exception(sprintf('File does not exist: %s', $filename));
			   //simply do nothing, and the $mData array will remain empty
        }else{
			$this->mdata = $this->__probe($filename,$pretty);
		}
    }

    private function __probe($filename,$pretty){
		//setup media data array
		$mediaData=array();
        
		// Avoid escapeshellarg() issues with UTF-8 filenames
        setlocale(LC_CTYPE, 'en_US.UTF-8');
		
		//ffprobe variables
        @$ffprobe=str_replace('ffmpeg','ffprobe',accessData('ffmpeg'));
		if($ffprobe){ //if a path for ffprobe was found, continue
			
			$options='-loglevel quiet -show_format -show_streams'.($pretty?' -pretty':'');
			@$probeRes = shell_exec(sprintf($ffprobe.' %s %s 2> /dev/null', $options,escapeshellarg($filename))); //direct any stderr (2>) data to dev null - dont junk up the logs!
			
			//continue to populate the media data array if appropriate data is available
			#if(!$probeRes){throw new Exception(sprintf('Unable to open file: %s', $filename));}
			if(@$probeRes && @strpos($probeRes,'[FORMAT]')!==false){
			
				//setup stream and format data arrays
				$res=explode('[FORMAT]',$probeRes,2);
				$streamsRaw=$res[0]; $formatRaw=$res[1]; 
					
				//setup format array
				$formatRaw=explode("\n",trim(str_replace("[/FORMAT]","",$formatRaw))); 
				foreach($formatRaw as $f){
					$f=explode("=",$f,2);
					$mediaData['FORMAT'][$f[0]]=$f[1];
				}
				
				//setup stream arrays
				$streamsRaw=explode('[/STREAM]',$streamsRaw);
				foreach($streamsRaw as $s){
					if(strpos($s,'codec_type=video')!==false||strpos($s,'codec_type=audio')!==false){
						$streamType=(strpos($s,'codec_type=video')!==false?'VIDEO':'AUDIO').'_STREAM';
						$s=explode("\n",trim(str_replace("[STREAM]","",$s)));
						$mediaData[$streamType]=array();
						foreach($s as $s2){
							$s2=explode("=",$s2,2);
							$mediaData[$streamType][$s2[0]]=$s2[1];
						}
					}
				}
			}
		}
      #error_log('media data:');errorLogArray($mediaData);
		//return any available media data
		return $mediaData;
    }
	
	public function hasVideo(){
		return @is_array($this->mdata['VIDEO_STREAM'])?1:0;
	}
	
	public function hasAudio(){
		return @is_array($this->mdata['AUDIO_STREAM'])?1:0;
	}
	
	public function getFrameWidth(){
		return @intval($this->mdata['VIDEO_STREAM']['width']);
	}
	
	public function getFrameHeight(){
		return @intval($this->mdata['VIDEO_STREAM']['height']);
	}
	
	public function getRotation(){
		return @intval($this->mdata['VIDEO_STREAM']['rotation']);
	}
	
	public function getAudioChannels(){
		return @intval($this->mdata['AUDIO_STREAM']['channels']);
	}
	
	public function getFrameCount(){
		$fcount=@intval($this->mdata[($this->hasVideo()?'VIDEO':'AUDIO').'_STREAM']['nb_frames']);
		if($fcount==0){ //attempt an alternet method of calculating the frame count if needed
			#@eval("\$frate=floatval(".$this->mdata[($this->hasVideo()?'VIDEO':'AUDIO').'_STREAM']['avg_frame_rate'].");");
			$frate=floatval($this->mdata[($this->hasVideo()?'VIDEO':'AUDIO').'_STREAM']['avg_frame_rate']??0);
			$dur=$this->getDuration();
			if($frate>0 && $dur>0){
				$fcount=$frate*$dur;
			}
		}
		return $fcount;
	}
	
	public function getFrameRate($rounded=false){ #error_log('mdata:');errorLogArray($this->mdata);#exit;
		#$frate=floatval($this->mdata[($this->hasVideo()?'VIDEO':'AUDIO').'_STREAM']['avg_frame_rate']??0); //2-14-25 DOESNT WORK if avg_frame_rate returns a fraction string
      eval('$frate=floatval('.($this->mdata[($this->hasVideo()?'VIDEO':'AUDIO').'_STREAM']['avg_frame_rate']??0).');'); //rawRate may be a fraction represented as a string
		if($frate==0){ //attempt an alternet method of calculating the frame rate if needed
			$fcount=@intval($this->mdata[($this->hasVideo()?'VIDEO':'AUDIO').'_STREAM']['nb_frames']);
			$dur=$this->getDuration();
			if($fcount>0 && $dur>0){
				$frate=$fcount/$dur;
			}
		}
		return $rounded?round($frate):$frate;
	}
	
	public function getDuration(){ //0:03:00.419048
		$dur=@$this->mdata[($this->hasVideo()?'VIDEO':'AUDIO').'_STREAM']['duration'];
		$dur=@intval(strtotime($dur)-strtotime('TODAY'));
		return $dur;
	}
	
	public function isHD(){ //HD ratio is 1.777, SD ratio is 1.333, DV ratio is 1.5 (720x480) which is still SD and would round to 2
		$mediaIsHD=0;
		if($this->hasVideo()){
			#if(round(($this->getFrameWidth())/($this->getFrameHeight()))==2){$mediaIsHD=1;}
			if(($this->getFrameWidth())/($this->getFrameHeight())>1.6){$mediaIsHD=1;}
		}
		return $mediaIsHD;
	}
	
	public function isPortrait(){ //2-14-25 NFI - if video is taller than wide, this is a portrait video (phone vert)
		$mediaIsPortrait=0;
		if($this->hasVideo()){ #error_log('abs rotation: '.abs($this->getRotation()).' height: '.$this->getFrameHeight().' width: '.$this->getFrameWidth());
			if(abs($this->getRotation())==90 || $this->getFrameHeight()>$this->getFrameWidth()){$mediaIsPortrait=1;}
		}
		return $mediaIsPortrait;
	}
}

## ffMpegProbe CLASS TESTS ##
/*
#$test=new ffMpegProbe("/Users/insource/Sites/lakesfree/_uploads/_media_uploads/comps/Advance-2013-2-Large_d93a.mp4");
#$test=new ffMpegProbe("/Users/insource/Sites/lakesfree/_uploads/_media_uploads/_source/FICO08Edit-alt.wmv");
#$test=new ffMpegProbe("/Users/insource/Sites/lakesfree/_uploads/_media_uploads/_source/HDtest.mov");
#$test=new ffMpegProbe("/Users/insource/Sites/lakesfree/_uploads/_media_uploads/_source/Now Unto Him mixed.mp3");
#$test=new ffMpegProbe("/Users/insource/Sites/lakesfree/_uploads/_media_uploads/_source/test.AVI");
#$test=new ffMpegProbe("/Users/insource/Sites/lakesfree/_uploads/_media_uploads/_source/test.MPG");

print_r($test->mdata);

print "\n\n".
"\nhasVideo=".$test->hasVideo()."\nwidth=".$test->getFrameWidth()."\nheight=".$test->getFrameHeight().
"\nhasAudio=".$test->hasAudio()."\naudioChannels=".$test->getAudioChannels().
"\nframecount=".$test->getFrameCount()."\nframerate=".$test->getFrameRate()."\nduration in seconds=".$test->getDuration();
*/

?>