# Plan D — Polish and delivery

> For agentic workers: use subagent-driven-development or executing-plans task by task.

**Goal:** Finish the visual system, add printable sheets, remove dead weight, and verify the whole site.

**Spec:** `docs/superpowers/specs/2026-11-23-spor-nation-visual-and-accessibility-design.md`

**Depends on:** Plans A, B and C.

## Tasks

### Task 1 — Printable sheets

- [ ] Write `tools/anatomy/figures/*/sheet.mjs` specs for the barbell figure and a program instrument.
- [ ] Run `node scripts/print.mjs sheet.mjs --format all --png` and read every page.
- [ ] Add a PDF download link on the relevant card using the kit's PDF button.
- [ ] Commit.

### Task 2 — Font and CSS cleanup

- [ ] Delete unreferenced `assets/fonts/font-10…37.woff2` (~0.8 MB); verify `fonts.css` references only 1–9.
- [ ] Harmonise spacing, radius and focus states across dark, light and high-contrast themes.
- [ ] Verify no selector-specificity conflicts were introduced.
- [ ] Commit.

### Task 3 — Final verification

- [ ] Run every figure audit and line check again after integration.
- [ ] Capture all changed pages at 1440 and 390 px in both themes plus high contrast.
- [ ] Check console for errors, measure bundle sizes, confirm Three.js loads only on detail pages.
- [ ] Refresh the deliverables screenshots and the user guide.
- [ ] Commit.
