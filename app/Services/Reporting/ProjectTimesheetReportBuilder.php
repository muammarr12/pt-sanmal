<?php

namespace App\Services\Reporting;

use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Exports\ReportDateCell;
use App\Exports\ReportNumberCell;
use App\Exports\ReportSheet;
use App\Exports\ReportWorkbook;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\Project;
use App\Support\Attendance\AttendanceDateFilter;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun workbook timesheet khusus satu proyek (RekapTeknisi + DetailKehadiran)
 * untuk keperluan billing klien, berita acara pekerjaan, dan evaluasi proyek.
 */
final class ProjectTimesheetReportBuilder
{
    private const SUMMARY_HEADINGS = [
        'Kode Proyek',
        'Nama Proyek',
        'Client',
        'Lokasi Site',
        'Nomor Pegawai',
        'Nama Pegawai',
        'Jabatan',
        'Hari Tugas',
        'Sesi Lengkap',
        'Sesi Belum Lengkap',
        'Total Jam Kerja',
        'Total Jam (Desimal)',
        'Total Lembur Final',
        'Jam Lembur (Desimal)',
    ];

    private const DETAIL_HEADINGS = [
        'Tanggal (WITA)',
        'Nomor Pegawai',
        'Nama Pegawai',
        'Jenis Kerja',
        'Clock In (WITA)',
        'Clock Out (WITA)',
        'Durasi Kerja',
        'Alamat Clock In',
        'Peta Clock In',
        'Alamat Clock Out',
        'Peta Clock Out',
        'Catatan',
    ];

