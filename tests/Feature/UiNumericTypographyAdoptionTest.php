<?php

it('uses the shared IBM Plex Sans numeric treatment across representative page families', function () {
    $numericOwners = [
        'resources/views/components/dashboard/stat-card.blade.php',
        'resources/views/components/attendance/time-summary.blade.php',
        'resources/views/pages/dashboard.blade.php',
        'resources/views/pages/admin/clients/index.blade.php',
        'resources/views/pages/admin/employees/index.blade.php',
        'resources/views/pages/admin/⚡kehadiran.blade.php',
        'resources/views/pages/employee/attendance-history/index.blade.php',
    ];

    foreach ($numericOwners as $owner) {
        expect(file_get_contents(base_path($owner)))
            ->toContain('sanmal-numeric', "Expected {$owner} to use the shared numeric-data typography contract.");
    }
});
