<?php

namespace App\Enums;

use App\Presentation\StatusBadgePresentation;

enum AttendanceFindingStatus: string implements StatusBadgePresentation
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

    public function tone(): StatusTone
    {
        return match ($this) {
            self::Open, self::InReview => StatusTone::Warning,
            self::Resolved => StatusTone::Success,
            self::Dismissed => StatusTone::Neutral,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Open => 'exclamation-triangle', self::InReview => 'magnifying-glass',
            self::Resolved => 'check-circle', self::Dismissed => 'minus-circle',
        };
    }

    public function token(): ?string
    {
        return 'attendance-finding-'.$this->value;
    }
}
