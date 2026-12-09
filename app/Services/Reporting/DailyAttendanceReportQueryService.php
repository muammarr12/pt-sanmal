<?php

namespace App\Services\Reporting;

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Exceptions\HistoricalEmployeeRosterDataGap;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Services\Employee\EmployeeActivePeriodService;
use App\Support\SqlLike;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use LogicException;

class DailyAttendanceReportQueryService
{
    public function __construct(
        private readonly EmployeeActivePeriodService $employeeActivePeriodService,
        private readonly DailyAttendanceStatusService $dailyAttendanceStatusService,
        private readonly DailyAttendanceActivityReadModel $dailyAttendanceActivityReadModel,
    ) {}

    /**
     * Build the complete filtered employee set and KPI values before pagination.
     *
     * @return array{
     *     rows: Collection<int, array{employee: Employee, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}}>,
     *     metrics: array{total: int, present: int, needs_review: int, no_record: int}
     * }
     */
    public function build(
        Carbon|string $date,
        ?string $search = null,
        ?string $status = null,
    ): array {
        if ($status !== null && DailyAttendanceStatus::tryFrom($status) === null) {
            throw new InvalidArgumentException('Filter status kehadiran tidak valid.');
        }

        $reportDate = $date instanceof Carbon
            ? $date->copy()->setTimezone(config('sanmal.reporting_timezone'))->toDateString()
            : Carbon::parse($date, config('sanmal.reporting_timezone'))->toDateString();

        $term = trim((string) $search);

        /** @var Collection<int, Employee> $candidates */
        $candidates = Employee::query()
            ->with('user')
            ->when(
                $term !== '',
                /** @param Builder<Employee> $query */
                function ($query) use ($term): void {
                    $query->whereHas(
                        'user',
                        /** @param Builder<User> $userQuery */
                        function ($userQuery) use ($term): void {
                            $userQuery->where('name', 'like', SqlLike::contains($term));
                        },
                    );
                },
            )
            ->orderBy('id')
            ->get();

        $activeEmployeeIds = $this->resolveActiveEmployeeIds($candidates, $reportDate);

        $activeIdSet = array_fill_keys($activeEmployeeIds, true);

        $employees = $candidates
            ->filter(fn (Employee $employee) => isset($activeIdSet[$employee->id]))
            ->values();

        $dailyStatuses = $this->dailyAttendanceStatusService->forEmployeesDateRange(
            $employees,
            $reportDate,
            $reportDate,
            null,
        );

        $activitiesByEmployee = $this->dailyAttendanceActivityReadModel->forEmployeesDate(
            $employees,
            $reportDate,
            $dailyStatuses,
        );

        /** @var Collection<int, array{employee: Employee, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}}> $rows */
        $rows = $employees
            ->map(function (Employee $employee) use ($dailyStatuses, $activitiesByEmployee, $reportDate) {
                $daily = $dailyStatuses[$employee->id][$reportDate]
                    ?? throw new LogicException('Status harian pegawai tidak tersedia untuk tanggal laporan.');

                $activity = $activitiesByEmployee[$employee->id] ?? [
                    'items' => [],
                    'activity_count' => 0,
                    'actionable_count' => 0,
                ];

                return [
                    'employee' => $employee,
                    'daily' => $this->enrichDaily($daily),
                    'activity' => $activity,
                ];
            })
            ->filter(function (array $row) use ($status): bool {
                return $status === null || $row['daily']['status'] === $status;
            })
            ->values();

        $metrics = [
            'total' => $rows->count(),
            'present' => $rows->where('daily.status', DailyAttendanceStatus::Present->value)->count(),
            'needs_review' => $rows->where('daily.status', DailyAttendanceStatus::NeedsReview->value)->count(),
            'no_record' => $rows->where('daily.status', DailyAttendanceStatus::NoRecord->value)->count(),
        ];

        return [
            'rows' => $rows,
            'metrics' => $metrics,
        ];
    }

