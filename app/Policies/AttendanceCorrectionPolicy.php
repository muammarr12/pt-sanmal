<?php

namespace App\Policies;

use App\Models\AttendanceCorrection;
use App\Models\User;

class AttendanceCorrectionPolicy
{
    public function view(User $user, AttendanceCorrection $correction): bool
    {
        return $user->isManager() || $correction->employee->user_id === $user->id;
    }

    public function viewAttachment(User $user, AttendanceCorrection $correction): bool
    {
        return $user->isManager();
    }

    public function decide(User $user, AttendanceCorrection $correction): bool
    {
        return $user->isManager();
    }

    public function cancel(User $user, AttendanceCorrection $correction): bool
    {
        return $correction->employee->user_id === $user->id;
    }
}
