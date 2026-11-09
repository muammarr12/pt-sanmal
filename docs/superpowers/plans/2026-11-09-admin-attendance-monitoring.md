# Admin Kehadiran Monitoring Workspace Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun workspace Admin → Kehadiran yang menggabungkan aktivitas terbaru dengan antrean temuan persisten yang dapat ditinjau tanpa mengubah bukti absensi asli.

**Architecture:** Tambahkan domain `AttendanceFinding` yang persisten, rule detector untuk sesi terbuka lebih dari threshold konfigurasi, dan lifecycle review yang tercatat melalui audit log append-only yang sudah ada. Detector berjalan berkala dan temuan ditutup saat ClockOut tercatat; halaman Livewire Volt yang sudah ada menjadi workspace untuk menampilkan temuan dan aktivitas dengan guard serta fungsi lama tetap dipertahankan.

**Tech Stack:** PHP ^8.3, Laravel ^13.17, Livewire ^4.1 / Volt, Pest ^5, Eloquent, Laravel Scheduler, database migrations.

**Spec:** `docs/superpowers/specs/2026-11-09-admin-attendance-monitoring-design.md`

## Global Constraints

- Halaman `resources/views/pages/admin/⚡kehadiran.blade.php` tetap menggunakan guard `isManager()` untuk akses monitoring.
- Ambang 12 jam adalah konfigurasi awal yang dapat diubah, bukan konstanta permanen dan bukan batas jam kerja resmi.
- UI harus konsisten menggunakan istilah “indikasi”, “temuan”, dan “perlu ditinjau”. Hindari istilah “pelanggaran”, “terlambat”, atau “mangkir” untuk rule yang belum didukung kebijakan.
- Koreksi yang diajukan/disetujui adalah konteks audit, bukan anomali otomatis.
- Sampai kebijakan hari kerja tersedia, jangan menyimpulkan pegawai seharusnya bekerja pada tanggal tersebut.
- Gunakan zona waktu event/sesi untuk menghitung durasi dan tanggal konteks; aplikasi saat ini menggunakan Asia/Makassar sebagai default dan menyimpan timezone pada attendance record.
- Temuan tidak boleh mengubah attendance record.
- Aturan lembur tetap menggunakan domain `OvertimeRequest` yang sudah ada; hindari membuat tabel lembur kedua.
- Pertahankan fungsi filter, pagination, detail bukti, GPS, foto, ekspor, dan koreksi yang ada.
- Jangan membuat UI pengaturan jadwal atau mengaktifkan penilaian keterlambatan/ketidakhadiran sebelum kebijakan bisnis disetujui.
- Semua perubahan status temuan harus diaudit.

## Review Focus

- ClockOut disimpan bersamaan dengan detector: hasil akhir harus satu temuan yang tertutup, bukan temuan aktif yang tertinggal.
- ClockIn efektif berubah karena koreksi timestamp yang disetujui: umur sesi dihitung dari waktu efektif, sementara bukti asli tidak berubah.
- Sesi melewati tengah malam atau memiliki timezone selain timezone aplikasi: durasi dan tanggal konteks mengikuti timezone sesi.
- OvertimeRequest berada pada status approval/lifecycle yang berbeda: konteks lembur tampil akurat dan tidak menghasilkan label pelanggaran.
- Admin/superadmin versus pegawai atau role lain: hanya role yang memang berwenang dapat membaca workspace dan melakukan aksi review sesuai kontrak role yang ada.

---

### Task 1: Attendance Finding persistence and domain model

**Files:**
- Create: `database/migrations/<timestamp>_create_attendance_findings_table.php`
- Create: `app/Models/AttendanceFinding.php`
- Create: `app/Enums/AttendanceFindingStatus.php`
- Create: `app/Enums/AttendanceFindingPriority.php`
- Create: `config/attendance.php`
- Test: `tests/Feature/AttendanceFindingPersistenceTest.php`

**Interfaces:**
- Produces: `AttendanceFinding` Eloquent model with employee and session-anchor relations, status/priority casts, and a stable rule/source identity.
- Produces: `AttendanceFindingStatus` values `open`, `in_review`, `resolved`, `dismissed`.
- Produces: `AttendanceFindingPriority` values needed by the initial open-session rule (start with a single non-escalatory priority unless the overtime-context review in Task 2 justifies a second).
- Produces: `config('attendance.open_session_threshold_hours')` with default `12`.

