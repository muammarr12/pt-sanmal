# Routes Aplikasi

Peta endpoint HTTP SanMal. **Sumber kebenaran adalah kode** (`routes/web.php`,
`routes/settings.php`, `bootstrap/app.php`, `config/fortify.php`), bukan dokumen
ini. Dokumen diperbarui terakhir pada commit `e5a840f` dan **sudah diverifikasi
langsung dengan Artisan**.

Regenerasi daftar aktual:

```bash
php artisan route:list --except-vendor --json   # route aplikasi (tanpa route paket)
php artisan route:list --json                   # termasuk Fortify/Flux/Livewire
php artisan route:list --path=admin             # memfilter sebagian
```

> Route bawaan paket (Flux `flux/*`, Livewire `livewire-*/…`, `storage/*`,
> `_boost/browser-logs`) ikut terdaftar di `route:list` tetapi **bukan** route
> aplikasi; jumlah di bawah tidak memuatnya.

## Ringkasan

| Kelompok | Jumlah |
|---|---|
| Route publik (tamu) | 7 |
| Route ganti password awal | 2 |
| Route bawaan Fortify | 9 |
| Area pegawai (auth penuh) | 26 |
| Settings (`routes/settings.php`) | 5 |
| Area Admin (`/admin`) | 50 |
| Health check | 1 |
| Fallback | 1 |
| **Total** | **101** |

Konvensi:

- URI berbahasa Indonesia (kecuali route bawaan Fortify/Flux/Livewire).
- Prefix `/admin` khusus manajemen, name prefix `admin.`.
- Halaman interaktif memakai Livewire (anonim SFC view berawalan `⚡` **atau**
  komponen berclass di `app/Livewire/`), didaftarkan lewat `Route::livewire()`;
  name route tetap HTTP.
- Semua route di group utama memakai middleware `auth`, `auth.session`,
  `EnsureUserIsActive`, `EnsurePasswordIsChanged`.

## Gate & Middleware

| Middleware | Efek | Dipakai |
|---|---|---|
| `auth` | Session guard `web`; tamu diarahkan ke login | Group utama |
| `auth.session` | Fortify AuthenticateSession: menolak session bila password berubah | Group utama |
| `EnsureUserIsActive` | `is_active=false` → logout, invalidate session, redirect `login` dengan error | Group utama + ganti password awal |
| `EnsurePasswordIsChanged` | `must_change_password=true` → redirect `account.password.first-change` (dikecualikan route first-change dan `logout`) | Group utama |
| `EnsureUserHasRole:admin,superadmin` | Role user harus termasuk daftar; selain itu 403 | Seluruh `/admin` |
| `EnsureUserHasRole:superadmin` | Khusus Superadmin | `/admin/pegawai/create`, `POST /admin/pegawai` |
| `password.confirm` | Re-autentikasi password sebelum halaman sensitif | `/keamanan-akun` |
| `throttle:*` | Rate limit per endpoint (detail di tabel) | Endpoint tertentu |
| `signed` | URL bertanda tangan | `verification.verify` |
| `guest` | Hanya untuk tamu | `GET /login` |

Role (`App\Enums\UserRole`): `superadmin`, `admin`, `employee`.

## 1. Route Publik (Tamu)

| Method | URI | Name | Action | Catatan |
|---|---|---|---|---|
| GET | `/` | `home` | redirect ke `/login` | |
| GET | `/aktivasi-akun/{token}` | `employee-activation.show` | `EmployeeAccountActivationController@show` | throttle 10/menit |
| POST | `/aktivasi-akun/{token}` | `employee-activation.store` | `EmployeeAccountActivationController@store` | throttle 5/menit |
| GET | `/ajukan-reset-password` | `password-reset.request.create` | `EmployeePasswordResetController@createRequest` | |
| POST | `/ajukan-reset-password` | `password-reset.request.store` | `EmployeePasswordResetController@storeRequest` | throttle 3/menit |
| GET | `/reset-password-disetujui/{token}` | `password-reset.show` | `EmployeePasswordResetController@show` | token hasil persetujuan admin |
| POST | `/reset-password-disetujui/{token}` | `password-reset.store` | `EmployeePasswordResetController@store` | throttle 5/menit |

