<?php

namespace App\Exceptions;

use RuntimeException;

class HistoricalEmployeeRosterDataGap extends RuntimeException
{
    /**
     * @param  list<int>  $employeeIds
     */
    public function __construct(public readonly array $employeeIds)
    {
        parent::__construct(
            'Riwayat transisi status akun tidak lengkap atau tidak konsisten untuk satu atau lebih pegawai.',
        );
    }
}
