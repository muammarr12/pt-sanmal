<?php

it('renders the photo preview as an accessible modal with contained and restored focus', function () {
    $this->blade(
        '<x-ui.photo-preview src="/storage/selfie.jpg" alt="Foto pegawai" title="Pratinjau selfie" trigger-label="Perbesar selfie" />'
    )
        ->assertSee('type="button"', false)
        ->assertSee('aria-haspopup="dialog"', false)
        ->assertSee('aria-label="Perbesar selfie"', false)
        ->assertSee('aria-controls=', false)
        ->assertSee('role="presentation"', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('aria-labelledby=', false)
        ->assertSee('tabindex="-1"', false)
        ->assertSee('x-trap.inert.noscroll="previewOpen"', false)
        ->assertSee('x-on:keydown.escape.window="previewOpen = false"', false)
        ->assertSee('min-h-11 min-w-11', false)
        ->assertSee('Pratinjau selfie')
        ->assertSee('Foto pegawai');
});

it('keeps optional photo download inside the accessible preview dialog', function () {
    $this->blade(
        '<x-ui.photo-preview src="/storage/selfie.jpg" download-url="/storage/download.jpg" download-name="selfie.jpg" />'
    )
        ->assertSee('href="/storage/download.jpg"', false)
        ->assertSee('download="selfie.jpg"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('x-trap.inert.noscroll="previewOpen"', false);
});


it('respects reduced motion for the photo preview transition', function () {
    $this->blade('<x-ui.photo-preview src="/storage/selfie.jpg" />')
        ->assertSee('x-transition:enter=', false)
        ->assertSee('motion-reduce:transition-none', false)
        ->assertSee('x-transition:leave=', false)
        ->assertDontSee('x-transition.opacity', false);
});
