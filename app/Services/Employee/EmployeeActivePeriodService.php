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
        $timezone ??= (string) config('sanmal.reporting_timezone');

        if ($employees->isEmpty()) {
            return [];
        }

        $reportDate = $date instanceof Carbon
            ? $date->copy()->setTimezone($timezone)->toDateString()
            : Carbon::parse($date, $timezone)->toDateString();

        $employeeIds = $employees->pluck('id')->values()->all();

        $allPeriods = EmploymentPeriod::query()
            ->whereIn('employee_id', $employeeIds)
            ->get();

        $activeIds = [];
        $periodEmployeeIds = [];
        foreach ($allPeriods as $period) {
            $startedAt = $period->started_at?->toDateString();
            $endedAt = $period->ended_at?->toDateString();

            if ($startedAt === null || $startedAt > $reportDate) {
                continue;
            }

            if ($endedAt !== null && $endedAt < $reportDate) {
                continue;
            }

            $activeIds[] = (int) $period->employee_id;
            $periodEmployeeIds[] = (int) $period->employee_id;
        }

        // Log employees without any employment period as a roster data gap,
        // so they are excluded from the report instead of silently included.
        $employeesWithoutPeriod = array_values(array_diff($employeeIds, $periodEmployeeIds));
        if (! empty($employeesWithoutPeriod)) {
            Log::warning('Employee roster data gap: employees have no employment period on report date', [
                'employee_ids' => $employeesWithoutPeriod,
                'report_date' => $reportDate,
            ]);
        }

        return array_unique($activeIds);
    }
}
