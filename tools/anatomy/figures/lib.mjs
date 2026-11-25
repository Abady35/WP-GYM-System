// Shared helpers for the Spor Nation equipment figure family.
import { writeFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import * as k from "../kit/iso-kit.mjs";
import * as G from "../kit/lathe.mjs";
import * as A from "../kit/audit.mjs";

export { k, G, A };

export function environment(W = 600, H = 380, points = []) {
  const P = k.fitProjection(points, W, H, { pad: 26, azimuth: 42, elevation: 28 });
  const at = (p) => k.iso(p, P);
  const S = (paths, style) => k.solidSvg(paths, style);
  const L = (d, style) => k.lineSvg(d, style);
  const D = (points2, style) => k.dotsSvg(points2, style);
  const byDepth = (pts) => [...pts].sort((a, b) => k.depthOf([a[0], a[1], 0], P) - k.depthOf([b[0], b[1], 0], P));
  return { P, at, S, L, D, byDepth };
}

export function recorder(P) {
  const R = A.recorder(P);
  const layers = {};
  let current = "base";
  const put = (name, ref, svg, shapes = [], bias = 0) => {
    (layers[current] ||= []).push(svg);
    return R.put({ name, at: ref, bias, svg, shapes, piece: "equipment" });
  };
  return { R, put, layers, layer: (name) => { current = name; } };
}

export const SKIN = `<style>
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

export function makeBase(e, { BASE, BASE_H = 10, FOOT_H = 6, label = "20 kg" } = {}) {
  const { at, S, L, D, byDepth, P } = e;
  const out = [];
  out.push(`<path class="iso-halo" d="${k.haloOf(BASE, -BASE_H - FOOT_H, BASE_H + FOOT_H, P)}"/>`);
  for (const [x, y] of byDepth(k.corners(BASE, 22))) {
    out.push(S(k.cylinder(x, y, 7, -BASE_H - FOOT_H, 2, P, 28), { tone: "lo" }));
    out.push(S(k.cylinder(x, y, 5.2, -BASE_H - FOOT_H + 2, FOOT_H - 2, P, 28), { tone: "mid" }));
  }
  out.push(S(k.slabOf(BASE, -BASE_H, BASE_H, P, 8, 1.4), { tone: "mid", inner: L(k.sideSeam(BASE, -4, P, 8), { tone: "faint" }) }));
  out.push(L(k.planOutline(k.insetPlan(BASE, 5), 0, P), { tone: "lo" }));
  const screws = k.corners(BASE, 11);
  out.push(L(screws.map(([x, y]) => k.ring(x, y, 2.3, 0, P, 16)).join(""), { tone: "lo" }));
  out.push(D(screws.map(([x, y]) => at([x, y, 0.1])), { size: 0.5, tone: "mid" }));
  const strip = { x: BASE.x + 12, y: BASE.y + BASE.d - 17, w: BASE.w - 24, d: 8, r: 1 };
  const ticks = k.topTicks(strip.x + 5, strip.x + strip.w - 5, 6, 5, strip.y + 1, 0.8, [2, 3.8], P);
  out.push(S(k.slabOf(strip, 0, 0.8, P, 3), { tone: "lo", crease: "none" }));
  out.push(L(ticks.minor, { tone: "lo" }), L(ticks.major, { tone: "mid" }));
  const plate = { x: -34, y: BASE.y + 8, w: 68, d: 20, r: 2 };
  out.push(S(k.slabOf(plate, 0, 1.2, P, 4, 0.4), { tone: "hi" }));
  for (const dy of [5, 10, 15]) {
    out.push(L(k.lineOnTop([plate.x + 5, plate.y + dy], [plate.x + plate.w - 5, plate.y + dy], 1.3, P), { tone: "lo" }));
  }
  out.push(k.faceTextSvg(k.topMatrix([0, plate.y + 13.4], 1.3, P, "x"), label, { size: 3, tone: "hi", anchor: "middle" }));

  // Corner brackets and a serial plate: small, true parts that give a bare
  // base somewhere for the eye to land at 4x.
  for (const [x, y] of k.corners(BASE, 26)) {
    out.push(S(k.slabOf({ x: x - 5, y: y - 5, w: 10, d: 10, r: 1 }, 0, 1, P, 3), { tone: "hi", crease: "none" }));
    out.push(D([at([x, y, 1])], { size: 0.5, tone: "mid" }));
  }
  const serial = { x: BASE.x + BASE.w - 64, y: BASE.y + 10, w: 50, d: 14, r: 1 };
  out.push(S(k.slabOf(serial, 0, 0.8, P, 3), { tone: "lo", crease: "none" }));
  for (const dy of [4, 8, 12]) {
    out.push(L(k.lineOnTop([serial.x + 3, serial.y + dy], [serial.x + serial.w - 3, serial.y + dy], 0.9, P), { tone: "lo" }));
  }
  out.push(D([at([serial.x + 2, serial.y + 2, 0.9]), at([serial.x + serial.w - 2, serial.y + serial.d - 2, 0.9])], { size: 0.4, tone: "mid" }));
  // Grip dots on the feet, seen on the two camera-facing feet.
  for (const [x, y] of byDepth(k.corners(BASE, 22)).slice(2)) {
    out.push(D([
      at([x - 1.6, y - 1.6, -3]), at([x + 1.6, y - 1.6, -3]),
      at([x - 1.6, y + 1.6, -3]), at([x + 1.6, y + 1.6, -3]),
    ], { size: 0.32, tone: "lo" }));
  }
  return out.join("");
}

export function buildFigure({ name, fig, title, hint, readout, keys, caption, label, W = 600, H = 380, body, theme }) {
  const kMod = k;
  const svg = kMod.figureSvg({ width: W, height: H, label, body });
  const card = kMod.plateHtml({
    fig, title, hint, readout, keys, caption,
    body: `${SKIN}<div class="iso-stage" tabindex="0" role="img" aria-label="${label.replace(/"/g, "&quot;")}">${svg}</div>`,
  });
  const HERE = dirname(fileURLToPath(import.meta.url));
  const file = join(HERE, name, theme === "light" ? `${name}-light.html` : `${name}.html`);
  writeFileSync(file, kMod.pageHtml({ title: `Spor Nation — ${title}`, theme, body: card }));
  console.log("wrote", file);
}
