# Admin Projects Mobile Composition — Design

**Date:** 2026-11-14  
**Status:** Approved by owner in conversation on 2026-11-14  
**Route:** `/admin/projects`  
**Branch:** `feature/admin-project-filter-refinement`

## Intent

Make the Admin Projects index easier to scan on narrow screens by reducing vertical repetition and making project identity, client/site metadata, and actions easier to parse. Preserve SanMal's existing visual identity and canonical components.

## Owner-approved decisions

- Render Client and Lokasi Site as horizontal definition rows: label on the left, value on the right. Use the same row composition for project cards at all widths where cards render.
- Keep the project card as an independent record summary; retain its expandable period/site details and edit navigation.
- Keep the mobile Admin filter trigger at the inline end. Place the active-filter summary before the trigger so Filter is the rightmost control.
- Tighten card spacing and remove the redundant second divider before Edit without hiding or removing information.
- Allow long project names to wrap. Keep status badges intact; when width is insufficient, the badge may wrap to its own right-aligned line.

## Approaches

1. **Screen-local custom metadata markup (rejected):** replace the shared metadata component with hand-authored definition rows. This duplicates semantics and styling.
2. **Reuse x-ui.metadata-item with horizontal composition classes (selected):** keep the canonical definition-list component and compose its existing root/label/value class API into a label/value row. No generic component API or global tokens change.
3. **Two-column metadata grid (rejected):** saves height but does not satisfy the approved label-left/value-right reading order and becomes cramped with long client/site names.

## Scope

- `resources/views/pages/admin/projects/index.blade.php`: project card hierarchy, horizontal metadata, spacing, disclosure and edit action composition.
- `resources/views/components/admin/filter-panel.blade.php`: order mobile active-filter summary before the rightmost Filter trigger.
- `tests/Feature/AdminProjectTest.php` and `tests/Feature/ReportUiComponentsTest.php`: lock markup-level layout and filter trigger order.
- No changes to query behavior, GET field names, filter URL semantics, pagination, authorization, CRUD, attendance records, project lifecycle, or shared design tokens.

## Visual and interaction constraints

- Preserve Light/Dark semantic tokens, Plus Jakarta Sans, existing card elevation, badges, x-ui.button, and x-ui.metadata-item.
- Long names and values must wrap without horizontal overflow; do not truncate project identity or metadata.
- Keep keyboard focus styling on the existing disclosure summary and links.
- Preserve a comfortable mobile touch target for Edit (minimum 44px), even though its visual Flux size remains xs.
- Keep all project period/status detail content available inside the existing native details disclosure.
- Filter panel remains one form DOM with the existing modal/disclosure behavior.

## Verification

- Focused Pest tests: `tests/Feature/AdminProjectTest.php` and `tests/Feature/ReportUiComponentsTest.php`.
- Pint on changed PHP/Blade test/view files.
- Build assets only if CSS/JS changes (not expected).
- Browser visual review at 360px, 390px, 430px, 768px, and 1280px in Light/Dark; verify long labels, long project names, no horizontal overflow, disclosure, filter trigger placement, and bottom-navigation clearance.
- This connector session can read/write GitHub but cannot execute Artisan, Pint, Vite, or browser automation; do not claim those checks passed without runtime evidence.

## Approved follow-up — compact actions and independent card sizing (2026-11-14)

- Mobile Edit action uses a 40px visual height while retaining Flux `xs` typography and compact horizontal padding; desktop remains 24px.
- Project cards in the desktop CSS Grid must size to their own content. Set the grid cross-axis alignment to start and do not force the card surface to `height: 100%`.
- The native `details` disclosure remains the state owner; opening one project must not alter the rendered height of closed sibling cards.
- No change to card content, routes, permissions, or project domain behavior.
