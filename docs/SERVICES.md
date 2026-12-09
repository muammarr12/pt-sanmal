# Services, Actions, Policies, Enums & Support

Referensi lengkap komponen domain SanMal. **Sumber kebenaran adalah kode**; dokumen ini diperbarui dan diverifikasi melalui reflection PHP pada 10 Desember 2026.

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
| `Admin\PengajuanListingService` | `metrics`, `tabCounts`, `leaveTypes`, `items`, `exportOptions`, `exportSheets`, `hasActiveFilters`, `activeFilterSummary`, `isColumnSortable` | Query, metrik, badge jumlah per tab, dan konfigurasi ekspor untuk 3 tab di `/admin/pengajuan` (`permohonan`, `lembur`, `reset-password`) |

### Attendance (`app/Services/Attendance`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Attendance\DailyAttendanceStatusService` | `forEmployeeDate`, `forEmployeesDateRange`, `resolveStatus`, `label` | Menghitung status harian dari event absensi, permohonan disetujui, dan koreksi admin (termasuk deteksi anomali `Perlu ditinjau`) |
| `Attendance\AttendanceCalendarService` | `indicatorsForRange` | Indikator warna/status kalender mingguan dan bulanan pada `/absensi` |
| `Attendance\AttendanceCorrectionSideEffects` | `emptySummary`, `afterClockOutCreated`, `afterTimestampCorrected` | Menyelaraskan tautan lembur dan status akhir setelah koreksi admin disetujui |

### Employee (`app/Services/Employee`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Employee\EmployeeDashboardAggregationService` | `forEmployee` | Agregasi metrik dan ringkasan beranda/dashboard pribadi pegawai |
| `Employee\EmployeeLeaveRequestListingService` | `filteredRows`, `sortedRows`, `statusCounts` | Daftar terpadu, filter, sort, dan hitung status pada halaman `/permohonan` pegawai |
| `Employee\EmployeeActivePeriodService` | `activeEmployeeIdsForDate`, `activeEmployeeIdsForDateRange` | Menentukan daftar pegawai aktif berdasarkan riwayat masa kerja (`EmploymentPeriod`) |

### Reporting (`app/Services/Reporting`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Reporting\AttendanceReportBuilder` | `primaryRowCount`, `build` | Penyusun workbook XLSX absensi (Ringkasan, Detail, Rekap Payroll, dan sheet pelengkap) dengan tampilan jam *raw* + label zona waktu |
| `Reporting\AttendanceReportRowBuilder` | `begin`, `appendDay`, `summaryRows`, `detailRows`, `drawings`, `photoCount`, `photoAttempts`, `photoProcessingDurationMs` | Penyusunan baris dan thumbnail foto untuk laporan absensi |
| `Reporting\AttendanceReportSupplementarySheets` | `build` | Sheet pelengkap (`Lembur`, `Izin & Cuti`) pada workbook absensi |
| `Reporting\EmployeePayrollSummaryCollector` | `reset`, `recordDay`, `formatRoundedHours`, `buildSheet`, `buildEmployeeSelfSheet` | Agregasi ringkasan kehadiran/lembur untuk rekap payroll & laporan pribadi |
| `Reporting\DailyAttendanceReportQueryService` | `build`, `buildMonthlyForEmployee`, `monthlyNeedsReviewQueue`, `activeEmployeeIdsForRange` | Query baris, antrean peninjauan bulanan, mode bulanan per pegawai, dan metrik halaman Rekap Kehadiran |
| `Reporting\DailyAttendanceActivityReadModel` | `forEmployeesDate`, `forEmployeesDateRange` | Proyeksi baris aktivitas pegawai untuk panel Detail di Rekap Kehadiran |

### Integrations (`app/Services/Integrations`)

| Service | Method Utama | Tanggung Jawab |
|---|---|---|
| `Integrations\AttendanceReverseGeocoder` | `resolve` | Reverse geocoding koordinat GPS pegawai saat absensi (Geoapify / Nominatim) |
| `Integrations\AttendanceSelfieDriveBackup` | `backup`, `deleteLocalAfterVerification`, `downloadVerifiedContent` | Backup foto selfie ke Google Drive, verifikasi, unduh, dan penghapusan salinan lokal |

## Actions (`app/Actions`)