    /**
     * Build the full-month daily audit rows (descending by date) and unfiltered KPI summary for one employee.
     *
     * @return array{
     *     rows: Collection<int, array{date: string, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}}>,
     *     summary: array{present_days: int, work_minutes: int, work_label: string, overtime_minutes: int, overtime_label: string, needs_review_days: int, non_present_days: int}
     * }
     */
    public function buildMonthlyForEmployee(Employee $employee, string $month, ?string $filter = null): array
    {
        $normalizedFilter = ($filter === null || $filter === '') ? 'all' : $filter;

        if (! in_array($normalizedFilter, ['all', 'needs_review', 'has_activity'], true)) {
            throw new InvalidArgumentException('Filter rekap bulanan tidak valid.');
        }

        [$rangeStart, $rangeEnd] = $this->resolveMonthDateRange($month);

        if ($rangeStart !== null && $employee->joined_at !== null) {
            $joinedDate = $employee->joined_at->toDateString();

            if ($joinedDate > $rangeStart) {
                $rangeStart = $joinedDate;
            }
        }

        if ($rangeStart === null || $rangeEnd === null || $rangeStart > $rangeEnd) {
            return [
                'rows' => collect(),
                'summary' => [
                    'present_days' => 0,
                    'work_minutes' => 0,
                    'work_label' => $this->formatDuration(0),
                    'overtime_minutes' => 0,
                    'overtime_label' => $this->formatDuration(0),
                    'needs_review_days' => 0,
                    'non_present_days' => 0,
                ],
            ];
        }

        $employees = collect([$employee]);
        $dailyStatuses = $this->dailyAttendanceStatusService->forEmployeesDateRange(
            $employees,
            $rangeStart,
            $rangeEnd,
            null,
        );
        $activitiesByDate = $this->dailyAttendanceActivityReadModel->forEmployeesDateRange(
            $employees,
            $rangeStart,
            $rangeEnd,
            $dailyStatuses,
        )[$employee->id] ?? [];

        $nonPresentStatuses = [
            DailyAttendanceStatus::Sick->value,
            DailyAttendanceStatus::Permission->value,
            DailyAttendanceStatus::Leave->value,
            DailyAttendanceStatus::Absent->value,
        ];

        $presentDays = 0;
        $workMinutes = 0;
        $overtimeMinutes = 0;
        $needsReviewDays = 0;
        $nonPresentDays = 0;

        $allRows = [];
        $timezone = (string) config('sanmal.reporting_timezone');
        $cursor = Carbon::parse($rangeEnd, $timezone)->startOfDay();
        $startCarbon = Carbon::parse($rangeStart, $timezone)->startOfDay();

        while ($cursor->gte($startCarbon)) {
            $dayStr = $cursor->toDateString();
            $daily = $dailyStatuses[$employee->id][$dayStr]
                ?? throw new LogicException('Status harian pegawai tidak tersedia untuk tanggal laporan.');
            $enrichedDaily = $this->enrichDaily($daily);
            $activity = $activitiesByDate[$dayStr] ?? [
                'items' => [],
                'activity_count' => 0,
                'actionable_count' => 0,
            ];

            $status = $enrichedDaily['status'];

            if ($status === DailyAttendanceStatus::Present->value) {
                $presentDays++;
            } elseif ($status === DailyAttendanceStatus::NeedsReview->value) {
                $needsReviewDays++;
            } elseif (in_array($status, $nonPresentStatuses, true)) {
                $nonPresentDays++;
            }

            if (is_int($enrichedDaily['duration_minutes']) && $enrichedDaily['duration_minutes'] > 0) {
                $workMinutes += $enrichedDaily['duration_minutes'];
            }

            $overtimeMinutes += (int) $enrichedDaily['overtime_minutes'];

            $allRows[] = $this->formatMonthlyRow($dayStr, $enrichedDaily, $activity);

            $cursor->subDay();
        }

        $filteredRows = collect($allRows)
            ->filter(function (array $row) use ($normalizedFilter): bool {
                return match ($normalizedFilter) {
                    'needs_review' => $row['daily']['status'] === DailyAttendanceStatus::NeedsReview->value,
                    'has_activity' => $row['daily']['status'] !== DailyAttendanceStatus::NoRecord->value
                        || $row['activity']['items'] !== [],
                    default => true,
                };
            })
            ->values();

        return [
            'rows' => $filteredRows,
            'summary' => [
                'present_days' => $presentDays,
                'work_minutes' => $workMinutes,
                'work_label' => $this->formatDuration($workMinutes),
                'overtime_minutes' => $overtimeMinutes,
                'overtime_label' => $this->formatDuration($overtimeMinutes),
                'needs_review_days' => $needsReviewDays,
                'non_present_days' => $nonPresentDays,
            ],
        ];
    }

