<?php

namespace App\Http\Controllers;

use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Exports\LeaveRequestReport;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\Employee\EmployeeLeaveRequestListingService;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ExportRangeOptions;
use App\Support\Reporting\ReportFileName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestController extends Controller
{
    private const TYPES = ['izin', 'sakit', 'cuti', 'lembur'];

    public function index(Request $request, EmployeeLeaveRequestListingService $listing): View
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $filters = $this->validatedFilters($request, useCurrentMonthDefault: true);
        $employee->leaveRequests()->whereIn('status', [LeaveRequestStatus::Approved, LeaveRequestStatus::Rejected])->whereNull('decision_seen_at')->update(['decision_seen_at' => now()]);
        $employee->overtimeRequests()->whereIn('approval_status', [OvertimeApprovalStatus::Approved, OvertimeApprovalStatus::Rejected])->whereNull('decision_seen_at')->update(['decision_seen_at' => now()]);

        $rows = $listing->filteredRows($employee, $filters);
        $statusCounts = $listing->statusCounts($rows);

        return view('pages::employee.permohonan.index', [
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'totalCount' => $rows->count(),
            'leaveTypes' => LeaveType::query()->where('is_active', true)->orderBy('name')->get(),
            'exportOptions' => ExportRangeOptions::make(
                'permohonan.export',
                ['type' => $filters['type'], 'status' => $filters['status'], 'q' => $filters['q']],
                subject: 'permohonan Anda',
                relation: 'yang periodenya beririsan dengan',
                customFrom: $filters['from'],
                customTo: $filters['to'],
                customFallback: 'Tidak ada filter tanggal. Export mencakup seluruh permohonan sesuai filter lain yang aktif.',
            ),
        ]);
    }

    public function export(Request $request, EmployeeLeaveRequestListingService $listing): BinaryFileResponse|RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $filters = $this->validatedFilters($request);
        $rows = $listing->filteredRows($employee, $filters);

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($rows->count())) {
            return $emptyRedirect;
        }

        abort_if($rows->count() > 10000, 422, 'Export melebihi 10.000 baris. Persempit filter lalu coba lagi.');

        $period = $filters['from'] === '' && $filters['to'] === ''
            ? 'semua-periode'
            : ($filters['from'] !== '' ? str_replace('-', '', $filters['from']) : 'awal')
                .'-'.($filters['to'] !== '' ? str_replace('-', '', $filters['to']) : 'akhir');

        $response = Excel::download(
            LeaveRequestReport::workbook($rows),
            ReportFileName::employee('permohonan', $employee->loadMissing('user'), $period),
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->employee !== null, 403, 'Akun ini belum terhubung dengan data pegawai.');

        $leaveTypes = LeaveType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('pages::employee.permohonan.create', compact('leaveTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $validated = $request->validate([
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:5000'],
            'attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:1024'],
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'attachment.required' => 'Lampiran wajib diunggah.',
            'attachment.mimes' => 'Lampiran harus berupa JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 1 MB.',
        ]);

        $reportingTimezone = (string) config('sanmal.reporting_timezone');
        $today = Carbon::now($reportingTimezone)->startOfDay();
        $startDate = Carbon::parse($validated['start_date'], $reportingTimezone)->startOfDay();
        $endDate = Carbon::parse($validated['end_date'], $reportingTimezone)->startOfDay();

        if ($startDate->lt($today->copy()->subDays(7))) {
            throw ValidationException::withMessages([
                'start_date' => 'Tanggal mulai tidak boleh lebih dari 7 hari sebelum hari ini.',
            ]);
        }

        $latestAllowedDate = $today->copy()->addYear();

        if ($startDate->gt($latestAllowedDate)) {
            throw ValidationException::withMessages([
                'start_date' => 'Tanggal mulai tidak boleh lebih dari 1 tahun ke depan.',
            ]);
        }

        if ($endDate->gt($latestAllowedDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai tidak boleh lebih dari 1 tahun ke depan.',
            ]);
        }

        if ($startDate->diffInDays($endDate) >= 30) {
            throw ValidationException::withMessages([
                'end_date' => 'Satu permohonan maksimal mencakup 30 hari.',
            ]);
        }

        $leaveType = LeaveType::query()
            ->whereKey($validated['leave_type_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $attachmentPath = $request->file('attachment')?->store('leave-attachments', 'local');

        try {
            DB::transaction(function () use ($request, $employee, $leaveType, $validated, $attachmentPath): void {
                Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

                $overlaps = LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->whereIn('status', [LeaveRequestStatus::Pending, LeaveRequestStatus::Approved])
                    ->whereDate('start_date', '<=', $validated['end_date'])
                    ->whereDate('end_date', '>=', $validated['start_date'])
                    ->lockForUpdate()
                    ->get();

                if ($overlaps->contains(fn (LeaveRequest $item) => $item->status === LeaveRequestStatus::Approved)) {
                    throw ValidationException::withMessages([
                        'start_date' => 'Periode ini bertumpang tindih dengan permohonan yang sudah disetujui. Hubungi admin untuk meminta koreksi.',
                    ]);
                }

                if ($overlaps->contains(fn (LeaveRequest $item) => $item->status === LeaveRequestStatus::Pending)) {
                    throw ValidationException::withMessages([
                        'start_date' => 'Periode ini bertumpang tindih dengan permohonan yang masih menunggu. Batalkan permohonan sebelumnya terlebih dahulu jika ingin mengubah pengajuan.',
                    ]);
                }

                $leaveRequest = $employee->leaveRequests()->create([
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'reason' => $validated['reason'],
                    'attachment_path' => $attachmentPath,
                    'status' => LeaveRequestStatus::Pending,
                ]);

                AuditLog::record(
                    auditable: $leaveRequest,
                    action: 'leave.submitted',
                    oldValues: [],
                    newValues: [
                        'leave_type_id' => $leaveRequest->leave_type_id,
                        'start_date' => $leaveRequest->start_date->toDateString(),
                        'end_date' => $leaveRequest->end_date->toDateString(),
                        'status' => $leaveRequest->status->value,
                    ],
                    userId: $request->user()->id,
                );
            });
        } catch (\Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $exception;
        }

        $today = now(config('sanmal.reporting_timezone'));
        $currentMonthStart = $today->copy()->startOfMonth()->toDateString();
        $currentMonthEnd = $today->copy()->endOfMonth()->toDateString();
        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        $redirectParams = ($endDate->toDateString() < $currentMonthStart || $startDate->toDateString() > $currentMonthEnd)
            ? ['from' => $startDate->copy()->startOfMonth()->toDateString(), 'to' => $endDate->copy()->endOfMonth()->toDateString()]
            : [];

        return redirect()->route('permohonan.index', $redirectParams)
            ->with('status', 'Permohonan berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function attachment(Request $request, LeaveRequest $leaveRequest): StreamedResponse
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee && $leaveRequest->employee_id === $employee->id, 404);
        abort_unless($leaveRequest->attachment_path !== null && $leaveRequest->attachment_path !== '', 404);
        abort_unless(Storage::disk('local')->exists($leaveRequest->attachment_path), 404);

        return Storage::disk('local')->download($leaveRequest->attachment_path);
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee && $leaveRequest->employee_id === $employee->id, 404);
        abort_unless($leaveRequest->isPending(), 422, 'Hanya permohonan yang masih menunggu yang dapat dibatalkan.');

        DB::transaction(function () use ($request, $leaveRequest): void {
            $locked = LeaveRequest::query()->whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPending() === false) {
                abort(422, 'Hanya permohonan yang masih menunggu yang dapat dibatalkan.');
            }

            $old = ['status' => $locked->status->value];
            $locked->update(['status' => LeaveRequestStatus::Cancelled]);

            AuditLog::record(
                auditable: $locked,
                action: 'leave.cancelled',
                oldValues: $old,
                newValues: ['status' => $locked->status->value],
                userId: $request->user()->id,
            );
        });

        return redirect()->route('permohonan.index')
            ->with('status', 'Permohonan berhasil dibatalkan.');
    }

    /**
     * Normalize the existing request models for one read-only employee list.
     * Approval status and operational overtime state remain separate.
     *
     * @return array{type: string, status: string, from: string, to: string, q: string, sort: string, direction: string}
     */
    private function validatedFilters(Request $request, bool $useCurrentMonthDefault = false): array
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', Rule::in(self::TYPES)],
            'status' => ['nullable', 'string', Rule::enum(LeaveRequestStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', Rule::in(['reference', 'type', 'period', 'status', 'submitted'])],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $from = isset($validated['from']) ? date('Y-m-d', strtotime($validated['from'])) : '';
        $to = isset($validated['to']) ? date('Y-m-d', strtotime($validated['to'])) : '';

        if ($useCurrentMonthDefault && $from === '' && $to === '') {
            $today = now(config('sanmal.reporting_timezone'));
            $from = $today->copy()->startOfMonth()->toDateString();
            $to = $today->copy()->endOfMonth()->toDateString();
        }

        return [
            'type' => $validated['type'] ?? '',
            'status' => $validated['status'] ?? '',
            'from' => $from,
            'to' => $to,
            'q' => trim($validated['q'] ?? ''),
            'sort' => $validated['sort'] ?? 'submitted',
            'direction' => $validated['direction'] ?? 'desc',
        ];
    }
}
