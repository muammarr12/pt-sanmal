<?php

namespace App\\Services;

use App\\Enums\\DailyAttendanceStatus;
use App\\Enums\\OvertimeApprovalStatus;
use App\\Enums\\OvertimeState;
use App\\Models\\Employee;
use App\\Models\\OvertimeRequest;
use App\\Actions\\RecordAttendance;
use Illuminate\\Support\\Carbon;

class AttendanceCalendarService
{
    public function __construct(
        private readonly DailyAttendanceStatusService $dailyAttendanceStatus,
    ) {}

    /**
     * Return the compact status keys used by the employee attendance calendar.
     *
     * Future dates without an approved schedule stay empty; approved leave and
     * scheduled overtime remain visible before the date occurs.
     *
     * @return array<string, string|null>
     */
    public function indicatorsForRange(Employee $employee, string $startDate, string $endDate): array
    {
        $statuses = $this->dailyAttendanceStatus->forEmployeesDateRange(
            collect([$employee]),
            $startDate,
            $endDate,
        );

        $today = now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString();
        $scheduledOvertimeDates = OvertimeRequest::query()
            ->where('employee_id', $employee->id)
            ->whereDate('session_date', '>=', $startDate)
            ->whereDate('session_date', '<=', $endDate)
            ->where('approval_status', OvertimeApprovalStatus::Approved)
            ->where('state', OvertimeState::Scheduled)
            ->pluck('session_date')
            ->map(fn ($date): string => \\Illuminate\\Support\\Carbon::parse($date)->toDateString())
            ->flip();

        return collect($statuses[$employee->id] ?? [])
            ->mapWithKeys(function (array $day, string $date) use ($today, $scheduledOvertimeDates): array {
                $status = $day['status'];

                if ($date > $today) {
                    $indicator = match ($status) {
                        DailyAttendanceStatus::Permission->value => 'permission',
                        DailyAttendanceStatus::Leave->value => 'leave',
                        DailyAttendanceStatus::Sick->value => 'sick',
                        DailyAttendanceStatus::NoRecord->value => $scheduledOvertimeDates->has($date) ? 'overtime' : null,
                        default => null,
                    };

                    return [$date => $indicator];
                }

                $indicator = match ($status) {
                    DailyAttendanceStatus::Present->value => 'present',
                    DailyAttendanceStatus::NeedsReview->value => 'review',
                    DailyAttendanceStatus::Permission->value => 'permission',
                    DailyAttendanceStatus::Leave->value => 'leave',
                    DailyAttendanceStatus::Sick->value => 'sick',
                    DailyAttendanceStatus::NoRecord->value => 'none',
                    default => null,
                };

                return [$date => $indicator];
            })
            ->all();
    }
}
