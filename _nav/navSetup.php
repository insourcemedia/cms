<?php

#USE SESSION['userID'] to determine what mainNav and subNav items will appear for the current userID
#some way to control QCCHECK and PRINTSHOP access from admin? use auto filtering to only show certain orders too?
#NOTE - THERE MUST ALWAYS BE AN EQUAL NUMBER OF MAIN NAV AND SUB NAV ARRAY ENTRIES - IN THE SAME ORDER - EVEN IF SOME SUB ENTRIES ARE EMPTY!

function navSetup($level){
	global $JScode; $returnData="";
	switch($level){
	
		case "admin":
			if(!empty($_SESSION['userProfile']['reqPwdReset'])||!empty($_SESSION['userProfile']['reqMfaPwd'])){break;}
			ob_start(); ?>
			<div name="panelSelect" id="panelSelect" style="float:left;padding:<?php if(accessData('adminOnly')){print '3px 7px 2px 0px';}else{print '4px 7px 4px 0px';} ?>;margin:0px 7px 0px 3px;border-right:1px solid rgb(60,60,60);">
            <div style="float:left;padding:4px 6px 0px 4px;" class="headerMenuTitle<?php if(!accessData('adminOnly')){print 'Alt';} ?>"><?php 
            if($_SESSION['userProfile']['type']=='qc'){print 'Current&nbsp;Area:';}else{print 'Current&nbsp;Admin&nbsp;Area:';}
            ?></div><select name="panelList" id="panelList" onChange="top.switchPanels(1);" style="float:left;margin-top:2px;<?php if(accessData('isIE')){print 'padding:1px;';} ?>">
            <?php
            //fill the select list with the database tables available to the current user
            //also create invisible input elements to hold info on whether current DB area should be editable
            $disableControls=0; $adminPanelGroups=array(); $selectPos=0; $hidden="";
            //now check for actual database references - entry format=> pluralTitle | singularTitle | btnTitle | disableControls
				if(isset($_SESSION['adminPanels'])){
					foreach($_SESSION['adminPanels'] as $k){
						$v=$_SESSION['sitePanels'][$k]; 
						//setup hidden input values for each panel
						$hidden.='<input type="hidden" name="'.$k.'_plr" id="'.$k.'_plr"  value="'.($v['plr']??'').'" />'."\n";
						$hidden.='<input type="hidden" name="'.$k.'_sgl" id="'.$k.'_sgl"  value="'.($v['sgl']??'').'" />'."\n";
						$hidden.='<input type="hidden" name="'.$k.'_btn" id="'.$k.'_btn"  value="'.($v['btn']??'').'" />'."\n";
						$hidden.='<input type="hidden" name="'.$k.'_mod" id="'.$k.'_mod"  value="'.(!empty($_SESSION[$k.'-no_add'])?0:($v['mod']??'')).'" />'."\n";
						$hidden.='<input type="hidden" name="'.$k.'_src" id="'.$k.'_src"  value="'.($v['src']??'').'" />'."\n";
						$hidden.='<input type="hidden" name="'.$k.'_rfs" id="'.$k.'_rfs"  value="'.(!empty($_SESSION['userProfile']['reqPwdReset'])||!empty($v['noRefresh'])?0:1).'" />'."\n";
						$hidden.='<input type="hidden" name="'.$k.'_add" id="'.$k.'_add"  value="'.($v['add']??'').'" />'."\n"; //1-22-26 TLC cottage res system - allow alternate action for record add btn
						//now place in the appropriate option group
						if(strpos($k,"_welcome")===0){
							//put welcome into the select list here, but do not carry it throught to the adminPanelGroups
							print '<option value="'.$k.'">'.($v['plr']??'')."</option>\n";
							$selectPos++;
						}else{
							//re-group admin panels for use in creating the select list below
							if(empty($adminPanelGroups[$v['group']])){$adminPanelGroups[$v['group']]=array();}
							$adminPanelGroups[$v['group']][$k]=$v;
						}
					}
				}
                
            //finally, print the option groups into a select list
            foreach($adminPanelGroups as $groupName=>$groupPanels){
               if(count($adminPanelGroups[$groupName])>0){
                  print '<optgroup label="'.$groupName.'">'."\n";
                  foreach($groupPanels as $k => $v){
                        $listName="";
                        //apply any specified bullet, otherwise use the default
                        if(isset($v['bullet'])){$listName=$v['bullet'].'&nbsp;';}else{$listName.='&#x203a;&nbsp;';}
                        $listName.=(isset($v['lst'])?$v['lst']:$v['plr']);
                        if(isset($_SESSION['defAdminPanel']) && $_SESSION['defAdminPanel']==$k){
                           print '<option selected value="'.$k.'">'.$listName."&nbsp;</option>\n";
                           //record this option as the default admin panel
                           //$JScode.="top.defAdminPanel='".$selectPos."';\n";
                           $hidden.='<input type="hidden" name="defAdminPanel" id="defAdminPanel"  value="'.$selectPos.'" />'."\n";
                        }else{
                           print '<option value="'.$k.'">'.$listName."&nbsp;&nbsp;</option>\n";
                        }
                        $selectPos++;
                  }
                  print '</optgroup>'."\n";
               }
            }
            ?>
            </select>
         </div>
			<div name="addRecords" id="addRecords" class="cssBtn" style="display:none;float:left;margin:<?php print accessData('adminOnly')?5:6; ?>px 7px 0px 0px;">
			<a href="javascript:top.popupGate('addRecords')" class="cssBtnHot">
			<img src="/_images/shared/icon_add.gif" border="0" alt="" />&nbsp;<span name="addText" id="addText">Add Records</span></a>
			</div>
			<div name="refreshBtn" id="refreshBtn" class="cssBtn" style="display:<?php print !empty($_SESSION['userProfile']['reqPwdReset'])?'none':'block'; ?>;float:left;margin:<?php print accessData('adminOnly')?5:6; ?>px 7px 0px 0px;">
			<a href="javascript:top.refreshPanel();" class="cssBtnHot">
			<img src="/_images/shared/icon_refresh.gif" border="0" alt="" />&nbsp;Refresh</a>
			</div>
			<?php print $hidden; 
			$returnData=ob_get_clean();
		break;
	
		case "main": //11-11-23 - not using this anymore
         /*//setup main nav tabs - use $accessSplit variable (setup in navTop) to see which tab is hot
			$navLinks=array();
			//setup trade center tabs
			#$navLinks[]=array('tabName'=>"Website/MNRI Tools",'areaName'=>'adminPanels','defSub'=>'','title'=>"Website/MNRI Tools");
			#$navLinks[]=array('tabName'=>"Scheduling System",'areaName'=>'schedAdmin','defSub'=>'','title'=>"Scheduling System");
			//setup guest tab
			//$navLinks[]=array('tabName'=>"Guest",'areaName'=>'guestAccess','defSub'=>'','title'=>"Guest Records");
			//lastly, setup the admin tab
			//$navLinks[]=array('tabName'=>"Admin",'areaName'=>'adminPanels','defSub'=>'','title'=>"Admin Control Panel");
			$navInc=0;
			foreach($navLinks as $curNav){
				$setupAlts=accessData('navSetup',$curNav);
				//now add tab if not stopped by the setupAlts
				if($setupAlts[0]==1){
					$curNav=$setupAlts[1];
					$returnData.="\n".'<div name="'.$curNav['areaName'].'" id="'.$curNav['areaName'].'" class="headerNavLink">
					<table height="100%" border="0" cellpadding="0" cellspacing="0"><tr><td valign="bottom">
					<nobr><a name="'.$curNav['areaName'].'Btn" id="'.$curNav['areaName'].'Btn" href="';
					//if this tab was marked as dead, insert a javascript alert instead of a link
					if(isset($curNav['tabFlag']) && $curNav['tabFlag']=='dead'){
						$returnData.="javascript:alert('This area is not yet available');";
					}else{
						$returnData.='javascript:top.goNavFrame(\''.$curNav['areaName'].$curNav['defSub']."','useRouter',1);";
					}
					$returnData.='" />'.$curNav['tabName'].'</a></nobr>
					</td></tr></table>
					</div>';
				}
				//now translate the current navLinks data into a javascript nested array
				$JScode.="top.navMainData[top.navMainData.length]=new Array(";
				foreach($curNav as $curTitle => $curValue){$JScode.='"'.$curValue.'",';}
				$JScode.="0);\n";
			}*/
		break;
	
		case "sub": //11-11-23 - not using this anymore
			 /*ob_start(); ?>
			<!--IMAGE LIBRARY SUB-->
			<?php 
			$JScode.="top.navSubData[top.navSubData.length]=new Array('imgLib__products','imgLib__logos','imgLib__trademarks');\n"; ?>
			<div name="imgLib_sub" id="imgLib_sub" class="headerSubMenu" style="padding-left:<?php if(accessData('isMac')){print "10";}else{print "14";} ?>px;"> 
			  <div class="headerSubLinks">
			  <a href="javascript:top.goNavFrame('imgLib__products','useRouter',1);" class="headerSub" id="imgLib__products" name="imgLib__products">Product Photos</a>
			  <!--<a href="#" class="headerSubDead">|</a>
			  <a href="javascript:top.goNavFrame('imgLib__pr','useRouter',1);" class="headerSub" id="imgLib__pr" name="imgLib__pr">PR Photos</a>-->
			  <a href="#" class="headerSubDead">|</a>
			  <a href="javascript:top.goNavFrame('imgLib__logos','useRouter',1);" class="headerSub" id="imgLib__logos" name="imgLib__logos">Brand Logos</a>
			  <a href="#" class="headerSubDead">|</a>
			  <a href="javascript:top.goNavFrame('imgLib__trademarks','useRouter',1);" class="headerSub" id="imgLib__trademarks" name="imgLib__trademarks">Trademark Guidelines</a>
			  </div>
			</div>
			<!--SUBMIT IMAGES SUB-->
			<?php $JScode.="top.navSubData[top.navSubData.length]=new Array();\n"; #add array of sub links ?>
			<!--POSASAP SUB-->
			<?php $JScode.="top.navSubData[top.navSubData.length]=new Array();\n"; #add array of sub links ?>
			<!--REVIEW ORDERS SUB-->
			<?php $JScode.="top.navSubData[top.navSubData.length]=new Array();\n"; #add array of sub links ?>
			<!--GUEST ACCESS SUB-->
			<?php $JScode.="top.navSubData[top.navSubData.length]=new Array();\n"; #add array of sub links ?>
			<!--ADMIN PANELS SUB-->
			<?php $JScode.="top.navSubData[top.navSubData.length]=new Array();\n"; #add array of sub links ?>
			<div name="adminPanels_sub" id="adminPanels_sub" class="headerSubMenu" style="padding-left:0px;">	
				<?php print navSetup('admin'); ?>
			</div>
			<?php $returnData=ob_get_contents();ob_end_clean(); */
		break;
	}
	return $returnData;
}
?>