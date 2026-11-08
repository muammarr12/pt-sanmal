<?php

namespace App\Policies;

use App\Models\AttendanceFinding;
use App\Models\User;

class AttendanceFindingPolicy
{
    public function startReview(User $user, AttendanceFinding $finding): bool
    {
        return $user->isManager()
            && $finding->status->value === 'open';
    }

    public function resolve(User $user, AttendanceFinding $finding): bool
    {
        return $user->isManager()
            && $finding->status->value === 'in_review';
    }

    public function dismiss(User $user, AttendanceFinding $finding): bool
    {
        return $user->isManager()
            && in_array($finding->status->value, ['open', 'in_review'], true);
    }
}
