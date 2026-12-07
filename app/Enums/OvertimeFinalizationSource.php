<?php

namespace App\Enums;

enum OvertimeFinalizationSource: string
{
    case Scheduled = 'scheduled';
    case Actual = 'actual';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Sesuai jadwal',
            self::Actual => 'Waktu aktual',
            self::Manual => 'Input manual',
        };
    }
}