- [ ] **Step 1: Write failing persistence tests** in `tests/Feature/AttendanceFindingPersistenceTest.php`. Assert a finding belongs to an employee and ClockIn session anchor, stores rule key/version, priority, status, snapshot, first/last detected timestamps and closure metadata, and casts enum/date/JSON fields correctly. Assert the database prevents duplicate records for the same rule and source session.
- [ ] **Step 2: Run the focused test and verify it fails.**

Run: `php artisan test tests/Feature/AttendanceFindingPersistenceTest.php`

Expected: FAIL because the finding schema/model do not exist.
- [ ] **Step 3: Implement the migration, enums, model and config.** Use a stable unique identity for `rule_key + session_anchor_id`; store the minimal explanatory snapshot as JSON; index status, rule, employee, session source and detection timestamps. Use the repository's existing Eloquent conventions and foreign-key behavior. Do not add schedule-policy tables or finding-specific reviewer history tables: the existing append-only `AuditLog` will record review history in Task 4.
- [ ] **Step 4: Run the focused test and verify it passes.**

Run: `php artisan test tests/Feature/AttendanceFindingPersistenceTest.php`

Expected: PASS; migration rollback/refresh succeeds and duplicate identity is rejected.
- [ ] **Step 5: Commit** the persistence/domain slice.

```bash
git add app/Enums/AttendanceFindingStatus.php app/Enums/AttendanceFindingPriority.php app/Models/AttendanceFinding.php config/attendance.php database/migrations tests/Feature/AttendanceFindingPersistenceTest.php
git commit -m "feat: add attendance finding domain"
```

### Task 2: Open-session finding detector

**Files:**
- Create: `app/Services/AttendanceFindingDetector.php`
- Test: `tests/Unit/AttendanceFindingDetectorTest.php`
- Modify only if required by the existing query API: `app/Models/AttendanceRecord.php`

**Interfaces:**
- Consumes: `AttendanceFinding`, `AttendanceFindingStatus`, `AttendanceFindingPriority`, `AttendanceRecord`, `OvertimeRequest`, and `config('attendance.open_session_threshold_hours')`.
- Produces: `AttendanceFindingDetector::detectOpenSessions(?CarbonInterface $now = null): int` returning the number of findings created or materially updated.
- Produces: `AttendanceFindingDetector::closeForSession(AttendanceRecord $sessionAnchor, string $reason = 'Sesi telah ditutup'): bool`.

- [ ] **Step 1: Write failing unit tests** in `tests/Unit/AttendanceFindingDetectorTest.php` for:
  - open session just below threshold does not create a finding;
  - session exactly at threshold follows the agreed “lebih dari 12 jam” condition and does not trigger until strictly greater;
  - session above threshold creates one `open` finding;
  - repeated detection updates `last_detected_at` without duplicating the finding or erasing review metadata;
  - approved timestamp correction changes the effective ClockIn used for duration but does not mutate `recorded_at`;
  - timezone Asia/Makassar and a session crossing midnight produce the correct elapsed duration/context date;
  - the existing overtime approval and lifecycle states are represented in the finding snapshot; the finding is not worded/classified as a violation;
  - a session with an effective ClockOut is not detected as open.
- [ ] **Step 2: Run the focused test and verify it fails.**

Run: `php artisan test tests/Unit/AttendanceFindingDetectorTest.php`

Expected: FAIL because the detector does not exist.
- [ ] **Step 3: Implement `AttendanceFindingDetector`.** Reuse the same open-session definition as `RecordAttendance::openSession()`; calculate duration from the effective ClockIn in the session timezone; read the threshold from config; upsert by the stable rule/session identity; preserve status, review history and first-detected time on repeat runs. Inspect `OvertimeRequest` approval and state combinations and include matching context in the snapshot. Do not suppress the finding solely because overtime exists, and do not label it as misconduct. Make detection and close operations transaction-safe and lock the session/finding rows as appropriate. When `closeForSession()` changes a finding status, append an immutable `AuditLog::record()` entry with the detector actor/context, old/new status and automatic-close reason; do not overwrite prior review entries.
- [ ] **Step 4: Add Review Focus regression tests** for the concurrent ClockOut/detector ordering and the corrected effective timestamp. Assert that a closed session cannot remain with an active finding after both operations complete.
- [ ] **Step 5: Run the focused tests and verify they pass.**

Run: `php artisan test tests/Unit/AttendanceFindingDetectorTest.php`

