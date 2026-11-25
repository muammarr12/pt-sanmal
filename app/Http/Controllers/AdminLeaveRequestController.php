<?php

namespace App\Http\Controllers;

use App\Enums\LeaveRequestStatus;
use App\Models\AuditLog;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminLeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_column(LeaveRequestStatus::cases(), 'value'))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort_by' => ['nullable', 'string', Rule::in(['pegawai', 'jenis', 'periode', 'diajukan', 'status'])],
            'sort_direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $status = isset($validated['status']) ? (string) $validated['status'] : null;

        // Default ringkasan: bulan berjalan (WITA) selama kedua ujung kosong.
        $today = Carbon::now(config('sanmal.reporting_timezone'));
        $from = isset($validated['from']) ? (string) $validated['from'] : '';
        $to = isset($validated['to']) ? (string) $validated['to'] : '';

        if ($from === '' && $to === '') {
            $from = $today->copy()->startOfMonth()->toDateString();
            $to = $today->toDateString();
        }

        $sortBy = isset($validated['sort_by']) ? (string) $validated['sort_by'] : 'diajukan';
        $sortDirection = isset($validated['sort_direction']) ? (string) $validated['sort_direction'] : 'desc';

        $allowedSortColumns = [
            'pegawai' => 'employee_id',
            'jenis' => 'leave_type_id',
            'periode' => 'start_date',
            'diajukan' => 'created_at',
            'status' => 'status',
        ];

        $sortColumn = $allowedSortColumns[$sortBy] ?? 'created_at';
        $sortDirection = in_array($sortDirection, ['asc', 'desc'], true) ? $sortDirection : 'desc';

        $query = LeaveRequest::query()->with(['employee.user', 'leaveType', 'decidedBy']);

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($from !== '') {
            $query->whereDate('end_date', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('start_date', '<=', $to);
        }

        $query->orderBy($sortColumn, $sortDirection);

        $baseQuery = (clone $query)->reorder();
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $filteredTotal = (clone $baseQuery)->count();
        $pendingGlobal = LeaveRequest::query()->where('status', LeaveRequestStatus::Pending->value)->count();

        $metrics = [
            'total' => $filteredTotal,
            'pending_global' => $pendingGlobal,
            'pending' => (int) ($statusCounts[LeaveRequestStatus::Pending->value] ?? 0),
            'approved' => (int) ($statusCounts[LeaveRequestStatus::Approved->value] ?? 0),
            'rejected' => (int) ($statusCounts[LeaveRequestStatus::Rejected->value] ?? 0),
        ];

        $requests = $query->latest()->paginate(20)->withQueryString();

        return view('pages::admin.permohonan.index', [
            'requests' => $requests,
            'metrics' => $metrics,
            'filters' => ['status' => $status, 'from' => $from, 'to' => $to],
            'sortBy' => $sortBy,
            'sortDirection' => $sortDirection,
        ]);
    }

    public function show(LeaveRequest $leaveRequest): View
    {
        $leaveRequest->load(['employee.user', 'leaveType', 'decidedBy']);

        return view('livewire.admin.pengajuan.show.permohonan', compact('leaveRequest'));
    }

    public function downloadAttachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        abort_unless($leaveRequest->attachment_path !== null && $leaveRequest->attachment_path !== '', 404);
        abort_unless(Storage::disk('local')->exists($leaveRequest->attachment_path), 404);

        return Storage::disk('local')->download($leaveRequest->attachment_path);
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $decision = LeaveRequestStatus::from($validated['decision']);

        DB::transaction(function () use ($request, $leaveRequest, $decision, $validated): void {
            $locked = LeaveRequest::query()->with('employee.user')->whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->employee?->user_id === $request->user()->id, 403, 'Anda tidak dapat memproses permohonan milik sendiri.');

            if (! $locked->isPending()) {
                abort(422, 'Permohonan sudah diproses dan tidak dapat diputuskan kembali.');
            }

            $old = [
                'status' => $this->enumValue($locked->status),
                'decided_by' => $locked->decided_by,
                'decided_at' => $locked->decided_at
                    ? Carbon::parse($locked->decided_at)->toISOString()
                    : null,
                'decision_note' => $locked->decision_note,
            ];

            $locked->update([
                'status' => $decision,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'decision_seen_at' => null,
                'decision_note' => $validated['decision_note'] ?? null,
            ]);

            AuditLog::record(
                auditable: $locked,
                action: 'leave.'.$decision->value,
                oldValues: $old,
                newValues: [
                    'status' => $this->enumValue($locked->status),
                    'decided_by' => $locked->decided_by,
                    'decided_at' => $locked->decided_at
                    ? Carbon::parse($locked->decided_at)->toISOString()
                    : null,
                    'decision_note' => $locked->decision_note,
                ],
                userId: $request->user()->id,
            );
        });

        return redirect()->route('admin.permohonan.show', $leaveRequest)
            ->with('status', 'Keputusan permohonan berhasil disimpan.');
    }

    /**
     * Return the scalar value for enum-cast attributes used in audit snapshots.
     */
    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum
            ? (string) $value->value
            : (string) $value;
    }
}
