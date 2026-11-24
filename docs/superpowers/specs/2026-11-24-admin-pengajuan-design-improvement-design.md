# Design: Perbaikan Design Halaman `admin.pengajuan` (Livewire + Filter + Sortable Table)

**Tanggal:** 2026-11-24  
**Branch:** `feature/admin-pengajuan-design-improvement`  
**Status:** Draft — pending approval  
**Mode:** Operate (admin panel)  
**Platform:** Web (PHP 8.5, Laravel 13.40, Livewire 4, Flux 2, Tailwind 4)

---

## Intent & Why

Halaman `admin.pengajuan` saat ini masih berbentuk Blade + controller statis (bukan Livewire), berbeda dengan halaman admin sejenis (`rekap-harian`, `kehadiran`) yang sudah berbasis Livewire. Akibatnya:

- Tidak ada filter panel interaktif; filter hanya melalui query string langsung.
- Tidak ada tombol "Terapkan Filter"; setiap perubahan query string memuat ulang halaman.
- Tidak ada sortable table; data hanya diurutkan menurun (`latest()`).
- Tombol ekspor (`Ekspor`) diletakkan di luar `x-admin.page-header`, tidak konsisten dengan halaman admin lain yang menggunakan `x-ui.export-button` di dalam header.
- Tampilan tab menggunakan style pill (`rounded-full`) yang tidak sesuai design system SanMal (bukan pill).
- Tombol "Buka" di tabel masih `disabled`, tidak mengarah ke halaman show sebenarnya.

Tujuan perbaikan ini adalah menjawab kebutuhan: filter seperti halaman kehadiran (draft + button Terapkan, rentang tanggal), sortable table, dan tombol ekspor yang terintegrasi di page-header — sekaligus mengubah tampilan tab agar tidak pill dan mengikuti design system SanMal.

---

## Goals

1. **Konversi controller ke Livewire component** (`AdminPengajuan`) agar filter, sort, dan pagination reaktif tanpa muat ulang halaman penuh.
2. **Filter panel** (`x-admin.filter-panel`) mirip `kehadiran`: draft filters + button "Terapkan Filter", rentang tanggal (from/to), status, leave type (hanya tab permohonan), ringkasan filter aktif.
3. **Tombol ekspor** dipindahkan ke dalam `x-admin.page-header` menggunakan `x-ui.export-button` dengan `ExportRangeOptions` dan `summary`.
4. **Kartu metrik** menggunakan `x-ui.metric` dengan hint dan tone konsisten dengan halaman admin lainnya (`rekap-harian`, `kehadiran`).
5. **Tabel sortable** dengan header yang bisa di-urutkan (flux:table untuk desktop, kartu untuk mobile).
6. **Tab layout** diubah dari style pill ke style yang sesuai design system SanMal (bukan rounded-full, bukan pill).
7. **Tombol "Buka"** di tabel diganti dengan tautan ke route show sebenarnya (`admin.pengajuan.show` dengan parameter type dan model).
8. **Halaman show tetap per type** — tidak satu show gabungan untuk semua type; delegasi ke controller masing-masing type (seperti pola saat ini).

---

## Non-Goals

- Mengubah otorisasi atau logika bisnis yang sudah ada.
- Membuat satu halaman show gabungan untuk semua type.
- Menambahkan fitur baru di luar scope filter, sort, export, dan show link.

---

## Constraints

- PHP 8.5, Laravel 13.40, Livewire 4, Flux 2, Tailwind 4.
- Tidak menambahkan dependensi baru (gunakan `maatwebsite/excel` yang sudah ada).
- `vendor/bin/pint --format agent` setelah perubahan PHP.
- Setiap tab mempertahankan otorisasi yang sama (Admin/Superadmin untuk index).
- State via query string (`?tab=lembur&status=pending&from=...&to=...`), bukan session.
- Setiap export menggunakan sync `Excel::download`, cap 10.000 baris, 422 jika melebihi.
- Ikuti `DESIGN.md` SanMal: biru sebagai aksi utama, kuning aksen sempit, Plus Jakarta Sans, angka tabular, tone dan border untuk struktur.
- Tidak ada pill style pada tab.

---

## Approaches Considered

### Pendekatan A: Blade Polish (ditolak)

Tetap controller + Blade view, hanya perbaiki tampilan.

- **Keuntungan:** Cepat, sedikit perubahan kode.
- **Kerugian:** Filter dan sort masih memuat ulang halaman; tidak konsisten dengan pola Livewire di halaman admin lain (`rekap-harian`, `kehadiran`).
- **Keputusan:** Ditolak, karena user secara eksplisit meminta mekanisme filter mirip halaman kehadiran (button Terapkan, draft filters).

### Pendekatan B: Livewire Conversion (disetujui)

Konversi controller menjadi komponen Livewire.

