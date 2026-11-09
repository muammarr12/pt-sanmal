<?php

namespace App\Enums;

enum AttendanceFindingStatus: string
{
    case Open = 'open';
    case InReview = 'in_review';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Perlu ditinjau',
            self::InReview => 'Sedang ditinjau',
            self::Resolved => 'Selesai',
            self::Dismissed => 'Bukan masalah',
        };
    }
}
