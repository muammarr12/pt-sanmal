<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceExportProfile;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Notifications\AttendanceCorrectedNotification;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use App\Support\Attendance\AttendanceSessionTimeline;
use App\Support\Reporting\AsyncExportDispatcher;
use App\Support\Reporting\EmptyExportGuard;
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

    public function exportMonth(Request $request, DailyAttendanceReportQueryService $reportQuery): BinaryFileResponse|RedirectResponse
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
            'include_photos' => ['nullable', 'boolean'],
            'async' => ['nullable', 'boolean'],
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
            $employeeIds = $this->activeEmployeeIdsForRange($reportQuery, $start, $end);
        } else {
            $month = $validated['month'] ?? now($timezone)->format('Y-m');
            $start = Carbon::parse($month.'-01', $timezone)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $employeeIds = $this->activeEmployeeIdsForRange($reportQuery, $start, $end);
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

        if (AsyncExportDispatcher::shouldQueue($request->boolean('async'), $estimatedRows)) {
            return AsyncExportDispatcher::dispatch(
                $request->user(),
                'attendance_daily',
                'Rekap Harian ('.$start->format('d/m/Y').' – '.$end->format('d/m/Y').')',
                [
                    ...$validated,
                    'mode' => $mode,
                    'include_photos' => $includePhotos,
                ],
            );
        }

        $employeeQuery = Employee::query()
            ->whereIn('id', $employeeIds)
            ->with(['user', 'title']);

        $builder = app(AttendanceReportBuilder::class);

        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            $timezone,
            includePhotos: $includePhotos,
            profile: $profile,
        );

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($builder->primaryRowCount())) {
            return $emptyRedirect;
        }

        $fileName = ReportFileName::admin('rekap-harian', ReportFileName::period($start, $end));

        $response = Excel::download(
            $workbook,
            $fileName,
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    public function correctTimestamp(Request $request, AttendanceRecord $record): RedirectResponse
    {
        $validated = $request->validate([
            'recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        abort_unless(in_array($record->type, [AttendanceType::ClockIn, AttendanceType::OvertimeStart, AttendanceType::ClockOut], true), 422);

        $summary = DB::transaction(function () use ($request, $record, $validated): array {
            Employee::query()->whereKey($record->employee_id)->lockForUpdate()->firstOrFail();

            $locked = AttendanceRecord::query()
                ->with(['employee.user', 'approvedCorrection'])
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($locked->employee?->user_id === $request->user()->id, 403, 'Anda tidak dapat mengoreksi timestamp absensi milik sendiri.');

            $correctedAt = Carbon::createFromFormat('!Y-m-d\\TH:i', $validated['recorded_at_local'], $locked->timezone);
            abort_if($correctedAt->isFuture(), 422, 'Timestamp koreksi tidak boleh berada di masa depan.');

            $previousEffectiveAt = $locked->effectiveRecordedAt();
            $anchorId = $locked->session_anchor_id ?? ($locked->type === AttendanceType::ClockIn ? $locked->id : null);
            abort_if($anchorId === null, 422, 'Event belum memiliki relasi sesi yang dapat diverifikasi.');

            $anchor = AttendanceRecord::query()
                ->whereKey($anchorId)
                ->where('employee_id', $locked->employee_id)
                ->where('type', AttendanceType::ClockIn)
                ->whereColumn('session_anchor_id', 'id')
                ->with('approvedCorrection')
                ->lockForUpdate()
                ->firstOrFail();

            $timeline = new AttendanceSessionTimeline;

            if ($locked->type === AttendanceType::ClockIn) {
                $conflict = AttendanceRecord::query()
                    ->where('employee_id', $locked->employee_id)
                    ->where('type', AttendanceType::ClockIn)
                    ->where('id', '!=', $locked->id)
                    ->with('approvedCorrection')
                    ->get()
                    ->contains(fn (AttendanceRecord $other) => $other->effectiveAttendanceDate() === $correctedAt->toDateString());

                abort_if($conflict, 422, 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.');
                $timeline->assertClockIn($anchor, $correctedAt);
            } elseif ($locked->type === AttendanceType::OvertimeStart) {
                $timeline->assertOvertimeStart($anchor, $correctedAt);
            } else {
                $otherClockOut = $anchor->sessionEvents()
                    ->where('type', AttendanceType::ClockOut)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                abort_if($otherClockOut, 422, 'Sesi sudah memiliki event Clock Out lain.');
                $timeline->assertClockOut($anchor, $correctedAt);
            }

            $pendingQuery = AttendanceCorrection::query()
                ->where('employee_id', $locked->employee_id)
                ->where('status', AttendanceCorrectionStatus::Pending)
                ->where(function ($query) use ($locked, $anchor): void {
                    $query->where('attendance_record_id', $locked->id);

                    if ($locked->type === AttendanceType::ClockOut) {
                        $query->orWhere(function ($forgottenClockOut) use ($anchor): void {
                            $forgottenClockOut->where('session_anchor_id', $anchor->id)
                                ->where('requested_type', AttendanceType::ClockOut);
                        });
                    }
                })
                ->lockForUpdate();

            foreach ($pendingQuery->get() as $pendingCorrection) {
                $oldStatus = $pendingCorrection->status?->value ?? $pendingCorrection->status;
                $reviewNote = 'Dibatalkan otomatis karena administrator melakukan koreksi langsung pada sesi ini.';

                $pendingCorrection->update([
                    'status' => AttendanceCorrectionStatus::Cancelled,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_note' => $reviewNote,
                    'decision_seen_at' => null,
                ]);

                AuditLog::record(
                    auditable: $pendingCorrection,
                    action: 'attendance_correction.cancelled_by_admin_direct_correction',
                    oldValues: ['status' => $oldStatus],
                    newValues: [
                        'status' => $pendingCorrection->status?->value ?? $pendingCorrection->status,
                        'review_note' => $reviewNote,
                        'directly_corrected_record_id' => $locked->id,
                    ],
                    userId: $request->user()->id,
                );
            }

            $correctedAtUtc = $correctedAt->copy()->utc();
            $correction = AttendanceCorrection::create([
                'employee_id' => $locked->employee_id,
                'attendance_record_id' => $locked->id,
                'session_anchor_id' => $anchor->id,
                'requested_type' => $locked->type,
                'requested_recorded_at' => $correctedAtUtc,
                'attendance_date' => $correctedAt->toDateString(),
                'reason' => $validated['reason'],
                'status' => AttendanceCorrectionStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => 'Koreksi timestamp langsung oleh administrator.',
            ]);

            AuditLog::record(
                auditable: $correction,
                action: 'attendance.timestamp_corrected',
                oldValues: [
                    'original_recorded_at' => $locked->recorded_at->toISOString(),
                    'previous_effective_recorded_at' => $previousEffectiveAt->toISOString(),
                    'attendance_date' => $locked->attendance_date->toDateString(),
                ],
                newValues: [
                    'effective_recorded_at' => $correctedAtUtc->toISOString(),
                    'attendance_date' => $correctedAt->toDateString(),
                    'reason' => $validated['reason'],
                    'reviewed_by' => $request->user()->id,
                ],
                userId: $request->user()->id,
            );

            $locked->employee->user?->notify(new AttendanceCorrectedNotification($correction));

            return app(AttendanceCorrectionSideEffects::class)
                ->afterTimestampCorrected($locked, $correction, $request->user()->id);
        });

        $message = 'Timestamp efektif berhasil dikoreksi. Bukti waktu asli tetap tersimpan.';
        if ($summary['overtime_refinalized']) {
            $message .= ' Jam final lembur dihitung ulang mengikuti koreksi ini.';
        }
        if ($summary['session_date_moved']) {
            $message .= ' Tanggal sesi pada pengajuan lembur dipindahkan mengikuti koreksi.';
        }

        return back()->with('status', $message);
    }

    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }

    /**
     * Kembalikan ID employee yang aktif pada setidaknya satu hari dalam rentang.
     *
     * Digunakan agar ekspor bulan/rentang pakai definisi "aktif" yang sama
     * dengan rekap harian (periode aktif historis), bukan semua employee.
     *
     * Employee dianggap aktif dalam rentang jika:
     * - aktif pada tanggal awal (lewat resolveActiveEmployeeIds), atau
     * - bergabung (joined_at) di tengah rentang.
     *
     * Employee dengan data gap (joined_at null, atau audit trail rusak)
     * dieksklusi karena periode aktif mereka tidak dapat ditentukan.
     */
    private function activeEmployeeIdsForRange(
        DailyAttendanceReportQueryService $reportQuery,
        Carbon $start,
        Carbon $end,
    ): array {
        $report = $reportQuery->build($start->toDateString(), null, null, 'all');
        $employeeIds = $report['rows']->pluck('employee.id')->all();

        $joiningDuringRange = Employee::query()
            ->whereNotNull('joined_at')
            ->whereBetween('joined_at', [$start->toDateString(), $end->toDateString()])
            ->pluck('id')
            ->all();

        return array_unique(array_merge($employeeIds, $joiningDuringRange));
    }
}
