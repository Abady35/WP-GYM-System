import { k, G, A, environment, recorder, makeBase, buildFigure } from "../lib.mjs";
const THEME = process.argv.includes("--light") ? "light" : "dark";
const BASE = { x: -96, y: -76, w: 192, d: 152, r: 9 };
const e = environment(600, 400, [...k.boxCorners(BASE, -16, 0), [0, 0, 104]]);
const { P, at, S, L, D } = e;
const { R: rec, put, layers, layer } = recorder(P);

layer("base");
put("stand.base", [0, 0, -5], makeBase(e, { BASE, label: "4–48 kg" }), [A.slab(BASE, -10, 10)]);

layer("subject");
const V = G.frameAlong([0, 0, 14], [0, 0, 1]);
const bell = [[0, 30], [3, 32], [10, 30], [20, 25], [30, 19], [40, 14], [48, 12], [52, 13], [56, 12]];
put("kb.body", [0, 0, 36],
  S(G.solidOf(bell, V, P, { steps: 72, bevel: 0.8 }), { tone: "hi", crease: "lo" }) +
  L(G.circleOf(V, 3, 30, P, 64), { tone: "lo" }) +
  L(G.circleOf(V, 14, 26, P, 64), { tone: "faint" }) +
  k.fadedSvg(G.ribsOf(V, 12, 44, 25, 44, P, { fade: [0.1, 0.45], r1: 17 }), { tone: "lo" }) +
  k.faceTextSvg(k.topMatrix([0, 0], 56.6, P, "x"), "KG", { size: 4, tone: "hi", anchor: "middle" }),
  [A.solid(V, bell)]);

// A real handle: two feet on the shoulders, a bridged grip with a knurled crown.
for (const y of [-13, 13]) {
  put(`kb.handle.post.${y}`, [0, y, 74],
    S(k.cylinder(0, y, 5.2, 52, 26, P, 32), { tone: "mid" }) +
    S(k.cylinder(0, y, 6.4, 52, 4, P, 32), { tone: "hi", crease: "lo" }),
    [A.cylinder(0, y, 5.2, 52, 26)]);
}
const HF = G.frameAlong([0, -13, 82], [0, 1, 0]);
put("kb.handle.grip", [0, 0, 82],
  S(G.disc(0, 26, 5.4, HF, P, { steps: 40, bevel: 0.5 }), { tone: "mid" }) +
  k.fadedSvg(G.ribsOf(HF, 3, 23, 5.5, 34, P, { fade: [0.12, 0.5] }), { tone: "lo" }) +
  D(G.dotsOf(HF, 26, 4, 8, P, { all: true }), { size: 0.4, tone: "mid" }),
  [A.disc(HF, 0, 26, 5.4)]);

A.settle(rec, P);
const body = Object.values(layers).map((l) => `<g>${l.join("")}</g>`);
buildFigure({
  name: "kettlebell", fig: "Fig 03", title: "Kettlebell", W: 600, H: 400, theme: THEME,
  hint: "4–48 kg · tek döküm", readout: "4–48 kg · single cast",
  keys: [{ mark: "lit", label: "Knurled handle bridge" }, { mark: "raised", label: "Cast body with moulded ribs" }],
  caption: "A single-cast kettlebell. The broad body carries moulded ribs and a weight stamp; the bridged handle has a knurled crown and two flanged feet welded to the shoulders.",
  label: "Detailed isometric drawing of a cast kettlebell with a knurled handle on a steel stand.", body,
});
