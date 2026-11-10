# SanMal UI Foundation Standardization Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Standardize SanMal's shared UI foundations and reusable component contracts while preserving Admin/Employee dialects and existing workflow behavior.

**Architecture:** Extend the existing global font tokens and `x-ui.page` interface rather than introducing parallel typography or layout systems. Inventory current Flux, `x-ui.*`, Admin, Employee, Auth, and date/time owners first; deepen only the canonical owners where the audit proves a gap. Keep Flatpickr and the existing Week Strip as separate presentation responsibilities.

**Tech Stack:** Laravel 13, PHP 8.3+, Livewire 4, Blade, Flux UI 2, Tailwind CSS 4, Vite Plus, Flatpickr 4.6.13, Pest 5, Node test runner, Playwright.

**Spec:** `docs/superpowers/specs/2026-11-11-ui-foundation-standardization-design.md`

## Global Constraints

- Plus Jakarta Sans is the single global sans-serif family for application UI text.
- IBM Plex Mono remains the numeric/data font and must use tabular numerals for numeric data.
- Do not apply monospace to ordinary prose, labels, buttons, or every numeric character in a sentence.
- `x-ui.page` owns responsive horizontal gutters and page-level vertical spacing; preserve default `7xl`, configurable `max-width`, and the existing direct-child `gap` option.
- Initial page spacing to validate: `px-4 sm:px-6 lg:px-8` and `py-6 lg:py-8`.
- Preserve Admin/Employee density and composition differences, semantic colors, and Light/Dark themes.
- Flatpickr remains an independent date-selection component; retain future-date selection and current Livewire synchronization behavior.
- Retain the existing Week Strip implementation unchanged; do not replace or merge it with Flatpickr.
- No route, authorization, validation, Livewire domain state, attendance calculation, query, request workflow, camera, GPS, watermark, or upload behavior changes.
- No new library, dependency, replacement, or broad migration without a documented gap analysis and explicit owner approval.
- Production must not require Node.js, npm, Vite, PM2, or another persistent JavaScript process.
- Use the current branch `feature/ui-foundation-standardization`; implementation PR targets `feature/ui-redesign`, remains open, and is not merged without owner approval.

## Review Focus

- Narrow viewport plus a page-specific max-width: gutters remain consistent without horizontal overflow.
- Pages with existing local outer padding: no duplicated page gutters or vertical spacing.
- Admin versus Employee and Light versus Dark: shared typography does not erase role-specific composition or reduce contrast.
- Numeric-looking values embedded in prose versus standalone metrics/time/identifiers: only data values receive IBM Plex Mono and tabular numerals.
- Calendar month/date changes during pending asynchronous indicator requests: stale responses never replace current indicators, and future dates remain selectable.

---

### Task 1: Inventory reusable UI owners and record the canonical ownership map

**Files:**
- Create: `docs/ui/COMPONENT-OWNERSHIP.md`
- Inspect: `resources/views/components/ui/**`
- Inspect: `resources/views/components/admin/**`
- Inspect: `resources/views/components/attendance/**`
- Inspect: `resources/js/components/**`
- Inspect: `resources/css/app.css`
- Inspect: `resources/views/layouts/app.blade.php` and the active Admin, Employee, and Auth layouts
- Inspect: `tests/Feature/Ui*Test.php`, `tests/js/attendance-date-picker.test.js`, and `e2e/ui-baseline.spec.js`

**Interfaces:**
- Consumes: current source tree and rendered component tests.
- Produces: an ownership map recording each audited capability, canonical owner, public props/attributes/events, variants, usage locations, existing tests, and classification (preserve, visual adjustment, interface/behavior unification, missing owner, or domain-specific variant).

- [ ] **Step 1: Inventory all nine audit families** — foundations; layout; actions; forms; data display; navigation; feedback; overlays; date/time. Include Flux-owned behavior and domain adapters, not only files under `components/ui`.
- [ ] **Step 2: Trace active usage and tests** — search Blade, Livewire SFC, CSS, JS, and tests for each candidate; record Admin, Employee, Auth, and shared-shell examples. Do not classify a component as unused from a filename or static reference search alone.
- [ ] **Step 3: Record canonical owner and decision** — document one owner per recurring capability, preserved role/domain variants, interface details, and evidence. Flag any proposed new library separately with the spec's compatibility/license/maintenance/accessibility/theme/customization/asset/runtime criteria.
- [ ] **Step 4: Review the map against the source** — confirm every proposed change has a real gap and every retained domain-specific variant has a reason. Do not install or replace a library in this task.
- [ ] **Step 5: Commit** — `git add docs/ui/COMPONENT-OWNERSHIP.md && git commit -m "docs: map reusable UI component ownership"`

