<?php

namespace App\Events;

use App\Models\AttendanceRecord;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * @property-read AttendanceRecord $record
 */
class AttendanceRecorded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly AttendanceRecord $record,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
     */
    public function broadcastOn(): Channel
    {
        return new PrivateChannel("attendance.{$this->record->employee_id}");
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'record_id' => $this->record->id,
            'type' => $this->record->type->value,
            'work_type' => $this->record->work_type?->value,
            'recorded_at' => $this->record->recorded_at?->toISOString(),
            'attendance_date' => $this->record->attendance_date,
            'status' => $this->record->type->label(),
            'employee_id' => $this->record->employee_id,
        ];
    }
}
