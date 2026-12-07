<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReportWorkbook implements Export, WithMultipleSheets
{
    /** @var list<ReportSheet> */
    private readonly array $sheets;

    public function __construct(ReportSheet ...$sheets)
    {
        $this->sheets = array_values($sheets);
    }

    /** @return list<ReportSheet> */
    public function sheets(): array
    {
        return $this->sheets;
    }
}
