# SanMal UI Foundation Standardization Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Standardize shared UI foundations and reusable component contracts, then apply them to every active SanMal page across Admin, Employee, Auth, and all other page families, with local verification and final cross-application QA.

**Architecture:** Extend existing global font tokens and the `x-ui.page` interface rather than introducing parallel typography or layout systems. First inventory all active UI routes/pages and canonical Flux/`x-ui.*` owners, then deepen only owners where the audit proves a gap. Track adoption page-by-page in a matrix, migrate in reviewable batches, and keep Flatpickr and Week Strip as separate presentation responsibilities. The owner executes tests/build/browser checks locally; final QA starts only after that evidence is reviewed and all pages are adopted or have approved documented exceptions.

**Tech Stack:** Laravel 13, PHP 8.3+, Livewire 4, Blade, Flux UI 2, Tailwind CSS 4, Vite Plus, Flatpickr 4.6.13, Pest 5, Node test runner, Playwright.

**Spec:** `docs/superpowers/specs/2026-11-11-ui-foundation-standardization-design.md`

## Global Constraints

- Plus Jakarta Sans is the single global sans-serif family for application UI text.
- IBM Plex Sans is the numeric/data font and must use tabular numerals for numeric data.
- Do not apply numeric-data styling to ordinary prose, labels, buttons, or every numeric character in a sentence.
- `x-ui.page` owns responsive horizontal gutters and page-level vertical spacing; preserve default `7xl`, configurable `max-width`, and the existing direct-child `gap` option.
- Initial page spacing to validate: `px-4 sm:px-6 lg:px-8` and `py-6 lg:py-8`.
- Preserve Admin/Employee density and composition differences, semantic colors, and Light/Dark themes.
- Flatpickr remains an independent date-selection component; retain future-date selection and current Livewire synchronization behavior.
- Retain the existing Week Strip implementation unchanged; do not replace or merge it with Flatpickr.
- No route, authorization, validation, Livewire domain state, attendance calculation, query, request workflow, camera, GPS, watermark, or upload behavior changes.
- No new library, dependency, replacement, or broad migration without a documented gap analysis and explicit owner approval.
- Production must not require Node.js, npm, Vite, PM2, or another persistent JavaScript process.
- Every active UI page is in scope: all Admin, Employee, Auth, and other discovered page families; no silent exclusions.
- Track every active UI page in `docs/ui/PAGE-ADOPTION-MATRIX.md` with route, audience, entry view/layout, adoption status, and evidence.
- Exceptions require a specific technical or product-design reason, explicit owner approval, and documentation in the page matrix.
- GitHub Connector environment has no repository workspace/runtime; the implementation agent authors tests before implementation but does not execute commands. Owner runs PHP/JS tests, asset build, and browser tests locally in Task 7 and supplies outputs for review.
- Final cross-page QA occurs only after local verification evidence is reviewed and every active UI page is adopted or has an approved exception.
- Use the current branch `feature/ui-foundation-standardization`; implementation PR targets `feature/ui-redesign`, remains open, and is not merged without owner approval.

## Review Focus

- Narrow viewport plus a page-specific max-width: gutters remain consistent without horizontal overflow.
- Pages with existing local outer padding: no duplicated page gutters or vertical spacing.
- Admin versus Employee and Light versus Dark: shared typography does not erase role-specific composition or reduce contrast.
- Numeric-looking values embedded in prose versus standalone metrics/time/identifiers: only data values receive IBM Plex Sans and tabular numerals.
- Calendar month/date changes during pending asynchronous indicator requests: stale responses never replace current indicators, and future dates remain selectable.
- Routes that are actions/downloads rather than rendered pages: classify them accurately so they are not omitted or falsely counted as UI pages.
- Auth and system/error pages using a different shell: they still receive the applicable typography, controls, focus, responsive, and theme contracts without forcing the authenticated application shell onto them.
- Pages with legitimate domain-specific composition or density: retain the difference while applying shared reusable owners; document only genuine exceptions.

---

### Task 1: Inventory reusable UI owners and record the canonical ownership map

