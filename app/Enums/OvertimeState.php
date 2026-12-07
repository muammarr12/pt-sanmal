<?php

namespace App\Enums;

use App\Presentation\DomainStatusPresentation;
use App\Presentation\StatusBadgePresentation;

enum OvertimeState: string implements StatusBadgePresentation
{
    case Scheduled = 'scheduled';
    case AwaitingPhoto = 'awaiting_photo';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NeedsReview = 'needs_review';

    public function badgeColor(): string
    {
        return DomainStatusPresentation::overtimeOperational($this)['tone'];
    }

    public function presentationToken(): string
    {
        return DomainStatusPresentation::overtimeOperational($this)['token'];
    }

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::AwaitingPhoto => 'Menunggu foto mulai lembur',
            self::InProgress => 'Lembur berjalan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::NeedsReview => 'Perlu ditinjau admin',
        };
    }

    public function tone(): StatusTone
    {
        return StatusTone::from($this->badgeColor());
    }

    public function token(): ?string
    {
        return $this->presentationToken();
    }

    public function icon(): string
    {
        return match ($this) {
            self::Scheduled => 'calendar', self::AwaitingPhoto => 'camera',
            self::InProgress => 'play', self::Completed => 'check-circle',
            self::Cancelled => 'minus-circle', self::NeedsReview => 'magnifying-glass',
        };
    }
}
