<?php

namespace App\Services\Reporting;

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceExportProfile;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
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
 * Menyusun workbook absensi sesuai profil halaman:
 * - AdminDailyRecapDay (/admin/rekap-harian mode hari): Detail (+ foto inline jika aktif)
 * - AdminDailyRecapPeriod (/admin/rekap-harian mode bulan/rentang): Ringkasan + Detail (+ foto inline) + Lembur + Izin
 * - EmployeeHistory (/riwayat-absensi): RingkasanSaya + RiwayatHarian (+ BuktiKehadiran jika foto/bukti aktif)
 */
class AttendanceReportBuilder
{
    private const SUMMARY_HEADINGS = [
        'ID Pegawai', 'Nomor Pegawai', 'Nama Pegawai', 'Tanggal Laporan', 'Status Akhir',
        'Jenis Izin/Cuti', 'Zona Waktu', 'Clock In Efektif', 'Clock Out Efektif', 'Total Durasi', 'Total Lembur Final',
        'Jenis Kerja', 'Status Koreksi',
    ];

    /** @var list<string> */
    private array $detailHeadings = [];

    private float $statusDurationMs = 0;

    private float $rowAssemblyDurationMs = 0;

    private int $primaryRowCount = 0;

    public function __construct(
        private readonly DailyAttendanceStatusService $statusService,
        private readonly AttendanceReportSupplementarySheets $supplementarySheets,
        private readonly AttendanceReportRowBuilder $rowBuilder,
        private readonly EmployeePayrollSummaryCollector $payrollSummaryCollector,
    ) {}

    public function primaryRowCount(): int
    {
        return $this->primaryRowCount;
    }

