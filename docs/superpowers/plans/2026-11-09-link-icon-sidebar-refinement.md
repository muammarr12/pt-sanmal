# SanMal Link, Icon, and Active Navigation Refinement — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Improve text-link visibility, make decorative dashboard section icons theme-aware and neutral, and replace the sidebar's yellow left-edge active marker with the approved soft-active treatment.

**Architecture:** Keep `resources/css/app.css` as the canonical runtime token owner. Add semantic Light/Dark tokens and shared CSS contracts; use them in existing Blade views and the shared Flux sidebar styling. Do not add a new component library or theme-specific Blade branching.

**Tech Stack:** Laravel 13, Blade, Livewire 4, Flux UI 2.20.1, Tailwind CSS 4, Pest 5, Vite.

**Spec:** `docs/superpowers/specs/2026-11-09-ui-interaction-standardization-design.md` (Approved Follow-up Design section).

## Global Constraints

- Preserve the Flux + `x-ui.*` architecture and existing route/current semantics.
- Preserve Light and Dark appearances; use CSS semantic variables rather than Blade theme conditionals.
- Do not recolor semantic status icons, primary-button icons, active-navigation icons, button-like links, menu items, or full-card navigation.
- Do not change navigation structure, routes, permissions, or business logic.
- Keep visible keyboard focus and ensure active state remains distinguishable from hover.
- Follow TDD: add a focused failing test, run it to verify RED, implement the minimum change, then verify GREEN.
- Do not claim browser visual QA unless a real browser was used.

## Review Focus

1. **Link exclusion boundaries:** button-like anchors, sidebar/menu items, and full-card links must not inherit text-link color/underline rules.
2. **Theme contrast:** link and icon tokens must remain readable on Light and Dark surfaces.
3. **Navigation state precedence:** active styling must survive hover/focus and must not be mistaken for inactive hover.
4. **Collapsed sidebar:** active route remains discernible when labels are visually collapsed; retain Flux current semantics and focus.
5. **Decorative vs semantic icons:** only general section/heading decoration changes; status and action meaning remains intact.

---

### Task 1: Add a shared theme-aware text-link contract

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/pages/dashboard.blade.php`
- Modify: `resources/views/pages/employee/attendance-history/index.blade.php` (only if its text link is still using legacy blue utility)
- Test: `tests/Feature/DesignTokensTest.php`

**Interfaces:**
- Produces semantic CSS variables `--sanmal-link` and `--sanmal-link-hover`, plus a reusable `.sanmal-link` class.
- Consumes existing `--sanmal-focus`, text, and surface tokens.
- Excludes Flux buttons/sidebar/menu items and card-level navigation from ordinary text-link styling.

- [x] Add a test named `text links use dedicated theme-aware semantic tokens and visible focus`. Assert the stylesheet defines Light and Dark link/link-hover tokens, maps the shared class to those tokens, and includes hover underline and `--sanmal-focus` focus-visible styling.
- [x] Run `php artisan test tests/Feature/DesignTokensTest.php --filter="text links use"`; confirm it fails because the semantic contract does not exist.
- [x] Implement the semantic tokens in `:root` and `.dark`; expose Tailwind aliases only if a view needs them. Add `.sanmal-link` rules with a persistent visible link treatment, hover underline/color, and focus-visible outline.
- [x] Ensure button-like links, Flux sidebar/menu items, and card links are not caught by the generic text-link selector; prefer explicit `.sanmal-link` application rather than an unsafe global `a` override.
- [x] Apply `.sanmal-link` to existing standalone text links in the touched dashboard views where they currently use raw brand/legacy blue classes.
- [x] Re-run `php artisan test tests/Feature/DesignTokensTest.php` and `npm run build`; expected focused token tests pass and CSS compiles.

### Task 2: Standardize decorative dashboard section icons

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/pages/dashboard.blade.php`
- Test: `tests/Feature/DesignTokensTest.php`

**Interfaces:**
- Produces semantic icon foreground/surface tokens: `--sanmal-icon-neutral` and `--sanmal-icon-surface`, with Light/Dark mappings.
- Dashboard section-heading icon containers consume the semantic tokens.
- Status, action, and navigation icons retain their current semantic styling.

- [x] Add a test named `decorative dashboard section icons use theme-aware neutral tokens`. Assert the stylesheet declares both theme mappings and the Admin/Employee dashboard's general section icon containers use the neutral foreground/surface utilities.
- [x] Run the focused test and confirm RED against the current brand-blue dashboard icon containers.
- [x] Add the neutral icon variables and Tailwind aliases in `app.css`; ensure dark mode maps to a legible lighter neutral foreground and darker neutral surface.
- [x] Update only decorative dashboard section/heading icon containers (e.g. Ringkasan bulan ini, Pengajuan Saya, Akses cepat, Aktivitas absensi terbaru); leave status and action icons unchanged.
- [x] Run the focused token test and dashboard feature tests; expected assertions pass without changing dashboard content or data behavior.

