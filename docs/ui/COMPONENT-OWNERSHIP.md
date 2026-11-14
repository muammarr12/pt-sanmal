# SanMal UI Component Ownership Map

**Source baseline:** `feature/ui-redesign` at `8aeb51895420831a2e50e0c9a075ea5445fc8c24`  
**Working branch:** `feature/ui-foundation-standardization`  
**Audit date:** 2026-11-12  
**Purpose:** establish one evidence-based owner map before changing reusable UI contracts. This is a source audit, not a claim that every component has passed browser or accessibility QA.

## Source-of-truth order

When documentation and implementation differ, use this order:

1. Current component/layout/page source on the branch being changed.
2. Focused tests and broader feature tests on that same branch.
3. `AGENTS.md`, `DESIGN.md`, and the active UI/UX contract.
4. This ownership map and the active page adoption matrix.

Only current source-backed owners are listed below. Do not rely on removed V1 catalogs or historical component inventories to infer current APIs.

## Ownership principles

- One canonical owner for each recurring capability; domain adapters may translate domain meaning into a generic primitive.
- Keep links semantic anchors and actions semantic buttons.
- Preserve Livewire, Alpine, ARIA, data, native HTML, and presentation attributes at the actual interactive element.
- Keep status-to-label/color mapping in domain adapters or enums, not in a generic badge.
- Preserve Admin/Employee composition and density differences. Shared contracts do not mean identical layouts.
- Do not add a new generic component just to shorten markup. Require a repeated pattern and a stable interface.
- Do not install or replace a UI library in this task. Any proposal needs a documented gap comparison and explicit owner approval.

## Foundation and shell owners

| Capability | Canonical owner | Current contract / evidence | Classification |
|---|---|---|---|
| Global design tokens, typography, semantic colors, spacing, radius, focus, compatibility layer | `resources/css/app.css` | Tailwind `--font-sans` and `--sanmal-font-body` resolve to Plus Jakarta Sans; `--sanmal-font-numeric` uses IBM Plex Sans. `.sanmal-numeric` is the shared opt-in numeric-data contract and applies IBM Plex Sans with tabular numerals; it is adopted on dashboard metrics, attendance dates/times/durations, request timestamps/references, and employee/client/project identifiers. Light/Dark semantic surface and focus tokens remain unchanged. | Canonical global typography owner; ordinary text inherits Plus Jakarta Sans, numeric data opts into `.sanmal-numeric`. |
| Font asset pipeline | `vite.config.js` | Build declares IBM Plex Sans (400/500/600), IBM Plex Mono (400/500), and Plus Jakarta Sans (400/500/600/700) through the existing Laravel Vite font integration; owner supplied a successful 2026-11-11 build with local WOFF/WOFF2 assets. | Preserve existing pipeline; no package or external runtime added. Owner supplied successful 2026-11-11 build output with local font assets. |
| Theme preference / appearance | Flux Appearance in `resources/views/partials/head.blade.php`, shell layouts and `@fluxAppearance` | Theme state/persistence is Flux-owned; application shell exposes desktop/mobile toggle and auth layout exposes auth toggle. | Preserve Flux as the single theme state owner. |
| Authenticated application shell | `resources/views/layouts/app.blade.php` → `resources/views/layouts/app/sidebar.blade.php` | Sidebar, role-aware navigation, mobile header, theme toggle, notifications, user menu, toast host, and the main content shell. | Canonical authenticated shell. Do not introduce a parallel application shell. |
| Authentication shell | `resources/views/layouts/auth.blade.php` → `resources/views/layouts/auth/simple.blade.php` | Brand treatment, responsive auth card, theme toggle, toast host. | Canonical unauthenticated/authentication shell; retain its distinct composition. |
| Page container | `resources/views/components/ui/page.blade.php` | Props: maxWidth (default 7xl; explicit xl–6xl and full presets), gap (default 4; presets 3/5/6), and mergeable attributes. Centers a full-width flex column and owns global responsive gutters (`px-4 sm:px-6 lg:px-8`) plus vertical rhythm (`py-6 lg:py-8`); caller attributes and page-specific max-width/gap remain supported. | Canonical page-level seam and sole owner of outer page gutters/vertical spacing; section/card padding and intentional edge-to-edge content remain local. |
| Page header | `resources/views/components/ui/page-header.blade.php` | Props: title, description, headingSize; slot for actions; forwards wrapper attributes. | Canonical generic header. |
| Admin page header | `resources/views/components/admin/page-header.blade.php` | Thin adapter forwarding title, description, attributes, and slot to x-ui.page-header. | Preserve as compatibility/domain adapter; do not duplicate header behavior. |
| Section | `resources/views/components/ui/section.blade.php` | Slot and mergeable attributes; flex column with gap 3. | Canonical generic section owner. |
| Card / surface | `resources/views/components/ui/card.blade.php` | Props: optional href and padding (default p-4); renders an anchor when href exists, otherwise a div. | Canonical simple surface/link-card. Do not force every section into a card. |
| Sidebar grouping | `resources/views/components/ui/sidebar-section.blade.php` | Required heading, slot, attributes; heading collapses to a separator in the Flux sidebar collapsed state. | Shell-specific navigation composition; not a generic page section. |

