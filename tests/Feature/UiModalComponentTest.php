<?php

use Illuminate\Support\Facades\Blade;

it('renders an accessible modal with a focus trap and named close action', function () {
    $html = Blade::render('
        <div x-data="{ confirmOpen: false }">
            <x-ui.modal
                id="confirm-dialog"
                title="Konfirmasi perubahan"
                model="confirmOpen"
                describedby="confirm-help"
            >
                <p id="confirm-help">Periksa kembali perubahan sebelum disimpan.</p>
            </x-ui.modal>
        </div>
    ');

    expect($html)
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('aria-labelledby="confirm-dialog-title"')
        ->toContain('aria-describedby="confirm-help"')
        ->toContain('x-trap.noscroll="confirmOpen"')
        ->toContain('x-on:keydown.escape.window="confirmOpen = false"')
        ->toContain('aria-label="Tutup"')
        ->toContain('min-h-11 min-w-11');
});

it('does not dismiss a modal from the backdrop when configured as non-dismissible', function () {
    $html = Blade::render('
        <div x-data="{ confirmOpen: false }">
            <x-ui.modal
                id="confirm-dialog"
                title="Konfirmasi"
                model="confirmOpen"
                :dismissible-backdrop="false"
            />
        </div>
    ');

    expect($html)->not->toContain('x-on:click.self');
});

it('removes modal transitions when reduced motion is preferred', function () {
    $html = Blade::render('
        <div x-data="{ confirmOpen: false }">
            <x-ui.modal id="confirm-dialog" title="Konfirmasi" model="confirmOpen" />
        </div>
    ');

    expect(substr_count($html, 'motion-reduce:transition-none'))->toBe(4)
        ->and($html)->not->toContain('motion-reduce:duration-75');
});
