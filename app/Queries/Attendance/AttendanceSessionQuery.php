<?php

namespace App\Queries\Attendance;

use App\Enums\AttendanceType;
use App\Enums\LocationType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;

class AttendanceSessionQuery
{
    /** Sesi kerja yang belum ditutup clock-out. Event mulai lembur tidak menutup sesi. */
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
            ->with(['location', 'project.client', 'approvedCorrection'])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();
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

    /** @return Builder<Project> */
    public function availableProjects(): Builder
    {
        return Project::query()
            ->active()
            ->whereHas('client')
            ->whereHas('location', fn (Builder $location) => $location
                ->where('type', LocationType::Site)
                ->where('is_active', true))
            ->with(['client', 'location'])
            ->orderBy('name');
    }

    /** @return Builder<Location> */
    public function officeLocations(): Builder
    {
        return Location::query()->where('type', LocationType::Office)->where('is_active', true)->orderBy('name');
    }
}
