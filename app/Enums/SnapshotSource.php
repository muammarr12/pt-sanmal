<?php

namespace App\Enums;

enum SnapshotSource: string
{
    case ClockIn = 'clock_in';
    case Attendance = 'attendance';
    case MigrationBackfill = 'migration_backfill';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::ClockIn => 'Clock In',
            self::Attendance => 'Absensi',
            self::MigrationBackfill => 'Backfill Migrasi',
            self::Correction => 'Koreksi absensi',
        };
    }
}
