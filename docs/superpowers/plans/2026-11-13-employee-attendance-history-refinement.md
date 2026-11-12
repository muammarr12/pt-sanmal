# Implementation Plan — Employee Attendance History Refinement

**Date:** 2026-11-13  
**Spec:** `docs/superpowers/specs/2026-11-13-employee-attendance-history-responsive-filter-design.md`  
**Branch:** `fix/attendance-camera-location-snapshot`

## Execution contract

Implement the approved specification in small TDD slices. For every behavior change:
1. Add the smallest real Blade/Pest assertion first.
2. Run the focused test and record the expected RED result.
3. Implement the minimum change.
4. Run the focused test to GREEN, then related regression tests.
5. Inspect the diff and preserve unrelated work.

Do not claim RED/GREEN or browser verification unless commands actually ran in the project runtime. This GitHub-only session can read/write repository files but cannot run Artisan, Pint, Vite, browser automation, or `audit_project.py`; arrange a local verification handoff for those commands if no runtime becomes available.

## Baseline and guardrails

- Confirm the target branch head and re-read the approved spec before editing.
- Inspect current component owners, all consumers of `x-ui.filter-panel`, `x-ui.filter-toggle`, paginator view, translation files, attendance-history page, and relevant Pest suites.
- Preserve all existing attendance data, evidence, authorization, routes, filters, query keys, export behavior, pagination page size, and controller logic.
- Preserve default modal behavior for Employee Leave Requests and all consumers omitting the new variant.
- Use existing SanMal tokens and Admin panel visual conventions; no new dependencies or raw color literals.
- Keep all changed user-facing strings and accessible labels in Laravel localization files.
- Do not remove audit fields from persistence or authorized admin surfaces.

## T1 — Responsive shared filter panel (TDD)

1. Add tests for the new explicit `presentation="responsive"` contract, one slot render, default modal compatibility, and Leave Requests modal behavior.
2. Verify tests fail for missing responsive presentation.
3. Implement responsive presentation in `x-ui.filter-panel`:
   - `modal` remains default and retains existing markup/behavior.
   - `responsive` renders one slot/form DOM.
   - Under 768px: accessible modal with backdrop, focus trap, Escape/backdrop/close dismissal, scroll lock and focus restoration.
   - At/above 768px: inline Admin-reference card/disclosure in normal flow, no modal semantics/trap/backdrop/scroll lock.
   - One caller-owned Alpine state; breakpoint changes must not duplicate/remount the form.
4. Add/adjust trigger ARIA state and compact desktop collapse affordance.
5. Run focused component tests and Leave Requests regression tests.

## T2 — Toolbar and pagination (TDD)

1. Add tests for Filter-before-Export ordering, equal mobile dimensions/right alignment, opt-in compact paginator and hidden one-page paginator.
2. Verify RED.
3. Reorder the Attendance History toolbar only; use responsive equal-width buttons on mobile and intrinsic sizing on desktop, right-aligned.
4. Add page-scoped compact paginator option without changing global paginator defaults; preserve Laravel links/query strings and accessible current/disabled states.
5. Render pagination only when `hasPages()`.
6. Run focused page/pagination tests.

## T3 — Summary cards and list heading (TDD)

1. Assert employee-facing labels, concise descriptions, human-readable date count, absence of the redundant period/order summary row, and absence of the page-size implementation note.
2. Verify RED.
3. Refine only Attendance History card hierarchy and copy, retaining all metric values/semantics and localization.
4. Run focused page tests and translation checks.

## T4 — Date-group cards and notices (TDD)

1. Add assertions for localized activity count, natural administrative/leave labels, and no-clock-record explanation.
2. Verify RED.
3. Refine copy and card hierarchy without changing status derivation, reason data, or permission behavior.
4. Run affected workflow tests.

## T5 — Event rows (TDD)

1. Add assertions for photo retention wording, correction copy, and absence of raw enum/source identifiers in list rows.
2. Verify RED.
3. Refine row hierarchy while preserving timestamp, work type, location snapshot, photo availability/download, and explicit detail action.
4. Run affected workflow tests.

## T6 — Event detail dialog (TDD)

1. Add assertions for human-readable sections (Waktu, Lokasi kerja, Bukti lokasi, Pekerjaan, Foto absensi, Catatan) and absence of implementation diagnostics from employee view.
2. Verify RED.
3. Reorganize visible detail labels and sections. Keep original/effective times, coordinates, photo retention facts, and correction explanation where applicable. Never claim location is verified unless source data supports it.
4. Preserve audit data and admin access; only employee-facing rendering changes.
5. Run focused detail, authorization, photo, correction, and GPS/location tests.

## T7 — Empty state and accessibility copy (TDD)

1. Add assertions for selected-range explanation, filter recovery path, localized dialog labels, and accessible names.
2. Verify RED.
3. Implement concise empty state and consistent localized accessibility copy.
4. Run localization/accessibility-related tests.

## T8 — Regression and visual verification

