/**
 * SPOR NATION — Epic Facility: a studio-lit architectural cutaway.
 * Camera framing, orbit controls and the SN3D API are unchanged.
 */
(function () {
  'use strict';
  var T = window.THREE;
  var canvas = document.querySelector('[data-facility-canvas]');
  if (!T || !window.EQM || !canvas || typeof SN_FACILITY === 'undefined') return;

  var E = window.EQM;
  var stage = canvas.parentElement;
  var halls = SN_FACILITY.halls || {};
  var amenityData = SN_FACILITY.amenities || {};
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
    document.documentElement.classList.contains('sn-still');

  /* ------------------------------------------------------------- renderer */
  var renderer;
  try { renderer = new T.WebGLRenderer({ canvas: canvas, antialias: true }); }
  catch (error) {
    canvas.hidden = true;
    var msg = stage.querySelector('.sn-a11y');
    var fallback = stage.querySelector('.sn-facility-3d__loading');
    if (fallback) fallback.textContent = 'Bu tarayıcı 3B görünümü desteklemiyor. Salon ve olanaklar aşağıdaki listelerde.';
    return;
  }
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.6));
  renderer.outputEncoding = T.sRGBEncoding;
  renderer.toneMapping = T.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 0.95;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = T.PCFSoftShadowMap;

  var scene = new T.Scene();
  scene.background = new T.Color(0x0b0c0e);
  scene.fog = new T.Fog(0x0b0c0e, 52, 115);
  scene.environment = E.studio(renderer);
  var camera = new T.PerspectiveCamera(38, 1, 0.1, 140);
  var world = new T.Group();
  scene.add(world);

  /* ------------------------------------------------------------ materials */
  function canvasTex(draw, rx, ry) {
    var c = document.createElement('canvas'); c.width = c.height = 256;
    draw(c.getContext('2d'), 256);
    var t = new T.CanvasTexture(c);
    t.wrapS = t.wrapT = T.RepeatWrapping; t.repeat.set(rx || 1, ry || 1);
    t.encoding = T.sRGBEncoding; return t;
  }
  var lawnTex = canvasTex(function (ctx, s) {
    ctx.fillStyle = '#142a1d'; ctx.fillRect(0, 0, s, s);
    for (var i = 0; i < 4500; i++) {
      ctx.globalAlpha = 0.08 + Math.random() * 0.12;
      ctx.fillStyle = ['#2f6b43', '#0e1f16', '#3d7d4f'][i % 3];
      ctx.fillRect(Math.random() * s, Math.random() * s, 1.4, 2.4);
    }
    ctx.globalAlpha = 1;
  }, 18, 14);
  var asphaltTex = canvasTex(function (ctx, s) {
    ctx.fillStyle = '#1d2124'; ctx.fillRect(0, 0, s, s);
    for (var i = 0; i < 3000; i++) {
      ctx.globalAlpha = 0.05; ctx.fillStyle = i % 2 ? '#fff' : '#000';
      ctx.fillRect(Math.random() * s, Math.random() * s, 1.2, 1.2);
    }
    ctx.globalAlpha = 1;
  }, 7, 3);
  var turfTex = canvasTex(function (ctx, s) {
    ctx.fillStyle = '#1d3a26'; ctx.fillRect(0, 0, s, s);
    for (var i = 0; i < 4000; i++) {
      ctx.globalAlpha = 0.09; ctx.fillStyle = i % 2 ? '#4a8c57' : '#10281a';
      ctx.fillRect(Math.random() * s, Math.random() * s, 1, 3);
    }
    ctx.globalAlpha = 1;
  }, 4, 2);

  var B = {
    concrete: new T.MeshStandardMaterial({ color: 0x191c1e, roughness: 0.94, envMapIntensity: 0.06 }),
    pale: new T.MeshStandardMaterial({ color: 0x25292b, roughness: 0.9, envMapIntensity: 0.06 }),
    mullion: new T.MeshStandardMaterial({ color: 0x1c1e22, metalness: 0.86, roughness: 0.28 }),
    steel: E.materials().steel,
    chrome: E.materials().chrome,
    iron: E.materials().iron,
    rubber: E.materials().rubber,
    leather: E.materials().leather,
    lime: E.materials().lime,
    wood: new T.MeshStandardMaterial({ color: 0x8a5a36, roughness: 0.68 }),
    cedar: new T.MeshStandardMaterial({ color: 0x9b6a3c, roughness: 0.72 }),
    glass: new T.MeshPhysicalMaterial({
      color: 0xa8c8d2, metalness: 0.1, roughness: 0.08, transmission: 0.65,
      ior: 1.5, reflectivity: 0.9, transparent: true, opacity: 0.72, side: T.DoubleSide,
    }),
    frost: new T.MeshPhysicalMaterial({ color: 0xb6c8cc, metalness: 0.05, roughness: 0.55, transmission: 0.35, transparent: true, opacity: 0.6, side: T.DoubleSide }),
    scrim: new T.MeshBasicMaterial({ color: 0x0f1518, transparent: true, opacity: 0.42, side: T.DoubleSide }),
    led: new T.MeshBasicMaterial({ color: 0xfff2df }),
    amber: new T.MeshBasicMaterial({ color: 0xff9d3b }),
    steam: new T.MeshBasicMaterial({ color: 0xbcd4e0, transparent: true, opacity: 0.12, side: T.DoubleSide }),
    lawn: new T.MeshStandardMaterial({ map: lawnTex, roughness: 0.98 }),
    asphalt: new T.MeshStandardMaterial({ map: asphaltTex, roughness: 0.94 }),
    turf: new T.MeshStandardMaterial({ map: turfTex, roughness: 0.95 }),
    foliageA: new T.MeshStandardMaterial({ color: 0x2f5c3b, roughness: 0.9, flatShading: true }),
    foliageB: new T.MeshStandardMaterial({ color: 0x244c31, roughness: 0.9, flatShading: true }),
    bark: new T.MeshStandardMaterial({ color: 0x503a28, roughness: 0.95 }),
  };
  var carPaints = [
    new T.MeshPhysicalMaterial({ color: 0x7d8990, metalness: 0.85, roughness: 0.24, clearcoat: 1 }),
    new T.MeshPhysicalMaterial({ color: 0x202a30, metalness: 0.82, roughness: 0.26, clearcoat: 1 }),
    new T.MeshPhysicalMaterial({ color: 0x9d9282, metalness: 0.8, roughness: 0.28, clearcoat: 1 }),
    new T.MeshPhysicalMaterial({ color: 0x33454d, metalness: 0.85, roughness: 0.24, clearcoat: 1 }),
  ];

  /* --------------------------------------------------------------- helpers */
  function box(w, h, d, m, x, y, z, p, r) {
    var o = new T.Mesh(E.roundedBox(w, h, d, r === undefined ? 0.05 : r), m);
    o.position.set(x, y, z); o.castShadow = true; o.receiveShadow = true;
    (p || world).add(o); return o;
  }
  function cyl(r, h, m, x, y, z, p, seg) {
    var o = new T.Mesh(new T.CylinderGeometry(r, r, h, seg || 16), m);
    o.position.set(x, y, z); o.castShadow = true; o.receiveShadow = true;
    (p || world).add(o); return o;
  }
  function sphere(r, m, x, y, z, p, detail) {
    var o = new T.Mesh(new T.SphereGeometry(r, detail || 16, detail || 12), m);
    o.position.set(x, y, z); o.castShadow = true; (p || world).add(o); return o;
  }
  function plane(w, d, m, x, y, z, p) {
    var o = new T.Mesh(new T.PlaneGeometry(w, d), m);
    o.rotation.x = -Math.PI / 2; o.position.set(x, y, z); o.receiveShadow = true;
    (p || world).add(o); return o;
  }
  function instanced(geo, m, transforms, p) {
    var im = new T.InstancedMesh(geo, m, transforms.length);
    var mx = new T.Matrix4();
    transforms.forEach(function (tr, i) {
      mx.compose(new T.Vector3(tr[0], tr[1], tr[2]), new T.Quaternion(), new T.Vector3(1, 1, 1));
      im.setMatrixAt(i, mx);
    });
    im.instanceMatrix.needsUpdate = true; im.castShadow = true; im.receiveShadow = true;
    (p || world).add(im); return im;
  }
  function sign(text, x, y, z, color, ry) {
    var c = document.createElement('canvas'); c.width = 512; c.height = 96;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#101215'; ctx.fillRect(0, 0, 512, 96);
    ctx.fillStyle = color || '#c6ff3d'; ctx.fillRect(0, 0, 8, 96);
    ctx.font = 'bold 46px Arial'; ctx.fillStyle = '#f5f7f4'; ctx.textBaseline = 'middle';
    ctx.fillText(text, 28, 50);
    var tex = new T.CanvasTexture(c); tex.encoding = T.sRGBEncoding;
    var m = new T.Mesh(new T.PlaneGeometry(3.2, 0.6), new T.MeshBasicMaterial({ map: tex, transparent: true, side: T.DoubleSide }));
    m.position.set(x, y, z); m.rotation.y = ry || 0; world.add(m); return m;
  }

  /* -------------------------------------------------------------- lighting */
  scene.add(new T.AmbientLight(0xffffff, 0.24));
  scene.add(new T.HemisphereLight(0xc9d8e2, 0x0b0c0e, 0.2));
  var key = new T.DirectionalLight(0xfff2e0, 0.78);
  key.position.set(14, 24, 16); key.castShadow = true;
  key.shadow.mapSize.set(2048, 2048);
  key.shadow.bias = -0.0005; key.shadow.normalBias = 0.02;
  key.shadow.camera.left = -28; key.shadow.camera.right = 28;
  key.shadow.camera.top = 28; key.shadow.camera.bottom = -28;
  scene.add(key);
  var rim = new T.DirectionalLight(0xa8d4ff, 0.5); rim.position.set(-16, 10, -14); scene.add(rim);
  var ground = new T.Mesh(new T.PlaneGeometry(90, 70), new T.ShadowMaterial({ opacity: 0.38 }));
  ground.rotation.x = -Math.PI / 2; ground.position.y = -0.02; ground.receiveShadow = true; scene.add(ground);

  /* ------------------------------------------------------------ site & lawn */
  plane(90, 70, B.lawn, 0, -0.6, 4, world);
  plane(34, 22, B.pale, 0, -0.35, 0, world);
  plane(34, 5, B.concrete, 0, 0.05, 13, world);
  plane(34, 3, B.asphalt, 0, 0.06, 17.5, world);
  var contact = E.contactShadow(42, 30); contact.position.y = 0.01; world.add(contact);

  // No floating markings: the asphalt bays are implied by the parked cars.

  /* -------------------------------------------------------------- shell */
  box(30, 0.5, 18, B.concrete, 0, 0.25, 0);
  box(30, 15, 0.35, B.concrete, 0, 7.7, -9);
  box(0.35, 15, 18, B.concrete, -15, 7.7, 0);
  box(30, 0.9, 0.35, B.concrete, 0, 0.75, 9);
  box(0.35, 0.9, 18, B.concrete, 15, 0.75, 0);

  // Full-height curtain wall on all four faces with instanced mullions.
  var mullionTransforms = [];
  [0, 7.2, 11.2].forEach(function (y) {
    box(29, 2.5, 0.04, B.scrim, 0, y + 1.5, -8.78);
    box(29, 2.5, 0.04, B.scrim, 0, y + 1.5, 8.78);
    box(29.4, 2.6, 0.08, B.glass, 0, y + 1.5, -8.82);
    box(29.4, 2.6, 0.08, B.glass, 0, y + 1.5, 8.82);
    box(0.06, 2.6, 16.8, B.mullion, -14.92, y + 1.5, 0);
    box(0.06, 2.6, 16.8, B.mullion, 14.92, y + 1.5, 0);
    box(0.08, 2.6, 17, B.glass, -14.85, y + 1.5, 0);
    box(0.08, 2.6, 17, B.glass, 14.85, y + 1.5, 0);
    for (var x = -14; x <= 14; x += 2) {
      mullionTransforms.push([x, y + 1.5, -8.8], [x, y + 1.5, 8.8]);
    }
    for (var z = -8; z <= 8; z += 2) {
      mullionTransforms.push([14.8, y + 1.5, z]);
    }
    // Warm wood soffit and an interior LED cove at each level.
    box(29, 0.18, 0.9, B.wood, 0, y + 2.85, -8.2);
    box(29, 0.06, 0.1, B.led, 0, y + 2.7, -8.6);
    box(29, 0.06, 0.1, B.lime, 0, y + 0.5, -8.6);
  });
  instanced(new T.BoxGeometry(0.07, 2.6, 0.12), B.mullion, mullionTransforms, world);
  box(28.5, 0.05, 0.06, B.lime, 0, 6.8, 8.88);
  box(28.5, 0.05, 0.06, B.lime, 0, 10.8, 8.88);

  // Columns and continuous beams.
  var columnTransforms = [];
  [-12, 0, 12].forEach(function (x) {
    [-6, 0, 6].forEach(function (z) { columnTransforms.push([x, 7.7, z]); });
  });
  instanced(new T.CylinderGeometry(0.24, 0.24, 15, 12), B.steel, columnTransforms, world);
  [-6, 0, 6].forEach(function (z) { box(30, 0.3, 0.34, B.steel, 0, 15.1, z); });

  // Roof with glazed atrium and plant.
  [ -6.5, 6.5 ].forEach(function (z) { box(30, 0.3, 5, B.pale, 0, 15.2, z); });
  box(6, 0.3, 8, B.pale, -12, 15.2, 0); box(6, 0.3, 8, B.pale, 12, 15.2, 0);
  box(18, 0.1, 8, B.glass, 0, 15.25, 0);
  box(0.5, 0.6, 18.2, B.pale, -14.8, 15.6, 0);
  box(0.5, 0.6, 18.2, B.pale, 14.8, 15.6, 0);
  box(30.2, 0.6, 0.5, B.pale, 0, 15.6, -8.8);
  box(30.2, 0.6, 0.5, B.pale, 0, 15.6, 8.8);
  box(2.2, 1.1, 1.6, B.iron, -11, 15.85, -6.5);
  cyl(0.22, 1.6, B.iron, -11, 16.8, -6.5);

  /* --------------------------------------------------- ground floor zones */
  var HALL_LAYOUT = {
    'merkez-basketbol-salonu': { x: -7.5, z: -4.5, w: 13, d: 8, sport: 'basket' },
    'kuzey-basketbol-salonu': { x: 7.5, z: -4.5, w: 13, d: 8, sport: 'basket' },
    'cok-amacli-salon-a': { x: -7.5, z: 4.5, w: 13, d: 8, sport: 'multi' },
    'antrenman-studyosu': { x: 7.5, z: 4.5, w: 13, d: 8, sport: 'studio' },
  };
  var hallMeshes = {}, hallLights = {};

  function hoop(g, x, z, dir) {
    cyl(0.11, 3.3, B.steel, x, 2.1, z, g, 12);
    box(0.1, 1.0, 1.7, B.pale, x, 3.8, z, g);
    var rim = new T.Mesh(new T.TorusGeometry(0.4, 0.045, 8, 24), B.amber);
    rim.rotation.x = -Math.PI / 2; rim.position.set(x + dir * 0.5, 3.5, z); g.add(rim);
  }
  Object.keys(HALL_LAYOUT).forEach(function (slug) {
    var h = HALL_LAYOUT[slug];
    var g = new T.Group(); world.add(g);
    var floorMat = h.sport === 'basket' ? B.pale : h.sport === 'multi' ? B.concrete : B.turf;
    var floor = box(h.w, 0.12, h.d, floorMat, h.x, 0.55, h.z, g);
    floor.userData.hall = slug; hallMeshes[slug] = floor;
    if (h.sport === 'basket') {
      hoop(g, h.x - h.w / 2 + 0.6, h.z, 1); hoop(g, h.x + h.w / 2 - 0.6, h.z, -1);
      for (var r = 0; r < 3; r++) box(h.w - 2, 0.32, 0.5, B.iron, h.x, 0.85 + r * 0.34, h.z - h.d / 2 + 0.8 + r * 0.5, g);
      box(2.6, 1.1, 0.16, B.iron, h.x, 4.6, -8.7, g);
      box(2.2, 0.7, 0.04, B.led, h.x, 4.6, -8.6, g);
    } else if (h.sport === 'multi') {
      [-2.4, 2.4].forEach(function (dz) { cyl(0.09, 3.0, B.steel, h.x, 2.0, h.z + dz, g, 10); });
      box(0.06, 1.0, 4.8, B.frost, h.x, 3.0, h.z, g);
    } else {
      [-5, 5].forEach(function (dx) { cyl(0.12, 3.2, B.steel, h.x + dx, 2.2, h.z - 2.6, g, 12); });
      box(h.w - 2, 0.14, 0.14, B.chrome, h.x, 3.7, h.z - 2.6, g);
      for (var m = 0; m < 4; m++) box(2.4, 0.07, 1.6, B.leather, h.x - 4 + m * 2.7, 0.64, h.z + 1.2, g);
    }
    var lamp = new T.PointLight(0xc6ff3d, 0.3, 14); lamp.position.set(h.x, 5.2, h.z); g.add(lamp);
    hallLights[slug] = lamp;
    box(h.w - 2, 0.1, 0.3, B.led, h.x, 5.4, h.z, g);
  });

  // Cardio line along the front glazing.
  [-10, -7.4, 7.4, 10].forEach(function (x) {
    var g = new T.Group(); world.add(g);
    box(3.2, 0.24, 1.5, B.iron, x, 0.9, 6.6, g);
    box(3.0, 0.06, 1.3, B.rubber, x, 1.06, 6.6, g);
    [-0.9, 0.9].forEach(function (z) {
      cyl(0.09, 3.0, B.chrome, x, 2.5, 6.6 + z, g, 10);
      box(0.7, 0.5, 0.06, B.frost, x, 3.9, 6.6 + z * 0.55, g);
    });
  });
  // Free weights: rubber floor, mirrors, dumbbell racks and a loaded power rack.
  plane(8, 6, E.materials().rubber, -8.2, 0.62, 2.2, world);
  box(6.5, 2.2, 0.08, B.glass, -8.2, 2.2, -0.3);
  var db = [];
  for (var i = 0; i < 8; i++) db.push([-10.8 + i * 0.72, 0.95, 3.8]);
  instanced(new T.CylinderGeometry(0.22, 0.22, 0.44, 12), E.materials().iron, db, world);
  [-4.6, -1.2].forEach(function (x) {
    cyl(0.13, 3.6, B.iron, x, 2.0, 1.4, world, 12);
    box(0.7, 0.3, 0.7, B.steel, x, 3.75, 1.4);
  });
  box(4, 0.16, 0.16, B.chrome, -2.9, 3.85, 1.4);
  box(2.6, 0.34, 3.0, B.leather, -2.9, 1.1, 3.2);
  // Turf lane with kettlebells and slam balls.
  plane(5.2, 6, B.turf, 7.5, 0.62, 4.5, world);
  [6.2, 7, 7.8, 8.6].forEach(function (x) { sphere(0.42, B.iron, x, 0.95, 6.0, world, 20); });
  [6.6, 8.2].forEach(function (x) { sphere(0.55, B.rubber, x, 1.1, 3.2, world, 24); });

  /* --------------------------------------------- corridor + glass elevator */
  box(2.6, 0.1, 17, B.pale, 0, 0.58, 0);
  box(2.4, 13.5, 2.4, B.glass, 0.8, 6.9, 0);
  box(2.7, 0.3, 2.7, B.steel, 0.8, 13.8, 0);
  box(2.7, 0.3, 2.7, B.steel, 0.8, 0.2, 0);
  box(1.8, 1.1, 0.08, B.led, -0.42, 8.6, 0);
  for (var st = 0; st < 18; st++) box(1.5, 0.16, 0.42, B.pale, -1.2, 0.7 + st * 0.55, -1 + (st % 9) * 0.45);

  /* --------------------------------------------------------- upper floors */
  [7.2, 11.2].forEach(function (y) {
    box(30, 0.28, 2.6, B.pale, 0, y, -7.7);
    box(2.8, 0.28, 13.6, B.pale, -13.6, y, 0.6);
    box(2.8, 0.28, 13.6, B.pale, 13.6, y, 0.6);
    var rails = [[0, -6.4, 30], [-12.2, 0.6, 13.6], [12.2, 0.6, 13.6]];
    rails.forEach(function (r) {
      var horizontal = r[2] > 20;
      box(horizontal ? 30 : 0.06, 0.06, horizontal ? 0.06 : 13.6, B.steel, r[0], y + 1.05, r[1]);
      var pts = [];
      for (var p = -14; p <= 14; p += 2) pts.push(horizontal ? [p, y + 0.6, r[1]] : [r[0], y + 0.6, p]);
      instanced(new T.CylinderGeometry(0.04, 0.04, 1.1, 6), B.steel, pts, world);
    });
    box(28, 0.08, 2.2, B.pale, 0, y + 2.75, -7.7);
    box(28, 0.05, 0.08, B.led, 0, y + 2.65, -6.8);
  });
  // Third-floor balcony and terrace furniture.
  box(30, 0.12, 2.2, B.wood, 0, 11.5, 7.8);
  [-4, 4].forEach(function (x) {
    box(2.2, 0.12, 1.2, B.leather, x, 11.62, 7.8);
    box(1.0, 0.08, 1.0, B.wood, x, 11.5, 6.8);
  });

  // Amenity rooms, clickable floors, real materials and signs.
  var A_LAYOUT = {
    'soyunma-odalari': { x: -9, y: 7.35, z: -7.5, kind: 'locker' },
    'sauna-buhar': { x: 9, y: 7.35, z: -7.5, kind: 'thermal' },
    'kafe-dinlenme': { x: -8, y: 11.35, z: -7.5, kind: 'cafe' },
    'kilitli-dolaplar': { x: 8, y: 11.35, z: -7.5, kind: 'secure' },
    'erisilebilir-tesis': { x: 0.8, y: 8.5, z: 0, kind: 'lift' },
    'otopark': { x: -8, y: 0.2, z: 13, kind: 'parking' },
  };
  var amenityTargets = {};
  Object.keys(A_LAYOUT).forEach(function (slug) {
    var a = A_LAYOUT[slug];
    var g = new T.Group(); world.add(g);
    var floor = box(a.kind === 'parking' ? 5 : 4.8, 0.08, 3.2, a.kind === 'locker' || a.kind === 'thermal' ? B.wood : B.pale, a.x, a.y, a.z, g);
    floor.userData.amenity = slug; amenityTargets[slug] = floor;
    var label = (amenityData[slug] && amenityData[slug].name) || slug;
    sign(label, a.x, a.y + 2.3, a.z + 1.55);
    if (a.kind === 'locker' || a.kind === 'secure') {
      var lockers = [];
      for (var i = 0; i < 8; i++) lockers.push([a.x - 2 + i * 0.58, a.y + 0.95, a.z - 1.2]);
      instanced(new T.BoxGeometry(0.5, 1.9, 0.5), B.iron, lockers, g);
      box(3.6, 0.14, 0.6, B.wood, a.x, a.y + 0.55, a.z + 0.8, g);
      box(3.4, 0.05, 0.06, B.led, a.x, a.y + 1.85, a.z - 0.92, g);
      [-1.4, 1.4].forEach(function (dx) {
        box(0.9, 2.0, 0.06, B.frost, a.x + dx, a.y + 1.05, a.z + 1.5, g);
      });
    } else if (a.kind === 'thermal') {
      box(2.3, 2.2, 0.08, B.glass, a.x - 1.2, a.y + 1.1, a.z + 1.2, g);
      box(2.3, 2.2, 0.08, B.frost, a.x + 1.2, a.y + 1.1, a.z + 1.2, g);
      box(2.1, 0.14, 0.8, B.cedar, a.x - 1.2, a.y + 0.6, a.z - 0.9, g);
      box(2.1, 0.14, 0.7, B.cedar, a.x - 1.2, a.y + 1.2, a.z - 1.0, g);
      box(2.0, 0.05, 0.06, B.amber, a.x - 1.2, a.y + 1.8, a.z + 1.15, g);
      var haze = new T.Mesh(new T.PlaneGeometry(2.1, 1.8), B.steam);
      haze.position.set(a.x + 1.2, a.y + 1.1, a.z); g.add(haze);
      box(2.0, 0.05, 0.06, B.led, a.x + 1.2, a.y + 1.8, a.z + 1.15, g);
    } else if (a.kind === 'cafe') {
      // Curved bar counter approximated with a beveled capsule-like slab.
      box(4.2, 1.0, 0.9, B.wood, a.x, a.y + 0.55, a.z - 0.7, g, 0.35);
      box(4.0, 0.06, 0.8, B.pale, a.x, a.y + 1.08, a.z - 0.7, g);
      [a.x - 1.4, a.x, a.x + 1.4].forEach(function (sx) {
        cyl(0.04, 0.7, B.steel, sx, a.y + 1.55, a.z - 0.7, g, 8);
        sphere(0.14, B.led, sx, a.y + 1.9, a.z - 0.7, g, 10);
        cyl(0.32, 0.12, B.leather, sx, a.y + 0.7, a.z + 0.5, g, 16);
      });
      [-1.3, 1.3].forEach(function (dx) { box(1.6, 0.42, 0.8, B.leather, a.x + dx, a.y + 0.3, a.z + 1.2, g); });
    } else if (a.kind === 'parking') {
      sign('2 SAAT ÜCRETSİZ', a.x, 2.6, a.z + 1.6);
    }
  });

  /* -------------------------------------------------------------- exterior */
  // Organic trees: bark trunk plus clustered foliage canopies.
  [-14, 14].forEach(function (x) {
    cyl(0.2, 2.0, B.bark, x, 1.3, 9.5, world, 10);
    [[0, 0, 0], [-0.9, -0.2, 0.3], [0.9, 0.1, -0.2], [0, 0.9, 0]].forEach(function (v, i) {
      sphere(1.1 - i * 0.1, i % 2 ? B.foliageA : B.foliageB, x + v[0], 3.0 + v[1], 9.5 + v[2], world, 18);
    });
    var sh = E.contactShadow(3, 3); sh.position.set(x, 0.02, 9.5); world.add(sh);
  });

  // Sleek cars with tinted glass, headlights and alloy wheels.
  function car(x, z, paint) {
    var g = new T.Group(); g.position.set(x, 0, z); world.add(g);
    box(1.7, 0.42, 3.5, paint, 0, 0.68, 0, g, 0.18);
    box(1.5, 0.55, 1.7, paint, 0, 1.08, -0.25, g, 0.22);
    box(1.4, 0.42, 1.6, B.frost, 0, 1.1, -0.25, g, 0.16);
    [[-0.86, -1.1], [0.86, -1.1], [-0.86, 1.1], [0.86, 1.1]].forEach(function (p) {
      var wheel = cyl(0.31, 0.18, B.iron, p[0], 0.36, p[1], g, 16);
      wheel.rotation.z = Math.PI / 2;
      var hub = cyl(0.16, 0.2, B.chrome, p[0], 0.36, p[1], g, 12);
      hub.rotation.z = Math.PI / 2;
    });
    [-0.55, 0.55].forEach(function (dx) { box(0.24, 0.1, 0.05, B.led, dx, 0.72, -1.78, g); });
    var sh = E.contactShadow(2.6, 4.2); sh.position.y = 0.18; g.add(sh);
  }
  [-8, -3, 4, 9].forEach(function (x, i) { car(x, 15.1, carPaints[i % carPaints.length]); });
  // Cantilevered carport and a ramp to the covered member parking.
  box(14, 0.28, 5.2, B.steel, 10.5, 3.6, 12.6, world, 0.08);
  [-3, 4].forEach(function (dx) { cyl(0.14, 3.4, B.steel, 10.5 + dx, 1.9, 14.8, world, 10); });
  box(5.5, 0.12, 4, B.asphalt, 12.5, 0.12, 9.4, world);
  sign('KAPALI OTOPARK', 10.5, 4.0, 10.0);

  // Step-free entrance plaza and automatic sliding doors.
  box(7, 0.14, 4.5, B.pale, 0, 0.12, 10.2, world, 0.06);
  box(2.8, 4.2, 0.08, B.glass, -0.7, 2.2, 8.94, world);
  box(2.8, 4.2, 0.08, B.glass, 0.7, 2.2, 8.94, world);
  box(6.4, 0.28, 2.6, B.wood, 0, 4.6, 9.8, world, 0.08);
  sign('EPIC FACILITY', 0, 4.9, 11.05, '#c6ff3d');
  box(3.0, 0.05, 0.06, B.led, 0, 4.3, 9.0);

  /* -------------------------------------------------------- orbit + focus */
  var orbit = { theta: 0.72, phi: 1.1, radius: 42, tTheta: 0.72, tPhi: 1.1, tRadius: 42 };
  var look = new T.Vector3(0, 6.4, 0);
  var targetLook = look.clone();
  var selected = null;
  function apply() {
    var sp = Math.sin(orbit.phi);
    camera.position.set(
      look.x + orbit.radius * sp * Math.sin(orbit.theta),
      look.y + orbit.radius * Math.cos(orbit.phi),
      look.z + orbit.radius * sp * Math.cos(orbit.theta)
    );
    camera.lookAt(look);
  }
  function focusHall(slug) {
    var h = HALL_LAYOUT[slug]; if (!h) return;
    selected = slug;
    targetLook.set(h.x, 3.2, h.z);
    orbit.targetRadius = reduce ? 22 : 20;
    orbit.targetTheta = h.x < 0 ? 0.95 : 0.45; orbit.targetPhi = 0.98;
    Object.keys(hallLights).forEach(function (key) { hallLights[key].intensity = key === slug ? 1.15 : 0.18; });
  }
  function focusAmenity(slug) {
    var a = A_LAYOUT[slug]; if (!a) return;
    selected = null; targetLook.set(a.x, a.y + 1.2, a.z);
    orbit.targetRadius = reduce ? 17 : 14;
    orbit.targetTheta = a.x < 0 ? 1.05 : 0.35; orbit.targetPhi = 1.02;
    Object.keys(hallLights).forEach(function (key) { hallLights[key].intensity = 0.18; });
  }
  window.SN3D = {
    focusHall: focusHall, focusAmenity: focusAmenity,
    reset: function () {
      selected = null; targetLook.set(0, 6.4, 0);
      orbit.targetRadius = 42; orbit.targetTheta = 0.72; orbit.targetPhi = 1.1;
      Object.keys(hallLights).forEach(function (key) { hallLights[key].intensity = 0.3; });
    },
  };

  var dragging = false, lastX = 0, lastY = 0;
  canvas.addEventListener('pointerdown', function (e) { dragging = true; lastX = e.clientX; lastY = e.clientY; canvas.setPointerCapture(e.pointerId); });
  canvas.addEventListener('pointermove', function (e) {
    if (!dragging) return;
    orbit.tTheta -= (e.clientX - lastX) * 0.006;
    orbit.tPhi = Math.max(0.22, Math.min(1.45, orbit.tPhi - (e.clientY - lastY) * 0.005));
    lastX = e.clientX; lastY = e.clientY;
  });
  canvas.addEventListener('pointerup', function (e) { dragging = false; if (canvas.hasPointerCapture(e.pointerId)) canvas.releasePointerCapture(e.pointerId); });
  canvas.addEventListener('wheel', function (e) {
    e.preventDefault();
    orbit.tRadius = Math.max(12, Math.min(60, orbit.tRadius + e.deltaY * 0.02));
  }, { passive: false });

  var ray = new T.Raycaster(), pointer = new T.Vector2();
  canvas.addEventListener('click', function (e) {
    var rect = canvas.getBoundingClientRect();
    pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
    ray.setFromCamera(pointer, camera);
    var targets = Object.keys(hallMeshes).map(function (k) { return hallMeshes[k]; })
      .concat(Object.keys(amenityTargets).map(function (k) { return amenityTargets[k]; }));
    var hits = ray.intersectObjects(targets, false);
    if (!hits.length) return;
    var hit = hits[0].object;
    if (hit.userData.hall) {
      focusHall(hit.userData.hall);
      document.dispatchEvent(new CustomEvent('sn:hallselected', { detail: { slug: hit.userData.hall } }));
    } else if (hit.userData.amenity) {
      focusAmenity(hit.userData.amenity);
      document.dispatchEvent(new CustomEvent('sn:amenityselected', { detail: { slug: hit.userData.amenity } }));
    }
  });
  canvas.setAttribute('tabindex', '0');
  canvas.setAttribute('role', 'img');
  canvas.setAttribute('aria-label', 'Etkileşimli üç boyutlu tesis: dört salon, ekipman parkı, soyunma odaları, sauna, kilitli dolaplar, kafe ve otopark. Sürükleyerek döndürün; seçim için aşağıdaki listeleri kullanın.');

  /* --------------------------------------------------------------- render */
  function resize() {
    var w = stage.clientWidth || 640;
    var h = stage.clientHeight || Math.max(360, Math.min(w * 0.62, 560));
    renderer.setSize(w, h, false);
    camera.aspect = w / h; camera.updateProjectionMatrix();
  }
  window.addEventListener('resize', resize); resize();
  stage.classList.add('is-ready');

  var visible = true, frame = 0, clock = 0, last = 0;
  function tick(now) {
    if (!visible) { frame = 0; return; }
    var dt = last ? Math.min((now - last) / 1000, 1 / 30) : 1 / 60; last = now;
    clock += dt;
    var k = reduce ? 1 : 1 - Math.exp(-dt / 0.22);
    orbit.theta += (orbit.tTheta - orbit.theta) * k;
    orbit.phi += (orbit.tPhi - orbit.phi) * k;
    orbit.radius += (orbit.tRadius - orbit.radius) * k;
    look.lerp(targetLook, k);
    if (!reduce && !selected && !dragging) orbit.tTheta += dt * 0.045;
    if (selected && !reduce) hallLights[selected].intensity = 0.9 + 0.2 * Math.sin(clock * 2.2);
    apply(); renderer.render(scene, camera);
    frame = requestAnimationFrame(tick);
  }
  function start() { if (!frame && visible) { last = 0; frame = requestAnimationFrame(tick); } }
  if ('IntersectionObserver' in window) new IntersectionObserver(function (entries) {
    visible = entries[entries.length - 1].isIntersecting; if (visible) start();
  }, { rootMargin: '120px 0px' }).observe(stage);
  document.addEventListener('visibilitychange', function () { visible = !document.hidden; if (visible) start(); });
  start();
})();


