# Perbaikan Revisi — Hasil Review Branch `revisi`

**Repo:** `muammarr12/pt-sanmal` (branch `revisi`)
**Tanggal review:** 09 Desember 2026
**Sumber acuan:** `docs/superpowers/specs/Revisi Client.md` + desain Tahap 1 & 2

Dokumen ini berisi temuan yang **sebaiknya diperbaiki**. Temuan yang butuh keputusan bisnis/klien ada di file terpisah: `pertimbangkan perbaikan revisi.md`.

Prioritas: **P1** = perbaiki sebelum produksi, **P2** = perbaiki dalam revisi ini, **P3** = rapikan bila sempat.

---

## A. Keamanan

### A1. `trustProxies(at: '*')` — P1
**File:** `bootstrap/app.php`

**Masalah**
- Semua proxy dipercaya. Jika server bisa diakses langsung (mis. cPanel tanpa proxy), klien bisa memalsukan `X-Forwarded-For`.
- Limiter login (`FortifyServiceProvider`) memakai kunci `email|IP`, sehingga batas 5 percobaan/menit bisa dilewati dengan mengganti IP palsu. Hal yang sama berlaku untuk `throttle` pada route aktivasi dan reset password.
- Tidak ada `trustHosts`, sehingga `X-Forwarded-Host` dapat memengaruhi URL pada email.
- IP pada audit log bisa dipalsukan.

**Perbaikan**
- Isi `at:` dengan IP proxy/Cloudflare yang benar, atau `null` bila tidak ada proxy.
- Tambahkan `$middleware->trustHosts(at: [...domain produksi...])`.

```php
$middleware->trustProxies(at: explode(',', env('TRUSTED_PROXIES', '')));
$middleware->trustHosts(at: [env('APP_TRUSTED_HOST', 'absensi.contoh.co.id')]);
```

**Verifikasi:** kirim request login dengan header `X-Forwarded-For` berganti-ganti; limiter harus tetap memblokir setelah 5 percobaan.

---

### A2. Foto profil disimpan di disk `public` — P1
**File:** `resources/views/pages/employee/⚡profil.blade.php`, `app/Http/Controllers/ProfilePhotoController.php`

**Status:** Rincian pekerjaan dipindahkan ke [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-1-pindahkan-foto-profil-ke-disk-privat). Sudah diimplementasikan pada commit `725cd62`.

---

### A3. Perubahan data sensitif tanpa jejak — P1
**File:** `⚡profil.blade.php` (`savePersonalData`), `EmployeeDocumentController`

**Status:** Rincian pekerjaan dipindahkan ke [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-2-audit-dan-notifikasi-untuk-data-pribadi-sensitif). Sudah diimplementasikan pada commit `12ff741`. Enkripsi isi file tetap opsional; plan mempertahankan penyimpanan privat dan tidak menambahkan enkripsi.

---

### A4. Jam lembur manual tanpa batas — P1
**File:** `app/Http/Controllers/Admin/Pengajuan/AdminOvertimeRequestController.php` (`finalize`)

**Status:** Rincian pekerjaan dipindahkan ke [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-3-batasi-finalisasi-jam-lembur-manual). Sudah diimplementasikan pada commit `16f7d4b`. Kebijakan batas durasi 4 jam tidak ditetapkan oleh plan ini.

---

### A5. Properti publik Livewire tidak dikunci — P3
**File:** `app/Livewire/Employee/AttendancePage.php`

**Masalah:** `selectedDate`, `calendarMonth`, dan `todayDate` bisa diubah dari klien. Nilai sembarang membuat `Carbon::createFromFormat` melempar exception (500). Dampaknya hanya pada akun pengirim.

**Perbaikan:** tandai `#[Locked]` untuk `todayDate`; validasi ulang `selectedDate`/`calendarMonth` di `updatedSelectedDate()`/`updatedCalendarMonth()` (atau pakai `parseStrictCalendarValue` yang sudah ada).

---

### A6. Ekspor rentang tanpa batas — P3
**File:** `AdminDailyAttendanceController::exportMonth`

**Masalah:** `from`/`to` tidak dibatasi panjangnya. Rentang bertahun-tahun memicu pekerjaan berat.

**Perbaikan:** tambahkan batas, misalnya maksimal 366 hari:

```php
'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.Carbon::parse($from)->addDays(366)->toDateString()],
```

---

### A7. Tidak ada `.env.example` — P2
**Masalah:** variabel konfigurasi tidak terdokumentasi (mis. `ATTENDANCE_*`, zona waktu pelaporan, backup Drive, mail, queue).

**Perbaikan:** tambahkan `.env.example` berisi semua variabel yang dipakai, dengan nilai aman (`APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=`, dst.).

---

### A8. Catatan: fitur lihat password sementara — informasi
**File:** `RevealTemporaryPassword`

