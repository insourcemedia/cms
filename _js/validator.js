
//alert('validatorscript up')
/*
*  The Validator
*   The class that handles all validation related issues
*
*   pass the name of the form while constructing.
*   methods:
*    addValidation(input_item_name,validation_descriptor,error_string)
		or
*    addValidation(input_item_name,validation_descriptor,error_string,field_to_check_also)
*       call this method for each input item. Single input item can have
*       many validations
*
*    setAddnlValidationFunction(function_name)
*             call this function to set a custom validat function, which
will
*       be called after other validations are over.
*          The function should return 'true' or 'false'
*/
//alert('validator2.js is running');

function Validator(frmname)
  {
this.formobj=document.forms[frmname];
//preserve the form's name in a seperate property in case one of the input fields is also named "name"
this.formobj.formName=frmname;
 if(!this.formobj)
 {
   alert("BUG: could not get Form object "+frmname);
  return;
 }
 if(this.formobj.onsubmit)
 {//console.log('move onsub');
  this.formobj.old_onsubmit = this.formobj.onsubmit;
  this.formobj.onsubmit=null;
 }
 else
 {
  this.formobj.old_onsubmit = null;
 }
 this.formobj.onsubmit=form_submit_handler;
 //special handler to invoke validator
 this.formobj.validateNow=form_submit_handler;
 //end special handler
 this.addValidation = add_validation;
 this.setAddnlValidationFunction=set_addnl_vfunction;
 this.clearAllValidations = clear_all_validations;
}

function set_addnl_vfunction(functionname, params)
{
  //console.log('set_addnl_vfunction, functionname='+functionname+', params='+params);
  this.formobj.addnlvalidation = functionname;
  this.formobj.addnlvalparams = params;
}
function clear_all_validations()
{
 for(var itr=0;itr < this.formobj.elements.length;itr++)
 {
  this.formobj.elements[itr].validationset = null;
 }
}
function form_submit_handler()
{//console.log('form_submit_handler'); 
 for(var itr=0;itr < this.elements.length;itr++)
 {//console.log('form_submit_handler loop');
  if(this.elements[itr].validationset &&
    !this.elements[itr].validationset.validate())
  {//console.log('form_submit_handler found false - return');
    return false;
  }
 }
 if(this.addnlvalidation)
 {
   //console.log("this.addnlvalidation="+this.addnlvalidation+", this.addnlvalparams="+this.addnlvalparams);
   str =" var ret = "+this.addnlvalidation+"('"+this.addnlvalparams+"')";
   eval(str);
    if(!ret) return ret;
 }
 return true;
}

function add_validation(itemname,descriptor,errstr,fieldname){
	if(!this.formobj){
		alert("BUG: the form object is not set properly");
  		return;
 	}//if
	if(descriptor=="radioGroup"){
	//alert('found radioGroup named '+ itemname)
	//alert('this.formobj.formName= '+ this.formobj.formName)
	//alert('radioGroup button 1 name= '+ this.formobj[itemname][0].name)
 		//treat the formObj differently if we are validating a range of radio buttons
		//use the first radio button in the array of radio buttons to hold the validation info for the entire set
	 	this.formobj[itemname][0].formName=this.formobj.formName;
	 	var itemobj = this.formobj[itemname][0];
 	}else{
	 	var itemobj = this.formobj[itemname];
	 	var fieldobj = this.formobj[fieldname];
 	}
 	if(!itemobj){
   		alert("BUG: Could not get the input object named: "+itemname);
  		return;
 	}
	 /* NOTE- dont use this because there will not always be a fieldobj
	  if(!fieldobj){
   		alert("BUG: Couldnot get the input field object named: "+fieldname);
  		return;
 	  }
    */
	 if(!itemobj.validationset){
		itemobj.validationset = new ValidationSet(itemobj,fieldobj);
	 }
	 itemobj.validationset.add(descriptor,errstr);
}

function ValidationDesc(inputitem,desc,error,fielditem){
   this.desc=desc;
   this.error=error;
   this.itemobj = inputitem;
   this.validate=vdesc_validate;
   this.fieldobj=fielditem;
}

function vdesc_validate(){
   if(!V2validateData(this.desc,this.itemobj,this.error,this.fieldobj)){
      if(this.fieldobj) {
         this.fieldobj.focus();
      }else{
         this.itemobj.focus();
      }
      return false;
   }
   return true;
}

