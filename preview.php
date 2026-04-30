<?php
$layout = [];
$inputMode = 'location';

if (isset($_POST['inputMode']) && in_array($_POST['inputMode'], ['location', 'feet'], true)) {
$inputMode = $_POST['inputMode'];
}

if (isset($_POST['layout']) && is_array($_POST['layout'])) {
$layout = $_POST['layout'];
} elseif (isset($_POST['layoutData'])) {
$decoded = json_decode($_POST['layoutData'], true);
if (is_array($decoded)) {
$layout = $decoded;
}
}
?>

<!DOCTYPE html>
<html>

<head>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=navigation" />
<meta charset="UTF-8">
<title>Layout Preview 3D</title>

<style>

body{
margin:0;
background:#1b1f24;
overflow:hidden;
font-family:Arial;
}

#canvas-container{
width:100%;
height:100vh;
}

/* panels */

.panel{
position:absolute;
background:#0f1e24;
padding:12px;
color:white;
border-radius:6px;
z-index:10;
}

.bottom-panel{
bottom:20px;
left:20px;
}

.top-panel{
top:20px;
left:20px;
}

.home-panel{
top:70px;
left:20px;
}

button{
padding:10px 15px;
border:none;
background:#27ae60;
color:white;
cursor:pointer;
border-radius:4px;
}

a{
color:#ecf0f1;
text-decoration:none;
}

</style>

</head>

<body>

<div id="canvas-container"></div>

<!-- Locate Map -->
<div class="panel bottom-panel">
<form action="map.php" method="post">
<input type="hidden" name="layoutData" value='<?php echo htmlspecialchars(json_encode($layout),ENT_QUOTES,"UTF-8"); ?>'>
<input type="hidden" name="inputMode" value="<?php echo htmlspecialchars($inputMode,ENT_QUOTES,"UTF-8"); ?>">
<button type="submit">Locate on Map</button>
</form>
</div>
<img src="SalezCRM-Logo.png" alt="SalezCRM Logo" style="position:absolute;top:10px;right:-5px;width:120px;z-index:9999;opacity:20;">
<!-- Edit Layout -->
<div class="panel top-panel">
<form action="index.php" method="post">
<input type="hidden" name="layoutData" value='<?php echo htmlspecialchars(json_encode($layout),ENT_QUOTES,"UTF-8"); ?>'>
<input type="hidden" name="inputMode" value="<?php echo htmlspecialchars($inputMode,ENT_QUOTES,"UTF-8"); ?>">
<button type="submit">Edit Layout</button>
</form>
</div>

<!-- Home Button -->
<div class="panel home-panel">
<button onclick="resetView()">Home</button>
<a href="https://maps.app.goo.gl/Rxz41rhfTAmLKAYR9" target="_blank" 
style="color:#ecf0f1;text-decoration:none;background:#27ae60;padding:10px;border-radius:4px;cursor:pointer;z-index:9999; position:relative;top:2px;">
<span class="material-symbols-outlined" style="rotate: 45deg; position:relative;top:3px;">navigation</span>  Locate</a>
<p id="moveToggleBtn" style="margin-left:8px;background:#3498db;"></p>
</div>

<script src="js/three.min.js"></script>
<script src="js/OrbitControls.js"></script>
<script src="js/GLTFLoader.js"></script>

<script>

var layout = <?php echo json_encode($layout); ?>;

/* ---------- SCENE ---------- */

const scene = new THREE.Scene();
scene.background = new THREE.Color(0x1b1f24);

/* ---------- CAMERA ---------- */

const camera = new THREE.PerspectiveCamera(
75,
window.innerWidth / window.innerHeight,
0.1,
10000
);

camera.position.set(200,200,200);

/* ---------- RENDERER ---------- */

const renderer = new THREE.WebGLRenderer({antialias:true});
renderer.setSize(window.innerWidth,window.innerHeight);

// create a wrapper so the whole canvas can be moved around the page
const wrapper = document.createElement('div');
wrapper.id = 'canvas-wrapper';
wrapper.style.position = 'absolute';
wrapper.style.left = '0px';
wrapper.style.top = '0px';
wrapper.style.transform = 'translate(0px, 0px)';
wrapper.style.touchAction = 'none';
wrapper.style.cursor = 'grab';
wrapper.appendChild(renderer.domElement);
document.getElementById("canvas-container").appendChild(wrapper);

