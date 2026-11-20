<?php

namespace App\Models;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property AttendanceType $requested_type
 * @property AttendanceCorrectionStatus $status
 * @property string $reason
 * @property string|null $review_note
 */
class AttendanceCorrection extends Model
{
    protected $fillable = [
        'employee_id',
        'attendance_record_id',
        'session_anchor_id',
        'requested_type',
        'requested_recorded_at',
        'attendance_date',
        'reason',
        'attachment_path',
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
            'requested_recorded_at' => 'datetime',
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

    public function generatedAttendanceRecord(): HasOne
    {
        return $this->hasOne(AttendanceRecord::class, 'attendance_correction_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
