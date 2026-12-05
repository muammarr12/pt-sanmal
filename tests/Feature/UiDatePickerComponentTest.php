<?php

use Illuminate\View\ViewException;

it('renders a single-date picker with a localized visible control and a date-only backend value', function () {
    $this->blade('
        <x-ui.date-picker
            name="joined_at"
            label="Tanggal bergabung"
            value="2026-11-10"
            placeholder="Pilih tanggal"
        />
    ')
        ->assertSee('Tanggal bergabung')
        ->assertSee('for="joined_at"', false)
        ->assertSee('id="joined_at"', false)
        ->assertSee('data-date-picker-input', false)
        ->assertSee('aria-haspopup="dialog"', false)
        ->assertSee('aria-controls="joined_at-calendar"', false)
        ->assertSee('x-bind:aria-expanded="isOpen.toString()"', false)
        ->assertSee('type="hidden"', false)
        ->assertSee('name="joined_at"', false)
        ->assertSee('value="2026-11-10"', false)
        ->assertSee('data-date-picker-mode="single"', false)
        ->assertDontSee('type="date"', false);
});

it('renders one visible range control and preserves both backend field names with deferred Livewire models', function () {
    $this->blade('
        <x-ui.date-picker
            mode="range"
            name="dateFrom"
            end-name="dateTo"
            label="Periode absensi"
            value="2026-11-10"
            end-value="2026-11-15"
            start-model="dateFrom"
            end-model="dateTo"
            wire:loading.attr="disabled"
        />
    ')
        ->assertSee('Periode absensi')
        ->assertSee('data-date-picker-mode="range"', false)
        ->assertSee('data-date-picker-input', false)
        ->assertDontSee('wire:ignore', false)
        ->assertSee('name="dateFrom"', false)
        ->assertSee('name="dateTo"', false)
        ->assertSee('value="2026-11-10"', false)
        ->assertSee('value="2026-11-15"', false)
        ->assertSee('wire:model="dateFrom"', false)
        ->assertSee('wire:model="dateTo"', false)
        ->assertSee('x-init="bindLivewire($wire)"', false)
        ->assertSee('wire:loading.attr="disabled"', false)
        ->assertDontSee('type="date"', false);
});

it('uses one atomic Livewire action instead of independent endpoint bindings', function () {
    $this->blade('
        <x-ui.date-picker
            mode="range"
            name="dateFrom"
            end-name="dateTo"
            label="Periode absensi"
            value="2026-11-10"
            end-value="2026-11-15"
            start-model="dateFrom"
            end-model="dateTo"
            range-action="applyDateRange"
        />
    ')
        ->assertSee('data-date-picker-mode="range"', false)
        ->assertSee('x-init="bindLivewire($wire)"', false)
        ->assertSee('applyDateRange', false)
        ->assertDontSee('wire:model="dateFrom"', false)
        ->assertDontSee('wire:model="dateTo"', false)
        ->assertDontSee('wire:model.live', false);
});

it('requires an accessible field label', function () {
    $this->expectException(ViewException::class);

    $this->blade('<x-ui.date-picker name="joined_at" />');
});

it('requires distinct endpoint names for range mode', function () {
    $this->expectException(ViewException::class);

    $this->blade('
        <x-ui.date-picker
            mode="range"
            name="from"
            label="Periode"
        />
    ');
});

it('renders validation errors for both endpoints of a range', function () {
    $this->withViewErrors([
        'from' => 'Tanggal awal wajib diisi.',
        'to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
    ]);

    $this->blade('
        <x-ui.date-picker
            mode="range"
            name="from"
            end-name="to"
            label="Periode"
        />
    ')
        ->assertSee('Tanggal awal wajib diisi.')
        ->assertSee('Tanggal akhir tidak boleh sebelum tanggal awal.')
        ->assertSee('aria-invalid="true"', false);
});

it('marks the date picker disabled and required', function () {
    $this->blade('
        <x-ui.date-picker
            mode="range"
            name="from"
            end-name="to"
            label="Periode"
            required
            disabled
        />
    ')
        ->assertSee('required', false)
        ->assertSee('disabled', false)
        ->assertSee('data-date-picker-input', false)
        ->assertSee('readonly', false)
        ->assertSee('aria-required="true"', false);
});

it('supports compact range formatting and hiding the today button in config', function () {
    $this->blade('
        <x-ui.date-picker
            mode="range"
            name="from"
            end-name="to"
            label="Periode"
            compact
            :show-today-button="false"
        />
    ')
        ->assertSee('\u0022compact\u0022:true', false)
        ->assertSee('\u0022showTodayButton\u0022:false', false);
});

it('renders a 24-hour datetime picker with deferred Livewire binding and preserves datetime-local format', function () {
    $this->blade('
        <x-ui.date-picker
            mode="datetime"
            name="overtimeStartAt"
            start-model="overtimeStartAt"
            label="Waktu mulai lembur"
            value="2026-12-05T17:30"
            required
        />
    ')
        ->assertSee('Waktu mulai lembur')
        ->assertSee('data-date-picker-mode="datetime"', false)
        ->assertSee('name="overtimeStartAt"', false)
        ->assertSee('value="2026-12-05T17:30"', false)
        ->assertSee('wire:model="overtimeStartAt"', false)
        ->assertDontSee('wire:model.live', false)
        ->assertDontSee('type="datetime-local"', false);
});
