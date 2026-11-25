// Spor Nation — Hero figure: Olympic barbell on a precision weigh/test stand.
// A much denser re-build of figures/barbell with the same object concept.
// Run: node build.mjs   (optionally --light)
import { writeFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { k, G, A, environment, recorder, SKIN } from "../lib.mjs";

const HERE = dirname(fileURLToPath(import.meta.url));
const THEME = process.argv.includes("--light") ? "light" : "dark";
const W = 600;
const H = 380;

// --- World --------------------------------------------------------------------
const BASE = { x: -150, y: -58, w: 300, d: 116, r: 8 };
const BASE_H = 10;
const FOOT_H = 6;
const REST_X = 106;
const BAR_Z = 48;
const BAR_FROM = -124;
const BAR_TO = 124;
const SHAFT_R = 1.8;
const LENGTH = BAR_TO - BAR_FROM;
const F = G.frameAlong([BAR_FROM, 0, BAR_Z], [1, 0, 0]);
const PLATES = [
  { s0: 16, s1: 24, r: 26 },
  { s0: 31, s1: 38, r: 21.5 },
  { s0: LENGTH - 38, s1: LENGTH - 31, r: 21.5 },
  { s0: LENGTH - 24, s1: LENGTH - 16, r: 26 },
];
const DIAL = { x: -70, y: -36 };
const DIAL_R = 14;
const DIAL_TOP = 14;
const DIAL_MAX = 50;
const BAR_MASS = 20;

const e = environment(W, H, [
  ...k.boxCorners(BASE, -BASE_H - FOOT_H, 0),
  [-REST_X, 0, BAR_Z + 30],
  [REST_X, 0, BAR_Z + 30],
  [BAR_FROM, 0, BAR_Z + PLATES[0].r],
  [BAR_TO, 0, BAR_Z + PLATES[0].r],
]);
const { P, at, S, L, D, byDepth } = e;
const { R: rec, put, layers, layer } = recorder(P);

const contact = (plan, opacity = 0.28) =>
  `<path class="iso-halo" style="filter:blur(5px);opacity:${opacity}" d="${k.haloOf(plan, 0, 0.5, P)}"/>`;
const onBar = (s) => G.add3(F.o, G.mul3(F.a, s));

// --- Base: feet, machined plate, grooves, screws, ruler, label -----------------
function base() {
  layer("base");
  put("stand.shadow", [0, 0, -BASE_H],
    `<path class="iso-halo" d="${k.haloOf(BASE, -BASE_H - FOOT_H, BASE_H + FOOT_H, P)}"/>`, [], -10);

  for (const [x, y] of byDepth(k.corners(BASE, 22))) {
    put(`stand.foot.flange.${x}.${y}`, [x, y, -BASE_H - FOOT_H + 1],
      S(k.cylinder(x, y, 7.4, -BASE_H - FOOT_H, 2, P, 28), { tone: "lo" }));
    put(`stand.foot.stem.${x}.${y}`, [x, y, -BASE_H - 2],
      S(k.cylinder(x, y, 5.2, -BASE_H - FOOT_H + 2, FOOT_H - 2, P, 28), { tone: "mid" }) +
      L(k.sideArc(x, y, 5.2, -BASE_H - FOOT_H + 4, P, 20), { tone: "faint" }));
  }

  put("stand.plate", [0, 0, -BASE_H / 2],
    S(k.slabOf(BASE, -BASE_H, BASE_H, P, 8, 1.6), {
      tone: "mid",
      inner: L(k.sideSeam(BASE, -4, P, 8), { tone: "faint" }),
    }));
  put("stand.groove.perimeter", [0, 0, 0.1],
    L(k.planOutline(k.insetPlan(BASE, 5), 0, P, 8), { tone: "lo" }));

  // Two long machined T-slots in the deck. They are closed outlines, so no ends.
  for (const y of [-13, 13]) {
    put(`stand.groove.slot.${y}`, [0, y, 0.1],
      L(k.planOutline({ x: -138, y: y - 2.4, w: 276, d: 4.8, r: 2.2 }, 0, P, 6), { tone: "faint" }) +
      L(k.planOutline({ x: -134, y: y - 0.9, w: 268, d: 1.8, r: 0.8 }, 0, P, 4), { tone: "lo" }));
  }

  // Corner fasteners, each a counterbore ring with a hexagonal center.
  for (const [x, y] of k.corners(BASE, 11)) {
    put(`stand.screw.${x}.${y}`, [x, y, 0.2],
      L(k.ring(x, y, 2.6, 0, P, 16), { tone: "lo" }) +
      L(k.ring(x, y, 1.5, 0, P, 12), { tone: "faint" }) +
      D([at([x, y, 0.1])], { size: 0.5, tone: "mid" }));
  }

  // Rivets along the visible front wall of the base.
  put("stand.rivets", [0, BASE.y + BASE.d, -3],
    D(Array.from({ length: 9 }, (_, i) => at([-128 + i * 32, BASE.y + BASE.d - 0.2, -3])),
      { size: 0.42, tone: "lo" }));

  // Ruler strip: ticks hang from its edge, with end fixing screws.
  const strip = { x: -132, y: BASE.y + BASE.d - 17, w: 264, d: 8, r: 1 };
  const ticks = k.topTicks(strip.x + 5, strip.x + strip.w - 5, 6, 5, strip.y + 1, 0.8, [2, 3.8], P);
  put("stand.ruler", [0, strip.y + 4, 0.4],
    S(k.slabOf(strip, 0, 0.8, P, 3), { tone: "lo", crease: "none" }) +
    L(ticks.minor, { tone: "lo" }) + L(ticks.major, { tone: "mid" }) +
    D([at([strip.x + 2, strip.y + 4, 0.8]), at([strip.x + strip.w - 2, strip.y + 4, 0.8])],
      { size: 0.45, tone: "mid" }));

  // Etched capacity plate, the one engraved label on the figure.
  const label = { x: -36, y: BASE.y + 8, w: 72, d: 20, r: 2 };
  put("stand.label", [0, label.y + 10, 0.6],
    S(k.slabOf(label, 0, 1.2, P, 4, 0.4), { tone: "hi" }) +
    L(k.planOutline(k.insetPlan(label, 1.6), 1.2, P, 4), { tone: "faint" }) +
    [5, 10, 15].map((dy) => L(k.lineOnTop([label.x + 5, label.y + dy], [label.x + label.w - 5, label.y + dy], 1.3, P), { tone: "lo", free: true })).join("") +
    D([at([label.x + 3, label.y + 3, 1.3]), at([label.x + label.w - 3, label.y + 3, 1.3]),
       at([label.x + 3, label.y + label.d - 3, 1.3]), at([label.x + label.w - 3, label.y + label.d - 3, 1.3])],
      { size: 0.42, tone: "mid" }) +
    k.faceTextSvg(k.topMatrix([0, label.y + 13.4], 1.3, P, "x"), "20 kg", { size: 3, tone: "hi", anchor: "middle" }));

  // Small accessory junction block for the sense cable.
  const box = { x: -116, y: -42, w: 12, d: 11, r: 1.5 };
  put("stand.junction", [box.x + 6, box.y + 5.5, 1.5],
    S(k.slabOf(box, 0, 3, P, 3, 0.4), { tone: "mid" }) +
    L(k.planOutline(k.insetPlan(box, 1.6), 3, P, 3), { tone: "faint" }) +
    D([at([box.x + 3, box.y + 3, 3]), at([box.x + box.w - 3, box.y + box.d - 3, 3])], { size: 0.45, tone: "hi" }));
}

// --- Sense cable from the junction block to the dial pedestal ----------------
function cable() {
  layer("cable");
  put("stand.cable.run", [-92, -36, 3.4],
    k.wireSvg(at([-104, -36, 3]), at([-76.4, -36, 4]), { tone: "mid", size: 0.9 }));
  for (const x of [-98, -86]) {
    put(`stand.cable.clamp.${x}`, [x, -36, 3.2],
      S(k.slabOf({ x: x - 2, y: -38, w: 4, d: 4, r: 0.8 }, 0, 3.2, P, 2, 0.3), { tone: "lo" }) +
      D([at([x, -36, 3.3])], { size: 0.4, tone: "mid" }));
  }
  put("stand.cable.gland", [-76.4, -36, 4],
    S(k.cylinder(-76.4, -36, 2.4, 3, 2, P, 20), { tone: "hi", crease: "lo" }) +
    L(k.ring(-76.4, -36, 1.4, 5, P, 16), { tone: "lo" }));
}

// --- Weighing dial on a stepped pedestal -------------------------------------
function needleAt(mass) {
  const angle = -Math.PI * 0.75 + (Math.min(mass, DIAL_MAX) / DIAL_MAX) * Math.PI * 1.5;
  return k.lineOnTop(
    [DIAL.x - Math.sin(angle) * 2.4, DIAL.y + Math.cos(angle) * 2.4],
    [DIAL.x + Math.sin(angle) * (DIAL_R - 3), DIAL.y - Math.cos(angle) * (DIAL_R - 3)],
    DIAL_TOP + 0.4,
    P,
  );
}

function dial() {
  layer("dial");
  const { x, y } = DIAL;
  put("dial.contact", [x, y, 0.3], contact({ x: x - 7, y: y - 7, w: 14, d: 14, r: 3 }, 0.22), [], -1);
  put("dial.pedestal", [x, y, 2],
    S(k.cylinder(x, y, 6.4, 0, 4, P, 32), { tone: "lo" }) +
    L(k.ring(x, y, 5, 4, P, 28), { tone: "faint" }));
  put("dial.neck", [x, y, 6],
    S(k.cylinder(x, y, 4.2, 4, 4, P, 28), { tone: "mid" }) +
    L(k.sideArc(x, y, 4.2, 6, P, 20), { tone: "faint" }));
  put("dial.body", [x, y, 11],
    S(k.cylinder(x, y, DIAL_R, 8, 3, P, 64, 0.7), { tone: "hi", crease: "lo" }) +
    L(k.sideArc(x, y, DIAL_R, 10.5, P, 40), { tone: "faint" }));
  put("dial.bezel", [x, y, DIAL_TOP],
    L(k.knurl(x, y, DIAL_R, 11, DIAL_TOP, 80, P, 0.3), { tone: "lo" }) +
    L(k.ring(x, y, DIAL_R - 2, DIAL_TOP, P, 64), { tone: "lo" }) +
    L(k.ring(x, y, DIAL_R - 3.4, DIAL_TOP, P, 64), { tone: "faint" }));
  const ticks = k.radialTicks(x, y, DIAL_R - 3.2, 50, 5, DIAL_TOP, [1.2, 2.6], P);
  put("dial.ticks", [x, y, DIAL_TOP],
    L(ticks.minor, { tone: "lo" }) + L(ticks.major, { tone: "mid" }));
  put("dial.zero", [x, y - DIAL_R + 4.5, DIAL_TOP],
    L(k.lineOnTop([x - 1.4, y - DIAL_R + 4.6], [x + 1.4, y - DIAL_R + 4.6], DIAL_TOP, P), { tone: "hi" }) +
    k.faceTextSvg(k.topMatrix([x, y + 7.6], DIAL_TOP, P, "x"), "kg", { size: 2.4, tone: "mid", anchor: "middle" }));
  for (const yy of [-2.6, 2.6]) {
    put(`dial.crown.${yy}`, [x + DIAL_R, y + yy, 10],
      S(k.slabOf({ x: x + DIAL_R - 1, y: y + yy - 2, w: 5, d: 4, r: 1 }, 9, 4, P, 3, 0.4), { tone: "mid" }));
  }
  put("dial.needle", [x, y, DIAL_TOP + 0.4],
    L(needleAt(BAR_MASS), { tone: "lit", className: "needle" }) +
    L(k.lineOnTop([DIAL.x - Math.sin(-Math.PI * 0.75 + (BAR_MASS / DIAL_MAX) * Math.PI * 1.5) * 2.4,
      DIAL.y + Math.cos(-Math.PI * 0.75 + (BAR_MASS / DIAL_MAX) * Math.PI * 1.5) * 2.4],
      [DIAL.x + Math.sin(-Math.PI * 0.75 + (BAR_MASS / DIAL_MAX) * Math.PI * 1.5) * 2.4,
       DIAL.y - Math.cos(-Math.PI * 0.75 + (BAR_MASS / DIAL_MAX) * Math.PI * 1.5) * 2.4], DIAL_TOP + 0.4, P), { tone: "lit", className: "needle" }) +
    L(k.ring(x, y, 1.9, DIAL_TOP, P, 16), { tone: "lo" }) +
    D([at([x, y, DIAL_TOP + 0.5])], { size: 0.7, tone: "hi" }), [], 2);
}

// --- Two precision uprights with V-saddles ------------------------------------
function rest(x) {
  layer("rests");
  const foot = { x: x - 17, y: -22, w: 34, d: 44, r: 3 };
  put(`rest.${x}.contact`, [x, 0, 0.3], contact(foot, 0.22), [], -1);
  put(`rest.${x}.foot`, [x, 0, 2],
    S(k.slabOf(foot, 0, 4, P, 4, 0.5), { tone: "mid" }) +
    L(k.planOutline(k.insetPlan(foot, 2), 4, P, 4), { tone: "faint" }) +
    D([at([x - 12, -16, 4]), at([x + 12, -16, 4]), at([x - 12, 16, 4]), at([x + 12, 16, 4])],
      { size: 0.42, tone: "mid" }));
  put(`rest.${x}.flange`, [x, 0, 5],
    S(k.cylinder(x, 0, 9, 4, 2, P, 32), { tone: "lo" }) +
    D(G.dotsOf(G.frameAlong([x, 0, 6], [0, 0, 1]), 0, 6.6, 6, P, { all: true }).map(([px, py]) => [px, py]),
      { size: 0.4, tone: "mid" }));
  put(`rest.${x}.collar`, [x, 0, 9],
    S(k.cylinder(x, 0, 6.6, 6, 6, P, 32), { tone: "mid" }) +
    L(k.sideArc(x, 0, 6.6, 8, P, 24), { tone: "faint" }));
  put(`rest.${x}.post.lower`, [x, 0, 18],
    S(k.cylinder(x, 0, 5.2, 12, 12, P, 32, 0.4), { tone: "mid", crease: "none" }) +
    L(k.sideArc(x, 0, 5.2, 18, P, 20), { tone: "faint" }));
  put(`rest.${x}.index`, [x, 5.3, 22],
    D([18, 22, 26, 30, 34].map((z) => at([x, 5.3, z])), { size: 0.42, tone: "lo" }));
  // Clamp block breaks the post into two real segments.
  put(`rest.${x}.clamp`, [x, 0, 28],
    S(k.slabOf({ x: x - 8, y: -8, w: 16, d: 16, r: 2.4 }, 24, 8, P, 4, 0.6), { tone: "mid" }) +
    L(k.planOutline(k.insetPlan({ x: x - 8, y: -8, w: 16, d: 16, r: 2.4 }, 2), 32, P, 4), { tone: "faint" }) +
    D([at([x - 5, -5, 32]), at([x + 5, -5, 32])], { size: 0.45, tone: "mid" }));
  put(`rest.${x}.post.upper`, [x, 0, 34],
    S(k.cylinder(x, 0, 5.2, 32, 4, P, 32, 0.4), { tone: "mid", crease: "none" }));
  // Adjustment thumbscrew on the near face of the clamp.
  put(`rest.${x}.thumb.neck`, [x, 9.5, 28],
    S(k.slabOf({ x: x - 1.5, y: 8, w: 3, d: 3, r: 0.6 }, 26.5, 3, P, 2), { tone: "mid", crease: "none" }));
  put(`rest.${x}.thumb.head`, [x, 12, 28],
    S(k.cylinder(x, 12, 2.8, 25.5, 5, P, 24), { tone: "hi" }) +
    L(k.knurl(x, 12, 2.8, 25.5, 30.5, 22, P), { tone: "lo" }) +
    D([at([x, 12, 30.6])], { size: 0.5, tone: "hi" }));
  put(`rest.${x}.saddle`, [x, 0, 38],
    S(k.cylinder(x, 0, 8, 36, 4, P, 40, 0.5), { tone: "hi", crease: "lo" }) +
    L(k.sideArc(x, 0, 8, 38, P, 28), { tone: "faint" }));
  // V jaws: two pads either side of a 4-unit throat that the shaft sits in.
  for (const [jaw, y, padY] of [["left", -5, -2.4], ["right", 5, 2.4]]) {
    put(`rest.${x}.jaw.${jaw}`, [x, y, 43],
      S(k.slabOf({ x: x - 12, y: y - 3, w: 24, d: 6, r: 1.4 }, 40, 6, P, 3, 0.5), { tone: "hi", crease: "lo" }) +
      L(k.planOutline(k.insetPlan({ x: x - 12, y: y - 3, w: 24, d: 6, r: 1.4 }, 1.4), 46, P, 3), { tone: "faint" }));
    put(`rest.${x}.pad.${jaw}`, [x, padY, 43],
      S(k.slabOf({ x: x - 10, y: padY - 0.6, w: 20, d: 1.2, r: 0.4 }, 41, 4, P, 2), { tone: "lo", crease: "none" }));
  }
  put(`rest.${x}.pin`, [x, 0, 46],
    S(k.cylinder(x, 0, 2.4, 45, 1.4, P, 24), { tone: "lo" }) +
    D([at([x, 0, 46.5])], { size: 0.45, tone: "mid" }));
}

// --- Shaft, knurl zones, sleeves, end caps, index mark ------------------------
function shaft() {
  layer("shaft");
  put("bar.shaft", onBar(LENGTH / 2),
    S(G.solidOf([[0, 0], [0, SHAFT_R], [LENGTH, SHAFT_R], [LENGTH, 0]], F, P, { steps: 64, bevel: 0.5 }),
      { tone: "hi", crease: "lo", lit: false }));
  for (const [i, [s0, s1]] of [[51, 79], [111, 129], [LENGTH - 79, LENGTH - 51]].entries()) {
    put(`bar.knurl.${i}`, onBar((s0 + s1) / 2),
      k.fadedSvg(G.ribsOf(F, s0, s1, SHAFT_R + 0.05, 56, P, { fade: [0.12, 0.5] }), { tone: "lo" }) +
      L(G.arcOf(F, s0, SHAFT_R + 0.05, P, { least: 0.02 }), { tone: "faint" }) +
      L(G.arcOf(F, s1, SHAFT_R + 0.05, P, { least: 0.02 }), { tone: "faint" }));
  }
  for (const [i, s] of [0, LENGTH - 13].entries()) {
    put(`bar.sleeve.${i}`, onBar(s + 6.5),
      S(G.disc(s, s + 13, 2.5, F, P, { steps: 40, bevel: 0.4 }), { tone: "mid" }) +
      L(G.arcOf(F, s + 13, 2.5, P, { least: 0.02 }), { tone: "lo" }));
  }
  for (const [i, s] of [1.4, LENGTH - 1.4].entries()) {
    put(`bar.endcap.${i}`, onBar(s),
      S(G.disc(s - 1.4, s + 1.4, 3.4, F, P, { steps: 40, bevel: 0.5 }), { tone: "hi", crease: "lo" }) +
      L(G.circleOf(F, s + 1.4, 2.1, P, 32), { tone: "lo" }) +
      D(G.dotsOf(F, s + 1.4, 2.8, 6, P, { all: true }), { size: 0.35, tone: "mid" }));
  }
  // Centre index mark: a thin bright collar with a single witness line.
  put("bar.index", onBar(LENGTH / 2),
    S(G.disc(LENGTH / 2 - 0.6, LENGTH / 2 + 0.6, SHAFT_R + 0.18, F, P, { steps: 32, bevel: 0.2 }),
      { tone: "hi", crease: "lo" }) +
    L(G.ribsOf(F, LENGTH / 2 - 0.6, LENGTH / 2 + 0.6, SHAFT_R + 0.22, 12, P, { least: 0.2 }), { tone: "lo" }));
  // Shoulder rings where each grip zone steps back to the plain shaft.
  for (const [i, s] of [51, LENGTH - 51].entries()) {
    put(`bar.shoulder.${i}`, onBar(s),
      S(G.disc(s - 0.7, s + 0.7, SHAFT_R + 0.22, F, P, { steps: 32, bevel: 0.2 }), { tone: "mid" }));
  }
}

// --- Four stepped plates ------------------------------------------------------
function plates() {
  layer("plates");
  for (const { s0, s1, r } of PLATES) {
    const mid = (s0 + s1) / 2;
    put(`plate.${s0}.body`, onBar(mid),
      S(G.disc(s0, s1, r, F, P, { steps: 72, bevel: 0.9 }), { tone: "hi", crease: "lo" }));
    put(`plate.${s0}.rim`, onBar(mid),
      S(G.disc(s0 + 0.9, s1 - 0.9, r + 0.2, F, P, { steps: 72, bevel: 0.25 }), { tone: "mid" }) +
      L(G.arcOf(F, s0 + 0.9, r + 0.2, P, { least: 0.02 }), { tone: "faint" }) +
      L(G.arcOf(F, s1 - 0.9, r + 0.2, P, { least: 0.02 }), { tone: "faint" }));
    put(`plate.${s0}.hub`, onBar(s0 - 0.7),
      S(G.disc(s0 - 1.4, s0, r * 0.36, F, P, { steps: 40, bevel: 0.4 }), { tone: "mid" }) +
      L(G.circleOf(F, s0 - 1.4, r * 0.36 - 0.8, P, 40), { tone: "lo" }));
    put(`plate.${s0}.hubcap`, onBar(s0 - 1.1),
      S(G.disc(s0 - 1.4, s0 - 0.8, r * 0.2, F, P, { steps: 32, bevel: 0.25 }), { tone: "hi", crease: "lo" }));
    put(`plate.${s0}.faces`, onBar(s1),
      L(G.circleOf(F, s1, r - 1.6, P, 72), { tone: "lo" }) +
      L(G.circleOf(F, s1, r * 0.56, P, 56), { tone: "faint" }) +
      L(G.circleOf(F, s1, r * 0.34, P, 40), { tone: "lo" }));
    put(`plate.${s0}.bolts`, onBar(s1),
      D(G.dotsOf(F, s1, r * 0.62, 10, P, { all: true }), { size: 0.44, tone: "mid" }) +
      D(G.dotsOf(F, s1, r * 0.84, 16, P, { fade: [0.05, 0.45] }), { size: 0.34, tone: "lo" }));
    put(`plate.${s0}.ribs`, onBar(mid),
      k.fadedSvg(G.ribsOf(F, s0 + 1.2, s1 - 1.2, r + 0.28, 44, P, { fade: [0.1, 0.5] }), { tone: "lo" }));
  }
}

// --- Two quick-release collars ------------------------------------------------
function collars() {
  layer("collars");
  for (const s of [39, LENGTH - 44]) {
    put(`collar.${s}.band`, onBar(s + 3),
      S(G.ringBand(s, s + 6, SHAFT_R, 4.8, F, P, { steps: 40, bevel: 0.4 }), { tone: "mid" }) +
      L(G.arcOf(F, s, 4.8, P, { least: 0.02 }), { tone: "faint" }) +
      L(G.arcOf(F, s + 6, 4.8, P, { least: 0.02 }), { tone: "lo" }));
    put(`collar.${s}.grooves`, onBar(s + 3),
      L(G.arcOf(F, s + 1.6, 4.85, P, { least: 0.02 }), { tone: "lo" }) +
      L(G.arcOf(F, s + 4.4, 4.85, P, { least: 0.02 }), { tone: "lo" }));
    put(`collar.${s}.lever.base`, onBar(s + 3),
      S(G.solidOf([[0, 2.2], [0, 3.6], [4, 3.6], [4, 2.2]], G.frameAlong([BAR_FROM + s + 3, 0, BAR_Z + 4], [0, 1, 0]), P, { steps: 20, bevel: 0.2 }),
        { tone: "mid" }));
    put(`collar.${s}.lever.arm`, onBar(s + 3),
      S(k.slabOf({ x: BAR_FROM + s + 1.8, y: 4.4, w: 2.4, d: 8, r: 0.8 }, BAR_Z + 2.4, 2.4, P, 2, 0.3),
        { tone: "hi", crease: "lo" }));
    put(`collar.${s}.lever.knob`, onBar(s + 3),
      S(k.cylinder(BAR_FROM + s + 3, 13.2, 2.6, BAR_Z + 1.8, 4, P, 24), { tone: "hi" }) +
      L(k.knurl(BAR_FROM + s + 3, 13.2, 2.6, BAR_Z + 1.8, BAR_Z + 5.8, 22, P), { tone: "lo" }));
    put(`collar.${s}.screw`, onBar(s + 3),
      S(k.cylinder(BAR_FROM + s + 3, -4.6, 2.2, BAR_Z + 2.6, 4, P, 20), { tone: "mid" }) +
      L(k.knurl(BAR_FROM + s + 3, -4.6, 2.2, BAR_Z + 2.6, BAR_Z + 6.6, 18, P), { tone: "lo" }) +
      D([at([BAR_FROM + s + 3, -4.6, BAR_Z + 6.7])], { size: 0.45, tone: "hi" }));
  }
}

// --- Assemble in physical painter's order ------------------------------------
base();
cable();
dial();
rest(-REST_X);
rest(REST_X);
shaft();
plates();
collars();

const body = Object.values(layers).map((group) => `<g>${group.join("")}</g>`);

const svg = k.figureSvg({
  width: W,
  height: H,
  label:
    "A hero isometric drawing of an Olympic barbell on a precision weigh stand: a machined grooved base with ruler, label plate and dial; two uprights with V-saddles and adjustment screws; a knurled shaft with four stepped plates and two quick-release collars.",
  body,
});

const NEEDLES = Array.from({ length: 21 }, (_, i) => needleAt(i * 2.5));
const live = `
const readout = document.querySelector("[data-readout]");
const stage = document.querySelector(".iso-stage");
const needle = stage.querySelector(".needle");
const needles = ${JSON.stringify(NEEDLES)};
const still = matchMedia("(prefers-reduced-motion: reduce)");
const mass = ${BAR_MASS}, max = ${DIAL_MAX};
const lines = [
  "20 kg bar · 300 kg capacity",
  "SPOR NATION Pro · chrome steel",
  "knurled grip · precision bearings"
];
let index = 0, timer = 0, visible = false, shown = 0, frame = 0, last = 0;
function write() { const t = lines[index % lines.length]; if (readout.textContent !== t) readout.textContent = t; }
function paint() {
  const step = Math.round(shown / max * (needles.length - 1));
  const d = needles[Math.max(0, Math.min(needles.length - 1, step))];
  stage.querySelectorAll(".needle").forEach((n) => { if (n.getAttribute("d") !== d) n.setAttribute("d", d); });
  stage.setAttribute("aria-valuetext", "Bar mass " + shown.toFixed(1) + " of " + max + " kilograms");
}
function tick(now) {
  const dt = last ? Math.min((now - last) / 1000, 1 / 30) : 1 / 60;
  last = now;
  shown += (mass - shown) * (1 - Math.exp(-dt / 0.32));
  if (Math.abs(mass - shown) < 0.05) shown = mass;
  paint();
  frame = shown !== mass && visible ? requestAnimationFrame(tick) : 0;
}
function run() { if (!frame && shown !== mass && visible) { last = 0; frame = requestAnimationFrame(tick); } }
function schedule() { clearTimeout(timer); if (!still.matches && visible) timer = setTimeout(() => { index += 1; write(); schedule(); }, 2800); }
new IntersectionObserver((entries) => {
  visible = entries[entries.length - 1].isIntersecting;
  if (visible) { run(); schedule(); } else clearTimeout(timer);
}, { rootMargin: "120px 0px" }).observe(stage);
stage.addEventListener("pointerenter", () => clearTimeout(timer));
stage.addEventListener("pointerleave", schedule);
stage.addEventListener("focusin", () => clearTimeout(timer));
stage.addEventListener("focusout", schedule);
if (still.matches) { shown = mass; paint(); }
write();
`;

const card = k.plateHtml({
  fig: "Fig 01 · Hero",
  title: "Olympic barbell",
  hint: "20 kg bar · 300 kg capacity",
  readout: "20 kg bar · 300 kg capacity",
  keys: [
    { mark: "lit", label: "The dial needle: the bar's own mass on the load cell" },
    { mark: "raised", label: "Machined stand: V-saddles, ruler, stepped plates and collars" },
  ],
  caption:
    "A 20 kg steel bar carried on two adjustable V-saddles. Three knurled grip zones and a centre index mark divide the shaft; four stepped plates with raised hubs, rim grooves and bolt circles are locked by two quick-release collars. The load dial reads the bar's mass while the stand's ruler and etched plate carry its ratings.",
  body: `${SKIN}<style>.iso .needle{stroke-width:1.15px}</style><div class="iso-stage" tabindex="0" role="img" aria-label="Detailed hero isometric drawing of an Olympic barbell on a precision weigh stand">${svg}</div>`,
});

writeFileSync(
  join(HERE, THEME === "light" ? "hero-barbell-light.html" : "hero-barbell.html"),
  k.pageHtml({ title: "Spor Nation — Olympic barbell (hero)", theme: THEME, body: card, script: live, width: 700 }),
);
console.log("wrote hero-barbell.html with", rec.items.length, "recorded parts");
