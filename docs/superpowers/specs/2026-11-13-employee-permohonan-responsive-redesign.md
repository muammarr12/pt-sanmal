# Pusat Permohonan — Responsive Redesign Design Spec

**Status:** Draft for review  
**Date:** 2026-11-13  
**Target:** `main` — `leonsmith128/pt-sanmal`  
**Route:** `leave-requests.index` (Employee / Pusat Permohonan)  
**Out of scope:** `leave-requests.create` / `/permohonan/buat`

## 1. Objective

Redesign the Employee Pusat Permohonan index to closely follow the user-approved responsive mockup. The page should feel like one coherent product surface across desktop, tablet, and mobile—not a desktop table merely squeezed into smaller widths.

The mockup is the visual target for composition, hierarchy, density, and responsive behavior. Existing SanMal design tokens, shared component ownership, accessibility, and real application data remain authoritative.

## 2. Design direction

Use the approved **hybrid adaptive layout**:

- Desktop: full table with compact summary metrics and a clear filter toolbar.
- Tablet: compact record list; do not force the wide desktop table.
- Mobile: stacked record cards, with a denser variant on wider phones.
- Keep the visual language restrained: SanMal semantic tokens, white/card surfaces in Light, slate surfaces in Dark, soft elevation, consistent rounded corners, Plus Jakarta Sans, and tabular numeric styling.

Do not reproduce mockup sample data, fake names, dates, or counts. All visible record content must come from the current page data.

## 3. Responsive behavior

| Viewport | Presentation | Requirements |
|---|---|---|
| 320–639px | Compact mobile cards | One column; title and primary CTA stack; compact status summary; filter trigger; one record card per row; no page-level horizontal overflow. |
| 640–767px | Dense mobile cards | Same card semantics with tighter vertical density; summary metrics may form a compact two-column/tight strip; preserve readable tap targets. |
| 768–1023px | Tablet compact list | No wide table; each row is a horizontal, keyboard-accessible record summary with date/type/period, status, and disclosure/navigation affordance where supported. |
| 1024–1279px | Adaptive table | Semantic table with reduced secondary detail and deliberate column sizing; no forced 68rem minimum width. |
| 1280px+ | Full desktop table | Full information hierarchy and actions, matching the desktop mockup; fit within the page container without unintended horizontal scroll. |

Validate at 320, 360, 640, 768, 1024, 1280, and 1536 CSS px, plus 200% zoom and long Indonesian content.

## 4. Page composition

### Header

- Keep the page title **Permohonan** and a concise description.
- Keep one prominent primary action **Ajukan Permohonan**, linking to the existing create route. This is an index-page action only; do not modify the create page.
- Remove the current extra header actions for direct correction creation and overtime navigation from this page composition. Their workflows remain accessible through their own navigation/routes and records in this unified list.
- Ensure the CTA wraps or fills available width at narrow breakpoints without clipping.

### Summary metrics

- Add a compact summary strip modeled on the mockup: total, menunggu, disetujui, and ditolak.
- Counts must be derived from the complete filtered result set, not the current 30-row paginator slice and never from hardcoded sample values.
- Keep approval status separate from operational overtime state. The summary uses approval status only.
- If the source data cannot reliably provide a metric, omit that metric rather than inventing or approximating it.
- Metrics are informational, not separate business actions. Status filtering remains available through the filter controls.

### Filters and export

- Remove the separate always-visible status-pills row; it duplicates the status field and is absent from the approved composition.
- Use one responsive filter panel and one form DOM. Preserve the existing query parameter names and semantics: `q`, `type`, `status`, `from`, `to`.
- Desktop/tablet (>=768px): inline collapsible filter card, initialized open by default; panel appears before export controls in the page flow.
- Mobile (<768px): compact Filter trigger with active-filter count; open the existing accessible modal presentation. Do not duplicate filter forms.
- Keep export available as a secondary action, visually subordinate to the primary CTA and aligned with the filter controls. Preserve its confirmation, options, current-filter behavior, and 10,000-row warning.
- Keep the date filter explanation that it filters the request period, not submission date.
- Search, select, date range, apply, and reset behavior must remain intact.

### Record content

Keep the existing domain fields and distinctions:

- Reference number and request type.
- Submitted date/time.
- Request period (start/end).
- Summary/reason.
- Approval status.
- Reviewer, decision timestamp, and decision note when present.
- Overtime operational status as a distinct secondary indicator, never conflated with approval status.
- Cancellation action only when the normalized row says it is cancelable and provides a cancel route.

Do not drop decision details or operational state just to make the mockup sparse. Reorganize them by viewport: secondary details can move into a lower card section or compact supporting line, but remain available and readable.

### Desktop table

