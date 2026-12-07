<?php

namespace App\Enums;

enum AttendanceCorrectionKind: string
{
    case TimeCorrection = 'time_correction';
    case ForgotClockOut = 'forgot_clock_out';
    case ForgotFullDay = 'forgot_full_day';
    case ForgotOvertimeStart = 'forgot_overtime_start';

    public function label(): string
    {
        return match ($this) {
            self::TimeCorrection => 'Koreksi waktu event',
            self::ForgotClockOut => 'Lupa absen pulang',
            self::ForgotFullDay => 'Lupa absen satu hari',
            self::ForgotOvertimeStart => 'Lupa mulai lembur',
        };
    }
}
