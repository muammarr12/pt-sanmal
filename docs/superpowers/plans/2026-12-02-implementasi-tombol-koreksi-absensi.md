# Implementasi Tombol Koreksi Absensi dari Riwayat Absensi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tambah tombol "Ajukan koreksi absensi" di footer modal detail riwayat absensi, buka form pratinjau dengan event sudah terpilih dan waktu sudah terisi, serta perbaiki alur koreksi (abort 422 → pesan form, validasi urutan sesi, batas lampiran 2 MB, notifikasi keputusan, catatan penolakan, teks modal) sesuai spec.

**Architecture:** Backend Laravel (controller + view + notification) tanpa route baru, tanpa model baru, tanpa enum baru. Bagian 1 menambahkan 3 variabel ke `AttendanceHistoryController::index`, footer modal di Blade, `create()` yang ditulis ulang, dan view form yang ditimpa. Bagian 2 mengubah `store()`/`cancel()`/`decide()`, notifikasi, dan menambahkan helper `ValidationFromAbort`. Semua tahap diakhiri dengan verifikasi perintah yang tercantum di spec.

**Tech Stack:** PHP 8.5 (Laravel), Blade + Alpine.js + FluxUI, Pest/PHPUnit, Pint.

**Spec:** `docs/superpowers/plans/instruksi-hermes-tombol-koreksi-absensi.md` (Bagian 1 dan Bagian 2)

## Global Constraints

- Tidak boleh menyentuh `routes/web.php`, model, enum, atau migrasi (dua bagian).
- Bagian 1: jangan ubah `store()`, `cancel()`, controller/view admin. Bagian 2: boleh ubah `store()`, `cancel()`, dan file dalam tabel 2.2 spec.
- Teks UI Indonesia selalu dibungkus `__()`; salin teks baru persis seperti tabel 2.1 spec.
- Format input waktu: `Y-m-d\TH:i` (backslash literal). Kompresi foto di browser via `data-*`/`x-data`, tidak ada `{{` di dalam `x-data`.
- Pintu akses tidak valid → 404. Akses langsung tanpa parameter → form lama utuh tanpa perubahan.
- Setiap tahap divalidasi perintahnya sebelum melanjutnya; maksimal 2 kali perbaikan per tahap, bila masih gagal berhenti dan laporkan error lengkap.

## Review Focus

1. Event `overtime_start`: tombol/footer tidak tampil, dan akses langsung ke create dengan `record` bertipe itu → 404.
2. Sesi terbuka (belum Clock Out) tanpa pengajuan lupa-pulang pending: tombol tambahan "Lupa absen pulang" muncul.
3. Pengajuan dengan waktu di masa depan atau bentrok dengan sesi lain: kembali ke form dengan error session, bukan halaman 422.
4. Lampiran > 2 MB: kompresi di browser, jika masih melebihi → error `attachment` dari server; file asli tetap terpilih jika kompresi gagal.
5. Admin menolak dengan catatan kosong atau < 5 karakter: gagal dengan pesan spesifik, status tetap `Pending`; notifikasi pegawai mengandung catatan penolakan dan `decision = rejected`.

---

### Task 1: Backend riwayat — `AttendanceHistoryController.php`

**Files:**
- Modify: `app/Http/Controllers/AttendanceHistoryController.php`

**Interfaces:**
- Consumes: `AttendanceCorrection`, `AttendanceCorrectionStatus::Pending`, `AttendanceSessionQuery::openSession($employee)` (semua sudah diimpor).
- Produces: 3 variabel view baru — `pendingRecordIds`, `pendingForgotSessionIds`, `openSessionId`.

- [ ] **Step 1: Tambah 3 `use` di atas file** (`AttendanceCorrectionStatus`, `AttendanceCorrection`, `AttendanceSessionQuery`) per 1a spec.
- [ ] **Step 2: Sisipkan hitungan 3 variabel tepat sebelum `return view(...)`** per 1b spec.
- [ ] **Step 3: Tambah 3 key ke array view tepat setelah `'summary' => $summary,`** per 1c spec.
- [ ] **Step 4: Verifikasi** `php -l app/Http/Controllers/AttendanceHistoryController.php` → "No syntax errors".
- [ ] **Step 5: Commit** `feat(backend): kirim variabel koreksi pending ke view riwayat absensi`.

---

### Task 2: Modal riwayat — `riwayat-absensi/index.blade.php`

**Files:**
- Modify: `resources/views/pages/employee/riwayat-absensi/index.blade.php`

**Interfaces:**
- Consumes: `$pendingRecordIds`, `$pendingForgotSessionIds`, `$openSessionId` dari Task 1.
- Produces: key payload `correctionUrl`, `hasPendingCorrection`, `forgotClockOutUrl` di `data-event`; footer modal baru dengan `data-testid="event-correction-footer"`.

