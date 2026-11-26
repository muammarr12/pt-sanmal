<?php

use Illuminate\Pagination\LengthAwarePaginator;

it('renders compact pagination with a range summary and a 40px target', function () {
    $paginator = new LengthAwarePaginator(range(1, 20), 20, 10, 1, ['path' => '/riwayat-absensi']);

    $html = $paginator->links('pagination::tailwind', [
        'compact' => true,
        'label' => 'Riwayat absensi',
    ])->toHtml();

    expect($html)
        ->toContain('rounded-lg')
        ->toContain('min-h-10 min-w-10')
        ->toContain('justify-center')
        ->toContain('sm:justify-between')
        ->toContain('Menampilkan')
        ->toContain('aria-label="Riwayat absensi"')
        ->toContain('Halaman pertama')
        ->toContain('Halaman terakhir')
        ->not->toContain('rounded-full bg-sanmal-brand-blue');
});

it('renders the full paginator when compact mode is explicitly disabled', function () {
    $paginator = new LengthAwarePaginator(range(1, 20), 20, 10, 1, ['path' => '/records']);

    $html = $paginator->links('pagination::tailwind', ['compact' => false])->toHtml();

    expect($html)
        ->toContain('rounded-lg')
        ->toContain('bg-sanmal-brand-blue')
        ->toContain('min-h-11 min-w-11')
        ->toContain('aria-label="Navigasi halaman"');
});
