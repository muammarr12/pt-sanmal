# Employee Attendance History Responsive Filter & Pagination Design

**Date:** 2026-11-13  
**Status:** Owner-approved — implementation in progress  
**Branch:** `fix/attendance-camera-location-snapshot`

## Intent

Refine the Employee Attendance History page (`/riwayat-absensi`) as a complete, page-scoped UX pass: align filter controls with the established responsive Admin interaction, correct toolbar order and sizing, quiet pagination, and refine every summary, period, date-group, event, empty-state, and detail card so employees see clear human language instead of implementation-oriented terminology. Preserve all attendance evidence, permissions, and attendance-history behavior.

The page is used by employees to review daily attendance records and evidence. Its primary job is to make the selected period, attendance state, and event evidence easy to scan without making utility controls visually dominant.

## Goals

- Refine all cards and supporting information on this page only: summary cards, list heading, date-group headers, reason/correction/leave notices, event rows, event-detail dialog sections, and empty state. Keep the same underlying data and evidence.
- Replace technical or implementation-oriented copy with concise, employee-facing language. Remove incidental system diagnostics from the primary reading path; retain important audit evidence in the detail view using understandable labels and explanations.
- Establish a consistent copy hierarchy: plain-language label first, useful value second, short explanation only when it changes what the employee should understand or do.
- Add an explicit responsive presentation to `x-ui.filter-panel`: mobile modal overlay; tablet/desktop inline collapsible panel.
- Preserve the current modal presentation as the component default so existing consumers do not change unexpectedly.
- Use the visual language of `x-admin.filter-panel` for the desktop panel: SanMal card surface, rounded-2xl geometry, restrained layered shadow, responsive padding, and compact disclosure affordance.
- Keep one filter form/slot DOM and one Alpine state owner across viewport changes.
- On mobile, show Filter on the left and Export on the right, equal fixed width and height (112px), in a right-aligned toolbar row. Each control sits inside a fixed-width, non-shrinking wrapper so component-internal width defaults cannot overflow the page container. Keep the same Filter → Export order on desktop, aligned to the right; Export returns to intrinsic width.
- Make pagination conditional on there being more than one page and offer a compact, low-emphasis style on this page only.
- Preserve keyboard, touch, focus, Escape, backdrop, scroll-lock, Light/Dark, and reduced-motion behavior.

## Non-goals

- No changes to `AttendanceHistoryController`, queries, grouping, aggregation, default date range, validation, route names, query-string keys, or pagination mechanics/page size.
- No changes to export option generation, export URLs, data scope, or confirmation flow.
- No changes to event details, photos, GPS/map links, authorization, or attendance business rules.
- No changes to the underlying summary, date-group, event, or detail data model; their presentation and copy are explicitly in scope.
- No removal of attendance evidence or audit facts merely to make the UI shorter. Internal implementation identifiers may be omitted from the employee-facing interface when they do not help the employee understand or verify their attendance.
- No page-specific pagination behavior or page-size change. The owner has since approved a separate cross-route compact visual standard for Laravel and Livewire pagination; all consumers retain their existing paging mechanics.
- No change to the existing default modal behavior used by Employee Leave Requests.

## Current implementation and affected consumers

- `resources/views/pages/employee/attendance-history/index.blade.php` currently renders Export before Filter, uses `x-ui.filter-panel` in its modal-only mode, and calls `$dateGroups->links()`.
- `x-ui.filter-panel` currently wraps `x-ui.modal`; its default model is caller-owned (`filterOpen`).
- `x-ui.filter-toggle` is a caller-state trigger and currently opens the model by setting it to true.
- `x-admin.filter-panel` already demonstrates a single slot/form DOM with mobile dialog and desktop inline disclosure at the 768px breakpoint.
- Active `x-ui.filter-panel` consumers are Employee Attendance History and Employee Leave Requests. Only Attendance History opts into the new responsive presentation in this slice; Leave Requests retains the modal default.
- The global Laravel paginator view is `resources/views/vendor/pagination/tailwind.blade.php`; its current controls have prominent full pills and elevation. The shared compact style is now the global default by owner decision; a page may explicitly opt out only when its workflow has a documented need.

## Approaches considered

### A. Extend `x-ui.filter-panel` with an opt-in responsive presentation — selected

Add a named `presentation="responsive"` variant while retaining `presentation="modal"` as the default. Reuse the caller-owned Alpine model and existing `x-ui.filter-toggle`. The responsive branch renders the slot once, behaves as a modal below 768px, and as an inline card/disclosure at or above 768px. Its desktop styling follows the existing Admin panel's surface, radius, spacing, and elevation.

