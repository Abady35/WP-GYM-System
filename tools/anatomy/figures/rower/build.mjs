import { k, G, A, environment, recorder, makeBase, buildFigure } from "../lib.mjs";
const THEME = process.argv.includes("--light") ? "light" : "dark";

// A dual-rail rowing ergometer: flywheel cage, chain and handle, sliding seat,
// footplates and a T-shaped rear stabilizer.
const BASE = { x: -158, y: -68, w: 316, d: 136, r: 9 };
const RAIL_Z = 36, X0 = -132, X1 = 132;
const FW_X = -112, FW_Z = 50, FW_R = 24;
const FW = G.frameAlong([FW_X, 0, FW_Z], [1, 0, 0]);
const HF = G.frameAlong([-42, 0, 42], [0, 1, 0]);

const e = environment(640, 400, [
  ...k.boxCorners(BASE, -16, 0),
  [X0, -12, RAIL_Z + 10], [X1, 12, RAIL_Z + 10],
  [FW_X, -FW_R, FW_Z + FW_R + 8], [FW_X, FW_R, FW_Z + FW_R + 8],
  [-42, -18, 46], [-42, 18, 46],
]);
const { P, at, S, L, D } = e;
const { R: rec, put, layers, layer } = recorder(P);

layer("base");
put("rower.base", [0, 0, -5], makeBase(e, { BASE, label: "500 m" }), [A.slab(BASE, -10, 10)]);

layer("legs");
// Front A-frame under the flywheel.
for (const y of [-17, 17]) {
  put(`rower.front.foot.${y}`, [FW_X, y, 3],
    S(k.cylinder(FW_X, y, 6, 0, 3, P, 24), { tone: "lo" }) +
    L(k.ring(FW_X, y, 4, 3, P, 20), { tone: "lo" }),
    [A.cylinder(FW_X, y, 6, 0, 3)]);
  put(`rower.front.leg.${y}`, [FW_X, y, 18],
    S(k.slabOf({ x: FW_X - 6, y: y - 4, w: 12, d: 8, r: 2 }, 3, 27, P, 3, 0.5), { tone: "mid" }) +
    L(k.sideSeam({ x: FW_X - 6, y: y - 4, w: 12, d: 8, r: 2 }, 24, P, 3), { tone: "faint" }) +
    D([at([FW_X, y + 4, 26])], { size: 0.45 }),
    [A.slab({ x: FW_X - 6, y: y - 4, w: 12, d: 8, r: 2 }, 3, 27)]);
}
put("rower.front.crossbar", [FW_X, 0, 12],
  S(k.slabOf({ x: FW_X - 5, y: -17, w: 10, d: 34, r: 2 }, 9, 6, P, 3, 0.4), { tone: "lo" }) +
  D([at([FW_X, -12, 15.2]), at([FW_X, 12, 15.2])], { size: 0.45 }),
  [A.slab({ x: FW_X - 5, y: -17, w: 10, d: 34, r: 2 }, 9, 6)]);
// Rear T-stabilizer: post, transverse foot bar and rubber end caps.
put("rower.rear.post", [124, 0, 20],
  S(k.slabOf({ x: 120, y: -5, w: 8, d: 10, r: 2 }, 6, 28, P, 3, 0.5), { tone: "mid" }) +
  L(k.sideSeam({ x: 120, y: -5, w: 8, d: 10, r: 2 }, 28, P, 3), { tone: "faint" }),
  [A.slab({ x: 120, y: -5, w: 8, d: 10, r: 2 }, 6, 28)]);
put("rower.rear.foot", [124, 0, 4],
  S(k.slabOf({ x: 116, y: -42, w: 16, d: 84, r: 4 }, 2, 5, P, 4, 0.6), { tone: "mid" }) +
  D([-32, -16, 16, 32].map((y) => at([124, y, 7.2])), { size: 0.45 }),
  [A.slab({ x: 116, y: -42, w: 16, d: 84, r: 4 }, 2, 5)]);
