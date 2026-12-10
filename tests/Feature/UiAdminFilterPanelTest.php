<?php

it('renders the collapsible admin filter trigger as an accessible icon-only button', function () {
    $this->blade(
        '<x-admin.shared.filter-panel collapsible title="Filter cepat status"><span>Filter content</span></x-admin.shared.filter-panel>'
    )
        ->assertSee('type="button"', false)
        ->assertSee('x-bind:aria-label', false)
        ->assertSee('aria-expanded', false)
        ->assertSee('aria-controls', false)
        ->assertSee('x-id=', false)
        ->assertSee('data-flux-icon', false)
        ->assertSee('rotate-180', false)
        ->assertDontSee('>Buka<', false)
        ->assertDontSee('>Lipat<', false)
        ->assertSee('Filter content');
});

it('keeps non-collapsible admin filter panels free of disclosure controls', function () {
    $this->blade(
        '<x-admin.shared.filter-panel title="Filter"><span>Filter content</span></x-admin.shared.filter-panel>'
    )
        ->assertDontSee('data-flux-icon', false)
        ->assertDontSee('aria-expanded', false)
        ->assertSee('Filter content');
});

it('renders a desktop border on collapsible admin filter panels unless explicitly disabled', function () {
    $this->blade(
        '<x-admin.shared.filter-panel collapsible title="Filter berborder"><span>Filter content</span></x-admin.shared.filter-panel>'
    )
        ->assertSee('md:border', false)
        ->assertSee('md:border-sanmal-border', false);

    $this->blade(
        '<x-admin.shared.filter-panel collapsible :bordered="false" title="Filter tanpa border"><span>Filter content</span></x-admin.shared.filter-panel>'
    )
        ->assertDontSee('md:border-sanmal-border', false);
});