**Trade-off:** the shared component gains a responsive branch, so it needs focused state/accessibility tests. In return, Employee workflows can opt into the same shared capability without changing existing modal consumers.

### B. Use `x-admin.filter-panel` directly on the Employee page

This already has the required responsive behavior and styling.

**Trade-off:** it couples an Employee route to an Admin presentation owner and would make the generic UI component remain incapable of the requested behavior. This conflicts with the agreed shared-component direction.

### C. Keep the modal and only restyle its desktop appearance

This is the smallest code change.

**Trade-off:** it would still behave as an overlay on desktop, so it does not satisfy the explicit desktop inline-panel requirement.

## Approved direction

The owner approved Approach A and requested that the existing Admin filter panel styling be used as the desktop visual reference. Implementation proceeds against this specification.

## Interaction and visual contract

### Responsive filter panel

- API: add `presentation`, allowed values `modal` (default) and `responsive`.
- Existing `id`, `title`, `description`, `model`, `aside` slot, and default modal markup/behavior remain compatible.
- In responsive mode, render the filter slot exactly once.
- Below 768px: fixed overlay, dimmed backdrop, centered SanMal surface card, dialog semantics (`role=dialog`, `aria-modal=true`, labelled title), internal vertical scrolling, `x-trap.noscroll`, Escape/backdrop/close-button dismissal, and focus restoration through the Alpine Focus trap.
- At 768px and above: no backdrop, dialog role, modal semantics, focus trap, or scroll lock. The same content appears inline in a card surface with Admin-reference radius, padding, and restrained shadow. The panel header shows the title and a compact chevron disclosure button inside the same card surface; the header remains visible while the filter fields collapse. The toolbar Filter trigger opens it and the chevron can collapse it.
- Keep the panel in normal document flow on desktop; opening it must not overlay or cover the results.
- Breakpoint changes must switch presentation without duplicating or remounting the filter form. No horizontal overflow.
- On desktop, Reset and Apply actions align to the bottom edge of the date-range and sort controls, forming one visually level filter row. Preserve the stacked/mobile layout and the right-aligned action group at narrower widths.
- Keep `x-ui.modal` unchanged; the default modal branch continues to use it.

### Attendance History toolbar

- Order: Filter, then Export.
- Mobile: one right-aligned row, two equal-width controls, same height, no wrapping, with a small consistent gap.
- Desktop: right-aligned row, same order, intrinsic button widths.
- Preserve Filter active-count badge and Export dropdown/confirmation behavior.
- The filter trigger remains a real button with `aria-controls` and accurate `aria-expanded`.

### Page-scoped card and content refinement

The visual direction is **calm attendance ledger**: the page should read like a clear personal record, not a diagnostic console. Keep SanMal's existing typography, semantic colors, card surfaces, spacing scale, and radius tokens. Do not introduce a new palette, typography family, decorative gradients, or a second card dialect. Spend visual emphasis on the date, attendance status, event action, and evidence; keep explanatory metadata quiet.

#### Summary cards

- Keep the three existing measures and their current business meaning: Hari hadir, Absensi lengkap, Perlu ditinjau.
- Use concise labels and remove the technical explanatory sentences from the primary card face. Do not hide meaningful distinctions in the counts.
- If explanatory copy is retained at wider breakpoints, use plain language: "Termasuk koreksi dari admin.", "Masuk dan pulang tercatat.", and "Perlu pemeriksaan." Avoid exposing "Clock In", "Clock Out", "valid", or system terminology.
- Preserve a strict three-column grid without card wrapping. Use the shared card surface and a slightly roomier mobile inset (`p-3`) while keeping labels compact and allowing a controlled two-line label when necessary; do not clip the label or shrink the numeric value. Reduce the gap between the summary and mobile toolbar without changing the page-level rhythm elsewhere.

#### Period and list heading

- Do not repeat the selected date range or order in a separate summary row. Keep both values in their corresponding filter controls.
- Remove the technical pagination note "Maksimal 10 tanggal per halaman" from the employee-facing list header. The page size is an implementation detail, not useful guidance.
- Keep the total as a human-readable count, e.g. "11 tanggal", avoiding the awkward phrase "tanggal tercatat" where possible.
- Do not render a separate active-filter summary row below the toolbar. The selected date range and order remain available in the filter controls.

#### Date-group cards and notices