**Files:**
- Create: `docs/ui/COMPONENT-OWNERSHIP.md`
- Create: `docs/ui/PAGE-ADOPTION-MATRIX.md`
- Inspect: `resources/views/components/ui/**`
- Inspect: `resources/views/components/admin/**`
- Inspect: `resources/views/components/attendance/**`
- Inspect: `resources/js/components/**`
- Inspect: `resources/css/app.css`
- Inspect: route definitions and route registrations, `resources/views/pages/**`, all active layouts/shells, Livewire page registrations, and route-to-view references for Admin, Employee, Auth, system, and other page families
- Inspect: `tests/Feature/Ui*Test.php`, `tests/js/attendance-date-picker.test.js`, and `e2e/ui-baseline.spec.js`

**Interfaces:**
- Consumes: current source tree and rendered component tests.
- Produces: (a) an ownership map recording each audited capability, canonical owner, public props/attributes/events, variants, usage locations, existing tests, and classification; and (b) a complete active UI page inventory/adoption matrix recording route/name, audience, entry view/component, layout/shell, page-vs-endpoint classification, current wrapper/owners, adoption status, and verification evidence.

- [x] **Step 1: Build the complete route/page inventory** — trace route files, route names and middleware, Livewire page registrations, Blade references, and active layouts. Include all Admin, Employee, Auth (login/register/forgot/reset and related screens), system/error, and other rendered pages. Classify non-UI action/download endpoints separately rather than treating them as page omissions.
- [x] **Step 2: Create one matrix row per active UI page** — record route/name, audience, entry view/component, layout/shell, current page wrapper, shared component owners, and initial adoption status `not started`. Do not use directory names or representative pages as a completeness proxy.
- [x] **Step 3: Inventory all nine reusable UI families** — foundations; layout; actions; forms; data display; navigation; feedback; overlays; date/time. Include Flux-owned behavior and domain adapters, not only files under `components/ui`.
- [x] **Step 4: Trace active usage and tests** — search Blade, Livewire SFC, CSS, JS, and tests for each candidate; map usages back to page-matrix rows. Do not classify a component as unused from a filename or static reference search alone.
- [x] **Step 5: Record canonical owner and decision** — document one owner per recurring capability, preserved role/domain variants, interface details, and evidence. Flag proposed libraries separately with compatibility/license/maintenance/accessibility/theme/customization/asset/runtime criteria.
- [x] **Step 6: Review completeness and exceptions** — reconcile route inventory against page matrix and layouts. Any proposed exception must state page/route, contract not adopted, concrete technical or product-design reason, owner approval, and verification approach. Do not install or replace a library in this task.
- [x] **Step 7: Commit** — create and verify `docs/ui/COMPONENT-OWNERSHIP.md` and `docs/ui/PAGE-ADOPTION-MATRIX.md` on the working branch. GitHub Contents API recorded two sequential documentation commits: `1388910` (ownership map) and `b951b96` (page matrix).


**Task 1 execution record (2026-11-11):** Source audit completed against `feature/ui-redesign` at `8aeb51895420831a2e50e0c9a075ea5445fc8c24`. The two documents were fetched back from `feature/ui-foundation-standardization` and their contents/SHAs verified. This task changed documentation only; no product code or tests were changed. Local commands/browser tests remain intentionally unrun in the GitHub-connector-only environment and are assigned to owner verification in Task 7. Route anomalies and legacy/dormant views are recorded in the matrix without cleanup.

### Task 2: Standardize global typography through existing font tokens

**Files:**
- Modify: `resources/css/app.css`
- Inspect/modify only if required: `vite.config.js`
- Test: `tests/Feature/UiTypographyContractTest.php` (create)
- Test: representative rendered layout/component tests identified in Task 1

**Interfaces:**
- Consumes: existing `--sanmal-font-body`, `--sanmal-font-numeric`, Tailwind font theme, and existing Vite font pipeline.
- Produces: global UI text in Plus Jakarta Sans; a reusable numeric-data styling contract backed by IBM Plex Sans and tabular numerals.

