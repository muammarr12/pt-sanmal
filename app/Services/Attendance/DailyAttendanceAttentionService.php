<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceCorrectionStatus;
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
        /** @var list<int> $employeeIds */
        $employeeIds = $employees->pluck('id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();

        if ($employeeIds === []) {
            return [];
        }

        $reportDate = $date instanceof Carbon
            ? $date->copy()->setTimezone(config('sanmal.reporting_timezone'))->toDateString()
            : Carbon::parse($date, config('sanmal.reporting_timezone'))->toDateString();

        $actionableEmployeeIds = array_merge(
            LeaveRequest::query()
                ->whereIn('employee_id', $employeeIds)
                ->where('status', LeaveRequestStatus::Pending)
                ->whereDate('start_date', '<=', $reportDate)
                ->whereDate('end_date', '>=', $reportDate)
                ->pluck('employee_id')
                ->all(),
            OvertimeRequest::query()
                ->whereIn('employee_id', $employeeIds)
                ->whereDate('session_date', $reportDate)
                ->where('state', OvertimeState::NeedsReview)
                ->pluck('employee_id')
                ->all(),
            OvertimeRequest::query()
                ->whereIn('employee_id', $employeeIds)
                ->whereDate('session_date', $reportDate)
                ->where('approval_status', OvertimeApprovalStatus::Pending)
                ->where('state', '!=', OvertimeState::Cancelled)
                ->pluck('employee_id')
                ->all(),
            AttendanceCorrection::query()
                ->whereIn('employee_id', $employeeIds)
                ->where('status', AttendanceCorrectionStatus::Pending)
                ->whereDate('attendance_date', $reportDate)
                ->pluck('employee_id')
                ->all(),
            AttendanceFinding::query()
                ->whereIn('employee_id', $employeeIds)
                ->whereIn('status', [AttendanceFindingStatus::Open, AttendanceFindingStatus::InReview])
                ->whereDate('context_date', $reportDate)
                ->pluck('employee_id')
                ->all(),
        );

        $actionableIdSet = array_fill_keys(
            array_unique(array_map(fn ($id): int => (int) $id, $actionableEmployeeIds)),
            true,
        );

        return array_values(array_filter(
            $employeeIds,
            fn (int $id): bool => isset($actionableIdSet[$id]),
        ));
    }
}
