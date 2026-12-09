<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmployeeAccountActivationNotification extends Notification
{
    public function __construct(
        public readonly string $activationUrl,
        public readonly string $expiresAt,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $accountIntro = isset($notifiable->email)
            ? 'Akun SanMal Calibration Anda ('.$notifiable->email.') siap diaktifkan.'
            : 'Akun SanMal Calibration Anda siap diaktifkan.';

        return (new MailMessage)
            ->subject('Aktivasi akun SanMal Calibration')
            ->greeting('Halo '.($notifiable->name ?? 'Pengguna SanMal Calibration').',')
            ->line($accountIntro)
            ->line('Gunakan tombol di bawah ini untuk menetapkan kata sandi dan mulai menggunakan akun Anda.')
            ->action('Aktifkan Akun', $this->activationUrl)
            ->line('Tautan ini berlaku sampai '.$this->expiresAt.'. Jika tautan sudah kedaluwarsa, minta administrator untuk mengirim ulang tautan aktivasi.')
            ->line('Jika Anda tidak mengharapkan email ini, silakan hubungi administrator SanMal Calibration.');
    }
}
