<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    public function correctTimestamp(User $user, AttendanceRecord $record): bool
    {
        return $user->isManager() && $record->employee->user_id !== $user->id;
    }
}
