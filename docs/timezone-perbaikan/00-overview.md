# PLAN-TIMEZONE 00 — Overview & Aturan Eksekusi

> Plan perbaikan **khusus Timezone** untuk repo `muammarr12/pt-sanmal`, branch
> `fitur/tombol-koreksi-absensi`. Plan lain (B2, dst.) dibuat terpisah — JANGAN
> dikerjakan di sesi ini.

## 0. Untuk Operator (manusia)

Cara menjalankan dengan opencode di terminal, dari root repo:

```
opencode "Baca plan-timezone/00-overview.md lalu kerjakan file
plan-timezone/01-enum.md sampai 04-tests-verifikasi.md secara BERURUTAN.
Patuhi semua aturan di 00-overview.md. Setiap langkah wajib diverifikasi
sebelum lanjut."
```

Jika ingin lebih terkontrol, jalankan satu file per sesi/prompt:
`01` → `02` → `03` → `04`.

## 1. Konteks: peta timezone sistem (hasil audit)

Sistem SAAT INI (kondisi sebelum plan ini dijalankan):

| Layer | Lokasi kode | Nilai sekarang |
|---|---|---|
| Server | `config/app.php` → `timezone` | `UTC` (SUDAH BENAR — jangan diubah) |
| Pelaporan | `config/sanmal.php` → `reporting_timezone` (env `APP_REPORTING_TIMEZONE`) | default `Asia/Makassar` (WITA) |
| Perusahaan | `app/Services/Attendance/AttendanceTimezoneResolver.php` → `COMPANY_TIMEZONE` | `'Asia/Makassar'` |
| Per lokasi | kolom `locations.timezone`, diinput admin lewat form lokasi | text input bebas IANA |
| Per sesi absensi | kolom `attendance_records.timezone` + `timezone_source` | GPS-resolved / warisan anchor sesi |
| Lembur | kolom `overtime_requests.timezone` | menyalin dari sesi |
| Koreksi absensi | kolom `attendance_corrections.timezone` (lupa absen 1 hari) | **string bebas tanpa validasi (bug B1)** |

Masalah yang diperbaiki plan ini:

1. **B1 (security/bug)**: endpoint `koreksi-absensi.store` menerima `timezone`
   `nullable|string` apa pun. String tidak valid → 500 error di
   `Carbon::createFromFormat`. Zona ekstrem (mis. `Pacific/Kiritimati`, UTC+14)
   bisa memanipulasi tanggal absensi & cek `isFuture()`.
2. Form lokasi pakai **text input bebas** → admin bisa isi `Europe/London` dll.
3. Label WIB/WITA/WIT di-hardcode terduplikasi di 2 controller.
4. Resolver GPS masih memvalidasi dengan `DateTimeZone::listIdentifiers(ALL_WITH_BC)`
   yang menerima identifier legacy seperti `Asia/Ujung_Pandang`.

## 2. Target akhir (Definition of Done)

- Ada enum baru `App\Enums\AppTimezone`: `Utc='UTC'`, `Wib='Asia/Jakarta'`,
  `Wita='Asia/Makassar'`, `Wit='Asia/Jayapura'`.
- Server tetap `UTC`. Sistem operasional (lokasi, sesi, pengajuan) HANYA
  WIB/WITA/WIT. UTC tidak muncul di pilihan UI.
- Form lokasi (create + edit) memakai **select**, bukan text input.
- Validasi `timezone` di lokasi & koreksi dibatasi ke WIB/WITA/WIT.
- Semua mapping label WIB/WITA/WIT lewat enum (tidak ada match duplikat).
- `./vendor/bin/pint --dirty` bersih, `./vendor/bin/phpstan analyse` tidak
  menambah error baru, `php artisan test` lulus.
- TANPA migrasi database (kolom `string(50)` sudah kompatibel dengan nilai enum).
- TANPA perubahan `composer.json` / dependency.

## 3. Daftar file yang AKAN diubah (total 20 + 1 baru)

**Baru:**
- `app/Enums/AppTimezone.php`

**Backend (7):**
- `app/Services/Attendance/AttendanceTimezoneResolver.php`
- `app/Actions/Attendance/RecordAttendance.php`
- `app/Http/Controllers/AdminLocationController.php`
- `app/Http/Controllers/AttendanceCorrectionController.php`
- `app/Http/Controllers/AdminDashboardController.php`
- `app/Services/Employee/EmployeeDashboardAggregationService.php`
- `app/Services/Attendance/DailyAttendanceStatusService.php`
- `app/Services/Attendance/AttendanceFindingDetector.php`
- `config/sanmal.php`

