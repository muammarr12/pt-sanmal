# Domain Status Token Registry

**Date audit:** 2026-11-11  
**Repository:** `leonsmith128/pt-sanmal`  
**Audited branch:** `feature/ui-foundation-standardization`  
**Decision:** Approach B approved — domain-owned status tokens mapped to the shared semantic palette  
**Scope:** Attendance, Overtime Operational, Overtime Approval  
**Purpose:** Single reference for status identity, labels, current mappings, canonical semantic tones, and UI adoption points.

> This registry is the canonical source for domain status presentation. A status token is a presentation identity, not a new domain state. The implementation maps each domain token to a shared semantic tone without changing business state transitions, labels, or persistence values.

## 1. Rules

1. Domain enums/services remain the source of truth for status identity and business meaning.
2. Each domain status gets a distinct token name, even when two statuses intentionally share the same semantic tone.
3. Domain tokens alias the shared semantic palette. Do not introduce a unique hex color for every status.
4. Generic `x-ui.badge` renders generic tones only. It must not know Attendance or Overtime enums.
5. Domain adapters map enum values to domain token/tone and provide the accessible text label. Views must not repeat `match` maps or raw palette classes.
6. Status must remain understandable from its visible label (and accessible label for dot-only markers); color is supplemental, never the only signal.
7. Light and Dark themes must preserve the same semantic meaning and sufficient contrast.
8. Approval state and operational state are separate dimensions and must remain separately represented.

## 2. Canonical token registry

The suffixes below are logical token identities. The implementation may expose them as CSS custom properties and/or a stable semantic utility class, but callers must not depend on raw hex values.

### 2.1 Attendance

| Domain token | Persisted enum value | Canonical label | Semantic tone | Notes |
|---|---|---|---|---|
| `attendance-present` | `present` | Hadir | success | A resolved attendance day. |
| `attendance-incomplete` | `incomplete` | Absensi belum lengkap | warning | Not equivalent to late. |
| `attendance-permission` | `permission` | Izin | info | Permission/approved permission day. |
| `attendance-sick` | `sick` | Sakit | warning | Keep distinct token from incomplete despite shared tone. |
| `attendance-leave` | `leave` | Cuti | info | Replaces the non-standard purple treatment with the shared info tone. |
| `attendance-absent` | `absent` | Tidak hadir | danger | Explicit absence; do not infer from no-record. |
| `attendance-needs-review` | `needs_review` | Perlu ditinjau | warning | Review/action required; distinguish from confirmed absence. |
| `attendance-no-record` | `no_record` | Belum ada data | neutral | Must not be treated as absent. |

**V1 web scope decision — Late / telat:** the product owner confirmed there is no late status in the current V1 web application. Lateness is explicitly out of scope: do not add a `DailyAttendanceStatus` case, persisted value, `attendance-late` token, calculation, metric, badge, or calendar marker. Do not reinterpret `incomplete` as late. Revisit only as a separately scoped product/domain decision in a future version.

### 2.2 Overtime Operational

| Domain token | Persisted enum value | Canonical label | Semantic tone | Notes |
|---|---|---|---|---|
| `overtime-scheduled` | `scheduled` | Terjadwal | warning | Approved/created schedule that has not started yet; approval is still a separate dimension. |
| `overtime-awaiting-photo` | `awaiting_photo` | Menunggu foto mulai lembur | warning | Waiting for start evidence. |
| `overtime-in-progress` | `in_progress` | Lembur berjalan | info | Active operational session. |
| `overtime-completed` | `completed` | Selesai | success | Operational work completed. |
| `overtime-cancelled` | `cancelled` | Dibatalkan | neutral | Not an approval rejection. |
| `overtime-needs-review` | `needs_review` | Perlu ditinjau admin | warning | Exceptional state requiring admin review. |

### 2.3 Overtime Approval

