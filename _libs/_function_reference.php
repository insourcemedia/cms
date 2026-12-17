<?php

	/* 
	
	## table/record relations setup - see MAS events_setup or _usracts_custom admin scripts for examples ##
		
	//setup array to hold table relationships between practices and other table records
	require_once($_SERVER['DOCUMENT_ROOT'].'/_libs/record_relations.php'); 
	$relData=array('_usracts'=>array('ttl'=>'MNRI Instructors','rel'=>array(),'src'=>array(),'cols'=>array('firstName','lastName'),'filters'=>array("MNRI_Instructor='1'"),'order'=>'firstName ASC'));
	$relTablePos=2; relRecProcess2('initSetup');
	
	
	********* current max single screen web layout size: 980 X 580 (sized for a 1024x768 monitor) *************
	
	SPECIAL RECORD POP VARIABLE VALUES
	
	$GLOBALS['markDeleted']=1 or 0;
	$GLOBALS['showAddedRow']=1 or 0;
	$GLOBALS['keepOpen']=1 or 0;
	
	RECORD EDIT SETUP FUNCTIONS
	NOTE: ALL ARGUMENTS ARE SENT AS A KEY => VALUE ARRAY ENTRIES, SO ONLY SEND THE NEEDED ARGUMENTS!
	
	DONT FORGET THAT ALL ORIGINAL VALUES USED FOR A RECORD POPUP POPULATION ARE STORED IN SESSION['OLDVALUES'] FOR COMPARISON USE DURING AN UPDATE OPERATION!!!!
	
	->COMMON (SHARED) ARGUMENTS: title, note, validate, class, trColor, trSkip, trClass, trStyle, tdStyle, tdVert, notePreInput, notePreInputClass, notePostInput, notePostInputClass
	
	-> dbMultiFileSetup(array('title'=>'PDF Files','DBcol'=>'gallery','closed'=>0,'width'=>$editorWidth+26,'uploadFolder'=>$curPanel));
		
	-> dbTagsSetup(array('title'=>'Product Tags','note'=>'comma separated','DBcol'=>'tags','defText'=>'','width'=>340,'validate'=>0))
	 
	-> dbFieldSetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'maxLength'=>(0 for default), 'size'=>(0 for default), 'isInt'=>(1 or 0), 
	'isFloat'=>(1 or 0), 'validate'=>(1 or 0), 'TRcolor'=>(0 or HEX), 'clearText'=>(1 or 0), 'defText'=>'','onBlur'=>'some javascript to run','disabled'=>1 or 0),'encryptKey'=>(someEncryptionKey), 
	'uniqueCheck'=>(1 or 0 or array()), 'uniqueCheckArgs'=>some string of mysql query filters, 'password'=>(1 or 0),'readonly'=>(1 or 0),'onKeyUp'=>(1 or 0))
	
	-> dbTextAreaSetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'cols=>(0 for default), 'rows'=>(0 for default), 'style'=>styleCSS, 'validate'=>(1 or 0), 
	'TRcolor'=>(0 or HEX), 'defText'=>'','disabled'=>1 or 0,'encryptKey'=>(someEncryptionKey)))
	
	-> dbFileSetup(array('title'=>'someTitle', 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'uploadFolder'=>(0 for curPanel), 'allowUpload'=>(1 or 0), 'allowDownload'=>(1 or 0), 'noCompress'=>(1 or 0),
	'allowRemove'=>(1 or 0), 'closed'=(1 or 0), 'previewOpen'=>(1 or 0), 'allowRename'=>(1 or 0), 'fileType'=>'image or file, etc - 0 for default', 'exclude'=>'if file contains this text, don't include it'
	'divideSelect'=>(1 or 0 : this divides the image select list into images that are and are not currently in use by the current database table), 'TRcolor'=>(0 or HEX), 'hideFiles'=>(1 or 0)))
	'area'=>if specifying an area (frame) other than the default 'popWin' area, do that here, 'fileArray'=>(1 or 0) - tell the input prep to create a javascript array of all the filenames
	'fileList'=>array(filename.jpg,etc) - a list of filenames to use in the file select list - MUST be a libimg or libfile for this to work
	'caption'=>(1 or 0) - include a caption field within the image upload box - will generate another text column in the DB for this file's caption text
	'size'=>integer - used with caption to control the width of the caption input field
	 
	NOTE: dbImageSetup image column names (DBcol names) should ALWAYS start with either 'myimg_' or 'libimg_'
	myimg columns are for image upload OWNED by that particular data table column. myimg images WILL be erased if a new image is uploaded, or if that particular database record is deleted.
	libimg columns are for image uploads SHARED among a number of data tables. libimg images WILL NOT be erased if a new image is uploaded, or if that particular database record is deleted.
	
	-> dbDateSelectSetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'validate'=>(1 or 0), 'TRcolor'=>(0 or HEX),'useHour'=>(1 or 0), 'defDate'=>someTimestamp
	'useMin'=>(1 or 0), 'hideDate'=>(1 or 0), 'minInc'=>increment integer, 'hideDay'=>(1 or 0), 'hideMonth'=>(1 or 0), 'hideYear'=>(1 or 0), 'isInt'=>(1 or 0), 'allowNoDate'=>(1 or 0), 'noTR'=>(1 or 0)))
	
	-> dbDateFieldSetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'validate'=>(1 or 0), 'TRcolor'=>(0 or HEX),'useHour'=>(1 or 0),
	'useMin'=>(1 or 0), 'isInt'=>(1 or 0), 'allowNoDate'=>(1 or 0))
	 
	-> dbDatePickerSetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'validate'=>(1 or 0), 'TRcolor'=>(0 or HEX), 'hideReset'=>(1 or 0)
		'showDef'=>1 or 0, 'defDate'=>timestamp)
	 
	-> dbHTMLeditorSetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'validate'=>(1 or 0), 'TRcolor'=>(0 or HEX), 'defText'=>''),
	'showInstructions'=>(1 or 0),'width'=>,'height'=>)
	
	-> dbSelectSetup(array('title'=>'someTitle', 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn), 'selectList'=>'a preset select list name or an array to convert to a select list',
	'defSelect'=>'some possible list entry', 'sort'=>(1 or 0), 'maxLength'=>(0 for default), 'size'=>(0 for default), 'clearText'=>(1 or 0), 'TRcolor'=>(0 or HEX),
	'allowNew'=>(1 or 0),'otherDB'=>'some other DB table name','otherDBcol'=>'othe DB table column name','otherDBdisp'=>'othe DB column select display name','firstOption'=>'some text to appear as the first option', 
	'filterString'=>query filters, 'orderBy'=>'name','orderDir'=>'ASC',
	'minVal'=>integer, 'maxVal'=>integer,'perpetualOpts'=>array(some values here that should always appear in the select list - use in combination with DBcol or other select list population methods),
	'selectOneDef'=>(1 or 0) - have the selection list default to say 'Select One' and have no value, 'isInt'=>(1 or 0), 'selectOneDefTitle'=>custom title for the select one def selection,
	'descOrder'=>(1 or 0) - for use with dispOrder selectList,'filterString'=>'some sql filter string'), 'skipTR'=>(1 or 0), 'onchange'=>javascript to run in the onchange handler 
	'reverseKeyVals'=> (1 or 0) - reverse the key/value placement in setting up the select list from an assoc array,'encryptKey'=>(someEncryptionKey) - decrypt data for display, 'defSelectNoAdd'=>(1 or 0),
	'assocArray'=>(1 or 0) - THIS IS DEPRICATED - ASSOC ARRAYS ARE AUTOMATICALLY DETECTED NOW)); ***NOTE - A NONE=EMPTY FIELD VALUE CAN BE DETERMINED DURING THE SELECT VALUE PROCESSING - SEE dbSelectProcess() FUNCTION BELOW FOR DETAILS,
	
	-> dbCheckBoxSetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'checked'=>(1 or 0), 'alwaysChecked'=>{1 or 0), 'TRcolor'=>(0 or HEX)));
	
	-> dbListSetup(array(titlePL=>title plural ,titleSL=>title single, DBcol=>columnName, delimiter=>item delimiter to use, size=>text input width, noClear=>disable field clear button));
		
	-> dbInputGroupSetup(array(title=>group title,closed=>(0 or 1), bkgd=> background color, groupToggle=>(0 or 1), html=>html code to be placed in the group container,'notPop'=>(1 or 0)));
	
	-> dbAssocIframeSetup(array('title'=>'string','DBcol'=>'string','src'=>'filepath and GET string','height'=>int,'width'=>int));
	
	-> dbDisplayOnlySetup(array('title'=>'someTitle', 'note'=>subtext, 'DBcol'=>'columnName', 'TRcolor'=>(0 or HEX), 'defText'=>'', 'encryptKey'=>(someEncryptionKey),'isEmail'=>(1 or 0),'tStamp'=>(1 or 0),'class'=>''
	'hiddenInput'=> (0 or 1), 'appendText'=>some text to append)
	
	-> dbActionSelectSetup(array('title'=>'someTitle', 'DBcol'=>'columnName', 'inputName'=>(0 for DBcolumn),  'TRcolor'=>(0 or HEX), 'defAction'=>'name of one of the top action select options'
	'fileTables'=>array(fileTableNames-optional), 'mediaTables'=>array(mediaTablesNames-optional), 'galleryTables'=>array(galleryTablesNames-optional), 'htmlOnly'=>(1 or 0), useContentfiles=>(0 or 1)
	'noFiles'=>(1 or 0), 'noForms'=>(1 or 0), 'noMedia'=>(1 or 0), 'noGalleries'=>(1 or 0), 'noPages'=>(1 or 0) 'noHTML'=>(1 or 0), 'noRevert'=>(1 or 0), 'showLinkRef'=>(1 or 0),
	'hideTemplates'=>(1 or 0), 'curTemplate'=>templateColumn), 'templateGroup'=>empty defaults to 'page' or specify other group, like 'newsletter')
	
	-> dbLinkReference(array('TRcolor'=>(0 or HEX), 'skipTR'=>(1 or 0), 'fileTables'=>array(fileTableNames-optional), 'mediaTables'=>array(mediaTablesNames-optional), 'galleryTables'=>array(galleryTablesNames-optional),
	'noFiles'=>(1 or 0), 'noMedia'=>(1 or 0), 'noGalleries'=>(1 or 0), 'noPages'=>(1 or 0), 'refShowData'=>1 or 0, refHideInsert=>1 or 0, refLinkType=>specify if a link type other than 'href' is needed));
	***NOTE that this function simply provides a handy way for the admin user to quickly retrieve the URLs to any of the file/media/gallery records for use in a text input editor***
	
	-> dbCommentModSetup(array('height'=>number or 0 for default));
	
	NOTE: DONT FORGET TO ADD 'db__' TO THE INPUT NAME AND ID ON ANY CUSTOM INPUT SETUPS (ie. 'db__$colName'), OR AT LEAST ADD 'db__' TO THEM IN THE PROCESS SECTION!
	 
	NOTE: DONT FORGET TO ADD A HIDDEN 'type__$colName' INPUT VALUE TO ACCOMPANY ANY CUSTOM db__$colName INPUT SETUPS, THIS IS NEEDED FOR AUTOMATIC DATABASE COLUMN CREATION
		
		
		
		
	RECORD EDIT PROCESS FUNCTIONS
	NOTE: ALL ARGUMENTS ARE SENT AS A KEY => VALUE ARRAY ENTRIES, SO ONLY SEND THE NEEDED ARGUMENTS!
	
	-> dbSelectProcess(inputName'=>(0 for DBcolumn), 'DBcol'=>'columnName', 'noneIsEmpty'=>(1 or 0) ->if the current value of the selected variable is 'none', then set that value to empty)
	
	-> dbDateProcess('DBcol'=>'columnName','isInt'=>(1 or 0))
	
	-> dbDatePickerProcess(array('DBcol'=>'date','timeCol'=>'time'));
		
	-> dbFileProcess('DBcol'=>('columnName' or 0 if no DB), 'inputName'=>(0 for DBcolumn), 'uploadFolder'=>(0 for curPanel), 'createImages'=>'thumb,screen, and/or output',
	   'allowedExt'=>'(array of OK ext (no periods), or 'all', or 0)', useSrcFormat'=>(1 or 0), 'uploadName'=>'upload file rename, or 0 to keep current name')
	
	-> dbListProcess(DBcol=>columnName, delimiter=>item delimiter to use)
	
	
	
	RECORD DISPLAY FUNCTIONS
	NOTE: ALL ARGUMENTS ARE SENT AS A KEY => VALUE ARRAY ENTRIES, SO ONLY SEND THE NEEDED ARGUMENTS!
	
	-> tableStatsDisplay(array('filesUsed'=>array('DBcolName'=>'uploadFolder'), 'approved'=>1or0, 'qcPending'=>1or0, 'printPending'=>1or0, 
	   'checkRows'=>array(array('DBcol'=>'colName','DBval'=>'checkValue','dispTxt'=>'display text'))))
	
	-> formatsDisplay($sourcePath,$showScreen,$fileFolder)
	
	-> booleanDisplay($data,$yesRed=0)
	
	-> filePreviewDisplay($data=cellData,$useGray=1 or 0,noTD=1 or 0)
	
	-> assocListDisplay($data=cellData,$useGray=1 or 0,$args=array of additional options - see _display_prep.php script for details)
	
	-> hasContentDisplay($data=cellData,$yesRed=1 or 0)
	
	-> booleanToggleDisplay(array(DBcol,bkgd,reverse))
	
	-> cellDisplay(array('data'=>cellData,'align'=>0,'class'=>0,'style'=>0,'nobr'=>0,'showNone'=>0,'useGray'=>0'isLink'=>0,'isEmail'=>0,'decrypt'=>1,'collapsableMenu'=>0))
	
	
	
	
	IMAGEOUTPUT FUNCTION
	NOTE: ALL ARGUMENTS ARE SENT AS A KEY => VALUE ARRAY ENTRIES, SO ONLY SEND THE NEEDED ARGUMENTS!
	
	imageOutput(array('src'=>'', 'output'=>'', 'maxW'=>(0 for default), 'maxH'=>(0 for default), 'format'=>(0 for default), 'quality'=>(0 for default), 'closeBtn'=>(1 or 0), 
	'outputFolder'=>(0 for default), 'db'=>(0 for default), 'objID'=>some string for name and id attributes,'forceSize'=>(1 or 0),'noEnlarge'=>(1 or 0)))
	
	SENDING ARGUMENT DEFINITIONS
	src = the source image file path
	output = 'thumb','screen','output','temp'  =>  for immediate image creation and return of an image data array => array(newImgURL, newImgWidth, newImgHeight)
	output = 'thumbImg','screenImg','outputImg','tempImg'  =>  for immediate image creation AND return of an image tag
	output = 'thumbPop','screenPop','outputPop','tempPop'  =>  for returning a javascript popup URL
	output = 'thumbDoc','screenDoc','outputDoc','tempDoc'  =>  for immediate image output into a new document
	maxW,maxH,quality = custom numbers, or 0 which means the default values will be used
	format = jpg or png or 0 for default
	closeBtn = 1 or 0, (used only with xxPop or xxDoc output types)
	db = if source image path needs to be drawn from another database column
	noEnlarge = if this is set to 1, then dont enlarge the image if the requested output size is larger than the original image size - just duplicate the original image size
	
	RETURNED VALUES
	if output = thumb, screen, etc., return will be array(newImageURL,newImageWidth,newImageHeight);
	if output = thumbImg, screenImg, etc., return will be an image tag => <img src="newImgSrc" width="newImgWidth" height="newImgHeight" alt="" border="0" />
	if output = thumbPop, screenPop, etc., then return will be a string => "JavaScript:top.goURL('/_libs/image_output.php?argumentsHere','popup','someWidth','someHeight','1','1')"
	if output = thumbDoc, screenDoc, etc., then nothing is returned, and the imageOutput script immediately prints out a new HTML document with the new image in it and a close btn if requested
	
	
	
	
	UPLOADFILE FUNCTION
	NOTE: ALL ARGUMENTS ARE SENT AS A KEY => VALUE ARRAY ENTRIES, SO ONLY SEND THE NEEDED ARGUMENTS!
	
	uploadFile(array('DBcol'=>'','inputName'=>'','allowedExt'=>'','uploadFolder'=>'','keepName'=>'','uploadName'=>'','createImages'=>array(),'useSrcFormat'=>(1 or 0),'overwriteOK'=>(1 or 0)));
	
	SENDING ARGUMENT DEFINITIONS
	DBcol = database column in which to store the uploaded filepath
	inputName = name of the input variable that holds the file to upload.  NOTE = if DBcol is set, it will be used instead of this argument
	allowedExt = array of possible file extensions, without the periods, ie: array('bmp','jpg','tif')
	uploadFolder = folder within the _uploads folder in which to place uploaded file, default will be a folder named after the current table
	keepName = 1 to preserve the original file name
	uploadName = some other file name if desired (do not include keepName if sending an uploadName)
	createImages can be an array of arrays, each of which contain all the needed arguments for an imageOutput function call
	createImages can ALSO simply be a comma sepearated list of output types, in which case all other parameters will be default
	useSrcFormat requests that if any extra images are being created, that they be created using their source format, instead of the default jpg
	overwriteOK = allow the new upload to overwrite other files of the same name or not
	
	RETURNED VALUES
	array(uploadComplete(0 or 1),uploadedFilePath,errorMsgTxt);
		
		
		
		
	VALIDATOR ENTRY EXAMPLES
	
	$returnData.="\n".'frmvalidator.addValidation("vbac","fieldAndChecked","You entered a date for VBAC class, but forgot to check the box!","vbac_date");';
	$returnData.="\n".'frmvalidator.addValidation("childnight","checkedAndField","You forgot to enter a date for Childrens Night.","childnight_date");';
	$returnData.="\n".'frmvalidator.addValidation("zip","numeric","Your ZIP code must be numbers only");';
	$returnData.="\n".'frmvalidator.addValidation("zip","regexp=^[0-9]{5}$","Your ZIP code must be 5 numbers ex. 12345");';
	$returnData.="\n".'frmvalidator.addValidation("homephone","regexp=^[0-9\-\(\)\ \.]{10,14}$","Phone number must be valid ex. 555-555-5555");';
	$returnData.="\n".'frmvalidator.addValidation("Email","req","Your email address is required");';
	$returnData.="\n".'frmvalidator.addValidation("Email","email","Your email must be valid");';
	
	
	
	
	//_SETUP.PHP ADMIN TABLES SETUP ENTRIES
	
	 DB table (standard) entry format: $_SESSION['sitePanels'][DBtableName] = array('group'=>'panelGroupName', 'dbTable'=>alternate table name, 'altDB'=>array(DB connect info), 'plr'=>pluralTitle, 'sgl'=>singularTitle, 
	'btn'=>btnTitle,'lst'=>titleForList, 'ptl'=>pageTitleIfNotPLR, 'mod'=>disableModifyButton (1=enabled, 0=disabled), 'sfx'=>singularRecordType (optional-for custom suffixes), 'color'=>'C18D74'
	'arr'=>array of custom data (optional - for use mainly with regforms),'pswdAccess'=>1 (means there is a password field for entries in this DB),'allowSaveAs'=>1 or 0 : show record 'save as' btn,
	'groupCol'=>'category','itemCol'=>'name','dispCol'=>'name','dispImg'=>'libimg_1' <- these are all for use in relating database records with each other in the admin, organizes a given table's records display,
	'noDel'=>1 or 0, 'noEdit'=>1 or 0, 'noUpdate'=>1 or 0, 'https'=>1 or 0, 'panelFile'=>some filename other than the DB table to use,'noComments'=>1 or 0, 'noRSS'=>1 or 0,'noShareLinks'=>1 or 0,
	'ticker'=>1 or 0 (news), 'customProcess'=>1 - if folder specific processing is required,'formats'=>array of specific file formats if needed),
	'showPath'=>1 or 0,'showScan'=>1 or 0, 'categorized'=>1 or 0, 'catTitle'=>'File','allowSaveAs'=>1 or 0,'showUpload'=>1 or 0 or array(upload title, upload folder, post process)
	
	file folder format: $_SESSION['sitePanels']['_folder__'.'folderName'] = array('group'=>'panelGroupName', 'altDB'=>array(DB connect info), 'plr'=>pluralTitle, 'sgl'=>singularTitle, 
	'btn'=>btnTitle, 'mod'=>disableModifyButton (1=enabled, 0=disabled), 'sfx'=>singularRecordType (optional-for custom suffixes), 'color'=>'C18D74'
	'arr'=>array of custom data (optional - for use mainly with regforms), 'customProcess'=>1 - if folder specific processing is required), 'noDel'=>1 or 0, 'noEdit'=>1 or 0, 'https'=>1 or 0
	
	registration/survey format: $_SESSION['sitePanels']['_regform__'.'DBtableName'] = array('group'=>'panelGroupName', 'altDB'=>array(DB connect info), 'plr'=>pluralTitle, 'sgl'=>singularTitle, 
	'btn'=>btnTitle, 'mod'=>disableModifyButton (1=enabled, 0=disabled), 'sfx'=>singularRecordType (optional-for custom suffixes), 'color'=>'C18D74'
	'arr'=>array of custom data (optional - for use mainly with regforms)),'bullet'=> html code for a custom bullet to use in the select list, 'noDel'=>1 or 0, 'noEdit'=>1 or 0, 'https'=>1 or 0
	
	 email composer extra options=> 'opts'=>array of additional email composer window options (besides default), setup exxample: 'opts'=>array('Select Title'=>'_file_suffix')
	
	//altDB example=> 'altDB'=>array('DBname'=>'recg_db','DBuser'=>'recg','DBpswd'=>'0neEst@te')
		
	//assetOps entries => array('plr'=>'pages','sgl'=>'page','title'=>'Link to Page','titleCol'=>'title','pgActionReq'=>1,'altRefType'=>0) - possible altRefTypes would be estoreHash, catHash, floatHash, etc
	//threadOps entries => array('noComments'=>0,'noRSS'=>0,'noShare'=>0,'noPermalink'=>0)
	//searchOps entries => array(checkApproved, checkRestricted, checkAssocCol, orderByCol, results group title, array(checkCol, checkCol, etc - include image cols in here if a thumbnail is wanted in search results))
		
		
	
	//FILTER SETUP EXAMPLES
	
	//title => display title in the filter dropdown
	//type => possible filter types: dbSelect, dbField, dbDateSpan, dbUserSelect, dbProdSelect, dbBoolColSelect, customDateSpan, dbSelectByResCt, 
			  dbFilter (dbFilter runs the specified filter string - see estore txns script), dbSelectTableIDs (used in MAS registrations), xlsFilter (send provided values for XLS output script for custom processing - setup for MAS)
	//isInt => for use with dbDateSpan when date column is an integer timestamp rather than datetime
	//exact => indicate whether the text entered in a dbField box should be checked for an exact match
	//column => database column to filter
	//columns => an array of column names, to be used with the dbBoolColSelect filter type, formatted as curName => curCol
	//boolean => for use with dbSelect type - converts binary (1 or 0) columns to Yes and No in the select list
	//hasContent=> for use with boolean or select list types - indicates that the boolean is between column being empty and having any content, or that any column with content should be shown
	//basename => for use with dbSelect type - assuming a filename column, only display the filepath basename in the select list (keep full path in list value variable)
	//noExt => for use with dbSelect type - assuming a filename, remove the file type extension from the string
	//csv => for use with dbSelect type - separate DB field values by some delimiter (comma by default) and create select list from CSV values
	//csvDelimiter => for use with dbSelect type - specify the delimiter character separating csv items (comma is default)
	//assoc => for use in displaying assoc column data (like assocCats) - routes to the appropriate filter setup scripts
	//customPrefix or customSuffix => used in dbSelect - will search for a selection match, surrounded with the custom prefix and/or suffix
	//groupCol => for use with dbGroupSelect type - grouping column name
	//itemCol => for use with dbGroupSelect type - item column name - items to show up under group
	//dispCol => for use with dbSelect and dbGroupSelect type - display column name - this text is displayed in the select list visible to the user, while the itemCol, checkCol or column data is used in the actual item value
	//checkDB => for use with dbSelect and dbGroupSelect type - other database to check for table, item or group and item columns
	//checkTable => for use with dbSelect and dbGroupSelect type - other DB table to check for item or group and item columns
	//checkCol => for use with dbSelect type - other DB table column to check using the current DB table column value (used in conjunction with checkTable and dispCol)
	//checkTableOrderBy => for use with dbSelect and dbGroupSelect type - order results from other DB table by this value
	//checkTableOrderDir => for use with dbSelect and dbGroupSelect type - order results from other DB table in this direction
	//condCol => use with dbSelect - conditional column to filter query through
	//condVal => use with dbSelect - conditional column value to check
	//sort => use with dbSelect - indicate whether or not to sort the options array
	//selectList => assoc array of options to use for dbSelect filter type, instead of using a database column to create select list
	//reverseKeyVals => set to 1 if providing an associate array, and the key/value pairs should be reversed when creating the filter options select list
	//DEPRECATED - JUST USING TRIM NOW ... intKeys => lame workaround to allow integer keys to be used in the selectList by manually adding a space after the integer to make it a string key that will be decoded when the filter is setup
	//encryptKey => the key to be used to decode or encode the search string
	//xlsFilter => special entry - for passing some variable value to the xls spreadsheet output script - setup for MAS registrations DB 12/18/17
	//xlsOutput => special entry - for creating an xls button for downloading an xls spreadsheet of the search results
	//customXLS => 1 or 0, indicates whether the filtered XLS output will be put into a generic table format mirroring the database, or whether a custom xls output file will do the parsing
	//approvedReq => 1 or 0, only return database entries that are marked as approved
	//selectFilters => array(column=>value) - the column title and value that should be applied to any select lists or select options for this current filter
	//filterName => argument sent if you want a specific variable name for the current filter, otherwise the column name will be used (good if multiple filters are working with the same column)
	
	$returnData[]=array('title'=>'Date Range','type'=>'dbDateSpan','column'=>'startDate');
	$returnData[]=array('title'=>'Name','type'=>'dbField','column'=>'name');
	$returnData[]=array('title'=>'Title','type'=>'dbSelect','column'=>'title');
	$returnData[]=array('title'=>'Active','type'=>'dbSelect','column'=>'active','boolean'=>1);
	$returnData[]=array('title'=>'Guest Passwords','type'=>'dbSelectCSV','column'=>'passwords' 'csv'=>1);
	$returnData[]=array('title'=>'Associated Products','type'=>'dbGroupSelect','groupCol'=>'category','itemCol'=>'name','checkTable'=>'products','checkCol'=>'assocProds');

	$returnData[]=array('title'=>'Sale/Auth Only','type'=>'dbFilter','filterName'=>'saleAuthOnly','filterVal'=>"(`pmtStatus`='sale' OR `pmtStatus`='auth' OR `pmtStatus`='nocharge')");
	
	### THESE TWO SAMPLES show the checkCol value from another table (or Yes/No if boolean) AND have all matching IDs as the select option value - useful for selecting associated IDs from the current table based on options in the related table - setup for MAS registrations ###
	$returnData[]=array('title'=>'Event Type','type'=>'dbSelectTableIDs','column'=>'eventID','checkTable'=>'events','checkCol'=>'type');
	$returnData[]=array('title'=>'ASHA Certified','type'=>'dbSelectTableIDs','column'=>'eventID','checkTable'=>'events','checkCol'=>'course_ASHA_cert','boolean'=>1);
	
	### THIS SAMPLE looks for a checkCol value from another table AND THEN looks for an additional corresponsding column in an additional table - USED IN MAS EVENT REGISTRATIONS
	$returnData[]=array('title'=>'CAPT Certified','type'=>'dbSelectTableIDs','column'=>'eventID','checkTable'=>'events','checkCol'=>'eventSetupID','checkTable2'=>'events_setup','checkCol2'=>'course_CAPT_cert','boolean'=>1);
	
	$returnData[]=array('title'=>'Download Format','type'=>'xlsFilter','name'=>'reportType','select'=>array('All Registration Data','Course Attendance','Conference Attendance'));
		
	## NEW FILTER SETUP FOR record relations table filtering - see MAS events_setup or _usracts_custom for example usage
	$returnData[]=array('title'=>'Course Instructors','type'=>'dbSelectRecordRelations','table'=>'_usracts'); //the rest of the needed setup data for this will be pulled from the $relData array setup at the top of this script 
		
	//TABLE HEADER SETUP EXAMPLES
	//headerLIst=array(column title => database column or 0 if not a sortable column)
	//$headerList=array('Date'=>'startDate','Name'=>'name','City'=>'city','Image'=>0,'Topic'=>0);
	
	
	*/
?>