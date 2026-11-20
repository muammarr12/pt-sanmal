<?php

namespace App\Services\Reporting;

use App\Data\Attendance\AttendanceFilterData;
use App\Exports\ReportSheet;
use App\Exports\ReportWorkbook;
use App\Filters\Attendance\AttendanceRecordFilter;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Services\Attendance\DailyAttendanceStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Menyusun workbook absensi (Ringkasan + Detail), satu baris per pegawai per tanggal sesi.
 * Dipakai oleh Riwayat Absensi Pegawai, Kehadiran Admin, dan Rekap Harian Admin.
 */
class AttendanceReportBuilder
{
    private static function timezone(): string
    {
        return (string) config('sanmal.reporting_timezone');
    }

    private const SUMMARY_HEADINGS = [
        'ID Pegawai', 'Nomor Pegawai', 'Nama Pegawai', 'Tanggal Laporan (WITA)', 'Status Akhir',
        'Kode Client', 'Client', 'Kode Project', 'Project', 'Location', 'Sumber Data Administrasi', 'Jenis Izin/Cuti',
        'Clock In Efektif (WITA)', 'Clock Out Efektif (WITA)', 'Total Durasi', 'Total Lembur Final',
        'Jenis Kerja', 'Status Koreksi',
    ];

    /** @var list<string> */
    private array $detailHeadings = [];

    private float $statusDurationMs = 0;

    private float $rowAssemblyDurationMs = 0;

    public function __construct(
        private readonly DailyAttendanceStatusService $statusService,
        private readonly AttendanceReportSupplementarySheets $supplementarySheets,
        private readonly AttendanceReportRowBuilder $rowBuilder,
    ) {}

    /**
     * @param  Builder<Employee>  $employeesQuery
     * @param  ?string  $reportingTimezone  Sama dengan parameter DailyAttendanceStatusService (null = tanggal absensi tersimpan).
     * @param  bool  $skipNoRecord  Lewati tanggal tanpa catatan (perilaku halaman Riwayat Absensi Pegawai).
     */
    public function build(
        Builder $employeesQuery,
        Carbon $start,
        Carbon $end,
        ?string $reportingTimezone = null,
        AttendanceFilterData $filters = new AttendanceFilterData,
        bool $includeOvertime = true,
        bool $skipNoRecord = false,
    ): ReportWorkbook {
        $reportingTimezone ??= self::timezone();

        $this->statusDurationMs = 0;
        $this->rowAssemblyDurationMs = 0;

        $buildStartedAt = hrtime(true);
        $summaryHeadings = $this->withoutOvertime(self::SUMMARY_HEADINGS, $includeOvertime);
        $this->detailHeadings = $this->withoutOvertime($this->allDetailHeadings(), $includeOvertime);
        $this->rowBuilder->begin($this->detailHeadings);

        $recordFilter = new AttendanceRecordFilter($filters);
        $includedEmployeeIds = [];
        $lastMonth = $end->copy()->startOfMonth();

        // Rentang diproses per bulan agar memori status harian tetap terbatas.
        for ($month = $start->copy()->startOfMonth(); $month->lte($lastMonth); $month->addMonth()) {
            $rangeStart = $month->copy()->max($start);
            $rangeEnd = $month->copy()->endOfMonth()->min($end);

            (clone $employeesQuery)->with('user')->orderBy('id')->chunkById(100, function (Collection $employees) use (
                $rangeStart, $rangeEnd, $reportingTimezone, $recordFilter, $includeOvertime, $skipNoRecord, $summaryHeadings, &$includedEmployeeIds
            ): void {
                /** @var Collection<int, Employee> $employees */
                $statusStartedAt = hrtime(true);
                $statuses = $this->statusService->forEmployeesDateRange($employees, $rangeStart, $rangeEnd, $reportingTimezone);
                $this->statusDurationMs += (hrtime(true) - $statusStartedAt) / 1_000_000;
                $overtime = $includeOvertime ? $this->finalOvertimeMinutes($employees, $rangeStart, $rangeEnd) : collect();

                foreach ($employees as $employee) {
                    for ($day = $rangeStart->copy(); $day->lte($rangeEnd); $day->addDay()) {
                        $date = $day->toDateString();

                        // Tidak ada baris sebelum tanggal bergabung.
                        if ($employee->joined_at && $date < $employee->joined_at->toDateString()) {
                            continue;
                        }

                        $daily = $statuses[$employee->id][$date] ?? null;

                        if ($daily === null) {
                            continue;
                        }

                        if ($recordFilter->matchesSupplementaryScope($employee, $daily['events'])) {
                            $includedEmployeeIds[$employee->id] = $employee->id;
                        }

                        if ($skipNoRecord && $daily['status'] === 'no_record') {
                            continue;
                        }

                        // Filter menentukan apakah hari ini ikut; setelah ikut, semua event hari itu diekspor.
                        if (! $recordFilter->matchesDay($employee, $daily['events'])) {
                            continue;
                        }

                        $rowStartedAt = hrtime(true);
                        $this->rowBuilder->appendDay($employee, $date, $daily, $overtime->get($employee->id.'_'.$date), $includeOvertime, $summaryHeadings);
                        $this->rowAssemblyDurationMs += (hrtime(true) - $rowStartedAt) / 1_000_000;
                    }
                }
            });
        }

        $employeeIds = array_values($includedEmployeeIds);
        [$overtimeSheet, $leaveSheet] = $this->supplementarySheets->build($employeeIds, $start, $end);

        Log::info('Attendance report workbook prepared.', [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'status_duration_ms' => round($this->statusDurationMs, 2),
            'row_assembly_duration_ms' => round($this->rowAssemblyDurationMs, 2),
            'photo_processing_duration_ms' => round($this->rowBuilder->photoProcessingDurationMs(), 2),
            'photo_attempts' => $this->rowBuilder->photoAttempts(),
            'photos_embedded' => $this->rowBuilder->photoCount(),
            'detail_rows' => count($this->rowBuilder->detailRows()),
            'build_duration_ms' => round((hrtime(true) - $buildStartedAt) / 1_000_000, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1_048_576, 2),
        ]);

        return new ReportWorkbook(
            new ReportSheet('Ringkasan', $summaryHeadings, $this->rowBuilder->summaryRows()),
            new ReportSheet(
                'Detail',
                $this->detailHeadings,
                $this->rowBuilder->detailRows(),
                ['Peta Clock In', 'Peta Clock Out'],
                $this->rowBuilder->drawings(),
                ['Foto Clock In', 'Foto Clock Out'],
            ),
            $overtimeSheet,
            $leaveSheet,
        );
    }

