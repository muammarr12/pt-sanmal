<?php

namespace App\Notifications;

use App\Models\ExportRequest;
use Illuminate\Notifications\Notification;

class ExportReadyNotification extends Notification
{
    public function __construct(
        public readonly ExportRequest $exportRequest,
        public readonly bool $succeeded = true,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        if ($this->succeeded) {
            return [
                'title' => 'File export siap diunduh',
                'message' => $this->exportRequest->title.' telah selesai diproses ('.($this->exportRequest->humanFileSize() ?? 'XLSX').'). Tersedia di Riwayat Export selama '.ExportRequest::RETENTION_DAYS.' hari.',
                'type' => 'export_ready',
                'export_request_id' => $this->exportRequest->uuid,
                'url' => route('ekspor.index'),
            ];
        }

        return [
            'title' => 'Export gagal diproses',
            'message' => $this->exportRequest->title.' gagal dibuat. Persempit rentang tanggal atau filter lalu coba lagi.',
            'type' => 'export_failed',
            'export_request_id' => $this->exportRequest->uuid,
            'url' => route('ekspor.index'),
        ];
    }
}
