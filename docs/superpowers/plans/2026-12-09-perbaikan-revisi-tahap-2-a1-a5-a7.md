# Perbaikan Revisi Tahap 2 (A1, A5–A7) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membatasi proxy dan host tepercaya, melindungi properti kalender Livewire dari input klien yang tidak valid, membatasi rentang ekspor, dan mendokumentasikan konfigurasi environment aplikasi.

**Architecture:** Daftar proxy dan pola host tepercaya dibaca dari konfigurasi Laravel agar nilai environment tetap berada dalam berkas `config/` dan dapat digunakan dengan konfigurasi cache. Nilai tanggal kalender divalidasi dengan parser ketat yang sudah ada pada `AttendancePage`; ekspor rentang memakai batas maksimal 366 tanggal inklusif. `.env.example` mendokumentasikan seluruh variabel environment yang dipakai konfigurasi aplikasi dengan nilai aman dan tanpa kredensial nyata.

**Tech Stack:** PHP 8.5, Laravel 13.45, Livewire 4.4, Pest 5.

**Status:** Task A1, A5, A6, dan A7 selesai di workspace dan telah diverifikasi. `TRUSTED_PROXIES` untuk server produksi tetap harus diisi sesuai topologi deployment.

**Spec:** `docs/superpowers/specs/2026-12-09-perbaikan revisi.md` (butir A1, A5–A7). A2–A4 telah dikerjakan pada plan tahap 1.

## Global Constraints

- Tidak menambah package atau dependency.
- Jangan mempercayai proxy dengan wildcard. Daftar proxy harus mengikuti jalur jaringan deployment yang nyata; jika aplikasi menerima koneksi langsung, daftar proxy tepercaya kosong.
- `APP_TRUSTED_HOST` berisi hostname aplikasi; ubah menjadi pola yang dibatasi dan di-escape sebelum diberikan ke middleware Laravel karena pola host diperlakukan sebagai regular expression.
- Panggil `env()` hanya dari berkas `config/`; bootstrap membaca nilai yang sudah diproses melalui `config()`.
- Batas ekspor adalah maksimal 366 tanggal inklusif; `from` dan `to` tetap harus berupa tanggal valid dan `to` tidak boleh sebelum `from`.
- `.env.example` tidak boleh memuat rahasia, token, password sungguhan, atau salinan dari `.env` lokal/produksi.

## Review Focus

1. Request langsung dengan `X-Forwarded-For` palsu tidak dapat mengganti IP klien efektif atau menghindari limiter; request melalui proxy yang memang dipercaya tetap memperoleh IP klien yang diteruskan. (Task 1)
2. Host yang diizinkan diterima, host tak dikenal ditolak, dan tautan absolut aplikasi tetap menggunakan domain yang diizinkan. (Task 1)
3. Klien tidak dapat mengubah `todayDate`; tanggal kalender mustahil/tidak sesuai format menghasilkan penolakan 422, bukan exception 500. (Task 2)
4. Rentang ekspor 366 tanggal diterima, sedangkan 367 tanggal, tanggal terbalik, dan format tidak valid ditolak. (Task 3)
5. `.env.example` memuat seluruh kunci yang dirujuk dari konfigurasi dengan nilai aman, tanpa nilai rahasia. (Task 4)

---

### Task 1: Konfigurasi Proxy, Host, dan Contoh Environment (A1 dan A7)

**Files:**
- Modify: `bootstrap/app.php`
- Modify: `config/sanmal.php`
- Create: `.env.example`
- Test: feature test baru untuk trusted proxy/host atau suite konfigurasi middleware yang sudah ada

