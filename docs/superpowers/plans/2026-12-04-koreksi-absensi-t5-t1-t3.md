# Koreksi Absensi T5-T1-T3 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Terapkan tiga perbaikan koreksi absensi (T5, T1, T3) dari spec lampiran, masing-masing sebagai satu branch dan satu commit, tanpa mengubah perilaku yang terlihat dari luar (status HTTP, pesan Bahasa Indonesia, metode yang ada).

**Architecture:** Tiga task independen yang masing-masing menyentuh subset berkas koreksi absensi. T5 mengganti `abort(422)` dengan `ValidationException` dan menghapus artefak non-kode. T1 mengekstrak validasi duplikat ke `app/Support/Attendance/TimestampCorrectionRules.php`. T3 mengintroduksi Laravel policies `AttendanceCorrectionPolicy` dan `AttendanceRecordPolicy`, lalu memasangnya ke tiga controller. Tidak ada dependensi antar task — bisa dikerjakan dalam urutan mana pun, tetapi satu branch per task.

**Tech Stack:** Laravel 13, PHP 8.5, Pest, PHPStan level 7, MariaDB, Livewire/Volt.

**Spec:** `/home/ammar/Projects/pt-sanmal-perbaikan-branch-koreksi-absensi-glm5.3.md` (T5, T1, T3 sections only)

## Global Constraints

- Tidak mengubah berkas di luar daftar yang disebutkan per task.
- Tidak menciptakan aturan bisnis baru.
- Semua string yang tampil ke pengguna dalam Bahasa Indonesia tetap sama persis (tidak diubah nama metode/kelas, tidak diubah pesan).
- Setiap task = satu branch = satu commit; jangan push tanpa persetujuan (per instruksi asli).
- Branch dasar: `fitur/tombol-koreksi-absensi`. Branch aktif saat ini `fix/rekap-harian-prioritas-tinggi` (sudah di-push) tidak dicampur dengan tugas ini.
- Jalankan verifikasi di akhir setiap task dan perbaiki kegagalan sebelum menyelesaikan task.
- `vendor/bin/pint --dirty --format agent` dijalankan setelah modifikasi PHP.
- Tidak menambah method policy untuk `DailyStatusCorrection` atau di luar cakupan (AttendanceCorrection + AttendanceRecord saja).
- T2 (baseline PHPStan) diabaikan sengaja — bukan bagian dari T5-T3.

## Review Focus

- `AttendanceCorrectionController::store()` kasus yang earlier menghasilkan halaman error 422 generik — kini harus mengembalikan 302 redirect dengan session error pada kunci field yang ditentukan, bukan halaman 422.
- `abort_unless(owner, 404)` di `AttendanceCorrectionController::cancel()` tetap dipertahankan sebagai guard not-found; `authorize('cancel')` ditambah sesudahnya.
- `self-approval` check di `ApproveAttendanceCorrection.php` (line ~33, abort 403 di dalam transaksi) tidak dihapus.
- Anchor resolution di `AdminDailyAttendanceController::correctTimestamp()` tetap `effectiveAttendanceDate()` per-bandolan PHP (T1 melarang ubah menjadi query SQL).
- Eksisting fitur tes mem asserted status kode yang sama — perubahan otorisasi dalam T3 tidak boleh mengubah status observabel kecuali tes yang secara eksplisit menguji path tidak berizin.

---

### Task T5: Quick wins — abort(422) → ValidationException + hapus artefak

**Files:**
- Modify: `app/Http/Controllers/AttendanceCorrectionController.php:store()` — ganti ~11 panggilan `abort(422, '...')` dengan `ValidationException::withMessages([...])`.
- Delete (git rm): `architecture-review-report.html`
- Delete (git rm): `mockups/admin-pengajuan-redesign.html`, lalu hapus direktori `mockups/` yang sekarang kosong.
- Modify: `scripts/build-release.sh` sekitar baris 94 — hapus entri exclusi `:!architecture-review-report.html`.
- Do NOT touch: `.codegraph`, `.hermes`, `.impeccable`, `.playwright`; `docs/superpowers/plans/*.md`.

**Interfaces:**
- Consumes: `AttendanceCorrectionController::store()` yang sudah ada (Request, DB::transaction, catch Throwable cleanup).
- Produces: validasi inline melalui `ValidationException`; kunci pesan per abort menurut spec:
  - full-day type/rule violations (~69-71) → `requested_type`, `requested_clock_out_at_local`, `timezone`
  - future time checks (~106-108) → `requested_recorded_at_local` / `requested_clock_out_at_local`
  - clock_out before clock_in (~109) → `requested_clock_out_at_local`
  - pending duplicate full day (~125) → `requested_recorded_at_local`
  - type mismatch (~135) + missing session relation (~137) → `attendance_record_id`
  - session no longer open (~151) → `session_anchor_id`
  - future time check (~155) → `requested_recorded_at_local`
  - pending duplicate (~171) → `requested_recorded_at_local`
  - JANGAN mengubah 3 `ValidationException` yang sudah ada (~73-75, ~93-95); jangan sentuh `cancel()`, `create()`, atau metode lain.