    /**
     * Collect all NeedsReview items across active employees for the given month (capped at today).
     *
     * @return Collection<int, array{employee: Employee, date: string, reason: ?string}>
     */
    public function monthlyNeedsReviewQueue(string $month): Collection
    {
        [$rangeStart, $rangeEnd] = $this->resolveMonthDateRange($month);

        if ($rangeStart === null || $rangeEnd === null || $rangeStart > $rangeEnd) {
            return collect();
        }

        $activeEmployeeIds = $this->activeEmployeeIdsForRange($rangeStart, $rangeEnd);

        if ($activeEmployeeIds === []) {
            return collect();
        }

        /** @var Collection<int, Employee> $employees */
        $employees = Employee::query()
            ->with('user')
            ->whereIn('id', $activeEmployeeIds)
            ->orderBy('id')
            ->get();

        if ($employees->isEmpty()) {
            return collect();
        }

        $dailyStatuses = $this->dailyAttendanceStatusService->forEmployeesDateRange(
            $employees,
            $rangeStart,
            $rangeEnd,
            null,
        );

        $queue = [];

        foreach ($employees as $employee) {
            $joinedDate = $employee->joined_at?->toDateString();

            foreach (($dailyStatuses[$employee->id] ?? []) as $dateStr => $daily) {
                if ($joinedDate !== null && $dateStr < $joinedDate) {
                    continue;
                }

                if ($daily['status'] !== DailyAttendanceStatus::NeedsReview->value) {
                    continue;
                }

                $queue[] = [
                    'employee' => $employee,
                    'date' => $dateStr,
                    'reason' => $daily['reason'],
                ];
            }
        }

        usort($queue, function (array $left, array $right): int {
            $dateOrder = $right['date'] <=> $left['date'];

            return $dateOrder !== 0
                ? $dateOrder
                : $left['employee']->id <=> $right['employee']->id;
        });

        return collect($queue);
    }

    /**
     * Return employee IDs whose active employment period overlaps the given inclusive range.
     *
     * @return list<int>
     */
    public function activeEmployeeIdsForRange(Carbon|string $start, Carbon|string $end): array
    {
        $candidates = Employee::query()->orderBy('id')->get();

        return $this->employeeActivePeriodService->activeEmployeeIdsForDateRange($candidates, $start, $end);
    }

    /**
     * Resolve active employee IDs, gracefully handling roster data gaps.
     *
     * When EmployeeActivePeriodService throws HistoricalEmployeeRosterDataGap
     * (e.g. an employee has null joined_at or inconsistent audit trail),
     * logs a warning with the affected employee IDs and excludes only those
     * employees from the active list so the report still renders for the rest.
     *
     * @param  Collection<int, Employee>  $candidates
     * @return list<int>
     */
    private function resolveActiveEmployeeIds(Collection $candidates, Carbon|string $reportDate): array
    {
        try {
            return $this->employeeActivePeriodService->activeEmployeeIdsForDate($candidates, $reportDate);
        } catch (HistoricalEmployeeRosterDataGap $e) {
            Log::warning('HistoricalEmployeeRosterDataGap during roster resolution; excluding affected employees from active list.', [
                'employee_ids' => $e->employeeIds,
                'report_date' => $reportDate,
            ]);

            return array_values($candidates
                ->reject(fn (Employee $employee): bool => in_array($employee->id, $e->employeeIds, true))
                ->map(fn (Employee $employee): int => $employee->id)
                ->all());
        }
    }

