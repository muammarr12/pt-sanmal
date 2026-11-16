# Routes Aplikasi

Dokumen ini memetakan seluruh endpoint HTTP yang terdaftar pada branch `main` (commit `063c481`), beserta middleware, role yang dibutuhkan, dan action yang menanganinya.

Source kebenaran: `routes/web.php`, `routes/settings.php`, `routes/console.php`, `bootstrap/app.php`, serta registrasi route bawaan **Laravel Fortify v1.41.0**.

Untuk daftar aktual dari environment lokal:

```bash
php artisan route:list --columns=method,uri,name,middleware
```

> Dokumen ini disusun dari source code karena PHP/Composer belum terpasang di environment penyusunan. Regenerasi dengan perintah di atas bila ada perubahan route.

## Ringkasan

| Kelompok | Jumlah |
|---|---|
| Route publik (tamu) | 7 |
| Route ganti password awal (auth) | 2 |
| Area pegawai (auth penuh) | 26 |
| Settings (`routes/settings.php`) | 5 |
| Area Admin (`/admin`) | 53 |
| Route bawaan Fortify (aktif) | 9 |
| Health check | 1 |
| **Total** | **103** |

Konvensi:

- URI berbahasa Indonesia (kecuali route bawaan Fortify).
- Prefix `/admin` khusus manajemen, dengan name prefix `admin.`.
- Semua route di group utama memakai middleware `auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`.

## Gate & Middleware

| Middleware | Efek | Dipakai |
|---|---|---|
| `auth` | Autentikasi session guard `web`; tamu diarahkan ke login | Group utama |
| `auth.session` | Fortify AuthenticateSession: menolak session bila password berubah | Group utama |
| `EnsureUserIsActive` | `is_active=false` → logout, invalidate session, redirect `login` dengan error | Group utama + ganti password awal |
| `EnsurePasswordIsChanged` | `must_change_password=true` → redirect `account.password.first-change` (dikecualikan route first-change dan `logout`) | Group utama |
| `EnsureUserHasRole:a,b` | Role user harus termasuk daftar; selain itu 403 | `/admin`, `/admin/pegawai/create`, `/admin/pegawai` (POST) |
| `password.confirm` | Re-authentikasi password sebelum halaman sensitif | `/keamanan-akun` |
| `throttle:*` | Rate limit per endpoint (detail di tabel) | Endpoint tertentu |

Role (`App\Enums\UserRole`): `superadmin`, `admin`, `employee`.

## 1. Route Publik (Tamu)

| Method | URI | Name | Action | Catatan |
|---|---|---|---|---|
| GET | `/` | `home` | redirect ke `/login` | |
| GET | `/aktivasi-akun/{token}` | `employee-activation.show` | EmployeeAccountActivationController@show | throttle 10/menit |
| POST | `/aktivasi-akun/{token}` | `employee-activation.store` | EmployeeAccountActivationController@store | throttle 5/menit |
| GET | `/ajukan-reset-password` | `password-reset.request.create` | EmployeePasswordResetController@createRequest | |
| POST | `/ajukan-reset-password` | `password-reset.request.store` | EmployeePasswordResetController@storeRequest | throttle 3/menit |
| GET | `/reset-password-disetujui/{token}` | `password-reset.show` | EmployeePasswordResetController@show | token hasil persetujuan admin |
| POST | `/reset-password-disetujui/{token}` | `password-reset.store` | EmployeePasswordResetController@store | throttle 5/menit |

## 2. Route Ganti Password Awal (auth)