Expected: PASS, including repeated-run and concurrency/idempotency cases.
- [ ] **Step 6: Commit** the detector slice.

```bash
git add app/Services/AttendanceFindingDetector.php app/Models/AttendanceRecord.php tests/Unit/AttendanceFindingDetectorTest.php
git commit -m "feat: detect long-running attendance sessions"
```

### Task 3: Scheduled detection and ClockOut lifecycle integration

**Files:**
- Create: `app/Console/Commands/DetectAttendanceFindings.php`
- Modify: `routes/console.php`
- Modify: `app/Actions/RecordAttendance.php`
- Test: `tests/Feature/DetectAttendanceFindingsCommandTest.php`
- Test: `tests/Feature/RecordAttendanceFindingLifecycleTest.php`

**Interfaces:**
- Consumes: `AttendanceFindingDetector::detectOpenSessions()` and `AttendanceFindingDetector::closeForSession()`.
- Produces: Artisan command `attendance:detect-findings`, scheduled with Laravel Scheduler.
- ClockOut integration calls `closeForSession()` only after the ClockOut has been persisted and associated with its session anchor.

- [ ] **Step 1: Write failing command tests** asserting `attendance:detect-findings` invokes detection, exits successfully, and can be run repeatedly without duplicate findings.
- [ ] **Step 2: Run the focused command test and verify it fails.**

Run: `php artisan test tests/Feature/DetectAttendanceFindingsCommandTest.php`

Expected: FAIL because the command is not registered.
- [ ] **Step 3: Implement the command and schedule.** Register `attendance:detect-findings` in `routes/console.php` with `everyFiveMinutes()->withoutOverlapping()`, consistent with the existing `overtime:refresh-states` schedule. Do not make admin page visits responsible for detection.
- [ ] **Step 4: Write failing lifecycle tests** asserting saving a ClockOut closes the matching open finding with reason “Sesi telah ditutup”, records automatic closure metadata, preserves prior review/audit history, and leaves original attendance evidence untouched.
- [ ] **Step 5: Run the focused lifecycle test and verify it fails.**

Run: `php artisan test tests/Feature/RecordAttendanceFindingLifecycleTest.php`

Expected: FAIL because ClockOut does not yet close findings.
- [ ] **Step 6: Integrate close behavior into `RecordAttendance`.** Use the actual persisted ClockOut/session relationship; keep the change inside the existing transaction boundary where safe. Ensure detector and ClockOut lock/order behavior cannot leave an active finding after a completed session.
- [ ] **Step 7: Run both focused tests and verify they pass.**

Run: `php artisan test tests/Feature/DetectAttendanceFindingsCommandTest.php tests/Feature/RecordAttendanceFindingLifecycleTest.php`

Expected: PASS; repeated scheduler runs are idempotent and ClockOut closes findings.
- [ ] **Step 8: Commit** scheduler and lifecycle integration.

```bash
git add app/Console/Commands/DetectAttendanceFindings.php routes/console.php app/Actions/RecordAttendance.php tests/Feature/DetectAttendanceFindingsCommandTest.php tests/Feature/RecordAttendanceFindingLifecycleTest.php
git commit -m "feat: schedule attendance finding detection"
```

### Task 4: Finding review workflow and authorization

**Files:**
- Create: `app/Actions/ReviewAttendanceFinding.php`
- Create: `app/Policies/AttendanceFindingPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php` (only if explicit policy registration is required by the current Laravel setup)
- Test: `tests/Feature/AdminAttendanceFindingReviewTest.php`

**Interfaces:**
- Produces: `ReviewAttendanceFinding::start(AttendanceFinding $finding, User $actor): AttendanceFinding`.
- Produces: `ReviewAttendanceFinding::resolve(AttendanceFinding $finding, User $actor, string $note): AttendanceFinding`.
- Produces: `ReviewAttendanceFinding::dismiss(AttendanceFinding $finding, User $actor, string $reason): AttendanceFinding`.
- Policy authorizes review actions only for the existing admin roles confirmed by `UserRole` and the current admin authorization tests; it must not widen access beyond the existing role contract.

- [ ] **Step 1: Write failing feature tests** for authorized admin/superadmin review actions, unauthorized employee/other-role denial, allowed state transitions, mandatory dismiss reason, required resolution note, invalid transition rejection, and append-only `AuditLog` entries containing actor, old/new status, reason/note and timestamps.
- [ ] **Step 2: Run the focused test and verify it fails.**

