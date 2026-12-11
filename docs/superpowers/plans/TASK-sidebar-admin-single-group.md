# TASK: Gabungkan Grup Sidebar Admin ke Satu Grup "Administrasi"

- **Repo:** `muammarr12/pt-sanmal`
- **Branch kerja:** `revisi`
- **Jenis perubahan:** Struktur markup sidebar (pengelompokan menu) + penyesuaian test. **Bukan** perubahan visual.

---

## 1. Latar Belakang

Sidebar untuk role admin/superadmin saat ini terpecah menjadi beberapa grup dengan heading berbeda, dan satu item (`Pengajuan`) berada di luar grup mana pun:

| Posisi | Heading grup | Item |
|---|---|---|
| 1 | *(tanpa grup)* | Notifikasi, Dashboard |
| 2 | Aktivitas Saya | Dashboard Pribadi, Absensi, Riwayat, Permohonan Saya, Lembur Saya |
| 3 | **Administrasi** | Rekap Kehadiran |
| 4 | *(di luar grup)* | **Pengajuan** |
| 5 | **Data Master** | Pegawai |
| 6 | **Sistem** | Audit Log |

## 2. Target Akhir

Semua menu administrasi berada dalam **satu grup** dengan heading **Administrasi**. Grup "Data Master" dan "Sistem" dihapus. Urutan item dipertahankan seperti urutan sekarang:

| Heading grup | Item (berurutan) |
|---|---|
| **Administrasi** | Rekap Kehadiran → Pengajuan → Pegawai → Audit Log |

Grup lain (tanpa grup di atas, **Aktivitas Saya**) **tidak berubah**.

## 3. Batasan (WAJIB DIPATUHI)

Jangan mengubah hal berikut:

- Ukuran, padding, margin, gap, tinggi/lebar elemen, ukuran ikon, ukuran font.
- Animasi / transisi (termasuk transisi collapse sidebar, hover, dan `transition-*` pada header mobile).
- Warna, token `sanmal-*`, class `sanmal-sidebar-item` / `sanmal-sidebar-active`.
- Perilaku collapse sidebar (`in-data-flux-sidebar-collapsed-desktop:*`).
- Route, `:href`, `:current`, `wire:navigate`, ikon, label teks item, dan hak akses (`$isManager`, `$sidebarEmployee`).
- Cabang `@elseif ($sidebarEmployee)` (sidebar pegawai) dan komponen `x-ui.sidebar-section` itu sendiri.

Perubahan hanya boleh berupa **pemindahan item ke dalam satu `<x-ui.sidebar-section>`** dan **penghapusan dua section yang tidak lagi dipakai**.

## 4. File yang Perlu Diubah

### 4.1 `resources/views/layouts/app/sidebar.blade.php`

Di dalam blok `@if ($isManager)`, setelah blok `@if ($sidebarEmployee) ... @endif` (grup *Aktivitas Saya*), saat ini ada urutan:

1. `<x-ui.sidebar-section :heading="__('Administrasi')">` berisi item **Rekap Kehadiran**
2. `<flux:sidebar.item ...>` **Pengajuan** (berdiri sendiri, di luar section)
3. `<x-ui.sidebar-section :heading="__('Data Master')">` berisi item **Pegawai**
4. `<x-ui.sidebar-section :heading="__('Sistem')">` berisi item **Audit Log**

Ubah menjadi **satu** section:

```blade
<x-ui.sidebar-section :heading="__('Administrasi')">
    {{-- Rekap Kehadiran: salin persis dari item yang sudah ada --}}
    {{-- Pengajuan: pindahkan persis dari item yang sebelumnya berdiri sendiri --}}
    {{-- Pegawai: pindahkan persis dari section "Data Master" --}}
    {{-- Audit Log: pindahkan persis dari section "Sistem" --}}
</x-ui.sidebar-section>
```

Aturan teknis:

- **Pindahkan** keempat elemen `<flux:sidebar.item>` apa adanya (atribut, class, `icon`, `:href`, `:current`, `wire:navigate`, isi `{{ __('...') }}` tidak boleh berubah). Hanya indentasi yang boleh menyesuaikan.
- Hapus section `Data Master` dan `Sistem` beserta `</x-ui.sidebar-section>` penutupnya. Pastikan tag tertutup seimbang.
- Urutan akhir di dalam section: `Rekap Kehadiran`, `Pengajuan`, `Pegawai`, `Audit Log`.
- Jangan menambah wrapper `<div>`, class spacing, atau komponen baru.
- Jangan mengubah class pada `<flux:sidebar.nav>` (`justify-between gap-0` untuk manager).

### 4.2 `tests/Feature/AttendancePagesTest.php`

Dua test terdampak oleh perubahan ini:

**a) Test `admins retain personal employee navigation alongside grouped administration menus`**

