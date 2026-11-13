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
| Date | `x-ui.date-picker` + `resources/js/components/date-picker.js` | `single` and `range`; one visible field for ranges, date-only hidden values and Livewire synchronization |
| Week navigation | Existing Employee Week Date Strip | Remains separate from datepicker |
| Theme | Flux Appearance in the shared head/shell + semantic CSS tokens | Flux owns preference and root appearance state; application tokens own visual roles |
| Feedback | Existing session/Flux feedback owners | Persistent inline errors distinct from transient toast |
| Dialog/overlay | Existing canonical `x-ui` / Flux owners | Focus, Escape, dismissal, stacking, restoration |
| Tables/lists | Native/Flux/Livewire owners by workflow | Semantics, responsive strategy, pagination and states |
| Domain compositions | Existing `x-admin`, `x-employee`, `x-attendance`, `x-dashboard`, `x-auth` owners | Reuse generic primitives without erasing domain meaning |

This is a direction map, not authorization to create a new primitive for every row. Audit current ownership and reuse or deepen the best maintained owner. When multiple owners overlap, document the migration and deprecation path before removing one.


## Component ownership and API boundaries

Flux is the underlying component implementation. The SanMal-facing API is the existing x-ui component family; domain families compose those primitives without forking their generic behavior.

| Capability | Canonical owner | Boundary |
|---|---|---|
| Action/link button | x-ui.button over flux:button | Use href for navigation and button semantics for actions. Preserve forwarded wire, Alpine, ARIA, data, native and class attributes. |
| Field shell and common controls | x-ui.field, x-ui.input, x-ui.select, x-ui.textarea, x-ui.checkbox | The field shell owns label, description and error presentation; the control owns its native value/binding. Specialized controls without a SanMal wrapper may use Flux/native controls with explicit label/error association. |
| Date-only input | x-ui.date-picker + resources/js/components/date-picker.js | Single/range; one visible field for ranges, two hidden Y-m-d endpoint values, paired Livewire models, Indonesian locale and date-only parsing. |
| Generic status | x-ui.badge | Domain enums/adapters own domain label and tone mapping. Attendance and overtime token mappings are recorded in [Domain Status Tokens](DOMAIN-STATUS-TOKENS.md); approval and operational state remain separate. |
| Surface | x-ui.card | Use anchor semantics when the card itself navigates; otherwise use a non-interactive surface. |
| Page composition | x-ui.page, x-ui.page-header, x-ui.section | Page owns outer width/gutters/vertical rhythm; sections own their internal composition. |
| Empty collection | x-ui.empty-state | Use table-row mode only inside a table body; Admin adapter remains compatibility-only. |
| Persistent session/error feedback | x-ui.flash-message | Reads session status and validation errors; does not replace inline field errors or transient toast. |
| Inline contextual feedback | flux:callout | Keep near the relevant content/action. |
| Transient notification | Shell-level flux:toast.group and flux:toast | Use for brief acknowledgements; do not put critical recovery instructions only in a toast. |
| Alpine-local dialog | x-ui.modal | Caller owns the Alpine model; component owns dialog presentation, dismissal and focus behavior. |
| Livewire named dialog | flux:modal | Use when named modal events and Livewire/server interaction own its state. |
| Generic image dialog | x-ui.photo-preview | Attendance photo-preview remains a domain adapter for retake/download context. |
| Generic filter panel | x-ui.filter-toggle + x-ui.filter-panel | Modal remains the default; an explicit responsive presentation provides one form DOM, mobile modal semantics, and desktop inline disclosure. Trigger does not own state; caller owns the Alpine model and filter submission/bindings. |
| Adaptive Admin filter | x-admin.filter-panel | One Admin form/slot DOM adapts by viewport: mobile uses an accessible modal overlay; tablet/desktop use an inline collapsible card. Owns the responsive presentation, trigger, dialog semantics, focus containment/restoration, Escape/backdrop dismissal, and breakpoint transition. Page/domain owners retain fields, values, validation, and filter behavior. |
| Admin status quick filters | Non-collapsible x-admin.filter-panel card or inline section | Compact URL-navigation pills stay visible at every viewport; never hide them behind the mobile modal or a collapsed disclosure. |
| Domain filters | x-admin.attendance-filters and other domain-specific owners | Own domain field composition and preserve Livewire/URL contracts. |
| Notification preview | x-ui.notification-dropdown | User-scoped data and read mutation remain server-owned; this is not the generic navigation dropdown. |
| Tables and record lists | Native semantic table, Flux table, or domain list/card | Choose from data semantics; there is no universal x-ui.table. Laravel/Livewire owns pagination mechanics. |
| Navigation | App/Auth layouts, x-ui.sidebar-section, x-desktop-user-menu | Role-aware navigation and shell state remain in the shell; navigation uses anchors. |
| Loading | Livewire wire:loading/wire:target; existing submitGuard for adopted traditional forms | Scope loading to the action and prevent duplicate mutations. Do not invent a global loader owner without repeated use and tests. |

