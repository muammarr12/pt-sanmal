# SanMal UI Interaction Standardization Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Standardize interaction states and accessible behavior for buttons, form controls, dropdowns, menus, dialogs, navigation, tables, and feedback across Admin, Employee, and Auth in Light and Dark appearances.

**Architecture:** Keep Flux UI 2 as the behavior/rendering provider, `x-ui.*` as SanMal's shared public component API, and semantic CSS tokens/shared interaction classes as the styling contract. Extend existing components only where tests show a missing reusable contract; retain native/Alpine markup for genuinely custom interactions while aligning it with the same tokens and accessibility rules.

**Tech Stack:** PHP 8.3+, Laravel 13, Blade, Livewire 4, Flux UI 2.13+, Tailwind CSS 4, Alpine, Pest 5, Vite, Playwright (existing e2e baseline).

**Spec:** `docs/superpowers/specs/2026-11-09-ui-interaction-standardization-design.md`

## Global Constraints

- Preserve Flux as renderer/behavior provider; do not replace Flux or create a parallel component library.
- Keep `x-ui.*` as the preferred reusable SanMal component API.
- Preserve forwarded HTML, Livewire, Alpine, form names/values, validation, authorization, routes, and submission behavior.
- Preserve Admin/Employee layout density, responsive composition, and dialect distinction.
- Support Light and Dark appearances using semantic tokens; do not reintroduce hardcoded theme colors in shared controls.
- Do not use `transition: all`; transition only properties that change.
- Do not add selectors against undocumented Flux internals before inspecting the installed Flux 2.13+ rendered DOM/API.
- Icon-only actions require an accessible name and visible focus state; mobile touch targets aim for at least 44 × 44 CSS px.
- Respect `prefers-reduced-motion: reduce`; remove nonessential transforms and reduce transition durations to near-zero.
- Do not change attendance, camera, GPS, watermark, upload, clock-in/out, overtime, leave, authentication, authorization, or other business behavior.
- Every implementation task follows TDD: add one focused failing test, run it and observe the expected failure, implement the minimum change, rerun focused and relevant suites, then commit.
- Do not merge PRs or claim browser/assistive-technology QA unless it was actually performed.

## Review Focus

1. **Attribute and binding forwarding:** caller-supplied `wire:*`, `x-*`, `aria-*`, `data-*`, `name`, `id`, `disabled`, and classes must reach the interactive element without duplication or loss.
2. **Validation association:** invalid fields must keep their visible error and correctly associated label/error semantics when custom IDs or `showError=false` are used.
3. **Keyboard and focus return:** Escape/outside-click behavior must not strand focus or break existing Flux/Alpine open/close semantics.
4. **Theme state collisions:** hover/focus/selected/disabled states must remain distinguishable in both Light and Dark, including active sidebar and selected menu items.
5. **Reduced motion and touch density:** motion reduction must remove nonessential transforms without hiding state changes; mobile icon actions must retain usable hit areas.

---