**View Blade (7):**
- `resources/views/pages/admin/lokasi/create.blade.php`
- `resources/views/pages/admin/lokasi/edit.blade.php`
- `resources/views/pages/admin/klien/index.blade.php`
- `resources/views/pages/admin/klien/show.blade.php`
- `resources/views/pages/admin/proyek/show.blade.php`
- `resources/views/components/employee/attendance-hero.blade.php`
- `resources/views/components/admin/operational-hero.blade.php`
- `resources/views/components/admin/date-calendar-filter.blade.php`

**Test (3):**
- `tests/Feature/AdminClientLocationTest.php`
- `tests/Feature/AttendanceCorrectionWorkflowTest.php`
- `tests/Feature/EnumProductionReadinessTest.php`

## 4. ATURAN KERAS untuk agent (WAJIB dipatuhi)

1. **KERJAKAN BERURUTAN**: file `01` → `02` → `03` → `04`. Jangan lompat.
2. **HANYA** ubah file yang tercantum di bagian 3. Jangan menyentuh file lain.
3. Setiap langkah menyediakan blok **"CARI"** dan **"GANTI DENGAN"**. Blok CARI
   harus ditemukan PERSIS (huruf & spasi identik) dalam file tersebut.
   - Jika blok CARI tidak ditemukan persis → **BERHENTI**, jangan menebak,
     laporkan nama file + langkah + alasan ke operator.
   - Jika blok CARI ditemukan lebih dari 1 kali pada satu file → **BERHENTI**
     dan laporkan.
4. Jangan refactor, jangan menata ulang import lain, jangan mengubah urutan
   method, jangan mengganti nama variabel di luar instruksi.
5. Import baru WAJIB ditempatkan mengikuti urutan alfabetis `use App\...`
   seperti contoh di setiap langkah.
6. Komentar & pesan error ditulis dalam **Bahasa Indonesia** persis seperti
   contoh. Jangan menerjemahkan ulang.
7. Jangan menjalankan `composer require/update`, `npm install`, `php artisan
   migrate`, atau membuat file migrasi.
8. Setiap kali selesai mengedit satu file PHP: jalankan
   `php -l <file>` — harus `No syntax errors`. Jika gagal → perbaiki dulu
   sebelum lanjut. (Blade tidak perlu `php -l`.)
9. Sebelum mulai, pastikan branch benar:
   `git branch --show-current` harus mencetak `fitur/tombol-koreksi-absensi`.
   Jika tidak → BERHENTI dan laporkan.
10. Jangan commit otomatis. Commit adalah langkah terakhir di file `04` dan
    hanya jika semua verifikasi lulus.
11. Jika vendor belum ada (`ls vendor` gagal), jalankan `composer install`
    dulu (tanpa mengubah composer.json/lock), baru jalankan test.

## 5. Persiapan (jalankan sekali di awal)

```
git branch --show-current        # harus: fitur/tombol-koreksi-absensi
git status --short               # sebaiknya bersih; catat jika ada perubahan lain
composer install                 # jika vendor/ belum ada
php artisan --version            # sanity check
```

## 6. Urutan eksekusi

| File | Isi | Estimasi langkah |
|---|---|---|
| `01-enum.md` | Buat enum `AppTimezone` | 1 langkah |
| `02-backend.md` | Resolver, konstanta, validasi controller (termasuk B1), config, label dashboard | 9 langkah |
| `03-ui.md` | Select di form lokasi, label singkat di daftar klien/proyek, default komponen | 4 langkah |
| `04-tests-verifikasi.md` | Tambah test regresi, pint, phpstan, test suite, commit | 6 langkah |

## 7. Jika terjadi kegagalan

- Test gagal setelah langkah tertentu → `git diff` file yang baru diubah,
  cocokkan dengan blok "GANTI DENGAN" di plan. Perbaiki, jangan revert plan.
- Jika `php artisan test` gagal pada test LAIN yang tidak disebut di plan
  (bukan 5 test di `04`) → BERHENTI dan laporkan; jangan ubah test lain.
- Rollback total: `git checkout -- . && git clean -fd app/Enums/`
  (hanya jika belum ada commit).