- [x] **Step 1: Add the typography contract test** `tests/Feature/UiTypographyContractTest.php`, named `uses_plus_jakarta_sans_for_ui_and_tabular_plex_sans_for_numeric_data`. It asserts the global sans/body tokens resolve to Plus Jakarta Sans, the numeric token is IBM Plex Sans, `.sanmal-numeric` applies tabular numerals, and the existing Vite font declaration includes the required weights.
- [x] **Step 2: Verify the RED→GREEN sequence locally (Task 7)** — owner confirmed the focused test and build passed locally on 2026-11-11. RED checkpoint `5459be0` was created before implementation; GREEN verification was confirmed by owner. Exact console output was not pasted, so the result is recorded as owner-confirmed rather than independently observed.
- [x] **Step 3: Update the existing tokens** in `resources/css/app.css`. Set `--font-sans` and `--sanmal-font-body` to Plus Jakarta Sans; use IBM Plex Sans for numeric data; add `.sanmal-numeric` with `font-family: var(--sanmal-font-numeric)` and `font-variant-numeric: tabular-nums`. No page-specific font declarations were added.
- [x] **Step 4: Verify the Vite font pipeline** — source inspection confirms Plus Jakarta Sans is already declared in `vite.config.js` at weights 400, 500, 600, and 700. The declaration is unchanged. Generated local asset output remains pending `npm run build` in Task 7.
- [x] **Step 5a: Record the focused PHP test result** — owner confirmed `php artisan test tests/Feature/UiTypographyContractTest.php` passed locally on 2026-11-11; raw output was not included in the conversation.
- [x] **Step 5b: Verify the local production asset build** — owner supplied successful `npm run build` output on 2026-11-11 (Vite Plus completed in 18.96s). `public/build/manifest.json`, `fonts-manifest.json`, compiled app CSS/JS, Plus Jakarta Sans assets, IBM Plex Sans 400/500/600 WOFF/WOFF2 assets, and the existing IBM Plex Mono assets were generated. This verifies asset compilation only; it does not substitute for PHP tests or browser QA.
- [x] **Step 6: Commit** — typography implementation committed on the working branch. Test-first checkpoint: `5459be0`; CSS token implementation: `78ff29c`; final test assertions for the existing font pipeline: `ef57c65`. `vite.config.js` was inspected and intentionally unchanged.

### Task 3: Deepen the shared `x-ui.page` container contract

**Files:**
- Modify: `resources/views/components/ui/page.blade.php`
- Modify: `tests/Feature/UiLayoutComponentsTest.php`
- Modify only audited affected page templates identified in Task 1
- Verify: `resources/views/layouts/app.blade.php`

**Interfaces:**
- Consumes: current `maxWidth` default `7xl`, supported width presets, and `gap` default `4`.
- Produces: `<x-ui.page max-width="7xl" gap="4">` as the single page-level container seam; `max-width` controls width while global gutters/vertical spacing remain invariant.

- [x] **Step 1: Add failing container tests** to `UiLayoutComponentsTest.php` for default `7xl`, `3xl` override, `full`, `px-4 sm:px-6 lg:px-8`, `py-6 lg:py-8`, preserved `gap-4/gap-6`, and forwarded caller attributes. Test-first commit: `7841f0b`.
- [ ] **Step 2: Verify the red phase locally (Task 7)** — before the implementation commit `081966d`, the new assertions target gutter/vertical-spacing classes absent from `x-ui.page`. Owner should run the test-first checkpoint `7841f0b` expecting RED, then the implementation branch expecting GREEN. Runtime output remains pending.
- [x] **Step 3: Implement the container contract** in `page.blade.php`. Keep max-width and gap mapping explicit; add responsive gutters and vertical rhythm as defaults owned by this component. Do not move the contract to `flux:main`. Implementation commit: `081966d`.
- [x] **Step 4: Add page regression assertions** for representative narrow forms (`2xl`), full-width data (`full`), and Employee pages with local Alpine state/attributes. Audited representative Admin client create, Admin attendance dense page, Employee leave-request and attendance-history pages: outer page ownership already delegates to `x-ui.page`; no duplicate page-level gutters were removed. Internal card/section spacing and page-specific widths/gaps remain local.
- [ ] **Step 5: Record local verification** — Task 7 owner-run commands: `php artisan test tests/Feature/UiLayoutComponentsTest.php` and `npm run ui:baseline`. Expected: PASS with no duplicate gutters, clipped content, or horizontal overflow at mobile/tablet/desktop widths. Runtime verification is pending.
- [x] **Step 6: Commit** — test-first commit `7841f0b`; implementation commit `081966d`. No page templates needed migration in the audited sample because their outer page layout already delegates to `x-ui.page`.

