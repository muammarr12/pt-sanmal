# Enum Production Readiness Plan

Menghilangkan semua hardcoded string dari codebase dan menggantikannya dengan PHP Enum yang type-safe, menambahkan enum baru untuk kolom yang belum punya, dan membersihkan inkonsistensi yang ada.

## User Review Required

> [!IMPORTANT]
> **Tidak ada migration destruktif.** Semua perubahan enum hanya di level PHP (cast, referensi kode). Tidak ada migration yang mengubah tipe kolom database — kolom tetap `string` di database, hanya kode PHP yang berubah. Ini 100% backward-compatible dengan data yang sudah ada.

> [!WARNING]
> **`LeaveRequest::STATUS_*` constants** akan dihapus. Sudah dikonfirmasi tidak ada referensi di codebase. Enum `LeaveRequestStatus` sudah ada dan di-cast.

## Proposed Changes

Perubahan dikelompokkan per batch agar mudah dieksekusi agent murah secara paralel.

---

### Batch 1: Enum Baru — Status & Approval

#### [NEW] `app/Enums/PasswordResetRequestStatus.php`

```php
<?php

namespace App\Enums;

use App\Presentation\DomainStatusPresentation;

enum PasswordResetRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Used = 'used';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Used => 'Sudah digunakan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badgeColor(): string
    {
        return DomainStatusPresentation::passwordResetRequest($this)['tone'];
    }

    public function presentationToken(): string
    {
        return DomainStatusPresentation::passwordResetRequest($this)['token'];
    }
}
```

#### [NEW] `app/Enums/AttendanceCorrectionStatus.php`

```php
<?php

namespace App\Enums;

use App\Presentation\DomainStatusPresentation;

enum AttendanceCorrectionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeColor(): string
    {
        return DomainStatusPresentation::attendanceCorrection($this)['tone'];
    }

    public function presentationToken(): string
    {
        return DomainStatusPresentation::attendanceCorrection($this)['token'];
    }
}
```

---

### Batch 2: Enum Baru — Tipe & Lokasi

#### [NEW] `app/Enums/LocationType.php`

```php
<?php

namespace App\Enums;

enum LocationType: string
{
    case Office = 'office';
    case Site = 'site';

    public function label(): string
    {
        return match ($this) {
            self::Office => 'Kantor',
            self::Site => 'Site (Klien)',
        };
    }
}
```

#### [NEW] `app/Enums/EmploymentStatus.php`

```php
<?php

namespace App\Enums;

enum EmploymentStatus: string
{
    case Contract = 'contract';
    case Permanent = 'permanent';
    case Probation = 'probation';
    case Internship = 'internship';
    case DailyWorker = 'daily_worker';

    public function label(): string
    {
        return match ($this) {
            self::Contract => 'Kontrak (PKWT)',
            self::Permanent => 'Tetap (PKWTT)',
            self::Probation => 'Percobaan',
            self::Internship => 'Magang',
            self::DailyWorker => 'Harian Lepas',
        };
    }
}
```

#### [NEW] `app/Enums/TitleCode.php`

```php
<?php

namespace App\Enums;

/**
 * Kode standar untuk jabatan (title) yang umum.
 * 
 * Enum ini hanya sebagai referensi/constant untuk mapping ke tabel `titles`.
 * Admin tetap bisa menambahkan title custom lewat UI tanpa deploy kode.
 */
enum TitleCode: string
{
    case Drafter = 'drafter';
    case Engineer = 'engineer';
    case Technician = 'technician';
    case Supervisor = 'supervisor';
    case ProjectManager = 'project_manager';
    case SeniorEngineer = 'senior_engineer';
    case QualityControl = 'quality_control';

    public function defaultName(): string
    {
        return match ($this) {
            self::Drafter => 'Drafter',
            self::Engineer => 'Engineer',
            self::Technician => 'Teknisi',
            self::Supervisor => 'Supervisor',
            self::ProjectManager => 'Project Manager',
            self::SeniorEngineer => 'Senior Engineer',
            self::QualityControl => 'Quality Control',
        };
    }
}
```

