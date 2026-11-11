<?php

namespace App\Enums;

enum OvertimeApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function badgeColor(): string
    {
        return \\App\\Presentation\\DomainStatusPresentation::overtimeApproval($this)['tone'];
    }

    public function presentationToken(): string
    {
        return \\App\\Presentation\\DomainStatusPresentation::overtimeApproval($this)['token'];
    }
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
