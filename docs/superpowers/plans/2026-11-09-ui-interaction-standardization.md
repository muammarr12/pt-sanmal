# Completed historical task — UI Interaction Standardization

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Standardize interaction states and accessible behavior for buttons, form controls, dropdowns, menus, dialogs, navigation, tables, and feedback across Admin, Employee, and Auth in Light and Dark appearances.

**Architecture:** Keep Flux UI 2 as the behavior/rendering provider, `x-ui.*` as SanMal's shared public component API, and semantic CSS tokens/shared interaction classes as the styling contract. Extend existing components only where tests show a missing reusable contract; retain native/Alpine markup for genuinely custom interactions while aligning it with the same tokens and accessibility rules.

**Tech Stack:** PHP 8.3+, Laravel 13, Blade, Livewire 4, Flux UI 2.13+, Tailwind CSS 4, Alpine, Pest 5, Vite, Playwright (existing e2e baseline).

**Spec:** `docs/superpowers/specs/2026-11-09-ui-interaction-standardization-design.md`

> **Status:** Historical implementation record. The task checklist was completed in the earlier UI interaction standardization work. Future changes to shared component contracts are governed by T5 in [the SanMal UI Redesign Master Plan](2026-11-11-sanmal-ui-redesign-master-plan.md); do not treat this file as a current roadmap.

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
- Modify: `resources/views/components/ui/checkbox.blade.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/UiFormControlsTest.php`
- Test: `tests/Feature/UiSelectComponentTest.php`
- Test: `tests/Feature/UiTextareaComponentTest.php`
- Test: `tests/Feature/UiCheckboxComponentTest.php`
- Test: `tests/Feature/DesignTokensTest.php`

**Interfaces:**
- Consumes: Task 1's semantic focus and motion rules; existing `x-ui.*` form wrappers.
- Produces: validation state for checkboxes consistent with Flux input/select/textarea; semantic hover/placeholder/disabled/readonly styling in both themes without changing field API or Livewire behavior.

- [x] **Step 1: Add failing checkbox validation test.** Add `marks a checkbox invalid when its field has a validation error` to `UiCheckboxComponentTest`. Render `x-ui.checkbox` with `name` and a matching view error; assert the actual `ui-checkbox` control exposes `aria-invalid="true"` and `data-invalid`. Add marker/invalid assertions to existing input, select, and textarea validation tests to preserve their current behavior.
- [x] **Step 2: Verify the Flux selector boundary.** The installed lockfile pins Flux `v2.20.1` at `ee9ad7f`. Its source places `data-flux-control` on native input, select, textarea, and checkbox controls; input, select, and textarea already derive invalid state from the error bag, while the checkbox default variant does not. Assert the relevant rendered control markers in the existing component tests before using them in CSS. Do not depend on unverified selectors from another Flux version.
- [x] **Step 3: Run focused tests and verify RED.** Run: `php artisan test tests/Feature/UiFormControlsTest.php tests/Feature/UiSelectComponentTest.php tests/Feature/UiTextareaComponentTest.php tests/Feature/UiCheckboxComponentTest.php`. Expected: the new checkbox invalid-state assertion fails because the current SanMal checkbox wrapper does not provide the marker; input/select/textarea invalid-state assertions and marker assertions pass.
- [x] **Step 4: Implement the checkbox validation contract.** Add a nullable `invalid` prop to `x-ui.checkbox`; when omitted, derive it from `$errors->has($name)`; when explicitly supplied, respect the supplied value. Forward `aria-invalid` and `data-invalid` to the actual Flux checkbox element. Preserve `name`, `id`, `checked`, `showError`, and caller attributes.
- [x] **Step 5: Standardize control hover and placeholder states.** Use the verified `data-flux-control` marker and existing semantic tokens. Add a subtle theme-aware hover surface for enabled editable controls, readable subordinate placeholder color, and explicit disabled/readonly behavior. Hover must not resemble focus; disabled/read-only controls must not receive hover affordances; native date/time popup remains browser-controlled. Add a stable CSS token contract test to `DesignTokensTest`.
- [x] **Step 6: Run form component tests and frontend build.** Run: `php artisan test tests/Feature/UiFormControlsTest.php tests/Feature/UiSelectComponentTest.php tests/Feature/UiTextareaComponentTest.php tests/Feature/UiCheckboxComponentTest.php tests/Feature/DesignTokensTest.php` and `npm run build`. Expected: all focused tests pass and Light/Dark CSS compiles.
- [x] **Step 7: Run Pint if PHP changed, then commit.** Run: `vendor/bin/pint --test`. Commit: `feat(ui): standardize form control states`.

