<?php
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_setup.php");
//make sure sent variables are clean
$varList=array('rID','tbl');
foreach($varList as $curItem){@$$curItem=checkSlashes($_REQUEST[$curItem],0,0,1,1,1);}
@$row=$tbl&&$rID?processDB('queryAssoc',("SELECT * FROM `".$tbl."` WHERE `id`='".$rID."' LIMIT 1")):array();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<!--<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">-->
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<title>Email Stats</title>
<link href="/_css/shared.css" rel="stylesheet" type="text/css" />
<link href="/_css/standard.css" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="/_js/jquery/jquery-1.7.1.min.js"></script>
<script type="text/javascript">
	$(document).ready(function(){
		$("#recordLoadingDiv").css("display","none");
		//window.opener.checkPopSize();
		window.opener.resizePopup(1,1,0,0,'modifyTable');
	});
</script>
</head>
<body bgcolor="#e4e4e4" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" scroll="auto">
	<div id="recordLoadingDiv" class="updatingOverlayOpaque" style="display:<?php print isMobileDevice()?'none':'block'; ?>;"><img src="/_images/shared/_loading/standard.gif" /><h3>Loading Record</h3></div>
    <div name="contentDiv" id="contentDiv" style="background:#f7f7f7;">
    
    	<table name="modifyTable" id="modifyTable" border="0" cellspacing="0" cellpadding="8" width="100%" class="bodyPlain" style="width:100%;">
            <tr>
                <td class="bodyBold" align="center" colspan="2" valign="top" style="padding:8px;background:#e4e4e4 url(/_images/shared/_bkgds/pop_top.gif) bottom left repeat-x;border-bottom:1px solid rgb(170,170,170);">
                	Email Stats For
                    <div style="font-style:italic;text-align:center;color:#444;padding-top:3px;white-space:nowrap;"><?php 
						print $tbl=='_usracts'?($row['firstName'].($row['lastName']?' '.$row['lastName']:'').($row['firstName']||$row['lastName']?' : ':'').decryptData(accessData('encstr'),$row['eAdd'])):$row['title']; ?>
                    </div>
                </td>
            </tr><tr>
                <td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td>
            </tr><?php
            $ckArr=array('sends'=>'#cc8201','opens'=>'#185318','forwards'=>'#185318','fails'=>'#d40000');
			foreach($ckArr as $ck=>$clr){
				if($tbl=='_usracts' && $ck=='forwards'){/*skip forwards for user accounts*/}else{
				$ckIDCt=$row[$ck]?count(explode(',',$row[$ck])):0;
				print '<tr>
					<td class="bodyBold" align="right" valign="top" style="color:'.$clr.';white-space:nowrap;border-bottom:1px dashed #dfdfdf;"padding-left:12px;">'.ucfirst($ck).'<span style="font-weight:normal;"> ('.$ckIDCt.')</span>'.':</td>
					<td align="left" valign="top" style="white-space:nowrap;border-bottom:1px dashed #dfdfdf;padding-right:12px;">';
					if(!$row[$ck]){
						print '<span style="font-style:italic;color:#777;">none</span>';
					}else{
						//NOTE that if an enewsletter or user record has been DELETED, the count will not deincrement, BUT there will NOT be a record to show
						#error_log("SELECT * FROM `".($tbl=='_usracts'?'enewsletters':'_usracts')."` WHERE `id` IN (".$row[$ck].")");
						@$res2=processDB('query',"SELECT * FROM `".($tbl=='_usracts'?'enewsletters':'_usracts')."` WHERE `id` IN (".$row[$ck].")");
						$finalIDCt=processDB('rowCt',$res2);
						if($finalIDCt<$ckIDCt){
							$missingCt=$ckIDCt-$finalIDCt; 
							print '<div class="bodySmallBlue" style="font-style:italic;padding-bottom:3px;">* '.$missingCt.' '.($tbl=='_usracts'?'newsletter':'address').($missingCt!=1?($tbl=='_usracts'?'s':'es'):'').' not available *</div>';
						}
						while(@$row2=processDB('assoc',$res2)){
							print '<div style="padding-bottom:3px;">'.($tbl=='enewsletters'?decryptData(accessData('encstr'),$row2['eAdd']):$row2['title'].($row2['oneTime']?' (one-time)':'')).'</div>';
						}
					}
					print '</td></tr>
				</tr>';
			}}
			?><tr>
                <td colspan="2"><img src="/_images/spacer.gif" heigh="1" width="1" /></td>
            </tr><tr>
                <td class="bodyBold" align="center" colspan="2" valign="top" style="padding:8px;background:#e4e4e4 url(/_images/shared/_bkgds/pop_btm.gif) top left repeat-x;border-top:1px solid rgb(160,160,160);">
                    <div id="updateControlsDiv" style="padding:5px 0px 40px 0px;">
                        <table border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td align="center" valign="middle">
                                    <div class="cssBtn" style="display:block;float:left;margin:0px 5px 0px 5px;white-space:nowrap;"><a 
                                    href="javascript:window.close();" class="cssBtnHot"><img src="/_images/shared/icon_close.gif" border="0" alt="" />&nbsp;Close&nbsp;</a></div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>
    
    </div>
</body>
</html>
