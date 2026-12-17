
/*
 * jQuery progressCtrl plugin
 * copyright (c) 2008 Dmitry Onoprienko (http://www.indydev.com)
 * licensed under the MIT (http://www.opensource.org/licenses/mit-license.php)
 * version: 0.5.1 (dec 2008)
 * @requires jQuery v1.2+
 *
 */ 
 
(function($) {    

    function debug_log(text)
    {
        if (window.console && window.console.log) window.console.log(text);
    }

    function PBStorage()
    {
        var c = this;
        setInterval(function() { c.update(c); }, 200);
    }
    
    PBStorage.prototype =
    {
        _skinList: {},
        
        _items: {},
        
        _wlQueue: [],
        
        addItem: function(groupid, obj, onProgress)
        {
            if (groupid !== "")
            {
                if (this._items[groupid] == undefined) this._items[groupid] = [];
                this._items[groupid].push({"obj":obj, "onProgress":onProgress});
            }
        },
        
        hasControl: function(id)
        {
            return (this._items[id] != undefined);
        },
        
        progress: function(id, val)
        {
            if (this._items[id] != undefined)
            {
                val = isFinite(val)? Math.max(Math.min(val, 100), 0): 0;
                for (i = 0; i < this._items[id].length; ++i)
                {
                    this._items[id][i].onProgress(this._items[id][i].obj, val);
                }
            }
        },
        
        update: function(c)
        {   
            var upd = [];
            
            for (var i = 0; i < c._wlQueue.length; ++i)
            {
                var skin = c._skinList[c._wlQueue[i].url];
                if (skin && skin.state == 1)
                {
                    upd.push(i);
                    c._wlQueue[i].cb(skin.img);
                }
            }
            if (upd.length > 0)
            {
                this._wlQueue = $.grep(this._wlQueue, function(n, i){ return $.inArray(i, upd) == -1; });
            }
        },
        
        loadSkin: function(ctrl, url, onComplete)
        {            
            if (this._skinList[url] == undefined)
            {
                var img = document.createElement("img");
                var $img = $(img);
                $img.css({'visibility':'hidden', 'position':'absolute'});
                
                this._skinList[url] = {"img": img, "state": 0};
                                            
                $img.load((function(skin){ return function(){ skin.state = 1; onComplete(skin.img); }; }(this._skinList[url])));
                $img.error(function(e){ debug_log("unable to load skin '"+this.src+"'"); });
            
                img.src = url;
                $(ctrl).before($img);
            }
            else
            {
                this._wlQueue.push({"url":url, "cb":onComplete});
            }            
        }
    };
        
    _pbs = new PBStorage();
    
    $.fn.progressCtrl = function(arg1, options)
    {
        var options = (typeof(arg1) == "number")? $.extend({"pos":arg1}, options || {}): arg1 || {};                
        var _opts = $.extend({pos:0}, $.fn.progressCtrl.defaults, options);        
                                                
        function createCtrl(ctrl, img)
        {
            /*if () { debug_log("invalid skin dimensions '"+img.src+"'"); }*/
                        
            if (!_pbs.hasControl(ctrl.id))
            {
                var cap_w = _opts.capWidth || (img.width / 4);
                var width = Math.max(_opts.width, (cap_w * 2) + 2);
                var height = _opts.height || (img.height / (_opts.useCaps? 3: 2));
                var track_w = _opts.useCaps? width - (cap_w * 2): width;
                                
                var pb_container = $("<div />");
                
                pb_container.css({"width":width+"px", "height":height+"px", "padding":"0"});                
                
                if (_opts.title === "")
                    _pbs.addItem(ctrl.id, pb_container, function(obj, val){ obj.attr("title", val+"%");});
                else                    
                    pb_container.attr("title", _opts.title);
                    
                var label = $('#'+ctrl.id+'-label');
                if (_opts.label && label.is("span"))
                {
                    _pbs.addItem(ctrl.id, label, function(obj, val){ obj.text(val+"%");});
                }

                pb_container.addClass(_opts.containerClass);
    
                function add_cap(capType)
                {
                    if (_opts.useCaps == false || cap_w == 0) return;
                    
                    posy = -height * 2;
                    
                    var pb_cap = $("<div />");

                    pb_cap.css({"width":cap_w+"px", "height":height+"px", "padding":"0", "margin":"0", "float":"left"});
                    pb_cap.css("background-image", "url(" + img.src + ")");
                    pb_cap.css("overflow", "hidden");
                                        
                    var onProgress = (function(type, w, y){ return function(obj, val)
                    {
                        var posx_m = (type == "left")? ((val == 0)? 0: 1): ((val == 100)? 3: 2);
                        obj.css("background-position", (-posx_m*w)+"px "+y+"px");
                    };})(capType, cap_w, posy);
 
                    _pbs.addItem(ctrl.id, pb_cap, onProgress);
                    pb_container.append(pb_cap);
                }
                            
                add_cap("left");
                
                var pb_track = $("<div />");

                pb_track.css({"width":track_w+"px", "height":height+"px", "padding":"0", "margin":"0", "float":"left"});
                pb_track.css("overflow", "hidden");
                pb_track.css("background", "transparent url(" + img.src + ") repeat-x left "+(-height).toString()+"px");
                                
                pb_container.append(pb_track);
                
                var pb_ctrl = $("<div />");

                pb_ctrl.css({"width":track_w+"px", "height":height+"px", "padding":"0", "margin":"0"});
                pb_ctrl.css("background", "transparent url(" + img.src + ") repeat-x left top");
                
                var onProgress = (function(w, m){ return function(obj, val)
                {
                    var offset = Math.ceil(w * (val / 100.0));
                    obj.css("margin-left", offset+"px");
                };})(track_w, null);

                _pbs.addItem(ctrl.id, pb_ctrl, onProgress);
                pb_track.append(pb_ctrl);

                add_cap("right");
                
                _pbs.progress(ctrl.id, _opts.pos);
                
                $(ctrl).append(pb_container);
            }          
        }
        
        return this.each(function()
        {
            var ctrl = this;

            if (!_pbs.hasControl(this.id))
            {            
                $(ctrl).empty();
   
                if (_opts.skin.match(/^(?:http:\/\/)?(?:[A-Za-z0-9-_]+\.)?[A-Za-z0-9-_%&\?\/.=]+.+?\.(png|jpg|jpeg|gif)$/i))
                    _pbs.loadSkin(ctrl, _opts.skin, (function(_ctrl){ return function(img) { createCtrl(_ctrl, img); }; }(ctrl)));
                //else
                //    debug_log("invalid skin url '"+_opts.skin+"'");                                
            }
            else
            {
                _pbs.progress(ctrl.id, _opts.pos);
            }               
        });            
    };            

    $.fn.progressCtrl.defaults = 
    {
        skin: "",
        width: 100,
        height: 0,
        useCaps: true,
        capWidth: 0,
        title: "",        
        containerClass: "pbContainer",
        label: true
    };
})(jQuery); 
