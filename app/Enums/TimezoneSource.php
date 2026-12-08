<?php

namespace App\Enums;

enum TimezoneSource: string
{
    case Legacy = 'legacy';
    case Manual = 'manual';
    case SessionAnchor = 'session_anchor';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Legacy => 'Data lama',
            self::Manual => 'Pilihan manual',
            self::SessionAnchor => 'Sesi utama',
            self::Correction => 'Koreksi absensi',
        };
    }
}
