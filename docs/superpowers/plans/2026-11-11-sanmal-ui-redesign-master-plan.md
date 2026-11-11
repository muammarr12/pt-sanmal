# SanMal UI Redesign — Master Implementation Plan

**Last consolidated:** 2026-11-11  
**Repository:** `leonsmith128/pt-sanmal`  
**Workspace branch:** `feature/ui-foundation-standardization`  
**Integration target:** `feature/ui-redesign` via umbrella PR #41  
**Execution:** sequential, reviewable commits on the existing workspace branch; no extra branch/worktree  
**Design authority:** [Application-wide UI/UX design](../specs/2026-11-11-application-wide-ui-standardization-design.md)  
**Status:** Active master plan — this is the single implementation plan for the SanMal UI Redesign program.

## Document authority and navigation

This file is the **only active master implementation plan** for the SanMal UI Redesign program. It consolidates the original F0–F6 redesign roadmap and the later UI Foundation Standardization work into one dependency-aware execution sequence.

Read in this order:
1. `AGENTS.md` — mandatory repository rules, protected contracts, and branch workflow.
2. This master plan — current scope, task order, progress, blockers, and next action.
3. `DESIGN.md` — visual design tokens and role dialects.
4. `docs/ui/UX-CONTRACT.md` and `docs/ui/COMPONENT-OWNERSHIP.md` — interaction behavior and canonical component ownership.
5. `docs/ui/PAGE-ADOPTION-MATRIX.md` and `docs/ui/UI-FOUNDATION-QA.md` — page coverage and evidence, respectively.
6. A feature-specific spec/audit/QA note only when the current task points to it.

Do not execute the superseded F0/F1 plan or the standalone UI Foundation plan. Their paths now contain migration notices pointing here. Historical design specs remain for decision traceability; they do not override current `AGENTS.md`, this plan, `DESIGN.md`, or the current UX contract.

### How the former F phases map into this plan

| Original UI Redesign phase | Consolidated workstream |
|---|---|
| F0 — baseline and bug log | T0 — baseline audit and regression triage |
| F1 — shared foundation and role shells | T1–T5 — ownership, datepicker, theme, semantic tokens, shared components |
| F2 — Employee mobile | T7 — Employee workflow adoption |
| F3 — Admin data master | T6 — Admin workflow adoption |
| F4 — Admin operational | T6 — Admin workflow adoption |
| F5 — shared and Auth | T8 — Auth/system and shared workflow adoption |
| F6 — final cross-application QA | T9–T10 — application-wide QA, documentation, cleanup, PR finalization |

This mapping replaces the old F0–F6 execution checklist; it does not discard already merged or completed work. Existing feature-specific specs, audits, and QA reports remain supporting evidence, not competing master plans.

### Branch and PR model

`feature/ui-foundation-standardization` is the **working workspace** for the ongoing UI Redesign integration into `feature/ui-redesign`; it is not a second product roadmap or a destination branch. Continue commits on this branch and keep PR #41 as the umbrella integration PR. Do not create another branch/worktree, merge, rebase, or retarget the PR without the owner's explicit approval. Reconcile branch divergence before any merge decision.

## Working rules

- Do not create a branch or worktree.
- One coherent task/commit at a time; keep the branch buildable where practical.
- Use test-first for bug fixes and shared component behavior.
- Do not install or replace UI dependencies without explicit approval.
- Preserve backend names, validation, authorization, routes, URL state, timezone/date-only semantics, and domain behavior.
- Page hierarchy may change only when supported by an audit finding and a documented before/after rationale.
- Keep the Week Date Strip separate from Flatpickr.
- No local test/build/browser result is marked passed until the owner supplies actual output.
- Update ownership, adoption, and QA ledgers in the same task that changes the relevant behavior.

## Current execution snapshot — 2026-11-11

| Workstream | Current status | What is actually established | Remaining gate |
|---|---|---|---|
| T0 Baseline | In progress | Static route/page, date-field, theme-source, and regression triage is documented. Project show route anomaly was excluded after owner approval; owner reported focused test/Pint passing. | Fresh local baseline evidence, datepicker browser acceptance, theme-flicker reproduction, and remaining QA reconciliation. |
| T1 Ownership/contracts | Complete at source/documentation level | Canonical ownership, intentional overlaps, UX contracts, and repository guardrails are recorded. | Runtime accessibility/visual behavior remains part of later QA. |
| T2 Datepicker | Source implementation and pilot complete; acceptance pending | Shared single/range Flatpickr owner and selected pilots exist; Week Strip remains separate. | Owner local JS/PHP/Pint/build and manual browser acceptance; broad migration follows acceptance. |
| T3 Theme flicker | Pending evidence | Current source and initialization path were traced in the QA report. | Do not call fixed until initial paint, refresh, Livewire navigation, and repeated theme switching are reproduced and verified. |
| T4 Semantic colors | Source migration complete; visual acceptance pending | Semantic token migration, domain status adapters, and regression guards are implemented. Owner has reported tests passing after this work. | Light/Dark contrast and visual state QA still need evidence tied to the tested commit. |
| T5 Shared components | In progress — T5.1–T5.7 source audits and implementation/test preparation are recorded | T5.2–T5.4 owner-reported focused verification remains as previously recorded; T5.5 Flash Message coverage added; T5.6 submit-guard cleanup and Photo Preview reduced-motion fixes committed; T5.7 export/pagination/table ownership audited. | Owner-run focused PHP/JS tests, Pint, build, and outstanding browser QA (including T5.4 Checkbox keyboard/Light/Dark) remain mandatory. |
| T6–T8 Page adoption | Existing redesign work plus matrix adoption; verification remains separate | The current page matrix records 40 active rendered page routes as adopted. Earlier page-specific work and merged PRs remain in Git history and their QA reports. | Reconcile current source/PR status and local verification for every page; do not infer browser acceptance from `adopted`. |
| T9–T10 Final QA | Not started | Acceptance and evidence requirements are defined below. | Start only after relevant adoption and local verification gates are satisfied. |

