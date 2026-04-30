<?php
// Simple drag-and-drop shape editor with vertex editing (SVG)
// Usage: open this file in browser. Click items on the left to add them to the canvas.
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Drag & Drop Shape Editor</title>
<style>
body{margin:0;font-family:Arial,Helvetica,sans-serif;height:100vh;display:flex}
#left{width:220px;background:#2c3e50;color:#fff;padding:12px;box-sizing:border-box}
#left h3{margin:6px 0}
.item{background:#34495e;padding:8px;margin:8px 0;border-radius:4px;cursor:pointer}
#canvasWrap{flex:1;position:relative;background:#ecf0f1}
#svgCanvas{width:100%;height:100vh;display:block}
.toolbar{position:absolute;top:10px;left:240px;z-index:20;background:rgba(0,0,0,0.6);color:#fff;padding:6px;border-radius:4px}
.btn{background:#2980b9;color:#fff;padding:6px 8px;border-radius:3px;border:0;cursor:pointer;margin-right:6px}
.vertex{fill:#e74c3c;stroke:#c0392b;cursor:move}
.shapeFill{fill:rgba(52,152,219,0.6);stroke:#2980b9;stroke-width:2}
.bgRect{fill:rgba(46,204,113,0.5);stroke:#27ae60;stroke-width:2}
.selected{stroke:#f1c40f !important}
</style>
</head>
<body>
<div id="left">
  <h3>Shapes</h3>
  <div class="item" data-type="polygon">Polygon</div>
  <div class="item" data-type="rectangle">Rectangle</div>
  <div class="item" data-type="circle">Circle</div>
  <div class="item" data-type="background">Background (editable)</div>
  <h3>Actions</h3>
  <button id="export" class="item">Export JSON</button>
  <pre id="out" style="white-space:pre-wrap;color:#000;background:#fff;padding:6px;border-radius:4px;max-height:200px;overflow:auto"></pre>
</div>

<div id="canvasWrap">
  <div class="toolbar">
    <button id="modeEdit" class="btn">Edit Vertices</button>
    <button id="modeMove" class="btn">Move Shapes</button>
    <button id="clear" class="btn">Clear</button>
  </div>
  <svg id="svgCanvas" xmlns="http://www.w3.org/2000/svg"></svg>
</div>

<script>
const svg = document.getElementById('svgCanvas');
let mode = 'edit'; // 'edit' or 'move'
document.getElementById('modeEdit').addEventListener('click', ()=> mode='edit');
document.getElementById('modeMove').addEventListener('click', ()=> mode='move');
document.getElementById('clear').addEventListener('click', ()=> { svg.innerHTML=''; shapes=[]; });

const shapes = [];

function addPolygon(points, opts={}){
  const poly = document.createElementNS('http://www.w3.org/2000/svg','polygon');
  poly.setAttribute('points', points.map(p=>p.x+','+p.y).join(' '));
  poly.setAttribute('class','shapeFill');
  svg.appendChild(poly);
  const shape = { type:'polygon', el: poly, points: points, verts:[] };
  makeEditable(shape, opts);
  shapes.push(shape);
  return shape;
}

function addRectangle(x,y,w,h, opts={bg:false}){
  const rect = document.createElementNS('http://www.w3.org/2000/svg','rect');
  rect.setAttribute('x',x); rect.setAttribute('y',y); rect.setAttribute('width',w); rect.setAttribute('height',h);
  rect.setAttribute('class', opts.bg? 'bgRect' : 'shapeFill');
  svg.appendChild(rect);
  const pts = [ {x:x,y:y},{x:x+w,y:y},{x:x+w,y:y+h},{x:x,y:y+h} ];
  const shape = { type:'rectangle', el: rect, points: pts, verts:[], bg: opts.bg };
  makeEditable(shape, opts);
  shapes.push(shape);
  return shape;
}

function addCircle(cx,cy,r){
  const c = document.createElementNS('http://www.w3.org/2000/svg','circle');
  c.setAttribute('cx',cx); c.setAttribute('cy',cy); c.setAttribute('r',r);
  c.setAttribute('class','shapeFill');
  svg.appendChild(c);
  const shape = { type:'circle', el:c, cx:cx, cy:cy, r:r };
  // simple move handler for circle
  c.addEventListener('mousedown', startMoveShape(shape));
  shapes.push(shape);
  return shape;
}

function makeEditable(shape, opts={}){
  // create draggable vertices
  shape.verts.forEach(v=> v.remove());
  shape.verts = [];
  shape.points.forEach((p, idx)=>{
    const v = document.createElementNS('http://www.w3.org/2000/svg','circle');
    v.setAttribute('cx', p.x); v.setAttribute('cy', p.y); v.setAttribute('r',6); v.setAttribute('class','vertex');
    svg.appendChild(v);
    v.addEventListener('mousedown', startDragVertex(shape, idx));
    shape.verts.push(v);
  });
  // shape move handler
  shape.el.addEventListener('mousedown', startMoveShape(shape));
  updateShapeVisual(shape);
}

function updateShapeVisual(shape){
  if(shape.type==='polygon'){
    shape.el.setAttribute('points', shape.points.map(p=>p.x+','+p.y).join(' '));
    // update polygon vertex handles to follow moved points
    shape.verts.forEach((v, i)=>{
      v.setAttribute('cx', shape.points[i].x);
      v.setAttribute('cy', shape.points[i].y);
    });
  }else if(shape.type==='rectangle'){
    const p = shape.points[0];
    const w = shape.points[1].x - p.x;
    const h = shape.points[3].y - p.y;
    shape.el.setAttribute('x', p.x);
    shape.el.setAttribute('y', p.y);
    shape.el.setAttribute('width', Math.abs(w));
    shape.el.setAttribute('height', Math.abs(h));
    // update vertices positions
    shape.verts.forEach((v, i)=>{
      v.setAttribute('cx', shape.points[i].x);
      v.setAttribute('cy', shape.points[i].y);
    });
  }
}

function startDragVertex(shape, idx){
  return function(e){
    if(mode !== 'edit') return;
    e.stopPropagation();
    const onmove = (ev)=>{
      const pt = svg.createSVGPoint(); pt.x = ev.clientX; pt.y = ev.clientY;
      const cursor = pt.matrixTransform(svg.getScreenCTM().inverse());
      shape.points[idx].x = cursor.x; shape.points[idx].y = cursor.y;
      updateShapeVisual(shape);
    };
    const onup = ()=>{ window.removeEventListener('mousemove', onmove); window.removeEventListener('mouseup', onup); };
    window.addEventListener('mousemove', onmove); window.addEventListener('mouseup', onup);
  };
}

function startMoveShape(shape){
  return function(e){
    if(mode !== 'move') return;
    e.stopPropagation();
    let start = null;
    const onmove = (ev)=>{
      const pt = svg.createSVGPoint(); pt.x = ev.clientX; pt.y = ev.clientY;
      const cursor = pt.matrixTransform(svg.getScreenCTM().inverse());
      if(!start){ start = {x:cursor.x,y:cursor.y}; return; }
      const dx = cursor.x - start.x; const dy = cursor.y - start.y; start = {x:cursor.x,y:cursor.y};
      if(shape.type==='polygon' || shape.type==='rectangle'){
        shape.points.forEach(p=>{ p.x += dx; p.y += dy; });
        updateShapeVisual(shape);
      }else if(shape.type==='circle'){
        shape.cx += dx; shape.cy += dy; shape.el.setAttribute('cx', shape.cx); shape.el.setAttribute('cy', shape.cy);
      }
    };
    const onup = ()=>{ window.removeEventListener('mousemove', onmove); window.removeEventListener('mouseup', onup); };
    window.addEventListener('mousemove', onmove); window.addEventListener('mouseup', onup);
  };
}

// left panel clicks to add shapes
document.querySelectorAll('.item').forEach(it=>{
  it.addEventListener('click', ()=>{
    const type = it.dataset.type;
    if(type==='polygon'){
      addPolygon([{x:200,y:120},{x:300,y:100},{x:340,y:180},{x:260,y:220}]);
    }else if(type==='rectangle'){
      addRectangle(180,240,160,120);
    }else if(type==='circle'){
      addCircle(420,180,40);
    }else if(type==='background'){
      // create a full-canvas editable background rectangle
      const r = addRectangle(50,50,svg.clientWidth-120,svg.clientHeight-120,{bg:true});
      // send to back
      r.el.setAttribute('style','z-index:0');
      r.verts.forEach(v=> v.setAttribute('style','pointer-events:auto'));
    }
  });
});

// export
document.getElementById('export').addEventListener('click', ()=>{
  const out = shapes.map(s=>{
    if(s.type==='polygon') return {type:'polygon', points:s.points};
    if(s.type==='rectangle') return {type:'rectangle', points:s.points, bg: !!s.bg};
    if(s.type==='circle') return {type:'circle', cx:s.cx, cy:s.cy, r:s.r};
  });
  document.getElementById('out').textContent = JSON.stringify(out, null, 2);
});

// initial sample
addPolygon([{x:80,y:80},{x:160,y:60},{x:220,y:140},{x:120,y:180}]);
addRectangle(300,60,120,100);

</script>
</body>
</html>