<?php

namespace App\Events;

use App\Enums\OvertimeState;
use App\Models\OvertimeRequest;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * @property-read OvertimeRequest $overtime
 */
class OvertimeApproved implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly OvertimeRequest $overtime,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
     */
    public function broadcastOn(): Channel
    {
        return new PrivateChannel("overtime.{$this->overtime->employee_id}");
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'overtime_id' => $this->overtime->id,
            'state' => $this->overtime->state->value,
            'state_label' => $this->overtime->state->label(),
            'approval_status' => $this->overtime->approval_status->value,
            'decided_at' => $this->overtime->decided_at?->toISOString(),
            'decision_note' => $this->overtime->decision_note,
            'employee_id' => $this->overtime->employee_id,
        ];
    }

    /**
     * Determine if this event should broadcast.
     */
    public function broadcastWhen(): bool
    {
        return in_array(
            $this->overtime->state,
            [
                OvertimeState::Completed,
                OvertimeState::Cancelled,
            ],
            true,
        );
    }
}
