<?php // CHECK AND SETUP DEFAULT DATABASE TABLES

if(strpos($_SERVER['PHP_SELF'],'/_libs/login.php')!==false){
   $GLOBALS['noInitSetup']=1; require_once(dirname(__FILE__)."/_setup.php");
   checkTableSetup('_site_setup');
   setupInitContent();
}

function checkTableSetup($ckTbl="",$cstTbl=0){
   global $tblHasRows;
   
	$warning="Unable to create default database tables.";
	$failURL="Location: ".siteHostURL()."/_libs/access_router.php?accessArea=error&warning=".urlencode($warning);
   
   //if a custom table to check was sent, set up with only the 'id' field
   if($ckTbl && $cstTbl){
      if(strpos($ckTbl,"_folder__")===0){$tblHasRows=1;}
      else{   
         if(!table_exists($ckTbl)){
            $result=processDB('query',"CREATE TABLE `".$ckTbl."` ( `id` int(10) unsigned NOT NULL auto_increment, PRIMARY KEY  (`id`) ) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
            if(!$result){header($failURL.' ['.$ckTbl.' failed] ');exit;}
         }
         $tblHasRows=processDB('queryRowCt',"SELECT * FROM `".escapeString($ckTbl)."` LIMIT 1"); //also set has rows global for use in some record filtering functions
      }
      return; //always return here if checking a custom table
   }

	if($ckTbl||!isset($_SESSION['dbOK'])){ //if the dbOK session variables hasn't been set yet, check the tables here
	
		//make sure a users table exists
		if((!$ckTbl||$ckTbl=='_users') && !table_exists('_users')){
			$result=@processDB('query',"CREATE TABLE `_users` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `userName` varchar(100) NOT NULL default '',
			  `eAdd` varchar(200) NOT NULL default '',
			  `userID` varchar(200) NOT NULL default '',
			  `userPswd` varchar(200) NOT NULL default '',
			  `userType` varchar(50) NOT NULL default 'User',
			  `privies` text NOT NULL,
			  `hasPrivies` tinyint(1) NOT NULL default '0',
			  `allPrivies` tinyint(1) NOT NULL default '0', 
			  `mfaAccess` text NOT NULL,
			  `mfaLastAuth` int(11) NOT NULL,
			  `reqPwdReset` tinyint(1) NOT NULL default '0', 
			  `tStampPwdReset` int(11) NOT NULL default '0', 
			  `lastPwdReset` int(11) NOT NULL default '0', 
			  `loginFailCt` int(11) NOT NULL default '0', 
			  `tStamp` tinyint(1) NOT NULL default '0', 
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_users failed] ');exit;}
		}
		
		//create a site setup table if it does not yet exist
		if((!$ckTbl||$ckTbl=='_site_setup') && !table_exists('_site_setup')){
			$result=@processDB('query',"CREATE TABLE `_site_setup` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `name` VARCHAR(20),
			  `prefs` TEXT NOT NULL,
			  `tStamp` INT NOT NULL,
			  PRIMARY KEY  (`id`),
			  UNIQUE `prefname` (`name`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_site_setup failed] ');exit;}
			//create the master prefs row and insert default values
			$initPrefs=array('siteTitle'=>'','pageTitles'=>'','gaCode'=>'','description'=>'','keywords'=>'','adminEmail'=>'');
			$result=@processDB('query',"INSERT INTO `_site_setup` (`id`,`name`,`prefs`,`tStamp`) VALUES('0','master','".serialize($initPrefs)."','".time()."')");
			if(!$result){header($failURL.' [_site_setup master_prefs insert failed] ');exit;}
		}
		
		//make sure a global metadata setup table exists if needed
		if(accessData('globalMetaData') && (!$ckTbl||$ckTbl=='_global_metadata') && !table_exists('_global_metadata')){
			$result=@processDB('query',"CREATE TABLE `_global_metadata` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `table` varchar(50) NOT NULL,
			  `table_id` varchar(50) NOT NULL,
			  `title` varchar(200) NOT NULL,
			  `description` varchar(255) NOT NULL,
			  `include_head_close` text NOT NULL,
			  `include_body_open` text NOT NULL,
			  `include_body_close` text NOT NULL,
			  `tStamp` int(11) NOT NULL,
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_global_metadata failed] ');exit;}
		}
		
		//make sure a subpage setup table exists
		if((!$ckTbl||$ckTbl=='_page_setup') && !table_exists('_page_setup')){
			$result=@processDB('query',"CREATE TABLE `_page_setup` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `tmpPg` tinyint(1) unsigned NOT NULL default '0',
			  `homePg` tinyint(1) unsigned NOT NULL default '0',
			  `topNav` tinyint(1) unsigned NOT NULL default '0',
			  `navHide` tinyint(1) unsigned NOT NULL default '0',
			  `pswdAccess` varchar(255) NOT NULL default '',
			  `pageOrder` varchar(30) NOT NULL default '',
			  `title` varchar(150) NOT NULL default '',
			  `navTitle` varchar(150) NOT NULL default '',
			  `pageURL` varchar(150) NOT NULL default '',
			  `lookupURL` varchar(150) NOT NULL default '',
			  `overlay` tinyint(1) unsigned NOT NULL default '0',
			  `overlayW` INT(4) NOT NULL default '0',
			  `overlayH` INT(4) NOT NULL default '0',
			  `htmlOnly` tinyint(1) unsigned NOT NULL default '0',
			  `action` varchar(250) NOT NULL default '',
			  `actionNotes` varchar(150) NOT NULL default '',
			  `actionContent` TEXT NOT NULL,
			  `actionRevert` TEXT NOT NULL,
			  `actionTemplate` int(10) unsigned,
			  `target` varchar(20) NOT NULL default '',
			  `description` TEXT NOT NULL,
			  `keywords` TEXT NOT NULL,
			  `metaTitle` varchar(250) NOT NULL default '',
			  `prefs` varchar(255) NOT NULL default '', 
			  `replaceText` varchar(255) NOT NULL default '', 
			  `subPgTbl` varchar(100) NOT NULL default '', 
			  `subPgCatsTbl` varchar(100) NOT NULL default '',
			  `subPgCatsShowEmpty` varchar(30) NOT NULL default '', 
			  `subPgFilters` varchar(100) NOT NULL default '',
			  `loginReq` tinyint(1) unsigned NOT NULL default '0',
			  `sslReq` tinyint(1) unsigned NOT NULL default '0',
			  `approved` tinyint(1) unsigned NOT NULL default '0',
			  
			  `titleLocked` tinyint(1) unsigned NOT NULL default '0',
			  `urlLocked` tinyint(1) unsigned NOT NULL default '0',
			  `templateLocked` tinyint(1) unsigned NOT NULL default '0',
			  `contentLocked` tinyint(1) unsigned NOT NULL default '0',
			  `loginLocked` tinyint(1) unsigned NOT NULL default '0',
			  `sslLocked` tinyint(1) unsigned NOT NULL default '0',
			  `prefsLocked` tinyint(1) unsigned NOT NULL default '0',
			  `subLocked` tinyint(1) unsigned NOT NULL default '0',
			  `sibLocked` tinyint(1) unsigned NOT NULL default '0',
			  `posLocked` tinyint(1) unsigned NOT NULL default '0',
			  `pubLocked` tinyint(1) unsigned NOT NULL default '0',
			  `editLocked` tinyint(1) unsigned NOT NULL default '0',
			  `rmLocked` tinyint(1) unsigned NOT NULL default '0',
			  
			  `tStamp` INT NOT NULL,
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_page_setup failed] ');exit;}
			//automatically populate _page_setup table with homepage and first top level content page
			processDB('query',"INSERT INTO `_page_setup` (`id`, `tmpPg`, `homePg`, `topNav`, `pageOrder`, `title`, `pageURL`, `lookupURL`, `action`, `actionContent`, `target`, `approved`, `urlLocked`, `rmLocked`, `tStamp`) 
			VALUES (1, 0, 1, 0, '000000', 'Home', 'home', 'home', 'mixed|_page_setup', '<p>homepage content</p>', '_self','1','1','1','".time()."'),
				   (2, 0, 0, 1, '010000', 'About', 'about', 'about', 'html|_page_setup', '<p>about content</p>', '_self', '1', '0', '0','".time()."')");
		}
		
		//make sure a subpage setup table exists
		if((!$ckTbl||$ckTbl=='_page_templates') && !table_exists('_page_templates')){
			$result=@processDB('query',"CREATE TABLE `_page_templates` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `group` varchar(50) NOT NULL default 'page',
			  `title` varchar(50) NOT NULL default '',
			  `content` TEXT NOT NULL,
			  `include` varchar(100) NOT NULL default '',
			  `pdfSafe` tinyint(1) unsigned NOT NULL default '0',
			  `default` tinyint(1) unsigned NOT NULL default '0',
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_page_templates failed] ');exit;}
		}
		
		//make sure a text blocks table exists
		if((!$ckTbl||$ckTbl=='_text_blocks') && !table_exists('_text_blocks')){
			$result=@processDB('query',"CREATE TABLE `_text_blocks` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `dispOrder` INT NOT NULL,
			  `width` INT NOT NULL,
			  `height` INT NOT NULL,
			  `editor` varchar(50) NOT NULL default '',
			  `type` varchar(50) NOT NULL default '',
			  `group` varchar(50) NOT NULL default '',
			  `block` varchar(50) NOT NULL default '',
			  `title` varchar(50) NOT NULL default '',
			  `text` TEXT NOT NULL,
			  `textUndo` TEXT NOT NULL,
			  `textOrig` TEXT NOT NULL,
			  `noControls` tinyint(1) unsigned NOT NULL default '0',
			  `noEdit` tinyint(1) unsigned NOT NULL default '0',
			  `tStamp` INT NOT NULL,
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_text_blocks failed] ');exit;}
			//add default header and body include inputs
			$result=@processDB('query',"INSERT INTO `_text_blocks` (`id`, `dispOrder`, `width`, `height`, `editor`, `type`, `group`, `block`, `title`, `text`, `textUndo`, `textOrig`, `noControls`, `noEdit`, `tStamp`) VALUES
			(1, 5, 700, 400, 'source', 'javascript', 'Includes', 'head-open', 'Immediately Following &lt;head&gt; Tag', '', '', '', 0, 0, ".time()."),
			(2, 10, 700, 400, 'source', 'javascript', 'Includes', 'head-close', 'Immediately Preceding &lt;/head&gt; Tag', '', '', '', 0, 0, ".time()."),
			(3, 15, 700, 400, 'source', 'javascript', 'Includes', 'body-open', 'Immediately Following &lt;body&gt; Tag', '', '', '', 0, 0, ".time()."),
			(4, 20, 700, 400, 'source', 'javascript', 'Includes', 'body-close', 'Immediately Preceding &lt;/body&gt; Tag', '', '', '', 0, 0, ".time().");");
			if(!$result){header($failURL.' [_text_blocks failed] ');exit;}
		}
		
		//make sure a comments table exists - this is automatically referenced by the _blog.php control panel - UPDATED for HODAG 10-15-20
		if((!$ckTbl||$ckTbl=='_comments') && !table_exists('_comments')){
			$result=@processDB('query',"CREATE TABLE `_comments` (
				`id` int(10) unsigned NOT NULL auto_increment,
			  	`IP` varchar(40) NOT NULL default '',
			  	`admin` tinyint(1) unsigned NOT NULL default '0',
			  	`replyto` int(10) unsigned NOT NULL default '0',
			  	`link` varchar(100) NOT NULL default '',
			  	`name` varchar(100) NOT NULL default '',
			  	`eAdd` varchar(150) NOT NULL default '',
			  	`date` int(10) unsigned NOT NULL default '0',
			  	`comments` TEXT NOT NULL,
			  	`approved` tinyint(1) unsigned NOT NULL default '0',
			  	`tStamp` INT NOT NULL,
			  	PRIMARY KEY  (`id`)
			) 	ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_comments failed] ');exit;}
		}
		
		//make sure a catgories table exists
		if((!$ckTbl||$ckTbl=='_categories') && !table_exists('_categories')){
			$result=@processDB('query',"CREATE TABLE `_categories` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `group` varchar(50) NOT NULL default '',
			  `title` varchar(150) NOT NULL default '',
			  `description` TEXT NOT NULL,
			  `dispOrder` INT NOT NULL,
			  `lookupURL` varchar(150),
			  `toggle` tinyint(1) unsigned NOT NULL default '0',
			  `toggle2` tinyint(1) unsigned NOT NULL default '0',
			  `field` varchar(255) NOT NULL default '',
			  `image` varchar(100) NOT NULL default '',
			  `gallery` TEXT NOT NULL,
			  `subcat` tinyint(1) unsigned NOT NULL default '0',
			  `nonNav` tinyint(1) unsigned NOT NULL default '0',
			  `approved` tinyint(1) unsigned NOT NULL default '0',
			  `tStamp` INT NOT NULL,
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_categories failed] ');exit;}
		}
		
		//make sure clicktrack2 table exists
		if((!$ckTbl||$ckTbl=='_clicktrack2') && !table_exists('_clicktrack2')){
			$result=@processDB('query',"CREATE TABLE `_clicktrack2` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `date` int(10) unsigned NOT NULL,
			  `tbl` varchar(50) NOT NULL default '',
			  `rowID` int(10) unsigned NOT NULL,
			  `total` int(10) unsigned NOT NULL,
			  `IPs` MEDIUMTEXT NOT NULL default '',
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){error_log('_clicktrack2 failed'); header($failURL.urlencode(' [_clicktrack2 failed] '));exit;}
			processDB('query',"CREATE INDEX `tbl` ON `_clicktrack2` (`tbl`(50));");
			processDB('query',"CREATE UNIQUE INDEX `dupCk` ON `_clicktrack2` (`tbl`, `rowID`);");
		}
		
		//make sure admin log table exists
		if((!$ckTbl||$ckTbl=='_admin_log') && !table_exists('_admin_log')){
			$result=@processDB('query',"CREATE TABLE `_admin_log` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `time` int(10) unsigned NOT NULL,
			  `table` varchar(50) NOT NULL default '',
			  `tableTitle` varchar(50) NOT NULL default '',
			  `rowTitle` varchar(200) NOT NULL default '',
			  `rowAlts` TEXT NOT NULL,
			  `rowID` int(10) unsigned NOT NULL,
			  `action` varchar(50) NOT NULL default '',
			  `userName` varchar(100) NOT NULL default '',
			  `userID` varchar(100) NOT NULL default '',
			  `userIP` varchar(20) NOT NULL default '',
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_admin_log failed] ');exit;}
			processDB('query',"CREATE INDEX `userID` ON `_admin_log` (userID(100));");
			processDB('query',"CREATE INDEX `userIP` ON`_admin_log` (userIP(20));");
		}
		
		//create user account table if needed
		if((@$_SESSION['sitePanels']['_usracts'] || accessData('txnUserAccts')) && (!$ckTbl||$ckTbl=='_usracts') && !table_exists('_usracts')){
			$result=@processDB('query',"CREATE TABLE IF NOT EXISTS `_usracts` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `gatewayUID` varchar(50) NOT NULL,
			  `gatewayPID` varchar(50) NOT NULL,
			  `gatewayCID` varchar(255) NOT NULL,
			  `taxID` varchar(30) NOT NULL,
			  `company` varchar(150) NOT NULL,
			  `position` varchar(150) NOT NULL,
			  `firstName` varchar(100) NOT NULL,
			  `lastName` varchar(100) NOT NULL,
			  `userName` varchar(255) NOT NULL,
			  `eAdd` varchar(255) NOT NULL,
			  `phone` varchar(20) NOT NULL,
			  `altPhone` varchar(20) NOT NULL,
			  `fax` varchar(20) NOT NULL,
			  `address` varchar(150) NOT NULL,
			  `city` varchar(150) NOT NULL,
			  `state` varchar(50) NOT NULL,
			  `zip` varchar(20) NOT NULL,
			  `country` varchar(150) NOT NULL,
			  `myimg_1` varchar(200) NOT NULL,
			  `userData` text NOT NULL,
			  
			  `existingCustomer` tinyint(1) NOT NULL,
			  `howFoundUs` varchar(150) NOT NULL,
			  
			  `blog` tinyint(1) NOT NULL,
			  `newsletter` tinyint(1) NOT NULL,
			  
			  `category` varchar(255) NOT NULL,
			  `sends` text NOT NULL,
			  `opens` text NOT NULL,
			  `forwards` text NOT NULL,
			  `fails` text NOT NULL,".
			  
			  ($_SESSION['sitePanels']['_usracts']['txtMsgMarketing']?"`txtMsgNum` varchar(20) NOT NULL,`txtMsgOptIn` int(10),`txtMsgOptOut` int(10),":""). //6-8-22 MOORE - text marketing opt in and opt out acct triggers

			 "`shipping` text NOT NULL,
			  `billing` text NOT NULL,
			  `wishList` varchar(255) NOT NULL,
			  `estoreItems` TEXT NOT NULL,
			  `usedPromoCodes` text NOT NULL,
			  `pmt` text NOT NULL,
			  `apmt` text NOT NULL,
			  `cart` text NOT NULL,
			  `txnID` int(10),
			  
			  `memID` int(10),
			  `memType` varchar(50) NOT NULL,
			  `memMonths` text NOT NULL,
			  `memAutoRenewID` varchar(50) NOT NULL,
			  `memAutoRenewMethod` varchar(50) NOT NULL,
			  `memAutoRenewActive` tinyint(1) NOT NULL,
			  `memStartDate` int(11) NOT NULL,
			  `memExpDate` int(11) NOT NULL,
			  `memExpAlert` int(11) NOT NULL,
			  `memExpired` tinyint(1) NOT NULL,
			  `memApproved` tinyint(1) NOT NULL,
			  `memStreamsUsed` int(10) NOT NULL,
			  `memEmails` tinyint(1) NOT NULL,
			  
			  `joined` int(11) NOT NULL,
			  `confirmed` int(11) NOT NULL,
			  `userIP` varchar(20) NOT NULL,
			  `pswd` varchar(255) NOT NULL,
			  
			  `reqPwdReset` tinyint(1) NOT NULL,
			  `acctRequested` tinyint(1) NOT NULL,
			  `approved` tinyint(1) NOT NULL,
			  `statusMsgSent` int(10),
			  `tStamp` int(11) NOT NULL,
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM AUTO_INCREMENT=1600 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");
			if(!$result){header($failURL.' [_usracts failed] ');exit;}
		}

      //create account messages items table if needed
      if(accessData('accountsActive') && accessData('accountMessagingSystem') && (!$ckTbl||$ckTbl=='messages') && !table_exists('messages')){
         $result=@processDB('query',"CREATE TABLE `messages` (
            `id` int(11) NOT NULL,
            `acctID` int(11) NOT NULL,
            `origID` int(11) NOT NULL,
            `date` int(11) NOT NULL,
            `type` varchar(30) NOT NULL,
            `name` varchar(50) NOT NULL,
            `message` text NOT NULL,
            `tStamp` int(11) NOT NULL
            ) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");	
            if(!$result){header($failURL.' [messages failed] ');exit;}
         }
		
		//create estore items table if needed
		if(accessData('estoreActive') && (!$ckTbl||$ckTbl=='_estore_items') && !table_exists('_estore_items')){
			$result=@processDB('query',"CREATE TABLE IF NOT EXISTS `_estore_items` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `action` varchar(255) NOT NULL,
			  `dispOrder` varchar(30) NOT NULL,
			  `category` varchar(10) NOT NULL,
			  `subcategory` varchar(255) NOT NULL,
			  `itemType` varchar(40) NOT NULL,
			  `itemNum` varchar(40) NOT NULL,
			  `title` varchar(255) NOT NULL,
			  `description` text NOT NULL,
			  `descID` int(11) NOT NULL,
			  `optsTitle` varchar(100) NOT NULL,
			  `invType` varchar(20) NOT NULL,
			  `invArray` TEXT NOT NULL,
			  `inventory` int(11) NOT NULL,
			  `weight` float NOT NULL,
			  `price` float NOT NULL,
			  `salePrice` float NOT NULL,
			  `onSale` tinyint(1) NOT NULL,
			  `saleCatOnly` tinyint(1) NOT NULL,
			  `noFreeShip` tinyint(1) NOT NULL,
			  `noSalesTax` tinyint(1) NOT NULL,
			  `webOnly` tinyint(1) NOT NULL,
			  `freeShip` tinyint(1) NOT NULL,
			  `noPromo` tinyint(1) NOT NULL,
			  `noBulk` tinyint(1) NOT NULL,
			  `featured` tinyint(1) NOT NULL,
			  `main_feature` tinyint(1) NOT NULL,
			  `assocItems` text NOT NULL,
			  `tags` varchar(255) NOT NULL,
			  `inventoryAlert` int(11) NOT NULL,
			  `inventoryHideLevel` int(11) NOT NULL,
			  `newUntil` int(11) NOT NULL,
			  `lookupURL` varchar(150) NOT NULL,
			  `myimg_play` varchar(150) NOT NULL,
			  `myimg_main` varchar(150) NOT NULL,
			  `mediaThumbSelect` varchar(150) NOT NULL,
			  `galleryData` text NOT NULL,
			  `libfile_file` varchar(150) NOT NULL,
			  `libfile_media` varchar(150) NOT NULL,
			  `storeShow` tinyint(1) NOT NULL DEFAULT '1',
			  `sizeChart` int(11) NOT NULL,
			  `approved` tinyint(1) NOT NULL,
			  `tStamp` int(11) NOT NULL,
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");	
			if(!$result){header($failURL.' [_estore_items failed] ');exit;}
		}
		
		//create item alerts table if needed
		if(accessData('estoreActive') && (!$ckTbl||$ckTbl=='_estore_item_alerts') && !table_exists('_estore_item_alerts')){
			$result=@processDB('query',"CREATE TABLE IF NOT EXISTS `_estore_item_alerts` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `type` varchar(255) NOT NULL,
			  `acctID` int(10),
			  `itemID` int(10),
			  `itemOpt` varchar(100),
			  `itemQty` int(10),
			  `itemData` varchar(255) NOT NULL,
			  `alertSent` int(10),
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");	
			if(!$result){header($failURL.' [_estore_item_alerts failed] ');exit;}
		}
		
		//create transactions table if needed
		if(accessData('txnTableSetup') && (!$ckTbl||$ckTbl=='_estore_transactions') && !table_exists('_estore_transactions')){
			$result=@processDB('query',"CREATE TABLE `_estore_transactions` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `autoTxn` tinyint(1) NOT NULL,
			  `autoID` varchar(30) NOT NULL,
			  `acctID` int(11) NOT NULL,
			  `orderID` varchar(20) NOT NULL,
			  `txnID` varchar(150) NOT NULL,
			  `txnGateway` varchar(30) NOT NULL,
			  `taxID` VARCHAR(30) NOT NULL,
			  `company` VARCHAR(150) NOT NULL,
			  `firstName` varchar(100) NOT NULL,
			  `lastName` varchar(100) NOT NULL,
			  `eAdd` varchar(255) NOT NULL,
			  `howFoundUs` varchar(255) NOT NULL,
			  `shipping` text NOT NULL,
			  `billing` text NOT NULL,
			  `items` text NOT NULL,
			  `costs` text NOT NULL,
			  `bulkDiscount` text NOT NULL, 
			  `creditCode` varchar(50) NOT NULL, 
			  `promoCode` varchar(50) NOT NULL, 
			  `autoPromoCode` varchar(50) NOT NULL, 
			  `promoNotes` varchar(150) NOT NULL, 
			  `pmtCurrency` varchar(10) NOT NULL,
			  `pmtTotal` varchar(10) NOT NULL,
			  `pmtRefund` varchar(10) NOT NULL,
			  `pmtDetails` text NOT NULL,
			  `pmtMethod` varchar(20) NOT NULL,
			  `pmtType` varchar(20) NOT NULL,
			  `pmtPath` varchar(20) NOT NULL,
			  `pmtStatus` varchar(40) NOT NULL,
			  `pmtPoNum` varchar(100) NOT NULL,
			  `pmtPoDoc` varchar(200) NOT NULL,
			  `pmtFreqType` varchar(30) NOT NULL,
			  `pmtFrequency` varchar(40) NOT NULL,
			  `pmtWithdrawal` varchar(30) NOT NULL,
			  `pmtFreqEnd` int(10) NOT NULL,
			  `pmtFreqAlert` int(10) NOT NULL,
			  `shipOrder` tinyint(1) NOT NULL,
			  `shipCarrier` varchar(100) NOT NULL,
			  `shipTracking` varchar(255) NOT NULL,
			  `altShipItems` tinyint(1) NOT NULL,
			  `orderPrefs` text NOT NULL,
			  `submitDate` int(10) NOT NULL,
			  `processDate` int(10) NOT NULL,
			  `shipDate` int(10) NOT NULL,
			  `alertDate` int(10) NOT NULL,
			  `deleted` tinyint(1) NOT NULL,
			  `userIP` varchar(20) NOT NULL,
			  `tStamp` int(10) NOT NULL,
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_estore_transactions failed] ');exit;}
		}

      if(accessData('txnTableSetup') && (accessData('estoreSetup','itemAutoReorderOption') || (accessData('pmtFreqLocalAutoTxn') && accessData('pmtFreqUseGatewayPmtData'))) && (!$ckTbl||$ckTbl=='_estore_subscriptions') && !table_exists('_estore_subscriptions')){
         $result=@processDB('query',"CREATE TABLE `_estore_subscriptions` (
            `id` int(11) NOT NULL,
            `acctID` int(11) NOT NULL,
            `orderID` varchar(30) COLLATE utf8_unicode_ci NOT NULL,
            `txnID` varchar(100) COLLATE utf8_unicode_ci NOT NULL,
            `txnGateway` varchar(20) COLLATE utf8_unicode_ci NOT NULL,
            `txnCt` int(11) NOT NULL,
            `title` varchar(200) COLLATE utf8_unicode_ci NOT NULL,
            `item` text COLLATE utf8_unicode_ci NOT NULL,
            `pmtTotal` varchar(20) COLLATE utf8_unicode_ci NOT NULL,
            `pmtType` varchar(20) COLLATE utf8_unicode_ci NOT NULL,
            `pmtFreq` varchar(50) COLLATE utf8_unicode_ci NOT NULL,
            `startDate` int(11) NOT NULL,
            `nextDate` int(11) NOT NULL,
            `endDate` int(11) NOT NULL,
            `trialEndDate` int(11) NOT NULL,
            `failDate` int(11) NOT NULL,
            `failCt` int(11) NOT NULL,
            `failMsg` varchar(250) COLLATE utf8_unicode_ci NOT NULL,
            `tStamp` int(11) NOT NULL
          ) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");
			if(!$result){header($failURL.' [_estore_subscriptions failed] ');exit;}
      }
		
		if(accessData('txnTableSetup') && accessData('pmtFreqActive') && (!$ckTbl||$ckTbl=='_estore_txn_updates') && !table_exists('_estore_txn_updates')){
			$result=@processDB('query',"CREATE TABLE `_estore_txn_updates` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `acctID` int(11) NOT NULL,
			  `orderIDs` varchar(255) NOT NULL,
			  `txnIDs` varchar(255) NOT NULL,
			  `update` text NOT NULL,
			  `submitDate` int(10) NOT NULL,
			  `processDate` int(10) NOT NULL,
			  `alertDate` int(10) NOT NULL,
			  `deleted` tinyint(1) NOT NULL,
			  `tStamp` int(10) NOT NULL,
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_estore_txn_updates failed] ');exit;}
		}
		
		if(accessData('txnTableSetup') && (!$ckTbl||$ckTbl=='_txn_failures') && !table_exists('_txn_failures')){
			$result=@processDB('query',"CREATE TABLE `_txn_failures` (
			  	`id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  	`IP` varchar(20) NOT NULL,
				`eAdd` varchar(255) NOT NULL,
				`orderID` varchar(20) NOT NULL,
				`amount` varchar(20) NOT NULL,
				`error` varchar(255) NOT NULL,
			  	`tStamp` int(10) NOT NULL,
			  	PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_txn_failures failed] ');exit;}
		}
		
		//create a temporary data table if it does not yet exist
		if((!$ckTbl||$ckTbl=='_tmp_data') && !table_exists('_tmp_data')){
			$result=@processDB('query',"CREATE TABLE `_tmp_data` (
			  `id` int(10) unsigned NOT NULL auto_increment,
			  `name` VARCHAR(100) NOT NULL default '',
			  `data` TEXT NOT NULL,
			  PRIMARY KEY  (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_tmp_data failed] ');exit;}
		}
		
		//create a redirects table if it does not yet exist
		if((!$ckTbl||$ckTbl=='_redirects') && !table_exists('_redirects')){
			$result=@processDB('query',"CREATE TABLE `_redirects` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `oldURL` varchar(255) NOT NULL,
			  `newURL` varchar(255) NOT NULL,
			  `tStamp` int(11) NOT NULL,
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_redirects failed] ');exit;}
		}
		
		//create a relationships table
		if((!$ckTbl||$ckTbl=='_table_relations') && !table_exists('_table_relations')){
			$result=@processDB('query',"CREATE TABLE `_table_relations` (
			  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `tbl1` varchar(100) NOT NULL,
			  `row1` int(11) NOT NULL,
			  `tbl2` varchar(100) NOT NULL,
			  `row2` int(11) NOT NULL,
			  `tStamp` int(11) NOT NULL,
			  PRIMARY KEY (`id`)
			) ENGINE=MyISAM CHARSET=utf8 COLLATE utf8_unicode_ci;");
			if(!$result){header($failURL.' [_table_relations failed] ');exit;}
		}

      //create geolocations records
		if((!$ckTbl||$ckTbl=='_geolocations') && !table_exists('_geolocations')){
			$result=@processDB('query',"CREATE TABLE `_geolocations` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `IP` varchar(20) NOT NULL,
            `data` text NOT NULL,
            `tStamp` int(11) NOT NULL,
			   PRIMARY KEY (`id`)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8;");
			if(!$result){header($failURL.' [_geolocations failed] ');exit;}
		}

      //create page not found records
		if((!$ckTbl||$ckTbl=='_page_not_found') && !table_exists('_page_not_found')){
			$result=@processDB('query',"CREATE TABLE `_page_not_found` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `IP` varchar(20) NOT NULL,
            `URL` varchar(255) NOT NULL,
            `tStamp` int(11) NOT NULL,
			   PRIMARY KEY (`id`)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8;");
			if(!$result){header($failURL.' [_page_not_found failed] ');exit;}
		}
		
		//make sure the _uploads and _imageTemp folders exist
		#if(!is_dir($_SERVER['DOCUMENT_ROOT']."/_uploads/")){@mkdir($_SERVER['DOCUMENT_ROOT']."/_uploads/",accessData('uploadPerms'));}
		#if(!is_dir($_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/")){@mkdir($_SERVER['DOCUMENT_ROOT']."/_uploads/_imageTemp/",accessData('uploadPerms'));}
		
		//make sure we reset the database connection to the default
		connectDB(); //is this needed here?
		
		//if we made it here, set dbOK to 1
		if(!$ckTbl){$_SESSION["dbOK"]=1;} //dont set session value if only checking a single table
	}
}

?>