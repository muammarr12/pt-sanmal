<?php

namespace App\Enums;

enum EmployeePosition: string
{
    case Supervisor = 'supervisor';
    case AdminCs = 'admin_cs';
    case Marketing = 'marketing';
    case CalibrationTechnician = 'calibration_technician';
    case QualityControl = 'quality_control';
    case Intern = 'intern';

    public function label(): string
    {
        return match ($this) {
            self::Supervisor => 'Supervisor',
            self::AdminCs => 'Admin CS',
            self::Marketing => 'Marketing',
            self::CalibrationTechnician => 'Teknisi Kalibrasi',
            self::QualityControl => 'QC',
            self::Intern => 'PKL/Magang',
        };
    }
}