### Task 2: Standardize global typography through existing font tokens

**Files:**
- Modify: `resources/css/app.css`
- Inspect/modify only if required: `vite.config.js`
- Test: `tests/Feature/UiTypographyContractTest.php` (create)
- Test: representative rendered layout/component tests identified in Task 1

**Interfaces:**
- Consumes: existing `--sanmal-font-body`, `--sanmal-font-numeric`, Tailwind font theme, and existing Vite font pipeline.
- Produces: global UI text in Plus Jakarta Sans; a reusable numeric-data styling contract backed by IBM Plex Mono and tabular numerals.

- [ ] **Step 1: Add a failing typography contract test** named `uses_plus_jakarta_sans_for_ui_and_tabular_plex_mono_for_numeric_data`. Assert the global sans token resolves to Plus Jakarta Sans, the numeric token remains IBM Plex Mono, and the numeric utility/class contract includes tabular numerals.
- [ ] **Step 2: Run the focused test** — `php artisan test tests/Feature/UiTypographyContractTest.php`. Expected: FAIL against the current IBM Plex Sans global token.
- [ ] **Step 3: Update the existing tokens** in `resources/css/app.css`. Set the global sans token/theme to Plus Jakarta Sans; retain IBM Plex Mono for numeric data; add one small reusable numeric-data utility/class with `font-variant-numeric: tabular-nums`. Do not add page-specific font declarations.
- [ ] **Step 4: Verify the Vite font pipeline** — Plus Jakarta Sans is already declared in `vite.config.js`; retain that declaration and existing local build output. Change the font declaration only if the inventory proves a missing weight or build issue.
- [ ] **Step 5: Run focused test and build** — `php artisan test tests/Feature/UiTypographyContractTest.php` and `npm run build`. Expected: PASS and generated font assets are present in `public/build/assets` without requiring browser requests to an unapproved font host.
- [ ] **Step 6: Commit** — `git add resources/css/app.css vite.config.js tests/Feature/UiTypographyContractTest.php && git commit -m "feat: standardize SanMal UI typography"`

### Task 3: Deepen the shared `x-ui.page` container contract

**Files:**
- Modify: `resources/views/components/ui/page.blade.php`
- Modify: `tests/Feature/UiLayoutComponentsTest.php`
- Modify only audited affected page templates identified in Task 1
- Verify: `resources/views/layouts/app.blade.php`

**Interfaces:**
- Consumes: current `maxWidth` default `7xl`, supported width presets, and `gap` default `4`.
- Produces: `<x-ui.page max-width="7xl" gap="4">` as the single page-level container seam; `max-width` controls width while global gutters/vertical spacing remain invariant.

- [ ] **Step 1: Add failing container tests** to `UiLayoutComponentsTest.php` for default `7xl`, `3xl` override, `full`, `px-4 sm:px-6 lg:px-8`, `py-6 lg:py-8`, preserved `gap-4/gap-6`, and forwarded caller attributes.
- [ ] **Step 2: Run the focused layout test** — `php artisan test tests/Feature/UiLayoutComponentsTest.php`. Expected: FAIL for the missing gutter/vertical-spacing contract.
- [ ] **Step 3: Implement the container contract** in `page.blade.php`. Keep max-width and gap mapping explicit; add the proposed responsive gutters and vertical rhythm as defaults owned by this component. Do not move the contract to `flux:main`.
- [ ] **Step 4: Add page regression assertions** for representative narrow forms, full-width/dense data pages, and Employee pages with local wrappers. Remove only duplicate outer spacing that conflicts with the new contract; retain internal card/section/edge-to-edge spacing.
- [ ] **Step 5: Run layout tests and browser baseline** — `php artisan test tests/Feature/UiLayoutComponentsTest.php` and `npm run ui:baseline`. Expected: PASS with no duplicate gutters, clipped content, or horizontal overflow at mobile/tablet/desktop widths.
- [ ] **Step 6: Commit** — `git add resources/views/components/ui/page.blade.php tests/Feature/UiLayoutComponentsTest.php <exact-audited-page-files> && git commit -m "feat: centralize page container spacing"`

### Task 4: Apply only evidence-backed reusable component contract improvements

**Files:**
- Modify: only canonical owner files named by `docs/ui/COMPONENT-OWNERSHIP.md`
- Test: existing focused tests under `tests/Feature/Ui*Test.php` and any focused test files identified in Task 1
- Document: `docs/ui/COMPONENT-OWNERSHIP.md`

