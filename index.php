<?php
$existingLayout = [];
$inputMode = 'location';

if (isset($_POST['inputMode']) && in_array($_POST['inputMode'], ['location', 'feet'], true)) {
    $inputMode = $_POST['inputMode'];
}

if (isset($_POST['layout']) && is_array($_POST['layout'])) {
    $existingLayout = $_POST['layout'];
} elseif (isset($_POST['layoutData'])) {
    $decoded = json_decode($_POST['layoutData'], true);
    if (is_array($decoded)) {
        $existingLayout = $decoded;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Layout Builder</title>

<style>
body{
font-family:Arial;
background:#f4f6f9;
padding:20px;
}

#layout-container{
display:block;
}

#columns{
display:flex;
gap:16px;
align-items:flex-start;
}

.col{
width:320px;
background:#f8fbff;
border-radius:6px;
box-shadow:0 2px 6px rgba(0,0,0,0.05);
padding:10px;
}

.col-title{
margin:0 0 8px 0;
padding:0 4px;
font-size:16px;
}

.col-inner{
max-height:68vh;
overflow:auto;
display:flex;
flex-direction:column;
gap:12px;
}

.block{
padding:15px;
border-radius:6px;
box-shadow:0 2px 6px rgba(0,0,0,0.1);
background:white;
position:relative;
}

.road{
background:#555;
color:white;
}

.plot{
background:#fff;
}

.garden{
background:#eafaf1;
}

.playarea{
background:#fcf3cf;
}

.tree{
background:#eef7ff;
}

.corner-row{
margin-bottom:6px;
}

input{
width:100%;
padding:6px;
box-sizing:border-box;
}

.toolbar{
margin-bottom:20px;
}

.toolbar button{
padding:10px 15px;
margin-right:10px;
border:none;
cursor:pointer;
color:white;
border-radius:4px;
}

.mode-toggle{
display:flex;
align-items:center;
gap:10px;
margin:14px 0 20px;
flex-wrap:wrap;
}

.mode-label{
font-weight:bold;
color:#2c3e50;
}

.mode-btn{
padding:9px 16px;
border:1px solid #c7d2db;
background:#ffffff;
color:#2c3e50;
border-radius:999px;
cursor:pointer;
}

.mode-btn.active{
background:#2d9cdb;
border-color:#2d9cdb;
color:#ffffff;
}

.mode-help{
margin:0;
color:#5f6c7b;
font-size:13px;
}

.mode-section.hidden{
display:none;
}

.feet-grid{
display:grid;
grid-template-columns:repeat(2, minmax(0, 1fr));
gap:10px;
}

.feet-field label{
display:block;
font-size:12px;
font-weight:bold;
margin-bottom:4px;
}

.mode-note{
margin:10px 0 0;
font-size:12px;
line-height:1.4;
color:#5f6c7b;
}

.remove-btn{
position:absolute;
top:8px;
right:8px;
background:#e74c3c;
color:white;
border:none;
padding:6px 8px;
border-radius:4px;
cursor:pointer;
font-size:12px;
}

.btn-plot{
background:#e74c3c;
}

.btn-road{
background:#7f8c8d;
}

.btn-garden{
background:#27ae60;
}

.btn-play{
background:#f1c40f;
color:black;
}

.loc-label{
font-weight:bold;
font-size:12px;
}

.remove-loc{
float:right;
margin-top:-6px;
padding:2px 6px;
}

.add-location-btn{
margin-top:8px;
}
</style>
</head>

<body>

<h2>Layout Builder</h2>
<a href="draganddrop.php" target="_blank">Try Drag &amp; Drop Editor</a>
<img src="SalezCRM-Logo.png" alt="SalezCRM Logo" style="position:absolute;top:10px;right:-5px;width:120px;z-index:9999;opacity:20;">