| Kelompok | Action | Method | Tanggung Jawab |
|---|---|---|---|
| **Attendance** | `RecordAttendance` | `handle` | Pencatatan transaksional `clock_in` dan `clock_out` + validasi bukti, zona waktu manual, & penutupan lembur ditolak |
| | `AdminAttendanceCorrectionService` | `recordForgotFullDay`, `completeClockOut`, `correctEvent`, `confirmPresent`, `correctNonPresentStatus` | Layanan transaksional terpadu 5 aksi koreksi kehadiran admin beserta guard dan audit log |
| **Leave** | `DecideLeaveRequest` | `handle` | Persetujuan/penolakan permohonan izin/sakit/cuti + audit log & notifikasi |
| **Overtime** | `CreateOvertimeRequest` | `handle` | Pengajuan lembur pegawai + validasi jadwal |
| | `ConfirmOvertimeStart` | `handle` | Konfirmasi foto mulai lembur pada sesi aktif dengan zona waktu & jenis kerja pilihan pegawai |
| | `DecideOvertimeRequest` | `handle` | Persetujuan/penolakan pengajuan lembur oleh admin |
| **Employee** | `CompleteEmployeeActivation` | `handle` | Aktivasi akun pegawai melalui token email |
| | `CompleteFirstPasswordChange` | `handle` | Ganti wajib password sementara pada login pertama |
| | `RequestEmployeePasswordReset` | `handle` | Pengajuan lupa password oleh pegawai |
| | `CompleteEmployeePasswordReset` | `handle` | Penetapan password baru via token reset yang disetujui admin |
| **Employee / Administration** | `CreateEmployee`, `UpdateEmployee` | `handle` | Pembuatan (Superadmin) & pembaruan data pegawai, akun, dokumen, dan `EmploymentPeriod` |
| | `IssueEmployeeActivation`, `RevealTemporaryPassword`, `RotateTemporaryPassword` | `handle` | Pengiriman aktivasi, lihat password sementara (TTL 24 jam, tolak HTTP 410 bila kedaluwarsa), dan rotasi password |
| | `ApprovePasswordReset` | `handle` | Persetujuan reset password + pengiriman tautan reset bertoken |
| **Fortify** | `ResetUserPassword` | `reset` | Integrasi reset password Fortify |

## Queries, Policies, Events & Jobs

- **Query (`app/Queries/Attendance/AttendanceSessionQuery`):** `openSession`, `latestStartEvent`, `hasActiveSession`, `hasClockInOnDate`.
- **Policies (`app/Policies/`):**
  - `AttendanceRecordPolicy` (`correctTimestamp`)
  - `EmployeePolicy` (`viewAny`, `create`, `manage`, `manageRole`)
- **Events (`app/Events/`):** `AttendanceRecorded`, `AttendanceCorrected`, `OvertimeApproved`, `NotificationCreated` (broadcasting opsional via Reverb/Echo).
- **Jobs (`app/Jobs/`):** `GenerateExportJob` (timeout 300 dtk, 2 percobaan; menyimpan XLSX ke storage privat `local` dengan retensi 7 hari + mengirim `ExportReadyNotification`).

## Exports & Notifications

- **Exports (`app/Exports/`):** `ReportWorkbook`, `ReportSheet`, `ReportDateCell`, `ReportNumberCell`, `LeaveRequestReport`, `OvertimeRequestExport`, `PasswordResetRequestExport`, `EmployeeOvertimeExport`, `EmployeeDirectoryExport`, `AuditLogExport`.
- **Notifications (`app/Notifications/`):**
  - Email (`mail`): `EmployeeAccountActivationNotification`, `AccountSecurityNotification`, `PasswordResetApprovedNotification`.
  - Database (`database`): `AttendanceCorrectedNotification`, `ExportReadyNotification`, `OvertimeScheduleNotification`.

## Support, Data & Filters

- **DTO & Filter:** `App\Data\Attendance\AttendanceFilterData`, `App\Filters\Attendance\AttendanceRecordFilter`.
- **Support Umum (`app/Support/`):** `DisplayDateTime`, `IndonesianDate`, `SafeNotificationSender`, `SqlLike`, `Mail\MailDateTime`.
- **Support Attendance (`app/Support/Attendance/`):** `AttendanceDateFilter`, `AttendanceEvidence`, `AttendanceLocation` (`MAX_ACCURACY_METERS = 100`), `AttendanceSelfie` (`MAX_SIZE_KB = 200`), `AttendanceSessionTimeline`, `TimestampCorrectionRules`.
- **Support Reporting (`app/Support/Reporting/`):** `AsyncExportDispatcher` (`SYNC_ROW_THRESHOLD = 500`, `SYNC_MAX_ROWS = 10000`), `EmptyExportGuard`, `ExportRangeOptions`, `OvertimeActualColumns`, `ReportCell`, `ReportFileName`, `ReportPhotoThumbnail`.

## Daftar Lengkap Enums (`app/Enums` — 21 Enum)

Seluruh enum bertipe string; enum yang tampil di antarmuka menyediakan method `label()`.