- Keep the date and attendance status as the dominant header information.
- Replace "1 event absensi" / "N event absensi" with localized natural wording such as "1 aktivitas" / "N aktivitas". Use correct Indonesian plural phrasing without exposing event terminology.
- Preserve status labels and their semantic tones.
- Rename "Catatan status" to a natural label such as "Keterangan" and "Koreksi administratif" to "Penyesuaian oleh admin". Keep the actual reason text unchanged.
- Replace "Permohonan disetujui" with "Izin disetujui" where the underlying record is a leave/permission request; keep the actual leave type name.
- For dates with no clock records, replace "Tidak ada event foto atau waktu untuk tanggal ini. Status berasal dari catatan administratif atau permohonan." with a concise explanation such as "Belum ada catatan masuk atau pulang untuk tanggal ini." Do not imply a missing punch if the status is a legitimate leave/permission.

#### Attendance event rows

- Keep "Masuk" / "Pulang", localized time, work type, and location snapshot because these are useful evidence.
- Keep the photo availability cue, but use concise human language: "Foto tersimpan" when the image remains available in the application, and "Foto dicadangkan" when the local copy has been moved to Drive. Preserve the actual download/detail behavior.
- Keep the explicit action "Lihat detail"; do not replace a clear action with an icon-only control.
- Keep correction status visible, but prefer "Waktu disesuaikan" over "Waktu dikoreksi" if that matches the approved correction semantics.
- Do not display raw enum values, snapshot source, timezone source, or other internal implementation identifiers in the list.

#### Event-detail dialog

- Organize details around employee questions rather than backend field names:
  1. **Waktu** — "Waktu tercatat" and "Waktu setelah penyesuaian" where a correction exists. Do not show two confusing timestamps with unexplained "asli/efektif" terminology.
  2. **Lokasi kerja** — work location name and address, with a clear "Buka di Google Maps" action when verified coordinates exist.
  3. **Bukti lokasi** — explain whether location could be confirmed; show accuracy and coordinates only as secondary evidence when available. Avoid the technical label "GPS" as the main section title.
  4. **Pekerjaan** — client and project names only when present.
  5. **Foto absensi** — show the image and a clear download action; if stored remotely, explain "Foto tersimpan di Drive" in human language.
  6. **Catatan** — show employee/administrator notes when present.
- Rename technical labels: "Waktu asli" → "Waktu tercatat"; "Waktu efektif" → "Waktu setelah penyesuaian"; "Zona waktu sesi" → omit from the normal employee detail view unless there is a concrete employee-facing need; Do not show a coordinate-availability status label when the coordinate values themselves can communicate availability; use "Ketepatan lokasi" and "Titik lokasi" only when the values exist.
- Replace "Buka koordinat di peta" with "Buka di Google Maps".
- Remove internal diagnostics such as timezone fallback source and migration backfill source from the employee-facing dialog. Do not remove or alter the underlying audit data, admin access, server payload integrity, or authorization.
- Keep a short, human explanation when a correction changes the displayed time: "Waktu ini sudah disesuaikan oleh admin. Waktu awal tetap tersimpan sebagai bukti."
- If location could not be confirmed, say so plainly and avoid presenting unverified coordinates as verified.

#### Empty state

- Use a calm, helpful heading and one actionable sentence, e.g. "Belum ada riwayat" / "Belum ada catatan absensi pada rentang tanggal ini. Coba pilih tanggal lain."
- Preserve the filter path and do not suggest that the employee has no attendance history outside the selected period.

#### Copy and localization guardrails

- All changed visible strings and accessible names must use Laravel translation helpers.
- Use sentence case and familiar Indonesian vocabulary. Prefer "catatan", "aktivitas", "waktu", "lokasi", "foto", "izin", and "penyesuaian" over "event", "snapshot", "fallback", "baseline", "timezone source", or raw enum/field terminology.
- Keep labels consistent between list rows, detail headings, buttons, and feedback. The action name used to open an item should match the detail title/action language.
- Do not over-simplify status meanings, correction history, photo retention, or location verification. If the source data does not support a claim, omit that claim rather than infer it.
- Scope all copy and card changes to Employee Attendance History; do not change shared translations globally if they are used by other routes without auditing those consumers.

### Pagination

- Only render the paginator navigation when `$dateGroups->hasPages()` is true; a single-page result should not show a page-one control.
- Use the existing SanMal Laravel paginator view with an explicit compact option for this page. Do not alter the global default.
- Compact mode: reduce visual weight, remove page-number elevation/large filled brand circle, use quiet surface/text treatments, smaller icons, and tighter spacing while retaining clear current-page semantics, disabled boundary controls, accessible labels, and usable touch targets.
- Preserve Laravel page links and query-string state.