**Current next task: T5 verification checkpoint.** Source implementation for T5.5–T5.7 has been audited and the identified gaps have focused tests/fixes committed. The owner must run the consolidated T5 verification commands and complete the remaining Checkbox/overlay keyboard, focus, reduced-motion, and Light/Dark browser checks before T5 can be accepted. Preserve current visual design, Flux ownership, native semantics, and all business behavior.

## Dependency overview

```text
T0 Baseline audit & regression triage
 ├── T1 Canonical ownership + UX contracts
 │    ├── T2 Datepicker single/range foundation
 │    ├── T3 Theme flicker diagnosis + fix
 │    ├── T4 Semantic color/token reconciliation
 │    └── T5 Shared component hardening
 │          ├── T6 Admin workflow adoption
 │          ├── T7 Employee workflow adoption
 │          └── T8 Auth/system adoption
 └───────────────────────────────────────────────────────────────┐
 T2 + T3 + T4 + T5 ───────────────────────────────────────────────┤
 T6 + T7 + T8 ────────────────────────────────────────────────────┘
                                  T9 Application-wide QA
                                  T10 Docs, cleanup, PR finalization
```

The diagram shows logical blockers. T2–T5 may proceed in separate sequential slices after T1; do not parallelize conflicting changes to shared tokens or component owners on this single branch.

## T0 — Baseline audit and regression triage

**Blocked by:** None.

**Deliverable:** A current, evidence-based baseline of routes, shared UI owners, date inputs, theme behavior, color drift, and known test failures.

- [x] Reconfirm active branch/head during consolidation: `feature/ui-foundation-standardization` at `e097e9dfd3ce576505b4b343e229a98ef08eed74`; PR #41 targets `feature/ui-redesign`. GitHub compare currently reports the branches as diverged (workspace head 441 commits ahead and 1 behind). This is a merge/rebase blocker to reconcile later, not permission to rewrite history.
- [ ] Reconcile route inventory and the 40 existing route-backed page entries against current routes, Livewire page registrations, Auth/Fortify views, and system/error pages. Static source reconciliation completed: 40 matrix entries align structurally; Fortify route registration was confirmed by owner `route:list`. No app-owned error Blade views exist in the tracked page tree. Project show has no controller action/view or discovered caller; owner approved excluding it. Expected RED was observed and the route was excluded with `except(['destroy', 'show'])`; owner reports focused Project test + Pint GREEN (tested SHA/raw output not supplied). Request-level/browser page-family verification remains in broader QA. See `docs/ui/UI-FOUNDATION-QA.md`.
- [ ] Complete inventory of date-like Flux fields, all date filters, and any non-native date widgets. Source inventory now finds 16 date-only input declarations across 10 files: 15 active controls across 9 files plus one dormant legacy native input. Admin attendance controls flow through x-ui.input → flux:input; no flux:date-picker or JavaScript-generated date/time input was found in tracked current files. Six active semantic range pairs and three active single-date fields are classified; six `datetime-local` inputs across 5 files remain separate. See `docs/ui/UI-FOUNDATION-QA.md`.
- [ ] Complete semantic classification and binding/URL contract audit. Updated source classification: all six pairs (Project, Leave create, Audit Log, Admin attendance, Employee requests, Employee attendance history) are semantic ranges; Employee joined_at fields and Admin daily recap date are single. Preserve both backend names/properties/query keys for each range. Six datetime-local inputs remain separate.
- [ ] Reproduce and classify initial FOUC vs transition flicker vs component reinitialization. Static trace found `@fluxAppearance` in `partials.head` after `@vite`; Flux reads `localStorage['flux.appearance']` and applies `.dark`. Runtime/browser reproduction is still required.
- [ ] Complete hardcoded/legacy color inventory. Initial scan found raw color declarations in `app.css` plus residual red/blue utility classes in several active page/component views; record semantic intent before mapping.
- [x] Inspect previously reported failures and QA notes; runtime rerun is still pending. Historical failures are not classified as regressions without a fresh baseline.
- [ ] Record baseline command output, environment blockers, and commit SHA in `docs/ui/UI-FOUNDATION-QA.md`.
- [ ] Do not classify an existing failure as a regression without comparing the baseline and the relevant change.

**Acceptance:** Every relevant page and field is inventoried; each finding has source, risk, owner, and verification path; unresolved baseline failures are separated from regressions.

## T1 — Canonical component ownership and contracts

**Blocked by:** T0 for behavior-changing implementation. Source-level ownership and contract documentation may proceed while owner-performed browser inspection is pending.

**Ruling (owner-directed sequencing):** Continue T1 as a documentation/source-audit task without changing component behavior. The owner will inspect the datepicker manually in the browser; the Playwright run is deferred because the local test requires Employee credentials that were not configured. Theme-flicker reproduction and exhaustive color inventory remain open in T0 and are not treated as resolved by this task.

