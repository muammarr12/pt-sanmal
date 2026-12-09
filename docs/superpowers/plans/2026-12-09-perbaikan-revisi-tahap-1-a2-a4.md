# Perbaikan Revisi Tahap 1 (A2–A4) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menutup akses publik ke foto profil, memberi jejak audit dan notifikasi untuk perubahan data pribadi, serta membatasi koreksi jam lembur manual.

**Status:** Selesai — commit `725cd62` (Task 1), `12ff741` (Task 2), `16f7d4b` (Task 3).

**Architecture:** Foto profil menggunakan disk privat `local` untuk tulis, baca, dan hapus; dokumen KTP/NPWP tetap mengikuti pola privat yang sudah dipakai. Perubahan data sensitif dicatat melalui `AuditLog` tanpa menyimpan nomor rekening mentah, dan unduhan dokumen oleh non-pemilik ikut dicatat. Finalisasi lembur memvalidasi waktu UTC hasil konversi waktu lokal terhadap sesi absensi yang sudah dikunci dalam transaksi.

**Tech Stack:** PHP 8.5, Laravel 13, Livewire 4, Pest 5.

**Spec:** `docs/superpowers/specs/2026-12-09-perbaikan revisi.md` (butir A2–A4).

## Global Constraints

- Gunakan disk `local` untuk foto profil dan dokumen pegawai; jangan simpan foto profil pada disk `public`.
- Audit rekening hanya menyimpan penanda perubahan dan 4 digit terakhir yang dimasking; jangan mencatat nomor rekening mentah.
- Waktu final lembur disimpan dalam UTC dan rentangnya harus berada di dalam event Clock In–Clock Out efektif.
- Ikuti pola otorisasi, audit log, notifikasi, dan pengujian yang sudah ada; jangan menambah dependensi.
- Jangan mengenkripsi ulang berkas dalam pekerjaan ini. Pastikan penyimpanan tetap berada di jalur privat; pembatasan izin OS mengikuti konfigurasi deployment.
- Asumsi dokumen sumber: belum ada data foto profil produksi, jadi tidak dibutuhkan migrasi file lama. Jika asumsi ini berubah, siapkan migrasi terpisah sebelum deployment.

## Review Focus

1. Foto baru dan penggantinya hanya tersimpan pada disk privat; file lama pada disk privat terhapus setelah penggantian berhasil. (Task 1)
2. Pengguna selain pemilik tidak dapat mengunduh dokumen tanpa otorisasi, dan hanya unduhan yang berhasil oleh non-pemilik yang diaudit. (Task 2)
3. Audit perubahan rekening tidak memuat nomor rekening lengkap; notifikasi terkirim kepada pegawai dan admin saat rekening berubah. (Task 2)
4. Rentang final lembur yang melewati batas sesi atau berada di masa depan ditolak tanpa mengubah data maupun audit log; rentang valid tetap dapat disimpan. (Task 3)

---

### Task 1: Pindahkan Foto Profil ke Disk Privat

**Files:**
- Modify: `resources/views/pages/employee/⚡profil.blade.php`
- Modify: `app/Http/Controllers/ProfilePhotoController.php`
- Test: `tests/Feature/EmployeeProfileTest.php`

- [x] Tambahkan skenario pada `EmployeeProfileTest` bahwa unggah foto menyimpan file di disk `local`, menyimpan path pada pengguna, dan file tersebut tidak ada di disk `public`.
- [x] Tambahkan skenario penggantian foto bahwa file sebelumnya di disk `local` dihapus setelah foto baru tersimpan.
- [x] Tambahkan skenario route foto profil bahwa controller mengirim file dari disk `local` serta mempertahankan pembatasan pemilik/manager dan respons 404 untuk path yang tidak ada.
- [x] Ubah `saveProfilePhoto()` agar `store()` dan penghapusan foto lama memakai disk `local`.
- [x] Ubah `ProfilePhotoController::__invoke()` agar memeriksa dan mengirim file dari disk `local`.
- [x] Jalankan `php artisan test --compact tests/Feature/EmployeeProfileTest.php`; pastikan skenario unggah, penggantian, akses, dan otorisasi lulus.

### Task 2: Audit dan Notifikasi untuk Data Pribadi Sensitif

**Files:**
- Modify: `resources/views/pages/employee/⚡profil.blade.php` (`savePersonalData`)
- Modify: `app/Http/Controllers/EmployeeDocumentController.php`
- Reuse or create: notifikasi rekening mengikuti pola notifikasi yang sudah ada di `app/Notifications/`
- Test: `tests/Feature/EmployeeProfileTest.php`

- [x] Tambahkan skenario perubahan nomor rekening yang memastikan audit log mencatat perubahan dengan hanya 4 digit terakhir yang dimasking dan tidak memuat nilai rekening lengkap.
- [x] Tambahkan skenario unggah/penggantian KTP dan NPWP yang memastikan audit log mencatat jenis perubahan tanpa menyimpan isi dokumen atau data sensitif mentah.
- [x] Tambahkan skenario unduhan sukses oleh admin/non-pemilik yang menghasilkan audit log; unduhan oleh pemilik tidak menghasilkan log unduhan non-pemilik, dan akses yang ditolak tidak menghasilkan log sukses.
- [x] Tambahkan skenario perubahan rekening yang memastikan pegawai terkait dan admin menerima notifikasi; penyimpanan tanpa perubahan rekening tidak mengirim notifikasi rekening.
- [x] Implementasikan pencatatan melalui `AuditLog::record()` dengan nilai rekening lama/baru berupa penanda perubahan dan suffix 4 digit yang dimasking. Jangan memasukkan nomor rekening lengkap ke metadata audit atau pesan notifikasi.
- [x] Catat unduhan KTP/NPWP setelah otorisasi dan file ditemukan, hanya untuk peminta selain pemilik dokumen.
- [x] Jalankan `php artisan test --compact tests/Feature/EmployeeProfileTest.php`; pastikan isi audit, batas otorisasi, dan penerima notifikasi sesuai skenario.

### Task 3: Batasi Finalisasi Jam Lembur Manual

**Files:**
- Modify: `app/Http/Controllers/Admin/Pengajuan/AdminOvertimeRequestController.php` (`finalize`)
- Test: `tests/Feature/OvertimeWorkflowTest.php`

- [x] Tambahkan skenario request `finalize` yang menolak waktu selesai di masa depan dengan 422.
- [x] Tambahkan skenario yang menolak waktu mulai sebelum Clock In efektif dan waktu selesai setelah Clock Out efektif dengan 422.
- [x] Tambahkan skenario rentang valid di dalam sesi yang memastikan finalisasi berhasil dan audit log memuat rentang UTC yang disimpan.
- [x] Di dalam transaksi setelah pengambilan row dengan `lockForUpdate()`, ambil Clock In dan Clock Out beserta `approvedCorrection`; gunakan `effectiveRecordedAt()` untuk batas waktu sesi.
- [x] Tolak finalisasi jika waktu selesai UTC berada di masa depan atau jika salah satu event batas tidak tersedia / rentang final berada di luar sesi. Pertahankan validasi bahwa waktu selesai harus setelah waktu mulai.
- [x] Jangan mengubah status atau menulis audit log ketika validasi rentang gagal.
- [x] Jalankan `php artisan test --compact tests/Feature/OvertimeWorkflowTest.php`; pastikan kasus invalid dan valid lulus.

**Catatan batas durasi:** Spesifikasi menyebut batas maksimal 4 jam sebagai opsi. Plan ini tidak menetapkan penolakan/peringatan 4 jam karena kebijakan itu belum dinyatakan wajib.
