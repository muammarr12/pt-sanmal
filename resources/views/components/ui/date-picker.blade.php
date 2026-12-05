@props([
    'name',
    'endName' => null,
    'id' => null,
    'mode' => 'single',
    'label' => null,
    'description' => null,
    'value' => null,
    'endValue' => null,
    'placeholder' => null,
    'minDate' => null,
    'maxDate' => null,
    'calendarLabel' => null,
    'startModel' => null,
    'endModel' => null,
    'rangeAction' => null,
    'clearable' => true,
    'compact' => false,
    'showTodayButton' => true,
    'required' => false,
    'disabled' => false,
    'showError' => true,
])

@php
    if (! in_array($mode, ['single', 'range', 'datetime'], true)) {
        throw new \InvalidArgumentException('The date picker mode must be single, range, or datetime.');
    }

    if (blank($label)) {
        throw new \InvalidArgumentException('The date picker requires an accessible field label.');
    }

    if ($mode === 'range' && blank($endName)) {
        throw new \InvalidArgumentException('The range date picker requires an endName.');
    }

    if ($mode === 'range' && $name === $endName) {
        throw new \InvalidArgumentException('The range date picker requires distinct endpoint names.');
    }

    if ($mode !== 'range' && (filled($endName) || filled($endValue) || filled($endModel))) {
        throw new \InvalidArgumentException('Only the range date picker accepts range endpoint props.');
    }

    if ($mode === 'range' && filled($startModel) && $startModel === $endModel) {
        throw new \InvalidArgumentException('The range date picker requires distinct Livewire model names.');
    }

    if ($mode === 'range' && (filled($startModel) !== filled($endModel))) {
        throw new \InvalidArgumentException('The range date picker requires both Livewire model names.');
    }
    $controlId = $id ?? $name;
    $startValue = old($name, $value ?? '');
    $endValue = $mode === 'range' ? old($endName, $endValue ?? '') : '';
    $errorBag = $errors ?? null;
    $hasError = $showError && (($errorBag?->has($name) ?? false) || ($mode === 'range' && filled($endName) && ($errorBag?->has($endName) ?? false)));
    $resolvedPlaceholder = $placeholder ?? match ($mode) {
        'range' => __('Pilih rentang tanggal'),
        'datetime' => __('Pilih tanggal & jam'),
        default => __('Pilih tanggal'),
    };
    $pickerConfig = [
        'mode' => $mode,
        'startValue' => (string) $startValue,
        'endValue' => (string) $endValue,
        'minDate' => $minDate,
        'maxDate' => $maxDate,
        'startModel' => $startModel,
        'endModel' => $endModel,
        'rangeAction' => $rangeAction,
        'calendarLabel' => $calendarLabel ?? $label ?? ($mode === 'datetime' ? __('Pilih tanggal dan jam') : __('Pilih tanggal')),
        'calendarId' => $controlId.'-calendar',
        'serverInvalid' => $hasError,
        'compact' => (bool) $compact,
        'clearable' => (bool) $clearable,
        'required' => (bool) $required,
        'showTodayButton' => (bool) $showTodayButton,
    ];
@endphp

<x-ui.field
    :name="$name"
    :id="$controlId"
    :label="$label"
    :description="$description"
    :show-error="$showError"
>
    <div
        x-data="datePicker(@js($pickerConfig))"
        @if (filled($startModel) || filled($endModel) || filled($rangeAction)) x-init="bindLivewire($wire)" @endif
        data-date-picker-root
        data-date-picker-mode="{{ $mode }}"
        class="w-full min-w-0"
    >
        <div class="flex min-w-0 items-center gap-2">
            <div class="min-w-0 flex-1">
                <flux:input
                    :id="$controlId"
                    type="text"
                    :placeholder="$resolvedPlaceholder"
                    icon:leading="calendar-days"
                    :required="$required"
                    :aria-required="$required ? 'true' : null"
                    :disabled="$disabled"
                    :aria-invalid="$hasError ? 'true' : null"
                    :invalid="$hasError"
                    :aria-controls="$controlId.'-calendar'"
                    aria-haspopup="dialog"
                    x-bind:aria-expanded="isOpen.toString()"
                    readonly
                    x-ref="input"
                    data-date-picker-input
                    {{ $attributes->class(['w-full']) }}
                />
            </div>

            @if ($clearable && ! $required)
                <button
                    type="button"
                    x-cloak
                    x-show="hasValue"
                    x-on:click="clear()"
                    aria-label="{{ $mode === 'range' ? __('Hapus rentang tanggal') : __('Hapus tanggal') }}"
                    title="{{ $mode === 'range' ? __('Hapus rentang tanggal') : __('Hapus tanggal') }}"
                    @disabled($disabled)
                    class="sanmal-date-picker__clear flex size-9 shrink-0 items-center justify-center rounded-lg text-sanmal-text-muted transition hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                >
                    <flux:icon name="x-mark" variant="micro" />
                </button>
            @endif
        </div>

        <input
            x-ref="start"
            type="hidden"
            name="{{ $name }}"
            value="{{ $startValue }}"
            @if (filled($startModel) && ! ($mode === 'range' && filled($rangeAction)))
                @if ($mode === 'range' || $mode === 'datetime')
                    wire:model="{{ $startModel }}"
                @else
                    wire:model.live="{{ $startModel }}"
                @endif
            @endif
            @disabled($disabled)
        />

        @if ($mode === 'range')
            <input
                x-ref="end"
                type="hidden"
                name="{{ $endName }}"
                value="{{ $endValue }}"
                @if (filled($endModel) && ! filled($rangeAction)) wire:model="{{ $endModel }}" @endif
                @disabled($disabled)
            />

            @if ($showError && filled($endName))
                <flux:error :name="$endName" />
            @endif
        @endif
    </div>
</x-ui.field>