## 2. Route Ganti Password Awal

Middleware: `auth`, `EnsureUserIsActive`. Inilah yang dikecualikan oleh
`EnsurePasswordIsChanged`.

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/ganti-password-awal` | `account.password.first-change` | `FirstPasswordChangeController@create` |
| POST | `/ganti-password-awal` | `account.password.first-change.store` | `FirstPasswordChangeController@store` |

## 3. Route Bawaan Fortify

`config/fortify.php` hanya mengaktifkan fitur `emailVerification`. Reset password,
registrasi, update profile/password, 2FA, dan passkey bawaan **tidak terdaftar** —
digantikan alur kustom di atas.

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/login` | `login` | `AuthenticatedSessionController@create`; middleware `guest` |
| POST | `/login` | `login.store` | `AuthenticatedSessionController@store`; throttle `login` |
| POST | `/logout` | `logout` | `AuthenticatedSessionController@destroy` |
| GET | `/email/verify` | `verification.notice` | `EmailVerificationPromptController` |
| GET | `/email/verify/{id}/{hash}` | `verification.verify` | `VerifyEmailController`; `signed`, throttle 3/jam |
| POST | `/email/verification-notification` | `verification.send` | `EmailVerificationNotificationController`; throttle |
| GET | `/user/confirm-password` | `password.confirm` | `ConfirmablePasswordController@show` |
| GET | `/user/confirmed-password-status` | `password.confirmation` | `ConfirmedPasswordStatusController@show` |
| POST | `/user/confirm-password` | `password.confirm.store` | `ConfirmablePasswordController@store` |

Halaman `forgot-password` / `reset-password` bawaan Fortify tidak terpakai karena
fitur `resetPasswords` nonaktif.

## 4. Area Pegawai (auth penuh)

Middleware: `auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`.

### Dashboard & Profil

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/dashboard` | `dashboard` | `AdminDashboardController` (invokable) |
| GET | `/dashboard-saya` | `my-dashboard` | `AdminDashboardController@myDashboard` |
| GET | `/profil/{user}/foto` | `profile-photo.show` | `ProfilePhotoController` (invokable) |
| GET | `/profil` | `profile.edit` | Livewire `pages::employee.employee-profile` |
| GET | `/profil-pegawai` | `employee-profile.edit` | redirect ke `/profil` |

### Notifikasi

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/notifikasi` | `notifications.index` | `NotificationController@index` |
| DELETE | `/notifikasi` | `notifications.destroy-all` | `NotificationController@destroyAll` |
| PATCH | `/notifikasi/{notification}/baca` | `notifications.read` | `NotificationController@read` |
| PATCH | `/notifikasi/baca-semua` | `notifications.read-all` | `NotificationController@readAll` |