    public function build(Project $project, ?Carbon $start = null, ?Carbon $end = null): ReportWorkbook
    {
        $project->loadMissing(['client', 'location']);
        $timezone = (string) config('sanmal.reporting_timezone');

        $query = AttendanceRecord::query()
            ->where('project_id', $project->id)
            ->with(['employee.user', 'employee.title', 'approvedCorrection'])
            ->orderBy('recorded_at');

        if ($start !== null || $end !== null) {
            AttendanceDateFilter::applyInTimezone(
                $query,
                $start?->toDateString(),
                $end?->toDateString(),
                $timezone,
            );
        }

        /** @var Collection<int, AttendanceRecord> $records */
        $records = $query->get();

        $employeeIds = $records->pluck('employee_id')->unique()->values()->all();
        $overtimeByEmployeeDate = empty($employeeIds)
            ? collect()
            : OvertimeRequest::query()
                ->whereIn('employee_id', $employeeIds)
                ->when($start !== null, fn ($q) => $q->whereDate('session_date', '>=', $start->toDateString()))
                ->when($end !== null, fn ($q) => $q->whereDate('session_date', '<=', $end->toDateString()))
                ->whereNotNull('finalized_at')
                ->whereNotNull('final_start_at')
                ->whereNotNull('final_end_at')
                ->whereColumn('final_end_at', '>', 'final_start_at')
                ->get(['employee_id', 'session_date', 'final_start_at', 'final_end_at'])
                ->groupBy(fn (OvertimeRequest $item): string => $item->employee_id.'_'.$item->session_date->toDateString())
                ->map(fn (Collection $items): int => (int) $items->sum(
                    fn (OvertimeRequest $item): int => (int) $item->final_start_at->diffInMinutes($item->final_end_at, true),
                ));

        $sessions = $records->groupBy(
            fn (AttendanceRecord $record): int => (int) ($record->session_anchor_id ?? $record->id),
        );

        /** @var array<int, array{employee: Employee, dates: array<string, bool>, complete: int, incomplete: int, work_minutes: int, overtime_minutes: int}> $summaryMap */
        $summaryMap = [];
        $detailRows = [];
        $overtimeCountedKeys = [];

        foreach ($sessions as $sessionEvents) {
            /** @var AttendanceRecord|null $firstEvent */
            $firstEvent = $sessionEvents->first();
            $employee = $firstEvent?->employee;

            if ($employee === null) {
                continue;
            }

            $in = $sessionEvents->first(fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockIn);
            $out = $sessionEvents->first(fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockOut);

            $anchor = $in ?? $firstEvent;
            $dateString = $anchor->effectiveAttendanceDate();

            if (! isset($summaryMap[$employee->id])) {
                $summaryMap[$employee->id] = [
                    'employee' => $employee,
                    'dates' => [],
                    'complete' => 0,
                    'incomplete' => 0,
                    'work_minutes' => 0,
                    'overtime_minutes' => 0,
                ];
            }

            $summaryMap[$employee->id]['dates'][$dateString] = true;

            $overtimeKey = $employee->id.'_'.$dateString;
            if (! isset($overtimeCountedKeys[$overtimeKey])) {
                $overtimeCountedKeys[$overtimeKey] = true;
                $summaryMap[$employee->id]['overtime_minutes'] += (int) ($overtimeByEmployeeDate->get($overtimeKey) ?? 0);
            }

            $durationMinutes = null;
            if ($in !== null && $out !== null) {
                $diff = $in->effectiveRecordedAt()?->diffInMinutes($out->effectiveRecordedAt(), false);
                if ($diff !== null && $diff > 0) {
                    $durationMinutes = (int) $diff;
                    $summaryMap[$employee->id]['work_minutes'] += $durationMinutes;
                }
                $summaryMap[$employee->id]['complete']++;
            } else {
                $summaryMap[$employee->id]['incomplete']++;
            }

            $notes = $sessionEvents->pluck('notes')->filter()->unique()->implode(' | ');
            if ($sessionEvents->contains(fn (AttendanceRecord $event): bool => $event->approvedCorrection !== null || $event->source === AttendanceRecordSource::Correction)) {
                $notes = $notes === '' ? 'Jam dikoreksi' : $notes.' | Jam dikoreksi';
            }
            $inMapUrl = $in !== null ? ReportCell::mapUrl($in->latitude, $in->longitude) : null;
            $outMapUrl = $out !== null ? ReportCell::mapUrl($out->latitude, $out->longitude) : null;

            $detailRows[] = [
                new ReportDateCell(Carbon::parse($dateString)),
                ReportCell::text($employee->employee_number),
                ReportCell::text($employee->user?->name ?? 'Pegawai #'.$employee->id),
                ReportCell::text($anchor->work_type->label()),
                $in?->effectiveRecordedAt() ? $in->effectiveRecordedAt()->copy()->setTimezone($timezone)->format('H:i:s') : ReportCell::BLANK,
                $out?->effectiveRecordedAt() ? $out->effectiveRecordedAt()->copy()->setTimezone($timezone)->format('H:i:s') : ReportCell::BLANK,
                ReportCell::duration($durationMinutes),
                $in !== null ? ReportCell::text($in->address_snapshot) : ReportCell::BLANK,
                $inMapUrl ?? ReportCell::BLANK,
                $out !== null ? ReportCell::text($out->address_snapshot) : ReportCell::BLANK,
                $outMapUrl ?? ReportCell::BLANK,
                ReportCell::text($notes),
            ];
        }

        $summaryRows = [];
        foreach ($summaryMap as $entry) {
            $employee = $entry['employee'];
            $workMinutes = $entry['work_minutes'];
            $overtimeMinutes = $entry['overtime_minutes'];

            $summaryRows[] = [
                ReportCell::text($project->code),
                ReportCell::text($project->name),
                ReportCell::text($project->client?->name),
                ReportCell::text($project->location?->name),
                ReportCell::text($employee->employee_number),
                ReportCell::text($employee->user?->name ?? 'Pegawai #'.$employee->id),
                ReportCell::text($employee->positionLabel() ?? $employee->title?->name),
                new ReportNumberCell(count($entry['dates'])),
                new ReportNumberCell($entry['complete']),
                new ReportNumberCell($entry['incomplete']),
                ReportCell::duration($workMinutes),
                new ReportNumberCell(round($workMinutes / 60, 2), '#,##0.00'),
                ReportCell::duration($overtimeMinutes),
                new ReportNumberCell(round($overtimeMinutes / 60, 2), '#,##0.00'),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('RekapTeknisi', self::SUMMARY_HEADINGS, $summaryRows),
            new ReportSheet('DetailKehadiran', self::DETAIL_HEADINGS, $detailRows, ['Peta Clock In', 'Peta Clock Out']),
        );
    }
}
