<?php

namespace App\Services\Reporting;

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Exceptions\HistoricalEmployeeRosterDataGap;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Services\Employee\EmployeeActivePeriodService;
use Carbon\Carbon;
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
     *     rows: Collection<int, array{employee: Employee, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int, needs_attention: bool}, needs_attention: bool, attention_count: int}>,
     *     metrics: array{total: int, present: int, needs_attention: int, no_record: int}
     * }
     */
    public function build(
        Carbon|string $date,
        ?string $search = null,
        ?string $status = null,
        string $activity = 'all',
    ): array {
        if ($status !== null && DailyAttendanceStatus::tryFrom($status) === null) {
            throw new InvalidArgumentException('Filter status kehadiran tidak valid.');
        }

        if (! in_array($activity, ['all', 'needs_attention'], true)) {
            throw new InvalidArgumentException('Filter aktivitas harian tidak valid.');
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
                            $userQuery->where('name', 'like', '%'.$term.'%');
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
            config('sanmal.reporting_timezone'),
        );

        $activitiesByEmployee = $this->dailyAttendanceActivityReadModel->forEmployeesDate(
            $employees,
            $reportDate,
            $dailyStatuses,
        );

        /** @var Collection<int, array{employee: Employee, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int, needs_attention: bool}, needs_attention: bool}> $rows */
        $rows = $employees
            ->map(function (Employee $employee) use ($dailyStatuses, $activitiesByEmployee, $reportDate) {
                $daily = $dailyStatuses[$employee->id][$reportDate]
                    ?? throw new LogicException('Status harian pegawai tidak tersedia untuk tanggal laporan.');

                $activity = $activitiesByEmployee[$employee->id] ?? [
                    'items' => [],
                    'activity_count' => 0,
                    'actionable_count' => 0,
                    'needs_attention' => false,
                ];

                $durationMinutes = $this->validatedDurationMinutes($daily['events']);

                $daily['duration_minutes'] = $durationMinutes;
                $daily['duration_label'] = $durationMinutes === null
                    ? null
                    : $this->formatDuration($durationMinutes);

                $attentionCount = (int) $activity['actionable_count'] + (($daily['needs_review'] ?? false) ? 1 : 0);

                return [
                    'employee' => $employee,
                    'daily' => $daily,
                    'activity' => $activity,
                    'needs_attention' => $attentionCount > 0,
                    'attention_count' => $attentionCount,
                ];
            })
            ->filter(function (array $row) use ($status, $activity): bool {
                if ($status !== null && $row['daily']['status'] !== $status) {
                    return false;
                }

                return $activity !== 'needs_attention' || $row['needs_attention'];
            })
            ->values();

        $metrics = [
            'total' => $rows->count(),
            'present' => $rows->where('daily.status', DailyAttendanceStatus::Present->value)->count(),
            'needs_attention' => $rows->where('needs_attention', true)->count(),
            'no_record' => $rows->where('daily.status', DailyAttendanceStatus::NoRecord->value)->count(),
        ];

        return [
            'rows' => $rows,
            'metrics' => $metrics,
        ];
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

            return $candidates
                ->reject(fn (Employee $employee) => in_array($employee->id, $e->employeeIds, true))
                ->pluck('id')
                ->all();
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
