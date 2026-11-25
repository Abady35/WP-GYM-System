import { k, G, A, environment, recorder, makeBase, buildFigure } from "../lib.mjs";
const THEME = process.argv.includes("--light") ? "light" : "dark";

// A power / squat rack: four bolted uprights, a pull-up bar, a loaded barbell
// in two J-cups, spotter arms and diagonal side braces.
const BASE = { x: -150, y: -74, w: 300, d: 148, r: 9 };
const UX = 116, UY = 44, UH = 5, TOP = 116;
const BAR_Y = 58, BAR_Z = 80, BAR_FROM = -150, BAR_TO = 150;
const BF = G.frameAlong([BAR_FROM, BAR_Y, BAR_Z], [1, 0, 0]);
const BLEN = BAR_TO - BAR_FROM;

const e = environment(640, 400, [
  ...k.boxCorners(BASE, -16, 0),
  [-UX, -UY, TOP + 10], [UX, -UY, TOP + 10],
  [-UX, UY, TOP + 10], [UX, UY, TOP + 10],
  [BAR_FROM, BAR_Y, BAR_Z + 26], [BAR_TO, BAR_Y, BAR_Z + 26],
]);
const { P, at, S, L, D } = e;
const { R: rec, put, layers, layer } = recorder(P);

function brace(from, to, r, tone = "mid") {
  const d = G.sub3(to, from);
  const len = G.len3(d);
  const F2 = G.frameAlong(from, d);
  const profile = [[0, 0], [0, r], [len, r], [len, 0]];
  return {
    svg: S(G.solidOf(profile, F2, P, { steps: 20, bevel: 0.3 }), { tone }),
    shape: A.solid(F2, profile),
  };
}

layer("base");
put("rack.base", [0, 0, -5], makeBase(e, { BASE, label: "300 kg" }), [A.slab(BASE, -10, 10)]);

layer("uprights");
for (const sx of [-1, 1]) {
  for (const sy of [-1, 1]) {
    const x = sx * UX, y = sy * UY;
    const post = { x: x - UH, y: y - UH, w: UH * 2, d: UH * 2, r: 1.2 };
    // Welded foot collar and the full-height square mast.
    put(`rack.post.foot.${x}.${y}`, [x, y, 5],
      S(k.slabOf({ x: x - 8, y: y - 8, w: 16, d: 16, r: 2 }, 0, 5, P, 3, 0.5), { tone: "lo" }) +
      L(k.ring(x, y, 5.6, 5, P, 20), { tone: "lo" }) +
      D([at([x - 5, y - 5, 5.2]), at([x + 5, y + 5, 5.2])], { size: 0.45 }),
      [A.slab({ x: x - 8, y: y - 8, w: 16, d: 16, r: 2 }, 0, 5)]);
    put(`rack.post.${x}.${y}`, [x, y, TOP / 2],
      S(k.slabOf(post, 5, TOP - 5, P, 4, 0.7), { tone: "mid", inner: L(k.sideSeam(post, TOP - 16, P, 4), { tone: "faint" }) }) +
      L(k.lineOnTop([x - UH + 1, y - UH + 1], [x + UH - 1, y - UH + 1], TOP, P), { tone: "lo" }),
      [A.slab(post, 5, TOP - 5)]);
    // Indexed bolt holes on the two faces that face the viewer.
    const holes = [];
    for (let z = 16; z <= TOP - 8; z += 10) {
      holes.push(at([x, y + UH + 0.2, z]));
      holes.push(at([x + UH + 0.2, y, z]));
    }
    put(`rack.post.holes.${x}.${y}`, [x, y, TOP / 2],
      D(holes, { size: 0.5, tone: "lo" }) +
      [34, 64, 94].map((z) => L(k.sideRing([x, y + UH + 0.3, z], 2.6, "y", P, 18), { tone: "lo" })).join("") +
      [34, 64, 94].map((z) => L(k.sideRing([x + UH + 0.3, y, z], 2.6, "x", P, 18), { tone: "lo" })).join(""),
      [], 0.4);
    put(`rack.post.cap.${x}.${y}`, [x, y, TOP + 1.5],
      S(k.slabOf({ x: x - 7, y: y - 7, w: 14, d: 14, r: 2 }, TOP, 3, P, 4, 0.6), { tone: "hi", crease: "lo" }) +
      L(k.ring(x, y, 4.2, TOP + 3, P, 24), { tone: "lo" }) +
      D([at([x - 4.5, y - 4.5, TOP + 3.2]), at([x + 4.5, y + 4.5, TOP + 3.2])], { size: 0.45 }),
      [A.slab({ x: x - 7, y: y - 7, w: 14, d: 14, r: 2 }, TOP, 3)]);
  }
}

