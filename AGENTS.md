# Instruksi Kerja AI Coding Agent — SanMal

Dokumen ini adalah instruksi kerja repository yang ringkas, direktif, dan dioptimalkan untuk efisiensi context/token AI model maupun developer tim.

---

## 1. Lingkungan Kerja & Branch Workflow
- **Branch Workflow:**
  - Untuk setiap task baru, buat branch baru dari `main` dengan nama deskriptif sesuai ruang lingkup pekerjaan; jangan melanjutkan branch task lama yang sudah usang.
  - Target Pull Request adalah `main`, kecuali owner secara eksplisit menentukan target lain.
  - Commit harus kecil, terfokus, dan deskriptif.
  - PR tetap terbuka untuk direview oleh owner (jangan di-merge sendiri).
- **Stack Teknologi:**
  - Backend: PHP 8.5 / Laravel 13.
  - Reaktif Server: Livewire 4 SFC (Single-File Components) & Flux UI.
  - Reaktif Klien: Alpine.js (browser-native, tanpa build Node.js di server produksi).
  - Styling: Tailwind CSS 4 & Vite.
  - Testing & Lint: Pest 5 & Laravel Pint.

---

## 2. Paradigma Desain UI/UX (Modern & Non-Template)
Tujuan utama adalah menciptakan visual yang segar, elegan, fungsional, dan **tidak terlihat seperti AI template default**.

1. **Border $\rightarrow$ Soft Layered Shadow:**
   - Hilangkan border kaku (`border border-sanmal-border`) pada kartu, modal, popover, dan kontainer utama.
   - Gunakan bayangan berlapis halus (*layered soft shadows*) dengan semburat warna brand:
     - Card / Kontainer: `shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)]`
     - Card Interaktif / Hover: `hover:shadow-[0_8px_24px_-4px_rgba(14,59,107,0.12),0_2px_6px_rgba(0,0,0,0.06)] hover:-translate-y-0.5 transition-all duration-200`
     - Floating / Modal / Dropdown: `shadow-2xl` dengan radius modern `rounded-2xl` dan `backdrop-blur-sm`.
2. **Layout, Gaps, & Spacing:**
   - Anda **berhak dan dianjurkan** memodifikasi layout grid/flex, memperbaiki whitespace yang terlalu padat/longgar, dan menyelaraskan ritme vertikal antar-seksi (`gap-4 sm:gap-6`).
   - Hindari alignment yang kaku dan simetris membosankan jika komposisi asimetris (seperti stat card dengan metrik besar dan ikon aksen di sudut) lebih bernilai hierarki.
3. **Animasi & Interaktivitas:**
   - Boleh menambahkan transisi mikro, hover lift, dan animasi CSS/Alpine.js ringan untuk feedback aksi pengguna.
   - Hormati `prefers-reduced-motion: reduce`.
4. **Dukungan Tema & Bahasa:**
   - Wajib mendukung **Light dan Dark mode** secara proporsional.
   - Bahasa antarmuka konsisten dalam **Bahasa Indonesia**.

---

## 3. Kontrak yang Dilindungi (DILARANG Diubah)
Dalam task UI/UX, jangan menyentuh atau merusak alur berikut:
- **Autentikasi & Otorisasi:** Role, permissions, policy, middleware, dan Fortify routes.
- **Logika Bisnis & Validasi:** Payload form, nama input backend, validasi controller/request, error handling.
- **State Livewire:** Public properties, event listeners, lifecycle hooks, dan URL query parameter binding (`wire:model.live`).
- **Data Absensi & Operasional:** Rekaman kamera/GPS, watermark, audit trail, sesi jam kerja, dan approval overtime/cuti, hanya perbaiki UI halaman.

---

## 4. Standar Pengujian Cepat & Hemat Token
Jangan menjalankan *full test suite* repository untuk pekerjaan UI kecil karena boros token dan waktu. Gunakan pengujian terfokus:

```bash
# 1. Jalankan test HANYA pada file/fitur yang diubah:
./vendor/bin/pest tests/Feature/<NamaTestTerkait>.php

# 2. Pastikan formatting kode rapi (Pint wajib lulus):
composer lint:check

# 3. Kompilasi aset Vite:
npm run build
```

Jika Pint menemukan formatting yang kurang rapi, perbaiki dengan:
```bash
./vendor/bin/pint --repair <path/ke/file>
```

---

## 5. Panduan Handoff Per Rute (Prioritas Penyelesaian)
Lanjutkan penyelesaian visual refinement halaman secara bertahap:

1. **Admin Routes (T6):**
   - Kehadiran & Rekap Harian (`/admin/kehadiran`, `/admin/rekap-harian`)
   - Audit Log & Pegawai (`/admin/audit-log`, `/admin/pegawai`)
   - Master Data Client & Projects (`/admin/clients`, `/admin/projects`)
   - Koreksi Absensi, Cuti, & Lembur
2. **Employee Routes (T7):**
   - Beranda Pegawai (`/dashboard` / `/my-dashboard`)
   - Absensi Mandiri, Kamera, & Riwayat Kehadiran
   - Permohonan Cuti & Lembur Mandiri
   - Profil & Keamanan Akun
3. **Auth & System (T8):**
   - Login, Lupa Password, Reset Password, & Aktivasi Akun.

**Kunci Keberhasilan:** Setiap kali menyelesaikan sebuah rute, pastikan kartu menggunakan shadow tanpa border, spacing terasa lega dan intuitif di mobile maupun desktop, Pint lulus, dan `npm run build` sukses.