### Task 4: Apply only evidence-backed reusable component contract improvements

**Files:**
- Modify: only canonical owner files named by `docs/ui/COMPONENT-OWNERSHIP.md`
- Test: existing focused tests under `tests/Feature/Ui*Test.php` and any focused test files identified in Task 1
- Document: `docs/ui/COMPONENT-OWNERSHIP.md`

**Interfaces:**
- Consumes: the ownership map and existing component interfaces.
- Produces: targeted improvements behind existing canonical interfaces; no competing component dialect or pass-through wrapper.

- [x] **Step 1: Select one independently reviewable gap** — `x-ui.photo-preview` claimed `role=dialog`/`aria-modal=true` but had no focus trap, no background isolation, no focus restoration, and a small close target. This is an actual modal accessibility defect; `x-ui.modal` already demonstrates the project's Alpine Focus ownership.
- [x] **Step 2: Add the failing component test** — created `tests/Feature/UiPhotoPreviewComponentTest.php` first (`b999620`, strengthened in `0b2cde8`) to assert modal semantics, `x-trap.inert.noscroll`, Escape, accessible trigger, download, and 44px close target. It targets the missing focus behavior before the production change.
- [ ] **Step 3: Verify the red phase locally (Task 7)** — run `php artisan test tests/Feature/UiPhotoPreviewComponentTest.php` at test-first checkpoint `b999620` expecting failure for missing modal focus contract, then on the implementation branch expecting pass. Runtime output remains pending.
- [x] **Step 4: Deepen the canonical owner** — the photo-preview surface now owns `role=dialog`, `aria-modal`, labelled name, `tabindex=-1`, and `x-trap.inert.noscroll`; the backdrop is presentation-only, Escape/backdrop dismiss remain intact, Alpine restores focus to the trigger, and the close target meets the 44px preferred size. No new dependency or parallel overlay primitive.
- [ ] **Step 5: Record owner regression commands and assertions** — add `php artisan test tests/Feature/UiPhotoPreviewComponentTest.php` and the relevant attendance/profile regression tests to Task 7. Expected: PASS; browser QA must confirm Tab containment, Escape, focus restoration, backdrop behavior, and Light/Dark presentation.
- [x] **Step 6: Update ownership evidence and commit** — test-first commit `b999620`, implementation commit `bfc69e7`, semantics correction `de36acd`, and focused assertions `0b2cde8`; ownership map records the updated contract. PHP/browser verification remains pending.

### Task 5: Complete Flatpickr browser QA without changing the Week Strip contract

**Files:**
- Inspect: `resources/js/components/attendance-date-picker.js`
- Inspect: `resources/views/components/attendance/calendar.blade.php`
- Inspect: Employee Attendance Livewire SFC under `resources/views/pages/employee/`
- Test: `tests/js/attendance-date-picker.test.js`
- Create/modify: `e2e/attendance-date-picker.spec.js`
- Document: `docs/ui/COMPONENT-OWNERSHIP.md` and the QA evidence section

**Interfaces:**
- Consumes: existing `createAttendanceDatePicker(config, dependencies)`, parent Livewire selected-date state, month-indicator callback, and the existing weekly presentation.
- Produces: Playwright coverage and a reproducible local browser-QA procedure for Flatpickr, with the Week Strip still separate from the calendar picker. Browser verification is not claimed until the owner runs it in Task 7.

- [x] **Step 1: Inspect the existing JavaScript contract suite** — confirmed `tests/js/attendance-date-picker.test.js` covers async request ordering, focus restoration, accessible trigger state, and future-date selectability. `npm run test:js` is recorded in `docs/ui/UI-FOUNDATION-QA.md`; execution remains owner-run in Task 7.
- [x] **Step 2: Add Playwright coverage** in `e2e/attendance-date-picker.spec.js` for open/close, month navigation, date selection, Livewire synchronization, indicator refresh, keyboard access, focus restoration, popup bounds, Light/Dark token response, reduced motion, and coarse-pointer sizing. Date selection targets the 15th of the next visible month, not a hard-coded current date.
- [x] **Step 3: Record the focused browser command** — `npx playwright test e2e/attendance-date-picker.spec.js` is in `docs/ui/UI-FOUNDATION-QA.md`; browser execution pending owner environment.
- [x] **Step 4: Add reduced-motion and touch-size assertions/checklist items** — Playwright test emulates reduced motion and a coarse-pointer mobile context, asserting zero transition duration and at least 40px date-cell height.
- [x] **Step 5: Add protected date/week assertions** — existing JS tests assert no `maxDate`, future dates remain selectable, and week navigation remains separate. E2E verifies a future date selected in Flatpickr is reflected in the existing Week Strip. No `maxDate` or Week Strip replacement introduced.
- [x] **Step 6: Prepare local browser verification instructions and commit** — `docs/ui/UI-FOUNDATION-QA.md` records prerequisites, credentials, commands, viewports, themes, expected assertions, and evidence ledger. E2E test and docs commits: `db3a7f7`, `ee122dd`, `6c4caed`. Browser QA remains `NOT RUN` until owner supplies output.

