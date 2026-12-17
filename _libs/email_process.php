<?php
/********************************************************************************
## rewritten for php8 compatability - 6-6-24 ##
References:
https://gist.github.com/davidnknight/3150361
https://stackoverflow.com/questions/10267840/sending-an-email-with-php-plain-text-and-html
*********************************************************************************/

function sendMIME($sender,$senderName,$replyTo,$recipients,$ccList,$bccList,$subject,$message,$htmlMsg,$attachments=array(),$mEncoding='UTF-8'){
   $boundary=sha1(uniqid());
   $fromStr=($senderName?$senderName.' <':'').$sender.($senderName?'>':'');
   $msg="";
   $headers=array();
   $headers['From']=$fromStr;
   $headers['Reply-To']=$replyTo;
   $headers['X-Mailer']='PHP/'.phpversion();
   $headers['MIME-Version']='1.0';
   $headers['Content-type']=$htmlMsg||$attachments?'multipart/alternative; boundary="'.$boundary.'"':'text/plain; charset='.$mEncoding;
   if($htmlMsg||$attachments){
      $msg.="\r\n--".$boundary."\r\n".
	   "Content-Type: text/plain; charset=".$mEncoding."\r\n".
	   "Content-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($message));
      if($htmlMsg){
         $msg.="\r\n--".$boundary."\r\n".
         "Content-Type: text/html; charset=".$mEncoding."\r\n".
         "Content-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($htmlMsg));
      }
      if($attachments){
         if(!is_array($attachments)){$attachments=explode(',',$attachments);}
         foreach($attachments as $filePath){
            $msg.="\r\n--".$boundary."\r\n".
            $msg.="Content-Type: ".getFileMimeType($filePath).'; name="'.basename($filePath).'"'."\r\n".
            'Content-Disposition: attachment; name="'.basename($filePath).'"'."\r\n".
            "Content-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode(fread(fopen($filePath,'rb'),filesize($filePath))))."\r\n";
         } 
      }
      $msg.="\r\n--".$boundary."--";
   }else{
      $msg=$message;
   }
   #error_log("recipients: ".$recipients.', subject: '.$subject.', headers: '.implode(' -- ',$headers).', msg: '.$msg);
   $mailRes=mail($recipients,$subject,$msg,$headers); #error_log('mailRes: '.$mailRes);
   return $mailRes;
}


function getFileMimeType($filePath){
	return function_exists('mime_content_type')?mime_content_type($filePath):(function_exists('ext2mime')?ext2mime($filePath):'application/octet-stream');
}

?>