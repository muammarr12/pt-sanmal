<?php

namespace App\Exports;

use App\Models\Project;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Collection;

/**
 * Ekspor direktori proyek jasa Kalibrasi & Pelatihan PT SanMal.
 */
class ProjectDirectoryExport
{
    private const HEADINGS = [
        'Kode Proyek',
        'Nama Proyek',
        'Client',
        'Kode Client',
        'Lokasi Site',
        'Jenis Layanan',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Status',
        'Terlambat',
        'Jumlah Rekam Absensi',
        'Deskripsi',
    ];

    /** @param Collection<int, Project> $projects */
    public static function workbook(Collection $projects): ReportWorkbook
    {
        $rows = [];

        foreach ($projects as $project) {
            $rows[] = [
                ReportCell::text($project->code),
                ReportCell::text($project->name),
                ReportCell::text($project->client?->name),
                ReportCell::text($project->client?->code),
                ReportCell::text($project->location?->name),
                ReportCell::text($project->project_type->label()),
                ReportCell::optionalDate($project->start_date),
                ReportCell::optionalDate($project->end_date),
                ReportCell::text($project->status->label()),
                $project->isOverdue() ? 'Ya' : 'Tidak',
                new ReportNumberCell((int) ($project->attendance_records_count ?? 0)),
                ReportCell::text($project->description),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Proyek', self::HEADINGS, $rows),
        );
    }
}