Run: `php artisan test tests/Feature/AdminAttendanceFindingReviewTest.php`

Expected: FAIL because the review action/policy is not implemented.
- [ ] **Step 3: Implement the policy and action.** Confirm role behavior against `UserRole`, `EnsureUserHasRole`, and `tests/Feature/AdminAuthorizationTest.php`; do not infer permission from the UI. Perform transitions in a DB transaction, reject invalid transitions, and write immutable history through `AuditLog::record()`. Require a non-empty reason for `dismissed`; preserve the original finding and attendance evidence.
- [ ] **Step 4: Run the focused tests and verify they pass.**

Run: `php artisan test tests/Feature/AdminAttendanceFindingReviewTest.php`

Expected: PASS; authorization is enforced server-side and every accepted transition has an audit log.
- [ ] **Step 5: Commit** the review workflow.

```bash
git add app/Actions/ReviewAttendanceFinding.php app/Policies/AttendanceFindingPolicy.php app/Providers/AppServiceProvider.php tests/Feature/AdminAttendanceFindingReviewTest.php
git commit -m "feat: add audited attendance finding review"
```

### Task 5: Finding query and admin workspace integration

**Files:**
- Create only if the current Volt page benefits from a focused query object: `app/Queries/AdminAttendanceFindingsQuery.php`
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Modify only when required for focused reusable UI: `resources/views/components/admin/attendance-finding-*.blade.php`
- Test: `tests/Feature/AdminAttendancePageTest.php`

**Interfaces:**
- Consumes: `AttendanceFinding`, `ReviewAttendanceFinding`, and existing admin attendance page filters/query state.
- Produces: a paginated findings collection filtered only by implemented fields (status, rule, priority, date and employee); existing activity query and filters remain intact.
- Produces: Livewire actions for start review, resolve, and dismiss that delegate to the action/policy from Task 4.

- [x] **Step 1: Add failing Livewire/page tests** to `tests/Feature/AdminAttendancePageTest.php` for the findings panel, open count, empty state, status/rule/priority/date/employee filtering, detail context (ClockIn effective time, running duration, overtime context, last detection), review actions and feedback. Assert that “Belum Ada Catatan” remains separate and does not appear as a finding.
- [x] **Step 2: Run the focused page tests and verify they fail.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php`

Expected: FAIL because the workspace does not render persisted findings.
- [x] **Step 3: Implement the findings query and Volt integration.** Keep the current page header, activity filters, table/mobile cards, evidence modals, GPS/photo, export and timestamp correction flow. Add the Perlu Perhatian panel and a distinct “Belum Ada Catatan” informational state. Display “indikasi/temuan/perlu ditinjau” language only. Keep review controls connected to server-authorized actions; prevent duplicate submissions and show success/failure feedback. Keep panel query failures isolated from the existing activity list where the current Livewire structure allows it.
- [x] **Step 4: Add responsive and regression assertions.** Assert desktop and mobile content variants exist, existing activity filters still work, export/correction links remain available, and a detector/query error does not falsely render an empty successful findings result.
- [x] **Step 5: Run the focused page test and verify it passes.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php`

Expected: PASS; the new workspace and all existing attendance-page behavior coexist.
- [x] **Step 6: Commit** the workspace integration.

```bash
git add resources/views/pages/admin/⚡kehadiran.blade.php resources/views/components/admin tests/Feature/AdminAttendancePageTest.php app/Queries/AdminAttendanceFindingsQuery.php
git commit -m "feat: add admin attendance monitoring workspace"
```

### Task 6: Full regression, migration and static verification

**Files:**
- Modify tests created in Tasks 1–5 only where verification reveals a missing assertion.
- No unrelated refactors.

**Interfaces:**
- Consumes: all domain, detector, scheduler, review and workspace behavior from Tasks 1–5.
- Produces: a verified branch with regression coverage for acceptance criteria 1–12.

