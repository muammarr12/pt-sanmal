<?php

it('renders a single export link labelled Export without a file format', function () {
    $this->blade('<x-ui.export-button href="/unduh" class="w-full" />')
        ->assertSee('Export')
        ->assertSee('href="/unduh"', false)
        ->assertDontSee('CSV')
        ->assertDontSee('XLSX');
});

it('renders an export submit button for a form owned by the page', function () {
    $this->blade('<form><x-ui.export-button /></form>')
        ->assertSee('Export')
        ->assertSee('type="submit"', false);
});

it('renders export options with a self-contained confirmation dialog', function () {
    $options = [
        ['label' => 'Hari ini', 'href' => '/hari', 'description' => 'Laporan hari ini', 'icon' => 'calendar-days'],
        ['label' => 'Bulan ini', 'href' => '/bulan', 'description' => 'Laporan bulan ini', 'icon' => 'calendar', 'divider_before' => true],
    ];

    $this->blade(
        '<x-ui.export-button :options="$options" summary="Ringkasan filter" warning="Periksa cakupan" confirm-title="Konfirmasi rekap" />',
        ['options' => $options],
    )
        ->assertSee('exportConfirmOpen: false', false)
        ->assertSee('Hari ini')
        ->assertSee('Bulan ini')
        ->assertSee('x-bind:href="exportUrl"', false)
        ->assertSee('Konfirmasi rekap')
        ->assertSee('Ringkasan filter')
        ->assertSee('Periksa cakupan')
        ->assertSee('Unduh sekarang')
        ->assertSee('x-if="willQueue || estimatedRows !== null"', false)
        ->assertSee('x-text="preparing ?', false);
});

it('renders the export confirmation action as an anchor Alpine can retarget', function () {
    $options = [
        ['label' => 'Hari ini', 'href' => '/hari', 'description' => 'Laporan hari ini', 'icon' => 'calendar-days'],
    ];

    $html = (string) $this->blade(
        '<x-ui.export-button :options="$options" confirm-label="Unduh sekarang" />',
        ['options' => $options],
    );

    $dom = new DOMDocument;
    $dom->loadHTML($html, LIBXML_NOERROR);
    $xpath = new DOMXPath($dom);
    $boundHref = '@*[name()="x-bind:href" and .="exportUrl"]';

    expect($xpath->query('//a['.$boundHref.']')->length)->toBe(1)
        ->and($xpath->query('//button['.$boundHref.']')->length)->toBe(0)
        ->and($xpath->query('//a['.$boundHref.']')->item(0)->getAttribute('href'))->toBe('#')
        ->and($html)->toContain('x-bind:href="exportUrl"');
});

it('renders a filter toggle bound to the page state with an active count', function () {
    $this->blade('<x-ui.filter-toggle controls="panel-filter" :count="3" />')
        ->assertSee('aria-controls="panel-filter"', false)
        ->assertSee('x-bind:aria-expanded="filterOpen.toString()"', false)
        ->assertSee('x-on:click="filterOpen = true"', false)
        ->assertSee('Filter')
        ->assertSee('3');

    $this->blade('<x-ui.filter-toggle controls="panel-filter" model="open" />')
        ->assertSee('x-bind:aria-expanded="open.toString()"', false);
});

it('renders a modal filter panel whose fields are supplied by the page', function () {
    $this->blade(<<<'BLADE'
        <x-ui.filter-panel id="panel-filter" title="Filter contoh" description="Deskripsi contoh">
            <x-slot:aside><span>Samping</span></x-slot:aside>
            <input name="q">
        </x-ui.filter-panel>
    BLADE)
        ->assertSee('id="panel-filter"', false)
        ->assertSee('x-show="filterOpen"', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('Filter contoh')
        ->assertSee('Deskripsi contoh')
        ->assertSee('Samping')
        ->assertSee('name="q"', false);
});

it('renders one adaptive Admin filter form with a mobile dialog and desktop disclosure', function () {
    $view = $this->blade(<<<'BLADE'
        <x-admin.shared.filter-panel title="Filter contoh" :collapsible="true" :open="true" :summary="'2 aktif'">
            <form>
                <input name="q" value="contoh">
            </form>
        </x-admin.shared.filter-panel>
    BLADE);

    $html = (string) $view;

    expect(substr_count($html, 'name="q"'))->toBe(1)
        ->and($html)->toContain('aria-controls')
        ->and($html)->toContain('aria-expanded')
        ->and($html)->toContain('x-bind:role=')
        ->and($html)->toContain('x-bind:aria-modal=')
        ->and($html)->toContain('x-trap.noscroll')
        ->and($html)->toContain('min-width: 768px')
        ->and($html)->toContain('mb-3 flex min-w-0 items-center justify-end gap-2 md:hidden')
        ->and($html)->toContain('2 aktif')
        ->and(strpos($html, '2 aktif'))->toBeLessThan(strpos($html, 'data-flux-button'))
        ->and($html)->toContain('rounded-none border-0 bg-transparent p-0 shadow-none md:rounded')
        ->and($html)->toContain('!h-9 !min-h-9')
        ->and($html)->toContain('!h-8 !min-h-8 !w-8 !min-w-8');

    $this->blade(<<<'BLADE'
        <x-admin.shared.filter-panel title="Filter tetap">
            <input name="status">
        </x-admin.shared.filter-panel>
    BLADE)
        ->assertSee('name="status"', false)
        ->assertDontSee('x-bind:role=', false)
        ->assertDontSee('x-trap.noscroll', false);
});
