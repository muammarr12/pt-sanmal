<?php

namespace App\Http\Controllers\Admin\Pengajuan;

use App\Actions\Leave\DecideLeaveRequest;
use App\Enums\LeaveRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminLeaveRequestController extends Controller
{
    public function show(LeaveRequest $leaveRequest): View
    {
        $leaveRequest->load(['employee.user', 'leaveType', 'decidedBy']);

        return view('pages::admin.pengajuan.show.permohonan', compact('leaveRequest'));
    }

    public function attachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        return $this->downloadAttachment($leaveRequest);
    }

    public function downloadAttachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        $user = auth()->user();

        abort_unless($user->isManager(), 403, 'Anda tidak diizinkan mengakses lampiran permohonan ini.');

        abort_unless($leaveRequest->attachment_path !== null && $leaveRequest->attachment_path !== '', 404);
        abort_unless(Storage::disk('local')->exists($leaveRequest->attachment_path), 404);

        return Storage::disk('local')->download($leaveRequest->attachment_path);
    }

    public function decide(Request $request, LeaveRequest $leaveRequest, DecideLeaveRequest $action): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $action->handle(
            leaveRequest: $leaveRequest,
            reviewer: $request->user(),
            decision: LeaveRequestStatus::from($validated['decision']),
            decisionNote: $validated['decision_note'] ?? null,
        );

        return redirect()->route('admin.permohonan.show', $leaveRequest)
            ->with('status', 'Keputusan permohonan berhasil disimpan.');
    }
}
