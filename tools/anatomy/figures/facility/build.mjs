// Spor Nation ? Epic: a roof-cut sports complex with four bookable halls.
// Built with the Anatomy isometric kit. Run: node build.mjs [--light]
import { writeFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { k, G, A, environment, recorder, SKIN } from "../lib.mjs";

const HERE = dirname(fileURLToPath(import.meta.url));
const THEME = process.argv.includes("--light") ? "light" : "dark";
const W = 900;
const H = 700;

const SITE = { x: -180, y: -95, w: 360, d: 190, r: 5 };
const FORE = { x: -180, y: 95, w: 360, d: 56, r: 3 };
const FLOOR_H = 12;
const WALL_H = 104;
// Exactly the four sn_hall records in the site's database.
const HALLS = {
  "merkez-basketbol-salonu": {
    x: -176, y: -91, w: 156, d: 86, name: "Merkez Basketbol Salonu",
    sport: "Basketbol", court: "Kort 1", capacity: 24, size: "28 × 15 m", price: "1.200 ₺", referee: true,
    features: ["Profesyonel parke", "Elektronik skorboard", "Soyunma odası", "Hakem hizmeti"],
  },
  "cok-amacli-salon-a": {
    x: -176, y: 5, w: 156, d: 86, name: "Çok Amaçlı Salon A",
    sport: "Voleybol / Futsal", court: "Salon A", capacity: 18, size: "24 × 12 m", price: "900 ₺", referee: true,
    features: ["Dönüştürülebilir zemin", "File ve direk seti", "Ses sistemi", "Hakem hizmeti"],
  },
  "kuzey-basketbol-salonu": {
    x: 20, y: -91, w: 156, d: 86, name: "Kuzey Basketbol Salonu",
    sport: "Basketbol", court: "Kort 2", capacity: 20, size: "28 × 15 m", price: "1.100 ₺", referee: true,
    features: ["Profesyonel parke", "Elektronik skorboard", "Soyunma odası", "Hakem hizmeti"],
  },
  "antrenman-studyosu": {
    x: 20, y: 5, w: 156, d: 86, name: "Antrenman Stüdyosu",
    sport: "Fonksiyonel Antrenman", court: "Stüdyo", capacity: 12, size: "12 × 8 m", price: "600 ₺", referee: false,
    features: ["Aynalı duvar", "Fonksiyonel ekipman", "Ses sistemi", "Klima"],
  },
};

const e = environment(W, H, [
  ...k.boxCorners(SITE, -18, 0),
  ...k.boxCorners(FORE, 0, 2),
  [0, 0, WALL_H + 8],
  [-180, -95, WALL_H],
  [180, 95, WALL_H],
]);
const { P, at, S, L, D, byDepth } = e;
const { R: rec, put, layers, layer } = recorder(P);

const slab = (plan, z, h, tone = "mid", extra = "") =>
  S(k.slabOf(plan, z, h, P, 4, 0.5), { tone }) + extra;
const line = (d, tone = "lo") => L(d, { tone });
const dots = (pts, tone = "mid", size = 0.5, z = FLOOR_H) =>
  D(pts.map((p) => at(p.length === 2 ? [p[0], p[1], z] : p)), { tone, size });

/* ---------------------------------------------------------------- site */
layer("site");
put("site.shadow", [0, 0, -18], `<path class="iso-halo" d="${k.haloOf(SITE, -18, 18, P)}"/>`, [], -10);
for (const [x, y] of byDepth(k.corners(SITE, 26))) {
  put(`site.foot.${x}.${y}`, [x, y, -12],
    S(k.cylinder(x, y, 6, -18, 3, P, 20), { tone: "lo" }) +
    S(k.cylinder(x, y, 4.6, -15, 15, P, 20), { tone: "mid" }),
    [A.cylinder(x, y, 4.6, -18, 15)]);
}
put("site.floor", [0, 0, 0],
  slab(SITE, -FLOOR_H, FLOOR_H, "mid",
    line(k.planOutline(k.insetPlan(SITE, 8), 0, P), "lo") +
    line(k.sideSeam(SITE, -6, P, 4), "faint")),
  [A.slab(SITE, -FLOOR_H, FLOOR_H)]);
put("site.forecourt", [0, 123, 1],
  slab(FORE, -4, 4, "lo", line(k.planOutline(k.insetPlan(FORE, 5), 0, P), "faint")),
  [A.slab(FORE, -4, 4)]);

// Parking bays: painted lines on the forecourt, wheel stops and a sign.
for (let x = -168; x <= 168; x += 42) {
  put(`site.bay.${x}`, [x, 118, 0.4],
    line(k.lineOnTop([x, 95], [x, 151], 0.4, P), "lo") +
    slab({ x: x - 9, y: 138, w: 18, d: 4, r: 1 }, 0.4, 1.2, "mid"),
    []);
}
// Forecourt detail: numbered bays, direction arrows, bollards, a bike rack
// and two planters. Each is a real object that belongs outside a gym.
let bayNo = 1;
for (let x = -168; x <= 168; x += 42) {
  put(`site.bayno.${x}`, [x, 112, 0.5],
    k.faceTextSvg(k.topMatrix([x, 112], 0.5, P, "x"), String(bayNo++).padStart(2, "0"), { size: 3.4, tone: "lo", anchor: "middle" }) +
    line(k.pathOf([at([x, 122, 0.5]), at([x - 3, 127, 0.5])]), "lo") +
    line(k.pathOf([at([x, 122, 0.5]), at([x + 3, 127, 0.5])]), "lo"), []);
}
for (const bx of [-180, -96, 96, 180]) {
  put(`site.bollard.${bx}`, [bx, 148, 16],
    S(k.cylinder(bx, 148, 2.6, 0, 26, P, 20), { tone: "mid" }) +
    S(k.cylinder(bx, 148, 3.4, 24, 3, P, 20), { tone: "hi" }) +
    L(k.ring(bx, 148, 1.8, 27.2, P, 16), { tone: "lit" }) +
    S(k.cylinder(bx, 148, 5, 0, 2, P, 20), { tone: "lo" }),
    [A.cylinder(bx, 148, 2.6, 0, 26)]);
}
for (const rx of [-54, -36]) {
  put(`site.bikerack.${rx}`, [rx, 146, 14],
    S(G.disc(0, 64, 2.2, G.frameAlong([rx, 140, 6], [0, 0, 1]), P, { steps: 20 }), { tone: "lo" }) +
    [rx - 8, rx + 8].map((px) => S(k.cylinder(px, 146, 2.2, 0, 26, P, 18), { tone: "mid" })).join("") +
    S(G.disc(0, 16, 2.2, G.frameAlong([rx - 8, 146, 26], [1, 0, 0]), P, { steps: 18 }), { tone: "hi" }),
    []);
}
for (const px of [-140, 140]) {
  put(`site.planter.${px}`, [px, 146, 12],
    slab({ x: px - 16, y: 138, w: 32, d: 16, r: 3 }, 0, 12, "mid") +
    line(k.planOutline(k.insetPlan({ x: px - 16, y: 138, w: 32, d: 16, r: 3 }, 3), 12, P), "faint") +
    [-8, 0, 8].map((dx) => S(G.sphereOf([px + dx, 146, 18 + Math.abs(dx) * 0.2], 7 - Math.abs(dx) * 0.15, P, { steps: 24 }), { tone: "lo" })).join(""),
    [A.slab({ x: px - 16, y: 138, w: 32, d: 16, r: 3 }, 0, 12)]);
}
put("site.curb", [0, 95, 2],
  slab({ x: -180, y: 93, w: 360, d: 3, r: 1 }, 0, 4, "hi") +
  Array.from({ length: 24 }, (_, i) => line(k.lineOnTop([-174 + i * 15, 94.5], [-169 + i * 15, 94.5], 4.1, P), "lo")).join(""), []);

put("site.sign", [0, 138, 24],
  S(k.cylinder(0, 138, 2.2, 0, 24, P, 20), { tone: "mid" }) +
  slab({ x: -34, y: 135, w: 68, d: 18, r: 3 }, 24, 3, "hi",
    line(k.planOutline(k.insetPlan({ x: -34, y: 135, w: 68, d: 18, r: 3 }, 2), 27, P), "faint")) +
  k.faceTextSvg(k.topMatrix([0, 144], 27.4, P, "x"), "SPOR NATION", { size: 5, tone: "lit", anchor: "middle" }),
  [A.cylinder(0, 138, 2.2, 0, 24)]);

/* ------------------------------------------------- exterior environment */
layer("site");
// Paved approach walks with real joint lines, rooted on the forecourt edges.
for (const wx of [-150, 150]) {
  const walk = { x: wx - 12, y: 151, w: 24, d: 34, r: 2 };
  put(`site.walk.${wx}`, [wx, 168, 1],
    S(k.slabOf(walk, -2, 2, P, 4, 0.5), { tone: "lo" }) +
    Array.from({ length: 5 }, (_, i) => line(k.lineOnTop([wx - 10, 153 + i * 6], [wx + 10, 153 + i * 6], 0.2, P), "faint")).join("") +
    line(k.planOutline(k.insetPlan(walk, 2), 0.2, P), "lo"), []);
}
// Landscaped beds: kerb, soil, hedges, shrubs and small trees.
for (const gx of [-118, -62, 62, 118]) {
  const bed = { x: gx - 20, y: 100, w: 40, d: 10, r: 3 };
  put(`site.bed.${gx}`, [gx, 105, 4],
    S(k.slabOf(bed, 0, 5, P, 5, 0.6), { tone: "mid" }) +
    line(k.planOutline(k.insetPlan(bed, 2), 5, P), "lo") +
    [-13, 0, 13].map((dx) => S(G.sphereOf([gx + dx, 105, 9], 5.5, P, { steps: 24 }), { tone: "lo" })).join("") +
    [-6, 6].map((dx) => S(G.sphereOf([gx + dx, 103, 12], 3.4, P, { steps: 20 }), { tone: "lo" })).join(""),
    [A.slab(bed, 0, 5)]);
}
for (const tx of [-168, -108, 108, 168]) {
  put(`site.tree.${tx}`, [tx, 138, 30],
    S(k.cylinder(tx, 138, 2, 2, 32, P, 18), { tone: "mid" }) +
    S(G.sphereOf([tx, 138, 40], 12, P, { steps: 40 }), { tone: "mid" }) +
    S(G.sphereOf([tx - 6, 134, 36], 8, P, { steps: 32 }), { tone: "mid" }) +
    S(G.sphereOf([tx + 6, 142, 36], 8, P, { steps: 32 }), { tone: "mid" }) +
    S(k.cylinder(tx, 138, 6, 0, 2, P, 20), { tone: "mid", flat: true }),
    [A.cylinder(tx, 138, 2, 2, 32)]);
}
// Perimeter fence: posts, two rails and an entrance gap in the middle.
for (let fx = -178; fx <= 178; fx += 22) {
  if (Math.abs(fx) < 26) continue;
  put(`site.fence.${fx}`, [fx, 152, 14],
    S(k.cylinder(fx, 152, 1.6, 0, 26, P, 14), { tone: "mid" }) +
    S(k.cylinder(fx, 152, 2.2, 26, 2, P, 14), { tone: "hi" }), []);
}
for (const fz of [10, 22]) {
  put(`site.fence.rail.${fz}`, [0, 152, fz],
    [-176, -26, 26, 176].map((a, i, arr) => i % 2 === 0 ?
      S(G.disc(0, arr[i + 1] - a, 0.8, G.frameAlong([a, 152, fz], [1, 0, 0]), P, { steps: 12 }), { tone: "lo" }) : "").join(""), []);
}
// Entrance canopy with two columns, a lit soffit and a name fascia.
put("site.canopy", [0, 88, 54],
  S(k.cylinder(-18, 86, 3, 0, 44, P, 24), { tone: "mid" }) +
  S(k.cylinder(18, 86, 3, 0, 44, P, 24), { tone: "mid" }) +
  S(k.slabOf({ x: -30, y: 72, w: 60, d: 26, r: 2 }, 44, 3, P, 4, 0.6), { tone: "hi" }) +
  line(k.planOutline(k.insetPlan({ x: -30, y: 72, w: 60, d: 26, r: 2 }, 3), 47, P), "lo") +
  k.faceTextSvg(k.topMatrix([0, 86], 47.2, P, "x"), "SPOR NATION", { size: 4.2, tone: "lit", anchor: "middle" }) +
  [-10, 10].map((lx) => S(k.cylinder(lx, 82, 2.4, 42, 2, P, 18), { tone: "hi" }) +
    D([at([lx, 82, 44])], "lit", 0.6)).join(""),
  []);

/* ------------------------------------------------------ surface finish */
layer("site");
// Gravel apron: a deterministic scatter of fine flecks, fading toward the road.
{
  const flecks = [];
  for (let gx = -176; gx <= 176; gx += 6) {
    for (let gy = 98; gy <= 148; gy += 6) {
      const seed = (gx * 31 + gy * 17) % 11;
      if (seed < 3) continue;
      const [sx, sy] = at([gx + (seed % 3), gy + (seed % 4), 0.3]);
      flecks.push([sx, sy, seed < 6 ? 0.5 : 0.25]);
    }
  }
  put("site.gravel", [0, 123, 0.3], k.dotsSvg(flecks, { size: 0.42, tone: "lo" }), []);
}
// Grass verge beyond the fence: short rooted blades, not a flat green plane.
{
  const blades = [];
  for (let gx = -178; gx <= 178; gx += 4) {
    const seed = Math.abs(gx * 7) % 5;
    const [x1, y1] = at([gx, 152, 0]);
    const [x2, y2] = at([gx + 1, 152 + seed, 0]);
    blades.push(k.pathOf([[x1, y1], [x2, y2]]));
  }
  put("site.grass", [0, 154, 0], L(blades.join(""), { tone: "faint" }), []);
}
// Road band with a kerb and a dashed centre line.
put("site.road", [0, 172, -2],
  S(k.slabOf({ x: -180, y: 158, w: 360, d: 30, r: 0 }, -4, 2, P, 3), { tone: "lo", crease: "none" }) +
  Array.from({ length: 15 }, (_, i) => line(k.lineOnTop([-170 + i * 24, 173], [-156 + i * 24, 173], -1.8, P), "faint")).join("") +
  line(k.lineOnTop([-180, 158], [180, 158], -1.8, P), "mid"), []);

/* ---------------------------------------------------------------- shell */
layer("shell");
// Back and left walls are full height; front and right are cut down so the
// interior stays visible. This is the cutaway that makes the building readable.
put("shell.back", [0, -92, WALL_H / 2],
  slab({ x: -180, y: -95, w: 360, d: 6, r: 1 }, 0, WALL_H, "mid",
    line(k.sideSeam({ x: -180, y: -95, w: 360, d: 6, r: 1 }, WALL_H / 2, P, 4), "faint")),
  [A.slab({ x: -180, y: -95, w: 360, d: 6, r: 1 }, 0, WALL_H)]);
put("shell.left", [-177, 0, WALL_H / 2],
  slab({ x: -180, y: -95, w: 6, d: 190, r: 1 }, 0, WALL_H, "mid"),
  [A.slab({ x: -180, y: -95, w: 6, d: 190, r: 1 }, 0, WALL_H)]);

// Wall fabric: panel joints, belt courses, vents and skirting. Without these
// the cut walls read as bare slabs at 4x.
{
  const backFace = { x: -180, y: -89, w: 360, d: 0.5, r: 0 };
  const leftFace = { x: -174, y: -95, w: 0.5, d: 190, r: 0 };
  const seams = [];
  for (let x = -150; x <= 150; x += 30) {
    seams.push(k.pathOf([at([x, -89, 8]), at([x, -89, 104])]));
  }
  for (const z of [38, 76]) {
    seams.push(k.pathOf([at([-180, -89, z]), at([180, -89, z])]));
  }
  const seamEnds = [];
  for (let x = -150; x <= 150; x += 30) seamEnds.push(at([x, -89, 104]));
  put("shell.wall.seams.back", [0, -89, 50], L(seams.join(""), { tone: "faint" }) +
    D(seamEnds, "faint", 0.4), []);
  const leftSeams = [];
  for (let y = -70; y <= 70; y += 30) {
    leftSeams.push(k.pathOf([at([-174, y, 8]), at([-174, y, 104])]));
  }
  for (const z of [38, 76]) {
    leftSeams.push(k.pathOf([at([-174, -95, z]), at([-174, 95, z])]));
  }
  const leftEnds = [];
  for (let y = -70; y <= 70; y += 30) leftEnds.push(at([-174, y, 104]));
  put("shell.wall.seams.left", [-174, 0, 50], L(leftSeams.join(""), { tone: "faint" }) +
    D(leftEnds, "faint", 0.4), []);

  // Skirting strips at the foot of each wall.
  put("shell.skirting.back", [0, -88, 6], slab({ x: -180, y: -89, w: 360, d: 2, r: 0 }, 0, 8, "lo"), []);
  put("shell.skirting.left", [-173, 0, 6], slab({ x: -174, y: -95, w: 2, d: 190, r: 0 }, 0, 8, "lo"), []);

  // Vent grilles with real slats, mounted above the courts.
  for (const vx of [-118, 118]) {
    const vp = { x: vx - 16, y: -88.6, w: 32, d: 1, r: 1 };
    put(`shell.vent.${vx}`, [vx, -88, 74],
      slab(vp, 66, 16, "mid") +
      Array.from({ length: 7 }, (_, i) => line(k.lineOnTop([vx - 14, -88.2], [vx + 14, -88.2], 68 + i * 2, P), "lo")).join("") +
      D([[vx - 14, -88, 82], [vx + 14, -88, 82]], "lo", 0.45), []);
  }

  // Wall-mounted signage: one plate per hall, with a lit centre mark.
  for (const [slug, text] of [
    ["merkez-basketbol-salonu", "KORT 1"],
    ["kuzey-basketbol-salonu", "KORT 2"],
    ["cok-amacli-salon-a", "SALON A"],
    ["antrenman-studyosu", "STUDYO"],
  ]) {
    const hx = HALLS[slug].x + HALLS[slug].w / 2;
    put(`shell.sign.${slug}`, [hx, -88, 88],
      slab({ x: hx - 26, y: -89, w: 52, d: 1.5, r: 1 }, 84, 14, "hi") +
      k.faceTextSvg(k.topMatrix([hx, -88], 85.6, P, "x"), text, { size: 4.5, tone: "lit", anchor: "middle" }) +
      D([[hx - 22, -88, 98], [hx + 22, -88, 98]], "lo", 0.45), []);
  }

  // Safety kit: extinguisher, first-aid box and an emergency light.
  put("shell.safety.extinguisher", [-168, -86, 42],
    S(k.cylinder(-168, -86, 4, 16, 26, P, 24), { tone: "red" }) +
    S(k.cylinder(-168, -86, 2, 42, 6, P, 20), { tone: "mid" }) +
    line(k.lineOnTop([-172, -86], [-164, -86], 30, P), "faint") +
    slab({ x: -172, y: -89, w: 8, d: 3, r: 1 }, 20, 4, "mid"), []);
  put("shell.safety.aid", [168, -88, 44],
    slab({ x: 160, y: -89, w: 16, d: 2, r: 1 }, 34, 20, "hi") +
    line(k.pathOf([at([168, -88.4, 34]), at([168, -88.4, 54])]), "red") +
    line(k.lineOnTop([160, -88.4], [176, -88.4], 44, P), "red") +
    D([[163, -88, 52], [173, -88, 52]], "lo", 0.4), []);
  for (const ex of [-60, 60]) {
    put(`shell.safety.light.${ex}`, [ex, -88, 94],
      slab({ x: ex - 7, y: -89, w: 14, d: 2, r: 1 }, 90, 6, "hi") +
      D([at([ex, -88, 93])], "lit", 0.7), []);
  }
}
for (const [name, plan] of [
  ["shell.front", { x: -180, y: 89, w: 360, d: 6, r: 1 }],
  ["shell.right", { x: 174, y: -95, w: 6, d: 190, r: 1 }],
]) {
  put(name, [plan.x + plan.w / 2, plan.y + plan.d / 2, 10],
    slab(plan, 0, 20, "lo"), [A.slab(plan, 0, 20)]);
}
// Ceiling services: a duct run, a cable tray with hangers and sprinkler heads.
put("shell.duct", [0, 0, WALL_H - 12],
  slab({ x: -170, y: -6, w: 340, d: 12, r: 2 }, WALL_H - 16, 8, "mid") +
  Array.from({ length: 17 }, (_, i) => line(k.lineOnTop([-166 + i * 20, -6], [-166 + i * 20, 6], WALL_H - 8, P), "faint")).join("") +
  [-140, -70, 0, 70, 140].map((dx) => S(k.cylinder(dx, 0, 1.4, WALL_H - 8, 6, P, 12), { tone: "lo" })).join(""), []);
put("shell.cabletray", [0, 22, WALL_H - 10],
  slab({ x: -170, y: 18, w: 340, d: 8, r: 1 }, WALL_H - 12, 3, "lo") +
  line(k.planOutline(k.insetPlan({ x: -170, y: 18, w: 340, d: 8, r: 1 }, 1.5), WALL_H - 9, P), "faint") +
  [-120, -40, 40, 120].map((dx) => S(k.cylinder(dx, 22, 1.2, WALL_H - 9, 7, P, 12), { tone: "mid" })).join(""), []);
for (const sx of [-132, -66, 0, 66, 132]) {
  put(`shell.sprinkler.${sx}`, [sx, 22, WALL_H - 18],
    S(k.cylinder(sx, 22, 1.2, WALL_H - 12, 6, P, 12), { tone: "mid" }) +
    S(G.disc(0, 3, 3.4, G.frameAlong([sx, 22, WALL_H - 18], [0, 0, 1]), P, { steps: 20 }), { tone: "hi" }) +
    D([at([sx, 22, WALL_H - 18])], "lit", 0.55), []);
}

// Column grid with base plates, capitals and bolt dots.
for (const x of [-118, -20, 20, 118]) {
  for (const y of [-48, 48]) {
    put(`shell.col.${x}.${y}`, [x, y, WALL_H / 2],
      slab({ x: x - 7, y: y - 7, w: 14, d: 14, r: 2 }, 0, 3, "lo") +
      S(k.cylinder(x, y, 4.6, 3, WALL_H - 8, P, 24), { tone: "mid" }) +
      slab({ x: x - 8, y: y - 8, w: 16, d: 16, r: 2 }, WALL_H - 5, 5, "mid") +
      dots([[x + 5, y + 5], [x - 5, y - 5]], "lo", 0.45, 3),
      [A.cylinder(x, y, 4.6, 3, WALL_H - 8)]);
  }
}
// Roof beams and a partial roof deck: the missing bays are the cutaway.
for (const y of [-48, 48]) {
  put(`shell.beam.${y}`, [0, y, WALL_H + 4],
    slab({ x: -180, y: y - 4, w: 360, d: 8, r: 1 }, WALL_H, 8, "mid"),
    [A.slab({ x: -180, y: y - 4, w: 360, d: 8, r: 1 }, WALL_H, 8)]);
}
// Only short roof stubs remain at the back: the rest is removed so every
// hall stays visible in the cutaway.
for (const [x, w] of [[-176, 150], [20, 150]]) {
  put(`shell.roofstub.${x}`, [x + w / 2, -84, WALL_H + 10],
    slab({ x, y: -92, w, d: 18, r: 2 }, WALL_H + 8, 2, "lo",
      line(k.planOutline(k.insetPlan({ x, y: -92, w, d: 18, r: 2 }, 4), WALL_H + 10, P), "faint")),
    [A.slab({ x, y: -92, w, d: 18, r: 2 }, WALL_H + 8, 2)]);
}
// Ceiling light bars over each hall.
for (const [id, hall] of Object.entries(HALLS)) {
  for (const y of [hall.y + 22, hall.y + 64]) {
    put(`shell.light.${id}.${y}`, [hall.x + hall.w / 2, y, WALL_H - 4],
      slab({ x: hall.x + 16, y, w: hall.w - 32, d: 4, r: 1 }, WALL_H - 6, 2, "hi"),
      []);
  }
}

/* ------------------------------------------------------ building skin */
layer("shell");
// A glass curtain wall on the cut face: mullions, transoms and a few lit panes.
for (const [name, plan, along] of [
  ["front", { x: -176, y: 88, w: 352, d: 1.5, r: 0 }, "x"],
  ["side", { x: -174, y: -88, w: 1.5, d: 174, r: 0 }, "y"],
]) {
  const bars = [];
  const step = 22;
  if (along === "x") {
    for (let x = plan.x; x <= plan.x + plan.w; x += step) bars.push(k.pathOf([at([x, plan.y, 4]), at([x, plan.y, 20])]));
    bars.push(k.pathOf([at([plan.x, plan.y, 12]), at([plan.x + plan.w, plan.y, 12])]));
  } else {
    for (let y = plan.y; y <= plan.y + plan.d; y += step) bars.push(k.pathOf([at([plan.x, y, 4]), at([plan.x, y, 20])]));
    bars.push(k.pathOf([at([plan.x, plan.y, 12]), at([plan.x, plan.y + plan.d, 12])]));
  }
  put(`shell.glass.${name}`, [0, 0, 12], L(bars.join(""), { tone: "mid" }), []);
}
// Timber slat accent panels beside the entrance and along the back wall.
for (const sx of [-150, 150]) {
  const slats = [];
  for (let i = 0; i < 8; i++) slats.push(k.pathOf([at([sx - 16 + i * 4.6, -88.6, 16]), at([sx - 16 + i * 4.6, -88.6, 52])]));
  put(`shell.slats.${sx}`, [sx, -88, 34],
    S(k.slabOf({ x: sx - 20, y: -89, w: 40, d: 1.5, r: 1 }, 14, 40, P, 3), { tone: "lo" }) +
    L(slats.join(""), { tone: "hi" }) +
    line(k.planOutline(k.insetPlan({ x: sx - 20, y: -89, w: 40, d: 1.5, r: 1 }, 1), 54, P), "lo"), []);
}
// Roof parapet caps, downpipes, meter box and a fire panel.
for (const [px, w] of [[-180, 360], [-180, 190]]) {
  const cap = px === -180 && w === 360
    ? { x: -180, y: -95, w: 360, d: 6, r: 1 }
    : { x: -180, y: -95, w: 6, d: 190, r: 1 };
  put(`shell.parapet.${w}`, [0, 0, WALL_H + 4], S(k.slabOf(cap, WALL_H, 3, P, 4, 0.6), { tone: "hi" }), []);
}
for (const dx of [-172, 172]) {
  put(`shell.downpipe.${dx}`, [dx, -88, 50],
    S(k.cylinder(dx, -88, 1.8, 4, WALL_H - 6, P, 14), { tone: "mid" }) +
    [30, 62, 94].map((z) => S(k.cylinder(dx, -88, 2.6, z, 2, P, 14), { tone: "lo" })).join("") +
    S(k.cylinder(dx, -84, 2.4, 0, 4, P, 14), { tone: "mid" }), []);
}
put("shell.meter", [-166, -88, 22],
  S(k.slabOf({ x: -174, y: -89, w: 16, d: 2, r: 1 }, 14, 18, P, 3, 0.5), { tone: "mid" }) +
  line(k.planOutline(k.insetPlan({ x: -174, y: -89, w: 16, d: 2, r: 1 }, 2), 32, P), "lo") +
  k.faceTextSvg(k.topMatrix([-166, -88], 32.2, P, "x"), "SN", { size: 3, tone: "lit", anchor: "middle" }), []);

/* --------------------------------------------------- clad facade bands */
layer("shell");
// Stone cladding: staggered courses on the back wall, drawn as real joints.
{
  const joints = [];
  const x0 = -74, x1 = 74, z0 = 16, z1 = 66;
  for (let z = z0; z <= z1; z += 5) {
    joints.push(k.pathOf([at([x0, -88.8, z]), at([x1, -88.8, z])]));
    const offset = ((z - z0) / 5) % 2 ? 6 : 0;
    for (let x = x0 + offset; x <= x1; x += 12) {
      joints.push(k.pathOf([at([x, -88.8, z]), at([x, -88.8, Math.min(z + 5, z1)])]));
    }
  }
  put("shell.stone.back", [0, -88.8, 40],
    S(k.slabOf({ x: x0, y: -89, w: x1 - x0, d: 1.2, r: 0 }, 14, 54, P, 3), { tone: "lo" }) +
    L(joints.join(""), { tone: "mid" }) +
    line(k.planOutline(k.insetPlan({ x: x0, y: -89, w: x1 - x0, d: 1.2, r: 0 }, 0.6), 68, P), "lo"), []);
}
// Dark-framed upper glazing across both cuts, with reflection streaks.
for (const [name, from, to, fixed] of [
  ["back", [-176, -89], [176, -89], "x"],
  ["side", [-174, -90], [-174, 90], "y"],
]) {
  const frames = [];
  const span = fixed === "x" ? to[0] - from[0] : to[1] - from[1];
  for (let s = 0; s <= span; s += 26) {
    const p = fixed === "x" ? [from[0] + s, from[1]] : [from[0], from[1] + s];
    frames.push(k.pathOf([at([p[0], p[1], 72]), at([p[0], p[1], 96])]));
  }
  frames.push(k.pathOf([at([from[0], from[1], 72]), at([to[0], to[1], 72])]));
  frames.push(k.pathOf([at([from[0], from[1], 96]), at([to[0], to[1], 96])]));
  // Two short reflection streaks per bay.
  for (let s = 8; s < span; s += 52) {
    const p = fixed === "x" ? [from[0] + s, from[1]] : [from[0], from[1] + s];
    const q = fixed === "x" ? [p[0] + 8, p[1]] : [p[0], p[1] + 8];
    frames.push(k.pathOf([at([p[0], p[1], 92]), at([q[0], q[1], 76])]));
  }
  put(`shell.glazing.${name}`, [0, 0, 84], L(frames.join(""), { tone: "lo" }), []);
}
// Rooftop plant: a flue, two vents and a small antenna mast.
put("shell.roofplant", [96, -84, WALL_H + 16],
  S(k.slabOf({ x: 88, y: -92, w: 9, d: 9, r: 1 }, WALL_H + 2, 6, P, 3), { tone: "mid" }) +
  S(k.cylinder(92, -87, 2.6, WALL_H + 8, 18, P, 18), { tone: "hi" }) +
  S(k.cylinder(92, -87, 3.6, WALL_H + 24, 2, P, 18), { tone: "mid" }) +
  S(k.cylinder(112, -87, 3.4, WALL_H + 2, 8, P, 18), { tone: "mid" }) +
  L(k.ring(112, -87, 2.6, WALL_H + 10, P, 20), "lo") +
  S(k.cylinder(132, -87, 0.8, WALL_H + 2, 26, P, 12), { tone: "hi" }) +
  D([at([132, -87, WALL_H + 28])], "lit", 0.6), []);

/* ---------------------------------------------------------------- courts */
function basketball(id, hall, mirrored = false) {
  const plan = { x: hall.x + 4, y: hall.y + 4, w: hall.w - 8, d: hall.d - 8, r: 1 };
  put(`hall.${id}.floor`, [plan.x + plan.w / 2, plan.y + plan.d / 2, FLOOR_H],
    slab(plan, FLOOR_H - 2, 2, "hi",
      line(k.planOutline(k.insetPlan(plan, 4), FLOOR_H, P), "mid")),
    [A.slab(plan, FLOOR_H - 2, 2)]);

  const cx = plan.x + plan.w / 2;
  const cy = plan.y + plan.d / 2;
  put(`hall.${id}.lines`, [cx, cy, FLOOR_H + 0.3],
    line(k.lineOnTop([cx, plan.y + 4], [cx, plan.y + plan.d - 4], FLOOR_H + 0.3, P), "mid") +
    line(k.ring(cx, cy, 13, FLOOR_H + 0.3, P, 40), "mid") +
    line(k.planOutline(k.insetPlan({ x: plan.x + 4, y: cy - 15, w: 44, d: 30, r: 1 }, 1), FLOOR_H + 0.3, P), "lo") +
    line(k.planOutline(k.insetPlan({ x: plan.x + plan.w - 48, y: cy - 15, w: 44, d: 30, r: 1 }, 1), FLOOR_H + 0.3, P), "lo") +
    line(G.arcOf(G.frameAlong([cx, cy, FLOOR_H + 0.3], [0, 0, 1]), 0, 30, P, { from: -0.9, to: 0.9, steps: 32 }), "lo"),
    []);

  // Parquet grain and competition markings: the floor reads as a real court
  // rather than a flat plane when you zoom in.
  const grain = [];
  for (let gx = plan.x + 8; gx < plan.x + plan.w - 6; gx += 10) {
    grain.push(k.lineOnTop([gx, plan.y + 4], [gx, plan.y + plan.d - 4], FLOOR_H + 0.15, P));
  }
  put(`hall.${id}.grain`, [cx, cy, FLOOR_H + 0.15], L(grain.join(""), { tone: "faint" }), []);
  put(`hall.${id}.markings`, [cx, cy, FLOOR_H + 0.4],
    k.faceTextSvg(k.topMatrix([cx, cy + 24], FLOOR_H + 0.4, P, "x"), "SPOR NATION", { size: 4, tone: "faint", anchor: "middle" }) +
    k.faceTextSvg(k.topMatrix([cx, cy - 26], FLOOR_H + 0.4, P, "x"), id === "merkez-basketbol-salonu" ? "KORT 1" : "KORT 2", { size: 3.2, tone: "lo", anchor: "middle" }) +
    line(k.planOutline(k.insetPlan({ x: plan.x + 4, y: cy - 6, w: 20, d: 12, r: 1 }, 1), FLOOR_H + 0.4, P), "lo") +
    line(k.planOutline(k.insetPlan({ x: plan.x + plan.w - 24, y: cy - 6, w: 20, d: 12, r: 1 }, 1), FLOOR_H + 0.4, P), "lo"),
    []);

  for (const [hx, dir] of [[plan.x + 12, 1], [plan.x + plan.w - 12, -1]]) {
    put(`hall.${id}.hoop.${hx}`, [hx, cy, FLOOR_H + 40],
      S(k.cylinder(hx, cy, 2.6, FLOOR_H, 66, P, 20), { tone: "mid" }) +
      slab({ x: hx - 2, y: cy - 16, w: 4, d: 32, r: 1 }, FLOOR_H + 62, 10, "hi") +
      slab({ x: hx, y: cy - 12, w: 10, d: 24, r: 1 }, FLOOR_H + 64, 20, "hi") +
      line(k.ring(hx + dir * 8, cy, 6, FLOOR_H + 70, P, 28), "lit") +
      [[-5, -3], [5, -3], [-5, 3], [5, 3]].map(([dx, dy]) =>
        line(k.lineOnTop([hx + dir * 8 + dx, cy + dy], [hx + dir * 8 + dx * 0.4, cy + dy * 0.4], FLOOR_H + 62, P), "faint")).join("") +
      dots([[hx, cy - 12], [hx, cy + 12]], "lo", 0.45, FLOOR_H + 64),
      [A.cylinder(hx, cy, 2.6, FLOOR_H, 66)]);
  }

  // Bleachers along the cut wall: stepped rows and individual seat pads.
  for (let row = 0; row < 4; row++) {
    const z = FLOOR_H + row * 6;
    put(`hall.${id}.bleacher.${row}`, [plan.x + plan.w / 2, hall.y + 10 + row * 5, z],
      slab({ x: plan.x + 10, y: hall.y + 8 + row * 5, w: plan.w - 20, d: 5, r: 1 }, z, 6, "mid") +
      Array.from({ length: 9 }, (_, i) =>
        slab({ x: plan.x + 14 + i * ((plan.w - 30) / 9), y: hall.y + 9 + row * 5, w: 10, d: 3, r: 1 }, z + 6, 2, "hi")).join(""),
      []);
  }

  put(`hall.${id}.scoreboard`, [plan.x + plan.w - 30, hall.y + 8, WALL_H - 24],
    slab({ x: plan.x + plan.w - 52, y: hall.y + 6, w: 44, d: 5, r: 2 }, WALL_H - 30, 16, "hi") +
    k.faceTextSvg(k.topMatrix([plan.x + plan.w - 30, hall.y + 8.6], WALL_H - 13.6, P, "x"), "88:88", { size: 4, tone: "lit", anchor: "middle" }) +
    dots([[plan.x + plan.w - 48, hall.y + 8], [plan.x + plan.w - 12, hall.y + 8]], "lo", 0.4, WALL_H - 14),
    []);
}

basketball("merkez-basketbol-salonu", HALLS["merkez-basketbol-salonu"]);
basketball("kuzey-basketbol-salonu", HALLS["kuzey-basketbol-salonu"]);

/* ---------------------------------------------------------------- multi hall */
{
  const id = "cok-amacli-salon-a";
  const hall = HALLS[id];
  const plan = { x: hall.x + 4, y: hall.y + 4, w: hall.w - 8, d: hall.d - 8, r: 1 };
  put(`hall.${id}.floor`, [plan.x + plan.w / 2, plan.y + plan.d / 2, FLOOR_H],
    slab(plan, FLOOR_H - 2, 2, "hi", line(k.planOutline(k.insetPlan(plan, 4), FLOOR_H, P), "mid")),
    [A.slab(plan, FLOOR_H - 2, 2)]);
  const cx = plan.x + plan.w / 2;
  const cy = plan.y + plan.d / 2;
  put(`hall.${id}.lines`, [cx, cy, FLOOR_H + 0.3],
    line(k.planOutline(k.insetPlan({ x: plan.x + 12, y: plan.y + 10, w: plan.w - 24, d: plan.d - 20, r: 1 }, 1), FLOOR_H + 0.3, P), "mid") +
    line(k.lineOnTop([cx, plan.y + 10], [cx, plan.y + plan.d - 10], FLOOR_H + 0.3, P), "lo") +
    line(k.ring(cx, cy, 9, FLOOR_H + 0.3, P, 32), "lo"),
    []);
  // Net across the hall with posts, top tape and tension cables.
  for (const ny of [cy - 30, cy + 30]) {
    put(`hall.${id}.netpost.${ny}`, [cx, ny, FLOOR_H + 30],
      S(k.cylinder(cx, ny, 2.4, FLOOR_H, 62, P, 20), { tone: "mid" }) +
      slab({ x: cx - 6, y: ny - 6, w: 12, d: 12, r: 2 }, FLOOR_H, 3, "lo") +
      dots([[cx, ny]], "lo", 0.5, FLOOR_H + 3),
      [A.cylinder(cx, ny, 2.4, FLOOR_H, 62)]);
  }
  put(`hall.${id}.net`, [cx, cy, FLOOR_H + 58],
    slab({ x: cx - 3, y: cy - 30, w: 6, d: 60, r: 1 }, FLOOR_H + 58, 2, "hi") +
    Array.from({ length: 11 }, (_, i) =>
      line(k.lineOnTop([cx, cy - 28 + i * 5.6], [cx, cy - 28 + i * 5.6], FLOOR_H + 58, P), "faint")).join("") +
    line(k.lineOnTop([cx, cy - 30], [cx - 16, FLOOR_H + 24], FLOOR_H + 58, P), "faint") +
    line(k.lineOnTop([cx, cy + 30], [cx - 16, FLOOR_H + 24], FLOOR_H + 58, P), "faint"),
    []);
  for (const by of [cy - 38, cy + 38]) {
    put(`hall.${id}.bench.${by}`, [cx, by, FLOOR_H + 8],
      slab({ x: cx - 46, y: by - 5, w: 92, d: 10, r: 2 }, FLOOR_H + 8, 3, "hi") +
      [cx - 38, cx, cx + 38].map((bx) => S(k.cylinder(bx, by, 2, FLOOR_H, 8, P, 16), { tone: "mid" })).join(""),
      []);
  }
  for (const sx of [cx - 60, cx + 60]) {
    put(`hall.${id}.speaker.${sx}`, [sx, hall.y + 8, WALL_H - 28],
      slab({ x: sx - 9, y: hall.y + 6, w: 18, d: 6, r: 2 }, WALL_H - 34, 18, "mid") +
      line(k.ring(sx, hall.y + 6.4, 5, WALL_H - 20, P, 24), "lo"),
      []);
  }
}

/* ---------------------------------------------------------------- studio */
{
  const id = "antrenman-studyosu";
  const hall = HALLS[id];
  const plan = { x: hall.x + 4, y: hall.y + 4, w: hall.w - 8, d: hall.d - 8, r: 1 };
  put(`hall.${id}.floor`, [plan.x + plan.w / 2, plan.y + plan.d / 2, FLOOR_H],
    slab(plan, FLOOR_H - 2, 2, "mid"), [A.slab(plan, FLOOR_H - 2, 2)]);
  // Mat tiles with seams that end on the tile edges.
  for (let mx = 0; mx < 5; mx++) {
    for (let my = 0; my < 3; my++) {
      const m = { x: plan.x + 10 + mx * 27, y: plan.y + 10 + my * 24, w: 26, d: 23, r: 1 };
      put(`hall.${id}.mat.${mx}.${my}`, [m.x + 13, m.y + 11.5, FLOOR_H],
        slab(m, FLOOR_H, 1, mx % 2 ? "mid" : "hi",
          line(k.planOutline(k.insetPlan(m, 2), FLOOR_H + 1, P), "faint")), []);
    }
  }
  // Functional rig: uprights, pull-up bar, J-cups and bolt circles.
  for (const rx of [plan.x + 20, plan.x + plan.w - 20]) {
    put(`hall.${id}.rig.${rx}`, [rx, plan.y + 18, 50],
      S(k.cylinder(rx, plan.y + 18, 3.4, FLOOR_H, 86, P, 24), { tone: "mid" }) +
      dots(Array.from({ length: 6 }, (_, i) => [rx, plan.y + 18, FLOOR_H + 14 + i * 11]), "lo", 0.45) +
      slab({ x: rx - 6, y: plan.y + 14, w: 12, d: 8, r: 2 }, FLOOR_H + 42, 4, "hi"),
      [A.cylinder(rx, plan.y + 18, 3.4, FLOOR_H, 86)]);
  }
  const RF = G.frameAlong([plan.x + 20, plan.y + 18, FLOOR_H + 82], [1, 0, 0]);
  const rigLen = plan.w - 40;
  put(`hall.${id}.pullbar`, [plan.x + plan.w / 2, plan.y + 18, FLOOR_H + 82],
    S(G.disc(0, rigLen, 3, RF, P, { steps: 36 }), { tone: "hi" }) +
    k.fadedSvg(G.ribsOf(RF, 8, rigLen - 8, 3.1, 44, P, { fade: [0.12, 0.5] }), { tone: "lo" }),
    [A.disc(RF, 0, rigLen, 3)]);
  // Dumbbell rack with six dumbbells, and a pair of kettlebells on the floor.
  put(`hall.${id}.dbrack`, [plan.x + plan.w / 2, plan.y + plan.d - 16, 30],
    slab({ x: plan.x + 34, y: plan.y + plan.d - 22, w: plan.w - 68, d: 12, r: 2 }, FLOOR_H, 4, "mid") +
    slab({ x: plan.x + 34, y: plan.y + plan.d - 22, w: plan.w - 68, d: 12, r: 2 }, FLOOR_H + 26, 4, "mid") +
    Array.from({ length: 6 }, (_, i) => {
      const bx = plan.x + 42 + i * ((plan.w - 90) / 6);
      return S(G.disc(0, 22, 4, G.frameAlong([bx, plan.y + plan.d - 16, FLOOR_H + 30], [1, 0, 0]), P, { steps: 24 }), { tone: "hi" }) +
        S(G.disc(4, 8, 8, G.frameAlong([bx - 8, plan.y + plan.d - 16, FLOOR_H + 30], [1, 0, 0]), P, { steps: 28 }), { tone: "mid" });
    }).join(""),
    []);
  for (const kx of [plan.x + 42, plan.x + 56]) {
    put(`hall.${id}.kb.${kx}`, [kx, plan.y + 40, FLOOR_H + 14],
      S(G.sphereOf([kx, plan.y + 40, FLOOR_H + 14], 9, P, { steps: 32 }), { tone: "hi" }) +
      S(k.cylinder(kx, plan.y + 40, 5, FLOOR_H + 20, 8, P, 20), { tone: "mid" }),
      [A.ball([kx, plan.y + 40, FLOOR_H + 14], 9)]);
  }
  // Mirrored wall panels along the cut wall.
  for (let mx = 0; mx < 6; mx++) {
    put(`hall.${id}.mirror.${mx}`, [plan.x + 20 + mx * 24, hall.y + 8, 60],
      slab({ x: plan.x + 12 + mx * 24, y: hall.y + 6, w: 23, d: 2, r: 1 }, FLOOR_H + 20, 78, "hi",
        line(k.planOutline(k.insetPlan({ x: plan.x + 12 + mx * 24, y: hall.y + 6, w: 23, d: 2, r: 1 }, 1), FLOOR_H + 98, P), "faint")), []);
  }
}

/* ---------------------------------------------------------------- corridor */
layer("corridor");
const COR = { x: -20, y: -91, w: 40, d: 182, r: 1 };
put("core.corridor", [0, 0, FLOOR_H],
  slab(COR, FLOOR_H, 1, "lo",
    line(k.lineOnTop([-16, -88], [-16, 88], FLOOR_H + 1, P), "lo") +
    line(k.lineOnTop([16, -88], [16, 88], FLOOR_H + 1, P), "lo") +
    line(k.lineOnTop([0, -88], [0, 88], FLOOR_H + 1, P), "faint")), [A.slab(COR, FLOOR_H, 1)]);
// Wayfinding stripes and an entrance mat, both ending on real edges.
for (let y = -80; y <= 60; y += 20) {
  put(`core.floorarrow.${y}`, [0, y, FLOOR_H + 1.2],
    line(k.pathOf([at([-5, y - 4, FLOOR_H + 1.2]), at([0, y + 3, FLOOR_H + 1.2])]), "mid") +
    line(k.pathOf([at([5, y - 4, FLOOR_H + 1.2]), at([0, y + 3, FLOOR_H + 1.2])]), "mid"), []);
}
put("core.mat", [0, 88, FLOOR_H + 1],
  slab({ x: -14, y: 82, w: 28, d: 12, r: 2 }, FLOOR_H + 1, 1, "hi",
    line(k.planOutline(k.insetPlan({ x: -14, y: 82, w: 28, d: 12, r: 2 }, 2), FLOOR_H + 2, P), "lo")), []);

// Lobby: reception desk, directory board, turnstile, seating and caf? counter.
put("core.reception", [0, 78, 30],
  slab({ x: -16, y: 70, w: 32, d: 14, r: 3 }, FLOOR_H, 22, "mid") +
  slab({ x: -16, y: 70, w: 32, d: 14, r: 3 }, FLOOR_H + 22, 3, "hi") +
  slab({ x: -12, y: 76, w: 24, d: 2, r: 1 }, FLOOR_H + 26, 16, "hi") +
  k.faceTextSvg(k.topMatrix([0, 80.4], FLOOR_H + 33, P, "x"), "RECEPTION", { size: 2.6, tone: "lit", anchor: "middle" }) +
  dots([[-12, 77], [12, 77]], "lo", 0.4, FLOOR_H + 22),
  [A.slab({ x: -16, y: 70, w: 32, d: 14, r: 3 }, FLOOR_H, 22)]);
put("core.directory", [0, 90, 58],
  slab({ x: -15, y: 88, w: 30, d: 3, r: 1 }, FLOOR_H + 30, 52, "hi") +
  k.faceTextSvg(k.topMatrix([0, 89.6], FLOOR_H + 70, P, "x"), "SALONLAR", { size: 3.2, tone: "lit", anchor: "middle" }) +
  k.faceTextSvg(k.topMatrix([0, 89.6], FLOOR_H + 58, P, "x"), "01 / 02 / A / ST?DYO", { size: 2, tone: "mid", anchor: "middle" }) +
  dots([[-12, 89.6], [12, 89.6]], "lo", 0.4, FLOOR_H + 30),
  []);
for (const tx of [-11, 11]) {
  put(`core.turnstile.${tx}`, [tx, 56, 28],
    slab({ x: tx - 6, y: 52, w: 12, d: 8, r: 2 }, FLOOR_H, 34, "mid") +
    S(G.disc(0, 14, 2.4, G.frameAlong([tx - 6, 56, FLOOR_H + 26], [1, 0, 0]), P, { steps: 20 }), { tone: "hi" }) +
    D([at([tx, 56, FLOOR_H + 34])], { size: 0.5, tone: "lit" }),
    [A.slab({ x: tx - 6, y: 52, w: 12, d: 8, r: 2 }, FLOOR_H, 34)]);
}
for (const sx of [-13, 13]) {
  put(`core.seat.${sx}`, [sx, 40, 22],
    slab({ x: sx - 7, y: 36, w: 14, d: 5, r: 2 }, FLOOR_H + 10, 3, "hi") +
    slab({ x: sx - 7, y: 40, w: 14, d: 3, r: 1 }, FLOOR_H + 10, 12, "mid") +
    [sx - 5, sx + 5].map((lx) => S(k.cylinder(lx, 38, 1.6, FLOOR_H, 10, P, 14), { tone: "lo" })).join(""),
    []);
}
put("core.cafe", [0, 24, 26],
  slab({ x: -16, y: 18, w: 32, d: 10, r: 2 }, FLOOR_H, 24, "mid") +
  slab({ x: -16, y: 18, w: 32, d: 10, r: 2 }, FLOOR_H + 24, 3, "hi") +
  [ -10, 0, 10].map((cx) => S(k.cylinder(cx, 30, 3, FLOOR_H, 10, P, 18), { tone: "mid" }) +
    S(k.cylinder(cx, 30, 5, FLOOR_H + 10, 2, P, 18), { tone: "hi" })).join("") +
  k.faceTextSvg(k.topMatrix([0, 22], FLOOR_H + 27.4, P, "x"), "CAF?", { size: 3, tone: "lit", anchor: "middle" }),
  [A.slab({ x: -16, y: 18, w: 32, d: 10, r: 2 }, FLOOR_H, 24)]);

// Stair core with individual treads and handrails.
for (let i = 0; i < 9; i++) {
  put(`core.stair.${i}`, [0, -40 - i * 5, FLOOR_H + i * 4],
    slab({ x: -14, y: -45 - i * 5, w: 28, d: 5, r: 1 }, FLOOR_H + i * 4, 4, "mid") +
    line(k.lineOnTop([-14, -43 - i * 5], [14, -43 - i * 5], FLOOR_H + i * 4 + 4, P), "lo"),
    []);
}
for (const hx of [-15, 15]) {
  put(`core.handrail.${hx}`, [hx, -62, 44],
    S(G.disc(0, 48, 1.8, G.frameAlong([hx, -85, FLOOR_H + 12], [0, 1, 0]), P, { steps: 20 }), { tone: "hi" }) +
    [0, 24, 48].map((s) => S(k.cylinder(hx, -85 + s, 1.6, FLOOR_H + 4, 12, P, 14), { tone: "mid" })).join(""),
    []);
}

// Locker rooms and showers along the corridor's back half.
for (const side of [-1, 1]) {
  const lx = side * 17;
  for (let i = 0; i < 7; i++) {
    const ly = -86 + i * 9;
    put(`core.locker.${side}.${i}`, [lx, ly, 34],
      slab({ x: lx - 4, y: ly - 4, w: 8, d: 8, r: 1 }, FLOOR_H, 54, "mid") +
      line(k.lineOnTop([lx - 3, ly], [lx + 3, ly], FLOOR_H + 54, P), "lo") +
      [0, 1, 2].map((v) => line(k.lineOnTop([lx - 2, ly], [lx + 2, ly], FLOOR_H + 32 + v * 2, P), "faint")).join("") +
      k.faceTextSvg(k.topMatrix([lx, ly], FLOOR_H + 46, P, "x"), String(i + 1).padStart(2, "0"), { size: 2.2, tone: "lo", anchor: "middle" }) +
      D([at([lx, ly + 2, FLOOR_H + 40])], { size: 0.4, tone: "lo" }),
      [A.slab({ x: lx - 4, y: ly - 4, w: 8, d: 8, r: 1 }, FLOOR_H, 54)]);
  }
  put(`core.bench.${side}`, [lx - side * 7, -50, 26],
    slab({ x: lx - side * 11, y: -60, w: 6, d: 20, r: 2 }, FLOOR_H + 12, 3, "hi") +
    [-56, -50, -44].map((by) => S(k.cylinder(lx - side * 8, by, 1.4, FLOOR_H, 12, P, 14), { tone: "mid" })).join(""),
    []);
}
for (const sx of [-12, 12]) {
  put(`core.shower.${sx}`, [sx, -82, 40],
    slab({ x: sx - 6, y: -88, w: 12, d: 12, r: 2 }, FLOOR_H, 6, "mid") +
    S(k.cylinder(sx, -82, 1.4, FLOOR_H + 6, 58, P, 14), { tone: "mid" }) +
    S(G.disc(0, 4, 3, G.frameAlong([sx, -82, FLOOR_H + 64], [0, 0, 1]), P, { steps: 20 }), { tone: "hi" }) +
    line(k.ring(sx, -82, 3, FLOOR_H + 6, P, 20), "lo"),
    [A.cylinder(sx, -82, 1.4, FLOOR_H, 58)]);
}

/* ------------------------------------------------- interior detailing */
layer("plaques");
// A rear mezzanine with glass railing: a second level without hiding the courts.
for (const [mx, w] of [[-98, 156], [98, 156]]) {
  put(`core.mezzanine.${mx}`, [mx, -83, 70],
    S(k.slabOf({ x: mx - w / 2, y: -91, w, d: 13, r: 2 }, 68, 3, P, 4, 0.5), { tone: "mid" }) +
    line(k.planOutline(k.insetPlan({ x: mx - w / 2, y: -91, w, d: 13, r: 2 }, 2), 71, P), "lo") +
    [-88, -84, -80].map((rz) => S(k.cylinder(mx, -78.5, 1, 71, 12, P, 12), { tone: "mid" })).join("") +
    line(k.pathOf([at([mx - w / 2, -78.5, 83]), at([mx + w / 2, -78.5, 83])]), "mid") +
    line(k.pathOf([at([mx - w / 2, -78.5, 75]), at([mx + w / 2, -78.5, 75])]), "mid"), []);
}
// Scoreboard frames with individual digit cells.
for (const [id, hall] of Object.entries(HALLS)) {
  if (!hall.referee) continue;
  const sx = hall.x + hall.w - 30;
  put(`hall.${id}.scoreframe`, [sx, hall.y + 8, WALL_H - 22],
    [0, 1, 2, 3].map((i) => S(k.slabOf({ x: sx - 20 + i * 10, y: hall.y + 5.5, w: 8, d: 1, r: 1 }, WALL_H - 26, 12, P, 3), { tone: "lo" })).join("") +
    D([at([sx - 22, hall.y + 8, WALL_H - 14]), at([sx + 22, hall.y + 8, WALL_H - 14])], "lo", 0.45), []);
}
// Studio mirrors get frames and a centre seam.
for (let mx = 0; mx < 6; mx++) {
  const fx = 42 + mx * 24;
  put(`hall.studio.mirrorframe.${mx}`, [fx, 11, 60],
    line(k.planOutline(k.insetPlan({ x: 36 + mx * 24, y: 11, w: 23, d: 2, r: 1 }, 1), 90, P), "mid") +
    line(k.pathOf([at([fx, 11, 16]), at([fx, 11, 90])]), "lo"), []);
}
// Bleacher seat numbers: one small stamp per row group.
for (const id of ["merkez-basketbol-salonu", "kuzey-basketbol-salonu"]) {
  const hall = HALLS[id];
  for (let row = 0; row < 4; row++) {
    put(`hall.${id}.seatno.${row}`, [hall.x + 30, hall.y + 10 + row * 5, 16 + row * 6],
      k.faceTextSvg(k.topMatrix([hall.x + 22, hall.y + 11 + row * 5], 17 + row * 6, P, "x"), String(row + 1), { size: 2.4, tone: "lo", anchor: "middle" }), []);
  }
}

/* ------------------------------------------------- exact hall records */
// Each hall carries the name, court number, capacity, size and hourly price
// from its sn_hall post, plus the features that post actually lists.
layer("plaques");
for (const [slug, hall] of Object.entries(HALLS)) {
  const px = hall.x + hall.w / 2;
  const py = hall.y < 0 ? hall.y + hall.d - 14 : hall.y + 14;
  const pp = { x: px - 46, y: py - 9, w: 92, d: 18, r: 2 };
  put(`hall.${slug}.plaque`, [px, py, FLOOR_H + 2],
    S(k.slabOf(pp, FLOOR_H, 2, P, 4, 0.5), { tone: "hi" }) +
    k.faceTextSvg(k.topMatrix([px, py + 4.5], FLOOR_H + 2.2, P, "x"), `${hall.court} · ${hall.capacity} kişi`, { size: 3.2, tone: "hi", anchor: "middle" }) +
    k.faceTextSvg(k.topMatrix([px, py - 4.5], FLOOR_H + 2.2, P, "x"), `${hall.size} · ${hall.price}/saat`, { size: 2.5, tone: "lo", anchor: "middle" }) +
    D([at([px - 42, py - 6, FLOOR_H + 2]), at([px + 42, py - 6, FLOOR_H + 2])], "lo", 0.45),
    [A.slab(pp, FLOOR_H, 2)]);

  // Referee box and two team benches for the halls that list referee service.
  if (hall.referee) {
    const rx = hall.x + hall.w - 26;
    const ry = hall.y + hall.d / 2;
    put(`hall.${slug}.refbox`, [rx, ry, FLOOR_H + 14],
      S(k.slabOf({ x: rx - 14, y: ry - 8, w: 28, d: 16, r: 2 }, FLOOR_H + 12, 3, P, 4, 0.5), { tone: "mid" }) +
      k.faceTextSvg(k.topMatrix([rx, ry], FLOOR_H + 15.2, P, "x"), "HAKEM", { size: 2.8, tone: "lit", anchor: "middle" }) +
      [-9, 9].map((dy) => S(k.cylinder(rx, ry + dy, 3, FLOOR_H, 12, P, 18), { tone: "mid" }) +
        S(k.cylinder(rx, ry + dy, 4, FLOOR_H + 12, 2, P, 18), { tone: "hi" })).join(""),
      []);
    for (const by of [ry - 34, ry + 34]) {
      put(`hall.${slug}.bench.${by}`, [hall.x + 30, by, FLOOR_H + 10],
        S(k.slabOf({ x: hall.x + 12, y: by - 5, w: 36, d: 10, r: 2 }, FLOOR_H + 9, 3, P, 3, 0.5), { tone: "hi" }) +
        [hall.x + 18, hall.x + 30, hall.x + 42].map((bx) => S(k.cylinder(bx, by, 1.6, FLOOR_H, 9, P, 14), { tone: "mid" })).join(""),
        []);
    }
  }

  // Locker-room doors for the basketball halls that list a changing room.
  if (hall.features.includes("Soyunma odası")) {
    for (const dx of [-30, 30]) {
      const lx = px + dx;
      put(`hall.${slug}.lockerdoor.${dx}`, [lx, -88, 28],
        S(k.slabOf({ x: lx - 9, y: -89, w: 18, d: 1.5, r: 1 }, FLOOR_H + 8, 42, P, 3, 0.4), { tone: "mid" }) +
        line(k.planOutline(k.insetPlan({ x: lx - 9, y: -89, w: 18, d: 1.5, r: 1 }, 2), FLOOR_H + 50, P), "faint") +
        D([at([lx + 6, -88, FLOOR_H + 28])], "lit", 0.6),
        []);
    }
  }
}

// Studio: the two listed amenities "Ses sistemi" and "Klima".
for (const sx of [-40, 40]) {
  put(`hall.studio.ac.${sx}`, [sx + 88, -88, 76],
    S(k.slabOf({ x: sx + 78, y: -89, w: 20, d: 2, r: 2 }, 68, 14, P, 3, 0.5), { tone: "hi" }) +
    Array.from({ length: 5 }, (_, i) => line(k.lineOnTop([sx + 80, -88.4], [sx + 96, -88.4], 70 + i * 2.4, P), "lo")).join("") +
    D([at([sx + 79, -88, 81]), at([sx + 97, -88, 81])], "lo", 0.4),
    []);
}
put("hall.studio.speaker", [140, -88, 64],
  S(k.slabOf({ x: 132, y: -89, w: 16, d: 2, r: 2 }, 54, 20, P, 3, 0.5), { tone: "mid" }) +
  L(k.ring(140, -88.4, 5, 64, P, 24), "lo") +
  D([at([140, -88, 64])], "lit", 0.6), []);

/* ---------------------------------------------------------------- zones */
// Invisible-but-focusable hit areas let the page wire each hall to live data.
for (const [slug, hall] of Object.entries(HALLS)) {
  const corners = [
    at([hall.x, hall.y, FLOOR_H]),
    at([hall.x + hall.w, hall.y, FLOOR_H]),
    at([hall.x + hall.w, hall.y + hall.d, FLOOR_H]),
    at([hall.x, hall.y + hall.d, FLOOR_H]),
  ];
  const points = corners.map(([x, y]) => `${x.toFixed(1)},${y.toFixed(1)}`).join(" ");
  put(`zone.${slug}`, [hall.x + hall.w / 2, hall.y + hall.d / 2, FLOOR_H + 42],
    `<g class="sn-facility-zone" data-hall="${slug}" data-name="${hall.name}" tabindex="0" role="button" aria-label="${hall.name} se?, uygun saatleri g?r">
      <polygon points="${points}" fill="transparent" stroke="none"/>
    </g>`, [], 3);
}

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);