**Deliverable:** One maintained answer for which component owns each repeated UI capability and how it behaves.

- [x] Reconcile Flux, x-ui.*, x-admin.*, x-employee.*, x-attendance.*, x-dashboard.*, and Auth ownership against current source.
- [x] Identify duplicate/overlapping owners and choose reuse, compatibility adapter, intentional distinction, or no generic owner.
- [x] Define button intent/emphasis mapping and field/error, feedback, overlay, table/list, filter, navigation, and loading state contracts without inventing new runtime APIs.
- [x] Maintain DESIGN.md, docs/ui/UX-CONTRACT.md, and docs/ui/COMPONENT-OWNERSHIP.md.
- [x] Define allowed domain variants and explicit exception policy.
- [x] Add repository review guidance in AGENTS.md to prevent new screen-local component drift.

**Acceptance:** No repeated capability used in upcoming migration has unresolved ownership; contracts map to actual source owners and existing focused tests. Runtime accessibility/visual behavior remains subject to later owner browser QA and T9.

**Verification boundary:** GitHub source inspection and current Livewire/Flux documentation were reviewed. No application runtime, PHP test, Pint, build, or browser test was executed in this environment.

## T2 — Shared Flatpickr datepicker: single and range

**Blocked by:** T0, T1.

**Deliverable:** One reusable single/range datepicker foundation plus a deliberately small pilot. Complete migration of the remaining app-owned date-only fields belongs to T6–T8 after the owner accepts the foundation in manual browser QA.

**Ruling (owner-directed sequencing):** Proceed with the reusable source foundation while T0's manual browser inspection is pending. The owner asked to defer Playwright and will inspect/use the new component directly in the browser before broad page migration. Keep all non-pilot date-only fields unchanged until that initial manual check is accepted.

**Source implementation checkpoint:**
- [x] Define the public Blade/Livewire interface after reviewing all field bindings and validation contracts: x-ui.date-picker with single/range mode, endpoint names/values, constraints, state, and paired Livewire model props.
- [x] Implement single and range modes through one generic Alpine/Flatpickr owner: resources/js/components/date-picker.js.
- [x] Use one visible Flux input in range mode; hidden inputs retain both existing backend names and date-only values.
- [x] Centralize Indonesian locale, j F Y display, Y-m-d serialization, sampai range separator, placeholder, clear, min/max constraints, disabled/invalid/required states, and calendar accessibility label.
- [x] Preserve empty, start-only, end-only, malformed, and reversed initial values without silently reordering backend data.
- [x] Add Alpine/Livewire model watchers and Alpine destroy cleanup; keep the visible input morphable rather than putting Livewire directives inside wire:ignore.
- [x] Keep x-attendance.calendar and the Employee Week Date Strip separate from the generic date-only field.
- [x] Integrate a deliberately small browser pilot: Admin Attendance Livewire range, Audit Log GET range, and Employee joined_at single-date fields on create/edit; all other date-only fields remain unchanged.
- [x] Add JS and Blade component test specifications for single/range, clear, partial/invalid values, endpoint synchronization, Livewire model updates, Escape focus restoration, and cleanup.

**Pending verification/adoption:**
- [ ] Run npm run test:js, focused Blade component/syntax tests, Pint, and the Vite build in the owner's local environment. Test specifications were authored, but RED/GREEN and runtime results were not observed in this environment.
- [ ] Owner manual browser inspection of single and range controls, including selection, clear, validation restore, Livewire update, keyboard/Escape focus, popup placement, Light/Dark, reduced motion, and touch sizing. Playwright is deferred at the owner's request; do not mark browser QA passed.
- [ ] Preserve query-string state, defaults, validation, and workflow-specific constraints during each page migration.
- [ ] Verify Employee Week Date Strip synchronization only when the attendance workflow is adopted; the generic picker must not replace the Week Strip.
- [ ] Migrate inventoried date-only fields in later T6–T8 page adoption tasks; native inputs remain in place until the owner accepts the foundation.

**T2 foundation acceptance:** The canonical owner supports single and range modes; the pilot workflows preserve existing field names, values, validation/query/Livewire contracts; focused JS/Blade tests and build pass; and the owner accepts manual browser behavior. Full app-wide adoption is intentionally deferred to T6–T8. The Week Strip and domain date rules remain intact. The source implementation checkpoint alone does not satisfy acceptance.

**Static review note — 2026-11-11:** Re-read the current date-picker JS owner, Blade component, focused JS/Blade tests, CSS theme/reduced-motion/touch rules, and all four pilot integrations. The source contracts are internally consistent with the public single/range API and protected backend names. No production code was changed in this review. Local tests, Pint, build, and manual browser behavior remain unverified; the Playwright credential failure is an environment/setup failure and is not evidence of a datepicker defect.

## T3 — Diagnose and fix Light/Dark theme flicker

**Blocked by:** T0, T1.

**Deliverable:** Stable theme initialization and switching across shared components and all supported page shells.

**Ruling:** The owner explicitly declined Playwright and asked for a small UI-test footprint. This pass therefore applied only two source-backed consistency corrections (move Flux appearance initialization ahead of app assets; stop animating semantic colors on shared controls/buttons) and recorded a focused manual browser check. No browser reproduction or automated regression test was available in this environment, so these changes are provisional source corrections—not proof that the full refresh/navigation symptom is fixed. T3 remains open until owner-run manual verification identifies whether Livewire navigation has a separate remaining cause.