<div class="toolbar">
<button class="btn-plot" type="button" onclick="addBlock('plot')">+ Plot</button>
<button class="btn-road" type="button" onclick="addBlock('road')">+ Road</button>
<button class="btn-garden" type="button" onclick="addBlock('garden')">+ Garden</button>
<button class="btn-play" type="button" onclick="addBlock('playarea')">+ Play Area</button>
<button class="btn-tree" type="button" style="background:#2d9cdb;" onclick="addBlock('tree')">+ Tree</button>
    <!-- Import GeoJSON -->
    <input type="file" id="import-file" accept="application/json,application/geo+json" style="display:inline-block;margin-left:12px;" />
    <button type="button" id="import-btn" style="padding:9px 12px;border-radius:6px;background:#34495e;color:#fff;border:none;cursor:pointer;margin-left:6px;">Import JSON</button>
</div>

<div class="mode-toggle">
<span class="mode-label">Input Mode</span>
<button class="mode-btn" type="button" data-mode="location" onclick="setInputMode('location')">Location</button>
<button class="mode-btn" type="button" data-mode="feet" onclick="setInputMode('feet')">Feet</button>
<p class="mode-help">Location keeps latitude/longitude points. Feet shows Top, Bottom, Left, Right and updates the preview shape from those values.</p>
</div>

<form action="preview.php" method="post">
<input type="hidden" name="inputMode" id="input-mode-input" value="<?php echo htmlspecialchars($inputMode, ENT_QUOTES, 'UTF-8'); ?>">

<div id="columns">
<div class="col" id="col-plot">
<h3 class="col-title">Plots</h3>
<div class="col-inner" id="col-plot-inner"></div>
</div>
<div class="col" id="col-road">
<h3 class="col-title">Roads</h3>
<div class="col-inner" id="col-road-inner"></div>
</div>
<div class="col" id="col-garden">
<h3 class="col-title">Gardens</h3>
<div class="col-inner" id="col-garden-inner"></div>
</div>
<div class="col" id="col-playarea">
<h3 class="col-title">Play Areas</h3>
<div class="col-inner" id="col-playarea-inner"></div>
</div>
<div class="col" id="col-tree">
<h3 class="col-title">Trees</h3>
<div class="col-inner" id="col-tree-inner"></div>
</div>
</div>

<br>
<input type="submit" value="Show Layout">

</form>

<script>
var existingLayout = <?php echo json_encode($existingLayout); ?>;
var inputMode = <?php echo json_encode($inputMode); ?>;

const MODE_LOCATION = "location";
const MODE_FEET = "feet";

let typeCounters = {};

let baseLat = 13.11044;
let baseLng = 80.06260;
let meter = 0.00001;
let feetUnit = meter * 0.3048;

let cursorLat = baseLat;
let cursorLng = baseLng;

let plotSize = 15 * meter;
let roadSize = 9 * meter;
let gardenSize = 18 * meter;
let playSize = 18 * meter;
let gap = 1 * meter;

function formatNumber(value, decimals){
if(!Number.isFinite(value)) return "";
return Number(value.toFixed(decimals)).toString();
}

function pointToInputValue(point){
return formatNumber(point.lat, 6) + "," + formatNumber(point.lng, 6);
}

function feetToLat(feet){
return baseLat + (feet * feetUnit);
}

function feetToLng(feet){
return baseLng + (feet * feetUnit);
}

function latToFeet(lat){
return (lat - baseLat) / feetUnit;
}

function lngToFeet(lng){
return (lng - baseLng) / feetUnit;
}

function normalizeBounds(bounds){
const top = Math.min(bounds.top, bounds.bottom);
const bottom = Math.max(bounds.top, bounds.bottom);
const left = Math.min(bounds.left, bounds.right);
const right = Math.max(bounds.left, bounds.right);

return { top, bottom, left, right };
}

function createSquare(lat, lng, size){
return [
{ lat: lat, lng: lng },
{ lat: lat, lng: lng + size },
{ lat: lat + size, lng: lng + size },
{ lat: lat + size, lng: lng }
];
}

function createTriangle(lat, lng, size){
return [
{ lat: lat, lng: lng },
{ lat: lat + size, lng: lng + (size / 2) },
{ lat: lat, lng: lng + size }
];
}

