<?php #vCard builder
require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");
if($GLOBALS['masFound']){connectDB("","","","dvoorh_masgutova2");} //connect to method db if needed
$id=strip_tags($_REQUEST['id']);
$type=strip_tags($_REQUEST['tp']);
if($id){
	$res=processDB('query',"SELECT * FROM `".($type=='clinic'?'clinics':'_usracts')."` WHERE `id`='".$id."' LIMIT 1");
	if(processDB('rowCt',$res)>0){
		$r=processDB('assoc',$res);
		header('Content-Type: text/x-vcard; charset=utf-8');
		header('Content-Disposition: attachment; filename="'.str_replace(" ","_",($type=='clinic'?$r['company']:$r['firstName']."_".$r['lastName'])).'.vcf"');
		
		print "BEGIN:VCARD\nVERSION:2.1";
		
		if($type!='clinic'){
			print "\nN:".$r['lastName'].";".$r['firstName'];
			print "\nFN:".$r['firstName']." ".$r['lastName'];
		}
		if($r['company']){print "\nORG:".$r['company'];}
		if($r['position']){print "\nTITLE:".$r['position'];}
		
		$workPhone=$r['bPhone'];
		if($workPhone){print "\nTEL;WORK;VOICE:".$workPhone;}
		
		#if($r['altPhone']){print "\nTEL;CELL;VOICE:".$r['altPhone'];}
		#if($r['phone']){print "\nTEL;HOME;VOICE:".$r['phone'];}
		
		$bAddress=$r['bAddress'];
		#$bAddress.=($r['bAddress2']?($bAddress?';':'').$r['bAddress2']:'');
		$bAddress.=($r['bCity']?($bAddress?';':'').$r['bCity']:'');
		$bAddress.=($r['bState']?($bAddress?';':'').$r['bState']:'');
		$bAddress.=($r['bZip']?($bAddress?';':'').$r['bZip']:'');
		$bAddress.=($r['bCountry']?($bAddress?';':'').$r['bCountry']:'');
		if($bAddress){print "\nADR;WORK:;;".$bAddress;}
		
		/*$address=$r['address1'];
		$address.=($r['address2']?($address?';':'').$r['address2']:'');
		$address.=($r['city']?($address?';':'').$r['city']:'');
		$address.=($r['state']?($address?';':'').$r['state']:'');
		$address.=($r['zip']?($address?';':'').$r['zip']:'');
		$address.=($r['country']?($address?';':'').$r['country']:'');
		if($address){print "\nADR;HOME:;;".$address;}*/
		
		if($r['website']){print "\nURL;WORK:".(strpos($r['website'],'http')===false?'http://':'').$r['website'];}
		if($r['eAdd']){print "\nEMAIL;PREF;INTERNET:".decryptData(accessData('encstr'),$r["eAdd"]);}
		
		print "\nREV:20080424T195243Z\nEND:VCARD";
		
		exit;
	}
}
if($GLOBALS['masFound']){connectDB("","","","");} //reconnect to foundation db if needed

//if still here, print alert
print 'Sorry, the requested vCard was not found';

######### a couple format examples #########
/*BEGIN:VCARD
VERSION:2.1
N:name;Full
FN:Full name
ORG:Company name
TITLE:Job title
TEL;WORK;VOICE:Business telephone
TEL;HOME;VOICE:Home telephone
TEL;CELL;VOICE:Mobile
TEL;WORK;FAX:Business fax
ADR;WORK:;Company name;Street address;City;State;Zip;Country
ADR;HOME:;;Street address;City;State;Zip;Country
URL;HOME:http://www.personaldomain.com
URL;WORK:http://www.workdomain.com
EMAIL;INTERNET:you@firstdomain.com
EMAIL;INTERNET:you@seconddomain.com
END:VCARD

BEGIN:VCARD
VERSION:2.1
N:Gump;Forrest (Name)
FN:Forrest Gump (Full Name)
ORG:Gump Shrimp Co.
TITLE:Shrimp Man
TEL;WORK;VOICE:(111) 555-1212
TEL;HOME;VOICE:(404) 555-1212
TEL;CELL;VOICE:(404) 555-1212
ADR;WORK:;;100 Waters Edge;Baytown;LA;30314;United States of America
LABEL;WORK;ENCODING=QUOTED-PRINTABLE:100 Waters Edge=0D=0ABaytown, LA 30314=0D=0AUnited States of America
ADR;HOME:;;42 Plantation St.;Baytown;LA;30314;United States of America
LABEL;HOME;ENCODING=QUOTED-PRINTABLE:42 Plantation St.=0D=0ABaytown, LA 30314=0D=0AUnited States of America
URL;HOME:http://www.personaldomain.com
URL;WORK:http://www.workdomain.com
EMAIL;PREF;INTERNET:forrestgump@walladalla.com
REV:20080424T195243Z
END:VCARD
*/
?>