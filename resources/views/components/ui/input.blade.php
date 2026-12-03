@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'description' => null,
    'value' => null,
    'type' => 'text',
    'showError' => true,
])

@php
    $controlId = $id ?? $name;
    $describedBy = collect(preg_split('/\s+/', trim((string) $attributes->get('aria-describedby'))))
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
    <flux:input
        :name="$name"
        :id="$controlId"
        :type="$type"
        :value="$value"
        :aria-describedby="$describedBy !== '' ? $describedBy : null"
        {{ $attributes->except('aria-describedby')->class([
            'w-full',
            'pointer-events-none' => $type === 'file',
            '[&>[data-flux-button]]:pointer-events-auto' => $type === 'file',
        ]) }}
    />
</x-ui.field>
