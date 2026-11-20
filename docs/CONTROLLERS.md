# Controllers & Komponen Livewire

Referensi untuk agent: di mana HTTP masuk, siapa yang menanganinya, dan method
apa saja yang tersedia. **Sumber kebenaran adalah kode**; dokumen ini dibuat
pada commit `e5a840f` dan diverifikasi dengan reflection PHP.

Daftar ulang bila ada perubahan:

```bash
# semua route + action
php artisan route:list --except-vendor --json

# inventaris class (controller/livewire/service/action/enum)
php -r 'require "vendor/autoload.php"; /* reflection */'
```

## Peta lapisan

```
HTTP request
  → routes/web.php | routes/settings.php
  → Controller (app/Http/Controllers)  → view Blade pages::…
      atau Route::livewire(...)        → komponen Livewire (view ⚡ / app/Livewire)
  → Action (app/Actions)               : satuan kerja transaksional
  → Service (app/Services)             : logika domain yang dipakai ulang
  → Model / Enum / Support             : data + aturan
```

Controller **tidak** berisi logika domain berat: panggil Action/Service. Validasi
dilakukan inline dengan `validator()` / `$request->validate()` (tidak ada class
`FormRequest`).

Class bisnis dikelompokkan berdasarkan domain: Actions berada di
`app/Actions/Attendance`, `Overtime`, dan `Employee` (dengan administrasi
pegawai di `Employee/Administration`); Services berada di `app/Services/Attendance`,
`Employee`, `Reporting`, dan `Integrations`. Query pembacaan sesi absensi berada
di `app/Queries/Attendance/AttendanceSessionQuery`.

## HTTP Controllers

### Autentikasi & Akun

| Controller | Method | Keterangan |
|---|---|---|
| `EmployeeAccountActivationController` | `show(string $token): View` | Form aktivasi akun pegawai |
| | `store(Request, string $token): RedirectResponse` | Simpan password via `CompleteEmployeeActivation` |
| `EmployeePasswordResetController` | `createRequest(): View` | Form ajukan reset password |
| | `storeRequest(Request): RedirectResponse` | Via `RequestEmployeePasswordReset` |
| | `show(string $token): View` | Form reset dengan token yang disetujui admin |
| | `store(string $token, Request): RedirectResponse` | Via `CompleteEmployeePasswordReset` |
| `FirstPasswordChangeController` | `create(Request): View\|RedirectResponse` | Halaman ganti password awal |
| | `store(Request): RedirectResponse` | Via `CompleteFirstPasswordChange` |
| `ProfilePhotoController` | `__invoke(User): StreamedResponse` | Foto profil (stream) |

### Dashboard

| Controller | Method | Keterangan |
|---|---|---|
| `AdminDashboardController` | `__invoke(DailyAttendanceStatusService, EmployeeDashboardAggregationService): View` | Dashboard admin (`/dashboard`) |
| | `myDashboard(EmployeeDashboardAggregationService): View` | Dashboard pegawai (`/dashboard-saya`) |

### Absensi

| Controller | Method | Keterangan |
|---|---|---|
| `AttendanceHistoryController` | `index(Request, DailyAttendanceStatusService): View` | `/riwayat-absensi` |
| | `export(Request, AttendanceReportBuilder): BinaryFileResponse` | XLSX riwayat |
| `AttendanceReverseGeocodeController` | `__invoke(Request, AttendanceReverseGeocoder): JsonResponse` | Reverse geocode absolut |
| `AttendanceSelfieController` | `showForEmployee(Request, AttendanceRecord, AttendanceSelfieDriveBackup): StreamedResponse` | Foto selfie milik sendiri |
| | `show(AttendanceRecord, AttendanceSelfieDriveBackup): StreamedResponse` | Foto selfie (admin) |
| | `downloadForEmployee(...)`, `download(...)` | Unduh selfie |
| `AttendanceSelfieDriveController` | `store(AttendanceRecord, AttendanceSelfieDriveBackup): RedirectResponse` | Backup selfie ke Drive |
| | `destroyLocal(AttendanceRecord, AttendanceSelfieDriveBackup): RedirectResponse` | Hapus salinan lokal |
| `AttendanceCorrectionController` | `create(Request): View` | Form koreksi absensi |
| | `store(Request): RedirectResponse` | Simpan pengajuan koreksi |
| | `cancel(Request, AttendanceCorrection): RedirectResponse` | Batalkan pengajuan |

