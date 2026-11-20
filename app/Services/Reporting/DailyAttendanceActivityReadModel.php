<?php

namespace App\Services\Reporting;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceFindingStatus;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceFinding;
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
     * status batch. The remaining domains are loaded in four bounded queries.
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
     *     actionable_count: int,
     *     needs_attention: bool
     * }>
     */
    public function forEmployeesDate(
        Collection $employees,
        Carbon|string $date,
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

        $reportDate = $date instanceof Carbon
            ? $date->copy()->setTimezone(self::timezone())->toDateString()
            : Carbon::parse($date, self::timezone())->toDateString();

        /** @var array<int, list<array{
         *     kind: string,
         *     label: string,
         *     occurred_at: CarbonInterface,
         *     status: string,
         *     description: ?string,
         *     source_type: class-string,
         *     source_id: int,
         *     action_url: ?string,
         *     is_actionable: bool
         * }>> $itemsByEmployee */
        $itemsByEmployee = [];

        foreach ($employeeIds as $employeeId) {
            $itemsByEmployee[$employeeId] = [];
        }

        // Attendance records and daily status corrections are already fetched
        // by DailyAttendanceStatusService in a bounded batch. If a caller supplies
        // records without the correction relation loaded, load it for the whole
        // event collection once rather than triggering lazy loads per record.
        $attendanceEvents = new EloquentCollection;

        foreach ($employees as $employee) {
            $daily = $dailyStatuses[(int) $employee->id][$reportDate] ?? [];

            foreach (($daily['events'] ?? collect()) as $event) {
                if ($event instanceof AttendanceRecord) {
                    $attendanceEvents->push($event);
                }
            }
        }

        $attendanceEvents->loadMissing('approvedCorrection');

        foreach ($employees as $employee) {
            $employeeId = (int) $employee->id;
            $daily = $dailyStatuses[$employeeId][$reportDate] ?? [];

            foreach (($daily['events'] ?? collect()) as $event) {
                if (($event instanceof AttendanceRecord) === false) {
                    continue;
                }

                $occurredAt = $event->effectiveRecordedAt();

                if (($occurredAt instanceof CarbonInterface) === false) {
                    continue;
                }

                $itemsByEmployee[$employeeId][] = $this->item(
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

                $itemsByEmployee[$employeeId][] = $this->item(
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

        $leaveRequests = LeaveRequest::query()
            ->with('leaveType')
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('start_date', '<=', $reportDate)
            ->whereDate('end_date', '>=', $reportDate)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($leaveRequests as $request) {
            if (($request->created_at instanceof CarbonInterface) === false) {
                continue;
            }

            $statusValue = (string) $request->getRawOriginal('status');
            $status = LeaveRequestStatus::tryFrom($statusValue);
            $itemsByEmployee[(int) $request->employee_id][] = $this->item(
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

        $overtimeRequests = OvertimeRequest::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('session_date', $reportDate)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($overtimeRequests as $request) {
            if (! ($request->created_at instanceof CarbonInterface)) {
                continue;
            }

            $state = $request->state;
            $approvalStatus = $request->approval_status;
            $isActionable = $state === OvertimeState::NeedsReview
                || ($approvalStatus === OvertimeApprovalStatus::Pending && $state !== OvertimeState::Cancelled);

            $itemsByEmployee[(int) $request->employee_id][] = $this->item(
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
            ->whereDate('attendance_date', $reportDate)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($attendanceCorrections as $correction) {
            if (($correction->created_at instanceof CarbonInterface) === false) {
                continue;
            }

            $status = $correction->status instanceof AttendanceCorrectionStatus
                ? $correction->status->value
                : (string) $correction->status;
            $itemsByEmployee[(int) $correction->employee_id][] = $this->item(
                kind: 'attendance_correction',
                label: 'Permintaan koreksi absensi',
                occurredAt: $correction->created_at,
                status: $correction->status instanceof AttendanceCorrectionStatus
                    ? $correction->status->label()
                    : $this->correctionStatusLabel($status),
                description: $correction->reason,
                sourceType: AttendanceCorrection::class,
                sourceId: (int) $correction->id,
                actionUrl: route('admin.koreksi-absensi.show', $correction),
                isActionable: $status === AttendanceCorrectionStatus::Pending->value,
            );
        }

        $findings = AttendanceFinding::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('context_date', $reportDate)
            ->orderBy('first_detected_at')
            ->orderBy('id')
            ->get();

        foreach ($findings as $finding) {
            $occurredAt = $finding->first_detected_at ?? $finding->created_at;

            if (! ($occurredAt instanceof CarbonInterface)) {
                continue;
            }

            $status = $finding->status;

            $itemsByEmployee[(int) $finding->employee_id][] = $this->item(
                kind: 'attendance_finding',
                label: 'Temuan absensi',
                occurredAt: $occurredAt,
                status: $status->label(),
                description: $finding->closure_reason ?? $finding->rule_key,
                sourceType: AttendanceFinding::class,
                sourceId: (int) $finding->id,
                actionUrl: null,
                isActionable: in_array($status, [AttendanceFindingStatus::Open, AttendanceFindingStatus::InReview], true),
            );
        }

        $result = [];

        foreach ($itemsByEmployee as $employeeId => $items) {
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

            $result[$employeeId] = [
                'items' => $items,
                'activity_count' => $activityCount,
                'actionable_count' => $actionableCount,
                'needs_attention' => $actionableCount > 0,
            ];
        }

        return $result;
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

    private function correctionStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu peninjauan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default => $status,
        };
    }
}