- [ ] **Step 1: Catat 11 lokasi `abort(422)` di `store()` dan kunci pesan masing-masing** (tidak menulis kode, hanya inventarisasi agar tidak terlepas).
- [ ] **Step 2: Ganti setiap `abort(422, '...')` dengan `ValidationException::withMessages([key => 'pesan sama persis'])`** di `store()`, teks Indonesia tidak diubah satu kata pun. `DB::transaction` dan `catch (\Throwable)` attachment cleanup tetap apa adanya.
- [ ] **Step 3: `git rm architecture-review-report.html` dan `git rm mockups/admin-pengajuan-redesign.html`**, lalu `rmdir mockups/` jika kosong.
- [ ] **Step 4: Edit `scripts/build-release.sh`** — hapus baris exclusi `:!architecture-review-report.html`.
- [ ] **Step 5: Jalankan verifikasi T5:** `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --no-progress`; `vendor/bin/pest tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionPrefillTest.php tests/Feature/AttendanceForgotClockOutActiveSessionTest.php tests/Feature/AttendanceOvertimeStartCorrectionTest.php`. Jika tes meng-assert halaman error 422 untuk kasus yang diubah, perbarui HANYA assertion itu (status 302 + session error untuk kunci itu), jangan lemahkan assertion lain.
- [ ] **Step 6: Commit T5.** `git add` berkas yang berubah + `git rm`; `git commit -m "refactor: koreksi pegawai pakai ValidationException + bersihkan artefak non-kode"`.

---

### Task T1: Ekstrak duplikasi validasi timeline

