<?php

namespace App\Exports;

final readonly class ReportNumberCell implements \Stringable
{
    public function __construct(
        public int|float $value,
        public string $format = '#,##0',
    ) {}

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
