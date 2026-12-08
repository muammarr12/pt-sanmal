<?php

namespace App\Services\Reporting;

use App\Enums\AppTimezone;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Exports\ReportDateCell;
use App\Exports\ReportSheet;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;

final class AttendanceReportSupplementarySheets
{
    /** @param list<int> $employeeIds
     * @return array{0: ReportSheet, 1: ReportSheet}
     */
    public function build(array $employeeIds, Carbon $start, Carbon $end): array
    {
        return [
            new ReportSheet('Lembur', $this->overtimeHeadings(), $this->overtimeRows($employeeIds, $start, $end)),
            new ReportSheet('Izin', $this->leaveHeadings(), $this->leaveRows($employeeIds, $start, $end)),
        ];
    }

    /** @param list<int> $employeeIds
     * @return list<list<string|ReportDateCell>>
     */
    private function overtimeRows(array $employeeIds, Carbon $start, Carbon $end): array
    {
        if ($employeeIds === []) {
            return [];
        }

        $defaultTimezone = (string) config('sanmal.reporting_timezone');

        $rows = [];
        $requests = OvertimeRequest::query()
            ->with(['employee.user', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('session_date', '>=', $start->toDateString())
            ->whereDate('session_date', '<=', $end->toDateString())
            ->where('approval_status', '!=', OvertimeApprovalStatus::Rejected)
            ->where('state', '!=', OvertimeState::Cancelled)
            ->whereNotNull('finalized_at')
            ->whereNotNull('final_start_at')
            ->whereNotNull('final_end_at')
            ->whereColumn('final_end_at', '>', 'final_start_at')
            ->orderBy('employee_id')->orderBy('session_date')->get();

        foreach ($requests as $request) {
            if ($request->final_start_at === null || $request->final_end_at === null) {
                continue;
            }

            $timezone = filled($request->startRecord?->approvedCorrection?->timezone)
                ? (string) $request->startRecord->approvedCorrection->timezone
                : (filled($request->timezone)
                    ? (string) $request->timezone
                    : ($request->startRecord?->effectiveTimezone() ?? $defaultTimezone));

            $durationMinutes = (int) $request->final_start_at->diffInMinutes($request->final_end_at, true);

            $rows[] = [
                ReportCell::text($request->employee->employee_number),
                ReportCell::text($request->employee->user->name),
                ReportCell::optionalDate($request->session_date ?? $request->final_start_at->copy()->setTimezone($timezone)),
                AppTimezone::abbreviationFor($timezone),
                $request->final_start_at->copy()->setTimezone($timezone)->format('H:i:s'),
                $request->final_end_at->copy()->setTimezone($timezone)->format('H:i:s'),
                ReportCell::duration($durationMinutes),
                ReportCell::text($request->approval_status->label()),
                ReportCell::text($request->reason),
            ];
        }

        return $rows;
    }

    /** @param list<int> $employeeIds
     * @return list<list<string|ReportDateCell>>
     */
    private function leaveRows(array $employeeIds, Carbon $start, Carbon $end): array
    {
        if ($employeeIds === []) {
            return [];
        }

        return array_values(LeaveRequest::query()->with(['employee.user', 'leaveType'])
            ->whereIn('employee_id', $employeeIds)
            ->where('status', LeaveRequestStatus::Approved)
            ->where(fn ($query) => $query->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
                ->orWhereBetween('end_date', [$start->toDateString(), $end->toDateString()])
                ->orWhere(fn ($overlap) => $overlap->whereDate('start_date', '<=', $start->toDateString())
                    ->whereDate('end_date', '>=', $end->toDateString())))
            ->orderBy('employee_id')->orderBy('start_date')->get()
            ->map(function (LeaveRequest $request): array {
                return [
                    ReportCell::text($request->employee?->employee_number),
                    ReportCell::text($request->employee?->user->name ?? 'Pegawai #'.$request->employee_id),
                    ReportCell::text($request->leaveType?->name),
                    new ReportDateCell($request->start_date),
                    new ReportDateCell($request->end_date),
                    (string) ((int) $request->start_date->diffInDays($request->end_date) + 1).' hari',
                    ReportCell::text($request->reason),
                ];
            })->values()->all());
    }

    /** @return list<string> */
    private function overtimeHeadings(): array
    {
        return [
            'Nomor Pegawai',
            'Nama Pegawai',
            'Tanggal',
            'Zona Waktu',
            'Mulai Lembur',
            'Selesai Lembur',
            'Durasi Lembur',
            'Status Persetujuan',
            'Alasan',
        ];
    }

    /** @return list<string> */
    private function leaveHeadings(): array
    {
        return [
            'Nomor Pegawai',
            'Nama Pegawai',
            'Jenis',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Durasi',
            'Alasan',
        ];
    }
}
