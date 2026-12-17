<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
#accessData('setupPrefs','master'); //setup session master pref data - done in _setup.php now
#mediaDefSetup(); //setup media defaults - done in _setup.php now
#################################################################################################################################
############ ADD ABILITY TO PROCESS ZIP FILES - SEE EMAIL_UPDATES.PHP SCRIPT IN AMERICAN INSTALLATION COMPANIES SITE ############
#################################################################################################################################
/*
$type 0 = "text/"; 
$type 1 = "multipart/"; 
$type 2 = "message/"; 
$type 3 = "application/"; 
$type 4 = "audio/"; 
$type 5 = "image/"; 
$type 6 = "video"; 
$type 7 = "other/"; 
*/
//create an array of email parts
function create_part_array($struct) {
    if (sizeof($struct->parts) > 0) {    // There some sub parts
        foreach ($struct->parts as $count => $part) {
            add_part_to_array($part, ($count+1), $part_array);
        }
    }else{    // Email does not have a seperate mime attachment for text
        $part_array[] = array('part_number' => '1', 'part_object' => $struct);
    }
   return $part_array;
}

//sub function for create_part_array(). Only called by create_part_array() and itself. 
function add_part_to_array($obj, $partno, & $part_array) {
    $part_array[] = array('part_number' => $partno, 'part_object' => $obj);
    if ($obj->type == 2) { // Check to see if the part is an attached email message, as in the RFC-822 type
        //print_r($obj);
        if (sizeof($obj->parts) > 0) {    // Check to see if the email has parts
            foreach ($obj->parts as $count => $part) {
                // Iterate here again to compensate for the broken way that imap_fetchbody() handles attachments
                if (sizeof($part->parts) > 0) {
                    foreach ($part->parts as $count2 => $part2) {
                        add_part_to_array($part2, $partno.".".($count2+1), $part_array);
                    }
                }else{    // Attached email does not have a seperate mime attachment for text
                    $part_array[] = array('part_number' => $partno.'.'.($count+1), 'part_object' => $obj);
                }
            }
        }else{    // Not sure if this is possible
            $part_array[] = array('part_number' => $prefix.'.1', 'part_object' => $obj);
        }
    }else{    // If there are more sub-parts, expand them out.
        if (sizeof($obj->parts) > 0) {
            foreach ($obj->parts as $count => $p) {
                add_part_to_array($p, $partno.".".($count+1), $part_array);
            }
        }
    }
}

