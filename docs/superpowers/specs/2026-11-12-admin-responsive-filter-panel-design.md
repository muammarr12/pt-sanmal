# Admin Responsive Filter Panel — Design

**Date:** 2026-11-12  
**Status:** Approved by owner on 2026-11-12  
**Program:** T6 — Admin workflow and page-composition refinement  
**Repository:** `leonsmith128/pt-sanmal`  
**Workspace branch:** `feature/ui-foundation-standardization`

## Intent

Standardize Admin filter forms so they are comfortable to use and behave consistently across mobile, tablet, and desktop. The form must remain one source of truth: do not duplicate controls or maintain separate filter state for different viewports.

The first priority is the Admin Kehadiran filter, which contains the densest field set. The same responsive pattern must then be adopted by every Admin filter-form consumer so a shared component change does not leave other routes inconsistent.

## Owner decision

The owner approved **Approach B: one responsive form structure without duplicated fields**, with `x-admin.filter-panel` as the Admin composition owner. The generic `x-ui.filter-panel` remains available for workflows that are modal-only; the two owners must not be merged.

## Approaches

1. **Two separate responsive forms (rejected):** render a desktop form and a mobile form, sharing only partial markup. This duplicates controls in the DOM and risks duplicate IDs, duplicated Livewire bindings, divergent validation, and accidental double submission.
2. **One adaptive Admin panel (selected):** render the form/slot once inside `x-admin.filter-panel`. The component changes its presentation and interaction by viewport while retaining the same field DOM, form, state, and actions. This best preserves the approved one-source-of-truth requirement.
3. **Keep page-specific patterns (rejected):** leave some pages modal-only, some inline, and some static. This would retain inconsistent behavior and field density across Admin routes.

## Responsive behavior

- **Mobile: below 768 CSS px.** Show a compact Filter button and active-filter count directly in the page flow, outside any card surface. The trigger is a short horizontal rectangle; it must not be wrapped by the desktop Admin card. Activating it opens the Admin filter as a modal-style overlay. The overlay has an accessible dialog name, focus containment, Escape dismissal, backdrop dismissal where safe, a close action, and focus restoration. The panel content can scroll internally without expanding the document width or page scroll.
- **Tablet and desktop: 768 CSS px and above.** Show the filter as an inline collapsible Admin card with a compact square chevron control. Keep the mobile trigger hidden. Keep the existing desktop/tablet disclosure behavior and initialize the panel open so previously visible filter forms do not become hidden on first load.
- When crossing the 768px breakpoint, switch presentation without duplicating or remounting the form controls. Do not leave a mobile modal overlay active after switching to tablet/desktop.
- The responsive behavior is an Admin adapter responsibility. `x-admin.filter-panel` owns this distinct adaptive interaction and may compose `x-ui.button`, `x-ui.filter-toggle`, and `x-ui.card`. On mobile it must provide the dialog semantics, focus containment/restoration, Escape/backdrop dismissal, and scroll locking required by the approved UX contract, using the already-installed Alpine focus behavior (`x-trap`) rather than introducing a new dependency. This Admin-specific adaptive interaction does not replace or merge the generic modal-only `x-ui.filter-panel` and does not change the existing Alpine-local `x-ui.modal` contract.
- Compact status quick-filter pill groups are navigation controls, not long filter forms. Keep them inline on all viewports; do not move them into the mobile modal as part of this task.

## Form sizing and composition

- Use the normal/base control size for Admin filter fields; avoid the undersized `sm` field treatment where it makes labels or values difficult to scan.
- On mobile, keep the Filter trigger visually compact (approximately 36px high, horizontal padding) and the desktop chevron control compact (approximately 32px square). Show a concise active-filter count beside the mobile trigger, including zero active filters where a count summary is supplied.
- Use full-width, `min-w-0` controls and responsive grids. At 360–390px, fields stack in one column; at 768px and 1024px, use the available two/three-column space without clipping; at 1280px, dense forms may use up to four columns where the field content supports it.
- Increase field-grid spacing to a consistent 16px rhythm (`gap-4`, with separate row/column gaps only when needed). Keep panel padding consistent at approximately 16px on mobile and 20px on wider viewports.
- Inline desktop/tablet panels use the page's available content width and remain bounded by the existing `x-ui.page` container. The mobile overlay uses a responsive width with a maximum width appropriate for a multi-field form (up to the existing 3xl modal width), while preserving safe viewport gutters and internal vertical scrolling.
- Do not force a shared column count on every form. Page/domain composition may choose fewer columns when labels or field values need more room.