- [ ] **Step 1: Sisipkan `$canRequestCorrection` sebelum `$eventPayload = [`** per 2a spec.
- [ ] **Step 2: Tambah 3 key payload setelah `'hasCorrection' => ...`** per 2b spec.
- [ ] **Step 3: Ganti blok catatan modal dengan blok + footer baru** per 2c spec (tiga baris atas tetap, footer setelah `</div>` area scroll).
- [ ] **Step 4: Verifikasi** `php artisan view:clear && php artisan view:cache` → selesai tanpa error Blade.
- [ ] **Step 5: Commit** `feat(ui): tambah footer modal koreksi absensi di riwayat absensi`.

---

### Task 3: Controller form — `AttendanceCorrectionController::create()`

**Files:**
- Modify: `app/Http/Controllers/AttendanceCorrectionController.php`

**Interfaces:**
- Consumes: query `record` atau `session`, `AttendanceSessionQuery::openSession($employee)`.
- Produces: view `pages::employee.koreksi-absensi.create` dengan `records`, `openSession`, `selectedRecord`, `forgotSession`; 403 jika tidak aktif/tidak ada pegawai; 404 jika record bukan milik pegawai/bukan Clock In/Out, atau session bukan openSession milik pegawai.

- [ ] **Step 1: Ganti seluruh method `create()`** dengan implementasi baru dari tahap 3 spec.
- [ ] **Step 2: Verifikasi** `php -l app/Http/Controllers/AttendanceCorrectionController.php`.
- [ ] **Step 3: Commit** `refactor(backend): tulis ulang create() form koreksi absensi untuk mode pratinjau`.

---

### Task 4: View form — `koreksi-absensi/create.blade.php`

**Files:**
- Modify: `resources/views/pages/employee/koreksi-absensi/create.blade.php`

**Interfaces:**
- Consumes: `$selectedRecord`, `$forgotSession`, `$isContextual`, `$backUrl`, `$prefillLocal`, `$attachmentMaxKb`.
- Produces: 3 mode (koreksi event, lupa Clock Out, form lama), input tersembunyi `requested_type`/`attendance_record_id`/`session_anchor_id`, kartu ringkasan event, input waktu terisi, tanpa dropdown di mode 1 dan 2.

- [ ] **Step 1: Timpa seluruh isi file** dengan isi baru dari tahap 4 spec (perhatikan backslash literal di `Y-m-d\TH:i`).
- [ ] **Step 2: Verifikasi** `php artisan view:clear && php artisan view:cache` → bersih.
- [ ] **Step 3: Commit** `feat(ui): timpa view form koreksi absensi dengan mode pratinjau dan lupa Clock Out`.

---

### Task 5: Test pratinjau — `AttendanceCorrectionPrefillTest.php`

**Files:**
- Create: `tests/Feature/AttendanceCorrectionPrefillTest.php`

**Interfaces:**
- Consumes: gaya test dari `AttendanceCorrectionWorkflowTest.php` (Pest/PHPUnit, factory, user/pegawai aktif, Clock In/Out/sesi terbuka).
- Produces: 10 skenario T1–T10 dengan helper `$decodePayloads`; event dalam rentang riwayat bulan ini.

- [ ] **Step 1: Baca `AttendanceCorrectionWorkflowTest.php`** dan tiru gaya (factory, pembuatan user/pegawai, Clock In/Out/sesi terbuka).
- [ ] **Step 2: Buat test file baru** dengan T1–T10 per tabel tahap 5 spec.
- [ ] **Step 3: Verifikasi** `php artisan test --filter=AttendanceCorrectionPrefillTest` → hijau.
- [ ] **Step 4: Commit** `test: tambah test pratinjau form koreksi absensi`.

---

### Task 6: Verifikasi akhir Bagian 1

**Files:**
- (Tidak ada file baru; semua file dari Task 1–5)

- [ ] **Step 1: `vendor/bin/pint --dirty`** → rapi tanpa error baru.
- [ ] **Step 2: `php artisan view:clear && php artisan view:cache`** → bersih.
- [ ] **Step 3: `php artisan route:list --name=koreksi-absensi`** → `create`, `store`, `cancel` tetap tampil, tidak berubah.
- [ ] **Step 4: `php artisan test --filter=AttendanceCorrection`** → hijau (termasuk `AttendanceCorrectionWorkflowTest` lama tanpa diubah).
- [ ] **Step 5: `php artisan test`** → seluruh suite hijau.
- [ ] **Step 6: Commit** `chore: verifikasi akhir Bagian 1 (pint, cache, route, test)`.
- [ ] **Catatan tidak bisa diverifikasi tanpa UI:** tampilan footer modal di dasar modal, klik tombol membuka form dengan event terpilih dan waktu terisi.

