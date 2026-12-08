<?php

namespace App\Services\Reporting;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class DailyAttendanceActivityReadModel
{
    private static function timezone(): string
    {
        return (string) config('sanmal.reporting_timezone');
    }

    /**
     * Compose the daily activity timeline for a complete employee collection.
     *
     * Attendance records and daily status corrections are reused from the daily
     * status batch. The remaining domains are loaded in three bounded queries.
     * No query is executed while iterating employees or timeline items.
     *
     * @param  Collection<int, Employee>  $employees
     * @param  array<int, array<string, array{events?: Collection<int, AttendanceRecord>, correction?: ?DailyStatusCorrection}>>  $dailyStatuses
     * @return array<int, array{
     *     items: list<array{
     *         kind: string,
     *         label: string,
     *         occurred_at: CarbonInterface,
     *         status: string,
     *         description: ?string,
     *         source_type: class-string,
     *         source_id: int,
     *         action_url: ?string,
     *         is_actionable: bool
     *     }>,
     *     activity_count: int,
     *     actionable_count: int
     * }>
     */
    public function forEmployeesDate(
        Collection $employees,
        Carbon|string $date,
        array $dailyStatuses,
    ): array {
        $reportDate = $this->normalizeDate($date);
        $byRange = $this->forEmployeesDateRange($employees, $reportDate, $reportDate, $dailyStatuses);

        $result = [];

        foreach ($byRange as $employeeId => $dates) {
            $result[$employeeId] = $dates[$reportDate] ?? [
                'items' => [],
                'activity_count' => 0,
                'actionable_count' => 0,
            ];
        }

        return $result;
    }