- [ ] Reproduce the issue and capture the exact component/page, browser, theme sequence, and timing.
- [ ] Trace preference persistence, initial inline/bootstrap script, root class/attribute mutation, CSS load order, Alpine initialization, Livewire morph, and component transitions.
- [ ] Add a focused regression test or browser reproduction before changing implementation.
- [ ] Fix the identified root cause; avoid global transition suppression or arbitrary delays.
- [ ] Ensure theme changes update tokens atomically for text, surfaces, borders, icons, controls, popovers, dialogs, and Flatpickr.
- [ ] Respect reduced-motion and avoid geometry/layout shifts.
- [ ] Owner-run manual browser check for initial paint, refresh, wire:navigate, and repeated Light↔Dark switching on representative Admin, Employee, and Auth shells. Playwright is intentionally deferred at the owner's request; do not claim browser verification until the manual result is recorded.

**Acceptance:** No visible wrong-theme flash or component flicker in supported browser checks; reduced-motion remains correct; no theme-specific content or state is lost.

## T4 — Semantic color and token adoption

**Blocked by:** T0, T1; T3 provides theme behavior baseline.

**Deliverable:** Shared components and page elements use consistent semantic colors in Light and Dark.

- [x] Create a source-to-semantic-role map for raw hex/RGB and legacy Tailwind color classes in `docs/ui/SEMANTIC-COLOR-AUDIT.md`.
- [x] Define/confirm tokens for surfaces, text, borders, controls, focus, brand, and feedback states; expose theme-aware aliases without changing palette values.
- [x] Migrate audited shared canonical components, domain-facing status adapters, and page-level residuals to semantic roles.
- [x] Review status markers, badges, buttons, links, icons, selected/active states, chart palette usage, overlays, and calendar states. No page-owned chart color definitions were found in the audited active Blade/CSS sources.
- [ ] Verify contrast for text and non-text controls in both themes; never use color alone for status. Owner visual QA remains pending.
- [x] Add static/token-drift checks and canonical token mapping regression coverage in `UiSemanticColorUtilityTest` and existing button/badge/calendar tests.
- [x] Document intentional brand/data-visualization colors and approved media/scrim/elevation exceptions in `docs/ui/SEMANTIC-COLOR-AUDIT.md` and `DESIGN.md`.

**Acceptance:** No unexplained hardcoded colors remain in migrated UI; semantic meaning and contrast are consistent across both themes. Source inventory and migration are implemented; acceptance remains pending owner-run tests/build and Light/Dark visual contrast review.

**Source implementation checkpoint — semantic color reconciliation (2026-11-11):**
- Preserved the existing palette and centralized literal hex values in `resources/css/app.css` theme/token declarations; audited all 120 tracked Blade templates for raw hex and inline color declarations. No raw hex values were found in Blade. Inline color declarations found in the legacy Admin attendance calendar use existing semantic CSS variables.
- Replaced legacy red/green/amber/blue/zinc utilities in audited shared components and Admin/Employee pages with semantic text, feedback surface, status, link, and focus utilities.
- Exposed Tailwind v4 aliases for feedback surfaces, focus, link/link-hover, and brand-blue foreground, each referencing existing theme-aware custom properties.
- Migrated status filter markers and attendance-history status tones; preserved visible labels, status identity, approval/operational separation, and behavior.
- Migrated the attendance evidence watermark divider from an isolated gold literal to the existing canonical `--color-sanmal-brand-yellow` CSS token; fixed white watermark text and its neutral shadow remain documented photo-legibility treatments.
- Added `tests/js/attendance-photo.test.js` to guard the watermark token binding; `npm run test:js` is part of the owner-run verification gate.
- Kept camera video/control chrome, camera busy scrim, photo-preview scrim, and neutral elevation/pressed-state shadows as documented intentional exceptions.
- Added `UiSemanticColorUtilityTest`; existing `UiSemanticButtonColorTokenTest`, `UiBadgeComponentTest`, `AttendanceCalendarIndicatorTest`, and `DomainStatusPresentationTest` remain part of focused verification.
- Remaining before T4 acceptance: owner-run focused tests, Pint, Vite build, and manual Light/Dark contrast/interaction QA per `docs/ui/UI-FOUNDATION-QA.md` and `docs/ui/SEMANTIC-COLOR-AUDIT.md`. This checkpoint is not a passing test/build or visual QA claim.

## T5 — Shared component hardening

**Blocked by:** T1 ownership/contracts. Work sequentially on existing canonical owners; do not create duplicate wrappers.

### T5.1 — Component inventory, ownership, and JavaScript audit

**Status: Complete — source audit only.**

- [x] Inventory canonical generic UI owners, domain adapters, Flux/native responsibilities, intentional overlaps, and existing focused tests.
- [x] Inspect JavaScript component registration and the reusable/domain module boundary, including `resources/js/app.js` and `resources/js/components/**`.
- [x] Record source-level findings and risk areas without changing product code.
- [x] Confirm no component consolidation or library replacement is justified by the current ownership evidence.

