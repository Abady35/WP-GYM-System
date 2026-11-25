# Spor Nation — Professional visual identity and accessibility

Date: 2026-11-23
Status: approved by project owner

## Intent

The site already has strong bones: a custom WordPress theme, a booking engine, a coherent dark/lime design system, and a Three.js equipment experience. Its weak point is the equipment itself — eight procedural models built from boxes and cylinders, which read as placeholders. The owner wants the objects to look like real, precision-made machines, and wants the site to feel more distinctive overall. The owner also asked for an expanded accessibility toolkit, presented as a single fixed button at the bottom-right that opens a panel of options.

## Goals

- Equipment becomes the signature visual: detailed, instrument-grade isometric figures driven by real equipment data.
- The site gains distinctive, data-driven interactions: facility floor plan, program instruments, schedule board, member credit strip.
- Accessibility expands beyond the current three text sizes and high-contrast toggle, with a mobile-accessible panel.
- Everything matches the existing tokens: ink `#0b0d0f`, lime `#c6ff3d`, orange `#ff6b35`, Bebas Neue + Inter.

## Non-goals

- No online payment, no redesign of the booking rules or admin workflows.
- No migration off WordPress, no new framework on the front end.
- No use of anatomy's beta 3D turn mode in production.

## Anti-goals (what would make this a failure)

- Figures that read as diagrams or floating boxes rather than real objects.
- A figure that looks detailed at 1× but has bare faces or empty corners at 4×.
- Losing keyboard access, reduced-motion support, or existing content.
- Shipping the 603 KB Three.js bundle on pages that no longer use it.

## Constraints

- WordPress 7.x, PHP 8.3, MariaDB; theme `spor-nation`, plugin `spor-nation-core`.
- Hand-written CSS in `assets/css/main.css`; tokens at lines 6–24.
- All shortcodes live in the core plugin; content lives in the database and is seeded by `includes/setup.php`.
- The anatomy kit is installed under `tools/anatomy/` (upstream MIT-licensed); build scripts are Node ESM.
- The current accessibility controls are in `header.php:85-92`, hidden below 1024 px.

## Approaches considered

1. **Layer anatomy figures beside the existing Three.js models.** Lowest risk, but leaves the weak low-poly objects as the primary visual — fails the "professional" goal.
2. **Replace Three.js entirely with anatomy figures using the beta 3D turn mode.** Most cohesive on paper, but the turn mode is beta, needs 15–20 minute audits per figure, and is unproven in production.
3. **Deepen the Three.js primitives in place.** Cheapest, but the primitive kit is the detail ceiling and there is no geometry audit.

## Chosen approach

Anatomy figures become the primary equipment visual everywhere. Three.js is retained only as an explicit "360° spin" toggle on the equipment detail page. This trades free-spin on the hero, showcase and cards for instrument-grade detail everywhere, while preserving the existing viewer where its interactivity matters.

## The design

### Figure family

Six Figures (40–80 parts each) for the six equipment records, plus the barbell as a Hero figure (80–150 parts) for the homepage. Each object is built from real parts: knurled shaft, collars with thumbscrews, plate ridges and hubs, end caps, an etched label plate, bolt dots, a base plate on feet with a ruler strip. Every figure carries a card with Fig number, title, hint and a live readout of real equipment meta (brand, weight, capacity, material). Dark and light themes; idle tour; still under reduced motion.

### Verification gate

A figure ships only when `node build.mjs --audit` ends `audit passed`, `scripts/lines.mjs` reports `line ends: 0`, and 4× close-ups in both themes at 1440 px and 390 px show no bare faces, empty corners, tone staircases or popping shaders.

### WordPress integration

New `[sn_equipment_figure id="…"]` shortcode in the core plugin renders the generated inline SVG. Canvases in `front-page.php`, `archive-sn_equipment.php`, the showcase shortcode and `single-sn_equipment.php` are replaced. `three-scene.js` is enqueued only on single equipment pages behind the 360° toggle.

### Distinctive interactions

- Interactive isometric facility plan with live hall availability from `wp_sn_availability`, click-through to reservation.
- Program instrument figures driven by real level, duration and capacity.
- Booking slots as an 08:00–22:00 schedule board with visibly closed busy slots.
- Member credit strip from `wp_sn_member_packages`, with next booking and trainer.
- One orchestrated hero moment instead of scattered reveals.

### Accessibility panel

A fixed 52×52 px button 20 px from the bottom-right on every page opens a 320 px panel above it. Options: text size A/A+/A++; high contrast; manual reduced motion; readability mode; underline links; focus mode; read aloud with speed control; reset all. Focus moves into the panel on open, Escape closes and restores focus, click-outside closes. Every preference persists in localStorage and is restored by the inline bootstrap before first paint. Read aloud uses `speechSynthesis` with `lang="tr-TR"`, sentence highlighting and an `aria-live` status. Booking forms gain live-region announcements, `role="alert"` validation summaries and focus moved to the first invalid field. Every figure SVG gets `<title>`, `<desc>` and `role="img"`.

## Delivery sequence

- Plan A — signature figures and equipment experience.
- Plan B — distinctive interactions.
- Plan C — accessibility panel.
- Plan D — polish and delivery.