| Domain token | Persisted enum value | Canonical label | Semantic tone | Notes |
|---|---|---|---|---|
| `overtime-approval-pending` | `pending` | Menunggu persetujuan | warning | Approval decision not yet made. |
| `overtime-approval-approved` | `approved` | Disetujui | success | Approval decision only; does not mean overtime has started/completed. |
| `overtime-approval-rejected` | `rejected` | Ditolak | danger | Approval decision only; operational state can independently become needs-review. |

## 3. Shared semantic palette contract

Domain tokens must reference these existing SanMal semantic roles, not create separate colors:

| Semantic tone | Existing shared role | Typical meaning |
|---|---|---|
| success | `sanmal-success` / `sanmal-success-text` and badge success surface | Positive/complete |
| warning | `sanmal-warning` / `sanmal-warning-text` and badge warning surface | Attention, incomplete, pending, review |
| danger | `sanmal-danger` / `sanmal-danger-text` and badge danger surface | Confirmed negative/rejected/absent |
| info | `sanmal-info` / `sanmal-info-text` and badge info surface | Informational/active/permission |
| neutral | SanMal neutral badge/surface/text | No record, cancelled, inactive |

Shared palette source is `resources/css/app.css`; generic badge role mapping remains in `resources/views/components/ui/badge.blade.php`. Badge surfaces are exposed as Light/Dark theme-aware semantic aliases and preserve existing visual values. Domain token mappings are implemented by `App\\Presentation\\DomainStatusPresentation`; enum `badgeColor()` delegates to its generic tone, while `presentationToken()` exposes the stable domain token. No status-specific raw hex values are used in Blade.

## 4. Source audit — current implementation

### 4.1 Attendance enum

Source: `app/Enums/DailyAttendanceStatus.php`

| Enum case | Current `badgeColor()` | Canonical token/tone | Audit |
|---|---|---|---|
| Present | green | `attendance-present` / success | Aligned |
| Incomplete | amber | `attendance-incomplete` / warning | Aligned |
| Permission | sky | `attendance-permission` / info | Aligned |
| Sick | amber | `attendance-sick` / warning | Aligned |
| Leave | purple | `attendance-leave` / info | **Mismatch:** purple is not in the generic badge semantic class map. |
| Absent | red | `attendance-absent` / danger | Aligned |
| NeedsReview | red | `attendance-needs-review` / warning | **Mismatch:** currently red in enum/dashboard, warning in calendar; canonical recommendation is warning to separate review from confirmed absence. |
| NoRecord | zinc | `attendance-no-record` / neutral | Aligned |

`correctionOptions()` intentionally offers Present, Permission, Sick, Leave, and Absent only. It does not expose Incomplete, NeedsReview, or NoRecord as correction choices. Preserve this business contract.

### 4.2 Attendance UI mappings and markers

| Surface | Current source / mapping | Drift or constraint |
|---|---|---|
| Admin dashboard daily status summary | `resources/views/pages/dashboard.blade.php`: present green; incomplete amber; leave purple; sick amber; permission sky; needs_review and absent red; fallback zinc | Duplicates enum mapping; Leave and NeedsReview need canonical migration. |
| Admin daily employee card badge | `DailyAttendanceStatus::badgeColor()` | Uses enum mapping. |
| Admin daily employee card left accent | `resources/views/components/admin/attendance/daily-employee-card.blade.php`: present success; incomplete/sick warning; permission info; leave brand blue; absent/needs-review danger; default border | Separate mapping duplicates domain status; Leave and NeedsReview conflict with canonical token recommendation. Accent is decorative reinforcement only. |
| Admin daily employee card review note | `sanmal-badge-danger` when `daily.needs_review` | Should use the Attendance Needs Review token/tone; current danger treatment conflicts with proposed warning tone. |
| Employee attendance info card | `resources/views/pages/employee/⚡attendance.blade.php`: multiple sessions => amber; clock-in => green; otherwise zinc | These are view-derived display conditions, not a complete `DailyAttendanceStatus` resolution. Keep distinct unless the page is migrated to the shared domain status adapter. |
| Attendance calendar data adapter | `app/Services/AttendanceCalendarService.php` maps resolved statuses to compact keys: present, review, permission, leave, sick, none; future dates map permission/leave/sick and approved scheduled overtime | This is a presentation adapter. Preserve future-date and scheduled-overtime rules. |
| Attendance calendar indicator | `resources/views/components/attendance/calendar-indicator.blade.php`: present #54B66F; review warning brown; permission sky-500; leave violet-500; sick amber-500; overtime blue-500; none slate | Hardcoded/non-semantic palette; no status text in visible dot but includes screen-reader label. |
| Attendance Flatpickr markers | `resources/css/app.css`: present success; review warning; permission sky-500; leave violet-500; sick amber-500; overtime blue-500; none muted | Uses domain-specific class hooks but raw palette for permission/leave/sick/overtime. |
| Week Strip / monthly attendance calendar | `resources/css/app.css` selected/today/hover tokens | These are date-selection states, not attendance-status colors. Do not conflate them with status tokens. |

