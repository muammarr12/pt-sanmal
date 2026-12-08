<?php

namespace App\Enums;

enum AttendanceRecordSource: string
{
    case Attendance = 'attendance';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Attendance => 'Absensi langsung',
            self::Correction => 'Koreksi admin',
        };
    }
}