## Generic reusable UI owners

| Family | Owner | Public interface / behavior | Existing focused verification | Classification |
|---|---|---|---|---|
| Action | `x-ui.button` | variant (primary), size (sm), type (button), href, icon, iconTrailing, disabled, square; delegates to Flux button and forwards attributes. | `UiButtonComponentTest.php` | Canonical action primitive; retain link-vs-button semantics and attribute forwarding. |
| Identity | `x-ui.avatar` | name, initials, src, size (md; xs/sm/compact/lg/xl supported); delegates to Flux avatar. | No dedicated x-ui avatar test identified in the focused UI test set; used by employee identity, employee list, dashboard/menu. | Preserve; add focused coverage only if audit finds a real contract gap. |
| Status display | `x-ui.badge` | color (zinc), optional size (omitted by default; supports Flux compact `sm` where a workflow needs denser status presentation); maps generic color families to SanMal semantic badge classes and delegates to Flux badge. | `UiBadgeComponentTest.php` | Canonical generic badge; domain status-to-label/color mapping stays in enums and domain adapters. |
| Surface | `x-ui.card` | href (optional), padding (p-4); semantic anchor or div; merges caller attributes. | `UiCardComponentTest.php` | Canonical card. |
| Form field shell | `x-ui.field` | name, id, label, description, showError; slot for control; Flux field/label/description/error. | `UiFormControlsTest.php` | Canonical field semantics and validation presentation. |
| Text input | `x-ui.input` | name, id, label, description, value, type, showError; forwards remaining attributes to Flux input. | `UiFormControlsTest.php` | Canonical input wrapper. |
| Date picker | `x-ui.date-picker` + `resources/js/components/date-picker.js` | required label; mode (single/range), name/endName, value/endValue, minDate/maxDate, placeholder, clearable, required, disabled, startModel/endModel; one visible Flux input with date-only hidden backend values. | `UiDatePickerComponentTest.php`, `tests/js/date-picker.test.js` | Canonical app-owned date-only input; range mode retains two endpoint names. |
| Select | `x-ui.select` | name, id, label, description, placeholder, showError; slot for options; forwards attributes to Flux select. | `UiSelectComponentTest.php` | Canonical select wrapper. |
| Textarea | `x-ui.textarea` | name, id, label, description, rows (4), resize (vertical), showError; slot and forwarded attributes. | `UiTextareaComponentTest.php` | Canonical textarea wrapper. |
| Checkbox | `x-ui.checkbox` | name, id, label, description, checked, showError, invalid; computes error state and delegates to Flux checkbox. | `UiCheckboxComponentTest.php` | Canonical checkbox wrapper. |
| Metadata | `x-ui.metadata-item` | label, labelClass, valueClass; semantic dt/dd pair and mergeable wrapper attributes. | `UiMetadataItemComponentTest.php` | Canonical label/value pair. |
| Empty state | `x-ui.empty-state` | message, colspan, icon, title, flat, dashed; slot and optional action slot; supports table-row mode. | `UiFeedbackComponentsTest.php` | Canonical generic empty state. |
| Flash feedback | `x-ui.flash-message` | No public props; reads session status and validation error bag, renders Flux callouts. | No dedicated test named for this component; broader feedback tests cover empty state. | Canonical session/error feedback owner; distinguish from transient Flux toast. |
| Modal shell | `x-ui.modal` | id, title, model, maxWidth, describedby, dismissibleBackdrop; Alpine visibility, Escape/backdrop handling, focus trap, optional actions slot. | `UiModalComponentTest.php` | Canonical Alpine modal for callers using its model contract. Flux modal remains directly used where Flux owns the interaction; audit overlap, do not merge blindly. |
| Filter panel | `x-ui.filter-panel` | id, title, description, model, presentation (`modal` default, `responsive` opt-in); supports an aside slot. Responsive mode renders one slot, mobile dialog/focus trap, and desktop inline disclosure. | `UiFilterPanelComponentTest.php` | Generic filter panel; modal remains the backward-compatible default. |
| Filter toggle | `x-ui.filter-toggle` | controls, count, model, label; binds to caller-owned Alpine state. | `ReportUiComponentsTest.php` | Generic trigger only; caller owns state and panel. |
| Export action | `x-ui.export-button` | href, options, summary, warning, label, confirmTitle, modalId; Flux dropdown plus confirmation modal when options exist. | `ReportUiComponentsTest.php` | Shared export interaction; page/controller owns export URL and data scope. |
| Notification preview | `x-ui.notification-dropdown` | notifications, unreadCount, totalCount; caller supplies user-scoped data; responsive viewport-bounded Alpine popover closes on outside click/Escape/navigation and restores trigger focus. | `NotificationDropdownTest.php` | Canonical compact notification preview; server owns read action and user scope. |
| Notification inbox clear | `x-ui.notification-clear-button` | `count` for full inbox size; shared icon trigger and app-owned confirmation modal; submits `DELETE /notifikasi`; render only when the authenticated inbox is non-empty. | `NotificationsPageTest.php`, `NotificationDropdownTest.php`, `AdminSidebarNotificationTest.php` | Irreversible hard-delete of the current user's database notification rows only; underlying domain records are unaffected. |
| Photo preview | `x-ui.photo-preview` | src, alt, title, triggerLabel, downloadUrl, downloadName; trigger slot or image; modal dialog uses Alpine Focus `x-trap.inert.noscroll` for focus containment, background isolation, scroll lock, and focus restoration; Escape/backdrop/close dismiss; close target is at least 44px. | `UiPhotoPreviewComponentTest.php` | Generic photo dialog; distinct from attendance retake/upload adapter. Keyboard/focus and visual refinement are tracked in T6–T9. |

