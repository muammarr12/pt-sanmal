<?php

namespace App\Enums;

enum OvertimeFinalizationSource: string
{
    case Actual = 'actual';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Actual => 'Waktu aktual',
            self::Manual => 'Input manual',
        };
    }
}