for (const y of [-38, 38]) {
  put(`rower.rear.cap.${y}`, [124, y, 2],
    S(k.cylinder(124, y, 6.2, 0, 4, P, 24), { tone: "lo" }) +
    L(k.ring(124, y, 3.6, 4, P, 20), { tone: "lo" }),
    [A.cylinder(124, y, 6.2, 0, 4)]);
}

layer("rails");
// Two parallel monorails with a recessed chain channel and cross ties.
for (const y of [-9, 9]) {
  const plan = { x: X0, y: y - 3.5, w: X1 - X0, d: 7, r: 1.5 };
  put(`rower.rail.${y}`, [0, y, RAIL_Z],
    S(k.slabOf(plan, RAIL_Z - 5, 6, P, 3, 0.5), { tone: "mid" }) +
    S(k.slabOf({ x: X0 + 2, y: y - 2.2, w: X1 - X0 - 4, d: 4.4, r: 1 }, RAIL_Z + 1, 1.4, P, 3, 0.4), { tone: "hi", crease: "lo" }) +
    D([X0 + 8, -40, 40, X1 - 8].map((x) => at([x, y, RAIL_Z + 2.5])), { size: 0.45 }),
    [A.slab(plan, RAIL_Z - 5, 8)]);
}
put("rower.chain.channel", [0, 0, RAIL_Z - 2],
  S(k.slabOf({ x: X0 + 6, y: -4, w: X1 - X0 - 12, d: 8, r: 1 }, RAIL_Z - 4, 2, P, 3, 0.3), { tone: "lo" }) +
  L(k.lineOnTop([X0 + 8, 0], [X1 - 8, 0], RAIL_Z - 2, P), { tone: "faint" }),
  [A.slab({ x: X0 + 6, y: -4, w: X1 - X0 - 12, d: 8, r: 1 }, RAIL_Z - 4, 2)]);
for (const x of [-60, 72]) {
  put(`rower.rail.tie.${x}`, [x, 0, RAIL_Z - 7],
    S(k.slabOf({ x: x - 3, y: -14, w: 6, d: 28, r: 1 }, RAIL_Z - 10, 6, P, 3, 0.4), { tone: "lo" }) +
    D([at([x, -11, RAIL_Z - 3.8]), at([x, 11, RAIL_Z - 3.8])], { size: 0.45 }),
    [A.slab({ x: x - 3, y: -14, w: 6, d: 28, r: 1 }, RAIL_Z - 10, 6)]);
}
for (const x of [X0 + 2, X1 - 6]) {
  for (const y of [-9, 9]) {
    put(`rower.stop.${x}.${y}`, [x, y, RAIL_Z + 4],
      S(k.slabOf({ x: x - 3, y: y - 4, w: 6, d: 8, r: 1.5 }, RAIL_Z + 2, 5, P, 3, 0.4), { tone: "hi" }) +
      L(k.ring(x, y, 2, RAIL_Z + 7, P, 16), { tone: "lo" }) +
      D([at([x, y, RAIL_Z + 7.2])], { size: 0.45, tone: "mid" }),
      [A.slab({ x: x - 3, y: y - 4, w: 6, d: 8, r: 1.5 }, RAIL_Z + 2, 5)]);
  }
}

layer("seat");
// Sliding seat: four bushings straddle the rails under a contoured pan.
for (const x of [22 - 18, 22 + 18]) {
  for (const y of [-9, 9]) {
    put(`rower.seat.bushing.${x}.${y}`, [x, y, RAIL_Z + 3],
      S(k.slabOf({ x: x - 5, y: y - 6, w: 10, d: 12, r: 2 }, RAIL_Z + 1, 5, P, 3, 0.4), { tone: "lo" }) +
      L(k.ring(x, y, 2.6, RAIL_Z + 6, P, 18), { tone: "lo" }) +
      D([at([x - 3, y - 4, RAIL_Z + 6.2]), at([x + 3, y + 4, RAIL_Z + 6.2])], { size: 0.45 }),
      [A.slab({ x: x - 5, y: y - 6, w: 10, d: 12, r: 2 }, RAIL_Z + 1, 5)]);
  }
}
put("rower.seat.pan", [22, 0, RAIL_Z + 9],
  S(k.slabOf({ x: -4, y: -23, w: 52, d: 46, r: 7 }, RAIL_Z + 6, 4, P, 5, 0.6), { tone: "mid" }) +
  L(k.sideSeam({ x: -4, y: -23, w: 52, d: 46, r: 7 }, RAIL_Z + 8, P, 5), { tone: "faint" }),
  [A.slab({ x: -4, y: -23, w: 52, d: 46, r: 7 }, RAIL_Z + 6, 4)]);
