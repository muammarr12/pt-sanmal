<?php

namespace App\Exports;

use App\Models\Employee;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Ekspor Daftar Pegawai untuk keperluan administrasi HR, BPJS, pajak, dan arsip kontrak.
 */
class EmployeeDirectoryExport
{
    private const HEADINGS = [
        'Nomor Pegawai',
        'Nama Lengkap',
        'Email',
        'Nomor Telepon',
        'Nomor Rekening',
        'Role',
        'Jabatan',
        'Status Kepegawaian',
        'Tanggal Bergabung',
        'Status Akun',
        'Terdaftar Sejak (WITA)',
    ];

    /** @param Collection<int, Employee> $employees */
    public static function workbook(Collection $employees): ReportWorkbook
    {
        $timezone = (string) config('sanmal.reporting_timezone');
        $rows = [];

        foreach ($employees as $employee) {
            $user = $employee->user;
            $accountStatus = match (true) {
                $user === null => '-',
                ! $user->is_active => 'Nonaktif',
                $user->must_change_password => 'Menunggu aktivasi',
                default => 'Aktif',
            };

            $rows[] = [
                ReportCell::text($employee->employee_number),
                ReportCell::text($user?->name),
                ReportCell::text($user?->email),
                ReportCell::text($employee->phone),
                ReportCell::text($employee->bank_account_number),
                ReportCell::text($user?->role?->label()),
                ReportCell::text($employee->positionLabel() ?? $employee->title?->name),
                ReportCell::text($employee->employment_status?->label()),
                ReportCell::optionalDate($employee->joined_at),
                $accountStatus,
                $employee->created_at !== null
                    ? Carbon::parse($employee->created_at)->setTimezone($timezone)->locale('id')->translatedFormat('d F Y, H:i:s')
                    : ReportCell::BLANK,
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Pegawai', self::HEADINGS, $rows),
        );
    }
}