## Domain and composition owners

| Capability | Canonical owner | Current role / usage | Classification |
|---|---|---|---|
| Adaptive Admin filter | `x-admin.filter-panel` | One slot/form DOM and one Alpine state owner. At <768px it renders a cardless mobile row containing a compact horizontal Filter trigger and active-filter count; the form opens in a modal overlay with dialog semantics, `x-trap.noscroll`, Escape/backdrop dismissal, close action, internal scrolling, and focus restoration. At >=768px it renders an inline collapsible card with a compact square chevron disclosure. Supports title, optional summary, open, padding, an optional `mobile-actions` slot for adjacent toolbar actions, and forwarded attributes. | Canonical Admin presentation adapter. Keep separate from generic modal-only `x-ui.filter-panel`; do not duplicate fields or filter state. |
| Admin attendance filters | `x-admin.attendance-filters` | Content-only field/action composition with applied-filter count, gridClass, option collections, and deferred draft bindings; dateFrom/dateTo use `x-ui.date-picker` in one range field. The page wraps it in `x-admin.filter-panel`; controls share the desktop card, while mobile uses a cardless trigger row and modal presentation. | Domain-specific field composition and apply/reset lifecycle; outer disclosure/card belongs to x-admin.filter-panel, while date parsing/serialization and picker lifecycle remain owned by the generic datepicker. |
| Legacy Admin date filter | `x-admin.date-calendar-filter` | WITA date, native mobile date input, week navigation and export controls; retained as a source-level legacy component whose former controller view is not the active Livewire route. | Not the active `/admin/rekap-harian` owner. The active Livewire recap uses `x-ui.date-picker` inside `x-admin.filter-panel`; keep the date-only value and WITA behavior in the Livewire page. |
| Admin employee status | `x-admin.employee-status-badge` | Maps user active/password-change state to generic badge. | Domain adapter over x-ui.badge. |
| Admin request status | `x-admin.request-status-badge` | Maps enum status badgeColor/label to x-ui.badge. | Domain adapter over x-ui.badge. |
| Admin empty state | `x-admin.empty-state` | Forwards message/colspan/flat/dashed/attributes to x-ui.empty-state. | Compatibility adapter. |
| Admin flash | `x-admin.flash-message` | Forwards to x-ui.flash-message. | Compatibility adapter. |
| Admin location picker | `x-admin.location-address-picker` + `resources/js/components/location-address-picker.js` | Address, Google Maps URL, optional coordinates; client coordinate parsing and server endpoints for Google Maps resolution/reverse geocoding. | Domain module; keep API/geocoding behavior separate from generic form fields. |
| Admin map link | `x-admin.location-map-link` | Address with Google Maps URL or coordinates fallback; external link opens a new tab. Optional `textClass` constrains the visible address span for dense table/card contexts without changing the full address text or destination. | Domain presentation adapter; callers opt into address line clamping where needed. |
| Daily attendance employee card | `x-admin.attendance.daily-employee-card` | Employee/day status, event times, and correction modal. | Domain-specific data composition; not a generic card primitive. |
| Project snapshot modal | `x-admin.attendance.project-snapshot-modal` | Displays project/client/location snapshot through Flux modal. | Attendance evidence/domain modal; preserve historical snapshot meaning. |
| Employee identity header | `x-employee.identity-header` | name, initials, src, greeting, description, avatarSize, optional actions slot. | Employee composition module; mobile-first. |
| Dashboard action/stat cards | `x-dashboard.action-card`, `x-dashboard.stat-card` | Action card links and metric display; both compose x-ui.card. | Dashboard-specific composition; preserve data density/role differences. |
| Auth heading/status | `x-auth-header`, `x-auth-session-status` | Auth title/description and session feedback. | Auth-specific composition; auth shell remains distinct. |
| Attendance calendar | `x-attendance.calendar` + `resources/js/components/attendance-date-picker.js` | Domain calendar, month navigation, weekly presentation derived from selected date, attendance indicators, and optional Flatpickr prototype/fallback branch. | Separate from `x-ui.date-picker`: preserves the attendance calendar and Week Date Strip workflow rather than replacing it with a generic date field. Visual/device acceptance is tracked in T7/T9. |
| Attendance indicator | `x-attendance.calendar-indicator` | Maps present/review/permission/leave/sick/overtime/none to marker and accessible label. | Domain status indicator; source currently contains literal status colors that need token review, not a behavior rewrite. |
| Attendance camera | `x-attendance.camera` + `attendance-camera.js` | Camera lifecycle, capture, GPS coordination, watermark snapshot, and Livewire upload. | Critical domain workflow; out of scope for UI foundation behavior changes. |
| GPS tracking | `resources/js/components/location-tracker.js` | GPS reading freshness/accuracy and reverse-geocoding lifecycle; no geofence decision. | Internal implementation module used by camera; not a UI primitive. |
| Attendance photo/watermark | `resources/js/components/attendance-photo.js` | Canvas photo creation, image sizing/compression, watermark and logo. | Internal attendance evidence module; preserve capture contract. |
| Attendance media adapter | `x-attendance.photo-preview` | Attendance selfie preview/download and retake action, composed over x-ui.photo-preview. | Domain adapter; not a second generic photo dialog. |
| Attendance time/info | `x-attendance.time-summary`, `x-attendance.info-card` | Clock-in/out/duration summary and attendance status/information card. Time summary supports optional labels, captions, datetime semantics, and a two-metric state while retaining its three-column attendance-page default. | Domain-specific display modules; shared by the attendance page and employee dashboard. |
| Logo and user menu | `x-app-logo`, `x-app-logo-icon`, `x-desktop-user-menu` | Flux brand slots, shared company logo, and authenticated user/profile/security/logout menu. | Shell composition owners. |
| Placeholder pattern | `x-placeholder-pattern` | Decorative SVG pattern with id. | Utility; not a primary design-system primitive. |

