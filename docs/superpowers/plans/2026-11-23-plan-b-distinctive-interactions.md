# Plan B — Distinctive interactions

> For agentic workers: use subagent-driven-development or executing-plans task by task.

**Goal:** Add four data-driven features that make the site feel purpose-built rather than themed.

**Spec:** `docs/superpowers/specs/2026-11-23-spor-nation-visual-and-accessibility-design.md`

**Depends on:** Plan A (figure kit and figure tokens).

## Global constraints

- All availability and package data comes from the existing custom tables; no new endpoints beyond the current AJAX pattern.
- Every dynamic region gets `aria-live` and a text alternative.
- Dark, light and high-contrast themes must all work.

## Tasks

### Task 1 — Facility floor plan

- [ ] Build an isometric SVG plan of the complex showing the four halls (two basketball courts, one volleyball/futsal hall, one functional studio) from `sn_hall` and `wp_sn_availability`.
- [ ] Hover/focus a hall shows capacity, hourly rate and the next free slot; click goes to the reservation page with that hall preselected.
- [ ] Add a text-based list fallback for screen readers and no-SVG environments.
- [ ] Add `[sn_facility_plan]` shortcode and place it on the Tesis page.
- [ ] Verify at 1440 and 390 px, with keyboard only, and with high contrast on.
- [ ] Commit.

### Task 2 — Program instrument figures

- [ ] For each program, render an anatomy-style dial/gauge figure driven by real level, duration and capacity fields; one shared module, values from post meta.
- [ ] Add `[sn_program_instrument id="…"]` and place it in the program single template.
- [ ] Verify readout matches the database values for all six programs.
- [ ] Commit.

### Task 3 — Schedule board for booking slots

- [ ] Replace the plain slot button grid in `booking.js` with an 08:00–22:00 board: busy slots visibly closed, capacity shown, selection highlighted.
- [ ] Keep the existing AJAX actions `sn_pt_slots` and `sn_hall_slots`; announce changes through an `aria-live` region.
- [ ] Verify keyboard selection, a fully booked day, and a slot that becomes busy between load and submit.
- [ ] Commit.

### Task 4 — Member credit strip

- [ ] Render `wp_sn_member_packages` credits as a depleting ticket strip with next booking and trainer from `wp_sn_pt_bookings`.
- [ ] Add to the Hesabım page via the account shortcode.
- [ ] Verify zero credits, one credit, many credits and an expired package.
- [ ] Commit.

### Task 5 — One orchestrated hero moment

- [ ] Replace scattered `sn-reveal` entrances on the front page with a single hero sequence; keep reveals only for content entering view once.
- [ ] Respect reduced motion and the new manual motion switch from Plan C.
- [ ] Verify with a slowed capture that nothing pops and the page still reads with motion off.
- [ ] Commit.
