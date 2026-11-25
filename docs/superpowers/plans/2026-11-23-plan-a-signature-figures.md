# Plan A — Signature figures and equipment experience

> For agentic workers: use subagent-driven-development or executing-plans task by task.

**Goal:** Replace the low-poly equipment visuals with audited, detailed anatomy figures and keep Three.js as an opt-in 360° toggle.

**Spec:** `docs/superpowers/specs/2026-11-23-spor-nation-visual-and-accessibility-design.md`

## Global constraints

- Site tokens: `#0b0d0f`, `#c6ff3d`, `#ff6b35`, Bebas Neue + Inter, radius 18/10.
- Anatomy kit at `tools/anatomy/kit/`; all figures built by Node ESM scripts under `tools/anatomy/figures/`.
- A figure ships only after `audit passed`, `line ends: 0`, and 4× close-ups in both themes pass.
- Real equipment data comes from `spor-nation-core/includes/setup.php:504-532`.

## File structure

- `tools/anatomy/figures/<name>/build.mjs` — geometry and standalone page for one figure.
- `tools/anatomy/figures/<name>/shots/` — verification PNGs.
- `tools/anatomy/figures/equipment-data.mjs` — the six records, single source of truth for readouts.
- `gym_system/wp-content/themes/spor-nation/assets/svg/equipment-<name>.svg` — generated figure markup.
- `gym_system/wp-content/plugins/spor-nation-core/includes/equipment-figure.php` — shortcode.
- Modify theme `front-page.php`, `archive-sn_equipment.php`, `single-sn_equipment.php`, `functions.php`, `main.css`.

## Tasks

### Task 1 — Barbell spike (Figure, 40–80 parts)

- [ ] Write `tools/anatomy/figures/barbell/build.mjs` using `kit/iso-kit.mjs`: base plate on feet, grooved deck, corner screws, two upright rests, shaft with knurl, collars with thumbscrews, two plate stacks with hubs and ridges, end caps, etched label plate, contact shadow.
- [ ] Card corners: `Fig 01` · `Olympic barbell` · `Sürükle / odaklan` · readout from real meta (`20 kg bar · 300 kg capacity`).
- [ ] Build `--light` variant and share the same model module.
- [ ] Run `node build.mjs --audit` → `audit passed`; `node scripts/lines.mjs page.html --out shots/lines.png` → `line ends: 0`.
- [ ] Capture desktop (1440), phone (390), both themes; read every PNG; iterate until no bare face at 4×.
- [ ] Commit.

### Task 2 — Remaining five equipment figures

- [ ] Repeat Task 1 for dumbbell, kettlebell, treadmill, ball, bench, each 40–80 parts, same family vocabulary.
- [ ] Run the same audit/line/capture gate per figure; commit each.

### Task 3 — Hero barbell (Hero, 80–150 parts)

- [ ] Extend the barbell figure with the mechanism detail that earns Hero size; keep one lit accent.
- [ ] Verify with the full gate plus a slowed contact sheet across the idle tour.
- [ ] Commit.

### Task 4 — Shortcode and integration

- [ ] Add `[sn_equipment_figure id="…"]` in `equipment-figure.php`, enqueuing no JS; inline the SVG with title/desc/role and a `<noscript>` text alternative.
- [ ] Swap canvases for shortcode output in `front-page.php`, `archive-sn_equipment.php`, `single-sn_equipment.php` and the showcase shortcode.
- [ ] Add figure tokens to `main.css` and verify dark, light and high-contrast themes.
- [ ] Commit.

### Task 5 — 360° toggle and bundle gating

- [ ] Add a `360° spin` button to the single-equipment stage that mounts the existing Three.js viewer on demand.
- [ ] Change `sn_needs_three()` in `functions.php` so the 603 KB bundle loads only on single equipment pages.
- [ ] Verify drag, wheel, keyboard, off-screen pause and reduced motion still work when toggled.
- [ ] Commit.