### Button intent and emphasis

Intent and emphasis are separate design concepts, but T1 does not expand the current x-ui.button public API. Keep to the existing source-backed variants and visual classes:

- primary: main safe brand action;
- outline: neutral outlined secondary action;
- danger: destructive action;
- ghost: low-emphasis utility/action;
- secondary: legacy class-mapping value recognized by the wrapper; do not introduce it as a new preferred variant without confirming Flux behavior and adding a contract test.

The wrapper forwards its variant to Flux. Do not assume a new semantic color or emphasis combination exists merely because Flux supports a color/variant prop. Any new SanMal button variant must define intent, emphasis, contrast in Light/Dark, disabled/busy/focus states, and a focused component test before adoption. Explicit color passthrough is an exception, not a way to encode domain status.

### Deliberate overlay distinctions

- Use x-ui.modal when the dialog's visibility is an Alpine-local model (including the x-ui.filter-panel).
- Use flux:modal when a named Flux modal is opened/closed through Flux/Livewire modal events or its Livewire interaction contract.
- Use x-ui.photo-preview for the generic image-dialog behavior. Domain wrappers may provide context-specific actions but must not reimplement the dialog.
- Use x-ui.notification-dropdown for the notification preview's user-scoped list/read flow; do not replace it with a menu dropdown based only on visual similarity.
- A custom overlay is allowed only for a genuinely different interaction with a documented owner and focus/dismissal contract. Never mix two state owners for one overlay.

### Employee mobile shell and dock — clarified 2026-11-13

- Actual Employee accounts keep the Employee mobile shell: the compact top utility header and the floating five-destination bottom dock. The dock is the primary quick-navigation surface; it must not be replaced by the Admin drawer pattern.
- The shared body, mobile header wrapper/header, and authenticated `flux:main` must retain `w-full min-w-0` so Employee pages cannot collapse to intrinsic child width.
- The dock spans the available viewport width with a centered `max-w-sm` surface and a five-column grid: Beranda, Riwayat, Absensi, Pengajuan, Profil. The central Absensi action stays centered and non-shrinking; other destinations receive equal columns without forcing a minimum width that overflows narrow devices.
- Keep the bottom safe-area inset and body bottom-padding compensation so the dock does not cover the final page content. Preserve keyboard focus, readable labels, and touch targets.
- Admin/Superadmin role rules remain as defined in the Admin mobile header section below.

### Admin mobile header hide/reveal — owner-approved 2026-11-13

- Admin routes retain the existing Flux sidebar as the single navigation source; the mobile hamburger opens that drawer. Do not add an Admin bottom-navigation duplicate.
- Employee accounts retain the existing Employee mobile dock on Employee routes. Admin/Superadmin accounts always retain the Admin mobile shell (fixed hamburger header + Flux sidebar drawer), including authorized personal/Employee-dialect routes such as `/absensi` and `/dashboard-saya`; these pages may keep the Employee visual dialect for their domain styling, but must not render the Employee bottom dock or its bottom-padding compensation. Shell/navigation selection follows the authenticated role, while page visual dialect may remain route-aware.
- On mobile Admin routes, the compact top header is fixed above the page with a reserved layout spacer so hiding it does not shift content.
- Hide the header after downward movement accumulates at least 8px. Reveal after upward movement accumulates at least 18px and remains stable for 220ms. Scrolling back to the top (24px threshold) reveals it immediately.
- The scroll listener is passive and scoped to the header component. Alpine lifecycle cleanup removes global listeners and pending timers.
- The header is revealed on desktop breakpoint and when focus enters its controls. When hidden, it is inert and aria-hidden so invisible controls cannot receive focus.
- The drawer remains owned by Flux. Header hide/reveal does not toggle or dismiss the drawer; drawer behavior remains governed by Flux.
- Header movement uses a 200ms transform transition and respects reduced-motion. These timing values are implementation defaults and may be tuned only with browser evidence; changes must update the relevant tests and this contract.

