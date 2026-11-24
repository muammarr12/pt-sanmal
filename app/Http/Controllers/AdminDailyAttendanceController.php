<?php

namespace App\Http\Controllers;

use App\Enums\DailyAttendanceStatus;
use App\Models\AuditLog;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Notifications\AttendanceCorrectedNotification;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use App\Support\Reporting\ExportRangeOptions;
use App\Support\Reporting\ReportFileName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
            'admin.rekap-harian.export',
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

        return view('pages::admin.rekap-harian', compact('date', 'rows', 'exportOptions', 'metrics', 'filters'));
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

            $employee->user->notify(new AttendanceCorrectedNotification($correction));
        });

        return redirect()->route('admin.rekap-harian', ['date' => $validated['attendance_date']])
            ->with('status', 'Koreksi status harian berhasil disimpan dan dicatat dalam audit log.');
    }

    public function exportMonth(Request $request, DailyAttendanceReportQueryService $reportQuery): BinaryFileResponse
    {
        $validated = $request->validate([
            'mode' => ['nullable', 'in:month,day'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:present,incomplete,permission,sick,leave,absent,needs_review,no_record'],
            'activity' => ['nullable', 'in:all,needs_attention'],
            'month' => ['nullable', 'date_format:Y-m'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $mode = $validated['mode'] ?? 'month';
        $timezone = config('sanmal.reporting_timezone');

        if ($mode === 'day') {
            $date = $validated['date'] ?? now($timezone)->toDateString();
            $start = Carbon::parse($date, $timezone)->startOfDay();
            $end = $start->copy();

            $report = $reportQuery->build($date, $validated['search'] ?? null, $validated['status'] ?? null, $validated['activity'] ?? 'all');
            $employeeIds = $report['rows']->pluck('employee.id')->all();
        } elseif (filled($validated['from'] ?? null)) {
            $start = Carbon::parse($validated['from'], $timezone)->startOfDay();
            $end = Carbon::parse($validated['to'] ?? $validated['from'], $timezone)->startOfDay();
            $employeeIds = Employee::query()->pluck('id')->all();
        } else {
            $month = $validated['month'] ?? now($timezone)->format('Y-m');
            $start = Carbon::parse($month.'-01', $timezone)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $employeeIds = Employee::query()->pluck('id')->all();
        }

        if (empty($employeeIds)) {
            $employeeIds = Employee::query()->pluck('id')->all();
        }

        $builder = app(AttendanceReportBuilder::class);
        $employeeQuery = Employee::query()
            ->whereIn('id', $employeeIds)
            ->with('user');

        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            $timezone,
        );

        $fileName = ReportFileName::admin('rekap-harian', ReportFileName::period($start, $end));

        $response = Excel::download(
            $workbook,
            $fileName,
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }
}