---

### Task 7: Helper `ValidationFromAbort` (Bagian 2.A)

**Files:**
- Create: `app/Support/Attendance/ValidationFromAbort.php`

**Interfaces:**
- Consumes: `callable $callback`, `string $field`.
- Produces: hasil callback, atau `ValidationException` dengan pesan dari `HttpExceptionInterface` status 422; status lain dilempar ulang.

- [ ] **Step 1: Buat file baru** dengan isi persis tahap 2.A spec.
- [ ] **Step 2: Verifikasi** `php -l app/Support/Attendance/ValidationFromAbort.php`.
- [ ] **Step 3: Commit** `feat(backend): tambah helper ubah abort 422 menjadi ValidationException`.

---

### Task 8: Controller store/cancel + konstanta (Bagian 2.B)

**Files:**
- Modify: `app/Http/Controllers/AttendanceCorrectionController.php`

**Interfaces:**
- Consumes: `AttendanceSessionTimeline`, `ValidationFromAbort`, konstanta `ATTACHMENT_MAX_KB = 2048`.
- Produces: `store()` tanpa `abort(...422...)`, dengan validasi urutan sesi dan batas lampiran; `cancel()` mengembalikan boolean dari transaksi dan pesan error session jika status bukan `Pending`.

- [ ] **Step 1: Tambah 2 `use`** (`AttendanceSessionTimeline`, `ValidationFromAbort`).
- [ ] **Step 2: Tambah konstanta `ATTACHMENT_MAX_KB = 2048`** setelah `class ... {`.
- [ ] **Step 3: Ubah `create()`** — return array dengan `attachmentMaxKb`.
- [ ] **Step 4: Tulis ulang seluruh `store()`** per tahap 2.B (semua `abort_if/abort_unless(... 422 ...)` → `$this->fail(...)`, validasi urutan sesi, konstanta lampiran).
- [ ] **Step 5: Tulis ulang seluruh `cancel()`** per tahap 2.B.
- [ ] **Step 6: Tambah 2 private method** (`fail`, `assertTimelineIsValid`) di akhir class.
- [ ] **Step 7: Verifikasi** `php -l ...Controller.php` dan `grep -n "422" ...` → tidak ada baris.
- [ ] **Step 8: Commit** `refactor(backend): hilangkan abort 422 di store/cancel, tambah validasi urutan sesi dan konstanta lampiran`.

---

### Task 9: Keputusan admin — `AdminAttendanceCorrectionController::decide()`

**Files:**
- Modify: `app/Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php`

**Interfaces:**
- Consumes: `ValidationFromAbort`, `ApproveAttendanceCorrection` action (tidak diubah).
- Produces: validasi `review_note` (wajib min 5 saat tolak), `ValidationFromAbort::run` di sekitar `$approveCorrection->handle`, redirect dengan status.

- [ ] **Step 1: Tambah `use App\Support\Attendance\ValidationFromAbort;`**.
- [ ] **Step 2: Tulis ulang seluruh `decide()`** per tahap 2.C spec.
- [ ] **Step 3: Verifikasi** `php -l ...AdminAttendanceCorrectionController.php`.
- [ ] **Step 4: Commit** `refactor(backend): ubah decide() admin pakai ValidationFromAbort dan validasi catatan penolakan`.

---

### Task 10: Notifikasi + satu baris AdminDailyAttendanceController (Bagian 2.D)