put("rower.seat.pad", [22, 0, RAIL_Z + 13],
  S(k.slabOf({ x: 0, y: -19, w: 44, d: 38, r: 6 }, RAIL_Z + 10, 3, P, 5, 0.8), { tone: "hi", crease: "lo" }) +
  L(k.planOutline(k.insetPlan({ x: 0, y: -19, w: 44, d: 38, r: 6 }, 4), RAIL_Z + 13, P), { tone: "lo" }) +
  L(k.lineOnTop([22, -15], [22, 15], RAIL_Z + 13.2, P), { tone: "faint" }) +
  D([at([6, -13, RAIL_Z + 13.3]), at([38, 13, RAIL_Z + 13.3])], { size: 0.45 }),
  [A.slab({ x: 0, y: -19, w: 44, d: 38, r: 6 }, RAIL_Z + 10, 3)]);

layer("flywheel");
// Rear wall of the fan cage.
put("rower.fly.back", [FW_X - 5, 0, FW_Z],
  S(G.disc(-8, -5, FW_R, FW, P, { steps: 72, bevel: 0.8 }), { tone: "mid" }) +
  `<path class="iso-fill" d="${G.disc(-4.6, -4, 19, FW, P, { steps: 64 }).fill}"/>` +
  L(G.circleOf(FW, -4, 19, P, 56), { tone: "lo" }) +
  L(G.circleOf(FW, -5, FW_R - 3, P, 56), { tone: "lo" }) +
  D(G.dotsOf(FW, -5, FW_R - 5, 10, P, { all: true }), { size: 0.42, tone: "lo" }),
  [A.disc(FW, -8, -5, FW_R), A.disc(FW, -4.6, -4, 19)]);
// Eight swept fan blades, each a real prism in the wheel's y-z plane.
for (let i = 0; i < 8; i++) {
  const a = (i / 8) * Math.PI * 2;
  const pt = (r, ang) => [r * Math.cos(ang), r * Math.sin(ang)];
  const poly = [pt(6, a), pt(6, a + 0.18), pt(21, a + 0.52), pt(21, a + 0.7)];
  put(`rower.fan.blade.${i}`, [FW_X, 0, FW_Z],
    S(G.prismOf(FW, poly, -3, 2, P), { tone: "hi", crease: "lo" }),
    [A.prism(FW, poly, -3, 2)]);
}
// Hub, shaft and the cage rim around the blades.
put("rower.fan.hub", [FW_X + 4, 0, FW_Z],
  S(G.disc(1, 5, 6.5, FW, P, { steps: 44, bevel: 0.6 }), { tone: "hi", crease: "lo" }) +
  S(G.disc(5, 7, 3.2, FW, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }) +
  L(G.circleOf(FW, 7, 2, P, 28), { tone: "lo" }),
  [A.disc(FW, 1, 5, 6.5), A.disc(FW, 5, 7, 3.2)]);
put("rower.fly.rim", [FW_X, 0, FW_Z],
  S(G.ringBand(-6, 4, 21, FW_R, FW, P, { steps: 72, bevel: 0.7, fill: "facets" }), { tone: "hi", crease: "lo" }) +
  L(G.circleOf(FW, 4, FW_R, P, 64), { tone: "hi" }) +
  L(G.circleOf(FW, 4, 21, P, 64), { tone: "lo" }) +
  L(G.circleOf(FW, 4, 22.5, P, 64), { tone: "lo" }) +
  D(G.dotsOf(FW, 4, 22.5, 12, P, { all: true }), { size: 0.42, tone: "mid" }),
  [A.ring(FW, -6, 4, 21, FW_R)]);