### Task 6: Apply shared UI contracts to every active application page

**Files:**
- Modify: every applicable active page/layout/view identified in `docs/ui/PAGE-ADOPTION-MATRIX.md`
- Modify: `docs/ui/PAGE-ADOPTION-MATRIX.md`
- Modify: `docs/ui/COMPONENT-OWNERSHIP.md` only when actual owner/usage evidence changes
- Test: existing and focused rendered page/component tests for affected page families

**Interfaces:**
- Consumes: complete route/page inventory, canonical component ownership map, global typography contract, and `x-ui.page` contract from Tasks 1–4.
- Produces: all active UI pages migrated to the applicable shared contracts, with every page matrix row marked `adopted` or an explicitly owner-approved `exception`.

- [x] **Step 1: Group all matrix rows into reviewable migration batches** — Admin (22 page routes), shared/Employee (11), Auth (7); the 3 non-page inventory entries (redirect, health response, framework fallback) remain separately classified. All 40 inventory entries are preserved.
- [x] **Step 2: Migrate each batch to canonical owners** — global typography and `x-ui.page` contracts apply through shared owners. Added `.sanmal-numeric` to dashboard metrics, attendance date/time/duration values, request timestamps/references, and employee/client/project identifiers across Admin and Employee templates/components. Existing `x-ui.page` wrappers already cover the Admin/Employee/App pages; Auth simple pages retain their separate centered-card shell. No duplicate outer gutters or internal card spacing were removed.
- [x] **Step 3: Add or extend page-family regression tests** — added `tests/Feature/UiNumericTypographyAdoptionTest.php` for representative dashboard, attendance, Admin data, and Employee history owners. Existing `UiLayoutComponentsTest`, `AuthLayoutTest`, `AuthSharedDialectTest`, `EmployeeShellTest`, and feature page tests remain the family regression coverage. No route, authorization, validation, or domain state changed.
- [x] **Step 4: Review each batch and prepare focused commands** — source review confirms one global typography owner, one page-container owner, retained Auth shell, and domain-specific page composition. Focused PHP/JS/Playwright commands are recorded in `docs/ui/UI-FOUNDATION-QA.md`. Local verification remains pending.
- [x] **Step 5: Resolve all remaining matrix rows** — all 40 active rendered page routes are marked `adopted`; no `not started` or `in progress` page rows remain. Auth simple pages use their canonical Auth shell, not an exception. Three non-page entries remain separately classified.
- [x] **Step 6: Reconcile route inventory and commit by coherent batch** — owner confirmed Location is managed within Client and has no standalone detail page. Added `tests/Feature/AdminLocationRoutesTest.php` to assert `admin.locations.show` is absent while the existing Location index redirect, create/store, edit/update routes remain. Updated `routes/web.php` to `->except(['destroy', 'show'])`; route contract change committed in `11f929d`. Inventory and QA instructions now reflect the approved route contract. Runtime test execution remains pending Task 7.

### Task 7: Prepare and review owner-run local verification

**Files:**
- Modify: `docs/ui/PAGE-ADOPTION-MATRIX.md`
- Create/modify: `docs/ui/UI-FOUNDATION-QA.md`
- Verify: focused PHP/JS tests, full test suite, asset build, Playwright/browser suite, and local rendered pages

**Interfaces:**
- Consumes: all page rows marked `adopted` or approved `exception`, implementation commits, and exact local test requirements.
- Produces: a reproducible local verification checklist and reviewed execution evidence; no check is marked passed without actual output from the owner's environment.