function ValidationSet(inputitem,fielditem){
   this.vSet=new Array();
   this.add= add_validationdesc;
   this.validate= vset_validate;
   this.itemobj = inputitem;
   this.fieldobj = fielditem;
}

function add_validationdesc(desc,error){
   this.vSet[this.vSet.length]=
   new ValidationDesc(this.itemobj,desc,error,this.fieldobj);
}

function vset_validate(){
   for(var itr=0;itr<this.vSet.length;itr++){
      if(!this.vSet[itr].validate()){
         return false;
      }
   }
   return true;
}

function validateEmailv2(email){
  //updated 9-25-21 for HODAG
  //https://www.simplilearn.com/tutorials/javascript-tutorial/email-validation-in-javascript
  emTest=email.trim();
  if(emTest.indexOf('.')==-1){return false;}
  if(emTest.indexOf('@')==-1){return false;}
  var validRegex = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$/;
  return validRegex.test(emTest);
  //return emTest.match(validRegex);
  /*
  //https://stackoverflow.com/questions/46155/how-to-validate-an-email-address-in-javascript
  const re = /^(([^<>()[\]\\.,;:\s@\"]+(\.[^<>()[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
  return re.test(email);

	//https://www.w3resource.com/javascript/form/email-validation.php
	return (/^\w+([\.-]?\w+)*@\w+([\.-]?\w+)*(\.\w{1,40})+$/.test(email));
  */
}