## Builder decisions

- Use the existing 768px breakpoint already established by `x-admin.filter-panel`.
- Keep caller-owned `filterOpen` state; do not add a new JavaScript dependency or a second filter-state owner.
- Use the current SanMal surface, text, border, focus, and shadow tokens. Do not introduce literal colors.
- Use an opt-in `compact` view-data flag for the existing Laravel pagination template, so the visual change is scoped to Attendance History.
- Preserve filter values and behavior, summary metrics, record evidence, and export behavior. Remove only the redundant employee-facing period/order summary row.

## Acceptance criteria

1. Existing `x-ui.filter-panel` consumers that omit `presentation` still render the same modal contract.
2. Responsive mode renders exactly one copy of the form slot.
3. At 360px, Filter is left of Export; both buttons have equal width/height and are aligned to the right edge of the toolbar.
4. At 360px and 767px, opening Filter presents a modal with focus containment, scroll lock, Escape/backdrop/close dismissal, and focus restoration.
5. At 768px, 769px, 1024px, and 1280px, opening Filter reveals an inline panel in normal flow with Admin-reference visual styling and no modal backdrop/focus trap.
6. Crossing 768px while the panel is open does not duplicate the form, leave a stale overlay, or strand focus.
7. Light and Dark themes retain readable surface, text, focus, and button contrast; reduced-motion is respected.
8. One-page history results have no pagination navigation. Multi-page results render compact pagination with correct current/previous/next links and query strings.
9. The Employee Leave Requests page retains its current modal filter behavior.
10. Summary, date-group, event, and detail cards use the page-scoped human-language content contract without dropping evidence or changing source data; no duplicate period/order summary row is rendered.
11. Technical implementation diagnostics are absent from the employee-facing detail view; audit data remains intact for authorized administrative workflows.
12. The empty state explains the selected-range condition and offers a clear next step.
13. No controller, route, database, export, or attendance business logic changes.

## Verification plan

- Add focused Blade/Pest coverage for both filter presentations, slot count, mobile dialog semantics, desktop inline semantics, default modal compatibility, and the Leave Requests modal default.
- Add Attendance History page assertions for toolbar order/classes and the opt-in responsive variant.
- Add copy/content assertions for summary descriptions, date-group activity count, administrative notices, event photo cue, empty state, and human-readable detail labels. Assert that internal diagnostics (timezone source, snapshot source, migration backfill wording) are not rendered in the employee-facing dialog.
- Add pagination assertions for hidden single-page navigation and compact multi-page styling, including query-string preservation.
- Run focused Pest tests, Pint on changed PHP/Blade tests, and the production build if required by the changed frontend surface.
- Browser-check 360, 767, 768, 769, 1024, and 1280px in Light and Dark; test keyboard/focus, Escape/backdrop, reduced motion, and long filter values.
- Report source inspection separately from runtime/browser checks. Do not claim tests or visual QA passed unless executed in the project runtime.


## Page-scoped refinement plan

Implementation should be delivered in small, reviewable slices, with tests written before each behavior/copy change:

1. **Shared responsive filter primitive:** add the opt-in responsive presentation to `x-ui.filter-panel`; preserve the default modal and all existing consumers.
2. **Toolbar and pagination:** reorder Filter → Export, enforce equal mobile control dimensions/right alignment, add opt-in compact paginator rendering, and hide single-page navigation.
3. **Summary and list heading:** simplify the three summary cards and list total; remove the redundant period/order summary row and page-size implementation note.
4. **Date-group cards:** humanize activity count, administrative notices, leave labels, and no-clock-record explanation while preserving the status and reason data.
5. **Event rows:** refine photo retention wording and correction badge language; retain work type, location, timestamp, and explicit detail action.
6. **Event-detail dialog:** reorganize time, location evidence, work context, photo, and notes around employee questions; remove employee-irrelevant diagnostics from the visible dialog while preserving the complete underlying audit data and authorized admin access.
7. **Empty state and accessibility copy:** clarify that the empty result applies only to the selected range; review dialog names, button labels, and all changed strings through Laravel localization.
8. **Visual and regression verification:** check 360/767/768/1024/1280px, Light/Dark, reduced motion, long location/project names, missing photos, corrected timestamps, unverified location, and no-event dates. Confirm Leave Requests and all default modal consumers remain unchanged.

Each slice must keep the controller/query/export contract untouched. If an acceptance criterion cannot be verified from current source or fixtures, document the gap rather than inventing a new business rule.
