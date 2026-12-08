# Routes Aplikasi

Peta endpoint HTTP SanMal. **Sumber kebenaran adalah kode** (`routes/web.php`, `routes/settings.php`, `routes/console.php`, `bootstrap/app.php`, `config/fortify.php`). Dokumen diperbarui pada commit `3b18de0` dan **diverifikasi langsung melalui router Laravel**.

Regenerasi daftar aktual:

```bash
php artisan route:list --except-vendor --json   # route aplikasi (tanpa route paket)
php artisan route:list --json                   # termasuk Fortify/Flux/Livewire
php artisan route:list --path=admin             # memfilter prefix admin
```

> Route internal paket (`flux/*`, `livewire*`, `storage/*`, `_boost/*`, `sanctum/*`, `broadcasting/*`) tidak dihitung dalam tabel di bawah.

## Ringkasan

| Kelompok | Jumlah |
|---|---:|
| Route publik (tamu) | 7 |
| Route ganti password awal | 2 |
| Route bawaan Fortify | 9 |
| Area pegawai (auth penuh) | 30 |
| Settings (`routes/settings.php`) | 5 |
| Area Admin (`/admin`) | 66 |
| Health check (`/up`) | 1 |
| Fallback | 1 |
| **Total (non-vendor)** | **121** |

Konvensi:

- URI dan route name berbahasa Indonesia (kecuali route bawaan Fortify dan `profile.edit` / `security.edit` / `dashboard` / `my-dashboard`).
- Prefix `/admin` khusus manajemen dengan name prefix `admin.`.
- Halaman interaktif Livewire didaftarkan via `Route::livewire(...)`.
- Seluruh route pada grup utama dilindungi oleh `auth`, `auth.session`, `EnsureUserIsActive`, dan `EnsurePasswordIsChanged`.

## Gate & Middleware

| Middleware | Efek | Cakupan |
|---|---|---|
| `auth` | Session guard `web`; tamu diarahkan ke `/login` | Grup utama |
| `auth.session` | Fortify AuthenticateSession: menolak session lama bila password berubah | Grup utama |
| `EnsureUserIsActive` | `is_active = false` → logout, invalidate session, redirect `login` | Grup utama + ganti password awal |
| `EnsurePasswordIsChanged` | `must_change_password = true` → redirect `account.password.first-change` | Grup utama |
| `EnsureUserHasRole:admin,superadmin` | Hanya role `admin` dan `superadmin` (selain itu HTTP 403) | Seluruh `/admin/*` |
| `EnsureUserHasRole:superadmin` | Khusus role `superadmin` | `GET /admin/pegawai/create`, `POST /admin/pegawai` |
| `password.confirm` | Konfirmasi ulang password sebelum membuka pengaturan keamanan | `/keamanan-akun` |
| `throttle:*` | Pembatasan laju permintaan per endpoint | Endpoint sensitif / eksternal |
| `signed` | Validasi tanda tangan URL | `verification.verify` |
| `guest` | Khusus pengguna belum login | `GET/POST /login` |

Role (`App\Enums\UserRole`): `superadmin` (Super Admin), `admin` (Administrator), `employee` (Pegawai).

## 1. Route Publik (Tamu)

| Method | URI | Name | Action | Catatan |
|---|---|---|---|---|
| ANY | `/` | `home` | redirect ke `/login` | |
| GET | `/aktivasi-akun/{token}` | `employee-activation.show` | `EmployeeAccountActivationController@show` | throttle 10/menit |
| POST | `/aktivasi-akun/{token}` | `employee-activation.store` | `EmployeeAccountActivationController@store` | throttle 5/menit |
| GET | `/ajukan-reset-password` | `password-reset.request.create` | `EmployeePasswordResetController@createRequest` | |
| POST | `/ajukan-reset-password` | `password-reset.request.store` | `EmployeePasswordResetController@storeRequest` | throttle 3/menit |
| GET | `/reset-password-disetujui/{token}` | `password-reset.show` | `EmployeePasswordResetController@show` | token hasil persetujuan admin |
| POST | `/reset-password-disetujui/{token}` | `password-reset.store` | `EmployeePasswordResetController@store` | throttle 5/menit |

## 2. Route Ganti Password Awal