- [ ] **Step 1: Run focused attendance test suite.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php tests/Feature/AdminAttendanceFindingReviewTest.php tests/Feature/AttendanceFindingPersistenceTest.php tests/Feature/DetectAttendanceFindingsCommandTest.php tests/Feature/RecordAttendanceFindingLifecycleTest.php tests/Unit/AttendanceFindingDetectorTest.php`

Expected: PASS.
- [ ] **Step 2: Run the full test suite.**

Run: `php artisan test`

Expected: PASS with no regressions to attendance, overtime, leave, correction, export or authorization behavior.
- [ ] **Step 3: Run formatting and static analysis.**

Run: `composer lint:check && composer types:check`

Expected: both commands exit successfully.
- [ ] **Step 4: Verify migration safety.**

Run: `php artisan migrate:fresh --env=testing`

Expected: all migrations build a clean test schema. Also run the project's normal test database refresh path and confirm rollback behavior for the new migration.
- [ ] **Step 5: Inspect the final diff.** Confirm no attendance evidence columns are updated by detection/review; no schedule-policy UI/rules, weekend assumptions, or duplicate overtime workflow were introduced; all new routes/actions are protected; and all 12 spec acceptance criteria map to tests or verified UI behavior.
- [ ] **Step 6: Commit** any final test-only fixes separately with a test-focused commit message.

## Task 5 execution rulings and accepted additions

- **Ruling — branch continuity:** The plan's original note says to start from `feature/ui-redesign`, but the active implementation and Draft PR #31 already live on `feature/admin-attendance-monitoring`, based on `feature/ui-redesign`. Continue the existing feature branch and PR to preserve Tasks 1–4 and avoid replaying completed work. Cost if wrong: this work remains isolated until PR #31 is reviewed and integrated.
- **Accepted Task 5 addition — default date:** On first load, set `dateFrom` and `dateTo` to today's date in `Asia/Makassar`; activity and finding queries must use this server-side range. Reset returns to this WITA date. Manual historical ranges remain supported.
- **Accepted Task 5 addition — attention panel:** The Perlu Perhatian panel is collapsible, has a live count of active findings, opens by default when active findings exist or when the selected historical filter returns records, and starts collapsed when no matching records exist. Query errors open the panel and show a retry action. Use a semantic button with `aria-expanded` and `aria-controls`.
- **Accepted Task 5 addition — shared filters:** Reuse the existing date range and employee filter for findings; add only finding-specific status, rule and priority filters. This avoids duplicate filter state and keeps activity/finding scope aligned. The default WITA date is not counted as a user-added active filter; historical date selections are.
- **Accepted Task 5 addition — review feedback:** Map action validation errors to the corresponding note/reason fields, preserve the review form on server write failures, and keep action/query failure messages visible. Do not turn a failed findings query into a successful empty state.
- **Execution environment limitation:** GitHub Contents API is the available repository write path in this session; no local checkout/worktree or PHP runtime is exposed. Test-first changes are committed separately and verified through the repository's GitHub Actions CI. Local task-start/task-done scripts and a local progress ledger cannot be run here.
- **Verification substitution:** The required isolated `php artisan test tests/Feature/AdminAttendancePageTest.php` command could not be invoked directly because no local PHP runtime or Actions dispatch capability is exposed. GitHub Actions ran the full MariaDB suite and reported `Tests\\Feature\\AdminAttendancePageTest` as PASS. At run #1915 (code head `6e6ef2e250ad7cac8d7178a3431e67303807e275`), Pint and changed-code static analysis passed; focused Task 3 lifecycle tests passed (4 tests / 19 assertions); `Tests\\Feature\\AdminAttendancePageTest` passed; the full MariaDB suite reported 444 passed, 3 failed, 1 skipped. The three failures are the existing unrelated `DashboardTest` (2) and `ThemeIsLightOnlyTest` (1); SQLite was skipped because the MariaDB suite exited non-zero. Residual risk: an isolated page-test invocation could expose test-order coupling not exposed by the full-suite class run.

## Explicitly deferred milestone: Work schedule policy

Do not implement in this plan: work schedule definitions, weekdays/weekend assignments, effective-dated employee/team assignments, holiday exceptions, lateness/absence policy evaluation, or policy administration UI. This is a separate milestone after the company has approved the work-policy rules. The existing “Belum Ada Catatan” display remains informational and does not imply an expected workday.

## Execution notes

- Continue on `feature/admin-attendance-monitoring`, the active head of Draft PR #31, based on `feature/ui-redesign`; verify the PR head before each remote file update.
- In a local checkout, use an isolated worktree. In this remote-only session, no local checkout/worktree or PHP runtime is available; GitHub Contents API commits and GitHub Actions CI are the documented substitute.
- Implement task-by-task with TDD; add tests before implementation and use CI to verify the red/green transition.
- If repository inspection reveals an existing convention that materially conflicts with a path or interface above, stop and report the conflict before silently expanding scope.