**Audit findings recorded 2026-11-11:**
- Canonical owners include `x-ui.button`, `x-ui.field/input/select/textarea/checkbox`, `x-ui.badge`, `x-ui.card`, page/layout components, feedback, modal/filter, export, notification, and photo preview.
- Intentional distinctions remain: inline `x-admin.filter-panel` vs modal `x-ui.filter-panel`; Alpine-owned `x-ui.modal` vs Livewire/Flux-owned `flux:modal`; generic `x-ui.photo-preview` vs attendance adapter; native/Flux tables vs domain cards.
- JavaScript inventory includes `date-picker.js`, `attendance-date-picker.js`, `attendance-camera.js`, `attendance-photo.js`, `location-address-picker.js`, `location-tracker.js`, `submit-guard.js`, and `temporary-password-copy.js`.
- Follow-up candidates: `submit-guard.js` registers a global `pageshow` listener without a visible `destroy()` cleanup; camera/GPS/submit-guard lifecycle tests are not represented by dedicated JS test files in the inspected inventory; photo preview and Admin disclosure reduced-motion behavior need focused verification; export modal IDs need multi-instance collision review.
- These are audit findings, not confirmed runtime defects. Verify call sites, Alpine lifecycle behavior, and broader test coverage before changing them.

**Verification boundary:** GitHub source inspection only. No local PHP, Pint, JS, build, or browser command was executed in this audit.

### T5.2 — Button contract hardening

**Status: Complete — owner-reported focused tests passed.**

**Scope:** `x-ui.button` over Flux. No visual redesign and no new public variant.

- [ ] Inspect the component implementation and representative Admin, Employee, and Auth consumers before changing it.
- [ ] Verify semantic output: anchor for `href`, button for actions, safe default `type="button"`, and explicit submit behavior where requested.
- [ ] Verify existing variants only: primary, outline/secondary alias, danger, and ghost. Preserve justified Flux color passthrough without using it for domain status.
- [ ] Verify forwarding of `wire:*`, `x-*`, `aria-*`, `data-*`, native attributes, and caller classes to the interactive element without loss or duplication.
- [ ] Verify disabled, busy/loading, focus-visible, active, icon-only accessible name, and mobile touch-target behavior.
- [ ] Add or refine focused contract tests only for uncovered behavior; run RED→GREEN locally before marking behavior complete.
- [ ] Record actual test/Pint/browser evidence and preserve the existing appearance unless a separately approved design defect is found.

### T5.3 — Field and Input contract hardening

**Status: Complete — owner-reported `UiFormControlsTest` and focused Pint passed.** Raw command output and tested SHA were not supplied, so this is owner-reported local verification, not CI evidence.

**Scope:** `x-ui.field` and `x-ui.input`.

- [x] Verify label-to-control association for generated and caller-supplied IDs.
- [x] Verify description and validation error IDs are included in the actual control's accessible description.
- [x] Verify `aria-invalid` and invalid state precedence when error bag, explicit `invalid`, and `show-error` interact.
- [x] Verify `name`, `value`, `required`, `disabled`, `autocomplete`, `wire:*`, `x-*`, `aria-*`, `data-*`, and classes reach the actual Flux input.
- [x] Preserve old input API and Livewire binding behavior; do not move validation or business logic into the component.
- [x] Add focused tests only for gaps not already covered by `UiFormControlsTest` and feature tests.

### T5.4 — Select, Textarea, and Checkbox

**Status: In progress — Select/Textarea/Checkbox focused automated tests and Pint GREEN owner-reported; Checkbox browser QA pending.**

**Audit checkpoint — 2026-11-11:**
- The repository pins Flux v2.20.1 (`composer.lock`, commit `ee9ad7f91087ea117a2c80993a14cb25bb902f70`). Its `flux:select` and `flux:textarea` use `flux:with-field`; SanMal wrappers provide stable description/error IDs through `x-ui.field`, but do not currently merge those IDs into the control's `aria-describedby`.
- Like the input issue closed in T5.3, caller-supplied `aria-describedby` prevents Flux's automatic description association because `ui-field` only adds its description when the control has no existing `aria-describedby`. Owner has now reported the focused Select/Textarea/Checkbox test run passing after the minimal Select/Textarea fix. Those wrappers merge caller IDs, the stable description ID, and the visible validation-error ID, while excluding hidden errors when `showError=false`.
- Checkbox is a different Flux composition: Flux v2.20.1's `checkbox/variants/default.blade.php` delegates to the custom `ui-checkbox` element and wraps it with `flux:with-inline-field`. That inline wrapper derives its error field name from `wire:model` when present and renders `flux:error`; SanMal's `x-ui.checkbox` also renders a separate conditional `flux:error`. Source inspection therefore identifies a regression candidate: Livewire-bound checkboxes can render duplicate validation feedback, and the inner Flux error can bypass SanMal's `showError=false` switch. In addition, the same `ui-field` rule means a caller-supplied `aria-describedby` prevents automatic description association. Three focused regression tests cover error suppression, duplicate error output, and merged caller/description/error IDs. Owner's latest run confirms all three regressions: `showError=false` fails because Flux's nested inline field still renders its error; duplicate output is observed (two copies); and caller `aria-describedby` is not merged with description/error IDs. The duplicate-output assertion was corrected to cast `TestView` to string, using Laravel 13's `__toString()` rendered-content contract.
- Existing Checkbox tests already cover checked, required/disabled attribute forwarding, custom IDs, error display, and explicit invalid override. Keyboard operation and Light/Dark focus/contrast remain browser-level evidence requirements; Blade assertions alone cannot prove them.