Middleware: `auth`, `EnsureUserIsActive` (dikecualikan dari `EnsurePasswordIsChanged`).

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/ganti-password-awal` | `account.password.first-change` | `FirstPasswordChangeController@create` |
| POST | `/ganti-password-awal` | `account.password.first-change.store` | `FirstPasswordChangeController@store` |

## 3. Route Bawaan Fortify

`config/fortify.php` hanya mengaktifkan fitur `emailVerification`. Fitur registrasi, reset password, update profil/password, 2FA, dan passkey bawaan Fortify dinonaktifkan dan diganti alur kustom.

| Method | URI | Name | Action | Catatan |
|---|---|---|---|---|
| GET | `/login` | `login` | `AuthenticatedSessionController@create` | middleware `guest` |
| POST | `/login` | `login.store` | `AuthenticatedSessionController@store` | middleware `guest`, throttle `login` |
| POST | `/logout` | `logout` | `AuthenticatedSessionController@destroy` | middleware `auth` |
| GET | `/email/verify` | `verification.notice` | `EmailVerificationPromptController` | |
| GET | `/email/verify/{id}/{hash}` | `verification.verify` | `VerifyEmailController` | `signed`, throttle `verification` |
| POST | `/email/verification-notification` | `verification.send` | `EmailVerificationNotificationController@store` | throttle `verification` |
| GET | `/user/confirm-password` | `password.confirm` | `ConfirmablePasswordController@show` | |
| GET | `/user/confirmed-password-status` | `password.confirmation` | `ConfirmedPasswordStatusController@show` | |
| POST | `/user/confirm-password` | `password.confirm.store` | `ConfirmablePasswordController@store` | |

## 4. Area Pegawai (Auth Penuh)

Middleware: `auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`.

### Dashboard & Profil (5)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/dashboard` | `dashboard` | `AdminDashboardController` (invokable; merender dashboard sesuai role) |
| GET | `/dashboard-saya` | `my-dashboard` | `AdminDashboardController@myDashboard` (dashboard pribadi bagi admin berprofil pegawai) |
| GET | `/profil/{user}/foto` | `profile-photo.show` | `ProfilePhotoController` (invokable) |
| GET | `/profil` | `profile.edit` | Livewire `pages::employee.profil` |
| ANY | `/profil-pegawai` | `employee-profile.edit` | redirect ke `/profil` |

### Notifikasi (4)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/notifikasi` | `notifikasi.index` | `NotificationController@index` |
| DELETE | `/notifikasi` | `notifikasi.destroy-all` | `NotificationController@destroyAll` |
| PATCH | `/notifikasi/{notification}/baca` | `notifikasi.read` | `NotificationController@read` |
| PATCH | `/notifikasi/baca-semua` | `notifikasi.read-all` | `NotificationController@readAll` |

### Pusat Unduhan / Ekspor (3)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/ekspor` | `ekspor.index` | `ExportCenterController@index` |
| GET | `/ekspor/{exportRequest}/unduh` | `ekspor.download` | `ExportCenterController@download` |
| DELETE | `/ekspor/{exportRequest}` | `ekspor.destroy` | `ExportCenterController@destroy` |

### Absensi & Riwayat (6)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/absensi` | `absensi` | Livewire `App\Livewire\Employee\AttendancePage` |
| GET | `/absensi/reverse-geocode` | `absensi.reverse-geocode` | `AttendanceReverseGeocodeController` (throttle 30/menit) |
| GET | `/riwayat-absensi` | `riwayat-absensi.index` | `AttendanceHistoryController@index` |
| GET | `/riwayat-absensi/ekspor` | `riwayat-absensi.export` | `AttendanceHistoryController@export` (XLSX sinkron / antrean) |
| GET | `/riwayat-absensi/{record}/foto` | `riwayat-absensi.selfie` | `AttendanceSelfieController@showForEmployee` |
| GET | `/riwayat-absensi/{record}/foto/download` | `riwayat-absensi.selfie.download` | `AttendanceSelfieController@downloadForEmployee` |

### Koreksi Absensi, Permohonan & Lembur (12)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/koreksi-absensi/buat` | `koreksi-absensi.create` | `AttendanceCorrectionController@create` |
| POST | `/koreksi-absensi` | `koreksi-absensi.store` | `AttendanceCorrectionController@store` |
| PATCH | `/koreksi-absensi/{attendanceCorrection}/batalkan` | `koreksi-absensi.cancel` | `AttendanceCorrectionController@cancel` |
| GET | `/permohonan` | `permohonan.index` | `LeaveRequestController@index` |
| GET | `/permohonan/ekspor` | `permohonan.export` | `LeaveRequestController@export` (XLSX) |
| GET | `/permohonan/buat` | `permohonan.create` | `LeaveRequestController@create` |
| POST | `/permohonan` | `permohonan.store` | `LeaveRequestController@store` |
| GET | `/permohonan/{leaveRequest}/lampiran` | `permohonan.attachment` | `LeaveRequestController@attachment` |
| PATCH | `/permohonan/{leaveRequest}/batalkan` | `permohonan.cancel` | `LeaveRequestController@cancel` |
| GET | `/lembur` | `lembur.index` | Livewire `pages::employee.lembur` |
| GET | `/lembur/ekspor` | `lembur.export` | `EmployeeOvertimeExportController` (XLSX) |
| PATCH | `/lembur/{overtimeRequest}/batalkan` | `lembur.cancel` | `OvertimeRequestController@cancel` |

