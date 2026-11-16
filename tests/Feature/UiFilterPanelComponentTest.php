<?php

use Illuminate\View\ViewException;

it('keeps the generic filter panel modal by default', function () {
    $this->blade(
        '<x-ui.filter-panel id="default-filter-panel" title="Filter"><span>Unique filter form content</span></x-ui.filter-panel>'
    )
        ->assertSee('x-show="filterOpen"', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('x-trap.noscroll="filterOpen"', false)
        ->assertSee('Unique filter form content');
});

it('renders responsive filter presentation with one form slot and adaptive dialog semantics', function () {
    $html = (string) $this->blade(
        '<x-ui.filter-panel id="responsive-filter-panel" title="Filter" presentation="responsive" desktop-model="desktopFilterOpen"><form><input name="date"><span>Unique responsive form content</span></form></x-ui.filter-panel>'
    );

    $sectionStart = strpos($html, '<section');
    $panelHeaderPosition = strpos($html, 'class="flex shrink-0 items-center justify-between gap-3"');
    $sectionEnd = strpos($html, '</section>', $sectionStart);

    expect(substr_count($html, 'Unique responsive form content'))->toBe(1)
        ->and(substr_count($html, '<form'))->toBe(1)
        ->and(substr_count($html, '<h2'))->toBe(1)
        ->and($html)->toContain("window.matchMedia('(min-width: 768px)')")
        ->and($html)->toContain('x-show="isDesktop || filterOpen"')
        ->and($html)->toContain('x-show="isDesktop ? desktopFilterOpen : true"')
        ->and($html)->toContain('x-bind:role="isDesktop ? null : \'dialog\'"')
        ->and($html)->toContain('x-bind:aria-modal="isDesktop ? null : \'true\'"')
        ->and($html)->toContain('x-trap.noscroll="filterOpen && !isDesktop"')
        ->and($html)->toContain('x-on:click="desktopFilterOpen = !desktopFilterOpen"')
        ->and($html)->toContain('aria-controls="responsive-filter-panel-content"')
        ->and($html)->toContain('id="responsive-filter-panel-content"')
        ->and($html)->toContain('md:rounded-2xl')
        ->and($html)->toContain('Sembunyikan filter')
        ->and($html)->toContain('Tampilkan filter')
        ->and($sectionStart)->toBeLessThan($panelHeaderPosition)
        ->and($panelHeaderPosition)->toBeLessThan($sectionEnd);
});

it('rejects unsupported filter panel presentations', function () {
    expect(fn () => (string) $this->blade(
        '<x-ui.filter-panel id="invalid-filter-panel" title="Filter" presentation="drawer">Content</x-ui.filter-panel>'
    ))->toThrow(ViewException::class);
});
