# Koreksi Absensi Bagian 1 — Sisa Pekerjaan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Selesaikan sisa implementasi fitur Koreksi Absensi Bagian 1: handler `ForgotOvertimeStart`, hapus blokir Clock Out di store, set kind `ForgotOvertimeStart` untuk `overtime_start`, dan tambah tests.

**Architecture:** Tiga perubahan kecil yang saling terkait di dua controller/action, tanpa migrasi atau route baru. Semua infrastruktur (timeline, side effects, approve handler, exports, reporting, repair command) sudah ada.

**Tech Stack:** PHP 8.5, Laravel, Pest.

**Spec:** `docs/superpowers/specs/desain-koreksi-absensi.md` dan `docs/superpowers/plans/instruksi-hermes-koreksi-absensi-bagian-1.md`

## Global Constraints

- Jangan ubah `routes/web.php`, migrasi, dependensi.
- Jangan ubah alur absen normal (`RecordAttendance`, `ConfirmOvertimeStart`, `CreateOvertimeRequest`).
- Teks UI Indonesia dalam `__()`. Tanpa browser/screenshot; verifikasi lewat uji.
- Satu tugas = satu commit lokal; jangan push.
- `recorded_at` event asli tidak pernah diubah; jam efektif datang dari `approvedCorrection`.

## Review Focus

- `ForgotOvertimeStart` correction dapat diajukan dan disetujui tanpa blokir "sudah memiliki Clock Out".
- Admin menyetujui koreksi `overtime_start` via `ApproveTimeCorrection` (handler mapping).
- `recorded_at` event asli tidak berubah setelah koreksi disetujui.

---

### Task 1: Handler `ForgotOvertimeStart` di `ApproveAttendanceCorrection`

**Files:**
- Modify: `app/Actions/Attendance/ApproveAttendanceCorrection.php:84-91`

**Interfaces:**
- Consumes: `AttendanceCorrectionKind::ForgotOvertimeStart`
- Produces: `app(ApproveTimeCorrection::class)` (sudah menangani `AttendanceType::OvertimeStart`)

- [ ] **Step 1: Tambah case `ForgotOvertimeStart` → `ApproveTimeCorrection` di `handlerFor()`**

```php
AttendanceCorrectionKind::ForgotOvertimeStart => app(ApproveTimeCorrection::class),
```

- [ ] **Step 2: Jalankan tests terkait untuk memastikan tidak ada regresi**

Run: `php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php`

Expected: semua tests lulus

- [ ] **Step 3: Commit**

```bash
git add app/Actions/Attendance/ApproveAttendanceCorrection.php
git commit -m "feat(koreksi): tambah handler ForgotOvertimeStart di ApproveAttendanceCorrection"
```

---

### Task 2: Hapus blokir Clock Out + set kind `ForgotOvertimeStart` di `store()`

**Files:**
- Modify: `app/Http/Controllers/AttendanceCorrectionController.php:96-103`
- Modify: `app/Http/Controllers/AttendanceCorrectionController.php:128`

**Interfaces:**
- Consumes: request `requested_type` incl. `overtime_start`
- Produces: `AttendanceCorrection` dengan kind `ForgotOvertimeStart` untuk `overtime_start`

- [ ] **Step 1: Hapus blokir "Sesi ini sudah memiliki Clock Out" untuk forgot clock out dan koreksi Clock Out yang sudah ada**

Hapus baris 96-99 (`if ($record === null)` blok dengan abort_if Clock Out) dan baris 101-103 (`if ($record !== null && $record->type === ClockOut)` blok). Sisa cek "sesi tidak lagi terbuka" (baris 98) tetap untuk forgot clock out.

- [ ] **Step 2: Set kind `ForgotOvertimeStart` untuk `requested_type` = `overtime_start` di baris 128**

```php
'kind' => match ($data['requested_type']) {
    AttendanceType::OvertimeStart->value => AttendanceCorrectionKind::ForgotOvertimeStart,
    default => $record !== null ? AttendanceCorrectionKind::TimeCorrection : AttendanceCorrectionKind::ForgotClockOut,
},
```

- [ ] **Step 3: Jalankan tests terkait**

Run: `php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php`

Expected: semua tests lulus

- [ ] **Step 4: Commit**

```bash
git add app/Http/Controllers/AttendanceCorrectionController.php
git commit -m "feat(koreksi): hapus blokir Clock Out dan set kind ForgotOvertimeStart untuk overtime_start"
```

---

### Task 3: Tests untuk alur koreksi `overtime_start`

**Files:**
- Create: `tests/Feature/AttendanceOvertimeStartCorrectionTest.php` (atau tambah ke yang ada)
- Test: `tests/Feature/AttendanceOvertimeStartCorrectionTest.php`

**Interfaces:**
- Consumes: helper fungsi unik berawalan `overtimeStartCorrection...`
- Produces: test assertions

- [ ] **Step 1: Tulis test gagal (RED)**

Test: karyawan mengajukan koreksi Mulai lembur (overtime_start) untuk event yang sudah ada, validasi timeline `assertOvertimeStart` berlaku, dan kind disimpan sebagai `ForgotOvertimeStart`.

```php
it('lets an employee submit a correction for their own overtime start and stores ForgotOvertimeStart kind', function () {
    // ... setup karyawan, event OvertimeStart, kirim koreksi
    // expect redirect ke permohonan.index
    // expect correction kind = ForgotOvertimeStart
    // expect attendance_record_id terisi, session_anchor_id terisi
    // audit log attendance_correction.submitted ada
});
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal (karena belum ada implementasi yang lengkap atau baru memastikan test berjalan)**

Run: `php artisan test --compact tests/Feature/AttendanceOvertimeStartCorrectionTest.php`

Expected: test lulus setelah Task 1 & 2 selesai

- [ ] **Step 3: Implementasi sudah dilakukan di Task 1 & 2, jalankan test untuk verifikasi GREEN**

Run: `php artisan test --compact tests/Feature/AttendanceOvertimeStartCorrectionTest.php`

Expected: semua tests lulus

- [ ] **Step 4: Test approve overtime_start correction**

Test: admin menyetujui koreksi overtime_start, `effectiveRecordedAt()` berubah, `recorded_at` asli tidak berubah, `approvedCorrection` terhubung.

- [ ] **Step 5: Jalankan seluruh suite koreksi untuk memastikan tidak ada regresi**

Run: `php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/AttendanceCorrectionPrefillTest.php`

Expected: semua tests lulus

- [ ] **Step 6: Pint formatting**

Run: `vendor/bin/pint --dirty --format agent`

- [ ] **Step 7: Commit**

```bash
git add tests/Feature/AttendanceOvertimeStartCorrectionTest.php
git commit -m "test(koreksi): tambah tests untuk alur koreksi Mulai lembur (overtime_start)"
```

---

## Self-Review

- Spec coverage: semua 3 tugas tercakup. Handler ForgotOvertimeStart, hapus blokir Clock Out, kind ForgotOvertimeStart, dan tests — semua ada tugasnya.
- Step scan: setiap langkah dapat ditulis satu hal yang wajar.
- Type consistency: `AttendanceCorrectionKind::ForgotOvertimeStart` sudah ada di enum, `ApproveTimeCorrection` sudah menangani `AttendanceType::OvertimeStart`.
- Review Focus: ketiga input class tercakup oleh tests Task 3.
- Proportion: plan ringkas, sesuai dengan sisa pekerjaan kecil.

Plan siap. Silakan review dan konfirmasi eksekusi.