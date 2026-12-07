<?php

namespace App\Actions\Attendance;

use App\Models\AttendanceRecord;

final class AttendanceCorrectionOutcome
{
    /**
     * @param  array<string, bool>|null  $summary  Ringkasan efek samping yang sudah dihitung handler sendiri.
     */
    public function __construct(
        public readonly ?AttendanceRecord $anchor = null,
        public readonly ?AttendanceRecord $generatedClockOut = null,
        public readonly ?AttendanceRecord $targetRecord = null,
        public readonly ?array $summary = null,
    ) {}
}