| Enum | Nilai → Label |
|---|---|
| `UserRole` | `superadmin` → Super Admin \| `admin` → Administrator \| `employee` → Pegawai |
| `EmployeePosition` | `supervisor` → Supervisor \| `admin_cs` → Admin CS \| `marketing` → Marketing \| `calibration_technician` → Teknisi Kalibrasi \| `quality_control` → QC \| `intern` → PKL/Magang |
| `EmploymentStatus` | `contract` → Kontrak (PKWT) \| `permanent` → Tetap (PKWTT) \| `probation` → Percobaan \| `internship` → Magang \| `daily_worker` → Harian Lepas |
| `AppTimezone` | `UTC` → UTC \| `Asia/Jakarta` → WIB (Asia/Jakarta) \| `Asia/Makassar` → WITA (Asia/Makassar) \| `Asia/Jayapura` → WIT (Asia/Jayapura) |
| `TimezoneSource` | `legacy` → Data lama \| `manual` → Pilihan manual \| `session_anchor` → Sesi utama \| `correction` → Koreksi absensi |
| `WorkType` | `office` → Kantor \| `onsite` → Onsite |
| `AttendanceType` | `clock_in` → Masuk \| `overtime_start` → Mulai lembur \| `clock_out` → Pulang |
| `SelfieSource` | `camera` → Kamera \| `upload` → Unggah manual |
| `GeoLocationStatus` | `captured` → Tersedia \| `unavailable` → Tidak tersedia |
| `AttendanceRecordSource` | `attendance` → Absensi langsung \| `correction` → Koreksi admin |
| `DailyAttendanceStatus` | `present` → Hadir \| `incomplete` → Absensi belum lengkap \| `permission` → Izin \| `sick` → Sakit \| `leave` → Cuti \| `absent` → Tidak hadir \| `needs_review` → Perlu ditinjau \| `no_record` → Belum absen |
| `AttendanceCorrectionStatus` | `pending` → Menunggu persetujuan \| `approved` → Disetujui \| `rejected` → Ditolak \| `cancelled` → Dibatalkan |
| `DriveBackupStatus` | `pending` → Menunggu backup \| `verified` → Terverifikasi \| `failed` → Gagal |
| `LeaveRequestStatus` | `pending` → Menunggu \| `approved` → Disetujui \| `rejected` → Ditolak \| `cancelled` → Dibatalkan |
| `OvertimeApprovalStatus` | `pending` → Menunggu persetujuan \| `approved` → Disetujui \| `rejected` → Ditolak |
| `OvertimeState` | `scheduled` → Terjadwal \| `awaiting_photo` → Menunggu foto mulai lembur \| `in_progress` → Lembur berjalan \| `completed` → Selesai \| `cancelled` → Dibatalkan \| `needs_review` → Perlu ditinjau admin |
| `OvertimeFinalizationSource` | `actual` → Waktu aktual \| `manual` → Input manual |
| `PasswordResetRequestStatus` | `pending` → Menunggu persetujuan \| `approved` → Disetujui \| `rejected` → Ditolak \| `used` → Sudah digunakan \| `expired` → Kedaluwarsa |
| `ExportRequestStatus` | `queued` → Dalam antrean \| `processing` → Sedang diproses \| `ready` → Siap diunduh \| `failed` → Gagal \| `expired` → Kedaluwarsa |
| `AttendanceExportProfile` | `admin_daily_recap_day`, `admin_daily_recap_period`, `employee_history` |
| `StatusTone` | `success`, `warning`, `danger`, `info`, `neutral` |

## Aturan Zona Waktu (Penting)

- **`config/app.php` → `timezone = UTC`.** Seluruh kolom timestamp di database disimpan dalam UTC.
- **`config/sanmal.php` → `reporting_timezone`** (env `APP_REPORTING_TIMEZONE`, default `Asia/Makassar` / WITA) divalidasi oleh `AppTimezone`; nilai di luar WIB/WITA/WIT otomatis jatuh ke WITA. Jangan hardcode `Asia/Makassar` di kode baru.
- **Zona operasional:** hanya menerima zona waktu Indonesia (`Asia/Jakarta` WIB, `Asia/Makassar` WITA, `Asia/Jayapura` WIT). Pegawai memilih zona waktu (`WIB`/`WITA`/`WIT`) dan jenis kerja (`Kantor`/`Onsite`) secara manual pada setiap aksi (`Clock In`, `Mulai Lembur`, `Clock Out`), sementara `session_anchor_id` dan `attendance_date` tetap mengikat ke sesi `Clock In`.
- **Tanggal absensi** mengikuti zona waktu sesi saat clock-in, bukan zona waktu server UTC.
- **Tampilan & Ekspor:** format tanggal/jam UI dipusatkan melalui `DisplayDateTime` & `IndonesianDate`; ekspor XLSX menampilkan jam *raw* sesuai zona waktu event beserta kolom `Zona Waktu` (`WIB`/`WITA`/`WIT`), sementara perhitungan durasi kerja/lembur tetap memakai selisih timestamp UTC asli.
