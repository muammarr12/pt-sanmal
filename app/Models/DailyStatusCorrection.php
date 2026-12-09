<?php

namespace App\Models;

use App\Enums\DailyAttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $attendance_date
 * @property DailyAttendanceStatus $status
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $reviewed_at
 */
class DailyStatusCorrection extends Model
{
    protected $fillable = [
        'employee_id',
        'attendance_date',
        'status',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'status' => DailyAttendanceStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
