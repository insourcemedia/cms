<?php
//if a new file was uploaded, first attempt to make the thumbnail and screen sizes of that file
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); 
extract($_FILES);
$warning=""; $uploadOK=0; $varList=array('addFile','fileArgs','fileSvPath','fileKeepNm','fileEncrypt','fileUploadTitle');
//clean any provided variables
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,0,0,1);}
?>
<!DOCTYPE HTML>
<html>
<head>
   <meta http-equiv="X-UA-Compatible" content="IE=7" />
   <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
   <link href="/_css/shared.css" rel="stylesheet" type="text/css" />
   <?php if(file_exists($_SERVER['DOCUMENT_ROOT'].'/_css/account-upload.css')){ ?><link href="/_css/account-upload.css" rel="stylesheet" type="text/css" /><?php } ?>
   <script type="text/javascript" src="/_js/jquery/jquery-3.5.1.min.js"></script>
   <script type="text/javascript">
      //this uploader MUST appear in an iframe in the accounts window
      if(window.self === window.top){top.location.href="https://google.com";}
      //function to process file upload
      function uploadNow(){
         //alert('upload now');
         if($("#fileUpload__new").val()==''){
            alert('Please select an image to upload');
            return;
         }else{
            //this step covers a safari issue with hanging onto server connections, and not allowing a form to be submitted
            $.ajax({async:false, url:"/_libs/close_connection.php", success:function(){/*alert('connection reset complete');*/}, error: function(){/*alert('Sorry, unable to process selection');*/}});
            //alert('put up warning');
            $("#uploadWait").css("display","block");
            $("#addFile").val(1);
            $("#uploadForm")[0].submit();
         }
      }
      function addUlFiles(){
         $("#fileUpload__new")[0].click();
      }
      <?php
      if($addFile){
         //create an output version of the uploaded image if optmization is requested (will keep the image used in the layout from being too large if a really large image was uploaded)
         $uploadReturn=uploadFile(array('keepName'=>($fileKeepNm?1:0),'uploadName'=>0,'overwriteOK'=>0,'inputName'=>'fileUpload','uploadFolder'=>($fileSvPath?$fileSvPath:'accounts'),
         'createImages'=>'','allowedExt'=>$_SESSION['mediaDef']['allFormats'],'useSrcFormat'=>0,'noEnlarge'=>0,'encryptFile'=>$fileEncrypt));
         //if the upload was unsuccessful, show the error message aling with the upload form
         if(empty($uploadReturn[0]) && !empty($uploadReturn[2])){
            $uploadOK=0; $warning='Upload Failed';  #$warning=$uploadReturn[2]; 
         }else{
            //error_log('uploaded');
            $uploadOK=1; $srcPath=$uploadReturn[1]; $warning="Upload Complete";
            $imgData=imageOutput(array('outputFolder'=>'acct_thumb','src'=>$srcPath,'maxW'=>195,'maxH'=>150,'format'=>'jpg','output'=>"array",'forceSize'=>0,'cropToH'=>0,'cropToW'=>0));
            //now output the uploaded image path ?>
            //alert('uploaded');
            if(typeof window.parent.acctShowUploadedImg === 'function'){
               window.parent.acctShowUploadedImg(<?php print '"'.$imgData[3].'",'.$imgData[1].','.$imgData[2].',"'.$srcPath.'"'.($fileArgs?',"'.$fileArgs.'"':''); ?>);
            }
            <?php
         }
      } ?>
   </script>
   <style type="text/css">
   html,body{
      font-family:Verdana, Arial, Helvetica, sans-serif;/*background-color:#fff;*/
      -moz-osx-font-smoothing: grayscale; /**better font smoothing in firefox**/
      -webkit-font-smoothing: antialiased;
      font-smoothing: antialiased;
      -webkit-text-size-adjust: 100%;
      -ms-text-size-adjust: 100%;
   }
   input,select{margin:0px;margin-left:1px;}
   </style>
</head>
<body leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
   <!--upload warning div-->
   <div name="uploadWait" id="uploadWait" style="background:#fff;display:none;position:absolute;left:0px;right:0px;padding-top:4px;height:26px;width:180px;box-sizing:border-box;border-radius:3px;z-index:2;">
      <img src="/_images/shared/_loading/circle-arrows.gif" style="float:left;margin-left:7px;" align="middle"><div 
      style="float:left;margin-left:7px;font-size:12px;color:#6a0000;font-weight:bold;">FILE UPLOADING ...</div>
   </div>
   <?php if($warning){ #show the upload warning if one was set ?>
   <div name="uploadAlert" id="uploadAlert" style="background:#fff;display:block;position:absolute;left:0px;right:0px;padding-top:4px;height:26px;width:180px;box-sizing:border-box;border-radius:3px;cursor:pointer;z-index:4;" onclick="$('#uploadFail').css('display','none');">
      <img src="/_images/shared/icon_<?php print $uploadOK?'success':'alert'; ?>.png" style="float:left;margin-left:5px;" width="18px" height="16" align="middle"><div 
      style="float:left;margin-left:9px;position:relative;top:2px;font-size:11px;color:#<?php print $uploadOK?'005b02':'FF0000'; ?>;font-weight:normal;"><?php print $warning; ?></div>
   </div>
   <script type="text/javascript">
      setTimeout(function(){$("#uploadAlert").fadeOut(600);},2000);
   </script>
   <?php } ?>
   <!--content div-->
   <div name="contentDiv" id="contentDiv" style="position:absolute;box-sizing:border-box;height:26px;width:180px;">
      <form action="<?php print $_SERVER['PHP_SELF']; ?>" method="post" enctype="multipart/form-data" name="uploadForm" id="uploadForm">
         <input type="hidden" name="MAX_FILE_SIZE" value=90000000 />
         <input type="hidden" name="addFile" id="addFile" value="0" />
         <input type="hidden" name="fileArgs" id="fileArgs" value="<?php print $fileArgs; ?>" />
         <input type="hidden" name="fileSvPath" id="fileSvPath" value="<?php print $fileSvPath; ?>" />
         <input type="hidden" name="fileKeepNm" id="fileKeepNm" value="<?php print $fileKeepNm; ?>" />
         <input type="hidden" name="fileEncrypt" id="fileEncrypt" value="<?php print $fileEncrypt; ?>" />
         <input type="file" name="fileUpload__new" id="fileUpload__new" class="fileBtn" onchange="uploadNow();" style="width:180px;" />
      </form>
      <a id="acctUploadBtn" href="javascript:void(0);" onclick="addUlFiles();" style="display:none;"><?php print $fileUploadTitle?$fileUploadTitle:'Upload File'; ?></a>
   </div>
</body>
</html>

                            