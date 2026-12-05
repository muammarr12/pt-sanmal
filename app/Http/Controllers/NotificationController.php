<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Notifications\ExportReadyNotification;
use App\Notifications\OvertimeScheduleNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        return view('pages::notifikasi.index', compact('notifications'));
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $deletedCount = $request->user()->notifications()->delete();

        return to_route('notifikasi.index')->with(
            'status',
            $deletedCount > 0
                ? __('Semua notifikasi telah dihapus dari inbox.')
                : __('Inbox notifikasi sudah kosong.'),
        );
    }

    public function read(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        abort_unless($notification->notifiable_id === $request->user()->getKey()
            && $notification->notifiable_type === $request->user()->getMorphClass(), 404);

        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;
        $target = is_string($url)
            && parse_url($url, PHP_URL_HOST) === parse_url(url('/'), PHP_URL_HOST)
            ? $url
            : $this->resolveTargetUrl($notification, $request->user());

        return redirect()->to($target);
    }

    private function resolveTargetUrl(DatabaseNotification $notification, User $user): string
    {
        $data = $notification->data;
        $dataType = is_string($data['type'] ?? null) ? $data['type'] : '';
        $notificationType = (string) $notification->type;
        $isManager = $user->isManager();

        if (
            $notificationType === AttendanceCorrectedNotification::class
            || $dataType === 'attendance_corrected'
            || str_starts_with($notificationType, 'attendance.finding')
            || str_starts_with($dataType, 'attendance.finding')
        ) {
            $date = is_string($data['attendance_date'] ?? null) ? $data['attendance_date'] : null;

            return $isManager
                ? ($date !== null ? route('admin.rekap-harian', ['date' => $date]) : route('admin.kehadiran'))
                : ($date !== null ? route('riwayat-absensi.index', ['from' => $date, 'to' => $date]) : route('riwayat-absensi.index'));
        }

        if (str_starts_with($notificationType, 'attendance_correction.') || str_starts_with($dataType, 'attendance_correction.')) {
            return $isManager
                ? route('admin.pengajuan', ['tab' => 'koreksi-absensi', 'status' => 'pending'])
                : route('riwayat-absensi.index');
        }

        if (str_starts_with($notificationType, 'leave.') || str_starts_with($dataType, 'leave.')) {
            return $isManager
                ? route('admin.pengajuan', ['tab' => 'permohonan', 'status' => 'pending'])
                : route('permohonan.index');
        }

        if (
            $notificationType === OvertimeScheduleNotification::class
            || str_starts_with($notificationType, 'overtime.')
            || str_starts_with($dataType, 'overtime.')
        ) {
            if ($isManager && ($notificationType === 'overtime.pending' || $dataType === 'overtime.pending')) {
                return route('admin.pengajuan', ['tab' => 'lembur', 'status' => 'pending']);
            }

            return in_array($data['event'] ?? null, ['reminder', 'due'], true)
                ? route('absensi')
                : route('lembur.index');
        }

        if (str_starts_with($notificationType, 'password_reset.') || str_starts_with($dataType, 'password_reset.')) {
            return $isManager
                ? route('admin.pengajuan', ['tab' => 'reset-password', 'status' => 'pending'])
                : route('security.edit');
        }

        if (
            $notificationType === ExportReadyNotification::class
            || in_array($dataType, ['export_ready', 'export_failed'], true)
        ) {
            return route('ekspor.index');
        }

        return route('dashboard');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return to_route('notifikasi.index')->with('status', 'Semua notifikasi ditandai telah dibaca.');
    }
}