for (const r of [11, 17]) {
  put(`rower.fly.grille.${r}`, [FW_X + 4, 0, FW_Z],
    L(G.circleOf(FW, 4, r, P, 56), { tone: "faint" }), []);
}
for (const ang of [0.45, 2.5, 4.55]) {
  const c = Math.cos(ang), s = Math.sin(ang);
  const poly = [[7 * c - 0.8 * s, 7 * s + 0.8 * c], [21 * c - 0.8 * s, 21 * s + 0.8 * c], [21 * c + 0.8 * s, 21 * s - 0.8 * c], [7 * c + 0.8 * s, 7 * s - 0.8 * c]];
  put(`rower.fly.strut.${ang}`, [FW_X + 4, 0, FW_Z],
    S(G.prismOf(FW, poly, 3, 5, P), { tone: "mid" }),
    [A.prism(FW, poly, 3, 5)]);
}

layer("damper");
// Damper setting knob on top of the cage with a detented scale.
put("rower.damper.mount", [FW_X, 11, FW_Z + 22],
  S(k.slabOf({ x: FW_X - 8, y: 4, w: 16, d: 14, r: 2 }, FW_Z + 20, 4, P, 3, 0.5), { tone: "mid" }) +
  D([at([FW_X - 5, 7, FW_Z + 24.2]), at([FW_X + 5, 15, FW_Z + 24.2])], { size: 0.45 }),
  [A.slab({ x: FW_X - 8, y: 4, w: 16, d: 14, r: 2 }, FW_Z + 20, 4)]);
put("rower.damper.knob", [FW_X, 11, FW_Z + 28],
  S(k.cylinder(FW_X, 11, 5.2, FW_Z + 24, 7, P, 32), { tone: "hi", crease: "lo" }) +
  L(k.knurl(FW_X, 11, 5.2, FW_Z + 25, FW_Z + 30, 44, P)) +
  L(k.ring(FW_X, 11, 3.4, FW_Z + 31, P, 24), { tone: "lo" }) +
  constTicks(),
  [A.cylinder(FW_X, 11, 5.2, FW_Z + 24, 7)]);

function constTicks() {
  const t = k.radialTicks(FW_X, 11, 4.4, 20, 5, FW_Z + 31, [0.6, 1.4], P);
  return L(t.minor, { tone: "lo" }) + L(t.major, { tone: "mid" }) +
    L(k.lineOnTop([FW_X, 11], [FW_X + 3.6, 11], FW_Z + 31.2, P), { tone: "lit" });
}

layer("feet");
// Footplates with cleats, toe cups and adjustable straps.
for (const y of [-17, 17]) {
  put(`rower.footplate.${y}`, [-92, y, 22],
    S(k.slabOf({ x: -104, y: y - 10, w: 24, d: 20, r: 2 }, 19, 3, P, 3, 0.5), { tone: "hi" }) +
    L(k.planOutline(k.insetPlan({ x: -104, y: y - 10, w: 24, d: 20, r: 2 }, 3), 22, P), { tone: "lo" }) +
    [-98, -92, -86].map((x) => L(k.lineOnTop([x, y - 7], [x, y + 7], 22.2, P), { tone: "lo" })).join("") +
    D([at([-100, y - 7, 22.2]), at([-82, y + 7, 22.2])], { size: 0.45 }),
    [A.slab({ x: -104, y: y - 10, w: 24, d: 20, r: 2 }, 19, 3)]);
  put(`rower.footcup.${y}`, [-104, y, 27],
    S(k.slabOf({ x: -106, y: y - 10, w: 5, d: 20, r: 1.5 }, 22, 9, P, 3, 0.4), { tone: "mid" }) +
    D([at([-104, y, 31.2])], { size: 0.45 }),
    [A.slab({ x: -106, y: y - 10, w: 5, d: 20, r: 1.5 }, 22, 9)]);
  put(`rower.strap.${y}`, [-90, y, 25],
    S(k.slabOf({ x: -97, y: y - 11, w: 7, d: 22, r: 1.5 }, 23, 2.2, P, 3, 0.4), { tone: "lo" }) +
    L(k.ring(-90, y + 8, 2.6, 25.4, P, 18), { tone: "lo" }) +
    D([at([-90, y - 9, 25.4])], { size: 0.45, tone: "mid" }),
    [A.slab({ x: -97, y: y - 11, w: 7, d: 22, r: 1.5 }, 23, 2.2)]);
}

