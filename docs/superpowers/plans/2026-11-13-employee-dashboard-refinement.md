# Employee Dashboard Refinement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Refine the employee dashboard's mobile density and Indonesian copy while preserving its sections, information, navigation, and attendance behavior.

**Architecture:** Keep the existing employee dashboard composition in `resources/views/pages/dashboard.blade.php`; change only presentation classes and employee-facing strings. Add focused HTTP feature assertions in the existing Pest UI test and update the existing running-session regression test without touching aggregation or domain services.

**Tech Stack:** Laravel Blade, Pest feature tests, Tailwind CSS, Flux icons, SanMal semantic design tokens.

**Spec:** `docs/superpowers/specs/2026-11-13-employee-dashboard-refinement-design.md`

## Global Constraints

- Work only on `fix/attendance-camera-location-snapshot`.
- Keep the existing section order: identity header, today's attendance, monthly summary, my requests, quick access, recent activity.
- Preserve all current information, routes, actions, attendance calculations, statuses, authorization, validation, backend data, Livewire behavior, and component contracts.
- Do not redesign the mobile bottom navigation.
- Use existing Blade/Flux/Tailwind conventions and semantic design tokens.
- Keep visible copy concise and natural Indonesian; do not expose technical clock-in/clock-out terminology.
- Keep all meaningful status, date, time, count, provisional-total, and review information unambiguous.
- If the connector-only workflow prevents running tests or formatting, report that limitation explicitly; do not claim unrun checks passed.

## Review Focus

1. **Narrow mobile width:** the three metrics must remain legible at 360px; two columns remain the fallback below the three-column breakpoint.
2. **Open attendance session:** the user must still understand they are working and must remember to record their departure.
3. **Missing clock-out:** the UI must still say the departure time has not been recorded.
4. **Provisional monthly totals and overtime review:** provisional and review states must remain visible with natural wording.
5. **Empty activity list:** the empty state must remain clear without technical event names.

---

### Task 1: Lock the employee-facing copy and responsive metric layout

**Files:**
- Modify: `tests/Feature/EmployeeDashboardUiTest.php`
- Modify: `tests/Feature/DashboardTest.php`
- Modify: `resources/views/pages/dashboard.blade.php`

**Interfaces:**
- Consumes: existing `dashboard` route and current `$employeeDashboard` presentation data.
- Produces: same route and data contract; visible employee dashboard copy and responsive metric grid only.

- [x] **Step 1: Add focused UI assertions first**
  - Add a Pest test named `employee dashboard uses concise copy and a compact responsive attendance summary`.
  - Assert the response contains `Absensi hari ini`, `Jam kerja`, `Lembur`, `Aktivitas terbaru`, `Riwayat`, and the quick action labels `Pengajuan` and `Profil`.
  - Assert the response contains the responsive class `grid-cols-2 sm:grid-cols-3`.
  - Assert the response does not contain the redundant/technical copy `Status absensi hari ini`, `Riwayat absensi`, `Profil pegawai`, `Aktivitas absensi terbaru`, or `clock-in` / `clock-out` in employee-visible content.
- [x] **Step 2: Update the existing running-session regression test**
  - In the test covering an open attendance session, assert `Anda masih bekerja` and `Jangan lupa absen pulang`.
  - Assert the old visible copy `Sesi kerja Anda masih berlangsung` and `clock-out` is absent.
  - Keep assertions for `Jam masuk`, `Jam pulang`, `Durasi kerja`, and `Sedang berjalan` or their approved concise replacements as applicable.
- [ ] **Step 3: Verify the RED state**
  - Run: `php artisan test tests/Feature/EmployeeDashboardUiTest.php tests/Feature/DashboardTest.php --filter="employee dashboard"`
  - Expected before implementation: fail on the new copy and responsive-grid assertions.
  - If local execution is unavailable through the connected workflow, record this as NOT RUN; do not fabricate a RED result.