function createPentagon(lat, lng, size){
return [
{ lat: lat, lng: lng },
{ lat: lat + size, lng: lng + (size * 0.4) },
{ lat: lat + (size * 0.7), lng: lng + size },
{ lat: lat - (size * 0.2), lng: lng + size },
{ lat: lat - (size * 0.4), lng: lng + (size * 0.4) }
];
}

function createRoad(lat, lng, width){
let half = width / 2;

return [
{ lat: lat - half, lng: lng },
{ lat: lat - half, lng: lng + 0.001 },
{ lat: lat + half, lng: lng + 0.001 },
{ lat: lat + half, lng: lng }
];
}

function createLocationRowElement(type, index, point, rowNumber){
const row = document.createElement("div");
row.className = "corner-row location-row";

const label = document.createElement("span");
label.className = "loc-label";
label.textContent = "Location " + rowNumber;

const removeBtn = document.createElement("button");
removeBtn.type = "button";
removeBtn.className = "remove-loc";
removeBtn.textContent = "x";
removeBtn.onclick = function(){
removeLocation(removeBtn);
};

const br = document.createElement("br");

const input = document.createElement("input");
input.type = "text";
input.name = "layout[" + type + "][" + index + "][]";
input.value = pointToInputValue(point);
input.className = "location-value";

row.appendChild(label);
row.appendChild(removeBtn);
row.appendChild(br);
row.appendChild(input);

return row;
}

function createFeetFieldElement(labelText, key){
const wrap = document.createElement("div");
wrap.className = "feet-field";

const label = document.createElement("label");
label.textContent = labelText;

const input = document.createElement("input");
input.type = "number";
input.step = "0.01";
input.className = "feet-value";
input.dataset.feetKey = key;

wrap.appendChild(label);
wrap.appendChild(input);

return wrap;
}

function getLocationPanel(block){
return block.querySelector(".location-panel");
}

function getAddLocationButton(block){
return block.querySelector(".add-location-btn");
}

function parsePoint(point){
if(typeof point === "string"){
const split = point.split(",");
return {
lat: parseFloat(split[0]),
lng: parseFloat(split[1])
};
}

if(point && typeof point === "object"){
return {
lat: parseFloat(point.lat),
lng: parseFloat(point.lng)
};
}

return {
lat: NaN,
lng: NaN
};
}

function parseLocationValue(value){
if(typeof value !== "string") return null;
const split = value.split(",");
if(split.length < 2) return null;

const lat = parseFloat(split[0]);
const lng = parseFloat(split[1]);

if(!Number.isFinite(lat) || !Number.isFinite(lng)) return null;

return { lat, lng };
}

function getLocationPointsFromBlock(block){
return Array.from(block.querySelectorAll(".location-row input"))
.map((input) => parseLocationValue(input.value.trim()))
.filter((point) => point !== null);
}

function deriveFeetBounds(points){
if(!Array.isArray(points) || points.length === 0){
return {
top: 0,
bottom: 0,
left: 0,
right: 0
};
}

let minLat = Infinity;
let maxLat = -Infinity;
let minLng = Infinity;
let maxLng = -Infinity;

points.forEach((point) => {
if(!Number.isFinite(point.lat) || !Number.isFinite(point.lng)) return;
minLat = Math.min(minLat, point.lat);
maxLat = Math.max(maxLat, point.lat);
minLng = Math.min(minLng, point.lng);
maxLng = Math.max(maxLng, point.lng);
});

if(!Number.isFinite(minLat) || !Number.isFinite(minLng)){
return {
top: 0,
bottom: 0,
left: 0,
right: 0
};
}

return {
top: latToFeet(minLat),
bottom: latToFeet(maxLat),
left: lngToFeet(minLng),
right: lngToFeet(maxLng)
};
}

function setFeetFields(block, bounds){
["top", "bottom", "left", "right"].forEach((key) => {
const input = block.querySelector('[data-feet-key="' + key + '"]');
if(input){
input.value = formatNumber(bounds[key], 2);
}
});
}

