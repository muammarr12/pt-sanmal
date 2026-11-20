<?php

namespace App\Enums;

use App\Presentation\StatusBadgePresentation;

enum LeaveRequestStatus: string implements StatusBadgePresentation
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Approved => 'green',
            self::Rejected => 'red',
            self::Cancelled => 'zinc',
        };
    }

    public function tone(): StatusTone
    {
        return match ($this) {
            self::Pending => StatusTone::Warning,
            self::Approved => StatusTone::Success,
            self::Rejected => StatusTone::Danger,
            self::Cancelled => StatusTone::Neutral,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock', self::Approved => 'check-circle',
            self::Rejected => 'x-circle', self::Cancelled => 'minus-circle',
        };
    }

    public function token(): ?string
    {
        return 'leave-'.$this->value;
    }
}
