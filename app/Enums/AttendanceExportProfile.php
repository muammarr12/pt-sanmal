<?php

namespace App\Enums;

/**
 * Profil struktur sheet ekspor absensi sesuai tujuan masing-masing halaman.
 */
enum AttendanceExportProfile: string
{
    case AdminAttendance = 'admin_attendance';
    case AdminDailyRecapDay = 'admin_daily_recap_day';
    case AdminDailyRecapPeriod = 'admin_daily_recap_period';
    case EmployeeHistory = 'employee_history';

    public function skipNoRecord(): bool
    {
        return match ($this) {
            self::AdminAttendance, self::EmployeeHistory => true,
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => false,
        };
    }

    public function supportsEvidenceSheet(): bool
    {
        return match ($this) {
            self::AdminAttendance, self::EmployeeHistory => true,
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => false,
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
            self::AdminAttendance => 'Kehadiran',
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => 'RekapHarian',
            self::EmployeeHistory => 'RiwayatHarian',
        };
    }

    public function evidenceSheetTitle(): string
    {
        return match ($this) {
            self::AdminAttendance => 'BuktiLapangan',
            self::EmployeeHistory => 'BuktiKehadiran',
            self::AdminDailyRecapDay, self::AdminDailyRecapPeriod => 'BuktiLapangan',
        };
    }
}
