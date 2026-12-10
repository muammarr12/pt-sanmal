<?php

it('renders the generic page header with title, description, and action slot', function () {
    $this->blade(
        '<x-ui.page-header title="Daftar Pegawai" description="Kelola data pegawai">'.
        '<a href="/pegawai/create">Tambah pegawai</a>'.
        '</x-ui.page-header>'
    )
        ->assertSee('<h1', false)
        ->assertSee('Daftar Pegawai')
        ->assertSee('Kelola data pegawai')
        ->assertSee('Tambah pegawai')
        ->assertSee('md:flex-row md:items-center md:justify-between', false);
});

it('renders a reusable page container with standard width and spacing', function () {
    $this->blade('<x-ui.page><p>Konten halaman</p></x-ui.page>')
        ->assertSee('max-w-7xl', false)
        ->assertSee('gap-4', false)
        ->assertSee('Konten halaman');
});

it('renders a reusable section with caller-provided attributes', function () {
    $this->blade('<x-ui.section class="md:grid md:grid-cols-2"><p>Isi section</p></x-ui.section>')
        ->assertSee('md:grid md:grid-cols-2', false)
        ->assertSee('Isi section');
});

it('supports page width and spacing presets for role-specific layouts', function () {
    $this->blade('<x-ui.page max-width="3xl" gap="6"><p>Narrow employee page</p></x-ui.page>')
        ->assertSee('max-w-3xl', false)
        ->assertSee('gap-6', false)
        ->assertSee('Narrow employee page');
});

it('uses the shared semantic focus treatment for the collapsible admin filter control', function () {
    $this->blade('<x-admin.shared.filter-panel collapsible><p>Filter fields</p></x-admin.shared.filter-panel>')
        ->assertSee('sanmal-button-ghost', false)
        ->assertSee('Filter fields');

    $styles = file_get_contents(resource_path('css/app.css'));

    expect($styles)
        ->toContain('.sanmal-button-ghost:focus-visible')
        ->toContain('outline: 2px solid var(--sanmal-focus);');
});

it('leaves shell gutters to flux main while owning page width and vertical rhythm', function () {
    $this->blade('<x-ui.page><p>Page content</p></x-ui.page>')
        ->assertDontSee('px-4 sm:px-6 lg:px-8', false)
        ->assertDontSee('py-6 lg:py-8', false)
        ->assertSee('max-w-7xl', false)
        ->assertSee('gap-4', false)
        ->assertSee('Page content');
});

it('keeps shell gutters external when width and section gap are customized', function () {
    $this->blade('<x-ui.page max-width="3xl" gap="6" id="employee-page" data-page="profile" x-data="{ filterOpen: false }"><p>Employee content</p></x-ui.page>')
        ->assertSee('max-w-3xl', false)
        ->assertDontSee('px-4 sm:px-6 lg:px-8', false)
        ->assertDontSee('py-6 lg:py-8', false)
        ->assertSee('gap-6', false)
        ->assertSee('id="employee-page"', false)
        ->assertSee('data-page="profile"', false)
        ->assertSee('x-data="{ filterOpen: false }"', false)
        ->assertSee('Employee content');
});

it('supports full-width pages without introducing a second shell gutter', function () {
    $this->blade('<x-ui.page max-width="full"><p>Dense data</p></x-ui.page>')
        ->assertSee('max-w-full', false)
        ->assertDontSee('px-4 sm:px-6 lg:px-8', false)
        ->assertDontSee('py-6 lg:py-8', false)
        ->assertSee('Dense data');
});

it('keeps narrow form pages constrained without duplicating shell gutters', function () {
    $this->blade('<x-ui.page max-width="2xl" gap="5" class="!max-w-2xl"><p>Narrow form</p></x-ui.page>')
        ->assertSee('max-w-2xl', false)
        ->assertDontSee('px-4 sm:px-6 lg:px-8', false)
        ->assertDontSee('py-6 lg:py-8', false)
        ->assertSee('gap-5', false)
        ->assertSee('Narrow form');
});
