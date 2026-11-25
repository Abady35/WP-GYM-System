import { k, G, A, environment, recorder, makeBase, buildFigure } from "../lib.mjs";
const THEME = process.argv.includes("--light") ? "light" : "dark";
const BASE = { x: -90, y: -78, w: 180, d: 156, r: 10 };
const C = [0, 0, 46], R = 31;
const e = environment(600, 400, [...k.boxCorners(BASE, -16, 0), [0, 0, 46 + R]]);
const { P, at, S, L, D } = e;
const { R: rec, put, layers, layer } = recorder(P);

layer("base");
put("stand.base", [0, 0, -5], makeBase(e, { BASE, label: "5–30 kg" }), [A.slab(BASE, -10, 10)]);

layer("subject");
// A cradle ring holds the ball so it reads as a real object, not a floating sphere.
put("ball.cradle", [0, 0, 10],
  S(k.cylinder(0, 0, 22, 10, 3, P, 48), { tone: "mid" }) +
  L(k.ring(0, 0, 18.5, 13.2, P, 48), { tone: "lo" }) +
  D(G.dotsOf(G.frameAlong([0, 0, 13.2], [0, 0, 1]), 22, 17, 8, P, { all: true }), { size: 0.45, tone: "mid" }),
  [A.cylinder(0, 0, 22, 10, 3)]);

put("ball.body", C,
  S(G.sphereOf(C, R, P, { steps: 64 }), { tone: "hi", crease: "lo" }) +
  // Panel seams: great circles on the sphere, drawn in the lathe frames.
  L(G.circleOf(G.frameAlong([0, 0, 46], [0, 0, 1]), 0, R - 0.4, P, 72), { tone: "mid" }) +
  L(G.arcOf(G.frameAlong([0, 0, 46], [1, 0, 0]), 0, R - 0.4, P, { from: 0, to: Math.PI, steps: 48 }), { tone: "lo" }) +
  L(G.arcOf(G.frameAlong([0, 0, 46], [0, 1, 0]), 0, R - 0.4, P, { from: 0, to: Math.PI, steps: 48 }), { tone: "lo" }) +
  L(G.circleOf(G.frameAlong([0, 0, 46], [0.6, 0.3, 0.74]), 0, R - 0.4, P, 72), { tone: "faint" }) +
  k.faceTextSvg(k.topMatrix([0, 0], 46 + R + 0.6, P, "x"), "SLAM", { size: 4.6, tone: "lit", anchor: "middle" }),
  [A.ball(C, R)]);

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);
buildFigure({
  name: "ball", fig: "Fig 05", title: "Slam ball", W: 600, H: 400, theme: THEME,
  hint: "5–30 kg · dayanıklı PVC", readout: "5–30 kg · durable PVC",
  keys: [{ mark: "lit", label: "Weight stamp on the shell" }, { mark: "raised", label: "Moulded panel seams and the cradle" }],
  caption: "A rubber slam ball with moulded panel seams and a weight stamp. The recessed cradle keeps the dead-bounce shell stationary on the stand.",
  label: "Detailed isometric drawing of a slam ball with panel seams resting in a cradle.", body,
});