/* ---------- CONTROLS ---------- */

const controls = new THREE.OrbitControls(camera,renderer.domElement);

controls.enableRotate = true;
controls.enablePan = true;
controls.enableZoom = true;

controls.enableDamping = true;
controls.dampingFactor = 0.08;

controls.screenSpacePanning = true;
controls.panSpeed = 2;
controls.rotateSpeed = 0.8;

controls.minPolarAngle = 0;
controls.maxPolarAngle = Math.PI;

controls.mouseButtons = {
LEFT: THREE.MOUSE.ROTATE,
MIDDLE: THREE.MOUSE.DOLLY,
RIGHT: THREE.MOUSE.PAN
};

/* ---------- LIGHT ---------- */

scene.add(new THREE.AmbientLight(0xffffff,1));

/* ---------- LAYOUT GROUP ---------- */

const layoutGroup = new THREE.Group();
scene.add(layoutGroup);

// counters for labeling types
const typeCounts = {};

function makeTextSprite(message){
	const canvas = document.createElement('canvas');
	const ctx = canvas.getContext('2d');
	// use a large font and scale the sprite down so it stays crisp
	const fontSize = 48;
	ctx.font = 'Bold ' + fontSize + 'px Arial';
	const metrics = ctx.measureText(message);
	const textWidth = Math.ceil(metrics.width);
	canvas.width = textWidth + 20;
	canvas.height = fontSize + 16;
	// reset font after resize
	ctx.font = 'Bold ' + fontSize + 'px Arial';
	// transparent background (match map label style)
	ctx.clearRect(0, 0, canvas.width, canvas.height);
	// outline for readability
	ctx.lineWidth = 6;
	ctx.strokeStyle = 'rgba(0,0,0,0.85)';
	ctx.textAlign = 'center';
	ctx.textBaseline = 'middle';
	ctx.fillStyle = '#ffffff';
	// draw stroked text then fill
	ctx.strokeText(message, canvas.width / 2, canvas.height / 2);
	ctx.fillText(message, canvas.width / 2, canvas.height / 2);

	const texture = new THREE.CanvasTexture(canvas);
	texture.needsUpdate = true;

	const material = new THREE.SpriteMaterial({map: texture, transparent: true, depthTest: false});
	const sprite = new THREE.Sprite(material);
	// scale down to scene units so label appears small like map labels
	sprite.scale.set(canvas.width / 20, canvas.height / 20, 1);
	sprite.renderOrder = 999;
	return sprite;
}

// create a simple tree: cylinder trunk + cone foliage
// create a stylized tree: trunk + layered rounded foliage (three spheres) + small base
function createTree(trunkHeight, trunkRadius, foliageScale){
	const g = new THREE.Group();

	// trunk
	const trunkGeo = new THREE.CylinderGeometry(trunkRadius, trunkRadius, trunkHeight, 12);
	const trunkMat = new THREE.MeshStandardMaterial({color:0x8b5a2b});
	const trunk = new THREE.Mesh(trunkGeo, trunkMat);
	trunk.castShadow = true;
	trunk.receiveShadow = true;
	trunk.position.y = trunkHeight / 2;
	g.add(trunk);

	// foliage: three overlapping spheres to create a rounded canopy
	const foliageMat = new THREE.MeshStandardMaterial({color:0x2fb04f});
	const s1 = new THREE.Mesh(new THREE.SphereGeometry(foliageScale * 0.9, 16, 12), foliageMat);
	const s2 = new THREE.Mesh(new THREE.SphereGeometry(foliageScale * 0.8, 16, 12), foliageMat);
	const s3 = new THREE.Mesh(new THREE.SphereGeometry(foliageScale * 0.7, 16, 12), foliageMat);

	s1.position.y = trunkHeight + foliageScale * 0.3;
	s2.position.y = trunkHeight + foliageScale * 0.55;
	s2.position.x = foliageScale * 0.18;
	s3.position.y = trunkHeight + foliageScale * 0.55;
	s3.position.x = -foliageScale * 0.18;

	s1.castShadow = s2.castShadow = s3.castShadow = true;
	s1.receiveShadow = s2.receiveShadow = s3.receiveShadow = true;

	g.add(s1);
	g.add(s2);
	g.add(s3);

	// small rounded base disc
	const baseGeo = new THREE.CylinderGeometry(foliageScale * 0.5, foliageScale * 0.5, foliageScale * 0.12, 12);
	const baseMat = new THREE.MeshStandardMaterial({color:0x6bb84b});
	const base = new THREE.Mesh(baseGeo, baseMat);
	base.position.y = baseGeo.parameters.height / 2 - 0.4;
	g.add(base);

	return g;
}