layer("frame");
// Top side beams tie front and back uprights together at each end.
for (const x of [-UX, UX]) {
  const plan = { x: x - 4, y: -UY, w: 8, d: UY * 2, r: 2 };
  put(`rack.side.beam.${x}`, [x, 0, TOP - 8],
    S(k.slabOf(plan, TOP - 12, 7, P, 3, 0.5), { tone: "mid" }) +
    L(k.sideSeam(plan, TOP - 8, P, 3), { tone: "faint" }) +
    D([at([x, -UY + 6, TOP - 4.5]), at([x, UY - 6, TOP - 4.5])], { size: 0.45 }),
    [A.slab(plan, TOP - 12, 7)]);
}
// Rear crossbeam closes the top rectangle.
put("rack.rear.beam", [0, -UY, TOP - 8],
  S(k.slabOf({ x: -UX, y: -UY - 4, w: UX * 2, d: 8, r: 2 }, TOP - 12, 7, P, 3, 0.5), { tone: "mid" }) +
  D([-90, -30, 30, 90].map((x) => at([x, -UY, TOP - 4.5])), { size: 0.45 }),
  [A.slab({ x: -UX, y: -UY - 4, w: UX * 2, d: 8, r: 2 }, TOP - 12, 7)]);
// Lower rear tie bar and the diagonal braces that stop the rack racking.
put("rack.rear.tie", [0, -UY, 22],
  S(k.slabOf({ x: -UX, y: -UY - 3, w: UX * 2, d: 6, r: 1.5 }, 20, 6, P, 3, 0.4), { tone: "lo" }) +
  D([-90, 0, 90].map((x) => at([x, -UY, 26])), { size: 0.45 }),
  [A.slab({ x: -UX, y: -UY - 3, w: UX * 2, d: 6, r: 1.5 }, 20, 6)]);
for (const x of [-UX, UX]) {
  const b = brace([x, -UY + 4, 24], [x, UY - 4, TOP - 16], 2.4);
  put(`rack.brace.side.${x}`, [x, 0, TOP / 2], b.svg, [b.shape]);
  put(`rack.brace.gusset.${x}`, [x, UY - 8, TOP - 16],
    S(k.slabOf({ x: x - 6, y: UY - 11, w: 12, d: 12, r: 2 }, TOP - 20, 6, P, 3, 0.5), { tone: "hi" }) +
    D([at([x, UY - 6, TOP - 13.5])], { size: 0.5 }),
    [A.slab({ x: x - 6, y: UY - 11, w: 12, d: 12, r: 2 }, TOP - 20, 6)]);
}
const backBrace = brace([-UX + 5, -UY, 26], [UX - 5, -UY, TOP - 18], 2.2);
put("rack.brace.back", [0, -UY, TOP / 2], backBrace.svg, [backBrace.shape]);

// Pull-up bar: a round crossbar with a knurled centre and bolted end collars.
const PU = G.frameAlong([-UX - 6, UY, TOP + 8], [1, 0, 0]);
const PULEN = (UX + 6) * 2;
put("rack.pullup.bar", [0, UY, TOP + 8],
  S(G.solidOf([[0, 0], [0, 2.4], [PULEN, 2.4], [PULEN, 0]], PU, P, { steps: 40, bevel: 0.5 }), { tone: "hi", crease: "lo" }) +
  k.fadedSvg(G.ribsOf(PU, PULEN / 2 - 22, PULEN / 2 + 22, 2.45, 60, P, { fade: [0.12, 0.5] }), { tone: "lo" }) +
  k.fadedSvg(G.ribsOf(PU, 14, 34, 2.45, 32, P, { fade: [0.12, 0.5] }), { tone: "lo" }) +
  k.fadedSvg(G.ribsOf(PU, PULEN - 34, PULEN - 14, 2.45, 32, P, { fade: [0.12, 0.5] }), { tone: "lo" }),
  [A.solid(PU, [[0, 0], [0, 2.4], [PULEN, 2.4], [PULEN, 0]])]);
