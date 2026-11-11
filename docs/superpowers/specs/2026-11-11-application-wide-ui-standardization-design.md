# SanMal Application-wide UI/UX Standardization — Design

**Date:** 2026-11-12  
**Repository:** `leonsmith128/pt-sanmal`  
**Working branch:** `feature/ui-foundation-standardization`  
**PR target:** `feature/ui-redesign`  
**Execution policy:** `feature/ui-foundation-standardization` is the workspace branch for integration into `feature/ui-redesign` through umbrella PR #41; no extra branch or worktree.  
**Status:** Current approved design authority for the UI Redesign program (2026-11-11).

This is the current design-decision authority. The only active implementation plan is `docs/superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md`.

## Intent

Complete the transition from a partially standardized UI foundation to a coherent, accessible, responsive, and behaviorally consistent SanMal application across every active Admin, Employee, shared authenticated, Auth, and system page. A component or repeated pattern is finished only when every active route consumer is consistent; each route is finished only when its page-specific layout and responsive composition are also complete.

The work addresses three observed classes of drift:
1. Date inputs are not consistently using the existing Flatpickr capability; date-range filters may consume two visible fields where one range field is more usable.
2. Some components flicker or briefly render inconsistent colors when switching Light/Dark theme.
3. Existing semantic color tokens are not yet applied consistently; hardcoded or legacy color values remain in shared and page-level UI.

The wider goal is to ensure that already-standardized components are actually adopted across all active pages, and that each page uses a clear information hierarchy suited to its operational purpose.

## User and product outcomes

- Admin users can move between operational pages without relearning controls, filters, feedback, or status presentation.
- Employees can use attendance, history, and request workflows comfortably on mobile and desktop.
- Users see a stable Light/Dark theme without flashes of incorrect colors.
- Date-only fields use one product-owned calendar experience with consistent Indonesian locale and formatting.
- Period filters can use one visible range field while preserving backend compatibility.
- Shared components have canonical ownership, predictable states, and regression coverage.
- Every active route-backed UI page is accounted for and verified, with explicit exceptions only when justified.

## Goals

- Audit all current shared components, direct Flux/native usages, page-local patterns, theme initialization, color literals, and date inputs.
- Establish and maintain canonical visual and interaction contracts in `DESIGN.md`, `docs/ui/UX-CONTRACT.md`, and component ownership documentation.
- Provide one shared Flatpickr-backed datepicker with `single` and `range` modes.
- Migrate every app-owned date-only input to that datepicker.
- Use one visible field for semantically related date ranges while retaining existing backend values, names, validation, URL state, and date-only/timezone semantics.
- Diagnose and fix the root cause of Light/Dark flicker.
- Apply semantic tokens consistently to shared components and all active pages.
- Improve page information hierarchy when audit evidence shows unclear priority, duplicated information, poor grouping, or workflow friction.
- Migrate all active pages in reviewable workflow batches.
- Use component-first global slices: when a shared component is selected, inventory and finish every consumer across all 40 active route entries before declaring the component done.
- Finish each workflow's route-specific layout, sizing, spacing, grid/flex structure, hierarchy, and responsive composition as part of that workflow batch; do not defer known layout defects to final QA.
- Maintain an evidence-based QA record tied to commits.

## Non-goals

- Rewriting business logic, domain policies, authorization, database schema, or service behavior.
- Changing validation rules or backend request/response contracts merely for UI convenience.
- Replacing Flux or adding a competing component library without an explicit, evidence-based approval.
- Making Admin, Employee, and Auth pages visually identical.
- Replacing the Employee Week Date Strip with Flatpickr.
- Changing camera, GPS, geofencing, attendance evidence, or timezone rules as part of visual standardization.
- Declaring local tests or browser QA passed without execution evidence from the owner's environment.
- Introducing a new feature branch or worktree.

## Approved product/design decisions

1. **Migration approach:** foundation-first, then component-first global completion across every route consumer, followed by route-family composition refinement in T6–T8. No big-bang rewrite.
2. **Branch policy:** all work remains on `feature/ui-foundation-standardization`; PR targets `feature/ui-redesign`.
3. **Page hierarchy:** page hierarchy and content grouping may be improved when audit identifies a real UX problem. Preserve all required information and protected domain behavior.
4. **Date ownership:** all app-owned date-only inputs use a single shared Flatpickr-backed datepicker.
5. **Datepicker modes:** canonical component supports `single` and `range`.
6. **Range presentation:** a semantic date range uses one visible input, while existing backend start/end values and names remain intact.
7. **Independent dates:** unrelated date attributes remain separate single-mode fields.
8. **Date semantics:** date-time/time/month/week controls are inventoried separately; no silent conversion of their data semantics.
9. **Calendar separation:** Employee Week Date Strip remains a separate component.
10. **Theme:** fix root cause of flicker; do not blanket-disable transitions.
11. **Colors:** semantic tokens are the default; raw colors require documented brand or data-visualization intent.
12. **Compatibility:** preserve route names, authorization, validation keys, URL/query state, backend payloads, and domain behavior unless separately approved.
13. **Domain status token strategy:** use Approach B — every status has a domain-specific token identity while aliasing the shared semantic palette; namespaces are Attendance, Overtime Operational, and Overtime Approval.
14. **Attendance lateness:** no `late` / `telat` status or lateness metric is part of the V1 web scope. Do not add an enum case, persisted value, token, badge, calculation, or UI treatment for lateness in this standardization.