/* ---------- BASE COORD ---------- */

let baseLat=null;
let baseLng=null;
const COORD_SCALE = 100000;

function computeBaseLatLng(){
	// If base already set, keep it
	if(baseLat !== null && baseLng !== null) return;

	let sumLat = 0, sumLng = 0, count = 0;
	for(const type in layout){
		const blocks = Array.isArray(layout[type]) ? layout[type] : Object.values(layout[type]);
		blocks.forEach(block => {
			const pts = Array.isArray(block) ? block : Object.values(block);
			pts.forEach(p => {
				let lat, lng;
				if(typeof p === 'string'){
					const parts = p.split(','); lat = parseFloat(parts[0]); lng = parseFloat(parts[1]);
				} else if(p && typeof p === 'object'){
					lat = parseFloat(p.lat); lng = parseFloat(p.lng);
				}
				if(Number.isFinite(lat) && Number.isFinite(lng)){
					sumLat += lat; sumLng += lng; count++;
				}
			});
		});
	}
	if(count > 0){
		baseLat = sumLat / count;
		baseLng = sumLng / count;
	}
}

function latLngToXY(lat, lng){
	if(baseLat === null || baseLng === null) computeBaseLatLng();
	return { x: (lng - baseLng) * COORD_SCALE, y: (lat - baseLat) * COORD_SCALE };
}

/* ---------- DRAW FUNCTION ---------- */

function draw(type,color){

if(!layout[type]) return;

let blocks = Array.isArray(layout[type]) ? layout[type] : Object.values(layout[type]);

blocks.forEach(function(block){

let shape = new THREE.Shape();
let verts = [];

block.forEach(function(p,i){

let latlng = p.split(",");

let lat=parseFloat(latlng[0]);
let lng=parseFloat(latlng[1]);

const pos = latLngToXY(lat,lng);
let x = pos.x;
let y = pos.y;

if(i===0)
shape.moveTo(x,y);
else
shape.lineTo(x,y);

verts.push(new THREE.Vector2(x,y));

});

shape.closePath();

let geo=new THREE.ShapeGeometry(shape);

let mat=new THREE.MeshBasicMaterial({
color:color,
side:THREE.DoubleSide
});

let mesh=new THREE.Mesh(geo,mat);
mesh.rotation.x=-Math.PI/2;

layoutGroup.add(mesh);

/* borders */

let edges=new THREE.EdgesGeometry(geo);

	// road borders should be gray; other types keep default white/black contrast
	const borderColor = (type === 'road') ? 0x3f3f3f : 0x000000;
	let lineMaterial = new THREE.LineBasicMaterial({ color: borderColor });
	// render borders on top and avoid depth fighting so color stays visible
	lineMaterial.depthTest = false;
	let line = new THREE.LineSegments(edges, lineMaterial);
	line.renderOrder = 1000;

line.rotation.x=-Math.PI/2;

layoutGroup.add(line);

// link mesh and its edge line so we can change highlight later
mesh.userData.edge = line;
line.userData.mesh = mesh;

// create label at centroid
typeCounts[type] = (typeCounts[type] || 0) + 1;
const labelText = type.charAt(0).toUpperCase() + type.slice(1) + ' ' + typeCounts[type];
const box = new THREE.Box3().setFromObject(mesh);
const meshCenter = box.getCenter(new THREE.Vector3());
const labelSprite = makeTextSprite(labelText);
labelSprite.position.set(meshCenter.x, meshCenter.y + 5, meshCenter.z);
layoutGroup.add(labelSprite);
mesh.userData.label = labelSprite;

	// (trees are no longer auto-placed here)

});

}

/* ---------- INTERACTION: FOCUS ON SHAPE ---------- */

const raycaster = new THREE.Raycaster();
const pointer = new THREE.Vector2();

// currently selected mesh reference
let selectedMesh = null;