- [x] Audit and harden Select/Textarea owners for field/error/attribute forwarding; merge `aria-describedby` references without suppressing caller IDs. Owner reports the combined focused tests passing.
- [x] Audit Flux Checkbox inline-field composition and identify the Livewire error-rendering and `aria-describedby` association gaps without forcing the Select/Textarea wrapper pattern.
- [x] Confirm RED for Checkbox error suppression and description/error ID association from the owner's run.
- [x] Confirm all three Checkbox regressions as valid RED: Livewire error suppression, duplicate error output, and merged accessible-description IDs.
- [x] Harden Checkbox error visibility and accessible-description associations while preserving Flux control ownership and attribute forwarding; production fix committed as `45b5b9ea9361ec3439a46576ce7e9e2d65b825fb`.
- [x] Owner-run focused Checkbox tests and Pint against the production fix; owner reports all focused tests and Pint passing, including the combined Select/Textarea/Checkbox suite.
- [ ] Preserve checkbox checked state, required/disabled/invalid semantics, caller-supplied IDs, and Livewire/Alpine/native attributes.
- [ ] Verify keyboard operation and Light/Dark focus/contrast in a real browser.
- [ ] Avoid introducing a universal field abstraction or changing existing call-site props without migration evidence.

### T5.5 — Feedback and display components

**Status: Source audit complete; focused test coverage added; local verification pending.**

- [x] Audit Badge, Card, Page Header, Empty State, and Flash Message contracts against current owners and representative consumers.
- [x] Confirm domain enum-to-tone mapping remains in enums/domain adapters, outside generic Badge.
- [x] Confirm linked cards render anchors, non-interactive cards render surfaces, and table empty states render a `tr`/`td` pair.
- [x] Confirm persistent session status and validation errors remain in `x-ui.flash-message`; contextual callouts and transient Flux toasts retain separate owners.
- [x] Add focused Flash Message tests for session success, multiple validation errors, and no-feedback state; strengthen Page Header h1 and non-linked Card semantics assertions.
- [ ] Run focused PHP tests/Pint and inspect responsive, focus, and Light/Dark visual states.

**Audit result:** No production component behavior change was justified by source evidence. Existing Badge/Card/Empty State/Page Header contracts match the ownership map; the uncovered automated gap was the absence of direct `x-ui.flash-message` coverage.

### T5.6 — Overlay, interaction, and JavaScript lifecycle

**Status: Source audit and two targeted fixes committed; isolated submit-guard Node harness passed 3/3; repository/browser verification pending.**

- [x] Audit Modal, Filter Panel, Notification Dropdown, and Photo Preview state ownership, dismissal, focus containment/restoration, and reduced motion. Alpine `x-trap` restores focus on deactivation; modal/photo preview own modal focus containment, while the notification popover remains non-modal and explicitly restores focus on Escape.
- [x] Verify camera `destroy()` removes document/window/orientation listeners and calls `stop()`; LocationTracker `stop()` clears geolocation watch, permission listener, freshness timer, and pending waiters. Preserve these domain lifecycles unchanged.
- [x] Fix `submit-guard.js` global `pageshow` listener cleanup with Alpine `destroy()` and idempotent listener removal; add deterministic Node tests for BFCache reset and cleanup. An isolated Node harness using the saved source/test content passed 3/3; the full repository `npm run test:js` remains pending.
- [x] Replace Photo Preview's default opacity transition with explicit transition classes that disable motion under `prefers-reduced-motion`; add a Blade contract assertion.
- [x] Check export modal IDs at the responsive Admin daily recap dual-instance callsite: desktop and mobile instances already pass distinct explicit IDs. Other inspected callsites render one instance. No production API change is currently justified.
- [ ] Run JS/PHP tests and Pint; verify keyboard focus, focus return, Escape/outside dismissal, reduced motion, Livewire navigation, and Light/Dark in a real browser.
- [x] Preserve camera, GPS, photo evidence, notification authorization, and server-side mutation semantics.

### T5.7 — Data/actions and contract documentation

**Status: Source audit complete; no production API change justified; local workflow verification pending.**

- [x] Audit Export, pagination, and table patterns without creating generic owners where native HTML, Flux, or Laravel already owns the behavior.
- [x] Confirm pagination remains Laravel paginator `links()` (with existing `withQueryString()` where source requires it) and Admin attendance retains Flux table pagination; no universal pagination wrapper is warranted.
- [x] Confirm tables remain native semantic HTML or Flux tables according to the workflow; no generic `x-ui.table` is warranted.
- [x] Verify inspected export callsites preserve server-generated URLs/options and the responsive dual-instance recap uses distinct modal IDs; no export scope/controller behavior was changed.
- [x] Review `COMPONENT-OWNERSHIP.md` and `UX-CONTRACT.md`; their existing ownership entries already describe these boundaries, so no redundant documentation change was needed.
- [x] Keep compatibility adapters until caller migration and regression evidence justify removal.
- [ ] Run report/export/pagination feature tests and full T5 verification in the owner's local environment.

**T5 acceptance:** Existing canonical components have stable, tested public contracts; all applicable interaction states and JS lifecycle cleanup have evidence; no duplicate UI system or business behavior change is introduced.

**Execution review — 2026-11-11:** Final static self-review of the T5.5–T5.7 diffs found no Critical/Important issue in the reviewed source changes. No reviewer subagent or repository runtime is available in this session; this is not an independent review or a full test pass. The submit-guard logic passed an isolated Node harness (3/3). Repository Pest/JS suites, Pint, build, and manual browser acceptance remain the completion gate.

## T6 — Admin workflow adoption

**Blocked by:** T2, T3, T4, T5 for any new migration that depends on unfinished foundation behavior.