layer("handle");
// Chain from the flywheel exit to the handle, with individual links.
put("rower.chain.guide", [-104, 0, 44],
  S(G.disc(-3, 3, 4, G.frameAlong([-104, 0, 44], [0, 1, 0]), P, { steps: 32 }), { tone: "mid" }) +
  L(k.sideRing([-104, 3, 44], 2.4, "y", P, 20), { tone: "lo" }),
  [A.disc(G.frameAlong([-104, 0, 44], [0, 1, 0]), -3, 3, 4)]);
const CHAIN_A = [-102, 0, 44], CHAIN_B = [-42, 0, 42];
put("rower.chain", [-72, 0, 43],
  L(k.segment(CHAIN_A, CHAIN_B, P), { tone: "hi" }) +
  D(Array.from({ length: 28 }, (_, i) => {
    const t = (i + 0.5) / 28;
    return at([CHAIN_A[0] + (CHAIN_B[0] - CHAIN_A[0]) * t, 0, CHAIN_A[2] + (CHAIN_B[2] - CHAIN_A[2]) * t]);
  }), { size: 0.55, tone: "mid" }), [], 0.5);
put("rower.handle", [-42, 0, 42],
  S(G.solidOf([[0, 0], [0, 2], [34, 2], [34, 0]], HF, P, { steps: 40, bevel: 0.5 }), { tone: "hi", crease: "lo", lit: true }) +
  k.fadedSvg(G.ribsOf(HF, 3, 13, 2.05, 40, P, { fade: [0.12, 0.5] }), { tone: "lo" }) +
  k.fadedSvg(G.ribsOf(HF, 21, 31, 2.05, 40, P, { fade: [0.12, 0.5] }), { tone: "lo" }),
  [A.solid(HF, [[0, 0], [0, 2], [34, 2], [34, 0]])]);
for (const s of [0.5, 33.5]) {
  const c = G.pointOf(HF, s, 0, 0);
  put(`rower.handle.cap.${s}`, [c[0], c[1], c[2]],
    S(G.disc(s - 0.5, s + 0.5, 2.8, HF, P, { steps: 32, bevel: 0.4 }), { tone: "mid" }) +
    L(G.circleOf(HF, s + 0.5, 1.8, P, 24), { tone: "lo" }),
    [A.disc(HF, s - 0.5, s + 0.5, 2.8)]);
}
const hinge = G.pointOf(HF, 17, 0, 0);
put("rower.handle.hinge", [hinge[0], 0, hinge[2] + 2],
  S(k.slabOf({ x: -45, y: -3, w: 6, d: 6, r: 1.2 }, 42, 5, P, 3, 0.4), { tone: "mid" }) +
  L(k.sideRing([-42, 0, 48], 2, "y", P, 18), { tone: "lo" }) +
  D([at([-42, 0, 48])], { size: 0.5, tone: "hi" }),
  [A.slab({ x: -45, y: -3, w: 6, d: 6, r: 1.2 }, 42, 5)]);

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);
buildFigure({
  name: "rower", fig: "Fig 08", title: "Rowing machine", W: 640, H: 400, theme: THEME,
  hint: "Dual rail · 8-blade fan · damper", readout: "Dual rail · 8-blade fan · damper",
  keys: [{ mark: "lit", label: "Knurled handle and chain" }, { mark: "raised", label: "Flywheel cage, fan blades and damper" }],
  caption: "A dual-rail rowing ergometer. Eight swept blades turn inside a bolted flywheel cage, the chain runs through a guide to a knurled handle, and a bushed seat slides between the rails above footplates with straps.",
  label: "Detailed isometric drawing of a rowing machine with flywheel, fan blades, chain, handle, sliding seat and footplates.", body,
});
