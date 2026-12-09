<?php

namespace App\Http\Controllers;

use App\Exports\AuditLogExport;
use App\Models\AuditLog;
use App\Support\Reporting\AsyncExportDispatcher;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ExportRangeOptions;
use App\Support\Reporting\ReportFileName;
use App\Support\SqlLike;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $logs = AuditLog::query()
            ->with('user')
            ->when(
                $filters['action'] ?? null,
                fn ($query, string $action) => $query->where('action', 'like', SqlLike::contains($action)),
            )
            ->when(
                $filters['from'] ?? null,
                fn ($query, string $from) => $query->whereDate('created_at', '>=', $from),
            )
            ->when(
                $filters['to'] ?? null,
                fn ($query, string $to) => $query->whereDate('created_at', '<=', $to),
            )
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        $exportOptions = ExportRangeOptions::make(
            'admin.audit-log.export',
            ['action' => $filters['action'] ?? null],
            subject: 'audit log administratif',
            customFrom: $filters['from'] ?? null,
            customTo: $filters['to'] ?? null,
            customFallback: 'Export seluruh audit log sesuai filter aksi yang aktif (maks. 10.000 baris).',
        );

        return view('pages::admin.audit-log.index', compact('logs', 'exportOptions'));
    }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'async' => ['nullable', 'boolean'],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $timezone = (string) config('sanmal.reporting_timezone');
        $from = (string) ($filters['from'] ?? '');
        $to = (string) ($filters['to'] ?? '');
        $action = trim((string) ($filters['action'] ?? ''));

        $query = AuditLog::query()
            ->with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', SqlLike::contains($action)))
            ->when($from !== '', fn ($q) => $q->where('created_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc()))
            ->when($to !== '', fn ($q) => $q->where('created_at', '<=', Carbon::parse($to, $timezone)->endOfDay()->utc()))
            ->latest('created_at');

        $total = (clone $query)->count();

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($total)) {
            return $emptyRedirect;
        }

        if (AsyncExportDispatcher::shouldQueue($request->boolean('async'), $total)) {
            return AsyncExportDispatcher::dispatch(
                $request->user(),
                'audit_log',
                'Audit Log'.($from !== '' || $to !== '' ? ' ('.$from.' – '.$to.')' : ''),
                [
                    'action' => $action,
                    'from' => $from,
                    'to' => $to,
                ],
            );
        }

        abort_if($total > 10000, 422, 'Export melebihi 10.000 baris. Persempit rentang tanggal atau filter lalu coba lagi.');

        $logs = $query->get();

        AuditLog::record(
            auditable: $request->user(),
            action: 'audit_log.exported',
            newValues: [
                'count' => $logs->count(),
                'action_filter' => $action !== '' ? $action : null,
                'from' => $from !== '' ? $from : null,
                'to' => $to !== '' ? $to : null,
            ],
            userId: $request->user()->id,
        );

        $period = $from === '' && $to === ''
            ? 'semua-periode'
            : ($from !== '' ? $from : 'awal').'-sampai-'.($to !== '' ? $to : 'akhir');

        $response = Excel::download(
            AuditLogExport::workbook($logs),
            ReportFileName::admin('audit-log', $period),
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }
}
