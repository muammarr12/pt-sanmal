<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceCorrectionExport;
use App\Exports\LeaveRequestReport;
use App\Exports\OvertimeRequestExport;
use App\Exports\PasswordResetRequestExport;
use App\Exports\ReportWorkbook;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Centralized export controller for admin.pengajuan page.
 * Exports data per tab type as Excel file.
 */
class AdminPengajuanExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $type = $request->string('type')->toString();
        $status = $request->string('status')->toString();
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $leaveTypeId = $request->integer('leave_type_id');

        $filename = 'pengajuan-'.$type.'-'.date('Ymd').'.xlsx';

        $workbook = match ($type) {
            'koreksi-absensi' => $this->exportKoreksiAbsensi($status),
            'lembur' => $this->exportLembur($status, $from, $to),
            'permohonan' => $this->exportPermohonan($status, $from, $to, $leaveTypeId),
            'reset-password' => $this->exportResetPassword(),
            default => abort(404),
        };

        return Excel::download($workbook, $filename);
    }

    private function exportKoreksiAbsensi(?string $status): ReportWorkbook
    {
        $query = AttendanceCorrection::query();
        if ($status !== '') {
            $query->where('status', $status);
        }

        return AttendanceCorrectionExport::workbook($query->get());
    }

    private function exportLembur(?string $status, ?string $from, ?string $to): ReportWorkbook
    {
        $query = OvertimeRequest::query();
        if ($status !== '') {
            $query->where('approval_status', $status);
        }
        if ($from !== '') {
            $query->whereDate('start_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('end_date', '<=', $to);
        }

        return OvertimeRequestExport::workbook($query->get());
    }

    private function exportPermohonan(?string $status, ?string $from, ?string $to, ?int $leaveTypeId): ReportWorkbook
    {
        $query = LeaveRequest::query();
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($from !== '') {
            $query->whereDate('end_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('start_date', '<=', $to);
        }
        if ($leaveTypeId !== null) {
            $query->where('leave_type_id', $leaveTypeId);
        }

        return LeaveRequestReport::workbook($query->get());
    }

    private function exportResetPassword(): ReportWorkbook
    {
        $query = PasswordResetRequest::query();

        return PasswordResetRequestExport::workbook($query->get());
    }
}