### Task 3: Dropdowns, menus, popovers, and dialogs

**Files:**
- Modify: `resources/views/components/ui/modal.blade.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/NotificationDropdownTest.php`
- Create: `tests/Feature/UiMenuComponentTest.php`
- Create: `tests/Feature/UiModalComponentTest.php`
- Test: `tests/Feature/DesignTokensTest.php`

**Interfaces:**
- Consumes: Task 1 shared focus/motion contract and Task 2 semantic surface tokens.
- Produces: theme-aware Flux menu surfaces and visible keyboard focus; accessible custom modal behavior with reduced-motion compliance; existing Alpine notification popover dismissal contract remains intact.

- [x] **Step 1: Inspect installed Flux 2.20.1 source/rendered markers.** Verify `data-flux-dropdown`, `data-flux-menu`, and `data-flux-menu-item` from the locked dependency source and confirm the rendered markup with a Blade test. Do not style undocumented or unverified selectors.
- [x] **Step 2: Add component contract tests.** Strengthen `NotificationDropdownTest` to assert Escape returns focus to the trigger and Livewire navigation closes the panel. Create `UiMenuComponentTest` to verify Flux dropdown/menu/item markers. Create `UiModalComponentTest` to verify dialog role/name, `aria-modal`, optional description, focus trap, Escape close, close button accessible name/touch target, and non-dismissible backdrop behavior. Add a CSS contract test for menu surface/border tokens and menu-item focus-visible outline.
- [x] **Step 3: Add a failing reduced-motion test.** Assert the custom modal uses `motion-reduce:transition-none` for both enter and leave transitions and does not use a nonzero reduced-motion duration. The current modal uses `motion-reduce:duration-75` only on enter, so this should fail for the intended reason.
- [x] **Step 4: Run focused tests and verify RED.** Run: `php artisan test tests/Feature/NotificationDropdownTest.php tests/Feature/UiMenuComponentTest.php tests/Feature/UiModalComponentTest.php tests/Feature/DesignTokensTest.php`. Expected: existing popover/markup behavior tests pass; new menu styling and modal reduced-motion assertions fail before implementation.
- [x] **Step 5: Implement shared Flux menu styling.** Use verified `data-flux-menu` and `data-flux-menu-item` markers. Apply the semantic card surface/border to the menu panel, add a visible `--sanmal-focus` outline for keyboard focus, and use explicit property transitions. Preserve Flux's own `data-active`, danger, keyboard, dismissal, and selection behavior rather than overriding those states globally.
- [x] **Step 6: Standardize modal motion without changing behavior.** Pair all custom modal enter/leave transitions with `motion-reduce:transition-none`; remove the current 75ms reduced-motion animation. Preserve `x-trap.noscroll`, Escape handling, backdrop configuration, `aria-labelledby`, optional `aria-describedby`, and close action. Alpine Focus trap is responsible for returning focus to the invoking element; do not add a parallel focus manager.
- [x] **Step 7: Run focused and related tests plus frontend build.** Run the tests from Step 4 and `npm run build`. Expected: menu/modal contracts pass and the build compiles.
- [x] **Step 8: Run Pint if PHP changed, then commit.** Run: `vendor/bin/pint --test`. Commit: `feat(ui): unify dropdown and dialog interactions`.

### Task 4: Navigation, tables, feedback, and shell consistency

**Files:**
- Modify: `resources/views/layouts/app/sidebar.blade.php`
- Modify: `resources/views/layouts/auth/simple.blade.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/EmployeeShellTest.php`
- Test: `tests/Feature/AdminSidebarNotificationTest.php`
- Test: `tests/Feature/AuthLayoutTest.php`
- Test: `tests/Feature/DesignTokensTest.php`
- Regression: `tests/Feature/UiBadgeComponentTest.php`
- Regression: `tests/Feature/UiFeedbackComponentsTest.php`

**Interfaces:**
- Consumes: Tasks 1–3 shared button, form, menu, dialog, focus, and motion contracts.
- Produces: 44px touch targets for shared shell controls and coarse-pointer pagination/menu/toast actions; semantic toast surface; consistent focus-visible state for sidebar, pagination, and auth brand link. Existing badge, empty-state, callout, table, and role-specific layout behavior is preserved.

