<?php

namespace App\Http\Controllers\Admin\Pengajuan;

use App\Actions\Employee\Administration\ApprovePasswordReset;
use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminPasswordResetRequestController extends Controller
{
    public function show(Request $request, PasswordResetRequest $passwordResetRequest): View
    {
        $passwordResetRequest->load(['user.employee', 'reviewer']);
        $this->authorizeViewer($request->user(), $passwordResetRequest);

        return view('pages::admin.pengajuan.show.reset-password', compact('passwordResetRequest'));
    }

    public function decide(Request $request, PasswordResetRequest $passwordResetRequest, ApprovePasswordReset $approvePasswordReset): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        if ($validated['decision'] === 'approved') {
            return $this->approve($request, $passwordResetRequest, $approvePasswordReset);
        }

        return $this->reject($request, $passwordResetRequest);
    }

    public function approve(Request $request, PasswordResetRequest $passwordResetRequest, ApprovePasswordReset $approvePasswordReset): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);
        $reviewer = $request->user();
        $this->authorizeViewer($reviewer, $passwordResetRequest);

        $sent = $approvePasswordReset->handle($passwordResetRequest, $reviewer, $data['review_note'] ?? null);

        if (! $sent) {
            return back()->withErrors(['email' => 'Email gagal dikirim. Permintaan dikembalikan ke status menunggu agar admin dapat menyetujui kembali setelah konfigurasi email diperbaiki.']);
        }

        return back()->with('status', 'Permintaan disetujui dan tautan reset dikirim.');
    }

    public function reject(Request $request, PasswordResetRequest $passwordResetRequest): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);
        $reviewer = $request->user();
        $this->authorizeViewer($reviewer, $passwordResetRequest);

        DB::transaction(function () use ($passwordResetRequest, $request, $data): void {
            $lockedRequest = PasswordResetRequest::query()->lockForUpdate()->findOrFail($passwordResetRequest->id);
            abort_unless($lockedRequest->status === PasswordResetRequestStatus::Pending, 409, 'Permintaan reset sudah diproses.');

            $lockedRequest->forceFill([
                'status' => PasswordResetRequestStatus::Rejected,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'],
            ])->save();

            AuditLog::record($lockedRequest->user, 'password_reset.rejected', null, [
                'request_id' => $lockedRequest->id,
            ]);
        });

        return back()->with('status', 'Permintaan reset password ditolak.');
    }

    private function authorizeViewer(?User $actor, PasswordResetRequest $passwordResetRequest): void
    {
        abort_unless($actor instanceof User, 403);
        abort_unless(
            $actor->isSuperadmin()
                || ($actor->isAdmin() && $passwordResetRequest->user?->role === UserRole::Employee),
            403,
        );
    }
}
