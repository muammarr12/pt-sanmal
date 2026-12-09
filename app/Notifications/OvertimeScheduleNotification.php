<?php

namespace App\Notifications;

use App\Models\OvertimeRequest;
use Illuminate\Notifications\Notification;

class OvertimeScheduleNotification extends Notification
{
    public function __construct(
        public readonly OvertimeRequest $overtimeRequest,
        public readonly string $event,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $message = match ($this->event) {
            'reminder' => 'Lembur Anda dijadwalkan sekitar 15 menit lagi. Siapkan diri dan perangkat untuk konfirmasi foto.',
            'due' => 'Jadwal lembur Anda telah tiba. Ambil foto Absen Lembur untuk mengonfirmasi pelaksanaan.',
            'cancelled' => 'Pengajuan lembur ini telah dibatalkan. Anda tidak perlu lagi melakukan konfirmasi foto untuk jadwal ini.',
            'approved' => 'Pengajuan lembur Anda telah disetujui oleh admin.',
            'rejected' => 'Pengajuan lembur Anda ditolak oleh admin. Periksa catatan keputusan di halaman lembur.',
            'actual_confirmed' => 'Waktu aktual lembur Anda telah dikonfirmasi admin dan tercatat selesai.',
            'manual_corrected' => 'Jam lembur final Anda telah disesuaikan dan ditetapkan oleh admin.',
            'photo_exception_allowed' => 'Admin mencatat pengecualian foto lembur. Anda dapat melanjutkan absensi pulang.',
            default => 'Ada pembaruan pada pengajuan lembur Anda.',
        };

        return [
            'title' => match ($this->event) {
                'reminder' => 'Pengingat lembur',
                'due' => 'Waktu lembur telah tiba',
                'cancelled' => 'Pengajuan lembur dibatalkan',
                'approved' => 'Pengajuan lembur disetujui',
                'rejected' => 'Pengajuan lembur ditolak',
                'actual_confirmed' => 'Waktu lembur dikonfirmasi',
                'manual_corrected' => 'Jam lembur disesuaikan admin',
                'photo_exception_allowed' => 'Pengecualian foto lembur dicatat',
                default => 'Pembaruan lembur',
            },
            'message' => $message,
            'event' => $this->event,
            'overtime_request_id' => $this->overtimeRequest->id,
            'scheduled_start_at' => $this->overtimeRequest->scheduled_start_at->toISOString(),
            'url' => in_array($this->event, ['reminder', 'due', 'photo_exception_allowed'], true)
                ? route('absensi')
                : route('lembur.index'),
        ];
    }
}
