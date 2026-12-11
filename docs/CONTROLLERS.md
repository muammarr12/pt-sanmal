# Controllers & Komponen Livewire

Referensi pengembang untuk titik masuk HTTP, komponen Livewire, serta method publik yang tersedia. **Sumber kebenaran adalah kode**; dokumen ini diperbarui dan diverifikasi pada 10 Desember 2026.

## Peta Lapisan

```text
HTTP request
  → routes/web.php | routes/settings.php
  → Controller (app/Http/Controllers)  → view Blade pages::*
      atau Route::livewire(...)        → Livewire SFC (⚡) / class component (app/Livewire)
  → Policy (app/Policies)              : otorisasi granular
  → Action (app/Actions)               : satu satuan kerja transaksional
  → Service (app/Services)             : logika domain, pelaporan, dan integrasi
  → Query / Model / Enum / Support     : pembacaan data + aturan domain
```

Controller tidak menyimpan logika domain berat; delegasikan ke Action/Service/Policy. Validasi ditulis inline (`$request->validate()` / `validator()`), tanpa class `FormRequest`.

## HTTP Controllers (`app/Http/Controllers`)

### Autentikasi & Akun

| Controller | Method Publik | Keterangan |
|---|---|---|
| `EmployeeAccountActivationController` | `show`, `store` | Aktivasi akun pegawai via token (`CompleteEmployeeActivation`) |
| `EmployeePasswordResetController` | `createRequest`, `storeRequest`, `show`, `store` | Pengajuan lupa password & reset setelah disetujui admin |
| `FirstPasswordChangeController` | `create`, `store` | Penggantian wajib password sementara pada login pertama |
| `ProfilePhotoController` | `__invoke` | Streaming foto profil pengguna dari disk privat `local` |
| `EmployeeDocumentController` | `__invoke` | Unduhan dokumen sensitif (`ktp`, `npwp`) dari disk privat `local` dengan audit log |

### Dashboard, Notifikasi & Riwayat Export

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AdminDashboardController` | `__invoke`, `myDashboard` | `/dashboard` (sesuai role) & `/dashboard-saya` (dashboard pribadi admin) |
| `NotificationController` | `index`, `destroyAll`, `read`, `readAll` | Inbox notifikasi (`/notifikasi`) |
| `ExportCenterController` | `index`, `download`, `destroy` | Riwayat Export `/ekspor` untuk ekspor latar belakang (retensi 7 hari). Ambang ekspor sinkron: ≤ 1000 baris tanpa foto; di atas itu atau saat menyertakan foto, ekspor selalu diantrekan |

### Area Pegawai — Absensi, Permohonan & Lembur

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AttendanceHistoryController` | `index`, `export` | Riwayat absensi pegawai & ekspor XLSX (sinkron/antrean) |
| `AttendanceReverseGeocodeController` | `__invoke` | Reverse geocoding koordinat GPS saat absensi |
| `AttendanceSelfieController` | `showForEmployee`, `downloadForEmployee`, `show`, `download` | Melihat & mengunduh foto selfie (pegawai sendiri / admin) |
| `AttendanceSelfieDriveController` | `store`, `destroyLocal` | Backup foto selfie ke Google Drive & hapus salinan lokal terverifikasi |
| `LeaveRequestController` | `index`, `export`, `create`, `store`, `attachment`, `cancel` | Daftar (Livewire), buat (lampiran wajib), unduh lampiran, ekspor XLSX, dan batalkan permohonan |
| `OvertimeRequestController` | `cancel` | Pembatalan pengajuan lembur (daftar & pembuatan kini di Livewire `pages::employee.lembur`) |
| `EmployeeOvertimeExportController` | `__invoke` | Ekspor XLSX daftar lembur milik pegawai (`/lembur/ekspor`) |

