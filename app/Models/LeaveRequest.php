<?php

namespace App\Models;

use App\Enums\LeaveRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $employee_id
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property string|null $reason
 * @property LeaveRequestStatus $status
 * @property Carbon|null $decided_at
 * @property Carbon|null $decision_seen_at
 * @property-read int $duration_days
 * @property-read Employee|null $employee
 * @property-read LeaveType|null $leaveType
 * @property-read User|null $decidedBy
 */
class LeaveRequest extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'reason',
        'attachment_path',
        'status',
        'decided_by',
        'decided_at',
        'decision_seen_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'decided_at' => 'datetime',
            'decision_seen_at' => 'datetime',
            'status' => LeaveRequestStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<LeaveType, $this> */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @param  Builder<LeaveRequest>  $query
     * @return Builder<LeaveRequest>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', LeaveRequestStatus::Pending);
    }

    public function overlapsDates(Carbon|string $start, Carbon|string $end): bool
    {
        return $this->start_date->lte(Carbon::parse($end)->startOfDay())
            && $this->end_date->gte(Carbon::parse($start)->startOfDay());
    }

    /** @return Attribute<int, never> */
    protected function durationDays(): Attribute
    {
        return Attribute::make(
            get: fn (): int => (int) $this->start_date->diffInDays($this->end_date) + 1,
        );
    }

    public function isPending(): bool
    {
        return $this->status === LeaveRequestStatus::Pending;
    }
}
