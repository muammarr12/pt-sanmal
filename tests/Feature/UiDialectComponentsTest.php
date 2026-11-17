<?php

it('renders card with the canonical radius and shadow token', function () {
    $this->blade('<x-ui.card><p>Konten</p></x-ui.card>')
        ->assertSee('rounded-lg', false)
        ->assertSee('border-sanmal-border', false)
        ->assertSee('shadow-[var(--shadow-sanmal-card)]', false);
});

it('keeps the dialect radius token for domain surfaces that opt into it', function () {
    $this->blade('<x-ui.empty-state dashed message="Kosong." />')
        ->assertSee('rounded-[var(--sanmal-dialect-radius-lg)]', false);
});

it('renders button without static shadow', function () {
    $this->blade('<x-ui.button>Simpan</x-ui.button>')
        ->assertDontSee('shadow-sm', false)
        ->assertDontSee('shadow-xs', false);
});
