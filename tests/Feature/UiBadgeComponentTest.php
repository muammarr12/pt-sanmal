<?php

use App\Enums\LeaveRequestStatus;

it('renders a reusable badge with its semantic color', function () {
    $this->blade('<x-ui.badge color="green">Aktif</x-ui.badge>')
        ->assertSee('Aktif')
        ->assertSee('sanmal-badge-success', false)
        ->assertSee('green', false);
});

it('uses a neutral color by default and forwards presentation attributes', function () {
    $this->blade('<x-ui.badge class="shrink-0" data-testid="request-status">Menunggu</x-ui.badge>')
        ->assertSee('Menunggu')
        ->assertSee('shrink-0', false)
        ->assertSee('data-testid="request-status"', false);
});

it('maps zinc and gray badges to the dedicated neutral badge class only', function () {
    $this->blade('<x-ui.badge>Ditolak</x-ui.badge>')
        ->assertSee('sanmal-badge-neutral', false)
        ->assertDontSee('sanmal-badge-success', false)
        ->assertDontSee('sanmal-badge-warning', false);

    $this->blade('<x-ui.badge color="gray">Selesai</x-ui.badge>')
        ->assertSee('sanmal-badge-neutral', false);

    $this->blade('<x-ui.badge color="amber">Menunggu</x-ui.badge>')
        ->assertSee('sanmal-badge-warning', false)
        ->assertDontSee('sanmal-badge-neutral', false);
});

it('supports an opt-in compact Flux badge size without changing the default', function () {
    $default = (string) $this->blade('<x-ui.badge>Aktif</x-ui.badge>');
    $compact = (string) $this->blade('<x-ui.badge size="sm">Aktif</x-ui.badge>');

    expect($default)
        ->toContain('Aktif')
        ->not->toContain('text-xs');

    expect($compact)
        ->toContain('Aktif')
        ->toContain('text-xs');
});

it('supports status labels and colors supplied by existing enums', function () {
    $status = LeaveRequestStatus::Pending;

    $this->blade('<x-ui.badge :color="$status->badgeColor()">{{ $status->label() }}</x-ui.badge>', compact('status'))
        ->assertSee($status->label())
        ->assertSee($status->badgeColor(), false);
});

it('translates semantic tones to Flux colors while retaining semantic badge classes', function (string $tone, string $fluxColor, string $class) {
    $this->blade('<x-ui.badge :color="$tone">Status</x-ui.badge>', compact('tone'))
        ->assertSee($fluxColor, false)
        ->assertSee($class, false);
})->with([
    'success' => ['success', 'green', 'sanmal-badge-success'],
    'warning' => ['warning', 'amber', 'sanmal-badge-warning'],
    'danger' => ['danger', 'red', 'sanmal-badge-danger'],
    'info' => ['info', 'blue', 'sanmal-badge-info'],
    'neutral' => ['neutral', 'zinc', 'sanmal-badge-neutral'],
]);

it('marks badge size variants and compact icon sizing so badges stay smaller than buttons', function () {
    $default = (string) $this->blade('<x-ui.badge icon="bell">Baru</x-ui.badge>');
    $small = (string) $this->blade('<x-ui.badge size="sm">Kecil</x-ui.badge>');
    $large = (string) $this->blade('<x-ui.badge size="lg">Besar</x-ui.badge>');

    expect($default)
        ->toContain('sanmal-badge-dialect')
        ->toContain('size-3')
        ->not->toContain('sanmal-badge-sm')
        ->not->toContain('sanmal-badge-lg');

    expect($small)->toContain('sanmal-badge-sm');
    expect($large)->toContain('sanmal-badge-lg');
});