for (const s of [6, PULEN - 12]) {
  const c = G.add3(PU.o, G.mul3(PU.a, s + 3));
  put(`rack.pullup.collar.${s}`, [c[0] - (UX + 6), UY, TOP + 8],
    S(G.ringBand(s, s + 6, 2.4, 4.4, PU, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }) +
    D(G.dotsOf(PU, s + 3, 3.5, 6, P, { all: true }), { size: 0.4, tone: "lo" }),
    [A.ring(PU, s, s + 6, 2.4, 4.4)]);
}
for (const x of [-UX, UX]) {
  put(`rack.pullup.mount.${x}`, [x, UY, TOP + 8],
    S(k.slabOf({ x: x - 6, y: UY - 6, w: 12, d: 12, r: 2 }, TOP, 8, P, 3, 0.5), { tone: "mid" }) +
    L(k.ring(x, UY, 4.4, TOP + 8, P, 24), { tone: "lo" }) +
    D([at([x - 4, UY - 4, TOP + 8.2]), at([x + 4, UY + 4, TOP + 8.2])], { size: 0.45 }),
    [A.slab({ x: x - 6, y: UY - 6, w: 12, d: 12, r: 2 }, TOP, 8)]);
}

layer("hooks");
// J-cups and locking pins on the two front uprights.
for (const x of [-UX, UX]) {
  put(`rack.jcup.sleeve.${x}`, [x, UY, BAR_Z - 4],
    S(k.slabOf({ x: x - 7, y: UY - 8, w: 14, d: 16, r: 2 }, BAR_Z - 12, 10, P, 3, 0.5), { tone: "mid" }) +
    L(k.ring(x, UY + 8, 3, BAR_Z - 2, P, 18), { tone: "lo" }) +
    D([at([x - 4, UY + 8, BAR_Z - 1.8]), at([x + 4, UY + 8, BAR_Z - 1.8])], { size: 0.45 }),
    [A.slab({ x: x - 7, y: UY - 8, w: 14, d: 16, r: 2 }, BAR_Z - 12, 10)]);
  put(`rack.jcup.arm.${x}`, [x, UY + 10, BAR_Z - 3],
    S(k.slabOf({ x: x - 4, y: UY + 4, w: 8, d: 12, r: 1.5 }, BAR_Z - 6, 5, P, 3, 0.4), { tone: "hi" }) +
    D([at([x, UY + 6, BAR_Z - 0.5]), at([x, UY + 14, BAR_Z - 0.5])], { size: 0.45 }),
    [A.slab({ x: x - 4, y: UY + 4, w: 8, d: 12, r: 1.5 }, BAR_Z - 6, 5)]);
  put(`rack.jcup.cradle.${x}`, [x, BAR_Y, BAR_Z - 2],
    S(k.slabOf({ x: x - 6, y: BAR_Y - 5, w: 12, d: 10, r: 1.5 }, BAR_Z - 6, 2.6, P, 3, 0.4), { tone: "hi", crease: "lo" }) +
    S(k.slabOf({ x: x - 6, y: BAR_Y - 5, w: 2.2, d: 10, r: 0.8 }, BAR_Z - 3.4, 7, P, 2, 0.3), { tone: "hi" }) +
    S(k.slabOf({ x: x + 3.8, y: BAR_Y - 5, w: 2.2, d: 10, r: 0.8 }, BAR_Z - 3.4, 7, P, 2, 0.3), { tone: "hi" }) +
    D([at([x - 4.5, BAR_Y, BAR_Z - 3.3]), at([x + 4.5, BAR_Y, BAR_Z - 3.3])], { size: 0.45 }),
    [A.slab({ x: x - 6, y: BAR_Y - 5, w: 12, d: 10, r: 1.5 }, BAR_Z - 6, 10)]);
  put(`rack.jcup.pin.${x}`, [x + 9, UY, BAR_Z - 4],
    S(k.cylinder(x + 9, UY, 2.4, BAR_Z - 5, 9, P, 24), { tone: "hi" }) +
    L(k.knurl(x + 9, UY, 2.4, BAR_Z - 3, BAR_Z + 3, 24, P), { tone: "lo" }) +
    S(k.cylinder(x + 9, UY, 3.2, BAR_Z + 4, 2.2, P, 24), { tone: "mid" }) +
    D([at([x + 9, UY, BAR_Z + 6.2])], { size: 0.5, tone: "hi" }),
    [A.cylinder(x + 9, UY, 2.4, BAR_Z - 5, 11)]);
}