Middleware: `auth`, `EnsureUserIsActive`. Inilah yang dikecualikan oleh `EnsurePasswordIsChanged`.

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/ganti-password-awal` | `account.password.first-change` | FirstPasswordChangeController@create |
| POST | `/ganti-password-awal` | `account.password.first-change.store` | FirstPasswordChangeController@store |

## 3. Route Bawaan Fortify (paket)

`config/fortify.php` hanya mengaktifkan fitur `emailVerification`. Reset password, registrasi, update profile/password, 2FA, dan passkey bawaan **tidak terdaftar** — digantikan alur kustom di atas.

| Method | URI | Name | Keterangan |
|---|---|---|---|
| GET | `/login` | `login` | View `pages::auth.login`; middleware `guest` |
| POST | `/login` | `login.store` | throttle:login (5/menit per email+IP); middleware `guest` |
| POST | `/logout` | `logout` | auth |
| GET | `/email/verify` | `verification.notice` | View `pages::auth.verify-email`; auth |
| GET | `/email/verify/{id}/{hash}` | `verification.verify` | auth, `signed`, throttle:verification (3/jam) |
| POST | `/email/verification-notification` | `verification.send` | auth, throttle:verification |
| GET | `/user/confirm-password` | `password.confirm` | View `pages::auth.confirm-password`; auth |
| GET | `/user/confirmed-password-status` | `password.confirmation` | Status untuk middleware `password.confirm`; auth |
| POST | `/user/confirm-password` | `password.confirm.store` | auth |

Halaman `forgot-password` / `reset-password` bawaan Fortify tidak terpakai karena fitur `resetPasswords` nonaktif.

## 4. Area Pegawai (auth penuh)

Middleware: `auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`.

### Dashboard & Profil

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/dashboard` | `dashboard` | AdminDashboardController::__invoke |
| GET | `/dashboard-saya` | `my-dashboard` | AdminDashboardController@myDashboard |
| GET | `/profil/{user}/foto` | `profile-photo.show` | ProfilePhotoController::__invoke |
| GET | `/profil` | `profile.edit` | Livewire `pages::employee.employee-profile` |
| GET | `/profil-pegawai` | `employee-profile.edit` | redirect ke `/profil` |

### Notifikasi

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/notifikasi` | `notifications.index` | NotificationController@index |
| DELETE | `/notifikasi` | `notifications.destroy-all` | NotificationController@destroyAll |
| PATCH | `/notifikasi/{notification}/baca` | `notifications.read` | NotificationController@read |
| PATCH | `/notifikasi/baca-semua` | `notifications.read-all` | NotificationController@readAll |

### Absensi

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/absensi` | `attendance` | Livewire `pages::employee.attendance` |
| GET | `/absensi/reverse-geocode` | `attendance.reverse-geocode` | AttendanceReverseGeocodeController::__invoke; throttle 30/menit |
| GET | `/riwayat-absensi` | `attendance-history.index` | AttendanceHistoryController@index |
| GET | `/riwayat-absensi/ekspor` | `attendance-history.export` | AttendanceHistoryController@export (XLSX) |
| GET | `/riwayat-absensi/{record}/foto` | `attendance-history.selfie` | AttendanceSelfieController@showForEmployee |
| GET | `/riwayat-absensi/{record}/foto/download` | `attendance-history.selfie.download` | AttendanceSelfieController@downloadForEmployee |

### Koreksi, Cuti, Lembur

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/koreksi-absensi/buat` | `attendance-corrections.create` | AttendanceCorrectionController@create |
| POST | `/koreksi-absensi` | `attendance-corrections.store` | AttendanceCorrectionController@store |
| PATCH | `/koreksi-absensi/{attendanceCorrection}/batalkan` | `attendance-corrections.cancel` | AttendanceCorrectionController@cancel |
| GET | `/permohonan` | `leave-requests.index` | LeaveRequestController@index |
| GET | `/permohonan/ekspor` | `leave-requests.export` | LeaveRequestController@export |
| GET | `/permohonan/buat` | `leave-requests.create` | LeaveRequestController@create |
| POST | `/permohonan` | `leave-requests.store` | LeaveRequestController@store |
| PATCH | `/permohonan/{leaveRequest}/batalkan` | `leave-requests.cancel` | LeaveRequestController@cancel |
| GET | `/lembur` | `overtime-requests.index` | OvertimeRequestController@index |
| POST | `/lembur` | `overtime-requests.store` | OvertimeRequestController@store |
| PATCH | `/lembur/{overtimeRequest}/batalkan` | `overtime-requests.cancel` | OvertimeRequestController@cancel |

## 5. Settings (`routes/settings.php`)

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/settings` | — | redirect ke `/profil` |
| GET | `/settings/profile` | — | redirect ke `/profil` |
| GET | `/settings/appearance` | — | redirect ke `/profil` |
| GET | `/settings/security` | — | redirect ke `/keamanan-akun` |
| GET | `/keamanan-akun` | `security.edit` | Livewire `pages::settings.security`; middleware `password.confirm` |

## 6. Area Admin (`/admin`)

Middleware group: `auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`, `EnsureUserHasRole:admin,superadmin`. Endpoint khusus **Superadmin** ditandai **(S)**.

