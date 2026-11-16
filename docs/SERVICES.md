# Services, Actions, Enums & Support

Referensi fungsi domain SanMal. **Sumber kebenaran adalah kode**; dokumen ini
dibuat pada commit `e5a840f` dan diverifikasi dengan reflection PHP.

Aturan pakai:

- **Action** (`app/Actions/...`) = satu aksi transaksional (sering `handle()`),
  dipanggil dari controller atau Livewire. Dipakai agar logika bisnis tidak
  menumpuk di controller dan bisa diuji terpisah.
- **Service** (`app/Services/...`) = logika domain yang dipakai ulang dan
  biasanya injectable.
- **Enum** (`app/Enums/...`) = semua state tetap; bandingkan dengan enum, bukan
  string magis.
- **Support/Data** = objek bantu (nama file, rentang export, filter).

## Services (`app/Services`)

| Service | Method utama | Tanggung jawab |
|---|---|---|
| `AttendanceReportBuilder` | `build(Builder $employees, Carbon $start, Carbon $end, ?string $reportingTimezone = null, AttendanceFilterData $filters = …, bool $includeOvertime = true, bool $skipNoRecord = false): ReportWorkbook` | Menyusun workbook absensi (Ringkasan + Detail), satu baris per pegawai per tanggal sesi. Dipakai semua export XLSX. |
| `DailyAttendanceStatusService` | `forEmployeeDate(Employee, Carbon\|string)`, `forEmployeesDateRange(Collection, Carbon\|string, Carbon\|string, ?string $reportingTimezone = null)`, `resolveStatus(Collection $events, Collection $leaveRequests, ?DailyStatusCorrection)`, `label(DailyAttendanceStatus\|string)` | Menentukan status harian dari event absensi + cuti + koreksi. |
| `DailyAttendanceReportQueryService` | `build(Carbon\|string $date, ?string $search = null, ?string $status = null, string $activity = 'all'): array` | Query rekap harian (rows + metrics). |
| `DailyAttendanceActivityReadModel` | `forEmployeesDate(Collection, Carbon\|string, array $dailyStatuses): array` | Proyeksi baris aktivitas untuk tampilan rekap. |
| `DailyAttendanceAttentionService` | `employeeIdsForDate(Collection, Carbon\|string): array` | Menentukan pegawai yang perlu ditinjau pada satu tanggal. |
| `EmployeeDashboardAggregationService` | `forEmployee(Employee, ?CarbonInterface $now = null): Array` | Agregasi dashboard pegawai. |
| `EmployeeLeaveRequestListingService` | `filteredRows(Employee, array $filters): Collection`, `sortedRows(Collection, string $sort, string $direction): Collection`, `statusCounts(Collection): array` | Query + sort + hitung status daftar permohonan. |
| `EmployeeActivePeriodService` | `activeEmployeeIdsForDate(Collection, Carbon\|string $date, ?string $timezone = null): array` | Pegawai aktif (masa kerja) pada satu tanggal. |
| `EmployeeNumberGenerator` | `preview(): string`, `next(): string` | Nomor induk pegawai. |
| `AttendanceTimezoneResolver` | `resolveClockIn(WorkType $workType, ?float $latitude, ?float $longitude, ?float $accuracy): array` | Memilih zona waktu saat clock-in (kantor vs onsite). |
| `AttendanceCalendarService` | `indicatorsForRange(Employee, string $startDate, string $endDate): array` | Indikator kalender absensi. |
| `AttendanceFindingDetector` | `detectOpenSessions(?CarbonInterface $now = null): int`, `closeForSession(AttendanceRecord $sessionAnchor, string $reason = 'Sesi telah ditutup'): bool` | Deteksi sesi terbuka (command `attendance:detect-findings`). |
| `AttendanceReverseGeocoder` | `resolve(float $latitude, float $longitude): array` | Reverse geocode absolut. |
| `AttendanceSelfieDriveBackup` | `backup(AttendanceRecord): AttendanceRecord`, `deleteLocalAfterVerification(AttendanceRecord): AttendanceRecord`, `downloadVerifiedContent(AttendanceRecord): string` | Backup selfie ke Drive lalu hapus lokal. |
| `GoogleMapsUrlResolver` | `resolve(string $url): ?array`, `isAllowedUrl(string $url): bool` | Validasi URL Google Maps. |
| `LocationAddressGeocoder` | `reverse(float $latitude, float $longitude): ?string` | Reverse geocode ke alamat. |

## Actions (`app/Actions`)

