// Spor Nation — Fig 01: Olympic barbell on a weigh stand.
// Built with the Anatomy isometric kit. Run: node build.mjs [--light] [--audit]
import { writeFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import * as k from "../../kit/iso-kit.mjs";
import * as G from "../../kit/lathe.mjs";
import * as A from "../../kit/audit.mjs";

const HERE = dirname(fileURLToPath(import.meta.url));
const THEME = process.argv.includes("--light") ? "light" : "dark";
const AUDIT = process.argv.includes("--audit");
const W = 600;
const H = 380;

// --- The object, in world units -------------------------------------------------
const BASE = { x: -150, y: -58, w: 300, d: 116, r: 8 };
const BASE_H = 10;
const FOOT_H = 6;
const REST_X = 106;
const BAR_Z = 48;
const BAR_FROM = -124;
const BAR_TO = 124;
const SHAFT_R = 1.8;
const F = G.frameAlong([BAR_FROM, 0, BAR_Z], [1, 0, 0]);
const LENGTH = BAR_TO - BAR_FROM;
const PLATES = [
  { s0: 16, s1: 24, r: 26 },
  { s0: 31, s1: 38, r: 21.5 },
  { s0: LENGTH - 38, s1: LENGTH - 31, r: 21.5 },
  { s0: LENGTH - 24, s1: LENGTH - 16, r: 26 },
];
const DIAL = { x: -74, y: -34 };
const DIAL_R = 13;
const DIAL_Z = 10;
const DIAL_TOP = DIAL_Z + 5;
const DIAL_MAX = 50;
const BAR_MASS = 20;

const P = k.fitProjection(
  [
    ...k.boxCorners(BASE, -BASE_H - FOOT_H, 0),
    [-REST_X, 0, BAR_Z + 30],
    [REST_X, 0, BAR_Z + 30],
    [BAR_FROM, 0, BAR_Z + PLATES[0].r],
    [BAR_TO, 0, BAR_Z + PLATES[0].r],
  ],
  W,
  H,
  { pad: 26, azimuth: 42, elevation: 28 },
);

const at = (p) => k.iso(p, P);
const S = (paths, style) => k.solidSvg(paths, style);
const L = (d, style) => k.lineSvg(d, style);
const D = (points, style) => k.dotsSvg(points, style);
const byDepth = (points) => [...points].sort((a, b) => k.depthOf([a[0], a[1], 0], P) - k.depthOf([b[0], b[1], 0], P));

// Every drawn thing is registered so the audit can settle true depth order.
const R = A.recorder(P);
const record = R.solid;
let CURRENT_LAYER = "base";
const LAYERS = { base: [], dial: [], rests: [], shaft: [], plates: [], collars: [] };
const put = (name, ref, svg, shapes = [], bias = 0) => {
  LAYERS[CURRENT_LAYER].push(svg);
  return R.put({ name, at: ref, bias, svg, shapes, piece: "barbell" });
};

// --- Parts ---------------------------------------------------------------------
function base() {
  const shadow = `<path class="iso-halo" d="${k.haloOf(BASE, -BASE_H - FOOT_H, BASE_H + FOOT_H, P)}"/>`;
  put("stand.shadow", [0, 0, -BASE_H], shadow, [], -10);

  for (const [x, y] of byDepth(k.corners(BASE, 22))) {
    const svg =
      S(k.cylinder(x, y, 7, -BASE_H - FOOT_H, 2, P, 28), { tone: "lo" }) +
      S(k.cylinder(x, y, 5.2, -BASE_H - FOOT_H + 2, FOOT_H - 2, P, 28), { tone: "mid" });
    put(`stand.foot.${x}.${y}`, [x, y, -BASE_H / 2], svg, [A.cylinder(x, y, 5.2, -BASE_H - FOOT_H, FOOT_H)]);
  }

  put(
    "stand.plate",
    [0, 0, -BASE_H / 2],
    S(k.slabOf(BASE, -BASE_H, BASE_H, P, 8, 1.4), { tone: "mid", inner: L(k.sideSeam(BASE, -4, P, 8), { tone: "faint" }) }) +
      L(k.planOutline(k.insetPlan(BASE, 5), 0, P), { tone: "lo" }),
    [A.slab(BASE, -BASE_H, BASE_H)],
  );

  const screws = k.corners(BASE, 11);
  put(
    "stand.screws",
    [0, 0, 0.1],
    L(screws.map(([x, y]) => k.ring(x, y, 2.3, 0, P, 16)).join(""), { tone: "lo" }) +
      D(screws.map(([x, y]) => at([x, y, 0.1])), { size: 0.5, tone: "mid" }),
    [],
    1,
  );

  // Ruler strip: ticks hang from the strip's edge, so every line resolves.
  const strip = { x: -132, y: BASE.y + BASE.d - 17, w: 264, d: 8, r: 1 };
  const ticks = k.topTicks(strip.x + 5, strip.x + strip.w - 5, 6, 5, strip.y + 1, 0.8, [2, 3.8], P);
  put(
    "stand.ruler",
    [0, strip.y + 4, 0.4],
    S(k.slabOf(strip, 0, 0.8, P, 3), { tone: "lo", crease: "none" }) +
      L(ticks.minor, { tone: "lo" }) + L(ticks.major, { tone: "mid" }) +
      D([at([strip.x + 2, strip.y + 4, 0.8]), at([strip.x + strip.w - 2, strip.y + 4, 0.8])], { size: 0.45 }),
    [A.slab(strip, 0, 0.8)],
    1,
  );

  // Etched label plate: three rule lines and the bar's rated mass.
  const label = { x: -36, y: BASE.y + 8, w: 72, d: 20, r: 2 };
  put(
    "stand.label",
    [0, label.y + 10, 0.6],
    S(k.slabOf(label, 0, 1.2, P, 4, 0.4), { tone: "hi" }) +
      [5, 10, 15].map((dy) => L(k.lineOnTop([label.x + 5, label.y + dy], [label.x + label.w - 5, label.y + dy], 1.3, P), { tone: "lo" })).join("") +
      k.faceTextSvg(k.topMatrix([0, label.y + 13.4], 1.3, P, "x"), "20 kg", { size: 3.1, tone: "hi", anchor: "middle" }),
    [A.slab(label, 0, 1.2)],
    1,
  );
}

function needleAt(mass) {
  const angle = -Math.PI * 0.75 + (Math.min(mass, DIAL_MAX) / DIAL_MAX) * Math.PI * 1.5;
  return k.lineOnTop(
    [DIAL.x - Math.sin(angle) * 2, DIAL.y + Math.cos(angle) * 2],
    [DIAL.x + Math.sin(angle) * (DIAL_R - 2.4), DIAL.y - Math.cos(angle) * (DIAL_R - 2.4)],
    DIAL_TOP + 0.4,
    P,
  );
}

function dial() {
  const ticks = k.radialTicks(DIAL.x, DIAL.y, DIAL_R - 2.8, 40, 5, DIAL_TOP, [1.2, 2.6], P);
  put(
    "stand.dial.body",
    [DIAL.x, DIAL.y, DIAL_TOP],
    S(k.cylinder(DIAL.x, DIAL.y, 3, DIAL_Z, 3, P, 20), { tone: "mid" }) +
      S(k.cylinder(DIAL.x, DIAL.y, DIAL_R, DIAL_Z + 3, 5, P, 48, 0.6), { tone: "hi", crease: "lo" }) +
      L(k.knurl(DIAL.x, DIAL.y, DIAL_R, DIAL_TOP - 2.6, DIAL_TOP, 64, P, 0.3), { tone: "lo" }) +
      L(k.ring(DIAL.x, DIAL.y, DIAL_R - 2.2, DIAL_TOP, P, 48), { tone: "lo" }) +
      L(ticks.minor, { tone: "lo" }) + L(ticks.major, { tone: "mid" }) +
      k.faceTextSvg(k.topMatrix([DIAL.x, DIAL.y + 6.6], DIAL_TOP, P, "x"), "kg", { size: 2.4, tone: "mid", anchor: "middle" }),
    [A.cylinder(DIAL.x, DIAL.y, DIAL_R, DIAL_Z + 3, 5)],
  );
  put("stand.dial.needle", [DIAL.x, DIAL.y, DIAL_TOP + 0.4], L(needleAt(BAR_MASS), { tone: "lit", className: "needle" }) +
    D([at([DIAL.x, DIAL.y, DIAL_TOP + 0.5])], { size: 0.7, tone: "hi" }), [], 2);
}

function rests() {
  for (const x of [-REST_X, REST_X]) {
    const foot = { x: x - 17, y: -22, w: 34, d: 44, r: 3 };
    put(
      `stand.rest.${x}`,
      [x, 0, BAR_Z / 2],
      S(k.slabOf(foot, 0, 4, P, 4, 0.5), { tone: "mid" }) +
        S(k.cylinder(x, 0, 6.5, 4, BAR_Z - 12, P, 32), { tone: "mid" }) +
        S(k.cylinder(x, 0, 8, BAR_Z - 12, 4, P, 32), { tone: "hi", crease: "lo" }) +
        L(k.sideArc(x, 0, 8, BAR_Z - 8.5, P, 28), { tone: "faint" }) +
        S(k.slabOf({ x: x - 11, y: -9, w: 22, d: 7, r: 2 }, BAR_Z - 8, 5, P, 3, 0.5), { tone: "hi" }) +
        S(k.slabOf({ x: x - 11, y: 2, w: 22, d: 7, r: 2 }, BAR_Z - 8, 5, P, 3, 0.5), { tone: "hi" }) +
        D([at([x, -18, 4]), at([x, 18, 4])], { size: 0.45 }),
      [A.cylinder(x, 0, 6.5, 4, BAR_Z - 8), A.slab(foot, 0, 4)],
    );
  }
}

function shaft() {
  const profile = [[0, 0], [0, SHAFT_R], [LENGTH, SHAFT_R], [LENGTH, 0]];
  put(
    "bar.shaft",
    G.add3(F.o, G.mul3(F.a, LENGTH / 2)),
    S(G.solidOf(profile, F, P, { steps: 64, bevel: 0.5 }), { tone: "hi", crease: "lo", lit: true }) +
      [[51, 79], [111, 129], [LENGTH - 79, LENGTH - 51]]
        .map(([s0, s1]) => k.fadedSvg(G.ribsOf(F, s0, s1, SHAFT_R + 0.05, 54, P, { fade: [0.12, 0.5] }), { tone: "lo" }))
        .join(""),
    [A.solid(F, profile, { name: "bar.shaft" })],
  );

  for (const [s0, s1] of [[0, 13], [LENGTH - 13, LENGTH]]) {
    put(
      `bar.sleeve.${s0}`,
      G.add3(F.o, G.mul3(F.a, (s0 + s1) / 2)),
      S(G.disc(s0, s1, 2.5, F, P, { steps: 40, bevel: 0.4 }), { tone: "mid" }),
      [A.disc(F, s0, s1, 2.5)],
    );
  }
  for (const s of [1.4, LENGTH - 1.4]) {
    put(
      `bar.endcap.${s}`,
      G.add3(F.o, G.mul3(F.a, s)),
      S(G.disc(s - 1.4, s + 1.4, 3.4, F, P, { steps: 40, bevel: 0.5 }), { tone: "hi", crease: "lo" }) +
        L(G.circleOf(F, s + 1.4, 2.1, P, 32), { tone: "lo" }),
      [A.disc(F, s - 1.4, s + 1.4, 3.4)],
    );
  }
}

function plates() {
  for (const { s0, s1, r } of PLATES) {
    const rimS = s0 < LENGTH / 2 ? s1 - 0.8 : s0 + 0.8;
    put(
      `bar.plate.${s0}`,
      G.add3(F.o, G.mul3(F.a, (s0 + s1) / 2)),
      S(G.disc(s0, s1, r, F, P, { steps: 72, bevel: 0.9 }), { tone: "hi", crease: "lo" }) +
        L(G.circleOf(F, rimS, r - 2.4, P, 56), { tone: "lo" }) +
        S(G.disc(s0 - 1.2, s0, r * 0.34, F, P, { steps: 40, bevel: 0.4 }), { tone: "mid" }) +
        k.fadedSvg(G.ribsOf(F, s0 + 1.2, s1 - 1.2, r + 0.05, 40, P, { fade: [0.1, 0.45] }), { tone: "lo" }) +
        D(G.dotsOf(F, rimS, r * 0.62, 8, P, { all: true }), { size: 0.42, tone: "mid" }),
      [A.disc(F, s0, s1, r)],
    );
  }
}

function collars() {
  for (const s of [39, LENGTH - 44]) {
    const thumb = G.add3(F.o, G.mul3(F.a, s + 3));
    put(
      `bar.collar.${s}`,
      G.add3(F.o, G.mul3(F.a, s + 3)),
      S(G.ringBand(s, s + 6, SHAFT_R, 4.8, F, P, { steps: 40, bevel: 0.4 }), { tone: "mid" }) +
        S(k.cylinder(thumb[0], thumb[1], 2.6, BAR_Z + 4.4, 5, P, 24), { tone: "hi" }) +
        L(k.knurl(thumb[0], thumb[1], 2.6, BAR_Z + 4.4, BAR_Z + 9.4, 26, P), { tone: "lo" }) +
        D([at([thumb[0], thumb[1], BAR_Z + 9.5])], { size: 0.5, tone: "hi" }),
      [A.ring(F, s, s + 6, SHAFT_R, 4.8)],
    );
  }
}

// Build in physical painter's order. The bar is a composite object: the shaft
// passes through the plates and rests, so a global depth sort draws it on top
// of parts that physically cover it. The hand order is the true order here.
CURRENT_LAYER = "base"; base();
CURRENT_LAYER = "dial"; dial();
CURRENT_LAYER = "rests"; rests();
CURRENT_LAYER = "shaft"; shaft();
CURRENT_LAYER = "plates"; plates();
CURRENT_LAYER = "collars"; collars();
if (AUDIT) {
  A.settle(R, P);
  R.items.sort((a, b) => a.key - b.key);
}
const body = Object.values(LAYERS).map((layer) => `<g>${layer.join("")}</g>`);

const svg = k.figureSvg({
  width: W,
  height: H,
  label:
    "An Olympic barbell resting on two saddles on a steel weigh stand. The shaft has three knurled grip zones, two collars with thumbscrews, four plated discs with raised hubs and rims, and a weighing dial whose needle reads the bar's own mass.",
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
function write() {
  const text = lines[index % lines.length];
  if (readout.textContent !== text) readout.textContent = text;
}
function paint() {
  const step = Math.round(shown / max * (needles.length - 1));
  const d = needles[Math.max(0, Math.min(needles.length - 1, step))];
  if (needle.getAttribute("d") !== d) needle.setAttribute("d", d);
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
function schedule() {
  clearTimeout(timer);
  if (!still.matches && visible) timer = setTimeout(() => { index += 1; write(); schedule(); }, 2800);
}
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

// The Anatomy default palette is near-black; this skin maps kit tones to site tokens.
const SKIN = `<style>
.iso{
  --anatomy-page:#0b0d0f; --anatomy-card:#111417;
  --anatomy-text:#9ba3a1; --anatomy-strong:#f5f7f4; --anatomy-muted:#77817e;
  --anatomy-face:#2c343a; --anatomy-top:#353f46;
  --anatomy-shade-0:#171c20; --anatomy-shade-1:#1c2226; --anatomy-shade-2:#22292e; --anatomy-shade-3:#293136;
  --anatomy-lit-top:#2f3d1a; --anatomy-lit-shade:#222c14;
  --anatomy-hi:#f5f7f4; --anatomy-mid:#aab5b0; --anatomy-lo:#6b7773; --anatomy-faint:#414b49;
  --anatomy-lit:#a8dc2e; --anatomy-halo:#000000; --anatomy-halo-opacity:.8;
  --anatomy-dot:#c6ff3d; --anatomy-red:#ff6b35; --anatomy-weight:.75px;
}
.iso[data-theme="light"]{
  --anatomy-page:#f5f7f4; --anatomy-card:#ffffff;
  --anatomy-text:#4c5552; --anatomy-strong:#0b0d0f; --anatomy-muted:#7d8783;
  --anatomy-face:#f4f6f1; --anatomy-top:#ffffff;
  --anatomy-shade-0:#d8ded6; --anatomy-shade-1:#e3e8df; --anatomy-shade-2:#edf1ea; --anatomy-shade-3:#f6f8f4;
  --anatomy-lit-top:#eaffb0; --anatomy-lit-shade:#e4f5a8;
  --anatomy-hi:#0b0d0f; --anatomy-mid:#8b968f; --anatomy-lo:#aeb8b1; --anatomy-faint:#d2d9d2;
  --anatomy-lit:#4d7000; --anatomy-halo:#8a9384; --anatomy-halo-opacity:.28;
  --anatomy-dot:#4d7000; --anatomy-red:#c2410f;
}
.iso-plate{--anatomy-paper:#242b30}
.iso[data-theme="light"] .iso-plate{--anatomy-paper:#f0f3ee}
.iso-plate-corner{font-family:"Bebas Neue",Impact,sans-serif;letter-spacing:.18em;font-size:13px;color:var(--anatomy-hi)}
.iso-plate-corner[data-corner="hint"],.iso-plate-corner[data-corner="readout"]{font-family:Inter,system-ui,sans-serif;letter-spacing:.02em;font-size:12px;color:var(--anatomy-mid)}
.iso-plate-corner[data-corner="readout"]{color:var(--anatomy-lit)}
</style>`;

const card = k.plateHtml({
  fig: "Fig 01",
  title: "Olympic barbell",
  hint: "20 kg bar · four plates · two collars",
  readout: "20 kg bar · 300 kg capacity",
  keys: [
    { mark: "lit", label: "The needle: the bar's own mass on the stand's dial" },
    { mark: "raised", label: "The weigh stand: ruler, saddles and etched label" },
  ],
  caption:
    "A 20 kg steel bar on a two-saddle stand. The three knurled zones mark the centre and two-handed grips; the collars lock four plates in place. The dial reads the bar's mass, and the stand's ruler and label plate carry the figures it is rated for.",
  body: `${SKIN}<div class="iso-stage" tabindex="0" role="img" aria-label="Detailed isometric drawing of an Olympic barbell on a weigh stand, with a dial reading the bar mass">${svg}</div>`,
});

const name = THEME === "light" ? "barbell-light.html" : "barbell.html";
writeFileSync(
  join(HERE, name),
  k.pageHtml({ title: "Spor Nation — Olympic barbell", theme: THEME, body: card, script: live }),
);

if (AUDIT) {
  A.auditOrExit(R, P, { crowd: [] });
} else {
  console.log("wrote", name);
}
