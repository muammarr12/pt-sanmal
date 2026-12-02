<?php

it('renders a reusable button as a semantic action with forwarded attributes', function () {
    $this->blade(
        '<x-ui.button type="submit" variant="primary" x-on:click="ready = true">Simpan</x-ui.button>'
    )
        ->assertSee('type="submit"', false)
        ->assertSee('sanmal-button-primary', false)
        ->assertSee('Simpan')
        ->assertSee('x-on:click="ready = true"', false);
});

it('renders a reusable button link and preserves Alpine href binding', function () {
    $this->blade(
        '<x-ui.button href="#" variant="primary" x-bind:href="exportUrl">Konfirmasi dan ekspor</x-ui.button>'
    )
        ->assertSee('href="#"', false)
        ->assertSee('sanmal-button-primary', false)
        ->assertSee('x-bind:href="exportUrl"', false)
        ->assertSee('sanmal-button-primary', false)
        ->assertSee('Konfirmasi dan ekspor');
});

it('defaults to a non-submitting action button', function () {
    $this->blade('<x-ui.button>Detail</x-ui.button>')
        ->assertSee('type="button"', false)
        ->assertSee('Detail');
});

it('forwards Livewire, accessibility, disabled, and presentation attributes', function () {
    $this->blade(
        '<x-ui.button wire:click="save" disabled aria-label="Simpan perubahan" class="w-full" data-test="save-button">Simpan</x-ui.button>'
    )
        ->assertSee('wire:click="save"', false)
        ->assertSee('disabled', false)
        ->assertSee('aria-label="Simpan perubahan"', false)
        ->assertSee('w-full', false)
        ->assertSee('data-test="save-button"', false);
});

it('uses the SanMal brand blue for primary actions by default', function () {
    $this->blade('<x-ui.button variant="primary">Simpan</x-ui.button>')
        ->assertSee('sanmal-button-primary', false)
        ->assertSee('Simpan');
});

it('applies a dedicated secondary button class', function () {
    $this->blade('<x-ui.button variant="outline">Kembali</x-ui.button>')
        ->assertSee('sanmal-button-secondary', false)
        ->assertSee('Kembali');
});

it('preserves explicit semantic colors on outline buttons', function () {
    $this->blade('<x-ui.button variant="outline" color="red">Hapus</x-ui.button>')
        ->assertDontSee('sanmal-button-secondary', false)
        ->assertSee('red-', false)
        ->assertSee('Hapus');
});

it('supports the Flux destructive variant and explicit semantic colors', function () {
    $this->blade('<x-ui.button variant="danger">Hapus</x-ui.button>')
        ->assertSee('red-', false)
        ->assertSee('Hapus');

    $this->blade('<x-ui.button variant="outline" color="red">Hapus lokal</x-ui.button>')
        ->assertSee('red-', false)
        ->assertSee('Hapus lokal');
});

it('applies a dedicated danger button class so destructive actions meet contrast in both themes', function () {
    $this->blade('<x-ui.button variant="danger">Nonaktifkan akun</x-ui.button>')
        ->assertSee('sanmal-button-danger', false)
        ->assertSee('Nonaktifkan akun');

    $this->blade('<x-ui.button variant="primary">Simpan</x-ui.button>')
        ->assertDontSee('sanmal-button-danger', false);
});

it('applies a dedicated shared class to ghost buttons', function () {
    $this->blade('<x-ui.button variant="ghost">Buka menu</x-ui.button>')
        ->assertSee('sanmal-button-ghost', false)
        ->assertSee('Buka menu');
});

it('gives square icon-only buttons a minimum touch target', function () {
    $this->blade('<x-ui.button variant="ghost" square aria-label="Buka menu" />')
        ->assertSee('aria-label="Buka menu"', false)
        ->assertSee('min-h-11 min-w-11', false);
});

it('renders action buttons and navigation links with the correct native semantics', function () {
    $action = (string) $this->blade('<x-ui.button>Jalankan aksi</x-ui.button>');
    $link = (string) $this->blade('<x-ui.button href="/tujuan">Buka halaman</x-ui.button>');

    expect($action)
        ->toMatch('/<button\\b/')
        ->not->toMatch('/<a\\b/');

    expect($link)
        ->toMatch('/<a\\b/')
        ->not->toMatch('/<button\\b/')
        ->not->toMatch('/\\btype=/');
});

it('treats secondary as a rendering alias for the supported outline variant', function () {
    $outline = (string) $this->blade('<x-ui.button variant="outline">Kembali</x-ui.button>');
    $secondary = (string) $this->blade('<x-ui.button variant="secondary">Kembali</x-ui.button>');

    expect($secondary)->toBe($outline);
});

it('forwards interactive attributes exactly once to the rendered control', function () {
    $rendered = (string) $this->blade(
        '<x-ui.button wire:click="save" x-on:click="track()" aria-label="Simpan" data-test="save" class="w-full">Simpan</x-ui.button>'
    );

    expect(substr_count($rendered, 'wire:click="save"'))->toBe(1)
        ->and(substr_count($rendered, 'x-on:click="track()"'))->toBe(1)
        ->and(substr_count($rendered, 'aria-label="Simpan"'))->toBe(1)
        ->and(substr_count($rendered, 'data-test="save"'))->toBe(1)
        ->and(substr_count($rendered, 'w-full'))->toBe(1);
});

it('gives both sm and base non-square buttons the 44px touch-target class', function () {
    $sm = (string) $this->blade('<x-ui.button size="sm">Simpan</x-ui.button>');
    $base = (string) $this->blade('<x-ui.button size="base">Simpan</x-ui.button>');

    expect($sm)->toContain('sanmal-button-default');
    expect($base)->toContain('sanmal-button-default');
});

it('applies dedicated destructive styling classes for red ghost and outline buttons', function () {
    $ghostDanger = (string) $this->blade('<x-ui.button variant="ghost" color="red">Batalkan</x-ui.button>');
    $outlineDanger = (string) $this->blade('<x-ui.button variant="outline" color="red">Batalkan</x-ui.button>');

    expect($ghostDanger)
        ->toContain('sanmal-button-ghost-danger')
        ->not->toContain('sanmal-button-ghost ');

    expect($outlineDanger)
        ->toContain('sanmal-button-outline-danger')
        ->not->toContain('sanmal-button-secondary');
});