- Hapus `->assertSee(__('Data Master'))` dan `->assertSee(__('Sistem'))`.
- Tambahkan `->assertDontSee(__('Data Master'))`.
- Untuk grup "Sistem": **jangan** pakai `assertDontSee(__('Sistem'))` mentah karena kata "Sistem" bisa muncul di teks halaman lain. Jika ingin menegaskan, cek lewat DOM/XPath pada heading sidebar (`flux:sidebar` / `aria-label="Navigasi utama"`), atau cukup lewati assert negatif untuk "Sistem".
- Pertahankan `assertSee(__('Administrasi'))` dan `assertSee(__('Audit Log'))`.
- Sesuaikan judul test agar tidak menyiratkan "beberapa grup", misalnya: `admins retain personal employee navigation alongside a single administration group`.

**b) Test `collapsed admin sidebar keeps every navigation item visible as an icon`**

- Jumlah item `[data-flux-sidebar-item]` tetap **11**, jangan diubah.
- Jumlah `data-test="sidebar-group-separator"` berubah dari `4` menjadi **`2`** (hanya grup *Aktivitas Saya* dan *Administrasi*).
- Assert lainnya dibiarkan.

Tambahan (disarankan): tambahkan satu test baru yang memastikan urutan item di grup Administrasi untuk admin adalah `Rekap Kehadiran` → `Pengajuan` → `Pegawai` → `Audit Log` (misalnya dengan membandingkan posisi `strpos` pada HTML respons).

### 4.3 Dokumentasi (hanya jika ada)

Cari referensi struktur grup menu admin di `docs/`, `DESIGN.md`, `PRODUCT.md`, dan `GLOSSARY.md` yang menyebut grup sidebar "Data Master" / "Sistem" sebagai **label sidebar**, lalu perbarui. Istilah "Data Master" sebagai nama fitur/domain di dokumen produk **tidak perlu diubah**. Dokumen historis di `docs/superpowers/plans/` dan `docs/superpowers/specs/` **jangan diubah**.

## 5. Langkah Pengerjaan

1. `git checkout revisi && git pull`.
2. Ambil screenshot sidebar admin **sebelum** perubahan (lihat bagian 6) sebagai pembanding.
3. Edit `sidebar.blade.php` sesuai 4.1.
4. Update test sesuai 4.2.
5. Jalankan:
   - `php artisan test --filter=AttendancePagesTest`
   - `php artisan test` (seluruh suite, pastikan tidak ada test lain yang bergantung pada heading "Data Master"/"Sistem")
   - `./vendor/bin/pint --test` (atau `./vendor/bin/pint` jika perlu merapikan)
6. Verifikasi visual (bagian 6).
7. Commit dengan pesan, misalnya: `refactor(sidebar): gabungkan menu admin ke satu grup Administrasi`.

## 6. Verifikasi Visual (Manual / Playwright)

Login sebagai admin (contoh: `admin1@sanmal.test`) lalu bandingkan sebelum dan sesudah:

- [ ] Heading **Administrasi** muncul tepat satu kali; heading **Data Master** dan **Sistem** tidak ada.
- [ ] Di bawah **Administrasi** berurutan: Rekap Kehadiran, Pengajuan, Pegawai, Audit Log.
- [ ] Ukuran item, jarak antar item, ukuran ikon, dan font **identik** dengan sebelumnya (tidak ada pergeseran).
- [ ] Jarak antara "Lembur Saya" dan heading "Administrasi" tidak berubah.
- [ ] Item aktif (`sanmal-sidebar-active`) tetap tersorot benar di tiap halaman: `admin.rekap-harian*`, `admin.pengajuan*`, `admin.pegawai.*`, `admin.audit-log.*`.
- [ ] Mode **collapsed**: semua 11 item tetap tampil sebagai ikon, separator grup hanya 2, tidak ada animasi/transisi yang berubah.
- [ ] Tampilan mobile (drawer) dan dark mode tetap sama.
- [ ] Sidebar **pegawai** (role `employee`) tidak berubah sama sekali.

> **Perhatian:** `<flux:sidebar.nav>` untuk manager memakai `justify-between`. Jumlah child langsung nav berkurang setelah perubahan ini. Pastikan jarak vertikal antar grup pada screenshot sesudah perubahan sama dengan sebelumnya. Jika ada pergeseran, jangan mengubah class nav secara sembarangan; laporkan dulu ke pemilik proyek.

## 7. Kriteria Selesai (Definition of Done)

- [ ] Hanya `resources/views/layouts/app/sidebar.blade.php` dan test/dokumentasi terkait yang berubah; tidak ada perubahan CSS, JS, atau komponen lain.
- [ ] Sidebar admin memiliki satu grup **Administrasi** berisi 4 item sesuai urutan.
- [ ] Seluruh test hijau, termasuk update di `AttendancePagesTest.php`.
- [ ] Pint/lint bersih.
- [ ] Verifikasi visual pada bagian 6 lolos, tanpa perubahan ukuran maupun animasi.