## 5. Settings (`routes/settings.php`)

Middleware grup sama dengan area pegawai.

| Method | URI | Name | Action |
|---|---|---|---|
| ANY | `/settings` | — | redirect ke `/profil` |
| ANY | `/settings/profile` | — | redirect ke `/profil` |
| ANY | `/settings/appearance` | — | redirect ke `/profil` |
| ANY | `/settings/security` | — | redirect ke `/keamanan-akun` |
| GET | `/keamanan-akun` | `security.edit` | Livewire `pages::settings.security` (`password.confirm`) |

## 6. Area Admin (`/admin`)

Middleware grup: `auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`, `EnsureUserHasRole:admin,superadmin`. Endpoint khusus **Superadmin** ditandai **(S)**.

### Kehadiran, Selfie & Koreksi Waktu (7)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/kehadiran` | `admin.kehadiran` | Livewire `pages::admin.kehadiran` |
| GET | `/admin/kehadiran/ekspor` | `admin.kehadiran.export` | `AdminAttendanceExportController@export` |
| GET | `/admin/kehadiran/{record}/selfie` | `admin.attendance.selfie` | `AttendanceSelfieController@show` |
| GET | `/admin/kehadiran/{record}/selfie/download` | `admin.attendance.selfie.download` | `AttendanceSelfieController@download` |
| POST | `/admin/kehadiran/{record}/selfie/backup` | `admin.attendance.selfie.backup` | `AttendanceSelfieDriveController@store` |
| DELETE | `/admin/kehadiran/{record}/selfie/local` | `admin.attendance.selfie.delete-local` | `AttendanceSelfieDriveController@destroyLocal` |
| POST | `/admin/kehadiran/{record}/koreksi-waktu` | `admin.kehadiran.correct-timestamp` | `AdminDailyAttendanceController@correctTimestamp` |

### Rekap Harian (3)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/rekap-harian` | `admin.rekap-harian` | Livewire `pages::admin.rekap-harian` |
| POST | `/admin/rekap-harian/koreksi` | `admin.rekap-harian.correct` | `AdminDailyAttendanceController@correctDailyStatus` |
| GET | `/admin/rekap-harian/export` | `admin.rekap-harian.export` | `AdminDailyAttendanceController@exportMonth` |

### Data Master — Klien, Lokasi & Proyek (23)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/klien` | `admin.klien.index` | `AdminClientController@index` |
| GET | `/admin/klien/ekspor` | `admin.klien.export` | `AdminClientController@export` |
| GET | `/admin/klien/create` | `admin.klien.create` | `AdminClientController@create` |
| POST | `/admin/klien` | `admin.klien.store` | `AdminClientController@store` |
| GET | `/admin/klien/{client}` | `admin.klien.show` | `AdminClientController@show` |
| GET | `/admin/klien/{client}/edit` | `admin.klien.edit` | `AdminClientController@edit` |
| PUT\|PATCH | `/admin/klien/{client}` | `admin.klien.update` | `AdminClientController@update` |
| GET | `/admin/lokasi` | `admin.lokasi.index` | `AdminLocationController@index` (redirect ke `admin.klien.index`) |
| GET | `/admin/lokasi/create` | `admin.lokasi.create` | `AdminLocationController@create` |
| POST | `/admin/lokasi` | `admin.lokasi.store` | `AdminLocationController@store` |
| GET | `/admin/lokasi/{location}/edit` | `admin.lokasi.edit` | `AdminLocationController@edit` |
| PUT\|PATCH | `/admin/lokasi/{location}` | `admin.lokasi.update` | `AdminLocationController@update` |
| GET | `/admin/lokasi/google-maps/resolve` | `admin.lokasi.google-maps.resolve` | `AdminLocationGeocodingController@resolveGoogleMapsUrl` (throttle 10/menit) |
| GET | `/admin/lokasi/address-reverse` | `admin.lokasi.address-reverse` | `AdminLocationGeocodingController@reverse` (throttle 30/menit) |
| GET | `/admin/proyek` | `admin.proyek.index` | `AdminProjectController@index` |
| GET | `/admin/proyek/ekspor` | `admin.proyek.export` | `AdminProjectExportController@directory` |
| GET | `/admin/proyek/{project}/timesheet/ekspor` | `admin.proyek.export-timesheet` | `AdminProjectExportController@timesheet` |
| GET | `/admin/proyek/create` | `admin.proyek.create` | `AdminProjectController@create` |
| POST | `/admin/proyek` | `admin.proyek.store` | `AdminProjectController@store` |
| GET | `/admin/proyek/{project}` | `admin.proyek.show` | `AdminProjectController@show` |
| GET | `/admin/proyek/{project}/edit` | `admin.proyek.edit` | `AdminProjectController@edit` |
| PUT\|PATCH | `/admin/proyek/{project}` | `admin.proyek.update` | `AdminProjectController@update` |
| PATCH | `/admin/proyek/{project}/status` | `admin.proyek.status` | `AdminProjectController@updateStatus` |

