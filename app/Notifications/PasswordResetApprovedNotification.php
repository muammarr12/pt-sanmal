<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetApprovedNotification extends Notification
{
    public function __construct(
        public readonly string $resetUrl,
        public readonly string $expiresAt,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Permintaan reset kata sandi SanMal Calibration disetujui')
            ->greeting('Halo '.($notifiable->name ?? 'Pengguna SanMal Calibration').',')
            ->line('Permintaan reset kata sandi akun SanMal Calibration Anda telah disetujui oleh administrator.')
            ->line('Klik tombol di bawah ini untuk membuat kata sandi baru. Tautan ini hanya dapat digunakan satu kali.')
            ->action('Buat Kata Sandi Baru', $this->resetUrl)
            ->line('Tautan berlaku sampai '.$this->expiresAt.'.')
            ->line('Jika Anda tidak mengajukan permintaan ini, segera hubungi administrator SanMal Calibration.');
    }
}
