<?php

namespace App\Actions\Employee\Administration;

use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Notifications\PasswordResetApprovedNotification;
use App\Support\Mail\MailDateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ApprovePasswordReset
{
    public function handle(PasswordResetRequest $passwordResetRequest, User $reviewer, ?string $note = null): bool
    {
        $requestId = $passwordResetRequest->id;
        $userId = $passwordResetRequest->user_id;
        $token = Str::random(64);
        $expiresAt = now()->addHours(24);

        $user = DB::transaction(function () use ($requestId, $userId, $reviewer, $note, $token, $expiresAt): User {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $request = PasswordResetRequest::query()->lockForUpdate()->findOrFail($requestId);

            abort_unless(
                $reviewer->isSuperadmin()
                    || ($reviewer->isAdmin() && $user->role === UserRole::Employee),
                403,
            );
            abort_unless($request->user_id === $user->id && $request->status === PasswordResetRequestStatus::Pending, 409, 'Permintaan reset sudah diproses.');
            abort_unless(
                $user->is_active
                    && ! $user->must_change_password
                    && in_array($user->role, [UserRole::Employee, UserRole::Admin], true),
                422,
            );

            PasswordResetRequest::query()
                ->where('user_id', $user->id)
                ->where('status', PasswordResetRequestStatus::Approved)
                ->whereNull('used_at')
                ->where('id', '!=', $request->id)
                ->update(['status' => PasswordResetRequestStatus::Expired, 'token_hash' => null, 'expires_at' => null]);

            $request->forceFill([
                'status' => PasswordResetRequestStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
                'token_hash' => hash('sha256', $token),
                'expires_at' => $expiresAt,
                'used_at' => null,
            ])->save();

            AuditLog::record($user, 'password_reset.approved', null, [
                'request_id' => $request->id,
                'expires_at' => $expiresAt->toISOString(),
            ], $reviewer->id);

            return $user;
        });

        try {
            $user->notify(new PasswordResetApprovedNotification(
                route('password-reset.show', ['token' => $token]),
                MailDateTime::format($expiresAt),
            ));

            return true;
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Approved employee password reset email could not be sent.', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);

            DB::transaction(function () use ($requestId, $user, $reviewer): void {
                PasswordResetRequest::query()->whereKey($requestId)
                    ->where('status', PasswordResetRequestStatus::Approved)
                    ->whereNull('used_at')
                    ->update([
                        'status' => PasswordResetRequestStatus::Pending,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                        'review_note' => null,
                        'token_hash' => null,
                        'expires_at' => null,
                    ]);

                AuditLog::record($user, 'password_reset.approval_notification_failed', null, [
                    'request_id' => $requestId,
                ], $reviewer->id);
            });

            return false;
        }
    }
}