function getFeetBoundsFromBlock(block){
const values = {};

for(const key of ["top", "bottom", "left", "right"]){
const input = block.querySelector('[data-feet-key="' + key + '"]');
if(!input) return null;
const value = parseFloat(input.value);
if(!Number.isFinite(value)) return null;
values[key] = value;
}

return normalizeBounds(values);
}

function buildPointsFromFeet(type, bounds){
const safe = normalizeBounds(bounds);
const width = safe.right - safe.left;
const height = safe.bottom - safe.top;
const midX = safe.left + (width / 2);
const midY = safe.top + (height / 2);

if(type === "tree"){
return [
{ lat: feetToLat(midY), lng: feetToLng(midX) }
];
}

if(type === "playarea"){
return [
{ lat: feetToLat(safe.top), lng: feetToLng(safe.left) },
{ lat: feetToLat(safe.bottom), lng: feetToLng(midX) },
{ lat: feetToLat(safe.top), lng: feetToLng(safe.right) }
];
}

if(type === "garden"){
return [
{ lat: feetToLat(safe.top), lng: feetToLng(midX) },
{ lat: feetToLat(safe.top + (height * 0.35)), lng: feetToLng(safe.right) },
{ lat: feetToLat(safe.bottom), lng: feetToLng(safe.left + (width * 0.8)) },
{ lat: feetToLat(safe.bottom), lng: feetToLng(safe.left + (width * 0.2)) },
{ lat: feetToLat(safe.top + (height * 0.35)), lng: feetToLng(safe.left) }
];
}

return [
{ lat: feetToLat(safe.top), lng: feetToLng(safe.left) },
{ lat: feetToLat(safe.top), lng: feetToLng(safe.right) },
{ lat: feetToLat(safe.bottom), lng: feetToLng(safe.right) },
{ lat: feetToLat(safe.bottom), lng: feetToLng(safe.left) }
];
}

function syncFeetFromLocations(block){
const points = getLocationPointsFromBlock(block);
const bounds = deriveFeetBounds(points);
setFeetFields(block, bounds);
}

function renumberLocations(block){
if(!block) return;

const type = block.dataset.type;
const index = block.dataset.index;
const rows = Array.from(block.querySelectorAll(".location-row"));

rows.forEach((row, i) => {
const label = row.querySelector(".loc-label");
if(label){
label.textContent = "Location " + (i + 1);
}

const input = row.querySelector("input[type='text']");
if(input){
input.name = "layout[" + type + "][" + index + "][]";
}
});
}

function setLocationRows(block, points){
const panel = getLocationPanel(block);
const addBtn = getAddLocationButton(block);
if(!panel || !addBtn) return;

panel.querySelectorAll(".location-row").forEach((row) => row.remove());

points.forEach((point, i) => {
panel.insertBefore(
createLocationRowElement(block.dataset.type, block.dataset.index, point, i + 1),
addBtn
);
});

renumberLocations(block);
}

function syncLocationsFromFeet(block){
const bounds = getFeetBoundsFromBlock(block);
if(!bounds) return;

const points = buildPointsFromFeet(block.dataset.type, bounds);
setLocationRows(block, points);
}

function wireBlockEvents(block){
block.addEventListener("input", function(event){
if(event.target.matches(".location-row input")){
syncFeetFromLocations(block);
}

if(event.target.matches(".feet-value")){
syncLocationsFromFeet(block);
}
});
}

function applyModeToBlock(block){
const locationPanel = block.querySelector(".location-panel");
const feetPanel = block.querySelector(".feet-panel");
const showFeet = inputMode === MODE_FEET;

if(locationPanel){
locationPanel.classList.toggle("hidden", showFeet);
}

if(feetPanel){
feetPanel.classList.toggle("hidden", !showFeet);
}
}

function setInputMode(mode){
if(mode !== MODE_LOCATION && mode !== MODE_FEET) return;

inputMode = mode;

const modeInput = document.getElementById("input-mode-input");
if(modeInput){
modeInput.value = mode;
}

document.querySelectorAll(".mode-btn").forEach((button) => {
button.classList.toggle("active", button.dataset.mode === mode);
});

document.querySelectorAll(".block").forEach((block) => {
applyModeToBlock(block);
});
}