## Scope

Apply the responsive Admin filter-form pattern to these active routes:

- `/admin/kehadiran` — first implementation and highest-density field layout.
- `/admin/rekap-harian`.
- `/admin/audit-log` — preserve its existing date range, GET query keys, and filter behavior; only adapt responsive presentation and field sizing/spacing.
- `/admin/clients`.
- `/admin/projects`.
- `/admin/pegawai` — migrate its modal-only filter form to the responsive Admin owner, preserving the GET query contract.

Audit the current source before implementation and reconcile this list with the active page matrix. Do not include unrelated one-off form pages.

Keep the compact status-pills on `/admin/koreksi-absensi`, `/admin/permohonan`, and `/admin/lembur` visible inline on every viewport. They are navigation controls, not long forms: use a non-collapsible card/panel presentation if a surface is needed, and do not hide them behind the mobile modal or a collapsed disclosure. Their filter semantics and navigation URLs remain unchanged.

## Goals and non-goals

**Goals**
- One field/form DOM and one source of truth across viewports.
- Consistent field sizing, panel width, spacing, and responsive grid behavior.
- Accessible mobile dialog behavior and desktop/tablet disclosure behavior.
- No horizontal overflow at document, page, panel, form, or modal level.
- Complete all consumers of the selected Admin filter pattern in the same component slice.

**Non-goals**
- No changes to query logic, filter names, URL/query-string behavior, validation, sorting, pagination, export, Livewire public properties/actions/events, or business rules.
- No new generic filter library, modal library, or replacement for the existing generic modal owner. The only overlay behavior added is the documented Admin-specific adaptive mode owned by `x-admin.filter-panel`.
- No redesign of the completed Audit Log workflow; only the approved responsive presentation and sizing treatment.
- No changes to compact status-pill navigation filters.
- No merge, rebase, PR retargeting, or branch/worktree creation.

## Protected contracts

Preserve every existing form method/action, field name, submitted value, validation key, GET/Livewire binding, draft-versus-applied behavior, filter count/summary, and Apply/Reset semantics. Preserve the existing modal-only owner for other workflows and the existing distinct ownership of Alpine-local `x-ui.modal` versus Livewire-owned `flux:modal`.

## Acceptance and verification

- One rendered instance of every filter field/control per route; no duplicate IDs or duplicate Livewire bindings.
- Mobile (360px, 390px): trigger opens a usable dialog, focus is contained/restored, Escape and backdrop behavior work, form scrolls internally, and the page has no horizontal overflow.
- Tablet (768px, 1024px) and desktop (1280px): inline collapsible panel is usable, grid adapts to available width, and fields/actions do not clip or overflow.
- Test immediately around the 768px breakpoint to ensure the presentation switches cleanly.
- Verify Light and Dark themes, long labels/values, keyboard navigation, disabled/busy/error states, and reduced motion.
- Run focused component and affected workflow tests, Blade compilation/render checks, Pint, and the relevant broader suite where a local runtime is available. Record exact commands, output, and tested SHA. Browser QA must be recorded separately from markup/unit tests.
- Update `docs/ui/UX-CONTRACT.md`, `docs/ui/COMPONENT-OWNERSHIP.md`, `docs/ui/PAGE-ADOPTION-MATRIX.md`, and `docs/ui/UI-FOUNDATION-QA.md` in the same implementation slice to match the final owner/API and evidence.

## Current repository note

At design review time, PR #41 is open and draft, targeting `feature/ui-redesign`. GitHub reports its merge state as `dirty`; this task must not merge or rebase the branch. Continue only on the existing workspace branch and leave PR integration decisions to the owner.
