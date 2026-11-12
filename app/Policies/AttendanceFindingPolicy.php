<?php

namespace App\Policies;

use App\Models\AttendanceFinding;
use App\Models\User;

class AttendanceFindingPolicy
{
    public function startReview(User $user, AttendanceFinding $finding): bool
    {
        return $user->isManager();
    }

    public function resolve(User $user, AttendanceFinding $finding): bool
    {
        return $user->isManager();
    }

    public function dismiss(User $user, AttendanceFinding $finding): bool
    {
        return $user->isManager();
    }
}