> [!NOTE]
> `TitleCode` cases di atas adalah rekomendasi awal. Anda bisa menambah/mengubah sebelum eksekusi. Cases ini hanya referensi — tabel `titles` tetap sumber kebenaran.

---

### Batch 3: Enum Baru — Attendance Record Metadata

#### [NEW] `app/Enums/AttendanceRecordSource.php`

```php
<?php

namespace App\Enums;

enum AttendanceRecordSource: string
{
    case Attendance = 'attendance';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Attendance => 'Absensi langsung',
            self::Correction => 'Koreksi admin',
        };
    }
}
```

#### [NEW] `app/Enums/GeoLocationStatus.php`

```php
<?php

namespace App\Enums;

enum GeoLocationStatus: string
{
    case Captured = 'captured';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Captured => 'Tersedia',
            self::Unavailable => 'Tidak tersedia',
        };
    }
}
```

#### [NEW] `app/Enums/TimezoneSource.php`

```php
<?php

namespace App\Enums;

enum TimezoneSource: string
{
    case Legacy = 'legacy';
    case OfficeFixed = 'office_fixed';
    case GpsResolved = 'gps_resolved';
    case SessionAnchor = 'session_anchor';
    case Fallback = 'fallback';

    public function label(): string
    {
        return match ($this) {
            self::Legacy => 'Data lama',
            self::OfficeFixed => 'Zona kantor (tetap)',
            self::GpsResolved => 'Resolusi GPS',
            self::SessionAnchor => 'Sesi utama',
            self::Fallback => 'Fallback',
        };
    }
}
```

#### [NEW] `app/Enums/DriveBackupStatus.php`

```php
<?php

namespace App\Enums;

enum DriveBackupStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu backup',
            self::Verified => 'Terverifikasi',
            self::Failed => 'Gagal',
        };
    }
}
```

#### [NEW] `app/Enums/OvertimeFinalizationSource.php`

```php
<?php

namespace App\Enums;

enum OvertimeFinalizationSource: string
{
    case Scheduled = 'scheduled';
    case Actual = 'actual';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Sesuai jadwal',
            self::Actual => 'Waktu aktual',
            self::Manual => 'Input manual',
        };
    }
}
```

#### [NEW] `app/Enums/SnapshotSource.php`

```php
<?php

namespace App\Enums;

enum SnapshotSource: string
{
    case ClockIn = 'clock_in';

    public function label(): string
    {
        return match ($this) {
            self::ClockIn => 'Clock In',
        };
    }
}
```

---

### Batch 4: Migration — `titles.code`

#### [NEW] `database/migrations/2026_11_21_000001_add_code_to_titles_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->unique()->after('name');
        });

        // Backfill code dari nama yang ada (slugified)
        DB::table('titles')->orderBy('id')->each(function (object $title): void {
            DB::table('titles')
                ->where('id', $title->id)
                ->update(['code' => Str::slug($title->name, '_')]);
        });
    }

    public function down(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }
};
```

---

### Batch 5: Update Model Casts & Referensi

#### [MODIFY] `app/Models/AttendanceCorrection.php`

**Perubahan:**
- Import dan cast `status` → `AttendanceCorrectionStatus`
- Import dan cast `requested_type` → `AttendanceType`

```diff
+ use App\Enums\AttendanceCorrectionStatus;
+ use App\Enums\AttendanceType;

  protected function casts(): array
  {
      return [
+         'requested_type' => AttendanceType::class,
+         'status' => AttendanceCorrectionStatus::class,
          'requested_recorded_at' => 'datetime',
          'attendance_date' => 'date',
          'reviewed_at' => 'datetime',
          'decision_seen_at' => 'datetime',
      ];
  }
```

#### [MODIFY] `app/Models/PasswordResetRequest.php`

**Perubahan:**
- Import dan cast `status` → `PasswordResetRequestStatus`

```diff
+ use App\Enums\PasswordResetRequestStatus;

  protected function casts(): array
  {
      return [
+         'status' => PasswordResetRequestStatus::class,
          'reviewed_at' => 'datetime',
          'expires_at' => 'datetime',
          'used_at' => 'datetime',
      ];
  }
