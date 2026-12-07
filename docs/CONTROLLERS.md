# Controllers & Komponen Livewire

Referensi pengembang untuk titik masuk HTTP, komponen Livewire, serta method publik yang tersedia. **Sumber kebenaran adalah kode**; dokumen ini diperbarui pada commit `3b18de0` dan diverifikasi melalui reflection PHP.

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
| `ProfilePhotoController` | `__invoke` | Streaming foto profil pengguna |

### Dashboard, Notifikasi & Pusat Unduhan

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AdminDashboardController` | `__invoke`, `myDashboard` | `/dashboard` (sesuai role) & `/dashboard-saya` (dashboard pribadi admin) |
| `NotificationController` | `index`, `destroyAll`, `read`, `readAll` | Inbox notifikasi (`/notifikasi`) |
| `ExportCenterController` | `index`, `download`, `destroy` | Pusat Unduhan `/ekspor` untuk ekspor latar belakang (retensi 7 hari) |

### Area Pegawai — Absensi, Koreksi, Permohonan & Lembur

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AttendanceHistoryController` | `index`, `export` | Riwayat absensi pegawai & ekspor XLSX (sinkron/antrean) |
| `AttendanceReverseGeocodeController` | `__invoke` | Reverse geocoding koordinat GPS saat absensi |
| `AttendanceSelfieController` | `showForEmployee`, `downloadForEmployee`, `show`, `download` | Melihat & mengunduh foto selfie (pegawai sendiri / admin) |
| `AttendanceSelfieDriveController` | `store`, `destroyLocal` | Backup foto selfie ke Google Drive & hapus salinan lokal terverifikasi |
| `AttendanceCorrectionController` | `create`, `store`, `cancel` | Pengajuan & pembatalan koreksi absensi (4 jenis koreksi) |
| `LeaveRequestController` | `index`, `export`, `create`, `store`, `attachment`, `cancel` | Daftar (Livewire), buat, unduh lampiran, ekspor XLSX, dan batalkan permohonan |
| `OvertimeRequestController` | `cancel` | Pembatalan pengajuan lembur (daftar & pembuatan kini di Livewire `pages::employee.lembur`) |
| `EmployeeOvertimeExportController` | `__invoke` | Ekspor XLSX daftar lembur milik pegawai (`/lembur/ekspor`) |

### Admin — Kehadiran & Rekap Harian

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AdminAttendanceExportController` | `export` | Ekspor XLSX kehadiran admin (sinkron ≤ 500 baris / antrean > 500 baris) |
| `AdminDailyAttendanceController` | `correctDailyStatus`, `correctTimestamp`, `exportMonth` | Koreksi status harian (`/admin/rekap-harian/koreksi`), koreksi jam event (`/admin/kehadiran/{record}/koreksi-waktu`), dan ekspor rekap harian |

### Admin — Data Master (Klien, Lokasi, Proyek, Pegawai) & Audit Log

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AdminClientController` | `index`, `export`, `show`, `create`, `store`, `edit`, `update` | Manajemen klien (beserta tab lokasi kantor) & ekspor direktori klien |
| `AdminLocationController` | `index`, `create`, `store`, `edit`, `update` | `index` mengarahkan ke `admin.klien.index`; CRUD lokasi kantor & site klien |
| `AdminLocationGeocodingController` | `resolveGoogleMapsUrl`, `reverse` | Resolver tautan Google Maps & reverse geocoding alamat lokasi |
| `AdminProjectController` | `index`, `create`, `store`, `show`, `edit`, `update`, `updateStatus` | CRUD proyek, halaman detail, dan ubah status proyek |
| `AdminProjectExportController` | `directory`, `timesheet` | Ekspor XLSX direktori proyek & timesheet per proyek |
| `AdminEmployeeController` | `index`, `export`, `create`, `store`, `show`, `edit`, `update`, `revealTemporaryPassword`, `rotateTemporaryPassword`, `resendActivation` | CRUD pegawai (`create`/`store` khusus Superadmin), ekspor direktori, serta manajemen kredensial awal (TTL 24 jam) |
| `AdminAuditLogController` | `index`, `export` | Pencarian, filter, dan ekspor jejak audit sistem |

### Admin — Pusat Pengajuan & Persetujuan (`app/Http/Controllers/Admin/Pengajuan/`)

