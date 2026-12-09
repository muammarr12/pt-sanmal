<?php

namespace App\Notifications;

use App\Models\AttendanceCorrection;
use App\Models\DailyStatusCorrection;
use App\Support\IndonesianDate;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Notification;

class AttendanceCorrectedNotification extends Notification
{
    public function __construct(
        public readonly DailyStatusCorrection|AttendanceCorrection|null $correction = null,
        public readonly ?string $reason = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $isDaily = $this->correction instanceof DailyStatusCorrection;
        $correction = $this->correction ?? new DailyStatusCorrection(['reason' => $this->reason]);

        $date = $correction->attendance_date instanceof \DateTimeInterface
            ? $correction->attendance_date->format('Y-m-d')
            : null;

        return [
            'title' => 'Absensi Anda dikoreksi administrator',
            'message' => $this->message($isDaily, $correction),
            'type' => 'attendance_corrected',
            'correction_type' => $isDaily ? 'status_harian' : 'stempel_absensi',
            'attendance_date' => $date,
            'corrected_at' => ($correction->reviewed_at ?? $correction->created_at)?->toISOString(),
            'reason' => $correction->reason ?? $this->reason,
            'url' => $date !== null
                ? route('riwayat-absensi.index', ['from' => $date, 'to' => $date])
                : route('riwayat-absensi.index'),
        ];
    }

    private function message(bool $isDaily, DailyStatusCorrection|AttendanceCorrection $correction): string
    {
        $formattedDate = $correction->attendance_date instanceof \DateTimeInterface
            ? IndonesianDate::format(CarbonImmutable::instance($correction->attendance_date), 'j F Y')
            : (string) $correction->attendance_date;

        if ($isDaily) {
            return 'Status kehadiran Anda pada '.$formattedDate.' telah diperbarui oleh administrator. '.$correction->reason;
        }

        return 'Waktu absensi Anda pada '.$formattedDate.' telah dikoreksi oleh administrator. '.$correction->reason;
    }
}
