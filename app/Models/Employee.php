<?php

namespace App\Models;

use App\Enums\EmployeePosition;
use App\Enums\EmploymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $position
 * @property string|null $employee_number
 * @property string|null $phone
 * @property string|null $ktp_document_path
 * @property string|null $npwp_document_path
 * @property string|null $bank_account_number
 * @property EmploymentStatus|null $employment_status
 * @property Carbon|null $joined_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'position', 'employee_number', 'phone', 'employment_status', 'joined_at'])]
#[Hidden(['bank_account_number', 'ktp_document_path', 'npwp_document_path'])]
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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function positionLabel(): ?string
    {
        if ($this->position === null) {
            return null;
        }

        return EmployeePosition::tryFrom($this->position)?->label();
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /** @return HasMany<OvertimeRequest, $this> */
    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    /** @return HasMany<LeaveRequest, $this> */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** @return HasMany<AttendanceCorrection, $this> */
    public function attendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    /** @return HasMany<DailyStatusCorrection, $this> */
    public function dailyStatusCorrections(): HasMany
    {
        return $this->hasMany(DailyStatusCorrection::class);
    }

    /** @return HasMany<EmploymentPeriod, $this> */
    public function employmentPeriods(): HasMany
    {
        return $this->hasMany(EmploymentPeriod::class);
    }
}
