<?php

use Illuminate\Support\Facades\Blade;

it('renders Flux dropdown and menu public markers', function () {
    $html = Blade::render('
        <flux:dropdown position="bottom" align="end">
            <button type="button" aria-label="Buka menu">Menu</button>
            <flux:menu>
                <flux:menu.item>Profil</flux:menu.item>
            </flux:menu>
        </flux:dropdown>
    ');

    expect($html)
        ->toContain('data-flux-dropdown')
        ->toContain('data-flux-menu')
        ->toContain('data-flux-menu-item')
        ->toContain('Profil');
});