- [x] Tetapkan default fail-closed: daftar proxy kosong sampai operator memasukkan alamat proxy deployment yang benar; gunakan hostname dari `APP_TRUSTED_HOST` atau `APP_URL`. Nilai produksi tidak ditebak atau ditanam di repo.
- [x] Tambahkan nilai konfigurasi pada `config/sanmal.php` untuk daftar `TRUSTED_PROXIES` berbentuk comma-separated dan pola hostname dari `APP_TRUSTED_HOST`. Escape hostname dan ikat pola ke awal/akhir agar hanya hostname itu yang cocok.
- [x] Ubah `bootstrap/app.php` agar middleware host membaca `config('sanmal.trusted_host_pattern')`; proxy trusted ditetapkan setelah konfigurasi termuat melalui `AppServiceProvider`. Wildcard `at: '*'` sudah dihapus.
- [x] Sediakan `.env.example` yang mencantumkan seluruh pemanggilan `env()` pada `config/*.php`, termasuk key opsional yang didokumentasikan lewat baris komentar.
- [x] Gunakan contoh aman: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=` untuk koneksi langsung/no proxy, dan hostname placeholder untuk `APP_TRUSTED_HOST`. Nilai rahasia kosong atau contoh non-rahasia.
- [x] Tambahkan dan jalankan pengujian middleware: header IP palsu dari koneksi tak tepercaya diabaikan, proxy tepercaya meneruskan IP, host tak dikenal ditolak, dan host resmi diterima.
- [x] Tambahkan dan jalankan pengujian limiter login bahwa pergantian `X-Forwarded-For` dari koneksi langsung tidak menghindari batas 5 percobaan per menit untuk email yang sama.
- [x] Verifikasi konfigurasi saat config cache aktif dan cocokkan seluruh key environment yang dirujuk konfigurasi; 173 key tercakup setelah menambahkan `SESSION_COOKIE` ke contoh.

**Catatan verifikasi host:** `TrustHosts` melewati pemeriksaan saat aplikasi berjalan dalam environment `testing`. Karena itu, tes host memanggil middleware secara langsung dengan bypass tersebut dinonaktifkan; tes memverifikasi hostname resmi diterima dan hostname asing melempar `SuspiciousOperationException`.

**Catatan deployment:** Karena alamat proxy produksi tidak tersedia di repo, konfigurasi memakai daftar kosong sebagai default fail-closed. Isi `TRUSTED_PROXIES` di environment deployment hanya setelah alamat proxy sebenarnya diketahui.

**Rujukan API:** [Laravel 13 HTTP Requests — Trusted Proxies dan Trusted Hosts](https://laravel.com/php/docs/13.x/requests), [Laravel 13 Configuration — Environment Configuration](https://laravel.com/php/docs/13.x/configuration).

### Task 2: Kunci dan Validasi Properti Kalender Livewire (A5)

**Files:**
- Modify: `app/Livewire/Employee/AttendancePage.php`
- Test: `tests/Feature/EmployeeAttendancePageTest.php`

- [x] Tambahkan pengujian bahwa manipulasi `todayDate` dari klien Livewire ditolak dan nilai server tetap menjadi sumber tanggal hari ini.
- [x] Tambahkan pengujian bahwa `selectedDate` menerima tanggal kalender valid dan menolak format salah atau tanggal mustahil dengan 422, tanpa 500.
- [x] Tambahkan pengujian setara untuk `calendarMonth` dengan format state yang dipakai komponen saat ini (`Y-m-d`, harus tanggal pertama bulan) dan nilai yang valid.
- [x] Tandai `todayDate` dengan `#[Locked]` dari `Livewire\Attributes\Locked`.
- [x] Tambahkan hook `updatedSelectedDate()` dan `updatedCalendarMonth()` yang memakai `parseStrictCalendarValue()` yang sudah ada; tolak input tidak valid dengan 422 sebelum properti dipakai oleh computed method. Untuk `calendarMonth`, tolak tanggal yang bukan hari pertama bulan.
- [x] Jalankan tes EmployeeAttendancePage dan tes absensi terkait; hasil terakhir: 66 tes lulus, 432 assertion.

### Task 3: Batasi Rentang Ekspor Maksimal 366 Tanggal (A6)

**Files:**
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php` (`exportMonth`)
- Test: `tests/Feature/Admin/DailyAttendanceExportTest.php` dan/atau `tests/Feature/ExportRangeOptionsTest.php`

- [x] Tambahkan pengujian rentang 366 tanggal yang diterima dan rentang 367 tanggal yang ditolak dengan 422.
- [x] Tambahkan pengujian `to` sebelum `from`, tanggal tidak valid, `from` tanpa `to` (dianggap satu hari), serta `to` tanpa `from` (ditolak 422).
- [x] Validasi batas hanya untuk mode rentang eksplisit; pertahankan perilaku ekspor satu hari dan satu bulan yang menggunakan `date` atau `month`.
- [x] Terapkan batas inklusif 366 tanggal (selisih `to` dan `from` maksimal 365 hari), dengan penanganan nilai opsional tanpa memanggil `Carbon::parse()` pada nilai kosong.
- [x] Jalankan `php artisan test --compact tests/Feature/Admin/DailyAttendanceExportTest.php tests/Feature/ExportRangeOptionsTest.php`; hasil: 14 tes lulus, 61 assertion.

### Task 4: Verifikasi dan Catat Konfigurasi Environment (A7)

**Files:**
- Verify: `.env.example`
- Verify: seluruh berkas `config/*.php`

- [x] Tinjau `.env.example` untuk memastikan setiap key yang dipakai konfigurasi terwakili, nilai aman memiliki default yang sesuai, dan variabel rahasia tidak berisi kredensial nyata.
- [x] Tinjau khusus `APP_DEBUG`, cookie session, database, queue, mail, backup Google Drive, zona waktu pelaporan, batas attendance, trusted proxy, trusted host, dan bootstrap superadmin.
- [x] Pastikan petunjuk pada komentar menjelaskan nilai yang harus diganti di deployment tanpa menjadikan `.env.example` sebagai salinan environment tertentu.

**Catatan:** A8 (`RevealTemporaryPassword`) bersifat informasional dan tidak memiliki perubahan kode pada plan ini. Butir tersebut hanya meminta SOP internal menjelaskan bahwa admin dapat melihat password sementara akun yang belum aktivasi.

**Verifikasi gabungan terakhir:** Suite terdampak A1, A5, dan A6 lulus: 86 tes, 510 assertion. Full suite belum selesai pada percobaan sebelumnya karena proses tidak menghasilkan output selama lebih dari 90 detik.
