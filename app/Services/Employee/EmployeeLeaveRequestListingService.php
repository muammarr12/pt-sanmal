<?php

namespace App\Services\Employee;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeState;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use Illuminate\Support\Collection;

class EmployeeLeaveRequestListingService
{
    private ?int $cachedEmployeeId = null;

    private ?string $cachedFilterSignature = null;

    private ?Collection $cachedRows = null;

    public function filteredRows(Employee $employee, array $filters): Collection
    {
        $filterSignature = hash('sha256', serialize($filters));

        if ($this->cachedRows !== null
            && $this->cachedEmployeeId === $employee->id
            && $this->cachedFilterSignature === $filterSignature) {
            return $this->cachedRows;
        }

        $rows = collect();

        $employee->leaveRequests()
            ->with(['leaveType', 'decidedBy'])
            ->get()
            ->each(function (LeaveRequest $item) use ($rows): void {
                $rows->push((object) [
                    'source' => 'leave',
                    'source_id' => $item->id,
                    'reference' => 'IZ-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT),
                    'type' => $this->resolveLeaveCategory($item->leaveType),
                    'type_label' => $item->leaveType?->name ?? 'Jenis tidak tersedia',
                    'submitted_at' => $item->created_at,
                    'period_start' => $item->start_date?->toDateString(),
                    'period_end' => $item->end_date?->toDateString(),
                    'summary' => $item->reason,
                    'meta_label' => null,
                    'status' => $item->status->value,
                    'status_label' => $item->status->label(),
                    'operational_status' => null,
                    'reviewer' => $item->decidedBy?->name,
                    'decided_at' => $item->decided_at,
                    'decision_note' => $item->decision_note,
                    'attachment_url' => filled($item->attachment_path) ? route('permohonan.attachment', $item) : null,
                    'attachment_name' => filled($item->attachment_path) ? basename($item->attachment_path) : null,
                    'cancelable' => $item->isPending(),
                    'cancel_route' => route('permohonan.cancel', $item),
                ]);
            });

        $employee->overtimeRequests()
            ->with(['decidedBy'])
            ->get()
            ->each(function (OvertimeRequest $item) use ($rows): void {
                $start = $item->scheduledStartLocal();
                $rows->push((object) [
                    'source' => 'overtime',
                    'source_id' => $item->id,
                    'reference' => 'LM-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT),
                    'type' => 'lembur',
                    'type_label' => 'Lembur',
                    'submitted_at' => $item->created_at,
                    'period_start' => $start->toDateString(),
                    'period_end' => $start->toDateString(),
                    'summary' => $item->reason,
                    'meta_label' => $start->format('H:i').($item->scheduledEndLocal() ? '–'.$item->scheduledEndLocal()->format('H:i') : ''),
                    'status' => $item->approval_status->value,
                    'status_label' => $item->approval_status->label(),
                    'operational_status' => $item->state->label(),
                    'reviewer' => $item->decidedBy?->name,
                    'decided_at' => $item->decided_at,
                    'decision_note' => $item->decision_note,
                    'attachment_url' => null,
                    'attachment_name' => null,
                    'cancelable' => in_array($item->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
                        && $item->start_record_id === null,
                    'cancel_route' => route('lembur.cancel', $item),
                ]);
            });

        $employee->attendanceCorrections()
            ->with(['reviewedBy'])
            ->get()
            ->each(function (AttendanceCorrection $item) use ($rows): void {
                $status = $item->status instanceof AttendanceCorrectionStatus ? $item->status->value : (string) $item->status;
                $statusLabel = $item->status instanceof AttendanceCorrectionStatus ? $item->status->label() : ucfirst(str_replace('_', ' ', $status));
                $typeLabel = $item->requested_type instanceof AttendanceType
                    ? $item->requested_type->label()
                    : strtoupper(str_replace('_', ' ', (string) $item->requested_type));
                $requestedTime = $item->requested_recorded_at?->format('d/m/Y H:i');

                $rows->push((object) [
                    'source' => 'correction',
                    'source_id' => $item->id,
                    'reference' => 'KA-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT),
                    'type' => 'koreksi_absensi',
                    'type_label' => 'Koreksi Absensi',
                    'submitted_at' => $item->created_at,
                    'period_start' => $item->attendance_date?->toDateString(),
                    'period_end' => $item->attendance_date?->toDateString(),
                    'summary' => $item->reason,
                    'meta_label' => trim($typeLabel.($requestedTime ? ' ('.$requestedTime.')' : '')),
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'operational_status' => null,
                    'reviewer' => $item->reviewedBy?->name,
                    'decided_at' => $item->reviewed_at,
                    'decision_note' => $item->review_note,
                    'attachment_url' => null,
                    'attachment_name' => null,
                    'cancelable' => $item->status === AttendanceCorrectionStatus::Pending,
                    'cancel_route' => route('koreksi-absensi.cancel', $item),
                ]);
            });

        $filteredRows = $rows
            ->filter(function (object $row) use ($filters): bool {
                if ($filters['type'] !== '' && $row->type !== $filters['type']) {
                    return false;
                }

                if ($filters['status'] !== '' && $row->status !== $filters['status']) {
                    return false;
                }

                if ($filters['from'] !== '' && ($row->period_end === null || $row->period_end < $filters['from'])) {
                    return false;
                }

                if ($filters['to'] !== '' && ($row->period_start === null || $row->period_start > $filters['to'])) {
                    return false;
                }

                if ($filters['q'] !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $row->reference, $row->type_label, $row->summary, $row->status_label,
                    ]));
                    if (str_contains($haystack, mb_strtolower($filters['q'])) === false) {
                        return false;
                    }
                }

                return true;
            })
            ->sortByDesc(fn (object $row) => $row->submitted_at?->getTimestamp() ?? 0)
            ->values();

        $this->cachedEmployeeId = $employee->id;
        $this->cachedFilterSignature = $filterSignature;
        $this->cachedRows = $filteredRows;

        return $filteredRows;
    }

    public function sortedRows(Collection $rows, string $sort, string $direction): Collection
    {
        $sortColumns = [
            'reference' => 'reference',
            'type' => 'type_label',
            'period' => 'period_start',
            'status' => 'status_label',
            'submitted' => 'submitted_at',
        ];

        $sortColumn = $sortColumns[$sort] ?? 'submitted_at';
        $sortValue = fn (object $row) => $sortColumn === 'submitted_at'
            ? ($row->submitted_at?->getTimestamp() ?? 0)
            : (string) (data_get($row, $sortColumn) ?? '');

        return ($direction === 'asc'
            ? $rows->sortBy($sortValue, SORT_NATURAL | SORT_FLAG_CASE)
            : $rows->sortByDesc($sortValue, SORT_NATURAL | SORT_FLAG_CASE))
            ->values();
    }

    /** @return array{total: int, pending: int, approved: int, rejected: int} */
    public function statusCounts(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'pending' => $rows->where('status', LeaveRequestStatus::Pending->value)->count(),
            'approved' => $rows->where('status', LeaveRequestStatus::Approved->value)->count(),
            'rejected' => $rows->where('status', LeaveRequestStatus::Rejected->value)->count(),
        ];
    }

    private function resolveLeaveCategory(?LeaveType $leaveType): string
    {
        if (! $leaveType) {
            return 'izin';
        }

        $code = mb_strtolower((string) $leaveType->code);
        $name = mb_strtolower((string) $leaveType->name);

        if (str_contains($code, 'cuti') || str_starts_with($code, 'ct') || str_contains($name, 'cuti')) {
            return 'cuti';
        }

        if (str_contains($code, 'sakit') || str_starts_with($code, 'sak') || str_contains($name, 'sakit')) {
            return 'sakit';
        }

        return 'izin';
    }
}
