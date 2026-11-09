# Dark Mode Standardization and Sidebar Toggle Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver consistent Light/Dark appearance across SanMal Admin, Employee, shared UI, overlays, and authentication, with accessible toggles in the desktop sidebar and mobile header.

**Architecture:** Keep Flux Appearance as the only appearance state and persistence owner. Extend the existing SanMal semantic CSS tokens and carefully scoped compatibility rules, then align shared Blade/Flux components and layouts to those tokens. Preserve page structure, navigation, permissions, and domain behavior.

**Tech Stack:** Laravel 13, Blade, Livewire, Alpine.js, Livewire Flux, Tailwind CSS v4, Pest.

**Spec:** `docs/superpowers/specs/2026-11-09-dark-mode-standardization-design.md`

## Global Constraints

- Appearance has exactly two user-selectable states: Light and Dark; no System option in this iteration.
- Flux owns appearance state through `@fluxAppearance` and `$flux.appearance`; do not add custom localStorage keys or a second state store.
- Desktop theme control belongs in the sidebar utility area near the user menu; mobile theme control belongs in the mobile header.
- Dark sidebar surface is `#0A111B`; page dark surface is `#0C1520`; dark border is `#2B3D52`.
- Dark primary text is `#E6EDF5`, secondary text is `#B3C1D1`, and muted text is `#8B9DB1`.
- Preserve semantic success, warning, danger, and info meanings in both themes.
- Do not change authentication, authorization, attendance, database, navigation structure, page hierarchy, or business workflows.
- Do not claim desktop/mobile visual QA without browser evidence.

## Review Focus

- A theme toggle must work after Livewire navigation and page reload without a competing persistence mechanism; cover the rendered Flux binding and existing appearance initialization.
- Collapsed desktop sidebar and narrow mobile header must keep the toggle reachable, keyboard operable, and accessibly named; cover both rendered placements and labels.
- Status badges and feedback states must remain semantically distinguishable in dark mode; cover success, warning, danger, info, and neutral variants.
- Native controls, dropdowns, dialogs, and pagination must remain readable and visibly focused in both themes; cover representative shared components and Flux-rendered surfaces.
- Auth pages may render outside the authenticated dialect wrappers; cover the actual guest layout and verify the dark surface and toggle without breaking its centered composition.

---

### Task 1: Replace obsolete light-only assumptions with dark-mode regression tests

**Files:**
- Modify: `tests/Feature/ThemeIsLightOnlyTest.php`
- Test: `tests/Feature/ThemeIsLightOnlyTest.php`
- Inspect: `resources/views/layouts/app/sidebar.blade.php`, `resources/views/layouts/auth/simple.blade.php`, `resources/views/partials/head.blade.php`

**Interfaces:**
- Consumes: current app and guest layouts; `@fluxAppearance` initialization.
- Produces: feature assertions that later tasks must satisfy for Admin, Employee, and guest pages.

- [ ] **Step 1: Rewrite the employee and admin light-only tests as positive appearance tests.** Assert successful dashboard rendering, `@fluxAppearance` output/initialization contract where visible, semantic dark classes/tokens, and the desktop/mobile toggle hooks and accessible labels. Do not assert implementation-only details that are not part of the user-visible contract.
- [ ] **Step 2: Add guest-layout coverage.** Request a representative guest route (login or password reset) and assert the simple auth layout renders its theme support without changing the form content.
- [ ] **Step 3: Run the focused tests to verify they fail for the missing controls and incomplete auth treatment.**

Run: `php artisan test tests/Feature/ThemeIsLightOnlyTest.php`  
Expected: FAIL because the current app sidebar has no theme toggles and the guest layout has no dark theme control/treatment.

- [ ] **Step 4: Keep the tests focused and deterministic.** Use the existing Pest/RefreshDatabase conventions; avoid asserting that a particular theme is active in the server response because the selected Flux appearance is client-managed.
- [ ] **Step 5: Commit the regression tests.**

```bash
git add tests/Feature/ThemeIsLightOnlyTest.php
git commit -m "test: define dark appearance behavior"
```

### Task 2: Complete semantic theme tokens and neutral compatibility rules

