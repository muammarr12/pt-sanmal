<?php

namespace App\Events;

use App\Enums\AttendanceCorrectionStatus;
use App\Models\AttendanceCorrection;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * @property-read AttendanceCorrection $correction
 */
class AttendanceCorrected implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly AttendanceCorrection $correction,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
     */
    public function broadcastOn(): Channel
    {
        return new PrivateChannel("attendance.{$this->correction->employee_id}");
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'correction_id' => $this->correction->id,
            'status' => $this->correction->status->value,
            'status_label' => $this->correction->status->label(),
            'reason' => $this->correction->reason,
            'review_note' => $this->correction->review_note,
            'reviewed_at' => $this->correction->reviewed_at?->toISOString(),
            'employee_id' => $this->correction->employee_id,
        ];
    }

    /**
     * Determine if this event should broadcast.
     */
    public function broadcastWhen(): bool
    {
        return $this->correction->status === AttendanceCorrectionStatus::Approved;
    }
}
