<?php 
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
//put the admin panels under https if required
accessData('httpsReq'); #if(accessData('adminHttps')){accessData('httpsReq');}
//check that this person has basic user access AND admin access
checkPanelUser();
checkPanelAdmin();

//make variables are available 
if(!$mID=intval($_REQUEST['mID'])){die('No message record selected. Please try again.');}
if(!$mAct=alphaNumOnly($_REQUEST['mAct'])){die('No message action selected. Please try again.');}
if(!$mRow=processDB('queryAssoc',"SELECT * FROM `text_messages` WHERE id='".$mID."' LIMIT 1")){die('Message record not found. Please try again.');}
#error_log($mRow['message']=str_replace("\r\n","\n",$mRow['message']));exit;
$mImg=$mRow['libimg_1']?$mRow['libimg_1']:'';
#$mMsg=$mRow['message'].($_SESSION['sitePanels']['text_messages']['autoOptOut']&&$mRow['autoOptOut']?"\n\n".$_SESSION['sitePanels']['text_messages']['autoOptOut']:'');
$mMsg=str_replace("\r\n","\n",$mRow['message']).($_SESSION['sitePanels']['text_messages']['autoOptOut']&&$mRow['autoOptOut']?"\n\n".$_SESSION['sitePanels']['text_messages']['autoOptOut']:'');
$mNewRecipCt=array('sent'=>0,'failed'=>0);
$mAllRecips=array('sent'=>$mRow['sent']?explode(',',$mRow['sent']):array(),'failed'=>$mRow['failed']?explode(',',$mRow['failed']):array());
$mOldRecips=array_merge($mAllRecips['sent'],$mAllRecips['failed']); #errorLogArray($mOldRecips);
$mAlert="";
$subscriberQry="SELECT `txtMsgNum` FROM `_usracts` WHERE `txtMsgOptIn`!='0' AND `txtMsgOptOut`='0' AND `txtMsgNum`!='' AND `approved`='1'"; # LIMIT 10
$customerQry="SELECT u.txtMsgNum, u.id AS uID, o.id AS oID FROM _usracts u JOIN _estore_transactions o WHERE u.txtMsgOptIn!='0' AND u.txtMsgOptOut='0' AND u.txtMsgNum!='' AND u.approved='1' AND (o.acctID=u.id OR o.eAdd=u.eAdd) GROUP BY u.id ORDER BY u.lastName ASC";

if($mAct=='send'){
   if(!accessData('txtMsgScript')){$mAlert='No messaging service configured. Please contact the site administrator.';}
   elseif($_SESSION['masterPrefs']['txtMsgActive']!='yes'){$mAlert='Messaging service is not active. Please switch to active in Site Preferences.';}
   else{
      ini_set('max_execution_time','300');//allow the message send process to take up to 5 minutes
      $recipNums=array();
      $recipSelect=explode('|',alphaNumOnly($_REQUEST['recipSelect'],'|',1,1,)); //$str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0
      switch($recipSelect[0]){
         case 'all': 
         case 'nonCustomers': 
               $skipNums=array();
               if($recipSelect[0]=='nonCustomers'){ //remove customer numbers
                  $cRes=processDB('query',$customerQry); 
                  while($cRow=processDB('assoc',$cRes)){
                     $skipNums[]=$cRow['txtMsgNum'];
                  }
               }
               $uRes=processDB('query',$subscriberQry);
               while($uRow=processDB('assoc',$uRes)){
                  if(!in_array($uRow['txtMsgNum'],$skipNums)){
                     $recipNums[]=$uRow['txtMsgNum'];
                  }
               }
         break;
         case 'customers': 
               if($uIDs=json_decode($_REQUEST['recipList'])){
                  $uRes=processDB('query',"SELECT `txtMsgNum` FROM `_usracts` WHERE `id` IN (".implode(',',$uIDs).") AND `txtMsgOptIn`!='0' AND `txtMsgOptOut`='0' AND `txtMsgNum`!='' AND `approved`='1'");
                  while($uRow=processDB('assoc',$uRes)){$recipNums[]=$uRow['txtMsgNum'];}
               }
         break;
         case 'custom': 
               $customNums=explode(',',alphaNumOnly($_REQUEST['recipList'],',',2,1,0));
               foreach($customNums as $cNum){
                  $recipNums[]=textMsgNumPrep($cNum);
               }
         break;
      }
      if($recipSelect[0]!='custom'){ //allow custom recipient numbers to be repeated
         $recipNums=array_diff(array_unique($recipNums),$mOldRecips);
      }
      if(!$recipNums){$mAlert="This message has already been sent to all selected recipients.";}
      else{
         #errorLogArray($recipNums);exit;
         require_once($_SERVER['DOCUMENT_ROOT'].accessData('txtMsgScript'));
         foreach($recipNums as $rNum){
               /*$rNum=textMsgNumPrep($rNum);*/ #error_log('send to '.$rNum);
               $numOK=twilioSend($rNum,$mMsg,$mImg);
               $mAllRecips[$numOK?'sent':'failed'][]=$rNum;
               $mNewRecipCt[$numOK?'sent':'failed']+=1;
         }
         $uQ="UPDATE `text_messages` SET `lastSent`='".time()."'".(!$mRow['firstSent']?",`firstSent`='".time()."'":'').
         ",`sent`='".escapeString(implode(',',array_unique($mAllRecips['sent'])))."',`failed`='".escapeString(implode(',',array_unique($mAllRecips['failed'])))."' WHERE `id`='".$mID."' LIMIT 1";
         $res2=processDB('query',$uQ);
      }
   }
   $mAct='results';
}