### Admin — Rekap Kehadiran, Pegawai & Audit Log

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AdminDailyAttendanceController` | `recordForgotFullDay`, `completeClockOut`, `confirmPresent`, `correctDailyStatus`, `exportMonth`, `correctTimestamp` | Seluruh 5 aksi koreksi admin & ekspor rekap kehadiran (harian/periode/bulanan) via `AdminAttendanceCorrectionService` |
| `AdminEmployeeController` | `index`, `export`, `create`, `store`, `show`, `edit`, `update`, `revealTemporaryPassword`, `rotateTemporaryPassword`, `resendActivation` | CRUD pegawai (`create`/`store` khusus Superadmin), ekspor direktori, serta manajemen kredensial awal (TTL 24 jam) |
| `AdminAuditLogController` | `index`, `export` | Pencarian, filter, dan ekspor jejak audit sistem |

### Admin — Pusat Pengajuan & Persetujuan (`app/Http/Controllers/Admin/Pengajuan/`)

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AdminPengajuanDispatchController` | `show`, `decide`, `attachment` | Dispatcher terpadu untuk detail, keputusan, dan lampiran berdasarkan `{type}/{model}` (`permohonan`, `lembur`, `reset-password`) |
| `AdminPengajuanExportController` | `__invoke` | Ekspor XLSX terpadu mengikuti tab dan filter aktif di `/admin/pengajuan` |
| `AdminPengajuanTabRedirectController` | `__invoke` | Redirect route index lama (`/admin/permohonan`, `/admin/lembur`, `/admin/permintaan-reset-password`) ke `/admin/pengajuan?tab=...` |
| `AdminLeaveRequestController` | `show`, `attachment`, `downloadAttachment`, `decide` | Detail, lampiran, dan keputusan permohonan izin/sakit/cuti |
| `AdminOvertimeRequestController` | `show`, `decide`, `allowClockOutWithoutPhoto`, `confirmActual`, `finalize` | Keputusan lembur, pengecualian foto mulai lembur, konfirmasi waktu aktual, dan finalisasi rentang lembur |
| `AdminPasswordResetRequestController` | `show`, `decide`, `approve`, `reject` | Persetujuan/penolakan permintaan reset password pegawai |

## Halaman Livewire Anonymous SFC (`resources/views/pages/**/⚡*.blade.php`)

| Route Name | URI | View | Peran |
|---|---|---|---|
| `profile.edit` | `/profil` | `resources/views/pages/employee/⚡profil.blade.php` | Profil pegawai, foto profil, nomor telepon, nomor rekening, dan upload KTP/NPWP |
| `lembur.index` | `/lembur` | `resources/views/pages/employee/⚡lembur.blade.php` | Pengajuan & riwayat lembur pegawai beserta modal konfirmasi pembatalan |
| `security.edit` | `/keamanan-akun` | `resources/views/pages/settings/⚡security.blade.php` | Ubah email, kirim verifikasi email, dan ubah password (`password.confirm`) |
| `admin.rekap-harian` | `/admin/rekap-harian` | `resources/views/pages/admin/⚡rekap-harian.blade.php` | Halaman tunggal **Rekap Kehadiran** (Mode Harian & Mode Bulanan per Pegawai), panel detail bukti, modal koreksi kontekstual 2-langkah, dan polling pembaruan |

## Komponen Livewire Berclass (`app/Livewire`)

| Class | View / Keterangan | Method Publik Utama |
|---|---|---|
| `App\Livewire\Employee\AttendancePage` | `resources/views/livewire/employee/attendance-page.blade.php` — halaman `/absensi` (clock-in/out, mulai lembur, pilihan `Kantor`/`Onsite` & zona waktu `WIB`/`WITA`/`WIT` per aksi, kamera/selfie, GPS, kalender mingguan/bulanan) | `mount`, `hydrate`, `updatedSelectedDate`, `updatedCalendarMonth`, `updatedTimezone`, `openMonthlyCalendar`, `closeMonthlyCalendar`, `shiftCalendarMonth`, `selectCalendarDate`, `selectDate`, `shiftWeek`, `requestOvertime`, `confirmWork`, `confirmTimezone`, `retakeSelfie`, `confirm`, `submit` + computed properties |
| `App\Livewire\Employee\LeaveRequestsList` | Tabel daftar permohonan terpadu di halaman `/permohonan` (sort server-side, pagination) | `boot`, `mount`, `sort`, `updating`, `rows`, `sortedRows`, `requests`, `render` |
| `App\Livewire\Admin\AdminPengajuan` | `resources/views/livewire/admin/pengajuan/index.blade.php` — halaman `/admin/pengajuan` (3 tab persetujuan terpadu, metrik, filter, ekspor) | `mount`, `setTab`, `applyFilters`, `resetFilters`, `setStatus`, `isColumnSortable`, `sortBy`, `items`, `metrics`, `tabCounts`, `leaveTypes`, `exportOptions`, `hasActiveFilters`, `exportSheets`, `activeFilterSummary` |
| `App\Livewire\Admin\Forms\PengajuanFilterForm` | Livewire Form object untuk filter draft/terapan `AdminPengajuan` | `apply`, `resetDraft`, `hasActiveFilters`, `syncDraftFromApplied` |
| `App\Livewire\Actions\Logout` | Aksi logout untuk Flux UI | `__invoke` |

## Catatan Pengembang

- Fitur Master Data Klien, Lokasi, dan Proyek serta alur Pengajuan Koreksi Absensi Pegawai dan `AttendanceFinding` telah dihapus penuh (*hard drop*).
- Resource `pegawai` hanya memiliki `index`, `create`/`store` (Superadmin), `show`, `edit`, `update` (tidak ada hapus permanen; gunakan status akun aktif/nonaktif).
- Parameter `{employee}` pada `/admin/pegawai/*` diikat otomatis ke model `App\Models\Employee`.