Calendar compact keys are not persisted domain statuses. In particular, `review` corresponds to `needs_review`, `none` corresponds to `no_record`, and `overtime` is a scheduled-overtime marker condition, not a new enum case.

### 4.3 Overtime enum mappings

Sources: `app/Enums/OvertimeState.php`, `app/Enums/OvertimeApprovalStatus.php`

| Dimension | Enum case | Current `badgeColor()` | Canonical token/tone | Audit |
|---|---|---|---|---|
| Operational | Scheduled | amber | `overtime-scheduled` / warning | Aligned |
| Operational | AwaitingPhoto | amber | `overtime-awaiting-photo` / warning | Aligned |
| Operational | InProgress | blue | `overtime-in-progress` / info | Aligned |
| Operational | Completed | green | `overtime-completed` / success | Aligned |
| Operational | Cancelled | zinc | `overtime-cancelled` / neutral | Aligned |
| Operational | NeedsReview | red | `overtime-needs-review` / warning | **Mismatch:** recommend warning for review, consistent with Attendance review. |
| Approval | Pending | amber | `overtime-approval-pending` / warning | Aligned |
| Approval | Approved | green | `overtime-approval-approved` / success | Aligned |
| Approval | Rejected | red | `overtime-approval-rejected` / danger | Aligned |

### 4.4 Overtime UI usage

| Surface | Current source / mapping | Audit |
|---|---|---|
| Admin overtime queue | `resources/views/pages/admin/overtime-requests/index.blade.php` uses both enum `badgeColor()` and `label()` | Correctly renders approval and operational state separately. |
| Admin overtime detail | `resources/views/pages/admin/overtime-requests/show.blade.php` uses both enum mappings | Preserve two independent badges. |
| Employee overtime request list | `resources/views/pages/employee/overtime-requests/index.blade.php` uses both enum mappings | Preserve two independent badges. |
| Employee attendance overtime history | `resources/views/pages/employee/⚡attendance.blade.php` uses both enum mappings per overtime item | Summary state is amber when multiple requests exist; item badges use separate enum dimensions. |
| Employee attendance calendar marker | Calendar service only marks approved + Scheduled overtime dates; UI marker currently blue | Proposed alias: `overtime-scheduled` / warning. This is a calendar marker for a qualifying schedule, not a replacement for approval badge. |
| Admin request status adapter | `resources/views/components/admin/request-status-badge.blade.php` forwards `badgeColor()` and `label()` | Generic enum adapter; keep generic and avoid embedding domain-specific color rules here. |

## 5. Ownership and target architecture

