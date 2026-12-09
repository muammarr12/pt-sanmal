<?php

namespace App\Models;

use App\Enums\DailyAttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property DailyAttendanceStatus|null $daily_status
 */
#[Fillable(['code', 'name', 'daily_status', 'is_active'])]
class LeaveType extends Model
{
    protected function casts(): array
    {
        return [
            'daily_status' => DailyAttendanceStatus::class,
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<LeaveRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
