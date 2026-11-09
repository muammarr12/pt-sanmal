# Dark Mode Standardization and Sidebar Toggle — Design

Date: 2026-11-09  
Repository: leonsmith128/pt-sanmal  
Target branch: feature/admin-attendance-monitoring

## Intent
Provide one coherent, user-controlled dark appearance across SanMal. Admin and Employee users can switch Light/Dark from the sidebar, with the same control available in the mobile header. Improve readability and consistency without changing workflows, permissions, data, or page layout.

## Goals
- Make semantic theme tokens the source of truth for light/dark surfaces, text, borders, controls, and feedback states.
- Apply intentional dark styling to authenticated Admin and Employee pages, shared UI components, navigation, overlays, and authentication pages.
- Use a dedicated dark sidebar surface and preserve SanMal active-navigation treatment.
- Add accessible Light/Dark toggles to desktop sidebar and mobile header.
- Persist appearance through the existing Flux appearance mechanism (@fluxAppearance / $flux.appearance), not a parallel storage implementation.
- Preserve status meaning, contrast, focus, hover, and disabled states.
- Replace obsolete light-only test assumptions with regression coverage.

## Non-goals
- No System/OS-following option in this iteration; the approved control has two states.
- No redesign of page hierarchy, spacing, navigation, or business workflows.
- No changes to authentication, authorization, attendance, or domain behavior.
- No second theme state store or custom JavaScript persistence layer.

## Approaches considered
1. **Token-first global standardization with Flux appearance (selected).** Extend semantic tokens and shared component styling, audit layouts, and use Flux appearance state. This avoids duplicated state and works with Livewire navigation.
2. **Per-page dark utility classes.** Incremental, but duplicates styling and makes inconsistent or missed pages likely.
3. **Custom Alpine/localStorage manager.** Offers control but duplicates Flux appearance already initialized by @fluxAppearance, creating two sources of truth.

Selected approach: 1. The repository already has class-based dark mode, semantic SanMal tokens, Flux appearance initialization, and shared components.

## Current state and constraints
- resources/css/app.css defines .dark, semantic light/dark tokens, partial legacy aliases, and partial Flux styling; coverage is incomplete.
- resources/views/partials/head.blade.php already includes @fluxAppearance.
- resources/views/layouts/app/sidebar.blade.php has no theme toggle and currently uses the page-dark surface for its dark sidebar instead of the dedicated sidebar token.
- resources/views/components/ui/card.blade.php already supports a dark card surface.
- resources/views/layouts/auth/simple.blade.php uses shared appearance initialization but has no theme control or complete dark surface treatment.
- tests/Feature/ThemeIsLightOnlyTest.php explicitly asserts that dark utilities and toggles are absent. Those assertions are obsolete and must be replaced.
- Confirm the installed Flux API and rendered markup before implementing controls.

## Design decisions
- Appearance has two states: Light and Dark.
- Desktop: place a labeled theme action in the sidebar utility area near the user menu, with sun/moon icon and accessible label describing the destination state.
- Mobile: expose the same action in the mobile header as a compact icon button with an accessible label.
- Toggle $flux.appearance between light and dark. Do not add a custom localStorage key.
- Dark sidebar uses the dedicated sidebar-dark token. Page, card, secondary, inset, and elevated surfaces use their matching semantic tokens.
- Preserve success, warning, danger, and info semantics in both themes; do not neutralize status indicators.
- Shared controls, menus, dropdowns, dialogs/modals, tables, badges, pagination, empty states, and interaction states should use semantic tokens rather than scattered hardcoded dark colors where practical.
- Auth pages support the same persisted appearance. Add a small auth toggle only if it fits without disrupting the existing composition.

## Implementation scope
1. Audit current-branch layouts, shared components, and page views for hardcoded neutral surfaces/text/borders and existing dark coverage.
2. Complete semantic tokens and global compatibility rules without overriding status intent.
3. Standardize shared components and overlays used by Admin and Employee.
4. Update authenticated shell with desktop/mobile toggles, dedicated sidebar dark surface, and correct interaction states.
5. Apply theme to auth surfaces and controls; add a compact auth toggle if appropriate.
6. Replace light-only tests and add regression coverage for appearance initialization, toggle placements, semantic tokens, and representative shared components.
7. Run focused tests, formatting/static analysis, and relevant CI. Desktop/mobile browser visual review remains required before merge.

## Acceptance criteria
- Users can switch Light/Dark from desktop sidebar and mobile header.
- Flux owns appearance state; it remains consistent across Livewire navigation and reload according to Flux persistence behavior.
- Admin, Employee, shared components, overlays, and auth screens have intentional, readable dark styling.
- Sidebar uses its dedicated dark surface and active navigation remains clear.
- Focus, hover, disabled, and status states remain distinguishable in both themes.
- Tests enforce the new behavior, not light-only rendering.
- Application behavior and authorization remain unchanged.
- CI status is reported accurately; visual QA is not claimed without browser evidence.

## Builder review
- Existing test conflict: replace ThemeIsLightOnlyTest's old negative assertions with positive assertions for theme controls and dark support.
- Persistence: use Flux only; do not introduce localStorage or a second state variable.
- Scope guard: standardize shared primitives and layouts first, then fix remaining high-impact hardcoded neutrals in views. Avoid rewriting every template where semantic compatibility aliases safely cover legacy classes.
- Verification limitation: remote GitHub workflows do not provide browser screenshots. Automated tests and CI can run remotely, but desktop/mobile visual QA remains outstanding without browser evidence.
