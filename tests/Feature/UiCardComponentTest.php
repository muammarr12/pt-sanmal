<?php

it('renders a content card with a 1px bordered surface, default spacing, and forwarded attributes', function () {
    $this->blade('<x-ui.card class="md:col-span-2"><p>Konten card</p></x-ui.card>')
        ->assertSee('rounded-[var(--sanmal-dialect-radius-lg)] border border-sanmal-border bg-sanmal-surface-card text-[var(--sanmal-text-primary)]', false)
        ->assertDontSee('shadow', false)
        ->assertSee('p-4', false)
        ->assertSee('md:col-span-2', false)
        ->assertDontSee('<a', false)
        ->assertSee('Konten card');
});

it('renders a linked card as a semantic anchor with border and surface hover treatment', function () {
    $this->blade('<x-ui.card href="/admin/pegawai" padding="p-5">Buka pegawai</x-ui.card>')
        ->assertSee('<a', false)
        ->assertSee('href="/admin/pegawai"', false)
        ->assertSee('border border-sanmal-border', false)
        ->assertSee('hover:border-accent', false)
        ->assertSee('hover:bg-sanmal-surface-secondary', false)
        ->assertSee('focus-visible:ring-[var(--sanmal-focus)]', false)
        ->assertDontSee('shadow', false)
        ->assertSee('p-5', false)
        ->assertSee('Buka pegawai');
});
