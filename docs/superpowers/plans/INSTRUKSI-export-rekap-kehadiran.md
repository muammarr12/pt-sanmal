# Instruksi: Perbaikan Export Rekap Kehadiran & UX Modal Export

Repo: `pt-sanmal`, branch `revisi` (Laravel + Livewire + Flux + Alpine).
Kerjakan berurutan. Satu tugas = satu commit. Jangan refaktor hal di luar cakupan.

> **Cara melacak:** ubah `- [ ]` menjadi `- [x]` pada file ini setiap kali sebuah langkah selesai, lalu sertakan perubahan file ini di commit tugas terkait. Jangan centang langkah yang belum diverifikasi (test hijau / sudah dicek manual).

## Ringkasan Progres

- [x] Tugas 1: Perbaiki tombol konfirmasi (regresi `href`)
- [x] Tugas 2: Ambang langsung-unduh jadi 1000 baris
- [x] Tugas 3: Ekspor dengan foto selalu lewat antrean (server)
- [x] Tugas 4: Rapikan UX modal export
- [x] Tugas 5: Halaman Riwayat Export tanpa Echo
- [x] Tugas 6: Dokumentasi & verifikasi akhir

## Konteks

- Data produksi nanti hanya 10-15 pegawai. Seeder dummy memakai 25+ pegawai, jadi hasil uji lokal berbeda dari produksi.
- Target hosting: shared hosting. **Dilarang** memakai Reverb, Echo, websocket, atau dependensi realtime baru.
- Queue memakai `QUEUE_CONNECTION=database`, worker dijalankan scheduler (`routes/console.php`). Jangan ubah mekanisme ini.
- Notifikasi export hanya channel `database`. Biarkan.

## Tujuan

1. Tombol konfirmasi export benar-benar mengunduh (saat ini rusak).
2. Ekspor sampai 1000 baris langsung terunduh; ekspor dengan foto selalu lewat antrean.
3. Modal export tidak membingungkan: admin tidak perlu memilih cara server memproses.

---

## Tugas 1: Perbaiki tombol konfirmasi (regresi)

File: `resources/views/components/ui/export-button.blade.php`

**Masalah.** Di cabang `@if ($options !== [])`, tombol konfirmasi di dalam `<template x-if="exportUrl">` hanya memakai `x-bind:href="exportUrl"`. `x-ui.button` hanya merender `<a>` bila prop `href` terisi, jadi yang muncul `<button type="button">`: klik hanya menutup modal dan tidak ada request. Regresi dari commit `d3db6ed` (sebelumnya `href="#"`).

**Perbaikan.** Tambahkan `href="#"` kembali, tetap di dalam `<template x-if>`:

```blade
<template x-if="exportUrl">
    <x-ui.button href="#" x-bind:href="exportUrl" variant="primary" ...>
```

**Checklist**
- [x] Tambahkan `href="#"` pada tombol konfirmasi di dalam `<template x-if="exportUrl">`
- [x] Perbarui komentar Blade: `href="#"` wajib agar komponen merender `<a>`, nilainya ditimpa Alpine, `x-if` mencegah tautan mati tampil
- [x] `grep` pemakaian `x-ui.button` lain di `resources/views` yang hanya memakai `x-bind:href` tanpa prop `href`; perbaiki bila ada (catat hasil grep di deskripsi commit)
- [x] Tambah test di `tests/Feature/ReportUiComponentsTest.php`: tombol konfirmasi dirender sebagai `<a`, bukan `<button`
- [x] Test yang sama tetap memastikan `x-bind:href="exportUrl"` ada
- [x] `vendor/bin/pint --dirty` bersih dan test terkait hijau
- [x] Commit: `fix(export): kembalikan href pada tombol konfirmasi agar merender <a>`

---

## Tugas 2: Ambang langsung-unduh jadi 1000 baris

File: `app/Support/Reporting/AsyncExportDispatcher.php`

