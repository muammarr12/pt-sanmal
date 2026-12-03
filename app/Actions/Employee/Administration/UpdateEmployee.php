<?php

namespace App\Actions\Employee\Administration;

use App\Enums\EmploymentStatus;
use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PasswordResetRequest;
use Illuminate\Support\Facades\DB;

class UpdateEmployee
{
    /**
     * @param  array{name: string, email: string, position: string, role?: UserRole, phone?: string|null, joined_at?: string|null, is_active: bool, employment_status: EmploymentStatus::*}  $data
     */
    public function handle(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            $user = $employee->user;
            $oldValues = [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role' => $user->role->value,
                'employee_number' => $employee->employee_number,
                'position' => $employee->position,
            ];

            $userAttributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'is_active' => $data['is_active'],
            ];

            $emailChanged = $user->email !== $data['email'];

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

            AuditLog::record($user, $user->role === UserRole::Admin ? 'admin.updated' : 'employee.updated', $oldValues, [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role' => $user->role->value,
                'employee_number' => $employee->employee_number,
                'position' => $employee->position,
            ]);

            return $employee->load('user');
        });
    }
}