### Kehadiran & Selfie

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/kehadiran` | `admin.kehadiran` | Livewire `pages::admin.kehadiran` |
| GET | `/admin/kehadiran/ekspor` | `admin.kehadiran.export` | AdminAttendanceExportController@export |
| GET | `/admin/kehadiran/{record}/selfie` | `admin.attendance.selfie` | AttendanceSelfieController@show |
| GET | `/admin/kehadiran/{record}/selfie/download` | `admin.attendance.selfie.download` | AttendanceSelfieController@download |
| POST | `/admin/kehadiran/{record}/selfie/backup` | `admin.attendance.selfie.backup` | AttendanceSelfieDriveController@store |
| DELETE | `/admin/kehadiran/{record}/selfie/local` | `admin.attendance.selfie.delete-local` | AttendanceSelfieDriveController@destroyLocal |
| POST | `/admin/kehadiran/{record}/koreksi-waktu` | `admin.kehadiran.correct-timestamp` | AdminAttendanceCorrectionController@correctTimestamp |

### Data Master

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/clients` | `admin.clients.index` | AdminClientController@index |
| GET | `/admin/clients/create` | `admin.clients.create` | AdminClientController@create |
| POST | `/admin/clients` | `admin.clients.store` | AdminClientController@store |
| GET | `/admin/clients/{client}` | `admin.clients.show` | AdminClientController@show |
| GET | `/admin/clients/{client}/edit` | `admin.clients.edit` | AdminClientController@edit |
| PUT/PATCH | `/admin/clients/{client}` | `admin.clients.update` | AdminClientController@update |
| GET | `/admin/locations/google-maps/resolve` | `admin.locations.google-maps.resolve` | AdminLocationGeocodingController@resolveGoogleMapsUrl; throttle 10/menit |
| GET | `/admin/locations/address-reverse` | `admin.locations.address-reverse` | AdminLocationGeocodingController@reverse; throttle 30/menit |
| GET | `/admin/locations` | `admin.locations.index` | redirect ke `admin.clients.index` (query ikut) |
| GET | `/admin/locations/create` | `admin.locations.create` | AdminLocationController@create |
| POST | `/admin/locations` | `admin.locations.store` | AdminLocationController@store |
| GET | `/admin/locations/{location}/edit` | `admin.locations.edit` | AdminLocationController@edit |
| PUT/PATCH | `/admin/locations/{location}` | `admin.locations.update` | AdminLocationController@update |
| GET | `/admin/projects` | `admin.projects.index` | AdminProjectController@index |
| GET | `/admin/projects/create` | `admin.projects.create` | AdminProjectController@create |
| POST | `/admin/projects` | `admin.projects.store` | AdminProjectController@store |
| GET | `/admin/projects/{project}/edit` | `admin.projects.edit` | AdminProjectController@edit |
| PUT/PATCH | `/admin/projects/{project}` | `admin.projects.update` | AdminProjectController@update |

### Pegawai

