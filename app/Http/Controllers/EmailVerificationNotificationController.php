<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController as FortifyEmailVerificationNotificationController;
use Laravel\Fortify\Http\Responses\RedirectAsIntended;
use Throwable;

class EmailVerificationNotificationController extends FortifyEmailVerificationNotificationController
{
    /**
     * Send a new email verification notification with safe failure handling.
     */
    public function store(Request $request): mixed
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $request->wantsJson()
                ? new JsonResponse('', 204)
                : app(RedirectAsIntended::class, ['name' => 'email-verification']);
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Email verification notification could not be sent.', [
                'user_id' => $request->user()->getAuthIdentifier(),
                'exception' => $exception::class,
            ]);

            return $request->wantsJson()
                ? new JsonResponse(['message' => __('Tautan verifikasi gagal dikirim. Silakan coba kembali nanti.')], 503)
                : back()->withErrors(['email' => __('Tautan verifikasi gagal dikirim. Silakan coba kembali nanti.')]);
        }

        return app(EmailVerificationNotificationSentResponse::class);
    }
}
