import { k, G, A, environment, recorder, makeBase, buildFigure } from "../lib.mjs";
const THEME = process.argv.includes("--light") ? "light" : "dark";
const BASE = { x: -150, y: -58, w: 300, d: 116, r: 8 };
const e = environment(600, 380, [...k.boxCorners(BASE, -16, 0), [-120, 0, 74], [120, 0, 74]]);
const { P, at, S, L, D } = e;
const { R: rec, put, layers, layer } = recorder(P);

layer("base");
put("stand.base", [0, 0, -5], makeBase(e, { BASE, label: "0–90°" }), [A.slab(BASE, -10, 10)]);

layer("subject");
// Four feet, two cross braces and a central column.
for (const [x, y] of [[-118, -34], [-118, 34], [112, -34], [112, 34]]) {
  put(`bench.foot.${x}.${y}`, [x, y, 20],
    S(k.cylinder(x, y, 5.5, 10, 3, P, 28), { tone: "lo" }) +
    S(k.cylinder(x, y, 4, 13, 26, P, 24), { tone: "mid" }),
    [A.cylinder(x, y, 4, 10, 29)]);
}
for (const y of [-34, 34]) {
  put(`bench.brace.${y}`, [0, y, 24],
    S(k.slabOf({ x: -118, y: y - 2.5, w: 230, d: 5, r: 1 }, 24, 4, P, 3, 0.4), { tone: "mid" }) +
    D([at([-110, y, 28]), at([106, y, 28])], { size: 0.45 }),
    [A.slab({ x: -118, y: y - 2.5, w: 230, d: 5, r: 1 }, 24, 4)]);
}
put("bench.column", [-26, 0, 42],
  S(k.cylinder(-26, 0, 6, 28, 24, P, 32), { tone: "mid" }) +
  S(k.cylinder(-26, 0, 7.5, 52, 4, P, 32), { tone: "hi", crease: "lo" }) +
  L(k.knurl(-26, 0, 2.6, 50, 56, 24, P), { tone: "lo" }),
  [A.cylinder(-26, 0, 6, 28, 24)]);
// Adjustment arc with indexed holes: the mechanism that sets the back angle.
put("bench.arc", [-26, 0, 58],
  L(G.arcOf(G.frameAlong([-26, 0, 58], [0, 1, 0]), 0, 14, P, { from: -0.8, to: 0.8, steps: 32 }), { tone: "lo" }) +
  D(G.dotsOf(G.frameAlong([-26, 0, 58], [0, 1, 0]), 0, 14, 7, P, { phase: 0.2, least: 0.1 }), { size: 0.45, tone: "mid" }),
  []);

// Seat and backrest: two upholstered pads on steel pans.
for (const [name, plan, z] of [
  ["bench.seat", { x: -16, y: -25, w: 74, d: 50, r: 6 }, 54],
  ["bench.back", { x: -118, y: -25, w: 94, d: 50, r: 6 }, 68],
]) {
  put(name, [plan.x + plan.w / 2, 0, z + 3],
    S(k.slabOf(plan, z - 3, 4, P, 5, 0.6), { tone: "mid" }) +
    S(k.slabOf(k.insetPlan(plan, 3), z + 1, 7, P, 5, 1.2), { tone: "hi", crease: "lo" }) +
    L(k.planOutline(k.insetPlan(plan, 8), z + 8, P), { tone: "faint" }) +
    D([at([plan.x + 8, plan.y + 6, z + 8]), at([plan.x + plan.w - 8, plan.y + plan.d - 6, z + 8])], { size: 0.42, tone: "lo" }),
    [A.slab(plan, z - 3, 11)]);
}
// Rear support of the inclined backrest.
put("bench.back.support", [-96, 0, 50],
  S(k.cylinder(-96, 0, 4, 28, 36, P, 28), { tone: "mid" }) +
  S(k.cylinder(-96, 0, 5.5, 64, 4, P, 28), { tone: "hi" }),
  [A.cylinder(-96, 0, 4, 28, 36)]);

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);
buildFigure({
  name: "bench", fig: "Fig 06", title: "Adjustable bench", W: 600, H: 380, theme: THEME,
  hint: "0–90° · 300 kg kapasite", readout: "0–90° · 300 kg capacity",
  keys: [{ mark: "lit", label: "Index arc and locking knob" }, { mark: "raised", label: "Upholstered pads and steel frame" }],
  caption: "An adjustable training bench. An indexed arc under the seat sets the backrest angle, while four feet, two braces and a central column carry the upholstered pads.",
  label: "Detailed isometric drawing of an adjustable bench with indexed backrest and upholstered pads.", body,
});
