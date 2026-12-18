<?php
//11-25-24 SMEI - NOTE - ImageMagick v7+ on MacOS installed via HomeBrew DOES NOT WORK with these signature svg files which rely on stroke data.  Installing inkscape via HomeBrew made it work via CLI, but for some reason NOT when called here

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
$libsPath=dirname(__FILE__).'/'; 

require_once($libsPath."core/jSignature_Tools_Base30.php");
require_once($libsPath."core/jSignature_Tools_SVG.php");

//9-2-25 NFI added for sketch drawing resize
if(!empty($_REQUEST['ajx']) && $_REQUEST['ajx']=='resize'){
   print jSignResize(intval($_REQUEST['orig']),intval($_REQUEST['new']),$_REQUEST['img']); exit;
}

function jSignResize($orig,$new,$img){ #error_log($orig.','.$new.','.$img);
   #$img=explode('imagejsignaturebase30',$img);$img=$img[1];#/$img='7vZ556535432110Y22323233454433332121210Z13544_7F00012332444544433322Z1111246434344454211Y1';
   $converter = new jSignature_Tools_Base30();
	$raw = $converter->Base64ToNative($img); #errorLogArray($raw);
   #return json_encode($raw);
   $multiplier=$new/$orig; #error_log('multiplier: '.$multiplier);
   //Loop through array pairs from each signature word
   for($i=0;$i<count($raw);$i++){
      for($j=0;$j<count($raw[$i]['x']);$j++){
         $raw[$i]['x'][$j]=round($raw[$i]['x'][$j]*$multiplier);
      } 
      for($j=0;$j<count($raw[$i]['y']);$j++){
         $raw[$i]['y'][$j]=round($raw[$i]['y'][$j]*$multiplier);
      } 
   }
   #error_log('resized:'); errorLogArray($raw);
   return json_encode($raw);
}
   

