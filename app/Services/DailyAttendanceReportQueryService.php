<?php

namespace App\Services;

use App\Enums\DailyAttendanceStatus;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use LogicException;

class DailyAttendanceReportQueryService
{
    public function __construct(
        private readonly EmployeeActivePeriodService $employeeActivePeriodService,
        private readonly DailyAttendanceStatusService $dailyAttendanceStatusService,
        private readonly DailyAttendanceAttentionService $dailyAttendanceAttentionService,
    ) {}

    /**
     * Build the complete filtered employee set and KPI values before pagination.
     *
     * @return array{
     *     rows: Collection<int, array{employee: Employee, daily: array<string, mixed>, needs_attention: bool}>,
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
            ? $date->copy()->setTimezone('Asia/Makassar')->toDateString()
            : Carbon::parse($date, 'Asia/Makassar')->toDateString();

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

        $activeEmployeeIds = $this->employeeActivePeriodService
            ->activeEmployeeIdsForDate($candidates, $reportDate);

        $activeIdSet = array_fill_keys($activeEmployeeIds, true);

        $employees = $candidates
            ->filter(fn (Employee $employee) => isset($activeIdSet[$employee->id]))
            ->values();

        $dailyStatuses = $this->dailyAttendanceStatusService->forEmployeesDateRange(
            $employees,
            $reportDate,
            $reportDate,
            'Asia/Makassar',
        );

        $attentionEmployeeIds = $this->dailyAttendanceAttentionService
            ->employeeIdsForDate($employees, $reportDate);
        $attentionIdSet = array_fill_keys($attentionEmployeeIds, true);

        /** @var Collection<int, array{employee: Employee, daily: array<string, mixed>, needs_attention: bool}> $rows */
        $rows = $employees
            ->map(function (Employee $employee) use ($dailyStatuses, $attentionIdSet, $reportDate) {
                $daily = $dailyStatuses[$employee->id][$reportDate]
                    ?? throw new LogicException('Status harian pegawai tidak tersedia untuk tanggal laporan.');

                return [
                    'employee' => $employee,
                    'daily' => $daily,
                    'needs_attention' => isset($attentionIdSet[$employee->id]),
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
}