const svg = k.figureSvg({
  width: W,
  height: H,
  label: "A roof-cut isometric view of the Spor Nation sports complex. Four halls are fitted out around a central corridor: two basketball courts with hoops and bleachers, a volleyball and futsal hall with a net, and a functional training studio with a rig and dumbbells. The lobby, reception, turnstile, caf?, staircase, locker rooms and showers are visible, with a parking forecourt outside.",
  body,
});

const title = "Spor Nation tesisi";
const card = k.plateHtml({
  fig: "Epic 01",
  title: "Spor Nation tesisi",
  hint: "Bir salona dokun ? uygun saatleri g?r",
  readout: "4 salon ? 08:00 ? 22:00",
  keys: [
    { mark: "lit", label: "Se?ilen salon aydinlanir ve uygun saatler panelde g?r?n?r" },
    { mark: "raised", label: "Kortlar, file, rig, resepsiyon, soyunma odalari ve otopark" },
  ],
  caption: "Kadik?y'deki spor kompleksinin ?atisi kaldirilmis izometrik g?r?n?m?. D?rt salon, merkez koridor, resepsiyon, turnike, kafe, soyunma odalari ve otopark tek bakista g?r?n?r. Bir salon se?tiginizde ger?ek m?saitlik verisi panelde g?sterilir.",
  body: `${SKIN}<div class="iso-stage sn-facility-stage">${svg}</div>`,
});

const name = THEME === "light" ? "facility-light.html" : "facility.html";
writeFileSync(join(HERE, name), k.pageHtml({ title, theme: THEME, body: card }));
console.log("wrote", name);