ob_start(); //begin capture of HTML generated below
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<!--<html>-->
<head>
    <title>Message Send</title>
    <!--<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">-->
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <link href="/_css/shared.css" rel="stylesheet" type="text/css" />
	<link href="/_css/standard.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="/_js/jquery/jquery-3.5.1.min.js"></script>
    <script type="text/javascript" src="/_js/shared.js"></script>
    <script type="text/javascript" src="/_js/admin.js"></script>
    <script type="text/javascript">
	<?php #if($mAct=='results'){ ?>
		<?php if(accessData('isFF')){ ?>
		window.onbeforeunload=function(){opener.popWin=0;opener.refreshPanel();}
		<?php }else{ ?>
	    //$(window).unload(function(){opener.popWin=0;opener.refreshPanel();});
	    $(window).on('unload',function(){opener.popWin=0;opener.refreshPanel();}); //jQuery 3+
		<?php } ?>
	<?php #} ?>
    //display a warning during record upload, and dont refresh main screen
    function uploadWarning(){
        warnDiv=top.findObjectPath('uploadWarn');
        contDiv=top.findObjectPath('contentDiv');
        warnDiv.style.height=contDiv.offsetHeight+40;
        warnDiv.style.width=contDiv.offsetWidth;
        warnDiv.style.display="block";
    }
    </script>
    