## Approaches considered

### A. Page-by-page redesign

Complete one route at a time, including its local component instances, before moving to the next route. Rejected as the primary strategy because shared components remain inconsistent across other consumers and the same component can be revisited repeatedly.

### B. Component-first global completion, then workflow refinement — selected

Select a shared component or repeated pattern, inventory every consumer across all 40 active routes, and finish its canonical owner, sizing, spacing, grid/flex integration, and responsive behavior at every usage in one component slice. Then complete page-specific composition for each route family in T6 (Admin), T7 (Employee/shared), and T8 (Auth/system). This best prevents repeated fixes: a shared component is not declared done while any consumer remains visually inconsistent, and a route is not declared refined while its page layout remains unfinished.

### C. Big-bang redesign

Rewrite all pages and components in one large pass. Rejected because it creates a large regression surface, makes review difficult, and risks coupling visual changes to business behavior.

**Execution rule:** T6–T8 workflow boundaries do not limit the scope of a shared component slice. If a component selected in an Admin page is also used by Employee or Auth routes, all of those consumers are completed in the same component slice. Route-specific page composition remains owned by the route-family task. T9 is a final regression/visual gate, not a backlog for unfinished layout work.

## Design and interaction contracts

The maintained visual contract is `DESIGN.md`. The maintained behavior contract is `docs/ui/UX-CONTRACT.md`. Existing ownership and adoption records remain authoritative for actual implementation usage:
- `docs/ui/COMPONENT-OWNERSHIP.md`
- `docs/ui/PAGE-ADOPTION-MATRIX.md`
- `docs/ui/UI-FOUNDATION-QA.md`

Existing canonical owners should be extended before creating new ones. The ownership audit must resolve overlap among Flux, `x-ui.*`, `x-admin.*`, `x-employee.*`, `x-attendance.*`, `x-dashboard.*`, and Auth components. Do not treat every direct Flux usage as a defect; record the correct owner and reason.

### Datepicker contract

- One canonical public component and one JavaScript lifecycle/adapter owner.
- `single` and `range` modes.
- One visible input for range selection.
- Existing backend values and names are maintained through an adapter/hidden binding strategy appropriate to the actual Livewire/Blade caller.
- Centralized locale, display/serialization format, clear behavior, min/max constraints, and accessibility copy.
- Safe initialization/destruction/reinitialization across Livewire morphs and navigation.
- No duplicate Flatpickr instances or stale event listeners.
- Preserve existing date query state, defaults, validation, and timezone semantics.
- Explicit handling of empty/partial ranges and invalid values.
- Keyboard operation, Escape dismissal, focus restoration, popup collision, mobile viewport, reduced motion, and Light/Dark styling.
- Future-date behavior remains governed by the owning workflow; no global max-date rule is introduced.

The exact public prop signature and Livewire binding implementation are finalized after the field inventory, not guessed in advance.

### Theme and semantic color contract

- Trace initial theme resolution, persisted preference, root class/attribute mutation, CSS token inheritance, Alpine/Livewire re-render, and component-specific transition behavior.
- Distinguish initial flash, transition flicker, and component reinitialization.
- Define one source of truth for semantic token values and component consumption.
- Map every hardcoded color by semantic role before replacing it.
- Verify contrast in Light and Dark for text, icons, borders, focus rings, status indicators, controls, overlays, and calendar states.
- Keep reduced-motion behavior and intentional transitions.

#### Domain status token contract (approved)

Use [Domain Status Tokens](../../ui/DOMAIN-STATUS-TOKENS.md) as the detailed source registry for current mappings, canonical token names, semantic tones, ownership, and migration locations. The following decisions are normative for implementation:

- Every Attendance, Overtime Operational, and Overtime Approval status has a distinct domain token identity. Two tokens may intentionally alias the same shared semantic tone; do not mint a unique raw color per status.
- The shared semantic palette in `resources/css/app.css` remains the only color-value source. Domain aliases must be theme-aware in Light and Dark. Blade views must not contain status-specific hex values or duplicated palette mapping expressions.
- Domain enums own stable persisted values and labels. A domain presentation adapter owns enum-to-token/tone mapping. `x-ui.badge` remains generic and renders a supplied semantic tone; it must not import or branch on business enums.
- Keep operational overtime state and overtime approval state as independent dimensions. Existing pages that show both continue to show both; an approval decision must not imply an operational lifecycle state.
- Attendance V1 statuses are exactly those represented by the current `DailyAttendanceStatus` enum: `present`, `incomplete`, `permission`, `sick`, `leave`, `absent`, `needs_review`, and `no_record`. No lateness status, calculation, metric, or UI token is in scope for V1 web. `incomplete` must not be reinterpreted as late.
- Preserve calendar adapter semantics: compact marker keys such as `review`, `none`, and `overtime` are presentation keys, not new persisted Attendance statuses. Preserve the existing future-date, permission/leave/sick, and approved-scheduled-overtime marker rules.
- Preserve correction options and all existing workflow/state transition rules. This is a presentation-token migration only.
- Canonical semantic recommendations: present/completed/approved → success; incomplete/sick/pending/scheduled/awaiting-photo/needs-review → warning; permission/leave/in-progress → info; absent/rejected → danger; no-record/cancelled → neutral. Any departure requires a documented domain rationale and owner approval.
- Add focused mapping tests for every enum case and calendar adapter key; verify accessible labels for dot-only markers and Light/Dark contrast before marking adoption complete.

### Page hierarchy and composition contract

For each page with an information-architecture or layout finding, record the user goal, current hierarchy/composition, observed friction, proposed ordering/grouping, sizing and responsive changes, preserved actions/data, and test evidence. A page may retain a unique composition or density when that better serves its task. Complete the entire route-family composition when that workflow is in scope; do not leave known grid/flex, sizing, overflow, or responsive defects for T9.

For every shared component selected during that work, inventory all route consumers and complete them globally before closing the component slice. A component-level exception must identify the route, domain reason, owner approval, and verification plan.

### Responsive filter and overflow contract — owner-approved 2026-11-12

- Desktop and tablet use the inline, collapsible Admin filter panel (\`x-admin.filter-panel\`). Tablet follows the desktop interaction pattern; its field grid and controls must adapt to the available width rather than forcing desktop column counts.
- Mobile uses the modal filter pattern (\`x-ui.filter-toggle\` + \`x-ui.filter-panel\`) to keep long filter forms out of the page's vertical flow and reduce excessive scrolling.
- The responsive presentation may change, but filter meaning and behavior must not: field definitions, selected values, validation, available options, applied-filter state, query/URL or Livewire bindings, and apply/reset semantics remain consistent. Do not fork business/filter logic by viewport.
- \`x-admin.filter-panel\` and \`x-ui.filter-panel\` remain distinct owners. Preserve the Alpine-local \`x-ui.modal\` contract and the separate Livewire-owned \`flux:modal\` contract; do not consolidate them merely for visual consistency.
- Page root, page container, filter panel, form, and modal must not introduce horizontal overflow. Horizontal scrolling is allowed only inside a component that genuinely requires it, such as a wide data table; contain it within that component's own scroll region so the document/page itself remains horizontally stable.
- Tables may preserve readable column widths and use a locally scrollable wrapper. Do not force dense comparison tables into narrow viewports by shrinking columns until content becomes unusable, and do not let the table's overflow widen the page.
- Determine responsive transitions from the existing project breakpoint conventions and verify around the actual transition boundary; do not infer that a single tablet screenshot proves the intermediate widths.


## Constraints and protected contracts

- Stack: Laravel 13, Livewire 4, Flux 2, Tailwind CSS 4, Alpine, Flatpickr 4.6.13.
- PHP requirement in Composer is `^8.3`; Node is for development/build only.
- Production deployment target remains DomaiNesia Nimbus One via prebuilt ZIP/cPanel. Production must not require Node.js/npm/Vite/SSH/Git/Composer execution.
- Keep the existing Week Strip and attendance calendar contract.
- Preserve date-only values without timezone shifts.
- Do not introduce dependencies without explicit approval.
- Keep all work on the existing working branch.

## Success criteria

1. Every active app-owned date-only input is inventoried and migrated to the shared datepicker.
2. Semantic date-range filters use one visible field and preserve their backend contracts.
3. Independent dates remain semantically independent.
4. Date-time/time/month/week inputs have an explicit documented decision.
5. Light/Dark switching has no visible wrong-theme flash or component flicker in supported QA.
6. Shared components and pages use semantic tokens without unexplained hardcoded colors.
7. Attendance and overtime status presentation follows the domain token registry, with distinct Attendance/Overtime Operational/Overtime Approval token identities and separate overtime dimensions.
8. V1 web does not introduce lateness status, calculation, metric, or UI token.
9. All active page routes are inventoried and use applicable canonical shared owners.
10. Page hierarchy improvements are documented and preserve required domain behavior.
11. Every active page reaches `locally verified` or an explicitly approved, evidenced exception.
12. Tests, build, browser checks, and manual QA have actual evidence tied to a commit.
13. Docs and ownership/adoption matrices match the final implementation.
14. No unapproved backend, authorization, validation, route, or data behavior changes are introduced.
15. No shared component slice is complete while any active route consumer remains inconsistent in sizing, spacing, alignment, or responsive behavior.
16. Every active route has a completed page-specific composition (or approved documented exception) in addition to source-level component adoption.