### Form and control variants

- Use x-ui wrappers for standard text, select, textarea and checkbox fields.
- A native/Flux specialized control is allowed when the wrapper does not exist or would obscure its semantics (for example radio, switch, OTP, date/time or file controls). The page/domain owner must still provide an accessible label, description, error association and the original backend binding.
- Keep native browser validation UI out of the product flow; use the app's inline validation contract.
- Do not create screen-local wrappers for a one-off field. If the same specialized control recurs, first evaluate extending x-ui.field or an existing owner.

### Table, filter, and loading decisions

- Use native HTML tables for read-oriented tabular data when native semantics are sufficient; Flux table is allowed where its component interaction is useful. Do not create a generic table abstraction without evidence that several workflows share the same stable API.
- Use a card/article/list when each record is an independent entity summary. Preserve every important value and action on narrow screens; do not use a card merely to hide a dense comparison table.
- **Employee Pusat Permohonan (`leave-requests.index`):** keep the route and filter/export workflow controller-owned. The responsive result collection is a nested Livewire component; mobile (<768px) uses request cards, tablet (768–1023px) uses compact records, and desktop (>=1024px) uses `flux:table` with Livewire sorting for reference, submission date, period, and approval status. Sorting state is allow-listed and URL-synchronized; sorting resets pagination. Filters remain the existing GET form and are passed as locked component input. The component re-reads employee-scoped records on every Livewire request; it must never accept an employee identifier from the browser. Pagination uses the shared Livewire pagination view, not Flux's table summary strip.
- Generic and Admin filters share compatible interaction patterns but retain distinct owners. `x-ui.filter-panel` defaults to its existing modal presentation and accepts the explicit `presentation="responsive"` variant when a workflow needs it: one slot/form DOM, mobile modal overlay with dialog semantics, focus trap/restoration, Escape/backdrop dismissal and scroll lock; tablet/desktop inline card with one persistent title and chevron disclosure inside the card surface. The chevron `aria-controls` targets the collapsible fields region; the shared heading/disclosure remain visible while the filter fields collapse. `x-admin.filter-panel` remains the Admin adapter/reference. The page owns filter values and URL/query behavior.
- Status quick filters that navigate to a filtered URL remain semantic anchors and reuse x-ui.button through its href API. Preserve query parameters other than pagination, mark only the active destination with aria-current=page, and keep domain-specific status labels/indicators in the page or domain adapter.
- Livewire loading indicators and disabled states must name the relevant wire:target. Traditional form submitGuard is only for the existing adopted forms; do not apply both guards to the same submission without a demonstrated reason.

### Responsive filter and overflow contract — owner-approved 2026-11-12

