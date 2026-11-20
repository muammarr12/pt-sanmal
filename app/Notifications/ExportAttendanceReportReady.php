<?php

namespace App\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Notification;

class ExportAttendanceReportReady extends Notification
{
    public function __construct(
        public readonly string $filePath,
        public readonly string $fileName,
        public readonly string $reportType,
        public readonly CarbonImmutable $periodStart,
        public readonly CarbonImmutable $periodEnd,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Laporan absensi siap diunduh',
            'message' => 'Export '.$this->reportType.' dari '.$this->periodStart->toDateString().' hingga '.$this->periodEnd->toDateString().' telah selesai diproses.',
            'type' => 'export_ready',
            'file_path' => $this->filePath,
            'file_name' => $this->fileName,
            'url' => route('exports.download', ['file' => basename($this->filePath)]),
        ];
    }
}
