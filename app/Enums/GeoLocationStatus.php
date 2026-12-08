<?php

namespace App\Enums;

enum GeoLocationStatus: string
{
    case Captured = 'captured';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Captured => 'Tersedia',
            self::Unavailable => 'Tidak tersedia',
        };
    }
}
