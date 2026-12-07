<?php

namespace App\Presentation;

use App\Enums\StatusTone;

interface StatusBadgePresentation
{
    public function label(): string;

    public function tone(): StatusTone;

    public function icon(): string;

    public function token(): ?string;
}