### Permohonan (cuti) & Lembur

| Controller | Method | Keterangan |
|---|---|---|
| `LeaveRequestController` | `index(Request, EmployeeLeaveRequestListingService): View` | `/permohonan` (daftar via Livewire) |
| | `export(Request, EmployeeLeaveRequestListingService): BinaryFileResponse` | XLSX 2 sheet |
| | `create(Request): View`, `store(Request)`, `cancel(Request, LeaveRequest)` | CRUD + batal |
| `OvertimeRequestController` | `index(Request): View` | `/lembur` |
| | `store(Request, CreateOvertimeRequest): RedirectResponse` | Via action |
| | `cancel(Request, OvertimeRequest): RedirectResponse` | Batalkan |

### Notifikasi

| Controller | Method | Keterangan |
|---|---|---|
| `NotificationController` | `index(Request): View` | `/notifikasi` |
| | `destroyAll(Request): RedirectResponse` | Hapus semua milik user |
| | `read(Request, DatabaseNotification): RedirectResponse` | Tandai satu terbaca |
| | `readAll(Request): RedirectResponse` | Tandai semua terbaca |

### Admin — Kehadiran & Koreksi

| Controller | Method | Keterangan |
|---|---|---|
| `AdminAttendanceExportController` | `export(Request, AttendanceReportBuilder): BinaryFileResponse` | XLSX kehadiran admin |
| `AdminAttendanceCorrectionController` | `index(Request): View` | Daftar koreksi |
| | `show(AttendanceCorrection): View` | Detail |
| | `correctTimestamp(Request, AttendanceRecord): RedirectResponse` | Koreksi jam |
| | `attachment(AttendanceCorrection)` | Lampiran |
| | `decide(Request, AttendanceCorrection, ApproveAttendanceCorrection): RedirectResponse` | Approve/tolak via action |
| `AdminDailyAttendanceController` | `correctDailyStatus(Request): RedirectResponse` | Simpan koreksi status harian + audit log |
| | `exportMonth(Request, AttendanceReportBuilder): BinaryFileResponse` | XLSX rekap harian |
| | `daily(...)` | **Tidak dipakai route** (halaman rekap kini Livewire) — lihat catatan di bawah |

### Admin — Data Master

| Controller | Method | Keterangan |
|---|---|---|
| `AdminClientController` | `index`, `show`, `create`, `store`, `edit`, `update` | Resource `klien` (tanpa `destroy`) |
| `AdminLocationController` | `index(Request): RedirectResponse` | **Redirect** ke `admin.klien.index` (query ikut) |
| | `create(Request): View`, `store(Request)`, `edit(Location)`, `update(Request, Location)` | Resource `lokasi` (tanpa `show`/`destroy`) |
| `AdminProjectController` | `index`, `create`, `store`, `edit`, `update` | Resource `proyek` (tanpa `show`/`destroy`) |
| `AdminLocationGeocodingController` | `resolveGoogleMapsUrl(Request, GoogleMapsUrlResolver): JsonResponse` | Validasi/resolve URL Maps |
| | `reverse(Request, LocationAddressGeocoder): JsonResponse` | Reverse geocode |

### Admin — Pegawai & Persetujuan