```

#### [MODIFY] `app/Models/Location.php`

**Perubahan:**
- Import dan cast `type` → `LocationType`
- Update `booted()` match statement string → enum

```diff
+ use App\Enums\LocationType;

  protected function casts(): array
  {
      return [
+         'type' => LocationType::class,
          'latitude' => 'decimal:7',
          'longitude' => 'decimal:7',
          'is_active' => 'boolean',
      ];
  }

  // Di booted():
  static::saving(function (self $location): void {
-     $validOwnership = match ($location->type) {
-         'office' => $location->client_id === null,
-         'site' => $location->client_id !== null,
-         default => false,
-     };
+     $validOwnership = match ($location->type) {
+         LocationType::Office => $location->client_id === null,
+         LocationType::Site => $location->client_id !== null,
+         default => false,
+     };
  });
```

#### [MODIFY] `app/Models/Employee.php`

**Perubahan:**
- Import dan cast `employment_status` → `EmploymentStatus`

```diff
+ use App\Enums\EmploymentStatus;

  protected function casts(): array
  {
-     return ['joined_at' => 'date'];
+     return [
+         'joined_at' => 'date',
+         'employment_status' => EmploymentStatus::class,
+     ];
  }
```

#### [MODIFY] `app/Models/AttendanceRecord.php`

**Perubahan:**
- Import dan cast kolom-kolom baru:
  - `source` → `AttendanceRecordSource`
  - `location_status` → `GeoLocationStatus`
  - `timezone_source` → `TimezoneSource`
  - `drive_backup_status` → `DriveBackupStatus`
  - `snapshot_source` → `SnapshotSource`

```diff
+ use App\Enums\AttendanceRecordSource;
+ use App\Enums\GeoLocationStatus;
+ use App\Enums\TimezoneSource;
+ use App\Enums\DriveBackupStatus;
+ use App\Enums\SnapshotSource;

  // Di casts():
+ 'source' => AttendanceRecordSource::class,
+ 'location_status' => GeoLocationStatus::class,
+ 'timezone_source' => TimezoneSource::class,
+ 'drive_backup_status' => DriveBackupStatus::class,
+ 'snapshot_source' => SnapshotSource::class,
```

#### [MODIFY] `app/Models/OvertimeRequest.php`

**Perubahan:**
- Import dan cast `finalization_source` → `OvertimeFinalizationSource`

```diff
+ use App\Enums\OvertimeFinalizationSource;

  // Di casts():
+ 'finalization_source' => OvertimeFinalizationSource::class,
```

#### [MODIFY] `app/Models/Title.php`

**Perubahan:**
- Tambahkan `code` ke fillable

```diff
- #[Fillable(['name', 'is_active'])]
+ #[Fillable(['code', 'name', 'is_active'])]
```

#### [MODIFY] `app/Models/LeaveRequest.php`

**Perubahan:**
- Hapus 4 konstanta `STATUS_*` yang redundant

```diff
- public const STATUS_PENDING = 'pending';
- public const STATUS_APPROVED = 'approved';
- public const STATUS_REJECTED = 'rejected';
- public const STATUS_CANCELLED = 'cancelled';
```

---

### Batch 6: Update Hardcoded Strings di Actions & Controllers

Ini adalah batch terbesar. Setiap file di bawah perlu diganti referensi string mentah → enum.

#### [MODIFY] `app/Actions/Admin/Employees/ApprovePasswordReset.php`

```diff
+ use App\Enums\PasswordResetRequestStatus;

- $request->status === 'pending'
+ $request->status === PasswordResetRequestStatus::Pending

- ->where('status', 'approved')
+ ->where('status', PasswordResetRequestStatus::Approved)

- ->update(['status' => 'expired', ...])
+ ->update(['status' => PasswordResetRequestStatus::Expired, ...])

- 'status' => 'approved',
+ 'status' => PasswordResetRequestStatus::Approved,

