<?php

namespace App\Enums;

use App\Presentation\DomainStatusPresentation;
use App\Presentation\StatusBadgePresentation;

enum OvertimeApprovalStatus: string implements StatusBadgePresentation
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function badgeColor(): string
    {
        return DomainStatusPresentation::overtimeApproval($this)['tone'];
    }

    public function presentationToken(): string
    {
        return DomainStatusPresentation::overtimeApproval($this)['token'];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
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
            self::Pending => 'clock', self::Approved => 'check-circle', self::Rejected => 'x-circle',
        };
    }
}
