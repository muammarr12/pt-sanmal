# Services, Actions, Policies, Enums & Support

Referensi lengkap komponen domain SanMal. **Sumber kebenaran adalah kode**; dokumen diperbarui pada commit `3b18de0` dan diverifikasi melalui reflection PHP.

Konvensi arsitektur:

- **Action (`app/Actions/...`)** — satu aksi bisnis transaksional (umumnya `handle()` atau `approve()`).
- **Service (`app/Services/...`)** — logika domain, pelaporan, atau integrasi eksternal yang dipakai ulang.
- **Query (`app/Queries/...`)** — pembacaan data kompleks yang terpisah dari aksi pencatatan.
- **Policy (`app/Policies/...`)** — aturan otorisasi akses dan aksi tingkat model.
- **Enum (`app/Enums/...`)** — state tetap bertipe string dengan method `label()` untuk tampilan UI.

## Services (`app/Services`)

### Admin (`app/Services/Admin`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Admin\PengajuanListingService` | `metrics`, `tabCounts`, `leaveTypes`, `items`, `exportOptions`, `exportSheets`, `hasActiveFilters`, `activeFilterSummary`, `isColumnSortable` | Query, metrik, badge jumlah per tab, dan konfigurasi ekspor untuk 4 tab di `/admin/pengajuan` |

### Attendance (`app/Services/Attendance`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Attendance\DailyAttendanceStatusService` | `forEmployeeDate`, `forEmployeesDateRange`, `resolveStatus`, `label` | Menghitung status harian dari event absensi, permohonan disetujui, dan koreksi admin |
| `Attendance\AttendanceTimezoneResolver` | `resolveClockIn` | Menentukan zona waktu sesi clock-in (Kantor → WITA tetap; Onsite → resolusi GPS Indonesia via `aldesrahim/laravel-timezone-indonesia`, termasuk `Asia/Pontianak` → WIB) |
| `Attendance\AttendanceCalendarService` | `indicatorsForRange` | Indikator warna/status kalender mingguan dan bulanan pada `/absensi` |
| `Attendance\AttendanceFindingDetector` | `detectOpenSessions`, `closeForSession` | Mendeteksi sesi terbuka melewati ambang peninjauan dan menutup temuan saat sesi ditutup |
| `Attendance\AttendanceCorrectionSideEffects` | `emptySummary`, `afterClockOutCreated`, `afterTimestampCorrected` | Menyelaraskan tautan lembur dan menutup temuan terbuka setelah koreksi disetujui |
| `Attendance\DailyAttendanceAttentionService` | `employeeIdsForDate` | Mengidentifikasi pegawai yang memerlukan perhatian admin pada tanggal tertentu |

### Employee (`app/Services/Employee`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Employee\EmployeeDashboardAggregationService` | `forEmployee` | Agregasi metrik dan ringkasan beranda/dashboard pribadi pegawai |
| `Employee\EmployeeLeaveRequestListingService` | `filteredRows`, `sortedRows`, `statusCounts` | Daftar terpadu, filter, sort, dan hitung status pada halaman `/permohonan` pegawai |
| `Employee\EmployeeActivePeriodService` | `activeEmployeeIdsForDate`, `activeEmployeeIdsForDateRange` | Menentukan daftar pegawai aktif berdasarkan riwayat masa kerja (`EmploymentPeriod`) |
| `Employee\EmployeeNumberGenerator` | `preview`, `next` | Pembuatan nomor induk pegawai otomatis |

### Reporting (`app/Services/Reporting`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Reporting\AttendanceReportBuilder` | `primaryRowCount`, `build` | Penyusun workbook XLSX absensi (Ringkasan, Detail, Rekap Payroll, dan sheet pelengkap) |
| `Reporting\AttendanceReportRowBuilder` | `begin`, `appendDay`, `summaryRows`, `detailRows`, `drawings` | Penyusunan baris dan thumbnail foto untuk laporan absensi |
| `Reporting\AttendanceReportSupplementarySheets` | `build` | Sheet pelengkap pada workbook absensi |
| `Reporting\EmployeePayrollSummaryCollector` | `reset`, `recordDay`, `buildSheet`, `buildEmployeeSelfSheet` | Agregasi ringkasan kehadiran/lembur untuk rekap payroll & laporan pribadi |
| `Reporting\DailyAttendanceReportQueryService` | `build`, `activeEmployeeIdsForRange` | Query baris & metrik halaman Rekap Harian |
| `Reporting\DailyAttendanceActivityReadModel` | `forEmployeesDate` | Proyeksi baris aktivitas pegawai untuk tampilan rekap harian |
| `Reporting\ProjectTimesheetReportBuilder` | `build` | Penyusun workbook XLSX timesheet per proyek |

