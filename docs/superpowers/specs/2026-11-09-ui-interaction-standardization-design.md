# SanMal UI Interaction Standardization — Design

Date: 2026-11-09  
Repository: leonsmith128/pt-sanmal  
Target branch: feature/admin-attendance-monitoring  
Scope: Admin, Employee, and Auth interfaces; Light and Dark appearances

## Problem Statement

SanMal already has a semantic color foundation, shared x-ui.* Blade components, and Flux UI controls. However, interaction styling is not yet governed by one consistent contract. Buttons have dedicated variants and partial transitions, while form controls mostly rely on Flux defaults plus global token styling. Dropdowns, menus, dialogs, icon buttons, and custom Alpine interactions combine Flux and native markup, so hover, focus, pressed, disabled, error, and motion behavior can vary between screens.

The user wants a consistent, professional interaction language across Admin, Employee, and Auth—not a page-specific polish pass. The design must remain responsive, preserve role-specific layouts, and work in both themes without changing attendance, authentication, authorization, or other business behavior.

## Solution

Use a hybrid system:
1. Keep Flux UI as the renderer and behavior provider for buttons, form controls, dropdowns, menus, modals, and feedback where Flux already fits.
2. Keep x-ui.* as SanMal's public shared component layer and the preferred entry point for reusable UI.
3. Use semantic CSS tokens and a small set of shared interaction classes/utilities for theme-aware surfaces, focus, hover, pressed, disabled, invalid, and motion.
4. Use page-local native/Alpine markup only where the interaction is genuinely custom; make it follow the same token and accessibility contract.
5. Do not style undocumented Flux internals speculatively. Confirm rendered DOM and supported Flux API before adding selector-specific overrides.

The design is seamless-first: Admin and Employee can retain different density and responsive composition, while their controls share the same visual language and behavior.

## User Stories

1. As an Admin, I want primary and supporting actions to look distinct, so that I can identify the most important action quickly.
2. As an Employee, I want buttons and icon actions to be easy to tap on a phone, so that I can complete attendance and request workflows without precision tapping.
3. As a user, I want hover and pressed feedback to be predictable, so that every interactive element feels responsive.
4. As a keyboard user, I want a clearly visible focus indicator, so that I can identify the current control.
5. As a user with reduced-motion preferences, I want nonessential motion minimized, so that the interface remains comfortable to use.
6. As a user, I want disabled controls to look disabled and not react to hover, so that unavailable actions are not misleading.
7. As a user, I want form fields to have consistent labels, descriptions, placeholders, focus, invalid, and disabled states, so that I can understand and correct input.
8. As a user, I want dropdown panels and menu items to have consistent surfaces and selection feedback, so that navigation and option selection remain clear in both themes.
9. As a user, I want checkboxes and other selection controls to expose clear checked, unchecked, focus, and disabled states, so that their state is understandable without relying on color alone.
10. As a user, I want dialogs to open and close consistently and return focus to their trigger, so that modal workflows remain accessible.
11. As a user, I want status messages and badges to preserve success, warning, danger, and information meaning, so that feedback is not confused with brand decoration.
12. As an Admin, I want table actions, pagination, filters, and menus to use the same interaction rules, so that dense operational screens remain coherent.
13. As an Employee, I want the same design language in attendance, profile, history, and request screens, so that controls do not change behavior or appearance unexpectedly.
14. As a guest, I want authentication forms and their controls to match the rest of SanMal, so that the experience feels like one application.
15. As a user, I want light and dark appearances to retain readable text, visible control boundaries, and clear interaction states, so that theme choice does not reduce usability.

## Current-State Audit

The following is a source-level audit of the active target branch, based on shared components, the global stylesheet, authenticated/auth layouts, and representative custom components. It is not a claim that every page template has been enumerated: the available GitHub connector does not expose a repository tree/list operation, and a full browser-rendered inventory is not available in this environment.

### Existing foundation to preserve

- resources/css/app.css already defines light/dark semantic surface, text, border, control-border, focus, and status-text tokens.
- x-ui.button wraps flux:button and already maps primary, secondary/outline, and danger variants to SanMal classes.
- x-ui.field, x-ui.input, x-ui.select, x-ui.textarea, and x-ui.checkbox provide shared field composition over Flux.
- Global Flux selectors already standardize field spacing, labels, descriptions, errors, control surface, border, and focus ring in part.
- Notification dropdown, export dropdown, desktop user menu, and sidebar use Flux dropdown/menu primitives.
- Dialogs use both Flux modal and custom x-ui.modal / Alpine interactions.
- Existing tests include rendered Blade component contracts such as UiButtonComponentTest, UiLayoutComponentsTest, and feedback component tests.

