<?php

namespace App\Models;

use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $employee_id
 * @property int $session_anchor_id
 * @property string $rule_key
 * @property int $rule_version
 * @property string $context_date
 * @property AttendanceFindingPriority $priority
 * @property AttendanceFindingStatus $status
 * @property array<string, mixed>|null $snapshot
 */
#[Fillable([
    'employee_id',
    'session_anchor_id',
    'rule_key',
    'rule_version',
    'context_date',
    'priority',
    'status',
    'first_detected_at',
    'last_detected_at',
    'reviewed_at',
    'reviewed_by',
    'resolved_at',
    'dismissed_at',
    'auto_closed_at',
    'closure_reason',
    'snapshot',
])]
class AttendanceFinding extends Model
{
    protected function casts(): array
    {
        return [
            'rule_version' => 'integer',
            'context_date' => 'date',
            'priority' => AttendanceFindingPriority::class,
            'status' => AttendanceFindingStatus::class,
            'first_detected_at' => 'datetime',
            'last_detected_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'dismissed_at' => 'datetime',
            'auto_closed_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<AttendanceRecord, $this> */
    public function sessionAnchor(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'session_anchor_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