</head>
<body style="margin:0px;padding:0px;background:#e4e4e4;">
    <div name="uploadWarn" id="uploadWarn" align="center" class="updatingOverlay">
        <table width="100%" height="100%" align="center"><tr><td width="100%" height="100%" align="center" valign="top" style="padding-top:100px;padding-bottom:40px;">
        <p align="center" class="bodyBoldWarning" style="font-size:14px;">Sending Messages</p>
        <p align="center" class="bodyBoldWarning" style="font-size:14px;">One Moment Please</p>
        <img src="/_images/shared/loading3.gif" style="margin-top:20px;">
        </td></tr></table>
    </div>
    <div name="contentDiv" id="contentDiv" style="position:relative;background:#f7f7f7;">
	<?php if($mAct=='results'){ #if message was sent, output alert here ?>
        <table id="page" border="0" cellspacing="0" cellpadding="0" width="100%">
            <tr><td align="center" valign="top" height="100%" style="padding:50px 0;line-height:2em;">
            <?php if($mAlert){ ?><p align="center" class="bodyBoldWarning" style="padding:5px 10px;font-size:14px;"><?php print $mAlert; ?></p><?php } ?>
            <?php if($mNewRecipCt['sent']){ ?>
                <p align="center" class="bodyBoldGreen" style="padding:5px 10px;font-size:14px;">Message sent successfully to <span style="font-size:15px;"><?php print $mNewRecipCt['sent']; ?></span> recipient<?php print $mNewRecipCt['sent']!=1?'s':''; ?></p>
            <?php } if($mNewRecipCt['failed']){ ?>
                <p align="center" class="bodyBoldWarning" style="padding:5px 10px;font-size:14px;">Unable to send message to <span style="font-size:15px;"><?php print $mNewRecipCt['failed']; ?></span> recipient<?php print $mNewRecipCt['failed']!=1?'s':''; ?></p>
            <?php } ?>
            </td></tr>
        </table>
        <table width="100%" cellspacing="0">
            <tr>
            <td class="bodyBold" align="center" colspan="2" valign="top" style="padding:8px;background:#e4e4e4 url(/_images/shared/_bkgds/pop_btm.gif) top left repeat-x;border-top:1px solid rgb(160,160,160);">
                <div id="updateControlsDiv" style="padding:5px 0px 40px 0px;">
                    <table border="0" cellspacing="0" cellpadding="0"><tr>
                        <td align="center" valign="middle">
                            <div class="cssBtn" style="display:inline-block;margin:0px 5px 0px 5px;">
                            <a href="javascript:window.close();" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a>
                            </div>
                        </td>
                    </tr></table>
                </div>
            </td>
            </tr>
        </table>


    <?php }elseif(strpos($mAct,'review')!==false){ #show message review and send options ?>
        <form action="#" method="POST" name="txtMessageForm" id="txtMessageForm">
            <table id="holdingTable" width="100%" border="0" cellpadding="0" cellspacing="0">
                <tr><td class="bodyBold" align="center" colspan="2" valign="top" style="padding:8px;background:#e4e4e4 url(/_images/shared/_bkgds/pop_top.gif) bottom left repeat-x;border-bottom:1px solid rgb(170,170,170);">
                Send This <?php print $_SESSION['sitePanels']['text_messages']['sgl']; ?></td></tr>
                <tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
                <tr><td align="center" valign="middle">	
                <table id="bodyTable" width="100%" border="0" cellpadding="0" cellspacing="15" class="bodySmallPlain">
                    <?php if($mOldRecips){ ?><tr><td align="right" valign="middle" class="bodySmallBlue" style="font-weight:bold;">Previous&nbsp;Sends:
                    </td><td align="left" valign="middle" class="bodySmallBlue" style="font-weight:bold;"><?php print count($mOldRecips); ?> (removed from recipients below)</td></tr><?php } ?>   
                    <tr><td align="right" valign="middle" class="bodySmallBold">Sending&nbsp;Num:
                    </td><td align="left" valign="middle"><?php print accessData($_SESSION['sitePanels']['_usracts']['txtMsgMarketing'].'Num'); ?></td></tr>
                    <tr><td width="2%" align="right" valign="top" class="bodySmallBold" style="padding-top:3px;">Recipients:
                    </td><td width="98%" align="left" valign="top">
                    <?php 
                    $allSubs=0;
                    $uRes=processDB('query',$subscriberQry);
                    #$allSubs=processDB('rowCt',$uRes);
                    while($uRow=processDB('assoc',$uRes)){ #error_log("SELECT `items` FROM `_estore_transactions` WHERE `acctID`='".$uRow['id']."' OR `eAdd`='".$uRow['eAdd']."' ORDER BY `submitDate` ASC");
                        $uNum=textMsgNumPrep($uRow['txtMsgNum']); #error_log($uRow['txtMsgNum'].', '.$uNum);
                        if(!in_array($uNum,$mOldRecips)){$allSubs++;} 
                    }
                    /*if($allSubs==0){ ?>
                        <div class="bodyBoldWarning">No new subscribers available</div>
                    <?php }else{*/ ?>
                        <div><select name="recipSelect" id="recipSelect" onchange="updateTextRecips();"><option value="none|0">-- Select Recipents --</option>
                        <?php print $allSubs?'<option value="all|'.$allSubs.'">All Active Subscribers</option>':'';
                        if(accessData('estoreActive')){
                            $allCust=0;
                            $cRes=processDB('query',$customerQry);
                            #$allCust=processDB('queryRowCt',$customerQry);
                            while($cRow=processDB('assoc',$cRes)){ #error_log("SELECT `items` FROM `_estore_transactions` WHERE `acctID`='".$uRow['id']."' OR `eAdd`='".$uRow['eAdd']."' ORDER BY `submitDate` ASC");
                                $cNum=textMsgNumPrep($cRow['txtMsgNum']);
                                if(!in_array($cNum,$mOldRecips)){$allCust++;} 
                            }
                            $allNonCust=$allSubs-$allCust;
                            if($allNonCust>0){print '<option value="nonCustomers|'.$allNonCust.'">Only Non-Customers</option>';}
                            if($allCust>0){print '<option value="customers|0">Only Previous Customers</option>';}
                            #print '<option value="customers|'.$allCust.'">Only Previous Customers</option>';
                        }
                        ?>
                        <option value="custom|0">Custom Number List</option>
                        </select></div>
                        <div style="padding:15px 0 5px 0;display:none;" id="customListContainer">
                            <div style="padding-bottom:7px;color:#000066;">Enter comma separated cell numbers, <span style="text-decoration:underline;">starting with country code</span></div>
                            <textarea style="width:350px;" rows="3" name="recipList" id="recipList"></textarea>
                        </div>
                        <?php if(accessData('estoreActive')){ ?>
                        <div style="padding:15px 0 5px 0;display:none;" id="storeOptsContainer">
                            <!--<div style="margin-bottom:5px;">Select products purchased and/or date range</div>-->
                            <div style="padding:0px 0 7px 0;color:#000066;">Select time since last purchase</div>
                            <select id="purchDate" onchange="updateTextRecips();">
                                <option value="">Any purchase date</option>
                                <option value="_1">0-3 months</option>
                                <option value="_2">3-6 months</option>
                                <option value="_3">6-9 months</option>
                                <option value="_4">9-12 months</option>
                                <option value="_5">1 year or more</option>
                            </select>
                            <div style="padding:13px 0 7px 0;color:#000066;">Select all or specific product purchases</div>
                            <div style="border:1px solid #ccc;padding:1px;overflow-x:scroll;overflow-y:hidden;height:215px;background:#fff;width:350px;">
                                <table>
                                    <?php 
                                    if($allCust>0){ //divide customers by specific product purchases and when the last purchase was made
                                        
                                        $itemsList=array(); 
                                        $uIDsUsed=array();
                                        $purchDates=array('_1'=>[],'_2'=>[],'_3'=>[],'_4'=>[],'_5'=>[]); 
                                        $dateCks=array('_1'=>[0,3],'_2'=>[3,6],'_3'=>[6,9],'_4'=>[9,12],'_5'=>[12,12000]); 
                                        
                                        $uRes=processDB('query',"SELECT `id`,`eAdd`,`txtMsgNum` FROM `_usracts` WHERE `txtMsgOptIn`!='0' AND `txtMsgOptOut`='0' AND `txtMsgNum`!='' AND `approved`='1'");
                                        while($uRow=processDB('assoc',$uRes)){ #error_log("SELECT `items` FROM `_estore_transactions` WHERE `acctID`='".$uRow['id']."' OR `eAdd`='".$uRow['eAdd']."' ORDER BY `submitDate` ASC");
                                            $uNum=textMsgNumPrep($uRow['txtMsgNum']);
                                            if(in_array($uNum,$mOldRecips)){continue;} //dont continue if the current message has already been sent to this number
                                            $oRes=processDB('query',"SELECT `items`,`submitDate` FROM `_estore_transactions` WHERE `acctID`='".$uRow['id']."' OR `eAdd`='".$uRow['eAdd']."' ORDER BY `submitDate` ASC");
                                            while($oRow=processDB('assoc',$oRes)){
                                                $items=unserialize($oRow['items'],['allowed_classes'=>false]); #errorLogArray($items);
                                                foreach($items as $item){#error_log($item['id'].', '.$item['title']);
                                                    $ttlKey=explode(' ',trim($item['title']));
                                                    $pKey=alphaNumOnly($ttlKey[0],0,1,1,0).'__'.$item['id']; //$str="",$allOkChars=0,$noSpaces=0,$noLineBreaks=0,$allowCommas=0
                                                    if(!$itemsList[$pKey]){$itemsList[$pKey]=array('title'=>$item['title'],'users'=>array());}
                                                    if(!in_array($uRow['id'],$itemsList[$pKey]['users'])){$itemsList[$pKey]['users'][]=$uRow['id'];}
                                                    foreach($dateCks as $dk => $dts){
                                                        if(in_array($uRow['id'],$uIDsUsed)){continue;} //only capture the most recent order by a given user - orders have been retrieved from DB with newest first
                                                        if($oRow['submitDate']<=time()-($dts[0]*30*86400) && $oRow['submitDate']>=time()-($dts[1]*30*86400)){ #error_log($uRow['id'].': '.date("n/j/y",$oRow['submitDate']));
                                                            if(!in_array($uRow['id'],$purchDates[$dk])){$purchDates[$dk][]=$uRow['id'];} 
                                                            $uIDsUsed[]=$uRow['id'];
                                                            break;
                                                        }
                                                    }
                                                }
                                            }
                                        }

                                        print '<tr><td><input type="checkbox" id="allprods" value="1" onchange="updateTextRecips();" /></td><td><label for="allprods" style="font-weight:bold;">All Products 
                                        <span style="color:#226622;">['.count($uIDsUsed).']</span></label></td></tr>';
                                        ksort($itemsList);
                                        foreach($itemsList as $k => $v){
                                            $kArr=explode('__',$k);
                                            print '<tr><td><input type="checkbox" id="'.$k.'" value="1" onchange="updateTextRecips();" /></td><td><label for="'.$k.'">'.$v['title'].
                                            ' <span style="color:#226622;">['.count($v['users']).']</span></label></td></tr>';
                                        }
                                        /* 
                                            ### SLOOOWWWWW QUERY STRUCTURE ###
                                            $pRes=processDB("query","SELECT id, title FROM `_estore_items` WHERE `approved`='1' ORDER BY `dispOrder`+0 ASC");
                                            while($pRow=processDB('assoc',$pRes)){
                                                $q2="SELECT p.id AS pID, p.title AS pTitle, COUNT(o.id) AS oCt, COUNT(u.id) AS uCt FROM _estore_items p 
                                                LEFT JOIN _estore_transactions o ON o.items LIKE '%s:2:\"id\";s:".strlen(strval($pRow['id'])).":\"".$pRow['id']."\"%' 
                                                LEFT JOIN _usracts u ON u.txtMsgOptIn!='0' AND u.txtMsgOptOut='0' AND u.txtMsgNum!='' AND u.approved='1' AND (o.acctID=u.id OR o.eAdd=u.eAdd)
                                                WHERE p.id='".$pRow['id']."'"; #error_log($q2);
                                                //WHERE p.approved='1' ORDER BY p.dispOrder+0 ASC"; 
                                                $pRow2=processDB('queryAssoc',$q2);
                                                if($pRow2['uCt']>0){
                                                    print '<tr><td><input type="checkbox" name="prod|'.$pRow['id'].'" id="prod|'.$pRow['id'].'" value="1" /></td><td><label for="prod|'.$pRow['id'].'">'.$pRow['title'].' ['.$pRow2['uCt'].']</label></td></tr>';
                                                }
                                            }
                                            #$pRes=processDB("query",$pQ);
                                            #while($pRow=processDB('assoc',$pRes)){
                                            #    print '<tr><td><input type="checkbox" name="prod|'.$pRow['id'].'" id="prod|'.$pRow['id'].'" value="1" /></td><td><label for="prod|'.$pRow['id'].'">'.$pRow['title'].'</label></td></tr>';
                                            #}
                                        */
                                    }
                                    ?>
                                </table>
                            </div>
                        </div>
                        <?php } ?>
                        <div id="recipTotal" style="padding:15px 0 5px 0;font-weight:bold;color:#880000;">Total Recipients: <span>0</span></div>
                    <?php
                    #}
                    ?>    
                    </td></tr>
                    <tr><td align="right" valign="top" class="bodySmallBold">Message:
                    </td><td align="left" valign="top">
                        <div style="border:1px solid #999;padding:12px;width:320px;background:#fff;" class="bodyPlain">
                        <?php 
                        if($mImg){
                            $smImg=imageOutput(array('src'=>$mImg,'output'=>'returnRelURL','outputFolder'=>'msg_preview','maxW'=>320,'maxH'=>320,'format'=>'jpg','noEnlarge'=>1,'forceSize'=>0,'cropToW'=>0,'cropToH'=>0));
                            print '<div style="margin-bottom:12px;"><img src="'.$smImg.'" style="max-width:100%;height:auto;" /></div>';
                        }
                        print nl2br($mMsg); 
                        ?>
                        </div>
                    </td></tr>
                    <tr><td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td></tr>
                </table>
                <table width="100%" cellspacing="0">
                    <tr>
                    <td class="bodyBold" align="center" colspan="2" valign="top" style="padding:8px;background:#e4e4e4 url(/_images/shared/_bkgds/pop_btm.gif) top left repeat-x;border-top:1px solid rgb(160,160,160);">
                        <div id="updateControlsDiv" style="padding:5px 0px 40px 0px;">
                            <table border="0" cellspacing="0" cellpadding="0"><tr>
                                <td align="center" valign="middle">
                                    <div class="cssBtn" style="display:block;float:right;margin:0px 5px 0px 5px;">
                                    <a href="javascript:void(0);" onclick="sendTextMessage();" class="cssBtnHot"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Send Message&nbsp;</a>
                                    </div>
                                </td>
                                <td align="center" valign="middle">
                                    <div class="cssBtn" style="display:block;float:left;margin:0px 5px 0px 5px;">
                                    <a href="javascript:window.close();" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a>
                                    </div>
                                </td>
                            </tr></table>
                        </div>
                    </td>
                    </tr>
                </table>
                </td></tr>
            </table>
            <input type="hidden" name="mID" id="mID" value="<?php print $mID?$mID:0; ?>" />
            <input type="hidden" name="mAct" id="mAct" value="" />
        </form>
    
        <!--functions to process message-->
        <script>
            var recipCt=0;

            var recipientIDs=[];

            //var prodList=JSON.parse('<?php #print json_encode($itemsList); ?>');
            var prodList=<?php print json_encode($itemsList); #errorLogArray($itemsList); ?>;

            //var purchDates=JSON.parse('<?php #print json_encode($purchDates); ?>');
            var purchDates=<?php print json_encode($purchDates); ?>;

            function updateTextRecips(){
                $("#recipList").val('');
                recipientIDs=[]; 
                recip=$("#recipSelect").val().split('|');
                recipType=recip[0];
                recipCt=recip[1]?parseInt(recip[1]):0; 
                if(recipType=='customers'){
                    qualifiedIDs=$("#purchDate").val()?purchDates[$("#purchDate").val()]:['all']; //console.log('qualifiedIDs: '+qualifiedIDs);
                    for(p in prodList){
                        if($("#allprods").prop('checked') || $("#"+p).prop('checked')){
                            for(u in prodList[p]['users']){
                                if(recipientIDs.indexOf(prodList[p]['users'][u])==-1 && (qualifiedIDs[0]=='all' || qualifiedIDs.indexOf(prodList[p]['users'][u])!=-1)){
                                    recipientIDs.push(prodList[p]['users'][u]);
                                }
                            }
                        }
                    } //console.log(recipientIDs);
                    recipCt=recipientIDs.length;
                    $("#recipList").val(JSON.stringify(recipientIDs)); //save recipient IDs for form submission
                }
                recipCt=isNaN(recipCt)||recipCt<=0?0:recipCt;
                $("#recipTotal").css({color:!recipCt?'#880000':'#006600',display:recipType=='custom'?'none':'block'});
                $("#recipTotal > span").html(recipCt);
                $("#customListContainer").css({display:recipType=='custom'?'block':'none'});
                $("#storeOptsContainer").css({display:recipType=='customers'?'block':'none'});
            }
            
            function sendTextMessage(){
                if($("#recipSelect").val().split('|')[0]=='custom'){
                    recipCt=$("#recipList").val()==''?0:$("#recipList").val().split(',').length;
                }
                if(recipCt==0){alert('You have no message recipients selected');return;}
                if(confirm('Are you sure you want to send this message to '+recipCt+' recipient'+(recipCt>1?'s':'')+'?')){
                    $("#mAct").val('send');
                    uploadWarning(); //put up the warning div 
                    $("#txtMessageForm").attr('action','<?php print $_SERVER['PHP_SELF']; ?>');//.trigger("submit"); //set the form destination & submit
                    $("#txtMessageForm")[0].submit();
                }
            }
        </script>
		
    <?php } print ob_get_clean(); ?>
    </div><!--close contentDiv-->
    <!--IE bug div-->
    <div name="defeatIEBug" id="defeatIEBug"></div>
</body>
</html>