### Gaps to address

- Button transition behavior is partial. Primary, secondary, and danger have color transitions, but there is no single interaction contract for icon-only, ghost, subtle, and all direct Flux/native buttons. The agreed subtle lift/press feedback is not yet consistently implemented.
- Shared controls have base surface/border/focus rules, but hover, placeholder, disabled, invalid, read-only, autofill, and loading states need a verified component-level contract.
- Select trigger styling and the dropdown option panel/selected/hover states are not yet documented as one system. Flux vendor styles are imported, but custom local rules should not assume undocumented internal markup.
- Menus and custom dropdowns combine Flux menu items with native buttons/links. Their panel elevation, item hover, active/selected treatment, separators, focus, and motion need consistency.
- Custom popovers and dialogs contain local transition and focus styles; some focus colors are hardcoded instead of using the semantic focus token. Modal keyboard behavior and focus return need verification.
- Sidebar active state is already distinct and must remain stronger than hover. Inactive item/icon hover and transitions need a consistent, non-competing treatment.
- Some standalone controls and preview actions still use native markup or direct Flux components rather than shared wrappers. They need classification: migrate to a shared primitive when the pattern is reusable; otherwise apply the shared contract locally.
- Reduced-motion behavior exists in some custom transitions but is not demonstrated as a global, consistent rule.
- Source inspection alone cannot confirm rendered Flux states, browser-native date picker appearance, focus trapping, or actual contrast of all composed states. Browser and assistive-technology verification remains required.

## Approaches Considered

1. **Global CSS-only overrides.** Fast to apply, but relies too heavily on vendor markup and cannot provide a stable API or consistent accessibility semantics. Rejected as the sole solution.
2. **Rebuild every control outside Flux.** Offers visual control, but duplicates Flux behavior, increases maintenance cost, and risks regressions in keyboard and Livewire interactions. Rejected.
3. **Hybrid semantic tokens + shared SanMal primitives + Flux adapters (selected).** Keeps Flux behavior, strengthens the existing x-ui.* API, and uses CSS only for stable shared presentation contracts. Selected because the repository already follows this architecture and it minimizes duplicated behavior.

## Implementation Decisions

### 1. Architecture and governance

- Flux remains the implementation/behavior provider for supported controls.
- x-ui.* remains the preferred SanMal component API. Do not create a parallel component library.
- Existing component APIs should be extended only when a reusable behavior or semantic state is genuinely missing. Preserve forwarded HTML, Livewire, and Alpine attributes.
- Use CSS custom properties and semantic Tailwind aliases for theme-aware values. Avoid hardcoded theme-specific colors inside new component templates unless the value is a documented brand or status token.
- Do not use transition: all. Transition only properties that change.
- Do not add custom Flux selectors until the rendered DOM and Flux-supported API are inspected on the installed version.
- Preserve the existing Admin/Employee dialect distinction for density, radius, and responsive composition. Shared interaction behavior must not force identical layouts.
- Auth pages use the same shared tokens and component behavior without changing Fortify routes, field names, CSRF, validation, or submission behavior.

### 2. Visual foundation

Use the existing semantic tokens as the source of truth. Extend only where a missing semantic role is demonstrated.

- Primary action: SanMal blue in Light; warm amber in Dark. Light hover uses the existing darker blue; Dark hover uses the existing darker amber.
- Secondary action: neutral surface and border. Hover uses the secondary/elevated surface, with readable text; do not use amber as a generic secondary hover.
- Ghost/icon action: neutral foreground by default; subtle neutral hover surface. Amber is reserved for intentional brand emphasis/selected state in Dark, not every icon.
- Destructive action: semantic danger treatment in both themes; never substitute the brand accent.
- Focus: use the active theme's --sanmal-focus token, with a clearly visible outline/ring and offset. Do not hardcode a light-only focus color in shared controls.
- Surfaces: controls use the existing primary/inset surface roles; dropdown/popover panels use an elevated floating surface and shadow; modal panels use card surface and shadow, not the dropdown elevated fill.
- Text: use primary, secondary, and muted tokens. Status text uses the corresponding *-text token; raw semantic fill colors are not small text colors.
- Keep existing status semantics and role-specific badge appearance.

### 3. Button and icon-button contract

Variants:
- Primary: one dominant action per context (save, create, apply, final confirmation).
- Secondary/outline: supporting actions (back, reset, filter, export, detail).
- Ghost: low-emphasis or repeated row/card actions.
- Danger: destructive action, retaining the existing confirmation workflow where required.

