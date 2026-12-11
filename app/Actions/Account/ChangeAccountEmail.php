<?php

namespace App\Actions\Account;

use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Support\Mail\MailDateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class ChangeAccountEmail
{
    /**
     * Ganti email login, batalkan pengajuan reset yang masih berlaku, lalu
     * kirim verifikasi ke email baru dan pemberitahuan ke email lama.
     *
     * @return bool True bila tautan verifikasi berhasil dikirim.
     */
    public function handle(User $user, string $newEmail): bool
    {
        $oldEmail = $user->email;

        DB::transaction(function () use ($user, $oldEmail, $newEmail): void {
            $user->forceFill([
                'email' => $newEmail,
                'email_verified_at' => null,
            ])->save();

            PasswordResetRequest::query()
                ->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'approved'])
                ->whereNull('used_at')
                ->update([
                    'status' => 'expired',
                    'token_hash' => null,
                    'expires_at' => null,
                ]);

            AuditLog::record($user, 'account.email.changed', [
                'email' => $oldEmail,
            ], [
                'email' => $newEmail,
            ]);
        });

        $verificationSent = true;

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            $verificationSent = false;
            report($exception);
            Log::warning('Account email verification notification could not be sent.', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);
        }

        try {
            Notification::route('mail', $oldEmail)->notify(new AccountSecurityNotification(
                subject: 'Email akun SanMal Calibration diubah',
                message: 'Alamat email login akun SanMal Calibration Anda baru saja diubah menjadi '.$newEmail.'.',
                recipientName: $user->name,
                occurredAt: MailDateTime::format(now()),
            ));
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Account email-change security notification could not be sent.', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);
        }

        return $verificationSent;
    }
}
