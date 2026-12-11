<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ResendAccountVerification
{
    /**
     * Kirim ulang tautan verifikasi dengan kuota yang sama seperti Fortify.
     *
     * @return string 'sent' | 'throttled' | 'failed'
     */
    public function handle(User $user): string
    {
        try {
            // Match Fortify's named limiter key so both resend paths share one quota.
            $sent = RateLimiter::attempt(
                md5('verification'.$user->getAuthIdentifier()),
                3,
                function () use ($user): bool {
                    $user->sendEmailVerificationNotification();

                    return true;
                },
                3600,
            );
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Email verification resend could not be sent.', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);

            return 'failed';
        }

        return $sent ? 'sent' : 'throttled';
    }
}