- [x] **Step 4: Implement the minimal Blade refinement**
  - Shorten the hero heading to `Absensi hari ini`.
  - Use natural status messages: `Absensi selesai`, `Anda masih bekerja`, `Jangan lupa absen pulang`, `Absensi belum lengkap`, and concise equivalent copy for the other existing statuses.
  - Replace visible clock-in/clock-out terminology with `Jam masuk` / `Jam pulang` wording.
  - Change the three-metric grid to `grid-cols-2 sm:grid-cols-3` when three metrics are present; preserve the existing two-metric branch. Add `min-w-0`, use slightly tighter mobile padding, and reduce numeric size on the narrow layout without truncating values.
  - Keep `Belum tercatat` for a missing clock-in/out time.
  - Shorten duration labels and state copy only where meaning remains clear.
  - Remove the monthly summary subtitle; shorten `Total jam kerja` to `Jam kerja`, `Total lembur` to `Lembur`, and replace provisional/review text with concise natural Indonesian.
  - Keep `Pengajuan Saya`, remove its redundant subtitle, and shorten the detail label to `Rincian`.
  - Change the application CTA to `Lihat semua` with a descriptive `aria-label`.
  - Shorten quick-action labels to `Riwayat`, `Pengajuan`, `Lembur`, and `Profil`; provide descriptive accessible names where a shortened visible label is ambiguous.
  - Change the activity heading to `Aktivitas terbaru`, link label to `Riwayat`, remove the redundant last-five subtitle, and simplify the empty state to `Belum ada aktivitas.`
  - Do not change routes, state branches, data expressions, or navigation targets.
- [ ] **Step 5: Verify GREEN and regressions**
  - Run: `php artisan test tests/Feature/EmployeeDashboardUiTest.php tests/Feature/DashboardTest.php`
  - Expected: all tests in both files pass.
  - Run: `vendor/bin/pint --test resources/views/pages/dashboard.blade.php tests/Feature/EmployeeDashboardUiTest.php tests/Feature/DashboardTest.php`
  - Expected: formatter reports no changes required.
  - If local execution is unavailable through the connected workflow, record both checks as NOT RUN and leave them for the repository owner.
- [x] **Step 6: Review the final diff**
  - Confirm only employee-branch presentation markup/copy changed in the dashboard Blade file.
  - Confirm no route, service, model, aggregation, or Livewire files changed.
  - Confirm every section remains in the original order and every prior action remains present.
- [x] **Step 7: Commit**
  - Commit the focused test and view changes with message `refine(employee): compact dashboard copy and metrics`.

---

## Self-review

- Spec coverage: all goals and non-goals map to Task 1.
- Step granularity: tests, implementation, verification, and commit are explicit.
- Interface consistency: existing dashboard route/data contract is retained.
- Review focus: narrow width, running session, missing clock-out, provisional/review state, and empty activity state are pinned in tests.
- Proportion: one cohesive Blade composition change with focused feature coverage; no unrelated component refactor.


## Execution record

- Implementation and focused test changes were written on `fix/attendance-camera-location-snapshot`.
- GitHub contents API creates one commit per file update; changes are therefore recorded across multiple focused commits rather than one local multi-file commit.
- RED/GREEN test execution: **NOT RUN**. This session has repository read/write connector access but no shell/test-runner capability. The tests were written before the production Blade change, but their failing and passing outputs cannot be observed here.
- Pint and browser/responsive visual verification: **NOT RUN** for the same environment limitation.
- Static source review: PASS for intended employee copy, responsive grid classes, accessibility labels, preserved section order, and absence of visible `clock-in` / `clock-out` wording in the employee dashboard branch.


## Follow-up refinement from mobile S screenshot

- Global document canvas now uses the page surface token; sidebar keeps its dedicated sidebar surface.
- Employee dashboard daily time metrics now reuse `x-attendance.time-summary`, preserving the attendance page's compact three-column grid, value sizing, and card treatment. Optional labels/captions/datetime semantics and a two-metric state are supported without changing the attendance page's default output.
- Recent-activity work-type badges use the same no-wrap treatment and proportionally smaller mobile padding/type, with larger sizing restored at the `sm` breakpoint.
- Added feature assertions for the page-surface shell, three-column summary, and compact no-wrap onsite badge.
- Runtime tests, Pint, browser screenshot, and the required 360px/768px/1280px visual checks remain NOT RUN in the connector-only environment.
