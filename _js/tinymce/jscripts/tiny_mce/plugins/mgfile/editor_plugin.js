/**
* Name: editor_plugin_src.js (for mgfile tinyMCE plugin)
* Author: Chris Hansen
* Distribution: Free for all to modify, distribute, and use, but I am not liable for any issues or problems.
*/

(function() {
    var strPluginURL;
    tinymce.create('tinymce.plugins.mgfilePlugin', {
        init: function(ed, url) 
        {
            strPluginURL = url;                                        // store the URL for future use..
            ed.addCommand('mcemgfile', function() {
                mgfile();              
            });
            ed.addButton('mgfile', {
                title: 'Insert/upload file',
                cmd: 'mcemgfile',
                image: url + '/img/mgfile.png'
            });
        },
        createControl: function(n, cm) {
            return null;
        },
        getPluginURL: function() { 
            return strPluginURL;
        },
        getInfo: function() {
            return {
                longname: 'file upload plugin',                
                author: 'Chris Hansen',
                authorurl: 'http://insourcemedia.com',
                infourl: 'http://insourcemedia.com',
                version: "0.1"
            };
        }
    });
    tinymce.PluginManager.add('mgfile', tinymce.plugins.mgfilePlugin);
})();

//function called when mgfile button is clicked
function mgfile() {   
	var strPluginPath = tinyMCE.activeEditor.plugins.mgfile.getPluginURL();  //path to the uploader plugin    
	var strUploaderPath = strPluginPath + "/mgfile.php";  //path to the uploader script    
  	 
    tinyMCE.activeEditor.windowManager.open({  //open the plugin popup
        file            : strUploaderPath,
        title           : 'Insert/Upload File',
        width           : 400,  
        height          : 200,
        resizable       : "yes", 
        inline          : 1,        // This parameter only has an effect if you use the inlinepopups plugin!
        close_previous  : "no"
    }, {
        //window : win, //custom values to pass
    });
  
    return false;
}