### Integrations (`app/Services/Integrations`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Integrations\AttendanceReverseGeocoder` | `resolve` | Reverse geocoding koordinat GPS pegawai saat absensi (Geoapify / Nominatim) |
| `Integrations\LocationAddressGeocoder` | `reverse` | Reverse geocoding alamat untuk form Lokasi di panel admin |
| `Integrations\GoogleMapsUrlResolver` | `destinationUrl`, `resolve`, `isAllowedUrl` | Ekstraksi koordinat dari tautan Google Maps (termasuk tautan pendek yang diizinkan) |
| `Integrations\AttendanceSelfieDriveBackup` | `backup`, `deleteLocalAfterVerification`, `downloadVerifiedContent` | Backup foto selfie ke Google Drive, verifikasi, unduh, dan penghapusan salinan lokal |

## Actions (`app/Actions`)

| Kelompok | Action | Method | Tanggung Jawab |
|---|---|---|---|
| **Attendance** | `RecordAttendance` | `handle` | Pencatatan transaksional `clock_in`, `overtime_start`, dan `clock_out` + validasi bukti |
| | `ApproveAttendanceCorrection` | `handle` | Orkestrator keputusan koreksi absensi (mendelegasikan ke 4 handler khusus) |
| | `ApproveTimeCorrection`, `ApproveForgotClockOut`, `ApproveForgotFullDay`, `ApproveForgotOvertimeStart` | `approve` | Implementasi `AttendanceCorrectionHandler` untuk masing-masing jenis koreksi |
| | `ReviewAttendanceFinding` | `start`, `resolve`, `dismiss` | Alur peninjauan temuan absensi oleh admin |
| **Leave** | `DecideLeaveRequest` | `handle` | Persetujuan/penolakan permohonan izin/sakit/cuti + audit log & notifikasi |
| **Overtime** | `CreateOvertimeRequest` | `handle` | Pengajuan lembur pegawai + validasi jadwal |
| | `ConfirmOvertimeStart` | `handle` | Konfirmasi foto mulai lembur pada sesi aktif |
| | `DecideOvertimeRequest` | `handle` | Persetujuan/penolakan pengajuan lembur oleh admin |
| **Employee** | `CompleteEmployeeActivation` | `handle` | Aktivasi akun pegawai melalui token email |
| | `CompleteFirstPasswordChange` | `handle` | Ganti wajib password sementara pada login pertama |
| | `RequestEmployeePasswordReset` | `handle` | Pengajuan lupa password oleh pegawai |
| | `CompleteEmployeePasswordReset` | `handle` | Penetapan password baru via token reset yang disetujui admin |
| **Employee / Administration** | `CreateEmployee`, `UpdateEmployee` | `handle` | Pembuatan (Superadmin) & pembaruan data pegawai, akun, dan `EmploymentPeriod` |
| | `IssueEmployeeActivation`, `RevealTemporaryPassword`, `RotateTemporaryPassword` | `handle` | Pengiriman aktivasi, lihat password sementara (TTL 24 jam, tolak HTTP 410 bila kedaluwarsa), dan rotasi password |
| | `ApprovePasswordReset` | `handle` | Persetujuan reset password + pengiriman tautan reset bertoken |
| **Fortify** | `ResetUserPassword` | `reset` | Integrasi reset password Fortify |

## Queries, Policies, Events & Jobs

- **Query (`app/Queries/Attendance/AttendanceSessionQuery`):** `openSession`, `hasActiveSession`, `hasClockInOnDate`, `availableProjects`, `officeLocations`.
- **Policies (`app/Policies/`):**
  - `AttendanceCorrectionPolicy` (`view`, `viewAttachment`, `decide`, `cancel`)
  - `AttendanceFindingPolicy` (`startReview`, `resolve`, `dismiss`)
  - `AttendanceRecordPolicy` (`correctTimestamp`)
  - `EmployeePolicy` (`viewAny`, `create`, `manage`, `manageRole`)
