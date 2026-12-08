<?php

namespace App\Models;

use App\Enums\AdminPosition;
use App\Enums\EmployeePosition;
use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $position
 * @property int|null $title_id
 * @property string|null $employee_number
 * @property string|null $phone
 * @property string|null $ktp_document_path
 * @property string|null $npwp_document_path
 * @property string|null $bank_account_number
 * @property EmploymentStatus|null $employment_status
 * @property Carbon|null $joined_at
 * @property-read User $user
 * @property-read Title|null $title
 */
#[Fillable(['user_id', 'position', 'title_id', 'employee_number', 'phone', 'employment_status', 'joined_at'])]
class Employee extends Model
{
    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'employment_status' => EmploymentStatus::class,
            'bank_account_number' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function positionLabel(): ?string
    {
        if ($this->position === null) {
            return null;
        }

        $positionEnum = match ($this->user?->role) {
            UserRole::Employee => EmployeePosition::class,
            UserRole::Admin => AdminPosition::class,
            default => null,
        };

        return $positionEnum !== null
            ? ($positionEnum::tryFrom($this->position)?->label() ?? $this->position)
            : $this->position;
    }

    public function title(): BelongsTo
    {
        return $this->belongsTo(Title::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function attendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function dailyStatusCorrections(): HasMany
    {
        return $this->hasMany(DailyStatusCorrection::class);
    }

    public function employmentPeriods(): HasMany
    {
        return $this->hasMany(EmploymentPeriod::class);
    }
}
