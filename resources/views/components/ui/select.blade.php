@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'description' => null,
    'placeholder' => null,
    'showError' => true,
    'value' => null,
])

@php
    $controlId = $id ?? $name;
    $describedBy = collect(preg_split('/\\s+/', trim((string) $attributes->get('aria-describedby'))))
        ->filter();

    if (filled($description) && filled($controlId)) {
        $describedBy->push($controlId.'-description');
    }

    if ($showError && filled($name) && ($errors ?? app('view')->shared('errors'))?->has($name) && filled($controlId)) {
        $describedBy->push($controlId.'-error');
    }

    $describedBy = $describedBy->unique()->implode(' ');
@endphp

<x-ui.field
    :name="$name"
    :id="$controlId"
    :label="$label"
    :description="$description"
    :show-error="$showError"
>
    <flux:select
        :name="$name"
        :id="$controlId"
        :placeholder="$placeholder"
        :aria-describedby="$describedBy !== '' ? $describedBy : null"
        @if (filled($value))
            x-init="$nextTick(() => { const target = @js((string) $value); if (target !== '' && $el.value !== target) { $el.value = target; } })"
        @endif
        {{ $attributes->except('aria-describedby')->class(['w-full']) }}
    >
        {{ $slot }}
    </flux:select>
</x-ui.field>