function setSelectedMesh(mesh){
	// revert previous
	if(selectedMesh && selectedMesh !== mesh){
		try{
			if(selectedMesh.userData.origColor !== undefined) selectedMesh.material.color.setHex(selectedMesh.userData.origColor);
			if(selectedMesh.userData.edge && selectedMesh.userData.edge.userData.origColor !== undefined) selectedMesh.userData.edge.material.color.setHex(selectedMesh.userData.edge.userData.origColor);
		}catch(e){/* ignore */}
	}

	// set new
	if(mesh && mesh.material){
		// save original colors if not saved
		if(mesh.userData.origColor === undefined) mesh.userData.origColor = mesh.material.color.getHex();
		mesh.material.color.setHex(0x1e90ff); // dodgerblue

		if(mesh.userData.edge){
			if(mesh.userData.edge.userData.origColor === undefined) mesh.userData.edge.userData.origColor = mesh.userData.edge.material.color.getHex();
			mesh.userData.edge.material.color.setHex(0x1e90ff);
		}
	}

	selectedMesh = mesh;
}

function getMeshFromIntersects(intersects){
	for(let i=0;i<intersects.length;i++){
		let obj = intersects[i].object;
		if(obj && obj.type === 'Mesh') return obj;
	}
	return null;
}

function focusOnObject(obj){
	// compute bounding box center and size
	const box = new THREE.Box3().setFromObject(obj);
	const center = box.getCenter(new THREE.Vector3());
	const size = box.getSize(new THREE.Vector3());
	const maxDim = Math.max(size.x, size.y, size.z, 1);

	// desired camera offset from center
	const offset = maxDim * 1.8;

	const newCamPos = new THREE.Vector3(center.x + offset, center.y + offset, center.z + offset);
	const startPos = camera.position.clone();
	const startTarget = controls.target.clone();
	const duration = 600; // ms
	const startTime = performance.now();

	function animateCam(t){
		const now = performance.now();
		const tNorm = Math.min(1, (now - startTime) / duration);
		// smoothstep easing
		const ease = tNorm * tNorm * (3 - 2 * tNorm);

		camera.position.lerpVectors(startPos, newCamPos, ease);
		controls.target.lerpVectors(startTarget, center, ease);
		controls.update();

		if(tNorm < 1){
			requestAnimationFrame(animateCam);
		}
	}

	requestAnimationFrame(animateCam);
}

// pointer-based click handling (ignore clicks after drags)
let pointerDown = { x: 0, y: 0, time: 0 };
let isPointerMoved = false;
const DRAG_THRESHOLD = 6; // pixels

function toPointerCoords(clientX, clientY){
	const rect = renderer.domElement.getBoundingClientRect();
	pointer.x = ((clientX - rect.left) / rect.width) * 2 - 1;
	pointer.y = -((clientY - rect.top) / rect.height) * 2 + 1;
}

function handleClick(clientX, clientY){
	toPointerCoords(clientX, clientY);
	raycaster.setFromCamera(pointer, camera);
	const intersects = raycaster.intersectObjects(layoutGroup.children, true);
	const mesh = getMeshFromIntersects(intersects);
	if(mesh){
		focusOnObject(mesh);
		setSelectedMesh(mesh);
	} else {
		// clicked empty space -> clear selection
		setSelectedMesh(null);
	}
}

function onPointerDown(e){
	pointerDown.x = e.clientX;
	pointerDown.y = e.clientY;
	pointerDown.time = performance.now();
	isPointerMoved = false;
}

function onPointerMove(e){
	if(Math.abs(e.clientX - pointerDown.x) > DRAG_THRESHOLD || Math.abs(e.clientY - pointerDown.y) > DRAG_THRESHOLD){
		isPointerMoved = true;
	}
}

function onPointerUp(e){
	const dt = performance.now() - pointerDown.time;
	if(!isPointerMoved && dt < 1000){
		// treat as click
		handleClick(e.clientX, e.clientY);
	}
}

renderer.domElement.addEventListener('pointerdown', onPointerDown);
renderer.domElement.addEventListener('pointermove', onPointerMove);
renderer.domElement.addEventListener('pointerup', onPointerUp);

// Move-image mode: drag the whole canvas wrapper around the page
let moveMode = false;
const moveBtn = document.getElementById('moveToggleBtn');
let isMovingWrapper = false;
let wrapStart = {x:0,y:0};
let wrapOffset = {x:0,y:0};

