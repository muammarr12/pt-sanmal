<?php

it('uses the shared IBM Plex Sans numeric treatment across representative page families', function () {
    $numericOwners = [
        'resources/views/components/admin/dashboard/operational-hero.blade.php',
        'resources/views/components/attendance/time-summary.blade.php',
        'resources/views/components/employee/dashboard/overview.blade.php',
        'resources/views/pages/admin/pegawai/index.blade.php',
        'resources/views/components/admin/rekap-kehadiran/daily-review-queue.blade.php',
        'resources/views/pages/employee/riwayat-absensi/index.blade.php',
    ];

    foreach ($numericOwners as $owner) {
        expect(file_get_contents(base_path($owner)))
            ->toContain('sanmal-numeric');
    }
});