### Absensi

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/absensi` | `absensi` | Livewire `App\Livewire\Employee\AttendancePage::class` |
| GET | `/absensi/reverse-geocode` | `absensi.reverse-geocode` | `AttendanceReverseGeocodeController`; throttle 30/menit |
| GET | `/riwayat-absensi` | `attendance-history.index` | `AttendanceHistoryController@index` |
| GET | `/riwayat-absensi/ekspor` | `attendance-history.export` | `AttendanceHistoryController@export` (XLSX) |
| GET | `/riwayat-absensi/{record}/foto` | `attendance-history.selfie` | `AttendanceSelfieController@showForEmployee` |
| GET | `/riwayat-absensi/{record}/foto/download` | `attendance-history.selfie.download` | `AttendanceSelfieController@downloadForEmployee` |

### Koreksi, Cuti, Lembur

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/koreksi-absensi/buat` | `attendance-corrections.create` | `AttendanceCorrectionController@create` |
| POST | `/koreksi-absensi` | `attendance-corrections.store` | `AttendanceCorrectionController@store` |
| PATCH | `/koreksi-absensi/{attendanceCorrection}/batalkan` | `attendance-corrections.cancel` | `AttendanceCorrectionController@cancel` |
| GET | `/permohonan` | `leave-requests.index` | `LeaveRequestController@index` |
| GET | `/permohonan/ekspor` | `leave-requests.export` | `LeaveRequestController@export` |
| GET | `/permohonan/buat` | `leave-requests.create` | `LeaveRequestController@create` |
| POST | `/permohonan` | `leave-requests.store` | `LeaveRequestController@store` |
| PATCH | `/permohonan/{leaveRequest}/batalkan` | `leave-requests.cancel` | `LeaveRequestController@cancel` |
| GET | `/lembur` | `overtime-requests.index` | `OvertimeRequestController@index` |
| POST | `/lembur` | `overtime-requests.store` | `OvertimeRequestController@store` |
| PATCH | `/lembur/{overtimeRequest}/batalkan` | `overtime-requests.cancel` | `OvertimeRequestController@cancel` |

## 5. Settings (`routes/settings.php`)

Middleware group sama dengan area pegawai.

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/settings` | — | redirect ke `/profil` |
| GET | `/settings/profile` | — | redirect ke `/profil` |
| GET | `/settings/appearance` | — | redirect ke `/profil` |
| GET | `/settings/security` | — | redirect ke `/keamanan-akun` |
| GET | `/keamanan-akun` | `security.edit` | Livewire `pages::settings.security`; middleware `password.confirm` |

## 6. Area Admin (`/admin`)

Middleware group: `auth`, `auth.session`, `EnsureUserIsActive`,
`EnsurePasswordIsChanged`, `EnsureUserHasRole:admin,superadmin`. Endpoint khusus
**Superadmin** ditandai **(S)**.

### Kehadiran & Selfie

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/kehadiran` | `admin.kehadiran` | Livewire `pages::admin.kehadiran` |
| GET | `/admin/kehadiran/ekspor` | `admin.kehadiran.export` | `AdminAttendanceExportController@export` |
| GET | `/admin/kehadiran/{record}/selfie` | `admin.attendance.selfie` | `AttendanceSelfieController@show` |
| GET | `/admin/kehadiran/{record}/selfie/download` | `admin.attendance.selfie.download` | `AttendanceSelfieController@download` |
| POST | `/admin/kehadiran/{record}/selfie/backup` | `admin.attendance.selfie.backup` | `AttendanceSelfieDriveController@store` |
| DELETE | `/admin/kehadiran/{record}/selfie/local` | `admin.attendance.selfie.delete-local` | `AttendanceSelfieDriveController@destroyLocal` |
| POST | `/admin/kehadiran/{record}/koreksi-waktu` | `admin.kehadiran.correct-timestamp` | `AdminAttendanceCorrectionController@correctTimestamp` |

