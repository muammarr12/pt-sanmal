<?php

namespace App\Enums;

enum DriveBackupStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu backup',
            self::Verified => 'Terverifikasi',
            self::Failed => 'Gagal',
        };
    }
}