## Capabilities without a dedicated SanMal x-ui owner

These are not automatic tasks to create new components. First decide whether Flux, native HTML, Laravel pagination, or an existing domain owner is the right interface.

| Capability | Current source-level pattern | Audit disposition |
|---|---|---|
| Link primitive | Native anchors and Flux link; x-ui.button can render href links. | No standalone x-ui.link found. Check whether a distinct link contract is genuinely repeated. |
| Icon-only button | x-ui.button with square=true and icon; Flux button remains underlying owner. | No separate x-ui.icon-button found. |
| Radio / switch | Direct Flux/native controls where used. | No x-ui.radio or x-ui.switch wrapper found. Preserve Flux unless a documented cross-page gap exists. |
| Generic table | Native HTML tables and Flux table primitives. | No x-ui.table found. Keep table semantics/density domain-aware; do not introduce a universal table by default. |
| Pagination | Laravel paginator links / Livewire WithPagination, styled by the shared Laravel and Livewire pagination views. | Frameworks own page state and navigation; SanMal owns the compact global presentation (44px touch target, square low-emphasis controls, clear current page, keyboard focus). |
| Alert / toast | Flux callout and Flux toast; x-ui.flash-message handles session/error feedback. | Keep transient and persistent feedback semantics distinct. |
| Loading / skeleton / progress | Flux/Livewire loading states and page-local patterns. | No canonical x-ui skeleton/progress owner identified in the component tree. Audit real usages before adding. |
| Tooltip / popover / drawer | Flux primitives and local Alpine interactions. | No generic x-ui wrapper found; retain native/Flux behavior unless a concrete gap is proven. |
| Date range / time input | Native date/time controls and page/domain calendar owners. | No generic x-ui date-range or time-input owner found. Keep Flatpickr and Week Strip contracts separate. |


