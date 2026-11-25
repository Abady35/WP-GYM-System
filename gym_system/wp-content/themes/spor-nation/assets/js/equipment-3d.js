/**
 * SPOR NATION — studio-lit 3D equipment viewer.
 * Structure, camera framing and controls are preserved; geometry and materials
 * are rebuilt as PBR product renders using the EQM helper module.
 */
(function () {
  'use strict';
  var T = window.THREE;
  if (!T || !window.EQM || typeof SN_EQUIP3D === 'undefined') return;

  var items = SN_EQUIP3D.items || {};
  var order = SN_EQUIP3D.order || Object.keys(items);
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
    document.documentElement.classList.contains('sn-still');
  var M = window.EQM.materials();
  var model = new T.Group();

  /* -------------------------------------------------------------- geometry */
  function box(w, h, d, m, x, y, z, p, r) {
    var o = new T.Mesh(window.EQM.roundedBox(w, h, d, r === undefined ? 0.06 : r), m);
    o.position.set(x, y, z); o.castShadow = true; o.receiveShadow = true;
    (p || model).add(o); return o;
  }
  function cyl(r, h, m, x, y, z, p, seg) {
    var o = new T.Mesh(new T.CylinderGeometry(r, r, h, seg || 32), m);
    o.position.set(x, y, z); o.castShadow = true; o.receiveShadow = true;
    (p || model).add(o); return o;
  }
  function disc(r, thickness, m, x, y, z, p) {
    var o = cyl(r, thickness, m, x, y, z, p, 56); o.rotation.z = Math.PI / 2; return o;
  }
  function lathe(profile, m, x, y, z, p, axis) {
    var pts = profile.map(function (v) { return new T.Vector2(v[0], v[1]); });
    var o = new T.Mesh(new T.LatheGeometry(pts, 64), m);
    o.position.set(x, y, z);
    if (axis === 'x') o.rotation.z = Math.PI / 2;
    o.castShadow = true; o.receiveShadow = true;
    (p || model).add(o); return o;
  }
  function torus(r, tube, m, x, y, z, p) {
    var o = new T.Mesh(new T.TorusGeometry(r, tube, 12, 48), m);
    o.position.set(x, y, z); o.castShadow = true; (p || model).add(o); return o;
  }
  function sphere(r, m, x, y, z, p, detail) {
    var o = new T.Mesh(new T.SphereGeometry(r, detail || 48, detail || 48), m);
    o.position.set(x, y, z); o.castShadow = true; o.receiveShadow = true;
    (p || model).add(o); return o;
  }
  function tube(points, radius, m, p) {
    var curve = new T.CatmullRomCurve3(points.map(function (v) { return new T.Vector3(v[0], v[1], v[2]); }));
    var o = new T.Mesh(new T.TubeGeometry(curve, 64, radius, 12, false), m);
    o.castShadow = true; (p || model).add(o); return o;
  }
  function print(text, w, h, x, y, z, ry, color) {
    var m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({
      map: window.EQM.label(text, 70, color || '#d7dcda'), transparent: true, side: T.DoubleSide, depthWrite: false,
    }));
    m.position.set(x, y, z); m.rotation.y = ry || 0; (model).add(m); return m;
  }

  /* --------------------------------------------------------------- pedestal */
  function base(w, d) {
    var plinth = box(w, 0.58, d, M.plinth, 0, -0.29, 0, model, 0.12);
    plinth.receiveShadow = true;
    // Recessed groove and a diffused rim line, no bright yellow block.
    box(w - 0.6, 0.035, 0.16, M.iron, 0, 0.005, d / 2 - 0.34, model, 0.02);
    box(w - 0.6, 0.02, 0.05, M.lime, 0, 0.02, -d / 2 + 0.3, model, 0.01);
    var contact = window.EQM.contactShadow(w * 1.5, d * 1.7);
    contact.position.y = 0.004; model.add(contact);
    return plinth;
  }
  function mark(text, x, y, z, ry) { print(text, 1.4, 0.7, x, y, z, ry); }

  /* --------------------------------------------------------------- builders */
  var BUILDERS = {
    barbell: function () {
      base(11, 4.6);
      // Two realistic J-cup saddles on the display stand.
      [-3.6, 3.6].forEach(function (x) {
        cyl(0.34, 3.5, M.iron, x, 1.85, 0);
        box(0.95, 0.2, 0.95, M.iron, x, 3.7, 0, null, 0.05);
        var saddle = new T.Mesh(new T.TorusGeometry(0.42, 0.1, 10, 32, Math.PI), M.chrome);
        saddle.rotation.z = Math.PI; saddle.rotation.y = Math.PI / 2;
        saddle.position.set(x, 4.0, 0); model.add(saddle);
      });
      // 28 mm shaft, knurled centre and grip zones.
      var shaft = cyl(0.14, 9.6, M.knurl, 0, 4.15, 0);
      shaft.rotation.z = Math.PI / 2;
      // Rotating 50 mm chrome sleeves with brass bearing collars.
      [-4.25, 4.25].forEach(function (x) {
        var sleeve = cyl(0.25, 1.6, M.chrome, x, 4.15, 0); sleeve.rotation.z = Math.PI / 2;
        cyl(0.3, 0.16, M.brass, x + (x < 0 ? -0.7 : 0.7), 4.15, 0).rotation.z = Math.PI / 2;
      });
      // Chamfered rubber bumper plates with raised hubs and molded text.
      [-1.55, 1.55].forEach(function (x, i) {
        lathe([[0, 0], [0.42, 0], [0.52, 0.12], [1.55, 0.12], [1.6, 0.28], [1.6, 0.62], [1.5, 0.78], [0.42, 0.78], [0.42, 0.9], [0, 0.9]], M.rubber, x, 4.15, 0, model, 'x');
        torus(1.25, 0.045, M.iron, x, 4.15, 0);
        mark('20 KG', x, 4.15 + 0.95, 0, 0);
        // Quick-release locking collar.
        cyl(0.34, 0.42, M.iron, x + (i ? -0.95 : 0.95), 4.15, 0).rotation.z = Math.PI / 2;
      });
    },
    dumbbell: function () {
      base(7, 4);
      // Contoured chrome handle with fine knurl grip.
      var handle = cyl(0.19, 4.8, M.chrome, 0, 2.25, 0); handle.rotation.z = Math.PI / 2;
      cyl(0.205, 2.2, M.knurl, 0, 2.25, 0).rotation.z = Math.PI / 2;
      [-1.9, 1.9].forEach(function (x, i) {
        lathe([[0, 0], [0.32, 0], [1.0, 0.08], [1.35, 0.3], [1.35, 1.1], [1.0, 1.35], [0.32, 1.42], [0, 1.42]], M.rubber, x, 2.25, 0, model, 'x');
        disc(0.55, 0.14, M.chrome, x + (i ? -0.78 : 0.78), 2.25, 0);
        mark('20', x + (i ? -0.86 : 0.86), 2.25, 0.57, 0);
      });
    },
    kettlebell: function () {
      base(5, 5);
      // Flat-bottomed cast-iron body, lathed as one piece.
      lathe([[0, 0], [1.35, 0], [1.62, 0.08], [1.85, 0.5], [1.9, 1.1], [1.55, 2.0], [0.9, 2.6], [0, 2.72]], M.iron, 0, 0.05, 0);
      // Thick arched handle with flared horns, joined into the body.
      tube([[-0.85, 2.45, 0], [-0.95, 3.4, 0], [-0.5, 4.1, 0], [0.5, 4.1, 0], [0.95, 3.4, 0], [0.85, 2.45, 0]], 0.19, M.chrome);
      [-0.85, 0.85].forEach(function (x) { cyl(0.27, 0.22, M.chrome, x, 2.5, 0); });
      torus(0.93, 0.045, M.lime, 0, 2.72, 0);
      mark('24 KG', 0, 1.45, 1.88, 0, '#c6ff3d');
    },
    treadmill: function () {
      base(12, 6);
      // Frame spine and deck.
      box(9.6, 0.35, 2.4, M.iron, 0, 1.0, 0, null, 0.09);
      box(9.0, 0.09, 1.95, M.rubber, 0, 1.24, 0, null, 0.03);
      for (var x = -4.2; x <= 4.2; x += 0.38) box(0.025, 0.012, 1.9, M.iron, x, 1.3, 0, null, 0.005);
      [-4.6, 4.6].forEach(function (x) { var roller = cyl(0.32, 2.2, M.chrome, x, 1.05, 0); roller.rotation.x = Math.PI / 2; });
      // Contoured motor hood.
      lathe([[0, 0], [1.05, 0], [1.2, 0.3], [1.15, 1.4], [0.8, 1.75], [0, 1.8]], M.iron, 4.4, 1.2, 0);
      // Uprights tied firmly to the console, with ergonomic handrails.
      [-2.6, 2.6].forEach(function (z) {
        cyl(0.15, 4.4, M.chrome, -4.2, 3.3, z);
        tube([[-4.2, 5.2, z], [-3.3, 5.35, z], [-2.4, 5.15, z]], 0.13, M.iron);
        cyl(0.19, 0.5, M.knurl, -2.6, 5.0, z);
      });
      box(1.9, 1.25, 4.8, M.iron, -4.2, 6.15, 0, null, 0.14);
      box(1.62, 0.95, 0.07, M.glass, -4.2, 6.25, -2.44, null, 0.04);
      box(1.2, 0.42, 0.02, M.lime, -4.2, 6.3, -2.49, null, 0.01);
      mark('14.0', -4.2, 6.3, -2.52, 0, '#c6ff3d');
    },
    ball: function () {
      base(5, 5);
      cyl(1.25, 0.45, M.iron, 0, 0.32, 0);
      // 64x64 rubber shell with recessed seam channels.
      sphere(1.85, M.rubber, 0, 2.4, 0, null, 64);
      torus(1.84, 0.03, M.iron, 0, 2.4, 0);
      var a = torus(1.84, 0.03, M.iron, 0, 2.4, 0); a.rotation.y = Math.PI / 2;
      var b = torus(1.84, 0.03, M.iron, 0, 2.4, 0); b.rotation.x = Math.PI / 2;
      print('15 KG', 1.1, 0.6, 0, 2.7, 1.78, 0, '#e6e9e4');
    },
    bench: function () {
      base(11, 5);
      // Heavy rectangular spine connecting both pads.
      box(8.6, 0.32, 0.7, M.iron, -0.5, 1.9, 0, null, 0.06);
      [-4.2, 4.2].forEach(function (x) {
        [-1.65, 1.65].forEach(function (z) { cyl(0.18, 2.6, M.chrome, x, 1.35, z); });
        box(0.9, 0.16, 3.8, M.iron, x, 0.14, 0, null, 0.06);
        [-1.5, 1.5].forEach(function (z) { cyl(0.23, 0.18, M.rubber, x, 0.08, z); });
      });
      // Pivot hinge and adjustment ladder with locking pin.
      cyl(0.3, 1.5, M.chrome, -2.2, 2.4, 1.65).rotation.x = Math.PI / 2;
      for (var i = 0; i < 7; i++) cyl(0.07, 0.3, M.iron, -3.6 + i * 0.38, 2.9, 1.65);
      cyl(0.1, 0.5, M.lime, -2.2, 3.1, 1.65);
      // Rounded upholstered pads with stitched bolsters.
      [[2.0, 2.9, 2.7], [-2.2, 3.9, 3.1]].forEach(function (v) {
        box(v[2], 0.38, 3.0, M.leather, v[0], v[1], 0, null, 0.16);
        [-1.35, 1.35].forEach(function (z) { box(v[2] - 0.4, 0.12, 0.14, M.leather, v[0], v[1] + 0.22, z, null, 0.05); });
      });
    },
  };

  /* --------------------------------------------------------------- mounting */
  function mount(container, type, interactive) {
    var stage = container;
    var canvas = container.querySelector('canvas') || container;
    if (!canvas.getContext) return null;
    var renderer;
    try { renderer = new T.WebGLRenderer({ canvas: canvas, antialias: true, alpha: true }); }
    catch (e) {
      canvas.hidden = true;
      var msg = stage.querySelector('[data-equip-loading]');
      if (msg) msg.textContent = 'Bu tarayıcı 3B görünümü desteklemiyor. Statik çizim aşağıda gösterilir.';
      return null;
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.6));
    renderer.outputEncoding = T.sRGBEncoding;
    renderer.toneMapping = T.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.1;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = T.PCFSoftShadowMap;

    var scene = new T.Scene();
    scene.environment = window.EQM.studio(renderer);
    var camera = new T.PerspectiveCamera(38, 1, 0.1, 100);

    // Three-point studio rig: warm key, cool rim, soft fill.
    scene.add(new T.AmbientLight(0xffffff, 0.32));
    scene.add(new T.HemisphereLight(0xa8c4d2, 0x101214, 0.4));
    var key = new T.DirectionalLight(0xfff2e0, 1.25);
    key.position.set(6, 12, 8); key.castShadow = true;
    key.shadow.mapSize.set(2048, 2048);
    key.shadow.bias = -0.0005;
    key.shadow.normalBias = 0.02;
    scene.add(key);
    var rim = new T.DirectionalLight(0x9fd8ff, 0.95);
    rim.position.set(-8, 6, -9); scene.add(rim);


    var ground = new T.Mesh(new T.PlaneGeometry(60, 60), new T.ShadowMaterial({ opacity: 0.42 }));
    ground.rotation.x = -Math.PI / 2; ground.position.y = -0.01; ground.receiveShadow = true;
    scene.add(ground);

    model = new T.Group(); scene.add(model);
    (BUILDERS[type] || BUILDERS.barbell)();

    var startRadius = 18;
    var orbit = { theta: 0.65, phi: 1.06, radius: startRadius, tTheta: 0.65, tPhi: 1.06, tRadius: startRadius };
    function apply() {
      var sp = Math.sin(orbit.phi);
      camera.position.set(orbit.radius * sp * Math.sin(orbit.theta), orbit.radius * Math.cos(orbit.phi), orbit.radius * sp * Math.cos(orbit.theta));
      camera.lookAt(0, 2, 0);
    }
    function resize() {
      var w = stage.clientWidth || 600;
      var h = stage.clientHeight || Math.max(280, Math.min(w * 0.62, 540));
      renderer.setSize(w, h, false);
      camera.aspect = w / h; camera.updateProjectionMatrix();
    }
    window.addEventListener('resize', resize); resize();
    stage.classList.add('is-ready');

    var dragging = false, lx = 0, ly = 0;
    if (interactive) {
      canvas.setAttribute('tabindex', '0');
      canvas.addEventListener('pointerdown', function (e) { dragging = true; lx = e.clientX; ly = e.clientY; canvas.setPointerCapture(e.pointerId); });
      canvas.addEventListener('pointermove', function (e) {
        if (!dragging) return;
        orbit.tTheta -= (e.clientX - lx) * 0.007;
        orbit.tPhi = Math.max(0.35, Math.min(1.45, orbit.tPhi - (e.clientY - ly) * 0.005));
        lx = e.clientX; ly = e.clientY;
      });
      canvas.addEventListener('pointerup', function (e) { dragging = false; if (canvas.hasPointerCapture(e.pointerId)) canvas.releasePointerCapture(e.pointerId); });
      canvas.addEventListener('wheel', function (e) { e.preventDefault(); orbit.tRadius = Math.max(8, Math.min(26, orbit.tRadius + e.deltaY * 0.012)); }, { passive: false });
      canvas.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') orbit.tTheta -= 0.18;
        if (e.key === 'ArrowRight') orbit.tTheta += 0.18;
        if (e.key === 'ArrowUp') orbit.tPhi = Math.max(0.35, orbit.tPhi - 0.12);
        if (e.key === 'ArrowDown') orbit.tPhi = Math.min(1.45, orbit.tPhi + 0.12);
      });
    }


    var visible = true, frame = 0, last = 0, clock = 0;
    function tick(now) {
      if (!visible) { frame = 0; return; }
      var dt = last ? Math.min((now - last) / 1000, 1 / 30) : 1 / 60; last = now;
      clock += dt;
      var k = reduce ? 1 : 1 - Math.exp(-dt / 0.2);
      orbit.theta += (orbit.tTheta - orbit.theta) * k;
      orbit.phi += (orbit.tPhi - orbit.phi) * k;
      orbit.radius += (orbit.tRadius - orbit.radius) * k;
      if (!reduce && !dragging && interactive) orbit.tTheta += dt * 0.05;
      apply(); renderer.render(scene, camera);
      frame = requestAnimationFrame(tick);
    }
    function start() { if (!frame && visible) { last = 0; frame = requestAnimationFrame(tick); } }
    if ('IntersectionObserver' in window) new IntersectionObserver(function (entries) {
      visible = entries[entries.length - 1].isIntersecting; if (visible) start();
    }, { rootMargin: '120px 0px' }).observe(stage);
    document.addEventListener('visibilitychange', function () { visible = !document.hidden; if (visible) start(); });
    start();

    return {
      setType: function (next) {
        if (!BUILDERS[next]) return;
        model.clear();
        model = new T.Group(); scene.add(model);
        (BUILDERS[next])();
        orbit.tTheta = 0.65; orbit.tRadius = 18;
      },
    };
  }

  var showcase = document.querySelector('[data-equip-showcase]');
  if (showcase) {
    var viewer = mount(showcase, order[0] || 'barbell', true);
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-equip-tab]'));
    var nameEl = document.querySelector('[data-equip-name]');
    var descEl = document.querySelector('[data-equip-desc]');
    var specsEl = document.querySelector('[data-equip-specs]');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var type = tab.getAttribute('data-equip-tab');
        if (!items[type]) return;
        if (viewer) viewer.setType(type);
        tabs.forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
        if (nameEl) nameEl.textContent = items[type].name || '';
        if (descEl) descEl.textContent = items[type].description || '';
        if (specsEl) specsEl.textContent = items[type].specs || '';
      });
    });
  }
})();




