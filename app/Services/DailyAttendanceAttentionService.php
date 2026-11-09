<?php

namespace App\Services;

use App\Enums\AttendanceFindingStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceFinding;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DailyAttendanceAttentionService
{
    /**
     * Return unique employee IDs with at least one actionable activity on the report date.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<int>
     */
    public function employeeIdsForDate(Collection $employees, Carbon|string $date): array
    {
        /** @var Collection<int, int> $employeeIds */
        $employeeIds = $employees->pluck('id')->filter()->map(fn ($id): int => (int) $id)->unique()->values();

        if ($employeeIds->isEmpty()) {
            return [];
        }

        $reportDate = $date instanceof Carbon
            ? $date->copy()->setTimezone('Asia/Makassar')->toDateString()
            : Carbon::parse($date, 'Asia/Makassar')->toDateString();

        /** @var Collection<int, int> $actionableIds */
        $actionableIds = collect()
            ->concat(
                LeaveRequest::query()
                    ->whereIn('employee_id', $employeeIds)
                    ->where('status', LeaveRequestStatus::Pending)
                    ->whereDate('start_date', '<=', $reportDate)
                    ->whereDate('end_date', '>=', $reportDate)
                    ->pluck('employee_id'),
            )
            ->concat(
                OvertimeRequest::query()
                    ->whereIn('employee_id', $employeeIds)
                    ->whereDate('session_date', $reportDate)
                    ->where(
                        /** @param Builder<OvertimeRequest> $query */
                        function ($query): void {
                            $query->where('state', OvertimeState::NeedsReview)
                                ->orWhere(
                                    /** @param Builder<OvertimeRequest> $pending */
                                    function ($pending): void {
                                        $pending->where('approval_status', OvertimeApprovalStatus::Pending)
                                            ->where('state', '!=', OvertimeState::Cancelled);
                                    },
                                );
                        },
                    )
                    ->pluck('employee_id'),
            )
            ->concat(
                AttendanceCorrection::query()
                    ->whereIn('employee_id', $employeeIds)
                    ->where('status', 'pending')
                    ->whereDate('attendance_date', $reportDate)
                    ->pluck('employee_id'),
            )
            ->concat(
                AttendanceFinding::query()
                    ->whereIn('employee_id', $employeeIds)
                    ->whereIn('status', [AttendanceFindingStatus::Open, AttendanceFindingStatus::InReview])
                    ->whereDate('context_date', $reportDate)
                    ->pluck('employee_id'),
            )
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->flip();

        return $employeeIds
            ->filter(fn (int $id) => $actionableIds->has($id))
            ->values()
            ->all();
    }
}