**Files:**
- Create: `app/Support/Attendance/TimestampCorrectionRules.php` — `final class`, tanpa dependensi konstruktor.
- Modify: `app/Actions/Attendance/ApproveTimeCorrection.php` — `approveClockIn()` memakai rule 1; `approveClockOut()` memakai rule 2.
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php:correctTimestamp()` — memakai rules 1, 2, 3 alih-rak inline versi.
- Do NOT touch: `ApproveForgotClockOut`, `ApproveForgotFullDay`, `ApproveForgotOvertimeStart`. Jangan rename method yang ada. Jangan ubah skan konflik ClockIn O(N) menjadi query SQL.

**Interfaces:**
- `assertNoClockInDateConflict(int $employeeId, int $excludedRecordId, CarbonInterface $requestedAt): void` — conflict scan (where type ClockIn, where id != excludedRecordId, ->with('approvedCorrection'), contains() bandingkan effectiveAttendanceDate()); conflict → `abort(422, 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.')`.
- `assertNoOtherClockOut(AttendanceRecord $anchor, int $excludedRecordId): void` — sessionEvents() check → `abort(422, 'Sesi sudah memiliki event Clock Out lain.')`.
- `resolveSessionAnchor(int $employeeId, AttendanceRecord $record): AttendanceRecord` — anchor query (session_anchor_id fallback self untuk ClockIn, whereColumn('session_anchor_id','id'), with('approvedCorrection'), lockForUpdate, firstOrFail).

- [ ] **Step 1: Buat `app/Support/Attendance/TimestampCorrectionRules.php`** dengan ketiga method publik di atas, implementasi dipindahkan persis dari kode yang ada (tipe pemeriksaan, urutan, status HTTP 422/403, pesan Indonesia sama persis).
- [ ] **Step 2: Ubah `ApproveTimeCorrection::approveClockIn`** agar panggil rule 1 alih-rak inline scan; `approveClockOut` panggil rule 2.
- [ ] **Step 3: Ubah `AdminDailyAttendanceController::correctTimestamp()`** agar pakai rules 1, 2, 3 alih-rak inline versions (anchor resolution via rule 3).
- [ ] **Step 4: Jalankan verifikasi T1:** `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --no-progress`; `vendor/bin/pest tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceOvertimeStartCorrectionTest.php tests/Feature/AttendanceForgotClockOutActiveSessionTest.php`.
- [ ] **Step 5: Commit T1.** `git commit -m "refactor: ekstrak validasi timestamp koreksi ke TimestampCorrectionRules"`.

---

### Task T3: AttendanceCorrectionPolicy

**Files:**
- Create: `app/Policies/AttendanceCorrectionPolicy.php`
- Create: `app/Policies/AttendanceRecordPolicy.php`
- Modify: `app/Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php`
- Modify: `app/Http/Controllers/AttendanceCorrectionController.php:cancel()`
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php:correctTimestamp()`
- Do NOT remove: self-approval check di `app/Actions/Attendance/ApproveAttendanceCorrection.php` (line ~33, abort 403).
- Do NOT add: method policy untuk `DailyStatusCorrection` atau di luar cakupan.

**Interfaces:**
- `AttendanceCorrectionPolicy::view(User $user, AttendanceCorrection $correction): bool` → `$user->isManager() || $correction->employee->user_id === $user->id`.
- `AttendanceCorrectionPolicy::viewAttachment(User $user, AttendanceCorrection $correction): bool` → `$user->isManager()`.
- `AttendanceCorrectionPolicy::decide(User $user, AttendanceCorrection $correction): bool` → `$user->isManager()`.
- `AttendanceCorrectionPolicy::cancel(User $user, AttendanceCorrection $correction): bool` → `$correction->employee->user_id === $user->id`.
- `AttendanceRecordPolicy::correctTimestamp(User $user, AttendanceRecord $record): bool` → `$user->isManager() && $record->employee->user_id !== $user->id`.
- Laravel 13 auto-discovers `App\Policies\AttendanceCorrectionPolicy` untuk `App\Models\AttendanceCorrection` — tidak perlu registrasi.

- [ ] **Step 1: Buat `app/Policies/AttendanceCorrectionPolicy.php`** dengan empat method di atas.
- [ ] **Step 2: Buat `app/Policies/AttendanceRecordPolicy.php`** dengan method `correctTimestamp` tunggal.
- [ ] **Step 3: Pasang ke `AdminAttendanceCorrectionController`:** `show()` tambah `$this->authorize('view', $attendanceCorrection)`; `attachment()` ganti `abort_unless(isManager, 403, '...')` dengan `$this->authorize('viewAttachment', $attendanceCorrection)` (pertahankan 403, string pesan sama jika diperlukan untuk tes); `decide()` tambah `$this->authorize('decide', $attendanceCorrection)` sebelum validasi.
- [ ] **Step 4: Pasang ke `AttendanceCorrectionController::cancel()`:** biarkan `abort_unless(owner, 404)` tetap, tambah `$this->authorize('cancel', $attendanceCorrection)` sesudahnya.
- [ ] **Step 5: Pasang ke `AdminDailyAttendanceController::correctTimestamp()`:** tambah `$this->authorize('correctTimestamp', $record)` sebagai pernyataan pertama, sebelum `$request->validate()`. Biarkan blok self-correction 403 yang ada di dalam transaksi (defense in depth).
- [ ] **Step 6: Jalankan verifikasi T3:** `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --no-progress`; `vendor/bin/pest tests/Feature/AdminAuthorizationTest.php tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionPrefillTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/AttendanceForgotClockOutActiveSessionTest.php`. Jika tes gagal karena otorisasi mengubah status kode, perbaiki KODE agar perilaku observabel kembali seperti semula (jangan ubah tes), kecuali tes yang secara eksplisit menguji path tidak berizin — laporkan, jangan diam-diam ubah tes.
- [ ] **Step 7: Commit T3.** `git commit -m "refactor: policy untuk koreksi absensi (AttendanceCorrection + AttendanceRecord)"`.

---

## Self-review (checklist)

- [ ] T5: semua 11 `abort(422)` di `store()` terganti `ValidationException` dengan kunci field sesuai spec; teks Indonesia sama persis; 3 `ValidationException` existing tidak disentuh; artefak dihapus + build-release.sh diperbaiki; tes T5 hijau.
- [ ] T1: `TimestampCorrectionRules.php` dibuat final tanpa konstruktor; ketiga method signature cocok spec; `ApproveTimeCorrection` dan `AdminDailyAttendanceController` memakai rules; skan konflik tetap O(N) PHP; tes T1 hijau.
- [ ] T3: kedua policy dibuat dengan method yang benar; wiring ke tiga controller sesuai spec; `abort_unless(owner,404)` di cancel tetap ada; self-approval check di action tetap ada; tidak ada policy DailyStatusCorrection; tes T3 hijau.
- [ ] Setiap task satu branch satu commit dari `fitur/tombol-koreksi-absensi`; `vendor/bin/pint --dirty --format agent` lulus semua task; `vendor/bin/phpstan analyse --no-progress` lulus semua task.

Plan disimpan. Silakan tinjau rencana ini. Apakah rencana menangkap apa yang Anda inginkan, dan pendekatan eksekusi mana yang ingin Anda gunakan?

- **Subagent-driven** — subagent baru mengimplementasikan setiap task dan reviewer segar memeriksa sebelum task berikutnya, lalu review seluruh branch di akhir. Menyeluruh; biaya konteks segar per task dan per review.
- **Native** — saya mengimplementasikan setiap task sendiri dalam sesi ini, lalu satu reviewer segar pada model terampai memeriksa seluruh branch di akhir. Termurah dan tercepat; review independen baru di akhir.

Untuk rencana ini saya merekomendasikan **Native**, karena tiga task independen dan antarmuka antar task tidak saling bergantung (tidak ada task yang menunggu output task lain), sehingga kesalahan yang terkirim relatif rendah dan setiap task memiliki verifikasi tes sendiri. Apakah rencana ini capture apa yang Anda inginkan, dan pendekatan eksekusi mana yang ingin kami gunakan?