**Source-adoption status:** The current `PAGE-ADOPTION-MATRIX.md` records all 40 active rendered UI routes as `adopted`. The Admin routes are therefore source-adopted at the shared-owner level; this does **not** mean local workflow tests or browser QA are complete.

**Deliverable:** Every active Admin workflow is mapped to canonical components and semantic tokens, with verification evidence kept separate.

- [x] Dashboard.
- [x] Client and Location management.
- [x] Project management.
- [x] Employee management.
- [x] Kehadiran monitoring and daily recap.
- [x] Attendance correction.
- [x] Leave/permission requests.
- [x] Overtime.
- [x] Audit logs.
- [x] Password reset requests and related administration.
- [x] Record hierarchy changes only where a documented page audit justifies them; retain page-specific audit/QA reports as supporting evidence.
- [x] Preserve authorization, route, query, validation, domain status, export, and mutation contracts in the source adoption record.
- [ ] Reconcile the latest source against the matrix and record workflow-specific tests/smoke checks as `locally verified` only after owner evidence is supplied.

**Acceptance:** Every active Admin route is adopted in the matrix and locally verified or covered by an explicitly approved exception. Source adoption is already recorded; runtime verification remains a T9 gate.

## T7 — Employee workflow adoption

**Blocked by:** T2, T3, T4, T5 for any new migration that depends on unfinished foundation behavior.

**Source-adoption status:** The current `PAGE-ADOPTION-MATRIX.md` records all 40 active rendered UI routes as `adopted`. Employee/shared pages are source-adopted at the shared-owner level; this is not device/browser QA evidence.

**Deliverable:** Every active Employee/shared authenticated workflow uses canonical components while retaining mobile-first operational behavior.

- [x] Dashboard and personal dashboard.
- [x] Attendance and Week Date Strip remain distinct and retain their existing owner.
- [x] Attendance history.
- [x] Requests and request creation.
- [x] Attendance correction creation.
- [x] Overtime.
- [x] Profile.
- [x] Account security.
- [x] Notifications.
- [x] Keep camera/GPS as domain-owned components and preserve capture, permission, coordinate, and attendance semantics; visual/device acceptance remains pending.
- [x] Record hierarchy changes only where supported by page audit evidence.
- [ ] Reconcile the latest source against the matrix and record workflow-specific tests, mobile smoke checks, and device QA separately.

**Acceptance:** Every active Employee/shared route is adopted in the matrix; mobile camera/GPS/attendance behavior is locally verified or has an explicitly recorded device-QA limitation.

## T8 — Authentication and system page adoption

**Blocked by:** T1, T3, T4, T5 for any new migration that depends on unfinished foundation behavior.

**Source-adoption status:** Auth routes are included in the 40-row page matrix and recorded as adopted. The source audit found no app-owned error Blade templates; Laravel/framework error rendering remains part of final system-page QA.

**Deliverable:** Auth and system/error UI follows shared visual and interaction contracts while retaining its dedicated shell and security semantics.

- [x] Login and verification.
- [x] Password confirmation.
- [x] Account activation.
- [x] Forgot/reset password flows.
- [x] First-login password change.
- [x] Reconcile app-owned 403/404/error/system UI inventory; none were found in the tracked application view tree. Framework-rendered errors remain in final QA.
- [x] Preserve Fortify route behavior, token handling, password-manager/autofill semantics, privacy-safe responses, and validation in the source contract.
- [ ] Reconcile current Auth route registrations and run focused Auth tests/smoke checks; mark matrix rows locally verified only with actual evidence.

**Acceptance:** Every active Auth/system UI route is adopted or has an approved documented exception, and the dedicated Auth shell/security behavior is locally verified.

## T9 — Application-wide regression and visual QA

**Blocked by:** T2, T3, T4, T5, T6, T7, T8.

**Deliverable:** Evidence-based verification across all active routes and shared component states.

- [ ] Reconcile current route inventory; do not assume the previous 40 entries remain exhaustive.
- [ ] Run focused PHP tests, full feature suite, Pint, PHPStan, JS tests, and production asset build.
- [ ] Re-run Playwright component/workflow tests with valid local credentials.
- [ ] Inspect every active route at 360px, 768px, and 1280px in Light and Dark.
- [ ] Inspect forms, datepicker single/range, filters, tables, overlays, feedback, loading/empty/error, keyboard focus, and reduced motion.
- [ ] Check long content, overflow, touch targets, and 200% zoom for representative critical workflows.
- [ ] Review every information-hierarchy change against its before/after rationale and protected contract checklist.
- [ ] Classify each failure as regression, baseline failure, environment/setup blocker, or accepted limitation.
- [ ] Record exact commands, results, browser/version, viewport/theme, commit SHA, and evidence links.

**Acceptance:** Every active page is locally verified or explicitly approved with a documented exception; no unexplained failures remain.

## T10 — Documentation, legacy cleanup, and PR finalization

**Blocked by:** T9.

**Deliverable:** A maintainable design system and a review-ready PR.

- [ ] Update `DESIGN.md`, `docs/ui/UX-CONTRACT.md`, component ownership, page adoption matrix, and QA report to match actual source.
- [ ] Remove obsolete adapters/styles/initializers only when no callers remain and tests prove the canonical replacement.
- [ ] Update examples and developer guidance to use canonical owners.
- [ ] Review changed files for unapproved dependencies, business behavior changes, and scope drift.
- [ ] Run final tests/build/browser QA and code review.
- [ ] Summarize page coverage, exceptions, known risks, and evidence in the PR.
- [ ] Keep the PR open until owner approves merge; do not merge automatically.

