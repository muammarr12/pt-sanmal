<?php

namespace App\Enums;

/**
 * Kode standar untuk jabatan (title) yang umum.
 *
 * Enum ini hanya sebagai referensi/constant untuk mapping ke tabel `titles`.
 * Admin tetap bisa menambahkan title custom lewat UI tanpa deploy kode.
 */
enum TitleCode: string
{
    case Drafter = 'drafter';
    case Engineer = 'engineer';
    case Technician = 'technician';
    case Supervisor = 'supervisor';
    case ProjectManager = 'project_manager';
    case SeniorEngineer = 'senior_engineer';
    case QualityControl = 'quality_control';

    public function defaultName(): string
    {
        return match ($this) {
            self::Drafter => 'Drafter',
            self::Engineer => 'Engineer',
            self::Technician => 'Teknisi',
            self::Supervisor => 'Supervisor',
            self::ProjectManager => 'Project Manager',
            self::SeniorEngineer => 'Senior Engineer',
            self::QualityControl => 'Quality Control',
        };
    }
}
