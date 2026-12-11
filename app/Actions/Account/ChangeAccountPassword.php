<?php

namespace App\Actions\Account;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Support\Mail\MailDateTime;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ChangeAccountPassword
{
    /** Simpan kata sandi baru, cabut sesi perangkat lain, dan kirim pemberitahuan. */
    public function handle(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->forceFill([
                'password' => $newPassword,
                'remember_token' => Str::random(60),
            ])->save();

            Auth::logoutOtherDevices($newPassword);

            AuditLog::record($user, 'account.password.changed');
        });

        try {
            $user->notify(new AccountSecurityNotification(
                subject: 'Kata sandi akun SanMal Calibration diubah',
                message: 'Kata sandi akun SanMal Calibration Anda baru saja diubah. Seluruh sesi pada perangkat lain telah dicabut.',
                occurredAt: MailDateTime::format(now()),
            ));
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Account password-change security notification could not be sent.', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);
        }
    }
}