States:
- Default: stable variant surface, border, and readable foreground.
- Hover: subtle color/surface change; primary may rise by 1 px. Do not rely on hover to communicate action meaning.
- Focus-visible: 2 px semantic focus outline/ring with offset; visible on both themes.
- Active/pressed: return to baseline position (no hover lift); provide a slightly stronger surface/brightness response without layout shift.
- Disabled: no hover/lift; not-allowed cursor where applicable; visibly subdued without making the label impossible to read.
- Loading: preserve button dimensions, prevent duplicate activation through existing behavior, and show the existing loading affordance where supported. Do not invent new async behavior.

Icon-only buttons require an accessible name, a stable square hit area, and a visible focus state. Mobile targets should aim for at least 44 × 44 CSS px. Compact desktop controls may be smaller when context permits; do not shrink touch controls solely for density.

### 4. Form-control contract

Applies to input, select, textarea, checkbox, radio/toggle controls if present, date/time controls, and file controls.

- Keep visible labels; placeholders supplement labels and never replace them.
- Helper text and validation errors use the secondary/muted and danger-text semantic tokens.
- Default controls have readable foreground, a visible control boundary, and the appropriate inset/primary surface.
- Hover may strengthen the border or surface subtly; it must not look like focus.
- Focus-visible uses the semantic focus token and offset; keyboard focus must not be suppressed.
- Invalid controls use danger border/text and a programmatic error association (for example, aria-invalid and aria-describedby) through the supported Flux/component API.
- Disabled and read-only states are visually distinct from editable controls and do not receive hover affordances.
- Placeholder contrast must remain readable but subordinate to entered values.
- Checked/selected states must be conveyed by the control indicator and accessible state, not color alone.
- Native date/time popup UI remains browser/platform-controlled; standardize the field itself without claiming control over browser-owned popup rendering.
- Preserve input names, values, validation rules, Livewire bindings, and submitted form contracts.

### 5. Dropdown, menu, popover, and tooltip contract