### Task 1: Button and shared interaction foundation

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/components/ui/button.blade.php`
- Test: `tests/Feature/UiButtonComponentTest.php`
- Test: `tests/Feature/DesignTokensTest.php` (only if a stable semantic token contract needs coverage)

**Interfaces:**
- Consumes: existing `--sanmal-focus`, surface, text, and brand/status tokens; existing `x-ui.button` API.
- Produces: stable `sanmal-button-*` variant behavior for primary, secondary, ghost, and danger; shared focus-visible/pressed/disabled/loading presentation without changing Flux's behavior.

- [x] **Step 1: Add failing button contract tests** named `applies a dedicated shared class to ghost buttons` and `gives square icon-only buttons a minimum touch target`. Render `variant="ghost"` and assert the rendered action has `sanmal-button-ghost`; render `square` with `aria-label` and assert the rendered action includes `min-h-11 min-w-11`. These behaviors are absent from the current wrapper and give a meaningful RED result. Keep the existing attribute-forwarding test as the regression guard; do not duplicate its assertions.
- [x] **Step 2: Run the focused tests and verify RED.** Run: `php artisan test tests/Feature/UiButtonComponentTest.php --filter="ghost buttons|square icon-only"`. Expected: both new behavior assertions fail because the wrapper currently does not assign a ghost interaction class or a minimum touch target to square actions.
- [x] **Step 3: Implement the minimum shared button contract.** Extend `x-ui.button` only if a reusable API gap is demonstrated; otherwise add the shared variant/state styling in `resources/css/app.css`. Keep Flux attributes and native button/link semantics intact. Ensure active state returns to baseline position and disabled state suppresses hover/lift.
- [x] **Step 4: Add/verify semantic focus and reduced-motion rules.** Use `--sanmal-focus`; limit transitions to explicit properties; add a shared `prefers-reduced-motion` rule for the newly standardized nonessential motion.
- [x] **Step 5: Run focused and regression tests.** Run: `php artisan test tests/Feature/UiButtonComponentTest.php tests/Feature/DesignTokensTest.php`. Expected: all tests pass; existing primary/secondary/danger and attribute-forwarding contracts remain unchanged.
- [x] **Step 6: Run Pint if PHP changed, then commit.** Run: `vendor/bin/pint --test`. Commit: `feat(ui): standardize button interaction states`.

### Task 2: Form controls and validation states

**Files:**
- Modify as needed: `resources/views/components/ui/field.blade.php`
- Modify as needed: `resources/views/components/ui/input.blade.php`
- Modify as needed: `resources/views/components/ui/select.blade.php`
- Modify as needed: `resources/views/components/ui/textarea.blade.php`
- Modify as needed: `resources/views/components/ui/checkbox.blade.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/UiFormControlsTest.php`
- Test: `tests/Feature/UiSelectComponentTest.php`
- Test: `tests/Feature/UiTextareaComponentTest.php`
- Test: `tests/Feature/UiCheckboxComponentTest.php`

**Interfaces:**
- Consumes: Task 1's semantic focus and motion rules; existing `x-ui.field/input/select/textarea/checkbox` APIs.
- Produces: consistent default, hover, focus-visible, invalid, disabled, readonly, placeholder, and checked states while preserving the existing field API and Flux behavior.

- [ ] **Step 1: Add failing validation-state tests** named `marks an input invalid when its field has a validation error`, `marks a select invalid when its field has a validation error`, `marks a textarea invalid when its field has a validation error`, and `marks a checkbox invalid when its field has a validation error`. Assert the documented Flux invalid-state marker appears on the rendered control when the default error bag contains that field. Add `allows an explicit invalid value to override the error bag` to preserve caller control.
- [ ] **Step 2: Verify documented Flux marker contracts.** Assert the rendered wrappers expose their documented public root markers: `data-flux-input`, `data-flux-select`, `data-flux-textarea`, and `data-flux-checkbox`. These tests establish the selector boundary before CSS is written; do not guess internal selectors.
- [ ] **Step 3: Run focused tests and verify RED.** Run: `php artisan test tests/Feature/UiFormControlsTest.php tests/Feature/UiSelectComponentTest.php tests/Feature/UiTextareaComponentTest.php tests/Feature/UiCheckboxComponentTest.php`. Expected: invalid-state assertions fail if the wrappers do not map the current error bag into Flux's documented `invalid` prop; marker assertions must be interpreted separately as Flux-version characterization.
- [ ] **Step 4: Implement minimal wrapper validation mapping.** Add an optional nullable `invalid` prop to each control wrapper. When omitted, derive invalid state from `$errors->has($name)`; when explicitly supplied, respect the caller's boolean. Pass the resulting value to the documented Flux `invalid` prop. Preserve `name`, `id`, `value`, slot, `showError`, and Livewire/Alpine forwarding. Do not synthesize validation rules or alter server validation.
- [ ] **Step 5: Standardize theme-aware hover and placeholder states.** Use the verified Flux public root markers and existing semantic tokens. Hover must be subtle and distinct from focus; disabled/read-only controls must not receive hover affordances; placeholders remain subordinate but readable in both themes. Keep native date/time popup browser-controlled.
- [ ] **Step 6: Run all form component tests and build.** Run: `php artisan test tests/Feature/UiFormControlsTest.php tests/Feature/UiSelectComponentTest.php tests/Feature/UiTextareaComponentTest.php tests/Feature/UiCheckboxComponentTest.php tests/Feature/DesignTokensTest.php`, plus `npm run build`. Expected: invalid states and marker contracts pass; Light/Dark CSS compiles; existing attribute-forwarding and custom-id behavior remains intact.
- [ ] **Step 7: Run Pint if PHP changed, then commit.** Run: `vendor/bin/pint --test`. Commit: `feat(ui): standardize form control states`.

### Task 3: Dropdowns, menus, popovers, and dialogs

**Files:**
- Modify: `resources/views/components/ui/notification-dropdown.blade.php`
- Modify: `resources/views/components/ui/modal.blade.php`
- Modify: `resources/css/app.css`
- Create: `tests/Feature/UiModalComponentTest.php` (only if no existing modal rendered-component test is found during implementation)
- Test: `tests/Feature/NotificationDropdownTest.php`

**Interfaces:**
- Consumes: Task 1 shared focus/motion contract and Task 2 semantic field tokens.
- Produces: consistent floating panel/item/selected states and dialog surface/motion while retaining current Flux/Alpine interaction and focus semantics.

- [ ] **Step 1: Inspect installed Flux 2.13+ source/rendered component output** for dropdown, menu, popover, tooltip, and modal. Record only supported attributes and stable rendered selectors. Do not add a Flux-specific selector based solely on assumptions.
- [ ] **Step 2: Add failing tests** named `notification menu exposes a persistent selected state distinct from hover` and `shared modal exposes its accessible dialog contract and close trigger`. Assert trigger accessible name/expanded state, panel labeling, existing Escape/outside-click hooks, dialog name, and close control accessible name.
- [ ] **Step 3: Run the focused tests and verify RED.** Run: `php artisan test tests/Feature/NotificationDropdownTest.php tests/Feature/UiModalComponentTest.php` (omit the latter only if no new modal test is needed). Expected: newly added contract assertions fail for the missing selected/dialog contract, not because of test setup errors.
- [ ] **Step 4: Implement minimal shared panel and item styling.** Use semantic floating/card surfaces, border, elevation, radius, consistent item padding/icon alignment, neutral hover/focus, persistent selected state, and danger-only destructive item styling. Keep existing routes, form actions, Livewire navigation, outside-click, Escape, and notification read behavior unchanged.
- [ ] **Step 5: Implement/verify dialog contract.** Use existing `x-ui.modal`; preserve `x-trap`, Escape policy, backdrop dismissal configuration, `aria-labelledby`, optional `aria-describedby`, and focus return behavior. If focus return is not provided by current Alpine/Flux behavior, add a test before the smallest corrective implementation.
- [ ] **Step 6: Run focused and related tests.** Run: `php artisan test tests/Feature/NotificationDropdownTest.php tests/Feature/UiFeedbackComponentsTest.php` plus the modal test if created. Expected: existing notification behavior and new accessibility contracts pass.
- [ ] **Step 7: Run Pint if PHP changed, then commit.** Run: `vendor/bin/pint --test`. Commit: `feat(ui): unify dropdown and dialog interactions`.

### Task 4: Navigation, tables, feedback, and shell consistency

**Files:**
- Modify only where an actual mismatch is found: `resources/views/layouts/app/sidebar.blade.php`
- Modify only where an actual mismatch is found: `resources/views/layouts/auth/simple.blade.php`
- Modify shared feedback primitives only where needed: `resources/views/components/ui/badge.blade.php`, `resources/views/components/ui/flash-message.blade.php`, `resources/views/components/ui/empty-state.blade.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/UiBadgeComponentTest.php`
- Test: `tests/Feature/UiFeedbackComponentsTest.php`
- Test: `tests/Feature/EmployeeShellTest.php`
- Test: `tests/Feature/AdminSidebarNotificationTest.php`
- Test: `tests/Feature/AuthLayoutTest.php`
- Test: existing table/page tests selected from the touched page family

**Interfaces:**
- Consumes: Tasks 1–3 shared button, form, panel, dialog, focus, and motion contracts.
- Produces: shared navigation/table/feedback interaction treatment across Admin, Employee, and Auth without changing role routing, layout density, page content, or domain behavior.

- [ ] **Step 1: Audit remaining direct Flux/native controls** using targeted repository searches for `flux:button`, `flux:dropdown`, `flux:menu`, `flux:modal`, and native `<button` in shared layouts and representative Admin/Employee/Auth pages. Record which patterns are truly reusable and which are page-specific; do not perform a blind global replacement.
- [ ] **Step 2: Add failing shell/feedback tests** for the mismatches found. Cover: active sidebar treatment remains persistent and stronger than hover; disabled pagination/action controls do not advertise hover behavior; feedback/badge semantic meaning remains unchanged; Auth theme control retains its accessible name; employee touch controls remain at least 44px where the shared shell currently exposes that contract.
- [ ] **Step 3: Run the focused tests and verify RED.** Run: `php artisan test tests/Feature/UiBadgeComponentTest.php tests/Feature/UiFeedbackComponentsTest.php tests/Feature/EmployeeShellTest.php tests/Feature/AdminSidebarNotificationTest.php tests/Feature/AuthLayoutTest.php`. Expected: newly introduced assertions fail for the identified interaction gap while current role/route assertions pass.
- [ ] **Step 4: Apply the shared interaction contract to shared shell and feedback elements.** Preserve active sidebar distinction, pagination current state, table status colors, badge semantics, toast/callout meaning, and existing layout density. Migrate a direct Flux/native control to `x-ui.button` only when its semantics and attributes are compatible and the change reduces duplication.
- [ ] **Step 5: Verify Admin, Employee, and Auth rendered seams.** Run the tests from Step 3 plus targeted tests for each page family touched. Expected: role-specific shell assertions, route/content assertions, and interaction contracts all pass.
- [ ] **Step 6: Run frontend build and repository verification.** Run: `npm run build`, `composer lint:check`, `composer types:check`, and `php artisan test`. Record pre-existing baseline failures by exact test name; do not attribute them to this change without evidence.
- [ ] **Step 7: Perform browser QA when a browser runtime and test credentials are available.** Use the existing `npm run ui:baseline` workflow and targeted Playwright checks for Light/Dark at 360–390, 414–430, 768, 1024, and 1280–1440 px; inspect hover, keyboard focus, pressed, disabled, errors, dropdown, modal, and reduced motion. If the current environment cannot run browser tests or provide real credentials, record them as owner QA follow-ups rather than claiming completion.
- [ ] **Step 8: Commit the final shell/feedback integration.** Commit: `feat(ui): align navigation and feedback interactions`.

---

## Completion Gate

- All focused component tests pass.
- Full repository CI results are inspected, with existing baseline failures separated from regressions.
- Frontend build succeeds.
- No protected business/auth/Livewire contracts changed.
- Browser visual QA and keyboard/screen-reader checks are either evidenced or explicitly recorded as not run with the reason.
- PR remains open and unmerged for owner review.
