/**
 * SPOR NATION 3D layer built on the locally hosted Three.js r128 bundle.
 *
 * Everything is generated from primitives: no external model files and no
 * third-party 3D service. When WebGL is unavailable, the CSS/icon fallbacks
 * already in the markup stay visible.
 *
 * @package SPOR_NATION
 */
(function () {
	'use strict';

	var T = window.THREE;
	if (!T) {
		return;
	}

	var doc = document;
	var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	var viewers = [];
	var shadowTexture = null;

	/* ---------------------------------------------------------------- WebGL */
	function webglAvailable() {
		try {
			var probe = doc.createElement('canvas');
			var gl = probe.getContext('webgl2') || probe.getContext('webgl') || probe.getContext('experimental-webgl');
			if (!gl) {
				return false;
			}
			var lose = gl.getExtension('WEBGL_lose_context');
			if (lose) {
				lose.loseContext();
			}
			return true;
		} catch (e) {
			return false;
		}
	}

	if (!webglAvailable()) {
		return;
	}

	/* -------------------------------------------------------------- helpers */
	function clamp(value, min, max) {
		return Math.max(min, Math.min(max, value));
	}

	function material(color, options) {
		var opts = options || {};
		return new T.MeshStandardMaterial({
			color: color,
			roughness: opts.roughness === undefined ? 0.42 : opts.roughness,
			metalness: opts.metalness === undefined ? 0.55 : opts.metalness,
			flatShading: true,
			transparent: !!opts.transparent,
			opacity: opts.opacity === undefined ? 1 : opts.opacity
		});
	}

	function box(w, h, d) {
		return new T.BoxGeometry(w, h, d);
	}

	function cyl(top, bottom, height, segments) {
		return new T.CylinderGeometry(top, bottom, height, segments || 12, 1, false);
	}

	function part(group, geometry, mat, position, rotation) {
		var mesh = new T.Mesh(geometry, mat);
		if (position) {
			mesh.position.set(position[0], position[1], position[2]);
		}
		if (rotation) {
			mesh.rotation.set(rotation[0], rotation[1], rotation[2]);
		}
		group.add(mesh);
		return mesh;
	}

	function disposeGroup(group) {
		group.traverse(function (object) {
			if (object.geometry) {
				object.geometry.dispose();
			}
			if (object.material) {
				var list = Array.isArray(object.material) ? object.material : [object.material];
				list.forEach(function (mat) {
					if (mat.map && mat.map !== shadowTexture) {
						mat.map.dispose();
					}
					mat.dispose();
				});
			}
		});
	}

	function shadowMap() {
		if (shadowTexture) {
			return shadowTexture;
		}
		var canvas = doc.createElement('canvas');
		canvas.width = 128;
		canvas.height = 128;
		var ctx = canvas.getContext('2d');
		var gradient = ctx.createRadialGradient(64, 64, 4, 64, 64, 64);
		gradient.addColorStop(0, 'rgba(0, 0, 0, 0.55)');
		gradient.addColorStop(0.5, 'rgba(0, 0, 0, 0.24)');
		gradient.addColorStop(1, 'rgba(0, 0, 0, 0)');
		ctx.fillStyle = gradient;
		ctx.fillRect(0, 0, 128, 128);
		shadowTexture = new T.CanvasTexture(canvas);
		shadowTexture.needsUpdate = true;
		return shadowTexture;
	}

	/* --------------------------------------------------------------- models */
	function buildDumbbell() {
		var group = new T.Group();
		var steel = material(0xaab3b8, { metalness: 0.88, roughness: 0.26 });
		var dark = material(0x171c20, { metalness: 0.4, roughness: 0.62 });
		var lime = material(0xc6ff3d, { metalness: 0.25, roughness: 0.4 });

		part(group, cyl(0.075, 0.075, 1.25, 12), dark, [0, 0, 0], [0, 0, Math.PI / 2]);
		[-0.46, -0.23, 0, 0.23, 0.46].forEach(function (x) {
			part(group, cyl(0.088, 0.088, 0.026, 12), steel, [x, 0, 0], [0, 0, Math.PI / 2]);
		});

		[-1, 1].forEach(function (side) {
			part(group, cyl(0.15, 0.15, 0.12, 12), dark, [side * 0.6, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.31, 0.31, 0.16, 18), steel, [side * 0.74, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.43, 0.43, 0.22, 6), steel, [side * 0.94, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.35, 0.35, 0.16, 6), lime, [side * 1.14, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.13, 0.13, 0.08, 10), dark, [side * 1.25, 0, 0], [0, 0, Math.PI / 2]);
		});

		return group;
	}

	function buildBarbell() {
		var group = new T.Group();
		var steel = material(0xaab3b8, { metalness: 0.9, roughness: 0.24 });
		var dark = material(0x171c20, { metalness: 0.45, roughness: 0.58 });
		var lime = material(0xc6ff3d, { metalness: 0.22, roughness: 0.42 });
		var orange = material(0xff6b35, { metalness: 0.25, roughness: 0.5 });

		part(group, cyl(0.055, 0.055, 3.7, 14), dark, [0, 0, 0], [0, 0, Math.PI / 2]);
		[-1, 1].forEach(function (side) {
			part(group, cyl(0.1, 0.1, 0.42, 12), steel, [side * 1.55, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.49, 0.49, 0.1, 24), steel, [side * 1.74, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.42, 0.42, 0.1, 24), lime, [side * 1.85, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.33, 0.33, 0.1, 18), dark, [side * 1.96, 0, 0], [0, 0, Math.PI / 2]);
			part(group, cyl(0.13, 0.13, 0.08, 12), orange, [side * 2.03, 0, 0], [0, 0, Math.PI / 2]);
		});

		return group;
	}

	function buildKettlebell() {
		var group = new T.Group();
		var dark = material(0x1b2126, { metalness: 0.45, roughness: 0.55 });
		var steel = material(0x9aa4aa, { metalness: 0.8, roughness: 0.3 });
		var lime = material(0xc6ff3d, { metalness: 0.25, roughness: 0.42 });

		var body = part(group, new T.SphereGeometry(0.56, 12, 10), dark, [0, -0.08, 0]);
		body.scale.set(1, 1.08, 1);
		part(group, cyl(0.4, 0.4, 0.12, 16), dark, [0, -0.64, 0]);
		part(group, new T.TorusGeometry(0.56, 0.035, 6, 30), lime, [0, -0.16, 0], [Math.PI / 2, 0, 0]);
		part(group, new T.TorusGeometry(0.31, 0.082, 8, 22, Math.PI), steel, [0, 0.4, 0]);
		part(group, cyl(0.082, 0.082, 0.3, 8), steel, [-0.31, 0.27, 0]);
		part(group, cyl(0.082, 0.082, 0.3, 8), steel, [0.31, 0.27, 0]);

		return group;
	}

	function buildTreadmill() {
		var group = new T.Group();
		var dark = material(0x1a2025, { metalness: 0.35, roughness: 0.62 });
		var steel = material(0x9aa4aa, { metalness: 0.78, roughness: 0.3 });
		var rubber = material(0x0d1012, { metalness: 0.1, roughness: 0.92 });
		var lime = material(0xc6ff3d, { metalness: 0.2, roughness: 0.45 });

		part(group, box(1.24, 0.16, 2.7), dark, [0, 0.14, 0]);
		part(group, box(1.02, 0.07, 2.38), rubber, [0, 0.24, 0]);
		part(group, box(1.3, 0.08, 2.76), steel, [0, 0.04, 0]);
		part(group, box(0.2, 0.16, 2.7), steel, [-0.6, 0.16, 0]);
		part(group, box(0.2, 0.16, 2.7), steel, [0.6, 0.16, 0]);
		part(group, cyl(0.08, 0.08, 1.08, 12), steel, [0, 0.24, 1.32], [0, 0, Math.PI / 2]);
		part(group, box(0.055, 0.025, 2.3), lime, [-0.49, 0.29, 0]);
		part(group, box(0.055, 0.025, 2.3), lime, [0.49, 0.29, 0]);

		[-1, 1].forEach(function (side) {
			part(group, box(0.12, 1.34, 0.12), steel, [side * 0.52, 0.82, -1.16]);
			part(group, box(0.1, 0.1, 0.92), steel, [side * 0.62, 1.26, -0.72]);
		});
		part(group, box(1.24, 0.42, 0.12), dark, [0, 1.52, -1.16], [-0.2, 0, 0]);
		part(group, box(0.56, 0.24, 0.04), lime, [0, 1.53, -1.08], [-0.2, 0, 0]);

		return group;
	}

	function buildBall() {
		var group = new T.Group();
		var dark = material(0x171c20, { metalness: 0.35, roughness: 0.62 });
		var lime = material(0xc6ff3d, { metalness: 0.2, roughness: 0.4 });

		var core = part(group, new T.IcosahedronGeometry(0.8, 1), dark, [0, 0, 0]);
		core.rotation.set(0.3, 0.5, 0.1);

		var wire = new T.Mesh(
			new T.IcosahedronGeometry(0.812, 1),
			new T.MeshBasicMaterial({ color: 0xc6ff3d, wireframe: true, transparent: true, opacity: 0.55 })
		);
		wire.rotation.copy(core.rotation);
		group.add(wire);

		part(group, new T.TorusGeometry(0.8, 0.022, 6, 40), lime, [0, 0, 0], [Math.PI / 2, 0, 0]);
		part(group, new T.TorusGeometry(0.8, 0.022, 6, 40), lime, [0, 0, 0], [0, 0, Math.PI / 2]);

		return group;
	}

	function buildBench() {
		var group = new T.Group();
		var dark = material(0x171c20, { metalness: 0.35, roughness: 0.65 });
		var steel = material(0x9aa4aa, { metalness: 0.82, roughness: 0.3 });
		var pad = material(0x252c31, { metalness: 0.15, roughness: 0.82 });
		var lime = material(0xc6ff3d, { metalness: 0.2, roughness: 0.45 });

		part(group, box(0.78, 0.15, 0.52), pad, [0, 0.62, 0.42]);
		part(group, box(0.92, 0.15, 0.46), pad, [0, 0.86, -0.44], [-0.55, 0, 0]);
		part(group, box(0.66, 0.05, 0.5), lime, [0, 0.54, 0.42]);

		[-1, 1].forEach(function (side) {
			part(group, box(0.1, 0.62, 0.1), steel, [side * 0.34, 0.3, 0.36]);
			part(group, box(0.1, 0.94, 0.1), steel, [side * 0.34, 0.42, -0.42]);
			part(group, box(0.12, 0.08, 0.94), dark, [side * 0.34, 0.03, 0]);
		});
		part(group, box(0.78, 0.08, 0.1), steel, [0, 0.2, 0.36]);
		part(group, box(0.78, 0.08, 0.1), steel, [0, 0.2, -0.42]);

		return group;
	}

	function buildRack() {
		var group = new T.Group();
		var dark = material(0x171c20, { metalness: 0.45, roughness: 0.55 });
		var steel = material(0x9aa4aa, { metalness: 0.82, roughness: 0.28 });
		var lime = material(0xc6ff3d, { metalness: 0.22, roughness: 0.42 });
		var orange = material(0xff6b35, { metalness: 0.25, roughness: 0.5 });

		[-1, 1].forEach(function (side) {
			part(group, box(0.12, 2.4, 0.12), steel, [side * 0.62, 1.2, -0.38]);
			part(group, box(0.12, 2.4, 0.12), steel, [side * 0.62, 1.2, 0.38]);
			part(group, box(0.12, 0.12, 0.88), dark, [side * 0.62, 0.06, 0]);
			part(group, box(0.12, 0.12, 0.88), dark, [side * 0.62, 2.34, 0]);
			part(group, box(0.16, 0.1, 0.16), lime, [side * 0.62, 1.05, 0.4]);
			part(group, box(0.16, 0.1, 0.16), lime, [side * 0.62, 1.05, -0.4]);
		});
		part(group, box(1.36, 0.1, 0.1), steel, [0, 1.2, -0.38]);
		part(group, box(1.36, 0.1, 0.1), steel, [0, 1.2, 0.38]);
		part(group, cyl(0.045, 0.045, 1.4, 12), orange, [0, 2.28, -0.38], [0, 0, Math.PI / 2]);
		part(group, cyl(0.045, 0.045, 3.4, 12), dark, [0, 1.28, 0.38], [0, 0, Math.PI / 2]);
		part(group, cyl(0.42, 0.42, 0.09, 20), lime, [-1.35, 1.28, 0.38], [0, 0, Math.PI / 2]);
		part(group, cyl(0.42, 0.42, 0.09, 20), lime, [1.35, 1.28, 0.38], [0, 0, Math.PI / 2]);

		return group;
	}

	function buildRower() {
		var group = new T.Group();
		var dark = material(0x171c20, { metalness: 0.4, roughness: 0.6 });
		var steel = material(0x9aa4aa, { metalness: 0.78, roughness: 0.3 });
		var lime = material(0xc6ff3d, { metalness: 0.22, roughness: 0.42 });
		var orange = material(0xff6b35, { metalness: 0.22, roughness: 0.45 });

		part(group, box(0.24, 0.14, 2.9), steel, [0, 0.26, 0]);
		part(group, box(0.16, 0.05, 2.7), dark, [0, 0.35, 0]);
		part(group, box(0.5, 0.1, 0.34), dark, [0, 0.46, 0.26]);
		part(group, box(0.54, 0.05, 0.38), lime, [0, 0.52, 0.26]);
		part(group, box(0.94, 0.11, 0.22), dark, [0, 0.06, -1.2]);
		part(group, box(0.72, 0.11, 0.2), dark, [0, 0.06, 1.22]);
		part(group, cyl(0.5, 0.5, 0.2, 18), dark, [0, 0.56, -1.22], [0, 0, Math.PI / 2]);
		part(group, cyl(0.32, 0.32, 0.22, 16), orange, [0, 0.56, -1.22], [0, 0, Math.PI / 2]);
		part(group, box(0.035, 0.035, 0.62), steel, [0, 0.72, -0.7]);
		part(group, cyl(0.03, 0.03, 0.5, 8), dark, [0, 0.8, -0.36], [0, 0, Math.PI / 2]);

		return group;
	}

	function buildModel(name) {
		switch (name) {
			case 'barbell':
				return buildBarbell();
			case 'kettlebell':
				return buildKettlebell();
			case 'treadmill':
				return buildTreadmill();
			case 'ball':
				return buildBall();
			case 'bench':
				return buildBench();
			case 'rack':
				return buildRack();
			case 'rower':
				return buildRower();
			case 'dumbbell':
			default:
				return buildDumbbell();
		}
	}

	/* -------------------------------------------------------------- lighting */
	function addLights(scene) {
		scene.add(new T.AmbientLight(0xffffff, 0.52));
		scene.add(new T.HemisphereLight(0xc6ff3d, 0x0b0d0f, 0.42));

		var key = new T.DirectionalLight(0xffffff, 1.15);
		key.position.set(4, 6, 7);
		scene.add(key);

		var lime = new T.DirectionalLight(0xc6ff3d, 0.85);
		lime.position.set(-6, 3, 4);
		scene.add(lime);

		var orange = new T.DirectionalLight(0xff6b35, 0.5);
		orange.position.set(3, -1, -6);
		scene.add(orange);

		var rim = new T.PointLight(0xe8ffe0, 0.55, 30);
		rim.position.set(0, 4, -3);
		scene.add(rim);
	}

	function addParticles(scene) {
		var positions = [];
		var colors = [];
		var lime = new T.Color(0xc6ff3d);
		var orange = new T.Color(0xff6b35);

		for (var i = 0; i < 110; i += 1) {
			var radius = 2.6 + Math.random() * 2.4;
			var theta = Math.random() * Math.PI * 2;
			var phi = Math.acos(2 * Math.random() - 1);
			positions.push(
				radius * Math.sin(phi) * Math.cos(theta),
				radius * Math.cos(phi) * 0.7,
				radius * Math.sin(phi) * Math.sin(theta)
			);
			var c = Math.random() > 0.78 ? orange : lime;
			colors.push(c.r, c.g, c.b);
		}

		var geometry = new T.BufferGeometry();
		geometry.setAttribute('position', new T.Float32BufferAttribute(positions, 3));
		geometry.setAttribute('color', new T.Float32BufferAttribute(colors, 3));

		var points = new T.Points(
			geometry,
			new T.PointsMaterial({
				size: 0.045,
				vertexColors: true,
				transparent: true,
				opacity: 0.75,
				depthWrite: false,
				sizeAttenuation: true
			})
		);
		scene.add(points);
		return points;
	}

	/* ---------------------------------------------------------------- viewer */
	function createViewer(canvas, options) {
		var opts = options || {};
		var renderer;

		try {
			renderer = new T.WebGLRenderer({
				canvas: canvas,
				antialias: true,
				alpha: true,
				powerPreference: 'high-performance'
			});
		} catch (e) {
			return null;
		}

		renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
		renderer.setClearColor(0x000000, 0);
		if ('outputEncoding' in renderer && T.sRGBEncoding) {
			renderer.outputEncoding = T.sRGBEncoding;
		}

		var scene = new T.Scene();
		var camera = new T.PerspectiveCamera(38, 1, 0.1, 120);
		camera.position.set(0, 0.2, opts.cameraZ || 7.2);
		camera.lookAt(0, 0, 0);

		var root = new T.Group();
		scene.add(root);
		addLights(scene);

		var particles = opts.particles ? addParticles(scene) : null;

		var shadowMaterial = new T.MeshBasicMaterial({
			map: shadowMap(),
			transparent: true,
			opacity: 0.9,
			depthWrite: false
		});
		var shadow = new T.Mesh(new T.PlaneGeometry(4.6, 4.6), shadowMaterial);
		shadow.rotation.x = -Math.PI / 2;
		shadow.position.y = -1.62;
		scene.add(shadow);

		var viewer = {
			canvas: canvas,
			renderer: renderer,
			scene: scene,
			camera: camera,
			root: root,
			shadow: shadow,
			particles: particles,
			model: null,
			active: false,
			running: false,
			raf: null,
			lastTime: 0,
			enter: 0,
			dragging: false,
			lastX: 0,
			lastY: 0,
			interactive: !!opts.interactive,
			autoRotate: opts.autoRotate !== false,
			speed: opts.speed === undefined ? 0.38 : opts.speed,
			fit: opts.fit || 3.15,
			hero: !!opts.hero,
			onFirstRender: opts.onFirstRender || null
		};

		root.rotation.set(0.16, -0.55, 0);

		function resize() {
			var width = canvas.clientWidth || canvas.parentElement.clientWidth || 320;
			var height = canvas.clientHeight || canvas.parentElement.clientHeight || 320;
			if (!width || !height) {
				return;
			}

			renderer.setSize(width, height, false);
			camera.aspect = width / height;
			camera.updateProjectionMatrix();

			if (viewer.hero) {
				var narrow = width < 860;
				root.position.x = narrow ? 0 : Math.min(2.05, 0.6 + width * 0.0012);
				root.position.y = narrow ? 0.35 : 0.1;
			}

			if (!viewer.running && viewer.model) {
				renderer.render(scene, camera);
			}
		}

		viewer.resize = resize;

		viewer.setModel = function (name) {
			if (viewer.model) {
				root.remove(viewer.model);
				disposeGroup(viewer.model);
				viewer.model = null;
			}

			var model = buildModel(name);
			var box3 = new T.Box3().setFromObject(model);
			var size = box3.getSize(new T.Vector3());
			var center = box3.getCenter(new T.Vector3());
			var maxDim = Math.max(size.x, size.y, size.z) || 1;
			var scale = viewer.fit / maxDim;

			model.position.sub(center);
			model.scale.setScalar(scale);
			model.userData.baseScale = scale;
			root.add(model);
			viewer.model = model;
			viewer.enter = 0;
			viewer.enterScale = 0.84;

			var shadowScale = clamp((Math.max(size.x, size.z) * scale) / 3.6, 0.55, 1.45);
			shadow.scale.setScalar(shadowScale);
			shadow.position.y = -((size.y * scale) / 2) - 0.05;

			renderer.render(scene, camera);
			if (viewer.onFirstRender) {
				viewer.onFirstRender();
			}
		};

		viewer.start = function () {
			if (viewer.running || doc.hidden) {
				return;
			}
			viewer.running = true;
			viewer.lastTime = 0;

			function frame(time) {
				if (!viewer.running || doc.hidden) {
					viewer.running = false;
					viewer.raf = null;
					return;
				}

				var delta = viewer.lastTime ? clamp((time - viewer.lastTime) / 1000, 0, 0.05) : 0.016;
				viewer.lastTime = time;

				viewer.enter = Math.min(1, viewer.enter + delta * 3.2);
				var eased = 1 - Math.pow(1 - viewer.enter, 3);

				if (viewer.model) {
					var baseScale = viewer.model.userData.baseScale || 1;
					viewer.model.scale.setScalar(baseScale * (0.84 + 0.16 * eased));
				}

				if (viewer.autoRotate && !reduceMotion && !viewer.dragging) {
					root.rotation.y += delta * viewer.speed;
				}

				if (viewer.particles && !reduceMotion) {
					viewer.particles.rotation.y += delta * 0.035;
					viewer.particles.rotation.x = Math.sin(time * 0.0002) * 0.05;
				}

				if (viewer.decor && !reduceMotion) {
					viewer.decor.rotation.z += delta * 0.08;
				}

				viewer.shadow.material.opacity = 0.9 * eased;

				renderer.render(scene, camera);
				viewer.raf = window.requestAnimationFrame(frame);
			}

			viewer.raf = window.requestAnimationFrame(frame);
		};

		viewer.stop = function () {
			viewer.running = false;
			if (viewer.raf) {
				window.cancelAnimationFrame(viewer.raf);
				viewer.raf = null;
			}
		};

		viewer.setActive = function (active) {
			viewer.active = active;
			if (active) {
				viewer.start();
			} else {
				viewer.stop();
			}
		};

		if (viewer.interactive) {
			canvas.tabIndex = 0;
			canvas.style.touchAction = 'none';

			canvas.addEventListener('pointerdown', function (event) {
				viewer.dragging = true;
				viewer.lastX = event.clientX;
				viewer.lastY = event.clientY;
				if (canvas.setPointerCapture) {
					canvas.setPointerCapture(event.pointerId);
				}
			});

			canvas.addEventListener('pointermove', function (event) {
				if (!viewer.dragging) {
					return;
				}
				var dx = event.clientX - viewer.lastX;
				var dy = event.clientY - viewer.lastY;
				viewer.lastX = event.clientX;
				viewer.lastY = event.clientY;
				root.rotation.y += dx * 0.009;
				root.rotation.x = clamp(root.rotation.x + dy * 0.007, -0.55, 0.9);
			});

			function endDrag(event) {
				viewer.dragging = false;
				if (event && canvas.releasePointerCapture && event.pointerId !== undefined) {
					try {
						canvas.releasePointerCapture(event.pointerId);
					} catch (e) {}
				}
			}

			canvas.addEventListener('pointerup', endDrag);
			canvas.addEventListener('pointercancel', endDrag);
			canvas.addEventListener('pointerleave', function () {
				viewer.dragging = false;
			});

			canvas.addEventListener(
				'wheel',
				function (event) {
					event.preventDefault();
					camera.position.z = clamp(camera.position.z + event.deltaY * 0.0032, 5.1, 11);
					camera.lookAt(0, 0, 0);
					if (!viewer.running) {
						renderer.render(scene, camera);
					}
				},
				{ passive: false }
			);

			canvas.addEventListener('keydown', function (event) {
				var step = 0.16;
				if (event.key === 'ArrowLeft') {
					root.rotation.y -= step;
				} else if (event.key === 'ArrowRight') {
					root.rotation.y += step;
				} else if (event.key === 'ArrowUp') {
					root.rotation.x = clamp(root.rotation.x - step, -0.55, 0.9);
				} else if (event.key === 'ArrowDown') {
					root.rotation.x = clamp(root.rotation.x + step, -0.55, 0.9);
				} else if (event.key === '+' || event.key === '=') {
					camera.position.z = clamp(camera.position.z - 0.4, 5.1, 11);
					camera.lookAt(0, 0, 0);
				} else if (event.key === '-') {
					camera.position.z = clamp(camera.position.z + 0.4, 5.1, 11);
					camera.lookAt(0, 0, 0);
				} else {
					return;
				}
				event.preventDefault();
				if (!viewer.running) {
					renderer.render(scene, camera);
				}
			});
		}

		if ('ResizeObserver' in window) {
			var observer = new ResizeObserver(resize);
			observer.observe(canvas.parentElement || canvas);
		} else {
			window.addEventListener('resize', resize);
		}

		resize();
		viewers.push(viewer);

		return viewer;
	}

	/* Watch a viewer and pause it while it is outside the viewport. */
	function watchViewer(viewer, canvas) {
		viewer.active = true;

		if (!('IntersectionObserver' in window)) {
			viewer.start();
			return;
		}

		var observer = new IntersectionObserver(
			function (entries) {
				entries.forEach(function (entry) {
					viewer.setActive(entry.isIntersecting);
				});
			},
			{ rootMargin: '140px 0px', threshold: 0.02 }
		);

		observer.observe(canvas);
	}

	/* ---------------------------------------------------------------- pieces */
	function initHero() {
		var canvas = doc.querySelector('[data-hero-canvas]');
		if (!canvas) {
			return;
		}

		var viewer = createViewer(canvas, {
			interactive: false,
			autoRotate: true,
			speed: 0.24,
			fit: 4.1,
			particles: true,
			hero: true,
			cameraZ: 7.8
		});

		if (!viewer) {
			return;
		}

		viewer.setModel('barbell');
		var ring = new T.Mesh(
			new T.TorusGeometry(2.55, 0.012, 5, 90),
			new T.MeshBasicMaterial({ color: 0xc6ff3d, transparent: true, opacity: 0.18 })
		);
		ring.rotation.set(Math.PI / 2.15, 0, 0.4);
		viewer.scene.add(ring);
		viewer.decor = ring;

		watchViewer(viewer, canvas);
	}

	function initShowcase() {
		var showcase = doc.querySelector('[data-3d]');
		if (!showcase) {
			return;
		}

		var canvas = showcase.querySelector('[data-3d-canvas]');
		var tabs = Array.prototype.slice.call(showcase.querySelectorAll('[data-3d-item]'));
		if (!canvas || !tabs.length) {
			return;
		}

		var nameNode = showcase.querySelector('[data-3d-name]');
		var descNode = showcase.querySelector('[data-3d-desc]');
		var specsNode = showcase.querySelector('[data-3d-specs]');

		var viewer = createViewer(canvas, {
			interactive: true,
			autoRotate: true,
			speed: 0.42,
			fit: 3.1
		});

		if (!viewer) {
			return;
		}

		function activate(tab) {
			tabs.forEach(function (item) {
				var active = item === tab;
				item.classList.toggle('is-active', active);
				item.setAttribute('aria-selected', active ? 'true' : 'false');
				item.tabIndex = active ? 0 : -1;
			});

			viewer.setModel(tab.getAttribute('data-model') || 'dumbbell');
			if (nameNode) {
				nameNode.textContent = tab.getAttribute('data-name') || '';
			}
			if (descNode) {
				descNode.textContent = tab.getAttribute('data-desc') || '';
			}
			if (specsNode) {
				specsNode.textContent = tab.getAttribute('data-specs') || '';
			}
		}

		tabs.forEach(function (tab, index) {
			tab.tabIndex = tab.classList.contains('is-active') ? 0 : -1;
			tab.addEventListener('click', function () {
				activate(tab);
			});
			tab.addEventListener('keydown', function (event) {
				var next = null;
				if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
					next = tabs[(index + 1) % tabs.length];
				} else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
					next = tabs[(index - 1 + tabs.length) % tabs.length];
				} else if (event.key === 'Home') {
					next = tabs[0];
				} else if (event.key === 'End') {
					next = tabs[tabs.length - 1];
				}
				if (next) {
					event.preventDefault();
					activate(next);
					next.focus();
				}
			});
		});

		var initial = tabs.filter(function (tab) {
			return tab.classList.contains('is-active');
		})[0] || tabs[0];

		activate(initial);
		watchViewer(viewer, canvas);
	}

	function initSingleEquipment() {
		var canvases = Array.prototype.slice.call(doc.querySelectorAll('[data-equipment-canvas]'));
		canvases.forEach(function (canvas) {
			if (canvas.closest('[data-3d]') || canvas.closest('.sn-equip-card__stage')) {
				return;
			}
			var viewer = createViewer(canvas, {
				interactive: true,
				autoRotate: true,
				speed: 0.36,
				fit: 3.1
			});
			if (!viewer) {
				return;
			}
			viewer.setModel(canvas.getAttribute('data-model') || 'dumbbell');
			var stage = canvas.closest('.sn-3d-stage');
			if (stage) {
				stage.classList.add('is-3d');
			}
			watchViewer(viewer, canvas);
		});
	}

	function initEquipmentCards() {
		if (window.innerWidth < 900) {
			return;
		}

		var canvases = Array.prototype.slice.call(doc.querySelectorAll('.sn-equip-card__stage [data-equipment-canvas]')).slice(0, 6);
		if (!canvases.length) {
			return;
		}

		function createCardViewer(canvas) {
			canvas.style.pointerEvents = 'none';
			var viewer = createViewer(canvas, {
				interactive: false,
				autoRotate: true,
				speed: 0.5,
				fit: 3.2
			});
			if (!viewer) {
				return null;
			}
			viewer.setModel(canvas.getAttribute('data-model') || 'dumbbell');
			var stage = canvas.closest('.sn-equip-card__stage');
			if (stage) {
				stage.classList.add('is-3d');
			}
			return viewer;
		}

		if (!('IntersectionObserver' in window)) {
			canvases.forEach(function (canvas) {
				var viewer = createCardViewer(canvas);
				if (viewer) {
					viewer.setActive(true);
				}
			});
			return;
		}

		var observer = new IntersectionObserver(
			function (entries) {
				entries.forEach(function (entry) {
					var canvas = entry.target;
					if (entry.isIntersecting) {
						if (!canvas.snViewer) {
							canvas.snViewer = createCardViewer(canvas);
						}
						if (canvas.snViewer) {
							canvas.snViewer.setActive(!doc.hidden);
						}
					} else if (canvas.snViewer) {
						canvas.snViewer.setActive(false);
					}
				});
			},
			{ rootMargin: '250px 0px', threshold: 0.01 }
		);

		canvases.forEach(function (canvas) {
			observer.observe(canvas);
		});
	}

	/* ------------------------------------------------------------ visibility */
	doc.addEventListener('visibilitychange', function () {
		viewers.forEach(function (viewer) {
			if (doc.hidden) {
				viewer.stop();
			} else if (viewer.active) {
				viewer.start();
			}
		});
	});

	/* ------------------------------------------------------------------ boot */
	function boot() {
		initHero();
		initShowcase();
		initSingleEquipment();
		initEquipmentCards();
	}

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
