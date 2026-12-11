# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Pegawai** menggunakan portal internal untuk mencatat absensi, melihat riwayat, mengajukan permohonan izin/sakit/cuti, lembur, dan koreksi absensi, serta mengunduh laporan pribadinya.
- **Admin (Administrator)** memantau kehadiran harian, memproses pengajuan (permohonan, lembur, koreksi absensi, dan permintaan reset password), melakukan koreksi administratif, mengelola data klien, lokasi, proyek, dan pegawai yang sudah ada, serta memantau audit log.
- **Superadmin (Super Admin)** memiliki seluruh kewenangan Admin dan satu-satunya role yang dapat membuat akun pegawai/admin baru.
- **Admin/Superadmin dengan profil pegawai** juga dapat mengakses area aktivitas pribadi (`Dashboard Pribadi`, `Absensi`, `Riwayat`, `Permohonan Saya`, `Lembur Saya`) dari portal yang sama.

## Product Purpose

Portal internal SanMal untuk pencatatan absensi pegawai, administrasi kehadiran, pengajuan operasional, dan pengelolaan data klien, lokasi, proyek, serta kepegawaian dalam satu sistem web. Ukuran keberhasilan yang terukur belum ditetapkan.

## Positioning

Pembeda produk atau klaim positioning belum ditetapkan. Jangan mengarang klaim pembanding atau manfaat terukur.

## Operating Context

- Absensi pegawai mencakup masuk (`clock_in`), mulai lembur (`overtime_start`), dan pulang (`clock_out`); bukti absensi menggunakan foto selfie (`jpg/jpeg/png/webp`, maks. 200 KB) serta lokasi GPS (akurasi ≤ ±100 m) dan snapshot alamat bila tersedia.
- Pekerjaan bertipe **Kantor** (memilih lokasi kantor) atau **Onsite (Proyek)** (memilih proyek aktif bertipe Kalibrasi atau Pelatihan).
- Pegawai mengelola riwayat dan pengajuannya sendiri; keputusan persetujuan dilakukan oleh Admin/Superadmin (tanpa dapat menyetujui pengajuan miliknya sendiri).
- Seluruh timestamp database disimpan dalam UTC; zona waktu operasional dibatasi pada zona waktu Indonesia (`WIB`, `WITA`, `WIT`, termasuk pemetaan GPS `Asia/Pontianak` ke `WIB`) dengan default zona waktu pelaporan `Asia/Makassar` (WITA). Tanggal absensi mengikuti zona waktu kejadian saat clock-in.

## Capabilities and Constraints

- **Absensi & Kehadiran:** Clock-in/out, mulai lembur, kalender mingguan & bulanan, deteksi temuan sesi terbuka, backup foto selfie ke Google Drive (dengan opsi hapus salinan lokal setelah terverifikasi), serta rekap harian dan koreksi langsung oleh admin.
- **Pengajuan Terpadu:** Izin, Sakit, Cuti (lampiran opsional JPG/PNG/PDF maks. 1 MB), pengajuan lembur beserta pengecualian foto & finalisasi oleh admin, koreksi absensi (koreksi waktu event, lupa absen pulang, lupa absen satu hari, lupa mulai lembur), dan permintaan reset password berbasis persetujuan admin.
- **Data Master & Audit:** Pengelolaan Pegawai (aktivasi email & password sementara berlaku 24 jam dengan rotasi), Klien, Lokasi (kantor & site klien dengan resolver URL Google Maps dan reverse geocoding), Proyek (beserta ekspor timesheet proyek), dan Audit Log.
- **Ekspor & Riwayat Export:** Ekspor laporan XLSX langsung untuk data ringan (≤ 1000 baris tanpa foto) dan pemrosesan latar belakang melalui **Riwayat Export** (`/ekspor`, retensi file 7 hari) dengan notifikasi saat siap diunduh. Ekspor yang menyertakan foto selfie selalu diproses di latar belakang.
- **Akses & Keamanan:** Akses dibedakan menurut role `employee`, `admin`, dan `superadmin`; akun wajib ganti password awal pada login pertama; halaman Keamanan Akun dilindungi konfirmasi password.
- **Bahasa & Tampilan:** Aplikasi adalah portal web internal SanMal (bukan produk pendaftaran publik mandiri), menggunakan Bahasa Indonesia serta mendukung tema terang dan gelap yang tersimpan antar-sesi.

## Brand Commitments

- Nama produk ditulis **SanMal**.
- Copy antarmuka menggunakan Bahasa Indonesia.

## Evidence on Hand

- Implementasi fitur dan alur tersedia di aplikasi dan terverifikasi pada kodebase saat ini.
- Logo SanMal yang tersedia di proyek: `public/images/logo-sanmal.png`.
- Belum ada testimoni, studi kasus, atau metrik hasil yang dikonfirmasi untuk dijadikan klaim produk.

## Product Principles

- Catatan absensi harus mempertahankan waktu dan zona waktu kejadian.
- Aksi mandiri pegawai dan keputusan administratif mengikuti kewenangan role masing-masing.
- Permohonan yang membutuhkan tindakan admin harus dapat ditinjau dan diputuskan melalui alur aplikasi, tercatat di audit log, dan menginformasikan hasilnya lewat notifikasi.
- Istilah yang terlihat oleh pengguna mengikuti Bahasa Indonesia dan terminologi domain SanMal.

## Accessibility & Inclusion

- Konvensi UI proyek menetapkan target area sentuh minimal 44 px dan fokus keyboard yang terlihat.
