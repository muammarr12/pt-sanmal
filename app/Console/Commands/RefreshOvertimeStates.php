<?php

namespace App\Console\Commands;

use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Notifications\OvertimeScheduleNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshOvertimeStates extends Command
{
    protected $signature = 'overtime:refresh-states';

    protected $description = 'Kirim pengingat lembur dan perbarui status saat jadwal tiba.';

    public function handle(): int
    {
        $now = now();

        OvertimeRequest::query()
            ->where('state', OvertimeState::Scheduled)
            ->where('approval_status', '!=', OvertimeApprovalStatus::Rejected)
            ->where('scheduled_start_at', '>', $now)
            ->where('scheduled_start_at', '<=', $now->copy()->addMinutes(15))
            ->whereNull('reminder_sent_at')
            ->orderBy('id')
            ->chunkById(100, function ($requests): void {
                foreach ($requests as $request) {
                    $notifiable = DB::transaction(function () use ($request): ?OvertimeRequest {
                        $locked = OvertimeRequest::query()
                            ->whereKey($request->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $locked
                            || $locked->state !== OvertimeState::Scheduled
                            || $locked->approval_status === OvertimeApprovalStatus::Rejected
                            || $locked->reminder_sent_at !== null
                            || $locked->scheduled_start_at->lte(now())
                            || $locked->scheduled_start_at->gt(now()->addMinutes(15))) {
                            return null;
                        }

                        $locked->update(['reminder_sent_at' => now()]);

                        AuditLog::record(
                            auditable: $locked,
                            action: 'overtime.reminder_sent',
                            newValues: ['reminder_sent_at' => $locked->reminder_sent_at?->toISOString()],
                        );

                        return $locked->loadMissing('employee.user');
                    });

                    $notifiable?->employee?->user?->notify(new OvertimeScheduleNotification($notifiable, 'reminder'));
                }
            });

        OvertimeRequest::query()
            ->whereIn('state', [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto])
            ->where('approval_status', '!=', OvertimeApprovalStatus::Rejected)
            ->where('scheduled_start_at', '<=', now())
            ->whereNull('start_due_notified_at')
            ->whereNull('start_record_id')
            ->orderBy('id')
            ->chunkById(100, function ($requests): void {
                foreach ($requests as $request) {
                    $notifiable = DB::transaction(function () use ($request): ?OvertimeRequest {
                        $locked = OvertimeRequest::query()
                            ->whereKey($request->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $locked
                            || ! in_array($locked->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
                            || $locked->approval_status === OvertimeApprovalStatus::Rejected
                            || $locked->scheduled_start_at->isFuture()
                            || $locked->start_due_notified_at !== null
                            || $locked->start_record_id !== null) {
                            return null;
                        }

                        $oldState = $locked->state->value;
                        $locked->update([
                            'state' => OvertimeState::AwaitingPhoto,
                            'start_due_notified_at' => now(),
                        ]);

                        AuditLog::record(
                            auditable: $locked,
                            action: 'overtime.schedule_reached',
                            oldValues: ['state' => $oldState],
                            newValues: [
                                'state' => $locked->state->value,
                                'start_due_notified_at' => $locked->start_due_notified_at?->toISOString(),
                            ],
                        );

                        return $locked->loadMissing('employee.user');
                    });

                    $notifiable?->employee?->user?->notify(new OvertimeScheduleNotification($notifiable, 'due'));
                }
            });

        return self::SUCCESS;
    }
}
