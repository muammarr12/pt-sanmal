<?php

it('renders a labeled select with description and validation error', function () {
    $this->withViewErrors([
        'position' => 'Jabatan tidak valid.',
    ]);

    $this->blade('
        <x-ui.select
            name="position"
            label="Jabatan"
            description="Pilih jabatan pegawai."
            placeholder="Pilih jabatan"
        >
            <flux:select.option value="">Belum ditentukan</flux:select.option>
            <flux:select.option value="1">Teknisi</flux:select.option>
        </x-ui.select>
    ')
        ->assertSee('for="position"', false)
        ->assertSee('id="position"', false)
        ->assertSee('name="position"', false)
        ->assertSee('Jabatan')
        ->assertSee('Pilih jabatan pegawai.')
        ->assertSee('Pilih jabatan')
        ->assertSee('Teknisi')
        ->assertSee('Jabatan tidak valid.')
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('data-invalid', false)
        ->assertSee('data-flux-control', false)
        ->assertSee('data-flux-select-native', false);
});

it('forwards Livewire, Alpine, and native attributes to the select control', function () {
    $this->blade('
        <x-ui.select
            name="position"
            label="Jabatan"
            wire:model.live="position"
            wire:loading.attr="disabled"
            x-model="position"
            x-on:change="refreshPosition()"
            aria-describedby="position-help"
            required
            disabled
        >
            <option value="1">Teknisi</option>
        </x-ui.select>
    ')
        ->assertSee('wire:model.live="position"', false)
        ->assertSee('wire:loading.attr="disabled"', false)
        ->assertSee('x-model="position"', false)
        ->assertSee('x-on:change="refreshPosition()"', false)
        ->assertSee('aria-describedby="position-help"', false)
        ->assertSee('required', false)
        ->assertSee('disabled', false)
        ->assertSee('name="position"', false);
});

it('allows a select to use a custom id and suppress its validation error', function () {
    $this->withViewErrors([
        'position' => 'Jabatan tidak valid.',
    ]);

    $this->blade('
        <x-ui.select
            name="position"
            id="employee-position"
            label="Jabatan"
            :show-error="false"
        >
            <option value="1">Teknisi</option>
        </x-ui.select>
    ')
        ->assertSee('for="employee-position"', false)
        ->assertSee('id="employee-position"', false)
        ->assertDontSee('Jabatan tidak valid.');
});

it('associates a custom select id with its description and validation error', function () {
    $this->withViewErrors([
        'position' => 'Jabatan tidak valid.',
    ]);

    $this->blade('
        <x-ui.select
            name="position"
            id="employee-position"
            label="Jabatan"
            description="Pilih jabatan pegawai."
            aria-describedby="position-policy"
        >
            <option value="1">Teknisi</option>
        </x-ui.select>
    ')
        ->assertSee('for="employee-position"', false)
        ->assertSee('id="employee-position"', false)
        ->assertSee('id="employee-position-description"', false)
        ->assertSee('id="employee-position-error"', false)
        ->assertSee('aria-describedby="position-policy employee-position-description employee-position-error"', false);
});

it('does not reference a hidden select validation error', function () {
    $this->withViewErrors([
        'position' => 'Jabatan tidak valid.',
    ]);

    $this->blade('
        <x-ui.select
            name="position"
            id="employee-position"
            label="Jabatan"
            description="Pilih jabatan pegawai."
            :show-error="false"
        >
            <option value="1">Teknisi</option>
        </x-ui.select>
    ')
        ->assertSee('aria-describedby="employee-position-description"', false)
        ->assertDontSee('Jabatan tidak valid.');
});
