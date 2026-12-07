<?php

namespace App\Enums;

enum LocationType: string
{
    case Office = 'office';
    case Site = 'site';

    public function label(): string
    {
        return match ($this) {
            self::Office => 'Kantor',
            self::Site => 'Site (Klien)',
        };
    }
}
