<?php

namespace App\Jobs;

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceExportProfile;
use App\Enums\ExportRequestStatus;
use App\Exports\AuditLogExport;
use App\Exports\ReportWorkbook;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\ExportRequest;
use App\Models\Project;
use App\Notifications\ExportReadyNotification;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use App\Services\Reporting\ProjectTimesheetReportBuilder;
use App\Support\Reporting\ReportFileName;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class GenerateExportJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 2;

    public function __construct(public readonly int $exportRequestId) {}

    public function handle(
        AttendanceReportBuilder $attendanceBuilder,
        DailyAttendanceReportQueryService $dailyQuery,
        ProjectTimesheetReportBuilder $projectBuilder,
    ): void {
        $exportRequest = ExportRequest::query()->with('user')->find($this->exportRequestId);

        if ($exportRequest === null) {
            return;
        }

        $exportRequest->update(['status' => ExportRequestStatus::Processing]);

        [$workbook, $fileName] = $this->buildWorkbook(
            $exportRequest,
            $attendanceBuilder,
            $dailyQuery,
            $projectBuilder,
        );

        $binary = Excel::raw($workbook, ExcelFormat::XLSX);
        $storagePath = 'exports/'.$exportRequest->user_id.'/'.$exportRequest->uuid.'.xlsx';
        Storage::disk('local')->put($storagePath, $binary);

        $primarySheet = collect($workbook->sheets())->first(
            static fn ($sheet): bool => in_array($sheet->title(), ['Kehadiran', 'RekapHarian', 'RiwayatHarian'], true),
        ) ?? ($workbook->sheets()[0] ?? null);
        $rowCount = $primarySheet !== null
            ? max(0, count(iterator_to_array($primarySheet->generator())) - 1)
            : 0;

        $exportRequest->update([
            'status' => ExportRequestStatus::Ready,
            'file_path' => $storagePath,
            'file_name' => $fileName,
            'file_size_bytes' => strlen($binary),
            'row_count' => max(0, $rowCount),
            'expires_at' => now()->addDays(ExportRequest::RETENTION_DAYS),
            'error_message' => null,
        ]);

        AuditLog::record(
            auditable: $exportRequest,
            action: 'export.generated',
            newValues: [
                'report_type' => $exportRequest->report_type,
                'file_name' => $fileName,
                'file_size_bytes' => $exportRequest->file_size_bytes,
            ],
            userId: $exportRequest->user_id,
        );

        $this->notifyUser($exportRequest->fresh(), true);
    }

    public function failed(?Throwable $exception): void
    {
        $exportRequest = ExportRequest::query()->with('user')->find($this->exportRequestId);

        if ($exportRequest === null || $exportRequest->status === ExportRequestStatus::Ready) {
            return;
        }

        $exportRequest->update([
            'status' => ExportRequestStatus::Failed,
            'error_message' => Str::limit($exception?->getMessage() ?? 'Export gagal diproses.', 1000),
        ]);

        $this->notifyUser($exportRequest->fresh(), false);
    }

    /**
     * @return array{0: ReportWorkbook, 1: string}
     */
    private function buildWorkbook(
        ExportRequest $exportRequest,
        AttendanceReportBuilder $attendanceBuilder,
        DailyAttendanceReportQueryService $dailyQuery,
        ProjectTimesheetReportBuilder $projectBuilder,
    ): array {
        $filters = $exportRequest->filters;
        $timezone = (string) config('sanmal.reporting_timezone');

        return match ($exportRequest->report_type) {
            'attendance_admin' => $this->buildAdminAttendance($filters, $timezone, $attendanceBuilder),
            'attendance_daily' => $this->buildDailyAttendance($filters, $timezone, $attendanceBuilder, $dailyQuery),
            'attendance_employee' => $this->buildEmployeeAttendance($exportRequest, $filters, $timezone, $attendanceBuilder),
            'project_timesheet' => $this->buildProjectTimesheet($filters, $timezone, $projectBuilder),
            'audit_log' => $this->buildAuditLog($filters, $timezone),
            default => throw new \InvalidArgumentException('Tipe ekspor tidak dikenal: '.$exportRequest->report_type),
        };
    }

    /** @param array<string, mixed> $filters
     * @return array{0: ReportWorkbook, 1: string}
     */
    private function buildAdminAttendance(array $filters, string $timezone, AttendanceReportBuilder $builder): array
    {
        $filterData = AttendanceFilterData::fromArray($filters);
        $today = Carbon::now($timezone)->startOfDay();

        if ($filterData->from === null && $filterData->to === null) {
            $filterData = $filterData->withDateRange($today->copy()->startOfMonth()->toDateString(), $today->toDateString());
        }

        $from = $filterData->from ?? $today->toDateString();
        $to = $filterData->to ?? $from;
        $start = Carbon::parse($from, $timezone)->startOfDay();
        $end = Carbon::parse($to, $timezone)->startOfDay();

        $employeeQuery = isset($filters['employee_id']) && filled($filters['employee_id'])
            ? Employee::query()->whereKey((int) $filters['employee_id'])->with(['user', 'title'])
            : Employee::query()->with(['user', 'title']);

        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            $timezone,
            $filterData,
            includePhotos: (bool) ($filters['include_photos'] ?? false),
            profile: AttendanceExportProfile::AdminAttendance,
        );

        return [$workbook, ReportFileName::admin('kehadiran', ReportFileName::period($start, $end))];
    }

    /** @param array<string, mixed> $filters
     * @return array{0: ReportWorkbook, 1: string}
     */
    private function buildDailyAttendance(
        array $filters,
        string $timezone,
        AttendanceReportBuilder $builder,
        DailyAttendanceReportQueryService $reportQuery,
    ): array {
        $mode = (string) ($filters['mode'] ?? 'month');

        if ($mode === 'day') {
            $date = (string) ($filters['date'] ?? now($timezone)->toDateString());
            $start = Carbon::parse($date, $timezone)->startOfDay();
            $end = $start->copy();

            $report = $reportQuery->build(
                $date,
                $filters['search'] ?? null,
                $filters['status'] ?? null,
                (string) ($filters['activity'] ?? 'all'),
            );
            $employeeIds = $report['rows']->pluck('employee.id')->all();
            $employeeQuery = empty($employeeIds)
                ? Employee::query()->whereRaw('1 = 0')
                : Employee::query()->whereIn('id', $employeeIds)->with(['user', 'title']);
        } elseif (filled($filters['from'] ?? null)) {
            $start = Carbon::parse((string) $filters['from'], $timezone)->startOfDay();
            $end = Carbon::parse((string) ($filters['to'] ?? $filters['from']), $timezone)->startOfDay();
            $employeeIds = $reportQuery->activeEmployeeIdsForRange($start, $end);
            $employeeQuery = empty($employeeIds)
                ? Employee::query()->whereRaw('1 = 0')
                : Employee::query()->whereIn('id', $employeeIds)->with(['user', 'title']);
        } else {
            $month = (string) ($filters['month'] ?? now($timezone)->format('Y-m'));
            $start = Carbon::parse($month.'-01', $timezone)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $employeeIds = $reportQuery->activeEmployeeIdsForRange($start, $end);
            $employeeQuery = empty($employeeIds)
                ? Employee::query()->whereRaw('1 = 0')
                : Employee::query()->whereIn('id', $employeeIds)->with(['user', 'title']);
        }

        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            $timezone,
            includePhotos: (bool) ($filters['include_photos'] ?? false),
            profile: $mode === 'day'
                ? AttendanceExportProfile::AdminDailyRecapDay
                : AttendanceExportProfile::AdminDailyRecapPeriod,
        );

        return [$workbook, ReportFileName::admin('rekap-harian', ReportFileName::period($start, $end))];
    }

    /** @param array<string, mixed> $filters
     * @return array{0: ReportWorkbook, 1: string}
     */
    private function buildEmployeeAttendance(
        ExportRequest $exportRequest,
        array $filters,
        string $timezone,
        AttendanceReportBuilder $builder,
    ): array {
        $employee = Employee::query()->where('user_id', $exportRequest->user_id)->with(['user', 'title'])->firstOrFail();
        $start = Carbon::parse((string) $filters['from'], $timezone)->startOfDay();
        $end = Carbon::parse((string) $filters['to'], $timezone)->startOfDay();

        $workbook = $builder->build(
            Employee::query()->whereKey($employee->id)->with(['user', 'title']),
            $start,
            $end,
            $timezone,
            includePhotos: (bool) ($filters['include_photos'] ?? false),
            profile: AttendanceExportProfile::EmployeeHistory,
        );

        return [$workbook, ReportFileName::employee('riwayat-absensi', $employee, ReportFileName::period($start, $end))];
    }

    /** @param array<string, mixed> $filters
     * @return array{0: ReportWorkbook, 1: string}
     */
    private function buildProjectTimesheet(
        array $filters,
        string $timezone,
        ProjectTimesheetReportBuilder $builder,
    ): array {
        $project = Project::query()->with(['client', 'location'])->findOrFail((int) $filters['project_id']);
        $start = filled($filters['from'] ?? null) ? Carbon::parse((string) $filters['from'], $timezone)->startOfDay() : null;
        $end = filled($filters['to'] ?? null) ? Carbon::parse((string) $filters['to'], $timezone)->startOfDay() : null;
        $period = $start !== null && $end !== null ? ReportFileName::period($start, $end) : 'semua-periode';
        $slug = Str::slug($project->code ?: $project->name) ?: 'proyek-'.$project->id;

        return [
            $builder->build($project, $start, $end),
            ReportFileName::admin('timesheet-'.$slug, $period),
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array{0: ReportWorkbook, 1: string}
     */
    private function buildAuditLog(array $filters, string $timezone): array
    {
        $from = (string) ($filters['from'] ?? '');
        $to = (string) ($filters['to'] ?? '');
        $action = trim((string) ($filters['action'] ?? ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', '%'.$action.'%'))
            ->when($from !== '', fn ($q) => $q->where('created_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc()))
            ->when($to !== '', fn ($q) => $q->where('created_at', '<=', Carbon::parse($to, $timezone)->endOfDay()->utc()))
            ->latest('created_at')
            ->get();

        $period = $from === '' && $to === ''
            ? 'semua-periode'
            : ($from !== '' ? $from : 'awal').'-sampai-'.($to !== '' ? $to : 'akhir');

        return [
            AuditLogExport::workbook($logs),
            ReportFileName::admin('audit-log', $period),
        ];
    }

    private function notifyUser(?ExportRequest $exportRequest, bool $succeeded): void
    {
        if ($exportRequest === null || $exportRequest->user === null) {
            return;
        }

        $notification = new ExportReadyNotification($exportRequest, $succeeded);
        $exportRequest->user->notify($notification);
    }
}