- 'status' => 'pending',
+ 'status' => PasswordResetRequestStatus::Pending,
```

#### [MODIFY] `app/Actions/Admin/Employees/UpdateEmployee.php`

```diff
+ use App\Enums\PasswordResetRequestStatus;

- ->whereIn('status', ['pending', 'approved'])
+ ->whereIn('status', [PasswordResetRequestStatus::Pending, PasswordResetRequestStatus::Approved])

- 'status' => 'expired',
+ 'status' => PasswordResetRequestStatus::Expired,
```

#### [MODIFY] `app/Actions/CompleteEmployeePasswordReset.php`

```diff
+ use App\Enums\PasswordResetRequestStatus;

- $resetRequest->status === 'approved'
+ $resetRequest->status === PasswordResetRequestStatus::Approved

- ->whereIn('status', ['pending', 'approved'])
+ ->whereIn('status', [PasswordResetRequestStatus::Pending, PasswordResetRequestStatus::Approved])

- 'status' => 'expired',
+ 'status' => PasswordResetRequestStatus::Expired,

- ->forceFill(['status' => 'used', ...])
+ ->forceFill(['status' => PasswordResetRequestStatus::Used, ...])
```

#### [MODIFY] `app/Actions/RecordAttendance.php`

```diff
+ use App\Enums\GeoLocationStatus;
+ use App\Enums\LocationType;
+ use App\Enums\TimezoneSource;
+ use App\Enums\SnapshotSource;

- ->where('type', 'site')
+ ->where('type', LocationType::Site)

- ->where('type', 'office')
+ ->where('type', LocationType::Office)

- 'snapshot_source' => 'clock_in',
+ 'snapshot_source' => SnapshotSource::ClockIn,

- 'timezone_source' => $timezoneSource,
+ 'timezone_source' => TimezoneSource::from($timezoneSource), // atau pass enum langsung dari resolver

- 'location_status' => ... ? 'captured' : 'unavailable',
+ 'location_status' => ... ? GeoLocationStatus::Captured : GeoLocationStatus::Unavailable,
```

#### [MODIFY] `app/Actions/ConfirmOvertimeStart.php`

```diff
+ use App\Enums\GeoLocationStatus;
+ use App\Enums\TimezoneSource;

- 'timezone_source' => 'session_anchor',
+ 'timezone_source' => TimezoneSource::SessionAnchor,

- 'location_status' => ... ? 'captured' : 'unavailable',
+ 'location_status' => ... ? GeoLocationStatus::Captured : GeoLocationStatus::Unavailable,
```

#### [MODIFY] `app/Actions/ApproveAttendanceCorrection.php`

```diff
+ use App\Enums\AttendanceCorrectionStatus;
+ use App\Enums\AttendanceRecordSource;
+ use App\Enums\GeoLocationStatus;

- $locked->status === 'pending'
+ $locked->status === AttendanceCorrectionStatus::Pending

- in_array($decision, ['approved', 'rejected'], true)
+ in_array($decision, [AttendanceCorrectionStatus::Approved->value, AttendanceCorrectionStatus::Rejected->value], true)
  // atau gunakan enum langsung sebagai parameter

- $decision === 'approved'
+ $decision === AttendanceCorrectionStatus::Approved->value

- 'source' => 'correction',
+ 'source' => AttendanceRecordSource::Correction,

- 'location_status' => 'unavailable',
+ 'location_status' => GeoLocationStatus::Unavailable,
```

#### [MODIFY] `app/Actions/RequestEmployeePasswordReset.php`

```diff
+ use App\Enums\PasswordResetRequestStatus;

- ->where('status', 'pending')
+ ->where('status', PasswordResetRequestStatus::Pending)

- 'status' => 'pending',
+ 'status' => PasswordResetRequestStatus::Pending,
```

#### [MODIFY] `app/Http/Controllers/AdminPasswordResetRequestController.php`

```diff
+ use App\Enums\PasswordResetRequestStatus;

- $lockedRequest->status === 'pending'
+ $lockedRequest->status === PasswordResetRequestStatus::Pending