**Files:**
- Modify: `app/Notifications/AttendanceCorrectedNotification.php` (timpa seluruh isi)
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php` (satu baris `notify` di `correctTimestamp`, tambahkan `direct: true`)

**Interfaces:**
- Notifikasi: `approved` → judul/isi disetujui dengan waktu dan catatan; `rejected` → judul/isi ditolak dengan catatan; `null` (direct/status harian) → teks lama.
- `direct: true` memaksa teks lama untuk koreksi langsung admin.

- [ ] **Step 1: Timpa isi `AttendanceCorrectedNotification.php`** per tahap 2.D1 spec (match decision, message per decision, `decision()`, `requestedTimeLocal()`).
- [ ] **Step 2: Ubah satu baris `notify` di `correctTimestamp`** per tahap 2.D2 spec (baris `correctDailyStatus` jangan diubah).
- [ ] **Step 3: Verifikasi** `php -l` pada kedua file.
- [ ] **Step 4: Commit** `refactor(backend): notifikasi keputusan koreksi per status dan flag koreksi langsung admin`.

---

### Task 11: Perubahan view (Bagian 2.E)

**Files:**
- Modify: `resources/views/pages/employee/koreksi-absensi/create.blade.php` (E1: kompresi + deskripsi lampiran)
- Modify: `resources/views/pages/admin/pengajuan/show/koreksi-absensi.blade.php` (E2: label catatan)
- Modify: `resources/views/pages/employee/riwayat-absensi/index.blade.php` (E3: teks modal)

**Interfaces:**
- E1: `x-ui.card` dengan `data-max-kb`, `data-msg-compressed`, `data-msg-too-big`; `x-data` tanpa `{{`; input lampiran dengan `x-on:change` dan pesan abu-abu/merah.
- E2: label `Catatan (wajib jika menolak)` + deskripsi.
- E3: teks modal `Waktu ini sudah disesuaikan melalui koreksi absensi yang disetujui...`.

- [ ] **Step 1: E1a — ubah `<x-ui.card ...>`** tambahkan atribut `data-*` dan `x-data` kompresi per spec (tidak ada `{{` di dalam `x-data`).
- [ ] **Step 2: E1b — ganti blok input lampiran** dengan deskripsi 2 MB + pesan kompresi per spec.
- [ ] **Step 3: E2 — ganti label catatan admin** per spec.
- [ ] **Step 4: E3 — ganti teks modal riwayat** per spec.
- [ ] **Step 5: Verifikasi** `php artisan view:clear && php artisan view:cache` → bersih.
- [ ] **Step 6: Commit** `feat(ui): kompresi lampiran, label catatan admin, teks modal riwayat`.

---

### Task 12: Perubahan dan tambah test (Bagian 2.F)

**Files:**
- Modify: `tests/Feature/AttendanceCorrectionWorkflowTest.php`

**Interfaces:**
- Consumes: helper `correctionEmployeeUser()`, `correctionAdminUser()`, `correctionClockIn()` (sudah ada); tambah helper `correctionRecord()` dan `correctionPending()`.
- Produces: 4 test lama diubah (N-1..N-4 analog), 11 test baru (N5–N15 analog) mencakup waktu sebelum Clock In, masa depan, bentrok sesi, tanggal bentrok, input tidak hilang, penolakan tanpa catatan/pendek, penolakan valid, notifikasi ditolak, disetujui, koreksi langsung admin, teks modal riwayat, label catatan admin.

- [ ] **Step 1: Pastikan `use Illuminate\Support\Carbon;` ada** di import atas file.
- [ ] **Step 2: Ubah 4 test lama** per tabel F1 spec (`assertUnprocessable` → error session/redirect; attachment 1 MB → 2 MB).
- [ ] **Step 3: Tambah helper `correctionRecord()` dan `correctionPending()`** di bawah helper yang ada.
- [ ] **Step 4: Tambah test baru N1–N15** per tabel F2 spec di akhir file.
- [ ] **Step 5: Verifikasi** `php artisan test --filter=AttendanceCorrection` → hijau.
- [ ] **Step 6: Commit** `test: ubah 4 test lama + tambah tes alur koreksi (batas lampiran, urutan sesi, notifikasi)`.

---

### Task 13: Verifikasi akhir Bagian 2

**Files:**
- (Semua file dari Task 1–12)

- [ ] **Step 1: `vendor/bin/pint --dirty`** → rapi.
- [ ] **Step 2: `php artisan view:clear && php artisan view:cache`** → bersih.
- [ ] **Step 3: `grep -n "422" app/Http/Controllers/AttendanceCorrectionController.php`** → tidak ada output.
- [ ] **Step 4: `php artisan test --filter=AttendanceCorrection`** → hijau.
- [ ] **Step 5: `php artisan test`** → seluruh suite hijau; jika test lain gagal karena penolakan tanpa catatan, tambahkan `review_note` dan laporkan nama test.
- [ ] **Step 6: Commit** `chore: verifikasi akhir Bagian 2 (pint, cache, grep 422, test)`.
- [ ] **Catatan tidak bisa diverifikasi tanpa UI:** kompresi foto di browser, pesan error callout merah dengan isian tidak hilang, tampilan "Catatan (wajib jika menolak)" di halaman detail admin, notifikasi "ditolak" lengkap catatan di halaman Notifikasi pegawai.

---

**Eksekusi:** rencana ini siap dikerjakan secara berurutan (Task 1–6 untuk Bagian 1, commit terpisah, lalu Task 7–13 untuk Bagian 2). Silakan konfirmasi apakah rencana ini sudah menangkap apa yang Anda inginkan, dan metode eksekusi yang Anda pilih (saya implementasikan sendiri di sesi ini dengan satu review di akhir, atau subagent-driven dengan review per tugas).