- **Events (`app/Events/`):** `AttendanceRecorded`, `AttendanceCorrected`, `OvertimeApproved`, `NotificationCreated` (broadcasting opsional via Reverb/Echo).
- **Jobs (`app/Jobs/`):** `GenerateExportJob` (timeout 300 dtk, 2 percobaan; menyimpan XLSX ke storage privat `local` dengan retensi 7 hari + mengirim `ExportReadyNotification`).

## Exports & Notifications

- **Exports (`app/Exports/`):** `ReportWorkbook`, `ReportSheet`, `ReportDateCell`, `ReportNumberCell`, `LeaveRequestReport`, `AttendanceCorrectionExport`, `OvertimeRequestExport`, `PasswordResetRequestExport`, `EmployeeOvertimeExport`, `EmployeeDirectoryExport`, `ClientDirectoryExport`, `ProjectDirectoryExport`, `AuditLogExport`.
- **Notifications (`app/Notifications/`):**
  - Email (`mail`): `EmployeeAccountActivationNotification`, `AccountSecurityNotification`, `PasswordResetApprovedNotification`.
  - Database (`database`): `AttendanceCorrectedNotification`, `ExportReadyNotification`, `OvertimeScheduleNotification`.

## Support, Data & Filters

- **DTO & Filter:** `App\Data\Attendance\AttendanceFilterData`, `App\Filters\Attendance\AttendanceRecordFilter`.
- **Support Attendance (`app/Support/Attendance/`):** `AttendanceDateFilter`, `AttendanceEvidence`, `AttendanceLocation` (`MAX_ACCURACY_METERS = 100`), `AttendanceSelfie` (`MAX_SIZE_KB = 200`), `AttendanceSessionTimeline`, `ForgottenAttendanceRules`, `TimestampCorrectionRules`.
- **Support Reporting (`app/Support/Reporting/`):** `AsyncExportDispatcher` (`SYNC_ROW_THRESHOLD = 500`, `SYNC_MAX_ROWS = 10000`), `EmptyExportGuard`, `ExportRangeOptions`, `OvertimeActualColumns`, `ReportCell`, `ReportFileName`, `ReportPhotoThumbnail`.

## Daftar Lengkap Enums (`app/Enums` — 30 Enum)

Seluruh enum bertipe string; enum yang tampil di antarmuka menyediakan method `label()`.

