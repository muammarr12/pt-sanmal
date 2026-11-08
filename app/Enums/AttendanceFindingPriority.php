<?php

namespace App\Enums;

enum AttendanceFindingPriority: string
{
    case Normal = 'normal';

    public function label(): string
    {
        return 'Perhatian';
    }
}