    /**
     * Sum only complete, unambiguous sessions. Incomplete, duplicated, or reversed
     * clock pairs must not manufacture a positive duration.
     *
     * @param  Collection<int, AttendanceRecord>  $events
     */
    private function validatedDurationMinutes(Collection $events): ?int
    {
        $totalMinutes = 0;
        $hasValidSession = false;

        $sessions = $events->groupBy(
            fn (AttendanceRecord $event): int => (int) ($event->session_anchor_id ?? $event->id),
        );

        foreach ($sessions as $sessionEvents) {
            $clockIns = $sessionEvents->filter(
                fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockIn,
            );
            $clockOuts = $sessionEvents->filter(
                fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockOut,
            );

            if ($clockIns->count() !== 1 || $clockOuts->count() !== 1) {
                continue;
            }

            $clockInAt = $clockIns->first()->effectiveRecordedAt();
            $clockOutAt = $clockOuts->first()->effectiveRecordedAt();

            if ($clockInAt === null || $clockOutAt === null) {
                continue;
            }

            $minutes = $clockInAt->diffInMinutes($clockOutAt, false);

            if ($minutes <= 0) {
                continue;
            }

            $totalMinutes += (int) $minutes;
            $hasValidSession = true;
        }

        return $hasValidSession ? $totalMinutes : null;
    }

    /**
     * @param  array<string, mixed>  $daily
     * @param  array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}  $activity
     * @return array{date: string, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}}
     */
    private function formatMonthlyRow(string $date, array $daily, array $activity): array
    {
        return [
            'date' => $date,
            'daily' => $daily,
            'activity' => $activity,
        ];
    }

    /**
     * @param  array<string, mixed>  $daily
     * @return array<string, mixed>
     */
    private function enrichDaily(array $daily): array
    {
        $durationMinutes = $this->validatedDurationMinutes($daily['events']);
        $overtimeMinutes = $this->finalizedOvertimeMinutes($daily['overtimeRequests'] ?? collect());

        $daily['duration_minutes'] = $durationMinutes;
        $daily['duration_label'] = $durationMinutes === null
            ? null
            : $this->formatDuration($durationMinutes);
        $daily['overtime_minutes'] = $overtimeMinutes;
        $daily['overtime_label'] = $overtimeMinutes > 0
            ? $this->formatDuration($overtimeMinutes)
            : null;

        return $daily;
    }

    /**
     * Sum finalized payroll overtime minutes using UTC differences, matching AttendanceReportBuilder::finalOvertimeMinutes().
     *
     * @param  Collection<int, OvertimeRequest>  $overtimeRequests
     */
    private function finalizedOvertimeMinutes(Collection $overtimeRequests): int
    {
        return (int) $overtimeRequests->sum(function (OvertimeRequest $overtime): int {
            if (
                $overtime->approval_status === OvertimeApprovalStatus::Rejected
                || $overtime->state === OvertimeState::Cancelled
                || $overtime->finalized_at === null
                || ! $overtime->final_start_at instanceof CarbonInterface
                || ! $overtime->final_end_at instanceof CarbonInterface
                || ! $overtime->final_end_at->gt($overtime->final_start_at)
            ) {
                return 0;
            }

            return (int) $overtime->final_start_at->diffInMinutes($overtime->final_end_at, false);
        });
    }

    /**
     * Resolve inclusive [start, end] Y-m-d bounds for a Y-m month string, capped at today.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveMonthDateRange(string $month): array
    {
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            throw new InvalidArgumentException('Format bulan tidak valid.');
        }

        $timezone = (string) config('sanmal.reporting_timezone');
        $parsed = Carbon::createFromFormat('!Y-m', $month, $timezone);

        if (! $parsed instanceof Carbon || $parsed->format('Y-m') !== $month) {
            throw new InvalidArgumentException('Format bulan tidak valid.');
        }

        $today = Carbon::now($timezone)->startOfDay();
        $monthStart = $parsed->copy()->startOfMonth()->startOfDay();
        $monthEnd = $parsed->copy()->endOfMonth()->startOfDay();
        $effectiveEnd = $monthEnd->gt($today) ? $today->copy() : $monthEnd;

        if ($monthStart->gt($effectiveEnd)) {
            return [null, null];
        }

        return [$monthStart->toDateString(), $effectiveEnd->toDateString()];
    }

    private function formatDuration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return match (true) {
            $hours > 0 && $remainingMinutes > 0 => $hours.'j '.$remainingMinutes.'m',
            $hours > 0 => $hours.'j',
            default => $remainingMinutes.'m',
        };
    }
}