| Controller | Method Publik | Keterangan |
|---|---|---|
| `AdminPengajuanDispatchController` | `show`, `decide`, `attachment` | Dispatcher terpadu untuk detail, keputusan, dan lampiran berdasarkan `{type}/{model}` |
| `AdminPengajuanExportController` | `__invoke` | Ekspor XLSX terpadu mengikuti tab dan filter aktif di `/admin/pengajuan` |
| `AdminPengajuanTabRedirectController` | `__invoke` | Redirect route index lama (`/admin/permohonan`, `/admin/lembur`, `/admin/koreksi-absensi`, `/admin/permintaan-reset-password`) ke `/admin/pengajuan?tab=...` |
| `AdminLeaveRequestController` | `show`, `attachment`, `downloadAttachment`, `decide` | Detail, lampiran, dan keputusan permohonan izin/sakit/cuti |
| `AdminOvertimeRequestController` | `show`, `decide`, `allowClockOutWithoutPhoto`, `finalize` | Keputusan lembur, pengecualian foto mulai lembur, dan finalisasi rentang lembur |
| `AdminAttendanceCorrectionController` | `show`, `attachment`, `decide` | Detail, lampiran, dan keputusan koreksi absensi via `ApproveAttendanceCorrection` |
| `AdminPasswordResetRequestController` | `show`, `decide`, `approve`, `reject` | Persetujuan/penolakan permintaan reset password pegawai |

## Halaman Livewire Anonymous SFC (`resources/views/pages/**/⚡*.blade.php`)

| Route Name | URI | View | Peran |
|---|---|---|---|
| `profile.edit` | `/profil` | `resources/views/pages/employee/⚡profil.blade.php` | Profil pegawai, foto profil, dan nomor telepon |
| `lembur.index` | `/lembur` | `resources/views/pages/employee/⚡lembur.blade.php` | Pengajuan & riwayat lembur pegawai beserta modal konfirmasi pembatalan |
| `security.edit` | `/keamanan-akun` | `resources/views/pages/settings/⚡security.blade.php` | Ubah email, kirim verifikasi email, dan ubah password (`password.confirm`) |
| `admin.kehadiran` | `/admin/kehadiran` | `resources/views/pages/admin/⚡kehadiran.blade.php` | Monitoring log kehadiran, filter, tinjau temuan, koreksi jam, dan backup selfie |
| `admin.rekap-harian` | `/admin/rekap-harian` | `resources/views/pages/admin/⚡rekap-harian.blade.php` | Rekap status kehadiran harian seluruh pegawai aktif, koreksi status, dan polling pembaruan |

## Komponen Livewire Berclass (`app/Livewire`)

| Class | View / Keterangan | Method Publik Utama |
|---|---|---|
| `App\Livewire\Employee\AttendancePage` | `resources/views/livewire/employee/attendance-page.blade.php` — halaman `/absensi` (clock-in/out, mulai lembur, kamera/selfie, GPS, kalender mingguan/bulanan) | `mount`, `hydrate`, `confirm`, `submit`, `retakeSelfie`, `requestOvertime`, `selectDate`, `shiftWeek`, `openMonthlyCalendar`, `closeMonthlyCalendar`, `shiftCalendarMonth`, `selectCalendarDate` + computed properties |
| `App\Livewire\Employee\LeaveRequestsList` | Tabel daftar permohonan terpadu di halaman `/permohonan` (sort server-side, pagination) | `boot`, `mount`, `sort`, `updating`, `rows`, `sortedRows`, `requests`, `render` |
| `App\Livewire\Admin\AdminPengajuan` | `resources/views/livewire/admin/pengajuan/index.blade.php` — halaman `/admin/pengajuan` (4 tab persetujuan terpadu, metrik, filter, ekspor) | `mount`, `setTab`, `applyFilters`, `resetFilters`, `setStatus`, `sortBy`, `items`, `metrics`, `tabCounts`, `leaveTypes`, `exportOptions`, `exportSheets` |
| `App\Livewire\Admin\Forms\PengajuanFilterForm` | Livewire Form object untuk filter draft/terapan `AdminPengajuan` | `apply`, `resetDraft`, `hasActiveFilters`, `syncDraftFromApplied` |
| `App\Livewire\Admin\ProjectDirectory` | Direktori proyek interaktif di `/admin/proyek` (filter klien/lokasi/jenis/status/overdue, sort, metrik, tautan ekspor) | `boot`, `mount`, `applyFilters`, `resetFilters`, `toggleOverdue`, `setStatusFilter`, `sortBy`, `setSortOption`, `projects`, `metrics`, `exportUrl` |
| `App\Livewire\Actions\Logout` | Aksi logout untuk Flux UI | `__invoke` |

## Catatan Pengembang

- `AdminLocationController::index` melakukan redirect ke `admin.klien.index` (daftar lokasi kantor dan site klien terintegrasi pada halaman Klien).
- Resource `lokasi` tidak memiliki route `show`/`destroy`; resource `klien` dan `proyek` memiliki `show` tetapi tidak memiliki `destroy`; resource `pegawai` hanya memiliki `index`, `create`/`store` (Superadmin), `show`, `edit`, `update` (tidak ada hapus permanen; gunakan status akun aktif/nonaktif).
- Parameter `{employee}` pada `/admin/pegawai/*` diikat otomatis ke model `App\Models\Employee`.
