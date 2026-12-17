<?php ## TESTING USER ACCOUNT INTERACTION ## 

##  https://www.blackbaudhq.com/files/etapestry/api/  ##

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/eTapestry/utils.php");
require($_SERVER['DOCUMENT_ROOT']."/content/includes/_estore/eTapestry/nusoap.php");

//setup account login variables
$login_eAdd='paypal@insourcemedia.com';
$login_pswd='buzzyB33';

//retrieve local account
$eEnc=encryptData(accessData('encstr'),$login_eAdd);
$pEnc=hashValue($login_pswd,1);
$res=processDB('query',"SELECT * FROM `_usracts` WHERE `eAdd`='".escapeString($eEnc)."' AND `pswd`!='' AND `pswd`='".escapeString($pEnc)."' LIMIT 1");
$row=processDB('assoc',$res);

//setup local user account session array
clearUserAcct();
//reset the usract array
$_SESSION['usract']=array('id'=>$row['id'],'loginPages'=>1,'firstName'=>$row['firstName'],'lastName'=>$row['lastName'],'eAdd'=>$row['eAdd'],'pswd'=>($noEncPswd?$pswd:encryptData(accessData('encstr'),$pswd)),
'company'=>$row['company'],'taxID'=>$row['taxID'],'phone'=>$row['phone'],'approved'=>$row['approved'],'gatewayUID'=>$row['gatewayUID'],'gatewayOrderData'=>array());


//connect to eTapestry
$nsc = startEtapestrySession();

//if a gateway user ID is available for this user, attempt to retrieve this user's eTap account
if($_SESSION['usract']['gatewayUID']){
	echo "Calling getAccount method...";
	#$acctObj = $nsc->call("getAccountById", array($_SESSION['usract']['gatewayUID'])); //based on account number - use database ref instead!
	$acctObj = $nsc->call("getAccount", array($_SESSION['usract']['gatewayUID'])); //based on database ref
	echo "Call done<br><br>";
	if($nsc->faultcode==8){ //the gatewayUID was not found
		echo 'a gatewayUID was found, but no matching account not found, continue to account match search<br>';
		$_SESSION['usract']['gatewayUID']=0; //clear the saved gatewayUID since it was not found
	}else{
		checkStatus($nsc); //Did a soap fault occur?
	}
}
//if no account has been found, search for the account based on local account name and email values
if(!$acctObj){	
	echo 'no existing account, begin account match search<br>';
	//Initialize parameters for account search
	$das = array();
	$das["name"] = $_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName'];
	#$das["address"] = "";
	$das["email"] = decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']);
	//$das["accountRoleTypes"] = 1; //personal account types
	$das["allowEmailOnlyMatch"] = true;
	//Invoke getDuplicateAccount method
	echo "Calling getDuplicateAccount method...";
	$acctObj = $nsc->call("getDuplicateAccount", array($das));
	echo "Call done<br><br>";
	checkStatus($nsc); //Did a soap fault occur?
}
//if no account has been found, assume it does not exist and create it here
if(!$acctObj){	
	echo 'no existing account found with search, create a new account<br>';
	//Define Account
	$account = array();
	$account["name"] = $_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName'];
	$account["firstName"] = $_SESSION['usract']['firstName'];
	$account["lastName"] = $_SESSION['usract']['lastName'];
	$account["sortName"] = $_SESSION['usract']['lastName'].", ".$_SESSION['usract']['firstName'];
	$account["personaType"] = "Personal";
	$account["address"] = $_SESSION['usract']['address'];
	$account["city"] = $_SESSION['usract']['city'];
	$account["state"] = $_SESSION['usract']['state'];
	$account["postalCode"] = $_SESSION['usract']['zip'];
	$account["email"] = decryptData(accessData('encstr'),$_SESSION['usract']['eAdd']);
	//$account["webAddress"] = "";
	$account["shortSalutation"] = $_SESSION['usract']['firstName'];
	$account["longSalutation"] = $_SESSION['usract']['firstName']." ".$_SESSION['usract']['lastName'];
	// Define Phone
	#$phone = array();
	#$phone["type"] = "Voice";
	#$phone["number"] = "(317) 917-2500";
	// Add Phone to Account (optional)
	#$account["phones"] = array($phone);
	// Define DefinedValue
	#$dv = array();
	#$dv["fieldName"] = "Company";
	#$dv["value"] = "Indiana Pacers";
	// Add persona based DefinedValue to Account (optional)
	#$account["personaDefinedValues"] = array($dv);
	// Invoke addAccount method
	echo "Calling addAccount method...";
	$dbRef = $nsc->call("addAccount", array($account, false));
	echo "Call done<br><br>";
	checkStatus($nsc); //Did a soap fault occur?
	if($dbRef){ //if a dbRef was returned, save this in the local user account database retrieve the new account 
		echo "account added successfully, dbRef returned: ".$dbRef."<br><br>";
		$_SESSION['usract']['gatewayUID']=$dbRef; 
		$uRes=processDB('query',"UPDATE `_usracts` SET `gatewayUID`='".$dbRef."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
		if(!$uRes){echo "could not update local user account with gateway user ID<br><br>";}
		else{echo "new gatewayUID saved to local account - account processing complete";}
	}
}
//if an account object has been returned, update the local usract session array with gateway account user values - note that we do NOT update email here, as that could throw off the user's ability to login
if($acctObj){
	// Output result
	echo "account object available:<br><pre>"; print_r($acctObj); echo "</pre>";
	//if the returned database ref does not match what we currently have in the session, update the user account
	if($_SESSION['usract']['gatewayUID']!=$acctObj['ref']){echo "gateway ref mismatch - update local database<br>";
		$_SESSION['usract']['gatewayUID']=$acctObj['ref'];
		$uRes=processDB('query',"UPDATE `_usracts` SET `gatewayUID`='".$acctObj['ref']."' WHERE `id`='".$_SESSION['usract']['id']."' LIMIT 1");
		if(!$uRes){echo "could not update local user account with gateway user ID<br><br>";}
	}
	//attempt to update the local account name
	if($acctObj['name'] && (!$acctObj['firstName'] || !$acctObj['lastName'])){
		$nm=explode(" ",$acctObj['name'],2);
		$acctObj['firstName']=$nm[0];
		$acctObj['lastName']=$nm[1];
	}
	//read in remote values
	$ckVals=array('name','firstName','lastName','address','city','state','country','zip|postalCode');
	foreach($ckVals as $k){
		$k=explode('|',$k);
		$_SESSION['usract'][$k[0]]=$acctObj[$k[count($k)-1]];
	}
	//check for a phone object	
	if(@$acctObj['phones'][0]['number']){$_SESSION['usract']['phone']=$acctObj['phones'][0]['number'];}
	echo "finished syncing with gateway user data<br><br>";
}

echo "current user account data in session:<br><pre>"; print_r($_SESSION['usract']); echo "</pre>";
	
	
/*if($nsc->fault || $nsc->getError()){
	if(!$nsc->fault){
		echo "Error: ".$nsc->getError();
	}else{
		echo "Fault Code: ".$nsc->faultcode."<br>";
		echo "Fault String: ".$nsc->faultstring."<br>";
	}
	exit;
}*/

// Call logout method
stopEtapestrySession($nsc);



?>