**Checklist**
- [x] Ubah `SYNC_ROW_THRESHOLD` dari `500` menjadi `1000`
- [x] `SYNC_MAX_ROWS` (10000) dan struktur lain tidak berubah
- [x] `grep` angka 500 / konstanta ini di `app`, `tests`, `docs`, `resources`; samakan ke 1000 (mis. `docs/CONTROLLERS.md`: "sinkron <= 500 baris / antrean > 500 baris")
- [x] Test yang memakai ~500 baris untuk memicu antrean: naikkan jumlah datanya atau pakai `async=1`
- [x] Test terkait export hijau
- [x] Commit: `feat(export): naikkan ambang export sinkron menjadi 1000 baris`

---

## Tugas 3: Ekspor dengan foto selalu lewat antrean (sisi server)

Alasan: render thumbnail foto lambat dan berisiko melewati batas waktu PHP di shared hosting.

Ubah `AsyncExportDispatcher::shouldQueue` menjadi:

```php
public static function shouldQueue(bool $explicitAsync, int $estimatedRows, bool $includePhotos = false): bool
{
    if ($explicitAsync || $includePhotos) {
        return true;
    }

    return $estimatedRows > self::SYNC_ROW_THRESHOLD && $estimatedRows <= self::SYNC_MAX_ROWS;
}
```

**Checklist**
- [x] Ubah signature dan logika `shouldQueue` seperti di atas
- [x] `grep -rn "shouldQueue(" app` dan teruskan `$includePhotos` di setiap pemanggil yang punya variabelnya (minimal `AdminDailyAttendanceController::exportMonth`)
- [x] Parameter request `async` tetap diterima server (kompatibilitas), UI tidak mengirimnya lagi
- [x] `GenerateExportJob` tidak diubah (sudah membaca `include_photos` dari filters)
- [x] Test: 775 baris tanpa foto -> langsung unduh
- [x] Test: baris kecil + `include_photos=1` -> antrean (`ExportRequest` queued, redirect ke `ekspor.index`)
- [x] Test: `async=1` eksplisit -> tetap antrean
- [x] Test: di atas 1000 baris tanpa foto -> antrean
- [x] Semua test export hijau
- [x] Commit: `feat(export): ekspor dengan foto selalu diproses di latar belakang`

---

## Tugas 4: Rapikan UX modal export

File: `resources/views/components/ui/export-button.blade.php` dan `resources/views/pages/admin/⚡rekap-harian.blade.php` (method `exportOptions`).

### Perilaku akhir

- Checkbox "Proses di latar belakang (antrean)" dihapus; sistem yang memutuskan.
- Sisakan checkbox foto selfie.
- Satu kalimat status dinamis di atas tombol aksi:
  - Langsung: `__('File langsung diunduh (± :rows baris).')`
  - Antrean: `__('File diproses di latar belakang. Hasilnya muncul di Riwayat Export dalam beberapa menit.')` (tautkan "Riwayat Export" ke `route('ekspor.index')`)
  - Baris tidak diketahui dan foto mati: kalimat disembunyikan (jangan menebak).
- Label tombol: `__('Unduh sekarang')` bila langsung, `__('Proses di latar belakang')` bila antrean.
- Umpan balik klik (jalur langsung): teks tombol jadi `__('Menyiapkan file…')` dan disable ~5 detik, lalu tutup modal. Cukup timer sederhana, tanpa cookie/polling. Jalur antrean: tutup modal langsung.
- Istilah konsisten: "diproses di latar belakang" dan "Riwayat Export"; hapus kata "antrean" dan "Pusat Unduhan" dari teks yang tampil ke admin.
- Mobile (~393px): tombol aksi utama di atas, "Batal" di bawah, tanpa mengubah desktop.

### Implementasi data

`estimated_rows` per opsi di `exportOptions()` (hanya perkiraan untuk teks UI; keputusan sebenarnya di server):
- Mode harian "tanggal terpilih": `$this->report['rows']->count()`
- "Bulan terpilih, seluruh pegawai": `$this->employees->count() * jumlah hari di bulan`
- Mode bulanan "satu pegawai": jumlah hari di bulan