- [x] **Step 1: Assemble exact commands from repository scripts and changed test files** — `docs/ui/UI-FOUNDATION-QA.md` records focused tests (`UiTypographyContractTest`, `UiLayoutComponentsTest`, `UiPhotoPreviewComponentTest`, `UiNumericTypographyAdoptionTest`, `AdminLocationRoutesTest`), attendance/profile regressions, full `php artisan test`, `npm run test:js`, `npm run build`, `npx playwright test e2e/attendance-date-picker.spec.js`, `npm run ui:baseline`, `composer lint:check`, and `composer types:check`. Test-first checkpoints recorded: typography `5459be0`, page container `7841f0b`, photo preview `b999620`, numeric adoption `9e215d6`.
- [x] **Step 2: Document prerequisites and expected outcomes** — `docs/ui/UI-FOUNDATION-QA.md` lists PHP/Composer/Node, local database/server, valid Employee/Admin test credentials, Chromium, command order, expected outcomes, and separates automated tests/build/browser/manual review.
- [x] **Step 3: Provide page-by-page local smoke checklist** — `docs/ui/UI-FOUNDATION-QA.md` lists all 40 active page route entries across Admin, shared/Employee, and Auth with route-specific checks, 360/768/1280px viewports, Light/Dark, and shared owner interaction checks.
- [ ] **Step 4: Owner executes locally and supplies outputs** — run commands and browser checks in the local workspace. If a command fails, preserve the full failing command and relevant output; do not mark the corresponding evidence as passed.
- [ ] **Step 5: Review supplied evidence through GitHub Connector** — correlate outputs with commit SHA and changed test scope; classify failures as implementation regression, environment/setup issue, or pre-existing baseline failure. Update evidence and page rows to `locally verified` only when supported.
- [ ] **Step 6: Commit verification instructions and evidence record** — record exact command, result, date, environment/browser, and commit SHA. If owner execution has not yet occurred, leave status pending and stop before final QA.

### Task 8: Final application-wide QA and documentation handoff

**Files:**
- Modify: `docs/ui/COMPONENT-OWNERSHIP.md`
- Modify: `docs/ui/PAGE-ADOPTION-MATRIX.md`
- Modify: `docs/ui/UI-FOUNDATION-QA.md`
- Verify: all active Admin, Employee, Auth, system, and other UI pages from the inventory

**Interfaces:**
- Consumes: completed page adoption matrix, reviewed local test/build/browser evidence from Task 7, and canonical component ownership map.
- Produces: final cross-application QA record with complete page coverage, documented exceptions, findings/fixes, and an explicit pass/pending decision.

- [ ] **Step 1: Enforce the QA entry gate** — verify every active UI page is `locally verified` or an approved `exception`; no `not started`/`in progress`/`adopted but unverified` rows remain. Verify local automated tests, build, and browser test evidence has been reviewed.
- [ ] **Step 2: Run final page-by-page visual QA locally** — inspect every matrix page at appropriate mobile, tablet, and desktop widths, in Light and Dark appearances where supported. Check clipping, overflow, spacing, typography, contrast, hierarchy, responsive navigation, and preserved role-specific composition.
- [ ] **Step 3: Run interaction/accessibility QA** — check navigation, forms, disabled/loading/error states, tables/data display, feedback, overlays, keyboard access, focus visibility/restoration, and reduced motion. Perform deeper checks once per canonical shared owner and verify each page's critical path.
- [ ] **Step 4: Verify protected behavior and exceptions** — confirm no domain behavior changed; Flatpickr retains future-date and Livewire synchronization behavior; Week Strip remains unchanged. Recheck every exception against its documented approval and verification method.
- [ ] **Step 5: Record findings and close gaps** — any failed page/owner returns to the relevant migration task, then repeat local verification for affected scope and re-enter final QA. Do not declare completion while any unresolved blocker remains.
- [ ] **Step 6: Publish final coverage report** — record total active UI pages, adopted pages, locally verified pages, approved exceptions, QA findings/fixes, browsers/viewports/themes, and separate automated/build/browser/manual results.
- [ ] **Step 7: Review diff and prepare PR** — verify no unapproved dependency/library or business behavior changed; keep the PR open against `feature/ui-redesign` and do not merge without owner approval.
