<?php

it('renders card with dialect radius token', function () {
    $this->blade('<x-ui.card><p>Konten</p></x-ui.card>')
        ->assertSee('rounded-[var(--sanmal-dialect-radius-lg)]', false);
});

it('renders button without static shadow', function () {
    $this->blade('<x-ui.button>Simpan</x-ui.button>')
        ->assertDontSee('shadow-sm', false)
        ->assertDontSee('shadow-xs', false);
});
