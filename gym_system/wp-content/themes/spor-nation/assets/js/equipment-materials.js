/**
 * SPOR NATION — procedural PBR materials and studio environment for the
 * equipment viewer. Adds a single global: EQM.
 * Works with the bundled three.js r128 core (no examples/jsm modules).
 */
(function () {
  'use strict';
  var T = window.THREE;
  if (!T) return;

  function canvas(size, draw) {
    var c = document.createElement('canvas');
    c.width = c.height = size;
    draw(c.getContext('2d'), size);
    return c;
  }
  function texture(size, draw, repeat) {
    var t = new T.CanvasTexture(canvas(size, draw));
    t.wrapS = t.wrapT = T.RepeatWrapping;
    t.repeat.set(repeat || 1, repeat || 1);
    t.encoding = T.sRGBEncoding;
    t.anisotropy = 8;
    return t;
  }
  function dataTexture(size, draw, repeat) {
    // Roughness and bump maps must be linear, not sRGB-encoded.
    var t = new T.CanvasTexture(canvas(size, draw));
    t.wrapS = t.wrapT = T.RepeatWrapping;
    t.repeat.set(repeat || 1, repeat || 1);
    return t;
  }

  /* ------------------------------------------------------- procedural maps */
  function knurlMaps(size) {
    var albedo = texture(size, function (ctx, s) {
      ctx.fillStyle = '#b9c1c4'; ctx.fillRect(0, 0, s, s);
      ctx.strokeStyle = 'rgba(30,36,38,.65)'; ctx.lineWidth = 2;
      for (var i = -s; i < s * 2; i += 12) {
        ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i + s, s); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(i + s, 0); ctx.lineTo(i, s); ctx.stroke();
      }
    }, 6);
    var rough = dataTexture(size, function (ctx, s) {
      ctx.fillStyle = '#555'; ctx.fillRect(0, 0, s, s);
      ctx.strokeStyle = '#bdbdbd'; ctx.lineWidth = 2;
      for (var i = -s; i < s * 2; i += 12) {
        ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i + s, s); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(i + s, 0); ctx.lineTo(i, s); ctx.stroke();
      }
    }, 6);
    var bump = dataTexture(size, function (ctx, s) {
      ctx.fillStyle = '#808080'; ctx.fillRect(0, 0, s, s);
      ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 3;
      for (var i = -s; i < s * 2; i += 12) {
        ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i + s, s); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(i + s, 0); ctx.lineTo(i, s); ctx.stroke();
      }
      ctx.strokeStyle = '#000000'; ctx.lineWidth = 1;
      for (var j = -s; j < s * 2; j += 12) {
        ctx.beginPath(); ctx.moveTo(j + 4, 0); ctx.lineTo(j + 4 + s, s); ctx.stroke();
      }
    }, 6);
    return { map: albedo, roughnessMap: rough, bumpMap: bump };
  }

  function rubberMaps(size) {
    var albedo = texture(size, function (ctx, s) {
      ctx.fillStyle = '#18181a'; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 5000; i++) {
        ctx.globalAlpha = 0.05 + Math.random() * 0.09;
        ctx.fillStyle = i % 3 ? '#3a3b3e' : '#050506';
        var r = Math.random() * 2.2 + 0.4;
        ctx.fillRect(Math.random() * s, Math.random() * s, r, r);
      }
      ctx.globalAlpha = 1;
    }, 4);
    var rough = dataTexture(size, function (ctx, s) {
      ctx.fillStyle = '#d6d6d6'; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 4000; i++) {
        ctx.globalAlpha = 0.12; ctx.fillStyle = i % 2 ? '#fff' : '#777';
        ctx.fillRect(Math.random() * s, Math.random() * s, 1.5, 1.5);
      }
      ctx.globalAlpha = 1;
    }, 4);
    var bump = dataTexture(size, function (ctx, s) {
      ctx.fillStyle = '#808080'; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 6000; i++) {
        ctx.fillStyle = Math.random() > 0.5 ? '#b0b0b0' : '#505050';
        ctx.fillRect(Math.random() * s, Math.random() * s, 1, 1);
      }
    }, 4);
    return { map: albedo, roughnessMap: rough, bumpMap: bump };
  }

  function gunmetalMaps(size) {
    var albedo = texture(size, function (ctx, s) {
      ctx.fillStyle = '#1e2022'; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 3500; i++) {
        ctx.globalAlpha = 0.06 + Math.random() * 0.06;
        ctx.fillStyle = i % 2 ? '#6f7579' : '#050607';
        ctx.fillRect(Math.random() * s, Math.random() * s, 1.2, 1.2);
      }
      ctx.globalAlpha = 1;
    }, 3);
    var bump = dataTexture(size, function (ctx, s) {
      ctx.fillStyle = '#808080'; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 5000; i++) {
        ctx.fillStyle = Math.random() > 0.5 ? '#a8a8a8' : '#585858';
        ctx.fillRect(Math.random() * s, Math.random() * s, 1, 1);
      }
    }, 3);
    return { map: albedo, bumpMap: bump };
  }

  function leatherMaps(size) {
    var albedo = texture(size, function (ctx, s) {
      ctx.fillStyle = '#161819'; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 6000; i++) {
        ctx.globalAlpha = 0.05 + Math.random() * 0.06;
        ctx.fillStyle = i % 2 ? '#4b4d4e' : '#000';
        ctx.beginPath();
        ctx.arc(Math.random() * s, Math.random() * s, Math.random() * 2 + 0.6, 0, Math.PI * 2);
        ctx.fill();
      }
      ctx.globalAlpha = 1;
    }, 3);
    var bump = dataTexture(size, function (ctx, s) {
      ctx.fillStyle = '#808080'; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 9000; i++) {
        ctx.fillStyle = Math.random() > 0.5 ? '#b4b4b4' : '#4c4c4c';
        ctx.beginPath(); ctx.arc(Math.random() * s, Math.random() * s, 1.4, 0, Math.PI * 2); ctx.fill();
      }
    }, 3);
    return { map: albedo, bumpMap: bump };
  }

  function chromeMaps(size) {
    var albedo = texture(size, function (ctx, s) {
      var g = ctx.createLinearGradient(0, 0, 0, s);
      g.addColorStop(0, '#e9eef0'); g.addColorStop(0.5, '#aeb7ba'); g.addColorStop(1, '#d9dfe1');
      ctx.fillStyle = g; ctx.fillRect(0, 0, s, s);
      for (var i = 0; i < 900; i++) {
        ctx.globalAlpha = 0.04; ctx.fillStyle = '#fff';
        ctx.fillRect(0, Math.random() * s, s, 0.6);
      }
      ctx.globalAlpha = 1;
    }, 2);
    return { map: albedo };
  }

  var cache = {};
  function materials() {
    if (cache.m) return cache.m;
    var knurl = knurlMaps(256), rubber = rubberMaps(256);
    var iron = gunmetalMaps(256), leather = leatherMaps(256), chrome = chromeMaps(256);
    cache.m = {
      knurl: new T.MeshStandardMaterial(Object.assign({ color: 0xcdd4d6, metalness: 0.92, roughness: 0.26, bumpScale: 0.035 }, knurl)),
      chrome: new T.MeshStandardMaterial(Object.assign({ color: 0xdfe5e7, metalness: 0.98, roughness: 0.16 }, chrome)),
      steel: new T.MeshStandardMaterial({ color: 0x9fa8ab, metalness: 0.9, roughness: 0.28 }),
      rubber: new T.MeshPhysicalMaterial(Object.assign({ color: 0xffffff, metalness: 0.02, roughness: 0.82, clearcoat: 0.08, clearcoatRoughness: 0.6, bumpScale: 0.045 }, rubber)),
      iron: new T.MeshStandardMaterial(Object.assign({ color: 0xffffff, metalness: 0.62, roughness: 0.45, bumpScale: 0.02 }, iron)),
      leather: new T.MeshPhysicalMaterial(Object.assign({ color: 0xffffff, metalness: 0.0, roughness: 0.86, clearcoat: 0.06, bumpScale: 0.035 }, leather)),
      brass: new T.MeshStandardMaterial({ color: 0xb99450, metalness: 0.95, roughness: 0.3 }),
      lime: new T.MeshStandardMaterial({ color: 0xc6ff3d, emissive: 0xc6ff3d, emissiveIntensity: 0.55, metalness: 0.2, roughness: 0.3 }),
      glass: new T.MeshPhysicalMaterial({ color: 0x0e1418, metalness: 0.1, roughness: 0.08, transparent: true, opacity: 0.72, clearcoat: 1 }),
      plinth: new T.MeshStandardMaterial({ color: 0x08090a, metalness: 0, roughness: 0.95, envMapIntensity: 0.08 }),
    };
    return cache.m;
  }

  /* --------------------------------------------------------------- helpers */
  function roundedBox(w, h, d, r) {
    r = Math.min(r || 0.08, w / 2 - 0.001, h / 2 - 0.001);
    var x = -w / 2, y = -h / 2;
    var shape = new T.Shape();
    shape.moveTo(x + r, y);
    shape.lineTo(x + w - r, y);
    shape.quadraticCurveTo(x + w, y, x + w, y + r);
    shape.lineTo(x + w, y + h - r);
    shape.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    shape.lineTo(x + r, y + h);
    shape.quadraticCurveTo(x, y + h, x, y + h - r);
    shape.lineTo(x, y + r);
    shape.quadraticCurveTo(x, y, x + r, y);
    var bevel = Math.min(0.05, d / 4);
    var geo = new T.ExtrudeGeometry(shape, {
      depth: Math.max(0.01, d - bevel * 2), bevelEnabled: true,
      bevelThickness: bevel, bevelSize: bevel, bevelSegments: 3, curveSegments: 6, steps: 1,
    });
    geo.translate(0, 0, -(d - bevel * 2) / 2);
    geo.computeVertexNormals();
    return geo;
  }

  function shadowTexture() {
    if (cache.shadow) return cache.shadow;
    cache.shadow = texture(128, function (ctx, s) {
      var g = ctx.createRadialGradient(s / 2, s / 2, 2, s / 2, s / 2, s / 2);
      g.addColorStop(0, 'rgba(0,0,0,.75)');
      g.addColorStop(0.45, 'rgba(0,0,0,.34)');
      g.addColorStop(1, 'rgba(0,0,0,0)');
      ctx.fillStyle = g; ctx.fillRect(0, 0, s, s);
    }, 1);
    return cache.shadow;
  }
  function contactShadow(w, d) {
    var m = new T.Mesh(new T.PlaneGeometry(w, d), new T.MeshBasicMaterial({
      map: shadowTexture(), transparent: true, depthWrite: false, opacity: 0.85,
    }));
    m.rotation.x = -Math.PI / 2;
    m.position.y = 0.012;
    return m;
  }

  function label(text, size, color) {
    var c = canvas(256, function (ctx, s) {
      ctx.clearRect(0, 0, s, s);
      ctx.fillStyle = color || '#0d0f10';
      ctx.font = 'bold ' + (size || 64) + 'px Arial';
      ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
      ctx.fillText(text, s / 2, s / 2);
    });
    var t = new T.CanvasTexture(c);
    t.encoding = T.sRGBEncoding;
    return t;
  }

  /* ------------------------------------------------------ studio environment */
  function studio(renderer) {
    var pmrem = new T.PMREMGenerator(renderer);
    pmrem.compileEquirectangularShader();
    var env = new T.Scene();
    env.background = new T.Color(0x0a0a0a);
    function lightPanel(color, intensity, w, h, x, y, z, ry) {
      var m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ side: T.DoubleSide }));
      m.material.color.setRGB(color[0] * intensity, color[1] * intensity, color[2] * intensity);
      m.position.set(x, y, z); m.rotation.y = ry || 0; env.add(m);
    }
    // Three large softboxes plus dim side fill — a believable studio rig.
    lightPanel([1, 0.94, 0.86], 3.2, 12, 8, 0, 8, 10, 0);
    lightPanel([0.78, 0.88, 1], 2.0, 9, 8, -10, 5, 0, Math.PI / 2);
    lightPanel([1, 1, 1], 1.2, 8, 6, 10, 6, 0, -Math.PI / 2);
    lightPanel([0.7, 0.8, 1], 0.8, 14, 5, 0, 5, -10, Math.PI);
    var floor = new T.Mesh(new T.PlaneGeometry(40, 40), new T.MeshBasicMaterial({ color: 0x080808 }));
    floor.rotation.x = -Math.PI / 2; floor.position.y = -3; env.add(floor);
    var target = pmrem.fromScene(env, 0.04);
    pmrem.dispose();
    return target.texture;
  }

  window.EQM = {
    materials: materials,
    roundedBox: roundedBox,
    contactShadow: contactShadow,
    label: label,
    studio: studio,
  };
})();
