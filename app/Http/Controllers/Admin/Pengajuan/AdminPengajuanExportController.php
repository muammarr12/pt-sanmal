<?php

namespace App\Http\Controllers\Admin\Pengajuan;

use App\Enums\UserRole;
use App\Exports\AttendanceCorrectionExport;
use App\Exports\LeaveRequestReport;
use App\Exports\OvertimeRequestExport;
use App\Exports\PasswordResetRequestExport;
use App\Exports\ReportWorkbook;
use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use Illuminate\Database\Eloquent\Builder;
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
        $search = trim($request->string('search')->toString());
        $leaveTypeId = $request->filled('leave_type_id') ? $request->integer('leave_type_id') : null;

        $filename = 'pengajuan-'.$type.'-'.date('Ymd').'.xlsx';

        $workbook = match ($type) {
            'koreksi-absensi' => $this->exportKoreksiAbsensi($status, $from, $to, $search),
            'lembur' => $this->exportLembur($status, $from, $to, $search),
            'permohonan' => $this->exportPermohonan($status, $from, $to, $leaveTypeId, $search),
            'reset-password' => $this->exportResetPassword($request, $status, $from, $to, $search),
            default => abort(404),
        };

        return Excel::download($workbook, $filename);
    }

    private function exportKoreksiAbsensi(string $status, string $from, string $to, string $search): ReportWorkbook
    {
        $query = AttendanceCorrection::query()->with(['employee.user']);

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($from !== '') {
            $query->whereDate('attendance_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('attendance_date', '<=', $to);
        }

        $this->applyEmployeeSearch($query, $search);

        return AttendanceCorrectionExport::workbook($query->latest()->get());
    }

    private function exportLembur(string $status, string $from, string $to, string $search): ReportWorkbook
    {
        $query = OvertimeRequest::query()->with(['employee.user']);

        if ($status !== '') {
            $query->where('approval_status', $status);
        }
        if ($from !== '') {
            $query->whereDate('session_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('session_date', '<=', $to);
        }

        $this->applyEmployeeSearch($query, $search);

        return OvertimeRequestExport::workbook($query->latest()->get());
    }

    private function exportPermohonan(string $status, string $from, string $to, ?int $leaveTypeId, string $search): ReportWorkbook
    {
        $query = LeaveRequest::query()->with(['employee.user', 'leaveType']);

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($from !== '') {
            $query->whereDate('end_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('start_date', '<=', $to);
        }
        if ($leaveTypeId !== null && $leaveTypeId > 0) {
            $query->where('leave_type_id', $leaveTypeId);
        }

        $this->applyEmployeeSearch($query, $search);

        return LeaveRequestReport::workbook($query->latest()->get());
    }

    private function exportResetPassword(Request $request, string $status, string $from, string $to, string $search): ReportWorkbook
    {
        $actor = $request->user();

        $query = PasswordResetRequest::query()
            ->with(['user'])
            ->when($actor?->isAdmin(), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', UserRole::Employee->value)))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->when($from !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $to));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->whereHas('user', fn (Builder $u) => $u
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
            );
        }

        return PasswordResetRequestExport::workbook($query->latest()->get());
    }

    private function applyEmployeeSearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $like = '%'.$search.'%';
        $query->whereHas('employee', fn (Builder $e) => $e
            ->where('employee_number', 'like', $like)
            ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $like))
        );
    }
}