## T1 finalized ownership decisions

These decisions resolve the overlapping source owners above. They define where new work belongs; they do not require a big-bang migration of existing callers.

### Vendor primitives and SanMal API

- Flux is the underlying UI implementation library, not a competing application-level design system. Direct Flux usage remains valid when a workflow needs a Flux capability that has no equivalent SanMal wrapper or when the interaction is explicitly owned by Livewire/Flux.
- x-ui.* is the preferred SanMal-facing generic API for capabilities already wrapped: button, field/input/select/textarea/checkbox, badge, card, page/page-header/section, empty state, modal/filter panel/filter toggle, export, notification dropdown, and photo preview.
- Domain components (x-admin.*, x-employee.*, x-attendance.*, x-dashboard.*, x-auth-*) compose generic primitives and translate domain-specific data or layout. They must not fork generic interaction behavior.
- Native semantic HTML remains canonical for anchors, lists, and workflow-specific tables when a reusable component would obscure semantics. Laravel pagination and Livewire pagination own pagination behavior.

### Resolved overlaps and intentional distinctions

| Overlap | Decision | Guidance for new work |
|---|---|---|
| x-admin.page-header / x-ui.page-header | Admin component is a thin compatibility adapter to the generic header. | Prefer x-ui.page-header; keep the adapter until its callers can be migrated safely. |
| x-admin.empty-state / x-ui.empty-state | Admin component is a compatibility adapter; generic component owns markup and behavior. | Prefer x-ui.empty-state; do not add new Admin-only empty-state markup. |
| x-admin.flash-message / x-ui.flash-message | Admin component is a compatibility adapter; generic component owns session/error presentation. | Prefer x-ui.flash-message; keep persistent session/errors distinct from transient toast. |
| x-admin.filter-panel / x-ui.filter-panel | Deliberately different interactions: inline card/disclosure versus modal filter dialog. | Choose based on the interaction, not the role. Do not merge them into one ambiguous component. |
| x-ui.modal / flux:modal | Deliberately different state owners: Alpine-local model versus named Flux/Livewire modal events and server-side interaction. | Use x-ui.modal for simple Alpine-owned dialogs/filter panels; use Flux modal for Livewire-owned named dialogs or Flux-specific composition. Do not consolidate without a workflow migration and focus/keyboard regression evidence. |
| x-ui.photo-preview / x-attendance.photo-preview | Generic accessible image dialog plus a thin attendance adapter that supplies selfie/download/retake context. | Reuse the generic dialog; preserve the attendance adapter for domain actions. Camera capture remains owned by x-attendance.camera. |
| x-ui.notification-dropdown / Flux dropdown | Notification preview is a purpose-built Alpine popover with user-scoped server actions; Flux dropdown remains the menu primitive. | Do not replace one with the other solely for visual similarity. |
| Native/Flux tables / page-local cards | Representation follows data semantics and workflow; no universal SanMal table exists. | Use semantic native or Flux table where tabular comparison is needed; use domain cards/lists where each record is an independent summary. Preserve pagination and responsive access to full values. |

