<?php

namespace App\Models;

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property AttendanceType $requested_type
 * @property AttendanceCorrectionStatus $status
 * @property AttendanceCorrectionKind $kind
 * @property WorkType|null $work_type
 * @property string $reason
 * @property string|null $review_note
 * @property string|null $attachment_path
 * @property Carbon|null $requested_recorded_at
 * @property Carbon|null $requested_clock_out_at
 * @property Carbon|null $attendance_date
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $decision_seen_at
 * @property string|null $timezone
 */
class AttendanceCorrection extends Model
{
    protected $fillable = [
        'employee_id',
        'attendance_record_id',
        'session_anchor_id',
        'requested_type',
        'requested_recorded_at',
        'requested_clock_out_at',
        'attendance_date',
        'work_type',
        'location_id',
        'project_id',
        'timezone',
        'reason',
        'attachment_path',
        'kind',
        'status',
        'reviewed_by',
        'reviewed_at',
        'decision_seen_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'requested_type' => AttendanceType::class,
            'status' => AttendanceCorrectionStatus::class,
            'kind' => AttendanceCorrectionKind::class,
            'work_type' => WorkType::class,
            'requested_recorded_at' => 'datetime',
            'requested_clock_out_at' => 'datetime',
            'attendance_date' => 'date',
            'reviewed_at' => 'datetime',
            'decision_seen_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function sessionAnchor(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'session_anchor_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function generatedAttendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'attendance_correction_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