### Pegawai (10)

Parameter binding: URI `{employee}` (`->parameters(['pegawai' => 'employee'])`).

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/pegawai` | `admin.pegawai.index` | `AdminEmployeeController@index` |
| GET | `/admin/pegawai/ekspor` | `admin.pegawai.export` | `AdminEmployeeController@export` |
| GET | `/admin/pegawai/create` | `admin.pegawai.create` | `AdminEmployeeController@create` **(S)** |
| POST | `/admin/pegawai` | `admin.pegawai.store` | `AdminEmployeeController@store` **(S)** |
| GET | `/admin/pegawai/{employee}` | `admin.pegawai.show` | `AdminEmployeeController@show` |
| GET | `/admin/pegawai/{employee}/edit` | `admin.pegawai.edit` | `AdminEmployeeController@edit` |
| PUT\|PATCH | `/admin/pegawai/{employee}` | `admin.pegawai.update` | `AdminEmployeeController@update` |
| POST | `/admin/pegawai/{employee}/password-sementara` | `admin.pegawai.temporary-password` | `AdminEmployeeController@revealTemporaryPassword` (throttle 10/menit) |
| POST | `/admin/pegawai/{employee}/kirim-aktivasi` | `admin.pegawai.resend-activation` | `AdminEmployeeController@resendActivation` (throttle 5/menit) |
| POST | `/admin/pegawai/{employee}/rotasi-password-sementara` | `admin.pegawai.rotate-temporary-password` | `AdminEmployeeController@rotateTemporaryPassword` (throttle 5/menit) |

### Pusat Pengajuan & Alur Persetujuan (21)

Halaman daftar terpadu berada di `/admin/pengajuan` dengan 4 tab (`permohonan`, `lembur`, `koreksi-absensi`, `reset-password`). Route index lama mengarahkan otomatis ke tab terkait via `AdminPengajuanTabRedirectController`.

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/pengajuan` | `admin.pengajuan` | Livewire `App\Livewire\Admin\AdminPengajuan` |
| GET | `/admin/pengajuan/ekspor` | `admin.pengajuan.export` | `AdminPengajuanExportController` |
| GET | `/admin/pengajuan/{type}/{model}` | `admin.pengajuan.show` | `AdminPengajuanDispatchController@show` |
| POST | `/admin/pengajuan/{type}/{model}/keputusan` | `admin.pengajuan.decide` | `AdminPengajuanDispatchController@decide` |
| GET | `/admin/pengajuan/{type}/{model}/attachment` | `admin.pengajuan.attachment` | `AdminPengajuanDispatchController@attachment` |
| GET | `/admin/permohonan` | `admin.permohonan.index` | `AdminPengajuanTabRedirectController` → tab `permohonan` |
| GET | `/admin/permohonan/{leaveRequest}` | `admin.permohonan.show` | `AdminLeaveRequestController@show` |
| GET | `/admin/permohonan/{leaveRequest}/lampiran` | `admin.permohonan.attachment` | `AdminLeaveRequestController@downloadAttachment` |
| POST | `/admin/permohonan/{leaveRequest}/keputusan` | `admin.permohonan.decide` | `AdminLeaveRequestController@decide` |
| GET | `/admin/lembur` | `admin.lembur.index` | `AdminPengajuanTabRedirectController` → tab `lembur` |
| GET | `/admin/lembur/{overtimeRequest}` | `admin.lembur.show` | `AdminOvertimeRequestController@show` |
| POST | `/admin/lembur/{overtimeRequest}/keputusan` | `admin.lembur.decide` | `AdminOvertimeRequestController@decide` |
| POST | `/admin/lembur/{overtimeRequest}/finalisasi` | `admin.lembur.finalize` | `AdminOvertimeRequestController@finalize` |
| POST | `/admin/lembur/{overtimeRequest}/pengecualian-foto` | `admin.lembur.photo-exception` | `AdminOvertimeRequestController@allowClockOutWithoutPhoto` |
| GET | `/admin/koreksi-absensi` | `admin.koreksi-absensi.index` | `AdminPengajuanTabRedirectController` → tab `koreksi-absensi` |
| GET | `/admin/koreksi-absensi/{attendanceCorrection}` | `admin.koreksi-absensi.show` | `AdminAttendanceCorrectionController@show` |
| GET | `/admin/koreksi-absensi/{attendanceCorrection}/lampiran` | `admin.koreksi-absensi.attachment` | `AdminAttendanceCorrectionController@attachment` |
| POST | `/admin/koreksi-absensi/{attendanceCorrection}/keputusan` | `admin.koreksi-absensi.decide` | `AdminAttendanceCorrectionController@decide` |
| GET | `/admin/permintaan-reset-password` | `admin.permintaan-reset-password.index` | `AdminPengajuanTabRedirectController` → tab `reset-password` |
| POST | `/admin/permintaan-reset-password/{passwordResetRequest}/setujui` | `admin.permintaan-reset-password.approve` | `AdminPasswordResetRequestController@approve` (throttle 10/menit) |
| POST | `/admin/permintaan-reset-password/{passwordResetRequest}/tolak` | `admin.permintaan-reset-password.reject` | `AdminPasswordResetRequestController@reject` |