**Interfaces:**
- Consumes: the ownership map and existing component interfaces.
- Produces: targeted improvements behind existing canonical interfaces; no competing component dialect or pass-through wrapper.

- [ ] **Step 1: Select one independently reviewable gap** from the ownership map. Prioritize accessibility/keyboard behavior, attribute forwarding, disabled/loading/error states, focus management, or theme contrast where the audit found a real defect.
- [ ] **Step 2: Add the failing component test** to the existing test file for that owner. Assert the user-visible contract, including forwarded `wire:*`, `x-*`, `aria-*`, `data-*`, `name`, `id`, `value`, disabled, and class attributes where relevant.
- [ ] **Step 3: Run the focused test** — `php artisan test <exact-focused-test-file>`. Expected: FAIL for the selected behavior, not a setup failure.
- [ ] **Step 4: Deepen the canonical owner** with the smallest interface change that resolves the gap. Preserve Flux when it already owns the required behavior; retain domain-specific adapters when their semantics differ. Do not create a generic table, overlay, or form abstraction solely to reduce markup.
- [ ] **Step 5: Run focused test plus the owner regression suite** — expected PASS in Light/Dark and keyboard/accessibility-relevant assertions.
- [ ] **Step 6: Update ownership evidence and commit** — record the canonical interface and test evidence, then commit the focused change. Repeat this task cycle for each separately reviewable gap; do not bundle unrelated component families into one large refactor.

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
- Produces: browser-verified Flatpickr behavior with the Week Strip still derived from and separate from the calendar picker.

- [ ] **Step 1: Run the existing JavaScript contract suite** — `npm run test:js`. Expected: PASS, including asynchronous request ordering, focus restoration, accessible trigger state, and future-date selectability.
- [ ] **Step 2: Add Playwright coverage** for open/close, month navigation, date selection, Livewire synchronization, indicator refresh, keyboard access, focus restoration, and popup positioning/clipping. Keep date fixtures deterministic.
- [ ] **Step 3: Run the focused browser test** — `npx playwright test e2e/attendance-date-picker.spec.js`. Expected: PASS in Light and Dark at a narrow mobile and desktop viewport.
- [ ] **Step 4: Verify reduced motion and touch sizing** — test `prefers-reduced-motion: reduce` and coarse-pointer date-cell sizing; record browser and viewport.
- [ ] **Step 5: Verify protected date/week behavior** — assert future dates remain selectable and weekly navigation/presentation remains the existing implementation. Do not introduce `maxDate`, replace the Week Strip, or merge its interface into Flatpickr.
- [ ] **Step 6: Record honest QA status and commit** — if browser runtime/device access is unavailable, mark browser QA pending rather than treating Node tests as equivalent; commit test and evidence updates.

### Task 6: Final cross-role verification and documentation handoff

**Files:**
- Modify: `docs/ui/COMPONENT-OWNERSHIP.md`
- Modify: relevant documentation index only if one exists on this branch
- Verify: `resources/views/layouts/app.blade.php`, active Admin/Employee/Auth shells, and representative pages

**Interfaces:**
- Consumes: typography, page container, component ownership map, and calendar QA results.
- Produces: a reviewable UI standardization record with exact owners, contracts, variants, and verification evidence.

- [ ] **Step 1: Run PHP tests** — `php artisan test tests/Feature/UiLayoutComponentsTest.php tests/Feature/UiButtonComponentTest.php tests/Feature/UiCardComponentTest.php tests/Feature/UiFeedbackComponentsTest.php` plus any new focused tests. Expected: PASS.
- [ ] **Step 2: Run JS tests and asset build** — `npm run test:js && npm run build`. Expected: PASS.
- [ ] **Step 3: Run formatting and static checks** — `vendor/bin/pint --test` and targeted PHPStan for changed PHP files using the repository's configured command. Expected: no new formatting/type errors.
- [ ] **Step 4: Run visual baseline** — `npm run ui:baseline`; inspect representative Admin and Employee pages at mobile/tablet/desktop in Light and Dark. Expected: typography consistent, container spacing consistent, role-specific composition preserved.
- [ ] **Step 5: Review diff and ownership map** — verify every changed primitive has one canonical owner and tests at its interface; confirm no unapproved library/dependency or business behavior changed.
- [ ] **Step 6: Commit final docs and prepare PR** — keep the PR open against `feature/ui-redesign`; include passed checks and explicitly list browser/device QA not run.