function normalizeBlocks(blocks){
if(Array.isArray(blocks)) return blocks;
if(blocks && typeof blocks === "object") return Object.values(blocks);
return [];
}

function renderBlock(type, points){
let innerId = "col-" + type + "-inner";
let container = document.getElementById(innerId) || document.getElementById("layout-container");

let div = document.createElement("div");
div.className = "block " + type;
div.dataset.type = type;

typeCounters[type] = (typeCounters[type] || 0) + 1;
const localIndex = typeCounters[type];
div.dataset.index = localIndex;

const removeBtn = document.createElement("button");
removeBtn.type = "button";
removeBtn.className = "remove-btn";
removeBtn.textContent = "Remove";
removeBtn.onclick = function(){
removeBlock(div, type);
};

const title = document.createElement("h3");
title.textContent = type.toUpperCase() + " " + localIndex;

const locationPanel = document.createElement("div");
locationPanel.className = "mode-section location-panel";

const addBtn = document.createElement("button");
addBtn.type = "button";
addBtn.textContent = "+ Add Location";
addBtn.className = "add-location-btn";
addBtn.onclick = function(){
addLocation(div);
};

locationPanel.appendChild(addBtn);

const feetPanel = document.createElement("div");
feetPanel.className = "mode-section feet-panel";

const feetGrid = document.createElement("div");
feetGrid.className = "feet-grid";
feetGrid.appendChild(createFeetFieldElement("Top", "top"));
feetGrid.appendChild(createFeetFieldElement("Bottom", "bottom"));
feetGrid.appendChild(createFeetFieldElement("Left", "left"));
feetGrid.appendChild(createFeetFieldElement("Right", "right"));

const note = document.createElement("p");
note.className = "mode-note";
note.textContent = "Edit these feet values and the matching plot or object shape will be rebuilt automatically for preview.";

feetPanel.appendChild(feetGrid);
feetPanel.appendChild(note);

div.appendChild(removeBtn);
div.appendChild(title);
div.appendChild(locationPanel);
div.appendChild(feetPanel);

container.appendChild(div);

setLocationRows(div, points);
wireBlockEvents(div);
syncFeetFromLocations(div);
applyModeToBlock(div);
}

function addBlock(type){
let lat = cursorLat;
let lng = cursorLng;
let points = [];

if(type === "plot"){
points = createSquare(lat, lng, plotSize);
cursorLng += plotSize + gap;
} else if(type === "road"){
points = createRoad(lat, lng, roadSize);
cursorLng += roadSize + (20 * meter);
} else if(type === "garden"){
points = createPentagon(lat, lng, gardenSize);
cursorLng += gardenSize + gap;
} else if(type === "playarea"){
points = createTriangle(lat, lng, playSize);
cursorLng += playSize + gap;
} else if(type === "tree"){
points = [
{ lat: lat, lng: lng }
];
cursorLng += 5 * meter;
}

renderBlock(type, points);
}

function loadExistingLayout(){
if(!existingLayout || typeof existingLayout !== "object") return;

let maxLng = cursorLng;

Object.keys(existingLayout).forEach((type) => {
let blocks = normalizeBlocks(existingLayout[type]);

blocks.forEach((block) => {
let points = normalizeBlocks(block)
.map(parsePoint)
.filter((point) => Number.isFinite(point.lat) && Number.isFinite(point.lng));

if(points.length === 0) return;

points.forEach((point) => {
if(point.lng > maxLng) maxLng = point.lng;
});

renderBlock(type, points);
});
});

cursorLng = maxLng + gap;
}

function removeLocation(button){
if(!button) return;

const row = button.closest(".location-row");
if(!row) return;

const block = row.closest(".block");
row.remove();

if(block){
renumberLocations(block);
syncFeetFromLocations(block);
}
}

