<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//if $rscFile has been provided, make sure it is clean then fetch the requested block (this script will have been included in another script)
if($rscFile){
	#checkSlashes($value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0)
	$rscFile=checkSlashes($rscFile,0,0,0,0,1,0);
}else{
	//setup and return values as a content file, based on environment values
	//array entries: folder=>array(type,extension)
	$rscDirs=array('_css'=>array('css','css'),'_js'=>array('javascript','js'));
	$rscType=@$rscDirs[basename(dirname($_SERVER['REQUEST_URI']))];
	if(!$rscType){exit;} //exit if curType is not found
	$rscFile=basename($_SERVER['REQUEST_URI']);
	$rscExt=removeExt($rscFile,0,1); 
	if($rscExt!=$rscType[1]){exit;} //exit if the current file type being called does not match the curType
	header("Content-type: text/".$rscType[0]);
}
//now fetch the content 
@$rscRes=processDB('query',"SELECT `text` FROM `_text_blocks` WHERE ".(@$rscType?"`type`='".$rscType[0]."' AND":"")." `block`='".$rscFile."' LIMIT 1");
@$rscRow=processDB('assoc',$rscRes);
#error_log($rscRow['text']);
print eval(" ?>".@$rscRow['text']."<?php ");
?>