<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin() || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function manage(User $user, Employee $employee): bool
    {
        return $user->isSuperadmin()
            || ($user->isAdmin() && $employee->user->role === UserRole::Employee);
    }

    public function manageRole(User $user, Employee $employee): bool
    {
        return $user->isSuperadmin()
            && ! $employee->user->isSuperadmin()
            && $user->id !== $employee->user_id;
    }
}
