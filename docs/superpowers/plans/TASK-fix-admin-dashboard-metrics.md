# TASK: Perbaiki Statistik Dashboard Admin (Alpine `metrics` tidak terdefinisi)

- **Repo:** `muammarr12/pt-sanmal`
- **Branch kerja:** `revisi`
- **Jenis:** Bug fix (regresi). Perubahan hanya pada cara payload Alpine ditulis. **Bukan** perubahan visual.

---

## 1. Gejala

Di `/dashboard` (login sebagai admin), angka statistik kosong: "Pegawai aktif", `x / y` kehadiran, kartu *Belum lengkap / Perlu ditinjau / Belum ada catatan / Izin-Cuti-Sakit*, dan hitungan *Antrean tindakan*. Console browser menampilkan:

- `Alpine Expression Error: metrics is not defined` (berulang, termasuk `metrics['pendingPasswordResets']`)
- `Uncaught SyntaxError: Invalid or unexpected token` dari `generateFunctionFromString`
- `Uncaught ReferenceError: metrics is not defined` pada `metrics.activeEmployees`

## 2. Akar Masalah

Commit `d3db6ed` ("refactor(views): selesaikan 30 task refaktor views", fase 3 "dashboard: payload @js ter-scope") mengubah `resources/views/pages/dashboard.blade.php`. Sebelumnya payload memakai `{{ $presentToday ?? 0 }}`. Sekarang memakai direktif `@js(...)` **di atribut tag komponen** `<x-ui.page>`:

```blade
<x-ui.page
    gap="4"
    x-data="{ metrics: @js($metrics ?? []), ... }"
    x-init="const isManager = @js($isManager); ..."
>
```

Blade hanya memproses `{{ }}` di atribut tag komponen (`<x-...>`). Direktif seperti `@js(...)` tidak dikompilasi di sana, sehingga teks mentah `@js(...)` sampai ke browser, Alpine gagal mem-parse `x-data`, dan `metrics` tidak pernah ada. Semua `x-text="metrics...."` dan `x-bind` yang bergantung padanya ikut error.

Test tidak menangkapnya karena tidak ada test yang memeriksa payload Alpine di HTML (`DashboardTest` hanya mengecek teks seperti "Pegawai aktif").

## 3. Batasan (WAJIB)

- Jangan mengubah ukuran, spacing, warna, class Tailwind, animasi, atau struktur layout.
- Jangan mengubah `AdminDashboardController` (perhitungan server sudah benar dan ter-test).
- Jangan mengubah nama key di `metrics` (`activeEmployees`, `presentToday`, `incompleteToday`, `noRecordToday`, `needsReviewToday`, `onLeaveToday`, `pendingLeave`, `pendingOvertime`, `pendingPasswordResets`). Key ini dipakai `operational-hero.blade.php` dan `action-queue.blade.php`.
- Jangan menambahkan wrapper `<div>` baru di sekitar `<x-ui.page>` (bisa menggeser layout).
- Setup Laravel Echo/Reverb **di luar cakupan** task ini.

## 4. Perubahan yang Diminta

### 4.1 `resources/views/pages/dashboard.blade.php`

Ganti dua pemakaian `@js(...)` di atribut `<x-ui.page>` dengan echo `{{ }}` (yang didukung di atribut komponen):

| Sebelum | Sesudah |
|---|---|
| `metrics: @js($metrics ?? [])` | `metrics: {{ \Illuminate\Support\Js::from($metrics ?? []) }}` |
| `const isManager = @js($isManager);` | `const isManager = {{ $isManager ? 'true' : 'false' }};` |

Sisanya (`attendancePercent()`, logika Echo di `x-init`, blok `@if ($isManager)`) **tidak diubah**.

### 4.2 Cek pola serupa di tempat lain

Cari atribut tag komponen (`<x-...` atau `<flux:...`) yang berisi direktif Blade (`@js`, `@json`, `@class`, `@style`, dll.) di seluruh `resources/views`. Contoh perintah:

```bash
grep -rnE '<(x-|flux:)[^>]*@(js|json|class|style)\(' resources/views
```

Catatan: `@js` di elemen HTML biasa (mis. `<section x-data="...@js(...)">` di `action-queue.blade.php` dan `operational-hero.blade.php`) **aman**, jangan diubah. Perbaiki hanya yang berada di tag komponen, dengan pola yang sama seperti 4.1. Laporkan temuan di ringkasan akhir.

### 4.3 Tambahkan test (regresi)

Di `tests/Feature/DashboardTest.php`, tambahkan test untuk admin:

- Respons `route('dashboard')` **tidak** mengandung teks `@js(`.
- HTML memuat payload `metrics` yang valid: misalnya `assertSee('metrics:', false)` dan memuat key `activeEmployees` dan `pendingLeave`.
- (Opsional, lebih kuat) ekstrak atribut `x-data` root halaman lewat DOM/XPath dan pastikan tidak ada `@js` di dalamnya.

## 5. Langkah Pengerjaan

1. `git checkout revisi && git pull`.
2. Edit sesuai 4.1, lakukan pengecekan 4.2, tambahkan test 4.3.
3. Jalankan `php artisan test --filter=DashboardTest`, lalu `php artisan test`, lalu `./vendor/bin/pint --test`.
4. Verifikasi manual (bagian 6).
5. Commit, misalnya: `fix(dashboard): render payload Alpine lewat echo, bukan @js di tag komponen`.

## 6. Verifikasi Manual

Login sebagai admin, buka `/dashboard`, dan hard refresh:

- [ ] Console bersih dari `metrics is not defined` dan `SyntaxError`.
- [ ] "Pegawai aktif", `hadir / total`, persentase, dan progress bar terisi.
- [ ] Empat kartu status (Belum lengkap, Perlu ditinjau, Belum ada catatan, Izin/Cuti/Sakit) menampilkan angka yang sama dengan Rekap Kehadiran untuk hari ini.
- [ ] Antrean tindakan menampilkan jumlah dan badge "N item aktif" / "Semua tertangani" dengan benar.
- [ ] View source: tidak ada teks `@js(` di atribut `x-data` / `x-init`.
- [ ] Tampilan desktop, mobile, dan dark mode identik dengan sebelumnya (tidak ada pergeseran).
- [ ] Dashboard pegawai (`role employee`) dan `/dashboard-saya` tidak terpengaruh.

## 7. Kriteria Selesai

- [ ] Angka statistik tampil dan console bersih.
- [ ] Tidak ada perubahan visual, controller, atau key `metrics`.
- [ ] Test regresi baru lolos bersama seluruh suite; Pint bersih.

## 8. Catatan di Luar Cakupan (untuk diketahui)

- Update real-time tidak aktif: `laravel-echo` dan `pusher-js` hanya ada di `devDependencies` dan tidak diimpor di `resources/js/app.js`, sehingga `window.Echo` tidak pernah ada dan blok Echo di `x-init` langsung berhenti. Ini sudah demikian sebelum refaktor.
- Handler `.AttendanceRecorded` menambah `presentToday` setiap ada event, padahal `presentToday` hanya menghitung sesi lengkap (clock-in dan clock-out). Perlu ditinjau jika Echo kelak diaktifkan.