- [x] **Step 1: Add failing touch-target and focus tests.** Extend `EmployeeShellTest` to assert both desktop and mobile theme controls render with `min-h-11 min-w-11`. Extend `AuthLayoutTest` to assert the auth theme control has the same target and the logo link uses the semantic focus token. Add CSS contract assertions for 44px coarse-pointer targets on pagination/menu/toast actions, pagination/sidebar focus-visible tokens, and semantic toast surface/border.
- [x] **Step 2: Run focused tests and verify RED.** Run: `php artisan test tests/Feature/EmployeeShellTest.php tests/Feature/AdminSidebarNotificationTest.php tests/Feature/AuthLayoutTest.php tests/Feature/DesignTokensTest.php tests/Feature/UiBadgeComponentTest.php tests/Feature/UiFeedbackComponentsTest.php`. Expected: new theme target and CSS assertions fail before implementation; existing role, badge, and empty-state contracts pass.
- [x] **Step 3: Standardize shared shell controls.** Replace the direct Flux theme-toggle buttons in desktop sidebar, mobile header, and Auth shell with `x-ui.button variant="ghost" size="sm" square`, preserving data-test IDs, Alpine appearance action, accessible labels, and icon visibility. Use `--sanmal-focus` for the Auth logo link. Do not change theme persistence or appearance logic.
- [x] **Step 4: Standardize coarse-pointer targets and focus.** Add 44 × 44 CSS px minimums for pagination controls, Flux menu items, and toast action/close controls under `@media (pointer: coarse)`. Add semantic focus-visible outlines to sidebar and pagination controls. Keep disabled pagination non-interactive and preserve current-page styling.
- [x] **Step 5: Align feedback surface and verify existing primitives.** Apply semantic card surface/border tokens to Flux toast panels. Keep badge semantics, empty-state surfaces, callout success/danger variants, table row hover aliases, and role-specific shell structure unchanged because their current wrappers/styles/tests already establish the shared contract.
- [x] **Step 6: Run focused tests and frontend build.** Run the tests from Step 2 and `npm run build`. Expected: shared shell touch targets, focus tokens, coarse-pointer controls, and toast surface assertions pass; badge/empty-state and role tests remain unchanged.
- [x] **Step 7: Run Pint if PHP changed, then commit.** Run: `vendor/bin/pint --test`. Commit: `feat(ui): align navigation and feedback interactions`.

**Known limitation to report:** Flux 2.20.1's toast template renders its close button without an explicit accessible name and does not expose a prop to set one. Do not patch vendor files or replace Flux in this task. Record this as a follow-up requiring either an upstream Flux fix or a separately approved SanMal toast implementation.


## Final Review Addendum — 2026-11-09

- [x] Final self-review found one missing interaction state: shared button variants had hover/focus/disabled styling but no distinct pressed feedback. Added a regression contract in `DesignTokensTest`; RED was observed in Actions run [#42605279793](https://github.com/leonsmith128/pt-sanmal/actions/runs/42605279793) on commit `c9e4e07`. Added theme-aware inset pressed feedback for primary, secondary, danger, and ghost variants in commit `d7bbf8e`; the new test passed in latest-head run [#42605570387](https://github.com/leonsmith128/pt-sanmal/actions/runs/42605570387).
- Task 4 verification: RED run [#42603030780](https://github.com/leonsmith128/pt-sanmal/actions/runs/42603030780); shell, feedback, auth, and CSS contract assertions passed in latest-head run [#42603570946](https://github.com/leonsmith128/pt-sanmal/actions/runs/42603570946). The later pressed-state run also re-ran the full suite and confirmed the new pressed-state contract.
- Latest full MariaDB result: 474 passed, 2 pre-existing `DashboardTest` failures, 1 skipped. The failures are unchanged assertions for “Informasi” and “Durasi kerja hari ini”; SQLite is skipped by the workflow after MariaDB fails. Setup/build, Pint, targeted PHPStan, and focused attendance lifecycle tests passed. Repository-wide PHPStan remains configured `continue-on-error: true`.
- Browser visual, real keyboard focus-return, and screen-reader QA remain unverified because this connector-only environment exposes no browser session. The component tests verify rendered contracts, not runtime assistive-technology behavior.
- Known limitation retained from the plan: Flux 2.20.1 toast close control has no explicit accessible name/prop. Vendor code was not patched and Flux was not replaced; follow-up requires upstream support or separately approved SanMal toast implementation.
- Final review: self-review (no subagent tool available). The reviewer pass covered all changed files and plan/spec alignment; this is weaker than an independent reviewer and remains subject to owner review.

## Completion Gate

- All focused component tests pass.
- Full repository CI results are inspected, with existing baseline failures separated from regressions.
- Frontend build succeeds.
- No protected business/auth/Livewire contracts changed.
- Browser visual QA and keyboard/screen-reader checks are either evidenced or explicitly recorded as not run with the reason.
- PR remains open and unmerged for owner review.
