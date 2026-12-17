<?php #UPDATED FOR Nose Jammer v3 - 6/15/19 - locator style classes are in the _layout.css file

require_once($_SERVER['DOCUMENT_ROOT']."/_libs/_libs_inc.php");

//if this page was called on its own, attempt to return requested store records
if(strpos($_SERVER['PHP_SELF'],'estore-storefinder.php')){#error_log('ajax called');
	
	// Get parameters from URL
	$center_lat = $_GET["lat"];
	$center_lng = $_GET["lng"];
	$radius = $_GET["radius"];
	
	// Start XML file, create parent node
	$dom = new DOMDocument("1.0");
	$node = $dom->createElement("markers");
	$parnode = $dom->appendChild($node);

  $showCountry=$_SESSION['sitePanels'][$curPanel]['country']; //added for RaceGas 5-10-22
  $singleAddress=$_SESSION['sitePanels']['_estore_storefinder']['singleAddress']; //added for RaceGas 5-10-22
	
	// Search the rows in the markers table
	$qString="SELECT name, address,".(!$singleAddress?" city, state, zip,":"").($showCountry?" country,":"").
  " phone, website, latitude, longitude, ( 3959 * acos( cos( radians('%s') ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians('%s') ) + sin( radians('%s') ) * sin( radians( latitude ) ) ) ) AS distance ".
	"FROM _estore_storefinder WHERE approved='1' HAVING distance < '%s' ORDER BY distance";
	$query = sprintf($qString,
	  processDB('escape',$center_lat),
	  processDB('escape',$center_lng),
	  processDB('escape',$center_lat),
	  processDB('escape',$radius));
	  
	#error_log($query);
	  
	$result = processDB('query',$query);
	
	if(!$result){die("Invalid query: " . processDB('errorCk'));}
	
	header("Content-type: text/xml");
	
	// Iterate through the rows, adding XML nodes for each
	while ($row = @processDB('assoc',$result)){#error_log('opt found: '.$row['name']);
	  $node = $dom->createElement("marker");
	  $newnode = $parnode->appendChild($node);
	  $newnode->setAttribute("name", $row['name']);
	  $newnode->setAttribute("phone", $row['phone']);
	  $newnode->setAttribute("website", $row['website']);
	  $mapLink='https://maps.google.com/maps?q='.urlencode(str_replace("\n",", ",$row['address']).($singleAddress?'':', '.$row['city'].', '.$row['state'].' '.$row['zip'])).'&hl=e';
	  $newnode->setAttribute("directions", $mapLink);
	  $newnode->setAttribute("address", nl2br($row['address']).($singleAddress?'':'<br />'.$row['city'].', '.$row['state'].' '.$row['zip']));//.'<br />&#x203a; <a style="font-size:90%;" href="'.$mapLink.'" target="_blank">Get Directions</a>');
	  $newnode->setAttribute("lat", $row['latitude']);
	  $newnode->setAttribute("lng", $row['longitude']);
	  $newnode->setAttribute("distance", $row['distance']);
	}
	
	echo $dom->saveXML();
	exit; 
	
}else{

	ob_start(); 
	?>
    <script type="text/javascript">
	
    var map;
    var markers = [];
    var infoWindow;
	
	function toggleSearchBtn(dir){ //console.log('toggleSearchBtn, dir: '+dir);
	  $("#locatorSearchBtn").css({display:dir=='hide'?'none':'inline-block'});
   	  $("#locatorSearching").css({display:dir=='hide'?'inline-block':'none'});
	}

    function loadLocatorMap(){//console.log('loadLocatorMap');
      map = new google.maps.Map(document.getElementById("locatorMap"), {
        center: new google.maps.LatLng(40, -100),
        zoom: 4,
        mapTypeId: 'roadmap',
        mapTypeControlOptions: {style: google.maps.MapTypeControlStyle.DROPDOWN_MENU}
      });
      infoWindow = new google.maps.InfoWindow();
	  clearLocations();
	  <?php if($reqVars['locSearch']){ ?>searchLocations();<?php } ?>
   }

   function searchLocations(){//console.log('searchLocations');
   	 toggleSearchBtn('hide');
     var address = document.getElementById("locatorAddress").value;
     var geocoder = new google.maps.Geocoder();
    geocoder.geocode({address: address}, function(results, status) {//console.log('status: '+status);console.log(google.maps.GeocoderStatus.OK);//console.log(results);
       if (status == google.maps.GeocoderStatus.OK) {
        searchLocationsNear(results[0].geometry.location);
       } else {
         alert('Sorry, '+address+' not found');
       }
     });
   	 toggleSearchBtn('show');
   }

   function clearLocations(noLoc){//console.log('clearLocations');
     infoWindow.close();
     for (var i = 0; i < markers.length; i++) {
       markers[i].setMap(null);
     }
     markers.length = 0;
	 $("#locatorList").html(noLoc==1?'':$("#locatorListDef").val());
   }

   function searchLocationsNear(center){//console.log('searchLocationsNear');
      clearLocations(1); 

      var radius = document.getElementById('locatorRadius').value;
      var searchUrl = '/content/pages/estore-storefinder.php?lat=' + center.lat() + '&lng=' + center.lng() + '&radius=' + radius; //console.log(searchUrl);
      downloadUrl(searchUrl, function(data) {//console.log(data);
        var xml = parseXml(data);
        var markerNodes = xml.documentElement.getElementsByTagName("marker");
        if(markerNodes.length==0){alert("No locations were found in your search radius.\nPlease try another address, or expand the radius");}
        else{
          var bounds = new google.maps.LatLngBounds();
          for (var i = 0; i < markerNodes.length; i++) {
            var name = markerNodes[i].getAttribute("name");
            var phone = markerNodes[i].getAttribute("phone");
            var website = markerNodes[i].getAttribute("website");
            var address = markerNodes[i].getAttribute("address");
            var directions = markerNodes[i].getAttribute("directions");
            var distance = parseFloat(markerNodes[i].getAttribute("distance")).toFixed(1);
            var latlng = new google.maps.LatLng(
              parseFloat(markerNodes[i].getAttribute("lat")),
              parseFloat(markerNodes[i].getAttribute("lng"))
            );
            createOption(name, address, phone, website, distance, directions, i);
            createMarker(latlng, name, address, phone, website, distance, directions);
            bounds.extend(latlng);
          }
          map.fitBounds(bounds);
        }
      });
    }
  
    function createMarker(latlng, name, address, phone, website, distance, directions) {
      //var html = "<strong>" + name + "</strong> <br />" + address + '<br /><a href="'+directions+'" target="_blank" style="font-size:.9em;">&#x203a; Get Directions</a>';
      var markerItm = '<div class="locatorMarkerEnclose"><div>' + name + '</div><span>('+distance+'mi)</span><p>'+address+'</p><p><a href="tel:'+phone+'">'+phone+'</a></p><p><a href="'+directions+'" target="_blank">&#x203a; Get Directions</a></p></div>';
      var marker = new google.maps.Marker({
        map: map,
        position: latlng
      });
      google.maps.event.addListener(marker, 'click', function() {
        infoWindow.setContent(markerItm);
        infoWindow.open(map, marker);
      });
      markers.push(marker);
    }

    function createOption(name, address, phone, website, distance, directions, markerNum) {
      /*google.maps.event.trigger(markers[markerNum], 'click');*/
	  var listItm='<div class="locatorLocEnclose"><div>'+name+'</div><span>('+distance+'mi)</span><p>'+address+'</p><p>'+phone+'</p><p><a href="'+directions+'" class="cssBtn2" target="_blank">Directions <span>&#x203a;</span></a></p></div>';
	  $("#locatorList").append(listItm);
    }

    function downloadUrl(url, callback) {
      var request = window.ActiveXObject ?
          new ActiveXObject('Microsoft.XMLHTTP') :
          new XMLHttpRequest;

      request.onreadystatechange = function() {
        if (request.readyState == 4) {
          request.onreadystatechange = doNothing;
          callback(request.responseText, request.status);
        }
      };

      request.open('GET', url, true);
      request.send(null);
    }

    function parseXml(str) {
      if (window.ActiveXObject) {
        var doc = new ActiveXObject('Microsoft.XMLDOM');
        doc.loadXML(str);
        return doc;
      } else if (window.DOMParser) {
        return (new DOMParser).parseFromString(str, 'text/xml');
      }
    }

    function doNothing(){}

  </script>
   <script src="https://maps.googleapis.com/maps/api/js?key=<?php print accessData('googleApiKey'); ?>&callback=loadLocatorMap" async defer></script>
    <div id="locatorInputs">
    	  <span>Find Retailers:</span>
        <input type="text" id="locatorAddress" value="<?php print $reqVars['locSearch']?$reqVars['locSearch']:''; ?>" placeholder="Enter address or zip code"  />
        <div>
        <select id="locatorRadius">
          <option value="25" selected>25 miles</option>
          <option value="50">50 miles</option>
          <option value="75">75 miles</option>
          <option value="100">100 miles</option>
          <option value="100">150 miles</option>
          <option value="200">200 miles</option>
          <option value="300">300 miles</option>
        </select>
        <a id="locatorSearchBtn" href="javascript:void(0);" onclick="searchLocations();" class="cssBtn2 cssBtnInline">Search</a>
        <a id="locatorSearching" href="javascript:void(0);" class="cssBtnDead cssBtnInline" style="display:none;">Searching</a>
        </div>
    </div>
     
    <div id="locatorMapListContainer" class="flex-container">
        <div id="locatorList"></div>
        <input type="hidden" id="locatorListDef" value="<p>Please enter a location or zip code above to search for retailers near you.</p>" />
        <div id="locatorMap"></div>
	</div>
	<?php $pData['actionContent'].=ob_get_clean();
	require_once($_SERVER['DOCUMENT_ROOT']."/content/pages/_page.php");
}












?>