**Files:**
- Modify: `resources/css/app.css`
- Test: `tests/Feature/ThemeIsLightOnlyTest.php`
- Reference: `docs/superpowers/specs/2026-11-09-dark-mode-standardization-design.md`

**Interfaces:**
- Consumes: existing `:root`, `.dark`, `@theme`, `@theme inline`, `.dialect-admin`, and `.dialect-employee` tokens.
- Produces: stable semantic variables for page, sidebar, primary/card, secondary, inset, elevated, border, primary/secondary/muted text, controls, focus, and feedback text. Existing components continue to consume Tailwind token utilities and CSS variables.

- [ ] **Step 1: Add regression assertions for the exact semantic tokens and both dialect scopes.** Assert the dedicated sidebar dark token, page/card/control surfaces, text tokens, border, focus, and feedback text tokens exist in the CSS.
- [ ] **Step 2: Run the focused token assertions and confirm the missing sidebar/control coverage fails.**
- [ ] **Step 3: Extend the existing token map in `resources/css/app.css`.** Keep the spec's exact dark values; ensure employee page surface overrides do not overwrite the dark page token; keep sidebar tokens independent from page tokens. Do not duplicate a token if an existing variable already expresses the same semantic role.
- [ ] **Step 4: Audit the existing legacy neutral aliases in the same file.** Add only compatibility mappings needed for legacy neutral Tailwind classes in authenticated Admin/Employee views (background, border/divider, text, hover, focus); never remap semantic status classes or brand/status colors. Prefer semantic classes for any newly touched markup.
- [ ] **Step 5: Run token tests and CSS build.**

Run: `php artisan test tests/Feature/ThemeIsLightOnlyTest.php`  
Run: `npm run build`  
Expected: focused tests PASS and Vite completes without CSS/Tailwind errors.

- [ ] **Step 6: Commit the semantic token layer.**

```bash
git add resources/css/app.css tests/Feature/ThemeIsLightOnlyTest.php
git commit -m "feat: complete semantic dark theme tokens"
```

### Task 3: Standardize shared components, feedback, controls, and overlays

**Files:**
- Modify: `resources/css/app.css`
- Modify as confirmed by the component audit: `resources/views/components/ui/card.blade.php`, `resources/views/components/ui/button.blade.php`, `resources/views/components/ui/badge.blade.php`, and other existing shared UI components under `resources/views/components/ui/`.
- Test: `tests/Feature/ThemeIsLightOnlyTest.php`

**Interfaces:**
- Consumes: semantic tokens from Task 2.
- Produces: shared UI components and Flux surfaces whose colors follow the active theme without changing their public props or behavior.

- [ ] **Step 1: Add/extend component regression cases.** Cover card surface/border, primary/secondary/danger button contrast, all five badge semantics (success, warning, danger, info, neutral), control labels/borders/focus, and representative dropdown/dialog/table/pagination surfaces.
- [ ] **Step 2: Run the component tests and record the failing assertions before styling.**
- [ ] **Step 3: Audit actual Flux-generated markup and installed Flux CSS before writing selectors.** Identify the rendered selectors for menu, dropdown, modal/dialog, table, select/listbox, tooltip, and pagination. Do not guess selectors from component names.
- [ ] **Step 4: Update shared component markup only where semantic token classes are missing.** Keep existing component APIs and status mapping intact. Use the existing `sanmal-badge-*` classes for feedback semantics and preserve the Admin outlined-chip vs Employee soft-pill distinction.
- [ ] **Step 5: Add scoped dark styling for verified Flux overlay/control selectors in `app.css`.** Include readable surface, text, border, hover, selected, disabled, and focus states. Avoid broad selectors that recolor status intent or third-party content.
- [ ] **Step 6: Run focused feature tests and CSS build.**

Run: `php artisan test tests/Feature/ThemeIsLightOnlyTest.php`  
Run: `npm run build`  
Expected: component assertions PASS and CSS build succeeds.

- [ ] **Step 7: Commit shared component and overlay styling.**

```bash
git add resources/css/app.css resources/views/components/ui tests/Feature/ThemeIsLightOnlyTest.php
git commit -m "feat: standardize shared components for dark mode"
```