| Layer | Owner | Responsibility |
|---|---|---|
| Domain identity and labels | `app/Enums/DailyAttendanceStatus.php`, `OvertimeState.php`, `OvertimeApprovalStatus.php` | Stable persisted values and canonical labels. |
| Domain-to-token mapping | `App\\Presentation\\DomainStatusPresentation` | Maps each enum case to its unique domain token and generic semantic tone; enum compatibility methods delegate here. |
| Semantic palette and theme | `resources/css/app.css` | Light/Dark token values and semantic aliases. |
| Generic badge | `resources/views/components/ui/badge.blade.php` | Render generic semantic tone only; no business enums. |
| Domain composition | attendance/admin/employee components and page view models | Supply the correct domain status token/label; do not recreate mapping. |
| Calendar data | `AttendanceCalendarService` | Convert resolved domain states and schedule facts to compact calendar marker keys. |
| Calendar marker UI | `x-attendance.calendar-indicator` and Flatpickr marker CSS | Render tokenized marker and accessible status label. |

Do not move domain classification into Blade or into `x-ui.badge`. Do not change status values, transition logic, correction choices, approval rules, timezone attribution, or overtime scheduling behavior as part of token adoption.

## 6. Migration checklist

- [x] Add Light/Dark CSS aliases for badge surfaces and use existing semantic roles for status markers.
- [x] Define `DomainStatusPresentation::{attendance,overtimeOperational,overtimeApproval}()`; enums expose `badgeColor()` and `presentationToken()` as compatibility APIs.
- [x] Keep `x-ui.badge` generic; translate semantic tones to supported Flux colors without embedding domain enums.
- [x] Migrate Admin dashboard status mapping.
- [x] Migrate Admin daily employee card accent and review note.
- [ ] Migrate Employee attendance info-card status presentation where it represents a canonical domain status; preserve the multiple-session exception.
- [x] Migrate attendance calendar indicator.
- [x] Migrate Flatpickr attendance markers.
- [x] Migrate overtime queue/detail and employee overtime badges to domain tones/tokens without merging approval and operational state.
- [x] Add focused tests for every enum case and calendar marker presentation.
- [ ] Verify Light and Dark badge/marker contrast; verify dot-only markers have accessible labels.
- [ ] Search for remaining duplicated status maps, raw palette classes, and hex values; document justified exceptions.
- [ ] Update `DESIGN.md`, `docs/ui/UX-CONTRACT.md`, and component ownership documentation if the adapter contract changes.
- [ ] Record test/build/browser evidence against the resulting commit. Do not mark browser QA complete without execution evidence.

## 7. Audit limitations and confidence

- This is a source-level audit of the named branch and repository search results, not a browser-computed style audit.
- No browser visual QA, local test suite, PHPStan, Pint, or build was run as part of this documentation pass.
- No `Late` / `Telat` status is in V1 web scope, per explicit product-owner decision. Future inclusion requires a separately scoped product/domain decision.
- Leave-request approval statuses are outside the three approved namespaces. They remain owned by `LeaveRequestStatus`; do not silently reuse overtime approval tokens for leave.
- Other unrelated status domains (employee active status, correction workflow, notification status, etc.) are not included in this registry and should be added only through a separate scoped audit.

## 8. Audit source inventory

- `app/Enums/DailyAttendanceStatus.php`
- `app/Enums/OvertimeState.php`
- `app/Enums/OvertimeApprovalStatus.php`
- `app/Services/AttendanceCalendarService.php`
- `resources/views/components/ui/badge.blade.php`
- `resources/views/components/attendance/calendar-indicator.blade.php`
- `resources/views/components/attendance/info-card.blade.php`
- `resources/views/components/admin/attendance/daily-employee-card.blade.php`
- `resources/views/components/admin/request-status-badge.blade.php`
- `resources/views/pages/dashboard.blade.php`
- `resources/views/pages/employee/⚡attendance.blade.php`
- `resources/views/pages/admin/overtime-requests/index.blade.php`
- `resources/views/pages/admin/overtime-requests/show.blade.php`
- `resources/views/pages/employee/overtime-requests/index.blade.php`
- `resources/css/app.css`
- `DESIGN.md`
- `docs/ui/EMPLOYEE-DASHBOARD-DATA-CONTRACT.md`
- `docs/ui/EMPLOYEE-ATTENDANCE-CALENDAR-V1.md`
- `docs/attendance-phase-2-audit.md`
