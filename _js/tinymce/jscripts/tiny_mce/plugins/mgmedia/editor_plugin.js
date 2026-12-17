/**
* Name: editor_plugin_src.js (for mgmedia tinyMCE plugin)
* Author: Chris Hansen
* Distribution: Free for all to modify, distribute, and use, but I am not liable for any issues or problems.
*/

(function() {
    var strPluginURL;
    tinymce.create('tinymce.plugins.mgmediaPlugin', {
        init: function(ed, url) 
        {
            strPluginURL = url;                                        // store the URL for future use..
            ed.addCommand('mcemgmedia', function() {
                mgmedia();              
            });
            ed.addButton('mgmedia', {
                title: 'Insert/upload media',
                cmd: 'mcemgmedia',
                image: url + '/img/mgmedia.gif'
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
                longname: 'media upload plugin',                
                author: 'Chris Hansen',
                authorurl: 'http://insourcemedia.com',
                infourl: 'http://insourcemedia.com',
                version: "0.1"
            };
        }
    });
    tinymce.PluginManager.add('mgmedia', tinymce.plugins.mgmediaPlugin);
})();

//function called when mgmedia button is clicked
function mgmedia() {   
	var strPluginPath = tinyMCE.activeEditor.plugins.mgmedia.getPluginURL();  //path to the uploader plugin    
	var strUploaderPath = strPluginPath + "/mgmedia.php";  //path to the uploader script    
  	 
    tinyMCE.activeEditor.windowManager.open({  //open the plugin popup
        file            : strUploaderPath,
        title           : 'Insert/Upload Media',
        width           : 450,  
        height          : 380,
        resizable       : "yes", 
        inline          : 1,        // This parameter only has an effect if you use the inlinepopups plugin!
        close_previous  : "no"
    }, {
        //window : win, //custom values to pass
    });
  
    return false;
}







