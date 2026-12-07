<?php

namespace App\Enums;

use App\Presentation\DomainStatusPresentation;
use App\Presentation\StatusBadgePresentation;

enum AttendanceCorrectionStatus: string implements StatusBadgePresentation
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeColor(): string
    {
        return DomainStatusPresentation::attendanceCorrection($this)['tone'];
    }

    public function tone(): StatusTone
    {
        return StatusTone::from(DomainStatusPresentation::attendanceCorrection($this)['tone']);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Approved => 'check-circle',
            self::Rejected => 'x-circle',
            self::Cancelled => 'minus-circle',
        };
    }

    public function token(): ?string
    {
        return $this->presentationToken();
    }

    public function presentationToken(): string
    {
        return DomainStatusPresentation::attendanceCorrection($this)['token'];
    }
}
