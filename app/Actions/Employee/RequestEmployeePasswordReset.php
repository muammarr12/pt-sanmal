<?php

namespace App\Actions\Employee;

use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class RequestEmployeePasswordReset
{
    public function handle(string $email): void
    {
        $email = Str::lower(trim($email));

        $allowed = RateLimiter::attempt(
            'password-reset-request:'.hash('sha256', $email.'|'.request()->ip()),
            3,
            fn (): bool => true,
            3600,
        );

        if (! $allowed) {
            return;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user || ! $user->is_active || $user->must_change_password || ! in_array($user->role, [UserRole::Employee, UserRole::Admin], true)) {
            return;
        }

        DB::transaction(function () use ($user, $email): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (
                $lockedUser->email !== $email
                || ! $lockedUser->is_active
                || $lockedUser->must_change_password
                || ! in_array($lockedUser->role, [UserRole::Employee, UserRole::Admin], true)
            ) {
                return;
            }

            $pending = PasswordResetRequest::query()
                ->where('user_id', $lockedUser->id)
                ->where('status', PasswordResetRequestStatus::Pending)
                ->lockForUpdate()
                ->exists();

            if ($pending) {
                return;
            }

            $request = PasswordResetRequest::create([
                'user_id' => $lockedUser->id,
                'status' => PasswordResetRequestStatus::Pending,
            ]);

            AuditLog::record($lockedUser, 'password_reset.requested', null, [
                'request_id' => $request->id,
            ]);
        });
    }
}