- **Keuntungan:** Filter, sort, pagination reaktif tanpa muat ulang halaman; konsisten dengan pola yang sudah ada di seluruh admin panel; `x-admin.filter-panel` dan `x-ui.export-button` dapat digunakan langsung.
- **Kerugian:** Lebih banyak pekerjaan (menulis component Livewire baru, menyesuaikan view).
- **Keputusan:** Disetujui.

---

## Design Details

### Halaman Index (`admin.pengajuan`)

**Struktur halaman (top ke bottom):**

```
x-layouts::app
  x-ui.page
    x-admin.page-header  ← judul + deskripsi + x-ui.export-button (kanan)
    x-admin.flash-message
    x-admin.filter-panel (collapsible)
      - Draft: status, from, to, leave_type_id (hanya tab permohonan)
      - Button: Terapkan Filter / Reset filter
    Section: Ringkasan pengajuan (x-ui.metric × 4: Total, Menunggu, Disetujui, Ditolak)
    Tab list (non-pill, sesuai DESIGN.md SanMal)
    Desktop: flux:table sortable (Pegawai, Detail, Diajukan, Status, Aksi)
    Mobile: kartu per item (x-ui.card)
    Pagination
```

**Properti Livewire (URL-synchronized):**

| Properti | Tipe | Default | Keterangan |
|----------|------|---------|------------|
| `tab` | string | `permohonan` | `permohonan`, `lembur`, `koreksi-absensi`, `reset-password` |
| `status` | string | `''` | Filter status per type |
| `from` | string | `''` | Tanggal awal rentang |
| `to` | string | `''` | Tanggal akhir rentang |
| `leave_type_id` | int? | `null` | Hanya untuk tab permohonan |
| `sort_by` | string | `'created_at'` | Kolom pengurutan |
| `sort_direction` | string | `'desc'` | `asc` / `desc` |

**Filter behavior:**

- Draft filters disimpan secara terpisah dari applied filters.
- Button "Terapkan Filter" menyetel draft ke applied dan memuat ulang data.
- Button "Reset filter" mengosongkan semua filter.
- Ringkasan filter aktif ditampilkan di bawah title filter panel (misalnya: "2 aktif").

**Kartu metrik:**

| Label | Icon | Tone | Hint |
|-------|------|------|------|
| Total | users | brand | Semua antrean, di luar filter dan periode |
| Menunggu | clock | pending | Semua antrean, di luar filter dan periode |
| Disetujui | check-circle | success | |
| Ditolak | x-circle | danger | |

**Tab list (non-pill):**

- `permohonan` → "Permohonan Cuti/Izin/Sakit"
- `lembur` → "Lembur"
- `koreksi-absensi` → "Koreksi Absensi"
- `reset-password` → "Permintaan Reset Password"

Style: tidak `rounded-full`, tidak pill. Mengikuti design system SanMal (radius md/lg, tone dan border untuk struktur, biru untuk aktif).

**Tabel sortable (desktop):**

Header: Pegawai, Detail, Diajukan, Status, Aksi.

Setiap header yang dapat diurutkan menampilkan arah panah (asc/desc). Klik header mengubah `sort_by` dan `sort_direction`.

**Kartu (mobile):**

Satu kartu per item dengan nama pegawai, detail, tanggal diajukan, status badge, dan tombol buka detail.

**Tombol ekspor:**

Digunakan `x-ui.export-button` di dalam `x-admin.page-header`, dengan opsi dari `ExportRangeOptions::make('admin.pengajuan.export', [...])` dan `summary` yang menampilkan filter aktif.

---

### Halaman Show (per type)

Tidak ada satu halaman show gabungan. Setiap type tetap menggunakan controller dan view show miliknya sendiri, diakses melalui route `admin.pengajuan.{type}/{model}` yang sudah ada (delegasi ke controller per type).

| Type | Route show | Controller |
|------|-----------|------------|
| permohonan | `admin.pengajuan.permohonan/{leaveRequest}` | `LeaveRequestController` |
| lembur | `admin.pengajuan.lembur/{overtimeRequest}` | `OvertimeRequestController` |
| koreksi-absensi | `admin.pengajuan.koreksi-absensi/{attendanceCorrection}` | `AttendanceCorrectionController` |
| reset-password | `admin.pengajuan.reset-password/{passwordResetRequest}` | `PasswordResetRequestController` |

---

### Export

Route `admin.pengajuan.export` (invokable `AdminPengajuanExportController::__invoke`) tetap digunakan, dengan parameter `type`, `status`, `from`, `to`, `leave_type_id`. Setiap exporter menggunakan sync `Excel::download` dengan cap 10.000 baris.

---

## What's Left to the Builder

- Nama class Livewire dan struktur properti yang tepat.
- Implementasi flux:table desktop + kartu mobile dengan data per type.
- Detail styling tiap komponen (mengikuti DESIGN.md SanMal dan panduan impeccable).
- Test untuk filter, sort, export, dan rendering tiap tab.
- `vendor/bin/pint --format agent` setelah perubahan PHP.
- Update test yang sudah ada jika diperlukan.

---

## Approval

Silakan review dan approve design doc ini sebelum lanjut ke plan dan implementasi.
