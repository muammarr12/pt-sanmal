<?php

namespace App\Services\Reporting;

use App\Enums\WorkType;
use App\Exports\ReportNumberCell;
use App\Exports\ReportSheet;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Mengumpulkan agregat kehadiran, jam kerja efektif, dan lembur final per pegawai
 * untuk menghasilkan sheet RekapPegawai (Admin Payroll) atau RingkasanSaya (Karyawan).
 */
final class EmployeePayrollSummaryCollector
{
    private const HEADINGS = [
        'ID Pegawai',
        'Nomor Pegawai',
        'Nama Pegawai',
        'Jabatan',
        'Status Kepegawaian',
        'Hari Hadir',
        'Hadir Kantor',
        'Hadir Onsite',
        'Tidak Lengkap',
        'Perlu Ditinjau',
        'Izin',
        'Sakit',
        'Cuti',
        'Alpa',
        'Tanpa Catatan',
        'Total Jam Kerja',
        'Total Jam Kerja (Desimal)',
        'Total Lembur Final',
        'Total Lembur Final (Jam Desimal)',
    ];

    private const EMPLOYEE_SELF_HEADINGS = [
        'Nomor Pegawai',
        'Nama Pegawai',
        'Jabatan',
        'Periode Laporan',
        'Hari Hadir',
        'Hadir Kantor',
        'Hadir Onsite',
        'Tidak Lengkap',
        'Perlu Ditinjau',
        'Izin',
        'Sakit',
        'Cuti',
        'Total Jam Kerja',
        'Total Jam Kerja (Desimal)',
        'Total Lembur Final',
        'Total Lembur Final (Jam Desimal)',
    ];

    /**
     * @var array<int, array{
     *     employee: Employee,
     *     present: int,
     *     office: int,
     *     onsite: int,
     *     incomplete: int,
     *     needs_review: int,
     *     permission: int,
     *     sick: int,
     *     leave: int,
     *     absent: int,
     *     no_record: int,
     *     work_minutes: int,
     *     overtime_minutes: int,
     * }>
     */
    private array $aggregates = [];

    public function reset(): void
    {
        $this->aggregates = [];
    }

    /**
     * @param  array{status:string,events:Collection<int, AttendanceRecord>}  $daily
     */
    public function recordDay(Employee $employee, array $daily, ?int $workMinutes, ?int $overtimeMinutes): void
    {
        if (! isset($this->aggregates[$employee->id])) {
            $this->aggregates[$employee->id] = [
                'employee' => $employee,
                'present' => 0,
                'office' => 0,
                'onsite' => 0,
                'incomplete' => 0,
                'needs_review' => 0,
                'permission' => 0,
                'sick' => 0,
                'leave' => 0,
                'absent' => 0,
                'no_record' => 0,
                'work_minutes' => 0,
                'overtime_minutes' => 0,
            ];
        }

        $status = $daily['status'];

        if (array_key_exists($status, $this->aggregates[$employee->id])) {
            $this->aggregates[$employee->id][$status]++;
        }

        if ($status === 'present') {
            $workTypes = $daily['events']
                ->map(fn (AttendanceRecord $event): ?WorkType => $event->work_type)
                ->filter()
                ->unique();

            if ($workTypes->contains(WorkType::Office)) {
                $this->aggregates[$employee->id]['office']++;
            }

            if ($workTypes->contains(WorkType::Onsite)) {
                $this->aggregates[$employee->id]['onsite']++;
            }
        }

        if ($workMinutes !== null && $workMinutes > 0) {
            $this->aggregates[$employee->id]['work_minutes'] += $workMinutes;
        }

        if ($overtimeMinutes !== null && $overtimeMinutes > 0) {
            $this->aggregates[$employee->id]['overtime_minutes'] += $overtimeMinutes;
        }
    }

    public function buildSheet(): ReportSheet
    {
        $rows = [];

        foreach ($this->aggregates as $entry) {
            $employee = $entry['employee'];
            $workMinutes = $entry['work_minutes'];
            $overtimeMinutes = $entry['overtime_minutes'];

            $rows[] = [
                (string) $employee->id,
                ReportCell::text($employee->employee_number),
                ReportCell::text($employee->user?->name ?? 'Pegawai #'.$employee->id),
                ReportCell::text($employee->positionLabel() ?? $employee->title?->name),
                ReportCell::text($employee->employment_status?->label()),
                new ReportNumberCell($entry['present']),
                new ReportNumberCell($entry['office']),
                new ReportNumberCell($entry['onsite']),
                new ReportNumberCell($entry['incomplete']),
                new ReportNumberCell($entry['needs_review']),
                new ReportNumberCell($entry['permission']),
                new ReportNumberCell($entry['sick']),
                new ReportNumberCell($entry['leave']),
                new ReportNumberCell($entry['absent']),
                new ReportNumberCell($entry['no_record']),
                ReportCell::duration($workMinutes),
                new ReportNumberCell(round($workMinutes / 60, 2), '#,##0.00'),
                ReportCell::duration($overtimeMinutes),
                new ReportNumberCell(round($overtimeMinutes / 60, 2), '#,##0.00'),
            ];
        }

        return new ReportSheet('RekapPegawai', self::HEADINGS, $rows);
    }

    public function buildEmployeeSelfSheet(Carbon $start, Carbon $end): ReportSheet
    {
        $periodLabel = $start->format('d/m/Y').' – '.$end->format('d/m/Y');
        $rows = [];

        foreach ($this->aggregates as $entry) {
            $employee = $entry['employee'];
            $workMinutes = $entry['work_minutes'];
            $overtimeMinutes = $entry['overtime_minutes'];

            $rows[] = [
                ReportCell::text($employee->employee_number),
                ReportCell::text($employee->user?->name ?? 'Pegawai #'.$employee->id),
                ReportCell::text($employee->positionLabel() ?? $employee->title?->name),
                $periodLabel,
                new ReportNumberCell($entry['present']),
                new ReportNumberCell($entry['office']),
                new ReportNumberCell($entry['onsite']),
                new ReportNumberCell($entry['incomplete']),
                new ReportNumberCell($entry['needs_review']),
                new ReportNumberCell($entry['permission']),
                new ReportNumberCell($entry['sick']),
                new ReportNumberCell($entry['leave']),
                ReportCell::duration($workMinutes),
                new ReportNumberCell(round($workMinutes / 60, 2), '#,##0.00'),
                ReportCell::duration($overtimeMinutes),
                new ReportNumberCell(round($overtimeMinutes / 60, 2), '#,##0.00'),
            ];
        }

        return new ReportSheet('RingkasanSaya', self::EMPLOYEE_SELF_HEADINGS, $rows);
    }
}
