<?php

namespace App\Http\Controllers;

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\DailyAttendanceStatus;
use App\Models\AuditLog;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Services\AttendanceReportBuilder;
use App\Services\DailyAttendanceReportQueryService;
use App\Support\ExportRangeOptions;
use App\Support\ReportFileName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminDailyAttendanceController extends Controller
{
    public function daily(Request $request, DailyAttendanceReportQueryService $reportQuery): View
    {
        $validated = validator([
            'date' => $request->query('date', now(config('sanmal.reporting_timezone'))->toDateString()),
            'q' => $request->query('q'),
            'status' => $request->query('status'),
            'activity' => $request->query('activity'),
        ], [
            'date' => ['required', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(DailyAttendanceStatus::class)],
            'activity' => ['nullable', Rule::in(['all', 'needs_attention'])],
        ])->validate();

        $date = (string) $validated['date'];
        $search = trim((string) ($validated['q'] ?? ''));
        $search = $search !== '' ? $search : null;
        $status = isset($validated['status']) ? (string) $validated['status'] : null;
        $activity = (string) ($validated['activity'] ?? 'all');

        $report = $reportQuery->build($date, $search, $status, $activity);

        $perPage = 50;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $rows = new LengthAwarePaginator(
            $report['rows']->forPage($page, $perPage)->values(),
            $report['rows']->count(),
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => array_merge($request->query(), ['date' => $date]),
            ],
        );

        $selected = Carbon::parse($date, config('sanmal.reporting_timezone'));
        $exportOptions = ExportRangeOptions::make(
            'admin.daily-attendance.export',
            subject: 'rekap absensi harian seluruh pegawai',
            customFrom: $selected->copy()->startOfMonth()->toDateString(),
            customTo: $selected->copy()->endOfMonth()->toDateString(),
            customLabel: __('Bulan dari tanggal terpilih'),
            customDescription: 'Rekap harian seluruh pegawai untuk '.$selected->translatedFormat('F Y').'.',
        );

        $metrics = $report['metrics'];
        $filters = [
            'q' => $search,
            'status' => $status,
            'activity' => $activity,
        ];

        return view('pages::admin.daily-attendance', compact('date', 'rows', 'exportOptions', 'metrics', 'filters'));
    }

    public function correctDailyStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(DailyAttendanceStatus::class)->only(DailyAttendanceStatus::correctionOptions())],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $status = DailyAttendanceStatus::from($validated['status']);

        DB::transaction(function () use ($request, $validated, $status): void {
            $employee = Employee::query()->findOrFail((int) $validated['employee_id']);
            abort_if($employee->user_id === $request->user()->id, 403, 'Anda tidak dapat mengoreksi status kehadiran milik sendiri.');
            $date = $validated['attendance_date'];

            $correction = DailyStatusCorrection::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            $old = $correction ? [
                'status' => $this->enumValue($correction->status),
                'reason' => $correction->reason,
            ] : null;

            if ($correction) {
                $correction->update(['status' => $status, 'reason' => $validated['reason']]);
            } else {
                $correction = DailyStatusCorrection::create([
                    'employee_id' => $employee->id,
                    'attendance_date' => $date,
                    'status' => $status,
                    'reason' => $validated['reason'],
                    'created_by' => $request->user()->id,
                ]);
            }

            AuditLog::record(
                auditable: $correction,
                action: $old ? 'attendance.daily_status_corrected' : 'attendance.daily_status_created',
                oldValues: $old,
                newValues: [
                    'employee_id' => $employee->id,
                    'attendance_date' => $date,
                    'status' => $this->enumValue($correction->status),
                    'reason' => $correction->reason,
                ],
                userId: $request->user()->id,
            );
        });

        return redirect()->route('admin.daily-attendance', ['date' => $validated['attendance_date']])
            ->with('status', 'Koreksi status harian berhasil disimpan dan dicatat dalam audit log.');
    }

    public function exportMonth(Request $request, AttendanceReportBuilder $builder): BinaryFileResponse
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        if (filled($validated['from'] ?? null)) {
            // Rentang eksplisit (Hari ini, Minggu ini, Bulan ini, atau bulan dari tanggal terpilih).
            $start = Carbon::parse($validated['from'], config('sanmal.reporting_timezone'))->startOfDay();
            $end = Carbon::parse($validated['to'] ?? $validated['from'], config('sanmal.reporting_timezone'))->startOfDay();
        } else {
            $month = $validated['month'] ?? now(config('sanmal.reporting_timezone'))->format('Y-m');
            $start = Carbon::parse($month.'-01', config('sanmal.reporting_timezone'))->startOfMonth();
            $end = $start->copy()->endOfMonth();
        }

        // Zona waktu null = sama dengan halaman Rekap Harian (tanggal absensi tersimpan).
        $buildStartedAt = hrtime(true);
        $workbook = $builder->build(Employee::query(), $start, $end, null, new AttendanceFilterData, includeOvertime: false);
        $buildDurationMs = (hrtime(true) - $buildStartedAt) / 1_000_000;

        Log::info('Attendance XLSX export build finished.', [
            'report' => 'admin_daily_attendance',
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'build_duration_ms' => round($buildDurationMs, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1_048_576, 2),
        ]);

        $downloadStartedAt = hrtime(true);
        register_shutdown_function(static function () use ($downloadStartedAt, $start, $end): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
                Log::error('Attendance XLSX export terminated during file generation.', [
                    'from' => $start->toDateString(),
                    'to' => $end->toDateString(),
                    'elapsed_ms' => round((hrtime(true) - $downloadStartedAt) / 1_000_000, 2),
                    'error_type' => $error['type'],
                    'error_message' => $error['message'],
                    'error_file' => $error['file'],
                    'error_line' => $error['line'],
                ]);
            }
        });

        $response = Excel::download($workbook, ReportFileName::admin('rekap-harian', ReportFileName::period($start, $end)));
        Log::info('Attendance XLSX export completed.', [
            'report' => 'admin_daily_attendance',
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'build_duration_ms' => round($buildDurationMs, 2),
            'xlsx_write_duration_ms' => round((hrtime(true) - $downloadStartedAt) / 1_000_000, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1_048_576, 2),
        ]);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }
}