### Public interaction contracts

- Buttons: x-ui.button is the canonical SanMal action/link adapter over flux:button. Its documented SanMal variants are primary (brand solid), outline / secondary (neutral outline; secondary is an alias), danger (destructive emphasis), and ghost (low-emphasis action). The href prop renders navigation; without href, it renders a button with type="button" by default. color is an explicit Flux passthrough for a justified exceptional color, not a substitute for domain status mapping. Do not invent new variants or combine semantic color and emphasis in ad-hoc classes; document and test a new variant before adoption.
- Fields: x-ui.field owns the label/description/error shell. x-ui.input, x-ui.select, x-ui.textarea, and x-ui.checkbox are the standard controls and must forward caller bindings/attributes to the actual control. Specialized native or Flux controls (radio, switch, OTP, date/time/file) may be used directly when no wrapper exists; associate them with the field shell and validation state where appropriate.
- Badges: x-ui.badge owns generic tone rendering. Enum/domain adapters own status labels and map domain states to generic tones. A generic badge must not know business enums. The audited Attendance and Overtime token registry is maintained in [DOMAIN-STATUS-TOKENS.md](DOMAIN-STATUS-TOKENS.md); keep Overtime Approval and Overtime Operational separate.
- Feedback: x-ui.flash-message renders session status and validation errors; flux:callout is inline contextual feedback; the persisted shell-level flux:toast.group / flux:toast handles transient notifications. x-ui.empty-state owns empty collection presentation. These purposes are not interchangeable.
- Overlays: every dialog must identify its state owner, dismissal rules, focus placement/containment, background interaction, and focus restoration. Alpine-local and Livewire/Flux state are not mixed for the same dialog.
- Filters: x-ui.filter-toggle remains a generic trigger primitive; x-ui.filter-panel remains a generic modal-only surface. x-admin.filter-panel owns one adaptive Admin form DOM (mobile modal overlay; tablet/desktop inline collapsible card). Domain filter components/pages own field composition and Livewire/URL bindings. Compact status navigation pills remain inline and non-collapsible.
- Navigation: authenticated navigation belongs to the app shell and x-ui.sidebar-section; Auth keeps its own shell and x-auth-header composition. Use anchors for navigation and buttons for actions. User-menu and notification-preview responsibilities remain separate.
- Tables/lists: no generic x-ui.table owner is approved. Use native semantic tables or Flux table primitives when the data is genuinely tabular; use purpose-built cards/articles for record summaries. Laravel/Livewire owns pagination mechanics.
- Loading: Livewire actions use scoped wire:loading / wire:target and disable duplicate mutations; traditional form submission uses the existing submitGuard where adopted. Do not add a global loading/skeleton abstraction without recurring source evidence and a tested API.

### Responsive filter presentation contract — owner-approved 2026-11-12

The canonical filter owners remain intentionally separate:

| Viewport class | Presentation owner | Required behavior |
|---|---|---|
| Desktop (>=768px) | `x-admin.filter-panel` | Inline Admin card with collapsible header and the single filter form DOM; initialize open by default. |
| Tablet (>=768px) | `x-admin.filter-panel` | Same inline collapsible interaction; adapt field grid and controls to available width. |
| Mobile (<768px) | `x-admin.filter-panel` | Same form DOM presented as a modal overlay; visible trigger, dialog semantics, focus containment/restoration, Escape/backdrop dismissal, scroll lock and internal scrolling. |
| Generic modal-only workflows | `x-ui.filter-toggle` + `x-ui.filter-panel` | Retain the generic caller-owned model and x-ui.modal contract; do not use this pair as the mobile half of the Admin adapter. |