function addLocation(block){
if(!block) return;

const type = block.dataset.type;
const index = block.dataset.index;
const panel = getLocationPanel(block);
const addBtn = getAddLocationButton(block);
if(!panel || !addBtn) return;

const points = getLocationPointsFromBlock(block);
let point = { lat: baseLat, lng: baseLng };

if(points.length > 0){
let sumLat = 0;
let sumLng = 0;

points.forEach((existingPoint) => {
sumLat += existingPoint.lat;
sumLng += existingPoint.lng;
});

point = {
lat: sumLat / points.length,
lng: sumLng / points.length
};
}

const rowNumber = panel.querySelectorAll(".location-row").length + 1;
panel.insertBefore(createLocationRowElement(type, index, point, rowNumber), addBtn);
renumberLocations(block);
syncFeetFromLocations(block);
}

function removeBlock(el, type){
if(!el) return;

const innerId = "col-" + type + "-inner";
const container = document.getElementById(innerId) || document.getElementById("layout-container");
el.remove();

const remaining = container.querySelectorAll(".block." + type);
remaining.forEach((block, idx) => {
const newIndex = idx + 1;
const title = block.querySelector("h3");
if(title){
title.textContent = type.toUpperCase() + " " + newIndex;
}

block.dataset.index = newIndex;
renumberLocations(block);
syncFeetFromLocations(block);
});

typeCounters[type] = remaining.length;
}

loadExistingLayout();
setInputMode(inputMode);

// --- GeoJSON Import handlers ---
document.getElementById('import-btn').addEventListener('click', function(){
    const fileInput = document.getElementById('import-file');
    if(!fileInput || !fileInput.files || !fileInput.files.length){
        alert('Please choose a JSON file to import.');
        return;
    }

    const file = fileInput.files[0];
    const reader = new FileReader();
    reader.onload = function(e){
        try{
            const json = JSON.parse(e.target.result);
            importGeoJSON(json);
        }catch(err){
            alert('Failed to parse JSON: ' + err.message);
        }
    };
    reader.readAsText(file);
});

function importGeoJSON(data){
    if(!data) return alert('Invalid JSON');
    const features = data.features || [];
    if(!Array.isArray(features) || features.length === 0) return alert('No features found in the JSON');

    const allowed = ['plot','road','garden','playarea','tree'];

    features.forEach((feat) => {
        if(!feat.geometry) return;
        // determine feature type: prefer feature.properties.type, else feature.type (non-standard in some files), else default to 'plot'
        let ftype = 'plot';
        if(feat.properties && typeof feat.properties.type === 'string' && feat.properties.type.trim()){
            ftype = feat.properties.type.trim().toLowerCase();
        } else if(typeof feat.type === 'string' && feat.type.trim() && feat.type.toLowerCase() !== 'feature'){
            ftype = feat.type.trim().toLowerCase();
        }

        if(!allowed.includes(ftype)) ftype = 'plot';

        const geom = feat.geometry;
        if(geom.type === 'Polygon'){
            const rings = geom.coordinates || [];
            if(!rings.length) return;
            const coords = rings[0];
            const points = coords.map(function(coord){ return { lat: parseFloat(coord[1]), lng: parseFloat(coord[0]) }; })
                .filter(function(p){ return Number.isFinite(p.lat) && Number.isFinite(p.lng); });
            if(points.length) renderBlock(ftype, points);
        } else if(geom.type === 'MultiPolygon'){
            const polys = geom.coordinates || [];
            polys.forEach(function(poly){
                if(!poly || !poly[0]) return;
                const coords = poly[0];
                const points = coords.map(function(coord){ return { lat: parseFloat(coord[1]), lng: parseFloat(coord[0]) }; })
                    .filter(function(p){ return Number.isFinite(p.lat) && Number.isFinite(p.lng); });
                if(points.length) renderBlock(ftype, points);
            });
        } else if(geom.type === 'Point'){
            const coord = geom.coordinates;
            if(!coord || coord.length < 2) return;
            const pt = { lat: parseFloat(coord[1]), lng: parseFloat(coord[0]) };
            renderBlock(ftype === 'tree' ? 'tree' : ftype, [pt]);
        }
    });

    // refresh UI
    setInputMode(inputMode);
}
</script>

</body>
</html>
