<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DemoDataSeeder::class, // mencakup users, employees, attendance, leave, dan overtime (hanya local/testing)
        ]);
    }
}