- Retain semantic table markup and the existing sort links/keys.
- Use a deliberate column hierarchy inspired by the mockup: request/date, period or duration, status, decision/reviewer, submitted time, and actions.
- Keep all existing supported sort fields and URL query preservation.
- Remove the fixed `min-w-[68rem]` constraint; size columns responsively and wrap long summaries where appropriate.
- Keep the table region keyboard reachable if internal scrolling is still necessary, but do not make horizontal scrolling the default at supported desktop widths.

### Tablet compact list

- Create a dedicated tablet composition between 768px and 1023px.
- Present each request as a compact horizontal list item with clear date/type/period hierarchy, status badge, and a trailing affordance.
- Include decision note/reviewer and overtime operational state in a secondary line or expandable detail only if the interaction remains accessible and does not hide essential actions.
- Preserve cancellation for eligible rows.
- Do not make a record appear clickable unless it has a real destination/action.

### Mobile cards

- Keep cards as independent record summaries.
- Use a compact icon/type/date header, prominent status badge, period and summary, then reviewer/decision detail and eligible cancellation action.
- At 320px, allow long reference numbers, reasons, and notes to wrap safely; use `min-w-0`, `break-words`, and intentional flex shrink behavior.
- Avoid horizontal carousels and page-level overflow.

### Pagination and collection states

- Preserve the existing paginator and query string.
- Style pagination to match the mockup's compact footer while retaining accessible labels and all navigation behavior.
- Empty state must distinguish no records from no matching results when filters are active.
- Preserve flash feedback and validation/error feedback.
- Ensure empty state, long text, and pagination do not create layout jumps.

## 5. Visual system and interaction

- Use existing x-ui and Flux components where they are the canonical owner; do not create one-off component dialects.
- Use SanMal semantic tokens for all surfaces, borders, text, status, and controls. No new hardcoded palette values.
- Status must always have readable text; color is supplementary.
- Keep Light and Dark theme hierarchy equivalent.
- Interactive targets should be comfortable for touch (aim around 44px for primary controls).
- Preserve keyboard focus visibility, semantic landmarks, labels, aria state, and reduced-motion behavior.
- Avoid decorative charts/sparklines: no time-series data is currently supplied for them.

## 6. Data and business invariants

The redesign must not change authorization, workflow rules, model writes, approval semantics, or cancellation eligibility.

Preserve:
- Employee scoping and active-account guard.
- Existing normalized cross-workflow list for leave, overtime, and attendance corrections.
- Existing filter validation and period-overlap semantics.
- Existing sort keys and direction behavior.
- Pagination size (30) and URL query preservation.
- Export options, filters, confirmation, and row cap.
- Existing cancel routes, HTTP method, CSRF, confirmation, and server-side eligibility checks.
- Separate approval status vs overtime operational status.
- Existing route names and page title/layout integration.

A view-data addition for status summary counts is allowed only as a read-only aggregate over the already normalized, fully filtered rows before pagination. It must not trigger additional queries or mutate records. No controller business logic or write behavior should change.

## 7. Scope boundaries

In scope:
- `resources/views/pages/employee/leave-requests/index.blade.php`
- Minimal read-only view data preparation in `LeaveRequestController@index`, only if needed for accurate summary counts.
- Focused feature tests for the index page's responsive structure, real summary counts, filters, sorting, pagination, export preservation, and cancellation visibility/behavior where existing tests cover it.

Out of scope:
- `resources/views/pages/employee/leave-requests/create.blade.php`
- Create/store validation or workflow.
- Admin approval screens or approval rules.
- Other employee pages or global shell redesign.
- New charts, fake data, new route destinations, or a new shared component unless implementation uncovers a genuinely reusable gap and documents it first.

## 8. Acceptance criteria

1. At 320px and 360px, the page has no unintended horizontal overflow and record cards remain readable.
2. At 640–767px, cards become denser without losing important values or actions.
3. At 768–1023px, a compact list is shown and the 68rem table is not rendered as the active presentation.
4. At 1024–1279px, the adaptive table fits the content area without a forced wide minimum.
5. At 1280px+, the full desktop table and summary/filter hierarchy resemble the approved mockup.
6. Summary metrics reflect all currently filtered records, not only the current paginator page.
7. Filter form DOM is not duplicated; desktop/tablet disclosure starts open and mobile uses the accessible modal trigger.
8. Existing filter, sort, pagination, export, and eligible cancellation flows continue to work.
9. Approval status and overtime operational state remain distinct.
10. Light and Dark modes preserve semantic contrast; focus, keyboard, and touch interactions remain usable.
11. No changes are made to the create page or its workflow.
12. Relevant existing tests and new focused tests pass.

## 9. Review note

The approved mockup includes decorative trend lines and example counts. Trend lines are intentionally excluded because the current index data does not provide a time-series source. Summary counts are included only when calculated from the actual complete filtered result set. This keeps the result visually faithful without fabricating operational information.