- 'status' => 'rejected',
+ 'status' => PasswordResetRequestStatus::Rejected,
```

#### [MODIFY] `app/Http/Controllers/AttendanceCorrectionController.php`

```diff
+ use App\Enums\AttendanceCorrectionStatus;

- 'requested_type' => ['required', 'in:clock_in,clock_out'],
+ 'requested_type' => ['required', Rule::enum(AttendanceType::class)],

- $data['requested_type'] !== 'clock_out'
+ AttendanceType::from($data['requested_type']) !== AttendanceType::ClockOut

- ->where('status', 'pending')
+ ->where('status', AttendanceCorrectionStatus::Pending)

- 'status' => 'pending',
+ 'status' => AttendanceCorrectionStatus::Pending,

- $locked->status === 'pending'
+ $locked->status === AttendanceCorrectionStatus::Pending

- ->update(['status' => 'cancelled'])
+ ->update(['status' => AttendanceCorrectionStatus::Cancelled])
```

#### [MODIFY] `app/Http/Controllers/EmployeePasswordResetController.php`

```diff
+ use App\Enums\PasswordResetRequestStatus;

- $resetRequest->status === 'approved'
+ $resetRequest->status === PasswordResetRequestStatus::Approved
```

#### [MODIFY] `app/Http/Controllers/AdminLocationController.php`

```diff
+ use App\Enums\LocationType;

- $request->input('type') === 'office'
+ $request->input('type') === LocationType::Office->value

- Rule::in(['office', 'site'])
+ Rule::enum(LocationType::class)

- $type === 'office'
+ LocationType::from($type) === LocationType::Office

- $type === 'site'
+ LocationType::from($type) === LocationType::Site
```

#### [MODIFY] `app/Http/Controllers/AdminClientController.php`

```diff
+ use App\Enums\LocationType;

- ->where('type', 'office')
+ ->where('type', LocationType::Office)

- ->where('type', 'site')
+ ->where('type', LocationType::Site)
```

#### [MODIFY] `app/Http/Controllers/AdminProjectController.php`

```diff
+ use App\Enums\LocationType;

- ->where('type', 'site')
+ ->where('type', LocationType::Site)

- $location->type !== 'site'
+ $location->type !== LocationType::Site
  // Catatan: setelah cast, ini perlu dibandingkan dengan enum
```

#### [MODIFY] `app/Http/Controllers/AdminOvertimeRequestController.php`

```diff
+ use App\Enums\OvertimeFinalizationSource;

- 'finalization_source' => ['required', 'in:scheduled,actual,manual'],
+ 'finalization_source' => ['required', Rule::enum(OvertimeFinalizationSource::class)],

- $source === 'scheduled'
+ OvertimeFinalizationSource::from($source) === OvertimeFinalizationSource::Scheduled

- $source === 'actual'
+ OvertimeFinalizationSource::from($source) === OvertimeFinalizationSource::Actual
```

#### [MODIFY] `app/Http/Controllers/AttendanceSelfieController.php`

```diff
+ use App\Enums\DriveBackupStatus;

- $record->drive_backup_status === 'verified'
+ $record->drive_backup_status === DriveBackupStatus::Verified
```

#### [MODIFY] `app/Http/Controllers/AdminEmployeeController.php`

```diff
  // Status filter strings ('active', 'pending', 'inactive') di index() 
  // adalah filter parameter dari request, BUKAN database enum values.
  // Ini TIDAK perlu diubah — ini query parameter, bukan domain values.
```

#### [MODIFY] `app/Http/Controllers/LeaveRequestController.php`

```diff
+ use App\Enums\AttendanceCorrectionStatus;
+ use App\Enums\LeaveRequestStatus;

- private const STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];
+ // Hapus const, gunakan enum values jika diperlukan

- ->whereIn('status', ['approved', 'rejected'])
+ ->whereIn('status', [LeaveRequestStatus::Approved, LeaveRequestStatus::Rejected])

