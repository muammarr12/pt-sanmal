<?php

namespace App\Models;

use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\DriveBackupStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use Carbon\CarbonInterface;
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
 * @property CarbonInterface $recorded_at
 * @property CarbonInterface|null $captured_at
 * @property string $timezone
 * @property TimezoneSource $timezone_source
 * @property CarbonInterface $attendance_date
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $accuracy_m
 * @property GeoLocationStatus $location_status
 * @property string|null $address_snapshot
 * @property DriveBackupStatus $drive_backup_status
 * @property string|null $drive_file_id
 * @property string|null $drive_md5_checksum
 * @property int|null $drive_size_bytes
 * @property CarbonInterface|null $drive_backed_up_at
 * @property CarbonInterface|null $local_deleted_at
 * @property string|null $selfie_path
 * @property string|null $notes
 * @property-read Employee $employee
 * @property-read AttendanceCorrection|null $approvedCorrection
 * @property-read Collection<int, AttendanceCorrection> $corrections
 * @property-read Collection<int, AttendanceCorrection> $sessionCorrections
 */
#[Fillable([
    'employee_id', 'session_anchor_id', 'attendance_correction_id', 'source', 'type', 'work_type',
    'recorded_at', 'captured_at', 'timezone', 'timezone_source', 'attendance_date',
    'latitude', 'longitude', 'accuracy_m', 'location_status', 'address_snapshot',
    'drive_backup_status', 'drive_file_id', 'drive_md5_checksum', 'drive_size_bytes',
    'drive_backed_up_at', 'local_deleted_at',
    'selfie_path', 'notes',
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
        ];
    }

    /** @return BelongsTo<self, $this> */
    public function sessionAnchor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'session_anchor_id');
    }

    /** @return HasMany<self, $this> */
    public function sessionEvents(): HasMany
    {
        return $this->hasMany(self::class, 'session_anchor_id');
    }

    /** @return BelongsTo<AttendanceCorrection, $this> */
    public function attendanceCorrection(): BelongsTo
    {
        return $this->belongsTo(AttendanceCorrection::class, 'attendance_correction_id');
    }

    /** @return HasMany<AttendanceCorrection, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    /** @return HasMany<AttendanceCorrection, $this> */
    public function sessionCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class, 'session_anchor_id');
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Koreksi timestamp terakhir yang disetujui; bukti recorded_at asli tidak pernah diubah.
     *
     * @return HasOne<AttendanceCorrection, $this>
     */
    public function approvedCorrection(): HasOne
    {
        return $this->hasOne(AttendanceCorrection::class)
            ->where('status', AttendanceCorrectionStatus::Approved)
            ->latestOfMany('reviewed_at');
    }

    /**
     * Lembur yang dimulai oleh event ini, jika ada.
     *
     * @return HasOne<OvertimeRequest, $this>
     */
    public function overtimeStarted(): HasOne
    {
        return $this->hasOne(OvertimeRequest::class, 'start_record_id');
    }

    public function effectiveTimezone(): string
    {
        $correction = $this->approvedCorrection;

        if ($correction !== null && filled($correction->timezone)) {
            return (string) $correction->timezone;
        }

        if (filled($this->timezone)) {
            return $this->timezone;
        }

        return (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
    }

    public function effectiveWorkType(): WorkType
    {
        $correction = $this->approvedCorrection;

        if ($correction !== null && $correction->work_type instanceof WorkType) {
            return $correction->work_type;
        }

        return $this->work_type;
    }

    public function effectiveRecordedAt(): mixed
    {
        return $this->approvedCorrection->requested_recorded_at ?? $this->recorded_at;
    }

    public function effectiveAttendanceDate(): string
    {
        return $this->approvedCorrection?->attendance_date?->toDateString()
            ?? $this->attendance_date->toDateString();
    }

    /** Waktu efektif untuk laporan; recorded_at tetap merupakan bukti asli. */
    public function effectiveRecordedAtLocal(): CarbonInterface
    {
        $effective = $this->effectiveRecordedAt();

        if (! $effective instanceof CarbonInterface) {
            return $this->recorded_at->copy()->setTimezone($this->effectiveTimezone());
        }

        return $effective->copy()->setTimezone($this->effectiveTimezone());
    }

    /** Waktu asli dalam zona waktu saat event direkam. */
    public function recordedAtLocal(): mixed
    {
        return $this->recorded_at->copy()->setTimezone($this->timezone);
    }
}
