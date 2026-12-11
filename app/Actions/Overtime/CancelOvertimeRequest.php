<?php

namespace App\Actions\Overtime;

use App\Enums\OvertimeState;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\OvertimeScheduleNotification;
use Illuminate\Support\Facades\DB;

class CancelOvertimeRequest
{
    /**
     * Batalkan pengajuan lembur milik pegawai: validasi kepemilikan, transaksi,
     * resolusi notifikasi, audit log, dan notifikasi pembatalan.
     */
    public function handle(int $overtimeId, User $user): OvertimeRequest
    {
        $employee = $user->employee;
        $overtimeRequest = OvertimeRequest::findOrFail($overtimeId);
        abort_unless($employee && $overtimeRequest->employee_id === $employee->id, 404);

        return DB::transaction(function () use ($overtimeRequest, $user): OvertimeRequest {
            $locked = OvertimeRequest::query()
                ->whereKey($overtimeRequest->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
                || $locked->start_record_id !== null) {
                abort(422, 'Lembur yang sudah dikonfirmasi atau selesai tidak dapat dibatalkan.');
            }

            $old = ['state' => $locked->state->value];
            $locked->update([
                'state' => OvertimeState::Cancelled,
                'cancelled_at' => now(),
            ]);

            $user->notifications()
                ->where('data->overtime_request_id', $locked->id)
                ->get()
                ->each(function ($notification): void {
                    $data = $notification->data;
                    $data['title'] = 'Jadwal lembur dibatalkan';
                    $data['message'] = 'Pengajuan lembur ini telah dibatalkan.';
                    $data['event_status'] = 'cancelled';
                    $data['resolved_at'] = now()->toISOString();
                    $data['url'] = route('lembur.index');
                    $notification->forceFill([
                        'data' => $data,
                        'read_at' => $notification->read_at ?? now(),
                    ])->save();
                });

            $user->notify(new OvertimeScheduleNotification($locked->fresh(), 'cancelled'));

            AuditLog::record(
                auditable: $locked,
                action: 'overtime.cancelled',
                oldValues: $old,
                newValues: ['state' => $locked->state->value],
            );

            return $locked;
        });
    }
}
