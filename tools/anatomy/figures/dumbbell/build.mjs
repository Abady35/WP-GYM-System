import { k, G, A, environment, recorder, makeBase, buildFigure } from "../lib.mjs";
const THEME = process.argv.includes("--light") ? "light" : "dark";
const BASE = { x: -118, y: -52, w: 236, d: 104, r: 8 };
const Z = 42, FROM = -86, TO = 86, R = 1.9;
const F = G.frameAlong([FROM, 0, Z], [1, 0, 0]);
const LEN = TO - FROM;
const e = environment(600, 380, [
  ...k.boxCorners(BASE, -16, 0), [FROM, 0, Z + 34], [TO, 0, Z + 34],
]);
const { P, at, S, L, D } = e;
const { R: rec, put, layers, layer } = recorder(P);

layer("base");
put("stand.base", [0, 0, -5], makeBase(e, { BASE, label: "1–50 kg" }), [A.slab(BASE, -10, 10)]);

layer("subject");
const profile = [[0, 0], [0, R], [LEN, R], [LEN, 0]];
put("bell.shaft", [0, 0, Z],
  S(G.solidOf(profile, F, P, { steps: 56, bevel: 0.5 }), { tone: "hi", crease: "lo", lit: true }) +
  [[70, 92]].map(([a, b]) => k.fadedSvg(G.ribsOf(F, a, b, R + 0.05, 52, P, { fade: [0.12, 0.5] }), { tone: "lo" })).join("") +
  S(G.disc(0, 8, 3, F, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }) +
  S(G.disc(LEN - 8, LEN, 3, F, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }),
  [A.solid(F, profile)]);

const stacks = [[10, 26, 27], [30, 43, 22], [LEN - 43, LEN - 30, 22], [LEN - 26, LEN - 10, 27]];
for (const [s0, s1, r] of stacks) {
  const rim = s0 < LEN / 2 ? s1 - 0.8 : s0 + 0.8;
  put(`bell.weight.${s0}`, [s0 + (s1 - s0) / 2 - LEN / 2, 0, Z],
    S(G.disc(s0, s1, r, F, P, { steps: 64, bevel: 0.9 }), { tone: "hi", crease: "lo" }) +
    L(G.circleOf(F, rim, r - 2.4, P, 48), { tone: "lo" }) +
    S(G.disc(s0 - 1.2, s0, r * 0.35, F, P, { steps: 32, bevel: 0.4 }), { tone: "mid" }) +
    k.fadedSvg(G.ribsOf(F, s0 + 1.2, s1 - 1.2, r + 0.05, 36, P, { fade: [0.1, 0.45] }), { tone: "lo" }) +
    D(G.dotsOf(F, rim, r * 0.62, 8, P, { all: true }), { size: 0.42, tone: "mid" }),
    [A.disc(F, s0, s1, r)]);
}
for (const s of [44, LEN - 50]) {
  const c = G.add3(F.o, G.mul3(F.a, s + 3));
  put(`bell.collar.${s}`, [c[0] - LEN / 2, 0, Z],
    S(G.ringBand(s, s + 6, R, 4.4, F, P, { steps: 36, bevel: 0.4 }), { tone: "mid" }) +
    S(k.cylinder(c[0], c[1], 2.4, Z + 4.2, 4.6, P, 22), { tone: "hi" }) +
    L(k.knurl(c[0], c[1], 2.4, Z + 4.2, Z + 8.8, 24, P), { tone: "lo" }),
    [A.ring(F, s, s + 6, R, 4.4)]);
}

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);
buildFigure({
  name: "dumbbell", fig: "Fig 02", title: "Olympic dumbbell", W: 600, H: 380, theme: THEME,
  hint: "1–50 kg · krom kaplı", readout: "1–50 kg · chrome plated",
  keys: [{ mark: "lit", label: "Knurled grip and collars" }, { mark: "raised", label: "Four machined weight discs" }],
  caption: "A single-piece cast dumbbell with a knurled steel handle, two lock collars and four machined weight discs. Every disc has a raised hub, a rim groove and a bolt circle.",
  label: "Detailed isometric drawing of an Olympic dumbbell with four weight discs on a steel stand.", body,
});