Sudah punya audit log dan masa kedaluwarsa, jadi cukup. Perlu disadari bahwa admin secara teknis bisa login sebagai pegawai yang belum aktivasi. Pastikan SOP internal menyebutkan hal ini.

---

## B. Bug dan celah logika

### B1. Koreksi status non-hadir tidak konsisten dengan lampiran wajib (poin 5) — P2
**File:** `AdminAttendanceCorrectionService::correctNonPresentStatus`

**Masalah**
- Admin dapat menetapkan Sakit/Cuti/Izin hanya dengan alasan teks, tanpa lampiran dan tanpa `LeaveRequest`. Ini melemahkan aturan "lampiran wajib" dari client.
- Tidak ada validasi tanggal di masa depan atau di luar masa kerja pegawai (`joined_at` / `EmploymentPeriod`).

**Perbaikan**
- Tolak tanggal di masa depan.
- Tolak tanggal sebelum `joined_at` atau di luar `EmploymentPeriod` aktif.
- Putuskan kebijakan untuk Sakit/Cuti/Izin: wajib tertaut `LeaveRequest` Approved, atau wajib alasan + lampiran saat koreksi admin. Tuliskan keputusan ini di dokumen spec.

---

### B2. `recordForgotFullDay` bisa menimpa lembur yang ditolak — P2
**File:** `AdminAttendanceCorrectionService::recordForgotFullDay`

**Masalah:** query `$existingScheduledOvertime` tidak mengecualikan `approval_status = Rejected`. Lembur yang sebelumnya ditolak akan diubah diam-diam menjadi `Approved`.

**Perbaikan:** tambahkan `->where('approval_status', '!=', OvertimeApprovalStatus::Rejected->value)`, atau tolak dengan pesan jelas bila ada lembur Rejected pada tanggal tersebut. Catat perubahan di audit log bila tetap ditimpa.

---

### B3. `created_by` ikut tertimpa saat koreksi status diperbarui — P3
**File:** `AdminAttendanceCorrectionService::upsertDailyStatusCorrection`

**Masalah:** `$correction->update([... 'created_by' => $actor->id])` menghapus pembuat asli dari baris. Info asli hanya ada di audit log.

**Perbaikan:** jangan menimpa `created_by`; tambahkan kolom `updated_by` jika perlu, atau cukup simpan pembuat asli dan catat pengubah di audit log.

---

### B4. Lembur ditolak tanpa foto bisa menggantung — P2 (keyakinan sedang)
**File:** `RecordAttendance`, `DecideOvertimeRequest`

**Masalah:** jika lembur ditolak saat `start_record_id` masih null, `state` tetap `Scheduled`/`AwaitingPhoto`. Setelah Clock Out, kondisi `start_record_id !== null || state === NeedsReview` tidak terpenuhi, sehingga lembur tidak pernah ditutup.

**Perbaikan**
- Pastikan ada job/aturan yang menutup lembur ditolak saat Clock Out (set `state = Cancelled` atau `Completed` tanpa durasi + isi `clock_out_record_id`).
- Tambahkan test: tolak lembur tanpa foto → Clock Out → state akhir tidak lagi `Scheduled`.
- Verifikasi dulu apakah sudah ada penanganan di tempat lain sebelum mengubah.

---

### B5. Urutan "event terakhir" tidak konsisten — P3
**File:** `RecordAttendance` (Clock Out), `AttendancePage::syncDefaultsFromOpenSession`

**Masalah:** query memakai `orderByDesc('recorded_at')`, sedangkan `AdminAttendanceCorrectionService::completeClockOut` memakai `effectiveRecordedAt()`. Setelah ada koreksi, default zona waktu/jenis kerja bisa berbeda antar jalur.

**Perbaikan:** ambil event dengan `approvedCorrection`, lalu urutkan memakai `effectiveRecordedAt()` seperti di service admin. Satukan di satu helper (mis. di `AttendanceSessionQuery`).

---

### B6. Notifikasi setelah commit bisa memicu 500 — P3
**File:** semua aksi di `AdminAttendanceCorrectionService`, `AdminOvertimeRequestController`

**Masalah:** `->notify(...)` dipanggil setelah transaksi selesai. Jika notifikasi tidak di-queue dan gagal (mis. SMTP), admin melihat error padahal data sudah tersimpan.

**Perbaikan:** pastikan notifikasi `implements ShouldQueue`, atau bungkus `try/catch` + `report($e)` agar kegagalan kirim tidak menggagalkan respons.

---

### B7. Tanggal cuti/izin/sakit tanpa batas — P2
**File:** `LeaveRequestController::store`

**Masalah:** `start_date`/`end_date` hanya divalidasi sebagai tanggal. Rentang bertahun-tahun, tanggal jauh di masa depan, atau tanggal mundur untuk menutup Alpa dapat diajukan. Rentang panjang juga membebani perhitungan status harian.

