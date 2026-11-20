<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReportWorkbook implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly ReportSheet $summary,
        private readonly ReportSheet $detail,
        private readonly ReportSheet $lembur,
        private readonly ReportSheet $izinCuti,
    ) {}

    public function sheets(): array
    {
        return [$this->summary, $this->detail, $this->lembur, $this->izinCuti];
    }
}