function updateWrapperTransform(){
	wrapper.style.transform = `translate(${wrapOffset.x}px, ${wrapOffset.y}px)`;
}

moveBtn.addEventListener('click', function(){
	moveMode = !moveMode;
	moveBtn.style.background = moveMode ? '#2ecc71' : '#3498db';
	// when moving, disable orbit controls so scene doesn't pan
	controls.enabled = !moveMode;
	// change cursor
	wrapper.style.cursor = moveMode ? 'grabbing' : 'grab';
});

function onWrapperPointerDown(e){
	if(!moveMode) return;
	isMovingWrapper = true;
	wrapStart.x = e.clientX;
	wrapStart.y = e.clientY;
	wrapper.setPointerCapture(e.pointerId);
}

function onWrapperPointerMove(e){
	if(!isMovingWrapper) return;
	const dx = e.clientX - wrapStart.x;
	const dy = e.clientY - wrapStart.y;
	wrapper.style.transform = `translate(${wrapOffset.x + dx}px, ${wrapOffset.y + dy}px)`;
}

function onWrapperPointerUp(e){
	if(!isMovingWrapper) return;
	const dx = e.clientX - wrapStart.x;
	const dy = e.clientY - wrapStart.y;
	wrapOffset.x += dx;
	wrapOffset.y += dy;
	updateWrapperTransform();
	isMovingWrapper = false;
	try{ wrapper.releasePointerCapture(e.pointerId); }catch(_){}
}

wrapper.addEventListener('pointerdown', onWrapperPointerDown);
window.addEventListener('pointermove', onWrapperPointerMove);
window.addEventListener('pointerup', onWrapperPointerUp);

/* ---------- DRAW ELEMENTS ---------- */

draw("road",0x3f3f3f);
draw("plot",0xded6c3);
draw("garden",0x4caf50);
draw("playarea",0x8bc34a);

// place trees at specified locations (layout.tree)
function addTreesFromLayout(){
	if(!layout || !layout.tree) return;

	const blocks = Array.isArray(layout.tree) ? layout.tree : Object.values(layout.tree);

	// collect tree world positions first
	const treePositions = [];
	blocks.forEach(function(block){
		const points = Array.isArray(block) ? block : Object.values(block);
		points.forEach(function(p){
			let lat, lng;
			if(typeof p === 'string'){
				const parts = p.split(',');
				lat = parseFloat(parts[0]);
				lng = parseFloat(parts[1]);
			} else if(p && typeof p === 'object'){
				lat = parseFloat(p.lat);
				lng = parseFloat(p.lng);
			}
			if(!Number.isFinite(lat) || !Number.isFinite(lng)) return;

			if(baseLat === null){ baseLat = lat; baseLng = lng; }

			const x = (lng - baseLng) * 100000;
			const y = (lat - baseLat) * 100000;
			treePositions.push({ x, y, lat, lng });
		});
	});

	if(treePositions.length === 0) return;

	// compute baseline similar to previous logic (average mesh size)
	let meshSizes = [];
	layoutGroup.traverse(function(obj){
		if(obj.isMesh && obj.geometry){
			const b = new THREE.Box3().setFromObject(obj);
			const s = b.getSize(new THREE.Vector3());
			const maxDim = Math.max(s.x, s.y, s.z);
			if(isFinite(maxDim) && maxDim > 0) meshSizes.push(maxDim);
		}
	});

	let baseline = 1;
	if(meshSizes.length){
		const sum = meshSizes.reduce((a,b)=>a+b,0);
		baseline = sum / meshSizes.length;
	} else {
		const meshBox = new THREE.Box3().setFromObject(layoutGroup);
		const meshSize = meshBox.getSize(new THREE.Vector3());
		baseline = Math.max(meshSize.x, meshSize.y, meshSize.z, 1);
	}
	baseline = Math.max(1, Math.min(baseline, 10000));

	// desired sizes derived from baseline
	const trunkH = Math.max(2, baseline * 0.06);
	const trunkR = Math.max(0.4, baseline * 0.01);
	const foliageScale = Math.max(1, baseline * 0.08);

	// load GLB model and instantiate clones; fallback to procedural trees on error
	const loader = new THREE.GLTFLoader();
	// const modelPath = 'models/tree.glb';
	const modelPath = 'models/tree (1).glb';
	// const modelPath = 'models/Pine.glb';
	// const modelPath = 'models/Road with sidewalk.glb';
	// const modelPath = 'models/Fence.glb';
	console.log('Attempting to load tree GLB:', modelPath, ' - tree positions:', treePositions.length);

	loader.load(modelPath, function(gltf){
		console.log('GLTF loaded successfully:', gltf);
		const model = gltf.scene || (gltf.scenes && gltf.scenes[0]);
		if(!model){
			console.warn('GLTF loaded but no scene found, falling back to procedural trees');
			treePositions.forEach(pos=>{
				const t = createTree(trunkH, trunkR, foliageScale);
				t.position.set(pos.x, 0, pos.y);
				layoutGroup.add(t);
			});
			return;
		}

		// ensure meshes cast/receive shadows
		model.traverse(n=>{ if(n.isMesh){ n.castShadow = true; n.receiveShadow = true; } });

		// place clones
		treePositions.forEach(pos=>{
			const clone = model.clone(true);
			// compute model height and scale to match desired foliage height
			clone.scale.set(1,1,1);
			// apply desired uniform scale
			const desiredHeight = Math.max(1, foliageScale * 2);
			// compute current model height
			clone.updateMatrixWorld(true);
			let box = new THREE.Box3().setFromObject(clone);
			let modelHeight = Math.max(box.getSize(new THREE.Vector3()).y, 1);
			let s = desiredHeight / modelHeight;
			clone.scale.set(s, s, s);
			// after scaling, recompute bounds and shift vertically so base sits on y=0
			clone.updateMatrixWorld(true);
			box = new THREE.Box3().setFromObject(clone);
			const minY = box.min.y;
			clone.position.set(pos.x, -minY, pos.y);
			layoutGroup.add(clone);
		});

	}, undefined, function(err){
		console.error('Failed to load tree model:', err);
		// fallback to procedural trees
		treePositions.forEach(pos=>{
			const t = createTree(trunkH, trunkR, foliageScale);
			t.position.set(pos.x, 0, pos.y);
			layoutGroup.add(t);
		});
	});

}

