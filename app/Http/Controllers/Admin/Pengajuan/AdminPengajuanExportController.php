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
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ReportFileName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Centralized export controller for admin.pengajuan page.
 * Exports data per tab type as Excel file.
 */
class AdminPengajuanExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['koreksi-absensi', 'lembur', 'permohonan', 'reset-password'])],
            'status' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
            'leave_type_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $type = (string) $validated['type'];
        $status = (string) ($validated['status'] ?? '');
        $from = (string) ($validated['from'] ?? '');
        $to = (string) ($validated['to'] ?? '');
        $search = trim((string) ($validated['search'] ?? ''));
        $leaveTypeId = isset($validated['leave_type_id']) ? (int) $validated['leave_type_id'] : null;

        $period = ($from === '' && $to === '')
            ? 'semua-periode'
            : ($from !== '' ? $from : 'awal').'-sampai-'.($to !== '' ? $to : 'akhir');
        $filename = ReportFileName::admin('pengajuan-'.$type, $period);

        [$workbook, $rowCount] = match ($type) {
            'koreksi-absensi' => $this->exportKoreksiAbsensi($status, $from, $to, $search),
            'lembur' => $this->exportLembur($status, $from, $to, $search),
            'permohonan' => $this->exportPermohonan($status, $from, $to, $leaveTypeId, $search),
            'reset-password' => $this->exportResetPassword($request, $status, $from, $to, $search),
        };

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($rowCount)) {
            return $emptyRedirect;
        }

        $response = Excel::download($workbook, $filename);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    /** @return array{0: ReportWorkbook, 1: int} */
    private function exportKoreksiAbsensi(string $status, string $from, string $to, string $search): array
    {
        $query = AttendanceCorrection::query()->with(['employee.user', 'reviewedBy', 'attendanceRecord']);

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
        $rows = $query->latest()->get();

        return [AttendanceCorrectionExport::workbook($rows), $rows->count()];
    }

    /** @return array{0: ReportWorkbook, 1: int} */
    private function exportLembur(string $status, string $from, string $to, string $search): array
    {
        $query = OvertimeRequest::query()->with(['employee.user', 'decidedBy', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection']);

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
        $rows = $query->latest()->get();

        return [OvertimeRequestExport::workbook($rows), $rows->count()];
    }

    /** @return array{0: ReportWorkbook, 1: int} */
    private function exportPermohonan(string $status, string $from, string $to, ?int $leaveTypeId, string $search): array
    {
        $query = LeaveRequest::query()->with(['employee.user', 'leaveType', 'decidedBy']);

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
        $rows = $query->latest()->get();

        return [LeaveRequestReport::adminWorkbook($rows), $rows->count()];
    }

    /** @return array{0: ReportWorkbook, 1: int} */
    private function exportResetPassword(Request $request, string $status, string $from, string $to, string $search): array
    {
        $actor = $request->user();

        $query = PasswordResetRequest::query()
            ->with(['user', 'reviewer'])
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

        $rows = $query->latest()->get();

        return [PasswordResetRequestExport::workbook($rows), $rows->count()];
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