| Controller | Method | Keterangan |
|---|---|---|
| `AdminEmployeeController` | `index(Request): View` | Daftar pegawai |
| | `create(EmployeeNumberGenerator): View` | Form tambah (Superadmin) |
| | `store(Request, CreateEmployee, IssueEmployeeActivation): RedirectResponse` | Buat pegawai + kirim aktivasi |
| | `edit(Employee): View`, `update(Request, Employee, UpdateEmployee, IssueEmployeeActivation)` | Ubah pegawai |
| | `revealTemporaryPassword(Employee, RevealTemporaryPassword): JsonResponse` | Lihat password sementara |
| | `rotateTemporaryPassword(Employee, RotateTemporaryPassword, IssueEmployeeActivation): RedirectResponse` | Rotasi + kirim ulang |
| | `resendActivation(Employee, IssueEmployeeActivation): RedirectResponse` | Kirim ulang email aktivasi |
| `AdminPasswordResetRequestController` | `index(): View` | Daftar permintaan reset |
| | `approve(Request, PasswordResetRequest, ApprovePasswordReset): RedirectResponse` | Setujui via action |
| | `reject(Request, PasswordResetRequest): RedirectResponse` | Tolak |
| `AdminLeaveRequestController` | `index`, `show`, `downloadAttachment`, `decide` | Persetujuan cuti |
| `AdminOvertimeRequestController` | `index`, `show`, `decide`, `allowClockOutWithoutPhoto`, `finalize` | Persetujuan lembur |
| `AdminAuditLogController` | `index(Request): View` | Jejak audit |

## Halaman Livewire (view `⚡`)

Route `Route::livewire()` memetakan URI → view `resources/views/pages/.../⚡*.blade.php`.
Logika halaman (state, validasi, aksi) ada di view tersebut, bukan di controller HTTP.

| Route name | URI | View / Komponen | Peran |
|---|---|---|---|
| `absensi` | `/absensi` | Komponen berclass `App\Livewire\Employee\AttendancePage` → view `resources/views/livewire/employee/attendance-page.blade.php` | Clock in/out, kamera, GPS, kalender, overtime |
| `profile.edit` | `/profil` | `pages/employee/⚡employee-profile.blade.php` (anonim SFC) | Profil & foto |
| `security.edit` | `/keamanan-akun` | `pages/settings/⚡security.blade.php` (anonim SFC) | Ubah password (password.confirm) |
| `admin.kehadiran` | `/admin/kehadiran` | `pages/admin/⚡kehadiran.blade.php` (anonim SFC) | Monitoring kehadiran admin |
| `admin.daily-attendance` | `/admin/rekap-harian` | `pages/admin/⚡daily-attendance.blade.php` (anonim SFC) | Rekap harian |

## Komponen Livewire berclass (`app/Livewire`)

| Class | Method publik | Keterangan |
|---|---|---|
| `App\Livewire\Actions\Logout` | `__invoke()` | Aksi logout untuk Flux |
| `App\Livewire\Employee\AttendancePage` | `mount()`, `hydrate()`, `confirm(string)`, `submit(string)`, `requestOvertime()`, `openMonthlyCalendar()`, `closeMonthlyCalendar()`, `shiftCalendarMonth(int)`, `selectCalendarDate(string)`, `selectDate(string)`, `shiftWeek(int)`, `retakeSelfie()`; computed: `employee`, `openSession`, `hasClockInToday`, `officeLocations`, `projects`, `overtimeRequest`, `weekDays`, `calendarIndicatorsForMonth(string)`, `weekCalendarDays`, `monthDays`, `selectedDateOvertimeRequests`, `history` | Halaman `/absensi`; clock in/out, kamera, GPS, kalender, overtime |
| `App\Livewire\Employee\LeaveRequestsList` | `mount(array $filters)`, `sort(string $column)`, `updating(...)`, `rows()`, `sortedRows()`, `requests()`, `render()`, plus `WithPagination` (`paginators`, `gotoPage`, `setPage`, `resetPage`) | Tabel `/permohonan`; pagination 30/halaman, sort server-side |

## Catatan untuk agent

- `AdminLocationController::index` **redirect**, bukan daftar. Daftar lokasi
  terdapat di `admin.klien.index` (dua paginator: `page` untuk client,
  `office_page` untuk kantor).
- `AdminDailyAttendanceController::daily()` **tidak dipakai route mana pun**
  (rekap harian sekarang Livewire). Jangan menambahkan logika di sana; pakai
  `correctDailyStatus`/`exportMonth` atau komponen Livewire.
- `Route::resource(..., except: [...])` berarti route `show`/`destroy` **tidak
  ada** — jangan mengasumsikan resource lengkap.
- Parameter `{employee}` di URI `/admin/pegawai/*` dipetakan ke model `Employee`.
