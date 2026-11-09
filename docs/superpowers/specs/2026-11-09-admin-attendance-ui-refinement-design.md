# Admin Kehadiran — UI Workspace Refinement

- **Status:** Menunggu persetujuan desain
- **Tanggal:** 2026-11-09
- **Branch:** `feature/admin-attendance-monitoring`
- **Cakupan:** UI halaman Admin → Kehadiran; tidak mengubah domain finding atau aturan absensi.

## Intent

Membuat halaman Kehadiran lebih ringkas dan mudah dipindai tanpa mengurangi fungsi pemantauan lengkap. Aktivitas Terbaru tetap menjadi area utama full-width; temuan peninjauan harus langsung terlihat dan tidak memakai disclosure/dropdown.

## Kondisi kode yang ditemukan

- Filter saat ini memiliki disclosure bertingkat: `x-admin.filter-panel` collapsible membungkus `x-admin.attendance-filters`, yang juga memiliki disclosure sendiri.
- Bagian Perlu Perhatian mempunyai disclosure tambahan dan temuan desktop disajikan sebagai tabel; pada mobile disajikan sebagai kartu.
- Form peninjauan saat ini muncul inline di bawah daftar temuan, sehingga memanjangkan halaman dan bukan alur langsung yang terfokus.
- Statistik saat ini berjumlah tiga metrik. Perilaku data, filter, export, bukti foto/GPS, koreksi timestamp, dan lifecycle finding sudah ada dan harus dipertahankan.

## Pendekatan yang dipertimbangkan

1. **Workspace satu kolom dengan grid internal (dipilih):** statistik tetap sebagai strip ringkas; hanya satu disclosure filter; Perlu Perhatian selalu terbuka dalam grid kartu dua kolom; Aktivitas Terbaru tetap full-width di bawahnya. Tombol Tinjau membuka dialog peninjauan. Ini mengurangi panjang halaman tanpa mengorbankan area aktivitas utama.
2. **Split workspace dua panel:** temuan di sisi kanan dan aktivitas di kiri. Ditolak karena aktivitas harus tetap menjadi area utama full-width dan tidak boleh masuk ke split.
3. **Memindahkan peninjauan ke halaman terpisah:** ditolak karena menambah perpindahan konteks dan langkah bagi admin.

## Keputusan desain

- Tampilkan empat metrik ringkas: Pegawai, Hadir (jumlah pegawai unik dengan catatan pada cakupan filter), Perlu Ditinjau (jumlah finding aktif), dan Belum Ada. Nilai Perlu Ditinjau mengikuti cakupan tanggal dan pegawai yang sama dengan filter absensi.
- Filter memiliki satu disclosure saja. Hapus wrapper collapsible di luar komponen filter; tata field dalam dua kolom pada desktop dan satu kolom pada layar kecil. Tombol Reset filter berada di dalam disclosure yang sama dan berdekatan dengan kontrol filter.
- Perlu Ditinjau tidak collapsible dan tidak memiliki dropdown/filter internal. Semua finding aktif (Open dan InReview) yang sesuai cakupan tanggal dan pegawai pada filter utama langsung tampil sebagai kartu dua kolom pada desktop dan satu kolom pada mobile. Section hanya dirender ketika jumlah finding aktif lebih dari nol; jika kosong, section dan seluruh komponennya disembunyikan. Setiap kartu menampilkan pegawai, alasan temuan, prioritas, status, tanggal/konteks ClockIn, durasi berjalan, konteks lembur, dan deteksi terakhir secukupnya.
- Tombol **Tinjau/Lanjutkan** langsung membuka dialog peninjauan untuk temuan yang dipilih. Dialog memuat konteks temuan, catatan penyelesaian, alasan jika bukan masalah, serta tindakan yang sudah tersedia. Validasi, otorisasi, audit log, dan penanganan error tetap menggunakan action Livewire/server yang sekarang.
- Aktivitas Terbaru tetap full-width dan mempertahankan tabel desktop, daftar mobile, pagination, sorting, export, detail, bukti foto/GPS, dan koreksi timestamp.
- Jika query finding gagal, tampilkan pesan error dan tindakan coba lagi secara terpisah tanpa mengarang kondisi kosong atau menyembunyikan kegagalan.\n- Pertahankan bahasa faktual; temuan bukan kesimpulan pelanggaran kebijakan.

## Non-goals dan batasan

- Tidak mengubah query/domain detector, ambang 12 jam, status finding, permission, audit trail, database, route, atau kontrak Livewire selain kebutuhan minimal untuk membuka dialog.
- Tidak mengubah default tanggal WITA, filter, export, evidence, GPS, atau alur koreksi.
- Tidak mengubah desain global/shared component secara luas. Jika perlu menambah opsi pada komponen filter bersama, default lama untuk halaman lain harus tetap sama.
- Tidak membuat split layout dan tidak menambahkan dropdown/disclosure per temuan.

## Verifikasi yang diperlukan

- Feature tests memastikan filter tetap bekerja, finding tetap difilter dengan benar, aksi peninjauan tetap terotorisasi dan tervalidasi, serta aktivitas/export/koreksi tidak hilang.
- Jalankan formatter, static analysis, test yang relevan, dan CI pada head PR terbaru.
- Browser visual review pada desktop dan mobile jika lingkungan tersedia; bila tidak tersedia, laporkan keterbatasannya secara eksplisit.
