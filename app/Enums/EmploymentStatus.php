<?php

namespace App\Enums;

enum EmploymentStatus: string
{
    case Contract = 'contract';
    case Permanent = 'permanent';
    case Probation = 'probation';
    case Internship = 'internship';
    case DailyWorker = 'daily_worker';

    public function label(): string
    {
        return match ($this) {
            self::Contract => 'Kontrak (PKWT)',
            self::Permanent => 'Tetap (PKWTT)',
            self::Probation => 'Percobaan',
            self::Internship => 'Magang',
            self::DailyWorker => 'Harian Lepas',
        };
    }
}
