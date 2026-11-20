<?php

namespace App\Jobs;

use App\Data\Attendance\AttendanceFilterData;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\ExportAttendanceReportReady;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Support\Reporting\ReportFileName;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;

class ExportAttendanceReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public function __construct(
        public readonly array $filterData,
        public readonly array $employeeIds,
        public readonly string $startDate,
        public readonly string $endDate,
        public readonly ?string $reportingTimezone,
        public readonly string $reportType,
        public readonly int $adminUserId,
    ) {}

    public function handle(): void
    {
        $admin = User::query()->find($this->adminUserId);
        if ($admin === null) {
            return;
        }

        $filters = AttendanceFilterData::fromArray($this->filterData);
        $start = Carbon::parse($this->startDate, $this->reportingTimezone)->startOfDay();
        $end = Carbon::parse($this->endDate, $this->reportingTimezone)->startOfDay();

        $builder = app(AttendanceReportBuilder::class);

        // Query employees matching the filter.
        $employeeQuery = Employee::query()
            ->whereIn('id', $this->employeeIds)
            ->with('user');

        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            $this->reportingTimezone,
            $filters,
        );

        // Simpan file ke storage/app/exports.
        $disk = Storage::disk('local');
        $exportsDir = 'exports';
        $disk->makeDirectory($exportsDir, true);

        $fileName = ReportFileName::admin($this->reportType, ReportFileName::period($start, $end));
        $filePath = $exportsDir.'/'.$fileName;

        $xlsx = \Maatwebsite\Excel\Facades\Excel::raw($workbook, Excel::XLSX);
        $disk->put($filePath, $xlsx);

        // Kirim notifikasi selesai ke admin.
        $admin->notify(new ExportAttendanceReportReady(
            filePath: $filePath,
            fileName: $fileName,
            reportType: $this->reportType,
            periodStart: $start->copy()->toImmutable(),
            periodEnd: $end->copy()->toImmutable(),
        ));
    }
}