- ->whereIn('approval_status', ['approved', 'rejected'])
+ ->whereIn('approval_status', [OvertimeApprovalStatus::Approved, OvertimeApprovalStatus::Rejected])

- ->whereIn('status', ['approved', 'rejected'])
+ ->whereIn('status', [AttendanceCorrectionStatus::Approved, AttendanceCorrectionStatus::Rejected])
```

#### [MODIFY] `app/Http/Controllers/AdminAttendanceCorrectionController.php`

```diff
+ use App\Enums\AttendanceCorrectionStatus;

- in_array($request->status, ['pending', 'approved', 'rejected', 'cancelled'], true)
+ AttendanceCorrectionStatus::tryFrom($request->status) !== null

- ->where('status', $request->status)
+ ->where('status', $request->status) // tetap string dari request input, dikirim ke query

- ->where('status', 'pending')
+ ->where('status', AttendanceCorrectionStatus::Pending)
```

#### [MODIFY] `app/Console/Commands/RecoverSuperadmin.php`

```diff
+ use App\Enums\PasswordResetRequestStatus;

- ->whereIn('status', ['pending', 'approved'])
+ ->whereIn('status', [PasswordResetRequestStatus::Pending, PasswordResetRequestStatus::Approved])

- 'status' => 'expired',
+ 'status' => PasswordResetRequestStatus::Expired,
```

---

### Batch 7: Update Services

#### [MODIFY] `app/Services/AttendanceTimezoneResolver.php`

```diff
+ use App\Enums\TimezoneSource;

  /**
-  * @return array{timezone: string, source: 'office_fixed'|'gps_resolved'|'fallback'}
+  * @return array{timezone: string, source: TimezoneSource}
   */

- 'source' => 'office_fixed',
+ 'source' => TimezoneSource::OfficeFixed,

- 'source' => 'gps_resolved',
+ 'source' => TimezoneSource::GpsResolved,

- 'source' => 'fallback',
+ 'source' => TimezoneSource::Fallback,
```

#### [MODIFY] `app/Services/AttendanceSelfieDriveBackup.php`

```diff
+ use App\Enums\DriveBackupStatus;

- ->forceFill(['drive_backup_status' => 'failed'])
+ ->forceFill(['drive_backup_status' => DriveBackupStatus::Failed])

- $record->drive_backup_status !== 'verified'
+ $record->drive_backup_status !== DriveBackupStatus::Verified

- 'drive_backup_status' => 'verified',
+ 'drive_backup_status' => DriveBackupStatus::Verified,
```

#### [MODIFY] `app/Services/DailyAttendanceStatusService.php`

```diff
+ use App\Enums\TimezoneSource;
+ use App\Enums\GeoLocationStatus;

- $event->timezone_source === 'fallback'
+ $event->timezone_source === TimezoneSource::Fallback

- $event->timezone_source !== 'legacy'
+ $event->timezone_source !== TimezoneSource::Legacy

- $event->location_status !== 'captured'
+ $event->location_status !== GeoLocationStatus::Captured
```

#### [MODIFY] `app/Services/AttendanceReportBuilder.php`

```diff
+ use App\Enums\GeoLocationStatus;

- $event->location_status === 'captured' => 'Tersedia',
+ $event->location_status === GeoLocationStatus::Captured => 'Tersedia',
```

---

### Batch 8: Update DomainStatusPresentation

#### [MODIFY] `app/Presentation/DomainStatusPresentation.php`

Tambahkan 2 method baru:

```php
/** @return array{token: string, tone: string} */
public static function passwordResetRequest(PasswordResetRequestStatus $status): array
{
    return match ($status) {
        PasswordResetRequestStatus::Pending => ['token' => 'password-reset-pending', 'tone' => 'warning'],
        PasswordResetRequestStatus::Approved => ['token' => 'password-reset-approved', 'tone' => 'success'],
        PasswordResetRequestStatus::Rejected => ['token' => 'password-reset-rejected', 'tone' => 'danger'],
        PasswordResetRequestStatus::Used => ['token' => 'password-reset-used', 'tone' => 'neutral'],
        PasswordResetRequestStatus::Expired => ['token' => 'password-reset-expired', 'tone' => 'neutral'],
    };
}