**Perbaikan**
- Batasi rentang maksimum (mis. 30 hari per pengajuan).
- Batasi mundur (mis. maksimal 7 hari ke belakang, atau wajib sakit untuk backdate) dan batasi maju (mis. 1 tahun).
- Pastikan batasan ini disepakati dengan klien, lalu tuliskan di spec.

---

## C. Konsistensi dengan revisi client dan kebersihan kode

### C1. Dokumen teknis usang — P2
**File:** `docs/ROUTES.md`, `docs/CONTROLLERS.md`, kemungkinan juga `docs/SERVICES.md`, `docs/EMPLOYEE_FLOWCHART.md`, `docs/PANDUAN_PENGGUNA.pdf`

**Masalah:** masih menyebut Klien/Lokasi/Proyek dan `koreksi-absensi`, dengan catatan "diverifikasi pada commit `3b18de0`".

**Perbaikan:** regenerasi daftar route dari router (`php artisan route:list`), perbarui daftar controller/service, perbarui flowchart dan panduan pengguna. Bersihkan juga sisa referensi `AttendanceFinding`.

---

### C2. Spec tidak sinkron dengan kode — P3
**Masalah:** desain Tahap 1 & 2 menyebut poin 8 dan 9 "ditunda", padahal upload KTP/NPWP/rekening dan 6 jabatan sudah diimplementasi.

**Perbaikan:** perbarui bagian Non-Goals di dokumen desain, atau tambahkan catatan status terkini di bagian atas tiap dokumen.

---

### C3. Poin 10 di `Revisi Client.md` kosong — P3
**Perbaikan:** isi, atau hapus nomor 10 bila memang tidak ada permintaan. Konfirmasi ke client bila ada permintaan yang belum tercatat.

---

### C4. Kolom yatim `attendance_corrections.attachment_path` — P3
**File:** `database/migrations/2026_10_20_180954_create_attendance_records_table.php`

**Masalah:** kolom sisa fitur pengajuan koreksi pegawai yang sudah dihapus. Default `status = 'pending'` juga sisa alur lama.

**Perbaikan:** hapus kolom langsung di migrasi (belum produksi, sesuai pendekatan *hard drop*). Tinjau juga `decision_seen_at` dan default `status`.

---

### C5. Format tanggal seluruh halaman (poin 7) belum terverifikasi — P2
**Perbaikan:** audit seluruh view dan ekspor yang menampilkan tanggal; pastikan semuanya lewat `DisplayDateTime`/`IndonesianDate`. Cari pemakaian `->format('...')`, `toDateString()`, dan `Y-m-d` yang tampil langsung ke pengguna.

---

## D. Area yang belum direview (disarankan dicek)

1. **Formula injection pada ekspor Excel** — nama, alasan, dan alamat dari input pegawai yang berawalan `=`, `+`, `-`, `@` dapat dieksekusi saat dibuka di Excel. Cek apakah ada sanitasi.
2. `AdminPengajuanDispatchController` — menerima `{type}/{model}` dari URL; pastikan whitelist `type` dan otorisasi per model.
3. `DailyAttendanceStatusService` dan `AttendanceReportRowBuilder` — kebenaran zona waktu, pembulatan jam, dan status.
4. Halaman Livewire `rekap-harian` dan view Blade — cek XSS (`{!! !!}`) dan otorisasi aksi.
5. `GenerateExportJob`, backup Google Drive, dan suite test.

---

## Daftar periksa

- [ ] A1 Batasi `trustProxies` + `trustHosts`
- [x] A2 Pindahkan foto profil ke disk privat — dirinci di [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-1-pindahkan-foto-profil-ke-disk-privat); selesai (commit `725cd62`)
- [x] A3 Audit log + notifikasi untuk data sensitif — dirinci di [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-2-audit-dan-notifikasi-untuk-data-pribadi-sensitif); selesai (commit `12ff741`)
- [x] A4 Batasi rentang `finalize` lembur — dirinci di [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-3-batasi-finalisasi-jam-lembur-manual); selesai (commit `16f7d4b`)
- [ ] A5 Kunci properti Livewire
- [ ] A6 Batasi rentang ekspor
- [ ] A7 Tambah `.env.example`
- [ ] B1 Validasi koreksi status non-hadir
- [ ] B2 Jangan timpa lembur Rejected
- [ ] B3 Pertahankan `created_by`
- [ ] B4 Tutup lembur ditolak tanpa foto
- [ ] B5 Satukan urutan event terakhir
- [ ] B6 Notifikasi di-queue / aman error
- [ ] B7 Batasi tanggal pengajuan cuti
- [ ] C1 Perbarui dokumen teknis
- [ ] C2 Sinkronkan spec
- [ ] C3 Isi/hapus poin 10
- [ ] C4 Hapus kolom yatim
- [ ] C5 Audit format tanggal
- [ ] D1–D5 Review area yang belum diperiksa