The Admin adapter changes only presentation, not form structure. Fields, values, options, validation, active/applied state, URL/query or Livewire bindings, and apply/reset semantics remain identical. Never render duplicate controls or fork domain filtering logic.

This presentation rule does not change overlay ownership: `x-ui.filter-panel` continues to use the Alpine-local `x-ui.modal` contract; a Livewire named dialog continues to use `flux:modal`. Do not merge these owners. Compact correction/leave/overtime status pills are navigation groups and remain visible inline; use a non-collapsible card/section.

Overflow ownership:
- Page/document root, page container, filter panel, and form must not introduce horizontal scrolling.
- A wide table may own a local horizontal scroll region. The region must contain overflow and must not expand the page/document width.
- Preserve readable table column sizing; local table scrolling is preferable to clipping or unusably compressed data.
- Tablet filter grids must respond to available width rather than retaining a desktop column count that causes overflow.


### Approved domain variants and exception policy

- Keep role-specific density and composition in Admin, Employee, Auth, and attendance domain owners while sharing control behavior and semantic tokens.
- Keep the Employee Week Date Strip distinct from Flatpickr. Admin recap date controls and attendance camera/GPS are domain-owned workflows, not generic date or media primitives.
- A page-local pattern is acceptable only when it is genuinely unique to that workflow, is not a repeated capability, and has a brief comment or nearby documentation explaining the domain reason. Repeated behavior must move to an existing owner or a newly approved shared owner.
- A new shared owner requires evidence of repeated use, a stable public API, an owner entry here, a UX contract entry, and focused tests for its public behavior. No dependency/library replacement is in scope.


## Component-first global completion contract — owner-approved 2026-11-12

A shared owner is not complete merely because its API or behavior works. During T6–T8, every selected component or repeated pattern must be completed across **all active route consumers** in PAGE-ADOPTION-MATRIX.md before its component slice is closed.

### Required component-slice steps

1. **Find every consumer.** Search Blade/Livewire usages and reconcile them with all 40 active route entries. Include Admin, shared authenticated, Employee, and Auth consumers even when the task started in only one role.
2. **Confirm the owner.** Reuse/deepen the canonical owner listed in this document. Do not create a screen-local duplicate or parallel wrapper to solve a layout problem.
3. **Complete visual sizing.** Define and verify width/min-width/max-width, height/min-height, padding, gap, typography, line-height, icon size/alignment, content wrapping, and slot behavior. Avoid arbitrary per-callsite dimensions when a stable owner contract is appropriate.
4. **Complete composition integration.** Inspect the parent and child grid/flex behavior at every consumer: columns, basis/grow/shrink, min-width, wrapping, alignment, gap, ordering, and overflow. Fix the actual relationship instead of adding isolated offsets.
5. **Complete responsive behavior.** Verify 360px, 768px, and 1280px, long Indonesian labels/content, wide values, narrow containers, touch targets, keyboard focus, Light/Dark, and reduced motion where applicable.
6. **Preserve role dialects.** Admin, Employee, and Auth may have different density or composition when their task requires it, but the same shared component must retain predictable sizing, semantics, state behavior, and responsive rules.
7. **Update evidence together.** Add/update focused tests for public behavior, update UX/visual contracts when rules change, and update every affected route's matrix record. Automated tests do not replace browser evidence.
8. **Close only when global.** A component slice is complete only when all route consumers are updated or have an explicit owner-approved exception with domain reason and verification plan.

### Two independent completion levels

- **Component completion:** all consumers of the shared owner are consistent and responsive across the application.
- **Page composition completion:** the route's own container, hierarchy, section grouping, grid/flex layout, action placement, and responsive page structure are finished in its T6/T7/T8 workflow.

A route is visually refined only when both levels are complete. A later discovery that affects a completed shared component reopens the component slice and requires checking all consumers; do not patch only the route where it was first noticed.

### Evidence boundary

Source adoption, component contract tests, local workflow tests, visual browser inspection, and physical-device checks are separate evidence types. Record each honestly. Do not infer responsive/visual completion from Blade markup or a passing unit test.

## Existing test map