- Run focused suites for UI filter panel, admin filter panel, Employee Leave Requests, Attendance History, export, pagination, corrections, photo, and GPS/location.
- Run full `php artisan test`, Pint, frontend production build, strict `audit_project.py`, project-owned accessibility/localization checks.
- Browser-check 360, 767, 768, 769, 1024, 1280px in Light/Dark; keyboard, focus return, Escape/backdrop, reduced motion, long values, missing photos, corrected time, unverified location, empty/no-event and multi-page states.
- Inspect sibling workflows and all consumers for regressions.
- Record exact commands and outcomes. Separate source inspection from tests/browser evidence.

## Commit strategy

Use focused commits per completed slice when repository tooling permits. Do not merge, push to another branch, or create a PR without a separate explicit request. Do not overwrite concurrent branch changes; re-fetch current blob SHA before each sequential file update.

## Completion criteria

The approved spec's acceptance criteria all hold; tests were observed failing before each implementation and pass after; full-suite/static/browser verification is either completed with evidence or clearly marked as unavailable and handed off. Final review covers the entire branch diff.


## Execution ledger — 2026-11-13

- Plan created on target branch: commit `8365b7eb`.
- Added responsive filter component tests: `4e3133fa`; implemented responsive opt-in variant: `47adcf55`; tightened desktop disclosure target: `6bbd09e4`, `7aab392d`.
- Added page-level responsive/filter/copy assertions: `78451fa3`, `a232b7c3`, `c7bf8575`.
- Added compact pagination tests: `4d57211b`; paginator variant and page-scoped invocation: `3f9f30ad`, `0e87be20`, `9783a819`.
- Attendance History page copy/layout/detail refinement: `274b9ee2`, `f495aeef`, `0a5b0089`, `ea65e305`.
- Updated component/UX ownership and route QA tracking: `8cbb170f`, `51fd1319`, plus subsequent documentation updates.
- **Ruling:** keep working on the explicitly requested branch without rebasing/merging `main` — branch comparison shows it is 3 commits behind and 105 commits ahead; syncing is outside this UI task and could introduce unrelated changes.
- **Verification limitation:** no local checkout, shell, Artisan, Pint, browser, or GitHub Actions dispatch tool is exposed in this session. No test command has been run, so RED/GREEN is not observed and no passing status is claimed. Run the focused and full verification commands in the plan before accepting the implementation.

- **Ruling:** describe coordinate capture as `Lokasi tercatat`, not `Lokasi terkonfirmasi` — the view's source condition proves a captured, valid coordinate pair, not independent verification of the employee's physical presence. A false verification claim would be misleading.
- **Ruling:** use `Belum ada catatan masuk atau pulang untuk tanggal ini.` for no-event dates — the grouped status can originate from multiple sources, so do not claim it follows a note/leave unless that source is actually present.

- Final source-review correction: coordinate state is consistently named `hasLocationCoordinates` in the Blade payload and UI; obsolete `gpsVerified` / `$validCoordinates` references were removed in `6f6447a3`.
- Regression coverage was extended to ensure Employee Leave Requests retains the modal default (`98dc0406`); copy assertions now check the truthful `Lokasi tercatat` wording (`89fcd27d`).
- **Ruling:** omit a separate `Lokasi tercatat` boolean label — it could be misread as the work address being absent when only coordinates are unavailable. Show the map point/accuracy when present and a concise `Titik lokasi belum tersedia.` note otherwise.
- Additional page regression coverage: employee-facing summary/photo copy and zero-valued latitude/longitude map coordinates (`b56bb082`, `69b65fc0`); detail presentation uses a neutral unavailable-point message rather than an ambiguous location-status assertion (`7f097d1a`, `0b9b8124`).


## Follow-up slice — desktop Attendance History filter placement

- **Owner request:** desktop filter is expanded on initial load, uses a persistent collapsible disclosure, has no Filter trigger button, and sits above Export. Mobile retains the Filter trigger and modal.
- Added an independent desktop disclosure model to the responsive x-ui.filter-panel; the desktop title/chevron are inside the persistent card surface but outside the collapsible filter-fields region, so the panel can always be reopened.
- Attendance History initializes filterDesktopOpen: true, renders the shared filter panel before the toolbar, hides its Filter trigger at md and above, and keeps Export right-aligned.
- Updated page and shared-component assertions for initial desktop expansion, disclosure placement inside the card, disclosure persistence, responsive modal state, and panel/export ordering.
- **Owner follow-up:** moved the desktop heading and chevron into the filter card container, leaving only the filter fields collapsible. Removed the separate `Periode: ... · Terbaru/Terlama dahulu` summary row; date range and order remain available in the filter controls. Updated the spec, UX contract, and regression assertions.
- **Accessibility follow-up:** one shared heading is rendered for both breakpoints; the desktop chevron controls the collapsible fields container through its own `aria-controls` target, while the panel section remains the mobile Filter trigger target.\n- **Verification:** source-level review only. Pest/Pint/build/browser checks have not been run in this GitHub-connector-only session.