//continue if allowed and all variables are populated
$pCk=$_SESSION['masterPrefs'];
if(accessData('allowEmailSubmissions') && $pCk['blogEmSubActive']=='yes' && $pCk['blogEmSubServer'] && $pCk['blogEmSubInbox'] && $pCk['blogEmSubPswd'] && $pCk['blogEmSubCode'] && $pCk['blogEmSubSenders']){
	
	//variable setup
	#unset($ck);
	#$hostname='{'.decryptData(accessData('encstr'),$pCk['blogEmSubServer']).':143/imap/novalidate-cert}INBOX';
	$hostname='{'.decryptData(accessData('encstr'),$pCk['blogEmSubServer']).':993/imap/ssl/novalidate-cert}INBOX';
	$username=decryptData(accessData('encstr'),$pCk['blogEmSubInbox']);
	$password=decryptData(accessData('encstr'),$pCk['blogEmSubPswd']);
	$code=decryptData(accessData('encstr'),$pCk['blogEmSubCode']);
	$senders=decryptData(accessData('encstr'),$pCk['blogEmSubSenders']);
	$author=$pCk['blogEmSubAuthor'];
				
	//if there is no access code recorded in the database, leave the script
	if(!$code){die('no access code available');}
	if(!$senders){die('no approved senders available');}else{$senders=explode("\n",str_replace(",","\n",$senders));}
	
	//make sure the media folder is available
	$mediaFolder='/_uploads/_blog_email_updates/'; 
	if(!is_dir($_SERVER['DOCUMENT_ROOT'].$mediaFolder)){@mkdir($_SERVER['DOCUMENT_ROOT'].$mediaFolder,accessData('uploadPerms'));}
	if(!is_dir($_SERVER['DOCUMENT_ROOT'].$mediaFolder.'_source/')){@mkdir($_SERVER['DOCUMENT_ROOT'].$mediaFolder.'_source/',accessData('uploadPerms'));}
	
	//open mailbox and check messages
	$mbox = imap_open($hostname,$username,$password) or die('Cannot connect to mail: ' . imap_last_error()); 
	$mc = imap_check($mbox) or die("Failed to get mail"); 
	#print $mc->Nmsgs;
	
	//fetch an overview for all messages in INBOX
	$res = imap_fetch_overview($mbox,"1:{$mc->Nmsgs}",0);
	foreach($res as $overview){
		//reset security variables for each message
		$senderFound=0; $codeFound=0;
		#echo "<p style='font-weight:bold;'>message #{$overview->msgno}, Sent :{$overview->date}, From: {$overview->from}, Subject: {$overview->subject}</p>";
		//check to see if the sender of this email is approved
		$from=trim(strtolower($overview->from));
		foreach($senders as $sender){
			$sender=trim(strtolower($sender));
			#echo 'senderCheck: ['.$sender."] - message from: [".$from.'], end check<br />';
			if(strpos($from,$sender)!==false){$senderFound=1; break;}
		}
		//proceed if sender is approved
		if($senderFound==1){
			#echo 'sender match found<br />';
			$subject=$overview->subject;
			//check to see if the access code appears in the subject line - NOTE THAT THIS IS EXACT AND CASE SENSITIVE
			if(strpos($subject,$code)!==false){ $codeFound=1;
				//access code was found, so now parse out media and text from the email content
				$newContent=array();
				$structure = imap_fetchstructure($mbox,$overview->msgno,0); 
				$pArr=create_part_array($structure);
				foreach($pArr as $arr){
					#echo 'current part type='.$arr['part_object']->type.'<br />current part name='.$arr['part_object']->dparameters[0]->value.'<br />';
					//if this is not an attachment & is a text segment, use it only if specified in admin - NOTE THAT WE ONLY ACCEPT PLAIN TEXT - NO HTML
					if(@$arr['part_object']->disposition!="attachment" && $arr['part_object']->type==0 && (!$arr['part_object']->subtype || strtolower($arr['part_object']->subtype)=="plain")){ 
						#echo 'found text element<br />';
						#remove common footers automatically added by mobile devices
						$dispTxt=explode("Sent from ",imap_fetchbody($mbox,$overview->msgno,$arr['part_number'])); $dispTxt=$dispTxt[0];
						//process quoted-printable encoded strings
						if($arr['part_object']->encoding==4){$dispTxt=quoted_printable_decode($dispTxt);}
						//remove any HTML tags that might somehow be present and trim any whitespace
						$dispTxt=trim(strip_tags($dispTxt));
						//ONLY add the new text if this exact text string does NOT already appear in the saved notes for this location
						if($dispTxt/* && strpos($lRow['notes'],$dispTxt)===false*/){$newContent[]=array($arr['part_object']->type,$dispTxt);}
					}
					//if the current part is an app file (type=3) audio (type=4) image (type=5) or video attachment (type=6) work with it here
					if($arr['part_object']->type==3 || $arr['part_object']->type==4 || $arr['part_object']->type==5 || $arr['part_object']->type==6){ 
						//setup a permanent filename and filepath 
						$filename=createID(4).'_'.alphaNumOnly(str_replace(" ","_",strtolower($arr['part_object']->dparameters[0]->value)),"\_\-\.");
						$filePathRel=$mediaFolder.'_source/'.$filename;
						$filePathSys=$_SERVER['DOCUMENT_ROOT'].$filePathRel;
						$ext=removeExt($filename,0,1);
						#echo "attachment found, filename=".$filename.", extension=".$ext.'<br />';
						//only continue if the attachment has an extension, that extension is acceptable on this site, and the file does not already exist
						if($ext && strpos($_SESSION['mediaDef']['allFormats'],$ext)!==false && !file_exists($filePathSys)){ #echo 'extension ok and no duplicate file found<br />';
							//move the file to the permanent upload location
							$fileContent=imap_fetchbody($mbox,$overview->msgno,$arr['part_number']);
							file_put_contents($filePathSys,imap_base64($fileContent));	
							//PROCESS ACCORDING TO FILE TYPE
							//if the media is an image, create a screen rez version and add it to the content
							if($arr['part_object']->type==5 && strpos($_SESSION['mediaDef']['imageFormats'],$ext)!==false){ //if image data can be retrieved, this image should be accepted
								if(@$imgData=getimagesize($filePathSys)){$newContent[]=array($arr['part_object']->type,$filePathRel);}
							//if the media is audio or video, prepare an internet friendly version and add it to the content
							}elseif(($arr['part_object']->type==4 || $arr['part_object']->type==6) && strpos($_SESSION['mediaDef']['mediaFormats'],$ext)!==false){
								$compElements=mediaProcessSetup('email',$filePathRel,$ext,"","",0,"",array(1),1,1);
								if($compElements){$newContent[]=array_merge(array($arr['part_object']->type),$compElements);}
							//if this is some other filetype, and it's extension is acceptable, process it here
							}elseif($arr['part_object']->type==3 && strpos($_SESSION['mediaDef']['fileFormats'],$ext)!==false){
								$newContent[]=array($arr['part_object']->type,$filePathRel);
							}
						}
					}
				}
				//now add whatever media or text was retrieved to the content for the current post
				if(count($newContent)>0){ $newHTML=""; #echo 'have updates to make<br />';
					//setup variables and generate content based on part type
					$cOpen='<div style="margin-bottom:18px;text-align:center;">'; $cClose='</div>'; $maxH=$maxW=intval((accessData('HTMLeditorW')/3)*2);
					foreach($newContent as $nc){
						switch($nc[0]){
							case 0: //text
								$newHTML.="<p>".nl2br($nc[1])."</p>";
							break;
							case 3: //file
								$newHTML.=$cOpen.'<a href="/_libs/file_download.php?fcdwn=1&src='.$nc[1].'">Download File: '.$nc[1].'</a>'.$cClose;
							break;
							case 4: //audio
								$newHTML.=$cOpen.'<a href="javascript:top.mp(\''.$nc[1].'\',\'\',0,0,'.($nc[2]?1:0).',0);">Play Audio Clip: '.$nc[1].'</a>'.$cClose;
							break;
							case 5: //image
								$newHTML.=$cOpen.imageOutput(array('src'=>$nc[1],'output'=>'img','outputFolder'=>'screenLG','maxW'=>$maxW,'maxH'=>$maxH,'quality'=>80)).$cClose;
							break;
							case 6: //video
								$newHTML.=$cOpen.'<a href="javascript:top.mp(\''.$nc[1].'\',\'\',0,0,'.($nc[2]?1:0).',0);"><img src="'.$nc[5].'" width="'.$nc[3].'" height="'.$nc[4].'" alt="click for video" /></a>'.$cClose;
							break;
						}
					}
					//update the database
					$title=escapeString(str_replace($code,'',$subject)); //remove the code from the email subject
					$eAdd=escapeString(encryptData(accessData('encstr'),$from,1));
					$qString="INSERT INTO `blog` (`id`,`userEmail`,`date`,`title`,`author`,`action`,`actionContent`,`approved`,`tStamp`) ";
					$qString.="VALUES('0','".$eAdd."','".time()."','".$title."','".$author."','html|blog','".escapeString($newHTML)."','1','".time()."')";
					$uRes=processDB('query',$qString);
					if(!$uRes){//could not update the database - send email alerts
						mail($overview->from,'Unable to Process Blog Submission',"Your recent email blog post could not be saved to the database.\n\nPlease contact the website administrator with this error message.");
						mail('admin@insourcemedia.com','Unable to Process Blog Submission - '.$_SERVER['HTTP_HOST'],"A recent blog post could not be saved to the database.\n\nsubject line:".$subject);
					}
				}
			}
		}
		//if there the current email sender was not approved, or the code was incorrect, or no cabin match was found, reply with an alert email
		if($senderFound!=1){echo 'invalid sender email<br />'; mail($overview->from,'Invalid Sender',"This email address is not approved to submit blog updates.\nPlease contact the webmaster to have this address approved.");}
		elseif($codeFound!=1){echo 'invalid access code email<br />'; mail($overview->from,'Invalid Access Code',"Your recent blog update submission did not include the correct access code.\nPlease contact the webmaster for the correct access code.\n\nFailed submission subject line: \"".$subject.'"');}
		imap_delete($mbox, $overview->msgno); //mark current message as deleted 
	}
	imap_expunge($mbox); //permamently delete any messages marked for deletion
	imap_close($mbox); //close the mailbox connection
	//imap_close($mbox,CL_EXPUNGE); //alternate means to simultaneously close the mailbox connection and expunge deleted messages
}
echo '<br />email-update check done';









?>