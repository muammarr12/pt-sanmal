<?php

namespace App\Http\Controllers;

use App\Enums\OvertimeState;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Notifications\OvertimeScheduleNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OvertimeRequestController extends Controller
{
    public function cancel(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee && $overtimeRequest->employee_id === $employee->id, 404);

        [$user, $cancelled] = DB::transaction(function () use ($overtimeRequest): array {
            $locked = OvertimeRequest::query()->whereKey($overtimeRequest->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
                || $locked->start_record_id !== null) {
                abort(422, 'Lembur yang sudah dikonfirmasi atau selesai tidak dapat dibatalkan oleh pegawai.');
            }

            $old = ['state' => $locked->state->value, 'cancelled_at' => $locked->cancelled_at?->toISOString()];
            $locked->update([
                'state' => OvertimeState::Cancelled,
                'cancelled_at' => now(),
            ]);

            // Keep the original database notification and its created_at timestamp,
            // but resolve its action so an obsolete prompt cannot invite clock-in.
            $user = $locked->employee?->user;
            if ($user) {
                $user->notifications()
                    ->where('data->overtime_request_id', $locked->id)
                    ->get()
                    ->each(function ($notification): void {
                        $data = $notification->data;
                        $data['title'] = 'Jadwal lembur dibatalkan';
                        $data['message'] = 'Pengajuan lembur ini telah dibatalkan. Instruksi konfirmasi foto sudah tidak berlaku.';
                        $data['event_status'] = 'cancelled';
                        $data['resolved_at'] = now()->toISOString();
                        $data['url'] = route('lembur.index');

                        $notification->forceFill([
                            'data' => $data,
                            'read_at' => $notification->read_at ?? now(),
                        ])->save();
                    });
            }

            AuditLog::record(
                auditable: $locked,
                action: 'overtime.cancelled',
                oldValues: $old,
                newValues: ['state' => $locked->state->value, 'cancelled_at' => $locked->cancelled_at->toISOString()],
            );

            return [$user, $locked->fresh()];
        });

        if ($user && $cancelled) {
            $user->notify(new OvertimeScheduleNotification($cancelled, 'cancelled'));
        }

        return redirect()->route('lembur.index')
            ->with('status', 'Pengajuan lembur dibatalkan. Anda sekarang dapat melanjutkan clock-out jika sesi masih aktif.');
    }
}
