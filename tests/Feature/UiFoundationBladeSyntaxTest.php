<?php

use Illuminate\Support\Facades\Blade;

it('compiles every blade view changed by ui foundation standardization into valid php', function () {
    $paths = [
        'components/admin/attendance/daily-employee-card.blade.php',
        'components/admin/attendance-filters.blade.php',
        'components/admin/empty-state.blade.php',
        'components/attendance/calendar.blade.php',
        'components/attendance/time-summary.blade.php',
        'components/dashboard/action-card.blade.php',
        'components/dashboard/stat-card.blade.php',
        'components/ui/date-picker.blade.php',
        'components/ui/filter-toggle.blade.php',
        'components/ui/notification-dropdown.blade.php',
        'components/ui/page.blade.php',
        'components/ui/photo-preview.blade.php',
        'pages/admin/audit-log/index.blade.php',
        'pages/admin/klien/_form.blade.php',
        'pages/admin/klien/create.blade.php',
        'pages/admin/klien/edit.blade.php',
        'pages/admin/klien/index.blade.php',
        'pages/admin/klien/show.blade.php',
        'pages/admin/lokasi/create.blade.php',
        'pages/admin/lokasi/edit.blade.php',
        'pages/admin/pegawai/create.blade.php',
        'pages/admin/pegawai/edit.blade.php',
        'pages/admin/pegawai/index.blade.php',
        'pages/admin/pengajuan/show/permohonan.blade.php',
        'pages/admin/pengajuan/show/lembur.blade.php',
        'pages/admin/pengajuan/show/koreksi-absensi.blade.php',
        'pages/admin/pengajuan/show/reset-password.blade.php',
        'livewire/admin/project-directory.blade.php',
        'pages/admin/proyek/_form.blade.php',
        'pages/admin/proyek/create.blade.php',
        'pages/admin/proyek/edit.blade.php',
        'pages/admin/proyek/index.blade.php',
        'pages/admin/proyek/show.blade.php',
        'pages/admin/⚡kehadiran.blade.php',
        'pages/dashboard.blade.php',
        'pages/employee/riwayat-absensi/index.blade.php',
        'pages/employee/permohonan/index.blade.php',
    ];

    foreach ($paths as $path) {
        $source = file_get_contents(resource_path("views/{$path}"));
        $compiled = Blade::compileString($source);

        token_get_all($compiled, TOKEN_PARSE);
    }

    $attendanceView = file_get_contents(resource_path('views/pages/admin/⚡kehadiran.blade.php'));

    expect($attendanceView)->toContain("format('Y-m-d\\TH:i')");
});

it('keeps attendance calendar Alpine class bindings syntactically valid', function () {
    $calendar = file_get_contents(resource_path('views/components/attendance/calendar.blade.php'));

    $todayClass = <<<'BLADE'
{{ ($day['today'] ?? false) ? 'is-today' : '' }}
BLADE;
    $outsideMonthClass = <<<'BLADE'
{{ ! ($day['inMonth'] ?? true) ? 'is-outside-month' : '' }}
BLADE;

    $selectedClass = <<<'BLADE'
{{ $selectedDate === $day['date'] ? 'is-selected' : '' }}
BLADE;

    expect($calendar)
        ->toContain($selectedClass)
        ->toContain($todayClass)
        ->toContain($outsideMonthClass)
        ->not->toContain('&& !==');
});

it('keeps daily attendance disclosure labels outside Alpine expression interpolation', function () {
    $dailyAttendance = file_get_contents(resource_path('views/pages/admin/⚡rekap-harian.blade.php'));

    expect($dailyAttendance)
        ->toContain("__('Lihat aktivitas :name'")
        ->toContain("__('Tutup aktivitas :name'")
        ->toContain('x-bind:aria-label="expanded ?')
        ->not->toContain('expanded ? @js(');
});
