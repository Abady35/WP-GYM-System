# Plan C — Accessibility panel

> For agentic workers: use subagent-driven-development or executing-plans task by task.

**Goal:** Give every page a fixed bottom-right accessibility button that opens a panel of options, including read aloud.

**Spec:** `docs/superpowers/specs/2026-11-23-spor-nation-visual-and-accessibility-design.md`

## Global constraints

- Existing text-size and high-contrast localStorage keys must keep working (`snTextSize`, `snContrast`).
- Panel must be reachable and usable at 320 px width with keyboard only.
- Every preference persists and is restored before first paint.
- WCAG 2.1 AA: 4.5:1 text, 3:1 UI, visible focus, no hover-only controls.

## File structure

- Modify `header.php` (remove inline group), `footer.php` (add fixed button + panel).
- Modify `assets/css/main.css` (panel styles, root classes, remove old `.sn-a11y` desktop rules).
- Modify `assets/js/main.js` (panel behaviour, new toggles) or add `assets/js/accessibility.js`.
- Modify `functions.php:224-240` (inline pre-paint restore).
- Modify `spor-nation-core/assets/js/booking.js` (live regions, validation focus).

## Task 1 — Fixed button and panel shell

- [ ] Add a 52×52 px fixed button at `right: 20px; bottom: 20px` with `aria-label`, `aria-expanded`, `aria-controls`; add the panel markup with a heading, close button and grouped option rows.
- [ ] Panel opens upward, `min(320px, 100vw − 32px)`, transform/opacity transition; focus first control on open, Escape closes and restores focus, click-outside closes.
- [ ] Remove the header group and the two `display: none` mobile rules; the new control works at every width.
- [ ] Verify at 1440, 768, 390 and 320 px; keyboard only; high contrast on.
- [ ] Commit.

## Task 2 — Existing and new display options

- [ ] Move text size A/A+/A++ and high contrast into the panel, keeping their hooks and keys.
- [ ] Add switches for manual reduced motion, readability mode, underline links and focus mode; each sets one root class and one localStorage key.
- [ ] Extend the inline bootstrap in `functions.php` to restore all keys before paint; verify no flash on reload.
- [ ] Add high-contrast coverage for figure SVGs and booking widgets; verify 4.5:1 across all states.
- [ ] Commit.

## Task 3 — Read aloud

- [ ] Use `speechSynthesis` with `lang = "tr-TR"` and prefer a Turkish voice; read `<main>` while excluding nav, footer, forms and canvases.
- [ ] Play/pause/stop, speed 0.75×/1×/1.25×, sentence highlight via `boundary` events, `aria-live` status, Alt+R shortcut, Escape stops.
- [ ] Hide the control or show an explanation when the API is unsupported.
- [ ] Verify in Chromium with Turkish text; verify it stops on navigation and on form focus.
- [ ] Commit.

## Task 4 — Booking screen-reader flow

- [ ] Add `aria-live="polite"` announcements for slot list changes and booking success/pending states.
- [ ] Add `role="alert"` validation summaries and move focus to the first invalid field.
- [ ] Set busy state on submit buttons while the AJAX request is in flight.
- [ ] Verify with a screen reader (or ARIA snapshot) for PT and hall booking, including a failed submit.
- [ ] Commit.

## Task 5 — Figure accessibility and documentation

- [ ] Add `<title>`, `<desc>` and `role="img"` to every generated figure SVG, with a text equivalent of the live readout.
- [ ] Update the Erişilebilirlik page and the delivered user guide to describe the new panel and read-aloud option.
- [ ] Commit.
