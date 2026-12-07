<?php

namespace App\Enums;

use App\Presentation\StatusBadgePresentation;

enum ExportRequestStatus: string implements StatusBadgePresentation
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Dalam antrean',
            self::Processing => 'Sedang diproses',
            self::Ready => 'Siap diunduh',
            self::Failed => 'Gagal',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badgeColor(): string
    {
        return $this->tone()->value;
    }

    public function tone(): StatusTone
    {
        return match ($this) {
            self::Queued => StatusTone::Warning,
            self::Processing => StatusTone::Info,
            self::Ready => StatusTone::Success,
            self::Failed => StatusTone::Danger,
            self::Expired => StatusTone::Neutral,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Queued => 'clock',
            self::Processing => 'arrow-path',
            self::Ready => 'check-circle',
            self::Failed => 'x-circle',
            self::Expired => 'archive-box-x-mark',
        };
    }

    public function token(): ?string
    {
        return $this->presentationToken();
    }

    public function presentationToken(): string
    {
        return 'export-'.$this->value;
    }
}
