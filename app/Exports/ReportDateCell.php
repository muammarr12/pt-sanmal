<?php

namespace App\Exports;

use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date;

final readonly class ReportDateCell implements \Stringable
{
    public function __construct(public CarbonInterface $date, public string $format = 'dd/mm/yyyy') {}

    public function excelValue(): float
    {
        return Date::dateTimeToExcel($this->date);
    }

    public function __toString(): string
    {
        return $this->date->format('d/m/Y');
    }
}