### Audit Log (2)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/audit-log` | `admin.audit-log.index` | `AdminAuditLogController@index` |
| GET | `/admin/audit-log/ekspor` | `admin.audit-log.export` | `AdminAuditLogController@export` |

## 7. Halaman Livewire (`Route::livewire`)

| Route name | URI | Komponen / View | Tipe |
|---|---|---|---|
| `absensi` | `/absensi` | `App\Livewire\Employee\AttendancePage` (`resources/views/livewire/employee/attendance-page.blade.php`) | Class |
| `profile.edit` | `/profil` | `pages::employee.profil` (`resources/views/pages/employee/⚡profil.blade.php`) | Anonymous SFC |
| `lembur.index` | `/lembur` | `pages::employee.lembur` (`resources/views/pages/employee/⚡lembur.blade.php`) | Anonymous SFC |
| `security.edit` | `/keamanan-akun` | `pages::settings.security` (`resources/views/pages/settings/⚡security.blade.php`) | Anonymous SFC |
| `admin.kehadiran` | `/admin/kehadiran` | `pages::admin.kehadiran` (`resources/views/pages/admin/⚡kehadiran.blade.php`) | Anonymous SFC |
| `admin.rekap-harian` | `/admin/rekap-harian` | `pages::admin.rekap-harian` (`resources/views/pages/admin/⚡rekap-harian.blade.php`) | Anonymous SFC |
| `admin.pengajuan` | `/admin/pengajuan` | `App\Livewire\Admin\AdminPengajuan` (`resources/views/livewire/admin/pengajuan/index.blade.php`) | Class |

## 8. Health Check & Fallback

| Method | URI | Keterangan |
|---|---|---|
| GET | `/up` | Health check (`bootstrap/app.php`), mengembalikan HTTP 200 OK |
| GET | `/{fallbackPlaceholder}` | Path lama bahasa Inggris (`/admin/clients*`, `/admin/locations*`, `/admin/projects*`) selalu 404; selain itu tamu diarahkan ke `/login`, pengguna login mendapat 404 |

## 9. Console Commands & Jadwal (`routes/console.php`)

| Command | Deskripsi | Jadwal |
|---|---|---|
| `overtime:refresh-states` | Pengingat lembur & pembaruan status saat jadwal tiba | Setiap menit (`withoutOverlapping`) |
| `attendance:detect-findings` | Deteksi sesi absensi terbuka melewati ambang peninjauan | Setiap 5 menit (`withoutOverlapping`) |
| `exports:prune` | Hapus file ekspor privat melewati retensi 7 hari | Harian pukul 02:00 (`withoutOverlapping`) |
| `queue:work --stop-when-empty --tries=3 --max-time=50` | Memproses antrean background (termasuk ekspor besar & email) pada hosting cPanel | Setiap menit bila `queue.default != sync` |
| `sanmal:bootstrap-superadmin` | Membuat akun superadmin awal dari variabel `.env` | Manual |
| `sanmal:recover-superadmin` | Memulihkan akses superadmin melalui terminal | Manual |
| `attendance:repair-corrected-sessions` | Utilitas perbaikan tautan lembur & temuan pada koreksi lupa pulang (mendukung `--dry-run`) | Manual |
| `inspire` | Bawaan Laravel | Manual |
