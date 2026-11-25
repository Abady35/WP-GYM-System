// Extract every built figure into a self-contained, WordPress-ready SVG.
// Run from tools/anatomy/figures: node export-wp.mjs
import { readFileSync, writeFileSync, mkdirSync, existsSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const HERE = dirname(fileURLToPath(import.meta.url));
// The facility is now a real Three.js model (assets/js/facility-3d.js), not an
// exported SVG figure.
const NAMES = ["barbell", "dumbbell", "kettlebell", "treadmill", "ball", "bench", "rack", "rower", "hero-barbell"];
const out = join(HERE, "..", "..", "..", "gym_system", "wp-content", "themes", "spor-nation", "assets", "svg");
mkdirSync(out, { recursive: true });

for (const name of NAMES) {
  const source = join(HERE, name, `${name}.html`);
  if (!existsSync(source)) continue;
  const html = readFileSync(source, "utf8");
  const styles = [...html.matchAll(/<style>([\s\S]*?)<\/style>/g)].map((m) => m[1]);
  const skin = styles[styles.length - 1] || "";
  const svgMatch = html.match(/<svg[^>]*class="iso-svg"[\s\S]*?<\/svg>/);
  if (!svgMatch) throw new Error(`figure SVG not found for ${name}`);
  let svg = svgMatch[0];
  svg = svg.replace('class="iso-svg"', 'class="iso-svg sn-figure"');

  const title = name.charAt(0).toUpperCase() + name.slice(1);
  svg = svg.replace(
    /(<svg[^>]*>)/,
    `$1<title>${title} — detailed equipment figure</title><desc>A detailed isometric drawing of a ${name} on a steel stand, built from individually drawn parts with a ruler, label plate and technical readout.</desc>`,
  );
  // The drawing's CSS lives in the theme's anatomy.css. An inline <style> in a
  // large inline SVG makes the HTML parser drop out of foreign content.

  const short = name === "facility" ? "facility" : name === "hero-barbell" ? "hero-barbell" : `equipment-${name}`;
  const file = join(out, `${short}.svg`);
  writeFileSync(file, svg);
  console.log("wrote", file, svg.length, "bytes");
}