- Dropdown/menu panels use a floating surface, visible border, appropriate shadow, consistent radius, and a sensible stacking context.
- Menu items have consistent padding, readable text, icon alignment, and a neutral hover/focus surface.
- Selected/current items have a persistent selected treatment distinct from transient hover. Use semantic selected state (e.g. aria-current, aria-selected, or Flux's supported state), not hover alone.
- Destructive menu items use danger semantics without recoloring the entire panel.
- Separators are subtle and do not become heavy dividers.
- Panels close using their established Flux/Alpine behavior; Escape and outside-click behavior must be verified where expected.
- Keyboard operation and focus movement follow the underlying Flux component's supported contract. Do not replace a semantic menu with clickable generic divs.
- Tooltips must not be the only way to discover an action label and must remain usable with keyboard focus.

### 6. Modal and dialog contract

- Use the existing Flux modal or shared x-ui.modal for the matching interaction; avoid creating a third modal abstraction.
- Backdrop, panel surface, border, radius, and elevation must be consistent across themes.
- Enter/exit motion is brief and respects reduced-motion settings.
- Dialogs expose a meaningful accessible name, move focus into the dialog on open, keep keyboard focus within the modal while open, close with Escape when the workflow permits, and return focus to the trigger on close.
- Explicit confirmation and destructive workflow semantics remain unchanged.
- A visual restyle must not change form submission, validation, authorization, or Livewire lifecycle.

### 7. Navigation, tables, and feedback

- Sidebar active state remains stronger than hover; hover changes should be subtle and must not overwrite active foreground/background.
- Inactive navigation icons and labels share a neutral hover surface; selected state uses the established accent treatment.
- Pagination current page remains persistently distinguishable; hover/focus must not obscure it. Disabled navigation controls do not animate.
- Table row hover is subtle and does not change status colors or reduce text contrast. Row actions use shared button variants.
- Badges, callouts, toast, inline errors, empty states, and loading states preserve success/warning/danger/info meaning and use the same text/surface hierarchy in both themes.
- Do not use animation as the only indicator of a state change.

### 8. Motion specification

| Element | Trigger | Feedback | Duration | Easing |
|---|---|---|---:|---|
| Primary/secondary/ghost button | Hover | Color/border/shadow change; primary may translate Y -1 px | 150 ms | ease-out |
| Button | Press | Return to baseline; subtle pressed feedback | 100–150 ms | ease-in |
| Icon button | Hover/focus | Neutral surface and foreground change | 150 ms | ease-out |
| Sidebar item | Hover/active | Surface and icon/text transition; active state remains stable | 150–180 ms | ease-out |
| Dropdown/menu | Open/close | Short opacity and small translate/scale transition | 150–180 ms | ease-out in / ease-in out |
| Modal | Open/close | Backdrop fade and restrained panel opacity/translate | 200 ms | ease-out in / ease-in out |
| Theme change | Appearance change | Surface/text transition without animating layout geometry | 200–250 ms | ease-in-out |
| Tooltip | Show/hide | Short opacity transition | 120–150 ms | ease-out |

- Respect prefers-reduced-motion: reduce: remove nonessential transforms and reduce transition duration to near-zero.
- Avoid long, elastic, bouncing, or attention-seeking effects in operational workflows.
- Avoid animating layout-affecting dimensions or causing content shift.

## Testing Decisions

Tests should verify user-visible behavior and accessibility contracts at the highest practical seam. Prefer rendered component/page behavior over assertions about internal class names or CSS source strings.

1. Extend existing Blade component feature tests for button variants, attribute forwarding, disabled semantics, accessible names, and shared form wrappers.
2. Add/extend tests for form control labels, descriptions, validation error rendering, invalid/disabled state forwarding, and preserved name/Livewire attributes.
3. Test representative dropdown/menu and modal entry points at the rendered-page seam, including trigger accessibility attributes and existing open/close behavior where testable.
4. Test shared shell behavior in both Admin and Employee layouts and the guest Auth layout; verify that role-specific responsive composition is not changed.
5. Add CSS/build regression coverage only for stable public contracts. Do not make raw source selector strings the sole proof of visual behavior.
6. Run the repository's CI workflow for formatting, build, configured static analysis, and feature tests. Report known baseline failures separately; do not attribute them to this change without evidence.
7. Perform browser visual QA in Light and Dark at the documented viewport checkpoints (360–390, 414–430, 768, 1024, and 1280–1440 px). Inspect mouse hover, keyboard focus, pressed, disabled, validation error, dropdown, modal, and reduced-motion behavior.
8. Perform keyboard-only and screen-reader spot checks for icon buttons, menus, form errors, and dialogs. Automated feature tests do not replace assistive-technology checks.

Prior art in the repository includes rendered Blade component tests for buttons, layout primitives, and feedback components, plus global theme regression tests. Extend those seams before creating a new test abstraction.

## Out of Scope

- Any change to attendance capture, camera, GPS, watermark, upload, clock-in/out, overtime, leave, or request business logic.
- Any change to routes, authorization, Fortify authentication contracts, validation rules, database schema, API payloads, or Livewire domain state.
- Replacing Flux UI or creating a parallel component library.
- Rebuilding every page layout or forcing Admin and Employee into identical responsive structures.
- Changing brand identity or introducing a new color palette without separate approval.
- Changing browser-owned native date/time picker popups.
- A full redesign of page information architecture, data density, or content hierarchy.
- Claiming browser or assistive-technology verification when those tools/devices have not actually been used.

## Further Notes

- This is a project-sized design because it affects shared foundations and components across three application areas. The implementation plan should sequence shared primitives before page-level cleanup.
- The audit is representative, not exhaustive, due the available GitHub connector's lack of repository tree listing and browser runtime. Implementation should continue the inventory through targeted repository searches and rendered-page checks.
- The existing dark-mode standardization work and its PR remain separate context. Do not merge or close PRs as part of this specification task.
- Builder review was performed as a self-review because no independent subagent execution surface is available. The main risks identified are undocumented Flux DOM assumptions, inconsistent native/Flux usage, and the gap between source-level tests and browser-rendered behavior.
- No application code is changed by this design document. Implementation must wait until this design is explicitly approved. After approval, create a sequenced implementation plan before touching product code.


## Approved Follow-up Design — Links, Decorative Icons, and Active Navigation

Date: 2026-11-09  
Approval: User approved the soft-active navigation direction and requested this scope be recorded in PR #32 before implementation.

### Intent

Improve link discoverability and reduce unnecessary brand-blue repetition in decorative section icons and active navigation. Keep the existing SanMal identity and shared Flux + `x-ui.*` architecture; this is a focused visual-system refinement, not a sidebar or page-layout redesign.

### Decisions

1. **Links**
   - Introduce semantic link and link-hover tokens with distinct Light and Dark values.
   - Text links must be visually distinguishable from surrounding body text without depending on hover alone.
   - Hover adds a stronger visual cue (including underline where appropriate); keyboard focus remains visible using `--sanmal-focus`.
   - Do not recolor button-like links, sidebar items, menu items, or full-card navigation surfaces as ordinary text links.
   - Preserve existing semantic/status colors and external-link behavior.

2. **Decorative heading/section icons**
   - Decorative icons used to introduce general sections (including Admin and Employee dashboard section headers) use a neutral icon token and a theme-aware neutral container surface.
   - Define Light and Dark values through semantic CSS variables; Blade does not branch on theme.
   - Status icons (success, warning, danger, info), action icons, primary-button icons, and active-navigation icons retain their semantic/interaction colors.

3. **Active sidebar navigation — soft-active direction**
   - Remove the yellow vertical left border from active sidebar items.
   - Light Mode: soft-blue active background with brand-blue icon and label.
   - Dark Mode: elevated navy active background with a readable light-blue icon and label.
   - Retain semibold active label, clear active-vs-hover distinction, keyboard focus visibility, and the current route semantics.
   - Apply to Admin and Employee navigation in expanded and collapsed sidebar states.
   - Inactive navigation remains neutral; hover uses a subtle theme-aware surface.

### Approaches

- Solid brand background without the yellow line: preserves a strong active state but remains visually heavy.
- **Soft active (selected):** lighter active surface with theme-aware blue icon/label; selected for clearer hierarchy and less visual weight.
- Color-only active: minimal but weaker at-a-glance route recognition; not selected.

### Non-goals and constraints

- No route, permission, navigation-structure, or business-logic changes.
- No change to semantic status colors, primary button treatment, or unrelated icon roles.
- No redesign of mobile header, sidebar geometry, or page information architecture.
- Use existing runtime CSS variables as canonical token ownership; do not add a second token system.
- Preserve accessibility: visible focus, sufficient text/icon contrast, active state not communicated by color alone (keep `aria-current`/Flux current semantics), and reduced-motion behavior.

### Verification

- Add focused regression tests for link tokens and exclusion boundaries, neutral icon token usage on representative Admin/Employee dashboard section icons, and active sidebar treatment (no left border; Light/Dark tokens; current state remains semantic).
- Run focused tests, Pint when PHP changes, and `npm run build`.
- Inspect Light and Dark states, expanded and collapsed sidebar, and narrow/desktop layouts in a real browser when available. If browser verification is unavailable, state that limitation rather than claiming visual QA.

## Approved Follow-up Design — Consistent Informational Dashboard Icons

Date: 2026-11-09  
Approval: User approved applying the neutral informational-icon rule consistently across both Admin and Employee dashboards while preserving semantic status and action colors.

### Intent

Remove unnecessary brand-blue repetition from informational dashboard icons so both role dashboards share one clear visual rule. Both dashboards are rendered by `resources/views/pages/dashboard.blade.php`; this is a focused class/token migration, not a layout redesign.

### Decisions

1. Informational/decorative icons use `text-sanmal-icon-neutral`; icon containers use `bg-sanmal-icon-surface` where a dedicated surface is appropriate.
2. Status icons retain semantic foreground colors. The Admin queue's `exclamation-triangle` for “Catatan perlu ditinjau” uses the existing `text-sanmal-warning-text` token.
3. Action icons retain the color of their button/control, including the Employee dashboard's attendance shortcut and quick-access button icons.
4. Existing neutral Employee section-heading icons remain unchanged.
5. Chevron/navigation affordances retain their existing muted/navigation styling.

### Scope and constraints

- Modify only the shared dashboard Blade view and its focused regression test.
- Do not change icon names, sizes, wrapper dimensions, spacing, layout, navigation, business logic, or behavior.
- Reuse existing theme-aware tokens; do not introduce new colors or CSS tokens.
- Preserve Light and Dark theme behavior.

### Approaches

- Recolor every dashboard icon neutral: rejected because it erases status and action semantics.
- **Role-based icon treatment (selected):** neutral for informational decoration, semantic for status, interaction-colored for actions. This matches the existing design-system distinction and avoids over-coloring.
- Add a new icon component abstraction: rejected as unnecessary for this small, view-local class consistency change.

### Verification

- Add a regression test that checks the Admin queue/activity and Employee activity icons use the neutral foreground/surface tokens, the review warning retains its warning token, and the attendance action remains brand/interaction colored.
- Run the focused test through PR GitHub Actions and inspect the resulting RED then GREEN evidence.
- Run build, Pint if Blade formatting is affected, targeted tests, and inspect the full CI result.
- Browser visual QA is not claimed unless a browser runtime is available.