| Enum | Nilai → Label |
|---|---|
| `UserRole` | `superadmin` → Super Admin \| `admin` → Administrator \| `employee` → Pegawai |
| `EmployeePosition` | `technician` → Teknisi \| `project_coordinator` → Koordinator Proyek |
| `AdminPosition` | `staff_administration` → Staf Administrasi \| `supervisor` → Supervisor |
| `TitleCode` | `drafter`, `engineer`, `technician`, `supervisor`, `project_manager`, `senior_engineer`, `quality_control` |
| `EmploymentStatus` | `contract` → Kontrak (PKWT) \| `permanent` → Tetap (PKWTT) \| `probation` → Percobaan \| `internship` → Magang \| `daily_worker` → Harian Lepas |
| `AppTimezone` | `UTC` → UTC \| `Asia/Jakarta` → WIB (Asia/Jakarta) \| `Asia/Makassar` → WITA (Asia/Makassar) \| `Asia/Jayapura` → WIT (Asia/Jayapura) |
| `TimezoneSource` | `legacy` → Data lama \| `office_fixed` → Zona kantor (tetap) \| `gps_resolved` → Resolusi GPS \| `session_anchor` → Sesi utama \| `fallback` → Fallback \| `correction` → Koreksi absensi |
| `WorkType` | `office` → Kantor \| `onsite` → Onsite (Proyek) |
| `LocationType` | `office` → Kantor \| `site` → Site (Klien) |
| `ProjectType` | `service` → Kalibrasi \| `training` → Pelatihan |
| `ProjectStatus` | `pending` → Pending \| `active` → Sedang Dikerjakan \| `completed` → Selesai \| `cancelled` → Dibatalkan |
| `AttendanceType` | `clock_in` → Masuk \| `overtime_start` → Mulai lembur \| `clock_out` → Pulang |
| `SelfieSource` | `camera` → Kamera \| `upload` → Unggah manual |
| `GeoLocationStatus` | `captured` → Tersedia \| `unavailable` → Tidak tersedia |
| `AttendanceRecordSource` | `attendance` → Absensi langsung \| `correction` → Koreksi admin |
| `SnapshotSource` | `clock_in` → Clock In \| `attendance` → Absensi \| `migration_backfill` → Backfill Migrasi \| `correction` → Koreksi absensi |
| `DailyAttendanceStatus` | `present` → Hadir \| `incomplete` → Absensi belum lengkap \| `permission` → Izin \| `sick` → Sakit \| `leave` → Cuti \| `absent` → Tidak hadir \| `needs_review` → Perlu ditinjau \| `no_record` → Belum absen |
| `AttendanceCorrectionKind` | `time_correction` → Koreksi waktu event \| `forgot_clock_out` → Lupa absen pulang \| `forgot_full_day` → Lupa absen satu hari \| `forgot_overtime_start` → Lupa mulai lembur |
| `AttendanceCorrectionStatus` | `pending` → Menunggu persetujuan \| `approved` → Disetujui \| `rejected` → Ditolak \| `cancelled` → Dibatalkan |
| `AttendanceFindingStatus` | `open` → Perlu ditinjau \| `in_review` → Sedang ditinjau \| `resolved` → Selesai \| `dismissed` → Bukan masalah |
| `AttendanceFindingPriority` | `normal` → Perhatian |
| `DriveBackupStatus` | `pending` → Menunggu backup \| `verified` → Terverifikasi \| `failed` → Gagal |
| `LeaveRequestStatus` | `pending` → Menunggu \| `approved` → Disetujui \| `rejected` → Ditolak \| `cancelled` → Dibatalkan |
| `OvertimeApprovalStatus` | `pending` → Menunggu persetujuan \| `approved` → Disetujui \| `rejected` → Ditolak |
| `OvertimeState` | `scheduled` → Terjadwal \| `awaiting_photo` → Menunggu foto mulai lembur \| `in_progress` → Lembur berjalan \| `completed` → Selesai \| `cancelled` → Dibatalkan \| `needs_review` → Perlu ditinjau admin |
| `OvertimeFinalizationSource` | `scheduled` → Sesuai jadwal \| `actual` → Waktu aktual \| `manual` → Input manual |
| `PasswordResetRequestStatus` | `pending` → Menunggu persetujuan \| `approved` → Disetujui \| `rejected` → Ditolak \| `used` → Sudah digunakan \| `expired` → Kedaluwarsa |
| `ExportRequestStatus` | `queued` → Dalam antrean \| `processing` → Sedang diproses \| `ready` → Siap diunduh \| `failed` → Gagal \| `expired` → Kedaluwarsa |
| `AttendanceExportProfile` | `admin_attendance`, `admin_daily_recap_day`, `admin_daily_recap_period`, `employee_history` |
| `StatusTone` | `success`, `warning`, `danger`, `info`, `neutral` |

## Aturan Zona Waktu (Penting)

- **`config/app.php` → `timezone = UTC`.** Seluruh kolom timestamp di database disimpan dalam UTC.
- **`config/sanmal.php` → `reporting_timezone`** (env `APP_REPORTING_TIMEZONE`, default `Asia/Makassar` / WITA) divalidasi oleh `AppTimezone`; nilai di luar WIB/WITA/WIT otomatis jatuh ke WITA. Jangan hardcode `Asia/Makassar` di kode baru.
- **Zona operasional:** hanya menerima zona waktu Indonesia (`Asia/Jakarta` WIB, `Asia/Makassar` WITA, `Asia/Jayapura` WIT). Saat absensi onsite memakai GPS di wilayah Kalimantan Barat/Tengah (`Asia/Pontianak`), `AttendanceTimezoneResolver` menerimanya sebagai zona kanonik dan `AppTimezone::abbreviationFor()` menampilkannya sebagai `WIB`.
- **Tanggal absensi** mengikuti zona waktu sesi saat clock-in, bukan zona waktu server UTC.
