<?php

use Illuminate\Support\Facades\Blade;

it('compiles every blade view changed by ui foundation standardization into valid php', function () {
    $paths = [
        'components/admin/attendance/daily-employee-card.blade.php',
        'components/admin/attendance-filters.blade.php',
        'components/attendance/calendar.blade.php',
        'components/attendance/time-summary.blade.php',
        'components/dashboard/action-card.blade.php',
        'components/dashboard/stat-card.blade.php',
        'components/ui/date-picker.blade.php',
        'components/ui/filter-toggle.blade.php',
        'components/ui/notification-dropdown.blade.php',
        'components/ui/page.blade.php',
        'components/ui/photo-preview.blade.php',
        'pages/admin/attendance-corrections/index.blade.php',
        'pages/admin/audit-logs/index.blade.php',
        'pages/admin/clients/index.blade.php',
        'pages/admin/clients/show.blade.php',
        'pages/admin/employees/create.blade.php',
        'pages/admin/employees/edit.blade.php',
        'pages/admin/employees/index.blade.php',
        'pages/admin/leave-requests/index.blade.php',
        'pages/admin/leave-requests/show.blade.php',
        'pages/admin/overtime-requests/index.blade.php',
        'pages/admin/projects/index.blade.php',
        'pages/admin/⚡kehadiran.blade.php',
        'pages/dashboard.blade.php',
        'pages/employee/attendance-history/index.blade.php',
        'pages/employee/leave-requests/index.blade.php',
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

    expect($calendar)
        ->toContain("x-bind:class=\"{ 'is-selected': selectedDate === day.date, 'is-today': day.today, 'is-disabled': day.disabled }\"")
        ->toContain($todayClass)
        ->toContain($outsideMonthClass)
        ->not->toContain('&& !==');
});

it('keeps daily attendance disclosure labels outside Alpine expression interpolation', function () {
    $dailyAttendance = file_get_contents(resource_path('views/pages/admin/⚡daily-attendance.blade.php'));

    expect($dailyAttendance)
        ->toContain("labels: @js(['open' => __('Lihat aktivitas :name'")
        ->toContain("'close' => __('Tutup aktivitas :name'")
        ->toContain('x-bind:aria-label="expanded ? labels.close : labels.open"')
        ->not->toContain('expanded ? @js(');
});
