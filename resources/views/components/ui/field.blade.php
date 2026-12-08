@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'description' => null,
    'showError' => true,
])

@php
    $controlId = $id ?? $name;
@endphp

<flux:field {{ $attributes->class(['min-w-0']) }}>
    @if (filled($label))
        <flux:label :for="$controlId">{{ $label }}</flux:label>
    @endif

    {{ $slot }}

    @if (filled($description))
        <flux:description :id="filled($controlId) ? $controlId.'-description' : null">{{ $description }}</flux:description>
    @endif

    @if ($showError && filled($name))
        <flux:error :name="$name" :id="filled($controlId) ? $controlId.'-error' : null" />
    @endif
</flux:field>