Parameter binding: URI `{employee}` (via `->parameters(['pegawai' => 'employee'])`).

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/pegawai` | `admin.employees.index` | AdminEmployeeController@index |
| GET | `/admin/pegawai/{employee}/edit` | `admin.employees.edit` | AdminEmployeeController@edit |
| PUT/PATCH | `/admin/pegawai/{employee}` | `admin.employees.update` | AdminEmployeeController@update |
| GET | `/admin/pegawai/create` | `admin.employees.create` | AdminEmployeeController@create **(S)** |
| POST | `/admin/pegawai` | `admin.employees.store` | AdminEmployeeController@store **(S)** |
| POST | `/admin/pegawai/{employee}/password-sementara` | `admin.employees.temporary-password` | AdminEmployeeController@revealTemporaryPassword; throttle 10/menit |
| POST | `/admin/pegawai/{employee}/kirim-aktivasi` | `admin.employees.resend-activation` | AdminEmployeeController@resendActivation; throttle 5/menit |
| POST | `/admin/pegawai/{employee}/rotasi-password-sementara` | `admin.employees.rotate-temporary-password` | AdminEmployeeController@rotateTemporaryPassword; throttle 5/menit |

### Alur Persetujuan

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/koreksi-absensi` | `admin.attendance-corrections.index` | AdminAttendanceCorrectionController@index |
| GET | `/admin/koreksi-absensi/{attendanceCorrection}` | `admin.attendance-corrections.show` | AdminAttendanceCorrectionController@show |
| GET | `/admin/koreksi-absensi/{attendanceCorrection}/lampiran` | `admin.attendance-corrections.attachment` | AdminAttendanceCorrectionController@attachment |
| POST | `/admin/koreksi-absensi/{attendanceCorrection}/keputusan` | `admin.attendance-corrections.decide` | AdminAttendanceCorrectionController@decide |
| GET | `/admin/permintaan-reset-password` | `admin.password-reset-requests.index` | AdminPasswordResetRequestController@index |
| POST | `/admin/permintaan-reset-password/{passwordResetRequest}/setujui` | `admin.password-reset-requests.approve` | AdminPasswordResetRequestController@approve; throttle 10/menit |
| POST | `/admin/permintaan-reset-password/{passwordResetRequest}/tolak` | `admin.password-reset-requests.reject` | AdminPasswordResetRequestController@reject |
| GET | `/admin/audit-log` | `admin.audit-logs.index` | AdminAuditLogController@index |
| GET | `/admin/permohonan` | `admin.leave-requests.index` | AdminLeaveRequestController@index |
| GET | `/admin/permohonan/{leaveRequest}` | `admin.leave-requests.show` | AdminLeaveRequestController@show |
| GET | `/admin/permohonan/{leaveRequest}/lampiran` | `admin.leave-requests.attachment` | AdminLeaveRequestController@downloadAttachment |
| POST | `/admin/permohonan/{leaveRequest}/keputusan` | `admin.leave-requests.decide` | AdminLeaveRequestController@decide |
| GET | `/admin/lembur` | `admin.overtime-requests.index` | AdminOvertimeRequestController@index |
| GET | `/admin/lembur/{overtimeRequest}` | `admin.overtime-requests.show` | AdminOvertimeRequestController@show |
| POST | `/admin/lembur/{overtimeRequest}/keputusan` | `admin.overtime-requests.decide` | AdminOvertimeRequestController@decide |
| POST | `/admin/lembur/{overtimeRequest}/finalisasi` | `admin.overtime-requests.finalize` | AdminOvertimeRequestController@finalize |
| POST | `/admin/lembur/{overtimeRequest}/pengecualian-foto` | `admin.overtime-requests.photo-exception` | AdminOvertimeRequestController@allowClockOutWithoutPhoto |

### Rekap Harian

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/admin/rekap-harian` | `admin.daily-attendance` | Livewire `pages::admin.daily-attendance` |
| POST | `/admin/rekap-harian/koreksi` | `admin.daily-attendance.correct` | AdminDailyAttendanceController@correctDailyStatus |
| GET | `/admin/rekap-harian/export` | `admin.daily-attendance.export` | AdminDailyAttendanceController@exportMonth |

## 7. Lainnya

| Method | URI | Name | Keterangan |
|---|---|---|---|
| GET | `/up` | — | Health check (`bootstrap/app.php`); mengembalikan 200 OK |
| fallback | `*` | — | Guest → redirect `login`; auth → 404 |

### Halaman Livewire (Route::livewire)

Livewire v4 memasang komponen halaman dari view berawalan `⚡`:

| Route name | Komponen | View |
|---|---|---|
| `attendance` | `pages::employee.attendance` | `resources/views/pages/employee/⚡attendance.blade.php` |
| `profile.edit` | `pages::employee.employee-profile` | `resources/views/pages/employee/⚡employee-profile.blade.php` |
| `admin.kehadiran` | `pages::admin.kehadiran` | `resources/views/pages/admin/⚡kehadiran.blade.php` |
| `admin.daily-attendance` | `pages::admin.daily-attendance` | `resources/views/pages/admin/⚡daily-attendance.blade.php` |
| `security.edit` | `pages::settings.security` | `resources/views/pages/settings/⚡security.blade.php` |

## 8. Console Commands

| Command | Deskripsi | Jadwal |
|---|---|---|
| `sanmal:bootstrap-superadmin` | Buat superadmin pertama dari konfigurasi lingkungan | manual |
| `sanmal:recover-superadmin` | Pulihkan akses superadmin melalui terminal | manual |
| `attendance:detect-findings` | Deteksi sesi absensi terbuka di atas ambang peninjauan | every 5 menit |
| `overtime:refresh-states` | Pengingat lembur + perbarui status saat jadwal tiba | every 1 menit |
| `inspire` | Default Laravel | manual |

Jadwal didefinisikan di `routes/console.php` dengan `withoutOverlapping()`.
