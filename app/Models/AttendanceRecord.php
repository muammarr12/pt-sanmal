<?php

namespace App\Models;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\DriveBackupStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\SelfieSource;
use App\Enums\SnapshotSource;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $employee_id
 * @property int|null $session_anchor_id
 * @property AttendanceRecordSource $source
 * @property int|null $attendance_correction_id
 * @property AttendanceType $type
 * @property WorkType $work_type
 * @property int|null $location_id
 * @property int|null $project_id
 * @property string $timezone
 * @property TimezoneSource $timezone_source
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $accuracy_m
 * @property GeoLocationStatus $location_status
 * @property string|null $address_snapshot
 * @property string|null $client_code_snapshot
 * @property string|null $client_name_snapshot
 * @property string|null $project_code_snapshot
 * @property string|null $project_name_snapshot
 * @property string|null $location_name_snapshot
 * @property SnapshotSource|null $snapshot_source
 * @property DriveBackupStatus $drive_backup_status
 * @property string|null $selfie_path
 * @property SelfieSource|null $selfie_source
 * @property string|null $notes
 * @property-read Employee $employee
 * @property-read Location|null $location
 * @property-read Project|null $project
 * @property-read AttendanceCorrection|null $approvedCorrection
 * @property-read Collection<int, AttendanceCorrection> $corrections
 * @property-read Collection<int, AttendanceCorrection> $sessionCorrections
 */
#[Fillable([
    'employee_id', 'session_anchor_id', 'attendance_correction_id', 'source', 'type', 'work_type', 'location_id', 'project_id',
    'recorded_at', 'captured_at', 'timezone', 'timezone_source', 'attendance_date',
    'client_code_snapshot', 'client_name_snapshot', 'project_code_snapshot', 'project_name_snapshot', 'location_name_snapshot', 'snapshot_source',
    'latitude', 'longitude', 'accuracy_m', 'location_status', 'address_snapshot',
    'drive_backup_status', 'drive_file_id', 'drive_md5_checksum', 'drive_size_bytes',
    'drive_backed_up_at', 'local_deleted_at',
    'selfie_path', 'selfie_source', 'notes',
])]
class AttendanceRecord extends Model
{
    protected static function booted(): void
    {
        static::created(function (self $record): void {
            if ($record->type === AttendanceType::ClockIn && $record->session_anchor_id === null) {
                $record->forceFill(['session_anchor_id' => $record->id])->saveQuietly();

                return;
            }

            // Compatibility for trusted internal creation paths: attach a new Clock Out
            // only when exactly one open anchor exists. Ambiguous events remain unlinked.
            if ($record->type === AttendanceType::ClockOut && $record->session_anchor_id === null) {
                $openAnchors = self::query()
                    ->where('employee_id', $record->employee_id)
                    ->where('type', AttendanceType::ClockIn)
                    ->whereColumn('session_anchor_id', 'id')
                    ->whereDoesntHave('sessionEvents', fn ($query) => $query
                        ->where('type', AttendanceType::ClockOut))
                    ->get();

                if ($openAnchors->count() === 1) {
                    $anchor = $openAnchors->first();

                    if ($record->recorded_at->gt($anchor->effectiveRecordedAt())) {
                        $record->forceFill(['session_anchor_id' => $anchor->id])->saveQuietly();
                    }
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'source' => AttendanceRecordSource::class,
            'type' => AttendanceType::class,
            'work_type' => WorkType::class,
            'timezone_source' => TimezoneSource::class,
            'location_status' => GeoLocationStatus::class,
            'snapshot_source' => SnapshotSource::class,
            'drive_backup_status' => DriveBackupStatus::class,
            'recorded_at' => 'datetime',
            'captured_at' => 'datetime',
            'drive_backed_up_at' => 'datetime',
            'local_deleted_at' => 'datetime',
            'drive_size_bytes' => 'integer',
            'attendance_date' => 'date',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'accuracy_m' => 'decimal:2',
            'selfie_source' => SelfieSource::class,
        ];
    }

    public function sessionAnchor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'session_anchor_id');
    }

    public function sessionEvents(): HasMany
    {
        return $this->hasMany(self::class, 'session_anchor_id');
    }

    public function attendanceCorrection(): BelongsTo
    {
        return $this->belongsTo(AttendanceCorrection::class, 'attendance_correction_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function sessionCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class, 'session_anchor_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Koreksi timestamp terakhir yang disetujui; bukti recorded_at asli tidak pernah diubah. */
    public function approvedCorrection(): HasOne
    {
        return $this->hasOne(AttendanceCorrection::class)
            ->where('status', AttendanceCorrectionStatus::Approved)
            ->latestOfMany('reviewed_at');
    }

    /** Lembur yang dimulai oleh event ini, jika ada. */
    public function overtimeStarted(): HasOne
    {
        return $this->hasOne(OvertimeRequest::class, 'start_record_id');
    }

    public function effectiveRecordedAt(): mixed
    {
        return $this->approvedCorrection?->requested_recorded_at ?? $this->recorded_at;
    }

    public function effectiveAttendanceDate(): string
    {
        return $this->approvedCorrection?->attendance_date?->toDateString()
            ?? $this->attendance_date->toDateString();
    }

    /** Waktu efektif untuk laporan; recorded_at tetap merupakan bukti asli. */
    public function effectiveRecordedAtLocal(): mixed
    {
        return $this->effectiveRecordedAt()->copy()->setTimezone($this->timezone);
    }

    /** Waktu asli dalam zona waktu saat event direkam. */
    public function recordedAtLocal(): mixed
    {
        return $this->recorded_at->copy()->setTimezone($this->timezone);
    }
}
