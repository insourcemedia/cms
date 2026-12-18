<?php
function displaySetup(){
	global $body, $panelData, $curPanel;
	//reset alert variable
	$alert=""; $recAlts=""; $name="master"; $updateOK=0; $alertOK=[];
   $canadaAdmin=$_SESSION['userProfile']['canadaAdmin']?1:0; //HODAG 7-10-24
	//make sure a preferences row exists for this information, and create it if it does not
	$prevRes=processDB('query',"SELECT * FROM `_site_setup` WHERE `name`='".$name."' LIMIT 1");
	if(processDB('rowCt',$prevRes)==0){
		$addRes=processDB('query',"INSERT INTO `_site_setup` (`id`,`name`,`prefs`,`tStamp`) VALUES('0','".$name."','".serialize(array())."','".time()."')");
		$prevRes=processDB('query',"SELECT * FROM `_site_setup` WHERE `name`='".$name."' LIMIT 1");
		$newRecord=1;
	}
	//proceed here only if we are updating the prefs
	if(strip_tags($_REQUEST["updatePrefs"])){
		//get saved values for the current site setup prefs and setup new pref values array
		$prevRow=processDB('assoc',$prevRes); $prevPrefs=unserialize($prevRow['prefs'],['allowed_classes'=>false]); $prefValues=array();
		//now clean all sent values - NOTE we'll need to make an exception here if we're ever handling any HTML
		$htmlItems=array('newsletterFooter','siteAlertMsg','acctLoginMessage','missingMsg','unavailableMsg','acctSignupEmailMsg','acctSignupAlertMsg');
		#$value,$quoteMe=0,$escapeMe=0,$dontFixChars=0,$noHTMLencode=0,$stripTags=0,$keepSafeTags=0
		foreach($_REQUEST as $key => $val){ #error_log($key.': '.$val);
         if(!empty($alert)){break;}
         $keyOrig=$key; $keySave=explode('__',$keyOrig); $key=$keySave[0];
			//if item encryption was requested, process here - use fixed IV here since these are almost always email adresses that we may want to compare with encrypted
			if(strpos(strip_tags($keyOrig),'__enc')!==false&&!empty($val)){$val=encryptData(accessData('encstr'),$val,1);} 
			//3-25-26 Inspire - check if item input value is required 
			if(strpos(strip_tags($keyOrig),'__req')!==false && empty(trim($val))){
            if(!empty($prevPrefs[$key])){$val=$prevPrefs[$key];$alertOK[]="The value for ".str_replace("_"," ",$key)." cannot be empty, so the previous value was saved";}
            else{$alert="You must enter a value for ".str_replace("_"," ",$key);}
         }
			//if item HTML is OK, process here
			if(strpos(strip_tags($keyOrig),'__html')!==false){$htmlItems[]=$key;}
			//add to pref values
			$htmlItm=in_array($key,$htmlItems)||strpos($key,"_html");
			$prefValues[$key]=checkSlashes($val,0,0,0,($htmlItm!==false?1:0),($htmlItm?0:1),($htmlItm?1:0),1);
			//if the current value has changed, record that change here - NOTE that we skip this for new records since the current values are initial and did not replace or update anything
			if(!$newRecord && $prefValues[$key]!=$prevPrefs[$key] && $key!='PHPSESSID' && strpos($key,'utm')===false && $key!='curOpenTab' && $key!='updatePrefs'){
            if(!empty($prefValues[$key])||!empty($prevPrefs[$key])){
               $recAlts.=($recAlts?'<hr />':'').'<strong>'.$key.' '.(empty($prevPrefs[$key])?'set':'changed').' to:</strong> '.
               (empty($prefValues[$key])?'[no value]':$prefValues[$key]).(empty($prevPrefs[$key])?'':' <strong>from:</strong> '.$prevPrefs[$key]);
            }
         }
		}
      //process file uploads - 7-18-23 CMDI - example inputs: footImg__new (file), footImg__saved (hidden), footImg__remove (checkbox) -  see CMDI _site_setup_custom.php
      if(!$alert && $_FILES){
         foreach($_FILES as $key => $val){
            if(strpos(strip_tags($key),'__new')!==false){#error_log('img found');
               $curFile=str_replace('__new','',$key);
               $imgSaved=checkSlashes($_REQUEST[$curFile.'__saved'],0,0,0,0,1,0,1);
               $imgRemove=checkSlashes($_REQUEST[$curFile.'__remove'],0,0,0,0,1,0,1);
               //remove the current image file if requested
               if($imgSaved && $imgRemove){
                  removeFiles('fileSearch',$imgSaved,'setup',1);
                  $prefValues[$curFile]="";
               }else{
                  $uploadReturn=uploadFile(array('keepName'=>1,'uploadName'=>'','overwriteOK'=>1,'inputName'=>$curFile, 'uploadFolder'=>'setup','createImages'=>'','useSrcFormat'=>0,'allowedExt'=>$_SESSION['mediaDef']['allFormats'])); #errorLogArray($uploadReturn);
                  if(!$uploadReturn[0]&&$uploadReturn[2]){
                     $alert=$uploadReturn[2];
                     $prefValues[$curFile]=$imgSaved;
                  }else{
                     $prefValues[$curFile]=$uploadReturn[1];
                  }
               }
            }
         }
      }
		//setup adminEmail separately, because it may have <> around the email address
		//$prefValues['adminEmail']=checkSlashes($_REQUEST['adminEmail'],0,0,1,1,0,0);
		
		//update the master preference record	
		if(!$alert){
         if($canadaAdmin){ //7-10-24 HODAG - if Canada Admin, ONLY update the site prefs, DO NOT REPLACE since the provided data will only be a subset of total sitePrefs
            foreach($prefValues as $pk => $pv){$prevPrefs[$pk]=$pv;}
            if(accessData('caPost_getRates')){//check all canadapost options manually since unchecked options would NOT show up to replace previously checked options
               $caPostCk=array('CP_DOMRP','CP_DOMEP','CP_DOMXP','CP_DOMPC');
               foreach($caPostCk as $capck){
                  #if(!array_key_exists($capck, $prefValues) && array_key_exists($capck, $prevPrefs)){$prevPrefs = array_diff_key($prevPrefs, array($capck => $prevPrefs[$capck]));}
                  if(!array_key_exists($capck, $prefValues) && array_key_exists($capck, $prevPrefs)){$prevPrefs[$capck]=0;}
               }
            }
            $prefValues=$prevPrefs;
         }
         if(!processDB('query',"UPDATE `_site_setup` SET `prefs`='".escapeString(serialize($prefValues))."' WHERE `name`='".$name."' LIMIT 1")){
            $alert='Sorry, unable to process your site preference changes at this time';
         }else{
            $alert='Your site preferences have been saved'; $updateOK=1;
            //update the admin log
            updateAdminLog('_site_setup',0,'Site Preferences','Updated Prefs',$recAlts); 
         }
      }
	}
   
	//get the existing site setup data
	$pRes=processDB('query',"SELECT `prefs` FROM `_site_setup` WHERE `name`='".$name."' LIMIT 1");
	if(processDB('rowCt',$pRes)>0){$pRow=processDB('assoc',$pRes);$prefs=unserialize($pRow['prefs'],['allowed_classes'=>false]);}else{$prefs=array();}
	//open the page
	$body.='<td align="center" valign="top"><div style="display:inline-block;min-width:800px;"><h1>'.$panelData['plr'].'</h1>';
	if($alert){$body.='<div class="panel'.($updateOK?'Success':'Fail').'Msg">'.$alert.'</div>';}
   if(!empty($alertOK)){$body.='<div class="panelFailMsg">'.implode('<br />',$alertOK).'</div>';}
	#setup the site preferences
	ob_start();
	?>
    <table width="100%" border="0" cellpadding="6" cellspacing="0" style="visibility:hidden;" id="prefsTable">
     	<tr>
        <td align="center" valign="top" class="bodyBold" style="padding:5px;">
        <!--begin tabs-->
		<?php 
		//generate an array of all setup tabs and their content - any of these tab sections may be added to via the custom site setup script as well
		$setupPrefs=array(); ob_start(); //there will always be a general setup 
         if(!$canadaAdmin){ 
            $googleSchema=accessData('googleStructuredData')??array();//7-23-25 NJ
            $orgSchema=!empty($googleSchema)&&array_key_exists('organization',$googleSchema)?1:0;
            ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Organization Name:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="orgTitle" id="orgTitle" value="<?php print $prefs['orgTitle']; ?>" style="width:320px;" /></td>
            </tr><?php if($orgSchema && accessData('estoreActive')){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Organization Slogan:<br /><span class="titleNote">used for search SEO</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="orgSlogan" id="orgSlogan" style="width:320px;" value="<?php print $prefs['orgSlogan']; ?>" /></td>
            </tr>
            <?php } if(empty(accessData('adminConfig','noOrgAddress'))){ //12-3-25 Inspire ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Organization Address:<br /><span 
            class="titleNote">use 3 lines: street address<br />city, state<br />zip code</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="orgAddress" id="orgAddress" style="width:320px;" rows="4"><?php print $prefs['orgAddress']; ?></textarea></td>
            </tr><?php } ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Organization Phone:<br /><span 
            class="titleNote">primary contact phone</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="orgPhone" id="orgPhone" value="<?php print $prefs['orgPhone']; ?>" style="width:320px;" /></td>
            </tr><?php if(!empty(accessData('adminConfig','hasFaxNum'))){ //7-31-25 TLC ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Organization Fax:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="orgFax" id="orgFax" value="<?php print $prefs['orgFax']; ?>" style="width:320px;" /></td>
            </tr><?php } if($orgSchema){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Organization Email:<br /><span class="titleNote">primary contact email</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="orgEmail__enc" id="orgEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['orgEmail']); ?>" /></td>
            </tr>
            <?php } if(empty(accessData('adminConfig','noOrgDesc'))){ //12-3-25 Inspire ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Organization Description:<br /><span 
            class="titleNote">if different than site description<br />used for search SEO</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="orgDesc" id="orgDesc" style="width:320px;" rows="4"><?php print $prefs['orgDesc']; ?></textarea></td>
            </tr><?php } if($orgSchema){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Org Social Media Pages:<br /><span 
            class="titleNote">one page URL per line<br />used for search SEO</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="orgSocialPages" id="orgSocialPages" style="width:320px;" rows="4"><?php print $prefs['orgSocialPages']; ?></textarea></td>
            </tr><!--<tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Org Founding Date:<br /><span 
            class="titleNote">used in Google Schema</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="orgFoundingDate" id="orgFoundingDate" value="<?php #print $prefs['orgFoundingDate']; ?>" style="width:320px;" /></td>
            </tr>-->
            <?php } ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Default Site Title:<br /><span class="titleNote">appears on browser tabs</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="siteTitle" id="siteTitle" value="<?php print $prefs['siteTitle']; ?>" style="width:320px;" /></td>
            </tr><?php if(!accessData('noFrontendCMS')){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Default Page Titles:<br /><span class="titleNote">* Metadata Editor titles<br />always replace site title</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain" class="bodyPlain"> 
            <input type="radio" name="pageTitles" id="pageTitleOpt3" value="prepend"<?php if(!$prefs['pageTitles'] || $prefs['pageTitles']=='prepend'){print ' checked';} ?> /> <label for="pageTitleOpt3">Will be prepended to the site title</label><br />
            <input type="radio" name="pageTitles" id="pageTitleOpt2" value="append"<?php if($prefs['pageTitles']=='append'){print ' checked';} ?> /> <label for="pageTitleOpt2">Will be appended to the site title</label><br />
            <input type="radio" name="pageTitles" id="pageTitleOpt1" value="replace"<?php if($prefs['pageTitles']=='replace'){print ' checked';} ?> /> <label for="pageTitleOpt1">Will replace the site title</label>
            </td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Page Titles Suffix:<br /><span class="titleNote">appended to every title<br />if not already included</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="pgTitleSuffix" id="pgTitleSuffix" value="<?php print $prefs['pgTitleSuffix']; ?>" style="width:320px;" /></td>
            </tr><?php } if(!accessData('globalMetaData')){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Site Description:<br /><span class="titleNote"><em>default</em> description<br />search engine use<br />1-2 sentences</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="description" id="description" style="width:320px;" rows="5"><?php print $prefs['description']; ?></textarea></td>
            </tr><!--<tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Site Keywords:<br /><span class="titleNote"><em>default</em> keywords<br />search engine use<br />comma separated</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="keywords" id="keywords" style="width:320px;" rows="4"><?php #print $prefs['keywords']; ?></textarea></td>
            </tr>--><?php } if(!empty(accessData('adminConfig','loginFailDeactivateCt'))){ ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Admin Lockout Email:<br /><span class="titleNote">shown on login screen<br />if user gets locked out</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="lockoutEmail__enc" id="lockoutEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['lockoutEmail']); ?>" /></td>
            </tr><?php } ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Admin Email To:<br /><span class="titleNote">default email recipient</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="adminEmail__enc" id="adminEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['adminEmail']); ?>" /></td>
            </tr><?php if(empty(accessData('adminConfig','noSenderEmail'))){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Admin Email From:<br /><span class="titleNote">default email sender</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="adminSenderEmail__enc" id="adminSenderEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['adminSenderEmail']); ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Email From Name:<br /><span class="titleNote">default email name</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="adminEmailName" id="adminEmailName" style="width:320px;" value="<?php print $prefs['adminEmailName']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Dummy Bcc Email:<br /><span class="titleNote">primary Bcc recipient</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="adminBccEmail__enc" id="adminBccEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['adminBccEmail']); ?>" /></td>
            </tr><?php } ob_start(); ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Google Tag ID:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="gaCode" id="gaCode" style="width:160px;" value="<?php print $prefs['gaCode']; ?>" /><span style="margin-left:5px;color:#990000;">(ID only)</span></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Google Tag Setup:</nobr></nobr></td>
            <td valign="top" align="left" class="bodyPlain">
            <select name="gaType">
            <option value="combined"<?php if(!$prefs['gaType'] || $prefs['gaType']=='combined'){print ' selected';} ?>>Universal Tag Manager</option>
            <option value="gtag"<?php if($prefs['gaType']=='gtag'){print ' selected';} ?>>Global Site Tag (old)</option>
            <option value="manager"<?php if($prefs['gaType']=='manager'){print ' selected';} ?>>GA Tag Manager (old)</option>
            </select>
            </td>
            </tr><?php if(accessData('googleRemarketing')){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Google Remarketing ID:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="gmCode" id="gmCode" style="width:160px;" value="<?php print $prefs['gmCode']; ?>" /><span style="margin-left:5px;color:#990000;">(ID only)</span></td>
            </tr><?php } ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Meta Pixel ID:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="fbCode" id="fbCode" style="width:160px;" value="<?php print $prefs['fbCode']; ?>" /><span style="margin-left:5px;color:#990000;">(ID only)</span></td>
            </tr><?php $pxIDs=ob_get_clean(); if(empty(accessData('GDPR'))){print $pxIDs;} ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Excluded IPs:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">ignore page hits from<br />these IP Addresses</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="noTrackIPs" id="noTrackIPs" style="width:320px;" rows="2"><?php print $prefs['noTrackIPs']; ?></textarea></td>
            </tr><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr>WWW Redirect:<br /><span class="titleNote">require or remove the<br />'www' website prefix</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="wwwPrefix" id="wwwPrefix"><?php 
				$wwwOpts=array('Remove WWW'=>'remove','Require WWW'=>'required','Accept Either'=>''); 
				foreach($wwwOpts as $nm=>$val){print '<option value="'.$val.'"'.($val==$prefs['wwwPrefix']?' selected':'').'>'.$nm.'</option>';} ?></select></td>
            </tr><?php if(!accessData('noFrontendCMS')){  
            if(accessData('structure','sslPages')){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Site-Wide SSL:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">force all pages to<br />be secure (https)</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="sitewideSSL" id="sitewideSSL1" value="no"<?php if(!$prefs['sitewideSSL'] || $prefs['sitewideSSL']=='no'){print ' checked';} ?> />
            <label for="sitewideSSL1">No </label> &nbsp; <input type="radio" name="sitewideSSL" id="sitewideSSL2" value="yes"<?php if($prefs['sitewideSSL']=='yes'){print ' checked';} ?> /> 
            <label for="sitewideSSL2">Yes</label></td>
            </tr><?php } ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Stand Alone Pages <br />Appear in Sitemap:<!--<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">force all pages to<br />be secure (https)</span>--></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="standAloneInSitemap" id="standAloneInSitemap1" value="no"<?php if(!$prefs['standAloneInSitemap'] || $prefs['standAloneInSitemap']=='no'){print ' checked';} ?> />
            <label for="standAloneInSitemap1">No </label> &nbsp; <input type="radio" name="standAloneInSitemap" id="standAloneInSitemap2" value="yes"<?php if($prefs['standAloneInSitemap']=='yes'){print ' checked';} ?> /> 
            <label for="standAloneInSitemap2">Yes</label></td>
            </tr>
            <?php if(accessData('responsiveSite')){ ?><!--<tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Header Autoscroll:<br /><span class="titleNote">autoscroll past header<br /><!--on all content pages<br />-->on mobile content pages</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="headerAutoscroll" id="headerAutoscroll1" value="no"<?php if(!$prefs['headerAutoscroll'] || $prefs['headerAutoscroll']=='no'){print ' checked';} ?> />
            <label for="headerAutoscroll1">No </label> &nbsp; <input type="radio" name="headerAutoscroll" id="headerAutoscroll2" value="yes"<?php if($prefs['headerAutoscroll']=='yes'){print ' checked';} ?> /> 
            <label for="headerAutoscroll2">Yes</label></td>
            </tr>
			   <?php } if(accessData('pageFadeOption')){ ?>
            <tr>
               <td align="right" valign="middle" class="bodyBold">Disable Page Fade:</td>
               <td align="left"  valign="middle" class="bodyPlain"><input type="radio" name="noPageFade" id="noPageFade1" value="no"<?php if(!$prefs['noPageFade'] || $prefs['noPageFade']=='no'){print ' checked';} ?> />
               <label for="noPageFade1">No </label> &nbsp; <input type="radio" name="noPageFade" id="noPageFade2" value="yes"<?php if($prefs['noPageFade']=='yes'){print ' checked';} ?> /> 
               <label for="noPageFade2">Yes</label></td>
            </tr><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr>Page Fade Speed:<br /><span class="titleNote">milliseconds, def: 300</span></nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><input type="number" name="pageFadeSpeed" id="pageFadeSpeed" style="width:80px;" value="<?php print $prefs['pageFadeSpeed']; ?>" /></td>
            </tr>
            <?php } ?><tr>
            <td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Pg Not Found Message:<br /><span class="titleNote">custom message shown when<br />a page cannot not found</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="missingMsg" id="missingMsg" style="width:320px;" rows="3"><?php print $prefs['missingMsg']; ?></textarea></td>
            </tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Page Unavailable Title:<br /><span class="titleNote">custom title shown when a<br />page is unpublished or hidden</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="unavailableMsg" id="unavailableMsg" style="width:320px;" rows="3"><?php print $prefs['unavailableMsg']; ?></textarea></td>
            </tr>
            <?php if(accessData('alertOverlayInputs')){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr><span style="color:#ff0000;">Sitewide Alert Message:</span><br /><span class="titleNote">custom alert message shown<br />immediately to all site users</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="siteAlertMsg" id="siteAlertMsg" style="width:320px;" rows="2"><?php print $prefs['siteAlertMsg']; ?></textarea></td>
            </tr><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr><span style="color:#ff0000;">Sitewide Alert Interval:</span><!--<br /><span class="titleNote">show alert every x hrs</span>--></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="siteAlertInt" id="siteAlertInt"><?php
            $aInt=array('Do Not Show Alert'=>'none','Display Continuously'=>'0','Every 1/2 Hour'=>'.5','Every Hour'=>'1','Every 2 Hours'=>'2','Every 4 Hours'=>'4','Every 8 Hours'=>'8','Every 12 Hours'=>'12','Once Per Day'=>'24','Once Per Week'=>'168');
            foreach($aInt as $aName=>$aVal){print '<option value="'.$aVal.'"'.($aVal==$prefs['siteAlertInt']?' selected':'').'>'.$aName.'</option>';}
            ?></select></td>
            </tr><?php } if(!accessData('hideGlobalOverlayPrefs') && table_exists('alert_callouts')){//5-18-22 - CAVCOM
            $alertOlTitle=accessData('globalOverlayTitle')?accessData('globalOverlayTitle'):'Alert Overlay'; ?><tr>
            <td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
			<tr>
            <td valign="middle" align="right" class="bodyBold"><nobr><?php print $alertOlTitle; ?> Interval:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="alrtDispInt" id="alrtDispInt"><?php
            $aInt=array('Do Not Show Overlay'=>'none','Display Continuously'=>'always','Once Per Day'=>'once','Once Per Week'=>'7','Every 2 Weeks'=>'14','Once Per Month'=>'30','Every 2 Months'=>'60');
            foreach($aInt as $aName=>$aVal){print '<option value="'.$aVal.'"'.($aVal==$prefs['alrtDispInt']?' selected':'').'>'.$aName.'</option>';}
            ?></select></td>
            </tr><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr><?php print $alertOlTitle; ?> Display:</nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><select name="alrtDispArea" id="alrtDispArea"><?php 
            $selOpts=array('All Pages'=>'all','Homepage Only'=>'home','Subpages Only'=>'sub'); 
            foreach($selOpts as $nm=>$val){print '<option value="'.$val.'"'.($val==$prefs['alrtDispArea']?' selected':'').'>'.$nm.'</option>';} ?></select></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr><?php print $alertOlTitle; ?> Delay:<!--<br /><span class="titleNote">seconds to wait before showing--></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="alrtDispDelay" id="alrtDispDelay" style="width:40px;" value="<?php print $prefs['alrtDispDelay']; ?>" /> <span class="titleNote">seconds (whole numbers only)</span></td>
            </tr>
			<?php } } ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php if(accessData('structure','sitePswds')){ //add sitewide password access if requested - 1-26-22 NOPAIN ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Site Password Required:<br /><span class="titleNote">site only viewable after login</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="swPswdReq" id="swPswdReq1" value="no"<?php if(!$prefs['swPswdReq'] || $prefs['swPswdReq']=='no'){print ' checked';} ?> />
            <label for="swPswdReq1">No </label> &nbsp; <input type="radio" name="swPswdReq" id="swPswdReq2" value="yes"<?php if($prefs['swPswdReq']=='yes'){print ' checked';} ?> /> 
            <label for="swPswdReq2">Yes</label></td>
            </tr>
            <?php } ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Website In Dev Mode:<br /><span class="titleNote">site only viewable by using<br /><a 
            href="http://<?php print $_SERVER['HTTP_HOST']; ?>?dev" style="font-weight:normal;font-size:10px;">http://<?php print $_SERVER['HTTP_HOST']; ?>?dev</a></span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableSiteDevMode" id="enableSiteDevMode1" value="no"<?php if(!$prefs['enableSiteDevMode'] || $prefs['enableSiteDevMode']=='no'){print ' checked';} ?> />
            <label for="enableSiteDevMode1">No </label> &nbsp; <input type="radio" name="enableSiteDevMode" id="enableSiteDevMode2" value="yes"<?php if($prefs['enableSiteDevMode']=='yes'){print ' checked';} ?> /> 
            <label for="enableSiteDevMode2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Dev Mode Redirect URL:<br /><span class="titleNote">where to send site visitors<br />when the site is unavailable</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="siteDevModeAltURL" id="siteDevModeAltURL" style="width:320px;" value="<?php print $prefs['siteDevModeAltURL']; ?>" /></td>
            </tr>
		<?php /*}*/ $setupPrefs[accessData('generalPrefsTitle')?accessData('generalPrefsTitle'):'General Setup']=ob_get_clean(); ob_start(); 
			/*//setup any API access credentials
			if(accessData('accountsSubscriptionsOffsite')){ ?>
				<tr>
                <td colspan="2"><div style="margin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;width:456px;">Mailing List API</div></td>
                </tr> <?php
				switch(accessData('accountsSubscriptionsOffsite')){
				case 'mailchimp': ?><tr>
					<td valign="top" align="right" class="bodyBold"><nobr>MailChimp API Key:<br /><span class="titleNote">for mailing list signup</span></nobr></td>
					<td valign="top" align="left" class="bodyPlain"><input type="text" name="mailchimpAPI__enc" id="mailchimpAPI__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['mailchimpAPI']); ?>" /></td>
					</tr><tr>
					<td valign="top" align="right" class="bodyBold"><nobr>MailChimp List ID:<br /><span class="titleNote">for mailing list signup</span></nobr></td>
					<td valign="top" align="left" class="bodyPlain"><input type="text" name="mailchimpListID__enc" id="mailchimpListID__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['mailchimpListID']); ?>" /></td>
					</tr><?php ; break;
			} }
			$apiCreds=ob_get_clean();
			if($apiCreds){$setupPrefs['API Keys']=$apiCreds;} //if any API inputs were generated, show them 
			ob_start();*/
			//setup images tab - there will ALWAYS be at LEAST the image quality defaults in this tab ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Default Image Quality:<br /><span class="titleNote">for auto-resized images</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="defImgQuality" id="defImgQuality"><?php for($i=10;$i<=100;$i+=5){print '<option value="'.$i.'"'.($i==$prefs['defImgQuality']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr>
			<tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Default Image Size:<br /><span class="titleNote">for HTML editor images</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="defImgSize" id="defImgSize"><?php 
				$imgSizeOps=array('Small'=>4,'Medium'=>3,'Large'=>2,'Original Size'=>1); foreach($imgSizeOps as $nm=>$val){print '<option value="'.$val.'"'.($val==$prefs['defImgSize']?' selected':'').'>'.$nm.'</option>';} ?></select></td>
            </tr>
            <?php if(isset($_SESSION['mediaDef']['webpQuality'])){ ?>
            <tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Force WebP Output:<br /><span class="titleNote">all system resized images <br />automatically use .webp</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="webpForce" id="webpForce1" value="no"<?php if(!$prefs['webpForce'] || $prefs['webpForce']=='no'){print ' checked';} ?> />
               <label for="webpForce1">No </label> &nbsp; <input type="radio" name="webpForce" id="webpForce2" value="yes"<?php if($prefs['webpForce']=='yes'){print ' checked';} ?> />
               <label for="webpForce2">Yes</label></td>
            </tr>
            <tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Auto WebP Conversion:<br /><span class="titleNote">re-optimize images to .webp</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><input type="radio" name="webpAutoConvert" id="webpAutoConvert1" value="no"<?php if(!$prefs['webpAutoConvert'] || $prefs['webpAutoConvert']=='no'){print ' checked';} ?> />
                <label for="webpAutoConvert1">No </label> &nbsp; <input type="radio" name="webpAutoConvert" id="webpAutoConvert2" value="yes"<?php if($prefs['webpAutoConvert']=='yes'){print ' checked';} ?> />
                <label for="webpAutoConvert2">Yes</label></td>
            </tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>WebP Image Quality:<br /><span class="titleNote">for auto-converted images</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="defWebpQuality" id="defWebpQuality"><?php for($i=10;$i<=100;$i+=5){print '<option value="'.$i.'"'.($i==$prefs['defWebpQuality']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr>
            <?php } ?>
            <?php if($_SESSION['sitePanels']['_media_uploads']){ ?>
            <!--<tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Video Playback Size:<br /><span class="titleNote">for uploaded video overlays</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="defVidSize" id="defVidSize"><?php 
				$vidSizeOps=array('Small'=>'sm','Medium'=>'md','Large'=>'lg','Extra Large'=>'xl'); //add a "full screen" option here too
				foreach($vidSizeOps as $nm=>$val){print '<option value="'.$val.'"'.($val==$prefs['defVidSize']?' selected':'').'>'.$nm.'</option>';} ?></select></td>
            </tr>
            <?php } ?>
			<?php if(($_SESSION['forcePrefs']['carousel'] || table_exists('carousel')) && !$_SESSION['forcePrefs']['hideCarousel']){ ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Enable Carousel:<br /><span class="titleNote">control carousel display</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableCarousel" id="enableCarousel1" value="no"<?php if(!$prefs['enableCarousel'] || $prefs['enableCarousel']=='no'){print ' checked';} ?> />
                <label for="enableCarousel1">No </label> &nbsp; <input type="radio" name="enableCarousel" id="enableCarousel2" value="yes"<?php if($prefs['enableCarousel']=='yes'){print ' checked';} ?> />
                <label for="enableCarousel2">Yes</label></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Carousel Anim Speed:<br /><span class="titleNote">1/10 second increments</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><select name="carouselSpeed" id="carouselSpeed"><?php for($i=1;$i<=20;$i++){print '<option value="'.$i.'"'.($i==$prefs['carouselSpeed']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Carousel Slide Move:<br /><span class="titleNote">slide moves per click</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><select name="carouselMove" id="carouselMove"><?php 
					#for($i=1;$i<=5;$i++){print '<option value="'.$i.'"'.($i==$prefs['carouselMove']?' selected':'').'>'.$i.'</option>';} 
					print '<option value="one"'.($prefs['carouselMove']=='one'?' selected':'').'>One Single Slide</option>';
					print '<option value="all"'.($prefs['carouselMove']=='all'?' selected':'').'>All Visible Slides</option>';
				?></select></td>
            </tr><!--<tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Show Item Title:<br /><span class="titleNote">carousel image only<br />or image and title</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><input type="radio" name="carouselTitle" id="carouselTitle1" value="no"<?php #if(!$prefs['carouselTitle'] || $prefs['carouselTitle']=='no'){print ' checked';} ?> />
                <label for="carouselTitle1">No </label> &nbsp; <input type="radio" name="carouselTitle" id="carouselTitle2" value="yes"<?php #if($prefs['carouselTitle']=='yes'){print ' checked';} ?> /> 
                <label for="carouselTitle2">Yes</label></td>
            </tr>--><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Carousel Always Full:<br /><span class="titleNote">repeat visible thumbnails<br />if needed to fill carousel</span></nobr></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><input type="radio" name="carouselFill" id="carouselFill1" value="no"<?php if(!$prefs['carouselFill'] || $prefs['carouselFill']=='no'){print ' checked';} ?> />
                <label for="carouselFill1">No </label> &nbsp; <input type="radio" name="carouselFill" id="carouselFill2" value="yes"<?php if($prefs['carouselFill']=='yes'){print ' checked';} ?> /> 
                <label for="carouselFill2">Yes</label></td>
            </tr>
       	<?php } if(!$_SESSION['forcePrefs']['noSlideshowOpts']){ //hide all slideshow options if requested
				if($_SESSION['forcePrefs']['callouts'] || table_exists('_gallery_uploads') || table_exists('home_images') || table_exists('home_callouts') || table_exists('callout_images') || table_exists('callouts')){
			$slideshowsOpts=1; ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Slideshow Pause:<br /><span class="titleNote">number of seconds to<br />display <?php
            print table_exists('_gallery_uploads')?'gallery':'callout'; ?> images</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="galleryPause" id="galleryPause"><?php for($i=1;$i<=20;$i++){print '<option value="'.$i.'"'.($i==$prefs['galleryPause']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Slide Transition Speed:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">1/10 second increments<br />for non-overlay galleries</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="galleryDissolve" id="galleryDissolve"><?php for($i=1;$i<=20;$i++){print '<option value="'.$i.'"'.($i==$prefs['galleryDissolve']?' selected':'').'>'.$i.'</option>';} ?></select></td>
       	 	</tr>
            <?php if($_SESSION['forcePrefs']['callouts'] || (table_exists('_gallery_uploads') && accessData('onPageGalleries'))){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Slideshow Autoplay:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">for non-overlay galleries</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="galleryAutoplay" id="galleryAutoplay1" value="no"<?php if(!$prefs['galleryAutoplay'] || $prefs['galleryAutoplay']=='no'){print ' checked';} ?> />
            <label for="galleryAutoplay1">No </label> &nbsp; <input type="radio" name="galleryAutoplay" id="galleryAutoplay2" value="yes"<?php if($prefs['galleryAutoplay']=='yes'){print ' checked';} ?> /> 
            <label for="galleryAutoplay2">Yes</label></td>
        	</tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Play/Pause Controls:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">for non-overlay galleries</span></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="galleryControls" id="galleryControls1" value="no"<?php if(!$prefs['galleryControls'] || $prefs['galleryControls']=='no'){print ' checked';} ?> />
            <label for="galleryControls1">No </label> &nbsp; <input type="radio" name="galleryControls" id="galleryControls2" value="yes"<?php if($prefs['galleryControls']=='yes'){print ' checked';} ?> /> 
            <label for="galleryControls2">Yes</label></td>
        	</tr>
            <?php }}  if($_SESSION['forcePrefs']['callouts'] || table_exists('home_images') || table_exists('home_callouts') || table_exists('callout_images') || table_exists('callouts')){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Callout Slides Loop:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">for hero callouts</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="galleryLoop" id="galleryLoop1" value="no"<?php if(!$prefs['galleryLoop'] || $prefs['galleryLoop']=='no'){print ' checked';} ?> />
            <label for="galleryLoop1">No </label> &nbsp; <input type="radio" name="galleryLoop" id="galleryLoop2" value="yes"<?php if($prefs['galleryLoop']=='yes'){print ' checked';} ?> /> 
            <label for="galleryLoop2">Yes</label></td>
        	</tr>
		<?php }} $setupPrefs['Media']=ob_get_clean(); 
        //check for ticker prefs
		if(!$_SESSION['forcePrefs']['noTicker'] && ($_SESSION['forcePrefs']['ticker'] || $_SESSION['sitePanels']['ticker'] || $_SESSION['sitePanels']['news']['ticker'])){ ob_start(); //ticker options ?>
            <tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Ticker Pause:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">number of seconds to<br />display ticker items</span></nobr></td>
                <td valign="top" align="left"><select name="tickerPause" id="tickerPause"><option value=""<?php if($prefs['tickerPause']==""){print ' selected'; } ?>>No Autoplay</option><?php 
				for($i=1;$i<=20;$i++){print '<option value="'.$i.'"'.($i==$prefs['tickerPause']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Ticker Transition:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">1/10 second increments</span></nobr></td>
                <td valign="top" align="left"><select name="tickerTransition" id="tickerTransition"><?php for($i=1;$i<=20;$i++){print '<option value="'.$i.'"'.($i==$prefs['tickerTransition']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><?php if(!$_SESSION['forcePrefs']['basicTickerOpts'] && accessData('disableAdvancedSetup')!=1){ ?><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Animation Direction<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">ticker item movement<br />(when applicable)</span></nobr></td>
                <td valign="top" align="left"><select name="tickerAnimDir" id="tickerAnimDir"><?php 
                $tOpts=array('No Animation'=>'none','Top Down'=>'top','Bottom Up'=>'bottom','Left to Right'=>'left','Right to Left'=>'right');
                foreach($tOpts as $tNm=>$tOpt){print '<option value="'.$tOpt.'"'.($tOpt==$prefs['tickerAnimDir']?' selected':'').'>'.$tNm.'</option>';} 
                ?></select></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Animation Distance:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">movement in pixels</span></nobr></td>
                <td valign="top" align="left"><select name="tickerAnimMove" id="tickerAnimMove"><?php for($i=1;$i<=20;$i++){print '<option value="'.$i.'"'.($i==$prefs['tickerAnimMove']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Max Ticker Items:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">only allow X number of<br />item records in the ticker</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><select name="tickerMaxCt" id="tickerMaxCt"><option value=""<?php if($prefs['tickerMaxCt']==""){print ' selected'; } ?>>No Max</option><?php 
				for($i=1;$i<=30;$i++){print '<option value="'.$i.'"'.($i==$prefs['tickerMaxCt']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Item Display Count:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">show X number of items<br />per ticker group rotation</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><select name="tickerDispCt" id="tickerDispCt"><?php for($i=1;$i<=5;$i++){print '<option value="'.$i.'"'.($i==$prefs['tickerDispCt']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Item Word Count:<br /><span class="titleNote">show X words per item</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="tickerMaxWords" id="tickerMaxWords" style="width:40px;" value="<?php print $prefs['tickerMaxWords']; ?>" /></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Show Item Date:<br /><span class="titleNote">display item post date<br />(when applicable)</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><input type="radio" name="tickerShowDate" id="tickerShowDate1" value="no"<?php if(!$prefs['tickerShowDate'] || $prefs['tickerShowDate']=='no'){print ' checked';} ?> />
                <label for="tickerShowDate1">No </label> &nbsp; <input type="radio" name="tickerShowDate" id="tickerShowDate2" value="yes"<?php if($prefs['tickerShowDate']=='yes'){print ' checked';} ?> /> 
                <label for="tickerShowDate2">Yes</label></td>
            </tr><tr>
                <td valign="top" align="right" class="bodyBold"><nobr>Show Item Image:<br /><span class="titleNote">(when applicable)</span></nobr></td>
                <td valign="top" align="left" class="bodyPlain"><input type="radio" name="tickerShowImg" id="tickerShowImg1" value="no"<?php if(!$prefs['tickerShowImg'] || $prefs['tickerShowImg']=='no'){print ' checked';} ?> />
                <label for="tickerShowImg1">No </label> &nbsp; <input type="radio" name="tickerShowImg" id="tickerShowImg2" value="yes"<?php if($prefs['tickerShowImg']=='yes'){print ' checked';} ?> /> 
                <label for="tickerShowImg2">Yes</label></td>
            </tr><tr>
                <td valign="middle" align="right" class="bodyBold"><nobr>Order By:<br /><span class="titleNote">(when applicable)</span></nobr></td>
                <td valign="middle" align="left" class="bodyPlain"><select name="tickerOrderCol" id="tickerOrderCol"><?php 
				$tOrgOpts=array('Publish Date'=>'date','Display Order'=>'dispOrder+0','Random'=>'RAND()');
				foreach($tOrgOpts as $tk => $tv){print '<option value="'.$tv.'"'.($tv==$prefs['tickerOrderCol']?' selected':'').'>'.$tk.'</option>';} ?></select></td>
            </tr><tr>
                <td valign="middle" align="right" class="bodyBold"><nobr>Order Direction:<br /><span class="titleNote">(when applicable)</span></nobr></td>
                <td valign="middle" align="left" class="bodyPlain"><select name="tickerOrderDir" id="tickerOrderDir"><?php 
				$tOrgOpts=array('Descending'=>'DESC','Ascending'=>'ASC');
				foreach($tOrgOpts as $tk => $tv){print '<option value="'.$tv.'"'.($tv==$prefs['tickerOrderDir']?' selected':'').'>'.$tk.'</option>';} ?></select></td>
            </tr>
		<?php } $setupPrefs['Ticker']=ob_get_clean(); } 
		//check for shared thread prefs
        if((table_exists('blog') || $_SESSION['forcePrefs']['blog'] || table_exists('events') || table_exists('news') || table_exists('calendar') || table_exists('podcast') || table_exists('_estore_items') || 
		(table_exists('enewsletters') && accessData('newsletterShowOnsite'))) && accessData('disableAdvancedSetup')!=1 && accessData('disableThreadSetup')!=1){ ob_start();
			//NOTE THAT ONLY THESE FIRST TWO OPTIONS PERTAIN TO ESTORE ITEMS, IF THE OTHER TABLE TYPES ARE NOT PRESENT, ONLY SHOW THESE TWO FOR THE STORE ?>
            <!--<tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Enable Sharing Links:<br /><span class="titleNote">allow content sharing<br />via social network links</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableShare" id="enableShare1" value="no"<?php if(!$prefs['enableShare'] || $prefs['enableShare']=='no'){print ' checked';} ?> />
            <label for="enableShare1">No </label> &nbsp; <input type="radio" name="enableShare" id="enableShare2" value="yes"<?php if($prefs['enableShare']=='yes'){print ' checked';} ?> /> 
             <label for="enableShare2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Enable Pinterest Links:<br /><span class="titleNote">make all thread images<br />pinnable on mouseover</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableImagePins" id="enableImagePins1" value="no"<?php if(!$prefs['enableImagePins'] || $prefs['enableImagePins']=='no'){print ' checked';} ?> />
            <label for="enableImagePins1">No </label> &nbsp; <input type="radio" name="enableImagePins" id="enableImagePins2" value="yes"<?php if($prefs['enableImagePins']=='yes'){print ' checked';} ?> /> 
             <label for="enableImagePins2">Yes</label></td>
            </tr>
        <?php if((table_exists('blog') || $_SESSION['forcePrefs']['blog'] || table_exists('news')) && accessData('disableAdvancedSetup')!=1 && accessData('disableSavePDF')!=1){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Enable Save as PDF:<br /><span class="titleNote">allow saving records as<br />downloadable PDF files</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enablePDFsave" id="enablePDFsave1" value="no"<?php if(!$prefs['enablePDFsave'] || $prefs['enablePDFsave']=='no'){print ' checked';} ?> />
            <label for="enablePDFsave1">No </label> &nbsp; <input type="radio" name="enablePDFsave" id="enablePDFsave2" value="yes"<?php if($prefs['enablePDFsave']=='yes'){print ' checked';} ?> /> 
             <label for="enablePDFsave2">Yes</label></td>
            </tr>
        <?php } if((table_exists('blog') || $_SESSION['forcePrefs']['blog'] || table_exists('events') || table_exists('news') || table_exists('calendar') || table_exists('podcast') || 
		(table_exists('enewsletters') && accessData('newsletterShowOnsite'))) && accessData('disableAdvancedSetup')!=1 && accessData('disableThreadSetup')!=1){ ?>
            <?php if(!$_SESSION['forcePrefs']['noDirectLinkOpts']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Direct Links:<br /><span class="titleNote">show post permalinks<br />for direct record access</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="permalinkBtn" id="permalinkBtn1" value="no"<?php if(!$prefs['permalinkBtn'] || $prefs['permalinkBtn']=='no'){print ' checked';} ?> />
            <label for="permalinkBtn1">No </label> &nbsp; <input type="radio" name="permalinkBtn" id="permalinkBtn2" value="yes"<?php if($prefs['permalinkBtn']=='yes'){print ' checked';} ?> /> 
            <label for="permalinkBtn2">Yes</label></td>
            </tr><?php } if(!$_SESSION['forcePrefs']['noRssOpts']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Enable RSS Feeds:<br /><span class="titleNote">allow users to subscribe<br />to content via RSS</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableRSS" id="enableRSS1" value="no"<?php if(!$prefs['enableRSS'] || $prefs['enableRSS']=='no'){print ' checked';} ?> />
            <label for="enableRSS1">No </label> &nbsp; <input type="radio" name="enableRSS" id="enableRSS2" value="yes"<?php if($prefs['enableRSS']=='yes'){print ' checked';} ?> /> 
            <label for="enableRSS2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>RSS Feed Title Prefix:<br /><span class="titleNote">title prefix for all RSS feeds<br />page title will be appended</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="rssTitle" id="rssTitle" style="width:280px;" value="<?php print $prefs['rssTitle']; ?>" /></td>
            </tr><?php } if(!$_SESSION['forcePrefs']['noEntriesPerPageOpts']) { ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show X Entries Per Page:<br /><span class="titleNote">maximum number of posts or<br />news items to show per page</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="showRows" id="showRows"><?php for($i=1;$i<=50;$i++){print '<option value="'.$i.'"'.($i==$prefs['showRows']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><?php }if(!$_SESSION['forcePrefs']['noWordsPerEntryOpts']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show X Words Per Entry:<br /><span class="titleNote">max words shown in list view<br />leave blank to show all</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="postMaxWords" id="postMaxWords" style="width:40px;" value="<?php print $prefs['postMaxWords']; ?>" /></td>
            </tr><?php }
		} $setupPrefs['Threads'].=ob_get_clean(); } 
        //check for crawler customizations - 6-2-26 NJ
        if(!empty(accessData('crawlerCustomize'))){ ob_start(); ?>
         <tr>
         <td valign="top" align="right" class="bodyBold"><nobr>Additional robots.txt&nbsp;<br />Crawler Content:</nobr></td>
         <td valign="top" align="left" class="bodyPlain"><textarea name="robotsTxt__html" id="robotsTxt__html"  style="width:320px;" rows="8"><?php print $prefs['robotsTxt']; ?></textarea></td>
         </tr><tr>
            <td valign="top" align="right" class="bodyBold" style="color:#990000;"><nobr>Overwrite robots.txt&nbsp;<br />Default Content:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="robotsOverwrite" id="robotsOverwrite1" value="no"<?php if(!$prefs['robotsOverwrite'] || $prefs['robotsOverwrite']=='no'){print ' checked';} ?> />
            <label for="robotsOverwrite1">No </label> &nbsp; <input type="radio" name="robotsOverwrite" id="robotsOverwrite2" value="yes"<?php if($prefs['robotsOverwrite']=='yes'){print ' checked';} ?> /> 
            <label for="robotsOverwrite2">Yes</label></td>
         </tr><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
         <tr>
         <td valign="top" align="right" class="bodyBold"><nobr>Additional sitemap.xml&nbsp;<br />Crawler Content:</nobr></td>
         <td valign="top" align="left" class="bodyPlain"><textarea name="sitemapTxt__html" id="sitemapTxt__html"  style="width:320px;" rows="8"><?php print $prefs['sitemapTxt']; ?></textarea></td>
         </tr><tr>
            <td valign="top" align="right" class="bodyBold" style="color:#990000;"><nobr>Overwrite sitemap.xml&nbsp;<br />Default Content:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="sitemapOverwrite" id="sitemapOverwrite1" value="no"<?php if(!$prefs['sitemapOverwrite'] || $prefs['sitemapOverwrite']=='no'){print ' checked';} ?> />
            <label for="sitemapOverwrite1">No </label> &nbsp; <input type="radio" name="sitemapOverwrite" id="sitemapOverwrite2" value="yes"<?php if($prefs['sitemapOverwrite']=='yes'){print ' checked';} ?> /> 
            <label for="sitemapOverwrite2">Yes</label></td>
         </tr><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
         <tr>
         <td valign="top" align="right" class="bodyBold"><nobr>Complete llms.txt&nbsp;<br />Crawler Content:<br /><span class="titleNote">(no default llms.txt)</span></nobr></td>
         <td valign="top" align="left" class="bodyPlain"><textarea name="llmsTxt__html" id="llmsTxt__html"  style="width:320px;" rows="12"><?php print $prefs['llmsTxt']; ?></textarea></td>
         </tr>

        <?php $setupPrefs['Crawlers'].=ob_get_clean(); }
        //check for blog prefs
        if((table_exists('blog') || $_SESSION['forcePrefs']['blog']) && accessData('disableAdvancedSetup')!=1 && accessData('disableThreadSetup')!=1 && !$_SESSION['sitePanels']['blog']['noBlogPrefs'] && !$_SESSION['forcePrefs']['noBlogPrefs']){ ob_start(); 
			//get alternate blog preferences title if available - on some sites the blog may be called 'News'
			$blogPrefTitle=$_SESSION['forcePrefs']['blog']?ucwords($_SESSION['forcePrefs']['blog']):'Blog'; ob_start(); //start first set of blog controls 
            $blogTable=$_SESSION['forcePrefs']['blogTable']?$_SESSION['forcePrefs']['blogTable']:'blog'; #error_log('blogTable: '.$blogTable);
			if($_SESSION['sitePanels'][$blogTable]['showRecentPosts']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Recent Posts:<br /><span class="titleNote">number of recent posts<br />to show in <?php print strtolower($blogPrefTitle); ?> sidebar</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="blogRecentPosts" id="blogRecentPosts"><?php for($i=0;$i<=10;$i++){print '<option value="'.$i.'"'.($i==$prefs['blogRecentPosts']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><?php } if($_SESSION['sitePanels'][$blogTable]['showRelatedPosts']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Related Posts:<br /><span class="titleNote">number of related posts<br /> to show on post sidebar</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="blogRelatedPosts" id="blogRelatedPosts"><?php for($i=0;$i<=10;$i++){print '<option value="'.$i.'"'.($i==$prefs['blogRelatedPosts']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><?php } if(!$_SESSION['sitePanels'][$blogTable]['noAuthors']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Contributors:<br /><span class="titleNote">allows filtering by author</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableBlogAuthors" id="enableBlogAuthors1" value="no"<?php if(!$prefs['enableBlogAuthors'] || $prefs['enableBlogAuthors']=='no'){print ' checked';} ?> />
            <label for="enableBlogAuthors1">No </label> &nbsp; <input type="radio" name="enableBlogAuthors" id="enableBlogAuthors2" value="yes"<?php if($prefs['enableBlogAuthors']=='yes'){print ' checked';} ?> /> 
            <label for="enableBlogAuthors2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Post Authors:<br /><span class="titleNote">display post author name</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="showBlogPostAuthor" id="showBlogPostAuthor1" value="no"<?php if(!$prefs['showBlogPostAuthor'] || $prefs['showBlogPostAuthor']=='no'){print ' checked';} ?> />
            <label for="showBlogPostAuthor1">No </label> &nbsp; <input type="radio" name="showBlogPostAuthor" id="showBlogPostAuthor2" value="yes"<?php if($prefs['showBlogPostAuthor']=='yes'){print ' checked';} ?> /> 
            <label for="showBlogPostAuthor2">Yes</label></td>
            </tr><?php } if(!$_SESSION['sitePanels'][$blogTable]['noDate']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Hide Post Dates:<br /><span class="titleNote">hidden on front-end pages</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="hideBlogPostDates" id="hideBlogPostDates1" value="no"<?php if(!$prefs['hideBlogPostDates'] || $prefs['hideBlogPostDates']=='no'){print ' checked';} ?> />
            <label for="hideBlogPostDates1">No </label> &nbsp; <input type="radio" name="hideBlogPostDates" id="hideBlogPostDates2" value="yes"<?php if($prefs['hideBlogPostDates']=='yes'){print ' checked';} ?> /> 
            <label for="hideBlogPostDates2">Yes</label></td>
            </tr><?php } if(!$_SESSION['sitePanels'][$blogTable]['noCategories']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Post Categories:<br /><span class="titleNote">allows filtering by category</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableBlogCats" id="enableBlogCats1" value="no"<?php if(!$prefs['enableBlogCats'] || $prefs['enableBlogCats']=='no'){print ' checked';} ?> />
            <label for="enableBlogCats1">No </label> &nbsp; <input type="radio" name="enableBlogCats" id="enableBlogCats2" value="yes"<?php if($prefs['enableBlogCats']=='yes'){print ' checked';} ?> /> 
            <label for="enableBlogCats2">Yes</label></td>
            </tr><?php } if(!$_SESSION['sitePanels'][$blogTable]['noTags']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Content Tags:<br /><span class="titleNote">allows filtering by tag</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableBlogTags" id="enableBlogTags1" value="no"<?php if(!$prefs['enableBlogTags'] || $prefs['enableBlogTags']=='no'){print ' checked';} ?> />
            <label for="enableBlogTags1">No </label> &nbsp; <input type="radio" name="enableBlogTags" id="enableBlogTags2" value="yes"<?php if($prefs['enableBlogTags']=='yes'){print ' checked';} ?> /> 
            <label for="enableBlogTags2">Yes</label></td>
            </tr><?php if($_SESSION['sitePanels'][$blogTable]['tagMultiSelect']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Tag Multi-Select Type:<br /><span class="titleNote">multi-tag search handling</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="tagMultiSelectType" id="tagMultiSelectType"><?php 
				print '<option value="exclusive"'.('exclusive'==$prefs['tagMultiSelectType']?' selected':'').'>Exclusive - fewer results</option>';
				print '<option value="inclusive"'.('inclusive'==$prefs['tagMultiSelectType']?' selected':'').'>Inclusive - more results</option>';
			?></select></td>
            <!--<td valign="top" align="left" class="bodyPlain"><input type="radio" name="tagMultiSelectType" id="tagMultiSelectType1" value="no"<?php if(!$prefs['tagMultiSelectType'] || $prefs['tagMultiSelectType']=='exclusive'){print ' checked';} ?> />
            <label for="tagMultiSelectType1">Exclusive </label> &nbsp; <input type="radio" name="tagMultiSelectType" id="tagMultiSelectType2" value="yes"<?php if($prefs['tagMultiSelectType']=='inclusive'){print ' checked';} ?> /> 
            <label for="tagMultiSelectType2">Inclusive</label></td>-->
            </tr><?php } } if(!$_SESSION['sitePanels'][$blogTable]['noMonthSelect']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Month Select:<br /><span class="titleNote">allows filtering by month</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableBlogMonths" id="enableBlogMonths1" value="no"<?php if(!$prefs['enableBlogMonths'] || $prefs['enableBlogMonths']=='no'){print ' checked';} ?> />
            <label for="enableBlogMonths1">No </label> &nbsp; <input type="radio" name="enableBlogMonths" id="enableBlogMonths2" value="yes"<?php if($prefs['enableBlogMonths']=='yes'){print ' checked';} ?> /> 
            <label for="enableBlogMonths2">Yes</label></td>
            </tr><?php } 
			//only add a control divider if more than ONE blog control was already created for this section
			$blogTmp=ob_get_clean(); print $blogTmp; if($blogTmp && count(explode('<tr>',$blogTmp))>2){ ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><?php } ?>
           	<?php ob_start(); //start a new set of blog controls
			if(!$_SESSION['sitePanels'][$blogTable]['noFeatured']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show Featured Sidebar:<br /><span class="titleNote">display featured post<br />titles in <?php print strtolower($blogPrefTitle); ?> sidebar</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="showBlogFeatured" id="showBlogFeatured1" value="no"<?php if(!$prefs['showBlogFeatured'] || $prefs['showBlogFeatured']=='no'){print ' checked';} ?> />
            <label for="showBlogFeatured1">No </label> &nbsp; <input type="radio" name="showBlogFeatured" id="showBlogFeatured2" value="yes"<?php if($prefs['showBlogFeatured']=='yes'){print ' checked';} ?> /> 
            <label for="showBlogFeatured2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Mark Featured Posts:<br /><span class="titleNote">allow marking posts<br />as featured in the admin</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableBlogFeatured" id="enableBlogFeatured1" value="no"<?php if(!$prefs['enableBlogFeatured'] || $prefs['enableBlogFeatured']=='no'){print ' checked';} ?> />
            <label for="enableBlogFeatured1">No </label> &nbsp; <input type="radio" name="enableBlogFeatured" id="enableBlogFeatured2" value="yes"<?php if($prefs['enableBlogFeatured']=='yes'){print ' checked';} ?> /> 
            <label for="enableBlogFeatured2">Yes</label></td>
            </tr><?php } if($_SESSION['sitePanels'][$blogTable]['sticky']){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Sticky Featured Posts:<br /><span class="titleNote">all featured posts appear<br />before any other posts</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="blogFeaturedSticky" id="blogFeaturedSticky1" value="no"<?php if(!$prefs['blogFeaturedSticky'] || $prefs['blogFeaturedSticky']=='no'){print ' checked';} ?> />
            <label for="blogFeaturedSticky1">No </label> &nbsp; <input type="radio" name="blogFeaturedSticky" id="blogFeaturedSticky2" value="yes"<?php if($prefs['blogFeaturedSticky']=='yes'){print ' checked';} ?> /> 
            <label for="blogFeaturedSticky2">Yes</label></td>
            </tr><?php } if(is_array(accessData('trackPageVisits')) && in_array('blog',accessData('trackPageVisits')) && $_SESSION['sitePanels'][$blogTable]['threadOps']['showHitCount']){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Min Hit Count Display:<br /><span class="titleNote">leave blank to show all</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="minHitDisp" id="minHitDisp" style="width:40px;" value="<?php print $prefs['minHitDisp']; ?>" /></td>
            </tr>
            <?php } 
			//only add a control divider of some blog controls were created for this section
			$blogTmp=ob_get_clean(); print $blogTmp; if($blogTmp){ ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><?php } ?>
            <?php  ob_start(); //start a new set of blog controls
            if(!$_SESSION['forcePrefs']['noRssOpts'] && !$_SESSION['sitePanels'][$blogTable]['threadOps']['noRSS']){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show RSS Subscribe:<br /><span class="titleNote">include RSS subscribe<br />button in <?php print strtolower($blogPrefTitle); ?> sidebar</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="showRssSubBtn" id="showRssSubBtn1" value="no"<?php if(!$prefs['showRssSubBtn'] || $prefs['showRssSubBtn']=='no'){print ' checked';} ?> />
            <label for="showRssSubBtn1">No </label> &nbsp; <input type="radio" name="showRssSubBtn" id="showRssSubBtn2" value="yes"<?php if($prefs['showRssSubBtn']=='yes'){print ' checked';} ?> /> 
            <label for="showRssSubBtn2">Yes</label></td>
            </tr><?php } 
			if(($_SESSION['sitePanels']['_usracts']['subscriptionOpts']['blog'] || $_SESSION['sitePanels']['_usracts']['subscriptionOpts']['news']) && !@$_SESSION['sitePanels']['_usracts']['hideSubscriptionPrefs'] && !$_SESSION['forcePrefs']['noEmailSubOpts']){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Enable Email Subscribe:<br /><span class="titleNote">allow visitors to subscribe to<br />receive new posts via email</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableEmailSub" id="enableEmailSub1" value="no"<?php if(!$prefs['enableEmailSub'] || $prefs['enableEmailSub']=='no'){print ' checked';} ?> />
            <label for="enableEmailSub1">No </label> &nbsp; <input type="radio" name="enableEmailSub" id="enableEmailSub2" value="yes"<?php if($prefs['enableEmailSub']=='yes'){print ' checked';} ?> /> 
            <label for="enableEmailSub2">Yes</label></td>
            </tr>
			<tr>
            <td valign="top" align="right" class="bodyBold"><nobr><?php print $blogPrefTitle; ?> Post Email CC:<br /><span class="titleNote">address(es) to be copied<br />on all <?php print strtolower($blogPrefTitle); ?> post emails<br />one address per line</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="postAutoCC__enc" id="postAutoCC__enc" style="width:300px;" rows="3"><?php print decryptData(accessData('encstr'),$prefs['postAutoCC']); ?></textarea></td>
            </tr>
            <?php } 
			//only add a control divider of some blog controls were created for this section
            $blogTmp=ob_get_clean(); print $blogTmp; if($blogTmp){ ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><?php }
            if($_SESSION['sitePanels'][$blogTable] && !$_SESSION['sitePanels'][$blogTable]['threadOps']['noComments']){ ?>
            <?php if(accessData('disqusActive')){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Disqus User Account:<br /><span class="titleNote">connects <?php print strtolower($blogPrefTitle); ?> to Disqus<br />social comment system</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="disqusUser__enc" id="disqusUser__enc" style="width:300px;" value="<?php print decryptData(accessData('encstr'),$prefs['disqusUser']); ?>" /></td>
            </tr><?php }elseif(accessData('fbCommentsActive')){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Facebook App ID:<br /><span class="titleNote">connects <?php print strtolower($blogPrefTitle); ?> to Facebook<br />social comment system</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="facebookAppID" id="facebookAppID" style="width:300px;" value="<?php print $prefs['facebookAppID']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Facebook Admin IDs:<br /><span class="titleNote">comma separate admin IDs</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="fbAppAdminIDs" id="fbAppAdminIDs" style="width:300px;" value="<?php print $prefs['fbAppAdminIDs']; ?>" /></td>
            </tr>
			<?php }else{ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr><?php print $blogPrefTitle; ?> Admin Name:<br /><span class="titleNote">default <?php print strtolower($blogPrefTitle); ?> comment<br />response name</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="blogAdminName" id="blogAdminName" style="width:300px;" value="<?php print $prefs['blogAdminName']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr><?php print $blogPrefTitle; ?> Admin Email:<br /><span class="titleNote">default <?php print strtolower($blogPrefTitle); ?> comment<br />submission recipient</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="blogEmail__enc" id="blogEmail__enc" style="width:300px;" value="<?php print decryptData(accessData('encstr'),$prefs['blogEmail']); ?>" /></td>
            </tr><?php } ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Enable Comments:<br /><span class="titleNote">allow <?php print strtolower($blogPrefTitle); ?> visitors<br />to leave comments</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="enableComments" id="enableComments1" value="no"<?php if(!$prefs['enableComments'] || $prefs['enableComments']=='no'){print ' checked';} ?> />
            <label for="enableComments1">No </label> &nbsp; <input type="radio" name="enableComments" id="enableComments2" value="yes"<?php if($prefs['enableComments']=='yes'){print ' checked';} ?> /> 
            <label for="enableComments2">Yes</label></td>
            </tr><?php if(!accessData('disqusActive')&&!accessData('fbCommentsActive')){ ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Validate Comments:<br /><span class="titleNote">require live user visual<br />confirmation to submit</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="validateComments" id="validateComments1" value="no"<?php if(!$prefs['validateComments'] || $prefs['validateComments']=='no'){print ' checked';} ?> />
            <label for="validateComments1">No </label> &nbsp; <input type="radio" name="validateComments" id="validateComments2" value="yes"<?php if($prefs['validateComments']=='yes'){print ' checked';} ?> /> 
            <label for="validateComments2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Toggle Comments:<br /><span class="titleNote">add show/hide button<br />for comment thread</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="toggleComments" id="toggleComments1" value="no"<?php if(!$prefs['toggleComments'] || $prefs['toggleComments']=='no'){print ' checked';} ?> />
            <label for="toggleComments1">No </label> &nbsp; <input type="radio" name="toggleComments" id="toggleComments2" value="yes"<?php if($prefs['toggleComments']=='yes'){print ' checked';} ?> /> 
            <label for="toggleComments2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Auto Approve&nbsp;<br />New Comments:<br /><span class="titleNote">new comments will<br />appear immediately</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="commentAutoApprove" id="commentAutoApprove1" value="no"<?php if(!$prefs['commentAutoApprove'] || $prefs['commentAutoApprove']=='no'){print ' checked';} ?> />
            <label for="commentAutoApprove1">No </label> &nbsp; <input type="radio" name="commentAutoApprove" id="commentAutoApprove2" value="yes"<?php if($prefs['commentAutoApprove']=='yes'){print ' checked';} ?> /> 
            <label for="commentAutoApprove2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Comments Display:<br /><span class="titleNote">default number of<br />comments to show</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="showCommentRows" id="showCommentRows"><?php print '<option value="10000"'.($prefs['showCommentRows']=='all'?' selected':'').'>All</option>';
			for($i=0;$i<=10;$i++){print '<option value="'.$i.'"'.($i==$prefs['showCommentRows']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr><?php } } if($_SESSION['sitePanels'][$blogTable]['allowEmailContrib']){ ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Email Updates Active:<br /><span class="titleNote">allow updating blog content<br />via email submission</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="blogEmSubActive" id="blogEmSubActive1" value="no"<?php if(!$prefs['blogEmSubActive'] || $prefs['blogEmSubActive']=='no'){print ' checked';} ?> />
            <label for="blogEmSubActive1">No </label> &nbsp; <input type="radio" name="blogEmSubActive" id="blogEmSubActive2" value="yes"<?php if($prefs['blogEmSubActive']=='yes'){print ' checked';} ?> /> 
            <label for="blogEmSubActive2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Accept Email From:<br /><span class="titleNote">allowed to submit updates<br />one email address per line</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="blogEmSubSenders__enc" id="blogEmSubSenders__enc" style="width:300px;" rows="3"><?php print decryptData(accessData('encstr'),$prefs['blogEmSubSenders']); ?></textarea></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Submission Password:<br /><span class="titleNote">include this password<br />in the email subject line</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="blogEmSubCode__enc" id="blogEmSubCode__enc" value="<?php print decryptData(accessData('encstr'),$prefs['blogEmSubCode']); ?>" style="width:300px;" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Email Author Credit:<br /><span class="titleNote">email submissions author</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="blogEmSubAuthor" id="blogEmSubAuthor" value="<?php print $prefs['blogEmSubAuthor']; ?>" style="width:300px;" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Recipient Address:<br /><span class="titleNote">inbox to receive updates</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="blogEmSubInbox__enc" id="blogEmSubInbox__enc" value="<?php print decryptData(accessData('encstr'),$prefs['blogEmSubInbox']); ?>" style="width:300px;" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Recipient Password:<br /><span class="titleNote">inbox login password</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="blogEmSubPswd__enc" id="blogEmSubPswd__enc" value="<?php print decryptData(accessData('encstr'),$prefs['blogEmSubPswd']); ?>" style="width:300px;" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Recipient Server:<br /><span class="titleNote">inbox mail server</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="blogEmSubServer__enc" id="blogEmSubServer__enc" value="<?php print decryptData(accessData('encstr'),$prefs['blogEmSubServer']); ?>" style="width:300px;" /></td>
            </tr>
            
        <?php } $setupPrefs[$blogPrefTitle].=ob_get_clean(); }
		 //check for calendar prefs
		 if(table_exists('calendar') && !$_SESSION['sitePanels']['calendar']['noPrefs']){ ob_start(); ?>
            <!--<tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Calendar Email:<br /><span class="titleNote">admin address for<br />calendar alerts</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="calendarEmail__enc" id="calendarEmail__enc" style="width:320px;" value="<?php #print decryptData(accessData('encstr'),$prefs['calendarEmail']); ?>" /></td>
            </tr>-->
            <tr>
            <td align="right" class="bodyBold"><nobr>Default Display Style:<!--<br /><span class="titleNote">days into the future to<br />show calendar events</span>--></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="calDispDef" id="calDispDef">
            	<option value="grid"<?php print $prefs['calDispDef']=='grid'?' selected':''; ?>>Calendar Grid</option>
                <option value="list"<?php print $prefs['calDispDef']=='list'?' selected':''; ?>>Sortable List</option>
			</select></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Allow Style Change:<br /><span class="titleNote">user can choose which<br />calendar style to view</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="calDispChangable" id="calDispChangable1" value="no"<?php if(!$prefs['calDispChangable'] || $prefs['calDispChangable']=='no'){print ' checked';} ?> />
            <label for="calDispChangable1">No </label> &nbsp; <input type="radio" name="calDispChangable" id="calDispChangable2" value="yes"<?php if($prefs['calDispChangable']=='yes'){print ' checked';} ?> /> 
            <label for="calDispChangable2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Calendar Date Range:<br /><span class="titleNote">days into the future to<br />show calendar events<br /><em>(for RSS &amp; list display)</em></span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="calDispDays" id="calDispDays"><?php for($i=1;$i<=120;$i++){print '<option value="'.$i.'"'.($i==$prefs['calDispDays']?' selected':'').'>'.$i.'</option>';} ?></select></td>
            </tr>
            
        <?php $setupPrefs['Calendar']=ob_get_clean(); } 
		//check for newsletter prefs
		if(table_exists('enewsletters') && !$_SESSION['sitePanels']['enewsletters']['noPrefs'] && !$_SESSION['forcePrefs']['noNewsletterPrefs']){ ob_start(); ?>
       
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Sender Name:<br /><span class="titleNote">default sender name<br />for eNewsletter mailings</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="nlSenderName" id="nlSenderName" style="width:320px;" value="<?php print $prefs['nlSenderName']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Sender Email:<br /><span class="titleNote">default sender address<br />for eNewsletter mailings</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="newsletterEmail__enc" id="newsletterEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['newsletterEmail']); ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Lock Sender:<br /><span class="titleNote">don't allow per-message<br />sender address changes</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="nlEmailLock" id="nlEmailLock1" value="no"<?php if(!$prefs['nlEmailLock'] || $prefs['nlEmailLock']=='no'){print ' checked';} ?> />
            <label for="nlEmailLock1">No </label> &nbsp; <input type="radio" name="nlEmailLock" id="nlEmailLock2" value="yes"<?php if($prefs['nlEmailLock']=='yes'){print ' checked';} ?> /> 
            <label for="nlEmailLock2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Always CC Sender:<br /><span class="titleNote">always copy the sender<br />on newsletter emails</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="nlSenderCC" id="nlSenderCC1" value="no"<?php if(!$prefs['nlSenderCC'] || $prefs['nlSenderCC']=='no'){print ' checked';} ?> />
            <label for="nlSenderCC1">No </label> &nbsp; <input type="radio" name="nlSenderCC" id="nlSenderCC2" value="yes"<?php if($prefs['nlSenderCC']=='yes'){print ' checked';} ?> /> 
            <label for="nlSenderCC2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>eNewsletter Unsub:<br /><span class="titleNote">include unsubscribe link<br />in one-time email msgs</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="nlOneTimeUnsub" id="nlOneTimeUnsub1" value="no"<?php if(!$prefs['nlOneTimeUnsub'] || $prefs['nlOneTimeUnsub']=='no'){print ' checked';} ?> />
            <label for="nlOneTimeUnsub1">No </label> &nbsp; <input type="radio" name="nlOneTimeUnsub" id="nlOneTimeUnsub2" value="yes"<?php if($prefs['nlOneTimeUnsub']=='yes'){print ' checked';} ?> /> 
            <label for="nlOneTimeUnsub2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Unsubscribe Threshold:<br /><span class="titleNote">auto remove subscribers<br />after x unopened emails</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="nlUnsubThreshold" id="nlUnsubThreshold"><?php for($i=1;$i<=30;$i++){print '<option value="'.$i.'"'.($i==$prefs['nlUnsubThreshold']?' selected':'').'>'.$i.'</option>';} ?>
            <!--<option value="never">Never</option>--></select></td>
            </tr>
            <!--global template opt is set in the _setup.php file, since there are some cases where an enewsletter template may be setup, but only used for blog posts - which means this option would not appear here-->
            <!--<tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Global Email Template:<br /><span class="titleNote">use newsletter template<br />for all email subscriptions</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="nlGlobal" id="nlGlobal1" value="no"<?php #if(!$prefs['nlGlobal'] || $prefs['nlGlobal']=='no'){print ' checked';} ?> />
            <label for="nlGlobal1">No </label> &nbsp; <input type="radio" name="nlGlobal" id="nlGlobal2" value="yes"<?php #if($prefs['nlGlobal']=='yes'){print ' checked';} ?> /> 
            <label for="nlGlobal2">Yes</label></td>
            </tr>-->
            
         <?php $setupPrefs['eNewsletters']=ob_get_clean(); 
      } //close newsletter   
   } //close $canadaAdmin check

      ############################
      ### STORE/DONATION PREFS ### check for estore prefs - 5-5-23 BCO - disableStoreSetup added - 11-14-23 HODAG - show prefs if only formBuilderPayments is active
      ############################
      
      if((accessData('eDonationsActive') || accessData('estoreActive') || accessData('estoreForcePrefs') || accessData('formBuilderPayments')) && accessData('disableAdvancedSetup')!=1 && !$_SESSION['forcePrefs']['disableStoreSetup']){ ob_start();
      if(!$canadaAdmin){
         if(accessData('gatewaySandboxToggle')){ ?>
            <tr>
            <td valign="middle" align="right" class="bodyBold"><nobr style="color:#990000;">Payment Test Mode:</nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><input type="radio" name="paymentTestMode" id="paymentTestMode1" value="no"<?php if($prefs['paymentTestMode']=='no'){print ' checked';} ?> />
            <label for="paymentTestMode1">No </label> &nbsp; <input type="radio" name="paymentTestMode" id="paymentTestMode2" value="yes"<?php if(!$prefs['paymentTestMode'] || $prefs['paymentTestMode']=='yes'){print ' checked';} ?> /> 
            <label for="paymentTestMode2">Yes</label> </td>
            </tr>
         <?php if(accessData('gatewayInsourceToggle')){ ?>
         <tr>
         <td valign="middle" align="right" class="bodyBold"><nobr style="color:#990000;">InSource Payment Gateway:</nobr></td>
         <td valign="middle" align="left" class="bodyPlain"><input type="radio" name="paymentInsourceAcct" id="paymentInsourceAcct1" value="no"<?php if($prefs['paymentInsourceAcct']=='no'){print ' checked';} ?> />
         <label for="paymentInsourceAcct1">No </label> &nbsp; <input type="radio" name="paymentInsourceAcct" id="paymentInsourceAcct2" value="yes"<?php if(!$prefs['paymentInsourceAcct'] || $prefs['paymentInsourceAcct']=='yes'){print ' checked';} ?> /> 
         <label for="paymentInsourceAcct2">Yes</label> </td>
         </tr>
         <?php } } //close gatewaySandboxToggle AND gatewayInsourceToggle
         if(accessData('formBuilderPayments') && in_array('stripe',accessData('formBuilderPaymentOptions')??array()) && accessData('formBuilderPaymentInstallments')){ //9-20-25 BLC - if stripe user account access should be shown in receipts or alerts ?>
         <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
         <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Stripe User Portal URL:<br /><span class="titleNote">allows users to view past <br />and upcoming payments</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="stripeUserAcctURL" id="stripeUserAcctURL" value="<?php print $prefs['stripeUserAcctURL']; ?>" style="width:320px;" />&nbsp;&nbsp;</td>
         </tr>
         <?php }
         if(accessData('eDonationsActive') || accessData('estoreActive') || accessData('estoreForcePrefs')){ //dont include this if only formBuilderPayments is active 
            if(accessData('gatewaySandboxToggle')||accessData('gatewayInsourceToggle')){ ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><?php } ?>
       		<tr>
            <td valign="top" align="right" class="bodyBold"><nobr><?php print accessData('eDonationsActive') && !accessData('estoreActive')?'Donations':'Store'; ?> Admin Email:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="estoreEmail__enc" id="estoreEmail__enc" value="<?php print decryptData(accessData('encstr'),$prefs['estoreEmail']); ?>" style="width:320px;" />&nbsp;&nbsp;</td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Send New <?php print accessData('eDonationsActive') && !accessData('estoreActive')?'Donation':'Order'; ?> Alerts:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="estoreOrderEmAlert" id="estoreOrderEmAlert1" value="no"<?php if($prefs['estoreOrderEmAlert']=='no'){print ' checked';} ?> />
            <label for="estoreOrderEmAlert1">No </label> &nbsp; <input type="radio" name="estoreOrderEmAlert" id="estoreOrderEmAlert2" value="yes"<?php if(!$prefs['estoreOrderEmAlert']||$prefs['estoreOrderEmAlert']=='yes'){print ' checked';} ?> /> 
            <label for="estoreOrderEmAlert2">Yes</label></td>
            </tr>
         <?php } 
         if((accessData('estoreActive') || accessData('estoreForcePrefs')) && accessData('estoreSetup','adminAlerts') && table_exists('_estore_items')){ 
			   if($_SESSION['masterPrefs']['alternateShipping']){ ?><tr>
               <td align="right" valign="top">Alternate Ship Alert Email:<!--<br /><span class="titleNote">alert recipient for alt ship orders</span>--></td>
               <td align="left" class="bodyPlain"><input type="text" name="altShipAlertEmail__enc" id="altShipAlertEmail__enc" value="<?php print decryptData(accessData('encstr'),$prefs['altShipAlertEmail']); ?>" style="width:320px;" /></td>
               </tr>
            <?php } if(!$_SESSION['masterPrefs']['noShippingOpts']){ ?>
               <tr>
               <td align="right" class="bodyBold"><nobr>Waiting Orders Alert Email:</nobr></td>
               <td align="left" class="bodyPlain"><input type="text" name="estoreWaitEmail__enc" id="estoreWaitEmail__enc" value="<?php print decryptData(accessData('encstr'),$prefs['estoreWaitEmail']); ?>" style="width:320px;" />&nbsp;&nbsp;</td>
               </tr>
               <tr>
               <td align="right">Send Waiting Orders Alert:</nobr></td>
               <td align="left" class="bodyPlain"><input type="text" name="ordersWaitingInt" id="ordersWaitingInt" value="<?php print $prefs['ordersWaitingInt']/*?$prefs['ordersWaitingInt']:3*/; ?>" style="margin:0px;width:40px;" /> 
               Days after order is placed &nbsp;(0=no alert)</td>
               </tr>
            <?php } if(accessData('estoreSetup','trackInventory')){ ?>
               <tr>
               <td align="right" class="bodyBold"><nobr>Low Intenvory Alert Email:<!--<br />
               <span class="titleNote">inventory alerts recipient</span>--></nobr></td>
               <td align="left" class="bodyPlain"><input type="text" name="estoreInvEmail__enc" id="estoreInvEmail__enc" value="<?php print decryptData(accessData('encstr'),$prefs['estoreInvEmail']); ?>" style="width:320px;" />&nbsp;&nbsp;</td>
               </tr>
               <tr>
               <td align="right" class="bodyBold"><nobr>Send Low Inventory Report:<!--<br />
               <span class="titleNote">summary reports sent once daily</span>--></nobr></td>
               <td align="left" class="bodyPlain"><input type="radio" name="lowInvReports" id="lowInvReports1" value=""<?php if(!$prefs['lowInvReports']){print ' checked';} ?> />
               <label for="lowInvReports1">No </label> &nbsp; <input type="radio" name="lowInvReports" id="lowInvReports2" value="1"<?php if($prefs['lowInvReports']=='1'){print ' checked';} ?> /> 
               <label for="lowInvReports2">Yes</label> &nbsp;(sent once daily)</td>
               </tr> 
			   <?php } ?>
            <tr>
            <td align="right" class="bodyBold"><nobr>Order Totals Alert Email:</nobr></td>
            <td align="left" class="bodyPlain"><input type="text" name="estoreOrdTotEmail__enc" id="estoreOrdTotEmail__enc" value="<?php print decryptData(accessData('encstr'),$prefs['estoreOrdTotEmail']); ?>" style="width:320px;" />&nbsp;&nbsp;</td>
            </tr>
            <tr>
            <td align="right" class="bodyBold"><nobr>Send Order Totals Report:</nobr></td>
            <td align="left" class="bodyPlain"><input type="radio" name="ordTotReports" id="ordTotReports1" value=""<?php if(!$prefs['ordTotReports']){print ' checked';} ?> />
            <label for="ordTotReports1">No </label> &nbsp; <input type="radio" name="ordTotReports" id="ordTotReports2" value="1"<?php if($prefs['ordTotReports']=='1'){print ' checked';} ?> /> 
            <label for="ordTotReports2">Yes</label> &nbsp;(sent once daily)</td>
            </tr>
         <?php } 
         } //close canadaAdmin check
         if((accessData('estoreSetup','canadaShipping')||accessData('estoreSetup','globalShipping')) && accessData('estoreSetup','canadaSeparateProcessing')){ //10-8-23 HODAG ?>
            <tr>
            <td align="right" class="bodyBold" style="color:#770000;"><nobr>Canada Store Alerts Email:</nobr></td>
            <td align="left" class="bodyPlain"><input type="text" name="estoreEmailCanada__enc" id="estoreEmailCanada__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['estoreEmailCanada']); ?>" /></td>
            </tr> 
         <?php } 
            if(accessData('eDonationsActive') && !accessData('eDonationsCustomOptions')){ ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Donation Designations:<br /><span class="titleNote">donation designation options<br />enter one option per line</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="giftDesignations" id="giftDesignations" style="width:320px;" rows="5"><?php print $prefs['giftDesignations']; ?></textarea></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>First Designation Default:<br /><span class="titleNote">default to first designation option</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="firstDesigDef" id="firstDesigDef1" value="no"<?php if(!$prefs['firstDesigDef'] || $prefs['firstDesigDef']=='no'){print ' checked';} ?> />
            <label for="firstDesigDef1">No </label> &nbsp; <input type="radio" name="firstDesigDef" id="firstDesigDef2" value="yes"<?php if($prefs['firstDesigDef']=='yes'){print ' checked';} ?> /> 
            <label for="firstDesigDef2">Yes</label></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Include &ldquo;Other&rdquo; Option:<br /><span class="titleNote">allow user specifed designations</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="radio" name="otherDesig" id="otherDesig1" value="no"<?php if(!$prefs['otherDesig'] || $prefs['otherDesig']=='no'){print ' checked';} ?> />
            <label for="otherDesig1">No </label> &nbsp; <input type="radio" name="otherDesig" id="otherDesig2" value="yes"<?php if($prefs['otherDesig']=='yes'){print ' checked';} ?> /> 
            <label for="otherDesig2">Yes</label></td>
            </tr>
         <?php } if(table_exists('_estore_items') && (accessData('estoreActive') || accessData('estoreForcePrefs'))){ //no donation inputs below
         if(!$canadaAdmin){
            if(accessData('estoreSetup','promosActive')&&(accessData('estoreSetup','autoPromosActive')||(accessData('estoreSetup','bulkCostDiscounts')||accessData('estoreSetup','bulkShipDiscounts')))){ ?>
			      <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php }
			   ### SITEWIDE SALES ARE HANDLED IN THE _estore_promotions.php SCRIPT ##
			   if((accessData('estoreSetup','bulkCostDiscounts')||accessData('estoreSetup','bulkShipDiscounts'))&&accessData('estoreSetup','promosActive')){ ?>
               <tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Allow Bulk &amp; Promo&nbsp;<br />combined discounts:<br /><span class="titleNote">promos with no discount value<br />will always allow bulk discounts</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="bulkAndPromoOK" id="bulkAndPromoOK1" value="no"<?php if(!$prefs['bulkAndPromoOK'] || $prefs['bulkAndPromoOK']=='no'){print ' checked';} ?> />
               <label for="bulkAndPromoOK1">No </label> &nbsp; <input type="radio" name="bulkAndPromoOK" id="bulkAndPromoOK2" value="yes"<?php if($prefs['bulkAndPromoOK']=='yes'){print ' checked';} ?> /> 
               <label for="bulkAndPromoOK2">Yes</label></td>
               </tr>
			   <?php } if(accessData('estoreSetup','promosActive')){
			      if(accessData('estoreSetup','autoPromosActive')){ ?>
                  <tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Allow Auto &amp; Manual Promo&nbsp;<br />combined discounts:<br /><span class="titleNote">manual code entry promos<br />will always trump auto promos</span></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="autoAndCodePromoOK" id="autoAndCodePromoOK1" value="no"<?php if(!$prefs['autoAndCodePromoOK'] || $prefs['autoAndCodePromoOK']=='no'){print ' checked';} ?> />
                  <label for="autoAndCodePromoOK1">No </label> &nbsp; <input type="radio" name="autoAndCodePromoOK" id="autoAndCodePromoOK2" value="yes"<?php if($prefs['autoAndCodePromoOK']=='yes'){print ' checked';} ?> /> 
                  <label for="autoAndCodePromoOK2">Yes</label></td>
                  </tr>
               <?php } if(accessData('estoreSetup','autoPromosActive') && accessData('accountMemberships') /*&& accessData('accountMembershipStoreDiscounts')*/){ //regular promo codes can be set to automatic and members only ?>
                  <tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Disallow &ldquo;Members Only&rdquo;&nbsp;<br />Auto &amp; Manual Promo&nbsp;<br />combined discounts:<br />
                  <span class="titleNote">applies if standard auto &amp; manual<br />combined disounts are allowed</span></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="noMemAutoAndCodePromo" id="noMemAutoAndCodePromo1" value="no"<?php if(!$prefs['noMemAutoAndCodePromo'] || $prefs['noMemAutoAndCodePromo']=='no'){print ' checked';} ?> />
                  <label for="noMemAutoAndCodePromo1">No </label> &nbsp; <input type="radio" name="noMemAutoAndCodePromo" id="noMemAutoAndCodePromo2" value="yes"<?php if($prefs['noMemAutoAndCodePromo']=='yes'){print ' checked';} ?> /> 
                  <label for="noMemAutoAndCodePromo2">Yes</label></td>
                  </tr><tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Prefer &ldquo;Members Only&rdquo;&nbsp;<br />Auto Promos for members:<br /><span class="titleNote">check members only auto promos<br />before any general auto promos</span></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="memberAutoPriority" id="memberAutoPriority1" value="no"<?php if(!$prefs['memberAutoPriority'] || $prefs['memberAutoPriority']=='no'){print ' checked';} ?> />
                  <label for="memberAutoPriority1">No </label> &nbsp; <input type="radio" name="memberAutoPriority" id="memberAutoPriority2" value="yes"<?php if($prefs['memberAutoPriority']=='yes'){print ' checked';} ?> /> 
                  <label for="memberAutoPriority2">Yes</label></td>
                  </tr>
               <?php } if(accessData('accountMemberships') && accessData('accountMembershipStoreDiscounts')){ ?>
                  <tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Disallow Combined Member &amp; <br />Storewide Promo Discounts:<!--<br /><span class="titleNote">storewide discounts supercede member discounts</span>--></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="noMemAndStorewidePromo" id="noMemAndStorewidePromo1" value="no"<?php if(!$prefs['noMemAndStorewidePromo'] || $prefs['noMemAndStorewidePromo']=='no'){print ' checked';} ?> />
                  <label for="noMemAndStorewidePromo1">No </label> &nbsp; <input type="radio" name="noMemAndStorewidePromo" id="noMemAndStorewidePromo2" value="yes"<?php if($prefs['noMemAndStorewidePromo']=='yes'){print ' checked';} ?> /> 
                  <label for="noMemAndStorewidePromo2">Yes</label></td>
                  </tr>
                  <tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Disallow Member Discount <br />On All Store Sale Items:<!--<br /><span class="titleNote">storewide discounts supercede member discounts</span>--></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="noMemAndSaleDiscount" id="noMemAndSaleDiscount1" value="no"<?php if(!$prefs['noMemAndSaleDiscount'] || $prefs['noMemAndSaleDiscount']=='no'){print ' checked';} ?> />
                  <label for="noMemAndSaleDiscount1">No </label> &nbsp; <input type="radio" name="noMemAndSaleDiscount" id="noMemAndSaleDiscount2" value="yes"<?php if($prefs['noMemAndSaleDiscount']=='yes'){print ' checked';} ?> /> 
                  <label for="noMemAndSaleDiscount2">Yes</label></td>
                  </tr> 
			      <?php }
            } //close promosActive ?>
			   <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
			   <?php if(accessData('txnUserAccts')){ 
			      if(accessData('estoreSetup','usrAcctReqForPricing')){ #if pricing is only visible for logged in users, assume user accounts are required ?>
                  <input type="hidden" name="reqUserAccts" value="1" />
               <?php }else{ ?>
                  <tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Require User Account:<br /><span class="titleNote">users must have or create<br />an account to checkout</span></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="reqUserAccts" id="reqUserAccts1" value=""<?php if(!$prefs['reqUserAccts'] || $prefs['reqUserAccts']=='no'){print ' checked';} ?> />
                  <label for="reqUserAccts1">No </label> &nbsp; <input type="radio" name="reqUserAccts" id="reqUserAccts2" value="1"<?php if($prefs['reqUserAccts']=='1'){print ' checked';} ?> /> 
                  <label for="reqUserAccts2">Yes</label></td>
                  </tr><?php /* LEAVING THIS AS A _SETUP CONTROLLED VALUE FOR NOW 
                  <tr>
                     <td valign="top" align="right" class="bodyBold"><nobr>Acct Req for Pricing:<br /><span class="titleNote">users must be logged in<br />to view item pricing</span></nobr></td>
                     <td valign="top" align="left" class="bodyPlain"><input type="radio" name="reqAcctPricing" id="reqAcctPricing1" value=""<?php if(!$prefs['reqAcctPricing'] || $prefs['reqAcctPricing']=='no'){print ' checked';} ?> />
                     <label for="reqAcctPricing1">No </label> &nbsp; <input type="radio" name="reqAcctPricing" id="reqAcctPricing2" value="1"<?php if($prefs['reqAcctPricing']=='1'){print ' checked';} ?> /> 
                     <label for="reqAcctPricing2">Yes</label></td>
                     </tr> 
                  <?php*/ 
               } 
            } //close txnUserAccts
			
            ### STORE ITEM OPTIONS ####
            if(accessData('estoreSetup','shopCategorized')){ 
               @$shRes=processDB('query',"SELECT * FROM `_categories` WHERE `group`='_estore_items' ORDER BY `dispOrder`+0 ASC");
               if(count(accessData('estoreSetup','presetCats'))>0 || @processDB('rowCt',$shRes)>0){ ?><tr>
                  <td align="right">Default Shop Content:<br /><span class="titleNote">shown when shop is opened</span></td>
                  <td align="left" class="bodyPlain" valign="top"><select name="defaultShopCat" id="defaultShopCat">
                  <?php $catOpts=array();
                  if(count(accessData('estoreSetup','presetCats'))>0){$catOpts=accessData('estoreSetup','presetCats');}
                  if(@processDB('rowCt',$shRes)>0){
                     while($shRow=processDB('assoc',$shRes)){$catOpts[$shRow['lookupURL']]=$shRow['title'];}
                  }
                  //if we have options to show, make SURE a 'show all' is available
                  if(count($catOpts)>0){
                     if(!array_key_exists('all',$catOpts)){$catOpts=array_merge(array('all'=>'Show All'),$catOpts);}
                     foreach($catOpts as $k=>$v){print '<option value="'.$k.'"'.($prefs['defaultShopCat']==$k?' selected':'').'>'.$v.'</option>';}
                  }
                  ?>
                  </select></td>
                  </tr>
               <?php } //close presetCats
            } //close shopCategorized ?><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Items Shown Per Page:<?php if(accessData('estoreSetup','thumbCallouts')){ ?><br /><span class="titleNote">not including callout thumbnails</span><?php } ?></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><?php 
            if(accessData('estoreSetup','itemsPerRow')){ ?>
               <select name="shopItemsPerPage" id="shopItemsPerPage">
					<?php for($i=1;$i<=50;$i++){ $sipp=accessData('estoreSetup','itemsPerRow')*$i; print '<option value="'.$sipp.'"'.($prefs['shopItemsPerPage']==$sipp?' selected':'').'>'.$sipp.'</option>'; } ?>
               <option value="100000"<?php print ($prefs['shopItemsPerPage']=='100000'?' selected':''); ?>>All</option>
               </select>
            <?php }else{ ?>
            	<input type="text" name="shopItemsPerPage" id="shopItemsPerPage" value="<?php print $prefs['shopItemsPerPage']; ?>" style="margin:0px;width:40px;" />
            <?php } ?>&nbsp;&nbsp;</td>
            </tr><?php if(@array_key_exists('stream',$_SESSION['masterPrefs']['availableItemTypes'])){ ?><tr>
               <td align="right">Number of days media&nbsp;<br />purchases are viewable:<br /><span class="titleNote">leave empty for unlimited</span></td>
               <td align="left" class="bodyPlain"><input type="text" name="streamAccessDays" id="streamAccessDays" value="<?php print $prefs['streamAccessDays']?$prefs['streamAccessDays']:''; ?>" style="margin:0px;width:40px;" /></td>
               </tr>
			   <?php } if(accessData('estoreSetup','thumbCallouts')){ ?><tr>
               <td align="right">Callout Thumbnail Display:<br /><span class="titleNote">show a callout every x thumbnail</span></td>
               <td align="left" class="bodyPlain" valign="top"><select name="calloutThumbInt" id="calloutThumbInt">
               <?php for($i=0;$i<=30;$i++){ print '<option value="'.$i.'"'.($prefs['calloutThumbInt']==$i?' selected':'').'>'.$i.'</option>'; } ?>
               </select></td>
            </tr><?php } if(accessData('estoreSetup','relatedItems')){ ?><tr>
               <td align="right">Related Items Display:<br /><span class="titleNote">max related items to show</span></td>
               <td align="left" class="bodyPlain" valign="top"><select name="maxRelatedItems" id="maxRelatedItems">
               <?php for($i=0;$i<=30;$i++){ print '<option value="'.$i.'"'.($prefs['maxRelatedItems']==$i?' selected':'').'>'.$i.'</option>'; } ?>
               </select></td>
               </tr><tr>
               <td align="right">Include Sale Items in&nbsp;<br />Related Items Display:<!--<br /><span class="titleNote">only show shop sub-categories<br />when parent category is clicked</span>--></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="relatedSaleItems" id="relatedSaleItems1" value=""<?php if(!$prefs['relatedSaleItems'] || $prefs['relatedSaleItems']=='no'){print ' checked';} ?> />
               <label for="relatedSaleItems1">No </label> &nbsp; <input type="radio" name="relatedSaleItems" id="relatedSaleItems2" value="1"<?php if($prefs['relatedSaleItems']=='1'){print ' checked';} ?> /> 
               <label for="relatedSaleItems2">Yes</label></td>
            </tr><?php } if((accessData('estoreSetup','shopSubCats')||accessData('estoreSetup','shopSubCatGroups')) && !accessData('estoreSetup','hideSiteSetupSubcatOpts')){ ?><tr>
               <td align="right">Collapse Sub-Categories:<br /><span class="titleNote">only show shop sub-categories<br />when parent category is clicked</span></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="hideShopSubCats" id="hideShopSubCats1" value=""<?php if(!$prefs['hideShopSubCats'] || $prefs['hideShopSubCats']=='no'){print ' checked';} ?> />
               <label for="hideShopSubCats1">No </label> &nbsp; <input type="radio" name="hideShopSubCats" id="hideShopSubCats2" value="1"<?php if($prefs['hideShopSubCats']=='1'){print ' checked';} ?> /> 
               <label for="hideShopSubCats2">Yes</label></td>
            </tr><?php } if(accessData('estoreSetup','itemMultiOptions')){ ?><tr>
               <td align="right">Default Item Options Title:<br /><span class="titleNote">used for item options select lists</span></td>
               <td align="left" class="bodyPlain"><input type="text" name="itemOptsTitle" id="itemOptsTitle" value="<?php print $prefs['itemOptsTitle']?$prefs['itemOptsTitle']:'Size/Style'; ?>" style="margin:0px;width:135px;" /></td>
               </tr>
            <?php } 
            $itmTypes=accessData('estoreSetup','availableItemTypes'); 
            if($itmTypes&&($itmTypes['download']||$itmTypes['download_multi']||$itmTypes['multi_type'])&&empty(accessData('estoreSetup','noDownloadAccessTimeout'))){ ?>
               <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><tr>
               <td align="right">Download Access Days:<br /><span class="titleNote">days after purchase downloads <br />are available (empty = no limit)</span></td>
               <td align="left" class="bodyPlain"><input type="number" name="downloadAccessDays" id="downloadAccessDays" value="<?php print $prefs['downloadAccessDays']; ?>" style="margin:0px;width:55px;" /></td>
            </tr><?php } if(accessData('estoreSetup','itemAutoReorderOption')){ ?>
               <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
               <tr>
               <td valign="top" align="right">Auto Reorder Select Title:<br /><span class="titleNote">optional no-selection first list item</span></td>
               <td valign="top" align="left" class="bodyPlain"><input type="text" name="reorderSelectDef" id="reorderSelectDef" value="<?php print $prefs['reorderSelectDef']; ?>" style="margin:0px;width:320px;" /></td>
               </tr><tr>
               <td valign="top" align="right">Auto Reorder Intervals:<br /><span class="titleNote">product reorder intervals<br />offered for selected products <br />format: title=days, one per line</span></td>
               <td valign="top" align="left" class="bodyPlain"><textarea name="reorderIntervals" id="reorderIntervals" style="width:320px;" rows="7"><?php print $prefs['reorderIntervals']; ?></textarea></td>
               </tr><tr>
               <td align="right">Auto Reorder Discount:<!--<br /><span class="titleNote"></span>--></td>
               <td align="left" class="bodyPlain"><input type="text" name="reorderDiscount" id="reorderDiscount" value="<?php print $prefs['reorderDiscount']; ?>" style="width:30px;" /> %</td>
               </tr><?php #if(accessData('pmtFreqActive')){ ?><tr>
               <td align="right">Free Ship on Auto-Reorders:<br /><span class="titleNote">automatic free ship for all reorders</span></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="freeShipReorders" id="freeShipReorders1" value="no"<?php if(!$prefs['freeShipReorders'] || $prefs['freeShipReorders']=='no'){print ' checked';} ?> />
               <label for="freeShipReorders1">No </label> &nbsp; <input type="radio" name="freeShipReorders" id="freeShipReorders2" value="yes"<?php if($prefs['freeShipReorders']=='yes'){print ' checked';} ?> /> 
               <label for="freeShipReorders2">Yes</label></td>
               </tr><?php #} ?><tr>
               <td align="right">Auto Reorder Item Price:<br /><span class="titleNote">use original or current price</span></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="reorderPrice" id="reorderPrice1" value="original"<?php if(!$prefs['reorderPrice'] || $prefs['reorderPrice']=='original'){print ' checked';} ?> />
               <label for="reorderPrice1">Original </label> &nbsp; <input type="radio" name="reorderPrice" id="reorderPrice2" value="current"<?php if($prefs['reorderPrice']=='current'){print ' checked';} ?> /> 
               <label for="reorderPrice2">Current</label></td>
               </tr><tr>
               <td align="right">Auto Reorder Item Callout:<br /><span class="titleNote">note shown on product page, merge <br />tags: #DISCOUNT# or #DISCPRICE#</span></td>
               <td align="left" class="bodyPlain"><textarea name="reorderItemNote" id="reorderItemNote" style="width:320px;" rows="2"><?php print $prefs['reorderItemNote']; ?></textarea></td>
               </tr><tr>
               <td align="right">Auto Reorder Cart Callout:<br /><span class="titleNote">note shown with item in cart <br />merge tag: #DISCOUNT#</span></td>
               <td align="left" class="bodyPlain"><textarea name="reorderCartNote" id="reorderCartNote" style="width:320px;" rows="2"><?php print $prefs['reorderCartNote']; ?></textarea></td>
               </tr>
            <?php } if(accessData('estoreSetup','trackInventory')){ ?>
                <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
                <?php if(accessData('estoreSetup','showSoldOutOpt')){ ?><tr>
                  <td align="right">Show <?php print accessData('estoreSetup','showInOrOutOfStock')?'Out-Of-Stock':'Sold Out'; ?> Items:</td>
                  <td align="left" class="bodyPlain"><input type="radio" name="showSoldOut" id="showSoldOut1" value="no"<?php if(!$prefs['showSoldOut'] || $prefs['showSoldOut']=='no'){print ' checked';} ?> />
                  <label for="showSoldOut1">No </label> &nbsp; <input type="radio" name="showSoldOut" id="showSoldOut2" value="yes"<?php if($prefs['showSoldOut']=='yes'){print ' checked';} ?> /> 
                  <label for="showSoldOut2">Yes</label></td>
                </tr><?php } if(!accessData('estoreSetup','noInventoryOpts')){ ?><tr>
                  <td align="right">Show <?php #if(accessData('estoreSetup','showInOrOutOfStock')){print 'All ';} ?>Inventory <?php print accessData('estoreSetup','showInOrOutOfStock')?'Is Available':'Level'; ?>:
                  <br /><span class="titleNote"><?php print accessData('estoreSetup','showInOrOutOfStock')?'&ldquo;In-Stock&rdquo; notice shown on items':'&ldquo;X Available&rdquo; notice shown'; ?></span></td>
                  <td align="left" class="bodyPlain"><input type="radio" name="showInventory" id="showInventory1" value="no"<?php if(!$prefs['showInventory'] || $prefs['showInventory']=='no'){print ' checked';} ?> />
                  <label for="showInventory1">No </label> &nbsp; <input type="radio" name="showInventory" id="showInventory2" value="yes"<?php if($prefs['showInventory']=='yes'){print ' checked';} ?> /> 
                  <label for="showInventory2">Yes</label></td>
                  </tr><tr>
                  <td align="right" valign="top">User Inventory Alert Level:<br /><span class="titleNote">show user alert when available<br />inventory reaches this level</span></td>
                  <td align="left" valign="top" class="bodyPlain"><input type="text" name="showLowInventory" id="showLowInventory" value="<?php print $prefs['showLowInventory']?$prefs['showLowInventory']:''; ?>" style="margin:0px;width:40px;" /></td>
                </tr><?php } if(accessData('estoreSetup','inventoryAlertGlobalSetup')){ ?><tr>
                  <td align="right" valign="top"><nobr>Admin Inventory Alert Level:<br /><span class="titleNote">admin email alert sent when item<br />inventory reaches this level</span></nobr></td>
                  <td align="left" valign="top" class="bodyPlain"><input type="text" name="inventoryAlertGlobal" id="inventoryAlertGlobal" 
                  value="<?php print $prefs['inventoryAlertGlobal']?$prefs['inventoryAlertGlobal']:0; ?>" style="margin:0px;width:40px;" /></td>
                </tr><?php } if(accessData('estoreSetup','inventoryHideGlobalSetup')){ ?><tr>
                  <td align="right" valign="top"><nobr>Hide Item Inventory Level:<br /><span class="titleNote">item is made unavailable when<br />inventory reaches this level</span></nobr></td>
                  <td align="left" valign="top" class="bodyPlain"><input type="text" name="inventoryHideGlobal" id="inventoryHideGlobal" 
                  value="<?php print $prefs['inventoryHideGlobal']?$prefs['inventoryHideGlobal']:0; ?>" style="margin:0px;width:40px;" /></td>
               </tr><?php } 
            } //close trackInventory ?>
            <tr>
               <td align="right" valign="top">Global Store Item&nbsp; <br />Description Content:<br /><span class="titleNote">Extra content applied to all <br />store item detail pages</span></nobr></td>
               <td align="left" valign="top" class="bodyPlain"><textarea name="storeItemDescExtra__html" id="storeItemDescExtra__html" style="width:320px;" rows="5"><?php print $prefs['storeItemDescExtra']; ?></textarea></td>
            </tr>
            <?php 
            if(accessData('estoreSetup','pricePointAlertOpts')){ ?>
               <tr>
               <td align="right" valign="top">Price Point Alert Level:<br /><span class="titleNote">sale items this price or less<br />will show price-point alert</span></td>
               <td align="left" class="bodyPlain" valign="top"><span style="color:#990000;font-weight:bold;">$</span> <input type="text" name="pricePtAlertVal" id="pricePtAlertVal" value="<?php print $prefs['pricePtAlertVal']?$prefs['pricePtAlertVal']:""; ?>" style="width:40px;" /></td>
               </tr>
               <tr>
               <td align="right" valign="top">Price Point Alert Text:<br /><span class="titleNote">added to item description,<br />checkout cart and receipt</span></td>
               <td align="left" valign="top" class="bodyPlain"><textarea name="pricePtAlertTxt" id="pricePtAlertTxt" style="width:320px;" rows="2"><?php print $prefs['pricePtAlertTxt']; ?></textarea></td>
               </tr>
               <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php } if(accessData('estoreSetup','blowoutSalePageOpts')){ ?>
               <tr>
               <td align="right" valign="top">Blowout Sale Price Point:<br /><span class="titleNote">sale items this price or less<br />will have their own sale page</span></td>
               <td align="left" class="bodyPlain" valign="top"><span style="color:#990000;font-weight:bold;">$</span> <input type="text" name="blowoutSaleAmt" id="blowoutSaleAmt" value="<?php print $prefs['blowoutSaleAmt']?$prefs['blowoutSaleAmt']:""; ?>" style="width:40px;" /></td>
               </tr>
               <tr>
               <td align="right" valign="top">Blowout Nav Title:<br /><span class="titleNote">use ## for price point</span></td>
               <td align="left" class="bodyPlain" valign="top"><input type="text" name="blowoutSaleNav" id="blowoutSaleNav" value="<?php print $prefs['blowoutSaleNav']?$prefs['blowoutSaleNav']:""; ?>" style="width:320px;" /></td>
               </tr>
               <tr>
               <td align="right" valign="top">Blowout Page Title:<br /><span class="titleNote">shown at the top of<br /> the blowout sale page<br />use ## for price point</span></td>
               <td align="left" valign="top" class="bodyPlain"><textarea name="blowoutSaleIntro__html" id="blowoutSaleIntro__html" style="width:320px;" rows="4"><?php print $prefs['blowoutSaleIntro']; ?></textarea></td>
               </tr>
               <tr>
               <td align="right" valign="top">Blowout Page URL:<br /><span class="titleNote">all lowercase, no spaces</span></td>
               <td align="left" class="bodyPlain" valign="top"><input type="text" name="blowoutSaleURL" id="blowoutSaleURL" value="<?php print $prefs['blowoutSaleURL']?$prefs['blowoutSaleURL']:""; ?>" style="width:160px;" /></td>
               </tr>
            <?php } 
            
             //close free ship opts
             if(accessData('estoreSelectOnly')){ ?><tr>
               <td align="right" valign="top">Submission Instructions&nbsp;<br />For Product Selections:<br /><span class="titleNote">shown on cart page for <br />offline order submission</span></td>
               <td align="left" class="bodyPlain" valign="top"><textarea name="orderSelectSubmitText__html" id="orderSelectSubmitText__html" style="width:320px;" rows="7"><?php print $prefs['orderSelectSubmitText']??""; ?></textarea></td>
               </tr><tr>
               <td align="right" valign="top">Selection Submission&nbsp;<br />Thank You Message:<br /><span class="titleNote">shown after offline order<br />submission is complete</span></td>
               <td align="left" class="bodyPlain" valign="top"><textarea name="orderSelectSubmitThanks__html" id="orderSelectSubmitThanks__html" style="width:320px;" rows="7"><?php print $prefs['orderSelectSubmitThanks']??""; ?></textarea></td>
               </tr>
            <?php }
            
            ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            
            <?php 
            ### PAYMENT AND TAX OPTIONS ###
            if(accessData('checkoutType')=='onsite'){ #check for a number of setup options that are only available for onsite checkout
                  $pmtOpts=accessData('paymentOptions');
                  if(in_array('cc',$pmtOpts) || in_array('stripe',$pmtOpts) || in_array('amz',$pmtOpts) || in_array('eft',$pmtOpts)){
               if(!accessData('showPmtProcessOpts')){ ?>
                  <input type="hidden" name="pmtProcessType" id="pmtProcessType" value="sale" />
               <?php }else{ ?>
                  <tr>
                  <td align="right">Checkout Payment Action:</td>
                  <td align="left" class="bodyPlain"><select name="pmtProcessType" id="pmtProcessType">
                  <option value="auth"<?php print $prefs['pmtProcessType']=='auth'?' selected':''; ?>>Authorize Payment</option>
                  <option value="sale"<?php print $prefs['pmtProcessType']=='sale'?' selected':''; ?>>Capture Payment</option>
                  </select></td>
                  </tr><?php if(in_array('cc',$pmtOpts) && accessData('ccProcess')!='none'){ ?><tr>
                     <td align="right">Require Credit Card CVV:<br /><span class="titleNote">3-4 digit card security code</span></td>
                     <td valign="top" align="left" class="bodyPlain"><input type="radio" name="requireCVV" id="requireCVV1" value="no"<?php if(!$prefs['requireCVV'] || $prefs['requireCVV']=='no'){print ' checked';} ?> />
                     <label for="requireCVV1">No </label> &nbsp; <input type="radio" name="requireCVV" id="requireCVV2" value="yes"<?php if($prefs['requireCVV']=='yes'){print ' checked';} ?> /> 
                     <label for="requireCVV2">Yes</label></td>
                  </tr><?php } //close ccProcess
               }
            } //close onsite checkoutType

            if(in_array('po',accessData('paymentOptions'))){ ?><tr>
               <td align="right" valign="top">PO Payment Message:<br /><span class="titleNote">additional instruction text<br />to shown with PO# input</span></td>
               <td align="left" class="bodyPlain"><textarea name="poPmtMsg" id="poPmtMsg" style="width:320px;" rows="3"><?php print $prefs['poPmtMsg']?$prefs['poPmtMsg']:''; ?></textarea></td>
               </tr><tr>
               <td align="right" valign="top">PO Document Upload:<br /><span class="titleNote">show optional doc upload</td>
               <td align="left" class="bodyPlain"><input type="radio" name="poPmtUpload" id="poPmtUpload1" value="no"<?php if(!$prefs['poPmtUpload'] || $prefs['poPmtUpload']=='no'){print ' checked';} ?> />
               <label for="poPmtUpload1">No </label> &nbsp; <input type="radio" name="poPmtUpload" id="poPmtUpload2" value="yes"<?php if($prefs['poPmtUpload']=='yes'){print ' checked';} ?> /> 
               <label for="poPmtUpload2">Yes</label></td>
               </tr><tr>
               <td align="right">PO Number Optional:<br /><span class="titleNote">user entry not required</span></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="poNumOptional" id="poNumOptional1" value="no"<?php if(!$prefs['poNumOptional'] || $prefs['poNumOptional']=='no'){print ' checked';} ?> />
               <label for="poNumOptional1">No </label> &nbsp; <input type="radio" name="poNumOptional" id="poNumOptional2" value="yes"<?php if($prefs['poNumOptional']=='yes'){print ' checked';} ?> /> 
               <label for="poNumOptional2">Yes</label></td>
               </tr>
            <?php } //close PO

            if(!accessData('estoreSetup','noSalesTaxOpts')){ ?><tr>
               <td align="right" valign="top">Sales Tax States &amp; Rates:<br />
               <span class="titleNote">STATE=PERCENT<?php print accessData('zip2taxUser')?' or zipcheck':''; ?><br />ex: MN=7.2<?php print accessData('zip2taxUser')?' or MN=zipcheck':''; ?><br />one entry per line</span></td>
               <td align="left" class="bodyPlain" valign="top"><textarea name="salesTaxRates" id="salesTaxRates" style="width:135px;" rows="3"><?php print $prefs['salesTaxRates']; ?></textarea></td>
               </tr><?php if(accessData('zip2taxUser')){ ?><tr>
                  <td align="right">City Tax on Source Zip Only:<br /><span class="titleNote">if yes, city sales taxes not applied<br />to non-local in-state destinations</span></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="cityTaxLocalOnly" id="cityTaxLocalOnly1" value="no"<?php if(!$prefs['cityTaxLocalOnly'] || $prefs['cityTaxLocalOnly']=='no'){print ' checked';} ?> />
                  <label for="cityTaxLocalOnly1">No </label> &nbsp; <input type="radio" name="cityTaxLocalOnly" id="cityTaxLocalOnly2" value="yes"<?php if($prefs['cityTaxLocalOnly']=='yes'){print ' checked';} ?> /> 
                  <label for="cityTaxLocalOnly2">Yes</label></td>
               </tr><?php } ?><tr>
               <td align="right">Sales Tax on Billing State:<br /><span class="titleNote">if not shipping, charge sales tax<br />based on customer billing state</span></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="billingTax" id="billingTax1" value="no"<?php if(!$prefs['billingTax'] || $prefs['billingTax']=='no'){print ' checked';} ?> />
               <label for="billingTax1">No </label> &nbsp; <input type="radio" name="billingTax" id="billingTax2" value="yes"<?php if($prefs['billingTax']=='yes'){print ' checked';} ?> /> 
               <label for="billingTax2">Yes</label></td>
               </tr><?php if(!accessData('estoreSetup','noShippingOpts')){ ?><tr>
                  <td align="right">Shipping Is Taxable:<br /><span class="titleNote">apply sales tax to shipping</span></td>
                  <td align="left" class="bodyPlain"><input type="radio" name="shippingSalesTax" id="shippingSalesTax1" value="no"<?php if(!$prefs['shippingSalesTax'] || $prefs['shippingSalesTax']=='no'){print ' checked';} ?> />
                  <label for="shippingSalesTax1">No </label> &nbsp; <input type="radio" name="shippingSalesTax" id="shippingSalesTax2" value="yes"<?php if($prefs['shippingSalesTax']=='yes'){print ' checked';} ?> /> 
                  <label for="shippingSalesTax2">Yes</label></td>
                  </tr><tr>
                  <td align="right">Embed Shipping Tax:<br /><span class="titleNote">add sales tax to shipping cost</span></td>
                  <td align="left" class="bodyPlain"><input type="radio" name="shipSalesTaxEmbed" id="shipSalesTaxEmbed1" value="no"<?php if(!$prefs['shipSalesTaxEmbed'] || $prefs['shipSalesTaxEmbed']=='no'){print ' checked';} ?> />
                  <label for="shipSalesTaxEmbed1">No </label> &nbsp; <input type="radio" name="shipSalesTaxEmbed" id="shipSalesTaxEmbed2" value="yes"<?php if($prefs['shipSalesTaxEmbed']=='yes'){print ' checked';} ?> /> 
                  <label for="shipSalesTaxEmbed2">Yes</label></td>
               </tr><?php } ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><?php 
            } //close noSalesTaxOpts ?
            } //close canadaAdmin
         } //close estore grouping (not just donations site)
         
			### SHIPPING OPTIONS ###
         if(!accessData('estoreSetup','noShippingOpts')){ 
            if(!$canadaAdmin){ ?>
            <!--<tr>
            <td align="right">Drop Shipping Cost:</td>
            <td align="left" class="bodyPlain">$ <input type="text" name="dropShipCost" id="dropShipCost" value="<?php #print $prefs['dropShipCost']; ?>" size="7" style="width:320px;" /></td>
            </tr>-->
            <?php if(accessData("liveRateShipping")){ ?>
               <tr>
               <td align="right" valign="top">Order Shipment Source:<br /><span class="titleNote">ship-from location and<br />freight shipment payer</span></td>
               <td align="left" class="bodyPlain">
                     <table border="0" cellspacing="3" cellpading="0" class="borderNone" style="margin-left:5px;font-weight:normal;">
                        <tr><td align="right">Name</td><td align="left" class="bodyPlain"><input type="text" name="shipFromName" id="shipFromName" value="<?php print $prefs['shipFromName']; ?>" style="margin:0px;width:250px;" /></td></tr>
                        <tr><td align="right">Address</td><td align="left" class="bodyPlain"><input type="text" name="shipFromAddress" id="shipFromAddress" value="<?php print $prefs['shipFromAddress']; ?>" style="margin:0px;width:250px;" /></td></tr>
                        <tr><td align="right">City</td><td align="left" class="bodyPlain"><input type="text" name="shipFromCity" id="shipFromCity" value="<?php print $prefs['shipFromCity']; ?>" style="margin:0px;width:250px;" /></td></tr>
                        <tr><td align="right">State</td><td align="left" class="bodyPlain"><?php print selectLists('shipFromState','states',$prefs['shipFromState'],"",0); ?></td></tr>
                        <tr><td align="right">Zip</td><td align="left" class="bodyPlain"><input type="text" name="shipFromZip" id="shipFromZip" value="<?php print $prefs['shipFromZip']; ?>" style="margin:0px;width:135px;" /></td></tr>
                     </table>
               </td>
               </tr><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php } //close liveRateShipping
            ### USPS SHIPPING OPTIONS - MAKE SURE TO UPDATE ESTORE-SHIPPINGCALC.PHP SCRIPT IF EVER MODIFYING USPS SERVICE OPTIONS HERE - the VALUE attribute is the CLASS/SERVICE ID assigned by USPS for the specified service option ###
            if(accessData("liveRateShipping") && accessData("USPS_getRates")){ ?><tr>
               <td align="right" valign="top">USPS Shipping Rate Type:<br /><span class="titleNote">Commercial rates require purchase <br />via a vendor such as stamps.com</span></td>
               <td align="left" class="bodyPlain"><input type="radio" name="USPS_pricetype" id="USPS_pricetype1" value="retail"<?php if(!$prefs['USPS_pricetype'] || $prefs['USPS_pricetype']=='retail'){print ' checked';} ?> />
               <label for="USPS_pricetype1">Retail </label> &nbsp; <input type="radio" name="USPS_pricetype" id="USPS_pricetype2" value="commercial"<?php if($prefs['USPS_pricetype']=='commercial'){print ' checked';} ?> /> 
               <label for="USPS_pricetype2">Commercial</label></td>
               </tr><tr>
               <td align="right">USPS Domestic Shipping:<br /><span class="titleNote">options available at checkout</span></td>
               <td align="left" class="bodyPlain"><!--## USPS API v3 NOT ALLOWED ## <input name="USPS_DOM_Media_Mail" id="USPS_DOM_Media_Mail" value="6" type="checkbox" <?php #print $prefs['USPS_DOM_Media_Mail']?'checked':''; ?> /> <label for="USPS_DOM_Media_Mail">Media</label>
                  &nbsp;&nbsp;--><input name="USPS_DOM_Standard_Post" id="USPS_DOM_Standard_Post" value="1058" type="checkbox" <?php print $prefs['USPS_DOM_Standard_Post']?'checked':''; ?> /> <label for="USPS_DOM_Standard_Post">Standard</label>
                  &nbsp;&nbsp;<input name="USPS_DOM_Priority_Mail" id="USPS_DOM_Priority_Mail" value="1" type="checkbox" <?php print $prefs['USPS_DOM_Priority_Mail']?'checked':''; ?> /> <label for="USPS_DOM_Priority_Mail">Priority</label>
                  &nbsp;&nbsp;<input name="USPS_DOM_Priority_Mail_Express" id="USPS_DOM_Priority_Mail_Express" value="3" type="checkbox" <?php print $prefs['USPS_DOM_Priority_Mail_Express']?'checked':''; ?> /> <label for="USPS_DOM_Priority_Mail_Express">Express</label>
               </td>
               </tr>
               <?php if(accessData('estoreSetup',"canadaShipping")||accessData('estoreSetup',"globalShipping")){ ?><tr>
                  <td align="right">USPS International Shipping:<br /><span class="titleNote">options available at checkout</span></td>
                  <td align="left" class="bodyPlain">
                     <input name="USPS_INT_First-Class_International" id="USPS_INT_First-Class_International" value="15" type="checkbox" <?php print $prefs['USPS_INT_First-Class_International']?'checked':''; ?> /> 
                     <label for="USPS_INT_First-Class_International">First-Class International</label>
                     <br /><input name="USPS_INT_Priority_Mail_International" id="USPS_INT_Priority_Mail_International" value="2" type="checkbox" <?php print $prefs['USPS_INT_Priority_Mail_International']?'checked':''; ?> /> 
                     <label for="USPS_INT_Priority_Mail_International">Priority Mail International</label>
                     <br /><input name="USPS_INT_Priority_Mail_Express_International" id="USPS_INT_Priority_Mail_Express_International" value="1" type="checkbox" <?php print $prefs['USPS_INT_Priority_Mail_Express_International']?'checked':''; ?> /> 
                     <label for="USPS_INT_Priority_Mail_Express_International">Express Mail International</label>
                  </td>
                  </tr>
               <?php } /*
                  #### 7/13/25 THIS NEEDS TO BE UPDATED/REVISITED FOR API v3 INTEGRATION - I believe this would be to control rateIndicator value - https://developers.usps.com/domesticpricesv3#tag/Resources/operation/post-base-rates-search ####
                  if(accessData("USPS_showContainerOpts")){ #values based on USPS service/class ID codes - NOTE THAT THE IDs are used in returned priority box cost identification, and container STRINGS are used in sending rate request ?><tr>
                  <td align="right" valign="top">USPS Container Type:<br /><span class="titleNote">ONLY select if a single<br />box type is always used</span></td>
                  <td align="left" class="bodyPlain"><select name="USPS_container" id="USPS_container">
                  <option value=""<?php print !$prefs['USPS_container']?' selected':''; ?>>None</option>
                  <?php #$uspsContainers=array('Small Flat Rate Box'=>'28','Medium Flat Rate Box'=>'17','Large Flat Rate Box'=>'22','Regional Rate Box A'=>'47','Regional Rate Box B'=>'49','Regional Rate Box C'=>'58');
                  $uspsContainers=array('Small Flat Rate Box'=>'SM FLAT RATE BOX','Medium Flat Rate Box'=>'MD FLAT RATE BOX','Large Flat Rate Box'=>'LG FLAT RATE BOX',
                  'Regional Rate Box A'=>'REGIONALRATEBOXA','Regional Rate Box B'=>'REGIONALRATEBOXB','Regional Rate Box C'=>'REGIONALRATEBOXC');
                  foreach($uspsContainers as $k=>$v){
                     print '<option value="'.$v.'"'.($prefs['USPS_container']==$v?' selected':'').'>'.$k.'</option>';
                  } ?>
                  </select></td></tr>
               <?php } */ ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php }  //close USPS options

            ### UPS SHIPPING OPTIONS ###
            if(accessData("liveRateShipping") && accessData("UPS_getRates")){ ?><tr>
               <td align="right">UPS Address Verification:<?php if(accessData('estoreSetup',"canadaShipping")||accessData('estoreSetup',"globalShipping")){ ?><br /><span class="titleNote">domestic addresses only</span><?php } ?></td>
               <td align="left" class="bodyPlain"><input type="radio" name="verifyShipAddr" id="verifyShipAddr1" value="no"<?php if(!$prefs['verifyShipAddr'] || $prefs['verifyShipAddr']=='no'){print ' checked';} ?> />
               <label for="verifyShipAddr1">No </label> &nbsp; <input type="radio" name="verifyShipAddr" id="verifyShipAddr2" value="yes"<?php if($prefs['verifyShipAddr']=='yes'){print ' checked';} ?> /> 
               <label for="verifyShipAddr2">Yes</label></td>
               </tr><tr>
               <td align="right" valign="top">UPS Package Rate Class:<br /><span class="titleNote">may affect quoted prices</span></td>
               <td align="left" class="bodyPlain"><select name="UPS_rateClass" id="UPS_rateClass">
               <option value="04"<?php print $prefs['UPS_rateClass']=='04'?' selected':''; ?>>Retail</option>
               <option value="03"<?php print $prefs['UPS_rateClass']=='03'?' selected':''; ?>>Occasional</option>
               <option value="01"<?php print $prefs['UPS_rateClass']=='01'?' selected':''; ?>>Wholesale</option>
               </select></td>
               </tr><tr>
               <td align="right" valign="top">UPS Include Insurance:<br /><span class="titleNote">show rates with insurance</span></td>
               <td align="left" class="bodyPlain"><input type="radio" name="UPS_insurance" id="UPS_insurance1" value="no"<?php if(!$prefs['UPS_insurance'] || $prefs['UPS_insurance']=='no'){print ' checked';} ?> />
               <label for="UPS_insurance1">No </label> &nbsp; <input type="radio" name="UPS_insurance" id="UPS_insurance2" value="yes"<?php if($prefs['UPS_insurance']=='yes'){print ' checked';} ?> /> 
               <label for="UPS_insurance2">Yes</label></td>
               </tr><tr>
               <td align="right">UPS Domestic Shipping:<br /><span class="titleNote">options available at checkout</span></td>
               <td align="left" class="bodyPlain"><input name="UPS_03" id="UPS_03" value="1" type="checkbox" <?php print $prefs['UPS_03']?'checked':''; ?> /> <label for="UPS_03">Ground</label>
                  &nbsp;&nbsp;<input name="UPS_02" id="UPS_02" value="1" type="checkbox" <?php print $prefs['UPS_02']?'checked':''; ?> /> <label for="UPS_02">2nd Day Air</label>
                  &nbsp;&nbsp;<input name="UPS_01" id="UPS_01" value="1" type="checkbox" <?php print $prefs['UPS_01']?'checked':''; ?> /> <label for="UPS_01">Next Day Air</label>
                  <?php if(accessData('freightEnabled')){ ?><br /><input 
                     name="UPS_308" id="UPS_308" value="1" type="checkbox" <?php print $prefs['UPS_308']?'checked':''; ?> /> <label for="UPS_308">Ground Freight (orders over 150lbs)</label>
                  <?php } ?>
               </td>
               </tr>
               <?php if(accessData('estoreSetup',"canadaShipping")||accessData('estoreSetup',"globalShipping")){ ?><tr>
                  <td align="right">UPS International Shipping:<br /><span class="titleNote">options available at checkout</span></td>
                  <td align="left" class="bodyPlain"><input name="UPS_11" id="UPS_11" value="1" type="checkbox" <?php print $prefs['UPS_11']?'checked':''; ?> /> <label for="UPS_11">Standard International</label>
                     &nbsp;&nbsp;<input name="UPS_08" id="UPS_08" value="1" type="checkbox" <?php print $prefs['UPS_08']?'checked':''; ?> /> <label for="UPS_08">Worldwide Expedited</label>
                     <br /><input name="UPS_65" id="UPS_65" value="1" type="checkbox" <?php print $prefs['UPS_65']?'checked':''; ?> /> <label for="UPS_65">Saver International</label>
                     &nbsp;&nbsp;<input name="UPS_07" id="UPS_07" value="1" type="checkbox" <?php print $prefs['UPS_07']?'checked':''; ?> /> <label for="UPS_07">Worldwide Express</label>
                  </td>
                  </tr><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
               <?php }
            } //close UPS options
            } //canadaAdmin check
            //10-26-23 HODAG - Canada live rate shipping and shipping label options
            if(accessData('estoreSetup',"canadaShipping")){
               if(accessData('estoreSetup','canadaShippingRates')&&(accessData('estoreSetup','canadaPostShipLabels')||accessData('estoreSetup','canadaLiveRateShipping'))){ 
                  ?>
                  <tr>
                  <td align="right" valign="top" style="color:#770000;">Canada Shipment Source:<br /><span class="titleNote">Canadian ship-from location<!-- and<br />freight shipment payer--></span></td>
                  <td align="left" class="bodyPlain">
                     <table border="0" cellspacing="3" cellpading="0" class="borderNone" style="margin-left:5px;font-weight:normal;">
                     <tr>
                     <td align="right" style="color:#770000;">Name:</td>
                     <td align="left" class="bodyPlain"><input type="text" name="caShipCompany" id="caShipCompany" value="<?php print $prefs['caShipCompany']; ?>" style="margin:0px;width:230px;" /></td>
                     </tr>
                     <tr>
                     <td align="right" style="color:#770000;">Phone:</td>
                     <td align="left" class="bodyPlain"><input type="text" name="caShipPhone" id="caShipPhone" value="<?php print $prefs['caShipPhone']; ?>" style="margin:0px;width:135px;" /></td>
                     </tr>
                     <tr>
                     <td align="right" style="color:#770000;">Address:</td>
                     <td align="left" class="bodyPlain"><input type="text" name="caShipAddress" id="caShipAddress" value="<?php print $prefs['caShipAddress']; ?>" style="margin:0px;width:230px;" /></td>
                     </tr>
                     <tr>
                     <td align="right" style="color:#770000;">City:</td>
                     <td align="left" class="bodyPlain"><input type="text" name="caShipCity" id="caShipCity" value="<?php print $prefs['caShipCity']; ?>" style="margin:0px;width:230px;" /></td>
                     </tr>
                     <tr>
                     <td align="right" style="color:#770000;">Province:</td>
                     <td align="left" class="bodyPlain"><?php print selectLists('caShipProvince','provinces',$prefs['caShipProvince'],"",0); ?></td>
                     </tr>
                     <tr>
                     <td align="right" style="color:#770000;">Postal Code:</td>
                     <td align="left" class="bodyPlain"><input type="text" name="caShipPostal" id="caShipPostal" value="<?php print $prefs['caShipPostal']; ?>" style="margin:0px;width:135px;" /></td>
                     </tr>
                     </table>
                  </td>
                  </tr>
                  <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
                  <?php if(accessData('caPost_getRates')){ #https://www.canadapost-postescanada.ca/info/mc/business/productsservices/developers/services/rating/getrates/default.jsf ?>
                     <tr>
                     <td align="right" style="color:#770000;">Canada Post Shipping Rates:<br /><span class="titleNote">options available at checkout</span></td>
                     <td align="left" class="bodyPlain"><input name="CP_DOMRP" id="CP_DOMRP" value="1" type="checkbox" <?php print $prefs['CP_DOMRP']?'checked':''; ?> /> <label for="CP_DOMRP">Regular Parcel</label>
                        &nbsp;&nbsp;<input name="CP_DOMEP" id="CP_DOMEP" value="1" type="checkbox" <?php print $prefs['CP_DOMEP']?'checked':''; ?> /> <label for="CP_DOMEP">Expedited Parcel</label>
                        &nbsp;&nbsp;<input name="CP_DOMXP" id="CP_DOMXP" value="1" type="checkbox" <?php print $prefs['CP_DOMXP']?'checked':''; ?> /> <label for="CP_DOMXP">Xpresspost</label>
                        &nbsp;&nbsp;<input name="CP_DOMPC" id="CP_DOMPC" value="1" type="checkbox" <?php print $prefs['CP_DOMPC']?'checked':''; ?> /> <label for="CP_DOMPC">Priority</label>
                     </td>
                     </tr>
                     <?php if(accessData('estoreSetup','canadaOrdersTaxable')){ ?>
                     <tr>
                     <td align="right" style="color:#770000;">Canada Shipping Taxable:<br /><span class="titleNote">apply sales tax to shipping</span></td>
                     <td align="left" class="bodyPlain">
                     <input type="radio" name="caShippingSalesTax" id="caShippingSalesTax1" value="no"<?php if(!$prefs['caShippingSalesTax'] || $prefs['caShippingSalesTax']=='no'){print ' checked';} ?> />
                     <label for="caShippingSalesTax1">No </label> &nbsp; <input type="radio" name="caShippingSalesTax" id="caShippingSalesTax2" value="yes"<?php if($prefs['caShippingSalesTax']=='yes'){print ' checked';} ?> /> 
                     <label for="caShippingSalesTax2">Yes</label></td>
                     </tr>
                     <?php } ?>
                     <tr>
                     <td align="right" style="color:#770000;">USD to CAD Exchange Rate:<!--<br /><span class="titleNote">to convert shipping rates to USD</span>--></td>
                     <td align="left" class="bodyPlain">$1 USD = $ <input type="text" name="cadExchangeRate" id="cadExchangeRate" value="<?php print $prefs['cadExchangeRate']; ?>" style="margin:0px;width:40px;" /> CAD
                     </td>
                     </tr>
                     <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
                  <?php } //close canada post rating
               } //close canada ship or labels
               //check for Canada sales tax
               if(accessData('estoreSetup','canadaOrdersTaxable')){
                  ?><tr><td colspan="2"><table><tr><?php 
                  $provinces=selectLists("","provinces","","retarray"); #errorLogArray($provices);
                  $provTotal=count($provinces)-1; $provCt=0;
                  foreach($provinces as $abv => $nm){ 
                     if($abv==""){continue;} $provCt++;
                     print '<td align="right" style="color:#770000;'.($provCt%2==0?'padding-left:10px;':'').'">'.$nm.' GST</td>
                     <td align="left" class="bodyPlain"><input type="text" name="prov_'.$abv.'" id="prov_'.$abv.'" value="'.$prefs['prov_'.$abv].'" style="margin:0px;width:30px;" /> %
                     </td>'.($provCt%2==0?'</tr>'.($provCt>$provTotal?'<tr>':''):'');
                  } 
                  if($provCt%2!=0){print "<td></td>";}
                  ?>
                  </tr></table></td></tr>
                  <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
               <?php } //close canadaOrdersTaxable
            } //close canada shipping check

            ### PICKUP, FLAT AND FREE SHIPPING OPTIONS ###
            if(accessData('flatRateShipping')){ 
               if(!$canadaAdmin){ ?><tr>
               <td align="right" valign="top">Flat Shipping Titles &amp; Rates:<br /><span class="titleNote">TITLE<?php print accessData('flatRateDeliveryEstimates')?'|SHIP DAYS':''; 
               ?>=COST<?php print accessData('flatRateDeliveryEstimates')?'<br />':', '; ?>ex: Standard<?php print accessData('flatRateDeliveryEstimates')?'|3':''; ?>=10<br />no ($) signs, one entry per line</span>
               <td align="left" valign="top" class="bodyPlain"><textarea name="flatShipRates" id="flatShipRates" style="width:320px;" rows="5"><?php print $prefs['flatShipRates']; ?></textarea></td>
               </tr>
               <?php } //close canadaAdmin
               if(accessData('estoreSetup','canadaShipping')&&accessData('estoreSetup','canadaShippingRates')&&!accessData('canadaLiveRateShipping')){ //7-14-21 added Canada flat rate options for HODAG ?>
                  <tr>
                  <td align="right" valign="top"><span style="color:#770000;">CANADA Flat Titles &amp; Rates:</span><br /><span class="titleNote">TITLE<?php print accessData('flatRateDeliveryEstimates')?'|SHIP DAYS':''; 
                  ?>=COST<?php print accessData('flatRateDeliveryEstimates')?'<br />':', '; ?>ex: Standard<?php print accessData('flatRateDeliveryEstimates')?'|3':''; ?>=10<br />no ($) signs, one entry per line</span>
                  <td align="left" valign="top" class="bodyPlain"><textarea name="flatShipRatesCanada" id="flatShipRatesCanada" style="width:320px;" rows="5"><?php print $prefs['flatShipRatesCanada']; ?></textarea></td>
                  </tr>
               <?php } if(!$canadaAdmin){
                  if(accessData('estoreSetup','globalShipping')&&accessData('estoreSetup','globalShippingRates')){ //11-11-21 added global flat rate options for DBH ?>
                  <tr>
                  <td align="right" valign="top"><span style="color:#770000;">INTERNATIONAL Titles &amp; Rates:</span><br /><span class="titleNote">TITLE<?php print accessData('flatRateDeliveryEstimates')?'|SHIP DAYS':''; 
                  ?>=COST<?php print accessData('flatRateDeliveryEstimates')?'<br />':', '; ?>ex: Standard<?php print accessData('flatRateDeliveryEstimates')?'|3':''; ?>=10<br />no ($) signs, one entry per line</span>
                  <td align="left" valign="top" class="bodyPlain"><textarea name="flatShipRatesInt" id="flatShipRatesInt" style="width:320px;" rows="5"><?php print $prefs['flatShipRatesInt']; ?></textarea></td>
                  </tr><tr>
                  <td align="right" valign="top"><span style="color:#770000;">COUNTRY SPECIFIC Titles &amp; Rates:</span><br /><span class="titleNote">COUNTRY CODE|TITLE<?php print accessData('flatRateDeliveryEstimates')?'|SHIP DAYS':''; 
                  ?>=COST<?php print accessData('flatRateDeliveryEstimates')?'<br />':', '; ?>ex: GB|Standard<?php print accessData('flatRateDeliveryEstimates')?'|3':''; ?>=10<br />no ($) signs, one entry per line</span>
                  <td align="left" valign="top" class="bodyPlain"><textarea name="flatShipRatesPerCountry" id="flatShipRatesPerCountry" style="width:320px;" rows="5"><?php print $prefs['flatShipRatesPerCountry']; ?></textarea></td>
                  </tr>
               <?php } if(accessData('flatRateDeliveryEstimates')){ ?><tr>
                  <td align="right" valign="top">Daily Ship Cutoff Time:<br /><span class="titleNote">12 hr format, ex: 11:30 am</span></td>
                  <td align="left" class="bodyPlain"><input type="text" name="flatShipCutoff" id="flatShipCutoff" value="<?php print $prefs['flatShipCutoff']; ?>" style="width:140px;" /></td>
                  </tr><tr>
                  <td align="right" valign="top">Saturday Delivery Offered?:</td>
                  <td align="left"  valign="top" class="bodyPlain"><input type="radio" name="flatShipWeekends" id="flatShipWeekends1" value="no"<?php if(!$prefs['flatShipWeekends'] || $prefs['flatShipWeekends']=='no'){print ' checked';} ?> />
                  <label for="flatShipWeekends1">No </label> &nbsp; <input type="radio" name="flatShipWeekends" id="flatShipWeekends2" value="yes"<?php if($prefs['flatShipWeekends']=='yes'){print ' checked';} ?> /> 
                  <label for="flatShipWeekends2">Yes</label></td>
                  </tr><tr>
                  <td align="right" valign="top">Delivery Exclusion Dates:<br /><span class="titleNote">month/day - ex: 12/25, 1/1</span></td>
                  <td align="left" class="bodyPlain"><input type="text" name="flatShipExcludeDates" id="flatShipExcludeDates" value="<?php print $prefs['flatShipExcludeDates']; ?>" style="width:320px;" /></td>
                  </tr><tr>
                  <td align="right" valign="top">Estimated Delivery Day Prefix:<br /><span class="titleNote">ex: "Delivered By" or "Arrives On"</span></td>
                  <td align="left" class="bodyPlain"><input type="text" name="flatShipDeliveryPrefix" id="flatShipDeliveryPrefix" value="<?php print $prefs['flatShipDeliveryPrefix']; ?>" style="width:140px;" /></td>
                  </tr>
               <?php }
               } //close canadaAdmin
            } //close flat rate shipping opts

            if(accessData('tableRateShipping')){ 
               ######################################
               #### TABLE RATE SETUP CODE NEEDED ####
               ######################################
            } 
            if(!$canadaAdmin){
            if(accessData('estoreSetup','globalShipping') && accessData('estoreSetup','globalShippingExceptions') && !accessData('estoreSetup','globalShippingRates')){ ?>
               <tr>
               <td align="right" valign="top"><span style="color:#770000;">No Ship Countries:</span><br /><span class="titleNote">full country names, 1 per line</span>
               <td align="left" valign="top" class="bodyPlain"><textarea name="noShipCountries" id="noShipCountries" style="width:320px;" rows="4"><?php print $prefs['noShipCountries']; ?></textarea></td>
               </tr>
               <tr>
               <td align="right" valign="top"><span style="color:#770000;">No Ship Country Alert:</span><br /><span class="titleNote">shown if a no ship country is<br /> selected during checkout</span>
               <td align="left" valign="top" class="bodyPlain"><textarea name="noShipCountryMsg" id="noShipCountryMsg" style="width:320px;" rows="4"><?php print $prefs['noShipCountryMsg']; ?></textarea></td>
               </tr>
               <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php }
            } //close canadaAdmin

            if(accessData('liveRateShipping')||(accessData('estoreSetup','canadaShippingRates')&&accessData('canadaLiveRateShipping'))){ //add handling flat upcharge input for live quote shipping 
               $canadaFeeOnly=!accessData('liveRateShipping')?1:0; ?><tr>
               <td align="right"><span <?php if($canadaFeeOnly){ ?>style="color:#770000;"<?php } //colorize this input if ONLY being used for Canada shipping
               ?>><?php #print $canadaFeeOnly?'Canada ':''; ?>Base Packaging Weight:</span><br /><span class="titleNote"><?php print $_SESSION['masterPrefs']['weightTitle']; ?> added to order weight</span></td>
               <td align="left" class="bodyPlain"><input type="text" name="shipPkgWeight" id="shipPkgWeight" value="<?php print $prefs['shipPkgWeight']; ?>" style="width:40px;" />&nbsp;<?php print $_SESSION['masterPrefs']['weightUnits']; ?></td>
               </tr><tr>
               <td align="right"><span <?php if($canadaFeeOnly){ ?>style="color:#770000;"<?php } //colorize this input if ONLY being used for Canada shipping
               ?>><?php #print $canadaFeeOnly?'Canada ':''; ?>Packaging/Handling Fee:</span><br /><span class="titleNote">flat fee added to shipping rates</span></td>
               <td align="left" class="bodyPlain"><span style="color:#990000;font-weight:bold;">$</span> <input type="text" name="packagingUpcharge" id="packagingUpcharge" value="<?php print $prefs['packagingUpcharge']; ?>" style="width:40px;" />&nbsp;&nbsp;</td>
               </tr>
            <?php } #$_SESSION['masterPrefs']['weightTitle'] $_SESSION['masterPrefs']['weightUnits']

            if(accessData('estoreSetup','pickupOption')||(accessData('estoreSetup','canadaShipping')&&accessData('estoreSetup','canadaPickupOption'))){ 
               $canadaPickupOnly=!accessData('estoreSetup','pickupOption')&&accessData('estoreSetup','canadaPickupOption')?1:0; ?><tr>
               <td align="right"<?php if($canadaPickupOnly){?> style="color:#770000;"<?php } ?>>Offer <?php print $canadaPickupOnly?'Canada ':''; ?>Pickup Option:</td>
               <td align="left" valign="top" class="bodyPlain"><input type="radio" name="offerPickup" id="offerPickup1" value=""<?php if(!$prefs['offerPickup']){print ' checked';} ?> />
               <label for="offerPickup1">No </label> &nbsp; <input type="radio" name="offerPickup" id="offerPickup2" value="1"<?php if($prefs['offerPickup']){print ' checked';} ?> /> 
               <label for="offerPickup2">Yes</label></td>
               </tr><tr>
               <td align="right"<?php if($canadaPickupOnly){ ?> style="color:#770000;"<?php } ?>> <?php print $canadaPickupOnly?'Canada ':''; ?>Pickup Option Title:<br /><span class="titleNote">shown if pickup is offered</span></td>
               <td align="left" class="bodyPlain"><input type="text" name="pickupTitle" id="pickupTitle" value="<?php print $prefs['pickupTitle']; ?>" style="width:320px;" /></td>
               </tr><tr>
               <td align="right" valign="top"<?php if($canadaPickupOnly){?> style="color:#770000;"<?php } ?>> <?php print $canadaPickupOnly?'Canada ':''; ?>Pickup Option Alert:<br /><span class="titleNote">shown if pickup option<br />is selected by user</span></td>
               <td align="left" class="bodyPlain"><textarea name="pickupAlertMsg" id="pickupAlertMsg" style="width:320px;" rows="4"><?php print $prefs['pickupAlertMsg']; ?></textarea></td>
               </tr><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php } //close pickup opts
            if(!$canadaAdmin){
            if(accessData('estoreSetup','freeShip')){ ?>
               <?php if(!accessData('estoreSetup','pickupOption')&&(!accessData('estoreSetup','canadaShipping')||!accessData('estoreSetup','canadaPickupOption'))){ ?>
                  <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
               <?php } ?>
               <tr>
               <td align="right" valign="top">Free Shipping @ Order Total:<br /><span class="titleNote">orders over this amount qualify for<br />free shipping (leave blank to skip)</span></td>
               <td align="left" class="bodyPlain" valign="top"><span style="color:#990000;font-weight:bold;">$</span> <input type="text" name="freeShipTotal" id="freeShipTotal" value="<?php 
               print $prefs['freeShipTotal']?$prefs['freeShipTotal']:""; ?>" style="width:40px;" /></td>
               </tr><tr>
               <td align="right" valign="top">Free Shipping Prompts:<br /><span class="titleNote">show amount remaining or<br />acheivement of free shipping</span></td>
               <td align="left" valign="top" class="bodyPlain"><input type="radio" name="freeShipPrompt" id="freeShipPrompt1" value="no"<?php if(!$prefs['freeShipPrompt'] || $prefs['freeShipPrompt']=='no'){print ' checked';} ?> />
               <label for="freeShipPrompt1">No </label> &nbsp; <input type="radio" name="freeShipPrompt" id="freeShipPrompt2" value="yes"<?php if($prefs['freeShipPrompt']=='yes'){print ' checked';} ?> /> 
               <label for="freeShipPrompt2">Yes</label></td>
               </tr><tr>
               <td align="right">Free Ship Remaining Msg:<br /><span class="titleNote">shown if free ship not acheived<br />use $ where amount appears</span></td>
               <td align="left" valign="top" class="bodyPlain"><textarea name="freeShipRemainMsg" id="freeShipRemainMsg" style="width:320px;" rows="2"><?php print $prefs['freeShipRemainMsg']; ?></textarea></td>
               </tr><tr>
               <td align="right">Free Ship Acheived Msg:<br /><span class="titleNote">shown when free ship is acheived</span></td>
               <td align="left" valign="top" class="bodyPlain"><input type="text" name="freeShipAcheivedMsg" id="freeShipAcheivedMsg" value="<?php print $prefs['freeShipAcheivedMsg']; ?>" style="width:320px;" /></td>
               </tr>
               <?php if($_SESSION['masterPrefs']['globalShipping']||$_SESSION['masterPrefs']['canadaShipping']){ ?><tr>
                  <td align="right">Free Ship International:<br /><span class="titleNote">include international orders in<br />free ship @ order total offer</span></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="freeShipIntOK" id="freeShipIntOK1" value="no"<?php if(!$prefs['freeShipIntOK'] || $prefs['freeShipIntOK']=='no'){print ' checked';} ?> />
                  <label for="freeShipIntOK1">No </label> &nbsp; <input type="radio" name="freeShipIntOK" id="freeShipIntOK2" value="yes"<?php if($prefs['freeShipIntOK']=='yes'){print ' checked';} ?> /> 
                  <label for="freeShipIntOK2">Yes</label></td></tr>
               <?php } ?><tr>
               <td align="right">Free Shipping Option Title:<br /><span class="titleNote">shown with free ship promo code<br />or free ship eligible order total</span></td>
               <td align="left" class="bodyPlain" valign="top"><input type="text" name="freeShipTitle" id="freeShipTitle" value="<?php print $prefs['freeShipTitle']?$prefs['freeShipTitle']:"Free Standard Shipping"; ?>" style="width:320px;" /></td>
               </tr><tr>
               <td align="right" valign="top">Free Shipping Select Alert:<br /><span class="titleNote">optional text to appear whenever<br />free shipping is selected</span></td>
               <td align="left" class="bodyPlain" valign="top"><textarea name="freeShipAlertMsg" id="freeShipAlertMsg" style="width:320px;" rows="2"><?php print $prefs['freeShipAlertMsg']?$prefs['freeShipAlertMsg']:""; ?></textarea></td>
               </tr>
            <?php }
            //shipping messages
            ?><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr><tr>
            <td align="right" valign="top">Ship Select Alert Message:<br /><span class="titleNote">alert message shown above<br />shipping option select list</span></td>
            <td align="left" class="bodyPlain"><textarea name="shipSelectAlertMsg__html" id="shipSelectAlertMsg__html" style="width:320px;" rows="4"><?php print $prefs['shipSelectAlertMsg']?$prefs['shipSelectAlertMsg']:''; ?></textarea></td>
            </tr>
            <?php
            } //close canadaAdmin 
            if(($_SESSION['masterPrefs']['globalShipping']||$_SESSION['masterPrefs']['canadaShipping'])&&accessData('estoreSetup','canadaShippingRates')){ ?>
               <tr>
               <td align="right" valign="top" style="color:#770000;">Canada Shipping Alert:<br /><span class="titleNote">alert message shown when<br />shipping in Canada</span></td>
               <td align="left" class="bodyPlain"><textarea name="shipSelectCanadaMsg__html" id="shipSelectCanadaMsg__html" style="width:320px;" rows="3"><?php print $prefs['shipSelectCanadaMsg']?$prefs['shipSelectCanadaMsg']:''; ?></textarea></td>
               </tr>
            <?php } 
            if(!$canadaAdmin){ 
               if($_SESSION['masterPrefs']['globalShipping']||($_SESSION['masterPrefs']['canadaShipping']&&!accessData('estoreSetup','canadaShippingRates'))){ ?>
               <tr>
               <td align="right" valign="top">International Shipping Alert:<br /><span class="titleNote">alert message shown when<br />shipping internationally</span></td>
               <td align="left" class="bodyPlain"><textarea name="shipSelectIntlMsg__html" id="shipSelectIntlMsg__html" style="width:320px;" rows="3"><?php print $prefs['shipSelectIntlMsg']?$prefs['shipSelectIntlMsg']:''; ?></textarea></td>
               </tr>
            <?php } if(accessData('estoreSetup','shipAddressConfirmReqOpt') && !accessData('liveRateShipping')){ ?>
               <tr>
               <td align="right">Require User Shipping <br />Address Confirmation:<br /><span class="titleNote">Applies to US addresses only</span></td>
               <td align="left" class="bodyPlain"><input type="radio" name="shipAddressConfReq" id="shipAddressConfReq1" value="no"<?php if(!$prefs['shipAddressConfReq'] || $prefs['shipAddressConfReq']=='no'){print ' checked';} ?> />
               <label for="shipAddressConfReq1">No </label> &nbsp; <input type="radio" name="shipAddressConfReq" id="shipAddressConfReq2" value="yes"<?php if($prefs['shipAddressConfReq']=='yes'){print ' checked';} ?> /> 
               <label for="shipAddressConfReq2">Yes</label></td>
               </tr>
            <?php } ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
         <?php } //close canadaAdmin 
         } ## CLOSE ALL SHIPPING OPTIONS
			if(!$canadaAdmin){ 
         if((accessData('estoreActive') || accessData('estoreForcePrefs')) && table_exists('_estore_items')){ //item alert message ?><tr>
            <td align="right" valign="top">Global Item Alert Message:<br /><span class="titleNote">alert message shown on every<br />store item detail page</span></td>
            <td align="left" class="bodyPlain"><textarea name="itemAlertMsg__html" id="itemAlertMsg__html" style="width:320px;" rows="5"><?php print $prefs['itemAlertMsg']?$prefs['itemAlertMsg']:''; ?></textarea></td>
         </tr><?php } 
         ### CHECKOUT MESSAGES ###
         if((accessData('estoreActive') || accessData('estoreForcePrefs')) && accessData('estoreSetup','howFoundUsList') && accessData('checkoutType')=='onsite' && accessData('paymentOptions')!=array('pp')){ ?><tr>
            <td align="right" valign="top">&ldquo;How Did You Find Us&rdquo; List:<br /><span class="titleNote">enter one list option per line<br />don't include "other"</span></td>
            <td align="left" class="bodyPlain"><textarea name="howFoundUs" id="howFoundUs" style="width:320px;" rows="5"><?php print $prefs['howFoundUs']; ?></textarea></td></tr>
            <?php if(accessData('estoreSetup','howFoundUsReqOpt')){ ?>
               <tr>
               <td align="right">How Found Us Required:</td>
               <td align="left" class="bodyPlain"><input type="radio" name="howFoundUsReq" id="howFoundUsReq1" value="no"<?php if(!$prefs['howFoundUsReq'] || $prefs['howFoundUsReq']=='no'){print ' checked';} ?> />
               <label for="howFoundUsReq1">No </label> &nbsp; <input type="radio" name="howFoundUsReq" id="howFoundUsReq2" value="yes"<?php if($prefs['howFoundUsReq']=='yes'){print ' checked';} ?> /> 
               <label for="howFoundUsReq2">Yes</label></td>
               </tr>
            <?php } ?>
         <?php } 
         if((accessData('estoreActive') || accessData('estoreForcePrefs')) && accessData('estoreSetup','checkoutResultText')){ ?><tr>
            <td align="right" valign="top">Order Completed Message:</td>
            <td align="left" class="bodyPlain"><textarea name="orderCompleteMsg__html" id="orderCompleteMsg__html" style="width:320px;" rows="5"><?php print $prefs['orderCompleteMsg']?$prefs['orderCompleteMsg']:'Thank you for your order'; ?></textarea></td>
            </tr>
            <tr>
            <td align="right" valign="top">Order Error Message:</td>
            <td align="left" class="bodyPlain"><textarea name="orderErrorMsg__html" id="orderErrorMsg__html" style="width:320px;" rows="5"><?php print $prefs['orderErrorMsg']?$prefs['orderErrorMsg']:'Sorry, your order could not be processed'; ?></textarea></td>
         </tr><?php } 
         if(accessData('eDonationsActive') || accessData('estoreActive') || accessData('estoreForcePrefs')){ ?><tr>
            <td align="right" valign="top"><?php print accessData('eDonationsActive') && !accessData('estoreActive')?'Donation':'Order'; ?> Receipt Message:</td>
            <td align="left" class="bodyPlain"><textarea name="orderReceiptMsg__html" id="orderReceiptMsg__html" style="width:320px;" rows="5"><?php print $prefs['orderReceiptMsg']?$prefs['orderReceiptMsg']:'We appreciate your business!'; ?></textarea></td>
            </tr><tr>
            <td align="right" valign="top">Scam Email Addresses:<br /><span class="titleNote">complete or partial addresses <br />to match against and kill order<br />one full/partial address per line</span></td>
            <td align="left" class="bodyPlain"><textarea name="orderScamEmail__html" id="orderScamEmail__html" style="width:320px;" rows="4"><?php print $prefs['orderScamEmail']; ?></textarea></td>
         </tr><?php } 
         if(accessData('googleShopXML')){ ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <tr>
            <td align="right" class="bodyBold"><nobr>Google Shopping Alert Email:<!--<br />
            <span class="titleNote">inventory alerts recipient</span>--></nobr></td>
            <td align="left" class="bodyPlain"><input type="text" name="googleShopEmail__enc" id="googleShopEmail__enc" value="<?php print decryptData(accessData('encstr'),$prefs['googleShopEmail']); ?>" style="width:320px;" />&nbsp;&nbsp;</td>
            </tr><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr>Google Brand Name:</nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><input type="text" name="gaBrand" id="gaBrand" style="width:320px;" value="<?php print $prefs['gaBrand']; ?>" /></td>
            </tr><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr>Google Store Name:</nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><input type="text" name="gaStore" id="gaStore" style="width:320px;" value="<?php print $prefs['gaStore']; ?>" /></td>
            </tr><!--<tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Google Feed Tax Rate:</nobr><br /><span class="titleNote">if not setup in Google Merchant Center<br />format &rsaquo; country_code:state_code:rate</span></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="gaTaxRate" id="gaTaxRate" style="width:100px;" value="<?php #print $prefs['gaTaxRate']; ?>" /></td>
            </tr>--><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr>Google Feed Tax Rate:</nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><input type="text" name="gaTaxRate" id="gaTaxRate" style="width:45px;" value="<?php print $prefs['gaTaxRate']; ?>" /> % <span class="titleNote">(overrides tax setup in Google Merchant Center)</span></td>
            </tr><tr>
               <td valign="middle" align="right" class="bodyBold">Google Shop Feed:</td>
               <td valign="middle" align="left" class="bodyPlain"><a href="<?php print siteHostURL().accessData('googleShopXML'); ?>" target="_blank">Open Feed URL</a></td>
            </tr><tr>
               <td valign="middle" align="right" class="bodyBold">Facebook Shop Feed:</td>
               <td valign="middle" align="left" class="bodyPlain"><a href="<?php print siteHostURL().accessData('googleShopXML')."?fb=1"; ?>" target="_blank">Open Feed URL</a></td>
            </tr>
         <?php } //close googleShopXML
         if(accessData('estoreDataTracking')){
            if(accessData('estoreDataTracking')=='mailchimp'){ ?><tr>
               <td valign="top" align="right" class="bodyBold">Mailchimp Shop Feed:</td>
               <td valign="top" align="left" class="bodyPlain"><a href="<?php print siteHostURL(); ?>/content/includes/_estore/_track/mailchimp.php?rt=prodsync" target="_blank">Open Feed URL</a></td>
            </tr>
            <?php }
            if(accessData('estoreDataTracking')=='klaviyo'){ ?><tr>
               <td valign="top" align="right" class="bodyBold">Klaviyo Shop Feed:</td>
               <td valign="top" align="left" class="bodyPlain"><a href="<?php print siteHostURL(); ?>/content/includes/_estore/_track/klaviyo.php?rt=catalog" target="_blank">Open Feed URL</a></td>
            </tr>
            <?php }
         }//close estoreDataTracking
         if(accessData('googleShopXML')||accessData('estoreDataTracking')){ ?>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
         <?php } //close googleShopXML or estoreDataTracking divider
         } //close canadaAdmin
      }
      $storeSetup=ob_get_clean();
      if(!empty($storeSetup)){$setupPrefs[accessData('estorePrefsTitle')?accessData('estorePrefsTitle'):(accessData('eDonationsActive') && !accessData('estoreActive')?'Donations':'Store')]=$storeSetup;}} 
      ## CLOSE ALL STORE OPTIONS ##
		
      if(!$canadaAdmin){
        //6-9-22 text message setup options
        if($_SESSION['sitePanels']['_usracts']['txtMsgMarketing']||(accessData('estoreActive') || accessData('estoreForcePrefs')) && accessData('estoreSetup','txtMsgConfirmations')){ob_start(); ?>
            <tr><td colspan="2"><div style="mamrgin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;line-height:1.4em;">
            NOTE: Messages segments have a 160 character limit including line breaks.<br />Exceeding this limit will incur an additional delivery fee per 160 characters.<!--<br />"Reply STOP to opt out" will be auto appended<br />adding 23 characters with line breaks--></div></td></tr>
            <tr>
            <td valign="top" align="right" class="bodyBold">Text Sending Number:<br /><span class="titleNote">digits only w/country code</span></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="txtMsgSendNum" id="txtMsgSendNum" style="width:320px;" value="<?php print $prefs['txtMsgSendNum']; ?>" /></td>
            </tr>
            <tr>
            <td align="right">Text Messaging Active:</td>
            <td align="left" class="bodyPlain"><input type="radio" name="txtMsgActive" id="txtMsgActive1" value="no"<?php if(!$prefs['txtMsgActive'] || $prefs['txtMsgActive']=='no'){print ' checked';} ?> />
            <label for="txtMsgActive1">No </label> &nbsp; <input type="radio" name="txtMsgActive" id="txtMsgActive2" value="yes"<?php if($prefs['txtMsgActive']=='yes'){print ' checked';} ?> /> 
            <label for="txtMsgActive2">Yes</label></td>
            </tr>
            <?php if((accessData('estoreActive') || accessData('estoreForcePrefs')) && accessData('estoreSetup','txtMsgConfirmations')){ ?>
            <td align="right" valign="top">Order Confirmation <br />Text Message:<!--<br /><span class="titleNote">leave blank for default message</span>--></td>
            <td align="left" class="bodyPlain"><textarea name="txtMsgOrderConf" id="txtMsgOrderConf" style="width:320px;" rows="8"><?php print $prefs['txtMsgOrderConf']; ?></textarea></td>
            </tr><tr>
            <td align="right" valign="top">Shipping Confirmation <br />Text Message:<!--<br /><span class="titleNote">leave blank for default message</span>--></td>
            <td align="left" class="bodyPlain"><textarea name="txtMsgShipConf" id="txtMsgShipConf" style="width:320px;" rows="8"><?php print $prefs['txtMsgShipConf']; ?></textarea></td>
            </tr><?php if(accessData('estoreSetup','pickupOption')){ ?><tr>
            <td align="right" valign="top">Order Pick Up Ready <br />Text Message:<span class="titleNote">if pickup option<br />is selected by user</span></td>
            <td align="left" class="bodyPlain"><textarea name="txtMsgPickupConf" id="txtMsgPickupConf" style="width:320px;" rows="8"><?php print $prefs['txtMsgPickupConf']; ?></textarea></td>
            </tr><?php } ?>
            <?php if($_SESSION['sitePanels']['_usracts']['txtMsgMarketing']){ ?>
            <tr>
            <td align="right" valign="top">Order/Shipping Confirmation<br /> Marketing Signup Message:<br /><span class="titleNote">auto appended to order/ship <br />confirmation messages for <br />non-subscribed customers</span></td>
            <td align="left" class="bodyPlain"><textarea name="txtMsgOrderShipPromo" id="txtMsgOrderShipPromo" style="width:320px;" rows="5"><?php print $prefs['txtMsgOrderShipPromo']; ?></textarea></td>
            </tr>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php }} if($_SESSION['sitePanels']['_usracts']['txtMsgMarketing']){ ?>
            <td align="right" valign="top">Subscription Confirmation <br />Text Message:<!--<br /><span class="titleNote">leave blank for default message</span>--></td>
            <td align="left" class="bodyPlain"><textarea name="txtMsgSubscribe" id="txtMsgSubscribe" style="width:320px;" rows="8"><?php print $prefs['txtMsgSubscribe']; ?></textarea></td>
            </tr><tr>
            <td align="right" valign="top">Default Response <br />Text Message:<!--<br /><span class="titleNote">leave blank for default message</span>--></td>
            <td align="left" class="bodyPlain"><textarea name="txtMsgDefReply" id="txtMsgDefReply" style="width:320px;" rows="8"><?php print $prefs['txtMsgDefReply']; ?></textarea></td>
            </tr>
            <?php } ?>
            <tr>
            <td valign="top" align="right" class="bodyBold">Text Message Disclaimer:<br /><span class="titleNote">shown on sign-up forms</span></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="txtMsgDisclaimer" id="txtMsgDisclaimer" style="width:320px;" rows="3"><?php print $prefs['txtMsgDisclaimer']; ?></textarea></td>
            </tr>
            <?php $setupPrefs['Text&nbsp;Msg'].=ob_get_clean();
        }

         //check for user account settings
         if((accessData('structure','loginPages') || accessData('accountsActive') || accessData('accountsSubscriptionsOffsite') || accessData('accountsSubscriptionsSendEmail') || accessData('accountsSubscriptionsSendFile')) 
         && !$_SESSION['forcePrefs']['noAcctPrefs']){ ob_start();  ?>
            <!--<tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
               <?php if(accessData('accountMemberships')){ ?>
               <tr><td colspan="2"><div style="margin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;">User Accounts</div></td></tr>
               <?php } 
            if(accessData('accountAdminEmailAlerts') || accessData('accountsSubscriptionsSendEmail') || accessData('accountApprovalReq') || $_SESSION['forcePrefs']['acctAlertEmail']/* || !accessData('accountsSubscriptionsOnly')*/ ){ ?>
               <tr>
               <td valign="top" align="right" class="bodyBold"><nobr><?php print accessData('accountsSubscriptionsOnly')?'Signup':'Account'; ?> Alerts Email:
               <br /><span class="titleNote">user <?php print accessData('accountsSubscriptionsOnly')?'signup':'account'; ?> alerts recipient</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><input type="text" name="acctAlertEmail__enc" id="acctAlertEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['acctAlertEmail']); ?>" /></td>
               </tr><?php } if(!accessData('accountsSubscriptionsOnly')){ ?>
               <tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Account Active Timeout:<br /><span 
               class="titleNote">idle minutes until auto-logout;<br />leave empty for system default</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><input type="text" name="acctTimeout" id="acctTimeout" style="width:50px;" value="<?php print $prefs['acctTimeout']; ?>" /></td>
               </tr><?php if(accessData('structure','sslPages') && !@$_SESSION['sitePanels']['_usracts']['hideAcctHttpsPrefs']){ ?><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Account Login Security:<br /><span class="titleNote">make pages secure before<br />showing user account access</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><?php if(accessData('accountPmtDataUpdate')){ #if the user is allowed to modify saved payment info via the account control panel, then FORCE SSL for account screens
            ### NOTE THAT THIS COULD BE LEFT AS OPTIONAL - THE ACCOUNT JAVASCRIPT WILL FORCE SSL WHEN ACCESSING THE ACCOUNT PAYMENT UPDATE CONTROL PANEL ### ?>
               YES (non-editable)<input type="hidden" name="acctReqHttps" id="acctReqHttps" value="1" />
               <?php }else{ ?><input type="radio" name="acctReqHttps" id="acctReqHttps1" value=""<?php if(!$prefs['acctReqHttps'] || $prefs['acctReqHttps']=='no'){print ' checked';} ?> />
               <label for="acctReqHttps1">No </label> &nbsp; <input type="radio" name="acctReqHttps" id="acctReqHttps2" value="1"<?php if($prefs['acctReqHttps']=='1'){print ' checked';} ?> /> 
               <label for="acctReqHttps2">Yes</label><?php } ?></td>
               </tr><?php } ?><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Login Message:<br /><span class="titleNote">optional<!-- message displayed on<br />user account home screen--></span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><textarea name="acctLoginMsg__html" id="acctLoginMsg__html" style="width:320px;" rows="4"><?php print $prefs['acctLoginMsg']; ?></textarea></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Signup Message:<br /><span class="titleNote">optional<!-- message displayed on<br />user account home screen--></span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><textarea name="acctSignupMsg__html" id="acctSignupMsg__html" style="width:320px;" rows="4"><?php print $prefs['acctSignupMsg']; ?></textarea></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Home Message:<br /><span class="titleNote">optional<!-- message displayed on<br />user account home screen--></span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><textarea name="acctHomeMsg__html" id="acctHomeMsg__html" style="width:320px;" rows="4"><?php print $prefs['acctHomeMsg']; ?></textarea></td>
               </tr><?php if(accessData('accountApprovalReq')){ #add approval process prefs if membership requires approval ?>
               <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
               <tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Pending Message:<br /><span class="titleNote">message shown to users<br />after initial account signup<br />explaining the account<br />approval process</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><textarea name="acctPendingMessage__html" id="acctPendingMessage__html" style="width:320px;" rows="6"><?php print $prefs['acctPendingMessage']; ?></textarea></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Approval Subject:</nobr></td>
               <td valign="top" align="left" class="bodyPlain"><input type="text" name="acctApprovedSubject" id="acctApprovedSubject" style="width:320px;" value="<?php print $prefs['acctApprovedSubject']; ?>" /></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Approval Message:<br /><span class="titleNote">message sent when user<br />accounts are first approved<br />*LEAVE BLANK for no message</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><textarea name="acctApprovedMessage" id="acctApprovedMessage" style="width:320px;" rows="6"><?php print $prefs['acctApprovedMessage']; ?></textarea></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Denial Subject:</nobr></td>
               <td valign="top" align="left" class="bodyPlain"><input type="text" name="acctDeniedSubject" id="acctDeniedSubject" style="width:320px;" value="<?php print $prefs['acctDeniedSubject']; ?>" /></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Acct Denial Message:<br /><span class="titleNote">message sent when user<br />accounts are denied<br />*LEAVE BLANK for no message</span></nobr></td>
               <td valign="top" align="left" class="bodyPlain"><textarea name="acctDeniedMessage" id="acctDeniedMessage" style="width:320px;" rows="6"><?php print $prefs['acctDeniedMessage']; ?></textarea></td>
               </tr><tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
            <?php } if(accessData('accountMemberships')){ #add membership info if needed 
               $memTitle=accessData('accountMembershipTitleShort')?accessData('accountMembershipTitleShort'):accessData('accountMembershipTitle'); ?>
            <!--<tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
               <tr><td colspan="2"><div style="margin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;"><?php print accessData('accountMembershipTitle'); ?></div></td></tr>
               <?php if(accessData('accountMembershipRenewalType')=='manual'){ #SETUP inputs for manual membership payment system 
               if(!accessData('accountMembershipOptsDB')){ ?>
               <tr>
               <td valign="top" align="right" class="bodyBold"><nobr><?php print $memTitle; ?> Cost:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">first-time signup pricing</span></nobr></td>
               <td valign="top" align="left"><span style="color:#990000;">$</span> <input type="text" name="memCost" id="memCost" style="width:41px;" value="<?php print $prefs['memCost']; ?>" /> 
               <!--<span style="font-weight:normal;">(whole numbers only)</span></td>-->
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Renewal Discount:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">optional discount percent<br />for subscription renewal</span></nobr></td>
               <td valign="top" align="left"><input type="text" name="memRenewalDiscount" id="memRenewalDiscount" style="width:35px;" value="<?php print $prefs['memRenewalDiscount']; ?>" /> <span style="color:#990000;">%</span>
               <!--<span style="font-weight:normal;">(whole numbers only)</span>--></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr><?php print $memTitle; ?> Months:<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;">months of membership<br />received per payment<br />(blank for no-expire)</span></nobr></td>
               <td valign="top" align="left"><input type="text" name="memMonths" id="memMonths" style="width:35px;" value="<?php print $prefs['memMonths']; ?>" />
               <!--<span style="font-weight:normal;">(whole numbers only)</span>--></td>
               </tr>
               <?php } ?><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Reminder Intervals:<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;">Weeks ahead of expiration<br />that renewal reminder emails<br />are sent - comma separated</span></nobr></td>
               <td valign="top" align="left"><input type="text" name="memReminderInt" id="memReminderInt" style="width:55px;" value="<?php print $prefs['memReminderInt']; ?>" />
               <span style="font-weight:normal;">(don't include zero)</span></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Reminder Message:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">
               Membership expiration<br />reminder email message<br /><span style="color:#ff0000;">BE SURE TO INCLUDE<br /><strong>expires in ## weeks</strong><br />SOMEWHERE IN YOUR TEXT</span></span></nobr></td>
               <td valign="top" align="left">
               <textarea name="memReminderMsg" id="memReminderMsg" style="width:320px;" rows="9"><?php print $prefs['memReminderMsg']; ?></textarea>
               </td>
               </tr><!--close-memReminderMsg-->
               <?php }elseif(@strpos(accessData('accountMembershipRenewalType'),'auto')!==false){ #SETUP inputs for auto renewing membership payment system
               if(!accessData('accountMembershipOptsDB')){ $memFreqOpts=accessData('accountMembershipRenewalFreq');
               if(accessData('accountMembershipFreeTrialDays')){ ?>
               <tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>New <?php print $memTitle; ?> <br />Auto Free Trial Days:<!--<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;"></span>--></nobr></td>
               <td valign="middle" align="left"> <input type="text" name="memFreeTrialDays" id="memFreeTrialDays" style="width:23px;" value="<?php print $prefs['memFreeTrialDays']; ?>" /> <span style="color:#990000;font-weight:normal;">days &nbsp;(0 for no auto free trial)</span></td>
               </tr><?php if(accessData('accountMembershipFreeTrialTerms')){ ?><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>New <?php print $memTitle; ?> <br />Free Trial Terms:<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;"><strong>TERMS CONTENT REQUIRED</strong><br />shown for promo &amp; auto trials<br />Merge Tags: #MEMCOST#<br />#TRIALDAYS#,#TRIALEND#</span></nobr></td>
               <td valign="top" align="left">  <textarea name="memFreeTrialTerms__html" id="memFreeTrialTerms__html" style="width:320px;" rows="9"><?php print $prefs['memFreeTrialTerms']; ?></textarea></td>
               </tr><tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>New <?php print $memTitle; ?> Free Trial <br />Acknowledgement Checkbox:<!--<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;"></span>--></nobr></td>
               <td valign="middle" align="left"> <input type="text" name="memFreeTrialCheckbox" id="memFreeTrialCheckbox" style="width:210px;" value="<?php print $prefs['memFreeTrialCheckbox']; ?>" /> <span style="color:#990000;font-weight:normal;">&ldquo;I Agree&rdquo; is default</span></td>
               </tr><?php if(accessData('estoreActive')&&!empty(accessData('accountMembershipFreeTrialDefault'))&&!empty(accessData('accountCheckPostPurchase'))){ ?><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Store Product Add-On Free <br /><?php print $memTitle; ?> Trial Offer:<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;"><strong>TERMS CONTENT REQUIRED</strong><br />shown for store products <br />also offering a free trial<br />Merge Tags: #MEMCOST#<br />#TRIALDAYS#,#TRIALEND#</span></nobr></td>
               <td valign="top" align="left">  <textarea name="memFreeTrialOfferTerms__html" id="memFreeTrialOfferTerms__html" style="width:320px;" rows="9"><?php print $prefs['memFreeTrialOfferTerms']; ?></textarea></td>
               </tr><?php } ?>
               <?php }
               } 
               
               if($memFreqOpts['Monthly']){ ?><tr>
                  <td valign="middle" align="right" class="bodyBold"><nobr>Monthly Subscription Button Title:</nobr></td>
                  <td valign="middle" align="left"><input type="text" name="memBtnMonthly" id="memBtnMonthly" style="width:320px;" value="<?php print $prefs['memBtnMonthly']; ?>" /></td>
                  </tr><?php } if($memFreqOpts['Yearly']||$memFreqOpts['Annual']){ ?><tr>
                  <td valign="middle" align="right" class="bodyBold"><nobr>Annual Subscription Button Title:</nobr></td>
                  <td valign="middle" align="left"><input type="text" name="memBtnAnnual" id="memBtnAnnual" style="width:320px;" value="<?php print $prefs['memBtnAnnual']; ?>" /></td>
                  </tr>
                  <?php }
               
               if($memFreqOpts['Monthly']){ ?>
               <tr>
               <td valign="middle" align="right" class="bodyBold"><nobr><?php print $memTitle; ?> Monthly Cost:
               <!--<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">blank for no monthly option</span>--></nobr></td>
               <td valign="middle" align="left"><span style="color:#990000;">$</span> <input type="text" name="memCostMonthly" id="memCostMonthly" style="width:48px;" value="<?php print $prefs['memCostMonthly']; ?>" /> 
               <?php if(!empty(accessData('accountCheckPostPurchase'))){ print ' &rsaquo; <a href="'.siteHostURL().'/estore?mem=monthly" class="bodySmallHot" target="_blank">'.siteHostURL().'/estore?mem=monthly</a>'; } #DBH ?>
               <!--<span style="font-weight:normal;">(whole numbers only)</span>--></td>
               </tr><?php } if($memFreqOpts['Yearly']||$memFreqOpts['Annual']){ ?>
               <tr>
               <td valign="middle" align="right" class="bodyBold"><nobr><?php print $memTitle; ?> Annual Cost:
               <!--<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">blank for no annual option</span>--></nobr></td>
               <td valign="middle" align="left"><span style="color:#990000;">$</span> <input type="text" name="memCostAnnual" id="memCostAnnual" style="width:48px;" value="<?php print $prefs['memCostAnnual']; ?>" /> 
               <?php if(!empty(accessData('accountCheckPostPurchase'))){ print ' &rsaquo; <a href="'.siteHostURL().'/estore?mem=annual" class="bodySmallHot" target="_blank">'.siteHostURL().'/estore?mem=annual</a>'; } #DBH ?>
               <!--<span style="font-weight:normal;">(whole numbers only)</span>--></td>
               </tr><?php } } //accountMembershipOptsDB and annual renewal option 
               if(!accessData('accountMembershipFixedPrices')){ ?>
               <tr>
               <td valign="middle" align="right" class="bodyBold">New <?php print $memTitle; ?> Discount:</td>
               <td valign="middle" align="left"> <input type="text" name="memCostDiscount" id="memCostDiscount" style="width:43px;" value="<?php print $prefs['memCostDiscount']; ?>" /> <span style="color:#990000;">%</span>
               &nbsp; &nbsp; <a href="javascript:memDirLinkDiscount();" class="cssBtn">Generate Direct Link Only Discount</a>
               <script>
                  var siteHost='<?php print siteHostURL(); ?>';
                  function memDirLinkDiscount(){
                     discAmt = prompt("Please enter a discount percent (number only)","");
                     if(discAmt==null){return;} //user canceled
                     discEnd = prompt("Please enter a discount end date (dd/mm/yy)","");
                     if(discEnd==null){return;} //user canceled
                     prompt("URL for "+discAmt+"% off monthly membership:",siteHost+'/estore?mem=dscLk'+btoa('monthly|'+discAmt+'|'+discEnd));
                     prompt("URL for "+discAmt+"% off annual membership:",siteHost+'/estore?mem=dscLk'+btoa('annual|'+discAmt+'|'+discEnd));
                     
                  }
               </script>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>New <?php print $memTitle; ?> Discount<br />Promo Callout Message:<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;">shown if discount amount set</span></nobr></td>
               <td valign="top" align="left">  <textarea name="memCostDiscountMsg__html" id="memCostDiscountMsg__html" style="width:320px;" rows="3"><?php print $prefs['memCostDiscountMsg']; //11-20-23 added for DBH ?></textarea></td>
               </tr>
               <tr>
                  <td align="right">Membership Renewal Price:<br /><span class="titleNote">renew at original or current price <br />(discounts are always one-time)</span></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="memRenewalPrice" id="memRenewalPrice1" value="original"<?php if(!$prefs['memRenewalPrice'] || $prefs['memRenewalPrice']=='original'){print ' checked';} ?> />
                  <label for="memRenewalPrice1">Original </label> &nbsp; <input type="radio" name="memRenewalPrice" id="memRenewalPrice2" value="current"<?php if($prefs['memRenewalPrice']=='current'){print ' checked';} ?> /> 
                  <label for="memRenewalPrice2">Current</label></td>
                  </tr>  
               <tr>
               <?php }} //close accountMembershipFixedPrices and accountMembershipRenewalType==auto
               if(accessData('accountMembershipStoreDiscounts') && !accessData('accountMembershipOptsDB')){ ?>
               <tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>Member Store Discount:<!--<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;"></span>--></nobr></td>
               <td valign="middle" align="left"> <input type="text" name="memDiscount" id="memDiscount" style="width:43px;" value="<?php print $prefs['memDiscount']; ?>" /> <span style="color:#990000;">%</span>
               </tr>
               <?php } ?>
               <td align="right">Membership is Taxable:</td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="memTaxable" id="memTaxable1" value="no"<?php if(!$prefs['memTaxable'] || $prefs['memTaxable']=='no'){print ' checked';} ?> />
               <label for="memTaxable1">No </label> &nbsp; <input type="radio" name="memTaxable" id="memTaxable2" value="yes"<?php if($prefs['memTaxable']=='yes'){print ' checked';} ?> /> 
               <label for="memTaxable2">Yes</label></td>
               </tr> <?php //5-23-24 - membership disabled currently not used 
               /*<tr>
               <td align="right">Membership Signup Disabled:<br /><span class="titleNote">prevents member signup or renewal</span></td>
               <td valign="top" align="left" class="bodyPlain"><input type="radio" name="memSignupDisabled" id="memSignupDisabled1" value="no"<?php if(!$prefs['memSignupDisabled'] || $prefs['memSignupDisabled']=='no'){print ' checked';} ?> />
               <label for="memSignupDisabled1">No </label> &nbsp; <input type="radio" name="memSignupDisabled" id="memSignupDisabled2" value="yes"<?php if($prefs['memSignupDisabled']=='yes'){print ' checked';} ?> /> 
               <label for="memSignupDisabled2">Yes</label></td>
               </tr> */ ?>
               <tr>
               <td valign="middle" align="right">Hide <?php print $memTitle; ?> Status &amp;&nbsp;<br />Subscribe Options Callout:</td>
               <td valign="middle" align="left" class="bodyPlain"><input type="radio" name="memDevMode" id="memDevMode1" value="no"<?php if(!$prefs['memDevMode'] || $prefs['memDevMode']=='no'){print ' checked';} ?> />
               <label for="memDevMode1">No </label> &nbsp; <input type="radio" name="memDevMode" id="memDevMode2" value="yes"<?php if($prefs['memDevMode']=='yes'){print ' checked';} ?> /> 
               <label for="memDevMode2">Yes</label></td>
               </tr><?php if(accessData('accountMembershipSignupInAcct')){ ?><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Account Homepage&nbsp;<br />Membership Promo Text:<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;">promote membership signup from <br />within account for non-members</span></nobr></td>
               <td valign="top" align="left">
               <textarea name="memAcctPromoMsg__html" id="memAcctPromoMsg__html" style="width:320px;" rows="6"><?php print $prefs['memAcctPromoMsg']; ?></textarea>
               </td>
               </tr><?php } ?>
               <tr>
               <td valign="top" align="right" class="bodyBold"><nobr>Membership Purchase&nbsp;<br />Extra Receipt Message:<br />
               <span style="font-weight:normal;font-size:10px;color:#BA713B;">added to receipt footer <br />when a membership is <br />purchased or renewed</span></nobr></td>
               <td valign="top" align="left">
               <textarea name="memAutoRenewMsg__html" id="memAutoRenewMsg__html" style="width:320px;" rows="6"><?php print $prefs['memAutoRenewMsg']; ?></textarea>
               </td>
               </tr>
               <tr>
                  <td align="right" valign="top">Post Store Checkout&nbsp;<br /> <?php print $memTitle; ?> Offer:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">for non <?php print strtolower($memTitle); ?> <br />store purchases</span></td>
                  <td align="left" class="bodyPlain"><textarea name="orderMemOffer__html" id="orderMemOffer__html" style="width:320px;" rows="6"><?php print $prefs['orderMemOffer']?$prefs['orderMemOffer']:''; ?></textarea></td>
               </tr>
               <tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Membership Alert Email:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;">email address for new or<br />renewing member alerts</span></nobr></td>
                  <td valign="top" align="left"><input type="text" name="memAlertEmail__enc" id="memAlertEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['memAlertEmail']); ?>" /></td>
               </tr><!--close-memAlertEmail-->
         <?php } } if(accessData('accountMessagingSystem')){
               if(accessData('accountMemberships') || !empty($_SESSION['sitePanels']['_usracts']['subscriptionOpts']) || accessData('accountsSubscriptionsOffsite')){ ?>
               <tr><td colspan="2"><div style="margin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;">Account Messaging</div></td></tr>
               <?php } ?>
               <tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>Message Subject:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="middle" align="left"><input type="text" name="acctMsgSubject" id="acctMsgSubject" style="width:320px;" value="<?php print $prefs['acctMsgSubject']; ?>" /></td>
               </tr><tr>
               <td valign="middle" align="right" class="bodyBold"><nobr> Recipient Name:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="middle" align="left"><input type="text" name="acctMsgName" id="acctMsgName" style="width:320px;" value="<?php print $prefs['acctMsgName']; ?>" /></td>
               </tr><tr>
               <td valign="middle" align="right" class="bodyBold"><nobr> Recipient Email:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="middle" align="left"><input type="text" name="acctMsgEmail__enc" id="acctMsgEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['acctMsgEmail']); ?>" /></td>
               </tr><tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>Reply To Email:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="middle" align="left"><input type="text" name="acctMsgSendEmail__enc" id="acctMsgSendEmail__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['acctMsgSendEmail']); ?>" /></td>
               </tr><tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>Reply Email Pswd:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="middle" align="left"><input type="text" name="acctMsgSendPwd__enc" id="acctMsgSendPwd__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['acctMsgSendPwd']); ?>" /></td>
               </tr><tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>Reply Email Server:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="middle" align="left"><input type="text" name="acctMsgSendSrv__enc" id="acctMsgSendSrv__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['acctMsgSendSrv']); ?>" /></td>
               </tr><tr>
               <td valign="middle" align="right" class="bodyBold"><nobr>User Alert Subject:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="middle" align="left"><input type="text" name="acctMsgRespSubject" id="acctMsgRespSubject" style="width:320px;" value="<?php print $prefs['acctMsgRespSubject']; ?>" /></td>
               </tr><tr>
               <td valign="top" align="right" class="bodyBold"><nobr>User Alert Message:<br /><span style="font-weight:normal;font-size:10px;color:#BA713B;"></span></nobr></td>
               <td valign="top" align="left"><textarea name="acctMsgAnsMsg__html" id="acctMsgAnsMsg__html" style="width:320px;" rows="6"><?php print $prefs['acctMsgAnsMsg']; ?></textarea></td>
               </tr>
            <?php }
            if(!empty($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])||accessData('accountsSubscriptionsOffsite')){
               if(accessData('accountMemberships') || accessData('accountMessagingSystem')){ ?>
                     <!--<tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
                     <tr><td colspan="2"><div style="margin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;">Subscriptions</div></td></tr>
               <?php }
                  //setup external mailing list API variable inputs
               if(accessData('accountsSubscriptionsOffsite')){ 
               switch(accessData('accountsSubscriptionsOffsite')){
                  case 'mailchimp': ?><tr>
                     <td valign="top" align="right" class="bodyBold"><nobr>MailChimp API Key:<br /><span class="titleNote">for mailing list signup</span></nobr></td>
                     <td valign="top" align="left" class="bodyPlain"><input type="text" name="mailchimpAPI__enc" id="mailchimpAPI__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['mailchimpAPI']); ?>" /></td>
                     </tr><tr>
                     <td valign="top" align="right" class="bodyBold"><nobr>MailChimp List ID:<br /><span class="titleNote">for mailing list signup</span></nobr></td>
                     <td valign="top" align="left" class="bodyPlain"><input type="text" name="mailchimpListID__enc" id="mailchimpListID__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['mailchimpListID']); ?>" /></td>
                     </tr><?php if(accessData('accountMemberships')){ ?><tr>
                     <td valign="top" align="right" class="bodyBold"><nobr>Member Specific List ID:<br /><span class="titleNote">active member mailing list</span></nobr></td>
                     <td valign="top" align="left" class="bodyPlain"><input type="text" name="mailchimpMemListID__enc" id="mailchimpMemListID__enc" style="width:320px;" value="<?php print decryptData(accessData('encstr'),$prefs['mailchimpMemListID']); ?>" /></td>
                     </tr>
                     <?php } ?><tr>
                     <td valign="top" align="right" class="bodyBold"><nobr>MailChimp Audience Tag:<br /><span class="titleNote">optional tag sent with signup</span></nobr></td>
                     <td valign="top" align="left" class="bodyPlain"><input type="text" name="mailchimpTag" id="mailchimpTag" style="width:320px;" value="<?php print $prefs['mailchimpTag']; ?>" /></td>
                     </tr><?php ; break;
                  case 'constantcontact': break;
                  case 'madmimi': break;
               } } 
               //setup signup confirmation email message
               if(!empty($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])){
                  if(accessData('accountsSubscriptionsSendEmail') && (accessData('accountsSubscriptionsOffsite') || !accessData('accountsSubscriptionsOnly'))){ ?>
                     <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>
                  <?php } 
                  foreach($_SESSION['sitePanels']['_usracts']['subscriptionOpts'] as $subscCol => $subscTitle){
                     if(count($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])==1 || $subscCol=='newsletter'){ ?>
                           <tr>
                              <td valign="top" align="right" class="bodyBold"><nobr><?php print $subscTitle; ?> Signup <br />Checkbox Title:</td>
                              <td valign="top" align="left" class="bodyPlain"><textarea name="acctSignupCheckboxMsg" id="acctSignupCheckboxMsg" style="width:320px;" rows="2"><?php print $prefs['acctSignupCheckboxMsg']; ?></textarea></td>
                              </tr>
                  <?php }elseif(strpos($subscCol,'|')===false){ ?>
                        <tr>
                              <td valign="top" align="right" class="bodyBold"><nobr><?php print $subscTitle.' '; ?> Signup <br />Checkbox Title:<br /><span class="titleNote">email subscription signup</span></nobr></td>
                              <td valign="top" align="left" class="bodyPlain"><textarea name="<?php print $subscCol; ?>CheckboxMsg" id="<?php print $subscCol; ?>CheckboxMsg" style="width:320px;" rows="2"><?php print $prefs[$subscCol.'CheckboxMsg']; ?></textarea></td>
                              </tr>
                  <?php } }
                  if(count($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])>0){ ?>
                     <tr>
                        <td valign="top" align="right" class="bodyBold"><nobr><?php print count($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])>1?'General Subscription':$subscTitle.' Signup'; ?> 
                        <br />Confirmation Message:<br /><span class="titleNote">on-site alert displayed<br />when signup is complete<?php 
                        if(count($_SESSION['sitePanels']['_usracts']['subscriptionOpts'])>1){ ?><br />use <strong>#LIST#</strong> keyword for<br />signup title replacement<?php } ?></span></nobr></td>
                        <td valign="top" align="left" class="bodyPlain"><textarea name="acctSignupAlertMsg" id="acctSignupAlertMsg" style="width:320px;" rows="8"><?php print $prefs['acctSignupAlertMsg']; ?></textarea></td>
                        </tr>
                  <?php }
               }

               if(accessData('accountsSubscriptionsSendEmail')){ ?>
                  <tr>
                  <td align="right">Send Signup<br />Confirmation Email:</td>
                  <td valign="top" align="left" class="bodyPlain"><input type="radio" name="acctSignupEmailSend" id="acctSignupEmailSend1" value="no"<?php if(!$prefs['acctSignupEmailSend'] || $prefs['acctSignupEmailSend']=='no'){print ' checked';} ?> />
                  <label for="acctSignupEmailSend1">No </label> &nbsp; <input type="radio" name="acctSignupEmailSend" id="acctSignupEmailSend2" value="yes"<?php if($prefs['acctSignupEmailSend']=='yes'){print ' checked';} ?> /> 
                  <label for="acctSignupEmailSend2">Yes</label></td>
                  </tr><tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Signup Confirmation<br />Email Subject:<!--<br /><span class="titleNote">*LEAVE BLANK for no email</span>--></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><input type="text" name="acctSignupSubject" id="acctSignupSubject" style="width:320px;" value="<?php print $prefs['acctSignupSubject']; ?>" /></td>
                  </tr><tr>
                  <td valign="top" align="right" class="bodyBold"><nobr>Signup Confirmation<br />Email Message:<br /><span class="titleNote">sent once signup is complete<br />*LEAVE BLANK for no email</span></nobr></td>
                  <td valign="top" align="left" class="bodyPlain"><textarea name="acctSignupEmailMsg" id="acctSignupEmailMsg" style="width:320px;" rows="9"><?php print $prefs['acctSignupEmailMsg']; ?></textarea></td>
                  </tr>
                  <?php //setup signup confirmation email file
                  if(accessData('accountsSubscriptionsSendFile')){ ?>
                     <!--<tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
                     <tr>
                     <td valign="top" align="right" class="bodyBold"><nobr>Signup Confirmation<br />Email Attached File:<br /><span class="titleNote">drawn from the file library &amp;<br />sent once signup is complete</span></nobr></td>
                     <td valign="top" align="left" class="bodyPlain"><select name="acctSignupSendFile" id="acctSignupSendFile" style="width:320px;"><option value="">-- No File Selected --</option><?php 
                     $fRes=processDB('query',"SELECT * FROM `".($_SESSION['sitePanels']['_file_uploads']?'_file_uploads':'_media_uploads')."` WHERE `isMedia`!='1' AND `libfile_1`!='' ORDER BY `title` ASC");
                     while($fRow=processDB('assoc',$fRes)){
                        print '<option value="'.$fRow['libfile_1'].'"'.($prefs['acctSignupSendFile']==$fRow['libfile_1']?' selected':'').'>'.($fRow['title']?$fRow['title']:basename($fRow['libfile_1'])).'</option>'; 
                     }
                     ?></select></td>
                     </tr>
               <?php } 
            }
                  
         } 
         $acctPrefsTitle=accessData('accountsTabTitle')?accessData('accountsTabTitle'):((accessData('accountMemberships')?'Accounts':'User Accounts').(accessData('accountMemberships')?(accessData('accountMembershipTitle')?'/'.accessData('accountMembershipTitle'):'/Membership'):''));
         $setupPrefs[$acctPrefsTitle]=ob_get_clean(); } 
         //check for podcast settings
         if($_SESSION['forcePrefs']['podcasts']||table_exists('podcasts')||table_exists('podcast')){ ob_start(); # 9/3/21 - inputs updated for Dog Bone Podcast ?>
		 	<!--<tr>
            <td colspan="2"><div style="margin:5px 0px 5px 0px;padding:5px;background:#e8ecf2;color:#00346f;text-align:center;width:456px;">iTunes Podcast Integration</div></td>
            </tr>
            <tr><td colspan="2"><div style="border-top:1px solid #aaaaaa;margin-top:5px;height:5px;"></div></td></tr>-->
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Info Email:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastEmail__enc" id="podcastEmail__enc" style="width:350px;" value="<?php print decryptData(accessData('encstr'),$prefs['podcastEmail']); ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Author/Owner:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastAuthor" id="podcastAuthor" style="width:350px;" value="<?php print $prefs['podcastAuthor']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Title:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastTitle" id="podcastTitle" style="width:350px;" value="<?php print $prefs['podcastTitle']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Subtitle:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="podcastSubtitle" id="podcastSubtitle" style="width:350px;" rows="3"><?php print $prefs['podcastSubtitle']; ?></textarea></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Description:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="podcastDescription" id="podcastDescription" style="width:350px;" rows="12"><?php print $prefs['podcastDescription']; ?></textarea></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Image URL:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastImage" id="podcastImage" style="width:350px;" value="<?php print $prefs['podcastImage']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Feed URL:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastFeedURL" id="podcastFeedURL" style="width:350px;" value="<?php print $prefs['podcastFeedURL']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Apple Podcast URL:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastAppleURL" id="podcastAppleURL" style="width:350px;" value="<?php print $prefs['podcastAppleURL']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Android Podcast URL:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastAndroidURL" id="podcastAndroidURL" style="width:350px;" value="<?php print $prefs['podcastAndroidURL']; ?>" /></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Google Podcast URL:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastGoogleURL" id="podcastGoogleURL" style="width:350px;" value="<?php print $prefs['podcastGoogleURL']; ?>" /></td>
            </tr><!--<tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Categories:<br /><span class="titleNote">comma separated</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain">
            <textarea name="podcastCategories" id="podcastCategories" style="width:300px;" rows="3"><?php #print $prefs['podcastCategories']; ?></textarea></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Keywords:<br /><span class="titleNote">comma separated</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain">
            <textarea name="podcastKeywords" id="podcastKeywords" style="width:300px;" rows="3"><?php #print $prefs['podcastKeywords']; ?></textarea></td>
            </tr>--><tr>
            <td align="right" class="bodyBold"><nobr>Apple Podcast Category:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="podcastAppleCat" id="podcastAppleCat">
            <?php
            $pcCatOpts=array("Arts",
            "Arts &gt; Books",
            "Arts &gt; Design",
            "Arts &gt; Fashion &amp; Beauty",
            "Arts &gt; Food",
            "Arts &gt; Performing Arts",
            "Arts &gt; Visual Arts",
            "Business",
            "Business &gt; Careers",
            "Business &gt; Entrepreneurship",
            "Business &gt; Investing",
            "Business &gt; Management",
            "Business &gt; Marketing",
            "Business &gt; Non-Profit",
            "Comedy",
            "Comedy &gt; Comedy Interviews",
            "Comedy &gt; Improv",
            "Comedy &gt; Stand-Up",
            "Education",
            "Education &gt; Courses",
            "Education &gt; How To",
            "Education &gt; Language Learning",
            "Education &gt; Self-Improvement",
            "Fiction",
            "Fiction &gt; Comedy Fiction",
            "Fiction &gt; Drama",
            "Fiction &gt; Science Fiction",
            "Government",
            "Health &amp; Fitness",
            "Health &amp; Fitness &gt; Alternative Health",
            "Health &amp; Fitness &gt; Fitness",
            "Health &amp; Fitness &gt; Medicine",
            "Health &amp; Fitness &gt; Mental Health",
            "Health &amp; Fitness &gt; Nutrition",
            "Health &amp; Fitness &gt; Sexuality",
            "History",
            "Kids &amp; Family",
            "Kids &amp; Family &gt; Education for Kids",
            "Kids &amp; Family &gt; Parenting",
            "Kids &amp; Family &gt; Pets &amp; Animals",
            "Kids &amp; Family &gt; Stories for Kids",
            "Leisure",
            "Leisure &gt; Animation &amp; Manga",
            "Leisure &gt; Automotive",
            "Leisure &gt; Aviation",
            "Leisure &gt; Crafts",
            "Leisure &gt; Games",
            "Leisure &gt; Hobbies",
            "Leisure &gt; Home &amp; Garden",
            "Leisure &gt; Video Games",
            "Music",
            "Music &gt; Music Commentary",
            "Music &gt; Music History",
            "Music &gt; Music Interviews",
            "News",
            "News &gt; Business News",
            "News &gt; Daily News",
            "News &gt; Entertainment News",
            "News &gt; News Commentary",
            "News &gt; Politics",
            "News &gt; Sports News",
            "News &gt; Tech News",
            "Religion &amp; Spirituality",
            "Religion &amp; Spirituality &gt; Buddhism",
            "Religion &amp; Spirituality &gt; Christianity",
            "Religion &amp; Spirituality &gt; Hinduism",
            "Religion &amp; Spirituality &gt; Islam",
            "Religion &amp; Spirituality &gt; Judaism",
            "Religion &amp; Spirituality &gt; Religion",
            "Religion &amp; Spirituality &gt; Spirituality",
            "Science",
            "Science &gt; Astronomy",
            "Science &gt; Chemistry",
            "Science &gt; Earth Sciences",
            "Science &gt; Life Sciences",
            "Science &gt; Mathematics",
            "Science &gt; Natural Sciences",
            "Science &gt; Nature",
            "Science &gt; Physics",
            "Science &gt; Social Sciences",
            "Society &amp; Culture",
            "Society &amp; Culture &gt; Documentary",
            "Society &amp; Culture &gt; Personal Journals",
            "Society &amp; Culture &gt; Philosophy",
            "Society &amp; Culture &gt; Places &amp; Travel",
            "Society &amp; Culture &gt; Relationships",
            "Sports",
            "Sports &gt; Baseball",
            "Sports &gt; Basketball",
            "Sports &gt; Cricket",
            "Sports &gt; Fantasy Sports",
            "Sports &gt; Football",
            "Sports &gt; Golf",
            "Sports &gt; Hockey",
            "Sports &gt; Rugby",
            "Sports &gt; Running",
            "Sports &gt; Soccer",
            "Sports &gt; Swimming",
            "Sports &gt; Tennis",
            "Sports &gt; Volleyball",
            "Sports &gt; Wilderness",
            "Sports &gt; Wrestling",
            "Technology",
            "True Crime",
            "TV &amp; Film",
            "TV &amp; Film &gt; After Shows",
            "TV &amp; Film &gt; Film History",
            "TV &amp; Film &gt; Film Interviews",
            "TV &amp; Film &gt; Film Reviews",
            "TV &amp; Film &gt; TV Reviews");
            foreach($pcCatOpts as $pcCatOpt){
                print '<option value="'.$pcCatOpt.'"'.($prefs['podcastAppleCat']==$pcCatOpt?' selected':'').'>'.$pcCatOpt.'</option>';
            }
            ?>
            </select></td>
            </tr>
            <tr>
            <td align="right" class="bodyBold"><nobr>Google Podcast Category:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="podcastGoogleCat" id="podcastGoogleCat">
            <?php
            $pcCatOpts=array("Arts",
            "Business",
            "Comedy",
            "Education",
            "Games &amp; Hobbies",
            "Government &amp; Organizations",
            "Health",
            "Kids &amp; Family",
            "Music",
            "News &amp; Politics",
            "Religion &amp; Spirituality",
            "Science &amp; Medicine",
            "Society &amp; Culture",
            "Sports &amp; Recreation",
            "TV &amp; Film",
            "Technology");
            foreach($pcCatOpts as $pcCatOpt){
                print '<option value="'.$pcCatOpt.'"'.($prefs['podcastGoogleCat']==$pcCatOpt?' selected':'').'>'.$pcCatOpt.'</option>';
            }
            ?>
            </select></td>
            </tr><tr>
            <td align="right" class="bodyBold"><nobr>Podcast Type:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><select name="podcastType" id="podcastType">
                <option value="episodic"<?php print $prefs['podcastType']=='episodic'?' selected':''; ?>>Episodic</option>
                <option value="serial"<?php print $prefs['podcastType']=='serial'?' selected':''; ?>>Serial</option>
            </select></td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Max Episodes in Feed:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="number" name="podcastFeedMax" id="podcastFeedMax" style="width:70px;" value="<?php print $prefs['podcastFeedMax']; ?>" /> Leave empty to include all episodes</td>
            </tr><tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Podcast Database Table:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><input type="text" name="podcastTable" id="podcastTable" style="width:70px;" value="<?php print $prefs['podcastTable']; ?>" /> default: podcast</td>
            </tr>
        <?php $setupPrefs['Podcast']=ob_get_clean(); }
        if(accessData('GDPR')){ ob_start(); //7-19-21 added for CavCom - updated 4-23-24 SMEI ?>
            <tr>
            <td valign="middle" align="right" class="bodyBold"><nobr>GDPR Controls Active</nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><input type="radio" name="GDPR_show" id="GDPR_show1" value="no"<?php if(!$prefs['GDPR_show'] || $prefs['GDPR_show']=='no'){print ' checked';} ?> />
            <label for="GDPR_show1">No </label> &nbsp; <input type="radio" name="GDPR_show" id="GDPR_show2" value="yes"<?php if($prefs['GDPR_show']=='yes'){print ' checked';} ?> /> 
            <label for="GDPR_show2">Yes</label></td>
            </tr><tr>
            <td valign="middle" align="right" class="bodyBold"><nobr>GDPR Cookie Policy&nbsp; <br />Page Record ID:</nobr></td>
            <td valign="middle" align="left" class="bodyPlain"><input type="text" name="GDPR_page" id="GDPR_page" style="width:50px;" value="<?php print $prefs['GDPR_page']; ?>" /></td>
            </tr>
            <?php print $pxIDs; //set above ?>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Additional Performance&nbsp; <br />or Customization Scripts:<?php 
            print empty(accessData('trackLocByIP'))?'':'<br /><span class="titleNote">loaded after user consent <br />where opt-in is required</span>'; ?></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="GDPR_performance__html" id="GDPR_performance__html" style="width:320px;" rows="10"><?php print $prefs['GDPR_performance']; ?></textarea></td>
            </tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Additional Analytics&nbsp; <br />or Statistics Scripts:<?php 
            print empty(accessData('trackLocByIP'))?'':'<br /><span class="titleNote">loaded after user consent <br />where opt-in is required</span>'; ?></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="GDPR_analytics__html" id="GDPR_analytics__html" style="width:320px;" rows="10"><?php print $prefs['GDPR_analytics']; ?></textarea></td>
            </tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Additional Advertising&nbsp; <br />or Retargeting Scripts:<?php 
            print empty(accessData('trackLocByIP'))?'':'<br /><span class="titleNote">loaded after user consent <br />where opt-in is required</span>'; ?></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="GDPR_targeting__html" id="GDPR_targeting__html" style="width:320px;" rows="10"><?php print $prefs['GDPR_targeting']; ?></textarea></td>
            </tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Custom GDPR Message:<br /><span class="titleNote">optional - replaces <br />standard message</span></nobr></td>
            <td valign="top" align="left" class="bodyPlain"><textarea name="GDPR_msg__html" id="GDPR_msg__html" style="width:320px;" rows="5"><?php print $prefs['GDPR_msg']; ?></textarea></td>
            </tr>
            <tr>
            <td valign="top" align="right" class="bodyBold"><nobr>Show GDPR Message:</nobr></td>
            <td valign="top" align="left" class="bodyPlain"><a href="/?gdpr=1" target="_blank">Click to preview GDPR message on homepage</a></td>
            </tr>
            <?php $setupPrefs['GDPR']=ob_get_clean();
         }
      } //close $canadaAdmin check 
      //include any custom processing if requested
      $customFile=$_SERVER['DOCUMENT_ROOT'].$GLOBALS['displayFile']."_custom.php";
      if(file_exists($customFile)){require_once($customFile);}
      //now build tabbed preference panes using the created data
		$setupNav=""; $setupTabs=""; $tInc=0; #errorLogArray($_SESSION['hidePrefs']);
		foreach($setupPrefs as $tTitle=>$tContent){
			$tInc++; #error_log($tTitle);
         $hidePrefs=!empty($_SESSION['hidePrefs'][$tTitle])?1:0; //12-4-25 Inspire
			$setupNav.='<li style="margin-right:'.($tInc<count($setupPrefs)?5:0).'px;'.($hidePrefs?'visibility:hidden;width:0px;margin:0;border:none;':'').'"><a href="#sTab'.$tInc.'">'.$tTitle.'</a></li>';
			$setupTabs.='<div id="sTab'.$tInc.'" style="position:relative;">
            <table cellpadding="6" cellspacing="0" align="center"'.($hidePrefs?' style="visibility:hidden;"':'').'>'.$tContent.'</table>
         </div>';
		}
		//output final tabbed content
		print '<div id="setupTabs"><ul>'.$setupNav.'</ul>'.$setupTabs.'</div>';
        ?>
        <!--end tabs-->
        
        <table border="0" cellpadding="0" cellspacing="0" align="center"><tr><td>
        <div align="center" style="margin:12px 0px 40px 0px;">
        	<div align="center" class="cssBtn"><nobr><a href="javascript:document.tableForm.submit();"  onclick="javascript:return document.tableForm.onsubmit();" 
            class="cssBtnHot"><img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;Save&nbsp;Preferences&nbsp;</a></nobr></div>
        </div>
        </td></tr></table>
        
    	</td></tr>
    </table>
	<script language="JavaScript" type="text/javascript">
		//create tabs
		//$("#setupTabs").tabs({select: function(event, ui){$("#curOpenTab").val(ui.index);}<?php #if($_REQUEST["curOpenTab"]){print ', selected:'.$_REQUEST["curOpenTab"];} ?>});
		$("#setupTabs").tabs({activate: function(event, ui){/*alert(ui.newTab.index());*/$("#curOpenTab").val(ui.newTab.index());}<?php if($_REQUEST["curOpenTab"]){print ', active:'.$_REQUEST["curOpenTab"];} ?>});
		$("#prefsTable").css('visibility','visible');
		//make sure all necessary fields have been completed
		frmvalidator = new Validator("tableForm");
		/*frmvalidator.addValidation("referralDiscount","req","Please enter a referral discount");
		frmvalidator.addValidation("referralDiscount","float","The referral discount must be a number");
		frmvalidator.addValidation("imgRemoveInt","req","Please enter an image removal interval");
		frmvalidator.addValidation("imgRemoveInt","float","The image removal interval must be a number");
		frmvalidator.addValidation("advRetouchCost","req","Please enter an advanced retouching cost");
		frmvalidator.addValidation("advRetouchCost","float","The advanced retouching cost must be a number");
		frmvalidator.addValidation("imgCDcost","req","Please enter an image CD cost");
		frmvalidator.addValidation("imgCDcost","float","The image CD cost must be a number");
		frmvalidator.addValidation("salesTax","req","Please enter a sales tax cost");
		frmvalidator.addValidation("salesTax","float","The sales tax must be a number");
		frmvalidator.addValidation("HAsurcharge","req","Please enter a surcharge cost");
		frmvalidator.addValidation("HAsurcharge","float","The surcharge cost must be a number");
		frmvalidator.addValidation("resWarningPPI","req","Please enter an orders waiting alert interval");
		frmvalidator.addValidation("resWarningPPI","numeric","The orders waiting alert interval must be a number");*/
		<?php /*if(table_exists('_estore_items') && accessData('disableAdvancedSetup')!=1){
			if(accessData('checkoutType')=='onsite'  && accessData('estoreSetup','adminAlerts')){ ?>
				frmvalidator.addValidation("ordersWaitingInt","req","Please enter an 'orders waiting alert interval' in your Store preferences");
				frmvalidator.addValidation("ordersWaitingInt","float","The 'orders waiting alert interval' in your Store preferences must be a number");
		<?php } }*/ ?>
        frmvalidator.setAddnlValidationFunction(updatePrefs);
		function updatePrefs(){
            //alert(document.tableForm.bkgdColor1.value);
            //decision=confirm("Are you sure you want to update\nyour site setup preferences?");
            //if(decision){
                $("#updatePrefs").val(1);
                return true;
           // }else{
			//	return false;
			//}
        }
        </script>
	<input type="hidden" name="curOpenTab" id="curOpenTab" value="<?php if($_REQUEST["curOpenTab"]){print $_REQUEST["curOpenTab"];} ?>" />
	<input type="hidden" name="updatePrefs" id="updatePrefs" value="0" />
    <?php $standardControls=ob_get_clean(); if(!accessData('disableStandardSetup')){$body.=$standardControls;}
	
	//SETUP STATS LOGINS
	#$body.='<div class="bodyBoldWarning"> NOTE: statistics programs will open in a new window.</div>';
	/*if($prefs['gaCode']){
    	ob_start(); ?>
		<table width="100%" border="0" cellpadding="6" cellspacing="0" class="borderAll" style="margin-top:20px;border-bottom:none;"><tr>
        <td align="center" class="tableHeader emColor1" style="font-weight:bold;font-size:13px;">Monitor your site statistics</td>
        </tr></table>
        <table width="100%" border="0" cellpadding="6" cellspacing="0" class="borderAll" style="margin-top:0px;">
        <tr class="rowEven">
            <td align="center" valign="top" class="bodyBold" style="padding:20px;">
            <h1 style="margin:0px;"><nobr><!--<span class="emColor1"><?php print $_SERVER['HTTP_HOST']; ?></span> -->Google Analytics Login</nobr></h1>
               <table border="0" cellpadding="0" cellspacing="0" align="center"><tr><td>
                    <div name="adminLogin" id="adminLogin" class="cssBtn" style="margin-top:15px;">
                    <a href="javascript:document.tableForm.action='https://www.google.com/accounts/ServiceLogin?service=analytics';document.tableForm.target='_blank';document.tableForm.submit();" class="cssBtnHot">
                    <img src="/_images/shared/icon_go.gif" border="0" alt="" />&nbsp;<span name="addText" id="addText">Login to Analytics</span>&nbsp;</a>
                    </div>
                </td></tr></table>
            </td></tr></table>
        <!--</form>-->
	<?php $body.=ob_get_clean();
	}*/
	#close the page
	$body.="</div></td>";
}
?>