| Test file | Verified surface |
|---|---|
| `UiBadgeComponentTest.php` | Badge color mapping, neutral default, enum-compatible status color. |
| `UiButtonComponentTest.php` | Action/link semantics, default type, forwarded Livewire/Alpine/ARIA/native attributes, variants, touch target. |
| `UiCardComponentTest.php` | Surface/link semantics and forwarded attributes. |
| `UiCheckboxComponentTest.php` | Label/description/error, Livewire/Alpine/native forwarding, custom id and invalid override. |
| `UiDialectComponentsTest.php` | Card radius token and button shadow contract. |
| `UiFeedbackComponentsTest.php` | Generic/Admin empty state and table-row mode. |
| `UiFormControlsTest.php` | Input and field label/description/error and attribute forwarding. |
| `UiLayoutComponentsTest.php` | Page header, page width/gap, section, Admin filter focus token. |
| `UiMenuComponentTest.php` | Flux dropdown/menu public markers. |
| `UiMetadataItemComponentTest.php` | Semantic metadata item and class/attribute customization. |
| `UiModalComponentTest.php` | Dialog semantics, focus trap, Escape/backdrop behavior, reduced motion. |
| `UiSelectComponentTest.php` | Select label/description/error, attributes, custom id. |
| `UiTextareaComponentTest.php` | Textarea label/description/error, attributes, custom id. |
| `ReportUiComponentsTest.php` | Export button, export confirmation, filter toggle and modal filter panel. |
| `NotificationDropdownTest.php` | Unread/empty state, outside click/Escape, user-scoped read authorization. |
| `AdminLocationAddressPickerTest.php`, `tests/js/location-address-picker.test.js` | Google Maps parsing, optional coordinates, reverse geocoding and coordinate parsing. |
| `AdminAttendancePageTest.php`, `AdminDailyAttendanceLivewireTest.php`, `AdminDailyAttendanceCalendarTest.php` | Admin monitoring/recap rendering, filter and date/calendar contracts. |
| `tests/js/attendance-date-picker.test.js` | Flatpickr date math, selection, week navigation, Livewire synchronization, indicators, async race handling, accessible trigger/focus restoration, and future-date selectability. |
| `AuthLayoutTest.php`, `AuthSharedDialectTest.php`, `EmployeeShellTest.php` | Auth appearance/layout and employee/admin shell markers. |

The focused test list does not prove every shared owner has a dedicated contract test. In particular, avatar, photo preview, camera/media UI, and several small composition modules do not have a dedicated test named after the owner in the focused inventory. Broader feature tests may cover their usage; verify before adding redundant tests.

## Baseline findings to carry into implementation

1. Task 2 changes the root Tailwind sans token and SanMal body token to Plus Jakarta Sans. IBM Plex Sans is the numeric token and `.sanmal-numeric` applies tabular numerals; owner confirmed the focused PHP test and `npm run build` passed locally.
2. `x-ui.page` now owns max-width, centering, flex-column layout, section gap, responsive horizontal gutters, and page-level vertical spacing; `flux:main` remains `p-0`.
3. The app shell's flux:main has p-0; the shared page wrapper is the intended page-level seam, not flux:main.
4. The Admin and Employee shells share one authenticated layout but use role-aware navigation/dialect. Auth uses its own simple layout.
5. The source contains direct Flux patterns alongside x-ui wrappers. Flux is not a second competing design system to remove; it is the implementation owner beneath many SanMal contracts.
6. Some component styles still contain literal colors or legacy Tailwind color classes (for example attendance calendar status markers, photo preview focus color, dashboard/stat styling, and compatibility CSS). Task 4 should only change these where the audit proves a contrast/token defect.
7. Flatpickr's JS contract tests explicitly protect future-date selection and synchronization. The existing Week Strip must not be replaced or merged into the Flatpickr interface.
8. The current Playwright UI baseline covers a subset of Admin and Employee paths at 360, 768, and 1280 pixel widths. It does not represent the full route inventory and does not cover Auth routes or every detail/create/edit page.

## Task 1 completion boundary

This map records current source owners and evidence. It does not change product code, add dependencies, consolidate overlay implementations, declare browser QA passed, or approve a library. Page-by-page adoption and local verification are tracked separately in `PAGE-ADOPTION-MATRIX.md` and later plan tasks.
