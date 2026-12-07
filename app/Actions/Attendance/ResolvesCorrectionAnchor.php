<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;

trait ResolvesCorrectionAnchor
{
    protected function resolveAnchor(AttendanceCorrection $correction): AttendanceRecord
    {
        $anchorId = $correction->session_anchor_id;

        if ($anchorId === null && $correction->attendance_record_id !== null) {
            $target = AttendanceRecord::query()
                ->whereKey($correction->attendance_record_id)
                ->where('employee_id', $correction->employee_id)
                ->firstOrFail();
            $anchorId = $target->session_anchor_id
                ?? ($target->type === AttendanceType::ClockIn ? $target->id : null);
        }

        abort_if($anchorId === null, 422, 'Permohonan tidak memiliki anchor sesi yang dapat diverifikasi.');

        return AttendanceRecord::query()
            ->whereKey($anchorId)
            ->where('employee_id', $correction->employee_id)
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->with('approvedCorrection')
            ->lockForUpdate()
            ->firstOrFail();
    }
}
