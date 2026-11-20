<?php

namespace App\Enums;

enum TimezoneSource: string
{
    case Legacy = 'legacy';
    case OfficeFixed = 'office_fixed';
    case GpsResolved = 'gps_resolved';
    case SessionAnchor = 'session_anchor';
    case Fallback = 'fallback';

    public function label(): string
    {
        return match ($this) {
            self::Legacy => 'Data lama',
            self::OfficeFixed => 'Zona kantor (tetap)',
            self::GpsResolved => 'Resolusi GPS',
            self::SessionAnchor => 'Sesi utama',
            self::Fallback => 'Fallback',
        };
    }
}