    /**
     * Total menit lembur FINAL per pegawai per session_date. Hanya record yang sudah difinalisasi
     * dengan pasangan final_start_at < final_end_at yang valid; tidak pernah dihitung dari jam shift.
     *
     * @param  Collection<int, Employee>  $employees
     * @return Collection<string, int>
     */
    private function finalOvertimeMinutes(Collection $employees, Carbon $start, Carbon $end): Collection
    {
        return OvertimeRequest::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereDate('session_date', '>=', $start->toDateString())
            ->whereDate('session_date', '<=', $end->toDateString())
            ->whereNotNull('finalized_at')
            ->whereNotNull('final_start_at')
            ->whereNotNull('final_end_at')
            ->whereColumn('final_end_at', '>', 'final_start_at')
            ->get(['id', 'employee_id', 'session_date', 'final_start_at', 'final_end_at'])
            ->groupBy(fn (OvertimeRequest $item): string => $item->employee_id.'_'.$item->session_date->toDateString())
            ->map(fn (Collection $items): int => (int) $items->sum(
                fn (OvertimeRequest $item): int => (int) $item->final_start_at->diffInMinutes($item->final_end_at, true),
            ));
    }

    /** @return list<string> */
    private function allDetailHeadings(): array
    {
        return [
            'ID Pegawai', 'Nomor Pegawai', 'Nama Pegawai', 'Tanggal Laporan (WITA)', 'Status Akhir',
            'Total Durasi', 'Total Lembur Final',
            'Waktu Asli Clock In (WITA)', 'Waktu Asli Clock Out (WITA)', 'Detail Sesi (WITA)', 'Event Lain (efektif / asli, WITA)', 'Jenis Kerja',
            'Kode Client', 'Client', 'Kode Project', 'Project', 'Location', 'Sumber Data Administrasi',
            'Status Koreksi', 'Catatan Absensi / Koreksi / Status',
            ...$this->eventHeadings('Clock In'),
            ...$this->eventHeadings('Clock Out'),
        ];
    }

    /** @return list<string> */
    private function eventHeadings(string $label): array
    {
        return [
            "Alamat {$label} (Snapshot)", "Latitude {$label}", "Longitude {$label}", "Accuracy {$label} (m)",
            "Peta {$label}", "Status GPS {$label}", "Status Alamat {$label}", "Status Foto {$label}", "Foto {$label}",
        ];
    }

    /**
     * @param  list<string>  $headings
     * @return list<string>
     */
    private function withoutOvertime(array $headings, bool $includeOvertime): array
    {
        return $includeOvertime ? $headings : array_values(array_diff($headings, ['Total Lembur Final']));
    }
}