### Task 3: Replace sidebar active marker with soft-active styling

**Files:**
- Modify: `resources/css/app.css`
- Test: `tests/Feature/DesignTokensTest.php`
- Test: `tests/Feature/EmployeeShellTest.php`
- Test: existing Admin sidebar test if one asserts active navigation styling.

**Interfaces:**
- Shared `.sanmal-sidebar-item.sanmal-sidebar-active` remains the canonical active selector.
- Light active: soft-blue background + brand-blue icon/label.
- Dark active: elevated navy background + light-blue icon/label.
- Flux `:current` / `aria-current` behavior remains unchanged.

- [x] Replace the existing CSS-source test expectations that currently require solid brand-blue background, white foreground, and a 3px yellow left border with the approved soft-active contract.
- [x] Add assertions for theme-aware active background/foreground tokens, no yellow border, semibold active label, and hover/focus state preservation.
- [x] Run the focused CSS/shell tests and confirm RED because the current CSS still requires the yellow left border and solid blue fill.
- [x] Add semantic sidebar active variables in `:root` and `.dark`; use soft-blue on Light and elevated navy/light-blue foreground on Dark.
- [x] Remove the active item's `border-left: 3px solid ...yellow`; retain radius, semibold label, focus outline, and the Flux current semantics.
- [x] Verify inactive hover remains neutral and does not override active foreground/background.
- [x] Run `php artisan test tests/Feature/DesignTokensTest.php tests/Feature/EmployeeShellTest.php tests/Feature/AdminSidebarNotificationTest.php`; expected role navigation and active styling contracts pass.

### Task 4: Final regression and evidence

**Files:**
- Update: `docs/superpowers/progress/2026-11-09-ui-interaction-standardization.md`

- [x] Run `vendor/bin/pint --test` (required if any PHP/Blade formatting is affected).
- [x] Run the focused UI test group from Tasks 1–3.
- [x] Run `npm run build`.
- [x] Inspect the PR Actions run on the final commit; separate known DashboardTest baseline failures from new regressions.
- [x] If a browser runtime is available, inspect Light/Dark, desktop/mobile, and expanded/collapsed sidebar; otherwise explicitly record browser visual QA as unavailable.
- [x] Update the execution ledger with commits, CI run IDs/results, and remaining limitations.

## Execution notes

- The current session exposes GitHub repository operations but no local checkout, shell, or worktree. Use sequential commits on `feature/ui-interaction-standardization`; do not claim local worktree execution.
- Existing branch CI baseline from PR #32: 474 passed, 2 known `DashboardTest` failures, 1 skipped. Latest previously recorded build, Pint, targeted PHPStan, and focused UI tests passed. A fresh run is required after this follow-up.
- Browser visual/keyboard/screen-reader QA has not been performed in this connector-only environment.


## Execution result

- Implementation commits: `52d2950` (semantic tokens and soft active), `7567630` (neutral dashboard section icons and dashboard text link), `9e7ccd4` (attendance map link), `96678ff` (link cascade refinement).
- TDD RED: run [#42609695402](https://github.com/leonsmith128/pt-sanmal/actions/runs/42609695402), test-only commit `3f648dc`. All three new contracts failed as expected; 475 passed, 3 failed, 1 skipped. The two existing DashboardTest failures remained.
- Initial implementation verification: run [#42609833765](https://github.com/leonsmith128/pt-sanmal/actions/runs/42609833765), head `9e7ccd4`. Soft-active and neutral-icon tests passed; link test exposed an assertion/cascade mismatch. Removed unnecessary `!important` from the explicit opt-in link class in `96678ff`.
- Latest verification: run [#42610131449](https://github.com/leonsmith128/pt-sanmal/actions/runs/42610131449), head `96678ff`. All three new DesignTokensTest contracts passed. Composer setup (including `npm run build`), changed-PHP Pint, targeted PHPStan, and focused attendance lifecycle tests passed (4 tests, 19 assertions). Full MariaDB suite: 476 passed, 2 known DashboardTest baseline failures, 1 skipped. SQLite was skipped after the MariaDB suite failed.
- Browser QA: unavailable in this GitHub-connector-only session; Light/Dark visual rendering, desktop/mobile, expanded/collapsed sidebar, and runtime keyboard behavior remain unverified.
- Review: self-review (no subagent capability available). No Critical or Important code findings. Existing baseline failures remain unchanged.
- Ruling: use PR-triggered GitHub Actions as the executable TDD feedback loop because this session has no local checkout/terminal — the cost is slower feedback and inability to perform browser visual QA.
