<?php

namespace Database\Seeders;

use App\Enums\DailyAttendanceStatus;
use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'izin', 'name' => 'Izin', 'daily_status' => DailyAttendanceStatus::Permission],
            ['code' => 'sakit', 'name' => 'Sakit', 'daily_status' => DailyAttendanceStatus::Sick],
            ['code' => 'cuti', 'name' => 'Cuti', 'daily_status' => DailyAttendanceStatus::Leave],
        ] as $definition) {
            LeaveType::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'daily_status' => $definition['daily_status'],
                    'is_active' => true,
                ],
            );
        }
    }
}
