<?php

$layoutData=$_POST['layoutData'] ?? '[]';
$layout=json_decode($layoutData,true);
$inputMode = 'location';

if (isset($_POST['inputMode']) && in_array($_POST['inputMode'], ['location', 'feet'], true)) {
$inputMode = $_POST['inputMode'];
}

if(!is_array($layout)){
$layout=[];
}

$processed=[];

foreach($layout as $type=>$blocks){

foreach($blocks as $block){

$coords=[];

foreach($block as $corner){

$p=explode(",",$corner);

$coords[]=[
"lat"=>(float)$p[0],
"lng"=>(float)$p[1]
];

}

// compute centroid (simple average of vertices)
$sumLat = 0.0;
$sumLng = 0.0;
$count = 0;
foreach($coords as $c){
	$sumLat += $c['lat'];
	$sumLng += $c['lng'];
	$count++;
}

$centroid = ['lat'=>0.0,'lng'=>0.0];
if($count > 0){
	$centroid['lat'] = $sumLat / $count;
	$centroid['lng'] = $sumLng / $count;
}

$processed[$type][] = [
	'coords' => $coords,
	'centroid' => $centroid
];

}

}

?>

<!DOCTYPE html>
<html>
<head>

<style>
html,body{
height:100%;
margin:0;
}

#map{
height:100%;
}
</style>

<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCyxXp18JT8KEytwPvtGW5jeo01BzSbvHA"></script>

<script>

var map; // global map reference so toggle3D() can access it

function initMap(){

var layout=<?php echo json_encode($processed); ?>;

var typeCounters = {};

	map = new google.maps.Map(document.getElementById("map"),{
zoom:18,
center:{lat:13.11044,lng:80.06276},
mapTypeId:"satellite"
});
/* ---------- DRAW FUNCTION ---------- */

function draw(type,style){

	if(!layout[type]) return;

	typeCounters[type] = typeCounters[type] || 0;

	layout[type].forEach(function(poly){

		// support both old format (array of coords) and new format ({coords, centroid})
		var paths = poly.coords ? poly.coords : poly;

		// If the provided path has fewer than 3 points (likely a point/line),
		// render as marker(s) instead of a polygon (useful for trees).
		if(Array.isArray(paths) && paths.length < 3){
			paths.forEach(function(pt){
				var pos = { lat: pt.lat, lng: pt.lng };
				typeCounters[type]++;
				var labelText = type.charAt(0).toUpperCase() + type.slice(1) + ' ' + typeCounters[type];
				new google.maps.Marker({
					position: pos,
					map: map,
					icon: {
						path: google.maps.SymbolPath.CIRCLE,
						scale: 6,
						fillColor: style.fill,
						fillOpacity: 1,
						strokeColor: style.stroke,
						strokeWeight: 1
					},
					label: {
						text: labelText,
						color: '#ffffff',
						fontSize: '12px',
						fontWeight: 'bold'
					}
				});
			});
			return;
		}

		new google.maps.Polygon({
			paths: paths,
			strokeColor: style.stroke,
			strokeWeight: 2,
			fillColor: style.fill,
			fillOpacity: style.opacity,
			map: map
		});

		// centroid (use provided or compute)
		var center = poly.centroid ? poly.centroid : null;
		if(!center){
			var sumLat = 0, sumLng = 0;
			paths.forEach(function(pt){ sumLat += pt.lat; sumLng += pt.lng; });
			center = { lat: sumLat / paths.length, lng: sumLng / paths.length };
		}

		// label
		typeCounters[type]++;
		var labelText = type.charAt(0).toUpperCase() + type.slice(1) + ' ' + typeCounters[type];

		// invisible icon but show label text at centroid
		new google.maps.Marker({
			position: center,
			map: map,
			icon: { path: google.maps.SymbolPath.CIRCLE, scale: 0 },
			label: {
				text: labelText,
				color: '#ffffff',
				fontSize: '12px',
				fontWeight: 'bold'
			}
		});

	});

}

/* ---------- STYLES ---------- */

draw("plot",{
stroke:"#ffffff",
fill:"#f5e6c8",
opacity:0.8
});

draw("road",{
stroke:"#181717",
fill:"#181717",
opacity:1
});

draw("garden",{
stroke:"#1e7e34",
fill:"#27ae60",
opacity:0.7
});

draw("playarea",{
stroke:"#caa300",
fill:"#f1c40f",
opacity:0.7
});
draw("tree",{
stroke:"#10d20d",
fill:"#27ae60",
opacity:0.7
});

}

</script>

<style>
/* 3D toggle button */
#btn3d{
position:absolute;
top:62px;
right:4px;
z-index:9999;
background:#2c3e50;
color:#fff;
border:0;
padding:8px 10px;
cursor:pointer;
border-radius:4px;
box-shadow:0 2px 6px rgba(0,0,0,0.3);
}
</style>

<script>
var is3D = false;
function toggle3D(){
	if(!map) return;
	if(!is3D){
		try{ map.setTilt(45); map.setHeading(0); }catch(e){}
		document.getElementById('btn3d').textContent = 'Exit 3D';
		is3D = true;
	}else{
		try{ map.setTilt(0); map.setHeading(0); }catch(e){}
		document.getElementById('btn3d').textContent = '3D View';
		is3D = false;
	}
}
</script>

</head>

<body onload="initMap()">
<form id="back-preview-form" method="post" action="preview.php" style="position:absolute;top:650px;left:10px;z-index:9999;">
<input type="hidden" name="layoutData" value='<?php echo htmlspecialchars($layoutData,ENT_QUOTES,"UTF-8"); ?>'>
<input type="hidden" name="inputMode" value="<?php echo htmlspecialchars($inputMode,ENT_QUOTES,"UTF-8"); ?>">
<button type="button" onclick="goBackToPreview()" style="color:#ecf0f1;text-decoration:none;background:#000;padding:5px;border:0;cursor:pointer;">
Back to Editor
</button>
</form>
<button id="btn3d" type="button" onclick="toggle3D()">3D View</button>
<img src="SalezCRM-Logo.png" alt="SalezCRM Logo" style="position:absolute;top:97px;right:-19px;width:120px;z-index:9999;opacity:50;">
<div id="map"></div>

<script>
function goBackToPreview(){
if(window.history.length > 1){
window.history.back();
return;
}

document.getElementById("back-preview-form").submit();
}
</script>

</body>
</html>
