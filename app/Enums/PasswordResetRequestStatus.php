<?php

namespace App\Enums;

use App\Presentation\DomainStatusPresentation;
use App\Presentation\StatusBadgePresentation;

enum PasswordResetRequestStatus: string implements StatusBadgePresentation
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Used = 'used';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Used => 'Sudah digunakan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badgeColor(): string
    {
        return DomainStatusPresentation::passwordResetRequest($this)['tone'];
    }

    public function presentationToken(): string
    {
        return DomainStatusPresentation::passwordResetRequest($this)['token'];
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
            self::Pending => 'clock', self::Approved => 'check-circle',
            self::Rejected => 'x-circle', self::Used => 'check', self::Expired => 'clock-slash',
        };
    }
}
