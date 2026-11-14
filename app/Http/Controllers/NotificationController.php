<?php

namespace App\Http\Controllers;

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

        return view('pages::notifications.index', compact('notifications'));
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $deletedCount = $request->user()->notifications()->delete();

        return to_route('notifications.index')->with(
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

        $url = $notification->data['url'] ?? route('dashboard');
        $target = is_string($url)
            && parse_url($url, PHP_URL_HOST) === parse_url(url('/'), PHP_URL_HOST)
            ? $url
            : route('dashboard');

        return redirect()->to($target);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return to_route('notifications.index')->with('status', 'Semua notifikasi ditandai telah dibaca.');
    }
}