### Data Master

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/klien` | `admin.klien.index` | `AdminClientController@index` |
| GET | `/admin/klien/create` | `admin.klien.create` | `AdminClientController@create` |
| POST | `/admin/klien` | `admin.klien.store` | `AdminClientController@store` |
| GET | `/admin/klien/{client}` | `admin.klien.show` | `AdminClientController@show` |
| GET | `/admin/klien/{client}/edit` | `admin.klien.edit` | `AdminClientController@edit` |
| PUT/PATCH | `/admin/klien/{client}` | `admin.klien.update` | `AdminClientController@update` |
| GET | `/admin/lokasi` | `admin.lokasi.index` | `AdminLocationController@index` |
| GET | `/admin/lokasi/create` | `admin.lokasi.create` | `AdminLocationController@create` |
| POST | `/admin/lokasi` | `admin.lokasi.store` | `AdminLocationController@store` |
| GET | `/admin/lokasi/{location}/edit` | `admin.lokasi.edit` | `AdminLocationController@edit` |
| PUT/PATCH | `/admin/lokasi/{location}` | `admin.lokasi.update` | `AdminLocationController@update` |
| GET | `/admin/lokasi/google-maps/resolve` | `admin.lokasi.google-maps.resolve` | `AdminLocationGeocodingController@resolveGoogleMapsUrl`; throttle 10/menit |
| GET | `/admin/lokasi/address-reverse` | `admin.lokasi.address-reverse` | `AdminLocationGeocodingController@reverse`; throttle 30/menit |
| GET | `/admin/proyek` | `admin.proyek.index` | `AdminProjectController@index` |
| GET | `/admin/proyek/create` | `admin.proyek.create` | `AdminProjectController@create` |
| POST | `/admin/proyek` | `admin.proyek.store` | `AdminProjectController@store` |
| GET | `/admin/proyek/{project}/edit` | `admin.proyek.edit` | `AdminProjectController@edit` |
| PUT/PATCH | `/admin/proyek/{project}` | `admin.proyek.update` | `AdminProjectController@update` |

> `Route::resource(..., except: ['destroy','show'])` untuk `locations` dan
> `projects`; `clients` hanya mengecualikan `destroy`. Detail lokasi/proyek
> diakses dari halaman Client.

### Pegawai

Parameter binding: URI `{employee}` (via `->parameters(['pegawai' => 'employee'])`).

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/pegawai` | `admin.employees.index` | `AdminEmployeeController@index` |
| GET | `/admin/pegawai/{employee}/edit` | `admin.employees.edit` | `AdminEmployeeController@edit` |
| PUT/PATCH | `/admin/pegawai/{employee}` | `admin.employees.update` | `AdminEmployeeController@update` |
| GET | `/admin/pegawai/create` | `admin.employees.create` | `AdminEmployeeController@create` **(S)** |
| POST | `/admin/pegawai` | `admin.employees.store` | `AdminEmployeeController@store` **(S)** |
| POST | `/admin/pegawai/{employee}/password-sementara` | `admin.employees.temporary-password` | `AdminEmployeeController@revealTemporaryPassword`; throttle 10/menit |
| POST | `/admin/pegawai/{employee}/kirim-aktivasi` | `admin.employees.resend-activation` | `AdminEmployeeController@resendActivation`; throttle 5/menit |
| POST | `/admin/pegawai/{employee}/rotasi-password-sementara` | `admin.employees.rotate-temporary-password` | `AdminEmployeeController@rotateTemporaryPassword`; throttle 5/menit |

