<?php require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php"); ?>
<?php require_once($_SERVER['DOCUMENT_ROOT']."/_panels/admin/_comments_process.php"); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Comments</title>
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<!--<script type="text/javascript" src="/_js/jquery/jquery-1.3.2.min.js"></script>-->
<script type="text/javascript" src="/_js/jquery/jquery-1.12.4.min.js"></script>
<script type="text/javascript" src="/_js/validator.js"></script>
<script type="text/javascript" src="/_js/shared.js"></script>
<script type="text/javascript" src="/_js/site.js"></script>
<style>
a,a:link,a:active,a:visited{text-decoration:none;}
a:hover{text-decoration:none;}
</style>
<script type="text/javascript">
<?php if(accessData('isFF')){ ?>
window.onbeforeunload=function(){refreshOpener();}
<?php }else{ ?>
$(window).unload(function(){refreshOpener();});
<?php } ?>
var refreshOpenerOK=1;
//reload the panel page - include the unapproved_comments filter IF it is also currently present in the panel page URL
function refreshOpener(){if(refreshOpenerOK==1){opener.refreshPanel('',(opener.bottomFrame.location.href.indexOf('unapproved_comments')!=-1?'unapproved_comments=1':''));}}
//capture the scroll top position of this popup
function capturePopScrollTop(){opener.popPanelScrollPos=$(window).scrollTop();}	
//onload functions
window.onload=function(){
	//scroll to the last position and reset panelScrollPos if it has value
	if(opener.popPanelScrollPos>0){$(window).scrollTop(opener.popPanelScrollPos); opener.popPanelScrollPos=0;}
}
</script>
</head>
<body bgcolor="#f6f6f6">
    <div style="width:100%;text-align:left;padding:0px 12px 12px 12px;box-sizing:border-box;">
        <?php 
        $rRes=processDB('query',"SELECT `title`,`author`,`date` FROM `".$_SESSION['curPanel']."` WHERE `id`='".$rID."' LIMIT 1");
        $rRow=processDB('assoc',$rRes);
        ?>
        <h3 align="center">Comments for Post: <?php print $rRow['title']; ?><br />
        <span style="font-size:11px;color:#354874;"><?php print $rRow['author']?'By '.$rRow['author'].', p':'P'; ?>osted on <?php print date("n/j/y",$rRow['date']); ?></span></h3>
        
        <form action="<?php print $_SERVER['PHP_SELF']; ?>" method="post" enctype="multipart/form-data" name="pForm" id="pForm" style="margin:0px;">
        <table class="tableSetup" style="background:#fff;width:100%;margin-top:12px;" cellpadding="7" cellspacing="0">
            <tr class="bodySmallBold tableHeader">
            <td align="center" width="1">Posted</td>
            <td align="center" width="1">Name/Email</td>
            <td align="center" width="99%">Comments</td>
            <td align="center" width="1">Action</td>
            <td align="center" width="1">Approved</td>
            </tr>
            <?php
            $rID=strip_tags($_REQUEST['rID']);
            $tbl=strip_tags($_REQUEST['tbl']);
            $cCt=0; $uCt=0; $commentRows=array('orig'=>array(),'reply'=>array(),'all'=>array());
            $cRes=processDB('query',"SELECT * FROM `_comments` WHERE `link`='".$tbl.'|'.$rID."' ORDER BY `date` ASC");
            while($cRow=processDB('assoc',$cRes)){
                $commentRows[$cRow['replyto']?'reply':'orig'][$cRow['replyto']?'_'.$cRow['replyto']:'cmts'][]=$cRow;
             }
            foreach($commentRows['orig']['cmts'] as $cRow){
                $commentRows['all'][]=$cRow;
                if(array_key_exists('_'.$cRow['id'],$commentRows['reply'])){
                    foreach($commentRows['reply']['_'.$cRow['id']] as $cRow2){$commentRows['all'][]=$cRow2;}
                }
            }
            foreach($commentRows['all'] as $cRow){
                $cCt++;
                if(!$cRow['approved']){$uCt++;}
                $eAdd=$cRow['eAdd']?decryptData(accessData('encstr'),$cRow['eAdd']):'';
                ?>
                <tr class="row<?php print $cCt%2?'Odd':'Even'; ?>" id="tr_<?php print $cRow['id']; ?>">
                <td align="center"><?php print date("n/j/y \\<\\b\\r\\> g:ia",$cRow['date']); ?></td>
                <td align="left" style="white-space:nowrap;">
                    <span id="nm_<?php print $cRow['id']; ?>"><?php print $cRow['name']; ?></span><br /><?php print $eAdd?'<a href="mailto:'.$eAdd.'" style="font-weight:normal;">'.$eAdd.'</a>':''; 
                    if($cRow['admin']||$cRow['replyto']){ ?><div style="padding-top:3px;">
                        <?php if($cRow['admin']){ ?><div style="color:#fff;background:#000077;padding:2px 4px 3px 4px;display:inline-block;font-weight:bold;line-height:1em;margin-right:6px;">ADMIN<?php print $cRow['replyto']?' RESPONSE':' POST'; ?></div><?php } 
                        elseif($cRow['replyto']){ ?><div style="color:#fff;background:#000077;padding:2px 4px 3px 4px;display:inline-block;font-weight:bold;line-height:1em;">&#9652; RESPONSE</div><?php } ?>
                    </div><?php } ?>
                </td>
                <td align="left">
                    <div id="cmt_dsp_<?php print $cRow['id']; ?>" class="cmt_dsp"><?php print nl2br($cRow['comments']); ?></div>
                    <div id="cmt_edit_<?php print $cRow['id']; ?>" class="cmt_edit" style="position:relative;box-sizing:border-box;overflow:hidden;display:none;">
                        <textarea id="cmt_txt_<?php print $cRow['id']; ?>" style="width:100%;box-sizing:border-box;margin:0;margin-bottom:9px;" rows="6"><?php print $cRow['comments']; ?></textarea>
                        <div style="text-align:left;">
                            <div class="cssBtn" style="display:inline-block;margin-bottom:3px;margin-right:6px;">
                            <a href="javascript:void(0);" onclick="updateComments(<?php print $cRow['id']; ?>,'editSave');" class="cssBtnHot">
                            <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Save&nbsp;</a>
                            </div>
                            <div class="cssBtn" style="display:inline-block;margin-bottom:3px;">
                            <a href="javascript:void(0);" onclick="updateComments(<?php print $cRow['id']; ?>,'editCancel');" class="cssBtnHot">
                            <img src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp;Cancel&nbsp;</a>
                            </div>
                        </div>
                    </div>
                </td>

                <td align="left" style="white-space:nowrap;padding-left:10px;padding-right:10px;">
                    <div style="margin-bottom:4px;border-bottom:1px solid #ccc;padding-bottom:5px;"><a href="javascript:updateComments(<?php print $cRow['id']; ?>,'edit');">&#9656; <span style="font-weight:normal;">Edit</span></a></div>
                        <?php if(!$cRow['admin']){ ?><div style="margin-bottom:4px;border-bottom:1px solid #ccc;padding-bottom:5px;"><a href="javascript:updateComments(<?php print $cRow['id']; ?>,'reply');">&#8634; <span style="font-weight:normal;">Reply</span></a></div><?php } ?>
                    <div><a href="javascript:updateComments(<?php print $cRow['id']; ?>,'rm');">&#10007; <span style="font-weight:normal;">Delete</span></a></div>
                </td>

                <td align="center" style="background-color:#<?php print $cRow['approved']?'d8edc8':'ebc1c1'; ?>;">
                    <a href="javascript:updateComments(<?php print $cRow['id'].",'".($cRow['approved']?'no':'yes')."'"; ?>);" onMouseOver="imageSwap('enter','msgAprTog_<?php print $cCt; ?>')" 
                    onMouseOut="imageSwap('leave','msgAprTog_<?php print $cCt; ?>')"><?php 
                    print '<span style="font-weight:bold;" class="bodySmall'.($cRow['approved']?'Green">YES':'Warning">NO').'</span>'; ?>&nbsp;&nbsp;<img 
                    id='msgAprTog_<?php print $cCt; ?>' name='msgAprTog_<?php print $cCt; ?>' src="/_images/shared/icon_reload<?php print $cRow['approved']?'Green':'Red'; ?>_norm.png" border="0" alt="" /></a>
                </td>
                
                </tr>
                <?php
            }
            ?>
        </table> 
        <input type="hidden" name="cDo" id="cDo" value="" />
        <input type="hidden" name="ref" id="ref" value="" />
        <input type="hidden" name="rID" id="rID" value="<?php print $rID; ?>" />
        <input type="hidden" name="tbl" id="tbl" value="<?php print $tbl; ?>" />
        </form>
        
        <!--<div style="height:10px;background:#f1f6f9;"></div>-->
        <div id="replyTemplate" style="display:none;">
            <table id="replayInputs" class="tableSetupBorderless barBlueColor" style="width:100%;border:0;" cellpadding="5" cellspacing="0">
                <tr class="bodyBold barBlue">
                <td align="left" colspan="2" style="padding:9px;"><!--<a href="javscript:void(0);" onclick="updateComments(0,'replyCancel');" style="float:right;">&#10007; Cancel Reply</a>-->Post a Reply to #NM#</td>
                </tr><tr>
                <td align="right" style="width:1px;padding-top:5px;">Name:</td>
                <td align="left" style="width:100%;padding-top:5px;"><input name="nm" id="nm" style="width:200px;" value="<?php print $_SESSION['masterPrefs']['blogAdminName']?$_SESSION['masterPrefs']['blogAdminName']:$_SESSION['userProfile']['userName']; ?>" /></td>
                </tr><tr>
                <td align="right" style="width:1px;padding-left:10px;" valign="top">Comment:</td>
                <td align="left" style="width:100%;"><textarea name="cmt" id="cmt" style="width:98%;height:80px;"></textarea></td>
                </tr><tr>
                <td align="right" style="width:1px;" valign="top">&nbsp;</td>
                <td align="left" style="width:100%;padding-bottom:7px;">
                    <div class="cssBtn" style="display:inline-block;margin-bottom:3px;margin-right:6px;">
                    <nobr><a href="javascript:document.pForm.submit();" onClick="javascript:return document.pForm.onsubmit();" class="cssBtnHot">
                    <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Post Reply&nbsp;</a></nobr>
                    </div>
                    <div class="cssBtn" style="display:inline-block;margin-bottom:3px;">
                    <a href="javascript:void(0);" onclick="updateComments(0,'replyCancel');" class="cssBtnHot">
                    <img src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp;Cancel&nbsp;</a>
                    </div>
                    <span style="margin-left:15px;font-style:italic;"><input type="checkbox" name="noalrt" id="noalrt" style="position:relative;top:2px;"> <label for="noalrt"> Do not email my response to #NM#</label></span>
                </td>
                </tr>
            </table>
        </div>
        
        <div style="padding:20px;text-align:center;">
            <div class="cssBtn" style="padding:2px 4px 2px 4px;display:inline;">
                <img src="/_images/shared/icon_remove_norm.gif" border="0" alt="" />&nbsp;<a class="cssBtnHot" href="javascript:void(0);" onclick="window.close();">Close Window</a>
            </div>
        </div>
    </div>
    <script type="text/javascript">
    function updateComments(cID,cDo){
        getStr="";
        switch(cDo){
            case 'edit':
                $("#tr_reply").remove();
                $(".cmt_edit").css('display','none');
                $(".cmt_dsp").css('display','block');
                //$("#cmt_edit_"+cID).css('width',$("#cmt_dsp_"+cID).width());
                $("#cmt_dsp_"+cID).css('display','none');
                $("#cmt_edit_"+cID).css('display','block');
            break;
            case 'editCancel':
                //$(".cmt_edit").css('display','none');
                $("#cmt_edit_"+cID).css('display','none');//.css('width','auto');
                $("#cmt_dsp_"+cID).css('display','block');
            break;
            case 'editSave':
                getStr='<?php print $_SERVER['PHP_SELF']; ?>?tbl=<?php print $tbl; ?>&rID=<?php print $rID; ?>&cID='+cID+"&cDo=edit&cmt="+encodeURIComponent($("#cmt_txt_"+cID).val());
            break;
            case 'reply':
                $("#tr_reply").remove();
                $(".cmt_edit").css('display','none');
                $(".cmt_dsp").css('display','block');
                $("#tr_"+cID).after('<tr id="tr_reply"><td colspan="5" style="padding:0;border:0;">'+$("#replyTemplate").html().replace(/#NM#/g,$("#nm_"+cID).html().split(' ')[0])+'</td></tr>');
                $("#ref").val(cID);
            break;
            case 'replyCancel':
                $("#tr_reply").remove();
                $("#ref").val('');
            break;
            case 'rm':
                if(!confirm('Are you sure you want to delete this comment?')){return;}
            default:
                getStr='<?php print $_SERVER['PHP_SELF']; ?>?tbl=<?php print $tbl; ?>&rID=<?php print $rID; ?>&cID='+cID+"&cDo="+cDo;
            break;
        }
        if(getStr){
            capturePopScrollTop();
            refreshOpenerOK=0;
            this.location=getStr;
        }
    }
    //make sure all necessary fields have been completed
    frmvalidator = new Validator("pForm");
    //frmvalidator.addValidation("nm","req","Please enter your name");
    //frmvalidator.addValidation("cmt","req","Please enter a comment");
    frmvalidator.setAddnlValidationFunction(finalValidation);
    function finalValidation(){
        if($("#pForm #nm").length>0&&!$("#pForm #nm").val()){alert("Please enter a name");$("#pForm #nm").focus();return false;}
        if($("#pForm #cmt").length>0&&!$("#pForm #cmt").val()){alert("Please enter a comment");$("#pForm #cmt").focus();return false;}
        capturePopScrollTop();
        refreshOpenerOK=0;
        $('#cDo').val('post');
        return true;
    }
    </script>
</body>
</html>