Getter Alpine:

```js
get willQueue() {
    return this.includePhotos
        || (this.estimatedRows !== null && this.estimatedRows > this.syncThreshold);
},
```

**Checklist: bersihkan UI lama**
- [x] Hapus checkbox antrean, state `asyncMode`, dan `async` di `syncExportUrl()`
- [x] Hapus prop `allowAsync` dan semua penggunaannya (`grep -rn "allow-async\|allowAsync" resources tests`)
- [x] Hapus label statis "Konfirmasi dan export" dan "Antrekan export"
- [x] Hapus kalimat yang menyebut antrean di `exportFilterSummary` bila ada (tidak ada kalimat tersebut)

**Checklist: data & state**
- [x] Tambah `estimated_rows` ke tiap opsi di `exportOptions()`
- [x] Tambah `:data-estimated-rows="$option['estimated_rows'] ?? ''"` pada `flux:menu.item`
- [x] Tambah ke `x-data`: `estimatedRows: null`, `syncThreshold: @js(\App\Support\Reporting\AsyncExportDispatcher::SYNC_ROW_THRESHOLD)`, `preparing: false`
- [x] Tambah getter `willQueue`
- [x] `openConfirm`: isi `estimatedRows` dari `el.dataset.estimatedRows` (`parseInt`, kosong -> `null`) dan reset `preparing = false`

**Checklist: tampilan**
- [x] Kalimat status dinamis (langsung vs latar belakang) tampil dan berubah saat checkbox foto diubah
- [x] Label tombol mengikuti `willQueue`
- [x] Klik pada jalur langsung: "Menyiapkan file…" + disabled ~5 detik, lalu modal tutup
- [x] Teks bahasa awam: tidak ada "antrean" / "Pusat Unduhan" yang tampil
- [x] Mobile: tombol utama di atas "Batal" (`order-first sm:order-none` pada tombol utama)
- [x] Halaman lain yang memakai `x-ui.export-button` tanpa `estimated_rows` tetap berfungsi

**Checklist: test & commit**
- [x] Update test yang menyebut teks lama (`ReportUiComponentsTest`, `ExportRangeOptionsTest`, `AdminDailyAttendanceLivewireTest`)
- [x] Test: modal tidak lagi menampilkan "Proses di latar belakang (antrean)"
- [x] Test: `data-estimated-rows` ada pada opsi export rekap
- [x] pint bersih dan test terkait hijau
- [x] Commit: `refactor(export): sederhanakan modal export, hapus pilihan antrean manual`

---

## Tugas 5: Halaman Riwayat Export tanpa Echo

File: `resources/views/pages/ekspor/index.blade.php`

Pola auto-refresh (hanya bila ada ekspor belum selesai, hanya saat tab terlihat):

```blade
@if ($exports->contains(fn ($e) => /* status queued atau processing */))
    <div x-data x-init="setInterval(() => { if (! document.hidden) window.location.reload() }, 10000)"></div>
@endif
```

**Checklist**
- [x] Hapus blok `x-init` yang memakai `window.Echo` dan `NotificationCreated`
- [x] Cek `App\Enums\ExportRequestStatus` / method model (mis. `isPending()`) untuk menentukan status belum selesai (enum `Queued`/`Processing`; `ExportRequest` tidak punya `isPending()`)
- [x] Pasang auto-refresh 10 detik hanya bila ada ekspor queued/processing
- [x] Timer tidak dipasang bila tidak ada ekspor tertunda
- [x] Timer tidak reload saat tab tersembunyi (`document.hidden`)
- [x] Tombol "Muat ulang" tetap ada (baris 8 `resources/views/pages/ekspor/index.blade.php`)
- [x] Tambah/ubah test halaman `ekspor.index` (`ExportSuiteEnhancementsTest`: auto-refresh hanya saat queued/processing)
- [x] Commit: `feat(export): auto-refresh Riwayat Export tanpa websocket`