### Alur Persetujuan

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/koreksi-absensi` | `admin.attendance-corrections.index` | `AdminAttendanceCorrectionController@index` |
| GET | `/admin/koreksi-absensi/{attendanceCorrection}` | `admin.attendance-corrections.show` | `AdminAttendanceCorrectionController@show` |
| GET | `/admin/koreksi-absensi/{attendanceCorrection}/lampiran` | `admin.attendance-corrections.attachment` | `AdminAttendanceCorrectionController@attachment` |
| POST | `/admin/koreksi-absensi/{attendanceCorrection}/keputusan` | `admin.attendance-corrections.decide` | `AdminAttendanceCorrectionController@decide` |
| GET | `/admin/permintaan-reset-password` | `admin.password-reset-requests.index` | `AdminPasswordResetRequestController@index` |
| POST | `/admin/permintaan-reset-password/{passwordResetRequest}/setujui` | `admin.password-reset-requests.approve` | `AdminPasswordResetRequestController@approve`; throttle 10/menit |
| POST | `/admin/permintaan-reset-password/{passwordResetRequest}/tolak` | `admin.password-reset-requests.reject` | `AdminPasswordResetRequestController@reject` |
| GET | `/admin/audit-log` | `admin.audit-logs.index` | `AdminAuditLogController@index` |
| GET | `/admin/permohonan` | `admin.leave-requests.index` | `AdminLeaveRequestController@index` |
| GET | `/admin/permohonan/{leaveRequest}` | `admin.leave-requests.show` | `AdminLeaveRequestController@show` |
| GET | `/admin/permohonan/{leaveRequest}/lampiran` | `admin.leave-requests.attachment` | `AdminLeaveRequestController@downloadAttachment` |
| POST | `/admin/permohonan/{leaveRequest}/keputusan` | `admin.leave-requests.decide` | `AdminLeaveRequestController@decide` |
| GET | `/admin/lembur` | `admin.overtime-requests.index` | `AdminOvertimeRequestController@index` |
| GET | `/admin/lembur/{overtimeRequest}` | `admin.overtime-requests.show` | `AdminOvertimeRequestController@show` |
| POST | `/admin/lembur/{overtimeRequest}/keputusan` | `admin.overtime-requests.decide` | `AdminOvertimeRequestController@decide` |
| POST | `/admin/lembur/{overtimeRequest}/finalisasi` | `admin.overtime-requests.finalize` | `AdminOvertimeRequestController@finalize` |
| POST | `/admin/lembur/{overtimeRequest}/pengecualian-foto` | `admin.overtime-requests.photo-exception` | `AdminOvertimeRequestController@allowClockOutWithoutPhoto` |

### Rekap Harian

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/rekap-harian` | `admin.daily-attendance` | Livewire `pages::admin.daily-attendance` |
| POST | `/admin/rekap-harian/koreksi` | `admin.daily-attendance.correct` | `AdminDailyAttendanceController@correctDailyStatus` |
| GET | `/admin/rekap-harian/export` | `admin.daily-attendance.export` | `AdminDailyAttendanceController@exportMonth` |

## 7. Halaman Livewire (Route::livewire)

Livewire v4 memasang komponen halaman dari view berawalan `⚡`. Route ini yang
memetakan URI → komponen; logika halaman ada di komponen Livewire, bukan
controller HTTP.

| Route name | URI | Komponen | View |
|---|---|---|---|
| `absensi` | `/absensi` | `App\Livewire\Employee\AttendancePage` (class) | `resources/views/livewire/employee/attendance-page.blade.php` |
| `profile.edit` | `/profil` | `pages::employee.employee-profile` (anonim SFC) | `resources/views/pages/employee/⚡employee-profile.blade.php` |
| `security.edit` | `/keamanan-akun` | `pages::settings.security` (anonim SFC) | `resources/views/pages/settings/⚡security.blade.php` |
| `admin.kehadiran` | `/admin/kehadiran` | `pages::admin.kehadiran` (anonim SFC) | `resources/views/pages/admin/⚡kehadiran.blade.php` |
| `admin.daily-attendance` | `/admin/rekap-harian` | `pages::admin.daily-attendance` (anonim SFC) | `resources/views/pages/admin/⚡daily-attendance.blade.php` |

## 8. Lainnya

| Method | URI | Name | Keterangan |
|---|---|---|---|
| GET | `/up` | — | Health check (`bootstrap/app.php`); mengembalikan 200 OK |
| fallback | `*` | — | Guest → redirect `login`; auth → 404. Path admin berbahasa Inggris yang pernah dipakai untuk klien/lokasi/proyek (termasuk nested path) → 404 untuk semua pengguna. |

## 9. Console Commands

| Command | Deskripsi | Jadwal |
|---|---|---|
| `sanmal:bootstrap-superadmin` | Buat superadmin pertama dari konfigurasi lingkungan | manual |
| `sanmal:recover-superadmin` | Pulihkan akses superadmin melalui terminal | manual |
| `attendance:detect-findings` | Deteksi sesi absensi terbuka di atas ambang peninjauan | every 5 menit |
| `overtime:refresh-states` | Pengingat lembur + perbarui status saat jadwal tiba | every 1 menit |
| `inspire` | Default Laravel | manual |

Jadwal didefinisikan di `routes/console.php` dengan `withoutOverlapping()`.