function V2validateData(strValidateStr,objValue,strError,fieldValue){ //console.log(objValue.type); alert(strValidateStr); alert(objValue.offsetHeight);
	if(objValue.offsetHeight==0 && objValue.type!='hidden'){return true;} //DONT VALIDATE INVISIBLE INPUTS (unless invisible element specifically requested) - http://davidwalsh.name/offsetheight-visibility

   var epos = strValidateStr.search("=");
   var command = "";
   var cmdvalue = "";
   if(epos >= 0){
      command  = strValidateStr.substring(0,epos);
      cmdvalue = strValidateStr.substr(epos+1);
   }else{
      command = strValidateStr;
   }
   
   switch(command){
      case "req":
      case "required": 
         if(eval(objValue.value.length) == 0){
            if(!strError || strError.length ==0){
               strError = objValue.name + " : Required Field";
            }
            alert(strError);
            return false;
         }
      break;
      case "maxlength":
      case "maxlen":
         if(eval(objValue.value.length) >  eval(cmdvalue)){
            if(!strError || strError.length ==0){
               strError = objValue.name + " : "+cmdvalue+" charactersmaximum ";
            }
            alert(strError + "\n[Current length = " + objValue.value.length + " ]");
            return false;
         }
      break;
      case "minlength":
      case "minlen":
         if(eval(objValue.value.length) <  eval(cmdvalue)){
            if(!strError || strError.length ==0){
               strError = objValue.name + " : " + cmdvalue + " charactersminimum ";
            }
            alert(strError + "\n[Current length = " + objValue.value.length + " ]");
            return false;
         }
      break;
      case "alnum":
      case "alphanumeric":
         var charpos = objValue.value.search("[^A-Za-z0-9]");
         if(objValue.value.length > 0 &&  charpos >= 0){
            if(!strError || strError.length ==0){
               strError = objValue.name+": Only alpha-numeric charactersallowed ";
            }
            alert(strError + "\n [Error character position " + eval(charpos+1)+"]");
            return false;
         }
      break;
      case "num":
      case "numeric":
         var charpos = objValue.value.search("[^0-9]");
         if(objValue.value.length > 0 &&  charpos >= 0){
            if(!strError || strError.length ==0){
               strError = objValue.name+": Only digits allowed ";
            }
            alert(strError + "\n [Error character position " + eval(charpos+1)+"]");
            return false;
         }
      break;
      case "float":
         var charpos = objValue.value.search("[^0-9\.]");
         if(objValue.value.length > 0 &&  charpos >= 0){
            if(!strError || strError.length ==0){
               strError = objValue.name+": Only digits and periods allowed ";
            }
            alert(strError + "\n [Error character position " + eval(charpos+1)+"]");
            return false;
         }
      break;
      case "alphabetic":
      case "alpha":
         var charpos = objValue.value.search("[^A-Za-z]");
         if(objValue.value.length > 0 &&  charpos >= 0){
            if(!strError || strError.length ==0){
               strError = objValue.name+": Only alphabetic characters allowed ";
            }
            alert(strError + "\n [Error character position " + eval(charpos+1)+"]");
            return false;
         }
      break;
      case "alnumhyphen":
         var charpos = objValue.value.search("[^A-Za-z0-9\-_]");
         if(objValue.value.length > 0 &&  charpos >= 0){
            if(!strError || strError.length ==0){
               strError = objValue.name+": characters allowed are A-Z,a-z,0-9,- and _";
            }
            alert(strError + "\n [Error character position " + eval(charpos+1)+"]");
            return false;
         }
      break;
      case "email":
         if(!validateEmailv2(objValue.value)){
            if(!strError || strError.length ==0){
               strError = objValue.name+": Enter a valid Email address ";
            }
            alert(strError);
            return false;
         }
      break;
      case "lt":
      case "lessthan":
         if(isNaN(objValue.value)){
            alert(objValue.name+": Should be a number ");
            return false;
         }
         if(eval(objValue.value) >=  eval(cmdvalue)){
            if(!strError || strError.length ==0){
               strError = objValue.name + " : value should be less than "+ cmdvalue;
            }
            alert(strError);
            return false;
         }
      break;
      case "gt":
      case "greaterthan":
         if(isNaN(objValue.value)){
            alert(objValue.name+": Should be a number ");
            return false;
         }
         if(eval(objValue.value) <=  eval(cmdvalue)){
            if(!strError || strError.length ==0){
               strError = objValue.name + " : value should be greater than "+ cmdvalue;
            }
            alert(strError);
            return false;
         }
      break;
      case "regexp":
         if(!objValue.value.match(cmdvalue)){
            if(!strError || strError.length ==0){
               strError = objValue.name+": Invalid characters found ";
            }
            alert(strError);
            return false;
         }
      break;
      case "dontselect":
         if(objValue.selectedIndex == null){
            alert("BUG: dontselect command for non-select Item");
            return false;
         }
         if(objValue.selectedIndex == eval(cmdvalue)){
            if(!strError || strError.length ==0){
               strError = objValue.name+": Please Select one option ";
            }
            alert(strError);
            return false;
         }
      break;
      case "checked":
         if (!objValue.checked){
            if(!strError || strError.length ==0){
               strError = objValue.name + " : You must check this box";
            }
            alert(strError);
            return false;
         }
      break;
      case "checkedAndField":
         if (objValue.checked) {
            if (!fieldValue.value) {
               if(!strError || strError.length ==0) {
                  strError = objValue.name + " : You must specify a date for the class";
               }
               alert(strError);
               return false;
            }
         }
      break;
      case "fieldAndChecked":
         if (fieldValue.value) {
            if (!objValue.checked) {
               if(!strError || strError.length ==0) {
                  strError = objValue.name + " : You must check te box next to your chosen date";
               }
               alert(strError);
               return false;
            }
         }
      break;
      case "radioGroup":
         //reset the objValue to represent all of the buttons in the radio group, not just the first button which is storing the validation code
         checkFound=0
         radioSet=document.forms[objValue.formName][objValue.name]
         for(inc=0;inc<radioSet.length;inc++){
            if(radioSet[inc].checked){
               checkFound=1
            }
         }
         //now alert if no check was found in this radio group
         if(!checkFound){
            if(!strError||strError.length==0){
               strError=objValue.name+" : You must select a radio button"
            }
            alert(strError)
            return false
         }
      break;
      case 'selectOrField':
         if(objValue.value.length==0 || objValue.value=='addNew'){ //console.log('check field');
            newName='new__'+(objValue.name.replace('db__','')); //console.log(newName);
            addNewObj=document.getElementById(newName); //console.log(addNewObj.value);
            if(addNewObj.value.length==0){
               if(!strError||strError.length==0){
                  strError=objValue.name+" : A selection is required"
               }
               alert(strError)
               return false
            }
         }
      break;
      case 'fileUpload':
         if(objValue.value.length==0){ //if no new file upload check for a previously uploaded file
            savedName=(objValue.name.replace('__new','__saved')); //console.log(savedName);
            savedObj=document.getElementById(savedName);
            if(!savedObj || savedObj.value.length==0){ //console.log('no saved item');
               selName=(objValue.name.replace('__new','__select')); //console.log(selName);
               selObj=document.getElementById(selName);
               if(!selObj || selObj.value.length==0){ //console.log('no selected item');
                  if(!strError||strError.length==0){
                     strError=objValue.name+" : A file upload is required"
                  }
                  alert(strError)
                  return false
               }
            }
         }
      break;
   }
   
   return true; //return true if not stopped somewhere above
}