- **Desktop and tablet (>=768 CSS px):** \`x-admin.filter-panel\` presents the single form inline in a collapsible Admin card. The panel initializes open by default; field grids and action placement adapt to available width.
- **Mobile (<768 CSS px):** the same \`x-admin.filter-panel\` slot/form becomes a modal-style overlay opened by a compact horizontal Filter button placed directly in the page flow, outside the desktop card surface. Show the active-filter count beside the button. The overlay uses dialog semantics, focus containment/restoration, Escape/backdrop dismissal, and internal scrolling.
- Compact status quick-filter pills on correction, leave, and overtime pages remain visible inline at all widths. Use a non-collapsible card or inline section; they are navigation controls, not long filter forms.
- **Approved page exception — Employee Pusat Permohonan:** the index replaces its duplicate status quick-filter pills with read-only status summary metrics. The existing status field remains available in the single responsive filter form; the summary metrics do not navigate or mutate filters. This exception applies only to `leave-requests.index`; Admin, overtime, and correction status quick filters remain governed by the rule above.
- The viewport changes only the presentation. Field definitions, values, options, validation, applied-filter state, query-string/URL behavior, Livewire bindings, and apply/reset semantics remain the same. Do not implement separate filter logic for mobile and desktop.
- Keep `x-admin.filter-panel` (Admin adapter) distinct from `x-ui.filter-panel` (shared generic owner with modal default and opt-in responsive presentation). Keep `x-ui.modal` Alpine state ownership distinct from Livewire-owned `flux:modal`. Do not duplicate the slot or field DOM across breakpoints.
- The page/document root, page container, filter panel, form, and modal must remain free of horizontal overflow.
- Horizontal scrolling is permitted only within the smallest component that genuinely needs it (for example, a wide data table). The scroll region must contain the overflow; it must not widen the page or create document-level horizontal scrolling.
- A table may retain readable minimum column widths and scroll locally. Do not compress dense data columns until values/actions become unreadable or inaccessible merely to avoid local table scrolling.
- At tablet widths, adapt filter grids and action placement to available space. Do not force a fixed desktop column count when it causes clipping or overflow.


### Exception and review policy

A screen-local implementation is acceptable only when the behavior is genuinely unique to that workflow and no existing owner can represent it without distorting semantics. Record the domain reason next to the implementation or in the page adoption record.

Before adding or materially changing a reusable capability, reviewers must verify:
1. The canonical owner and sibling usage were inspected.
2. The component preserves caller attributes and bindings on the actual interactive element.
3. Semantic HTML, keyboard/touch behavior, accessible name, focus and disabled/busy states are correct.
4. Light/Dark, responsive, reduced-motion, loading, empty and error states are covered where applicable.
5. Existing domain/route/validation/URL/timezone behavior is unchanged.
6. The owner map, this contract, and focused tests are updated together when ownership or behavior changes.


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
- Public Blade owner: \`<x-ui.date-picker>\`. Single mode uses \`name\` and \`value\`; range mode requires distinct \`name\` and \`end-name\` plus \`value\` and \`end-value\`. The visible Flux input has no backend name; hidden inputs retain the original submitted endpoint names.
- Livewire callers pass both \`start-model\` and \`end-model\` in range mode. The hidden endpoint inputs use \`wire:model.live\`; the Alpine adapter watches external model changes and updates Flatpickr without re-emitting input events. The visible input remains morphable so Livewire directives and disabled/error attributes continue to work.
- Display is Indonesian locale with \`j F Y\`; range endpoints are separated by \`sampai\`. Backend serialization is always \`Y-m-d\`. Parse and format date-only values using local calendar fields, never \`new Date('YYYY-MM-DD')\` or UTC conversion.
- Optional \`min-date\` and \`max-date\` are date-only strings. No global maximum/future-date restriction is introduced; the workflow owner supplies constraints.
- The picker uses a readonly visible text input, Flatpickr keyboard interaction, Escape/selection focus restoration, explicit clear action, viewport-aware positioning, semantic disabled/required/invalid states, and a dialog relationship exposed through aria-haspopup, aria-expanded, aria-controls, and an Indonesian accessible calendar label.
- Empty ranges remain empty. A start-only value is restored as the selected start; an end-only value is restored as an end boundary and selecting an earlier start completes that range. Selecting a date later than an end-only boundary starts a new range and clears the old end rather than creating a reversed range. Malformed, out-of-bounds, and reversed old values are preserved rather than silently reordered and are exposed as invalid. Clear removes both endpoints. Both endpoint validation errors remain associated with the same field group.
- The specialized \`x-attendance.calendar\` and Employee Week Date Strip remain separate domain calendar/navigation behavior; do not migrate them into the generic date-field component.


### Theme

- Flux Appearance owns theme preference, persistence, and the root appearance state; application code must not create a parallel theme store.
- `@fluxAppearance` must run in the shared document head before application styles and scripts so the persisted appearance is resolved as early as possible.
- Initial paint must use the intended theme; no visible flash of the opposite theme.
- Theme switching is atomic for semantic foreground, surface, and border colors. Shared controls and buttons must not animate those color properties independently from the page, which creates a staggered light/dark flash.
- Keep transitions for non-theme interaction feedback where useful (for example, focus elevation); do not globally disable all transitions as a workaround.
- Respect `prefers-reduced-motion` and avoid layout shifts.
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
- Admin Attendance uses draft filter state with deferred `wire:model` bindings. Editing dates, selects, or search must not send a request or change result data; one explicit **Terapkan Filter** submission validates and commits the full filter set, updates URL-backed applied dates, invalidates dependent results/aggregates, and resets both paginators. Reset restores applied and draft values together.
- Sort, selection, and bulk action scope must be clear.
- Scroll ownership is explicit; internal table scrolling must not clip forms or the page shell.
- Navigation active/focus states are consistent while preserving role-specific navigation.

## Component-first completion and responsive composition

**Owner decision (2026-11-12):** T6–T8 use component-first, cross-route completion followed by workflow-specific page refinement. This rule is mandatory for every reusable component or repeated UI pattern selected during the work.

### Shared component completion

- Before editing a component, inventory every active consumer across Admin, shared authenticated, Employee, and Auth routes in the 40-route adoption matrix.
- Finish the canonical owner and all its route consumers in one component slice. Do not leave a shared component inconsistent on another route because that route belongs to a later workflow task.
- Standardize supported sizing, spacing, typography, line-height, icon alignment, width constraints, content wrapping, and slot/composition behavior across all consumers.
- Inspect both sides of the layout relationship: component internals and the parent grid/flex container. Fix min-width, flex shrink/grow, grid columns, alignment, wrapping, gaps, and overflow at the correct owner.
- Verify responsive behavior at 360px, 768px, and 1280px, including long labels/content, wide values, narrow containers, touch targets, keyboard focus, Light/Dark, and reduced motion where applicable.
- Keep role-specific composition where justified by the task, but do not allow role differences to become accidental sizing or interaction drift.
- A shared component is complete only when every consumer is updated or has an explicitly owner-approved domain exception with a verification plan.

### Page composition completion

After shared component dependencies are complete, finish the page-specific composition for every route in the current workflow:

- Container width, centering, gutters, and vertical rhythm.
- Section hierarchy, grouping, density, and reading order.
- Grid/flex structure, column distribution, alignment, wrapping, and responsive stacking.
- Card/table/list representation, filter grouping, and primary/secondary action placement.
- Long content, validation messages, empty/loading/error states, overflow, and 200% zoom on critical workflows.

A route is visually refined only when its page composition and all shared component dependencies are complete. The matrix records this separately from source adoption and local verification. T9 is a final regression/acceptance gate, not a place to defer known layout defects; any defect found there returns to its T6–T8 component slice or page workflow.

### Completion and exception record

For each component slice, record the canonical owner, all route consumers, changes to sizing/responsive/grid/flex behavior, tests, and visual evidence. For each route, record the user goal, current friction, page-composition changes, preserved data/actions, responsive checks, and tested commit. An exception must state the route, domain reason, owner approval, and verification plan; it must not hide unfinished polish.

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


### Admin access to Employee personal pages — clarified 2026-11-13

- Admin/Superadmin users with an associated Employee profile can use authorized personal workflows such as attendance. Their sidebar continues to expose the personal links alongside grouped administration navigation.
- On mobile, authenticated Admin/Superadmin role takes precedence for shell navigation: keep the Admin hamburger header and Flux sidebar drawer; do not show the Employee floating bottom dock or reserve its bottom padding.
- The route may still select the Employee visual dialect for domain styling. Do not conflate visual dialect with navigation shell selection.
- Actual Employee accounts retain the existing Employee dock and Employee shell unchanged.
- The authenticated main surface must explicitly remain `w-full min-w-0 flex-1` so page content can use the available mobile viewport rather than shrink to intrinsic content width.
