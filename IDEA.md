# Konsep Awal Proyek SanMal

Ini adalah proyek website Sistem Informasi Absensi dan Manajemen Pegawai untuk perusahaan kalibrasi (PT SanMal) dengan skala sekitar 15–20 pegawai.

## Gagasan Inti

- **Absensi berbasis bukti real-time:** pencatatan waktu, foto selfie real-time, dan lokasi GPS real-time untuk pekerjaan di kantor maupun onsite (proyek klien), beserta alur pengajuan dan pemantauan lembur.
- **Tiga peran pengguna (`employee`, `admin`, `superadmin`):**
  - **Pegawai (`employee`):** mencatat absensi, melihat riwayat, serta mengajukan izin/sakit/cuti, lembur, dan koreksi absensi.
  - **Administrator (`admin`):** menangani administrasi harian, memantau kehadiran, memproses persetujuan pengajuan, serta mengelola data master klien, lokasi, proyek, dan pegawai.
  - **Super Admin (`superadmin`):** mewarisi seluruh kemampuan Admin dan menjadi satu-satunya peran yang dapat membuat dan mendaftarkan akun pegawai/admin baru.

> **Status:** Konsep ini telah diimplementasikan. Untuk spesifikasi produk terkini lihat [`PRODUCT.md`](PRODUCT.md), dan untuk dokumentasi teknis serta panduan pengguna lihat [`docs/README.md`](docs/README.md).
