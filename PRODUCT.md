# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Pegawai** menggunakan portal internal untuk mencatat absensi, melihat riwayat, dan mengajukan atau memantau permohonan terkait kehadiran.
- **Admin** memantau kehadiran, memproses permohonan dan koreksi, serta mengelola data pegawai dan operasional.
- **Superadmin** memiliki alur admin yang sama dan dapat membuat akun pegawai baru.

## Product Purpose

Portal internal SanMal untuk pencatatan absensi pegawai dan administrasi kehadiran serta data operasional. Tujuan yang telah dikonfirmasi adalah mendukung pekerjaan pegawai dan admin dalam satu sistem. Ukuran keberhasilan yang terukur belum ditetapkan.

## Positioning

Pembeda produk atau klaim positioning belum ditetapkan. Jangan mengarang klaim pembanding atau manfaat terukur.

## Operating Context

- Absensi pegawai mencakup masuk, pulang, dan mulai lembur; bukti absensi dapat mencakup selfie dan lokasi GPS.
- Pekerjaan dapat bertipe kantor atau onsite (proyek).
- Pegawai mengelola riwayat dan permohonannya sendiri. Admin memantau data lintas pegawai dan memutuskan permohonan yang memerlukan persetujuan.
- Timestamp disimpan dalam UTC; pelaporan menggunakan zona waktu yang dikonfigurasi, dengan default `Asia/Makassar` (WITA). Tanggal absensi mengikuti zona waktu saat kejadian.

## Capabilities and Constraints

- Fitur mencakup absensi, riwayat dan rekap, permohonan izin/cuti, lembur, koreksi absensi, notifikasi, serta pengelolaan pegawai, klien, lokasi, dan proyek.
- Akses dibedakan menurut role pegawai, admin, dan superadmin.
- Istilah domain dan copy antarmuka menggunakan Bahasa Indonesia.
- Aplikasi adalah portal web internal SanMal; bukan produk publik untuk pendaftaran mandiri.

## Brand Commitments

- Nama produk ditulis **SanMal**.
- Copy antarmuka menggunakan Bahasa Indonesia.

## Evidence on Hand

- Implementasi fitur dan alur tersedia di aplikasi, termasuk absensi dengan selfie/lokasi, alur persetujuan, dan data operasional.
- Logo SanMal yang tersedia di proyek: `public/images/logo-sanmal.png`.
- Belum ada testimoni, studi kasus, atau metrik hasil yang dikonfirmasi untuk dijadikan klaim produk.

## Product Principles

- Catatan absensi harus mempertahankan waktu dan zona waktu kejadian.
- Aksi mandiri pegawai dan keputusan administratif mengikuti kewenangan role masing-masing.
- Permohonan yang membutuhkan tindakan admin harus dapat ditinjau dan diputuskan melalui alur aplikasi.
- Istilah yang terlihat oleh pengguna mengikuti Bahasa Indonesia dan terminologi domain SanMal.

## Accessibility & Inclusion

- Konvensi UI proyek menetapkan target area sentuh minimal 44 px dan fokus keyboard yang terlihat.