**Acceptance:** Docs and implementation agree; all required verification is evidenced; PR is ready for owner review.

## Verification commands

Use the exact scripts and tests available on the current branch; the following are the initial known commands and must be reconciled during T0:

```bash
php artisan test
composer lint:check
composer types:check
npm run test:js
npm run build
npx playwright test
```

Focused tests should be run before broad suites. Playwright and visual checks require a running local application and valid test credentials. Record failures verbatim and do not infer pass status from source inspection.

## Progress ledger

| Task | Status | Evidence |
|---|---|---|
| T0 Baseline audit | In progress — route/page and date-field source reconciliation is documented; Project show route anomaly is closed by owner-reported focused GREEN; fresh baseline and theme/datepicker runtime evidence remain open | Local `route:list` reports 125 routes; Fortify registration confirmed. Project `show` excluded and `AdminProjectTest` + focused Pint reported PASS by owner (SHA/raw output not supplied). Owner also reports `UiFoundationBladeSyntaxTest`, focused Pint, `npm run test:js`, and browser QA on `/absensi` + `/admin/rekap-harian` passed; no tested SHA/raw output supplied, so not attributed to current head or CI. Six range + three active single-date contracts classified. The T4 semantic-color source audit is documented separately; visual contrast QA remains pending. Historical CI run `42903460247` failed on earlier `0df0ad2`; see `docs/ui/UI-FOUNDATION-QA.md`. |
| T1 Ownership/contracts | Complete at source/documentation level; runtime/browser QA deferred | Updated DESIGN.md, docs/ui/UX-CONTRACT.md, docs/ui/COMPONENT-OWNERSHIP.md, and AGENTS.md. |
| T2 Datepicker foundation | In progress — canonical single/range component and pilots implemented; Admin Attendance now uses separate draft/applied filter state with one explicit Apply submission (no live filter requests); owner manual browser acceptance pending | x-ui.date-picker, resources/js/components/date-picker.js, Admin Attendance deferred draft form + applyFilters action, Audit Log GET range pilot, Employee joined_at create/edit single-date pilots. Latest CI evidence is tracked against the current head; manual browser QA remains required. |
| T2 Datepicker single/range | In progress — shared component and pilots implemented; JS, Pint, targeted PHPStan, SQLite and T2 feature tests pass in CI; MariaDB has unrelated existing regression failures; owner browser acceptance pending | T2 section above + UI-FOUNDATION-QA.md CI checkpoint |
| T3 Theme flicker | Not started | — |
| T4 Semantic colors | Source migration and documented static audit complete; owner-reported automated tests passed; Light/Dark visual contrast acceptance pending | `DomainStatusPresentation`, enum compatibility APIs, generic `x-ui.badge` tone normalization, Light/Dark badge surface aliases, calendar/Flatpickr marker semantic mapping, theme-aware `--sanmal-button-*` tokens, `UiSemanticColorUtilityTest`, `UiSemanticButtonColorTokenTest`, and `DOMAIN-STATUS-TOKENS.md`. Owner reports tests passed; exact tested SHA/output is not attached here. Visual QA remains a separate acceptance gate. |
| T5 Shared components | In progress — T5.1–T5.7 source work complete; consolidated verification partially passed; two test-contract corrections committed, rerun pending | Owner's first consolidated run: 80/83 PHP feature tests passed; 68/68 JS tests passed; Pint passed all 4 selected files; Vite production build succeeded. Failures: two standalone Flash Message tests omitted Laravel's shared empty `$errors` bag; one Filter Panel assertion expected a Tailwind ring class while the component's actual shared contract is `.sanmal-button-ghost:focus-visible { outline: 2px solid var(--sanmal-focus) }`. Test-only corrections committed in `2818a79` and `f6fe6cc`; no production behavior changed. Awaiting rerun against latest branch plus T5.4 keyboard/Light/Dark browser QA. T5 is not accepted until all gates are recorded. |
| T6 Admin adoption | Source adoption recorded complete; workflow verification pending | `PAGE-ADOPTION-MATRIX.md` records all active Admin pages as adopted. Local workflow tests/smoke checks and final browser QA remain outstanding. |
| T7 Employee adoption | Source adoption recorded complete; workflow/device verification pending | `PAGE-ADOPTION-MATRIX.md` records all active Employee/shared pages as adopted. Camera/GPS device QA and local workflow smoke checks remain separate. |
| T8 Auth/system adoption | Source adoption recorded complete; Auth/system verification pending | Auth routes are represented in the 40-row adoption matrix; no app-owned error Blade views were found. Local Auth smoke tests and framework error-page QA remain outstanding. |
| T9 Application-wide QA | Not started | — |
| T10 Docs/finalization | Not started | — |

This is a plan, not implementation evidence. Owner-reported local QA is runtime evidence, but its tested commit SHA was not included; do not attribute it to the current GitHub head without confirmation. The 40 page rows are source-adopted in the matrix; do not confuse `adopted` with `locally verified`.


## Consolidation note

This file is the only active program-level implementation plan and progress ledger for UI Redesign. Obsolete phase plans, duplicate foundation plans, superseded UI specs, and legacy UI archives have been removed rather than retained as competing historical guidance. Current design decisions live in the approved application-wide design authority, `DESIGN.md`, and the active UI contracts. Update this plan whenever task status changes; do not create another umbrella plan.
