<?php

namespace App\Queries\Attendance;

use App\Enums\AttendanceType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;

class AttendanceSessionQuery
{
    /**
     * Sesi kerja yang belum ditutup clock-out. Event mulai lembur tidak menutup sesi.
     *
     * @return Builder<AttendanceRecord>
     */
    private function activeSessions(Employee $employee): Builder
    {
        return AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->whereDoesntHave('sessionEvents', fn (Builder $query) => $query
                ->where('type', AttendanceType::ClockOut));
    }

    /** Sesi kerja terakhir yang masih aktif. */
    public function openSession(Employee $employee): ?AttendanceRecord
    {
        return $this->activeSessions($employee)
            ->with(['approvedCorrection'])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();
    }

    /** Return the session start event with the latest approved effective timestamp. */
    public function latestStartEvent(AttendanceRecord $session): AttendanceRecord
    {
        return $session->sessionEvents()
            ->with('approvedCorrection')
            ->whereIn('type', [AttendanceType::ClockIn->value, AttendanceType::OvertimeStart->value])
            ->get()
            ->sort(function (AttendanceRecord $left, AttendanceRecord $right): int {
                $timeOrder = $left->effectiveRecordedAt() <=> $right->effectiveRecordedAt();

                return $timeOrder !== 0 ? $timeOrder : $left->id <=> $right->id;
            })
            ->last() ?? $session;
    }

    /** Whether the employee has an active session on the given local attendance date. */
    public function hasActiveSession(Employee $employee, string $date): bool
    {
        return $this->activeSessions($employee)
            ->where(function (Builder $query) use ($date): void {
                $query->where(function (Builder $original) use ($date): void {
                    $original->whereDate('attendance_date', $date)
                        ->whereDoesntHave('approvedCorrection');
                })->orWhereHas('approvedCorrection', fn (Builder $correction) => $correction
                    ->whereDate('attendance_date', $date));
            })
            ->exists();
    }

    /** Whether this employee already started a session on the given local attendance date. */
    public function hasClockInOnDate(Employee $employee, string $date): bool
    {
        return AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->where('type', AttendanceType::ClockIn)
            ->where(function (Builder $query) use ($date): void {
                $query->where(function (Builder $original) use ($date): void {
                    $original->whereDate('attendance_date', $date)
                        ->whereDoesntHave('approvedCorrection');
                })->orWhereHas('approvedCorrection', fn (Builder $correction) => $correction
                    ->whereDate('attendance_date', $date));
            })
            ->exists();
    }
}