    /**
     * Compose the daily activity timelines for an employee collection across an inclusive date range
     * in bounded constant queries.
     *
     * @param  Collection<int, Employee>  $employees
     * @param  array<int, array<string, array{events?: Collection<int, AttendanceRecord>, correction?: ?DailyStatusCorrection}>>  $dailyStatuses
     * @return array<int, array<string, array{
     *     items: list<array{
     *         kind: string,
     *         label: string,
     *         occurred_at: CarbonInterface,
     *         status: string,
     *         description: ?string,
     *         source_type: class-string,
     *         source_id: int,
     *         action_url: ?string,
     *         is_actionable: bool
     *     }>,
     *     activity_count: int,
     *     actionable_count: int
     * }>>
     */
    public function forEmployeesDateRange(
        Collection $employees,
        Carbon|string $startDate,
        Carbon|string $endDate,
        array $dailyStatuses,
    ): array {
        $employeeIds = $employees
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($employeeIds === []) {
            return [];
        }

        $start = $this->normalizeDate($startDate);
        $end = $this->normalizeDate($endDate);

        if ($start > $end) {
            return [];
        }

        $dates = [];
        $cursor = Carbon::parse($start, self::timezone());
        $endCarbon = Carbon::parse($end, self::timezone());

        while ($cursor->lte($endCarbon)) {
            $dates[] = $cursor->toDateString();
            $cursor->addDay();
        }

        /** @var array<int, array<string, list<array{
         *     kind: string,
         *     label: string,
         *     occurred_at: CarbonInterface,
         *     status: string,
         *     description: ?string,
         *     source_type: class-string,
         *     source_id: int,
         *     action_url: ?string,
         *     is_actionable: bool
         * }>>> $itemsByEmployeeDate */
        $itemsByEmployeeDate = [];

        foreach ($employeeIds as $employeeId) {
            foreach ($dates as $dayStr) {
                $itemsByEmployeeDate[$employeeId][$dayStr] = [];
            }
        }

        // Attendance records and daily status corrections are already fetched
        // by DailyAttendanceStatusService in a bounded batch. If a caller supplies
        // records without the correction relation loaded, load it for the whole
        // event collection once rather than triggering lazy loads per record.
        $attendanceEvents = new EloquentCollection;

        foreach ($employees as $employee) {
            $employeeId = (int) $employee->id;

            foreach ($dates as $dayStr) {
                $daily = $dailyStatuses[$employeeId][$dayStr] ?? [];

                foreach (($daily['events'] ?? collect()) as $event) {
                    if ($event instanceof AttendanceRecord) {
                        $attendanceEvents->push($event);
                    }
                }
            }
        }

        $attendanceEvents->loadMissing('approvedCorrection');

        foreach ($employees as $employee) {
            $employeeId = (int) $employee->id;

            foreach ($dates as $dayStr) {
                $daily = $dailyStatuses[$employeeId][$dayStr] ?? [];

                foreach (($daily['events'] ?? collect()) as $event) {
                    if (($event instanceof AttendanceRecord) === false) {
                        continue;
                    }

                    $occurredAt = $event->effectiveRecordedAt();

                    if (($occurredAt instanceof CarbonInterface) === false) {
                        continue;
                    }

                    $itemsByEmployeeDate[$employeeId][$dayStr][] = $this->item(
                        kind: 'attendance',
                        label: $event->type->label(),
                        occurredAt: $occurredAt,
                        status: $event->type->value,
                        description: $event->notes,
                        sourceType: AttendanceRecord::class,
                        sourceId: (int) $event->id,
                        actionUrl: filled($event->selfie_path)
                            ? route('admin.attendance.selfie', $event)
                            : null,
                    );
                }

                $dailyCorrection = $daily['correction'] ?? null;

                if ($dailyCorrection instanceof DailyStatusCorrection && $dailyCorrection->created_at instanceof CarbonInterface) {
                    $statusValue = (string) $dailyCorrection->getRawOriginal('status');
                    $status = DailyAttendanceStatus::tryFrom($statusValue)?->label() ?? $statusValue;

                    $itemsByEmployeeDate[$employeeId][$dayStr][] = $this->item(
                        kind: 'daily_status_correction',
                        label: 'Koreksi status harian',
                        occurredAt: $dailyCorrection->created_at,
                        status: $status,
                        description: $dailyCorrection->reason,
                        sourceType: DailyStatusCorrection::class,
                        sourceId: (int) $dailyCorrection->id,
                        actionUrl: null,
                    );
                }
            }
        }

        $leaveRequests = LeaveRequest::query()
            ->with('leaveType')
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($leaveRequests as $request) {
            if (($request->created_at instanceof CarbonInterface) === false) {
                continue;
            }

            $employeeId = (int) $request->employee_id;
            $leaveStart = $request->start_date->toDateString();
            $leaveEnd = $request->end_date->toDateString();
            $statusValue = (string) $request->getRawOriginal('status');
            $status = LeaveRequestStatus::tryFrom($statusValue);

            foreach ($dates as $dayStr) {
                if ($leaveStart <= $dayStr && $leaveEnd >= $dayStr) {
                    $itemsByEmployeeDate[$employeeId][$dayStr][] = $this->item(
                        kind: 'leave_request',
                        label: $request->leaveType->name,
                        occurredAt: $request->created_at,
                        status: $status?->label() ?? $statusValue,
                        description: $request->reason,
                        sourceType: LeaveRequest::class,
                        sourceId: (int) $request->id,
                        actionUrl: route('admin.permohonan.show', $request),
                        isActionable: $status === LeaveRequestStatus::Pending,
                    );
                }
            }
        }

        $overtimeRequests = OvertimeRequest::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('session_date', '>=', $start)
            ->whereDate('session_date', '<=', $end)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($overtimeRequests as $request) {
            if (! ($request->created_at instanceof CarbonInterface)) {
                continue;
            }

            $dayStr = $request->session_date?->toDateString();
            $employeeId = (int) $request->employee_id;

            if ($dayStr === null || ! isset($itemsByEmployeeDate[$employeeId][$dayStr])) {
                continue;
            }

            $state = $request->state;
            $approvalStatus = $request->approval_status;
            $isActionable = $state === OvertimeState::NeedsReview
                || ($approvalStatus === OvertimeApprovalStatus::Pending && $state !== OvertimeState::Cancelled);

            $itemsByEmployeeDate[$employeeId][$dayStr][] = $this->item(
                kind: 'overtime',
                label: 'Permohonan lembur',
                occurredAt: $request->created_at,
                status: $approvalStatus->label().' · '.$state->label(),
                description: $request->reason,
                sourceType: OvertimeRequest::class,
                sourceId: (int) $request->id,
                actionUrl: route('admin.lembur.show', $request),
                isActionable: $isActionable,
            );
        }

        $attendanceCorrections = AttendanceCorrection::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('status', AttendanceCorrectionStatus::Approved)
            ->whereDate('attendance_date', '>=', $start)
            ->whereDate('attendance_date', '<=', $end)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($attendanceCorrections as $correction) {
            if (($correction->created_at instanceof CarbonInterface) === false) {
                continue;
            }

            $dayStr = $correction->attendance_date?->toDateString();
            $employeeId = (int) $correction->employee_id;

            if ($dayStr === null || ! isset($itemsByEmployeeDate[$employeeId][$dayStr])) {
                continue;
            }

            $itemsByEmployeeDate[$employeeId][$dayStr][] = $this->item(
                kind: 'attendance_correction',
                label: 'Koreksi waktu absensi',
                occurredAt: $correction->created_at,
                status: AttendanceCorrectionStatus::Approved->label(),
                description: $correction->reason,
                sourceType: AttendanceCorrection::class,
                sourceId: (int) $correction->id,
                actionUrl: null,
                isActionable: false,
            );
        }

        $result = [];

        foreach ($itemsByEmployeeDate as $employeeId => $dayMap) {
            foreach ($dayMap as $dayStr => $items) {
                usort($items, function (array $left, array $right): int {
                    $timeOrder = $left['occurred_at']->getTimestamp() <=> $right['occurred_at']->getTimestamp();

                    if ($timeOrder !== 0) {
                        return $timeOrder;
                    }

                    $sourceOrder = $left['source_type'] <=> $right['source_type'];

                    return $sourceOrder !== 0
                        ? $sourceOrder
                        : $left['source_id'] <=> $right['source_id'];
                });

                $actionableCount = count(array_filter(
                    $items,
                    fn (array $item): bool => $item['is_actionable'],
                ));
                $activityCount = count(array_filter(
                    $items,
                    fn (array $item): bool => $item['kind'] !== 'attendance',
                ));

                $result[$employeeId][$dayStr] = [
                    'items' => $items,
                    'activity_count' => $activityCount,
                    'actionable_count' => $actionableCount,
                ];
            }
        }

        return $result;
    }

    private function normalizeDate(Carbon|string $date): string
    {
        return $date instanceof Carbon
            ? $date->copy()->setTimezone(self::timezone())->toDateString()
            : Carbon::parse($date, self::timezone())->toDateString();
    }

    /**
     * @param  class-string  $sourceType
     * @return array{
     *     kind: string,
     *     label: string,
     *     occurred_at: CarbonInterface,
     *     status: string,
     *     description: ?string,
     *     source_type: class-string,
     *     source_id: int,
     *     action_url: ?string,
     *     is_actionable: bool
     * }
     */
    private function item(
        string $kind,
        string $label,
        CarbonInterface $occurredAt,
        string $status,
        ?string $description,
        string $sourceType,
        int $sourceId,
        ?string $actionUrl,
        bool $isActionable = false,
    ): array {
        return [
            'kind' => $kind,
            'label' => $label,
            'occurred_at' => $occurredAt->copy()->setTimezone(self::timezone()),
            'status' => $status,
            'description' => $description,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'action_url' => $actionUrl,
            'is_actionable' => $isActionable,
        ];
    }
}
