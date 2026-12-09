<?php

namespace App\Exports;

use App\Support\IndonesianDate;
use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date;

final readonly class ReportDateCell implements \Stringable
{
    public const LONG_DATE_FORMAT = '[$-421]dd mmmm yyyy';

    public function __construct(public CarbonInterface $date, public string $format = self::LONG_DATE_FORMAT) {}

    public function excelValue(): float
    {
        return Date::dateTimeToExcel($this->date);
    }

    public function __toString(): string
    {
        return IndonesianDate::format($this->date, 'd F Y');
    }
}
