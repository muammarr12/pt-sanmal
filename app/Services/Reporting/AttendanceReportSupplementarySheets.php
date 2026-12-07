<?php

namespace App\Services\Reporting;

use App\Enums\LeaveRequestStatus;
use App\Exports\ReportDateCell;
use App\Exports\ReportSheet;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Support\Reporting\OvertimeActualColumns;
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
            new ReportSheet('IzinCuti', $this->leaveHeadings(), $this->leaveRows($employeeIds, $start, $end)),
        ];
    }

    /** @param list<int> $employeeIds
     * @return list<list<string|ReportDateCell>>
     */
    private function overtimeRows(array $employeeIds, Carbon $start, Carbon $end): array
    {
        return array_values(OvertimeRequest::query()
            ->with(['employee.user', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('session_date', '>=', $start->toDateString())
            ->whereDate('session_date', '<=', $end->toDateString())
            ->whereNotNull('finalized_at')
            ->whereNotNull('final_start_at')
            ->whereNotNull('final_end_at')
            ->whereColumn('final_end_at', '>', 'final_start_at')
            ->orderBy('employee_id')->orderBy('session_date')->get()
            ->map(function (OvertimeRequest $request): array {
                return [
                    (string) $request->employee_id,
                    $request->employee->employee_number ?? '-',
                    $request->employee->user->name ?? '-',
                    new ReportDateCell($request->session_date),
                    $request->final_start_at->copy()->setTimezone($request->timezone)->format('H:i:s'),
                    $request->final_end_at->copy()->setTimezone($request->timezone)->format('H:i:s'),
                    (string) $request->final_start_at->diffInMinutes($request->final_end_at, true).' menit',
                    $request->state->label(), $request->approval_status->label(), $request->reason ?? '-',
                    ...OvertimeActualColumns::cells($request),
                ];
            })->values()->all());
    }

    /** @param list<int> $employeeIds
     * @return list<list<string|ReportDateCell>>
     */
    private function leaveRows(array $employeeIds, Carbon $start, Carbon $end): array
    {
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
                    (string) $request->employee_id,
                    $request->employee->employee_number ?? '-',
                    $request->employee->user->name ?? '-',
                    $request->leaveType->name ?? '-',
                    new ReportDateCell($request->start_date), new ReportDateCell($request->end_date),
                    (string) ((int) $request->start_date->diffInDays($request->end_date) + 1).' hari',
                    $request->status->label(), $request->reason ?? '-',
                ];
            })->values()->all());
    }

    /** @return list<string> */
    private function overtimeHeadings(): array
    {
        return ['ID Pegawai', 'Nomor Pegawai', 'Nama Pegawai', 'Tanggal Sesi', 'Mulai Lembur (WITA)', 'Selesai Lembur (WITA)', 'Durasi', 'Status Operasional', 'Status Persetujuan', 'Alasan', 'Sumber Finalisasi', 'Mulai Aktual (WITA)', 'Selesai Aktual (WITA)', 'Dikoreksi (Ya/Tidak)'];
    }

    /** @return list<string> */
    private function leaveHeadings(): array
    {
        return ['ID Pegawai', 'Nomor Pegawai', 'Nama Pegawai', 'Jenis Izin', 'Tanggal Mulai', 'Tanggal Selesai', 'Durasi', 'Status', 'Alasan'];
    }
}
