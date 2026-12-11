<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountSecurityNotification extends Notification implements ShouldQueue
{
    public function __construct(
        public readonly string $subject,
        public readonly string $message,
        public readonly ?string $recipientName = null,
        public readonly ?string $closingLine = null,
        public readonly ?string $occurredAt = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subject)
            ->greeting('Halo '.($this->recipientName ?? $notifiable->name ?? 'Pengguna SanMal Calibration').',')
            ->line($this->message);

        if ($this->occurredAt !== null) {
            $mail->line('Waktu kejadian: '.$this->occurredAt.'.');
        }

        return $mail->line(
            $this->closingLine ?? 'Jika Anda tidak melakukan aktivitas ini, segera hubungi administrator SanMal Calibration.',
        );
    }
}
