<?php

namespace App\Enums;

use App\Presentation\StatusBadgePresentation;

enum ProjectStatus: string implements StatusBadgePresentation
{
    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Active => 'Sedang Dikerjakan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): StatusTone
    {
        return match ($this) {
            self::Pending => StatusTone::Warning,
            self::Active => StatusTone::Info,
            self::Completed => StatusTone::Success,
            self::Cancelled => StatusTone::Neutral,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock', self::Active => 'arrow-path',
            self::Completed => 'check-circle', self::Cancelled => 'minus-circle',
        };
    }

    public function token(): ?string
    {
        return 'project-'.$this->value;
    }
}