layer("spotters");
// Safety spotter arms reach back into the rack at hip height.
for (const x of [-UX, UX]) {
  put(`rack.spotter.sleeve.${x}`, [x, UY, 34],
    S(k.slabOf({ x: x - 7, y: UY - 8, w: 14, d: 16, r: 2 }, 26, 12, P, 3, 0.5), { tone: "mid" }) +
    L(k.ring(x, UY - 8, 3, 38, P, 18), { tone: "lo" }),
    [A.slab({ x: x - 7, y: UY - 8, w: 14, d: 16, r: 2 }, 26, 12)]);
  put(`rack.spotter.arm.${x}`, [x, 16, 34],
    S(k.slabOf({ x: x - 4.5, y: -12, w: 9, d: 52, r: 2 }, 30, 6, P, 3, 0.5), { tone: "hi", crease: "lo" }) +
    L(k.sideSeam({ x: x - 4.5, y: -12, w: 9, d: 52, r: 2 }, 33, P, 3), { tone: "faint" }) +
    D([-4, 18, 34].map((y) => at([x, y, 36.2])), { size: 0.45 }),
    [A.slab({ x: x - 4.5, y: -12, w: 9, d: 52, r: 2 }, 30, 6)]);
  put(`rack.spotter.lip.${x}`, [x, -12, 38],
    S(k.slabOf({ x: x - 5.5, y: -14, w: 11, d: 5, r: 1.5 }, 36, 8, P, 3, 0.4), { tone: "hi" }) +
    D([at([x, -11.5, 44.2])], { size: 0.5, tone: "lo" }),
    [A.slab({ x: x - 5.5, y: -14, w: 11, d: 5, r: 1.5 }, 36, 8)]);
}

layer("storage");
// Weight horns on the rear uprights, each with a stored bumper plate and collar.
for (const x of [-UX, UX]) {
  const horn = G.frameAlong([x, -UY - 5, 46], [0, -1, 0]);
  put(`rack.horn.${x}`, [x, -UY - 15, 46],
    S(G.solidOf([[0, 0], [0, 2.2], [20, 2.2], [20, 0]], horn, P, { steps: 28, bevel: 0.4 }), { tone: "mid" }) +
    S(G.disc(17, 20, 3.6, horn, P, { steps: 28, bevel: 0.4 }), { tone: "hi" }) +
    D(G.dotsOf(horn, 17, 2.6, 6, P, { all: true }), { size: 0.4, tone: "lo" }),
    [A.solid(horn, [[0, 0], [0, 2.2], [20, 2.2], [20, 0]])]);
  put(`rack.horn.plate.${x}`, [x, -UY - 15, 46],
    S(G.disc(10, 16, 13, horn, P, { steps: 48, bevel: 0.7 }), { tone: "hi", crease: "lo" }) +
    L(G.circleOf(horn, 10, 10.4, P, 44), { tone: "lo" }) +
    S(G.disc(9, 10, 4, horn, P, { steps: 28, bevel: 0.3 }), { tone: "mid" }) +
    D(G.dotsOf(horn, 10, 11.6, 8, P, { all: true }), { size: 0.42, tone: "mid" }),
    [A.disc(horn, 10, 16, 13)]);
}

