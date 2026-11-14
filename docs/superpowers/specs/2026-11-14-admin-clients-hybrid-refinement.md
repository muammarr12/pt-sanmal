# Admin Clients — Hybrid Visual Refinement

**Route:** `/admin/clients`  
**Base:** `main`  
**Working branch:** `feature/admin-clients-hybrid-refinement`  
**Scope:** visual/layout refinement of the existing Client and internal Office index.  
**Status:** design direction approved; source refinement and focused test assertions committed; runtime verification pending.

## Product intent

Help Admin users quickly distinguish independently managed internal Offices from Client-owned records, scan location identity/status, and reach Client details without losing access to complete data or existing actions.

This is a product/admin surface, not a marketing page. Preserve SanMal's restrained operational visual language: Plus Jakarta Sans for interface text, IBM Plex Sans tabular numerals, semantic theme tokens, rounded elevated card surfaces, and deliberate information density. Do not introduce new palette values, typefaces, dependencies, or global design tokens.

## Design thesis

Use two clearly named operational registers—**Office Internal SanMal** and **Daftar Client**—with compact section headers and count/action alignment. The distinctive element is the contrast between the Office directory (location-first, with address and operational metadata) and Client directory (identity-first, with contact and Site/Project counts). Keep the surrounding chrome quiet.

## Layout direction

### Page header and search

- Retain `x-ui.page`, `x-admin.page-header`, `x-admin.filter-panel`, and the current responsive filter contract.
- Desktop: page title/description on the left; Office jump link and primary Tambah Client action on the right.
- Mobile: preserve the stacked header and full-width primary Tambah Client action; Office remains a compact secondary jump link.
- Keep the single GET search form and existing `q` parameter. Do not add a second mobile form or client-side filtering.

### Office directory

- Keep a native semantic table at `md` and above, inside its own horizontal overflow region.
- Use a fixed table layout with intentional column proportions so a long address cannot resize every other column. The address remains the flexible column; name, timezone, attendance count, status, and action receive predictable widths.
- Keep complete address text in the DOM and preserve the existing Google Maps link. Constrain the visible address block to a compact line count so long addresses do not create oversized desktop rows; do not truncate the underlying value or change its destination.
- Align attendance values as tabular numerals; keep timezone readable and status/action compact.
- On mobile, retain one article card per Office. Keep name/status and Edit in the first row, address/map link in the content area, and timezone plus attendance count as quiet metadata. Do not turn the entire card into a link.

### Client directory

- Keep a native semantic table at `md` and above with fixed, intentional columns for identity, contact, Site, Project, and actions.
- Keep Client name as the identity anchor, code as secondary technical identity, and address as tertiary context. Preserve complete content and existing Detail/Edit destinations.
- Keep Site and Project counts visually scannable with tabular numerals; retain active/inactive Site breakdown.
- On mobile, retain one article card per Client. Keep name/code and Edit in the header, contact/address in a compact metadata group, Site/Project counts in a two-column inset summary, and Detail Client as the single full-width primary card action.
- Preserve the current distinction between a persistent Client identity and the status of its Sites; do not add a Client status badge.

## Responsive behavior

- Baseline review widths: 360px, 768px, and 1280px; include 390px and 1024px as useful transition checks.
- Below 768px: card representation; no page-level horizontal overflow.
- At and above 768px: table representation; horizontal overflow, if needed, belongs only to the table wrapper.
- Keep primary and frequent mobile touch actions at approximately 44px; compact desktop page actions to a 36px minimum height so the header and section toolbars do not dominate the content.
- Long Indonesian addresses, long Client/Office names, empty addresses, zero counts, and high counts must remain readable.
- Preserve natural document scrolling; do not add fixed viewport heights or nested page scrollers.

## Theme, states, and accessibility

- Use existing SanMal semantic tokens and canonical components only.
- Preserve Light/Dark semantic hierarchy, focus-visible treatment, reduced-motion behavior, and status text (status must not be communicated by color alone).
- Keep semantic `section`, `article`, `table`, `th scope`, native anchors, and buttons.
- Retain visible and accessible Edit/Detail labels; do not replace them with icon-only controls.
- Preserve the existing empty/no-results states and their create/reset actions.
- Do not add animation beyond existing shared interaction feedback.

## Protected behavior (no changes)

- GET search parameter: `q`.
- Client pagination: `page`; Office pagination: `office_page`.
- Both paginators retain query strings and remain independent. Render each navigation landmark only when its own paginator `hasPages()`; a single-page Office directory must not suppress a multi-page Client directory, or vice versa.
- Office records remain independent of Client ownership.
- Client Site active/inactive aggregates and Project counts remain server-derived.
- Google Maps URL/coordinate fallback remains owned by `x-admin.location-map-link`.
- Existing create/edit/detail routes, authorization, validation, query scopes, sorting, page sizes, and redirect behavior remain unchanged.
- No controller, model, migration, route, service, or business-rule changes are in scope.

## Implementation plan

1. Add focused markup assertions for the fixed table strategy, responsive Office/Client summaries, preserved labels/actions, and full address/map links.
2. Refine only `resources/views/pages/admin/clients/index.blade.php`; reuse current shared components and semantic tokens. Guard the Office and Client `links()` calls independently with `hasPages()`, and use responsive 44px mobile / 36px desktop minimum heights for page-level action buttons.
3. Run focused Client/Location feature tests, Blade syntax/lint checks, and the repository's required formatter/build checks where an execution environment is available.
4. Inspect the final diff for accidental query/route/controller changes.
5. Verify in a real browser at 360/390/768/1024/1280px in Light and Dark, including long content, empty states, keyboard focus, and local table overflow.

## Out of scope

- Client detail/create/edit redesign.
- Office/Location create/edit redesign.
- New shared components or global tokens.
- Search behavior, pagination mechanics, sorting, or server-side query changes.
- Any change to Site/Project/Office domain ownership or status rules.