### Task 4: Add desktop sidebar and mobile header Light/Dark toggles

**Files:**
- Modify: `resources/views/layouts/app/sidebar.blade.php`
- Modify if needed: `resources/css/app.css`
- Test: `tests/Feature/ThemeIsLightOnlyTest.php`

**Interfaces:**
- Consumes: Flux appearance API initialized by `@fluxAppearance`; semantic tokens from Task 2.
- Produces: two accessible controls using `$flux.dark` and `$flux.appearance`; desktop control is reachable in the sidebar utility area and mobile control in the mobile header.

- [ ] **Step 1: Add assertions for one desktop toggle and one mobile toggle.** Check stable test hooks (`sidebar-theme-toggle`, `mobile-theme-toggle`), button semantics, destination-aware accessible labels, sun/moon icon presence, and no custom storage key.
- [ ] **Step 2: Run the focused tests and confirm both controls are currently missing.**
- [ ] **Step 3: Verify the installed Flux version's `$flux.dark` and `$flux.appearance` behavior against the repository's existing Flux usage/reference implementation.** Keep the state transition exactly Light ↔ Dark.
- [ ] **Step 4: Add the desktop toggle near the sidebar utility/user-menu area.** It must remain visible in the expanded sidebar and usable when the sidebar is collapsed; provide an accessible name that describes the destination theme.
- [ ] **Step 5: Add the compact mobile toggle to the existing `flux:header`.** Keep the existing header controls and responsive layout intact; do not duplicate or move navigation actions.
- [ ] **Step 6: Replace the sidebar's current page-dark background with the dedicated `sanmal-surface-sidebar-dark` token.** Preserve the light sidebar surface and active-navigation treatment. Verify inactive, active, hover, focus, and collapsed states.
- [ ] **Step 7: Run focused tests, formatting, and CSS build.**

Run: `php artisan test tests/Feature/ThemeIsLightOnlyTest.php`  
Run: `vendor/bin/pint --test resources/views/layouts/app/sidebar.blade.php tests/Feature/ThemeIsLightOnlyTest.php`  
Run: `npm run build`  
Expected: all focused assertions PASS; formatting and build succeed.

- [ ] **Step 8: Commit the authenticated theme controls.**

```bash
git add resources/views/layouts/app/sidebar.blade.php resources/css/app.css tests/Feature/ThemeIsLightOnlyTest.php
git commit -m "feat: add sidebar and mobile theme toggles"
```

### Task 5: Apply persisted appearance to authentication pages

**Files:**
- Modify: `resources/views/layouts/auth/simple.blade.php`
- Modify if needed: `resources/css/app.css`
- Test: `tests/Feature/ThemeIsLightOnlyTest.php`

**Interfaces:**
- Consumes: Flux appearance state and semantic surface/text/control tokens.
- Produces: a guest layout that remains visually coherent in Light and Dark and exposes a compact, keyboard-accessible theme toggle without altering authentication forms.

- [ ] **Step 1: Add assertions for auth dark surfaces, card border/surface, readable text, and an accessible `auth-theme-toggle`.**
- [ ] **Step 2: Run the guest-layout test and verify it fails on the current light-only auth composition.**
- [ ] **Step 3: Update the simple auth layout to use theme-aware page and card tokens.** Keep the existing centered max-width, spacing, logo, top brand accent, and form slot structure.
- [ ] **Step 4: Add a compact theme toggle in a non-obstructive position within the auth shell.** Reuse the same Flux state transition and accessible destination label; do not introduce a separate appearance manager.
- [ ] **Step 5: Verify login and password-reset guest routes render without changing validation or form content.**

Run: `php artisan test tests/Feature/ThemeIsLightOnlyTest.php`  
Expected: guest appearance tests PASS for the shared auth layout.

- [ ] **Step 6: Commit the auth appearance support.**

```bash
git add resources/views/layouts/auth/simple.blade.php resources/css/app.css tests/Feature/ThemeIsLightOnlyTest.php
git commit -m "feat: support dark appearance on auth pages"
```

### Task 6: Audit remaining Admin and Employee views for high-impact theme gaps