function jSignImageConvert($jsb30='',$ret='png',$maxW=1000,$maxH=400,$jCanvSize="",$bkgd="",$isSketch=0){#error_log($maxW.','.$maxH);
	#$jsb30="4yZ7475542Y14447434478887431Z26434100Y48684241341Z1Y356462Z25455_q023575476a99654420Z6dhjh841Y2aeh76410Z443Y5431Z4431010Y440Z220_6J_2D_8w202124543_".
	#"1wZ6Y9cbbb974_8Ga786_2y0000_9x2213220232_qb8698a5763_aFZ5420Y4142222427572Z61Y4172778ecebfa9b5_2C12551Z474Y64Z4Y140Z533Y142Z4Y43Z120000000Y100";
   if(!$jsb30){return '';}
	$maxW=$maxW*2; $maxH=$maxH*2; //double the output max size for better PDF resolution
	$converter = new jSignature_Tools_Base30();
	$raw = $converter->Base64ToNative($jsb30); #print_r($raw); 
   $tmpDir='/_uploads/_imageTemp/';
   $tmpRet='jsign'.rand(10000000,999999999).'.'.$ret;
   $cmdPath=accessData('imageMagick');
   if(!$isSketch){
      $converter2 = new jSignature_Tools_SVG();
      $svg = $converter2->NativeToSVG($raw);
      if($ret=='svg'){return $svg;} #print $svg;
      $tmpSVG='jsign'.rand(10000000,999999999).'.svg';
      file_put_contents($_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpSVG,$svg);
      #$command = $cmdPath.'convert -render '.$tmpDir.$tmpSVG.' '.$tmpDir.$tmpRet;
      #$command = $cmdPath.'convert -density 500  -scale '.$maxW.'x'.$maxH.' -background white -flatten -strip -colorspace RGB -quality 90 -render '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpRet.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpRet;
      $command = $cmdPath.'convert -density 500 -scale '.$maxW.'x'.$maxH.' -quality 90 -render '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpSVG.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpRet;
      exec($command);
      unlink($_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpSVG);
   }else{ //sketch render - added for NFI 8-29-25
      //Calculate dimensions
      $width=0; $height=0;
      foreach($raw as $line){
         if (max($line['x'])>$width)$width=max($line['x']);
         if (max($line['y'])>$height)$height=max($line['y']);
      }

      $canv=!empty($jCanvSize)?explode('|',$jCanvSize):array($maxW,$maxH); //sketch should ALWAYS have a saved jCanvSize value - setup default for edge cases
      $multiplier=$maxW/$canv[0];
      #error_log($multiplier.', '.$width.', '.$width*$multiplier);

      //Create an image, double height and width for better resolution on final PDF output
      $im = imagecreatetruecolor(($width*$multiplier)+5,($height*$multiplier)+5); //+5 to make sure drawing is not cut off at edges
      //Save transparency for PNG
      imagesavealpha($im, true);
      //Fill background with transparency
      $bkgdTransparent = imagecolorallocatealpha($im, 255, 255, 255, 127);
      imagefill($im, 0, 0, $bkgdTransparent);
      //Set pen thickness
      imagesetthickness($im, 4);
      //imageantialias($im,1); only allows line thickness of 1
      //Set pen color to black
      #$color = imagecolorallocate($im, 100, 15, 10);   
      $color = imagecolorallocate($im, 0, 0, 0);   
      //Loop through array pairs from each signature word
      for($i=0;$i<count($raw);$i++){
         //Loop through each pair in a word
         for($j=0;$j<count($raw[$i]['x']);$j++){
            //Make sure we are not on the last coordinate in the array
            if(!isset($raw[$i]['x'][$j])){break;}
            if(!isset($raw[$i]['x'][$j+1])){
               //Draw the dot for the coordinate
               imagesetpixel($im,$raw[$i]['x'][$j]*$multiplier,$raw[$i]['y'][$j]*$multiplier,$color); 
            }else{
               //Draw the line for the coordinate pair
               imageline($im,$raw[$i]['x'][$j]*$multiplier,$raw[$i]['y'][$j]*$multiplier,$raw[$i]['x'][$j+1]*$multiplier,$raw[$i]['y'][$j+1]*$multiplier,$color);
            }
         } 
      }
      #error_log($maxW.' : '.(intval($canv[0])*2).', '.$maxH.' : '.intval($canv[1])*2);
      #error_log($maxW.' : '.$width*$multiplier);
      //Create drawing image
      $tmpPNG='jsketch'.rand(10000000,999999999).'.png';
      $ifp=fopen($_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpPNG,"wb"); 
      imagepng($im,$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpPNG);
      fclose($ifp);  
      #imagedestroy($im);
      if(empty($bkgd)){
         $command = $cmdPath.'convert -scale '.$maxW.'x'.$maxH.' -quality 90 '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpPNG.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpRet;
         exec($command);
      }else{
         $tmpBKGD='jbkgd'.rand(10000000,999999999).'.png';
         $sketchData=getimagesize($_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpPNG);
         #$command = $cmdPath.'convert -scale '.$sketchData[0].'x'.$sketchData[1].' -quality 95 '.$_SERVER['DOCUMENT_ROOT'].$bkgd.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpBKGD;
         #$command = $cmdPath.'convert -resize '.$maxW.'x'.$maxH.'! -quality 95 -type TrueColorAlpha '.$_SERVER['DOCUMENT_ROOT'].$bkgd.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpBKGD;
         $command = $cmdPath.'convert -resize '.$maxW.'x'.$maxH.'! -quality 95 '.$_SERVER['DOCUMENT_ROOT'].$bkgd.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpBKGD;
         exec($command); #error_log($command);
         #$command = $cmdPath.'composite -gravity center -type TrueColorAlpha '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpPNG.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpBKGD.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpRet;
         $command = $cmdPath.'composite '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpPNG.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpBKGD.' '.$_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpRet;
         exec($command);
         unlink($_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpBKGD);
      } 
      unlink($_SERVER['DOCUMENT_ROOT'].$tmpDir.$tmpPNG);
   }
	return $tmpDir.$tmpRet;
}

?>