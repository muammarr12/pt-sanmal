<?php

namespace App\Support\Attendance;

use App\Enums\AttendanceType;
use App\Models\AttendanceRecord;
use Carbon\CarbonInterface;

/**
 * Aturan validasi duplikat untuk koreksi timestamp absensi.
 * Diekstrak dari ApproveTimeCorrection dan AdminDailyAttendanceController
 * agar pemeriksaan yang sama tidak ditulis dua kali.
 */
final class TimestampCorrectionRules
{
    public function assertNoClockInDateConflict(int $employeeId, int $excludedRecordId, CarbonInterface $requestedAt): void
    {
        $conflict = AttendanceRecord::query()
            ->where('employee_id', $employeeId)
            ->where('type', AttendanceType::ClockIn)
            ->where('id', '!=', $excludedRecordId)
            ->with('approvedCorrection')
            ->get()
            ->contains(fn (AttendanceRecord $other) => $other->effectiveAttendanceDate() === $requestedAt->toDateString());

        abort_if($conflict, 422, 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.');
    }

    public function assertNoOtherClockOut(AttendanceRecord $anchor, int $excludedRecordId): void
    {
        $otherOut = $anchor->sessionEvents()
            ->where('type', AttendanceType::ClockOut)
            ->where('id', '!=', $excludedRecordId)
            ->exists();

        abort_if($otherOut, 422, 'Sesi sudah memiliki event Clock Out lain.');
    }

    public function resolveSessionAnchor(int $employeeId, AttendanceRecord $record): AttendanceRecord
    {
        $anchorId = $record->session_anchor_id ?? ($record->type === AttendanceType::ClockIn ? $record->id : null);
        abort_if($anchorId === null, 422, 'Event belum memiliki relasi sesi yang dapat diverifikasi.');

        return AttendanceRecord::query()
            ->whereKey($anchorId)
            ->where('employee_id', $employeeId)
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->with('approvedCorrection')
            ->lockForUpdate()
            ->firstOrFail();
    }
}
