# SanMal UI/UX Contract

**Status:** Canonical interaction contract for application-wide UI standardization  
**Applies to:** Admin, Employee, shared authenticated, Auth, and system pages  
**Related visual contract:** `/DESIGN.md`

This document defines shared UI behavior. Domain rules remain authoritative in their existing policies, services, Livewire components, validation rules, and route authorization. This contract must not duplicate or silently change business policy.

## Canonical ownership

| Capability | Canonical owner / direction | Required contract |
|---|---|---|
| Page container | `x-ui.page` | Outer width, responsive gutters, page-level vertical rhythm |
| Typography | Global font tokens + numeric utility | Plus Jakarta Sans interface; IBM Plex Sans tabular data |
| Buttons | Existing `x-ui.button` / Flux owner | Intent × emphasis, semantic action, busy/disabled/focus |
| Form fields | Existing `x-ui.*` field wrappers / Flux | Label, description, error, value preservation, focus |
| Date | Shared Flatpickr-backed datepicker | `single` and `range`; one visible field for ranges |
| Week navigation | Existing Employee Week Date Strip | Remains separate from datepicker |
| Theme | Root theme state + semantic CSS tokens | No wrong-theme flash or intermediate inconsistent colors |
| Feedback | Existing session/Flux feedback owners | Persistent inline errors distinct from transient toast |
| Dialog/overlay | Existing canonical `x-ui` / Flux owners | Focus, Escape, dismissal, stacking, restoration |
| Tables/lists | Native/Flux/Livewire owners by workflow | Semantics, responsive strategy, pagination and states |
| Domain compositions | Existing `x-admin`, `x-employee`, `x-attendance`, `x-dashboard`, `x-auth` owners | Reuse generic primitives without erasing domain meaning |

This is a direction map, not authorization to create a new primitive for every row. Audit current ownership and reuse or deepen the best maintained owner. When multiple owners overlap, document the migration and deprecation path before removing one.

## Shared interaction invariants

### Controls and actions

- Actions use semantic buttons; navigation uses anchors.
- Every control has a visible label or accessible name.
- Define default, hover, focus-visible, active, disabled, and busy states.
- Disabled controls do not trigger actions; busy mutations prevent duplicate submission.
- Preserve control geometry while loading.
- Important touch targets should aim for approximately 44px.
- Intent is semantic: brand/primary, neutral, success, warning, info, danger.
- Emphasis is separate: solid, outline, ghost/link.
- Dangerous actions are clearly separated and confirmed according to consequence.

### Forms

- Preserve existing backend names, validation keys, submitted values, and authorization.
- Labels, descriptions, and errors are associated with their fields.
- Errors are textual and actionable; invalid state is not color-only.
- Preserve non-sensitive user input after validation or recoverable failures.
- Prevent duplicate submissions and expose a stable busy state.
- Keep sensitive values masked and do not leak them into URLs, logs, or feedback.
- Changes to business validation or workflow are outside the UI-only scope unless explicitly approved.

### Date and date range

- All app-owned date-only input fields migrate to the canonical Flatpickr-backed component.
- `single` mode is used for one date value.
- `range` mode renders one visible input for a period while retaining existing independent backend values and names (for example, `dateFrom` and `dateTo`).
- Range mode is used for semantically related periods/filters, not for unrelated attributes that happen to be named start/end.
- Existing query-string state, validation, default dates, timezone, and date-only serialization must remain compatible.
- Date-only values must not be shifted by timezone conversion.
- Locale and format are centralized; no page-local Flatpickr initialization.
- The picker must be keyboard operable, Escape-dismissible, focus-restoring, viewport-aware, and stable across Livewire DOM morphs.
- Date-time, time, month, and week controls are inventoried separately and migrated only after their semantics and UX contract are explicit.
- Employee Week Date Strip remains independent and synchronized only through its existing selected-date contract.

### Theme

- Theme preference and initialization have one canonical source of truth.
- Initial paint must use the intended theme; no visible flash of the opposite theme.
- Theme switching must not briefly render wrong text, surface, border, icon, calendar, or overlay colors.
- Respect reduced motion. Do not globally disable all transitions as a workaround.
- Components consume semantic tokens; intentional brand values are documented.

### Feedback and overlays

- Inline validation errors remain near the fields that need correction.
- Session feedback and transient toasts keep distinct purposes.
- Dialogs define accessible title/description, focus placement, keyboard dismissal, background interaction, and focus restoration.
- Destructive or irreversible actions communicate object, scope, and consequence.
- Loading, empty, no-results, error, and success states are explicit and do not cause avoidable layout shifts.

### Tables, filters, and navigation

- Table/list density and responsive representation are chosen for the workflow, not forced into a universal layout.
- Pagination and filter state retain current URL/backend behavior unless separately approved.
- Filter changes must not leave pagination on an invalid empty page.
- Sort, selection, and bulk action scope must be clear.
- Scroll ownership is explicit; internal table scrolling must not clip forms or the page shell.
- Navigation active/focus states are consistent while preserving role-specific navigation.

## Information architecture and hierarchy

A page's hierarchy may be improved when an audit identifies a usability issue. Permitted changes include grouping, ordering, section emphasis, primary/secondary action hierarchy, filter organization, and responsive information density.

Before changing a page, record:
1. User goal and primary task.
2. Current hierarchy and friction observed.
3. Proposed hierarchy and why it improves the task.
4. Data and actions that must remain available.
5. Protected route, authorization, validation, and domain contracts.
6. Targeted tests and browser checks.

A visual reorganization must not silently change domain rules, action outcomes, permissions, data lifecycle, or API/route contracts.

## Required state matrix

For every applicable shared component and migrated workflow, inspect:

| State | Minimum expectation |
|---|---|
| Default | Correct semantic role, label, value, and visual hierarchy |
| Hover | Discoverable enhancement; not required for touch/keyboard |
| Focus | Visible, unobscured keyboard focus |
| Active/selected | Clear and semantically correct state |
| Disabled | Non-interactive and understandable |
| Busy/loading | Duplicate action prevented; stable geometry |
| Success | Clear confirmation appropriate to action |
| Validation error | Associated, textual correction guidance |
| Empty/no results | Explains state and next action where appropriate |
| Permission denied | Does not expose unavailable actions/data |
| Responsive | No clipping, inaccessible overflow, or lost critical action |
| Light/Dark | Same semantic meaning and sufficient contrast |
| Reduced motion | No unnecessary animation or transition |

## Change control

Any change to backend contracts, business policy, validation rules, permissions, route semantics, timezone/date calculations, or data mutation behavior must be called out separately and approved before implementation. When a behavior contract changes, update this document, its owning component, and regression evidence in the same coherent change.
