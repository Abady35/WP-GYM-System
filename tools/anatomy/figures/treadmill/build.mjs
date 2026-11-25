import { k, G, A, environment, recorder, makeBase, buildFigure } from "../lib.mjs";
const THEME = process.argv.includes("--light") ? "light" : "dark";
const BASE = { x: -156, y: -74, w: 312, d: 148, r: 9 };
const e = environment(640, 400, [...k.boxCorners(BASE, -16, 0), [-130, -40, 112], [130, -40, 112]]);
const { P, at, S, L, D } = e;
const { R: rec, put, layers, layer } = recorder(P);

layer("base");
put("stand.base", [0, 0, -5], makeBase(e, { BASE, label: "0–25 km/s" }), [A.slab(BASE, -10, 10)]);

layer("subject");
// Deck, belt and side rails.
put("tm.deck", [0, 0, 24],
  S(k.slabOf({ x: -132, y: -30, w: 264, d: 72, r: 4 }, 14, 10, P, 5, 1), { tone: "mid" }) +
  S(k.slabOf({ x: -124, y: -24, w: 248, d: 60, r: 3 }, 24, 1.2, P, 4, 0.4), { tone: "hi", crease: "lo" }) +
  L(k.planOutline(k.insetPlan({ x: -124, y: -24, w: 248, d: 60, r: 3 }, 5), 25.2, P), { tone: "faint" }),
  [A.slab({ x: -132, y: -30, w: 264, d: 72, r: 4 }, 14, 10)]);
for (const [s0, s1] of [[-132, -124], [124, 132]]) {
  put(`tm.rail.${s0}`, [s0, 0, 26],
    S(k.slabOf({ x: s0, y: -34, w: 8, d: 80, r: 2 }, 24, 5, P, 3, 0.5), { tone: "hi" }) +
    D([at([s0 + 4, -28, 29]), at([s0 + 4, 38, 29])], { size: 0.45 }),
    [A.slab({ x: s0, y: -34, w: 8, d: 80, r: 2 }, 24, 5)]);
}
// Belt slats: rooted at both side rails.
for (let x = -116; x <= 116; x += 16) {
  put(`tm.slat.${x}`, [x, 0, 25.4],
    L(k.lineOnTop([x, -20], [x, 32], 25.4, P), { tone: "lo" }), []);
}
// Rollers at both ends.
for (const x of [-128, 128]) {
  const RF = G.frameAlong([x, -24, 25], [0, 1, 0]);
  put(`tm.roller.${x}`, [x, 0, 25],
    S(G.disc(0, 56, 6, RF, P, { steps: 40, bevel: 0.4 }), { tone: "mid" }) +
    L(G.circleOf(RF, 56, 4.4, P, 32), { tone: "lo" }),
    [A.disc(RF, 0, 56, 6)]);
}
// Motor housing.
put("tm.motor", [116, 0, 32],
  S(k.slabOf({ x: 96, y: -28, w: 56, d: 68, r: 5 }, 24, 18, P, 5, 0.8), { tone: "mid", crease: "lo" }) +
  L(k.sideSeam({ x: 96, y: -28, w: 56, d: 68, r: 5 }, 34, P, 5), { tone: "faint" }) +
  D([at([102, -22, 42]), at([146, -22, 42]), at([102, 34, 42])], { size: 0.45 }),
  [A.slab({ x: 96, y: -28, w: 56, d: 68, r: 5 }, 24, 18)]);
// Uprights and console.
for (const y of [-30, 30]) {
  put(`tm.upright.${y}`, [-116, y, 70],
    S(k.cylinder(-116, y, 3.4, 24, 62, P, 28), { tone: "mid" }) +
    S(k.slabOf({ x: -121, y: y - 5, w: 10, d: 10, r: 2 }, 86, 4, P, 3), { tone: "hi" }),
    [A.cylinder(-116, y, 3.4, 24, 62)]);
}
const consolePlan = { x: -140, y: -36, w: 48, d: 72, r: 5 };
put("tm.console", [-116, 0, 96],
  S(k.slabOf(consolePlan, 86, 10, P, 5, 0.8), { tone: "hi", crease: "lo" }) +
  S(k.slabOf(k.insetPlan(consolePlan, 6), 96, 0.8, P, 4), { tone: "lo", crease: "none" }) +
  k.faceTextSvg(k.topMatrix([-116, 0], 97, P, "x"), "12.5", { size: 5, tone: "lit", anchor: "middle" }) +
  D([at([-134, -28, 97]), at([-98, -28, 97])], { size: 0.45, tone: "hi" }),
  [A.slab(consolePlan, 86, 10)]);
for (const y of [-30, 30]) {
  put(`tm.grip.${y}`, [-96, y, 76],
    S(G.disc(0, 36, 3.4, G.frameAlong([-96, y, 76], [1, 0, 0]), P, { steps: 32 }), { tone: "mid" }) +
    k.fadedSvg(G.ribsOf(G.frameAlong([-96, y, 76], [1, 0, 0]), 4, 32, 3.5, 30, P, { fade: [0.12, 0.5] }), { tone: "lo" }),
    [A.disc(G.frameAlong([-96, y, 76], [1, 0, 0]), 0, 36, 3.4)]);
}

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);
buildFigure({
  name: "treadmill", fig: "Fig 04", title: "Treadmill", W: 640, H: 400, theme: THEME,
  hint: "0–25 km/s · %15 eğim", readout: "0–25 km/h · 15% incline",
  keys: [{ mark: "lit", label: "Console readout" }, { mark: "raised", label: "Belt, rollers and motor housing" }],
  caption: "A commercial treadmill: a slatted belt on two crowned rollers, a motor housing at the rear, two uprights with grid grips and a console whose display shows the running speed.",
  label: "Detailed isometric drawing of a treadmill with belt, rollers, motor, uprights and console.", body,
});
