// Spor Nation — one physical gauge per program, driven by the real post meta.
// Writes standalone SVGs straight into the theme (paint rules live in anatomy.css).
import { writeFileSync, mkdirSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import * as k from "../../kit/iso-kit.mjs";
import * as G from "../../kit/lathe.mjs";

const HERE = dirname(fileURLToPath(import.meta.url));
const OUT = join(HERE, "..", "..", "..", "..", "gym_system", "wp-content", "themes", "spor-nation", "assets", "svg");
mkdirSync(OUT, { recursive: true });

const PROGRAMS = [
  { slug: "kuvvet-temelleri", name: "Kuvvet Temelleri", type: "Bireysel", level: "beginner", duration: "60 dk", capacity: 1, price: 900 },
  { slug: "powerlifting", name: "Powerlifting", type: "Bireysel", level: "advanced", duration: "75 dk", capacity: 1, price: 1200 },
  { slug: "fonksiyonel-hiit", name: "Fonksiyonel HIIT", type: "Grup", level: "all", duration: "45 dk", capacity: 12, price: 250 },
  { slug: "pilates-reformer", name: "Pilates Reformer", type: "Grup", level: "all", duration: "50 dk", capacity: 8, price: 300 },
  { slug: "atletik-performans", name: "Atletik Performans", type: "Bireysel", level: "intermediate", duration: "60 dk", capacity: 1, price: 1000 },
  { slug: "kadinlara-ozel-kuvvet", name: "Kadınlara Özel Kuvvet", type: "Grup", level: "all", duration: "50 dk", capacity: 10, price: 280 },
];
const INTENSITY = { beginner: 25, intermediate: 55, advanced: 85, all: 50 };
const LEVEL = { beginner: "Başlangıç", intermediate: "Orta", advanced: "İleri", all: "Tüm seviyeler" };

const W = 600;
const H = 400;
const BASE = { x: -150, y: -74, w: 300, d: 148, r: 9 };
const DIAL = { x: -58, y: 0 };
const DIAL_R = 44;
const DIAL_Z = 10;
const DIAL_TOP = DIAL_Z + 12;

function build(program) {
  const intensity = INTENSITY[program.level] || 50;
  const P = k.fitProjection(
    [...k.boxCorners(BASE, -16, 0), [DIAL.x, 0, DIAL_TOP + DIAL_R + 4], [128, 0, 86]],
    W, H, { pad: 26, azimuth: 42, elevation: 30 },
  );
  const at = (p) => k.iso(p, P);
  const S = (paths, style) => k.solidSvg(paths, style);
  const L = (d, style) => k.lineSvg(d, style);
  const D = (points, style) => k.dotsSvg(points, style);
  const byDepth = (points) => [...points].sort((a, b) => k.depthOf([a[0], a[1], 0], P) - k.depthOf([b[0], b[1], 0], P));
  const out = [];

  // Base: feet, plate, corner screws, ruler.
  out.push(`<path class="iso-halo" d="${k.haloOf(BASE, -16, 16, P)}"/>`);
  for (const [x, y] of byDepth(k.corners(BASE, 22))) {
    out.push(S(k.cylinder(x, y, 6, -16, 2, P, 24), { tone: "lo" }));
    out.push(S(k.cylinder(x, y, 4.6, -14, 14, P, 24), { tone: "mid" }));
  }
  out.push(S(k.slabOf(BASE, -10, 10, P, 8, 1.4), { tone: "mid", inner: L(k.sideSeam(BASE, -4, P, 8), { tone: "faint" }) }));
  out.push(L(k.planOutline(k.insetPlan(BASE, 5), 0, P), { tone: "lo" }));
  const screws = k.corners(BASE, 11);
  out.push(L(screws.map(([x, y]) => k.ring(x, y, 2.2, 0, P, 16)).join(""), { tone: "lo" }));
  out.push(D(screws.map(([x, y]) => at([x, y, 0.1])), { size: 0.5, tone: "mid" }));

  // Duration ruler along the front edge: the needle's ruler strip.
  const strip = { x: -132, y: BASE.y + BASE.d - 16, w: 264, d: 8, r: 1 };
  out.push(S(k.slabOf(strip, 0, 0.8, P, 3), { tone: "lo", crease: "none" }));
  const ticks = k.topTicks(strip.x + 5, strip.x + strip.w - 5, 8, 5, strip.y + 1, 0.8, [2, 3.8], P);
  out.push(L(ticks.minor, { tone: "lo" }), L(ticks.major, { tone: "mid" }));

  // The dial: a real face with a 0–100 scale and one lit needle.
  out.push(S(k.cylinder(DIAL.x, DIAL.y, 6, DIAL_Z, 4, P, 24), { tone: "mid" }));
  out.push(S(k.cylinder(DIAL.x, DIAL.y, DIAL_R, DIAL_Z + 4, 8, P, 72, 0.9), { tone: "hi", crease: "lo" }));
  out.push(L(k.knurl(DIAL.x, DIAL.y, DIAL_R, DIAL_TOP - 3, DIAL_TOP, 96, P, 0.35), { tone: "lo" }));
  out.push(L(k.ring(DIAL.x, DIAL.y, DIAL_R - 5, DIAL_TOP, P, 64), { tone: "lo" }));
  const rt = k.radialTicks(DIAL.x, DIAL.y, DIAL_R - 7, 40, 5, DIAL_TOP, [2, 4], P);
  out.push(L(rt.minor, { tone: "lo" }), L(rt.major, { tone: "mid" }));
  const angle = -Math.PI * 0.75 + (intensity / 100) * Math.PI * 1.5;
  out.push(L(k.lineOnTop(
    [DIAL.x - Math.sin(angle) * 3, DIAL.y + Math.cos(angle) * 3],
    [DIAL.x + Math.sin(angle) * (DIAL_R - 9), DIAL.y - Math.cos(angle) * (DIAL_R - 9)],
    DIAL_TOP + 0.3, P,
  ), { tone: "lit", className: "needle" }));
  out.push(D([at([DIAL.x, DIAL.y, DIAL_TOP + 0.6])], { size: 0.8, tone: "hi" }));
  out.push(k.faceTextSvg(k.topMatrix([DIAL.x, DIAL.y + 17], DIAL_TOP, P, "x"), String(intensity), { size: 6, tone: "lit", anchor: "middle" }));

  // Capacity bank: one seat per place, only group classes get a row.
  const seats = Math.min(program.capacity, 12);
  const spacing = 14;
  const x0 = 46 - ((seats - 1) * spacing) / 2;
  for (let i = 0; i < seats; i++) {
    const sx = x0 + i * spacing;
    out.push(S(k.cylinder(sx, 32, 4.4, 0, 3, P, 20), { tone: "mid" }));
    out.push(S(k.cylinder(sx, 32, 3.2, 3, 5, P, 20), { tone: "hi" }));
    out.push(D([at([sx, 32, 8.2])], { size: 0.45, tone: "lo" }));
  }
  // Duration column with a graduated ruler and a rider.
  const col = { x: 104, y: -44, w: 12, d: 88, r: 2 };
  out.push(S(k.slabOf(col, 0, 6, P, 3, 0.5), { tone: "mid" }));
  const minutes = parseInt(program.duration, 10) || 60;
  const riderZ = 8 + (minutes / 90) * 64;
  out.push(S(k.slabOf({ x: 98, y: -50, w: 24, d: 100, r: 2 }, 6, 2, P, 3), { tone: "lo", crease: "none" }));
  const st = k.topTicks(-42, 42, 8, 3, 2, 8, [1.6, 3], P, "y");
  out.push(L(st.minor, { tone: "lo" }), L(st.major, { tone: "mid" }));
  out.push(S(k.slabOf({ x: 96, y: -6, w: 28, d: 12, r: 2 }, riderZ, 4, P, 3, 0.5), { tone: "hi" }));
  out.push(D([at([110, 0, riderZ + 4])], { size: 0.6, tone: "lit" }));

  // Etched name plate.
  const label = { x: -40, y: BASE.y + 10, w: 80, d: 22, r: 2 };
  out.push(S(k.slabOf(label, 0, 1.4, P, 4, 0.5), { tone: "hi" }));
  for (const dy of [5, 11, 17]) {
    out.push(L(k.lineOnTop([label.x + 5, label.y + dy], [label.x + label.w - 5, label.y + dy], 1.5, P), { tone: "lo" }));
  }
  out.push(k.faceTextSvg(k.topMatrix([0, label.y + 14], 1.5, P, "x"), minutes + " DK", { size: 3.4, tone: "hi", anchor: "middle" }));

  const svg = k.figureSvg({
    width: W, height: H,
    className: "sn-figure",
    label: `Program gauge for ${program.name}: intensity ${intensity} of 100, duration ${program.duration}, capacity ${program.capacity}.`,
    body: out,
  });
  const file = join(OUT, `program-${program.slug}.svg`);
  writeFileSync(file, svg);
  console.log("wrote", file, svg.length, "bytes");
}

PROGRAMS.forEach(build);
