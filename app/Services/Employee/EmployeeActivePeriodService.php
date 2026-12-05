<?php

namespace App\Services\Employee;

use App\Models\Employee;
use App\Models\EmploymentPeriod;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class EmployeeActivePeriodService
{
    /**
     * Return employee IDs whose active employment period includes the selected report date.
     *
     * Periods are stored explicitly in the employment_periods table when an account
     * is activated or deactivated. This avoids fragile reconstruction from audit logs.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<int>
     */
    public function activeEmployeeIdsForDate(
        Collection $employees,
        Carbon|string $date,
        ?string $timezone = null,
    ): array {
        return $this->activeEmployeeIdsForDateRange($employees, $date, $date, $timezone);
    }

    /**
     * Return employee IDs whose active employment period overlaps the given inclusive date range.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<int>
     */
    public function activeEmployeeIdsForDateRange(
        Collection $employees,
        Carbon|string $startDate,
        Carbon|string $endDate,
        ?string $timezone = null,
    ): array {
        $timezone ??= (string) config('sanmal.reporting_timezone');

        if ($employees->isEmpty()) {
            return [];
        }

        $rangeStart = $startDate instanceof Carbon
            ? $startDate->copy()->setTimezone($timezone)->toDateString()
            : Carbon::parse($startDate, $timezone)->toDateString();

        $rangeEnd = $endDate instanceof Carbon
            ? $endDate->copy()->setTimezone($timezone)->toDateString()
            : Carbon::parse($endDate, $timezone)->toDateString();

        $employeeIds = $employees->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        $allPeriods = EmploymentPeriod::query()
            ->whereIn('employee_id', $employeeIds)
            ->get();

        $employeesWithAnyPeriod = $allPeriods
            ->pluck('employee_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        $activeIds = [];
        foreach ($allPeriods as $period) {
            $startedAt = $period->started_at?->toDateString();
            $endedAt = $period->ended_at?->toDateString();

            if ($startedAt === null || $startedAt > $rangeEnd) {
                continue;
            }

            if ($endedAt !== null && $endedAt < $rangeStart) {
                continue;
            }

            $activeIds[] = (int) $period->employee_id;
        }

        // Log only employees with zero employment period records as a roster data gap.
        $employeesWithoutPeriod = array_values(array_diff($employeeIds, $employeesWithAnyPeriod));
        if (! empty($employeesWithoutPeriod)) {
            Log::warning('Employee roster data gap: employees have no employment period on report date', [
                'employee_ids' => $employeesWithoutPeriod,
                'report_date' => $rangeStart === $rangeEnd ? $rangeStart : $rangeStart.'..'.$rangeEnd,
            ]);
        }

        return array_values(array_unique($activeIds));
    }
}