layer("bar");
// The barbell: chrome shaft, three knurled zones, sleeves and four plates.
put("bar.shaft", [0, BAR_Y, BAR_Z],
  S(G.solidOf([[0, 0], [0, 1.8], [BLEN, 1.8], [BLEN, 0]], BF, P, { steps: 64, bevel: 0.5 }), { tone: "hi", crease: "lo", lit: true }) +
  [[70, 100], [BLEN / 2 - 15, BLEN / 2 + 15], [BLEN - 100, BLEN - 70]]
    .map(([a, b]) => k.fadedSvg(G.ribsOf(BF, a, b, 1.85, 52, P, { fade: [0.12, 0.5] }), { tone: "lo" })).join(""),
  [A.solid(BF, [[0, 0], [0, 1.8], [BLEN, 1.8], [BLEN, 0]])]);
for (const [s0, s1] of [[0, 3], [BLEN - 3, BLEN]]) {
  put(`bar.sleeve.${s0}`, [s0 + 1.5 - BLEN / 2, BAR_Y, BAR_Z],
    S(G.disc(s0, s1, 2.7, BF, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }),
    [A.disc(BF, s0, s1, 2.7)]);
}
for (const s of [1.2, BLEN - 1.2]) {
  put(`bar.endcap.${s}`, [s - BLEN / 2, BAR_Y, BAR_Z],
    S(G.disc(s - 1.2, s + 1.2, 3.4, BF, P, { steps: 40, bevel: 0.5 }), { tone: "hi", crease: "lo" }) +
    L(G.circleOf(BF, s + 1.2, 2.2, P, 32), { tone: "lo" }),
    [A.disc(BF, s - 1.2, s + 1.2, 3.4)]);
}
const PLATES = [[4, 14, 25], [18, 26, 20], [BLEN - 26, BLEN - 18, 20], [BLEN - 14, BLEN - 4, 25]];
for (const [s0, s1, r] of PLATES) {
  const rim = s0 < BLEN / 2 ? s1 - 0.8 : s0 + 0.8;
  put(`bar.plate.${s0}`, [s0 + (s1 - s0) / 2 - BLEN / 2, BAR_Y, BAR_Z],
    S(G.disc(s0, s1, r, BF, P, { steps: 72, bevel: 0.9 }), { tone: "hi", crease: "lo" }) +
    L(G.circleOf(BF, rim, r - 2.6, P, 56), { tone: "lo" }) +
    S(G.disc(s0 - 1.2, s0, r * 0.34, BF, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }) +
    k.fadedSvg(G.ribsOf(BF, s0 + 1.2, s1 - 1.2, r + 0.05, 40, P, { fade: [0.1, 0.45] }), { tone: "lo" }) +
    D(G.dotsOf(BF, rim, r * 0.62, 8, P, { all: true }), { size: 0.42, tone: "mid" }),
    [A.disc(BF, s0, s1, r)]);
}
for (const s of [28, BLEN - 32]) {
  put(`bar.collar.${s}`, [s + 3 - BLEN / 2, BAR_Y, BAR_Z],
    S(G.ringBand(s, s + 6, 1.8, 4.6, BF, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }) +
    S(k.cylinder(BAR_FROM + s + 3, BAR_Y, 2.4, BAR_Z + 4, 5, P, 22), { tone: "hi" }) +
    L(k.knurl(BAR_FROM + s + 3, BAR_Y, 2.4, BAR_Z + 5.4, BAR_Z + 8.6, 22, P), { tone: "lo" }),
    [A.ring(BF, s, s + 6, 1.8, 4.6)]);
}

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);
buildFigure({
  name: "rack", fig: "Fig 07", title: "Power rack", W: 640, H: 400, theme: THEME,
  hint: "300 kg · 4 uprights · 2 J-cups", readout: "300 kg · 4 uprights · 2 J-cups",
  keys: [{ mark: "lit", label: "Knurled bar and loaded plates" }, { mark: "raised", label: "Bolted uprights, J-cups and spotter arms" }],
  caption: "A bolted power rack. Four indexed uprights carry a knurled pull-up bar, a loaded barbell resting in two locking J-cups, height-adjustable spotter arms and diagonal braces that keep the frame square.",
  label: "Detailed isometric drawing of a squat rack with four uprights, pull-up bar, J-cups, barbell with plates and safety spotter arms.", body,
});