    /**
     * @param  Builder<Employee>  $employeesQuery
     * @param  ?string  $reportingTimezone  Sama dengan parameter DailyAttendanceStatusService (null = tanggal absensi tersimpan).
     * @param  ?bool  $skipNoRecord  Override perilaku skip no_record; null mengikuti profil.
     */
    public function build(
        Builder $employeesQuery,
        Carbon $start,
        Carbon $end,
        ?string $reportingTimezone = null,
        AttendanceFilterData $filters = new AttendanceFilterData,
        bool $includeOvertime = true,
        ?bool $skipNoRecord = null,
        bool $includePhotos = false,
        ?AttendanceExportProfile $profile = null,
    ): ReportWorkbook {
        $profile ??= AttendanceExportProfile::AdminDailyRecapPeriod;
        $skipNoRecord ??= $profile->skipNoRecord();

        $collectEvidence = $profile->supportsEvidenceSheet() && $includePhotos;
        $collectInlinePhotos = $profile->supportsInlinePhotos() && $includePhotos;
        $collectPayrollOrSelfSummary = $profile->includePayrollSummary() || $profile->includeEmployeeSelfSummary();

        $this->statusDurationMs = 0;
        $this->rowAssemblyDurationMs = 0;
        $this->primaryRowCount = 0;

        if ($profile === AttendanceExportProfile::EmployeeHistory) {
            $summaryHeadings = $this->withoutOvertime(self::SUMMARY_HEADINGS, $includeOvertime);

            if (! $collectEvidence) {
                $summaryHeadings = [...$summaryHeadings, 'Peta Clock In', 'Peta Clock Out'];
            }
        } else {
            $summaryHeadings = $this->adminDetailHeadings($collectInlinePhotos, $includeOvertime);
        }

        $this->detailHeadings = $this->withoutOvertime($this->allDetailHeadings(), $includeOvertime);
        $this->rowBuilder->begin($this->detailHeadings, $includePhotos, $collectEvidence, $collectInlinePhotos);
        $this->payrollSummaryCollector->reset();

        $buildStartedAt = hrtime(true);
        $recordFilter = new AttendanceRecordFilter($filters);
        $includedEmployeeIds = [];
        $lastMonth = $end->copy()->startOfMonth();

        // Rentang diproses per bulan agar memori status harian tetap terbatas.
        for ($month = $start->copy()->startOfMonth(); $month->lte($lastMonth); $month->addMonth()) {
            $rangeStart = $month->copy()->max($start);
            $rangeEnd = $month->copy()->endOfMonth()->min($end);

            (clone $employeesQuery)->with(['user', 'title'])->orderBy('id')->chunkById(100, function (Collection $employees) use (
                $rangeStart, $rangeEnd, $reportingTimezone, $recordFilter, $includeOvertime, $skipNoRecord, $collectPayrollOrSelfSummary, $summaryHeadings, &$includedEmployeeIds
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
                        $dayOvertimeMinutes = $overtime->get($employee->id.'_'.$date);
                        $workMinutes = $this->rowBuilder->appendDay($employee, $date, $daily, $dayOvertimeMinutes, $includeOvertime, $summaryHeadings);
                        $this->rowAssemblyDurationMs += (hrtime(true) - $rowStartedAt) / 1_000_000;

                        if ($collectPayrollOrSelfSummary) {
                            $this->payrollSummaryCollector->recordDay($employee, $daily, $workMinutes, $includeOvertime ? $dayOvertimeMinutes : null);
                        }
                    }
                }
            });
        }

        $this->primaryRowCount = count($this->rowBuilder->summaryRows());

        if ($profile === AttendanceExportProfile::EmployeeHistory) {
            $primarySheet = new ReportSheet(
                $profile->primarySheetTitle(),
                $summaryHeadings,
                $this->rowBuilder->summaryRows(),
                ! $collectEvidence ? ['Peta Clock In', 'Peta Clock Out'] : [],
            );
        } else {
            $primarySheet = new ReportSheet(
                $profile->primarySheetTitle(),
                $summaryHeadings,
                $this->rowBuilder->summaryRows(),
                [],
                $collectInlinePhotos ? $this->rowBuilder->drawings() : [],
                $collectInlinePhotos ? ['Foto Masuk', 'Foto Pulang'] : [],
            );
        }

        $sheets = match ($profile) {
            AttendanceExportProfile::AdminDailyRecapDay => [$primarySheet],
            AttendanceExportProfile::AdminDailyRecapPeriod => [
                $this->payrollSummaryCollector->buildSheet(),
                $primarySheet,
                ...$this->supplementarySheets->build(array_values($includedEmployeeIds), $start, $end),
            ],
            AttendanceExportProfile::EmployeeHistory => array_values(array_filter([
                $this->payrollSummaryCollector->buildEmployeeSelfSheet($start, $end),
                $primarySheet,
                $collectEvidence ? new ReportSheet(
                    $profile->evidenceSheetTitle(),
                    $this->detailHeadings,
                    $this->rowBuilder->detailRows(),
                    ['Peta Clock In', 'Peta Clock Out'],
                    $this->rowBuilder->drawings(),
                    ['Foto Clock In', 'Foto Clock Out'],
                ) : null,
            ])),
        };

        Log::info('Attendance report workbook prepared.', [
            'profile' => $profile->value,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'status_duration_ms' => round($this->statusDurationMs, 2),
            'row_assembly_duration_ms' => round($this->rowAssemblyDurationMs, 2),
            'photo_processing_duration_ms' => round($this->rowBuilder->photoProcessingDurationMs(), 2),
            'photo_attempts' => $this->rowBuilder->photoAttempts(),
            'photos_embedded' => $this->rowBuilder->photoCount(),
            'primary_rows' => $this->primaryRowCount,
            'build_duration_ms' => round((hrtime(true) - $buildStartedAt) / 1_000_000, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1_048_576, 2),
        ]);

        return new ReportWorkbook(...$sheets);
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
            ->where('approval_status', '!=', OvertimeApprovalStatus::Rejected)
            ->where('state', '!=', OvertimeState::Cancelled)
            ->whereNotNull('finalized_at')
            ->whereNotNull('final_start_at')
            ->whereNotNull('final_end_at')
            ->whereColumn('final_end_at', '>', 'final_start_at')
            ->get(['id', 'employee_id', 'session_date', 'final_start_at', 'final_end_at'])
            ->groupBy(fn (OvertimeRequest $item): string => $item->employee_id.'_'.($item->session_date?->toDateString() ?? ''))
            ->map(fn (Collection $items): int => (int) $items->sum(
                fn (OvertimeRequest $item): int => ($item->final_start_at !== null && $item->final_end_at !== null)
                    ? (int) $item->final_start_at->diffInMinutes($item->final_end_at, true)
                    : 0,
            ));
    }

    /** @return list<string> */
    private function adminDetailHeadings(bool $includePhotos, bool $includeOvertime): array
    {
        return [
            'Nomor Pegawai',
            'Nama Pegawai',
            'Tanggal',
            'Status',
            'Masuk',
            'Pulang',
            'Durasi',
            ...($includeOvertime ? ['Lembur'] : []),
            'Alamat',
            ...($includePhotos ? ['Foto Masuk', 'Foto Pulang'] : []),
            'Catatan',
        ];
    }

    /** @return list<string> */
    private function allDetailHeadings(): array
    {
        return [
            'ID Pegawai', 'Nomor Pegawai', 'Nama Pegawai', 'Tanggal Laporan', 'Status Akhir',
            'Zona Waktu', 'Total Durasi', 'Total Lembur Final',
            'Waktu Asli Clock In', 'Waktu Asli Clock Out', 'Detail Sesi', 'Event Lain (efektif / asli)', 'Jenis Kerja',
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
