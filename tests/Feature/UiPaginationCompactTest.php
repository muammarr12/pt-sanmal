<?php

use Illuminate\Pagination\LengthAwarePaginator;

it('renders compact pagination without changing its accessible touch target', function () {
    $paginator = new LengthAwarePaginator(range(1, 20), 20, 10, 1, ['path' => '/riwayat-absensi']);

    $html = $paginator->links('pagination::tailwind', [
        'compact' => true,
        'label' => 'Riwayat absensi',
    ])->toHtml();

    expect($html)
        ->toContain('rounded-lg')
        ->toContain('min-h-11 min-w-11')
        ->toContain('aria-label="Riwayat absensi"')
        ->not->toContain('rounded-full bg-sanmal-brand-blue');
});

it('renders the full paginator when compact mode is explicitly disabled', function () {
    $paginator = new LengthAwarePaginator(range(1, 20), 20, 10, 1, ['path' => '/records']);

    $html = $paginator->links('pagination::tailwind', ['compact' => false])->toHtml();

    expect($html)
        ->toContain('rounded-full bg-sanmal-brand-blue')
        ->toContain('aria-label="Navigasi halaman"');
});