**Files:**
- Inspect: `resources/views/pages/admin/**/*.blade.php`
- Inspect: `resources/views/pages/employee/**/*.blade.php` (and the actual Employee page directory if its current name differs)
- Modify only views with a verified rendering gap; keep changes in the existing view files.
- Test: `tests/Feature/ThemeIsLightOnlyTest.php` and the owning page feature tests.

**Interfaces:**
- Consumes: global semantic token compatibility and shared component behavior from Tasks 2–5.
- Produces: no remaining high-impact light-only surfaces/text/interaction states on representative Admin and Employee workflows.

- [ ] **Step 1: Inventory neutral literal colors and light-only classes across Admin/Employee page views.** Classify each occurrence as neutral surface/text/border, semantic feedback, brand color, or intentional media/third-party content.
- [ ] **Step 2: Add a regression assertion for each verified high-impact gap before changing its view.** Prioritize page shell backgrounds, content cards, tables, empty states, filter panels, forms, and action controls.
- [ ] **Step 3: Run the owning feature test and confirm the new assertion fails.**
- [ ] **Step 4: Replace only verified neutral literals with semantic token classes or rely on a compatibility alias already covered by tests.** Do not mass-rewrite templates, alter layout hierarchy, or touch domain logic.
- [ ] **Step 5: Run the owning feature test after each view group.** At minimum cover Admin attendance, Admin daily recap, Employee dashboard, attendance, history, profile, and account security where those routes exist in the current branch.
- [ ] **Step 6: Commit the view-level corrections in small, reviewable groups.**

```bash
git add resources/views/pages tests/Feature
git commit -m "fix: close remaining dark theme gaps in views"
```

### Task 7: Full regression, static checks, and PR handoff

**Files:**
- Test: `tests/Feature/ThemeIsLightOnlyTest.php`
- Test: affected existing Admin/Employee feature tests.
- Reference: `docs/superpowers/specs/2026-11-09-dark-mode-standardization-design.md`

**Interfaces:**
- Consumes: all implementation from Tasks 1–6.
- Produces: verified test/CI evidence and an accurate PR #31 verification summary; no merge.

- [ ] **Step 1: Run focused theme and affected workflow tests.**

Run: `php artisan test tests/Feature/ThemeIsLightOnlyTest.php tests/Feature/AdminAttendancePageTest.php`  
Expected: PASS.

- [ ] **Step 2: Run formatting and static analysis using the repository's CI commands.**

Run: `vendor/bin/pint --test`  
Run: `vendor/bin/phpstan analyse --memory-limit=1G` (or the exact configured CI command if it differs)  
Expected: no new formatting/static-analysis errors attributable to this work; report any pre-existing baseline failures separately.

- [ ] **Step 3: Run the full MariaDB test suite and the configured SQLite suite when supported.** Record exact passed/failed/skipped counts and distinguish existing baseline failures from regressions.
- [ ] **Step 4: Run `npm run build`.** Expected: PASS.
- [ ] **Step 5: Inspect the final diff against the approved design spec.** Confirm no changes to business logic, route behavior, permissions, database schema, or navigation structure.
- [ ] **Step 6: Update PR #31 description with exact latest SHA, CI links/results, focused/full test counts, and explicit visual-QA status.** Do not describe browser QA as passed unless screenshots or an actual browser session were reviewed.
- [ ] **Step 7: Commit any final documentation/PR handoff updates.** Leave PR #31 open and unmerged for review.

---

## Plan self-review

- **Spec coverage:** tokens, Admin/Employee coverage, shared components, overlays, sidebar dark surface, desktop/mobile toggles, Flux-only persistence, auth appearance, status semantics, obsolete test replacement, and verification are assigned to Tasks 1–7.
- **Step granularity:** each task follows failing-test → verify-failure → minimal implementation → verify-pass → commit. Flux selector discovery is explicitly required before styling unknown markup.
- **Type/interface consistency:** all theme controls use the existing Flux appearance state; no helper store or new public component API is introduced.
- **Review focus coverage:** navigation/reload persistence, collapsed/mobile reachability, status variants, controls/overlays, and guest layout each have explicit regression coverage in the owning tasks.
- **Scope:** page changes are limited to verified theme gaps; no broad template rewrite or unrelated redesign is planned.