/** @return array{token: string, tone: string} */
public static function attendanceCorrection(AttendanceCorrectionStatus $status): array
{
    return match ($status) {
        AttendanceCorrectionStatus::Pending => ['token' => 'correction-pending', 'tone' => 'warning'],
        AttendanceCorrectionStatus::Approved => ['token' => 'correction-approved', 'tone' => 'success'],
        AttendanceCorrectionStatus::Rejected => ['token' => 'correction-rejected', 'tone' => 'danger'],
        AttendanceCorrectionStatus::Cancelled => ['token' => 'correction-cancelled', 'tone' => 'neutral'],
    };
}
```

---

### Batch 9: Update Blade Templates (jika ada referensi string)

Perlu dicek apakah ada Blade templates yang menggunakan hardcoded string values. Pola yang dicari:
- `'pending'`, `'approved'`, `'office'`, `'site'` di Blade `@if` / conditional rendering
- Jika ditemukan, ganti ke enum reference

---

### Batch 10: Update Tests

Perlu memperbarui test yang menggunakan hardcoded strings. Pola:
- `'status' => 'pending'` → `'status' => PasswordResetRequestStatus::Pending->value` (di test assertions/factory)
- Pastikan factory states menggunakan enum values

---

### Batch 11: Pint Formatting

```bash
vendor/bin/pint --dirty --format agent
```

---

## Ringkasan File Yang Berubah

| Kategori | File | Aksi |
|----------|------|------|
| **Enum Baru** | `PasswordResetRequestStatus.php` | NEW |
| | `AttendanceCorrectionStatus.php` | NEW |
| | `LocationType.php` | NEW |
| | `EmploymentStatus.php` | NEW |
| | `TitleCode.php` | NEW |
| | `AttendanceRecordSource.php` | NEW |
| | `GeoLocationStatus.php` | NEW |
| | `TimezoneSource.php` | NEW |
| | `DriveBackupStatus.php` | NEW |
| | `OvertimeFinalizationSource.php` | NEW |
| | `SnapshotSource.php` | NEW |
| **Migration** | `add_code_to_titles_table` | NEW |
| **Model Update** | `AttendanceCorrection.php` | MODIFY |
| | `PasswordResetRequest.php` | MODIFY |
| | `Location.php` | MODIFY |
| | `Employee.php` | MODIFY |
| | `AttendanceRecord.php` | MODIFY |
| | `OvertimeRequest.php` | MODIFY |
| | `Title.php` | MODIFY |
| | `LeaveRequest.php` | MODIFY |
| **Actions** | 6 file | MODIFY |
| **Controllers** | 10+ file | MODIFY |
| **Services** | 4 file | MODIFY |
| **Presentation** | `DomainStatusPresentation.php` | MODIFY |

**Total: ~11 file baru + ~25 file dimodifikasi**

---

## Verification Plan

### Automated Tests

```bash
# 1. Run migration (pastikan titles.code migration berhasil)
php artisan migrate --no-interaction

# 2. Run full test suite
php artisan test --compact

# 3. Run Pint
vendor/bin/pint --dirty --format agent

# 4. Run static analysis (jika larastan dikonfigurasi)
vendor/bin/phpstan analyse --no-progress 2>/dev/null || true
```

### Manual Verification

1. **Cek semua enum sudah ter-cast**: Buka tinker dan verifikasi model casts:
   ```bash
   php artisan tinker --execute 'echo json_encode((new \App\Models\Location)->getCasts());'
   ```
2. **Pastikan tidak ada string mentah tersisa**:
   ```bash
   grep -rn "'pending'\|'approved'\|'rejected'\|'office'\|'site'" app/ --include="*.php" | grep -v Enums | grep -v vendor
   ```
   Hanya boleh tersisa: query parameter dari request (bukan domain values), dan komentar.
3. **Pastikan views masih render**: Jalankan `npm run build` dan akses halaman utama.
