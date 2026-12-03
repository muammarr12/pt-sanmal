<?php

namespace App\Http\Controllers;

use App\Enums\OvertimeApprovalStatus;
use App\Exports\EmployeeOvertimeExport;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ReportFileName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeOvertimeExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse|RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;

        abort_unless($user->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::enum(OvertimeApprovalStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $status = (string) ($validated['status'] ?? '');
        $from = (string) ($validated['from'] ?? '');
        $to = (string) ($validated['to'] ?? '');

        $query = $employee->overtimeRequests()
            ->with(['decidedBy', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->when($status !== '', fn ($q) => $q->where('approval_status', $status))
            ->when($from !== '', fn ($q) => $q->whereDate('scheduled_start_at', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('scheduled_start_at', '<=', $to))
            ->latest('scheduled_start_at');

        $rows = $query->get();

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($rows->count())) {
            return $emptyRedirect;
        }

        abort_if($rows->count() > 10000, 422, 'Ekspor melebihi 10.000 baris. Persempit rentang tanggal lalu coba lagi.');

        $period = $from === '' && $to === ''
            ? 'semua-periode'
            : ($from !== '' ? $from : 'awal').'-sampai-'.($to !== '' ? $to : 'akhir');

        $response = Excel::download(
            EmployeeOvertimeExport::workbook($rows),
            ReportFileName::employee('lembur', $employee->loadMissing('user'), $period),
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }
}