| Action | Method | Tanggung jawab |
|---|---|---|
| `RecordAttendance` | `openSession(Employee): ?AttendanceRecord`, `hasClockInOnDate(Employee, string $date): bool`, `availableForAttendance(): Builder`, `officeLocations(): Builder`, `handle(Employee, AttendanceType, ?WorkType, $locationId, $projectId, ?float $latitude, ?float $longitude, ?float $accuracy, UploadedFile $selfie, SelfieSource, ?string $addressSnapshot = null, ?CarbonInterface $capturedAt = null): AttendanceRecord` | Inti clock-in/clock-out + validasi lokasi/foto. |
| `ConfirmOvertimeStart` | `handle(Employee, OvertimeRequest, ?float $latitude, ?float $longitude, ?float $accuracy, ?string $addressSnapshot, UploadedFile $selfie, SelfieSource $selfieSource = Camera, ?CarbonInterface $capturedAt = null): AttendanceRecord` | Foto mulai lembur. |
| `CreateOvertimeRequest` | `handle(Employee, ?string $reason, string $scheduledStartLocal): OvertimeRequest` | Buat pengajuan lembur. |
| `ReviewAttendanceFinding` | `start(AttendanceFinding, User): AttendanceFinding`, `resolve(AttendanceFinding, User, string $note)`, `dismiss(AttendanceFinding, User, string $reason)` | Tinjau temuan absensi. |
| `ApproveAttendanceCorrection` | `handle(AttendanceCorrection, User, string $decision, ?string $reviewNote = null): void` | Putuskan koreksi absensi. |
| `RequestEmployeePasswordReset` | `handle(string $email): void` | Buat permintaan reset password. |
| `CompleteEmployeePasswordReset` | `handle(string $token, string $password): void` | Simpan password reset. |
| `CompleteFirstPasswordChange` | `handle(User, string $password): void` | Simpan password pertama. |
| `CompleteEmployeeActivation` | `handle(string $token, string $password): User` | Aktivasi akun pegawai. |
| `Admin\Employees\CreateEmployee` | `handle(array $data): Employee` | Buat pegawai (nomor, user, kredensial). |
| `Admin\Employees\UpdateEmployee` | `handle(Employee, array $data): Employee` | Ubah pegawai. |
| `Admin\Employees\IssueEmployeeActivation` | `handle(User): bool` | Kirim email aktivasi. |
| `Admin\Employees\RevealTemporaryPassword` | `handle(Employee): string` | Baca password sementara. |
| `Admin\Employees\RotateTemporaryPassword` | `handle(Employee): void` | Regenerasi password sementara. |
| `Admin\Employees\ApprovePasswordReset` | `handle(PasswordResetRequest, User, ?string $note = null): bool` | Setujui reset password + token. |
| `Fortify\ResetUserPassword` | `reset(User, array $input): void` | Reset password bawaan Fortify. |

## Enums (`app/Enums`)

Semua enum bertipe string dan menyediakan `label()`. Gunakan `::from()`/`tryFrom()`,
dan `->value` saat menyimpan ke DB.

| Enum | Kasus (nilai → label) |
|---|---|
| `UserRole` | `superadmin` → Super Admin, `admin` → Admin, `employee` → Pegawai |
| `AttendanceType` | `clock_in` → Masuk, `overtime_start` → Mulai lembur, `clock_out` → Pulang |
| `WorkType` | `office` → Kantor, `onsite` → Onsite (Proyek) |
| `SelfieSource` | `camera` → Kamera, `upload` → Unggah manual |
| `DailyAttendanceStatus` | `present` → Hadir, `incomplete` → Absensi belum lengkap, `permission` → Izin, `sick` → Sakit, `leave` → Cuti, `absent` → Tidak hadir, `needs_review` → Perlu ditinjau, `no_record` → Belum ada data. Method tambahan: `badgeColor()`, `presentationToken()`, `correctionOptions()` |
| `LeaveRequestStatus` | `pending`, `approved`, `rejected`, `cancelled` (+ `badgeColor()`) |
| `OvertimeApprovalStatus` | `pending`, `approved`, `rejected` (+ `badgeColor()`, `presentationToken()`) |
| `OvertimeState` | `scheduled`, `awaiting_photo`, `in_progress`, `completed`, `cancelled`, `needs_review` |
| `AttendanceFindingStatus` | `open`, `in_review`, `resolved`, `dismissed` |
| `AttendanceFindingPriority` | `normal` → Perhatian |
| `ProjectType` | `service` → Jasa, `training` → Pelatihan |
| `ProjectStatus` | `pending`, `active`, `completed`, `cancelled` |
| `EmployeePosition` | `technician` → Teknisi, `project_coordinator` → Koordinator Proyek |
| `AdminPosition` | `staff_administration` → Staf Administrasi, `supervisor` → Supervisor |

## Support & Data

| Class | Keterangan |
|---|---|
| `App\Data\Attendance\AttendanceFilterData` | DTO filter absensi (`from`, `to`, `employeeId`, `clientId`, `locationId`, `projectId`, `search`, `attendanceType`, `workType`) |
| `App\Filters\AttendanceRecordFilter` | Filter query record absensi |
| `App\Support\AttendanceDateFilter` | Konversi rentang tanggal |
| `App\Support\AttendanceEvidence` | Pembaca bukti selfie/lokasi |
| `App\Support\AttendanceLocation` | Nilai lokasi + zona waktu |
| `App\Support\AttendanceSelfie` | Nilai selfie |
| `App\Support\AttendanceSessionTimeline` | Garis masa sesi absensi |
| `App\Support\ExportRangeOptions` | Opsi rentang export (preset + custom) |
| `App\Support\ReportFileName` | Penamaan file export |
| `App\Support\ReportCell` | Sel workbook |
| `App\Support\ReportPhotoThumbnail` | Thumbnail foto di laporan |

## Exports & Notifications

- `App\Exports\ReportWorkbook` + `ReportSheet` + `LeaveRequestReport`: penyusun
  XLSX (satu baris per record, tanpa formula).
- `App\Notifications\EmployeeAccountActivationNotification`: email aktivasi akun.
- `App\Notifications\AccountSecurityNotification`: notifikasi keamanan akun.
- `App\Notifications\PasswordResetApprovedNotification`: token reset disetujui.
- `App\Notifications\OvertimeScheduleNotification`: pengingat jadwal lembur.

## Aturan zona waktu (penting)

- **`config/app.php` → `timezone` = `UTC`.** Semua kolom timestamp DB disimpan UTC.
- **`config/sanmal.php` → `reporting_timezone`** (env `APP_REPORTING_TIMEZONE`,
  default `Asia/Makassar`) adalah satu-satunya sumber zona waktu pelaporan.
  Jangan hardcode `Asia/Makassar` di kelas baru; pakai
  `config('sanmal.reporting_timezone')`.
- Tanggal absensi (bukan timestamp) mengikuti zona waktu yang dipilih saat
  clock-in (`AttendanceTimezoneResolver`), bukan zona server.
