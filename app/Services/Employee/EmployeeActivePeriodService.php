<?php

namespace App\Services\Employee;

use App\Exceptions\HistoricalEmployeeRosterDataGap;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;

class EmployeeActivePeriodService
{
    /**
     * Return employee IDs whose active period includes the selected report date.
     *
     * Account creation starts the first active period. Subsequent periods are
     * reconstructed from immutable is_active transitions recorded by UpdateEmployee.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<int>
     *
     * @throws HistoricalEmployeeRosterDataGap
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

        /** @var list<int> $userIds */
        $userIds = $employees->pluck('user_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();

        /** @var array<int, User> $usersById */
        $usersById = [];

        foreach (User::query()->whereIn('id', $userIds)->get() as $user) {
            $usersById[(int) $user->id] = $user;
        }

        /** @var array<int, list<AuditLog>> $logsByUser */
        $logsByUser = [];

        $logs = AuditLog::query()
            ->where('auditable_type', (new User)->getMorphClass())
            ->whereIn('auditable_id', $userIds)
            ->whereIn('action', ['employee.updated', 'admin.updated'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($logs as $log) {
            $logsByUser[(int) $log->auditable_id][] = $log;
        }

        /** @var list<int> $activeEmployeeIds */
        $activeEmployeeIds = [];
        /** @var list<int> $dataGapEmployeeIds */
        $dataGapEmployeeIds = [];

        foreach ($employees as $employee) {
            $employeeId = (int) $employee->id;
            $userId = (int) $employee->user_id;
            $user = $usersById[$userId] ?? null;
            $createdAt = $user?->created_at;

            if (! $user || ! ($createdAt instanceof DateTimeInterface)) {
                $dataGapEmployeeIds[] = $employeeId;

                continue;
            }

            $createdDate = Carbon::instance($createdAt)->setTimezone($timezone)->toDateString();
            $activeFrom = $createdDate;
            $state = true;
            $isActiveOnReportDate = false;

            $userKey = (int) $user->id;

            foreach ($logsByUser[$userKey] ?? [] as $log) {
                $oldValues = $log->old_values;
                $newValues = $log->new_values;

                if (! is_array($oldValues)
                    || ! is_array($newValues)
                    || ! array_key_exists('is_active', $oldValues)
                    || ! array_key_exists('is_active', $newValues)) {
                    continue;
                }

                $oldState = $this->normalizeBoolean($oldValues['is_active']);
                $newState = $this->normalizeBoolean($newValues['is_active']);

                if ($oldState === null || $newState === null) {
                    $dataGapEmployeeIds[] = $employee->id;

                    continue 2;
                }

                // Profile edits also create audit rows; only real state transitions
                // delimit an active period.
                if ($oldState === $newState) {
                    continue;
                }

                $logCreatedAt = $log->created_at;

                if ($oldState !== $state || ! ($logCreatedAt instanceof DateTimeInterface)) {
                    $dataGapEmployeeIds[] = $employee->id;

                    continue 2;
                }

                $transitionDate = Carbon::instance($logCreatedAt)->setTimezone($timezone)->toDateString();

                if ($transitionDate < $createdDate) {
                    $dataGapEmployeeIds[] = $employee->id;

                    continue 2;
                }

                if ($newState === false) {
                    if ($activeFrom === null) {
                        $dataGapEmployeeIds[] = $employee->id;

                        continue 2;
                    }

                    if ($reportDate >= $activeFrom && $reportDate <= $transitionDate) {
                        $isActiveOnReportDate = true;
                    }

                    $activeFrom = null;
                } else {
                    if ($activeFrom !== null) {
                        $dataGapEmployeeIds[] = $employee->id;

                        continue 2;
                    }

                    $activeFrom = $transitionDate;
                }

                $state = $newState;
            }

            if ($state !== $user->is_active) {
                $dataGapEmployeeIds[] = $employee->id;

                continue;
            }

            if ($state && $activeFrom !== null && $reportDate >= $activeFrom) {
                $isActiveOnReportDate = true;
            }

            if ($isActiveOnReportDate) {
                $activeEmployeeIds[] = $employeeId;
            }
        }

        if ($dataGapEmployeeIds !== []) {
            throw new HistoricalEmployeeRosterDataGap(array_values(array_unique($dataGapEmployeeIds)));
        }

        return $activeEmployeeIds;
    }

    private function normalizeBoolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === '1') {
            return true;
        }

        if ($value === 0 || $value === '0') {
            return false;
        }

        return null;
    }
}
