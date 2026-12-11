<?php

namespace App\Http\Controllers;

use App\Actions\Attendance\AdminAttendanceCorrectionService;
use App\Enums\AppTimezone;
use App\Enums\AttendanceExportProfile;
use App\Enums\DailyAttendanceStatus;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use App\Support\DisplayDateTime;
use App\Support\Reporting\AsyncExportDispatcher;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ReportFileName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminDailyAttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceReportBuilder $attendanceReportBuilder,
        private readonly AdminAttendanceCorrectionService $correctionService,
    ) {}

    public function recordForgotFullDay(Request $request): RedirectResponse|JsonResponse
    {
        $includeOvertime = $request->boolean('include_overtime');

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'clock_in_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'clock_in_timezone' => ['required', Rule::in(AppTimezone::indonesianValues())],
            'clock_in_work_type' => ['required', Rule::enum(WorkType::class)],
            'clock_out_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'clock_out_timezone' => ['required', Rule::in(AppTimezone::indonesianValues())],
            'clock_out_work_type' => ['required', Rule::enum(WorkType::class)],
            'include_overtime' => ['nullable', 'boolean'],
            'overtime_start_local' => [Rule::requiredIf($includeOvertime), 'nullable', 'date_format:Y-m-d\\TH:i'],
            'overtime_start_timezone' => [Rule::requiredIf($includeOvertime), 'nullable', Rule::in(AppTimezone::indonesianValues())],
            'overtime_start_work_type' => [Rule::requiredIf($includeOvertime), 'nullable', Rule::enum(WorkType::class)],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            ...$this->redirectRules(),
        ]);

        $employee = Employee::query()->findOrFail((int) $validated['employee_id']);

        $correction = $this->correctionService->recordForgotFullDay($request->user(), $employee, [
            ...$validated,
            'include_overtime' => $includeOvertime,
        ]);

        $fallbackDate = $correction->attendance_date?->toDateString()
            ?? Carbon::createFromFormat('!Y-m-d\\TH:i', $validated['clock_in_local'], $validated['clock_in_timezone'])->toDateString();

        return $this->respondAfterCorrection(
            $request,
            $validated,
            $fallbackDate,
            'Absensi lupa absen 1 hari penuh berhasil disimpan dan dicatat dalam audit log.',
        );
    }

    public function completeClockOut(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'session_anchor_id' => ['required', 'integer', 'exists:attendance_records,id'],
            'clock_out_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'clock_out_timezone' => ['nullable', Rule::in(AppTimezone::indonesianValues())],
            'clock_out_work_type' => ['nullable', Rule::enum(WorkType::class)],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            ...$this->redirectRules(),
        ]);

        $employee = Employee::query()->findOrFail((int) $validated['employee_id']);
        $anchor = AttendanceRecord::query()->findOrFail((int) $validated['session_anchor_id']);

        $correction = $this->correctionService->completeClockOut($request->user(), $employee, $anchor, $validated);

        $fallbackDate = $correction->attendance_date?->toDateString() ?? $anchor->effectiveAttendanceDate();

        return $this->respondAfterCorrection(
            $request,
            $validated,
            $fallbackDate,
            'Clock Out berhasil dilengkapi dan dicatat dalam audit log.',
        );
    }

    public function confirmPresent(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            ...$this->redirectRules(),
        ]);

        $employee = Employee::query()->findOrFail((int) $validated['employee_id']);

        $this->correctionService->confirmPresent(
            actor: $request->user(),
            employee: $employee,
            attendanceDate: $validated['attendance_date'],
            reason: $validated['reason'],
        );

        return $this->respondAfterCorrection(
            $request,
            $validated,
            $validated['attendance_date'],
            'Status kehadiran berhasil dikonfirmasi Hadir dan dicatat dalam audit log.',
        );
    }

    public function correctDailyStatus(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(DailyAttendanceStatus::class)->only(DailyAttendanceStatus::correctionOptions())],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            ...$this->redirectRules(),
        ]);

        $employee = Employee::query()->findOrFail((int) $validated['employee_id']);
        $status = DailyAttendanceStatus::from($validated['status']);

        $this->correctionService->correctNonPresentStatus(
            actor: $request->user(),
            employee: $employee,
            attendanceDate: $validated['attendance_date'],
            status: $status,
            reason: $validated['reason'],
        );

        return $this->respondAfterCorrection(
            $request,
            $validated,
            $validated['attendance_date'],
            'Koreksi status harian berhasil disimpan dan dicatat dalam audit log.',
        );
    }

    public function exportMonth(Request $request, DailyAttendanceReportQueryService $reportQuery): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['nullable', 'in:month,day'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:present,incomplete,permission,sick,leave,needs_review,no_record'],
            'month' => ['nullable', 'date_format:Y-m'],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'include_photos' => ['nullable', 'boolean'],
            'async' => ['nullable', 'boolean'],
        ]);

        $mode = $validated['mode'] ?? 'month';
        $timezone = config('sanmal.reporting_timezone');

        if (
            $mode !== 'day'
            && filled($validated['from'] ?? null)
            && filled($validated['to'] ?? null)
        ) {
            $rangeStart = Carbon::createFromFormat('!Y-m-d', $validated['from'], $timezone);
            $rangeEnd = Carbon::createFromFormat('!Y-m-d', $validated['to'], $timezone);

            abort_if(
                $rangeEnd->gt($rangeStart->copy()->addDays(365)),
                422,
                'Rentang ekspor maksimal 366 hari.',
            );
        }

        if ($mode === 'day') {
            $date = $validated['date'] ?? now($timezone)->toDateString();
            $start = Carbon::parse($date, $timezone)->startOfDay();
            $end = $start->copy();

            $report = $reportQuery->build($date, $validated['search'] ?? null, $validated['status'] ?? null);
            $employeeIds = $report['rows']->pluck('employee.id')->all();
        } elseif (filled($validated['from'] ?? null)) {
            $start = Carbon::parse($validated['from'], $timezone)->startOfDay();
            $end = Carbon::parse($validated['to'] ?? $validated['from'], $timezone)->startOfDay();
            $employeeIds = $reportQuery->activeEmployeeIdsForRange($start, $end);
        } else {
            $month = $validated['month'] ?? now($timezone)->format('Y-m');
            $start = Carbon::parse($month.'-01', $timezone)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $employeeIds = $reportQuery->activeEmployeeIdsForRange($start, $end);
        }

        if (filled($validated['employee_id'] ?? null)) {
            $targetEmployeeId = (int) $validated['employee_id'];
            $employeeIds = array_values(array_intersect($employeeIds, [$targetEmployeeId]));
        }

        $includePhotos = $request->boolean('include_photos', false);
        $daysCount = max(1, (int) $start->diffInDays($end) + 1);
        $estimatedRows = count($employeeIds) * $daysCount;
        $profile = $mode === 'day'
            ? AttendanceExportProfile::AdminDailyRecapDay
            : AttendanceExportProfile::AdminDailyRecapPeriod;

        if ($estimatedRows === 0) {
            return EmptyExportGuard::redirectIfEmpty(0);
        }

        if (AsyncExportDispatcher::shouldQueue($request->boolean('async'), $estimatedRows, $includePhotos)) {
            return AsyncExportDispatcher::dispatch(
                $request->user(),
                'attendance_daily',
                'Rekap Harian ('.DisplayDateTime::date($start, full: true).' – '.DisplayDateTime::date($end, full: true).')',
                [
                    ...$validated,
                    'mode' => $mode,
                    'include_photos' => $includePhotos,
                ],
            );
        }

        $employeeQuery = Employee::query()
            ->whereIn('id', $employeeIds)
            ->with('user');

        $builder = $this->attendanceReportBuilder;

        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            reportingTimezone: null,
            includePhotos: $includePhotos,
            profile: $profile,
        );

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($builder->primaryRowCount())) {
            return $emptyRedirect;
        }

        $fileName = ReportFileName::admin('absensi-karyawan', ReportFileName::period($start, $end));

        $response = Excel::download(
            $workbook,
            $fileName,
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    public function correctTimestamp(Request $request, AttendanceRecord $record): RedirectResponse|JsonResponse
    {
        $this->authorize('correctTimestamp', $record);

        $validated = $request->validate([
            'recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'timezone' => ['nullable', Rule::in(AppTimezone::indonesianValues())],
            'work_type' => ['nullable', Rule::enum(WorkType::class)],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            ...$this->redirectRules(),
        ]);

        $record->loadMissing('approvedCorrection');

        $result = $this->correctionService->correctEvent($request->user(), $record, [
            ...$validated,
            'timezone' => $validated['timezone'] ?? $record->effectiveTimezone(),
            'work_type' => $validated['work_type'] ?? $record->effectiveWorkType()->value,
        ]);

        $summary = $result['summary'];
        $freshRecord = $result['record'];

        $message = 'Timestamp efektif berhasil dikoreksi. Bukti waktu asli tetap tersimpan.';
        if ($summary['overtime_refinalized']) {
            $message .= ' Jam final lembur dihitung ulang mengikuti koreksi ini.';
        }
        if ($summary['session_date_moved']) {
            $message .= ' Tanggal sesi pada pengajuan lembur dipindahkan mengikuti koreksi.';
        }

        $fallbackDate = $freshRecord->effectiveAttendanceDate();
        if ($freshRecord->session_anchor_id !== null && $freshRecord->session_anchor_id !== $freshRecord->id) {
            $anchor = AttendanceRecord::query()
                ->with('approvedCorrection')
                ->find($freshRecord->session_anchor_id);

            if ($anchor !== null) {
                $fallbackDate = $anchor->effectiveAttendanceDate();
            }
        }

        return $this->respondAfterCorrection($request, $validated, $fallbackDate, $message);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function redirectRules(): array
    {
        return [
            'redirect_mode' => ['nullable', 'in:daily,monthly'],
            'redirect_date' => ['nullable', 'date_format:Y-m-d'],
            'redirect_month' => ['nullable', 'date_format:Y-m'],
            'redirect_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function respondAfterCorrection(
        Request $request,
        array $validated,
        string $fallbackDate,
        string $message,
    ): RedirectResponse|JsonResponse {
        $mode = $validated['redirect_mode'] ?? null;
        $query = [];

        if ($mode === 'monthly') {
            $query['mode'] = 'monthly';

            if (filled($validated['redirect_month'] ?? null)) {
                $query['month'] = (string) $validated['redirect_month'];
            }

            if (filled($validated['redirect_employee_id'] ?? null)) {
                $query['employeeId'] = (int) $validated['redirect_employee_id'];
            }
        } else {
            if ($mode === 'daily') {
                $query['mode'] = 'daily';
            }

            $query['date'] = filled($validated['redirect_date'] ?? null)
                ? (string) $validated['redirect_date']
                : $fallbackDate;
        }

        $url = route('admin.rekap-harian', $query);

        if ($request->expectsJson()) {
            $request->session()->flash('status', $message);

            return response()->json([
                'redirect' => $url,
                'message' => $message,
            ]);
        }

        return redirect()->to($url)->with('status', $message);
    }
}
