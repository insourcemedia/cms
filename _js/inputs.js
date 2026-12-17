//CSS input form input styling - combine with _input.css

function inputCustomStyle(parentEle){
	//dynamic input element additions
	if(typeof parentEle=='undefined'){parentEle='body';}
	//wrap select lists in order to add custom expand arrow
	$(parentEle+" select").each(function(){
		if(!$(this).hasClass('input-style-added')){
			$(this).addClass('input-style-added');
			$(this).wrap('<span class="select-wrap'+($(this).attr('class')?' '+$(this).attr('class')+'-wrap':'')+'"'+($(this).attr('id')?' id="'+$(this).attr('id')+'-wrap"':'')+'></span>');
		}
	}); 
	//wrap radio buttons in order to add custom styling
	$(parentEle+" input[type=radio]").each(function(){
		if(!$(this).hasClass('input-style-added')){
			$(this).addClass('input-style-added');
			$(this).wrap('<span class="radio-wrap'+($(this).attr('class')?' '+$(this).attr('class')+'-wrap':'')+'"'+($(this).attr('id')?' id="'+$(this).attr('id')+'-wrap"':'')+'></span>');$(this).parent().append('<span></span>');
		}
	}); 
	//wrap checkboxes in order to add custom styling
	$(parentEle+" input[type=checkbox]").each(function(){
		if(!$(this).hasClass('input-style-added')){
			$(this).addClass('input-style-added');
			$(this).wrap('<span class="check-wrap'+($(this).attr('class')?' '+$(this).attr('class')+'-wrap':'')+'"'+($(this).attr('id')?' id="'+$(this).attr('id')+'-wrap"':'')+'></span>');$(this).parent().append('<span></span>');
		}
	}); 	
}

$(document).ready(function(){inputCustomStyle();});