addTreesFromLayout();

/* ---------- AUTO FIT CAMERA ---------- */

const box=new THREE.Box3().setFromObject(layoutGroup);
const center=box.getCenter(new THREE.Vector3());
const size=box.getSize(new THREE.Vector3());

function fitToScreen(marginFactor = 1.05){
	const sphere = box.getBoundingSphere(new THREE.Sphere());
	const radius = sphere.radius || Math.max(size.x, size.y, size.z) / 2;

	// compute distance required to fit sphere into camera frustum
	const fov = camera.fov * (Math.PI / 180);
	const aspect = camera.aspect;

	// distance for vertical fov
	const distV = Math.abs(radius / Math.sin(fov / 2));
	// distance for horizontal fov (approx)
	const hFov = 2 * Math.atan(Math.tan(fov / 2) * aspect);
	const distH = Math.abs(radius / Math.sin(hFov / 2));

	const distance = Math.max(distV, distH) * marginFactor;

	// position camera along its current direction from center
	const camDir = new THREE.Vector3().subVectors(camera.position, controls.target).normalize();
	if (!isFinite(camDir.x)) camDir.set(1,1,1).normalize();

	const newCamPos = new THREE.Vector3().addVectors(center, camDir.multiplyScalar(distance));

	camera.position.copy(newCamPos);
	controls.target.copy(center);
	controls.update();
}

// initial fit
fitToScreen();

/* ---------- SAVE INITIAL VIEW ---------- */

let initialCameraPosition=camera.position.clone();
let initialTarget=controls.target.clone();

/* ---------- HOME RESET ---------- */

function resetView(){

camera.position.copy(initialCameraPosition);
controls.target.copy(initialTarget);
controls.update();

}

/* ---------- ANIMATION ---------- */

function animate(){

requestAnimationFrame(animate);

controls.update();

renderer.render(scene,camera);

}

animate();

/* ---------- RESIZE ---------- */

window.addEventListener("resize",function(){

renderer.setSize(window.innerWidth,window.innerHeight);

camera.aspect=window.innerWidth/window.innerHeight;

camera.updateProjectionMatrix();

});

</script>

</body>
</html>