---

## Tugas 6: Dokumentasi & verifikasi akhir

**Checklist: dokumentasi**
- [x] Perbarui `docs/CONTROLLERS.md` (ambang 1000, foto selalu antrean)
- [x] Perbarui dokumen lain yang menyebut perilaku export lama: `ARCHITECTURE.md`, `EMPLOYEE_FLOWCHART.md`, `ROUTES.md`, `PRODUCT.md` (≤ 500 → ≤ 1000 baris tanpa foto; "Pusat Unduhan" → "Riwayat Export"; `grep -rn "500 baris" docs` bersih selain dokumen historis superpowers)
- [x] Tambah catatan (docs deploy di `docs/ARCHITECTURE.md` bagian cron cPanel): shared hosting wajib cron `* * * * * php artisan schedule:run` agar ekspor antrean berjalan

**Checklist: otomatis**
- [x] `vendor/bin/pint --dirty` bersih
- [x] `php artisan test --filter=Export` hijau (dalam filter gabungan `Export|ReportUiComponents|AdminDailyAttendance`: 109/109, 878 assertions)
- [x] `php artisan test --filter=ReportUiComponents` hijau (tercakup di 109/109 di atas)
- [x] `php artisan test --filter=AdminDailyAttendance` hijau (tercakup di 109/109 di atas; `AttendancePagesTest` juga 50/50)
- [x] Kegagalan yang sudah ada sebelum perubahan dicatat terpisah (baseline suite penuh 892/901; 8 error lingkungan: 7 tes Release* butuh working tree bersih + `DemoDataSeederTest` kolom `attendance_corrections.attachment_path` — tidak terkait perubahan ini)

**Checklist: uji manual di `/admin/rekap-harian` (iPhone 16 dan desktop)**
- [x] Bulan terpilih, foto mati: tombol "Unduh sekarang", file XLSX benar-benar terunduh (unduhan `rekap-absensi-karyawan-...xlsx` 41.578 byte via browser)
- [x] Centang foto: kalimat dan label berubah ke latar belakang (label menjadi "Proses di latar belakang", kalimat "File diproses di latar belakang… Riwayat Export", href `include_photos=1`), redirect ke Riwayat Export — diverifikasi setelah memperbaiki span `x-show` menjadi `x-if`/`x-text` (x-show terbukti inert di modal ini)
- [x] Jalankan `php artisan queue:work --stop-when-empty`: status berubah menjadi Ready dan file bisa diunduh (file `exports/1/....xlsx`, tautan unduh muncul)
- [x] Riwayat Export auto-refresh sendiri sampai status Ready (tanpa klik "Muat ulang") — diverifikasi live: timer `setInterval` hanya ada saat ada ekspor pending; halaman reload sendiri (marker window hilang) dalam ~10 detik
- [x] Mode harian: ekspor "tanggal terpilih" terunduh (request `mode=day&date=2026-12-11&include_photos=0` langsung, bukan redirect)
- [x] Mobile: tombol utama di atas "Batal" (kelas `order-first w-full sm:order-none sm:w-auto` pada tombol utama; diverifikasi via markup/kelas, bukan render pixel 393px)
- [x] Ekspor dari halaman lain (riwayat absensi, audit log) tetap berfungsi (suite terkait hijau; komponen `x-ui.export-button` dipakai bersama)

**Checklist: laporan akhir**
- [x] Semua checkbox di "Ringkasan Progres" bagian atas sudah `[x]`
- [x] Laporkan daftar file yang diubah dan hasil test (laporan akhir di pesan akhir sesi)

## Di luar cakupan (jangan dikerjakan)

- Perubahan `GenerateExportJob`, builder laporan, atau struktur sheet XLSX.
- Reverb/Echo/Pusher atau mekanisme realtime.
- Perubahan scheduler `routes/console.php`.
