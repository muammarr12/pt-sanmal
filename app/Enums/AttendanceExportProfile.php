<?php

namespace App\Enums;

/**
 * Profil struktur sheet ekspor absensi sesuai tujuan masing-masing halaman.
 */
enum AttendanceExportProfile: string
{
    case AdminDailyRecapDay = 'admin_daily_recap_day';
    case AdminDailyRecapPeriod = 'admin_daily_recap_period';
    case EmployeeHistory = 'employee_history';

    public function skipNoRecord(): bool
    {
        return match ($this) {
            self::EmployeeHistory => true,
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => false,
        };
    }

    public function supportsEvidenceSheet(): bool
    {
        return match ($this) {
            self::EmployeeHistory => true,
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => false,
        };
    }

    public function supportsInlinePhotos(): bool
    {
        return match ($this) {
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => true,
            self::EmployeeHistory => false,
        };
    }

    public function includeSupplementarySheets(): bool
    {
        return $this === self::AdminDailyRecapPeriod;
    }

    public function includePayrollSummary(): bool
    {
        return $this === self::AdminDailyRecapPeriod;
    }

    public function includeEmployeeSelfSummary(): bool
    {
        return $this === self::EmployeeHistory;
    }

    public function primarySheetTitle(): string
    {
        return match ($this) {
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => 'Detail',
            self::EmployeeHistory => 'RiwayatHarian',
        };
    }

    public function evidenceSheetTitle(): string
    {
        return match ($this) {
            self::EmployeeHistory => 'BuktiKehadiran',
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => 'Detail',
        };
    }
}
