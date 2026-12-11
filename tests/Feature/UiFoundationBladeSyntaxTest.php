<?php

use Illuminate\Support\Facades\Blade;

it('compiles every blade view changed by ui foundation standardization into valid php', function () {
    $paths = [
        'components/admin/dashboard/action-queue.blade.php',
        'components/admin/dashboard/operational-hero.blade.php',
        'components/admin/dashboard/overview.blade.php',
        'components/admin/pegawai/activation-panel.blade.php',
        'components/admin/pegawai/detail-card.blade.php',
        'components/admin/pegawai/directory-table.blade.php',
        'components/admin/pegawai/mobile-cards.blade.php',
        'components/admin/pegawai/rotate-password-modal.blade.php',
        'components/admin/pegawai/status-badge.blade.php',
        'components/admin/pegawai/temporary-password-card.blade.php',
        'components/admin/pengajuan/filter-toolbar.blade.php',
        'components/admin/pengajuan/list-table.blade.php',
        'components/admin/pengajuan/mobile-cards.blade.php',
        'components/admin/pengajuan/overtime-action-modals.blade.php',
        'components/admin/pengajuan/overtime-details-card.blade.php',
        'components/admin/pengajuan/overtime-summary-card.blade.php',
        'components/admin/pengajuan/status-chips.blade.php',
        'components/admin/rekap-kehadiran/contextual-correction-modal.blade.php',
        'components/admin/rekap-kehadiran/daily-panel.blade.php',
        'components/admin/rekap-kehadiran/daily-review-queue.blade.php',
        'components/admin/rekap-kehadiran/monthly-panel.blade.php',
        'components/admin/rekap-kehadiran/partials/tab-change-status.blade.php',
        'components/admin/rekap-kehadiran/partials/tab-complete-clock-out.blade.php',
        'components/admin/rekap-kehadiran/partials/tab-confirm-present.blade.php',
        'components/admin/rekap-kehadiran/partials/tab-edit-event.blade.php',
        'components/admin/rekap-kehadiran/partials/tab-forgot.blade.php',
        'components/admin/rekap-kehadiran/row-detail-panel.blade.php',
        'components/admin/rekap-kehadiran/selfie-lightbox-modal.blade.php',
        'components/admin/shared/empty-state.blade.php',
        'components/admin/shared/filter-panel.blade.php',
        'components/admin/shared/flash-message.blade.php',
        'components/admin/shared/page-header.blade.php',
        'components/attendance/calendar.blade.php',
        'components/attendance/time-summary.blade.php',
        'components/employee/dashboard/overview.blade.php',
        'components/ui/date-picker.blade.php',
        'components/ui/filter-toggle.blade.php',
        'components/ui/notification-dropdown.blade.php',
        'components/ui/page.blade.php',
        'components/ui/photo-preview.blade.php',
        'components/ui/segmented-tabs.blade.php',
        'pages/admin/audit-log/index.blade.php',
        'pages/admin/pegawai/create.blade.php',
        'pages/admin/pegawai/edit.blade.php',
        'pages/admin/pegawai/index.blade.php',
        'pages/admin/pegawai/show.blade.php',
        'pages/admin/pengajuan/show/permohonan.blade.php',
        'pages/admin/pengajuan/show/lembur.blade.php',
        'pages/admin/pengajuan/show/reset-password.blade.php',
        'pages/admin/⚡rekap-harian.blade.php',
        'pages/dashboard.blade.php',
        'pages/employee/riwayat-absensi/index.blade.php',
        'pages/employee/permohonan/index.blade.php',
    ];

    foreach ($paths as $path) {
        $source = file_get_contents(resource_path("views/{$path}"));
        $compiled = Blade::compileString($source);

        expect(token_get_all($compiled, TOKEN_PARSE))->not->toBeEmpty();
    }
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
    $dailyAttendance = file_get_contents(resource_path('views/components/admin/rekap-kehadiran/daily-panel.blade.php'));

    expect($dailyAttendance)
        ->toContain("__('Lihat aktivitas :name'")
        ->toContain("__('Tutup aktivitas :name'")
        ->toContain('x-bind:aria-label="expanded ?')
        ->not->toContain('expanded ? @js(');
});
