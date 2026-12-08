<?php

namespace App\Filters\Attendance;

use App\Data\Attendance\AttendanceFilterData;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Support\Attendance\AttendanceDateFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class AttendanceRecordFilter
{
    public function __construct(private AttendanceFilterData $filters) {}

    /**
     * Apply the shared Admin Attendance event filters to an Eloquent query.
     *
     * Sorting, eager loading, pagination, and authorization remain the caller's responsibility.
     *
     * @param  Builder<AttendanceRecord>  $query
     * @return Builder<AttendanceRecord>
     */
    public function apply(Builder $query, ?string $reportingTimezone = null): Builder
    {
        if ($reportingTimezone !== null) {
            AttendanceDateFilter::applyInTimezone(
                $query,
                $this->filters->from,
                $this->filters->to,
                $reportingTimezone,
            );
        } else {
            AttendanceDateFilter::apply(
                $query,
                $this->filters->from,
                $this->filters->to,
            );
        }

        if ($this->filters->employeeId !== null) {
            $query->where('attendance_records.employee_id', $this->filters->employeeId);
        }

        if ($this->filters->attendanceType !== null) {
            $query->where('attendance_records.type', $this->filters->attendanceType);
        }

        if ($this->filters->workType !== null) {
            $query->where('attendance_records.work_type', $this->filters->workType);
        }

        if ($this->filters->search !== null) {
            $term = $this->filters->search;

            $query->where(function (Builder $nested) use ($term): void {
                $nested->whereHas('employee.user', fn (Builder $user) => $user->where('name', 'like', '%'.$term.'%'))
                    ->orWhereHas('employee', fn (Builder $employee) => $employee->where('employee_number', 'like', '%'.$term.'%'))
                    ->orWhere('attendance_records.notes', 'like', '%'.$term.'%');
            });
        }

        return $query;
    }

    /**
     * Determine whether a daily recap matches the selected filters without trimming its event set.
     *
     * @param  Collection<int, AttendanceRecord>  $events
     */
    public function matchesDay(Employee $employee, Collection $events): bool
    {
        if ($this->filters->employeeId !== null && $employee->id !== $this->filters->employeeId) {
            return false;
        }

        if ($this->hasEventConstraints()) {
            return $events->contains(fn (AttendanceRecord $event): bool => $this->matchesEvent($event, $employee));
        }

        if ($this->filters->search !== null && ! $this->matchesEmployeeSearch($employee)) {
            return $events->contains(fn (AttendanceRecord $event): bool => $this->containsText($event->notes, $this->filters->search));
        }

        return true;
    }

    /**
     * Keep supplementary sheets scoped to the employee/search cohort and date range,
     * while leaving event-specific filters to the attendance sheets.
     *
     * @param  Collection<int, AttendanceRecord>  $events
     */
    public function matchesSupplementaryScope(Employee $employee, Collection $events): bool
    {
        if ($this->filters->employeeId !== null && $employee->id !== $this->filters->employeeId) {
            return false;
        }

        if ($this->filters->search === null || $this->matchesEmployeeSearch($employee)) {
            return true;
        }

        return $events->contains(fn (AttendanceRecord $event): bool => $this->containsText($event->notes, $this->filters->search));
    }

    private function hasEventConstraints(): bool
    {
        return $this->filters->attendanceType !== null
            || $this->filters->workType !== null;
    }

    private function matchesEvent(AttendanceRecord $event, Employee $employee): bool
    {
        if ($this->filters->attendanceType !== null && $event->type->value !== $this->filters->attendanceType) {
            return false;
        }

        if ($this->filters->workType !== null && $event->effectiveWorkType()->value !== $this->filters->workType) {
            return false;
        }

        if ($this->filters->search !== null
            && ! $this->matchesEmployeeSearch($employee)
            && ! $this->containsText($event->notes, $this->filters->search)) {
            return false;
        }

        return true;
    }

    private function matchesEmployeeSearch(Employee $employee): bool
    {
        if ($this->filters->search === null) {
            return true;
        }

        return $this->containsText($employee->user->name, $this->filters->search)
            || $this->containsText($employee->employee_number, $this->filters->search);
    }

    private function containsText(?string $value, string $needle): bool
    {
        return $value !== null && mb_stripos($value, $needle) !== false;
    }
}
