<?php

namespace App\Actions\Employee\Administration;

use App\Enums\EmploymentStatus;
use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateEmployee
{
    /**
     * @param  array{name: string, email: string, position: string, role?: UserRole, phone?: string|null, joined_at?: string|null, is_active: bool, employment_status: EmploymentStatus::*}  $data
     */
    public function handle(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            // Lock both Employee and User rows to prevent race conditions when two
            // admins deactivate/activate the same account concurrently.
            $employee = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $user = User::query()->whereKey($employee->user_id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role' => $user->role->value,
                'employee_number' => $employee->employee_number,
                'position' => $employee->position,
                'employment_status' => $employee->employment_status?->value,
                'joined_at' => $employee->joined_at?->toDateString(),
                'phone' => $employee->phone,
            ];

            $wasActive = (bool) $user->is_active;

            $userAttributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'is_active' => $data['is_active'],
            ];

            $emailChanged = $user->email !== Str::lower(trim($data['email']));

            if ($emailChanged) {
                $userAttributes['email_verified_at'] = null;
            }

            if (isset($data['role'])) {
                $userAttributes['role'] = $data['role'];
            }

            $user->forceFill($userAttributes)->save();

            if (! $data['is_active'] || $emailChanged) {
                $user->accountActivation()
                    ->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);

                PasswordResetRequest::query()
                    ->where('user_id', $user->id)
                    ->whereIn('status', [PasswordResetRequestStatus::Pending, PasswordResetRequestStatus::Approved])
                    ->whereNull('used_at')
                    ->update([
                        'status' => PasswordResetRequestStatus::Expired,
                        'token_hash' => null,
                        'expires_at' => null,
                    ]);
            }

            $employee->update([
                'phone' => $data['phone'] ?? null,
                'position' => $data['position'],
                'joined_at' => $data['joined_at'] ?? null,
                'employment_status' => $data['employment_status'],
            ]);

            // Keep the earliest employment period's started_at in sync with joined_at.
            // The earliest period anchors the employment start; the currently open
            // period (if any) belongs to a reactivation and must not be rewound.
            if (isset($data['joined_at']) && $employee->wasChanged('joined_at')) {
                $earliestPeriod = EmploymentPeriod::query()
                    ->where('employee_id', $employee->id)
                    ->orderBy('started_at')
                    ->orderBy('id')
                    ->first();

                $earliestPeriod?->update(['started_at' => $data['joined_at']]);
            }

            // Record explicit employment period transitions when is_active changes.
            if ($wasActive !== $data['is_active']) {
                $reportingTimezone = (string) config('sanmal.reporting_timezone');
                $today = Carbon::now($reportingTimezone)->toDateString();

                if ($wasActive && ! $data['is_active']) {
                    // Deactivation: close the currently open period.
                    EmploymentPeriod::query()
                        ->where('employee_id', $employee->id)
                        ->whereNull('ended_at')
                        ->update(['ended_at' => $today, 'reason' => 'account_deactivated']);
                } else {
                    // Reactivation: open a new period starting today.
                    EmploymentPeriod::create([
                        'employee_id' => $employee->id,
                        'started_at' => $today,
                        'ended_at' => null,
                        'reason' => 'account_reactivated',
                    ]);
                }
            }

            AuditLog::record($user, $user->role === UserRole::Admin ? 'admin.updated' : 'employee.updated', $oldValues, [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role' => $user->role->value,
                'employee_number' => $employee->employee_number,
                'position' => $employee->position,
                'employment_status' => $employee->employment_status?->value,
                'joined_at' => $employee->joined_at?->toDateString(),
                'phone' => $employee->phone,
            ]);

            return $employee->load('user');
        });
    }
}
